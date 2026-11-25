<?php
/**
* @version $Id: template.models.add.php 67 2017-06-21 14:51:50Z x119808 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $message,$data_model,$data_vendors,$data_tech,$data_types,$data_carriers,$data_releases;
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
		<h2><a class="purple back" href="#"><span class="separator"><?php echo string_get_word('Models');?></span></a>
		<?php if ( http_get_var(_Q_VAR_ACTION)==_Q_ACT_EDIT || http_get_var(_Q_VAR_ACTION)==_Q_ACT_MOD ){?>
		<?php echo $data_model['modelname']?></h2>
		<?php }else{?>		
		<?php echo string_get_word('Add a new model');?>
		<?php }?>
		 </h2>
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
				<label for="tech_id"><?php echo string_get_word('Technology Type');?><em>*</em></label><br />
				<select id="tech_id" name="tech_id" class="dropdown required" alt="<?php echo string_get_word('Select a technology type from the list');?>" >
					<option value="" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_tech as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_model['tech_id'])?'selected':'' );?>><?php echo $_data['tech_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="type_id"><?php echo string_get_word('Unit Type');?><em>*</em></label><br />
				<select id="type_id" name="type_id" class="dropdown required" alt="<?php echo string_get_word('Select an unit type from the list');?>" >
					<option value="" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_types as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_model['type_id'])?'selected':'' );?>><?php echo $_data['type_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="vendor_id"><?php echo string_get_word('Vendor');?><em>*</em></label><br />
				<select id="vendor_id" name="vendor_id" class="dropdown required" alt="<?php echo string_get_word('Select a vendor from the list');?>" >
					<option value="" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_vendors as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_model['vendor_id'])?'selected':'' );?>><?php echo $_data['vendor_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>				
				<label for="modelname"><?php echo string_get_word('Model #');?><em>*</em></label><br />
				<input class="required" type="text" name="modelname" value="<?php echo $data_model['modelname'];?>" id="modelname" alt="<?php echo string_get_word('Please type the Model #');?>" />				
			</p>
			<p>
				<label for="release_id"><?php echo string_get_word('Release');?><em>*</em></label><br />
				<select id="release_id" name="release_id" class="dropdown required" alt="<?php echo string_get_word('Select a reelase from the list');?>" >
					<option value="" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_releases as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_model['release_id'])?'selected':'' );?>><?php echo $_data['release_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>
				<label for="carrier_id"><?php echo string_get_word('Carrier');?><em>*</em></label><br />
				<select id="carrier_id" name="carrier_id" class="dropdown required" alt="<?php echo string_get_word('Select a carrier from the list');?>" >
					<option value="" selected><?php echo string_get_word('Select an option from the list');?></option>
					<?php foreach( $data_carriers as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_model['carrier_id'])?'selected':'' );?>><?php echo $_data['carrier_name'];?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>				
				<label for="codename"><?php echo string_get_word('Codename');?><em></em></label><br />
				<input class="" type="text" name="codename" value="<?php echo $data_model['codename'];?>" id="codename" alt="<?php echo string_get_word('Please type the Codename');?>" />				
			</p>
			<p>				
				<label for="commercial_name"><?php echo string_get_word('Commercial Name');?><em></em></label><br />
				<input class="" type="text" name="commercial_name" value="<?php echo $data_model['commercial_name'];?>" id="commercial_name" alt="<?php echo string_get_word('Please type the Commercial name');?>" />				
			</p>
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
<script src="/inventory/admin/templates/telus/javascript/validations/addModelValidator.js"></script>
<script src="/inventory/templates/telus/javascript/modal.js"></script>
<script>
	function handleAssetFormValidation() {
		const {isValid, errors} = window.AddModelValidator.validate();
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
				/**/
				if( _error ) return false;				
			});
			/**/
			<?php if ( $_searchable_options ){ ?>
			$("#vendor_id").searchable();
			<?php } ?>
		})(jQuery);
	});
})(document.id);
</script>