26-Mar-2013 Iris
#5 Fixed.  Now old version test cases that falls into different header vs the new version will not appear again.

10-Apr-2013 Iris
+Added SCORE data capturing
+Added Audio Performance Ranking table

11-Apr-2013 Iris
+Changed Audio Performance Ranking tables with project detail info when clicked on a project name.
#6 Fixed. Changed from float to decimal 12,2 on database table.  Will prompt user if they entered a value larger than [10].[2] digits.
ALTER TABLE `trp_online_tool`.`score_project_items` CHANGE `captured_data` `captured_data` DECIMAL(12,2) NOT NULL COMMENT 'numeric data with 10 digits + 2 decimal place';
#7 Fixed.  Changed to "Please enter numeric values only".
#8 Fixed. Background loads successfully now on all 3 browsers.  Unable to reproduce the slowness on IE.
#10 Fixed.  Now backgroud load successfully on Chrome.
#11 Fixed.  Now surrounding area will not trigger SCORE window.
#12 Fixed.  Now user will only be able to enter a maximum of 13 characters in the textbox.

11-Apr-2013 Iris
^ Changed Audio Performance Ranking table to reference to testcase_item_id instead of subject_ref_id for calculations.  This is to prevent the problem when SME modify to use other test case to capture the data field.
#8 Fixed.  Now user will not be able to close the SCORE window by clicking outside of the window, therefore, will not be able to do fast clicking on the button multiple times.  
#8 Fixed. The black transparent background will now cover the bottom part of the screen when user scroll down.
#14 Fixed. Now user will not accidentally clicked on the outside of the SCORE window to close it without saving.  

12-Apr-2013 Iris
+ Modified ranking tables (Audio and Registration performance)
+ Added new capturing rows for Registration performance.  Please use sql dump to import to database.

15-Apr-2013 Iris
#9 Changed.  Now the 'SCORE data' button has renamed to "Results Values".
#18 Fixed.  Now when view-only users go into the test case description, there will be a "Results Values" button showing on the test case ID row.  When user click on it, it will show read-only data.
#19 Added.  New "Export Data to CSV" button shown in SCORE project page under Ranking section.  This button will export all captured data in CSV format for the selected ranking type.

16-Apr-2013 Iris
#2 Fixed.  Now reporting tool will generate the csv faster.  (Not using any library anymore.  just pure php)
#3 Fixed.  Now out of scope test areas will also show up if it was previously tested.  Test case count for these test areas will be 'N/A', and no lab assignment available.  Will only be able to view past results
#20 Fixed.  Now if no ranking selected, then will prompt user to select a ranking.
#21 Fixed.  Now project list view will show the TRP version used for the current test phase.
#22 Fixed.  Removed single quote from the filename.

16-Apr-2013 Iris
#3 Fixed.  Now test labs will show up after changing test scope in project details.

16-Apr-2013 Iris
#1 Fixed.  Now for phases with 0 test case, but with some fails/undetermined/empty results, it will show up on the test case count in Test Area list, tester will be able to test those test cases again.

16-Apr-2013 Iris
#1 Fixed.  Now non-core test case failed in v1, fixed in v2, will not show up on v3.

17-Apr-2013 Kenny Wong (SVN 14)
#24 Fixed.  Fixed the issue of displaying more than 5 columns of test results for projects with more than 5 test phases.

17-Apr-2013 Kenny Wong (SVN 15)
#25 Fixed.  Fixed the column alignment breaking issue after inputting a long string in the comment field.
#26 Fixed.  Corrected the font size and color for the "Not in scope" text. This is for the columns that are hidden at the beginning when more than 5 test phases are available.

18-Apr-2013 Kenny Wong (SVN 16)
#24 Modified code to reduce the code change for the same fix.
#25 Fixed. Added code to handle the case not covered in previous fix when shorter strings were cut in two with the use of break-all parameter.

19-Apr-2013 Kenny Wong (SVN 17)
#25 Added function to calculate the comment field width. This will fix the alignment issue either for any length of strings.

19-Apr-2013 Iris
#27 Fixed.  Now failed/undetermined/informative/empty test results needs to be re-tested on next test phase.

