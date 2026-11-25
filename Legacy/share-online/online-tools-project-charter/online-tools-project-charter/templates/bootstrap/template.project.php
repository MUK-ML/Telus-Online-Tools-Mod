<?php
/**
* @version $Id: template.project.php 433 2021-02-01 17:45:20Z x119808 $
* @package Project Charter
* @subpackage	Templates
*/
global $message,$data_project,$data_tabs,$data_categories_items,$data_categories_selection;
global $data_stakeholders,$data_vendor,$data_msa,$data_nda,$data_consumer,$data_project_type,$data_platform,$data_apn,$data_tier;
global $data_cr,$data_device_category,$data_device_type,$data_brands,$data_mr_release_type;
global $data_users_stakeholders;

#
template_javascript_load( array( _JS_FILE_CLEDITOR ) );
template_css_load( array( 'jquery.cleditor.css' ),_JS_FILE_CLEDITOR );
template_javascript_load( array( _JS_FILE_JQUERY_QTIPS ) );
template_css_load( array( 'jquery.qtip.min.css' ),_JS_FILE_JQUERY_QTIPS );	
#
template_load( 'header' );	
#Clean up
$data_vendor = null;
$data_platform = null;
$data_project_type = null;
#
$_y=0;
$data_tabs = null;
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
					<li><a href="<?php echo http_get_link('index',array('do'=>'main'))?>"><?php echo string_get_word('Projects');?></a> <span class="divider">/</span></li>	
					<li><?php echo string_get_word('Add a New Project Charter');?> <span class="divider">/</span></li>			
					<li><?php echo string_get_word('Add a New Project Charter');?> </li>
				</ul>
			</div>
			<div class="">
			<form class="form-inline" name="form-create" id="form-create" action="<?php echo http_get_link('project',array());?>" method="post">
				<?php echo html_input_hiddens( $hiddens );?>
				<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
				<div class="row-fluid">
					<div class="subnav" id="fixed-buttons">
						<div class="">
							<input type="hidden" name="draft-mode" value="NO" />
							<button class="btn btn-primary" name="button-save" type="button" value="save" onclick="handleFormValidation(true)"><i class="icon-edit icon-white"></i> <?php echo string_get_word('Save Draft');?> </button>
							<button class="btn" name="button-save" type="button" onclick="handleFormValidation()"><i class="icon-envelope"></i> <?php echo string_get_word('Save');?> </button>
						</div>
					</div>
				</div>
				<div class="clear"><br /></div>
				<div class="tabbable"> <!-- Only required for left/right tabs -->
					<ul class="nav nav-tabs">
						<li class="active" id=""><a href="#tab1" data-toggle="tab" id="tutorial-tabs"><?php echo string_get_word('Summary');?></a></li>
					</ul>
					<div class="tab-content" id="">
						<div class="tab-pane active" id="tabs-summary">
							<div class="row-fluid">
								<!-- The left side stuff starts here new implementation Jan-18-2017 -->
								<div class="span5">
									<div class="span11">
										<table class="table table-condensed table-striped table-bordered">
											<tbody>
												<tr>
													<td class="th-grey"><?php echo string_get_word('Consumer/M2M');?><em class="error">*</em></td>
													<td class="th-grey"><?php echo string_get_word('Processing Type');?><em class="error">*</em></td>
												</tr>
												<tr>
													<td>
														<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
															<select id="consumer" name="consumer" class="input-medium required" alt="<?php echo string_get_word('Select an option from the list (Consumer/M2M)');?>" <?php echo $_project_view_only;?>>
																<option value=""><?php echo string_get_word('Select from the list');?></option>
																<?php
																foreach( $data_consumer as $_id=>$_data ){?>
																<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['consumer'])?'selected':'' );?>><?php echo $_data['data_name'];?><?php echo string_get_word('system_white_space');?></option>
																<?php }?>
															</select>
															<p class="help-block"><?php echo string_get_word('');?></p>
														</div>
													</td>
													<td>
														<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-t1 t-t2 t-t3">
															<select id="processing_type" name="processing_type" class="input-medium required" alt="<?php echo string_get_word('Select an option from the list (Processing Type)');?>" <?php echo $_project_view_only;?>>
															<option value="Testing" <?echo ( ($data_project['processing_type']=='Testing')?'selected':'' );?>><?php echo string_get_word('Testing');?><?php echo string_get_word('system_white_space');?></option>
															<option value="Documentation Record Only" <?echo ( ($data_project['processing_type']=='Documentation Record Only')?'selected':'' );?>><?php echo string_get_word('Documentation Record Only');?><?php echo string_get_word('system_white_space');?></option>
														</select>
															<p class="help-block"><?php echo string_get_word('');?></p>
														</div>
														<div class="control-group t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3" >
															<input type="hidden" id="apn" name="apn" value="" />
															<input type="hidden" id="ta_date" name="ta_date" value="" />
															<input type="hidden" id="brand" name="brand" value="" />
															<input type="hidden" id="brandSupported" name="brandSupported" value="" />
															<input type="hidden" id="multibrand" name="multibrand" value="" />
															<p class="help-block"><?php echo string_get_word('');?></p>
														</div>
													</td>
												</tr>
												<tr>
													<td class="th-grey">
														<?php echo string_get_word('Tier');?><em class="error">*</em>
														<button id="tier_definition_btn" type="button" class="btn btn-mini btn-inverse" data-toggle="modal" data-target="#tier-definitionModal">
															<i class="icon-question-sign icon-white"></i>
														</button>
														<!-- Tier Defintion Modal -->
														<div class="modal fade" id="tier-definitionModal" tabindex="" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" style="margin: -350px 0 0 0;left: 5%;height: 80%;width: 90%;height: 80%;display: none;">
															<div class="modal-dialog" role="document">
																<div class="modal-content">
																	<div class="modal-header">
																		<h3 class="modal-title" >Tiers Definition</h3>
																		<button style="margin-top: -20px;" type="button" class="close" data-dismiss="modal" aria-label="Close">
																			<span aria-hidden="true">&times;</span>
																		</button>
																	</div>
																	<div class="modal-body" style="max-height: 100%;">
																		<table class="table table-bordered" style="width: 2100px;font-weight: normal;">
																			<tr>
																				<th style="background-color: #C8C8C8;width: 3%;">Tier</th>
																				<th style="background-color: #C8C8C8;width: 8%;">Tier Type</th>
																				<th style="background-color: #C8C8C8;width: 7%;">Business model /<br/>Sold by</th>
																				<th style="background-color: #C8C8C8;width: 25%;">TELUS Lab Validation scope</th>
																				<th style="background-color: #C8C8C8;width: 3%;">Device logging</th>
																				<th style="background-color: #C8C8C8;width: 3%;">Time: Validation all cycles<br />(weeks)</th>
																				<th style="background-color: #C8C8C8;width: 3%;">Time: Lab Validation <br />(weeks)</th>
																				<th style="background-color: #C8C8C8;width: 20%;">Device type examples</th>
																				<th style="background-color: #C8C8C8;width: 3%;">Device requirements</th>
																				<th style="background-color: #C8C8C8;">TELUS post launch support</th>
																			</tr>
																			<tr>
																				<th style="background-color: #F4B084;"></th>
																				<th style="background-color: #F4B084;">Grey Market</th>
																				<td>Vendor</td>
																				<td>This tier is a placeholder for IoT products:
																					<ol>
																						<li>Based on embedded module not previously approved by TELUS and</li>
																						<li>Cannot obtain relevant regulatory and industry approvals and/or</li>
																						<li>Cannot provide technical support for TELUS Tier 2 lab validation </li>
																					</ol>
																				</td>
																				<td>No</td>
																				<td>0</td>
																				<td>0</td>
																				<td>Any type of device not validated and approved by TELUS lab</td>
																				<td>0</td>
																				<td>OEM is fully responsible for support and resolving  any device related issue.</td>
																			</tr>
																			<tr>
																				<th style="background-color: #C6E0B4;">Tier 3</th>
																				<th style="background-color: #C6E0B4;">Network Ready<br/>(module approved)</th>
																				<td>Vendor and/or TELUS</td>
																				<td>
																					<ol>
																						<li>Conformance to Regulatory requirements (IC, FCC, PTCRB)</li>
																						<li>Validation of device specifications</li>
																						<li>Device TELUS APN configuration and basic data connectivity.</li>
																					</ol>
																				</td>
																				<td>No</td>
																				<td>3</td>
																				<td>2</td>
																				<td>IoT Integrated module device where the <b>module is TELUS approved</b> (ex., Asset tracking, Fleet Management, Telemetric devices, Industrial/Commercial Sensors etc..</td>
																				<td>1</td>
																				<td>OEM is fully responsible for support and resolving  any device related issue. <br/>In case of NW or SIM provisioning issues TELUS IoT CoE and Business post launch support teams can be engaged.</td>
																			</tr>
																			<tr>
																				<th style="background-color: #FFD966;">Tier 2</th>
																				<th style="background-color: #FFD966;">Network Ready</th>
																				<td>Vendor and/or TELUS</td>
																				<td>
																					<ol>
																						<li>Conformance to Regulatory requirements (IC, FCC, PTCRB)</li>
																						<li>Validation of device specifications</li>
																						<li>Device TELUS APN configuration and basic data connectivity.</li>
																						<li>Interoperability testing (NS, SIM, M2M Roaming, LTE GNR, LBS)</li>
																					</ol>
																				</td>
																				<td>Yes</td>
																				<td>8~12</td>
																				<td>3~5</td>
																				<td>Modules, IoT Integrated chipset devices, IoT Integrated module devices <b>where the module is not TELUS approved</b> (ex., Asset tracking, Fleet Management, Telemetric devices, Industrial/Commercial Sensors etc..</td>
																				<td>4</td>
																				<td>OEM is fully responsible for support and resolving  any device related issue. <br/>In case of NW or SIM provisioning issues TELUS IoT CoE and Business post launch support teams can be engaged.</td>
																			</tr>
																			<tr>
																				<th style="background-color: #FFFF00;">Tier 1</th>
																				<th style="background-color: #FFFF00;">TELUS Certified</th>
																				<td>TELUS</td>
																				<td>
																					<ol>
																						<li>Conformance to Regulatory requirements (IC, FCC, PTCRB)</li>
																						<li>TELUS Project Charter Validation of device specifications</li>
																						<li>Functional  Voice\VoLTE\911\Data\SMS\MMS\BT..</li>
																						<li>Performance (Data Throughput\Audio quality etc..)</li>
																						<li>Interoperability testing  (NS, SIM usage, M2M Roaming, LTE GNR, LTE Adv, LBS)</li>
																					</ol>
																				</td>
																				<td>Yes</td>
																				<td>10~15</td>
																				<td>5~7</td>
																				<td>Handsets/Smartphones, Tablets, IoT Wearables (ex. Smart watch, Body wearable device etc..)</td>
																				<td>25</td>
																				<td>OEM is fully responsible for support and resolving  any device related issue. Full TELUS post launch client support (TELUS Client Care (# 611) and other internal TELUS support teams like IoT CoE, Data Network Assurance (DNA) can be engaged as needed.</td>
																			</tr>
																		</table>																		
																	</div>
																	<div class="modal-footer">
																		<button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
																	</div>
																</div>
															</div>
														</div>
														<!-- Tier Definition MODAL ENDS -->
													</td>
												    <td class="th-grey"><?php echo string_get_word('Vendor');?><em class="error">*</em></td>
												</tr>
												<tr>
													<td>
														<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
															<div class="controls">
																<select id="tier" name="tier" class="input-medium required tutorial-tier" alt="<?php echo string_get_word('Select a tier from the list');?>" >
																	<option value="0"><?php echo string_get_word('Select from the list');?></option>
																	<?php foreach( $data_tier as $_id=>$_data ){?>
																	<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['tier'])?'selected':'' );?>><?php echo $_data['tier_name'];?><?php echo string_get_word('system_white_space');?></option>
																	<?php }?>
																</select>
																<p class="help-block"><?php echo string_get_word('');?></p>
															</div>										
														</div>
													</td>
													<td>
														<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
															<select id="vendor" name="vendor" class="input-medium required" alt="<?php echo string_get_word('Select a vendor from the list');?>" >
																<option value="0"><?php echo string_get_word('Select from the list');?></option>
																<?php foreach( $data_vendor as $_id=>$_data ){?>
																<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['vendor'])?'selected':'' );?>><?php echo $_data['vendor_name'];?><?php echo string_get_word('system_white_space');?></option>
																<?php }?>
															</select>
															<p class="help-block"><?php echo string_get_word('');?></p>
														</div>
													</td>
												</tr>
												<tr>
													<td class="th-grey"><?php echo string_get_word('Model Number');?><em class="error">*</em></td>
                                                    <td class="th-grey"><?php echo string_get_word('OEM Codename');?><em class="error">*</em></td>
												</tr>
												<tr>
													<td>
														<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-t1 t-t2 t-t3">
															<input class="input-medium required tutorial-model" type="text" name="model_name" value="<?php echo $data_project['model_name'];?>" id="model_name" alt="<?php echo string_get_word('Please type the Model Name');?>" />
															<p class="help-block"><?php echo string_get_word('');?></p>											
														</div>
													</td>
													<td>
														<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
															<input class="input-medium required" type="text" name="oem_codename" value="<?php echo $data_project['oem_codename'];?>" id="oem_codename" alt="<?php echo string_get_word('Please type the OEM Codename');?>" />				
														</div>
													</td>
												</tr>
												<tr>
													<td class="th-grey"><?php echo string_get_word('MSA Signed');?><em class="error">*</em></td>
													<td class="th-grey"><?php echo string_get_word('NDA Signed');?><em class="error">*</em></td>
												</tr>
												<tr>
													<td>
														<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
															<select id="msa" name="msa" class="input-medium required" alt="<?php echo string_get_word('Select an option from the list (MSA Signed)');?>" >
																<option value=""><?php echo string_get_word('Select from the list');?></option>
																<?php foreach( $data_msa as $_id=>$_data ){?>
																<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['msa'])?'selected':'' );?>><?php echo $_data['data_name'];?><?php echo string_get_word('system_white_space');?></option>
																<?php }?>
															</select>
															<p class="help-block"><?php echo string_get_word('');?></p>
														</div>
													</td>
													<td>
														<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
															<select id="nda" name="nda" class="input-medium required" alt="<?php echo string_get_word('Select an option from the list (NDA Signed)');?>" >
																<option value=""><?php echo string_get_word('Select from the list');?></option>
																<?php foreach( $data_nda as $_id=>$_data ){?>
																<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['nda'])?'selected':'' );?>><?php echo $_data['data_name'];?><?php echo string_get_word('system_white_space');?></option>
																<?php }?>
															</select>
															<p class="help-block"><?php echo string_get_word('');?></p>
														</div>
													</td>
												</tr>
												<tr>
													<td class="th-grey"><?php echo string_get_word('Platform');?><em class="error">*</em></td>
													<td class="th-grey"></td>
												</tr>
												<tr>
													<td>
														<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
															<select id="platform" name="platform" class="input-medium required" alt="<?php echo string_get_word('Select a Platform');?>">
																<option value="0"><?php echo string_get_word('Select from the list');?></option>
																<?php foreach( $data_platform as $_id=>$_data ){?>
																<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['platform'])?'selected':'' );?>><?php echo $_data['app_platform_name'];?><?php echo string_get_word('system_white_space');?></option>
																<?php }?>
															</select>
															<p class="help-block"><?php echo string_get_word('');?></p>
														</div>
													</td>
													<td>
														
													</td>
												</tr>
												<tr>
													<td class="th-grey"><?php echo string_get_word('Device Category');?><em class="error">*</em></td>
													<td class="th-grey"><?php echo string_get_word('Device Type');?><em class="error">*</em></td>
												</tr>
												<tr>
													<td>
													<div class= "control-group t-full t-full-do t-pt-vas t-pt-do t-sfn t-t1 t-t2 t-t3">
														<select id="device_category" name="device_category" class="input-medium required" alt="<?php echo string_get_word('Select Device Category option');?>" <?php echo $_project_view_only;?>>
															<option value="0"><?php echo string_get_word('Select from the list');?></option>
															<?php foreach( $data_device_category as $_id=>$_data ){?>
															<option value="<?php echo $_id;?>" ><?php echo $_data['device_category_name'];?><?php echo string_get_word('system_white_space');?></option>
															<?php }?>							
														</select>
													</div>
												</td>
													<td>
														<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-t1 t-t2 t-t3">
															<select id="device_type" name="device_type" class="input-medium required" alt="<?php echo string_get_word('Select a Device Type');?>" >
																<option value="0"><?php echo string_get_word('Select from the list');?></option>
																<?php foreach( $data_device_type as $_id=>$_data ){?>
																<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['device_type'])?'selected':'' );?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
																<?php }?>
															</select>
															<p class="help-block"><?php echo string_get_word('');?></p>
														</div>
													</td>
												</tr>
												<tr>
													<td class="th-grey"><?php echo string_get_word('Type of Project');?><em class="error">*</em></td>
													<td class="th-grey"><?php echo string_get_word('Maintenance Release Type');?><em class="error">*</em></td>
												</tr>
												<tr>
													<td>
														<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
															<select id="project_type" name="project_type" class="input-medium required" alt="<?php echo string_get_word('Select a Project Type');?>" >
																<option value="0"><?php echo string_get_word('Select from the list');?></option>
																<?php foreach( $data_project_type as $_id=>$_data ){?>
																<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['project_type'])?'selected':'' );?>><?php echo $_data['project_type_name'];?><?php echo string_get_word('system_white_space');?></option>
																<?php }?>
															</select>
															<p class="help-block"><?php echo string_get_word('');?></p>
														</div>	
													</td>
													<td>
														<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-t1 t-t2 t-t3" id="p-release_type">
															<select id="release_type" name="release_type" class="input-medium required" alt="<?php echo string_get_word('Select Maintenance Release Type');?>" >
																<option value="Not Applicable"><?php echo string_get_word('Select from the list');?></option>
																<?php foreach( $data_mr_release_type as $_id=>$_data ){?>
																<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['release_type'])?'selected':'' );?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
																<?php }?>
															</select>
															<p class="help-block"><?php echo string_get_word('');?></p>
														</div>
													</td>													
												</tr>
												<tr>
													<td colspan="2" class="th-grey"><?php echo string_get_word('Project Details');?><em class="error">*</em></td>
												</tr>
												<tr>
													<td colspan ="2">
														<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3" style="width:100% !important;">
															<textarea name="details" id="details" class="input-medium required"  alt="<?php echo string_get_word('Please provide Project Details.');?>"><?php echo $data_project['details'];?></textarea>
															<p class="help-block"><?php echo string_get_word('');?></p>
														</div>
													</td>
												</tr>
											</tbody>
										</table>
									</div>
								</div>
								
								<!-- The left side stuff ends here new implementation Jan-18-2017 -->
								<div class="span7"><!-- RIGHT SIDE-->
									<table class="table table-condensed table-striped table-bordered" style='margin-left: -30px;'>
										<tr>
											<th style="width: 90px;" id="tutorial-brand"><?php echo string_get_word("Brand");?><em class="error">*</em></th>							
											<th style="width: 150px;"><?php echo string_get_word("Expected TA Date");?><em class="error">*</em></th>
											<th ><div class="control-group t-full t-full-do t-pt-vas t-pt-do t-sfn t-t1 t-t2 t-t3" style="margin-bottom: 0;"><?php echo string_get_word("APN");?><em class="error">*</em></div></th>
											<th style="width: 70px;text-align: center;">Brand Scope</th>
											<th style="width: 70px;text-align: center;">Brand Supported</th>	
										</tr>
										<?php foreach( $data_brands as $_id=>$_data ){
											if ($_data['enabled']==1 OR in_array($_id,(array)$data_project['brand'])) {?>
											<tr>
												<td><?php echo $_data['display_name'];?></td>
												<td>
													<div style="margin-bottom: 0px;" class="control-group t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
														<div class="input-append date" id="dp3-<?php echo $_id;?>" data-date="<?php echo date('Y-m-d');?>" data-date-format="yyyy-mm-dd">
															<input class="input-small<?php echo (in_array($_id,(array)$data_project['brand'])?' required':'' );?>" style="width:100px !important;" size="" type="text" name="ta_date-<?php echo $_id;?>" value="<?php echo in_array($_id,(array)$data_project['brand'])?$data_project['ta_date'][array_search($_id,$data_project['brand'])]:'';?>" id="ta_date-<?php echo $_id;?>" alt="<?php echo string_get_word('Set the expected TA date for '. $_data['display_name']);?>" <?php echo (in_array($_id,(array)$data_project['brand'])?'':'disabled' );?>/><span class="add-on"><i class="icon-th" id="tutorial-date"></i></span>
														</div>
													</div>
												</td>
												<td>
													<div style="margin-bottom: 0px;" class="control-group t-full t-full-do t-pt-vas t-pt-do t-sfn t-t1 t-t2 t-t3">
														<select id="apn-<?php echo $_id;?>" name="apn-<?php echo $_id;?>" class="input-medium<?php echo (in_array($_id,(array)$data_project['brand'])?' required':'' );?>" style="width:230px !important;" alt="<?php echo string_get_word('Select an APN for '. $_data['display_name']);?>" <?php echo (in_array($_id,(array)$data_project['brand'])?'':'disabled' );?>>
															<option value="0"><?php echo string_get_word('Select from the list');?></option>
															<?php foreach( $data_apn as $_apn_id=>$_apn_data ){?>
															<option value="<?php echo $_apn_id;?>" <?
															
															if (in_array($_id,(array)$data_project['brand'])) {
																if ($data_project['apn'][array_search($_id,$data_project['brand'])]==$_apn_id)
																	echo 'selected';
															}
															?>><?php echo $_apn_data['apn_name'];?><?php echo string_get_word('system_white_space');?></option>
															<?php }?>
														</select>
													</div>
												</td>
												<td style='text-align: center;'><label class="checkbox"><input id="brand-<?php echo $_id;?>" type="checkbox" value="<?php echo $_id;?>" <?php echo (in_array($_id,(array)$data_project['brand'])?'checked':'' );?>/></label>
												</td>
												<td style='text-align: center;'><label class="checkbox"><input id="brandSupported-<?php echo $_id;?>" type="checkbox" value="<?php echo $_id;?>" <?php echo (in_array($_id,(array)$data_project['brand'])?'checked':'' );?>/></label>
												</td>
											<?php } ?>
										<?php }?>	
									</table>
									<br>
									<div class="row">
										<h2><?php echo string_get_word('Stakeholders list');?></h2>
										<p id="tutorial-stakeholders"><?php echo string_get_word('Select the stakeholders for project from the list below.');?></p>
										<div class="stakeholders-table">
										<?php
										$_x = 0;
										#Each stakeholder
										foreach( $data_stakeholders as $_id=>$_item) {
										$_selected = ($_item['selected'])?'checked':'';
										$_class = '';
										$_required = $_item['preferences']['required']?'required ':'';
										$_exclude = $_item['preferences']['class']?$_item['preferences']['class']:'';
										?>
										<div class="row-fluid" id="stakeholders">
											<div id="stakeholder_div_<?php echo $_id;?>" class="span11 master <?php echo $_exclude;?>">
												<h3><?php echo $_item['label_name'];?> <em style="color:red;"><?php echo ($_required)?' *':'';?></em></h3>
												<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-condensed table-striped table-bordered" id="">
												<?php foreach( $data_users_stakeholders[ $_id ] as $_stakeholder_id => $_stakeholder ){
													if ($_stakeholder['enabled']==1) {
													?>
													<tr class="<?php echo ( ((int)$_stakeholder['vendor_id']>0 ) ? 'hide vendor-' . (int)$_stakeholder['vendor_id'] : '' );?>">
														<td width="5%" class=""><input type="radio" rel="Please select a <?php echo $_item['label_name'];?> from Stakeholders list." class="<?php echo $_required;?>" value="<?php echo $_stakeholder['user_id'];?>" id="" name="stakeholders_<?php echo $_stakeholder['stakeholder_id'];?>" /></td>
														<td width="20%" class="<?php echo $_class?>" id=""><?php echo $_stakeholder['company'];?></td>
														<td width="25%" class="<?php echo $_class?>" id=""><?php echo $_stakeholder['firstname'];?> <?php echo $_stakeholder['lastname'];?></td>
														<td width="30%" class="<?php echo $_class?>" id=""><?php echo $_stakeholder['email'];?></td>
													</tr>
													<?php
													}
												}#Ends users list#?>												
												</table>
											</div>
										</div>
										<div class="clear"></div>
										<?php /*End each stakeholder*/}?>
										</div>
									</div>
								</div><!-- RIGHT SIDE-->
							</div>
						</div>
					</div>
				</div>
			</form>
			<button type="button" class="validate" style="display:none;" id="hidden-submit"></button>
			<button type="button" style="display:none;" id="tutorial-draft"></button>
			</div>
			<div class="row-fluid">
				<div class="alert alert-info" style=""><em>* In case a Vendor, Platform, APN or any other value is not available for you to select or does not exist, feel free to send an email to <?php echo config_load('admin_email');?> for the new option to be added.</em></div>
			</div>
			<?php template_load( 'footer' ); ?>
			<script>
			$(document).ready(function(){

				$('#form-create').submit(function(e){
					//before submitting the form enable the fields which was disabled because of tier change or other dependent fields
					$('#release_type,#model_name,#device_type').removeAttr('disabled');
				});
				var _my_message = ''; //Holds the error message..
				/* Init details box with pretty editor*/
				$("#details").cleditor({
					'width': '100%', 
					'controls': "bold italic underline pastetext"
				});			
				/* Init some date fields */
				$( 'div[id^="dp3-"]' ).datepicker(  );
				/* Hide all rows not defined as master */	
				$("#content-list-wrapper table tr").not(".master").hide();
				$("#content-list-wrapper table tr td.master").click(function(){		
					$('.'+$(this).attr('rel')).toggle();
				});	
				/* enable TA Date and APN when a brand is selected */
				$('input[id^="brand-"]').change( function() {
					var _id = $(this).attr('id');
					var _idArr = _id.split("-");
					var _brand = _idArr[1];
					if ($(this).is(':checked')) {
						$("#ta_date-"+_brand).prop('disabled',false);
						$("#ta_date-"+_brand).addClass("required");
						$("#apn-"+_brand).prop('disabled',false);
						$("#apn-"+_brand).addClass("required");
						
						//auto check 'supported' 
						$("#brandSupported-"+_brand).attr('checked',true);
						
						//we make default selection based on selected brand
						//TELUS
						if (_brand=="TELUS") {
							$('#apn-TELUS').val("1");
						}
						//Koodo
						else if (_brand=="Koodo") {
							$('#apn-Koodo').val("2");
						}
						//PublicMobile
						else if (_brand=="PublicMobile") {
							$('#apn-PublicMobile').val("10");
						}
					}
					else {
						$("#ta_date-"+_brand).prop('disabled',true);
						$("#ta_date-"+_brand).removeClass("required");
					}
				});
				
				/* disable TA date and APN when a brand is not supported*/
				$('input[id^="brandSupported-"]').change( function() {
					var _id = $(this).attr('id');
					var _idArr = _id.split("-");
					var _brand = _idArr[1];
					
					if ($(this).is(':checked')) {
						/*enable APN*/
						$("#apn-"+_brand).prop('disabled',false);
						$("#apn-"+_brand).addClass("required");
						
						//we make default selection based on selected brand
						//TELUS
						if (_brand=="TELUS") {
							$('#apn-TELUS').val("1");
						}
						//Koodo
						else if (_brand=="Koodo") {
							$('#apn-Koodo').val("2");
						}
						//PublicMobile
						else if (_brand=="PublicMobile") {
							$('#apn-PublicMobile').val("10");
						}
					}
					else {
						$("#ta_date-"+_brand).prop('disabled',true);
						$("#ta_date-"+_brand).removeClass("required");
						$("#apn-"+_brand).prop('disabled',true);
						$("#apn-"+_brand).removeClass("required");
						$("#brand-"+_brand).attr('checked',false);
					}
				});
				
				/*Save Draft*/
				$('#tutorial-draft').click(function(e){
					var _brand_counter = 0;
					var _brandSupported_counter = 0;
					var _brandArr = '';
					var _brandSupportedArr = '';
					var _ta_dateArr = '';
					var _apnArr = '';
					//Brand Scope
					$('input[id^="brand-"]:checked').each(function() {
					
						/*format ta_date,brand for multibrand use*/
						_brandArr += $(this).val()+'::';
						_ta_dateArr += $('#ta_date-'+$(this).val()).val()+'::';
						
						_brand_counter++;
					});
					//Brand Supported
					$('input[id^="brandSupported-"]:checked').each(function() {
					
						/*format apn,brandSupported for multibrand use*/
						_brandSupportedArr += $(this).val()+'::';
						_apnArr += $('#apn-'+$(this).val()).val()+'::';
						
						_brandSupported_counter++;
					});
					_brandArr = _brandArr.substr(0,_brandArr.length-2);
					_brandSupportedArr = _brandSupportedArr.substr(0,_brandSupportedArr.length-2);
					_ta_dateArr = _ta_dateArr.substr(0,_ta_dateArr.length-2);
					_apnArr = _apnArr.substr(0,_apnArr.length-2);
					/*format apn, ta_date, brand fields */
					if (_brand_counter > 1 ) {
						$("#multibrand").val('YES');
					}
					else {
						$("#multibrand").val('NO');
					}
					$("#brand").val(_brandArr);
					$("#brandSupported").val(_brandSupportedArr);
					$("#ta_date").val(_ta_dateArr);
					$("#apn").val(_apnArr);
					
					//set details textarea value = cleditor data (Fix Firefox issue)
					$('textarea#details').val($(".cleditorMain iframe").contents().find('body').html());
					/*fix FF bug.  strip out text starting from "[if gte mso" to "-->"*/
					while ($('textarea#details').val().indexOf("<!--[if gte mso") > -1) {
						var start = $('textarea#details').val().indexOf("<!--[if gte mso");
						var end = $('textarea#details').val().indexOf("-->");
						
						var newString = $('textarea#details').val().substring(0,start)+$('textarea#details').val().substring(end+3);
						$('textarea#details').val(newString);
					}
					
					//remove newline characters
					var newString = $('textarea#details').val().replace(/(\r\n|\n|\r|<o:p><\/o:p>)/gm," ");
					$('textarea#details').val(newString);
					document.getElementById('form-create').submit();
				});
				/*Validate data*/
				$('.validate').click(function(e) { 
					e.preventDefault();
					var _selection=false;
					/**
					* Validate required fields only if no data is in the field and if the field is visible.
					*/
					//set details textarea value = cleditor data (Fix Firefox issue)
					$('textarea#details').val($(".cleditorMain iframe").contents().find('body').html());
					/*fix FF bug.  strip out text starting from "[if gte mso" to "-->"*/
					while ($('textarea#details').val().indexOf("<!--[if gte mso") > -1) {
						var start = $('textarea#details').val().indexOf("<!--[if gte mso");
						var end = $('textarea#details').val().indexOf("-->");
						
						var newString = $('textarea#details').val().substring(0,start)+$('textarea#details').val().substring(end+3);
						$('textarea#details').val(newString);
					}
					
					//remove newline characters
					var newString = $('textarea#details').val().replace(/(\r\n|\n|\r|<o:p><\/o:p>)/gm," ");
					$('textarea#details').val(newString);

					var radio_name = '';
					var last_radio_name = '';
					$(".required").each(function (i,obj) {
						//if this is a stakeholder, check if radio group is being selected
						radio_name = $(this).attr('name');
						if (radio_name.indexOf('stakeholders_') > -1 && radio_name != last_radio_name && $(this).parents('div:eq(0)').is(':visible')) {
							selected = $("input[name='"+radio_name+"']:checked");
							if (!$("input[name='"+radio_name+"']:checked").val()) {
								alert($(this).attr('rel'));
								_selection = true;
								return false;
							}
							last_radio_name = radio_name;
						}
						else {
							if( (( $(this).val() == '' || $(this).val() == 0 || $(this).val() == 'Not Applicable') && $(this).is(':visible')) || (($.trim($(this).val().replace(/<br>/g,'').replace(/&nbsp;/g,'').replace(/<div>/g,'').replace(/<\/div>/g,'').replace(/ /g,'').replace(/<p>/g,'').replace(/<\/p>/g,'').replace(/<P>/g,'').replace(/<\/P>/g,'')) =='') && $(this).attr('id') == 'details') )
							{	
								if( typeof $(this).attr('disabled') == typeof undefined){				
									alert( $(this).attr('alt') );
									$(this).focus();											
									_selection = true;							
									//_my_message += '<li>' + $(this).attr('alt') + '</li>';
									return false;
								}
							}
						}
					});
					/*check if at least one brand is being selected*/
					if (!_selection) {
						var _brand_counter = 0;
						var _brandSupported_counter = 0;
						var _brandArr = '';
						var _brandSupportedArr = '';
						var _ta_dateArr = '';
						var _apnArr = '';
						var _ta_date = '';
						//Brand Scope
						$('input[id^="brand-"]:checked').each(function() {
						
							/*format apn,ta_date,brand for multibrand use*/
							_brandArr += $(this).val()+'::';
							_ta_dateArr += $('#ta_date-'+$(this).val()).val()+'::';
							
							_brand_counter++;
							
							/*check if TA date is in proper format yyyy-mm-dd*/
							_ta_date = $('#ta_date-'+$(this).val()).val();
							if (!_ta_date.match(/^(19|20)\d\d[- \/.](0[1-9]|1[012])[- \/.](0[1-9]|[12][0-9]|3[01])$/))
							{
								alert("Please enter TA Date in yyyy-mm-dd format");
								$('#ta_date-'+$(this).val()).focus();
								_selection = true;
								return false;
							}
						});
						//Brand Supported
						$('input[id^="brandSupported-"]:checked').each(function() {
							/*format apn ,brandSupported for multibrand use*/
							_brandSupportedArr += $(this).val()+'::';
							_apnArr += $('#apn-'+$(this).val()).val()+'::';
							
							_brandSupported_counter++;
						});
						_brandArr = _brandArr.substr(0,_brandArr.length-2);
						_brandSupportedArr = _brandSupportedArr.substr(0,_brandSupportedArr.length-2);
						_ta_dateArr = _ta_dateArr.substr(0,_ta_dateArr.length-2);
						_apnArr = _apnArr.substr(0,_apnArr.length-2);
						if (_brand_counter < 1) {
							alert("Please select one or more Brand Scope");
							return false;
						}
						else {
							/*format apn, ta_date, brand fields */
							if (_brand_counter > 1) {
								$("#multibrand").val('YES');	
							}
							else {
								$("#multibrand").val('NO');
							}
							
							$("#brand").val(_brandArr);
							$("#brandSupported").val(_brandSupportedArr);
							$("#ta_date").val(_ta_dateArr);
							$("#apn").val(_apnArr);
						}
					}
					
					/**/
					if( !_selection )
					{
						$('#<?php echo _Q_VAR_TASK;?>').val('submit');
						$('#<?php echo _Q_VAR_ACTION;?>').val('save');
						$('#form-create').submit();
					}else{
						//bootbox.alert( '<?php echo string_get_word('<div class="alert alert-error"><h4 class="">Please fix the following issues</h4></div>');?><br /><ol>' + _my_message + '</ol>', "<?php echo string_get_word('Ok');?>" );
					}
					return false;					
				});
				/*When changing a tier we show/hide fields*/
				$('#tier').change(function( e ) {
					//remove disbaled attribute form all the summary fields
					$("#tabs-summary div.control-group").find('input, select, button').removeAttr('disabled');
					//$("#stakeholders div").show();
					if( $(this).val() < 1 )
					{
					
					}
					else
					{
						var _selected = $.trim( 't-' + $(this).find("option:selected").text().toLowerCase() );
						$("#tabs-summary div.control-group").not("."+_selected).find('input, select, button').attr('disabled', 'true');
						$("#tabs-summary div.control-group").not("."+_selected).find('select').attr('value', 'Not Applicable');
						//$("#stakeholders div").not("."+_selected).hide();
					}
					/**
					* Get vendors based on tier selection, notice we need the api key in the headers for the REST request
					*/
					$.ajax({
						url: "<?php echo http_get_link( 'webservice', array('vendors'), '', 'permalink' );?>/pc," + $(this).val(),
						type: 'GET',
						dataType: 'json',
						success: function( data ) { 
							var options = '<option value="0"><?php echo string_get_word('Select from the list');?></option>';
							$.each(data, function(i,item){
								options += '<option value="' + item.vendor_id + '">' + item.vendor_name + '</option>';
							});	
							$("#vendor").html(options);
						},
						error: function() {  },  
						statusCode: {
							401: function() {
								alert("Could not authenticate, please check your API Key.");
							}
						},
						beforeSend: setHeader
					});	
					/**
					* Get platforms based on tier selection, notice we need the api key in the headers for the REST request
					*/
					$.ajax({
						url: "<?php echo http_get_link( 'webservice', array('platforms'), '', 'permalink' );?>/pc," + $(this).val(),
						type: 'GET',
						dataType: 'json',
						success: function( data ) { 
							var options = '<option value="0"><?php echo string_get_word('Select from the list');?></option>';
							$.each(data, function(i,item){
								options += '<option value="' + item.app_platform_id + '">' + item.app_platform_name + '</option>';
							});	
							$("#platform").html(options);
						},
						error: function() {  },  
						statusCode: {
							401: function() {
								alert("Could not authenticate, please check your API Key.");
							}
						},
						beforeSend: setHeader
					});	
					/**
					* Get project types based on tier selection, notice we need the api key in the headers for the REST request
					*/
					$.ajax({
						url: "<?php echo http_get_link( 'webservice', array('projecttypes'), '', 'permalink' );?>/pc," + $(this).val(),
						type: 'GET',
						dataType: 'json',
						success: function( data ) { 
							var options = '<option value="0"><?php echo string_get_word('Select from the list');?></option>';
							$.each(data, function(i,item){
								options += '<option value="' + item.id + '">' + item.name + '</option>';
							});	
							$('#consumer').trigger('change');
							$("#project_type").html(options);
							$('#project_type').trigger('change');
						},
						error: function() {  },  
						statusCode: {
							401: function() {
								alert("Could not authenticate, please check your API Key.");
							}
						},
						beforeSend: setHeader
					});		
				});
				/*When changing porject type*/
				$('#project_type').change(function( e ) {
					if( $(this).val() < 1 )
					{
						
					}else{
						if( $(this).val() == 1 )
						{
								$('#release_type').attr('disabled',true);
								$('#release_type').val('Not Applicable');				
						}else{
							$('#release_type').removeAttr('disabled');
						}
					}
				});

				/*When changing a device category we show/hide fields*/
				$('#device_category').change(function( e ) {
					//remove show/hide stakeholder groups
					$("#stakeholders div").show();
					if( $(this).val() < 1 )
					{
					
					}
					else
					{
						var _selected = $.trim( 'dc-' + $(this).find("option:selected").text().toLowerCase() );
						$("#stakeholders div").not("."+_selected).hide();
					}
					
					//if user selected "Module", then auto-select "Module" for Device Type
					if ($(this).val()=="2") {
						$('#device_type').val('Module');
					}
				});
				/**
				*
				*/
				$('#vendor').change(function( e ) {					
					$("#stakeholders div.dynamic-hide table tr").show();
					$("#stakeholders div.dynamic-hide table tr").not(".vendor-" + $(this).val()).hide();
				});
				/**/	
				function setHeader(xhr) {
					xhr.setRequestHeader('X-Api-Key', '<?php echo config_load('ws_api_key');?>');
				}
				<?php if( (int)$data_project['tier']>0 ){?>
				$('#tier').trigger('change');
				<?php }?>
				$('#consumer').trigger('change');
			});
			// 	FIXED BUTTONS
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
					target: $('#tutorial-draft'), 
					title: 'Save draft document', 
					content: 'You can save a draft of the project charter and finish it later.This is great when you do not have all the information of the project.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-save'),
					title: 'Save the Project Charter',
					content: 'You may click on this button when all the information is complete.You need all the fields marked with a red star with information to be able to save the project charter.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-tabs'), 
					title: 'Project Tabs', 
					content: 'Once the project charter is submitted, more tabs will be available in this section.Some examples are "Device Specification", "TRP".',
					my: 'left top',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('.tutorial-tier'), 
					title: 'Tier selection', 
					content: 'Depending on the selected Tier, some fields will be hidden as the information is not required. Also, the list of Stakeholders will change depending on the selection.',
					my: 'left bottom',
					at: 'right top',
					css: 'bootstrap',
				},
				{ 
					target: $('.tutorial-model'),
					title: 'Fields', 
					content: 'All fields with a red star are mandatory. You will need to input all the information before clicking on the "Submit" button.',
					my: 'left bottom',
					at: 'right top',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-brand'), 
					title: 'Brands', 
					content: 'Select one or more brands.  Expected TA Date and APN will be enabled once the brand is being selected.',
					my: 'bottom left',
					at: 'left top',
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
					target: $('#tutorial-stakeholders'), 
					title: 'List of Stakeholders', 
					content: 'This is the list of Stakeholders for the project, it will change depending on the Tier you have previously selected.',
					my: 'right top',
					at: 'left bottom',
					css: 'bootstrap',
				}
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
<script src="/pc/javascript/modal.js"></script>
<script src="/pc/javascript/validations/addProjectValidator.js"></script>
<script>
	function handleFormValidation(isDraftMode = false) {
		if(isDraftMode) {
			document.querySelector(`input[name="draft-mode"]`).value = "YES";
		}
		const {isValid, errors} = window.AddProjectValidator.validate(isDraftMode);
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

		const buttonID = isDraftMode? 'tutorial-draft' : 'hidden-submit';
		document.getElementById(buttonID).click();
	}
</script>