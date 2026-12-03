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

use mod_classroomtoolbox\local\tool_interface;

/**
 * The sequence timer tool: a timer made of segments, for example three speakers of two minutes each and a break to
 * change groups. The segments are kept in the browser, like the other tools' settings.
 *
 * The idea (segments with a label, a colour and a changeover sound, shown as one big countdown) comes from the Fancy
 * Timer plugin, mod_fancytimer, by Adam Jenkins (GNU GPL v3 or later); this tool is written for this plugin and has no
 * server side part.
 *
 * @package    mod_classroomtoolbox
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sequence implements tool_interface {
    /** @var string[] Ids of the colours of a segment, in menu order (the script knows the tints). */
    public const COLOURS = ['blue', 'purple', 'yellow', 'green', 'orange', 'pink', 'teal', 'grey', 'navy'];

    /** @var string[] Ids of the sounds that can end a segment, in menu order (the script plays them). */
    public const SOUNDS = ['none', 'softchime', 'bell', 'gong', 'siren', 'beeps', 'clock', 'klaxon', 'futuristic', 'duck'];

    /** @var string[] Language strings the script needs (without the seq_ prefix). */
    public const STRINGS = [
        'add30', 'addsegment', 'addedtime', 'announcechangeover', 'announcefinished', 'announcepaused', 'announceresumed',
        'announcereset', 'announcestarted', 'back', 'cycle', 'cyclelength', 'down', 'edit', 'editlocked', 'f_colour', 'f_label',
        'f_minutes', 'f_seconds', 'f_sound', 'hidecontrols', 'nosegments', 'order', 'pause', 'position', 'remove', 'repeat',
        'reset', 'resume', 'segmentn', 'showcontrols', 'skip', 'start', 'statusfinished', 'statuspaused', 'templates',
        'trysound', 'unnamed', 'up', 'warning', 'warning_off', 'warning_n', 'template_threeperson', 'template_pairs',
        'template_thinkpairshare', 'template_single', 'templatelabel_person', 'templatelabel_changegroups',
        'templatelabel_changepartners', 'templatelabel_think', 'templatelabel_pair', 'templatelabel_share',
        'templatelabel_timeleft',
    ];

    #[\Override]
    public static function get_id(): string {
        return 'sequence';
    }

    #[\Override]
    public function render(\cm_info $cm, \stdClass $course, \stdClass $record, \context_module $context): string {
        global $OUTPUT, $PAGE;

        $strings = [];
        foreach (self::STRINGS as $key) {
            $strings[$key] = get_string('seq_' . $key, 'mod_classroomtoolbox');
        }
        $strings['sound'] = get_string('sound', 'mod_classroomtoolbox');
        $colours = [];
        foreach (self::COLOURS as $id) {
            $colours[$id] = get_string('seq_colour_' . $id, 'mod_classroomtoolbox');
        }
        $sounds = [];
        foreach (self::SOUNDS as $id) {
            $sounds[$id] = get_string($id === 'none' ? 'seq_sound_none' : (
                in_array($id, ['softchime', 'bell', 'gong'], true) ? 'seq_sound_' . $id : 'sound_' . $id
            ), 'mod_classroomtoolbox');
        }

        // The words are too much for the arguments of js_call_amd() (Moodle warns above 1024 characters), so they
        // are passed in a data attribute.
        $html = $OUTPUT->render_from_template('mod_classroomtoolbox/sequence', [
            'uniqid' => uniqid(),
            'config' => json_encode(['strings' => $strings, 'colours' => $colours, 'sounds' => $sounds]),
        ]);
        $PAGE->requires->js_call_amd('mod_classroomtoolbox/sequence', 'init');
        return $html;
    }
}
