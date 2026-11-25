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
+ [Project] Latest version of RMS added to SVN.

04-MAR-2013 Kenny Wong
+ [Project] Added uploads and temp folders for attachments.

|V 1.37|
05-APR-2013 Kenny Wong / Iris Wu
+ [Project] Latest version of RMS added to SVN.
#5 Fixed: Generation of multi-brand CM/Spec package.
#6 Fixed: Still displaying "Draft" in the closed version of Spec documents.

14-May-2015 Iris
#7 Fixed.  Now forgot password email subject line will say "RMS/TRPMS" instead of "TRP Online Tool"

08-May-2017 Iris
#8-12 added single login support
#13 bug fixed
Bug: Login button does not work when clicking on the 'red part' of the button.  Only works when clicking on grey part of the button.
Fixed:  Now user will be able to click on any part of the button to logout from the tool.

11-Sep-2017 Iris
#14 Fixed visual aids file upload issue on AWS server.  
#15 Fixed External Requirement file upload issue on AWS server.

08-Mar-2018 Iris
#16-17 Fixed.  Now CM and Specs will no longer display htmlentities code.  all html entities code will be convereted back to applicable characters.
#18 Fixed.  All Windows characters will now display correctly in UTF8 encoding in PDF files.

07-Oct-2021 Iris
#19 Added.  Added Godaddy SSL site seal logo in footer.
#20 Modified.  copyright year will always show current year.

18-Aug-2022 Iris
#21 Modified.  Footer will not overlap with element at the bottom of the page.
#22 Modified.  Loading animation will not be blocked by footer.

30-Oct-2024 Iris
#23 Modified.  Removed change password and preference button on Nav bar.

11-Dec-2024 Iris
#25 Modified.  Removed Godaddy seal in footer
#26 Modified.  Properly destroy session and cookie when user log out
#27 Modified.  Changed single login method.  check against phpsession id and access token, then exchange all other data directly from db
#28 Modified.  Redirect user back to single login when user tries to load any pages without active session
#29 Added.  Added sessions table in db.  Will create new row in sessions table when user login, delete when log out
#30 Added.  purge session table everytime when tool check for active session

09-Jan-2025 Iris
#31 Modified.  Enabled HTTPOnly and Secure cookie in php.ini
#32 Modified.  Always generate new phpsession id when user login

21-Jan-2025 Iris
#33 Removed.  Removed password field and column in db table.

03-Feb-2025 Iris
#34 Added.  Added CSRF token in add/edit version form
#35 Added.  Added CSRF token in add/edit subject form
#36 Added.  Added CSRF token in add/edit general info form
#37 Added.  Added CSRF token in add/edit visual aid form
#38 Added.  Added CSRF token in add/edit external requirement form
#39 Added.  Added CSRF token in add/edit section header form
#40 Added.  Added CSRF token in add/edit requirement form
#41 Added.  Added CSRF token in add/edit user form

06-Feb-2025 Iris
#42 Added.  Enabled X-Frame-Options "SAMEORIGIN" in apache config
#43 Added.  Enabled Content-Security-Policy: frame-ancestors 'self' in apache config
#44 Added.  Eanbled X-Content-Type-Options nosniff in apache config

27-Feb-2025 Iris
#45 Modified.  Restricted filetypes for ext requirement uploads.
#46 Modified.  Restricted filetypes for visual aids uploads.
#47 Modified.  Restricted file size for external requirement upload
#48 Modified.  Restricted file size for visual aids uploads
#49 Modified.  Added content type validation for visual aid file upload
#50 Modified.  Added content type validation for external requirment file upload
#51 Modified.  Rename filename to unique name for external requirement file upload
#52 Modified.  Rename filename to unique name for visual aid file upload
#53 Modified.  When user upload a file under external requirement form, system will do a background cleanup of previous temp files for the same subject area.
#54 Modified.  When user upload a file under visual aid form, system will do a background cleanup of previous temp files for the same subject area.
#55 Modified.  When user upload a file under visual aid form, system will check for active user session.
#56 Modified.  When user upload a file under external requirement form, system will check for active user session.
#57 Modified.  Added CSRF token for visual aid form.
#58 Modified.  Added CSRF token for external requirement form.

27-Mar-2025 Iris
#59 Fixed.  Fixed incorrect error prompt for create version form inscope subject field
#60 Fixed.  Fixed incorrect error prompt for create version form clone version field.
#61 Fixed.  Fixed error on create new user action.

