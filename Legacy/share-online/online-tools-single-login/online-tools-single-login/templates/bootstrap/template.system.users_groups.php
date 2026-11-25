<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $Session,$hiddens,$pagination,$message,$preferences;
global $data_users_groups;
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
					<li class="breadcrumb-item"><a href="<?php echo http_get_link('system',array('do'=>'main'));?>"><?php echo string_get_word('System Tables');?></a></li>
					<li class="breadcrumb-item"><a href="<?php echo http_get_link('system',array('do'=>'users_groups'))?>"><?php echo string_get_word('Users Groups');?></a></li>				
				</ul>				
			</div>
			<div class="row align-items-center mt-3">						
				<div class="col-md-3">
					<div class="btn-group">
						<a href="<?php echo http_get_link('system',array('do'=>'users_groups_form'));?>" class="btn btn-primary"><i class="bi bi-plus"></i> <?php echo string_get_word('Add New User Group');?></a>
						<a href="#" data-bs-toggle="dropdown" class="btn btn-primary dropdown-toggle" id="tutorial-add-new"></a>
						<ul class="dropdown-menu">
							<li><a class="dropdown-item" href="<?php echo http_get_link('system',array('do'=>'users_groups_form'));?>"><i class="bi bi-plus"></i> <?php echo string_get_word('Add New User Group');?></a></li>						
						</ul>
					</div>				
				</div>			
				<div class="col-md-3 offset-md-6 d-flex justify-content-md-end"><?php bootstrap_html_pagination( $pagination );?></div>
			</div>
			<div class="row-fluid">
				<form name="form-results" id="form-results" action="<?php echo http_get_link('system',array());?>" method="post">
				<input type="hidden" name="<?php echo _Q_VAR_MODULE;?>" id="<?php echo _Q_VAR_MODULE;?>" value="system" />
				<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="users_groups_form" />
				<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />
				<input type="hidden" name="<?php echo _Q_VAR_ID;?>" id="<?php echo _Q_VAR_ID;?>" value="0" />	
				<!-- STARTS TABLE -->
				<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
					<thead>
						<th width="3%" class="center"><input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" /></th>
						<th width="20%" class="<?php echo app_order_icon( 1,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link_with_action( 'users_groups',1,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Group');?></a></th>
						<th width="10%" class="" class="order-link" id="tutorial-headers" title="" alt=""><?php echo string_get_word('Admin Access');?></a></th>
						<th width="15%" class="" class="order-link" id="tutorial-headers" title="" alt=""><?php echo string_get_word('Tools Access');?></a></th>
						<th width="10%" class="" id="tutorial-sort"><?php echo string_get_word('# Of Users');?></th>
						<th width="20%" class="" id="tutorial-sort"><?php echo string_get_word('Description');?></th>
						<th width="" class="center"><a href="#"><?php echo string_get_word('Actions');?></a></th>
					</thead>
					<tbody id="content-grid" name="content-grid">
					<?php 
					/**
					* If we have users we show the summary					
					*/
					if( count($data_users_groups) > 0 ){
						foreach( $data_users_groups as $_id => $_item )
						{
						?>
							<tr class="info-details " rel="<?php echo http_get_link('system',array('do'=>'sites_form','id'=>$_item['site_id']));?>">
								<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['user_id'];?>" class="sel-all" value="<?php echo $_item['group_id'];?>" /></td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo htmlspecialchars((string)$_item['group_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo ($_item['admin_access']==1?'Yes':'No');?></td>
								<td class="link pointer <?php echo $_class;?>" id="">
									<ul>
									<?php 
										foreach( $_item['tools_access'] AS $_tool_name) {
											echo '<li>'.$_tool_name.'</li>';
										}												
									?>		
									</ul>
								</td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['users_count'];?></td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo htmlspecialchars((string)$_item['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></td>
								<td class="center <?php echo $_class;?>" id="">								
								<div class='float-end' style='width: 90%;'>
								<div class="btn-group">									  
									<a href="<?php echo http_get_link('system',array('do'=>'users_groups_form','id'=>$_item['group_id']));?>" class="btn btn-primary"><i class="bi bi-pencil"></i> Edit</a>
									<a href="#" data-bs-toggle="dropdown" class="btn btn-primary dropdown-toggle"></a>
									<ul class="dropdown-menu" role="menu" style="text-align: left;">
										<li><a class="dropdown-item" href="<?php echo http_get_link('system',array('do'=>'users_groups_form','id'=>$_item['group_id']));?>" id="" rel="" title=""><i class="bi bi-pencil"></i> <?php echo string_get_word('Edit');?></a></li>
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
							<td class="link pointer even center bold" colspan="10"><?php echo string_get_word('Click on the "Add New User Group" button above to create a new User Group');?></td>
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
				/**/
				$('#sel-all-trigger').click(function() {
					var status = $(this).attr('checked');
					if (status == undefined) {
						status = false;
					}
					$('input:checkbox.sel-all').attr('checked',status);
				});	
			});
			</script>	