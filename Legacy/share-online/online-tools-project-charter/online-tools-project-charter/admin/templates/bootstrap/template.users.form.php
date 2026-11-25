<?php
/**
* @version $Id: template.users.form.php
* @package Project Charter
* @subpackage	Templates
*/
global $data_project,$data_tabs;
global $data_users, $data_modules, $data_users_references;
global $dropdown;
$super_admin = ($Session->user['U_GROUP_ID']==1?true:false);
#
template_javascript_load( array( _JS_FILE_JQUERY_QTIPS ) );
template_css_load( array( 'jquery.qtip.min.css' ),_JS_FILE_JQUERY_QTIPS );
template_load( 'header' );
?>
			<?php  if( $message ){ ?>
				<div class="alert alert-block">
					<a class="close" data-dismiss="alert" href="#">x</a>
					<h4 class="alert-heading"><?php echo string_get_word('System Message');?></h4>
					<?php echo $message;?>
				</div>					
				<div class="clear"></div>
			<?php }?>
			<div class="">
				<form class="form-inline" name="form-create" id="form-create" action="<?php echo http_get_link('users',array());?>" method="post">
				<?php echo html_input_hiddens( array( _Q_VAR_ID =>(int)$data_users['user_id'] ) );?>
				<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'save') );?>
				<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
				<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
				<div class="row-fluid">
					<div class="subnav" id="fixed-buttons">			
						<div class="span10">
							<button class="btn btn-primary" name="button-save" id="button-save" type="button" value="submit" onclick="handleFormValidation()"><i class="icon-envelope icon-white"></i> Save</button>
							<button class="btn" name="button-cancel" id="button-cancel" type="submit" value="submit">Cancel</button>
						</div><!--End span 10-->
					</div>
				</div><!--End row fluid-->
				<div class="clear"><br /></div>
					
				<!-- User INFO -->
				<?php if ($data_users['user_id'] != null) {?> 
					<div class="accordion" id="accordion" alt="1">
						<div class="accordion-group">
							<div class="accordion-heading">
								<a href="#collapseOne" data-parent="#accordion" data-toggle="collapse" class="accordion-toggle">
								<?php echo string_get_word('Current User Information');?>
								</a>
							</div>
							<div class="accordion-body in collapse" id="collapseOne" style="height: auto;">
								<div class="accordion-inner">
									<div class="row">
										
										<div class="span4">
											<p>
												<span class=""><h2><strong><?php echo $data_users['fullname']; ?></strong></h2></span>
											</p>
											<p>
												<span class=""><strong><?php echo string_get_word('Account Status');?>:</strong> <b><?php echo (($data_users['enabled']=='1')?"<font color='green'>Active</font>":"<font color='red'>Inactive</font>"); ?></b></span>
											</p>
											<p>
												<span class=""><strong><?php echo string_get_word('Last Login');?>:</strong> <?php echo ($data_users['last_activity']==0?"<b><font color='red'>Never logged in</font></b>":"<font color='green'>".date_human_readable($data_users['last_activity'],"date_format_normal_time")."</font>"); ?></span>
											</p>
											<!--<p>
												<span class=""><strong><?php echo string_get_word('Send Notification');?>:</strong>							
													<label class="radio"><input type="radio" id="radio1" name="email_notification" value="yes" />Yes</label>
													<label class="radio"><input type="radio" id="radio2" name="email_notification" value="no" checked="checked" /> No</label>						
												</span>
											</p>-->
										</div><!--End span 4-->	
									</div>
								</div>
							</div><!--End accordion-body in collapse-->
						</div>
					</div><!--accordion-->
					<!-- END User INFO -->
				<?php } else { ?>
					<div id="accordion" alt="0"></div>
				<?php } ?>
				
				<div class="tabbable"> <!-- Only required for left/right tabs -->
					<ul id="project-tabs" class="nav nav-tabs">
						<li class="active"><a href="#tabs-summary" data-toggle="tab"><?php echo string_get_word('Account Details');?></a></li>
					</ul>
					<div class="tab-content">
						<div class="tab-pane active" id="tabs-summary">
							<div class="row-fluid">
								<div class="span7">
									<div class="span5"><!-- LEFT SIDE-->
										<div class="control-group">
											<label class="control-label " for="first_name"><?php echo string_get_word('First Name');?><em class="error">*</em></label><br />
											<input class="input-large required" type="text" name="firstname" value="<?php echo $data_users['firstname'];?>" id="first_name" alt="<?php echo string_get_word('Please provide the <b>First Name</b>.');?>" />				
										</div>
										<div class="control-group">
											<label class="control-label" for="last_name"><?php echo string_get_word('Last Name');?><em class="error">*</em></label><br />
											<input class="input-large required" type="text" name="lastname" value="<?php echo $data_users['lastname'];?>" id="last_name" alt="<?php echo string_get_word('Please provide the <b>Last Name</b>.');?>" />	
										</div>
										<div class="control-group">
											<label class="control-label" for="company"><?php echo string_get_word('Company Name');?><em class="error">*</em></label><br />
											<input class="input-large required" type="text" name="company" value="<?php echo $data_users['company'];?>" id="company" alt="<?php echo string_get_word('Please provide the <b>Company Name</b>.');?>" />											
										</div>
										<div class="control-group">
											<label class="control-label" for="role"><?php echo string_get_word('Role');?><em class="error"></em></label><br />
											<input class="input-large" type="text" name="role" value="<?php echo $data_users['role'];?>" id="role" alt="<?php echo string_get_word('Please provide the <b>Role</b>.');?>" />			
										</div>										
										<div class="control-group">
											<label class="control-label" for="email"><?php echo string_get_word('Email Address');?><em class="error">*</em></label><br />
											<input class="input-large required" type="text" name="email" value="<?php echo $data_users['email'];?>" id="email" alt="<?php echo string_get_word('Please provide the <b>Email Address</b>.');?>" />			
										</div>
										<div class="control-group">
											<label class="control-label" for="enabled"><?php echo string_get_word('Account Status');?><em class="error">*</em></label><br />
											<select id="enabled" name="enabled" class="input-large required" alt="<?php echo string_get_word('Please choose an option for <b>Account Status</b>.');?>" >
												<?php foreach( $dropdown['data_enabled'] as $_id => $_data ) {?>
													<?php if ($data_users['user_id'] == null) {?>
														<option value="<?php echo $_id;?>"<?php echo ( ($_id==$data_users['enabled'])?'':'selected');?>>
													<?php } else {?>
														<option value="<?php echo $_id;?>"<?php echo ( ($_id==$data_users['enabled'])?'selected':'');?>>
													<?php }?>
													<?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
												<?php }?>							
											</select>
										</div>											
									</div><!-- ENDS LEFT SIDE-->
									
									<div class="span6"><!-- MIDDLE SIDE-->
										<div class="control-group">
											<label class="control-label" for="group"><?php echo string_get_word('Group');?><em class="error">*</em></label><br />
											<select id="group" name="group" class="input-large required" alt="<?php echo string_get_word('Please select a <b>Group</b>.');?>" >
												<option value=""><?php echo string_get_word('Select from the list');?></option>
												<?php foreach( $dropdown['data_groups'] as $_id=>$_data ){
													if ($_id!=1 OR ($_id==1 AND ($super_admin OR $data_users['group_id']==1))) {
												?>
														<option value="<?php echo $_id;?>" <?php echo ( ($_data['group_id']==$data_users['group_id'])?'selected':'' );?>><?php echo $_data['group_name'];?><?php echo string_get_word('system_white_space');?></option>
												<?php 
													}
												}?>
											</select>
										</div>
										<div class="control-group">
											<label class="control-label" for="vendor"><?php echo string_get_word('Vendor');?><em class="error" id="errorvendor" style="display: none;">*</em></label><br />
											<select id="vendor" name="vendor" class="input-large required" alt="<?php echo string_get_word('Please select a <b>Vendor</b>.');?>" >
												<option value=""><?php echo string_get_word('Select from the list');?></option>
												<?php foreach( $dropdown['data_vendor'] as $_id => $_data ){?>
													<option value="<?php echo $_id;?>" <?php echo ( ($_data['vendor_id']==$data_users_references['vendor']['related_id'])?'selected':'' );?>><?php echo $_data['vendor_name'];?><?php echo string_get_word('system_white_space');?></option>
												<?php }?>
											</select>
										</div>
										<div class="control-group">
											<label class="control-label" for="lab"><?php echo string_get_word('Lab');?><em class="error" id="errorvendor" style="display: none;">*</em></label><br />
											<select id="lab" name="lab" class="input-large required" alt="<?php echo string_get_word('Please select a <b>Lab</b>.');?>" >
												<option value=""><?php echo string_get_word('Select from the list');?></option>
												<?php foreach( $dropdown['data_labs'] as $_id => $_data ){?>
													<option value="<?php echo $_id;?>" <?php echo ( ($_data['lab_id']==$data_users_references['lab']['related_id'])?'selected':'' );?>><?php echo $_data['name'];?><?php echo string_get_word('system_white_space');?></option>
												<?php }?>
											</select>
										</div>
										<div class="control-group">
											<label class="control-label" for="stakeholder"><?php echo string_get_word('Stakeholder Group');?><em class="error"></em></label><br />
											<?php
											$data_stakeholder_ids = explode(",",$data_users['stakeholder_id']);
											foreach( $dropdown['data_stakeholders'] as $_id=>$_data ){?>
												<div style='width: 200px;display: inline-block;'?>
												<input type='checkbox' value='<?php echo $_id;?>' name='stakeholder[]' id='stakeholder' <?php echo (in_array($_id,$data_stakeholder_ids)?'checked':'');?> />
												<?php echo $_data['label_name'];?>
												</div>
											<?php }?>
										</div>										
									</div><!-- ENDS MIDDLE SIDE-->
								
								</div><!-- End span 5-->
								
								<div class="span5"><!-- RIGHT SIDE-->
									<div class="row">
										<h3 id="preferences"><?php echo string_get_word('Access Permissions');?></h3>
										<p><?php echo string_get_word('Please assign access permissions for this user:');?></p>
										<?php foreach( $data_modules as $_id=>$_data ){?>						
											<div class="controls">
												<label class="checkbox">											
													<input type="checkbox" name="access<?php echo (!$super_admin AND $_data['super_admin']==1)?'-disabled':'';?>[<?php echo $_data['alias'];?>]" value="true" <?php 
													
													//do not checked by default if it is super admin checkbox
													if (!$super_admin AND $_data['super_admin']==1) {
														if ((bool)$data_users['preferences']['access'][$_data['alias']]===true) {
															echo 'checked="checked"';
														}
													}
													elseif ((bool)$data_users['preferences']['access'][$_data['alias']]===true OR (!isset($data_users['preferences']['access'][$_data['alias']]) AND $_data['super_admin']==0)) {
														echo 'checked="checked"';
													}
													
													//disable superadmin checkbox if this user is not super admin
													echo ((!$super_admin AND $_data['super_admin']==1)?'disabled="disabled"':'');?> />
													<?php echo string_get_word($_data['name']);?>
													
													<?php if (!$super_admin AND $_data['super_admin']==1) { ?>
														<input type='hidden' name="access[<?php echo $_data['alias'];?>]" value="<?php echo ((bool)$data_users['preferences']['access'][$_data['alias']])?'true':'false';?>" />
													<?php }?>
												</label>
											</div>
										<?php }?>

										
									</div>
									<br/><br/>
									<div class="row">
										<h3 id="preferences"><?php echo string_get_word('Admin Permissions');?></h3>
										<p><?php echo string_get_word('Please assign admin permissions for this user (Only Super Administrator can modify special permissions):');?></p>
										<div class="control-group">
											<label class="control-label" for="admin"><?php echo string_get_word('Admin Access');?><em class="error">*</em></label><br />
											<select id="admin" name="admin<?php echo (!$super_admin?'-disabled':'');?>" class="input-large required" alt="<?php echo string_get_word('Please choose an option for <b>Admin Access</b>.');?>" <?php echo ($super_admin?'':'disabled');?> >
												<?php foreach( $dropdown['data_admin'] as $_id=>$_data ){?>
												<option value="<?php echo $_id;?>" <?php echo (($_id==$data_users['admin_access'])?'selected':'' );?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
												<?php }?>							
											</select >
											<?php if (!$super_admin) { ?>
												<input type='hidden' name='admin' value='<?php echo $data_users['admin_access'];?>' />		
											<?php } ?>
										</div>
										<div class="control-group">
											<label class="control-label" for="wo_manager"><?php echo string_get_word('Work Order Manager');?><em class="error">*</em></label><br />
											<select id="wo_manager" name="wo_manager" class="input-large required" alt="<?php echo string_get_word('Please choose an option for <b>Work Order Manager</b>.');?>" <?php echo ($super_admin?'':'disabled');?>>
												<?php foreach( $dropdown['data_wo_manager'] as $_id=>$_data ){?>
												<option value="<?php echo $_id;?>" <?php echo (($_id==$data_users['wo_manager'])?'selected':'' );?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
												<?php }?>							
											</select>
											<?php if (!$super_admin) { ?>
												<input type='hidden' name='wo_manager' value='<?php echo $data_users['wo_manager'];?>' />		
											<?php } ?>
										</div>		
									</div>								
								</div><!-- End RIGHT SIDE-->
							</div><!-- End row-fluid -->
						</div><!-- End TAB SUMMARY -->					
				  </div><!-- End TAB Content -->		
			  </div><!-- End Tabbable -->		
		  </div><!-- End Class -->						
			<?php template_load( 'footer' );?>
			
