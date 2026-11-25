<?php 
#configuration.php includes all common links/global values for all pages
include("configuration.php");
require_once("database/database.php"); 

//start session
Start_Session();

//check if session is active
CheckSession();
?>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
	<meta name="author" content="Iris Wu (Alexander Guevara's css template)" />
	<meta http-equiv="X-UA-Compatible" content="IE=8" />
	<title>TRP Management System</title>
	
	
	
	<link rel="icon" type="image/ico" href="<?php echo $favicon_link?>"> 
	<link rel="stylesheet" type="text/css" href="<?php echo $main_css_link ?>" />
	
	<!--[if lte IE 6]>
	<link href="http://lysithea.tmi.telus.com/inventory/templates/telus/css/default-ie.css" rel="stylesheet" type="text/css" media="screen,projection" />
	<![endif]-->
	
	<!--****************************************BEGIN = jquery from alex's template*****************************-->
	<script type="text/javascript" src="<?php echo http_site_url(false,false)."/js/jquery-4.0.0.min.js"; ?>"></script>
	<script type="text/javascript" src="<?php echo http_site_url(false,false)."/js/custom_jquery.js?v=".filemtime(__DIR__."/js/custom_jquery.js"); ?>"></script>
</head>
<body>
<?php
//connect to DB
$DB_SECURE = new Database($server,$DBusername, $DBpassword,$DBname, $DBPort);
?>


<div style='padding: 10px;'>
	<div class='helpHeader'>::Requirement Mapping Checker::</div>
	<span class='helpSubHeader'>How to use:</span>This tool is designed to assist test case writers to look for requirements that are 'mis-mapped', 'retired', or 'not covered' under each specific TRP version.  Please keep in mind that this is only an <b><i>informational tool</i></b> as it cannot replace your professional judgement and experience.</br></br>
	<div class='helpSubHeader'>Procedure:</div>
	<div class='helpChoices'>
		<ol>
			<li>Please select a TRP version to check.</li>
			<li>Part 1: To check whether any existing requirements were being modified from RMS tool.</li>
			<li>Part 2: To check whether there are any requirements that is not being covered by a test case.</li>
		</ol>
	</div>
	<div class='clear'></div>
	
	<div class='helpSubHeader'>Which TRP version would you like to check?
		<?php
			//get trp versions
			$sqlSELECT = "
				SELECT * 
				FROM {$trpms_version_table} 
				WHERE rms_ver_id <> ? AND rms_ver_id IS NOT NULL 
				ORDER BY ver_id DESC";
		
			$sqlParams = [0];
			$sqlParamsType = "i";
		
			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			
			echo "<select id='req_map_checker_ver'>";
			echo "<option value='0'>--Please Select A Version--</option>";
			
			$rows = $result->findAll();
			foreach ($rows as $row) {
				echo "<option value='" . htmlspecialchars($row['ver_id'], ENT_QUOTES, 'UTF-8') . "'>" . 
					htmlspecialchars($row['display_name'], ENT_QUOTES, 'UTF-8') . "</option>";
			}
			
			echo "</select>";
		?>
	</div>
	</br>
		<span style='font-weight: normal;color: #000000;'><b>Part 1:</b> Look for test cases in this TRP version that is currently using an <u>older version</u> or <u>retired</u> requirement</span>
		</br>
		
		
		<div style='float: left;padding-top: 5px;'>
		<b>Test Area:</b>
		<?php
			//get test areas
			$sqlSELECT = "
				SELECT * 
				FROM {$trpms_subject_table} 
				ORDER BY display_name";
		
			$result = $DB_SECURE->query($sqlSELECT);
			
			echo "<select id='req_map_checker_sub'>";
			echo "<option value='0'>--Please Select A Test Area--</option>";
			
			$rows = $result->findAll();
			foreach ($rows as $row) {
				echo "<option value='" . htmlspecialchars($row['tcg_subject_id'], ENT_QUOTES, 'UTF-8') . "'>" . 
					htmlspecialchars($row['display_name'], ENT_QUOTES, 'UTF-8') . "</option>";
			}
			
			echo "</select>";
		?>
		</div>
		<div id='refresh_req_map_checker_sub' style='float: left;'>
			<span class='ds'>
				<span class='lsbb'>
					<input class='lsb' type='button' value='Refresh'>
				</span>
			</span>
		</div>
		<div id='loading_req_map_checker_sub' style='float: left;color: red;padding-left: 10px;padding-top: 5px;display: none;'>
			Loading...
		</div>
		<div class='clear'></div>
	<div id='req_map_check_result'></div>
	</br></br>
	<div class='helpSubHeader'>
		<span style='font-weight: normal;color: #000000;'><b>Part 2:</b> Look for requirements in this TRP version that are <u>not covered</u> by any test case.</span>
	</div>	
		<div style='float: left;padding-top: 5px;'>
		<b>Subject Area:</b> 
		<?php
			//get req subjects
			$sqlSELECT = "
				SELECT * 
				FROM {$rms_subject_table} 
				ORDER BY display_name";
		
			$result = $DB_SECURE->query($sqlSELECT);
			
			echo "<select id='req_map_checker_req_sub'>";
			echo "<option value='0'>--Please Select A Subject Area--</option>";
			
			$rows = $result->findAll();
			foreach ($rows as $row) {
				echo "<option value='" . htmlspecialchars($row['subject_id'], ENT_QUOTES, 'UTF-8') . "'>" . 
					htmlspecialchars($row['display_name'], ENT_QUOTES, 'UTF-8') . "</option>";
			}
			
			echo "</select>";
		?>
		</div>
		<div id='refresh_req_map_checker_req_sub' style='float: left;'>
			<span class='ds'>
				<span class='lsbb'>
					<input class='lsb' type='button' value='Refresh'>
				</span>
			</span>
		</div>
		<div id='loading_req_map_checker_req_sub' style='float: left;color: red;padding-left: 10px;padding-top: 5px;display: none;'>
			Loading...
		</div>
		<div class='clear'></div>
	<div id='req_map_check_result_req'></div>
</div>
</body>
</html>