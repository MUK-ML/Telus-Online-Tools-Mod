<?php
/**
* @ignore
* $Id: lang.system.php 234 2014-09-19 19:55:41Z x119808 $
* System language file
*
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @package IssuesTracker
* @subpackage Language
* @copyright Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/* Menu */
$lang['system_menu_view_issues'] = "View Issues";
$lang['system_menu_issues'] = "Add Issue";
$lang['system_menu_account'] = "My Account";
$lang['system_menu_users'] = "Users";
$lang['system_menu_groups'] = "Groups";
$lang['system_menu_export'] = 'Export';
$lang['system_menu_search'] = 'Search';
$lang['system_menu_index'] = 'View Issues';
$lang['system_menu_login'] = 'Login Page';
$lang['system_menu_project'] = 'Projects';
$lang['system_menu_attach'] = 'Attachments';
$lang['system_menu_import'] = 'Import';
$lang['system_menu_admin'] = 'Administration';
$lang['system_menu_reports'] = 'Reports';
$lang['system_menu_logout'] = 'Logout';
$lang['system_menu_help'] = 'Help';
$lang['system_menu_feedback'] = 'Feedback';
$lang['system_menu_fields'] = 'Availabe Fields';
$lang['system_menu_notifications'] = 'Notifications';
$lang['system_menu_tip'] = 'TIP Documents';
/**/
$lang['system_search'] = "Search";
$lang['system_do_search'] = "Quick Search";
$lang['system_logout'] = 'Your session has ended.';
$lang['system_yes'] = 'Yes';
$lang['system_no'] = 'No';
$lang['system_select'] = 'Select';
$lang['system_module_name'] = 'Module';
$lang['system_field'] = 'Field';
$lang['system_field_order'] = 'Order';
$lang['system_field_width'] = 'Width';
$lang['system_group_name'] = 'Group Name';
$lang['system_welcome_message'] = 'Hi, You are logged in as: <b>%s</b> [%s Group]';
$lang['system_edit'] = 'Edit';
$lang['system_delete'] = 'Delete';
$lang['system_select_unselect_all'] = 'Select/Unselect all';
$lang['system_total_records'] = ' rows |';
$lang['system_pagination_go_to'] = 'Go to Page: ';
$lang['system_pagination_last_page'] = 'Last Page';
$lang['system_pagination_first_page'] = 'First Page';
$lang['system_button_save'] = 'Save';
$lang['system_button_login'] = 'Login';
$lang['system_last_activity'] = 'Last activity';
$lang['system_total'] = 'Total';
$lang['system_total_issues'] = 'Total Issues';
$lang['system_view_detail'] = 'View Detail';
$lang['system_refresh'] = 'Refresh';
$lang['system_all_projects'] = 'All Projects';
$lang['system_remove_file'] = 'Remove';
$lang['system_button_export'] = 'Export';
$lang['system_button_export_save'] = 'Export & Save';
$lang['system_click_here'] = 'Here';
$lang['system_select_none'] = 'None';
/* Errors */
$lang['system_error_numeric'] = 'Please enter a numeric value.';
$lang['system_error_freemask'] = 'Please enter a valid value.';
$lang['system_js_error_minlenght'] = 'Enter at least %s characters.';
$lang['system_js_error_prepend'] = '%s can not be empty.';
$lang['system_session_timeout'] = "Your session has timed out. Please login again.";
$lang['system_error_ldap_connect'] = 'Could not connect to the LDAP Server.';
$lang['system_error_ldap_username'] = 'LDAP Login failed, username or password invalid.';
$lang['system_error_unspecified'] = 'An unspecified error ocurred.';
$lang['system_error_update_password'] = "Your password is outdated, please create a new one to continue.";
/* Audit (Always in English) */
$lang['system_audit_view_issues'] = 'View Issues';
$lang['system_audit_account_updated'] = 'Profile/Account information updated';
$lang['system_audit_groups_updated'] = 'Group created/updated';
$lang['system_audit_groups_deleted'] = 'Group deleted';
$lang['system_audit_users_updated'] = 'User created/updated';
$lang['system_audit_users_deleted'] = 'User deleted';
$lang['system_audit_issues_saved'] = 'Issue created/updated';
$lang['system_audit_issues_index_info'] = 'Issue index information updated';
$lang['system_audit_issues_deleted'] = 'Issue mark as deleted';
$lang['system_audit_issues_file_uploaded'] = 'Issue Attachment uploaded';
$lang['system_audit_issues_file_moved'] = 'Issue attachment moved';
$lang['system_audit_attachment_downloaded'] = 'Attachment downloaded';
$lang['system_audit_attachment_deleted'] = 'Attachment deleted';
$lang['system_audit_project_updated'] = 'Project created/updated';
$lang['system_audit_project_deleted'] = 'Project deleted';
$lang['system_audit_login_done'] = 'User logged in';
$lang['system_audit_export_done'] = 'Excel file exported';
$lang['system_audit_login_pass_recover'] = 'Password Recover';
$lang['system_audit_password_updated'] = 'Password Restored';
$lang['system_audit_administration_record_deleted'] = 'Record deleted from administration page';
$lang['system_audit_administration_pass_activated'] = 'Password activated by Administrator';
$lang['system_audit_notifications_retrieved'] = 'Notifications retrieved';
$lang['system_audit_administration_message_broadcasted'] = 'Broadcast message sent';
$lang['system_audit_import_business_preview'] = 'TELUS Impact Description previewed';
$lang['system_audit_import_business'] = 'TELUS Impact Description imported to database';
$lang['system_audit_administration_table_shown'] = 'Administration system table requested';
$lang['system_audit_administration_table_saved'] = 'Administration system table saved';
$lang['system_audit_administration_table_record_deleted'] = 'Administration system table deleted';
$lang['system_audit_view_reports'] = 'Viewing Reports screen';
$lang['system_audit_graphic_requested'] = 'Graphic requested for reports';
$lang['system_audit_account_profile_deleted'] = 'Profile was deleted';
$lang['system_audit_fields_updated'] = 'Field List updated';
$lang['system_audit_administration_message_email'] = 'Test email sent';
$lang['system_audit_pdf_downloaded'] = 'PDF File downloaded';
$lang['system_audit_fields_profiles_created'] = 'System profile created';
$lang['system_audit_fields_profile_deleted'] = 'System profile deleted';
$lang['system_audit_administration_audit_view'] = 'View Audit';
$lang['system_audit_export_no_issue'] = 'Issue does not exist';
$lang['system_audit_account_filter_saved'] = 'Filters saved';
$lang['system_audit_fields_status_change'] = 'Changed Systmne Profile Status';
$lang['system_audit_administration_tip_view'] = 'View Audit TIP Documents';
$lang['system_audit_export_issues_updated'] = 'Issues\' information saved for TIP Document';
?>