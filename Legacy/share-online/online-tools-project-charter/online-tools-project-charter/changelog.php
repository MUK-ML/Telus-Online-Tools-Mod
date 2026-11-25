<?php
/**
* @version $Id: changelog.php 473 2023-03-20 15:59:05Z x119808 $
* @package Inventory V2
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
|V 1.0.0|
10-Nov-2011 Alexander Guevara
- [Project] Removed "New Device" option from project type
^ [Project] Submission Date and Last Revision date are automatically created
+ [Project] Adding a new stakeholder will auto select the checkbox
^ [Project] Changed WD Project Manager to WD Device Lead
+ [Project] Added PD Support / UAT to the stakeholders list
+ [System] Added 3 new database fields (workflow, parent_id and multibrand)

30-Nov-2011 Alexander Guevara
- [Project] Some stakeholders are mandandatory
- [Project] No need for selecting checkboxes when including stakeholders

27-Apr-2012 Alexander Guevara
- [Project] "Multibrand" field has been removed
^ [Project] "Maintenance Release Type" field is hidden if the "Type of Project" is NOT Maintenance Load
^ [Project] Several changes on items for Device Specification tab as per Sandra's email on April 3rd
+ [Project] All projects are visible for DL group.

04-May-2012 Alexander Guevara
- [General] All changes as per Sandra / Juan and Cindy email have been commited.

18-May-2012 Alexander Guevara
- [Project] "DDR Assessment Results" field has been removed
^ [Project] Error messages changed to be clearer and more user friendly

22-May-2012 Alexander Guevara
- [Project] "Design Prime" on ly available for SIM Tier
^ [Project] Error messages changed to be clearer and more user friendly
^ [Project] "Project Details" field is bigger
# [Project] Saving a Draft also sets the workflow at the end of the process

23-May-2012 Alexander Guevara
+ [Project] Added "Other" to the list of Platforms
^ [Project] Labels for DDR Device Lead and Progam Manager changed to "TS Device Lead" and "TS Progam Manager"
^ [Project] Closing projects button is displayed depending on the user's group

24-May-2012 Alexander Guevara
+ [Project] Fields with multiple selection is allowed and dynamic based on the fields

08-Jun-2012 Alexander Guevara
+ [Project] Allow access to users under certain groups to projects even if they are not listed in the stakeholder list.
^ [Project] Device leads move to the right drop down menu
+ [Project} Added new Stakeholder label for SIM Program (Device Leads)
+ [Project] Added custom menu for SUPL in the Device Specification Tab
^ [Project] Added "\" in [SUPL Location IDCell Info: “WLAN AP Info”] to [SUPL Location ID\Cell Info: “WLAN AP Info”]
+ [Project] "Design Package" tab is displayed if the Tier is FULL or FULL-DO
+ [Project] Added new category for TRP "LTE - Long Term Evolution"
^ [Project] Changed [DIROAM] to [ROAM - Roaming Indicator] in TRP tab category

12-Jun-2012 Alexander Guevara
# [Project] Moved Rey and Graham to DDR Primes
+ [Project] Added new Stakelholder Category (Vendor Prime (SIM) )
- [Project] Removed project name field as it was redundant. Project Name is the same as the OEM Codename

07-Jul-2012 Alexander Guevara
^ Added draft button back. It will only be visible if the project is a draft and has not been submitted. 

V1.1
09-Aug-2012 Alexander Guevara
+ [Project] Added cloning feature
^ [Project] Changed stakeholders table, now all users are displayed and the system allows more than one user per vendor or any other stakeholder category.
+ [DB] Added new table for releases (Launch, MRs )

10-Aug-2012 Alexander Guevara
+ [Project] Adding new MRs. MRs can be added from the Parent project and everything is going to bre cretaed in the background.

13-Aug-2012 Alexander Guevara
+ [Project] Import tool ready to be deployed. We can import files in XML and also check on errors when the data is fixed (e.g. Dropdowns).

15-Aug-2012 Alexander Guevara
+ [Project] Export tool for templates based on project information. This tool is to export a template and ready it for sending to the OEM with the right Device Specifications
+ [Project] The list of stakeholders (for vendors) is dynamic based on the user selection

17-Aug-2012 Alexander Guevara
+ [Project] We can only have one Stakeholder per group / per project
+ [Project] New module for granting access to users for a certain project without affecting the stakeholders table

24-Aug-2012 Alexander Guevara
+ [Project] Export project charter file to Excel with Summary and Device Specs

31-Aug-2012 Alexander Guevara
+ [Index] Fixed issues with vendor dropdown, offset removed as it was preventing showing all available vendors.
+ [System] Added a new group (Device Validation)
+ [Projects] When creating user access the list is limited to those that really need permission. Groups with ALL ACCESS are not displayed as they have access by default.
+ [Projects] Added "tip" for multiple selection fields.
+ [Projects] Submit button label changed to "Save"
+ [Projects] Added new history mechanism.. faster and demands less space in DB

13-Sept-2012 Alexander Guevara
+ [Projects] Fixed percentage display on MRs.
+ [Projects] Fixed MR not showing CLOSED status.

06-Dec-2012 Iris Wu
+ [Projects] When cloning a CLOSED project, the child project will lost all project item data.  Fixed by always cloning a project with 'OPEN' status.

10-Dec-2012 Iris Wu / Kenny Wong
+ [Projects] Disable fields from database (categories_items, info_application_platform, info_tiers) requested by Sandra and Robert.
+ [Projects] Updated charter and project class to display fields only when enabled or being used by the previous project.

17-Dec-2012 Iris Wu 
+ Added Admin panel features (Nav menu, Users page, Projects page for PC)

17-Dec-2012 Kenny Wong 
+ Added a user form for adding new users or updating existing users information.
+ Files updated: application.functions.php, class.users.php and template.users.form.php
+ Added info_modules table

20-Dec-2012 Kenny Wong 
+ Added tutorial to the users form template. Cleaned up codes that are not needed.
+ Files updated: application.functions.php, class.users.php and template.users.form.php

20-Dec-2012 Iris Wu
^ [Admin] Modified User's list to display accessible module names in full name.

21-Dec-2012 Kenny Wong 
+ Bug fixing and added more validation check to the text fields and dropdown list.
+ Files updated: class.users.php and template.users.form.php

21-Dec-2012 Iris Wu
# [Admin] Fixed "Add new users" broken link when no users is being selected in bulk action
# [Admin] Fixed "Delete User" will not remove vendor group mapping
# [Admin] Fixed disabling "Projects Access" button for users with 'show-all=false'
^ [Admin] Changed the Group drop down filter to sort by alphabetical order
# [Admin] Fixed typo on tutorial on step=Profile.  Changed "Form this menu" to "From this menu"

08-Jan-2013 Kenny Wong 
+ Bug fixing for the user form template.
! Files updated: class.users.php and template.users.form.php

08-Jan-2013 Iris Wu
^ Module Access column title aligned to the left to match other columns
# Project Access for specific user.  Table header sorting fixed.
^ Use the delete function from the "Add New User" button. For message "The following users have been deleted".  Changed to "user(s)" instead of "users".

09-Jan-2013 Kenny Wong
+ Bug fixing for the user form template.
! Files updated: template.users.form.php

10-Jan-2013 Iris Wu
+ Added "Save and Exit" and "Save and Continue" button on Project Edit form.

11-Jan-2013 Iris Wu
+ Added "View" mode.  User can view-only instead of going straight into "Edit" form.

11-Jan-2013 Kenny Wong
+ Bug fixing for the user form template. (Audit, LDAP ID validation, Last login time)
! Files updated: class.users.php and template.users.form.php

14-Jan-2013 Iris Wu
#15 fixed "view" option to display correct summary info fields.

14-Jan-2013 Iris Wu
#15 fixed "view" option to only display selected items in a select-multiple fields.

14-Jan-2013 Iris Wu
# fixed disable/enable Project Details in view/edit mode

28-Jan-2013 Iris Wu
# if a previously selected stakeholder no longer belong to that stakeholder group, then stakeholder will not show up
Fixed: now previously selected stakeholder will still show up, until being deselected from that group.

28-Jan-2013 Iris Wu
# if a previously selected stakeholder no longer belong to that stakeholder group, then stakeholder will not show up after saving the project.
Fixed: now previously selected stakeholder will still show up in the old stakeholder group after saving.

28-Jan-2013 Iris Wu
# vendor unable to edit project.  fixed by replacing $_summary_read_only to $_project_view_only variable in template form to disabled edit on summary tab.

07-Feb-2013 Iris Wu
+ db-added info_brands table
CREATE TABLE `project_charter_2`.`info_brands`( `brand_id` TINYINT(4) NOT NULL, `brand_name` VARCHAR(50) NOT NULL, `custom_order` SMALLINT(6) NOT NULL DEFAULT 0, `bits` INT(11) NOT NULL DEFAULT 0, `preferences` TEXT, `enabled` TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (`brand_id`, `bits`) ); 
ALTER TABLE `project_charter_2`.`info_brands` CHANGE `brand_id` `brand_id` TINYINT(4) NOT NULL AUTO_INCREMENT;
INSERT INTO `project_charter_2`.`info_brands` (`brand_name`, `custom_order`, `bits`) VALUES ('TELUS', '1', '1'); 
INSERT INTO `project_charter_2`.`info_brands` (`brand_name`, `custom_order`, `bits`) VALUES ('Koodo', '2', '2'); 
INSERT INTO `project_charter_2`.`info_brands` (`brand_name`, `custom_order`, `bits`) VALUES ('Clearnet', '3', '4'); 

^ db-projects table, changed brand from enum to varchar(200)
ALTER TABLE `project_charter_2`.`projects` CHANGE `brand` `brand` VARCHAR(200) CHARSET utf8 COLLATE utf8_general_ci NULL; 

^ db-projects table, added "mb_apn_id" varchar(100)
^ db-projects table, added "mb_expected_date" varchar(200)
ALTER TABLE `project_charter_2`.`projects` CHANGE `apn_id` `apn_id` TINYINT(4) NULL COMMENT 'only used on single brand projects', ADD COLUMN `mb_apn_id` VARCHAR(100) NULL COMMENT 'only used on Multibrand projects' AFTER `apn_id`, CHANGE `expected_date` `expected_date` DATE NULL COMMENT 'only used on single brand projects', ADD COLUMN `mb_expected_date` VARCHAR(200) NULL COMMENT 'only used on Multibrand projects' AFTER `expected_date`; 

^ Added multi-brand support when create/edit projects.  Brand/TA Date/APN can have brand specific value.
^ Added multi-brand support when Export Project to Excel.  Brand/TA Date/APN can have multibrand values.
^ function app_brands_data - now get brand from database table instead of hard-coded array within the function itself.

07-Feb-2013 Iris Wu
# if a project pre-selected a brand that has been disabled, it will not show up.  
Fixed: now the disabled brand will still show up as long as it is being selected.  If de-select this brand, then it will not show up again.

13-Feb-2013 Iris Wu
^ changed tutorial steps on 'Create Project' form to match with new multi-brand feature
+ Added tutorial steps on 'Edit project' page
# fixed bug that keywords less than 4 characters will not be able to save
# fixed bug that search by keywords does not work with string less than 4 characters
^ removed "red star" to indicate Project Details as a required field on Create/Modify Project form
^ will validate TA Date format before saving project in Create/Modify project from
# fixed bug that if there is a required field empty, user click save, and then click save draft will prevent user from saving the draft version with missing field values.

13-Feb-2013 Iris Wu
# Modified so that users with no admin_access will not be able to login to admin panel

14-Feb-2013 Iris Wu
# Modified wordings on tutorial in create/modify project form
# Fixed stakeholder list to be mandatory field when saving project in create/modify form

25-Feb-2013 Iris Wu
^ **Modfied the tool to have changeable brand names**

^ Added column "display_name" to info_brands
ALTER TABLE `project_charter_2`.`info_brands` ADD COLUMN `display_name` VARCHAR(100) NOT NULL AFTER `brand_name`; 

^ Modified template.project.php to use info_brands 'display_name' when displaying brand name
^ Modified template.charters.php to use info_brands 'display_name' when displaying brand name
^ Modified class.project.php to use info_brands 'display_name' when saving brand name as keywords
^ Modified class.charter.php to use info_brands 'display_name' when saving brand name as keywords
^ Modified class.export.charter.php to use info_brands 'display_name' when displaying brand name
^ Modified app_apns_data to display all apns ordered by 'custom_order'

25-Feb-2013 Iris Wu
#4 Fixed Project Details validation prompt.  Now all Tiers will prompt for Project Details.  It is a mandatory field.
#7 Fixed Cloning Multi-Brand Projects.  Now all APN and TA Dates will preserve data from parent project.
#8 Fixed.  TS Device Lead and TS Program Manager are not mandatory.  Fixed bug on prompting on not required stakeholder lists
#9 Fixed.  Alert text for PC Mobile displayed as "PC_Mobile" for TA Date and APNs.

25-Feb-2013 Iris Wu
#9 Fixed.  Now when editing a project, prompt will use 'display_name' instead of 'brand_name' on the db table.

25-Feb-2013 Iris Wu
#8 Fixed.  Now Stakeholder groups that doesn't have a red star will not be prompted on both New/Edit project.

26-Feb-2013 Iris Wu
#34 Modified.  Now table use bigger width for Brand column when Create/Edit project.  Preparing for longer brand names.
#33, 35, 36 Fixed.  There is a bug when focusing on cleditor.  Removed this line and fixed the bug on both projects and charters templates.

26-Feb-2013 Iris Wu
#39 Fixed.  IE unable to use trim() on dropdown values.  Fixed by replacing trim() with replace(/ /g,'') to remove spaces when validating Project Details.
#40, 41 Fixed.  IE is unable to use jquery not selector within the selector text.  Changed it to $('#xxxxx').not('xxx') instead.

27-Feb-2013 Iris Wu
#44 Fixed.  Disabled Brand/TA Date/APN inputs on 'view only' mode.
#47 Fixed.  Save buttons and close project button will not show up on 'view only mode.

26-Mar-2013 Iris Wu
#72 Fixed. Now changing Vendor without selecting a new vendor prime stakeholder will trigger javascript prompt.
#74 Fixed. Now user groups with Read-Only permission will not be able to see any other selection choices on the summary tab.

27-Mar-2013 Iris Wu
#72 Fixed.  Now will force to always show Summary Tab before validating the form.

27-Mar-2013 Iris Wu
#76 Fixed.  IE issue.  Now when project detail is empty, prompt will appear and user will not be able to save the form.

29-May-2013 Iris Wu
#79 Added.  "Cancel" button is available on the project list under drop down action menu.  Users can cancel a project with this button, and re-open projects under admin panel.

30-May-2013 Iris Wu
#80 Fixed.  Now Draft projects will not show "Cancel" button .

31-May-2013 Iris Wu
#82 Fixed.  Now system message will include the project's name when cancelling a project.

31-May-2013 Iris Wu
#83 Fixed.  Now admin panel will be able to re-open MR projects.

31-May-2013 Iris Wu
#84 Fixed.  Now IE will be able to display the dropdown list for Core and Project Charter on the Admin page's Navigation menu.
#87 Fixed.  Now IE will be able to display the background color for Core and Project Charter when it is being selected.

22-July-2013 Iris Wu
#91 Enabled External DL to be able to close a project.

23-July-2013 Iris Wu
#92 Added "Brand Supported" checkboxes on Summary Tab
ALTER TABLE `project_charter_2`.`projects` ADD COLUMN `brand_supported` VARCHAR(200) NULL COMMENT 'Supported Brands' AFTER `brand`; 

03-Aug-2013 Iris Wu
#99 Modified.  Now the view only Device Spec tab will show the band names as well.

04-Dec-2013 Kenny Wong
#73   Fixed.  Vendors dropdown list is now sorted in alphabetical order.
#76   Fixed.  Submission date sorting is in the project list is now functional.   
#103  Fixed.  Project info for MRs is now being displayed in the Project List view. 
      Fixed.  Cloned MR project's submission date is now the date of cloning the project.
      Added.  Vendor module has been added. It's now able to add new vendors through this module.
      Fixed.  'Admin' dropdown menu has been removed as it's pointing to an undefined link /admin/admin.
      Fixed.  Disabled vendor will not be showing in the dropdown list in add new or update project page.
      Fixed.  It's now able to display the webservice icons at the admin login page.
#104  Fixed.  It's now able to search for keywords 'inactive' or 'active' to display active or inactive users.

04-Dec-2013 Kenny Wong
Query to add for SVN 83:
INSERT INTO `project_charter_2`.`modules` (`name`, `class`, `description`, `menu_alias`, `show_on_menu`, `query_string`, `css_class`, `parent_id`, `child_of`, `selectable`, `enabled`) VALUES ('vendors', 'vendors', 'Vendors Module', 'system_menu_vendors', '1', 'do=main', 'menu-item-vendors', '7', '1', '1', '1');

04-Dec-2013 Kenny Wong
#105   Fixed.  Vendor filtering is now preserved after sorting projects by header columns.

16-Dec-2013 Kenny Wong
#107   Fixed.  It's now able to display the vendor list with sorted order in add/edit project page.

19-Dec-2013 Iris Wu
+Added Schedule module
INSERT INTO `project_charter_2`.`modules_public` (`name`, `class`, `description`, `menu_alias`, `show_on_menu`, `forced`, `query_string`, `css_class`, `selectable`, `enabled`) VALUES ('schedule', 'schedule', 'Project Schedule', 'system_menu_schedule', '1', '1', 'do=main', 'menu-item-schedule', '1', '1');

+Added Schedule related fields table
CREATE TABLE `project_charter_2`.`info_schedule_fields`( `field_id` TINYINT(4) NOT NULL AUTO_INCREMENT, `type` VARCHAR(20) NOT NULL COMMENT 'Date, Text', `name` VARCHAR(200) NOT NULL COMMENT 'Display name of the field', `custom_order` SMALLINT(6) NOT NULL COMMENT 'order within the field type', `enabled` TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (`field_id`) ); 

+Added Project Schedule items table - store submitted data from the schedule update form
CREATE TABLE `project_charter_2`.`project_schedule_items`( `item_id` INT(10) NOT NULL AUTO_INCREMENT, `project_id` INT(10) NOT NULL, `transaction_id` INT(10) NOT NULL COMMENT 'multiple items can have same transaction_id', `field_id` TINYINT(4) NOT NULL COMMENT 'schedule item id', `value` TEXT NOT NULL COMMENT 'captured value', `date_added` DATETIME NOT NULL COMMENT 'date submitted', `user_id` INT(11) NOT NULL COMMENT 'user who submitted the value', PRIMARY KEY (`item_id`) ); 

#109 Added.  New button "Schedule" will display under Bulk Actions menu for each project in Project List view
#110 Added.  Only TS Device Lead or TS Program Manager can modify project schedule.
#111 Added.  Schedule form will not update if no dates changes and no comments entered
#112 Added.  Only enabled fields will be displayed on the Schedule update form.  Fields will be displayed according to custom_order.
#113 Added.  All date fields must use yyyy-mm-dd format
#114 Added.  each Phase's start date and end date must both be empty or both be entered under status update form.
#115 Added.  Will display all status update history in project schedule page
#116 Added.  Will only display fields with values entered under status update history table.
#117 Added.  status update history will show timestamp and user name
#118 Added.  Statistics will capture # of date changes for each date field
#119 Added.  Statistics will capture phase duration for each phase comparing the initial value and final value
#120 Added.  Statistics will capture # of days delayed for each date field by comparing initial value and final value
#121 Added.  Tutorial steps added.  edit and view-only mode will show different number of steps
#122 Added.  No one can modify project schedule for closed, draft, cancelled projects.

20-Dec-2013 Iris Wu
#123 Fixed.  IE was unabl eto use .trim() function in jquery.  switched to $.trim(...)
#124 Fixed.  Changed to "Please corect the following values"
#125 Fixed.  Fixed typo back to 'Days Extended"
#126 Changed.  Now Statistics table text are all centered
#127 Fixed.  Tutorials title changed back to 'Status Update'
#130 Fixed.  When tutorial start, it will always show the first tab.

20-Dec-2013 Iris Wu
Fixed validation issue.

30-Dec-2013 Iris Wu
#127 Fixed.  Tutorials title changed back to 'Status Update' for short version.
#128 Fixed.  Now TA phase will only have 'end date'
#129 Fixed.  Now tutorial will include details about statistics tab
#130 Fixed.  Now tutorial will point to correct tab according to the current step
#131 Fixed.  Now tutorial's first step will only show 'next' button.
#132 Fixed.  Now IE form will not submit twice.

12-Feb-2013 Kenny Wong
#187 Fixed. Model name, OEM name and Project Details, Expected TA Date, APN, Brand Scope and Brand Supported are now not editable in view only mode.
#188 Fixed. Model name, OEM name and Project Details, Expected TA Date, APN, Brand Scope and Brand Supported shouldn't be editable in edit mode with Summary Read Only access
#190 Added. Device lead will now have Read Only access for the Summary Tab in Edit Mode. They will have Write Access to the "Project Details" field only. Other users' permission will remain the same as before. However, device lead shouldn't have access to the project details field in view only mode
            Query to execute: (Settings read only access to summary tab and rw access for project details)
            UPDATE `project_charter_2`.`groups` SET `preferences` = '{\"projects\":{\"tier_access\":\"1,2,3,4,5\",\"follow_up\":true,\"show_all\":true,\"add\":true,\"delete\":true,\"close\":true,\"show_history\":true},\"tabs\":{\"Summary\":[true,\"RO\"],\"Device Specification\":[true,\"RW\"],\"Scope Matrix\":[true,\"RW\"],\"Design Package\":[true,\"RW\"],\"TRP\":[true,\"RW\"],\"Project Details\":[true,\"RW\"]}}' WHERE `group_id` = '5';

12-Feb-2013 Kenny Wong
#192 Fixed. It's now able to display the new line characters in the project details field for all browsers.
#193 Fixed. Fixed by adding a tag in the header template to prevent the IE browser from entering into compatibility mode.

13-Feb-2013 Kenny Wong
#196 Fixed. Submission date for MR projects is now correct.

24-Feb-2014 Iris Wu
#129 Fixed.  Now added tutorial for Statistics tab

#134 Added feature to define test scope in Schedule -> Status update tab
ALTER TABLE `project_charter_2`.`info_schedule_fields` ADD COLUMN `trp_phase_id` TINYINT(4) NULL COMMENT 'phase_id on trp database. this field can be empty' AFTER `enabled`; 
UPDATE `project_charter_2`.`info_schedule_fields` SET `trp_phase_id` = '1' WHERE `field_id` = '1'; 
UPDATE `project_charter_2`.`info_schedule_fields` SET `trp_phase_id` = '3' WHERE `field_id` = '2'; 
UPDATE `project_charter_2`.`info_schedule_fields` SET `trp_phase_id` = '5' WHERE `field_id` = '3'; 
UPDATE `project_charter_2`.`info_schedule_fields` SET `trp_phase_id` = '5' WHERE `field_id` = '4'; 
UPDATE `project_charter_2`.`info_schedule_fields` SET `trp_phase_id` = '5' WHERE `field_id` = '5'; 
UPDATE `project_charter_2`.`info_schedule_fields` SET `trp_phase_id` = '5' WHERE `field_id` = '6'; 

#137 Added Request WO feature.
# Added column 'WO_status', 'WO_comment', and 'WO_id' in project_schedule_items table to record WO status
ALTER TABLE `project_charter_2`.`project_schedule_items` ADD COLUMN `WO_status` TINYINT(1) NULL COMMENT '0=not request, 1=requested pending for approval, 2=approved' AFTER `user_id`; 
ALTER TABLE `project_charter_2`.`project_schedule_items` ADD COLUMN `WO_comment` TEXT NULL COMMENT 'WO comments' AFTER `WO_status`;
ALTER TABLE `project_charter_2`.`project_schedule_items` ADD COLUMN `WO_id` VARCHAR(30) NULL COMMENT 'WO#' AFTER `WO_comment`; 

# Added WO_request_recipients_user_id in config table.  this field holds all the users that will receive WO request emails
INSERT INTO `project_charter_2`.`configuration` (`configname`, `configvalue`, `configdescription`) VALUES ('WO_request_recipients_user_id', '77', 'user_id that will receive WO request emails.  use \",\" as delimeter');

# modified mail table to have cc and bcc recipients column as well
ALTER TABLE `project_charter_2`.`mails` CHANGE `mail_to` `mail_to` TEXT CHARSET utf8 COLLATE utf8_general_ci NULL COMMENT 'to recipients', ADD COLUMN `mail_cc` TEXT NULL COMMENT 'cc recipients' AFTER `mail_to`, ADD COLUMN `mail_bcc` TEXT NULL COMMENT 'bcc recipients' AFTER `mail_cc`;

# added alternate smtp mail server used for external domains
INSERT INTO `project_charter_2`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('mail_smtp_host_alternate', 'castle.clearnet.com', 'SMTP Host alternate (external domains)', '1'); 

#139 Added Approve WO feature.
# added WO_approved_price
ALTER TABLE `project_charter_2`.`project_schedule_items` ADD COLUMN `WO_approved_price` INT(11) NULL COMMENT 'The price being approved' AFTER `WO_id`; 

#143 Added TRP Price List feature.
# Added info_trp_pl to store price info
CREATE TABLE `project_charter_2`.`info_trp_pl`( `trp_ver_id` INT, `tier_id` TINYINT(1), `device_category` VARCHAR(50), `brand_id` TINYINT(4), `phase_id` VARCHAR(10), `tcg_subject_id` TINYINT(4), `value` INT(6) DEFAULT 0 ); 
ALTER TABLE `project_charter_2`.`info_trp_pl` ADD COLUMN `lab_id` INT NULL AFTER `tcg_subject_id`; 

#147 Added Add Custom WO feature.
# Added info_labs to store test labs info
CREATE TABLE `project_charter_2`.`info_labs`( `lab_id` INT NOT NULL, `name` VARCHAR(50) NOT NULL, `acronym` VARCHAR(10) NOT NULL, `preferences` TEXT, `enabled` TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (`lab_id`) ); 
ALTER TABLE `project_charter_2`.`info_labs` CHANGE `lab_id` `lab_id` INT(11) NOT NULL AUTO_INCREMENT; 
INSERT INTO `project_charter_2`.`info_labs` (`name`, `acronym`) VALUES ('Mobile Live', 'ML'); 
INSERT INTO `project_charter_2`.`info_labs` (`name`, `acronym`) VALUES ('Tech Mahindra', 'TM'); 

# Modify users_references table to add 'LAB' as one of the enum type
ALTER TABLE `project_charter_2`.`users_references` CHANGE `ref_type` `ref_type` ENUM('PM','VENDOR','LAB') CHARSET latin1 COLLATE latin1_swedish_ci NOT NULL; 

# add DL to the users references to link to labs
INSERT INTO `project_charter_2`.`users_references` (`ref_type`, `user_id`, `related_id`) VALUES ('LAB', '148', '2'); 
INSERT INTO `project_charter_2`.`users_references` (`ref_type`, `user_id`, `related_id`) VALUES ('LAB', '43', '2'); 
INSERT INTO `project_charter_2`.`users_references` (`ref_type`, `user_id`, `related_id`) VALUES ('LAB', '44', '1');

# added custom_wo item in info_schedule_fields
INSERT INTO `project_charter_2`.`info_schedule_fields` (`type`, `name`, `custom_order`) VALUES ('custom_wo', 'Custom Work Order', '1'); 

#149 Updated.  Now all users group will not show TRP tab
UPDATE groups SET preferences = REPLACE( preferences, '"TRP":[true,"RW"]', '"TRP":[false,"HIDE"]' ), preferences = REPLACE( preferences, '"TRP":[true,"RO"]', '"TRP":[false,"HIDE"]' ), preferences = REPLACE( preferences, '"TRP":[true,"HIDE"]', '"TRP":[false,"HIDE"]' ) WHERE preferences LIKE '%"TRP":[true,"RW"]%' OR preferences LIKE '%"TRP":[true,"RO"]%' OR preferences LIKE '%"TRP":[true,"HIDE"]%' ; 

#150 Added.  Now added a script in TRP tool to provide test scope for each TRP version according to user's selection
# Added table info_trp_scope to store trp scope data on local database.  this data is static, will not change once TRP is being released. so only have to input new TRP once when it was first released.  it will be done automatically by PC function that fetch for this data.
CREATE TABLE `project_charter_2`.`info_trp_scope`( `trp_ver_id` INT NOT NULL COMMENT 'TRP Tool version_id', `trp_ver_name` VARCHAR(50) NOT NULL COMMENT 'TRP Tool version display name', `device_category` TINYINT(1) NOT NULL COMMENT 'PC tool device category name', `tier_id` TINYINT(1) NOT NULL COMMENT 'PC tool tier id', `brand_id` TINYINT(4) NOT NULL COMMENT 'PC/TRP brand_id', `scope_data` TEXT NOT NULL COMMENT 'TRP scope data in json format' );

ALTER TABLE `project_charter_2`.`info_trp_scope` CHANGE `tier_id` `pc_tier_id` TINYINT(1) NOT NULL COMMENT 'PC tool tier id', ADD COLUMN `trp_tier_id` TINYINT(1) NOT NULL COMMENT 'TRP tool tier id' AFTER `pc_tier_id`; 

ALTER TABLE `project_charter_2`.`info_trp_scope` CHANGE `device_category` `device_category` VARCHAR(50) NOT NULL COMMENT 'PC tool device category name'; 

INSERT INTO `project_charter_2`.`configuration` (`configname`, `configvalue`, `configdescription`) VALUES ('external_url_trp_scope', 'http://localhost/trp/get_trp_array.php?key=kd98djel', 'get in-scope test area from TRP database'); 

#152 Modified.  Now each brand will have it's own TA date.
#154 Added Send Status Update email notificaiton feature.  
#preset recipients on configuration table
INSERT INTO `project_charter_2`.`configuration` (`configname`, `configvalue`, `configdescription`) VALUES ('status_update_recipients', 'jovan.mikarovski@telus.com;rick.thai@telus.com', 'default list of users that should always receive status update email notification'); 

#157 Modified.  Now history tab will display all transactions including all dates, comments, test scope, WO status/comment info.

#160 Modified.  Now statistics tab will show statistics for each brand's TA date

#173 Modified.  Now 'error page' will not display phone number info for contacting Administrator (can be triggered with debug_screen method)

#174 Added Cancel WO feature

#175 Fixed.  After login, the screen will redirect to the module provided from the link instead of always landing on the project list page.

#176,#177 Added WO Management feature

#179 Added Consumer field in Add/Edit Project form under summary tab.
ALTER TABLE `project_charter_2`.`projects` ADD COLUMN `consumer` VARCHAR(20) NULL COMMENT 'Consumer or M2M' AFTER `nda`; 

#180 All email notification trigger from schedule module will be send from the submitter who trigger this email, instead of from 'noreply'

#184 Modified.  Status update email should include all past history of the status updates, so recipients can trace on what was being changed.

#185 Modified.  Status update email shall not include test scope details.

#194 Modified.  Now price information will be displayed for each WO under schedule->WO tab and WO Management->WO summary list if user have access to TRP Price list info

#197 Modified.  Status update emails shall not display history transaction that is related to WO Request/Approve/Cancel.

26-Feb-2014 Iris
#187 Added Custom WO - Modification feature.  Now WO Manager can modify existing custom WO details.
#203 Added Custom WO - Cancel feature.  Now WO Manager can cancel an existing WO.
#208 Added Custom WO - History tab.  Now all history transactions will be displayed on the history tab.
#209 Added TRP Price List, WO Management Tool and WO Managers access control in admin panel->users form
#alter alias to take more characters
ALTER TABLE `project_charter_2`.`info_modules` CHANGE `alias` `alias` VARCHAR(50) CHARSET utf8 COLLATE utf8_general_ci NOT NULL; 
#insert work order management tool module
INSERT INTO `project_charter_2`.`info_modules` (`alias`, `name`, `description`, `enabled`) VALUES ('wo', 'Work Order Management Tool', 'Work Order Management Tool', '1'); 
#insert trp price list module
INSERT INTO `project_charter_2`.`info_modules` (`alias`, `name`, `description`, `enabled`) VALUES ('trp_price_list', 'TRP Price List', 'TRP Price List', '1'); 
#211 Fixed.  Now the To email addresses will be in the To field instead of Bcc field.

27-Feb-2014 Iris Wu
#166 Fixed.  Now request new password link will send email to user.  user can follow the link to reset password.
#168 Fixed.  Now cloning a project will not send out email notification.
#169 Fixed.  Now adding new project will send email to stakeholders: PD-A, PD-R, TS Program Manager
#198 Fixed.  Now tool will now allow start date to be earlier than end date on FF and IE.
#202 Fixed.  Now NFC-DEVICE will not wrap to the next line on IE.
#205 Fixed.  Now the activities comment field names will not take up all the space and push textboxes to the right side of hte table on IE.
#206 Fixed.  Now will display the release version name for LAUNCH and MRs
#207 Fixed.  Now when phase WO status is pending or approve, user will not be able to modify the phase information on FF and IE.
#210 Fixed.  Now status update email will show multi-brand TA dates properly.
#213 Fixed.  Now all email notifications will push emails to mail table in database properly with to/cc/bcc fields
#214 Fixed.  Now when user click on 'forgot password' in admin panel login, the email notification will use a link that redirects user back to the normal login page instead of admin login page.  

03-Mar-2014 Iris Wu
#146 Added.  Now WO Management page can generate Raw reports for all WOs
#219 Fixed.  Now even when there is no test area selected, the WO will still generate properly under WO Management page.
#221 Fixed.  Now Related project list will not select the last item by default.
#222 Added. SIM Version selection when approve WO under Schedule
CREATE TABLE `project_charter_2`.`info_sims`( `sim_id` INT NOT NULL AUTO_INCREMENT, `name` VARCHAR(50) NOT NULL, `custom_order` INT, `enabled` TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (`sim_id`) ); 
INSERT INTO `project_charter_2`.`info_sims` (`name`, `custom_order`) VALUES ('V1', '1'); 
INSERT INTO `project_charter_2`.`info_sims` (`name`, `custom_order`) VALUES ('V2', '2'); 
INSERT INTO `project_charter_2`.`info_sims` (`name`, `custom_order`) VALUES ('V3', '3'); 
INSERT INTO `project_charter_2`.`info_sims` (`name`, `custom_order`) VALUES ('V3.5', '4'); 
#224 Fixed.  now custom WO ID will increment correctly after 2.
#225 Fixed.  Now the green bar is longer, so it will display the full text of the WO#.
#226 Fixed.  now the price category will show correctly when it is not a regression test scope.
#227 Fixed.  Modified both frontpage and admin panel to disable compatibility mode.
#229 Fixed.  Now Data Only projects will follow the normal Tier price.  Full=Full-DO, PT-Vas=PT-DO.

03-Mar-2014 Iris Wu
#177 Fixed.  Pagination will work now in WO management page with all filtering and sorting combined.
#179 Fixed.  Now new project form will also have 'consumer' field.
#210 Fixed.  Now TA date will display on the update schedule list on Status update email.
#223 Fixed.  Now Custom WO will also display the lab lead's name under 'Device Lead' column.
#228, #230 Fixed.  Now admin->user's form will be able to link "Device Leads" to a Lab.
#233 Fixed.  Now able to modify older version of TRP Price List.
#234 Fixed.  Now able to click on 'home' link in TRP Price List page.

04-Mar-2014 Iris Wu
#215 Fixed.  Now tutorial covers all features on Schedule page
#216 Fixed.  Now tutorial covers all features on TRP Price List view/edit pages
#217 Fixed.  Now tutorial covers all features on WO Management tool's project list page
#218 Fixed.  Now tutorial covers all features on WO Management Custom Work Order Form
#220 Fixed.  Now user can search for 'custom work order' in WO Management Tool's project list page
#231 Fixed.  Now have a fixed width for the actions column to give bigger space for the button.  however, if user resize to a smaller browser width, icon will still wrap to next line.
#232 Fixed.  Now only super admin can grant access to administrative modules, admin access, work order manager, and assign user as 'super administrator'
ALTER TABLE `project_charter_2`.`info_modules` ADD COLUMN `super_admin` TINYINT(1) DEFAULT 0 NULL COMMENT 'need super admin to grant access to this module?' AFTER `enabled`; 
UPDATE `project_charter_2`.`info_modules` SET `super_admin` = '1' WHERE `module_id` = '6'; 
UPDATE `project_charter_2`.`info_modules` SET `super_admin` = '1' WHERE `module_id` = '7'; 

10-Mar-2014 Iris Wu
#165 Modified.  Now status update and WO comments boxes can enter rich text format.
#215 Fixed.  Now tutorial works for chrome/FF/IE.  Also added 'scroll to element' animation during the tutorial.
#236 Added.  Now user can select all/clear all checkboxes for the email recipients check boxes for status update.
#237 Added.  Now added notification module to control email notification recipients list.
#Added table to store all system preset mail recipients
CREATE TABLE `project_charter_2`.`info_mail_recipients`( `recipient_id` INT NOT NULL AUTO_INCREMENT, `email_type` VARCHAR(50) NOT NULL COMMENT 'type of email notification', `user_id` INT NOT NULL DEFAULT 0 COMMENT '0=not system user', `email` VARCHAR(300) COMMENT 'required if user_id==0', `firstname` VARCHAR(100) COMMENT 'required if user_id==0', `lastname` VARCHAR(100) COMMENT 'required if user_id==0', `enabled` TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (`recipient_id`) ); 
ALTER TABLE `project_charter_2`.`info_mail_recipients` ADD COLUMN `recipient_field_type` ENUM('to','cc','bcc') DEFAULT 'bcc' NOT NULL COMMENT 'to, cc, bcc?' AFTER `email_type`; 
DELETE FROM `project_charter_2`.`configuration` WHERE `configname` = 'status_update_recipients'; 
#239 Modified.  Now Project Vendor will be preset as recipient in "To" field for status update emails.
#240 Modified.  Now PD Realization Prime will be preset as recipient in "Cc" field for status update emails.
#241 Modified.  Now all other stakeholders will be preset as recipients in "Bcc" field for status update emails.
#243 Fixed.  Now Project Window days will round to integer value.
#244 Fixed.  Now custom project with '-1' project ID will show 'Custom WO' under Project ID column in WO excel file.
#245 Added.  Added "Cancelled" project filter in WO Management page.
#246 Modified.  Now all email notificatoin recipients preset in Admin Panel->Notification will show up under Status Update->Email recipients list.

10-Mar-2014 Kenny Wong
#249 Added.  Adding two fields to PC under NFC. (NFC Fireware Version and NFC Controller Chip Model Name)
Queries to add:
INSERT INTO `categories_items` (`category_id`, `item_name`, `item_order`, `description`, `properties`, `tiers`, `platforms`) VALUES ('112', 'NFC Firmware Version', '19', 'v7.21A, v8.06A, C3_1_17_SP, etc.', '{\"col_1\":{\"var_type\":\"textbox\",\"source\":\"\",\"class\":\"items-calculate\"},\"col_2\":{\"var_type\":\"text\",\"source\":\"\"}}' , '63' , '255'); 
INSERT INTO `categories_items` (`category_id`, `item_name`, `item_order`, `description`, `properties`, `tiers`, `platforms`) VALUES ('112', 'NFC Controller Chip Model Name', '20', 'MicroRead, NXP - PN544/C3, PN65NET1, etc.', '{\"col_1\":{\"var_type\":\"textbox\",\"source\":\"\",\"class\":\"items-calculate\"},\"col_2\":{\"var_type\":\"text\",\"source\":\"\"}}', '63', '255');

11-Mar-2014 Iris Wu
#102 Fixed.  user must provide comment to modify existing custom WO.
#210 Fixed.  Now TA dates will display on status update email notification.
#243 Fixed.  Rounded TA days values to integer.
#247 Fixed.  total to/cc/bcc values for email notification in admin panel front page is now correct.
#248 Fixed.  Now uncheck all recipients will no longer trigger email on saving status update
#251 Fixed.  Removed extra space below WO comments in custom WO page.
#253 Fixed.  all tutorial typos fixed and modified with suggsted text.
#254 Fixed.  removed all 'delete' buttons in admin panel->email notification page
#256 Fixed.  now able to update email recipient entry to 'invalid'.
#257 fixed.  now will display email recipient in grey color if it is inactive.
#258 fixed.  if device lead has not be specified yet for the project, then status update email recipient selection will not show DL as one of the stakeholder under CC list.  
#260 Fixed.  now WO raw data excel also show 'WO Details' column.
#261 Fixed.  Now WO raw data excel will remove all html tags.  Will replace all <br/> and <div> tags with newline character.

12-Mar-2014 Iris Wu
#243 Fixed.  Now project window round to nearest integer in statistics tab.
#251 Fixed.  Now added extra line break after previous comments text above the WO comment box.
#262-267 Fixed.  Now brand names displayed by the 'display_name' instead of the text key name
#268 Fixed.  Now WO comments will not display '&nbsp;' in excel file.  it will be replaced with a space.
#269 Fixed.  Now '\r\n' will be replaced with a new line character in WO raw data excel.

12-Mar-2014 Iris Wu
#253 Modified.  Changed tutorial wordings according to Kenny's suggestions.
#271 Fixed.  Now Primary Brand drop down list will also display the 'display_name' of the brands instead of the text id on database

12-Mar-2014 Iris Wu
#253 Fixed.  Changed wording "it's" to "its" in tutorial steps under TRP Pricing page.

13-Mar-2014 Iris Wu
#272 Fixed.  Now status update tab will be selected by default.
#273 Modified.  Now mail table's body column use mediumtext field
ALTER TABLE `project_charter_2`.`mails` CHANGE `mail_body` `mail_body` MEDIUMTEXT NULL; 
#274 Fixed.  Now when there are no WO to display, the table will display "Sorry, there are no work orders to display"

21-Mar-2014 Iris Wu
#275 Added.  Now user can clone TRP Price List from another TRP version, or from one tab to the other.
#276 Fixed.  Now Custom Work Order email notification will not include price information.
#277 Added.  Now WO Manager+TRP Price List Manager can key in invoice price and date information for each approved work order.
CREATE TABLE `project_charter_2`.`wo_invoices`( `wo_invoice_id` INT NOT NULL AUTO_INCREMENT, `WO_id` VARCHAR(30) NOT NULL, `invoice_price` INT NOT NULL, `invoice_year` TINYINT(4) NOT NULL, `invoice_month` TINYINT(2) NOT NULL, `date_added` DATETIME NOT NULL, `date_modified` DATETIME, `added_by` INT NOT NULL COMMENT 'User ID', `modified_by` INT COMMENT 'User ID', PRIMARY KEY (`wo_invoice_id`) ); 
#278 Added.  Now admin manager can add in email notification recipients for 'Project Creation'
#279 Added.  Now user can filter by only showing 'open' projects
#280 Fixed.  Now Custom Work order ID can increment over 10.
#281 Fixed.  Now default sorting will sort by WO# by the last numeric value.

27-Mar-2014 Iris Wu
#271 Fixed.  Now Admin group users will be able to view all projects
UPDATE `project_charter_2`.`groups` SET `preferences` = '{\"projects\":{\"tier_access\":\"1,2,3,4,5,6\",\"show_all\":true,\"follow_up\":true,\"add\":true,\"delete\":true,\"close\":true},\"tabs\":{\"Summary\":[true,\"RW\"],\"Device Specification\":[true,\"RW\"],\"Scope Matrix\":[true,\"RW\"],\"Design Package\":[true,\"RW\"],\"TRP\":[false,\"HIDE\"]}}' WHERE `group_id` = '14'; 
#284 Fixed.  Now tool will only send Project Creation email notification after project got out of draft mode.
#285 Modified.  Now all email notification will not say 'TELUS Online Project Chater:' on the subject line.
#286 Modified.  Now status update email will not include tool's URL.
#287 Modified.  Now Status update email will put status update history table at the bottom of the email.
#288 Modified.  removed grey text disclamer in status update email notification.
#289 Modified.  now users will only be able to clone a project when the parent and all children MR are closed.
#290 Modified.  Stakeholders will not show up in the project edit form if stakeholder's user account has been disabled.
#291 Modified.  now user can be more than 1 type of stakeholder
ALTER TABLE `project_charter_2`.`users` CHANGE `stakeholder_id` `stakeholder_id` VARCHAR(200) NULL COMMENT 'Stakeholder ID / Label, comma delimiter'; 
#292 Modified.  now added some group users to be in Bcc list for status update email notification.
#293 Added.  Now the tool will memorize the last used email recipient list from last status update being sent.
INSERT INTO `project_charter_2`.`info_schedule_fields` (`type`, `name`, `custom_order`) VALUES ('email_recipients', 'Email Recipients List', '1'); 
#294 Modified.  Now status update email notification will include the stage of the project (Planning, VR, V1, V2...,closure)
#296 Modified.  Now only device lead and internal TS users will be able to see the 'schedule' button in project list page.
UPDATE `project_charter_2`.`groups` SET `preferences` = '{\"projects\":{\"tier_access\":\"1,2,3,4,5,6\",\"show_all\":true,\"follow_up\":true,\"add\":true,\"delete\":true,\"close\":true,\"show_history\":true,\"schedule\":true},\"tabs\":{\"Summary\":[true,\"RW\"],\"Device Specification\":[true,\"RW\"],\"Scope Matrix\":[true,\"RW\"],\"Design Package\":[true,\"RW\"],\"TRP\":[false,\"HIDE\"]}}' WHERE `group_id` = '1'; 
UPDATE `project_charter_2`.`groups` SET `preferences` = '{\"projects\":{\"tier_access\":\"1,2,3,4,5\",\"follow_up\":true,\"show_all\":true,\"add\":true,\"delete\":true,\"close\":true,\"show_history\":true,\"schedule\":true},\"tabs\":{\"Summary\":[true,\"RO\"],\"Device Specification\":[true,\"RW\"],\"Scope Matrix\":[true,\"RW\"],\"Design Package\":[true,\"RW\"],\"TRP\":[true,\"RW\"],\"Project Details\":[true,\"RW\"]}}' WHERE `group_id` = '5'; 
UPDATE `project_charter_2`.`groups` SET `preferences` = '{\"projects\":{\"tier_access\":\"1,2,3,4,5,6\",\"follow_up\":false,\"show_all\":true,\"add\":false,\"delete\":true,\"close\":true,\"schedule\":true},\"tabs\":{\"Summary\":[true,\"RW\"],\"Device Specification\":[true,\"RW\"],\"Scope Matrix\":[true,\"RW\"],\"Design Package\":[true,\"RW\"],\"TRP\":[false,\"HIDE\"]}}' WHERE `group_id` = '11'; 
UPDATE `project_charter_2`.`groups` SET `preferences` = '{\"projects\":{\"tier_access\":\"1,2,3,4,5,6\",\"show_all\":true,\"follow_up\":true,\"add\":true,\"delete\":true,\"close\":true,\"schedule\":true},\"tabs\":{\"Summary\":[true,\"RW\"],\"Device Specification\":[true,\"RW\"],\"Scope Matrix\":[true,\"RW\"],\"Design Package\":[true,\"RW\"],\"TRP\":[false,\"HIDE\"]}}' WHERE `group_id` = '14'; 
UPDATE `project_charter_2`.`groups` SET `preferences` = '{\"projects\":{\"tier_access\":\"1,2,3,4,5\",\"follow_up\":false,\"show_all\":true,\"add\":false,\"delete\":false,\"close\":true,\"schedule\":true},\"tabs\":{\"Summary\":[true,\"RW\"],\"Device Specification\":[true,\"RW\"],\"Scope Matrix\":[true,\"RW\"],\"Design Package\":[true,\"RW\"],\"TRP\":[false,\"HIDE\"]}}' WHERE `group_id` = '18'; 
UPDATE `project_charter_2`.`groups` SET `preferences` = '{\"projects\":{\"tier_access\":\"1,2,3,4,5\",\"follow_up\":false,\"show_all\":true,\"add\":false,\"delete\":false,\"close\":false,\"schedule\":true},\"tabs\":{\"Summary\":[true,\"RW\"],\"Device Specification\":[true,\"RW\"],\"Scope Matrix\":[true,\"RW\"],\"Design Package\":[true,\"RW\"],\"TRP\":[false,\"HIDE\"]}}' WHERE `group_id` = '21'; 

31-Mar-2014 Iris Wu
#275 Fixed.  Now the cloning feature will not clone trp subject that are not inscope on the targeted version of trp price list.
#277 Fixed.  Now the year field will take int(4) instead of tinyint(4).
ALTER TABLE `project_charter_2`.`wo_invoices` CHANGE `invoice_year` `invoice_year` INT(4) NOT NULL; 
#279 Fixed.  Now added more room for the text.  checkbox will not wrap to next line unless the browser width resized to a very small width.
#295 Modified.  Now the test scope selection will be avaiable on the WO tab instead of status update tab.
#297 Fixed.  Now using keyword search on WO Management tool will not trigger sql error.
#298 Fixed.  Now Custom WO start/end date can be a same date.

31-Mar-2014 Iris Wu
#277 Fixed.  Now can enter decimal value for price, and month must be between 01-12.
#295 Fixed.  modified text font for 'price category' information.  and added extra width for the test area information.
#299 Fixed.  Now will not show 'TRP version' and 'Primary brand' in the read-only section of the WO draft, if the WO has not been requested yet.

01-Apr-2014 Iris Wu
#277 Fixed.  Now can enter decimal value for price.
ALTER TABLE `project_charter_2`.`wo_invoices` CHANGE `invoice_price` `invoice_price` FLOAT(11) NOT NULL;
#277 Fixed.  Now able to 'cancel' when the prompt asking for invoice date
#300 Fixed.  Now there will be a proper system message after updating the invoice price and date info for a WO.

01-Apr-2014 Iris Wu
#301 Added.  Now project list will display device lead name
#302 Fixed.  Now search button will memorize 'open projects only' checkbox status
#303 Modified.  Now search box will be able to search by multiple words to match columns ' vendor, project name, model, tier, device lead'

01-Apr-2014 Iris Wu
#304 Fixed.  Now able to edit project.

03-Apr-2014 Iris Wu
#305 Fixed.  Now trp_ver_name will be correct on the info_trp_scope table when fetching for test scope from TRP Online Tool
#307 fixed.  Now the first WO Request will be able to display the selected test areas, primary brand, and TRP version on the email notification body
#308 Fixed.  Now the WO information table, each row end with correct TR closing tag
#310 Fixed.  Now RO request email notification will display correct brand name for PC Mobile and Public Mobile.
#311 Fixed.  Now even when a WO is attached to a device lead without a lab, it will peacefully display the screen, but without pricing information and no lab acronym on the WO#

03-Apr-2014 Iris Wu
#312 Fixed.  Now external server will be able to see the selected test area names on WO request/approve/cancel emails

03-Apr-2014 Iris Wu
#314 Fixed.  Now MR Device Lead will not follow parent's device lead name on Project List view.

04-Apr-2014 Iris Wu
#316 Fixed.  Now Device lab user will be able to load project list
#317 Fixed.  Now Device lab user will be able to load edit project page.

14-Apr-2014 Iris Wu
#319 Fixed.  Now the Request WO module will look for the correct primary brand value when saving the selected test scope.

15-Apr-2014 Iris Wu
#320 Fixed.  Now under WO Tab, Test Areas checkboxes will not be checked by default.  it will only be checked if the scope was previously defined. (Requested, and then cancelled)

16-Apr-2014 Iris Wu
#310 Fixed.  Now email notification for Request/Approve/Cancel WO will display correct primary brand name.  Also show correct primary brand name under Schedule->WO Tab-> WO draft details.
#321 Fixed. Now all users groups with project->add=true will be able to control user's access

17-Apr-2014 Iris Wu
#322 Modified.  Now WO email will send to external lab managers as well
UPDATE `project_charter_2`.`info_labs` SET `preferences` = '{\"wo_managers\":\"52\"}' WHERE `lab_id` = '1';
UPDATE `project_charter_2`.`info_labs` SET `preferences` = '{\"wo_managers\":\"50\"}' WHERE `lab_id` = '2';
#326 Modified.  Now project creation email notification will only be sent to the preset list created in admin panel.  will no longer send to project stakeholders

21-Apr-2014 Iris Wu
#330 Fixed.  Now force IE to use IE9 standard or lower.  bootbox still works for IE9 and lower versions.
#331 Fixed.  Now FF can copy and paste from Word document to a textbox without adding extra font style tags.
#332 Modified.  Now changed the textfield to textarea instead.  which can take more characters in IE/Chrome/FF.

22-Apr-2014 Iris Wu
#324 Added.  Now there is a "Issue Verification" item to check/uncheck under scope of testing in WO tab.
#335 Added.  Now there is a "Issue Verification" price item under each lab in TRP Price List where WO Manager can define a price for issue verification.
#338 Fixed.  Now WO tab->Scope of testing will only show in-scope test areas for the selected project tier.

23-Apr-2014 Iris Wu
#324 Fixed. Now Issue verification price will also be included in WO Management Tool
#335 Fixed. Now older TRP version will use correct Issue Verification price. 
#337 Fixed. Now FF will not allow to send Status Update if nothing has been changed in the status update form.

23-Apr-2014 Iris Wu
#323 Modified.  Now there must be a DL selected for the project before closing the project.
#325 Added.  Now the 'Save Date' button will only save the start/end date values.  Will not send out email notification
#336 Added.  Now WO draft and WO email notifications will include project's model name.

25-Apr-2014 Iris Wu
#350 Fixed.  Now backslash in Others fields will be removed.
#354 Added.  Now Custom WO form will allow to add more recipients emails
#356 Added.  Now Custom WO form will have "Project Coordination" item with project ID=-2
#357 Added.  Now Excel Raw will show "Project Coordination" items under project ID
#358 Added.  Now WO ID format for Project Coordination will be ML-PC-C-1
#360 Modified.  Added extra width and height for the text fields in Status Update form.

28-Apr-2014 Iris Wu
#361 Fixed.  Now date used in the body of the Status update email will be 'today's date'
#362 Fixed.  Now copy and pasting Word document text into FF form will not add extra slashes, which will break the formatting tags.

30-Apr-2014 Iris Wu
#365 Added.  Now Status Update email will include vendor name in email subject line and body
#366 Added.  Now Status Update email will include the project stage in email subject line and body

01-May-2014 Iris Wu
#333 Fixed.  Now new project and edit project form's "Project Details" box will not display extra font tags info in UI level in FF.
#363 Fixed.  Now the code will try to remove newline characters for all status update text comments.

02-May-2014 Iris Wu
#333,#363,#368 Fixed.  Now will replace \r\n with a space instead of empty string "".  This will keep spacing in word document strings.  Also removed <o:p></o:p>.  Also if magic quote is on, then it will remove backslash from the comment.

06-May-2014 Iris Wu
#373 Fixed.  Now users that have no write access to the Projects Details field will not wipe out the data when saving the project.

07-May-2014 Iris Wu
#367 Added.  Added Generate Schedule Raw Data button to generate excel report with all transactions for the schedule fields for all projects
#369 Added.  Added "Schedule Overview" page.  It will display all WO in 'approved' and 'pending' mode. only show past WOs within the past 30 days.

07-May-2014 Iris Wu
#375 Fixed.  Now save date button will only appear if user is allow to update the status update tab
#376 Fixed.  Now shows "Upcoming" as one word
#377 Fixed.  Now added extra width to the column to display Public Mobile in one line
#378 Modified.  Now bolded the brand names in test scope column
#379 Fixed.  Now Issue Verification will show up on the Test Scope column if it is in-scope
#380 Fixed.  Now the script will not add extra newline at the end of the test scope selection string.

26-May-2014 Iris Wu
#381 Fixed.  Now when all parent and children MR are in closed or cancelled status, clone button will be available under parent project

28-May-2014 Iris Wu
#382 Fixed.  Now all project window counter will exclude weekends (sat, sun).

29-May-2014 Iris Wu
#383 Modified.  Now query speed improved on WO Management Tool page.
#384 Modified.  Now View/Edit project page loading speed improved.

23-Jun-2014 Iris Wu
#385 Fixed.  Now when user click on "forgot password" when username is empty or invalid, system will not generate any email.  will prompt user about the problem.
#386 Fixed.  Now when DL clear out a date from the Status Update tab, the Status Update progress will not show 'completed' even though the phase date is empty.

23-Jun-2014 Iris Wu
#387 Fixed.  Now 'send email' button will turn back to 'send email' instead of 'email sent' after loading.

24-Jun-2014 Iris Wu
#388 Modified.  Now after editing invoice price on an WO, the landing page will be back to the same page with same pagination page, filtering, and search term.

26-Jun-2014 Iris Wu
#389 Modified, now new project email notification will include project stage information (launch/MR#)
#390 Modified, now Schedule Overview will show all Schedule items even without an approved or requested WO
#391 Fixed, now Schedule Overview "In-Progress" tab will show items ending "today"

02-Jul-2014 Iris Wu
#392 Fixed.  Now 'save date' button will be able to save when user only removed TA date value.

09-Jul-2014 Iris Wu
#393 Added.  Now user can login with google account.
#394 Added. Now user can link their google account to their user account with one-time setup.
ALTER TABLE `project_charter_2`.`users` ADD COLUMN `google_id` VARCHAR(32) NULL COMMENT 'Google Account ID md5' AFTER `ldap_id`, CHANGE `secretword` `secretword` VARCHAR(32) CHARSET utf8 COLLATE utf8_general_ci NOT NULL; 
#395 Modified.  If user login with Google Account, system should not prompt user to update password.
#396 Added.  Now user can login to admin panel with google account.
#397 Added.  If user haven't link their google account to PC account, they can do it at admin panel login page.
#398 Modified.  Admin panel should not force user to update password.
#399 Modified.  Now tool will ask user to udpate password if password expired.
UPDATE `project_charter_2`.`configuration` SET `configvalue` = '30' WHERE `configname` = 'users_pass_expiry';
#400 Added.  Now can store Google project client ID in configuration table under "google_client_id" row.
INSERT INTO `project_charter_2`.`configuration` (`configname`, `configvalue`, `configdescription`) VALUES ('google_client_id', '330348330291-30tca7ap3j0lokc3oclpp6g3g7di3lmp.apps.googleusercontent.com', 'Google Login.  Project Client ID'); 

09-Jul-2014 Iris Wu
#401 Fixed.  Now after Edit Invoice, the return page will use the same column sorting as previous page.

14-Jul-2014 Iris Wu
#402 Fixed.  Added a note on UI to ask user to turn on 'protected mode' in IE setting.  Google Sign-In need to use protected mode.
#403 Fixed.  Now Firefox will not require user to fill in hidden field on the login form.

15-Jul-2014 Iris Wu
#399 Fixed. 1.Must type in password to save profile.  2.Will ask for password change on first login after expiry limit.
#404 Fixed.  Now un-link google account button will not log-in the user.
#405 Fixed.  Now un-link google account button works on IE.

16-Jul-2014 Iris Wu
#407, 408 Modified.  Now user can cancel the 'one-time link account' process with "Project Charter Login" button when user trying to setup google account for the first time.

17-Jul-2014 Iris Wu
#397 Fixed.  now IE will not cache on ajax calls.

17-Jul-2014 Iris Wu
#409,410 Fixed.  added instruction for users to follow on how to enable cookies on IE to enable google login.

18-Jul-2014 Iris Wu
#411, 412 Modified.  Now google+ signin will only ask for "to know who you are from google" permission.  no other social stuff.

18-Jul-2014 Iris Wu
#413, 414 Modified. Now google+ signin will not store any cookies on client browser.  UI will not show note to instruct IE user to allow cookies for this purpose.

31-Jul-2014 Kenny Wong
#415 Added. Created new tab "Performance" in project schedule page.
#416 Added. Added new access permission check box "Performance" in edit user page. Required super admin to modify this field.
#417 Added. Added "Info" button to display the rating scale.
#418 Added. The performance score info is displayed at the bottom of the performance survey table.
#419 Added. Each user will have his/her own performance score for each project.
#420 Added. N/A items will not be counted towards the total score.
#421 Added. Others evaluation will be displayed at the bottom with read only access.
#422 Added. Average score will be displayed if there are more than one user to submit the survey.

#Query to be executed
INSERT INTO `project_charter_2`.`info_modules` (`alias`, `name`, `description`, `enabled`, `super_admin`) VALUES ('performance', 'Performance Survey', 'Performance Survey', '1', '1'); 

#Info performance table
CREATE TABLE `info_performance` (
  `field_id` tinyint(4) NOT NULL AUTO_INCREMENT,
  `name` varchar(200) CHARACTER SET latin1 NOT NULL COMMENT 'Display name of the field',
  `custom_order` smallint(6) NOT NULL COMMENT 'Order within the field type',
  `enabled` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`field_id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8

#Sample KPI values
INSERT INTO `project_charter_2`.`info_performance` (`name`, `custom_order`) VALUES ('KPI 1', '1'); 
INSERT INTO `project_charter_2`.`info_performance` (`name`, `custom_order`) VALUES ('KPI 2', '2'); 
INSERT INTO `project_charter_2`.`info_performance` (`name`, `custom_order`) VALUES ('KPI 3', '3'); 
INSERT INTO `project_charter_2`.`info_performance` (`name`, `custom_order`) VALUES ('KPI 4', '4'); 
INSERT INTO `project_charter_2`.`info_performance` (`name`, `custom_order`) VALUES ('KPI 5', '5'); 

#Project performance table to store the project performance values and comments for each user
CREATE TABLE `projects_performance` (
  `performance_id` int(10) NOT NULL AUTO_INCREMENT COMMENT 'Auto ID',
  `project_id` int(10) NOT NULL COMMENT 'Project ID',
  `value` text NOT NULL COMMENT 'Captured value',
  `comment` text NOT NULL COMMENT 'Captured comments',
  `date_added` datetime NOT NULL COMMENT 'Date submitted',
  `user_id` int(11) NOT NULL COMMENT 'User who submitted the value',
  `score` decimal(10,0) DEFAULT NULL COMMENT 'Project score out of 100',
  KEY `item_id` (`performance_id`)
) ENGINE=MyISAM AUTO_INCREMENT=13 DEFAULT CHARSET=utf8

01-Aug-2014 Iris
#432,433 Added.  Now we can use 'google_login_enabled' value in configuration table to control google login on/off
INSERT INTO `project_charter_2`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('google_login_enabled', '0', '0=google login off, 1=google login on', '1'); 

01-Aug-2014 Kenny
#423 Added. Added timestamp and updated by on top of the performance score.
#424 Fixed. Performance comment field will now be able to handle HTML tag <br>.
#425 Fixed. Performance comment field will now be able to handle special charactesr in both magic_quote on or off mode.
#426 Fixed. Performance score will display undetermined if no score available. Total # of N/A and unsubmitted items will also be displayed.
#427 Modified. Performance score's wordings have been changed. Average score is now bolded with the total number of submissions.
#428 Fixed. The submit button will now be disabled by default until you select a radio button or enter some text (in update mode) in the performance comments field.
#429 Modified. Moved logic code to class.schedule.php
#430 Modified. Changed wordings. The name will now be displayed under the performance table instead.

01-Aug-2014 Kenny
#423 Fixed. Performance score. Correct timestamps will now be displayed for the corresponding users.

01-Aug-2014 Kenny
#426 Modified. Performance score. Change wording from "unsubmitted" to "incomplete".
#427 Modified. The average performance average score will now be displayed for the current user only.

25-Aug-2014 Iris
#438 Fixed.  Now vendor form will not show modules that needs super_admin access
#439 Fixed.  Now only Project Charter module will show 'tier' checkboxes
#440 Added.  Now when user select any tier checkboxes, the form will automatically check mark Project Charter module.
#441,442 Modified.  Added extra instruction on screen to teach user how to import.  they forgot to click 'submit' after submitting the excel template.
#443 Modified.  Now import feature will allow comma or slash to separate multi-select options
#444 Modified.  Now import feature will map "N/A" to appropriate selection such as 'Not applicable' or 'Not supported' for most of the fields
$445 Fixed.  Now import feature also works in IE.

12-Sept-2014 Iris
#446 Added.  Now Project Summary will have a field to link to As-Built Project
INSERT INTO `project_charter_2`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('external_asbuilt_projects', 'http://209.29.243.197/asbuilt_score/get_all_projects_array.php?key=kd98djel', 'get all asbuilt projects', '1'); 
ALTER TABLE `project_charter_2`.`projects` ADD COLUMN `asbuilt_project_id` INT NULL COMMENT 'users can link projects to asbuilt database' AFTER `release_id`; 
UPDATE `project_charter_2`.`groups` SET `preferences` = '{\"projects\":{\"tier_access\":\"1,2,3,4,5\",\"follow_up\":true,\"show_all\":true,\"add\":true,\"delete\":true,\"close\":true,\"show_history\":true,\"schedule\":true},\"tabs\":{\"Summary\":[true,\"RO\"],\"Device Specification\":[true,\"RW\"],\"Scope Matrix\":[true,\"RW\"],\"Design Package\":[true,\"RW\"],\"TRP\":[true,\"RW\"],\"Project Details\":[true,\"RW\"],\"Asbuilt Project\":[true,\"RW\"],\"Vendor Prime\":[true,\"RW\"]}}' WHERE `group_id` = '5'; 
#447 Modified.  Now Status Update will show Commercial name intead of Project Name
#448 Added.  Schedule page will now show the Commercial name if project is linked to an As-Built project
#449 Modified.  DL will not be able to send out status update without linking to an as-built project for all MRs.
#450 Modified.  All empty fields in Device Specs tab will be highlighted in red.
#451 Modified.  Now DL will be able to modify the project's Vendor Prime stakeholder selection.

16-Sept-2014 Iris
#450 Fixed.  fields set incorrectly as 'text' instead of 'textbox' on database.  Now fixed field 'WiFi version supported' to be 'textbox' field.
UPDATE `project_charter_2`.`categories_items` SET `properties` = '{\"col_1\":{\"var_type\":\"textbox\",\"source\":\"\",\"class\":\"items-calculate\"},\"col_2\":{\"var_type\":\"text\",\"source\":\"\"}}' WHERE `item_id` = '1067';
#452 Fixed.  Now changing from "NEW" to "Maintenance LOAD" and vice versa will hide and show As-Built Project field accordingly in MR projects.
#453 Fixed.  Now use 'project' instead of 'Project' in warning text.
#454 Fixed.  Now use 'edit "Project Summary"'
#455 Modified.  Now project will be sorted by date field in descending order by default in project list page.

16-Sept-2014 Iris
#453,454 Modified.  Changed warning wording according to Kenny's suggestion. "Please go to "Project Summary" and select an As-built project."

30-Sept-2014 Iris
#374 modified.  now Vendor name can contain space.

17-Oct-2014 Iris
#459 Added.  Added a button to generate schedule compression statistics
#460 Added.  Added a button to generate schedule changes statistics

20-Oct-2014 Iris
#461 Added.  Now DL can mark the project as 'cancelled' in schedule page under 'schedule date' table.  Status Update email will indicate project status as "Cancelled" if this box is checked.

30-Oct-2014 Iris
#462 Added single login feature
INSERT INTO `project_charter_2`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('single_login_url', 'http://localhost/single_login/', 'Single login base URL','1'); 
INSERT INTO `project_charter_2`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('single_login_passcode', '', 'Single Login Passcode', '1'); 
#463 Added.  Single Login sessions will be redirected back to Single Login center when user logout from PC.
#464 Modified.  Single Login sessions will never be prompt to update Project Charter user password.
#465 Modified.  when single login sesison expire, user will be redirected back to Single Login center.

10-Nov-2014 Iris
#466 Added.  Added webservice to verify account credential when user try to link Project charter account to their Single Login account.

20-Nov-2014 Iris
#467 Fixed.  Corrected wording for wrong username or password prompt when trying to link account to single login account.
#471 Fixed.  Now all cancelled WO will not show up on the WO Raw Excel report.
#473 Fixed.  Now all project coordination and Custom WO will not show device type info.  All non Full-DO and PT-DO project will be shown as 'handheld' device type on WO Raw Excel report.

20-Nov-2014 Iris
#469 Fixed.  Now IE8 will be able to show the dropdown menu properly at the top navigation bar.

08-Dec-2014 Iris
#475 Fixed.  Now double quotes copied from Microsoft words will be displayed properly instead of a question mark.

09-Dec-2014 Kenny
#477 Added.  Added mailer folder within the application folder.
             1. mailer/jobs/mail_db.php: Settings in mail_db.php are specific to AWS environment.
             2. mailer/jobs/class.smtp.php: Remove parameter $extra as it wasn't declared in the function and is generating error.
             3. mailer/includes/functions.php: Renamed date_diff function to date_diff1 as it has the same name as the php build in function date_diff and cannot be redeclared again.
             4. mailer/includes/global/functions.php: Same as #3.
             5. mailer/jobs/changelog.php: For previous changelog of mailer please refer to this file.
			 
01-Jan-2015 Iris
#479 Modified.  Now the script will remove extra spaces before and after each email address.  Also remove duplicates for each recipients field.

15-Jan-2015 Iris
#480-#484 Added.  Added "CA field".  Field will be manually added.  Please copy the field from LIVE database under categories_items table.
#485 Modified.  Now LTE bands selection will also show the band number under "View" mode.

15-Jan-2015 Iris
#486 Modified.  Now HAC M-rating will show M4/M3/Not Supported options.
UPDATE `project_charter_2`.`categories_items` SET `properties` = '{\"col_1\":{\"var_type\":\"option\",\"source\":\"hac_m_rating_options\",\"class\":\"items-calculate\"},\"col_2\":{\"var_type\":\"text\",\"source\":\"\"}}' WHERE `item_id` = '991'; 
UPDATE `project_charter_2`.`categories_items` SET `description` = 'M4/M3/Not Applicable' WHERE `item_id` = '991'; 
#487 Modified.  Now HAC T-rating will show T4/T3/Not Supported options.
UPDATE `project_charter_2`.`categories_items` SET `description` = 'T4/T3/Not Applicable' ,`properties` = '{\"col_1\":{\"var_type\":\"option\",\"source\":\"hac_t_rating_options\",\"class\":\"items-calculate\"},\"col_2\":{\"var_type\":\"text\",\"source\":\"\"}}' WHERE `item_id` = '992'; 

15-Jan-2015 Iris
#488 Modified.  Now HAC M/T-rating fields will have 4 levels to choose from.

27-Jan-2015 Iris
#489 Added.  Added new custom WO project option "Device Post launch Support"
#490 Added.  Added new custom WO project option "Device Realization Support"
#491 Added.  Added new custom WO project option "On-Site Testing"

28-Jan-2015 Iris
#492 Modified.  Now WO approval emails will show project name for special projects: Project Coordination, Device Post Launch Support, Device Realization Support, On-Site Testing

28-Jan-2015 Iris
#493 Modified.  Now the login username field will take 3 to 20 characters.

16-Feb-2015 Iris
#494 Added.  Added PO# Drop down list in Custom WO form
CREATE TABLE `project_charter_2`.`info_po`( `po_id` INT NOT NULL AUTO_INCREMENT, `po_number` VARCHAR(100) NOT NULL, `po_name` VARCHAR(100) COMMENT 'Optional project name for the PO', `enabled` TINYINT(1) NOT NULL DEFAULT 1, `preferences` TEXT COMMENT 'Extra settings', PRIMARY KEY (`po_id`) ); 
ALTER TABLE `project_charter_2`.`project_schedule_items` ADD COLUMN `po_id` INT NULL COMMENT 'PO#, optional field' AFTER `WO_approved_price`; 

#495 Added.  Added PO# dropdown list in Validation Schedule WO form.  This field will only show up for users that have trp price list access.
#496 Modified.  Now user can search for WO by PO# in WO Management tool.
#497 Modified.  Added PO# in WO Management tool.  Only users with 'trp price list' would be able to see this column.
#498 Added.  Added new filter item "No Invoice", so user can filter out all WO without invoice price
#499 Added.  Added new filter item "No PO#", so user can filter out all WO without PO#
#500 Modified.  Added PO# column to WO Data excel report.  Only user with trp price list access would be able to see this column

#501 Added Consumer/M2M checkboxes for users access permission in admin panel.
INSERT INTO `project_charter_2`.`info_modules` (`alias`, `name`, `description`, `enabled`) VALUES ('consumer_project', 'Consumer Projects', 'Consumer Project Type', '1'); 
INSERT INTO `project_charter_2`.`info_modules` (`alias`, `name`, `description`, `enabled`) VALUES ('m2m_project', 'M2M Projects', 'M2M Project Type', '1'); 

#502 Added.  Added Consumer/M2M column in project list view, so user can see which project did not fill in this field.
#503 Modified.  Added "please select an option" item in consumer/m2m drop down list, so project without a selected value will not select consumer by default.
#504 Added.  Added "Update PO" button for manager to modify PO# selected for each approved validation WO.  This button appears in project->schedule edit form->Work Order Tab->for all approved WOs

18-Feb-2015 Iris
#505 Fixed.  DL was not able to send out status update earlier as 'po_id' column value was missing when doing multi-insert into project_schedule_items table.  Now added column 'po_id' back in the email field. 

19-Feb-2015 Iris
#506 Modified.  Added Modem, Router, Tablet device types
ALTER TABLE `project_charter_2`.`projects` CHANGE `device_type` `device_type` ENUM('Handheld','Notebook','Module','Specialty','Modem','Router','Tablet') CHARSET utf8 COLLATE utf8_general_ci NULL; 
#507 Modified.  Now entire project Launch+MR children will be displayed as long as the user have access to any one of the Launch/Child project.

20-Feb-2015 Iris
#508, #509 Modified.  Choice of Consumer/M2M option in project summary will be available based on user's access to the project type.
#510 Fixed.  Now grey-out permission checkboxes will not be 'checked' when creating new user account.
#511 Fixed.  Now Vendor creation form will not show 'consumer' and 'm2m' checkboxes.

12-Mar-2015 Iris
#512 Fixed.  If Carrier Aggregation 'selected value' is being saved as something that is not in json format, then the script will treat it as empty field.

#513 Added IC Approval field in device specification tab
INSERT INTO `project_charter_2`.`categories_items` (`item_id`, `category_id`, `item_name`, `item_order`, `description`, `properties`, `enabled`, `tiers`, `platforms`) VALUES (NULL, '2', 'IC Approval', '11', 'Not Applicable ( Not Applicable ),2100 MHz ( Band 1 ),1900 MHz ( Band 2 ),DCS 1800 MHz ( Band 3 ),AWS ( Band 4 ),850 MHz ( Band 5 ),2600 MHz ( Band 7 ),900 MHz ( Band 8 ),700 MHz Blocks A/B/C ( Band 12 ),700 MHz Block C ( Band 13 ),700 MHz Blocks B/C ( Band 17 ),Japan Lower 800 MHz ( Band 18 ),Japan Upper 800 MHz ( Band 19 ),EU Digital Dividend ( Band 20 ),Extended PCS ( Band 25 ),850 MHz Extended + SMR ( Band 26 ),700 MHz Block D/E ( Band 29 ),2300 WCS ( band 30 ),TDD 2600 MHz ( Band 41 )', '{\"col_1\":{\"var_type\":\"option_multiple_id\",\"source\":\"bands_lte_id\",\"class\":\"items-calculate\",\"bit_compare\":\"false\"},\"col_2\":{\"var_type\":\"text\",\"source\":\"\"}}', '1', '31', '159'); 

#514 Added LTE Max Bandwidth field
INSERT INTO `project_charter_2`.`categories_items` (`item_id`, `category_id`, `item_name`, `item_order`, `description`, `properties`, `enabled`, `tiers`, `platforms`) VALUES (NULL, '2', 'LTE Max. Bandwidth', '11', '5 MHz, 10 MHz, 15 MHz, 20 MHz', '{\"col_1\":{\"var_type\":\"option_lte_max_bandwidth\",\"source\":\"bands_lte_id\",\"class\":\"items-calculate\",\"bit_compare\":\"false\"},\"col_2\":{\"var_type\":\"text\",\"source\":\"\"}}', '1', '31', '159'); 

#515 Fixed.  Now Carrier Aggregation information will show properly in View mode
#516 Added.  IC Approval field will show properly in view mode
#517 Added.  LTE Max bandwidth will show properly in view mode
#518 Fixed.  Carrier Aggregation value will show properly in Excel report
#519 Added.  IC Approval value will show properly in Excel report
#520 Added.  LTE Max. Bandwidth value will show properly in Excel report

13-Mar-2015 Iris
#522 Modified.  Now Import specs feature will accept option_multiple_id field type.  (IC Approval)
#523, #524 Modified.  Now for field type that does not support importing feature, it will show an error sign.  When user mouse-over the sign, it will say "this field is not supported.  Please use the web form to input the value"

13-Mar-2015 Iris
#522,526 Fixed.  Now extra space in front of the band name will not break the name matching when importing specs with excel for the IC Approval field.
#526 Fixed.  Now when user select "Not Applicable" for IC Approval, then LTE Max. Bandwidth will automatically save 'N/A' value, which will show as 'filled' field to increase the completeness percentage.  (No red background).

13-Mar-2015 Iris
#526 Fixed.  Now frequency bands can contain extra space before or after the band name string.

17-Mar-2015 Iris
#529 Added Data Verification feature
ALTER TABLE `project_charter_2`.`projects_items` ADD COLUMN `data_verification_status` VARCHAR(20) NULL COMMENT 'Data Verification Status' AFTER `user_id`, ADD COLUMN `data_verification_user_id` INT NULL COMMENT 'Who last verified the data?' AFTER `data_verification_status`, ADD COLUMN `data_verification_date` DATETIME NULL COMMENT 'When was the data last verified' AFTER `data_verification_user_id`, ADD COLUMN `data_verification_history` TEXT NULL COMMENT 'History of Data Verification in JSON format' AFTER `data_verification_date`; 
#530 Added.  Data Verification button will have choices of Pass/Fail/Undetermined
#531 Added.  Data Verification will capture who/when that the data was being verified.
#532 Added.  Data Verification will capture history of changes.
#533 Added.  Data Verification will be read only in 'view' mode
#534 Added.  Data Verification history will be viewable when user click on the button
#535 Added.  Data Verification history will be viewable in 'view' mode
#536,537 Added.  User shall be able to 'close' the data verification prompt window without modifying any values.
#538 Added.  User will not be able to close a project if any field failed on data verification.

19-Mar-2015 Iris
#540, #541 Added.  Added Item ID column in tabs that contains categories items.

19-Mar-2015 Iris
#544 Added.  Added Audit record after updating data verification status.
19-Mar-2015 Iris
#542 Fixed.  Now server with magicquote will not cause sql error when using data verification feature.

20-Mar-2015 Iris
#545 Added.  Now "WO Data" and "Schedule Raw Data" excel report contains Item ID, so user can refer to which row was being used in the reports.

20-Mar-2015 Iris
#546 Fixed.  Now super admin users will not see all access permission checkboxes being 'checked' even when user does not have access to the module.

06-Apr-2015 Iris
#547 Modified.  New Project Email notification will now include Tier information

17-Apr-2015 Iris
#548 Added. Added data_verification column in categories_items table.
ALTER TABLE `project_charter_2`.`categories_items` ADD COLUMN `data_verification` TINYINT(1) DEFAULT 0 NULL COMMENT 'Indicate whether this field needs to be verified before closing project' AFTER `platforms`; 
#553 Added.  Added SIM_type source for project_items options.

28-Apr-2015 Iris
#549 Modified.  User must ensure all mandatory items has been verified before closing the project.
#550 Added.  Added "Categories Items" page in Admin Panel to add/modify categories items.
#551 Added.  Items that is mandatory to be verified will have pink background color on item ID.
#552 Added.  Will not allow user to close project if mandatory items remains empty.

#554,555 Added. Added "Additional Information" tab. Added "Project Closure Checklist" Category.
ALTER TABLE `project_charter_2`.`categories` CHANGE `tab` `tab` ENUM('Accessibility','Design Package','Device Specification','Scope Matrix','TRP','Additional Information') CHARSET latin1 COLLATE latin1_swedish_ci NOT NULL; 

INSERT INTO `project_charter_2`.`categories` (`category_id`, `category_name`, `category_order`, `tab`, `tab_order`, `properties`, `tab_access`, `selectable_list`) VALUES (NULL, 'Project Closure Checklist', '1', 'Additional Information', '5', '{\"expand\":false,\"desc_field\":true,\"main_column\":\"Specification\",\"cols\":{\"col_1\":{\"title\":\"Device\",\"size\":0},\"col_2\":{\"title\":\"Comments\",\"size\":0}}}', '64', 'PUSH'); 

#556 Added.  Users group with RW access to Additional Information tab shall be able to modify the field values.
#557 Added.  Users group with RO access to Additional Information tab shall only be able to view the saved data.
#558,559 Added.  Users group with HIDE access or no specified permission to Additional Information tab shall not see the tab at all.
#560 Added.  Added "image_upload" var_type in categories items.
#561 Added.  Added "datepicker" var_type in categories items.  Item can use 'brands' as source to allow date value to be entered for each brand.
#562 Added.  Added "issues_tracker_projects" source.  this source will pull Issues Tracker Projects directly from database.  (Need to setup new user for PC to access issues db)
#563 Added.  Added "trp_online_tool_projects" source.  This source will pull TRP Online Tool projects directly from database.  (Need to setup new user for PC to access trp_online_tool db)
#571 Modified.  Users with 'RO' access to tabs shall not be able to wipe out the data when hitting save button.
#577 Added.  Added "android_os_version" source.  source will be pull directly from database on info_platform_versions table.  (Copy this table from As-Built db)
#579-583  Modified.  Special new fields shall all be display properly in history tab in both view/edit mode.  (datepicker, image_upload, issues_tracker_projects, trp_online_tool_projects,android_os_version)

30-Apr-2015 Iris
#584 Fixed.  The code will now handle Magic quote for Admin panel->Categories Items form->properties field
#586 Modified.  Changed field name from "Data Verification" to "Data Verification(Mandatory)" in admin panel.
#587,#591,#595 Modified.  Now history tab will parse captured item based on the captured item_id<->item properties instead of depending on the Item name.
#588 Fixed.  Now after uploading filename with space character, the tool will clear the file field, so when user click save, it will not capture the filename.
#592 Fixed.  Now read-only mode will not allow users to modify item Data Verification status
#593 Fixed.  Projects that did not capture upload image will not show broken image icon in read-only format.
#594 Fixed.  All multi-select items will not display selected value names instead of the total bits.

01-May-2015 Iris
#598 Fixed.  Now categories items list->Data Verification(Mandatory) column will show 'no' if the row does not require data verification.
#599 Fixed.  Now categories items page in admin panel will memorize the last selected filter option.
#600 Fixed.  Now Datepicker field will be saved in draft mode.

04-May-2015 Iris
#601 Fixed.  Now saving in FF draft mode will not clear out the project details field.
#603 Fixed.  Now single date field changes will be displayed properly under history tab.
#606-10 Added.  Added new field type of textbox for each available brands

05-May-2015 Iris
#564 Fixed.  Now image upload below textbox/brands field will not repeat the textbox/brands captured data in view mode.
#611 Fixed.  Now the project closure error prompt will not say mandatory items are highlighted in Pink.
#612 Modified.  Now admin index page will show 'Category Items' button instead of "Categories Items"
#614 Fixed.  Now IE8/10 will be able to upload images.
#616 Fixed.  Now the form will validate all datepicker fields before saving.

05-May-2015 Iris
#612 Fixed.  Now top breadcrumbs will show 'category items' instead of 'categories items'
#618 Fixed.  Project closure error prompt fixed typo from "Please verified" to "Please verify"
#619 Fixed.  Now the form allow user to enter date values in datepicker/brands.  Allow to leave some brands field empty.
#620 Modified.  Improved the IE10 image upload prompt to use bootstrap alert-success prompt.  added close prompt button.

06-May-2015 Iris
#623 Added "TELUS Link" field in summary tab
ALTER TABLE `project_charter_2`.`projects` ADD COLUMN `telus_link` VARCHAR(10) NULL COMMENT 'TELUS Link in-scope?' AFTER `asbuilt_project_id`

07-May-2015 Iris
#626 Fixed.  LIVE server is case sensitive on sql queries.  Problem fixed.  Now able to run query to fetch for TRP and issues tracker projects.

11-May-2015 Iris
#627 Modified.  Now TELUS Link item will be hidden in SFN and SIM projects.
#628 Fixed.  Now Status Update email recipients list will not show disabled users account.
#629 Modified.  Changed "N/A" option to "Other" under Related project field in Custom WO form.

#630 Added.  Added "Project Name" field for custom WO.  This field will only appear when user select "Other" option under Related Project field.
ALTER TABLE `project_charter_2`.`project_schedule_items` ADD COLUMN `custom_project_name` VARCHAR(200) NULL COMMENT 'Custom Project Name' AFTER `po_id`; 

#631 Modified.  Now WO list will show the project name, including special projects and "Other" projects.
#632 Modified.  Now SFN and SIM projects do not have to pass Data Verification check before closing the project.

11-May-2015 Iris
#627 Modified.  Now TELUS Link will only show up for consumer projects
#633 Modified.  Now WO Data report will display special project names and "Other" project names.

22-Jun-2015 Iris
#634 Modified.  Now WO Raw Data report will show each test area in one column and display "Yes" if test area is in-scope.

09-Jul-2015 Iris
#635 Added.  If user close an MR that the project has linked to As-Built, then system will trigger a project notification email which will be sent to As-Built project notification distribution list
#636 Modified.  If project is linked to AS-Built, then As-Built field in summary tab will only show the project iself as a choice
#637 Modified.  if project is linked to AS-Built, then status update will use the project's own commercial name.
#638 Fixed.  As-Built field in summary tab should not show other projects that are linked to As-Built already.

29-Jul-2015 Iris
#640 Fixed.  multiple brand text field will now align properly in wide screen resolution.

#641 Added.  Added "Information From Validation Result" category under additional tab
INSERT INTO `project_charter_2`.`categories` (`category_id`, `category_name`, `category_order`, `tab`, `tab_order`, `properties`, `tab_access`, `selectable_list`) VALUES (NULL, 'Information From Validation Result', '3', 'Additional Information', '5', '{\"expand\":false,\"desc_field\":true,\"main_column\":\"Specification\",\"cols\":{\"col_1\":{\"title\":\"Device\",\"size\":0},\"col_2\":{\"title\":\"Comments\",\"size\":0}}}', '64', 'PUSH'); 

#642 Added.  Added Frequency Bands - LTE (PTCRB) under Additional Information tab
INSERT INTO `project_charter_2`.`categories_items` (`item_id`, `category_id`, `item_name`, `item_order`, `description`, `properties`, `enabled`, `tiers`, `platforms`, `data_verification`) VALUES (NULL, '115', 'Frequency Bands - LTE (PTCRB)', '1', 'Not Applicable, 2100 MHz, 1900 MHz, DCS 1800, AWS, 850 MHz, 2600 MHz, 900 MHz, 700 MHz Blocks A/B/C, 700 MHz Block C, 700 MHz Blocks B/C, Japan Upper 800, EU Digital Dividend, Extended PCS', '{\"col_1\":{\"var_type\":\"option_multiple\",\"source\":\"bands_lte\",\"class\":\"items-calculate\",\"bit_compare\":\"true\"},\"col_2\":{\"var_type\":\"text\",\"source\":\"\"}}', '1', '31', '159', '0'); 

#643 Added.  Added Frequency Bands - LTE (ROAM Tested) under Additional Information tab
 INSERT INTO `project_charter_2`.`categories_items` (`item_id`, `category_id`, `item_name`, `item_order`, `description`, `properties`, `enabled`, `tiers`, `platforms`, `data_verification`) VALUES (NULL, '115', 'Frequency Bands - LTE (ROAM Tested)', '2', 'Not Applicable, 2100 MHz, 1900 MHz, DCS 1800, AWS, 850 MHz, 2600 MHz, 900 MHz, 700 MHz Blocks A/B/C, 700 MHz Block C, 700 MHz Blocks B/C, Japan Upper 800, EU Digital Dividend, Extended PCS', '{\"col_1\":{\"var_type\":\"option_multiple\",\"source\":\"bands_lte\",\"class\":\"items-calculate\",\"bit_compare\":\"true\"},\"col_2\":{\"var_type\":\"text\",\"source\":\"\"}}', '1', '31', '159', '0'); 
 
#644 Added. Added Frequency Bands - LTE (Field Tested) under Additional Information tab
 INSERT INTO `project_charter_2`.`categories_items` (`item_id`, `category_id`, `item_name`, `item_order`, `description`, `properties`, `enabled`, `tiers`, `platforms`, `data_verification`) VALUES (NULL, '115', 'Frequency Bands - LTE (Field Tested)', '3', 'Not Applicable, 2100 MHz, 1900 MHz, DCS 1800, AWS, 850 MHz, 2600 MHz, 900 MHz, 700 MHz Blocks A/B/C, 700 MHz Block C, 700 MHz Blocks B/C, Japan Upper 800, EU Digital Dividend, Extended PCS', '{\"col_1\":{\"var_type\":\"option_multiple\",\"source\":\"bands_lte\",\"class\":\"items-calculate\",\"bit_compare\":\"true\"},\"col_2\":{\"var_type\":\"text\",\"source\":\"\"}}', '1', '31', '159', '0'); 

#645,646,648, 652-655 Added "Bands Information" tab
#647 Modified.  Increased Max CA combos to 50.
 
#649 Added. Added Carrier Aggregation (PTCRB) under Additional information tab
INSERT INTO `project_charter_2`.`categories_items` (`item_id`, `category_id`, `item_name`, `item_order`, `description`, `properties`, `enabled`, `tiers`, `platforms`, `data_verification`) VALUES (NULL, '115', 'Carrier Aggregation (PTCRB)', '4', 'PCC: Primary CC, SCC: Secondary CC, BW: Bandwidth', '{\"col_1\":{\"var_type\":\"option_ca_bands\",\"source\":\"bands_lte_id\",\"class\":\"items-calculate\",\"bit_compare\":false},\"col_2\":{\"var_type\":\"text\",\"source\":\"\"}}', '1', '31', '159', '0'); 

#651 Added. Added Carrier Aggregation (Field Tested) under Additional information tab
INSERT INTO `project_charter_2`.`categories_items` (`item_id`, `category_id`, `item_name`, `item_order`, `description`, `properties`, `enabled`, `tiers`, `platforms`, `data_verification`) VALUES (NULL, '115', 'Carrier Aggregation (Field Tested)', '5', 'PCC: Primary CC, SCC: Secondary CC, BW: Bandwidth', '{\"col_1\":{\"var_type\":\"option_ca_bands\",\"source\":\"bands_lte_id\",\"class\":\"items-calculate\",\"bit_compare\":false},\"col_2\":{\"var_type\":\"text\",\"source\":\"\"}}', '1', '31', '159', '0'); 

30-Jul-2015 Iris
#657 Modified.  Not Applicable LTE band will not show up on the LTE Band table
#658 Fixed.  CA Table will not consider BW information.
#659 Modified.  If CA combo were selected as Not Applicable on PCC, then it will not show up on the CA table
#661 Modified.  When user hit "Enter" key, it will not submit the form on "Project Edit" page.

27-Aug-2015 Iris
#662 Modified.  Added Issues Tracker Project ID column into Schedule Raw Data Excel report
#663 Modified.  If user is trying to save the project out from draft mode, but brands information missing.  Then the tool will prompt the user to select at least one brand and contact PD-A Prime for assistance.
#664 Modified.  Increased and limited Schedule Raw Data Excel report loading time to 90 seconds.

27-Aug-2015 Iris
#665 Modified.  For Edit project form, when the form validate brands information. the prompt should refer to "Product Manager" instead of "PD Acquisition Prime".

31-Aug-2015 Iris
#666 Added.  Now system will record audit history into audit table when use close a project.

31-Aug-2015 Iris
#667 Modified.  Now Schedule WO TRP scope areas will show the available areas for the selected TRP version and respective test phase.

01-Sep-2015
#668 Fixed.  Now if user's new password contains special html characters on the last 3 digits, it will be displayed correctly instead of showing html entities.

03-Sep-2015
#669 Added.  Added "Project Details" column in WO Data Excel report.

10-Sep-2015
#670 Added.  Added "TA Date" column in WO Data Exce report.

10-Sep-2015
#671 Fixed.  Now removed the + operand to merge two arrays.  Using loop instead.  Javascript works again in Schedule Edit page.

11-Sep-2015
#672 Added.  Added Commercial Name column into WO Data Excel Report.

28-Sep-2015
#673 Modified.  Changed "Model Name/Number" field name to "Model Number"

#674 Added.  Added validation checkmark beside the Model Number field.  DL must verified this field before closing project.
ALTER TABLE `project_charter_2`.`projects` ADD COLUMN `model_data_verification_status` VARCHAR(20) NULL AFTER `model_number`, ADD COLUMN `model_data_verification_user_id` INT(11) NULL AFTER `model_data_verification_status`, ADD COLUMN `model_data_verification_date` DATETIME NULL AFTER `model_data_verification_user_id`, ADD COLUMN `model_data_verification_history` TEXT NULL AFTER `model_data_verification_date`; 

#676 Added.  Added new option source "chipset_vendor".  This type of source will be used for new field "Chipset Make"
CREATE TABLE `project_charter_2`.`info_chipset_vendors`( `vendor_id` INT NOT NULL AUTO_INCREMENT, `vendor_name` VARCHAR(50) NOT NULL, `description` TEXT, `custom_order` SMALLINT(6) NOT NULL DEFAULT 0, PRIMARY KEY (`vendor_id`) ); 

#679 Added.  Added "Data Not Available" option for HAC-T Rating source list
#680 Modified.  Added permission group "Model Number" in groups table.  Can use this permission to enable/disable users to be able to modify Model Number under Summary tab.

13-Oct-2015
#681 Modified.  Added "Security Patch Maintenance Release" choice under release type field.
ALTER TABLE `project_charter_2`.`projects` CHANGE `release_type` `release_type` ENUM('Maintenance Release','Operating System Release','Security Patch Maintenance Release') CHARSET utf8 COLLATE utf8_general_ci NULL; 

#682 Added.  Added "Clone PC-V Validation" button for Security Patch MRs projects.  This feature will clone all the previously passed PC-V data from previous release.

#683 Added.  Added "Release Type" column in WO Data Excel report.

19-Oct-2015
#685 Modified.  Improved page loading time on WO Management page.

29-Oct-2015
#686 Added.  Added "pc_v" parameter in groups preferences so admin can control which user group can modify PC-V data

06-Nov-2015
#700 Modified.  reduced amount of data and column in Schedule Raw Data excel report to improve loading time.

07-Dec-2015
#687 Added Budget Overview button in top navigation menu.
#689-709 Added budget Overview Page with tabs that shows different budget statistics.

#690 Added.  Added date period control value for budget overview charts.
INSERT INTO `project_charter_2`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('budget_overview_period', '{\"start\":{\"year\":2015,\"month\":1},\"end\":{\"year\":2015,\"month\":11}}', 'Control date period to show in budget overview charts', '0'); 

#698 Added.  Added Budget Overview module in admin users form.
INSERT INTO `project_charter_2`.`info_modules` (`alias`, `name`, `description`, `enabled`) VALUES ('budget_overview', 'Budget Overview', 'View Budget in Graph Data format', '1','1'); 

#699 Added.  ADded Budget Overview Manager control.
INSERT INTO `project_charter_2`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('budget_overview_manager', '77', 'Manager that controls Budget Overview settings', '1'); 

10-Dec-2015
#712 Added.  Added IE version detection script.  to display instruction on how to upgrade to newest IE or install chrome/Firefox. and to disable Angular script if it is IE8 or lower.
#713 Modified.  Breadcrumb changed from "Schedule Overview" to "Budget Overview".

14-Dec-2015
#714 Fixed.  Added Phase/Iteration email notification will replace comma with semi-colon on the distribution list from asbuilt database.
#715 Fixed.  Now Device Leads will be able to use datepicker fields that are not on project summary tab.

18-Dec-2015
#716, 717 Modified.  Improved project keyword search engine on Admin Panel.

13-Jan-2016
#718 Fixed.  Now empty CA selection will not trigger bands table to show the CA field column.

13-Jan-2016
#719 Modified.  on Bands table, do not show red cross marks for PTCRB and TELUS Validated columns.

27-Jan-2016 Iris
#720 added.  added submission date column into WO data excel report
#721 added.  added project duration column into WO data excel report

27-Jan-2016 Iris
#722 Fixed.  Now list of test areas used in WO Data Excxel will be from the latest version of TRP.

28-Jan-2016 Iris
#723 Modified.  Now Device Type field will appear on summary tab for all tiers except for SIM.

03-Feb-2016 Iris
#724 Modified.  Changed SQL to use "pitem" instead of "pItem" in a where clause.  This trigger error in case sensitive server environment.

22-Mar-2016 Iris
#725 Modified.  VoLTE field will use "applicable_all_volte" source type
UPDATE `project_charter_2`.`categories_items` SET `description` = 'Supported - Enabled, Supported - Disabled, Not Supported' , `properties` = '{\"col_1\":{\"var_type\":\"option\",\"source\":\"applicable_all_volte\",\"class\":\"items-calculate\"},\"col_2\":{\"var_type\":\"text\",\"source\":\"\"}}' WHERE `item_id` = '1109'; 

#726 Modified.  Added new source type "applicable_all_volte"

03-May-2016 Iris
#727 Added Commercial Name column.  Removed Tier column from Project List page
#728 Modified.  Now search field can also search for project by Commercial Name

09-May-2016 Iris
#729 Modified.  Now disabled labs and DLs will not show up in Custom WO form, unless DL was previously selected.

19-May-2016 Iris
#730-741 Added "Project Assets" tab in Project Edit page.  This tab is designed for all file attachments for the project.
ALTER TABLE `project_charter_2`.`categories` CHANGE `tab` `tab` ENUM('Accessibility','Design Package','Device Specification','Scope Matrix','TRP','Additional Information','Project Assets') CHARSET latin1 COLLATE latin1_swedish_ci NOT NULL;

INSERT INTO `project_charter_2`.`categories` (`category_id`, `category_name`, `category_order`, `tab`, `tab_order`, `properties`, `tab_access`, `selectable_list`) VALUES (NULL, 'TA&TIP', '1', 'Project Assets', '6', '{\"expand\":false,\"desc_field\":true,\"main_column\":\"Specification\",\"cols\":{\"col_1\":{\"title\":\"Device\",\"size\":0},\"col_2\":{\"title\":\"Comments\",\"size\":0}}}', '64', 'PUSH'); 

20-May-2016 Iris
#742 Modified.  Now VoLTE field options will be Supported/Not Supported/Supported in future MR.

30-May-2016 Iris
#744-747 Added.  Added "Summary Tab Changes Notification" feature.  This feature will push email to targeted recipients when Summary tab is being changed.

31-May-2016 Iris
#748 Added.  Now Summary tab changes will also be displayed on History tab.

31-May-2016 Iris
#749 Modified.  Users without RW permission to Summary tab will not trigger email notification about summary tab update
#750 Modified.  User without RW permission to Summary tab will not trigger summary tab to add history items to history tab.

31-May-2016 Iris
#751 Modified.  Improved project list loading page
#752 Modified.  removed sorting feature on columns commercial name and device lead on project list page.

02-Jun-2016 Iris
#753 Modified.  Added Tier column in project list view

02-Jun-2016 Iris
#754 Modified.  Users will be able to download file attachment on read-only project views.

26-Jul-2016 Iris
#759 Added.  Added button to re-open project in draft mode.
#760 Added.  Added button to close project.

26-Jul-2016 Iris
#761 Added.  Added button to re-open project in draft mode for MR.
#762 Added.  Added button to close project for MR.

28-Jul-2016 Iris
#763-766 Added.  Added multiple brands option type for projects_items.  if the option type is 'option_brands', then each brand will have it's own dropdown option box for the project item.

05-Aug-2016 Iris
#767 Modified.  Increased CA combo count from 50 to 100.

09-Sep-2016 Vikas
#768 add eUAT into WO Tool.  (same as PC-V checkbox)
#769 request WO emails should include e-UAT if selected
#770 update WO emails should include e-UAT if selected
#771 check if cancel WO emails contains the selected scope, if so, then must include e-UAT if it was selected
#772 DL WO screen should show e-UAT selection properly 
#773 Read-Only mode (non DL or closed projects) should show e-UAT selection properly
#774 WO excel report should show the selection of e-UAT
#775 Cancel a WO email should include the e-UAT if selected.
#783 Add input box to add price for eUAT at TRP price list page.
#784 Add the eUAT price to the total price when DL submit the WO and show it with WO details to the users who have access to the TRP module.

13-Sep-2016 Vikas
#787 Add loading spinner on Edit project page when user clicks on EDIT from the home page.
#789 Add new Stakeholder type eUAT Stakeholder under user info in admin panel.
#790 Add the stakeholder type eUAT Stakeholder to the schedule page to send the project status update emails.
#791 Add a new stakeholder in database under projects_stakeholders_label table.
INSERT INTO `project_charter_2`.`projects_stakeholders_labels` (`label_id`, `label_name`, `label_order`,`preferences`)
VALUES (NULL, 'eUat Stakeholder', '14','{\"required\":0,\"class\":\"t-full t-full-do t-pt-vas t-pt-do t-sfn dynamic-hide\"}');

15-Sep-2016 Vikas
#792 Fix for the %projetc_tier% in project creation email notification.
23-Sep-2016 Vikas
#793 Allow MRs to be exported in Excel on OPC Project List page under the project's bulk action button list
(currently, only launch projects can export)

24-Oct-2016 Vikas
#795 Modify the logic of PC-V entry in OPC. (Ask user to enter the comment if user updates the field with PCV pass and update the Data Verification history on saving the project)
#796 Update Save/Save and continue function to update PCV history for modified fields


24-10-2016 Vikas
#797 Handle multibrand field updates [ Only first fields gets updated with old value if user doesn't provide any comment]

24-Oct-2016
#798 PCV Verification fix for IE and FF, include function doesn't work on these browser. (unsing indexOf now)
#799 Input box autofocus issue on IE. IE doesn't support focus function so have to put this function under setTimeout.

09-Nov-2016
#800 When modifying a field with PC-V=pass.  I can provide the comment with just a space, and the system will accept that as a proper comment.  Shouldn't allow empty comment in any format.
#801 "In the PC-V auto comment feature.  There are double space between the date and the time in the timestamp.

Example: ""2016-10-27  15:1:55"""
#802 "For the PC-V auto comment feature.  Please use the following format
[Iris Wu - 2016-10-27 11:22:31] comment here..."
#803 "In application.function.php function data_verification_update.  for the case of 
	if ($_project_data['model_name']=='') {
	                        $_data_verification_status = null;
	                }
	Will model_name ever be empty when this function is being triggered?  If yes, can you try to reproduce the situation and let me know the steps to create this scenario?
	And if model name is empty.  should data verification be ""null"", or ""undetermined""?"
#804 "for a multiselect field.  If PC-V = pass.  then i must hold CTRL before i click focus on the field.  or else i can only select 1 option.
	can we change the logic to only prompt when user move away from the field? instead of when user release CTRL?"
#805 "for multibrand fields such as #1176 IPv6.  If PC-V=pass, and user wants to modify multiple fields, then user has to provide multiple comments?  The flow doesnt seems right...
	Another example is #1137 Embedded module."
#806 PC-V auto comment timestamp would show "14:49:9" instead of "14:49:09"
#807 Same issue as issue #805 for Carrier Aggregation field #1115.  prompt on every single field change.  need a better solution
#808 Do we need to prompt for item #1123 Device Image field?
#809 Date field #1126 Launch Date did not prompt even when im modifying fields with a PC-V pass

11-Nov-2016 Vikas
#810 Optimization of code for PCV update example: Onclick document check if change has happened, remove unnecessary checks and variables.
#811 Implemented logic to handle PCV for device image and the document uploads and deletion.
#812 Fixed on enter page refresh when the PCV comment prompt is shown.
#813 Now check on Form submission if there is any PCV field prompt needs to be shown.

15-Nov-2016
#814 "modify field->prompt->filled comment->click OK->move focus away from the item->click back to the item and modify again
expected behaviour: shall not prompt again
actual behaviour: prompt again
Affected field types that I've confirmed on Chrome:
free text
multi-select
multi-brand drop-down, date, free text
date
LTE Max is fine
CA combo is fine"
#815 "make text and objects align to the top of the cell
- field name, number, comment, example".
#816 "Image Upload:
modify existing image->wait for PC-V comment prompt->click cancel
expected behaviour: image previous will revert back to previous image
actual behaviour: continue to display the newly selected image".

16-Nov-2016 Iris
#817 Modified.  Added 3 new device types.  MIK/SmartHub/WHF.
ALTER TABLE `project_charter_2`.`projects` CHANGE `device_type` `device_type` ENUM('Handheld','Notebook','Module','Specialty','Modem','Router','Tablet','MIK','SmartHub','WHF') CHARSET utf8 COLLATE utf8_general_ci NULL; 

16-Nov-2016 Vikas
#818 Aligned TD data in form to top.
#819 Handled fields similar to CA selectors on additional tab (1161, 1162, 1168).

17-Nov-2016 Vikas
#820 In Project->edit form, for all multiselect item, use 100% height instead of 100px, so it will always utilize the entire cell's height
#821 In Project->edit form, when PC-V=pass on a multiselect project.  After i made changes to the field selection and click 'save and continue' right away.  After completing the "comment prompt', the new selections will be reveretd back to original value.
#825 for empty items->undetermined PC-v logic, please trim the empty space, because empty space is consider as 'pass' right now
#826 force custom.css to update by adding ?SVN=257
#827 Submit form after entering the PCV comment if user clicked on save, save & continue or close button
#828 Show and hide LTE max options based on IC approval selection

17-Nov-2016 Vikas
#825 "for empty items->undetermined PC-v logic, please trim the empty space, because empty space is consider as 'pass' right now
[Iris - 2016-11-17]
The new code only trimmed the multibrand items.  did not trim single brand items.  So i can still insert empty string with just 'spaces' and the PC-V will still show pass after saving the form
Soln: Trim single values before checking to update the PCV history."
#826 "force custom.css to update by adding ?SVN=257
Removed variable initialization for css version since we are using it only once in our project.(template.header.php)

18-Nov-2016 Iris
#829  Modified device type from "WHF" to "WHP" in project edit form.

30-Nov-2016 Vikas
#830 Added two new user groups unded groups table. (Audit USER RW, Audit USER RO).
INSERT INTO `project_charter_2`.`groups` (`name`, `preferences`,`description`) VALUES ('AUDIT USER RW', '{\"projects\":{\"tier_access\":\"1,2,3,4,5\",\"follow_up\":false,\"show_all\":true,\"add\":false,\"delete\":false,\"close\":false,\"show_lte_bands_table\":true,\"schedule\":true,\"schedule_overview\":true,\"pc_v\":true},\"tabs\":{\"Summary\":[true,\"RW\"],\"Device Specification\":[true,\"RW\"],\"Scope Matrix\":[true,\"HIDE\"],\"Design Package\":[true,\"RW\"],\"TRP\":[false,\"HIDE\"],\"Additional Information\":[true,\"RW\"],\"Project Assets\":[true,\"RW\"],\"Audit Data\":[true,\"RW\"]}}','Audit user with Read and Observe Permissions'); 
INSERT INTO `project_charter_2`.`groups` (`name`, `preferences`,`description`) VALUES ('AUDIT USER RO', '{\"projects\":{\"tier_access\":\"1,2,3,4,5\",\"follow_up\":false,\"show_all\":true,\"add\":false,\"delete\":false,\"close\":false,\"show_lte_bands_table\":true,\"schedule\":true,\"schedule_overview\":true,\"pc_v\":false},\"tabs\":{\"Summary\":[true,\"RO\"],\"Device Specification\":[true,\"RO\"],\"Scope Matrix\":[true,\"HIDE\"],\"Design Package\":[true,\"RO\"],\"TRP\":[false,\"HIDE\"],\"Additional Information\":[true,\"RO\"],\"Audit Data\":[true,\"RW\"]}}','Audit user with Read and Observe Permissions'); 
#831 Added the audit button on project view screen for model_number and other project items based on user's audit permission. (User form Audit USER RW, Audit USER RO groupd would see this button).
#832 Added bootstrap modal when user click on audit button on project view screen to caputre the audit results.
#833 Added form validation to handle Fail scenario for audit. User will see a message if tries to fail audit without providinga  comment.
#834 Added functionality to update the Audit button glyphicons based on the status provided while auditing.
#835 Added the ajax call to submit the Audit form results to server.
#836 Updated the project_items table to save data for Audit results and Added new function AduitData under project charter module to process and save the data in database for audit results.
ALTER TABLE `project_charter_2`.`projects_items` 
  ADD COLUMN `audit_data_status` VARCHAR (20) NOT NULL COMMENT 'Audit Data status' AFTER `data_verification_history`,
  ADD COLUMN `audit_data_user_id` INT (11) NULL COMMENT 'Who last audited the data' AFTER `audit_data_status`,
  ADD COLUMN `audit_data_date` DATETIME NULL COMMENT 'When was the data last audited' AFTER `audit_data_user_id`,
  ADD COLUMN `audit_data_comment` LONGTEXT NULL COMMENT 'Comment provide while auditing' AFTER `audit_data_date`,
  ADD COLUMN `audit_data_history` TEXT NULL COMMENT 'History of audit data' AFTER `audit_data_comment` ;
#837 Added functionality to update the Audit modal with the Audit_history returned form the Ajax call.
#838 Added functionality to show the message returned from the ajax call on the modal. (Message could be for success or failure)
#839 Update the app_projects_items_data function to get the saved data for newly added fields for audit data in project_items. (audit_data_status,audit_data_user_id,audit_data_date,audit_data_comment,audit_data_history)
#840 Added functionality to update the Aduit button glyphicons based on the status and the comment returned from backend.
#841 Added fucntionality to add the table for audit history returned form backed to audit modal. so when user click on audit modal button if there is a history available the modal will have it shown in tabular form.
#842 Added a check before submitting audit data to backend to see if the actual value for that field is saved in DB or not. User can not audit data without saving actual value for field itself.
#843 Added a check to see if the field was being updated after audit and add added an identifier to audit button(Orange color)
#844 Update Language file to get all the strings (Messages, Modal header)
#845 Added audit data fields for model_number in projects table.
ALTER TABLE `project_charter_2`.`projects` 
  ADD COLUMN `model_audit_data_status` VARCHAR (20) NULL COMMENT 'Audit Data status' AFTER `telus_link`,
  ADD COLUMN `model_audit_data_user_id` INT (11) NULL COMMENT 'Who last audited the data' AFTER `model_audit_data_status`,
  ADD COLUMN `model_audit_data_date` DATETIME NULL COMMENT 'When was the data last audited' AFTER `model_audit_data_user_id`,
  ADD COLUMN `model_audit_data_comment` LONGTEXT NULL COMMENT 'Comment provide while auditing' AFTER `model_audit_data_date`,
  ADD COLUMN `model_audit_data_history` TEXT NULL COMMENT 'History of audit data' AFTER `model_audit_data_comment` ;
#846 "force custom.css to update by adding ?SVN=261 (Template-> template.header.php.

06-Dec-2016 Vikas
#847 Changed the logic to handle the Audit history. Updated from replacing the '[,]' and concatenating together now holding it as an array and then converting to json. (module->class.charter.php-> AuditData())
#848,849,850,856,857 Update the language file for the following fields (languages->en->lang.system.php)
#audit data request success
	'audit_request_save' => 'Audit result has been saved.',
	#Audit no comment on fail
	'audit_no_comment' => 'Please provide a comment for failure in the textbox.',
	#Audit field has no value saved
	'audit_no_value_error' => 'Audit can not be performed on fields without having the values saved.',
	#Audit input label
	'audit_input_label' => 'Comment',
	#Audit input placeholder
	'audit_input_placeholder' => 'Please provide your comment here',
	#Audit modal heading text 
	'audit_header_text_RW' => 'Please audit this field by selecting the appropriate button.  Click on "Close" button to dismiss the audit form.',
	'audit_header_text_RO' => 'Audit Result History.' 
#851 Updated the loop for showing the audit data history in reverse order. ( added array_reverse and reverse function before looping through)
#852 Updated the permissions for Audit RO Group, added permissions to have access to the asses tab as well.
UPDATE `project_charter_2`.`groups` SET   `preferences` = '{\"projects\":{\"tier_access\":\"1,2,3,4,5\",\"follow_up\":false,\"show_all\":true,\"add\":false,\"delete\":false,\"close\":false,\"show_lte_bands_table\":true,\"schedule\":true,\"schedule_overview\":true,\"pc_v\":false},\"tabs\":{\"Summary\":[true,\"RO\"],\"Device Specification\":[true,\"RO\"],\"Scope Matrix\":[true,\"HIDE\"],\"Design Package\":[true,\"RO\"],\"TRP\":[false,\"HIDE\"],\"Additional Information\":[true,\"RO\"],\"Project Assets\":[true,\"RO\"],\"Audit Data\":[true,\"RO\"]}}' WHERE `group_id` = '25' ;
#853 Updated the UI of the summary tab, now the left side options are in tabular form same as the apn section, Now instead of hiding fields based on the Tier selection and other dependent options like Consumer type we are disabling the fields and enables them just before submitting the form data to server because if we do not enable them before submissions it would not send even the field name to the server which causes issue. (updated section on tier change, on project type change, on consumer/m2m change)
#854 Now the width of the columns is adjusted based on the audit permissions for user, if user has no audit permission then the space is added to other columns and now we have made example and comment width same so the small examples won't wrap to next line.
#855 Audit on empty fields. Now checking the field values on creating the project template if no value is saved for the audit file user will get error message when click on Audit button, Removed the check from the backend (AuditData()) unnecessary code.
#858 Updated the Button color in case the audit was failed and user updated the field after audit, now the button color remains red to notify that the audit was failed and added span class with orange color and white exclamation sign to notify user that field was updated after audit was being failed for the field.
#859 Added an accordion div under project info section to provide information about the different icons and button colors of audit button. (template.project.charter.php)
#860 Updated the logic to decide whether user has Audit permission or not. Now Audit user can have two set of permissions 1. To perform audit RW permissions 2. Just the Read only permissions for Audit. Audit Data":[true,"RO"], boolean decides if has audit access or not and other string decides what kind of permissions user have for audit 'RW' or "RO' (templates->template.charters.php)
#861 Databases changes require to publish the Audit functionality
ALTER TABLE Projects_Item, projects, groups
Projects_item table
ALTER TABLE `project_charter_2`.`projects_items` 
  ADD COLUMN `audit_data_status` VARCHAR (20) NOT NULL COMMENT 'Audit Data status' AFTER `data_verification_history`,
  ADD COLUMN `audit_data_user_id` INT (11) NULL COMMENT 'Who last audited the data' AFTER `audit_data_status`,
  ADD COLUMN `audit_data_date` DATETIME NULL COMMENT 'When was the data last audited' AFTER `audit_data_user_id`,
  ADD COLUMN `audit_data_comment` LONGTEXT NULL COMMENT 'Comment provide while auditing' AFTER `audit_data_date`,
  ADD COLUMN `audit_data_history` TEXT NULL COMMENT 'History of audit data' AFTER `audit_data_comment` ;
  
  Projects table
ALTER TABLE `project_charter_2`.`projects` 
  ADD COLUMN `model_audit_data_status` VARCHAR (20) NULL COMMENT 'Audit Data status' AFTER `telus_link`,
  ADD COLUMN `model_audit_data_user_id` INT (11) NULL COMMENT 'Who last audited the data' AFTER `model_audit_data_status`,
  ADD COLUMN `model_audit_data_date` DATETIME NULL COMMENT 'When was the data last audited' AFTER `model_audit_data_user_id`,
  ADD COLUMN `model_audit_data_comment` LONGTEXT NULL COMMENT 'Comment provide while auditing' AFTER `model_audit_data_date`,
  ADD COLUMN `model_audit_data_history` TEXT NULL COMMENT 'History of audit data' AFTER `model_audit_data_comment` ;
  
  Groups table:
 INSERT INTO `project_charter_2`.`groups` (`name`, `preferences`,`description`) VALUES ('AUDIT USER RW', '{\"projects\":{\"tier_access\":\"1,2,3,4,5\",\"follow_up\":false,\"show_all\":true,\"add\":false,\"delete\":false,\"close\":false,\"show_lte_bands_table\":true,\"schedule\":true,\"schedule_overview\":true,\"pc_v\":true},\"tabs\":{\"Summary\":[true,\"RW\"],\"Device Specification\":[true,\"RW\"],\"Scope Matrix\":[true,\"HIDE\"],\"Design Package\":[true,\"RW\"],\"TRP\":[false,\"HIDE\"],\"Additional Information\":[true,\"RW\"],\"Project Assets\":[true,\"RW\"],\"Audit Data\":[true,\"RW\"]}}','Audit user with Read and Write Permissions'); 
INSERT INTO `project_charter_2`.`groups` (`name`, `preferences`,`description`) VALUES ('AUDIT USER RO', '{\"projects\":{\"tier_access\":\"1,2,3,4,5\",\"follow_up\":false,\"show_all\":true,\"add\":false,\"delete\":false,\"close\":false,\"show_lte_bands_table\":true,\"schedule\":true,\"schedule_overview\":true,\"pc_v\":false},\"tabs\":{\"Summary\":[true,\"RO\"],\"Device Specification\":[true,\"RO\"],\"Scope Matrix\":[true,\"HIDE\"],\"Design Package\":[true,\"RO\"],\"TRP\":[false,\"HIDE\"],\"Additional Information\":[true,\"RO\"],\"Project Assets\":[true,\"RO\"],\"Audit Data\":[true,\"RO\"]}}','Audit user with Read and Observe Permissions'); 


10-Jan-2017 Vikas
#862 Updated the logic to save the Audit results in Database. Now we have a separate table to hold audit results per item and every audit would create a new row.
DB Changes:  
CREATE TABLE `project_charter_2`.`projects_items_audit` (
  `audit_id` INT (11) NOT NULL AUTO_INCREMENT,
  `item_id` INT (11),
  `project_id` INT (11),
  `audit_status` VARCHAR (255),
  `audit_date` DATETIME,
  `audit_comment` TEXT,
  `audit_user_id` INT (11),
  PRIMARY KEY (`audit_id`)
) ;

#863 Updated AuditData method in class.charter.php now it would just insert the audit data as a new record and return back an array of all the records for the item audited.
#864 Updated get_audit_history to get_audit_history_by_item which would return all the Audit History rows as an array for an Item. 
#865 Created a new function audit_results_by_project to get all the audit results for a project to populate information on creation of Project view.
#866 Updated app_projects_items_data  and app_projects_data functions to get audit results using audit_results_by_project and return back with the other project data.
#867 Added Audit functionality to OEM and Device type field on Summary tab.
#868 Update the logic to select 'Not Applicable' when some filed is disabled on summary tab. Updated the functions class to add not applicable fields for Release type, Device Type, Telus Link, Certification Reuse.
DB Changes Required
ALTER TABLE `project_charter_2`.`projects` 
  CHANGE `device_type` `device_type` ENUM (
    'Handheld',
    'Notebook',
    'Module',
    'Specialty',
    'Modem',
    'Router',
    'Tablet',
    'MIK',
    'SmartHub',
    'WHP',
    'Not Applicable'
  ) CHARSET utf8 COLLATE utf8_general_ci NULL,
  CHANGE `release_type` `release_type` ENUM (
    'Maintenance Release',
    'Operating System Release',
    'Security Patch Maintenance Release',
    'Not Applicable'
  ) CHARSET utf8 COLLATE utf8_general_ci NULL,
  CHANGE `certification_reuse` `certification_reuse` ENUM (
    'Standalone',
    'Module',
    'Integration',
    'Not Applicable'
  ) CHARSET utf8 COLLATE utf8_general_ci NULL,
  CHANGE `telus_link` `telus_link` VARCHAR (20) CHARSET utf8 COLLATE utf8_general_ci NULL COMMENT 'TELUS Link in-scope?' ;
#869 Added the logic to notify user what fields are mandatory for Auditing.
	  $_audit_mandatory_fields = array(
		  "model_number" => "Model Number","oem_codename" => "OEM Codename",
		"device_type" => "Device Type", "1118" => "Max. Bandwidth",
		  "1119" => "TELUS SUPL","988" => "TTY",1120" => "SIM Type","990" => "HAC",
		 "16" => "HSPA 3GPP Release","1116" => "LTE 3GPP Release","17" => "HSDPA",
		"18" => "HSUPA","15"=>GSM / GPRS / EDGE Bands Supported",
		"14" => "UMTS Bands Supported", "928" => "LTE Bands Supported",
		 "930" => "Highest LTE Category","935" => "HD Voice","19" => "MOCN",
		"63" => "A-GPS",  "927" => "Dual Carrier (DC) or the bands",  "1115" => "CA",
		 "1117" => "LTE Bands with IC Approval", "1131" => "Hardware Version"
	);
#870 Updated CloseProject method in class.charter.php to fix the issue of project being shown in draft mode if it's closed by General user.
#871 Final changes we need to amke to DB for Audit Functionality
Table : projects_items_audit
CREATE TABLE `project_charter_2`.`projects_items_audit` (
  `audit_id` INT (11) NOT NULL AUTO_INCREMENT,
  `item_id` INT (11),
  `project_id` INT (11),
  `audit_status` VARCHAR (255),
  `audit_date` DATETIME,
  `audit_comment` TEXT,
  `audit_user_id` INT (11),
  PRIMARY KEY (`audit_id`)
) ;
#Alter Data types in proejcts table
ALTER TABLE `project_charter_2`.`projects` 
  CHANGE `device_type` `device_type` ENUM (
    'Handheld',
    'Notebook',
    'Module',
    'Specialty',
    'Modem',
    'Router',
    'Tablet',
    'MIK',
    'SmartHub',
    'WHP',
    'Not Applicable'
  ) CHARSET utf8 COLLATE utf8_general_ci NULL,
  CHANGE `release_type` `release_type` ENUM (
    'Maintenance Release',
    'Operating System Release',
    'Security Patch Maintenance Release',
    'Not Applicable'
  ) CHARSET utf8 COLLATE utf8_general_ci NULL,
  CHANGE `certification_reuse` `certification_reuse` ENUM (
    'Standalone',
    'Module',
    'Integration',
    'Not Applicable'
  ) CHARSET utf8 COLLATE utf8_general_ci NULL,
  CHANGE `telus_link` `telus_link` VARCHAR (20) CHARSET utf8 COLLATE utf8_general_ci NULL COMMENT 'TELUS Link in-scope?';

10-Jan-2017 Vikas
#872 PCV update fix. Removed the extra Hidden input field which was causing not to submit the PCV update values when user updates the PCV passed fields.

16-Jan-2017 Vikas
#872 Added new column to 'categories_items' table to store if the Item is mandatory for audit or not. Now user can make a field mandatory for audit from admin panel same as we do fo DATA PCV.
DB Changes: 
ALTER TABLE `project_charter_2`.`categories_items` 
ADD COLUMN `audit_data_verification` TINYINT(1) DEFAULT 0 NULL 
COMMENT 'Indicate whether this field is mandatory for audit or not.' 
AFTER `data_verification`; 

UPDATE categories_items SET audit_data_verification = 1 WHERE item_id IN (1119,988,1120,990,16,1116,17,18,15,14,928,930,935,19,63,927,1115,1117,1131,1118)
Methods and files updated for admin changes: CategoriesItemsSave => class.index.php, template.index.categories_items.form.php, template.index.categories_items.php 
#873 Now using string_get_word() function for all the string on template.charter.php
#875 Removed the unused variable which were initiated for no reason.eg $_model_span_comment_badge, $_model_entered_comment, $_model_icon_text
#876 Updated the logic to handle the Audit permissions for a user. In groups table just need to add a new parameter like  "audit_data" : "RO" / "audit_data" : "RW", based on this now we can decide if user has permissions or not at the first palce an dif yes what kind of permissions user has.
#877 Created a function to load templates for the fields on summary tab which requires Audit data.
#879 Updated the 'app_project_data' and 'audit_results_by_project', now if we don't have project id available then audit_results_by_project return false and in app_project_data method we are only adding if we receive result  from audit_results_by_project.
#880 Updated the 'app_projects_items_data' and 'audit_results_by_project', now if we don't have project id available then audit_results_by_project return false and in app_projects_items_data method we are only adding if we receive result  from audit_results_by_project.

18-Jan-2017 Vikas Kaler
#879 Updated app_projects_data method now it will call audit_results_by_project only if id is set. Removed project_id initialization to null from audit_results_by_project.
#880 Updated app_projects_items_data method now it will call audit_results_by_project only if id is set.
#881 Updated the UI for summary tab on project creation page.
#882 Now backdrop div would stay for 1 second every time we change the Tier or we update the audit results.
#883 Updated table on summary tab so the last two rows would have borders at bottom.
#884 Updated the logic to change the Telus link value to 'Not Applicable' if device is M2M.
#885 Created new custom class to add icon to audit button in case when audit is fail and user update the field value, now it looks little better than before. 
#886 Fixed the issue of not having history data if user does not have permissions to see the history tab. Now if user has Audit permissions we would get the history data to make our calculation regardless of the history tab permissions.
#888 Fixed the issue of selecting Not applicable for Maintenance release type every time when we load project. Now it select the value returned from Database.

19-Jan-2017 Vikas Kaler
#888 Fixed the issue of selecting Not applicable for Maintenance release type every time when we load project. Now it select the value returned from Database. Now it would always remain enabled unless the project type is 'New'. Earlier we were hiding it for few Tier types which was causing issue.
#891,892,893 Updated the logic of validation before submitting the form data. Now it would trigger issue if the field is not disabled for required field and the value is either empty or 'Not Applicable'.
#894, 896, 897 Updated the logic of validation before submitting field on project creation page. Now if user click on save button it would trigger error if required field value is given. In case of Disabled fields no validation will be forced.
#895 update the string to show the correct error message in case OEM field is left empty on form submission.
#900 Moved the Consumer/M2M and Telus link options to the top on both project creation and project edit page.
#902 Update the css file and the header file to include the new css changes

20-Jan-2017 Iris
#906 Fixed the bug where Maintenance Release "release_id" field did not show up on MR projects.  

25-Jan-2017 Vikas Kaler
#907 Fixed the bug where Consumer/M2M was saving as 'Not Applicable' when nothing is selected in Draft mode. Now it would save the empty value.
#908 Telus Link would now save 'No' instead of 'Not Applicable' when the field is disabled/ M2M is selected.

25-Jan-2017 Vikas Kaler
#910 Telus Link would now save 'No' instead of 'Not Applicable' when the field is disabled/ M2M is selected on new project page.

26-Jan-2017
#911 Implemented validation for SVN number field on additional information tab, earlier it was a free text field which was accepting any user value, but now it would accept only 2 digit number within a range of 01-99. No other character is a valid character for it.

27-Jan-2017
#912 Fixed the issue where if user entered SVN number as 0 the tool was automatically making it 00 on focusout. Now if user enter 0 for SVN number the moment users focus goes out of the input box the value will be removed and cursor focus will go back to the SVN number input box.

30-Jan-2017
#912 Fixed the issue of SVN number accepting value 00, now it would make the field blank on focusout,  if user enter 0 or 00. 

02-Feb-2017
#914 Modified.  Changed the Maintenance Release Type options names to following:
- Maintenance Release-->Bug Fix-MR
- Operating System Release-->OS-MR
- Security Patch Maintenance Release-->SMR

Database Changes:
i.add the new options to the enum list for release_type
ALTER TABLE `project_charter_2`.`projects` CHANGE `release_type` `release_type` ENUM('Maintenance Release','Operating System Release','Security Patch Maintenance Release','Not Applicable','Bug Fix-MR','OS-MR','SMR') CHARSET utf8 COLLATE utf8_general_ci NULL; 

ii. translate the existing projects field value to new option names
UPDATE projects
SET release_type="Bug Fix-MR"
WHERE release_type="Maintenance Release"

UPDATE projects
SET release_type="OS-MR"
WHERE release_type="Operating System Release"

UPDATE projects
SET release_type="SMR"
WHERE release_type="Security Patch Maintenance Release"

iii. remove the old options from the enum list
ALTER TABLE `project_charter_2`.`projects` CHANGE `release_type` `release_type` ENUM('Not Applicable','Bug Fix-MR','OS-MR','SMR') CHARSET utf8 COLLATE utf8_general_ci NULL; 

06-Feb-2017 Iris
#916 Modified Device Type dropdown options.  removed the option "Router".  Updated all projects with device_type="Router" to "Modem" instead.
UPDATE projects
SET device_type="Modem"
WHERE device_type="Router"

08-Feb-2017 Iris
#919 Bug Fixed.  
Bug:  If a project was previously saved with Tier=PT-DO and Certification Reuse=Standalone, when Device Lead tries to modify and save the form, the form will force Certification Reuse=Blank, and the javascript form validation will throw error when validating the field Certification Reuse.
Solution: Fixed by including "Not Applicable" as an option on the Certification Reuse dropdown field.  So the form can force Certification reuse to "Not Applicable" instead of blank when there is a Tier dependent logic happening.

10-Feb-2017 Iris
#924 Bug Fixed.
Bug: Clone PC-V button did not show up for SMR projects.
Fixed.  PHP logic was looking for the old Maintenance release type string "Security Maintenance Release" instead of the new string "SMR".  Fixed by looking for maintenance release type = "SMR".  Button will now show up for SMR projects.

14-Feb-2017 Iris
#925 Bug Fixed.
Bug: Device Leads has RW permission to Model Number field on Summary Tab.  However, the field is showing as readonly.
Fixed.  added PHP logic to consider whether the user has RW permission to the model number field.  If yes, then it will open up the field for editing.

02-May-2017	Vikas
#927 Created a function which return all the Latest MR's.
#928 Created a function which returns all the projects to which user has access (check_user_project_access).
#929 Created a function to check if the accessed project is the latest Release.
#930 Updated Main method in class.index.php to use the newly created function to get project list to which user has access, rather using the SQL query.
#931 Created a check on loading of user access page to show data in read only mode if the requested project is not a latest MR.
#932 Updated function app_user_project_access function to use check_user_project_access function to get all the projects to which user has access.

04-May-2017 Vikas
#933,935 Replaced get_siblings_by_parent_ids and get_siblings_by_parent_id functions with get_all_releases_ids_by_parent function and updated the structure of returned array so we don't need to get the array keys after..
#934 Updated functions to use the $_sql_array to use sql_build_query method from DB core class.
#935 Update the SQL query for get_all_latest_releases function to get the latest releases from SQL itself.
#936 Update the name of check_user_project_access to get_all_accessible_projects_for_user. 

09-May-2017 Vikas
#942 Updated the get_all_latest_releases function to return Parent id along with project id  and optimized the performance.
#943 Updated is_latest_mr to get the latest releases using the get_all_latest_releases function. 

11-May-2017 Vikas
#944 Updated the sql query "SELECT p.parent_id, p.release_id, p.project_id
FROM projects AS p JOIN (SELECT MAX(release_id) AS release_id,parent_id AS parent_id FROM projects WHERE parent_id<>0 GROUP BY parent_id
) MAX ON p.release_id=MAX.release_id AND p.parent_id=MAX.parent_id WHERE p.parent_id<>0 ORDER BY parent_id" 
to get the latest releases in get_all_latest_releases function.

15-May-2017 Vikas 
#945 Updated the is_latest function to check against only the provided project id, rather getting all the latest_release and comparing the provided project id.

16-May-2017 Vikas
#946 Updated the SQL query in is_latest function now we make only one SQL request to fetch the latest MR.

18-May-2017 Vikas
#959 Updated the is_latest function to get only one record from DB.
#960 Removed Save button on user access page if accessed project is not the latest release.

18-May-2017 Vikas
#961 Updated the message when user tried to update user access for old releases.

18-May-2017 Vikas
#962 Fixed the issue of app crash when user doesn't have access to any project.

30-May-2017 Iris
#963 Bug Fixed.
Bug: When user type double quote into project field comment text box, the comment will be cutoff after the double quote.
Fix: replaced double quote with html entities when saving to database.

19-Jun-2017 Iris
#964 Improved WO Management Tool page loading speed
#965 Fixed "No Invoice Price" filter on WO Management Tool page

19-Jun-2017 Iris
#966 Fixed "No Invoice Price" to show all WOs instead of only 50.

19-Jun-2017 Iris
#967 Improved page loading speed on Schedule Overview page.
#968 Fixed error on displaying TRP Scope on Schedule Overview page.

14-Jul-2017 Iris
#969-976 Added new project status "BACKFILL"
ALTER TABLE `project_charter_2`.`projects` CHANGE `status` `status` ENUM('OPEN','CLOSED','CANCELLED','BACKFILL') CHARSET utf8 COLLATE utf8_general_ci DEFAULT 'OPEN' NOT NULL COMMENT 'Project Status [1:Open,2:Closed]'; 
#977 Added.  Now all open/close projects action will be included into the project history tab.

21-Jul-2017 Iris
#979 Added item source "lte_category_dl".  This item will be pulling options from new table info_lte_cat_dl
#980 Added item source "lte_category_ul".  This item will be pulling options from new table info_lte_cat_ul

02-Aug-2017 Iris
#981 Modified.  Increased maximum CA combo to 384.

03-Aug-2017 Iris
#982 Modified.  Now when cloning MR release project, all PC-V results will also be cloned.

10-Aug-2017 Iris
#983 Modified.  Now when cloning MR release project, PC-V test results will not be cloned for items under Additional Information tab->project closure checklist

31-Aug-2017 Iris
#991 Improved loading speed by using more efficient SQL query in Charter Main() function.

05-Sep-2017 Iris
#992 Improved Project Edit page loading speed.  Improved the design of Carrier Aggregation fields efficiency.

05-Sep-2017 Iris
#993 Fixed the download link for project assets items with multiple files uploaded.  Read-only links now display as separated links for each attachment.

08-Sep-2017 Iris
#996 Added MR-VoLTE Enablement choice under Maintenance Release Type field.
ALTER TABLE `project_charter_2`.`projects` CHANGE `release_type` `release_type` ENUM('Not Applicable','Bug Fix-MR','OS-MR','SMR','MR-VoLTE Enablement') CHARSET utf8 COLLATE utf8_general_ci NULL; 

11-Sep-2017 Iris
#994 Modified MR Clone logic.  Now when cloning new MR, it will no longer clone Project Assets items.

20-Sep-2017 Iris
#997 Added MR Release Type information on Project List page.

28-Sep-2017 Iris
#998,999,1006 Updated Header Nav Menu
#1000-1005 added Search feature with TA & TIP Document search feature.

29-Sep-2017 Iris
#998 Modified Header template to force client to download new bootstrap.css.

02-Oct-2017 Iris
#1007 Fixed bug on template import, where it will wipe out the entire uploads/charters folder where it is shared with assets upload feature.  update the template import function to use uploads/temp/ folder instead.

30-Oct-2017 Iris
#1008-1026 Added "Project Data" Search feature.
#1021 removed "tutorial" button from header menu

02-Nov-2017 Iris
#1030-1036 Added Log Parser Module and Anritsu CA parser feature
INSERT INTO `project_charter_2`.`modules_public` (`name`, `class`, `description`, `menu_alias`, `show_on_menu`, `query_string`, `css_class`, `selectable`, `enabled`) VALUES ('parser', 'parser', 'Log Parser', 'system_menu_parser', '1', 'do=main', 'menu-item-parser', '1', '1'); 

16-Nov-2017 Iris
#1037-1048, 1051,1052.  Added new CA field.

02-Jan-2018 Iris
#1054 Fixed Parser bug.  The parser is now able to parse CA combinations that uses same band more than once.

02-Jan-2018 Iris
#1055,1056 Fixed importer bug.  The CA importer is now able to parse CA combinations that uses same band more than once.

03-Jan-2018 Iris
#1049 Updated PCV function to support ca_excel field
#1053 Added "retry button' for Anristsu Log page.

11-Jan-2018 Iris
#1060 Increased PHP memory limit for upload_anristsu_CA function that parse UE Capability log from Anristsu.

11-Jan-2018 Iris
#1057-1059,#1061 Added Schedule Overview-TA Date tab.

15-Jan-2018 Iris
#1062 Modified Parser tool to sort CA configurations by band numbers.

17-Jan-2018 Iris
#1063 Modified attachment upload field to allow csv, xls, xlsx file types.

17-Jan-2018 Iris
#1071 Modified the Anritsu parser code efficiency.

18-Jan-2018 Iris
#1072 Modified Anritsu log parser to support band 65-256.

22-Jan-2018 Iris
#1073 multi_brand option items will now be in alignment in wide screen resolution.

29-Jan-2018 Iris
#1064-1069,1076,1077 Added Backfill Tool
#1070 Added "Backfill Tool" checkbox in Admin->User form to control which user has access to Backfill Tool.
INSERT INTO `project_charter_2`.`info_modules` (`alias`, `name`, `description`, `enabled`, `super_admin`) VALUES ('bulk_backfill', 'Backfill Tool', 'Tool for backfilling by cloning data from one release to other releases within same project.', '1', '1'); 

01-Feb-2018 Iris
#1079 Fixed bug on Project Data Search module.  Project data value matched on LAUNCH value but with different value on latest MR will now show warning icon.

01-Feb-2018 Iris
#1080 Fixed bug on Project Data Search module.  Warning icon will now show the latest release name.

01-Feb-2018 Iris
#1081 Fixed bug on Project Data SEarch module, where it does not show project basic data on matched reuslts.

08-Feb-2018 Iris
#1074 Increased CA table preview BCS column width
#1075 Bug fixed.  Now when user expanded the CA table preview and move to another tab, the CA table preview will close automatically.
#1082  Enabled Backfill tool to work on ALL projects.

28-Feb-2018 Iris
#1083 upgraded CA parser to support R11 combos.

28-Feb-2018 Iris
#1084 Fixed bug where user cannot download the CA parser table into Excel format.

06-Mar-2018 Iris
#1086-1091 Added new Anritsu LTE Bands parser.

07-Mar-2018 Iris
#1092 Modified.  LTE bands without MIMO info will display 'twoLayers' by default on LTE band parser
#1093 Modified.  LTE band parser will display bands in numeric order
#1094 Modified.  CA parser will display CA combo in acending order for the following parameters priority combo length/band numeric number/band class/pcc
#1095 Modified.  CA parser will no longer display single band with band class=A.

15-Mar-2018 Iris
#1111 Modified.  Now when cloning new MR, it will not clone any project assets fields.

20-Mar-2018 Iris
#1112-1114 Added "Direction" column for CA Parser and CA field.

20-Mar-2018 Iris
#1115 Modified.  Now everytime when we update the site_application_version number on configuration table, it will trigger the client side to download the latest css file.

20-Mar-2018 Iris
#1116-1120 Added "Search Logs" feature.  Where user can search for log files by vendor/project name/model number.

21-Mar-2018 Iris
#1121 Fixed CA Parser bug on R11 combos and reversed combos.

22-Mar-2018 Iris
#1122 Modified CA excel field to be able to select Supported/Not supported.

29-Mar-2018 Iris
#1123 Modified.  Now when cloning new MR, items 1123,1124,1125 under Project Closure Checklist will keep PC-V data from previous release.

04-Apr-2018 Iris
#1124 Modified Bulk backfill logic to insert items one by one instead of multi-insert in one single query.

09-Apr-2018 Iris
#1125 Bug fixed.  Now Read-only projects with will CA Excel download button.
#1126 Bug fixed.  Now read-only projects will show the saved data of "Not Supported" under CA field.

10-Apr-2018 Iris
#1127 Bug fixed.  Now log search page's pagination will redirect to log search pages isntaed of ta_tip pages.

30-Apr-2018 Iris
#1128 Modified.  now CA parser will double check for MIMO fourLayer support from v10i0 array.

11-May-2018 Iris
#1129 Bug fixed.  Now LTE parser will be able to display MIMO info for LTE bands with class A in CA combo.

14-May-2018 Iris
#1096-1110 Added LTE band excel field type.  Now user can import LTE bands support using Excel template.

16-May-2018 Iris
#1130 Fixed.  Now Scope of Testing column will show all inscope area names in WO report even when certification_reuse is Not Applicable.
#1131 Fixed.  Now TRP columns will include TRP areas across all versions in WO report.
#1132 Modified.  Now TRP columns that are not in use will not show up in the WO report.

30-May-2018 Iris
#1132-1135 Added "Mandatory field to indicate whether category item field is mandatory or not.  (separate mandatory and PC-V definition).
ALTER TABLE `project_charter_2`.`categories_items` ADD COLUMN `mandatory` TINYINT(1) DEFAULT 0 NULL COMMENT 'Indicate whether this field is mandatory or not.' AFTER `platforms`; 
# modify all fields to be mandatory where it requires data_verification
UPDATE categories_items
SET mandatory=1
WHERE data_verification=1

30-May-2018 Iris
#1136-1137 added new field type "FGI".  field only accept 32 bit binary string.  (0 and 1.  will remove whitespace automatically).

30-May-2018 Iris
#1138 upgraded project search feature to support FGI fields to be able to show 32 bits field data.

31-May-2018 Iris
#1139-1146 added FGI fields support in Projet Data search feature.

14-Jun-2018 Iris
#1147 Bug fixed.  Now user will be able to import LTE Bands excel onto LTE excel fields.

18-Jun-2018 Iris
#1148 Modified.  Now FGI field type will accept "N/A" value.  User can either enter "N/A", or use checkbox to select "N/A".

20-Jun-2018 Iris
#1149 Updated.  Now Bands information tab will display Carrier Aggregation table based on the new ca_excel field type.
#1150 Fixed.  Now FGI fields will be able to save N/A values by using the N/A checkboxes.

25-Jun-2018 Iris
#1151-1153 Updated.  Now LTE Bands table in Bands Info tab will include MIMO info and the new excel_lte fields.  Will also show regional support HOME/ASIA/EUROPE.

05-Jul-2018 Iris
#1154 Fixed.  Now CA Parser will not pickup incorrect MIMO to fill CA 128 combos outside of the original array.

09-Jul-2018 Iris
#1155-1160 Updated.  Now CA Parser will stop scanning when a targeted array is closed on the anritsu log, instead of scanning until the bottom of the sheet.
#1161 Updated.  Now added v11d0 loop search to cover MIMO fourLayer double check for combos 129 and up.  while v10i0 will take care of combo 1-128.
#1162-1163 Updated.  Now LTE Parser will stop scanning when a targeted array is closed on the anritsu log, instead of scanning until the bottom of the sheet.

12-Jul-2018 Iris
#1164 Update Status Update email template's distribution list default recipients selections.

17-Jul-2018 Iris
#1165 Modified.  Added DEVICE M2M user group in Status Updat email template's distribution list.

31-Jul-2018 Iris
#1166 Fixed.  Now MR project that uses different Tier compared to Launch release will display correctly in Project List page.

04-Sep-2018 Iris
#1172 Modified.  Now the existing Project Data FGI search criteria options will only appear if the selected item is #1171.

10-Sep-2018 Iris
#1167-1171,1173-1180 Added.  Added new feature to parse multiple field data from Anritsu Log into Additional Info->Test Result section.

27-Sep-2018 Iris
#1181 Added.  Added new FGI search method "Exact match". Available for all FGI fields.

03-Oct-2018 Iris
#1182 Added.  Added "Smartwatch" device type.

12-Oct-2018 Iris
#1183 Fixed.  Fixed the bug where project item in text format will grey out if the saved value is "N/A".

08-Nov-2018 Iris
#1184 Fixed.  Now disabled stakeholder labels will not show up on Summary tab.

14-Nov-2018 Iris
#1185-1186 Added test case count data into WO Excel report.

19-Nov-2018 Iris
#1187 Modified.  Included IoT Business Owner and IoT Project Manager group users into Status Update email recipient template.  These users are unchecked by default.

26-Nov-2018 Iris
#1188 Added.  Added test case count feature in WO system.  WO will now show total test cases for the selected scope in each brand and total of all brands.

10-Dec-2018 Iris
#1189 Added.  Added option 1.4 MHz under LTE Max Bandwidth.

03-Jan-2019 Iris
#1190 Fixed.  BUG: WO test case count displayed Launch V1 scope instead of MR-V1 scope on MR stage project.  Now fixed to display MR-V1 test case count on MR stage V1 phase.

14-Jan-2019 Iris
#1191 Modified.  Added "mr_only" filtering for project items.
ALTER TABLE `project_charter_2`.`categories_items` ADD COLUMN `mr_only` TINYINT(1) DEFAULT 0 NULL COMMENT 'Indicate wehther this field should appear in MR projects only' AFTER `audit_data_verification`; 

21-Jan-2019 Iris
#1192 Modified.  Added "MR-Technology Enablement" under MR release type

21-Jan-2019 Iris
#1193 Updated.  Added Test Case count information into WO Request/Approve/Cancel email notification.

21-Jan-2019 Iris
#1194,1195 Bugfix.  Bug: save date or send status update email will wipe out tc_count and eUAT selection data from existing WOs.  Bug fixed now.

21-Jan-2019 Iris
#1196 Modified.  Added project ID for project item search result.

28-Jan-2019 Iris
#1197 Added.  Added the following project fields from additional field to be displayed in Status Update email template.
#1131 Hardware version
#1132 Software version
#1133 SVN
#1140 Android Version
#1141 Baseband version
#1142 Build Number
#1172 Security Patch Level

01-Feb-2019 Iris
#1198 Added.  Added feature to retire APN option. 
ALTER TABLE `project_charter_2`.`info_apns` ADD COLUMN `enabled` TINYINT(1) DEFAULT 1 NULL AFTER `custom_order`; 

01-Feb-2019 Iris
#1199 Added.  Added FDD/TDD FGI-Rel10 items into the #1198 log parser.

07-Feb-2019 Iris
#1200 Modified.  Now the log import button under additional information tab will also insert a comment after log import.

18-Feb-2019 Iris
#1201 Modified.  Now the CA and LTE import feature under additional info tab will also insert a comment after log import.

20-Feb-2019 Iris
#1202 Added.  Added device category selection in project summary tab.
CREATE TABLE `project_charter_2`.`info_device_categories`( `device_category_id` TINYINT(4) NOT NULL AUTO_INCREMENT, `device_category_name` VARCHAR(50) NOT NULL, `custom_order` SMALLINT(6) NOT NULL DEFAULT 0, `bits` INT(11) NOT NULL, `preferences` TEXT, PRIMARY KEY (`device_category_id`) ); 
ALTER TABLE `project_charter_2`.`projects` ADD COLUMN `device_category_id` TINYINT(4) NULL AFTER `tier_id`; 
UPDATE projects SET device_category_id=1;

#1203-1204 Added.  Added Device Category filtering for Project Items.
ALTER TABLE `project_charter_2`.`categories_items` ADD COLUMN `device_categories` SMALLINT(6) DEFAULT 0 NOT NULL AFTER `platforms`; 
UPDATE categories_items SET device_categories = 7; 
 
#1205 Modified.  Stakeholder groups will show/hide base on Device Category selelction in summary tab.

##!release procedure
1) Create INFO_DEVICE_CATEGORIES table
CREATE TABLE `project_charter_2`.`info_device_categories`( `device_category_id` TINYINT(4) NOT NULL AUTO_INCREMENT, `device_category_name` VARCHAR(50) NOT NULL, `custom_order`

2) alter PROJECTS table add device_categories column
ALTER TABLE `project_charter_2`.`projects` ADD COLUMN `device_category_id` TINYINT(4) NULL AFTER `tier_id`; 

3) alter CATEGORIES_ITEMS table, add column device_categories column
ALTER TABLE `project_charter_2`.`categories_items` ADD COLUMN `device_categories` SMALLINT(6) DEFAULT 0 NOT NULL AFTER `platforms`; 

4) update CATEGORIES_ITEMS table set device_categories=7 (bits)
UPDATE categories_items SET device_categories = 7; 

5) modify PROJECTS_STAKEHOLDERS_LABELS label groups to 
- disable all SIM stakeholder groups
- show/hide stakeholder groups by device_categories
- disable SIM tier

6) upload new scripts to LIVE server

07-Mar-2019 Iris
#1213 bug fixed.  when user search against #928 (LTE bands) field.  If the earlier release match and the latest release has empty field, then it will cause SQL error.  Fixed the code by casting bits=0 if we got an empty field.

08-Mar-2019 Iris
#1214 bug fixed.  Now when saving the project, the Device Spec completion percentage will consider device category project items filtering and retired fields that were previously filled.

08-Mar-2019 Iris
#1215 bug fixed.  Now when the form save project details modification into history tab, it will strip out all styling html tags to avoid pgae error.

15-Mar-2019 Iris
#1216,1217 modified.  Now LTE band and CA combo fields will include the uploaded filename in the auto comment after import.

15-Mar-2019 Iris
#1218 modified.  We'll delete the following items when cloning new MR.  As they are always different on new releases#1132    Software Version 
#1133    SVN Number
#1141    Baseband Version
#1142    Build Number
#1172    Security Patch Level
#1223    MR FOTA Date

18-Mar-2019 Iris
#1219 Modified.  Reduced Project Info section to one line only in Project view/Edit page.
#1220 Modified.  modified Audit data legend to be hidden by default.  Can be expand with a button at the top of the page.

18-Mar-2019 Iris
#1221 Modified.  retired Certification Reuse field for new projects.  For old existing projects, the field will still show up.
#1222 Modified.  If user select Module for Device Category, then the form will automatically select Module for Device Type.

25-Mar-2019 Iris
#1223-1236add support for new tiers T1/T2/T3
Database launch procedures:
1) Insert new Tiers T1/T2/T3
INSERT INTO `project_charter_2`.`info_tiers` (`tier_name`, `custom_order`, `bits`, `preferences`) VALUES ('T1', '7', '64', '{\"projects\":{\"email_notification\":[\"Iris.Wu@telus.com\"]}}'); 
INSERT INTO `project_charter_2`.`info_tiers` (`tier_name`, `custom_order`, `bits`, `preferences`) VALUES ('T2', '8', '128', '{\"projects\":{\"email_notification\":[\"Iris.Wu@telus.com\"]}}'); 
INSERT INTO `project_charter_2`.`info_tiers` (`tier_name`, `custom_order`, `bits`, `preferences`) VALUES ('T3', '9', '256', '{\"projects\":{\"email_notification\":[\"Iris.Wu@telus.com\"]}}'); 

2) include new Tiers in all platforms in info_application_platforms (all platforms included T1/T2/T3 "7,8,9")
3) include new Tiers in all info_project_types (all types includes T1/T2/T3 "7,8,9")

4) run the following to enable all vendors on all tiers
UPDATE info_vendors
SET preferences='{"ab":{"enabled":false},"ait":{"enabled":false},"budget_overview":{"enabled":false},"bulk_backfill":{"enabled":false},"consumer_project":{"enabled":false},"dit":{"enabled":false},"m2m_project":{"enabled":false},"pc":{"enabled":true,"tiers":[1,2,3,4,5,7,8,9]},"performance":{"enabled":false},"sit":{"enabled":false},"trp_price_list":{"enabled":false},"wo":{"enabled":false}}'

5) run the following to update all active project items to include the new tiers
/*
#all tiers
update categories_items
set tiers=479
WHERE tiers=31 AND enabled=1

#DO only
UPDATE categories_items
SET tiers=394
WHERE tiers=10 AND enabled=1

#all except for SFN
UPDATE categories_items
SET tiers=463
WHERE tiers=15 AND enabled=1

#all except for DO
UPDATE categories_items
SET tiers=469
WHERE tiers=21 AND enabled=1

#DO & SFN only
UPDATE categories_items
SET tiers=474
WHERE tiers=26 AND enabled=1

#disable all SIM only items
UPDATE categories_items
SET enabled=0
WHERE tiers=32 AND enabled=1

#all tiers
UPDATE categories_items
SET tiers=511
WHERE tiers=63 AND enabled=1
*/



