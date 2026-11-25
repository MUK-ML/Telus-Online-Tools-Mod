<!DOCTYPE html>
<?php
/**
* @package 
* @subpackage	Templates
*/ 
 $_user = app_users_data( $Session->user['U_USER_ID'] );
 #
 $_title = 'As-Built Database';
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
    <link href="<?php echo template_get('asbuilt');?>/css/bootstrap.css" rel="stylesheet">
    <link href="<?php echo template_get('asbuilt');?>/css/custom.css?ver=<?php echo config_load('site_application_version');?>" rel="stylesheet">
	<link href="<?php echo template_get('asbuilt');?>/css/bootstrap-icons-1.2.2/font/bootstrap-icons.css" rel="stylesheet">
    <style type="text/css">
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
	<nav class="navbar navbar-expand-md navbar-light" style=''>
		<div class="container-fluid" >
			<a class="navbar-brand" href="<?php echo http_get_link('asbuilt',array( 'do'=>'main'));?>">As-Built Database</a>					
			
			<?php if( $Session->valid ){?>
				<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
				  <span class="navbar-toggler-icon"></span>
				</button>
	
				<div class="collapse navbar-collapse" id="navbarSupportedContent">
					<!-- NAV-->
					<ul class="nav me-auto mb-lg-0">
						<li class="nav-item">
							<a class="nav-link pill-purple <?php echo (http_get_var('do')=='main'? 'active': '');?>" href="<?php echo http_get_link('asbuilt',array( 'do'=>'main'));?>"><?php echo string_get_word('Home');?></a>
						</li>
						<li class="nav-item">
							<a class="nav-link pill-purple <?php echo (http_get_var('do')=='advanced_search_form'? 'active': '');?>" href="<?php echo http_get_link('asbuilt',array( 'do'=>'advanced_search_form'));?>"><?php echo string_get_word('Advanced Search');?></a>
						</li>
						<li class="nav-item">
							<a class="nav-link pill-purple <?php echo (in_array(http_get_var('do'),array('projects','details','advanced_search'))? 'active': '');?>" href="<?php echo http_get_link('asbuilt',array( 'do'=>'projects'));?>"><?php echo string_get_word('Projects');?></a>
						</li>
						<?php if ((bool)$preferences['group_preferences']['asbuilt']['reports']) { ?>
						<li class="nav-item">
							<a class="nav-link pill-purple <?php echo (http_get_var('do')=='reports'? 'active': '');?>" href="<?php echo http_get_link('asbuilt',array( 'do'=>'reports'));?>"><?php echo string_get_word('Reports');?></a>
						</li>
						<?php } ?>
					</ul>
					<!--NAV END-->
					
					<!--RIGHT PERSONAL PROFILE-->
					<div class="d-flex">
						<div class="nav-item dropdown pill-purple <?php echo (http_get_var('module')=='account'? 'show': '');?>">
							<a class="nav-link dropdown-toggle" href="#" id="navbarDropdown2" role="button" data-bs-toggle="dropdown" aria-expanded="false">
								<?php echo sprintf( string_get_word('%s %s'), $_user['firstname'], $_user['lastname'] );?>
							</a>
							<ul class="dropdown-menu dropdown-menu-end text-end" aria-labelledby="navbarDropdown2">
								<?php if ($preferences['group_preferences']['tabs']['Summary'][1]=='RO' OR $preferences['group_preferences']['tabs']['Summary'][1]=='RW') { ?>
								<li><a class="dropdown-item pill-purple" href="<?php echo http_get_link('index',array('do'=>'main'))?>"><?php echo string_get_word('Online Project Charter');?></a>
								</li>
								
								<li><hr class="dropdown-divider"></li>
								<?php } ?>
								 <?php if ($_SESSION['U_LOGIN_METHOD']=='single_login') { ?>
									<li><a class="dropdown-item" href="<?php echo http_get_link('login',array( 'do'=>'single_login_logout','message'=>'logout' ));?>"><i class="icon-off"></i> Sign Out</a></li>
								 <?php } else { ?>
									<li><a class="dropdown-item" href="<?php echo http_get_link('login',array( 'do'=>'logout' ));?>"><i class="icon-off"></i> Sign Out</a></li>
								 <?php } ?>
							
							</ul>
						</div>
					</div>
					<!--RIGHT PERSONAL PROFILE END-->
				</div><!-- /.nav-collapse -->
			
			<?php }?>
		</div>
    </nav>
		<?php template_load( 'navigation','bootstrap5.0' );?>
		<main>