22-Apr-2013 Iris
#28 Fixed. Now Test Areas will be listed in alphabetical order
#29 Fixed. Now Failed test results in VR will not be re-tested in any future test phases.
#30 Fixed. Now project live link will not show cancelled projects.

22-Apr-2013 Kenny Wong (SVN 20)
#25 Modified code to reduce the code change for the same fix.

13-June-2013 Iris
+Added get_projects_array_asbuilt.php for getting project info in asbuilt admin page
#gave access to external lab for SCORE tab

14-June-2013 Iris
#changed get_projects_array_asbuilt.php to display project name instead of model name
#32 Fixed.  Now exported data will not have error complaining about cannot see header info.
#33	Added Antenna Ranking table.
#34 Added get_scoreRank_array.php to pass json rank information to other tools.

21-June-2013 Iris
#changed get_scoreRank_array.php to pass detailed score info for each ranking

26-June-2013 Iris
#35 external lab DL will only see projects if 1) they are assigned as the project's DL, 2) one or more 
#36 when external lab DL create new project, this DL must be the device lead of this new project
#37 when assigning test labs for each test area, external DL can only assign to TELUS or the DL's lab
#38 external lab DL will see all test areas, external lab testers shall only see test areas assigned to this lab
#39 able to assign DL under specific external lab in admin panel
ALTER TABLE `trp_online_tool`.`users` ADD COLUMN `external_lab` INT(2) NULL COMMENT 'does this user belongs to external lab?' AFTER `user_type`; 

#40 external lab accounts shall not see other lab's DL names on the project filtering list (filter by DL)
#41 in greeting on top right corner of the page, if DL is under external lab, then display external lab name as well
#42 external lab should not be able to change the assigned device lead on an existing project
#43 external lab DL will not be able to modify projects that are not assigned to this DL
#44 external lab DL shall not be able to modify lab assignment if the project is not assigned to this DL

02-July-2013 Iris
#47 now external lab testers and external lab Device Leads will not see the 'export data' button.

27-Sept-2013 Iris
#50 Fixed.  Now projects with no SCORE values will not return error.
#51 Added feature. Now admin or DL can go into "Validation Progress" and use the 'Edit Scope Override' button to apply scope override to each test area.  Can only override to V1 or V2 scope depending on current test phase.
ALTER TABLE `trp_online_tool`.`lab_assignment` ADD COLUMN `scope_override` VARCHAR(200) NULL COMMENT 'test area override to other test scope' AFTER `last_modified`; 

24-Oct-2013 Iris
#54 Fixed.  Now when enabling a test phase's test scope, if previous test result was 'incomplete', then it will enable the test case for current phase.

12-Dec-2013 Iris
#57 Removed "Test Case Count" feature from the top menu.

21-Feb-2014 Iris
#58 fixed.  manually adding new brand to be inscope for all existing test cases will cause Import TRP feature to loose the new brand on some existing test cases.  Now fixed by always renew the inscope_brands value on existing test cases.

24-Jun-2014 Kenny
#65 Added feature. Added order column to score_testcase_item table. SCORE test cases will now be able to display in customized order.
#Query to add:
ALTER TABLE `trp_online_tool`.`score_testcase_item` ADD COLUMN `order` INT(4) NULL COMMENT 'Order of score items' AFTER `modified_by`;

26-Jun-2014 Kenny
#66 Fixed. Fixed the issue of displaying score test cases even when "enabled=0"
#67 Fixed. Score test cases will now be sorted by the order column as well as the id column. 
#69 Fixed. Test cases with order set to "Null" will be displayed at the end.

26-Jun-2014 Kenny
#68 Fixed. Score test cases are now sorted by the order column as well as the id_column in the "Result Value" screen.

01-Aug-2014 Iris
#74 Modified.  Now the get_scoreRank_array.php will only pull score data for the specified trp_project_id from GET parameter.  if it is not specified.  then it will pull all data from database.

21-Aug-2014 Iris
#75 Added.  Now SCORE page will also show WiFi Ranking table and score details when clicked on project name in ranking table.
#76 Added.  Now can export CSV for Wi-Fi SCORE data.