6) disable old Tiers

05-Apr-2019 Iris
#1237 Fixed.  Now projects using new Tiers will pull TRP scope from PT-Vas when creating WO request.

15-Apr-2019 Iris
#1238 Added.  Added "scroll to top" button in Project View/Edit page.

17-Apr-2019 Iris
#1239 Modified.  Now when cloning new MR, the Users Access will also be cloned from last MR.

06-May-2019 Iris
#1240 Modified.  Now the charter edit form will auto select 'Yes' for item #1124 if the item is blank.

08-May-2019 Iris
#1241 Fixed.  Now LTE band parser will accept logs that uses "+" for array opening instead of "+-".

13-May-2019 Iris
#1242 Fixed.  Now "Open projects only" filtering will stay selected after returning from other pages to Project List page.

14-May-2019 Iris
#1243 Modified.  Now empty project items will show a light yellow background color instead of red.

16-May-2019 Iris
#1244 Modified.  Now when parsing Log 1198, if the parsed value contains string "spare", then we'll treat it as invalid value and will not import the data to the field.

22-May-2019 Iris
#1245 Fixed.  Now the #1198 log parser is able to handle null FGI value.

23-May-2019 Iris
#1246 Fixed.  Now #1169-1171 will return N/A instead of null from log parser.

23-May-2019 Iris
#1247 Fixed.  Now the device specs excel template will filter against device categories.

