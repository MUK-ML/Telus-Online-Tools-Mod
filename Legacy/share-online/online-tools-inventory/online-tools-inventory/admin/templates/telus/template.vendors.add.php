<?php
/**
* @version $Id$
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $message,$vendor;
template_javascript_load( array(  ) );
template_load( 'header' );	
template_load( 'navigation' );
#
$_extra_url = http_set_query_string($hiddens,array('do','module'));
?>
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="">
	<div class="button" style="">
		<h2><a class="purple back" href="#"><span class="separator"><?php echo string_get_word('Vendors');?></span></a>
		<?php if ( http_get_var(_Q_VAR_ACTION)==_Q_ACT_EDIT || http_get_var(_Q_VAR_ACTION)==_Q_ACT_MOD ){?>
		<?php echo $vendor['vendor_name']?></h2>
		<?php }else{?>
		<?php echo string_get_word('Add a new vendor');?>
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
		<div id="tab"><span><?php echo string_get_word('Vendor information');?></span></div>
		<fieldset class="regular">
			<p>				
				<label for="vendor_name"><?php echo string_get_word('Vendor Name');?><em>*</em></label><br />
				<input class="required" type="text" name="vendor_name" value="<?php echo $vendor['vendor_name'];?>" id="vendor_name" alt="<?php echo string_get_word('Please type the vendor name');?>" />				
			</p>			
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
						<a href="<?php echo http_get_link('vendors',array('do'=>'main'),$_extra_url);?>" class="lsb button-cancel" id=""><?php echo string_get_word('Cancel');?></a>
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
<script src="/inventory/admin/templates/telus/javascript/validations/addVendorValidator.js"></script>
<script src="/inventory/templates/telus/javascript/modal.js"></script>
<script>
	function handleAssetFormValidation() {
		const {isValid, errors} = window.AddVendorValidator.validate();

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
			/**/
			$('#myform').submit(function() {
				var _error = false;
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
				return true;
			});
		})(jQuery);
	});
})(document.id);
</script>