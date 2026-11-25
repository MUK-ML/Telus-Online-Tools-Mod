<?php
/**
* @version $Id: template.overdue.php 52 2013-09-17 19:46:11Z x119808 $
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
		<form name="form-results" id="form-results" action="<?php echo http_get_link('overdue',array());?>" method="post" autocomplete="on">
		<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="<?php echo _Q_ACT_BATCH;?>" />
		<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />	
		<div id="content-list" class="">	
			<div id="" style="float: left;margin-left: 20px;">
				Number of users with overdue devices: <?php echo count($data_overdue);?>
			</div>
			<div class="clear"></div>
			<!-- STARTS TABLE -->
			<table border="0" width="" cellpadding="0" cellspacing="0">
				<thead>
					<th width="2%"><?php echo string_get_word('system_white_space');?></th>
					<th width="2%" class="center"><input type="checkbox" name="sel-all-checkbox" id="sel-all-checkbox" class="" /></th>
					<th width="20%"><?php echo string_get_word('Employee');?></th>
					<th width="20%"><?php echo string_get_word('# Of Overdues');?></th>
					<th width="20%"><?php echo string_get_word('Last Reminder Date');?></th>
					<th width="" class="center"><?php echo string_get_word('Actions');?></th>
				</thead>
				<tbody id="content-grid" name="content-grid">
				<?php $_x=1;foreach( $data_overdue as $_id => $_item ){?>
				<?php $_class = (++$x%2)?'even':'even'?>
					<tr class="info-details">
						<td class="<?php echo $_class;?>"><span class=""><?php echo string_get_word('system_white_space');?></span></td>
						<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_id;?>" class="sel-all" value="<?php echo $_id;?>" /></td>
												
						<td class="<?php echo $_class;?>"><?php echo $_item['employee_name'];?></td>						
						
						<td class="<?php echo $_class;?>"><span class=""><?php echo count($_item['overdue_devices']);?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['last_reminder_date'];?></span></td>
						<td class="center <?php echo $_class;?>">
							<span class="icons">							
							<a href="<?php echo http_get_link('overdue',array('do'=>'view','id'=>($_id==''?'no_assignment':$_id)));?>" class=""><img src="<?php echo html_get_template_image('icon-edit.png');?>" alt="<?php echo string_get_word('View Devices');?>" title="<?php echo string_get_word('View Devices');?>"/></a>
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
	});
})(jQuery);
</script>