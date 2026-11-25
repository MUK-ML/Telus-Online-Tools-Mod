<?php
/**
* @version $Id: template.assets.add.php 27 2011-09-27 20:31:28Z x124246 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $message,$data_asset,$data_vendors,$data_tech,$data_types,$data_carriers,$data_releases,$data_models,$data_models_list,$data_inventory,$data_status;
template_load( 'header' );	
template_load( 'navigation' );
#
$_searchable_options = false;
$_class_hide = ( http_get_var(_Q_VAR_ACTION)==_Q_ACT_EDIT || http_get_var(_Q_VAR_ACTION)==_Q_ACT_MOD )?'hide':'';
$_extra_url = http_set_query_string($hiddens,array('do','module'));
?>
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="">
	<div class="button" style="">
		<h2><a class="purple back" href="#"><span class="separator"><?php echo string_get_word('Assets');?></span></a>
		<?php if ( http_get_var(_Q_VAR_ACTION)==_Q_ACT_EDIT || http_get_var(_Q_VAR_ACTION)==_Q_ACT_MOD ){?>
		<?php echo string_get_word('Editing Asset(s)')?></h2>
		<?php }else{?>		
		<?php echo string_get_word('Add a new asset');?>
		<?php }?>
		 </h2>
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
		<div id="tab"><span><?php echo string_get_word('Asset information');?></span></div>
		<fieldset class="regular">
			<p>				
				<label for="asset_number"><?php echo string_get_word('Asset #');?><em></em></label><br />
				<input class="" type="text" name="asset_number" value="<?php echo $data_asset['asset_number'];?>" id="asset_number" alt="<?php echo string_get_word('Please type the Asset #');?>" maxlength="20" />				
			</p>
			<p style="font-size: 13px; padding: 0 20px; color:rgb(181, 105, 18); " class="<?php echo $_class_hide;?>">After you add the asset # press enter to add it to the list</p>
			<p>
				<label for="vendor_id"><?php echo string_get_word('Vendor');?><em></em></label><br />
				<select id="vendor_id" name="vendor_id" class="dropdown chain clean reset" alt="<?php echo string_get_word('Select a vendor from the list');?>" >
					<option value="" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_vendors as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_asset['vendor_id'])?'selected':'' );?>><?php echo $_data['vendor_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			
			<p>
				<label for="tech_id"><?php echo string_get_word('Technology');?><em></em></label><br />
				<select id="tech_id" name="tech_id" class="dropdown chain clean reset" alt="<?php echo string_get_word('Select technology from the list');?>" >
					<option value="0" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_tech as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['tech_id'])?'selected':'' );?>><?php echo $_data['tech_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="type_id"><?php echo string_get_word('Unit Type');?><em></em></label><br />
				<select id="type_id" name="type_id" class="dropdown chain clean reset" alt="<?php echo string_get_word('Select from the list');?>" >
					<option value="0" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_types as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['type_id'])?'selected':'' );?>><?php echo $_data['type_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="carrier_id"><?php echo string_get_word('Carrier');?><em></em></label><br />
				<select id="carrier_id" name="carrier_id" class="dropdown chain clean reset" alt="<?php echo string_get_word('Select carrier from the list');?>" >
					<option value="0" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_carriers as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['carrier_id'])?'selected':'' );?>><?php echo $_data['carrier_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="release_id"><?php echo string_get_word('Release');?><em></em></label><br />
				<select id="release_id" name="release_id" class="dropdown chain clean reset" alt="<?php echo string_get_word('Select release from the list');?>" >
					<option value="0" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_releases as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['release_id'])?'selected':'' );?>><?php echo $_data['release_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="model_id"><?php echo string_get_word('Model');?><em>*</em></label><br />
				<select id="model_id" name="model_id" class="dropdown required clean reset" alt="<?php echo string_get_word('Select a model from the list');?>" >
					<option value="" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_models as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_asset['model_id'])?'selected':'' );?>><?php echo $_data['modelname'];?> - <?php echo $_data['release_name'];?> - <?php echo $_data['carrier_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>				
				<label for="date_received"><?php echo string_get_word('Date Received');?><em>*</em></label><br />
				<input class="required" type="date" name="date_received" value="<?php echo $data_asset['date_received'];?>" id="date_received" alt="<?php echo string_get_word('Please type the Asset #');?>" />				
			</p>
			<p>				
				<label for="software_release"><?php echo string_get_word('Software Release');?><em></em></label><br />
				<input class="" type="text" name="software_release" value="<?php echo $data_asset['software_release'];?>" id="software_release" alt="<?php echo string_get_word('Please type the Software release');?>" />				
			</p>
			<p>
				<label for="special_inventory_id"><?php echo string_get_word('Special Inventory');?><em></em></label><br />
				<select id="special_inventory_id" name="special_inventory_id" class="dropdown required" alt="<?php echo string_get_word('Select a special inventory from the list');?>" >
					<option value="0" selected><?php echo string_get_word('None');?></option>
					<?php foreach( $data_inventory as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_asset['special_inventory_id'])?'selected':'' );?>><?php echo $_data['special_inventory_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="status_name"><?php echo string_get_word('Status');?><em></em></label><br />
				<select id="status_name" name="status_name" class="dropdown required" alt="<?php echo string_get_word('Select a status from the list');?>" >
					<?php foreach( $data_status as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_asset['status_name'])?'selected':'' );?>><?php echo $_id;?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>				
				<label for="comments"><?php echo string_get_word('Comments');?><em></em></label><br />
				<input class="" type="text" name="comments" value="<?php echo $data_asset['comments'];?>" id="comments" alt="<?php echo string_get_word('Please type your comments');?>" />				
			</p>
			<span class="bold <?php echo $_class_hide;?>" style="left:440px;position:absolute;top:15px;"><?php echo string_get_word('Asset # list');?></span>
			<span class="pointer <?php echo $_class_hide;?>" id="list-clear" style="left:665px;position:absolute;top:14px;"><?php echo string_get_word('[ Clear list ]');?></span>
			<span class="pointer <?php echo $_class_hide;?>" id="list-clear" style="left:555px;position:absolute;top:15px;"><span id="asset-counter">0</span> <?php echo string_get_word(' devices');?></span>
			<!-- DYNAMIC ASSET LIST -->
			<div id="asset_list" style="" class="<?php echo $_class_hide;?>">
				<ul >
					<?php if ( $data_asset['assets_list'] ){ 
						$_assets_list = array_filter( explode( '|',http_get_var('assets_list') ) );
						foreach( $_assets_list as $_key => $_asset ){
					?>
					<li><span class="list-item"><?php echo $_asset;?></span><span class="list-item-delete">x</span></li>				
					<?php } # ENDS for each asset ?>
					<?php } ?>
				</ul>
			</div>
			<!-- END DYNAMIC ASSET LIST -->
			<h2><?php echo string_get_word('Options');?></h2>
			<!-- Special Option -->
			<div id="options">
				<div class="item unique">
					<input id="unlocked" name="unlocked" class="" type="checkbox" <?php echo ( ( $data_asset['unlocked']==='on' || (int)$data_asset['unlocked']>0 )?'checked':'' );?>/>
					<label class="pointer" for="unlocked"><?php echo string_get_word('Unlocked');?></label>	
				</div>
			</div>
			<div class="clear"></div>
			<!-- END Special Option -->
			<div class="button">
				<span class="ds">
					<span class="lsbb">
						<button type="button" class="lsb" onclick="handleAssetFormValidation()"><?php echo string_get_word('Save');?></button>
					</span>
				</span>
				<span class="ds">
					<span class="lsbb">
						<a href="<?php echo http_get_link('assets',array('do'=>'main'),$_extra_url);?>" class="lsb button-cancel" id=""><?php echo string_get_word('Cancel');?></a>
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
<script src="/inventory/admin/templates/telus/javascript/validations/addAssetValidator.js"></script>
<script src="/inventory/templates/telus/javascript/modal.js"></script>
<script>
	function handleAssetFormValidation() {

		// Check if the 'asset_number' field has a value
		if (document.getElementById('asset_number').value !== '') {
			// Create and dispatch a 'keypress' event with the Enter key
			const event = new KeyboardEvent('keypress', { key: 'Enter', keyCode: 13, which: 13 });
			document.getElementById('asset_number').dispatchEvent(event);
		}

		// Get all the list of assets
		const listItems = document.querySelectorAll('.list-item');
		const assetsList = document.getElementById('assets_list');
		listItems.forEach((item) => {
			assetsList.value += item.textContent + "|";
		});

		const {isValid, errors} = window.AddAssetValidator.validate();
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

	document.getElementById('asset_number').addEventListener('keypress', function (event) {
    if (event.key === 'Enter' || event.keyCode === 13) { // Check for Enter key
			event.preventDefault();

			let _error = false;
			let _asset_counter = 1;

			const assetInput = this;
			const assetValue = assetInput.value.trim();

			if (assetValue !== '') {
				// Get all the list of assets and compare if exists
				const listItems = document.querySelectorAll('.list-item');
				listItems.forEach((item) => {
					if (assetValue === item.textContent.trim()) {
						AlertMessage('Asset number already exists');
						_error = true;
					}
					_asset_counter++;
				});

				if (_error) {
					assetInput.value = '';
					return false;
				}

				// Add new asset to the list
				const assetList = document.querySelector('#asset_list ul');
				const newListItem = document.createElement('li');
				newListItem.innerHTML = `
					<span class="list-item">${assetValue}</span>
					<span class="list-item-delete">x</span>
				`;
				assetList.prepend(newListItem);

				// Clear the input field
				assetInput.value = '';

				// Add delete functionality
				const deleteIcons = document.querySelectorAll('.list-item-delete');
				deleteIcons.forEach((deleteIcon) => {
					deleteIcon.addEventListener('click', function () {
						this.parentElement.remove();
						document.getElementById('asset-counter').textContent = document.querySelectorAll('.list-item').length;
					});
				});

				// Update asset counter
				document.getElementById('asset-counter').textContent = document.querySelectorAll('.list-item').length;
			}
    }
	});

	document.querySelectorAll('.chain').forEach(function(element) {
    element.addEventListener('change', function(e) {
        // Define variables
        var _vendor = document.getElementById('vendor_id').value;
        var _tech = document.getElementById('tech_id').value;
        var _type = document.getElementById('type_id').value;
        var _carrier = document.getElementById('carrier_id').value;
        var _release = document.getElementById('release_id').value;

        // Get model select element
        var el = document.getElementById('model_id');
        
        // Clear existing options
        el.options.length = 0;
        
        // Add default option
        el.options[0] = new Option("Models", "0");

        // Create form data
        var formData = new URLSearchParams({
					'module': 'assets',
					'do': 'search-dropdowns',
					's_vendor_id': _vendor,
					's_tech_id': _tech,
					's_type_id': _type,
					's_carrier_id': _carrier,
					's_release_id': _release,
					'ajax': 'true'
        });

        // Make the fetch request
        fetch('index.php', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded',
					},
					body: formData
        })
        .then(response => response.json())
        .then(msg => {
					const models = JSON.parse(msg.models);
					Object.entries(models).forEach(([index, cat]) => {
						el.options[el.options.length] = new Option(cat, index);
					});
        })
        .catch(error => console.error('Error:', error));
    });
	});

</script>
<script type="text/javascript">
(function($) {	
	window.addEvent('domready', function(){
		var _error = false;
		var _asset_counter = 0;
		var _models_list = [<?php echo json_encode($data_models_list);?>];	
		/**/
		(function($) {			
			/**/
			$('#myform').submit(function(e) {
				_error = false;
				// /*Each required field*/
				// $(".required").each(function (i,obj) {
				// 	if( $(this).val() == '' ){						
				// 		AlertMessage( $(this).attr('alt') );
				// 		$(this).focus();						
				// 		_error = true;
				// 		return false;
				// 	}						
				// });
				/* If we have some info in the asset number field we move it to the list first */
				// if( $('#asset_number').val() != '' ){
					var e = jQuery.Event("keypress");
					e.which = 13; // # Some key code value
					$("#asset_number").trigger(e);				
				// }
				/* Get all the list of assets */
				$('.list-item').each(function (i,obj) {
					$('#assets_list').val( $('#assets_list').val() + $(this).text() + "|" );
				});
				if( !_error ){
					if ( $('#assets_list').val() == '' ){
						AlertMessage( 'Please add at least one Asset #' );
						$('#asset_number').focus();
						_error = true;
					}
				}
				/**/
				if( _error == true ) return false;
				return true;
			});	
			/**/
			$("#vendor_id").change(function(){
				var el = $('#model_id');
				el.get(0).options.length = 0;
				el.get(0).options[0] = new Option("<?php echo string_get_word('Select a model from the list');?> ", ""); 
				$.each(_models_list, function() {
					if(typeof this[ $("#vendor_id").val() ] != 'undefined'){
						$.each(this[ $("#vendor_id").val() ], function( index,cat ) {					
							el.get(0).options[el.get(0).options.length] = new Option(cat[1], cat[0]);
						});
					}
				 });	
			});
			
			/**/
			$("#asset_number").keypress(function(event) {
				console.log(event);
				if ( event.key === 'Enter' ) {					
					_error = false;
					_asset_counter = 1;
					event.preventDefault();
					if( $(this).val() != '' ){
						var _my_val = $(this).val();
						/* Get all the list of assets and compare if exists*/
						$('.list-item').each(function (i,obj) {
							if( _my_val == $(this).text() ){
								AlertMessage('<?php echo string_get_word('Asset number already exists')?>');
								_error = true;								
							}
							_asset_counter++;
						});
						if( _error == true ){
							$(this).val('');
							return false;
						}
						/**/
						$('#asset_list ul').prepend("<li><span class=\"list-item\">"+ $(this).val() +"</span><span class=\"list-item-delete\">x</span></li>") ;
						$(this).val('');
					}
					/* Delete icons */
					$('.list-item-delete').each(function (i,obj) {
						$(this).click(function (e) {
							$(this).parent('li').remove();
							$('#asset-counter').text($('.list-item').length);
						});
					});					
					$('#asset-counter').text($('.list-item').length);
				}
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

			<?php if ( $data_asset['vendor_id'] ){ ?>
			$('#vendor_id').trigger('change');
			$('#model_id').attr('value', <?php echo $data_asset['model_id'];?>)
			<?php }?>
			/**/
		})(jQuery);
	});
})(document.id);
</script