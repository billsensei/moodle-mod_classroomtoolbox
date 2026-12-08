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

/**
 * Anonymous polls: one question per toolbox, with two or three choices.
 *
 * Only a total per choice is stored. There is no row per vote, no user id, no address and no time of voting, so who
 * chose what cannot be worked out from the database.
 *
 * @package    mod_classroomtoolbox
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class polls {
    /** @var int Longest question. */
    public const MAX_QUESTION = 255;

    /** @var int Longest choice. */
    public const MAX_CHOICE = 100;

    /** @var int Most votes one poll accepts, a limit on what a script could do with the link. */
    public const MAX_VOTES = 1000;

    /** @var int Seconds after which an open poll closes by itself. */
    public const DURATION = 2 * HOURSECS;

    /**
     * The current poll of a toolbox.
     *
     * @param int $toolboxid Toolbox instance id.
     * @return \stdClass|null
     */
    public static function get(int $toolboxid): ?\stdClass {
        global $DB;

        return $DB->get_record('classroomtoolbox_polls', ['toolboxid' => $toolboxid]) ?: null;
    }

    /**
     * The poll a voting link belongs to.
     *
     * @param string $token The secret part of the link.
     * @return \stdClass|null
     */
    public static function get_by_token(string $token): ?\stdClass {
        global $DB;

        if ($token === '') {
            return null;
        }
        return $DB->get_record('classroomtoolbox_polls', ['token' => $token]) ?: null;
    }

    /**
     * Whether a poll still takes votes.
     *
     * @param \stdClass $poll Poll record.
     * @return bool
     */
    public static function is_open(\stdClass $poll): bool {
        return !empty($poll->isopen) && $poll->timeopened > time() - self::DURATION;
    }

    /**
     * The choices of a poll.
     *
     * @param \stdClass $poll Poll record.
     * @return string[] Two or three choices, keyed 1 to 3.
     */
    public static function choices(\stdClass $poll): array {
        $choices = [1 => $poll->choice1, 2 => $poll->choice2];
        if ((string) $poll->choice3 !== '') {
            $choices[3] = $poll->choice3;
        }
        return $choices;
    }

    /**
     * Tidy typed text: strip tags, collapse white space, trim and shorten.
     *
     * @param string $text Raw text.
     * @param int $length Longest allowed.
     * @return string Possibly empty.
     */
    public static function clean(string $text, int $length): string {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)));
        return trim(\core_text::substr($text, 0, $length));
    }

    /**
     * Start a new poll, replacing the previous one. It gets a new voting link.
     *
     * @param int $toolboxid Toolbox instance id.
     * @param string $question The question.
     * @param string[] $choices Choices; empty ones are ignored.
     * @return \stdClass The new poll.
     */
    public static function start(int $toolboxid, string $question, array $choices): \stdClass {
        global $DB;

        $question = self::clean($question, self::MAX_QUESTION);
        $choices = array_map(fn($choice) => self::clean((string) $choice, self::MAX_CHOICE), $choices);
        $choices = array_values(array_filter($choices, 'strlen'));
        if ($question === '' || count($choices) < 2 || count($choices) > 3) {
            throw new \moodle_exception('poll_invalid', 'mod_classroomtoolbox');
        }

        $transaction = $DB->start_delegated_transaction();
        self::delete($toolboxid);
        $DB->insert_record('classroomtoolbox_polls', (object) [
            'toolboxid' => $toolboxid,
            'question' => $question,
            'choice1' => $choices[0],
            'choice2' => $choices[1],
            'choice3' => $choices[2] ?? '',
            'votes1' => 0,
            'votes2' => 0,
            'votes3' => 0,
            'token' => random_string(20),
            'isopen' => 1,
            'timeopened' => time(),
        ]);
        $transaction->allow_commit();
        return self::get($toolboxid);
    }

    /**
     * Stop taking votes. A closed poll cannot be opened again, so results seen cannot be compared with later ones.
     *
     * @param int $toolboxid Toolbox instance id.
     */
    public static function close(int $toolboxid): void {
        global $DB;

        $DB->set_field('classroomtoolbox_polls', 'isopen', 0, ['toolboxid' => $toolboxid]);
    }

    /**
     * Remove the poll of a toolbox, with its results.
     *
     * @param int $toolboxid Toolbox instance id.
     */
    public static function delete(int $toolboxid): void {
        global $DB;

        $DB->delete_records('classroomtoolbox_polls', ['toolboxid' => $toolboxid]);
    }

    /**
     * Count one vote.
     *
     * The total is raised in a single statement, so votes arriving together are all counted. Nothing else about the
     * vote is written.
     *
     * @param \stdClass $poll Poll record.
     * @param int $choice 1, 2 or 3.
     * @return bool False when the poll is closed or full, or there is no such choice.
     */
    public static function vote(\stdClass $poll, int $choice): bool {
        global $DB;

        $current = self::get_by_token($poll->token);
        if (!$current || !self::is_open($current) || !array_key_exists($choice, self::choices($current))) {
            return false;
        }
        if ($current->votes1 + $current->votes2 + $current->votes3 >= self::MAX_VOTES) {
            return false;
        }
        $field = 'votes' . $choice;
        $DB->execute(
            "UPDATE {classroomtoolbox_polls} SET {$field} = {$field} + 1 WHERE id = ? AND isopen = 1",
            [$current->id]
        );
        return true;
    }

    /**
     * The QR code of an address, as an image for the page.
     *
     * The QR library in Moodle fails on some servers (PHP 8.4 with the JIT compiler set to 1235). Then there is no
     * picture, rather than a broken one or an error: the screen still shows the address.
     *
     * @param string $url The address.
     * @return string A data URI, or an empty string when the code could not be drawn.
     */
    public static function qr(string $url): string {
        set_error_handler(function (int $severity, string $message): bool {
            throw new \ErrorException($message, 0, $severity);
        });
        try {
            $qrcode = new \core_qrcode($url);
            return 'data:image/svg+xml;base64,' . base64_encode($qrcode->getBarcodeSVGcode(8, 8, 'black'));
        } catch (\Throwable $e) {
            return '';
        } finally {
            restore_error_handler();
        }
    }

    /**
     * What the teacher's screen may know about the poll.
     *
     * While the poll is open only the number of votes is given, never how they are split: watching the split change as
     * a student taps would show what that student chose.
     *
     * @param int $toolboxid Toolbox instance id.
     * @return array status (none, open or closed), question, choices, total, results, url and qr.
     */
    public static function state(int $toolboxid): array {
        $state = ['status' => 'none', 'question' => '', 'choices' => [], 'total' => 0, 'results' => [],
            'url' => '', 'qr' => ''];
        $poll = self::get($toolboxid);
        if (!$poll) {
            return $state;
        }
        $open = self::is_open($poll);
        $choices = self::choices($poll);
        $state['status'] = $open ? 'open' : 'closed';
        $state['question'] = $poll->question;
        $state['choices'] = array_values($choices);
        foreach (array_keys($choices) as $number) {
            $votes = (int) $poll->{'votes' . $number};
            $state['total'] += $votes;
            if (!$open) {
                $state['results'][] = $votes;
            }
        }
        if ($open) {
            $url = new \moodle_url('/mod/classroomtoolbox/vote.php', ['t' => $poll->token]);
            $state['url'] = $url->out(false);
            $state['qr'] = self::qr($state['url']);
        }
        return $state;
    }
}