16-Sep-2014 Iris
#77 Modified.  Removed some unnecessary LEFT JOIN from queries in get_scoreRank_array.php to improve query speed.

11-Nov-2014
#78 Added.  Added single login feature
#79 Modified.  when user login via single login, logging out will bring the user back to single login UI
#80 Added.  if user logged in via single login, when user logout, the system will update single login session last activity to prevent timeout in single login system before redirecting user back.
#81 Modified.  If user logged in via single login, if user timeout from TRP, then system will redirect user back to single login UI
#82 Added.  Added script to link TRP and single login account.

17-Nov-2014 Iris
#79 Fixed.  Now that it doesn't require multiple click to logout from a session, it should fix the problem of not redirecting users back to Single Login page after user timeout or logout
#83 Fixed.  Fixed the wording for incorrect credential prompt for linking Single login account.
#84 Fixed.  Now user will not have to do multiple click to logout from TRP Online Tool.

11-Dec-2014 Iris
#85 Modified.  Now UMTS ranking will show Freespace and BHH ranking separately.  Will not include SAM Head data.
#86 Added.  Now Antenna ranking will also show LTE-Free Space and LTE-BHH ranking
#87 Modfiied.  Now Antenna ranking project details will show data for all UMTS/LTE Freespace/BHH data.

11-Dec-2014 Iris
#88 Fixed.  Fixed bug where Antenna rankings -> projects in last ranking will not show up.

01-Jan-2015 Iris
#89 Modified.  Now UMTS Antenna ranking only use freespace items captured in SCORE data.  This change will be reflected on SCORE emails and Lysithea Antenna UMTS TRP/TIS bargraphs.

15-Jan-2015 iris
updated footer copyright to 2015.

16-Jan-2015 Iris
#90 Added.  Added Wifi Ranking - SAM Right. Renamed existing Ranking to be 'Free Space'.

17-Feb-2015 Iris
#91 Added.  Added UMTS BHHR Ranking.
#92 Added.  Added LTE BHHR Ranking.
#93 Added.  Added UMTS HL/HR Ranking.
#94 Added.  Added LTE HL/HR Ranking.
#95 Added.  Added UMTS HR Ranking.
#96 Added.  Added LTE HR Ranking.
#97 Added.  Added UMTS BHHR Band II/V TRP/TIS SCORE details
#98 Added.  Added LTE BHHR Band 4 TRP/TIS SCORE details
#99 Added.  Added UMTS HL/HR Band II/V TRP/TIS SCORE details
#100 Added.  Added LTE HL/HR Band 4 TRP/TIS SCORE details
#101 Added.  Added UMTS HR Band II/V TRP/TIS SCORE details
#102 Added.  Added LTE HR Band 4 TRP/THIS SCORE details

27-Feb-2015 Iris
#103 Fixed.  Now all antenna ranking projects will try to grab project name from all values until a project name returned successfully.

19-Mar-2015 Iris
#104,105 Added.  Now mouseover tr row will be highlighted in Project List and Test Area list.

23-Mar-2015 Iris
#106 Added.  added anntenna_lte into get_scoreRank_array.php for score project to fetch for antenna LTE data

24-Apr-2015 Iris
#107 Modified.  Now all UMTS Antenna rankings will use the formula
AVG_RANK ( RANK (AVG_SCORE ( UMTS 850 TRP score, UMTS 1900 TRP score) ), RANK( AVG_SCORE( UMTS 850 TIS score, UMTS 1900 TIS score) ) )

03-Jun-2015 Iris
#108 Modified.  Modified Excel report to pull all projects in current and last year.  Display test results in matrix format for each project/testcase

22-Jul-2015 Iris
#109 Fixed.  Now Test Area List will no longer show failed test cases in test case count from previous iterations, if they are no longer inscope on current TRP version.

06-Jan-2016 Iris
#110 Modified.  update get_project_array.php to include wifi freespace and wifi sam right data.

05-May-2016 Iris
#111,112 Modified.  now SCORE data cannot be enter as zero value.

06-May-2016 Iris
#113 Modified.  Now admin can turn on/off result status type in database.
ALTER TABLE `trp_online_tool`.`test_result_type` ADD COLUMN `status` TINYINT(1) DEFAULT 1 NULL AFTER `display_name`; 

