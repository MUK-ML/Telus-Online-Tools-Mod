<?php
/**
* @version $Id:
* @package 
* @subpackage	Templates
*/
global $data_project,$data_tabs;
global $data_users, $data_users_references;
global $dropdown;
global $data_sim_assignments;
$super_admin = ($_SESSION['U_GROUP_ID']==1?true:false);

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
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('users',array('do'=>'main'));?>"><?php echo string_get_word('Users');?></a></li>
							<li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($data_users['fullname'], ENT_QUOTES, 'UTF-8');?></a></li>
						</ol>
					</nav>
					
					<?php  if( $message ){ ?>
					<div class="alert alert-warning">
						<a class="close" data-dismiss="alert" href="#">x</a>
						<h4 class="alert-heading"><?php echo string_get_word('System Message');?></h4>
						<?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');?>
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
					<!--USER INFORMATION-->					
					<?php if ($data_users['user_id'] != null) {?>
						<div class="bd-callout">
							<div class="container-fluid">
								<strong><?php echo htmlspecialchars($data_users['fullname'], ENT_QUOTES, 'UTF-8'); ?></strong>
								<i class="bi-grip-vertical"></i>
								<strong><?php echo string_get_word('Account Status');?></strong> : <?php echo (($data_users['enabled']=='1')?"<font color='green'>Active</font>":"<font color='red'>Inactive</font>"); ?>
								<i class="bi-grip-vertical"></i>
								<strong><?php echo string_get_word('Last Login');?></strong> : <?php echo ($data_users['last_activity']==0?"<b><font color='red'>Never logged in</font></b>":"<font color='green'>".date_human_readable($data_users['last_activity'],"date_format_normal_time")."</font>"); ?>
							</div>
						</div>
					<?php } ?>
					<!--USER INFORMATION END-->
				
					<form class="form" name="form-create" id="form-create" action="<?php echo http_get_link('users',array());?>" method="post">
					<?php echo html_input_hiddens( array( _Q_VAR_ID =>(int)$data_users['user_id'] ) );?>
					<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'save') );?>
					<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
					<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
				
					<!--BUTTONS-->
					<div class="p-3">
						<button class="btn btn-primary validate" name="button-save" id="button-save" type="submit" value="submit"><?php echo string_get_word('Save');?></button>
						<button class="btn btn-secondary" name="button-cancel" id="button-cancel" type="submit" value="submit"><?php echo string_get_word('Cancel');?></button>
					</div>
					<!--BUTTONS ENDS-->		

					<!--FORM BODY-->
					<div class="container-fluid">
						<div class="row">
							<div class="col">
								<div class="mb-3">
									<label for="firstname" class="form-label"><?php echo string_get_word('First Name');?><em class="error">*</em></label>									
									<input type="text" class="form-control required" name="firstname" id="firstname" value="<?php echo htmlspecialchars($data_users['firstname'], ENT_QUOTES, 'UTF-8');?>" alt="<?php echo string_get_word('Please provide the <b>First Name</b>.');?>">
									<div id="firstnameHelp" class="form-text"></div>
								</div>
								
								<div class="mb-3">
									<label for="lastname" class="form-label"><?php echo string_get_word('Last Name');?><em class="error">*</em></label>									
									<input type="text" class="form-control required" name="lastname" id="lastname" value="<?php echo htmlspecialchars($data_users['lastname'], ENT_QUOTES, 'UTF-8');?>" alt="<?php echo string_get_word('Please provide the <b>Last Name</b>.');?>">
									<div id="lastnameHelp" class="form-text"></div>
								</div>
									
								<div class="mb-3">
									<label for="email" class="form-label"><?php echo string_get_word('Email');?><em class="error">*</em></label>									
									<input type="email" class="form-control required" name="email" id="email" value="<?php echo htmlspecialchars($data_users['email'], ENT_QUOTES, 'UTF-8');?>" alt="<?php echo string_get_word('Please provide the <b>Email</b>.');?>">
									<div id="emailHelp" class="form-text"></div>
								</div>
								
								<div class="mb-3">
									<label for="enabled" class="form-label"><?php echo string_get_word('Account Enabled');?><em class="error">*</em></label>									
									<select id="enabled" name="enabled" class="form-select required" alt="<?php echo string_get_word('Please choose an option for <b>Account Status</b>.');?>" >
										<?php foreach( $dropdown['yes_no'] as $_id => $_data ) {?>
											<option value="<?php echo $_id;?>"<?php echo ( ($_id==$data_users['enabled'])?'selected':'');?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
										<?php }?>							
									</select>
									<div id="enabledHelp" class="form-text"></div>
								</div>
							</div>
							
							<div class="col-md">								
								<div class="mb-3">
									<label for="group" class="form-label"><?php echo string_get_word('Group');?><em class="error">*</em></label>
									<select id="group" name="group" class="form-select required" alt="<?php echo string_get_word('Please select a <b>Group</b>.');?>" >
										<option value=""><?php echo string_get_word('Select from the list');?></option>
										<?php foreach( $dropdown['data_groups'] as $_id=>$_data ){
											#only allow super admin user to assign another account as super admin
											if ($_id!=1 OR ($_id==1 AND ($super_admin OR $data_users['group_id']==1))) {
										?>
												<option value="<?php echo $_id;?>" <?php echo ( ($_data['group_id']==$data_users['group_id'])?'selected':'' );?>><?php echo htmlspecialchars($_data['group_name'], ENT_QUOTES, 'UTF-8');?><?php echo string_get_word('system_white_space');?></option>
										<?php 
											}
										}?>
									</select>
									<div id="groupHelp" class="form-text"></div>
								</div>	
							</div>
							<div class="col bd-callout bd-callout-info">
								<div class="mb-3">
									<h4 id="preferences"><?php echo string_get_word('Special Permissions');?></h4>
								</div>
								<div class="">	
									<div class="mb-3">
										<label for="admin" class="form-label"><?php echo string_get_word('Admin Access');?><em class="error">*</em></label><br />
										<select id="admin" name="admin<?php echo (!$super_admin?'-disabled':'');?>" class="form-select required" alt="<?php echo string_get_word('Please choose an option for <b>Admin Access</b>.');?>" <?php echo ($super_admin?'':'disabled');?> >
											<?php foreach( $dropdown['yes_no'] as $_id=>$_data ){?>
											<option value="<?php echo $_id;?>" <?php echo (($_id==$data_users['admin_access'])?'selected':'' );?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
											<?php }?>							
										</select >
										
										<?php if (!$super_admin) { ?>
											<input type='hidden' name='admin' value='<?php echo $data_users['admin_access'];?>' />
										<?php } ?>
										
										<label for="admin_email" class="form-label">Receive Admin Email<em class="error">*</em></label><br />
										<select id="admin_email" name="admin_email<?php echo (!$super_admin?'-disabled':'');?>" class="form-select required" alt="<?php echo string_get_word('Please choose an option for <b>Receive Admin Email</b>.');?>" <?php echo ($super_admin?'':'disabled');?> >
											<?php foreach( $dropdown['yes_no'] as $_id=>$_data ){?>
											<option value="<?php echo $_id;?>" <?php echo (($_id==$data_users['admin_email'])?'selected':'' );?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
											<?php }?>							
										</select >
										
										<?php if (!$super_admin) { ?>
											<input type='hidden' name='admin_email' value='<?php echo $data_users['admin_email'];?>' />
										<?php } ?>
									</div>								
								</div>	
							</div>
						</div>
					<?php 
					#is this existing user?
					if ($data_users['user_id'] != '') { ?>
						<div class="row">
							<div class="col">
								<ul class="nav nav-tabs" id="myTab">
									<li class="nav-item pt-3">
										<div class="btn-group" role="group" aria-label="Button group with nested dropdown">
										  <div class="btn-group" role="group">
											<button id="btnGroupDrop1" type="button" class="btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
											  <span class="bi-list-check"></span>
											</button>
											<ul class="dropdown-menu" aria-labelledby="btnGroupDrop1" style="cursor: pointer;">
												<li><a class="dropdown-item" id='set_sim_cancelled'>Cancelled </a></li>
												<li><a class="dropdown-item" id='set_sim_suspended'>Suspended</a></li>
											</ul>
										  </div>
										</div>
									</li>
									<li class="nav-item">
										<a class="nav-link disabled fw-bold" href="#" tabindex="-1" aria-disabled="true"> SIM Assignments <span class="bi-grip-vertical"></span></a>
									</li>
									<li class="nav-item" >
										<a class="nav-link active" id="active_sim-tab" data-bs-toggle="tab" href="#active_sim" aria-controls="active_sim" aria-selected="false">Active</a>
									</li>
									<li class="nav-item" >
										<a class="nav-link" id="inactive_sim-tab" data-bs-toggle="tab" href="#inactive_sim" aria-controls="inactive_sim" aria-selected="false">Inactive</span></a>
									</li>									
								</ul>	
								<div class="tab-content" id="myTabContent">
									<div class="tab-pane fade show active" id="active_sim" role="tabpanel" aria-labelledby="active_sim-tab">
										<table class="table table-striped table-hover table-bordered align-middle">
											<thead>
												<tr>
													<th scope="col" width="20px">
														<input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" />
													</th>
													<th scope="col" width="100px">
														ICCID
													</th>
													<th scope="col" width="80px">
														MSISDN
													</th>
													<th scope="col" width="100px">
														IMSI
													</th>
													<th scope="col" width="100px" class="">
														Status
													</th>
													<th scope="col" width="110px" class="">
														Expire Date
													</th>
													<th scope="col" width="140px" class="">
														SIM Category
													</th>	
													<th scope="col" width="180px">
														Current User
													</th>
													<th scope="col" width="">
														Project
													</th>
													<th scope="col" width="110px" class="text-center">
														Actions
													</th>
												</tr>
											</thead>
											<tbody>	
												<?php
												/**
												* If we have sim assignments we show the summary					
												*/
												
												#get today's date
												$today = date("Y-m-d");
												$today = DateTime::createFromFormat('Y-m-d', $today);
												
												if( count((array)$data_sim_assignments) > 0 ){
													
													foreach( $data_sim_assignments as $_id => $_item )
													{					
													/**/
													/**/
														if ($_item['sim_status']!='active') {
															continue;
														}
														
														$_expire_date = DateTime::createFromFormat('Y-m-d', $_item['expire_date']);
														#did this SIM assignment expired already?
														if ($_expire_date <= $today) {
															$_expired_style = ' style="color: red;"';
														}
														else {
															$_expired_style = '';
														}
													?>								
														
														<tr class="">
															<td class="<?php echo $_class;?>" id=""><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['iccid'];?>" class="sel-all" value="<?php echo $_item['iccid'];?>" /></td>
															<td class="<?php echo $_class;?>" id=""><?php echo $_item['iccid'];?></td>
															<td class="<?php echo $_class;?>" id=""><?php echo $_item['msisdn'];?></td>
															<td class="<?php echo $_class;?>" id=""><?php echo $_item['imsi'];?></td>
															<td class="<?php echo $_class;?>" id=""><?php echo $_item['sim_status'];?></td>
															<td class="<?php echo $_class;?>" <?php echo $_expired_style;?> id=""><?php echo $_item['expire_date'];?></td>
															<td class="<?php echo $_class;?>" id=""><?php echo $_item['sim_category'];?></td>
															<td class="<?php echo $_class;?>" id=""><?php echo $_item['current_user_firstname'].' '.$_item['current_user_lastname'];?></td>
															<td class="<?php echo $_class;?>" id=""><?php echo $_item['project'];?></td>
															
															<td class="text-center <?php echo $_class;?>">								
																<div class=''>
																<div class="btn-group btn-group-sm">									  
																	<a href="<?php echo http_get_link('system',array('do'=>'sim_assignment_form','id'=>$_item['iccid']));?>" class="btn btn-primary"><i class="bi-gear bi-xs"></i>Edit</a>
																	<button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
																		<span class="visually-hidden">Toggle Dropdown</span>
																	</button>
																	<ul class="dropdown-menu">
																		<li>
																			<a href="<?php echo http_get_link('system',array('do'=>'sim_assignment_form','id'=>$_item['iccid']));?>" id="" class="dropdown-item dropdown-menu-end" rel="" title=""><i class="bi-gear"></i>Edit</a>
																		</li>
																	</ul>
																</div>
																</div>
															</td>
														</tr>						
														
														
													<?php 
													
													}#End For each sim assignment
												}else{					
													?>
													<tr class="" >
														<td class="text-center fw-bold" colspan="10"><?php echo string_get_word('No SIM Assignments found.');?></td>
													</tr>
													<?php
												}
												?>		
											</tbody>
										</table>
									</div>
									<div class="tab-pane fade" id="inactive_sim" role="tabpanel" aria-labelledby="inactive_sim-tab">
										<table class="table table-striped table-hover table-bordered align-middle">
											<thead>
												<tr>
													<th scope="col" width="20px">
														
													</th>
													<th scope="col" width="100px">
														ICCID
													</th>
													<th scope="col" width="80px">
														MSISDN
													</th>
													<th scope="col" width="100px">
														IMSI
													</th>
													<th scope="col" width="100px" class="">
														Status
													</th>					
													<th scope="col" width="140px" class="">
														SIM Category
													</th>	
													<th scope="col" width="180px">
														Current User
													</th>
													<th scope="col" width="">
														Project
													</th>
													<th scope="col" width="110px" class="text-center">
														Actions
													</th>
												</tr>
											</thead>
											<tbody>	
												<?php
												/**
												* If we have sim assignments we show the summary					
												*/
												if ( isset($data_sim_assignments)) {
													
													foreach( $data_sim_assignments as $_id => $_item )
													{					
													/**/
													/**/
														if ($_item['sim_status']=='active') {
															continue;
														}
													?>								
														<tr class="">
															<td class="<?php echo $_class;?>" id=""></td>
															<td class="<?php echo $_class;?>" id=""><?php echo $_item['iccid'];?></td>
															<td class="<?php echo $_class;?>" id=""><?php echo $_item['msisdn'];?></td>
															<td class="<?php echo $_class;?>" id=""><?php echo $_item['imsi'];?></td>
															<td class="<?php echo $_class;?>" id=""><?php echo $_item['sim_status'];?></td>
															<td class="<?php echo $_class;?>" id=""><?php echo $_item['sim_category'];?></td>
															<td class="<?php echo $_class;?>" id=""><?php echo $_item['current_user_firstname'].' '.$_item['current_user_lastname'];?></td>
															<td class="<?php echo $_class;?>" id=""><?php echo $_item['project'];?></td>
															
															<td class="text-center <?php echo $_class;?>">								
																<div class=''>
																<div class="btn-group btn-group-sm">									  
																	<a href="<?php echo http_get_link('system',array('do'=>'sim_assignment_form','id'=>$_item['iccid']));?>" class="btn btn-primary"><i class="bi-gear bi-xs"></i>Edit</a>
																	<button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
																		<span class="visually-hidden">Toggle Dropdown</span>
																	</button>
																	<ul class="dropdown-menu">
																		<li>
																			<a href="<?php echo http_get_link('system',array('do'=>'sim_assignment_form','id'=>$_item['iccid']));?>" id="" class="dropdown-item dropdown-menu-end" rel="" title=""><i class="bi-gear"></i>Edit</a>
																		</li>
																	</ul>
																</div>
																</div>
															</td>
														</tr>						
														
														
													<?php 
													
													}#End For each sim assignment
												}else{					
													?>
													<tr class="" >
														<td class="text-center fw-bold" colspan="10"><?php echo string_get_word('No SIM Assignments found.');?></td>
													</tr>
													<?php
												}
												?>		
											</tbody>
										</table>
									</div>
								</div>
							</div>
						</div>
					<?php }?>
					</div>
					<!--FORM BODY END-->
					</form>
				</div>
				<!--FLUID BODY CONTAINER END-->	
				
				<!--BULK ACTION FORM-->
				<form class="form" name="form-bulk_action" id="form-bulk_action" action="<?php echo http_get_link('system',array());?>" method="post">
					<?php echo html_input_hiddens( array( _Q_VAR_ID =>(int)$data_users['user_id'] ) );?>
					<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'sim_assignment_bulk_action_save') );?>
					<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
					<?php echo html_input_hiddens( array('bulk-action-type' =>'') );?>
					<?php echo html_input_hiddens( array('bulk-action-selections' =>'') );?>
					<?php echo html_input_hiddens( array('bulk-action-admin-comment' =>'') );?>
					<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />					
				</form>
				<!--BULK ACTION FORM END-->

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
				
				<div class="modal fade" tabindex="-1" id="bulkActionModal">
					<div class="modal-dialog">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">SIM Assignments - Bulk Action</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
							</div>
							<div class="modal-body" id="bulkActionModal-body">
								
							</div>
							<div class="modal-body">
								<label for='admin_comment' class="col-6">Admin Comment (optional):</label>
								<div class="col-12">
									<textarea class="form-control" id="bulk_action_admin_comment" rows="3"></textarea>
								</div>
							</div>
							<div class="modal-footer">
								<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
								<button type="button" id="bulk-action-proceed" class="btn btn-success">Proceed</button>
							</div>
						</div>
					</div>
				</div>
				<!--MODAL END-->
		  </div>
		  <!-- BODY CONTAINER END -->						
			<?php template_load( 'footer' );?>		
