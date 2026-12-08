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

/**
 * Tests for backing up and restoring a mod_classroomtoolbox activity (via duplication).
 *
 * @package    mod_classroomtoolbox
 * @category   test
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_classroomtoolbox;

use PHPUnit\Framework\Attributes\CoversNothing;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/lib.php');

#[CoversNothing]
/**
 * Backup and restore tests.
 *
 * @package    mod_classroomtoolbox
 * @category   test
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @coversNothing
 */
final class backup_test extends \advanced_testcase {
    /**
     * Duplicate an activity the way the course page does. Moodle 5.2 replaced duplicate_module() (now deprecated) with
     * a method of cmactions; older versions only have the function.
     *
     * @param \stdClass $course The course.
     * @param int $cmid Course module id.
     * @return \cm_info|null The new course module.
     */
    private function duplicate_activity(\stdClass $course, int $cmid) {
        if (method_exists(\core_courseformat\local\cmactions::class, 'duplicate')) {
            return (new \core_courseformat\local\cmactions($course))->duplicate($cmid);
        }
        return duplicate_module($course, get_fast_modinfo($course)->get_cm($cmid));
    }

    /**
     * Duplicating an activity keeps its settings, including the colour scheme and typed names.
     */
    public function test_duplicate_keeps_settings(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = self::getDataGenerator()->create_course();
        $wheel = self::getDataGenerator()->create_module('classroomtoolbox', [
            'course' => $course->id,
            'name' => 'Original',
            'names' => "Guest A\nGuest B",
            'colorscheme' => 'highcontrast',
            'usenrolled' => 0,
            'tools' => 'wheel,timer',
            'timerpresets' => '0.5,2',
            'nameformat' => 'first',
        ]);
        \mod_classroomtoolbox\local\scores::add($wheel->id, ['Red', 'Blue']);
        $first = \mod_classroomtoolbox\local\scores::get_all($wheel->id)[0];
        \mod_classroomtoolbox\local\scores::update($wheel->id, $first['id'], $first['label'], 7);
        $cm = get_coursemodule_from_instance('classroomtoolbox', $wheel->id, $course->id);

        $newcm = $this->duplicate_activity($course, $cm->id);
        $this->assertNotEmpty($newcm);

        $records = $DB->get_records('classroomtoolbox', ['course' => $course->id], 'id');
        $this->assertCount(2, $records);
        $copy = end($records);
        $this->assertNotEquals($wheel->id, $copy->id);
        $this->assertSame('highcontrast', $copy->colorscheme);
        $this->assertSame("Guest A\nGuest B", $copy->names);
        $this->assertEquals(0, $copy->usenrolled);
        $this->assertSame('wheel,timer', $copy->tools);
        $this->assertSame('0.5,2', $copy->timerpresets);
        $this->assertSame('first', $copy->nameformat);
        // The scoreboard is user data, which duplicating an activity leaves out.
        $this->assertSame([], \mod_classroomtoolbox\local\scores::get_all($copy->id));
        $this->assertCount(2, \mod_classroomtoolbox\local\scores::get_all($wheel->id), 'The original keeps its own entries');
    }

    /**
     * Turn on the user data in a backup or restore plan: the root "users" setting and the activity's own "userinfo"
     * setting, which the activity's backup step reads.
     *
     * @param \base_plan $plan The plan of the backup or restore controller.
     */
    private function include_user_data(\base_plan $plan): void {
        foreach ($plan->get_settings() as $setting) {
            $name = $setting->get_name();
            if ($name === 'users' || str_ends_with($name, '_userinfo')) {
                $setting->set_status(\backup_setting::NOT_LOCKED);
                $setting->set_value(true);
            }
        }
    }

    /**
     * Back up an activity with the user data included and restore it into the same course.
     *
     * @param \stdClass $course The course.
     * @param int $cmid Course module id.
     */
    private function copy_with_user_data(\stdClass $course, int $cmid): void {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        $bc = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $cmid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $this->include_user_data($bc->get_plan());
        $bc->execute_plan();
        $bc->destroy();

        $rc = new \restore_controller(
            $backupid,
            $course->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_CURRENT_ADDING
        );
        $this->include_user_data($rc->get_plan());
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();
    }

    /**
     * A backup that includes user data carries the scoreboard across.
     */
    public function test_restore_with_user_data_keeps_the_scoreboard(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = self::getDataGenerator()->create_course();
        $wheel = self::getDataGenerator()->create_module('classroomtoolbox', ['course' => $course->id, 'tools' => 'scoreboard']);
        \mod_classroomtoolbox\local\scores::add($wheel->id, ['Red', 'Blue']);
        $first = \mod_classroomtoolbox\local\scores::get_all($wheel->id)[0];
        \mod_classroomtoolbox\local\scores::update($wheel->id, $first['id'], $first['label'], 7);
        $cm = get_coursemodule_from_instance('classroomtoolbox', $wheel->id, $course->id);

        $this->copy_with_user_data($course, $cm->id);
        $records = $DB->get_records('classroomtoolbox', ['course' => $course->id], 'id');
        $this->assertCount(2, $records);
        $copy = end($records);
        $this->assertNotEquals($wheel->id, $copy->id);
        $copied = \mod_classroomtoolbox\local\scores::get_all($copy->id);
        $this->assertSame(['Red', 'Blue'], array_column($copied, 'label'));
        $this->assertSame([7, 0], array_column($copied, 'score'));
    }