<script>

$(document).ready(function(){
	
	$(function() {
		
		//----------------------------------------------------------
		// checking if the selected group item is a vendor group
		//----------------------------------------------------------
		$("#group").change(function( e ) {
			enableVendor();
		});		

		//----------------------------------------------------------
		// checking if the selected group item is a device lead group
		//----------------------------------------------------------
		$("#group").change(function( e ) {
			enableLab();
		});

		//----------------------------------------------------------
		// Handle access permissions and stakeholder groups based on group selection
		//----------------------------------------------------------
		$("#group").change(function( e ) {
			handleGroupSelection();
		});

		//Check if it's a vendor group when the form is loaded.
		enableVendor();
		enableLab();
		handleGroupSelection();

		//-----------------------------------------
		// Save button
		//-----------------------------------------
		$('.button-save').each(function() { 
			$(this).click(function( e ) {
				var _selection=false;
				$('#<?php echo _Q_VAR_TASK;?>').val('save');
				$('#form-create').submit();
				return false;
			});
		});
		
		//-----------------------------------------
		// Cancel button
		//-----------------------------------------
		$('#button-cancel').click(function( e ) {			
			$('#<?php echo _Q_VAR_ACTION;?>').val('main');
			$('#form-create').submit();
		});
		
		//-----------------------------------------
		// Validate data
		//-----------------------------------------
		$('.validate').click(function(e) { 
			e.preventDefault();
			var _pass = true;
			$('#<?php echo _Q_VAR_TASK;?>').val('submit');
			$('#<?php echo _Q_VAR_ACTION;?>').val('save');
			
			//------------------------------------------------------------
			// Validate required fields only if no data is in the field 
			// and if the field is visible.
			//------------------------------------------------------------
			$(".required").each(function (i,obj) {				
				if( $(this).val() == '' && $(this).is(':visible') ) {
					var item = this;
					bootbox.alert( $(this).attr('alt'), function($item) {item.focus();} );
					_pass = false;
					return false;
				}
			});

			// Validate first name
			if (_pass && containSpaces($("#first_name").val())) {
				bootbox.alert( "Please re-enter the first name. It may not contain any spaces.", function() {$("#first_name").focus();});		
				_pass = false;
				return false;
			}
			
			// Validate last name
			if (_pass && containSpaces($("#last_name").val())) {
				bootbox.alert( "Please re-enter the last name. It may not contain any spaces.", function() {$("#last_name").focus();});			
				_pass = false;
				return false;
			}			

			// Validate email address
			if (_pass && !isValidEmailAddress($("#email").val())) {
				bootbox.alert( "Invalid Email address. Please re-enter it and try again.", function() {$("#email").focus();});			
				_pass = false;
				return false;
			}		
		});	//End validation
	});
});

