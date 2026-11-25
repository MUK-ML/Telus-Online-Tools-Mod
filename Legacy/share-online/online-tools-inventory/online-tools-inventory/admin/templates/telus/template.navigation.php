<?php
/**
* @version $Id: template.navigation.php 3 2011-08-19 20:30:21Z x124246 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
*/
?>
<div id="navigation">
  <ul class="topnav">
    <?php echo app_html_build_menu();?>
    <li style="border-left: 1px solid #fff;">
      <a style="padding:10px 16px;" href="/inventory/index.php?module=inventory&do=main">Front Page</a>
    <li>
  </ul>
</div>