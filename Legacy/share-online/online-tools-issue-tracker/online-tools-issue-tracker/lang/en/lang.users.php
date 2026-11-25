<?php
/**
* @ignore
* $Id: lang.users.php 137 2009-12-09 20:23:45Z x124246 $
* Users language file
*
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @package 		IssuesTracker
* @subpackage 	Language
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**/
$lang['users_add_new'] = 'Add new user';
$lang['users_username'] = 'Username';
$lang['users_firstname'] = 'First name';
$lang['users_lastname'] = 'Last name';
$lang['users_fullname'] = 'Full Name';
$lang['users_tooltip_delete_title'] = 'Delete';
$lang['users_title_add'] = 'Add user';
$lang['users_title_modify'] = 'Modify user %s';
$lang['users_tab_basic_information'] = 'User Information';
$lang['users_tab_projects'] = 'Projects';
$lang['users_select_group'] = 'Select a group';
$lang['users_ldap_id'] 	= 'LDAP ID';
$lang['users_group_id'] = 'Group';
$lang['users_email'] 	= 'Email';
$lang['users_project'] 	= 'Projects';
$lang['users_window_main_title'] = 'Users';
$lang['issues_new_password'] = 'New Password';
$lang['issues_new_conf_password'] = 'Password Confirmation';
$lang['issues_password_information'] = 'Password information';
$lang['issues_basic_information'] = 'Basic information';
$lang['issues_new_password_info'] = 'Password must be at least 6 characters with alphanumeric and numbers combinations';
$lang['users_total_issues'] = 'Created Issues';
$lang['users_users_list_nav'] = 'Users list';
$lang['users_attempts'] = 'Passwd Attempts';
$lang['users_enabled'] = 'Enabled';
/* Messages */
$lang['users_message_delete'] = 'delete user';
$lang['users_message_saved'] = 'User %s %s (%s) has been saved';
$lang['users_message_modified'] = 'User %s %s (%s) has been updated';
$lang['users_message_deleted'] = 'User %s has been deleted';
$lang['users_message_edit'] = 'Edit user ';
$lang['users_email_account_created'] = 'Your account has been created';
/* Errors */
$lang['users_error_username'] = 'The username is required';
$lang['users_error_ldap_id'] = 'LDAP is required';
$lang['users_error_group_id'] = 'Please select a group from the list';
$lang['users_error_firstname'] = 'Firstname is required';
$lang['users_error_lastname'] = 'Lastname is required';
$lang['users_error_email'] = 'Email is required';
$lang['users_error_email_format'] = 'The email format is not correct.';
$lang['users_message_deleted'] = 'User %s deleted from the system.';
$lang['users_error_admin_delete'] = 'Power user can NOT be deleted from the system.';
$lang['users_error_username_exists'] = 'The username already exists.';
$lang['users_error_email_exists'] = 'The email already exists.';
$lang['users_error_ldap_id_exists'] = 'The LDAP ID already exists.';
$lang['users_error_related_issues'] = 'The user you are trying to delete has related issues, the user cannot be deleted.';
$lang['issues_error_all_passwords'] = 'You need to type all the passwords fields.';
$lang['issues_error_password_mismatch'] = 'The New Password and the Confirmation do not match.';
$lang['users_error_password'] = 'New Password field is empty';
$lang['users_error_password_confirmation'] = 'Password confirmation field is empty';
?>