<?php
/**
* @version $Id: template.navigation.php 10 2011-08-25 18:40:09Z x124246 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $preferences;
global $Session;
$_user = app_users_data( $Session->user['U_USER_ID'] );
?>
<div id="navigation">
  <ul class="topnav">
    <li><a
        href="<?php echo http_get_link('index',array('do'=>'main'))?>"><?php echo string_get_word('Sign Out Form');?></a>
    </li>
    <li><a
        href="<?php echo http_get_link('requests',array('do'=>'main'))?>"><?php echo string_get_word('My Requests');?></a>
    </li>
    <li><a
        href="<?php echo http_get_link('inventory',array('do'=>'main'))?>"><?php echo string_get_word('My Inventory');?></a>
    </li>
    <?php if( (int)$preferences['special_inventory']>0 ){?>
    <li><a
        href="<?php echo http_get_link('special',array('do'=>'main'))?>"><?php echo string_get_word('Special Inventory');?></a>
    </li>
    <?php }?>
    <?php if( (int)$_user['admin_access']===1 ){?>
    <li style="border-left:1px solid #fff;">
      <a style="padding:10px 16px;"
        href="<?php echo http_site_url(false,false);?>/admin/index.php?module=login&do=login&site_id=<?php echo $_SESSION['U_SINGLE_LOGIN_SITE_ID'];?>">
        <?php echo string_get_word('Admin Panel'); ?>
      </a>
    </li>
    <?php }?>
  </ul>
</div>