<?php
/**
* @version $Id: template.charters.php 81 2013-07-23 20:57:58Z x119808 $
* @package Project Charter
* @subpackage	Templates
* @author	Iris Wu
*/
global $hiddens,$Session,$message;
global $data_project,$_schedule_date_fields,$_schedule_text_fields,$_schedule_date_items,$_trp_scope,$_trp_scope_plain,$_brands_arr,$data_brands,$data_brands_by_id,$data_po_id,$_additional_field_data;
global $data_stakeholders,$data_email_recipients;
global $data_trp_pl,$data_trp_scope_name,$data_lab_info,$date_stat,$data_sim_versions,$data_groups,$data_group_users,$data_prev_email_recipients;


$WO_managers = explode(",",config_load('WO_request_recipients_user_id'));

$curr_user_id = (int)$Session->user['U_USER_ID'];

#
template_javascript_load( array( _JS_FILE_CLEDITOR ) );
template_css_load( array( 'jquery.cleditor.css' ),_JS_FILE_CLEDITOR );
template_javascript_load( array( _JS_FILE_JQUERY_QTIPS ) );
template_css_load( array( 'jquery.qtip.min.css' ),_JS_FILE_JQUERY_QTIPS );	
#
template_load( 'header' );	
#Clean up
$_is_closed = null;

#get the first and last transaction schedule items
if (!empty($_schedule_date_items)) {
	reset($_schedule_date_items);
	$last_trans = current($_schedule_date_items);
	$first_trans = end($_schedule_date_items);
	reset($_schedule_date_items);
}

/**
* Is locked? should be read only!
*/
if(( (bool)$data_project['locked'] && ($data_project['status_name'] == 'CLOSED' OR  $data_project['status_name'] == 'CANCELLED')) OR (bool)$data_project['view_only'])
{
	$_is_closed = true;
}

#get project's stakeholders user_id (only TS Device Lead and TS Program Manager can edit project schedule)
$where_clause = ["query" => "l.label_id=? OR l.label_id=?", "queryParams" => [6,7], "queryParamsType" => "ii"];
$stakeholders_info = app_stakeholders_data($data_project['project_id'],$where_clause);
$editor_user_ids = array();
foreach($stakeholders_info AS $_id => $_data) {
	array_push($editor_user_ids,$_data['user_id']);
}

