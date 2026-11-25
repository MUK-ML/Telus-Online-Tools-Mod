<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $preferences, $data_projects;
global $data_users,$data_users_groups,$data_modules;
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
							<li class="breadcrumb-item active" aria-current="page">Users</li>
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
					<!-- FILTERS -->
					<div class="container-fluid">
						<div class="row">
							<div class="col-md-4">
								<form id="filterForm" name="form-filter" action="<?php echo http_get_link('users',array('do'=>'main'));?>" method="post">
									<input type="hidden" name="filter" id="filter" value="true" />
									<div class="input-group mb-3">										
										<label class="input-group-text" for="filter-group"><?php echo string_get_word('Group');?></label>
										<select class="form-select vertical-middle" name="filter-group" id="filter-group">
											<option value="0"><?php echo string_get_word('All Groups'); ?></option>
											<?php 
											foreach( $data_users_groups as $_id => $_data )
											{
											$_selected = ( (int)http_get_var('filter-group') == (int)$_data['group_id'] ) ? 'selected' : '' ;
											?>
											<option value="<?php echo (int)$_data['group_id']; ?>" <?php echo $_selected;?>><?php echo htmlspecialchars((string)$_data['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></option>
											<?php }?>
										</select>
										<button type="button" class="btn btn-primary" id="tutorial-filter"><?php echo string_get_word('Filter');?></button>
									</div>
								</form>
							</div>
							<div class="col-md-4 offset-md-4 text-end">
								<form id="searchForm" action="<?php echo http_get_link('users',array('do'=>'main'));?>" method="post">
									<div class="input-group mb-3">
										<span class="input-group-text"><i class="bi-search"> </i></span>
										<input type="text" class="form-control" id="<?php echo _Q_VAR_SEARCHBOX;?>" name="<?php echo _Q_VAR_SEARCHBOX;?>" placeholder="<?php echo string_get_word('Search term...');?>">
										<button type="button" class="btn btn-primary" id="user-search-button"><?php echo string_get_word('Search');?></button>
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
								<div class="input-group mb-3">
									<a href="<?php echo http_get_link('users',array('do'=>'form'));?>" class="btn btn-primary btn-sm"><i class="bi-plus"></i> <?php echo string_get_word('Add New User');?></a>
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
						<table class="table table-striped table-hover table-bordered align-middle">
							 <thead>
								<tr>
									<th scope="col" width="15%" class="">
										<a href="<?php echo http_order_link( 1,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="tutorial-sort" title="" alt=""><?php echo string_get_word('First Name');?></a>
										<i class="bi-<?php echo app_order_icon( 1,$_f_cols,$_f_default,$_f_order );?>"></i>
									</th>
									<th scope="col" width="15%" class="<?php echo app_order_icon( 2,$_f_cols,$_f_default,$_f_order );?>">
										<a href="<?php echo http_order_link( 2,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="tutorial-headers" title="" alt=""><?php echo string_get_word('Last Name');?></a>
										<i class="bi-<?php echo app_order_icon( 2,$_f_cols,$_f_default,$_f_order );?>"></i>
									</th>
									<th scope="col" width="15%" class="" >
										<?php echo string_get_word('Group');?>
									</th>
									<th scope="col">
										<?php echo string_get_word('Special Access');?>
									</th>
									<th scope="col" width="150px" class="text-center">
										<?php echo string_get_word('Actions');?>
									</th>
								</tr>
							</thead>
							<tbody>									  
								<?php 
									/**
									* If we have users we show the summary					
									*/
									if( isset($data_users)){
										$_x=1;
										foreach( $data_users as $_id => $_item )
										{					
										/**/
										$_tutorial_active = ( $_x == 3 ) ? true : false;
										/**/
								?>
										<tr class="<?php echo $_item['enabled']? '':'disabled';?>" rel="<?php echo http_get_link('users',array('do'=>'main','id'=>$_item['user_id']));?>">
											<td class="<?php echo $_class;?>" id=""><?php echo $_item['firstname'];?></td>
											<td class="<?php echo $_class;?>" id=""><?php echo $_item['lastname'];?></td>
											<td class="<?php echo $_class;?>" id=""><?php echo $_item['group_name'];?></td>
											<td class="<?php echo $_class;?>" id="">
												<ul class="m-0">
													<?php 
														if ($_item['view_all_bookings']==1) {
															echo "<li>View All Bookings</li>";
														}
														
														if ($_item['admin_access']==1 OR $_item['group_admin_access']==1) {
															echo "<li>Admin Access</li>";
														}
														
														if ($_item['admin_email']==1) {
															echo "<li>Receive Admin Email</li>";
														}
														
														if ($_item['booking_restriction_1w']==1) {
															echo "<li class='booking-restriction'>Booking Restriction (1 week)</li>";
														}
													?>
												</ul>
											</td>
											<td class="<?php echo $_class;?> text-center" >								
												<div class=''>		
													<div class="btn-group">
														<a class="btn btn-primary btn-sm" type="button" href="<?php echo http_get_link('users',array('do'=>'form','id'=>$_item['user_id']));?>" class="btn btn-danger"><i class="bi-gear bi-xs"></i> <?php echo string_get_word('Edit');?></a>
														<button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
															<span class="visually-hidden">Toggle Dropdown</span>
														</button>
														<ul class="dropdown-menu">
															<li>
																<a class="dropdown-item dropdown-menu-end" href="<?php echo http_get_link('users',array('do'=>'form','id'=>$_item['user_id']));?>" id="" rel="" title=""><i class="bi-gear"></i> <?php echo string_get_word('Edit');?></a>
															</li>
														</ul>
													</div>
												</div>
											</td>
										</tr>						
								<?php 
										$_x++;
										}#End For each users
									}else{					
								?>
									<tr class="" rel="">
										<td class="" colspan="100"><?php echo string_get_word('Click on the "Add New User" button above to create a new User');?></td>
									</tr>
								<?php
								}
								?>
							</tbody>
						</table>
					</div>
					<!-- END TABLE -->
				</div>
			</div>
			
			<?php template_load( 'footer' ); ?>
			<script type="text/javascript" nonce="<?php echo htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8');?>">
			$(document).ready(function(){
				/*delete one user*/
				$('a.delete').click(function(e) {
					e.preventDefault();
					var _parent_class = $(this).parent().attr('class');
					if (_parent_class=='disabled') {
						bootbox.alert("<?php echo string_get_word('<h2>Delete User</h2>This user is linked to one or more POs.  Please disable the user instead.');?>");
					}
					else {
						var _del_btn = $(this).attr('rel');
						bootbox.dialog({
							message: "<?php echo string_get_word('<h2>Delete User</h2>Are you sure you want to delete this user?');?>",
							title: "<?php echo string_get_word("Delete User");?>",
							buttons: {
								proceed: {
									label: "Yes.  Delete this User",
									className: "btn-success",
									callback: function () {
										$('#<?php echo _Q_VAR_ID;?>').val( _del_btn );
										$('#<?php echo _Q_VAR_ACTION;?>').val( '<?php echo _Q_ACT_DEL;?>' );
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
			function handleSearch() {
				const searchValue = $("#search").val();
				const searchRegex = /^[a-zA-Z0-9 ]*$/;
				if(!searchRegex.test(searchValue)) {
					$("#search").val("");
					alert("Invalid search string. Only alphanumeric characters and spaces are allowed.");
					return;
				}

				$("#searchForm").submit();
			}
			
			function handleFilter() {
				const filterValue = +$("#filter-group").val();
				const filterRegex = /^[0-9]*$/;
				if(!filterRegex.test(filterValue)) {
					$("#filter-group").val("0");
					alert("Invalid group ID. Only integers values are allowed.");
					return;
				}

				$("#filterForm").submit();
			}
			document.getElementById('user-search-button').addEventListener('click', handleSearch);
			document.getElementById('tutorial-filter').addEventListener('click', handleFilter);
			</script>	