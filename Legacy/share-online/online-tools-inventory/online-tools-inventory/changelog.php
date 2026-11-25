<?php
/**
* @version $Id: changelog.php 75 2023-11-07 21:33:25Z x119808 $
* @package Inventory V2
* @author	Alexander Guevara
* Changelog
*/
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

-------------------- Version Release [1.0] ------------------
|V 2.0.0|
02-Nov-2011 Alexander Guevara
# [Sign Out] Fixed error with email notifications. Emails were sent to users even when assets were not being signed out
# [Sign Out] Added asset information to email notification on assets ready to Pick Up

08-Nov-2011 Alexander Guevara
# [Sign Out] Error list was not cleared after fixing / removing asset number from textbox.

01-Dec-2011 Alexander Guevara
+	[Assets] Added new button for returning assets to vendors
# [Assets] Model selections is kept after doing an Advanced Search
+ [Returns] Added special inventory highlighting
+ [Vendors] New vendors dialog [Add, modify, delete]

08-Dec-2011 Alexander Guevara
+ [Assets] Vendor name is now part of the list
+ [Assets] Adding a new asset adds all the information related to it

15-May-2012 Alexander Guevara
# No email notification when device(s) is signed out over the Sign Out menu or icon [#22] Fixed
# Flag "Enable Notification" is shown empty every time when checking user's profile [#23] Fixed
# Date fields ( Given out and Expected return dates) and compare signs in the Advanced Filter aren't reset after pressing Reset button. [#24] Fixed

31-Jan-2013 Iris Wu
^ db table 'assets'/software_release changed from int(10) to varchar(100)
+ admin/assets list view added "S/W Release" column	(modified admin/templates/telus/template.assets.php)
+ user/my inventory list added "S/W Release" column (modified templates/telus/template.inventory.php)
+ user/special inventory list added "S/W Release" column (modified templates/telus/template.special.php)

12-Aug-2013 Iris Wu
#1 Added "Special Inventory" tab in Admin Panel. 
INSERT INTO `inventory`.`modules` (`name`, `class`, `description`, `menu_alias`, `show_on_menu`, `show_order`, `query_string`, `css_class`, `selectable`, `enabled`) VALUES ('special_inventory', 'special_inventory', 'Special Inventory', 'menu_special_inventory', '1', '7', 'do=main', 'menu-item-special-inventory', '1', '1');

#2 added dropdown option to select which special inventory group to display

#3 Special Inventory Managers will now be able to 'Transfer' assets within the special inventory to other employee

#4 Added Software release in sign out form
ALTER TABLE `inventory`.`requests` ADD COLUMN `software_release` VARCHAR(100) NULL COMMENT 'Preferred software release' AFTER `model_id`; 

#5 Increased Special Inventory Name to accept 50 characters
ALTER TABLE `inventory`.`special_inventory` CHANGE `special_inventory_name` `special_inventory_name` VARCHAR(50) CHARSET utf8 COLLATE utf8_general_ci NOT NULL; 

#6 Now seach box in special inventory tab will work.  However, it depends on the asset's keywords choices when it was created.

#7 Added Carrier,Release,Software Release info on email notifications (sign out request, ready for pickup, device return)

21-Aug-2013 Iris Wu
#11 Fixed.  Now special inventory selector block will not overlap with system message block
#12 Now Special Inventory button will show up as long as the user is assigned to be a manager of one of the Special Inventory.
#13 When admin sign-out a device from the Assets tab, email notification will now include carrier, s/w release, and release info
#15 Fixed.  Now special inventory's transfer form's cancel button will bring the page back to special inventory main page

22-Aug-2013 Iris Wu
#16 Changed.  Now Frontpage Special Inventory will have "Change Ownership" button instead of "Transfer" button
#17 Added.  Now Change Ownership will send email notification to both the original owner and new owner.
#18 Added.  Now every single asset row will have action icon to change ownership
#19 Fixed.  Pagination will not overlap with other elements in FF now.
#20 Fixed. lock icon/comment icon/action icons will not show up on IE in Special Inventory page now
#22 Fixed. lock icon/comment icon/action icons will not show up on IE in Admin->Assets list now
#23 Changed. Moved Special Inventory nav button under Administration
UPDATE `inventory`.`modules` SET `parent_id` = '7' ,`child_of` = '1' WHERE `module_id` = '25'; 
#24 Changed.  Removed Assets list in "Edit Special Inventory" page

