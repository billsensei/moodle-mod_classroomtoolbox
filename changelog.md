# Changelog

## Unreleased

- **Added `composer.json`** so the plugin can be registered on Packagist (`billsensei/moodle-mod_classroomtoolbox`, type `moodle-mod`, installs to `mod/classroomtoolbox`). No code change.

## 0.23.1 - 2026-12-08

- **A server that cannot draw the QR code no longer breaks the poll.** On PHP 8.4 with the JIT compiler set to 1235, the QR library bundled with Moodle fails. The poll now starts anyway, and the screen shows the voting address with a note instead of the code. To get the code back on such a server, set `opcache.jit=disable`. Upgrade step for this version (no schema change).

## 0.23.0 - 2026-12-08

- **New tool: Poll.** The teacher types a question with two or three choices on the new Poll tab. Students scan a QR code and tap a choice, **without logging in**. The first tap is final. When the teacher closes the poll, the results show as numbers, a bar chart or a pie chart.
- **Anonymous.** Only a total for each choice is stored: no names, no row per vote, no addresses and no vote times, and votes are not logged. The voting page does not read the Moodle login, even on a phone that is logged in. How the votes are split is hidden until the poll is closed, and a closed poll cannot be reopened. (The web server's own access logs still record addresses and times, as for any page.)
- **Limits.** One vote per phone is enforced only by a cookie, so a private window can vote again, and anyone given the address can vote while the poll is open. Each poll has a new address and closes by itself after two hours. It is for quick classroom questions, not for elections or grading.
- **To use it in a toolbox that already exists, tick Poll in the activity settings.** New toolboxes have it ticked.
- One question at a time: **New question** removes the old one and its results. A course reset clears polls; they are only in backups that include user data.
- New capability `mod/classroomtoolbox:managepoll` (teachers). New database table `classroomtoolbox_polls`, added by the upgrade.

## 0.22.3 - 2026-12-06

- **Duplicating a wheel keeps its typed names again.** In 0.22.2 the typed names list was left out of every backup that does not include user data, and duplicating an activity does not include user data, so a duplicated wheel lost its names. The names list is a setting of the wheel and is kept in every backup. The scoreboard is still left out unless the backup includes user data, so a duplicated activity starts with an empty scoreboard. A course reset still clears both.
- This corrects the 0.22.2 note that said duplicating an activity as an admin keeps the scoreboard: it does not.
- Two language strings were in the wrong order (a code checker warning), and the tests for the backup now make a real copy with user data. Upgrade step for this version (no schema change).

## 0.22.2 - 2026-12-06

- **Name wheel migration keeps the intro images.** `cli/migrate_from_namewheel.php` used to change the component of the old activity's files with a direct database update, which left their stored path hash out of date, so images in migrated descriptions were not found (404). The files are now moved with the File API, in the same transaction as the rest of the move, so a failure leaves the old activity untouched. `--dry-run` now also shows how many files each activity has.
- **A busy scoreboard shows a real message.** When two teachers add to the same scoreboard at once and the second has to wait more than 10 seconds, the error used to read `error/locktimeout` because the core string is not in the place Moodle looks. It now reads "The scoreboard is busy. Please try again." (string `scoreslocked`). A test checks that the string exists.
- **Course reset clears the scoreboards and typed names.** The Reset course page has a new "Clear the scoreboards and the typed names" option, on by default, that empties the scoreboard and the typed names list of every Classroom Toolbox in the course, so a new class does not start with the previous class's names. Reset in the Moodle sense only; the toolbox settings stay.
- **Backups leave out names unless user data is included.** The scoreboard and the typed names list are now only in a backup (and so in a copy of the course) when "Include user data" is on; otherwise the toolbox is restored with an empty scoreboard and no typed names. Duplicating an activity as an admin still keeps them.
- The privacy text says how these copies are cleared. A request about one student still cannot find a name that was copied or typed as plain text; that has not changed.
- **The old upgrade step no longer removes local overrides.** Upgrade step 2026122011, which takes the view capability away from students on sites from an early beta, now only removes the site-level default. Overrides that an admin or teacher set in a category, course or activity are kept. Sites already past that step are not affected.
- Activities already migrated with the earlier script (0.22.1 and before) are not repaired by running the script again, because they are no longer Name wheel activities. Upgrade step for this version (no schema change).

## 0.22.1 - 2026-12-05

- **The wheel follows the page font.** The names on the wheel used to be drawn in a fixed sans-serif font, so a font chosen by the theme or by an accessibility tool (for example a dyslexia-friendly font) never reached them. The wheel now draws its text in the font of the page, and draws again when the font finishes loading or when a tool changes the font or the text size of the page.
- **A wider font fits its wedge.** A name that is too wide for its wedge in the chosen font is made smaller instead of having its letters squeezed.
- **Larger text sizes are followed.** If the base text size of the page is raised (browser or accessibility tool), the wheel text and the largest size that the full-screen grids (groups, timers, counters, scoreboard) try are raised in the same proportion, as far as everything still fits on the screen.
- The groups, timers, counters and the scoreboard were already drawn in HTML and inherit the font of the page; a new Behat feature (`page_font.feature`) now checks that they keep doing so. Upgrade step for this version (no schema change).
- Not covered: a tool that changes the font only on selected parts of the page, or only the colours and spacing, is not something the plugin can follow; nothing was tested with a particular accessibility plugin.

## 0.22.0 - 2026-12-05

- **The wheel looks three-dimensional.** The wheel has a light from the top left that makes it a raised dome, a rounded silver rim and a deeper shadow under it, and the Spin button in the middle is a rounded, shaded button.
- **Rounded, raised boxes.** The coloured blocks and cards (Scoreboard blocks, Group generator groups, timers and counters) have rounder corners, a bright edge on top, a darker edge at the bottom and a soft shadow. The minus and plus buttons on the Scoreboard are shaped like keys and sink when pressed.
- Only shadows are used for the boxes (no background image), so the text contrast is the same as before. Nothing to set. Upgrade step for this version (no schema change).

## 0.21.0 - 2026-12-05

- **Scoreboard: a grid of blocks, like the Group generator.** Every entry is a block in the grid: its name at the top, its points in large type in the middle, and the minus and plus buttons at the bottom. The place number is in the top corner and, for a teacher, a small remove button on the other side. In full screen the blocks share the whole screen and the text is sized so that every block is visible.
- **Scoreboard: participant names are optional.** Only the group name is needed in a block. "Add generated groups" now adds just the group names; tick the new **Include participant names** box (remembered in the browser) to show the people of each group in small text under the name. The people are kept in a new optional field of the entry, so they no longer count against the 100 characters of the name. Entries without people look exactly as before.
- **Scoreboard: long names are no longer cut off.** The teacher's name box grows with its text and wraps onto more lines. Enter confirms a name; a line break typed or pasted becomes a space. (From the unreleased 0.20.1.)
- **Scoreboard: readable on a phone.** The grid has one column on a narrow screen, with the same block. (From the unreleased 0.20.1.)
- Upgrade step: the scoreboard table gets a `members` column. The `add_scores` and `get_scores` web services gain an optional `members` parameter and field; the backup, restore and privacy declarations include it.

## 0.20.1 - 2026-12-05 (never released separately; included in 0.21.0)

- **Scoreboard: long names are no longer cut off.** The teacher's name box on each entry grows with its text and wraps onto more lines, so an entry made by "Add generated groups" ("Rocket Team: Ann, Ben, Cat, ...") can be read in full, also in full screen. Enter confirms a name, as before; a line break typed or pasted becomes a space.
- **Scoreboard: readable on a phone.** On a narrow screen (under 576 px) the name has a line of its own and the minus button, the points, the plus button and the remove button sit under it, instead of squeezing the name to a few characters. The points box now has a fixed width, so the name box is wider on every screen.
- Both were found by the walkthrough of 0.20.0 (problems 1 and 2). Upgrade step for this version (no schema change).

## 0.20.0 - 2026-12-05

- **Scoreboard: coloured blocks.** Every entry on the scoreboard is a block in one of the colours of the activity's colour scheme, with text that stays readable on it, like the groups on the Group generator tab. The colour follows the order in which the entries were added, not the ranking, so a block keeps its colour while points move it up and down; groups added to an empty board get the same colours as on the Group generator tab. The place number stays on every block.
- **Timer and Counter: always in the middle.** A single timer or counter, or a row that is not full, is now centred in the page, as the buttons above them are; in full screen they were already centred. Nothing to set.
- Upgrade step for this version (no schema change).

## 0.19.0 - 2026-12-04

- **Group generator: rename the groups.** The name of each generated group is a text box in the group's card, so the teacher can type any name (a team name for a group challenge, a topic, a colour) instead of "Group 1", "Group 2". It works in the normal and the full-screen layout; the number of people stays beside the name. An emptied name goes back to "Group n", and a new draw starts again with the default names. **Copy groups** and the scoreboard's **Add generated groups** use the new names, for example "Rocket Team: Ann, Ben, Cat". The names live only in the open page, like the generated groups themselves, so nothing is stored on the server. Names can be up to 40 characters.
- Upgrade step for this version (no schema change).

## 0.18.2 - 2026-12-03

- Lint fix only: two nested ternary expressions in the Sequence timer's script are lookups, so ESLint of the current Moodle branches reports no warnings (the CI of 0.18.0 and 0.18.1 failed on them). No change on screen or in behaviour. Upgrade step for this version number (no schema change).

## 0.18.1 - 2026-12-03

- Lint fix only: the four `clamp()` font sizes added for the Sequence timer carry the same stylelint disable comment as the plugin's other `clamp()` lines, so the Grunt step passes with the newer stylelint of the current Moodle branches. No change on screen. Upgrade step for this version number (no schema change).

## 0.18.0 - 2026-12-03

- New tool, Sequence timer: segments with a label, time, colour and end sound run one after the other, with a large countdown, running order, a clickable progress bar, Start/Pause/Resume/Back/Skip/Reset/+30 s, keys, Repeat and an optional tick in the last seconds; four ready-made sequences. Kept in the browser per activity (no table, service or privacy data); full screen fills the screen with a very large countdown. New Soft chime, Bell and Gong sounds. Idea from the Fancy Timer plugin (mod_fancytimer, Adam Jenkins, GNU GPL v3 or later). Upgrade step for this version number (no schema change); existing activities tick the tool in the settings.

## 0.17.0 - 2026-12-03

- Full screen, Timer and Counter: the cards are a grid that fills the screen, with the text sized so that every timer (up to 4) and counter (up to 8) is visible without scrolling, one card large or many smaller. Fitted again on a screen resize and when a card is added or removed.
- The fitting code of the Group generator moved to a shared AMD module (`fullfit`) used by the Group generator, Timer and Counter; it also checks that nothing sticks out to the side. New Behat scenarios for timers and counters in full screen. Upgrade step for this version number (no schema change).

## 0.16.1 - 2026-12-03

- Scoreboard: the hint that goes with "Add generated groups" is under the add buttons instead of between them, so "Add participants" and its name chooser no longer drop onto a second line. New Behat checks for this layout. Upgrade step for this version number (no schema change).

## 0.16.0 - 2026-12-03

- Scoreboard: a "Clear scoreboard" button next to "Reset scores" removes every team, group and participant (after asking). New AJAX-only service `mod_classroomtoolbox_clear_scores` (capability `mod/classroomtoolbox:managescores`) and the log action `clear`. "Reset scores" still only sets the scores to zero.
- Scoreboard: an "Add generated groups" button (when the Group generator tool is on) imports the groups made on the Group generator tab as one entry per group, with the members in the label ("Group 1: Ann, Ben, Cat", shortened to 100 characters). The tools share the groups through a `mod_classroomtoolbox:groups` event on the toolbox; nothing about them is stored on the server.
- New tests: Behat (import of generated groups, clear, cancel, add again) and PHPUnit (service, access, log). Upgrade step for this version number (no schema change).

## 0.15.1 - 2026-12-03

- Full screen, Group generator: the generated groups are a grid (several columns) instead of one tall column, and the text is sized so that every group is visible on the screen without scrolling (3 groups or 50). It is fitted again when the screen size changes or Hide names is used; the grid is measured without a scrollbar, which would otherwise narrow it and make it taller. On a small screen the settings panel scrolls inside itself.
- The Hide names button is shown before the groups are drawn, so the groups are fitted to the room that is left under it.
- New Behat scenario: 12 groups in full screen are all visible, in a grid. Upgrade step for this version number (no schema change).

## 0.15.0 - 2026-12-02

- Full screen: every tool (Name wheel, Group generator, Stopwatch, Timer, Counter, Scoreboard) now sits in the middle of the screen, across and down. The wheels and the names panel are centred together; with the names hidden the wheel is alone in the middle. Two wheels are the same size.
- The name format (first and last name, first name only, last name only) is chosen on the Name wheel and Group generator tabs, and next to "Add participants" on the Scoreboard tab, so the settings page is no longer needed. The choice is remembered in the browser; the activity setting is where each tab starts. Changing it on the wheel puts back names that were taken off.
- The groups are offered on the Name wheel and Group generator tabs whatever the activity's group mode is, as long as the course has groups, so the group mode no longer has to be changed in the settings. Separate groups mode still limits who sees which group. A course with no groups shows no group chooser.
- The names, groups and words of the wheel, group generator and scoreboard are passed to the scripts in a data attribute instead of the arguments of `js_call_amd()`, which Moodle warns about above 1024 characters (a class of about twenty students passed it).
- New tests: name format on each tab (Behat), groups without a group mode (Behat, PHPUnit), centring of each tool in full screen (Behat), all name formats at once (PHPUnit).
- Upgrade step for this version number (no schema change).

## 0.14.1 - 2026-12-02

- Stopwatch: the lap list no longer shows an automatic number in front of each lap's own name. Newest lap first, each row reads "Lap 3", "Lap 2", "Lap 1" (it showed "1. Lap 3").

## 0.14.0 - 2026-12-02

- New activity setting "Participant names": use each participant's first and last name, just the first name, or just the last name on the wheel, in the groups and in the scoreboard suggestions. Two participants who share a first (or last) name both stay on the list. A participant with no first or last name falls back to the whole name. Saved in backups; default is the whole name.
- Full screen now fills the screen: the wheel grows to the height the screen allows, the stopwatch, timer and counter numbers, the group cards, the laps list and the counter buttons are larger, and the tool uses the whole width and height.
- Upgrade steps added for the 0.13.0 and 0.13.1 version numbers (no schema change); a new database field `nameformat` (default `full`).

## 0.13.1 - 2026-12-02

- Group names containing &, < or quotes now show as typed (they were shown HTML-escaped, e.g. "Tom &amp; Jerry") in the wheel and groups choosers and when added to the scoreboard.
- Restoring a backup applies the scoreboard limits: at most 100 entries, no repeated or empty names; the "use enrolled" setting is limited to 0 or 1.
- Code comments say why the scoreboard names and timer presets are read as raw text (they are cleaned and validated afterwards).

## 0.13.0 - 2026-12-02

- Hide names button: on the Name wheel tab, and on the Groups tab once groups are generated, the names panel can be hidden so the wheel or the groups use the whole width of the screen, and shown again.

## 0.12.3 - 2026-11-23

- Documentation only: new screenshots of every tool, README requirements and support sections; release zips leave out the CI folder.

## 0.12.2 - 2026-11-23

- One "Spin both wheels" button: the second wheel starts half a second after the first and both winners appear together as "Student 1 and Student 2", with Remove both / Keep both.
- README now says counter names are saved as typed in the browser.

## 0.12.1 - 2026-11-23

- Both wheels can spin at the same time; their winners are shown one after the other.

## 0.12.0 - 2026-11-23

- Add second wheel button on the Name wheel tab: names are split at random between two wheels, each spun on its own, with nothing removed automatically. Replaces the Pick partners switch.

## 0.11.2 - 2026-11-23

- The duck quack alarm sound was rebuilt, tuned against measurements of a real quack.

## 0.11.1 - 2026-11-23

- The duck quack alarm sound was rebuilt to sound more like a duck.

## 0.11.0 - 2026-11-23

- Each timer can use one of six alarm sounds (siren, beeps, alarm clock, klaxon, futuristic beeps, duck quack) with a Try sound button.
- The Partner wheel is now a "Pick partners" switch on the Name wheel tab instead of a separate tool.

## 0.10.0 - 2026-11-23

- New Partner wheel tool (two spins pick a pair; an odd one out joins the last pair).
- Each tool's settings are remembered in the browser; the open tab is remembered too.
- Start all timers button.
- Timer alarm is now a hazard siren.

## 0.9.1 - 2026-11-23

- Scoreboard services also require the view capability; erasing an activity's data now clears its extra names too.

## 0.9.0 - 2026-11-23

- Fix: the scoreboard refreshes again after a teacher unpauses it.
- Teacher-only: students no longer have the view capability (removed from the student role on upgrade), cannot open the toolbox and do not see it on the course page. Completion on view is no longer offered.

## 0.8.8 - 2026-11-23

- Timer klaxon is a little louder (about +1.6 dB, near the limit before clipping).

## 0.8.7 - 2026-11-23

- Timer klaxon is louder (square-wave horn, about +2 dB) and a little buzzier.

## 0.8.6 - 2026-11-23

- Timer klaxon is louder (compressor with make-up gain, about +1.6 dB).

## 0.8.5 - 2026-11-23

- Timer klaxon is longer (about 4 seconds).

## 0.8.4 - 2026-11-23

- Timer klaxon is louder.

## 0.8.3 - 2026-11-23

- Timer klaxon sounds three times (shorter blasts, still about 3 seconds in all).

## 0.8.2 - 2026-11-23

- Timer alarm is now a submarine dive klaxon (two horn blasts, about 3 seconds).

## 0.8.1 - 2026-11-23

- Timer alarm sounds like an alarm clock and lasts about 3 seconds.

## 0.8.0 - 2026-12-20

- Group generator cards are coloured per group (from the colour scheme).
- Full privacy provider (declares the stored free text), RISK_SPAM on managescores, readonlysession on get_scores, upgrade.txt.
- Name wheel ticks while spinning and chimes when a name is picked; shared, remembered Sound switch (the timer alarm uses it too).

## 0.7.1 - 2026-12-15

- Accessibility: readable text on every wheel wedge (4.5:1), focus trap and Escape in the winner dialog, h2 tool headings, no sideways scroll at 320 px, clearer names for assistive technology, pause switch for the live scoreboard.
- Security hardening: narrower participants query, backup restore limits for the names list, lock on adding scoreboard entries, slower refresh while the board is idle.
- New axe-core accessibility Behat feature.

## 0.7.0 - 2026-12-08

- Added the Scoreboard tool: teachers manage teams or names and points, students watch a live, read-only board.
- New capability `managescores`, new table `classroomtoolbox_scores` (upgrade step), six AJAX web services and a `scoreboard_changed` event.
- Backup, restore and duplication include scoreboard entries.

## 0.6.0 - 2026-12-01

- Added the Group generator, Stopwatch, Timer and Counter tools and a Full screen button.
- New Timer presets setting (`timerpresets` field, upgrade step).
- Existing activities keep only the Name wheel on until their settings are changed.

## 0.5.0 - 2026-11-30

- **Renamed to Classroom Toolbox** (`mod_classroomtoolbox`), a clean new plugin: the Moodle component cannot be renamed in place. The old `mod_namewheel` is left untouched; see `cli/migrate_from_namewheel.php` to move existing wheels across.
- New tab shell with a tool registry: each tool is a tab, switched on per activity in the settings (**Tools** section). The tab bar only appears when more than one tool is on.
- The name wheel is now the first tool (`wheel`); its behaviour is unchanged.
- New `tools` database field; backup and restore include it.
- Tests: new registry, tab-shell and wheel-tool tests; existing tests and Behat features renamed.

Everything below is the history of the plugin as `mod_namewheel`.

## 0.4.4 - 2026-11-29

- Tests: PHPUnit suite and generator (11 tests) and Behat features (8 scenarios).

## 0.4.3 - 2026-11-28

- Wrap the spin in core/pending so automated tests wait for it.

## 0.4.2 - 2026-11-27

- Security hardening: explicit format_string contexts, capability-filtered course index, names-list size limit, sanitised colour scheme on restore.

## 0.4.1 - 2026-11-26

- Security: require `moodle/course:viewparticipants` to list participant names.
- Fix: names with `$` replacement patterns in the removal announcement.
- Privacy: clarified the privacy provider statement.

## 0.4.0 - 2026-11-25

- Added a High contrast colour scheme (WCAG AAA text contrast).
- Docs: added a screenshot to the README.

## 0.3.0 - 2026-11-24

- Added selectable colour schemes (Classic, Ocean, Sunset, Pastel).

## 0.2.1 - 2026-11-23

- Security: respect group visibility when listing groups and members.

## 0.2.0 - 2026-11-23

- Added multi-group selection to combine groups on one wheel; replaced the single-group dropdown.

## 0.1.1 - 2026-11-22

- Security: removed guest access from the view capability; participant names hidden from guests; separate-groups mode restricted to the viewer's own group.

## 0.1.0 - 2026-11-22

- First release: animated spinning name wheel activity, remove-winner option, course participants plus extra names, shuffle/sort/reset, accessibility, backup/restore, privacy provider.