18-Jul-2016 Iris
#118 modified.  Added echo ranking data into get_scoreRank_array.php

02-Mar-2017 Vikas
#119 Updated the replace method to remove '-' and replace with '&#150;' so it would replace all instances in the string, now it is taking a regular expression.

23-Mar-2017 Iris
#120 Modified get_trp_array.php, so that RIA and PC-V will always be in-scope for primary scope, as long as it is not a VR test phase.

26-Apr-2018 Iris
#121-123 Added Related Test Case feature
ALTER TABLE `trp_online_tool`.`test_cases` 
  ADD COLUMN `related_tc_trp_id` INT (10) NULL COMMENT 'Related test case subject area ID' AFTER `tdg_requirement`,
  ADD COLUMN `related_tc_ref_id` INT (10) NULL COMMENT 'Related test case ref ID' AFTER `related_tc_trp_id` ;
 #124 bug fixed.  Now test case details "Tester Info" will show all past result even if the test case version does not match the current version.
 
14-Jun-2018 Iris
#125 Bug Fixed.  Now out of scope test cases with undetermined test result from previous iteration will no longer trigger SQL error when tester try to start testing on the TRP area.

14-Nov-2018 Iris
#126 Modified get_trp_array.php to include test case count details
#127 Modified get_trp_array.php to always include RIA and PC-V, even when no test cases are inscope.

01-Feb-2019 Iris
#128 Added.  Added feature to retire a brand selection in project creation page.

18-Feb-2019 Iris
#129 Modified.  Cleaned up TRP scope selection in New project and Edit project form.  Will only show TRPs that are active for the selected version, or latest version if it is a new project creation.

17-Apr-2019 Iris
#130 Updated.  Now SCORE audio uses VoLTE items.

29-Apr-2019 Iris
#131 Added.  Added HDvoice EVS support for SCORE project.

08-Jul-2019 Iris
#132 Added.  Added HDVoice CS support for SCORE project.

08-Jul-2019 Iris
#132 Added.  Added STDVoice CS support for SCORE project.

28-Oct-2019 Iris
#133 Added.  Added BHHR support for SCORE project.

21-Nov-2019 Iris
#134 Modified.  Now Primary Brand's Details, SW, HW will be displayed in Secondary brand as well.
#135 Modified.  When creating new multibrand projects, the project details will only be saved on Primary brand.

19-Oct-2020 Iris
#137 Added.  Added 5G NSA support for SCORE project.

02-Nov-2020 Iris
#138 Fixed.  Fixed issue of lab assignment failed when lab user group id reaches #11.

17-Dec-2020 Iris
#139 fixed.  fixed bug where session user_id shared between TRP Online tool and RMS/TRPMS Tools.   now TRP Online tool use separate session user_id

15-Apr-2021 Iris
#140 Modified.  When creating new multi-brand projects, the selected scope will only be applied onto the primary brand.

21-Jul-2021 Iris
#142-165 Added.  Added Scope Bundle support.

07-Oct-2021 Iris
#166 Added.  Added Godaddy SSL site seal logo in footer.
#167 Modified.  copyright year will always show current year.

18-Oct-2021 Iris
#168 Modified.  Changed 5G NSA reference SCORE items from n66 to n66 ASY items.

18-Aug-2022 Iris
#169 Modified.  Footer will not overlap with elements at the bottom of the page.

06-Mar-2023 Iris
#170 Modified.  Allow longtext in Test Case Update field.

25-Jul-2024 Iris
#171 Modified.  Update SCORE pages to support PHP8.
#172 Modified.  Changed landing page to show 3 years of projects by default.  with option to show more years when selected.
#173 Modified.  Disabled password change feature.
#174 Modified.  Removed report feature.
#175 Modified.  Removed UI effect preferences feature.
#176 Modified.  Removed godaddy seal footer.
#177 Modified.  Improved landing page loading speed.
#178 Modified.  Fixed single login access bugs.

