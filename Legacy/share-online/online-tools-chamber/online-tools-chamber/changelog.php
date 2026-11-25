<?php
/**
* @version $Id: changelog.php 106 2014-03-13 17:13:59Z x119808 $
* @package Chamber Booking Tool
* @author	Iris Wu
* Changelog
*/
defined( '_RUN' ) or die( 'Restricted access' );
?>
1. Copyright and disclaimer
---------------------------

2. Changelog
------------

Legend:

# -> Bug Fix [#bugNumber]

-------------------- Version Release [1.0] ------------------
|V 1.0.0|

2021-02-22 Iris
#1 Bug Fixed.  Fixed booking counter for System Table.  Upcoming/Past/Tentative.

2021-02-26 Iris
#2 Bug Fixed.  Now tooltip on schedule table will display properly on mobile mode.

2021-02-26 Iris
#3 Bug Fixed.  Now in mobile mode, the navbar toggle button will show up so user can expand and view navbar menu.

2021-03-12 Iris
#4 Bug Fixed.  Now session name is set to different name as OPC.  Login session will no longer mix up even though it is on same domain.

2021-10-07 Iris
#5 Added.  Added Godaddy SSL site seal logo in footer.

2021-10-27 Iris
#6 Modified.  When user cancel a booking, it will go into cancelled status instead of cancel_pending.

2024-05-23 Iris
#7 Modified.  Disabled password update prompt as user will no longer login with traditional login method.
#8 Modified.  Improved landing page loading speed.
#11 Fixed.  Fixed php error when user search result returns zero match.
#12 Modified.  Email function will push out email right away after inserting into db table via SES service.
#13 Fixed.  Super admin will now be able to modify special permission in user form.

2024-12-09 Iris
#15 Modified.  Removed godaddy seal footer.
#16 Modified.  Destroy session properly when user logout
#17 Modified.  When user login from single login, logic will check against phpsessid and access token.  Then exchange information directly against DB instead of over POST or GET
#18 Modified.  Tool will redirect user to single login if user try to access login page without active session.

18-Dec-2024
#21 Modified.  Enable HTTPOnly and Secure cookie on php.ini
#22 Modified.  Destroy old phpsessid on sessions table.  Always generate new phpsessid when user successfully logged in.

14-Jan-2025
#23 Removed.  Removed password field in user form and db table
#24 Removed.  Removed TID/XID field in user form and db table
#25 Removed.  Removed Role field in user form and db table
#26 Removed.  Removed Phone number field in user form and db table.

21-Jan-2025
#27 Added.  Added CSRF token on all html forms on index page.  Add/Edit/Cancel/Admin update Tentative bookings.
#28 Added.  Added CSRF token on user form add/edit.
#29 Added.  Added CSRF token on user group form add/edit.
#30 Added.  Added CSRF token on edit booking form.

06-Feb-2025
#31 Added.  Enabled X-Frame-Options "SAMEORIGIN" in apache config
#32 Added.  Enabled Content-Security-Policy: frame-ancestors 'self' in apache config
#33 Added.  Eanbled X-Content-Type-Options nosniff in apache config

12-Feb-2025
#34 Modified.  Added permission check for Edit booking form.  Only the booked by user and admin can modify a booking.
#35 Fixed.  Save user form without sanitizing preferences column, as it is not user input values and requires json format.

12-Feb-2025
#36 Fixed.  Fixed broken HTML mail body issue.

18-Mar-2025
#37 Fixed.  Added PHP validation for booking form comment field.
#38 Fixed.  Fixed incorrect error prompt for booked by field in PHP validation.
#39 Fixed.  Modified function sanitize_input, not to remove # character as it will break html entities.
#40 Fixed.  Fixed issue of double sanitization which breaks text inputs that contains html entities
#41 Fixed.  Added client side form validation for tentative bookings update action.
#42 Fixed.  Added PHP form validation for tentative bookings update action.
#43 Fixed.  Fixed issue of pushing broken json objects into booking history duringg tentative booking update action
#44 Fixed.  Fixed incorrect error prompt for account enabled field in PHP validation for user form.
#45 Fixed.  Fixed incorrect error prompt for user group field in PHP validation for user form.
#46 Fixed.  Fixed incorrect error prompt for Admin access field in PHP validation for user form.
#47 Fixed.  Fixed incorrect error prompt for Admin email field in PHP validation for user form.
#48 Fixed.  Modified Group Name vlidation pattern to accept numeric value for user group form.
#49 Fixed.  Fixed issue of displaying html entities on UI after saving values from user group form.
#50 Fixed.  Added PHP form validation on server side for user group form.
#51 Fixed.  Added PHP form validation on server side for edit booking form.
#52 Fixed.  Fixed issue of saving broken json objects into booking history during edit booking save action.

