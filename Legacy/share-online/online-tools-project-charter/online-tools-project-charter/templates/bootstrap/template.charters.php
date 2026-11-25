<?php
/**
* @version $Id: template.charters.php 472 2023-03-16 19:30:20Z x119808 $
* @package Project Charter
* @subpackage	Templates
*/
global $hiddens,$Session,$message,$preferences,$data_project,$data_tabs,$data_categories_items,$data_auto_log_items,$data_auto_pcv_items,$data_device_family,$data_acc_items,$data_negative_log_items,$data_negative_test_items;
global $data_stakeholders,$data_vendor,$data_msa,$data_nda,$data_consumer,$data_project_type,$data_platform,$data_apn,$data_tier;
global $data_cr,$data_device_category,$data_device_type,$data_brands,$data_mr_release_type,$data_releases;
global $data_users_stakeholders;
global $data_history,$data_ic_approval_bands,$data_lte_bands_items,$data_nr_bands_items,$data_ca_combos,$data_endc_combos,$data_endc_roam_combos,$data_saDL_combos;
$_current_user_info = $Session->user;
$_current_user_name = $_current_user_info['U_FULL_NAME'];

include_once('class.storage.php');
$storage = new Storage();
#
#get project's DL user_id
$where_clause = ["query" => "l.label_id=?", "queryParams" => [6], "queryParamsType" => "i"];
$dl_info = app_stakeholders_data($data_project['project_id'],$where_clause);
$project_dl = $dl_info[6]['user_id'];
#
template_javascript_load( array( _JS_FILE_CLEDITOR ) );
template_css_load( array( 'jquery.cleditor.css' ),_JS_FILE_CLEDITOR );
template_javascript_load( array( _JS_FILE_JQUERY_QTIPS ) );
template_css_load( array( 'jquery.qtip.min.css' ),_JS_FILE_JQUERY_QTIPS );	
#
template_load( 'header' );	

#Clean up
$_is_closed = null;
$data_vendor = null;
$data_platform = null;
$data_project_type = null;
#
$_selected_tab = 0;
$_y=0;
#user global permissions
$_user_global_permissions = app_global_user_permissions((int)$Session->user['U_USER_ID']);
# Tab permissions per group
$_user_tab_permission = app_tabs_user_permission( (int)$Session->user['U_USER_ID'] );
$_audit_permissions = $_user_global_permissions['projects']['audit_data']; //holds the audit permissions RW or RO
$_can_see_audit = ($_audit_permissions == 'RW' || $_audit_permissions == 'RO') ? true : false;
$_summary_read_only = $_user_tab_permission[ 'Summary' ]['mode'];
$_project_view_only = ( $_summary_read_only === 'RO' OR $data_project['view_only']) ? 'readonly ' : '';
$_project_details_write = $_user_tab_permission[ 'Project Details' ]['mode'];
//$_asbuilt_project_write = $_user_tab_permission[ 'Asbuilt Project' ]['mode'];
$_model_number_write = $_user_tab_permission[ 'Model Number' ]['mode'];
$_last_workflow_stage = 8;
$_actual_stage = app_tabs_permission( null, null, true);
$_actual_stage = $_user_tab_permission[ array_pop( $_actual_stage[ (int)$data_project['workflow'] ] ) ]['mode'];
$_actual_stage = empty( $_actual_stage ) ? $_summary_read_only : $_actual_stage;
/**/
$_button_init_draft = $_button_init_submit = 'true';
$_button_init_draft = ($_actual_stage==='RO')?'true':'false';
if ( $_actual_stage==='RO' 
			/*|| ( (int)$data_project['percentage_completion'] < (int)config_load('project_pct_submit') ) 
					&& ( (int)$data_project['workflow'] != 1 && (int)$data_project['workflow'] != 2 ) */
	)
{
	$_button_init_submit = 'true';
}else{
	$_button_init_submit = 'false';	
}
/**
* Is locked? should be read only!
*/
if(( (bool)$data_project['locked'] && ($data_project['status_name'] == 'CLOSED' OR  $data_project['status_name'] == 'CANCELLED')) OR (bool)$data_project['view_only'])
{
	$_is_closed = true;
}

?>
<!--scroll to top button START-->
<a href="#" id="scroll" style="display: none;"><span></span></a>
<!--scroll to top button END-->
			<div id='spin'>
				<div id="loading-spinner"><p>Loading Data...</p></div>
			</div>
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
					<li><?php echo string_get_word('Project Charter');?> <span class="divider">/</span></li>			
					<li><?php echo $data_project['project_name']?></li>
				</ul>
			</div>
			<div class="">
				<div class='alert alert-success' id="attachmentForm_wrapper" style="left: 40%;top: 40%;z-index:100; position: fixed;padding: 20px;border-width: 3px; display: none;">
					<button type="button" class="close attachment_IE_prompt_close" style="padding-right: 20px;padding-bottom: 20px;">&times;</button><br/>
					<form id="attachmentform" method="post" enctype="multipart/form-data" action='ajaxattachment.php'>
						Please click on browse button to choose a file
						<input type="hidden" id="attachment_project_id" name="attachment_project_id" value="<?php echo (int)$data_project['project_id'];?>" />
						<input type="hidden" id="attachment_item_id" name="attachment_item_id" value="" />
						<input type="hidden" id="attachment_category_id" name="attachment_category_id" value="" />						
						<input type='hidden' id='base_url' name='base_url' value='<?php echo http_site_url(false,false);?>' />
						<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
						<div id='file_button_wrapper' style=''>
							<span id="attachment_area">
								<input type="file" name="attachment" id="attachment" />
								<input type="hidden" id="attachment_temp_field_id" />
							</span>
						</div>
						<div class='clear'></div>
					</form>
				</div>
				<div class='alert alert-success' id="lte_band_excel_wrapper" style="width: 50%;left: 25%;top: 40%;z-index:100; position: fixed;padding: 20px;border-width: 3px; display: none;">
					<!-- The fileupload-buttonbar contains buttons to add/delete files and start/cancel the upload -->
					<form id="fileupload_lte_band" action="<?php echo http_get_link( 'parser', array('do'=>'upload_lte_band_excel') );?>" method="POST" enctype="multipart/form-data" class="form-inline">	
						<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
						<div class="row-fluid fileupload-buttonbar">
							<div class="" id="fixed-buttons" style="display: block;">
								<input type="hidden" id="lte_band_excel_item_id" name="lte_band_excel_item_id" value="" />
								<div class="">
										<!-- The fileinput-button span is used to style the file input field as button -->
										<span class="btn btn-primary fileinput-button">
												<i class="icon-download-alt icon-white"></i>
												<span><?php echo string_get_word('Upload Excel File');?></span>
												<input type="file" name="files" id="lte_band_excel_upload_btn">
										</span>							
								</div>
							</div>
							<!-- The global progress information -->
							<div class="span12 fileupload-progress fade">
									<!-- The global progress bar -->
									<div class="progress progress-success progress-striped active" role="progressbar" aria-valuemin="0" aria-valuemax="100">
											<div class="bar" style="width:0%;"></div>
									</div>
									<!-- The extended global progress information -->
									<div class="progress-extended" >&nbsp;</div>
							</div>
						</div>			
						<!-- The table listing the results from the excel file -->
						<div class="" style="display: none;">
							<h3><?php echo string_get_word('File Preview');?></h3>
							<p class="files"><?php echo string_get_word('Uploaded file: ');?></p>
						</div>
						<div id='lte_band_excel_table_review' style="display: none;">
						</div>
					</form>		
				</div>
				<!--download excel LTE band table form-->
				<form id='excel_download_form_lte_band' method='post' action="<?php echo http_get_link('export',array('do'=>'save','export_type'=>'excel','export_module'=>'lte_bands_json'));?>">
					<input type='hidden' name='lte_bands_json' value='' id='excel_download_form-lte_band_json' />
				</form>
				
				<div class='alert alert-success' id="nr_band_excel_wrapper" style="width: 50%;left: 25%;top: 40%;z-index:100; position: fixed;padding: 20px;border-width: 3px; display: none;">
					<!-- The fileupload-buttonbar contains buttons to add/delete files and start/cancel the upload -->
					<form id="fileupload_nr_band" action="<?php echo http_get_link( 'parser', array('do'=>'upload_nr_band_excel') );?>" method="POST" enctype="multipart/form-data" class="form-inline">	
						<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
						<div class="row-fluid fileupload-buttonbar">
							<div class="" id="fixed-buttons" style="display: block;">
								<input type="hidden" id="nr_band_excel_item_id" name="nr_band_excel_item_id" value="" />
								<div class="">
										<!-- The fileinput-button span is used to style the file input field as button -->
										<span class="btn btn-primary fileinput-button" >
												<i class="icon-download-alt icon-white"></i>
												<span><?php echo string_get_word('Upload Excel File');?></span>
												<input type="file" name="files" id="nr_band_excel_upload_btn">
										</span>							
								</div>
							</div>
							<!-- The global progress information -->
							<div class="span12 fileupload-progress fade">
									<!-- The global progress bar -->
									<div class="progress progress-success progress-striped active" role="progressbar" aria-valuemin="0" aria-valuemax="100">
											<div class="bar" style="width:0%;"></div>
									</div>
									<!-- The extended global progress information -->
									<div class="progress-extended" >&nbsp;</div>
							</div>
						</div>			
						<!-- The table listing the results from the excel file -->
						<div class="" style="display: none;">
							<h3><?php echo string_get_word('File Preview');?></h3>
							<p class="files"><?php echo string_get_word('Uploaded file: ');?></p>
						</div>
						<div id='nr_band_excel_table_review' style="display: none;">
						</div>
					</form>		
				</div>
				<!--download excel NR band table form-->
				<form id='excel_download_form_nr_band' method='post' action="<?php echo http_get_link('export',array('do'=>'save','export_type'=>'excel','export_module'=>'nr_bands_json'));?>">
					<input type='hidden' name='nr_bands_json' value='' id='excel_download_form-nr_band_json' />
				</form>
				
				<div class='alert alert-success' id="ca_excel_wrapper" style="width: 50%;left: 25%;top: 40%;z-index:100; position: fixed;padding: 20px;border-width: 3px; display: none;">
					<!-- The fileupload-buttonbar contains buttons to add/delete files and start/cancel the upload -->
					<form id="fileupload" action="<?php echo http_get_link( 'parser', array('do'=>'upload_ca_excel') );?>" method="POST" enctype="multipart/form-data" class="form-inline">		
						<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
						<div class="row-fluid fileupload-buttonbar">
							<div class="" id="fixed-buttons" style="display: block;">
								<input type="hidden" id="ca_excel_item_id" name="ca_excel_item_id" value="" />
								<div class="">
										<!-- The fileinput-button span is used to style the file input field as button -->
										<span class="btn btn-primary fileinput-button">
												<i class="icon-download-alt icon-white"></i>
												<span><?php echo string_get_word('Upload Excel File');?></span>
												<input type="file" name="files" id="ca_excel_upload_btn">
										</span>							
								</div>
							</div>
							<!-- The global progress information -->
							<div class="span12 fileupload-progress fade">
									<!-- The global progress bar -->
									<div class="progress progress-success progress-striped active" role="progressbar" aria-valuemin="0" aria-valuemax="100">
											<div class="bar" style="width:0%;"></div>
									</div>
									<!-- The extended global progress information -->
									<div class="progress-extended" >&nbsp;</div>
							</div>
						</div>			
						<!-- The table listing the results from the excel file -->
						<div class="" style="display: none;">
							<h3><?php echo string_get_word('File Preview');?></h3>
							<p class="files"><?php echo string_get_word('Uploaded file: ');?></p>
						</div>
						<div id='ca_excel_table_review' style="display: none;">
						</div>
					</form>		
				</div>
				<!--download excel CA table form-->
				<form id='excel_download_form' method='post' action="<?php echo http_get_link('export',array('do'=>'save','export_type'=>'excel','export_module'=>'ca_json'));?>">
					<input type='hidden' name='ca_json' value='' id='excel_download_form-ca_json' />
				</form>
				
				<div class='alert alert-success' id="endc_excel_wrapper" style="width: 50%;left: 25%;top: 40%;z-index:100; position: fixed;padding: 20px;border-width: 3px; display: none;">
					<!-- The fileupload-buttonbar contains buttons to add/delete files and start/cancel the upload -->
					<form id="fileupload_endc" action="<?php echo http_get_link( 'parser', array('do'=>'upload_endc_excel') );?>" method="POST" enctype="multipart/form-data" class="form-inline">	
						<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
						<div class="row-fluid fileupload-buttonbar">
							<div class="" id="fixed-buttons" style="display: block;">
								<input type="hidden" id="endc_excel_item_id" name="endc_excel_item_id" value="" />
								<div class="">
										<!-- The fileinput-button span is used to style the file input field as button -->
										<span class="btn btn-primary fileinput-button">
												<i class="icon-download-alt icon-white"></i>
												<span><?php echo string_get_word('Upload Excel File');?></span>
												<input type="file" name="files" id="endc_excel_upload_btn">
										</span>							
								</div>
							</div>
							<!-- The global progress information -->
							<div class="span12 fileupload-progress fade">
									<!-- The global progress bar -->
									<div class="progress progress-success progress-striped active" role="progressbar" aria-valuemin="0" aria-valuemax="100">
											<div class="bar" style="width:0%;"></div>
									</div>
									<!-- The extended global progress information -->
									<div class="progress-extended" >&nbsp;</div>
							</div>
						</div>			
						<!-- The table listing the results from the excel file -->
						<div class="" style="display: none;">
							<h3><?php echo string_get_word('File Preview');?></h3>
							<p class="files"><?php echo string_get_word('Uploaded file: ');?></p>
						</div>
						<div id='endc_excel_table_review' style="display: none;">
						</div>
						<div id='saDL_excel_table_review' style="display: none;">
						</div>
					</form>		
				</div>
				<!--download excel ENDC table form-->
				<form id='excel_download_form_endc' method='post' action="<?php echo http_get_link('export',array('do'=>'save','export_type'=>'excel','export_module'=>'endc_json'));?>">
					<input type='hidden' name='endc_json' value='' id='excel_download_form-endc_json' />
				</form>
				<!--download excel saDL table form-->
				<form id='excel_download_form_saDL' method='post' action="<?php echo http_get_link('export',array('do'=>'save','export_type'=>'excel','export_module'=>'sa_json'));?>">
					<input type='hidden' name='sa_json' value='' id='excel_download_form-sa_json' />
				</form>
				
				<!--image form-->
				<div class='alert alert-success' id="imageForm_wrapper" style="left: 40%;top: 40%;z-index:100; position: fixed;padding: 20px;border-width: 3px; display: none;">
					<button type="button" class="close image_IE_prompt_close" style="padding-right: 20px;padding-bottom: 20px;">&times;</button><br/>
					<form id="imageform" method="post" enctype="multipart/form-data" action='ajaximage.php'>
						<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
						<input type="hidden" name="imageForm_item_id" id="imageForm_item_id" value="" />
						<input type="hidden" name="imageForm_project_id" value="<?php echo $data_project['project_id'];?>" />
						Please click on browse button to choose a file
						<input type='hidden' id='base_url' name='base_url' value='<?php echo http_site_url(false,false);?>' />
						<div id='file_button_wrapper' style=''>
							<span id="photoimg_area">
								<input type="file" name="photoimg" id="photoimg" />
								<input type="hidden" id="photoimg_temp_field_id" />
							</span>
						</div>
						<div class='clear'></div>
					</form>
				</div>
			<form class="form-inline" name="form-create" id="form-create" action="<?php echo http_get_link('charters',array());?>" method="post">
				<?php echo html_input_hiddens( array( _Q_VAR_ID=>(int)$data_project['project_id'] ) );?>
				<?php echo html_input_hiddens( array(_Q_VAR_ACTION=>'save') );?>
				<?php echo html_input_hiddens( array(_Q_VAR_TASK=>'') );?>
				<?php echo html_input_hiddens( $hiddens );?>
				<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
				<div class="row-fluid">
					<div class="subnav" id="fixed-buttons">
						<div class="span8">
							<?php
							/**
							* Show edit button if this is view_only mode
							*/
							?>
							<?php if( (bool)$data_project['view_only']) { ?>
							<button class="btn btn-primary" name="edit" id="button-edit" type="button" value="submit"><i class="icon-edit icon-white"></i> <?php echo string_get_word('Edit');?> </button>							
							<?php } else {?>
								<?php if ($data_project['draft']){?>
								<button class="btn btn-primary" name="button-save" id="tutorial-save" type="submit" value="save"><i class="icon-edit icon-white"></i> <?php echo string_get_word('Save Draft');?> </button>
								<?php } ?>				
							
								<?php if ( !$_is_closed ){?>
								<button class="btn btn-primary" name="button-save" id="tutorial-submit" type="button" value="submit" onclick="handleFormValidation('SAVE_EXIT')"><i class="icon-envelope icon-white"></i> <?php echo ( ((int)$data_project['workflow'] === 4 /*Scope Matrix*/)?string_get_word('Save'):string_get_word('Save and Exit') );?> </button>
								<button class="btn btn-primary" name="button-save-continue" id="tutorial-submit-continue" type="button" value="submit" onclick="handleFormValidation('SAVE_CONTINUE')"><i class="icon-repeat icon-white"></i> <?php echo ( ((int)$data_project['workflow'] === 4 /*Scope Matrix*/)?string_get_word('Save'):string_get_word('Save and Continue') );?> </button>
								<button type="button" class="validate" style="display:none;" id="hidden-submit"></button>
								<?php if ($data_project['release_type'] =='SMR') { ?>
								<button class="btn btn-success button-pcv-batch" name="button-pcv-batch" id="" type="submit" value="submit"><i class="icon-ok icon-white"></i> <?php echo string_get_word('Clone PC-V Verification');?> </button>
								<?php }?>
								
								<?php } ?>
								<?php 
								if( (bool)$preferences['group_preferences']['projects']['follow_ups'] && (int)$data_project['workflow'] > 4 /*Scope Matrix or later*/ ){
								?>
								<button class="btn" name="button-follow-up" id="button-follow-up" href="#" type="button" value="submit"><i class="icon-flag"></i> <?php echo string_get_word('Follow Up');?> </button>
								<?php }?>
							
								<?php 
								/**
								* Just show the close project button if the user has access to it AND if the project in the last stage of the workflow AND if this is edit mode instead of 'view_only' mode
								*/
								?>
								<?php if( ((bool)$preferences['group_preferences']['projects']['close'] OR $Session->user['U_USER_ID']==$project_dl) && (int)$data_project['workflow'] === $_last_workflow_stage && !(bool)$data_project['locked'] && !(bool)$data_project['view_only']){?>
								<button class="btn button-close" name="button-close" id="button-close" type="submit" value="close"<?php echo ( ( (int)$data_project['percentage_completion'] < (int)config_load('project_pct_submit')) ? ' disabled="true"' : '' );?> ><i class="icon-folder-close"></i> <?php echo string_get_word('Close Project');?> </button>
								<?php }?>	
							<?php }?>
						</div>
						<div class="span2">
							<!-- AUDIT LEGENDS INFO STARTS -->
							<button type="button" class="btn" data-toggle="modal" data-target="#audit_legend-exampleModal">
								<?php echo string_get_word('Legends For Audit Data');?>
							</button>
							
							<!-- Modal -->
							<div class="modal fade" id="audit_legend-exampleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
								<div class="modal-dialog" role="document">
									<div class="modal-content">
										<div class="modal-header">
											<h5 class="modal-title" id="exampleModalLabel">Legends For Audit Data</h5>
											<button type="button" class="close" data-dismiss="modal" aria-label="Close">
												<span aria-hidden="true">&times;</span>
											</button>
										</div>
										<div class="modal-body">
											<p class="">
												<a class="btn btn-success btn-mini">
													<i class="icon-ok-sign icon-white"></i>
												</a>
												&nbsp;&nbsp;&nbsp;<label ><?php echo string_get_word('Audit Passed.');?></label>
											</p>
											<p class="">
												<a class="btn btn-success btn-mini">
													<i class="icon-comment icon-white"></i>
												</a>
												&nbsp;&nbsp;&nbsp;<label ><?php echo string_get_word('Audit Passed with comment.');?></label>
											</p>
											<p class="">
												<a class="btn btn-danger btn-mini ">
													<i class="icon-remove-sign icon-white"></i>
												</a>
												&nbsp;&nbsp;&nbsp;<label ><?php echo string_get_word('Audit Failed.');?></label>
											</p>
											<p class="">
												<a class="btn btn-warning btn-mini">
													<i class="icon-ok-sign icon-white"></i>
												</a>
												&nbsp;&nbsp;&nbsp;<label ><?php echo string_get_word('Field data has been modified after audit.');?></label>
											</p>
											<p class="">
												<a class="btn btn-danger btn-mini">
													<i class="icon-white icon-info-sign-custom i-custom-class"></i>
												</a>
												&nbsp;<label ><?php echo string_get_word('Field data has been modified after audit was failed.');?></label>
											</p>
										</div>
										<div class="modal-footer">
											<button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
										</div>
									</div>
								</div>
							</div>
							<!-- AUDIT LEGENDS INFO ENDS -->
						</div>
						<div class="span2" style="margin-top:6px;margin-bottom:-15px !important;padding-bottom:-5px !important;">
							<div class="progress progress-success" style="margin-bottom:0 !important;width:100%" id="pct_progress">
								<div id="pct_number_bar" class="bar" style="width: <?php echo $data_project['percentage_completion'] ?>%;"><span id="pct_number"><?php echo $data_project['percentage_completion'] ?></span>%</div>
							</div>
						</div>
					</div>
				</div>
				<div class="clear"><br /></div>
				<!-- PROJECT INFO -->
				<div id="blue_status_bar" class="alert alert-info" >
					<div class="row">
						<div class="span3">
							<span class=""><strong><?php echo string_get_word('Project Name');?>:</strong> <?php echo $data_project['project_name']; ?></span>
						</div>
						<div class="span3">
							<span class=""><strong><?php echo string_get_word('Status');?>:</strong> <?php echo $data_project['status_name']; ?></span>
						</div>
						<div class="span3">
							<span class=""><strong><?php echo string_get_word('Tier');?>:</strong> <?php echo $data_project['tier_name']; ?></span>
						</div>
						<div class="span3">
							<span class=""><strong><?php echo string_get_word('Release');?>:</strong> <?php echo (($data_project['project_type']==1)?'LAUNCH':$data_releases[$data_project['release_id']]['release_name']); ?></span>
						</div>
					</div>
				</div>
				<!-- END PROJECT INFO -->

				<div class="tabbable"> <!-- Only required for left/right tabs -->
					<ul id="project-tabs" class="nav nav-tabs">
						<li class="active"><a href="#tabs-summary" data-toggle="tab" id="tutorial-tabs" rel="<?php echo app_tabs_bits( 'Summary' );?><?php echo $_summary_read_only ?>"><?php echo string_get_word('Summary');?></a></li>
						<?php foreach( $data_tabs as $_data => $_item ){
						/**
						* Check the stage and if the user has permission to see the tab
						*/
						if( !app_tabs_permission( $_item,(int)$data_project['workflow'] ) || $_user_tab_permission[ $_item ]['mode'] === 'HIDE' ) continue;
						?>
						<li><a href="#tabs-<?php echo $_data;?>" data-toggle="tab" rel="<?php echo app_tabs_bits( $_item );?><?php echo ( $_user_tab_permission[ $_item ]['mode']==='RO'?' RO':' RW' ) ?>"><?php echo string_get_word($_item);?></a></li>
						<?php }?>
						<?php 
						/* Can we display the PC-V table tab?*/
						if( $preferences['group_preferences']['projects']['pc_v'] ){
						?>
						<li><a href="#tabs-pc_v" data-toggle="tab" rel="RO"><?php echo string_get_word('PC-V');?></a></li>
						<?php }?>
						<?php 
						/* Can we display the LTE bands table tab?*/
						if( $preferences['group_preferences']['projects']['show_lte_bands_table'] ){
						?>
						<li><a href="#tabs-lte_bands_table" data-toggle="tab" rel="RO"><?php echo string_get_word('LTE Bands Information');?></a></li>
						<li><a href="#tabs-nr_bands_table" data-toggle="tab" rel="RO"><?php echo string_get_word('5G-NSA Bands Information');?></a></li>
						<li><a href="#tabs-nr_roam_bands_table" data-toggle="tab" rel="RO"><?php echo string_get_word('5G-NSA Roaming Bands Information');?></a></li>
						<li><a href="#tabs-saDL_bands_table" data-toggle="tab" rel="RO"><?php echo string_get_word('5G-SA Bands Information');?></a></li>
						<?php }?>
						<li><a href="#tabs-acc" data-toggle="tab" rel="RO"><?php echo string_get_word('ACC');?></a></li>
						<?php 
						/* Can we display the Device Family table tab?*/
						if( $preferences['group_preferences']['projects']['show_device_family'] AND isset($data_device_family['family_projects']) AND count($data_device_family['family_projects']) > 1){
						?>
						<li><a href="#tabs-device_family_table" data-toggle="tab" rel="RO"><?php echo string_get_word('Device Family');?></a></li>
						<?php }?>
						<?php 
						/* Can we display the History tab?*/
						if( $preferences['group_preferences']['projects']['show_history'] ){
						?>
						<li><a href="#tabs-history" data-toggle="tab" rel="RO"><?php echo string_get_word('History');?></a></li>
						<?php }?>
					</ul>
                    <div class="tab-content">
                        <div class="tab-pane active" id="tabs-summary">
                            <div class="row-fluid">
                                <div class="span5">
                                    <div class="span11"><!-- LEFT SIDE-->
                                    <!-- Hidden input to store item id's for pcv updates -->
                                    <input type = 'hidden' id = 'pcv_updates' name ='pcv_updates'>
                                        <table class="table table-condensed table-striped table-bordered">
                                            <tbody>
											<tr>
												<td class="th-grey"><?php echo string_get_word('Consumer/M2M');?><em class="error">*</em></td>
												<td class="th-grey"><?php echo string_get_word('Processing Type');?><em class="error">*</em></td>
											</tr>
											<tr>
												<td class="td-summary-left">
													<div class="control-group padding-bottom-zero  t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
														<select id="consumer" name="consumer" class="input-medium required" alt="<?php echo string_get_word('Select an option from the list (Consumer/M2M)');?>" <?php echo $_project_view_only;?>>
															<option value=""><?php echo string_get_word('Select from the list');?>
															<?php
															foreach( $data_consumer as $_id=>$_data ){?>
															<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['consumer'])?'selected':'' );?>><?php echo $_data['data_name'];?><?php echo string_get_word('system_white_space');?></option>
															<?php }?>
														</select>
													</div>
												</td>
												<td class="td-summary-left">
													<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-t1 t-t2 t-t3" >
														<select id="processing_type" name="processing_type" class="input-medium required" alt="<?php echo string_get_word('Select an option from the list (Processing Type)');?>" <?php echo $_project_view_only;?>>
															<option value="Testing" <?echo ( ($data_project['processing_type']=='Testing')?'selected':'' );?>><?php echo string_get_word('Testing');?><?php echo string_get_word('system_white_space');?></option>
															<option value="Documentation Record Only" <?echo ( ($data_project['processing_type']=='Documentation Record Only')?'selected':'' );?>><?php echo string_get_word('Documentation Record Only');?><?php echo string_get_word('system_white_space');?></option>
														</select>
													</div>
												</td>
											</tr>
                                                <tr >
                                                    <td class="th-grey"><?php echo string_get_word('Tier');?><em class="error">*</em>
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
												    <td class="td-summary-left">
												    	<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
	                                                           <div class="controls">
	                                                               <select id="tier" name="tier" class="input-medium required tutorial-tier" alt="<?php echo string_get_word('Select a tier from the list');?>" <?php echo $_project_view_only;?>>
	                                                               <?php foreach( $data_tier as $_id=>$_data ){?>
	                                                                   <option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['tier'])?'selected':'' );?>><?php echo $_data['tier_name'];?><?php echo string_get_word('system_white_space');?></option>
																<?php }?>
	                                                               </select>
	                                                           </div>	
                                                          </div>
                                                     </td>
                                                     <td class="td-summary-left">
                                                     	<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
                                                             <select id="vendor" name="vendor" class="input-medium required" alt="<?php echo string_get_word('Select a vendor from the list');?>" <?php echo $_project_view_only;?>>
                                                                <?php foreach( $data_vendor as $_id=>$_data ){?>
                                                                 <option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['vendor'])?'selected':'' );?>><?php echo $_data['vendor_name'];?><?php echo string_get_word('system_white_space');?></option>
                                                                 <?php }?>
                                                             </select>
                                                             </div>
                                                     </td>
                                                </tr>
                                                <?php if($_can_see_audit == true){
                                                            $_input_size ='input-medium';
                                                        }else{
											                 $_input_size ='input-small';
										          }?>
                                                <tr >
                                                    <td class="th-grey"><?php echo string_get_word('Model Number');?><em class="error">*</em></td>
                                                    <td class="th-grey"><?php echo string_get_word('OEM Codename');?><em class="error">*</em></td>
                                                </tr>	
												<tr >
                                                    <td class="td-summary-left">
                                                   	<?php 
	                                                    $_verification_pending = "";
	                                                    #check data verification PCV check
	                                                    if ($data_project['model_data_verification_status']=='pass') {
	                                                    	$_btn_type = "btn-success";
	                                                    	$_icon_type = "icon-ok-sign";
	                                                    }elseif($data_project['model_data_verification_status']=='fail') {
	                                                    	$_btn_type = "btn-danger data_verification-failed";
	                                                    	$_icon_type = "icon-remove-sign";
	                                                    }else {
	                                                    	$_btn_type = "btn-info";
	                                                    	$_icon_type = "icon-question-sign";
	                                                    
	                                                    	#item requires data_verification, change td background color to red
	                                                    	$_verification_pending = " data_verification-pending";
	                                                    }
                                                    ?>
                                                    	<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-t1 t-t2 t-t3">
                                                         	<?php 
															
															//check if user have RW permission to model_number field. If yes, then overwrite the 'readonly' permission for this field only.
															if ($_model_number_write=="RW") {
																$_model_number_permission = "";
															}
															else {
																$_model_number_permission = $_project_view_only;
															}
															load_summary_tab_audit_items('model_name', $_audit_permissions, $data_project, $data_history, $_model_number_permission,$_verification_pending, $_btn_type,$_icon_type, 'input');?>
														</div>
												</td>
												<td class="td-summary-left"><!-- oem_codename div starts -->
													<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
														<?php
															load_summary_tab_audit_items('oem_codename', $_audit_permissions, $data_project, $data_history, $_project_view_only,'','','', 'input');
														?>	
													</div>	<!-- oem codename div ends -->
												</td>
											</tr>
											<tr >
												<td class="th-grey"><?php echo string_get_word('MSA Signed');?><em class="error">*</em></td>
												<td class="th-grey"><?php echo string_get_word('NDA Signed');?><em class="error">*</em></td>
											</tr>
											<tr>
												<td class="td-summary-left">
													<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
														<select id="msa" name="msa" class="input-medium required" alt="<?php echo string_get_word('Select an option from the list (MSA Signed)');?>" <?php echo $_project_view_only;?>>
															<?php foreach( $data_msa as $_id=>$_data ){?>
															<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['msa'])?'selected':'' );?>><?php echo $_data['data_name'];?><?php echo string_get_word('system_white_space');?></option>
															<?php }?>
														</select>
													</div>
												</td>
												<td class="td-summary-left">
													<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
														<select id="nda" name="nda" class="input-medium required" alt="<?php echo string_get_word('Select an option from the list (NDA Signed)');?>" <?php echo $_project_view_only;?>>
															<?php foreach( $data_nda as $_id=>$_data ){?>
															<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['nda'])?'selected':'' );?>><?php echo $_data['data_name'];?><?php echo string_get_word('system_white_space');?></option>
															<?php }?>
														</select>
													</div>
												</td>
											</tr>
											<tr>
												<td class="th-grey"><?php echo string_get_word('Platform');?><em class="error">*</em></td>
												<td class="th-grey">
												<?php 
													#if we do not have previously saved data for certification resuse, we don't need to show the field at all
													if ($data_project['certification_reuse']!="") { 
														echo string_get_word('Certification Reuse');
													}
												?>
												</td>
											</tr>
											<tr>
												<td class="td-summary-left">
													<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
														<select id="platform" name="platform" class="input-medium required" alt="<?php echo string_get_word('Select a Platform');?>" <?php echo $_project_view_only;?>>
															<?php foreach( $data_platform as $_id=>$_data ){?>
															<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['platform'])?'selected':'' );?>><?php echo $_data['app_platform_name'];?><?php echo string_get_word('system_white_space');?></option>
															<?php }?>
														</select>
													</div>
												</td>
												<td class="td-summary-left">
													<?php 
													#if we do not have previously saved data for certification resuse, we don't need to show the field at all
													if ($data_project['certification_reuse']!="") { ?>
													<div class="control-group padding-bottom-zero t-full-do t-pt-do t-t1 t-t2 t-t3">
														<select id="certification_reuse" name="certification_reuse" class="input-medium" alt="<?php echo string_get_word('Select Certification Reuse option');?>" <?php echo $_project_view_only;?>>
															<?php foreach( $data_cr as $_id=>$_data ){?>
															<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['certification_reuse'])?'selected':'' );?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
															<?php }?>							
														</select>
													</div>
													<?php }?>
												</td>
											</tr>
											<tr>
												<td class="th-grey"><?php echo string_get_word('Device Category');?><em class="error">*</em></td>
												<td class="th-grey"><?php echo string_get_word('Device Type');?><em class="error">*</em></td>
											</tr>
											<tr>
												<td>
													<div class= "control-group t-full t-full-do t-pt-vas t-pt-do t-sfn t-t1 t-t2 t-t3">
														<select id="device_category" name="device_category" class="input-medium <?php echo (($_project_view_only=="readonly ")?"":"required");?>" alt="<?php echo string_get_word('Select Device Category option');?>" <?php echo $_project_view_only;?>>
															<option value="" <?php echo ( ($data_project['device_category']=='')?'selected':'' );?>><?php echo string_get_word('Select from the list');?></option>
															<?php foreach( $data_device_category as $_id=>$_data ){?>
																<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['device_category'])?'selected':'' );?>><?php echo $_data['device_category_name'];?><?php echo string_get_word('system_white_space');?></option>
															<?php }?>							
														</select>
													</div>
												</td>
												<td class="td-summary-left">
													<div class= "control-group t-full t-full-do t-pt-vas t-pt-do t-sfn t-t1 t-t2 t-t3">
														<?php
															load_summary_tab_audit_items('device_type', $_audit_permissions, $data_project, $data_history, $_project_view_only,'','','','select', $data_device_type);
														?>	
													</div>
												</td>
											</tr>
											
											<tr>												
												<td class="th-grey"><?php echo string_get_word('Type of Project');?><em class="error">*</em></td>
												<td class="th-grey"><?php echo string_get_word('Maintenance Release Type');?><em class="error">*</em></td>
											</tr>
											<tr>												
												<td class="td-summary-left">
													<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
														<select id="project_type" name="project_type" class="input-medium required" alt="<?php echo string_get_word('Select a Project Type');?>" <?php echo $_project_view_only;?>>
															<?php foreach( $data_project_type as $_id=>$_data ){?>
															
															<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['project_type'])?'selected':'' );?>><?php echo $_data['project_type_name'];?><?php echo string_get_word('system_white_space');?></option>
															<?php }?>
														</select>
													</div>
												</td>
												<td class="td-summary-left">
													<div class="control-group padding-bottom-zero t-pt-vas t-full t-full-do t-pt-do t-sfn t-t1 t-t2 t-t3" id="p-release_type">
														<select id="release_type" name="release_type" class="input-medium required" alt="<?php echo string_get_word('Select Maintenance Release Type');?>" <?php echo $_project_view_only; echo ($data_project['project_type'] == 2) ? 'disabled = "disabled" ' : ""; ?> >
															<?php foreach( $data_mr_release_type as $_id=>$_data ){?>
															<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['release_type'])?'selected':'' );?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
															<?php }?>
														</select>
														<p class="help-block"><?php echo string_get_word('');?></p>
													</div>
												</td>												
											</tr>
											<?php if ( (int)$data_project['parent_id'] != 0 ){?>
											<tr>
												<td class="th-grey"><?php echo string_get_word('Release');?><em class="error">*</em></t>
												<td class="th-grey"></td>
											</tr>
											<tr>
												<td class="td-summary-left">
													<div class="control-group padding-bottom-zero t-pt-vas t-full t-full-do t-pt-do t-sfn t-t1 t-t2 t-t3" id="p-release_id">
														<select id="release_id" name="release_id" class="input-medium required" alt="<?php echo string_get_word('Select Maintenance Release');?>" <?php echo $_project_view_only;?>>
															<?php foreach( $data_releases as $_id=>$_data ){?>
															<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_project['release_id'])?'selected':'' );?>><?php echo $_data['release_name'];?><?php echo string_get_word('system_white_space');?></option>
															<?php }?>
														</select>
													</div>	
												</td>
												<td class="td-summary-left">
													
												</td>
											</tr>
											<?php }?>
											<tr>
												<td colspan="2" class="th-grey"><?php echo string_get_word('Project Details');?><em class="error">*</em></td>
											</tr>
											<tr>
												<td colspan="2">
														<div class="control-group padding-bottom-zero t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
															<textarea name="details" id="details" class="input-medium required" style="width:100%" <?php echo $_project_view_only;?> alt="<?php echo string_get_word('Please provide Project Details.');?>"><?php echo $data_project['details'];?></textarea>
														</div>
												</td>
											</tr>
												
										</tbody>
									</table>
									<div class="control-group t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3" style="width: 400px;">
											<input type="hidden" id="apn" name="apn" value="" />
											<input type="hidden" id="ta_date" name="ta_date" value="" />
											<input type="hidden" id="brand" name="brand" value="" />
											<input type="hidden" id="brandSupported" name="brandSupported" value="" />
											<input type="hidden" id="multibrand" name="multibrand" value="" />
											<p class="help-block"><?php echo string_get_word('');?></p>
										</div>
														
									</div><!-- ENDS LEFT SIDE-->
								</div>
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
											if ($_data['enabled']==1 OR in_array($_id,$data_project['brand'])) {?>
											<tr>
												<td><?php echo $_data['display_name'];?></td>
												<td>
													<div style="margin-bottom: 0px;" class="control-group t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim t-t1 t-t2 t-t3">
														<div class="input-append date" id="dp3<?php echo (($_summary_read_only==='RO')?'disabled':'');?>-<?php echo $_id;?>" data-date="<?php echo date('Y-m-d');?>" data-date-format="yyyy-mm-dd">
															<input class="input-small<?php echo (in_array($_id,$data_project['brand'])?' required':'' );?>" style="width:100px !important;" size="" type="text" name="ta_date-<?php echo $_id;?>" value="<?php echo in_array($_id,$data_project['brand'])?$data_project['ta_date'][array_search($_id,$data_project['brand'])]:'';?>" id="ta_date-<?php echo $_id;?>" alt="<?php echo string_get_word('Set the expected TA date for '. $_data['display_name']);?>" <?php echo $_project_view_only;?><?php echo (in_array($_id,$data_project['brand'])?'':'disabled' );?>/><span class="add-on"><i class="icon-th" id="tutorial-date"></i></span>
														</div>
													</div>
												</td>
												<td>
													<div style="margin-bottom: 0px;" class="control-group t-full t-full-do t-pt-vas t-pt-do t-sfn t-t1 t-t2 t-t3">
														<select id="apn-<?php echo $_id;?>" name="apn-<?php echo $_id;?>" class="input-medium<?php echo (in_array($_id,$data_project['brandSupported'])?' required':'' );?>" style="width:230px !important;" alt="<?php echo string_get_word('Select an APN for '. $_data['display_name']);?>" <?php echo (in_array($_id,$data_project['brandSupported'])?'':'disabled' );?>" <?php echo ($_project_view_only=='readonly ')?'disabled ':'';?>>
															<option value="0"><?php echo string_get_word('Select from the list');?></option>
															<?php foreach( $data_apn as $_apn_id=>$_apn_data ){
																#if apn is retired and not selected, do not show it

																if ($_apn_data['enabled']==1 OR $data_project['apn'][array_search($_id,$data_project['brandSupported'])]==$_apn_id) {
																?>
																	<option value="<?php echo $_apn_id;?>" <?php
																	
																	if (in_array($_id,$data_project['brandSupported'])) {
																		if ($data_project['apn'][array_search($_id,$data_project['brandSupported'])]==$_apn_id)
																			echo 'selected';
																	}
																	?>><?php echo $_apn_data['apn_name'];?><?php echo string_get_word('system_white_space');?></option>
																<?php
																}
															}?>
														</select>
													</div>
												</td>
												<td style='text-align: center;'><label class="checkbox"><input id="brand-<?php echo $_id;?>" type="checkbox" value="<?php echo $_id;?>" <?php echo (in_array($_id,$data_project['brand'])?'checked':'' );?> <?php echo ($_project_view_only=='readonly ')?'disabled ':'';?>/></label>
												</td>
												<td style='text-align: center;'><label class="checkbox"><input id="brandSupported-<?php echo $_id;?>" type="checkbox" value="<?php echo $_id;?>" <?php echo (in_array($_id,$data_project['brandSupported'])?'checked':'' );?> <?php echo  ($_project_view_only=='readonly ')?'disabled ':'';?>/></label>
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
										
										$_class = '';
										$_required = $_item['preferences']['required']?'required ':'';
										$_exclude = $_item['preferences']['class']?$_item['preferences']['class']:'';										
										?>
										<div class="row-fluid" id="stakeholders">
											<div id="stakeholder_div_<?php echo $_id;?>" class="span11 master <?php echo $_exclude;?>">
												<h3><?php echo $_item['label_name'];?> <em style="color:red;"><?php echo ($_required)?' *':'';?></em></h3>
												<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-condensed table-striped table-bordered" id="">
												<?php
												foreach( $data_users_stakeholders[ $_id ] as $_stakeholder_id => $_stakeholder ){
												$_selected = ( $_stakeholder['selected_id'] )?'checked':'';
												if ((!(bool)$data_project['view_only'] AND $_stakeholder['enabled']==1) OR $_selected == 'checked') {
												?>
												<tr class="<?php echo ( ((int)$_stakeholder['vendor_id']>0 ) ? 'vendor-' . (int)$_stakeholder['vendor_id'] : '' );?><?php echo ( ( (int)$_stakeholder['vendor_id']>0 && (int)$_stakeholder['vendor_id']!=(int)$data_project['vendor'] ) ? ' hide' : '' );?>">
													<td width="5%" class="center cell-center <?php echo $_class?> first"><input type="radio" rel="Please select a <?php echo $_item['label_name'];?> from Stakeholders list." class="<?php echo $_required;?>" value="<?php echo $_stakeholder['user_id'];?>" id="" name="stakeholders_<?php echo $_stakeholder['stakeholder_id'];?>" <?php echo $_selected;?> /></td>
													<td width="20%" class="<?php echo $_class?>" id=""><?php echo $_stakeholder['company']?></td>
													<td width="25%" class="<?php echo $_class?>" id=""><?php echo $_stakeholder['firstname'];?> <?php echo $_stakeholder['lastname'];?></td>
													<td width="30%" class="<?php echo $_class?>" id=""><?php echo $_stakeholder['email'];?></td>
												</tr>
												<?php }#End If#?>
												<?php }#Ends users list#?>												
												</table>
											</div>
										</div>
										<div class="clear"></div>
										<?php /*End each stakeholder*/}?>
										</div>
									</div>
								</div><!-- RIGHT SIDE-->
							</div>
						</div><!-- TAB SUMMARY -->					
						<!-- DYNAMIC TABS -->
						<?php 
						/**
						* Start tabs creation
						*/				
						foreach( $data_tabs as $_data => $_item ){
						$_y=0;#reset counter to close inner table
						if( !app_tabs_permission( $_item,(int)$data_project['workflow'] ) ) continue;				
						/**
						* Do we enable percentage calculation for this tab?
						*/
						$_enable_pct_calculation = ( $_item == 'Device Specification' ) ? ' calculate' : '' ;
						/**
						* Hide this tab!
						*/
						if( $_user_tab_permission[ $_item ]['mode'] === 'HIDE' )
						{
							continue;
						}else{ #Only add tab selection if the user can see the tab
							$_selected_tab++;
						}
						?>
						<div class="tab-pane" id="tabs-<?php echo $_data?>" rel="<?php echo app_tabs_bits( $_item );?>">
							<table class="" border="0" id="" name="" cellpadding="1" cellspacing="0" style="width:100%">
							<tbody>
							<?php if (isset($data_categories_items) && is_array($data_categories_items) && count($data_categories_items) > 0) {#Do we have data to show??>
							<?php foreach( $data_categories_items[$_data] as $_inner_data => $_inner_item ){?>
							<!-- -->
							<?php $_item_props = json_decode($_inner_item['item_properties'],true);?>
							<?php $_item_desc = json_decode($_inner_item['project_description'],true);?>
							<?php if( $_last_subcat != $_inner_item['category_name'] ){					
								$_cat_props = json_decode($_inner_item['category_properties'],true);
								$_total_cols = count( $_cat_props['cols'] ) + ( (bool)$_cat_props['desc_field']?0:0 );
								$_available_width = 40 + ( (bool)$_cat_props['desc_field']?0:33 );
							?>
							<?php if( $_y>0 ){#close inner table ?>
							</table>
							</td>
							</tr>
							<!-- END ROW FOR SUB TABLE -->
							<?php }?>
							<!-- SUBCAT -->
							<tr class="master pointer" rel="ex-<?php echo $_inner_item['category_id'];?>">
								<td width="2%" class="center header not-bold" colspan="1">
									<?php if( $_user_tab_permission[ $_item ]['mode'] === 'RO' ){
									echo string_get_word('system_white_space');
									}elseif ( $_user_tab_permission[ $_item ]['mode'] === 'RW' ) { ?>										
									<?php }elseif ( $_user_tab_permission[ $_item ]['mode'] === 'HIDE' ) { ?>
									
									<?php } ?>
								</td>
								<!-- MAIN CATEGORY TITLE-->
								<td width="98%" class="master header not-bold" colspan="3" rel="ex-<?php echo $_inner_item['category_id'];?>">
									<div class="row-fluid">
										<div class="span4">
											<h3><?php echo $_inner_item['category_name'];?></h3>
										</div>
										<div class="span8">
											<?php if( !$_is_closed ){?>
											<div style="" class="pull-right">
												<div class="btn-group">
													<?php
													if ($_inner_item['category_id']==115) { ?>
													<button class="btn btn-warning" name="button-import_logs" id="button-import_logs" type="button" value=""><i class="icon-list-alt icon-white"></i> <?php echo string_get_word('Import from Logs');?> </button>
													<?php } ?>
													<button data-toggle="dropdown" class="btn btn-small dropdown-toggle btn-inverse"><?php echo string_get_word('Actions');?> <span class="caret"></span></button>
													<ul class="dropdown-menu pull-right">
														<li><a href="#" class="set-blank" id="" rel="<?php echo $_inner_item['category_id'];?>"><?php echo string_get_word('Reset all');?></a></li>														
														<li><a href="#" class="set-not-applicable" id="" rel="<?php echo $_inner_item['category_id'];?>"><?php echo string_get_word('Set All to "Not Applicable"');?></a></li>														
													</ul>
												</div><!-- /btn-group -->
											</div>
											<?php }?>
										</div>
									</div>
								</td>
							</tr>
							<!-- ROW FOR SUB TABLE -->
							<tr class="ex-<?php echo $_inner_item['category_id'];?><?php echo ((bool)$_cat_props['expand']===true)?' master':' master';?>">
							<td colspan="4">
							<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-bordered table-condensed" id="">
							<thead>
							<tr class="master">
							<?php 
								#set width based on audit permissions
								$_audit_column = '1';
								$_id_column = '3';
								$_specs_column = '22';
								$_data_verification_column = '3';
								$_device_column = '23';
								$_comment_column = '23';
								$_example_column = '25';
								if($_can_see_audit == true){
									$_audit_column = '4';
									$_id_column = '3';
									$_specs_column = '21';
									$_data_verification_column = '3';
									$_device_column = '22';
									$_comment_column = '22';
									$_example_column = '24';
								}
								
							?>
								<th width="<?php echo $_audit_column;?>%" class="sub-header blue"><?php echo ($_can_see_audit == true) ? 'Audit' : string_get_word('system_white_space');?></th>
								<th width="<?php echo $_id_column;?>%" class="sub-header blue"><?php echo string_get_word("ID");?></th>
								<th width="<?php echo $_specs_column;?>%" class="sub-header blue"><?php echo $_cat_props['main_column'];?></th>
								<th width="<?php echo $_data_verification_column;?>%" class="sub-header blue"><?php echo string_get_word("Data Verification");?></th>
								<?php foreach( $_cat_props['cols'] as $_col => $_info ){?>
								<th class="sub-header blue" style="width:<?php echo $_device_column;?>%"><?php echo $_info['title'];?></th>
								<?php }?>
								
								<?php if( (bool)$_cat_props['desc_field'] ){?>
								<th width="<?php echo $_comment_column;?>%" class="sub-header blue"><?php echo string_get_word('Example');?></th>
								<?php }?>
							</tr>
							</thead>
							<!-- SUBCAT -->
							<?php 
								$_last_subcat = $_inner_item['category_name'];
								$_x=0;
								$_y++;
							?>
							<?php }?>
							<?php $_class = (++$_x%2)?'even':'odd'?>
							
							<?php
							/**
							* Item name has a defined special keyword? Lets parse it!
							*/
								if ( strpos( $_inner_item['item_name'], '|' ) !== false )
								{
									$_inner_item['item_name'] = '<span class="pad-trp">' . str_replace( '|', '</span>', $_inner_item['item_name'] );
								}
							?>				
							<!-- -->
							<tr class="master"><?php 
								$_audit_results = $_inner_item['audit_results'];
								$_pending_audit_style = '';
								if(empty($_audit_results) && $_inner_item['audit_data_verification'] == 1 && $_can_see_audit == true){
									$_pending_audit_style = 'style = "background-color:red"';
								}
							?>
								<td class="center <?php echo $_class ;?>" <?php echo $_pending_audit_style;?> colspan="1">
									<?php if($_user_tab_permission[ $_item ]['mode'] === 'RO'  && ($_can_see_audit == false)){ //check if the user has aduit group
									echo string_get_word('system_white_space');
									}elseif ( $_user_tab_permission[ $_item ]['mode'] === 'RW'  && ($_can_see_audit == false)) { ?>
									<input type="checkbox" name="items[]" id="item-category-<?php echo $_inner_item['item_id'];?>" value="<?php echo $_inner_item['item_id'];?>" class="hide simple select-item item-category-<?php echo $_inner_item['category_id'];?> <?php echo $_enable_pct_calculation;?> <?php echo ($_item_props['col_1']['var_type']=='option_lte_max_bandwidth')?'option_lte_max_bandwidth_item_checked':''; ?>" rel="<?php echo $_inner_item['item_id'];?>" <?php echo ($_inner_item['project_item_id'])?'checked':'';?> />
									<?php } elseif ( $_audit_permissions == 'RW' || $_audit_permissions == 'RO') { 
										#check if the actual data for field has been saved or not, if not then show an alert box to save the value first
										$_data_value = array();
										$_has_data = 'false';
										$_data_value = $_inner_item['project_description'];
										$_data_value = json_decode($_data_value,true);
										$_data_value = $_data_value['cols'];
										if(array_key_exists('col_1',(array)$_data_value)){
											$_has_data = 'true';
										}
										$_entered_comment = '';
										$_icon_type = 'icon-white';
										
										if (!empty($_audit_results)) {
											$_last_audit_update = end($_audit_results);
										}

										if (isset($_last_audit_update) AND $_last_audit_update['audit_status']=='pass') {
											$_btn_type = "btn btn-success";
											$_icon_type ='<i class= "icon-ok-sign icon-white"> </i>';
										}elseif(isset($_last_audit_update) AND $_last_audit_update['audit_status']=='fail') {
											$_btn_type = "btn btn-danger";
											$_icon_type = '<i class= "icon-remove-sign icon-white"> </i>';
										}else {
											$_btn_type = "btn btn-info";
											$_icon_type = '<i class= "icon-question-sign icon-white"> </i>';
										}
										#show the last comment provided for audit
										$_entered_comment = '';
										foreach($_audit_results as $result){
												if($result['audit_comment'] != ''){
													$_entered_comment = $result['audit_comment'];
												}
										}
										if($_entered_comment != '' ){ //has comment add identifier and tooltip data
											if(isset($_last_audit_update) AND $_last_audit_update['audit_status'] != 'fail'){
												$_icon_type = '<i class= "icon-white icon-comment"> </i>';
											}
										}
										//check if data was being updated after audit
										$_field_update ='';
										$_audit_date = $_last_audit_update['audit_date'];
										$_field_update_date = $_inner_item['date_added'];
										if($_audit_date != ''){
											$_audit_date = strtotime($_audit_date);
										}
										if($_field_update_date != ''){
											$_field_update_date = strtotime($_field_update_date);
										}
										if(($_audit_date != '' && ($_audit_date < $_field_update_date)) ){
											$_btn_type = "btn btn-warning";
											if($_last_audit_update['audit_status'] == 'fail'){
												$_btn_type = "btn btn-danger";
												$_icon_type = '<i class="icon-info-sign-custom icon-white i-custom-class"></i>';
											}
										}
										if( $_user_tab_permission[ $_item ]['mode'] === 'RW'){
											?>
											<input type="checkbox" name="items[]" id="item-category-<?php echo $_inner_item['item_id'];?>" value="<?php echo $_inner_item['item_id'];?>" class="hide simple select-item item-category-<?php echo $_inner_item['category_id'];?> <?php echo $_enable_pct_calculation;?> <?php echo ($_item_props['col_1']['var_type']=='option_lte_max_bandwidth')?'option_lte_max_bandwidth_item_checked':''; ?>" rel="<?php echo $_inner_item['item_id'];?>" <?php echo ($_inner_item['project_item_id'])?'checked':'';?> />
									<?php }?>
									<button class ="<?php echo $_btn_type;?>" title="<?php echo $_entered_comment;?>" data-placement="right" id="data_audit_btn-<?php echo $_data;?>-<?php echo $_inner_item['item_id'];?>" data-toggle="modal" data-target="#data_audit_modal-<?php echo $_data;?>-<?php echo $_inner_item['item_id'];?>">
										<?php echo $_icon_type; ?>
									</button>
									<?php 
									  	if($_has_data === 'true' || $_audit_permissions === 'RO' || !empty($_audit_results)){ #check if item has data saved
									  		$_modal_style_class= '';	
									  		if(!empty($_audit_results) || $_audit_permissions === 'RW'){
									  				$_modal_style_class = 'audit-modal';
									  			}
									  		?>
									<div id="data_audit_modal-<?php echo $_data;?>-<?php echo $_inner_item['item_id'];?>" data-backdrop="static" data-keyboard="false" class="modal hide fade <?php echo $_modal_style_class;?>" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
									  <?php if($_audit_permissions === 'RW' ){?>
									  <div class="modal-header">
									    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">x</button>
									    <?php if( $_has_data === 'true'){?>
									    <p class='audit-modal-title' ><?php echo ($_audit_permissions === 'RW') ?  string_get_word('audit_header_text_RW') : string_get_word('audit_header_text_RO');?></p>
									  	<?php }else{?>
											 <p class='audit-modal-title' ><?php echo  string_get_word('audit_header_text_RO');?></p>
											 <P class="alert alert-warning"><em>Note: <?php echo  string_get_word('audit_no_value_error');?></em></P>
											 <?php }?>
									  	 </div>
									  <?php if( $_has_data === 'true'){?>
									  <div class="modal-body audit-data-form">
						                        <label class="" for="comment"><?php echo string_get_word('audit_input_label');?>:</label> <br>
					                            <input type="text" id="data_audit_comment-<?php echo $_data;?>-<?php echo $_inner_item['item_id'];?>" placeholder="<?php echo string_get_word('audit_input_placeholder');?>">
					                            <br>
							                    <button type="button" class="btn btn-success"  id="data_audit_status_pass-<?php echo $_data;?>-<?php echo $_inner_item['item_id'];?>" data-handler= '1'>Pass 
							                    	<i class="icon-ok-sign icon-white"></i>
							                    </button>
							                    <button type="button" class="btn btn-danger"  id="data_audit_status_fail-<?php echo $_data;?>-<?php echo $_inner_item['item_id'];?>" data-handler ='0'>Fail
							                    	<i class="icon-remove-sign icon-white"></i></button>
							                    <button type="button" class="btn btn-default" data-dismiss="modal">Close
							                    </button>
						               	 <div class="error-message-audit" id="error-message-audit-<?php echo $_data;?>-<?php echo $_inner_item['item_id'];?>">
						                	                
						                 </div>
									  </div> <!-- modal header div closed -->
									  <?php } } ?>
									  <div class="modal-footer" id = 'audit_modal_footer-<?php echo $_data;?>-<?php echo $_inner_item['item_id'];?>'>
									  <?php if(!empty($_audit_results)){  //check if has audit history then populate table rows
									  	$_audit_data_verification = $_audit_results;?>
									    <h4 class="modal-title" style ="display: inline;text-align: left !important;float: left;"><?php echo ($_audit_permissions === 'RW')? 'History' : 'Audit History';?></h4>
										  <?php if($_audit_permissions !== 'RW'){?>
										  		<button class= "close" type="button" data-dismiss="modal" aria-hidden="true">x</button>
										  <?php }?>
						            	    <table class="table table-striped" id = 'audit_history_table-<?php echo $_data;?>-<?php echo $_inner_item['item_id'];?>'>
						                	    <thead>
						                    	    <th><?php echo string_get_word('Audited By'); ?></th>
													<th><?php echo string_get_word('Date'); ?></th>
													<th><?php echo string_get_word('Audit Result'); ?></th>
													<th style="width:45% !important"><?php echo string_get_word('Comment'); ?></th>
						                       </thead>
						                       <tbody>
						                       <?php 
						                       $_audit_data_verification = array_reverse($_audit_data_verification, true);
							                       foreach ($_audit_data_verification as $_audit_history_data){
														$_fail_class = '';
														if($_audit_history_data['audit_status'] =='fail'){ //if status failed add identifier to row
															$_fail_class = 'style="background-color: #f2dede;"';
								                       	}
						                       	?>
						                            <tr>
						              	              <td <?php echo $_fail_class;?>><?php echo $_audit_history_data['firstname'] . ' '.$_audit_history_data['lastname'];?></td>
						                	          <td <?php echo $_fail_class;?>><?php echo $_audit_history_data['audit_date'];?></td>
						                   	          <td <?php echo $_fail_class;?>><?php echo strtoupper($_audit_history_data['audit_status']);?></td>
						                              <td <?php echo $_fail_class;?> style="max-width: 300px !important"><?php echo $_audit_history_data['audit_comment'];?></td>
						                            </tr>
						                            <?php }?>
						                      </tbody>
						                   </table>
						                   <?php  if($_audit_permissions !== 'RW' || $_has_data != 'true'){?>
						                   
						                   	<button type="button" class ='btn btn-default' data-dismiss="modal" aria-hidden="true">Close</button>
									       <?php }?>
									<?php }
										else{?>
											<h4 class="modal-title" style ="text-align: left !important">History: N/A</h4>
											<?php if($_audit_permissions !== 'RW'){?> <!-- close button for modal if Audit has read only permissions -->
										  			<button class= "btn btn-default" type="button" data-dismiss="modal" aria-hidden="true">Close</button>
										  	<?php }?>
										<?php }?>
										
									  </div>
									</div>
									<?php }else{?> <!-- if ends to check if data is saved,Audit data modal ends -->
									<div id="data_audit_modal-<?php echo $_data;?>-<?php echo $_inner_item['item_id'];?>" data-backdrop="static" data-keyboard="false" class="modal hide fade audit-without-data" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
										<div class="modal-body " style ="overflow-x: hidden;margin: 0 auto;">
											<p style="display:inline"><strong><?php echo string_get_word('audit_no_value_error');?></strong></p>
											
										</div>
										<div class="modal-footer ">
											<button type="button" class ='btn btn-default' data-dismiss="modal" aria-hidden="true">Close</button>
										</div>
									</div>
									<?php } #else show boot-box alert to notify that the audit cannot be performed on items without having values saved?>
									<?php }elseif ( $_user_tab_permission[ $_item ]['mode'] === 'HIDE' ) { ?>
									
									<?php } ?>
								</td>
								<td class="<?php echo $_class;?>" style="" >
									<?php echo $_inner_item['item_id'];?>
								</td>
								<?
									//check if this is a required field, if yes, highlight the field name in RED if field is still empty
									if ($_inner_item['mandatory']==1 AND $_item_desc['cols']['col_1']['selected_value']=='') {
										$_mandatory_pending = " mandatory-pending";
										$_item_name_style = "background-color: red;";
									}
									else {
										$_mandatory_pending = "";
										$_item_name_style = "";
									}
								?>
								<td class="<?php echo $_class; echo $_mandatory_pending;?>" style="<?php echo $_item_name_style;?>">
									<?php echo $_inner_item['item_name']; ?>
									<?php echo ($_inner_item['mandatory']==1)?'<span style="font-weight: bold;color: #900C3F;">*</span>':'';?>
									<?php echo ( ($_item_props['col_1']['var_type']=='option_multiple' OR $_item_props['col_1']['var_type']=='option_multiple_id')?'<br/><span class="add-on"><i class="icon-info-sign"></i></span> ' . string_get_word('<em>CTRL+Click to select multiple</em>') . '' : '' );?>
								</td>
								
								<?php
									$_verification_pending = "";
									if ($_inner_item['data_verification_status']=='pass') {
										$_btn_type = "btn-success";
										$_icon_type = "icon-ok-sign";
									}elseif($_inner_item['data_verification_status']=='fail') {
										$_btn_type = "btn-danger data_verification-failed";
										$_icon_type = "icon-remove-sign";
									}else {
										$_btn_type = "btn-info";
										$_icon_type = "icon-question-sign";
										
										#if this item required data verification, change td background color to red
										if ($_inner_item['data_verification']==1) {
											$_verification_pending = " data_verification-pending";
										}
									}
								?>
								<td class="center <?php echo $_class.$_verification_pending;?>" style="<?php echo ($_verification_pending=='')?'':"background-color: red;";?>" >		
								<button class="btn <?php echo $_btn_type?>"	id="data_verification-<?php echo $_data;?>-<?php echo $_inner_item['item_id'];?>" type="button" rel='<?php echo $_inner_item['data_verification_history'];?>'><i class="<?php echo $_icon_type;?> icon-white"></i></button>
								</td>
								<?php 
								/*
								* Each column for this category
								*/
								foreach( $_item_props as $_col => $_info )
								{
									/**
									* Is this particular column TRP 
									* (we defined this becuase for every column the tiering permissions changes)
									* we have to modify the type to show read only stuff
									*/
									if( (int)$_info['tiers'] > 0 )
									{
										if ( (int)$_info['tiers'] & (int)$data_project['bits'] )
										{
											
										}else{
											$_info['var_type'] = 'read';
										}
									}else{
									}
									/**
									* Always check for permission... if read only we set the var type to "read"
									* $_item = Tab name (e.g. Summary, Device Specification, etc)
									* For "mode" RO = Read Only , RW = Read nad Write, HIDE = Hides the fields
									*/
									$_field_readonly = '';
									if( $_user_tab_permission[ $_item ]['mode'] === 'RO' )
									{
										#set all fields to be 'readonly'
										//$_info['var_type'] = 'read';
										$_field_readonly = "readonly";
									}elseif( $_user_tab_permission[ $_item ]['mode'] === 'HIDE' )
									{
										$_info['var_type'] = 'hide';
									}
									/**
									*	If the project is locked we make it read only overriding everythhing else
									*/
									if( $_is_closed )
									{
										$_prev_var_type = $_info['var_type'];
										$_info['var_type'] = 'read';
									}
									/**/
									$_selector  = ' item-'. $_inner_item['item_id'] . ( ($_info['class'])?' '.$_info['class']:'' );
									$_selector .= ((string)$_col=='col_1') ? ' item-sel-category-' . $_inner_item['category_id'] : '';
									$_selector .= ' items-tab-' . string_no_spaces( strtolower( $_item ), '-' );
									/*
									* #Open switch to determine object type
									*/
									switch( $_info['var_type'] ){
										case('textbox'):   # case options with input type="text"
											if ($_info['source']=='brands') { 
												$_brands = app_get_field_type( $_info['source'],"", 'array' );
												$_selected_values = json_decode($_item_desc['cols'][$_col]['selected_value'],true);
											?>
											<td class="<?php echo $_class;?>" style="<?php echo ($_item_desc['cols'][$_col]['selected_value']==''?'background-color: #F0E68C;':'');?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>">
											<?php
											#add number validation class which would allow to enter numbers only and the length can be specified by maxLength attribute on input or else max length would be set to 2
											$_input_validation_class = '';
											if($_inner_item['item_id'] == 1133){
												$_input_validation_class = 'number-input-validation';	
											}
											
											#if this field has 'brands_identical' class, then we show checkbox
											if (strpos($_info['class'],'brands_identical') !== false) {
												//the checkbox should be checked if
												//1. the field is completely empty
												//2. the checkbox was previously checked
												if ($_selected_values['brands_identical']=='on' OR !isset($_selected_values)) {
													$_brands_identical_checkbox_value = 'checked';
												}
												else {
													$_brands_identical_checkbox_value = '';
												}
											?>
												<div>
													Same as TELUS for all Brands <input id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-brands_identical" class="brands_identical_checkbox" type="checkbox" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][brands_identical]" <?php echo $_field_readonly;?> <?php echo $_brands_identical_checkbox_value;?> />
												</div>
												<br/>
											<?php											
											}
												foreach($_brands AS $_brand_id => $_brand_data ) {
													if ($_brand_data['enabled'] == 1 OR $_selected_values[$_brand_id]!='') {
											?>
													<div>
														<div style="width: 100px;text-align: right;display: inline-block;"><?php echo $_brand_data['display_name'];?></div>
														<input type="text" style="width: 150px;" class="<?php echo $_input_validation_class;?>  input-block-level text items<?php echo $_selector;?> <?php echo $_brand_id;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][<?php echo $_brand_id;?>]" rel="<?php echo $_inner_item['item_id'];?>" value="<?php echo $_selected_values[$_brand_id];?>" id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" <?php echo $_field_readonly;?> />
													</div>
											<?php	
													}
												}  ?>
											</td>
											<?php
											}
											else {
												#is this FGI field?
												$_FGI = "";
												if ($_info['source']=='fgi') {
													$_FGI = "FGI";
												}
								?>
								<td class="center <?php echo $_class;?>" style="<?php echo ($_item_desc['cols'][$_col]['selected_value']==''?'background-color: #F0E68C;':'');?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>">
									<input type="text" class="input-block-level text items<?php echo $_selector;?> <?php echo $_FGI;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>]" rel="<?php echo $_inner_item['item_id'];?>" value="<?php echo $_item_desc['cols'][$_col]['selected_value'];?>"  <?php echo ($_item_desc['cols'][$_col]['selected_value']=="N/A" AND $_FGI=="FGI")?"readonly":"";?> id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" <?php echo $_field_readonly;?> />
									
									<?php if ($_FGI!="") { ?>
										<div style='text-align: left;'>
											<label style="margin-top: 5px;">N/A <input type="checkbox" style="margin-top: 0;" class=""  id="fgi_na_checkbox-<?php echo $_inner_item['item_id'];?>" <?php echo ($_item_desc['cols'][$_col]['selected_value']=="N/A")?"checked":"";?> /></label>
										</div>
									<?php } ?>
								</td>
								<?php
											}
									break;
									case('text'):
								?>
								<td class="center <?php echo $_class;?>" style="" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>"><input type="text" class="input-block-level text items<?php echo $_selector;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>]" rel="<?php echo $_inner_item['item_id'];?>" value="<?php echo $_item_desc['cols'][$_col]['selected_value'];?>" id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" <?php echo $_field_readonly;?> /></td>
								<?php
									break;
									case('image_upload'):
								?>								
								<td class="center <?php echo $_class;?>" style="<?php echo ($_item_desc['cols'][$_col]['selected_value']==''?'background-color: #F0E68C;':'');?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>">
									<span id="file_input_wrapper">
										<button id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-imageBtn" class='upload_image_btn<?php echo $_field_readonly;?>' type="button" ><?php echo string_get_word("Choose File");?></button>
										<input type="text" class="input-block-level text items items<?php echo $_selector;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>]" rel="<?php echo $_inner_item['item_id'];?>" value="<?php echo $_item_desc['cols'][$_col]['selected_value'];?>" id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" readonly style="width: 130px;" />
									</span>
									
									<div id='image_wrapper' style='text-align: center;padding-top: 10px;'>
										<div id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-imagepreview" style='text-align: center;'>
											<?php
												if ($_item_desc['cols'][$_col]['selected_value']!='') { ?>
													<?php
														$path = 'uploads/phones/';
														$object = $path.$_item_desc['cols'][$_col]['selected_value'];
														$_file_path = '/pc/cloudObjectData.php?object='. $object;
													?>
													<img src='<?php echo $_file_path;?>'  class='preview' />
											<?php	} ?>
										</div>
									</div>
									<div class='clear'></div>
								</td>
								<?php
									break;
									case('attachment_upload'):
								?>								
								<td class="<?php echo $_class;?>" style="<?php echo ($_item_desc['cols'][$_col]['selected_value']==''?'background-color: #F0E68C;':'');?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>">
									<span id="file_input_wrapper">
										<button id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-attachmentBtn" class='btn upload_attachment_btn<?php echo $_field_readonly;?>' type="button" ><i class="icon-file"></i><?php echo string_get_word("Choose File");?></button>
										<input type="text" class="input-block-level text items items<?php echo $_selector;?>" readonly name="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" rel="<?php echo $_inner_item['item_id'];?>" value="" id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" style="width: 130px;" />
										
										<input type="hidden" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>]" value="<?php echo $_item_desc['cols'][$_col]['selected_value'];?>" id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-attachmentHiddenField" />
										
										<input type="hidden" id='info-<?php echo $_inner_item['item_id'];?>-category' value='<?php echo $_inner_item['category_id'];?>' />
									</span>
									
									<div id='attachment_wrapper' style='text-align: center;padding-top: 10px;'>
										<div id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-attachmentlistpreview" style='text-align: left;'>
											<?php
												if ($_item_desc['cols'][$_col]['selected_value']!='') { 
													//explode the list of attachments and display them as separated files
													$_arr = explode("{::}",$_item_desc['cols'][$_col]['selected_value']);
													foreach($_arr AS $_filename) {
														
														// get attachment path
														$cloudChartersPath = 'uploads/charters/';
														$object = $cloudChartersPath.$data_project['project_id']."-".$_inner_item['item_id']."-".$_filename;
														$_file_path = '/pc/cloudObjectData.php?object='. $object;
												?>
												<div id='attachment_link_wrapper-<?php echo $_inner_item['item_id'];?>-<?php echo trim($_filename);?>'>
													<button type="button" data-fileName="<?php echo $data_project['project_id']."-".$_inner_item['item_id']."-".$_filename; ?>" id="delete_attachment_btn-<?php echo $_inner_item['item_id'];?>-<?php echo trim($_filename);?>" class="btn btn-danger btn-mini"><i class="icon-remove icon-white"></i></button>
													<a href='<?php echo $_file_path;?>'  target='_blank' class='preview'><?php echo $_filename;?></a>
												</div>
												<?php
													}
												} ?>
										</div>
									
										<div id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-attachmentpreview" style='text-align: center;'>
											
										</div>
									</div>
									<div class='clear'></div>
								</td>
								<?php
									break;
									case('option'):
								?>
								<td class="center <?php echo $_class;?>" style="width:<?php echo (50/$_total_cols);?>%;<?php echo ($_item_desc['cols'][$_col]['selected_value']==''?'background-color: #F0E68C;':'');?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>">
									<select id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>]" rel="<?php echo $_inner_item['item_id'];?>" class="input-block-level items dropdown<?php echo $_selector;?> <?php echo ($_item_props[$_col]['source']=="device_family_parent"?"device_family_parent_vendor":"");?>" <?php echo $_field_readonly;?>><?php echo app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'] );?></select>
									
									<?php
										if ($_item_props[$_col]['source']=="device_family_parent") { ?>
											<select id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-device_family_parent" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>-device_family_parent]" rel="<?php echo $_inner_item['item_id'];?>" class="input-block-level items dropdown<?php echo $_selector;?>" <?php echo $_field_readonly;?>>
												<option value="">------------------</option>
											</select>
											<input type="hidden" id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-device_family_parent-prev_selected_value" value="<?php echo $_item_desc['cols'][$_col]['selected_value'];?>" />
									<?php											
										}
									?>
									
									<?php 
										#if this is field #1274, we enable button to parse data from NR table (#1249) and ENDC table (#1250)
										if ($_inner_item['item_id']==1274) { ?>
											<div style="padding-top: 10px;text-align: left;">
												<div style='width: 170px;text-align: center;' class='btn btn-warning 30_10_n66_nsa_asy_parse_btn' id='<?php echo '30_10_n66_nsa_asy_parse-'.$_inner_item['item_id'];?>'><?php echo string_get_word("Parse from log");?> <i class="icon-list-alt icon-white"></i></div>
											</div>
									<?php } 
										elseif ($_inner_item['item_id']==1355) { ?>
											<div style="padding-top: 10px;text-align: left;">
												<div style='width: 170px;text-align: center;' class='btn btn-warning extendedBand_n77_SA_parse_btn' id='<?php echo 'extendedBand_n77_SA_parse-'.$_inner_item['item_id'];?>'><?php echo string_get_word("Parse from log");?> <i class="icon-list-alt icon-white"></i></div>
											</div>
									<?php } 
										elseif ($_inner_item['item_id']==1356) { ?>
											<div style="padding-top: 10px;text-align: left;">
												<div style='width: 170px;text-align: center;' class='btn btn-warning extendedBand_n77_NSA_parse_btn' id='<?php echo 'extendedBand_n77_NSA_parse-'.$_inner_item['item_id'];?>'><?php echo string_get_word("Parse from log");?> <i class="icon-list-alt icon-white"></i></div>
											</div>
									<?php } ?>	
										
								</td>
								<?php
									break;
									case('option_brands'):
								?>
								<td class="center <?php echo $_class;?>" style="width:<?php echo (50/$_total_cols);?>%;<?php echo ($_item_desc['cols'][$_col]['selected_value']==''?'background-color: #F0E68C;':'');?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>">
								<?php
									$_brands = app_get_field_type('brands','','array');
									$_selected_values = json_decode($_item_desc['cols'][$_col]['selected_value'],true);
									if ($_selected_values == "") {
										$_selected_values = $_item_desc['cols'][$_col]['selected_value'];
									}
									
									foreach( $_brands AS $_brand_name => $_brand_data) {
										if ($_brand_data['enabled']==1 OR (is_array($_selected_values) AND $_selected_values[$_brand_name] != '')) {
											
											#if single value was saved before, we use it for all brands
											if (!is_array($_selected_values)) {
												$_brand_selected_value = $_selected_values;
											}
											else {
												$_brand_selected_value = $_selected_values[$_brand_name];
											}
								?>
								<div>
									<div style='width: 100px;text-align: right;display: inline-block;'><?php echo $_brand_data['display_name'];?></div>
									<select id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" style="width: 50%;" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][<?php echo $_brand_name;?>]" rel="<?php echo $_inner_item['item_id'];?>" class="input-block-level items dropdown<?php echo $_selector;?> project-item-brands-field" <?php echo $_field_readonly;?>><?php echo app_get_field_type( $_item_props[$_col]['source'],$_brand_selected_value );?></select>
								</div>
								<?php
										}
									}
								?>
								</td>
								<?php
									break;
									case('option_multiple'):
								?>
								<td class="center <?php echo $_class;?>" style="width:<?php echo (50/$_total_cols);?>%;<?php echo ($_item_desc['cols'][$_col]['selected_value']==''?'background-color: #F0E68C;':'');?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>">
									<select multiple id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][]" rel="<?php echo $_inner_item['item_id'];?>" class="input-block-level items dropdown<?php echo $_selector;?>" style="min-height:100px !important; height:100% !important;" <?php echo $_field_readonly;?>>
										<?php echo app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'] );?>
									</select>
									<input type = 'hidden' value ='' id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>_old" >
								</td>
								<?php
									break;
									case('option_multiple_id'):
								?>
								<td class="center <?php echo $_class;?>" style="width:<?php echo (50/$_total_cols);?>%;<?php echo ($_item_desc['cols'][$_col]['selected_value']==''?'background-color: #F0E68;':'');?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>">
									<select multiple id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][]" rel="<?php echo $_inner_item['item_id'];?>" class="input-block-level items dropdown<?php echo $_selector;?> <?php echo ($_inner_item['item_name'] == 'IC Approval'?'ic_approved_bands_selector':'');?> " style="min-height:100px !important; height:100% !important;" <?php echo $_field_readonly;?> >
										<?php echo app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'] );?>
									</select>
									<input type ='hidden' id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>_old"></td>
								<?php
									break;
									case('datepicker'):
								?>
								<td class="<?php echo $_class;?>" style="width:<?php echo (50/$_total_cols);?>%;<?php echo ($_item_desc['cols'][$_col]['selected_value']==''?'background-color: #F0E68C;':'');?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>">
								<?php	if ($_item_props[$_col]['source']=='brands') {
										$_selected_values = json_decode($_item_desc['cols'][$_col]['selected_value'],true);
										$_brands = app_get_field_type($_item_props[$_col]['source'],'','array');
										
										
										#if this field has 'brands_identical' class, then we show checkbox
										if (strpos($_info['class'],'brands_identical') !== false) {
											//the checkbox should be checked if
											//1. the field is completely empty
											//2. the checkbox was previously checked
											if ($_selected_values['brands_identical']=='on' OR !isset($_selected_values)) {
												$_brands_identical_checkbox_value = 'checked';
											}
											else {
												$_brands_identical_checkbox_value = '';
											}
										?>
											<div>
												Same as TELUS for all Brands <input id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-brands_identical" class="brands_identical_checkbox" type="checkbox" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][brands_identical]" <?php echo $_field_readonly;?> <?php echo $_brands_identical_checkbox_value;?> />
											</div>
											<br/>
										<?php												
										}
										
										foreach( $_brands AS $_brand_name => $_brand_data) {
											if ($_brand_data['enabled']==1 OR $_selected_values[$_brand_name] != '') {
										?>
											<div class="input-append date" id="dp3<?php echo $_field_readonly;?>-<?php echo $_inner_item['item_id'];?>" data-date="<?php echo date('Y-m-d');?>" data-date-format="yyyy-mm-dd" style='background-color: #fff;width: 100%;'>
												<div style='width: 100px;text-align: right;display: inline-block;'><?php echo $_brand_data['display_name'];?></div>
												<input class="input-small items project-item-datepicker-field <?php echo $_selector;?> <?php echo $_brand_name;?>" style="width:100px !important;" size="" type="text" id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][<?php echo $_brand_name;?>]" rel="<?php echo $_inner_item['item_id'];?>" value="<?php echo $_selected_values[$_brand_name];?>" <?php echo $_field_readonly;?> /> 
												<span class="add-on" id="datepicker-icon-<?php echo $_inner_item['item_id'];?>-<?php echo $_brand_name;?>">
													<i class="icon-th"></i>
												</span>
											</div>
											<div class="clear"></div>
										<?php
											}
										}
									}
									else { ?>
										<div class="input-append date" id="dp3<?php echo $_field_readonly;?>-<?php echo "info-".$_inner_item['item_id'];?>" data-date="<?php echo date('Y-m-d');?>" data-date-format="yyyy-mm-dd" style='background-color: #fff;width: 100%;text-align: center;'>
											<input class="input-small items dp3-input project-item-datepicker-field" style="width:100px !important;" size="" type="text" id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>]" rel="<?php echo $_inner_item['item_id'];?>" value="<?php echo $_item_desc['cols'][$_col]['selected_value'];?>" <?php echo $_field_readonly;?>/><span class="add-on"><i class="icon-th " id=""></i></span>
										</div>
									<?php }?>						
								</td>
								<?php
									break;
									case('option_lte_max_bandwidth'):
								?>
								<td class="<?php echo $_class;?>" style="width:<?php echo (50/$_total_cols);?>%;<?php echo (($_item_desc['cols'][$_col]['selected_value']=='')?'background-color: #F0E68C;':'');?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>">
								<?php	
									$_bands = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'] ,'array');
									
									foreach ($_bands AS $_band_id => $_band_name) { ?>
										<div id="lte_max_id_wrapper-<?php echo $_band_id;?>" style="background-color: #fff;<?php echo (in_array($_band_id,$data_ic_approval_bands)?'':'display: none;');?>">  
										<?php
										if ($_band_name == 'Not Applicable ( Not Applicable )' ) { ?>
											Not Applicable
											<select id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-<?php echo $_band_id;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][<?php echo $_band_id;?>]" rel="<?php echo $_inner_item['item_id'];?>" class="items dropdown<?php echo $_selector;?>" style="width: 100px;display: none;" <?php echo $_field_readonly;?>>
												<option value="N/A">N/A</option>
											</select>
										<?php } else { ?> 
											<?php echo $_band_name;?><br />
											<select id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-<?php echo $_band_id;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][<?php echo $_band_id;?>]" rel="<?php echo $_inner_item['item_id'];?>" class="items dropdown<?php echo $_selector;?>" style="width: 100px;" <?php echo $_field_readonly;?>>
												<?php echo app_get_field_type('LTE_bandwidth',$_item_desc['cols'][$_col]['selected_value'][$_band_id]);?>
											</select>
										
										<?php }?>
										</div>
									<?php }
								
								?>
								<?php
									break;
									case('lte_band_excel'):
								?>								
								<td class="<?php echo $_class;?>" style="<?php echo ($_item_desc['cols'][$_col]['selected_value']==''?'background-color: #F0E68C;':'');?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>">								
									<div class="">
										<select id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-lte_band_support_selector" name="" rel="" class="input-block-level items dropdown<?php echo $_selector;?> lte_band-selector-counter" <?php echo $_field_readonly;?>>
											<option value="">------------------</option>
											<option value="Not Supported" <?php echo (isset($_item_desc['cols'][$_col]['selected_value']) AND $_item_desc['cols'][$_col]['selected_value']=="Not Supported")?"selected":"";?> >Not Supported</option>
											<option value="Supported" <?php echo (isset($_item_desc['cols'][$_col]['selected_value']) AND $_item_desc['cols'][$_col]['selected_value']!="Not Supported")?"selected":"";?> >Supported</option>
										</select>
												
										<div id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-lte_band_control_wrapper" style="display: <?php echo (isset($_item_desc['cols'][$_col]['selected_value']) AND $_item_desc['cols'][$_col]['selected_value']!="Not Supported")?"block":"none";?> ;">
											<?php 
											#if this is field #1204-1206, we enable log import
											if (($_inner_item['item_id'] >=1204 AND $_inner_item['item_id']<= 1206) OR $_inner_item['item_id']== 1238) { ?>											
											<div style="padding-top: 10px;">
												<div style='width: 170px;text-align: left;text-align: center;' class='btn btn-warning parse_lte_excel_btn' id='<?php echo 'lte_excel_parse-'.$_inner_item['item_id'];?>'><?php echo string_get_word("Import from Log");?> <i class="icon-list-alt icon-white"></i></div>
											</div>
											<?php }?>
											<div style="padding-top: 10px;">
												<div style='width: 170px;text-align: left;text-align: center;' class='btn btn-success download_lte_band_excel_btn' id='<?php echo 'lte_band_excel_download-'.$_inner_item['item_id'];?>'><?php echo string_get_word("Download Excel");?> <i class="icon-download-alt icon-white"></i></div>
											</div>
											<br/>
											<div>-------- Alternative Method --------</div>
											<!-- The fileinput-button span is used to style the file input field as button -->
											<span class="btn btn-inverse" id="lte_band_excel_upload_trigger_btn-<?php echo $_inner_item['item_id'];?>">
												<div style='width: 170px;text-align: left;text-align: center;'><?php echo string_get_word('Choose File to Import ');?><i class="icon-upload icon-white"></div></i>
											</span>	
											<input class="lte_band_excel" type="hidden" id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>]" rel="<?php echo $_inner_item['item_id'];?>" value='<?php echo $_item_desc['cols'][$_col]['selected_value'];?>'/>
											
											<div id="lte_band_excel_output-<?php echo $_inner_item['item_id'];?>" style="text-align: left;">
											</div>
										</div>
									</div>
									<div class='clear'></div>
								</td>
								<?php
									break;
									case('nr_band_excel'):
								?>								
								<td class="<?php echo $_class;?>" style="<?php echo ($_item_desc['cols'][$_col]['selected_value']==''?'background-color: #F0E68C;':'');?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>">								
									<div class="">
										<select id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-nr_band_support_selector" name="" rel="" class="input-block-level items dropdown<?php echo $_selector;?> nr_band-selector-counter" <?php echo $_field_readonly;?>>
											<option value="">------------------</option>
											<option value="Not Supported" <?php echo (isset($_item_desc['cols'][$_col]['selected_value']) AND $_item_desc['cols'][$_col]['selected_value']=="Not Supported")?"selected":"";?> >Not Supported</option>
											<option value="Supported" <?php echo (isset($_item_desc['cols'][$_col]['selected_value']) AND $_item_desc['cols'][$_col]['selected_value']!="Not Supported")?"selected":"";?> >Supported</option>
										</select>
												
										<div id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-nr_band_control_wrapper" style="display: <?php echo (isset($_item_desc['cols'][$_col]['selected_value']) AND $_item_desc['cols'][$_col]['selected_value']!="Not Supported")?"block":"none";?> ;">
											<?php 
											#if this is field #1249, we enable log import
											if ($_inner_item['item_id'] ==1249) { ?>											
											<div style="padding-top: 10px;">
												<div style='width: 170px;text-align: left;text-align: center;' class='btn btn-warning parse_nr_excel_btn' id='<?php echo 'nr_excel_parse-'.$_inner_item['item_id'];?>'><?php echo string_get_word("Import from Log");?> <i class="icon-list-alt icon-white"></i></div>
											</div>
											<?php }?>
											<div style="padding-top: 10px;">
												<div style='width: 170px;text-align: left;text-align: center;' class='btn btn-success download_nr_band_excel_btn' id='<?php echo 'nr_band_excel_download-'.$_inner_item['item_id'];?>'><?php echo string_get_word("Download Excel");?> <i class="icon-download-alt icon-white"></i></div>
											</div>
											<br/>
											<div>-------- Alternative Method --------</div>
											<!-- The fileinput-button span is used to style the file input field as button -->
											<span class="btn btn-inverse" id="nr_band_excel_upload_trigger_btn-<?php echo $_inner_item['item_id'];?>">
												<div style='width: 170px;text-align: left;text-align: center;'><?php echo string_get_word('Choose File to Import ');?><i class="icon-upload icon-white"></div></i>
											</span>	
											<input class="nr_band_excel" type="hidden" id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>]" rel="<?php echo $_inner_item['item_id'];?>" value='<?php echo $_item_desc['cols'][$_col]['selected_value'];?>'/>
											
											<div id="nr_band_excel_output-<?php echo $_inner_item['item_id'];?>" style="text-align: left;">
											</div>
										</div>
									</div>
									<div class='clear'></div>
								</td>
								<?php
									break;
									case('ca_excel'):
								?>								
								<td class="<?php echo $_class;?>" style="<?php echo ($_item_desc['cols'][$_col]['selected_value']==''?'background-color: #F0E68C;':'');?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>">								
									<div class="">
										<select id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-ca_support_selector" name="" rel="" class="input-block-level items dropdown<?php echo $_selector;?> ca-selector-counter" <?php echo $_field_readonly;?>>
											<option value="">------------------</option>
											<option value="Not Supported" <?php echo (isset($_item_desc['cols'][$_col]['selected_value']) AND $_item_desc['cols'][$_col]['selected_value']=="Not Supported")?"selected":"";?> >Not Supported</option>
											<option value="Supported" <?php echo (isset($_item_desc['cols'][$_col]['selected_value']) AND $_item_desc['cols'][$_col]['selected_value']!="Not Supported")?"selected":"";?> >Supported</option>
										</select>
												
										<div id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-ca_control_wrapper" style="display: <?php echo (isset($_item_desc['cols'][$_col]['selected_value']) AND $_item_desc['cols'][$_col]['selected_value']!="Not Supported")?"block":"none";?> ;">
													
											<?php 
											#if this is field #1199, we enable log import
											if ($_inner_item['item_id']==1199) { ?>
											<div style="padding-top: 10px;">
												<div style='width: 170px;text-align: left;text-align: center;' class='btn btn-warning parse_ca_excel_btn' id='<?php echo 'ca_excel_parse-'.$_inner_item['item_id'];?>'><?php echo string_get_word("Import from Log");?> <i class="icon-list-alt icon-white"></i></div>
											</div>
											<?php } ?>
											<div style="padding-top: 10px;">
												<div style='width: 170px;text-align: left;text-align: center;' class='btn btn-success download_ca_excel_btn' id='<?php echo 'ca_excel_download-'.$_inner_item['item_id'];?>'><?php echo string_get_word("Download Excel");?> <i class="icon-download-alt icon-white"></i></div>
											</div>
											<br/>
											<div>-------- Alternative Method --------</div>
											
											<!-- The fileinput-button span is used to style the file input field as button -->
											<span class="btn btn-inverse" id="ca_excel_upload_trigger_btn-<?php echo $_inner_item['item_id'];?>">
												<div style='width: 170px;text-align: left;text-align: center;'><?php echo string_get_word('Choose File to Import ');?><i class="icon-upload icon-white"></div></i>
											</span>
											<input class="ca_excel" type="hidden" id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>]" rel="<?php echo $_inner_item['item_id'];?>" value='<?php echo $_item_desc['cols'][$_col]['selected_value'];?>'/>
											
											<div id="ca_excel_output-<?php echo $_inner_item['item_id'];?>" style="text-align: left;">
											</div>
										</div>
									</div>
									<div class='clear'></div>
								</td>
								<?php
									break;
									case('endc_excel'):
								?>								
								<td class="<?php echo $_class;?>" style="<?php echo ($_item_desc['cols'][$_col]['selected_value']==''?'background-color: #F0E68C;':'');?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>">								
									<div class="">
										<select id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-endc_support_selector" name="" rel="" class="input-block-level items dropdown<?php echo $_selector;?> endc-selector-counter" <?php echo $_field_readonly;?>>
											<option value="">------------------</option>
											<option value="Not Supported" <?php echo (isset($_item_desc['cols'][$_col]['selected_value']) AND $_item_desc['cols'][$_col]['selected_value']=="Not Supported")?"selected":"";?> >Not Supported</option>
											<option value="Supported" <?php echo (isset($_item_desc['cols'][$_col]['selected_value']) AND $_item_desc['cols'][$_col]['selected_value']!="Not Supported")?"selected":"";?> >Supported</option>
										</select>
												
										<div id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>-endc_control_wrapper" style="display: <?php echo (isset($_item_desc['cols'][$_col]['selected_value']) AND $_item_desc['cols'][$_col]['selected_value']!="Not Supported")?"block":"none";?> ;">
											
											<?php 
											#if this is field #1250, we enable log import
											if (in_array($_inner_item['item_id'],array(1250,1278,1282,1283,1287,1291,1295,1299,1303,1307,1311,1315,1319,1323,1327,1331,1335,1339,1343))) { ?>
											<div style="padding-top: 10px;">
												<div style='width: 170px;text-align: left;text-align: center;' class='btn btn-warning parse_endc_excel_btn' id='<?php echo 'endc_excel_parse-'.$_inner_item['item_id'];?>'><?php echo string_get_word("Import from Log");?> <i class="icon-list-alt icon-white"></i></div>
											</div>
											<?php } ?>
											<div style="padding-top: 10px;">
												<div style='width: 170px;text-align: left;text-align: center;' class='btn btn-success download_endc_excel_btn' id='<?php echo 'endc_excel_download-'.$_inner_item['item_id'];?>'><?php echo string_get_word("Download Excel");?> <i class="icon-download-alt icon-white"></i></div>
											</div>
											<br/>
											<!--
											<div>-------- Alternative Method --------</div>
											
											<!-- The fileinput-button span is used to style the file input field as button --
											<span class="btn btn-inverse" id="endc_excel_upload_trigger_btn-<?php echo $_inner_item['item_id'];?>">
												<div style='width: 170px;text-align: left;text-align: center;'><?php echo string_get_word('Choose File to Import ');?><i class="icon-upload icon-white"></div></i>
											</span>
											-->
											<input class="endc_excel" type="hidden" id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>]" rel="<?php echo $_inner_item['item_id'];?>" value='<?php echo $_item_desc['cols'][$_col]['selected_value'];?>'/>
											
											<div id="endc_excel_output-<?php echo $_inner_item['item_id'];?>" style="text-align: left;">
											</div>
										</div>
									</div>
									<div class='clear'></div>
								</td>
								<?php
									break;
									case('option_ca_bands'):
								?>
								<td id="ca_field_wrapper-<?php echo $_inner_item['item_id'];?>"class="center <?php echo $_class;?>" style="width:<?php echo (50/$_total_cols);?>%;<?php echo ($_item_desc['cols'][$_col]['selected_value']==''?'background-color: #F0E68C;':'');?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>">
									<!--CA bands counter-->
									<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-condensed table-bordered" id="" style="background-color: #fff;margin-bottom: 0;margin-top:1px;">
										<tr>
											<th width='60px;'># of CA:</th>
											<td>
												<select id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][CA_counter]" rel="<?php echo $_inner_item['item_id'];?>" class="input-block-level items dropdown<?php echo $_selector;?> ca-selector-counter" <?php echo $_field_readonly;?>>
													<?php echo app_get_field_type( 'ca_bands_count',$_item_desc['cols'][$_col]['selected_value']['CA_counter'] );?>
												</select>
											</td>
										</tr>
									</table>
									
									<!--CA bands combo selection-->
									<?php 
									$i=1;
									while($i<=((int) $_item_desc['cols'][$_col]['selected_value']['CA_counter'] ) ) { ?>
										<div id="<?php echo $_inner_item['item_id'].'-'.$_col.'-CA_selector-'.$i;?>" class="<?php echo $_inner_item['item_id'].'-'.$_col.'-CA_selector';?>" <?php echo (($i>$_item_desc['cols'][$_col]['selected_value']['CA_counter'])?'style="display: none;"':''); ?> >
											
											<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-condensed table-bordered" id="" style="background-color: #fff;margin-bottom: 0;">
												<tr>
													<th colspan="2" style='background-color: #ddd;'>CA#<?php echo $i;?></th>
												</tr>
												<tr>
													<td width='60px;'>PCC:</td>
													<td>
														<select id="<?php echo $_inner_item['item_id'].'-'.$_col.'-CA_selector-'.$i.'-b1'?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][CA_selector][<?php echo $i;?>][b1]" rel="<?php echo $_inner_item['item_id'];?>" class="input-block-level items dropdown<?php echo $_selector;?>" <?php echo $_field_readonly;?>><?php echo app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value']['CA_selector'][$i]['b1'] );?></select>
													</td>
												</tr>
												<tr>
													<td>PCC-BW:</td>
													<td>
														<select id="<?php echo $_inner_item['item_id'].'-'.$_col.'-CA_selector-'.$i.'-bw1'?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][CA_selector][<?php echo $i;?>][bw1]" rel="<?php echo $_inner_item['item_id'];?>" class="input-block-level items dropdown<?php echo $_selector;?>" <?php echo $_field_readonly;?>><?php echo app_get_field_type( 'LTE_bandwidth',$_item_desc['cols'][$_col]['selected_value']['CA_selector'][$i]['bw1'] );?></select>
													</td>
												</tr>
												<tr>
													<td>SCC:</td>
													<td>
														<select id="<?php echo $_inner_item['item_id'].'-'.$_col.'-CA_selector-'.$i.'-b2'?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][CA_selector][<?php echo $i;?>][b2]" rel="<?php echo $_inner_item['item_id'];?>" class="input-block-level items dropdown<?php echo $_selector;?>" <?php echo $_field_readonly;?>><?php echo app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value']['CA_selector'][$i]['b2'] );?></select>
													</td>
												</tr>
												<tr>
													<td>SCC-BW:</td>
													<td>
														<select id="<?php echo $_inner_item['item_id'].'-'.$_col.'-CA_selector-'.$i.'-bw2'?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][CA_selector][<?php echo $i;?>][bw2]" rel="<?php echo $_inner_item['item_id'];?>" class="input-block-level items dropdown<?php echo $_selector;?>" <?php echo $_field_readonly;?>><?php echo app_get_field_type( 'LTE_bandwidth',$_item_desc['cols'][$_col]['selected_value']['CA_selector'][$i]['bw2'] );?></select>
													</td>
												</tr>
												<tr>
													<td>SCC:</td>
													<td>
														<select id="<?php echo $_inner_item['item_id'].'-'.$_col.'-CA_selector-'.$i.'-b3'?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][CA_selector][<?php echo $i;?>][b3]" rel="<?php echo $_inner_item['item_id'];?>" class="input-block-level items dropdown<?php echo $_selector;?>" <?php echo $_field_readonly;?>><?php echo app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value']['CA_selector'][$i]['b3'] );?></select>
													</td>
												</tr>
												<tr>
													<td>PCC-BW:</td>
													<td>
														<select id="<?php echo $_inner_item['item_id'].'-'.$_col.'-CA_selector-'.$i.'-bw3'?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][CA_selector][<?php echo $i;?>][bw3]" rel="<?php echo $_inner_item['item_id'];?>" class="input-block-level items dropdown<?php echo $_selector;?>" <?php echo $_field_readonly;?>><?php echo app_get_field_type( 'LTE_bandwidth',$_item_desc['cols'][$_col]['selected_value']['CA_selector'][$i]['bw3'] );?></select>
													</td>
												</tr>
											</table>
										</div>
									<?	$i++;									
									} ?>
								</td>
								<?php
									break;
									case('read'):
									if( $_prev_var_type == 'option_multiple' )
									{
										$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
										$_selected_items = '';
										foreach ( $_temp AS $key=> $item) {
											if ( $_item_desc['cols'][$_col]['selected_value'] & $key ) {
												$_selected_items .= $item.'<br />';
											}
										}
										$_item_desc['cols'][$_col]['selected_value'] = $_selected_items;
									}
									elseif( $_prev_var_type == 'option_multiple_id' )
									{
										$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
										$_selected_value = explode(",",$_item_desc['cols'][$_col]['selected_value']);
										$_selected_items = '';
										foreach ( $_temp AS $key=> $item) {
											if ( in_array($key,$_selected_value)) {
												$_selected_items .= $item.'<br />';
											}
										}
										$_item_desc['cols'][$_col]['selected_value'] = $_selected_items;
									}
									elseif( $_prev_var_type == 'option_lte_max_bandwidth' )
									{
										$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
										
										$_selected_items = '';
										foreach ( $_item_desc['cols'][$_col]['selected_value'] AS $key=> $item) {
											if ( in_array($key,$data_ic_approval_bands)) {	
												$_selected_items .= $_temp[$key].': '.$item.'<br />';
											}
										}
										$_item_desc['cols'][$_col]['selected_value'] = $_selected_items;
									}
									elseif($_prev_var_type == 'image_upload' )
									{ 
										$_html = '';
										if ($_item_desc['cols'][$_col]['selected_value'] != '') {
											#GCP storage bucket path
											$cloudThumbsPath = 'uploads/phones/';
											$object = $cloudThumbsPath.$_item_desc['cols'][$_col]['selected_value'];
											$_file_path = '/pc/cloudObjectData.php?object='. $object;
											
											$_html = $_item_desc['cols'][$_col]['selected_value']."<img src='".$_file_path."' >";											
														
										}
										
										$_item_desc['cols'][$_col]['selected_value'] = $_html;
									}
									elseif($_prev_var_type == 'attachment_upload' )
									{ 
										$_html = '';
										if ($_item_desc['cols'][$_col]['selected_value'] != '') {
											#check if there are multiple items
											$_attachments = explode("{::}",$_item_desc['cols'][$_col]['selected_value']);
											$_links_arr = array();
											foreach($_attachments AS $_filename) {
												#get folder path
												$_file_path = "/pc/cloudObjectData.php?object=" . 'uploads/charters/' . $data_project['project_id']."-".$_inner_item['item_id']."-".$_filename;
												$_links_arr[] = "<a target='_blank' href='".$_file_path."'>".$_filename."</a>";											
											}
											$_html = implode("<br>",$_links_arr);
										}
										
										$_item_desc['cols'][$_col]['selected_value'] = $_html;
									}
									elseif($_prev_var_type == 'datepicker' AND $_item_props[$_col]['source']=='brands')
									{ 
										$_temp = app_get_field_type( $_item_props[$_col]['source'],'', 'array' );
										
										$_values = json_decode($_item_desc['cols'][$_col]['selected_value'],true);
										$_html = '';
										foreach($_values AS $_brand_name => $_date) {
											if (trim($_date) !='')
												$_html .= $_temp[$_brand_name]['display_name'].': '.$_date.'<br/>';
										}
																				
										$_item_desc['cols'][$_col]['selected_value'] = $_html;
									}
									elseif($_prev_var_type == 'textbox' AND $_item_props[$_col]['source']=='brands')
									{ 
										$_temp = app_get_field_type( $_item_props[$_col]['source'],'', 'array' );
										
										$_values = json_decode($_item_desc['cols'][$_col]['selected_value'],true);
										$_html = '';
										foreach($_values AS $_brand_name => $_date) {
											if (trim($_date) !='') {
												if ($_col=="col_1" AND $_item_props['col_1']['class']=='brands_identical' AND $_brand_name=="brands_identical") {
													if ($_date=="on") {
														$_html .= '<i>Same as TELUS for all Brands: Yes</i><br/><br/>';
													}
												}
												else {
													$_html .= $_temp[$_brand_name]['display_name'].': '.$_date.'<br/>';
												}
											}
										}
																				
										$_item_desc['cols'][$_col]['selected_value'] = $_html;
									}
									elseif( $_prev_var_type == 'option' AND in_array($_item_props[$_col]['source'],array('trp_online_tool_projects','issues_tracker_projects')))
									{
										$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
										
										$_project_data = $_temp[$_item_desc['cols'][$_col]['selected_value']];
										$_selected_items = $_project_data['vendor_name'].' '.$_project_data['project_name'];
										
										if ($_project_data['brand_name'] !='') {
											$_selected_items .= " :: ". $_project_data['brand_name'];
										}
										
										$_item_desc['cols'][$_col]['selected_value'] = $_selected_items;
									}
									elseif( $_prev_var_type == 'option_brands')
									{
										$_temp = app_get_field_type( 'brands','', 'array' );
										
										$_values = json_decode($_item_desc['cols'][$_col]['selected_value'],true);
										
										$_html = '';
										//single brand or multibrand entry?
										if ($_values===false OR empty($_values)) {
											$_html = $_item_desc['cols'][$_col]['selected_value'];
										}
										else {
											foreach($_values AS $_brand_name => $_selected_value) {
												if (trim($_selected_value) !='')
													$_html .= $_temp[$_brand_name]['display_name'].': '.$_selected_value.'<br/>';
											}
										}
																				
										$_item_desc['cols'][$_col]['selected_value'] = $_html;
									}
									elseif( $_prev_var_type == 'option' AND $_item_props[$_col]['source']=='android_os_version')
									{
										$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
																				
										$_item_desc['cols'][$_col]['selected_value'] = $_temp[$_item_desc['cols'][$_col]['selected_value']];
									}
									elseif( $_prev_var_type == 'option' AND $_item_props[$_col]['source']=='device_family_parent')
									{
										#split vendor and project_id selected values
										$_sel_val = explode(",",$_item_desc['cols'][$_col]['selected_value']);
										
										#vendor value
										$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
																				
										$_item_desc['cols'][$_col]['selected_value'] = $_temp[$_sel_val[0]];
										
										#selected project
										if (isset($_sel_val[1])) {
											$_pData = app_projects_data($_sel_val[1]);
											$_item_desc['cols'][$_col]['selected_value'] .= " ".$_pData['project_name']." (".$_pData['commercial_name'].")";
										}
										
									}
									elseif($_prev_var_type == 'option_ca_bands' )
									{
										$_bands_by_id = app_get_field_type( $_item_props[$_col]['source'],null, 'array' );
										
										if ($_item_desc['cols'][$_col]['selected_value']['CA_counter'] == 'Not Applicable') {
											$_item_desc['cols'][$_col]['selected_value'] = 'Not Applicable';
										}
										elseif ($_item_desc['cols'][$_col]['selected_value']['CA_counter'] == '') {
											$_item_desc['cols'][$_col]['selected_value'] = '';
										}
										else {
											$i=1;
											$_selected_items = '';
											while ($i <= $_item_desc['cols'][$_col]['selected_value']['CA_counter']) {
												#CC#
												$_selected_items .= 'CA#: '.$i.'<br/>';
												#PCC
												$_selected_items .= 'PCC: '.$_bands_by_id[$_item_desc['cols'][$_col]['selected_value']['CA_selector'][$i]['b1']].' ';
												$_selected_items .= '<BR/>BW: '.$_item_desc['cols'][$_col]['selected_value']['CA_selector'][$i]['bw1'].'<br/>';
												#SCC
												if ($_bands_by_id[$_item_desc['cols'][$_col]['selected_value']['CA_selector'][$i]['b2']] != 'Not Applicable ( Not Applicable )') {
													$_selected_items .= 'SCC: '.$_bands_by_id[$_item_desc['cols'][$_col]['selected_value']['CA_selector'][$i]['b2']].' ';
													$_selected_items .= '<BR/>BW: '.$_item_desc['cols'][$_col]['selected_value']['CA_selector'][$i]['bw2'].'<br/>';
												}
												
												#SCC
												if ($_bands_by_id[$_item_desc['cols'][$_col]['selected_value']['CA_selector'][$i]['b3']] != 'Not Applicable ( Not Applicable )') {
													$_selected_items .= 'SCC: '.$_bands_by_id[$_item_desc['cols'][$_col]['selected_value']['CA_selector'][$i]['b3']].' ';
													$_selected_items .= '<BR/>BW: '.$_item_desc['cols'][$_col]['selected_value']['CA_selector'][$i]['bw3'].'<br/>';
												}
												
												$i++;
											}
											
											$_item_desc['cols'][$_col]['selected_value'] = $_selected_items;
										}
									}
									elseif($_prev_var_type == 'ca_excel') {									
										$_selected_items = $_item_desc['cols'][$_col]['selected_value'];
										
										#not supported?
										if ($_selected_items=="Not Supported") {
											$_html_output = $_selected_items;
										}
										else {
										
											$_html_output = '<input class="ca_excel" type="hidden" id="info-'.$_inner_item['item_id'].'-'.$_col.'" value=\''.$_selected_items.'\'/>';
											
											$_html_output .= '<div id="ca_excel_output-'.$_inner_item['item_id'].'" style="text-align: left;"></div>';
											
											$_html_output .= '
											<div style="padding-top: 10px;">
												<div style="width: 170px;text-align: left;text-align: center;" class="btn btn-success download_ca_excel_btn" id="ca_excel_download-'.$_inner_item['item_id'].'">'.string_get_word("Download Excel").' <i class="icon-download-alt icon-white"></i></div>
											</div>';
										}
										
										$_item_desc['cols'][$_col]['selected_value'] = $_html_output;
									}
									elseif($_prev_var_type == 'endc_excel') {									
										$_selected_items = $_item_desc['cols'][$_col]['selected_value'];
										
										#not supported?
										if ($_selected_items=="Not Supported") {
											$_html_output = $_selected_items;
										}
										else {
										
											$_html_output = '<input class="endc_excel" type="hidden" id="info-'.$_inner_item['item_id'].'-'.$_col.'" value=\''.$_selected_items.'\'/>';
											
											$_html_output .= '<div id="endc_excel_output-'.$_inner_item['item_id'].'" style="text-align: left;"></div>';
											
											$_html_output .= '
											<div style="padding-top: 10px;">
												<div style="width: 170px;text-align: left;text-align: center;" class="btn btn-success download_endc_excel_btn" id="endc_excel_download-'.$_inner_item['item_id'].'">'.string_get_word("Download Excel").' <i class="icon-download-alt icon-white"></i></div>
											</div>';
										}
										
										$_item_desc['cols'][$_col]['selected_value'] = $_html_output;
									}
									elseif($_prev_var_type == 'lte_band_excel') {									
										$_selected_items = $_item_desc['cols'][$_col]['selected_value'];
										
										#not supported?
										if ($_selected_items=="Not Supported") {
											$_html_output = $_selected_items;
										}
										else {
										
											$_html_output = '<input class="lte_band_excel" type="hidden" id="info-'.$_inner_item['item_id'].'-'.$_col.'" value=\''.$_selected_items.'\'/>';
											
											$_html_output .= '<div id="lte_band_excel_output-'.$_inner_item['item_id'].'" style="text-align: left;"></div>';
											
											$_html_output .= '
											<div style="padding-top: 10px;">
												<div style="width: 170px;text-align: left;text-align: center;" class="btn btn-success download_lte_band_excel_btn" id="lte_band_excel_download-'.$_inner_item['item_id'].'">'.string_get_word("Download Excel").' <i class="icon-download-alt icon-white"></i></div>
											</div>';
										}
										
										$_item_desc['cols'][$_col]['selected_value'] = $_html_output;
									}
									elseif($_prev_var_type == 'nr_band_excel') {									
										$_selected_items = $_item_desc['cols'][$_col]['selected_value'];
										
										#not supported?
										if ($_selected_items=="Not Supported") {
											$_html_output = $_selected_items;
										}
										else {
										
											$_html_output = '<input class="nr_band_excel" type="hidden" id="info-'.$_inner_item['item_id'].'-'.$_col.'" value=\''.$_selected_items.'\'/>';
											
											$_html_output .= '<div id="nr_band_excel_output-'.$_inner_item['item_id'].'" style="text-align: left;"></div>';
											
											$_html_output .= '
											<div style="padding-top: 10px;">
												<div style="width: 170px;text-align: left;text-align: center;" class="btn btn-success download_nr_band_excel_btn" id="nr_band_excel_download-'.$_inner_item['item_id'].'">'.string_get_word("Download Excel").' <i class="icon-download-alt icon-white"></i></div>
											</div>';
										}
										
										$_item_desc['cols'][$_col]['selected_value'] = $_html_output;
									}
								?>
								<td class="<?php echo $_class;?>" style="width:<?php echo (50/$_total_cols);?>%" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>"><?php echo $_item_desc['cols'][$_col]['selected_value'];?></td>
								<?php
									break;
									case('hide'):
								?>
								<!-- NONE -->
								<?php
									break;
									default:
								?>
									<td class="center <?php echo $_class;?>" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>"><?php echo app_get_field_type( $_info['var_type'] );?></td>
								<?php 
									break;
								?>
								<?php }#closes switch?>
								
								<?php }?>
								
								<?php if( (bool)$_cat_props['desc_field'] ){?>
								<td class="<?php echo $_class;?>"><?php echo $_inner_item['item_description'];?></td>
								<?php }?>					
							</tr>
						<?php }#ends foreach item in database?>
						<?php }else{ #no data in table.. maybe there is no TIER and / or Platform selected?>
							<div style="padding:10px;">
								<?php echo string_get_word('You must select a Tier and a Platform in the Summary tab in order to display this tab\'s options.');?>
							</div>
						<?php } ?>
							</table>
							</td>
							</tr>
						</tbody>
						</table>
						</div>
						<?php }?>
						<?php if( $preferences['group_preferences']['projects']['pc_v'] ){ ?>
						<!-- PC-V TAB -->
						<div class="tab-pane" id="tabs-pc_v">
							<div class="row-fluid">
								<div class="span12">
									<?php 
									// Only show button if we are in edit mode
									if( $preferences['group_preferences']['projects']['pc_v'] AND !$_project_view_only ){
									?>
									<button class="btn btn-success" name="button-bulk_pass_pcv_items" id="button-bulk_pass_pcv_items" type="button"><i class="icon-ok-sign icon-white"></i> <?php echo string_get_word("Pass PC-V on selected items");?></button>
									<?php }?>
									<!--MANUAL PC-V TABLE-->
									<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-bordered table-condensed" id="" style="width: 100%; word-wrap:break-all;white-space: normal;">
										<thead>
										<tr>
											<th style="background-color: #555555;color: #ffffff;font-size: 20px;padding: 10px;" colspan="6"><?php echo string_get_word("Validation against Test Results/Documents");?></th>
										</tr>
										<tr>
											<th style="background-color: #E0FFFF;" width="1%" class="sub-header blue">
												<input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="">
											</th>
											<th style="background-color: #E0FFFF;" width="1%" class="sub-header blue"><?php echo string_get_word("ID");?></th>
											<th style="background-color: #E0FFFF;" class="sub-header blue"><?php echo string_get_word("Specification");?></th>
											<th style="background-color: #E0FFFF;" width="1%" class="sub-header blue"><?php echo string_get_word("Data Verification");?></th>
											<th style="background-color: #E0FFFF;" width="30%" class="sub-header blue"><?php echo string_get_word("Device");?></th>
											<th style="background-color: #E0FFFF;" width="30%" class="sub-header blue"><?php echo string_get_word("Comment");?></th>
										</tr>
										</thead>
										<tbody>
											<?php foreach( $data_categories_items as $_inner_data => $_item_details ){
												foreach($_item_details as $_arr_id => $_inner_item) {
													//only include this field if it is NOT Log comparison field.
													if ($_inner_item['data_verification']==1 AND !isset($data_auto_pcv_items[$_inner_item['item_id']])) { 
														$_item_desc = json_decode($_inner_item['project_description'],true);
														$_item_props = json_decode($_inner_item['item_properties'],true);
													?>
														<tr class="master">
															<td class="<?php echo $_class;?>" style="" >
																<?php
																#do we have any values saved? if not, we disable the checkbox so user cannot bulk pass PC-V on this item.
																if (empty($_item_desc['cols']['col_1']['selected_value']) OR $_item_desc['cols']['col_1']['selected_value']=="") { ?>
																	<input type="checkbox" name="disabled-sel-all[]" id="disabled-sel-all-" class="disabled-sel-all" disabled>
																<?php 
																} else { ?>
																	<input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_inner_item['item_id'];?>" class="sel-all" value="<?php echo $_inner_item['item_id'];?>">
																<?php } ?>
															</td>
															<td class="<?php echo $_class;?>" style="" >
																<?php echo $_inner_item['item_id'];?>
															</td>
															
															<td class="<?php echo $_class;?>" style="">
																<?php echo $_inner_item['item_name']; ?>
																<?php echo ($_inner_item['mandatory']==1)?'<span style="font-weight: bold;color: #900C3F;">*</span>':'';?>
																<?php echo ( ($_item_props['col_1']['var_type']=='option_multiple' OR $_item_props['col_1']['var_type']=='option_multiple_id')?'<br/><span class="add-on"><i class="icon-info-sign"></i></span> ' . string_get_word('<em>CTRL+Click to select multiple</em>') . '' : '' );?>
															</td>
														
															<?php
																$_verification_pending = "";
																if ($_inner_item['data_verification_status']=='pass') {
																	$_btn_type = "btn-success";
																	$_icon_type = "icon-ok-sign";
																}elseif($_inner_item['data_verification_status']=='fail') {
																	$_btn_type = "btn-danger data_verification-failed";
																	$_icon_type = "icon-remove-sign";
																}else {
																	$_btn_type = "btn-info";
																	$_icon_type = "icon-question-sign";
																	
																	#if this item required data verification, change td background color to red
																	if ($_inner_item['data_verification']==1) {
																		$_verification_pending = " data_verification-pending";
																	}
																}
															?>
															<td class="center <?php echo $_class.$_verification_pending;?>" style="<?php echo ($_verification_pending=='')?'':"background-color: red;";?>" >		
															<button class="btn <?php echo $_btn_type?>"	id="data_verification-pc_v-<?php echo $_inner_item['item_id'];?>" type="button" rel='<?php echo $_inner_item['data_verification_history'];?>'><i class="<?php echo $_icon_type;?> icon-white"></i></button>
															</td>


															<?php 
															
															//Each column for this category
															
															foreach( $_item_props as $_col => $_info )
															{
																$_field_readonly = "readonly";
																$_prev_var_type = $_info['var_type'];
																$_info['var_type'] = 'read';
																
																
																$_selector  = ' item-'. $_inner_item['item_id'] . ( ($_info['class'])?' '.$_info['class']:'' );
																$_selector .= ((string)$_col=='col_1') ? ' item-sel-category-' . $_inner_item['category_id'] : '';
																$_selector .= ' items-tab-' . string_no_spaces( strtolower( $_item ), '-' );
																
																// #Open switch to determine object type
																
																switch( $_info['var_type'] ){
																	
																	case('read'):
																	if( $_prev_var_type == 'option_multiple' )
																	{
																		$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
																		$_selected_items = '';
																		foreach ( $_temp AS $key=> $item) {
																			if ( $_item_desc['cols'][$_col]['selected_value'] & $key ) {
																				$_selected_items .= $item.'<br />';
																			}
																		}
																		$_item_desc['cols'][$_col]['selected_value'] = $_selected_items;
																	}
																	elseif( $_prev_var_type == 'option_multiple_id' )
																	{
																		$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
																		$_selected_value = explode(",",$_item_desc['cols'][$_col]['selected_value']);
																		$_selected_items = '';
																		foreach ( $_temp AS $key=> $item) {
																			if ( in_array($key,$_selected_value)) {
																				$_selected_items .= $item.'<br />';
																			}
																		}
																		$_item_desc['cols'][$_col]['selected_value'] = $_selected_items;
																	}																	
																	elseif($_prev_var_type == 'image_upload' )
																	{ 
																		$_html = '';
																		if ($_item_desc['cols'][$_col]['selected_value'] != '') {
																			#GCP storage bucket path
																			$cloudThumbsPath = 'uploads/phones/';
																			$object = $cloudThumbsPath.$_item_desc['cols'][$_col]['selected_value'];
																			$_file_path = '/pc/cloudObjectData.php?object='. $object;
											
																			$_html = $_item_desc['cols'][$_col]['selected_value']."<img src='".$_file_path."' ?>";
																		}
																		
																		$_item_desc['cols'][$_col]['selected_value'] = $_html;
																	}
																	elseif($_prev_var_type == 'textbox' AND $_item_props[$_col]['source']=='brands')
																	{ 
																		$_temp = app_get_field_type( $_item_props[$_col]['source'],'', 'array' );
																		
																		$_values = json_decode($_item_desc['cols'][$_col]['selected_value'],true);
																		$_html = '';
																		foreach($_values AS $_brand_name => $_date) {
																			if (trim($_date) !='')
																				$_html .= $_temp[$_brand_name]['display_name'].': '.$_date.'<br/>';
																		}
																												
																		$_item_desc['cols'][$_col]['selected_value'] = $_html;
																	}
																	elseif( $_prev_var_type == 'option' AND in_array($_item_props[$_col]['source'],array('trp_online_tool_projects','issues_tracker_projects')))
																	{
																		$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
																		
																		$_project_data = $_temp[$_item_desc['cols'][$_col]['selected_value']];
																		$_selected_items = $_project_data['vendor_name'].' '.$_project_data['project_name'];
																		
																		if ($_project_data['brand_name'] !='') {
																			$_selected_items .= " :: ". $_project_data['brand_name'];
																		}
																		
																		$_item_desc['cols'][$_col]['selected_value'] = $_selected_items;
																	}
																	elseif( $_prev_var_type == 'option_brands')
																	{
																		$_temp = app_get_field_type( 'brands','', 'array' );
																		
																		$_values = json_decode($_item_desc['cols'][$_col]['selected_value'],true);
																		
																		$_html = '';
																		//single brand or multibrand entry?
																		if ($_values===false OR empty($_values)) {
																			$_html = $_item_desc['cols'][$_col]['selected_value'];
																		}
																		else {
																			foreach($_values AS $_brand_name => $_selected_value) {
																				if (trim($_selected_value) !='')
																					$_html .= $_temp[$_brand_name]['display_name'].': '.$_selected_value.'<br/>';
																			}
																		}
																												
																		$_item_desc['cols'][$_col]['selected_value'] = $_html;
																	}
																	elseif( $_prev_var_type == 'option' AND $_item_props[$_col]['source']=='android_os_version')
																	{
																		$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
																												
																		$_item_desc['cols'][$_col]['selected_value'] = $_temp[$_item_desc['cols'][$_col]['selected_value']];
																	}
																	elseif($_prev_var_type == 'lte_band_excel') {									
																		$_selected_items = $_item_desc['cols'][$_col]['selected_value'];
																		
																		#not supported?
																		if ($_selected_items=="Not Supported") {
																			$_html_output = $_selected_items;
																		}
																		else {
																		
																			$_html_output = '<input class="lte_band_excel" type="hidden" id="info-'.$_inner_item['item_id'].'-'.$_col.'" value=\''.$_selected_items.'\'/>';
																			
																			$_html_output .= '<div id="lte_band_excel_output-'.$_inner_item['item_id'].'" style="text-align: left;"></div>';
																			
																			$_html_output .= '
																			<div style="padding-top: 10px;">
																				<div style="width: 170px;text-align: left;text-align: center;" class="btn btn-success download_lte_band_excel_btn" id="lte_band_excel_download-'.$_inner_item['item_id'].'">'.string_get_word("Download Excel").' <i class="icon-download-alt icon-white"></i></div>
																			</div>';
																		}
																		
																		$_item_desc['cols'][$_col]['selected_value'] = $_html_output;
																	}
																	elseif($_prev_var_type == 'nr_band_excel') {									
																		$_selected_items = $_item_desc['cols'][$_col]['selected_value'];
																		
																		#not supported?
																		if ($_selected_items=="Not Supported") {
																			$_html_output = $_selected_items;
																		}
																		else {
																		
																			$_html_output = '<input class="nr_band_excel" type="hidden" id="info-'.$_inner_item['item_id'].'-'.$_col.'" value=\''.$_selected_items.'\'/>';
																			
																			$_html_output .= '<div id="nr_band_excel_output-'.$_inner_item['item_id'].'" style="text-align: left;"></div>';
																			
																			$_html_output .= '
																			<div style="padding-top: 10px;">
																				<div style="width: 170px;text-align: left;text-align: center;" class="btn btn-success download_nr_band_excel_btn" id="nr_band_excel_download-'.$_inner_item['item_id'].'">'.string_get_word("Download Excel").' <i class="icon-download-alt icon-white"></i></div>
																			</div>';
																		}
																		
																		$_item_desc['cols'][$_col]['selected_value'] = $_html_output;
																	}
																	elseif($_prev_var_type == 'endc_excel') {									
																		$_selected_items = $_item_desc['cols'][$_col]['selected_value'];
																		
																		#not supported?
																		if ($_selected_items=="Not Supported") {
																			$_html_output = $_selected_items;
																		}
																		else {
																		
																			$_html_output = '<input class="endc_excel" type="hidden" id="info-'.$_inner_item['item_id'].'-'.$_col.'" value=\''.$_selected_items.'\'/>';
																			
																			$_html_output .= '<div id="endc_excel_output-'.$_inner_item['item_id'].'" style="text-align: left;"></div>';
																			
																			$_html_output .= '
																			<div style="padding-top: 10px;">
																				<div style="width: 170px;text-align: left;text-align: center;" class="btn btn-success download_endc_excel_btn" id="endc_excel_download-'.$_inner_item['item_id'].'">'.string_get_word("Download Excel").' <i class="icon-download-alt icon-white"></i></div>
																			</div>';
																		}
																		
																		$_item_desc['cols'][$_col]['selected_value'] = $_html_output;
																	}
																	?>
																	<td class="<?php echo $_class;?>" style="word-break:break-all;" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>"><?php echo $_item_desc['cols'][$_col]['selected_value'];?></td>

																	<?php 
																	break;
																}#closes switch
															}
															?>															
														</tr>
													<?php 
													}
												}
											} ?>
										</tbody>
									</table>
									<!--LOG COMPARE TABLE-->
									<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-bordered table-condensed" id="" style="width: 100%; word-wrap:break-all;white-space: normal;">
										<thead>
										<tr>
											<th style="background-color: #555555;color: #ffffff;font-size: 20px;padding: 10px;" colspan="9"><?php echo string_get_word("Device Specs VS Logs");?></th>
										</tr>
										<tr >
											<th style="background-color: #87CEEB;text-align: center;" colspan="6"><?php echo string_get_word("Device Specification");?></th>
											<th style="background-color: #DEB887;text-align: center;" colspan="3"><?php echo string_get_word("Log Value");?></th>
										</tr>
										<tr>
											<th style="background-color: #E0FFFF;" width="1%" class="sub-header blue">
												<input type="checkbox" name="sel-all-log-trigger" id="sel-all-log-trigger" class="">
											</th>
											<th style="background-color: #E0FFFF;" width="1%" class="sub-header blue"><?php echo string_get_word("ID");?></th>
											<th style="background-color: #E0FFFF;" class="sub-header blue"><?php echo string_get_word("Specification");?></th>
											<th style="background-color: #E0FFFF;" width="1%" class="sub-header blue"><?php echo string_get_word("Data Verification");?></th>
											<th style="background-color: #E0FFFF;" width="18%" class="sub-header blue"><?php echo string_get_word("Device");?></th>
											<th style="background-color: #E0FFFF;" width="18%" class="sub-header blue"><?php echo string_get_word("Comment");?></th>
											<th style="background-color: #FFEBCD;" width="1%" class="sub-header blue"><?php echo string_get_word("ID");?></th>
											<th style="background-color: #FFEBCD;" width="18%" class="sub-header blue"><?php echo string_get_word("Device");?></th>
											<th style="background-color: #FFEBCD;" width="18%" class="sub-header blue"><?php echo string_get_word("Comment");?></th>
										</tr>
										</thead>
										<tbody>
											<?php foreach( $data_categories_items as $_inner_data => $_item_details ){
												foreach($_item_details as $_arr_id => $_inner_item) {
													//only include this field if it is Log comparison field.
													if ($_inner_item['data_verification']==1 AND isset($data_auto_pcv_items[$_inner_item['item_id']])) { 
														$_item_desc = json_decode($_inner_item['project_description'],true);
														$_item_props = json_decode($_inner_item['item_properties'],true);
													?>
														<tr class="master">
															<td class="<?php echo $_class;?>" style="" >
															<?php 
																#do we have any values saved? if not, we disable the checkbox so user cannot bulk pass PC-V on this item.
																if (empty($_item_desc['cols']['col_1']['selected_value']) OR $_item_desc['cols']['col_1']['selected_value']=="") { ?>
																	<input type="checkbox" name="disabled-sel-all[]" id="disabled-sel-all-" class="disabled-sel-all" disabled>
																<?php 
																} else { ?>
																	<input type="checkbox" name="sel-all-log[]" id="sel-all-log-<?php echo $_inner_item['item_id'];?>" class="sel-all-log" value="<?php echo $_inner_item['item_id'];?>">
																<?php } ?>
																
																
															</td>
															<td class="<?php echo $_class;?>" style="" >
																<?php echo $_inner_item['item_id'];?>
															</td>
															
															<td class="<?php echo $_class;?>" style="">
																<?php echo $_inner_item['item_name']; ?>
																<?php echo ($_inner_item['mandatory']==1)?'<span style="font-weight: bold;color: #900C3F;">*</span>':'';?>
																<?php echo ( ($_item_props['col_1']['var_type']=='option_multiple' OR $_item_props['col_1']['var_type']=='option_multiple_id')?'<br/><span class="add-on"><i class="icon-info-sign"></i></span> ' . string_get_word('<em>CTRL+Click to select multiple</em>') . '' : '' );?>
															</td>
														
															<?php
																$_verification_pending = "";
																if ($_inner_item['data_verification_status']=='pass') {
																	$_btn_type = "btn-success";
																	$_icon_type = "icon-ok-sign";
																}elseif($_inner_item['data_verification_status']=='fail') {
																	$_btn_type = "btn-danger data_verification-failed";
																	$_icon_type = "icon-remove-sign";
																}else {
																	$_btn_type = "btn-info";
																	$_icon_type = "icon-question-sign";
																	
																	#if this item required data verification, change td background color to red
																	if ($_inner_item['data_verification']==1) {
																		$_verification_pending = " data_verification-pending";
																	}
																}
															?>
															<td class="center <?php echo $_class.$_verification_pending." ".$_class.$_verification_pending."-".$_inner_item['item_id'];?>" style="<?php echo ($_verification_pending=='')?'':"background-color: red;";?>" >		
															<button class="btn <?php echo $_btn_type?>"	id="data_verification-pc_v-<?php echo $_inner_item['item_id'];?>" type="button" rel='<?php echo $_inner_item['data_verification_history'];?>'><i class="<?php echo $_icon_type;?> icon-white"></i></button>
															</td>


															<?php 
															
															//Each column for this category
															
															foreach( $_item_props as $_col => $_info )
															{
																$_field_readonly = "readonly";
																$_prev_var_type = $_info['var_type'];
																$_info['var_type'] = 'read';
																
																
																$_selector  = ' item-'. $_inner_item['item_id'] . ( ($_info['class'])?' '.$_info['class']:'' );
																$_selector .= ((string)$_col=='col_1') ? ' item-sel-category-' . $_inner_item['category_id'] : '';
																$_selector .= ' items-tab-' . string_no_spaces( strtolower( $_item ), '-' );
																
																// #Open switch to determine object type
																
																switch( $_info['var_type'] ){
																	
																	case('read'):
																	if( $_prev_var_type == 'option_multiple' )
																	{
																		$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
																		$_selected_items = '';
																		foreach ( $_temp AS $key=> $item) {
																			if ( $_item_desc['cols'][$_col]['selected_value'] & $key ) {
																				$_selected_items .= $item.'<br />';
																			}
																		}
																		$_item_desc['cols'][$_col]['selected_value'] = $_selected_items;
																	}
																	elseif( $_prev_var_type == 'option_multiple_id' )
																	{
																		$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
																		$_selected_value = explode(",",$_item_desc['cols'][$_col]['selected_value']);
																		$_selected_items = '';
																		foreach ( $_temp AS $key=> $item) {
																			if ( in_array($key,$_selected_value)) {
																				$_selected_items .= $item.'<br />';
																			}
																		}
																		$_item_desc['cols'][$_col]['selected_value'] = $_selected_items;
																	}																	
																	elseif($_prev_var_type == 'image_upload' )
																	{ 
																		$_html = '';
																		if ($_item_desc['cols'][$_col]['selected_value'] != '') {
																			$_html = $_item_desc['cols'][$_col]['selected_value']."<img src='".http_get_link('uploads/phones/',array(),'','permalink').$_item_desc['cols'][$_col]['selected_value']."' ?>";
																		}
																		
																		$_item_desc['cols'][$_col]['selected_value'] = $_html;
																	}
																	elseif($_prev_var_type == 'textbox' AND $_item_props[$_col]['source']=='brands')
																	{ 
																		$_temp = app_get_field_type( $_item_props[$_col]['source'],'', 'array' );
																		
																		$_values = json_decode($_item_desc['cols'][$_col]['selected_value'],true);
																		$_html = '';
																		foreach($_values AS $_brand_name => $_date) {
																			if (trim($_date) !='')
																				$_html .= $_temp[$_brand_name]['display_name'].': '.$_date.'<br/>';
																		}
																												
																		$_item_desc['cols'][$_col]['selected_value'] = $_html;
																	}
																	elseif( $_prev_var_type == 'option' AND in_array($_item_props[$_col]['source'],array('trp_online_tool_projects','issues_tracker_projects')))
																	{
																		$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
																		
																		$_project_data = $_temp[$_item_desc['cols'][$_col]['selected_value']];
																		$_selected_items = $_project_data['vendor_name'].' '.$_project_data['project_name'];
																		
																		if ($_project_data['brand_name'] !='') {
																			$_selected_items .= " :: ". $_project_data['brand_name'];
																		}
																		
																		$_item_desc['cols'][$_col]['selected_value'] = $_selected_items;
																	}
																	elseif( $_prev_var_type == 'option_brands')
																	{
																		$_temp = app_get_field_type( 'brands','', 'array' );
																		
																		$_values = json_decode($_item_desc['cols'][$_col]['selected_value'],true);
																		
																		$_html = '';
																		//single brand or multibrand entry?
																		if ($_values===false OR empty($_values)) {
																			$_html = $_item_desc['cols'][$_col]['selected_value'];
																		}
																		else {
																			foreach($_values AS $_brand_name => $_selected_value) {
																				if (trim($_selected_value) !='')
																					$_html .= $_temp[$_brand_name]['display_name'].': '.$_selected_value.'<br/>';
																			}
																		}
																												
																		$_item_desc['cols'][$_col]['selected_value'] = $_html;
																	}
																	elseif( $_prev_var_type == 'option' AND $_item_props[$_col]['source']=='android_os_version')
																	{
																		$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
																												
																		$_item_desc['cols'][$_col]['selected_value'] = $_temp[$_item_desc['cols'][$_col]['selected_value']];
																	}
																	elseif($_prev_var_type == 'lte_band_excel') {									
																		$_selected_items = $_item_desc['cols'][$_col]['selected_value'];
																		
																		#not supported?
																		if ($_selected_items=="Not Supported") {
																			$_html_output = $_selected_items;
																		}
																		else {
																		
																			$_html_output = '<input class="lte_band_excel" type="hidden" id="info-'.$_inner_item['item_id'].'-'.$_col.'" value=\''.$_selected_items.'\'/>';
																			
																			$_html_output .= '<div id="lte_band_excel_output-'.$_inner_item['item_id'].'" style="text-align: left;"></div>';
																			
																			$_html_output .= '
																			<div style="padding-top: 10px;">
																				<div style="width: 170px;text-align: left;text-align: center;" class="btn btn-success download_lte_band_excel_btn" id="lte_band_excel_download-'.$_inner_item['item_id'].'">'.string_get_word("Download Excel").' <i class="icon-download-alt icon-white"></i></div>
																			</div>';
																		}
																		
																		$_item_desc['cols'][$_col]['selected_value'] = $_html_output;
																	}
																	elseif($_prev_var_type == 'nr_band_excel') {									
																		$_selected_items = $_item_desc['cols'][$_col]['selected_value'];
																		
																		#not supported?
																		if ($_selected_items=="Not Supported") {
																			$_html_output = $_selected_items;
																		}
																		else {
																		
																			$_html_output = '<input class="nr_band_excel" type="hidden" id="info-'.$_inner_item['item_id'].'-'.$_col.'" value=\''.$_selected_items.'\'/>';
																			
																			$_html_output .= '<div id="nr_band_excel_output-'.$_inner_item['item_id'].'" style="text-align: left;"></div>';
																			
																			$_html_output .= '
																			<div style="padding-top: 10px;">
																				<div style="width: 170px;text-align: left;text-align: center;" class="btn btn-success download_nr_band_excel_btn" id="nr_band_excel_download-'.$_inner_item['item_id'].'">'.string_get_word("Download Excel").' <i class="icon-download-alt icon-white"></i></div>
																			</div>';
																		}
																		
																		$_item_desc['cols'][$_col]['selected_value'] = $_html_output;
																	}
																	elseif($_prev_var_type == 'endc_excel') {									
																		$_selected_items = $_item_desc['cols'][$_col]['selected_value'];
																		
																		#not supported?
																		if ($_selected_items=="Not Supported") {
																			$_html_output = $_selected_items;
																		}
																		else {
																		
																			$_html_output = '<input class="endc_excel" type="hidden" id="info-'.$_inner_item['item_id'].'-'.$_col.'" value=\''.$_selected_items.'\'/>';
																			
																			$_html_output .= '<div id="endc_excel_output-'.$_inner_item['item_id'].'" style="text-align: left;"></div>';
																			
																			$_html_output .= '
																			<div style="padding-top: 10px;">
																				<div style="width: 170px;text-align: left;text-align: center;" class="btn btn-success download_endc_excel_btn" id="endc_excel_download-'.$_inner_item['item_id'].'">'.string_get_word("Download Excel").' <i class="icon-download-alt icon-white"></i></div>
																			</div>';
																		}
																		
																		$_item_desc['cols'][$_col]['selected_value'] = $_html_output;
																	}
																	?>
																	<td class="<?php echo $_class;?>" style="word-break:break-all;" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>" id="pc_v_field-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>"><?php echo $_item_desc['cols'][$_col]['selected_value'];?></td>

																	<?php 
																	break;
																}#closes switch
															}
															
															//Auto Log fields comparison against auto log items
															if (isset($data_auto_pcv_items[$_inner_item['item_id']])) { 
																$_log_item_id = $data_auto_pcv_items[$_inner_item['item_id']];
																?>
																
																<td class="<?php echo $_class;?>" style="" ><?php echo $_log_item_id;?></td>
																
																<?php
																#do we have data for this item?
																if (isset($data_auto_log_items[$_log_item_id])) { ?>
																<td class="<?php echo $_class;?>" style="" id="pc_v_field-<?php echo $_log_item_id;?>-col_1"><?php 
																#log item data
																$_log_item_id = $data_auto_pcv_items[$_inner_item['item_id']];
																$_log_item_data = $data_auto_log_items[$_log_item_id];
																$_log_item_desc = json_decode($_log_item_data['project_description'],true);
																$_log_item_prop = json_decode($_log_item_data['item_properties'],true);
																$_log_item_var_type = $_log_item_prop['col_1']['var_type'];
																
																if ($_log_item_var_type == 'lte_band_excel') {
																	$_selected_items = $_log_item_desc['cols']['col_1']['selected_value'];

																	#not supported?
																	if ($_selected_items=="Not Supported") {
																		$_html_output = $_selected_items;
																	}
																	else {
																		$_html_output = "<p><div>#1204</div>";
																		$_html_output .= '<input class="lte_band_excel" type="hidden" id="info-pcv_'.$_log_item_id.'-1" value=\''.$_selected_items.'\'/>';
																		$_html_output .= '<div id="lte_band_excel_output-pcv_'.$_log_item_id.'" style="text-align: left;"></div>';
																		$_html_output .= "</p>";
																		
																		#if this is #1204, we want to show 1205 and 1206 as well
																		
																		#1205
																		$_log_item_id = 1205;
																		$_log_item_data = $data_auto_log_items[$_log_item_id];
																		$_log_item_desc = json_decode($_log_item_data['project_description'],true);
																		$_selected_items = $_log_item_desc['cols']['col_1']['selected_value'];
																		
																		$_html_output .= "<p><div>#".$_log_item_id."</div>";
																		if ($_selected_items=="Not Supported") {
																			$_html_output .= $_selected_items;
																		} else {
																			$_html_output .= '<input class="lte_band_excel" type="hidden" id="info-pcv_'.$_log_item_id.'-1" value=\''.$_selected_items.'\'/>';
																			$_html_output .= '<div id="lte_band_excel_output-pcv_'.$_log_item_id.'" style="text-align: left;"></div>';
																		}
																		$_html_output .= "</p>";
																		
																		#1206
																		$_log_item_id = 1206;
																		$_log_item_data = $data_auto_log_items[$_log_item_id];
																		$_log_item_desc = json_decode($_log_item_data['project_description'],true);
																		$_selected_items = $_log_item_desc['cols']['col_1']['selected_value'];
																		
																		$_html_output .= "<p><div>#".$_log_item_id."</div>";
																		if ($_selected_items=="Not Supported") {
																			$_html_output .= $_selected_items;
																		} else {
																			$_html_output .= '<input class="lte_band_excel" type="hidden" id="info-pcv_'.$_log_item_id.'-1" value=\''.$_selected_items.'\'/>';
																			$_html_output .= '<div id="lte_band_excel_output-pcv_'.$_log_item_id.'" style="text-align: left;"></div>';
																		}
																		$_html_output .= "</p>";
																	}
																	
																	echo $_html_output;
																} elseif($_log_item_var_type == 'nr_band_excel') {	
																	$_selected_items = $_log_item_desc['cols']['col_1']['selected_value'];
																	
																	#not supported?
																	if ($_selected_items=="Not Supported") {
																		$_html_output = $_selected_items;
																	}
																	else {
																		$_html_output = "<p>";
																		$_html_output .= '<input class="nr_band_excel" type="hidden" id="info-pcv_'.$_log_item_id.'-1" value=\''.$_selected_items.'\'/>';
																		$_html_output .= '<div id="nr_band_excel_output-pcv_'.$_log_item_id.'" style="text-align: left;"></div>';
																		$_html_output .= "</p>";
																	}
																	
																	echo $_html_output;
																} else {
																	echo $_log_item_desc['cols']['col_1']['selected_value'];
																}															
																?></td>
																
																<td class="<?php echo $_class;?>" style="">
																	<?php echo $_log_item_desc['cols']['col_2']['selected_value'];?>
																</td>
																<?php } else { ?>
																	<td></td>
																	<td></td>
																<?php } ?>
															<?php }	else { ?>
																<td></td>
																<td></td>
																<td></td>
															<?php
															}
															?>															
														</tr>
													<?php 
													}
												}
											} 
											
											#do we have negative test cases?
											if (count((array)$data_negative_log_items) > 0) {
												?>
												<tr >
													<th style="background-color: #C0C0C0;text-align: center;" colspan="9"><?php echo string_get_word("Negative Test Cases");?></th>
												</tr>
												<tr>
													<th style="background-color: #E0FFFF;"  class="sub-header blue">
														
													</th>
													<th style="background-color: #E0FFFF;" class="sub-header blue"><?php echo string_get_word("ID");?></th>
													<th style="background-color: #E0FFFF;" class="sub-header blue" colspan="2"><?php echo string_get_word("Specification");?></th>
													
													<th style="background-color: #E0FFFF;" class="sub-header blue" colspan="1"><?php echo string_get_word("Device");?></th>
													<th style="background-color: #E0FFFF;" class="sub-header blue" colspan="2"><?php echo string_get_word("Comment");?></th>
													<th style="background-color: #FFEBCD;" class="sub-header blue"><?php echo string_get_word("Expected Result");?></th>
													<th style="background-color: #FFEBCD;" class="sub-header blue"><?php echo string_get_word("Negative Test Result");?></th>
												</tr>
											
												<?php
												
												//items for negative tests
												foreach($data_negative_log_items as $_arr_id => $_inner_item) {											
													$_item_desc = json_decode($_inner_item['project_description'],true);
													$_item_props = json_decode($_inner_item['item_properties'],true);
												?>
													<tr class="master">
														<td class="<?php echo $_class;?>" style="" >
															
														</td>
														<td class="<?php echo $_class;?>" style="" >
															<?php echo $_inner_item['item_id'];?>
														</td>
														<td class="<?php echo $_class;?>" style="" colspan="2">
															<?php echo $_inner_item['item_name']; ?>
															<?php echo ($_inner_item['mandatory']==1)?'<span style="font-weight: bold;color: #900C3F;">*</span>':'';?>
														</td>
														<?php 
														
														//Each column for this category
														$_negative_test_result = "";
														foreach( $_item_props as $_col => $_info )
														{
															$_field_readonly = "readonly";
															$_prev_var_type = $_info['var_type'];
															$_info['var_type'] = 'read';
															
															
															$_selector  = ' item-'. $_inner_item['item_id'] . ( ($_info['class'])?' '.$_info['class']:'' );
															$_selector .= ((string)$_col=='col_1') ? ' item-sel-category-' . $_inner_item['category_id'] : '';
															$_selector .= ' items-tab-' . string_no_spaces( strtolower( $_item ), '-' );
															
															// #Open switch to determine object type
															
															switch( $_info['var_type'] ){
																
																case('read'):
																if( $_prev_var_type == 'option_multiple' )
																{
																	$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
																	$_selected_items = '';
																	foreach ( $_temp AS $key=> $item) {
																		if ( $_item_desc['cols'][$_col]['selected_value'] & $key ) {
																			$_selected_items .= $item.'<br />';
																		}
																	}
																	$_item_desc['cols'][$_col]['selected_value'] = $_selected_items;
																}
																elseif( $_prev_var_type == 'option_multiple_id' )
																{
																	$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
																	$_selected_value = explode(",",$_item_desc['cols'][$_col]['selected_value']);
																	$_selected_items = '';
																	foreach ( $_temp AS $key=> $item) {
																		if ( in_array($key,$_selected_value)) {
																			$_selected_items .= $item.'<br />';
																		}
																	}
																	$_item_desc['cols'][$_col]['selected_value'] = $_selected_items;
																}																	
																elseif($_prev_var_type == 'image_upload' )
																{ 
																	$_html = '';
																	if ($_item_desc['cols'][$_col]['selected_value'] != '') {
																		$_html = $_item_desc['cols'][$_col]['selected_value']."<img src='".http_get_link('uploads/phones/',array(),'','permalink').$_item_desc['cols'][$_col]['selected_value']."' ?>";
																	}
																	
																	$_item_desc['cols'][$_col]['selected_value'] = $_html;
																}
																elseif($_prev_var_type == 'textbox' AND $_item_props[$_col]['source']=='brands')
																{ 
																	$_temp = app_get_field_type( $_item_props[$_col]['source'],'', 'array' );
																	
																	$_values = json_decode($_item_desc['cols'][$_col]['selected_value'],true);
																	$_html = '';
																	foreach($_values AS $_brand_name => $_date) {
																		if (trim($_date) !='')
																			$_html .= $_temp[$_brand_name]['display_name'].': '.$_date.'<br/>';
																	}
																											
																	$_item_desc['cols'][$_col]['selected_value'] = $_html;
																}
																elseif( $_prev_var_type == 'option' AND in_array($_item_props[$_col]['source'],array('trp_online_tool_projects','issues_tracker_projects')))
																{
																	$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
																	
																	$_project_data = $_temp[$_item_desc['cols'][$_col]['selected_value']];
																	$_selected_items = $_project_data['vendor_name'].' '.$_project_data['project_name'];
																	
																	if ($_project_data['brand_name'] !='') {
																		$_selected_items .= " :: ". $_project_data['brand_name'];
																	}
																	
																	$_item_desc['cols'][$_col]['selected_value'] = $_selected_items;
																}
																elseif( $_prev_var_type == 'option_brands')
																{
																	$_temp = app_get_field_type( 'brands','', 'array' );
																	
																	$_values = json_decode($_item_desc['cols'][$_col]['selected_value'],true);
																	
																	$_html = '';
																	//single brand or multibrand entry?
																	if ($_values===false OR empty($_values)) {
																		$_html = $_item_desc['cols'][$_col]['selected_value'];
																	}
																	else {
																		foreach($_values AS $_brand_name => $_selected_value) {
																			if (trim($_selected_value) !='')
																				$_html .= $_temp[$_brand_name]['display_name'].': '.$_selected_value.'<br/>';
																		}
																	}
																											
																	$_item_desc['cols'][$_col]['selected_value'] = $_html;
																}
																elseif( $_prev_var_type == 'option' AND $_item_props[$_col]['source']=='android_os_version')
																{
																	$_temp = app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'], 'array' );
																											
																	$_item_desc['cols'][$_col]['selected_value'] = $_temp[$_item_desc['cols'][$_col]['selected_value']];
																}
																elseif($_prev_var_type == 'lte_band_excel') {									
																	$_selected_items = $_item_desc['cols'][$_col]['selected_value'];
																	
																	#not supported?
																	if ($_selected_items=="Not Supported") {
																		$_html_output = $_selected_items;
																	}
																	else {
																	
																		$_html_output = '<input class="lte_band_excel" type="hidden" id="info-'.$_inner_item['item_id'].'-'.$_col.'" value=\''.$_selected_items.'\'/>';
																		
																		$_html_output .= '<div id="lte_band_excel_output-'.$_inner_item['item_id'].'" style="text-align: left;"></div>';
																		
																		$_html_output .= '
																		<div style="padding-top: 10px;">
																			<div style="width: 170px;text-align: left;text-align: center;" class="btn btn-success download_lte_band_excel_btn" id="lte_band_excel_download-'.$_inner_item['item_id'].'">'.string_get_word("Download Excel").' <i class="icon-download-alt icon-white"></i></div>
																		</div>';
																	}
																	
																	$_item_desc['cols'][$_col]['selected_value'] = $_html_output;
																}
																elseif($_prev_var_type == 'nr_band_excel') {									
																	$_selected_items = $_item_desc['cols'][$_col]['selected_value'];
																	
																	#not supported?
																	if ($_selected_items=="Not Supported") {
																		$_html_output = $_selected_items;
																	}
																	else {
																	
																		$_html_output = '<input class="nr_band_excel" type="hidden" id="info-'.$_inner_item['item_id'].'-'.$_col.'" value=\''.$_selected_items.'\'/>';
																		
																		$_html_output .= '<div id="nr_band_excel_output-'.$_inner_item['item_id'].'" style="text-align: left;"></div>';
																		
																		$_html_output .= '
																		<div style="padding-top: 10px;">
																			<div style="width: 170px;text-align: left;text-align: center;" class="btn btn-success download_nr_band_excel_btn" id="nr_band_excel_download-'.$_inner_item['item_id'].'">'.string_get_word("Download Excel").' <i class="icon-download-alt icon-white"></i></div>
																		</div>';
																	}
																	
																	$_item_desc['cols'][$_col]['selected_value'] = $_html_output;
																}
																elseif($_prev_var_type == 'endc_excel') {									
																	$_selected_items = $_item_desc['cols'][$_col]['selected_value'];
																	
																	#not supported?
																	if ($_selected_items=="Not Supported") {
																		$_html_output = $_selected_items;
																	}
																	else {
																	
																		$_html_output = '<input class="endc_excel" type="hidden" id="info-'.$_inner_item['item_id'].'-'.$_col.'" value=\''.$_selected_items.'\'/>';
																		
																		$_html_output .= '<div id="endc_excel_output-'.$_inner_item['item_id'].'" style="text-align: left;"></div>';
																		
																		$_html_output .= '
																		<div style="padding-top: 10px;">
																			<div style="width: 170px;text-align: left;text-align: center;" class="btn btn-success download_endc_excel_btn" id="endc_excel_download-'.$_inner_item['item_id'].'">'.string_get_word("Download Excel").' <i class="icon-download-alt icon-white"></i></div>
																		</div>';
																	}
																	
																	$_item_desc['cols'][$_col]['selected_value'] = $_html_output;
																}
																?>
																<td class="<?php echo $_class;?>" style="word-break:break-all;" colspan="<?php echo ($_col=='col_1')?'1':'2';?>" id="pc_v_field-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>"><?php echo $_item_desc['cols'][$_col]['selected_value'];?></td>

																<?php 
																
																#get negative test result
																if ( $_col=='col_1') {
																	if ($_item_desc['cols'][$_col]['selected_value'] == $data_negative_test_items[$_inner_item['item_id']]) {
																		$_negative_test_result = "Pass";
																	}
																	elseif (empty($_item_desc['cols'][$_col]['selected_value'])) {
																		$_negative_test_result = "Undetermined";
																	}
																	else {
																		$_negative_test_result = "Fail";
																	}
																}
																break;
															}#closes switch
															
															
														}
														?>	
														<td class="<?php echo $_class;?>" style="" >
															<?php echo $data_negative_test_items[$_inner_item['item_id']];
															?>
														</td>
														<?php
															#check test result
															
														?>
														<td class="<?php echo $_class;?>" style="<?php echo ($_negative_test_result=='Fail')?'background-color: red;color: white;font-weight: bold;':'';?>" >
															<? 
																echo $_negative_test_result;
															?>
														</td>													
													</tr>
													<?php 
													
												}	
											}												
											?>
										</tbody>
									</table>
								</div>
							</div>
						</div>
						<?php }?>
						<!-- PC-V TAB END -->
						<?php if( $preferences['group_preferences']['projects']['show_lte_bands_table'] ){ ?>
						<!-- LTE BANDS TAB -->
						<div class="tab-pane" id="tabs-lte_bands_table">
							<div class="row-fluid">
								<div class="span12">
									<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-bordered table-condensed table-striped " id="">
										<thead>
											<tr>
												<th><?php echo string_get_word('LTE Bands Support');?></th>
												<th style='text-align: center;width: 10%;'><?php echo string_get_word('MIMO');?></th>
												<th style='text-align: center;width: 10%;'><?php echo string_get_word('OEM<br/>(#928)');?></th>
												<th style='text-align: center;width: 10%;'><?php echo string_get_word('PTCRB<br/>(#1158)');?></th>
												<th style='text-align: center;width: 10%;'><?php echo string_get_word('TELUS Validated<br/>(#1160)');?></th>
												<th style='text-align: center;width: 10%;'><?php echo string_get_word('UE CAP<br/>').((empty($data_lte_bands_items['item_excel'][1204]['selected_value']) AND isset($data_lte_bands_items['item'][1159]))?' (#1159)':' (#1204-1206,1238)');?></th>									
												<th style='text-align: center;width: 10%;'><?php echo string_get_word('Home<br/>(#1204)');?></th>
												<th style='text-align: center;width: 10%;'><?php echo string_get_word('Asia<br/>(#1205)');?></th>
												<th style='text-align: center;width: 10%;'><?php echo string_get_word('Europe<br/>(#1206)');?></th>
												<th style='text-align: center;width: 10%;'><?php echo string_get_word('USA<br/>(#1238)');?></th>
											</tr>
										</thead>
										<tbody>
											<?php foreach($data_lte_bands_items['master_list'] AS $_key => $_band_data) { 
												$_band_name = $_band_data['band_name'];
												
												#skip the row if this band = Not Applicable
												if (strpos($_band_name, "N/A") === false) {
												?>
												<tr>
													<td><?php echo $_band_name;?></td>
													<td  style='text-align: center;'><?php echo $_band_data['mimo'];?></td>
													<?php
														#928
														if (in_array($_band_data['band_name'],(array)$data_lte_bands_items['item'][928]['selected_value'])) {
														?>
															<td style='text-align: center;'>
																<span class="badge badge-success"><i class="icon-ok icon-white"></i></span>
															</td>
														<?php 
														} else { 
														?>
															<td style='text-align: center;'>
																<span class="badge badge-important"><i class="icon-remove icon-white"></i></span>
															</td>
														<?php 
														}
														
														#1158
														if (in_array($_band_data['band_name'],(array)$data_lte_bands_items['item'][1158]['selected_value'])) {
														?>
															<td style='text-align: center;'>
																<span class="badge badge-success"><i class="icon-ok icon-white"></i></span>
															</td>
														<?php 
														} else { 
														?>
															<td style='text-align: center;'>
																<span class="badge badge-important"><i class="icon-remove icon-white"></i></span>
															</td>
														<?php 
														}
														
														#1160
														if (in_array($_band_data['band_name'],(array)$data_lte_bands_items['item'][1160]['selected_value'])) {
														?>
															<td style='text-align: center;'>
																<span class="badge badge-success"><i class="icon-ok icon-white"></i></span>
															</td>
														<?php 
														} else { 
														?>
															<td style='text-align: center;'>
																<span class="badge badge-important"><i class="icon-remove icon-white"></i></span>
															</td>
														<?php 
														}
														
														#1204-1206,1238 or 1159?
														if (!empty($data_lte_bands_items['master_list_ue_cap_log'])) {
															$_selected_data = $data_lte_bands_items['master_list_ue_cap_log'];
															
															if (isset($_selected_data[$_key])) {
															?>
																<td style='text-align: center;'>
																	<span class="badge badge-success"><i class="icon-ok icon-white"></i></span>
																</td>
															<?php 
															} else { 
															?>
																<td style='text-align: center;'>
																	<span class="badge badge-important"><i class="icon-remove icon-white"></i></span>
																</td>
															<?php 
															}
														}
														else {
															$_selected_data = $data_lte_bands_items['item'][1159]['selected_value'];
															
															if (in_array($_band_data['band_name'],(array)$_selected_data)) {
															?>
																<td style='text-align: center;'>
																	<span class="badge badge-success"><i class="icon-ok icon-white"></i></span>
																</td>
															<?php 
															} else { 
															?>
																<td style='text-align: center;'>
																	<span class="badge badge-important"><i class="icon-remove icon-white"></i></span>
																</td>
															<?php 
															}
														}
														
														

														#1204
														if (!empty($data_lte_bands_items['item_excel'][1204]['selected_value'])) {
															if (isset($data_lte_bands_items['item_excel'][1204]['selected_value'][$_key])) {
															?>
																<td style='text-align: center;'>
																	<span class="badge badge-success"><i class="icon-ok icon-white"></i></span>
																</td>
															<?php 
															} else { 
															?>
																<td style='text-align: center;'>
																	<span class="badge badge-important"><i class="icon-remove icon-white"></i></span>
																</td>
															<?php 
															}
														} else {
														?>
															<td style='text-align: center;'>
																<span class="badge badge-info"><i class="icon-question-sign icon-white"></i></span>
															</td>
														<?php
														}
														
														#1205
														if (!empty($data_lte_bands_items['item_excel'][1205]['selected_value'])) {
															if (isset($data_lte_bands_items['item_excel'][1205]['selected_value'][$_key])) {
															?>
																<td style='text-align: center;'>
																	<span class="badge badge-success"><i class="icon-ok icon-white"></i></span>
																</td>
															<?php 
															} else { 
															?>
																<td style='text-align: center;'>
																	<span class="badge badge-important"><i class="icon-remove icon-white"></i></span>
																</td>
															<?php 
															}
														} else {
														?>
															<td style='text-align: center;'>
																<span class="badge badge-info"><i class="icon-question-sign icon-white"></i></span>
															</td>
														<?php
														}
														
														#1206
														if (!empty($data_lte_bands_items['item_excel'][1206]['selected_value'])) {
															if (isset($data_lte_bands_items['item_excel'][1206]['selected_value'][$_key])) {
															?>
																<td style='text-align: center;'>
																	<span class="badge badge-success"><i class="icon-ok icon-white"></i></span>
																</td>
															<?php 
															} else { 
															?>
																<td style='text-align: center;'>
																	<span class="badge badge-important"><i class="icon-remove icon-white"></i></span>
																</td>
															<?php 
															}
														} else {
														?>
															<td style='text-align: center;'>
																<span class="badge badge-info"><i class="icon-question-sign icon-white"></i></span>
															</td>
														<?php
														}
														
														#1238
														if (!empty($data_lte_bands_items['item_excel'][1238]['selected_value'])) {
															if (isset($data_lte_bands_items['item_excel'][1238]['selected_value'][$_key])) {
															?>
																<td style='text-align: center;'>
																	<span class="badge badge-success"><i class="icon-ok icon-white"></i></span>
																</td>
															<?php 
															} else { 
															?>
																<td style='text-align: center;'>
																	<span class="badge badge-important"><i class="icon-remove icon-white"></i></span>
																</td>
															<?php 
															}
														} else {
														?>
															<td style='text-align: center;'>
																<span class="badge badge-info"><i class="icon-question-sign icon-white"></i></span>
															</td>
														<?php
														}
													?>												
												</tr>
												<?php }
											}?>
										</tbody>
										<tfoot>
										</tfoot>
									</table>
								</div>
							</div>
							<?php 
							#if device support CA, then display table
							if (isset($data_ca_combos['ca_excel']['master_list'])) { ?>
							<div class="row-fluid">
								<div class="span12">
									<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-bordered table-condensed table-striped " id="">
										<thead>
											<tr>
												<th><?php echo string_get_word('Combo #');?></th>
												<th><?php echo string_get_word('CA Combination');?></th>
												<th><?php echo string_get_word('BCS');?></th>
												<th><?php echo string_get_word('Direction');?></th>
												<th><?php echo string_get_word('PCC');?></th>
												<th colspan="<?php echo $data_ca_combos['ca_excel']['max_mimo_length'];?>" style="text-align: center;"><?php echo string_get_word('MIMO');?></th>
												<?php foreach($data_ca_combos['ca_excel']['item'] AS $_data => $_item) { 
													if ($_item['actual_value'] != '') {
												?>
												<th style='text-align: center;'><?php echo $_item['item_name'];?></th>
												<?php 
													}
												} ?>
											</tr>
										</thead>
										<tbody>
											<?php foreach($data_ca_combos['ca_excel']['master_list'] AS $_id => $_combo) { 
												#list out all CA combos
											?>
												<tr>
													<td><?php echo $_id+1;?></td>
													<td><?php echo $_combo['ca_config'];?></td>
													<td><?php echo $_combo['bcs'];?></td>
													<td><?php echo $_combo['direction'];?></td>
													<td><?php echo $_combo['pcc'];?></td>
													<?php 
														foreach($_combo['mimo'] AS $_data) { ?>
															<td><?php echo $_data;?></td>
													<?php } ?>
											<?php
												//which field included this combo?
												//prepare array to compare
												$_combo_arr_flat = array(
													'ca_config' => $_combo['ca_config'],
													'bcs' 		=> $_combo['bcs'],
													'direction' => $_combo['direction'],
													'pcc' 		=> $_combo['pcc'],
													'mimo' 		=> $_combo['mimo'],
												);
												foreach($data_ca_combos['ca_excel']['item'] AS $_data => $_item) { 
													if ($_item['actual_value'] != '') {
														#is it same combo?
														#ca_config
														#bcs
														#direction
														#pcc
														#mimo
														
														
														if (in_array($_combo_arr_flat,(array)$_item['actual_value'])) {
													?>
														<td style='text-align: center;'>
															<span class="badge badge-success"><i class="icon-ok icon-white"></i></span>
														</td>
													<?php
														} else { ?>
														<td style='text-align: center;'>
															<span class="badge badge-important"><i class="icon-remove icon-white"></i></span>
														</td>
													
													<?php }
													}
												} ?>
												</tr>
											<?php													
											}?>
												
										</tbody>
										<tfoot>
										</tfoot>
									</table>
								</div>
							</div> 
							<?php }?>
						</div>
						<!-- LTE BANDS TAB END -->
						<!-- NR BANDS TAB -->
						<div class="tab-pane" id="tabs-nr_bands_table">
							<div class="row-fluid">
								<div class="span12">
									<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-bordered table-condensed table-striped " id="">
										<thead>
											<tr>
												<th style='width: 10%;'><?php echo string_get_word('NR Bands Support');?></th>
												<th style='text-align: center;width: 10%;'><?php echo string_get_word('DSS Support');?></th>
												<th style='text-align: center;width: 10%;'><?php echo string_get_word('256QAM UL');?></th>
												<th style='text-align: center;width: 10%;'><?php echo string_get_word('AsymmetricBCS');?></th>
												<th style='text-align: center;width: 10%;'><?php echo string_get_word('OEM<br/>(#1248)');?></th>							
												<th style='text-align: center;width: 10%;'><?php echo string_get_word('UE CAP<br/>(#1249)');?></th>
												<th width=""><?php echo string_get_word('SCS');?></th>
												<th width=""><?php echo string_get_word('5');?></th>
												<th width=""><?php echo string_get_word('10');?></th>
												<th width=""><?php echo string_get_word('15');?></th>
												<th width=""><?php echo string_get_word('20');?></th>
												<th width=""><?php echo string_get_word('25');?></th>
												<th width=""><?php echo string_get_word('30');?></th>
												<?php
													#if we have more than 11 bw in tmpl, we include 35/45 Mhz in the table columns
													if (isset($data_nr_bands_items['master_list'])) {
														$_bw_arr = end($data_nr_bands_items['master_list']);
													}

													if (isset($_bw_arr['bw_dl_tmpl'][0]['bw']) AND count($_bw_arr['bw_dl_tmpl'][0]['bw'])>11) { ?>
														<th width=""><?php echo string_get_word('35');?></th>
												<?php } ?>		
												<th width=""><?php echo string_get_word('40');?></th>
												<?php
													if (isset($_bw_arr['bw_dl_tmpl'][0]['bw']) AND count($_bw_arr['bw_dl_tmpl'][0]['bw'])>11) { ?>
														<th width=""><?php echo string_get_word('45');?></th>
												<?php } ?>
												<th width=""><?php echo string_get_word('50');?></th>
												<th width=""><?php echo string_get_word('60');?></th>
												<th width=""><?php echo string_get_word('70');?></th>
												<th width=""><?php echo string_get_word('80');?></th>
											</tr>
										</thead>
										<tbody>
											<?php 
											foreach($data_nr_bands_items['master_list'] AS $_key => $_band_data) { 
												$_band_name = $_band_data['band_name'];
												$_dss = $_band_data['dss'];
												$_ul_256_qam = $_band_data['ul_256_qam'];
												$_asymetricBCS = $_band_data['asymetricBCS'];
												
												#skip the row if this band = Not Applicable
												if (strpos($_band_name, "N/A") === false) {
													
													foreach($_band_data['bw_dl_tmpl'] AS $_bw_key => $_bw_data) {
														#do we have multiple SCS found for this band? if yes, we want to get rowspan size for non-bw columns
														
													
													?>
														<tr>
															<?php
															if ($_bw_key==0) { ?>
																<td rowspan="<?php echo count($_band_data['bw_dl_tmpl'])?>"><?php echo $_band_name;?></td>
																<td rowspan="<?php echo count($_band_data['bw_dl_tmpl'])?>" style='text-align: center;'><?php echo $_dss;?></td>
																<td rowspan="<?php echo count($_band_data['bw_dl_tmpl'])?>" style='text-align: center;'><?php echo $_ul_256_qam;?></td>
																<td rowspan="<?php echo count($_band_data['bw_dl_tmpl'])?>" style='text-align: center;'> <?php echo $_asymetricBCS;?></td>
																<?php
																	#1248
																	if (in_array($_band_data['band_name'],(array)$data_nr_bands_items['item'][1248]['selected_value'])) {
																	?>
																		<td rowspan="<?php echo count($_band_data['bw_dl_tmpl'])?>" style='text-align: center;'>
																			<span class="badge badge-success"><i class="icon-ok icon-white"></i></span>
																		</td>
																	<?php 
																	} else { 
																	?>
																		<td rowspan="<?php echo count($_band_data['bw_dl_tmpl'])?>" style='text-align: center;'>
																			<span class="badge badge-important"><i class="icon-remove icon-white"></i></span>
																		</td>
																	<?php 
																	}	

																	#1249
																	if (!empty($data_nr_bands_items['item_excel'][1249]['selected_value'])) {
																		if (isset($data_nr_bands_items['item_excel'][1249]['selected_value'][$_key])) {
																		?>
																			<td rowspan="<?php echo count($_band_data['bw_dl_tmpl'])?>" style='text-align: center;'>
																				<span class="badge badge-success"><i class="icon-ok icon-white"></i></span>
																			</td>
																		<?php 
																		} else { 
																		?>
																			<td rowspan="<?php echo count($_band_data['bw_dl_tmpl'])?>" style='text-align: center;'>
																				<span class="badge badge-important"><i class="icon-remove icon-white"></i></span>
																			</td>
																		<?php 
																		}
																	} else {
																	?>
																		<td rowspan="<?php echo count($_band_data['bw_dl_tmpl'])?>" style='text-align: center;'>
																			<span class="badge badge-info"><i class="icon-question-sign icon-white"></i></span>
																		</td>
																	<?php
																	}

															}	?>			
															<td><?php echo $_bw_data['scs_name'];?></td>
															<td><?php echo $_bw_data['bw'][0];?></td>
															<td><?php echo $_bw_data['bw'][1];?></td>
															<td><?php echo $_bw_data['bw'][2];?></td>
															<td><?php echo $_bw_data['bw'][3];?></td>
															<td><?php echo $_bw_data['bw'][4];?></td>
															<td><?php echo $_bw_data['bw'][5];?></td>
															<td><?php echo $_bw_data['bw'][6];?></td>
															<td><?php echo $_bw_data['bw'][7];?></td>
															<td><?php echo $_bw_data['bw'][8];?></td>
															<td><?php echo $_bw_data['bw'][9];?></td>
															<td><?php echo $_bw_data['bw'][10];?></td>
															<?php 
																if (count($_bw_data['bw']) > 11) { ?>
																	<td><?php echo $_bw_data['bw'][11];?></td>
																	<td><?php echo $_bw_data['bw'][12];?></td>
															<?php } ?>
														</tr>
													<?php 
													}
												}
											}?>
										</tbody>
										<tfoot>
										</tfoot>
									</table>
								</div>
							</div>
							<?php 
							#if device support ENDC, then display table
							if (isset($data_endc_combos['endc_excel']['master_list'])) { ?>
							<div class="row-fluid">
								<div class="span12">
									<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-bordered table-condensed table-striped " id="">
										<thead>
											<tr>
												<th><?php echo string_get_word('Combo Count');?></th>
												<th><?php echo string_get_word('Combo #');?></th>
												<th><?php echo string_get_word('EN-DC Config');?></th>
												<th><?php echo string_get_word('Uplink EN-DC Config');?></th>
												<th><?php echo string_get_word('FSC');?></th>
												<th><?php echo string_get_word('BCS');?></th>
												<th><?php echo string_get_word('IntraBand BCS');?></th>
												<?php $_x=1;
												while($_x<= $data_endc_combos['endc_excel']['max_fsc_mimo_length']) { ?>
													<th><?php echo string_get_word('DL ').$_x.string_get_word('CC MIMO');?></th>
													<th><?php echo string_get_word('DL ').$_x.string_get_word('CC BW');?></th>
												<?php	$_x++;
												}?>
												<th><?php echo string_get_word('UE Capability Message');?></th>
											</tr>
										</thead>
										<tbody>
											<?php foreach($data_endc_combos['endc_excel']['master_list'] AS $_id => $_combo) { 
												#list out all ENDC combos
											?>
												<tr>
													<td><?php echo $_id;?></td>
													<td><?php echo $_combo['combo_num']?></td>
													<td><?php echo $_combo['DL_config'];?></td>
													<td><?php echo $_combo['UL_config'];?></td>
													<td><?php echo $_combo['fsc'];?></td>
													<td><?php echo $_combo['bcs'];?></td>
													<td><?php echo $_combo['intraband_bcs'];?></td>
													<?php 
														foreach($_combo['mimo_set'] AS $_mimo_key => $_mimo_data) { ?>
															<td><?php echo $_mimo_data;?></td>
															<td><?php echo $_combo['maxBW_set'][$_mimo_key];?></td>
													<?php } 
														#we only have one field collecting ENDC data.  So it is always a green checkmark displayed.
													?>
														<td style='text-align: center;'>
															<span class="badge badge-success"><i class="icon-ok icon-white"></i></span>
														</td>
												</tr>
											<?php													
											}?>												
										</tbody>
										<tfoot>
										</tfoot>
									</table>
								</div>
							</div> 
							<?php }?>
						</div>
						<!-- NR BANDS TAB END-->
						<!-- NR ROAM BANDS TAB -->						
						<div class="tab-pane" id="tabs-nr_roam_bands_table">
							<div class="tabbable tabs-left">
								<?php
								#if device support ENDC ROAM, then display table
								if (isset($data_endc_roam_combos)) { ?>
									
									<ul id="roam-tabs" class="nav nav-tabs">
										<?php	//print all tabs for captured roaming countries 
											$_first_tab = true;
											foreach($data_endc_roam_combos AS $_item_id => $_item_data) { ?>
													<li class="<?php echo ($_first_tab?"active":"");?>"><a data-toggle="tab" href="#tabs-roam_<?php echo $_item_id;?>" ><?php echo $_item_data['field_name'];?></a></li>
										<?php
												$_first_tab = false;
											}
										?>
									</ul>
									<div id="roam-tabs-content" class="tab-content">
										<?php 	//print all tab bodies for captured roaming countries
											$_first_tab = true;
											foreach($data_endc_roam_combos AS $_item_id => $_item_data) { ?>
												<div class="tab-pane <?php echo ($_first_tab?"active":"");?>" id="tabs-roam_<?php echo $_item_id;?>">
													<div class="row-fluid">
														<div class="span12">
															<h4><?php echo $_item_data['field_name'];?></h4>
															
															<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-bordered table-condensed table-striped " id="">
																<thead>
																	<tr>
																		<th><?php echo string_get_word('Combo Count');?></th>
																		<th><?php echo string_get_word('Combo #');?></th>
																		<th><?php echo string_get_word('EN-DC Config');?></th>
																		<th><?php echo string_get_word('Uplink EN-DC Config');?></th>
																		<th><?php echo string_get_word('FSC');?></th>
																		<th><?php echo string_get_word('BCS');?></th>
																		<th><?php echo string_get_word('IntraBand BCS');?></th>
																		<?php $_x=1;
																		while($_x<= $_item_data['endc_excel']['max_fsc_mimo_length']) { ?>
																			<th><?php echo string_get_word('DL ').$_x.string_get_word('CC MIMO');?></th>
																			<th><?php echo string_get_word('DL ').$_x.string_get_word('CC BW');?></th>
																		<?php
																			$_x++;
																		}
																		?>
																		<th><?php echo string_get_word('UE Capability Message');?></th>
																	</tr>
																</thead>
																<tbody>
																	<?php foreach($_item_data['endc_excel']['master_list'] AS $_id => $_combo) { 
																		#list out all ENDC combos
																	?>
																		<tr>
																			<td><?php echo $_id;?></td>
																			<td><?php echo $_combo['combo_num']?></td>
																			<td><?php echo $_combo['DL_config'];?></td>
																			<td><?php echo $_combo['UL_config'];?></td>
																			<td><?php echo $_combo['fsc'];?></td>
																			<td><?php echo $_combo['bcs'];?></td>
																			<td><?php echo $_combo['intraband_bcs'];?></td>
																			<?php 
																				foreach($_combo['mimo_set'] AS $_mimo_key => $_mimo_data) { ?>
																					<td><?php echo $_mimo_data;?></td>
																					<td><?php echo $_combo['maxBW_set'][$_mimo_key];?></td>
																			<?php } 
																				#we only have one field collecting ENDC data.  So it is always a green checkmark displayed.
																			?>
																				<td style='text-align: center;'>
																					<span class="badge badge-success"><i class="icon-ok icon-white"></i></span>
																				</td>
																		</tr>
																	<?php													
																	}
																	?>												
																</tbody>
																<tfoot>
																</tfoot>
															</table>
														</div>
													</div>
												</div>
										<?php 
												$_first_tab = false;
											} 
										?>	
									</div>
								<? } ?>
							</div>
						</div>
						<!-- NR ROAM BANDS TAB END-->
						<!-- SA BANDS TAB -->
						<div class="tab-pane" id="tabs-saDL_bands_table">
							<? 
							#if device support saDL, then display table
							if (isset($data_saDL_combos['saDL_excel']['master_list'])) { ?>
							<div class="row-fluid">
								<div class="span12">
									<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-bordered table-condensed table-striped " id="">
										<thead>
											<tr>
												<th><?php echo string_get_word('Combo Count');?></th>
												<th><?php echo string_get_word('Combo #');?></th>
												<th><?php echo string_get_word('EN-DC Config');?></th>
												<th><?php echo string_get_word('Uplink EN-DC Config');?></th>
												<th><?php echo string_get_word('FSC');?></th>
												<th><?php echo string_get_word('BCS');?></th>
												<?php $_x=1;
												while($_x<= $data_saDL_combos['saDL_excel']['max_fsc_mimo_length']) { ?>
													<th><?php echo string_get_word('DL ').$_x.string_get_word('CC MIMO');?></th>
													<th><?php echo string_get_word('DL ').$_x.string_get_word('CC BW');?></th>
												<?php	$_x++;
												}?>
												<th><?php echo string_get_word('AggBW-FDD-DL');?></th>
												<th><?php echo string_get_word('AggBW-TDD-DL');?></th>
												<th><?php echo string_get_word('AggBW-TotalDL');?></th>
												<th><?php echo string_get_word('AggBW-FDD-UL');?></th>
												<th><?php echo string_get_word('AggBW-TDD-UL');?></th>
												<th><?php echo string_get_word('AggBW-TotalUL');?></th>
												<th><?php echo string_get_word('UE Capability Message');?></th>
											</tr>
										</thead>
										<tbody>
											<?php foreach($data_saDL_combos['saDL_excel']['master_list'] AS $_id => $_combo) { 
												#list out all saDL combos
											?>
												<tr>
													<td><?php echo $_id;?></td>
													<td><?php echo $_combo['combo_num']?></td>
													<td><?php echo $_combo['DL_config'];?></td>
													<td><?php echo $_combo['UL_config'];?></td>
													<td><?php echo $_combo['fsc'];?></td>
													<td><?php echo $_combo['bcs'];?></td>
													<?php 
														foreach($_combo['mimo_set'] AS $_mimo_key => $_mimo_data) { ?>
															<td><?php echo $_mimo_data;?></td>
															<td><?php echo $_combo['maxBW_set'][$_mimo_key];?></td>
													<?php } 
														#we only have one field collecting ENDC data.  So it is always a green checkmark displayed.
													?>
													<td><?php echo $_combo['aggBW_set']['FDD_DL'] ?? '';?></td>
													<td><?php echo $_combo['aggBW_set']['TDD_DL'] ?? '';?></td>
													<td><?php echo $_combo['aggBW_set']['TotalDL'] ?? '';?></td>
													<td><?php echo $_combo['aggBW_set']['FDD_UL'] ?? '';?></td>
													<td><?php echo $_combo['aggBW_set']['TDD_UL'] ?? '';?></td>
													<td><?php echo $_combo['aggBW_set']['TotalUL'] ?? '';?></td>
														<td style='text-align: center;'>
															<span class="badge badge-success"><i class="icon-ok icon-white"></i></span>
														</td>
												</tr>
											<?php													
											}?>												
										</tbody>
										<tfoot>
										</tfoot>
									</table>
								</div>
							</div> 
							<?php } ?>
						</div>
						<!-- SA BANDS TAB END-->
						<?php }?> <!--PREFERENCE SHOW LTE BANDS END -->
						<!-- ACC TAB -->
						<div class="tab-pane" id="tabs-acc">
							<div class="row-fluid">
								<div class="span12">
									<button class="btn btn-inverse" type="button" onclick="selectElementContents( document.getElementById('acc_table') );">
										<i class="icon-file icon-white"></i>
										Copy to Clipboard
									</button>
									<br/>
									<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-bordered table-condensed" id="acc_table" style="width: 100%; word-wrap:break-all;white-space: normal;">
									<!--Visual Accessibility Features TABLE-->
									<?php 
									#we loop through each sub-category and make a separate table
									foreach($data_acc_items AS $_sub_id => $_sub_arr) {
									?>
										<tbody>
											<tr>
												<th style="background-color: #555555;color: #ffffff;font-size: 16px;line-height: 20px;" class="sub-header blue" colspan="2"><?php echo $_sub_arr['category_name'];?></th>
												<th style="background-color: #555555;color: #ffffff;font-size: 16px;line-height: 20px;" class="sub-header blue" colspan="4">
												<?php
													#we check if the total passed items are above 80%, if so, this section is a pass.
													if ((count($_sub_arr['items_arr'])-$_sub_arr['blank_items'])==0 OR $_sub_arr['passed_items']/(count($_sub_arr['items_arr'])-$_sub_arr['blank_items']) >= 0.80) {
														echo "<span style='color: #32CD32;'>Pass</span>";
													}
													else {
														echo "<span style='color: red;'>Fail</span>";
													}
													
													echo " [".$_sub_arr['passed_items']."/".(count($_sub_arr['items_arr'])-$_sub_arr['blank_items'])."]";
												?>
												</th>
											</tr>
											<tr>
												<th style="background-color: #E0FFFF;" width="5%" class="sub-header blue"><?php echo string_get_word("ID");?></th>
												<th style="background-color: #E0FFFF;" width="30%" class="sub-header blue"><?php echo string_get_word("Specification");?></th>
												<th style="background-color: #E0FFFF;" width="20%" class="sub-header blue"><?php echo string_get_word("Device");?></th>
												<th style="background-color: #E0FFFF;" class="sub-header blue"><?php echo string_get_word("Comment");?></th>
											</tr>

											
											
											<?php 
											//we loop through all items and display it under this table
											foreach( $_sub_arr['items_arr'] as $_item_id => $_inner_item ){
												
												?>
												<tr class="master">
													<td class="<?php echo $_class;?>" style="" >
														<?php echo $_item_id;?>
													</td>
													
													<td class="<?php echo $_class;?>" style="">
														<?php echo $_inner_item['item_name']; ?>
													</td>
												
													<?php 
													
													//parse cols data
													$_item_props = json_decode($_inner_item['item_properties'],true);
													$_item_desc = json_decode($_inner_item['project_description'],true);
													foreach( $_item_props as $_col => $_info )
													{
														$_prev_var_type = $_info['var_type'];
														$_info['var_type'] = 'read';																
														// #Open switch to determine object type
														if( $_prev_var_type == 'option_brands')
														{
															$_temp = app_get_field_type( 'brands','', 'array' );
															
															$_values = json_decode($_item_desc['cols'][$_col]['selected_value'],true);
															
															$_html = '';
															//single brand or multibrand entry?
															if ($_values===false OR empty($_values)) {
																$_html = $_item_desc['cols'][$_col]['selected_value'];
															}
															else {
																foreach($_values AS $_brand_name => $_selected_value) {
																	if (trim($_selected_value) !='')
																		$_html .= $_temp[$_brand_name]['display_name'].': '.$_selected_value.'<br/>';
																}
															}
																									
															$_item_desc['cols'][$_col]['selected_value'] = $_html;
														}

														?>
														<td class="<?php echo $_class;?>" style="word-break:break-all;" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>"><?php echo $_item_desc['cols'][$_col]['selected_value'];?></td>

													<?php 
													}
													?>															
												</tr>
												<?php 
											}
											?>
										</tbody>
									
									<?php }?>
									</table>
								</div>
							</div>
						</div>
						<!-- ACC TAB END -->
						<?php if( $preferences['group_preferences']['projects']['show_device_family'] AND isset($data_device_family['family_projects']) AND count($data_device_family['family_projects']) > 1 ){ ?>
						<!-- DEVICE FAMILY TAB -->
						<div class="tab-pane" id="tabs-device_family_table">
							<div class="row-fluid">
								<div class="span12">
									<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-bordered table-condensed table-striped " id="">
										<thead>
											<tr>
												<th style='width: 180px;'></th>
												<th style='text-align: center;'>Parent Product Model ID - 
												<?php 
													$_latest_release = $data_device_family['family_projects'][$data_device_family['parent_id']]['latest_release'];
													echo $data_device_family['family_projects'][$data_device_family['parent_id']]['release'][$_latest_release]['model_name'];?>
													
													
												</th>
												<?php
													#loop through all child
													foreach($data_device_family['family_projects'] AS $_pid => $_pData) {
														#we skip parent project
														if ($_pid==$data_device_family['parent_id']) {
															continue;
														}
														else { ?>
															<th style='text-align: center;'>Child Product Model ID - 
												<?php 
															$_latest_release = $_pData['latest_release'];
															echo $_pData['release'][$_latest_release]['model_name'];?>
															</th>
												<?php	}
													}
												?>
											</tr>
										</thead>
										<tbody>
											<?php
												#we loop through all table_list_mappings to print all rows
												foreach($data_device_family['table_list_mapping'] AS $_item_key => $_row_name) { ?>
													<tr>
														<td><?php echo $_row_name;?></td>
														<td>
														<?php
															#parent project
															$_latest_release = $data_device_family['family_projects'][$data_device_family['parent_id']]['latest_release'];
															echo $data_device_family['family_projects'][$data_device_family['parent_id']]['release'][$_latest_release][$_item_key];
														?>
														</td>
														<?php
															#loop through all child
															foreach($data_device_family['family_projects'] AS $_pid => $_pData) {
																#we skip parent project
																if ($_pid==$data_device_family['parent_id']) {
																	continue;
																}
																else { ?>
																	<td> 
														<?php 
																	$_latest_release = $_pData['latest_release'];
																	echo $_pData['release'][$_latest_release][$_item_key];?>
																	</td>
														<?php	}
															}
														?>													
													</tr>
										<?php	} ?>
										</tbody>
										<tfoot>
										</tfoot>
									</table>
								</div>
							</div>
						</div>
						<!-- DEVICE FAMILY TAB END-->
						<?php }?> <!--PREFERENCE DEVICE FAMILY END -->
						<?php if( $preferences['group_preferences']['projects']['show_history'] ){ ?>
						<!-- HISOTRY TAB -->
						<div class="tab-pane" id="tabs-history">
							<div class="row-fluid">
								<div class="span12">
									<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-bordered table-condensed table-striped " id="">
										<thead>
											<tr>
												<th width="15%"><?php echo string_get_word('User');?></th>
												<th width="15%"><?php echo string_get_word('Date');?></th>
												<th width="20%"><?php echo string_get_word('Item Name');?></th>												
												<th width="20%"><?php echo string_get_word('Old Value');?></th>
												<th width="20%"><?php echo string_get_word('New Value');?></th>
											</tr>
										</thead>
										<tbody>
											<?php foreach( $data_history as $_id => $_data){?>
											<tr>
												<td><?php echo $_data['fullname'];?></td>
												<td><?php echo $_data['date_added'];?></td>
												<td><?php echo $_data['item_name'];?></td>												
												<td><?php echo stripslashes( $_data['old_value'] );?></td>
												<td><?php echo stripslashes( $_data['new_value'] );?></td>
											</tr>
											<?php }?>
										</tbody>
										<tfoot>
										</tfoot>
									</table>
								</div>
							</div>
						</div>
						<!-- HISOTRY TAB -->						
						<?php }?>
						</div>
					</div>
				</div><!-- END TABS -->
			</form>
			<div class="row-fluid">
				<div class="alert alert-info" style=""><em>* In case a Vendor, Platform, APN or any other value is not available for you to select or does not exist, feel free to send an email to <?php echo config_load('admin_email');?> for the new option to be added.</em></div>
			</div>
	
			<!-- DEVICE FAMILY -->
			<div style="display: none;">
				<input type='hidden' id="device_family_project_groups" value='<?php echo json_encode(utf8ize($data_device_family['all_selections']));?>' />
			</div>
			<!-- ENDS DEVICE FAMILY-->
			<?php template_load( 'footer' );?>
			<!-- ENDS TEMPLATES -->
			<script src="<?php echo template_get();?>/js/vendor/jquery.ui.widget.js"></script>
			<script src="<?php echo template_get();?>/js/tmpl.min.js"></script>
			<script src="<?php echo template_get();?>/js/jquery.fileupload.js"></script>
			<script src="<?php echo template_get();?>/js/jquery.fileupload-fp.js"></script>
			<script src="<?php echo template_get();?>/js/jquery.fileupload-ui.js"></script>
			<!--[if IE]>
			<script src="<?php echo template_get();?>/js/cors/jquery.xdr-transport.js"></script>
			<script src="<?php echo template_get();?>/js/jquery.iframe-transport.js"></script>
			<![endif]-->
</script>
			
			
<script>
var _min_stage = 8;
var _dialog = null;
$(document).ready(function(){	
	$(window).scroll(function(){ 
		//scroll to top button.
        if ($(this).scrollTop() > 100) { 
            $('#scroll').fadeIn(); 
        } else { 
            $('#scroll').fadeOut(); 
        } 
		
		//sticky blue status bar
		var $el = $('#blue_status_bar'); 
		var isPositionFixed = ($el.css('position') == 'fixed');
		if ($(this).scrollTop() > 150 && !isPositionFixed){ 
			$el.css({'position': 'fixed', 'top': '49px', 'z-index': '1'}); 
		}
		
		if ($(this).scrollTop() < 150 && isPositionFixed){
			$el.css({'position': 'static', 'top': '0px', 'z-index': '0'}); 
		} 
		
    }); 
    $('#scroll').click(function(){ 
        $("html, body").animate({ scrollTop: 0 }, 600); 
        return false; 
    }); 
	
	/**/
	$('#sel-all-trigger').click(function() {
		var status = $(this).attr('checked');
		if (status == undefined) {
			status = false;
		}
		$('input:checkbox.sel-all').attr('checked',status);
	});
	/**/
	$('#sel-all-log-trigger').click(function() {
		var status = $(this).attr('checked');
		if (status == undefined) {
			status = false;
		}
		$('input:checkbox.sel-all-log').attr('checked',status);
	});
	
	//show spinner div
	function showSpinnerDiv(msg){
		$('#spin').html('<div id="loading-spinner"><p>' + msg + '</p></div>');
	}
	//to remove the spinner div after 1 sec
	function removeSpinnerDiv(){
		setTimeout(function(){
			$('#loading-spinner').hide();
		},1000);
	}
	//SVN validation to accept only two digit number, Which ever input would have numer-input class should have this validation
	$('.number-input-validation').on('change input paste',function(evt){
		evt.currentTarget.value = evt.currentTarget.value.replace(/[^0-9]/g,"");
	    var self = $(this);
	  	var value = self.val();
	    var maxCount = self.attr('maxlength') || 2;
	    if(value.length > maxCount){
	    	self.val(value.substring(0,maxCount));
	    }
	}); 
	//check on focusout or tab key press if svn number is like 1-9 then make it 01-09
	$('.number-input-validation').on('keydown focusout',function(e){
		//keycode = 9 =  Tab key
		if(e.keyCode === 9 || e.type === 'focusout'){
			submitForm = true;
			var self = $(this);
			var newitemid = self.attr('new_id');
			inputvalue = self.val();
			if(inputvalue < 10 && inputvalue > 0 && inputvalue.length == 1){
				self.val('0' + inputvalue);
			}else if(inputvalue == 0 && inputvalue.length > 0){ //user enters only 0
				self.val('00');
			}
		}
	});
	$(function() {
		//prevent submitting form by pressing Enter Key
		$('#form-create').on('keyup keypress', function(e) {
			var code = e.keyCode || e.which;
			if (code == 13) { 
				e.preventDefault();
				return false;
			}
		});
		
		//RETIRED FIELD: add top margin to comment field for carrier aggregation
		//$('#info-1115-col_2').css('margin-top', '3px');
		//$('#data_verification-1-1115').css('margin-top', '2px');
		
		//check browser
		// Firefox 1.0+
		isFirefox = typeof InstallTrigger !== 'undefined';
		// Internet Explorer 6-11
		isIE = /*@cc_on!@*/false || !!document.documentMode;
		// Chrome 1+
		isChrome = !!window.chrome && !!window.chrome.webstore;
			
		//check browser type
		var ua = window.navigator.userAgent;
        var msie = ua.indexOf("MSIE ");
		/**/
		//save and clear original data from "details" textarea
		var details = $("textarea#details").val();
		$("textarea#details").text('');
		$("textarea#details").val('');
		//updated the width of project details
		$("#details").cleditor({
			'width': '100%', 
			'controls': "bold italic underline pastetext"
		});
		$(".cleditorMain iframe").contents().find('body').html(details);
		
		/* if view only mode, then disable editor */
		var view_only = <?php echo (($data_project['view_only'])?'true':'false');?>;
		var summary_read_only = <?php echo (($_summary_read_only==='RO')?'true':'false');?>;
		var project_details_write = <?php echo (($_project_details_write==='RW')?'true':'false');?>;
		var is_closed = <?php echo ($_is_closed?'true':'false');?>;
	
		if (view_only || (summary_read_only && !project_details_write)) {
			$("#details").cleditor()[0].disable(true);
		} 
		else {
			//check PC-V tab for Specs VS Logs auto validation
			//list of items to program:
			
			
			
			var spec_val, log_val = '';
			
			//items: 16-1217			
			if( $("#pc_v_field-16-col_1").html()!="" && $('.data_verification-pending-16').length) {
				//we remove string "Release " and extract the numeric value only.
				spec_val = $("#pc_v_field-16-col_1").html().replace("Release ","");
				
				//we remove string "rel-" and extract the numeric value only.
				if ($("#pc_v_field-1217-col_1").length) {
					log_val = $("#pc_v_field-1217-col_1").html().replace("rel","");
					log_val = log_val.replace("-","");
				} 
				
				//does the two value match? if yes, we checkmark the checkbox
				if (spec_val==log_val) {
					$('input[id=sel-all-log-16]').attr('checked',true);
				}
			}
			
			//1116-1216
			if( $("#pc_v_field-1116-col_1").html()!="" && $('.data_verification-pending-1116').length) {
				//we remove string "Release " and extract the numeric value only.
				spec_val = $("#pc_v_field-1116-col_1").html().replace("Release ","");
				
				//we remove string "rel-" and extract the numeric value only.
				if ($("#pc_v_field-1217-col_1").length) {
					log_val = $("#pc_v_field-1216-col_1").html().replace("rel","");
					log_val = log_val.replace("-","");
				}
				
				//does the two value match? if yes, we checkmark the checkbox
				if (spec_val==log_val) {
					$('input[id=sel-all-log-1116]').attr('checked',true);
				}
			}
			
			//17-1218
			if( $("#pc_v_field-17-col_1").html()!="" && $('.data_verification-pending-17').length) {
				//we remove string "Cat. " and extract the numeric value before " -".
				spec_val = $("#pc_v_field-17-col_1").html().replace("Cat. ","");
				spec_val = spec_val.substr(0,spec_val.indexOf(" -"));
				
				//get log value
				log_val = $("#pc_v_field-1218-col_1").html();
				
				//does the two value match? if yes, we checkmark the checkbox
				if (spec_val==log_val) {
					$('input[id=sel-all-log-17]').attr('checked',true);
				}
				else {
					//is it not applicable selection?
					spec_val = $("#pc_v_field-17-col_1").html();
					if (spec_val==log_val) {
						$('input[id=sel-all-log-17]').attr('checked',true);
					}
				}
			}
			
			//18-1219
			if( $("#pc_v_field-18-col_1").html()!="" && $('.data_verification-pending-18').length) {
				//we remove string "Cat. " and extract the numeric value before " -".
				spec_val = $("#pc_v_field-18-col_1").html().replace("Cat. ","");
				spec_val = spec_val.substr(0,spec_val.indexOf(" -"));
				
				//get log value
				log_val = $("#pc_v_field-1219-col_1").html();
				
				//does the two value match? if yes, we checkmark the checkbox
				if (spec_val==log_val) {
					$('input[id=sel-all-log-18]').attr('checked',true);
				}
				else {
					//is it not supported selection?
					spec_val = $("#pc_v_field-18-col_1").html();
					if (spec_val=="Not Supported" && log_val == "Not Applicable") {
						$('input[id=sel-all-log-18]').attr('checked',true);
					}
				}				
			}
			
			//930-1212
			if( $("#pc_v_field-930-col_1").html()!="" && $('.data_verification-pending-930').length) {
				//we remove string "Category " and extract the numeric value only.
				spec_val = $("#pc_v_field-930-col_1").html().replace("Category ","");
				
				//get log value
				log_val = $("#pc_v_field-1212-col_1").html();
				
				//does the two value match? if yes, we checkmark the checkbox
				if (spec_val==log_val) {
					$('input[id=sel-all-log-930]').attr('checked',true);
				}
			}
			
			//1192-1213
			if( $("#pc_v_field-1192-col_1").html()!="" && $('.data_verification-pending-1192').length) {
				//get spec value
				spec_val = $("#pc_v_field-1192-col_1").html();
				
				//get log value
				log_val = $("#pc_v_field-1213-col_1").html();
				
				//does the two value match? if yes, we checkmark the checkbox
				if (spec_val==log_val) {
					$('input[id=sel-all-log-1192]').attr('checked',true);
				}
			}
			
			//1193-1214
			if( $("#pc_v_field-1193-col_1").html()!="" && $('.data_verification-pending-1193').length) {
				//get spec value
				spec_val = $("#pc_v_field-1193-col_1").html();
				
				//get log value
				log_val = $("#pc_v_field-1214-col_1").html();
				
				//does the two value match? if yes, we checkmark the checkbox
				if (spec_val==log_val) {
					$('input[id=sel-all-log-1193]').attr('checked',true);
				}
			}
			
			//1207-1221
			if( $("#pc_v_field-1207-col_1").html()!="" && $('.data_verification-pending-1207').length) {
				//get spec value
				spec_val = $("#pc_v_field-1207-col_1").html();
				
				//get log value
				log_val = $("#pc_v_field-1221-col_1").html();
				
				//does the two value match? if yes, we checkmark the checkbox
				if (spec_val==log_val) {
					$('input[id=sel-all-log-1207]').attr('checked',true);
				}
			}
			
			
			//1209-1215
			if( $("#pc_v_field-1209-col_1").html()!="" && $('.data_verification-pending-1209').length) {
				//get spec value
				spec_val = $("#pc_v_field-1209-col_1").html();
				
				//get log value
				log_val = $("#pc_v_field-1215-col_1").html();
				
				//does the two value match? if yes, we checkmark the checkbox
				if (spec_val==log_val) {
					$('input[id=sel-all-log-1209]').attr('checked',true);
				}
			}
			
			//1210-1222
			if( $("#pc_v_field-1210-col_1").html()!="" && $('.data_verification-pending-1210').length) {
				//get spec value
				spec_val = $("#pc_v_field-1210-col_1").html();
				
				//get log value
				log_val = $("#pc_v_field-1222-col_1").html();
				
				//does the two value match? if yes, we checkmark the checkbox
				if (spec_val==log_val) {
					$('input[id=sel-all-log-1210]').attr('checked',true);
				}
			}
			
			//1239-1236
			if( $("#pc_v_field-1239-col_1").html()!="" && $('.data_verification-pending-1239').length) {
				//get spec value
				spec_val = $("#pc_v_field-1239-col_1").html();
				
				//get log value
				log_val = $("#pc_v_field-1236-col_1").html();
				
				//does the two value match? if yes, we checkmark the checkbox
				if (spec_val==log_val) {
					$('input[id=sel-all-log-1239]').attr('checked',true);
				}
			}
		}	
		
		/* import from logs button */
		$('#button-import_logs').click(function(e) {
			//check if we have at least 1 log to extract from (#1198)
			var item1198_val = $('#info-1198-col_1-attachmentHiddenField').val();			
			var msg = "";
			
			if (item1198_val!='') {
				//show loading spinner overlay
				$('#loading-spinner').show();
				
				//parse log 1198
				$.ajax({
				type: "POST",
				url: "<?php echo http_get_link('parser',array('do'=>'parse_log_1198'));?>",
				data: { 'files': item1198_val,'item_id':'1198','project_id': '<?php echo $data_project['project_id'];?>'},
				dataType: 'json',
				success: function( response ) {	
					// If no data is recieved show error alert
					if(!response.data) {
						bootbox.alert( '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">No data found</h3><p>There was error fetching the log file from the server.</p></div>');?>', "<?php echo string_get_word('Ok');?>" );
					}

					//1198 logs array
					var logs_1198 = item1198_val.split('{::}');
					
					//hide loading spinner
					$('#loading-spinner').hide();
					
					msg = "<h4>Import from Logs</h4>";
					msg += "<ul>";
					msg += "<li>#1198: <ol>";
					for (var i=0;i<logs_1198.length;i++) {
						msg += '<li>'+logs_1198[i]+"</li>";
					}
					msg += "</ol></li>";
					msg += "</ul>";
					msg += "<b>Parse Result</b>: "+response.message;
					//build table
					msg += "<table border='1'>";
					
					//header
					msg += "<tr><th>Field Item</th>";
					msg += "<th>Original Field Value</th>";
					for (var i=0; i< logs_1198.length; i++) {
						msg += "<th>#1198-"+(i+1)+"</th>";
					}					
					msg += "<th>Ready for Import</th>";
					msg += "</tr>";
					
					//display FGI 1169 value
					//check if the field exist for this project?
					var field_val = {};
					$.each(response.data, function (key,value) {
						if ($('#info-'+key+'-col_1').length) {
							field_val[key] = $('#info-'+key+'-col_1').val();
							
							//field id and name
							msg += '<tr><td>'+key+' - '+response.data[key]['field_name']+'</td>';
							
							// original field value
							msg += "<td>"+field_val[key]+"</td>";
							
							//display value for each available logs
							var _first_val = response.data[key][logs_1198[0]];
							var _match = true;
							for (var i=0; i< logs_1198.length; i++) {	
								msg += '<td id="import_data-'+key+'-'+i+'">'+response.data[key][logs_1198[i]]+'</td>';
								
								//identical value across all logs?
								if (_first_val != response.data[key][logs_1198[i]]) {
									_match = false;
								}
							}
							
							if (_match) {
								//check if the value is null
								var _string_check;
								if (_first_val === null) {
									_string_check = "";
								}
								else {
									_string_check = _first_val;
								}
								
								//is this value starting with "Spare" string? if yes, then this is invalid 
								if (_string_check.toLowerCase().indexOf("spare") > -1) {
									msg += '<td id="import_match-'+key+'" style="color: red;">Invalid Value</td>';
								}
								else {								
									msg += '<td id="import_match-'+key+'">Yes</td>';
								}
							}
							else {
								msg += '<td id="import_match-'+key+'" style="color: red;">Data Mismatch</td>';
							}
							msg += "</tr>";
						}
					});
					
					msg += "</table>";
					msg += "<br/><br/><i>*Rows with <u>Ready for Import=Yes</u> will be imported.   Imported data will overwrite existing field values.<br/>Click <u>Save and Continue</u> button to save the imported data.<br/>**If you do not want to import the data, please click Cancel to close this prompt.</i>";
					
					bootbox.dialog(msg, [{
						"label" : 	"Cancel",
						"class"	:	"btn-default",
						"callback"	:	function() {
						}
					}, {
						"label"	:	"<i class='icon-ok-sign icon-white'></i> Import",
						"class"	:	"btn-success",
						"callback"	:	function(){
							//we replace the original field items if the import value is 'ready for import=Yes'
							$('td[id^="import_data-"]td[id$="0"]').each(function () {
								var item_id = $(this).attr('id').split("-");
								
								//is item ready for import?
								var match_result = $('td[id="import_match-'+item_id[1]+'"]').html();
								
								//get date
								var d = new Date();
								d = formatDate(d);
								var timestamp = '['+  '<?php echo $_current_user_name;?>'+ ' - ' + d + '] ';
								
								if (match_result=="Yes") {
									//replace the original field value with log data
									var log_value = $('td[id="import_data-'+item_id[1]+'-0"]').html();
									$('#info-'+item_id[1]+'-col_1').val(log_value);
									
									//check if this is FGI field, if yes, make sure field is enabled and N/A checkbox is unchecked
									if ($('input[id=fgi_na_checkbox-'+item_id[1]).length) {
										//uncheck N/A checkbox
										$('input[id=fgi_na_checkbox-'+item_id[1]).prop('checked',false);
										
										//enable text field
										$('#info-'+item_id[1]+'-col_1').attr('readonly',false);
									}
									
									//replace comment field: timestamp-successful/unsuccessful import-log list
									$('#info-'+item_id[1]+'-col_2').val(timestamp+' Successful import. Logs #1198: '+logs_1198.join());
									
									//trigger update
									$('#item-category-'+item_id[1] ).attr('checked',true);
								}
								else if(match_result=="Invalid Value") {
									//replace comment field: timestamp-successful/unsuccessful import-log list
									$('#info-'+item_id[1]+'-col_2').val(timestamp+' Failed import. Logs #1198: '+logs_1198.join()+'. Invalid value extracted. Please manually enter the value.');
								}
								else {
									//replace comment field: timestamp-successful/unsuccessful import-log list
									$('#info-'+item_id[1]+'-col_2').val(timestamp+' Failed import. Logs #1198: '+logs_1198.join());
								}
							});
							
							//prompt to notify user that import has been completed.  Remind user to use save button to save the data
							bootbox.alert( '<?php echo string_get_word('<div class="alert alert-success"><h3 class="">Import Successful</h3>  Feel free to make additional modification.  Once you are done, please click <i><b>Save and Exit</b></i> or <i><b>Save and Continue</b></i> button to save the data.</div>');?>', "<?php echo string_get_word('Ok');?>" );
														
						}
					}]).css({width: 'auto',left: '40%'});
				}
				
				});
			}
			else {
				//prompt to notify user that they need to upload a log to #1198 before using this feature
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">Anritsu Log Required</h3>  Please upload Anritsu Log to item <i><b>#1198</b></i> under <i><b>Project Assets</b></i> tab and try again.</div>');?>', "<?php echo string_get_word('Ok');?>" );
				
				//move to Project Assets Tab
				$('.nav-tabs a[href=#tabs-6]').tab('show');
			}
		});	
		
		$('#button-bulk_pass_pcv_items').click(function(e) {
			//get all selected items
			
			//sel-all
			var sel_all = [];
			$("input[name='sel-all[]']:checked").each(function(e){            
                sel_all.push($(this).val());
            });
			
			//sel-all-log
			var sel_all_log = [];
			$("input[name='sel-all-log[]']:checked").each(function(e){            
                sel_all_log.push($(this).val());
            });
			
			//combine the list
			sel_all = sel_all.concat(sel_all_log);
			
			//send the list of items to pc-v bulk pass module
			e.preventDefault();
			$('#<?php echo _Q_VAR_ACTION;?>').val('pcv-bulk-verification');
			$('#<?php echo _Q_VAR_TASK;?>').val('{"item_list":"'+sel_all+'"}');
			$('#form-create').submit();
			return false;
		});
		
		/* function to update LTE field after import */
		function update_LTE_field_import(item_id,_return_data,_filename) {
			//store old values before updating
			var oldVal = $('#info-'+item_id+'-col_1').val();
			
			//update the field data in output area
			LTE_band_tooltip_output(item_id, _return_data);
			
			//get date
			var d = new Date();
			d = formatDate(d);
			var timestamp = '['+  '<?php echo $_current_user_name;?>'+ ' - ' + d + '] ';
						
			//IF no error, save LTE Band json into field's hidden field
			if (!_return_data['error']) {
				$('#info-'+item_id+'-col_1').val(JSON.stringify(_return_data));
				
				//update comment field with format date-successfull/unsuccessful import
				$('#info-'+item_id+'-col_2').val(timestamp+' Successful import. Log: '+_filename);
			}
			else {
				//update comment field with format date-successfull/unsuccessful import
				$('#info-'+item_id+'-col_2').val(timestamp+' Failed import. Log: '+_filename);
				
				//clear field data
				$('#info-'+item_id+'-col_1').val('');
			}
			
			//trigger update
			$('#item-category-'+item_id ).attr('checked',true);
			
			//hide progress bar
			$('#lte_band_excel_wrapper').hide();
			
			//check PCV
			var pcvButton = $('[id ^=data_verification-][id $=-'+item_id+']');
			pcvButtonId = pcvButton.attr('id');
			field_name = pcvButton.parent().prev().text().replace('*','');
			itemInputId = 'info-'+item_id+'-col_1';
		
			if(pcvButton.hasClass('btn-success')){ //if LTE Band field updated when the pcv is pass ask for a reason
				changeHappenedPCVField = true;				
				isExcelLTE = true;
				promptMsg = 'Please provide a reason for changing the "' + field_name + '" in textbox below.';
				oldFieldVal = oldVal;
				if(isInArray(item_id, alreadyPrompted) === false){
					showPromptToEnterUpdateReason(item_id, promptMsg, oldFieldVal, itemInputId);
				}else{
					dataReset();
				}
			}
		};
		
		/* function to update NR field after import */
		function update_NR_field_import(item_id,_return_data,_filename) {
			//store old values before updating
			var oldVal = $('#info-'+item_id+'-col_1').val();
			
			//update the field data in output area
			NR_band_tooltip_output(item_id, _return_data);
			
			//get date
			var d = new Date();
			d = formatDate(d);
			var timestamp = '['+  '<?php echo $_current_user_name;?>'+ ' - ' + d + '] ';
						
			//IF no error, save NR Band json into field's hidden field
			if (!_return_data['error']) {
				$('#info-'+item_id+'-col_1').val(JSON.stringify(_return_data));
				
				//update comment field with format date-successfull/unsuccessful import
				$('#info-'+item_id+'-col_2').val(timestamp+' Successful import. Log: '+_filename);
				
				//handle #1262 n77 Supported field
				if (JSON.stringify(_return_data).indexOf('"n77"') > -1) {
					$('#info-1262-col_1').val('Yes');
				}
				else {
					$('#info-1262-col_1').val('No');
				}
				
				//update comment field with format date-successfull/unsuccessful import
				$('#info-1262-col_2').val(timestamp+' Successful import. Log: '+_filename);
			}
			else {
				//update comment field with format date-successfull/unsuccessful import
				$('#info-'+item_id+'-col_2').val(timestamp+' Failed import. Log: '+_filename);
				$('#info-1262-col_2').val(timestamp+' Failed import. Log: '+_filename);
				
				//clear field data
				$('#info-'+item_id+'-col_1').val('');
				$('#info-1262-col_1').val('');
			}
			
			//trigger update
			$('#item-category-'+item_id ).attr('checked',true);
			$('#item-category-1262' ).attr('checked',true);
			
			//hide progress bar
			$('#nr_band_excel_wrapper').hide();
			
			//check PCV
			var pcvButton = $('[id ^=data_verification-][id $=-'+item_id+']');
			pcvButtonId = pcvButton.attr('id');
			field_name = pcvButton.parent().prev().text().replace('*','');
			itemInputId = 'info-'+item_id+'-col_1';
		
			if(pcvButton.hasClass('btn-success')){ //if NR Band field updated when the pcv is pass ask for a reason
				changeHappenedPCVField = true;				
				isExcelNR = true;
				promptMsg = 'Please provide a reason for changing the "' + field_name + '" in textbox below.';
				oldFieldVal = oldVal;
				if(isInArray(item_id, alreadyPrompted) === false){
					showPromptToEnterUpdateReason(item_id, promptMsg, oldFieldVal, itemInputId);
				}else{
					dataReset();
				}
			}
		};
		
		/* function to update CA field after import */
		function update_CA_field_import(item_id,_return_data,_filename) {
			//store old values before updating
			var oldVal = $('#info-'+item_id+'-col_1').val();
			
			
			
			//get date
			var d = new Date();
			d = formatDate(d);
			var timestamp = '['+  '<?php echo $_current_user_name;?>'+ ' - ' + d + '] ';
						
			//IF no error, save CA json into field's hidden field
			if (!_return_data['error']) {
				$('#info-'+item_id+'-col_1').val(JSON.stringify(_return_data));
				
				//update the field data in output area
				CA_tooltip_output(item_id, _return_data);
				
				//update comment field with format date-successfull/unsuccessful import
				$('#info-'+item_id+'-col_2').val(timestamp+' Successful import. Log: '+_filename);
			}
			else {
				//update comment field with format date-successfull/unsuccessful import
				$('#info-'+item_id+'-col_2').val(timestamp+' Failed import. Log: '+_filename);
				
				//update the field data in output area
				CA_tooltip_output(item_id, _return_data);
				
				//clear field data
				$('#info-'+item_id+'-col_1').val('');
			}
			//trigger update
			$('#item-category-'+item_id ).attr('checked',true);
			
			//hide progress bar
			$('#ca_excel_wrapper').hide();
			
			//check PCV
			var pcvButton = $('[id ^=data_verification-][id $=-'+item_id+']');
			pcvButtonId = pcvButton.attr('id');
			field_name = pcvButton.parent().prev().text().replace('*','');
			itemInputId = 'info-'+item_id+'-col_1';
		
			if(pcvButton.hasClass('btn-success')){ //if CA field updated when the pcv is pass ask for a reason
				changeHappenedPCVField = true;				
				isExcelCA = true;
				promptMsg = 'Please provide a reason for changing the "' + field_name + '" in textbox below.';
				oldFieldVal = oldVal;
				if(isInArray(item_id, alreadyPrompted) === false){
					showPromptToEnterUpdateReason(item_id, promptMsg, oldFieldVal, itemInputId);
				}else{
					dataReset();
				}
			}
		}
		
		/* function to update ENDC field after import */
		function update_ENDC_field_import(item_id,_return_data,_filename) {
			//store old values before updating
			var oldVal = $('#info-'+item_id+'-col_1').val();
			
			
			
			//get date
			var d = new Date();
			d = formatDate(d);
			var timestamp = '['+  '<?php echo $_current_user_name;?>'+ ' - ' + d + '] ';
						
			//IF no error, save ENDC json into field's hidden field
			if (!_return_data['error']) {
				$('#info-'+item_id+'-col_1').val(JSON.stringify(_return_data));
				
				//update the field data in output area
				ENDC_tooltip_output(item_id, _return_data);
				
				//update comment field with format date-successfull/unsuccessful import
				$('#info-'+item_id+'-col_2').val(timestamp+' Successful import. Log: '+_filename);
			}
			else {
				//update comment field with format date-successfull/unsuccessful import
				$('#info-'+item_id+'-col_2').val(timestamp+' Failed import. Log: '+_filename);
				
				//update the field data in output area
				ENDC_tooltip_output(item_id, _return_data);
				
				//clear field data
				$('#info-'+item_id+'-col_1').val('');
			}
			//trigger update
			$('#item-category-'+item_id ).attr('checked',true);
			
			//hide progress bar
			$('#endc_excel_wrapper').hide();
			
			//check PCV
			var pcvButton = $('[id ^=data_verification-][id $=-'+item_id+']');
			pcvButtonId = pcvButton.attr('id');
			field_name = pcvButton.parent().prev().text().replace('*','');
			itemInputId = 'info-'+item_id+'-col_1';
		
			if(pcvButton.hasClass('btn-success')){ //if ENDC field updated when the pcv is pass ask for a reason
				changeHappenedPCVField = true;				
				isExcelENDC = true;
				promptMsg = 'Please provide a reason for changing the "' + field_name + '" in textbox below.';
				oldFieldVal = oldVal;
				if(isInArray(item_id, alreadyPrompted) === false){
					showPromptToEnterUpdateReason(item_id, promptMsg, oldFieldVal, itemInputId);
				}else{
					dataReset();
				}
			}
		}
		
		/* function to update saDL field after import */
		function update_saDL_field_import(item_id,_return_data,_filename) {
			//store old values before updating
			var oldVal = $('#info-'+item_id+'-col_1').val();
			
			
			
			//get date
			var d = new Date();
			d = formatDate(d);
			var timestamp = '['+  '<?php echo $_current_user_name;?>'+ ' - ' + d + '] ';
						
			//IF no error, save saDL json into field's hidden field
			if (!_return_data['error']) {
				$('#info-'+item_id+'-col_1').val(JSON.stringify(_return_data));
				
				//update the field data in output area
				saDL_tooltip_output(item_id, _return_data);
				
				//update comment field with format date-successfull/unsuccessful import
				$('#info-'+item_id+'-col_2').val(timestamp+' Successful import. Log: '+_filename);
			}
			else {
				//update comment field with format date-successfull/unsuccessful import
				$('#info-'+item_id+'-col_2').val(timestamp+' Failed import. Log: '+_filename);
				
				//update the field data in output area
				saDL_tooltip_output(item_id, _return_data);
				
				//clear field data
				$('#info-'+item_id+'-col_1').val('');
			}
			//trigger update
			$('#item-category-'+item_id ).attr('checked',true);
			
			//hide progress bar
			$('#endc_excel_wrapper').hide();
			
			//check PCV
			var pcvButton = $('[id ^=data_verification-][id $=-'+item_id+']');
			pcvButtonId = pcvButton.attr('id');
			field_name = pcvButton.parent().prev().text().replace('*','');
			itemInputId = 'info-'+item_id+'-col_1';
		
			if(pcvButton.hasClass('btn-success')){ //if ENDC field updated when the pcv is pass ask for a reason
				changeHappenedPCVField = true;				
				isExcelENDC = true;
				promptMsg = 'Please provide a reason for changing the "' + field_name + '" in textbox below.';
				oldFieldVal = oldVal;
				if(isInArray(item_id, alreadyPrompted) === false){
					showPromptToEnterUpdateReason(item_id, promptMsg, oldFieldVal, itemInputId);
				}else{
					dataReset();
				}
			}
		}
		
		/* LTE 1204 - import from logs button */
		$('#lte_excel_parse-1204').click(function(e) {
			//check if we have at least 1 log to extract from (#1198)
			var item1198_val = $('#info-1198-col_1-attachmentHiddenField').val();			
			var msg = "";
			
			if (item1198_val!='') {
				//show loading spinner overlay
				$('#loading-spinner').show();
				
				//parse log 1198
				$.ajax({
					type: "POST",
					url: "<?php echo http_get_link('parser',array('do'=>'parse_lte_1199'));?>",
					data: { 'files': item1198_val,'item_id':'1198','project_id': '<?php echo $data_project['project_id'];?>'},
					dataType: 'json',
					success: function( response ) {						
						//hide loading spinner
						$('#loading-spinner').hide();
										
						var _return_data = response.data;
						var _filename = response.filename;
						var item_id = 1204;
						
						update_LTE_field_import(item_id,_return_data,_filename);
					}
				});
			}
			else {
				//prompt to notify user that they need to upload a log to #1198 before using this feature
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">Anritsu Log Required</h3>  Please upload Anritsu Log to item <i><b>#1198</b></i> under <i><b>Project Assets</b></i> tab and try again.</div>');?>', "<?php echo string_get_word('Ok');?>" );
				
				//move to Project Assets Tab
				$('.nav-tabs a[href=#tabs-6]').tab('show');
			}
		});
		
		/* LTE 1205 - import from logs button */
		$('#lte_excel_parse-1205').click(function(e) {
			//check if we have at least 1 log to extract from (#1203)
			var item1203_val = $('#info-1203-col_1-attachmentHiddenField').val();			
			var msg = "";
			
			if (item1203_val!='') {
				//show loading spinner overlay
				$('#loading-spinner').show();
				
				//parse log 1203
				$.ajax({
					type: "POST",
					url: "<?php echo http_get_link('parser',array('do'=>'parse_lte_1203'));?>",
					data: { 'files': item1203_val,'item_id':'1203','project_id': '<?php echo $data_project['project_id'];?>'},
					dataType: 'json',
					success: function( response ) {						
						//hide loading spinner
						$('#loading-spinner').hide();
										
						var _return_data = response.data;
						var _filename = response.filename;
						var item_id = 1205;
						
						update_LTE_field_import(item_id,_return_data,_filename);
					}
				});
			}
			else {
				//prompt to notify user that they need to upload a log to #1203 before using this feature
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">Anritsu Log Required</h3>  Please upload Anritsu Log to item <i><b>#1203</b></i> under <i><b>Project Assets</b></i> tab and try again.</div>');?>', "<?php echo string_get_word('Ok');?>" );
				
				//move to Project Assets Tab
				$('.nav-tabs a[href=#tabs-6]').tab('show');
			}
		});
		
		/* LTE 1206 - import from logs button */
		$('#lte_excel_parse-1206').click(function(e) {
			//check if we have at least 1 log to extract from (#1202)
			var item1202_val = $('#info-1202-col_1-attachmentHiddenField').val();			
			var msg = "";
			
			if (item1202_val!='') {
				//show loading spinner overlay
				$('#loading-spinner').show();
				
				//parse log 1202
				$.ajax({
					type: "POST",
					url: "<?php echo http_get_link('parser',array('do'=>'parse_lte_1202'));?>",
					data: { 'files': item1202_val,'item_id':'1202','project_id': '<?php echo $data_project['project_id'];?>'},
					dataType: 'json',
					success: function( response ) {						
						//hide loading spinner
						$('#loading-spinner').hide();
										
						var _return_data = response.data;
						var _filename = response.filename;
						var item_id = 1206;
						
						update_LTE_field_import(item_id,_return_data,_filename);
					}
				});
			}
			else {
				//prompt to notify user that they need to upload a log to #1202 before using this feature
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">Anritsu Log Required</h3>  Please upload Anritsu Log to item <i><b>#1202</b></i> under <i><b>Project Assets</b></i> tab and try again.</div>');?>', "<?php echo string_get_word('Ok');?>" );
				
				//move to Project Assets Tab
				$('.nav-tabs a[href=#tabs-6]').tab('show');
			}
		});
		
		/* LTE 1238 - import from logs button */
		$('#lte_excel_parse-1238').click(function(e) {
			//check if we have at least 1 log to extract from (#1237)
			var item1237_val = $('#info-1237-col_1-attachmentHiddenField').val();			
			var msg = "";
			
			if (item1237_val!='') {
				//show loading spinner overlay
				$('#loading-spinner').show();
				
				//parse log 1237
				$.ajax({
					type: "POST",
					url: "<?php echo http_get_link('parser',array('do'=>'parse_lte_1237'));?>",
					data: { 'files': item1237_val,'item_id':'1237','project_id': '<?php echo $data_project['project_id'];?>'},
					dataType: 'json',
					success: function( response ) {						
						//hide loading spinner
						$('#loading-spinner').hide();
										
						var _return_data = response.data;
						var _filename = response.filename;
						var item_id = 1238;
						
						update_LTE_field_import(item_id,_return_data,_filename);
					}
				});
			}
			else {
				//prompt to notify user that they need to upload a log to #1237 before using this feature
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">Anritsu Log Required</h3>  Please upload Anritsu Log to item <i><b>#1237</b></i> under <i><b>Project Assets</b></i> tab and try again.</div>');?>', "<?php echo string_get_word('Ok');?>" );
				
				//move to Project Assets Tab
				$('.nav-tabs a[href=#tabs-6]').tab('show');
			}
		});
		
		/* NR 1249 - import from logs button */
		$('#nr_excel_parse-1249').click(function(e) {
			//check if we have at least 1 log to extract from (#1246)
			var item1246_val = $('#info-1246-col_1-attachmentHiddenField').val();			
			var msg = "";
			
			if (item1246_val!='') {
				//show loading spinner overlay
				//$('#loading-spinner').show();
				
				//parse log 1246
				$.ajax({
					type: "POST",
					url: "<?php echo http_get_link('parser',array('do'=>'parse_nr_1246'));?>",
					data: { 'files': item1246_val,'item_id':'1246','project_id': '<?php echo $data_project['project_id'];?>'},
					dataType: 'json',
					success: function( response ) {						
						//hide loading spinner
						$('#loading-spinner').hide();
										
						var _return_data = response.data;
						var _filename = response.filename;
						var item_id = 1249;
						
						update_NR_field_import(item_id,_return_data,_filename);
					}
				});
			}
			else {
				//prompt to notify user that they need to upload a log to #1246 before using this feature
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">Anritsu Log Required</h3>  Please upload Anritsu Log to item <i><b>#1246</b></i> under <i><b>Project Assets</b></i> tab and try again.</div>');?>', "<?php echo string_get_word('Ok');?>" );
				
				//move to Project Assets Tab
				$('.nav-tabs a[href=#tabs-6]').tab('show');
			}
		});
		
		/* ENDC 1250 - import from logs button */
		/*
		$('#endc_excel_parse-1250').click(function(e) {
			//check if we have at least 1 log to extract from (#1245)
			var item1245_val = $('#info-1245-col_1-attachmentHiddenField').val();	
			//check if we have at least 1 log to extract from (#1246)
			var item1246_val = $('#info-1246-col_1-attachmentHiddenField').val();	
			//check if we have at least 1 log to extract from (#1247)
			var item1247_val = $('#info-1247-col_1-attachmentHiddenField').val();	
			var msg = "";
			
			if (item1245_val!='' & item1246_val!='' & item1247_val!='') {
				//show loading spinner overlay
				$('#loading-spinner').show();
				
				//parse log 1245,1246,1247 
				$.ajax({
					type: "POST",
					url: "<?php echo http_get_link('parser',array('do'=>'parse_endc_1245_1246_1247'));?>",
					data: { 'files': item1245_val+'{::}'+item1246_val+'{::}'+item1247_val,'item_id':'1245{::}1246{::}1247','project_id': '<?php echo $data_project['project_id'];?>'},
					dataType: 'json',
					success: function( response ) {						
						//hide loading spinner
						$('#loading-spinner').hide();
										
						var _return_data = response.data;
						var _filename = response.filename;
						var item_id = 1250;

						update_ENDC_field_import(item_id,_return_data,_filename);
					}
				});
			}
			else {
				//prompt to notify user that they need to upload a log to #1246 before using this feature
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">Anritsu Log Required</h3>  Please upload Anritsu Log to item <i><b>#1245, 1246, 1247</b></i> under <i><b>Project Assets</b></i> tab and try again.</div>');?>', "<?php echo string_get_word('Ok');?>" );
				
				//move to Project Assets Tab
				$('.nav-tabs a[href=#tabs-6]').tab('show');
			}
		});
		*/
		
		/* ENDC roaming - import from logs button */			
		$("div[id^='endc_excel_parse-']").live('click', (function(e) {
			//get item id and attachment name
			var _idArr = $(this).attr('id').split("-");
			var fieldID = _idArr[1];
			
			//if this is item #1278, we skip it and let saDL function take care of it
			if (fieldID==1278) {
				return;
			}
		
			//array that stores all log file number reference
			var country_logs_arr = {
				1250: "1245-1246-1247",		//home
				1282: "1279-1280-1281",		//USA TMO
				1283: "1284-1285-1286",		//USA AT&T
				1287: "1288-1289-1290",		//USA Verizon
				1291: "1292-1293-1294",		//USA US Cellular
				1295: "1296-1297-1298",		//USA Carolina West
				1299: "1300-1301-1302",		//UK
				1303: "1304-1305-1306",		//Italy
				1307: "1308-1309-1310",		//France
				1311: "1312-1313-1314",		//Japan
				1315: "1316-1317-1318",		//Australia
				1319: "1320-1321-1322",		//Spain
				1323: "1324-1325-1326",		//Mexico
				1327: "1328-1329-1330",		//Portugal
				1331: "1332-1333-1334",		//UAE
				1335: "1336-1337-1338",		//Netherland
				1339: "1340-1341-1342",		//Switzerland
				1343: "1344-1345-1346"		//Poland
			};				
							
			//extract log item ids
			var item_ids = country_logs_arr[fieldID].split('-');
			
			//extract the item IDs
			var eutraID = item_ids[0];
			var nrID = item_ids[1];
			var mrdcID = item_ids[2];
			
			//check if we have at least 1 log to extract for EUTRA
			var itemEUTRA_val = $('#info-'+eutraID+'-col_1-attachmentHiddenField').val();	
			//check if we have at least 1 log to extract for NR
			var itemNR_val = $('#info-'+nrID+'-col_1-attachmentHiddenField').val();	
			//check if we have at least 1 log to extract for MRDC
			var itemMRDC_val = $('#info-'+mrdcID+'-col_1-attachmentHiddenField').val();	

		
			if (itemEUTRA_val!='' & itemNR_val!='' & itemMRDC_val!='') {
				//show loading spinner overlay
				$('#loading-spinner').show();
				
				//parse logs 
				$.ajax({
					type: "POST",
					url: "<?php echo http_get_link('parser',array());?>&do=parse_endc_"+eutraID+"_"+nrID+"_"+mrdcID,
					data: { 'files': itemEUTRA_val+'{::}'+itemNR_val+'{::}'+itemMRDC_val,'item_id': eutraID+'{::}'+nrID+'{::}'+mrdcID,'project_id': '<?php echo $data_project['project_id'];?>'},
					dataType: 'json',
					success: function( response ) {						
						//hide loading spinner
						$('#loading-spinner').hide();
										
						var _return_data = response.data;
						var _filename = response.filename;
						var item_id = fieldID;

						update_ENDC_field_import(item_id,_return_data,_filename);
					}
				});
			}
			else {
				//prompt to notify user that they need to upload a log to #1246 before using this feature
				//prepare string
				var output_string = '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">Anritsu Log Required</h3>  Please upload Anritsu Log to log items <i><b>#eutraID, #nrID, #mrdcID</b></i> under <i><b>Project Assets</b></i> tab and try again.</div>');?>';
				
				//replace string with correct log item ids
				output_string = output_string.replace('eutraID',eutraID);
				output_string = output_string.replace('nrID',nrID);
				output_string = output_string.replace('mrdcID',mrdcID);
				
				bootbox.alert( output_string, "<?php echo string_get_word('Ok');?>" );
				
				//move to Project Assets Tab
				$('.nav-tabs a[href=#tabs-6]').tab('show');
			}

		}));
		
		/* SA-DL 1278 - import from logs button */
		$('#endc_excel_parse-1278').click(function(e) {
			//check if we have at least 1 log to extract from (#1245)
			var item1246_val = $('#info-1246-col_1-attachmentHiddenField').val();	
			var msg = "";
			
			if (item1246_val!='') {
				//show loading spinner overlay
				$('#loading-spinner').show();
				
				//parse log 1246 
				$.ajax({
					type: "POST",
					url: "<?php echo http_get_link('parser',array('do'=>'parse_saDL_1278'));?>",
					data: { 'files': item1246_val,'project_id': '<?php echo $data_project['project_id'];?>'},
					dataType: 'json',
					success: function( response ) {						
						//hide loading spinner
						$('#loading-spinner').hide();
										
						var _return_data = response.data;
						var _filename = response.filename;
						var item_id = 1278;

						//update_ENDC_field_import(item_id,_return_data,_filename);
						update_saDL_field_import(item_id,_return_data,_filename);
					}
				});
			}
			else {
				//prompt to notify user that they need to upload a log to #1246 before using this feature
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">Anritsu Log Required</h3>  Please upload Anritsu Log to item <i><b>#1246</b></i> under <i><b>Project Assets</b></i> tab and try again.</div>');?>', "<?php echo string_get_word('Ok');?>" );
				
				//move to Project Assets Tab
				$('.nav-tabs a[href=#tabs-6]').tab('show');
			}
		});
		
		/* 30/10 n66 NSA ASY 1274 - parse from log button */
		$('#30_10_n66_nsa_asy_parse-1274').click(function(e) {
			//check if #1249 parsed
			var item1249_val = $('#info-1249-col_1').val();
			//check if #1250 parsed
			var item1250_val = $('#info-1250-col_1').val();
			
			var item1249_selector_val = $('#info-1249-col_1-nr_band_support_selector').val();
			var item1250_selector_val = $('#info-1250-col_1-endc_support_selector').val();

			
			if (item1249_selector_val =='Supported' && item1250_selector_val =='Supported' && item1249_val != '' && item1250_val != '') {
				//show loading spinner overlay
				$('#loading-spinner').show();
				
				//parse data for 1274
				$.ajax({
				type: "POST",
				url: "<?php echo http_get_link('parser',array('do'=>'parse_30_10_n66_nsa_asy_1274'));?>",
				data: { '1249_val': item1249_val,'1250_val': item1250_val,'item_id':'1274','project_id': '<?php echo $data_project['project_id'];?>'},
				dataType: 'json',
				success: function( response ) {						
					//hide loading spinner
					$('#loading-spinner').hide();
									
					var _return_data = response.data;
					var _message = response.message;
					var item_id = 1274;
					
					//update field
					$('#info-1274-col_1').val(_return_data);
					$('#item-category-'+item_id ).attr('checked',true);
					
					var commentBox = $("#info-" + item_id + "-col_2");
					var d = new Date();
					d = formatDate(d);
					var oldVal = commentBox.val();
					if(oldVal != ''){
						var newVal = oldVal + ', ' + ' [ '+  '<?php echo $_current_user_name;?>' + ' - ' + d + '] ' + _message ;
					}else{
						newVal =   '['+  '<?php echo $_current_user_name;?>'+ ' - ' + d + '] ' + _message;
					}
					commentBox.val(newVal);
				}
				
				});

			}
			else if (item1249_val =='Not Supported' || item1250_val =='Not Supported') {
				//update field
				$('#info-1274-col_1').val('Not Supported');
				$('#item-category-1274').attr('checked',true);
			}
			else {
				//prompt to notify user that they need to parse #1249 and #1250 first
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">Data Required</h3>  Please parse items <i><b>#1249 and 1250</b> and try again.</div>');?>', "<?php echo string_get_word('Ok');?>" );
			}
		});
		
		/* extendedBand n77 SA #1355 - parse from log button */
		$('#extendedBand_n77_SA_parse-1355').click(function(e) {
			//check if we have at least 1 log to extract from (#1245)
			var item1246_val = $('#info-1246-col_1-attachmentHiddenField').val();	
			
			if (item1246_val!='') {
				//check if #1278 parsed
				var item1278_val = $('#info-1278-col_1').val();
				
				var item1278_selector_val = $('#info-1278-col_1-endc_support_selector').val();
				
				if (item1278_selector_val =='Supported' && item1278_val != '') {
					//show loading spinner overlay
					$('#loading-spinner').show();
					
					//parse data for 1355
					$.ajax({
					type: "POST",
					url: "<?php echo http_get_link('parser',array('do'=>'parse_extendedBand_n77_SA_1355'));?>",
					data: { '1278_val': item1278_val,'item_id':'1355','files': item1246_val,'project_id': '<?php echo $data_project['project_id'];?>'},
					dataType: 'json',
					success: function( response ) {						
						//hide loading spinner
						$('#loading-spinner').hide();
										
						var _return_data = response.data;
						var _message = response.message;
						var item_id = 1355;
						
						//update field
						$('#info-1355-col_1').val(_return_data);
						$('#item-category-'+item_id ).attr('checked',true);
						
						var commentBox = $("#info-" + item_id + "-col_2");
						var d = new Date();
						d = formatDate(d);
						var oldVal = commentBox.val();
						if(oldVal != ''){
							var newVal = oldVal + ', ' + ' [ '+  '<?php echo $_current_user_name;?>' + ' - ' + d + '] ' + _message ;
						}else{
							newVal =   '['+  '<?php echo $_current_user_name;?>'+ ' - ' + d + '] ' + _message;
						}
						commentBox.val(newVal);
					}
					
					});

				}
				else if (item1278_val =='Not Supported') {
					//update field
					$('#info-1355-col_1').val('Not Supported');
					$('#item-category-1355').attr('checked',true);
				}
				else {
					//prompt to notify user that they need to parse #1278 first
					bootbox.alert( '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">Data Required</h3>  Please parse items <i><b>#1278</b> and try again.</div>');?>', "<?php echo string_get_word('Ok');?>" );
				}
			}
			else {
				//prompt to notify user that they need to upload a log to #1246 before using this feature
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">Anritsu Log Required</h3>  Please upload Anritsu Log to item <i><b>#1246</b></i> under <i><b>Project Assets</b></i> tab and try again.</div>');?>', "<?php echo string_get_word('Ok');?>" );
				
				//move to Project Assets Tab
				$('.nav-tabs a[href=#tabs-6]').tab('show');
			}			
		});
		
		/* extendedBand n77 NSA #1356 - parse from log button */
		$('#extendedBand_n77_NSA_parse-1356').click(function(e) {
			//check if we have at least 1 log to extract from (#1245)
			var item1246_val = $('#info-1246-col_1-attachmentHiddenField').val();	
			
			if (item1246_val!='') {
				//check if #1250 parsed
				var item1250_val = $('#info-1250-col_1').val();
				
				var item1250_selector_val = $('#info-1250-col_1-endc_support_selector').val();
				
				if (item1250_selector_val =='Supported' && item1250_val != '') {
					//show loading spinner overlay
					$('#loading-spinner').show();
					
					//parse data for 1356
					$.ajax({
					type: "POST",
					url: "<?php echo http_get_link('parser',array('do'=>'parse_extendedBand_n77_NSA_1356'));?>",
					data: { '1250_val': item1250_val,'item_id':'1356','files': item1246_val,'project_id': '<?php echo $data_project['project_id'];?>'},
					dataType: 'json',
					success: function( response ) {						
						//hide loading spinner
						$('#loading-spinner').hide();
										
						var _return_data = response.data;
						var _message = response.message;
						var item_id = 1356;
						
						//update field
						$('#info-1356-col_1').val(_return_data);
						$('#item-category-'+item_id ).attr('checked',true);
						
						var commentBox = $("#info-" + item_id + "-col_2");
						var d = new Date();
						d = formatDate(d);
						var oldVal = commentBox.val();
						if(oldVal != ''){
							var newVal = oldVal + ', ' + ' [ '+  '<?php echo $_current_user_name;?>' + ' - ' + d + '] ' + _message ;
						}else{
							newVal =   '['+  '<?php echo $_current_user_name;?>'+ ' - ' + d + '] ' + _message;
						}
						commentBox.val(newVal);
					}
					
					});

				}
				else if (item1250_val =='Not Supported') {
					//update field
					$('#info-1356-col_1').val('Not Supported');
					$('#item-category-1356').attr('checked',true);
				}
				else {
					//prompt to notify user that they need to parse #1250 first
					bootbox.alert( '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">Data Required</h3>  Please parse items <i><b>#1250</b> and try again.</div>');?>', "<?php echo string_get_word('Ok');?>" );
				}
			}
			else {
				//prompt to notify user that they need to upload a log to #1246 before using this feature
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">Anritsu Log Required</h3>  Please upload Anritsu Log to item <i><b>#1246</b></i> under <i><b>Project Assets</b></i> tab and try again.</div>');?>', "<?php echo string_get_word('Ok');?>" );
				
				//move to Project Assets Tab
				$('.nav-tabs a[href=#tabs-6]').tab('show');
			}			
		});

		/* CA 1199 - import from logs button */
		$('#ca_excel_parse-1199').click(function(e) {
			//check if we have at least 1 log to extract from (#1198)
			var item1198_val = $('#info-1198-col_1-attachmentHiddenField').val();			
			var msg = "";
			
			if (item1198_val!='') {
				//show loading spinner overlay
				$('#loading-spinner').show();
				
				//parse log 1198
				$.ajax({
				type: "POST",
				url: "<?php echo http_get_link('parser',array('do'=>'parse_ca_1199'));?>",
				data: { 'files': item1198_val,'item_id':'1198','project_id': '<?php echo $data_project['project_id'];?>'},
				dataType: 'json',
				success: function( response ) {						
					//hide loading spinner
					$('#loading-spinner').hide();
									
					var _return_data = response.data;
					var _filename = response.filename;
					var item_id = 1199;
					
					update_CA_field_import(item_id,_return_data,_filename);
				}
				
				});
			}
			else {
				//prompt to notify user that they need to upload a log to #1198 before using this feature
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-danger"><h3 class="">Anritsu Log Required</h3>  Please upload Anritsu Log to item <i><b>#1198</b></i> under <i><b>Project Assets</b></i> tab and try again.</div>');?>', "<?php echo string_get_word('Ok');?>" );
				
				//move to Project Assets Tab
				$('.nav-tabs a[href=#tabs-6]').tab('show');
			}
		});
		
		/* Disable datepicker for view only mode */
		if (!view_only) {
			$( 'div[id^="dp3-"]' ).datepicker();
			$('div[id^="dp3-"]').on('show', function(ev){
				input = $(this).find('input');
			    $(input[0]).trigger('focus');
			});
			$('div[id^="dp3-"]').on('changeDate', function(ev){
				input = $(this).find('input');
			    inputId = input[0].id;
			    $(inputId).bind('change');
			    $('#' + inputId).trigger('change');
				$(this).datepicker('hide');
			});
			
			//is there a selected value for item #1124 yet? if no, then we select "Yes" by default
			if ($('#info-1124-col_1 :selected').val()=='') {
				$("#info-1124-col_1").val('Yes').trigger('change');
				
				//trigger update for this item
				$('#item-category-1124' ).attr('checked',true);
			}
		}
				
		/* select return tab */
		if ($('#return_tab').val() != '') {
			$('.nav-tabs a[href=#tabs-'+$('#return_tab').val()+']').tab('show');
		}
		
		/* Hide all rows not defined as master */	
		$("#content-list-wrapper table tr").not(".master").hide();
		$("#content-list-wrapper table tr td.master").click(function(){		
			$('.'+$(this).attr('rel')).toggle();
		});
		/*Actions to select category checkboxes*/
		$(".select-category").each(function (i,obj) {
			/*Click event*/
			$(this).click(function( e ) {
				//e.preventDefault();		
				$(".item-category-"+$(this).attr("rel")).each(function (i2,obj2) {
					$(obj2).attr('checked', !$(obj2).attr('checked'));
				});
				/* Toggle if not visible */
				if ( $('.ex-'+$(this).attr('rel')).is(':visible') ){
				
				}else{
					$('.ex-'+$(this).attr('rel')).toggle();
				}
			});
		});
		
		
		/*trigger to click on attachment upload button*/
		$('.upload_attachment_btn').click(function() {
			/*copy field information to attachment form*/
			$('#attachment_temp_field_id').val($(this).attr('id'));

			if (msie > 0) {
				$('#attachmentForm_wrapper').show();
			}
			else {
				$('#attachment').click();
			}
		});
		
		/*trigger to click on photo upload button*/
		$('.upload_image_btn').click(function() {
			/*copy field information to photoimg form*/
			$('#photoimg_temp_field_id').val($(this).attr('id'));
			
			if (msie > 0) {
				$('#imageForm_wrapper').show();
			}
			else {
				$('#photoimg').click();
			}
		});
		
		$('.image_IE_prompt_close').click(function () {
			$('#imageForm_wrapper').hide();
		});
		
		$('.attachment_IE_prompt_close').click(function () {
			$('#attachmentForm_wrapper').hide();
		});
		
		/*trigger image upload when user select a file on an image_upload item type*/
		$('#photoimg').change(function() {	
			//copy filename back to item_input field
			var field_id = $('#photoimg_temp_field_id').val().replace('-imageBtn','');
			$('#'+field_id).val($(this).val().split('\\').pop());
			//trigger field blur to chekmark 'items[]' so that this item will be included into the save() list.
			$('#'+field_id).blur();
			
			//get item id and put into form hidden item before ajaxForm submits
			var item_id = field_id.replace('info-','').replace('-col_1','');
			$('#imageForm_item_id').val(item_id);
			
			//clear photo_img_temp_field_id
			$('#photoimg_temp_field_id').val('')

			//show loading icon on preview area
			$('#'+field_id+'-imagepreview').html('');
			$('#'+field_id+'-imagepreview').html('<img src="loader3.gif" alt="Uploading...." />');
			
			
			//upload image, show uploaded image when it is completed.
			$("#imageform").ajaxForm({
				target: '#'+field_id+'-imagepreview',
				complete: function(response) {
					var new_filename;
					
					//if upload failed, then remove the file name from the field.
					if ($('#'+field_id+'-imagepreview').html().indexOf("Max size:") > -1 || $('#'+field_id+'-imagepreview').html().indexOf("space character.") > -1 ) {
						$('#'+field_id).val('');
					}
					else if ($('#'+field_id+'-imagepreview').html().indexOf("single_login") > -1 ) {
						$('#'+field_id+'-imagepreview').html('Something went wrong.  Please re-login and try again.')
					}
					else if($('#' +pcvButtonId).hasClass('btn-success')){ //if image updated when the pcv is pass ask for a reason
						isImage = true;
						changeHappenedPCVField = true;
						promptMsg = 'Please provide a reason for changing the "' + field_name + '" in textbox below.';
						oldFieldVal = oldImageVal;
						if(isInArray(itemId, alreadyPrompted) === false){
						showPromptToEnterUpdateReason(itemId, promptMsg, oldFieldVal, itemInputId);
						}else{
							dataReset();
						}
						
						//update field value with new filename
						new_filename = $('#imageForm_new_filename').val();
						
						//replace item value as new_filename
						$('#'+field_id).val(new_filename);
					}					
					else {
						//update field value with new filename
						new_filename = $('#imageForm_new_filename').val();
						
						//replace item value as new_filename
						$('#'+field_id).val(new_filename);
					}
					
					//hide actual image form
					$('#imageForm_wrapper').hide();
				}
			}).submit();			
		});
		
		/*trigger attachment upload when user select a file on an attachment item type*/
		$('#attachment').change(function() {	
			//copy filename back to item_input field
			var field_id = $('#attachment_temp_field_id').val().replace('-attachmentBtn','');
				
			$('#'+field_id).val($(this).val().split('\\').pop());
			//trigger field blur to chekmark 'items[]' so that this item will be included into the save() list.
			$('#'+field_id).blur();
			
			//copy field id to the attachment form
			var item_id = field_id.replace('info-','').replace('-col_1','');
			$('#attachment_item_id').val(item_id);
			$('#attachment_category_id').val($('#info-'+item_id+'-category').val());
			
			//remove all previously uploaded items
			$("button[id^='delete_attachment_btn-"+item_id+"']").trigger('click');
			
			//clear attachment_temp_field_id
			$('#attachment_temp_field_id').val('')

			//show loading icon on preview area
			$('#'+field_id+'-attachmentpreview').html('');
			$('#'+field_id+'-attachmentpreview').html('<img src="loader3.gif" alt="Uploading...." />');
			
			//upload image, show uploaded image when it is completed.
			$("#attachmentform").ajaxForm({
				target: '#'+field_id+'-attachmentpreview',
				complete: function(response) {
					//if upload failed, then remove the file name from the field.
					if ($('#'+field_id+'-attachmentpreview').html().indexOf("Max size:") > -1 || $('#'+field_id+'-attachmentpreview').html().indexOf("space character.") > -1 || $('#'+field_id+'-attachmentpreview').html().indexOf("Page token expired") > -1 ) {
					}
					else if ($('#'+field_id+'-attachmentpreview').html().indexOf("single_login") > -1 ) {
						$('#'+field_id+'-attachmentlistpreview').html('');
						$('#'+field_id+'-attachmentpreview').html('Something went wrong.  Please re-login and try again.')
					}
					else {		
						//copy the result to prepend to attachmentlistpreview
						//var orig_list = $('#'+field_id+'-attachmentlistpreview').html();
						var orig_list = '';
						var new_item = $('#'+field_id+'-attachmentpreview').html();
						$('#'+field_id+'-attachmentlistpreview').html(orig_list+new_item);
						$('#'+field_id+'-attachmentpreview').html('');	
						
						//add new item into the attachmentHiddenField list
						var new_filename = new_item.substr(new_item.indexOf('<a href'));
						new_filename = new_filename.substr(new_filename.indexOf(">")+1);
						new_filename = new_filename.substr(0,new_filename.indexOf("<"));
						
						var orig_hiddenList = $('#'+field_id+'-attachmentHiddenField').val();
						var new_hiddenList = orig_hiddenList+"{::}"+new_filename;
						//clean up the delimiter
						new_hiddenList = new_hiddenList.split("{::}");
						new_hiddenList = jQuery.grep(new_hiddenList, function(n){ return (n); });
						new_hiddenList = new_hiddenList.join("{::}");

						//replace the file list in both hidden field and filename field
						$('#'+field_id+'-attachmentHiddenField').val(new_hiddenList);
						
						 if($('#' +pcvButtonId).hasClass('btn-success')){ //if Attachment updated when the pcv is pass ask for a reason
								changeHappenedPCVField = true;
								isAttachment = true;
								newDocAdded = true;
								promptMsg = 'Please provide a reason for changing the "' + field_name + '" in textbox below.';
								if(isInArray(itemId, alreadyPrompted) === false){
									showPromptToEnterUpdateReason(itemId, promptMsg, oldFieldVal, itemInputId);
								}else{
									dataReset();
								}
							}
					}
					$('#'+field_id).val('');
					//hide actual image form
					$('#attachmentForm_wrapper').hide();
				}
			}).submit();			
		});
		
		//delete attachment button
		$("button[id^='delete_attachment_btn-']").live('click',function(e) {
			e.preventDefault();
			//get item id and attachment name
			var _idArr = $(this).attr('id').split("-");
			_idArr.shift();
			var idString = _idArr.join("-");
			
			//get attachment name
			var item_id = _idArr.shift();
			var filename = _idArr.join("-");

			var objectName = $(this).data('filename');

			// DELETE file from GCP bucket
			$.ajax({
					url: '/pc/deleteObjectFromCloud.php', // Replace with your server endpoint
					type: 'POST', // Type of request
					data: {
							objectName: `uploads/charters/${objectName}`,
							token: $('input[name="token"]').first().val()
					},
					dataType: 'json', // Expected data format from server
					success: function(response) {
						//remove the attachment name from attachment hidden list
						var attachmentList = $('#info-'+item_id+'-col_1-attachmentHiddenField').val();
						var _list = attachmentList.split("{::}");
						attachmentList = _list.filter(function(value) {
							return value != filename;
						});
						
						attachmentList = attachmentList.join("{::}");
						
						$('#info-'+item_id+'-col_1-attachmentHiddenField').val(attachmentList);
						
						//remove the attachment wrapper object	
						var _id = 'attachment_link_wrapper-'+idString;
						$("div[id='"+_id+"']").remove();
						//check if pcv was passed and user update the items then show prompt
						if($('#' +pcvButtonId).hasClass('btn-success')){ //if Attachment updated when the pcv is pass ask for a reason
							changeHappenedPCVField = true;
							isAttachment = true;
							docRemoved = true;
							itemInputId = 'info-' + itemId + '-col_1-attachmentlistpreview'; //need to hard code this preview div id with the selected item id
							promptMsg = 'Please provide a reason for changing the "' + field_name + '" in textbox below.';
							if(isInArray(itemId, alreadyPrompted) === false){
								showPromptToEnterUpdateReason(itemId, promptMsg, oldFieldVal, itemInputId);
							}else{
								dataReset();
							}
						}
					},
					error: function(jqXHR, textStatus, errorThrown) {
						alert('Error occoured while deleting file from storage');
					}
			});
		});
		
		/*Actions to select CA bands selector counter dropdown*/
		$(".ca-selector-counter").change(function() {
			var _idArr = $(this).attr('id').split("-");
			
			//hide all CCs first
			$('.'+_idArr[1]+'-'+_idArr[2]+'-CA_selector').hide();
			
			if ($(this).val()!='Not Applicable') {
				for(var i=1;i<=$(this).val();i++) {
					//if div already exist, then show it
					if ($('#'+_idArr[1]+'-'+_idArr[2]+'-CA_selector-'+i).length != 0 ) {
						$('#'+_idArr[1]+'-'+_idArr[2]+'-CA_selector-'+i).show();
					} else {
						//if div is does not exist, then append div to the container
						
						//build DIV
						var _item_id=_idArr[1];
						var _col=_idArr[2];
						var _selector='';
						var _bands_list = '<?php echo app_get_field_type('bands_lte_id','');?>';
						var _bandwidth_list = '<?php echo app_get_field_type('LTE_bandwidth','');?>';
						var _html='';
						//wrapper div
						_html+='<div id="'+_item_id+'-'+_col+'-CA_selector-'+i+'" class="'+_item_id+'-'+_col+'-CA_selector">';
		
						//table
						_html+='<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-condensed table-bordered" id="" style="background-color: #fff;margin-bottom: 0;">';
	
						//ca id header
						_html+='<tr>';
						_html+='	<th colspan="2" style="background-color: #ddd;">CA#'+i+'</th>';
						_html+='</tr>';
		
						//PCC
						_html+='<tr>';
						_html+='	<td width="60px;">PCC:</td>';
						_html+='<td>';
						_html+='<select id="'+_item_id+'-'+_col+'-CA_selector-'+i+'-b1" name="info['+_item_id+']['+_col+'][CA_selector]['+i+'][b1]" rel="'+_item_id+'" class="input-block-level items dropdown '+_selector+'">';
						_html+= _bands_list;
						_html+='</select>';
						_html+='</td>';
						_html+='</tr>';
	
						//PCC-BW
						_html+='<tr>';
						_html+='<td>PCC-BW:</td>';
						_html+='<td>';
						_html+='<select id="'+_item_id+'-'+_col+'-CA_selector-'+i+'-bw1" name="info['+_item_id+']['+_col+'][CA_selector]['+i+'][bw1]" rel="'+_item_id+'" class="input-block-level items dropdown '+_selector+'">';
						_html+= _bandwidth_list;
						_html+= '</select>';
						_html+='</td>';
						_html+='</tr>';

						//SCC
						_html+='<tr>';
						_html+='<td>SCC:</td>';
						_html+='<td>';
						_html+='<select id="'+_item_id+'-'+_col+'-CA_selector-'+i+'-b2" name="info['+_item_id+']['+_col+'][CA_selector]['+i+'][b2]" rel="'+_item_id+'" class="input-block-level items dropdown '+_selector+'">';
						_html+= _bands_list;
						_html+= '</select>';
						_html+='</td>';
						_html+='</tr>';
	
						//SCC-BW
						_html+='<tr>';
						_html+='<td>SCC-BW:</td>';
						_html+='<td>';
						_html+='<select id="'+_item_id+'-'+_col+'-CA_selector-'+i+'-bw2" name="info['+_item_id+']['+_col+'][CA_selector]['+i+'][bw2]" rel="'+_item_id+'" class="input-block-level items dropdown '+_selector+'">';
						_html+= _bandwidth_list;
						_html+= '</select>';
						_html+='</td>';
						_html+='</tr>';
		
						//SCC
						_html+='<tr>';
						_html+='<td>SCC:</td>';
						_html+='<td>';
						_html+='<select id="'+_item_id+'-'+_col+'-CA_selector-'+i+'-b3" name="info['+_item_id+']['+_col+'][CA_selector]['+i+'][b3]" rel="'+_item_id+'" class="input-block-level items dropdown '+_selector+'">';
						_html+= _bands_list;
						_html+= '</select>';
						_html+='</td>';
						_html+='</tr>';
		
						//SCC-BW
						_html+='<tr>';
						_html+='<td>PCC-BW:</td>';
						_html+='<td>';
						_html+='<select id="'+_item_id+'-'+_col+'-CA_selector-'+i+'-bw3" name="info['+_item_id+']['+_col+'][CA_selector]['+i+'][bw3]" rel="'+_item_id+'" class="input-block-level items dropdown '+_selector+'">';
						_html+= _bandwidth_list;
						_html+= '</select>';
						_html+='</td>';
						_html+'</tr>';
		
						//table end
						_html+='</table>';
	
						//close wrapper div
						_html+='</div>';
						
						//append the div into the field wrapper td
						var parent_td = $('td[id="ca_field_wrapper-'+_item_id+'"]');
						parent_td.append(_html);
					}
				}
			}
			
		});
		
		/*Action show/hide LTE max. bandwidth rows */
		$(".ic_approved_bands_selector").change(function() {
			//hide all LTE bandwidth rows first
			$("div[id^='lte_max_id_wrapper-']").hide();
			
			$('.ic_approved_bands_selector :selected').each(function(i,selected) {
				$("#lte_max_id_wrapper-"+$(selected).val()).show();
			});
			
			//make LTE Max. bandwidth item 'checked'
			$(".option_lte_max_bandwidth_item_checked").attr('checked','checked');
		});
		
		
		/*
		*	Device Family
		*/
		$(".device_family_parent_vendor").change(function() {
			var _itemID = $(this).attr('id');
			var selected_vendor = $(this).val();
			var prev_selected_value = $('#'+_itemID+'-device_family_parent-prev_selected_value').val();
			if (prev_selected_value != '') {
				prev_selected_value = prev_selected_value.split(",");
				prev_selected_value = prev_selected_value[1];
			}

			var device_family_project_groups_json = $('#device_family_project_groups').val();
			if (device_family_project_groups_json != '') {
				var device_family_project_groups = JSON.parse(device_family_project_groups_json);
			}
			else {
				var device_family_project_groups = null;
			}
			//we empty the select options first
			$('#'+_itemID+'-device_family_parent').empty();
			//add default value
			$('#'+_itemID+'-device_family_parent').append( '<option value="" selected="selected">------------------</option>');
			
			//do we have a vendor selection?
			if (selected_vendor !='') {
				//sort projects by project_name
				var sortable = [];
				$.each(device_family_project_groups[selected_vendor],function(key,value) {
					sortable.push([key,value.project_name,value.commercial_name]);
				});		
				sortable.sort(function(a,b) {
					 return a[1].localeCompare(b[1]);
				});
				
				for (var i=0; i< sortable.length;i++) {
					var project = sortable[i];
					var selected_html = '';
					//is this a selected project?
					if (prev_selected_value==project[0]) {
						selected_html = 'selected="selected"';
					}
		
					
					$('#'+_itemID+'-device_family_parent').append( '<option value="'+project[0]+'" '+selected_html+'>'+project[1]+'</option>');
				}
			}
		});
		
		/*
		* We trigger the change once when the page is loaded
		*/
		$(".device_family_parent_vendor").change();
		
		/*
		* HAC fields logic
		* if #990 = No / Not Applicable, #991 and #992 should automatically select "Not Applicable" and grey-out
		*/
		$("#info-990-col_1").change(function() {
			var input_val = $(this).val();
			
			if (input_val=="Yes" || input_val=="" ) { //=yes? we enable #991 and #992 fields
				$("#info-991-col_1").removeAttr('disabled');
				$("#info-992-col_1").removeAttr('disabled');
				
				
				//$("#info-991-col_1").val('');
				//$("#info-992-col_1").val('');
			}
			else { //=no or not applicable?  we disable #991 and #992 and select "Not Applicable" for them
				$("#info-991-col_1").attr('disabled', 'disabled');
				$("#info-992-col_1").attr('disabled', 'disabled');
				$("#info-991-col_1").val('Not Applicable');
				$("#info-992-col_1").val('Not Applicable');
			}
			
			//trigger update
			$('#item-category-991' ).attr('checked',true);
			$('#item-category-992' ).attr('checked',true);
		});
		
		/*
		* We trigger the change once when the page is loaded
		*/
		$("#info-990-col_1").change();
		
/*
 * Code between this block is to handle when user tries to update the field value when the PCV status is passed.
 * here we prompt user to provide the reason for the changes and then on saving the project we are updating the data verification history. 
 */
 		var multiselectId = new Array();
		// save the old values of all the multiselect options in an individual hidden field
 		$('select[id^= "info-"]').each(function(i){
 	 		//consider a multiselect field if has multiple attribute
 	 		if(this.hasAttribute('multiple')){
 	 	 		oldValueInitial = $(this).val();
 	 	 		selectId = this.id;
 	 	 		multiselectId.push(selectId);
 	 	 		$('#'+ selectId + '_old').val(oldValueInitial);
 	 		}
 		});
		// the items id's which were being updated when the PCV status was Pass
		var item_id_to_pcv = [];
		//on focus on PCV passed value get the old value
		var oldFieldVal,formSubmit = false, selectedId,caSelectorTypeId, alreadyExist,isAttachment = false, isCASelector = false,docRemoved = false,newDocAdded = false, newElement = false,dialogShown =true,singleValueField = false, multiselectField = false,isMultiBrand = false, isLTEMax = false;
		var oldFieldValObj = [];
		$("input[id^='info-'], select[id^='info-'], input[id='model_name'], select[id^='1115-col_1-CA_selector'],select[id^='1161-col_1-CA_selector'],select[id^='1162-col_1-CA_selector'],select[id^='1168-col_1-CA_selector'], #info-1123-col_1-imageBtn").on('focus', function (e){
 			selectedId = this.id;
 			//only do something if the focused field is col_1
			if(selectedId.indexOf('-col_1') >= 0){
				elementId = selectedId;
				//check if it's multibrand field
				if($('[id = '+ this.id + ']').length > 1){
					selectedId =$(this.name).selector;
					//then get the element by name
					selectedId = selectedId.replace(/[\[\]&]+/g,'-');
					selectedId = selectedId.substring(0,selectedId.lastIndexOf('-'));
					//add a new id with the value got form name attribute
					$(this).attr('new_id', selectedId);
					//get old value by new-id created earlier
					value = $("[new_id= " + selectedId + "]").val();
					//check if olfvalfield is empty means never clicked on any of the brand values
					if(jQuery.isEmptyObject(oldFieldValObj)){
						//just push the object with the parent_id and brandid = new_id and value
						oldFieldValObj = [
						               {currentid: this.id,
							            brandNameid: selectedId,
							            value: value}
										];
					}else{ //when the object is not empty has some old values
						for(i = 0 ; i < oldFieldValObj.length; i++){
							alreadyExist = false;
							//check if the parent id is different, then flush the old objects and push new value
							if(elementId !== oldFieldValObj[i].currentid){
								if(dialogShown === true){ // update the object with new field value only if the dialog is shown
									oldFieldValObj = [];
									oldFieldValObj.push({currentid: elementId,
						            	brandNameid: selectedId,
						            	value: value});
								}		
								newElement = true;
								break;						
							}else{ //when the parent id is same check if user clicked on same brand again
								newElement = false;
								if(oldFieldValObj[i].brandNameid === selectedId){
									alreadyExist = true;
									break;
								}
							}
						}
						//now if parent id is same and user clicked on different brand add that brand info to the object
						if(alreadyExist === false && newElement === false){
							oldFieldValObj.push({currentid: this.id,
				            	brandNameid: selectedId,
				           		 value: value});
						}
					}
					//set the isMultibrand to true
					if(dialogShown === true){
						isMultiBrand = true;
					}
				}else if(selectedId.indexOf('1115') > 0 || selectedId.indexOf('1161') > 0 || selectedId.indexOf('1162') > 0 
							||selectedId.indexOf('1168') > 0 || selectedId.indexOf('CA_selector') > 0){ // handling CA_selector
					//if the item is CA selector we need to grab all the old values in an object so in case if user cancels it should rollback to original values
					if(dialogShown === true){
						isCASelector = true;
					}
					selectedItemId = selectedId.split('-');
					//check which ca_selector is it 
					if((selectedItemId[0] == '1115') || (selectedItemId[1] == '1115')){
						caSelectorTypeId = '1115';
					}
					else if((selectedItemId[0] == '1161') || (selectedItemId[1] == '1161')){
						caSelectorTypeId = '1161';
					}
					else if((selectedItemId[0] == '1162') || (selectedItemId[1] == '1162')){
						caSelectorTypeId = '1162';
					}
					else if((selectedItemId[0] == '1168') || (selectedItemId[1] == '1168')){
						caSelectorTypeId = '1168';
					}
					value = $("#" + selectedId).val();
					if(jQuery.isEmptyObject(oldFieldValObj)){
						oldFieldValObj = [
						               {
							            brandNameid: selectedId,
							            value: value}
										];
					}else{
						for(i = 0 ; i < oldFieldValObj.length; i++){
							alreadyExist = false;
							//update object if was initiated in other multibrand field
							if(oldFieldValObj[i].brandNameid.indexOf(caSelectorTypeId) === -1){
								oldFieldValObj = [
								               {
									            brandNameid: selectedId,
									            value: value}
												];
								newElement = true;
								break;
							}else{
								newElement = false;
								if(oldFieldValObj[i].brandNameid === selectedId){
									alreadyExist = true;
									break;
								}
							}
						}
						if(alreadyExist === false && newElement === false){
							oldFieldValObj.push({
				            	brandNameid: selectedId,
				           		 value: value});
						}
					}
				}else if(selectedId.indexOf('info-1118') >= 0){ // handling LTE max 
					//get the IC approval value to loop through to get the lte max values
					var icApprovalVal = $('#info-1117-col_1').val();
					if(dialogShown === true){
						isLTEMax = true;
					}
					//if object is empty, loop through all the IC approval values to get the lte max values 
					if(jQuery.isEmptyObject(oldFieldValObj)){
						for(i = 0; i < icApprovalVal.length; i++){
							lteMaxId = 'info-1118-col_1-' + icApprovalVal[i];
							lteMaxVal = $('#' + lteMaxId).val();
							if(i == 0){
								oldFieldValObj = [{
									currentId: selectedId,
									brandNameid: lteMaxId,
									value: lteMaxVal}];
							}else{
								oldFieldValObj.push({
									currentId: selectedId,
									brandNameid: lteMaxId,
									value: lteMaxVal});
							}
						}
					}
				}else{ // either the selected field is a single value field or multiselect field
					//multiselect return an array
					if(selectedId === 'info-1123-col_1-imageBtn'){
						selectedId = 'info-1123-col_1';
					}
					singleValueField = true;
					if(dialogShown === true){
						oldFieldVal = $('#'+ selectedId).val();
						//if fiefox we need to get the old values for multiselect field from the hideen filed where we saved our old values earlier
						if(this.hasAttribute('multiple') && isFirefox === true){
							temp = $('#'+ selectedId + '_old').val();
							tempVal = temp.split(',');
							oldFieldVal = JSON.parse(JSON.stringify(tempVal));;
						}
					}
					//check if the oldvalue is an array means it's a multiselect value
					if(oldFieldVal instanceof Array){
						if(dialogShown === true){
							multiselectField = true;
							singleValueField = false;
						}
					}
				}
			}
		});
		var promptMsg,tabInfo,field_name,parentId,tabId,hiddenFieldIdAttachment,hiddenFieldValAttachment,buttonId,divIdToReplace,oldAttachmentVal,pcvButtonId,oldImagePreviewId,oldImageSrc,isImage = false, oldImageVal,isExcelCA = false,isExcelENDC = false,isExcelLTE = false,isExcelNR = false,itemInputId,oldFieldId,previousFieldId, itemId, changeHappenedPCVField = false;
		var alreadyPrompted = [];
		//handle images and document update for pcv pass fields
		$("button[id^='info-'], button[id^='delete_attachment_btn'").click(function (e){
			buttonId = this.id;
			//get the active tab on the page
			tabInfo = $('#project-tabs').find('li.active').find('a').attr('href');
			tabId = tabInfo.split('-');
			tabId = tabId[1];
			if($(this).text() == 'Choose File') {
				if(buttonId.indexOf('image') > -1){ //updating Device image
				field_name=  $($('#' + buttonId).parent().parent().prev().prev()[0]).text();
				oldImageVal = $('#' + buttonId).next().val();
				itemInputId = $('#' + buttonId).next().attr('id');
				oldImagePreviewId =  itemInputId + '-imagepreview';
				oldImageSrc = $('#' + oldImagePreviewId).find('img')[0];
				oldImageSrc =$(oldImageSrc).attr('src');
				pcvButtonId = itemInputId.split('-');
				itemId = pcvButtonId[1];
				}else if(buttonId.indexOf('attachmentBtn') > -1){ //attaching a document
					field_name = $($('#' + buttonId).parent().parent().prev().prev()[0]).text();
					itemInputId = buttonId;
					pcvButtonId = itemInputId.split('-');
					itemId = pcvButtonId[1];
					hiddenFieldIdAttachment = 'info-' + itemId +'-col_1-attachmentHiddenField';
					hiddenFieldValAttachment = $('#' + hiddenFieldIdAttachment).val();
					oldFieldVal = $($('#' + buttonId).parent().next()[0]).html();//saving the whole div which has the documents
					divIdToReplace = oldFieldVal.id;
				}
			 }else if(buttonId.indexOf('delete_attachment_btn') > -1){ // deleteing a document
				itemId = buttonId.split('-');
				itemId = itemId[1];
				hiddenFieldIdAttachment = 'info-' + itemId +'-col_1-attachmentHiddenField';
				hiddenFieldValAttachment = $('#' + hiddenFieldIdAttachment).val();
				field_name=  $($('#' + hiddenFieldIdAttachment).parent().parent().prev().prev()[0]).text();
				itemInputId = 'info-'+itemId +'-col_1-attachmentlistpreview';
				oldFieldVal = $($('#' + itemInputId).parent()[0]).html();//saving the whole div which has the documents
				divIdToReplace = oldFieldVal.id;
				
			 }
			 field_name = field_name.replace('*','').trim();
			pcvButtonId = 'data_verification-' + tabId + '-' + itemId;
		});
		//onchange fields check if pcv was passed
		$("input[id^='info-'], select[id^='info-'], input[id='model_name'], select[id^='1115-col_1-CA_selector'],select[id^='1161-col_1-CA_selector'],select[id^='1162-col_1-CA_selector'],select[id^='1168-col_1-CA_selector'],select[id^='info-1118'],button[id^='info-']").change( function (e){			
			if(itemInputId == ''  || dialogShown === true){ //no need to update input id if dialog is not being shown
				itemInputId = this.id;
				 previousFieldId = itemInputId;
				 //handle model number
				if(itemInputId == 'model_name'){
				 	itemId = 'model_number';
					var verification_status_model_number_button = $("#data_verification-summary-model_number");
					//data PCV passed add item id to update the pcv history
					if(verification_status_model_number_button.hasClass('btn-success')){
						if((isInArray(itemId, item_id_to_pcv) == false)){
							item_id_to_pcv.push(itemId);	
						}
						//store model number id to update the pcv history
						$('#pcv_updates').val(item_id_to_pcv);
					}
				}else if(itemInputId.indexOf('-col_1') >= 0){		
					itemId = itemInputId;				//handle general fields need to display a prompt to enter comment
					//itemInputId is the actual field id eg: 1164 and usually this.id returns something like info-1164-col
					//handle the CA selectors
					if(itemInputId.indexOf('CA_selector') >= 0 ){
						itemId = itemInputId.split('-');
						itemId = itemId[0];
						isCASelector = true;
					}	
					else{
						if(itemInputId.indexOf('1115') >= 0){
							isCASelector = true;
						}
						itemId = itemInputId.split('-');
						itemId = itemId[1];
					}
					//get the active tab on the page
					var tabInfo = $('#project-tabs').find('li.active').find('a').attr('href');
					var tabId = tabInfo.split('-');
					tabId = tabId[1];
					var verification_status_button = $("#data_verification-" + tabId + "-" + itemId);
					if(verification_status_button.hasClass('btn-success')){
					//getting the field name to show in the prompt
						if(itemId != 'model_name'){
							field_name = $("button[id=data_verification-" + tabId + "-" + itemId + "],button[id=data_verification-" + tabId + "-" + itemId +"]").parent().prev().text().replace('*','');
							if(field_name.indexOf('CTRL') > -1){
								field_name = field_name.substring(0,field_name.indexOf("CTRL"));
							}
							field_name = field_name.trim();
							promptMsg = 'Please provide a reason for changing the value of ' + '<bold>"' + field_name +'"</bold>' + ' in textbox below.';
							if((isInArray(itemId, item_id_to_pcv) == false)){ //we need to update these fields only if the prompt was not shown for this field earlier
								changeHappenedPCVField = true;
								dialogShown = false;
							}
						}
					 }
					else{
						dataReset();
					}
				}
			}
		});
		//handle form submission if the pcv field was updated
		$('#form-create').submit(function(e){
			if(dialogShown === false){
				formSubmit = true;
				e.preventDefault();
				dialogShown = true;
				showPromptToEnterUpdateReason(itemId, promptMsg,oldFieldVal, itemInputId, parentId);
			}
			//before submitting the form enable the fields which was disabled because of tier change or other dependent fields
			$('#release_type,#certification_reuse, #model_name,#device_type').removeAttr('disabled');
		});

		//handle enter refresh when pcv prompt is open
		$('body').on('keydown', function(event){
			var myself = this;
			if(event.which === 13 && ($('input').is(':focus') || $('[comment-input=comment]').length == 0)){
				event.preventDefault();
				$('#submitComment').click();
			}
		});
		//show prompt only if user clicks out of the field which was being updated
		var clickedElementId;
			$('body').click(function (e){
				if(changeHappenedPCVField === true){
					//for multiselect wee need parent id cause values does not have id's
					parentId = $(e.target).parent().attr('id');
					clickedElementId = e.target.id;
					if( typeof parentId == 'undefined'){
						parentId = '';
					}
					if( typeof itemInputId == 'undefined'){
						itemInputId = '';
					}
					if(isFirefox === true || isIE === true && $(e.target).is('option') === true){
						//get the select id 
						if($(e.target).parent()[0].id != '' ){
							clickedElementId = $(e.target).parent()[0].id;
						}else{
							clickedElementId = e.target.id;
						}
						parentId =  $(e.target).parent().parent()[0].id;
						if(multiselectField === true){
							parentId =  $(e.target).parent()[0].id;
						}
					}
					else if(isIE === true ){
						parentId = e.target.id;
					}
					//single value fields prompt
					if(clickedElementId != itemInputId && dialogShown === false  && singleValueField === true && isCASelector === false){
						dialogShown = true;
						if((isInArray(itemId, alreadyPrompted) === false)){
							showPromptToEnterUpdateReason(itemId, promptMsg,oldFieldVal, itemInputId, parentId);
						}else{
							dataReset();
						}
					}
					// Multibrand fields prompt
					else if(clickedElementId != itemInputId  && dialogShown === false && isCASelector === false && isMultiBrand === true){
						dialogShown = true;
						if((isInArray(itemId, alreadyPrompted) === false)){
							showPromptToEnterUpdateReason(itemId, promptMsg,oldFieldValObj, itemInputId,parentId);
						}else{
							dataReset();
						}
					}
					//CA selector prompt
					else if((clickedElementId.indexOf(caSelectorTypeId) == -1 && (clickedElementId.indexOf('CA_selector') == -1) || (clickedElementId.indexOf('col_2') > -1)) && dialogShown === false && isCASelector === true && isMultiBrand === false){
						dialogShown = true;
						if((isInArray(caSelectorTypeId, alreadyPrompted) === false) && (isInArray('CA_selector', alreadyPrompted) === false)){
							showPromptToEnterUpdateReason(itemId, promptMsg,oldFieldValObj, itemInputId,parentId);
						}else{
							dataReset();
						}
					}
					//Multiselect field prompt
					else if(parentId != itemInputId && dialogShown === false && multiselectField === true && isLTEMax === false){
						dialogShown = true;
						if((isInArray(itemId, alreadyPrompted) === false)){
							showPromptToEnterUpdateReason(itemId, promptMsg,oldFieldVal, itemInputId,parentId);
						}else{
							dataReset();
						}
					}
					//lte max prompt
					else if((parentId.indexOf('lte_max_id_wrapper') == -1  && (clickedElementId.indexOf('lte_max_id_wrapper') == -1) && parentId.indexOf('1118') == -1  && ((clickedElementId.indexOf('1118') == -1)) || (clickedElementId.indexOf('col_2') > -1) )  && dialogShown === false  && isLTEMax === true){
						dialogShown = true;
						if((isInArray('1118', alreadyPrompted) === false) && (isInArray('lte_max_id', alreadyPrompted) === false)){
							showPromptToEnterUpdateReason(itemId, promptMsg,oldFieldValObj, itemInputId, parentId);
						}else{
							dataReset();
						}
					}
				}
			});
		
//show prompt to get the reason from user when user updates the field value of PCV passed field
		var showPromptToEnterUpdateReason = function(itemId, msg, oldFieldVal, itemInputId, parentId){
			var dialogPrompt = bootbox.prompt(msg, function(result){
				//chekc if user click on multiselect item before the prompt in that case assign old values back
				if(((isInArray(parentId, multiselectId) === true) || (isInArray(clickedElementId, multiselectId) === true)) && formSubmit === false){
					finalNewId = parentId;
					if(isInArray(clickedElementId, multiselectId) === true){
						finalNewId = clickedElementId;
					}
					oldval = $('#' + finalNewId + '_old').val();
					oldval = oldval.split(',');
					$('#' + finalNewId).val(oldval);
				}
				if(result !== null){
					result = result.trim();
				}
				if(result !== '' && result !== null){
					//update old value if someone updates the value
					if($('#' + itemInputId).has('multiple')){
						$('#' + itemInputId + '_old').val($('#' + itemInputId).val());
					}
					if((isInArray(itemId, item_id_to_pcv) == false)){ //add item to array to update the pcv history
						item_id_to_pcv.push(itemId);
					}
					if(itemInputId.indexOf(caSelectorTypeId) > -1 || itemInputId.indexOf('CA_selector') > -1){ //add ca selector id to check if already prompted
						alreadyPrompted.push(caSelectorTypeId);
					}
					else if(itemInputId.indexOf('1118') > -1 || itemInputId.indexOf('lte_max_id') > -1){ // add ic approval id
						alreadyPrompted.push('1118');
					}else if(itemInputId.indexOf('1123') > -1 ){
						alreadyPrompted.push('1123');
					}else if(itemInputId.indexOf('attachmentBtn') > -1  || itemInputId.indexOf('delete_attachment_btn')){
						alreadyPrompted.push(itemId);
					}else{
						alreadyPrompted.push(itemInputId);
					}
					//empty the old values
					oldFieldValObj = [];
					oldFieldVal = '';
					//update the item id array to update the PCV verification
					$('#pcv_updates').val(item_id_to_pcv);
					$('.backdrop-image').css('display', 'none');
					var newResult = result.trim();
					var commentBox = $("#info-" + itemId + "-col_2");
					var d = new Date();
					d = formatDate(d);
					var oldVal = commentBox.val();
					if(oldVal != ''){
						var newVal = oldVal + ', ' + ' [ '+  '<?php echo $_current_user_name;?>' + ' - ' + d + '] ' + newResult ;
					}else{
						newVal =   '['+  '<?php echo $_current_user_name;?>'+ ' - ' + d + '] ' + newResult;
					}
					commentBox.val(newVal);
					dataReset();
				}else if(result === ''){
					$('.backdrop-image').css('display', 'none');
					bootbox.alert('You can not proceed without providing the reason.',function (){
						//call to create the same prompt
						showPromptToEnterUpdateReason(itemId, msg,oldFieldVal, itemInputId);
					});
				}else if (result === null){ //no reason provided for the update set value back to original value
					var cancelMsg ="Since you have not provided the reason to update the field, the value has been set back to old value.";
					dialogPrompt.modal('hide');
						bootbox.alert(cancelMsg,function(){
							$('.backdrop-image').css('display', 'none');
							if(isMultiBrand === true ){//Multibrand values
								dataReset();				
								oldFieldValObj.forEach(function(element){
									$('[new_id ='+element.brandNameid +']').val(element.value);
								});
							}else if(isCASelector === true || isLTEMax === true ){ //not a multibrand or multi select but has multiple values
								oldFieldValObj.forEach(function(element){
									if(element.brandNameid == 'info-' + caSelectorTypeId + '-col_1'){
										caSelectorLength = element.value;
									}
									$('#' +element.brandNameid).val(element.value);
								});
								//show all the ca option divs ca selector
								if(isCASelector === true){
									$("div[id^='" + caSelectorTypeId + "-col_1-CA_selector']").hide();
									for(i = 1; i <= caSelectorLength; i++){
										$("#" + caSelectorTypeId + "-col_1-CA_selector-" + i).show();
									}
								}
								dataReset();
							}else if(isImage === true){
								dataReset();
								$('#'+itemInputId).val(oldFieldVal);
								$($('#'+oldImagePreviewId)[0]).find('img').attr('src',oldImageSrc);
							}else if(isExcelCA === true){
								dataReset();
								
								$('#'+itemInputId).val(oldFieldVal);								
								var _return_data = jQuery.parseJSON( oldFieldVal);
								CA_tooltip_output(itemId, _return_data);
							}else if(isExcelENDC === true){
								dataReset();
								
								$('#'+itemInputId).val(oldFieldVal);								
								var _return_data = jQuery.parseJSON( oldFieldVal);
								ENDC_tooltip_output(itemId, _return_data);
							}else if(isExcelLTE === true){
								dataReset();
								
								$('#'+itemInputId).val(oldFieldVal);								
								var _return_data = jQuery.parseJSON( oldFieldVal);
								LTE_tooltip_output(itemId, _return_data);
							}else if(isExcelNR === true){
								dataReset();
								
								$('#'+itemInputId).val(oldFieldVal);								
								var _return_data = jQuery.parseJSON( oldFieldVal);
								NR_tooltip_output(itemId, _return_data);
							}else if(isAttachment === true){
								dataReset();
								if(newDocAdded === true){
									newDocAdded = false;
									$($('#' + itemInputId).parent().next()[0]).html(oldFieldVal);
									$('#' + hiddenFieldIdAttachment).val(hiddenFieldValAttachment);
								}else if(docRemoved === true){
									docRemoved = false;
									$($('#' + itemInputId).parent()[0]).html(oldFieldVal);
									$('#' + hiddenFieldIdAttachment).val(hiddenFieldValAttachment);
								}
							}else{
								$('#' + previousFieldId ).val(oldFieldVal);
								//show lte max
								if(previousFieldId == 'info-1117-col_1'){
									//hide the un-selected LTE max options
									$("div[id^='lte_max_id_wrapper-']").hide();
									$('.ic_approved_bands_selector :selected').each(function(i,selected) {
										$("#lte_max_id_wrapper-"+$(selected).val()).show();
									});
								}
								dataReset();
							}
							//empty the old values
							oldFieldValObj =[];
							oldFieldVal= '';
							dataReset();
						});
				}
			});
				return dialogPrompt;
		}
		//this is to stop closing the prompt when user click outside the prompt window
		//adding my own backdrop div when ever backdrop div is being created by modal itself
		$(document).on('DOMNodeInserted', function(e){
			if($(e.target).is('.modal-backdrop') && changeHappenedPCVField === true){
				$('a.close').attr('data-handler', '0');
				$('.bootbox').attr({'data-keyboard': 'false',
						'data-backdrop' :'static'});
				$('.modal-body input').attr('style', 'width:100%;');
				$('.modal-body input').attr('comment-input','comment');
				$('.modal-footer a.btn-primary').attr('id', 'submitComment');
				$('.modal-footer a.null').addClass('btn-danger');
				setTimeout(function(){
					$('[comment-input=comment]').focus();
				},10);
				$('.modal-backdrop').remove();
				$('.bootbox').addClass('in');
				//check if backdrop div already exist
				if($('#backdrop-div').length > 0){
					$('#backdrop-div').show();
				}else{
					$('<div class ="backdrop-image" id= "backdrop-div"></div>').insertBefore($('.navbar'));
				}
				
			}
		});
		
		//check element in array
		function isInArray(value, array){
			return array.indexOf(value)> -1;
		}
		//date formatting
		function formatDate(date) {
		  var hours = date.getHours();
		  var minutes = date.getMinutes();
		  var seconds = date.getSeconds();
		  var year = date.getFullYear();
		  var month = date.getMonth() + 1;
		  var days = date.getDate();
		  if( hours < 10 ){
			  hours = '0'+ hours;
		  }
		  if( minutes < 10 ){
			  minutes = '0'+ minutes;
		  }
		  if( seconds < 10 ){
			  seconds = '0'+ seconds;
		  }
		  if( days < 10 ){
			  days = '0'+ days;
		  }
		  if( month < 10 ){
			  month = '0'+ month;
		  }
		  var fullyear = year + '-' + month +'-' +days;
		  var strTime = hours + ':' + minutes + ':' + seconds;
		  return fullyear  + " " + strTime;
		}
		//reset the variables used in pcv update
		function dataReset(){
			if(formSubmit === true){
				$('#form-create').trigger('submit');
			}
			changeHappenedPCVField = false;
			isMultiBrand = false;
			isLTEMax = false;
			multiselectField = false;
			isCASelector = false;
			singleValueField = false;
			isImage = false;
			isExcelCA = false;
			isExcelENDC = false;
			isExcelLTE = false;
			isExcelNR = false;
			isAttachment = false;
			formSubmit = false;
		}
		/*
		*Code end to handle PCV
		*/
		
		/*
		* Code for ca_excel field
		*/ 
		//show/hide button when user trigger value change for the support dropdown button
		$("[id$='-ca_support_selector']").change(function(e) {
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			//hide tooltip div
			$('i[id^="ca_excel_list_tooltip"]').tooltip('hide');
			
			//if selection is "Not Supported" or blank, we clear the current collected data in the hidden field, and replace the selected value
			if ($(this).val() != "Supported") {
				//replace hidden field value with the selected value in dropdown option
				$('#info-'+item_id+'-col_1').val($(this).val());
				
				//clear the preview section
				$('#ca_excel_output-'+item_id).html('');
				
				//hide the ca buttons
				$('#info-'+item_id+'-col_1-ca_control_wrapper').hide();
			}
			else {
				//clear the selection
				$('#info-'+item_id+'-col_1').val('');
				
				//show the ca buttons
				$('#info-'+item_id+'-col_1-ca_control_wrapper').show();
			}
			
			//trigger update
			$('#item-category-'+item_id ).attr('checked',true);
		});
		
		//trigger excel upload file browsing
		$('span[id^="ca_excel_upload_trigger_btn"]').click(function() {
			//update the item_id before triggering the upload
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			$('#ca_excel_item_id').val(item_id);
			$('#ca_excel_upload_btn').trigger('click');
		});
		
		//download CA excel button
		$('.download_ca_excel_btn').click(function(e) {
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			
			//copy item hidden value to excel download form hidden value
			var json_value = $('#info-'+item_id+'-col_1').val();
			
			$('#excel_download_form-ca_json').val(json_value);
			
			$('#excel_download_form').submit();
		});
		
		//excel file upload - CA
		$(function () {
			'use strict';
			// Initialize the jQuery File Upload widget:
			$('#fileupload').fileupload({
				autoUpload: true,
				acceptFileTypes: /(\.|\/)(xlsx|xls|csv)$/i
			}).bind('fileuploadcompleted', function (e, data) {/* ... */
				/* List the results of the excel file (preview)*/
				var _return_data = jQuery.parseJSON( data.result[0].data );
				var item_id = $('#ca_excel_item_id').val();
				
				update_CA_field_import(item_id,_return_data,_return_data['filename']);
			}).bind('fileuploadfailed', function (e, data) {/* ... */
				/* List the results of the excel file (preview)*/
				var _return_data = jQuery.parseJSON( '{"error":"true","error_message":"Invalid file.","filename":"Invalid file"}' );
				var item_id = $('#ca_excel_item_id').val();

				update_CA_field_import(item_id,_return_data,_return_data['filename']);
			})
			.bind('fileuploadstart', function(e,data) {
				//display progress bar 
				$('#ca_excel_wrapper').show();
			});
		});	
		
		//look for ca_excel hidden fields with values
		$(".ca_excel").each(function() {
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			var json_value = $(this).val();
			
			//if there is a saved value, update the field output area
			if (json_value != '' && json_value !='Not Supported'){
				var _return_data = jQuery.parseJSON( json_value);
				CA_tooltip_output(item_id, _return_data);
			}
		});
		
		//function to build the CA data in tooltip format
		function CA_tooltip_output(item_id, json_data) {
			/* List the results of the excel file (preview)*/
			var _return_data = json_data;
						
			var tr = '';
			
			//clear the preview table with clean empty table
			//replace table with new header					
			var table_template = tmpl("preview_table_template",_return_data['CA_128']);
			$('#ca_excel_table_review').html(table_template);
			
			//hide all existing tooltips first
			$('[data-toggle="tooltip"]').tooltip("hide");
			
			//any error?
			if (_return_data['error']) {
				var tool_tip_wrapper = "<br/><i class='icon-warning-sign'></i>"+_return_data['error_message'];
				
				//update the ca_excel_field with the tooltip output
				$('#ca_excel_output-'+item_id).html(tool_tip_wrapper);
			}
			else {
			
				//combo counter
				var combo_counter=0;
				for (var key in _return_data['CA_128']['combos']) {
					tr = tmpl("tmpl-preview-list", _return_data['CA_128']['combos'][key]);
					$('#ca_excel_preview-table tr:last').after(tr);
					combo_counter++;
				}			
				//display the returned value back into the field review area
				//get item_id
				var ca_table = $('#ca_excel_preview-table').html();
				var tool_tip_wrapper = "<br/>"+combo_counter+" CA configuration found.";
				if (combo_counter > 0 ) {
					tool_tip_wrapper += "<br/><span class='btn' id='ca_excel_list_button-"+item_id+"'>Show/Hide CA List <i id='ca_excel_list_tooltip-"+item_id+"' class='icon-list-alt' data-toggle='tooltip' data-trigger='manual' data-placement='bottom' data-original-title='"+ca_table+"'></i></span>";
				}		
				
				//update the ca_excel_field with the tooltip output
				$('#ca_excel_output-'+item_id).html(tool_tip_wrapper);
				
				/* Enable hover tooltip feature*/
				$('[data-toggle="tooltip"]').tooltip();   
				$('[data-toggle="tooltip"]').click(function (e) { e.preventDefault();});
				$('#ca_excel_list_button-'+item_id).click(function() {
					$('i[id="ca_excel_list_tooltip-'+item_id+'"]').tooltip('toggle');
				});
				
				//SPECIAL CATCH. if 0 CA found. then we just select "Not Supported" for the main field.
				if (combo_counter == 0) {
					$('#info-'+item_id+'-col_1-ca_support_selector').val('Not Supported');
					$('#info-'+item_id+'-col_1-ca_support_selector').trigger("change");
				}
			}
		}
		
		//if user change tab, then close all ca_excel tooltip preview tables
		$('.nav-tabs').click(function(e) {
			$('i[id^="ca_excel_list_tooltip"]').tooltip('hide');
		});
		/*
		* Code for ca_excel field END
		*/ 
		
		/*
		* Code for lte_band_excel field
		*/ 
		//show/hide button when user trigger value change for the support dropdown button
		$("[id$='-lte_band_support_selector']").change(function(e) {
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			//hide tooltip div
			$('i[id^="lte_band_excel_list_tooltip"]').tooltip('hide');
			
			//if selection is "Not Supported" or blank, we clear the current collected data in the hidden field, and replace the selected value
			if ($(this).val() != "Supported") {
				//replace hidden field value with the selected value in dropdown option
				$('#info-'+item_id+'-col_1').val($(this).val());
				
				//clear the preview section
				$('#lte_band_excel_output-'+item_id).html('');
				
				//hide the ca buttons
				$('#info-'+item_id+'-col_1-lte_band_control_wrapper').hide();
			}
			else {
				//clear the selection
				$('#info-'+item_id+'-col_1').val('');
				
				//show the ca buttons
				$('#info-'+item_id+'-col_1-lte_band_control_wrapper').show();
			}
			
			//trigger update
			$('#item-category-'+item_id ).attr('checked',true);
		});
		
		//trigger excel upload file browsing
		$('span[id^="lte_band_excel_upload_trigger_btn"]').click(function() {
			//update the item_id before triggering the upload
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			$('#lte_band_excel_item_id').val(item_id);
			$('#lte_band_excel_upload_btn').trigger('click');
		});
		
		//download LTE Band excel button
		$('.download_lte_band_excel_btn').click(function(e) {
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			
			//copy item hidden value to excel download form hidden value
			var json_value = $('#info-'+item_id+'-col_1').val();
			
			$('#excel_download_form-lte_band_json').val(json_value);
			
			$('#excel_download_form_lte_band').submit();
		});
		
		//excel file upload
		$(function () {
			'use strict';
			// Initialize the jQuery File Upload widget:
			$('#fileupload_lte_band').fileupload({
				autoUpload: true,
				acceptFileTypes: /(\.|\/)(xlsx|xls|csv)$/i
			}).bind('fileuploadcompleted', function (e, data) {/* ... */
				/* List the results of the excel file (preview)*/
				var _return_data = jQuery.parseJSON( data.result[0].data );
				var item_id = $('#lte_band_excel_item_id').val();
				
				update_LTE_field_import(item_id,_return_data,_return_data['filename']);
			}).bind('fileuploadfailed', function (e, data) {/* ... */
				/* List the results of the excel file (preview)*/
				var _return_data = jQuery.parseJSON( '{"error":"true","error_message":"Invalid file.","filename":"Invalid file"}' );
				var item_id = $('#lte_band_excel_item_id').val();

				update_LTE_field_import(item_id,_return_data,_return_data['filename']);
			})
			.bind('fileuploadstart', function(e,data) {
				//display progress bar 
				$('#lte_band_excel_wrapper').show();
			});
		});	
		
		//look for lte_band_excel hidden fields with values
		$(".lte_band_excel").each(function() {
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			var json_value = $(this).val();
			
			//if there is a saved value, update the field output area
			if (json_value != '' && json_value !='Not Supported'){
				var _return_data = jQuery.parseJSON( json_value);
				LTE_band_tooltip_output(item_id, _return_data);
			}
		});
		
		//function to build the LTE data in tooltip format
		function LTE_band_tooltip_output(item_id, json_data) {
			/* List the results of the excel file (preview)*/
			var _return_data = json_data;
						
			var tr = '';
			
			//clear the preview table with clean empty table
			//replace table with new header					
			var table_template = tmpl("preview_table_template_lte_band",_return_data);
			$('#lte_band_excel_table_review').html(table_template);
			
			//hide all existing tooltips first
			$('[data-toggle="tooltip"]').tooltip("hide");
			
			//any error?
			if (_return_data['error']) {
				var tool_tip_wrapper = "<br/><i class='icon-warning-sign'></i>"+_return_data['error_message'];
				
				//update the ca_excel_field with the tooltip output
				$('#lte_band_excel_output-'+item_id).html(tool_tip_wrapper);
			}
			else {
			
				//combo counter
				var combo_counter=0;
				for (var key in _return_data['LTE_bands_final']) {
					tr = tmpl("tmpl-preview-list-lte_band", _return_data['LTE_bands_final'][key]);
					$('#lte_band_excel_preview-table tr:last').after(tr);
					combo_counter++;
				}			
				//display the returned value back into the field review area
				//get item_id
				var lte_band_table = $('#lte_band_excel_preview-table').html();
				var tool_tip_wrapper = "<br/>"+combo_counter+" LTE band(s) found.";
				if (combo_counter > 0 ) {
					tool_tip_wrapper += "<br/><span class='btn' id='lte_band_excel_list_button-"+item_id+"'>Show/Hide LTE Band List <i id='lte_band_excel_list_tooltip-"+item_id+"' class='icon-list-alt' data-toggle='tooltip' data-trigger='manual' data-placement='bottom' data-original-title='"+lte_band_table+"'></i></span>";
				}		
				
				//update the lte_band_excel_field with the tooltip output
				$('#lte_band_excel_output-'+item_id).html(tool_tip_wrapper);
				
				/* Enable hover tooltip feature*/
				$('[data-toggle="tooltip"]').tooltip();   
				$('[data-toggle="tooltip"]').click(function (e) { e.preventDefault();});
				$('#lte_band_excel_list_button-'+item_id).click(function() {
					$('i[id="lte_band_excel_list_tooltip-'+item_id+'"]').tooltip('toggle');
				});
			}
		}
		
		//if user change tab, then close all lte_band_excel tooltip preview tables
		$('.nav-tabs').click(function(e) {
			$('i[id^="lte_band_excel_list_tooltip"]').tooltip('hide');
		});
		/*
		* Code for lte_band_excel field END
		*/ 
		
		/*
		* Code for nr_band_excel field
		*/ 
		//show/hide button when user trigger value change for the support dropdown button
		$("[id$='-nr_band_support_selector']").change(function(e) {
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			//hide tooltip div
			$('i[id^="nr_band_excel_list_tooltip"]').tooltip('hide');
			
			//if selection is "Not Supported" or blank, we clear the current collected data in the hidden field, and replace the selected value
			if ($(this).val() != "Supported") {
				//replace hidden field value with the selected value in dropdown option
				$('#info-'+item_id+'-col_1').val($(this).val());
				
				//clear the preview section
				$('#nr_band_excel_output-'+item_id).html('');
				
				//hide the ca buttons
				$('#info-'+item_id+'-col_1-nr_band_control_wrapper').hide();
				
				//if this is #1249, we modify #1262 n77 field as "No" if selection is "Not Supported"
				if (item_id == '1249' && $(this).val() == "Not Supported") {
					$('#info-1262-col_1').val('No');
					
					//update comment field
					//get date
					var d = new Date();
					d = formatDate(d);
					var timestamp = '['+  '<?php echo $_current_user_name;?>'+ ' - ' + d + '] ';
			
					$('#info-1262-col_2').val(timestamp+' Successful Updated. #1249 - NR band not supported.');
					
					//trigger update
					$('#item-category-1262' ).attr('checked',true);
				}
			}
			else {
				//clear the selection
				$('#info-'+item_id+'-col_1').val('');
				
				//show the ca buttons
				$('#info-'+item_id+'-col_1-nr_band_control_wrapper').show();
			}
			
			//trigger update
			$('#item-category-'+item_id ).attr('checked',true);
		});
		
		//trigger excel upload file browsing
		$('span[id^="nr_band_excel_upload_trigger_btn"]').click(function() {
			//update the item_id before triggering the upload
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			$('#nr_band_excel_item_id').val(item_id);
			$('#nr_band_excel_upload_btn').trigger('click');
		});
		
		//download NR Band excel button
		$('.download_nr_band_excel_btn').click(function(e) {
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			
			//copy item hidden value to excel download form hidden value
			var json_value = $('#info-'+item_id+'-col_1').val();
			
			$('#excel_download_form-nr_band_json').val(json_value);
			
			$('#excel_download_form_nr_band').submit();
		});
		
		//excel file upload
		$(function () {
			'use strict';
			// Initialize the jQuery File Upload widget:
			$('#fileupload_nr_band').fileupload({
				autoUpload: true,
				acceptFileTypes: /(\.|\/)(xlsx|xls|csv)$/i
			}).bind('fileuploadcompleted', function (e, data) {/* ... */
				/* List the results of the excel file (preview)*/
				var _return_data = jQuery.parseJSON( data.result[0].data );
				var item_id = $('#nr_band_excel_item_id').val();
				
				update_NR_field_import(item_id,_return_data,_return_data['filename']);
			}).bind('fileuploadfailed', function (e, data) {/* ... */
				/* List the results of the excel file (preview)*/
				var _return_data = jQuery.parseJSON( '{"error":"true","error_message":"Invalid file.","filename":"Invalid file"}' );
				var item_id = $('#nr_band_excel_item_id').val();

				update_NR_field_import(item_id,_return_data,_return_data['filename']);
			})
			.bind('fileuploadstart', function(e,data) {
				//display progress bar 
				$('#nr_band_excel_wrapper').show();
			});
		});	
		
		//look for nr_band_excel hidden fields with values
		$(".nr_band_excel").each(function() {
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			var json_value = $(this).val();
			
			//if there is a saved value, update the field output area
			if (json_value != '' && json_value !='Not Supported'){
				var _return_data = jQuery.parseJSON( json_value);
				NR_band_tooltip_output(item_id, _return_data);
			}
		});
		
		//function to build the NR data in tooltip format
		function NR_band_tooltip_output(item_id, json_data) {
			/* List the results of the excel file (preview)*/
			var _return_data = json_data;
			var _bw_str = _return_data['NR_bands_final'][0]['bw_dl_tmpl'][0]['bw'];

			var tr = '';
			
			//clear the preview table with clean empty table
			//replace table with new header					
			//if we only have 11 bw, we use old table without 35/45 Mhz
			if (_bw_str.length==11) {
				//no 35/45 Mhz
				var table_template = tmpl("preview_table_template_nr_band",_return_data);
			} else {
				//with 35/45 Mhz
				var table_template = tmpl("preview_table_template_nr_band_ver2",_return_data);
			}
			$('#nr_band_excel_table_review').html(table_template);
			
			//hide all existing tooltips first
			$('[data-toggle="tooltip"]').tooltip("hide");
			
			//any error?
			if (_return_data['error']) {
				var tool_tip_wrapper = "<br/><i class='icon-warning-sign'></i>"+_return_data['error_message'];
				
				//update the nr_excel_field with the tooltip output
				$('#nr_band_excel_output-'+item_id).html(tool_tip_wrapper);
			}
			else {
			
				//combo counter
				var combo_counter=0;
				for (var key in _return_data['NR_bands_final']) {
					//do we have BW data? if no, we use tmpl with no BW Data
					if (_return_data['NR_bands_final'][key].hasOwnProperty('bw_dl_tmpl')) {
						tr = tmpl("tmpl-preview-list-nr_band", _return_data['NR_bands_final'][key]);
					}
					else {
						tr = tmpl("tmpl-preview-list-nr_band-noBWData", _return_data['NR_bands_final'][key]);
					}
					$('#nr_band_excel_preview-table tr:last').after(tr);
					combo_counter++;
				}			
				//display the returned value back into the field review area
				//get item_id
				var nr_band_table = $('#nr_band_excel_preview-table').html();
				var tool_tip_wrapper = "<br/>"+combo_counter+" NR band(s) found.";
				if (combo_counter > 0 ) {
					tool_tip_wrapper += "<br/><span class='btn' id='nr_band_excel_list_button-"+item_id+"'>Show/Hide NR Band List <i id='nr_band_excel_list_tooltip-"+item_id+"' class='icon-list-alt' data-toggle='tooltip' data-trigger='manual' data-placement='bottom' data-original-title='"+nr_band_table+"'></i></span>";
				}		
				
				//update the nr_band_excel_field with the tooltip output
				$('#nr_band_excel_output-'+item_id).html(tool_tip_wrapper);
				
				/* Enable hover tooltip feature*/
				$('[data-toggle="tooltip"]').tooltip();   
				$('[data-toggle="tooltip"]').click(function (e) { e.preventDefault();});
				$('#nr_band_excel_list_button-'+item_id).click(function() {
					$('i[id="nr_band_excel_list_tooltip-'+item_id+'"]').tooltip('toggle');
				});
			}
		}
		
		//if user change tab, then close all nr_band_excel tooltip preview tables
		$('.nav-tabs').click(function(e) {
			$('i[id^="nr_band_excel_list_tooltip"]').tooltip('hide');
		});
		/*
		* Code for nr_band_excel field END
		*/ 
		
		/*
		* Code for endc_excel field
		*/ 
		//show/hide button when user trigger value change for the support dropdown button
		$("[id$='-endc_support_selector']").change(function(e) {
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			//hide tooltip div
			$('i[id^="endc_excel_list_tooltip"]').tooltip('hide');
			
			//if selection is "Not Supported" or blank, we clear the current collected data in the hidden field, and replace the selected value
			if ($(this).val() != "Supported") {
				//replace hidden field value with the selected value in dropdown option
				$('#info-'+item_id+'-col_1').val($(this).val());
				
				//clear the preview section
				$('#endc_excel_output-'+item_id).html('');
				
				//hide the endc buttons
				$('#info-'+item_id+'-col_1-endc_control_wrapper').hide();
			}
			else {
				//clear the selection
				$('#info-'+item_id+'-col_1').val('');
				
				//show the endc buttons
				$('#info-'+item_id+'-col_1-endc_control_wrapper').show();
			}
			
			//trigger update
			$('#item-category-'+item_id ).attr('checked',true);
		});
		
		//trigger excel upload file browsing
		$('span[id^="endc_excel_upload_trigger_btn"]').click(function() {
			//update the item_id before triggering the upload
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			$('#endc_excel_item_id').val(item_id);
			$('#endc_excel_upload_btn').trigger('click');
		});
		
		//download ENDC excel button
		$('.download_endc_excel_btn').click(function(e) {
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			
			//copy item hidden value to excel download form hidden value
			var json_value = $('#info-'+item_id+'-col_1').val();
			
			//download excel format based on what type of field it is
			if (item_id==1278) { //saDL
				$('#excel_download_form-sa_json').val(json_value);
				$('#excel_download_form_saDL').submit();
			}
			else { //endc
				$('#excel_download_form-endc_json').val(json_value);
				$('#excel_download_form_endc').submit();
			}
		});
		
		//excel file upload
		$(function () {
			'use strict';
			// Initialize the jQuery File Upload widget:
			$('#fileupload_endc').fileupload({
				autoUpload: true,
				acceptFileTypes: /(\.|\/)(xlsx|xls|csv)$/i
			}).bind('fileuploadcompleted', function (e, data) {/* ... */
				/* List the results of the excel file (preview)*/
				var _return_data = jQuery.parseJSON( data.result[0].data );
				var item_id = $('#endc_excel_item_id').val();
				
				update_ENDC_field_import(item_id,_return_data,_return_data['filename']);
			}).bind('fileuploadfailed', function (e, data) {/* ... */
				/* List the results of the excel file (preview)*/
				var _return_data = jQuery.parseJSON( '{"error":"true","error_message":"Invalid file.","filename":"Invalid file"}' );
				var item_id = $('#endc_excel_item_id').val();

				update_ENDC_field_import(item_id,_return_data,_return_data['filename']);
			})
			.bind('fileuploadstart', function(e,data) {
				//display progress bar 
				$('#endc_excel_wrapper').show();
			});
		});	
		
		//look for endc_excel hidden fields with values
		$(".endc_excel").each(function() {
			var _idArr = $(this).attr('id').split("-");
			var item_id = _idArr[1];
			var json_value = $(this).val();
			
			//if there is a saved value, update the field output area
			if (json_value != '' && json_value !='Not Supported'){
				var _return_data = jQuery.parseJSON( json_value);
				
				//check if this is saDL
				if (item_id==1278) {
					saDL_tooltip_output(item_id, _return_data);
				}
				else {
					ENDC_tooltip_output(item_id, _return_data);
				}
			}
		});
		
		//function to build the ENDC data in tooltip format
		function ENDC_tooltip_output(item_id, json_data) {
			/* List the results of the excel file (preview)*/
			var _return_data = json_data;
			
			//hide all existing tooltips first
			$('[data-toggle="tooltip"]').tooltip("hide");
			
			//any error?
			if (_return_data['error']) {
				var tool_tip_wrapper = "<br/><i class='icon-warning-sign'></i>"+_return_data['error_message'];
				
				//update the endc_excel_field with the tooltip output
				$('#endc_excel_output-'+item_id).html(tool_tip_wrapper);
			}
			else {
				var tr = '';
				
				//clear the preview table with clean empty table
				//replace table with new header					
				var table_template = tmpl("preview_table_template_endc",_return_data);
				$('#endc_excel_table_review').html(table_template);
			
				//combo counter
				var combo_counter=0;
				for (var key in _return_data['ENDC_final']) {
					for (var key2 in _return_data['ENDC_final'][key]['fsc_sets']['fsc_mimo']['fsc_combo']) {
						combo_counter++;
						
						//construct a new array to push into tmpl
						var output_arr = _return_data['ENDC_final'][key];
						//update combo counter to array
						output_arr['combo_counter'] = combo_counter;
						//update mimo_set value
						output_arr['mimo_set'] = _return_data['ENDC_final'][key]['fsc_sets']['fsc_mimo']['fsc_combo'][key2]['mimo_set'];
						//update maxBW_set value
						
						if ( _return_data['ENDC_final'][key]['fsc_sets']['fsc_mimo']['fsc_combo'][key2]['maxBW_set']) {
							output_arr['maxBW_set'] = _return_data['ENDC_final'][key]['fsc_sets']['fsc_mimo']['fsc_combo'][key2]['maxBW_set'];
						}
						else {
							//if we dont have maxBW set info, we create a fake array for tmpl to loop through the same element length as mimo set
							//clone the mimo_set array size
							output_arr['maxBW_set'] = output_arr['mimo_set'].slice();
							//empty all values
							output_arr['maxBW_set'].fill('');
						}
						
						tr = tmpl("tmpl-preview-list-endc", output_arr);
						$('#endc_excel_preview-table tr:last').after(tr);
						
					}
				}			
				//display the returned value back into the field review area
				//get item_id
				var endc_table = $('#endc_excel_preview-table').html();
				var tool_tip_wrapper = "<br/>"+combo_counter+" ENDC combo(s) found.";
				if (combo_counter > 0 ) {
					tool_tip_wrapper += "<br/><span class='btn' id='endc_excel_list_button-"+item_id+"'>Show/Hide ENDC Band List <i id='endc_excel_list_tooltip-"+item_id+"' class='icon-list-alt' data-toggle='tooltip' data-trigger='manual' data-placement='bottom' data-original-title='"+endc_table+"'></i></span>";
				}		
				
				//update the endc_excel_field with the tooltip output
				$('#endc_excel_output-'+item_id).html(tool_tip_wrapper);
				
				/* Enable hover tooltip feature*/
				$('[data-toggle="tooltip"]').tooltip();   
				$('[data-toggle="tooltip"]').click(function (e) { e.preventDefault();});
				$('#endc_excel_list_button-'+item_id).click(function() {
					$('i[id="endc_excel_list_tooltip-'+item_id+'"]').tooltip('toggle');
				});
			}
		}
		
		//function to build the saDL data in tooltip format
		function saDL_tooltip_output(item_id, json_data) {
			/* List the results of the excel file (preview)*/
			var _return_data = json_data;
			
			//hide all existing tooltips first
			$('[data-toggle="tooltip"]').tooltip("hide");
			
			//any error?
			if (_return_data['error']) {
				var tool_tip_wrapper = "<br/><i class='icon-warning-sign'></i>"+_return_data['error_message'];
				
				//update the endc_excel_field with the tooltip output
				$('#endc_excel_output-'+item_id).html(tool_tip_wrapper);
			}
			else {
				var tr = '';
				
				//clear the preview table with clean empty table
				//replace table with new header					
				var table_template = tmpl("preview_table_template_saDL",_return_data);
				$('#saDL_excel_table_review').html(table_template);
			
				//combo counter
				var combo_counter=0;
				for (var key in _return_data['saDL_final']) {
					for (var key2 in _return_data['saDL_final'][key]['fsc_sets']['fsc_mimo']['fsc_combo']) {
						combo_counter++;
						
						//construct a new array to push into tmpl
						var output_arr = _return_data['saDL_final'][key];
						//update combo counter to array
						output_arr['combo_counter'] = combo_counter;
						//update mimo_set value
						output_arr['mimo_set'] = _return_data['saDL_final'][key]['fsc_sets']['fsc_mimo']['fsc_combo'][key2]['mimo_set'];
						//update maxBW_set value
						
						if ( _return_data['saDL_final'][key]['fsc_sets']['fsc_mimo']['fsc_combo'][key2]['maxBW_set']) {
							output_arr['maxBW_set'] = _return_data['saDL_final'][key]['fsc_sets']['fsc_mimo']['fsc_combo'][key2]['maxBW_set'];
						}
						else {
							//if we dont have maxBW set info, we create a fake array for tmpl to loop through the same element length as mimo set
							//clone the mimo_set array size
							output_arr['maxBW_set'] = output_arr['mimo_set'].slice();
							//empty all values
							output_arr['maxBW_set'].fill('');
						}
						
						tr = tmpl("tmpl-preview-list-saDL", output_arr);
						$('#saDL_excel_preview-table tr:last').after(tr);
						
					}
				}			
				//display the returned value back into the field review area
				//get item_id
				var endc_table = $('#saDL_excel_preview-table').html();
				var tool_tip_wrapper = "<br/>"+combo_counter+" SA-DL-CA combo(s) found.";
				if (combo_counter > 0 ) {
					tool_tip_wrapper += "<br/><span class='btn' id='saDL_excel_list_button-"+item_id+"'>Show/Hide SA-DL-CA Band List <i id='saDL_excel_list_tooltip-"+item_id+"' class='icon-list-alt' data-toggle='tooltip' data-trigger='manual' data-placement='bottom' data-original-title='"+endc_table+"'></i></span>";
				}		
				
				//update the endc_excel_field with the tooltip output
				$('#endc_excel_output-'+item_id).html(tool_tip_wrapper);
				
				/* Enable hover tooltip feature*/
				$('[data-toggle="tooltip"]').tooltip();   
				$('[data-toggle="tooltip"]').click(function (e) { e.preventDefault();});
				$('#saDL_excel_list_button-'+item_id).click(function() {
					$('i[id="saDL_excel_list_tooltip-'+item_id+'"]').tooltip('toggle');
				});
			}
		}
		
		//if user change tab, then close all nr_band_excel tooltip preview tables
		$('.nav-tabs').click(function(e) {
			$('i[id^="endc_excel_list_tooltip"]').tooltip('hide');
			$('i[id^="saDL_excel_list_tooltip"]').tooltip('hide');
		});
		/*
		* Code for endc_excel field END
		*/ 
		

		/*
			Audit the opc data button starts		
		
		*/
		//reset modal when we dismiss it
		//execute this javacript only if user has RW permissions for Audit
		<?php if($_can_see_audit){?>
		$('[id^=data_audit_modal]').on('show.bs.modal', function (e) {
			//on before show modal check if the button is disabled, if yes then don not show the modal.
			//handling the case of SIM tier where modal number field will be disabled
			  var modal = e.delegateTarget.id;
			  var self = this;
			  itemId = (self.id).split('-');
	           	tabId = itemId[1];
	           	if(tabId  == 'summary'){
					button = $($('#' + modal).prev()[0]).find('button');
				  if(button.length > 1){
					  button = button[1].id;
				  }else{
					  button = button[0].id;
				  }
				//if the audit button is disabled (model number) do not show the modal
				  if($('#'+ button).is(':disabled')){
					  e.preventDefault();
				  
				  }
	           	}
				  //if button not disabled then tigger the autofocus on the input box
				  if($('#' + modal).find('input').length > 0){
		    			inputId = $('#' + modal).find('input')[0].id;
		    			setTimeout(function(){
		      				$('#'+ inputId).focus();
		        		},300);
		        	}
			});
		
        
		$('[id^=data_audit_modal]').on('hide', function() {
			if($(this).find('input').length > 0){
				itemId = (this.id).split('-');
				tabId = itemId[1];
				itemId = itemId[2];
		        $("#error-message-audit-" + tabId + "-"+ itemId ).hide();
			}
	    });
		$('button[id^="data_audit_status"]').click(function(){
			var self = this;
			if($(this).parent().find('input').length > 0){
				var status, hasComment = false,	finalComment ='',message ='',comment ='';
	            comment = $($('#' + self.id).parent().find('input')[0]).val();
	            comment = comment.trim();
	            sendData = false;
	            buttonClicked = $(self).attr('data-handler');
	           	itemId = (self.id).split('-');
	           	tabId = itemId[1];
				itemId = itemId[2];
				//get all the required id's here
				errorMessageDivId = 'error-message-audit-' + tabId +'-' + itemId;
				auditModalId = 'data_audit_modal-' + tabId +'-' + itemId;
	            auditBtnId = 'data_audit_btn-' + tabId +'-' + itemId;
	            modalFooterId = 'audit_modal_footer-' + tabId +'-' + itemId;
	           	auditTableId = 'audit_history_table-' + tabId +'-' + itemId;
	        	auditInputId = 'data_audit_comment-' + tabId +'-' + itemId;
	        	projectId = '<?php echo $data_project['project_id'];?>';
				auditBtnClass = '';
				auditBtnIconClass = '';
				var date = new Date();
				date = formatDate(date); //format date function 
	            if(buttonClicked == '1'){
	                $('#'+ errorMessageDivId).css('display', 'none');
	                status = "pass";
	                sendData = true;
	                auditBtnClass =  'btn btn-success ';
	                auditBtnIconClass = ' icon-ok-sign icon-white';
	            }else if(buttonClicked == '0'){
	                if(comment == ''){
	                	//create message div
	                	message = '<?php echo string_get_word('audit_no_comment');?>';
			            createMessageDiv(errorMessageDivId, 'alert alert-warning', message);
	                	$('#'+ auditInputId).focus();
	                }else{
	                	$('#'+ errorMessageDivId).css('display', 'none');
	                	 auditBtnClass = 'btn btn-danger ';
	                     auditBtnIconClass = ' icon-remove-sign icon-white';
	                	 sendData = true;
						 status = "fail";
	                }
	            }
	            if(itemId == 'model_number' || itemId == 'oem_codename' || itemId == 'device_type'){ // make button small for model number
	            	auditBtnClass = auditBtnClass + ' btn-mini';
	            }
	            //data to submit to backend
	            auditData = {
	                status: status,
	                comment: comment,
	                date: date,
	                itemId : itemId,
	                projectId : projectId
	            }
	            if(sendData === true){
		            showSpinnerDiv('Saving Data...'); //add backdrop spinner while ajax is loading data
		            $.ajax({
		                type: "POST",
		                url: '<?php echo http_get_link('charters',array('do'=>'audit_data'))?>',
		                data: auditData,
		                dataType: 'json',
		                timeout: 40000,
		                error: function(e){
			                message = '<?php echo string_get_word('audit_request_error');?>';
			                removeSpinnerDiv();
							//create message div
				            createMessageDiv(errorMessageDivId, 'alert alert-danger', message);
		                },
		                success: function(response){
		                	finalComment = '';
		                	finalStatus = '';
		                	setTimeout(function(){
			                	$('#loading-spinner').hide(); 
			                	if(response.success == true){
				                	//remove the red background
				                	if(tabId == 'summary'){
				                		$('#'+ auditBtnId).attr('style', '');
				                	}else{
			                			$($('#'+ auditBtnId).parent()[0]).attr('style', '');
				                	}
									$('#'+auditBtnId).attr('class',auditBtnClass);
				                	$($('#' + self.id).parent().find('input')[0]).val('');
			                		if($('#' + auditBtnId).find('span').length == 0 ){ 
					                	$($('#'+auditBtnId).find('i')[0]).attr('class',auditBtnIconClass);
			                		}else{
			                			$('#'+auditBtnId).html('<i class ="'+ auditBtnIconClass + '"></i>');
			                		}
				                	//create table of audit history
				                		addHistory = '<h4 class="modal-title" style="text-align: left !important">History</h4>'
							            	    +'<table class="table table-striped" id="'+ auditTableId +'">'
							                	   +'<thead> <tr><th>Audited By</th><th>Date</th> <th>Audit Result</th><th style="width:45% !important">Comment</th></tr></thead>'
							                       '<tbody>';
							            historyData = response.data;
										//returned data is a javascript object so let's convert it to array
						            	historyDataArr = new Array();
							            $.each(historyData,function(index){
							            	historyDataArr.push(historyData[index]);
							            });	
							            historyDataArr = historyDataArr.reverse();
							            lastRecord = historyDataArr[0];
							            finalStatus = historyDataArr[0].audit_status;
							            for(var i = 0; i< historyDataArr.length; i++){
							            	failClass = '';
								            if(historyDataArr[i].audit_comment != '' && hasComment == false){ //check if comment was provided
												hasComment = true;
												finalComment = historyDataArr[i].audit_comment;
								            }
								            if(historyDataArr[i].audit_status == 'fail'){
												failClass = 'style="background-color: #f2dede;"';
								            }
							            	addHistory += '<tr>' + 
							            					'<td ' + failClass + '>' + historyDataArr[i].firstname + ' ' + historyDataArr[i].lastname + '</td>' + 
							            					'<td ' + failClass + '>' + historyDataArr[i].audit_date + '</td>' + 
							            					'<td ' + failClass + '>' + historyDataArr[i].audit_status.toUpperCase() + '</td>' + 
							            					'<td ' + failClass + '>' + historyDataArr[i].audit_comment + '</td>' +
							            					'</tr>';
							            }        					
							            addHistory += '</tbody></table>';
							            $('#'+ modalFooterId).html(addHistory);
							         	 //create message div
							            createMessageDiv(errorMessageDivId, 'alert alert-success', response.msg);
							            if(hasComment === true){ // if history has comment the update the button glyph and add comment to tooltip
											if(finalStatus != 'fail'){
									            if($('#' + auditBtnId).find('span').length == 0 ){ //if no comment identifier add one
									            	$($('#' + auditBtnId).find('i')[0]).attr('class', 'icon-white icon-comment');
									            }else{
										            spanItem = '<i class="icon-white icon-comment"></i>';
									            	$('#' + auditBtnId).html(spanItem);
									            }
								            }
											$('#' + auditBtnId).attr('title', finalComment); //update the tooltip data
							            }
			                	}else{
				                	//create message div
				                	createMessageDiv(errorMessageDivId, 'alert alert-danger', response.msg);
			                	}
			                },1000);//on success remove spinner
		                	
		                }
		            })
	            }
			}
        });
		//message div for audit update
        function createMessageDiv(elemId, alertClass, message){
            cssStyleObj = {'display': 'block',
    				'margin-top' : '10px','height' :'40px' ,'font-weight': 'bold','text-align':'center'};
        	$('#'+ elemId).css(cssStyleObj);
        	$('#'+ elemId).html('<p style="font-size: 15px;margin-top: 10px;">' + message +'</p>');
            $('#'+ elemId).attr('class',alertClass);
        }
        <?php }?>
		/*
		 *Audit the opc data button ends		
		 *
		 */
		/*Action Data Verification button*/
		$("button[id^='data_verification-']").click(function (e) {
			var _idArr = $(this).attr('id').split("-");
			var _item_tab = _idArr[1];
			var _id = _idArr[2];
			var _project_id = <?php echo $data_project['project_id'];?>;
			var _history = $(this).attr('rel');
			var _history_string = '';
			var _pc_v_mod = <?php echo ($preferences['group_preferences']['projects']['pc_v']===true)?1:0;?>;

			if (_history != '') {
				_history = jQuery.parseJSON(_history);
				$.each(_history, function(id,data) {
					_history_string += '<br/>Date: '+data['data_verification_date'];
					_history_string += ', Status: '+data['data_verification_status'].toUpperCase();
					_history_string += ', Verified By: '+data['data_verification_user_name'].toUpperCase();

				});
			}
			
			var msg = "Please verify the data in this field by selecting the appropriate button below.  <br/><i>If you do not want to verify the data, please click Cancel to close this prompt.</i>";
			if (_history_string != '') {
				msg += "<br/><br/><b>History</b>:"+_history_string;
			}
			
			if (view_only || is_closed || _pc_v_mod==0) {
				msg = "<b>History</b>: ";
				if (_history_string != '') {
					msg += _history_string;
				}
				else {
					msg += "N/A";
				}
				
				bootbox.dialog(msg, [{
					"label" : 	"Close",
					"class"	:	"btn-default",
					"callback"	:	function() {
					}
				}]);
			}
			else {
				bootbox.dialog(msg, [{
					"label" : 	"Cancel",
					"class"	:	"btn-default",
					"callback"	:	function() {
					}
				}, {
					"label" : 	"<i class='icon-question-sign icon-white'></i> Undetermined",
					"class"	:	"btn-info",
					"callback"	:	function() {
						$('#<?php echo _Q_VAR_ACTION;?>').val('data_verification');
						$('#<?php echo _Q_VAR_TASK;?>').val('{"item_id":"'+_id+'","status":"undetermined","tab":"'+_item_tab+'"}');
						$('#form-create').submit();
					}
				}, {
					"label" : 	"<i class='icon-remove-sign icon-white'></i> Fail",
					"class"	:	"btn-danger",
					"callback"	:	function() {
						$('#<?php echo _Q_VAR_ACTION;?>').val('data_verification');
						$('#<?php echo _Q_VAR_TASK;?>').val('{"item_id":"'+_id+'","status":"fail","tab":"'+_item_tab+'"}');
						$('#form-create').submit();
					}
				}, {
					"label"	:	"<i class='icon-ok-sign icon-white'></i> Pass",
					"class"	:	"btn-success",
					"callback"	:	function(){
						$('#<?php echo _Q_VAR_ACTION;?>').val('data_verification');
						$('#<?php echo _Q_VAR_TASK;?>').val('{"item_id":"'+_id+'","status":"pass","tab":"'+_item_tab+'"}');
						$('#form-create').submit();
					}
				}]);
			}
		});
		
		
		/*PC-V Batch Verification buttons*/	
		$('.button-pcv-batch').click(function(e) { 
			e.preventDefault();
			$('#<?php echo _Q_VAR_ACTION;?>').val('pcv-batch-verification');
			$('#form-create').submit();
			return false;
		});
		
		/*Save buttons*/	
		$('.button-save').each(function() { 
			$(this).click(function( e ) {
				var _selection=false;
				$('#<?php echo _Q_VAR_TASK;?>').val('save');
				$('#form-create').submit();
				return false;
			});
		});
		/*Close buttons*/	
		$('#button-close').click(function( e ) {
			e.preventDefault();
			// check if any data verification failed.  if so, do not allow user to close the project.
			if ($(".data_verification-failed")[0]) {
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-error"><h4 class="">There are some fields that failed Data Verification.  Please resolve all failed items before closing this project.</h4></div>');?>', "<?php echo string_get_word('Ok');?>" );
			}
			else if ($(".mandatory-pending")[0] && $('#tier').val()!=5 && $('#tier').val() !=6) {
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-error"><h4 class="">There are some fields that are mandatory.  Please fill out all mandatory items before closing this project.</h4></div>');?>', "<?php echo string_get_word('Ok');?>" );
			}
			else if ($(".data_verification-pending")[0] && $('#tier').val()!=5 && $('#tier').val() !=6) {
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-error"><h4 class="">There are some fields that are required to pass Data Verification.  Please verify all mandatory items before closing this project.</h4></div>');?>', "<?php echo string_get_word('Ok');?>" );
			}			
			//check if a DL is being selected.  If not, prompt user to select a DL before closing the project.
			else if (<?php echo ( $project_dl==null?'true':'false');?>) {
				bootbox.alert( '<?php echo string_get_word('<div class="alert alert-error"><h4 class="">Please select a TS Device Lead and hit \"Save and Continue\" button before closing this project.</h4></div>');?>', "<?php echo string_get_word('Ok');?>" );
			}
			else {
				var _selection=false;
				$('#<?php echo _Q_VAR_ACTION;?>').val('close');
				$('#form-create').submit();
			}
			return false;
		});
		/*Edit buttons*/	
		$('#button-edit').click(function( e ) {
			e.preventDefault();
			var _selection=false;
			$('#<?php echo _Q_VAR_ACTION;?>').val('main');
			$('#form-create').submit();
			return false;
		});
		
		/*identical brands checkbox*/
		$('.brands_identical_checkbox').click(function() {
			check_brands_identical_checkbox($(this));
		});
		
		function check_brands_identical_checkbox(obj) {
			var _id = $(obj).attr('id');
			var _idArr = _id.split("-");
			
			if ($(obj).is(':checked')) {
				//we grey out the secondary brands 
				$('.item-'+_idArr[1]+'.brands_identical').prop('readonly',true);
				$('input[name="info['+_idArr[1]+'][col_1][TELUS]"]').prop('readonly',false);
				
				//copy the data from TELUS to the supported brands
				var primary_val = $('input[name="info['+_idArr[1]+'][col_1][TELUS]"]').val();
				$('input[id^="brand-"]').each(function() {
					var _idBrand = $(this).attr('id');
					var _idArrBrand = _idBrand.split("-");
					var _brand = _idArrBrand[1];
					if ($(this).is(':checked')) {
						$('input[name="info['+_idArr[1]+'][col_1]['+_brand+']"]').val(primary_val);
					}
					else {
						$('input[name="info['+_idArr[1]+'][col_1]['+_brand+']"]').val('');
					}
					
					//if this is datepicker object, we disable the datepicker buttons for secondary brands as well
					if ($('input[name="info['+_idArr[1]+'][col_1]['+_brand+']"]').hasClass("project-item-datepicker-field") && _brand !="TELUS") {
						$('#datepicker-icon-'+_idArr[1]+'-'+_brand).hide();
					}
				});				
			}
			else {
				$('.item-'+_idArr[1]+'.brands_identical').prop('readonly',false);
				
				//if this is datepicker object, we disable the datepicker buttons for secondary brands as well
				$('span[id^=datepicker-icon-'+_idArr[1]+'-').show();
			}
		}
		
		/*identical brands TELUS field*/
		$('.brands_identical.TELUS').change(function() {
			var _id = $(this).attr('id');
			var _idArr = _id.split("-");

			//is the identical brands checkbox checked?
			if ($('input[id="info-'+_idArr[1]+'-col_1-brands_identical"]').is(':checked')) {

				//copy the data from TELUS to the supported brands
				var primary_val = $(this).val();
				$('input[id^="brand-"]').each(function() {
					var _idBrand = $(this).attr('id');
					var _idArrBrand = _idBrand.split("-");
					var _brand = _idArrBrand[1];
					if ($(this).is(':checked')) {
						$('input[name="info['+_idArr[1]+'][col_1]['+_brand+']"]').val(primary_val);
					}
					else {
						$('input[name="info['+_idArr[1]+'][col_1]['+_brand+']"]').val('');
					}
				});	
			}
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
		
		//FGI N/A checkbox trigger
		$('input[id^="fgi_na_checkbox"]').change( function() {
			var _id = $(this).attr('id');
			var _idArr = _id.split("-");
			var _field_id = _idArr[1];
			var _fgi_field = $('#info-'+_field_id+'-col_1');
			
			//is it checked? if yes, replace field value to "N/A" and make it read-only
			if ($(this).is(':checked')) {
				_fgi_field.prop('readonly',true);
				_fgi_field.val('N/A');
			}
			else {
				//is it not checked? if yes, enable field for modification and empty field value
				_fgi_field.prop('readonly',false);
				_fgi_field.val('');
			}
			
			//blur the actual input field to include this into update list
			_fgi_field.blur();
		});
		
		/*Save Draft*/
		$('#tutorial-save').click(function(e){		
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
			
			/*check if project-item-datepicker-field have entries by triggering blur function*/
			$('.project-item-datepicker-field').each(function (i,obj) {
				$(this).blur();
			});
			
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
		});
		/*Validate data*/
		$('.validate').click(function(e) { 
			var _selection=false;
			
			/*check if project-item-datepicker-field have entries by triggering blur function*/
			$('.project-item-datepicker-field').each(function (i,obj) {
				$(this).blur();
				
				if (!$.trim($(this).val()).match(/^(19|20)\d\d[- \/.](0[1-9]|1[012])[- \/.](0[1-9]|[12][0-9]|3[01])$/) && $.trim($(this).val())!='') 
				{
					alert("Please ensure all Date entries are in yyyy-mm-dd format");
					$(this).focus();
					_selection = true;
					return false;
				}
			});
			
			if (!_selection) {
				//always go back to Summary tab before validation
				$('.nav-tabs a[href=#tabs-summary]').tab('show');
			}
			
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
					else if (!$("input[name='"+radio_name+"']:checked").is(':visible')) {
						alert($(this).attr('rel'));
						_selection = true;
						return false;
					}
					last_radio_name = radio_name;
				}
				else {
					if( (( $(this).val() == '' || $(this).val() == 0 || $(this).val() == 'Not Applicable') && $(this).is(':visible')) || (($.trim($(this).val().replace(/<br>/g,'').replace(/&nbsp;/g,'').replace(/<div>/g,'').replace(/<\/div>/g,'').replace(/ /g,'').replace(/<p>/g,'').replace(/<\/p>/g,'').replace(/<P>/g,'').replace(/<\/P>/g,'')) =='') && $(this).attr('id') == 'details') )
					{	//if the field is disabled we do not need to check if value is filled or not
						if(typeof $(this).attr('disabled') == typeof undefined){			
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
					alert("Project must support at least one or more brands.  Please contact Product Manager for assistance.");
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
			
			//check if all ca_excel field has proper value imported
			$("[id$='-ca_support_selector']").each(function() {
				var _idArr = $(this).attr('id').split("-");
				var item_id = _idArr[1];
				var selected_value = $(this).val();
				
				if (selected_value=="Supported") {
					//check if user imported CA value to the field. if not, then warn user about it
					if ($('#info-'+item_id+'-col_1').val()=='') {
						alert("Please import CA data for field #"+item_id);
						_selection = true;
						return false;
					}
				}
			});
			
			//check if all lte_band_excel field has proper value imported
			$("[id$='-lte_band_support_selector']").each(function() {
				var _idArr = $(this).attr('id').split("-");
				var item_id = _idArr[1];
				var selected_value = $(this).val();
				
				if (selected_value=="Supported") {
					//check if user imported LTE band value to the field. if not, then warn user about it
					if ($('#info-'+item_id+'-col_1').val()=='') {
						alert("Please import LTE band data for field #"+item_id);
						_selection = true;
						return false;
					}
				}
			});
			
			//check if all nr_band_excel field has proper value imported
			$("[id$='-nr_band_support_selector']").each(function() {
				var _idArr = $(this).attr('id').split("-");
				var item_id = _idArr[1];
				var selected_value = $(this).val();
				
				if (selected_value=="Supported") {
					//check if user imported NR band value to the field. if not, then warn user about it
					if ($('#info-'+item_id+'-col_1').val()=='') {
						alert("Please import NR band data for field #"+item_id);
						_selection = true;
						return false;
					}
				}
			});
			
			//check if all endc_excel field has proper value imported
			$("[id$='-endc_support_selector']").each(function() {
				var _idArr = $(this).attr('id').split("-");
				var item_id = _idArr[1];
				var selected_value = $(this).val();
				
				if (selected_value=="Supported") {
					//check if user imported ENDC value to the field. if not, then warn user about it
					if ($('#info-'+item_id+'-col_1').val()=='') {
						alert("Please import ENDC band data for field #"+item_id);
						_selection = true;
						return false;
					}
				}
			});
			
			//check if all FGI field values has proper value entered
			//32 bits length
			//only 0 and 1 characters, no space
			$(".FGI").each(function() {
				//is it N/A value?
				var fgi_val = $(this).val().trim();
				if (fgi_val!="N/A") {				
					fgi_val = fgi_val.replace(/\s/g, '');
					
					//is it empty? if not, then we validate
					if (fgi_val.length > 0) {
					
						//alert message
						var alert_msg = "#"+$(this).attr('rel')+': <?php echo string_get_word('FGI field value incorrect.  Please enter 32 bits value. Example: 01000000001001000000000000000000')?>';
						
						//32 bits length?
						if (fgi_val.length != 32) {
							bootbox.alert(alert_msg);
							_selection = true;
							return false;
						}
						
						//only 0 and 1?
						if (fgi_val.replace(/[0-1]/g,'').length > 0) {
							bootbox.alert(alert_msg);
							_selection = true;
							return false;
						}
					}
				}
				
				//remove whitespace from original string
				$(this).val(fgi_val);
			});
			
			//Device Family: a vendor selection requires a project selection
			if (!_selection) {
				$(".device_family_parent_vendor").each(function() {
					var _project_select = $('#' + $(this).attr('id') + '-device_family_parent');
					if ($(this).val() != '' && _project_select.val() == '') {
						var _tab_id = $(this).closest('.tab-pane').attr('id');
						if (_tab_id) {
							$('.nav-tabs a[href=#' + _tab_id + ']').tab('show');
						}
						alert("#" + $(this).attr('rel') + ": Please select a project for the selected Device Family vendor, or clear the vendor selection.");
						_project_select.focus();
						_selection = true;
						return false;
					}
				});
			}
			
			/**/
			if( !_selection )
			{
				//if all good, we enable HAC #991,992 fields for saving
				$("#info-991-col_1").removeAttr('disabled');
				$("#info-992-col_1").removeAttr('disabled');
				
				$('#<?php echo _Q_VAR_TASK;?>').val('submit');
				if ($(this).attr('name')=='button-save-continue')
					$('#<?php echo _Q_VAR_ACTION;?>').val('save-continue');
				else 
					$('#<?php echo _Q_VAR_ACTION;?>').val('save');
				$('#form-create').submit();
			}else{
				//bootbox.alert( '<?php echo string_get_word('<div class="alert alert-error"><h4 class="">Please fix the following issues</h4></div>');?><br /><ol>' + _my_message + '</ol>', "<?php echo string_get_word('Ok');?>" );
			}
			return false;					
		});
		/*Auto select chekcboxes on text change*/
		$(".items").each(function (i,obj) {
			if( $(this).is("input") ){			
				/*Blur event*/			
				$(this).blur(function( e ) {
					/*if datepicker item.  check if one of the fields have entry.  if so, check checkbox */
					if ($(this).hasClass("project-item-datepicker-field")) {
						var rel = $(this).attr('rel');
						var _found_value = false;
						$('input[rel="'+rel+'"]').each(function (i,obj) {
							if ($(this).hasClass("project-item-datepicker-field") && $(this).val() != '') {
								_found_value = true;
								return true;
							}
						});
						
						if (_found_value) {
							$('#item-category-'+$(this).attr('rel') ).attr('checked',true);
						}
						else {
							$('#item-category-'+$(this).attr('rel') ).attr('checked',false);
						}
					}
					else if ( $(this).val() != '' && !$('#item-category-'+$(this).attr('rel') ).is(':checked') ){
						$('#item-category-'+$(this).attr('rel') ).attr('checked',true);
					}else if ( $(this).val() == '' && $('#item-category-'+$(this).attr('rel') ).is(':checked') ) {
						/**
						* All fields are empty? We uncheck
						*/
						var _do_not_select = false;
						$( ".item-" +$(this).attr('rel') ).each(function (i,obj) {
							if( $(this).val() != '' )
							{
								_do_not_select = true;
							}
						});
						$('#item-category-'+$(this).attr('rel') ).attr('checked',_do_not_select);
					}else if ( $(this).val() == '' && !$('#item-category-'+$(this).attr('rel') ).is(':checked') ) {
						/**
						* All fields are empty? We uncheck
						*/
						var _do_not_select = false;
						$( ".item-" +$(this).attr('rel') ).each(function (i,obj) {
							if( $(this).val() != '' )
							{
								_do_not_select = true;
							}
						});
						$('#item-category-'+$(this).attr('rel') ).attr('checked',_do_not_select);
					}				
					/**
					* Calculation
					*/
					if( $(this).hasClass('items-calculate' ) )
					{
						$('#item-category-'+$(this).attr('rel') ).trigger('change');
					}
				});
			}else if( $(this).get(0).tagName == 'SELECT' ){
				$(this).change(function( e ) {
					if ( $(this).val() != '' && !$('#item-category-'+$(this).attr('rel') ).is(':checked') ){
						$('#item-category-'+$(this).attr('rel') ).attr('checked',true);
					}else if ( $(this).val() == '' && $('#item-category-'+$(this).attr('rel') ).is(':checked') ) {
						/**
						* All fields are empty? We uncheck
						*/
						var _do_not_select = false;
						$( ".item-" +$(this).attr('rel') ).each(function (i,obj) {
							if( $(this).val() != '' )
							{
								_do_not_select = true;
							}
						});
						$('#item-category-'+$(this).attr('rel') ).attr('checked',_do_not_select);
					}else if ( $(this).val() == '' && !$('#item-category-'+$(this).attr('rel') ).is(':checked') ) {
						/**
						* All fields are empty? We uncheck
						*/
						var _do_not_select = false;
						$( ".item-" +$(this).attr('rel') ).each(function (i,obj) {
							if( $(this).val() != '' )
							{
								_do_not_select = true;
							}
						});
						$('#item-category-'+$(this).attr('rel') ).attr('checked',_do_not_select);
					}	
					/**
					* Calculation
					*/
					if( $(this).hasClass('items-calculate' ) )
					{					
						$('#item-category-'+$(this).attr('rel') ).trigger('change');
					}
				});
			}		
		});
		/**
		* When chaging a tier we show/hide fields
		*/
		
		$('#tier').change(function( e ) {
			//remove disbaled attribute form all the summary fields
			$("#tabs-summary div.control-group").find('input, select, button').removeAttr('disabled');
			//$("#stakeholders div").show();
			if( $(this).val() < 1 )
			{
				
			}
			else
			{

				showSpinnerDiv('Loading Data...');
				var _selected = $.trim( 't-' + $(this).find("option:selected").text().toLowerCase() );
				//add the disbaled attribute based on class returned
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
					if ('<?php echo $_project_view_only; ?>' == 'readonly ')
						options = '';
					var view_only = "<?php echo $_project_view_only;?>";
					$.each(data, function(i,item){					
						if( item.vendor_id == <?php echo (int)$data_project['vendor'];?> )
						{
							options += '<option value="' + item.vendor_id + '" selected>' + item.vendor_name + '</option>';
						}else if (view_only != 'readonly ') {
							options += '<option value="' + item.vendor_id + '">' + item.vendor_name + '</option>';
						}					
					});	
					$("#vendor").html(options);
					removeSpinnerDiv();
				},
				error: function() {	removeSpinnerDiv(); },  
				statusCode: {
					401: function() {
						removeSpinnerDiv();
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
					if ('<?php echo $_project_view_only; ?>' == 'readonly ')
						options = '';
					var view_only = "<?php echo $_project_view_only;?>";
					$.each(data, function(i,item){				
						if( item.app_platform_id == <?php echo (int)$data_project['platform'];?> )
						{
							options += '<option value="' + item.app_platform_id + '" selected>' + item.app_platform_name + '</option>';
						}else if (view_only != 'readonly ') {
							options += '<option value="' + item.app_platform_id + '">' + item.app_platform_name + '</option>';
						}					
					});	
					$("#platform").html(options);
					removeSpinnerDiv();
				},
				error: function() { removeSpinnerDiv(); },  
				statusCode: {
					401: function() {
						removeSpinnerDiv();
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
						removeSpinnerDiv();
					var options = '<option value="0"><?php echo string_get_word('Select from the list');?></option>';
					if ('<?php echo $_project_view_only; ?>' == 'readonly ')
						options = '';
					var view_only = "<?php echo $_project_view_only;?>";
					$.each(data, function(i,item){					
						if( item.id == <?php echo (int)$data_project['project_type'];?> )
						{
							options += '<option value="' + item.id + '" selected>' + item.name + '</option>';
						}else if (view_only != 'readonly ') {
							options += '<option value="' + item.id + '">' + item.name + '</option>';
						}
					});	
					//trigger changes for consumer and project_type
					$('#consumer').trigger('change');
					$("#project_type").html(options);
					$('#project_type').trigger('change');
				},
				error: function() {	removeSpinnerDiv();},  
				statusCode: {
					401: function() {
						removeSpinnerDiv();
						alert("Could not authenticate, please check your API Key.");
					}
				},
				beforeSend: setHeader
			});		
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
		/*Calculate based on selected items*/
		$(".calculate").each(function (i,obj) {	
			$(this).bind('change', function() {
				var _total_selected = 0;
				$(".calculate").each(function (i,obj) {
					if( $(this).is(':checked') )
					{
						_total_selected++;
					}
				});
				$('#pct_selected').val( _total_selected );
				$('#pct_number').text( Math.round( ( parseInt( $('#pct_selected').val() ) * 100 ) / parseInt( $('#pct_items').val() ) ) );
				$('#pct_number_bar').css( 'width', Math.round( ( parseInt( $('#pct_selected').val() ) * 100 ) / parseInt( $('#pct_items').val() ) ) + '%' );
				$('#pct_total').val( Math.round( ( parseInt( $('#pct_selected').val() ) * 100 ) / parseInt( $('#pct_items').val() ) ) );		
			});	
		});
		/*When changing porject type*/
		$('#project_type').change(function( e ) {
			if( $(this).val() < 1 )
			{
				
			}else{
				if( $(this).val() == 1 )
				{
					//disable release type if  project_type = new
						$('#release_type').attr('disabled', 'disabled');
						$('#release_type').val('Not Applicable');
				}else{
					//disable release type if  project_type = maintenance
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
		* Each stakeholders dropdown menu
		*/
		$(".stakeholders").each(function (i,obj) {		
			$(this).change(function( e ) {		
				if ( parseInt( $(this).val() ) > 0 )
				{
					var _phone = $('#' + $(this).attr('id') + " option:selected").attr('rel').split('|')[0];
					var _email = $('#' + $(this).attr('id') + " option:selected").attr('rel').split('|')[1];
					/**/
					$('#stk_email_' + $(this).attr('rel')).text( _email );				
				}else{
					$('#stk_email_' + $(this).attr('rel')).text( '' );				
				}
			});
		});
		/**
		* Set all device specs to "Not Applicable"
		*/
		$(".set-not-applicable").click(function (e) {
			e.preventDefault();
			$(".item-sel-category-" + $(this).attr('rel') ).each(function (i,obj) {	
				if ( $(this).is("input") )
				{
					$(this).val('N/A');
					$(this).trigger('blur');
				}else if ( $(this).is("select") ){
					$(this).val('Not Applicable');
					$(this).trigger('change');
				}			
			});
		});
		/**
		* Set all device specs to "Null".... clean the fields
		*/
		$(".set-blank").click(function (e) {
			e.preventDefault();
			$(".item-sel-category-" + $(this).attr('rel') ).each(function (i,obj) {	
				if ( $(this).is("input") )
				{
					$(this).val('');
					$(this).trigger('blur');
				}else if ( $(this).is("select") ){
					$(this).val('');
					$(this).trigger('change');
				}
			});
		});
		
		<?php 
			if( (int)$data_project['tier_id']>0 ) { ?>
				$('#tier').trigger('change');
		<?php } else { ?>
			removeSpinnerDiv();
		<?php } ?>
		
		$('#consumer').trigger('change');
		$('#device_category').trigger('change');
		
		//check all brands_identical_checkboxes
		$('.brands_identical_checkbox').each(function (e) {
			check_brands_identical_checkbox($(this));
		});
		/**
		*
		*/
		$('#modal-import').modal({
			keyboard: false,
			backdrop: true,
			show: false
		})
	});
});
$(function() { 
	// grab the initial top offset of the navigation
	var sticky_navigation_offset_top = $('#fixed-buttons').offset().top;     
	// our function that decides weather the navigation bar should have "fixed" css position or not.
	var sticky_navigation = function(){
		var scroll_top = $(window).scrollTop(); // our current vertical position from the top         
		// if we've scrolled more than the navigation, change its position to fixed to stick to top,
		// otherwise change it back to relative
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

/*function copy table to clipboard*/
function selectElementContents(el) {
	var body = document.body,
	  range, sel;
	if (document.createRange && window.getSelection) {
	  range = document.createRange();
	  sel = window.getSelection();
	  sel.removeAllRanges();
	  range.selectNodeContents(el);
	  sel.addRange(range);
	}
	document.execCommand("Copy");
}
</script>		

<!-- STARTS FILEUPLOAD TEMPLATE -->
<script id="template-upload" type="text/x-tmpl">
{% for (var i=0, file; file=o.files[i]; i++) { %}
	 <span>{%=file.name%}</span>
{% } %}
</script>
<!-- The template to display files available for download -->
<script id="template-download" type="text/x-tmpl">
{% for (var i=0, file; file=o.files[i]; i++) { %}
	 <span>{%=file.name%}</span>
{% } %}
</script>
<script type="text/x-tmpl" id="tmpl-preview-list">
	<tr>
		<td>{%=o.ca_num%}</td>
		<td>{%=o.ca_config%}</td>
		<td>{%= ""+o.bcs%}</td>
		<td>{%=o.direction%}</td>
		<td>{%=o.pcc%}</td>
		{% for (var i=0; i<o.mimo.length; i++) { %}
			<td>{%=o.mimo[i]%}</td>
		{% } %}
	</tr>
</script>
<script type="text/x-tmpl" id="tmpl-preview-list-lte_band">
	<tr>
		<td>{%=o.band_num%}</td>
		<td>{%=o.band_name%}</td>
		<td>{%=o.mimo%}</td>
	</tr>
</script>
<script type="text/x-tmpl" id="tmpl-preview-list-nr_band-noBWData">
	<tr>
		<td>{%=o.band_num%}</td>
		<td>{%=o.band_name%}</td>
		<td>{%=o.dss%}</td>
		<td>{%=o.ul_256_qam%}</td>
		<td>{%=o.asymetricBCS%}</td>
	</tr>
</script>
<script type="text/x-tmpl" id="tmpl-preview-list-nr_band">
	<tr>
		<td rowspan="{%=o.num_of_scs%}">{%=o.band_num%}</td>
		<td rowspan="{%=o.num_of_scs%}">{%=o.band_name%}</td>
		<td rowspan="{%=o.num_of_scs%}">{%=o.dss%}</td>
		<td rowspan="{%=o.num_of_scs%}">{%=o.ul_256_qam%}</td>
		<td rowspan="{%=o.num_of_scs%}">{%=o.asymetricBCS%}</td>
	
	{% for (var i=0; i<o.bw_dl_tmpl.length; i++) { %}
		{% if (i > 0) { %}
			<tr>
		{% } %}
			<td>{%=o.bw_dl_tmpl[i].scs_name%}</td>
		{% for (var x=0; x<o.bw_dl_tmpl[i].bw.length; x++) { %}
			<td>{%=o.bw_dl_tmpl[i].bw[x]%}</td>
		{% } %}
		</tr>
	{% } %}				
	</tr>
</script>	
<script type="text/x-tmpl" id="tmpl-preview-list-endc">
	<tr>
		<td>{%=o.combo_counter%}</td>
		<td>{%=o.combo_num%}</td>
		<td>{%=o.DL_config%}</td>
		<td>{%=o.UL_config%}</td>
		<td>{%=o.fsc%}</td>
		<td>{%=o.bcs%}</td>
		<td>{%=o.intraband_bcs%}</td>
		{% for (var i=0; i<o.mimo_set.length; i++) { %}
			<td>{%=o.mimo_set[i]%}</td>
			<td>{%=o.maxBW_set[i]%}</td>
		{% } %}
	</tr>
</script>
<script type="text/x-tmpl" id="tmpl-preview-list-saDL">
	{% /* Older saved SA data may not include aggregation bandwidths. */ %}
	<tr>
		<td>{%=o.combo_counter%}</td>
		<td>{%=o.combo_num%}</td>
		<td>{%=o.DL_config%}</td>
		<td>{%=o.UL_config%}</td>
		<td>{%=o.fsc%}</td>
		<td>{%=o.bcs%}</td>
		{% for (var i=0; i<o.mimo_set.length; i++) { %}
			<td>{%=o.mimo_set[i]%}</td>
			<td>{%=o.maxBW_set[i]%}</td>
		{% } %}
		<td>{%=o.aggBW_set && o.aggBW_set.FDD_DL != null ? o.aggBW_set.FDD_DL : ''%}</td>
		<td>{%=o.aggBW_set && o.aggBW_set.TDD_DL != null ? o.aggBW_set.TDD_DL : ''%}</td>
		<td>{%=o.aggBW_set && o.aggBW_set.TotalDL != null ? o.aggBW_set.TotalDL : ''%}</td>
		<td>{%=o.aggBW_set && o.aggBW_set.FDD_UL != null ? o.aggBW_set.FDD_UL : ''%}</td>
		<td>{%=o.aggBW_set && o.aggBW_set.TDD_UL != null ? o.aggBW_set.TDD_UL : ''%}</td>
		<td>{%=o.aggBW_set && o.aggBW_set.TotalUL != null ? o.aggBW_set.TotalUL : ''%}</td>
	</tr>
</script>
<script type="text/x-tmpl" id="preview_table_template">
<table role="" class="table table-condensed table-striped table-bordered" id='ca_excel_preview-table' style="border-color: #fff;">
	<thead>
		<tr>
			<th width="60"><?php echo string_get_word('Combo #');?></th>
			<th width="150"><?php echo string_get_word('CA Combination');?></th>
			<th width="100"><?php echo string_get_word('BCS');?></th>
			<th width="60"><?php echo string_get_word('Direction');?></th>
			<th width="40"><?php echo string_get_word('PCC');?></th>
			{% 
			for (var i=1;i<=o.max_mimo_length;i++) { %}
				<th width="70"><?php echo string_get_word('MIMO');?>{%=i%}</th>
			{% } %}
		</tr>
	</thead>
	<tbody class="" id="preview-list"></tbody>
</table>
</script>
<script type="text/x-tmpl" id="preview_table_template_lte_band">
<table role="" class="table table-condensed table-striped table-bordered" id='lte_band_excel_preview-table' style="border-color: #fff;">
	<thead>
		<tr>
			<th width="60"><?php echo string_get_word('Band #');?></th>
			<th width="100"><?php echo string_get_word('LTE Band');?></th>
			<th width="200"><?php echo string_get_word('MIMO');?></th>
		</tr>
	</thead>
	<tbody class="" id="preview-list"></tbody>
</table>
</script>
<script type="text/x-tmpl" id="preview_table_template_nr_band">
<table role="" class="table table-condensed table-striped table-bordered" id='nr_band_excel_preview-table' style="border-color: #fff;">
	<thead>
		<tr>
			<th width="60"><?php echo string_get_word('Band #');?></th>
			<th width="100"><?php echo string_get_word('NR Band');?></th>
			<th width="200"><?php echo string_get_word('DSS Support');?></th>
			<th width="200"><?php echo string_get_word('256QAM UL');?></th>
			<th width="200"><?php echo string_get_word('AsymmetricBCS');?></th>
			<th width="50"><?php echo string_get_word('SCS');?></th>
			<th width="50"><?php echo string_get_word('5');?></th>
			<th width="50"><?php echo string_get_word('10');?></th>
			<th width="50"><?php echo string_get_word('15');?></th>
			<th width="50"><?php echo string_get_word('20');?></th>
			<th width="50"><?php echo string_get_word('25');?></th>
			<th width="50"><?php echo string_get_word('30');?></th>
			<th width="50"><?php echo string_get_word('40');?></th>
			<th width="50"><?php echo string_get_word('50');?></th>
			<th width="50"><?php echo string_get_word('60');?></th>
			<th width="50"><?php echo string_get_word('70');?></th>
			<th width="50"><?php echo string_get_word('80');?></th>
		</tr>
	</thead>
	<tbody class="" id="preview-list"></tbody>
</table>
</script>
<script type="text/x-tmpl" id="preview_table_template_nr_band_ver2">
<table role="" class="table table-condensed table-striped table-bordered" id='nr_band_excel_preview-table' style="border-color: #fff;">
	<thead>
		<tr>
			<th width="60"><?php echo string_get_word('Band #');?></th>
			<th width="100"><?php echo string_get_word('NR Band');?></th>
			<th width="200"><?php echo string_get_word('DSS Support');?></th>
			<th width="200"><?php echo string_get_word('256QAM UL');?></th>
			<th width="200"><?php echo string_get_word('AsymmetricBCS');?></th>
			<th width="50"><?php echo string_get_word('SCS');?></th>
			<th width="50"><?php echo string_get_word('5');?></th>
			<th width="50"><?php echo string_get_word('10');?></th>
			<th width="50"><?php echo string_get_word('15');?></th>
			<th width="50"><?php echo string_get_word('20');?></th>
			<th width="50"><?php echo string_get_word('25');?></th>
			<th width="50"><?php echo string_get_word('30');?></th>
			<th width="50"><?php echo string_get_word('35');?></th>
			<th width="50"><?php echo string_get_word('40');?></th>
			<th width="50"><?php echo string_get_word('45');?></th>
			<th width="50"><?php echo string_get_word('50');?></th>
			<th width="50"><?php echo string_get_word('60');?></th>
			<th width="50"><?php echo string_get_word('70');?></th>
			<th width="50"><?php echo string_get_word('80');?></th>
		</tr>
	</thead>
	<tbody class="" id="preview-list"></tbody>
</table>
</script>
<script type="text/x-tmpl" id="preview_table_template_endc">
<table role="" class="table table-condensed table-striped table-bordered" id='endc_excel_preview-table' style="border-color: #fff;">
	<thead>
		<tr>
			<th width="60"><?php echo string_get_word('Combo Count');?></th>
			<th width="60"><?php echo string_get_word('Combo #');?></th>
			<th width="150"><?php echo string_get_word('EN-DC Config');?></th>
			<th width="100"><?php echo string_get_word('Uplink EN-DC Config');?></th>
			<th width="60"><?php echo string_get_word('FSC');?></th>
			<th width="60"><?php echo string_get_word('BCS');?></th>
			<th width="60"><?php echo string_get_word('Intraband BCS');?></th>
			{% 
			for (var i=1;i<=o.final_fsc_mapping.max_fsc_mimo_length;i++) { %}
				<th width="70"><?php echo string_get_word('DL ');?>{%=i%}<?php echo string_get_word('CC MIMO');?></th>
				<th width="70"><?php echo string_get_word('DL ');?>{%=i%}<?php echo string_get_word('CC BW');?></th>
			{% } %}
		</tr>
	</thead>
	<tbody class="" id="preview-list"></tbody>
</table>
</script>
<script type="text/x-tmpl" id="preview_table_template_saDL">
<table role="" class="table table-condensed table-striped table-bordered" id='saDL_excel_preview-table' style="border-color: #fff;">
	<thead>
		<tr>
			<th width="60"><?php echo string_get_word('Combo Count');?></th>
			<th width="60"><?php echo string_get_word('Combo #');?></th>
			<th width="150"><?php echo string_get_word('NR CA Config');?></th>
			<th width="100"><?php echo string_get_word('Uplink CA Config');?></th>
			<th width="60"><?php echo string_get_word('FSC');?></th>
			<th width="60"><?php echo string_get_word('BCS');?></th>
			{% 
			for (var i=1;i<=o.final_fsc_mapping.max_fsc_mimo_length;i++) { %}
				<th width="70"><?php echo string_get_word('DL ');?>{%=i%}<?php echo string_get_word('CC MIMO');?></th>
				<th width="70"><?php echo string_get_word('DL ');?>{%=i%}<?php echo string_get_word('CC BW');?></th>
			{% } %}
			<th width="60"><?php echo string_get_word('AggBW-FDD-DL');?></th>
			<th width="60"><?php echo string_get_word('AggBW-TDD-DL');?></th>
			<th width="60"><?php echo string_get_word('AggBW-TotalDL');?></th>
			<th width="60"><?php echo string_get_word('AggBW-FDD-UL');?></th>
			<th width="60"><?php echo string_get_word('AggBW-TDD-UL');?></th>
			<th width="60"><?php echo string_get_word('AggBW-TotalUL');?></th>
		</tr>
	</thead>
	<tbody class="" id="preview-list"></tbody>
</table>
</script>
<script src="/pc/javascript/modal.js"></script>
<script src="/pc/javascript/validations/updateProjectValidator.js"></script>
<script>
	function handleFormValidation(type="SAVE_EXIT") {
		const {isValid, errors} = window.UpdateProjectValidator.validate();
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
		
	
		document.getElementById('hidden-submit').name = type === 'SAVE_EXIT' ? 'button-save' : 'button-save-continue';
		document.getElementById('hidden-submit').click();
	}
</script>