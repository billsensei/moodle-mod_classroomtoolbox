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

use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_classroomtoolbox\local\polls;

/**
 * Start a new poll, replacing the previous one.
 *
 * @package    mod_classroomtoolbox
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class start_poll extends poll_base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'toolboxid' => new external_value(PARAM_INT, 'Classroom Toolbox instance id'),
            'question' => new external_value(PARAM_TEXT, 'The question'),
            'choices' => new external_multiple_structure(new external_value(PARAM_TEXT, 'Choice'), 'Two or three choices'),
        ]);
    }

    /**
     * Start a new poll, replacing the previous one.
     *
     * @param int $toolboxid Classroom Toolbox instance id.
     * @param string $question The question.
     * @param string[] $choices Two or three choices.
     * @return array The state of the poll.
     */
    public static function execute(int $toolboxid, string $question, array $choices): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'toolboxid' => $toolboxid,
            'question' => $question,
            'choices' => $choices,
        ]);
        [$record, $context] = self::check_access($params['toolboxid']);
        polls::start($record->id, $params['question'], $params['choices']);
        return self::finish($record, $context, 'started');
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return self::state_returns();
    }
}
