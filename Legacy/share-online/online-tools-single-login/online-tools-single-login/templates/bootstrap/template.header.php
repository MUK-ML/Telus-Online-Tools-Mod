<?php
/**
* @version $Id: template.header.php 97 2014-03-03 19:14:50Z x119808 $
* @package 
* @subpackage	Templates
*/ 
 $_user = app_users_data( $Session->user['U_USER_ID'] );
 #
 $_title = empty($Session->title)?html_set_title():$Session->title;
?>
<!DOCTYPE html>
<html lang="en">
  <head>
	<meta http-equiv="X-UA-Compatible" content="IE=EDGE" />
    <meta charset="utf-8">
    <title><?php echo $_title;?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="">
    <!-- Le styles -->
		<!--<link rel="icon" type="image/ico" href="<?php echo http_site_url();?>/favicon.ico"> -->
    <link href="<?php echo template_get();?>/css/bs5/bootstrap.min.css?refreshcss=1" rel="stylesheet">
    <link href="<?php echo template_get();?>/css/bs5/bootstrap-icons.min.css?refreshcss=1" rel="stylesheet">
    <link href="<?php echo template_get();?>/css/custom.css?refreshcss=1" rel="stylesheet">
	<link href="<?php echo template_get();?>/css/styles.css?refreshcss=1" rel="stylesheet">
    <style type="text/css">
      body {
        padding-bottom: 40px;
		font-size: 13px;
      }
      .sidebar-nav {
        padding: 9px 0;
      }
    </style>
		
    <!-- Le fav and touch icons -->
    <!--<link rel="shortcut icon" href="<?php echo template_get();?>/images/icons/favicon.ico">
    <link rel="apple-touch-icon-precomposed" sizes="144x144" href="<?php echo template_get();?>/images/icons/apple-touch-icon-144-precomposed.png">
    <link rel="apple-touch-icon-precomposed" sizes="114x114" href="<?php echo template_get();?>/images/icons/apple-touch-icon-114-precomposed.png">
    <link rel="apple-touch-icon-precomposed" sizes="72x72" href="<?php echo template_get();?>/images/icons/apple-touch-icon-72-precomposed.png">
    <link rel="apple-touch-icon-precomposed" href="<?php echo template_get();?>/images/icons/apple-touch-icon-57-precomposed.png">-->		
  </head>
  <body>
	<nav class="navbar navbar-expand-lg navbar-light bg-light" role="navigation">
		<div class="container-fluid">
			<a class="navbar-brand" href="<?php echo http_site_url();?>"><strong><?php echo config_load('site_application_name');?></strong></a>

			<?php if( $Session->valid ){?>
			<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
				<span class="navbar-toggler-icon"></span>
			</button>
			
				<div class="collapse navbar-collapse" id="navbarContent">
					<!-- ADMIN PANEL-->
					<ul class="navbar-nav me-auto">
						<!--<li class="active"><a href="#">Home</a></li>-->
						<li class="nav-item <?php echo (http_get_var('module')=='index'? 'active HCqyu': '');?>"><a class="nav-link" href="<?php echo http_get_link('index',array('do'=>'main'));?>"><?php echo string_get_word('Home');?></a></li>
						<?php if( $preferences['admin_access']==1 OR $preferences['group_preferences']['admin_access']==1  ){ ?>
							<li class="nav-item dropdown <?php echo ((http_get_var('module')=='users' OR http_get_var('module')=='system' OR http_get_var('module')=='report')? 'active HCqyu': '');?>">
								<a href="#" class='nav-link dropdown-toggle' data-bs-toggle='dropdown' aria-expanded="false"><?php echo string_get_word('Admin Panel');?></a>
								<ul class="dropdown-menu" role="menu">
									<li><a class="dropdown-item" href="<?php echo http_get_link('system',array('do'=>'main'));?>"><i class="bi bi-list-ul"></i> <?php echo string_get_word('System Tables');?></a></li>
									<li><a class="dropdown-item" href="<?php echo http_get_link('users',array('do'=>'main'));?>"><i class="bi bi-person"></i> <?php echo string_get_word('Users');?></a></li>
									<li><a class="dropdown-item" href="<?php echo http_get_link('users',array('do'=>'user_sessions'));?>"><i class="bi bi-people"></i> <?php echo string_get_word('User Sessions');?></a></li>
								</ul>
							</li>
						<?php }?>
					</ul>
					<!--ADMIN PANEL END-->
					
					<!--RIGHT PERSONAL PROFILE-->
					<ul class="navbar-nav ms-auto" >
						<li class="nav-item dropdown">
							<button type='button' class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" style="margin: 8px 0 0 0;">
								<i class="bi bi-person"></i> <?php echo sprintf( string_get_word('%s %s'), $_user['firstname'], $_user['lastname'] );?>
							</button>
							<ul class="dropdown-menu dropdown-menu-end">
							<?php if (!isset($_SESSION['SSO_USER_EMAIL'])) { ?>
								<li><a class="dropdown-item" href="<?php echo http_get_link('account',array('do'=>'main'))?>"><i class="bi bi-gear"></i> Profile</a>
								</li>
								<li><hr class="dropdown-divider"></li>
							<?php } ?>								
							<?php $logoutToken = create_csrf_token(); ?>
								 <li>
									<form method="post" action="<?php echo http_site_url(false,true);?>" style="margin:0;padding:0;">
										<input type="hidden" name="module" value="login" />
										<input type="hidden" name="do" value="logout" />
										<input type="hidden" name="token" value="<?php echo htmlspecialchars($logoutToken, ENT_QUOTES, 'UTF-8');?>" />
										<button type="submit" class="dropdown-item">
											<i class="bi bi-box-arrow-right"></i> Sign Out
										</button>
									</form>
								 </li>
							</ul>
						</li>
					</ul>	
					<!--RIGHT PERSONAL PROFILE END-->
				</div><!-- /.nav-collapse -->
			
			<?php }?>
		</div>
    </nav>
		<?php template_load( 'navigation' );?>
		<div class="container-fluid">