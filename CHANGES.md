# Unreleased

- **Added `composer.json`** so the plugin can be registered on Packagist (`billsensei/moodle-mod_classroomtoolbox`, type `moodle-mod`, installs to `mod/classroomtoolbox`). No code change.

# Changes in 0.23.1 (2026-12-08)

- **A server that cannot draw the QR code no longer breaks the poll.** On PHP 8.4 with the JIT compiler set to 1235, the QR library bundled with Moodle fails. The poll now starts anyway, and the screen shows the voting address with a note instead of the code. To get the code back on such a server, set `opcache.jit=disable`. Upgrade step for this version (no schema change).