03-June-2019 Iris
#1248 Added.  Added feature to be able to import CA combos into field #1199 directly from log #1198.

10-Jun-2019 Iris
#1249 Modified.  Modified the UI buttons for CA field #1199
#1250 Modified.  If log contains 0 CA, the field will automatically select N/A.

17-Jun-2019 Iris
#1251-1253 Added.  Added log parsing support for fields #1204-1206, to be able to parse LTE bands support directly fro uploaded logs assets..

17-Jun-2019 Iris
#1252 Fixed.  Fixed bug when incorrect file imported with the Excel template CA/LTE upload feature, the green prompt will be stuck if server returns 500 error.  Now the prompt will disappear and the field will show "Invalid File" error message.

10-Jul-2019 Iris
#1255-1260 Added.  Added PC-V tab support in Project Edit page.

18-Sep-2019 Iris
#1261,1262  Added.  Added parsing support for TM9 8 port and 4 port.

25-Sep-2019 Iris
#1263 Added.  Added support for R13 on CA Parser tool.

30-Sep-2019 Iris
#1264 Added.  Added PC-V auto validation for TM9 4 port #1239 field.

30-Sep-2019 Iris
#1265 Added.  Added Import Log feature for field #1238 USA LTE Bands
#1266 Added.  Added USA LTE Bands support for Band tab.

