<?php
/**
* @version $Id: changelog.php 54 2021-10-07 19:06:32Z x119808 $
* @package Post Launch Issues Tracker
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
* Description
*/
// no direct access
defined( '_RUN' ) or die( 'Restricted access' );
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

-------------------- 1.0 Release [7-January-2010] ------------------

07-Jan-2010 Alexander Guevara
 + [Login] Login page remembers user
 ! [Maintenance] New version uploaded to main server
 + [Login] Format error message for login page
 + [System] Created dictionary file
 + [File Management] Unzip files
 
08-Jan-2010 Alexander Guevara
 + [File Management] Unzip file in desired folder (folders are in the upload dir)
 + [Administration] New menu for Users
 
13-Jan-2010 Alexander Guevara
 + [] Added database framework
 
14-Jan-2010 Alexander Guevara
 + [] Users can be added within the administrator
 + [] New JavaScript classes for deleting records
 + [] New JavaScript classes for enabling/disabling records
 + [] Issues can be deleted by users belonging to the Administrator group
 + [] Pages can de reloaded within a panel
 
15-Jan-2010 Alexander Guevara
 + [] Modules are now dynamic
 + [] Modules are loading depending on the users access
 + [] JavaScript for windows is dynamic, adapting for languages and variables

18-Jan-2010 Alexander Guevara
 + [] Menus are created dynamically
	
19-Jan-2010 Alexander Guevara
 # [] Fixed issues with File Uploads (FF Add-ons causing problems)
 + [] Images can be assigned to projects
 + [] User defined folders are indexed from the upload dir
 + [] Added video preview for wmv files
 
20-Jan-2010 Alexander Guevara
 # [] Fixed png icons (not in css) for IE6
 + [] Script for windows initialisation are created dinamically.
 + [] Folder path to projects images
 
21-Jan-2010 Alexander Guevara
 + [System] Added module for creating folder in the upload directory
 # [File Management] Changes in global upload folders function, now we have description and owner of the folder
 
22-Jan-2010 Alexander Guevara
 + [File Management] Upload folders can be deleted
 + [File Management] Link to File Upload from the Upload Folders module
 + [File Management] Folder size is calculated for a folder
 + [File Management] Folder content is calculated for a folder
 
25-Jan-2010 Alexander Guevara
 $ [Menu] Changed "Projects" to "Devices"
 + [Issues,Users,Devices] Added button for "Adding" new registry in every modification page
 + [System] Form fields are cleaned up after saving
 + [Issues] Open modify window when clicking on any field in Issues
 # [Issues] Changed header for Issues list
 # [Issues] Removed "ID #" from issues list
 # [Menu] Moved Devices Menu to administration
 # [Menu] Moved "Add New Issues" to the top of the list/menu
 $ [Devices] Changed "ID" to "Device ID" in device list header
 
26-Jan-2010 Alexander Guevara
 # [Issues, Devices and Users List ] Fonts in tales changed to "Arial"
 + [Upload Files] Click on folder to see files
 ^ [Issues] Mark Issues as deleted instead of deleting from database
 ^ [Issues] Recover Issue from modification page
 + [Issues] Only users in administrator group can see deleted issues in the list
 + [Issues] Different row colour for deleted issues
 + [Issues] Garbage can icon in issues list to highlights that issue is marked as deleted
 + [System] Timestamp Mootools class in global JavaScript file
 + [Issues] Timestamp button added for "Comments" and "Activities" fields
 
27-Jan-2010 Alexander Guevara
 + [Issues] Track history
 + [Issues] Changed object id for search button to prevent it from working
 
28-Jan-2010 Alexander Guevara
 + [System] Preferences window added, now users can change their own passwords
 + [Upload Files] Folders are categorized by System or User created folders
 + [Groups] Group menu added within the administration menu

|V 1.1|
20-May-2011 Alexander Guevara
 + [Devices] Vendors drop down menu
 + [Devices] Filter by vendor when adding devices
 + [Issues] Changed columns, added date, manufacturer and model number
 + [Export] Layout changed to match issues list
 