<script>

$(document).ready(function(){	
	//select all checkboxes trigger
	$('#sel-all-trigger').click(function() {
		var status = $(this).is(':checked');
		if (status == undefined) {
			status = false;
		}

		$('input:checkbox.sel-all').prop('checked',status);
	});
	
	//bulk actions
	//suspended
	$('#set_sim_suspended').click(function() {
		var iccid_arr = [];
		$('input:checkbox.sel-all:checked').each(function() {
		   iccid_arr.push(this.value);
		});
		
		//do we have selected SIM?  if yes, we show modal ask for comments and confirmation
		if (iccid_arr.length > 0) {
			//prepare hidden fields data
			$('#bulk-action-type').val('suspended');
			$('#bulk-action-selections').val(iccid_arr.join(','));
			
			//prepare data for modal UI
			var html_str = '';
			html_str += "<b><u>Selected SIMs:</u></b><br/>";
			$.each(iccid_arr,(function(key,value) {
				html_str += value+"<br/>";
			}));
			html_str += "<br/><b><u>Action:</u></b> Set all SIM status to <b>Suspended</b>.  Would you like to proceed?";
			
			$('#bulkActionModal-body').html(html_str);
			$('#bulkActionModal').modal('show');
		}
		else {
			//show modal message - please select 1 or more SIM assignments
			$('#dynamicModal-body').html("Please select 1 or more SIM assignments");
			$('#dynamicModal').modal('show');	
		}		
	});
	
	//cancelled
	$('#set_sim_cancelled').click(function() {
		var iccid_arr = [];
		$('input:checkbox.sel-all:checked').each(function() {
		   iccid_arr.push(this.value);
		});
		
		//do we have selected SIM?  if yes, we show modal ask for comments and confirmation
		if (iccid_arr.length > 0) {
			//prepare hidden fields data
			$('#bulk-action-type').val('cancelled');
			$('#bulk-action-selections').val(iccid_arr.join(','));
			
			//prepare data for modal UI
			var html_str = '';
			html_str += "<b><u>Selected SIMs:</u></b><br/>";
			$.each(iccid_arr,(function(key,value) {
				html_str += value+"<br/>";
			}));
			html_str += "<br/><b><u>Action:</u></b> Set all SIM status to <b>Cancelled</b>.  Would you like to proceed?";
			
			$('#bulkActionModal-body').html(html_str);
			$('#bulkActionModal').modal('show');
		}
		else {
			//show modal message - please select 1 or more SIM assignments
			$('#dynamicModal-body').html("Please select 1 or more SIM assignments");
			$('#dynamicModal').modal('show');	
		}		
	});
	
	//bulk-action proceed button
	$('#bulk-action-proceed').click(function() {
		//save admin comment before saving the form
		$('#bulk-action-admin-comment').val($('#bulk_action_admin_comment').val());
		
		$('#form-bulk_action').submit();
	});
	
	$(function() {	
		//-----------------------------------------
		// Save button
		//-----------------------------------------
		$('.button-save').each(function() { 
			$(this).click(function( e ) {
				var _selection=false;
				$('#<?php echo _Q_VAR_TASK;?>').val('save');
				$('#form-create').submit();
				return false;
			});
		});
		
		//-----------------------------------------
		// Cancel button
		//-----------------------------------------
		$('#button-cancel').click(function( e ) {			
			$('#<?php echo _Q_VAR_ACTION;?>').val('main');
			$('#form-create').submit();
		});
		
		//-----------------------------------------
		// Validate data
		//-----------------------------------------
		$('.validate').click(function(e) { 
			e.preventDefault();
			var _pass = true;
			$('#<?php echo _Q_VAR_TASK;?>').val('submit');
			$('#<?php echo _Q_VAR_ACTION;?>').val('save');
			
			let validationError = false;
			const validationErrorMessage = [];

			// Form fields
			const firstName = $("#firstname").val().trim();
			const lastName = $("#lastname").val().trim();
			const emailAddress = $("#email").val().trim();
			const accountEnabled = $("#enabled").val().trim();
			const userGroup = $("#group").val().trim();
			const adminAccess = $("#admin").val().trim();
			const adminEmailAccess = $("#admin_email").val().trim();

			// Regex patterns
			const nameRegex = /^[a-zA-Z]+([ '-][a-zA-Z]+)*$/;
			const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

			// Helper function to check required fields
			const checkRequired = (field, fieldName) => {
				if (!field) {
					validationError = true;
					validationErrorMessage.push(`${fieldName} is required.`);
					return false;
				}
				return true;
			};

			// First name validation
			if (checkRequired(firstName, "First name") && !nameRegex.test(firstName)) {
				validationError = true;
				validationErrorMessage.push("Invalid first name. Only alphabets, spaces, hyphens, and apostrophes are allowed.");
			}

			// Last name validation
			if (checkRequired(lastName, "Last name") && !nameRegex.test(lastName)) {
				validationError = true;
				validationErrorMessage.push("Invalid last name. Only alphabets, spaces, hyphens, and apostrophes are allowed.");
			}

			// Optional fields

			// Email validation
			if (checkRequired(emailAddress, "Email address") && !emailRegex.test(emailAddress)) {
				validationError = true;
				validationErrorMessage.push("Invalid email address.");
			}

			// Account enabled validation
			if (checkRequired(accountEnabled, "Account enabled") && accountEnabled !== "0" && accountEnabled !== "1") {
				validationError = true;
				validationErrorMessage.push("Invalid value for account enabled. Must be 0 or 1.");
			}

			// User group validation
			if (checkRequired(userGroup, "User group") && !/^\d+$/.test(userGroup)) {
				validationError = true;
				validationErrorMessage.push("Invalid user group. Must be an integer.");
			}

			// Admin access validation
			if (checkRequired(adminAccess, "Admin access") && adminAccess !== "0" && adminAccess !== "1") {
				validationError = true;
				validationErrorMessage.push("Invalid value for admin access. Must be 0 or 1.");
			}

			// Admin email access validation
			if (checkRequired(adminEmailAccess, "Admin email access") && adminEmailAccess !== "0" && adminEmailAccess !== "1") {
				validationError = true;
				validationErrorMessage.push("Invalid value for admin email access. Must be 0 or 1.");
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