16-Oct-2019 Iris
#1267 Fixed.  WO tool is now able to pull TRP scope based on device category selection.

06-Nov-2019 Iris
#1268 Added.  Added option type Enabled/Disabled/Not Applicable for project items.

25-Nov-2019 Iris
#1269 Modified.  Now SVN field accept range 00-99.

25-Nov-2019 Iris
#1270 Fixed.  Now CA R13 parser will parse BCS info properly.

27-Nov-2019 Iris
#1271 Fixed.  Now Schedule Overview will be able to display scope for T1/2/3 projects.

27-Nov-2019 Iris
#1272 Fixed.  Now WO Report will be able to display scope for T1/2/3 projects.

27-Nov-2019 Iris
#1273 Modified.  Now able to grant Cancel project feature to user groups with group preference Cancel:true.

13-Jan-2020 Iris
#1274 Modified.  Now when cloning Maintenance Release, Stakeholder list will also be cloned.

15-Jan-2020 Iris
#1275 Added.  Added "brands_identical" support for multi-brand fields.  user can select 'same as TELUS for all brands' checkbox to only fill out TELUS field.  The data will be copied to all other supported brands field.

03-Feb-2020 Iris
#1276 Fixed.  Now when approving WO.  The tool will pull TRP scope considering the device category and tier type selection.

