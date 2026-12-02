# Changes in 0.13.1 (2026-12-02)

- **Group names** are passed to the scripts as plain text instead of HTML-escaped text, so a group called "Tom & Jerry" is no longer shown (or added to the scoreboard) as "Tom &amp; Jerry".
- **Restore** limits scoreboard entries to 100, skips empty and repeated names, and limits "use enrolled" to 0 or 1, as the forms do.
- **Comments** explain the `PARAM_RAW` fields (`add_scores`, `update_score`, timer presets): each is cleaned or validated before it is stored.
- Two new unit tests (group names, restore limits). No database changes (version number bump only).
