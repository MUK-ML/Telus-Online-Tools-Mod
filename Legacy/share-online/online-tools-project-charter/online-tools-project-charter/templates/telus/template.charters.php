<?php
/**
* @version $Id: template.charters.php 40 2012-11-13 16:16:37Z t864604 $
* @package Project Charter
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $hiddens,$Session,$message,$preferences,$data_project,$data_tabs,$data_categories_items,$data_categories_selection;
global $data_stakeholders,$data_vendor,$data_msa,$data_nda,$data_project_type,$data_platform,$data_apn,$data_tier;
global $data_cr,$data_device_type,$data_brands,$data_mr_release_type;
global $data_users_stakeholders;
#
template_javascript_load( array( _JS_FILE_CLEDITOR ) );
template_css_load( array( 'jquery.cleditor.css' ),_JS_FILE_CLEDITOR );	
template_javascript_load( array( _JS_FILE_FANCYBOX ) );
//template_javascript_load( array( _JS_FILE_JQUERY_QTIPS ) );
//template_css_load( array( 'jquery.qtip.min.css' ),_JS_FILE_JQUERY_QTIPS );	
template_css_load( array( 'jquery.fancybox-1.3.4.css' ),_JS_FILE_FANCYBOX );	
#
template_load( 'header' );	
template_load( 'navigation' );
#Clean up
$data_vendor = null;
$data_platform = null;
$data_project_type = null;
#
$_selected_tab = 0;
$_y=0;
# Tab permissiones per gorup
$_user_tab_permission = app_tabs_user_permission( (int)$Session->user['U_USER_ID'] );
$_summary_read_only = ( $_user_tab_permission[ 'Summary' ]['mode'] === 'RO' ) ? 'disabled ' : '';
$_last_workflow_stage = 8;
$_actual_stage = app_tabs_permission( null, null, true);
$_actual_stage = $_user_tab_permission[ array_pop( $_actual_stage[ (int)$data_project['workflow'] ] ) ]['mode'];
$_actual_stage = empty( $_actual_stage ) ? ( $_summary_read_only ? 'RO' : '' ) : $_actual_stage;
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
?>
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="">
	<div class="button" style="padding:8px 0 0 10px;">
		<?php if ($data_project['draft']){?><button class="lsb button-save" name="button-save" id="button-save" type="submit" value="save" style="font-size:12px !important;"><?php echo string_get_word('Save Draft');?> </button><?php } ?>
		<button class="lsb button-submit" name="button-submit" id="button-submit" type="submit" value="submit" style="font-size:12px !important;"><?php echo ( ((int)$data_project['workflow'] === 4 /*Scope Matrix*/)?string_get_word('Submit to TS'):string_get_word('Submit') );?> </button>
		<?php 
		if( (bool)$preferences['group_preferences']['projects']['follow_up'] && (int)$data_project['workflow'] > 4 /*Scope Matrix or later*/ ){
		?>
		<button class="lsb button-follow-up" name="button-follow-up" id="button-follow-up" href="#notification_form" type="submit" value="submit" style="font-size:12px !important;"><?php echo string_get_word('Follow Up');?> </button>
		<?php }?>
		<?php 
		/**
		* Just show the close project button if the user has access to it AND if the project in the last stage of the workflow
		*/
		?>
		<?php if( (bool)$preferences['group_preferences']['projects']['close'] && (int)$data_project['workflow'] === $_last_workflow_stage ){?>
		<button class="lsb button-close" name="button-close" id="button-close" type="submit" value="submit"<?php echo ( ( (int)$data_project['percentage_completion'] < (int)config_load('project_pct_submit')) ? ' disabled="true"' : '' );?> style="font-size:12px !important;"><?php echo string_get_word('Close Project');?> </button>
		<?php }?>
	</div>	
