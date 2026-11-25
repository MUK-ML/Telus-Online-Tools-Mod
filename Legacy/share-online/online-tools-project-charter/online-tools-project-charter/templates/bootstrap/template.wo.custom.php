<?php
/**
* @version $Id: template.project.php 81 2013-07-23 20:57:58Z x119808 $
* @package Project Charter
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $Session,$DB,$hiddens,$pagination,$message,$preferences;
global $data_projects,$data_lab_leads,$data_WO,$data_WO_history,$_email_recipients,$data_po_id;
#
template_javascript_load( array( _JS_FILE_CLEDITOR ) );
template_css_load( array( 'jquery.cleditor.css' ),_JS_FILE_CLEDITOR );
template_javascript_load( array( _JS_FILE_JQUERY_QTIPS ) );
template_css_load( array( 'jquery.qtip.min.css' ),_JS_FILE_JQUERY_QTIPS );
#
template_load( 'header' );	
#
#read only?
$read_only = '';
if (isset($data_WO) AND $data_WO['WO_status'] == 0) {
	$read_only = 'readonly';
}
?>
			<div class="row-fluid">
				<?php  if( $message ){ ?>
					<div class="alert alert-block">
						<a class="close" data-dismiss="alert" href="#">x</a>
						<h4 class="alert-heading"><?php echo string_get_word('System Message');?></h4>
						<?php echo $message;?>
					</div>					
					<div class="clear"></div>
				<?php }?>							
				<ul class="breadcrumb">
					<li><a href="<?php echo http_get_link('index',array('do'=>'main'))?>"><?php echo string_get_word('Home');?></a> <span class="divider">/</span></li>				
					<li><a href="<?php echo http_get_link('schedule',array('do'=>'main'))?>"><?php echo string_get_word('Work Order Management');?></a> <span class="divider">/</span></li>	
					<li><?php echo string_get_word('Custom WO');?></li>	
					<?php if ($hiddens[_Q_VAR_ACTION]=='update_custom_WO') { ?>
						<li> <span class="divider">/</span><?php echo string_get_word('WO#: '). $data_WO['WO_id'];?></li>	
					<?php } ?>
				</ul>
			</div>
			<div class="">
			<form class="form-inline" name="form-create" id="form-create" action="<?php echo http_get_link('schedule',array());?>" method="post">
				<?php echo html_input_hiddens( $hiddens );?>
				<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
				<div class="row-fluid">
					<div class="subnav" id="fixed-buttons">
						<div class="">
							<?php if ($hiddens[_Q_VAR_ACTION]!='update_custom_WO' OR $data_WO['WO_status'] != 0) { ?>
								<button class="btn" name="button-save" id="tutorial-save" type="button" value="submit" onclick="handleFormValidation()"><i class="icon-envelope"></i> <?php echo ($hiddens[_Q_VAR_ACTION]=='update_custom_WO'?string_get_word('Update WO'):string_get_word('Send WO'));?> </button>
								
								<?php if ($hiddens[_Q_VAR_ACTION]=='update_custom_WO') { ?>
									<button class="btn" name="button-cancel" id="button-cancel" type="submit" value="submit"><i class="icon-remove"></i> <?php echo string_get_word('Cancel WO');?> </button>
								<?php } ?>
							<?php } else {?>
								<div class="label label-default" style='display: inline-block;text-align: center;'><?php echo string_get_word('This WO has been cancelled.');?></div>
							<?php } ?>
							
						</div>
					</div>
				</div>
				<div class="clear"><br /></div>
				<div class="tabbable"> <!-- Only required for left/right tabs -->						
					<ul id="project-tabs" class="nav nav-tabs">
						<li class="active" id=""><a href="#tabs-wo_details" data-toggle="tab" id="tutorial-tabs"><?php echo string_get_word('WO Details');?></a></li>
						<li class="" id=""><a href="#tabs-wo_history" data-toggle="tab" id="tutorial-tabs"><?php echo string_get_word('History');?></a></li>
					</ul>
					<div class="tab-content" id="">
						<div class="tab-pane active" id="tabs-wo_details">
							<div class="row-fluid">
								<div class="span5">
									<div class="span12"><!-- LEFT SIDE-->
										<div class="" id='tutorial-related-project'>
											<label class="" for=""><?php echo string_get_word('Related Project');?><em class="error">*</em></label><br />
											<div class="controls">
											<select id="project" name="project" class="input-large" alt="<?php echo string_get_word('Select a project from the list');?>" <?php echo $read_only;?>>
												<?php if ($hiddens[_Q_VAR_ACTION]=='save_custom_WO') { ?>
													<option value="0"><?php echo string_get_word('Select a project from the list');?></option>
												<?php } ?>
												
												<?php if ($hiddens[_Q_VAR_ACTION]=='save_custom_WO' OR $data_WO['project_id']==-1) { ?>
													<option value="-1" <?php echo ($data_WO['project_id']==-1?'selected':'');?> ><?php echo string_get_word('Other');?></option>
												<?php } ?>
												<?php if ($hiddens[_Q_VAR_ACTION]=='save_custom_WO' OR $data_WO['project_id']==-2) { ?>
													<option value="-2" <?php echo ($data_WO['project_id']==-2?'selected':'');?> ><?php echo string_get_word('Project Coordination');?></option>
												<?php } ?>
												<?php if ($hiddens[_Q_VAR_ACTION]=='save_custom_WO' OR $data_WO['project_id']==-3) { ?>
													<option value="-3" <?php echo ($data_WO['project_id']==-3?'selected':'');?> ><?php echo string_get_word('Device Post Launch Support');?></option>
												<?php } ?>
												<?php if ($hiddens[_Q_VAR_ACTION]=='save_custom_WO' OR $data_WO['project_id']==-4) { ?>
													<option value="-4" <?php echo ($data_WO['project_id']==-4?'selected':'');?> ><?php echo string_get_word('Device Realization Support');?></option>
												<?php } ?>
												<?php if ($hiddens[_Q_VAR_ACTION]=='save_custom_WO' OR $data_WO['project_id']==-5) { ?>
													<option value="-5" <?php echo ($data_WO['project_id']==-5?'selected':'');?> ><?php echo string_get_word('On-Site Testing');?></option>
												<?php } ?>
												<?php foreach( $data_projects as $_project_id=>$_project_data ){?>
													<?php if ($hiddens[_Q_VAR_ACTION]=='save_custom_WO' OR $data_WO['project_id']==$_project_id) { ?>
														<option value="<?php echo $_project_id;?>" <?php echo ($data_WO['project_id']==$_project_id?'selected':'');?> ><?php echo $_project_data['vendor_name'].' '.$_project_data['project_name'].' - '.($_project_data['release_name']==''?'LAUNCH':$_project_data['release_name']);?><?php echo string_get_word('system_white_space');?></option>
													<?php } ?>
												<?php }?>
											</select>
											<p class="help-block"><?php echo string_get_word('');?></p>
											</div>
										</div>
										<div class="" id='tutorial-custom_project_name' style="<?php echo ($data_WO['project_id']==-1?'':'display: none;');?>" >
											<label class="" for=""><?php echo string_get_word('Project Name');?><em class="error"></em></label><br />
											<div class="controls">
												<input type='text' name='custom_project_name' id='custom_project_name' class="input-medium" value='<?php echo $data_WO['custom_project_name'];?>' <?php echo $read_only;?> />
											<p class="help-block"><?php echo string_get_word('');?></p>
											</div>										
										</div>
										<div class="" id='tutorial-start-date'>
											<label class="" for=""><?php echo string_get_word('Start Date');?><em class="error">*</em></label><br />
											<div class="controls">
												<div class="input-append date" id="dp3-start" data-date="<?php echo date('Y-m-d');?>" data-date-format="yyyy-mm-dd">
													<input class="input-small" style="width:100px !important;"  size="" type="text" name="date-start" value="<?php echo $data_WO['start_date'];?>" id="date-start" alt="<?php echo string_get_word('Please enter start date in yyyy-mm-dd format');?>" <?php echo $read_only;?> /><span class="add-on"><i class="icon-th" id="tutorial-date"></i></span>											
												</div>
												<p class="help-block"><?php echo string_get_word('');?></p>
											</div>
										</div>
										<div class="" id='tutorial-end-date'>
											<label class="" for=""><?php echo string_get_word('End Date');?><em class="error">*</em></label><br />
											<div class="controls">
												<div class="input-append date" id="dp3-end" data-date="<?php echo date('Y-m-d');?>" data-date-format="yyyy-mm-dd">
													<input class="input-small" style="width:100px !important;"  size="" type="text" name="date-end" value="<?php echo $data_WO['end_date'];?>" id="date-end" alt="<?php echo string_get_word('Please enter end date in yyyy-mm-dd format');?>" <?php echo $read_only;?> /><span class="add-on"><i class="icon-th" id="tutorial-date"></i></span>											
												</div>
												<p class="help-block"><?php echo string_get_word('');?></p>
											</div>
										</div>
										<div class="" id='tutorial-price'>
											<label class="" for=""><?php echo string_get_word('Price');?><em class="error">*</em></label><br />
											<div class="controls">
												$ <input type='text' name='price' id='price' class="input-medium" value='<?php echo $data_WO['WO_approved_price'];?>' <?php echo $read_only;?> />
											<p class="help-block"><?php echo string_get_word('');?></p>
											</div>										
										</div>
										<div class="" id='tutorial-po_id'>
											<label class="" for=""><?php echo string_get_word('PO#');?><em class="error"></em></label><br />
											<div class="controls">
											<select id="po_id" name="po_id" class="input-large" alt="<?php echo string_get_word('Select a PO# from the list');?>" <?php echo $read_only;?>>
												<option value="0"><?php echo string_get_word('Select a PO# from the list');?></option>
												<?php foreach( $data_po_id as $_po_id=>$_po_data ){
													if ($_po_data['enabled']==1 OR $data_WO['po_id']==$_po_id) {
													?>
														<option value="<?php echo $_po_id;?>" <?php echo ($data_WO['po_id']==$_po_id?'selected':'');?> ><?php echo $_po_data['po_number'].($_po_data['po_name']==''?'':' ('.$_po_data['po_name'].')');?><?php echo string_get_word('system_white_space');?></option>
												<?php	}
												}?>
											</select>
											<p class="help-block"><?php echo string_get_word('');?></p>
											</div>										
										</div>
										<div class="" id='tutorial-details'>
											<label class="control-label" for="details"><?php echo string_get_word('WO Details');?><em class="error">*</em>:</label><br />
											<textarea name="details" id="details" class="input-medium required" style="min-width:340px !important;height:200px;" alt="<?php echo string_get_word('Please provide Project Details.');?>" <?php echo $read_only;?> ><?php echo $data_WO['details'];?></textarea>
											<p class="help-block"><?php echo string_get_word('');?></p>
										</div>	
										<div class="" id='tutorial-comments'>
											<label class="control-label" for="comments"><?php echo string_get_word('WO Comments');?><em class="error"></em>:</label><br />
											<?php if ($data_WO['WO_comment'] != '') {
												echo nl2br($data_WO['WO_comment']).'<br/>';
											} ?>
											<input type='hidden' name='prev_comments' value='<?php echo $data_WO['WO_comment'];?>' />
											<textarea name="comments" id="comments" class="input-medium" style="min-width:340px !important;height:100px;" alt="<?php echo string_get_word('Please provide WO comments.');?>" <?php echo $read_only;?> ></textarea><br/>
											
											<p class="help-block"><?php echo string_get_word('');?></p>
										</div>	
									</div><!-- ENDS LEFT SIDE-->
								</div>
								<div class="span7"><!-- RIGHT SIDE-->
									<div class="row" id='tutorial-email-recipients'>
										<h2><?php echo string_get_word('Email Notification Recipients');?></h2>
										<p id=""><?php echo string_get_word('WO Manager and selected External Lab Lead will receive email notification by default.');?></p>
										<div class="lab_leads-table">
										</div>
										<span style='width: 70px;display: inline-block;'>To Others:</span> <textarea name='to_other' style='width: 300px;height: 50px;'><?php echo $_email_recipients['to_other'];?></textarea></br></br>
										<span style='width: 70px;display: inline-block;'>Cc Others:</span> <textarea name='cc_other' style='width: 300px;height: 50px;'><?php echo $_email_recipients['cc_other'];?></textarea></br></br>
										<span style='width: 70px;display: inline-block;'>Bcc Others:</span> <textarea name='bcc_other' style='width: 300px;height: 50px;'><?php echo $_email_recipients['bcc_other'];?></textarea></br></br>
									</div>
									<div class="row" id='tutorial-lab-lead'>
										<h2><?php echo string_get_word('External Lab Leads');?></h2>
										<p id=""><?php echo string_get_word('Select the Lab Lead that will handle the WO.');?></p>
										<div class="lab_leads-table">
										<?php
										$_x = 0;
										#Each lab lead
										foreach( $data_lab_leads as $_lab_id=>$_lab_data) {
											if (($data_WO['lab_acronym'] == '' AND $_lab_data['lab_enabled']==1) OR $data_WO['lab_acronym']==$_lab_data['acronym']) {
										?>
												<div class="row-fluid" id="device_lead">
													<div id="lab_leads_div_<?php echo $_id;?>" class="span11 master <?php echo $_exclude;?>">
														<h3><?php echo $_lab_data['lab_name'];?></h3>
														<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-condensed table-striped table-bordered" id="">
														<?php foreach( $_lab_data['data'] as $_lab_lead_id => $_lab_lead_data ){
															if ($_lab_lead_data['user_enabled']==1 OR $data_WO['lab_lead']==$_lab_lead_data['user_id']) {
														?>
																<tr class="">
																	<td width="5%" class=""><input type="radio" rel="" class="" value="<?php echo $_lab_lead_data['user_id'];?>" id="" name="lab_lead" <?php echo ($data_WO['lab_lead']==$_lab_lead_data['user_id']?'checked':'');?> <?php echo $read_only;?> /></td>
																	<td width="20%" class="" id=""><?php echo $_lab_lead_data['name'];?></td>
																	<td width="25%" class="" id=""><?php echo $_lab_lead_data['firstname'].' '.$_lab_lead_data['lastname'];?></td>
																	<td width="30%" class="<?php echo $_class?>" id=""><?php echo $_lab_lead_data['email'];?></td>
																</tr>
															<?php }
														}#Ends users list#?>												
														</table>
													</div>
												</div>
											<?php } ?>
										<div class="clear"></div>
										<?php /*End each lab lead*/}?>
										</div>
									</div>
								</div><!-- RIGHT SIDE-->
							</div>
						</div>
						<div class="tab-pane" id="tabs-wo_history"><!--HISTORY TAB START-->
							<div class="row-fluid show-grid"><!-- BOTTOM-->
								<table class="table table-condensed table-striped table-bordered" >
									<tr >
										<th id="tutorial-history-date" style='width: 150px;'><?php echo string_get_word("Submitted Date");?></th>
										<th id="tutorial-history-schedule" ><?php echo string_get_word("Start Date");?></th>
										<th id="tutorial-history-schedule" ><?php echo string_get_word("End Date");?></th>
										<th id="tutorial-history-schedule" ><?php echo string_get_word("Price");?></th>
										<th id="tutorial-history-schedule" ><?php echo string_get_word("Lab Lead");?></th>
										<th id="tutorial-history-comments" style='width: 300px;'><?php echo string_get_word("Details");?></th>
										<th id="tutorial-history-comments" style='width: 300px;'><?php echo string_get_word("Comments");?></th>
									</tr>
									
									<?php foreach($data_WO_history AS $_id => $_data) {
										$_json_data = json_decode($_data[12]['value'],true);
									?>
										<tr >
											<!--Submitted Date-->
											<td style='vertical-align: top;'>
												<?php $first = current($_data);
												echo $first['date_added'];?><br /><br />
												By: <?php echo $first['username'];?><br/><br/>
												
												<?php if ($_data[12]['WO_status']==2) { ?>
													<div class="label label-success" style="display: inline-block;text-align: center;">WO Approved</div>
												<?php } elseif ($_data[12]['WO_status']==0) { ?>
													<div class="label label-default" style="display: inline-block;text-align: center;">WO Cancelled</div>
												<?php } ?>
											</td>
											<!--start Date-->
											<td style='vertical-align: top;'>
												<?php echo $_json_data['start'];?>
											</td>
											<!--end Date-->
											<td style='vertical-align: top;'>
												<?php echo $_json_data['end'];?>
											</td>
											<!--Price-->
											<td style='vertical-align: top;'>
												$<?php echo $_data[12]['WO_approved_price'];?>
											</td>
											<!--Lab Lead-->
											<td style='vertical-align: top;'>
												<?
													echo $data_lab_leads[$data_WO['lab_id']]['data'][$_json_data['lab_lead']]['firstname'].' '.$data_lab_leads[$data_WO['lab_id']]['data'][$_json_data['lab_lead']]['lastname'];
												?>
											</td>
											<!--Details-->
											<td style='vertical-align: top;'>
												<?php echo nl2br(trim($_json_data['details']));?>
											</td>
											<!--Comments-->
											<td style='vertical-align: top;'>
												<?php echo nl2br(trim($_data[12]['WO_comment']));?>
											</td>
										</tr>
									<?php } ?>
								</table>
							</div>
						</div><!--HISTORY TAB END-->
					</div>
				</div>
			</form>
			</div>
			<div class="row-fluid">

			</div>
			<?php template_load( 'footer' ); ?>
			<script>
			$(document).ready(function(){
				/* Date fields */
				$( 'div[id^="dp3-"]' ).datepicker();
		
				//allow only digits to be entered into the price input boxes
				$("[name='price']").keydown(function (e) {
					// Allow: backspace, delete, tab
					if ($.inArray(e.keyCode, [46, 8, 9]) !== -1 ||
						 // Allow: Ctrl+A
						(e.keyCode == 65 && e.ctrlKey === true) || 
						 // Allow: home, end, left, right
						(e.keyCode >= 35 && e.keyCode <= 39)) {
							 // let it happen, don't do anything
							 return;
					}
					// Ensure that it is a number and stop the keypress
					if ((e.shiftKey || (e.keyCode < 48 || e.keyCode > 57)) && (e.keyCode < 96 || e.keyCode > 105)) {
						e.preventDefault();
					}
				});
				
				//show project name field if user selected "Other" for Related Project field
				$("#project").change(function(e) {
					if ($(this).val()==-1) {
						$("#tutorial-custom_project_name").show();
					}
					else {
						$("#tutorial-custom_project_name").hide();
					}
				});
				
				/* cancel WO */
				$('#button-cancel').click(function(e) {
					e.preventDefault();
					
					//check if WO comment is being filled or not
					if ($.trim($('[name="comments"]').val())=='') {
						bootbox.alert( '<?php echo string_get_word('<div class="alert alert-error"><h4 class="">Please provide a comment before cancelling this Work Order.</h4></div>');?>', "<?php echo string_get_word('Ok');?>" );
					}
					else {
						bootbox.confirm('<div class"alert alert-error"><h4 class=""><?php echo string_get_word('Are you sure you want to cancel this Work Order?</h4><br/>');?></div>', function(result) {
							if (result==true) {
								$('#<?php echo _Q_VAR_TASK;?>').val('submit');
								$('#<?php echo _Q_VAR_ACTION;?>').val('cancel_custom_WO');
								$('#form-create').submit();
								return false;
							}
						});
					}
					return false;
				});
				
				/*Validate data*/
				$('.validate').click(function(e) { 
					e.preventDefault();
					var _selection = false;
					var _message = '';
					var _dateCheck = false;
					/**/
					//check if project is being selected
					if ($('[name="project"]').val()==0) {
						_selection = true;
						_message += '<li>Please select a related project, or select Other and provide a project name.</li>';
					}
					
					//check if start date is being filled in proper format
					if ($.trim($('[name="date-start"]').val())=='' || !$.trim($('[name="date-start"]').val()).match(/^(19|20)\d\d[- \/.](0[1-9]|1[012])[- \/.](0[1-9]|[12][0-9]|3[01])$/)) {
						_selection = true;
						_message += '<li>Please provide a start date in yyyy-mm-dd format.</li>';
					}
					else {
						_dateCheck=true;
					}
					
					//check if end date is being filled in proper format
					if ($.trim($('[name="date-end"]').val())=='' || !$.trim($('[name="date-end"]').val()).match(/^(19|20)\d\d[- \/.](0[1-9]|1[012])[- \/.](0[1-9]|[12][0-9]|3[01])$/)) {
						_selection = true;
						_message += '<li>Please provide an end date in yyyy-mm-dd format.</li>';
						_dateCheck=false;
					}
										
					//start date must be earlier than end date
					if (_dateCheck) {
						var start_date = Date.parse($('[name="date-start"]').val().replace('-','/'));
						var end_date = Date.parse($('[name="date-end"]').val().replace('-','/'));
						
						if (start_date > end_date) {
							_selection = true;
							_message += "<li>Start date must be before end date.</li>";
						}
					}
					
					//check if price is being filled
					if ($('[name="price"]').val()=='') {
						_selection = true;
						_message += '<li>Please provide a price for this WO.</li>';
					}
					
					//check if WO details is being filled or not
					if ($.trim($('[name="details"]').val())=='') {
						_selection = true;
						_message += '<li>Please provide WO details.</li>';
					}
					
					//check if a Lab Lead is being selected
					if (!$("[name='lab_lead']:checked").val()) {
						_selection = true;
						_message += '<li>Please select an external lab lead for this WO.</li>';
					}
					
					//if updating existing WO, must provide comment
					if ($("#id").val() != '' && $.trim($('[name="comments"]').val())=='') {
						_selection = true;
						_message += '<li>Please provide a comment before updating this WO.</li>';
					}
					
					if( !_selection )
					{
						$('#<?php echo _Q_VAR_TASK;?>').val('submit');
						$('#form-create').submit();
					}else{
						bootbox.alert( '<?php echo string_get_word('<div class="alert alert-error"><h4 class="">Please fix the following issues</h4></div>');?><br /><ol>' + _message + '</ol>', "<?php echo string_get_word('Ok');?>" );
					}
					return false;	
				});
			});
			<!-- FIXED BUTTONS -->
			// grab the initial top offset of the navigation
			var sticky_navigation_offset_top = $('#fixed-buttons').offset().top;     
			// our function that decides weather the navigation bar should have "fixed" css position or not.
			var sticky_navigation = function(){
				var scroll_top = $(window).scrollTop(); // our current vertical position from the top         
				// if we've scrolled more than the navigation, change its position to fixed to stick to top,
				// otherwise change it back to relative
				if (scroll_top > sticky_navigation_offset_top) {
					$('#fixed-buttons').addClass('subnav-fixed');
				} else {
					$('#fixed-buttons').removeClass('subnav-fixed');
				}  
			};     
			// run our function on load
			sticky_navigation();     
			// and run it again every time you scroll
			$(window).scroll(function() {
					 sticky_navigation();
			});			
			</script>
			<!-- FIXED BUTTONS -->
			<!-- QUICK TUTORIAL -->
			<script>
			var steps = [
				{ 
					target: $('#tutorial-related-project'), 
					title: 'Related Project', 
					content: 'Select the related project to this custom work order.  Select Other if not related to any project on the list.',
					my: 'left bottom',
					at: 'center top',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-start-date'),
					title: 'Start Date',
					content: 'Start date of this work order',
					my: 'left bottom',
					at: 'center top',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-end-date'),
					title: 'End Date',
					content: 'End date of this work order',
					my: 'left bottom',
					at: 'center top',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-price'), 
					title: 'Price', 
					content: 'Approved price for this custom work order.',
					my: 'left bottom',
					at: 'center top',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-details'), 
					title: 'Work Order Details', 
					content: 'Description of the custom work order.',
					my: 'left bottom',
					at: 'center top',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-comments'), 
					title: 'Work Order Comments', 
					content: 'Comments of the custom work order.  This field is only mandatory when making modification to an existing custom work order.',
					my: 'left bottom',
					at: 'center top',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-lab-lead'),
					title: 'External Lab Lead', 
					content: 'Select an External Lab Lead to handle this custom work order.',
					my: 'left bottom',
					at: 'right top',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-save'), 
					title: 'Send WO', 
					content: 'Click on <b>"Send WO"</b> button will save this custom worker order and send email notification to the external lab lead.  Work Order Manager will also be CC on this email.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
			];			 
			$(document).ready(function()
			{
				$('#tutorial-start').qtip({
					id: 'step', // Give it an ID of ui-tooltip-step so we an identify it easily
					content: {
						text: steps[0].content + '<br /><br /><div class="pull-right"><a id="next" href="#">Next</a></div>'	, // Use first steps content...
						title: {
							text: steps[0].title, // ...and title
							button: true
						}
					},
					position: {
						my: steps[0].my,
						at: steps[0].at,
						target: steps[0].target, // Also use first steps position target...
						viewport: $(window) // ...and make sure it stays on-screen if possible
					},
					show: {
						event: 'click', // Only show when show() is called manually
						ready: false // Also show on page load
					},
					hide: false, // Don't' hide unless we call hide()
					style: {
						classes: 'ui-tooltip-shadow ui-tooltip-' + steps[0].css
					},
					events: {
						render: function(event, api) {
							// Grab tooltip element
							var tooltip = api.elements.tooltip;
			 
							// Track the current step in the API
							api.step = 0;
			 
							// Bind custom custom events we can fire to step forward/back
							tooltip.bind('next prev', function(event) {
								// Increase/decrease step depending on the event fired
								api.step += event.type === 'next' ? 1 : -1;
								api.step = Math.min(steps.length - 1, Math.max(0, api.step));
			 
								// Set new step properties
								var current = steps[api.step];
								if(current) {
									if( api.step == ( steps.length-1 ) )
									{
										api.set('content.text', current.content + '<br /><br /><div class="pull-right"><a id="prev" href="#">Previous</a></div>');
									}else{
										api.set('content.text', current.content + '<br /><br /><div class="pull-right"><a id="prev" href="#">Previous</a> | <a id="next" 	href="#">Next</a></div>');
									}
									api.set('content.title.text', current.title);
									api.set('position.target', current.target);
									api.set('position.my', current.my);
									api.set('position.at', current.at);			
									$('#next, #prev').bind('click', function(event) {
										// Trigger the tooltip event
										$('#ui-tooltip-step').triggerHandler(this.id);								 
										// Stop the link from actually clicking
										event.preventDefault();
									});
								}
							});				
							$('#next, #prev').bind('click', function(event) {
								// Trigger the tooltip event
								$('#ui-tooltip-step').triggerHandler(this.id);						 
								// Stop the link from actually clicking
								event.preventDefault();
							});
						},			 
						// Destroy the tooltip after it hides as its no longer needed
						//hide: function(event, api) { api.destroy(); }
					}
				}); 
				// Setup the next/prev links
				$('#next, #prev').bind('click', function(event) {
					// Trigger the tooltip event
					$('#ui-tooltip-step').triggerHandler(this.id);
			 
					// Stop the link from actually clicking
					event.preventDefault();
				})	
				// Trigger the tutorial if is the first time the user enters the application (experimental)
				//$('#tutorial-start').trigger('click');
			})
			</script>	
			<!-- QUICK TUTORIAL ENDS -->
			<script src="/pc/javascript/modal.js"></script>
<script src="/pc/javascript/validations/createWorkOrderValidator.js"></script>
<script>
	function handleFormValidation() {
		const {isValid, errors} = window.CreateWorkOrderValidator.validate();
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