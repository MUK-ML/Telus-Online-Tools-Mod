<?php
/**
*	$Id: IssuesStatus.php 198 2013-01-16 14:48:37Z x119808 $
* Issues by Status 
* 
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Issues Tracker
* @subpackage	Graphic
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
global $DB,$vars;

//
list( $projectsString,$oemsString ) = app_reports_get_projects(_SQL_STRING);
$timeVars = app_reports_get_time_options();

//Get data from database
$sql = $DB->sql_query("
	SELECT `name` AS status_name,COUNT(issue_id) AS total
	FROM ".TBL_PREFIX."issues AS i
		JOIN ".TBL_PREFIX."telus_status AS s USING(status_id)
	WHERE ".( ($vars['filter']==='oems')?'i.oem_id IN ('.$oemsString.')':'i.project_id IN ('.$projectsString.')' )."
		AND date_discovered BETWEEN ".$timeVars['from']." AND ".$timeVars['to']."
	GROUP BY status_id
	ORDER BY total DESC
");
while ( $row = $DB->sql_fetch( $sql ) ){
	# The data for the pie chart
	$data[] = $row['total'];

	# The labels for the pie chart
	$labels[] = $row['status_name'];	
}

$highestDepth = 15;
foreach( $data as $total ){
	# The depths for the sectors
	$depths[] = $highestDepth;
	$highestDepth-=2;	
}

# The icons for the sectors
$icons = array("example.png", "example.png");

# Create a PieChart object of size 400 x 300 pixels
$c = new PieChart(550, 320);

# Use the semi-transparent palette for this chart
$c->setColors($transparentPalette);

#Set directory for loading images to current script directory
#Need when running under Microsoft IIS
$c->setSearchPath(dirname(__FILE__).'/images/');
# Set donut center at (200, 165), and outer/inner radii as 100/50 pixels
$c->setDonutSize(280, 165, 100, 50);

$c->setBackground($c->linearGradientColor(0, 0, 0, 100, 0xcccccc, 0xffffff), 0x888888 ); 
$c->setRoundedFrame();
$c->setDropShadow();
$c->setBgImage('watermark-logo.png',BottomRight);
$textBoxObj = $c->addTitle("Issues by Status (Year ".$timeVars['year'].")", "timesbi.ttf", 13);
$textBoxObj->setMargin2(0,0,10,0); 

# Add icons to the chart as a custom field
//$c->addExtraField($icons);

# Draw the pie in 3D with variable 3D depths
$c->set3D2($depths);

# Use the side label layout method 
$c->setLabelLayout(SideLayout); 
# Set the label box background color the same as the sector color, with glass effect, 
# and with 5 pixels rounded corners 
$t = $c->setLabelStyle(); 
$t->setBackground(SameAsMainColor, Transparent, glassEffect()); 
$t->setRoundedCorners(5);

# Set the border color of the sector the same color as the fill color. Set the line 
# color of the join line to black (0x0) 
$c->setLineColor(SameAsMainColor, 0x000000); 

# Set the start angle to 225 degrees may improve layout when the depths of the sector
# are sorted in descending order, because it ensures the tallest sector is at the
# back.
$c->setStartAngle(225);

# Explode all sectors 10 pixels from the center
$c->setExplode(-1,15); 

# Set the pie data and the pie labels
$c->setData($data, $labels);

# Output the chart
header("HTTP/1.1 200 OK");
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Content-type: image/png");
print($c->makeChart2(PNG));
?>