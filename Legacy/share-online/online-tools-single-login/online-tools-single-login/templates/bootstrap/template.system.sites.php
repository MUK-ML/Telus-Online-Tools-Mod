<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $Session,$hiddens,$pagination,$message,$preferences;
global $data_sites;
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
					<li class="breadcrumb-item"><a href="<?php echo http_get_link('system',array('do'=>'sites'))?>"><?php echo string_get_word('Online Tools');?></a></li>				
				</ul>				
			</div>
			<div class="row align-items-center mt-3">						
				<div class="col-md-3">
					<div class="btn-group">
						<a href="<?php echo http_get_link('system',array('do'=>'sites_form'));?>" class="btn btn-primary"><i class="bi bi-plus"></i> <?php echo string_get_word('Add New Online Tool');?></a>
						<a href="#" data-bs-toggle="dropdown" class="btn btn-primary dropdown-toggle" id="tutorial-add-new"></a>
						<ul class="dropdown-menu">
							<li><a class="dropdown-item" href="<?php echo http_get_link('system',array('do'=>'sites_form'));?>"><i class="bi bi-plus"></i> <?php echo string_get_word('Add New Online Tool');?></a></li>						
						</ul>
					</div>				
				</div>			
				<div class="col-md-3 offset-md-6 d-flex justify-content-md-end"><?php bootstrap_html_pagination( $pagination );?></div>
			</div>
			<div class="row-fluid">
				<form name="form-results" id="form-results" action="<?php echo http_get_link('system',array());?>" method="post">
				<input type="hidden" name="<?php echo _Q_VAR_MODULE;?>" id="<?php echo _Q_VAR_MODULE;?>" value="system" />
				<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="sites_form" />
				<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />
				<input type="hidden" name="<?php echo _Q_VAR_ID;?>" id="<?php echo _Q_VAR_ID;?>" value="0" />	
				<!-- STARTS TABLE -->
				<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
					<thead>
						<th width="3%" class="center"><input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" /></th>
						<th width="40%" class="<?php echo app_order_icon( 1,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link_with_action( 'sites',1,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Tool');?></a></th>
						<th width="20%" class="<?php echo app_order_icon( 2,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link_with_action( 'sites', 2,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="tutorial-headers" title="" alt=""><?php echo string_get_word('Status');?></a></th>
						<th width="20%" class="" id="tutorial-sort"><a href="" class="order-link" id="" title="" alt=""><?php echo string_get_word('Linked Users');?></a></th>
						<th width="20%" class="center"><a href="#"><?php echo string_get_word('Actions');?></a></th>
					</thead>
					<tbody id="content-grid" name="content-grid">
					<?php 
					/**
					* If we have users we show the summary					
					*/
					if( count($data_sites) > 0 ){
						foreach( $data_sites as $_id => $_item )
						{
						?>
							<tr class="info-details <?php echo $_item['enabled']? '':'disabled';?>" rel="<?php echo http_get_link('system',array('do'=>'sites_form','id'=>$_item['site_id']));?>">
								<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['user_id'];?>" class="sel-all" value="<?php echo $_item['site_id'];?>" /></td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo htmlspecialchars((string)$_item['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo ($_item['enabled']==1?'Enabled':'Disabled');?></td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['linked_users'];?></td>
								
								<td class="center <?php echo $_class;?>" id="">								
								<div class='float-end' style='width: 90%;'>
								<div class="btn-group">									  
									<a href="<?php echo http_get_link('system',array('do'=>'sites_form','id'=>$_item['site_id']));?>" class="btn btn-primary"><i class="bi bi-pencil"></i> Edit</a>
									<a href="#" data-bs-toggle="dropdown" class="btn btn-primary dropdown-toggle"></a>
									<ul class="dropdown-menu" role="menu" style="text-align: left;">
										<li><a class="dropdown-item" href="<?php echo http_get_link('system',array('do'=>'sites_form','id'=>$_item['site_id']));?>" id="" rel="" title=""><i class="bi bi-pencil"></i> <?php echo string_get_word('Edit');?></a></li>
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
				/*delete one user*/
				$('a.delete').click(function(e) {
					e.preventDefault();
					var _parent_class = $(this).parent().attr('class');
					if (_parent_class=='disabled') {
						appModalAlert("<?php echo string_get_word('<h2>Delete User</h2>This user is linked to one or more POs.  Please disable the user instead.');?>");
					}
					else {
						var _del_btn = $(this).attr('rel');
						appModalConfirm("<?php echo string_get_word('<h2>Delete User</h2>Are you sure you want to delete this user?');?>", function () {
							$('#<?php echo _Q_VAR_ID;?>').val( _del_btn );
							$('#<?php echo _Q_VAR_ACTION;?>').val( '<?php echo _Q_ACT_DEL;?>' );
							$('#form-results').submit();
						}, {
							title: "<?php echo string_get_word("Delete User");?>",
							confirmLabel: "Yes.  Delete this User",
							confirmClass: "btn-success"
						});
					}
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
			</script>	