<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $preferences,$pagination;
global $data_bookings,$data_filter_bookings,$data_booking_users;
#
template_load( 'header' );
#Some variables
$_f_cols 		= $parent->_f_columns;
$_f_default = (int)$parent->_f_default;	
$_f_order 	= $parent->_f_order;
$_extra_url = array();
?>   
			<!-- BREADCRUMB AND MESSAGES -->
			<div class="breadcrumb-wrapper">
				<div class="container-fluid p-3">
									<nav class="breadcrumb-divider" aria-label="breadcrumb">
						<ol class="breadcrumb m-0 ps-3">
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('index',array('do'=>'main'));?>">Home</a></li>
							<li class="breadcrumb-item">Admin Panel</li>
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('system',array('do'=>'main'));?>">System Tables</a></li>
							<li class="breadcrumb-item active" aria-current="page">Bookings</a></li>
						</ol>
					</nav>
					
					<?php  if( $message ){ ?>
					<div class="alert alert-warning mt-3">
						<h6 class="alert-heading">System Message</h6>
						<?php echo $message;?>
					</div>					
					<div class="clear"></div>
				<?php }?>			
				</div>					
			</div>	
			<!-- END BREADCRUMB AND MESSAGES -->
			
			<div class="py-0">
				<div class="container-fluid p-3">
					<!-- FILTERS -->
					<div class="container-fluid">
						<div class="row">
							<div class="col-12">
								<form name="form-filter"  id="form-filter" action="<?php echo http_get_link('system',array('do'=>'bookings'));?>" method="post">
									<input type="hidden" name="filter" id="filter" value="true" />
									<div class="input-group mb-3">										
										<label class="input-group-text" for="filter-status">Status</label>
										<select class="form-select vertical-middle" name="filter-status" id="filter-status">
											<option value="0">All</option>											
											<option value="cancel_pending" <?php echo (http_get_var('filter-status') == 'cancel_pending'?'selected':'');?>>Cancel-Pending Verification</option>
											<option value="cancelled" <?php echo (http_get_var('filter-status') == 'cancelled'?'selected':'');?>>Cancelled</option>
											<option value="confirmed" <?php echo (http_get_var('filter-status') == 'confirmed'?'selected':'');?>>Confirmed</option>
											<option value="reject" <?php echo (http_get_var('filter-status') == 'reject'?'selected':'');?>>Rejected</option>
											<option value="tentative" <?php echo (http_get_var('filter-status') == 'tentative'?'selected':'');?>>Tentative</option>
										</select>
										<label class="input-group-text" for="filter-booked_by">Booked By</label>
										<select class="form-select vertical-middle" name="filter-booked_by" id="filter-booked_by">
											<option value="0">All</option>	
										<?php 
											foreach($data_booking_users AS $_uid => $_uname) { ?>
												<option value="<?php echo $_uid;?>" <?php echo (http_get_var('filter-booked_by') == $_uid?'selected':'');?>><?php echo $_uname;?></option>
										<?php } ?>
										</select>
										<label class="input-group-text" for="filter-date_range">Date Range</label>
										<select class="form-select vertical-middle" name="filter-date_range" id="filter-date_range">
											<option value="0">All</option>											
											<option value="1" <?php echo (http_get_var('filter-date_range') == '1'?'selected':'');?>>Range</option>
										</select>
										<input autocomplete="off" type="text" class="form-control required" name="filter-date_range-start" id="filter-date_range-start" value="<?php echo http_get_var('filter-date_range-start');?>">
										<label class="input-group-text" for="filter-date_range"> To </label>
										<input autocomplete="off" type="text" class="form-control required" name="filter-date_range-end" id="filter-date_range-end" value="<?php echo http_get_var('filter-date_range-end');?>">
										<button type="submit" class="btn btn-primary" id="filter-submit"><?php echo string_get_word('Filter');?></button>
									</div>
								</form>
							</div>
						</div>
					</div>
					<!-- END FILTERS -->
					
					<!-- LIST ACTION BUTTONS -->
					<div class="container-fluid">
						<div class="row">
							<div class="col-md-4">
								
							</div>
							<div class="col-md-4 offset-md-4 text-end">
								<nav aria-label="Page navigation example">
									<?php bootstrap_html_pagination( $pagination );?>
								</nav>
							</div>
						</div>
					</div>
					<!-- END LIST ACTION BUTTONS -->
					
					<!-- STARTS TABLE -->
					<div class="container-fluid">
						<form name="form-results" id="form-results" action="<?php echo http_get_link('system',array());?>" method="post">
						<input type="hidden" name="<?php echo _Q_VAR_MODULE;?>" id="<?php echo _Q_VAR_MODULE;?>" value="system" />
						<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="bookings" />
						<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />
						<input type="hidden" name="<?php echo _Q_VAR_ID;?>" id="<?php echo _Q_VAR_ID;?>" value="0" />	
						<table class="table table-striped table-hover table-bordered align-middle">
							 <thead>
								<tr>
									<th scope="col" width="100px">
										ID
									</th>
									<th scope="col" width="100px">
										Chamber
									</th>
									<th scope="col" width="100px" class="">
										<a href="<?php echo http_order_link_with_action('bookings', 1,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt="">Date</a>
										<i class="bi-<?php echo app_order_icon( 1,$_f_cols,$_f_default,$_f_order );?>"></i>
									</th>					
									<th scope="col" width="80px">
										Start
									</th>
									<th scope="col" width="80px">
										End
									</th>
									<th scope="col" width="80px">
										Duration
									</th>
									<th scope="col">
										Tester
									</th>
									<th scope="col" width="150px">
										Phone #
									</th>
									<th scope="col" >
										Booked By
									</th>
									<th scope="col" width="80px">
										Status
									</th>
									<th scope="col" width="100px" class="text-center">
										Actions
									</th>
								</tr>
							</thead>
							<tbody>	
								<?php
								/**
								* If we have bookings we show the summary					
								*/
								if( count((array)$data_bookings) > 0 ){
									
									foreach( $data_bookings as $_id => $_item )
									{					
									/**/
									/**/
									?>								
										<tr class="">
											<td class="<?php echo $_class;?>" id=""><?php echo $_item['booking_id'];?></td>
											<td class="<?php echo $_class;?>" id=""><?php echo $_item['chamber'];?></td>
											<td class="<?php echo $_class;?>" id=""><?php echo $_item['booking_date'];?></td>
											<td class="<?php echo $_class;?>" id=""><?php echo app_get_hour_str($_item['start_time']);?></td>
											<td class="<?php echo $_class;?>" id=""><?php echo app_get_hour_str($_item['end_time']);?></td>
											<td class="<?php echo $_class;?>" id=""><?php echo $_item['duration'];?> hr</td>
											<td class="<?php echo $_class;?>" id=""><?php echo $_item['tester_name'];?></td>
											<td class="<?php echo $_class;?>" id=""><?php echo $_item['phone_number'];?></td>
											<td class="<?php echo $_class;?>" id=""><?php echo $_item['booked_by_fullname'];?></td>	
											<td class="<?php echo $_class;?>" id=""><span class="badge booking-<?php echo $_item['status'];?> text-dark"><?php echo ucfirst($_item['status']);?></span></td>
											<td class="text-center <?php echo $_class;?>">								
												<div class=''>
												<div class="btn-group btn-group-sm">									  
													<a href="<?php echo http_get_link('system',array('do'=>'booking_form','id'=>$_item['booking_id']));?>" class="btn btn-primary"><i class="bi-gear bi-xs"></i>Edit</a>
													<button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
														<span class="visually-hidden">Toggle Dropdown</span>
													</button>
													<ul class="dropdown-menu">
														<li>
															<a href="<?php echo http_get_link('system',array('do'=>'booking_form','id'=>$_item['booking_id']));?>" id="" class="dropdown-item dropdown-menu-end" rel="" title=""><i class="bi-gear"></i>Edit</a>
														</li>
													</ul>
												</div>
												</div>
											</td>
										</tr>						
										
										
									<?php 
									
									}#End For each booking
								}else{					
									?>
									<tr class="" >
										<td class="text-center fw-bold" colspan="10"><?php echo string_get_word('No bookings found.');?></td>
									</tr>
									<?php
								}
								?>		
							</tbody>
						</table>
						</form>
					</div>
					<!--END TABLE-->
				</div>
			</div>	
			<?php template_load( 'footer' ); ?>
			
			<script type="text/javascript" nonce="<?php echo htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8');?>">
			$(document).ready(function(){
				flatpickr('#filter-date_range-start', {
					dateFormat: 'm/d/Y',
					allowInput: true
				});
				flatpickr('#filter-date_range-end', {
					dateFormat: 'm/d/Y',
					allowInput: true
				});
				
				//enable/disable date fields based on date_range selection
				$('#filter-date_range').change(function () {
					//if 0.  clear and disable date fields
					if ($(this).val()==0) {
						$('#filter-date_range-start').val('');
						$('#filter-date_range-end').val('');
						
						$('#filter-date_range-start').prop('disabled',true);
						$('#filter-date_range-end').prop('disabled',true);
					}
					else {						
						$('#filter-date_range-start').prop('disabled',false);
						$('#filter-date_range-end').prop('disabled',false);
					}
				});
				
				//initalize date fields
				$('#filter-date_range').change();
				
				//check date_range selection when submitting filter
				$('#filter-submit').click(function (e) {
					e.preventDefault();
					
					//any dates provided? if not we set date_range=0
					$('#filter-date_range-start').val($('#filter-date_range-start').val().trim());
					$('#filter-date_range-end').val($('#filter-date_range-end').val().trim());
					
					if ($('#filter-date_range-start').val() == '' && $('#filter-date_range-end').val() =='') {
						$('#filter-date_range').val(0);
					}					
					
					$('#form-filter').submit();	
				});
	
	
				/*delete one user group*/
				$('a.delete').click(function(e) {
					e.preventDefault();
					var _parent_class = $(this).parent().attr('class');
					if (_parent_class=='disabled') {
						bootbox.alert("<?php echo string_get_word('<h2>Delete User Group</h2>This user group is linked to one or more users.  Please disable the user group instead.');?>");
					}
					else {
						var _del_btn = $(this).attr('rel');
						bootbox.dialog({
							message: "<?php echo string_get_word('<h2>Delete User Group</h2>Are you sure you want to delete this User Group?');?>",
							title: "<?php echo string_get_word("Delete user group");?>",
							buttons: {
								proceed: {
									label: "Yes.  Delete this user group",
									className: "btn-success",
									callback: function () {
										$('#<?php echo _Q_VAR_ID;?>').val( _del_btn );
										$('#<?php echo _Q_VAR_ACTION;?>').val( 'user_group_delete' );
										$('#form-results').submit();
									}
								},
								cancel: {
									label: "Cancel",
									className: "btn-default",
									callback: function () {

									}
								}
							}
						});
					}
				});
			});
			</script>	