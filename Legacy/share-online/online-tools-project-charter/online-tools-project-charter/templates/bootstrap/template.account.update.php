<?php
/**
* @version $Id: template.account.update.php 145 2014-07-16 02:52:52Z x119808 $
* @package Project Charter
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $data_user;
template_load( 'header' );
?>
			<div class="row-fluid">
				<h2><?php echo string_get_word('Update your account information');?></h2>
				<div class="well">					
					<div class="row-fluid">									
						<div class="span12">						
							<?php  if( $message ){ ?>
							<div class="alert alert-block">
								<a class="close" data-dismiss="alert" href="#">x</a>
								<h2 class="alert-heading"><?php echo string_get_word('System Message');?></h2>
								<?php echo $message;?>
							</div>
							<div class="clear"></div>
							<?php }?>							
							<form class="form-horizontal" name="subform" id="subform" action="index.php" method="post" autocomplete="off"/>
								<?php echo html_input_hiddens( $hiddens );?>
								<fieldset>
									<legend><?php echo string_get_word('Account');?></legend>
									<div class="control-group">
										<label class="control-label" for="username"><?php echo string_get_word('Full Name');?></label>
										<div class="controls">
											<div class="input-prepend">
												<span class="add-on"><i class="icon-user"></i></span><input class="input-large" id="employee" name="employee" size="16" type="text" value="<?echo $data_user['fullname'];?>" disabled>
											</div>
											<p class="help-block"><?php echo string_get_word('');?></p>
										</div>
									</div>
									<div class="control-group">
										<label class="control-label" for="oldpass"><?php echo string_get_word('Current Password');?></label>
										<div class="controls">
											<div class="input-prepend">
												<span class="add-on"><i class="icon-asterisk"></i></span><input class="input-large" name="oldpass" id="oldpass" size="16" type="password" minlength="4" maxlength="20">
												<p class="help-block"><em><?php echo string_get_word('Type your current password');?></em></p>
											</div>
										</div>
									</div>
									<div class="control-group">
										<label class="control-label" for="newpass"><?php echo string_get_word('New Password');?></label>
										<div class="controls">
											<div class="input-prepend">
												<span class="add-on"><i class="icon-asterisk"></i></span><input class="input-large" name="newpass" id="newpass" size="16" type="password" minlength="4" maxlength="20">
												<p class="help-block"><em><?php echo string_get_word('Type your new password (only if you want to update it).<br />Password must contain between 4 and 12 characters');?></em></p>
												<!--<span class="info" style=""><a href="#" id="random"><?php echo string_get_word('[Create a random password]');?></a></span>-->
											</div>
										</div>
									</div>
									<div class="control-group">
										<label class="control-label" for="retypepass"><?php echo string_get_word('Retype New Password');?></label>
										<div class="controls">
											<div class="input-prepend">
												<span class="add-on"><i class="icon-asterisk"></i></span><input class="input-large" name="retypepass" id="retypepass" size="16" type="password" minlength="4" maxlength="20" data-equals="newpass">
												<p class="help-block"><em><?php echo string_get_word('This field must match the "New Password"');?></em></p>
											</div>
										</div>
									</div>
									<div class="control-group">
										<div class="controls">
											<br />
											<button type="submit" class="btn btn-success" id='save_profile'><?php echo string_get_word('Save Profile');?></button>
										</div>										
									</div>
								</fieldset>
							</form>
						</div>
					</div>
				</div>
			</div>
<?php template_load( 'footer' ); ?>

<script type="text/javascript">
$(document).ready(function(){		
	$('#save_profile').click(function(e) {
		if ($.trim($('#oldpass').val())=='') {
			bootbox.alert('<?php echo string_get_word('Please enter your current password');?>');
			$('#oldpass').focus();
			return false;
		}
		
		if ($.trim($('#newpass').val())=='') {
			bootbox.alert('<?php echo string_get_word('Please enter a new password');?>');
			$('#newpass').focus();
			return false;
		}
		
		if ($.trim($('#retypepass').val())=='') {
			bootbox.alert('<?php echo string_get_word('Please retype your new password');?>');
			$('#retypepass').focus();
			return false;
		}
		
		if ($('#newpass').val() != $('#retypepass').val()) {
			bootbox.alert('<?php echo string_get_word('Please new password and retype password does not match.  Please try again.');?>');
			$('#newpass').val('');
			$('#retypepass').val('');
			$('#newpass').focus();
			return false;
		}
		
		$('#subform').submit();
	});
	
	/*Random Password*/
	$('#random').click(function( e ) {
		e.preventDefault();
		var _new_pass = RandomString( 8 );
		$('#newpass').val( _new_pass );
		$('#retypepass').val( _new_pass );
	});
});
</script>	