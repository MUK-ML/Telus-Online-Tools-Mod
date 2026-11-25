<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
	<meta name="author" content="Iris Wu (Alexander Guevara's css template)" />
	<meta http-equiv="X-UA-Compatible" content="IE=8" />
	<title>TRP Management System</title>
	
	<!--configuration.php includes all common links/global values for all pages-->
	<?php 
	
	include("configuration.php"); 

	//start session
	Start_Session();

	//check if session is active
	CheckSession();
	
	?>
	
	<link rel="icon" type="image/ico" href="<?php echo $favicon_link?>"> 
	<link rel="stylesheet" type="text/css" href="<?php echo $main_css_link ?>" />
</head>
<body>
<div style='padding: 10px;'>
	<div class='helpHeader'>::Old Version::</div>
	<span class='helpSubHeader'>How to use:</span>When <span style='color: red;'>*Old Version</span> appears after a selected requirement, it means that RMS Tool has generated a newer version of this requirement on the database.  Please use the drop down menu to select the appropriate requirement subject to view the newest version of this requirement.</br></br>
	<div class='helpSubHeader'>Suggested Procedure:</div>
	<div class='helpChoices'>
		<ol>
			<li>Select appropriate requirement subject from the drop down list</li>
			<li>Look for the requirement ID that you want to investigate</li>
			<li>Re-select the appropriate version of this requirement by observing the 'Spec Version' column</li>
		</ol>
	</div>
	<div class='clear'></div>

</div>
</body>
</html>