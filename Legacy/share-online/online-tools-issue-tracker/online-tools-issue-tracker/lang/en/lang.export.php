<?php
/**
* @ignore
* $Id: lang.export.php 253 2020-04-28 17:49:11Z x119808 $
* Export language file
*
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @package IssuesTracker
* @subpackage Language
* @copyright Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );

$lang['export_tip_window_title'] = 'Export TIP Document';
$lang['export_tab_tip_information'] = 'TIP Information';
$lang['export_tip_information'] = 'Basic Information';
$lang['export_fitlers'] = 'Filters';
$lang['export_no_filter'] = 'No filters are applied, all issues will be exported';
$lang['export_phase'] = 'Phase';
$lang['export_tip_number'] = 'TIP Number';
$lang['export_tip_number_format'] = 'Format in digits: XXX.X.X or XXX.XX.X';
$lang['export_tip_scope'] = 'Scope';
$lang['export_tip_info'] = 'General Information';
$lang['export_tip_comment'] = 'Comments';
$lang['export_brand'] = 'Brand';
$lang['export_sw_version'] = 'Firmware Version';
$lang['export_hw_version'] = 'Hardware Version';
$lang['export_tab_tip_releases'] = 'Releases';
$lang['export_tip_releases'] = 'Releases table';
$lang['export_tab_tip_technical'] = 'Technical Information';
$lang['export_tip_technical'] = 'Choose all technical information';
$lang['export_tip_select_sw_version'] = 'Select Software Version';
$lang['export_tip_select_hw_version'] = 'Select Hardware Version';

$lang['export_header_system'] = 'System';
$lang['export_header_elements'] = 'Element';
$lang['export_header_features'] = 'Features';
$lang['export_header_stocking'] = 'Stocked Item';

$lang['export_system_umts'] = 'UMTS';
$lang['export_system_pcs'] = 'PCS';
$lang['export_system_iden'] = 'iDEN';
$lang['export_element_handset'] = 'Handset';
$lang['export_element_device'] = 'Device';
$lang['export_element_module'] = 'Module';
$lang['export_element_notebook'] = 'Notebook';
$lang['export_element_speciality'] = 'Speciality Services';
$lang['export_element_data'] = 'Data Device';
$lang['export_element_smartphone'] = 'Smartphone';
$lang['export_features_hspa'] = 'HSPA';
$lang['export_features_hspap'] = 'HSPA+';
$lang['export_features_gprs'] = 'GPRS';
$lang['export_features_egprs'] = 'EGPRS';
$lang['export_features_gsm'] = 'GSM';
$lang['export_features_lte'] = 'LTE';
$lang['export_features_5g'] = '5G';
$lang['export_stock_yes'] = 'Yes';
$lang['export_stock_no'] = 'No';

$lang['export_tip_releases_extra'] = 'Add new items to the release table';
$lang['export_tip_releases_header'] = 'Headers';
$lang['export_tip_releases_title'] = 'Item Name';
$lang['export_tip_releases_description'] = 'Item Description';

$lang['export_tip_modify_project_link'] = '[Modify Project]';
$lang['export_tip_eroom'] = "Click %s to visit the TIP eRoom.";
$lang['export_tip_sharepoint_site'] = "Click %s to visit the TIP Document SharePoint Site.";

$lang['export_email_tip_created'] = "TIP Document for Project %s.";
$lang['export_tab_tip_preview'] = "Preview Issues";
$lang['export_remove'] = "Remove";
$lang['export_button_save'] = "Save";
$lang['export_no_search'] = "You must have at least one Issue for the TIP Document. Please use the search box for filtering.";
/* Messages */
$lang['export_message_issues_saved'] = "Data was saved.";
/* Errors */
$lang['export_error_tip_number'] = "TIP Information Tab:\nTIP Number field is empty";
$lang['export_error_tip_number_format'] = "TIP Information Tab:\nTIP Number format is not correct. The right format is XXX.X.X or XXX.XX.X (All characters must be in digits)";
$lang['export_error_tip_scope'] = "TIP Information Tab:\nScope field is empty";
$lang['export_error_tip_info'] = "TIP Information Tab:\nGeneral Information field is empty";
$lang['export_error_tip_comment'] = "TIP Information Tab:\nComment field is empty";
$lang['export_error_no_project'] = 'No project ID was found.';
$lang['export_error_tip_system'] = "Technical Information Tab:\nYou must select a System value";
$lang['export_error_tip_element'] = "Technical Information Tab:\nYou must select an Element value";
$lang['export_error_tip_features'] = "Technical Information Tab:\nYou must select at least one Feature";
$lang['export_error_tip_stock'] = "Technical Information Tab:\nYou must select a Stocked Item value";
$lang['export_error_tip_releases_title'] = "Item Name field is empty";
$lang['export_error_tip_releases_description'] = "Item Description field is empty";
?>