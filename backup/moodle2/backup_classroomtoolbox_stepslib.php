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
 * Backup structure step for mod_classroomtoolbox.
 *
 * @package    mod_classroomtoolbox
 * @category   backup
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Defines the backup structure.
 *
 * @package    mod_classroomtoolbox
 * @category   backup
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_classroomtoolbox_activity_structure_step extends backup_activity_structure_step {
    /**
     * Define the structure.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $classroomtoolbox = new backup_nested_element('classroomtoolbox', ['id'], [
            'name', 'intro', 'introformat', 'tools', 'timerpresets', 'usenrolled', 'nameformat', 'colorscheme', 'names',
            'timemodified',
        ]);
        $scores = new backup_nested_element('scores');
        $score = new backup_nested_element(
            'score',
            ['id'],
            ['label', 'members', 'score', 'sortorder', 'timecreated', 'timemodified']
        );
        $classroomtoolbox->add_child($scores);
        $scores->add_child($score);
        $polls = new backup_nested_element('polls');
        // The voting link is left out: a restored poll is closed and gets a new one.
        $poll = new backup_nested_element(
            'poll',
            ['id'],
            ['question', 'choice1', 'choice2', 'choice3', 'votes1', 'votes2', 'votes3', 'timeopened']
        );
        $classroomtoolbox->add_child($polls);
        $polls->add_child($poll);

        $classroomtoolbox->set_source_table('classroomtoolbox', ['id' => backup::VAR_ACTIVITYID]);
        // The scoreboard can hold the names of real students, so it is only backed up together with the user data.
        // (Duplicating an activity does not include user data. The typed names list is a setting of the wheel, so it
        // is always kept.)
        if ($this->get_setting_value('userinfo')) {
            $score->set_source_table('classroomtoolbox_scores', ['toolboxid' => backup::VAR_PARENTID], 'sortorder ASC');
            $poll->set_source_table('classroomtoolbox_polls', ['toolboxid' => backup::VAR_PARENTID]);
        }
        $classroomtoolbox->annotate_files('mod_classroomtoolbox', 'intro', null);
        return $this->prepare_activity_structure($classroomtoolbox);
    }
}
