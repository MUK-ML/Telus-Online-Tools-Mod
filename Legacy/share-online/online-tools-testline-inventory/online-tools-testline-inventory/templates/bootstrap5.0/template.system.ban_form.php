<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $data_tabs;
global $data_ban, $data_carrier;
global $dropdown;

#
template_load( 'header' );
?>

			<!-- BREADCRUMB AND MESSAGES -->
			<div class="breadcrumb-wrapper">
				<div class="container-fluid p-3">
					<nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
						<ol class="breadcrumb m-0 ps-3">
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('index',array('do'=>'main'));?>">Home</a></li>
							<li class="breadcrumb-item">Admin Panel</li>
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('system',array('do'=>'main'));?>">System Tables</a></li>
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('system',array('do'=>'ban'));?>"><?php echo string_get_word('BAN');?></a></li>
							<li class="breadcrumb-item active" aria-current="page"><?php echo (isset($data_ban['ban'])?$data_ban['ban']:"New BAN");?></a></li>
						</ol>
					</nav>
					
					<?php  if( $message ){ ?>
					<div class="alert alert-warning">
						<a class="close" data-dismiss="alert" href="#">x</a>
						<h4 class="alert-heading"><?php echo string_get_word('System Message');?></h4>
						<?php echo $message;?>
					</div>					
					<div class="clear"></div>
				<?php }?>			
				</div>					
			</div>	
			<!-- END BREADCRUMB AND MESSAGES -->
			
			<!--PAGE BODY-->
			<div class="py-0">
				<!--BODY FLUID CONTAINER-->
				<div class="container-fluid p-3">
					<form class="form" name="form-create" id="form-create" action="<?php echo http_get_link('system',array('do' => 'ban'));?>" method="post">
					<?php echo html_input_hiddens( array( _Q_VAR_ID =>(int)$data_ban['ban'] ) );?>
					<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'save') );?>
					<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
					<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />	
					
					<!--BUTTONS-->
					<div class="p-3">
						<button class="btn btn-primary validate" name="button-save" id="button-save" type="submit" value="submit">Save</button>
						<button class="btn btn-secondary" name="button-cancel" id="button-cancel" type="submit" value="submit">Cancel</button>
					</div>
					<!--BUTTONS ENDS-->
					
					<!--FORM BODY-->
					<div class="container-fluid">
						<div class="row">
							<div class="col-4">
								<div class="mb-3">
									<label for="ban" class="form-label">BAN<em class="error">*</em></label>									
									<input type="text" class="form-control required" name="ban" id="ban" value="<?php echo htmlspecialchars($data_ban['ban'], ENT_QUOTES, 'UTF-8');?>" alt="<?php echo string_get_word('Please provide the <b>BAN</b>.');?>">
									<div id="nameHelp" class="form-text"></div>
								</div>
								
								<div class="mb-3">
									<label for="carrier" class="form-label">Carrier<em class="error">*</em></label>									
									<select id="carrier" name="carrier" class="form-select required" alt="<?php echo string_get_word('Please choose an option for <b>Carrier</b>.');?>" >
										<?php foreach( $data_carrier as $_id => $_data ) {?>
											<option value="<?php echo $_id;?>"<?php echo ( ($_id==$data_ban['carrier'])?'selected':'');?>><?php echo htmlspecialchars($_data['carrier_name'], ENT_QUOTES, 'UTF-8');?><?php echo string_get_word('system_white_space');?></option>
										<?php }?>							
									</select>
								</div>
								
								<div class="mb-3">
									<label for="user" class="form-label">User<em class="error">*</em></label>									
									<input type="text" class="form-control required" name="user" id="user" value="<?php echo htmlspecialchars($data_ban['user'], ENT_QUOTES, 'UTF-8');?>" alt="<?php echo string_get_word('Please provide the <b>User</b>.');?>">
									<div id="nameHelp" class="form-text"></div>
								</div>
								
								<div class="mb-3">
									<label for="type" class="form-label">Type<em class="error">*</em></label>									
									<select id="type" name="type" class="form-select required" alt="<?php echo string_get_word('Please choose an option for <b>Type</b>.');?>" >
										<option <?php echo ($data_ban['type']== "Business")?'selected':'';?> value="Business"><?php echo string_get_word('Business'); ?></option>
										<option <?php echo ($data_ban['type']== "Consumer")?'selected':'';?> value="Consumer"><?php echo string_get_word('Consumer'); ?></option>
										<option <?php echo ($data_ban['type']== "Prepaid")?'selected':'';?> value="Prepaid"><?php echo string_get_word('Prepaid'); ?></option>
									</select>
								</div>
								
								<div class="mb-3">
									<label for="enabled" class="form-label">Enabled<em class="error">*</em></label>									
									<select id="enabled" name="enabled" class="form-select required" alt="<?php echo string_get_word('Please choose an option for <b>Enabled</b>.');?>" >
										<option <?php echo ($data_ban['enabled']== '1')?'selected':'';?> value="1"><?php echo string_get_word('Yes'); ?></option>
										<option <?php echo ($data_ban['enabled']== '0')?'selected':'';?> value="0"><?php echo string_get_word('No'); ?></option>
									</select>
								</div>
							</div>
							
						</div>
					</div>
					</form>
					
					<!--MODAL-->
					<div class="modal fade" tabindex="-1" id="dynamicModal">
						<div class="modal-dialog">
							<div class="modal-content">
								<div class="modal-header">
									<h5 class="modal-title">Form Validation</h5>
									<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
								</div>
								<div class="modal-body" id="dynamicModal-body">
									
								</div>
								<div class="modal-footer">
									<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
								</div>
							</div>
						</div>
					</div>
					<!--MODAL END-->
				</div>
			</div>
			<?php template_load( 'footer' );?>
			