13-Feb-2020 Iris
#1277 Modified.  New log with CA combos of 356 failed to load within 120seconds.  Increased the limit to 5 minutes only for parsing #1199 field.

09-Mar-2020 Iris
#1278 Modified.  Now "Same as TELUS for all brands" selection will display properly on view mode.

09-Mar-2020 Iris
#1279 Fixed.  Now Issues Tracker Project drop down list will display UTF-8 hyphen character properly.

09-Apr-2020 Iris
#1280 Modified.  Changed the table columns in Schedule Overview.

14-Apr-2020 Iris
#1281 Added.  Added column sorting feature for Start Date/ End Date/ TA date in Schedule Overview tabs
#1282 Modified.  TA Date Current Week tab will always sort by TA Date value.

14-Apr-2020 Iris
#1283 Modified. Added Nano SIM + ESIM option for SIM Type options.

29-May-2020 Iris
#1284 Chrome version 83.0.4103.61 broke ajax iframeSrc script.  Applied temp fix until Chrome resolve the issue

10-Aug-2020 Iris
#1285 Added 5G NR Bands Parser under Log Analyzer section.

13-Aug-2020 Iris
#1286 Added EN-DC Parser under Log Analyzer section.

27-Aug-2020 Iris
#1287 Fixed.  Fixed the bug where EN-DC parser missed the last combo.
#1288 Updated.  EN-DC Parser now shows the band class in uppercase letter.

