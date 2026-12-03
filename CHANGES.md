# Changes in 0.18.2 (2026-12-03)

- **JavaScript lint fix.** The Sequence timer's script had two nested conditional expressions (the Start/Pause/Resume button text and the Paused/Finished status text) that ESLint of the current Moodle branches reports as warnings, and the CI of 0.18.0 and 0.18.1 failed on them. They are now lookups. Nothing changes on screen or in behaviour.
- With 0.18.1 (the stylesheet lint fix), this is the first version of the Sequence timer release whose CI is green. Upgrade step for this version (no schema change).
