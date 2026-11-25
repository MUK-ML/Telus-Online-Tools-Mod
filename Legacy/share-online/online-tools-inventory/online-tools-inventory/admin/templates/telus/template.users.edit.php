<?php
/**
* @version $Id: template.users.edit.php 53 2013-09-23 21:43:09Z x119808 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $message,$data_users,$data_groups,$data_special;
template_javascript_load( array(  ) );
template_load( 'header' );	
template_load( 'navigation' );
?>
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="">
	<div class="button" style="">
		<h2><a class="purple back" href="#"><span class="separator"><?php echo string_get_word('Users');?></span></a> <?php echo string_get_word('Edit Users');?> </h2>
	</div>
	<!--<div id="navigation-section" style="">
		<span class="">
			<a href="<?php echo http_get_link(_MODULE_USERS,array('do'=>_Q_ACT_EDIT,'id'=>$user['prev']['user_id']));?>" class="previous"><?php echo $user['prev']['fullname'];?></a>
			| 
			<a href="<?php echo http_get_link(_MODULE_USERS,array('do'=>_Q_ACT_EDIT,'id'=>$user['next']['user_id']));?>" class="next"><?php echo $user['next']['fullname'];?></a>
		<span>
	</div>-->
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
		<div id="tab"><span><?php echo string_get_word('User information');?></span></div>
		<fieldset class="regular">
			<p>
				<label for="group"><?php echo string_get_word('Select a Group');?></label><br />
				<select id="group" name="group" class="dropdown required" alt="<?php echo string_get_word('Select a group from the list');?>" >					
					<option value="0"><?php echo string_get_word('None');?><?php echo string_get_word('system_white_space');?></option>
					<?php foreach( $data_groups as $_id=>$_data ){?>
					<option value="<?php echo $_id;?>" <?php echo ( ($_id==$user['group'])?'selected':'' );?>><?php echo $_data['group_name'];?><?php echo string_get_word('system_white_space');?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<span class="bold <?php echo $_class_hide;?>" style="left:460px;position:absolute;top:15px;"><?php echo string_get_word('Users');?></span>
			<span class="pointer <?php echo $_class_hide;?>" id="list-clear" style="left:685px;position:absolute;top:14px;"><?php echo string_get_word('[ Clear list ]');?></span>
			<span class="pointer <?php echo $_class_hide;?>" id="list-clear" style="left:575px;position:absolute;top:15px;"><span id="counter">0</span> <?php echo string_get_word(' users');?></span>
			<!-- DYNAMIC LIST -->
			<div id="asset_list" class="" style="height:235px;left:460px !important;">
				<ul >
					<?php foreach( $data_users as $_key => $_item ){?>
					<li><span class="list-item"><?php echo app_format_id($_item['user_id']);?></span><span class="list-item-desc"><?php echo $_item['fullname'];?></span><span class="list-item-delete">x</span></li>				
					<?php } # ENDS for each ?>
				</ul>
			</div>
			<!-- END DYNAMIC LIST -->	
			<!-- Special Option -->
			<h2 class="noborder"><?php echo string_get_word('Options');?></h2>
			<div id="options">
				<div class="item first">
					<label class="pointer" for="delivery-enabled"><?php echo string_get_word('Notifications - On');?></label>
					<input type="radio" id="delivery-enabled" name="delivery" class="" value="true" />					
				</div>
				<div class="item last">
					<label class="pointer" for="delivery-disabled"><?php echo string_get_word('Off');?></label>
					<input type="radio" id="delivery-disabled" name="delivery" class="" value="false" />					
				</div>				
			</div>
			<div class="clear"></div>
			<div id="options">
				<div class="item first">
					<label class="pointer" for="status-enabled"><?php echo string_get_word('Enable User - On');?></label>
					<input type="radio" id="status-enabled" name="status" class="" value="true" />					
				</div>
				<div class="item last">
					<label class="pointer" for="status-disabled"><?php echo string_get_word('Off');?></label>
					<input type="radio" id="status-disabled" name="status" class="" value="false" />					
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
						<a href="<?php echo http_get_link('users',array('do'=>'main'),$_extra_url);?>" class="lsb button-cancel" id=""><?php echo string_get_word('Cancel');?></a>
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
<script src="/inventory/admin/templates/telus/javascript/validations/editUsersValidator.js"></script>
<script src="/inventory/templates/telus/javascript/modal.js"></script>
<script>
	function handleAssetFormValidation() {
		const {isValid, errors} = window.EditUsersValidator.validate();

		// Get all the list of assets
		const listItems = document.querySelectorAll('.list-item');
		const usersList = document.getElementById('users_list');
		listItems.forEach((item) => {
			usersList.value += item.textContent + "|";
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
		var _error = false;
		var _asset_counter = 0;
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
				/* Get all the list of assets */
				$('.list-item').each(function (i,obj) {
					$('#users_list').val( $('#users_list').val() + $(this).text() + "|" );
				});
				/**/
				if( _error == true ) return false;
				return true;
			});	
			/* Delete icons */
			$('.list-item-delete').each(function (i,obj) {
				$(this).click(function (e) {					
					$(this).parent('li').remove();
					$('#counter').text($('.list-item').length);					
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
					if( $(this).attr('checked') === true ){
						_my_local_obj.val('Set to Null').attr("disabled", "disabled");
						$('#'+$(this).attr('rel')+'_null').val('true');
					}else{
						_my_local_obj.val('').attr("disabled", "");
						$('#'+$(this).attr('rel')+'_null').val('');					
					}
				});
			});
			$('#counter').text($('.list-item').length);
		})(jQuery);
	});
})(document.id);
</script>