<?php
/**
* @version $Id: template.project.php 40 2012-11-13 16:16:37Z t864604 $
* @package Project Charter
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $message,$data_project,$data_tabs,$data_categories_items,$data_categories_selection;
global $data_stakeholders,$data_vendor,$data_msa,$data_nda,$data_project_type,$data_platform,$data_apn,$data_tier;
global $data_cr,$data_device_type,$data_brands,$data_mr_release_type;
global $data_users_stakeholders;
#
template_javascript_load( array( _JS_FILE_CLEDITOR ) );
template_css_load( array( 'jquery.cleditor.css' ),_JS_FILE_CLEDITOR );	
#
template_load( 'header' );	
template_load( 'navigation' );
#Clean up
$data_vendor = null;
$data_platform = null;
$data_project_type = null;
#
$_y=0;
$data_tabs = null;
?>
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="">
	<div class="button">
		<span class="ds">
			<span class="lsbb blue">
				<button class="lsb button-save" name="button-save" id="button-save" type="submit" value="save"><?php echo string_get_word('Save Draft');?> </button>				
			</span>
		</span>
		<span class="ds">
			<span class="lsbb blue">
				<button class="lsb button-submit" name="button-submit" id="button-submit" type="submit" value="submit"><?php echo string_get_word('Submit');?> </button>
			</span>
		</span>
	</div>	
</div>
<div class="clear"></div>
<!-- End Toolbar section -->
<div id="internal-wrapper">
	<h1><?php echo string_get_word('Create a new Project Charter');?></h1>
	<div id="form-wrapper">
		<form action="<?php echo http_get_link('project',array('do'=>'save'));?>" method="post" name="create" id="form-create">
		<?php echo html_input_hiddens( array(_Q_VAR_TASK=>'') );?>
		<fieldset class="regular">
		<?php  if($message){ ?>
			<div class="error"><?php echo $message;?></div>
		<?php }?>
		<!-- TABS -->
		<div id="tabs">			
			<div id="content-list-wrapper">
			<ul>
				<li><a href="#tabs-summary"><?php echo string_get_word('Summary');?></a></li>
			</ul>
			<div id="tabs-summary">
				<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
					<label for="tier"><?php echo string_get_word('Tier');?><em>*</em></label><br />
					<select id="tier" name="tier" class="small dropdown required style-dd" alt="<?php echo string_get_word('Select a tier from the list');?>" >
						<option value="0"><?php echo string_get_word('Select from the list');?></option>
						<?foreach( $data_tier as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['tier'])?'selected':'' );?>><?echo $_data['tier_name'];?><?php echo string_get_word('system_white_space');?></option>
						<?}?>
					</select>
					<span class="info" style=""><em></em></span>
				</p>
				<!--<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
					<label for="project_name"><?php echo string_get_word('Project Name');?><em>*</em></label><br />
					<input class="required small" type="text" name="project_name" value="<?php echo $data_project['project_name'];?>" id="project_name" alt="<?php echo string_get_word('Please type the Project Name');?>" />				
				</p>-->
				<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
					<label for="vendor"><?php echo string_get_word('Select a Vendor');?><em>*</em></label><br />
					<select id="vendor" name="vendor" class="small dropdown required style-dd" alt="<?php echo string_get_word('Select a vendor from the list');?>" >
						<option value="0"><?php echo string_get_word('Select from the list');?></option>
						<?foreach( $data_vendor as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['vendor'])?'selected':'' );?>><?echo $_data['vendor_name'];?><?php echo string_get_word('system_white_space');?></option>
						<?}?>
					</select>
					<span class="info" style=""><em></em></span>
				</p>
				<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn">
					<label for="model_name"><?php echo string_get_word('Model Name / Number');?><em>*</em></label><br />
					<input class="required small" type="text" name="model_name" value="<?php echo $data_project['model_name'];?>" id="model_name" alt="<?php echo string_get_word('Please type the Model Name');?>" />				
				</p>
				<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
					<label for="oem_codename"><?php echo string_get_word('Project Name');?><em>*</em></label><br />
					<input class="required small" type="text" name="oem_codename" value="<?php echo $data_project['oem_codename'];?>" id="oem_codename" alt="<?php echo string_get_word('Please type your OEM Codename');?>" />				
				</p>
				<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
					<label for="msa"><?php echo string_get_word('MSA Signed');?><em>*</em></label><br />
					<select id="msa" name="msa" class="small dropdown required style-dd" alt="<?php echo string_get_word('Select an option from the list (MSA Signed)');?>" >
						<option value=""><?php echo string_get_word('Select from the list');?></option>
						<?foreach( $data_msa as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['msa'])?'selected':'' );?>><?echo $_data['data_name'];?><?php echo string_get_word('system_white_space');?></option>
						<?}?>
					</select>
					<span class="info" style=""><em></em></span>
				</p>
				<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
					<label for="nda"><?php echo string_get_word('NDA Signed');?><em>*</em></label><br />
					<select id="nda" name="nda" class="small dropdown required style-dd" alt="<?php echo string_get_word('Select an option from the list (NDA Signed)');?>" >
						<option value=""><?php echo string_get_word('Select from the list');?></option>
						<?foreach( $data_nda as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['nda'])?'selected':'' );?>><?echo $_data['data_name'];?><?php echo string_get_word('system_white_space');?></option>
						<?}?>
					</select>
					<span class="info" style=""><em></em></span>
				</p>
				<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
					<label for="project_type"><?php echo string_get_word('Type of Project');?><em>*</em></label><br />
					<select id="project_type" name="project_type" class="small dropdown required style-dd" alt="<?php echo string_get_word('Select a Project Type');?>" >
						<option value="0"><?php echo string_get_word('Select from the list');?></option>
						<?foreach( $data_project_type as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['project_type'])?'selected':'' );?>><?echo $_data['project_type_name'];?><?php echo string_get_word('system_white_space');?></option>
						<?}?>
					</select>
					<span class="info" style=""><em></em></span>
				</p>
				<p class="t-full-do t-pt-do">
					<label for="device_type"><?php echo string_get_word('Device Type');?><em>*</em></label><br />
					<select id="device_type" name="device_type" class="small dropdown required style-dd" alt="<?php echo string_get_word('Select a Device Type');?>" >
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
				<div style="position:absolute;left:220px;top:62px;" id="pr-second-column">
					<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
						<label for="platform"><?php echo string_get_word('Platform');?><em>*</em></label><br />
						<select id="platform" name="platform" class="small-medium dropdown required style-dd" alt="<?php echo string_get_word('Select a Platform');?>">
							<option value="0"><?php echo string_get_word('Select from the list');?></option>
							<?foreach( $data_platform as $_id=>$_data ){?>
							<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['platform'])?'selected':'' );?>><?echo $_data['app_platform_name'];?><?php echo string_get_word('system_white_space');?></option>
							<?}?>
						</select>
						<span class="info" style=""><em></em></span>
					</p>
					<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn">
						<label for="apn"><?php echo string_get_word('APN');?><em>*</em></label><br />
						<select id="apn" name="apn" class="small-medium dropdown required style-dd" alt="<?php echo string_get_word('Select an APN');?>" >
							<option value="0"><?php echo string_get_word('Select from the list');?></option>
							<?foreach( $data_apn as $_id=>$_data ){?>
							<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['apn'])?'selected':'' );?>><?echo $_data['apn_name'];?><?php echo string_get_word('system_white_space');?></option>
							<?}?>
						</select>
						<span class="info" style=""><em></em></span>
					</p>
					<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
						<label for="ta_date"><?php echo string_get_word('Expected TA Date');?><em>*</em></label><br />
						<input class="required small-medium" type="text" name="ta_date" value="<?php echo $data_project['ta_date'];?>" id="ta_date" alt="<?php echo string_get_word('Set the expected TA date');?>" />				
					</p>
					<p class="t-full-do t-pt-do">
						<label for="certification_reuse"><?php echo string_get_word('Certification Reuse');?><em>*</em></label><br />
						<select id="certification_reuse" name="certification_reuse" class="small-medium dropdown required style-dd" alt="<?php echo string_get_word('Select Certification Reuse option');?>" >
							<option value="0"><?php echo string_get_word('Select from the list');?></option>	
							<?foreach( $data_cr as $_id=>$_data ){?>
							<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['certification_reuse'])?'selected':'' );?>><?echo $_data;?><?php echo string_get_word('system_white_space');?></option>
							<?}?>							
						</select>
						<span class="info" style=""><em></em></span>
					</p>
					<p class="t-full t-full-do t-pt-vas t-pt-do t-sfn t-sim">
						<label for="brand"><?php echo string_get_word('Brand');?><em>*</em></label><br />
						<select id="brand" name="brand" class="small-medium dropdown required style-dd" alt="<?php echo string_get_word('Select a Brand');?>" >
							<option value="0"><?php echo string_get_word('Select from the list');?></option>	
							<?foreach( $data_brands as $_id=>$_data ){?>
							<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['brand'])?'selected':'' );?>><?echo $_data;?><?php echo string_get_word('system_white_space');?></option>
							<?}?>							
						</select>
						<span class="info" style=""><em></em></span>
					</p>
					<p class="t-pt-vas t-pt-do t-sfn" id="p-release_type">
						<label for="release_type"><?php echo string_get_word('Maintenance Release Type');?><em>*</em></label><br />
						<select id="release_type" name="release_type" class="small-medium dropdown required style-dd" alt="<?php echo string_get_word('Select Maintenance Release Type');?>" >
							<option value="0"><?php echo string_get_word('Select from the list');?></option>
							<?foreach( $data_mr_release_type as $_id=>$_data ){?>
							<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_project['release_type'])?'selected':'' );?>><?echo $_data;?><?php echo string_get_word('system_white_space');?></option>
							<?}?>
						</select>
						<span class="info" style=""><em></em></span>
					</p>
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
						<td class="<?echo $_class?> first"><?echo $_item['label_name'];?><em style="color:red;"><?php echo ($_required)?' *':'';?></em></td>
						<td class="center cell-center <?echo $_class?>">
							<select id="stk_name_<?echo $_item['label_id'];?>" name="stk_name_<?echo $_item['label_id'];?>" class="smaller dropdown style-dd<?php echo ($_required)?' required ':' ';?>stakeholders" alt="<?php echo string_get_word('Select ' . $_item['label_name'] . ' from the list');?>" rel="<?echo $_item['label_id'];?>">
								<option value="0"><?php echo string_get_word('Select from the list');?></option>
								<?foreach( $data_users_stakeholders[ $_id ] as $_stakeholder_id => $_stakeholder ){?>
								<option value="<?php echo $_stakeholder['user_id'];?>" <?echo ( ($_stakeholder_id-none==$data_project['stakeholder'][ $_stakeholder['user_id'] ])?'':'' );?> rel="<?echo numbers_phone_format( $_stakeholder['phone'] );?>|<?echo $_stakeholder['email'];?>"><?echo $_stakeholder['firstname'];?> <?echo $_stakeholder['lastname'];?><?php echo string_get_word('system_white_space');?></option>
								<?}?>
							</select>							
						</td>
						<td class="center cell-center <?echo $_class?>" id="stk_phone_<?echo $_item['label_id'];?>"><?php echo string_get_word('system_white_space');?></td>
						<td class="center cell-center <?echo $_class?>" id="stk_email_<?echo $_item['label_id'];?>"><?php echo string_get_word('system_white_space');?></td>
					</tr>
					<?/*End each stakeholder*/}?>
					</tbody>
				</table>
				</div>
				<!-- End Third column -->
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
<?php
template_load( 'footer' );
?>
<script type="text/javascript">
$(document).ready(function(){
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
	$( "#tabs" ).tabs({
		'selected':0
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
			/**/
			if( !_selection )
			{			
				$('#form-create').submit();
			}
			return false;
		});
	});
	/*Auto select chekcboxes on text change*/
	$(".items").each(function (i,obj) {
		if( $(this).is("input") ){			
			/*Blur event*/			
			$(this).blur(function( e ) {
				if ( $(this).val() != '' && !$('#item-category-'+$(this).attr('rel') ).is(':checked') ){
					$('#item-category-'+$(this).attr('rel') ).attr('checked',true);
				}else{
					//$('.ex-'+$(this).attr('rel')).toggle();
				}
			});
		}else if( $(this).get(0).tagName == 'SELECT' ){
			$(this).change(function( e ) {
				if ( $(this).val() != '' && !$('#item-category-'+$(this).attr('rel') ).is(':checked') ){
					$('#item-category-'+$(this).attr('rel') ).attr('checked',true);
				}else{
					//$('.ex-'+$(this).attr('rel')).toggle();
				}
			});
		}
	});
	/*When changing a tier we show/hide fields*/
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
	/*When changing porject type*/
	$('#project_type').change(function( e ) {
		if( $(this).val() < 1 )
		{
			
		}else{			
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
	*
	*/
	$(".category-add").each(function (i,obj) {
		$(this).button();	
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
	/**/	
	function setHeader(xhr) {
		xhr.setRequestHeader('X_API_KEY', '<?echo config_load('ws_api_key');?>');
	}
	<?php 
	if( (int)$data_project['tier']>0 )
	{
	?>
	$('#tier').trigger('change');
	<?php }?>	
});
</script>