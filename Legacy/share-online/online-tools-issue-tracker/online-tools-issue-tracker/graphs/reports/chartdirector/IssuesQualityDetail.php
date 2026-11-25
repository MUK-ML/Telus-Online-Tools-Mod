<?php
/**
*	$Id: IssuesQualityDetail.php 198 2013-01-16 14:48:37Z x119808 $
* Issues by Quality Detail (Detailed)
* 
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Issues Tracker
* @subpackage	Graphic
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
global $DB,$vars;

list( $projectsString,$oemsString ) = app_reports_get_projects(_SQL_STRING);
$timeVars = app_reports_get_time_options();
$colors 	= app_reports_get_colors(_IMAGE_LIB_CD);

// Get Functional area information
$sql = $DB->sql_query("
	SELECT functional_area_id,`name`
	FROM ".TBL_PREFIX."functional_areas
	WHERE functional_area_id=".(int)$vars['area']."
");
$areaInfo = $DB->sql_fetch( $sql );

//Get status data from database
$sql = $DB->sql_query("
	SELECT s.status_id,s.`name` AS status_name
	FROM ".TBL_PREFIX."telus_status AS s
	ORDER BY s.`name`
");
while ( $row = $DB->sql_fetch( $sql ) ){
	$status[$row['status_id']] = $row['status_name'];	
}
//Get projects data from database
$sql = $DB->sql_query("
	SELECT project_id,`name` as project_name
	FROM ".TBL_PREFIX."projects
	WHERE project_id IN (".$projectsString.")
	ORDER BY `name`
");
while ( $row = $DB->sql_fetch( $sql ) ){
	$projects[$row['project_id']] = $row['project_name'];	
}
//Get oems data from database
$sql = $DB->sql_query("
	SELECT oem_id,`name` as oem_name
	FROM ".TBL_PREFIX."oems
	WHERE oem_id IN (".$oemsString.")
	ORDER BY `name`
");
while ( $row = $DB->sql_fetch( $sql ) ){
	$oems[$row['oem_id']] = $row['oem_name'];	
}

$loopArray = ($vars['filter']=='oems')?$oems:$projects;

foreach ($loopArray as $id => $name){
	# The labels
	$labels[] = $name;	
	foreach ($status as $sid => $sname){		
		//Get issues data from database
		$sql = $DB->sql_query("
			SELECT COUNT(issue_id) AS total
			FROM ".TBL_PREFIX."issues AS i
			WHERE functional_area_id=".(int)$vars['area']."
				AND ".( ($vars['filter']=='oems')?'i.oem_id':'i.project_id' )."=".(int)$id."
				AND date_discovered BETWEEN ".$timeVars['from']." AND ".$timeVars['to']."
				AND status_id=".(int)$sid."
			ORDER BY ".( ($vars['filter']=='oems')?'oem_id':'project_id' )."	
		");
		while ( $row = $DB->sql_fetch( $sql ) ){			
			# The data for the pie chart
			$data[$sname][] = $row['total'];
		}		
	}
}
# Create a XYChart object of size 580 x 280 pixels
$c = new XYChart(550,400);

$c->setSearchPath(dirname(__FILE__).'/images/');
$c->setBackground($c->linearGradientColor(0, 0, 0, 100, 0xcccccc, 0xffffff), 0x888888 ); 
$c->setRoundedFrame();
$c->setDropShadow();
$c->setBgImage('watermark-logo.png',BottomRight);

$textBoxObj = $c->addTitle("Issues by Quality Detail (".$areaInfo['name'].") (Year ".$timeVars['year'].")", "timesbi.ttf", 13);
$textBoxObj->setMargin2(0,0,10,0); 

# Set the plot area at (50, 50) and of size 500 x 200. Use two alternative background
# colors (f8f8f8 and ffffff)
$c->setPlotArea(50, 50, 480, 290, 0xf8f8f8, 0xffffff);

# Add a legend box at (50, 25) using horizontal layout. Use 8pts Arial as font, with
# transparent background.
$legendObj = $c->addLegend(50, 25, false, "arial.ttf", 8);
$legendObj->setBackground(Transparent);

# Set the x axis labels
$textBoxObj = $c->xAxis->setLabelStyle("arial.ttf",8); 
$textBoxObj->setFontAngle(90);

$c->xAxis->setLabels($labels);

# Draw the ticks between label positions (instead of at label positions)
$c->xAxis->setTickOffset(0.5);

# Add a multi-bar layer with 3 data sets
$layer = $c->addBarLayer2(Side);
# Add data sets.
$j=0;
foreach( $data as $status => $columns ){
	$dataSetObj = $layer->addDataSet($columns,$colors[$j++],$status );
}
# Set 50% overlap between bars
$layer->setOverlapRatio(0.5);

# Add a title to the y-axis
$c->yAxis->setTitle("Number of Issues");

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