</div>
<div class="clear"></div>
<!-- End Toolbar section -->
<div id="internal-wrapper">
	<?php  if($message){ ?>
		<div class="error" id="error"><?php echo $message;?></div>
	<?php }?>
	<div id="form-wrapper">	
		<form action="<?php echo http_get_link('charters',array('do'=>'save'));?>" method="post" name="create" id="form-create">		
		<?php echo html_input_hiddens( array( _Q_VAR_ID=>(int)$data_project['project_id'] ) );?>
		<?php echo html_input_hiddens( array(_Q_VAR_TASK=>'') );?>
		<?php echo html_input_hiddens( $hiddens );?>
		<div style="position:relative;top:0px;">
		<div id="project-info-summary" style="">
			<span><strong><?php echo string_get_word('Project Name');?>:</strong></span><?php echo $data_project['project_name']; ?>
			<div class="clear"></div>
			<span><strong><?php echo string_get_word('Status');?>:</strong></span><?php echo $data_project['status_name']; ?>
			<div class="clear"></div>
			<span><strong><?php echo string_get_word('Tier');?>:</strong></span><?php echo $data_project['tier_name']; ?>
			<div class="clear"></div>
			<span><strong><?php echo string_get_word('Send Notification');?>:</strong></span>
				<div id="email_notification">
					<input type="radio" id="radio1" name="email_notification" value="yes" /><label for="radio1"> Yes</label>
					<input type="radio" id="radio2" name="email_notification" value="no" checked="checked" /><label for="radio2"> No</label>
				</div>			
			<div class="clear"></div>
		</div>
		<?php 
		if( (int)$data_project['workflow'] >= 4 /*Scope Matrix or later*/ )
		{
		?>
		<div id="project-info-summary" style="">
			<span style="width:320px !important;"><strong><?php echo string_get_word('List of contacts ( comma ( , ) separated )');?>:</strong></span>
			<textarea style="margin:0 0 0 10px;width:400px;" name="extras_contact_list" id="extras_contact_list" ><?php echo implode(',', $data_project['extras']['contact_list'] );?></textarea>
			<div class="clear"></div>
		</div>
		<?php }?>
		</div>
		<div class="clear"></div>
		<fieldset class="regular">
		<!-- TABS -->
		<div id="tabs">			
			<div id="content-list-wrapper">
			<ul>
				<li><a href="#tabs-summary" rel="<?php echo app_tabs_bits( 'Summary' );?><?php echo ( !empty($_summary_read_only)?' RO':'' ) ?>"><?php echo string_get_word('Summary');?></a></li>
				<?php foreach( $data_tabs as $_data => $_item ){
				/**
				* Check the stage and if the user has permission to see the tab
				*/
				if( !app_tabs_permission( $_item,(int)$data_project['workflow'] ) || $_user_tab_permission[ $_item ]['mode'] === 'HIDE' ) continue;
				?>
				<li><a href="#tabs-<?php echo $_data;?>" rel="<?php echo app_tabs_bits( $_item );?><?php echo ( $_user_tab_permission[ $_item ]['mode']==='RO'?' RO':' RW' ) ?>"><?php echo string_get_word($_item);?></a></li>
				<?php }?>
			</ul>
			<div id="tabs-summary">
				<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
					<label for="tier"><?php echo string_get_word('Tier');?><em>*</em></label><br />					
					<select id="tier" name="tier" class="small dropdown required" alt="<?php echo string_get_word('Select a tier from the list');?>" <?php echo $_summary_read_only;?>>
						<option value="0"><?php echo string_get_word('Select from the list');?></option>
						<?foreach( $data_tier as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['tier'])?'selected':'' );?>><?echo $_data['tier_name'];?><?php echo string_get_word('system_white_space');?></option>
						<?}?>
					</select>
					<span class="info" style=""><em></em></span>
				</p>
				<!--<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
					<label for="project_name"><?php echo string_get_word('Project Name');?><em>*</em></label><br />
					<input class="required small" type="text" name="project_name" value="<?php echo $data_project['project_name'];?>" id="project_name" alt="<?php echo string_get_word('Please type the Project Name');?>" <?php echo $_summary_read_only;?>/>				
				</p>-->
				<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
					<label for="vendor"><?php echo string_get_word('Select a Vendor');?><em>*</em></label><br />
					<select id="vendor" name="vendor" class="small dropdown required" alt="<?php echo string_get_word('Select a vendor from the list');?>" <?php echo $_summary_read_only;?>>
						<option value="0"><?php echo string_get_word('Select from the list');?></option>
						<?foreach( $data_vendor as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['vendor'])?'selected':'' );?>><?echo $_data['vendor_name'];?><?php echo string_get_word('system_white_space');?></option>
						<?}?>
					</select>
					<span class="info" style=""><em></em></span>
				</p>
				<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn">
					<label for="model_name"><?php echo string_get_word('Model Name / Number');?><em>*</em></label><br />
					<input class="required small" type="text" name="model_name" value="<?php echo $data_project['model_name'];?>" id="model_name" alt="<?php echo string_get_word('Please type the Model Name');?>" <?php echo $_summary_read_only;?>/>				
				</p>
				<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
					<label for="oem_codename"><?php echo string_get_word('Project Name');?><em>*</em></label><br />
					<input class="required small" type="text" name="oem_codename" value="<?php echo $data_project['oem_codename'];?>" id="oem_codename" alt="<?php echo string_get_word('Please type your OEM Codename');?>" <?php echo $_summary_read_only;?>/>				
				</p>
				<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
					<label for="msa"><?php echo string_get_word('MSA Signed');?><em>*</em></label><br />
					<select id="msa" name="msa" class="small dropdown required" alt="<?php echo string_get_word('Select an option from the list (MSA Signed)');?>" <?php echo $_summary_read_only;?>>
						<option value=""><?php echo string_get_word('Select from the list');?></option>
						<?foreach( $data_msa as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['msa'])?'selected':'' );?>><?echo $_data['data_name'];?><?php echo string_get_word('system_white_space');?></option>
						<?}?>
					</select>
					<span class="info" style=""><em></em></span>
				</p>
				<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
					<label for="nda"><?php echo string_get_word('NDA Signed');?><em>*</em></label><br />
					<select id="nda" name="nda" class="small dropdown required" alt="<?php echo string_get_word('Select an option from the list (NDA Signed)');?>" <?php echo $_summary_read_only;?>>
						<option value=""><?php echo string_get_word('Select from the list');?></option>
						<?foreach( $data_nda as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['nda'])?'selected':'' );?>><?echo $_data['data_name'];?><?php echo string_get_word('system_white_space');?></option>
						<?}?>
					</select>
					<span class="info" style=""><em></em></span>
				</p>
				<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
					<label for="project_type"><?php echo string_get_word('Type of Project');?><em>*</em></label><br />
					<select id="project_type" name="project_type" class="small dropdown required" alt="<?php echo string_get_word('Select a Project Type');?>" <?php echo $_summary_read_only;?>>
						<option value="0"><?php echo string_get_word('Select from the list');?></option>
						<?foreach( $data_project_type as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['project_type'])?'selected':'' );?>><?echo $_data['project_type_name'];?><?php echo string_get_word('system_white_space');?></option>
						<?}?>
					</select>
					<span class="info" style=""><em></em></span>
				</p>
				<p class="t-full-do t-pt-do">
					<label for="device_type"><?php echo string_get_word('Device Type');?><em>*</em></label><br />
					<select id="device_type" name="device_type" class="small dropdown required" alt="<?php echo string_get_word('Select a Device Type');?>" <?php echo $_summary_read_only;?>>
						<option value="0"><?php echo string_get_word('Select from the list');?></option>
						<?foreach( $data_device_type as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['device_type'])?'selected':'' );?>><?echo $_data;?><?php echo string_get_word('system_white_space');?></option>
						<?}?>
					</select>
					<span class="info" style=""><em></em></span>
				</p>
				<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
					<label for="details"><?php echo string_get_word('Project Details');?><em>*</em></label><br />
					<textarea name="details" id="details" class="textarea" style="width:400px !important;height:200px;"><?echo $data_project['details'];?></textarea>
					<span class="info" style=""><em></em></span>
				</p>
				<!-- Second column -->
				<div style="position:absolute;left:220px;top:62px;">
					<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
						<label for="platform"><?php echo string_get_word('Platform');?><em>*</em></label><br />
						<select id="platform" name="platform" class="small-medium dropdown required" alt="<?php echo string_get_word('Select a Platform');?>" <?php echo $_summary_read_only;?>>
							<option value="0"><?php echo string_get_word('Select from the list');?></option>
							<?foreach( $data_platform as $_id=>$_data ){?>
							<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['platform'])?'selected':'' );?>><?echo $_data['app_platform_name'];?><?php echo string_get_word('system_white_space');?></option>
							<?}?>
						</select>
						<span class="info" style=""><em></em></span>
					</p>
					<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn">
						<label for="apn"><?php echo string_get_word('APN');?><em>*</em></label><br />
						<select id="apn" name="apn" class="small-medium dropdown required" alt="<?php echo string_get_word('Select an APN');?>" <?php echo $_summary_read_only;?>>
							<option value="0"><?php echo string_get_word('Select from the list');?></option>
							<?foreach( $data_apn as $_id=>$_data ){?>
							<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['apn'])?'selected':'' );?>><?echo $_data['apn_name'];?><?php echo string_get_word('system_white_space');?></option>
							<?}?>
						</select>
						<span class="info" style=""><em></em></span>
					</p>
					<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
						<label for="ta_date"><?php echo string_get_word('Expected TA Date');?><em>*</em></label><br />
						<input class="required small-medium" type="text" name="ta_date" value="<?php echo $data_project['ta_date'];?>" id="ta_date" alt="<?php echo string_get_word('Please select a date');?>" <?php echo $_summary_read_only;?>/>				
					</p>
					<p class="t-full-do t-pt-do">
						<label for="certification_reuse"><?php echo string_get_word('Certification Reuse');?><em>*</em></label><br />
						<select id="certification_reuse" name="certification_reuse" class="small-medium dropdown required" alt="<?php echo string_get_word('Select Certification Reuse option');?>" <?php echo $_summary_read_only;?>>
							<option value="0"><?php echo string_get_word('Select from the list');?></option>	
							<?foreach( $data_cr as $_id=>$_data ){?>
							<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['certification_reuse'])?'selected':'' );?>><?echo $_data;?><?php echo string_get_word('system_white_space');?></option>
							<?}?>							
						</select>
						<span class="info" style=""><em></em></span>
					</p>
					<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
						<label for="brand"><?php echo string_get_word('Brand');?><em>*</em></label><br />
						<select id="brand" name="brand" class="small-medium dropdown required" alt="<?php echo string_get_word('Select a Brand');?>" <?php echo $_summary_read_only;?>>
							<option value="0"><?php echo string_get_word('Select from the list');?></option>	
							<?foreach( $data_brands as $_id=>$_data ){?>
							<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['brand'])?'selected':'' );?>><?echo $_data;?><?php echo string_get_word('system_white_space');?></option>
							<?}?>							
						</select>
						<span class="info" style=""><em></em></span>
					</p>
					<?php if ( (int)$data_project['project_type'] != 1 ){ ?>
					<p class="t-pt-vas t-pt-do t-sfn" id="p-release_type" style="">
						<label for="release_type"><?php echo string_get_word('Maintenance Release Type');?><em>*</em></label><br />
						<select id="release_type" name="release_type" class="small-medium dropdown required" alt="<?php echo string_get_word('Select Maintenance Release Type');?>" <?php echo $_summary_read_only;?>>
							<option value="0"><?php echo string_get_word('Select from the list');?></option>
							<?foreach( $data_mr_release_type as $_id=>$_data ){?>
							<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['release_type'])?'selected':'' );?>><?echo $_data;?><?php echo string_get_word('system_white_space');?></option>
							<?}?>
						</select>
						<span class="info" style=""><em></em></span>
					</p>
					<?php }?>
					<div class="clear"></div>
				</div>
				<!-- End Second column -->
				<!-- Third column -->
				<div style="position:absolute;left:460px;top:72px;width:680px;">
				<table width="680px" border="0" cellpadding="0" cellspacing="0" id="stakeholders" class="fixed sideborders" style="width:680px !important;">
					<tbody>
					<tr class="master t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
						<td width="30%" class="center header"><?echo string_get_word('Stakeholders');?></td>
						<td width="20%" class="center header"><?echo string_get_word('Name');?></td>
						<td width="20%" class="center header"><?echo string_get_word('Phone');?></td>
						<td width="30%" class="center header"><?echo string_get_word('Email');?></td>
					</tr>
					<?php
					$_x = 0;
					#Each stakeholder
					foreach( $data_stakeholders as $_id=>$_item) {
					$_selected = ($_item['selected'])?'checked':'';
					$_class = (++$_x%2)?'even':'odd';
					$_required = $_item['preferences']['required']?'required ':'';
					$_exclude = $_item['preferences']['class']?$_item['preferences']['class']:'';
					?>
					<tr class="master <?php echo $_exclude;?>" height="50px">
						<td class="<?echo $_class?>"><?echo $_item['label_name'];?><em style="color:red;"><?php echo ($_required)?' *':'';?></em></td>
						
						<?php 
						/**
						* If the summary is read only display the stakeholders as read only info!
						*/
						if( $_summary_read_only ){ 
						?>
						<td class="cell-center <?echo $_class?>"><?php echo $_item['name'];?></td>
						<td class="cell-center <?echo $_class?>"><?php echo numbers_phone_format( $_item['phone'] );?></td>
						<td class="cell-center <?echo $_class?>"><?php echo string_magic_url( $_item['email'] );?></td>
						<?php }else{?>
						<td class="center cell-center <?echo $_class?>">
							<select id="stk_name_<?echo $_item['label_id'];?>" name="stk_name_<?echo $_item['label_id'];?>" class="smaller dropdown<?php echo ($_required)?' required ':' ';?>stakeholders" alt="<?php echo string_get_word('Select ' . $_item['label_name'] . ' from the list');?>" rel="<?echo $_item['label_id'];?>">
								<option value="0"><?php echo string_get_word('Select from the list');?></option>
								<?foreach( $data_users_stakeholders[ $_id ] as $_stakeholder_id => $_stakeholder ){?>
								<option value="<?php echo $_stakeholder['user_id'];?>" <?echo ( ( (int)$_stakeholder['selected_id']>0 )?'selected':'' );?> rel="<?echo numbers_phone_format( $_stakeholder['phone'] );?>|<?echo $_stakeholder['email'];?>"><?echo $_stakeholder['firstname'];?> <?echo $_stakeholder['lastname'];?><?php echo string_get_word('system_white_space');?></option>
								<?}?>
							</select>	
						</td>
						<td class="center cell-center <?echo $_class?>" id="stk_phone_<?echo $_item['label_id'];?>"><?php echo numbers_phone_format( $_item['phone'] );?></td>
						<td class="center cell-center <?echo $_class?>" id="stk_email_<?echo $_item['label_id'];?>"><?php echo string_magic_url( $_item['email'] );?></td>
						<?php 
						}
						/**
						* Ends displaying stakeholders records
						*/
						?>
					</tr>
					<?/*End each stakeholder*/}?>
					</tbody>
				</table>
				</div>
				<!-- End Third column -->
			</div>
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
			<div id="tabs-<?php echo $_data?>" rel="<?php echo app_tabs_bits( $_item );?>">
			<table class="fixed" border="0" id="" name="" cellpadding="1" cellspacing="0">
			<tbody>
			<?php if ( count($data_categories_items) > 0 ) {#Do we have data to show??>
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
						<!--<input type="checkbox" name="categories[]" id="" value="<?php echo $_inner_item['category_id'];?>" class="simple select-category" rel="<?php echo $_inner_item['category_id'];?>" <?php echo ($_inner_item['project_item_id'])?'checked':'';?> />-->
						<?php }elseif ( $_user_tab_permission[ $_item ]['mode'] === 'HIDE' ) { ?>
						
						<?php } ?>
					</td>
					<td width="98%" class="master header not-bold" colspan="3" rel="ex-<?php echo $_inner_item['category_id'];?>"><?php echo $_inner_item['category_name'];?><span style="float:right;">+</span></td>
				</tr>
				<!-- ROW FOR SUB TABLE -->
				<tr class="ex-<?php echo $_inner_item['category_id'];?><?php echo ((bool)$_cat_props['expand']===true)?' master':' master';?>">
				<td colspan="4">
				<table id="" class="fixed" width="100%" border="0" cellpadding="0" cellspacing="1">
				<tr class="master">
					<td width="2%" class="sub-header blue"> </td>
					<td width="25%" class="sub-header blue"><?php echo $_cat_props['main_column'];?></td>
					
					<?php foreach( $_cat_props['cols'] as $_col => $_info ){?>
					<td class="sub-header blue" style="width:<?echo floor($_available_width/$_total_cols);?>%"><?php echo $_info['title'];?></td>
					<?php }?>
					
					<?php if( (bool)$_cat_props['desc_field'] ){?>
					<td width="33%" class="sub-header blue"><?php echo string_get_word('Example');?></td>
					<?php }?>
				</tr>
				<!-- SUBCAT -->
				<?php 
					$_last_subcat = $_inner_item['category_name'];
					$_x=0;
					$_y++;
				?>
				<?php }?>
				<? $_class = (++$_x%2)?'even':'odd'?>
				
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
				<tr class="master">
					<td class="center <?php echo $_class;?>" colspan="1">
						<?php if( $_user_tab_permission[ $_item ]['mode'] === 'RO' ){
						echo string_get_word('system_white_space');
						}elseif ( $_user_tab_permission[ $_item ]['mode'] === 'RW' ) { ?>
						<input type="checkbox" name="items[]" id="item-category-<?php echo $_inner_item['item_id'];?>" value="<?php echo $_inner_item['item_id'];?>" class="hide simple select-item item-category-<?php echo $_inner_item['category_id'];?> <?php echo $_enable_pct_calculation;?>" rel="<?php echo $_inner_item['item_id'];?>" <?php echo ($_inner_item['project_item_id'])?'checked':'';?> />
						<?php }elseif ( $_user_tab_permission[ $_item ]['mode'] === 'HIDE' ) { ?>
						
						<?php } ?>
					</td>
					<td class="<?php echo $_class;?>"><?php echo $_inner_item['item_name'];?></td>					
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
						if( $_user_tab_permission[ $_item ]['mode'] === 'RO' )
						{
							$_info['var_type'] = 'read';
						}elseif( $_user_tab_permission[ $_item ]['mode'] === 'HIDE' )
						{
							$_info['var_type'] = 'hide';
						}
						/**/
						$_selector = ' item-'. $_inner_item['item_id'] . ( ($_info['class'])?' '.$_info['class']:'' );
						/*
						* #Open switch to determine object type
						*/
						switch( $_info['var_type'] ){
							case('textbox'):
					?>
					<td class="center <?echo $_class;?>" style="" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>"><input type="text" class="auto text items<?echo $_selector;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>]" rel="<?echo $_inner_item['item_id'];?>" value="<?echo $_item_desc['cols'][$_col]['selected_value'];?>" /></td>
					<?
						break;
						case('text'):
					?>
					<td class="center <?echo $_class;?>" style="" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>"><input type="text" class="auto text items<?echo $_selector;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>]" rel="<?echo $_inner_item['item_id'];?>" value="<?echo $_item_desc['cols'][$_col]['selected_value'];?>" /></td>
					<?
						break;
						case('option'):
					?>
					<td class="center <?echo $_class;?>" style="width:<?echo (50/$_total_cols);?>%" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>"><select id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>]" rel="<?echo $_inner_item['item_id'];?>" class="auto items dropdown<?echo $_selector;?>"><?echo app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'] );?></select></td>
					<?
						break;
						case('option_multiple'):
					?>
					<td class="center <?echo $_class;?>" style="width:<?echo (50/$_total_cols);?>%" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>"><select multiple id="info-<?php echo $_inner_item['item_id'];?>-<?php echo $_col;?>" name="info[<?php echo $_inner_item['item_id'];?>][<?php echo $_col;?>][]" rel="<?echo $_inner_item['item_id'];?>" class="auto items dropdown<?echo $_selector;?>" style="height:100px !important;"><?echo app_get_field_type( $_item_props[$_col]['source'],$_item_desc['cols'][$_col]['selected_value'] );?></select></td>
					<?
						break;
						case('read'):
					?>
					<td class="center <?echo $_class;?>" style="width:<?echo (50/$_total_cols);?>%" colspan="<?php echo ( ($_info['colspan']>0)?$_info['colspan']:1);?>"><?php echo $_item_desc['cols'][$_col]['selected_value'];?></td>
					<?
						break;
						case('hide'):
					?>
					<!-- NONE -->
					<?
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
			</div>
		</div>		
		<!-- END TABS -->		
		</fieldset>
		</form>
	</div>	
	<div class="clear"></div>
	<div class="footer-note" style=""><em>* In case a Vendor, Platform, APN or any other value is not available for you to select or does not exist, feel free to send an email to <?echo config_load('admin_email');?> for the new option to be added.</em></div>
	<div class="clear"></div>	
