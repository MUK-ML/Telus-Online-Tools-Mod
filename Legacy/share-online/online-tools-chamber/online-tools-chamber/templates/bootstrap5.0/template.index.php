<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $preferences,$Session,$tab_memory;
global $data_bookings, $data_schedule_table_html,$data_loaded_dates,$data_users, $data_hours;

template_load( 'header' );
?>   		

			<!-- BREADCRUMB AND MESSAGES -->
			<div class="breadcrumb-wrapper">
				<div class="container-fluid p-3">
					<nav class="breadcrumb-divider" aria-label="breadcrumb">
						<ol class="breadcrumb m-0 ps-3">
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('index',array('do'=>'main'));?>">Home</a></li>
							<li class="breadcrumb-item"><?php echo string_get_word('Schedule');?></li>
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
						<!--SCHEDULE CALENDAR-->
						<div class="col">
							<div class="container-fluid p-3 schedule-calendar" id="schedule_calendar">
								<div class="row">
									<div class="col text-center fw-bold">
										<span id="day_of_week"></span>
									</div>
								</div>
								<div class="row">					
									<!-- DATE PICKER-->
									<div class="container-fluid">
										<div class="row justify-content-md-center ">
											<div class="col-3 text-end px-0">
												<button type="button" class="btn btn-sm p-0" id="select-date-previous"><h3 class="" ><span class="bi-chevron-double-left" ></span></h3></button>
											</div>
											<div class="col-sm-2 px-0 schedule-column-narrow">
												<div class="date datepicker" id="calendar_datepicker">
													<button type="button" class="btn btn-outline-dark border-0 fw-bold" id="date-picker-btn"></button>
													<input type="text" id="current-date" class="form-control border-0 text-center px-0 visually-hidden" value="">
													<div class="input-group-addon">
														<span class=""></span>
													</div>
												</div>
											</div>
											<div class="col-3 px-0">
												<button type="button" class="btn btn-sm p-0" id="select-date-next"><h3><span class="bi-chevron-double-right"></span></h3></button>
												<button class="btn btn-outline-dark border-0 d-none" type="button" disabled id="date_loading_spinner">
													<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
													Loading...
												</button>
											</div>								
										</div>
									</div>
									<!--DATE PICKER END-->
								</div>
								<div class="row" id="schedule_table_holder">
									<!--CALENDAR-->
									<?php echo $data_schedule_table_html;?>
									<!--CALENDAR END-->	
								</div>
								
								<div class="row">

									<!--COLOR LEGEND-->
									<div class="container-fluid">
										<div class="row justify-content-md-center">
											<div class="col-2 text-end">
												<h6><span class="badge booking-available text-dark text-end">Available</span></h6>
											</div>
											<div class="col-2 text-center">
												<h6><span class="badge booking-tentative text-dark">Tentative</span></h6>
											</div>
											<div class="col-2">
												<h6><span class="badge booking-confirmed text-dark">Confirmed</span></h6>
											</div>
										</div>
									</div>
									<!--COLOR LEGEND END-->
								</div>
							</div>
						</div>
						<!--SCHEDULE CALENDAR END-->
						
						<div class="col" >
							<div class="container-fluid p-0 schedule-calendar" id="">
								<ul class="nav nav-tabs" id="myTab">
									<li class="nav-item">
										<a class="nav-link disabled fw-bold" href="#" tabindex="-1" aria-disabled="true">Bookings <span class="bi-grip-vertical"></span></a>
									</li>
									<li class="nav-item" >
										<a class="nav-link " id="new_booking-tab" data-bs-toggle="tab" href="#new_booking" aria-controls="new_booking" aria-selected="true">Add New</a>
									</li>
									<li class="nav-item" >
										<a class="nav-link active" id="upcoming_bookings-tab" data-bs-toggle="tab" href="#upcoming_bookings" aria-controls="upcoming_bookings" aria-selected="false">Upcoming</a>
									</li>
									<li class="nav-item" >
										<a class="nav-link" id="old_bookings-tab" data-bs-toggle="tab" href="#old_bookings" aria-controls="old_bookings" aria-selected="false">Past (30 days)</a>
									</li>
									<?php if ($preferences['admin_access']==1 OR $preferences['group_preferences']['admin_access']==1) { ?>
									<li class="nav-item" >
										<a class="nav-link" id="admin_bookings-tab" data-bs-toggle="tab" href="#admin_bookings" aria-controls="admin_bookings" aria-selected="false">Admin (Tentative) <span class="badge bg-primary rounded-pill"><?php echo $data_bookings['tentative']['total_bookings'];?></span></a>
									</li>
									<?php } ?>
								</ul>							
								<div class="tab-content" id="myTabContent">
									<div class="tab-pane fade" id="new_booking" role="tabpanel" aria-labelledby="new_booking-tab">
										<!--BOOKING FORM-->
										<div class="container-fluid px-0 py-0 schedule-panel">
											<div class="row bd-example border-top-0">
												<div class="col">					
													<div class="container-fluid p-0">
														 <div class="row">
															<label for="booking_date" class="col-4 col-form-label flex">Date<span class="mandatory-star">*</span></label>
															<div class="col-8">
																<input autocomplete="off" type="text" class="form-control" id="booking_date" placeholder="mm/dd/yyyy">
															</div>
															<label for="chamber" class="col-4 col-form-label flex">Chamber<span class="mandatory-star">*</span></label>
															<div class="col-8">
																<select id="chamber" class="form-select form-select-sm" aria-label="">
																	<option value="1">1</option>
																	<option value="2">2</option>
																	<option value="3">3</option>
																	<option value="4">4</option>
																	<option value="5">5</option>
																	<option value="6">6 - Bloor East RAN</option>
																</select>
															</div>
															
															<label for="booked_by" class="col-4 col-form-label flex">Booked By<span class="mandatory-star">*</span></label>
															<div class="col-8">
																<select id="booked_by" class="form-select form-select-sm" aria-label="">
																	<?php 
																	foreach($data_users AS $_user_id => $_user_data) {
																		
																		if ($_user_data['enabled']==1 AND ($_user_id==(int)$Session->user['U_USER_ID'] OR ($preferences['admin_access']==1 OR $preferences['group_preferences']['admin_access']==1))) {
																			?>
																			<option value="<?php echo $_user_id;?>" <?php echo ($_user_id==(int)$Session->user['U_USER_ID'])?'selected':'';?>><?php echo $_user_data['fullname'];?></option>
																		<?php }
																	}?>
																</select>
															</div>
														</div>														 
													</div>
												</div>
												<div class="col">
													<div class="container-fluid p-0">
														<div class="row">
															<label for="start_time" class="col-4 col-form-label flex">Start<span class="mandatory-star">*</span></label>
															<div class="col-8">
																<select id="start_time" class="form-select form-select-sm" aria-label="">
																	<?php 
																	foreach($data_hours AS $_hour_num => $_hour_str) {?>
																		<option value="<?php echo $_hour_num;?>" ><?php echo $_hour_str;?></option>
																	<?php }?>
																</select>
															</div>
															<label for="tester_name" class="col-4 col-form-label">Tester</label>
															<div class="col-8">
																<input type="text" class="form-control" id="tester_name" placeholder="Person in chamber">
															</div>
														</div>
													</div>
												</div>
												<div class="col">
													<div class="container-fluid p-0">
														<div class="row">
															<label for="end_time" class="col-4 col-form-label flex">End <span class="mandatory-star">*</span></label>
															<div class="col-8">
																<select id="end_time" class="form-select form-select-sm" aria-label="">
																	<?php 
																	foreach($data_hours AS $_hour_num => $_hour_str) {
																		if ($_hour_num != 8) {
																		?>
																		<option value="<?php echo $_hour_num;?>" ><?php echo $_hour_str;?></option>
																		<?php }
																	}?>
																</select>
															</div>
															<label for="phone_number" class="col-4 col-form-label">Phone #</label>
															<div class="col-8">
																<input type="phone_number" class="form-control" id="phone_number" placeholder="Tester phone #">
															</div>
														</div>
													</div>
												</div>

												<div class="col-12">
													<div class="container-fluid p-0">
														<label for="booking_comment" class="form-label">Comment</label>
														<div>
															<textarea class="form-control" id="booking_comment" rows="3"></textarea>
														</div>
													</div>
												</div>
												<div class="col-12 pt-3">
													<div class="container-fluid p-0">
														<!--BUTTONS-->
														<div class="text-end">
															<button class="btn btn-outline-dark schedule-button" id="btn-add-booking" type="button" ><span  class="bi-calendar2-plus"> Add Booking</span></button>
														</div>
														<!--BUTTONS ENDS-->	
													</div>
												</div>
											</div>
											<div class="row bd-example border-top-0">
												<form class="form" name="form-create" id="request_booking_form" action="<?php echo http_get_link('index',array());?>" method="post">
												<?php echo html_input_hiddens( array( _Q_VAR_ID =>$Session->user['U_USER_ID'] ) );?>
												<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'request_booking') );?>
												<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
												<input type="hidden" id="booking_ids" name="booking_ids" value='{"ids":[]}' />
												<input type="hidden" id="num_of_bookings" name="num_of_bookings" value=0 />
												<input type="hidden" name="token" value=<?php echo $_SESSION['csrf_token'];?> />
												<div class="col-12 pt-3">
													<div class="container-fluid p-0">
														<!--BUTTONS-->
														<div class="text-end">
															<button class="btn btn-outline-success schedule-button" id="submit_booking_request" type="submit" ><span  class="bi-check"> Submit Booking Request</span></button>
														</div>
														<!--BUTTONS ENDS-->	
													</div>
												</div>
												<div class="col">
													<div class="py-3 " id="show_bookings">
														<table class="table align-middle" id="booking_table">
															<thead>
																<tr>
																	<th scope="col"></th>
																	<th scope="col">Chamber</th>
																	<th scope="col">Date</th>
																	<th scope="col">Start</th>
																	<th scope="col">End</th>
																	<th scope="col">Booked By</th>
																	<th scope="col">Tester</th>
																	<th scope="col">Phone #</th>
																	<th scope="col" width="200px;">Comment</th>
																</tr>
															</thead>
															<tbody>
																<!--CREATED BOOKINGS GOES HERE-->
																
																<!--CREATED BOOKINGS END-->																
															</tbody>
														</table>
													</div>												
												</div>
												</form>
											</div>											
										</div>
										<!--BOOKING FORM END-->
									</div>
									<div class="tab-pane fade show active" id="upcoming_bookings" role="tabpanel" aria-labelledby="upcoming_bookings-tab">
										<div class="container-fluid px-0 py-0 schedule-panel">
											<div class="row bd-example border-top-0">
												<div class="col">					
													<?php echo $data_bookings['upcoming']['html_table']; ?>
												</div>
											</div>
										</div>
									</div>
									<div class="tab-pane fade" id="old_bookings" role="tabpanel" aria-labelledby="old_bookings-tab">
										<div class="container-fluid px-0 py-0 schedule-panel">
											<div class="row bd-example border-top-0">
												<div class="col">					
													<?php echo $data_bookings['past_30']['html_table']; ?>
												</div>
											</div>
										</div>
									</div>
									<?php if ($preferences['admin_access']==1 OR $preferences['group_preferences']['admin_access']==1) { ?>
									<div class="tab-pane fade" id="admin_bookings" role="tabpanel" aria-labelledby="admin_bookings-tab">
										<div class="container-fluid px-0 py-0 schedule-panel" >
											<div class="row bd-example border-top-0">
												<div class="col">					
													<?php echo $data_bookings['tentative']['html_table']; ?>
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
			
			<!--BACKGROUND DATA-->
				<input type="hidden" id="loaded_dates" value="<?php echo implode(",",$data_loaded_dates);?>" />
			<!--BACKGROUND DATA END-->
			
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
									<input type="hidden" name="token" value=<?php echo $_SESSION['csrf_token'];?> />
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
																<option value="6">6 - Bloor East RAN</option>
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
							<div id="edit-booking-error" class="alert alert-warning edit-booking-error">
								Invalid Parameters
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
									<input type="hidden" name="token" value=<?php echo $_SESSION['csrf_token'];?> />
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
			
			<script type="text/javascript" nonce="<?php echo htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8');?>">
			$(document).ready(function(){
				//initialize all tooltip
				$('[data-toggle="tooltip"]').tooltip({
				  placement: 'bottom',
				  html: true
				});
				
				//display selected date on the calendar button
				$('#current-date').change(function() {
					//copy date to date-picker-btn
					$('#date-picker-btn').html($(this).val());
					updateScheduleTable($(this).val());
					
					//display day of week 
					var eventDate = $(this).val();
					var dateElement = eventDate.split("/");
					var dateFormat = dateElement[2]+'-'+dateElement[0]+'-'+dateElement[1];
					var date = new Date(dateFormat+'T10:00:00Z'); //To avoid timezone issues
					var weekday = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];
					var day = weekday[date.getDay()];
					$('#day_of_week').html(day);
				});
				
				//******INITIALIZE SCHEDULE VIEWER*************//
				//set calendar date to today's date
				var d = new Date();
				//hidden input text field (for date)
				$('#current-date').val(formatDate(d));
				//trigger change to the field so it will update the button html date value on UI

				//do we need to have booking date limitation?
				<?php if ($preferences['admin_access']==1 OR $preferences['group_preferences']['admin_access']==1) { ?>
					var startDate_limit = 0;
				<?php } else { ?>
					var startDate_limit = truncateDate(d);
				<?php } ?>
				
				//do we have booking advance limitation?
				//1 week
				<?php if ($preferences['group_preferences']['booking_restriction_1w']==1) { ?>
					var todayDay = d.getDay();
					
					//Thurs,Fri,Sat,Sun,Mon, we only allow booking up-to next Friday
					if ($.inArray(todayDay,[4,5,6,7,1]) > -1) {
						//add one more day to get next week's friday (workaround if this is a Thursday)
						if (todayDay==4) {
							var tomorrow = new Date(d);
							tomorrow.setDate(tomorrow.getDate()+1);
							var endDate_limit = truncateDate(nextWeekdayDate(tomorrow, 5));
						}
						else {
							var endDate_limit = truncateDate(nextWeekdayDate(d, 5));
						}
						
					}
					else {
						//Tue,Wed we allow booking up-to upcoming Sunday
						var endDate_limit = truncateDate(nextWeekdayDate(d, 7));
					}
				<?php } else { ?>
					var endDate_limit = 0;
				<?php } ?>
				
				var scheduleDatePicker = flatpickr('#current-date', {
					clickOpens: false,
					dateFormat: 'm/d/Y',
					defaultDate: d,
					onChange: function() {
						$('#current-date').trigger('change');
					}
				});
				$('#date-picker-btn').click(function() {
					scheduleDatePicker.open();
				});

				flatpickr('#booking_date', {
					dateFormat: 'm/d/Y',
					minDate: startDate_limit || null,
					maxDate: endDate_limit || null
				});
				
				updateDatePickerValues(d);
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
								
				//previous date button
				$('#select-date-previous').click(function () {
					//get current selected date
					var current_date = new Date($('#current-date').val());

					var prev_date = new Date(current_date);
					prev_date.setDate(current_date.getDate() - 1);
					
					//update current_date field to prev_date value with date only (no time)					
					updateDatePickerValues(prev_date);
				});
				
				//next date button
				$('#select-date-next').click(function () {
					//get current selected date
					var current_date = new Date($('#current-date').val());
					
					var next_date = new Date(current_date);
					next_date.setDate(current_date.getDate() + 1);
					
					//update current_date field to next_date value with date only (no time)					
					updateDatePickerValues(next_date);
				});
				
				//update date picker and fields date
				function updateDatePickerValues(date) {
					var date_string = formatDate(date);
					
					//date picker calendar selection
					scheduleDatePicker.setDate(date, false);
					
					//hidden input text field (for date)
					$('#current-date').val(date_string);
					//trigger change to the field so it will update the button html date value on UI
					$('#current-date').change();
				}
				
				//update schedule tables
				function updateScheduleTable(date_string) {					
					//check if we already loaded the date's html schedule table?
					var loaded_dates = $('#loaded_dates').val().split(",");

					if ($.inArray(date_string,loaded_dates) === -1) {
						//we use ajax call to load more dates
						getDateSchedule(date_string,loaded_dates);
						return false;
					}
					
					//hide all schedule tables
					$('.chamber-schedule').hide();
					
					//display the selected date schedule table
					$('.chamber-schedule[data-schedule-date="'+date_string+'"]').show();
				}
				
				//function to get more date schedule html 
				function getDateSchedule(date,loaded_dates) {
					//disable the date changing buttons first
					$('#select-date-previous').prop('disabled', true);
					$('#select-date-next').prop('disabled', true);
					$('#date-picker-btn').prop('disabled', true);
					
					//show loading spinner
					$('#date_loading_spinner').show();
					
					/**/
					$.ajax({
						type: "POST",
						url: "<?php echo http_get_link('index',array('do'=>'getDateSchedule'));?>",
						data: { 'date_string': date,'loaded_dates':loaded_dates},
						dataType: 'json',
						success: function( response ) {		

							//append the new tables to the existing ones
							$("#schedule_table_holder").append(response.data['new_schedule_table_html']);

							//keep one rendered schedule table per date when overlapping requests return
							var renderedScheduleDates = {};
							$('#schedule_table_holder .chamber-schedule').each(function() {
								var scheduleDate = $(this).attr('data-schedule-date');
								if (renderedScheduleDates[scheduleDate]) {
									$(this).remove();
								} else {
									renderedScheduleDates[scheduleDate] = true;
								}
							});
							
							//replace the loaded_dates list
							$('#loaded_dates').val(response.data['new_loaded_dates']);
							
							//update UI after loading the new data
							updateScheduleTable(date);
							
							//enable the date changing buttons first
							$('#select-date-previous').prop('disabled', false);
							$('#select-date-next').prop('disabled', false);
							$('#date-picker-btn').prop('disabled', false);
							
							//hide loading spinner
							$('#date_loading_spinner').hide();
						}
					
					});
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

				function sanitizeInput(input) {
					if (typeof input === "string") {
							// Remove <script> tags and their content
							input = input.replace(/<script.*?>.*?<\/script>/gi, "");
							
							// Escape other potentially dangerous HTML characters
							return input
									.replace(/&/g, "&amp;")  // Escape &
									.replace(/</g, "&lt;")   // Escape <
									.replace(/>/g, "&gt;")   // Escape >
									.replace(/"/g, "&quot;") // Escape "
									.replace(/'/g, "&#39;"); // Escape '
					} else if (Array.isArray(input)) {
							// Recursively sanitize each element if input is an array
							return input.map(sanitizeInput);
					} else if (typeof input === "object" && input !== null) {
							// Recursively sanitize each property if input is an object
							const sanitizedObject = {};
							for (const key in input) {
									if (input.hasOwnProperty(key)) {
											sanitizedObject[key] = sanitizeInput(input[key]);
									}
							}
							return sanitizedObject;
					}
					return input; // Return other types (numbers, booleans) as-is
			}

				
				//add booking row
				$('#btn-add-booking').click(function () {
					const bookingDate = $('#booking_date').val();
					const bookingStartTime = +$('#start_time').val();
					const bookingEndTime = +$('#end_time').val();
					const bookingChamber = +$('#chamber').val();
					const bookingTesterName = $('#tester_name').val();
					const bookingPhoneNumber = $('#phone_number').val();
					const bookingComments = $('#booking_comment').val();

					//validation
					let validationError = false;
					const errorMessages = [];
					
					// Booking Date
					const dateRegex = new RegExp("^(0[1-9]|1[0-2])\\/(0[1-9]|[12]\\d|3[01])\\/\\d{4}$");
					if(!bookingDate) {
						validationError = true;
						errorMessages.push("Please select a booking date.");
					}
					if(bookingDate && !dateRegex.test(bookingDate)) {
						validationError = true;
						errorMessages.push("Invalid booking date. Must be of the format MM/DD/YYYY.");
					}

					//Start and End Time
					if(isNaN(bookingStartTime) || isNaN(bookingEndTime) || bookingStartTime < 8 || bookingEndTime < 9 || bookingEndTime > 20 || bookingStartTime > 20) {
						validationError = true;
						errorMessages.push("Invalid time format. The hour must be a number between 8 and 20 for start time and 9 and 20 for end time.");
					}
					if(bookingEndTime < bookingStartTime) {
						validationError = true;
						errorMessages.push("End time must be later than start time.");
					}

					// Chamber
					if(isNaN(bookingChamber) || ![1,2,3,4,5,6].includes(bookingChamber)) {
						validationError = true;
						errorMessages.push("Invalid chamber. Must be a number between 1 and 6.");
					}

					// Tester Name
					const nameRegex = /^[a-zA-Z]+([ '-][a-zA-Z]+)*$/;
					if(bookingTesterName && !nameRegex.test(bookingTesterName)) {
						validationError = true;
						errorMessages.push("Invalid name. Valid name format includes (John, Mary Jane, Anne-Marie, O'Connor).");
					}
					
					//Phone Number
					const phoneRegex = /^\d{10}$/;
					if (bookingPhoneNumber && !phoneRegex.test(bookingPhoneNumber)) {
						validationError = true;
						errorMessages.push("Invalid phone number. Please enter exactly 10 digits without any spaces, dashes, or special characters.");
					}

					// Comments
					const commentRegex = /(?:<script|<\/script|&lt;script|&lt;\/script|&#60;script|&#60;\/script|&#x3c;script|&#x3c;\/script).*?(?:>|&gt;|&#62;|&#x3e;)/i;;
					if (bookingComments && commentRegex.test(bookingComments)) {
						validationError = true;
						errorMessages.push("Invalid comment. Script tags not allowed.");
					}

					if(validationError) {
						const errorListHtml = errorMessages.map(error => `<li>${error}</li>`);
						$('#booking-form-validation-message').html(`<p>Validation Error:</p><ul>${errorListHtml.join("")}</ul>`);
						$('#booking-form-validation').modal('show');
						return;
					}
										
					//current number of bookings?
					var booking_ids = $('#booking_ids').val();
					var num_of_bookings = parseInt($('#num_of_bookings').val());
					
					//increment by 1 booking
					num_of_bookings = num_of_bookings+1;
					
					//add new booking id into booking_ids array
					booking_ids = JSON.parse(booking_ids);
					booking_ids.ids.push(num_of_bookings);
					
					//update the hidden fields
					$('#booking_ids').val(JSON.stringify(booking_ids));
					$('#num_of_bookings').val(num_of_bookings);
																
					//get booking form field value
					var chamber = sanitizeInput($('#chamber').val());
					var booking_date = sanitizeInput($('#booking_date').val());
					var start_time = sanitizeInput($('#start_time').val());
					var start_time_text = sanitizeInput($( "#start_time option:selected" ).text());
					var end_time = sanitizeInput($('#end_time').val());
					var end_time_text = sanitizeInput($( "#end_time option:selected" ).text());
					var booked_by = sanitizeInput($('#booked_by').val());
					var booked_by_text = sanitizeInput($( "#booked_by option:selected" ).text());
					var tester_name = sanitizeInput($('#tester_name').val());
					var phone_number = sanitizeInput($('#phone_number').val());
					var booking_comment = sanitizeInput($('#booking_comment').val());
					
					//create html table row
					var html_row = '<tr id="booking_row-'+num_of_bookings+'"><td><button class="btn btn-sm btn-outline-danger border-0" id="delete_booking-'+num_of_bookings+'" type="button" ><span  class="bi-trash"></span></button></td>';
					html_row += '<td >'+chamber+'<input type="hidden" name="id_'+num_of_bookings+'-chamber" value='+chamber+' /></td>';
					html_row += '<td >'+booking_date+'<input type="hidden" name="id_'+num_of_bookings+'-booking_date" value='+booking_date+' /></td>';
					html_row += "<td>"+start_time_text+'<input type="hidden" name="id_'+num_of_bookings+'-start_time" value='+start_time+' /></td>';
					html_row += "<td>"+end_time_text+'<input type="hidden" name="id_'+num_of_bookings+'-end_time" value='+end_time+' /></td>';
					html_row += "<td>"+booked_by_text+'<input type="hidden" name="id_'+num_of_bookings+'-booked_by" value='+booked_by+' /></td>';
					html_row += "<td>"+tester_name+'<input type="hidden" name="id_'+num_of_bookings+'-tester_name" value="'+tester_name+'" /></td>';
					html_row += "<td>"+phone_number+'<input type="hidden" name="id_'+num_of_bookings+'-phone_number" value="'+phone_number+'" /></td>';
					html_row += "<td>"+nl2br(booking_comment)+'<input type="hidden" name="id_'+num_of_bookings+'-booking_comment" value="'+booking_comment+'" /></td>';
					html_row += "</tr>";				
					
					//append the new row into 
					$('#booking_table > tbody:last-child').append(html_row);
				});
								
				//delete booking row
				$( "#show_bookings" ).on( "click", "button[id^='delete_booking-']", function( event ) {
					var _idArr = $(this).attr('id').split("-");
					var booking_id = _idArr[1];
					
					//remove row from table
					$('#booking_row-'+booking_id).remove();
					
					//remove id from booking_ids array
					var booking_ids = $('#booking_ids').val();
					booking_ids = JSON.parse(booking_ids);

					booking_ids.ids = jQuery.grep(booking_ids.ids, function(value) {
					  return value != booking_id;
					});
					
					$('#booking_ids').val(JSON.stringify(booking_ids));
				});
				
				//submit bookings button
				$('#submit_booking_request').click(function (e) {
					//e.preventDefault();
					
					//do we have anything to submit?
					var booking_ids = $('#booking_ids').val();
					booking_ids = JSON.parse(booking_ids);
					
					if (booking_ids.ids.length == 0) {
						$('#no-bookings-found').modal('show');
						return false;
					}
					else {
						return true;
					}
					
				});
				
				//edit bookings button
				$('button[id^="edit-booking-"]').click(function (e) {
					var _idArr = $(this).attr('id').split("-");
					var booking_id = _idArr[2];
					
					
					//get booking data and bring up modal form
					//start_time, end_time, tester_name, phone #
					var booking_details = JSON.parse($('#booking_details-'+booking_id).val());
					
					//fill booking details into edit booking modal before showing on UI
					$('#booking_id_edit').val(booking_id);
					$('#booking_date_edit').val(booking_details['booking_date']);
					$('#chamber_edit').val(booking_details['chamber']);
					$('#booked_by_edit').text(booking_details['booked_by_fullname']);
					$('#start_time_edit').val(booking_details['start_time']);
					$('#end_time_edit').val(booking_details['end_time']);
					$('#tester_name_edit').val(booking_details['tester_name']);
					$('#phone_number_edit').val(booking_details['phone_number']);
					
					//clear comment box
					$('#booking_comment_edit').val('');
					
					//show modal
					$('#edit-upcoming-booking').modal('show');
				});
				
				//cancel bookings button
				$('button[id^="cancel-booking-"]').click(function (e) {
					var _idArr = $(this).attr('id').split("-");
					var booking_id = _idArr[2];
					
					
					//get booking data and bring up modal form
					//start_time, end_time, tester_name, phone #
					var booking_details = JSON.parse($('#booking_details-'+booking_id).val());
					
					//fill booking details into edit booking modal before showing on UI
					$('#booking_id_cancel').val(booking_id);
					$('#booking_date_cancel').html(booking_details['booking_date']);
					$('#chamber_cancel').html(booking_details['chamber']);
					$('#booked_by_cancel').text(booking_details['booked_by_fullname']);
					$('#start_time_cancel').html(tConv24(booking_details['start_time']));
					$('#end_time_cancel').html(tConv24(booking_details['end_time']));
					$('#tester_name_cancel').text(booking_details['tester_name']);
					$('#phone_number_cancel').text(booking_details['phone_number']);
					
					//clear comment box
					$('#booking_comment_cancel').val('');
					
					//show modal
					$('#cancel-upcoming-booking').modal('show');
				});
				
				//submit update booking form
				$('#edit-upcoming-booking-submit').click(function (e) {
					e.preventDefault();
					
					const bookingDate = $('#booking_date_edit').val();
					const bookingStartTime = +$('#start_time_edit').val();
					const bookingEndTime = +$('#end_time_edit').val();
					const bookingChamber = +$('#chamber_edit').val();
					const bookingTesterName = $('#tester_name_edit').val();
					const bookingPhoneNumber = $('#phone_number_edit').val();
					const bookingComments = $('#booking_comment_edit').val();

					//validation
					let validationError = false;
					const errorMessages = [];

					//Start and End Time
					if(isNaN(bookingStartTime) || isNaN(bookingEndTime) || bookingStartTime < 8 || bookingEndTime < 9 || bookingEndTime > 20 || bookingStartTime > 20) {
						validationError = true;
						errorMessages.push("Invalid time format. The hour must be a number between 8 and 20 for start time and 9 and 20 for end time.");
					}
					if(bookingEndTime < bookingStartTime) {
						validationError = true;
						errorMessages.push("End time must be later than start time.");
					}

					// Chamber
					if(isNaN(bookingChamber) || ![1,2,3,4,5,6].includes(bookingChamber)) {
						validationError = true;
						errorMessages.push("Invalid chamber. Must be a number between 1 and 6.");
					}

					// Tester Name
					const nameRegex = /^[a-zA-Z]+([ '-][a-zA-Z]+)*$/;
					if(bookingTesterName && !nameRegex.test(bookingTesterName)) {
						validationError = true;
						errorMessages.push("Invalid name. Valid name format includes (John, Mary Jane, Anne-Marie, O'Connor).");
					}
					
					//Phone Number
					const phoneRegex = /^\d{10}$/;
					if (bookingPhoneNumber && !phoneRegex.test(bookingPhoneNumber)) {
						validationError = true;
						errorMessages.push("Invalid phone number. Please enter exactly 10 digits without any spaces, dashes, or special characters.");
					}

					// Comments
					const commentRegex = /(?:<script|<\/script|&lt;script|&lt;\/script|&#60;script|&#60;\/script|&#x3c;script|&#x3c;\/script).*?(?:>|&gt;|&#62;|&#x3e;)/i;
					if(!bookingComments) {
						validationError = true;
						errorMessages.push("Please provide a comment.");
					}
					if (commentRegex.test(bookingComments)) {
						validationError = true;
						errorMessages.push("Invalid comment. Script tags not allowed.");
					}

					if(validationError) {
						const errorListHtml = errorMessages.map(error => `<li>${error}</li>`);
						$('#edit-booking-error').html(`<p>Validation Error:</p><ul>${errorListHtml.join("")}</ul>`);
						$('#edit-booking-error').show();
						return;
					}

					// Validation passed. Submit
					$('#edit-booking-error').hide();
					$('#edit_booking_form').submit();			
				});
				
				//submit cancel booking form
				$('#cancel-upcoming-booking-submit').click(function (e) {
					e.preventDefault();
					
					//did user enter a comment?
					if ($('#booking_comment_cancel').val().trim() != '') {
						//submit form
						$('#cancel_booking_form').submit();
					}
					else {
						alert('Please provide a comment');
					}				
				});
				
				//tentative bookings admin action buttons
				$('input[id^="admin_action-tentative-"]').click(function (e) {
					var _idArr = $(this).attr('id').split("-");
					var booking_id = _idArr[2];
					var admin_action = _idArr[3];
					
					//if admin select modify, we enable start,end,chamber select options
					//if admin select anything but modify, we disable start,end,chamber select options. show read-only instead
					if (admin_action=='modify') {
						$('#tentative-'+booking_id+'-start_time-read_only').hide();
						$('#tentative-'+booking_id+'-start_time').show();
						
						$('#tentative-'+booking_id+'-end_time-read_only').hide();
						$('#tentative-'+booking_id+'-end_time').show();
						
						$('#tentative-'+booking_id+'-chamber-read_only').hide();
						$('#tentative-'+booking_id+'-chamber').show();
					}
					else {
						$('#tentative-'+booking_id+'-start_time-read_only').show();
						$('#tentative-'+booking_id+'-start_time').hide();
						
						$('#tentative-'+booking_id+'-end_time-read_only').show();
						$('#tentative-'+booking_id+'-end_time').hide();
						
						$('#tentative-'+booking_id+'-chamber-read_only').show();
						$('#tentative-'+booking_id+'-chamber').hide();
					}
				});
				
				//tentative form submit button
				$('button[id^="tentative_booking_form-submit_btn-"]').click(function (e) {
					e.preventDefault();
					
					var _idArr = $(this).attr('id').split("-");
					var booked_by = _idArr[2];
					
					//validate admin comment fields
					let validationError = false;
					
					const commentRegex = /(?:<script|<\/script|&lt;script|&lt;\/script|&#60;script|&#60;\/script|&#x3c;script|&#x3c;\/script).*?(?:>|&gt;|&#62;|&#x3e;)/i;
					$("#tentative_booking_form-"+booked_by).find($('[id ^=tentative-][id $=-admin_comment]')).each( function (e) {
						var _comment = $(this).val();
						
						if (commentRegex.test(_comment)) {
							alert("Invalid comment. Script tags not allowed.");
							validationError = true;
							return false;
						}						
					});
						
					if (!validationError) {
						$('#tentative_booking_form-'+booked_by).submit();
					}
					else {
						return false;
					}
				});
				
				//button to update calendar to the selected date
				$("div[class^='apple-'],div[class*=' apple-']")
				$('span[class^="scheduleLookup_"],span[class*=" scheduleLookup_"]').click(function () {
					var _idArr = $(this).attr('class').split(" ");
					for (i=0;i<_idArr.length;i++) {
						if (_idArr[i].indexOf('scheduleLookup_') > -1) {
							var _classStr = _idArr[i].split("_");
							var _date = _classStr[1].split("-");
							//reformat date string into mm/dd/yyyy format
							_date = _date[1]+'/'+_date[2]+'/'+_date[0];
							
							//get current selected date
							var _date_obj = new Date(_date);

							//update current_date field to next_date value with date only (no time)					
							updateDatePickerValues(_date_obj);
							break;
						}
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