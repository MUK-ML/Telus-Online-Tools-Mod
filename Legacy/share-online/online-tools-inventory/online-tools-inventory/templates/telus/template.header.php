<?php
/**
* @version $Id: template.header.php 25 2011-09-26 19:30:20Z x124246 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
*/
 global $Session;
 $_user = app_users_data( $Session->user['U_USER_ID'] );
 #
 $_title = empty($Session->title)?html_set_title():$Session->title;
?>
<!DOCTYPE html
  PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
  <meta name="author" content="Alexander Guevara" />
  <meta http-equiv="X-UA-Compatible" content="IE=8" />
  <title><?php echo $_title;?></title>
  <link rel="icon" type="image/ico" href="<?php echo http_site_url();?>/favicon.ico">
  <link rel="stylesheet" type="text/css" href="<?php echo template_get();?>/css/stylesheets.css" />
  <!--[if lte IE 6]>
	<link href="<?php echo template_get();?>/css/default-ie.css" rel="stylesheet" type="text/css" media="screen,projection" />
	<![endif]-->
  <script type="text/javascript" src="<?php echo EXTERNAL_JS_SERVER_URL;?>/jquery/jquery-4.0.0.min.js"></script>
  <script>
  jQuery.noConflict();
  </script>
  <script type="text/javascript" src="<?php echo EXTERNAL_JS_SERVER_URL;?>/mootools/mootools-1.2.5-core-yc.js"></script>
  <script type="text/javascript" src="<?php echo EXTERNAL_JS_SERVER_URL;?>/mootools/mootools-1.2.4.4-more.js"></script>
  <?php	template_css_get();?>
  <!-- BEGIN TEMPLATE CORE JS -->
  <script type="text/javascript" src="<?php echo template_get();?>/javascript/core.js" charset="utf-8"></script>
  <!-- END TEMPLATE CORE JS -->
  <?php	template_javascript_get();?>
  <!-- END MENU LIBRARIES -->
</head>

<body id="">
  <div id="container">
    <div id="header">
      <div class="relative">
        <div id="header-logo"><a
            href="<?php echo http_site_url();?>"><?php echo config_load('site_application_name');?></a></div>
        <div id="header-name"><a class="black"
            href="<?php echo http_site_url();?>"><strong><?php echo config_load('site_application_name');?></strong></a>
          <span><?php echo config_load('site_application_desc');?></span><br /><br />
        </div>
        <div id="header-buttons">
          <!--
					<div class="buttons" id="feedback-button">
						<span class="button"><a href="<?php echo config_load('system_bugtracker_url');?>" target="_blank"><img class="pointer" title="" alt="" src="<?php echo html_get_template_image('button-feedback.png');?>" width="32" height="32" /></a></span>
						<br />
						<span class="text"><a href="<?php echo config_load('system_bugtracker_url');?>" target="_blank"><?php echo string_get_word('Feedback');?></a></span>
					</div>
					-->
          <?php if( $Session->valid ){?>
          <a href="<?php echo http_get_link('login',array( 'do'=>'logout' ));?>" class="buttons" id="logout-button">
            <span class="button"><img
                  class="pointer" title="" alt="" src="<?php echo html_get_template_image('button-logout.png');?>"
                  width="32" height="32" /></span>
            <br />
            <span class="text"><?php echo string_get_word('Logout');?></span>
          </a>
          <!--
					<div class="buttons" id="account-button">
						<span class="button"><a href="<?php echo http_get_link('account',array( 'do'=>'main' ));?>"><img class="pointer" title="" alt="" src="<?php echo html_get_template_image('button-account.png');?>" width="32" height="32" /></a></span>
						<br />
						<span class="text"><a href="<?php echo http_get_link('account',array( 'do'=>'main' ));?>"><?php echo string_get_word('My Account');?></a></span>
					</div>
					-->
          <?php if( false ){#Has admin access??>
          <div class="buttons" id="acp-button">
            <span class="button"><a href="<?php echo http_site_url(false,false);?>/admin/"><img class="pointer" title=""
                  alt="" src="<?php echo html_get_template_image('button-acp.png');?>" width="32"
                  height="32" /></a></span>
            <br />
            <span class="text"><a
                href="<?php echo http_site_url(false,false);?>/admin/"><?php echo string_get_word('Admin Panel');?></a></span>
          </div>
          <?php }#END Has admin access??>
          <?php }?>
          <!--<div class="buttons">
						<span class="button"><a href="<?php echo system_add_link('','','','help/index.php');?>" target="_blank"><img class="pointer" title="" alt="" src="<?php echo template_get();?>/images/button-help.png" width="48" height="48"" /></a></span>
						<br />
						<span class="text"><a href="<?php echo system_add_link('','','','help/index.php');?>" target="_blank"><?php echo string_get_word('system_button_help');?></a></span>
					</div>-->
        </div>
        <div class="clear"></div>
        <?php if( $Session->valid ){?>
        <!-- BEGIN Menu -->

        <!-- END Menu -->
        <?php }?>
      </div>
      <div class="clear"></div>
    </div>
    <a name="page-top" id="page-top" href="#"></a>