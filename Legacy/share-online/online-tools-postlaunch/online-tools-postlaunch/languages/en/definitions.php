<?php
/**
* @version $Id: definitions.php 53 2018-07-25 14:56:05Z x119808 $
* html code is permited
*/
/* Login */
define('LANG_LOGIN_TITLE','Login');
define('LANG_LOGIN_USERNAME','Username');
define('LANG_LOGIN_PASSWORD','Password');
define('LANG_LOGIN_REMEMBER','Remember me every time I visit this page.');
define('LANG_LOGIN_WELCOME','
	Welcome to <strong><em>%s</em></strong>.
	<br class="clear"/>
	<br class="clear"/>
	To log in, enter your Username and Password provided to you by the administrator.
	Having problems with your login? Send an email to <a href="mailto:%s">%s</a>.
	<br class="clear"/>
	<br class="clear"/>
	The TELUS Intranet and internal TELUS computer applications provide access to confidential information about TELUS, its employees, contractors and customers. Access to, and use or disclosure of, this information is subject to TELUS\' Corporate Security, Ethics and Privacy Policies. All users must log in before accessing this information. By logging in, you confirm your understanding and acceptance of the foregoing.
');
/* Menu */
define('LANG_MENU_ISSUES','Issues');
define('LANG_MENU_ISSUES_LIST','List All Issues');
define('LANG_MENU_ISSUES_ADD','Add New Issue');
define('LANG_MENU_ISSUES_EXPORT','Export to Excel');
define('LANG_MENU_DEVICES','Devices');
define('LANG_MENU_DEVICES_LIST','Devices List');
define('LANG_MENU_DEVICES_ADD','Add New Device');
define('LANG_MENU_ADMIN','Administration');
define('LANG_MENU_ADMIN_FM','File Management');
define('LANG_MENU_FM_VIEW','View Files');
define('LANG_MENU_FM_UPLOAD','Upload Files');
define('LANG_MENU_FM_FOLDERS','Upload Folders');
define('LANG_MENU_HELP','Help');
define('LANG_MENU_HELP_ABOUT','About');
define('LANG_MENU_ADMIN_USERS','Users');
define('LANG_MENU_USERS_VIEW','Users\' List');
define('LANG_MENU_USERS_ADD','Add New User');
define('LANG_MENU_ADMIN_VERSION','Application Version');
/*MAIN TITLES*/
define('LANG_MAIN_TITLES_ADMIN_USERS_LIST','Administration - Users - List');
define('LANG_MAIN_TITLES_DEVICES_LIST','Devices');

/* Search */
define('LANG_SEARCH_RESULTS','Search Results');

/* General */
define('LANG_GENERAL_SIGN_OUT','Sign Out');
define('LANG_GENERAL_WELCOME','Welcome');
define('LANG_GENERAL_ALL','All');
define('LANG_GENERAL_TOTAL','Total');
define('LANG_GENERAL_INFORMATION_NOT_SENT','The information could not be sent.');
define('LANG_GENERAL_MESSAGE_DELETING','Deleting...');
define('LANG_GENERAL_NO_ID','The requested ID does not exist');
define('LANG_GENERAL_SAVE','Save');
define('LANG_GENERAL_ADD','Add New');
define('LANG_GENERAL_MESSAGE_SAVING','Saving...');
define('LANG_GENERAL_CONFIRM_BOX','Are you sure you want to delete the selected item?');
define('LANG_GENERAL_CONFIRM_BOX_BUTTON','Are you sure you want to delete this record?\nThis action cannot be undone.');
define('LANG_GENERAL_DELETE','Delete');
define('LANG_GENERAL_RECOVER','Recover');
define('LANG_GENERAL_RELOAD','Reload');
define('LANG_GENERAL_NO_SESSION_AVAILABLE','There is no session available.');
define('LANG_GENERAL_FORM_ERROR','Field <em>\'%s\'</em> is missing');
define('LANG_GENERAL_ERROR_SQL','An unexpected error ocurred, plase contact your administrator');
define('LANG_GENERAL_TIMESTAMP_ADD','Add Timestamp');

/* Issues */
define('LANG_ISSUES_FOLDER','Issues');
define('LANG_ISSUES_ALL','All Issues');
define('LANG_ISSUES_FILTERS','Filters');
define('LANG_ISSUES_STATUS','Status');
define('LANG_ISSUES_ID','Issue #');
define('LANG_ISSUES_MODIFIED','Issue has been modified');
define('LANG_ISSUES_MODIFIED_ERROR','Could not modify the issue / No fields were changed');
define('LANG_ISSUES_CREATED','Issue created');
define('LANG_ISSUES_CREATED_ERROR','Could not create the new issue');
define('LANG_ISSUES_DELETED','Issue deleted');
define('LANG_ISSUES_DELETED_ERROR','Could not delete the issue');
define('LANG_ISSUES','Issues');
define('LANG_ISSUES_BASIC_INFO','Basic Information');
define('LANG_ISSUES_BRIEF','Brief');
define('LANG_ISSUES_REPORTED_BY','Reported By');
define('LANG_ISSUES_DETAIL','Detailed Description');
define('LANG_ISSUES_STATUS','Status');
define('LANG_ISSUES_AREA','Area');
define('LANG_ISSUES_DATE','Date Opened');
define('LANG_ISSUES_DATE_ROOT_CAUSE','Date Root Cause');
define('LANG_ISSUES_DATE_FIXED','Date Fixed');
define('LANG_ISSUES_DATE_CLOSED','Date Closed');
define('LANG_ISSUES_TECHNOLOGY','Technology');
define('LANG_ISSUES_BAND','Band');
define('LANG_ISSUES_CARRIER','Carrier');
define('LANG_ISSUES_PRIORITY','Priority');
define('LANG_ISSUES_DEVICES','Devices');
define('LANG_ISSUES_MORE_INFO','More Information');
define('LANG_ISSUES_COMMENTS','Comments');
define('LANG_ISSUES_ACTIVITIES','Activities');
define('LANG_ISSUES_SELECT_PROJECT','Select at least one device');
define('LANG_ISSUES_NOT_FOUND','No Issues found');
define('LANG_ISSUES_MODIFY','Modify Issue');
define('LANG_ISSUES_DELETED','Issue deleted');
define('LANG_ISSUES_DELETED_ERROR','Could not delete the issue');
define('LANG_ISSUES_ERROR_PERMISSION','You have no permissions for deleting the issue');
define('LANG_ISSUES_ADD','Add New Issue');
define('LANG_ISSUES_CONFIRM_BOX_BUTTON','Are you sure you want to mark the Issue as deleted?');
define('LANG_ISSUES_CONFIRM_BOX_BUTTON_RECOVER','Are you sure you want to recover the Issue?');
define('LANG_ISSUES_DISABLED','Issue #%s has been marked as deleted.');
define('LANG_ISSUES_ENABLED','Issue #%s has been recovered.');
define('LANG_ISSUES_LEGEND_DELETED','Deleted Issues');
define('LANG_ISSUES_TIMESTAMP','%s on %s: ');

/* Devices */
define('LANG_DEVICES_ALL','All Devices');
define('LANG_VENDORS_ALL','All Vendors');
define('LANG_DEVICES_MESSAGE_CHANGE_STATE','Changing state...');
define('LANG_DEVICES_MODIFY','Modify Device');
define('LANG_DEVICES_ADD','Add New Device');
define('LANG_DEVICES_NOT_FOUND','No Devices found');
define('LANG_DEVICES_ID','ID');
define('LANG_DEVICES_ID_HEADER','Device ID');
define('LANG_DEVICES','Devices');
define('LANG_DEVICES_ENABLED','Enabled');
define('LANG_DEVICES_MODEL','Model');
define('LANG_DEVICES_NAME','Name');
define('LANG_DEVICES_ACTIONS','Actions');
define('LANG_DEVICES_MODIFIED','Device modified');
define('LANG_DEVICES_MODIFIED_ERROR','Could not modify the device');
define('LANG_DEVICES_CREATED','Device created');
define('LANG_DEVICES_CREATED_ERROR','Could not create the new device');
define('LANG_DEVICES_DELETED','Device deleted');
define('LANG_DEVICES_DELETED_ERROR','Could not delete the device');
define('LANG_DEVICES_BASIC_INFO','Basic Information');
define('LANG_DEVICES_ERROR_DISABLED','Could not enable/disable the device');
define('LANG_DEVICES_STATE_CHANGED','Device was enabled / disabled');
define('LANG_DEVICES_IMAGE','Select an Image');
define('LANG_DEVICES_SELECT_IMAGE','Click on an image to select / deselect it.');
define('LANG_DEVICES_IMAGE_SELECT_FOLDER','( folder: %s )');
define('LANG_DEVICES_NO_IMAGES','There are no images available.');

/* Users */
define('LANG_USERS','Users');
define('LANG_USERS_MODIFY','Modify User');
define('LANG_USERS_ADD','Add New User');
define('LANG_USERS_NOT_FOUND','No users found in database');
define('LANG_USERS_ACTIONS','Actions');
define('LANG_USERS_ID','ID');
define('LANG_USERS_NAME','Name');
define('LANG_USERS_EMAIL','Email');
define('LANG_USERS_ENABLED','Enabled');
define('LANG_USERS_STATE_CHANGED','User has been enabled / disabled');
define('LANG_USERS_ERROR_DISABLED','Could not enable/disable user');
define('LANG_USERS_BASIC_INFO','Basic Information');
define('LANG_USERS_FIRSTNAME','First Name');
define('LANG_USERS_LASTNAME','Last Name');
define('LANG_USERS_GROUP','Group');
define('LANG_USERS_SECURITY','Security Information');
define('LANG_USERS_PASS','New Password');
define('LANG_USERS_PASS_CONFIRM','Confirm Password');
define('LANG_USERS_ERROR_PASS_MISMATCH','Password does not match');
define('LANG_USERS_MAIL_NEW_USER','Your new account in %s');
define('LANG_USERS_CREATED','User <em>%s</em> has been created');
define('LANG_USERS_ERROR_CREATED','User could not be created, contact your administrator');
define('LANG_USERS_ERROR_EXISTS','The user already exists, please choose another "<em>Username</em>"');
define('LANG_USERS_ERROR_ISSUES','The user has %s issues related, deletion is not possible');
define('LANG_USERS_DELETED','The user has been deleted from the database');
define('LANG_USERS_ERROR_ISSUES','The user could not be deleted as it has related issues');
define('LANG_USERS_ERROR_DELETED','The user could not be deleted');
define('LANG_USERS_MODIFIED','The user has been modified');
define('LANG_USERS_ERROR_MODIFIED','User could not be modified / No changes were made to any field');
define('LANG_USERS_ERROR_EMAIL_EXISTS','The email already exists in the database');

/* File Manager */
define('LANG_FM_NO_PREVIEW','No preview available for <strong><em>%s</em></strong> files.');
define('LANG_FM_NOT_EXTRACTED','File could not be extracted');
define('LANG_FM_EXTRACTED','File was extracted to selected folder');
define('LANG_FM_MESSAGE_DELETING','Deleting selected file from server');
define('LANG_FM_DOWNLOAD','Download File');
define('LANG_FM_DELETE_SERVER','Delete from the server');
define('LANG_FM_DELETED','File "%s" has been deleted');
define('LANG_FM_NOT_DELETED','File "%s" was not deleted');
define('LANG_FM_UPLOAD','Upload files to server');
define('LANG_FM_CHOOSE_FOLDER','Choose folder');
define('LANG_FM_BROWSE','Browse Files');
define('LANG_FM_CLEAR_LIST','Clear List');
define('LANG_FM_START_UPLOAD','Start Upload');
define('LANG_FM_FILE_UPLOADED','File was uploaded');
define('LANG_FM_FILE_ERROR','An error occured');
define('LANG_FM_CLICK_TO_UNZIP','Click here to unzip this file');
define('LANG_FM_FILE_CONTENT','File Content');
define('LANG_FM_ERROR_OPEN','Could not open file <strong><em>%s</em></strong>');
define('LANG_FM_PREVIEW_AUDIO_NO_TITLE','No Title');
define('LANG_FM_PREVIEW_VIEWING','Viewing');
define('LANG_FM_PREVIEW_MEDIA_INFO','Media Information');
define('LANG_FM_PREVIEW_TITLE','Title');
define('LANG_FM_PREVIEW_ARTIST','Artist');
define('LANG_FM_PREVIEW_CREATOR','Creator');
define('LANG_FM_PREVIEW_LENGTH','Length');
define('LANG_FM_PREVIEW_BITRATE','Bitrate');
define('LANG_FM_PREVIEW_LISTENING','Listening to');
define('LANG_FM_PREVIEW_CONTENT','Content of');
define('LANG_FM_FOLDERS_BASIC_INFO','Upload Folders');
define('LANG_FM_FOLDERS_NAME','Folder Name');
define('LANG_FM_FOLDERS_ALIAS','Folder Alias');
define('LANG_FM_FOLDERS_DESCRIPTION','Folder Description');
define('LANG_FM_FOLDERS_CREATED','Folder \'<em>%s</em>\' was created successfully');
define('LANG_FM_FOLDERS_ERROR_EXISTS','Folder \'<em>%s</em>\' already exists');
define('LANG_FM_FOLDERS_ERROR_CREATED','Could not save folder');
define('LANG_FM_FOLDERS_CREATED_NO_MKDIR','Folder \'<em>%s</em>\' was saved successfully,however directory could not be phisically created');
define('LANG_FM_FOLDERS_VIEW','Folders in \'<em>upload</em>\'');
define('LANG_FM_FOLDERS_NO_AVAILABLE','No folders available');
define('LANG_FM_FOLDERS_INSTRUCTIONS','Click on a folder to display options');
define('LANG_FM_FOLDERS_CONFIRM_BOX_BUTTON','Are you sure you want to delete this folder and files?\nThis action cannot be undone');
define('LANG_FM_FOLDERS_ERROR_CONFIG','Folder \'<em>%s</em>\' cannot be deleted, It is configured for the variable \'<em>%s</em>\'');
define('LANG_FM_FOLDERS_DELETED','Folder \'<em>%s</em>\' successfully deleted');
define('LANG_FM_FOLDERS_ERROR_DELETED','Could not delete the folder');
define('LANG_FM_FOLDERS_ADD_FOLDER','Add Files');
define('LANG_FM_FOLDERS_ALT','View Files');
define('LANG_FM_FOLDERS_VIEW_TITLE','View Files');
?>