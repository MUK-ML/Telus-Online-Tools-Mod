<?php
/**
*	$Id: index.php 54 2021-10-07 19:06:32Z x119808 $
*/
define( '_RUN', 1 );
require_once __DIR__ . '/includes/session.bootstrap.php';
app_bootstrap_session('PostLaunch');
session_start();
require_once 'includes/functions.php';

#generate new CSRF token
create_csrf_token();

$vars = http_parse_incoming();	
$user = getSession();
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title><?php echo config_load('site_application_name');?></title>
<meta http-equiv="X-UA-Compatible" content="IE=EmulateIE8" />
<link rel="shortcut icon" href="favicon.ico" type="image/x-icon" /> 
<link rel="stylesheet" href="css/content.css" type="text/css" />
<link rel="stylesheet" href="css/ui.css" type="text/css" />
<link rel="stylesheet" href="css/tables.css" type="text/css" />	
<link rel="stylesheet" href="dashboard/templates/telus/css/modal.css" type="text/css" />	
<!--[if IE]>
	<script type="text/javascript" src="scripts/excanvas-compressed.js"></script>		
	<link rel="stylesheet" href="css/content-ie.css" type="text/css" />
<![endif]-->	
<!--
	mocha.js.php is for development. It is not recommended for production.
	For production it is recommended that you used a compressed version of either
	the output from mocha.js.php or mocha.js. You could also list the
	necessary source files individually here in the header though that will
	create a lot more http requests than a single concatenated file.		
<script type="text/javascript" src="scripts/mocha.js"></script>
-->
<script type="text/javascript" src="scripts/native-validation.js"></script>
<script type="text/javascript" src="scripts/native-panels.js"></script>
</head>
<body>
<div id="desktop">
<div id="desktopHeader">
<div id="desktopTitlebarWrapper">
	<div id="">
		<img src="images/telus_logo.gif" alt="" style="float:left;padding:0 8px 0 0;" />
		<h1 class="applicationTitle"><?php echo config_load('site_application_name');?></h1>
		<h2 class="tagline">TS Devices & Applications - Wireless Device Realization<span class="taglineEm"></span></h2>
		<div id="topNav">
			<ul class="menu-right">
				<li><?php echo LANG_GENERAL_WELCOME;?> <?php echo $user['firstname'];?>.</li>
				<li>
					<form action="login.php" method="post" style="display:inline; margin:0; padding:0;">
						<input type="hidden" name="action" value="logout" />
						<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>" />
						<button type="submit" style="background:none; border:none; color:#006699; cursor:pointer; font:inherit; padding:0; text-decoration:none;"><?php echo LANG_GENERAL_SIGN_OUT;?></button>
					</form>
				</li>
			</ul>
		</div>
	</div>
</div>

<div id="desktopNavbar">
	<?php foreach( $menuMain as $parent=>$menuInfo ){ ?>
		<li><a class="returnFalse" href="<?php echo $menuInfo['href'];?>"><?php echo constant($menuInfo['text']);?></a>	
			<?php if( count($menuChildren[$parent]) ){ ?>
			<ul>
				<?php foreach( $menuChildren[$parent] as $children=>$menuChildrenInfo ){ ?>
				<li class="<?php echo $menuChildrenInfo['css'];?>"><a id="<?php echo $menuChildrenInfo['function'];?>" href="<?php echo $menuChildrenInfo['href'];?>"><?php echo constant($menuChildrenInfo['text']);?></a></li>
				<?php }?>
			</ul>
			<?php }?>
		</li>	
	<?php }?>
	
	<?php
	// output the menu
	echo buildMenu(0, getMenu( $_SESSION['group_id'],$_SESSION['user_id'] )); 
	?>
<div class="toolbox divider2">
	<div id="spinnerWrapper"><div id="spinner"></div></div>		
</div>


</div><!-- desktopNavbar end -->
</div><!-- desktopHeader end -->

<div id="pageWrapper">
	<div id="sideColumn1" class="column"></div>
	<div id="mainColumn" class="column"></div>
</div>
<div id="desktopFooterWrapper">
	<div id="desktopFooter">
		<?php echo 'TELUS &copy; '.date('Y').' | Version '.htmlspecialchars((string)config_load('site_application_version'), ENT_QUOTES, 'UTF-8');?>
	</div>
</div>
</div><!-- desktop end -->
</body>
</html>