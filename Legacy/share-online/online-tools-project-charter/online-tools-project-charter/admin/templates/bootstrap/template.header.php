<?php
/**
* @version $Id: template.header.php 142 2014-07-09 18:52:04Z x119808 $
* @package 
* @subpackage	Templates
* @author	Alexander Guevara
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
  <link href="<?php echo template_get();?>/css/bootstrap.css" rel="stylesheet">
  <link href="<?php echo template_get();?>/css/jquery.fileupload-ui.css" rel="stylesheet">
  <link href="<?php echo template_get();?>/css/custom.css" rel="stylesheet">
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
        <a class="brand" style=""
          href="<?php echo http_site_url();?>"><strong><?php echo config_load('site_application_name');?></strong></a>
        <?php if( $Session->valid ){?>
        <div class="btn-group pull-right">
          <a class="btn dropdown-toggle" data-toggle="dropdown" href="#" id="tutorial-profile">
            <i class="icon-user"></i>
            <?php echo sprintf( string_get_word('%s %s'), $_user['firstname'], $_user['lastname'] );?>
            <span class="caret"></span>
          </a>
          <ul class="dropdown-menu">
            <li><a href="#" id="tutorial-start"><i class="icon-question-sign"></i> Start quick tutorial</a></li>
            <li class="divider"></li>
            <li><a
                href="<?php echo config_load('system_bugtracker_url');?>?token=<?php echo config_load('bugtracker_token');?>"
                target="_blank"><i class="icon-bullhorn"></i> <?php echo string_get_word('Send Feedback');?></a></li>
            <li><a href="<?php echo http_get_link('login',array( 'do'=>'logout' ));?>"><i class="icon-off"></i> Sign
                Out</a></li>
          </ul>
        </div>
        <?php }?>
        <?php if( $Session->valid ){?>
        <div class="nav-collapse navbar-responsive-collapse">
          <ul class="nav">
            <li class="<?php echo (http_get_var('module')=='index'? 'active': '');?>"><a
                href="<?php echo http_get_link('index',array('do'=>'main'));?>"><?php echo string_get_word('Home');?></a>
            </li>
            <li
              class="dropdown <?php echo ((http_get_var('module')=='users' || http_get_var('module')=='vendors' )? 'active': '');?>">
              <a href="#" class='dropdown-toggle' data-toggle='dropdown'><?php echo string_get_word('Core');?><b
                  class='caret'></b></a>
              <ul class="dropdown-menu">
                <li class=""><a href="<?php echo http_get_link('users',array('do'=>'main'));?>"><i
                      class="icon-user"></i> <?php echo string_get_word('Users');?></a></li>
                <li class=""><a href="<?php echo http_get_link('vendors',array('do'=>'main'));?>"><i
                      class="icon-briefcase"></i> <?php echo string_get_word('Vendors');?></a></li>
                <li class=""><a href="<?php echo http_get_link('users',array('do'=>'groups'));?>"><i
                      class="icon-th-list"></i> <?php echo string_get_word('User Groups');?></a></li>
              </ul>
            </li>
            <li class="dropdown <?php echo ((http_get_var('module')=='projects')? 'active': '');?>"><a href="#"
                class='dropdown-toggle' data-toggle='dropdown'><?php echo string_get_word('Project Charter');?><b
                  class='caret'></b></a>
              <ul class="dropdown-menu">
                <li class=""><a href="<?php echo http_get_link('projects',array('do'=>'main'));?>"><i
                      class="icon-th-list"></i> <?php echo string_get_word('Projects');?></a></li>
              </ul>
            </li>
            </li>
            <li>
              <a href="/pc/index.php">Main Dashboard</a>
            </li>
          </ul>
          <ul class="nav pull-right">
            <li class="divider-vertical"></li>
          </ul>
        </div>
        <?php }?>
      </div>
    </div>
  </div>
  <?php template_load( 'navigation' );?>
  <div class="container-fluid">