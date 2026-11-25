<?php
/**
* @ignore
* $Id: lang.administration.php 169 2010-07-19 17:48:45Z x124246 $
* Administration language file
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
/* Words */
$lang['admin_window_main_title'] = '%s Administration';
$lang['administration_delete'] = 'Delete';
$lang['administration_click_to_remove'] = 'Click here to end this session.';
$lang['administration_click_to_activate'] = 'Click here to activate this new password.';
$lang['administration_activate'] = 'Activate';
$lang['administration_open_sessions_title'] = 'Open Sessions';
$lang['administration_password_request_title'] = 'Password Requests';
$lang['administration_broadcast_message_title'] = 'Broadcast Message';
$lang['administration_broadcast_message'] = 'Message';
$lang['administration_broadcast_expiration_date'] = 'Expiration Date:';
$lang['administration_error_broadcast_expiration_date'] = 'Enter expiration date';
$lang['administration_broadcast_connected_only'] = 'Send to connected users only';
$lang['administration_broadcast_expiration_date_time'] = 'At';
$lang['administration_system_tables'] = 'System Tables';
$lang['administration_system_dashboard'] = 'Dashboard';
$lang['administration_error_table_id'] = 'ID is not present,please contact the administrator';
$lang['administration_delete_session'] = 'Delete Session';
$lang['administration_tables_bands'] = 'Bands';
$lang['administration_click_to_remove_session'] = 'Remove session';
$lang['administration_tables_total_issues'] = '%s Issue(s) found.';
$lang['administration_click_to_add_band'] = 'Add New Band';
$lang['administration_click_to_remove_band'] = 'Remove Band';
$lang['administration_click_to_edit_band'] = 'Edit Band';
$lang['administration_send_message'] = 'Send Message';
$lang['administration_tables_carriers'] = 'Carriers';
$lang['administration_click_to_add_carrier'] = 'Add New Carrier';
$lang['administration_click_to_remove_carrier'] = 'Remove Carrier';
$lang['administration_click_to_edit_carrier'] = 'Edit Carrier';
$lang['administration_tables_areas'] = 'Functional Areas';
$lang['administration_click_to_add_area'] = 'Add New Functional Area';
$lang['administration_click_to_remove_area'] = 'Remove Functional Area';
$lang['administration_click_to_edit_area'] = 'Edit Functional Area';
$lang['administration_tables_impact_category'] = 'Impact Categories';
$lang['administration_click_to_add_impact_category'] = 'Add New Impact Category';
$lang['administration_click_to_remove_impact_category'] = 'Remove Impact Category';
$lang['administration_click_to_edit_impact_category'] = 'Edit Impact Category';
$lang['administration_tables_phases'] = 'Phases';
$lang['administration_click_to_add_phases'] = 'Add New Phase';
$lang['administration_click_to_remove_phases'] = 'Remove Phase';
$lang['administration_click_to_edit_phases'] = 'Edit Phase';
$lang['administration_system_users'] = 'Users';
$lang['administration_system_groups'] = 'Groups';
$lang['administration_system_folder_explorer'] = 'Folder Management';
$lang['administration_system_field_list'] = 'Field List';
$lang['administration_email_test'] = 'Test Email';
$lang['administration_email_test_button'] = 'Send Email';
$lang['administration_email_information'] = 'This information will be sent to:';
$lang['administration_system_variables'] = 'System Variables';
$lang['administration_window_system_variables'] = 'System Variables';
$lang['administration_system_header_name'] = 'Name';
$lang['administration_system_header_value'] = 'Value';
$lang['administration_system_header_description'] = 'Description';
$lang['administration_system_profiles'] = 'Profiles';
$lang['administration_audit'] = 'Audit';
$lang['administration_window_audit'] = 'Audit';
$lang['administration_audit_header_date'] = 'Date and Time';
$lang['administration_audit_header_username'] = 'Username';
$lang['administration_audit_header_module'] = 'Module';
$lang['administration_audit_header_action'] = 'Action';
$lang['administration_audit_header_ip'] = 'IP';
$lang['administration_click_to_add_oem'] = 'Add New OEM';
$lang['administration_tables_oem'] = 'OEM';
$lang['administration_click_to_remove_oem'] = 'Remove OEM';
$lang['administration_click_to_edit_oem'] = 'Edit OEM';
$lang['administration_tip'] = 'TIP Documents';
$lang['administration_window_export_tip'] = 'TIP Documents';
$lang['administration_tip_header_date'] = 'Date';
$lang['administration_tip_header_brief'] = 'Brief';
$lang['administration_tip_header_detail'] = 'Detail';
$lang['administration_tip_header_hash'] = 'Hash';
$lang['administration_tip_header_issue_number'] = 'Issue #';
$lang['administration_tip_header_tip_number'] = 'TIP Issue #';
$lang['administration_tip_select_project'] = 'Select Project: ';
/* Forms */
$lang['administration_form_bands'] = 'Bands %s';
$lang['administration_band_name'] = 'Band Name';
$lang['administration_form_carriers'] = 'Carriers %s';
$lang['administration_carrier_name'] = 'Carrier Name';
$lang['administration_form_areas'] = 'Functional Areas %s';
$lang['administration_area_name'] = 'Functional Area Name';
$lang['administration_area_desc'] = 'Functional Area Description';
$lang['administration_area_category'] = 'Category';
$lang['administration_area_active'] = 'Active';
$lang['administration_form_phases'] = 'Phase %s';
$lang['administration_phase_name'] = 'Phase Name';
$lang['administration_form_oems'] = 'OEM %s';
$lang['administration_oem_name'] = 'OEM Name';
$lang['administration_oem_user'] = 'Default User';
/* Messages */
$lang['administration_message_session_deleted'] = 'Session deleted from database, user will be disconnected.';
$lang['administration_message_session_question'] = 'Delete user session from database?';
$lang['administration_message_password_reset'] = 'Password has been restored.';
$lang['administration_message_password_question'] = 'Activate password recovery?';
$lang['administration_message_password_reset_no_mail'] = 'Password has been restored, however the confirmation email could not be sent to the user.';
$lang['administration_message_activate_password'] = 'Password activated by Administrator';
$lang['administration_message_broadcast_sent'] = 'Message has been sent to all users.';
$lang['administration_message_tables_data_saved'] = 'Information has been successfully saved';
$lang['administration_message_record_deleted'] = 'Table record has been deleted';
$lang['administration_message_delete_band'] = 'Are you sure you want to delete the selected Band?<br /> <b>%s</b>';
$lang['administration_message_delete_carrier'] = 'Are you sure you want to delete the selected Carrier?<br /> <b>%s</b>';
$lang['administration_message_delete_area'] = 'Are you sure you want to delete the selected Functional Area?<br /> <b>%s</b>';
$lang['administration_message_delete_impact_category'] = 'Are you sure you want to delete the selected Impact Category?<br /> <b>%s</b>';
$lang['administration_message_delete_phases'] = 'Are you sure you want to delete the selected Phase?<br /> <b>%s</b>';
$lang['administration_message_email_sent'] = 'The message has been sent to <b>%s</b>';
$lang['administration_email_message_test'] = 'Email function testing';
$lang['administration_message_email_stored'] = 'The message has been stored in the database and will be sent to <b>%s</b>';
$lang['administration_message_delete_oem'] = 'Are you sure you want to delete the selected OEM?<br /> <b>%s</b>';
/* Errors */
$lang['administration_error_could_not_process'] = 'Could not process data.';
$lang['administration_error_session_not_deleted'] = 'Session could not be deleted.';
$lang['administration_error_could_not_recover'] = 'Could not recover your Password';
$lang['administration_error_user_disabled'] = 'This Account is disabled.';
$lang['administration_error_hash_no_exists'] = 'The User Id provided does not exists.';
$lang['administration_error_password_no_updated'] = 'Password could not be restored.';
$lang['administration_error_broadcast_message'] = 'Please include your message.';
$lang['administration_error_date'] = 'Please include the expiration date.';
$lang['administration_error_date_format'] = 'The date format is invalid, the right format is (dd/mm/YYYY)';
$lang['administration_error_date_past'] = 'The date entered is not valid, the expiration date must be in the future.';
$lang['administration_message_record_not_deleted'] = 'Record could not be deleted';
$lang['administration_error_band_name'] = 'Band name field is missing.';
$lang['administration_error_tables_band_related_issues'] = 'Selected band has one or more Issues related.<br />Can not delete it.';
$lang['administration_error_carrier_name'] = 'Carrier name field is missing.';
$lang['administration_error_tables_carrier_related_issues'] = 'Selected carrier has one or more Issues related.<br />Can not delete it.';
$lang['administration_error_area_name'] = 'Functional Area name field is missing.';
$lang['administration_error_area_desc'] = 'Functional Area description 	field is missing.';
$lang['administration_error_area_category'] = 'Category is missing';
$lang['administration_error_tables_areas_related_issues'] = 'Selected functional area has one or more Issues related.<br />Can not delete it.';
$lang['administration_error_impact_category_name'] = 'Impact Category name field is missing.';
$lang['administration_error_tables_impact_category_related_issues'] = 'Selected Impact Category has one or more Issues related.<br />Can not delete it.';
$lang['administration_error_phase_name'] = 'Phase name field is missing.';
$lang['administration_error_tables_phase_related_issues'] = 'Selected Phase has one or more Issues related.<br />Can not delete it.';
$lang['administration_error_email_message'] = 'Email message is not present';
$lang['administration_error_email_sent'] = 'The email message could not be sent to the recipient(s)';
$lang['administration_error_oem_name'] = 'OEM name field is missing';
$lang['administration_error_tables_oem_related_issues'] = 'Selected OEM has one or more Issues related.<br />Can not delete it.';
$lang['administration_error_tables_oem_related_projects'] = 'Selected OEM has one or more Projects related.<br />Can not delete it.';
/* Application Version */
$lang['administration_application_version'] = 'Application Version';
$lang['administration_version_label'] = 'Version';
?>