    /**
     * With user data a poll comes across closed and with a new link; duplicating leaves it out.
     */
    public function test_restore_of_a_poll(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = self::getDataGenerator()->create_course();
        $toolbox = self::getDataGenerator()->create_module('classroomtoolbox', ['course' => $course->id, 'tools' => 'poll']);
        $polls = \mod_classroomtoolbox\local\polls::class;
        $original = $polls::start($toolbox->id, 'Tea?', ['Yes', 'No']);
        $polls::vote($original, 2);
        $cm = get_coursemodule_from_instance('classroomtoolbox', $toolbox->id, $course->id);

        $this->duplicate_activity($course, $cm->id);
        $records = $DB->get_records('classroomtoolbox', ['course' => $course->id], 'id');
        $this->assertNull($polls::get(end($records)->id));

        $this->copy_with_user_data($course, $cm->id);
        $records = $DB->get_records('classroomtoolbox', ['course' => $course->id], 'id');
        $copy = $polls::get(end($records)->id);
        $this->assertSame('Tea?', $copy->question);
        $this->assertEquals([0, 1], [$copy->votes1, $copy->votes2]);
        $this->assertEquals(0, $copy->isopen);
        $this->assertNotSame($original->token, $copy->token);
    }

    /**
     * A backup whose names list is longer than the form allows is trimmed when restored.
     */
    public function test_restore_limits_the_names_list(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = self::getDataGenerator()->create_course();
        $wheel = self::getDataGenerator()->create_module('classroomtoolbox', ['course' => $course->id]);
        // Written straight to the table, as a hand-edited backup would be.
        $names = implode("\n", range(1, CLASSROOMTOOLBOX_MAX_NAMES + 300));
        $DB->set_field('classroomtoolbox', 'names', $names, ['id' => $wheel->id]);
        $cm = get_coursemodule_from_instance('classroomtoolbox', $wheel->id, $course->id);

        $this->duplicate_activity($course, $cm->id);
        $records = $DB->get_records('classroomtoolbox', ['course' => $course->id], 'id');
        $copy = end($records);
        $this->assertNotEquals($wheel->id, $copy->id);
        $this->assertCount(CLASSROOMTOOLBOX_MAX_NAMES, explode("\n", $copy->names));
    }

    /**
     * A backup (with user data) with too many, repeated, empty or out-of-range scoreboard rows is restored within the usual limits.
     */
    public function test_restore_limits_the_scoreboard(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = self::getDataGenerator()->create_course();
        $wheel = self::getDataGenerator()->create_module('classroomtoolbox', ['course' => $course->id]);
        // Written straight to the table, as a hand-edited backup would be.
        $rows = [];
        for ($i = 1; $i <= \mod_classroomtoolbox\local\scores::MAX_ENTRIES + 30; $i++) {
            $rows[] = 'Team ' . $i;
        }
        array_splice($rows, 1, 0, ['TEAM 1', 'team 1', '<b></b>']);
        foreach ($rows as $i => $label) {
            $DB->insert_record('classroomtoolbox_scores', (object) [
                'toolboxid' => $wheel->id, 'label' => $label, 'score' => $i === 0 ? 99999999 : 1, 'sortorder' => $i,
                'timecreated' => 1, 'timemodified' => 1,
            ]);
        }
        $DB->set_field('classroomtoolbox', 'usenrolled', 5, ['id' => $wheel->id]);
        $DB->set_field('classroomtoolbox', 'nameformat', 'bogus', ['id' => $wheel->id]);
        $cm = get_coursemodule_from_instance('classroomtoolbox', $wheel->id, $course->id);

        $this->copy_with_user_data($course, $cm->id);
        $records = $DB->get_records('classroomtoolbox', ['course' => $course->id], 'id');
        $copy = end($records);
        $this->assertNotEquals($wheel->id, $copy->id);
        $this->assertEquals(1, $copy->usenrolled);
        $this->assertSame('full', $copy->nameformat);
        $copied = \mod_classroomtoolbox\local\scores::get_all($copy->id);
        $this->assertCount(\mod_classroomtoolbox\local\scores::MAX_ENTRIES, $copied);
        $labels = array_column($copied, 'label');
        $this->assertSame(count($labels), count(array_unique(array_map('mb_strtolower', $labels))), 'No repeated names');
        $this->assertNotContains('', $labels);
        $this->assertSame(\mod_classroomtoolbox\local\scores::LIMIT, max(array_column($copied, 'score')));
    }
}
