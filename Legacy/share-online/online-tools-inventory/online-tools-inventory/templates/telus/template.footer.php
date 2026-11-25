<?php
/**
* @version $Id: template.footer.php 72 2021-10-07 18:42:06Z x119808 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
*/
?>
	<div class="clear"></div>
	<br />
	<br />
	<div id="footer">			
			<div style="float:left;padding:0 5px;height: 30px;vertical-align: middle;line-height: 30px;">TELUS Confidential || <?php echo config_load('site_application_name');?> <?php echo config_load('site_application_version');?> - <?php echo ( config_load('site_copyright') );?> <?php echo date('Y');?></div>
	</div>
</div>
</body>