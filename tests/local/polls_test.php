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

namespace mod_classroomtoolbox\local;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(polls::class)]
/**
 * Tests for the anonymous poll.
 *
 * @package    mod_classroomtoolbox
 * @category   test
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \mod_classroomtoolbox\local\polls
 */
final class polls_test extends \advanced_testcase {
    /**
     * A toolbox with the poll switched on.
     *
     * @return int Instance id.
     */
    private function toolbox(): int {
        $course = self::getDataGenerator()->create_course();
        return (int) self::getDataGenerator()->create_module('classroomtoolbox', ['course' => $course->id, 'tools' => 'poll'])->id;
    }

    /**
     * Votes are counted as totals, and the split is not given out until the poll is closed.
     */
    public function test_results_are_hidden_while_open(): void {
        $this->resetAfterTest();
        $id = $this->toolbox();
        $poll = polls::start($id, 'Tea or coffee?', ['Tea', 'Coffee', '']);
        $this->assertTrue(polls::vote($poll, 1));
        $this->assertTrue(polls::vote($poll, 2));
        $this->assertTrue(polls::vote($poll, 2));

        $state = polls::state($id);
        $this->assertSame('open', $state['status']);
        $this->assertSame(3, $state['total']);
        $this->assertSame([], $state['results']);
        $this->assertStringContainsString('/mod/classroomtoolbox/vote.php?t=' . $poll->token, $state['url']);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $state['qr']);

        polls::close($id);
        $state = polls::state($id);
        $this->assertSame('closed', $state['status']);
        $this->assertSame([1, 2], $state['results']);
        $this->assertSame('', $state['url']);
        $this->assertSame('', $state['qr']);
    }

    /**
     * Nothing about a single vote is stored: no new rows anywhere and no column that could say who or when.
     */
    public function test_a_vote_only_changes_a_total(): void {
        global $DB;
        $this->resetAfterTest();
        $id = $this->toolbox();
        $before = polls::start($id, 'Q', ['A', 'B']);
        $this->assertSame(
            ['id', 'toolboxid', 'question', 'choice1', 'choice2', 'choice3', 'votes1', 'votes2', 'votes3', 'token',
                'isopen', 'timeopened'],
            array_keys($DB->get_columns('classroomtoolbox_polls'))
        );
        $logs = $this->redirectEvents();
        polls::vote($before, 2);
        $this->assertSame([], $logs->get_events());
        $after = polls::get($id);
        $this->assertEquals(1, $after->votes2);
        $after->votes2 = $before->votes2;
        $this->assertEquals($before, $after);
    }

    /**
     * Votes are refused for a missing choice, a closed, expired or replaced poll, and a full one.
     */
    public function test_votes_that_do_not_count(): void {
        global $DB;
        $this->resetAfterTest();
        $id = $this->toolbox();
        $first = polls::start($id, 'Q', ['A', 'B']);
        $this->assertFalse(polls::vote($first, 0));
        $this->assertFalse(polls::vote($first, 3));

        $second = polls::start($id, 'Q again', ['A', 'B', 'C']);
        $this->assertNotSame($first->token, $second->token);
        $this->assertFalse(polls::vote($first, 1));
        $this->assertTrue(polls::vote($second, 3));

        $DB->set_field('classroomtoolbox_polls', 'votes1', polls::MAX_VOTES - 1, ['id' => $second->id]);
        $this->assertFalse(polls::vote($second, 1));

        $third = polls::start($id, 'Q', ['A', 'B']);
        $DB->set_field('classroomtoolbox_polls', 'timeopened', time() - polls::DURATION - 1, ['id' => $third->id]);
        $this->assertFalse(polls::vote($third, 1));
        $this->assertSame('closed', polls::state($id)['status']);

        $fourth = polls::start($id, 'Q', ['A', 'B']);
        polls::close($id);
        $this->assertFalse(polls::vote($fourth, 1));
        $this->assertSame(0, polls::state($id)['total']);
    }

    /**
     * A poll needs a question and two or three choices.
     */
    public function test_start_needs_a_question_and_choices(): void {
        $this->resetAfterTest();
        $id = $this->toolbox();
        $bad = [['', ['A', 'B']], ['Q', ['A', ' ']], ['Q', ['A', 'B', 'C', 'D']], ['<b></b>', ['A', 'B']]];
        foreach ($bad as [$question, $choices]) {
            try {
                polls::start($id, $question, $choices);
                $this->fail('Accepted: ' . $question . ' / ' . implode(',', $choices));
            } catch (\moodle_exception $e) {
                $this->assertSame('poll_invalid', $e->errorcode);
            }
        }
        $poll = polls::start($id, str_repeat('q', 300), [' <i>Yes</i> ', str_repeat('n', 150)]);
        $this->assertSame(polls::MAX_QUESTION, \core_text::strlen($poll->question));
        $this->assertSame('Yes', $poll->choice1);
        $this->assertSame(polls::MAX_CHOICE, \core_text::strlen($poll->choice2));
    }

    /**
     * Deleting the activity and resetting the course remove its poll only.
     */
    public function test_delete_and_reset(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/classroomtoolbox/lib.php');
        $this->resetAfterTest();
        [$mine, $theirs, $gone] = [$this->toolbox(), $this->toolbox(), $this->toolbox()];
        foreach ([$mine, $theirs, $gone] as $id) {
            polls::start($id, 'Q', ['A', 'B']);
        }
        classroomtoolbox_delete_instance($gone);
        $this->assertNull(polls::get($gone));

        global $DB;
        $courseid = $DB->get_field('classroomtoolbox', 'course', ['id' => $mine]);
        classroomtoolbox_reset_userdata((object) ['courseid' => $courseid, 'reset_classroomtoolbox' => 1]);
        $this->assertNull(polls::get($mine));
        $this->assertNotNull(polls::get($theirs));

        \mod_classroomtoolbox\privacy\provider::delete_data_for_all_users_in_context(
            \context_module::instance(get_coursemodule_from_instance('classroomtoolbox', $theirs)->id)
        );
        $this->assertNull(polls::get($theirs));
    }
}
