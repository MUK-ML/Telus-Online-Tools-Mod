<!DOCTYPE html>
<?php
/**
* @package 
* @subpackage	Templates
*/ 
 $_user = app_users_data( $Session->user['U_USER_ID'] );
 #
 $_title = empty($Session->title)?html_set_title():$Session->title;
?>

<html lang="en">
  <head>
	<meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->
    <title><?php echo $_title;?></title>
    <meta name="description" content="">
    <!-- Le styles -->
		<!--<link rel="icon" type="image/ico" href="<?php echo http_site_url();?>/favicon.ico"> -->
    <link href="<?php echo template_get();?>/css/bootstrap.css" rel="stylesheet">
    <link href="<?php echo template_get();?>/css/custom.css?ver=<?php echo config_load('site_application_version');?>" rel="stylesheet">
	<link href="<?php echo template_get();?>/css/bootstrap-icons-1.2.2/font/bootstrap-icons.css" rel="stylesheet">
	<link href="<?php echo template_get();?>/css/flatpickr.min.css" rel="stylesheet">
	<style type="text/css" nonce="<?php echo htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8');?>">
      body {
        padding-bottom: 40px;
		font-size: 13px;
      }
      .sidebar-nav {
        padding: 9px 0;
      }
    </style>
		
  </head>
  <body>
	<nav class="navbar navbar-expand-md navbar-light">
		<div class="container-fluid" >
			<a class="navbar-brand" href="<?php echo http_site_url();?>"><?php echo config_load('site_application_name');?></a>					
			
			<?php if( $Session->valid ){?>
				<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
				  <span class="navbar-toggler-icon"></span>
				</button>
	
				<div class="collapse navbar-collapse" id="navbarSupportedContent">
					<!-- ADMIN PANEL-->
					<ul class="nav me-auto mb-lg-0">
						<li class="nav-item">
							<a class="nav-link pill-purple <?php echo (http_get_var('module')=='index'? 'active': '');?>" <?php echo (http_get_var('module')=='index'? 'aria-current="page"': '');?> href="<?php echo http_get_link('index',array('do'=>'main'));?>"><?php echo string_get_word('Home');?></a>
						</li>
						
						<?php if( $preferences['admin_access']==1 OR $preferences['group_preferences']['admin_access']==1  ){ ?>
						<li class="nav-item dropdown pill-purple <?php echo (in_array(http_get_var('module'),array('users','system','report'))? 'show': '');?>">
							<a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
								<?php echo string_get_word('Admin Panel');?>
							</a>
							<ul class="dropdown-menu" aria-labelledby="navbarDropdown">
								<li><a class="dropdown-item pill-purple <?php echo ((http_get_var('module')=='system' AND http_get_var('do')=='main')? 'active': '');?>" href="<?php echo http_get_link('system',array('do'=>'main'));?>"><?php echo string_get_word('System Tables');?></a></li>
								<li><a class="dropdown-item pill-purple <?php echo (http_get_var('module')=='users'? 'active': '');?>" href="<?php echo http_get_link('users',array('do'=>'main'));?>"><?php echo string_get_word('Users');?></a></li>
								<li><a class="dropdown-item pill-purple <?php echo ((http_get_var('module')=='system' AND http_get_var('do')=='bookings')? 'active': '');?>" href="<?php echo http_get_link('system',array('do'=>'bookings','filter-status'=>'0','filter-booked_by'=>'0','filter-date_range'=>'0'));?>"><?php echo string_get_word('Bookings');?></a></li>
								<!--
								<li><a class="dropdown-item pill-purple <?php echo (http_get_var('module')=='report'? 'active': '');?>" href="<?php echo http_get_link('report',array('do'=>'main'));?>"><?php echo string_get_word('Reports');?></a></li>
								-->
							</ul>
						</li>
						<?php }?>
					</ul>
					<!--ADMIN PANEL END-->
					
					<!--RIGHT PERSONAL PROFILE-->
					<div class="d-flex">
						<div class="nav-item dropdown pill-purple <?php echo (http_get_var('module')=='account'? 'show': '');?>">
							<a class="nav-link dropdown-toggle" href="#" id="navbarDropdown2" role="button" data-bs-toggle="dropdown" aria-expanded="false">
								<?php echo sprintf( string_get_word('%s %s'), $_user['firstname'], $_user['lastname'] );?>
							</a>
							<ul class="dropdown-menu dropdown-menu-end text-end" aria-labelledby="navbarDropdown2">
								<!--
								<li><a class="dropdown-item pill-purple <?php echo (http_get_var('module')=='account'? 'active': '');?>" href="<?php echo http_get_link('account',array('do'=>'main'))?>"><?php echo string_get_word('Profile');?></a>
								</li>
								<li><hr class="dropdown-divider"></li>
								-->
								 <li><a class="dropdown-item" href="<?php echo http_get_link('login',array( 'do'=>'logout' ));?>"><?php echo string_get_word('Sign Out');?></a></li>
							</ul>
						</div>
					</div>
					<!--RIGHT PERSONAL PROFILE END-->
				</div><!-- /.nav-collapse -->
			
			<?php }?>
		</div>
    </nav>
		<main>