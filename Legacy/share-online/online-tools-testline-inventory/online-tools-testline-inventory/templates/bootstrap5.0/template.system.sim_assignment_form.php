<?php
/**
* @version $Id:
* @package 
* @subpackage	Templates
*/
global $data_sim_assignment,$data_sim_types,$data_users,$data_sim_assignment_history,$data_sim_assignment_comments;
global $dropdown;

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
							<li class="breadcrumb-item active" aria-current="page">#<?php echo htmlspecialchars($data_sim_assignment['iccid'], ENT_QUOTES, 'UTF-8');?></a></li>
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
					<?php echo html_input_hiddens( array( _Q_VAR_ID =>$data_sim_assignment['iccid'] ) );?>
					<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'sim_assignment_form_save') );?>
					<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
					<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />	
				
					<!--BUTTONS-->
					<div class="p-3">
						<button class="btn btn-primary validate" name="button-save" id="button-save" type="submit" value="submit">Save</button>
						<!--
						<button class="btn btn-info validate" name="button-save-email" id="button-save-email" type="submit" value="submit">Save & Email <span class="bi-envelope"</span></button>
						-->
						<a href="<?php echo http_get_link('system',array('do'=>'sim_assignments'));?>" class="btn btn-secondary" type="button">Cancel</a>
						
						<?php 
						if (isset($data_sim_assignment['iccid'])) { ?>
							<button class="btn btn-warning" name="button-clone" id="button-clone" type="submit" value="submit">Clone</button>
						<?php } ?>
					</div>
					<!--BUTTONS ENDS-->		

					<!--FORM BODY-->
					<div class="container-fluid">
						<div class="row">
							<div class="col">
								<div class="card text-dark bg-light">
									<div class="card-header">
										<span style='font-weight: bold;'>SIM Assignment Details</span>
										<?php 
										if (isset($data_sim_assignment['iccid'])) { ?>
										<span style='font-style: italic;font-color: #6c757d;'> - Last Modified By: 
										<?php
											echo $data_sim_assignment['mod_by_fullname'].' at '.$data_sim_assignment ['last_modified'];
										?>
										<?php } ?>
									</div>
									<div class="container-fluid pt-3 card-body">
										<div class="row">
											<div class="col">
												<div class="mb-3">
													<label for="msisdn" class="col-form-label">MSISDN</label>									
													<input type="text" class="form-control" name="msisdn" id="msisdn" value="<?php echo htmlspecialchars($data_sim_assignment['msisdn'], ENT_QUOTES, 'UTF-8');?>" alt="Please provide the <b>MSISDN</b>.">
													<div id="msisdnHelp" class="form-text"></div>									
												</div>
												<div class="mb-3">
													<label for="imsi" class="col-form-label">IMSI</label>									
													<input type="text" class="form-control" name="imsi" id="imsi" value="<?php echo htmlspecialchars($data_sim_assignment['imsi'], ENT_QUOTES, 'UTF-8');?>" alt="Please provide the <b>IMSI</b>.">
													<div id="imsiHelp" class="form-text"></div>									
												</div>
												<div class="mb-3">
													<label for="given_out" class="col-form-label">Date Given Out</label>					
													
													<input autocomplete="off" type="text" class="form-control" id="given_out" name="given_out" placeholder="mm/dd/yyyy" value="<?php echo htmlspecialchars($data_sim_assignment['given_out'], ENT_QUOTES, 'UTF-8');?>">
													<div id="given_outHelp" class="form-text"></div>									
												</div>
												<div class="mb-3">
													<label for="iccid" class="col-form-label">ICCID 
													<?php
													if (!isset($data_sim_assignment['iccid'])) { ?>
													<button type="button" class="btn btn btn-sm btn-outline-secondary py-0" id="add_iccid_btn">Add ICCID</button>
													<?php } ?>
													</label>
													
													
													<input type="text" class="form-control" name="iccid" id="iccid" value="<?php echo htmlspecialchars($data_sim_assignment['iccid'], ENT_QUOTES, 'UTF-8');?>" alt="Please provide the <b>ICCID</b>." <?php echo ($data_sim_assignment['iccid']==''?'':'readonly');?> >
													<div id="iccidHelp" class="form-text"></div>
												</div>
												<?php
												if (!isset($data_sim_assignment['iccid'])) { ?>
												<div class="mb-3">
													<div class="card">
														<div class="card-body">
															<b class="card-subtitle mb-2 text-muted">List of ICCIDs<em class="error">*</em>:</b> 	
															<button type="button" class="btn btn-sm btn-outline-secondary py-0" id="clear_iccid_list_btn">Clear List</button>
															<input type='hidden' name="iccid_list" id="iccid_list" value=""/>
															<ul class="list-group" id="iccid_list_container">

															</ul>
														</div>
													</div>
												</div>
												<?php } ?>
												<div class="mb-3">
													<label for="sim_status" class="col-form-label">Status</label>
													<select id="sim_status" name="sim_status" class="form-select" aria-label="">
														<option value="active" <?php echo ($data_sim_assignment['sim_status']=='active'?'selected':'');?> >Active</option>
														<option value="cancelled" <?php echo ($data_sim_assignment['sim_status']=='cancelled'?'selected':'');?>>Cancelled</option>
														<option value="not activated" <?php echo ($data_sim_assignment['sim_status']=='not activated'?'selected':'');?>>Not Activated</option>
														<option value="suspended" <?php echo ($data_sim_assignment['sim_status']=='suspended'?'selected':'');?>>Suspended</option>
													</select>
													<div id="sim_StatusHelp" class="form-text"></div>									
												</div>	
											</div>
											<div class="col">
												<div class="mb-3">
													<label for="requestor" class="col-form-label">Requestor</label>						
													<input type="text" class="form-control" name="requestor" id="requestor" value="<?php echo htmlspecialchars($data_sim_assignment['requestor'], ENT_QUOTES, 'UTF-8');?>" alt="Please provide the <b>Requestor</b>.">
													<div id="requestorHelp" class="form-text"></div>									
												</div>
												<div class="mb-3">	
													<label for="current_sim_user" class="col-form-label">Current User</label>
													<select id="current_sim_user" name="current_sim_user" class="form-select" aria-label="">
														<option value="0" <?php echo ($data_sim_assignment['current_sim_user']=='0'?'selected':'');?> >N/A</option>
														<?php 
														foreach($data_users AS $_user_id => $_user_data) {?>								
															<option value="<?php echo $_user_id;?>" <?php echo ($data_sim_assignment['current_sim_user']==$_user_id?'selected':'');?>><?php echo htmlspecialchars($_user_data['fullname'], ENT_QUOTES, 'UTF-8');?></option>
														<?php }?>
													</select>
													<div id="sim_typeHelp" class="form-text"></div>
												</div>	
												<div class="mb-3">
													<label for="vip" class="col-form-label">VIP</label>
													<select id="vip" name="vip" class="form-select" aria-label="">
														<option value="0" <?php echo ($data_sim_assignment['vip']=='0'?'selected':'');?> >No</option>
														<option value="1" <?php echo ($data_sim_assignment['vip']=='1'?'selected':'');?>>Yes</option>
													</select>
													<div id="vipHelp" class="form-text"></div>
												</div>	
												<div class="mb-3">
													<label for="expire_date" class="col-form-label">Expire Date</label>					
													
													<input autocomplete="off" type="text" class="form-control" id="expire_date" name="expire_date" placeholder="mm/dd/yyyy" value="<?php echo htmlspecialchars($data_sim_assignment['expire_date'], ENT_QUOTES, 'UTF-8');?>">
													<div id="expire_dateHelp" class="form-text"></div>									
												</div>
											</div>
											<div class="col">
												<div class="mb-3">
													<label for="sim_category" class="col-form-label">SIM Category</label>
													<select id="sim_category" name="sim_category" class="form-select" aria-label="">
														<option value="POSTPAID" <?php echo ($data_sim_assignment['sim_category']=='POSTPAID'?'selected':'');?> >POSTPAID</option>
														<option value="Prepaid_MVNOs" <?php echo ($data_sim_assignment['sim_category']=='Prepaid_MVNOs'?'selected':'');?>>Prepaid_MVNOs</option>
														<option value="Jasper" <?php echo ($data_sim_assignment['sim_category']=='Jasper'?'selected':'');?>>Jasper</option>
														<option value="Lab" <?php echo ($data_sim_assignment['sim_category']=='Lab'?'selected':'');?>>Lab</option>
													</select>
													<div id="sim_categoryHelp" class="form-text"></div>
												</div>
												<div class="mb-3">	
													<label for="sim_type" class="col-form-label">SIM Type</label>
													<select id="sim_type" name="sim_type" class="form-select" aria-label="">
														<?php 
														foreach($data_sim_types AS $_sim_type_id => $_sim_type_data) {?>
															<option value="<?php echo $_sim_type_id;?>" <?php echo ($data_sim_assignment['sim_type']==$_sim_type_id?'selected':'');?>><?php echo $_sim_type_data['sim_type_name'];?></option>
														<?php }?>
													</select>
													<div id="sim_typeHelp" class="form-text"></div>
												</div>
												<div class="mb-3">
													<label for="current_rate" class="col-form-label">Current Rate</label>
													<input type="current_rate" class="form-control" id="current_rate" name="current_rate" placeholder="" value="<?php echo htmlspecialchars($data_sim_assignment['current_rate'], ENT_QUOTES, 'UTF-8');?>" >
												</div>
												<div class="mb-3">
													<label for="ban" class="col-form-label">BAN</label>									
													<input type="text" class="form-control" name="ban" id="ban" value="<?php echo htmlspecialchars($data_sim_assignment['ban'], ENT_QUOTES, 'UTF-8');?>" alt="Please provide the <b>BAN</b>.">
													<div id="banHelp" class="form-text"></div>									
												</div>
											</div>
											<div class="col">
												<div class="mb-3">
													<label for="int_calling" class="col-form-label">Int Calling</label>
													<select id="int_calling" name="int_calling" class="form-select" aria-label="">
														<option value="0" <?php echo ($data_sim_assignment['int_calling']=='0'?'selected':'');?> >No</option>
														<option value="1" <?php echo ($data_sim_assignment['int_calling']=='1'?'selected':'');?>>Yes</option>
													</select>
													<div id="int_callingHelp" class="form-text"></div>
												</div>
												<div class="mb-3">
													<label for="int_voice_roam" class="col-form-label">Int Voice Roam</label>
													<select id="int_voice_roam" name="int_voice_roam" class="form-select" aria-label="">
														<option value="0" <?php echo ($data_sim_assignment['int_voice_roam']=='0'?'selected':'');?> >No</option>
														<option value="1" <?php echo ($data_sim_assignment['int_voice_roam']=='1'?'selected':'');?>>Yes</option>
													</select>
													<div id="int_voice_roamHelp" class="form-text"></div>
												</div>
												<div class="mb-3">
													<label for="int_data_roam" class="col-form-label">Int Data Roam</label>
													<select id="int_data_roam" name="int_data_roam" class="form-select" aria-label="">
														<option value="0" <?php echo ($data_sim_assignment['int_data_roam']=='0'?'selected':'');?> >No</option>
														<option value="1" <?php echo ($data_sim_assignment['int_data_roam']=='1'?'selected':'');?>>Yes</option>
													</select>
													<div id="int_data_roamHelp" class="form-text"></div>
												</div>
												<div class="mb-3">
													<label for="5g" class="col-form-label">5G</label>
													<select id="5g" name="5g" class="form-select" aria-label="">
														<option value="0" <?php echo ($data_sim_assignment['5g']=='0'?'selected':'');?> >No</option>
														<option value="1" <?php echo ($data_sim_assignment['5g']=='1'?'selected':'');?>>Yes</option>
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
														<div class="col-10"><textarea class="form-control" id="project" name="project" rows="1"><?php echo htmlspecialchars($data_sim_assignment['project'], ENT_QUOTES, 'UTF-8');?></textarea></div>
													</div>
												</div>
											</div>
										</div>
										<div class="row">
											<div class="col">
												<div class="container-fluid p-0 pt-3">
													<div class="row">
														<label for="description" class="col-2">Description:</label>
														<div class="col-10"><textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($data_sim_assignment['description'], ENT_QUOTES, 'UTF-8');?></textarea></div>
													</div>
												</div>
											</div>
										</div>
										<div class="row">
											<div class="col">
												<div class="container-fluid p-0 pt-3">
													<div class="row">
														<label for="misc_mod" class="col-2">Misc Mod:</label>
														<div class="col-10"><textarea class="form-control" id="misc_mod" name="misc_mod" rows="1"><?php echo htmlspecialchars($data_sim_assignment['misc_mod'], ENT_QUOTES, 'UTF-8');?></textarea></div>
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
									<div class="card-header border-top">Past Comments</div>
									<div class="container-fluid pt-3 card-body">
										<div class="row px-2">
											<?php 
												foreach($data_sim_assignment_comments AS $_cid => $_cData) { ?>
													<div class="col-3" >
														[<?php echo $_cData['added_by_fullname'].'-'.$_cData['date_added'];?>]
													</div>
													<div class="col-9" style="white-space: pre-line;"><?php echo nl2br(str_replace("&#10;","<br/>",$_cData['comment']));?></div>
												<?php													
												}
											?>
										</div>
									</div>
								
									<div class="card-header border-top">History</div>
									<div class="container-fluid pt-3 card-body">
									<?php
										if ($data_sim_assignment_history !== false) {
											
											foreach($data_sim_assignment_history AS $_hid => $_history_data) {
												$_old_val = json_decode($_history_data['old_value'],true);
												
											?>														
												<div class="row py-3 border-bottom">
													<div class="col-12">
													<?php 
														echo '[HID#'.$_history_data['history_id'];
														echo '] Modified By: '.$_old_val['mod_by_fullname'];
														echo ' - '.$_old_val['last_modified'];
													?></div>
													
													
													<div class="col-3">Status: <?php echo $_old_val['sim_status'];?></div>	
													<div class="col-3">Requestor: <?php echo $_old_val['requestor'];?></div>
													<div class="col-3">SIM Category: <?php echo $_old_val['sim_category'];?></div>
													<div class="col-3">Int Calling: <?php echo ($_old_val['int_calling']==0?'No':'Yes');?></div>
													
													<div class="col-3">MSISDN: <?php echo $_old_val['msisdn'];?></div>
													<div class="col-3">Current User: <?php echo $data_users[$_old_val['current_sim_user']]['fullname'];?></div>
													<div class="col-3">SIM Type: <?php echo $data_sim_types[$_old_val['sim_type']]['sim_type_name'];?></div>
													<div class="col-3">Int Voice Roam: <?php echo ($_old_val['int_voice_roam']==0?'No':'Yes');?></div>
													
													<div class="col-3">IMSI: <?php echo $_old_val['imsi'];?></div>
													<div class="col-3">VIP: <?php echo ($_old_val['vip']==0?'No':'Yes');?></div>
													<div class="col-3">Current Rate: <?php echo $_old_val['current_rate'];?></div>
													<div class="col-3">Int Data Roam: <?php echo ($_old_val['int_data_roam']==0?'No':'Yes');?></div>
													
													<div class="col-3">Date Given Out: <?php echo $_old_val['given_out'];?></div>
													<div class="col-3">Expire Date: <?php echo $_old_val['expire_date'];?></div>
													<div class="col-3">BAN: <?php echo $_old_val['ban'];?></div>
													<div class="col-3">5G: <?php echo ($_old_val['5g']==0?'No':'Yes');?></div>
													
													<div class="col-2" >Project: </div>
													<div class="col-10" style="white-space: pre-line;"><?php echo $_old_val['project'];?></div>
													<div class="col-2" ">Description: </div>
													<div class="col-10" style="white-space: pre-line;"><?php echo $_old_val['description'];?></div>
													<div class="col-2" ">Misc Mod: </div>
													<div class="col-10" style="white-space: pre-line;"><?php echo $_old_val['misc_mod'];?></div>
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
					</form>
				</div>
				<!--FLUID BODY CONTAINER END-->	
				
				<!--CLONE ACTION FORM-->
				<form class="form" name="form-clone_action" id="form-clone_action" action="<?php echo http_get_link('system',array());?>" method="post">
					<?php echo html_input_hiddens( array( _Q_VAR_ID =>$data_sim_assignment['iccid'] ) );?>
					<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'sim_assignment_clone') );?>
					<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
					<?php echo html_input_hiddens( array('clone-action-new_assignments' =>'') );?>
					<?php echo html_input_hiddens( array('clone-action-admin-comment' =>'') );?>
					<?php echo html_input_hiddens( array('return' =>'sim_assignments') );?>
					<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />	
				</form>
				<!--CLONE ACTION FORM END-->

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
				
				<div class="modal fade " tabindex="-1" id="cloneActionModal">
					<div class="modal-dialog modal-xl">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">SIM Assignments - Clone</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
							</div>
							<div class="modal-body" id="cloneActionModal-body">
								
							</div>
							<div class="modal-body">
								<label for='unique_fields' class="col-12">Please provide unique fields information for each SIM assignment to clone.  You can clone up to 10 at at time.</label>
								<table class="table">
									<thead>
										<tr>
											<th>#</th>
											<th>ICCID (*Mandatory)</th>
											<th>MSISDN</th>
											<th>IMSI</th>
										</tr>
									</thead>
									<tbody>
									<?php
										for ($_x = 1; $_x <=10; $_x++) { ?>
										<tr>
											<td><?php echo $_x;?></td>
											<td><input id="new_iccid-<?php echo $_x;?>" type="text" class="form-control"></td>
											<td><input id="new_msisdn-<?php echo $_x;?>" type="text" class="form-control"></td>
											<td><input id="new_imsi-<?php echo $_x;?>" type="text" class="form-control"></td>
										</tr>
										<?php }?>
									</tbody>
								</table>
								<label for='admin_comment' class="col-6">Admin Comment (optional):</label>
								<div class="col-12">
									<textarea class="form-control" id="clone_admin_comment" rows="3"></textarea>
								</div>
							</div>
							<div class="modal-footer">
								<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
								<button type="button" id="clone-action-proceed" class="btn btn-success">Proceed</button>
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
	function handleSearch() {

	}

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

		//-----------------------------------------
		// Cancel button
		//-----------------------------------------
		$('#button-cancel').click(function( e ) {			
			$('#<?php echo _Q_VAR_ACTION;?>').val('sim_assignments');
			$('#form-create').submit();
		});
		
		//button add iccid to list
		$('#add_iccid_btn').click(function() {
			let validationError = false;
			const validationErrorMessage = [];

			const valueIccid = $("#iccid").val();

			// iccid - Mandatory, must be a number
			if (!valueIccid) {
				validationError = true;
				validationErrorMessage.push("ICCID cannot be empty.");
			} else if (!/^\d+(,\d+)*$/.test(valueIccid)) {
				validationError = true;
				validationErrorMessage.push("ICCID must contain only numeric values.");
			}
			
			if (validationError) {
				const errorHtml = `
					<ol>
						${validationErrorMessage.map((error) => `<li>${error}</li>`).join('')}
					</ol>
				`;
				$('#dynamicModal-body').html(errorHtml);
				$('#dynamicModal').modal('show');
				return false;
			}

			var ul = $('#iccid_list_container');
			var candidate = $('#iccid');
			var iccid_list = $('#iccid_list').val();
			var iccid_list_arr = iccid_list.split(",");
			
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
			ul.append('<li class="list-group-item iccid_ui_item" id="iccid_list_item-'+ candidate.val()+'">'+candidate.val()+'</li>');
			
			//add item in hidden iccid_list
			iccid_list_arr.push(candidate.val());
			
			//clean up array
			var filtered = iccid_list_arr.filter(function (el) {
			  return el != null && el != "";
			});
			//replace hidden iccid_list
			$('#iccid_list').val(filtered.join(","))
			
			//clear iccid input field
			$('#iccid').val('');
			
			return false;
		});
		
		//button add iccid to list
		$('#clear_iccid_list_btn').click(function() {	
			//remove UI list
			$(".iccid_ui_item").remove();
			
			//remove hidden list
			$('#iccid_list').val('');
			
		return false;
		});
		
		//Clone button
		$('#button-clone').click(function() {
			$('#cloneActionModal').modal('show');	

			return false;
		});
		
		//clone-action proceed button
		$('#clone-action-proceed').click(function(e) {
			e.preventDefault();
			
			let validationError = false;
			const validationErrorMessage = [];
			var valueIccidArr = [];
			var valueMSISDNArr = [];
			var valueIMSIArr = [];
			
			//loop through 10 lines to collect values
			for (let i = 1; i <= 10; i++) {
				//if iccid is not empty, we push into array
				if ($("#new_iccid-"+i).val().trim() != '') {
					//push values into arrays
					valueIccidArr[i] = $("#new_iccid-"+i).val().trim();
					valueMSISDNArr[i] = $("#new_msisdn-"+i).val().trim();
					valueIMSIArr[i] = $("#new_imsi-"+i).val().trim();
					
					//validate - numeric values only
					if (!/^\d+(,\d+)*$/.test(valueIccidArr[i])){
						validationError = true;
						validationErrorMessage.push("ICCID-"+i+" must contain only numeric values.");
					}
					
					if (valueMSISDNArr[i] !='' & !/^\d+(,\d+)*$/.test(valueMSISDNArr[i])){
						validationError = true;
						validationErrorMessage.push("MSISDN-"+i+" must contain only numeric values.");
					}
					
					if (valueIMSIArr[i] !='' & !/^\d+(,\d+)*$/.test(valueIMSIArr[i])){
						validationError = true;
						validationErrorMessage.push("IMSI-"+i+" must contain only numeric values.");
					}
				}
				else {
					//if ICCID for the row is empty, we clear out the MSISDN and IMSI value to ensure nothing invalid will be submitted
					$("#new_iccid-"+i).val('');
					$("#new_msisdn-"+i).val('');
					$("#new_imsi-"+i).val('');
				}
			}
			
			if (validationError) {
				alert(validationErrorMessage.join("\n"));
				return false;
			}
			
			//validate admin comment
			// project, description, misc_mod, admin_comment - No <script> tags
			const noScriptTagRegex = /<script.*?>/i;
			const valueAdminComment = $('#clone_admin_comment').val().trim();
			
			if (valueAdminComment && noScriptTagRegex.test(valueAdminComment)) {
				alert("Admin Comment cannot contain script tags.");
				return false;
			}
						
			//save admin comment before saving the form
			$('#clone-action-admin-comment').val($('#clone_admin_comment').val());
			
			//get all sim assignment fields
			var linesArr = [];
			for (let i = 1; i <= 10; i++) {
				var new_iccid = $('#new_iccid-'+i).val();
				
				//if we have an iccid, then we collect other data too
				if (new_iccid.trim() !='') {
					var new_msisdn = $('#new_msisdn-'+i).val();
					var new_imsi = $('#new_imsi-'+i).val();
					
					//we format it into a string and store into array
					linesArr[i] = new_iccid+"-"+new_msisdn+"-"+new_imsi;
				}				
			}
			
			var filteredArr = linesArr.filter(function (el) {
			  return el != null;
			});
			
			var finalStr = filteredArr.join(",");
			
			//do we have anything to clone?
			if (finalStr.length > 0 ) {
			
				$('#clone-action-new_assignments').val(finalStr);

				$('#form-clone_action').submit();
			}
			else {
				alert('Please provide at least one line with ICCID.');
				return false;
			}
		});
		
		//-----------------------------------------
		// Validate data
		//-----------------------------------------
		$('.validate').click(function(e) { 
			e.preventDefault();
			var _pass = true;
			$('#<?php echo _Q_VAR_TASK;?>').val('submit');

			//if ($(this).attr('id') == 'button-save-email') {
				//$('#<?php echo _Q_VAR_ACTION;?>').val('sim_assignment_form_save_and_email');
			//}
			//else {
				$('#<?php echo _Q_VAR_ACTION;?>').val('sim_assignment_form_save');
			//}
			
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
			const valueMsisdn = $("#msisdn").val();
			const valueRequestor = $("#requestor").val();
			const valueSimCategory = $("#sim_category").val();
			const valueIntCalling = $("#int_calling").val();
			const valueImsi = $("#imsi").val();
			const valueCurrentSimUser = $("#current_sim_user").val();
			const valueSimType = $("#sim_type").val();
			const valueIntVoiceRoam = $("#int_voice_roam").val();
			const valueGivenOut = $("#given_out").val();
			const valueVip = $("#Vip").val();
			const valueCurrentRate = $("#current_rate").val();
			const valueIntDataRoam = $("#int_data_roam").val();
			const valueIccid = $("#iccid_list").val() || $("#iccid").val();
			const valueExpireDate = $("#expire_date").val();
			const valueBan = $("#ban").val();
			const value5g = $("#5g").val();
			const valueSimStatus = $("#sim_status").val();
			const valueProject = $("#project").val();
			const valueDescription = $("#description").val();
			const valueMiscMod = $("#misc_mod").val();
			const valueAdminComment = $("#admin_comment").val();

			// Validation Rules

			// msisdn - Only numbers
			if (valueMsisdn && !/^\d+$/.test(valueMsisdn)) {
				validationError = true;
				validationErrorMessage.push("MSISDN can only contain numbers.");
			}

			// requestor - Alphabets and spaces only
			if (valueRequestor && !/^[' a-zA-Z]+$/.test(valueRequestor)) {
				validationError = true;
				validationErrorMessage.push("Requestor can only contain alphabets, apostrophes (') and spaces.");
			}

			// sim_category - Accepted values: ['POSTPAID', 'Prepaid_MVNOs', 'Jasper', 'Lab']
			const allowedSimCategories = ['POSTPAID', 'Prepaid_MVNOs', 'Jasper', 'Lab'];
			if (valueSimCategory && !allowedSimCategories.includes(valueSimCategory)) {
				validationError = true;
				validationErrorMessage.push("SIM Category must be one of 'POSTPAID', 'Prepaid_MVNOs', 'Jasper', or 'Lab'.");
			}

			// int_calling - Can be 0 or 1
			if (valueIntCalling && !/^[01]$/.test(valueIntCalling)) {
				validationError = true;
				validationErrorMessage.push("Int Calling can only be 0 or 1.");
			}

			// imsi - Only numbers
			if (valueImsi && !/^\d+$/.test(valueImsi)) {
				validationError = true;
				validationErrorMessage.push("IMSI can only contain numbers.");
			}

			// current_sim_user - Only numbers
			if (valueCurrentSimUser && !/^\d+$/.test(valueCurrentSimUser)) {
				validationError = true;
				validationErrorMessage.push("Current SIM User can only contain numbers.");
			}

			// sim_type - Only numbers
			if (valueSimType && !/^\d+$/.test(valueSimType)) {
				validationError = true;
				validationErrorMessage.push("SIM Type can only contain numbers.");
			}

			// int_voice_roam - Can be 0 or 1
			if (valueIntVoiceRoam && !/^[01]$/.test(valueIntVoiceRoam)) {
				validationError = true;
				validationErrorMessage.push("Int Voice Roam can only be 0 or 1.");
			}

			// given_out - Date format mm/dd/yyyy
			if (valueGivenOut && !/^(0[1-9]|1[0-2])\/(0[1-9]|[12][0-9]|3[01])\/\d{4}$/.test(valueGivenOut)) {
				validationError = true;
				validationErrorMessage.push("Given Out must be in the format mm/dd/yyyy.");
			}

			// Vip - Can be 0 or 1
			if (valueVip && !/^[01]$/.test(valueVip)) {
				validationError = true;
				validationErrorMessage.push("VIP can only be 0 or 1.");
			}

			// current_rate - Alphanumeric and slash
			if (valueCurrentRate && !/^[/ a-zA-Z0-9]+$/.test(valueCurrentRate)) {
				validationError = true;
				validationErrorMessage.push("Current Rate can only be alphanumeric and slash (/).");
			}

			// int_data_roam - Can be 0 or 1
			if (valueIntDataRoam && !/^[01]$/.test(valueIntDataRoam)){
				validationError = true;
				validationErrorMessage.push("Int Data Roam can only be 0 or 1.");
			}

			// iccid - Mandatory, must be a number
			if (!valueIccid) {
				validationError = true;
				validationErrorMessage.push("Please provide at least 1 ICCID.");
			} else if (!/^\d+(,\d+)*$/.test(valueIccid)) {
				validationError = true;
				validationErrorMessage.push("ICCID must contain only numeric values.");
			}

			// expire_date - Date format mm/dd/yyyy
			if (valueExpireDate && !/^(0[1-9]|1[0-2])\/(0[1-9]|[12][0-9]|3[01])\/\d{4}$/.test(valueExpireDate)) {
				validationError = true;
				validationErrorMessage.push("Expire Date must be in the format mm/dd/yyyy.");
			}

			// Ban - Only numbers
			if (valueBan && !/^\d+$/.test(valueBan)) {
				validationError = true;
				validationErrorMessage.push("BAN can only contain numbers.");
			}

			// 5g - Can be 0 or 1
			if (value5g && !/^[01]$/.test(value5g)) {
				validationError = true;
				validationErrorMessage.push("5G can only be 0 or 1.");
			}

			// sim_status - Accepted values: ['active', 'cancelled', 'not activated', 'suspended']
			const allowedSimStatuses = ['active', 'cancelled', 'not activated', 'suspended'];
			if (valueSimStatus && !allowedSimStatuses.includes(valueSimStatus.toLowerCase())) {
				validationError = true;
				validationErrorMessage.push("SIM Status must be one of 'active', 'cancelled', 'not activated', or 'suspended'.");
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
				// If no validation errors, submit the form
				$('#form-create').submit();
			}
		});	//End validation
	});
});

</script>