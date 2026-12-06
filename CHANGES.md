# Changes in 0.22.3 (2026-12-06)

- **Duplicating a wheel keeps its typed names again.** In 0.22.2 the typed names list was left out of every backup that does not include user data, and duplicating an activity does not include user data, so a duplicated wheel lost its names. The names list is a setting of the wheel and is kept in every backup. The scoreboard is still left out unless the backup includes user data, so a duplicated activity starts with an empty scoreboard. A course reset still clears both.
- This corrects the 0.22.2 note that said duplicating an activity as an admin keeps the scoreboard: it does not.
- Two language strings were in the wrong order (a code checker warning), and the tests for the backup now make a real copy with user data. Upgrade step for this version (no schema change).
