<?php
/**
* @version $Id: template.users.php 53 2013-09-23 21:43:09Z x119808 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
* Users template
*/
#
global $preferences,$message,$data_users,$data_groups;
#
template_load( 'header' );
template_load( 'navigation' );
$_next_page = ((int)http_get_var(_Q_VAR_PAGE)+(int)$preferences['results_per_page']);
$_more_results = ( ( $pagination['from'] >= $pagination['total_pages'] ) || (bool)$pagination['from'] )?false:false;
#Some variables
$_f_cols 		= $parent->_f_columns;
$_f_default = (int)$parent->_f_default;	
$_f_order 	= $parent->_f_order;
$_extra_url = array();
?>
<!-- STARTS CONTENT -->
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="height:45px;">
	<div class="button" style="margin-top:-5px;">
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link(_MODULE_USERS,array('do'=>_Q_ACT_NEW));?>" class="lsb" id="new"><?php echo string_get_word('Add New');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link(_MODULE_USERS,array('do'=>'edit-batch'));?>" class="lsb disabled button-edit-batch" id="button-edit-batch"><?php echo string_get_word('Edit');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link(_MODULE_USERS,array('do'=>_Q_ACT_BATCH));?>" class="lsb disabled button-disable" id="button-disable">Enable/Disable Accounts</a>
			</span>
		</span>
	</div>
	<div id="search-section" style="float:right;margin-top: 3px;">
		<form action="<?php echo http_get_link(_MODULE_USERS,array('do'=>'main'));?>" method="post">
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
</div>
<!-- End Toolbar section -->
<div id="internal-wrapper">
	<?php  if($message){ ?>
		<div class="error"><?php echo $message;?></div>
		<div class="clear"></div>
	<?php }?>
	<div id="content-list-wrapper">
		<div id="nav-numbers" style="">
			<div class="right" id="pagination" style=""><?php echo (int)$pagination['total'];?> <?php echo string_get_word('Total Results');?> - Go To page: <?php echo html_merge_pagination( $pagination );?></div>
		</div>
		<form name="form-results" id="form-results" action="<?php echo http_get_link('users',array());?>" method="post">
		<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="<?php echo _Q_ACT_BATCH;?>" />
		<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />
		<input type='hidden' name='token' value='<?php echo $_SESSION['csrf_token'];?>' />
		<div id="content-list" class="">		
			<!-- STARTS TABLE -->
			<table border="0" width="" cellpadding="0" cellspacing="0">
				<thead>
					<th width="10%" class="center"><input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" /></th>
					<th width="15%" class="<?php echo app_order_icon( 1,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 1,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Name');?></a></th>
					<th width="15%" class="<?php echo app_order_icon( 2,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 2,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Email');?></a></th>
					<th width="15%" class="<?php echo app_order_icon( 3,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 3,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Group');?></a></th>
					<th width="15%" class="<?php echo app_order_icon( 4,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 4,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Status');?></a></th>
					<th width="20%" class="<?php echo app_order_icon( 5,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 5,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('# Devices');?></a></th>
					<th width="10%"  class="center"><?php echo string_get_word('Actions');?></th>
				</thead>
				<tbody id="content-grid" name="content-grid">
				<?php $_x=1;foreach( $data_users as $_id => $_item ){?>
				<?php $_class = (++$x%2)?'even':'odd'?>
					<tr class="info-details">
						<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['user_id'];?>" class="sel-all" value="<?php echo $_item['user_id'];?>" /></td>
						<td class="<?php echo $_class;?>"><?php echo $_item['fullname'];?></td>
						<td class="<?php echo $_class;?>"><?php echo $_item['email'];?></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['group_name'];?></span></td>						
						<td class="<?php echo $_class;?>"><span class=""><font class="<?php echo ($_item['enabled']?'green':'red');?>"><?php echo ($_item['enabled'])?string_get_word('Enabled'):string_get_word('Disabled');?></font></span></td>						
						<td class="<?php echo $_class;?>"span class=""><?php echo (int)$_item['total_devices'];?></span></td>
						<td class="center <?php echo $_class;?>">
							<span class="icons">
							<a href="<?php echo http_get_link('users',array('do'=>_Q_ACT_EDIT,'id'=>$_item['user_id']));?>"><img src="<?php echo html_get_template_image('icon-edit.png');?>" width="" height="" alt="" title=""/></a>
							<a href="<?php echo http_get_link('users',array('do'=>_Q_ACT_DEL,'id'=>$_item['user_id'],'token'=>$_SESSION['csrf_token']));?>" class="delete"><img src="<?php echo html_get_template_image('icon-trash.png');?>" width="" height="" alt="" title=""/></a>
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
<!-- ENDS CONTENT -->
<?php
template_load( 'footer' );
?>
<script type="text/javascript">
(function($) {
	$(document).ready(function() {	
		$("#search").focus();
		/* Showing details */
		$(".slide").click(function ( e ) {
			$(this).next().toggle();
		});
		$('.delete').click(function( e ) {		
			e.preventDefault();
			if( confirm( '<?php echo string_get_word('Are you sure you want to delete the selected user?');?>' ) )
				location.href = $(this).attr('href');
		});
		/* Load more records */
		$(document).on("click",'.more',function(){
			var _id = $(this).attr("id");
			var _next_id = $(this).attr("id") + '<?php (int)$preferences['results_per_page'];?>';
			if(_id){
			$("#anchor").remove();
			$("#more"+_id).addClass('morebox-loading');
			$("#more"+_id+" a.more").html('Loading');
			$.ajax({
				type: "POST",
				url: "<?php echo http_get_link(_MODULE_USERS,array('do'=>_Q_ACT_MAIN));?>",
				data: "<?php echo _Q_VAR_SEARCHBOX;?>=<?php echo urlencode( http_get_var(_Q_VAR_SEARCHBOX) );?>&<?php echo _Q_VAR_PAGE?>="+_id+"&<?php echo _Q_VAR_AJAX?>=true",
				cache: false,
				success: function(html){
					$("table tbody#content-grid").append(html);
					$("#more"+_id).remove();
					location.href="#anchor";
				}
			});
			}else{
				$(".morebox").html('No more results');// no results
			}
			return false;	
		});
		/*Edit batch*/
		$('.button-edit-batch').each(function() { 
			$(this).click(function( e ) {
				e.preventDefault();
				var _selection=false;
				$('.sel-all').each(function() { if ($(this).is(':checked')){_selection=true;} });
				if( !_selection ){
					AlertMessage( '<?php echo string_get_word( 'system_error_none_selected' );?>' );
					return false;
				}
				$('#<?php echo _Q_VAR_ACTION;?>').val('edit-batch');
				$('#form-results').submit();
				return false;
			});
		});
		/*Delete batch*/
		$('#button-disable').click(function( e ) {
			e.preventDefault();
			var _selection=false;
			$('.sel-all').each(function() { if ($(this).is(':checked')){_selection=true;} });
			if( !_selection ){
				AlertMessage( '<?php echo string_get_word( 'system_error_none_selected' );?>' );
				return false;
			}
			if( !confirm( '<?php echo string_get_word( 'Are you sure you want to disable the selected user accounts?' );?>' )  ) return false;
			$('#<?php echo _Q_VAR_TASK;?>').val('disable');
			$('#form-results').submit();
			return false;
		});
	});
})(jQuery);
</script>