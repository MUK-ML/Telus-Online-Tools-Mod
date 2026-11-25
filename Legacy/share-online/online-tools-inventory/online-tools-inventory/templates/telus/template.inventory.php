<?php
/**
* @version $Id: template.inventory.php 47 2013-01-31 21:10:43Z x119808 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
* Inventory template
*/
#
global $pagination,$preferences,$message;
global $data_inventory;
#
template_load( 'header' );
template_load( 'navigation' );
$_next_page = ((int)http_get_var(_Q_VAR_PAGE)+(int)$preferences['results_per_page']);
$_more_results = ( ( $pagination['from'] >= $pagination['total_pages'] ) || (bool)$pagination['from'] )?false:true;
?>
<!-- STARTS CONTENT -->
<div id="content" style="">
<div id="internal-wrapper">
	<h1><?php echo string_get_word('List of devices under your name');?></h1>
	<span class="red" style="position:absolute;top:145px;right:10px;">*Overdue Devices</span>
	<?php  if($message){ ?>
		<div class="error"><?php echo $message;?></div>
	<?php }?>
	<div id="content-list-wrapper">
		<div id="content-list" class="">			
			<!-- STARTS TABLE -->
			<table border="0" width="" cellpadding="0" cellspacing="0">
				<thead>
					<th width="2%" class="center"><?php echo string_get_word('system_white_space');?></th>
					<th width="10%"><?php echo string_get_word('Asset #');?></th>
					<th width="8%"><?php echo string_get_word('Vendor');?></th>
					<th width="8%"><?php echo string_get_word('Model #');?></th>	
					<th width="6%"><?php echo string_get_word('Release');?></th>					
					<th width="6%"><?php echo string_get_word('Carrier');?></th>
					<th width="8%"><?php echo string_get_word('Codename');?></th>
					<th width="8%"><?php echo string_get_word('Commercial Name');?></th>
					<th width="8%"><?php echo string_get_word('Status');?></th>
					<!--<th width="7%"><?php echo string_get_word('Employee');?></th>-->
					<th width="6%"><?php echo string_get_word('Signed Out');?></th>
					<th width="6%"><?php echo string_get_word('Due Date');?></th>
					<th width="10%"><?php echo string_get_word('Business Case');?></th>
					<th width="10%"><?php echo string_get_word('S/W Release');?></th>
				</thead>
				<tbody id="content-grid" name="content-grid">
				<?php $_x=1;foreach( $data_inventory as $_id => $_item ){?>
				<?php 
					$_class = (++$x%2)?'even':'odd';					
					if( !empty($_item['date_expected_return']) && date_mysql_timestamp( $_item['date_expected_return'] )<= time() ){						
						$_class .= ' red';
					}
				?>
					<tr class="info-details">
						<td class="<?php echo $_class;?>">
							<span class="icons">
								<img class="tooltip" src="<?php echo html_get_template_image(( $_item['comments']?'comments.png':'comments-grey.png' ));?>" width="" height="" alt="<?php echo string_get_word('Comments');?>" title="<?php echo ( $_item['comments']?$_item['comments']:'' );?>" alt="<?php echo ( $_item['comments']?$_item['comments']:'' );?>" />						
								<img class="tooltip" src="<?php echo html_get_template_image(( $_item['unlocked']?'unlock.png':'lock.png' ));?>" width="" height="" alt="<?php echo string_get_word('Locked / Unlocked');?>" title="<?php echo ( $_item['unlocked']?'Unlocked':'Locked' );?>" alt="<?php echo ( $_item['unlocked']?$_item['unlocked']:'' );?>" />						
							</span>
						</td>					
						<td class="<?php echo $_class;?>"><?php echo $_item['asset_number'];?></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['vendor_name'];?></span></td>
						<td class="<?php echo $_class;?>"><?php echo $_item['modelname'];?></td>						
						<td class="<?php echo $_class;?>"><?php echo $_item['release_name'];?></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['carrier_name'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo ( !empty( $_item['codename'] )?$_item['codename']:'N/A' );?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['commercial_name'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['status_name'];?></span></td>
						<!--<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['fullname'];?></span></td>-->
						<td class="<?php echo $_class;?>"><span class=""><?php echo ( ( $_item['date_last_given_out']=='0000-00-00' )?'':$_item['date_last_given_out'] );?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo ( ( $_item['date_expected_return']=='0000-00-00' )?'':$_item['date_expected_return'] );?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['latest_business_case'];?></span></td>
						<td class="<?php echo $_class;?>"><span class="" style="width: 120px;display: inline-block;word-wrap: break-word"><?php echo $_item['software_release'];?></span></td>
					</tr>
				<?php $_x++;}?>					
				</tbody>
				<tfoot>
				
				</tfoot>
			</table>
			<!-- ENDS TABLE-->			
		</div>
	</div>
</div>
</div>
<!-- ENDS CONTENT -->
<?php
template_load( 'footer' );
?>
<script type="text/javascript">
(function($) {
	$(document).ready(function() {
		/**/
		$("#search").focus();
		$('.delete').click(function( e ) {
			e.preventDefault();
			if( confirm( '<?php echo string_get_word('Are you sure you want to delete the selected request?');?>' ) )
				location.href = $(this).attr('href');
		});
		/*Delete batch*/
		$('.button-delete').each(function() { 
			$(this).click(function( e ) {
				e.preventDefault();
				var _selection=false;
				$('.sel-all').each(function() { if ($(this).is(':checked')){_selection=true;} });
				if( !_selection ){
					AlertMessage( '<?php echo string_get_word( 'system_error_none_selected' );?>' );
					return false;
				}
				if( !confirm( '<?php echo string_get_word( 'system_message_batch_delete' );?>' )  ) return false;
				$('#<?php echo _Q_VAR_TASK;?>').val('delete');
				$('#form-results').submit();
				return false;
			});
		});
	});
})(jQuery);
</script>