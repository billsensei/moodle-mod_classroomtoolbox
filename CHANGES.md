# Changes in 0.22.1 (2026-12-05)

- **The wheel follows the page font.** The names on the wheel used to be drawn in a fixed sans-serif font, so a font chosen by the theme or by an accessibility tool (for example a dyslexia-friendly font) never reached them. The wheel now draws its text in the font of the page, and draws again when the font finishes loading or when a tool changes the font or the text size of the page.
- **A wider font fits its wedge.** A name that is too wide for its wedge in the chosen font is made smaller instead of having its letters squeezed.
- **Larger text sizes are followed.** If the base text size of the page is raised (browser or accessibility tool), the wheel text and the largest size that the full-screen grids (groups, timers, counters, scoreboard) try are raised in the same proportion, as far as everything still fits on the screen.
- The groups, timers, counters and the scoreboard were already drawn in HTML and inherit the font of the page; a new Behat feature (`page_font.feature`) now checks that they keep doing so. Upgrade step for this version (no schema change).
- Not covered: a tool that changes the font only on selected parts of the page, or only the colours and spacing, is not something the plugin can follow; nothing was tested with a particular accessibility plugin.
