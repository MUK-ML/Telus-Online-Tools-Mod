<?php
/**
*	$Id: UsersConnections.php 198 2013-01-16 14:48:37Z x119808 $
* 
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Issues Tracker
* @subpackage	Graphic
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
global $DB,$vars;
//Get selected months, no months? default is current
if ( !$vars['months'] ){
	$months = array((date('m')-2),(date('m')-1),date('m'));
}else{
	$months = $vars['months'];
}
$colors = array(0xffcc33,0xcccccc,0xcc9999,0x339966,0x999900,0xcc3300,0xff3333, 0x33ff33,0xf040f0,0xff66ff,0x99ffff);
$year = date('Y');
foreach( $months as $n ){$monthsCondition .= "MONTH(date_added)=".$n." OR ";}
$monthsCondition = preg_replace('/ OR $/','',$monthsCondition);

//Get data from database
$sql = $DB->sql_query("
	SELECT COUNT(DISTINCT(user_id)) AS  total_users,DATE(date_added) AS conn_date
	FROM ".TBL_PREFIX."audit
	WHERE user_id>0
		AND module='login'
		AND ( ".$monthsCondition." ) AND YEAR(date_added)=".$year."
	GROUP BY DATE(date_added)
	ORDER BY date_added
");
while ( $row = $DB->sql_fetch( $sql ) ){
	$date = explode('-',$row['conn_date']);
	$days[(int)$date[0]][(int)$date[1]][(int)$date[2]] = array($row['total_users'],$row['conn_date']);
	$monthsName[(int)$date[1]]=date("F", mktime(0, 0, 0, (int)$date[1], 1, $year));	
}
# set labels
for( $i=1;$i<=31;$i++ ){	
	$labels[] = $i;
}
# The labels for the chart
# The data for the chart
# Each day of month
foreach($days[$year] as $month => $temp){
	for( $i=1;$i<=31;$i++ ){
		$data[$month][] = $days[$year][(int)$month][$i][0];
	}
}
# Create a XYChart object of size 450 x 250 pixels, with a pale yellow (0xffffc0)
# background, a black border, and 1 pixel 3D border effect.
$c = new XYChart(500, 450, 0xffffc0, 0, 1);

/*Issues Tracker Standard*/
$c->setSearchPath(dirname(__FILE__).'/images/');
$c->setColors($transparentPalette);
$c->setBackground($c->linearGradientColor(0, 0, 0, 100, 0xcccccc, 0xffffff), 0x888888 );
$c->setRoundedFrame();
$c->setDropShadow();
$c->setBgImage('watermark-logo.png',BottomRight);

# Set the plotarea at (60, 45) and of size 360 x 170 pixels, using white (0xffffff)
# as the plot area background color. Turn on both horizontal and vertical grid lines
# with light grey color (0xc0c0c0)
$c->setPlotArea(40,80,450,300,0xffffff,-1,-1,0xc0c0c0,-1);

# Set the labels on the x axis
$c->xAxis->setLabels($labels);

# Reserve 8 pixels margins at both side of the x axis to avoid the first and last
# symbols drawing outside of the plot area
$c->xAxis->setMargin(8,8);

# Add a title to the y axis
$c->yAxis->setTitle("Total Connections");

$c->addTitle2(BottomLeft,
	"<*font=arial.ttf,size=8*>"
	."* 3 months comparison only"
); 

$textBoxObj = $c->addTitle("Connections per day ".$year, "arialbi.ttf",13);
$textBoxObj->setMargin2(0,0,10,0); 

# Add a legend box at (60, 20) (top of the chart) with horizontal layout. Use 8 pts
# Arial Bold font. Set the background and border color to Transparent.
$legendObj = $c->addLegend(40, 35, false, "arialbd.ttf", 8);
$legendObj->setBackground(Transparent);

# Add a line layer to the chart
$layer = $c->addLineLayer2();

# Add data sets.
$j=0;
foreach( $data as $key => $days ){
	$dataSetObj = $layer->addDataSet($days,$colors[$j++],$monthsName[$key] );
	//$dataSetObj->setDataSymbol2("example.png");
}

# Set the line width to 2 pixels
$layer->setLineWidth(2);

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
