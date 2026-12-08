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
 * Upgrade steps for mod_classroomtoolbox.
 *
 * @package    mod_classroomtoolbox
 * @copyright  2026 Bill <wrwjpn@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Run the upgrade steps.
 *
 * @param int $oldversion Version being upgraded from.
 * @return bool
 */
function xmldb_classroomtoolbox_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026112400) {
        // Colour scheme chosen per wheel.
        $table = new xmldb_table('classroomtoolbox');
        $field = new xmldb_field('colorscheme', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'classic', 'usenrolled');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026112400, 'classroomtoolbox');
    }

    if ($oldversion < 2026120100) {
        // Timer presets, set per activity.
        $table = new xmldb_table('classroomtoolbox');
        $field = new xmldb_field('timerpresets', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '1,3,5,10', 'tools');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026120100, 'classroomtoolbox');
    }

    if ($oldversion < 2026120800) {
        // Scoreboard entries.
        $table = new xmldb_table('classroomtoolbox_scores');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('toolboxid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('label', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('score', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('toolboxid', XMLDB_KEY_FOREIGN, ['toolboxid'], 'classroomtoolbox', ['id']);
        $table->add_index('toolboxid-sortorder', XMLDB_INDEX_NOTUNIQUE, ['toolboxid', 'sortorder']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_mod_savepoint(true, 2026120800, 'classroomtoolbox');
    }

    if ($oldversion < 2026122002) {
        // No schema change: this version only refreshes the capability risk flags, the web service definitions
        // (readonlysession, update_score parameters) and the privacy provider, which Moodle applies when the version
        // number changes.
        upgrade_mod_savepoint(true, 2026122002, 'classroomtoolbox');
    }

    if ($oldversion < 2026122003) {
        // No schema change: the timer alarm sound is JavaScript only.
        upgrade_mod_savepoint(true, 2026122003, 'classroomtoolbox');
    }

    if ($oldversion < 2026122004) {
        // No schema change: the timer alarm sound is JavaScript only.
        upgrade_mod_savepoint(true, 2026122004, 'classroomtoolbox');
    }

    if ($oldversion < 2026122005) {
        // No schema change: the timer alarm sound is JavaScript only.
        upgrade_mod_savepoint(true, 2026122005, 'classroomtoolbox');
    }

    if ($oldversion < 2026122006) {
        // No schema change: the timer alarm volume is JavaScript only.
        upgrade_mod_savepoint(true, 2026122006, 'classroomtoolbox');
    }

    if ($oldversion < 2026122007) {
        // No schema change: the timer alarm length is JavaScript only.
        upgrade_mod_savepoint(true, 2026122007, 'classroomtoolbox');
    }

    if ($oldversion < 2026122008) {
        // No schema change: the timer alarm level is JavaScript only.
        upgrade_mod_savepoint(true, 2026122008, 'classroomtoolbox');
    }

    if ($oldversion < 2026122009) {
        // No schema change: the timer alarm tone is JavaScript only.
        upgrade_mod_savepoint(true, 2026122009, 'classroomtoolbox');
    }

    if ($oldversion < 2026122010) {
        // No schema change: the timer alarm volume is JavaScript only.
        upgrade_mod_savepoint(true, 2026122010, 'classroomtoolbox');
    }

    if ($oldversion < 2026122011) {
        // The toolbox became a teacher-only tool. New sites no longer grant students the view capability, but
        // existing sites still have it granted to the student role, so take it away there. Teachers keep it.
        // Only the site-level default is removed; overrides set in a category, course or activity are left alone.
        foreach (get_archetype_roles('student') as $role) {
            unassign_capability('mod/classroomtoolbox:view', $role->id, \context_system::instance());
        }
        upgrade_mod_savepoint(true, 2026122011, 'classroomtoolbox');
    }

    if ($oldversion < 2026122012) {
        // No schema change: privacy provider and web service checks only.
        upgrade_mod_savepoint(true, 2026122012, 'classroomtoolbox');
    }

    if ($oldversion < 2026122013) {
        // No schema change: new Partner wheel tool, remembered settings and timer changes are code only. Existing
        // activities keep their current tools; the partner wheel is switched on in the activity settings.
        upgrade_mod_savepoint(true, 2026122013, 'classroomtoolbox');
    }

    if ($oldversion < 2026122014) {
        // The partner wheel is now an option on the name wheel tab, not a separate tool. Activities that had it
        // switched on get the name wheel instead, so they keep the feature.
        classroomtoolbox_replace_partner_tool();
        upgrade_mod_savepoint(true, 2026122014, 'classroomtoolbox');
    }

    if ($oldversion < 2026122015) {
        // No schema change: the timer's choice of alarm sounds is code only.
        upgrade_mod_savepoint(true, 2026122015, 'classroomtoolbox');
    }

    if ($oldversion < 2026122016) {
        // No schema change: the duck quack sound is code only.
        upgrade_mod_savepoint(true, 2026122016, 'classroomtoolbox');
    }

    if ($oldversion < 2026122017) {
        // No schema change: the duck quack sound is code only.
        upgrade_mod_savepoint(true, 2026122017, 'classroomtoolbox');
    }

    if ($oldversion < 2026122018) {
        // No schema change: the second wheel on the name wheel tab is code only.
        upgrade_mod_savepoint(true, 2026122018, 'classroomtoolbox');
    }

    if ($oldversion < 2026122019) {
        // No schema change: both wheels can spin at once, in the script only.
        upgrade_mod_savepoint(true, 2026122019, 'classroomtoolbox');
    }

    if ($oldversion < 2026122020) {
        // No schema change: one button spins both wheels, in the script only.
        upgrade_mod_savepoint(true, 2026122020, 'classroomtoolbox');
    }

    if ($oldversion < 2026122021) {
        // No schema change: documentation (README and screenshots) and packaging only.
        upgrade_mod_savepoint(true, 2026122021, 'classroomtoolbox');
    }

    if ($oldversion < 2026122022) {
        // No schema change: the Hide names button is JavaScript and a template only.
        upgrade_mod_savepoint(true, 2026122022, 'classroomtoolbox');
    }

    if ($oldversion < 2026122023) {
        // No schema change: plain-text group names and stricter restore.
        upgrade_mod_savepoint(true, 2026122023, 'classroomtoolbox');
    }

    if ($oldversion < 2026122024) {
        // Which part of the participants' names goes on the wheel and into the groups.
        $table = new xmldb_table('classroomtoolbox');
        $field = new xmldb_field('nameformat', XMLDB_TYPE_CHAR, '5', null, XMLDB_NOTNULL, null, 'full', 'usenrolled');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026122024, 'classroomtoolbox');
    }

    if ($oldversion < 2026122025) {
        // No schema change: the lap list in the stopwatch template.
        upgrade_mod_savepoint(true, 2026122025, 'classroomtoolbox');
    }

    if ($oldversion < 2026122026) {
        // No schema change: name format and groups are chosen on the tabs, and tool data moved to a data attribute.
        upgrade_mod_savepoint(true, 2026122026, 'classroomtoolbox');
    }

    if ($oldversion < 2026122027) {
        // No schema change: the group cards fit the screen in full screen.
        upgrade_mod_savepoint(true, 2026122027, 'classroomtoolbox');
    }

    if ($oldversion < 2026122028) {
        // No schema change: the new external function mod_classroomtoolbox_clear_scores is registered by the upgrade.
        upgrade_mod_savepoint(true, 2026122028, 'classroomtoolbox');
    }

    if ($oldversion < 2026122029) {
        // No schema change: the hint under the scoreboard's add buttons moved out of the button row.
        upgrade_mod_savepoint(true, 2026122029, 'classroomtoolbox');
    }

    if ($oldversion < 2026122030) {
        // No schema change: in full screen the timers and counters are fitted to the screen.
        upgrade_mod_savepoint(true, 2026122030, 'classroomtoolbox');
    }

    if ($oldversion < 2026122031) {
        // No schema change: the new Sequence timer tool is not switched on for existing activities; teachers tick it in
        // the settings (Tools).
        upgrade_mod_savepoint(true, 2026122031, 'classroomtoolbox');
    }

    if ($oldversion < 2026122032) {
        // No schema change: stylesheet lint fix only.
        upgrade_mod_savepoint(true, 2026122032, 'classroomtoolbox');
    }

    if ($oldversion < 2026122033) {
        // No schema change: JavaScript lint fix only.
        upgrade_mod_savepoint(true, 2026122033, 'classroomtoolbox');
    }

    if ($oldversion < 2026122034) {
        // No schema change: the generated groups can be renamed in the browser.
        upgrade_mod_savepoint(true, 2026122034, 'classroomtoolbox');
    }

    if ($oldversion < 2026122035) {
        // No schema change: the scoreboard shows coloured blocks, and the Timer and Counter are centred.
        upgrade_mod_savepoint(true, 2026122035, 'classroomtoolbox');
    }

    if ($oldversion < 2026122036) {
        // No schema change: the scoreboard's name boxes wrap and the rows fit a phone.
        upgrade_mod_savepoint(true, 2026122036, 'classroomtoolbox');
    }

    if ($oldversion < 2026122037) {
        // The scoreboard's entries get an optional list of the people in the team.
        $table = new xmldb_table('classroomtoolbox_scores');
        $field = new xmldb_field('members', XMLDB_TYPE_CHAR, '500', null, null, null, null, 'label');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026122037, 'classroomtoolbox');
    }

    if ($oldversion < 2026122038) {
        // Version 0.22.0 only changes how the wheel and the blocks look; there is no schema change.
        upgrade_mod_savepoint(true, 2026122038, 'classroomtoolbox');
    }

    if ($oldversion < 2026122039) {
        // Version 0.22.1 only changes how the tools follow the page's font and text size; there is no schema change.
        upgrade_mod_savepoint(true, 2026122039, 'classroomtoolbox');
    }

    if ($oldversion < 2026122040) {
        // Version 0.22.2 only fixes the Name wheel migration script (cli/); there is no schema change.
        upgrade_mod_savepoint(true, 2026122040, 'classroomtoolbox');
    }

    if ($oldversion < 2026122041) {
        // Version 0.22.3 only changes what a backup includes and the order of two language strings; there is no schema change.
        upgrade_mod_savepoint(true, 2026122041, 'classroomtoolbox');
    }

    if ($oldversion < 2026122042) {
        // Version 0.23.0 adds the anonymous poll.
        $table = new xmldb_table('classroomtoolbox_polls');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('toolboxid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('question', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('choice1', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('choice2', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('choice3', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('votes1', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('votes2', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('votes3', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('token', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('isopen', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timeopened', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('toolboxid', XMLDB_KEY_FOREIGN_UNIQUE, ['toolboxid'], 'classroomtoolbox', ['id']);
        $table->add_index('token', XMLDB_INDEX_UNIQUE, ['token']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_mod_savepoint(true, 2026122042, 'classroomtoolbox');
    }

    if ($oldversion < 2026122043) {
        // Version 0.23.1 copes with a server that cannot draw the QR code; there is no schema change.
        upgrade_mod_savepoint(true, 2026122043, 'classroomtoolbox');
    }

    return true;
}
