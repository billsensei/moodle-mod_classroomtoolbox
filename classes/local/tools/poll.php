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

namespace mod_classroomtoolbox\local\tools;

use mod_classroomtoolbox\local\polls;
use mod_classroomtoolbox\local\tool_interface;

/**
 * The anonymous poll tool.
 *
 * @package    mod_classroomtoolbox
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class poll implements tool_interface {
    #[\Override]
    public static function get_id(): string {
        return 'poll';
    }

    #[\Override]
    public function render(\cm_info $cm, \stdClass $course, \stdClass $record, \context_module $context): string {
        global $OUTPUT, $PAGE;

        $strings = [];
        $keys = ['poll_total', 'poll_choiceresult', 'poll_newtitle', 'poll_newquestion', 'poll_newconfirm',
            'poll_needmore', 'poll_closedannounce', 'poll_waiting'];
        foreach ($keys as $key) {
            $strings[$key] = get_string($key, 'mod_classroomtoolbox');
        }
        $scheme = classroomtoolbox_color_schemes()[classroomtoolbox_clean_color_scheme($record->colorscheme ?? null)];
        // Too much for the arguments of js_call_amd() (the QR code alone), so the script reads a data attribute.
        $html = $OUTPUT->render_from_template('mod_classroomtoolbox/poll', [
            'uniqid' => uniqid(),
            'canmanage' => has_capability('mod/classroomtoolbox:managepoll', $context),
            'maxquestion' => polls::MAX_QUESTION,
            'maxchoice' => polls::MAX_CHOICE,
            'config' => json_encode([
                'toolboxid' => (int) $record->id,
                'state' => polls::state($record->id),
                'colors' => $scheme['colors'],
                'strings' => $strings,
            ]),
        ]);
        $PAGE->requires->js_call_amd('mod_classroomtoolbox/poll', 'init');
        return $html;
    }
}
