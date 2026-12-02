# Changes in 0.14.1 (2026-12-02)

- **Stopwatch lap list.** The list was numbered automatically from the top (1, 2, 3) while the newest lap is shown first and every row is already named "Lap N", so it read "1. Lap 3". The automatic numbering is removed: the rows read "Lap 3", "Lap 2", "Lap 1".
- New Behat scenario for the lap order. No database changes (version number bump and an empty upgrade step only).
