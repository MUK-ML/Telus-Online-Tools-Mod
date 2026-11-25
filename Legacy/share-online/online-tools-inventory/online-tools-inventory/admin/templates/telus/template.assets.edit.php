<?php
/**
* @version $Id: template.assets.edit.php 54 2013-09-26 18:48:41Z x119808 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $message,$data_asset,$data_assets,$data_models,$data_vendors,$data_models_list,$data_inventory,$data_status;
template_load( 'header' );	
template_load( 'navigation' );
#
$_searchable_options = false;
$_class_hide = '';
$_extra_url = http_set_query_string($hiddens,array('do','module'));
?>
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="">
	<div class="button" style="">
		<h2><a class="purple back" href="#"><span class="separator"><?php echo string_get_word('Assets');?></span></a>		
		<?php echo string_get_word('Edit one or more assets');?>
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
		<form name="myform" id="myform" action="index.php" method="post"/>
		<?php echo html_input_hiddens($hiddens);?>
		<div id="tab"><span><?php echo string_get_word('Asset information');?></span></div>
		<fieldset class="regular">
			<p>				
				<label for="asset_number"><?php echo string_get_word('Asset #');?><em></em></label><br />
				<input class="" type="text" name="asset_number" value="<?php echo $data_asset['asset_number'];?>" id="asset_number" alt="<?php echo string_get_word('Please type the Asset #');?>" maxlength="20" />				
			</p>
			<p>
				<label for="vendor_id"><?php echo string_get_word('Vendor');?><em></em></label><br />
				<select id="vendor_id" name="vendor_id" class="dropdown" alt="<?php echo string_get_word('Select a vendor from the list');?>" >
					<option value="" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_vendors as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_asset['vendor_id'])?'selected':'' );?>><?php echo $_data['vendor_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="model_id"><?php echo string_get_word('Model');?><em></em></label><br />
				<select id="model_id" name="model_id" class="dropdown" alt="<?php echo string_get_word('Select a model from the list');?>" >
					<option value="" selected><?php echo string_get_word('Select a vendor to populate this list');?></option>
					<?php foreach( $data_models as $_id=>$_data ){?>
						<!--<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_asset['model_id'])?'selected':'' );?>><?php echo $_data['modelname'];?> <?php echo $_data['release_name'];?></option>-->
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="status_id"><?php echo string_get_word('Status');?><em></em></label><br />
				<select id="status_id" name="status_id" class="dropdown" alt="<?php echo string_get_word('Select a status from the list');?>" >
					<option value="" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_status as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_asset['status_id'])?'selected':'' );?>><?php echo $_id;?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>				
				<label for="date_received"><?php echo string_get_word('Date Received');?><em></em></label><br />
				<input class="" type="date" name="date_received" value="<?php echo $data_asset['date_received'];?>" id="date_received" alt="<?php echo string_get_word('Please type the Asset #');?>" />
				<span class="icon" style=""> <input type="checkbox" class="auto left checkbox set-null" id="set-null-date" rel="date_received" />Set to Null</span>
			</p>
			<p>				
				<label for="software_release"><?php echo string_get_word('Software Release');?><em></em></label><br />
				<input class="" type="text" name="software_release" value="<?php echo $data_asset['software_release'];?>" id="software_release" alt="<?php echo string_get_word('Please type the Software release');?>" />				
				<span class="icon" style=""> <input type="checkbox" class="auto left checkbox set-null" id="set-null-software_release" rel="software_release" />Set to Null</span>
			</p>
			<p>
				<label for="special_inventory_id"><?php echo string_get_word('Special Inventory');?><em></em></label><br />
				<select id="special_inventory_id" name="special_inventory_id" class="dropdown" alt="<?php echo string_get_word('Select a group from the list');?>" >
					<option value="0" selected><?php echo string_get_word('*No Change*');?></option>
					<?php foreach( $data_inventory as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_asset['special_inventory_id'])?'selected':'' );?>><?php echo $_data['special_inventory_name'];?></option>
					<?php }?>
				</select>
				<span class="icon" style=""> <input type="checkbox" class="auto left checkbox set-null" id="set-null-special_inventory_id" rel="special_inventory_id" />Set to Null</span>
			</p>
			<p>				
				<label for="comments"><?php echo string_get_word('Comments');?><em></em></label><br />
				<input class="" type="text" name="comments" value="<?php echo $data_asset['comments'];?>" id="comments" alt="<?php echo string_get_word('Please type your comments');?>" />
				<span class="icon" style=""> <input type="checkbox" class="auto left checkbox set-null" id="set-null-comments" rel="comments" />Set to Null</span>		
			</p>
			<span class="bold <?php echo $_class_hide;?>" style="left:560px;position:absolute;top:15px;"><?php echo string_get_word('Asset # list');?></span>
			<span class="pointer <?php echo $_class_hide;?>" id="list-clear" style="left:938px;position:absolute;top:14px;"><?php echo string_get_word('[ Clear list ]');?></span>
			<span class="pointer <?php echo $_class_hide;?>" id="list-clear" style="left:745px;position:absolute;top:15px;"><span id="asset-counter">0</span> <?php echo string_get_word(' devices');?></span>
			<!-- DYNAMIC ASSET LIST -->
			<div id="asset_list" class="" style="left:560px !important;font-size: 9pt;">
				<ul >
					<?php foreach( $data_assets as $_key => $_asset ){?>
					<li style="" class="">
						<span class="list-item<?php echo ((int)$_asset['special_inventory_id']>0)?' green':'';?>"><?php echo $_asset['asset_number'];?></span>
						<span class="list-item-desc"><?php echo $_asset['vendor_name'];?> - <?php echo $_asset['modelname'];?> - <?php echo $_asset['release_name'];?> - <?php echo $_asset['carrier_name'];?></span>
						<span class="list-item-delete">x</span>
					</li>
					<?php } # ENDS for each asset ?>
				</ul>
			</div>
			<!-- END DYNAMIC ASSET LIST -->
			<h2><?php echo string_get_word('Options');?></h2>
			<!-- Special Option -->
			<div id="options">
				<div class="item">
					<input type="radio" id="locked" name="unlocked" class="" value="true" />
					<label class="pointer" for="locked"><?php echo string_get_word('Locked');?></label>	
				</div>
				<div class="item last">
					<input type="radio" id="unlocked" name="unlocked" class="" value="false" />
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
<script src="/inventory/admin/templates/telus/javascript/validations/editAssetValidator.js"></script>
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

		const {isValid, errors} = window.EditAssetValidator.validate();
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

	document.getElementById("asset_number").addEventListener("keypress", function (event) {
    if (event.key === "Enter") {
			var _my_id = this.value;
			event.preventDefault();

			// Create a POST request
			var xhr = new XMLHttpRequest();
			xhr.open("POST", "index.php", true);
			xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

			xhr.onload = function () {
				if (xhr.status === 200) {
					var data = JSON.parse(xhr.responseText);

					if (!data.status) {
						AlertMessage(data.message);
						return false;
					} else {
						if (_my_id !== "") {
							var _special = "";
							if (data.special) {
								_special = " green";
							}

							// Prepend the new list item
							var assetList = document.querySelector("#asset_list ul");
							var listItem = document.createElement("li");
							listItem.innerHTML = `
								<span class="list-item${_special}">${_my_id}</span>
								<span class="list-item-desc">${data.vendor_name} - ${data.modelname} - ${data.release_name} - ${data.carrier_name}</span>
								<span class="list-item-delete">x</span>
							`;
							assetList.insertBefore(listItem, assetList.firstChild);

							// Add click event to the delete icon
							var deleteIcons = document.querySelectorAll(".list-item-delete");
							deleteIcons.forEach(function (icon) {
								if (icon.dataset.deleteBound === "1") {
									return;
								}
								icon.dataset.deleteBound = "1";
								icon.addEventListener("click", function () {
									var listItem = this.closest("li");
									if (listItem && listItem.parentElement) {
										listItem.parentElement.removeChild(listItem);
									}
									document.getElementById("asset-counter").textContent = document.querySelectorAll(".list-item").length;
								});
							});

							// Update the asset counter
							document.getElementById("asset-counter").textContent = document.querySelectorAll(".list-item").length;
						}
					}
				}
			};

			var params = `module=assets&do=model-info&asset_number=${encodeURIComponent(_my_id)}&ajax=true`;
			xhr.send(params);

			// Clear the input field
			this.value = "";
    }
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
			$('#myform').submit(function() {
				_error = false;
				/*Each required field*/
				$(".required").each(function (i,obj) {
					if( $(this).val() == '' ){						
						AlertMessage( $(this).attr('alt') );
						$(this).focus();						
						_error = true;
						return false;
					}						
				});
				/* If we have some info in the asset number field we move it to the list first */
				if( $('#asset_number').val() != '' ){
					var input = document.getElementById('asset_number');
					var enterEvent = new KeyboardEvent('keypress', { key: 'Enter', keyCode: 13, which: 13 });
					// Enter key handling is implemented using a single native listener on #asset_number.
					input.dispatchEvent(enterEvent);
				}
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
			/* Set null */
			$('.set-null').each(function (i,obj) {
				$(this).click(function (e) {
					var _my_local_obj = ( $('#'+$(this).attr('rel')) );
					if( $(this).is(':checked') ){
						_my_local_obj.val('Set to Null').attr("disabled", "disabled");
						$('#'+$(this).attr('rel')+'_null').val('true');
					}else{
						_my_local_obj.val('').attr("disabled", "");
						$('#'+$(this).attr('rel')+'_null').val('');
					}
				});
			});
			$('#asset-counter').text($('.list-item').length);
			<?php if ( $data_asset['vendor_id'] ){ ?>
			$('#vendor_id').trigger('change');
			$('#model_id').attr('value', <?php echo $data_asset['model_id'];?>)
			<?php }?>
			/**/
			<?php if ( $_searchable_options ){ ?>
			$("#vendor_id").searchable();
			<?php } ?>
		})(jQuery);
	});
})(document.id);
</script>