$_view_only = true;
if (in_array((int)$Session->user['U_USER_ID'],$editor_user_ids) AND !$_is_closed) {
	$_view_only = false;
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
					<li><?php echo string_get_word('Project Charter');?><span class="divider">/</span></li>			
					<li><?php echo $data_project['project_name'];?><span class="divider">/</span></li>
					<li><?php echo string_get_word('Schedule');?></li>					
				</ul>
			</div>
			<div class="">
			<form class="form-inline" name="form-create" id="form-create" action="<?php echo http_get_link('schedule',array());?>" method="post" accept-charset="UTF-8">
				<?php echo html_input_hiddens( array( _Q_VAR_ID=>(int)$data_project['project_id'] ) );?>
				<?php echo html_input_hiddens( array(_Q_VAR_ACTION=>'submit_update') );?>
				<?php echo html_input_hiddens( array(_Q_VAR_TASK=>'') );?>
				<?php echo html_input_hiddens( $hiddens );?>
				<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
				<input type='hidden' id='trp_scope' name='trp_scope' value='<?php echo $_trp_scope_plain;?>' />
				<!-- PROJECT INFO -->
				<div class="accordion" id="accordion2">
					<div class="accordion-group">
						<div class="accordion-heading">
							<a href="#collapseOne" data-parent="#accordion2" data-toggle="collapse" class="accordion-toggle">
								<?php echo string_get_word('Project Info');?>
							</a>
						</div>
						<div class="accordion-body in collapse" id="collapseOne" style="height: auto;">
							<div class="accordion-inner">
								<div class="row">
									<div class="span12">
										<p>
											<span class=""><strong><?php echo string_get_word('Project Name');?>:</strong> <?php echo $data_project['project_name']; ?></span>
										</p>
										<?php if ($data_project['release_id'] > 1) { ?>
											<p>
												<span class=""><strong><?php echo string_get_word('Commercial Name');?>:</strong> <?php 
													if ($data_project['commercial_name']=='') {
														echo '<span style="color: red;">'.string_get_word("Please go to Project Edit->Additional Information tab->item #1125 to fill out Commercial Name.").'</span>';
													}
													else {
														echo $data_project['commercial_name']; 
													}
												?></span>
											</p>
										<?php } ?>
										<p>
											<span class=""><strong><?php echo string_get_word('Status');?>:</strong> <?php echo $data_project['status_name']; ?></span>
										</p>
										<p>
											<span class=""><strong><?php echo string_get_word('Tier');?>:</strong> <?php echo $data_project['tier_name']; ?></span>
										</p>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
				<!-- END PROJECT INFO -->
				<div class="tabbable"> <!-- Only required for left/right tabs -->
					<ul id="project-tabs" class="nav nav-tabs">
						<li class=""><a href="#tabs-status_update" data-toggle="tab" id="tutorial-tabs" rel="RW"><?php echo string_get_word('Status Update');?></a></li>
						<li class=""><a href="#tabs-WO" data-toggle="tab" id="tutorial-tabs-WO" rel="RO"><?php echo string_get_word('Work Order');?></a></li>
						<li ><a href="#tabs-history" data-toggle="tab" id="tutorial-tabs-history" rel="RO"><?php echo string_get_word('History');?></a></li>
						<li><a href="#tabs-statistics" data-toggle="tab" id="tutorial-tabs-statistics" rel="RO"><?php echo string_get_word('Statistics');?></a></li>
					</ul>
					<div class="tab-content">
						<div class="tab-pane active" id="tabs-status_update">
							<div style='padding-bottom: 5px;'>
							<?php if (!$_view_only AND !$_is_closed) { ?>
								<button class="btn btn-primary validate " name="button-save-date" id="tutorial-save-date" type="submit" value="submit"><i class="icon-ok icon-white"></i>Save Date</button>
							<?php } ?>
							<?php if ($_schedule_date_items != null) {?>
								<span style='padding-left: 10px;'>**Last updated by  
								<?php 
								$_first_item = current($last_trans); 
								
								echo '<b>'.$_first_item['username'] .'</b> on <i>'.$_first_item['date_added']."</i>";
								?>
							**</span>
							<?php } ?>
							</div>
							<div id='update_form'>
								<div class="row-fluid show-grid">
									<div style="span12"><!-- PHASES SIDE-->
										<table class="table table-condensed table-striped table-bordered" style='width: 500px;'>
											<tr>
												<th id="tutorial-phase-date" style="width:200px !important;"><?php echo string_get_word("Phase");?></th>
												<th style="width:150px !important;"><?php echo string_get_word("Start Date");?></th>
												<th style="width:150px !important;"><?php echo string_get_word("End Date");?></th>
											</tr>
											<?php 
											foreach($_schedule_date_fields AS $_id => $_data) { 
												#extract dates values from last transaction
												$dates = array();
												if (isset($last_trans[$_id])) {
													$dates = json_decode( $last_trans[$_id]['value'], true );
												}
												else {
													$dates['start']='';
													$dates['end']='';
													$dates['scope_define'] = 0;
												}
											?>
											<tr>
												<td style='vertical-align: top;'><?php echo $data_project['release_name'].'-'.$_data['name'];?></td>
												<?php if ($_data['name']!='TA' AND $_data['name']!='Project Cancelled') { ?> 
													<td style='vertical-align: top;'>
														<div class="input-append date" id="dp3<?php echo ($last_trans[$_id]['WO_status'] >= 1?'readOnly':'');?>-s-<?php echo $_id;?>" data-date="<?php echo date('Y-m-d');?>" data-date-format="yyyy-mm-dd">
														<?php if ($_view_only OR $_is_closed) { ?>
															<?php echo $dates['start'];?>
														<?php } else { ?>
															<input class="input-small" style="width:100px !important;"  size="" type="text" name="date-s-<?php echo $_id;?>" value="<?php echo $dates['start'];?>" id="date-s-<?php echo $_id;?>" alt="<?php echo string_get_word('Please enter ').$_data['name'].string_get_word(' start date in yyyy-mm-dd format');?>" <?php echo ($last_trans[$_id]['WO_status'] >= 1?'readOnly':'');?> /><span class="add-on" ><i class="icon-th" id="tutorial-date"></i></span>
														<?php }?>
														</div>
														<input type='hidden' name="last-date-s-<?php echo $_id;?>" id="last-date-s-<?php echo $_id;?>" value="<?php echo $dates['start'];?>" />
													</td>
													<td style='vertical-align: top;'>
														<div class="input-append date" id="dp3<?php echo ($last_trans[$_id]['WO_status'] >= 1?'readOnly':'');?>-e-<?php echo $_id;?>" data-date="<?php echo date('Y-m-d');?>" data-date-format="yyyy-mm-dd">
														<?php if ($_view_only OR $_is_closed) { ?>
															<?php echo $dates['end'];?>
														<?php } else { ?>
															<input class="input-small" style="width:100px !important;"  size="" type="text" name="date-e-<?php echo $_id;?>" value="<?php echo $dates['end'];?>" id="date-e-<?php echo $_id;?>" alt="<?php echo string_get_word('Please enter ').$_data['name'].string_get_word(' end date in yyyy-mm-dd format');?>" <?php echo ($last_trans[$_id]['WO_status'] >= 1?'readOnly':'');?> /><span class="add-on"><i class="icon-th" id="tutorial-date"></i></span>
														<?php }?>
														</div>
														<input type='hidden' name="last-date-e-<?php echo $_id;?>" id="last-date-e-<?php echo $_id;?>" value="<?php echo $dates['end'];?>" />
													</td>
												<?php } elseif ($_data['name']=='TA') { ?>
													<td colspan='2' style='vertical-align: top;text-align: right;padding-right: 40px;'>
														<?php
															#extract end dates by brand_id
															$_TA_end_dates = json_decode( $dates['end'], true );
															foreach($_brands_arr AS $_name => $_data_brands) {
																?>
																<div style='display: inline-block;width: 100px;text-align: right;font-weight: bold;'>
																	<?php echo $_data_brands['display_name'];?>
																</div>
																<div class="input-append date" id="dp3-e-<?php echo $_id.'-'.$_data_brands['brand_id'];?>" data-date="<?php echo date('Y-m-d');?>" data-date-format="yyyy-mm-dd">
																<?php if ($_view_only OR $_is_closed) { ?>
																	<?php echo "<b>:</b> ".$_TA_end_dates[$_data_brands['brand_id']];?>
																<?php } else { ?>
																	<input class="input-small" style="width:100px !important;"  size="" type="text" name="date-e-<?php echo $_id.'-'.$_data_brands['brand_id'];?>" value="<?php echo $_TA_end_dates[$_data_brands['brand_id']];?>" id="date-e-<?php echo $_id.'-'.$_data_brands['brand_id'];?>" alt="<?php echo string_get_word('Please enter ').$_data['name'].string_get_word(' end date in yyyy-mm-dd format');?>" /><span class="add-on"><i class="icon-th" id="tutorial-date"></i></span>
																<?php }?>
																</div>
																<input type='hidden' name="last-date-e-<?php echo $_id.'-'.$_data_brands['brand_id'];?>" id="last-date-e-<?php echo $_id.'-'.$_data_brands['brand_id'];?>" value="<?php echo $_TA_end_dates[$_data_brands['brand_id']];?>" /><br/>
																<?php
															}
														?>
													</td>
												<?php } elseif ($_data['name']=='Project Cancelled') { ?>
													<td colspan='2' style='vertical-align: top;text-align: left;padding-right: 40px;'>
														<?php
															#check if it was previously checked
															$_checked = ($dates['end']=='cancelled'?'checked':'');
															?>
															<div class="input-append date" id="dp3-e-<?php echo $_id.'-'.$_data_brands['brand_id'];?>" data-date="<?php echo date('Y-m-d');?>" data-date-format="yyyy-mm-dd">
															<?php if ($_view_only OR $_is_closed) { ?>
																<?php echo ($dates['end']=='cancelled'?'Yes':'No');?>
															<?php } else { ?>
																<input class="input-small project-cancelled-checkbox" style="width:100px !important;"  size="" type="checkbox" name="date-e-<?php echo $_id;?>" value="cancelled" id="date-e-<?php echo $_id;?>" alt="" <?php echo $_checked;?> />
															<?php }?>
															</div>
															<input class='last-project-cancelled-checkbox' type='hidden' name="last-date-e-<?php echo $_id;?>" id="last-date-e-<?php echo $_id;?>" value="<?php echo $dates['end'];?>" /><br/>
													</td>
												<?php } ?>
											</tr>
											<?php } ?>
										</table>
									</div><!-- PHASES END-->
									
									<div style="span12"><!-- ADDITIONAL FIELDS-->
										<table class="table table-condensed table-striped table-bordered" style='width: 500px;'>
											<tr>
												<th id="tutorial-phase-date" style="width:100px !important;"><?php echo string_get_word("Project Field ID");?></th>
												<th style="width:150px !important;"><?php echo string_get_word("Field Name");?></th>
												<th style=""><?php echo string_get_word("Values");?></th>
											</tr>
											
											<?php foreach ($_additional_field_data AS $_id => $_data) { ?>
											<tr>
												<td><?php echo $_id;?></td>
												<td><?php echo string_get_word($_data['item_name']);?></td>
												<td><?php echo $_data['value'];?></td>
											</tr>
											<?php } ?>
										</table>
									</div><!-- ADDITIONAL FIELDS END-->
								
									<div class="span12" style='margin: 0px;'><!-- TEXT COMMENT-->
										<table class="table table-condensed table-striped table-bordered span12" >
											<?php
											foreach($_schedule_text_fields AS $_id => $_data) { ?>
											<tr>
												<th style='width: 5%;' id='tutorial-comment'><?php echo $_data['name'];?></th>
												<td style='margin: 0;'>
													<?php if ($_view_only OR $_is_closed) {
														if (isset($last_trans[$_id])) {
															echo nl2br($last_trans[$_id]['value']);
														}
														else {
															echo "N/A";
														}
													} else { ?>
														<textarea name="text_field-<?php echo $_id;?>" id="text_field-<?php echo $_id;?>" class="span10" ></textarea>
													<?php } ?>
												</td>
											</tr>
											<?php } 
											if (!$_view_only AND !$_is_closed) {
											?>
											<tr>
												<td id='tutorial-email-recipients' colspan='2'>
													<div style='font-weight: bold;'>
													Email Recipients <span style='padding-left: 10px;font-weight: normal;font-style: italic'>(**Following list of users will be receiving this status update by email)</span>													
													</div>
													<div style='padding: 10px 0;'>
													<!--TO RECIPIENTS-->
														<div style='display: inline-block;text-decoration: underline;width: 20px;'>To:</div>
														<!--SELECT/CLEAR BUTTONS-->
														<span style='padding-left: 20px;'><button id='to_select_all' type="button" class="btn btn-mini btn-default">Select All</button></span>
														<span style='padding-left: 10px;'><button id='to_clear_all' type="button" class="btn btn-mini btn-default">Clear All</button></span>
														<br/>
														
														<!--VENDOR PRIME-->
														<div style='width: 400px;display: inline-block;'>
															<input type='checkbox' name='email_list_to[]' value='<?php echo $data_stakeholders[1]['email'];?>' class='email_to' style='vertical-align: baseline;' 
														<?php 
															#check if we have an array for "To" recipients
															if (is_array($data_prev_email_recipients['to'])) {
																echo ((empty($data_prev_email_recipients) OR in_array($data_stakeholders[1]['email'],$data_prev_email_recipients['to']))?'checked':'');
															}
														?> />
														<?php echo $data_stakeholders[1]['name'].' &lt;'.$data_stakeholders[1]['email'].'&gt;';?>
														</div>
														
														<!-- REMOVE DUPLICATES-->
														<?php
														#stakeholders
														#system presets
														unset($data_email_recipients['to'][strtolower($data_stakeholders[1]['email'])]);
														unset($data_email_recipients['cc'][strtolower($data_stakeholders[1]['email'])]);
														unset($data_email_recipients['bcc'][strtolower($data_stakeholders[1]['email'])]);
														?>
														
														<!--SYSTEM PRESET RECIPIENTS-->
														<?php foreach($data_email_recipients['to'] AS $_to_email => $_to_data) {
															?>
															<div style='width: 400px;display: inline-block;'><input type='checkbox' name='email_list_to[]' value='<?php echo $_to_email;?>' class='email_to' style='vertical-align: baseline;' 
															<?php 
																#do we have an array?
																if (is_array($data_prev_email_recipients['to'])) {
																	echo ((empty($data_prev_email_recipients) OR in_array($_to_email,$data_prev_email_recipients['to']))?'checked':'');
																}
															?> />
																}
															<?php	
															echo $_to_data['firstname'].' '.$_to_data['lastname'].' &lt;'.$_to_email.'&gt;';
															?>
															</div>
															<?php
															
															unset($data_email_recipients['cc'][$_to_email]);
															unset($data_email_recipients['bcc'][$_to_email]);
														}?>
														
														<!--OTHERS-->
														<div style='padding-top: 10px;padding-bottom: 20px;'>
															Others: <textarea name='other_emails_to' style='width: 500px;height: 50px;'><?php echo $data_prev_email_recipients['to_other'];?></textarea> 
															
															
														</div>
													<!--TO RECIPIENTS END-->
														
														
													<!--CC RECIPIENTS-->
														<div style='display: inline-block;text-decoration: underline;width: 20px;'>Cc:</div>
														<!--SELECT/CLEAR BUTTONS-->
														<span style='padding-left: 20px;'><button id='cc_select_all' type="button" class="btn btn-mini btn-default">Select All</button></span>
														<span style='padding-left: 10px;'><button id='cc_clear_all' type="button" class="btn btn-mini btn-default">Clear All</button></span>
														<br/>
														<!-- PD REALIZATION PRIME-->
														<div style='width: 400px;display: inline-block;'><input type='checkbox' name='email_list_cc[]' value='<?php echo $data_stakeholders[3]['email'];?>' class='email_cc' style='vertical-align: baseline;' 
														<?php 
															#do we have an array for "CC"?
															if (is_array($data_prev_email_recipients['cc'])) {
																echo ((empty($data_prev_email_recipients) OR in_array($data_stakeholders[3]['email'],$data_prev_email_recipients['cc']))?'checked':'');
															}
														?> 
														/>
														<?php echo $data_stakeholders[3]['name'].' &lt;'.$data_stakeholders[3]['email'].'&gt;';?>
														</div>
														
														<!-- DEVICE LEAD-->
														<?php if (isset( $data_stakeholders[6])) { ?>
														<div style='width: 400px;display: inline-block;'><input type='checkbox' name='email_list_cc[]' value='<?php echo $data_stakeholders[6]['email'];?>' class='email_cc' style='vertical-align: baseline;' 
														<?php 
															#do we haVe an array for 'CC'?
															if (is_array($data_prev_email_recipients['cc'])) {
																echo ((empty($data_prev_email_recipients) OR in_array($data_stakeholders[6]['email'],$data_prev_email_recipients['cc']))?'checked':'');
															}
														?> />
														<?php echo $data_stakeholders[6]['name'].' &lt;'.$data_stakeholders[6]['email'].'&gt;';?>
														</div>
														<?php } ?>
														<!-- EUAT STAKEHOLDER-->
														<?php if (isset( $data_stakeholders[14])) { ?>
														<div style='width: 400px;display: inline-block;'><input type='checkbox' name='email_list_cc[]' value='<?php echo $data_stakeholders[14]['email'];?>' class='email_cc' style='vertical-align: baseline;' 
														<?php 
															#do we have an array?
															if (is_array($data_prev_email_recipients['cc'])) {
																echo ((empty($data_prev_email_recipients) OR in_array($data_stakeholders[14]['email'],$data_prev_email_recipients['cc']))?'checked':'');
															}
														?> />
														<?php															
														echo $data_stakeholders[14]['name'].' &lt;'.$data_stakeholders[14]['email'].'&gt;';?>
														</div>
														<?php } ?>
														
														<!-- REMOVE DUPLICATES-->
														<?php
														unset($data_email_recipients['cc'][strtolower($data_stakeholders[3]['email'])]);
														unset($data_email_recipients['cc'][strtolower($data_stakeholders[6]['email'])]);
														unset($data_email_recipients['cc'][strtolower($data_stakeholders[14]['email'])]);
														unset($data_email_recipients['bcc'][strtolower($data_stakeholders[3]['email'])]);
														unset($data_email_recipients['bcc'][strtolower($data_stakeholders[6]['email'])]);
														unset($data_email_recipients['bcc'][strtolower($data_stakeholders[14]['email'])]);
														?>
														
														<!--SYSTEM PRESET RECIPIENTS-->
														<?php foreach($data_email_recipients['cc'] AS $_to_email => $_to_data) {
															#
															?>
															<div style='width: 400px;display: inline-block;'><input type='checkbox' name='email_list_cc[]' value='<?php echo $_to_email;?>' class='email_cc' style='vertical-align: baseline;' 
															<?php 
																#do we have an array?
																if (is_array($data_prev_email_recipients['cc'])) {
																	echo ((empty($data_prev_email_recipients) OR in_array($_to_email,$data_prev_email_recipients['cc']))?'checked':'');
																}
															?> />
															<?php	
															echo $_to_data['firstname'].' '.$_to_data['lastname'].' &lt;'.$_to_email.'&gt;';
															?>
															</div>
															<?php
															
															unset($data_email_recipients['bcc'][$_to_email]);
														}?>
														
														<!--OTHERS-->
														<div style='padding-top: 10px;padding-bottom: 20px;'>
															Others: <textarea name='other_emails_cc' style='width: 500px;height: 50px;'><?php echo $data_prev_email_recipients['cc_other'];?></textarea>  
														</div>
													<!--CC RECIPIENTS END-->
														
													<!--BCC RECIPIENTS-->
														<div style='display: inline-block;text-decoration: underline;width: 20px;'>Bcc:</div>
														<!--SELECT/CLEAR BUTTONS-->
														<span style='padding-left: 20px;'><button id='bcc_select_all' type="button" class="btn btn-mini btn-default">Select All</button></span>
														<span style='padding-left: 10px;'><button id='bcc_clear_all' type="button" class="btn btn-mini btn-default">Clear All</button></span>
														<br/>
														
														<!--OTHER STAKEHOLDERS-->
														<?php
															foreach($data_stakeholders AS $_id => $_data) {
																if (!in_array($_id,array(1,2,3,5,6,14)) AND !isset($data_email_recipients['cc'][strtolower($_data['email'])]) AND !isset($data_email_recipients['bcc'][strtolower($_data['email'])]) ) {
																	echo "<div style='width: 400px;display: inline-block;'><input type='checkbox' name='email_list_bcc[]' value='". $_data['email']."' class='email_bcc' style='vertical-align: baseline;' ";
																	#do we have an array?
																	if (is_array($data_prev_email_recipients['bcc'])) {
																		if (empty($data_prev_email_recipients) OR in_array($_data['email'],$data_prev_email_recipients['bcc']))
																		echo 'checked';
																	}
																	echo "/> ". $_data['name'].' &lt;'.$_data['email'].'&gt;</div>';
																	
																	unset($data_email_recipients['bcc'][strtolower($_data['email'])]);
																}
															}
														?>
							
														<!--SYSTEM PRESET RECIPIENTS-->
														<?php foreach($data_email_recipients['bcc'] AS $_to_email => $_to_data) {
															?>
															<div style='width: 400px;display: inline-block;'><input type='checkbox' name='email_list_bcc[]' value='<?php echo $_to_email;?>' class='email_bcc' style='vertical-align: baseline;' 
															<?php 
																#do we have an array?
																if (is_array($data_prev_email_recipients['bcc'])) {
																	echo ((empty($data_prev_email_recipients) OR in_array($_to_email,$data_prev_email_recipients['bcc']))?'checked':'');
																}
															?> />
																	
															<?php	
															echo $_to_data['firstname'].' '.$_to_data['lastname'].' &lt;'.$_to_email.'&gt;';
															?>
															</div>
															<?php
														}?>
														
														<!--GROUP USERS-->
														<?php foreach($data_group_users AS $_group_id => $_group_users) { ?>
															<div style='clear: both;'></div><br/>
															<div style='display: inline-block;font-style: italic;width: 150px;'><?php echo $data_groups[$_group_id]['group_name'];?></div>
														
															<!--SELECT/CLEAR BUTTONS-->
															<span style='padding-left: 20px;'><button id='group_select_all-<?php echo $_group_id;?>' type="button" class="btn btn-mini btn-default">Select All</button></span>
															<span style='padding-left: 10px;'><button id='group_clear_all-<?php echo $_group_id;?>' type="button" class="btn btn-mini btn-default">Clear All</button></span>
															<br/>
															
															<?php foreach( $_group_users AS $_user_id => $_user_data) { ?>
																<div style='width: 400px;display: inline-block;'><input type='checkbox' name='email_list_bcc[]' value='<?php echo $_user_data['email'];?>' class='email_bcc group_<?php echo $_group_id;?>' style='vertical-align: baseline;' 
																<?php 
																	#do we have an array?
																	if (is_array($data_prev_email_recipients['bcc'])) {
																		echo (((empty($data_prev_email_recipients) AND !in_array($_group_id,array(28,29,30))) OR in_array($_user_data['email'],(array)$data_prev_email_recipients['bcc']))?'checked':'');
																	}
																	?> />
																	<?php	echo $_user_data['firstname'].' '.$_user_data['lastname'].' &lt;'.$_user_data['email'].'&gt;';?>
																</div>
															<?php } ?>
														<?php } ?>
														
														<!--OTHERS-->
														<div style='padding-top: 10px;padding-bottom: 20px;'>
															Others: <textarea name='other_emails_bcc' style='width: 500px;height: 50px;'><?php echo $data_prev_email_recipients['bcc_other'];?></textarea>
														</div>
													<!--BCC RECIPIENTS END-->
													</div>													
													<button class="btn btn-primary validate pull-left" name="button-save" id="tutorial-submit" type="submit" value="submit"><i class="icon-envelope icon-white"></i> <?php echo string_get_word('Send Status Update');?> </button>
														
													
												</td>
											</tr>
											<?php } ?>
										</table>
									</div><!-- TEXT COMMENT END-->
								</div>
								<div class="row-fluid show-grid"><!--MIDDLE BUTTONS-->
																	
								</div><!-- MIDDLE BUTTONS END-->
							</div><!-- UPDATE FORM END-->
						</div>
						<div class="tab-pane" id="tabs-WO">
							<table class="table table-condensed table-striped table-bordered" >
								<tr >
									<th id="tutorial-WO-phase" style='width: 100px;'><?php echo string_get_word("Phase");?></th>
									<th id="tutorial-WO-details" ><?php echo string_get_word("WO Draft");?></th>
									<?php if ((!$_view_only AND !$_is_closed) OR  (in_array($Session->user['U_USER_ID'],$WO_managers))) { ?>
									<th id="tutorial-WO-comments" style='width: 350px;'><?php echo string_get_word("Comments");?></th>
									<?php } ?>
									<th id="tutorial-WO-status" style='width: 200px;'><?php echo string_get_word("WO Status");?></th>
								</tr>
								<?php
										foreach($_schedule_date_fields AS $_date_id => $_date_data) {
											if (isset($last_trans[$_date_id]) AND $_date_data['name'] != 'TA') {
												$dates = json_decode( $last_trans[$_date_id]['value'], true );
												$project_window = app_project_window($dates['start'],$dates['end']);
												?>
													<tr>
													<td><?php echo $data_project['release_name'].'-'.$_date_data['name'];?></td>
													<?php 
													echo "<td style='padding: 3px 10px;'>";
														echo "<div class='WO_details_th'>Project Name:</div> ".$data_project['vendor_name'].' '.$data_project['project_name']."</br>";
														echo "<div class='WO_details_th'>Model Name:</div> ".$data_project['model_name']."</br>";
														echo "<div class='WO_details_th'>Stage:</div> ".$data_project['release_name']."</br>";
														echo "<div class='WO_details_th'>Iteration:</div> ".$_date_data['name']."</br>";
														echo "<div class='WO_details_th'>Start Date:</div> ".$dates['start']."</br>";
														echo "<div class='WO_details_th'>End Date:</div> ".$dates['end']."</br>";
														echo "<div class='WO_details_th'>Project Window: </div> ".$project_window."<br/>";
														echo "<div class='WO_details_th'>Tier:</div> ".$data_project['tier_name']."</br>";
														#assuming if certification_reuse is empty, then it is standalone project
														echo "<div class='WO_details_th'>TRP Category:</div> ".($data_project['device_category']==''?'Standalone':$data_project['device_category'])."</br>";	
														if ($last_trans[$_date_id]['WO_status'] != 0) {
															echo "<div class='WO_details_th'>TRP Version: </div> ".$_trp_scope['content'][$dates['primary_brand']][$dates['trp_version']]['version_name']."<br/>";
														}
														echo "<div class='WO_details_th'>SIM Version: </div> ";
															if ($last_trans[$_date_id]['WO_status'] ==1) {
																?><select class='input-small' name='sim_version-<?php echo $_date_id;?>' id='sim_version-<?php echo $_date_id;?>'><?php
																foreach($data_sim_versions AS $_sim_id => $_sim_data) {
																	?><option value='<?php echo $_sim_id;?>'><?php echo $_sim_data['name'];?></option><?php
																}
																?></select><?php
															}
															elseif($last_trans[$_date_id]['WO_status'] ==2) {
																echo $data_sim_versions[$dates['sim_version']]['name'];
															}
															else {
																echo "TBD";
															}
														echo "<br/>";
														echo "<div class='WO_details_th'>Device Lead:</div> ".$data_stakeholders[6]['name']."</br>";
														if ($last_trans[$_date_id]['WO_status'] != 0) {
															echo "<div class='WO_details_th'>Primary Brand: </div> ".$data_brands_by_id[$dates['primary_brand']]['display_name']."<br/>";
														}
														
														if (isset($dates['tc_count'])) {
															$_tc_count = json_decode($dates['tc_count'],true);
														}
														else {
															$_tc_count = array("all"=>0);
														}
														
														echo "<div class='WO_details_th'>Scope of Testing: 
														</div>[Total Test Cases=<span id='total-tc-allbrand-".$_date_data['field_id']."'>".$_tc_count['all']."</span>]<br/>";
														#add hidden input item to store the data
														echo "<input type='hidden' value='".$_tc_count['all']."' id='total-tc-allbrand-".$_date_data['field_id']."-input' name='total-tc-allbrand-".$_date_data['field_id']."-input'/>";
														
														# scope selection form
														if ($last_trans[$_date_id]['WO_status'] == 0) {
															?>
															TRP Version: 
															<?php 
															$first_brand = reset($_brands_arr);
															reset($_trp_scope['content'][$first_brand['brand_id']]);
															$latest_version = key($_trp_scope['content'][$first_brand['brand_id']]);
															
															if ($_view_only OR $_is_closed) { ?>
																<?php echo $_trp_scope['content'][$first_brand['brand_id']][$dates['trp_version']]['version_name'];?>
															<?php } else { ?>
																<select class='input-small' id='trp_version-<?php echo $_date_data['field_id'];?>' name='trp_version-<?php echo $_date_data['field_id'];?>' <?php echo ($last_trans[$_date_id]['WO_status'] >= 1?'readOnly':'');?> ><br/>
															<?php  																
																# dropdown with available TRP versions												
																	foreach($_trp_scope['content'][$first_brand['brand_id']] AS $_ver_id => $_data_trp_scope) {
																		if (!isset($last_trans[$_date_id]) OR $last_trans[$_date_id]['WO_status'] == 0 OR $dates['trp_version']==$_ver_id) {
																			echo "<option value='". $_ver_id ."'";
																			if ($dates['trp_version']==$_ver_id) {
																				echo " selected";
																			}
																			echo ">".$_data_trp_scope['version_name']."</option>";
																		}
																	}
															}?>
															</select>
															<input type='hidden' name='last-trp_version-<?php echo $_date_data['field_id'];?>' id='last-trp_version-<?php echo $_date_data['field_id'];?>' value='<?php echo $dates['trp_version'];?>' />
															
															&nbsp;Primary Brand: 
															
															<?php if ($_view_only OR $_is_closed) { ?>
																<?php echo $data_brands_by_id[$dates['primary_brand']]['display_name'];?>
															<?php } else { ?>
																<select class='input-small' id='primary_brand-<?php echo $_date_data['field_id'];?>' name='primary_brand-<?php echo $_date_data['field_id'];?>' <?php echo ($last_trans[$_date_id]['WO_status'] >= 1?'readOnly ':'');?>><br/>
																<?php
																foreach($_brands_arr AS $_name => $_data_brands) {
																	if (!isset($last_trans[$_date_id]) OR $last_trans[$_date_id]['WO_status'] == 0 OR $dates['primary_brand']==$_data_brands['brand_id']) {
																		echo "<option value='". $_data_brands['brand_id'] ."'";
																		if ($dates['primary_brand']==$_data_brands['brand_id']) {
																				echo " selected";
																			}
																		echo ">". $_data_brands['display_name'] ."</option>";
																	}
																}?>
																</select>
															<?php } ?>
															<input type='hidden' name='last-primary_brand-<?php echo $_date_data['field_id'];?>' id='last-primary_brand-<?php echo $_date_data['field_id'];?>' value='<?php echo $dates['primary_brand'];?>' />
															<br/>
															<?php if ((!$_view_only AND !$_is_closed) OR $dates['issue_verification']==1) { ?>
															<div style='padding-top: 10px;'>
															Issue Verification: <input type='checkbox' name='issue_verification-<?php echo $_date_data['field_id'];?>' value='0' <?php echo ($dates['issue_verification']==1?'checked':'');?> />
															&nbsp; &nbsp; eUAT: <input type='checkbox' name='eUAT-<?php echo $_date_data['field_id'];?>' value='0' <?php echo ($dates['eUAT']==1?'checked':'');?> />
															</div>
															<?php }
															# test scope selection for each brand
															foreach($_brands_arr AS $_brand_name => $_data_brands) { ?>
																<?php
																
																#extract selected test areas array for current brand
																if ($dates['scope_define']==1) {
																	
																	$selected_test_areas = json_decode( $dates['inscope_test_areas'], true );
																	$selected_test_areas = $selected_test_areas[$_data_brands['brand_id']];
																	$selected_test_areas = explode(",",$selected_test_areas);
																}
																				
																# inscope test areas for each TRP version
																 foreach($_trp_scope['content'][$_data_brands['brand_id']] AS $_ver_id => $_data_trp_scope) {
																	# primary/secondary scope ?>
																	<div id='trp_scope-<?php echo $_date_data['field_id'].'-'.$_ver_id.'-'.$_data_brands['brand_id'];?>' style='padding-top: 10px; display: 
																	<?php 
																		if ($dates['scope_define']==1) {
																			if ($_ver_id == $dates['trp_version']) {
																				echo "block";
																			}
																			else {
																				echo "none";
																			}
																		}
																		elseif ( $_ver_id==$latest_version) {
																			echo "block";
																		}
																		else {
																			echo "none";
																		}
																	?>'>
																		<input type='hidden' name='last_inscope_test_area-<?php echo $_date_data['field_id'].'-'.$_data_brands['brand_id'].'-'.$_ver_id;?>' id='last_inscope_test_area-<?php echo $_date_data['field_id'].'-'.$_data_brands['brand_id'].'-'.$_ver_id;?>' value='<?php echo implode(",",(array)$selected_test_areas);?>' />
																		<div id='mb_selection-primary-<?php echo $_date_data['field_id'].'-'.$_data_brands['brand_id'].'-'.$_ver_id;?>' style='display: 
																		<?php 
																			if ($dates['scope_define']==1) {
																				if ($_data_brands['brand_id'] == $dates['primary_brand']) {
																					echo "inline-block";
																				}
																				else {
																					echo "none";
																				}
																			}
																			elseif ( $_data_brands['brand_id']==$first_brand['brand_id']) {
																				echo "inline-block";
																			}
																			else {
																				echo "none";
																			}
																		?>;'>
																			<div style='float: left;width: 300px;'><?php echo $_data_brands['display_name'];?> (Primary): 
																			[Total Test Cases=<span id='total-tc-<?php echo $_date_data['field_id'].'-'.$_data_brands['brand_id'];?>-primary'><?php echo (isset($_tc_count[$_data_brands['brand_id']]))?$_tc_count[$_data_brands['brand_id']]:'0';?></span>]
																			<input type='hidden' value=<?php echo (isset($_tc_count[$_data_brands['brand_id']]))?$_tc_count[$_data_brands['brand_id']]:'0';?> id='total-tc-<?php echo $_date_data['field_id'].'-'.$_data_brands['brand_id'];?>-primary-input' name='total-tc-<?php echo $_date_data['field_id'].'-'.$_data_brands['brand_id'];?>-primary-input'/>
																			
																			</div>
																			<div style='float: left;width: 520px;'>
																				<?php
																				$RO_inscope_areas = '';
																				foreach ($_data_trp_scope['version_data'][$_date_data['trp_phase_id']]['primary'] AS $_area_id => $_name) { ?>
																					<?php if ($_view_only OR $_is_closed) {
																						if ($dates['scope_define']==1) {
																							if (in_array($_area_id,$selected_test_areas)) {
																								$RO_inscope_areas .= $_name.', ';
																							}
																						}
																					} else { ?>
																						<span style='display: inline-block;width: 120px;'>
																							<input type='checkbox' style='vertical-align: baseline;' name='inscope_test_areas-<?php echo $_date_data['field_id'].'-'.$_data_brands['brand_id'].'-'.$_ver_id;?>-primary[]' id='inscope_test_areas-<?php echo $_date_data['field_id'].'-'.$_data_brands['brand_id'].'-'.$_ver_id;?>-primary' value='<?php echo $_area_id;?>'
																							<?php
																								if ($dates['scope_define']==1) {
																									if (in_array($_area_id,$selected_test_areas)) {
																										echo " checked";
																									}
																								}
																								/*  this block will check all test areas with test cases in it by default
																								elseif (array_key_exists($_area_id,$_data_trp_scope['version_data'][$_date_data['trp_phase_id']]['primary']) ) { 
																									echo " checked";
																								}*/
																							?> <?php echo ($last_trans[$_id]['WO_status'] >= 1?'readOnly onclick="return false"':'');?> data-tc='<?php echo $_data_trp_scope['version_data'][$_date_data['trp_phase_id']]['primary_tc_count'][$_area_id];?>' class='wo_trp_checkbox'/>
																							<?php echo $_name;?>
																						</span>
																					<?php } ?>
																				<?php } 
																				if ($_view_only OR $_is_closed) {
																					echo substr($RO_inscope_areas,0,-2);
																				}
																				?>
																			</div>
																			<div style='clear: both;'></div>
																		</div>
																		<div id='mb_selection-secondary-<?php echo $_date_data['field_id'].'-'.$_data_brands['brand_id'].'-'.$_ver_id;?>' style='display: <?php 
																			if ($dates['scope_define']==1) {
																				if ($_data_brands['brand_id'] != $dates['primary_brand']) {
																					echo "inline-block";
																				}
																				else {
																					echo "none";
																				}
																			}
																			elseif ( $_data_brands['brand_id']!=$first_brand['brand_id']) {
																				echo "inline-block";
																			}
																			else {
																				echo "none";
																			}
																		?>;'>
																			<div style='float: left;width: 300px;'><?php echo $_data_brands['display_name'];?> (Secondary): 
																			[Total Test Cases=<span id='total-tc-<?php echo $_date_data['field_id'].'-'.$_data_brands['brand_id'];?>-secondary'><?php echo (isset($_tc_count[$_data_brands['brand_id']]))?$_tc_count[$_data_brands['brand_id']]:'0';?></span>]
																			
																			<input type='hidden' value=<?php echo (isset($_tc_count[$_data_brands['brand_id']]))?$_tc_count[$_data_brands['brand_id']]:'0';?> id='total-tc-<?php echo $_date_data['field_id'].'-'.$_data_brands['brand_id'];?>-secondary-input' name='total-tc-<?php echo $_date_data['field_id'].'-'.$_data_brands['brand_id'];?>-secondary-input'/>
																			</div>
																			<div style='float: left;width: 520px;'>
																				<?php
																				$RO_inscope_areas = '';
																				foreach ($_data_trp_scope['version_data'][$_date_data['trp_phase_id']]['secondary'] AS $_area_id => $_name) { ?>
																					<?php if ($_view_only OR $_is_closed) {
																						if ($dates['scope_define']==1) {
																							if (in_array($_area_id,$selected_test_areas)) {
																								$RO_inscope_areas .= $_name.', ';
																							}
																						}
																					} else { ?>
																					<span style='display: inline-block;width: 120px;'>
																						
																						<input type='checkbox' style='vertical-align: baseline;' name='inscope_test_areas-<?php echo $_date_data['field_id'].'-'.$_data_brands['brand_id'].'-'.$_ver_id;?>-secondary[]' id='inscope_test_areas-<?php echo $_date_data['field_id'].'-'.$_data_brands['brand_id'].'-'.$_ver_id;?>-secondary' value='<?php echo $_area_id;?>'
																						<?php
																							if ($dates['scope_define']==1) {
																								if (in_array($_area_id,$selected_test_areas)) {
																									echo " checked";
																								}
																							}
																							
																							/*  this block will check all test areas with test cases in it by default
																							elseif (array_key_exists($_area_id,$_data_trp_scope['version_data'][$_date_data['trp_phase_id']]['secondary']) ) { 
																								echo " checked";
																							} */
																						?> <?php echo ($last_trans[$_id]['WO_status'] >= 1?'readOnly onclick="return false"':'');?>  data-tc='<?php echo $_data_trp_scope['version_data'][$_date_data['trp_phase_id']]['secondary_tc_count'][$_area_id];?>' class='wo_trp_checkbox' />
																						<?php echo $_name;?> 
																					</span>
																				<?php } ?>
																				<?php } 
																				if ($_view_only OR $_is_closed) {
																					echo substr($RO_inscope_areas,0,-2);
																				}
																				?>
																			</div>
																			<div style='clear: both;'></div>
																		</div>
																	</div>
																<?php }								
															}
														}
														else { 
														

														
															echo "<div>";
																$total_price = 0;
																//check if "issue verification" is in-scope
																if ($dates['issue_verification']==1) {
																	echo "<div style='padding-left: 110px;padding-bottom: 10px;'>&nbsp;Issue Verification&nbsp;";
																	if( $preferences['access']['trp_price_list']) {
																		echo "($".$data_trp_pl[$dates['trp_version']][0]['issue_verification'][0][0][0][$data_lab_info['lab_id']].")";
																	}
																	
																	echo "</div>";
																	
																	$total_price += $data_trp_pl[$dates['trp_version']][0]['issue_verification'][0][0][0][$data_lab_info['lab_id']];
																}
																if ($dates['eUAT']==1) {
																	echo "<div style='padding-left: 110px;padding-bottom: 10px;'>&nbsp;eUAT&nbsp;";
																	if( $preferences['access']['trp_price_list']) {
																		echo "($".$data_trp_pl[$dates['trp_version']][0]['eUAT'][0][0][0][$data_lab_info['lab_id']].")";
																	}
																		
																	echo "</div>";
																		
																	$total_price += $data_trp_pl[$dates['trp_version']][0]['eUAT'][0][0][0][$data_lab_info['lab_id']];
																}
																//extract inscope test area information
																$test_areas = json_decode( $dates['inscope_test_areas'], true );
																
																foreach($_brands_arr AS $_name => $_data_brands) {
																	//get the list of test area names for this brand
																			#V1 names first, then VR, then this date's own phase
																			$mb_scope = ($_data_brands['brand_id'] == $dates['primary_brand']) ? 'primary' : 'secondary';
																			$area_names = app_trp_area_names(
																				$_trp_scope['content'][$_data_brands['brand_id']][$dates['trp_version']]['version_data'],
																				$mb_scope,
																				array(3, 1, $_date_data['trp_phase_id'])
																			);
																	//decode the recorded inscope area json format
																	$inscope_areas = explode(",",$test_areas[$_data_brands['brand_id']]);
																	$inscope_area_names = array();
																	$price = 0;
																	
																	#check if this is MR, if so, then force it to be Regression scope
																	if ($data_project['release_id'] != 1 AND $data_project['release_id'] != 0 AND $_date_data['trp_phase_id']==3) {
																		$_trp_phase_id = 5;
																	}
																	else {
																		$_trp_phase_id = $_date_data['trp_phase_id'];
																	}
																	$_pc_phase_name = app_trp_scope_name_by_id($_trp_phase_id,$mb_scope);
																	
																	foreach($inscope_areas AS $_id) {
																		$inscope_area_names[$_id] = $area_names[$_id];

																		#calculate the total price for this brand for the selected scope
																		$price += $data_trp_pl[$dates['trp_version']][$data_project['tier_id']][$data_project['certification_reuse']][$_data_brands['brand_id']][$_pc_phase_name][$_id][$data_lab_info['lab_id']];
																	}
																	echo "<div>";
																		echo "<div class='WO_details_th' style='float: left;font-weight: normal;'>".$_data_brands['display_name'].":</div>";
																		echo "<div style='float: left;width: 250px;text-align: left;padding-left: 5px;'>";
																			echo "<div style='display: inline-block;font-style: italic;'>Price Category: ";
																			
																				//TRP version
																				echo "TRP ".$_trp_scope['content'][$dates['primary_brand']][$dates['trp_version']]['version_name'];
																				
																				//scope type 
																				if ($_data_brands['brand_id'] != $dates['primary_brand']) {
																					echo " MB";
																				}
																				
																				
																				if($_date_data['trp_phase_id']==1) {
																					echo " VR";
																				}
																				elseif ($data_project['release_id'] != 1 AND $data_project['release_id'] != 0) {
																					echo " Regression";
																				}
																				elseif($_date_data['trp_phase_id']==3) {
																					echo " Full";
																				}
																				else {
																					echo " Regression";
																				}
																				
																				//display total price for this brand
																				if( $preferences['access']['trp_price_list']) {
																					echo " ($".$price.")";
																				}
																				
																				//display total tc for this brand
																				echo "<br/>[Total Test Cases=".$_tc_count[$_data_brands['brand_id']]."]";
																				
																			echo "</div><br/>";
																			echo implode(", ",$inscope_area_names) ."</div>";
																		echo "<div style='clear: both;'></div>";
																	echo "</div>";
																	$total_price += $price;
																}
															echo "</div>";
															if( $preferences['access']['trp_price_list'] ){
																echo "<div class='WO_details_th'>Total Price: </div> ";
																	echo "$".$total_price;
																?><input type='hidden' name='WO_total_price-<?php echo $_date_id;?>' id='WO_total_price-<?php echo $_date_id;?>' value='<?php echo $total_price;?>' /> <?php
																echo "<br />";
																if ($last_trans[$_date_id]['WO_status']>=1) {
																echo "<div class='WO_details_th'>Final Price: </div> ";
																	if ($last_trans[$_date_id]['WO_status']==1) {
																	?>$<input type='text' class='input-small' name='WO_final_price-<?php echo $_date_id;?>' id='WO_final_price-<?php echo $_date_id;?>' value='<?php echo $total_price;?>' /> <?php
																	}
																	else {
																		echo "$".$last_trans[$_date_id]['WO_approved_price'];
																	}
																echo "<br />";
																
																echo "<div class='WO_details_th'>PO#: </div> "; 
																?>	<select id="po_id-<?php echo $_date_id;?>" name="po_id-<?php echo $_date_id;?>" class="input-large" alt="<?php echo string_get_word('Select a PO# from the list');?>" >
																		<option value="0"><?php echo string_get_word('Select a PO# from the list');?></option>
																		<?php foreach( $data_po_id as $_po_id=>$_po_data ){
																			if ($_po_data['enabled']==1 OR $last_trans[$_date_id]['po_id']==$_po_id) {
																			?>
																				<option value="<?php echo $_po_id;?>" <?php echo ($last_trans[$_date_id]['po_id']==$_po_id?'selected':'');?> ><?php echo $_po_data['po_number'].($_po_data['po_name']==''?'':' ('.$_po_data['po_name'].')');?><?php echo string_get_word('system_white_space');?></option>
																		<?php	}
																		}?>
																	</select> 
																<?php if ($last_trans[$_date_id]['WO_status']==2) { ?>
																	<button class="btn btn-success" name='po_id_update-<?php echo $_date_id;?>' id='po_id_update-<?php echo $_date_id;?>'>
																		<i class="icon-refresh icon-white"></i> <?php echo string_get_word('Update PO#');?>
																	</button>
																<?php }
																}
															}
														}
													echo "</td>";
													if ((!$_view_only AND !$_is_closed) OR  (in_array($Session->user['U_USER_ID'],$WO_managers))) {
													?>
													<td style='vertical-align: top;'>
														<?php 
															echo nl2br($last_trans[$_date_id]['WO_comment'])."<br/><br/>";
														 ?>
															<textarea name="WO_comment-<?php echo $_date_id;?>" id="WO_comment-<?php echo $_date_id;?>" class="span4" rows="10" ></textarea>
													</td>
													<?php } ?>
													<td>
														<?php
															if ($last_trans[$_date_id]['WO_status']==1) {
																echo "<span class='label label-warning WO_status' >Pending for Approval</span>";
																
																if (in_array($Session->user['U_USER_ID'],$WO_managers)) {
																	?>
																	<br/><br/>
																	<button class="btn btn-success pull-left WO_button" name="button_WO_approve-<?php echo $_date_id;?>" id="tutorial-WO-approve" ><i class="icon-check icon-white"></i> <?php echo string_get_word('Approve WO');?> </button>
																	<?php
																}
																
																if ((!$_view_only AND !$_is_closed) OR (in_array($Session->user['U_USER_ID'],$WO_managers))) {
																?>
																	<br/><br/>
																	<button class="btn btn-danger pull-left WO_button" name="button_WO_cancel-<?php echo $_date_id;?>" id="tutorial-WO-cancel" ><i class="icon-remove icon-white"></i> <?php echo string_get_word('Cancel WO');?> </button>
																<?php
																}
															}
															elseif ($last_trans[$_date_id]['WO_status']==2) {
																echo "<span class='label label-success WO_status' >Approved: ".$last_trans[$_date_id]['WO_id']."</span>";
																
																if ((!$_view_only AND !$_is_closed) OR (in_array($Session->user['U_USER_ID'],$WO_managers))) {
																?>
																	<br/><br/>
																	<button class="btn btn-danger pull-left WO_button" name="button_WO_cancel-<?php echo $_date_id;?>" id="tutorial-WO-cancel" ><i class="icon-remove icon-white"></i> <?php echo string_get_word('Cancel WO');?> </button>
																<?php
																}
															}
															elseif (!$_view_only AND !$_is_closed) { ?>
																<button class="btn btn-info pull-left WO_button" name="button_WO_request-<?php echo $_date_id;?>" id="tutorial-WO-request" ><i class="icon-share-alt icon-white"></i> <?php echo string_get_word('Request WO');?> </button>
															<?php }
														?>
													</td>
													</tr>
											<?php
											$dates = '';
											}
										}
								?>
							</table>
						</div>
						<div class="tab-pane" id="tabs-history">
							<div class="row-fluid show-grid"><!-- BOTTOM-->
								<table class="table table-condensed table-striped table-bordered" >
									<tr >
										<th id="tutorial-history-date" style='width: 150px;'><?php echo string_get_word("Submitted Date");?></th>
										<th id="tutorial-history-schedule" ><?php echo string_get_word("Schedule");?></th>
										<th id="tutorial-history-comments" style='width: 300px;'><?php echo string_get_word("Comments");?></th>
									</tr>
									
									<!--status update history start-->
									<?php foreach($_schedule_date_items AS $_id => $_data) {?>
									<tr >
										<!--Submitted Date-->
										<td style='vertical-align: top;'>
											<?php $first = current($_data);
											echo $first['date_added'];?><br /><br />
											By: <?php echo $first['username'];?>
										</td>
										<!--Schedule dates-->
										<td style='vertical-align: top;'>
											<?php 
												$first_row = true;
												foreach($_schedule_date_fields AS $_date_id => $_date_data) {
												if (isset($_data[$_date_id])) {
													$dates = json_decode( $_data[$_date_id]['value'], true );
												?>
													<div>
													<?php if (!$first_row) { ?>
													<hr style='margin: 10px 0;margin-left: 5%;width: 90%;border-top: 1px solid #cccccc;'>
													<?php } else { $first_row = false;} ?>
													<b><?php echo $data_project['release_name'].'-'.$_date_data['name'];?>:</b>
													<?php 
														if ($_date_data['name'] != 'TA') {
															echo $dates['start'].' to '.$dates['end'];
															echo "<div style='padding: 3px 10px;'>";
															if ($dates['scope_define'] == 1) {

																	echo "<div style='font-weight: bold;text-decoration: underline;'>";
																		echo "Test Scope";
																	echo "</div>";
																	echo "<div style='padding: 3px 0;font-style: italic;'>";
																		echo "TRP Version: ". $_trp_scope['content'][$dates['primary_brand']][$dates['trp_version']]['version_name'];
																		
																		echo "<span style='padding-left: 20px;'>Primary Brand: ". $data_brands_by_id[$dates['primary_brand']]['display_name'].'</span>';
																	echo "</div>";
																	
																	//extract inscope test area information
																	$test_areas = json_decode( $dates['inscope_test_areas'], true );
																	foreach($_brands_arr AS $_name => $_data_brands) {
																		//get the list of test area names for this brand
																				$area_names = app_trp_area_names(
																					$_trp_scope['content'][$_data_brands['brand_id']][$dates['trp_version']]['version_data'],
																					($_data_brands['brand_id'] == $dates['primary_brand'] ? 'primary' : 'secondary'),
																					array(3, $_date_data['trp_phase_id'])
																				);
																		//decode the recorded inscope area json format
																		$inscope_areas = explode(",",$test_areas[$_data_brands['brand_id']]);
																		$inscope_area_names = array();
																		foreach($inscope_areas AS $_id) {
																			$inscope_area_names[$_id] = $area_names[$_id];
																		}
																		echo "<div>";
																			echo "<b>".$_data_brands['display_name']."</b>: ";
																			echo implode(", ",$inscope_area_names);
																		echo "</div>";
																	}
																
															}
															else {
																echo "<div style='font-weight: bold;text-decoration: underline;'>";
																	echo "Test Scope";
																echo "</div>";
																echo "<div style='padding: 3px 0;font-style: italic;'>";
																	echo "TBD";
																echo "</div>";
															}
															echo "</div>";
															
															if ($_data[$_date_id]['WO_status']==1 OR $_data[$_date_id]['WO_status']==2) {
																if ($_data[$_date_id]['WO_status']==1 ) {
																	echo "<br/><span class='label label-warning'>WO Status: Pending for Approval</span>";
																}
																elseif($_data[$_date_id]['WO_status']==2) {
																	echo "<br/><span class='label label-success'>WO Status: Approved - WO#: ".$_data[$_date_id]['WO_id']."</span>";
																}
															}
															
															if ($_data[$_date_id]['WO_comment'] != '') {
																echo "<div style='font-weight: bold;text-decoration: underline;'>";
																	echo "WO Comment:";
																echo "</div>";
																echo "<div style='padding: 3px 0;font-style: italic;'>";
																	echo nl2br($_data[$_date_id]['WO_comment']);
																echo "</div>";
															}
														}
														else {
															$brands_TA_dates = json_decode( $dates['end'] , true);
															echo "<div style='padding: 3px 10px;'>";
															foreach($_brands_arr AS $_name => $_data_brands) {
																echo '<div style="display: inline-block; font-weight: bold;width: 100px;">'.$_data_brands['display_name'].'</div><b>:</b> '.$brands_TA_dates[$_data_brands['brand_id']]."<br/>";
															}
															echo "</div>";
														}
													?>
													</div>
												<?php }
											}?>
										</td >
										<!--Comments-->
										<td style='vertical-align: top;'>
											<?php foreach($_schedule_text_fields AS $_text_id => $_text_data) {
												if (isset($_data[$_text_id])) { ?>
													<b><?php echo $_text_data['name'];?>:</b><br />
													<?php echo nl2br($_data[$_text_id]['value']);?><br /><br />
												<?php } ?>
											<?php } ?>
										</td>
									</tr>
									<?php } ?>
									<!--status update history end-->
								</table>
							</div><!-- BOTTOM END-->
						</div><!-- TAB SUMMARY -->	
						<div class="tab-pane" id="tabs-statistics"><!-- TAB STATISTICS -->
							<div class="row-fluid show-grid"><!-- BOTTOM-->
								<table id='schedule_statistics' class="table table-condensed table-hover table-striped table-bordered" >
									<tr> 
										<th style='width: 150px;text-align: center;' rowspan='2'><?php echo string_get_word("Phase");?></th>
										<th colspan='2' id="tutorial-date-changes"># of Date Changes</th>
										<th colspan='3' id="tutorial-phase-duration">Phase Duration</th>
										<th colspan='2' id="tutorial-days-delayed"># of Days Delayed</th>
									</tr>
									<tr >
										<th ><?php echo string_get_word("Start Date");?></th>
										<th ><?php echo string_get_word("End Date");?></th>
										<th ><?php echo string_get_word("Initial");?></th>
										<th ><?php echo string_get_word("Final");?></th>
										<th ><?php echo string_get_word("Days Extended");?></th>
										<th ><?php echo string_get_word("Start Date");?></th>
										<th ><?php echo string_get_word("End Date");?></th>
									</tr>
									<?php #display stats for each date item
									foreach($_schedule_date_fields AS $_id => $_data) { 
										if (isset($date_stat[$_id])) { ?>
									<tr>
										<td><?php echo $data_project['release_name'].'-'.$_data['name'];?></td>
										<td><?php if( $_data['name'] != 'TA') { echo $date_stat[$_id]['start_changes_counter'];}?></td>
										<td><?php 
											if ($_data['name'] != 'TA') {
												echo $date_stat[$_id]['end_changes_counter'];
											}
											else {
												foreach($_brands_arr AS $_name => $_data_brands) {
													echo "<div style='margin-left: auto; margin-right: auto;width: 140px;text-align: left;'><div style='display: inline-block;width: 100px;'>".$_data_brands['display_name']."</div><div style='display: inline-block;width: 30px;'>: ". $date_stat[$_id]['end_changes_counter'][$_data_brands['brand_id']] ."</div></div>";
												}
											}
										?></td>
										<td><?php if( $_data['name'] != 'TA') { echo $date_stat[$_id]['initial_duration'];}?></td>
										<td><?php if( $_data['name'] != 'TA') {echo $date_stat[$_id]['final_duration'];}?></td>
										<td><?php if( $_data['name'] != 'TA') {echo ($date_stat[$_id]['final_duration']-$date_stat[$_id]['initial_duration']);}?></td>
										<td><?php if( $_data['name'] != 'TA') { echo round((strtotime($date_stat[$_id]['final_start_date']) - strtotime($date_stat[$_id]['start'])) / (60 * 60 * 24));}?></td>
										<td>
										<?php 
										if( $_data['name'] != 'TA') {
											echo round((strtotime($date_stat[$_id]['final_end_date']) - strtotime($date_stat[$_id]['end'])) / (60 * 60 * 24));
										}
										else {
											foreach($_brands_arr AS $_name => $_data_brands) {
												$days_delayed = round((strtotime($date_stat[$_id]['final_end_date'][$_data_brands['brand_id']]) - strtotime($date_stat[$_id]['end'][$_data_brands['brand_id']])) / (60 * 60 * 24));
												
												echo "<div style='margin-left: auto; margin-right: auto;width: 140px;text-align: left;'><div style='display: inline-block;width: 100px;'>".$_data_brands['display_name']."</div><div style='display: inline-block;width: 30px;'>: ". $days_delayed ."</div></div>";
											}
										}
										?></td>
									</tr>
									<?php	} 
									} ?>
								</table>
							</div>
						</div><!-- TAB STATISTICS END -->		
					</div><!-- END TABS -->
				</div>
			</form>	
			<?php template_load( 'footer' );?>