//------------------------------------------------
//	Function to Validating the email address
//	@param emailAddress
//	@return true if it's a valid email address
//------------------------------------------------
function isValidEmailAddress(emailAddress) {
    var pattern = new RegExp(/^((([a-z]|\d|[!#\$%&'\*\+\-\/=\?\^_`{\|}~]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])+(\.([a-z]|\d|[!#\$%&'\*\+\-\/=\?\^_`{\|}~]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])+)*)|((\x22)((((\x20|\x09)*(\x0d\x0a))?(\x20|\x09)+)?(([\x01-\x08\x0b\x0c\x0e-\x1f\x7f]|\x21|[\x23-\x5b]|[\x5d-\x7e]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])|(\\([\x01-\x09\x0b\x0c\x0d-\x7f]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF]))))*(((\x20|\x09)*(\x0d\x0a))?(\x20|\x09)+)?(\x22)))@((([a-z]|\d|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])|(([a-z]|\d|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])([a-z]|\d|-|\.|_|~|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])*([a-z]|\d|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])))\.)+(([a-z]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])|(([a-z]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])([a-z]|\d|-|\.|_|~|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])*([a-z]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])))\.?$/i);
    return pattern.test(emailAddress);
};

//------------------------------------------------
//	Function to check if a string contains spaces
//	@param target string "s"
//	@return true if the string contains spaces.
//------------------------------------------------
function containSpaces(s) {
    return s.indexOf(' ') >= 0;
};

//-------------------------------------------------------
//	Function to enable the vendor dropdown list when vendor 
//  related group has been selected.
//	@param none
//-------------------------------------------------------
function enableVendor() {
	//If it's a vendor group
	if( ($("#group option[value='" + $("#group").val() + "']").text().toLowerCase()).indexOf('vendors') == -1 ){
		$("#vendor").attr('disabled', 'disabled');
		$('#vendor').removeClass('required');
		$('#vendor option:eq(0)').attr('selected', 'selected')
		$('#errorvendor').hide();
	}
	else {
		$("#vendor").removeAttr('disabled');
		$('#vendor').addClass('required');
		$('#errorvendor').show();
	}
};

//-------------------------------------------------------
//	Function to enable the lab dropdown list when lab lead 
//  has been selected.
//	@param none
//-------------------------------------------------------
function enableLab() {
	//If it's a lab group
	if( ($("#group option[value='" + $("#group").val() + "']").text().toLowerCase()).indexOf('device lead') == -1 ){
		$("#lab").attr('disabled', 'disabled');
		$('#lab').removeClass('required');
		$('#lab option:eq(0)').attr('selected', 'selected')
		$('#errorlab').hide();
	}
	else {
		$("#lab").removeAttr('disabled');
		//$('#lab').addClass('required');
		$('#errorlab').show();
	}
};

//-------------------------------------------------------
//	Function to handle access permissions and stakeholder groups
//	based on group dropdown selection
//	@param none
//-------------------------------------------------------
function handleGroupSelection() {
	const groupId = $("#group").val();
	const asBuiltOnlyId = "32";

	if (groupId === asBuiltOnlyId) {
		// Uncheck all access permission checkboxes
		$('input[name^="access"]').each(function() {
			if (!$(this).attr('disabled')) {
				$(this).prop('checked', false);
			}
		});

		// Uncheck all stakeholder group checkboxes
		$('input[name="stakeholder[]"]').prop('checked', false);
	} else if (groupId !== '') {
		// Check specific access permission checkboxes
		$('input[name="access[consumer_project]"]').prop('checked', true);
		$('input[name="access[m2m_project]"]').prop('checked', true);
		$('input[name="access[pc]"]').prop('checked', true);
	}
}

//------------------------------------------------
// Purpose:
// if we've scrolled more than the navigation,
// change its position to fixed to stick to top,
// otherwise change it back to relative
//------------------------------------------------
$(function() { 
	// grab the initial top offset of the navigation
	var sticky_navigation_offset_top = $('#fixed-buttons').offset().top;   
	// our function that decides weather the navigation bar should have "fixed" css position or not.
	var sticky_navigation = function(){
		var scroll_top = $(window).scrollTop(); // our current vertical position from the top         

		if (scroll_top > sticky_navigation_offset_top) {
			$('#fixed-buttons').addClass('subnav-fixed');
			$('#pct_progress').css('width','85%');
		} else {
			$('#fixed-buttons').removeClass('subnav-fixed');
			$('#pct_progress').css('width','100%');
		}  
	};     
	// run our function on load
	sticky_navigation();     
	// and run it again every time you scroll
	$(window).scroll(function() {
			 sticky_navigation();
	}); 
});
</script>
<script src="/pc/javascript/modal.js"></script>
<script src="/pc/javascript/validations/addUserValidator.js"></script>
<script>
	function handleFormValidation() {
		const {isValid, errors} = window.AddUserValidator.validate();
		if(!isValid) {
			const errorHtml = `
				<ol>
					${errors.map((error) => `<li>${error}</li>`).join('')}
				</ol>
			`;
			document.getElementById('validation-modal-body').innerHTML = errorHtml;
			openValidationModal();
			return false;
		}
		
		document.getElementById('form-create').submit();
	}
</script>