11-Jun-2025 Iris
#62 Fixed.  Fixed issue of able to use same CSRF token to create multiple new user accounts.

12-Jun-2025 Iris
#63 Fixed.  Redirect user back to single login if phpsessid or access_token is missing when running singlelogin_check_login.php
#64 Modified.  Turned off display_error on entire tool.

27-Aug-2025 Iris
github #12.  Added phpsessid check on checksession action to prevent user reusing session data from previous user account.

02-Sep-2025 Iris
github  13. Added CheckSession function in check_session.php to verify active PHPSESSID.

21-Oct-2025 Iris
github #14.  Resolved undefined variable warnings in application.functions.php in PHP8
github #15.  Stopped loading rest of the page content if CheckSession failed and started page redirection back to single login.

24-Jun-2026 Iris
#65 Modified. Add user feature will link user account to single login.
#66 Modified. Edit user feature will link user account to single login.
#67 Modified. Will check for unique email adddress when creating new user account.
#68 Modified. Removed username in user form and db table
ALTER TABLE `trpms_rms`.`users` DROP COLUMN `username`; 
#69 Modified.  session table user user_id instead of username
ALTER TABLE `trpms_rms`.`sessions` DROP COLUMN `username`, ADD COLUMN `user_id` INT NULL AFTER `session_id`; 
#70 Added.  Added a switch on config table to turn on or off file scanner feature
#71 Removed.  Removed OEM user type
DROP TABLE `trpms_rms`.`vendors`; 
#72 Fixed.  Fixed bugs in clone version feature.
#73 Fixed.  Fixed depreciated feature warning when uploading visual aid
#74 Added.  Added file scanner backup url
#75 Added.  Added configuration table in db
#76 Fixed.  Fixed issue when creating CM and specs zip package.
#77 Removed.  Removed external requirement attachment feature.
#80 Modified.  Increased gc_maxlifetime to 3600.
#85 Modified.  Fixed redirection link with missing backslash.

29-Jun-2026 Iris
#81 Added db-backed php session storage.
#82 Added probe health checkpoint healthz.php and updated probe check configuration
#88 Updated cookie to use stict mode and samsite=lax
#89 Fixed PHP warning in subject_requirement_view.php
#83 Modified dev helm to use less resource
#84 Modified pr helm to use min 2 and max 3 replicas for autoscaling.  enabled PDB to prevent downtime when scaling down pods.

30-Jun-2026 Iris
#90 Modified subject_requirements.php to run faster when subject area has a lot of requirements.

07-Jul-2026 Iris
#91 Modified DestroySession function not to delete session based on fingerprint match.
#92 Modified fingerprint pattern not to use values that might be affected by load balancer.

16-Jul-2026 Iris
#93 Modified cloubObjectData.php and deleteObjectFromCloud.php to check for active session before allowing user to view or delete object from cloud storage.
#94 Modified singleLogin_check_login.php to use hash_equals instead of == to compare access token and passcode.

11-Aug-2026 Iris
#95 Removed export to excel feature which exports test results.
#96 Removed mooltools as it is not being used.
#97 Removd js_apis folder as it is not being used.
#98 Removed tools folder as it is not being used.
#99 Removed jquery-ui-1.8.16.min.js as it is not being used.
#100 Removed php-export-data.class.php as it is not being used.
#101 Removed forms.css as it is not being used.
#102 Removed images files that are not being used.
#103 Fix xss vulnerability in adding visual aid and external requirement to a requirement.

12-Aug-2026 Iris
#104 Fixed favicon path error.
#105 Added function to modify application version.
#106 Upgraded jQuery from 1.6.4 to 4.0.0
#107 Fixed issue of generating single CM and Spec for non TELUS brand.
#108 Fixed SQL injection vulnerabilities.
#109 Fixed XSS vulnerabilities.
#110 Fixed user update action fired twice.
#111 Modified php.ini to turn off expose_php.
#112 Added security headers.
#113 Fixed db error details leaked to client with raw DB errors.
#114 Applied CSRF token timing safe fix.
#115 Modified image upload file type verification.
#116 Removed check_magic_quote_real_escape_string function.
#117 Modified to only allow cloud object to use diagram folder only.
#118 Fixed logout button 404 not found error.
#119 Update globalSanitization.php to exclude SQL keyword removal.