<?php
/**
* @version $Id: template.assets.add.php 27 2011-09-27 20:31:28Z x124246 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $message;
global $data_special_inventory;
global $data_users;
global $special_inventory_assets;
template_load( 'header' );	
template_load( 'navigation' );
#
$_searchable_options = false;
$_action_type = ( http_get_var(_Q_VAR_ACTION)==_Q_ACT_EDIT || http_get_var(_Q_VAR_ACTION)==_Q_ACT_MOD )?'edit':'new';
$_extra_url = http_set_query_string($hiddens,array('do','module'));
$data_special_inventory['manager_id'] = explode(',',$data_special_inventory['manager_id']);
?>
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="">
	<div class="button" style="">
		<h2><a class="purple back" href="#"><span class="separator"><?php echo string_get_word('Special Inventory');?></span></a>
		<?php if ( http_get_var(_Q_VAR_ACTION)==_Q_ACT_EDIT || http_get_var(_Q_VAR_ACTION)==_Q_ACT_MOD ){?>
		<?php echo string_get_word('Edit Special Inventory Group')?></h2>
		<?php }else{?>		
		<?php echo string_get_word('Add New');?>
		<?php }?>
		 </h2>
	</div>
</div>
<!-- End Toolbar section -->
<div id="internal-wrapper-centered">
	<h1><?php echo string_get_word('');?></h1>
	<div id="form-wrapper">
		<?php  if($message){ ?>
			<div class="error"><?php echo $message;?></div>
		<?php }?>
		<form name="myform" id="myform" action="<?php echo http_get_link('special_inventory',array());?>" method="post" autocomplete="off" />
		<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="<?php echo _Q_ACT_SAVE;?>" />
		<input type="hidden" name="action_type" id="action_type" value="<?php echo $_action_type;?>" />
		<input type="hidden" name="id" id="id" value="<?php echo $data_special_inventory['special_inventory_id'];?>" />
		<input type='hidden' name='token' value='<?php echo $_SESSION['csrf_token'];?>' />
		<div id="tab"><span><?php echo string_get_word('Special Inventory Information');?></span></div>
		<fieldset class="regular">
			<div id='left_panel' style='float: left; width: 450px;'>
				<p>				
					<label for="special_inventory_name"><?php echo string_get_word('Special Inventory Name');?><em></em></label><br />
					<input class="" type="text" name="special_inventory_name" value="<?php echo $data_special_inventory['special_inventory_name'];?>" id="special_inventory_name" alt="<?php echo string_get_word('Please provide a Special Inventory name');?>" maxlength="50" onkeyup="if(this.value.length>50) {this.value=this.value.substr(0,49)}"/>				
				</p>
				<br/>
				<p>
					
					<label for="special_inventory_manager"><?php echo string_get_word('Special Inventory Manager(s)');?><em></em></label><br />
					<div id="special_inventory_manager" style="margin-left: 20px;padding-left: 20px;border:1px solid #ccc; width:380px; height: 300px; overflow-y: scroll;">
					<?php
						foreach ($data_users AS $_id=>$_data) {
							?>
							<input type="checkbox" name='special_inventory_manager[]' value='<?php echo $_id;?>' <?php echo (in_array($_id,$data_special_inventory['manager_id']))?'checked':'';?>/>&nbsp;<?php echo $_data['firstname'].' '.$_data['lastname'];?><br/>
							<?php
						}
					?>
					</div>
				</p>
				
				<div class="button">
					<span class="ds">
						<span class="lsbb">
							<button type="button" class="lsb" onclick="handleAssetFormValidation()"><?php echo string_get_word('Save');?></button>
						</span>
					</span>
					<span class="ds">
						<span class="lsbb">
							<a href="<?php echo http_get_link('special_inventory',array('do'=>'main'),$_extra_url);?>" class="lsb button-cancel" id=""><?php echo string_get_word('Cancel');?></a>
						</span>
					</span>
				</div>
			</div>
			<!--
			<?php if ($_action_type=='edit') {?>
			<div id='left_panel' style='float: left; width: 450px;'>
				<p>
					<label for="special_inventory_name"><?php echo string_get_word('Assets');?><em></em></label><br />
					<table id="tableAppointment" cellspacing="1" width="550" border='1' style="margin-left: 20px;border-collapse: collapse;border-color: #ccc;font-size: 8pt;">
					<thead style="display:block;">
						<tr>
							<th style="width: 140px;">Asset #</th>
							<th style="width: 70px;">Vendor</th>
							<th style="width: 140px;">Commercial Name</th>
							<th style="width: 85px;">Status</th>
							<th style="width: 90px;">Employee</th>
						</tr>
					</thead>
					<tbody style="height:370px; overflow-y:scroll; display:block;";>
					<?php foreach($special_inventory_assets AS $_id => $_data) { ?>
						<tr>
							<td style='width: 140px;'><?php echo $_data['asset_number'];?></td>
							<td style='width: 70px;'><?php echo $_data['vendor_name'];?></td>
							<td style='width: 140px;word-wrap: break-word;'><?php echo $_data['commercial_name'];?></td>
							<td style='width: 85px;word-wrap: break-word;'><?php echo $_data['status_name'];?></td>
							<td style='width: 90px;word-wrap: break-word;'><?php echo $_data['fullname'];?></td>
						</tr>
					<?php } ?>
					</tbody>
				</table>
				</p>
			</div>
			<?php } ?>
			-->
			<div class='clear'></div>
		</fieldset>
		
		</form>
		<div><hr class="clear"/></div>
		<div id="information">
			<p align="justify">
			</p>
		</div>	
	</div>		
</div>		
</div>
<!--MODAL-->
<div class="modal-backdrop" id="modalBackdrop"></div>
<div class="modal" id="customModal">
	<div class="modal-header">
		<h5>Form Validation</h5>
		<button class="close-btn" onclick="closeModal()">×</button>
	</div>
	<div class="modal-body" id="modal-body">
			This is a custom message inside the modal.
	</div>
	<div class="modal-footer">
			<button class="close-btn" onclick="closeModal()">Close</button>
	</div>
</div>
<!--MODAL END-->
<?php
template_load( 'footer' );
?>
<script src="/inventory/admin/templates/telus/javascript/validations/addSpecialInventoryValidator.js"></script>
<script src="/inventory/templates/telus/javascript/modal.js"></script>
<script>
	function handleAssetFormValidation() {
		const {isValid, errors} = window.AddSpecialInventoryValidator.validate();
		if(!isValid) {
			const errorHtml = `
				<ol>
					${errors.map((error) => `<li>${error}</li>`).join('')}
				</ol>
			`;
			document.getElementById('modal-body').innerHTML = errorHtml;
			openModal();
			return false;
		}
		
		document.getElementById('myform').submit();
	}

</script>
<script type="text/javascript">
(function($) {	
	window.addEvent('domready', function(){
		var _error = false;
		/**/
		(function($) {			
			/**/
			$('#myform').submit(function() {
				_error = false;
				/* form validation */
				if( $('#special_inventory_name').val() != '' ){
					var e = jQuery.Event("keypress");
					e.which = 13; // # Some key code value			
				}
				else {
					_error = true;
					alert('Please provide a Special Inventory name.');
				}
				
				if( _error == true ) return false;
				return true;
			});	
			/**/
		})(jQuery);
	});
})(document.id);
</script>