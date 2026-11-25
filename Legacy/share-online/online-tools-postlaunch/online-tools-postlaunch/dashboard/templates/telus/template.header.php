<?php
 global $Session, $user;
 #
 $_title = empty($Session->title)?html_set_title( 'Dashboard' ):$Session->title;

	if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
		create_csrf_token();
	}

	$csrfToken = htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
	"http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en">
<head>
	<meta http-equiv="content-type" content="text/html; charset=utf-8" />
	<meta name="author" content="Alexander Guevara" />
	<title><?php echo $_title;?></title>
	<link rel="stylesheet" type="text/css" href="<?php echo template_get();?>/css/stylesheets.css" />
	<link rel="stylesheet" type="text/css" href="<?php echo template_get();?>/css/modal.css" />
	<!--[if lte IE 6]>
	<link href="<?php echo template_get();?>/css/default-ie.css" rel="stylesheet" type="text/css" media="screen,projection" />
	<![endif]-->
	<?php	template_css_get();?>
	<!-- BEGIN TEMPLATE CORE JS -->	
	<script type="text/javascript" src="<?php echo template_get();?>/javascript/core.js" charset="utf-8"></script>	
	<!-- END TEMPLATE CORE JS -->
	<?php	template_javascript_get();?>
</head>
<body id="">
	<div id="container">
		<div id="header">
			<div class="relative">
				<div id="header-logo"><a href="<?php echo http_site_url();?>"><?php echo config_load('site_application_name');?></a></div>
				<div id="header-name"><a class="black" href="<?php echo http_site_url();?>"><strong><?php echo config_load('site_application_name');?>  Dashboard</strong></a> <span><?php echo config_load('site_application_desc');?></span><br /><br /></div>
				<div id="header-buttons">
					<?php if( $Session->valid ){?>
  					<div class="buttons">
							<form action="<?php echo http_site_url(false,false);?>/index.php" method="post" style="display:inline; margin:0; padding:0;">
								<input type="hidden" name="module" value="login" />
								<input type="hidden" name="do" value="single_login_logout" />
								<input type="hidden" name="message" value="logout" />
								<input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>" />
								<span class="button"><button type="submit" style="background:none; border:none; cursor:pointer; padding:0;"><img class="pointer" title="" alt="" src="<?php echo template_get();?>/images/button-logout.png" width="48" height="48" /></button></span>
								<br>
								<span class="text"><button type="submit" style="background:none; border:none; color:inherit; cursor:pointer; font:inherit; padding:0; text-decoration:underline;"><?php echo string_get_word('Logout');?></button></span>
							</form>
  					</div>
					<?php }?>
					<?php if( $user['access'] & 4 ){?>
					<div class="buttons">
						<span class="button"><a href="<?php echo http_get_link('add');?>" target="_self"><img class="pointer" title="" alt="" src="<?php echo template_get();?>/images/button-add.png" width="48" height="48" /></a></span>
						<br />
						<span class="text"><a href="<?php echo http_get_link('add');?>" target="_self"><?php echo string_get_word('Add Issue');?></a></span>
					</div>
					<?php }?>
				</div>
				<div class="clear"></div>
				<?php if( $Session->valid ){?>
				<!-- BEGIN Menu -->				
				<div id="nav-menu" style="">
					<ul id="nav">
						<li><a class="menu-item-index" href="<?php echo http_get_link(false);?>"><?php echo string_get_word('system_nav_home');?></a></li>
					</ul>
				</div>
				<!-- END Menu -->
				<?php }?>
			</div>
			<div class="clear"></div>
		</div>