17-Sept-2013 Iris Wu
#3 now the 'new devices under your name' email will use newest business case and expected return dates
#14 Fixed.  Now search result numbers and pagination should align properly.
#25 Now the system message will show the list of assets being updated with new ownership after completing 'change ownership'
#28 Changed.  Now the default option display as "Please select a Special Inventory"
#29 Fixed.  Now when mouseover the purple Special Inventory, it will not show a clickable cursor.
#30 Fixed.  typo fixed from Transfered to Transferred.
#32 Changed.  Now added extra space between the comma and next manager's name
#34 Fixed.  Now when no manager is assigned, the # of asset will still display properly
#35 Fixed.  Fixed, now search box will not be overlapped by the green bar
#36 Changed. Now the special inventory group name box is limited to 50 characters max.
#37 fixed.  Now the pagination arrows align properly with the page numbers.

19-Sept-2013 Iris Wu
#26 Added.  Now users can export Special Inventory Assets info by clicking 'Export to CSV'.
#27, #40 Fixed.  Removed Special Inventory selection in Add/Edit User account form.
#29 Fixed. Now the search box in Admin->Users page works.

26-Sept-2013 Iris Wu
#27 Fixed.  Now user will be able to keep the original 'special inventory' data on each asset on the list, or to set all to null.

31-Oct-2013 Iris Wu
#44 Fixed.  Now only 'SIGNED OUT' or 'TRANSFERRED' status assets will have checkbox and action button for the purpose of change of ownership.  However, if user use asset# to add asset directly in the change of ownership form, it is still allowed.
#43 Fixed.  Now the "Delete" function under "My Request" works.  There was an SQL syntax error previously.

01-Nov-2013 Iris Wu
#49 Fixed.  Now delete icon will show up on IE under My Request page.

01-Nov-2013 Iris Wu
#50 Fixed.  SQL error when user wants to edit a special inventory group in admin panel.

06-Jul-2015 Iris Wu
#52 Fixed.  Included necessary files into admin panel so that Account password change will work on Admin Panel.

16-Jul-2015 Iris Wu
#53 Modified.  Changed admin's cubicle location to 15th floor 015-039A

07-Oct-2015 Iris Wu
#54 Added.  Added Overdue module.  This module will be available in Admin Panel
# add Overdue Devices module in modules table
INSERT INTO `inventory`.`modules` (`module_id`, `name`, `class`, `description`, `menu_alias`, `show_on_menu`, `show_order`, `forced`, `query_string`, `css_class`, `parent_id`, `child_of`, `selectable`, `enabled`) VALUES (NULL, 'overdue', 'overdue', 'Overdue Devices', 'menu_overdue_devices', '1', '5', '0', 'do=main', 'menu-item-overdue-devices', '0', '0', '1', '1'); 

#55 Added.  Added last_reminder_date in assets table.  Date will be stored after sending out reminder to the user.
ALTER TABLE `inventory`.`assets` ADD COLUMN `last_reminder_date` DATE NULL COMMENT 'Last Reminder Date' AFTER `date_added`; 

#56 Modified.  When returning device back to inventory, it should clear off the last_reminder_date column
#57 Modified.  When device due date is being extended, it should clear off the last_reminder_date column.
#58 Added.  Added Overdue email reminder feature.  It will send email to the admin and the user that signed out the device.
#60 Added.  Added Overdue Device list will have the actions of return, extend, edit asset on each asset row.

07-Oct-2015 Iris
#62 Fixed.  IE will now be able to show Action button icons on Overdue module pages
#63 Added.  Added Special Inventory column into Overdue Devices list
#64 Added.  Added business case column into Overdue Devices list
#65 Fixed.  Now checkmark feature on Overdue module pages will not be slow on all browsers.
#66,67,70 Fixed.  Now on Extend asset page, admin must select a future date to extend the asset.
#69 Modified.  Now Reminder email notification will display assets list in the same order as the Overdue Devices list on webpage UI.

