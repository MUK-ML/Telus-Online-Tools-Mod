<?php
/**
* @version $Id:
* @package 
* @subpackage	Templates
*/
global $data_booking,$data_users_references,$data_hours,$data_booking_full_comment;
global $dropdown;

#
template_load( 'header' );
?>
			<!-- BREADCRUMB AND MESSAGES -->
			<div class="breadcrumb-wrapper">
				<div class="container-fluid p-3">
					<nav class="breadcrumb-divider" aria-label="breadcrumb">
						<ol class="breadcrumb m-0 ps-3">
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('index',array('do'=>'main'));?>"><?php echo string_get_word('Home');?></a></li>
							<li class="breadcrumb-item"><?php echo string_get_word('Admin Panel');?></li>
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('system',array('do'=>'main'));?>">System Tables</a></li>
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('system',array('do'=>'bookings'));?>">Bookings</a></li>
							<li class="breadcrumb-item active" aria-current="page">#<?php echo $data_booking['booking_id'];?></a></li>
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
					<form class="form" name="form-create" id="form-create" action="<?php echo http_get_link('system',array());?>" method="post">
					<?php echo html_input_hiddens( array( _Q_VAR_ID =>(int)$data_booking['booking_id'] ) );?>
					<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'booking_form_save') );?>
					<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
					<input type="hidden" name="token" value=<?php echo $_SESSION['csrf_token'];?> />
				
					<!--BUTTONS-->
					<div class="p-3">
						<button class="btn btn-primary validate" name="button-save" id="button-save" type="submit" value="submit">Save</button>
						<button class="btn btn-info validate" name="button-save-email" id="button-save-email" type="submit" value="submit">Save & Email <span class="bi-envelope"</span></button>
						<button class="btn btn-secondary" name="button-cancel" id="button-cancel" type="submit" value="submit">Cancel</button>
					</div>
					<!--BUTTONS ENDS-->		

					<!--FORM BODY-->
					<div class="container-fluid">
						<div class="row">
							<div class="col">
								<div class="card text-dark bg-light">
									<div class="card-header">Booking Details</div>
									<div class="container-fluid pt-3 card-body">
										<div class="row">
											<div class="col">
												<div class="mb-3">
													<label for="booking_date" class="col-form-label">Date<em class="error">*</em></label>									
													<input type="text" class="form-control required" name="booking_date" id="booking_date" value="<?php echo $data_booking['booking_date_str'];?>" alt="Please provide the <b>Booking Date</b>.">
													<div id="booking_dateHelp" class="form-text"></div>
												</div>
												<div class="mb-3">
													<label for="chamber" class="col-form-label">Chamber<em class="error">*</em></label>
													<select id="chamber" name="chamber" class="form-select" aria-label="">
														<option value="1" <?php echo ($data_booking['chamber']=='1'?'selected':'');?> >1</option>
														<option value="2" <?php echo ($data_booking['chamber']=='2'?'selected':'');?>>2</option>
														<option value="3" <?php echo ($data_booking['chamber']=='3'?'selected':'');?>>3</option>
														<option value="4" <?php echo ($data_booking['chamber']=='4'?'selected':'');?>>4</option>
														<option value="5" <?php echo ($data_booking['chamber']=='5'?'selected':'');?>>5</option>
														<option value="6" <?php echo ($data_booking['chamber']=='6'?'selected':'');?>>6 - Bloor East RAN</option>
													</select>
													<div id="chamberHelp" class="form-text"></div>									
												</div>
												<div class="mb-3">
													<label for="status" class="col-form-label">Status<em class="error">*</em></label>
													<select id="status" name="status" class="form-select" aria-label="">
														<option value="tentative" <?php echo ($data_booking['status']=='tentative'?'selected':'');?> >Tentative</option>
														<option value="confirmed" <?php echo ($data_booking['status']=='confirmed'?'selected':'');?>>Confirmed</option>
														<option value="cancelled" <?php echo ($data_booking['status']=='cancelled'?'selected':'');?>>Cancelled</option>
														<option value="cancel-pending" <?php echo ($data_booking['status']=='cancel-pending'?'selected':'');?>>Cancel-Pending</option>
														<option value="reject" <?php echo ($data_booking['status']=='reject'?'selected':'');?>>Reject</option>
													</select>
													<div id="chamberHelp" class="form-text"></div>									
												</div>	
												
											</div>
											<div class="col">
												<div class="mb-3">
													<label for="start_time" class="col-form-label">Start<em class="error">*</em></label>
													<select id="start_time"  name="start_time" class="form-select" aria-label="">
														<?php 
														foreach($data_hours AS $_hour_num => $_hour_str) {?>
															<option value="<?php echo $_hour_num;?>" <?php echo ($data_booking['start_time']==$_hour_num?'selected':'');?>><?php echo $_hour_str;?></option>
														<?php }?>
													</select>
													<div id="start_timeHelp" class="form-text"></div>
												</div>
												<div class="mb-3">	
													<label for="tester_name" class="col-form-label">Tester</label>
													<input type="text" class="form-control" name="tester_name" id="tester_name" value="<?php echo $data_booking['tester_name'];?>" alt="Person in chamber">
													<div id="tester_nameHelp" class="form-text"></div>
												</div>	
											</div>
											<div class="col">
												<div class="mb-3">
													<label for="end_time" class="col-form-label">End<em class="error">*</em></label>
													<select id="end_time" name="end_time" class="form-select" aria-label="">
														<?php 
														foreach($data_hours AS $_hour_num => $_hour_str) {?>
															<option value="<?php echo $_hour_num;?>" <?php echo ($data_booking['end_time']==$_hour_num?'selected':'');?>><?php echo $_hour_str;?></option>
														<?php }?>
													</select>
													<div id="end_timeHelp" class="form-text"></div>
												</div>
												<div class="mb-3">
													<label for="phone_number" class="col-form-label">Phone #</label>
													<input type="phone_number" class="form-control" id="phone_number" name="phone_number" placeholder="Tester phone #" value="<?php echo $data_booking['phone_number'];?>" >
												</div>
												<div class="mb-3">
													<label for="booked_by" class="col-4 col-form-label" >&nbsp;</label>
													<div>Booked By: <?php echo $data_booking['booked_by_fullname'];?></div>
												</div>
											</div>
										</div>
										<div class="row">
											<div class="col">
												<div class="container-fluid p-0">
													<div class="row">
														<label for="admin_comment" class="col-2">Admin Comment:</label>
														<div class="col-10"><textarea class="form-control" id="admin_comment" name="admin_comment" rows="3"></textarea></div>
													</div>
												</div>
											</div>
										</div>
									</div>
									<div class="card-header border-top">Past Comments</div>
									<div class="container-fluid pt-3 card-body">
										<div class="row px-2">
											<?php echo nl2br(str_replace("&#10;","<br/>",$data_booking_full_comment));?>
										</div>
									</div>
								
									<div class="card-header border-top">History</div>
									<div class="container-fluid pt-3 card-body">
									<?php
										#pull all history for this booking
										$_history_arr = app_get_chamber_bookings_history($data_booking['booking_id']);
										if ($_history_arr !== false) {
											
											foreach($_history_arr AS $_hid => $_history_data) {
												$_old_val = json_decode($_history_data['old_value'],true);
												
											?>														
												<div class="row py-3 border-bottom">
															<div class="col-5" >Timestamp: <?php echo htmlspecialchars((string)$_old_val['date_modified'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></div>
															<div class="col-4">Modified By: <?php echo htmlspecialchars((string)$_old_val['modified_by_fullname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></div>
													<div class="col-3">Status: <?php echo app_get_bookings_status_badge_html($_old_val['status']);?></div>																
															<div class="col-5">Booking: <?php echo htmlspecialchars((string)$_old_val['booking_date'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').' '.app_get_hour_str($_old_val['start_time']).' - '.app_get_hour_str($_old_val['end_time']);?></div>
															<div class="col-7">Chamber: <?php echo htmlspecialchars((string)$_old_val['chamber'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></div>
															<div class="col-5">Tester: <?php echo htmlspecialchars((string)$_old_val['tester_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></div>
															<div class="col-7">Phone: <?php echo htmlspecialchars((string)$_old_val['phone_number'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></div>
															<div class="col-auto comment-width-90">Comment: </div>
																	<div class="col-10 pre-line"><?php echo nl2br(htmlspecialchars((string)$_old_val['booking_comment'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));?></div>
												</div>
									<?php	}
										}
										else { ?>
											No history
									<?php } ?>			
									</div>
								</div>
							</div>
						</div>
						
					</div>
					<!--FORM BODY END-->
				</div>
				<!--FLUID BODY CONTAINER END-->	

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
		  <!-- BODY CONTAINER END -->						
			<?php template_load( 'footer' );?>	

<script nonce="<?php echo htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8');?>">

$(document).ready(function(){
	flatpickr('#booking_date', {
		dateFormat: 'm/d/Y',
		allowInput: true
	});
	
	
	$(function() {					
		//-----------------------------------------
		// Cancel button
		//-----------------------------------------
		$('#button-cancel').click(function( e ) {			
			$('#<?php echo _Q_VAR_ACTION;?>').val('bookings');
			$('#form-create').submit();
		});
		
		//-----------------------------------------
		// Validate data
		//-----------------------------------------
		$('.validate').click(function(e) { 
			e.preventDefault();
			var _pass = true;
			$('#<?php echo _Q_VAR_TASK;?>').val('submit');

			if ($(this).attr('id') == 'button-save-email') {
				$('#<?php echo _Q_VAR_ACTION;?>').val('booking_form_save_and_email');
			}
			else {
				$('#<?php echo _Q_VAR_ACTION;?>').val('booking_form_save');
			}

			let validationError = false;
			const validationErrorMessage = [];

			// Form fields
			const bookingDate = $("#booking_date").val().trim();
			const startTime = $("#start_time").val().trim();
			const endTime = $("#end_time").val().trim();
			const chamber = $("#chamber").val().trim();
			const testerName = $("#tester_name").val().trim();
			const phoneNumber = $("#phone_number").val().trim();
			const adminComment = $("#admin_comment").val().trim();

			// Regex patterns
			const dateRegex = /^\d{2}\/\d{2}\/\d{4}$/; // MM/DD/YYYY format
			const timeRegex = /^(8|9|1[0-9]|20)$/; // Allows numbers 8 to 20
			const nameRegex = /^[a-zA-Z]+([ '-][a-zA-Z]+)*$/; // Name with alphabets, spaces, hyphens, and apostrophes
			const phoneRegex = /^\d{10}$/; // 10-digit phone number
			const commentRegex = /^(?!.*<.*>)[a-zA-Z0-9!"#$%&'()*+,\-./:;<=>?@[\\\]^_`{|}~\s]*$/; // Alphanumeric, spaces, and punctuations but no HTML tags

			// Helper function to check required fields
			const checkRequired = (field, fieldName) => {
				if (!field) {
					validationError = true;
					validationErrorMessage.push(`${fieldName} is required.`);
					return false;
				}
				return true;
			};

			// Booking date validation
			if (checkRequired(bookingDate, "Booking date") && !dateRegex.test(bookingDate)) {
				validationError = true;
				validationErrorMessage.push("Invalid booking date. Format must be MM/DD/YYYY.");
			}

			// Start time validation (between 8 and 20)
			if (checkRequired(startTime, "Start time") && !timeRegex.test(startTime)) {
				validationError = true;
				validationErrorMessage.push("Invalid start time. Must be a number between 8 and 20.");
			}

			// End time validation (between 8 and 20)
			if (checkRequired(endTime, "End time") && !timeRegex.test(endTime)) {
				validationError = true;
				validationErrorMessage.push("Invalid end time. Must be a number between 8 and 20.");
			}

			// Chamber validation
			if (checkRequired(chamber, "Chamber") && !/^\d+$/.test(chamber)) {
				validationError = true;
				validationErrorMessage.push("Invalid chamber. Must be an integer.");
			}

			// Tester name validation
			if (testerName && !nameRegex.test(testerName)) {
				validationError = true;
				validationErrorMessage.push("Invalid tester name. Only alphabets, spaces, hyphens, and apostrophes are allowed.");
			}

			// Phone number validation
			if (phoneNumber && !phoneRegex.test(phoneNumber)) {
				validationError = true;
				validationErrorMessage.push("Invalid phone number. Must be exactly 10 digits.");
			}

			// Admin comment validation
			if (adminComment && !commentRegex.test(adminComment)) {
				validationError = true;
				validationErrorMessage.push("Invalid admin comment. Only alphabets, numbers, spaces, punctuation are allowed. HTML tags are not permitted.");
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

//------------------------------------------------
//	Function to Validating the email address
//	@param emailAddress
//	@return true if it's a valid email address
//------------------------------------------------
function isValidEmailAddress(emailAddress) {
    var pattern = new RegExp(/^((([a-z]|\d|[!#\$%&'\*\+\-\/=\?\^_`{\|}~]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])+(\.([a-z]|\d|[!#\$%&'\*\+\-\/=\?\^_`{\|}~]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])+)*)|((\x22)((((\x20|\x09)*(\x0d\x0a))?(\x20|\x09)+)?(([\x01-\x08\x0b\x0c\x0e-\x1f\x7f]|\x21|[\x23-\x5b]|[\x5d-\x7e]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])|(\\([\x01-\x09\x0b\x0c\x0d-\x7f]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF]))))*(((\x20|\x09)*(\x0d\x0a))?(\x20|\x09)+)?(\x22)))@((([a-z]|\d|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])|(([a-z]|\d|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])([a-z]|\d|-|\.|_|~|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])*([a-z]|\d|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])))\.)+(([a-z]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])|(([a-z]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])([a-z]|\d|-|\.|_|~|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])*([a-z]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])))\.?$/i);
    return pattern.test(emailAddress);
};

//------------------------------------------------
//	Function to check if a string contains spaces
//	@param target string "s"
//	@return true if the string contains spaces.
//------------------------------------------------
function containSpaces(s) {
    return s.indexOf(' ') >= 0;
};

</script>