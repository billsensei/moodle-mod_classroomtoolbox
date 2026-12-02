# Changes in 0.14.0 (2026-12-02)

- **New setting "Participant names"** (whole name, first name only, last name only) for the names taken from the course participants. It applies to the wheel, the group generator and the scoreboard's "Add participants". Shared first or last names are kept; a missing part falls back to the whole name. New database field `classroomtoolbox.nameformat` (default `full`), added by an upgrade step, backed up and restored (an unknown value restores as `full`).
- **Full screen fills the screen.** While full screen is on the tool gets the class `mod_classroomtoolbox-full`: the tool fills the screen, the wheel grows to the screen height, and the big numbers, group cards, laps and counter buttons scale up.
- `db/upgrade.php` now has steps (no schema change) for the 0.13.0 and 0.13.1 version numbers, which had been missed.
- New strings `nameformat`, `nameformat_first`, `nameformat_full`, `nameformat_help`, `nameformat_last`. New tests: name format (PHPUnit, Behat), the full screen layout (Behat), restore of the setting.
