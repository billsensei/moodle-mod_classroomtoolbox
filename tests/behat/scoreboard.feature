@mod @mod_classroomtoolbox @javascript
Feature: Scoreboard
  In order to run a points competition in class
  As a teacher
  I need a scoreboard I can add teams to and give points, that I can show the class

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Tina      | Teacher  |
      | student1 | Alice     | Anderson |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "groups" exist:
      | name    | course | idnumber |
      | Group A | C1     | GA       |
    And the following "activities" exist:
      | activity         | name  | course | idnumber | tools      |
      | classroomtoolbox | Board | C1     | tb1      | scoreboard |

  Scenario: A teacher builds a board and gives points
    Given I am on the "Board" "classroomtoolbox activity" page logged in as teacher1
    Then I should see "No teams or names yet" in the "[data-region='score-empty']" "css_element"
    When I set the field "Team or name (separate several with commas)" to "Team Red, Team Blue"
    And I click on "[data-region='score-add-form'] button[type='submit']" "css_element"
    Then the scoreboard order should be "Team Red, Team Blue"
    When I press "Add points to Team Blue"
    And the scoreboard has settled
    And I press "Add points to Team Blue"
    And the scoreboard has settled
    And I press "Add points to Team Red"
    And the scoreboard has settled
    Then the scoreboard order should be "Team Blue, Team Red"
    And the scoreboard score of "Team Blue" should be "2"
    And the scoreboard score of "Team Red" should be "1"
    When I set the field "Points per click" to "5"
    And I press "Add points to Team Red"
    And the scoreboard has settled
    Then the scoreboard order should be "Team Red, Team Blue"
    And the scoreboard score of "Team Red" should be "6"
    When I press "Subtract points from Team Red"
    Then the scoreboard score of "Team Red" should be "1"

  Scenario: A teacher can type an exact score and rename an entry
    Given the scoreboard of "Board" has these entries:
      | label    | score |
      | Team Red | 3     |
    And I am on the "Board" "classroomtoolbox activity" page logged in as teacher1
    When I set the field with xpath "//input[@data-field='points' and @aria-label='Points for Team Red']" to "42"
    Then the scoreboard score of "Team Red" should be "42"
    When I set the field with xpath "//textarea[@data-field='label']" to "Crimson"
    Then the scoreboard order should be "Crimson"
    And the scoreboard score of "Crimson" should be "42"

  Scenario: Entries can be added from the groups and the participants
    Given I am on the "Board" "classroomtoolbox activity" page logged in as teacher1
    When I press "Add groups"
    Then the scoreboard order should be "Group A"
    When I press "Add participants"
    Then the scoreboard order should be "Group A, Alice Anderson"

  Scenario: Entries can be removed, and resetting asks first
    Given the scoreboard of "Board" has these entries:
      | label     | score |
      | Team Red  | 12    |
      | Team Blue | 7     |
    And I am on the "Board" "classroomtoolbox activity" page logged in as teacher1
    When I press "Remove Team Blue"
    Then the scoreboard order should be "Team Red"
    When I press "Reset scores"
    Then I should see "Set every score back to zero?"
    When I click on "Cancel" "button" in the "Reset the scoreboard" "dialogue"
    Then the scoreboard score of "Team Red" should be "12"
    When I press "Reset scores"
    And I click on "Reset scores" "button" in the "Reset the scoreboard" "dialogue"
    Then the scoreboard score of "Team Red" should be "0"
    And the scoreboard order should be "Team Red"

  Scenario: The whole scoreboard can be cleared, after asking
    Given the scoreboard of "Board" has these entries:
      | label     | score |
      | Team Red  | 12    |
      | Team Blue | 7     |
    And I am on the "Board" "classroomtoolbox activity" page logged in as teacher1
    And I press "Add participants"
    And the scoreboard order should be "Team Red, Team Blue, Alice Anderson"
    When I press "Clear scoreboard"
    Then I should see "Remove every team and name from the scoreboard?"
    When I click on "Cancel" "button" in the "Clear the scoreboard" "dialogue"
    Then the scoreboard order should be "Team Red, Team Blue, Alice Anderson"
    When I press "Clear scoreboard"
    And I click on "Clear scoreboard" "button" in the "Clear the scoreboard" "dialogue"
    Then I should not see "Team Red"
    And I should not see "Alice Anderson"
    And I should see "No teams or names yet" in the "[data-region='score-empty']" "css_element"
    # The buttons still work on the empty board.
    When I press "Add groups"
    Then the scoreboard order should be "Group A"

  Scenario: Groups made on the Group generator can be added as one entry per group
    Given the following "activities" exist:
      | activity         | name  | course | idnumber | tools            | names         |
      | classroomtoolbox | Teams | C1     | tb2      | groups,scoreboard | Guest Speaker |
    And I change window size to "1920x1080"
    And I am on the "Teams" "classroomtoolbox activity" page logged in as teacher1
    When I click on "Scoreboard" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    Then the "Add generated groups" "button" should be disabled
    And I should see "Make groups on the Group generator tab first"
    # The hint is under the buttons and does not push any of them onto another line.
    And "[data-region='score-generated-hint']" should be below "[data-action='score-add-participants']"
    And "[data-action='score-add-generated']" should be on the same line as "[data-action='score-add-participants']"
    When I click on "Group generator" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    And I set the field "Amount" to "2"
    And I press "Generate groups"
    And I click on "Scoreboard" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    Then the "Add generated groups" "button" should be enabled
    And I should not see "Make groups on the Group generator tab first"
    When I press "Add generated groups"
    Then the scoreboard names should include "Group 1 | Group 2"
    # Only the group names are put on the scoreboard, unless "Include participant names" is ticked.
    And I should not see "Alice Anderson" in the "[data-region='score-list']" "css_element"
    And I should not see "Guest Speaker" in the "[data-region='score-list']" "css_element"

  Scenario: The participant names of the groups can be added to the blocks as well
    Given the following "activities" exist:
      | activity         | name  | course | idnumber | tools             | names         |
      | classroomtoolbox | Teams | C1     | tb2      | groups,scoreboard | Guest Speaker |
    And I change window size to "1920x1080"
    And I am on the "Teams" "classroomtoolbox activity" page logged in as teacher1
    When I click on "Group generator" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    And I set the field "Amount" to "2"
    And I press "Generate groups"
    And I click on "Scoreboard" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    Then the field "Include participant names" matches value ""
    When I click on "Include participant names" "checkbox"
    And I press "Add generated groups"
    Then the scoreboard names should include "Group 1 | Group 2"
    And I should see "Alice Anderson" in the "[data-region='score-list']" "css_element"
    And I should see "Guest Speaker" in the "[data-region='score-list']" "css_element"
    # The choice is remembered in this browser.
    When I reload the page
    And I click on "Scoreboard" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    Then the field "Include participant names" matches value "1"

  Scenario: Groups that were renamed are added to the scoreboard under their new names
    Given the following "activities" exist:
      | activity         | name  | course | idnumber | tools             | names         |
      | classroomtoolbox | Teams | C1     | tb2      | groups,scoreboard | Guest Speaker |
    And I change window size to "1920x1080"
    And I am on the "Teams" "classroomtoolbox activity" page logged in as teacher1
    When I click on "Group generator" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    And I set the field "Amount" to "2"
    And I press "Generate groups"
    And I set the field "Name of group 1" to "Rocket Team"
    And I click on "Scoreboard" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    And I press "Add generated groups"
    Then the scoreboard names should include "Rocket Team | Group 2"

  Scenario: Every entry is a coloured block, in the colours of the Group generator, and keeps its colour when the order changes
    Given I am on the "Board" "classroomtoolbox activity" page logged in as teacher1
    When I set the field "Team or name (separate several with commas)" to "Team Red, Team Blue, Team Green"
    And I click on "[data-region='score-add-form'] button[type='submit']" "css_element"
    Then the scoreboard block of "Team Red" should have the colour "rgb(51, 105, 232)"
    And the scoreboard block of "Team Blue" should have the colour "rgb(213, 15, 37)"
    And the scoreboard block of "Team Green" should have the colour "rgb(238, 178, 17)"
    When I press "Add points to Team Green"
    And the scoreboard has settled
    Then the scoreboard order should be "Team Green, Team Red, Team Blue"
    And the scoreboard block of "Team Green" should have the colour "rgb(238, 178, 17)"
    And the scoreboard block of "Team Red" should have the colour "rgb(51, 105, 232)"

  Scenario: A long name wraps in its box instead of being cut off
    Given the scoreboard of "Board" has these entries:
      | label                                                                                 | score |
      | Rocket Team of Alice Anderson, Bartholomew Montgomery, Wilhelmina Featherstonehaugh   | 3     |
    When I am on the "Board" "classroomtoolbox activity" page logged in as teacher1
    Then the text in "[data-region='score-list'] [data-field='label']" should not be cut off

  Scenario: The entries are blocks in a grid, with the points in the middle and the buttons at the bottom
    Given the scoreboard of "Board" has these entries:
      | label     | score |
      | Team Red  | 12    |
      | Team Blue | 9     |
      | Team Green | 7    |
    And I change window size to "1920x1080"
    When I am on the "Board" "classroomtoolbox activity" page logged in as teacher1
    Then "[data-region='score-list'] li:nth-child(2)" should be on the same line as "[data-region='score-list'] li:nth-child(1)"
    And "[data-region='score-list'] li:nth-child(3)" should be on the same line as "[data-region='score-list'] li:nth-child(1)"
    # In each block the name is at the top, the points are in the middle and the buttons are at the bottom.
    And "[data-region='score-list'] li:first-child [data-field='points']" should be below "[data-region='score-list'] li:first-child [data-field='label']"
    And "[data-region='score-list'] li:first-child [data-action='score-up']" should be below "[data-region='score-list'] li:first-child [data-field='points']"
    And "[data-region='score-list'] li:first-child [data-action='score-down']" should be on the same line as "[data-region='score-list'] li:first-child [data-action='score-up']"
    And "[data-region='score-list'] li:first-child [data-field='points']" should be centred across in "[data-region='score-list'] li:first-child"

  Scenario: Only the name is needed in a block, and the people in the team are optional
    Given the scoreboard of "Board" has these entries:
      | label     | score |
      | Team Red  | 12    |
    And I am on the "Board" "classroomtoolbox activity" page logged in as teacher1
    Then I should not see "Alice Anderson"
    And the scoreboard score of "Team Red" should be "12"

  Scenario: On a narrow screen the blocks stay readable
    Given the scoreboard of "Board" has these entries:
      | label     | score |
      | Team Blue | 3     |
    And I change window size to "500x900"
    When I am on the "Board" "classroomtoolbox activity" page logged in as teacher1
    Then the width of "[data-region='score-list'] [data-field='label']" should be at least "150" pixels
    And "[data-region='score-list'] .mod_classroomtoolbox-score-controls" should be below "[data-field='label']"

  Scenario: A long list of people is shortened to fit
    Given the following "activities" exist:
      | activity         | name  | course | idnumber | tools             |
      | classroomtoolbox | Teams | C1     | tb2      | groups,scoreboard |
    And I am on the "Teams" "classroomtoolbox activity" page logged in as teacher1
    When I click on "Group generator" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    And I set the field "People to split into groups" to multiline:
      """
      Bartholomew Montgomery A
      Bartholomew Montgomery B
      Bartholomew Montgomery C
      Bartholomew Montgomery D
      Bartholomew Montgomery E
      Bartholomew Montgomery F
      Bartholomew Montgomery G
      Bartholomew Montgomery H
      Bartholomew Montgomery I
      Bartholomew Montgomery J
      Bartholomew Montgomery K
      Bartholomew Montgomery L
      Bartholomew Montgomery M
      Bartholomew Montgomery N
      Bartholomew Montgomery O
      Bartholomew Montgomery P
      Bartholomew Montgomery Q
      Bartholomew Montgomery R
      Bartholomew Montgomery S
      Bartholomew Montgomery T
      Bartholomew Montgomery U
      """
    And I set the field "Amount" to "1"
    And I press "Generate groups"
    And I click on "Scoreboard" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    And I click on "Include participant names" "checkbox"
    And I press "Add generated groups"
    Then the scoreboard names should include "Group 1"
    And I should see "…" in the "[data-region='score-list']" "css_element"

  Scenario: The live updates can be paused
    Given the scoreboard of "Board" has these entries:
      | label    | score |
      | Team Red | 12    |
    And I am on the "Board" "classroomtoolbox activity" page logged in as teacher1
    And the scoreboard order should be "Team Red"
    When I click on "Pause live updates" "checkbox"
    And the scoreboard of "Board" has these entries:
      | label     | score |
      | Team Blue | 20    |
    And I wait "7" seconds
    Then the scoreboard order should be "Team Red"
    When I click on "Pause live updates" "checkbox"
    And I wait "2" seconds
    Then the scoreboard order should be "Team Blue, Team Red"

  Scenario: Points per click is remembered after a reload
    Given I am on the "Board" "classroomtoolbox activity" page logged in as teacher1
    When I set the field "Points per click" to "5"
    And I reload the page
    Then the field "Points per click" matches value "5"

  Scenario: The participants can be added as first names or last names, chosen next to the button
    Given I am on the "Board" "classroomtoolbox activity" page logged in as teacher1
    When I set the field with xpath "//select[@data-region='score-nameformat']" to "First name only"
    And I press "Add participants"
    Then the scoreboard order should be "Alice"
    When I set the field with xpath "//select[@data-region='score-nameformat']" to "Last name only"
    And I press "Add participants"
    Then the scoreboard order should be "Alice, Anderson"
    When I reload the page
    Then the field with xpath "//select[@data-region='score-nameformat']" matches value "Last name only"
