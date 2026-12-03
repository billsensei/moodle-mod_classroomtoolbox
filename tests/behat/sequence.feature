@mod @mod_classroomtoolbox @javascript
Feature: Sequence timer
  In order to run a lesson activity that has several timed parts
  As a teacher
  I need a timer made of segments with a label, a colour and a sound for each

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
      | activity         | name     | course | idnumber | tools    |
      | classroomtoolbox | Sequence | C1     | tb1      | sequence |

  Scenario: It opens on a three-person talk
    Given I am on the "Sequence" "classroomtoolbox activity" page logged in as teacher1
    Then I should see "Person 1 is speaking" in the "[data-region='seq-label']" "css_element"
    And I should see "Segment 1 of 4" in the "[data-region='seq-position']" "css_element"
    And I should see "2:00" in the "[data-region='seq-countdown']" "css_element"
    And I should see "All segments: 6:30" in the "[data-region='seq-cyclelength']" "css_element"
    And I should see "Change groups!" in the "[data-region='seq-order']" "css_element"

  Scenario: Start, pause, resume, skip, go back and reset
    Given I am on the "Sequence" "classroomtoolbox activity" page logged in as teacher1
    When I press "Start"
    And I wait "2" seconds
    Then "Pause" "button" should exist
    And I should not see "2:00" in the "[data-region='seq-countdown']" "css_element"
    When I press "Pause"
    Then I should see "Paused" in the "[data-region='seq-status']" "css_element"
    And "Resume" "button" should exist
    When I press "Resume"
    And I press "Skip"
    Then I should see "Person 2 is speaking" in the "[data-region='seq-label']" "css_element"
    And I should see "Segment 2 of 4" in the "[data-region='seq-position']" "css_element"
    When I press "Back"
    Then I should see "Person 1 is speaking" in the "[data-region='seq-label']" "css_element"
    When I press "Reset"
    Then I should see "2:00" in the "[data-region='seq-countdown']" "css_element"
    And "Start" "button" should exist

  Scenario: Thirty seconds can be added
    Given I am on the "Sequence" "classroomtoolbox activity" page logged in as teacher1
    When I press "+30 s"
    Then I should see "2:30" in the "[data-region='seq-countdown']" "css_element"

  Scenario: Clicking the progress bar jumps to that point
    Given I am on the "Sequence" "classroomtoolbox activity" page logged in as teacher1
    When I click on "[data-region='seq-bar']" "css_element"
    Then I should see "Person 2 is speaking" in the "[data-region='seq-label']" "css_element"
    And I should see "0:45" in the "[data-region='seq-countdown']" "css_element"

  Scenario: The next segment starts by itself with its sound
    Given I am on the "Sequence" "classroomtoolbox activity" page logged in as teacher1
    And I install an audio spy
    When I press "Think-pair-share"
    And I set the field "Min (segment 1)" to "0"
    And I set the field "Sec (segment 1)" to "2"
    And I press "Start"
    And I wait "3" seconds
    Then I should see "Talk with your partner" in the "[data-region='seq-label']" "css_element"
    And I should see "Segment 2 of 3" in the "[data-region='seq-position']" "css_element"
    And at least "6" sounds should have been played

  Scenario: Without repeat it finishes, and can be started again
    Given I am on the "Sequence" "classroomtoolbox activity" page logged in as teacher1
    And I install an audio spy
    When I press "Simple countdown"
    And I set the field "Min (segment 1)" to "0"
    And I set the field "Sec (segment 1)" to "5"
    And I press "Start"
    And I wait "6" seconds
    Then I should see "Finished" in the "[data-region='seq-status']" "css_element"
    And at least "6" sounds should have been played
    When I press "Start"
    Then "Pause" "button" should exist
    And I should not see "Finished" in the "[data-region='seq-status']" "css_element"

  Scenario: With repeat it goes round again
    Given I am on the "Sequence" "classroomtoolbox activity" page logged in as teacher1
    When I press "Simple countdown"
    And I set the field "Min (segment 1)" to "0"
    And I set the field "Sec (segment 1)" to "2"
    And I set the field "Repeat when the last segment ends" to "1"
    And I press "Start"
    And I wait "3" seconds
    Then I should not see "Finished" in the "[data-region='seq-status']" "css_element"
    And "Pause" "button" should exist

  Scenario: A warning ticks in the last seconds
    Given I am on the "Sequence" "classroomtoolbox activity" page logged in as teacher1
    And I install an audio spy
    When I press "Simple countdown"
    And I set the field "Min (segment 1)" to "0"
    And I set the field "Sec (segment 1)" to "4"
    And I set the field "Sound at the end (segment 1)" to "No sound"
    And I set the field "Tick in the last seconds" to "The last 3 seconds"
    And I press "Start"
    And I wait "5" seconds
    Then at least "3" sounds should have been played

  Scenario: Nothing plays when sound is switched off
    Given I am on the "Sequence" "classroomtoolbox activity" page logged in as teacher1
    And I install an audio spy
    When I press "Simple countdown"
    And I set the field "Min (segment 1)" to "0"
    And I set the field "Sec (segment 1)" to "2"
    And I click on "[data-action='seq-sound']" "css_element"
    And I press "Start"
    And I wait "3" seconds
    Then I should see "Finished" in the "[data-region='seq-status']" "css_element"
    And no sounds should have been played

  Scenario: Segments can be added, moved and removed, and are remembered
    Given I am on the "Sequence" "classroomtoolbox activity" page logged in as teacher1
    When I press "Add segment"
    And I set the field "Label (segment 5)" to "Plenary"
    And I set the field "Colour (segment 5)" to "Navy (white text)"
    Then I should see "Plenary" in the "[data-region='seq-order']" "css_element"
    And I should see "All segments: 7:00" in the "[data-region='seq-cyclelength']" "css_element"
    When I press "Move segment 1 down"
    Then I should see "Person 2 is speaking" in the "[data-region='seq-label']" "css_element"
    When I press "Remove segment 4"
    Then I should see "All segments: 6:30" in the "[data-region='seq-cyclelength']" "css_element"
    When I reload the page
    Then the field "Label (segment 4)" matches value "Plenary"
    And I should see "Person 2 is speaking" in the "[data-region='seq-label']" "css_element"
    And I should see "Segment 1 of 4" in the "[data-region='seq-position']" "css_element"

  Scenario: The segments cannot be changed while the timer runs
    Given I am on the "Sequence" "classroomtoolbox activity" page logged in as teacher1
    When I press "Start"
    Then the "disabled" attribute of "[data-region='seq-fields']" "css_element" should be set
    And I should see "Reset the timer to change the segments."
    When I press "Reset"
    Then the "disabled" attribute of "[data-region='seq-fields']" "css_element" should not be set

  Scenario: The controls can be hidden and shown
    Given I am on the "Sequence" "classroomtoolbox activity" page logged in as teacher1
    When I press "Hide controls"
    Then "[data-region='seq-controls']" "css_element" should not be visible
    And "Show controls" "button" should be visible
    When I press "Show controls"
    Then "[data-region='seq-controls']" "css_element" should be visible

  Scenario: Keys start, pause and reset the timer
    Given I am on the "Sequence" "classroomtoolbox activity" page logged in as teacher1
    When I send the key "Space" to the page
    Then "Pause" "button" should exist
    When I send the key "ArrowRight" to the page
    Then I should see "Person 2 is speaking" in the "[data-region='seq-label']" "css_element"
    When I send the key "r" to the page
    Then I should see "Person 1 is speaking" in the "[data-region='seq-label']" "css_element"
    And "Start" "button" should exist
