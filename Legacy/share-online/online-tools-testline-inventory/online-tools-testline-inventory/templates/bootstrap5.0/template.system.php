<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $preferences;
global $data_tables;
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
							<li class="breadcrumb-item active" aria-current="page">System Tables</li>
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
					<!--SYSTEM TABLE-->
					<ul class="list-group mb-3">
						<li class="list-group-item list-group-item-secondary">
							<h6 class="m-0">System Summary</h6>
						</li>
						<li class="list-group-item">
							<div class="container-fluid">
								<div class="row fs-6 py-2">
									<div class="col ">
										<a class="btn btn-outline-secondary btn-sm" href="<?php echo http_get_link('users',array('do'=>'main'));?>">Users</a>
										<i class="bi-three-dots-vertical"></i>
										Active <span class="badge alert-success"><?php echo $data_tables['users']['active'];?></span>
										Inactive <span class="badge alert-danger"><?php echo $data_tables['users']['inactive'];?></span>
									</div>
									<div class="col">
										<a class="btn btn-outline-secondary btn-sm" href="<?php echo http_get_link('system',array('do'=>'user_group'));?>">User Group</a>
										<i class="bi-three-dots-vertical"></i>
										<span class="badge alert-success"><?php echo count($data_tables['user_group']);?></span>
									</div>
								</div>
								
								<div class="row fs-6 py-2">
									<div class="col ">								
										<a class="btn btn-outline-secondary btn-sm" href="<?php echo http_get_link('system',array('do'=>'sim_assignments','filter-status'=>'0','filter-current_sim_user'=>'0','filter-sim_category'=>'0'));?>">SIM Assignments</a>
										<br/>
										<i class="bi-three-dots-vertical"></i>
										
										<a class="link-dark" href="<?php echo http_get_link('system', array('do'=>'sim_assignments','filter'=>'true','filter-status'=>'active','filter-current_sim_user'=>'0','filter-sim_category'=>'0'));?>">Active</a>
										<span class="badge alert-success"><?php echo $data_tables['sim_assignments']['active'];?></span>
										
										[
										<a class="link-dark" href="<?php echo http_get_link('system', array('do'=>'sim_assignments','filter'=>'true','filter-status'=>'active','filter-current_sim_user'=>'0','filter-sim_category'=>'POSTPAID'));?>">POSTPAID</a>
										<span class="badge alert-secondary"><?php echo $data_tables['sim_assignments']['active_postpaid'];?></span>
										/
										<a class="link-dark" href="<?php echo http_get_link('system', array('do'=>'sim_assignments','filter'=>'true','filter-status'=>'active','filter-current_sim_user'=>'0','filter-sim_category'=>'Jasper'));?>">Jasper</a>
										<span class="badge alert-secondary"><?php echo $data_tables['sim_assignments']['active_jasper'];?></span>
										/
										<a class="link-dark" href="<?php echo http_get_link('system', array('do'=>'sim_assignments','filter'=>'true','filter-status'=>'active','filter-current_sim_user'=>'0','filter-sim_category'=>'Lab'));?>">Lab</a>
										<span class="badge alert-secondary"><?php echo $data_tables['sim_assignments']['active_lab'];?></span>
										/
										<a class="link-dark" href="<?php echo http_get_link('system', array('do'=>'sim_assignments','filter'=>'true','filter-status'=>'active','filter-current_sim_user'=>'0','filter-sim_category'=>'Prepaid_MVNOs'));?>">Prepaid_MVNOs</a>
										<span class="badge alert-secondary"><?php echo $data_tables['sim_assignments']['active_prepaid_mvnos'];?></span>
										]
										
										<br/>
										<i class="bi-three-dots-vertical"></i>
										
										<a class="link-dark" href="<?php echo http_get_link('system', array('do'=>'sim_assignments','filter'=>'true','filter-status'=>'suspended','filter-current_sim_user'=>'0','filter-sim_category'=>'0'));?>">Suspended</a>
										<span class="badge alert-warning"><?php echo $data_tables['sim_assignments']['suspended'];?></span>
										
										[
										<a class="link-dark" href="<?php echo http_get_link('system', array('do'=>'sim_assignments','filter'=>'true','filter-status'=>'suspended','filter-current_sim_user'=>'0','filter-sim_category'=>'POSTPAID'));?>">POSTPAID</a>
										<span class="badge alert-secondary"><?php echo $data_tables['sim_assignments']['suspended_postpaid'];?></span>
										/
										<a class="link-dark" href="<?php echo http_get_link('system', array('do'=>'sim_assignments','filter'=>'true','filter-status'=>'suspended','filter-current_sim_user'=>'0','filter-sim_category'=>'Jasper'));?>">Jasper</a>
										<span class="badge alert-secondary"><?php echo $data_tables['sim_assignments']['suspended_jasper'];?></span>
										/
										<a class="link-dark" href="<?php echo http_get_link('system', array('do'=>'sim_assignments','filter'=>'true','filter-status'=>'suspended','filter-current_sim_user'=>'0','filter-sim_category'=>'Lab'));?>">Lab</a>
										<span class="badge alert-secondary"><?php echo $data_tables['sim_assignments']['suspended_lab'];?></span>
										/
										<a class="link-dark" href="<?php echo http_get_link('system', array('do'=>'sim_assignments','filter'=>'true','filter-status'=>'suspended','filter-current_sim_user'=>'0','filter-sim_category'=>'Prepaid_MVNOs'));?>">Prepaid_MVNOs</a>
										<span class="badge alert-secondary"><?php echo $data_tables['sim_assignments']['suspended_prepaid_mvnos'];?></span>
										]
										
									</div>
									<div class="col ">
										<a class="btn btn-outline-secondary btn-sm" href="<?php echo http_get_link('system',array('do'=>'ban'));?>">BANs</a>
										<i class="bi-three-dots-vertical"></i>
										Active <span class="badge alert-success"><?php echo count($data_tables['ban']['active']);?></span>
										Inactive <span class="badge alert-danger"><?php echo (empty($data_tables['ban']['inactive']))?'0':count($data_tables['ban']['inactive']);?></span>
									</div>
								</div>
								
								<div class="row fs-6 py-2">
									<div class="col">
										Receive Admin Email Notifications
										<i class="bi-three-dots-vertical"></i>
										<?php 
										foreach($data_tables['admin_email']['users'] AS $_key =>  $_uData) { ?>
											<span class="badge alert-secondary"><?php echo $_uData['firstname'].' '.$_uData['lastname'];?></span>
										<?php } ?>
										
									</div>
									<div class="col">
										<a class="btn btn-outline-secondary btn-sm" id='sim_expiry_range_btn' >SIM Expiry Range</a>										
										<i class="bi-three-dots-vertical"></i>
										<span class="badge alert-primary"><?php echo config_load('sim_expiry_range');?> Days</span>
											
									</div>
								</div>
							</div>
						</li>
					</ul>
					<!--SYSTEM TABLE END-->
					
					<!--Change SIM EXPIRY RANGE FORM-->
					<form class="form" name="form-change_sim_expiry_range_action" id="form-change_sim_expiry_range_action" action="<?php echo http_get_link('system',array());?>" method="post">
						<?php echo html_input_hiddens( array( _Q_VAR_ID =>'') );?>
						<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'system_change_sim_expiry_range') );?>
						<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
						<?php echo html_input_hiddens( array('new_sim_expiry_range' =>'') );?>
						<?php echo html_input_hiddens( array('return' =>'main') );?>			
						<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />	
					</form>
					<!--Change SIM EXPIRY RANGE FORM END-->
					
					<!--MODAL-->
					<div class="modal fade " tabindex="-1" id="change_sim_expiry_range">
						<div class="modal-dialog modal-xl">
							<div class="modal-content">
								<div class="modal-header">
									<h5 class="modal-title">SIM Expiry Range - Modify</h5>
									<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
								</div>
								<div class="modal-body">
									<div class="row g-3 align-items-center">
										<div class="col-auto">
											<label for="new_sim_expiry_range" class="col-form-label">New SIM Expiry Range</label>
										</div>
										<div class="col-auto">
											<input type="new_sim_expiry_range" id="new_sim_expiry_range_input" class="form-control" onkeyup="if (/\D/g.test(this.value)) this.value = this.value.replace(/\D/g,'')" maxlength="3">
										</div>
										<div class="col-auto">
											<span id="passwordHelpInline" class="form-text">
												Days
											</span>
										</div>
									</div>
								</div>
									
								<div class="modal-footer">
									<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
									<button type="button" id="change_sim_expiry_range-action-proceed" class="btn btn-success">Save</button>
								</div>
							</div>
						</div>
					</div>
					<!--MODAL END-->
				</div>
			</div>					
			<?php template_load( 'footer' ); ?>
			<script type="text/javascript">
			$(document).ready(function(){
				//Change SIM button
				$("#sim_expiry_range_btn").click(function() {					
					$('#change_sim_expiry_range').modal('show');	

					return false;
				});

				//SIM expiry range change proceed button
				$('#change_sim_expiry_range-action-proceed').click(function() {
					//check if we have a valid date value
					var new_range = $("#new_sim_expiry_range_input").val();

					if (new_range > 0 && new_range <= 365) {
						//update form hidden value
						$('#new_sim_expiry_range').val(new_range);
						
						//submit form
						$('#form-change_sim_expiry_range_action').submit();
					}
					else {
						alert('Please provide a value from 1-365.');
					}
					
					return false;
					
				});			
			});
			</script>