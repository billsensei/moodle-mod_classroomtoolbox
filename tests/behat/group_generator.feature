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
    Then the field "Name of group 1" matches value "Group 1"
    And I should see "(3)" in the "[data-region='groupgen-result']" "css_element"
    And the field "Name of group 2" matches value "Group 2"
    And I should see "(2)" in the "[data-region='groupgen-result']" "css_element"
    And "Name of group 3" "field" should not exist
    And I should see "Alice Anderson" in the "[data-region='groupgen-result']" "css_element"
    And I should see "Visitor" in the "[data-region='groupgen-result']" "css_element"

  Scenario: Make groups of a size
    Given I am on the "Groupie" "classroomtoolbox activity" page logged in as teacher1
    When I click on "People per group" "radio"
    And I set the field "Amount" to "2"
    And I press "Generate groups"
    Then the field "Name of group 3" matches value "Group 3"
    And I should see "(1)" in the "[data-region='groupgen-result']" "css_element"
    And "Name of group 4" "field" should not exist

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
  Scenario: A group can be given another name
    Given I am on the "Groupie" "classroomtoolbox activity" page logged in as teacher1
    When I set the field "Amount" to "2"
    And I press "Generate groups"
    And I set the field "Name of group 1" to "Rocket Team"
    Then the field "Name of group 1" matches value "Rocket Team"
    And the field "Name of group 2" matches value "Group 2"
    # The number of people stays beside the name.
    And I should see "(3)" in the "[data-region='groupgen-result']" "css_element"

  @javascript
  Scenario: A long group name wraps instead of being cut off
    Given I am on the "Groupie" "classroomtoolbox activity" page logged in as teacher1
    When I set the field "Amount" to "2"
    And I press "Generate groups"
    And I set the field "Name of group 1" to "The Fast Foxes of Room 12 and friends"
    Then the field "Name of group 1" matches value "The Fast Foxes of Room 12 and friends"
    And the text in "[data-region='groupgen-result'] textarea" should not be cut off

  @javascript
  Scenario: A group name that is emptied goes back to the default
    Given I am on the "Groupie" "classroomtoolbox activity" page logged in as teacher1
    When I set the field "Amount" to "2"
    And I press "Generate groups"
    And I set the field "Name of group 2" to "Fast Foxes"
    And I set the field "Name of group 2" to ""
    Then the field "Name of group 2" matches value "Group 2"

  @javascript
  Scenario: A new draw starts again with the default names
    Given I am on the "Groupie" "classroomtoolbox activity" page logged in as teacher1
    When I set the field "Amount" to "2"
    And I press "Generate groups"
    And I set the field "Name of group 1" to "Rocket Team"
    And I press "Generate groups"
    Then the field "Name of group 1" matches value "Group 1"

  @javascript
  Scenario: The names panel can be hidden once groups exist
    Given I am on the "Groupie" "classroomtoolbox activity" page logged in as teacher1
    Then "Hide names" "button" should not be visible
    When I press "Generate groups"
    And I press "Hide names"
    Then "[data-region='groupgen-side']" "css_element" should not be visible
    And the field "Name of group 1" matches value "Group 1"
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