</div>		
</div>
<div id="completion-div">
	<div style="background-color:#49166D;color:white;font-weight:bold;height:20px;"><?php echo string_get_word('Progress');?></div>
	<div class="clear"></div>  
	<div class="bold"><span id="pct_number" style="font-size:1.4em;"><?php echo $data_project['percentage_completion'] ?></span>%</div>
</div>
<div id="dialog-confirm" title="Clone Project" class="">
	<p>
		<span class="ui-icon ui-icon-alert" style="float:left; margin:0 7px 20px 0;"></span>
		<?php echo sprintf( string_get_word( 'You need at least <strong>%s%%</strong> of completion to submit the Project Charter.' ), (int)config_load('project_pct_submit')  );?>
	</p>
</div>
<!-- FOLLOW UP FORM -->
<div style="display:none">
	<form id="notification_form" method="post" action="">
	  <div style="background-color:#49166D;height:25px;"><h4 style="color:white !important;padding:3px 5px">Follow Up email</h4></div>
		<p id="notification_error">Send a follow up email to the OEM requesting information on the following items:</p>
		<p class="odd" style="padding:10px;">
			<input type="checkbox" /> Chipset Make & Model - Baseband
		</p>
		<p class="odd" style="padding:10px;">
			<input type="checkbox" /> 3GPP Release Support
		</p>
		<p class="odd" style="padding:10px;">
			<input type="checkbox" /> WML 1.3
		</p>
		<p class="odd" style="padding:10px;">
			<input type="checkbox" /> HTML 4.01
		</p>
		<p>
			<input id="send_follow_up_email" type="submit" value="Send" />
		</p>
		<p>
		    <em><?php echo string_get_word('system_white_space');?></em>
		</p>
	</form>
