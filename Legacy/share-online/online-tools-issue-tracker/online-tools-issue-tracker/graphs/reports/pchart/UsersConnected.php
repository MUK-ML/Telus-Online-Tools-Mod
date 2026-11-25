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

// Dataset definition 
$DataSet = new pData;
$DataSet->AddPoint(array(($users['allusers']-$users['connected']),$users['connected']),"Serie1");
$DataSet->AddPoint(array("Offline","Online"),"Serie2");
$DataSet->AddAllSeries();
$DataSet->SetAbsciseLabelSerie("Serie2");

// Initialise the graph
$Test = new pChart(400,280);
$Test->drawFilledRoundedRectangle(7,7,396,243,5,240,240,240);
$Test->drawRoundedRectangle(5,5,395,245,5,230,230,230);
$Test->createColorGradientPalette(195,204,56,223,110,41,5);

// Draw the pie chart
$Test->setFontProperties(GLOBAL_PATH."pchart/fonts/tahoma.ttf",8);
$Test->AntialiasQuality = 0;
$Test->drawPieGraph($DataSet->GetData(),$DataSet->GetDataDescription(),180,130,110,PIE_PERCENTAGE_LABEL,FALSE,50,20,5);
$Test->drawPieLegend(320,15,$DataSet->GetData(),$DataSet->GetDataDescription(),250,250,250);

// Write the title
$Test->setFontProperties(GLOBAL_PATH."pchart/fonts/MankSans.ttf",10);
$Test->drawTitle(10,20,"Online Users",100,100,100);
$Test->Stroke("data.png");
?>