01-Jun-2011 Alexander Guevara
+ [Issues] Added keywords to allow searches
+ [Dashboard] Changed "Issue #" to "#"
+ [Dashboard] Add search bar on top of issues list
- [Dashboard] Removed �Dashboard� word for title in the admin page. 
^ [Dashboard] Change from �Issue #� to �#� in the issues list
- [Dashboard] Delete status column and make a thin border for the next column instead.
+ [Dashboard] Add Issue Brief column
^ [Dashboard] Changed �Description� title to �Detailed Description�
^ [Admin] Changed branding top logo
+ [Dashboard] Added color legend

03-Jun-2011 Alexander Guevara
+ [Dashboard] Added "Dashboard" to page title
^ [Dashboard] Changed "comments" field for "activities"
+ [Dashboard] Added "Open Issues" title for dashboard on top of the table
# [Dashboard] Help icon shows a placeholder page
^ [Dashboard] Yellow legend changed to "Replicated, root cause not identified"

22-Nov-2011 Alexander Guevara
# [Session] Fixed session issue where no more than one user could be logged in at the same time
# [Issues] Prevent issue where all devices where added to the issues list

13-Jan-2012 Alexander Guevara
+ [Issues] Added Issue Number in the header when modifying an issue
+ [Export] Added Activities column in excel export file
+ [Dashboard] Names appear with model name and number

29-Feb-2012 Alexander Guevara
# [Dashboard] Vendor names is note being displayed twice
^ [Add Issue] Changed order of fields. Vendor and Device selection moved to the top of the form.

14-Mar-2012 Alexander Guevara
# [Excel] Removed duplicate OEM name in Manufacturer field (e.g. Issue #17 �Apple, Apple�)
+ [Excel] Display the Model Name in the Model Number Field and changed the heading to �Model Name/#� in Excel template
+ [Excel] Added Functional Area column

21-Mar-2012 Alexander Guevara
^ [Issues] Issues are ordered by ID from newest to oldest
^ [Issues Add] Fixed issue where double quotes where breaking the HTML code

22-Mar-2012 Alexander Guevara
# [Issues Add] Non selected devices were added to the issues list when creating a new issue. CHanged code in dashboard and admin site
# [Issues Add] Issue status were not keeping the right selection, it was being overwitten by the default one ( Replicated, being investigated )

23-Mar-2012 Alexander Guevara
# [Export] Excel export will only add OPEN and CLOSED issues. DELETED issues are not being added in the list

23-May-2013 Iris Wu
#1 Added "Monitor" status
INSERT INTO `postlaunch`.`status` (`status_name`) VALUES ('Monitor'); 
#2 Added.  Now there are two tabs in dashboard.  Open/Monitor.  Where issues will be displayed under the tabs according to their status_id.
#3 Modified.  Now Dashboard will display "Monitor" status issues as well.

29-May-2013 Iris Wu
#6 Added brand capturing
DB => Copied info_brands from project charter db to postlaunch db.
DB => ALTER TABLE `postlaunch`.`issues` ADD COLUMN `brands` INT(11) DEFAULT 0 NULL COMMENT 'bits comparison' AFTER `keywords`; 

01-Oct-2013 Iris Wu
#16 Added "Closed" tab to display all closed issues on dashboard
#17 Increased font size back to font-size 'small' and 0.9em
#19 modified.  breaked 'Manufacturer' and 'Brand' header into two row in same header cell.
#20 modified.  break the brands into one row for each so it will not stretch out the cell's width
#22 fixed.  fixed typo 'fell free' to 'feel free' in "help" page
#23 Updated version from 1.0 to 1.1, date from 2012 to 2013
UPDATE `postlaunch`.`configuration` SET `configvalue` = '1.1' WHERE `configname` = 'site_application_version'; 
UPDATE `postlaunch`.`configuration` SET `configvalue` = 'TELUS &copy; 2013' WHERE `configname` = 'site_copyright';
#18, #25 Change Rockhopper to PC Mobile
UPDATE `postlaunch`.`info_brands` SET `display_name` = 'PC Mobile' WHERE `brand_id` = '4' AND`bits` = '8'; 
#26 modified.  changed version from 1.0 to 1.1 in 'help->about' section
#27 Fixed.  Now clicking on the device will pull up related issues on the right side
#28 Fixed.  Now the issue count will reflect to the actual related issues.
#29 Fixed.  Now text will break-word and each column has preset width.  all taps should have unified format.

