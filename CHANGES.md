# Changes in 0.23.0 (2026-12-08)

- **New tool: Poll.** The teacher types a question with two or three choices on the new Poll tab. Students scan a QR code and tap a choice, **without logging in**. The first tap is final. When the teacher closes the poll, the results show as numbers, a bar chart or a pie chart.
- **Anonymous.** Only a total for each choice is stored: no names, no row per vote, no addresses and no vote times, and votes are not logged. The voting page does not read the Moodle login, even on a phone that is logged in. How the votes are split is hidden until the poll is closed, and a closed poll cannot be reopened. (The web server's own access logs still record addresses and times, as for any page.)
- **Limits.** One vote per phone is enforced only by a cookie, so a private window can vote again, and anyone given the address can vote while the poll is open. Each poll has a new address and closes by itself after two hours. It is for quick classroom questions, not for elections or grading.
- **To use it in a toolbox that already exists, tick Poll in the activity settings.** New toolboxes have it ticked.
- One question at a time: **New question** removes the old one and its results. A course reset clears polls; they are only in backups that include user data.
- New capability `mod/classroomtoolbox:managepoll` (teachers). New database table `classroomtoolbox_polls`, added by the upgrade.