</div>
<!-- FOLLOW UP FORM -->
<script type="text/javascript">
var _min_stage = 8;
var _dialog = null;
$(document).ready(function(){
$(function() {
	/**/
	$("#details").cleditor({
		'width': '400px', 
		'controls': "bold italic underline pastetext"
	});
	/* Date fields */
	$( "#submission_date" ).datepicker({ altFormat: 'yy-mm-dd',altField: '#submission_date',dateFormat: 'yy-mm-dd'});
	$( "#last_revision_date" ).datepicker({ altFormat: 'yy-mm-dd',altField: '#last_revision_date',dateFormat: 'yy-mm-dd'});
	$( "#ta_date" ).datepicker({ altFormat: 'yy-mm-dd',altField: '#ta_date',dateFormat: 'yy-mm-dd'});
	/**/
	var $tabs = $( "#tabs" ).tabs({
		'selected': <?php $_selected_tab=0;echo $_selected_tab;?>,
		show: function(event, ui) 
		{
			
		}
	});	
	$('#tabs').bind('tabsshow', function(event, ui) {
		var _length = $(this).tabs( "length" );
		var _actual = ui.index+1;
		/*Override all buttons!*/
		if( $(ui.tab).attr('rel').split(' ')[1] === 'RO' )
		{
			//$( "button.button-save" ).button( "option", "disabled", true );
			$( "button.button-submit" ).button( "option", "disabled", true );
		}else{		
			$( "button.button-submit" ).button( "option", "disabled", false );
			if( _actual < _length )
			{
				//$( "button.button-save" ).button( "option", "disabled", true );
			}else{
				//$( "button.button-save" ).button( "option", "disabled", false );
			}
		}
		/*Assign selected tab to variable*/
		$('#stage_selected').val( $(ui.tab).attr('rel').split(' ')[0] );
		/* Disable submission if PC is not XX% completed */
		/*if( _min_stage >= <?echo $data_project['workflow'];?> && $( "#pct_total" ).val() < <?php echo (int)config_load('project_pct_submit'); ?> ){
			$( "button.button-submit" ).button( "option", "disabled", true );
			$( "button.button-close" ).button( "option", "disabled", true );
		}*/		
	});		
	/* Hide all rows not defined as master */	
	$("#content-list-wrapper table tr:not(.master)").hide();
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
	/*Save buttons*/	
	$('.button-save').each(function() { 
		$(this).click(function( e ) {
			var _selection=false;
			$('#<?php echo _Q_VAR_TASK;?>').val('save');
			$('#form-create').submit();
			return false;
		});
	});
	/**
	*
	*/
	$(".button-follow-up").fancybox({
		'scrolling'		: 'no',
		'titleShow'		: true,
		'onClosed'		: function() {
				$("#notification_error").hide();
		}
	});
	/**
	* Follow up form
	*/
	$("#notification_form").bind("submit", function() {
		/*if ($("#login_name").val().length < 1 || $("#login_pass").val().length < 1) {
				$("#notification_error").show();
				$.fancybox.resize();
				return false;
		}*/
		$.fancybox.showActivity();
		$.ajax({
			type		: "POST",
			cache	: false,
			dataType: 'json',
			url		: "<?php echo http_get_link( 'charters', array( 'do'=>'follow_up','id'=>(int)$data_project['project_id'] ) );?>",
			data		: $(this).serializeArray(),
			success: function(data) {
				$.fancybox(data.message);
			}
		});

		return false;
});	
	/*Submit buttons*/
	$('.button-submit').each(function() { 
		$(this).click(function( e ) {			
			var _selection=false;
			$('#<?php echo _Q_VAR_TASK;?>').val('submit');
			/**
			* Validate required fields only if no data is in the field and if the field is visible.
			*/
			$(".required").each(function (i,obj) {
				if( ( $(this).val() == '' || $(this).val() == 0 ) && $(this).is(':visible') )
				{
					alert( $(this).attr('alt') );
					$(this).focus();
					/**
					* Init Error Tooltip
					*/
					/*
					$( '#' + $(this).attr('id') ).qtip(
					{			
						content: {
							text: $(this).attr('alt'),
						},
						position: {
							adjust: {
								method: "flip flip",
								x: 5
							},
							my: "left center",
							at: "right center",
							viewport: $(window)
						},
						show: {
							event: ''
						},	
							style: {
							classes: "ui-tooltip-red ui-tooltip-rounded ui-tooltip-shadow"
						}
					});
					$('#' + $(this).attr('id')).qtip('show');*/
					_selection = true;
					return false;
				}
			});
			/**
			* Validate % completion
			*/
			if( parseInt( $('#pct_total').val() ) < <?php echo (int)config_load('project_pct_submit'); ?> 
				&& $('#stage_selected').val() >= 4 )
			{
				_dialog.dialog('open');
				return false;
			}
			
			if( !_selection )
			{			
				$('#form-create').submit();
			}
			return false;
		});
	});
	/*Auto select chekcboxes on text change*/
	$(".stakeholders").each(function (i,obj) {
		/*Blur event*/
		$(this).blur(function( e ) {		
			/*  */
			if ( $(this).val() != '' && !$('#stk_'+$(this).attr('rel') ).is(':checked') ){
				$('#stk_'+$(this).attr('rel') ).attr('checked',true);
			}else{
				//$('.ex-'+$(this).attr('rel')).toggle();
			}
		});
	});
	/*Auto select chekcboxes on text change*/
	$(".items").each(function (i,obj) {
		if( $(this).is("input") ){			
			/*Blur event*/			
			$(this).blur(function( e ) {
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
	<?php if( !$_summary_read_only ){ ?>
	$('#tier').change(function( e ) {
		$("#tabs-summary p").show();
		$("#stakeholders tr").show();
		if( $(this).val() < 1 )
		{
			
		}
		else
		{
			var _selected = $.trim( 't-' + $(this).find("option:selected").text().toLowerCase() );
			$("#tabs-summary p:not(."+_selected+")").hide();
			$("#stakeholders tr:not(."+_selected+")").hide();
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
					if( item.vendor_id == <?php echo (int)$data_project['vendor'];?> )
					{
						options += '<option value="' + item.vendor_id + '" selected>' + item.vendor_name + '</option>';
					}else{
						options += '<option value="' + item.vendor_id + '">' + item.vendor_name + '</option>';
					}					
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
					if( item.app_platform_id == <?php echo (int)$data_project['platform'];?> )
					{
						options += '<option value="' + item.app_platform_id + '" selected>' + item.app_platform_name + '</option>';
					}else{
						options += '<option value="' + item.app_platform_id + '">' + item.app_platform_name + '</option>';
					}					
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
					if( item.id == <?php echo (int)$data_project['project_type'];?> )
					{
						options += '<option value="' + item.id + '" selected>' + item.name + '</option>';
					}else{
						options += '<option value="' + item.id + '">' + item.name + '</option>';
					}
				});	
				$("#project_type").html(options);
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
	<?php }?>
	/**/	
	function setHeader(xhr) {
		xhr.setRequestHeader('X_API_KEY', '<?echo config_load('ws_api_key');?>');
	}
	/* Create couple of buttons (Save and Submit)*/
	$( "button.button-save" ).button({
		icons: {
			primary: "ui-icon-document-b"
		},
		text: 'Save Draft',		
		disabled: <?php echo $_button_init_draft;?>,
		label: '<?php echo string_get_word('Save Draft');?>'
	})
	$( "button.button-submit" ).button({
		icons: {
			primary: "ui-icon-disk"
		},
		text: 'Submit',
		disabled: <?php echo $_button_init_submit;?>,
		label: '<?php echo ( ((int)$data_project['workflow'] === 4 /*Scope Matrix*/)?string_get_word('Submit to TS'):string_get_word('Submit') );?>'
	})	
	$( "button.button-close" ).button({
		icons: {
			primary: "ui-icon-locked "
		},
		text: 'Close Project',
		disabled: false,
		label: '<?php echo string_get_word('Close Project');?>'
	})
	$( "button.button-follow-up" ).button({
		icons: {
			primary: "ui-icon-mail-closed "
		},
		text: 'Follow Up',
		disabled: false,
		label: '<?php echo string_get_word('Follow Up');?>'
	})	
	/*Calculate based on selected items*/
	$(".calculate").each(function (i,obj) {
		/*$(this).click(function( e ) {			
			if( $(this).attr('checked' ) )
			{
				$('#pct_selected').val( parseInt( $('#pct_selected').val() ) + 1 );
			}else{
				$('#pct_selected').val( parseInt( $('#pct_selected').val() ) - 1 );
			}
			$('#pct_number').text( Math.round( ( parseInt( $('#pct_selected').val() ) * 100 ) / parseInt( $('#pct_items').val() ) ) );
			$('#pct_total').val( Math.round( ( parseInt( $('#pct_selected').val() ) * 100 ) / parseInt( $('#pct_items').val() ) ) );
		});*/		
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
			$('#pct_total').val( Math.round( ( parseInt( $('#pct_selected').val() ) * 100 ) / parseInt( $('#pct_items').val() ) ) );		
		});	
	});	
	/**
	* % completion pop up message
	*/				
	_dialog = $( "#dialog-confirm" ).dialog({
		autoOpen: false,
		resizable: false,
		height:150,
		modal: true,
		buttons: {
			"OK": function() {						
				$( this ).dialog( "close" );				
			}
		}
	});
	/*When changing porject type*/
	$('#project_type').change(function( e ) {
		console.debug($(this).val())
		if( $(this).val() < 1 )
		{
			
		}else{			
			console.debug('Is not empty')
			if( $(this).val() == 1 )
			{
				if( $('#p-release_type').is(':visible') ){
					$('#p-release_type').hide();
				}				
				//$("#stakeholders tr.c-project_type").hide();
				
			}else{
				if( $('#p-release_type').not(':visible') ){
					$('#p-release_type').show();
				}
				//$("#stakeholders tr.c-project_type").show();
			}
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
				$('#stk_phone_' + $(this).attr('rel')).text( _phone );
				$('#stk_email_' + $(this).attr('rel')).text( _email );				
			}else{
				$('#stk_phone_' + $(this).attr('rel')).text( '' );
				$('#stk_email_' + $(this).attr('rel')).text( '' );				
			}
		});
	});
	<?php 
	if( (int)$data_project['tier_id']>0 )
	{
	?>
	$('#tier').trigger('change');
	<?php }?>	
	$("#follow_up_form").fancybox({
		'scrolling'		: 'no',
		'titleShow'		: false,
		'onClosed'		: function() {
				$("#login_error").hide();
		}
	});	
});
});
</script>

<?php template_load( 'footer' );?>