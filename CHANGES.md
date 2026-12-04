# Changes in 0.19.0 (2026-12-04)

- **Group generator: rename the groups.** The name of each generated group is a text box in the group's card, so the teacher can type any name (a team name for a group challenge, a topic, a colour) instead of "Group 1", "Group 2". It works in the normal and the full-screen layout; the number of people stays beside the name. An emptied name goes back to "Group n", and a new draw starts again with the default names. **Copy groups** and the scoreboard's **Add generated groups** use the new names, for example "Rocket Team: Ann, Ben, Cat". The names live only in the open page, like the generated groups themselves, so nothing is stored on the server. Names can be up to 40 characters.
- Upgrade step for this version (no schema change).
