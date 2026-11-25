<?php
/**
* @version $Id: template.account.update.php 40 2012-11-13 16:16:37Z t864604 $
* @package Project Charter
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $message,$data_user;
template_load( 'header' );	
template_load( 'navigation' );
?>
<div id="content" style="">
<div id="internal-wrapper-centered">
	<h1><?php echo string_get_word('Update your account information');?></h1>
	<div class="clear"></div>
	<div id="form-wrapper">
		<?php  if($message){ ?>
			<div class="error"><?php echo $message;?></div>
		<?php }?>
		<form name="myform" id="myform" action="index.php" method="post" autocomplete="off" />
		<?php echo html_input_hiddens($hiddens);?>
		<div id="tab"><span><?php echo string_get_word('Account');?></span></div>
		<fieldset class="regular">
			<p>				
				<label for="employee"><?php echo string_get_word('Full Name');?><em></em></label><br />
				<input class="required  type="text" name="employee" value="<?echo $data_user['fullname'];?>" id="employee" alt="<?php echo string_get_word('');?>" disabled />				
			</p>
			<p>				
				<label for="oldpass"><?php echo string_get_word('Current Password');?><em>*</em></label><br />
				<input class="required clean" type="password" name="oldpass" value="<?php echo $data_user['oldpass'];?>" id="oldpass" alt="<?php echo string_get_word('Type your current password');?>" maxlength="12" />
			</p>
			<p>				
				<label for="newpass"><?php echo string_get_word('New Password');?><em>*</em></label><br />
				<input class="required clean" type="password" name="newpass" value="<?php echo $data_user['newpass'];?>" id="newpass" alt="<?php echo string_get_word('Type a new password');?>" maxlength="12" />
				<!--<span class="info" style="">
					<a href="#" id="random"><?php echo string_get_word('[Create a random password]');?></a>
				</span>	-->
				<span class="example"><?php echo string_get_word('Password must contain between 6 and 12 characters.');?></span>
			</p>
			<p>				
				<label for="retypepass"><?php echo string_get_word('Retype New Password');?><em>*</em></label><br />
				<input class="required clean" type="password" name="retypepass" value="<?php echo $data_user['retypepass'];?>" id="retypepass" alt="<?php echo string_get_word('Re type your the new password');?>" maxlength="12" />
				<span class="example"><?php echo string_get_word('This field should match the "New Password" field.');?></span>
			</p>
			<p>	
			<div class="button">
				<span class="ds">
					<span class="lsbb">
						<input class="lsb" id="submit" type="submit" value="<?php echo string_get_word('Submit');?>" />
					</span>
				</span>
			</div>
			</p>
		</fieldset>
		</form>
		<div><hr class="clear"/></div>
		<div id="information">
			<p align="justify"></p>
		</div>	
	</div>		
</div>		
</div>
<?php
template_load( 'footer' );
?>
<script type="text/javascript">
$(document).ready(function(){
	var _error = false;		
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
		if( _error == true ) return false;				
		return true;
	});	
	/*Random Password*/
	$('#random').click(function( e ) {
		e.preventDefault();
		var _new_pass = RandomString(8);
		$('#newpass').val( _new_pass );
		$('#retypepass').val( _new_pass );
	});
	
});
</script>