<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $data_group,$data_sites;
global $dropdown;
$super_admin = (int)($_SESSION['U_GROUP_ID'] ?? 0) === 1;

#
template_load( 'header' );
?>
			<div class="">
				<form class="form" name="form-create" id="form-create" action="<?php echo http_get_link('system',array('do' => 'user_groups'));?>" method="post">
				<?php echo html_input_hiddens( array( _Q_VAR_ID =>(int)$data_group['group_id'] ) );?>
				<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'save') );?>
				<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
				<input type="hidden" name="token" value=<?php echo $_SESSION['csrf_token'];?> />
				<!--BREADCRUMB-->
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
					<li class="breadcrumb-item"><a href="<?php echo http_get_link('system',array('do'=>'main'))?>"><?php echo string_get_word('System Tables');?></a></li>	
					<li class="breadcrumb-item"><a href="<?php echo http_get_link('system',array('do'=>'users_groups'))?>"><?php echo string_get_word('Users Groups');?></a></li>				
					<li class="breadcrumb-item"><?php echo (isset($data_group['group_id'])?$data_group['group_name']:string_get_word("New User Group"));?></li>
				</ul>	
				<!--BREADCRUMB END-->
				
				<!--BUTTONS-->
				<div id="fixed-buttons" class="btn-toolbar" role="toolbar" style='padding-bottom: 10px;'>
					<button class="btn btn-primary validate me-2" name="button-save" id="button-save" type="submit" value="submit">Save</button>
					<button class="btn btn-neutral" name="button-cancel" id="button-cancel" type="submit" value="submit">Cancel</button>
				</div>
				<!--BUTTONS ENDS-->
				
				<div class="tabbable"> <!-- Only required for left/right tabs -->
					<ul id="project-tabs" class="nav nav-tabs" role="tablist">
						<li class="nav-item" role="presentation"><a class="nav-link active" href="#tabs-summary" data-bs-toggle="tab" role="tab"><?php echo string_get_word('User Group Details');?></a></li>
					</ul>
					<div class="tab-content">
						<div class="tab-pane active" id="tabs-summary">
							<br/>
							<div class="row">
								<div class="col-md-6"><!-- LEFT SIDE-->
									<div class="form-group mb-3">
										<label for="name"><?php echo string_get_word('Group Name');?><em class="error">*</em></label><br />
										<input class="form-control required" type="text" name="name" value="<?php echo $data_group['group_name'];?>" id="name" alt="<?php echo string_get_word('Please provide the <b>Group Name</b>.');?>" />				
									</div>	
									<div class="form-group mb-3">
										<label for="description"><?php echo string_get_word('Description');?><em class="error"></em></label><br />
										<input class="form-control" type="text" name="description" value="<?php echo htmlspecialchars((string)($data_group['description'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" id="description" alt="<?php echo string_get_word('Please provide a <b>Description</b>.');?>" />				
									</div>
									<div class="form-group mb-3">
										<label for="admin_access"><?php echo string_get_word('Admin Access');?><em class="error">*</em></label><br />
										<select id="admin_access" name="admin_access" class="form-select required" alt="<?php echo string_get_word('Please choose an option for <b>Admin Access</b>.');?>" <?php echo ($super_admin ? '' : 'disabled');?> >
											<?php foreach( $dropdown['yes_no'] as $_id => $_data ) {?>
												<option value="<?php echo $_id;?>"<?php echo ( ((bool)$_id===(bool)$data_group['admin_access'])?'selected':'');?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
											<?php }?>							
										</select>
										<?php if (!$super_admin) { ?>
											<input type="hidden" name="admin_access" value="<?php echo (int)($data_group['admin_access'] ?? 0);?>" />
										<?php } ?>
									</div>		
									<div class="form-group mb-3">
										<label for="tools_access"><?php echo string_get_word('Online Tools Access');?><em class="error"></em></label><br />
											<?php foreach( $data_sites as $_id => $_data ) {?>
												<input type='checkbox' value='<?php echo $_id;?>' name='tools_access[]' id='tools_access'
												<?php echo (in_array($_id,explode(',',$data_group['preferences']['tools_access']))?'checked':'');?> />
												<?php echo htmlspecialchars((string)$_data['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>
												<br/>
											<?php }?>							
										</select>
									</div>	
								</div><!-- ENDS LEFT SIDE-->
							</div><!-- End row-fluid -->
						</div><!-- End TAB SUMMARY -->					
				  </div><!-- End TAB Content -->		
			  </div><!-- End Tabbable -->		
		  </div><!-- End Class -->						
			<?php template_load( 'footer' );?>
			
<script<?php echo app_script_nonce_attribute();?>>

$(document).ready(function(){	
	$(function() {
		//-----------------------------------------
		// Save button
		//-----------------------------------------
		$('.button-save').each(function() { 
			$(this).click(function( e ) {
				var _selection=false;
				$('#<?php echo _Q_VAR_MODULE;?>').val('system');
				$('#<?php echo _Q_VAR_ACTION;?>').val('users_groups_save');
				$('#<?php echo _Q_VAR_TASK;?>').val('submit');
				$('#form-create').submit();
				return false;
			});
		});
		
		//-----------------------------------------
		// Cancel button
		//-----------------------------------------
		$('#button-cancel').click(function( e ) {	
			$('#<?php echo _Q_VAR_MODULE;?>').val('system');
			$('#<?php echo _Q_VAR_ACTION;?>').val('users_groups');
			$('#form-create').submit();
		});
		
		//-----------------------------------------
		// Validate data
		//-----------------------------------------
		$('.validate').click(function(e) { 
			e.preventDefault();
			$('#<?php echo _Q_VAR_TASK;?>').val('submit');
			$('#<?php echo _Q_VAR_ACTION;?>').val('users_groups_save');
			
			let validationError = false;
			const validationErrorMessage = [];

			// Form fields
			const groupName = $("#name").val().trim();
			const groupDescription = $("#description").val().trim();
			const adminAccess = $("#admin_access").val().trim();
			const toolsAccess = $("input[name='tools_access[]']:checked").map(function () {
				return $(this).val();
			}).get();

			// Regex patterns
			const groupNameRegex = /^[a-zA-Z0-9-' ]+$/;
			const groupDescriptionRegex = /^(?!.*<.*>)[a-zA-Z0-9!"#$%&'()*+,\-./:;<=>?@[\\\]^_`{|}~\s]*$/;

			// Helper function to check required fields
			const checkRequired = (field, fieldName) => {
				if (!field) {
					validationError = true;
					validationErrorMessage.push(`${fieldName} is required.`);
					return false;
				}
				return true;
			};

			// Group name validation
			if (checkRequired(groupName, "Group name") && !groupNameRegex.test(groupName)) {
				validationError = true;
				validationErrorMessage.push("Invalid group name. Only alphabets, spaces, hyphens, and apostrophes are allowed.");
			}

			// Group description validation
			if (groupDescription && !groupDescriptionRegex.test(groupDescription)) {
				validationError = true;
				validationErrorMessage.push("Description contains invalid characters or tags. Can only contain alphabets, numbers, spaces, and punctuation.");
			}

			// Admin access validation
			if (checkRequired(adminAccess, "Admin access") && adminAccess !== "0" && adminAccess !== "1") {
				validationError = true;
				validationErrorMessage.push("Invalid value for admin access. Must be 0 or 1.");
			}

			// Tools access validation
			if(toolsAccess.length > 0 && !toolsAccess.every(tool => /^\d+$/.test(tool))) {
				validationError = true;
				validationErrorMessage.push("Invalid tools ID. Only numeric values expected.");
			}

			if (validationError) {
				const errorHtml = `
					<h3>Validation error:</h3>
					<hr/>
					<ol style="display: flex; flex-direction: column; gap: 1rem; padding-left: 25px; padding-top: 10px;">
						${validationErrorMessage.map((error) => `<li style="font-size: 16px;">${error}</li>`).join('')}
					</ol>
				`;
				appModalAlert(errorHtml);
				return;
			}

			$('#form-create').submit();
			
		});
	});
});
</script>