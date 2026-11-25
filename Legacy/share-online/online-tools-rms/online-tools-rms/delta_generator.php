<?php 
	include("configuration.php");
	require_once("database/database.php");
	
	//start session
	Start_Session();

	//check if session is active
	CheckSession();

	// connect to DB
	$DB_SECURE = new Database($server,$DBusername, $DBpassword,$DBname, $DBPort);
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
	<meta name="author" content="Iris Wu" />
	<meta http-equiv="X-UA-Compatible" content="IE=8" />
	<title>RMS - Delta Generator</title>
	
	<link rel="icon" type="image/ico" href="<?php echo $favicon_link?>"> 
	<link rel="stylesheet" type="text/css" href="<?php echo $main_css_link ?>?v=<?php echo filemtime(__DIR__.'/css/stylesheets.css'); ?>" />
	
	<!--****************************************BEGIN = jquery from alex's template*****************************-->
	<script type="text/javascript" src="<?php echo http_site_url(false,false)."/js/jquery-4.0.0.min.js"; ?>"></script>
	<script type="text/javascript" src="<?php echo http_site_url(false,false)."/js/jquery.ba-hashchange.min.js"; ?>"></script>
	<script type="text/javascript" src="<?php echo http_site_url(false,false)."/js/jquery.form.js?v=".filemtime(__DIR__."/js/jquery.form.js"); ?>"></script>
	<script type="text/javascript" src="<?php echo http_site_url(false,false)."/js/custom_jquery.js?v=".filemtime(__DIR__."/js/custom_jquery.js"); ?>"></script>
</head>
<body>
<div style='padding: 10px;'>
	<div class='helpHeader'>Delta Generator</div>
	<span class='helpSubHeader'>How to use:</span>This tool is designed to generate an overview of deltas between two specification versions.</br></br>
	<div class='helpSubHeader'>Procedure:</div>
	<div class='helpChoices'>
		<ol>
			<li>Please select two specification versions to compare.</li>
			<li>Please select a subject area.</li>
			<li>Click 'Generate' button.</li>
		</ol>
	</div>
	<div class='clear'></div>
	
	<div class='helpSubHeader'>1. Which specification versions would you like to compare?</br>
		<?php
			//get rms versions
			$sqlSELECT = "SELECT * FROM ". $rms_version_table ." ORDER BY ver_id DESC";
			$result = $DB_SECURE->query($sqlSELECT);
			$rows = $result->findAll();

			$verStr = '';
			foreach($rows as $row){
				$verStr = $verStr. "<option value=". $row['ver_id'] .">". $row['display_name'] ."</option>";
			}
			//ver 1
			echo "<div style='color: #666666; float: left; width: 100px;'>Old Version: </div> ";
			echo "<select style='float: left;' id='delta_gen_ver_1'>";
			echo "<option value='0'>--Please Select--</option>";
			echo $verStr;
			echo "</select>";
			echo "<div class='clear'></div>";
			echo "<div style='color: #666666; float: left; width: 100px;'>New Version: </div> ";
			//ver 2
			echo "<select style='float: left;' id='delta_gen_ver_2'>";
			echo "<option value='0'>--Please Select--</option>";
			echo $verStr;
			echo "</select>";
			echo "<div class='clear'></div>";
		?>
	</div></br>
	<div class='helpSubHeader'>2. Which Subject Area would you like to compare?</br>
		<?php
			//get test areas
			$sqlSELECT = "
				SELECT 
					* 
				FROM {$rms_subject_table} 
				ORDER BY display_name";

			$result = $DB_SECURE->query($sqlSELECT);
			$rows = $result->findAll();

			echo "<select id='delta_gen_sub'>";
			echo "<option value='0'>--All--</option>";
			foreach($rows as $row){
				echo "<option value='" . htmlspecialchars($row['subject_id'], ENT_QUOTES, 'UTF-8') . "'>" . 
					htmlspecialchars($row['display_name'], ENT_QUOTES, 'UTF-8') . "</option>";
			}
			echo "</select>";
		?>
	</div></br>
	<div class='helpSubHeader'>
		<div style='padding-top: 5px;float: left;'>3.</div>
		<div id='delta_gen_refresh_btn' style='float: left;'>
			<span class='ds' style=''>
				<span class='lsbb'>
					<input class='lsb' type='button' value='Generate'>
				</span>
			</span>
		</div>
		<div id='loading_delta_gen' style='float: left;color: red;padding-left: 10px;padding-top: 5px;display: none;'>
			Loading...
		</div>
	</div>
		<div class='clear'></div>
	<div id='delta_gen_result'></div>
	
</div>
</body>
</html>