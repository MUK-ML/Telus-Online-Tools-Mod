<?php
/**
* @version $Id: changelog.php 106 2014-03-13 17:13:59Z x119808 $
* @package Testline Inventory System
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

2022-01-19 Iris
Added to SVN.

2022-01-27 Iris
#3 Fixed.  Do not translate storage SIM status on MS Access transfer function.
#4,5 Modified.  Storage shouldn't be one of the SIM status.  Remove them from the UI. 

2022-02-23 Iris
#6 Added more search fields: BAN, Requestor, VIP, Project in SIM Assignment admin panel
#7 Modified.  Made ICCID, MSISDN, IMSI, Current User fields sortable
#8 Added Export to csv feature for SIM Assignment search results
#9 Added BAN table admin panel
#10 Modified.  Able to keep Filter value after using search feature
#11 Added reset button for filter values
#12-15, 20 Added bulk actions.  not activated, cancel, suspend, active, delete
#16 Modified.  Removed "storage" group action under users form page
#17 Fixed bug in Copy_Access_DB for disabling users without active SIMs
#18 Fixed duplicated SIM assignment history in SIM Assignment Form
#19 Fixed duplicated sim_assignment comment in SIM Assignment form.

2022-02-23 Iris
#9 Fixed.  replaced system functions that was deleted by accident for ban list, ban form, ban save

2022-03-28 Iris
#21 Added Copy feature where user can copy all data from one SIM Assignment to one or more of other existing assignments.  ICCID, MSISDN, IMSI will not be overwrite.
#22 Added wildcard search capability for all search fields that are free text in SIM Assignment list page.
#23 Added clone feature that allows admin to clone multiple lines from one existing SIM Assignment.

2022-05-12 Iris
#24 Disabled Copy SIM feature.
#25 Added feature Change SIM, where it will disable the old SIM Assignment, copy all data to a new SIM assignment and set status as active.
#26 Added feature to allow admin to create 1 or more lines at once by providing multiple ICCIDs.

2022-05-19 Iris
#27 Modified Change SIM feature so that it will not carry over 5G and VIP field information to the new SIM.

2022-06-13 Iris
#28, 29 Modified web form to disable Enter key function and act as Tab key.

2022-06-20 Iris
#30 Modified SIM Assignment list page columns.  Removed SIM Category and added SIM Type
#31 Added Carrier filter in SIM Assignment list page.

2022-06-21 Iris
#32 Fixed sql error when using SIM Change feature.

2022-07-21 Iris
#33 Modified SIM Change function to show proper UI message when new ICCID already exist in the database.

2022-08-25 Iris
#34 Added Edit Group feature to edit multiple Test Lines at once.

2022-09-07 Iris
#35 Added Active SIM in expiry range alert on admin dashboard.
#36 Added Active SIM expired alert on admin dashboard.
#37 Added control for admin to change SIM expiry range value.
INSERT INTO `testline_inventory`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('sim_expiry_range', '60', 'Days range to suggest admin to push out expiry alert', '2'); 
#38 Added system expire date column in SIM Assignment list table template

2022-09-21 Iris
#39 Added capability of add/remove ICCID in group edit function.

2023-02-09 Iris
#40 Modified SIM Assignment search field MSISDN to remove non-numeric characters
#41 Modified SIM Assignment list group action options.  Only kept 'delete' function on the list.
#42 Modified SIM Assignment form.  Removed "storage" option under "Status" field.
#43 Modified Export feature to support wildcard character in ICCID search field.

2023-02-10 Iris
#44 MOdified MSISDN search field to keep wildcard character when removing all other non-numeric characters.

2023-03-09 Iris
#45 Fixed Excel export bug.  Now it will consider carrier filtering on export result.

2023-03-16 Iris
#46 Fixed Excel export bug.  Now it will consider wildcard characters for MSISDN, IMSI, BAN field.

2024-04-24 Iris
#47 Fixed checkUserNameExist function to use PHP8 mysql syntax
#48 Fixed ProcessSingleLogin to capture user group id in session variables
#49 Fixed User form to render properly when no SIM assignment data is available.

2024-04-29 Iris
#50 Disabled password change feature.

2024-10-29 Iris
#51 Modified.  Removed code dependency on JSON_FAST function.  So we no longer need the function on mysql db.

2024-12-09 Iris
#52 Modified.  Destroy session properly when user logout
#53 Modified.  changed single login logic.  check against phpsession id and access token, then exchange all other information directly from db
#54 Modified.  redirect user back to single login page if there is not active session
#55 Modified.  Removed godaddy seal from footer.

2025-01-08 Iris
#56 Modified.  Enabled HTTPOnly and secure cookie in php.ini
#57 Modified.  Always generate new phpsession id when user login
#58 Modified.  Redirect user back to single login if user tries to access login page.

2025-01-21 Iris
#59 Removed.  Removed password related features and columns in db table.
#60 Removed.  Removed ldap related features and columns in db table.
#61 Removed.  Removed Role releated features and column in db table.
#62 Removed.  Removed user phone field and column in db table.
#63 Removed.  Removed user account page.
#64 Removed.  Removed login page.

2025-01-29 Iris
#65 Added.  Added CSRF token for user form
#66 Added.  Added CSRF token for SIM actions in user form
#67 Added.  Added CSRF token on user group form
#68 Added.  Added CSRF token on BAN form
#69 Added.  Added CSRF token on modify SIM Expiry range form
#70 Added.  Added CSRF token on SIM Assignment form
#71 Added.  Added CSRF token on SIM Assignment Group edit form
#72 Added.  Added CSRF token on delete SIM assignment action
#73 Added.  Added CSRF token on change SIM assignment form
#74 Fixed.  Fixed bug for suspend action in users form.  
#75 Fixed.  Fixed bug in app_groups_data function where it is unable to handle where clause parameter
#76 Fixed.  Fixed Add new user group bug.

06-Feb-2025 Iris
#77 Added.  Enabled X-Frame-Options "SAMEORIGIN" in apache config
#78 Added.  Enabled Content-Security-Policy: frame-ancestors 'self' in apache config
#79 Added.  Eanbled X-Content-Type-Options nosniff in apache config

13-Mar-2025 Iris
#80 Fixed.  Fixed Ban form User field validation.
#81 Fixed.  Added client side form field validation for SIM Assignment form, Requestor field.
#82 Fixed.  Added client side form field validation for SIM Assignment form, Ban field.
#83 Fixed.  Fixed PHP Requestor field validation for SIM Assignment Save.
#84 Fixed.  Fixed PHP Current Rate field validation for SIM Assignment Save.
#85 Fixed.  Fixed double sanitization issue for New SIM Assignment for Requestor field.
#86 Fixed.  Removed # character from sanitize_input function as it will break html entities patterns.
#87 Fixed.  New SIM Assignment form will now correctly redirect user back to new SIM assignment form instead of existing ICCID form.
#88 Fixed.  Added client side form fields validation for Group Edit form.
#89 Fixed.  Fixed page redirection back to group edit form if PHP side caught invalid inputs.
#90 Fixed.  Fixed issue of missing field validation and some fields not saved properly.
#91 Fixed.  Added form field validation for Change SIM form.
#92 Fixed.  Modified existing code to use SQL prepare statement for User group save new or existing row.
#93 Fixed.  Modified existing code to use SQL prepare statement for Ban Save new or existing row.
#94 Fixed.  Fixed issue of double sanitization for Clone SIM action, which breaks html entities in requestor field.
#95 Fixed.  Added form field validation for Clone SIM form.
#96 Fixed.  Added form field validation for SIM Bulk Delete form.
#97 Fixed.  Added PHP server side input validation for SIM Bulk delete action.
#98 Fixed.  Fixed issue of double sanitization which breaks html entities in requestor field for Chanage SIM form.
#99 Fixed.  Added PHP server side input validation for Clone SIM action.
#100 Fixed.  Added PHP server side input validation for Change SIM action.
#101 Fixed.  Added PHP server side input validation for User group save action.
#102 Fixed.  Added PHP server side input validation for Ban Save action.
#103 Fixed.  Modified User group form, Group name field to accept numeric value.
#104 Fixed.  Fixed issue of broken json object being saved under preferences column in User form save action
#105 Fixed.  Fixed issue of all sim_assignment_history captured broken json object because of double sanitization.

12-Jun-2025 Iris
#107 Fixed.  Redirect user back to single login if phpsessid or access_token is missing when running ProcessSingleLogin function
#108 Modified.  Turned off display_error on entire tool.

28-Aug-2025 Iris
github #11.  Added phpsessid check on checksession action to prevent user reusing session data from previous user account.

18-Mar-2026 Iris
#108 Modified.  When creating user account, system will sync account creation and linking process with Single Login DB.
#109 Modified.  When modifying existing user account, system will sync account creation and linking process with Single Login DB.
#111 Modified.  When creating or modifying user account, system will check and ensure email address is unique.
#112 Modified.  Removed usernamae field in user form and db table.
ALTER TABLE `testline_inventory`.`users` DROP COLUMN `username`; 
#113 Removed.  Remove password recovery feature and db table
DROP TABLE `testline_inventory`.`users_password_recover`; 
#114 Modified.  changed sessions table to use user_id instead of username column
ALTER TABLE `testline_inventory`.`sessions` DROP COLUMN `username`, ADD COLUMN `user_id` INT NULL AFTER `session_id`; 

24-Mar-2026 Iris
#110 Added.  Added PHP mail feature and AWS SES service access.

26-Mar-2026 Iris
#115 Fixed.  Fixed bug where Excel report returns empty excel file.
#116 Fixed.  All SIM assignment free text box will now do string match without wildcard character.

14-Apr-2026 Iris
#117 Fixed bug where SIM assignment filter and search form does not work together.

24-Apr-2026 Iris
#118 Fixed bug where group edit will modify more than the selected ICCIDs.

29-Apr-2026 Iris
#119 Fixed bug with bulk delete feature.
#120 Added delete sim button on each SIM assignment row under drop down action menu
#121 Modified.  removed bulk action drop down list and moved group delete button outside.

30-Apr-2026 Iris
#122 Fixed bug on SIM Change action.

22-May-2026 Iris
#123 Added single_login_site_id in configuration table
INSERT INTO `testline_inventory`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('single_login_site_id', '19', 'reference to info_sites table in single login db', '1'); 
#124 Modified checksession logic to work with load balancer to retain user session

25-May-2026 Iris
#125 Modified session script to close php session immediately to reduce I/O bottleneck issue.

26-May-2026 Iris
#126 Modified fingerprint to work with load balancer
#127 Modified destroy session function to only destroy rows with matching sesssion id.

27-May-2026 Iris
#128 change session.gc_maxlifetime to 3600 to ensure session data will not be deleted by random garbage collection in one hour

18-Jun-2026 Iris
#130 Added optional database-backed PHP session storage for multi-pod deployments.
CREATE TABLE IF NOT EXISTS `php_session_store` (
  `session_id` varchar(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `session_data` mediumblob NOT NULL,
  `last_activity` int unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`session_id`),
  KEY `idx_php_session_store_last_activity` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
#131 Improved cookie security using strict mode and samesite.
#132 Scaled non-prod dev deployment to 2 replicas to validate multi-pod session sharing.
#133 Reduced per-pod resource requests in dev: cpu 125m→75m, memory 128Mi→85Mi (33% reduction for 2-pod efficiency).
#134 Added PodDisruptionBudget with minAvailable: 1 to ensure service availability during node maintenance.
#135 Modified PR pod configuration.   HPA true with max 3 replicas.   PDB minAvilable 1, Probe hardening to smooth out pod restarts. Reduced resource limits and requests for PR environment.

22-Jul-2026 Iris
#136 Removed file upload related features from code base.
#137 Removed test.php
#138 Added authentication check to mailing service and restrict access to be triggered locally by the app itself.
#139 Fixed timing attack in class.login.php
#140 Removed unused JS libraries

23-Jul-2026 Iris
#141 Updated to use jQuery 4.0.0.
#142 Removed SID session fixation block for fancy upload in index.php as it is no longer needed since we removed file upload feature.
#143 Modified to use session_regenerate_id(true) to prevent session fixation attack.
#144 Fixed bulk_save return value logic to only sim_assigment and user_form.
#145 Removed report module as it is not being used.
#146 Removed unused js_apis folder.
#147 Removed unused bootstrap files.
#148 Removed unused files in php_libraries folder
#149 Removed reports folder as it is not being used.
#150 Removed google cloud related files and folders as feature is not being used.
#151 Removed unused files in mailer folder.
#152 Fixed missing admin panel nav group on sim assignment page.

29-Jul-2026 Iris
#153 Removed sanitize_input function  as it is never been used in the code base.
#154 Fixed weak CSRF token, use bin2hex instead.
#155 Prevent timing attacks by using has_equals for CSRF token validation
#156 Fixed config_load feature to use prepare statement
#157 Fixed config_set function to uset prepare statement
#158 Improved password from md5 to bcrypt
#159 Fixed app_get_sim_assigments to use prepare statement
#160 Removed sanitize_input from all paramenters that will go to prepare statement to prevent double sanitization
#161 Removed string_unique_id function as it is never being used
#162 Updated php.ini.  expose_php=off, allow_url_fopen=off and updated disable_functions to increase security
#163 Fixed XSS volunerabilities across all pages
#164 Removed globalSanitization.php as it is redundant and will case data corruption or data loss.

04-Aug-2026 Iris
#165 Fixed jquery error after upgrading to jquery 4.0.0. on add sim assignment form.