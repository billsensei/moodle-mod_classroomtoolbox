# Changes in 0.15.1 (2026-12-03)

- **Full screen: the Group generator shows every group on the screen.** The generated groups are laid out as a grid (several columns) instead of one tall column, and the text grows or shrinks so that all groups are visible without scrolling, whether there are 3 groups or 50. It adjusts again when the screen size changes or when Hide names is used. On a small screen the settings panel scrolls inside itself so the groups never have to.
- New Behat scenario: 12 groups in full screen are all on the screen, in a grid (fails on 0.15.0). Upgrade step for this version (no schema change).