08-Sept-2020 Iris
#1289 Added.  Added DL MIMO parsing feature for EN-DC Parser.

04-Nov-2020 Iris
#1290 Added.  Added new NR band field type.
ALTER TABLE `project_charter_2`.`info_bands` CHANGE `category` `category` ENUM('GSM','HSPA','LTE','DC','NR') CHARSET utf8 COLLATE utf8_general_ci NOT NULL;
#1291 Added NR field that can parse data from Anritsu logs directly from Project Assets.
#1292 Added new ENDC field that can parse data from Anritsu logs directly from Project Assets.
#1293 Modified.  Renamed exising Band Info tab to "LTE Band Information" tab.
#1294 Added new NR Band Information Tab
#1295 Added "NR Band OEM" vs "NR UE Cap" field on PC-V Tab.

04-Nov-2020 Iris
#1296 Fixed.  Now ENDC Excel field can use Alternative method to import excel file with manual entries.

05-Nov-2020 Iris
#1297 Fixed. Now when using Alternative method to import ENDC Excel, the ENDC table displayed correctly on NR Band Info tab.

06-Nov-2020 Iris
#1298 Fixed.  Now when parsing ENDC log, the automatic comment will capture the log filenames properly.
#1299 Fixed.  Now when using alternative method to import ENDC combo list onto ENDC field, if the excel has formatting error, it will not throw javascript error and will display proper error message.

