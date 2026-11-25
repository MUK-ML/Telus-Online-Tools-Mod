<?php
/**
* @version $Id: template.header.php 464 2022-06-23 17:47:52Z x119808 $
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
  <meta http-equiv="X-UA-Compatible" content="IE=9" />
  <meta charset="utf-8">
  <title><?php echo $_title;?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="">
  <meta name="author" content="Alexander Guevara" />
  <!-- Le styles -->
  <!--<link rel="icon" type="image/ico" href="<?php echo http_site_url();?>/favicon.ico"> -->
  <link href="<?php echo template_get();?>/css/bootstrap.css?SVN=<?php echo config_load('site_application_version');?>"
    rel="stylesheet">
  <link href="<?php echo template_get();?>/css/jquery.fileupload-ui.css" rel="stylesheet">
  <link href="<?php echo template_get();?>/css/custom.css?SVN=<?php echo config_load('site_application_version');?>"
    rel="stylesheet">
  <style type="text/css">
  body {
    padding-top: 60px;
    padding-bottom: 40px;
  }

  .sidebar-nav {
    padding: 9px 0;
  }
  </style>
  <link href="<?php echo template_get();?>/css/bootstrap-responsive.css" rel="stylesheet">
  <?php	template_css_get();?>
</head>

<body>
  <div class="navbar navbar-fixed-top">
    <div class="navbar-inner">
      <div class="container-fluid">
        <a class="btn btn-navbar" data-toggle="collapse" data-target=".nav-collapse">
          <span class="icon-bar"></span>
          <span class="icon-bar"></span>
          <span class="icon-bar"></span>
        </a>
        <a class="brand" style="" href="<?php echo http_site_url();?>">
          <!--<img style="margin:0 10px 0 0;" alt="TELUS - <?php echo config_load('site_application_name');?>" src="<?php echo html_get_template_image('logo-header.gif');?>" />--><strong><?php echo config_load('site_application_name');?></strong>
        </a>
        <?php if( $Session->valid ){?>
        <div class="btn-group pull-right">
          <a class="btn dropdown-toggle" data-toggle="dropdown" href="#" id="tutorial-profile">
            <i class="icon-user"></i>
            <?php echo sprintf( string_get_word('%s %s'), $_user['firstname'], $_user['lastname'] );?>
            <span class="caret"></span>
          </a>
          <ul class="dropdown-menu">
            <?php if ($_SESSION['U_LOGIN_METHOD']=='single_login') { ?>
            <li><a
                href="<?php echo http_get_link('login',array( 'do'=>'single_login_logout','message'=>'logout' ));?>"><i
                  class="icon-off"></i> Sign Out</a></li>
            <?php } else { ?>
            <li><a href="<?php echo http_get_link('login',array( 'do'=>'logout' ));?>"><i class="icon-off"></i> Sign
                Out</a></li>
            <?php } ?>
          </ul>
        </div>
        <?php }?>
        <?php if( $Session->valid ){
			//check selected page parameters
			$_page_module = http_get_var('module');
			$_page_do = http_get_var('do');  
		  ?>
        <div class="nav-collapse">
          <ul class="nav">
            <!--<li class="active"><a href="#">Home</a></li>-->
            <?php if( $preferences['access']['pc'] ){ 
								//check if selected page falls into this dropdown menu
								$_active = '';
								if (in_array($_page_module,array('index','charters','project')) OR ($_page_module=='schedule' AND in_array($_page_do,array('overview','edit')))) {
									$_active = 'active';
								}
							?>
            <li class="dropdown <?php echo $_active;?>"><a href="#" class='dropdown-toggle'
                data-toggle='dropdown'><?php echo string_get_word('Project Charter');?><b class='caret'></b></a>
              <ul class="dropdown-menu">
                <li class=""><a href="<?php echo http_get_link('index',array('do'=>'main'));?>"><i
                      class="icon-th-list"></i> <?php echo string_get_word('Project List');?></a></li>
                <?php if( (bool)$preferences['group_preferences']['projects']['schedule_overview'] === true) { ?>
                <li class=""><a href="<?php echo http_get_link('schedule',array('do'=>'overview'));?>"><i
                      class="icon-calendar"></i> <?php echo string_get_word('Schedule Overview');?></a></li>
                <?php }?>
                <?php if( $preferences['access']['bulk_backfill'] === true) { ?>
                <li class=""><a href="<?php echo http_get_link('charters',array('do'=>'bulk_backfill'));?>"><i
                      class="icon-wrench"></i> <?php echo string_get_word('Backfill Tool');?></a></li>
                <?php }?>
              </ul>
            </li>
            <?php
								if( (bool)$preferences['group_preferences']['projects']['search']) {
							?>
            <li class="dropdown <?php echo (in_array(http_get_var('module'),array('search'))? 'active': '');?>"><a
                href="#" class='dropdown-toggle' data-toggle='dropdown'><?php echo string_get_word('Search');?><b
                  class='caret'></b></a>
              <ul class="dropdown-menu">
                <li class=""><a href="<?php echo http_get_link('search',array('do'=>'project_data'));?>"><i
                      class="icon-search"></i> <?php echo string_get_word('Project Data');?></a></li>
                <li class=""><a href="<?php echo http_get_link('search',array('do'=>'ta_tip'));?>"><i
                      class="icon-file"></i> <?php echo string_get_word('TA Letter & TIP Document');?></a></li>
                <li class=""><a href="<?php echo http_get_link('search',array('do'=>'logs'));?>"><i
                      class="icon-list-alt"></i> <?php echo string_get_word('Logs');?></a></li>
              </ul>
            </li>
            <?php } //search dropdown ends ?>
            <?php
								//check if selected page falls into this dropdown menu
								$_active = '';
								if ($_page_module=='schedule' AND $_page_do=='main') {
									$_active = 'active';
								}
							?>
            <?php
								if( (bool)$preferences['group_preferences']['projects']['parser']) {
							?>
            <li class="dropdown <?php echo (in_array(http_get_var('module'),array('parser'))? 'active': '');?>"><a
                href="#" class='dropdown-toggle' data-toggle='dropdown'><?php echo string_get_word('Log Analyzer');?><b
                  class='caret'></b></a>
              <ul class="dropdown-menu">
                <li class=""><a href="<?php echo http_get_link('parser',array('do'=>'anritsu_ca'));?>"><i
                      class="icon-list-alt"></i> <?php echo string_get_word('Anritsu - CA');?></a></li>
                <li class=""><a href="<?php echo http_get_link('parser',array('do'=>'anritsu_lte_bands'));?>"><i
                      class="icon-list-alt"></i> <?php echo string_get_word('Anritsu - LTE Bands');?></a></li>
                <li class=""><a href="<?php echo http_get_link('parser',array('do'=>'anritsu_nr_bands'));?>"><i
                      class="icon-list-alt"></i> <?php echo string_get_word('Anritsu - NR Bands');?></a></li>
                <li class=""><a href="<?php echo http_get_link('parser',array('do'=>'anritsu_endc_combos'));?>"><i
                      class="icon-list-alt"></i> <?php echo string_get_word('Anritsu - EN-DC Combos with MIMO');?></a>
                </li>
                <li class=""><a href="<?php echo http_get_link('parser',array('do'=>'anritsu_sa_combos'));?>"><i
                      class="icon-list-alt"></i> <?php echo string_get_word('Anritsu - SA Combos with MIMO');?></a></li>
              </ul>
            </li>
            <?php } //search dropdown ends ?>
            <?php
				//check if selected page falls into this dropdown menu
				$_active = '';
				if ($_page_module=='schedule' AND $_page_do=='main') {
					$_active = 'active';
				}
			?>
            <?php
				//check if user shall see the Management dropdown menu
				if( $preferences['access']['wo'] ) {
			?>
					<li
					  class="dropdown <?php echo $_active;?>">
					  <a href="#" class='dropdown-toggle' data-toggle='dropdown'><?php echo string_get_word('Management');?><b class='caret'></b></a>
					  <ul class="dropdown-menu">
						<?php if( $preferences['access']['wo'] ){ ?>
							<li class=""><a href="<?php echo http_get_link('schedule',array('do'=>'main'));?>"><i class="icon-tags"></i> <?php echo string_get_word('Work Order Management');?></a></li>
						<?php }?>								
					  </ul>
					</li>
            <?php } //END Management dropdown menu
							?>
            <?php }?>
            <?php if ((bool)$preferences['group_preferences']['asbuilt']['view']) { ?>
            <li class=""><a
                href="<?php echo http_get_link('asbuilt',array( 'do'=>'main'));?>"><?php echo string_get_word('As-Built Database');?></a>
            </li>
            <?php } ?>
            <?php if ($_user['admin_access'] == 1) { ?>
            <li class="">
              <a href="<?php echo http_site_url(false,false);?>/admin/index.php?module=login&do=login&site_id=<?php echo $_SESSION['U_SINGLE_LOGIN_SITE_ID'];?>">Admin Panel</a>
            </li>
            <?php } ?>
          </ul>
          <ul class="nav pull-right">
            <li class="divider-vertical"></li>
          </ul>
        </div><!-- /.nav-collapse -->
        <?php }?>
      </div>
    </div>
  </div>
  <?php template_load( 'navigation' );?>
  <div class="container-fluid">