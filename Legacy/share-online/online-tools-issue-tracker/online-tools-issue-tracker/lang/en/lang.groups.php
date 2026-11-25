<?php
/**
* @ignore
* $Id: lang.groups.php 85 2009-09-04 20:16:49Z x124246 $
* Groups language file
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
/* Info */
$lang['groups_view_modules'] = 'View Module Access';
$lang['group_add_new'] = 'Add new group';
$lang['group_name'] = 'Group Name';
$lang['group_modules'] = 'Available Modules';
$lang['group_sme_list'] = 'SME';
$lang['group_tab_basic_information'] = 'Basic Information';
$lang['group_tab_module_information'] = 'Modules Permissions';
$lang['group_tab_view_information'] = 'Default Fields View';
$lang['group_tab_fields_information'] = 'Issues Fields Permissions';
$lang['group_tab_fields_access'] = 'Fields Access';
$lang['group_title_modify'] = 'Modify Group %s';
$lang['group_title_add'] = 'Add Group';
$lang['group_no_modules'] = 'No modules added';
$lang['group_module_title'] = 'Modules';
$lang['group_select_read_access'] = 'Read';
$lang['group_select_read_write_access'] = 'Read & Write';
$lang['group_tab_functional_areas'] = 'Functional Areas';
$lang['group_functional_area'] = 'Functional Area';
$lang['group_tab_projects'] = 'Projects';
$lang['group_project'] = 'Project';
$lang['group_prime'] = 'Primes Group holder';
$lang['group_prime_list'] = 'Primes Group';
$lang['group_window_main_title'] = 'Groups';
$lang['groups_groups_list_nav'] = 'Groups list';
$lang['groups_categories'] = 'Categories';
$lang['groups_selecting_categories'] = 'Ctrl+Left click for selecting more than one category';
/* Fields */
$lang['group_sme'] = 'Add to SME List?';
/* Messages */
$lang['groups_message_delete'] = 'delete group';
$lang['groups_message_edit'] = 'modify group';
$lang['group_message_saved'] = 'Group %s saved';
$lang['group_message_modified'] = 'Group %s updated successfully';
$lang['group_message_deleted'] = 'Group %s deleted successfully';
/* Errors */
$lang['group_error_name'] = 'Group field is empty.';
$lang['group_error_access'] = 'Please add at least one module.';
$lang['group_error_name_exists'] = 'Group name exists.';
$lang['group_error_admin_delete'] = 'Cannot delete System Admin Group.';
$lang['group_error_related_issues'] = 'The group you are trying to delete has related issues or users, the group cannot be deleted.';
$lang['group_error_projects'] = 'At least choose one project.';
$lang['groups_error_categories'] = 'Select at least one Category';
?>