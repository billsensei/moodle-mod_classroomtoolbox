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
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(get_poll::class)]
#[CoversClass(start_poll::class)]
#[CoversClass(close_poll::class)]
#[CoversClass(delete_poll::class)]
/**
 * Tests for the poll web services.
 *
 * @package    mod_classroomtoolbox
 * @category   test
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \mod_classroomtoolbox\external\get_poll
 * @covers \mod_classroomtoolbox\external\start_poll
 * @covers \mod_classroomtoolbox\external\close_poll
 * @covers \mod_classroomtoolbox\external\delete_poll
 */
final class poll_external_test extends \advanced_testcase {
    /**
     * A teacher can start, read, close and remove a poll.
     */
    public function test_teacher_runs_a_poll(): void {
        $this->resetAfterTest();
        $gen = self::getDataGenerator();
        $course = $gen->create_course();
        $toolbox = $gen->create_module('classroomtoolbox', ['course' => $course->id, 'tools' => 'poll']);
        $this->setUser($gen->create_and_enrol($course, 'teacher'));

        $clean = fn($returns, $value) => external_api::clean_returnvalue($returns, $value);
        $state = $clean(start_poll::execute_returns(), start_poll::execute($toolbox->id, 'Q & A', ['Yes', 'No']));
        $this->assertSame('open', $state['status']);
        $this->assertSame('Q & A', $state['question']);
        $read = $clean(get_poll::execute_returns(), get_poll::execute($toolbox->id));
        // The picture of the QR code is drawn differently each time; the address in it is the same.
        unset($state['qr'], $read['qr']);
        $this->assertSame($state, $read);
        $state = $clean(close_poll::execute_returns(), close_poll::execute($toolbox->id));
        $this->assertSame([0, 0], $state['results']);
        $state = $clean(delete_poll::execute_returns(), delete_poll::execute($toolbox->id));
        $this->assertSame('none', $state['status']);
    }

    /**
     * Students cannot use the services.
     */
    public function test_students_are_refused(): void {
        $this->resetAfterTest();
        $gen = self::getDataGenerator();
        $course = $gen->create_course();
        $toolbox = $gen->create_module('classroomtoolbox', ['course' => $course->id, 'tools' => 'poll']);
        $this->setUser($gen->create_and_enrol($course, 'student'));
        $calls = [
            fn() => get_poll::execute($toolbox->id),
            fn() => start_poll::execute($toolbox->id, 'Q', ['A', 'B']),
            fn() => close_poll::execute($toolbox->id),
            fn() => delete_poll::execute($toolbox->id),
        ];
        foreach ($calls as $call) {
            try {
                $call();
                $this->fail('A student was let in');
            } catch (\moodle_exception $e) {
                $this->assertInstanceOf(\require_login_exception::class, $e);
            }
        }
    }

    /**
     * Without the poll capability a teacher can look but not change, and nothing works with the tool switched off.
     */
    public function test_capability_and_tool_switch(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = self::getDataGenerator();
        $course = $gen->create_course();
        $toolbox = $gen->create_module('classroomtoolbox', ['course' => $course->id, 'tools' => 'poll']);
        $this->setUser($gen->create_and_enrol($course, 'teacher'));
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'teacher']);
        assign_capability('mod/classroomtoolbox:managepoll', CAP_PROHIBIT, $roleid, \context_course::instance($course->id));

        $this->assertSame('none', get_poll::execute($toolbox->id)['status']);
        try {
            start_poll::execute($toolbox->id, 'Q', ['A', 'B']);
            $this->fail('Started without the capability');
        } catch (\required_capability_exception $e) {
            $this->assertStringContainsString('Start and close anonymous polls', $e->getMessage());
        }

        $DB->set_field('classroomtoolbox', 'tools', 'wheel', ['id' => $toolbox->id]);
        $this->expectExceptionMessage(get_string('pollnotenabled', 'mod_classroomtoolbox'));
        get_poll::execute($toolbox->id);
    }
}
