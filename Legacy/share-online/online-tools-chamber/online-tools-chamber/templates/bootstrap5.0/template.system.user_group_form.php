<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $data_tabs;
global $data_user_group;
global $dropdown;

#
template_load( 'header' );
?>

			<!-- BREADCRUMB AND MESSAGES -->
			<div class="breadcrumb-wrapper">
				<div class="container-fluid p-3">
					<nav class="breadcrumb-divider" aria-label="breadcrumb">
						<ol class="breadcrumb m-0 ps-3">
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('index',array('do'=>'main'));?>">Home</a></li>
							<li class="breadcrumb-item">Admin Panel</li>
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('system',array('do'=>'main'));?>">System Tables</a></li>
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('system',array('do'=>'user_group'));?>"><?php echo string_get_word('User Group');?></a></li>
							<li class="breadcrumb-item active" aria-current="page"><?php echo (isset($data_user_group['group_id'])?htmlspecialchars((string)$data_user_group['group_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'):"New User Group");?></a></li>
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
					<form class="form" name="form-create" id="form-create" action="<?php echo http_get_link('system',array('do' => 'user_group'));?>" method="post">
					<?php echo html_input_hiddens( array( _Q_VAR_ID =>(int)$data_user_group['group_id'] ) );?>
					<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'save') );?>
					<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
					<input type="hidden" name="token" value=<?php echo $_SESSION['csrf_token'];?> />
					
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
									<label for="name" class="form-label">User Group Name<em class="error">*</em></label>									
									<input type="text" class="form-control required" name="name" id="name" value="<?php echo htmlspecialchars((string)$data_user_group['group_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" alt="<?php echo string_get_word('Please provide the <b>User Group Name</b>.');?>">
									<div id="nameHelp" class="form-text"></div>
								</div>
								
								<div class="mb-3">
									<label for="description" class="form-label">Description<em class="error">*</em></label>									
									<textarea class="form-control" rows="6" name="description" id="description" alt="<?php echo string_get_word('Please provide the <b>Description</b>.');?>"><?php echo htmlspecialchars((string)$data_user_group['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></textarea>
									<div id="descriptionHelp" class="form-text"></div>
								</div>
							</div>
							<div class="col-8 bd-callout bd-callout-info">
								<div class="mb-3">
									<h4 id="preferences"><?php echo string_get_word('Special Permissions');?></h4>
								</div>
								<div class="container-fluid">	
									<div class="row">
										<div class="col">
										
											<label for="admin_access" class="form-label">Admin Access<em class="error">*</em></label>									
											<select id="admin_access" name="admin_access" class="form-select required" alt="<?php echo string_get_word('Please choose an option for <b>Admin Access</b>.');?>" >
												<?php foreach( $dropdown['yes_no'] as $_id => $_data ) {?>
													<option value="<?php echo $_id;?>"<?php echo ( ($_id==$data_user_group['admin_access'])?'selected':'');?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
												<?php }?>							
											</select>
											<div id="admin_accessHelp" class="form-text"></div>
											
											<label for="view_all_bookings" class="form-label">View All Bookings<em class="error">*</em></label>									
											<select id="view_all_bookings" name="view_all_bookings" class="form-select required" alt="<?php echo string_get_word('Please choose an option for <b>View All Bookings</b>.');?>" >
												<?php foreach( $dropdown['yes_no'] as $_id => $_data ) {?>
													<option value="<?php echo $_id;?>"<?php echo ( ($_id==$data_user_group['preferences']['view_all_bookings'])?'selected':'');?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
												<?php }?>							
											</select>
											<div id="view_all_bookingsHelp" class="form-text"></div>
											
											<label for="booking_restriction_1w" class="form-label">Booking Restrction - 1 Week<em class="error">*</em></label>									
											<select id="booking_restriction_1w" name="booking_restriction_1w" class="form-select required" alt="<?php echo string_get_word('Please choose an option for <b>Booking Restriction - 1 Week</b>.');?>" >
												<?php foreach( $dropdown['yes_no'] as $_id => $_data ) {?>
													<option value="<?php echo $_id;?>"<?php echo ( ($_id==$data_user_group['preferences']['booking_restriction_1w'])?'selected':'');?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
												<?php }?>							
											</select>
											<div id="booking_restriction_1wHelp" class="form-text"></div>
										</div>
										<div class="col">
										
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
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
			<?php template_load( 'footer' );?>
			
<script nonce="<?php echo htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8');?>">

$(document).ready(function(){	
	$(function() {
		//-----------------------------------------
		// Save button
		//-----------------------------------------
		$('.button-save').each(function() { 
			$(this).click(function( e ) {
				var _selection=false;
				$('#<?php echo _Q_VAR_MODULE;?>').val('system');
				$('#<?php echo _Q_VAR_ACTION;?>').val('user_group_save');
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
			$('#<?php echo _Q_VAR_ACTION;?>').val('user_group');
			$('#form-create').submit();
		});
		
		//-----------------------------------------
		// Validate data
		//-----------------------------------------
		$('.validate').click(function(e) { 
			e.preventDefault();
			$('#<?php echo _Q_VAR_TASK;?>').val('submit');
			$('#<?php echo _Q_VAR_ACTION;?>').val('user_group_save');

			let validationError = false;
			const validationErrorMessage = [];

			// Form fields
			const groupName = $("#name").val().trim();
			const groupDescription = $("#description").val().trim();
			const adminAccess = $("#admin_access").val().trim();
			const viewAllBooking = $("#view_all_bookings").val().trim();
			const bookingRestrictions = $("#booking_restriction_1w").val().trim();

			// Regex patterns
			const groupNameRegex = /^[a-zA-Z0-9-' ]+$/;
			const groupDescriptionRegex = /^(?!.*<.*>)[a-zA-Z0-9!"#$%&'()*+,\-./:;<=>?@[\\\]^_`{|}~\s]*$/;

			// Helper function to check required fields
			const checkRequired = (field, fieldName) => {
				if (!field) {
					validationError = true;
					validationErrorMessage.push(`${fieldName} is required.`);
					return false;
				}
				return true;
			};

			// Group name validation
			if (checkRequired(groupName, "Group name") && !groupNameRegex.test(groupName)) {
				validationError = true;
				validationErrorMessage.push("Invalid group name. Only alphabets, numbers, spaces, hyphens, and apostrophes are allowed.");
			}

			// Group description validation
			if (checkRequired(groupDescription, "Group description") && !groupDescriptionRegex.test(groupDescription)) {
				validationError = true;
				validationErrorMessage.push("Description contains invalid characters or tags. Can only contain alphabets, numbers, spaces, and punctuation.");
			}

			// Admin access validation
			if (checkRequired(adminAccess, "Admin access") && adminAccess !== "0" && adminAccess !== "1") {
				validationError = true;
				validationErrorMessage.push("Invalid value for admin access. Must be 0 or 1.");
			}

			// View all booking validation
			if (checkRequired(viewAllBooking, "View all booking access") && viewAllBooking !== "0" && viewAllBooking !== "1") {
				validationError = true;
				validationErrorMessage.push("Invalid value for view all booking access. Must be 0 or 1.");
			}
			
			// booking restriction validation
			if (checkRequired(bookingRestrictions, "Booking restrictions") && bookingRestrictions !== "0" && bookingRestrictions !== "1") {
				validationError = true;
				validationErrorMessage.push("Invalid value for booking restriction. Must be 0 or 1.");
			}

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
			
			$('#form-create').submit();
			
		});	//End validation
	});
});
</script>