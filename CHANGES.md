# Changes in 0.17.0 (2026-12-03)

- **Full screen, Timer and Counter.** The timers and the counters now fill the screen as a grid of cards, and the text is sized so that every card is visible without scrolling: one timer is large, four timers (or eight counters) are smaller and share the screen. The size is fitted again when the screen changes or a timer or counter is added or removed. Everything inside the cards (the big number, buttons, the minutes and seconds boxes, the sound chooser) grows and shrinks together.
- The sizing code that the Group generator used is now shared (`mod_classroomtoolbox/fullfit`) and used by the Group generator, Timer and Counter. It also checks that nothing sticks out to the side.
- New Behat scenarios: 1 and 4 timers, and 1 and 8 counters, all fit on the screen and fill it, also on a smaller screen (they fail on 0.16.1). Upgrade step for this version (no schema change).