12-Nov-2020 Iris
#1300 Added.  Added EN-DC parser without MIMO.  Where it only requires upload of MRDC log.

08-Dec-2020 Iris
#1302 Fixed.  Fixed the bug where Project list page is unable to display Commercial name with a slash character properly.

15-Dec-2020 Iris
#1303 Fixed.  Fixed typo on ENDC table header.

01-Feb-2021 Iris
#1304 Modified.  APN will be auto selected based on brand selection in project summary tab.
#1305 Added.  Now multibrand datepicker field type will also support identical brand checkbox feature.

04-Mar-2021 Iris
#1306 Modified.  Now system when DL request for WO, the system will auto approve it.

17-Mar-2021 Iris
#1307-1309 Added.  Added Device Family tab support.

19-Mar-2021 Iris
#1310 Modified.  Fix column width for Device Family Table
#1311 Modified.  Device Family Tab will only show up if the device belongs to a family.

03-Jun-2021 Iris
#1312 Modified.  Added logic to enable/disable HAC T and M rating based on the parent HAC support field (#990, 991, 992)
#1313 Modified.  For #992, retired the field option "Data not available".

03-Aug-2021 Iris
#1314 Added.  Added apn_pdn_type field type.

06-Aug-2021 Iris
#1315 Added.  Added ACC tab to display summary result of ACC support.

