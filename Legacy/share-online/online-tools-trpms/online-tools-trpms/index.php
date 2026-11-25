<?php
include("configuration.php");
require_once("database/database.php");

//start session
Start_Session();


if (empty($_SESSION)) {
	// $redirectURL = $_SERVER['SERVER_NAME'];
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
	<title>TRP Management System</title>
	
	<!--configuration.php includes all common links/global values for all pages-->
	
	<link rel="icon" type="image/ico" href="<?php echo $favicon_link?>"> 
	<link rel="stylesheet" type="text/css" href="<?php echo $main_css_link ?>?svn=37" />


	<!--[if lte IE 6]>
	<link href="http://lysithea.tmi.telus.com/inventory/templates/telus/css/default-ie.css" rel="stylesheet" type="text/css" media="screen,projection" />
	<![endif]-->
	
	<!--****************************************BEGIN = jquery from alex's template*****************************-->
	<script type="text/javascript" src="<?php echo http_site_url(false,false)."/js/jquery-4.0.0.min.js"; ?>"></script>
	<script type="text/javascript" src="<?php echo http_site_url(false,false)."/js/custom_jquery.js?v=".filemtime(__DIR__."/js/custom_jquery.js"); ?>"></script>
	<!--****************************************END = jquery from alex's template*****************************-->
</head>
<body id="">
	<div id='user_id' style='display: none;'><?php echo isset($_SESSION['user_id']) ? htmlspecialchars($_SESSION['user_id'], ENT_QUOTES, 'UTF-8') : ''; ?></div>
	<div id='page_trans' style='display: none;'><?php echo isset($_SESSION['page_trans']) ? htmlspecialchars($_SESSION['page_trans'], ENT_QUOTES, 'UTF-8') : ''; ?></div>
	<div id="container">
		<div id="header">
			<div class="relative">
				<div id="header-logo"><a href="#trpVersions-0">RMS Tool</a></div>
				<div id="header-name"><a class="black" href="#trpVersions-0"><strong>TRP Management System</strong></a> <span>TS Devices &amp; Applications - Wireless Device Realization</span><br /><br /></div>
				<div id="header-buttons">
					<div class="buttons" id="logout-button" style="display: none;">
						<span class="button"><a href="javascript:document.getElementById('logout-button').click();" ><img class="pointer" title="" alt="" src="<?php echo $logout_img; ?>" width="32" height="32" /></a></span>
						<br />
						<span class="text"><a href="">Logout</a></span>
					</div>
				</div>
				<div class="clear"></div>
			</div>
			<div class="clear"></div>
		</div>
		<a name="page-top" id="page-top" href="#trpVersions-0"></a>
		<div id="navigation" style="display: none;">
			<ul id="nav">
				<li><a>Development Tool</a>
					<ul>
						<li><a id='trp_versions'>TRP Overview</a></li>
				<?php 
					//check user type 
					//check admin = 1, device realization=3, device evolution=5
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
					<li><a id='trp_editor'>TRP Editor</a></li>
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
							//connect to DB
							$DB_SECURE = new Database($server,$DBusername, $DBpassword,$DBname, $DBPort);
							
							$sqlSELECT = "
								SELECT 
									u.display_name AS name,
									ut.display_name AS accountType
								FROM {$user_table} AS u
								LEFT JOIN {$user_type_table} AS ut ON u.user_type = ut.user_type_id
								WHERE u.user_id = ?";

							$sqlParams = [
								(int)$_SESSION['user_id']
							];
							$sqlParamsType = "i";

							$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
							$row = $result->findOne();
							
							echo "Hello ". htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8')." (". htmlspecialchars($row['accountType'], ENT_QUOTES, 'UTF-8') .")";
						}
					?>
			</div>
			<div class='clear'></div>
		</div>
		<div id="content">
		<!-- Toolbar section -->
		<div id="toolbar" style="display: none;">
			<h2>
				<a class="purple back" href="#trpVersions-0">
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
			<div style="float:left;padding:0 5px;height: 30px;vertical-align: middle;line-height: 30px;">TELUS Confidential || TRPMS Tool <?php echo config_load('site_application_version_trpms');?> - TELUS &copy; <?php echo date('Y');?></div>
	</div>
</div>
</body>
</html>