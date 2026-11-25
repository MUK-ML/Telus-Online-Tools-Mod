<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $preferences,$pagination;
global $data_sim_assignments_users, $data_sim_assignments,$data_extra_url, $data_carriers;
global $message;
#
template_load( 'header' );
#Some variables
/** @var System $parent */
$_f_cols 		= $parent->_f_columns_sim_assignments;
$_f_default = (int)$parent->_f_default;	
$_f_order 	= $parent->_f_order;
$_extra_url = $data_extra_url;
?>   
			<!-- BREADCRUMB AND MESSAGES -->
			<div class="breadcrumb-wrapper">
				<div class="container-fluid p-3">
					<nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
						<ol class="breadcrumb m-0 ps-3">
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('index',array('do'=>'main'));?>">Home</a></li>
							<li class="breadcrumb-item">Admin Panel</li>
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('system',array('do'=>'main'));?>">System Tables</a></li>
							<li class="breadcrumb-item active" aria-current="page">SIM Assignments</a></li>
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
								<form name="form-filter"  id="form-filter" action="<?php echo http_get_link('system',array('do'=>'sim_assignments'));?>" method="post">
									<input type="hidden" name="filter" id="filter" value="true" />
									<div class="input-group mb-3">										
										<label class="input-group-text" for="filter-status">Status</label>
										<select class="form-select" name="filter-status" id="filter-status" style="vertical-align: middle;">
											<option value="">All</option>											
											<option value="active" <?php echo (htmlspecialchars(http_get_var('filter-status'), ENT_QUOTES, 'UTF-8') == 'active'?'selected':'');?>>Active</option>
											<option value="cancelled" <?php echo (htmlspecialchars(http_get_var('filter-status'), ENT_QUOTES, 'UTF-8') == 'cancelled'?'selected':'');?>>Cancelled</option>
											<option value="not activated" <?php echo (htmlspecialchars(http_get_var('filter-status'), ENT_QUOTES, 'UTF-8') == 'not activated'?'selected':'');?>>Not Activated</option>
											<option value="suspended" <?php echo (htmlspecialchars(http_get_var('filter-status'), ENT_QUOTES, 'UTF-8') == 'suspended'?'selected':'');?>>Suspended</option>
										</select>
										<label class="input-group-text" for="filter-sim_category">SIM Category</label>
										<select class="form-select" name="filter-sim_category" id="filter-sim_category" style="vertical-align: middle;">
											<option value="">All</option>											
											<option value="POSTPAID" <?php echo (htmlspecialchars(http_get_var('filter-sim_category'), ENT_QUOTES, 'UTF-8') == 'POSTPAID'?'selected':'');?>>POSTPAID</option>
											<option value="Prepaid_MVNOs" <?php echo (htmlspecialchars(http_get_var('filter-sim_category'), ENT_QUOTES, 'UTF-8') == 'Prepaid_MVNOs'?'selected':'');?>>Prepaid_MVNOs</option>
											<option value="Jasper" <?php echo (htmlspecialchars(http_get_var('filter-sim_category'), ENT_QUOTES, 'UTF-8') == 'Jasper'?'selected':'');?>>Jasper</option>
											<option value="Lab" <?php echo (htmlspecialchars(http_get_var('filter-sim_category'), ENT_QUOTES, 'UTF-8') == 'Lab'?'selected':'');?>>Lab</option>
										</select>
										<label class="input-group-text" for="filter-carrier">Carrier</label>
										<select class="form-select" name="filter-carrier" id="filter-carrier" style="vertical-align: middle;">
											<option value="">All</option>											
										<?php 
											foreach($data_carriers AS $_cid => $_cdata) { ?>
												<option value="<?php echo $_cid;?>" <?php echo (http_get_var('filter-carrier') == $_cid?'selected':'');?>><?php echo $_cdata['carrier_name'];?></option>
										<?php } ?>
										</select>
										<label class="input-group-text" for="filter-current_sim_user">Current User</label>
										<select class="form-select" name="filter-current_sim_user" id="filter-current_sim_user" style="vertical-align: middle;">
											<option value="">All</option>	
										<?php 
											foreach($data_sim_assignments_users AS $_uid => $_uname) { ?>
												<option value="<?php echo $_uid;?>" <?php echo (http_get_var('filter-current_sim_user') == $_uid?'selected':'');?>><?php echo $_uname;?></option>
										<?php } ?>
										</select>
										<!--
										<label class="input-group-text" for="filter-date_range">Date Range</label>
										<select class="form-select" name="filter-date_range" id="filter-date_range" style="vertical-align: middle;">
											<option value="0">All</option>											
											<option value="1" <?php echo (http_get_var('filter-date_range') == '1'?'selected':'');?>>Range</option>
										</select>
										<input autocomplete="off" type="text" class="form-control required" name="filter-date_range-start" id="filter-date_range-start" value="<?php echo http_get_var('filter-date_range-start');?>">
										<label class="input-group-text" for="filter-date_range"> To </label>
										<input autocomplete="off" type="text" class="form-control required" name="filter-date_range-end" id="filter-date_range-end" value="<?php echo http_get_var('filter-date_range-end');?>">
										-->
										<button type="submit" class="btn btn-primary" id="filter-submit"><?php echo string_get_word('Filter');?></button>
										<a class="btn btn-secondary" href="<?php echo http_get_link('system',array('do'=>'sim_assignments','filter-status'=>'0','filter-current_sim_user'=>'0','filter-sim_category'=>'0'));?>" role="button"><?php echo string_get_word('Reset');?></a>
									</div>
								</form>
							</div>
							
								<div class="col-12 text-end">
								<form id="string_filter" action="<?php echo http_get_link('system',array('do'=>'sim_assignments'));?>" method="post">
									<div class="input-group mb-3">
										<span class="input-group-text">ICCID</span>
										<input type="text" value="<?php echo htmlspecialchars($_extra_url["search_iccid"], ENT_QUOTES, 'UTF-8');?>" class="form-control" id="search_iccid" name="search_iccid" placeholder="<?php echo string_get_word('ICCID');?>">
										
										<span class="input-group-text">MSISDN</span>
										<input type="text" value="<?php echo htmlspecialchars($_extra_url["search_msisdn"], ENT_QUOTES, 'UTF-8');?>" class="form-control" id="search_msisdn" name="search_msisdn" placeholder="<?php echo string_get_word('MSISDN');?>">
										
										<span class="input-group-text">IMSI</span>
										<input type="text" value="<?php echo htmlspecialchars($_extra_url["search_imsi"], ENT_QUOTES, 'UTF-8');?>" class="form-control" id="search_imsi" name="search_imsi" placeholder="<?php echo string_get_word('IMSI');?>">
										
										<span class="input-group-text">BAN</span>
										<input type="text" value="<?php echo htmlspecialchars($_extra_url["search_ban"], ENT_QUOTES, 'UTF-8');?>" class="form-control" id="search_ban" name="search_ban" placeholder="<?php echo string_get_word('BAN');?>">
									</div>
									<div class="input-group mb-3">					
										
										<span class="input-group-text">Requestor</span>
										<input type="text" value="<?php echo htmlspecialchars($_extra_url["search_requestor"], ENT_QUOTES, 'UTF-8');?>" class="form-control" id="search_requestor" name="search_requestor" placeholder="<?php echo string_get_word('Requestor');?>">
										
										<span class="input-group-text">VIP</span>
										<select class="form-select" name="search_vip" id="search_vip" style="vertical-align: middle;">
											<option value="">---</option>	
											<option <?php echo ($_extra_url['search_vip']=="1")?'selected':'';?> value="1">Yes</option>
											<option <?php echo ($_extra_url['search_vip']=="0")?'selected':'';?> value="0">No</option>												
										</select>
										
										<span class="input-group-text">Project</span>
										<input type="text" value="<?php echo htmlspecialchars($_extra_url["search_project"], ENT_QUOTES, 'UTF-8');?>" class="form-control" id="search_project" name="search_project" placeholder="<?php echo string_get_word('Project');?>">
										
										<button type="button" class="btn btn-primary" onclick="handleSearch();"><?php echo string_get_word('Search');?></button>
									</div>
								</form>
								</div>
							
						</div>
					</div>
					<!-- END FILTERS -->
					
					<!-- LIST ACTION BUTTONS -->
					<div class="container-fluid">
						<div class="row">
							<div class="col-md-6">
								<div class="btn-group" role="group" aria-label="Button group with nested dropdown">
									<a type="button" href="<?php echo http_get_link('system',array('do'=>'sim_assignment_form'));?>" class="btn btn-primary"><i class="bi-plus"></i> Add New</a>
								</div>
								<div class="btn-group" role="group" aria-label="Button group with nested dropdown">
									<a type="button" href='<?php echo http_get_link("system",array("do"=>"sim_assignment_export","extra_url"=> json_encode($_extra_url)));?>' class="btn btn-success"><i class="bi-download"></i> Export</a>
								</div>
								<div class="btn-group" role="group" aria-label="Button group with nested dropdown">
									<a type="button" id='edit_group' class="btn btn-secondary"><i class="bi-files"></i> Edit Group</a>
								</div>
								<div class="btn-group" role="group" aria-label="Button group with nested dropdown">
									<a type="button" id='set_sim_delete' class="btn btn-danger"><i class="bi-trash"></i>Delete Group</a>
								</div>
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
						<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="sim_assignments" />
						<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />
						<input type="hidden" name="<?php echo _Q_VAR_ID;?>" id="<?php echo _Q_VAR_ID;?>" value="0" />	
						<table class="table table-striped table-hover table-bordered align-middle">
							 <thead>
								<tr>
									<th scope="col" width="20px">
										<input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" />
									</th>
									<th scope="col" width="">
										<a href="<?php echo http_order_link_with_action('sim_assignments', 1,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt="">ICCID</a>
										<i class="bi-<?php echo app_order_icon( 1,$_f_cols,$_f_default,$_f_order );?>"></i>
									</th>
									<th scope="col" width="">
										<a href="<?php echo http_order_link_with_action('sim_assignments', 2,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt="">MSISDN</a>
										<i class="bi-<?php echo app_order_icon( 2,$_f_cols,$_f_default,$_f_order );?>"></i>
									</th>
									<th scope="col" width="">
										<a href="<?php echo http_order_link_with_action('sim_assignments', 3,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt="">IMSI</a>
										<i class="bi-<?php echo app_order_icon( 3,$_f_cols,$_f_default,$_f_order );?>"></i>
									</th>
									<th scope="col" width="">
										
										<a href="<?php echo http_order_link_with_action('sim_assignments', 4,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt="">BAN</a>
										<i class="bi-<?php echo app_order_icon( 4,$_f_cols,$_f_default,$_f_order );?>"></i>
									</th>
									<th scope="col" width="" class="">
										<a href="<?php echo http_order_link_with_action('sim_assignments', 5,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt="">Status</a>
										<i class="bi-<?php echo app_order_icon( 5,$_f_cols,$_f_default,$_f_order );?>"></i>
									</th>					
									<th scope="col" width="" class="">
										<a href="<?php echo http_order_link_with_action('sim_assignments', 6,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt="">SIM Type</a>
										<i class="bi-<?php echo app_order_icon( 6,$_f_cols,$_f_default,$_f_order );?>"></i>
									</th>	
									<th scope="col" width="">
										<a href="<?php echo http_order_link_with_action('sim_assignments', 7,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt="">Requestor</a>
										<i class="bi-<?php echo app_order_icon( 7,$_f_cols,$_f_default,$_f_order );?>"></i>
									</th>
									<th scope="col" width="">										
										<a href="<?php echo http_order_link_with_action('sim_assignments', 8,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt="">Current User</a>
										<i class="bi-<?php echo app_order_icon( 8,$_f_cols,$_f_default,$_f_order );?>"></i>
									</th>
									<th scope="col" width="">
										<a href="<?php echo http_order_link_with_action('sim_assignments', 9,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt="">VIP</a>
										<i class="bi-<?php echo app_order_icon( 9,$_f_cols,$_f_default,$_f_order );?>"></i>
									</th>
									<th scope="col" width="">
										<a href="<?php echo http_order_link_with_action('sim_assignments', 10,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt="">Project</a>
										<i class="bi-<?php echo app_order_icon( 10,$_f_cols,$_f_default,$_f_order );?>"></i>
									</th>
									<th scope="col" width="">
										<a href="<?php echo http_order_link_with_action('sim_assignments', 11,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt="">Expire Date</a>
										<i class="bi-<?php echo app_order_icon( 11,$_f_cols,$_f_default,$_f_order );?>"></i>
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
								if( count((array)$data_sim_assignments) > 0 ){
									foreach( $data_sim_assignments as $_id => $_item )
									{					
									/**/
									/**/
									?>								
										<tr class="">
											<td id=""><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo htmlspecialchars($_item['iccid'], ENT_QUOTES, 'UTF-8');?>" class="sel-all" value="<?php echo htmlspecialchars($_item['iccid'], ENT_QUOTES, 'UTF-8');?>" /></td>
											<td id=""><?php echo htmlspecialchars($_item['iccid'], ENT_QUOTES, 'UTF-8');?></td>
											<td id=""><?php echo $_item['msisdn'];?></td>
											<td id=""><?php echo $_item['imsi'];?></td>
											<td id=""><?php echo $_item['ban'];?></td>
											<td id=""><?php echo $_item['sim_status'];?></td>
											<td id=""><?php echo $_item['sim_type_name'];?></td>
											<td id=""><?php echo $_item['requestor'];?></td>
											<td id=""><?php echo $_item['current_user_firstname'].' '.$_item['current_user_lastname'];?></td>
											<td id=""><?php echo ($_item['vip']==1)?'Yes':'No';?></td>
											<td id=""><?php echo $_item['project'];?></td>
											<td id=""><?php echo htmlspecialchars($_item['expire_date'], ENT_QUOTES, 'UTF-8');?></td>
											
											<td class="text-center">								
												<div class=''>
												<div class="btn-group btn-group-sm">									  
													<a href="<?php echo http_get_link('system',array('do'=>'sim_assignment_form','id'=>$_item['iccid']));?>" class="btn btn-primary"><i class="bi-gear bi-xs"></i>Edit</a>
													<button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
														<span class="visually-hidden">Toggle Dropdown</span>
													</button>
													<ul class="dropdown-menu">
														<li>
															<a href="<?php echo http_get_link('system',array('do'=>'sim_assignment_form','id'=>$_item['iccid']));?>" id="" class="dropdown-item " rel="" title=""><i class="bi-gear"></i>Edit</a>
														</li>
														<li>
															<a href="#" id="change_sim_assignment-<?php echo htmlspecialchars($_item['iccid'], ENT_QUOTES, 'UTF-8');?>" class="dropdown-item " ><i class="bi-files"></i>Change SIM</a>
														</li>
														<li>
															<a href="#" id="delete_sim_assignment-<?php echo htmlspecialchars($_item['iccid'], ENT_QUOTES, 'UTF-8');?>" class="dropdown-item " ><i class="bi-trash"></i>Delete SIM</a>
														</li>
														<!--
														<li>
															<a id="copy_sim_assignment-<?php echo htmlspecialchars($_item['iccid'], ENT_QUOTES, 'UTF-8');?>" class="dropdown-item " ><i class="bi-files"></i>Copy</a>
														</li>
														-->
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
						</form>
					</div>
					<!--END TABLE-->
				</div>
				
				<!--BULK ACTION FORM-->
				<form class="form" name="form-bulk_action" id="form-bulk_action" action="<?php echo http_get_link('system',array());?>" method="post">
					<?php echo html_input_hiddens( array( _Q_VAR_ID =>(int)$data_users['user_id'] ) );?>
					<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'sim_assignment_bulk_action_save') );?>
					<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
					<?php echo html_input_hiddens( array('bulk-action-type' =>'') );?>
					<?php echo html_input_hiddens( array('bulk-action-selections' =>'') );?>
					<?php echo html_input_hiddens( array('bulk-action-admin-comment' =>'') );?>
					<?php echo html_input_hiddens( array('return' =>'sim_assignments') );?>
					<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />	
				</form>
				
				<form class="form" name="form-edit_group" id="form-edit_group" action="<?php echo http_get_link('system',array());?>" method="post">
					<?php echo html_input_hiddens( array( _Q_VAR_ID =>(int)$data_users['user_id'] ) );?>
					<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'sim_assignment_edit_group') );?>
					<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
					<?php echo html_input_hiddens( array('edit_group-selections' =>'') );?>
					<?php echo html_input_hiddens( array('return' =>'sim_assignments') );?>
				</form>
				<!--BULK ACTION FORM END-->
				
				<!--Change SIM ACTION FORM-->
				<form class="form" name="form-change_sim_action" id="form-change_sim_action" action="<?php echo http_get_link('system',array());?>" method="post">
					<?php echo html_input_hiddens( array( _Q_VAR_ID =>'') );?>
					<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'sim_assignment_change_sim') );?>
					<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
					<?php echo html_input_hiddens( array('change_sim-action-original_iccid' =>'') );?>
					<?php echo html_input_hiddens( array('change_sim-action-new_iccid' =>'') );?>
					<?php echo html_input_hiddens( array('change_sim-action-new_imsi' =>'') );?>
					<?php echo html_input_hiddens( array('change_sim-action-admin-comment' =>'') );?>
					<?php echo html_input_hiddens( array('return' =>'sim_assignments') );?>
					<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />	
				</form>
				<!--Change SIM ACTION FORM END-->
				<!--VALIDATION ERROR MODAL-->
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
								<h5 class="modal-title">SIM Assignments - Action</h5>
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
				
				<div class="modal fade " tabindex="-1" id="changeSIMActionModal">
					<div class="modal-dialog modal-xl">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">SIM Assignments - Change SIM</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
							</div>
							<div class="modal-body" id="changeSIMActionModal-body">
								
							</div>
							<div class="modal-body">
								<label for='unique_fields' class="col-12">Please provide new ICCID and IMSI for the new SIM assignment.  Old SIM will be cancelled.</label>
								<table class="table">
									<thead>
										<tr>
											<th>ICCID (*Mandatory)</th>
											<th>IMSI</th>
										</tr>
									</thead>
									<tbody>
										<tr>
											<td><input id="change_sim-new_iccid" type="text" class="form-control"></td>
											<td><input id="change_sim-new_imsi" type="text" class="form-control"></td>
										</tr>
									</tbody>
								</table>
								<label for='admin_comment' class="col-6">Admin Comment (optional):</label>
								<div class="col-12">
									<textarea class="form-control" id="change_sim_admin_comment" rows="3"></textarea>
								</div>
							</div>
							<div class="modal-footer">
								<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
								<button type="button" id="changeSIM-action-proceed" class="btn btn-success">Proceed</button>
							</div>
						</div>
					</div>
				</div>
				<!--MODAL END-->
			</div>	
			<?php template_load( 'footer' ); ?>
			
			<!-- PLUGIN FOR DATEPICKER-->
			<script src="<?php echo template_get();?>/js/bootstrap-datepicker.min.js"></script>
			<link href="<?php echo template_get();?>/css/bootstrap-datepicker.min.css" rel="stylesheet">
			<!--PLUGIN FOR DATEPICKER END-->
			
			<script type="text/javascript">
				function handleSearch() {
					let validationError = false; // validationError to track if any validation fails
					let validationErrorMessage = []; // Array to store error messages

					const valueIccid = $("#search_iccid").val().trim();
					const valueMsisdn = $("#search_msisdn").val().trim();
					const valueImsi = $("#search_imsi").val().trim();
					const valueBan = $("#search_ban").val().trim();
					const valueRequestor = $("#search_requestor").val().trim();
					const valueVip = $("#search_vip").val().trim();
					const valueProject = $("#search_project").val().trim();

					// Validation Rules

					// valueIccid - Only numbers
					if (valueIccid && !/^\d+$/.test(valueIccid)) {
							validationError = true;
							validationErrorMessage.push("ICCID can only contain numbers.");
					}

					// valueMsisdn - Only numbers and '-'
					if (valueMsisdn && !/^[\d-]+$/.test(valueMsisdn)) {
							validationError = true;
							validationErrorMessage.push("MSISDN can only contain numbers and '-'.");
					}

					// valueImsi - Only numbers
					if (valueImsi && !/^\d+$/.test(valueImsi)) {
							validationError = true;
							validationErrorMessage.push("IMSI can only contain numbers.");
					}

					// valueBan - Only numbers
					if (valueBan && !/^\d+$/.test(valueBan)) {
							validationError = true;
							validationErrorMessage.push("BAN can only contain numbers.");
					}

					// valueRequestor - Alphabets, numbers, and spaces
					if (valueRequestor && !/^[a-zA-Z0-9 ]+$/.test(valueRequestor)) {
							validationError = true;
							validationErrorMessage.push("Requestor can only contain alphabets, numbers, and spaces.");
					}

					// valueVip - Only 0 or 1
					if (valueVip && !/^[01]$/.test(valueVip)) {
							validationError = true;
							validationErrorMessage.push("VIP can only be 0 or 1.");
					}

					// valueProject - Alphabets, numbers, spaces, special characters but no <script> tags
					if (valueProject && /<[^>]*script.*?>.*<\/.*script.*?>/i.test(valueProject) || /<.*?>/i.test(valueProject)) {
							validationError = true;
							validationErrorMessage.push("Project field cannot contain any tags.");
					}

					// If any validation failed, show alert
					if (validationError) {
						const errorHtml = `
							<ol>
								${validationErrorMessage.map((error) => `<li>${error}</li>`).join('')}
							</ol>
						`;
						$('#dynamicModal-body').html(errorHtml);
						$('#dynamicModal').modal('show');
					} else {
						$('#string_filter').submit();
					}
				}

			$(document).ready(function(){
				//disable ENTER button
				$('#string_filter').on('keypress', function(e) {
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
				$('#filter-date_range-start').datepicker({
					autoclose: true,
					todayHighlight: true
				});
				$('#filter-date_range-end').datepicker({
					autoclose: true,
					todayHighlight: true
				});
				
				//remove non-numeric characters from MSISDN field except wildcard character
				$('#search_msisdn').blur(function () {
					 $(this).val($(this).val().replace(/[^\d%]+/g,''));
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

					let validationError = false; // To track if any validation fails
					let validationErrorMessage = []; // Array to store error messages

					const valueStatus = $("#filter-status").val().trim();
					const valueSimCategory = $("#filter-sim_category").val().trim();
					const valueCarrier = $("#filter-carrier").val().trim();
					const valueSimUser = $("#filter-current_sim_user").val().trim();

					// Validation Rules

					// valueStatus - Accepted values: ['active', 'cancelled', 'not activated', 'suspended']
					const allowedStatusValues = ['active', 'cancelled', 'not activated', 'suspended'];
					if (valueStatus && !allowedStatusValues.includes(valueStatus.toLowerCase())) {
							validationError = true;
							validationErrorMessage.push("Status can only be 'active', 'cancelled', 'not activated', or 'suspended'.");
					}

					// valueSimCategory - Accepted values: ['POSTPAID', 'Prepaid_MVNOs', 'Jasper', 'Lab']
					const allowedSimCategories = ['POSTPAID', 'Prepaid_MVNOs', 'Jasper', 'Lab'];
					if (valueSimCategory && !allowedSimCategories.includes(valueSimCategory)) {
							validationError = true;
							validationErrorMessage.push("SIM Category can only be 'POSTPAID', 'Prepaid_MVNOs', 'Jasper', or 'Lab'.");
					}

					// valueCarrier - Accepted values: 1, 2, 3
					const allowedCarrierValues = ['1', '2', '3'];
					if (valueCarrier && !allowedCarrierValues.includes(valueCarrier)) {
							validationError = true;
							validationErrorMessage.push("Carrier can only be 1, 2, or 3.");
					}

					// valueSimUser - Only numbers
					if (valueSimUser && !/^\d+$/.test(valueSimUser)) {
							validationError = true;
							validationErrorMessage.push("SIM User can only contain numbers.");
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
						return;
					}
					
					//any dates provided? if not we set date_range=0
					$('#filter-date_range-start').val(($('#filter-date_range-start').val() ?? '').trim());
					$('#filter-date_range-end').val(($('#filter-date_range-end').val() ?? '').trim());
					
					if ($('#filter-date_range-start').val() == '' && $('#filter-date_range-end').val() =='') {
						$('#filter-date_range').val(0);
					}					
					
					$('#form-filter').submit();	
				});
	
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
				
				//active
				$('#set_sim_active').click(function() {
					var iccid_arr = [];
					$('input:checkbox.sel-all:checked').each(function() {
					   iccid_arr.push(this.value);
					});
					
					//do we have selected SIM?  if yes, we show modal ask for comments and confirmation
					if (iccid_arr.length > 0) {
						//prepare hidden fields data
						$('#bulk-action-type').val('active');
						$('#bulk-action-selections').val(iccid_arr.join(','));
						
						//prepare data for modal UI
						var html_str = '';
						html_str += "<b><u>Selected SIMs:</u></b><br/>";
						$.each(iccid_arr,(function(key,value) {
							html_str += value+"<br/>";
						}));
						html_str += "<br/><b><u>Action:</u></b> Set all SIM status to <b>Active</b>.  Would you like to proceed?";
						
						$('#bulkActionModal-body').html(html_str);
						$('#bulkActionModal').modal('show');
					}
					else {
						//show modal message - please select 1 or more SIM assignments
						$('#dynamicModal-body').html("Please select 1 or more SIM assignments");
						$('#dynamicModal').modal('show');	
					}		
				});
				
				//not activated
				$('#set_sim_not_activated').click(function() {
					var iccid_arr = [];
					$('input:checkbox.sel-all:checked').each(function() {
					   iccid_arr.push(this.value);
					});
					
					//do we have selected SIM?  if yes, we show modal ask for comments and confirmation
					if (iccid_arr.length > 0) {
						//prepare hidden fields data
						$('#bulk-action-type').val('not activated');
						$('#bulk-action-selections').val(iccid_arr.join(','));
						
						//prepare data for modal UI
						var html_str = '';
						html_str += "<b><u>Selected SIMs:</u></b><br/>";
						$.each(iccid_arr,(function(key,value) {
							html_str += value+"<br/>";
						}));
						html_str += "<br/><b><u>Action:</u></b> Set all SIM status to <b>Not Activated</b>.  Would you like to proceed?";
						
						$('#bulkActionModal-body').html(html_str);
						$('#bulkActionModal').modal('show');
					}
					else {
						//show modal message - please select 1 or more SIM assignments
						$('#dynamicModal-body').html("Please select 1 or more SIM assignments");
						$('#dynamicModal').modal('show');	
					}		
				});
				
				//delete
				$('#set_sim_delete').click(function() {
					var iccid_arr = [];
					$('input:checkbox.sel-all:checked').each(function() {
					   iccid_arr.push(this.value);
					});
					
					//do we have selected SIM?  if yes, we show modal ask for comments and confirmation
					if (iccid_arr.length > 0) {
						//prepare hidden fields data
						$('#bulk-action-type').val('del');
						$('#bulk-action-selections').val(iccid_arr.join(','));
						
						//prepare data for modal UI
						var html_str = '';
						html_str += "<b><u>Selected SIMs:</u></b><br/>";
						$.each(iccid_arr,(function(key,value) {
							html_str += value+"<br/>";
						}));
						html_str += "<br/><b><u>Action:</u></b> Delete all selected SIMs.  Would you like to proceed?";
						
						$('#bulkActionModal-body').html(html_str);
						$('#bulkActionModal').modal('show');
					}
					else {
						//show modal message - please select 1 or more SIM assignments
						$('#dynamicModal-body').html("Please select 1 or more SIM assignments");
						$('#dynamicModal').modal('show');	
					}		
				});
				
				//edit_group
				$('#edit_group').click(function() {
					var iccid_arr = [];
					$('input:checkbox.sel-all:checked').each(function() {
					   iccid_arr.push(this.value);
					});
					
					//do we have selected SIM?  if yes, we show modal ask for comments and confirmation
					if (iccid_arr.length > 0) {
						//prepare hidden fields data
						$('#edit_group-selections').val(iccid_arr.join(','));
						
						//submit form
						$('#form-edit_group').submit();
					}
					else {
						//show modal message - please select 1 or more SIM assignments
						$('#dynamicModal-body').html("Please select 1 or more SIM assignments");
						$('#dynamicModal').modal('show');	
					}		
				});
				
				//copy sim assignments
				$('a[id^="copy_sim_assignment-"]').click(function() {
					var idArr = $(this).attr('id').split('-');
					var master_iccid = idArr[1];
					
					
					var iccid_arr = [];
					$('input:checkbox.sel-all:checked').each(function() {
						//if user selected the checkbox for master iccid, we ignore it
						if (master_iccid!=this.value) {
							iccid_arr.push(this.value);
						}
					});
					
					//do we have selected SIM?  if yes, we show modal ask for comments and confirmation
					if (iccid_arr.length > 0) {
						//prepare hidden fields data
						$('#bulk-action-type').val('copy_sim_assignment');
						$('#bulk-action-selections').val(master_iccid+'-'+iccid_arr.join(','));
						
						//prepare data for modal UI
						var html_str = '';
						
						html_str += "<b><u>Master SIM:</u></b><br/>";
						html_str += master_iccid+"<br/>";
						
						html_str += "<b><u>Selected SIMs to overwrite:</u></b><br/>";
						$.each(iccid_arr,(function(key,value) {
							html_str += value+"<br/>";
						}));
						
						html_str += "<br/><b><u>Action:</u></b> Copy all data from Master SIM to selected SIMs <b>except for ICCID, MSISDN, IMSI</b>.  Would you like to proceed?";
						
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
					const noScriptTagRegex = /<script.*?>/i;
					const valueAdminComment = $('#bulk_action_admin_comment').val().trim();
					
					if (valueAdminComment && noScriptTagRegex.test(valueAdminComment)) {
						alert("Admin Comment cannot contain script tags.");
						return false;
					}
			
					//save admin comment before saving the form
					$('#bulk-action-admin-comment').val($('#bulk_action_admin_comment').val());
					
					$('#form-bulk_action').submit();
				});
				
				//Change SIM button
				$('a[id^="change_sim_assignment-"]').click(function() {
					var idArr = $(this).attr('id').split('-');
					var original_iccid = idArr[1];
					
					$('#change_sim-action-original_iccid').val(original_iccid);

					$('#changeSIMActionModal').modal('show');	

					return false;
				});
				
				//Delete SIM button
				$('a[id^="delete_sim_assignment-"]').click(function() {
					var idArr = $(this).attr('id').split('-');
					var original_iccid = idArr[1];					
					var iccid_arr = [];
				
					iccid_arr.push(original_iccid);

					//prepare hidden fields data
					$('#bulk-action-type').val('del');
					$('#bulk-action-selections').val(iccid_arr.join(','));
					
					//prepare data for modal UI
					var html_str = '';
					html_str += "<b><u>Selected SIM:</u></b><br/>";
					$.each(iccid_arr,(function(key,value) {
						html_str += value+"<br/>";
					}));
					html_str += "<br/><b><u>Action:</u></b> Delete selected SIM.  Would you like to proceed?";
					
					$('#bulkActionModal-body').html(html_str);
					$('#bulkActionModal').modal('show');
				});
				
				//change_sim-action proceed button
				$('#changeSIM-action-proceed').click(function(e) {
					e.preventDefault();
					
					let validationError = false; // validationError to track if any validation fails
					let validationErrorMessage = []; // Array to store error messages

					const valueIccid = $("#change_sim-new_iccid").val().trim();
					const valueImsi = $("#change_sim-new_imsi").val().trim();
					const valueComment = $("#change_sim_admin_comment").val().trim();
					
					// valueIccid - Only numbers
					if (valueIccid && !/^\d+$/.test(valueIccid)) {
							validationError = true;
							validationErrorMessage.push("ICCID can only contain numbers.");
					}
					
					// valueImsi - Only numbers
					if (valueImsi && !/^\d+$/.test(valueImsi)) {
							validationError = true;
							validationErrorMessage.push("IMSI can only contain numbers.");
					}

					// valueComment - Alphabets, numbers, spaces, special characters but no <script> tags
					if (valueComment && /<[^>]*script.*?>.*<\/.*script.*?>/i.test(valueComment) || /<.*?>/i.test(valueComment)) {
							validationError = true;
							validationErrorMessage.push("Admin Comment field cannot contain any tags.");
					}

					// If any validation failed, show alert
					if (validationError) {
						alert(validationErrorMessage.join("\n"));
						return false;
					}
					
					//save admin comment before saving the form
					$('#change_sim-action-admin-comment').val($('#change_sim_admin_comment').val());
					
					//save iccid before saving the form
					$('#change_sim-action-new_iccid').val($('#change_sim-new_iccid').val());
					
					//save imsi before saving the form
					$('#change_sim-action-new_imsi').val($('#change_sim-new_imsi').val());
					
					//do we have a valid iccid?
					if ($('input[id=change_sim-new_iccid').val().trim() !='' ) {
						$('#form-change_sim_action').submit();
					}
					else {
						alert('Please provide a new ICCID.');
						return false;
					}
				});
			});
			</script>	