<script>
$(document).ready(function(){
	$(function() {
		/**/
		//set cleditor for text fields
		$('[id^="text_field-"]').each(function() {
			$(this).cleditor({
				'width': '600px', 
				'height': '300px',
				'controls': "bold italic underline pastetext"
			});
		});
		
		$('[id^="WO_comment-"]').each(function() {
			$(this).cleditor({
				'width': '300px', 
				'height': '200px',
				'controls': "bold italic underline pastetext"
			});
		});
		
		/* Date fields */
		$( 'div[id^="dp3-"]' ).datepicker();
		
		//select all email recipients
		$('button[id="to_select_all"]').click(function(e) {
			$('.email_to').each(function(e) {
				$(this).attr('checked',true);
			});
		});
		
		$('button[id="cc_select_all"]').click(function(e) {
			$('.email_cc').each(function(e) {
				$(this).attr('checked',true);
			});
		});
		
		$('button[id="bcc_select_all"]').click(function(e) {
			$('.email_bcc').each(function(e) {
				$(this).attr('checked',true);
			});
		});
		
		$('button[id^="group_select_all-"]').click(function(e) {
			var idArr = $(this).attr('id').split('-');
			var group_id = idArr[1];
			
			$('.group_'+group_id).each(function(e) {
				$(this).attr('checked',true);
			});
		});
		
		//clear all email recipients 
		$('button[id="to_clear_all"]').click(function(e) {
			$('.email_to').each(function(e) {
				$(this).attr('checked',false);
			});
		});
		
		$('button[id="cc_clear_all"]').click(function(e) {
			$('.email_cc').each(function(e) {
				$(this).attr('checked',false);
			});
		});
		
		$('button[id="bcc_clear_all"]').click(function(e) {
			$('.email_bcc').each(function(e) {
				$(this).attr('checked',false);
			});
		});
		
		$('button[id^="group_clear_all-"]').click(function(e) {
			var idArr = $(this).attr('id').split('-');
			var group_id = idArr[1];
			
			$('.group_'+group_id).each(function(e) {
				$(this).attr('checked',false);
			});
		});		
		
		/* select WO tab if it is redirected from WO management tool */
		if ('<?php echo http_get_var('return_page');?>'=='wo_manager') {
			$('.nav-tabs a[href=#tabs-WO]').tab('show');
		}
		else {
			$('.nav-tabs a[href=#tabs-status_update]').tab('show');
		}

		/*Save buttons*/	
		$('.button-save').each(function() { 
			$(this).click(function( e ) {
				var _selection=false;
				$('#<?php echo _Q_VAR_TASK;?>').val('save');
				$('#form-create').submit();
				return false;
			});
		});

		/*Request WO buttons*/
		$('[name^="button_WO_request-"]').click(function(e) {				
			var idArr = $(this).attr('name').split("-");
			var field_id = idArr[1];
			
			//set WO comment textarea value = cleditor data (Fix Firefox issue)
			$('#WO_comment-'+field_id).val($('#WO_comment-'+field_id).next(".cleditorMain iframe").contents().find('body').html());
			
			/*fix FF bug.  strip out text starting from "[if gte mso" to "-->"*/
			while ($('#WO_comment-'+field_id).val().indexOf("<!--[if gte mso") > -1) {
				var start = $('#WO_comment-'+field_id).val().indexOf("<!--[if gte mso");
				var end = $('#WO_comment-'+field_id).val().indexOf("-->");
				
				var newString = $('#WO_comment-'+field_id).val().substring(0,start)+$('#WO_comment-'+field_id).val().substring(end+3);
				$('#WO_comment-'+field_id).val(newString);
			}
						
			//remove newline characters
			var newString = $('#WO_comment-'+field_id).val().replace(/(\r\n|\n|\r|<o:p><\/o:p>)/gm," ");
			$('#WO_comment-'+field_id).val(newString);
						
			$('#<?php echo _Q_VAR_TASK;?>').val(field_id);
			$('#<?php echo _Q_VAR_ACTION;?>').val('requestWO');
			$('#form-create').submit();
			return false;
		});
		
		/*Approve WO buttons*/
		$('[name^="button_WO_approve-"]').click(function(e) {		
			var idArr = $(this).attr('name').split("-");
			var field_id = idArr[1];
			var success = false;
			
			//set WO comment textarea value = cleditor data (Fix Firefox issue)
			$('#WO_comment-'+field_id).val($('#WO_comment-'+field_id).next(".cleditorMain iframe").contents().find('body').html());
			
			/*fix FF bug.  strip out text starting from "[if gte mso" to "-->"*/
			while ($('#WO_comment-'+field_id).val().indexOf("<!--[if gte mso") > -1) {
				var start = $('#WO_comment-'+field_id).val().indexOf("<!--[if gte mso");
				var end = $('#WO_comment-'+field_id).val().indexOf("-->");
				
				var newString = $('#WO_comment-'+field_id).val().substring(0,start)+$('#WO_comment-'+field_id).val().substring(end+3);
				$('#WO_comment-'+field_id).val(newString);
			}
						
			//remove newline characters
			var newString = $('#WO_comment-'+field_id).val().replace(/(\r\n|\n|\r|<o:p><\/o:p>)/gm," ");
			$('#WO_comment-'+field_id).val(newString);
			
			//check if user provide a different final price
			var final_price = $('[name="WO_final_price-'+field_id+'"]').val();
			var total_price = $('[name="WO_total_price-'+field_id+'"]').val();
			
			if (final_price == total_price) {
				success = true;
			}
			else if (final_price == '') {
				success = false;
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-error"><h4 class="">Final Price.</h4></div>');?>Please provide a final price for this Work Order.', "<?php echo string_get_word('Ok');?>" );
				return false;
			}
			else {
				var comment = $('[name="WO_comment-'+field_id+'"]').val();
				
				//user must provide a comment if final_price is different than total_price
				if (comment =='') {
					success = false;
					bootbox.alert( '<?php echo string_get_word('<div class="alert alert-error"><h4 class="">Final Price.</h4></div>');?>Please provide a comment on the Final Price adjustment.', "<?php echo string_get_word('Ok');?>" );
					return false;
				}
				else {
					success = true;
				}
			}
			
			if (success) {
				$('#<?php echo _Q_VAR_TASK;?>').val(field_id);
				$('#<?php echo _Q_VAR_ACTION;?>').val('approveWO');
				$('#form-create').submit();
				return false;
			}
		});
		
		/*Cancel WO buttons*/
		$('[name^="button_WO_cancel-"]').click(function(e) {		
			var idArr = $(this).attr('name').split("-");
			var field_id = idArr[1];
			
			//set WO comment textarea value = cleditor data (Fix Firefox issue)
			$('#WO_comment-'+field_id).val($('#WO_comment-'+field_id).next(".cleditorMain iframe").contents().find('body').html());
			
			/*fix FF bug.  strip out text starting from "[if gte mso" to "-->"*/
			while ($('#WO_comment-'+field_id).val().indexOf("<!--[if gte mso") > -1) {
				var start = $('#WO_comment-'+field_id).val().indexOf("<!--[if gte mso");
				var end = $('#WO_comment-'+field_id).val().indexOf("-->");
				
				var newString = $('#WO_comment-'+field_id).val().substring(0,start)+$('#WO_comment-'+field_id).val().substring(end+3);
				$('#WO_comment-'+field_id).val(newString);
			}
						
			//remove newline characters
			var newString = $('#WO_comment-'+field_id).val().replace(/(\r\n|\n|\r|<o:p><\/o:p>)/gm," ");
			$('#WO_comment-'+field_id).val(newString);
			
			//check if user provided a comment
			var comment = $('[name="WO_comment-'+field_id+'"]').val();
			
			if (comment == '' || comment =='<br>') {
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-error"><h4 class="">Cancel Work Order.</h4></div>');?>Please provide a comment.', "<?php echo string_get_word('Ok');?>" );
				return false;
			}
			else {			
				$('#<?php echo _Q_VAR_TASK;?>').val(field_id);
				$('#<?php echo _Q_VAR_ACTION;?>').val('cancelWO');
				$('#form-create').submit();
				return false;
			}
		});
		
		/*define scope radio*/
		$('[name^="scope_define-"]').change(function() {
			var idArr = $(this).attr('name').split("-");
			var field_id = idArr[1];
			var optionVal = $(this).val();
			
			if (optionVal == 1) {
				$('#phase_scope_wrapper-'+field_id).show();
			}
			else {
				$('#phase_scope_wrapper-'+field_id).hide();
			}
		});
		
		/*TRP Version dropdown*/
		$('[id^="trp_version-"]').change(function() {
			var idArr = $(this).attr('id').split("-");
			var field_id = idArr[1];
			var ver_id = $(this).val();
			
			//hide all scope div for this field_id
			$('[id^="trp_scope-'+field_id+'-"]').hide();
			
			//show the selected trp version's scope div
			$('[id^="trp_scope-'+field_id+'-'+ver_id+'-"]').show();
		});
		
		/*Primary Brand dropdown*/
		$('[id^="primary_brand-"]').change(function () {
			var idArr = $(this).attr('id').split("-");
			var field_id = idArr[1];
			var primary_brand_id = $(this).val();
			
			//hide all primary
			$('[id^="mb_selection-primary-'+field_id+'"]').hide();
					
			//show all secondary
			$('[id^="mb_selection-secondary-'+field_id+'"]').show();
			
			//hide selected brand's secondary
			$('[id^="mb_selection-secondary-'+field_id+'-'+primary_brand_id+'-"]').hide();
			
			//show primary brand of the selected brand
			$('[id^="mb_selection-primary-'+field_id+'-'+primary_brand_id+'-"]').show();
			
			
		});
		
		$('.wo_trp_checkbox').click(function(e) {
			get_tc_count($(this));
		});
		
		function get_tc_count(obj) {
			var idArr = obj.attr('id').split("-");
			var total_tc=0;
			//update test case count for this brand in this WO
			$('input[name^="'+obj.attr('id')+'"]:checked').each(function() {
				total_tc+=parseInt($(this).attr('data-tc'));
			});
			
			//update the testcase count span
			$('span[id="total-tc-'+idArr[1]+'-'+idArr[2]+'-'+idArr[4]+'"]').html(total_tc);
			$('input[id="total-tc-'+idArr[1]+'-'+idArr[2]+'-'+idArr[4]+'-input"]').val(total_tc);
			
			//get total from all brands
			total_tc=0;
			$('span[id^="total-tc-'+idArr[1]+'"]').each(function() {				
				//count the elements that are visible
				if ($(this).is(":visible")) {
					total_tc+=parseInt($(this).html());
				}
			});
			//update total testcase count for all brands
			$('span[id="total-tc-allbrand-'+idArr[1]+'"]').html(total_tc);
			$('input[id="total-tc-allbrand-'+idArr[1]+'-input"]').val(total_tc);
		}
		
		$('button[id^="po_id_update-"]').click(function() {
			var idArr = $(this).attr('id').split('-');
			var phase_id = idArr[1];
			var po_id = $('#po_id-'+phase_id).val();
			
			$('#<?php echo _Q_VAR_TASK;?>').val(phase_id);
			$('#<?php echo _Q_VAR_ACTION;?>').val('updatePO');
			$('#form-create').submit();
			return false;
		});
		
		/*Validate data*/
		$('.validate').click(function(e) { 		
			var _selection=false;
			var _my_message = '';
			var count = 0;
			var diff = false;
			
			//set status update textarea value = cleditor data (Fix Firefox issue)
			$('[id^="text_field-"]').each(function() {
				$(this).val($(this).next(".cleditorMain iframe").contents().find('body').html());
			})
						
			/**
			* Validate date fields.
			*/
			/*check if dates are in proper format yyyy-mm-dd*/
			$('[id^="date-"]').each(function() {
				var idArr = $(this).attr('id').split("-");
				//look for differences vs last transaction
				
				//TA date?
				if (idArr[2]==7) {
					if ($(this).val() != $('#last-date-'+idArr[1]+'-'+idArr[2]+'-'+idArr[3]).val()) {
						diff = true;
					}
				}
				else if ($(this).val() != $('#last-date-'+idArr[1]+'-'+idArr[2]).val() && idArr[2] != 14) {
					diff = true;
				}
				
				//check for errors
				//1) start and end date must be both entered
				//2) start date must be earlier than end date
				//3) date format must be yyyy-mm-dd
				if ($.trim($(this).val()) != '' && idArr[2] != 14) {
					count++;
					//date format
					if (!$.trim($(this).val()).match(/^(19|20)\d\d[- \/.](0[1-9]|1[012])[- \/.](0[1-9]|[12][0-9]|3[01])$/))
					{
						_selection = true;
						_my_message += "<li>"+$(this).attr('alt')+"</li>";
					}
					
					//start date must be earlier than end date
					if (idArr[1]=='s'){
						if ($.trim($('#date-e-'+idArr[2]).val()) != '') {
							var start_date = Date.parse($(this).val().replace(new RegExp('-','g'),'/'));
							var end_date = Date.parse($('#date-e-'+idArr[2]).val().replace(new RegExp('-','g'),'/'));

							if (start_date >= end_date) {
								_selection = true;
								_my_message += "<li>"+$(this).attr('alt')+". Start date must be before end date.</li>";
							}
						}
					}
				}
				else if (idArr[2] != 7 && idArr[2] != 14){
					//start date and end date must both be entered
					if (idArr[1]=='s'){
						if ($.trim($('#date-e-'+idArr[2]).val()) != '') {
							_selection = true;
							_my_message += "<li>"+$(this).attr('alt')+"</li>";
						}
					}
					else {
						if ($.trim($('#date-s-'+idArr[2]).val()) != '') {
							_selection = true;
							_my_message += "<li>"+$(this).attr('alt')+"</li>";
						}
					}

					//date must be entered if scope is defined
					if ($('input[name="scope_define-'+idArr[2]+'"]:checked').val() == 1) {
						_selection = true;
						var alt_msg = "<li>"+$('input[name="scope_define-'+idArr[2]+'"]').attr('alt')+"</li>";
						if (_my_message.indexOf(alt_msg) < 0) {
							_my_message += alt_msg;
						}
					}
				}
			});
			
			//check if there are any different scope_define
			if (!diff) {
				$('input[name^="scope_define-"]:checked').each(function() {
					var idArr = $(this).attr('name').split("-");
					var field_id = idArr[1];
					var trp_version = $('#trp_version-'+field_id).val();
					var primary_brand = $('#primary_brand-'+field_id).val();
					
					if ($('#last-scope_define-'+field_id).val() != $(this).val()) {
						diff = true;
					}
					
					//check if there are any different on the scope selection
					if ($(this).val() == 1 && !diff) {
						//check TRP Version
						if (trp_version != $('#last-trp_version-'+field_id).val()) {
							diff = true;
						}
						
						//check Primary Brand
						if (primary_brand != $('#last-primary_brand-'+field_id).val()) {
							diff = true;
						}
						
						//check test area selection for each brand
						if (!diff) {
							$('[id^="last_inscope_test_area-'+field_id+'"][id $="-'+trp_version+'"]').each( function() {
								var idArr_test_area = $(this).attr('id').split("-");
								var test_area_brand_id = idArr_test_area[2];
								var mb_scope = 'primary';
								var selected_areas = '';						
								if (test_area_brand_id!=primary_brand) {
									mb_scope = 'secondary';
								}
								
								$('input[name="inscope_test_areas-'+field_id+'-'+test_area_brand_id+'-'+trp_version+'-'+mb_scope+'[]"]:checked').each(function() {
									selected_areas += $(this).val()+',';
								});
								selected_areas = selected_areas.slice(0,-1);
								
								if (selected_areas != $(this).val()) {
									diff = true;
								}
							});
						}
					}
				});
			}
	
			//check if there is anything input in the text field
			if (count==0 || !diff) {
				count=0;
				
				if ($(this).attr('name')=='button-save') {
					$('[id^="text_field-"]').each(function () {
						if ($.trim($(this).val()).replace('<br>','') != '') {
							count++;
						}

						/*fix FF bug.  strip out text starting from "[if gte mso" to "-->"*/
						while ($(this).val().indexOf("<!--[if gte mso") > -1) {
							var start = $(this).val().indexOf("<!--[if gte mso");
							var end = $(this).val().indexOf("-->");
							
							var newString = $(this).val().substring(0,start)+$(this).val().substring(end+3);
							$(this).val(newString);
						}
						
						//remove newline characters
						var newString = $(this).val().replace(/(\r\n|\n|\r|<o:p><\/o:p>)/gm," ");
						$(this).val(newString);
					});
				}
			
				if (count==0) {
					_my_message  = "No changes made.";
				}
			}
			
			//check if there is a change for Project Cancelled checkbox
			if (count==0 || !diff) {
				if ($('.project-cancelled-checkbox').is(':checked') && $('.last-project-cancelled-checkbox').val() !='cancelled') {
					diff = true;
				}
				else if (!$('.project-cancelled-checkbox').is(':checked') && $('.last-project-cancelled-checkbox').val() =='cancelled') {
					diff = true;
				}
			}

			/**/
			if( !_selection )
			{
				if (count > 0 || diff) {
					var selected_emails = '';
					var other_emails;
					
					//to
					var to_emails = '';
					$('input[name="email_list_to[]"]:checked').each(function() {
						to_emails += $(this).val()+'<br/>';
					});
					other_emails = $.trim($('[name="other_emails_to"]').val());

					if ( other_emails != '') {
						other_emails = other_emails.replace(/,/g,'<br/>');
						other_emails = other_emails.replace(/;/g,'<br/>');
						to_emails += other_emails+"<br/>";
					}

					if (to_emails != '') {
						selected_emails = "To:<br/>"+to_emails;
					}
					
					//cc
					var cc_emails = '';
					$('input[name="email_list_cc[]"]:checked').each(function() {
						cc_emails += $(this).val()+'<br/>';
					});
					other_emails = $.trim($('[name="other_emails_cc"]').val());

					if ( other_emails != '') {
						other_emails = other_emails.replace(/,/g,'<br/>');
						other_emails = other_emails.replace(/;/g,'<br/>');
						cc_emails += other_emails+"<br/>";
					}

					if (cc_emails != '') {
						selected_emails += "<br/>Cc:<br/>"+cc_emails;
					}
					
					//bcc
					var bcc_emails = '';
					$('input[name="email_list_bcc[]"]:checked').each(function() {
						bcc_emails += $(this).val()+'<br/>';
					});
					other_emails = $.trim($('[name="other_emails_bcc"]').val());

					if ( other_emails != '') {
						other_emails = other_emails.replace(/,/g,'<br/>');
						other_emails = other_emails.replace(/;/g,'<br/>');
						bcc_emails += other_emails+"<br/>";
					}

					if (bcc_emails != '') {
						selected_emails += "<br/>Bcc:<br/>"+bcc_emails;
					}
					
					// check if any recipients are being selected
					var confirm_msg = '';
					var project_cancelled_msg = '';
					if ($('.project-cancelled-checkbox').is(':checked')) {
						project_cancelled_msg = '<b><?php echo string_get_word('(**Project Status: Cancelled)');?></b>';
					}
					
					$('#<?php echo _Q_VAR_ACTION;?>').val('save');
					
					if ($(this).attr('name')=='button-save-date') {
						confirm_msg = '<?php echo string_get_word('<div class"alert alert-error"><h4 class="">Are you sure you want to save the dates only?</h4><br/></div>');?>';
						$('#<?php echo _Q_VAR_ACTION;?>').val('save-date');
					}
					else if (selected_emails != '' ) {
						
						
						confirm_msg = '<div class"alert alert-error"><h4 class=""><?php echo string_get_word('Are you sure you want to send out email notification to the list of email addresses below?');?> '+project_cancelled_msg+'</h4><br/></div>'+selected_emails;
					}
					else {
						confirm_msg = '<div class"alert alert-error"><h4 class=""><?php echo string_get_word('Are you sure you want to save status update details without sending email notification to anyone?');?></h4><br/></div>';
					}					
								
					bootbox.confirm( confirm_msg, function(result) {
						if (result==true) {
							$('#<?php echo _Q_VAR_TASK;?>').val('submit');
							$('#form-create').submit();
							return false;
						}
						else {
						
						}
					});
					return false;
				}
				else {
					bootbox.alert( '<?php echo string_get_word('<div class="alert alert-error"><h4 class="">Please fill out the form.</h4></div>');?><br /><ol>' + _my_message + '</ol>', "<?php echo string_get_word('Ok');?>" );
					return false;
				}
				
			}else{
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-error"><h4 class="">Please correct the following values</h4></div>');?><br /><ol>' + _my_message + '</ol>', "<?php echo string_get_word('Ok');?>" );
				return false;
			}								
		});
	});
});
</script>		
<!-- QUICK TUTORIAL -->
<script>
var steps;
var view_only;
if ('<?php echo $_view_only;?>' == 1) {
	view_only = true;
	steps = [
		{ 
			target: $('#tutorial-tabs'), 
			title: 'Status Update Tab', 
			content: '\"Status Update\" tab contains Test Phase Dates, TA Date and comment of the project status.',
			my: 'bottom left',
			at: 'top center',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-phase-date'), 
			title: 'Phase Schedule', 
			content: 'TS Device Lead will update the start and end date for each test phase.',
			my: 'left bottom',
			at: 'right top',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-comment'), 
			title: 'Update Comments', 
			content: 'TS Device Lead will provide comments on each update about the project status.',
			my: 'left bottom',
			at: 'right top',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-tabs-WO'), 
			title: 'Work Order Tab', 
			content: 'To display all work order information for each TRP test phase.',
			my: 'bottom left',
			at: 'top center',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-WO-details'), 
			title: 'WO Draft', 
			content: 'WO Draft will include all details of the test scope.',
			my: 'bottom left',
			at: 'top left',
			css: 'bootstrap',
		},	
		{ 
			target: $('#tutorial-WO-comments'), 
			title: 'WO Comments', 
			content: 'WO comments will be captured when user Request, Approve, Cancel a work order.  It is only mandatory when cancelling a work order.',
			my: 'bottom left',
			at: 'top left',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-WO-status'), 
			title: 'WO Status', 
			content: 'This column will display the status of the work order.  Request, Approve, Cancel action buttons will appear according to the status of this Work Order.  Only Device Lead and Program Manager can request for a work order.  Work Order Manager can approve a pending work order.  Device Lead, Program Manager, and Work Order Manager can cancel a work order in any status.',
			my: 'bottom left',
			at: 'top center',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-tabs-history'), 
			title: 'Update History', 
			content: 'History of all updates will be listed in descending order.',
			my: 'bottom left',
			at: 'top left',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-tabs-statistics'), 
			title: 'Statistics Tab', 
			content: '\"Statistics\" contains all statistics on dates modification to the project schedule.',
			my: 'bottom left',
			at: 'top center',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-date-changes'), 
			title: '# of Date Changes', 
			content: 'A counter on how many changes made on each date field.',
			my: 'bottom left',
			at: 'top center',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-phase-duration'), 
			title: 'Phase Duration', 
			content: 'Display the number of days used for each phase.  \"Initial duration\" is the first record of the date fields being submitted.  \"Final duration\" is the final record of the date fields being used at the end.  \"Days Extended\" is the delta between the initital and final phase duration',
			my: 'bottom left',
			at: 'top center',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-days-delayed'), 
			title: '# of Days Delayed', 
			content: 'Display the number of days delayed by comparing the initial date record vs final date record.',
			my: 'bottom left',
			at: 'top center',
			css: 'bootstrap',
		}		 
	];
}
else {
	view_only = false;
	steps = [
		{ 
			target: $('#tutorial-tabs'), 
			title: 'Status Update Tab', 
			content: '\"Status Update\" tab contains Test Phase Dates, TA Date and comment of the project status.',
			my: 'bottom left',
			at: 'top center',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-phase-date'), 
			title: 'Phase Schedule', 
			content: 'TS Device Lead will update the start and end date for each test phase.',
			my: 'left bottom',
			at: 'right top',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-date'), 
			title: 'Selecting a date', 
			content: 'Click here to show a Date Picker to easily add a date in this field. This will add the date with the requested format.',
			my: 'left bottom',
			at: 'right top',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-comment'), 
			title: 'Update Comments', 
			content: 'TS Device Lead will provide comments on each update about the project status.',
			my: 'left bottom',
			at: 'right top',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-email-recipients'), 
			title: 'Email Notification', 
			content: 'All selected recipients will receive an email notification about the status update.',
			my: 'bottom left',
			at: 'left top',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-tabs-WO'), 
			title: 'Work Order Tab', 
			content: 'To display all work order information for each TRP test phase.',
			my: 'bottom left',
			at: 'top center',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-WO-details'), 
			title: 'WO Draft', 
			content: 'WO Draft will include all details of the test scope.',
			my: 'bottom left',
			at: 'top left',
			css: 'bootstrap',
		},	
		{ 
			target: $('#tutorial-WO-comments'), 
			title: 'WO Comments', 
			content: 'WO comments will be captured when user Request, Approve, Cancel a work order.  It is only mandatory when cancelling a work order.',
			my: 'bottom left',
			at: 'top left',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-WO-status'), 
			title: 'WO Status', 
			content: 'This column will display the status of the work order.  Request, Approve, Cancel action buttons will appear according to the status of this Work Order.  Only Device Lead and Program Manager can request for a work order.  Work Order Manager can approve a pending work order.  Device Lead, Program Manager, and Work Order Manager can cancel a work order in any status.',
			my: 'bottom left',
			at: 'top center',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-tabs-history'), 
			title: 'Update History', 
			content: 'History of all updates will be listed in descending order.',
			my: 'bottom left',
			at: 'top left',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-tabs-statistics'), 
			title: 'Statistics Tab', 
			content: '\"Statistics\" contains all statistics on dates modification to the project schedule.',
			my: 'bottom left',
			at: 'top center',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-date-changes'), 
			title: '# of Date Changes', 
			content: 'A counter on how many changes made on each date field.',
			my: 'bottom left',
			at: 'top center',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-phase-duration'), 
			title: 'Phase Duration', 
			content: 'Display the number of days used for each phase.  \"Initial duration\" is the first record of the date fields being submitted.  \"Final duration\" is the final record of the date fields being used at the end.  \"Days Extended\" is the delta between the initital and final phase duration',
			my: 'bottom left',
			at: 'top center',
			css: 'bootstrap',
		},
		{ 
			target: $('#tutorial-days-delayed'), 
			title: '# of Days Delayed', 
			content: 'Display the number of days delayed by comparing the initial date record vs final date record.',
			my: 'bottom left',
			at: 'top center',
			css: 'bootstrap',
		},
	];	
}	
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
			show: function(event, api) {
				//switch tab 
				if (view_only==true) {
					if( api.step >= 2)
					{
						$('.nav-tabs a[href="#tabs-statistics"]').tab('show');
					}
					else if (api.step <= 1)
					{
						$('.nav-tabs a[href="#tabs-status_update"]').tab('show');
					}
				}
				else {
					
					if( api.step >= 5)
					{
						$('.nav-tabs a[href="#tabs-statistics"]').tab('show');
					}
					else if (api.step <= 4)
					{
						$('.nav-tabs a[href="#tabs-status_update"]').tab('show');
					}
				}
			},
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
						}
						else if (api.step == 0)
						{
							api.set('content.text', current.content + '<br /><br /><div class="pull-right"><a id="next" 	href="#">Next</a></div>');
						}
						else{
							api.set('content.text', current.content + '<br /><br /><div class="pull-right"><a id="prev" href="#">Previous</a> | <a id="next" 	href="#">Next</a></div>');
						}
						
						
						//switch tab 
						var status_update = ['tutorial-tabs','tutorial-phase-date','tutorial-date','tutorial-comment','tutorial-email-recipients'];
						var wo = ['tutorial-tabs-WO','tutorial-WO-details','tutorial-WO-comments','tutorial-WO-status'];
						var history = ['tutorial-tabs-history'];
						var statistics = ['tutorial-tabs-statistics','tutorial-date-changes','tutorial-phase-duration','tutorial-days-delayed'];		
						
						if ($.inArray(current.target.attr('id'),status_update) > -1) {
							$('.nav-tabs a[href="#tabs-status_update"]').tab('show');
						}
						else if ($.inArray(current.target.attr('id'),wo) > -1) { 
							$('.nav-tabs a[href="#tabs-WO"]').tab('show');
						}
						else if ($.inArray(current.target.attr('id'),history)  > -1) { 
							$('.nav-tabs a[href="#tabs-history"]').tab('show');
						}
						else if ($.inArray(current.target.attr('id'),statistics)  > -1) { 
							$('.nav-tabs a[href="#tabs-statistics"]').tab('show');
						}
						
						// scroll to element
						$('html, body').animate({
							scrollTop: (current.target.offset().top-300)
						},500);
						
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