28-Oct-2013 Iris Wu
#30 Fixed.  Changed "Date Discovered" to "Date Opened" in issue form
#31 Modified.  Now the left list will categorize issues in Vendor instead of Device name
#32 Modified.  Now "filter status" is in an independant panel on the left side of the page
#33 Fixed.  Now "Filter status" will be memorized even after moving in and out of issue details form

31-Oct-2013 Iris Wu
#34 Fixed.  Now modifying devices will not trigger the tool to display old issue left on the left panel.
#35 Fixed.  Now left 3 columns have wider space in dashboard issue list
#36 Modified.  Changed dashboard section title to "Issues" instead of 'Open issues'
#37 Modified.  Removed italic font on brand names in dashboard issue list
#38 Fixed.  Now after clicking 'search', it will memorize which tab was being selected and stay on that tab.
#39 Fixed.  Now all issues will show up after clicking 'search' no matter what status it is under.

01-Nov-2013 Iris Wu
#40 Fixed.  Now after modifying an issue, the left panel will display the new vendor list instead of the old project list

22-Apr-2014 Kenny Wong
#41 Fixed.  It's now able to display the main page in Chrome and FireFox browsers as well.

29-Apr-2014 Kenny Wong
#42	Added. Added Login module to dashboard.
#43	Added. Added "Date Closed" field to main page add issues module.
#44	Added. Added new group "Viewer" - can view issues only from dashboard and it has no access to main page.
#45	Modified. Show "Date Closed" instead of "Date Opened" in the "Closed" tab.
#46	Added. Added "Group" name to users' list.
#47	Modified. Updated login failure message and removed Alex's name and email from login page.
#48	Modified. Updated email notification for new user creation.
#49	Removed. Removed deprecated &= function that generated error message from admin-users-add.php.
#50	Added. Added "Closed Date" column to excel report.

