# Changes in 0.18.1 (2026-12-03)

- **Stylesheet lint fix.** The four `clamp()` font sizes that 0.18.0 added for the Sequence timer are marked for the stylesheet linter in the same way as the other `clamp()` lines, because the newer stylelint used by the Moodle 5.0 to 5.3 CI branches rejected them (the Grunt step failed on 0.18.0). Nothing changes on screen. Upgrade step for this version (no schema change).
