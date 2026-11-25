<?php
/**
* @ignore
* $Id: lang.projects.php 224 2013-10-15 20:23:45Z x109829 $
* Projects language file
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
$lang['projects_main_view'] = 'Viewing Projects';
$lang['projects_add_new'] = 'Add New Project';
$lang['projects_name'] = 'Project Name';
$lang['projects_prime'] = 'Project Prime';
$lang['projects_oem'] = 'OEM / Vendor';
$lang['projects_device'] = 'Device Type';
$lang['projects_brand'] = 'Brands';
$lang['projects_title_modify'] = 'Modify Project %s';
$lang['projects_title_add'] = 'Add Project';
$lang['projects_tab_basic_information'] = 'Basic Information';
$lang['projects_tab_groups_information'] = 'Related Groups';
$lang['projects_tab_users_information'] = 'Users';
$lang['projects_select_devices'] = 'Select from the list';
$lang['projects_select_oems'] = 'Select from the list';
$lang['projects_select_primes'] = 'Select from the list';
$lang['projects_user_name'] = 'Username';
$lang['projects_total_issues'] = 'Total Issues';
$lang['projects_model'] = 'Launch Model Name';
$lang['projects_model_number'] = 'Launch Model Number';
$lang['projects_trp_name'] = 'TRP Tool Project Name';
$lang['projects_tab_versions'] = 'Phases Versions';
$lang['projects_phase'] = 'Phase';
$lang['projects_found_sw_vesion'] = 'Software Version';
$lang['projects_still_sw_vesion'] = 'Still in Software Version';
$lang['projects_fixed_sw_vesion'] = 'Fixed in Software Version';
$lang['projects_found_hw_vesion'] = 'Hardware Version';
/* Message */
$lang['projects_message_edit'] = 'Edit project';
$lang['projects_message_delete'] = 'Delete project';
$lang['projects_message_saved'] = 'Project %s has been saved.';
$lang['projects_message_modified'] = 'Project %s has been updated.';
$lang['projects_message_deleted'] = 'Project %s has been deleted.';
/* Errors */
$lang['projects_error_name'] = 'Please add the project name.';
$lang['projects_error_device'] = 'Select a Device Type from the list';
$lang['projects_error_prime'] = 'Select a Prime from the list';
$lang['projects_error_oem'] = 'Select an OEM from the list';
$lang['projects_error_name_exists'] = 'The project name already exists in the database.  Please use a different project name.';
$lang['projects_error_related_issues'] = 'The selected project has Issues, cannot be deleted.';
$lang['group_error_groups'] = 'Please select at least one group for this project.';
$lang['projects_error_model'] = 'Please add the model name';
$lang['projects_error_model_number'] = 'Please add the model number';
$lang['projects_error_multiple_users'] = 'Multiple user selection is not allowed for group "%s"';
?>