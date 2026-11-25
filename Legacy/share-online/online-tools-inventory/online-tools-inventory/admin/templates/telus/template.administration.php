<?php
	$_x = 0;
	template_load( 'header' );
	template_load( 'navigation' );
?>
<!-- STARTS CONTENT -->
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="height:45px;">
	<div class="button" style="">
		<h2><?php echo string_get_word('Select from the following options')?></h2>
	</div>
</div>
<!-- End Toolbar section -->
<div id="internal-wrapper">
	<?php  if($message){ ?>
		<div class="error"><?php echo $message;?></div>
		<div class="clear"></div>
	<?php }?>
	<div id="content-list-wrapper">
		<div id="" style="margin:10px 35px;">
			<a href="<?php echo http_get_link('users',array( 'do'=>'main' ));?>" class="buttons" id="users-button">
				<span class="button"><img class="pointer" title="" alt="" src="<?php echo html_get_template_image('admin-users.png');?>" width="48" height="48" /></span>
				<br />
				<span class="text"><?php echo string_get_word('System Users');?></span>
			</a>
			<a href="<?php echo http_get_link('special_inventory',array( 'do'=>'main' ));?>" class="buttons" id="special-inventory-button">
				<span class="button"><img class="pointer" title="" alt="" src="<?php echo html_get_template_image('special-inventory.png');?>" width="48" height="48" /></span>
				<br />
				<span class="text"><?php echo string_get_word('Special Inventory');?></span>
			</a>
			<a href="<?php echo http_get_link('administration',array( 'do'=>'version' ));?>" class="buttons" id="version-button">
				<span class="button"><img class="pointer" title="" alt="" src="<?php echo html_get_template_image('button-acp.png');?>" width="48" height="48" /></span>
				<br />
				<span class="text">Update Application Version</span>
			</a>
		</div>
	</div>
</div>
</div>
<!-- ENDS CONTENT -->
<?php
template_load( 'footer' );
?>