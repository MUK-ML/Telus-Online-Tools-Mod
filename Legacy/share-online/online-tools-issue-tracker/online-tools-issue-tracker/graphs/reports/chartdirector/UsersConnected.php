<?php
/**
*	$Id: UsersConnected.php 198 2013-01-16 14:48:37Z x119808 $
* 
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Issues Tracker
* @subpackage	Graphic
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
global $DB;

//Get data from database
$sql = $DB->sql_query("
	SELECT COUNT(user_id) AS total,'allusers' AS type
	FROM ".TBL_PREFIX."users
	WHERE enabled=1
	UNION 
	SELECT COUNT(DISTINCT (username)) AS total,'connected' AS `type`
	FROM ".TBL_PREFIX."sessions	
");
while ( $row = $DB->sql_fetch( $sql ) ){
	$users[$row['type']] = $row['total'];
}
# The data for the pie chart
$data = array(($users['allusers']-$users['connected']),$users['connected']);

# The depths for the sectors
$depths = array(15, 15);

# The labels for the pie chart
$labels = array("Users Offline", "Users Online");

# The icons for the sectors
$icons = array("example.png", "example.png");

# Create a PieChart object of size 400 x 300 pixels
$c = new PieChart(400, 280);

# Use the semi-transparent palette for this chart
$c->setColors($transparentPalette);

# Set the background to metallic light blue (CCFFFF), with a black border and 1 pixel
# 3D border effect,
//$c->setBackground(metalColor(0xccccff), 0x000000, 1);

#Set directory for loading images to current script directory
#Need when running under Microsoft IIS
$c->setSearchPath(dirname(__FILE__).'/images/');
# Set donut center at (200, 165), and outer/inner radii as 100/50 pixels
$c->setDonutSize(200, 165, 100, 50);

$c->setBackground($c->linearGradientColor(0, 0, 0, 100, 0xcccccc, 0xffffff), 0x888888 ); 
$c->setRoundedFrame();
$c->setDropShadow();
$textBoxObj = $c->addTitle("Online Vs Offline Users", "timesbi.ttf", 13);
$textBoxObj->setMargin2(0,0,10,0); 

# Add a title box using 13 pts Times Bold Italic font and metallic blue (8888FF)
# background color
//$textBoxObj = $c->addTitle("Online Vs. Offline Users", "timesbi.ttf", 13);
//$textBoxObj->setBackground(metalColor(0x8888ff));
# Add a title box with title written in CDML, on a sky blue (A0C8FF) background with
# glass effect
/*$textBoxObj = $c->addTitle(
    "Hi", "timesbi.ttf", 15, 0x000080);
$textBoxObj->setBackground(0xcccccc, 0x000000, glassEffect());*/

//$c->addText(280, 225, "TELUS &copy;".date('Y'), "arial.ttf", 10);
$c->setBgImage('watermark-logo.png',BottomRight);

# Set the pie data and the pie labels
$c->setData($data, $labels);

# Add icons to the chart as a custom field
//$c->addExtraField($icons);

# Configure the sector labels using CDML to include the icon images
$c->setLabelFormat(
    "<*block,valign=absmiddle*><*img={field0}*> <*block*>{label}\n{percent}%<*/*>".
    "<*/*>");

# Draw the pie in 3D with variable 3D depths
$c->set3D2($depths);

# Set the start angle to 225 degrees may improve layout when the depths of the sector
# are sorted in descending order, because it ensures the tallest sector is at the
# back.
$c->setStartAngle(225);

# Output the chart
header("Content-type: image/png");
print($c->makeChart2(PNG));
?>