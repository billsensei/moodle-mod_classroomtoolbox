<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace mod_classroomtoolbox\external;

use core_external\external_api;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_classroomtoolbox\event\poll_changed;
use mod_classroomtoolbox\local\polls;
use mod_classroomtoolbox\local\toolbox;

/**
 * Shared checks and return structure for the poll web services.
 *
 * @package    mod_classroomtoolbox
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class poll_base extends external_api {
    /**
     * What every poll service returns.
     *
     * @return external_single_structure
     */
    public static function state_returns(): external_single_structure {
        return new external_single_structure([
            'status' => new external_value(PARAM_ALPHA, 'none, open or closed'),
            'question' => new external_value(PARAM_TEXT, 'The question'),
            'choices' => new external_multiple_structure(new external_value(PARAM_TEXT, 'Choice')),
            'total' => new external_value(PARAM_INT, 'Votes received'),
            'results' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Votes'),
                'Votes per choice; empty while the poll is open'
            ),
            'url' => new external_value(PARAM_URL, 'Voting link while open'),
            'qr' => new external_value(PARAM_RAW, 'QR code of the link as a data URI, made by the server'),
        ]);
    }

    /**
     * Find the toolbox, validate its context and require the capabilities.
     *
     * @param int $toolboxid Toolbox instance id.
     * @param bool $manage Whether the caller wants to change the poll.
     * @return array [record, context]
     */
    protected static function check_access(int $toolboxid, bool $manage = true): array {
        global $DB;

        $record = $DB->get_record('classroomtoolbox', ['id' => $toolboxid], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('classroomtoolbox', $record->id, $record->course, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/classroomtoolbox:view', $context);
        if ($manage) {
            require_capability('mod/classroomtoolbox:managepoll', $context);
        }
        if (!in_array('poll', toolbox::parse($record->tools), true)) {
            throw new \moodle_exception('pollnotenabled', 'mod_classroomtoolbox');
        }
        return [$record, $context];
    }

    /**
     * Log a change and return the fresh state.
     *
     * @param \stdClass $record Toolbox record.
     * @param \context_module $context Activity context.
     * @param string $action What happened.
     * @return array
     */
    protected static function finish(\stdClass $record, \context_module $context, string $action): array {
        poll_changed::create([
            'objectid' => $record->id,
            'context' => $context,
            'other' => ['action' => $action],
        ])->trigger();
        return polls::state($record->id);
    }
}
