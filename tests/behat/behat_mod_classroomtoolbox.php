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
 * Behat steps for mod_classroomtoolbox.
 *
 * @package    mod_classroomtoolbox
 * @category   test
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Gherkin\Node\TableNode;
use Behat\Mink\Exception\ExpectationException;

/**
 * Behat steps for the Classroom Toolbox scoreboard.
 *
 * @package    mod_classroomtoolbox
 * @category   test
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_mod_classroomtoolbox extends behat_base {
    /**
     * Put entries on a toolbox's scoreboard.
     *
     * @Given /^the scoreboard of "(?P<name>(?:[^"]|\\")*)" has these entries:$/
     * @param string $name Activity name.
     * @param TableNode $table Columns label and score.
     */
    public function the_scoreboard_has_these_entries(string $name, TableNode $table): void {
        global $DB;

        $toolbox = $DB->get_record('classroomtoolbox', ['name' => $this->escape($name)], '*', MUST_EXIST);
        $generator = \testing_util::get_data_generator()->get_plugin_generator('mod_classroomtoolbox');
        foreach ($table->getHash() as $row) {
            $generator->create_score($toolbox->id, $row['label'], (int) $row['score']);
        }
    }

    /**
     * Start a poll in a toolbox.
     *
     * @Given /^the poll of "(?P<name>[^"]*)" asks "(?P<question>[^"]*)" with choices "(?P<choices>[^"]*)"$/
     * @param string $name Activity name.
     * @param string $question The question.
     * @param string $choices Comma-separated choices.
     */
    public function the_poll_asks(string $name, string $question, string $choices): void {
        global $DB;

        $id = $DB->get_field('classroomtoolbox', 'id', ['name' => $name], MUST_EXIST);
        \mod_classroomtoolbox\local\polls::start($id, $question, explode(', ', $choices));
    }

    /**
     * Count a vote, as if another phone had sent it.
     *
     * @When /^the poll of "(?P<name>[^"]*)" receives a vote for choice "(?P<choice>\d)"$/
     * @param string $name Activity name.
     * @param string $choice 1, 2 or 3.
     */
    public function the_poll_receives_a_vote(string $name, string $choice): void {
        global $DB;

        $id = $DB->get_field('classroomtoolbox', 'id', ['name' => $name], MUST_EXIST);
        \mod_classroomtoolbox\local\polls::vote(\mod_classroomtoolbox\local\polls::get($id), (int) $choice);
    }

    /**
     * Go where the QR code of the current poll leads.
     *
     * @When /^I open the poll voting page of "(?P<name>[^"]*)"$/
     * @param string $name Activity name.
     */
    public function i_open_the_poll_voting_page(string $name): void {
        global $DB;

        $id = $DB->get_field('classroomtoolbox', 'id', ['name' => $name], MUST_EXIST);
        $token = \mod_classroomtoolbox\local\polls::get($id)->token;
        $this->execute('behat_general::i_visit', ['/mod/classroomtoolbox/vote.php?t=' . $token]);
    }

    /**
     * Note the picture of the QR code as it is now.
     *
     * @When I remember the QR code on the screen
     */
    public function i_remember_the_qr_code(): void {
        $this->wait_for_pending_js();
        $this->execute_script('window.mctQr = document.querySelector(\'[data-region="poll-qr"]\').src;');
    }

    /**
     * Check that the QR code is the very same picture as when it was noted.
     *
     * @Then the QR code on the screen should not have changed
     */
    public function the_qr_code_should_not_have_changed(): void {
        if (!$this->evaluate_script('window.mctQr === document.querySelector(\'[data-region="poll-qr"]\').src')) {
            throw new ExpectationException('The QR code was redrawn', $this->getSession());
        }
    }

    /**
     * Check the order of the entries on the board, top first.
     *
     * @Then /^the scoreboard order should be "(?P<order>(?:[^"]|\\")*)"$/
     * @param string $order Comma-separated labels.
     */
    public function the_scoreboard_order_should_be(string $order): void {
        $this->wait_for_pending_js();
        $actual = json_decode($this->evaluate_script(
            'JSON.stringify([...document.querySelectorAll(\'[data-region="score-list"] li\')].map(function (li) {' .
            ' var input = li.querySelector(\'[data-field="label"]\');' .
            ' return input ? input.value : li.querySelector(\'.mod_classroomtoolbox-score-label\').textContent; }))'
        ));
        $expected = array_map('trim', explode(',', $this->escape($order)));
        if ($actual !== $expected) {
            throw new ExpectationException(
                'The scoreboard order is "' . implode(', ', (array) $actual) . '", not "' . implode(', ', $expected) . '"',
                $this->getSession()
            );
        }
    }

    /**
     * Check that each of some pieces of text is found in the name of at least one scoreboard entry (the names are in
     * text boxes for a teacher, so the page text does not include them).
     *
     * @Then /^the scoreboard names should include "(?P<texts>(?:[^"]|\\")*)"$/
     * @param string $texts Pieces of text separated by " | ".
     */
    public function the_scoreboard_names_should_include(string $texts): void {
        $this->wait_for_pending_js();
        $actual = json_decode($this->evaluate_script(
            'JSON.stringify([...document.querySelectorAll(\'[data-region="score-list"] li [data-field="label"]\')]' .
            '.map(function (input) { return input.value; }))'
        ));
        foreach (explode(' | ', $this->escape($texts)) as $text) {
            $found = array_filter((array) $actual, fn($label) => str_contains($label, $text));
            if (!$found) {
                throw new ExpectationException(
                    'No scoreboard name includes "' . $text . '"; the names are: ' . implode(' | ', (array) $actual),
                    $this->getSession()
                );
            }
        }
    }

    /**
     * Check that one element sits on the same line as another (their tops are within a few pixels).
     *
     * @Then /^"(?P<first>[^"]+)" should be on the same line as "(?P<second>[^"]+)"$/
     * @param string $first CSS selector.
     * @param string $second CSS selector.
     */
    public function should_be_on_the_same_line_as(string $first, string $second): void {
        $this->wait_for_pending_js();
        $tops = json_decode($this->evaluate_script(
            'JSON.stringify([' . json_encode($first) . ', ' . json_encode($second) . '].map(function(css) {' .
            ' return Math.round(document.querySelector(css).getBoundingClientRect().top); }))'
        ));
        if (abs($tops[0] - $tops[1]) > 4) {
            throw new ExpectationException(
                '"' . $first . '" is at ' . $tops[0] . ' px and "' . $second . '" at ' . $tops[1] . ' px: not on the same line',
                $this->getSession()
            );
        }
    }

    /**
     * Check that one element sits below another and is not beside it.
     *
     * @Then /^"(?P<lower>[^"]+)" should be below "(?P<upper>[^"]+)"$/
     * @param string $lower CSS selector of the element that should be lower.
     * @param string $upper CSS selector of the element that should be higher.
     */
    public function should_be_below(string $lower, string $upper): void {
        $this->wait_for_pending_js();
        $rects = json_decode($this->evaluate_script(
            'JSON.stringify([' . json_encode($lower) . ', ' . json_encode($upper) . '].map(function(css) {' .
            ' var r = document.querySelector(css).getBoundingClientRect(); return {top: r.top, bottom: r.bottom}; }))'
        ));
        if ($rects[0]->top < $rects[1]->bottom - 1) {
            throw new ExpectationException(
                '"' . $lower . '" (top ' . round($rects[0]->top) . ' px) is not below "' . $upper . '" (bottom ' .
                round($rects[1]->bottom) . ' px)',
                $this->getSession()
            );
        }
    }

    /**
     * Check the points of one entry.
     *
     * @Then /^the scoreboard score of "(?P<label>(?:[^"]|\\")*)" should be "(?P<score>-?\d+)"$/
     * @param string $label Entry label.
     * @param string $score Expected points.
     */
    public function the_scoreboard_score_should_be(string $label, string $score): void {
        $this->wait_for_pending_js();
        $actual = $this->evaluate_script(
            '(function () { var found = null;' .
            ' document.querySelectorAll(\'[data-region="score-list"] li\').forEach(function (li) {' .
            ' var input = li.querySelector(\'[data-field="label"]\');' .
            ' var name = input ? input.value : li.querySelector(\'.mod_classroomtoolbox-score-label\').textContent;' .
            ' if (name === ' . json_encode($this->escape($label)) . ') {' .
            ' var points = li.querySelector(\'input[data-field="points"]\');' .
            ' found = points ? points.value : li.querySelector(\'.mod_classroomtoolbox-score-points\').textContent; } });' .
            ' return found; })()'
        );
        if ((string) $actual !== $score) {
            throw new ExpectationException(
                'The score of "' . $label . '" is "' . var_export($actual, true) . '", not "' . $score . '"',
                $this->getSession()
            );
        }
    }

    /**
     * Press a key while an element has the focus (the page scripts listen for the keydown event).
     *
     * @When /^I press the "(?P<key>Tab|Shift\+Tab|Escape)" key in "(?P<selector>(?:[^"]|\\")*)"$/
     * @param string $key Tab, Shift+Tab or Escape.
     * @param string $selector CSS selector of the element receiving the key.
     */
    public function i_press_the_key_in(string $key, string $selector): void {
        $shift = $key === 'Shift+Tab';
        $name = $shift ? 'Tab' : $key;
        $this->evaluate_script(
            '(function () { var el = document.querySelector(' . json_encode($this->escape($selector)) . ');' .
            ' el.dispatchEvent(new KeyboardEvent(\'keydown\', {key: ' . json_encode($name) . ', shiftKey: ' .
            ($shift ? 'true' : 'false') . ', bubbles: true, cancelable: true})); })()'
        );
    }

    /**
     * Check which element has the keyboard focus.
     *
     * @Then /^the focus should be on "(?P<selector>(?:[^"]|\\")*)"$/
     * @param string $selector CSS selector.
     */
    public function the_focus_should_be_on(string $selector): void {
        $this->wait_for_pending_js();
        $has = $this->evaluate_script(
            'document.activeElement === document.querySelector(' . json_encode($this->escape($selector)) . ')'
        );
        if (!$has) {
            throw new ExpectationException('The focus is not on "' . $selector . '"', $this->getSession());
        }
    }

    /**
     * Check whether an element is inert (not focusable and hidden from assistive technology).
     *
     * @Then /^"(?P<selector>(?:[^"]|\\")*)" should (?P<not>not )?be inert$/
     * @param string $selector CSS selector.
     * @param string $not "not " when it must not be inert.
     */
    public function should_be_inert(string $selector, string $not = ''): void {
        $inert = $this->evaluate_script(
            '!!document.querySelector(' . json_encode($this->escape($selector)) . ').closest(\'[inert]\')'
        );
        if ((bool) $inert === ($not !== '')) {
            throw new ExpectationException(
                '"' . $selector . '" is ' . ($inert ? '' : 'not ') . 'inert',
                $this->getSession()
            );
        }
    }

    /**
     * Check the size of an element on the page, in CSS pixels.
     *
     * @Then /^"(?P<selector>(?:[^"]|\\")*)" should be at (?P<limit>least|most) "(?P<pixels>\d+)" pixels (?P<side>wide|high)$/
     * @param string $selector CSS selector.
     * @param string $limit "least" or "most".
     * @param string $pixels The size limit.
     * @param string $side "wide" or "high".
     */
    public function should_be_pixels(string $selector, string $limit, string $pixels, string $side): void {
        $size = (float) $this->evaluate_script(
            'document.querySelector(' . json_encode($this->escape($selector)) . ').getBoundingClientRect().'
            . ($side === 'wide' ? 'width' : 'height')
        );
        if (($limit === 'least' && $size < (float) $pixels) || ($limit === 'most' && $size > (float) $pixels)) {
            throw new ExpectationException(
                '"' . $selector . '" is ' . round($size) . ' pixels ' . $side . ', not at ' . $limit . ' ' . $pixels,
                $this->getSession()
            );
        }
    }

    /**
     * Check that an element sits in the middle of another one, across and down.
     *
     * @Then /^"(?P<selector>[^"]+)" should be centred (?P<axis>across and down |across |down )?in "(?P<container>[^"]+)"$/
     * @param string $selector CSS selector of the element.
     * @param string $axis "across ", "down " or "across and down " (the default is both).
     * @param string $container CSS selector of the element it sits in.
     */
    public function should_be_centred_in(string $selector, string $axis, string $container): void {
        $axis = trim($axis) ?: 'across and down';
        $gap = json_decode($this->evaluate_script(
            '(function() {'
            . 'var a = document.querySelector(' . json_encode($this->escape($selector)) . ').getBoundingClientRect();'
            . 'var b = document.querySelector(' . json_encode($this->escape($container)) . ').getBoundingClientRect();'
            . 'return JSON.stringify({x: (a.left + a.right) / 2 - (b.left + b.right) / 2,'
            . ' y: (a.top + a.bottom) / 2 - (b.top + b.bottom) / 2});'
            . '})()'
        ), true);
        $off = [];
        if ($axis !== 'down' && abs($gap['x']) > 3) {
            $off[] = round($gap['x']) . ' pixels across';
        }
        if ($axis !== 'across' && abs($gap['y']) > 3) {
            $off[] = round($gap['y']) . ' pixels down';
        }
        if ($off) {
            throw new ExpectationException(
                '"' . $selector . '" is not centred in "' . $container . '": it is off by ' . implode(' and ', $off),
                $this->getSession()
            );
        }
    }

    /**
     * Switch on the layout the Full screen button gives, without asking the browser for real full screen (a test
     * browser keeps a small screen), and let the tools draw themselves again at the new size. Real full screen
     * puts the toolbox over the whole window; so does this.
     *
     * @When /^I switch on the full screen layout$/
     */
    public function i_switch_on_the_full_screen_layout(): void {
        $this->evaluate_script(
            '(function() {'
            . 'var root = document.querySelector("[data-region=toolbox]");'
            . 'root.classList.add("mod_classroomtoolbox-full");'
            . 'root.style.cssText = "position: fixed; inset: 0; z-index: 9999";'
            . 'window.dispatchEvent(new Event("resize"));'
            . '})(); true'
        );
    }

    /**
     * Leave real full screen, the way the Escape key does.
     *
     * @When /^I leave full screen$/
     */
    public function i_leave_full_screen(): void {
        $this->evaluate_script('document.exitFullscreen(); true');
        $this->getSession()->wait(1000);
    }

    /**
     * Replace the browser's audio with a counter, since a test browser cannot hear anything. Every note the page
     * tries to play is counted, whether or not sound is switched on in the page (the page decides that).
     *
     * @Given /^I install an audio spy$/
     */
    public function i_install_an_audio_spy(): void {
        $this->evaluate_script(
            '(function () { window.__sounds = 0; var Spy = function () { this.currentTime = 0; this.state = \'running\';' .
            ' this.destination = {}; };' .
            ' Spy.prototype.resume = function () {};' .
            ' Spy.prototype.createBiquadFilter = function () { return { type: \'\', frequency: { setValueAtTime: function () {},' .
            ' linearRampToValueAtTime: function () {} }, Q: {}, connect: function () {} }; };' .
            ' Spy.prototype.createWaveShaper = function () { return { curve: null, connect: function () {} }; };' .
            ' Spy.prototype.createBuffer = function () { return { getChannelData: function () {' .
            ' return new Float32Array(8); } }; };' .
            ' Spy.prototype.createBufferSource = function () { return { connect: function () {}, start: function () {} }; };' .
            ' Spy.prototype.createDynamicsCompressor = function () { return { threshold: {}, knee: {}, ratio: {}, attack: {},' .
            ' release: {}, connect: function () {} }; };' .
            ' Spy.prototype.createGain = function () { return { connect: function () {}, gain: { value: 1,' .
            ' setValueAtTime: function () {}, exponentialRampToValueAtTime: function () {} } }; };' .
            ' Spy.prototype.createOscillator = function () { window.__sounds++;' .
            ' return { frequency: { setValueAtTime: function () {},' .
            ' linearRampToValueAtTime: function () {} }, connect: function () {},' .
            ' start: function () {}, stop: function () {} }; };' .
            ' window.AudioContext = Spy; window.webkitAudioContext = Spy; })()'
        );
    }

    /**
     * Check how many notes the page played.
     *
     * @Then /^at least "(?P<count>\d+)" sounds should have been played$/
     * @param string $count Minimum number of notes.
     */
    public function at_least_sounds_should_have_been_played(string $count): void {
        $this->wait_for_pending_js();
        $heard = (int) $this->evaluate_script('window.__sounds || 0');
        if ($heard < (int) $count) {
            throw new ExpectationException(
                'Only ' . $heard . ' sounds were played, expected at least ' . $count,
                $this->getSession()
            );
        }
    }

    /**
     * Check that the page played nothing.
     *
     * @Then /^no sounds should have been played$/
     */
    public function no_sounds_should_have_been_played(): void {
        $this->wait_for_pending_js();
        $heard = (int) $this->evaluate_script('window.__sounds || 0');
        if ($heard !== 0) {
            throw new ExpectationException($heard . ' sounds were played, expected none', $this->getSession());
        }
    }

    /**
     * Check that every generated group card is inside the window and that the cards form a grid, not one column.
     *
     * @Then /^all the generated groups should be visible on the screen in a grid$/
     */
    public function all_generated_groups_should_be_visible_in_a_grid(): void {
        $this->wait_for_pending_js();
        // The cards slide in one after another; measure them where they come to rest.
        $this->getSession()->wait(8000, 'document.getAnimations().length === 0');
        $found = json_decode($this->evaluate_script(
            'JSON.stringify((function() {' .
            ' var rects = [...document.querySelectorAll(".mod_classroomtoolbox-groupgen-card")].map(function(card) {' .
            '  var r = card.getBoundingClientRect();' .
            '  return {top: r.top, bottom: r.bottom, left: r.left, right: r.right}; });' .
            ' return {count: rects.length, height: window.innerHeight, width: window.innerWidth,' .
            '  columns: new Set(rects.map(function(r) { return Math.round(r.left); })).size,' .
            '  outside: rects.filter(function(r) { return r.top < -1 || r.left < -1 || r.bottom > window.innerHeight + 1' .
            '   || r.right > window.innerWidth + 1; }).length,' .
            '  font: getComputedStyle(document.querySelector("[data-region=groupgen-result]")).fontSize,' .
            '  bottom: Math.max.apply(null, rects.map(function(r) { return Math.round(r.bottom); }))}; })())'
        ));
        if ($found->count < 2 || $found->outside > 0 || $found->columns < 2) {
            throw new ExpectationException(
                'Not all of the ' . $found->count . ' groups are visible in a grid: ' . $found->outside .
                ' are outside the ' . $found->width . 'x' . $found->height . ' window, in ' . $found->columns .
                ' column(s); text ' . $found->font . ', lowest edge ' . $found->bottom . '.',
                $this->getSession()
            );
        }
    }

    /**
     * Press a key with the focus on the page itself (not in a field), as a teacher at the keyboard would.
     *
     * @When /^I send the key "(?P<key>[^"]*)" to the page$/
     * @param string $key The key: Space, ArrowRight, r and so on.
     */
    public function i_send_the_key_to_the_page(string $key): void {
        $this->evaluate_script(
            '(function() { document.activeElement && document.activeElement.blur(); var key = ' .
            json_encode($key === 'Space' ? ' ' : $key) . ';' .
            ' document.body.dispatchEvent(new KeyboardEvent("keydown", {key: key, bubbles: true, cancelable: true})); })()'
        );
        $this->wait_for_pending_js();
    }

    /**
     * Check that text is set large enough (the font size of an element in pixels).
     *
     * @Then /^the text of "(?P<selector>[^"]*)" should be at least "(?P<size>\d+)" pixels high$/
     * @param string $selector CSS selector.
     * @param string $size Smallest font size in pixels.
     */
    public function the_text_should_be_at_least_pixels_high(string $selector, string $size): void {
        $this->wait_for_pending_js();
        $found = (float) $this->evaluate_script(
            'parseFloat(getComputedStyle(document.querySelector(' . json_encode($selector) . ')).fontSize)'
        );
        if ($found < (int) $size) {
            throw new ExpectationException(
                'The text of ' . $selector . ' is ' . $found . ' px, expected at least ' . $size . ' px.',
                $this->getSession()
            );
        }
    }

    /**
     * Check that an element is wide enough (its width in pixels), for example a name box on a narrow screen.
     *
     * @Then /^the width of "(?P<selector>[^"]*)" should be at least "(?P<size>\d+)" pixels$/
     * @param string $selector CSS selector.
     * @param string $size Smallest width in pixels.
     */
    public function the_width_should_be_at_least_pixels(string $selector, string $size): void {
        $this->wait_for_pending_js();
        $found = (float) $this->evaluate_script(
            'document.querySelector(' . json_encode($selector) . ').getBoundingClientRect().width'
        );
        if ($found < (int) $size) {
            throw new ExpectationException(
                'The width of ' . $selector . ' is ' . round($found) . ' px, expected at least ' . $size . ' px.',
                $this->getSession()
            );
        }
    }

    /**
     * Check that the whole text of a text box can be read: it is not cut off at the side or at the bottom.
     *
     * @Then /^the text in "(?P<selector>[^"]*)" should not be cut off$/
     * @param string $selector CSS selector of the text box.
     */
    public function the_text_should_not_be_cut_off(string $selector): void {
        $this->wait_for_pending_js();
        $found = json_decode($this->evaluate_script(
            'JSON.stringify((function() { var el = document.querySelector(' . json_encode($selector) . ');' .
            ' return [el.scrollWidth - el.clientWidth, el.scrollHeight - el.clientHeight]; })())'
        ));
        if ($found[0] > 1 || $found[1] > 1) {
            throw new ExpectationException(
                'The text in ' . $selector . ' is cut off (' . $found[0] . ' px at the side, ' . $found[1] .
                ' px at the bottom).',
                $this->getSession()
            );
        }
    }

    /**
     * Check that the cards of a tool all fit on the screen and together fill it (full screen timers, counters).
     *
     * @Then /^all (?P<count>\d+) "(?P<selector>[^"]*)" cards should fill the screen$/
     * @param string $count How many cards there should be.
     * @param string $selector CSS selector of the cards.
     */
    public function all_cards_should_fill_the_screen(string $count, string $selector): void {
        $this->wait_for_pending_js();
        $found = json_decode($this->evaluate_script(
            'JSON.stringify((function() {' .
            ' var rects = [...document.querySelectorAll(' . json_encode($selector) . ')].map(function(card) {' .
            '  var r = card.getBoundingClientRect();' .
            '  return {top: r.top, bottom: r.bottom, left: r.left, right: r.right}; });' .
            ' var box = document.querySelector("[data-region=toolbox]");' .
            ' return {count: rects.length, height: window.innerHeight, width: window.innerWidth,' .
            '  outside: rects.filter(function(r) { return r.top < -1 || r.left < -1 || r.bottom > window.innerHeight + 1' .
            '   || r.right > window.innerWidth + 1; }).length,' .
            '  first: rects[0], last: rects[rects.length - 1],' .
            '  scrolls: box.scrollHeight > box.clientHeight + 1 || box.scrollWidth > box.clientWidth + 1,' .
            '  spanheight: Math.max.apply(null, rects.map(function(r) { return r.bottom; })) -' .
            '   Math.min.apply(null, rects.map(function(r) { return r.top; })),' .
            '  spanwidth: Math.max.apply(null, rects.map(function(r) { return r.right; })) -' .
            '   Math.min.apply(null, rects.map(function(r) { return r.left; }))}; })())'
        ));
        // The columns come in whole steps, so the cards fill the screen in one direction at least and most of it in the other.
        $heightshare = $found->spanheight / $found->height;
        $widthshare = $found->spanwidth / $found->width;
        $toosmall = max($heightshare, $widthshare) < 0.85 || min($heightshare, $widthshare) < 0.3;
        if ($found->count != $count || $found->outside > 0 || $found->scrolls || $toosmall) {
            throw new ExpectationException(
                'Expected ' . $count . ' cards filling the ' . $found->width . 'x' . $found->height . ' screen without ' .
                'scrolling, found ' . $found->count . ': ' . $found->outside . ' outside the window, ' .
                ($found->scrolls ? 'the tool scrolls, ' : '') . 'they span ' . round($found->spanwidth) . 'x' .
                round($found->spanheight) . '. First ' . json_encode($found->first) . ', last ' . json_encode($found->last) . '.',
                $this->getSession()
            );
        }
    }

    /**
     * Check that the generated groups are coloured, each differently.
     *
     * @Then /^the generated groups should have different background colours$/
     */
    public function the_generated_groups_should_have_different_colours(): void {
        $this->wait_for_pending_js();
        $colours = json_decode($this->evaluate_script(
            'JSON.stringify([...document.querySelectorAll(\'.mod_classroomtoolbox-groupgen-card\')].map(function (card) {' .
            ' return getComputedStyle(card).backgroundColor; }))'
        ));
        $plain = ['rgba(0, 0, 0, 0)', 'transparent', 'rgb(255, 255, 255)'];
        if (count($colours) < 2 || count(array_unique($colours)) !== count($colours) || array_intersect($colours, $plain)) {
            throw new ExpectationException(
                'The groups are not each coloured differently: ' . implode(' | ', (array) $colours),
                $this->getSession()
            );
        }
    }

    /**
     * Check that the two wheels together hold exactly these names, each on one wheel only, and neither is empty.
     *
     * @Then /^the two wheels should share the names "(?P<names>(?:[^"]|\\")*)" between them$/
     * @param string $names Comma-separated names.
     */
    public function the_two_wheels_should_share_the_names(string $names): void {
        $this->wait_for_pending_js();
        $lists = json_decode($this->evaluate_script(
            'JSON.stringify([...document.querySelectorAll(\'[data-region="wheel-entries"]\')].map(function (box) {' .
            ' return box.value.split(/\\r?\\n/).filter(function (n) { return n.trim() !== \'\'; }); }))'
        ), true);
        if (!is_array($lists) || count($lists) !== 2) {
            throw new ExpectationException('Expected two wheels with names boxes', $this->getSession());
        }
        $expected = array_map('trim', explode(',', $names));
        sort($expected);
        $heard = array_merge($lists[0], $lists[1]);
        sort($heard);
        if ($heard !== $expected) {
            throw new ExpectationException(
                'The wheels hold ' . implode(', ', $heard) . ' but expected ' . implode(', ', $expected),
                $this->getSession()
            );
        }
        if (count($lists[0]) === 0 || count($lists[1]) === 0) {
            throw new ExpectationException('A wheel is empty: the names were not split between both', $this->getSession());
        }
    }

    /**
     * Press the "Spin both wheels" button and record when each wheel starts turning, by watching their hints change.
     *
     * @When /^I start both wheels with the button and note when each starts turning$/
     */
    public function i_start_both_wheels_and_note_when_each_starts(): void {
        $this->evaluate_script(
            '(function () { window.__wheelStarts = [null, null]; var t0 = performance.now();' .
            ' var hints = document.querySelectorAll(\'[data-region="wheel-hint"]\');' .
            ' var watch = new MutationObserver(function () { hints.forEach(function (hint, i) {' .
            ' if (window.__wheelStarts[i] === null && hint.textContent !== hint.dataset.idle) {' .
            ' window.__wheelStarts[i] = performance.now() - t0; } }); });' .
            ' hints.forEach(function (hint) { hint.dataset.idle = hint.textContent;' .
            ' watch.observe(hint, { childList: true, characterData: true, subtree: true }); });' .
            ' document.querySelector(\'[data-action="wheel-spinboth"]\').click(); })()'
        );
        $this->wait_for_pending_js();
    }

    /**
     * Check how long after the first wheel the second one started turning.
     *
     * @Then /^the second wheel should have started between "(?P<min>\d+)" and "(?P<max>\d+)" milliseconds after the first$/
     * @param string $min Least milliseconds.
     * @param string $max Most milliseconds.
     */
    public function the_second_wheel_should_have_started_between(string $min, string $max): void {
        $starts = json_decode($this->evaluate_script('JSON.stringify(window.__wheelStarts)'), true);
        if (!is_array($starts) || $starts[0] === null || $starts[1] === null) {
            throw new ExpectationException('Both wheels should have started turning', $this->getSession());
        }
        $gap = $starts[1] - $starts[0];
        if ($gap < (int) $min || $gap > (int) $max) {
            throw new ExpectationException(
                'The second wheel started ' . round($gap) . ' ms after the first, expected ' . $min . ' to ' . $max,
                $this->getSession()
            );
        }
    }

    /**
     * Wait until the scoreboard rows have stopped sliding into their new order, so the next click lands on the button
     * it was aimed at (a row that is still moving can be under the pointer instead).
     *
     * @Given /^the scoreboard has settled$/
     */
    public function the_scoreboard_has_settled(): void {
        $this->wait_for_pending_js();
        $this->getSession()->wait(
            3000,
            'Array.from(document.querySelectorAll(\'.mod_classroomtoolbox-score-row\')).every(function (row) {' .
            ' return getComputedStyle(row).transform === \'none\'; })'
        );
    }

    /**
     * Check the background colour of a scoreboard entry, found by its label, against an rgb() value.
     *
     * @Then /^the scoreboard block of "(?P<label>[^"]*)" should have the colour "(?P<colour>[^"]*)"$/
     * @param string $label The text of the entry's label.
     * @param string $colour The expected colour, as the browser writes it: rgb(51, 105, 232).
     */
    public function the_scoreboard_block_of_should_have_the_colour(string $label, string $colour): void {
        $this->wait_for_pending_js();
        $js = 'return (function (label) {' .
            ' var rows = Array.from(document.querySelectorAll(".mod_classroomtoolbox-score-row"));' .
            ' var row = rows.find(function (r) {' .
            '  var el = r.querySelector(".mod_classroomtoolbox-score-label");' .
            '  return el && (el.value !== undefined ? el.value : el.textContent) === label; });' .
            ' return row ? getComputedStyle(row).backgroundColor : "not found"; })(' . json_encode($label) . ')';
        $actual = (string) $this->getSession()->evaluateScript($js);
        if ($actual !== $colour) {
            throw new ExpectationException("The block of \"$label\" has the colour $actual, expected $colour", $this->getSession());
        }
    }

    /**
     * Change the font of the whole page, as an accessibility tool does (a style sheet added to the page).
     *
     * @When /^I change the page font to "(?P<font>[^"]+)"$/
     * @param string $font A CSS font-family value.
     */
    public function i_change_the_page_font_to(string $font): void {
        $this->evaluate_script(
            '(function() {' .
            ' var style = document.createElement("style");' .
            ' style.textContent = "body, body * { font-family: " + ' . json_encode($font) . ' + " !important; }";' .
            ' document.head.appendChild(style); })(); true'
        );
        $this->wait_for_pending_js();
        $this->getSession()->wait(1000);
    }

    /**
     * Change the base text size of the page, as an accessibility tool does.
     *
     * @When /^I change the page text size to "(?P<size>\d+)" pixels$/
     * @param string $size The new base font size in pixels.
     */
    public function i_change_the_page_text_size_to(string $size): void {
        $this->evaluate_script('document.documentElement.style.fontSize = "' . (int) $size . 'px"; true');
        $this->wait_for_pending_js();
        $this->getSession()->wait(1000);
    }

    /**
     * Check which font the wheel was last drawn in.
     *
     * @Then /^the wheel text should use the font "(?P<font>[^"]+)"$/
     * @param string $font A font name that must be in the font-family the wheel used.
     */
    public function the_wheel_text_should_use_the_font(string $font): void {
        $this->wait_for_pending_js();
        $used = (string) $this->evaluate_script('document.querySelector("[data-region=wheel-canvas]").dataset.fontFamily');
        if (stripos($used, $font) === false) {
            throw new ExpectationException('The wheel was drawn in "' . $used . '", not "' . $font . '".', $this->getSession());
        }
    }

    /**
     * Check the size of the text the wheel was last drawn with.
     *
     * @Then /^the wheel text should be at least "(?P<size>\d+)" pixels$/
     * @param string $size The least size in pixels.
     */
    public function the_wheel_text_should_be_at_least(string $size): void {
        $this->wait_for_pending_js();
        $used = (int) $this->evaluate_script('document.querySelector("[data-region=wheel-canvas]").dataset.fontSize');
        if ($used < (int) $size) {
            throw new ExpectationException(
                'The wheel text is ' . $used . ' px, expected at least ' . $size . ' px.',
                $this->getSession()
            );
        }
    }

    /**
     * Check that an element is drawn in a font.
     *
     * @Then /^"(?P<selector>[^"]+)" should use the font "(?P<font>[^"]+)"$/
     * @param string $selector CSS selector.
     * @param string $font A font name that must be in the element's font-family.
     */
    public function should_use_the_font(string $selector, string $font): void {
        $this->wait_for_pending_js();
        $used = (string) $this->evaluate_script(
            'getComputedStyle(document.querySelector(' . json_encode($selector) . ')).fontFamily'
        );
        if (stripos($used, $font) === false) {
            throw new ExpectationException(
                '"' . $selector . '" uses "' . $used . '", not "' . $font . '".',
                $this->getSession()
            );
        }
    }
}
