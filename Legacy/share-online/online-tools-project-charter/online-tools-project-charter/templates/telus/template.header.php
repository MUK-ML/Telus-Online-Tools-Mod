<?php
/**
* @version $Id: template.header.php 40 2012-11-13 16:16:37Z t864604 $
* @package Project Charter
* @subpackage	Templates
* @author	Alexander Guevara
*/
 global $Session; 
 $_user = app_users_data( $Session->user['U_USER_ID'] );
 #
 $_title = empty($Session->title)?html_set_title():$Session->title;
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
	"http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
	<meta name="author" content="Alexander Guevara" />
	<meta http-equiv="X-UA-Compatible" content="IE=8" />
	<title><?echo $_title;?></title>
	<link rel="icon" type="image/ico" href="<?echo http_site_url();?>/favicon.ico"> 
	<link rel="stylesheet" type="text/css" href="<?echo template_get();?>/css/stylesheets.css" />
	<!--[if lte IE 8]>
	<link href="<?echo template_get();?>/css/ie.css" rel="stylesheet" type="text/css" media="screen,projection" />
	<![endif]-->	
	<script type="text/javascript" src="<?echo EXTERNAL_JS_SERVER_URL;?>/jquery/jquery-1.7.2.min.js"></script>	
	<script type="text/javascript" src="<?echo EXTERNAL_JS_SERVER_URL;?>/jquery/jquery-ui-1.8.17.custom.min.js"></script>
	<link rel="stylesheet" href="<?echo EXTERNAL_JS_SERVER_URL;?>/jquery/css/telus/jquery-ui-1.8.17.custom.css" type="text/css" media="screen" charset="utf-8" />
	<?php	template_css_get();?>
	<!-- BEGIN TEMPLATE CORE JS -->	
	<script type="text/javascript" src="<?echo template_get();?>/javascript/core.js" charset="utf-8"></script>	
	<!-- END TEMPLATE CORE JS -->
	<?php	template_javascript_get();?>
	<!-- END MENU LIBRARIES -->
	<script>
		$(document).ready(function(){
		});		
	</script>	
</head>
<body id="">
	<div id="container">		
		<div id="header">
			<a id="header-logo" href="<?echo http_site_url();?>"><img alt="TELUS - <?php echo config_load('site_application_name');?>" src="<?echo html_get_template_image('main-logo.gif');?>" /></a>
		</div>	
		<div id="top_menu">
			<ul class="h_menu">
				<?if( $Session->valid ){?>				
				<li><a href="<?php echo http_get_link('account',array('do'=>'main'))?>">Profile</a></li>
				<?php if( $_user['admin_access'] ){?><li><a href="<?echo http_site_url(false,false);?>/admin">Admin</a></li><?php }?>
				<li><a href="<?php echo config_load('system_bugtracker_url');?>" target="_blank">Feedback</a></li>
				<li><a href="<?echo http_site_url(false,false);?>/help/2012-07-25-Online-Project-Charter.ppt" target="_blank">Help</a></li>
				<li><a href="<?php echo http_get_link('login',array( 'do'=>'logout' ));?>">Logout</a></li>				
				<?}?>
			</ul>
			<p id="full_name"><strong><?echo config_load('site_application_name');?></strong></p>
		</div>	
		<a name="page-top" id="page-top" href="#"></a>