<?php
/**
* @version $Id:
* @package 
* @subpackage	Templates
*/
global $data_selected_iccids,$data_sim_types,$data_users;
global $dropdown;
global $message;
global $data_sim_assignment;

#
template_load( 'header' );
?>
			<!-- BREADCRUMB AND MESSAGES -->
			<div class="breadcrumb-wrapper">
				<div class="container-fluid p-3">
					<nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
						<ol class="breadcrumb m-0 ps-3">
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('index',array('do'=>'main'));?>"><?php echo string_get_word('Home');?></a></li>
							<li class="breadcrumb-item"><?php echo string_get_word('Admin Panel');?></li>
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('system',array('do'=>'main'));?>">System Tables</a></li>
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('system',array('do'=>'sim_assignments'));?>">SIM Assignments</a></li>
							<li class="breadcrumb-item active" aria-current="page">Edit Group SIMs</li>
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
					<?php echo html_input_hiddens( array( _Q_VAR_ID =>$data_selected_iccids ) );?>
					<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'sim_assignment_edit_group_form_save') );?>
					<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
					<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />	
					<!--BUTTONS-->
					<div class="p-3">
						<button class="btn btn-primary validate" name="button-save" id="button-save" type="submit" value="submit">Save</button>
						<a href="<?php echo http_get_link('system',array('do'=>'sim_assignments'));?>" class="btn btn-secondary" type="button">Cancel</a>
					</div>
					<!--BUTTONS ENDS-->		

					<!--FORM BODY-->
					<div class="container-fluid">
						<div class="row">
							<div class="col">
								<div class="card text-dark bg-light">
									<div class="card-header">
										<span style='font-weight: bold;'>SIM Assignment Details</span>
									</div>
									<div class="container-fluid pt-3 card-body">
										<div class="row">
											<div class="col">
												<div class="mb-3">
													<label for="sim_status" class="col-form-label">List of ICCIDs:</label>
													
													<input type='hidden' name="iccid_list" id="iccid_list" value="<?php echo htmlspecialchars(implode(",",$data_selected_iccids), ENT_QUOTES, 'UTF-8');?>"/>
													<ul class="list-group" id="iccid_list_container">
													<?php
														foreach($data_selected_iccids AS $_iccid) {
															echo '<li class="list-group-item iccid_ui_item" id="iccid_list_item-'.$_iccid.'">'.$_iccid.' <button type="button" id="remove_iccid_btn-'.$_iccid.'" class="btn btn-light btn-sm float-end remove_iccid_btn" style="padding: 0;"><i class="bi-trash text-danger" ></i></button></li>';
														}
													?>
													</ul>
												</div>
												<div class="mb-3">
													<label for="iccid" class="col-form-label">													
														<button type="button" class="btn btn btn-sm btn-outline-secondary py-0" id="add_iccid_btn">Add ICCID</button>
													</label>
													
													
													<input type="text" class="form-control" name="iccid" id="iccid" value="" alt="Please provide the <b>ICCID</b>.">
													<div id="iccidHelp" class="form-text"></div>
												</div>
											</div>
											<div class="col">
												<div class="mb-3">
													<label for="sim_status" class="col-form-label">Status</label>
													<select id="sim_status" name="sim_status" class="form-select" aria-label="">
														<option value="">---</option>
														<option value="active" >Active</option>
														<option value="cancelled">Cancelled</option>
														<option value="not activated" >Not Activated</option>
														<option value="storage" >Storage</option>
														<option value="suspended" >Suspended</option>
													</select>
													<div id="sim_StatusHelp" class="form-text"></div>									
												</div>	
												<div class="mb-3">
													<label for="given_out" class="col-form-label">Date Given Out</label>					
													
													<input autocomplete="off" type="text" class="form-control" id="given_out" name="given_out" placeholder="mm/dd/yyyy" value="">
													<div id="given_outHelp" class="form-text"></div>									
												</div>
												<div class="mb-3">
													<label for="expire_date" class="col-form-label">Expire Date</label>					
													
													<input autocomplete="off" type="text" class="form-control" id="expire_date" name="expire_date" placeholder="mm/dd/yyyy" value="">
													<div id="expire_dateHelp" class="form-text"></div>									
												</div>
												<div class="mb-3">
													<label for="requestor" class="col-form-label">Requestor</label>						
													<input type="text" class="form-control" name="requestor" id="requestor" value="" alt="Please provide the <b>Requestor</b>.">
													<div id="requestorHelp" class="form-text"></div>									
												</div>
												<div class="mb-3">	
													<label for="current_sim_user" class="col-form-label">Current User</label>
													<select id="current_sim_user" name="current_sim_user" class="form-select" aria-label="">
														<option value="">---</option>
														<?php 
														foreach($data_users AS $_user_id => $_user_data) {?>								
															<option value="<?php echo $_user_id;?>" <?php echo ($data_sim_assignment['current_sim_user']==$_user_id?'selected':'');?>><?php echo $_user_data['fullname'];?></option>
														<?php }?>
													</select>
													<div id="sim_typeHelp" class="form-text"></div>
												</div>	
												
											</div>
											<div class="col">
												<div class="mb-3">
													<label for="sim_category" class="col-form-label">SIM Category</label>
													<select id="sim_category" name="sim_category" class="form-select" aria-label="">
														<option value="">---</option>
														<option value="POSTPAID" >POSTPAID</option>
														<option value="Prepaid_MVNOs" >Prepaid_MVNOs</option>
														<option value="Jasper" >Jasper</option>
														<option value="Lab" >Lab</option>
													</select>
													<div id="sim_categoryHelp" class="form-text"></div>
												</div>
												<div class="mb-3">	
													<label for="sim_type" class="col-form-label">SIM Type</label>
													<select id="sim_type" name="sim_type" class="form-select" aria-label="">
														<option value="">---</option>
														<?php 
														foreach($data_sim_types AS $_sim_type_id => $_sim_type_data) {?>
															<option value="<?php echo $_sim_type_id;?>" ><?php echo $_sim_type_data['sim_type_name'];?></option>
														<?php }?>
													</select>
													<div id="sim_typeHelp" class="form-text"></div>
												</div>
												<div class="mb-3">
													<label for="current_rate" class="col-form-label">Current Rate</label>
													<input type="current_rate" class="form-control" id="current_rate" name="current_rate" placeholder="" value="" >
												</div>
												<div class="mb-3">
													<label for="ban" class="col-form-label">BAN</label>									
													<input type="text" class="form-control" name="ban" id="ban" value="" alt="Please provide the <b>BAN</b>.">
													<div id="banHelp" class="form-text"></div>									
												</div>
												<div class="mb-3">
													<label for="vip" class="col-form-label">VIP</label>
													<select id="vip" name="vip" class="form-select" aria-label="">
														<option value="">---</option>
														<option value="0">No</option>
														<option value="1">Yes</option>
													</select>
													<div id="vipHelp" class="form-text"></div>
												</div>	
											</div>
											<div class="col">
												<div class="mb-3">
													<label for="int_calling" class="col-form-label">Int Calling</label>
													<select id="int_calling" name="int_calling" class="form-select" aria-label="">
														<option value="">---</option>
														<option value="0" >No</option>
														<option value="1" >Yes</option>
													</select>
													<div id="int_callingHelp" class="form-text"></div>
												</div>
												<div class="mb-3">
													<label for="int_voice_roam" class="col-form-label">Int Voice Roam</label>
													<select id="int_voice_roam" name="int_voice_roam" class="form-select" aria-label="">
														<option value="">---</option>
														<option value="0" >No</option>
														<option value="1" >Yes</option>
													</select>
													<div id="int_voice_roamHelp" class="form-text"></div>
												</div>
												<div class="mb-3">
													<label for="int_data_roam" class="col-form-label">Int Data Roam</label>
													<select id="int_data_roam" name="int_data_roam" class="form-select" aria-label="">
														<option value="">---</option>
														<option value="0" >No</option>
														<option value="1" >Yes</option>
													</select>
													<div id="int_data_roamHelp" class="form-text"></div>
												</div>
												<div class="mb-3">
													<label for="5g" class="col-form-label">5G</label>
													<select id="5g" name="5g" class="form-select" aria-label="">
														<option value="">---</option>
														<option value="0" >No</option>
														<option value="1" >Yes</option>
													</select>
													<div id="5gHelp" class="form-text"></div>
												</div>
											</div>
										</div>
										<div class="row">
											<div class="col">
												<div class="container-fluid p-0">
													<div class="row">
														<label for="project" class="col-2">Project:</label>
														<div class="col-10"><textarea class="form-control" id="project" name="project" rows="1"></textarea></div>
													</div>
												</div>
											</div>
										</div>
										<div class="row">
											<div class="col">
												<div class="container-fluid p-0 pt-3">
													<div class="row">
														<label for="description" class="col-2">Description:</label>
														<div class="col-10"><textarea class="form-control" id="description" name="description" rows="3"></textarea></div>
													</div>
												</div>
											</div>
										</div>
										<div class="row">
											<div class="col">
												<div class="container-fluid p-0 pt-3">
													<div class="row">
														<label for="misc_mod" class="col-2">Misc Mod:</label>
														<div class="col-10"><textarea class="form-control" id="misc_mod" name="misc_mod" rows="1"></textarea></div>
													</div>
												</div>
											</div>
										</div>
										<div class="row">
											<div class="col">
												<div class="container-fluid p-0 pt-3">
													<div class="row">
														<label for="admin_comment" class="col-2">Admin Comment:</label>
														<div class="col-10"><textarea class="form-control" id="admin_comment" name="admin_comment" rows="3"></textarea></div>
													</div>
												</div>
											</div>
										</div>
									</div>
									
								
									
								</div>
							</div>
						</div>
						
					</div>
					<!--FORM BODY END-->
					</form>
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
			<?php template_load( 'footer' ); ?>
			
			<!-- PLUGIN FOR DATEPICKER-->
			<script src="<?php echo template_get();?>/js/bootstrap-datepicker.min.js"></script>
			<link href="<?php echo template_get();?>/css/bootstrap-datepicker.min.css" rel="stylesheet">
			<!--PLUGIN FOR DATEPICKER END-->
			
	<script type="text/javascript">		
	$(document).ready(function(){
		
	//disable ENTER button
	$('#form-create').on('keypress', function(e) {
		var keyCode = e.keyCode || e.which;

		if (keyCode === 13) { 
			e.preventDefault();
			
			var inputs =   $(e.target).parents("form").eq(0).find(":input:visible"),
			idx = inputs.index(e.target);
			if (idx != inputs.length - 1) {
				inputs[idx + 1].focus();
			}
			
			
			return false;
		}
	});

	//initialize datepicker plugin
	$('#given_out').datepicker({
		autoclose: true,
		todayHighlight: true
	});
	
	$('#expire_date').datepicker({
		autoclose: true,
		todayHighlight: true
	});
	
	$(function() {		

		//button add iccid to list
		$('#add_iccid_btn').click(function() {			
			var ul = $('#iccid_list_container');
			var candidate = $('#iccid');
			var iccid_list = $('#iccid_list').val();
			var iccid_list_arr = iccid_list.split(",");
			
			//do we have any value in the textbox?
			if (candidate.val().trim() != '') {
			
				//do we already have the item in list? remove before appending
				var item = $('#iccid_list_item-'+candidate.val());
				if (item != null) {
					//remove UI item
					item.remove();
					
					//remove hidden iccid_list item
					var index = iccid_list_arr.indexOf(candidate.val());
					if (index !== -1) {
						iccid_list_arr.splice(index, 1);
					}
				}
			
				//add item on UI
				ul.append('<li class="list-group-item iccid_ui_item" id="iccid_list_item-'+ candidate.val()+'">'+candidate.val()+' <button type="button" id="remove_iccid_btn-'+ candidate.val()+'" class="btn btn-light btn-sm float-end remove_iccid_btn" style="padding: 0;"><i class="bi-trash text-danger" ></i></button></li>');
			
				//add item in hidden iccid_list
				iccid_list_arr.push(candidate.val().trim());
			
				//clean up array
				var filtered = iccid_list_arr.filter(function (el) {
				  return el != null && el != "";
				});
				//replace hidden iccid_list
				$('#iccid_list').val(filtered.join(","))
			}
			
			//clear iccid input field
			$('#iccid').val('');
			
			return false;
		});
		
		//button remove iccid from list
		$(document).on('click','.remove_iccid_btn', function() {					
			var idArr = $(this).attr('id').split("-");
			var iccid_list = $('#iccid_list').val();
			var iccid_list_arr = iccid_list.split(",");
			
			//remove iccid list hidden item
			iccid_list_arr.splice(iccid_list_arr.indexOf(idArr[1]),1);
			//replace hidden iccid_list
			$('#iccid_list').val(iccid_list_arr.join(","))
			
			//remove item on UI
			$('#iccid_list_item-'+idArr[1]).remove();
		});	

		//-----------------------------------------
		// Cancel button
		//-----------------------------------------
		$('#button-cancel').click(function( e ) {			
			$('#<?php echo _Q_VAR_ACTION;?>').val('sim_assignments');
			$('#form-create').submit();
		});
		
		//-----------------------------------------
		// Validate data
		//-----------------------------------------
		$('.validate').click(function(e) { 
			e.preventDefault();
			var _pass = true;
			$('#<?php echo _Q_VAR_TASK;?>').val('submit');
			$('#<?php echo _Q_VAR_ACTION;?>').val('sim_assignment_edit_group_form_save');
			
			//------------------------------------------------------------
			// Validate required fields only if no data is in the field 
			// and if the field is visible.
			//------------------------------------------------------------			
			$(".required").each(function (i,obj) {				
				if( $(this).val() == '' && $(this).is(':visible') ) {
					var item = this;
					//replace dynamic modal body text and show modal
					$('#dynamicModal-body').html($(this).attr('alt'));
					$('#dynamicModal').modal('show');

					_pass = false;
					return false;
				}
			});	
			
			let validationError = false; // To track if any validation fails
			let validationErrorMessage = []; // Array to store error messages
			
			// Fetch field values
			const valueCurrentRate = $("#current_rate").val();
			const valueRequestor = $("#requestor").val();
			const valueBan = $("#ban").val();
			const valueProject = $("#project").val();
			const valueDescription = $("#description").val();
			const valueMiscMod = $("#misc_mod").val();
			const valueAdminComment = $("#admin_comment").val();
			
			// current_rate - Alphanumeric and slash
			if (valueCurrentRate && !/^[/ a-zA-Z0-9]+$/.test(valueCurrentRate)) {
				validationError = true;
				validationErrorMessage.push("Current Rate can only be alphanumeric and slash (/).");
			}

			// requestor - Alphabets and spaces only
			if (valueRequestor && !/^[' a-zA-Z]+$/.test(valueRequestor)) {
				validationError = true;
				validationErrorMessage.push("Requestor can only contain alphabets, apostrophes (') and spaces.");
			}
			
			// Ban - Only numbers
			if (valueBan && !/^\d+$/.test(valueBan)) {
				validationError = true;
				validationErrorMessage.push("BAN can only contain numbers.");
			}
			
			// project, description, misc_mod, admin_comment - No <script> tags
			const noScriptTagRegex = /<script.*?>/i;
			if (valueProject && noScriptTagRegex.test(valueProject)) {
				validationError = true;
				validationErrorMessage.push("Project cannot contain script tags.");
			}
			if (valueDescription && noScriptTagRegex.test(valueDescription)) {
				validationError = true;
				validationErrorMessage.push("Description cannot contain script tags.");
			}
			if (valueMiscMod && noScriptTagRegex.test(valueMiscMod)) {
				validationError = true;
				validationErrorMessage.push("Misc Mod cannot contain script tags.");
			}
			if (valueAdminComment && noScriptTagRegex.test(valueAdminComment)) {
				validationError = true;
				validationErrorMessage.push("Admin Comment cannot contain script tags.");
			}
			
			// If any validation fails, show an alert with errors
			if (validationError) {
				const errorHtml = `
					<ol>
							${validationErrorMessage.map((error) => `<li>${error}</li>`).join('')}
					</ol>
				`;

				$('#dynamicModal-body').html(errorHtml);
				$('#dynamicModal').modal('show');
				return false;
			} else {
				// If no validation errors, continue
				
				//Final check on ICCID
				if (_pass) {
					//do we have at least 1 iccid?
					if ($('#iccid_list').val()=='' & $('#iccid').val()=='') {
						//replace dynamic modal body text and show modal
						$('#dynamicModal-body').html('Please provide at least 1 ICCID');
						$('#dynamicModal').modal('show');
						
						_pass = false;
						return false;
					}
					
					$('#form-create').submit();	
				}
				else {
					return false;
				}
			}			
		});	//End validation
	});
});

</script>