08-Oct-2015
#71 Fixed.  Now FF will show the overdue device users count row above the table header row
#72 Fixed.  Now FF will show the overdue devices count row above the table header row.

15-Oct-2015
#73 Modified.  Modified overdue reminder email body text.

15-Jun-2017 Iris
#74 Added Single Login Feature.
INSERT INTO `inventory`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('single_login_url', 'http://localhost/single_login/', 'Single Login Base URL', '1'); 
INSERT INTO `inventory`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('single_login_passcode', 'heka8eje', 'Single Login Passcode', '1'); 

21-Jun-2017 Iris
#80 Fixed issue of transaction comment overwrite asset comment.  Now transaction comment will stay in assets_history_singout table
#81 Transaction extend will now create record in assets_history_signout table.

21-Jun-2017 Iris
#84 Fixed issue of form will not submit after first form validaiton failure.

22-Jun-2017 Iris
#82 Added Transaction column in assets_signout_table, to capture the transaction type for all actions
ALTER TABLE `inventory`.`assets_history_signout` ADD COLUMN `transaction` VARCHAR(100) NULL AFTER `status_name`; 

#86 Modified assets_history view in database to display the 'transaction' column from assets_history_signout table
DELIMITER $$

ALTER ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `assets_history` AS (
SELECT
  `v`.`vendor_name`  AS `vendor_name`,
  `m`.`model_number` AS `model_number`,
  `a`.`asset_number` AS `asset_number`,
  `ah`.`status_name` AS `status_name`,
  `ah`.`transaction` AS `transaction`,
  `ah`.`date_added`  AS `date_added`,
  `users`.`username` AS `username`,
  `ah`.`comments`    AS `comments`
FROM ((((`assets_history_signout` `ah`
      JOIN `assets` `a`
        ON ((`ah`.`asset_id` = `a`.`asset_id`)))
     JOIN `models` `m`
       ON ((`a`.`model_id` = `m`.`model_id`)))
    JOIN `info_vendors` `v`
      ON ((`m`.`vendor_id` = `v`.`vendor_id`)))
   LEFT JOIN `users`
     ON ((`ah`.`user_id` = `users`.`user_id`)))
ORDER BY `v`.`vendor_name`,`m`.`model_number`,`a`.`asset_number`)$$

DELIMITER ;

7-Jul-2017 Iris
#87 Fixed.  Now admin will be able to export assets list in admin panel.  Fixed by including the excel class again in export main module.

16-Aug-2018 Iris
#88 Bug fixed.  Now new user account creation will push email notification to the user account's email address.

16-Jan-2019 Iris
#89 Bug Fixed.  Now Overdue reminder email will be sent out properly with proper "from_mail" domain.

10-Oct-2021 Iris
#90 Modified.  Added Godaddy site seal logo in footer.
#91 Modified.  copyright year will display current year automatically.

25-Sep-2023 Iris
#92 Modified.  Added db mail method.

02-Nov-2023 Iris
#93 Fixed.  Fixed bug on change of ownership feature, no from and to email address when creating email on db table.

06-Nov-2023
#94 Modified.  mail_insert_db function will set mail_sent column as 2 if there is no recipient.

19-May-2024
#95 Modified.  Modified assets export to use csv instead of excel library as it is not supported on PHP8
#96 Modified.  Updated mailer script to work with PHP8 and SES secret keys from github secret
#97 Modified.  Disabled Accounts page for password update, as users will no longer use traditional credentials to login to inventory tool.

18-Jun-2024
#100 Fixed.  Fixed UI issue on Admin Assets list rows
#101 Updated.  Updated sign out device email notification admin cubicle information.

09-Dec-2024
#102 Modified.  Removed footer godaddy seal.
#103 Modified.  Properly destroy session and cookies when logging out
#104 Modified.  Changed logic when user access the tool via single login.  Use phpsesion id and access token to check for valid session, then exchange data directly against db to do rest of verification and info exchange.
#105 Modified.  Redirect user to single login page if there is no active session.

