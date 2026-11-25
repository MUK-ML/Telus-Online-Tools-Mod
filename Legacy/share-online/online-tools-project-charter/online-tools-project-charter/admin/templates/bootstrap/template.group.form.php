<?php
/**
* @version $Id: template.users.form.php
* @package Project Charter
* @subpackage	Templates
*/
global $data_group,$data_users_references;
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
				<?php echo html_input_hiddens( array( _Q_VAR_ID =>(int)$data_group['group_id'] ) );?>
				<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'group_form_save') );?>
				<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
				<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
				<div class="row-fluid">
					<div class="subnav" id="fixed-buttons">			
						<div class="span10">
							<button class="btn btn-primary" name="button-save" id="button-save" type="button" onclick="handleFormValidation()" value="submit"><i class="icon-envelope icon-white"></i> Save</button>
							<button class="btn" name="button-cancel" id="button-cancel" type="submit" value="submit">Cancel</button>
						</div><!--End span 10-->
					</div>
				</div><!--End row fluid-->
				<div class="clear"><br /></div>				
					<div class="tab-content">
						<div class="tab-pane active" id="tabs-summary">
							<div class="row-fluid">
								<div class="span12">
								<legend >
									<span id='tutorial-summary'>
										Group Details 
										<?php 
										if (isset($data_group['active_users'])) { ?>
										<span class="badge badge-warning" style="font-size: 10pt;">Users Count: <?php echo $data_group['active_users'];?></span>
										<?php } ?>
									</span>
								</legend>
									<table class="table table-bordered">
										<tr>
											<td>
												<legend class='small'><span class="label" style="font-size: 12pt;">General</span></legend>
												<div class="row-fluid">
													<div class="span3">
														<label class="control-label " for="name">Name<em class="error">*</em></label><br />
														<input class="input-large required" type="text" name="name" value="<?php echo $data_group['name'];?>" id="name" alt="Please provide the <b>Group Name</b>." />				
													</div>
													<div class="span3">
														<div class="control-group">
															<label class="control-label" for="admin_access">Admin Access</label><br />
															<select id="admin_access" name="admin_access" class="input-large required" alt="Please select a choice for <b>Admin Access</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['admin_access']==1?"selected":"");?> >Yes</option>
															</select>
														</div>				
													</div>
													<div class="span3">
														<div class="control-group">
															<label class="control-label" for="tier_access">Tier Access</label><br />
															<select id="tier_access" name="tier_access" class="input-large required" alt="Please select a choice for <b>Tier Access</b>" >
																<option value="1,2,3,4,5,7,8,9" <?php echo ($data_group['preferences']['projects']['tier_access']=="1,2,3,4,5,7,8,9"?"selected":"");?> >Consumer Only</option>
																<option value="6" <?php echo ($data_group['preferences']['projects']['tier_access']=="6"?"selected":"");?> >SIM Only</option>
																<option value="1,2,3,4,5,6,7,8,9" <?php echo ($data_group['preferences']['projects']['tier_access']=="1,2,3,4,5,6,7,8,9"?"selected":"");?>>All</option>
															</select>
														</div>				
													</div>
													<div class="span3">
															
													</div>
												</div>
											</td>
										</tr>
										<tr>
											<td>
												<legend class='small'><span class="label" style="font-size: 12pt;">Project Control</span></legend>
												<div class="row-fluid">
													<div class="span3">
														<div class="control-group">
															<label class="control-label" for="show_all">Show All Projects</label><br />
															<select id="show_all" name="show_all" class="input-large required" alt="Please select a choice for <b>Show All Projects</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['projects']['show_all']==1?"selected":"");?> >Yes</option>
															</select>
														</div>
														<div class="control-group">
															<label class="control-label" for="add">Add New Project</label><br />
															<select id="add" name="add" class="input-large required" alt="Please select a choice for <b>Add New Project</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['projects']['add']==1?"selected":"");?> >Yes</option>
															</select>
														</div>
													</div>
													
													<div class="span3">
														<div class="control-group">
															<label class="control-label" for="delete">Delete Project</label><br />
															<select id="delete" name="delete" class="input-large required" alt="Please select a choice for <b>Delete Project</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['projects']['delete']==1?"selected":"");?> >Yes</option>
															</select>
														</div>
														<div class="control-group">
															<label class="control-label" for="close">Close Project</label><br />
															<select id="close" name="close" class="input-large required" alt="Please select a choice for <b>Close Project</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['projects']['close']==1?"selected":"");?> >Yes</option>
															</select>
														</div>
													</div>
													
													<div class="span3">
														<div class="control-group">
															<label class="control-label" for="pc_v">Modify PC-V</label><br />
															<select id="pc_v" name="pc_v" class="input-large required" alt="Please select a choice for <b>Modify PC-V</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['projects']['pc_v']==1?"selected":"");?> >Yes</option>
															</select>
														</div>
													</div>
													<div class="span3">
														<div class="control-group">
															<label class="control-label" for="audit_data">Audit Data</label><br />
															<select id="audit_data" name="audit_data" class="input-large required" alt="Please select a choice for <b>Access Project Schedule</b>" >
																<option value="None">No Access</option>
																<option value="RO" <?php echo ($data_group['preferences']['projects']['audit_data']=='RO'?"selected":"");?> >RO</option>
																<option value="RW" <?php echo ($data_group['preferences']['projects']['audit_data']=='RW'?"selected":"");?> >RW</option>
															</select>
														</div>
													</div>
												</div>
											</td>
										</tr>
										<tr>
											<td>
												<legend class='small'><span class="label" style="font-size: 12pt;">Project Tabs</span></legend>
												<div class="row-fluid">
													<div class="span3">
														<div class="control-group">
															<label class="control-label" for="show_lte_bands_table">Show Bands Info Tabs</label><br />
															<select id="show_lte_bands_table" name="show_lte_bands_table" class="input-large required" alt="Please select a choice for <b>Show Bands Info Tabs</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['projects']['show_lte_bands_table']==1?"selected":"");?> >Yes</option>
															</select>
														</div>
														<div class="control-group">
															<label class="control-label" for="show_history">Show History Tab</label><br />
															<select id="show_history" name="show_history" class="input-large required" alt="Please select a choice for <b>Show History Tabs</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['projects']['show_history']==1?"selected":"");?> >Yes</option>
															</select>
														</div>
														<div class="control-group">
															<label class="control-label" for="show_device_family">Show Device Family Tab</label><br />
															<select id="show_device_family" name="show_device_family" class="input-large required" alt="Please select a choice for <b>Show Device Family Tabs</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['projects']['show_device_family']==1?"selected":"");?> >Yes</option>
															</select>
														</div>
													</div>
													<div class="span3">
														<div class="control-group">
															<label class="control-label" for="summary_tab">Summary</label><br />
															<select id="summary_tab" name="summary_tab" class="input-large required" alt="Please select a choice for <b>Summary Tab</b>">
																<option value="HIDE">HIDE</option>
																<option value="RO" <?php echo ($data_group['preferences']['tabs']['Summary'][1]=='RO'?"selected":"");?> >RO</option>
																<option value="RW" <?php echo ($data_group['preferences']['tabs']['Summary'][1]=='RW'?"selected":"");?> >RW</option>
															</select>
														</div>
														<div class="control-group">
															<label class="control-label" for="device_specification_tab">Device Specification</label><br />
															<select id="device_specification_tab" name="device_specification_tab" class="input-large required" alt="Please select a choice for <b>Device Specification</b>">
																<option value="HIDE">HIDE</option>
																<option value="RO" <?php echo ($data_group['preferences']['tabs']['Device Specification'][1]=='RO'?"selected":"");?> >RO</option>
																<option value="RW" <?php echo ($data_group['preferences']['tabs']['Device Specification'][1]=='RW'?"selected":"");?> >RW</option>
															</select>
														</div>
													</div>
													<div class="span3">
														<div class="control-group">
															<label class="control-label" for="additional_information_tab">Additional Information</label><br />
															<select id="additional_information_tab" name="additional_information_tab" class="input-large required" alt="Please select a choice for <b>Additional Information</b>">
																<option value="HIDE">HIDE</option>
																<option value="RO" <?php echo ($data_group['preferences']['tabs']['Additional Information'][1]=='RO'?"selected":"");?> >RO</option>
																<option value="RW" <?php echo ($data_group['preferences']['tabs']['Additional Information'][1]=='RW'?"selected":"");?> >RW</option>
															</select>
														</div>
														<div class="control-group">
															<label class="control-label" for="project_assets_tab">Project Assets</label><br />
															<select id="project_assets_tab" name="project_assets_tab" class="input-large required" alt="Please select a choice for <b>Project Assets</b>">
																<option value="HIDE">HIDE</option>
																<option value="RO" <?php echo ($data_group['preferences']['tabs']['Project Assets'][1]=='RO'?"selected":"");?> >RO</option>
																<option value="RW" <?php echo ($data_group['preferences']['tabs']['Project Assets'][1]=='RW'?"selected":"");?> >RW</option>
															</select>
														</div>														
													</div>
													<div class="span3">														
														<div class="control-group">
															<label class="control-label" for="trp_tab">TRP</label><br />
															<select id="trp_tab" name="trp_tab" class="input-large required" alt="Please select a choice for <b>TRP</b>">
																<option value="HIDE">HIDE</option>
																<option value="RO" <?php echo ($data_group['preferences']['tabs']['TRP'][1]=='RO'?"selected":"");?> >RO</option>
																<option value="RW" <?php echo ($data_group['preferences']['tabs']['TRP'][1]=='RW'?"selected":"");?> >RW</option>
															</select>
														</div>
														<div class="control-group">
															<label class="control-label" for="scope_matrix_tab">Scope Matrix</label><br />
															<select id="scope_matrix_tab" name="scope_matrix_tab" class="input-large required" alt="Please select a choice for <b>Scope Matrix</b>">
																<option value="HIDE">HIDE</option>
																<option value="RO" <?php echo ($data_group['preferences']['tabs']['Scope Matrix'][1]=='RO'?"selected":"");?> >RO</option>
																<option value="RW" <?php echo ($data_group['preferences']['tabs']['Scope Matrix'][1]=='RW'?"selected":"");?> >RW</option>
															</select>
														</div>
														<div class="control-group">
															<label class="control-label" for="design_package_tab">Design Package</label><br />
															<select id="design_package_tab" name="design_package_tab" class="input-large required" alt="Please select a choice for <b>Design Package</b>">
																<option value="HIDE">HIDE</option>
																<option value="RO" <?php echo ($data_group['preferences']['tabs']['Design Package'][1]=='RO'?"selected":"");?> >RO</option>
																<option value="RW" <?php echo ($data_group['preferences']['tabs']['Design Package'][1]=='RW'?"selected":"");?> >RW</option>
															</select>
														</div>
													</div>
												</div>
											</td>
										</tr>
										<tr>
											<td>
												<legend class='small'><span class="label" style="font-size: 12pt;">Other Features</span></legend>
												<div class="row-fluid">
													<div class="span3">	
														<div class="control-group">
															<label class="control-label" for="schedule">Access Project Schedule</label><br />
															<select id="schedule" name="schedule" class="input-large required" alt="Please select a choice for <b>Access Project Schedule</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['projects']['schedule']==1?"selected":"");?> >Yes</option>
															</select>
														</div>
														
													</div>
													<div class="span3">	
														<div class="control-group">
															<label class="control-label" for="schedule_overview">Schedule Overview</label><br />
															<select id="schedule_overview" name="schedule_overview" class="input-large required" alt="Please select a choice for <b>Schedule Overview</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['projects']['schedule_overview']==1?"selected":"");?> >Yes</option>
															</select>
														</div>
													</div>
													<div class="span3">	
														<div class="control-group">
															<label class="control-label" for="search">Project Data Search Functions</label><br />
															<select id="search" name="search" class="input-large required" alt="Please select a choice for <b>Project Data Search Functions</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['projects']['search']==1?"selected":"");?> >Yes</option>
															</select>
														</div>
													</div>
													<div class="span3">	
														<div class="control-group">
															<label class="control-label" for="parser">Standalone Log Parser</label><br />
															<select id="search" name="parser" class="input-large required" alt="Please select a choice for <b>Standalone Log Parser</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['projects']['parser']==1?"selected":"");?> >Yes</option>
															</select>
														</div>
													</div>
												</div>
											</td>
										</tr>
										<tr>
											<td>
												<legend class='small'><span class="label" style="font-size: 12pt;">As-Built Database</span></legend>
												<div class="row-fluid">
													<div class="span3">	
														<div class="control-group">
															<label class="control-label" for="asbuilt_view">Access Permission</label><br />
															<select id="asbuilt_view" name="asbuilt_view" class="input-large required" alt="Please select a choice for <b>As-Built Access Permission</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['asbuilt']['view']==1?"selected":"");?> >Yes</option>
															</select>
														</div>														
													</div>
													<div class="span3">	
														<div class="control-group">
															<label class="control-label" for="asbuilt_reports">Reports</label><br />
															<select id="asbuilt_reports" name="asbuilt_reports" class="input-large required" alt="Please select a choice for <b>As-Built Reports</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['asbuilt']['reports']==1?"selected":"");?> >Yes</option>
															</select>
														</div>
													</div>
													<div class="span3">	
														<div class="control-group">
															<label class="control-label" for="asbuilt_show_hidden_projects">Show Hidden Projects</label><br />
															<select id="asbuilt_show_hidden_projects" name="asbuilt_show_hidden_projects" class="input-large required" alt="Please select a choice for <b>As-Built Hidden Projects</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['asbuilt']['show_hidden_projects']==1?"selected":"");?> >Yes</option>
															</select>
														</div>
													</div>
													<div class="span3">	
														<div class="control-group">
															<label class="control-label" for="asbuilt_add">Add Project</label><br />
															<select id="asbuilt_add" name="asbuilt_add" class="input-large required" alt="Please select a choice for <b>As-Built Add Project</b>" >
																<option value="0">No</option>
																<option value="1" <?php echo ($data_group['preferences']['asbuilt']['add']==1?"selected":"");?> >Yes</option>
															</select>
														</div>	
													</div>
												</div>
											</td>
										</tr>
									</table>
								</div>
							</div>
						</div><!-- End TAB SUMMARY -->						
					</div>
		  </div><!-- End Class -->						
			<?php template_load( 'footer' );?>
			
<script>

$(document).ready(function(){
	
	$(function() {
		//-----------------------------------------
		// Save button
		//-----------------------------------------
		$('.button-save').each(function() { 
			$(this).click(function( e ) {
				var _selection=false;
				$('#<?php echo _Q_VAR_TASK;?>').val('group_form_save');
				$('#form-create').submit();
				return false;
			});
		});
		
		//-----------------------------------------
		// Cancel button
		//-----------------------------------------
		$('#button-cancel').click(function( e ) {			
			$('#<?php echo _Q_VAR_ACTION;?>').val('groups');
			$('#form-create').submit();
		});
		
		//-----------------------------------------
		// Validate data
		//-----------------------------------------
		$('.validate').click(function(e) { 
			e.preventDefault();
			var _pass = true;
			$('#<?php echo _Q_VAR_TASK;?>').val('submit');
			$('#<?php echo _Q_VAR_ACTION;?>').val('group_form_save');
			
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

			//Final check 
			if (_pass) {
				$('#form-create').submit();
			}
		});	//End validation
	});
});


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
<script src="/pc/javascript/validations/addGroupValidator.js"></script>
<script>
	function handleFormValidation() {
		const {isValid, errors} = window.AddGroupValidator.validate();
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