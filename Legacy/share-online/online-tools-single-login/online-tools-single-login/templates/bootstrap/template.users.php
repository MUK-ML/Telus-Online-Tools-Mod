<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $preferences;
global $data_users,$data_users_groups,$data_sites;
#
template_load( 'header' );
#Some variables
$_f_cols 		= $parent->_f_columns;
$_f_default = (int)$parent->_f_default;	
$_f_order 	= $parent->_f_order;
$_extra_url = array();
?>   
			<div class="row-fluid">
				<?php  if( $message ){ ?>
					<div class="alert alert-warning">
						<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
						<h4 class="alert-heading fs-5"><?php echo string_get_word('System Message');?></h4>
						<?php echo $message;?>
					</div>					
					<div class="clear"></div>
				<?php }?>							
				<ul class="breadcrumb">
					<li class="breadcrumb-item"><?php echo string_get_word('Admin Panel');?></li>
					<li class="breadcrumb-item"><a href="<?php echo http_get_link('users',array('do'=>'main'))?>"><?php echo string_get_word('Users');?></a></li>				
				</ul>				
				
				<!-- FILTERS -->
				<div class="row">
					<div class="col-md-4">
						<form class="form-inline" id="filterForm" name="form-filter" action="<?php echo http_get_link('users',array('do'=>'main'));?>" method="post">
							<input type="hidden" name="filter" id="filter" value="true" />
							<label class="me-2" for="filter-group"><?php echo string_get_word('Group');?></label>
							<select class="form-select form-select-sm d-inline-block w-auto me-1" name="filter-group" id="filter-group">
								<option value="0"><?php echo string_get_word('All Groups'); ?></option>
								<?php 
								foreach( $data_users_groups as $_id => $_data )
								{
								$_selected = ( (int)http_get_var('filter-group') == (int)$_data['group_id'] ) ? 'selected' : '' ;
								?>
								<option value="<?php echo (int)$_data['group_id']; ?>" <?php echo $_selected;?>><?php echo htmlspecialchars((string)$_data['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></option>
								<?php }?>
							</select>
							<button type="button" class="btn btn-sm btn-outline-secondary" id="tutorial-filter"><?php echo string_get_word('Filter');?></button>
						</form>						
					</div>			
					<div class="col-md-4 ms-auto">
						<form class="form-search" id="searchForm" action="<?php echo http_get_link('users',array('do'=>'main'));?>" method="post">
							<div class="d-flex justify-content-md-end">
								<div class="input-group input-group-sm" style="max-width:300px;">
									<span class="input-group-text" id="tutorial-search"><i class="bi bi-search"></i></span><input type="text" class="form-control" id="<?php echo _Q_VAR_SEARCHBOX;?>" name="<?php echo _Q_VAR_SEARCHBOX;?>" placeholder="<?php echo string_get_word('Search term');?>">
									<button type="button" class="btn btn-sm btn-outline-secondary" id="tutorial-search-button"><?php echo string_get_word('Search');?></button>
								</div>
							</div>	
						</form>
					</div>
				</div>
				<!-- END FILTERS -->
			</div>
			<div class="row align-items-center mt-3">						
				<div class="col-md-3">
					<div class="btn-group">
						<a href="<?php echo http_get_link('users',array('do'=>'form'));?>" class="btn btn-sm btn-primary"><i class="bi bi-plus"></i> <?php echo string_get_word('Add New User');?></a>
						<a href="#" data-bs-toggle="dropdown" class="btn btn-sm btn-primary dropdown-toggle" id="tutorial-add-new"></a>
						<ul class="dropdown-menu">
							<li><a class="dropdown-item" href="<?php echo http_get_link('users',array('do'=>'form'));?>"><i class="bi bi-plus"></i> <?php echo string_get_word('Add New User');?></a></li>						
						</ul>
					</div>				
				</div>			
				<div class="col-md-3 offset-md-6 d-flex justify-content-md-end"><?php bootstrap_html_pagination( $pagination );?></div>
			</div>
			<div class="row-fluid">
				<form name="form-results" id="form-results" action="<?php echo http_get_link('users',array());?>" method="post">
				<input type="hidden" name="<?php echo _Q_VAR_MODULE;?>" id="<?php echo _Q_VAR_MODULE;?>" value="users" />
				<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="<?php echo _Q_ACT_BATCH;?>" />
				<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />
				<input type="hidden" name="<?php echo _Q_VAR_ID;?>" id="<?php echo _Q_VAR_ID;?>" value="0" />	
				<input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');?>" />
				<!-- STARTS TABLE -->
				<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
					<thead>
						<th width="3%" class="center"><input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" /></th>
						<th width="15%" class="<?php echo app_order_icon( 1,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 1,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('First Name');?></a></th>
						<th width="15%" class="<?php echo app_order_icon( 2,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 2,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="tutorial-headers" title="" alt=""><?php echo string_get_word('Last Name');?></a></th>
						<th width="15%" class="<?php echo app_order_icon( 3,$_f_cols,$_f_default,$_f_order );?>" id="tutorial-sort"><a href="<?php echo http_order_link( 3,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Group');?></a></th>
						<th width="" class=""><a href="#"><?php echo string_get_word('Custom Access');?></a></th>
						<th width="12%" class="center"><a href="#"><?php echo string_get_word('Actions');?></a></th>
					</thead>
					<tbody id="content-grid" name="content-grid">
					<?php 
					/**
					* If we have users we show the summary					
					*/
					if (isset($data_users)) {
					//if( count($data_users) > 0 ){
						foreach( $data_users as $_id => $_item )
						{
						?>
							<tr class="info-details <?php echo $_item['enabled']? '':'disabled';?>" rel="<?php echo http_get_link('charters',array('do'=>'main','id'=>$_item['user_id']));?>">
								<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['user_id'];?>" class="sel-all" value="<?php echo $_item['user_id'];?>" /></td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo htmlspecialchars((string)$_item['firstname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo htmlspecialchars((string)$_item['lastname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo htmlspecialchars((string)$_item['group_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></td>
								<td class="link pointer <?php echo $_class;?>" id="">
									<ul style="margin: 0;">
										<?php 		
											#custom admin access
											if ($_item['admin_access']==1) {
												echo "<li>". string_get_word('Admin Access')."</li>";
											}
										?>
									</ul>
								</td>
								<td class="center <?php echo $_class;?>" id="">								
									<div class='float-end' style='width: 90%;'>
									<div class="btn-group">									  
										<a href="<?php echo http_get_link('users',array('do'=>'form','id'=>$_item['user_id']));?>" class="btn btn-sm btn-primary"><i class="bi bi-pencil"></i> Edit</a>
										<a href="#" data-bs-toggle="dropdown" class="btn btn-sm btn-primary dropdown-toggle"></a>
										<ul class="dropdown-menu" role="menu" style="text-align: left;">
											<li><a class="dropdown-item" href="<?php echo http_get_link('users',array('do'=>'form','id'=>$_item['user_id']));?>" id="" rel="" title=""><i class="bi bi-pencil"></i> <?php echo string_get_word('Edit');?></a></li>

											<li><a class="dropdown-item delete" href="#" rel="<?php echo (int)$_item['user_id'];?>" title=""><i class="bi bi-trash"></i> <?php echo string_get_word('Delete');?></a></li>
										</ul>
									</div>
									</div>
								</td>
							</tr>						
							
							
						<?php 
						}#End For each users
					}else{					
						?>
						<tr class="info-details" rel="">
							<td class="link pointer even center bold" colspan="10"><?php echo string_get_word('Click on the "Add New User" button above to create a new User');?></td>
						</tr>
						<?php
					}
					?>					
					</tbody>
					<tfoot>
					
					</tfoot>
				</table>
				<!-- ENDS TABLE-->
				</form>				
			</div>			
			<?php template_load( 'footer' ); ?>
						<script<?php echo app_script_nonce_attribute();?> type="text/javascript">
			$(document).ready(function(){
				$('#tutorial-filter').on('click', handleFilter);
				$('#tutorial-search-button').on('click', handleSearch);
				/*delete one user*/
				$('a.delete').click(function(e) {
					e.preventDefault();
					var _del_btn = $(this).attr('rel');
					appModalConfirm("<?php echo string_get_word('<h2>Delete User</h2>Are you sure you want to delete this user?');?>", function () {
						$('#<?php echo _Q_VAR_ID;?>').val( _del_btn );
						$('#<?php echo _Q_VAR_ACTION;?>').val( '<?php echo _Q_ACT_DEL;?>' );
						$('#<?php echo _Q_VAR_TASK;?>').val( 'single-delete' );
						$('#form-results').submit();
					}, {
						title: "<?php echo string_get_word("Delete User");?>",
						confirmLabel: "Yes.  Delete this User",
						confirmClass: "btn-success"
					});
				});
				/*Delete one or more selected projects*/
				$('#action-mass-delete').click(function(e) {
					e.preventDefault();
					var _del_btn = $(this).attr('rel');
					appModalConfirm("<?php echo string_get_word('<h2>Delete User</h2>Are you sure you want to delete the selected user(s)?');?>", function() {
						$('#<?php echo _Q_VAR_ACTION;?>').val( '<?php echo _Q_ACT_DEL;?>' );
						$('#<?php echo _Q_VAR_TASK;?>').val( 'mass-delete' );
						$('#form-results').submit();
					}, {
						cancelLabel: "<?php echo string_get_word('Cancel');?>",
						confirmLabel: "<?php echo string_get_word('Yes, I am sure');?>"
					});
				});
				/**/
				$('#sel-all-trigger').click(function() {
					var status = $(this).attr('checked');
					if (status == undefined) {
						status = false;
					}
					$('input:checkbox.sel-all').attr('checked',status);
				});	
			});

			function handleSearch() {
				const searchValue = $("#search").val();
				const searchRegex = /^[a-zA-Z0-9 ]*$/;
				if(!searchRegex.test(searchValue)) {
					$("#search").val("");
					appModalAlert("Invalid search string. Only alphanumeric characters and spaces are allowed.");
					return;
				}

				$("#searchForm").submit();
			}

			function handleFilter() {
				const filterValue = +$("#filter-group").val();
				const filterRegex = /^[0-9]*$/;
				if(!filterRegex.test(filterValue)) {
					$("#filter-group").val("0");
					appModalAlert("Invalid group ID. Only integer values are allowed.");
					return;
				}

				$("#filterForm").submit();
			}
			</script>	