<?php
/**
* @version $Id: template.overdue.view.php 52 2013-09-17 19:46:11Z x119808 $
* @package Inventory V2
* @subpackage	Templates
* Requests template
*/
#
global $pagination,$preferences,$message;
global $data_overdue;
#
template_load( 'header' );
template_load( 'navigation' );
?>
<!-- STARTS CONTENT -->
<div id="content" style="">

<div id="internal-wrapper">
	<?php  if($message){ ?>
		<div class="error"><?php echo $message;?></div>
	<?php }?>
	<div id="content-list-wrapper">
		<form name="form-results" id="form-results" action="<?php echo http_get_link('overdue',array('do'=>'reminder_email'));?>" method="post" autocomplete="on">
		<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="reminder_email" />
		<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />	
		<input type="hidden" name="email" id="email" value="<?php echo $data_overdue['email'];?>" />
		<input type="hidden" name="employee_name" id="employee_name" value="<?php echo $data_overdue['employee_name'];?>" />
		<input type="hidden" name="user_id" id="user_id" value="<?php echo $data_overdue['user_id'];?>" />
		<div id="content-list" class="">	
			<div id="" style="float: left;margin-top: 15px;margin-left: 20px;">
				<b>Employee: </b><?php echo $data_overdue['employee_name'].' ('.$data_overdue['email'].')';?>
			</div>
			
			<div id="" style="float: left;margin-top: 15px;margin-left: 20px;">
				<b>Number of Overdue Devices: </b><?php echo count($data_overdue['overdue_devices']);?>
			</div>
			
			<div id="" style="float:right;">
				<span class="ds">
					<span class="lsbb">					
						<button class="lsb button-send-email" id=""><?php echo string_get_word('Send Reminder Email');?></button>
					</span>
				</span>
			</div>	
			<div class="clear"></div>
			<!-- STARTS TABLE -->
			<table border="0" width="" cellpadding="0" cellspacing="0">
				<thead>
					<th width="2%"><?php echo string_get_word('system_white_space');?></th>
					<th width="2%" class="center"><input type="checkbox" name="sel-all-checkbox" id="sel-all-checkbox" class="" /></th>
					<th width="10%"><?php echo string_get_word('Asset #');?></th>
					<th width="10%"><?php echo string_get_word('Vendor');?></th>
					<th width="10%"><?php echo string_get_word('Model #');?></th>
					<th width="10%"><?php echo string_get_word('Special Inventory');?></th>
					<th width="20%"><?php echo string_get_word('Business Case');?></th>
					<th width="10%"><?php echo string_get_word('Signed Out Date');?></th>
					<th width="10%"><?php echo string_get_word('Expected Return Date');?></th>
					<th width="10%"><?php echo string_get_word('Last Reminder Date');?></th>
					<th width="" class="center"><?php echo string_get_word('Actions');?></th>
				</thead>
				<tbody id="content-grid" name="content-grid">
				<?php $_x=1;foreach( $data_overdue['overdue_devices'] as $_id => $_item ){?>
				<?php $_class = (++$x%2)?'even':'even'?>
					<tr class="info-details">
						<td class="<?php echo $_class;?>"><span class=""><?php echo string_get_word('system_white_space');?></span></td>
						<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_id;?>" class="sel-all" value="<?php echo $_id;?>" /></td>
												
						<td class="<?php echo $_class;?>"><?php echo $_item['asset_number'];?></td>						
						
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['vendor_name'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['model_number'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['special_inventory_name'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['business_case'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['date_last_given_out'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['date_expected_return'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['last_reminder_date'];?></span></td>
						<td class="center <?php echo $_class;?>">
							<span class="icons">							
							<a href="<?php echo http_get_link('assets',array('do'=>'returns','id'=>$_item['asset_id']));?>" target="_blank" class=""><img src="<?php echo html_get_template_image('return.png');?>" alt="<?php echo string_get_word('Return Device');?>" title="<?php echo string_get_word('Return Device');?>"/></a>
							</span>
							<a href="<?php echo http_get_link('assets',array('do'=>'extend','id'=>$_item['asset_id']));?>" target="_blank" class=""><img src="<?php echo html_get_template_image('icon-clock.png');?>" alt="<?php echo string_get_word('Extend Device');?>" title="<?php echo string_get_word('Extend Device');?>"/></a>
							</span>
							<span class="icons">							
							<a href="<?php echo http_get_link('assets',array('do'=>'edit','id'=>$_item['asset_id']));?>" target="_blank" class=""><img src="<?php echo html_get_template_image('icon-edit.png');?>" alt="<?php echo string_get_word('Edit Device');?>" title="<?php echo string_get_word('Edit Device');?>"/></a>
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
		/**/	
		//select/deselect all checkboxes
		$("#sel-all-checkbox").click(function(e) {
			if (this.checked) {
				$("input:checkbox[class=sel-all]").each(function () {
					this.checked = true;
				});
			}
			else {
				$("input:checkbox[class=sel-all]").each(function () {
					this.checked = false;
				});
			}
		});
	
		$(".button-send-email").click(function(e) {
			e.preventDefault();
			var selection = new Array();
			$("input[name='sel-all[]']:checked").each(function(i) {
				selection.push($(this).val());
			});
			
			if (selection.length > 0) {
				$("#form-results").submit();
			}
			else {
				alert("Please select one or more devices before sending out reminder email.");
			}
		});
	});
})(jQuery);
</script>