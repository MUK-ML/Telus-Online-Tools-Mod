<?php
/**
* @version $Id: template.requests.php 56 2013-11-01 14:59:05Z x119808 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
* Requests template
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
<div id="toolbar" style="height:45px;">
	<div class="button" style="">
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('requests',array('do'=>_Q_ACT_BATCH));?>" class="lsb disabled button-delete" id=""><?php echo string_get_word('Delete Selected');?></a>
			</span>
		</span>
	</div>	
	<!--<div id="search-section" style="float:right;">
		<form action="<?php echo http_get_link('requests',array('do'=>'main'));?>" method="post">
		<div style="" class="ds">
			<input style="" size="20" value="" title="Type your search term" class="search default" name="<?php echo _Q_VAR_SEARCHBOX;?>" id="<?php echo _Q_VAR_SEARCHBOX;?>" maxlength="2048" autocomplete="off">
			<span class="ds" style="float:right;margin-top:-2px;">
				<span class="lsbb">
					<input type="submit" onclick="this.checked=1" class="lsb" value="<?php echo string_get_word('Search');?>" name="btnG">						
				</span>
			</span>
		</div>
		</form>
	</div>-->
</div>
<!-- End Toolbar section -->
<div id="internal-wrapper">
	<h1><?php echo string_get_word('List of requests');?></h1>
	<?php  if($message){ ?>
		<div class="error"><?php echo $message;?></div>
	<?php }?>
	<div id="content-list-wrapper">
		<div id="content-list" class="">			
			<!-- STARTS TABLE -->
			<table border="0" width="" cellpadding="0" cellspacing="0">
				<thead>
					<th width="2%" class="center"><input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" /></th>
					<th width="2%" class="center"><?php echo string_get_word('system_white_space');?></th>
					<th width="4%" class="center"><?php echo string_get_word('Qty');?></th>
					<th width="10%"><?php echo string_get_word('Vendor');?></th>
					<th width="15%"><?php echo string_get_word('Model #');?></th>
					<th width="10%"><?php echo string_get_word('Release');?></th>
					<th width="10%"><?php echo string_get_word('Carrier');?></th>
					<th width="10%"><?php echo string_get_word('Codename');?></th>					
					<th width="14%"><?php echo string_get_word('Commercial Name');?></th>
					<th width="10%"><?php echo string_get_word('Expected Return');?></th>
					<th width="10%"><?php echo string_get_word('Status');?></th>
					<th width="5%"><?php echo string_get_word('Actions');?></th>
				</thead>
				<form name="form-results" id="form-results" action="<?php echo http_get_link('requests',array());?>" method="post">
				<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="<?php echo _Q_ACT_BATCH;?>" />
				<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />
				<input type='hidden' name='token' value='<?php echo $_SESSION['csrf_token'];?>' />
				<tbody id="content-grid" name="content-grid">
				<?php $_x=1;foreach( $data_requests as $_id => $_item ){?>
				<?php $_class = (++$x%2)?'even':'odd'?>
					<tr class="info-details">
						<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['request_id'];?>" class="sel-all" value="<?php echo $_item['request_id'];?>" /></td>
						<td class="center <?php echo $_class;?>">
							<span class="icons">
								<img class="tooltip" src="<?php echo html_get_template_image(( $_item['comments']?'comments.png':'comments-grey.png' ));?>" width="" height="" alt="<?php echo string_get_word('Comments');?>" title="<?php echo ( $_item['comments']?$_item['comments']:'' );?>" alt="<?php echo ( $_item['comments']?$_item['comments']:'' );?>" />
							</span>
						</td>							
						<td class="center <?php echo $_class;?>"><?php echo $_item['quantity'];?></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['vendor_name'];?></span></td>
						<td class="<?php echo $_class;?>"><?php echo $_item['modelname'];?></td>
						<td class="<?php echo $_class;?>"><?php echo $_item['release_name'];?></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['carrier_name'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo ( !empty( $_item['codename'] )?$_item['codename']:'N/A' );?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['commercial_name'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo ( ( $_item['date_expected_return']=='0000-00-00' )?'':$_item['date_expected_return'] );?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['request_status'];?></span></td>
						<td class="center <?php echo $_class;?>">
							<span class="icons">							
							<?php if( $_item['request_status'] == 'IN PROCESS' ){?>
							<a href="<?php echo http_get_link('requests',array('do'=>_Q_ACT_DEL,'id'=>$_item['request_id'],'token'=>$_SESSION['csrf_token']));?>" class="delete"><img src="<?php echo html_get_template_image('icon-trash.png');?>" width="16" height="16" alt="<?php echo string_get_word('Delete');?>" title="<?php echo string_get_word('Delete');?>"/></a>
							<?php }?>
							</span>
						</td>
					</tr>
				<?php $_x++;}?>					
				</tbody>
				</form>
				<tfoot>
				
				</tfoot>
			</table>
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
<div id="toolbar" style="height:45px;">
	<div class="button" style="margin-top:5px;">
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('requests',array('do'=>_Q_ACT_BATCH));?>" class="lsb disabled button-delete" id=""><?php echo string_get_word('Delete Selected');?></a>
			</span>
		</span>
	</div>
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