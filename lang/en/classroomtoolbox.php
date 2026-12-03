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
 * English strings for mod_classroomtoolbox.
 *
 * @package    mod_classroomtoolbox
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['classroomtoolbox:addinstance'] = 'Add a new Classroom Toolbox';
$string['classroomtoolbox:appear'] = 'Appear as a name on the wheel';
$string['classroomtoolbox:managescores'] = 'Change the scoreboard';
$string['classroomtoolbox:view'] = 'View the Classroom Toolbox';
$string['clickhere'] = 'Click the wheel to spin';
$string['colorscheme'] = 'Colour scheme';
$string['colorscheme_help'] = 'The colours of the wheel segments and of the group cards. Text on each colour is chosen automatically so it stays readable.';
$string['counter_add'] = 'Add counter';
$string['counter_down'] = 'Decrease {$a}';
$string['counter_name'] = 'Counter name';
$string['counter_remove'] = 'Remove {$a}';
$string['counter_reset'] = 'Reset {$a}';
$string['counter_title'] = 'Counter {$a}';
$string['counter_up'] = 'Increase {$a}';
$string['emptywheel'] = 'Add some names to spin the wheel';
$string['entries'] = 'Names on the wheel';
$string['entriescount'] = '{$a} names';
$string['eventscoreboardchanged'] = 'Scoreboard changed';
$string['exitfullscreen'] = 'Exit full screen';
$string['fullscreen'] = 'Full screen';
$string['groupchanged'] = 'Wheel updated: {$a} names';
$string['groupgen_all'] = 'All groups';
$string['groupgen_amount'] = 'Amount';
$string['groupgen_copied'] = 'Groups copied to the clipboard';
$string['groupgen_copy'] = 'Copy groups';
$string['groupgen_copyfailed'] = 'Could not copy the groups';
$string['groupgen_filter'] = 'Groups to include';
$string['groupgen_generate'] = 'Generate groups';
$string['groupgen_generated'] = '{$a} groups generated';
$string['groupgen_group'] = 'Group {$a}';
$string['groupgen_modecount'] = 'Number of groups';
$string['groupgen_modesize'] = 'People per group';
$string['groupgen_nonames'] = 'Add at least one name to make groups.';
$string['groupgen_none'] = 'No groups';
$string['groupgen_people'] = 'People to split into groups';
$string['groupgen_peoplecount'] = '{$a} people';
$string['groupgen_reset'] = 'Reset names';
$string['groupgen_result'] = 'Generated groups';
$string['groups'] = 'Groups on the wheel';
$string['hidenames'] = 'Hide names';
$string['keepname'] = 'Keep on wheel';
$string['modulename'] = 'Classroom Toolbox';
$string['modulename_help'] = 'A toolbox for the teacher to use on the classroom screen, in one activity shown as tabs. Only teachers can open it; students cannot see it. The tools are: a name wheel, a random group generator, a stopwatch, timers, counters and a scoreboard. Teachers choose which tools are on.';
$string['modulenameplural'] = 'Classroom Toolboxes';
$string['nameformat'] = 'Participant names';
$string['nameformat_first'] = 'First name only';
$string['nameformat_full'] = 'First and last name';
$string['nameformat_help'] = 'Which part of each course participant\'s name is used when the tools start: the whole name, just the first name or just the last name. The teacher can change it at any time on the Name wheel and Group generator tabs. Two participants with the same first name (or last name) both stay on the list, so with "First name only" you may see the same name twice.';
$string['nameformat_last'] = 'Last name only';
$string['names'] = 'Extra names';
$string['names_help'] = 'Optional. One name per line. These are added to the course participants (if enabled above). Used by the name wheel and the group generator.';
$string['namesettings'] = 'Names';
$string['nameshow'] = 'Show names as';
$string['pluginadministration'] = 'Classroom Toolbox administration';
$string['pluginname'] = 'Classroom Toolbox';
$string['privacy:metadata:classroomtoolbox'] = 'The optional list of extra names typed in by a teacher in the activity settings.';
$string['privacy:metadata:classroomtoolbox:names'] = 'Names typed in by a teacher, one per line. Plain text with no link to a user account. It may contain the name of a real person, which Moodle cannot match to a user account.';
$string['privacy:metadata:classroomtoolbox_scores'] = 'Scoreboard entries typed in (or copied from names) by a teacher.';
$string['privacy:metadata:classroomtoolbox_scores:label'] = 'The team or person name on the scoreboard, typed in or copied from the course participants or groups by a teacher. Plain text with no link to a user account. It may contain the name of a real person, which Moodle cannot match to a user account.';
$string['privacy:metadata:classroomtoolbox_scores:score'] = 'The points of the scoreboard entry.';
$string['removedannounce'] = '{$a} was removed from the wheel';
$string['removename'] = 'Remove from wheel';
$string['resetwheel'] = 'Reset wheel';
$string['scheme_classic'] = 'Classic (bold primary colours)';
$string['scheme_highcontrast'] = 'High contrast (dark colours, white text)';
$string['scheme_ocean'] = 'Ocean (blues and teals)';
$string['scheme_pastel'] = 'Pastel (soft colours, dark text)';
$string['scheme_sunset'] = 'Sunset (reds, oranges and purples)';
$string['score_add'] = 'Add';
$string['score_addgenerated'] = 'Add generated groups';
$string['score_addgroups'] = 'Add groups';
$string['score_addlabel'] = 'Team or name (separate several with commas)';
$string['score_addparticipants'] = 'Add participants';
$string['score_announce'] = '{$a->label}: {$a->points}';
$string['score_autorefresh'] = 'This board updates by itself.';
$string['score_clear'] = 'Clear scoreboard';
$string['score_clearconfirm'] = 'Clear scoreboard';
$string['score_clearquestion'] = 'Remove every team and name from the scoreboard? This cannot be undone.';
$string['score_cleartitle'] = 'Clear the scoreboard';
$string['score_delete'] = 'Remove {$a}';
$string['score_down'] = 'Subtract points from {$a}';
$string['score_empty'] = 'No teams or names yet. Add some above.';
$string['score_emptyviewer'] = 'The scoreboard is empty.';
$string['score_generatedhint'] = 'Make groups on the Group generator tab first.';
$string['score_name'] = 'Name';
$string['score_namefor'] = 'Name (place {$a})';
$string['score_pause'] = 'Pause live updates';
$string['score_points'] = 'Points for {$a}';
$string['score_rank'] = 'Place {$a}';
$string['score_reset'] = 'Reset scores';
$string['score_resetconfirm'] = 'Reset scores';
$string['score_resetquestion'] = 'Set every score back to zero? The teams and names stay.';
$string['score_resettitle'] = 'Reset the scoreboard';
$string['score_step'] = 'Points per click';
$string['score_up'] = 'Add points to {$a}';
$string['selectall'] = 'Select all';
$string['selectnone'] = 'Select none';
$string['shownames'] = 'Show names';
$string['shuffle'] = 'Shuffle';
$string['sort'] = 'Sort A-Z';
$string['sound'] = 'Sound';
$string['sound_beeps'] = 'Standard beeps';
$string['sound_clock'] = 'Alarm clock';
$string['sound_duck'] = 'Duck quack';
$string['sound_futuristic'] = 'Futuristic beeps';
$string['sound_klaxon'] = 'Klaxon';
$string['sound_siren'] = 'Hazard siren';
$string['spin'] = 'Spin';
$string['spinning'] = 'Spinning…';
$string['sw_lap'] = 'Lap';
$string['sw_lapno'] = 'Lap {$a}';
$string['sw_laps'] = 'Laps';
$string['sw_reset'] = 'Reset stopwatch';
$string['sw_start'] = 'Start stopwatch';
$string['sw_stop'] = 'Stop stopwatch';
$string['timer_add'] = 'Add timer';
$string['timer_alarmsound'] = 'Alarm sound';
$string['timer_done'] = 'Time is up';
$string['timer_doneannounce'] = '{$a}: time is up';
$string['timer_minutes'] = 'Minutes';
$string['timer_minutesfor'] = 'Minutes for {$a}';
$string['timer_pause'] = 'Pause timer';
$string['timer_presetmin'] = '{$a} min';
$string['timer_presets'] = 'Presets';
$string['timer_presetsec'] = '{$a} s';
$string['timer_presetsfor'] = 'Presets for {$a}';
$string['timer_remove'] = 'Remove timer';
$string['timer_reset'] = 'Reset timer';
$string['timer_seconds'] = 'Seconds';
$string['timer_secondsfor'] = 'Seconds for {$a}';
$string['timer_set'] = 'Set time';
$string['timer_start'] = 'Start timer';
$string['timer_startall'] = 'Start all timers';
$string['timer_title'] = 'Timer {$a}';
$string['timer_trysound'] = 'Try sound';
$string['timerpresets'] = 'Timer presets (minutes)';
$string['timerpresets_help'] = 'Quick-set buttons shown on each timer. Up to 8 numbers of minutes between 0.1 and 180, separated by commas, for example 1,3,5,10 or 0.5,2,15.';
$string['timerpresets_invalid'] = 'Enter up to 8 numbers between 0.1 and 180, separated by commas.';
$string['timersettings'] = 'Timer settings';
$string['tool_counter'] = 'Counter';
$string['tool_groups'] = 'Group generator';
$string['tool_scoreboard'] = 'Scoreboard';
$string['tool_stopwatch'] = 'Stopwatch';
$string['tool_timer'] = 'Timer';
$string['tool_wheel'] = 'Name wheel';
$string['toolnotenabled'] = 'The scoreboard is not switched on for this Classroom Toolbox.';
$string['toolrequired'] = 'Choose at least one tool.';
$string['tools'] = 'Tools';
$string['tools_help'] = 'Tick the tools to show as tabs. With only one tool ticked there is no tab bar.';
$string['toolslabel'] = 'Classroom tools';
$string['toomanynames'] = 'Please use at most 1000 names and 50,000 characters.';
$string['ungrouped'] = 'Not in any group';
$string['usenrolled'] = 'Use course participants';
$string['usenrolled_help'] = 'Put every participant who can appear on the wheel (students by default) onto the wheel. In group mode only the selected group is used.';
$string['wheel_add'] = 'Add second wheel';
$string['wheel_added'] = 'Second wheel added. The names were split at random between the two wheels.';
$string['wheel_clickboth'] = 'Click either wheel to spin both';
$string['wheel_keepboth'] = 'Keep both on wheels';
$string['wheel_needboth'] = 'Both wheels need at least one name to spin.';
$string['wheel_pair'] = '{$a->one} and {$a->two}';
$string['wheel_picked'] = 'Picked: {$a}';
$string['wheel_removeboth'] = 'Remove both from wheels';
$string['wheel_removedboth'] = '{$a} were removed from the wheels';
$string['wheel_removedsecond'] = 'Second wheel removed. All the names are on one wheel.';
$string['wheel_removesecond'] = 'Remove second wheel';
$string['wheel_resplit'] = 'Split names again';
$string['wheel_resplitdone'] = 'The names were split again at random.';
$string['wheel_spinboth'] = 'Spin both wheels';
$string['wheel_title'] = 'Wheel {$a}';
$string['wheel_winners'] = 'The winners are';
$string['wheelsettings'] = 'Colours';
$string['winner'] = 'The winner is';
