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
 * The page a student reaches by scanning a poll's QR code.
 *
 * There is deliberately no login: the poll is anonymous. NO_MOODLE_COOKIES means Moodle neither reads nor starts a
 * session here, so even a student who is logged in on the same phone is not identified, and nothing is logged.
 * The page is also written out by itself, not inside the theme: a normal Moodle page loads scripts that call the
 * site back with the login of whoever is holding the phone. This one has no scripts and asks for nothing else.
 *
 * The secret in the link is what allows voting. There is no sesskey because there is no session and no user whose
 * name a forged request could act in.
 *
 * @package    mod_classroomtoolbox
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('NO_MOODLE_COOKIES', true);

// phpcs:ignore moodle.Files.RequireLogin.Missing
require_once(__DIR__ . '/../../config.php');

use mod_classroomtoolbox\local\polls;
use mod_classroomtoolbox\local\toolbox;

$token = required_param('t', PARAM_ALPHANUM);
$url = new moodle_url('/mod/classroomtoolbox/vote.php', ['t' => $token]);

$PAGE->set_url($url);
$PAGE->set_context(context_system::instance());

$poll = polls::get_by_token($token);
if ($poll) {
    $record = $DB->get_record('classroomtoolbox', ['id' => $poll->toolboxid]);
    // The link stops working when the teacher switches the Poll tool off.
    if (!$record || !in_array('poll', toolbox::parse($record->tools), true)) {
        $poll = null;
    }
}

// A cookie of our own remembers that this phone has voted in this poll. It holds no identity and the server keeps
// no list of who has one.
$cookie = 'mct_voted_' . substr(hash('sha256', $token), 0, 16);
$voted = isset($_COOKIE[$cookie]);
$open = $poll && polls::is_open($poll);

if ($open && !$voted && data_submitted()) {
    if (polls::vote($poll, optional_param('choice', 0, PARAM_INT))) {
        setcookie($cookie, '1', [
            'expires' => time() + DAYSECS,
            'path' => parse_url($CFG->wwwroot, PHP_URL_PATH) ?: '/',
            'secure' => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    // Reload with a plain request, so that refreshing the page does not send the vote again.
    redirect($url);
}

$choices = [];
if ($open && !$voted) {
    foreach (polls::choices($poll) as $number => $choice) {
        $choices[] = ['number' => $number, 'letter' => chr(64 + $number), 'text' => $choice];
    }
}

$body = $OUTPUT->render_from_template('mod_classroomtoolbox/vote', [
    'action' => $url->out_omit_querystring(),
    'token' => $token,
    'question' => $open ? $poll->question : '',
    'canvote' => $open && !$voted,
    'voted' => $voted,
    'closed' => !$open && !$voted,
    'choices' => $choices,
]);

$css = 'body{margin:0;padding:1rem;font-family:system-ui,sans-serif;font-size:1.125rem;line-height:1.5;'
    . 'background:#fff;color:#1d2125;text-align:center;overflow-wrap:anywhere}'
    . 'main{max-width:32rem;margin:0 auto}h1{font-size:1.5rem}'
    . 'button{display:block;width:100%;margin:0 0 1rem;padding:1.25rem 1rem;border:0;border-radius:.5rem;'
    . 'font:inherit;font-size:1.25rem;background:#0f6cbf;color:#fff}'
    . 'button:focus-visible{outline:3px solid #1d2125;outline-offset:2px}';

send_headers('text/html; charset=utf-8', false);
header('Referrer-Policy: no-referrer');
echo '<!DOCTYPE html><html ' . get_html_lang(true) . '><head><meta charset="utf-8">'
    . '<meta name="viewport" content="width=device-width, initial-scale=1">'
    . '<meta name="robots" content="noindex, nofollow"><link rel="icon" href="data:,">'
    . html_writer::tag('title', get_string('tool_poll', 'mod_classroomtoolbox'))
    . '<style>' . $css . '</style></head><body><main>' . $body . '</main></body></html>';
