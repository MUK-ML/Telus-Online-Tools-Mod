<?php
/**
* @ignore
* $Id: lang.import.php 205 2013-03-15 15:16:40Z x119808 $
* Import language file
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
/**/
$lang['import_window_main_title'] = 'Import Vendor Comments';
$lang['import_upload_file'] = 'Upload Vendor Comments XML File';
$lang['import_preview_data'] = 'Preview Data from XML file';
$lang['import_send_data'] = 'Import to Database';
$lang['import_start_over'] = 'Start Over';
$lang['import_window_issues_new'] = 'Import New Issues';
$lang['import_information'] = 'Select one of the options below to begin the Import process. The expected file format is XML (Extensible Markup Language).';
$lang['import_instructions'] = 'Instructions';
$lang['import_upload_file_issues'] = 'Upload New Issues XML File';
$lang['import_preview_data_issues'] = 'Preview Data from XML file';
$lang['import_send_data_issues'] = 'Import to Database';
$lang['import_start_over'] = 'Start Over';
$lang['import_window_issues_new'] = 'Import New Issues';
//$lang['import_downloads'] = 'To upload a file just save your exported XLS (Excel file), as XML Spreadsheet 2003 from the Save As -> Other Formats menu in Excel 2007.<br />For new issues please click <a href="http://lysithea/WTDC/TCSG/downloads/" target="_blank"><b>here</b></a> to download the New Issues Template.';
$lang['import_downloads'] = 'To upload a file just save your exported XLS (Excel file), as XML Spreadsheet 2003 from the Save As -> Other Formats menu in Excel 2007.';
$lang['import_issues_in_file'] = 'Import file content';
$lang['import_business_upload_file'] = 'Import TELUS Business Impact File';
$lang['import_change_project'] = 'Selected Project';
/* Headers */
$lang['import_header_brief'] = 'Brief';
$lang['import_header_description'] = 'Detailed Description';
$lang['import_header_category'] = 'Category';
$lang['import_header_area'] = 'Functional Area';
$lang['import_header_discovered_date'] = 'Discovered Date';
$lang['import_header_found_phase'] = 'Found in Phase';
$lang['import_header_found_version'] = 'Found in SW Version';
$lang['import_header_test_case'] = 'Test Case #';
$lang['import_header_technology'] = 'Technology';
$lang['import_header_band'] = 'Band';
$lang['import_header_carrier'] = 'Carrier / Network';
$lang['import_header_tech_impact'] = 'Technical Impact';
$lang['import_header_tech_probability'] = 'Technical Probability';
$lang['import_header_impact_description'] = 'TELUS Impact Description';
$lang['import_header_reporter_comments'] = 'Reporter Comments';
$lang['import_header_telus_actions'] = 'TELUS Activities/Comments';
$lang['import_header_isv_actions'] = 'ISV Activities/Comments';
$lang['import_header_oem_actions'] = 'OEM Actions/Comments';
/* Messages */
$lang['import_vendors_message_comments_previewed'] = 'Data was previewed on screen.';
$lang['import_issues_message_comments_previewed'] = 'Data was previewed on screen.';
$lang['import_message_comments_saved'] = 'Data imported succesfully to the database.';
$lang['import_message_issues_saved'] = 'Data imported succesfully to the database.';
$lang['system_audit_import_file_uploaded'] = 'File %s uploaded';
/* Errors */
$lang['import_error_no_project_selected'] = 'No Project Selected';
$lang['import_error_file_no_exists'] = 'File does not exists';
?>