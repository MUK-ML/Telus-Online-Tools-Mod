<?php
/**
*	$Id: UsersIssues.php 198 2013-01-16 14:48:37Z x119808 $
* 
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Issues Tracker
* @subpackage	Graphic
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
global $DB,$vars;
//Get projects
$projects = app_get_user_projects( $_SESSION['userId'] );
if( $vars['projects'] ){#expecting selection from project list
	$projects = $vars['projects'];
	$projectsString = implode(',',array_values($projects));
}else{
	$projectsString = implode(',',array_keys($projects));
}
//Get data from database
$sql = $DB->sql_query("
	SELECT COUNT(issue_id) AS 'issues',u.user_id,CONCAT(firstname,' ',lastname) AS username
	FROM ".TBL_PREFIX."issues AS i
	 JOIN ".TBL_PREFIX."users AS u USING (user_id)
	WHERE i.project_id IN (".$projectsString.")
	GROUP BY user_id
	ORDER BY COUNT(issue_id) ASC
");
while ( $row = $DB->sql_fetch( $sql ) ){
	# The data for the bar chart
	$data[] = $row['issues'];
	# The labels for the bar chart
	$labels[] = $row['username'];	
}
// Initialize the chart 
$chart = new pChartExt(600, 450);
$chart->pChart->setFontProperties(GLOBAL_PATH."pchart/fonts/tahoma.ttf",8);
$chart->pChart->loadColorPalette(GLOBAL_PATH."pchart/palette.txt");
// Define the data
$data = $data;
$names = $labels;

// Encapsulation Method to build the ranked bar chart and display it
$chart->buildRankedBarChart($data, $names, null, null, null, null, "ASC");
$chart->pChart->Stroke(); 
?>
