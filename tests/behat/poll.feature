@mod @mod_classroomtoolbox @javascript
Feature: Anonymous poll
  In order to ask the class a question without anyone's name on the answer
  As a teacher
  I need students to vote from a link and the results to show when I close the poll

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Tina      | Teacher  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity         | name    | course | idnumber | tools |
      | classroomtoolbox | Toolbox | C1     | tb1      | poll  |

  Scenario: Start a poll, vote once without logging in, close it and see the results three ways
    Given I am on the "Toolbox" "classroomtoolbox activity" page logged in as teacher1
    When I set the field "Question" to "Tea or coffee?"
    And I set the field "Choice A" to "Tea"
    And I set the field "Choice B" to "Coffee"
    And I press "Start poll"
    Then I should see "Scan to vote"
    And I should see "Waiting for votes"
    And "[data-region='poll-qr'][src^='data:image/svg+xml']" "css_element" should exist
    And I log out
    And I open the poll voting page of "Toolbox"
    And I should see "Tea or coffee?"
    And I should see "Your answer is anonymous"
    # No script, so nothing on this page can call the site back with the phone's login.
    And "//script" "xpath_element" should not exist
    And I press "B. Coffee"
    And I should see "Your answer has been counted"
    # The same phone is not offered a second vote.
    And I open the poll voting page of "Toolbox"
    And I should see "Your answer has been counted"
    And "B. Coffee" "button" should not exist
    And I am on the "Toolbox" "classroomtoolbox activity" page logged in as teacher1
    And I should see "Votes received: 1"
    # The split is not on the page while votes are still coming in.
    And I should not see "100%"
    And I press "Close poll and show results"
    And I should see "B. Coffee: 100% (votes: 1)"
    And I should see "A. Tea: 0% (votes: 0)"
    And I press "Numbers"
    And ".mod_classroomtoolbox-poll-numbers" "css_element" should exist
    And I press "Pie chart"
    And "//*[local-name()='svg'][@class='mod_classroomtoolbox-poll-pie']/*[local-name()='circle']" "xpath_element" should exist
    And I press "Bar chart"
    And ".mod_classroomtoolbox-poll-bar" "css_element" should exist

  Scenario: The count updates by itself and a new question replaces the old one
    Given the poll of "Toolbox" asks "Cats or dogs?" with choices "Cats, Dogs, Both"
    And I am on the "Toolbox" "classroomtoolbox activity" page logged in as teacher1
    And I should see "Waiting for votes"
    When I remember the QR code on the screen
    And the poll of "Toolbox" receives a vote for choice "1"
    And the poll of "Toolbox" receives a vote for choice "3"
    And I wait "5" seconds
    Then I should see "Votes received: 2"
    And the QR code on the screen should not have changed
    And I press "Close poll and show results"
    And I press "Pie chart"
    And "(//*[local-name()='path'])[ancestor::*[contains(@class, 'mod_classroomtoolbox-poll-pie')]]" "xpath_element" should exist
    And I press "New question"
    And I click on "New question" "button" in the "Remove this poll" "dialogue"
    And I should see "Choice C (optional)"
    And I should not see "Cats or dogs?"

  Scenario: A closed poll takes no votes
    Given the poll of "Toolbox" asks "Cats or dogs?" with choices "Cats, Dogs"
    And I am on the "Toolbox" "classroomtoolbox activity" page logged in as teacher1
    When I press "Close poll and show results"
    And I open the poll voting page of "Toolbox"
    Then I should see "This poll is closed"
    And "A. Cats" "button" should not exist
