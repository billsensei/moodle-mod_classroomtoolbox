# Changes in 0.18.0 (2026-12-03)

- **New tool: Sequence timer.** A timer made of segments that run one after the other, for activities such as "three speakers, two minutes each, then change groups". Each segment has a label, a time, a colour and a sound at its end (Soft chime, Bell, Gong or one of the timer's alarms). It shows the label, a very large countdown, the position ("Segment 2 of 4"), the running order and a progress bar you can click to jump. Start, Pause, Resume, Back, Skip, Reset, +30 s, hide the controls, keyboard keys, an optional tick in the last 3, 5 or 10 seconds, and Repeat. Four ready-made sequences: Three-person talk, Pair talk, Think-pair-share, Simple countdown.
- The segments (and Repeat and the warning) are kept in the browser, per activity, like the other tools' settings; nothing is stored on the server, so there is no new table, service or privacy data. The tool is switched on for new activities; existing activities get it by ticking **Sequence timer** under Tools in the settings.
- In full screen the stage fills the screen with a very large countdown.
- New sounds in the shared sound module: Soft chime, Bell and Gong.
- The idea comes from the Fancy Timer plugin (mod_fancytimer) by Adam Jenkins, GNU GPL v3 or later, and is credited in the README and in the code; this tool is written for this plugin and keeps its data in the browser.
- New tests: Behat (the sequence timer, its tab, full screen, accessibility, the settings page) and PHPUnit (the tool registry and rendering). Upgrade step for this version (no schema change).