18-Aug-2021 Iris
#1316 Modified.  Changed the logic for ACC passing rate.  Leave out blank field when calculating 80% passing rate.

20-Sep-2021 Iris
#1317 Fixed.  Trim off extra space character from ACC item values on ACC tab pass/fail rate validation.
#1318 Modified.  Exclude #1182 from ACC tab.

07-Oct-2021 Iris
#1319 Added.  Added Godaddy SSL site seal logo in footer.

13-Oct-2021 Iris
#1320 Added.  Added bandwidth DL support for Standalone NR Band Anritsu log parser.

27-Oct-2021 Iris
#1321 Modified.  Now Project Assets TIP document field will accept files with captial letters string for file extension.

04-Nov-2021 Iris
#1322 Added.  Added bandwidth DL support for Project details log parser and NR Band info tab.

22-Nov-2021 Iris
#1323 Fixed.  Workaround PHPExcel exceeding max execution time limit by resetting time counter on every Excel row when reading the file during anritsu log parsing.

24-Jan-2022 Iris
#1324 Added.  Added 256QAM UL column in NR band table under Standalone NR Parser.

24-Jan-2022 Iris
#1324 Fixed.  Only display 256QAM UL data on Standalone NR Parser.  Do not show it on project data.

03-Feb-2022 Iris
#1325, 1326 Added.  Added 256QAM UL support on project NR bands parser function and NR bands information table.

10-Feb-2022 Iris
#1327 Added.  Added negative test case comparison for #1262 n77 Support field under PC-V tab.
#1328 Added.  Added #1262 n77 field log extract support.

23-Feb-2022 Iris
#1329 Added automatic PC-V comparison for #12556 256QAM UL against NR Band table 256QAM UL column.

14-Apr-2022 Iris
#1330 Added AsymmetricBCS support on Standalone NR Parser
#1331 Added AsymmetricBCS support on NR excel template download

02-May-2022 Iris
#1332 Added AsymmetricBCS support on Project Details page.

19-May-2022 Iris
#1333 Added Release info on blue status bar in project edit page
#1334 Modified so that blue status bar will stay at the top of the page after scrolling downward on project edit page.

25-May-2022 Iris
#1335 Added nr bands maxBW support on standalone ENDC combo parser.

26-May-2022 Iris
#1336 Added maxBW support for Excel export on ENDC combos.
#1337 Added maxBW support on #1250.
#1338 Added maxBW support on NR bands tab under ENDC table.

02-Jun-2022 Iris
#1339 Added Interband BCS support on ENDC standalone parser.
#1340 Added Interband BCS support on ENDC excel report.

09-Jun-2022 Iris
#1341 Added Interband BCS support on Project Details page.  ENDC field and NR Bands information tab.

09-Jun-2022 Iris
#1342 Added BCS support on ENDC standalone parser.
#1343 Added BCS support on ENDC excel export.

10-Jun-2022 Iris
#1344-1347 Changed InterBand BCS to IntraBand BCS frontend and backend.

21-Jun-2022 Iris
#1348 Fixed.  Device Family tab will not pull data from CANCELLED release.

23-Jun-2022 Iris
#1349 Added BCS support for ENDC field in Project Details page.
#1350 Added BCS support for ENDC table in NR Info tab in Project Details page.

23-Jun-2022 Iris
#1351-1353 Added SA combo standalone parser support with excel report.

29-Jun-2022 Iris
#1354 Modified #1262 n77 support field to automatically set as "No" if #1249 NR Band support field is set to "Not Supported".

07-Jul-2022 Iris
#1355 Modified SA combo table to display correct header text.

21-Jul-2022 Iris
#1356 Modified #1120 SIM Type field options list with new options and only show old options if previously selected prior.

22-Nov-2022 Iris
#1357 Modified Users access page so only active users account will be showing up on the selection list.

21-Dec-2022 Iris
#1358 Added custom report function under admin->index module section.

02-Feb-2023 Iris
#1359 Modified script so that TA/TIP and project assets attachments can be move to alternative storage folders.

16-Mar-2023 Iris
#1360 Added field #1274 30/10 n66 NSA ASY check parser.  It will check whether feature is supported or not based on NR band #1249 and ENDC combo #1250 data.

20-Mar-2023 Iris
#1361 Bug fixed.  Added break line in action switch in parser module to fix the bug that broke #1199 CA parser.

26-Jun-2024 Iris
#1372 Modified.  Improved project list index page loading speed.
#1373 Fixed.  Fixed empty array bug on Schedule Overview page.
#1374 Modified.  Improved Schedule Overview page loading speed.

08-Aug-2024 Iris
#1375 Added As-Built as part of OPC system.
#1380 Fixed Project View mode to be able to fetch #1123 image from GCP cloud storage folder.
#1381 Fixed bug:  do not  fetch for image if we did not save an image file under OPC item #1123.

29-Aug-2024 Iris
#1378 Added.  When closing a project, system will check if we need to update asbuilt_projects table for latest_release and image_name
#1379 Fixed.  Fetch #1123 image from GCP storage bucket instead of local folder.
#1380 Fixed.  Do not try to fetch for image if we did not save an image name on #1123
#1381 Modified.  Removed GoDaddy seal in footer.
#1382 Modified.  Removed As-Built dropdown option in Project Summary tab.
#1383 Added.  System will update hits counter in asbuilt_projects table when user load Asbuilt project details page.

17-Sep-2024 Iris
#1384 Modified.  As-Built projects page will only show 20 projects at a time unless it is a search result
#1385 Modified.  Removed GoDaddy Seal in admin panel footer.
#1386 Added.  Added User Group control in Admin Panel.

26-Sep-2024 Iris
#1387 Fixed.  Fixed jquery syntax bug on OPC Project Data Search tool.
#1388 Fixed.  Fixed jquery syntax bug on OPC backfill tool.
#1389 Modified.  Improved loading speed on Project Edit and View pages.

08-Oct-2024 Iris
#1390 Fixed.  Fixed Error on OPC Project Data Search for Chipset vendor against choice "Qualcomm"
#1391-1394 Modified.  Improved loading speed for all features in WO Management Tool.
#

09-Dec-2024 Iris
#1400 Modified.  Removed profile button for password modification
#1401 Modified.  Destroy session properly when user logout
#1402 Modified.  changed single login logic.  check against phpsessionid and access token.  exchange all other information directly from db
#1403 Modified.  redirectly user back to single login if there is no active session
#1404 Modified.  fixed issue when admin user logged out already, but still able to access admin page.

02-Jan-2025 Iris
#1405 Modified.  Enabled HTTPOnly and Secure cookie in php.ini to prevent client side script getting cookie information.
#1406 Modified.  Will always generate new php session id when user go through login process.
#1407 Modified.  Restrict direct access to webservice pages.  Must be referred by same domain for a request
#1408 Modified.  Restrict direct access for upload functions, must be referred by same domain for a request
#1409 Fixed.  Fixed update PO function sql error in WO tool for PHP8 version.

02-Jan-2025 Iris
#1410 Fixed.  SQL error when trying to access admin panel without proper session.  should redirect user back to single login page.

15-Jan-2025 Iris
#1411 Removed.  Removed password field in user form and table column in db
#1412 Removed.  Removed LDAP TID/XID field in user form and table columns in db
#1413 Removed.  Removed phone field in user form and table columns in db.
#1414 Fixed.  Fixed empty array error in schedule edit page.

23-Jan-2025 Iris
#1416 Added.  Added CSRF token on project schedule form.
#1417 Added.  Added CSRF token on new project form.
#1418 Added.  Added CSRF token on all standalone parser pages.
#1419 Added.  Added CSRF token on add new custom WO form
#1420 Added.  Added CSRF token on edit invoice price feature
#1421 Added.  Added CSRF token on user form
#1422 Added.  Added CSRF token on user group form
#1423 Added.  Added CSRF token on vendor form
#1424 Added.  Added CSRF token on admin project page actions.  delete/reopen/close/user access
#1425 Added.  Added CSRF token on category item form
#1426 Removed.  Removed standalone parser ENDC without MIMO
#1427 Removed.  Removed TRP PRice list feature
#1428 Removed.  Removed Performance KPI feature
#1429 Removed.  Removed budget overview feature
#1430 Removed.  Removed email notifications recipients feature in admin panel
#1431 Added.  Added CSRF token on project delete/mass delete action
#1432 Added.  Added CSRF token on project cancel action
#1433 Added.  Added CSRF token on project edit.  save/close/upload attachment
#1434 Removed.  Removed import device specs feature.
#1435 Removed.  Removed export device specs template feature.

06-Feb-2025 Iris
#1436 Added.  Enabled X-Frame-Options "SAMEORIGIN" in apache config
#1437 Added.  Enabled Content-Security-Policy: frame-ancestors 'self' in apache config
#1438 Added.  Eanbled X-Content-Type-Options nosniff in apache config

13-Feb-2025 Iris
#1440 Fixed.  Fixed ENDC with MIMO parser error when intraband_bcs container has more items than actual ENDC combos.

25-Feb-2025 Iris
#1441 modified.  restrict project assets upload to only pdf and csv depending on item category
#1442 Modified.  standalone parser only accept csv.
#1443 modified.  Device image only accept png and gif.
#1444 Modified.  project assets items only accept 1 file upload instead of multiple files
#1445 Modified.  Limited file upload size.  Logs=8MB, pdf=2MB, image=2MB
#1446 modified.  standalone parser only accept max of 8MB csv file
#1447 Modified.  double extension file names will be validated against the final extension type to verify matchine mime type
#1448 Modified.  remove null byte character from filenames and paths for project assets upload
#1449 Modified.  remove null byte character from filenames and paths for image upload
#1450 modified.  verify image upload content type against extension type.  used image recreation to verify actual image type.
#1451 modified.  verify file upload content type against extension type with finfo_file for project assets items.
#1452 modified.  verify file upload content type against extension type with finfo_file for standalone parser.
#1453 modified.  change filename when upload image.  prepand and append unique id.
#1454 modified.  modify standalone parser upload to random unique filename
#1455 modified.  delete all previously uploaded files for the same opc item before uploading new item for project assets
#1456 modified.  delete all previously uploaded files for the same opc item before uploading new item for image upload
#1457 modified.  delete all files after parsed for all standalone parser
#1458 modified.  sanitize filename and append prepend unique id to filename for project assets 
#1459 modified.  filename length restriction to 50 char max for project assets
#1460 modified.  filename length restriction to 50 char max for image upload.
#1461 modified.  check user session before upload for project assets
#1462 modified.  check user session before upload for image upload
#1463 modified.  Added CSRF token for project assets upload
#1464 modified.  Added CSRF token for image upload.
#1465 fixed.  Fixed bug of module does not exist when there is no active session.  Now redirect back to single login.

01-Apr-2025 Iris
#1466 Fixed.  Fixed UI issue of modal being blocked by navigation bar.
#1467 Fixed.  Fixed issue of incorrect redirect location after catching an error on Add new project action.
#1468 Fixed.  Fixed issue of incorrect redirect location after catching an error on Backfill tool action.

05-Apr-2025 Iris
#1491 Fixed.  Fixed custom modal UI position.
#1492 Fixed.  Fixed issue with broken form after user enters an invalid item name on backfill tool.
#1493 Fixed.  Fixed issue with broken form after user enters an invalid item name on project data search tool.
#1494 Fixed.  Fixed issue where item id field accepts non-numeric value on PHP validation in backfill tool.
#1495 Fixed.  Fixed issue where item id field accepts non-numeric value on PHP validation in project data search tool.
#1496 Fixed.  Fixed issue when user clicks on add new WO and UI returns error prompt complaining that WO id is required.
#1497 Fixed.  Fixed issue where vendor form is not validating vendor name.
#1498 Fixed.  Fixed issue where vendor search field is not working.

15-Apr-2025 Iris
#1499 Fixed.  Fixed user group filter drop down menu on admin user list page.

23-Apr-2025 Iris
#1503 Fixed.  Fixed issue of not able to set existing vendor to inactive.

10-Jun-2025 Iris
#1509 Fixed.  Modified function http_handle_cookies to use httponly and secure flag when creating cookies.

12-Jun-2025 Iris
#1510 Fixed.  Redirect user back to single login if phpsessid or access_token is missing when running ProcessSingleLogin function
#1511 Modified.  Turned off display_error on entire tool.

26-Aug-2025 Iris
github #23.  Added phpsessid check on checksession action to prevent user reusing session data from previous user account.

03-Sep-2025 Iris
github #24.  Added session verification check for affected pages where it allows direct access with modified referer header.

24-Sep-2025 Iris
github #29.  Removed google_id from users table and code as it is no longer being used.

24-Sep-2025 Iris
github #30.  Fixed bug with items using bands_lte_id type.   PHP8 code complain about mismatch data type.

21-Oct-2025 Iris
github #31.  Redirect user back to single login if there is no active user session or wrong referer.

22-Oct-2025 Iris
github #31.  ajaxattachment will not redirect user back go single login, but will prompt user to re-login.  Check for active session before referer.

29-Oct-2025 Iris
github #32.  modified ajaxattachment.php and ajaximage.php to redirect user back to single login SSO instead of returning 200 ok status if there is no active user session.  Also modified attachment upload and image upload to be able to handle 302 status properly on UI.

11-May-2026 Iris
#1517 Added single login sync feature during user account creation
#1518 Added single login sync feature during user account update
#1519 Added verification for unique email address for users account creation and update
#1520 Removed username from UI form and db table
ALTER TABLE `wtdc_project_charter`.`users` DROP COLUMN `username`; 
#1521 Modified session table to use user_id instead of username
ALTER TABLE `wtdc_project_charter`.`sessions` DROP COLUMN `username`, ADD COLUMN `user_id` INT NULL AFTER `session_id`; 
#1522 Added a switch on configurationt able to enable/disable file scanner feature
INSERT INTO `wtdc_project_charter`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('filescanner_status', '1', 'Enable or disable file scanner feature', '2'); 
#1523 Removed password recovery table from db
DROP TABLE `wtdc_project_charter`.`users_password_recover`; 
#1524 Enabled email feature using SES service.
#1525 Added SA-CA table on ab
#1526 Added Processing Type field in project summary tab
#1527 Removed TELUS link field in summary tab
#1528 Added n77 extended band parser for SA and NSA
#1529 Added BW35 and 45 MHz for NR bands Parser
#1530 Added SA Support filter in AB advanced search
#1533 Added SA DL Parser
#1534 Added secondary file scanner path in configuration table
INSERT INTO `wtdc_project_charter`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('filescanner_alt_url', 'scanner_path', 'Backup file scanner URL', '2'); 
#1535 Fixed bug where schedule dates TA row showed all brands including disabled ones.
#1536 Fixed bug where schedule edit, save dates button not working.
#1537 Added ENDC roaming parser

12-May-2026 Iris
#1538 Fixed bug on GoDadi report.

14-May-2026 Iris
#1539 Fixed bug of WO request form not showing TRP scope checkboxes
#1540 Fixed bug where DL is unable to clone MR release with more than 1 existing MR.

14-May-2026 Iris
#1542 Fixed bug during WO request action.
#1543 Fixed bug for WO Cancel action.

20-May-2026 Iris
#1545 Fixed bug where WO scope selection did not show scope bundles

20-May-2026 Iris
#1546 Fixed issue where As-Built only user requires PC access to enter AB module.

21-May-2026 Iris
#1547 Fixed issue with LTE band parser.

22-May-2026 Iris
#1548 Added single_login_site_id in configuration table
INSERT INTO `chamber`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('single_login_site_id', '1', 'reference to single login info_site table', '1'); 
#1549 Modified checksession to handle load balancer without losing user session.

26-May-2026 Iris
#1550 Modified code to close php session immediately to improve I/O bottleneck issue.
#1551 Modified fingerprint to work better with load balancer
#1552 Modified Destroy session not to remove rows matching fingerprint.  Only match session id.

27-May-2026 Iris
#1553 Modified vendor filter feature.  If user is a vendor, then do not show other vendors on the drop down options.
#1554 Modified session.gc_maxlifetime to 3600 to ensure session data will not be deleted by random garbage collection in one hour

28-May-2026 Iris
#1555 Fixed bug where DL users cannot use vendor filter feature on project list page.

01-Jun-2026 Iris
#1556 Increased Project Assets log files maximun upload size.
#1557 Fixed bug on Family tab showing incorrect data.

03-Jun-2026 Iris
#1558 Modified GoDadi csv report name and columns
#1559 Added GoDadi csv short report.
#1560 Removed GoDadi xls report.

09-Jun-2026 Iris
#1561 Modified GoDadi Excel report column names.

11-Jun-2026 Iris
#1562 Modified GoDadi report to use comma as delimiter instead of newline character.
#1563 Modified search filter vendor dropdowns not to allow empty options.
#1564 Modified project name keyword search to be more accurate.

12-Jun-2026 Iris
#1565 Fixed issue on search against Model Number in Asbuilt
#1566 Modified cloud object download endpoint to enforce object key allowlist and malformed key rejection.
#1567 Added project access authorization validation for cloud object download endpoint.
#1568 Modified storage download response headers to include nosniff and safer content disposition handling.
#1569 Modified external fallback file fetching to use secure cURL flow with HTTPS, TLS validation, timeout, and redirect restrictions.
#1570 Modified image upload endpoint with stricter session cookie settings, SQL strict mode, and safer output escaping.
#1571 Modified attachment upload endpoint with project authorization validation, stricter input validation, and safer output escaping.
#1572 Modified delete object endpoint to enforce session validation, CSRF validation, object path validation, and project authorization checks.
#1573 Added CSRF token in attachment delete AJAX request for cloud object delete action.
#1574 Fixed broken Asbuilt Image when file contains project_id pattern in file name.
#1575 Fixed read only projects in project charter pointing to thumb folder instead of phones folder.
#1576 Modified all image location to show question mark fallback icon when unable to load image.

16-Jun-2026 Iris
#1585 Fixed bug where some older projects unable to load up project view/edit page in OPC.
#1586 Fixed bug where some older projects unable to load up project details page in AB.
#1577 Fixed incorrect brand name under TA date column in GoDadi report
#1578 Removed duplicated chipset vendor name and extra space charcter under Chipset Make & Model column in GoDadi report.
#1579 Modified SVN Range column to exclude the ending comma delimiter and make all SVN ranges double digit.
#1580 Fixed SVN version where having a colon within the version will result in missing substring after colon character
#1581 Modified OS version column to use multi-brand string pattern for Android OS version_compare
#1582 Modified device type column to show Hanset instead of handheld
#1583 Modified UE Frequency Bands column to add front and back pipe charcter for the LTE bands string.
#1587 Added 5G SA information under Features column.

17-Jun-2026 Iris
#1588 Fixed UE Frequency Bands column to have correct Pipe character wrapping data from #1204.
#1589 Fixed bug: user save project edit form with CSRF token expired, system throw module does not exist error.

22-Jun-2026 Iris
#1590 Fixed UI issue.  Change wording for missing Commerical Name on Schedule module.

23-Jun-2026 Iris
#1591 Fixed bug when saving old project where additonal information tab is unable to save data.  It was due to the form exceeded max_input_vars. 

30-Jun-2026 Iris
#1592 Fixed WO report where the TRP scope is not showing up properly.

21-Jul-2026 Iris
#1593 Fixed bug where non-ascii characters got doubled when saving project edit form.  Now all non-ascii characters will be converted to UTF-8 before saving to db.
#1594 Removed test.php.

30-Jul-2026 Iris
#1595 Modified account creation logic.  Only create account if user is telus email address.
#1596 Modified single login tool linking logic.  Only link tools if user have access to it instead of always linking to OPC.
#1597 Modified user form to auto deselect all checkboxes if user group is selected as asbuilt only.
#1598 Modified account creation logic.  Put single login user into correct user group based on group selection.
#1599 Modified user list page to sort group filtering options aphabetically.

04-Aug-2026 Iris
#1600 Added UI feature to update application version.
#1601 Added db-backed php session.
#1602 Modified cookie setting to use strict mode and samesite=lax
#1603 Modified dev helm to reduce resource.
#1604 Modified pr helm to use less resource and enable HPA and PDB.
#1605 Added healthz.php as lightweight healthprobe checkpoint.
#1606 Added zone anti-affinity to dev and pr helm to avoid pod scheduling on same node.

05-Aug-2026 Iris
#1607 Fixed project schedule TA this week tab issue where it shows projects with empty TA dates incorrectly.
#1608 Fixed authentication issue on webservice.php.

06-Aug-2026 Iris
#1609 Add MR-Out Of Box option to project summary tab.

13-Aug-2026 Iris
#1610 Fixed bug on image and attachment upload where filename mismatch happens on local db and cloud storage filename.

15-Sep-2026 Iris
#1611 Fixed bug of showing duplicated NR band support values in As-Built project details.

16-Sep-2026 Iris
#1612 Added VoNR into GoDadi report.

29-Sep-2026 Iris
#1613 Fixed bug on LTE parser when there is no LTE band information in the log.
#1614 Fixed issue of not able to download project assets files.
#1615 Fixed issue of asbuilt showing OPEN status MR.
#1616 Fixed issue of user access page showing asbuilt only user group.

07-Oct-2026 Iris
#1617 Fixed issue of unable to save 174, 1355, 1356 after using parse from log button to parse information.
#1618 Improve bulk PCV verification speed.
#1619 Improve save/save and continue speed when modifying fields with existing saved values.
#1620 Improve single PCV verification speed (overwrite existing value).
#1621 Improve clone project speed.
#1622 Improve charter loading speed.
#1623 Fixed issue of error when trying to load schedule page due to CCP empty test scope data.
#1624 Fix issue of not capturing item history when modifying tabs other than summary tab.
#1625 Fixed issue of history tab values not displaying properly.
#1626 Fixed issue of device family field 1251 allowing selection of only vendor but not a project.
#1626 Added check not to allow device family field 1251 to select only vendor but not a project.
#1627	fix WO request 500 error
#1628	improve schedule page loading speed

22-Oct-2026 Iris
#1629	update SA parser to support 5CC v1780 bw to replace fscBW data
#1630	update SA parser to support 5CC v1780 bw to map aggBW v1780 data
#1631	update SA parser to support 5CC v1780 bw in download excel file

26-Oct-2026 Iris
#1629	udpated SA parser to support 5CC v1780 aggBW data on standalone parser
#1630	udpated SA parser to support 5CC v1780 aggBW data on project edit SA DL item and SA tab
#1631	udpated SA parser to support 5CC v1780 aggBW data on excel download

29-Oct-2026 Iris
#1630  Fixed bug on empty aggBW data handling in project edit page.