12-Dec-2024 Iris
#181 Modified.   Destroy session and cookie properly when user log out
#182 Modified.  Changed single login logic to check against phpsession id and access token, then exchange other information directly from db
#183 Modified.  Redirect user back to single login if user tries to load any pages without active session
#184 Added.  Added sessions table in db to track active sessions
#185 Added.  Purge all expired sessions on sessions table everytime when tool check for active sessions.

09-Jan-2025 Iris
#187 Fixed.  Fixed javascript issue where user is unable to load test result form in scope bundle when clicking on the test case name cell.
#188 Modified.  Enabled HTTPOnly and Secure cookie in php.ini
#189 Modified.  Always generate new phpsession id when user login
#190 Modified.  Reduce get_try_array down to 15 versions only.

21-Jan-2025 Iris
#191 Removed.  Removed password field in user form and db table column.

01-Feb-2025 Iris
#192 Added.  Added CSRF token on add project form
#193 Added.  Added CSRF token on edit project form
#194 Added.  Added CSRF token on save test result form
#195 Added.  Added CSRF token on edit lab assignment and edit scope override
#196 Added.  Added CSRF token on SCORE project form
#197 Added.  Added CSRF token on add user form
#198 Added.  Added CSRF token on edit user form
#199 Added.  Added CSRF token on import new TRP feature
#200 Fixed.  Only showing one test case in each subheader section in test case list page
#201 Fixed.  No testt case show up in scope bundle page
#202 Fixed.  Start validation action does not create new test results rows in db
#203 Fixed.  Fixed bug of unable to save testt result
#204 Fixed.  Fixed issue of showing incorrect list of requirements in test result form.  
#205 Fixed.  Fixed issue of tester account unable to load project list page.

06-Feb-2025 Iris
#206 Added.  Enabled X-Frame-Options "SAMEORIGIN" in apache config
#207 Added.  Enabled Content-Security-Policy: frame-ancestors 'self' in apache config
#208 Added.  Eanbled X-Content-Type-Options nosniff in apache config

26-Mar-2025 Iris
#209 Fixed.  Resolved issue of not able to save sw/hw in project details form.
#210 Fixed.  Added form validation to prevent user from saving strings with script tags in test result form.
#211 Fixed.  Added form validation to prevent user from saving strings with script tags in Subject Area comment form.
#212 Fixed.  Added form validation to prevent user from saving strings with script tags in Update Test case form.
#213 Fixed.  Fixed incorrect error prompt in Add project form vendor field.
#214 Fixed.  Fixed incorrect validation in Add project form brand field.
#215 Fixed.  Fixed incorrect error prompt in Add project form brand field.
#216 Fixed.  Fixed incorrect error prompt in Add project form Tier field.
#217 Fixed.  Fixed incorrect error prompt in Add project form Category field.
#218 Fixed.  Fixed incorrect error prompt in Add project form Phase field.
#219 Fixed.  Fixed incorrect error prompt in Add project form project prime field.
#220 Fixed.  Added validation for in-scope test areas in add project form.
#221 Fixed.  Added validation for in-scope scope bundles in add project form.
#222 Fixed.  Added PHP validation for add project form.
#223 Fixed.  Fixed logic on forcing single band selection to be the primary brand for the project.
#224 Fixed.  Fixed incorrect error prompt in Edit project form project phase field.
#225 Fixed.  Fixed incorrect error prompt in Edit project form project prime field.
#226 Fixed.  Fixed incorrect error prompt in Edit project form trp version field.
#227 Fixed.  Added validation for in-scope test areas in edit project form.
#228 Fixed.  Added validation for in-scope scope bundles in edit project form.
#229 Fixed.  Added PHP validation for edit project form.
#230 Fixed.  Added client side validation for lab assignment action.
#231 Fixed.  Added PHP validation for lab assignment action.
#232 Fixed.  Added client side validation for scope override action.
#233 Fixed.  Added PHP validation for scope override action.
#234 Fixed.  Added PHP validation for save test result action.
#235 Fixed.  Added validation for Phase comment form.
#236 Fixed.  Added PHP validation for phase comment form.
#237 Fixed.  Fixed incorrect logic for is_enabled field in edit project details form.
#238 Fixed.  Added PHP validation for SCORE form.
#239 Fixed.  Added PHP validation for new user form.
#240 Fixed.  Added PHP validation for edit existing user form.

