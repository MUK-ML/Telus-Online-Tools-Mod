<?php
/**
* @version $Id: template.requests.php 43 2011-12-05 21:37:17Z x124246 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
* Special Inventory template
*/
#
global $pagination,$preferences,$message;
global $data_requests;
#
template_load( 'header' );
template_load( 'navigation' );
$_next_page = ((int)http_get_var(_Q_VAR_PAGE)+(int)$preferences['results_per_page']);
$_more_results = ( ( $pagination['from'] >= $pagination['total_pages'] ) || (bool)$pagination['from'] )?false:true;
?>
<!-- STARTS CONTENT -->
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" class="top-multiple" style="">
	<div class="button top-multiple" style="padding-top: 5px;">
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('special_inventory',array('do'=>_Q_ACT_NEW));?>" class="lsb button-sign-out" id=""><?php echo string_get_word('Add New');?></a>
			</span>
		</span>
		<!--
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('special_inventory',array('do'=>_Q_ACT_BATCH));?>" class="lsb disabled button-delete" id=""><?php echo string_get_word('Delete Selected');?></a>
			</span>
		</span>
		-->
	</div>	
	<!--
	<div id="search-section" style="float:right;padding-top: 10px;">
		<form action="<?php echo http_get_link('special_inventory',array('do'=>'main'));?>" method="post">
		<div style="" class="ds">
			<input style="float: left;" size="20" value="" title="Type your search term" class="search default" name="<?php echo _Q_VAR_SEARCHBOX;?>" id="<?php echo _Q_VAR_SEARCHBOX;?>" maxlength="2048" autocomplete="off">
			<span class="ds" style="float:right;margin-top:-2px;">
				<span class="lsbb">
					<input type="submit" onclick="this.checked=1" class="lsb" value="<?php echo string_get_word('Search');?>" name="btnG">						
				</span>
			</span>
		</div>
		</form>
	</div>	
	-->
</div>
<!-- End Toolbar section -->
<div id="internal-wrapper">
	<?php  if($message){ ?>
		<div class="error"><?php echo $message;?></div>
	<?php }?>
	<div id="content-list-wrapper">
		<form name="form-results" id="form-results" action="<?php echo http_get_link('special_inventory',array());?>" method="post" autocomplete="on">
		<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="<?php echo _Q_ACT_BATCH;?>" />
		<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />	
		<div id="content-list" class="">			
			<!-- STARTS TABLE -->
			<table border="0" width="" cellpadding="0" cellspacing="0">
				<thead>
					<th width="2%" class="center">
						<!--
						<input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" />
						-->
					</th>
					<th width="2%"><?php echo string_get_word('system_white_space');?></th>
					<th width="10%"><?php echo string_get_word('Special Inventory Name');?></th>
					<th width="10%"><?php echo string_get_word('Manager(s)');?></th>
					<th width="15%"><?php echo string_get_word('# of Assets');?></th>
					<th width="5%" class="center"><?php echo string_get_word('Actions');?></th>
				</thead>
				<tbody id="content-grid" name="content-grid">
				<?php $_x=1;foreach( $data_requests as $_id => $_item ){?>
				<?php $_class = (++$x%2)?'even':'even'?>
					<tr class="info-details">
						<td class="center <?php echo $_class;?>">
							<!--
							<input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['special_inventory_id'];?>" class="sel-all" value="<?php echo $_item['special_inventory_id'];?>" /></td>
							-->
						<td class="<?php echo $_class;?>">
							<!--
							<span class="icons">
								<img class="tooltip" src="<?php echo html_get_template_image(( $_item['comments']?'comments.png':'comments-grey.png' ));?>" width="" height="" alt="<?php echo string_get_word('');?>" title="<?php echo ( $_item['comments']?$_item['comments']:'' );?>" alt="<?php echo ( $_item['comments']?$_item['comments']:'' );?>" />
							</span>
							-->
						</td>						
						<td class="<?php echo $_class;?>"><?php echo $_item['special_inventory_name'];?></td>						
						<td class="<?php echo $_class;?>"><?php echo $_item['manager'];?></td>
						<td class="<?php echo $_class;?>"><?php echo $_item['asset_count'];?></td>
						<td class="center <?php echo $_class;?>">
							<span class="icons">							
							<a href="<?php echo http_get_link('special_inventory',array('do'=>'edit','id'=>$_item['special_inventory_id']));?>" class="modify"><img src="<?php echo html_get_template_image('icon-edit.png');?>" alt="<?php echo string_get_word('Modify');?>" title="<?php echo string_get_word('Modify');?>"/></a>
							</span>
						</td>
					</tr>
				<?php $_x++;}?>					
				</tbody>				
				<tfoot>
				
				</tfoot>
			</table>
			</form>
			<!-- ENDS TABLE-->
			<?php if( $_more_results ){?>
			<div class="clear"></div>
			<div id="more<?php echo ((int)http_get_var(_Q_VAR_PAGE)+(int)$preferences['results_per_page']) ?>" class="morebox">
				<a href="#" class="more" id="<?php echo ((int)http_get_var(_Q_VAR_PAGE)+(int)$preferences['results_per_page']); ?>"><?php echo string_get_word('Load more');?></a>
				<span id="go-top"><a href="#page-top"><?php echo string_get_word('Go to top');?></a></span>
			</div>
			<?php }?>
		</div>
	</div>
</div>
<!-- Toolbar section -->

<div id="toolbar" class="bottom-multiple" style="">
	<!--
	<div class="button" style="">
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('requests',array('do'=>'sign-out'));?>" class="lsb button-sign-out" id=""><?php echo string_get_word('Sign Out');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('requests',array('do'=>_Q_ACT_BATCH));?>" class="lsb disabled button-delete" id=""><?php echo string_get_word('Delete Selected');?></a>
			</span>
		</span>
	</div>
	-->
</div>

<!-- End Toolbar section -->
</div>
<!-- ENDS CONTENT -->
<?php
template_load( 'footer' );
?>
<script type="text/javascript">
(function($) {
	$(document).ready(function() {
	});
})(jQuery);
</script>