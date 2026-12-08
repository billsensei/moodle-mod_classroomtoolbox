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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Restore structure step for mod_classroomtoolbox.
 *
 * @package    mod_classroomtoolbox
 * @category   backup
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/classroomtoolbox/lib.php');

/**
 * Defines the restore structure.
 *
 * @package    mod_classroomtoolbox
 * @category   backup
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_classroomtoolbox_activity_structure_step extends restore_activity_structure_step {
    /**
     * Define the paths.
     *
     * @return array
     */
    protected function define_structure() {
        return $this->prepare_activity_structure([
            new restore_path_element('classroomtoolbox', '/activity/classroomtoolbox'),
            new restore_path_element('classroomtoolbox_score', '/activity/classroomtoolbox/scores/score'),
            new restore_path_element('classroomtoolbox_poll', '/activity/classroomtoolbox/polls/poll'),
        ]);
    }

    /**
     * Restore the instance row.
     *
     * @param array $data Row data.
     */
    protected function process_classroomtoolbox($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->get_courseid();
        $data->usenrolled = empty($data->usenrolled) ? 0 : 1;
        $data->nameformat = classroomtoolbox_clean_name_format($data->nameformat ?? null);
        $data->colorscheme = classroomtoolbox_clean_color_scheme($data->colorscheme ?? null);
        $data->names = classroomtoolbox_clean_names($data->names ?? '');
        $data->timerpresets = classroomtoolbox_clean_timer_presets($data->timerpresets ?? null);
        $data->tools = \mod_classroomtoolbox\local\toolbox::serialise(explode(',', $data->tools ?? ''));
        $data->timemodified = $this->apply_date_offset($data->timemodified);
        $newitemid = $DB->insert_record('classroomtoolbox', $data);
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Restore one scoreboard entry.
     *
     * @param array $data Row data.
     */
    protected function process_classroomtoolbox_score($data) {
        global $DB;

        $data = (object) $data;
        unset($data->id);
        $data->toolboxid = $this->get_new_parentid('classroomtoolbox');
        $data->label = \mod_classroomtoolbox\local\scores::clean_label((string) $data->label);
        $data->members = \mod_classroomtoolbox\local\scores::clean_members((string) ($data->members ?? ''));
        $limit = \mod_classroomtoolbox\local\scores::LIMIT;
        $data->score = max(-$limit, min($limit, (int) $data->score));
        // Same limits as adding entries by hand: no empty or repeated names, and no more than the maximum.
        $taken = array_map(
            fn($label) => \core_text::strtolower($label),
            $DB->get_fieldset_select('classroomtoolbox_scores', 'label', 'toolboxid = ?', [$data->toolboxid])
        );
        if (
            $data->label !== ''
            && count($taken) < \mod_classroomtoolbox\local\scores::MAX_ENTRIES
            && !in_array(\core_text::strtolower($data->label), $taken, true)
        ) {
            $DB->insert_record('classroomtoolbox_scores', $data);
        }
    }

    /**
     * Restore the poll, closed.
     *
     * @param array $data Row data.
     */
    protected function process_classroomtoolbox_poll($data) {
        global $DB;

        $data = (object) $data;
        unset($data->id);
        $polls = \mod_classroomtoolbox\local\polls::class;
        $data->toolboxid = $this->get_new_parentid('classroomtoolbox');
        $data->question = $polls::clean((string) $data->question, $polls::MAX_QUESTION);
        foreach ([1, 2, 3] as $number) {
            $data->{'choice' . $number} = $polls::clean((string) ($data->{'choice' . $number} ?? ''), $polls::MAX_CHOICE);
            $data->{'votes' . $number} = max(0, min($polls::MAX_VOTES, (int) ($data->{'votes' . $number} ?? 0)));
        }
        $data->token = random_string(20);
        $data->isopen = 0;
        $data->timeopened = (int) $data->timeopened;
        $usable = $data->question !== '' && $data->choice1 !== '' && $data->choice2 !== '';
        if ($usable && !$polls::get($data->toolboxid)) {
            $DB->insert_record('classroomtoolbox_polls', $data);
        }
    }

    /**
     * Restore the intro files.
     */
    protected function after_execute() {
        $this->add_related_files('mod_classroomtoolbox', 'intro', null);
    }
}
