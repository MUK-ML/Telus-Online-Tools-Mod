<?php
/**
* @version $Id: template.models.php 52 2013-09-17 19:46:11Z x119808 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
* Users template
*/
#
global $preferences,$message,$data_search,$data_models,$data_vendors,$data_tech,$data_types,$data_releases,$data_carriers;
#
template_load( 'header' );
template_load( 'navigation' );
$_extra_url = array(
	_Q_VAR_PAGE 			=> http_get_var(_Q_VAR_PAGE),
	_Q_VAR_ORDER 			=> http_get_var(_Q_VAR_ORDER),
	_Q_VAR_SEARCHBOX 	=> http_get_var(_Q_VAR_SEARCHBOX),
	'task_search'				=> (string)http_get_var('task_search'),
	's_vendor_id' 			=> $data_search['s_vendor_id'],
	's_tech_id' 				=> $data_search['s_tech_id'],
	's_type_id' 				=> $data_search['s_type_id'],
	's_carrier_id' 			=> $data_search['s_carrier_id'],
	's_release_id' 			=> $data_search['s_release_id']
);
#Some variables
$_f_cols 		= $parent->_f_columns;
$_f_default = (int)$parent->_f_default;	
$_f_order 	= $parent->_f_order;
?>
<!-- STARTS CONTENT -->
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="height:45px;">
	<div class="button" style="margin-top:-5px;">
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('models',array('do'=>_Q_ACT_NEW));?>" class="lsb" id="new"><?php echo string_get_word('Add New');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('models',array('do'=>'edit-batch'));?>" class="lsb disabled button-edit-batch" id=""><?php echo string_get_word('Edit');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('models',array('do'=>_Q_ACT_BATCH));?>" class="lsb disabled button-delete" id=""><?php echo string_get_word('Delete');?></a>
			</span>
		</span>
	</div>
	<div id="search-section" style="float:right;margin-top: 3px;">
		<form action="<?php echo http_get_link('models',array('do'=>'main'));?>" method="post">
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
<!-- ADVANCED SEARCH -->
<div id="advanced-search-section" style="">
	<div id="form-wrapper">
	<form name="form-advanced-search" id="form-advanced-search" action="<?php echo http_get_link('models',array('do'=>'main'));?>" method="post">
	<input type="hidden" name="task_search" id="task_search" value="advanced" />
	<div style="margin-top:10px;margin-bottom:-40px;" class="">
		<div id="tab" style="cursor:pointer;">
			<span class="arrow-down" id="toggle"><?php echo string_get_word('Advanced Search');?></span>
			<div class="" id="pagination" style=""><?php echo (int)$pagination['total'];?> <?php echo string_get_word('Total Results');?> - Go To page: <?php echo html_merge_pagination( $pagination );?></div>
		</div>
		<fieldset id="advanced-form" class="hides" style="">
		<p>
		<select id="s_vendor_id" name="s_vendor_id" class="dropdown small left chain reset" alt="<?php echo string_get_word('Select vendor from the list');?>" >
			<option value="0"><?php echo string_get_word('Vendor');?></option>
			<?php foreach( $data_vendors as $_id=>$_data ){?>
				<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['s_vendor_id'])?'selected':'' );?>><?php echo $_data['vendor_name'];?></option>
			<?php }?>
		</select>	
		<select id="s_tech_id" name="s_tech_id" class="dropdown small left chain reset" alt="<?php echo string_get_word('Select from the list');?>" >
			<option value="0"><?php echo string_get_word('Technology');?></option>
			<?php foreach( $data_tech as $_id=>$_data ){?>
				<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['s_tech_id'])?'selected':'' );?>><?php echo $_data['tech_name'];?></option>
			<?php }?>
		</select>	
		<select id="s_type_id" name="s_type_id" class="dropdown small left chain reset" alt="<?php echo string_get_word('Select from the list');?>" >
			<option value="0"><?php echo string_get_word('Unit Type');?></option>
			<?php foreach( $data_types as $_id=>$_data ){?>
				<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['s_type_id'])?'selected':'' );?>><?php echo $_data['type_name'];?></option>
			<?php }?>
		</select>	
		<select id="s_carrier_id" name="s_carrier_id" class="dropdown small left chain reset" alt="<?php echo string_get_word('Select from the list');?>" >
			<option value="0"><?php echo string_get_word('Carrier');?></option>
			<?php foreach( $data_carriers as $_id=>$_data ){?>
				<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['s_carrier_id'])?'selected':'' );?>><?php echo $_data['carrier_name'];?></option>
			<?php }?>
		</select>
		<select id="s_release_id" name="s_release_id" class="dropdown small chain reset" alt="<?php echo string_get_word('Select from the list');?>" >
			<option value="0"><?php echo string_get_word('Release');?></option>
			<?php foreach( $data_releases as $_id=>$_data ){?>
				<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['s_release_id'])?'selected':'' );?>><?php echo $_data['release_name'];?></option>
			<?php }?>
		</select>
		</p>
		<p>
			<div style="margin:-18px 0 0 12px;" class="ds">
				<span class="ds" style="">
					<span class="lsbb">
						<input type="submit" class="lsb" value="<?php echo string_get_word('Advanced Search');?>" name="btnGAdv">
					</span>
				</span>
				<span class="ds" style="">
					<span class="lsbb">
						<input type="reset" class="lsb" value="<?php echo string_get_word('Reset');?>" name="button-reset" id="button-reset">
					</span>
				</span>
			</div>		
		</p>
		</fieldset>
	</div>
	</form>
	</div>
