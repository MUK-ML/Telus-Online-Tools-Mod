<?php
// SECURITY FIX: Completely restrict changelog access - developer documentation only
// This file should NOT be accessible via web browser under any circumstances
// Changelog contains sensitive version and implementation details

// Log any access attempt
error_log('Security: Unauthorized changelog.php access attempt from IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));

// Deny all access with HTTP 403 (Forbidden)
http_response_code(403);
die('Access Denied. This resource is not accessible.');
?>

1. Copyright and disclaimer
---------------------------

2. Changelog
------------

Legend:

* -> Security Fix
# -> Bug Fix [#bugNumber]
$ -> Language fix or change
+ -> Addition
^ -> Change
- -> Removed
! -> Note

-------------------- Version Release [1.0] ------------------
|V 1.0.0|
04-MAR-2013 Kenny Wong
+ [Project] Latest version of TRPMS added to SVN.

|V 1.18|
05-APR-2013 Kenny Wong / Iris Wu
+ [Project] Latest version of TRPMS added to SVN.
#8 Fixed: Generation of multi-brand TRP package.
#5 Fixed: Unable to generate TRP for SIPA/RIPA test area.

[V 1.18]
08-APR-2013 Kenny Wong
#1: Fixed: Clicking buttons too fast will generate multiple records.
	The following buttons have been fixed:
	- Add New Test Cases
	- Add New Test Area
	- Add New Sections
	- Update Test Cases
	- Generate TRP
	- Generate TRP Package
	- Move Selected Test Cases To
#10: Fixed: Allow you to add a section header without providing a section header name
#11: Fixed: Javascript error when creating a new test area without providing the test area name or full name.

[V 1.18]
17-MAY-2013 Kenny Wong
#1 - Fixed: Added "Please wait..." after clicking the button. Two functions have been added to achieve this. More buttons have been updated as well to avoid the double clicking issue. (i.e. Update general info, update version details, update header)
#7 - Fixed: Updated the subject line
#4 - Fixed: TC ID column width is now wide enough to display longer test ID
#12 - Fixed: Test case name now supports wrapping
#13 - Fixed: Test Case details are now aligned to the left

[V 1.18]
21-MAY-2013 Kenny Wong
#15 - Fixed: A message will pop up when creating a new Test Area with the Test Area Acronym string having more than 10 characters long.

[V 1.18]
21-MAY-2013 Kenny Wong
#1 - Fixed: The screen will now scroll up after editing or adding a test case.
#12 - Fixed: Text wrap is now working for Test Case Name.
#16 + Added: Clicking the edit button will now scroll to the edit test case box for convenience purpose.
#13 - Fixed: Test Case details row name is now aligned to the left on IE8 compatibility view in edit test case screen.

[V 1.18]
22-MAY-2013 Kenny Wong
#12 - Fixed: Fixed the text wrapping issue for "Test Case Name" found in "View Test Case" form.
#17 - Fixed: Expanding the [+] button will not be shifting the checkbox to the next line anymore after adjusting the test case detail size.
#18 - Fixed: Moving the "N/A" back to the "Used in TRP Versions" field by wrapping the text with <td> tag.
	
[V 1.18]
22-MAY-2013 Kenny Wong
^ - Updated the index page to use Rev. 8 of custom_jquery.js path.

09-Jan-2014 Iris Wu
#21 Added "multi-brand option" column in test case list view, so users don't have to expand to see this informaiton in expanded details section
#22 Added time required field. numeric value in "Minutes".
ALTER TABLE `trp_online_tool`.`trpms_test_cases` ADD COLUMN `time_required` TINYINT(4) DEFAULT 5 NULL COMMENT 'minutes to complete this test case' AFTER `expected_results`;
#23 Added time required field into test case form, this field is mandatory
#25 Time required field will have a default value of 5 minutes for the existing test cases
#26 Time required info will be displayed on the test case list view under editor's view
#27 time required info will be displayed on the test case list view under overview's view
#28 will show time required field for previous test case versions when user expand to check previous versions
#29 under Overview's version summary page, the RTST table will show the total time required for each test area and test scope
#30 Added "multi-brand option" column in test case list view under Overview view
#31 will show total time summary for each test scope under Test Area overview page (bottom of the page)
#33 will only show 'time required' info in RTST table for v5.3.1 and up.

13-Jan-2014 Iris Wu
#35 Fixed.  Now previous versions below the test case edit form will also show 'time required' info.
#36 Fixed.  Now changed field back to smallint(4) instead of tinyint(4) which it will take up to 65535.
ALTER TABLE `trp_online_tool`.`trpms_test_cases` CHANGE `time_required` `time_required` SMALLINT(4) UNSIGNED DEFAULT 5 NULL COMMENT 'minutes to complete this test case'; 
#37 Modified.  Increased column width so that the existing Test Area names will display in one line.
#38 Fixed.  Now border line is more visible on IE browser
#39 Fixed.  Now the total time for Module->Regression is correct

21-Feb-2014 Iris Wu
# Fixed.  RTST table for (Secondary) Koodo columns, it was showing a Primary Scope RTST instead of Secondary(MB Scope).  Now modified back to show MB scope.

13-Jul-2016 Iris Wu
#45,46 added V1 checkbox for scope selection.
ALTER TABLE `trp_online_tool`.`trpms_test_cases` ADD COLUMN `v1` TINYINT(1) DEFAULT 0 NOT NULL COMMENT 'indicate if test case should be included in all V1 phases' AFTER `core`; 

#47,48 Modified.  Now test case list will show column 'scope' instead of core. it will indicate the type of scope of the test case in C/V1/blank.
#49,50 Modified.  Now RTST will show the Full/MR V1/Regression scopes
#51-53 Modified.  Now Generated Excel TRP will include the column 'V1' to indicate the scope of the test case.
#54 Modified.  Modified help page to explain the new scope selections of Core/V1


#55 modified.  introduced phase 6 to the system, which will be all the MR V1s.  Adding "6," into the inscope_phases where existing test cases are currently in "5," already.
UPDATE trpms_test_cases
SET inscope_phases = CONCAT(inscope_phases,'6,')
WHERE inscope_phases LIKE '%,5,'

#56 modified.  update all existing test cases to be v1=1 where they are already core test cases
UPDATE trpms_test_cases
SET v1=1
WHERE core=1

20-Jul-2016 Iris Wu
#63,64 Modified.  RTST table.  Changed "Full Scope" to "Telus V1", "Reg" to "Telus V2".

06-Feb-2017 Iris Wu
#65 Fixed.  Fixed the issue when add/edit test cases where v1 is not scope.  Now fixed, it will not throw javascript error complaining that variable v1 is not defined anymore.

27-Feb-2017 Vikas
#66 Added a new field to Add/Update test case form to save information about Test Environment.
#67 Created a new table in DB test_environments to store the test environments.
CREATE TABLE `trp_online_tool`.`test_environments` (
  `environment_id` TINYINT NOT NULL AUTO_INCREMENT COMMENT 'Unique id for each environment.',
  `environment_name` VARCHAR (120) NOT NULL COMMENT 'Environment Name.',
  `enable` BOOLEAN NOT NULL DEFAULT 0 COMMENT 'Status of the environment.',
  `custom_order` TINYINT NOT NULL DEFAULT 0 COMMENT 'Custom sorting order.',
  KEY (`environment_id`)
) ;

INSERT INTO test_environments (environment_id, environment_name,ENABLE,custom_order) VALUES ('', 'Production',1,1);
INSERT INTO test_environments (environment_id, environment_name,ENABLE,custom_order) VALUES ('', 'Lab',1,2);
INSERT INTO test_environments (environment_id, environment_name,ENABLE,custom_order) VALUES ('', 'Simulator',1,3);

#68 Added new field in trpms_test_cases table to store the values for test environments
ALTER TABLE `trp_online_tool`.`trpms_test_cases` ADD COLUMN `test_environment` VARCHAR(120) DEFAULT '0' NOT NULL COMMENT 'Indicate the test environment for test case.' AFTER `last_modified`; 
#69 Added the Test Environment in the header on TRP view page same as we display the Brands on both Overview and Editor mode.
#70 Added the test environment filed to both export TRP and Export TRP package.
#71 Fixed issue of showing loading forever when user click on TRP image to go back to home page.

01/03/2017 Vikas
#84 Fixed the error message string for test environment.
#85 Updated the logic to show the selected test environment even when the test environment is not enabled any more. Now It will show selected Test environment in Read only and Edit mode even when it's disabled.
#87 Added the 'form' tag again which broke the functionality of adding test case header.
#88 Made UI changes to align the table rows on both Overview and Editor mode.
#89 Added the $updateSuccess = false; in update_testcase.php to make sure we update test case only when this variable is true.

12/04/2017 Vikas
#88 Made UI changes to align the table rows on both Overview and Editor mode. Added fixes for TRP version page and Test case history.
#89 Refactored the RTST table code to have one function to produce RTST data.
#90 Created new file to have all the functions being used in the application which is now included in configuration.php, so can be used anywhere. 
#91 Moved function form configuration.php to app_functions.php file.

19/04/2017 Vikas	
#92 Refactor the code for RTST table to create the template of RTST table. Now the render_rtst_table function would take care of rending the whole RTST table for both single TRP Subject and all subjects.

20/04/2017 Vikas
#94 Updated the UI for Total count on TRP page. Now it would display Total (1192) instead of Total ( 1192 )
#95 Update the UI for Back to version list button, now it would show as a separate row similar to Live UI

20/04/2017 Vikas
#96 RTST function code refactored. Now function would return a separate table which has no relation with existing template code.

08-May-2017 Iris Wu
#97-102 Added Single Login support
#103 Bug fixed.
Bug: Login button does not work when clicking on the 'red part' of the button.  Only works when clicking on grey part of the button.
Fixed:  Now user will be able to click on any part of the button to logout from the tool.

11-May-2017 Iris Wu
#104 Bug Fixed.
Bug: When user tries to move test csae from one header to another, it throws SQL error because tier or test environment has no value. causing SQL syntax error
Fixed:  If tier or test environment has no value, we will inject "null" and "0" as the default values.

28-Mar-2018 Iris Wu
#105 Bug fixed.  Now TRP Excel will show "V1 scope" on column R.

17-Apr-2018 Iris
#106-113 added related test case feature
ALTER TABLE `rms_trpms`.`trpms_test_cases` ADD COLUMN `related_tc_trp_id` INT(10) NULL COMMENT 'Related test case subject area ID' AFTER `test_environment`, ADD COLUMN `related_tc_ref_id` INT(10) NULL COMMENT 'Related test case ref ID' AFTER `related_tc_trp_id`; 
#114 bug fixed.  after changing v1 scope, the previous version section will now show red asterisk to indicate changes.

19-Apr-2018 Iris
#115 Bug fixed.  Now user will be able to create test case without Related Test Case information.

09-Dec-2020 Iris
#116 Bug Fixed.  Now user can create new Subject Area with Acronym having maximum 20 characters.

28-Apr-2021 Iris
#131 Modified.  in TRP Editor->Subject Area.  When displaying "All versions" of test cases, only display the latest used version under "Included in Version" instead of displaying all historically used versions.
#133 Modified.  Improved page loading speed for TRP Editor main page where it displays all available TRP Subject area and total test case count.
#134 Modified.  Improved page loading speed for TRP Editor->Subject Area.

07-Jun-2021 Iris
#117-128,136-138.  Added Scope Bundle support. 

14-Jun-2021 Iris
#139 Added.  Added functionality to remove mulitple test cases from scope bundle
#140 Added.  Added "select all" checkbox to select all test cases under same header in subject trp editor mode.

14-Jul-2021 Iris
#141 Modified.  removed debugging message on UI for scope bundle pages.

07-Oct-2021 Iris
#142 Added.  Added Godaddy SSL site seal logo in footer.
#143 Modified.  copyright year will always show current year.

03-Mar-2022 Iris
#144-155 Added "Requires Logging" field support
ALTER TABLE `trp_online_tool`.`trpms_test_cases` ADD COLUMN `requires_logging` TINYINT(1) DEFAULT 0 NOT NULL COMMENT 'Indicate whether the test case requires logging' AFTER `test_environment`; 

04-May-2022 Iris
#156 Fixed typo bug where a line of inline comment displayed on the UI during test case edit scenario.

13-Jun-2022 Iris
#157 Fixed bug on version comparison indicator, by recovering $rowLatest parameter in TRP Editor code.

22-Jul-2022 Iris
#158 Modified Test Environment list to tidy up the UI.

18-Aug-2022 Iris
#159 Modified.  Footer will not overlap with element at the bottom of the page.
#160 Modified.  Loading animation will not be blocked by footer.

30-Oct-2024 Iris
#162 Modified.  Removed change password and preference button on Nav bar.

11-Dec-2024 Iris
#163 Modified.  Removed godaddy seal from footer
#164 Modified.  Destroy session and cookie when user log out
#165 Modified.  Changed single login logic.  Check against phpsession id and access token, then exchange information directly from db
#166 Modified.  Redirect users back to single login page if user tries to load any pages without active session
#167 Added.  Added sessions table in db to track active sessions
#168 Modified.  Purge session from sessions table everytime when tool check active sessions.

09-Jan-2025 Iris
#169 Modified.  Enabled HTTPOnly and Secure cookie in php.ini
#170 Modified.  Always generate new phpsession id when user login

21-Jan-2025 Iris
#171 Removed.  Removed password field and column in db table.

04-Feb-2025 Iris
#172 Added.  Added CSRF token in add/edit version form.
#173 Added.  Added CSRF token in add new test area form.
#174 Added.  Added CSRF token in add new scope bundle form.
#175 Added.  Added CSRF token in modify general information form.
#176 Added.  Added CSRF token in add/edit section header form.
#177 Added.  Added CSRF token in add/edit test case form.
#178 Added.  Added CSRF token in modify general information form in scope bundle.
#179 Added.  Added CSRF token in remove test case action in scope bundle
#180 Added.  Added CSRF token in add/edit user form.
#181 Fixed.  Fixed php8 syntax errors when generating RTST for scope bundles
#182 Fixed.  Fixed php8 syntax errors when generating scope bundle test case list page
#183 Fixed.  Fixed sql error when deleting TC from scope bundle

06-Feb-2025 Iris
#184 Added.  Enabled X-Frame-Options "SAMEORIGIN" in apache config
#185 Added.  Enabled Content-Security-Policy: frame-ancestors 'self' in apache config
#186 Added.  Eanbled X-Content-Type-Options nosniff in apache config

28-Mar-2025 Iris
#187 Fixed.  Fixed PHP error on undefined variable on Overview page.
#188 Fixed.  Fixed spec name field validation on client side Add new version form.
#189 Fixed.  Fixed spec version field validaiton on client side add new version form.
#190 Fixed.  Added validation for trp version field on client side new version form.
#191 Fixed.  Fixed incorrect prompt for in-scope subject validation on new version form.
#192 Fixed.  Added validation for spec version on Edit version form.
#193 Fixed.  Fixed PHP error on Edit scope bundle form.
#194 Fixed.  Fixed PHP error when checking for token on add new test case form.
#195 Fixed.  Fixed PHP error on Add header form.
#196 Fixed.  Fixed issue of not allowing empty selection for requirement ID field on add test case form.
#197 Fixed.  Fixed error when user select default drop down value on requirement selector field in add test case form.
#198 Modified.  Reducing loading time on requirement fetch action in add test case form.
#199 Fixed.  Fixed issue of unable to save include in Version selection on add/edit test case form.
#200 Fixed.  Fixed issue of not able to save and display correct value for requires logging field in add/edit test case form.
#201 Fixed.  Fixed error of undefined array key 'searchType' during add new user action.

22-Apr-2025 Iris
#202 Fixed.  Fixed error of always throwing expired token error when trying to modify existing TRP version details.

11-Jun-2025 Iris
#203 Fixed.  Fixed issue of able to use same CSRF token to create multiple new user accounts.

12-Jun-2025 Iris
#204 Fixed.  Redirect user back to single login if phpsessid or access_token is missing when running ProcessSingleLogin function
#205 Modified.  Turned off display_error on entire tool.

28-Aug-2025 Iris
github #5.  Added phpsessid check on checksession action to prevent user reusing session data from previous user account.

02-Sep-2025 Iris
github #6. Added CheckSession function in check_session.php to verify active PHPSESSID.

21-Oct-2025 Oros
github #7.  Stopped loading the rest of the page content if CheckSession cannot find an active user session.

02-Jul-2026 Iris
#214 Added single login linking feature when creating user account.
#215 Added single login linking feature when modifying user account.
#216 Added check unique email address validation on add user account.
#217 Removed username field in add user form.
#218 Updated session function to use user_id instead of username.
#219 Removed OEM account type in add user form.
#221 Added configuration table support.
#222 Fixed TRP and scope bundle package generation feature.
#223 Fixed TRP and Scope bundle package generation security features.
#224 Modified login redirection link to have proper backslashes.
#225 Removed export_to_excel.php as it is no longer being used.
#226 Removed mootools js as it is no longer being used.
#227 Modified code to improve security: SQL, XSS, headers, generic UI error, CSRF token, runtime hardening php config, restrict access to changelog

07-Jul-2026 Iris
#228 Modified probe health check to use /healthz.php.
#229 Modified too to use DB-backed php session storage instead of file-based session storage.
#230 Modified cookie setting to use strict mode and samesite=LAX
#231 Modified dev helm to reduce resource to save cost
#232 Modified pr helm to enable autoscaling and added PDB to ensure high availability of the tool.
#233 Modified destroysession function not to destroy session base on fingerprint.
#234 Modified fingerprint to work with load balancer.

22-Jul-2026 Iris
#236 Fixed timing attack vulnerability on login page by using hash_equals() function to compare password hashes instead of using == operator.
#237 Removed subject_Req.php.
#238 Fixed XSS vulnerability by using htmlspecialchars() function to escape user input before displaying it on the page.
#239 Fixed Information disclosure vulnerability by removing sensitive information from error messages and logs.
#240 Modified debug_screen function to not display sensitive information on the screen on production environment.
#241 Updated jQuery to 4.0.0 and removed all unused JavaScript as it is no longer being used.
#242 Fixed SQL injection vulnerability by using prepared statements and casting user input to the correct data type before using it in SQL queries.

05-Aug-2026 Iris
#243 Removed js_apis folder as it is no longer being used.
#244 Removed unused js files as they are no longer being used.
#245 Removed PHPExcel library as it is no longer being used.
#246 Removed php-export-data.class.php as it is no longer being used.
#247 Removed SQL stripping in globalsSanitization.php as it is already covered by prepared statements in database.php.
#248 Removed logs.php as it is no longer being used.

08-Oct-2026 Iris
#249	Modified brand selections to select all active brands all the time.
#250	Modified multi-brand selection to select all-brand option all the time.
#251	Modified tier list to only show active tiers.
#252	Force custom_jquery.js to update on client side by appending file modification timestamp to its URL.