07-Jan-2025 Iris
#106 Modified.  Use HTTPOnly and SEcure cookie in php.ini
#107 Modified.  Always generate new session id when user login

16-Jan-2025 Iris
#108 Removed. Removed password field in user form and column in db table.  Cleaned up all password related features
#109 Removed. Removed LDAP field in user form and column in db table
#110 Removed. Removed phone column in db table.
#111 Fixed.  Fixed admin panel login issue.

05-Feb-2025 Iris
#112 Added.  Added CSRF token on signout form.
#113 Added.  Added CSRF token on delete request action
#114 Added.  Added CSRF token on special inventory change of ownership form
#115 Fixed.  Fixed bug on special inventory - change of ownership form save action
#116 Added.  Added CSRF token on Admin panel signout form.
#117 Added.  Added CSRF token on Admin edit asset form.
#118 Added.  Added CSRF token on Admin delete asset form.
#119 Added.  Added CSRF token on Admin return asset form.
#120 Added.  Added CSRF token on Admin change of ownership form.
#121 Added.  Added CSRF token on Admin transfer asset form.
#122 Added.  Added CSRF token on Admin return asset to vendor form.
#123 Added.  Added CSRF token on Admin dispose asset form.
#124 Added.  Added CSRF token on Admin asset extension form.
#125 Added.  Added CSRF token on Admin add new asset form.
#126 Added.  Added CSRF token on Admin add new model form.
#127 Added.  Added CSRF token on Admin edit model form.
#128 Added.  Added CSRF token on Admin delete model action.
#129 Added.  Added CSRF token on Admin add new vendor form.
#130 Added.  Added CSRF token on Admin edit vendor form.
#131 Added.  Added CSRF token on Admin delete vendor action.
#132 Added.  Added CSRF token on Admin sign out action.
#133 Added.  Added CSRF token on Admin delete requests action.
#134 Added.  Added CSRF token on Admin add new user form.
#135 Added.  Added CSRF token on Admin edit user form.
#136 Added.  Added CSRF token on Admin delete user action.
#137 Added.  Added CSRF token on Enable/Disable user form.
#138 Added.  Added CSRF token on Admin add new special inventory form.
#139 Added.  Added CSRF token on Admin add edit special inventory form.
#140 Fixed.  Fixed bug on special inventory drop down list
#141 Fixed.  Fixed UI instruction when editing single asset form
#142 Fixed.  Fixed Admin Signout action sql error.

06-Feb-2025 Iris
#143 Added.  Enabled X-Frame-Options "SAMEORIGIN" in apache config
#144 Added.  Enabled Content-Security-Policy: frame-ancestors 'self' in apache config
#145 Added.  Eanbled X-Content-Type-Options nosniff in apache config

03-Apr-2025 Iris
#146 Fixed.  Fixed client side validation on Sign out form.
#147 Fixed.  Fixed PHP validation error prompt return to user.
#148 Fixed.  Fixed PHP validation on mandatory field check.
#149 Fixed.  Fixed Sign out form email notification html body format.
#150 Fixed.  Fixed PHP validation error prompt to show field name instead of field id.

15-Apr-2025 Iris
#179 Fixed.  Fixed PHP error during special inventory change of ownership action when previous owner's email address is not available.

10-Jun-2025 Iris
#180 Fixed.  Modified function http_handle_cookies to use httponly and secure flag when creating cookies.

11-Jun-2025 Iris
#181 Fixed.  Redirect user back to single login if phpsessid or access_token is missing when running ProcessSingleLogin function
#182 Modified.  Turned off display_error on entire tool.

26-Aug-2025 Iris
github #13.  Added phpsessid check on checksession action to prevent user reusing session data from previous user account.

07-Apr-2026 Iris
#183 Added Single login linking feature when adding new user account
#184 Added Single login linking feature when modifying existing account
#186 Added verification to ensure email address is unique when add/modify user account
#187 remove username from the system and users table in db
ALTER TABLE `wtdc_inventory`.`users` DROP COLUMN `username`; 

