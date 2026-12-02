@mod @mod_classroomtoolbox @javascript
Feature: Split people into random groups
  In order to organise group work quickly
  As a teacher
  I need to split the class into a number of groups or into groups of a size

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Tina      | Teacher  |
      | student1 | Alice     | Anderson |
      | student2 | Bob       | Brown    |
      | student3 | Carla     | Chen     |
      | student4 | Dmitri    | Ivanov   |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | student3 | C1     | student        |
      | student4 | C1     | student        |
    And the following "activities" exist:
      | activity         | name    | course | idnumber | tools  | names   |
      | classroomtoolbox | Groupie | C1     | tb1      | groups | Visitor |

  Scenario: The people list holds the students and the typed names
    When I am on the "Groupie" "classroomtoolbox activity" page logged in as teacher1
    Then I should see "5 people" in the "[data-region='groupgen-count']" "css_element"
    And the field "People to split into groups" matches multiline:
      """
      Alice Anderson
      Bob Brown
      Carla Chen
      Dmitri Ivanov
      Visitor
      """

  Scenario: Make a number of groups
    Given I am on the "Groupie" "classroomtoolbox activity" page logged in as teacher1
    When I set the field "Amount" to "2"
    And I press "Generate groups"
    Then I should see "Group 1 (3)" in the "[data-region='groupgen-result']" "css_element"
    And I should see "Group 2 (2)" in the "[data-region='groupgen-result']" "css_element"
    And I should not see "Group 3" in the "[data-region='groupgen-result']" "css_element"
    And I should see "Alice Anderson" in the "[data-region='groupgen-result']" "css_element"
    And I should see "Visitor" in the "[data-region='groupgen-result']" "css_element"

  Scenario: Make groups of a size
    Given I am on the "Groupie" "classroomtoolbox activity" page logged in as teacher1
    When I click on "People per group" "radio"
    And I set the field "Amount" to "2"
    And I press "Generate groups"
    Then I should see "Group 3 (1)" in the "[data-region='groupgen-result']" "css_element"
    And I should not see "Group 4" in the "[data-region='groupgen-result']" "css_element"

  Scenario: Edit the list, and an empty list gives a message
    Given I am on the "Groupie" "classroomtoolbox activity" page logged in as teacher1
    When I set the field "People to split into groups" to multiline:
      """
      One
      Two
      Three
      """
    Then I should see "3 people" in the "[data-region='groupgen-count']" "css_element"
    When I set the field "People to split into groups" to ""
    And I press "Generate groups"
    Then I should see "Add at least one name to make groups." in the "[data-region='groupgen-result']" "css_element"
    When I press "Reset names"
    Then I should see "5 people" in the "[data-region='groupgen-count']" "css_element"

  Scenario: Each generated group has its own background colour
    Given I am on the "Groupie" "classroomtoolbox activity" page logged in as teacher1
    When I set the field "Amount" to "3"
    And I press "Generate groups"
    Then the generated groups should have different background colours

  Scenario: The group settings are remembered after a reload
    Given I am on the "Groupie" "classroomtoolbox activity" page logged in as teacher1
    When I click on "People per group" "radio"
    And I set the field "Amount" to "2"
    And I reload the page
    And I wait until the page is ready
    Then the field "Amount" matches value "2"
    And the field "People per group" matches value "1"

  @javascript
  Scenario: The names panel can be hidden once groups exist
    Given I am on the "Groupie" "classroomtoolbox activity" page logged in as teacher1
    Then "Hide names" "button" should not be visible
    When I press "Generate groups"
    And I press "Hide names"
    Then "[data-region='groupgen-side']" "css_element" should not be visible
    And I should see "Group 1" in the "[data-region='groupgen-result']" "css_element"
    When I press "Show names"
    Then "[data-region='groupgen-side']" "css_element" should be visible

  Scenario: The name format can be chosen on the tab and is remembered
    Given I am on the "Groupie" "classroomtoolbox activity" page logged in as teacher1
    Then the field "Show names as" matches value "First and last name"
    When I set the field "Show names as" to "First name only"
    Then the field "People to split into groups" matches multiline:
      """
      Alice
      Bob
      Carla
      Dmitri
      Visitor
      """
    When I press "Generate groups"
    Then I should see "Dmitri" in the "[data-region='groupgen-result']" "css_element"
    And I should not see "Ivanov" in the "[data-region='groupgen-result']" "css_element"
    When I set the field "Show names as" to "Last name only"
    And I reload the page
    Then the field "Show names as" matches value "Last name only"
    And the field "People to split into groups" matches multiline:
      """
      Anderson
      Brown
      Chen
      Ivanov
      Visitor
      """
