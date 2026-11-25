<?php
/**
* @version $Id: template.users.add.php 53 2013-09-23 21:43:09Z x119808 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $message,$user,$groups,$data_special;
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
		<h2><a class="purple back" href="#"><span class="separator"><?php echo string_get_word('Users');?></span></a>
		<?php if ( http_get_var(_Q_VAR_ACTION)==_Q_ACT_EDIT || http_get_var(_Q_VAR_ACTION)==_Q_ACT_MOD ){?>
		<?php echo $user['firstname']?> <?php echo $user['lastname']?></h2>
		<?php }else{?>
		<?php echo string_get_word('Add a new user');?>
		<?php }?>
		 </h2>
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
					<?php foreach( $groups as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?php echo ( ($_id==$user['group'])?'selected':'' );?>><?php echo $_data['group_name'];?><?php echo string_get_word('system_white_space');?></option>
					<?php }?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<h2><?php echo string_get_word('Personal Information');?></h2>
			<p>				
				<label for="firstname"><?php echo string_get_word('First Name');?><em>*</em></label><br />
				<input class="required" type="text" name="firstname" value="<?php echo $user['firstname'];?>" id="firstname" alt="<?php echo string_get_word('Please type your First Name');?>" />				
			</p>
			<p>				
				<label for="lastname"><?php echo string_get_word('Last Name');?><em>*</em></label><br />
				<input class="required" type="text" name="lastname" value="<?php echo $user['lastname'];?>" id="lastname" alt="<?php echo string_get_word('Please type your Last Name');?>" />				
			</p>
			<p>				
				<label for="email"><?php echo string_get_word('Email Address');?><em>*</em></label><br />
				<input class="required" type="text" name="email" value="<?php echo $user['email'];?>" id="email" alt="<?php echo string_get_word('Please type your Email Address');?>" />				
			</p>
			<h2><?php echo string_get_word('Options');?></h2>
			<!-- Special Option -->
			<div id="options">
				<div class="item first">
					<input id="enabled" name="enabled" class="" type="checkbox" <?php echo ( ( $user['enabled']==='on' || (int)$user['enabled']>0 )?'checked':'' );?>/>
					<label class="pointer" for="enabled"><?php echo string_get_word('Enable user account');?></label>	
				</div>
				<div class="item">
					<input id="admin_access" name="admin_access" class="check simple" type="checkbox" <?php echo ( ( $user['admin_access']==='on' || (int)$user['admin_access']>0 )?'checked':'' );?> />
					<label class="pointer" for="admin_access"><?php echo string_get_word('Grant access to Admin Panel');?></label>	
				</div>
				<div class="item last">
					<input id="delivery" name="delivery" class="check simple" type="checkbox" <?php echo ( ( $user['delivery']==='on' || (int)$user['delivery']>0 )?'checked':'' );?> />
					<label class="pointer" for="delivery"><?php echo string_get_word('Enable Notifications');?></label>	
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
<script src="/inventory/admin/templates/telus/javascript/validations/addUserValidator.js"></script>
<script src="/inventory/templates/telus/javascript/modal.js"></script>
<script>
	function handleAssetFormValidation() {
		const {isValid, errors} = window.AddUserValidator.validate();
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