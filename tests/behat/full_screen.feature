@mod @mod_classroomtoolbox @javascript
Feature: Every tool sits in the middle of the screen in full screen
  In order to show a tool on a classroom screen
  As a teacher
  I need the tool to be centred when I press Full screen

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Tina      | Teacher  |
      | student1 | Alice     | Anderson |
      | student2 | Bob       | Brown    |
      | student3 | Carla     | Chen     |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | student3 | C1     | student        |
    And the following "activities" exist:
      | activity         | name    | course | idnumber | tools                                           |
      | classroomtoolbox | Toolbox | C1     | tb1      | wheel,groups,stopwatch,timer,sequence,counter,scoreboard |
    And the scoreboard of "Toolbox" has these entries:
      | label     | score |
      | Team Red  | 12    |
      | Team Blue | 7     |
    # The test browser keeps a small screen in real full screen, so the layout is switched on directly, over the window.
    And I change window size to "1920x1080"
    And I am on the "Toolbox" "classroomtoolbox activity" page logged in as teacher1
    And I switch on the full screen layout

  Scenario: The name wheel sits in the middle, and is alone in the middle when the names are hidden
    Then "[data-region='wheel']" should be centred down in "[data-region='tool-panel'][data-tool='wheel']"
    When I press "Hide names"
    Then "[data-region='wheel-stagecol']" should be centred across in "[data-region='tool-panel'][data-tool='wheel']"
    And "[data-region='wheel']" should be centred down in "[data-region='tool-panel'][data-tool='wheel']"

  Scenario: The group generator and its groups sit in the middle
    When I click on "Group generator" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    And I press "Generate groups"
    Then "[data-region='groups']" should be centred down in "[data-region='tool-panel'][data-tool='groups']"
    # The wheel tab, hidden, has a button with the same name.
    When I click on "Hide names" "button" in the "[data-region='groups']" "css_element"
    Then "[data-region='groupgen-result']" should be centred across in "[data-region='tool-panel'][data-tool='groups']"

  Scenario: Many groups are laid out as a grid and all of them fit on the screen
    When I click on "Group generator" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    And I set the field "People to split into groups" to multiline:
      """
      Ann
      Ben
      Cat
      Dan
      Eve
      Fay
      Gus
      Hal
      Ida
      Jon
      Kim
      Lee
      Mia
      Ned
      Oli
      Pat
      Quy
      Rae
      Sam
      Tia
      Uma
      Val
      Wes
      Zoe
      """
    And I set the field "Amount" to "12"
    And I press "Generate groups"
    Then all the generated groups should be visible on the screen in a grid
    When I click on "Hide names" "button" in the "[data-region='groups']" "css_element"
    Then all the generated groups should be visible on the screen in a grid

  Scenario: The stopwatch sits in the middle
    When I click on "Stopwatch" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    Then "[data-region='stopwatch']" should be centred across and down in "[data-region='tool-panel'][data-tool='stopwatch']"

  Scenario: The timer sits in the middle
    When I click on "Timer" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    Then "[data-region='timer']" should be centred down in "[data-region='tool-panel'][data-tool='timer']"
    And "[data-region='timer-list'] .mod_classroomtoolbox-timer-card" should be centred across in "[data-region='tool-panel'][data-tool='timer']"

  Scenario: The counters sit in the middle
    When I click on "Counter" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    Then "[data-region='counter']" should be centred down in "[data-region='tool-panel'][data-tool='counter']"
    And "[data-region='counter-list'] .card" should be centred across in "[data-region='tool-panel'][data-tool='counter']"

  Scenario: One timer fills the screen, and so do four, also on a smaller screen
    When I click on "Timer" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    Then all 1 "[data-region='timer-card']" cards should fill the screen
    When I press "Add timer"
    And I press "Add timer"
    And I press "Add timer"
    Then all 4 "[data-region='timer-card']" cards should fill the screen
    When I change window size to "1280x720"
    Then all 4 "[data-region='timer-card']" cards should fill the screen
    When I press "Remove timer (Timer 4)"
    Then all 3 "[data-region='timer-card']" cards should fill the screen

  Scenario: One counter fills the screen, and so do eight, also on a smaller screen
    When I click on "Counter" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    Then all 1 "[data-region='counter-card']" cards should fill the screen
    When I press "Add counter"
    And I press "Add counter"
    And I press "Add counter"
    And I press "Add counter"
    And I press "Add counter"
    And I press "Add counter"
    And I press "Add counter"
    Then all 8 "[data-region='counter-card']" cards should fill the screen
    When I change window size to "1280x720"
    Then all 8 "[data-region='counter-card']" cards should fill the screen

  Scenario: The sequence timer fills the screen, with a big countdown, also on a smaller screen
    When I click on "Sequence timer" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    Then all 1 "[data-region='seq-stage']" cards should fill the screen
    And the text of "[data-region='seq-countdown']" should be at least "180" pixels high
    When I change window size to "1280x720"
    Then all 1 "[data-region='seq-stage']" cards should fill the screen
    And "[data-region='seq-editor']" "css_element" should not be visible

  Scenario: The scoreboard sits in the middle
    When I click on "Scoreboard" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    Then "[data-region='scoreboard']" should be centred across and down in "[data-region='tool-panel'][data-tool='scoreboard']"

  Scenario: Many scoreboard blocks are laid out as a grid and all of them fit on the screen
    Given the scoreboard of "Toolbox" has these entries:
      | label      | score |
      | Team 01    | 1     |
      | Team 02    | 2     |
      | Team 03    | 3     |
      | Team 04    | 4     |
      | Team 05    | 5     |
      | Team 06    | 6     |
      | Team 07    | 7     |
      | Team 08    | 8     |
      | Team 09    | 9     |
      | Team 10    | 10    |
      | Team 11    | 11    |
      | Team 12    | 12    |
    And I am on the "Toolbox" "classroomtoolbox activity" page logged in as teacher1
    And I switch on the full screen layout
    When I click on "Scoreboard" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    Then all 14 "[data-region='score-list'] li" cards should fill the screen
