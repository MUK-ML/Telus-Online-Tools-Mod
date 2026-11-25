<?php
/**
* @version $Id: template.index.php 48 2013-08-12 14:54:06Z x119808 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $message,$data_search,$data_assets,$data_user,$data_vendors,$data_tech,$data_types,$data_carriers,$data_releases,$data_models;
global $data_due_devices;
template_load( 'header' );	
template_load( 'navigation' );
#
$_searchable_options = false;
?>
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="">
	<div class="button" style="">
		<h2><a class="purple back" href="#"><span class="separator"><?php echo string_get_word('Sign Out Form');?></span></a></h2>
	</div>
</div>
<!-- End Toolbar section -->
<div id="internal-wrapper-centered">
	<h1><?php echo string_get_word('');?></h1>
	<div id="form-wrapper">
		<?php  if($message){ ?>
			<div class="error"><?php echo $message;?></div>
		<?php }?>
		<form name="myform" id="myform" action="index.php" method="post" autocomplete="off" />
		<?php echo html_input_hiddens($hiddens);?>
		<input type='hidden' name='token' value='<?php echo $_SESSION['csrf_token'];?>' />
		<div id="tab"><span><?php echo string_get_word('Sign Out information');?></span></div>
		<fieldset class="regular">
			<p>				
				<label for="employee"><?php echo string_get_word('Employee');?><em></em></label><br />
				<input class="required medium" type="text" name="employee" value="<?php echo $data_user['fullname'];?>" id="employee" alt="<?php echo string_get_word('');?>" disabled />				
			</p>
			<p>
				<label for="vendor_id"><?php echo string_get_word('Vendor');?><em></em></label><br />
				<select id="vendor_id" name="vendor_id" class="dropdown medium chain clean reset" alt="<?php echo string_get_word('Select vendor from the list');?>" >
					<option value="0" selected><?php echo string_get_word('Vendor');?></option>
					<?php foreach( $data_vendors as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['vendor_id'])?'selected':'' );?>><?php echo $_data['vendor_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="tech_id"><?php echo string_get_word('Technology');?><em></em></label><br />
				<select id="tech_id" name="tech_id" class="dropdown medium chain clean reset" alt="<?php echo string_get_word('Select technology from the list');?>" >
					<option value="0" selected><?php echo string_get_word('Technology');?></option>
					<?php foreach( $data_tech as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['tech_id'])?'selected':'' );?>><?php echo $_data['tech_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="type_id"><?php echo string_get_word('Unit Type');?><em></em></label><br />
				<select id="type_id" name="type_id" class="dropdown medium chain clean reset" alt="<?php echo string_get_word('Select from the list');?>" >
					<option value="0" selected><?php echo string_get_word('Unit Type');?></option>
					<?php foreach( $data_types as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['type_id'])?'selected':'' );?>><?php echo $_data['type_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="carrier_id"><?php echo string_get_word('Carrier');?><em></em></label><br />
				<select id="carrier_id" name="carrier_id" class="dropdown medium chain clean reset" alt="<?php echo string_get_word('Select carrier from the list');?>" >
					<option value="0" selected><?php echo string_get_word('Carrier');?></option>
					<?php foreach( $data_carriers as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['carrier_id'])?'selected':'' );?>><?php echo $_data['carrier_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="release_id"><?php echo string_get_word('Release');?><em></em></label><br />
				<select id="release_id" name="release_id" class="dropdown medium chain clean reset" alt="<?php echo string_get_word('Select release from the list');?>" >
					<option value="0" selected><?php echo string_get_word('Release');?></option>
					<?php foreach( $data_releases as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['release_id'])?'selected':'' );?>><?php echo $_data['release_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="model_id"><?php echo string_get_word('Models');?><em>*</em></label><br />
				<select id="model_id" name="model_id" class="dropdown medium chain_software_release clean" alt="<?php echo string_get_word('Select model from the list');?>" >
					<option value="0" selected><?php echo string_get_word('Models');?></option>
					<?php foreach( $data_models as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['model_id'])?'selected':'' );?>><?php echo $_data['modelname'];?> - <?php echo $_data['release_name'];?> - <?php echo string_default_word($_data['codename']);?> - <?php echo string_default_word($_data['commercial_name']);?></option>
					<?php }?>
				</select>
				<!--<span class="icon" style=""><img id="model_search" class="pointer" title="" alt="" src="<?php echo html_get_template_image('binocular.png');?>" width="16" height="16" /></span>-->
			</p>
			<p>
				<label for="software_release"><?php echo string_get_word('Software Release');?><em></em></label><br />
				<select id="software_release" name="software_release" class="dropdown medium clean" alt="<?php echo string_get_word('Select software release from the list');?>" >
					<option value="0" selected><?php echo string_get_word('Software Release');?></option>
					<?php foreach( $data_software_release as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['software_release'])?'selected':'' );?>><?php echo $_data['software_release'];?></option>
					<?php }?>
				</select>
				<!--<span class="icon" style=""><img id="model_search" class="pointer" title="" alt="" src="<?php echo html_get_template_image('binocular.png');?>" width="16" height="16" /></span>-->
			</p>
			<p>				
				<label for="qt"><?php echo string_get_word('Quantity');?><em>*</em></label><br />
				<input class="medium clean" type="number" min="1" name="qt" value="<?php echo $data_search['qt'];?>" id="qt" alt="<?php echo string_get_word('');?>" maxlength="2" />				
			</p>
			<p>	
			<div class="button">
				<span class="ds">
					<span class="lsbb">
						<input class="lsb" class="add" name="add" id="add" type="button" value="<?php echo string_get_word('Add Device');?>" />
					</span>
				</span>	
				<span class="ds" style="">
					<span class="lsbb">
						<input type="reset" class="lsb" value="<?php echo string_get_word('Reset');?>" name="button-reset" id="button-reset">
					</span>
				</span>			
			</div>	
			</p>
			<div><hr class="clear"/></div>
			<p align="justify">
			Please note that in signing out the handset(s) above, you are subject to the conditions of any and all TELUS confidentiality agreements you have signed.
			Also, you confirm that you have read, understood, and will follow all the policies regarding inventory.
			</p>
			<p align="justify">
			(see <a href="signout.html" target="_blank">Polices & Procedures</a> )
			</p>
			<p align="justify">
			<span style="font-weight:medium;color:#990000;">Any device that is recalled by the Project Prime or Inventory Control Administrator <span class="bold underline red">MUST</span> be returned within 2 days. </span>			
			</p>
			
				<div><hr class="clear"/></div>
			<p><?php echo string_get_word('system_white_space');?></p>
			<p><?php echo string_get_word('system_white_space');?></p>
			<span class="" style="left:340px;position:absolute;top:317px;">
			<p>
				<label for="date_expected_return"><?php echo string_get_word('Expected Return');?><em>*</em></label><br />
				<input class="required medium" type="date" name="date_expected_return" value="<?php echo $data_search['date_expected_return'];?>" id="date_expected_return" alt="<?php echo string_get_word('Please type an expected return date');?>" />				
			</p>
			<p>
				<label for="business_case"><?php echo string_get_word('Business Case');?><em>*</em></label><br />
				<input class="required medium" type="text" name="business_case" value="<?php echo $data_search['business_case'];?>" id="business_case" alt="<?php echo string_get_word('Please type a business case');?>" maxlength="255" />				
			</p>
			<p>
				<label for="comments"><?php echo string_get_word('Comments');?><em></em></label><br />
				<input class="medium" type="text" name="comments" value="<?php echo $data_search['comments'];?>" id="comments" alt="<?php echo string_get_word('Please type a comment');?>" maxlength="255" />				
			</p>
			<p>	
			<div class="button">
				<span class="ds">
					<span class="lsbb">
						<button class="lsb" type="button" onclick="handleRequestSubmit()"><?php echo string_get_word('Submit');?></button>
					</span>
				</span>
			</div>
			</p>	
			</span>
			<!-- DYNAMIC ASSET LIST -->
			<span class="bold purple" style="left:340px;position:absolute;top:15px;"><?php echo string_get_word('Request List');?></span>
			<div id="asset_list" class="small" style="height:275px !important;">				
				<ul >
					<?php foreach( $data_assets as $_key => $_asset ){?>
					<li><span class="list-item"><?php echo $_asset['asset_number'];?></span><span class="list-item-desc"><?php echo $_asset['modelname'];?></span><span class="list-item-delete">x</span></li>				
					<?php } # ENDS for each asset ?>
				</ul>
			</div>			
			<!--
			<span class="" style="left:700px;position:absolute;top:25px;">
				<p>
					<span class="bold purple" style="left:15px;position:absolute;top:-20px;"><?php echo string_get_word('Due Devices');?></span>
					<div class="box3" style="overflow:hidden;height:500px;width:450px;margin:0px 0 0 15px;">
						<div class="boxTop3"></div>
						<div class="boxBody3" id="boxBody3">
							<ul id="device">
								<?php foreach( $data_due_devices as $_id => $_item ){ ?>
								<li class="text"><?php echo $_item['asset_number'];?> <span class="date" style=""><?php echo $_item['date_expected_return'];?></span></li>
								<?php }?>
							</ul>
						</div>
						<div class="boxBot3">
						<div></div>
						</div>	
					</div>
				</p>			
			</span>
			-->
			<!-- END DYNAMIC ASSET LIST -->
		</fieldset>
		</form>
		<div><hr class="clear"/></div>
		<div id="information">
			<p align="justify"></p>
		</div>	
	</div>		
</div>		
</div>
<!--MODAL-->
<div class="modal-backdrop" id="modalBackdrop"></div>
    <div class="modal" id="customModal">
			<div class="modal-header">
					<h5>Form Validation</h5>
					<button class="close-btn" onclick="closeModal()">×</button>
			</div>
			<div class="modal-body" id="modal-body">
					This is a custom message inside the modal.
			</div>
			<div class="modal-footer">
					<button class="close-btn" onclick="closeModal()">Close</button>
			</div>
		</div>
		<!--MODAL END-->
<?php
template_load( 'footer' );
?>
<script src="/inventory/templates/telus/javascript/validations/signoutFormValidation.js"></script>
<script src="/inventory/templates/telus/javascript/validations/signoutRequestFormValidation.js"></script>
<script src="/inventory/templates/telus/javascript/modal.js"></script>
<script type="text/javascript">
	function handleRequestSubmit(){
		const { isValid, errors } = window.SignoutRequestFormValidator.validate();

		if(!isValid) {
			const errorHtml = `
				<ol>
					${errors.map((error) => `<li>${error}</li>`).join('')}
				</ol>
			`;
			document.getElementById('modal-body').innerHTML = errorHtml;
			openModal();
			return false;
		}

		// Get all .list-id elements and append their text to #assets_list
		document.querySelectorAll('.list-id').forEach(function(obj) {
			const assetsList = document.getElementById('assets_list');
			assetsList.value += obj.textContent + "|";
		});

		// Get all .list-sw elements and append their text to #assets_sw
		document.querySelectorAll('.list-sw').forEach(function(obj) {
			const assetsSw = document.getElementById('assets_sw');
			assetsSw.value += obj.textContent + "|";
		});

		// Get all .list-item elements and append their text to #assets_qts
		document.querySelectorAll('.list-item').forEach(function(obj) {
			const assetsQts = document.getElementById('assets_qts');
			assetsQts.value += obj.textContent + "|";
		});

		document.getElementById('myform').submit();
	}
(function($) {	
	

	window.addEvent('domready', function(){		
		var _error = false;
		var _models_list = [<?php echo json_encode($data_models_list);?>];	
		/**/
		(function($) {
			$("#add").click(function(event) {
				event.preventDefault();
				var _my_id = $('#model_id').val();

				const { isValid, errors } = window.SignoutFormValidator.validate();

				if(!isValid) {
					const errorHtml = `
						<ol>
							${errors.map((error) => `<li>${error}</li>`).join('')}
						</ol>
					`;
					$('#modal-body').html(errorHtml);
					openModal();
					return;
				}

				/* Retrieve model info */
				$.post( 'index.php',{ 'module':'index','do':'model-info','model_id':_my_id,'ajax':'true' } , 
					function( data ){
						/* Validate quantity field */
						if( $('#qt').val() == '' ){
							AlertMessage('You must specify the quantity');
							$('#qt').focus()
							return false;
						}
						/* Check model selection */
						if( $('#model_id').val() < 1 ){
							AlertMessage('Select a model from the list');
							$('#qt').focus()
							return false;
						}
						if( !data.status ){
							AlertMessage(data.message);
							return false;
						}else{
							/**/
							if( _my_id != '' ){
								var _html_string = '';
								_html_string += '<li>';
								_html_string += '<span class="list-id" style="display:none;">'+ $('#model_id').val() +'</span>';
								_html_string += '<span class="list-sw" style="display:none;">'+ $('#software_release').val() +'</span>';
								_html_string += '<span class="list-item">'+ $('#qt').val() +'</span>';
								_html_string += '<span class="list-item-desc">'+data.modelname+'</span>';
								_html_string += '<span class="list-item-delete">x</span>';
								_html_string += '</li>';							
								$('#asset_list ul').prepend(_html_string);
							}
							/* Delete icons */
							$('.list-item-delete').each(function (i,obj) {
								$(this).click(function (e) {
									$(this).parent('li').remove();
								});
							});
							/* Clean up data */
							$(".clean").each(function (i,obj) { $(this).val(''); })
						}
					}, "json"
				)
				//$(this).val('');				
			});
			/*Keypress on quantity field*/
			$("#qt").keypress(function(event) {
				if ( event.key === 'Enter' ) {
					event.preventDefault();
					$('#add').trigger('click');
				};
			});
			/* Delete icons */
			$('.list-item-delete').each(function (i,obj) {
				$(this).click(function (e) {
					$(this).parent('li').remove();
				});
			});
		/* Chaining dropdowns for models */
		$('.chain').each(function() { 
			$(this).change(function( e ) {
				/*Define variables*/
				var _vendor = $('#vendor_id').val();
				var _tech = $('#tech_id').val();
				var _type = $('#type_id').val();
				var _carrier = $('#carrier_id').val();
				var _release = $('#release_id').val();
				/**/
				var el = $('#model_id');
				el.get(0).options.length = 0;
				el.get(0).options[0] = new Option("<?php echo string_get_word('Models');?> ", "0"); 				
				var bodyContent = $.ajax({
					url: "index.php",
					global: false,
					type: "POST",
					data: {
						'module':'index'
						,'do':'search-dropdowns'
						,'vendor_id':_vendor
						,'tech_id':_tech
						,'type_id':_type
						,'carrier_id':_carrier
						,'release_id':_release
						,'ajax':'true' 
					},
					dataType: "json",
					async:false,
					success: function(msg){
						$.each( msg.models ? JSON.parse(msg.models) : {} , function( index,cat ) {
							el.get(0).options[el.get(0).options.length] = new Option(cat, index);
						});						
					}
				});	
			});			
		});
		/* Chaining dropdowns for software release */
		$('.chain_software_release').each(function() { 
			$(this).change(function( e ) {
				/*Define variables*/
				var _model_id = $('#model_id').val();
				/**/
				var el = $('#software_release');
				el.get(0).options.length = 0;
				el.get(0).options[0] = new Option("<?php echo string_get_word('Software Release');?> ", ""); 				
				var bodyContent = $.ajax({
					url: "index.php",
					global: false,
					type: "POST",
					data: {
						'module':'index'
						,'do':'search-dropdowns-software-release'
						,'model_id':_model_id
						,'ajax':'true' 
					},
					dataType: "json",
					async:false,
					success: function(msg){
						$.each( msg.software_release ? JSON.parse(msg.software_release) : {} , function( index,cat ) {
							el.get(0).options[el.get(0).options.length] = new Option(cat, index);
						});						
					}
				});	
			});			
		});
		/*Reset form*/
		$('#button-reset').click(function( e ) {
			e.preventDefault();
			$('#myform').find('select').val('0');
			$('#myform').find('input[type=text]:enabled:not([readonly]), input[type=number]:enabled:not([readonly]), input[type=date]:enabled:not([readonly])').val('');
			$('#myform').find('input[type=checkbox]:enabled, input[type=radio]:enabled').prop('checked', false);
			// trigger chain so dependent dropdowns repopulate correctly
			$('#vendor_id').trigger('change');
			return true;
		});
		})(jQuery);
	});
})(document.id);
</script>