#Query to be executed:
INSERT INTO `tcsg_issues_simple`.`groups` (`name`, `access`) VALUES ('Viewer', '3'); 
ALTER TABLE `tcsg_issues_simple`.`audit` ADD COLUMN `keywords` TEXT NULL COMMENT 'Keywords or important information' AFTER `browser`;
ALTER TABLE `tcsg_issues_simple`.`audit` ADD COLUMN `session_id` VARCHAR(32) NULL COMMENT 'Session ID' AFTER `keywords`;
INSERT INTO `tcsg_issues_simple`.`info_brands` (`brand_name`, `display_name`, `custom_order`, `bits`) VALUES ('PublicMobile', 'Public Mobile', '5', '16'); 
ALTER TABLE `tcsg_issues_simple`.`issues` ADD COLUMN `date_closed` DATE NULL AFTER `brands`; 
ALTER TABLE `tcsg_issues_simple`.`sessions` ADD COLUMN `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Session ID (table)' FIRST, CHANGE `session_id` `session_id` VARCHAR(50) CHARSET latin1 COLLATE latin1_swedish_ci NULL COMMENT 'Session ID (PHP)', CHANGE `username` `username` VARCHAR(100) CHARSET latin1 COLLATE latin1_swedish_ci NULL COMMENT 'Full username', CHANGE `last_activity` `last_activity` VARCHAR(25) CHARSET latin1 COLLATE latin1_swedish_ci NULL COMMENT 'Last activity', CHANGE `module` `module` VARCHAR(15) CHARSET latin1 COLLATE latin1_swedish_ci NULL COMMENT 'Actual module', ADD COLUMN `target` ENUM('F','B') NOT NULL AFTER `ip_address`, DROP PRIMARY KEY, ADD PRIMARY KEY (`id`); 

30-Apr-2014 Kenny Wong
#51	Modified. Added "Date Opened" back to the "Closed" tab and put it together with the "Date Closed" field.

01-May-2014 Kenny Wong
#48 Modified. Correct typo in email notification text message.

28-May-2014
#52 Fixed. When there's no issues in the issue list, the background color is missing in the "Comments" column.
#53 Modified. Update warning message for "Disabled Users" at login page.
#54 Fixed. Missing condition enabled=1 for the admin page login requirement.
#55 Fixed. Removed deprecated &= function that generated error message from system-preferences.php

24-Jul-2014
#58 Fixed. Updated new account email notification. Remove the "Change password" sentence as some users with dashboard rights only will not be able to change their password.

04-Dec-2014
#59 Fixed.  If device has name and model# to be exactly the same, then UI will only display the 'name' once on dashboard new issue form and home tabs. (example Alcatel A392A)
#60 Fixed.  If device has name and model# to be exactly the same, then the add/modify issue form will only show the 'name' once.
#61 Modified.  Instead of hardcoding new issues recipients, it will now be fetched from the config table for 'new_issue_recipients'
INSERT INTO `postlaunch`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('new_issue_recipients', 'Iris.Wu@telus.com', 'Distribution List for new issues', '1'); 
#62 Fixed.  If device has name and model# to be exactly the same, then the new email notification will only display the 'name' once for this device.

02-Sep-2015 Iris
#65 Modified.  Added following columns into Excel report. 
Reported By
Status
Status 2
Related To
Technology
Band
Carrier
Brands

02-Sep-2015 Iris
#66 Fixed.  Status 2 will now show the proper choices available from the web form's dropdown menu.

25-Jul-2018 Iris
#77-81 Added fields Date Root Cause and Date Fixed
ALTER TABLE `postlaunch`.`issues` ADD COLUMN `date_root_cause` DATE NULL AFTER `date_closed`, ADD COLUMN `date_fixed` DATE NULL AFTER `date_root_cause`; 
#82 Fixed.  Now IE11 can also display issue list properly in Main page.

10-Oct-2021 Iris
#83 Added.  Added Godaddy SSL site seal logo in footer.
#84 Modified.  copyright year in footer will always show the current year.

09-Dec-2024 Iris
#87 Modified.  Removed Godaddy seal from main page footer
#88 Modified.  Destroy session properly when user logout from main page
#89 Modified.  Changed single login access logic for main page.  check against phpsession id and access token, then exchange all other information directly from db.
#90 Modified.  Redirect user to single login if user attempt to access main page without active session
#91 Modified.  removed godaddy seal from dashboard footer
#92 Modified.  destroy session properly when user logout from dashboard
#93 Modified.  changed single login access logic for dashboard.  check againstt phpsession id and access token, then exchange all other information directly from db.
#94 Modified.  redirect user back to single login page if user attempt to access dashboard without active session.

08-Jan-2025 Iris
#95 Fixed.  Fixed device list javascript error on main and dashboard issue form
#96 Modified.  Enabled HTTPOnly and Secure cookie in php.ini
#97 Modified.  Always generate new phpsession id when user login
#98 Modified.  Redirect user to single login if user tries to access login page
#99 Removed.  Removed file management functions
#100 Removed.  Removed preference button on navigation bar
#101 Removed.  Removed dock feature on navigation bar
#102 Removed.  Removed feedback button on dashboard navigation bar.

18-Jan-2025 Iris
#103 Removed.  Removed password related features and db table columns.
#104 Removed.  Removed ldap related features and db table columns.
#105 Removed.  Removed account update pages.
#106 Removed.  Remove login pages.

29-Jan-2025 Iris
#107 Added.  Added CSRF token in issue add/edit/delete actions
#108 Added.  Added CSRF token in device add/edit/delete actions
#109 Added.  Added CSRF token in user add/edit/delete/enable/disable actions
#110 Added.  Added CSRF token in dashboard add issue form
#111 Fixed. Fixed UI prompt bug when recovering a deleted issue.

06-Feb-2025 Iris
#112 Added.  Enabled X-Frame-Options "SAMEORIGIN" in apache config
#113 Added.  Enabled Content-Security-Policy: frame-ancestors 'self' in apache config
#114 Added.  Eanbled X-Content-Type-Options nosniff in apache config

19-Mar-2025 Iris
#115 Fixed.  Fixed incorrect field validation for Issue form Brief field.
#116 Fixed.  Fixed form validation to reject script tag input for Reported By field.
#117 Fixed.  Fixed form validation to reject script tag input for Reported By field in Dashboard.
#118 Fixed.  Added form validation to reject script tag input for search term.
#119 Fixed.  Added PHP validation on server side for Add/Edit issue form.
#120 Fixed.  Corrected incorrect error prompt for Issue form Reported By field.
#121 Fixed.  Corrected validation pattern for Issue form reported by field.
#122 Fixed.  Corrected incorrect error prompt for Issue form Status field.
#123 Fixed.  Corrected incorrect error prompt for Issue form Status 2 field.
#124 Fixed.  Corrected incorrect error prompt for Issue form Area field.
#125 Fixed.  Corrected incorrect error prompt for Issue form Technology field.
#126 Fixed.  Corrected incorrect error prompt for Issue form Band field.
#127 Fixed.  Corrected incorrect error prompt for Issue form Carrier field.
#128 Modified.  Removed image feature for Device form.
#129 Fixed.  Added PHP validation on server side for Device Form save action.
#130 Fixed.  Modified validation pattern for Device Form Name field.
#131 Fixed.  Modified validation pattern for Device Form Model field.
#132 Fixed.  Added PHP validation on server side for User Form save action.
#133 Fixed.  Modified validation pattern for User form First name field.
#134 Fixed.  Modified validation pattern for User form Last name field.
#135 Fixed.  Corrected incorrect error prompt for User form Group field.
#136 Fixed.  sanitize_input function will no longer remove "#" character when sanitizing inputs.
#137 Fixed.  Fixed double sanitization issue when saving user form which breaks html entities.
#138 Fixed.  Added form validatin to reject scriptt tag in dashboard search term.
#139 Fixed. Corrected incorrect error prompt for Dashboard Issue form vendor field.
#140 Fixed. Corrected incorrect error prompt for Dashboard Issue form device_2 field.
#141 Fixed. Corrected incorrect error prompt for Dashboard Issue form current status field.
#142 Fixed. Corrected incorrect error prompt for Dashboard Issue form functional area field.
#143 Fixed. Corrected incorrect error prompt for Dashboard Issue form Technology field.
#144 Fixed. Corrected incorrect error prompt for Dashboard Issue form Band field.
#145 Fixed. Fixed incorrect validation for Dashboard issue form Carrier field.  
#146 Fixed. Corrected incorrect error prompt for Dashboard Issue Carrier field.
#147 Fixed.  Added PHP validation on server side for Dashboard issue form.
#148 Fixed.  Fixed validation for Dashboard issue form Reported by field.

12-Jun-2025 Iris
#149,151 Fixed.  Redirect user back to single login if phpsessid or access_token is missing when running ProcessSingleLogin function
#150 Modified.  Turned off display_error on entire tool.

27-Aug-2025 Iris
github #9.  Added phpsessid check on checksession action to prevent user reusing session data from previous user account.

28-Aug-2025 Iris
github #10.  Added session verification check for affected pages where it allows direct access with modified referer header.

23-Oct-2025 Iris
github #12.  Ensure direct access to pages without valid user session will return back to single login with or without referer of same domain

25-Nov-2025 Iris
github #12.  Modified Disable_Direct_Access function to check user session data before checking referer to ensure page response will be exactly the same if there is no active user session with or without modified referer.

05-Jun-2026 Iris
#152 Modified add user action to sync single login user reference if the user exist on single login.
#153 Modified edit user action to sync single login user reference if the user exist on single login.
#154 Enabled email feature for add new issue feature on dashboard
#156 Removed username field in add/edit user form and removed username from db table
ALTER TABLE `postlaunch`.`users` DROP COLUMN `username`; 
#158 Modified session table to user user_id instead of username.
ALTER TABLE `postlaunch`.`sessions` DROP COLUMN `username`, ADD COLUMN `user_id` INT NULL AFTER `session_id`; 
#161 Added fingerprint update to checksession action.
#162 Modified destroy session not to use fingerprint matching to destroy session rows.
#163 Modified gc_maxlifetime to 3600.
#164 Removed test.php
#165 Removed username related code during login
#166 Fixed selectedTab error prompt on dashboard search feature.
#167 Fixed global sanitization where it removes sql sensitive strings incorrectly.

09-Jun-2026 Iris
#168 Modified login logout related functions to improve security.
#169 Modified probe health configuration to fix probe warning messages.
#171 Fixed export to excel feature.
#172 Improved security on SQL injection and XSS prevention.

10-Jun-2026 Iris
#176 Removed all dead code related to upload feature.
#177 Removed all dead code related to file manager feature.
#179 Removed all unsed js libraries.
#181 Replaced host-derived URL with proper fallback logic.  reject untrusted host values.
#182 Modified CSRF token to be stronger and standardize througout the repo and using POST only.
#183 Modified mailer url logic to use proper host fallback logic.
#184 Modified checksessiontable function to use sql prepare statement
#185 Improved processsinglelogin function to eliminate timing-leak style equality checks
#186 Applied cookie hardening to improve security
#187 Improved group delete feature by adding CSRF and enforce POST-only
#188 added compensating controls for one-time token flow
#189 improve disable_direct_access function by using http_origin check, with http_referrer fallback and confirm active session validation
#190 Modified issue-view search into prepare statement
#191 tightened the post-login redirect handling in class.login.php
#192 Mailer folder clean up.
#193 Modified checksession not to compare fingerprint for every single action
#194 Modified session functions not to delete session rows based on fingerprint matching.
#195 Modified session class functions to use sql prepare statement
#196 Removed Host-header redirect risk in download.php
#197 Use htmlspecialchars to prevent XSS in download.php
#198 Modified config_set function to use sql_escape on variables used in sql query.

23-Jun-2026 Iris
#199 Added database-backed session storage driver to replace file-based session storage.  With configuration to switch between the two storage drivers.
#200 Changed cookie security to use strict mode and samesite LAX.
#203 Added PDB minAvailable=1 in dev helm chart to prevent downtime during pod upgrade.
#204 Updated PR helm chart to enable autoscaling and set minAvailable=1 in PDB to prevent downtime during pod upgrade. HPA=true, max 3 replicas, lowered resources.

09-Sep-2026 Iris
#205 Fixed UI issue of issue list not rendering in specific screen resolution.
#206 Tool clean up.  Removed dead or duplicated code.

15-Sep-2026 Iris
#207 js_apis folder clean up.  Removed dead or duplicated code.
#208 Dropped jquery0ui library.
#209 Dropped mootools library.
#210 Removed group list/form features as it is not used anymore.
#211 Removed jquery library.
#212 Improved database query security by using prepared statements and parameterized queries.
#213 Restrict to only allow mailer function to be triggered by local container.
#214 Improve XSS prevention.
#215 Improve CSRF token security.
#216 Improve file export feature security.
#217 Fix admin user verification for admin related features
#218 Improve security headers and web-server exposure configurations.
#219 Turn off expose_php in php.ini to prevent information disclosure.
#220 Remove admin0groups-add.php as it is not used anymore
#221 Removed globalSanitization as it is redundant and not used anymore.  Replaced with proper input validation and sanitization.
#222 Added feature to update application version on UI.

16-Sep-2026 Iris
#223 Fixed vendor filter
#224 Fixed status filter