16-Apr-2025 Iris
#241 Fixed.  Fixed PHP error on completed phase column on project list page.
#242 Fixed.  Fixed PHP error on test case view TDG requirement row.
#243 Fixed.  Fixed error on not displaying and info in past test result information row when clicking on test case
#244 Fixed.  Fixed PHP error under lab assignment button.
#245 Fixed.  Fixed PHP error htmlspecialchars depreciated in SCORE edit project page.
#246 Fixed.  Fixed SCORE page, project drop down list showed html entities on project names.
#247 Fixed.  Fixed Show past result from other projects where it showed html entities on project names.

11-Jun-2025 Iris
#248 Fixed.  Fixed issue of able to use same CSRF token to create multiple new user accounts.

12-Jun-2025 Iris
#249 Fixed.  Redirect user back to single login if phpsessid or access_token is missing when running ProcessSingleLogin function
#250 Modified.  Turned off display_error on entire tool.

28-Aug-2025 Iris
github #13.  Added phpsessid check on checksession action to prevent user reusing session data from previous user account.

02-Sep-2025 Iris
github #14. Added CheckSession function in check_session.php to verify active PHPSESSID.

09-Sep-2025 Iris
#github #17-18.  Fix issue on direct access to new api pages without valid user session.  Remove userId parameter from GET/POST request and get it from SESSION data directly.

12-May-2026 iris
#278 Added Single Login sync user account feature when creating new user account.
#279 Added single login sync user account feature when editing user account.
#280 Added a check to ensure unique email address is being used when creating new user account
#281 Removed username column in account creation process and db column.
ALTER TABLE `trp_online_tool`.`users` DROP COLUMN `username`; 
#282 Modified session table to use user_id instead of username
ALTER TABLE `wtdc_project_charter`.`sessions` DROP COLUMN `username`, ADD COLUMN `user_id` INT NULL AFTER `session_id`; 
#283 Modified logic to allow Device Lead to perform testing on projects assigned to the DL.
#284 Fixed bug where duplicated test case showed up in scope Bundle
#285 Fixed bug where there is missing test case in scope bundle.
#286 Modified logic to allow Device Lead to perform testing in scope bundle mode on projects assigned to the DL.
#287 Updated user accounts logic to allow individual user accounts under a vendor.  Allow vendor user to perform testing on OEM test phase on projects under the same vendor.
#288 Added configuration table to store dynamic values for the system.
CREATE TABLE `trp_online_tool`.`configuration` ( `configname` VARCHAR(150) NOT NULL DEFAULT '', `configvalue` VARCHAR(255), `configdescription` TEXT, `configtype` SMALLINT NOT NULL COMMENT 'Configuration type [1::User,2::System]', PRIMARY KEY (`configname`) ) ENGINE=INNODB; 
#291 Fixed bug on project details update action
#294 Fixed bug on loading scope bundle test case page
#296 Modified account creation logic, to allow firstname and lastname field for OEM user accounts.
#297 Fixed project filtering logic so that vendor user can only see projects under same vendor id.
#298 Fixed project filtering logic so external lab testers can only see projects assigned to the same lab.
#300 Fixed project filtering memory issue: when user selected All years, but after page refresh, filtering will go back to 1 year.
#301 Fixed issue of page load firing twice when refreshing the page.
#302 Fixed sql warning on validation tool page when there is 1 or more TRP without lab assignment
#303 Fixed UI issue where toolbar is hidden.   Page loading spinner not showing up.
#304 Modified db_change_log table to accept larger string size for details column.
ALTER TABLE `trp_online_tool`.`db_changes_log` CHANGE `details` `details` TEXT CHARSET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL; 
#305 Modified test_results table to accept null value for date_modified column
ALTER TABLE `trp_online_tool`.`test_results` CHANGE `date_modified` `date_modified` DATETIME NULL; 

19-May-2026 Iris
#306 Modified Project form to accept brackets for project name, model name and model number.
#307 Updated code to only show add project button for Device Lead and Admin users.
#308 Fixed bug where user cannot update project details with more than one line.

