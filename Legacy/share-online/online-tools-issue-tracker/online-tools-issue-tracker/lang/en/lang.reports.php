<?php
/**
* @ignore
* $Id: lang.reports.php 129 2009-11-19 17:57:06Z x124246 $
* Reports language file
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
$lang['reports_go_back'] = 'See Main Table';
/* Menu */
$lang['reports_window_title'] = "Reports and Statistics";
$lang['reports_reports_list'] = 'Reports';
$lang['reports_projects_list'] = 'Projects';
$lang['reports_oem_list'] = 'OEM';
$lang['reports_show_selected'] = 'Show Selected Report';
$lang['reports_functional_area'] = 'Category';
/**/
$lang['reports_cat_users'] = 'Users';
$lang['reports_users_connected'] = 'Connected';
$lang['reports_users_connected_title'] = 'Connected Users';
$lang['reports_users_connected_chart'] = 'Online Vs. Offline Users';
$lang['reports_users_issues'] = 'Issues';
$lang['reports_users_issues_title'] = 'Issues per User';
$lang['reports_users_issues_chart'] = '';
$lang['reports_users_connections'] = 'Connections';
$lang['reports_users_connections_title'] = 'Connections statistics';
$lang['reports_users_connections_total_users'] = 'Unique users on %s';
$lang['reports_users_connections_total_connections'] = 'Total connections on %s';

$lang['reports_cat_issues'] = 'Issues';
$lang['reports_issues_total'] = 'Statistics';
$lang['reports_issues_status'] = 'Status';
$lang['reports_issues_status_title'] = 'Issues Status';

$lang['reports_issues_quality'] = 'Quality';
$lang['reports_issues_quality_title'] = 'Issues Quality';
$lang['reports_issues_quality_detail_title'] = 'Issues Quality :: Functional Area :: %s';
$lang['reports_instructions_title'] = 'Insctructions';
$lang['reports_instructions_1'] = 'Select a Report from the list';
$lang['reports_instructions_2'] = 'Select filter options [Projects/OEM]';
$lang['reports_instructions_3'] = 'Click on "Show Selected Report" button';

/* Errors */
$lang['reports_error_report_selected'] = 'Choose one report from the list';
$lang['reports_error_report_unavailable'] = 'Chosen report is unavailable';
?>