#188 remove password recovery feature and db table
DROP TABLE `wtdc_inventory`.`users_password_recover`; 

#189 session table user user_id instead of username
ALTER TABLE `wtdc_inventory`.`sessions` DROP COLUMN `username`, ADD COLUMN `user_id` INT NULL AFTER `session_id`; 

2026-04-15 Iris
#190 Fixed bug: admin assets advanced search form.  Business case field always throw error when being used.
#191 Fixed bug on front page special inventory change of ownership function.
#192 Fixed bug on admin panel assets advanced search form, where reset button does not clear date fields.
#193 Fixed bug on admin group return form, throws error when adding asset# with textfield
#194 Fixed bug on admin group edit form where lock/unlock radio buttons always throws error when used.
#195 Fixed bug on assets list export feature.
#196 Fixed bug on Requests page, when user enter invalid asset number, javascript alert keeps on looping.
#197 Fixed bug on admin user search box where it does not work with full name (firstname+ lastname)
#198 Fixed bug on Requests page searchbox throws error when pressing search without any value

2026-04-16 Iris
#199 Added status verification on admin group sign out form.  Can only add assets with status "IN STORAGE"
#200 Added status verification on admin requests page.  Can only use assets with status "IN STORAGE"

2026-04-20 Iris
#202 Fixed issue where admin is unable update or modify assets with asset number that is not numeric only
#203 Fixed issue where admin is unable to search against asset with asset number that contains a dash character

2026-05-06 Iris
#204 Modified Model form to accept bracket characters for codename and commercial name fields.

2026-05-22 Iris
#205 Added single_login_site_id in configuration table
INSERT INTO `wtdc_inventory`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('single_login_site_id', '9', 'reference to info_sites in single login db', '1'); 
#206 Modified check session to improve user session performance with load balancer

2026-05-26 Iris
#207 Modified fingerprint to work better with load balancer
#208 Modified destroy session function to only dsetry matching session id rows.

28-May-2026 Iris
#209 change session.gc_maxlifetime to 3600 to ensure session data will not be deleted by random garbage collection in one hour
#210 Fixed bug on sign out form where user unable to save the form with software release option selected.

29-May-2026 Iris
#211 Fixed assets search field to allow wildcard search with * character.
#212 Fixed issue of always showing js alert when adding asset number in Edit bulk form.

11-Jun-2026 Iris
#213 Modified Model form to accept bracket characters for model number field.

24-Jun-2026 Iris
#214 Added database-backed php session support.
#215 Modified cookie to use strict mode and samsite LAX.
#218 Added healthz.php for load balancer health check.
#216 Modidied Dev helm to lower resource usage.
#217 Modified PR helm to increase stabability and reduce resource usage.

16-Jul-2026 Iris
#219 Fixed security vunerabitlies class.login, mail.php, functions.main
#220 Modified CSRF token format to bcrypt to improve security
#221 Removed test.php
#222 Added authentication check on inventory_mailer.php and restricted access to mail.php.
#223 Modified new user account to be created with bcrypt password hash instead of md5 hash.

01-Sep-2026 Iris
#224 Tool clean up.  removed unused libraries, files and folders.
#225 Upgraded jQuery to version 4.0.0.
#226 Modified mysql.php to retire all mysql_ functions as we moved to mysqli functions in PHP8.0+
#227 Removed session recovery branch as we are using db-backed php session now.  No longer required.
#228 Enforces the configured cookie-only session policy.
#229 Stops rendering warning and notices details.  User generic message for user-facing application errors.
#230 Fix functionst hat still use mysql, change it to user mysqli.
#231 Use internal host in send_db_mails function.
#232 Update globalSanitization not to remove sql sensitive patterns, it is redundant and corrupt data.
#233 Fixed sign out form reset button.
#234 Fixed Admin assets filter form reset button
#235 Fixed admin models filter form reset button
#236 Added feature to update application version on UI.

29-Sep-2026 Iris
#237 Fixed issue of edit bulk not able to save NULL checkbox values.