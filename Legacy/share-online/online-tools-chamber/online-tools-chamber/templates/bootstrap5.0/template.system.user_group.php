<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $preferences;
global $data_user_groups,$data_filter_groups;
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
							<li class="breadcrumb-item active" aria-current="page">User Group</a></li>
						</ol>
					</nav>
					
					<?php  if( $message ){ ?>
					<div class="alert alert-warning mt-3">
						<h6 class="alert-heading"><?php echo string_get_word('System Message');?></h6>
						<?php echo $message;?>
					</div>					
					<div class="clear"></div>
				<?php }?>			
				</div>					
			</div>	
			<!-- END BREADCRUMB AND MESSAGES -->
			
			<div class="py-0">
				<div class="container-fluid p-3">
					<!-- LIST ACTION BUTTONS -->
					<div class="container-fluid">
						<div class="row">
							<div class="col-md-4">
								<div class="input-group mb-3">
									<a href="<?php echo http_get_link('system',array('do'=>'user_group_form'));?>" class="btn btn-primary btn-sm"><i class="bi-plus"></i>Add New User Group</a>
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
						<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="user_group" />
						<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />
						<input type="hidden" name="<?php echo _Q_VAR_ID;?>" id="<?php echo _Q_VAR_ID;?>" value="0" />	
						<table class="table table-striped table-hover table-bordered align-middle">
							 <thead>
								<tr>
									<th scope="col" width="20%" class="">
										Group Name
									</th>
									<th scope="col" width="30%" class="">
										Description
									</th>
									<th scope="col">
										Permissions
									</th>
									<th scope="col" width="100px" class="text-center">
										# of Users
									</th>
									<th scope="col" width="150px;" class="text-center">
										Actions
									</th>
								</tr>
							</thead>
							<tbody>	
								<?php
								/**
								* If we have user groups we show the summary					
								*/
								if( count($data_user_groups) > 0 ){
									$_x=1;
									foreach( $data_user_groups as $_id => $_item )
									{					
									/**/
									$_tutorial_active = ( $_x == 3 ) ? true : false;
									$_number_of_users = app_user_group_deletable($_item['group_id']);
									/**/
									?>								
										<tr class="<?php echo ($_number_of_users !== false?'':'disabled');?>" rel="<?php echo http_get_link('system',array('do'=>'user_group','id'=>$_item['group_id']));?>">
											<td class="<?php echo $_class;?>" id=""><?php echo htmlspecialchars((string)$_item['group_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></td>
											<td class="<?php echo $_class;?>" id=""><?php echo htmlspecialchars((string)$_item['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></td>
											<td class="<?php echo $_class;?>" id="">
												<ul>
												<?php 
													#list all special access
													if ($_item['admin_access']) { ?>
														<li>Admin Access</li>
													<?php }
													
													if ($_item['preferences']['view_all_bookings']) { ?>
														<li>View All Bookings</li>
													<?php }
													
													if ($_item['preferences']['booking_restriction_1w']) { ?>
														<li>Booking Restriction - 1 Week</li>
													<?php }
												?>
												</ul>
											</td>
											<td class="<?php echo $_class;?>" id=""><?php echo ($_number_of_users!==false?count($_number_of_users):'0');?></td>										
											<td class="text-center <?php echo $_class;?>">								
												<div class=''>
												<div class="btn-group">									  
													<a href="<?php echo http_get_link('system',array('do'=>'user_group_form','id'=>$_item['group_id']));?>" class="btn btn-primary"><i class="bi-gear bi-xs"></i>Edit</a>
													<button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
														<span class="visually-hidden">Toggle Dropdown</span>
													</button>
													<ul class="dropdown-menu">
														<li>
															<a href="<?php echo http_get_link('system',array('do'=>'user_group_form','id'=>$_item['group_id']));?>" id="" class="dropdown-item dropdown-menu-end" rel="" title=""><i class="bi-gear"></i>Edit</a>
														</li>
													</ul>
												</div>
												</div>
											</td>
										</tr>						
										
										
									<?php 
											$_x++;
									}#End For each user group
								}else{					
									?>
									<tr class="" >
										<td class="text-center fw-bold" colspan="10"><?php echo string_get_word('Click on the "Add New User Group" button above to create a new User Group');?></td>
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