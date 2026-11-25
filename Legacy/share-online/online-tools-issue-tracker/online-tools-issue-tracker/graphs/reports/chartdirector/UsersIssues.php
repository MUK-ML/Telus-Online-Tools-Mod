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
//
list( $projectsString,$oemsString ) = app_reports_get_projects(_SQL_STRING);
$timeVars = app_reports_get_time_options();

//Get data from database
$sql = $DB->sql_query("
	SELECT COUNT(issue_id) AS 'issues',u.user_id,CONCAT(firstname,' ',lastname) AS username
	FROM ".TBL_PREFIX."issues AS i
	 JOIN ".TBL_PREFIX."users AS u USING (user_id)
	WHERE ".( ($vars['filter']==='oems')?'i.oem_id IN ('.$oemsString.')':'i.project_id IN ('.$projectsString.')' )."
		AND date_discovered BETWEEN ".$timeVars['from']." AND ".$timeVars['to']."
	GROUP BY user_id
	ORDER BY COUNT(issue_id) ASC
");
while ( $row = $DB->sql_fetch( $sql ) ){
	# The data for the bar chart
	$data[] = $row['issues'];
	# The labels for the bar chart
	$labels[] = $row['username'];
}

# Create a XYChart object of size 600 x 350 pixels
$c = new XYChart(500, 450);

# Add a title to the chart using Arial Bold Italic font
$textBoxObj = $c->addTitle("Issues per User", "arialbi.ttf",13);
$textBoxObj->setMargin2(0,0,10,0); 
# Set the plotarea at (100, 30) and of size 400 x 200 pixels. Set the plotarea
# border, background and grid lines to Transparent
$c->setPlotArea(140, 30, 350, 400, Transparent, Transparent, Transparent,Transparent, Transparent);
/*Issues Tracker Standard*/
$c->setSearchPath(dirname(__FILE__).'/images/');
$c->setColors($transparentPalette);
$c->setBackground($c->linearGradientColor(0, 0, 0, 100, 0xcccccc, 0xffffff), 0x888888 );
$c->setRoundedFrame();
$c->setDropShadow();
$c->setBgImage('watermark-logo.png',BottomRight);    
    
# Add a bar chart layer using the given data. Use a gradient color for the bars,
# where the gradient is from dark green (0x008000) to white (0xffffff)
//$layer = $c->addBarLayer($data, $c->gradientColor(100, 0, 500, 0, 0xcc88ff, 0xffffff),'',3);
$layer = $c->addBarLayer($data,0xcc88ff,'',3);
$layer->setBorderColor(Transparent, barLighting(0.75, 1.75)); 
$layer->setBarGap(0.4, TouchBar);
$layer->set3D(3);

# Swap the axis so that the bars are drawn horizontally
$c->swapXY(true);

# Use the format "xxx" as the bar label
$layer->setAggregateLabelFormat("{value}");

# Set the bar label font to 10 pts Times/dark red (0x663300)
$layer->setAggregateLabelStyle("times.ttf", 10, 0x663300);

# Set the labels on the x axis
$textbox = $c->xAxis->setLabels($labels);

# Set the x axis label font to 10pt Arial
$textbox->setFontStyle("arial.ttf");
$textbox->setFontSize(10);

# Set the x axis to Transparent, with labels in dark red (0x663300)
$c->xAxis->setColors(Transparent, 0x663300);
$c->xAxis->setLabelGap(5);

# Set the y axis and labels to Transparent
$c->yAxis->setColors(Transparent, Transparent);

# Output the chart
header("Content-type: image/png");
print($c->makeChart2(PNG));
?>