<script>

$(document).ready(function(){	
	$(function() {
		//-----------------------------------------
		// Save button
		//-----------------------------------------
		$('.button-save').each(function() { 
			$(this).click(function( e ) {
				var _selection=false;
				$('#<?php echo _Q_VAR_MODULE;?>').val('system');
				$('#<?php echo _Q_VAR_ACTION;?>').val('ban_save');
				$('#<?php echo _Q_VAR_TASK;?>').val('submit');
				$('#form-create').submit();
				return false;
			});
		});
		
		//-----------------------------------------
		// Cancel button
		//-----------------------------------------
		$('#button-cancel').click(function( e ) {	
			$('#<?php echo _Q_VAR_MODULE;?>').val('system');
			$('#<?php echo _Q_VAR_ACTION;?>').val('ban');
			$('#form-create').submit();
		});
		
		//-----------------------------------------
		// Validate data
		//-----------------------------------------
		$('.validate').click(function(e) { 
			e.preventDefault();
			$('#<?php echo _Q_VAR_TASK;?>').val('submit');
			$('#<?php echo _Q_VAR_ACTION;?>').val('ban_save');
			
			let validationError = false;
			const validationErrorMessage = [];

			// Form fields
			const ban = $("#ban").val().trim();
			const carrier = $("#carrier").val().trim();
			const user = $("#user").val().trim();
			const type = $("#type").val().trim();
			const enabled = $("#enabled").val().trim();

			// Regex patterns
			const userRegex = /^[a-zA-Z0-9-' ]+$/;
			const allowedCarriers = ['1', '2', '3'];
			const allowedTypes = ['Business', 'Consumer', 'Prepaid'];
			const enabledRegex = /^[01]$/;

			// Helper function to check required fields
			const checkRequired = (field, fieldName) => {
					if (!field) {
							validationError = true;
							validationErrorMessage.push(`${fieldName} is required.`);
							return false;
					}
					return true;
			};

			// Field-specific validations

			// ban validation
			if (checkRequired(ban, "BAN") && !/^\d+$/.test(ban)) {
					validationError = true;
					validationErrorMessage.push("BAN can only contain numbers.");
			}

			// carrier validation
			if (checkRequired(carrier, "Carrier") && !allowedCarriers.includes(carrier)) {
					validationError = true;
					validationErrorMessage.push("Invalid Carrier ID, must be either 1 (TELUS), 2 (Koodo), or 3 (Public Mobile).");
			}

			// user validation
			if (checkRequired(user, "User") && !userRegex.test(user)) {
					validationError = true;
					validationErrorMessage.push("User can only contain alphabets, hyphens (-), apostrophes ('), and spaces.");
			}

			// type validation
			if (checkRequired(type, "Type") && !allowedTypes.includes(type)) {
					validationError = true;
					validationErrorMessage.push("Invalid business type, must be either 'Business', 'Consumer', or 'Prepaid'.");
			}

			// enabled validation
			if (checkRequired(enabled, "Enabled") && !enabledRegex.test(enabled)) {
					validationError = true;
					validationErrorMessage.push("Enabled must be 0 or 1.");
			}

			
			// Display validation errors if any
			if (validationError) {
					const errorHtml = `
							<ol>
									${validationErrorMessage.map((error) => `<li>${error}</li>`).join('')}
							</ol>
					`;
					$('#dynamicModal-body').html(errorHtml);
					$('#dynamicModal').modal('show');
					return;
			}

			// If no validation errors, proceed with form submission
			$('#form-create').submit();

		});	//End validation
	});
});
</script>