20-May-2026 Iris
#309 Fixed bug where user cannot save multiple lines test comments
#310 Fixed bug where newline \n is shown on UI instead of newline

22-May-2026
#311 Added single_login_site_id in configuration table
INSERT INTO `trp_online_tool`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('single_login_site_id', '4', 'reference to info_sites table in single login db', '2'); 
#312 Modified checkSession to handle load balancer losing user session issue.
#313 Added ip address in session data
ALTER TABLE `trp_online_tool`.`sessions` ADD COLUMN `ip_address` VARCHAR(15) NULL AFTER `last_activity_int`; 
#314 Added session_timeout in configuration table
INSERT INTO `trp_online_tool`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('session_timeout', '120', 'Time out. Time must be set in minutes.', '2'); 

25-May-2026 Iris
#315 Fixed bug where test cases in subheaders are not showing up on test case list page.

26-May-2026 Iris
#316 Modified code to close php session right away to reduce I/O bottleneck issue.
#317 Modified fingerprint to work better with load balancer
#318 Remove fingerprint verification logic.

27-May-2026 Iris
#319 change session.gc_maxlifetime to 3600 to ensure session data will not be deleted by random garbage collection in one hour
#320 Fixed bug of not showing linebreak for saved comment in scoepbundle test cases.

10-Jun-2026 Iris
#321 Fixed bug where external lab tester is unable to see the project on project list if there are mixed lab assignments throughout all inscope TRPs.

07-Jul-2026 Iris
#322 Modified probe heatlh check to verify with healthz.php path  to keep it lightweight.
#323 Modified to use db-backed php session.
#324 Modified cookie setting to use strict mode and samesite=LAX
#325 Modified dev helm to lower resource limit to reduce cost on dev environment.
#326 Modified pr helm to enable autoscaling and set minReplicas to 2 and PDB minAvailable to 1 to reduce downtime during deployment.

04-Aug-2026 Iris
#327 Fixed bug where test result comment shows backslashes before double quotes.

13-Aug-2026 Iris
#328 Fixed issue of updating project did not update date_modified column in db.
#329 Fixed issue of change log area displaying line break as \n.

17-Sep-2026 Iris
#330 Fixed bug where duplicated test cases displayed for VoNR-VoWiFi TRP.

13-Oct-2026 Iris
#331	tool clean up
-- removed js_apis folder
-- css folder cleaned up
-- images folder cleaned up
-- js folder cleaped up
-- PHPExcel removed
-- special scripts folder removed
-- removed export_to_excel.php"
#332	remove ibox.js.  replace with native HTML feature
#333	removed jquery.ba-hashchange.min.js with native HTML feature
#334	force user to load latest custom_jquery.js file if it gets updated
#335	removed get_projects_array_asbuilt.php
#336	removed get_projects_array.php
#337	removed get_scoreRank_array.php
#338	removed get_test_results_by_project.php
#339	removed php-export-data.class.php
#340	removed results_stats.php
#341	removed validation_projectForm_1.php
#342	removed validation_projectList_backup.php
#343	removed getProjectDetails.php
#344	removed score export feature
#345	upgrade to jquery 4.0.0
#346	fixed issue of score_save.php response very slow

15-Oct-2026 Iris
#347	fixed admin role validation on admin_tool.php
#348	fixed XSS vunerabilities
#349	fixed missing CSRF token validation
#350	fixed Database error disclosure
#351	for non-telus users, if user does not exist in single login, just show a prompt to ask single login admin to create the account there
#352	fixed remaining sql queries into prepare statement
#353	removed SQL keyword match in globalsanitization.php as it is no longer needed.
#354	fixed wildcard CORS in getValidationProjectList.php
#355	only showed active tiers in add project page
#356	add OEM should not require first name last name and email address.  will only create new vendor name in vendors table
#357	if a device lead belongs to a certain lab, then only allowed the dl to select a device lead from same lab in add project and edit project details page
#358	external lab dropdown option was only applicable for device lead or external lab user group type in add/edit user form
#359	Updated to not allow group type change for OEM users 

27-Oct-2026 Iris
#360	added feature to update application version via UI admin tool
#361	fixed bug where test result column did not show up when reverting back to older test phases