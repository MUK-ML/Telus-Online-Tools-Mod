<?php
/**
* @version $Id: template.footer.php 40 2012-11-13 16:16:37Z t864604 $
* @package Project Charter
* @subpackage	Templates
* @author	Alexander Guevara
*/
?>
	<div class="clear"></div>
	<br />
	<br />
	<div id="footer">			
			<div style="float:left;padding:0 5px;">TELUS Confidential || <?echo config_load('site_application_name');?> <?echo config_load('site_application_version');?> - <?echo ( config_load('site_copyright') );?></div>
			<div style="float:right;padding:0 5px;"><small><?echo html_debug();?></small></div>
	</div>
</div>
</body>