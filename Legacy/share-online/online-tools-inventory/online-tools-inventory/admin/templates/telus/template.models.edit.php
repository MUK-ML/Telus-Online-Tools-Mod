<?php
/**
* @version $Id: template.models.edit.php 40 2011-10-18 18:20:37Z x124246 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $data_model,$data_models,$data_vendors,$data_tech,$data_types,$data_carriers,$data_releases;
template_load( 'header' );
template_load( 'navigation' );
#
$_searchable_options = false;
$_extra_url = http_set_query_string($hiddens,array('do','module'));
?>
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="">
	<div class="button" style="">
		<h2><a class="purple back" href="#"><span class="separator"><?php echo string_get_word('Models');?></span></a> <?php echo string_get_word('Edit multiple models');?></h2>
	</div>
</div>
<!-- End Toolbar section -->
<div id="internal-wrapper">
	<h1><?php echo string_get_word('');?></h1>
	<div id="form-wrapper">
		<?php  if($message){ ?>
			<div class="error"><?php echo $message;?></div>
		<?php }?>
		<form name="myform" id="myform" action="index.php" method="post" autocomplete="off" />
		<?php echo html_input_hiddens($hiddens);?>
		<input type='hidden' name='token' value='<?php echo $_SESSION['csrf_token'];?>' />
		<div id="tab"><span><?php echo string_get_word('Model information');?></span></div>
		<fieldset class="regular">
			<p>
				<label for="tech_id"><?php echo string_get_word('Technology Type');?><em></em></label><br />
				<select id="tech_id" name="tech_id" class="dropdown" alt="<?php echo string_get_word('Select a technology type from the list');?>" >
					<option value="" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_tech as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_model['tech_id'])?'selected':'' );?>><?php echo $_data['tech_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="type_id"><?php echo string_get_word('Unit Type');?><em></em></label><br />
				<select id="type_id" name="type_id" class="dropdown" alt="<?php echo string_get_word('Select an unit type from the list');?>" >
					<option value="" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_types as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_model['type_id'])?'selected':'' );?>><?php echo $_data['type_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="vendor_id"><?php echo string_get_word('Vendor');?><em></em></label><br />
				<select id="vendor_id" name="vendor_id" class="dropdown" alt="<?php echo string_get_word('Select a vendor from the list');?>" >
					<option value="" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_vendors as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_model['vendor_id'])?'selected':'' );?>><?php echo $_data['vendor_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="release_id"><?php echo string_get_word('Release');?><em></em></label><br />
				<select id="release_id" name="release_id" class="dropdown" alt="<?php echo string_get_word('Select a reelase from the list');?>" >
					<option value="" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_releases as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_model['release_id'])?'selected':'' );?>><?php echo $_data['release_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="carrier_id"><?php echo string_get_word('Carrier');?><em></em></label><br />
				<select id="carrier_id" name="carrier_id" class="dropdown" alt="<?php echo string_get_word('Select a carrier from the list');?>" >
					<option value="" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_carriers as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_model['carrier_id'])?'selected':'' );?>><?php echo $_data['carrier_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<!-- MODELS LIST -->
			<span class="bold <?php echo $_class_hide;?>" style="left:460px;position:absolute;top:15px;"><?php echo string_get_word('Asset # list');?></span>
			<span class="pointer <?php echo $_class_hide;?>" id="list-clear" style="left:685px;position:absolute;top:14px;"><?php echo string_get_word('[ Clear list ]');?></span>
			<span class="pointer <?php echo $_class_hide;?>" id="list-clear" style="left:575px;position:absolute;top:15px;"><span id="asset-counter">0</span> <?php echo string_get_word(' models');?></span>
			<!-- DYNAMIC MODEL LIST -->
			<div id="asset_list" class="" style="left:460px !important;">
				<ul >
					<?php foreach( $data_models as $_key => $_model ){?>
					<li>
						<span class="list-item"><?php echo $_model['model_id'];?></span>
						<span class="list-item-desc"><?php echo $_model['modelname'];?></span>
						<span class="list-item-desc"><?php echo $_model['release_name'];?></span>
						<span class="list-item-desc"><?php echo $_model['carrier_name'];?></span>
						<span class="list-item-delete">x</span>
					</li>				
					<?php } # ENDS for each model ?>
				</ul>
			</div>
			<!-- MODELS LIST -->
			<div class="button">
				<span class="ds">
					<span class="lsbb">
					<button type="button" class="lsb" onclick="handleAssetFormValidation()"><?php echo string_get_word('Save');?></button>
					</span>
				</span>
				<span class="ds">
					<span class="lsbb">
						<a href="<?php echo http_get_link('models',array('do'=>'main'),$_extra_url);?>" class="lsb button-cancel" id=""><?php echo string_get_word('Cancel');?></a>
					</span>
				</span>
			</div>
		</fieldset>
		</form>
		<div><hr class="clear"/></div>
		<div id="information">
			<p align="justify">
				
			</p>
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
<script src="/inventory/admin/templates/telus/javascript/validations/editModelsValidator.js"></script>
<script src="/inventory/templates/telus/javascript/modal.js"></script>
<script>
	function handleAssetFormValidation() {
		const {isValid, errors} = window.EditModelsValidator.validate();

		// Get all the list of assets
		const listItems = document.querySelectorAll('.list-item');
		const assetsList = document.getElementById('assets_list');
		listItems.forEach((item) => {
			assetsList.value += item.textContent + "|";
		});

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
		document.getElementById('myform').submit();
	}

</script>
<script type="text/javascript">
(function($) {	
	window.addEvent('domready', function(){
		/**/
		(function($) {		
			$('#random').click(function( e ) {
				e.preventDefault();
				$('#newpass').val( RandomString(8) );
			});
			/**/
			$('#myform').submit(function() {
				/*Each required field*/
				$(".required").each(function (i,obj) {
					if( $(this).val() == '' ){						
						AlertMessage( $(this).attr('alt') );
						$(this).focus();						
						_error = true;
						return false;
					}
				});
				/* Get all the list of models */
				$('.list-item').each(function (i,obj) {
					$('#assets_list').val( $('#assets_list').val() + $(this).text() + "|" );
				});
				if( !_error ){
					if ( $('#assets_list').val() == '' ){
						AlertMessage( 'Please add at least one Model' );
						_error = true;
					}
				}	
				/**/
				if( _error ) return false;				
				return false;
			});
			/* Delete icons */
			$('.list-item-delete').each(function (i,obj) {
				$(this).click(function (e) {					
					$(this).parent('li').remove();
					$('#asset-counter').text($('.list-item').length);					
				});
			});
			/* Clear list */
			$('#list-clear').click(function (e) {
				$('.list-item-delete').each(function (i,obj) {
					$(this).trigger('click');
				});
			});
			$('#asset-counter').text($('.list-item').length);
			/**/
			<?php if ( $_searchable_options ){ ?>
			$("#vendor_id").searchable();
			<?php } ?>
		})(jQuery);
	});
})(document.id);
</script>