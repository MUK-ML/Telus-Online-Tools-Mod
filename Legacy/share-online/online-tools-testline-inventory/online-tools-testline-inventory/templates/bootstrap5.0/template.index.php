<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $preferences,$Session,$tab_memory;
global $data_users;
global $data_user_inventory,$data_admin_action,$data_sim_expiry_range;
global $message;
global $data_hours;

template_load( 'header' );
?>   		

			<!-- BREADCRUMB AND MESSAGES -->
			<div class="breadcrumb-wrapper">
				<div class="container-fluid p-3">
					<nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
						<ol class="breadcrumb m-0 ps-3">
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('index',array('do'=>'main'));?>">Home</a></li>
							<li class="breadcrumb-item"><?php echo string_get_word('Dashboard');?></li>
						</ol>
					</nav>

					<?php  if( $message ){ ?>
					<div class="alert alert-warning alert-dismissible fade show" role="alert">
						<h6 class="alert-heading"><?php echo string_get_word('System Message');?></h6>
						<?php echo $message;?>
						<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
					</div>
					<?php }?>			
				</div>					
			</div>	
			<!-- END BREADCRUMB AND MESSAGES -->
			
			<div class="py-0">
				<div class="container-fluid">					
					<div class="row">					
						<div class="col" >
							<div class="container-fluid p-0" style="width: 900px;" id="">
								<ul class="nav nav-tabs" id="myTab">
									<li class="nav-item">
										<a class="nav-link disabled fw-bold" href="#" tabindex="-1" aria-disabled="true"> Overview <span class="bi-grip-vertical"></span></a>
									</li>
									<!--
									<li class="nav-item" >
										<a class="nav-link " id="new_request-tab" data-bs-toggle="tab" href="#new_request" aria-controls="new_request" aria-selected="true">New Request</a>
									</li>
									-->
									<li class="nav-item" >
										<a class="nav-link active" id="user_inventory-tab" data-bs-toggle="tab" href="#user_inventory" aria-controls="user_inventory" aria-selected="false">My Inventory</a>
									</li>
									<?php if ($preferences['admin_access']==1 OR $preferences['group_preferences']['admin_access']==1) { ?>
									<li class="nav-item" >
										<a class="nav-link" id="admin_pending_action-tab" data-bs-toggle="tab" href="#admin_pending_action" aria-controls="admin_pending_action" aria-selected="false">Admin (Pending Action) <span class="badge bg-primary rounded-pill"><?php echo count($data_admin_action);?></span></a>
									</li>
									<?php } ?>
								</ul>							
								<div class="tab-content" id="myTabContent">
									<div class="tab-pane fade show active" id="user_inventory" role="tabpanel" aria-labelledby="user_inventory-tab">
										<div class="container-fluid px-0 py-0 " style="width: 900px;height: 700px; overflow-y: scroll;">
											<div class="row bd-example border-top-0">
												<div class="col">					
													<?php echo $data_user_inventory['active']['html_table']; ?>
												</div>
											</div>
										</div>
									</div>
									<?php if ($preferences['admin_access']==1 OR $preferences['group_preferences']['admin_access']==1) { ?>
									<div class="tab-pane fade" id="admin_pending_action" role="tabpanel" aria-labelledby="admin_pending_action-tab">
										<div class="container-fluid px-0 py-0 " style="width: 900px; height: 700px; overflow-y: scroll;" >
											<div class="row bd-example border-top-0">
												<div class="col">
													<div class="accordion" id="accordionAdminAction">
														
													<?php 
														#users without valid email address
														if (isset($data_admin_action['invalid_email']) AND count($data_admin_action['invalid_email']) > 0) {
													?>
															<div class="accordion-item">
																<h2 class="accordion-header" id="invalid_email_header">
																  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_invalid_email" aria-expanded="false" aria-controls="collapse_invalid_email">
																	<span class="badge bg-primary rounded-pill"><?php echo count($data_admin_action['invalid_email']);?></span>&nbsp;
																	Active users with Invalid Email Address in User Group with SIM Expiry Alert
																  </button>
																</h2>
																<div id="collapse_invalid_email" class="accordion-collapse collapse" aria-labelledby="invalid_email_header" data-bs-parent="#accordionAdminAction">
																	<div class="accordion-body">
																		<table class="table table=striped">
																			<thead>
																				<th>User</th>
																				<th>Email</th>
																				<th>User Group</th>
																			</thead>
																			<tbody>
													<?php
														
															foreach($data_admin_action['invalid_email'] AS $_uid => $_uData) {
															#build a table to display all users row with invalid email address
													?>
																			<tr>
																			
																			
																				<td>
																					<a class="" href="<?php echo http_get_link('users',array('do'=>'form','id'=>$_uData['user_id']));?>" id="" rel="" title="">	<?php echo htmlspecialchars($_uData['fullname'], ENT_QUOTES, 'UTF-8');?>
																					</a>
																				</td>
																				<td><?php echo htmlspecialchars($_uData['email'], ENT_QUOTES, 'UTF-8');?></td>
																				<td><?php echo $_uData['user_group_name'];?></td>
																			</tr>
													<?php
															}
													?>
																			</tbody>
																		</table>
																	</div>
																</div>
															</div>
													<?php
														}
													
														
														#users with SIM Expiry Alert that has sim lines without expiry date
														if (count($data_admin_action['active_sim_no_expiry_date']) > 0) {
													?>
															<div class="accordion-item">
																<h2 class="accordion-header" id="active_sim_no_expiry_date_header">
																  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_active_sim_no_expiry_date" aria-expanded="false" aria-controls="collapse_active_sim_no_expiry_date">
																	<span class="badge bg-primary rounded-pill"><?php echo count($data_admin_action['active_sim_no_expiry_date']);?></span>&nbsp;
																	Active SIM without expiry date, used by user with SIM Expiry Alert
																  </button>
																</h2>
																<div id="collapse_active_sim_no_expiry_date" class="accordion-collapse collapse" aria-labelledby="active_sim_no_expiry_date_header" data-bs-parent="#accordionAdminAction">
																	<div class="accordion-body">
																		<table class="table table=striped">
																			<thead>
																				<th>User</th>
																				<th># Active Sim without Expiry Date</th>
																			</thead>
																			<tbody>
													<?php
														
															foreach($data_admin_action['active_sim_no_expiry_date'] AS $_uid => $_uData) {
															#build a table to display all users with counter of active sim without expiry date
													?>
																			<tr>
																				<td>
																					<a class="link-dark" href="<?php echo http_get_link('system', array('do'=>'sim_assignments','filter'=>'true','filter-status'=>'active','filter-current_sim_user'=>$_uid,'filter-sim_category'=>'0'));?>"><?php echo $data_users[$_uid]['fullname'];?></a>
																				</td>
																				<td><?php echo count($_uData);?></td>
																			</tr>
													<?php
															}
													?>
																			</tbody>
																		</table>
																	</div>
																</div>
															</div>
													<?php
														}
														
														#users with one or more SIM expire within system expiry alert time
														if (count($data_admin_action['user_sim_expiring_range']) > 0) {
													?>
															<div class="accordion-item">
																<h2 class="accordion-header" id="active_sim_in_expiring_range">
																  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_active_sim_in_expiring_range" aria-expanded="false" aria-controls="collapse_active_sim_in_expiring_range">
																	<span class="badge bg-warning rounded-pill"><?php echo count($data_admin_action['user_sim_expiring_range']);?></span>&nbsp;
																	SIMs expiring in <?php echo $data_sim_expiry_range; ?> days, used by user with SIM Expiry Alert
																  </button>
																</h2>
																<div id="collapse_active_sim_in_expiring_range" class="accordion-collapse collapse" aria-labelledby="active_sim_in_expiring_range_header" data-bs-parent="#accordionAdminAction">
																	<div class="accordion-body">
																		<table class="table table=striped">
																			<thead>
																				<th>User</th>
																				<th># Active SIM expire in <?php echo $data_sim_expiry_range; ?> days</th>
																				<th>Closest Expire Date</th>
																			</thead>
																			<tbody>
													<?php
														
															foreach($data_admin_action['user_sim_expiring_range'] AS $_uid => $_uData) {
															#build a table to display all users with counter of active sim in expiring range
													?>
																			<tr>
																				<td>
																					<a class="link-dark" href="<?php echo http_get_link('system', array('do'=>'sim_assignments','filter'=>'true','filter-status'=>'active','filter-current_sim_user'=>$_uid,'filter-sim_category'=>'0','order'=>'11'));?>"><?php echo $data_users[$_uid]['fullname'];?></a>
																				</td>
																				<td><?php echo $_uData['num_of_sim_in_expiring_range'];?></td>
																				<td><?php echo $_uData['closest_expiry_date'];?></td>
																			</tr>
													<?php
															}
													?>
																			</tbody>
																		</table>
																	</div>
																</div>
															</div>
													<?php
														}
														
														#users with one or more SIM expired
														if (count($data_admin_action['user_sim_expired']) > 0) {
													?>
															<div class="accordion-item">
																<h2 class="accordion-header" id="active_sim_in_expiring_range">
																  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_active_sim_expired" aria-expanded="false" aria-controls="collapse_active_sim_expired">
																	<span class="badge bg-danger rounded-pill"><?php echo count($data_admin_action['user_sim_expired']);?></span>&nbsp;
																	SIMs Expired, used by user with SIM Expiry Alert
																  </button>
																</h2>
																<div id="collapse_active_sim_expired" class="accordion-collapse collapse" aria-labelledby="active_sim_expired_header" data-bs-parent="#accordionAdminAction">
																	<div class="accordion-body">
																		<table class="table table=striped">
																			<thead>
																				<th>User</th>
																				<th># Active SIM Expired</th>
																				<th>Closest Expire Date</th>
																			</thead>
																			<tbody>
													<?php
														
															foreach($data_admin_action['user_sim_expired'] AS $_uid => $_uData) {
															#build a table to display all users with counter of active sim expired
													?>
																			<tr>
																				<td>
																					<a class="link-dark" href="<?php echo http_get_link('system', array('do'=>'sim_assignments','filter'=>'true','filter-status'=>'active','filter-current_sim_user'=>$_uid,'filter-sim_category'=>'0','order'=>'11'));?>"><?php echo $data_users[$_uid]['fullname'];?></a>
																				</td>
																				<td><?php echo $_uData['num_of_sim_expired'];?></td>
																				<td><?php echo $_uData['oldest_expiry_date'];?></td>
																			</tr>
													<?php
															}
													?>
																			</tbody>
																		</table>
																	</div>
																</div>
															</div>
													<?php
														}
													?>
													</div>
												</div>
											</div>
										</div>
									</div>
									<?php } ?>
								</div>								
							</div>
						</div>
					</div>
				</div>
			</div>
			
			<!--MODAL-->
				<div class="modal fade" id="no-bookings-found" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="no-bookings-found" aria-hidden="true">
					<div class="modal-dialog">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title" id="staticBackdropLabel"><?php echo string_get_word('Submit Booking Request');?></h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
							</div>
							<div class="modal-body">
								<?php echo string_get_word('Please create at least one booking before submitting booking request.');?>
							</div>
							<div class="modal-footer">
								<button type="button" id="missing-username-close-btn" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo string_get_word('Close');?></button>
							</div>
						</div>
					</div>
				</div>		
				<div class="modal fade" id="booking-form-validation" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="booking-form-validation" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="no-bookings-found" aria-hidden="true">
					<div class="modal-dialog">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title" id="staticBackdropLabel"><?php echo string_get_word('Booking Form');?></h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
							</div>
							<div class="modal-body" id="booking-form-validation-message">
							</div>
							<div class="modal-footer">
								<button type="button" id="missing-username-close-btn" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo string_get_word('Close');?></button>
							</div>
						</div>
					</div>
				</div>		
				
				<!-- Edit upcoming booking modal -->
				<div class="modal fade  " id="edit-upcoming-booking" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="edit-upcoming-bookingLabel" aria-hidden="true">
					<div class="modal-dialog modal-xl">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title" id="staticBackdropLabel">Edit Upcoming Booking</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
							</div>
							<div class="modal-body">
								<form class="form" name="form-create" id="edit_booking_form" action="<?php echo http_get_link('index',array());?>" method="post">
									<?php echo html_input_hiddens( array( _Q_VAR_ID =>$Session->user['U_USER_ID'] ) );?>
									<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'update_booking') );?>
									<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
									<?php echo html_input_hiddens( array('booking_id_edit' =>'') );?>
									<div class="container-fluid">
										<div class="row">
											<div class="col">					
												<div class="container-fluid p-0">
													 <div class="row">
														<label for="booking_date" class="col-4 col-form-label ">Date</label>
														<div class="col-8 ">
															<input autocomplete="off" type="text" class="form-control" id="booking_date_edit" name="booking_date_edit" placeholder="Person in chamber" readonly>
														</div>
														
														<label for="start_time_edit" class="col-4 col-form-label">Start</label>
														<div class="col-8">
															<select id="start_time_edit" name="start_time_edit" class="form-select form-select-sm" aria-label="">
																<?php 
																foreach($data_hours AS $_hour_num => $_hour_str) {?>
																	<option value="<?php echo $_hour_num;?>" ><?php echo $_hour_str;?></option>
																<?php }?>
															</select>
														</div>
														<label for="tester_name_edit" class="col-4 col-form-label">Tester</label>
														<div class="col-8">
															<input type="text" class="form-control" id="tester_name_edit" name="tester_name_edit" placeholder="Person in chamber">
														</div>
													</div>														 
												</div>
											</div>
											<div class="col">
												<div class="container-fluid p-0">
													<div class="row">
														<label for="chamber_edit" class="col-4 col-form-label">Chamber</label>
														<div class="col-8">
															<select id="chamber_edit" name="chamber_edit" class="form-select form-select-sm" aria-label="">
																<option value="1">1</option>
																<option value="2">2</option>
																<option value="3">3</option>
																<option value="4">4</option>
																<option value="5">5</option>
															</select>
														</div>
														
														<label for="end_time_edit" class="col-4 col-form-label">End</label>
														<div class="col-8">
															<select id="end_time_edit" name="end_time_edit" class="form-select form-select-sm" aria-label="">
																<?php 
																foreach($data_hours AS $_hour_num => $_hour_str) {
																	if ($_hour_num != 8) {
																	?>
																	<option value="<?php echo $_hour_num;?>" ><?php echo $_hour_str;?></option>
																	<?php }
																}?>
															</select>
														</div>
														<label for="phone_number_edit" class="col-4 col-form-label">Phone #</label>
														<div class="col-8">
															<input type="phone_number" class="form-control" id="phone_number_edit" name="phone_number_edit" placeholder="Tester phone #">
														</div>
													</div>
												</div>
											</div>
											<div class="col">
												<div class="container-fluid p-0">
													<div class="row">
														<label for="booked_by" class="col-4 col-form-label" >Booked By</label>
														<div class="col-8 col-form-label"  id="booked_by_edit">
															
														</div>													
													</div>
												</div>
											</div>

											<div class="col-12">
												<div class="container-fluid p-0">
													<label for="booking_comment_edit" class="form-label">Comment</label>
													<div>
														<textarea class="form-control" id="booking_comment_edit" name="booking_comment_edit" rows="3"></textarea>
													</div>
												</div>
											</div>
										</div>
									</div>
								</form>
							</div>
							<div class="modal-footer">
								<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
								<button id="edit-upcoming-booking-submit"  type="button" class="btn btn-success">Save</button>
							</div>
						</div>
					</div>
				</div>

				<!-- cancel upcoming booking modal -->
				<div class="modal fade  " id="cancel-upcoming-booking" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="cancel-upcoming-bookingLabel" aria-hidden="true">
					<div class="modal-dialog modal-xl">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title" id="staticBackdropLabel">Cancel Upcoming Booking</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
							</div>
							<div class="modal-body">
								<form class="form" name="form-create" id="cancel_booking_form" action="<?php echo http_get_link('index',array());?>" method="post">
									<?php echo html_input_hiddens( array( _Q_VAR_ID =>$Session->user['U_USER_ID'] ) );?>
									<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'cancel_booking') );?>
									<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
									<?php echo html_input_hiddens( array('booking_id_cancel' =>'') );?>
									<div class="container-fluid">
										<div class="row">
											<div class="col">					
												<div class="container-fluid p-0">
													 <div class="row">
														<label for="booking_date" class="col-4 col-form-label ">Date</label>
														<div class="col-8 col-form-label" id="booking_date_cancel">
														</div>
														
														<label for="start_time_cancel" class="col-4 col-form-label">Start</label>
														<div class="col-8 col-form-label" id="start_time_cancel">
														</div>
														<label for="tester_name_cancel" class="col-4 col-form-label">Tester</label>
														<div class="col-8 col-form-label" id="tester_name_cancel">
														</div>
													</div>														 
												</div>
											</div>
											<div class="col">
												<div class="container-fluid p-0">
													<div class="row">
														<label for="chamber_cancel" class="col-4 col-form-label">Chamber</label>
														<div class="col-8 col-form-label" id="chamber_cancel">
														</div>
														
														<label for="end_time_cancel" class="col-4 col-form-label">End</label>
														<div class="col-8 col-form-label" id="end_time_cancel">
														</div>
														<label for="phone_number_edit" class="col-4 col-form-label">Phone #</label>
														<div class="col-8 col-form-label" id="phone_number_cancel">
														</div>
													</div>
												</div>
											</div>
											<div class="col">
												<div class="container-fluid p-0">
													<div class="row">
														<label for="booked_by" class="col-4 col-form-label" >Booked By</label>
														<div class="col-8 col-form-label"  id="booked_by_cancel">
														</div>													
													</div>
												</div>
											</div>

											<div class="col-12">
												<div class="container-fluid p-0">
													<label for="booking_comment_cancel" class="form-label fw-bold">Please provide a comment <span class="text-danger">*</span></label>
													<div>
														<textarea class="form-control" id="booking_comment_cancel" name="booking_comment_cancel" rows="3"></textarea>
													</div>
												</div>
											</div>
										</div>
									</div>
								</form>
							</div>
							<div class="modal-footer">
								<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
								<button id="cancel-upcoming-booking-submit"  type="button" class="btn btn-danger">Cancel Booking</button>
							</div>
						</div>
					</div>
				</div>
			<!--MODAL END-->
					
			<?php template_load( 'footer' ); ?>
			
			<!-- PLUGIN FOR DATEPICKER-->
			<script src="<?php echo template_get();?>/js/bootstrap-datepicker.min.js"></script>
			<link href="<?php echo template_get();?>/css/bootstrap-datepicker.min.css" rel="stylesheet">
			<!--PLUGIN FOR DATEPICKER END-->
			
			<script type="text/javascript">
			$(document).ready(function(){
				

				
				
				//******INITIALIZE SCHEDULE VIEWER*************//
				//set calendar date to today's date
				var d = new Date();
				
				//initialize datepicker plugin
				$('#calendar_datepicker').datepicker({
					autoclose: true,
					todayHighlight: true
				});
				
				
				
				
				
		
				//*******************************************//
				
				//return the date of next day_in_week
				//day_in_week [int] 1 (Mon) - 7 (Sun)
				function nextWeekdayDate(date, day_in_week) {
				  var ret = new Date(date||new Date());
				  ret.setDate(ret.getDate() + (day_in_week - 1 - ret.getDay() + 7) % 7 + 1);
				  return ret;
				}
				
				//get date at 00:00:00
				function truncateDate(date) {
					return new Date(date.getFullYear(), date.getMonth(), date.getDate());
				}
											
				//function to format date into mm/dd/yyyy
				function formatDate(date) {
					var d = new Date(date),
						month = '' + (d.getMonth() + 1),
						day = '' + d.getDate(),
						year = d.getFullYear();

					if (month.length < 2) 
						month = '0' + month;
					if (day.length < 2) 
						day = '0' + day;

					return [month, day, year].join('/');
				}	
				
				
				
				//submit update booking form
				$('#edit-upcoming-booking-submit').click(function (e) {
					e.preventDefault();
					
					//did user enter a comment?
					if ($('#booking_comment_edit').val().trim() != '') {
						//submit form
						$('#edit_booking_form').submit();
					}
					else {
						alert('Please provide a comment');
					}				
				});
				
				
				
				function tConv24(time24) {
					var H = time24
					var h = (H % 12) || 12;
					var ampm = H < 12 ? " AM" : " PM";
					ts = h + ':00' + ampm;
					return ts;
				};
				
				function nl2br (str, is_xhtml) {
					if (typeof str === 'undefined' || str === null) {
						return '';
					}
					var breakTag = (is_xhtml || typeof is_xhtml === 'undefined') ? '<br />' : '<br>';
					return (str + '').replace(/([^>\r\n]?)(\r\n|\n\r|\r|\n)/g, '$1' + breakTag + '$2');
				}

			});
			</script>	