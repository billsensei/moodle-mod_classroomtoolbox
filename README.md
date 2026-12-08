# Classroom Toolbox (mod_classroomtoolbox)

[![ci](https://github.com/billsensei/moodle-mod_classroomtoolbox/actions/workflows/ci.yml/badge.svg)](https://github.com/billsensei/moodle-mod_classroomtoolbox/actions/workflows/ci.yml)

A Moodle activity with classroom tools shown as tabs, **for the teacher to use on the classroom screen**. Teachers add it once and switch on the tools they want. Students cannot open it, and it does not appear for them on the course page. The one thing students can reach is the voting page of a poll the teacher has started.

![The Name wheel tool: a colourful wheel of student names with the names list beside it](docs/screenshot.png)

## Tools

Each tool is a tab. Teachers choose which tools are on in the activity settings (Tools). With only one tool on, there is no tab bar. Every tool has a **Full screen** button for projecting it onto a classroom screen: the tool fills the screen, sits in the middle of it, and the wheel, the big numbers and the cards grow to match. The Group generator, Timer and Counter show every group, timer or counter on the screen at once, however many there are, with the text sized to fit.

| Tool | What it does |
|---|---|
| **Name wheel** | Spin a wheel of student names; remove the winner or keep them. An **Add second wheel** button splits the names between two wheels and one button spins both, for picking partners. |
| **Group generator** | Split the class into random groups, by number of groups or people per group. Each group's name can be changed (team names for a challenge). |
| **Stopwatch** | Start, stop, lap and reset, with a lap list. |
| **Timer** | Countdown timers with preset buttons, a choice of alarm sound for each timer and a flash at the end, up to four timers at once, and a **Start all timers** button. |
| **Sequence timer** | A timer made of segments, each with a label, a colour and a sound at its end, for example three speakers of two minutes and a "Change groups!" break. Ready-made sequences, a running order, a progress bar and keys. |
| **Counter** | Up to eight named counters with plus, minus and reset. |
| **Scoreboard** | Teams or names with points, ranked live; the teacher shows it to the class. |
| **Poll** | An anonymous question with two or three choices; students vote from a QR code without logging in. |

![Two wheels side by side, with the names split between them](docs/two-wheels.png)

### Poll

- Type a question and two or three choices, then **Start poll**. Students scan the QR code (or type the address under it) and tap a choice. They do not log in, and the first tap is final.
- While the poll is open the screen shows only how many votes have arrived. **Close poll and show results** shows **Numbers**, a **Bar chart** or a **Pie chart**. A closed poll cannot be reopened.
- **What is stored:** the question, the choices and a total for each choice. No names, no record of each vote, no addresses or times of voting. The web server's access logs are outside the plugin and record addresses and times as for any page.
- **What it cannot stop:** a cookie prevents a second vote from the same browser, but a private window or another device can vote again, and anyone given the address can vote while the poll is open (at most two hours, and 1000 votes). Compare the vote count with the number of students present. Do not use it for elections or grading.
- Students' phones must be able to open your Moodle site's address.
- On PHP 8.4 with `opcache.jit=1235` the QR code cannot be drawn and only the address is shown; `opcache.jit=disable` restores it.

### Name wheel

- **Click the wheel** (or the centre button, or press Enter/Space on it) to spin. A random name is chosen with the browser's crypto random source.
- **Sound**: soft ticks as the wheel passes each name and a chime when one is picked. The **Sound** switch turns it off; the choice is remembered in the browser and also mutes the timer alarm.
- A pop-up announces the winner and offers **Remove from wheel** or **Keep on wheel**.
- The wheel is filled from the course participants (students by default). Tick any combination of the course's groups to combine them on one wheel (in separate groups mode, only your own groups). Extra names can be typed in the settings. **Show names as** on the tab chooses whether participants appear with their first and last name, just their first name, or just their last name; the same chooser is on the Group generator tab and next to the scoreboard's "Add participants". The **Participant names** setting is only where each tab starts.
- Pick one of five colour schemes (Classic, Ocean, Sunset, Pastel, High contrast); it also colours the group generator's cards.
- The names box beside the wheel can be edited live; **Shuffle**, **Sort A-Z** and **Reset wheel** are available.
- Removing a name only changes the current page; reloading restores the full list.

### Second wheel (on the Name wheel tab)

- **Add second wheel** puts a second wheel beside the first and splits the names between the two at random (with an odd number, one wheel gets the extra name). The wheels are headed Wheel 1 and Wheel 2.
- A single **Spin both wheels** button spins them (clicking either wheel does the same; the buttons in the middle of the wheels are hidden). Wheel 1 starts, and Wheel 2 starts by itself half a second later.
- When both wheels have stopped, one dialog shows both winners together, joined by "and": "Student 1 and Student 2", the first from Wheel 1 and the second from Wheel 2. If either wheel has no names, nothing spins and a message says so.
- Nothing is removed automatically: the teacher chooses **Remove both from wheels** (one name comes off each wheel) or **Keep both on wheels**. Under each wheel a "Picked: ..." line shows its last pick.
- **Split names again** mixes everyone still on a wheel at random; **Remove second wheel** puts all the names back on one wheel and brings back the normal Spin button. Each wheel has its own names box; **Reset wheel** and the group tick boxes work across both wheels.
- While the wheels are spinning, the buttons that change the names (add or remove the second wheel, split again, reset, shuffle, sort and the group tick boxes) wait until they have stopped.
- The second wheel is off each time the page opens, and nothing about it is saved.

![Both winners together in one dialog](docs/two-wheels-winners.png)

### Settings that are remembered

Each tool remembers its settings in the browser, per activity, so they are still there after a reload: the open tab, the groups ticked on the wheels and the group generator, the group generator's amount and mode, the timers, their lengths and their alarm sounds, the sequence timer's segments (with their labels), its Repeat and warning choices, the counters and their names, and the scoreboard's points per click. Results, running timers, counter values, the names on the wheels and the class list are not saved. **Counter names and the sequence timer's labels are saved exactly as the teacher typed them**, so if you name a counter or a segment after a student, that name is kept in the browser; on a shared computer, use neutral names or clear the browser's site data for this site.

### Group generator

![The group generator after making three groups](docs/groups.png)

- Starts from the same people as the wheel (course participants you are allowed to see, plus typed names); edit the list freely.
- Choose **Number of groups** or **People per group**, then **Generate groups**. Groups differ in size by at most one person, and the shuffle uses the browser's crypto random source. Each group gets its own colour from the activity's colour scheme.
- Tick which Moodle groups to include (shown whenever the course has groups, whatever the activity's group mode is), and choose **Show names as** first and last name, first name only or last name only.
- **Rename the groups:** the name in each group's card is a text box. Type any name (a team name for a group challenge, a topic) in place of "Group 1"; this works in full screen too. An emptied name goes back to "Group n", a new draw starts again with the default names, and a name can be up to 40 characters. The names are kept only in the open page, like the groups.
- **Copy groups** puts the result on the clipboard as plain text, with the names you gave. The scoreboard's **Add generated groups** uses them as well.

### Stopwatch

![The stopwatch with three laps](docs/stopwatch.png)

Start, stop, **Lap** and reset. Time comes from timestamps, so it stays accurate if the tab is in the background.

### Timer

![Two timers side by side](docs/timer.png)

- Preset buttons (set per activity, default 1, 3, 5, 10 minutes), or type minutes and seconds.
- Each timer has an **Alarm sound** dropdown (Hazard siren, Standard beeps, Alarm clock, Klaxon, Futuristic beeps, Duck quack) and a **Try sound** button that plays it even when Sound is off. The choice is remembered per timer. When time is up the chosen sound plays (switch all sounds off with **Sound**) and the card flashes; the end is also announced to screen readers.
- Up to four timers at once. **Start all timers** starts every timer that is not already running. The browser is asked to keep the screen on while a timer runs.

### Sequence timer

A countdown made of segments, one after the other. Each segment has a **label** shown large above the countdown, a **time**, a **colour** (the whole stage takes that tint; the text colour is chosen for contrast) and a **sound at the end**: Soft chime, Bell, Gong, or one of the timer's alarms, or none. The stage also shows "Segment 2 of 4", the running order (the current segment is outlined) and a progress bar for the whole sequence that you can click to jump to a point.

- **Ready-made sequences**: Three-person talk (three speakers and a "Change groups!" break, repeating), Pair talk, Think-pair-share and a Simple countdown. Edit a segment's label, minutes, seconds, colour and sound, add up to 12 segments, move them up and down and remove them. **Repeat when the last segment ends** makes it go round again; otherwise it stops with "Finished". **Tick in the last seconds** ticks each second of the last 3, 5 or 10 seconds of a segment.
- **Controls**: Start, Pause and Resume, Back (restarts the segment, or goes to the one before when it has only just begun), Skip, Reset and +30 s, and **Hide controls** (the **Show controls** button brings them back). Keys, when the focus is not in a field or on a button: Space starts and pauses, the right and left arrows skip and go back, R resets, + adds 30 seconds and H hides or shows the controls. The **Sound** switch is the same one as on the other tools.
- The segments can only be changed from the start, so press **Reset** first. The segments, Repeat and the warning are remembered in the browser, per activity; a running countdown is not.
- In **Full screen** the stage fills the screen with a very large countdown, and the editor is hidden.
- A segment changeover flashes once (a still outline when the browser asks for reduced motion), and is announced to screen readers. The browser is asked to keep the screen on while it runs.
- The idea of a sequence of labelled, coloured segments with changeover sounds comes from the **Fancy Timer** plugin (`mod_fancytimer`) by Adam Jenkins, GNU GPL v3 or later; the Bell, Gong and Soft chime sounds are built the same way as its sounds. The code here was written for this plugin. Fancy Timer has more (a phone remote, your own recordings, saved presets and a timer shared with students); this tool keeps everything in the browser instead.

### Counter

![Two named counters](docs/counter.png)

Up to eight counters. Rename each one, then raise, lower or reset it.

### Scoreboard

![The scoreboard as a teacher sees it](docs/scoreboard.png)

- A teacher adds teams or names (several at once, separated by commas), or copies in the Moodle **groups** or the **participants** with one click. Names are copied as plain text and are **not linked to user accounts**.
- **+** and **−** give or take points; **Points per click** sets the step. You can also type an exact score or rename an entry. **Reset scores** asks first and keeps the entries; **Clear scoreboard** asks first and removes every team and name. **Add generated groups** (when the Group generator tool is on) imports the groups made on the Group generator tab, one entry per group under its name. Tick **Include participant names** to show the people of each group in small text in the block; they are optional, only the group name is needed.
- The scoreboard is a grid of blocks, like the groups on the Group generator tab: the name at the top, the points in the middle, the minus and plus buttons at the bottom. Each block has one of the colours of the activity's colour scheme; the colour follows the order the entries were added, so a block keeps its colour while points move it around. In full screen every block is visible.
- The board is ranked by points (ties share a place) and re-orders with a short animation. Use **Full screen** to project it.
- The teacher shows the board to the class on the classroom screen; students do not open it themselves. It refreshes itself every few seconds while the tab is open and visible, so a change by a second teacher appears without reloading.
- Who may change it: the capability `mod/classroomtoolbox:managescores` (teachers, non-editing teachers and managers by default). Anyone given `mod/classroomtoolbox:view` without it sees the board read-only.
- Scores are saved in the database, so they survive reloads and are included in backup, restore and duplication. Up to 100 entries per scoreboard. Every change is logged as a `scoreboard_changed` event.

### Accessibility

Every tool is keyboard operable and announces results to screen readers. The wheel prints readable text on every wedge (at least 4.5:1) and offers a 7:1 High contrast scheme. Animations stop for people who ask their system for reduced motion. The scoreboard has a **Pause live updates** switch. An axe-core Behat feature (`tests/behat/accessibility.feature`) checks every tool.

### Privacy

Spins, pairs, groups, laps, timers and counts live only in the open page. The tools' settings (see above) are kept in the browser's own storage on the teacher's computer, not on the server. They never include the class list or the names on the wheels, but counter names and segment labels are saved as typed, so they could include a name if the teacher types one. The scoreboard stores the labels and points a teacher types in; they are plain text, never tied to a user account, and are removed when the entry or the activity is deleted. The plugin keeps no data linked to a user account, and its privacy provider declares the free text it stores so that it shows in Moodle's privacy registry. Note that "Add participants" copies enrolled users' names onto the scoreboard as plain text: after that they are not tied to the account, so deleting a user does not remove them. Remove the entry (or delete the activity) to erase them, and do not copy in more personal data than you need.

## Requirements

- Moodle 5.0 to 5.3 and PHP 8.2 to 8.4 (checked on every push by the CI workflow on Moodle 5.0, 5.1, 5.2 and 5.3, with PostgreSQL and MariaDB).
- No third-party libraries, no external services and no files to download: the sounds are made in the browser.

## Install

Copy this folder to `mod/classroomtoolbox` (Moodle 5.0 - 5.3: `public/mod/classroomtoolbox`) and run the Moodle upgrade, or upload the zip under Site administration > Plugins > Install plugins. Add "Classroom Toolbox" to a course as an activity.

![The activity settings: tools, names, colours and timer presets](docs/settings.png)

### Coming from Name wheel (`mod_namewheel`)

This is a new plugin, so Moodle does not upgrade the old one. Install this plugin next to it, then run (dry run first):

```
php mod/classroomtoolbox/cli/migrate_from_namewheel.php --dry-run
php mod/classroomtoolbox/cli/migrate_from_namewheel.php
```

Back up the site first. After checking the activities, uninstall the old plugin.

## Support

Report bugs and ask for features in the [issue tracker](https://github.com/billsensei/moodle-mod_classroomtoolbox/issues). Please say which Moodle and PHP versions you use. Each release is listed in `CHANGES.md` (latest changes) and `changelog.md` (all versions); developer notes are in `upgrade.txt`.

## Capabilities

- `mod/classroomtoolbox:addinstance` - add a toolbox (teachers, managers).
- `mod/classroomtoolbox:view` - open the toolbox (non-editing teachers, teachers and managers). **Students do not have it**, so they cannot open the toolbox and it is hidden from them on the course page. Upgrading removes it from the student role on existing sites.
- `mod/classroomtoolbox:appear` - appear as a name on the wheel (students by default).
- `mod/classroomtoolbox:managescores` - change the scoreboard (teachers, non-editing teachers, managers).

## Licence

GNU GPL v3 or later.
