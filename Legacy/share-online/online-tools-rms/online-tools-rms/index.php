<?php
include("configuration.php"); 

//start session
Start_Session();

if (empty($_SESSION)) {
	$redirectURL = $_SERVER['DOMAIN_URL'];
    
	header('Location: '.$redirectURL);
}
else {
	CheckSession();
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
	<meta name="author" content="Iris Wu (Alexander Guevara's css template)" />
	<meta http-equiv="X-UA-Compatible" content="IE=8" />
	<title>RMS Tool</title>
	
	<!--configuration.php includes all common links/global values for all pages-->
	
	<link rel="icon" type="image/ico" href="<?php echo $favicon_link?>"> 
	<link rel="stylesheet" type="text/css" href="<?php echo $main_css_link ?>?v=<?php echo filemtime(__DIR__.'/css/stylesheets.css'); ?>" />


	<!--[if lte IE 6]>
	<link href="http://lysithea.tmi.telus.com/inventory/templates/telus/css/default-ie.css" rel="stylesheet" type="text/css" media="screen,projection" />
	<![endif]-->
	
	<!--****************************************BEGIN = jquery from alex's template*****************************-->
	<script type="text/javascript" src="<?php echo http_site_url(false,false)."/js/jquery-4.0.0.min.js"; ?>"></script>
	<script type="text/javascript" src="<?php echo http_site_url(false,false)."/js/jquery.ba-hashchange.min.js"; ?>"></script>
	<script type="text/javascript" src="<?php echo http_site_url(false,false)."/js/jquery.form.js?v=".filemtime(__DIR__."/js/jquery.form.js"); ?>"></script>
	<script type="text/javascript" src="<?php echo http_site_url(false,false)."/js/custom_jquery.js?v=".filemtime(__DIR__."/js/custom_jquery.js"); ?>"></script>
	<!--****************************************END = jquery from alex's template*****************************-->

	<!--****************************************BEGIN = jquery from iris**************************************-->
	<script type="text/javascript">
		$(document).ready(function() {
				
		});
	</script>
	<!--****************************************END = jquery from iris**************************************-->
</head>
<body id="">
	<div id='user_id' style='display: none;'><?php echo isset($_SESSION['user_id'])? $_SESSION['user_id'] : ''; ?></div>
	<div id='page_trans' style='display: none;'><?php echo isset($_SESSION['page_trans'])? $_SESSION['page_trans'] : ''; ?></div>
	<div id="container">
		<div id="header">
			<div class="relative">
				<div id="header-logo"><a href="#">RMS Tool</a></div>
				<div id="header-name"><a class="black" href="#"><strong>RMS Tool</strong></a> <span>TS Devices &amp; Applications - Wireless Device Realization</span><br /><br /></div>
				<div id="header-buttons">
					<div class="buttons" id="logout-button" style="display: none;">
						<span class="button"><a href="javascript:document.getElementById('logout-button').click();"><img class="pointer" title="" alt="" src="<?php echo $logout_img; ?>" width="32" height="32" /></a></span>
						<br />
						<span class="text"><a href="javascript:document.getElementById('logout-button').click();">Logout</a></span>
					</div>
				</div>
				<div class="clear"></div>
			</div>
			<div class="clear"></div>
		</div>
		<a name="page-top" id="page-top" href="#"></a>
		<div id="navigation" style="display: none;">
			<ul id="nav">
				<li><a>Development Tool</a>
					<ul>
						<li><a id='req_versions'>Requirement Overview</a></li>
				<?php 
					//check user type - only admin will see this button
					//check admin = 1
					$displayUserArr = array("1","3","5");
					$display = false;
					foreach ($displayUserArr as $userType) {						
						if (isset($_SESSION['user_type']) && $_SESSION['user_type'] == $userType) {
							$display = true;
							break;
						}
					}
					if ($display) { 
				?>
						<li><a id='req_editor'>Requirement Editor</a></li>
				<?php } ?>
					</ul>
					<div class='clear'></div>
				</li>
				<?php
				/*
				<li><a>Requirements Statistics</a>
					<ul>
						<li><a id='req_count'>Requirement Counts</a></li>
						<li><a id='export_req_to_excel'>Export Data</a></li>
					</ul>
					<div class='clear'></div>
				</li>
				*/
				?>
				<li><a>My Tools</a>
					<ul>	
				<?php 
					//check user type - only admin will see this button
					//check admin = 1
					$displayUserArr = array("1");
					$display = false;
					foreach ($displayUserArr as $userType) {						
						if (isset($_SESSION['user_type']) && $_SESSION['user_type'] == $userType) {
							$display = true;
							break;
						}
					}
					if ($display) { 
				?>
						<li><a id='admin_tool'>Admin Tool</a></li>
				<?php } ?>
					</ul>
					<div class='clear'></div>
				</li>
			</ul>
			
			<div id='username_display' style='display: none;float: right;'>
					<?php 
						if(isset($_SESSION['display_name'])) {

							$sqlSELECT = "SELECT u.display_name AS name, ut.display_name AS accountType";
							$sqlSELECT = $sqlSELECT. " FROM ". $user_table ." AS u";
							$sqlSELECT = $sqlSELECT. " LEFT JOIN ". $user_type_table ." AS ut ON u.user_type=ut.user_type_id";
							$sqlSELECT = $sqlSELECT. " WHERE u.user_id=?";
						
							$DB_SECURE_IDX = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
							$result = $DB_SECURE_IDX->query($sqlSELECT, [(int)$_SESSION['user_id']], "i");
							$row = $result->findOne();
						
							echo "Hello ". htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ." (". htmlspecialchars($row['accountType'], ENT_QUOTES, 'UTF-8') .")";
						}
					?>
			</div>
			<div class='clear'></div>
		</div>
		<div id="content" style="">
		<!-- Toolbar section -->
		<div id="toolbar" style="display: none;">
			<h2>
				<a class="purple back" href="#">
					<span id='section_name' class="separator">Development Tool</span>
					
				</a>
				<div id='loading_animation'><img src="images/loading4.gif" alt="Wait" /></div>
			</h2>
			
		</div>
		<!-- End Toolbar section -->
<div id="internal-wrapper" style="display: none;">
	<!--body content goes here using jquery 'load'-->
</div>		
</div>
	<div class="clear"></div>
	<div style="height: 70px;">
	</div>
	<div id="footer">			
			<div style="float:left;padding:0 5px;height: 30px;vertical-align: middle;line-height: 30px;">TELUS Confidential || RMS Tool <?php echo config_load('site_application_version_rms');?> - TELUS &copy; <?php echo date('Y');?></div>
	</div>
</div>
</body>
</html>
