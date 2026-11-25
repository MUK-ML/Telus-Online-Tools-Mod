<?php
/**
* @version $Id: template.navigation.php 40 2012-11-13 16:16:37Z t864604 $
* @package AppName
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $preferences, $Session; 
$_user = app_users_data( $Session->user['U_USER_ID'] );
?>
<div id="navigation">
	<ul class="topnav">
		<li><a href="<?php echo http_get_link('index',array('do'=>'main'))?>"><?php echo string_get_word('Home');?></a></li>		
		<!--<li><a href="<?php echo http_get_link('index',array('do'=>'main'))?>"><?php echo string_get_word('Project Charter');?></a></li>		
		<li><a href="<?php echo http_get_link('index',array('do'=>'main'))?>"><?php echo string_get_word('Device Issues Tracker');?></a></li>		
		<li><a href="<?php echo http_get_link('index',array('do'=>'main'))?>"><?php echo string_get_word('App Issues Tracker');?></a></li>		
		<li><a href="<?php echo http_get_link('index',array('do'=>'main'))?>"><?php echo string_get_word('SIM Issues Tracker');?></a></li>		
		<li><a href="<?php echo http_get_link('index',array('do'=>'main'))?>"><?php echo string_get_word('AS Built');?></a></li>		-->
		<li style="float:right;margin-right:-23px !important;padding:0 !important;"><a href="#"><?php echo sprintf( string_get_word('Welcome back %s'), $_user['firstname'] );?></a></li>		
	</ul>
</div>