</div>
<!-- END ADVANCED SEARCH -->
<div id="internal-wrapper">
	<?php  if($message){ ?>
		<br class="clear" />
		<div class="error"><?php echo $message;?></div>
	<?php }?>
	<div id="content-list-wrapper">
		<div id="content-list" class="">
			<form name="form-results" id="form-results" action="<?php echo http_get_link('models',array());?>" method="post">
			<?php echo html_input_hiddens($hiddens);?>
			<input type='hidden' name='token' value='<?php echo $_SESSION['csrf_token'];?>' />
			<!-- STARTS TABLE -->
			<table border="0" width="" cellpadding="0" cellspacing="0">
				<thead>
					<th width="5%" class="center"><input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" /></th>
					<th width="10%" class="<?php echo app_order_icon( 1,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 1,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Vendor');?></a></th>
					<th width="10%" class="<?php echo app_order_icon( 2,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 2,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Model #');?></a></th>
					<th width="10%" class="<?php echo app_order_icon( 3,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 3,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Release');?></a></th>
					<th width="10%" class="<?php echo app_order_icon( 4,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 4,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Carrier');?></a></th>
					<th width="10%" class="<?php echo app_order_icon( 5,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 5,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Codename');?></a></th>
					<th width="10%" class="<?php echo app_order_icon( 6,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 6,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Commercial Name');?></a></th>					
					<th width="10%" class="<?php echo app_order_icon( 7,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 7,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Type');?></a></th>
					<th width="10%" class="<?php echo app_order_icon( 8,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 8,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Technology');?></a></th>					
					<th width="10%" class="<?php echo app_order_icon( 9,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 9,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Total Assets');?></a></th>					
					<th width="5%"><?php echo string_get_word('Actions');?></th>
				</thead>
				<tbody id="content-grid" name="content-grid">
				<?php $_x=1;foreach( $data_models as $_id => $_item ){?>
				<?php $_class = (++$x%2)?'even':'odd'?>
					<tr class="info-details">
						<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['model_id'];?>" class="sel-all" value="<?php echo $_item['model_id'];?>" /></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $data_vendors[$_item['vendor_id']]['vendor_name'];?></span></td>						
						<td class="<?php echo $_class;?>"><?php echo $_item['modelname'];?></td>
						<td class="<?php echo $_class;?>"><?php echo $_item['release_name'];?></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['carrier_name'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo ( !empty( $_item['codename'] )?$_item['codename']:'N/A' );?></span></td>						
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['commercial_name'];?></span></td>												
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['type_name'];?></span></td>						
						<td class="<?php echo $_class;?>"span class=""><?php echo $_item['tech_name'];?></span></td>												
						<td class="<?php echo $_class;?>"span class=""><?php echo $_item['total_assets'];?></span></td>												
						<td class="center <?php echo $_class;?>">
							<span class="icons">
							<a href="<?php echo http_get_link('models',array_merge(array('do'=>_Q_ACT_EDIT,'id'=>$_item['model_id']),$_extra_url));?>"><img src="<?php echo html_get_template_image('icon-edit.png');?>" width="" height="" alt="" title=""/></a>
							<a href="<?php echo http_get_link('models',array_merge(array('do'=>_Q_ACT_DEL,'id'=>$_item['model_id'],'token'=>$_SESSION['csrf_token']),$_extra_url));?>" class="delete"><img src="<?php echo html_get_template_image('icon-trash.png');?>" width="" height="" alt="" title=""/></a>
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
		$("#search").focus();
		$('.delete').click(function( e ) {		
			e.preventDefault();
			if( confirm( '<?php echo string_get_word('Are you sure you want to delete the selected model?');?>' ) )
				location.href = $(this).attr('href');
		});
	});
	/*Reset form*/
	$('#button-reset').click(function( e ) {
		e.preventDefault();
		$('#form-advanced-search').find('select.reset').prop('selectedIndex', 0);
		$('#s_vendor_id').trigger('change');
		return true;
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
			$('#<?php echo _Q_VAR_ACTION;?>').val('batch');
			$('#form-results').submit();
			return false;
		});
	});
	/*Advanced Search*/
	$('#toggle').click(function( e ) {
		$('#advanced-form').toggle();
		return false;
	});
})(jQuery);
</script>