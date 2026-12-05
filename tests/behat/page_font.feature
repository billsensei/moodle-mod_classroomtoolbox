@mod @mod_classroomtoolbox @javascript
Feature: The tools follow the font and the text size of the page
  In order to read the tools when I use an accessibility tool
  As a teacher
  I need the wheel, the groups and the other tools to use the font and the text size the page uses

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
      | activity         | name    | course | idnumber | tools                                    |
      | classroomtoolbox | Toolbox | C1     | tb1      | wheel,groups,timer,counter,scoreboard    |
    And the scoreboard of "Toolbox" has these entries:
      | label     | score |
      | Team Blue | 3     |
    And I change window size to "1400x1000"
    And I am on the "Toolbox" "classroomtoolbox activity" page logged in as teacher1

  Scenario: The wheel is drawn in the font the page uses, also after it changes
    Then the wheel text should use the font "sans-serif"
    When I change the page font to "Georgia, serif"
    Then the wheel text should use the font "Georgia"

  Scenario: The wheel text follows a larger text size
    When I change the page text size to "24" pixels
    Then the wheel text should be at least "55" pixels

  Scenario: The groups and the other tools use the font of the page
    When I change the page font to "Georgia, serif"
    And I click on "Group generator" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    And I set the field "Amount" to "2"
    And I press "Generate groups"
    Then "[data-region='groupgen-result'] .card-header" should use the font "Georgia"
    And "[data-region='groupgen-result'] .list-group-item" should use the font "Georgia"
    And "textarea.mod_classroomtoolbox-groupgen-name" should use the font "Georgia"
    When I click on "Timer" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    Then "[data-region='timer-card'] .mod_classroomtoolbox-display" should use the font "Georgia"
    When I click on "Counter" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    Then "[data-region='counter-card'] .mod_classroomtoolbox-display" should use the font "Georgia"
    When I click on "Scoreboard" "button" in the "[data-region='toolbox'] [role='tablist']" "css_element"
    Then "[data-region='score-list'] [data-field='points']" should use the font "Georgia"
    And "[data-region='score-list'] [data-field='label']" should use the font "Georgia"
