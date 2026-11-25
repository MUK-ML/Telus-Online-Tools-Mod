<?php
/**
* @version $Id: template.special.php 55 2013-10-31 18:28:29Z x119808 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
* Special Inventory template
*/
#
global $pagination,$preferences,$message;
global $data_inventory,$data_special_inventory_group,$data_search,$system_javascript;
#
template_load( 'header' );
template_load( 'navigation' );
$_next_page = ((int)http_get_var(_Q_VAR_PAGE)+(int)$preferences['results_per_page']);
$_more_results = ( ( $pagination['from'] >= $pagination['total_pages'] ) || (bool)$pagination['from'] )?false:true;
#Some variables
$_f_cols 		= $parent->_f_columns;
$_f_default = (int)$parent->_f_default;	
$_f_order 	= $parent->_f_order;

#keep current selected inventory when using sorting tool
$_extra_url = array(
		's_special_inventory_id' => $data_search['s_special_inventory_id']
);
?>
<!-- STARTS CONTENT -->
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="height:60px;">
	
	<div class="button" style="width: 130px;">
		<!--
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('special',array('do'=>'transfer','s_special_inventory_id'=>$data_search['s_special_inventory_id']));?>" class="lsb button-transfer" id=""><?php echo string_get_word('Transfer');?></a>
			</span>
		</span>
		-->
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('special',array('do'=>'ownership','s_special_inventory_id'=>$data_search['s_special_inventory_id']));?>" class="lsb button-ownership" id=""><?php echo string_get_word('Change&nbsp;Ownership');?></a>
			</span>
		</span>
	</div>	
	<div style="float: left;padding-top: 10px;">
	</div>
	<div id="search-section" style="float:right;margin-top: 3px;">
		<form action="<?php echo http_get_link('special',array('do'=>'main'));?>" method="post">
		<input type="hidden" name="s_special_inventory_id" id="s_special_inventory_id" value="<?php echo $data_search['s_special_inventory_id'];?>" />
		<div class="ds" style="width: 280px;">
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
<div id="advanced-search-section" style="height: 80px;">
	<div id="form-wrapper">
	<form name="form-advanced-search" id="form-advanced-search" action="<?php echo http_get_link('special',array('do'=>'main'));?>" method="post">
	<input type="hidden" name="task_search" id="task_search" value="advanced" />
	<div style="margin-top:10px;margin-bottom:-40px;" class="">
		<div id="tab" style="">
			<span class="arrow-down" id="toggle"><?php echo string_get_word('Special Inventory');?></span>
		</div>
		<fieldset id="advanced-form" class="hides" style="">
		<p>
			<select style="margin-top: 3px;" id="s_special_inventory_id" name="s_special_inventory_id" class="dropdown medium left reset" alt="<?php echo string_get_word('Select special inventory from the list');?>" >
				<option value=""><?php echo string_get_word('Please select a Special Inventory');?></option>
				<?php foreach( $data_special_inventory_group as $_id=>$_data ){?>
					<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['s_special_inventory_id'])?'selected':'' );?>><?php echo $_data['special_inventory_name'];?></option>
				<?php }?>
			</select>	
			<span class="ds" style="float: left;">
				<span class="lsbb">
					<input style='width: 200px;' type="submit" class="lsb" value="<?php echo string_get_word('Display Inventory');?>" name="btnGAdv">
				</span>
			</span>
			<?php 
			if ($data_search['s_special_inventory_id'] > 0) { ?>
				<div style='float: left;'>
					<span class="ds">
						<span class="lsbb">					
							<!-- <a href="<?php echo http_get_link('special',array('do'=>'export-csv','s_special_inventory_id'=>$data_search['s_special_inventory_id']));?>" class="lsb button-export-csv" id=""><?php echo string_get_word('Export&nbsp;to&nbsp;CSV');?></a> -->
							 <button type="button" class="lsb button-export-csv" onclick="downloadTableAsCSV('special_inventory_list', 'export_special_inventory-<?php echo date_timestamp_get(date_create()); ?>.csv', [2,3,4,5,6,7,8,9,10,11,12,13,14]);">Export CSV</button>
						</span>
					</span>
				</div>
			<?php } ?>
			<div class='clear'></div>
		</p>
		</fieldset>
	</div>
	</form>
	</div>