12-Jun-2025 Iris
#56 Fixed.  Redirect user back to single login if phpsessid or access_token is missing when running ProcessSingleLogin function
#57 Modified.  Turned off display_error on entire tool.

21-Aug-2025 Iris
github #10.  Added phpsessid check on checksession action to prevent user reusing session data from previous user account.

16-Apr-2026 Iris
#62 Removed username field and table column 
ALTER TABLE `chamber`.`users` DROP COLUMN `username`; 

21-Apr-2026 Iris
#58 Added Single Login sync during account creation.
#59 Added single login sync during account modification
#61 Added unique email restriction during account creation or modification
#62 Removed username name field in add/edit user form and dropped column in db table
ALTER TABLE `chamber`.`users` DROP COLUMN `username`; 
#63 Removed user password recovery feature and db Table
DROP TABLE `chamber`.`users_password_recover`; 
#64 Modified session table to user user_id instead of username
ALTER TABLE `chamber`.`sessions` DROP COLUMN `username`, ADD COLUMN `user_id` INT NULL AFTER `session_id`; 
#65 Added chamber 6 bloor east RAN 
#66 Modified booking restriction for external lab users to be able to book on Thursday instead of Friday.

29-Apr-2026 Iris
#67 Fixed bug on past 30 days tab where it showed more than past 30 days bookings.
#68 Modified Tentative tab to show only bookings within 30 days.

20-May-2026 Iris
#69 Fixed users table last_activity timestamp to include gmt timezone difference

22-May-2026 Iris
#70 Added single_login_site_id row in configuration table
INSERT INTO `chamber`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('single_login_site_id', '15', 'reference to single login info_site table', '1'); 
#71 Modified checksession to check against db session table if server lost PHP session files due to load balancer

26-May-2026 Iris
#72 Modified fingerprint to work better with load balancer
#73 Modified destroy session function to only destroy rows with matching session id.

27-May-2026 Iris
#74 change session.gc_maxlifetime to 3600 to ensure session data will not be deleted by random garbage collection in one hour
#75 Added healthz endpoint for health check.
#76 Added database-backed session storage.
#77 Modified cookie to use samesite=lax and strict mode.
#78 Modified Helm for DEV to reduce resource
#79 Modified Helm for PR to reduce resource and increase stabability using PDB and 2 minReplicas

03-Sep-2026 Iris
#80 Javascript related clean up.
#81 Cleaned up code for unused features and libraries.   Mailer, Report, php_libraries, templates.

08-Sep-2026 Iris
#82 Upgraded jQuery to 4.0.0.
#83 Replaced datepicker to flatpickr
#84 Improved CSRF token strength using bin2hex random bytes 32
#85 Fixed class.session_public to use mysqli
#86 Improved security headers
#87 Casted all text inputs to ensure data ist reated as text string
#88 Restrict mailer function only accept calls from local
#89 Hide PHP and Apache version info
#90 Restrict access to system or log files
#91 Fix XSS vunerabilities
#92 Added session validation when calling getDateSchedule function
#93 Added booking status validation on app_get_bookings_status_bad_html function
#94 Added URL validation in login class
#95 Added booking comment blacklist validation
#96 Added HSTS header
#97 Removed logs from repository and added to gitignore

09-Sep-2026 Iris
#98 template path traversal hardening
#99 CSP clean up
#100 Filesystem sink review and hardening
#101 Removed SQL keyword replacement in globalSanitization.php
#102 Added application version update feature in system table page
#103 Removed feature of creating new user account on single login for non-TELUS users.
#104 Bugfix for main page admin tabs booking comments showing htmlentities code instead of newline.