</div>
<!--END ADVANCED SEARCH SECTION-->
<div id="internal-wrapper">	
	<?php  if($message){ ?>
		<div class="error"><?php echo $message;?></div>
	<?php }?>
	<div id="content-list-wrapper">
		
		<div id="content-list" class="">	
			<div id="nav-numbers" style="">
				<div class="right" id="pagination" style="position: relative;top: 0; right: 0;"><?php echo (int)$pagination['total'];?> <?php echo string_get_word('Total Results');?> - Go To page: <?php echo html_merge_pagination( $pagination );?>
				</div>
				<div class='clear'></div>
			</div>	
			<!-- STARTS TABLE -->
			<table id="special_inventory_list" border="0" width="" cellpadding="0" cellspacing="0">
				<thead style="font-size: 8pt;">
					<th width="5%" class="center"><?php echo string_get_word('system_white_space');?></th>
					<th width="8%" class="<?php echo app_order_icon( 1,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 1,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Asset #');?><a/></th>
					<th width="6%" class="<?php echo app_order_icon( 2,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 2,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Vendor');?><a/></th>
					<th width="8%" class="<?php echo app_order_icon( 3,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 3,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Model #');?><a/></th>					
					<th width="5%" class="<?php echo app_order_icon( 4,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 4,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Release');?><a/></th>			
					<th width="6%" class="<?php echo app_order_icon( 5,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 5,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Carrier');?><a/></th>
					<th width="7%" class="<?php echo app_order_icon( 6,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 6,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Codename');?><a/></th>
					<th width="8%" class="<?php echo app_order_icon( 7,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 7,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Commercial Name');?><a/></th>
					<th width="8%" class="<?php echo app_order_icon( 8,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 8,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Status');?><a/></th>
					<th width="7%" class="<?php echo app_order_icon( 9,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 9,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Employee');?><a/></th>
					<th width="6%" class="<?php echo app_order_icon( 10,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 10,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Signed Out');?><a/></th>
					<th width="6%" class="<?php echo app_order_icon( 11,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 11,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Due Date');?><a/></th>
					<th width="10%" class="<?php echo app_order_icon( 12,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 12,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Business Case');?><a/></th>
					<th width="8%" class="<?php echo app_order_icon( 13,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 13,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('S/W Release');?><a/></th>
					<th width="5%"><?php echo string_get_word('Actions');?></th>
				</thead>
				<form name="form-results" id="form-results" action="<?php echo http_get_link('special',array());?>" method="post">
				<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="<?php echo _Q_ACT_BATCH;?>" />
				<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />
				<tbody id="content-grid" name="content-grid">
				<?php $_x=1;foreach( $data_inventory as $_id => $_item ){?>
				<?php $_class = (++$x%2)?'even':'odd'?>
					<tr class="info-details">
						<td class="<?php echo $_class;?>" style="padding-left: 10px;">
							<div style="float: left;margin-left: 2px;padding-bottom: 2px;padding-top: 15px;width: 12px;">
							<?php
								if ($_item['status_name'] == "SIGNED OUT" OR $_item['status_name'] == 'TRANSFERRED') { ?>
									<input type="checkbox" name='sel-all[]' value="<?php echo $_id;?>" />
							<?php } 
								else {?>
									&nbsp;
							<?php } ?>							
							</div>
							<div style="float: left;">
								<span class="icons">	
									<img class="tooltip" src="<?php echo html_get_template_image(( $_item['comments']?'comments.png':'comments-grey.png' ));?>" alt="<?php echo string_get_word('Comments');?>" title="<?php echo ( $_item['comments']?$_item['comments']:'' );?>" alt="<?php echo ( $_item['comments']?$_item['comments']:'' );?>" />
									<br/>
									<img class="tooltip" src="<?php echo html_get_template_image(( $_item['unlocked']?'unlock.png':'lock.png' ));?>" alt="<?php echo string_get_word('Locked / Unlocked');?>" title="<?php echo ( $_item['unlocked']?'Unlocked':'Locked' );?>" alt="<?php echo ( $_item['unlocked']?$_item['unlocked']:'' );?>" />	
								</span>
							</div>
							<div class="clear"></div>
						</td>					
						<td class="<?php echo $_class;?>" style="font-size: 8pt;"><?php echo $_item['asset_number'];?></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['vendor_name'];?></span></td>
						<td class="<?php echo $_class;?>"><?php echo $_item['modelname'];?></td>						
						<td class="<?php echo $_class;?>"><?php echo $_item['release_name'];?></td>						
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['carrier_name'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo ( !empty( $_item['codename'] )?$_item['codename']:'N/A' );?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['commercial_name'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['status_name'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['fullname'];?></span></td>
						<td class="<?php echo $_class;?>" style="font-size: 8pt;"><span class=""><?php echo ( ( $_item['date_last_given_out']=='0000-00-00' )?'':$_item['date_last_given_out'] );?></span></td>
						<td class="<?php echo $_class;?>" style="font-size: 8pt;"><span class=""><?php echo ( ( $_item['date_expected_return']=='0000-00-00' )?'':$_item['date_expected_return'] );?></span></td>
						<td class="<?php echo $_class;?>"><span class="" style="width: 90px;display: inline-block;word-wrap: break-word"><?php echo $_item['latest_business_case'];?></span></td>
						<td class="<?php echo $_class;?>"><span class="" style="width: 90px;display: inline-block;word-wrap: break-word"><?php echo $_item['software_release'];?></span></td>
						<td class="center <?php echo $_class;?>">
						<?php 
						if ($_item['status_name'] == "SIGNED OUT" OR $_item['status_name'] == 'TRANSFERRED') { ?>
						<a href="<?php echo http_get_link('special',array_merge( array('do'=>'ownership','id'=>$_item['asset_id']),$_extra_url));?>"><img src="<?php echo html_get_template_image('icon-edit.png');?>" alt="<?php echo string_get_word('Change Ownership');?>" title="<?php echo string_get_word('Change Ownership');?>"/></a>
						<?php } ?>
						</td>
					</tr>
				<?php $_x++;}?>					
				</tbody>
				</form>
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
<script src="/inventory/templates/telus/javascript/htmlTableToCsv.js"></script>
<script type="text/javascript">
(function($) {
	$(document).ready(function() {
		/*Transfer*/
		$('.button-transfer').each(function() { 
			$(this).click(function( e ) {
				e.preventDefault();
				var _selection=false;
				$('#<?php echo _Q_VAR_ACTION;?>').val('transfer');
				$('#form-results').submit();
				return false;
			});
		});
		/*Change Ownership*/
		$('.button-ownership').each(function() { 
			$(this).click(function( e ) {
				e.preventDefault();
				var _selection=false;
				$('#<?php echo _Q_VAR_ACTION;?>').val('ownership');
				$('#form-results').submit();
				return false;
			});
		});
	});
})(jQuery);
</script>