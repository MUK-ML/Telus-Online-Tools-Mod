<?php
/**
* @version $Id: template.login.php 40 2012-11-13 16:16:37Z t864604 $
* @package 
* @subpackage	Templates
*/


// header('Location: https://dev.wdcdc.com/single_login/');
$redirectURL = $_SERVER['DOMAIN_URL'];
header('Location: '.$redirectURL);

template_load( 'header' );	
?>   											
			<div class="py-3">
				<div class="container-fluid">
					<form class="form-horizontal" name="subform" id="subform" action="index.php" method="post" autocomplete="off">
					<?php echo html_input_hiddens( $hiddens );?>
						<div class="alert alert-light" role="alert">
							<h5 class="bd-title border-bottom border-light p-2"><?php echo string_get_word('Login');?></h5>
							
							<div class="container-fluid p-3">
								<div class="row">
									<div class="col">
										<label class="form-label" for="username"><?php echo string_get_word('Username');?></label>
										<div class="input-group mb-3 ">								
											<span class="input-group-text" id="basic-addon1"><i class="bi-person-fill"> </i></span>
											<input class="form-control required-recover" aria-label="Username" aria-describeby="basic-addon1" id="username" name="username" size="16" type="text" placeholder="<?php echo string_get_word('Type your username....');?>" required="required" minlength="3" maxlength="20" value="<?php echo http_get_var('username');?>">
										</div>
										
										<label class="form-label" for="passwd"><?php echo string_get_word('Password');?></label>
										<div class="input-group mb-3 ">								
											<span class="input-group-text" id="basic-addon2"><i class="bi-asterisk"> </i></span>
											<input class="form-control " placeholder="<?php echo string_get_word('Type your password....');?>" aria-label="Password" aria-describeby="basic-addon1" name="passwd" id="passwd" size="16" type="password"  required="required" maxlength="20">
										</div>
										
										<div class="form-check form-switch">
										  <input class="form-check-input" type="checkbox" name="remember" id="remember" <?php echo ( (http_get_var('remember')==='on' || http_get_cookie('remember','cookie_name_public'))?'checked':'' );?>>
										  <label class="form-check-label" for="remember"><?php echo string_get_word('Remember Me');?></label>
										</div>
										
										<div class="input-group mb-3">	
											<button type="button" id="forgot-password-btn" class="btn btn-outline-secondary btn-sm">
												<?php echo string_get_word( 'Forgot you password?' );?>
											</button>
										</div>
										<div class="input-group mb-3">	
											<button type="submit" class="btn btn-secondary"><?php echo string_get_word('Login');?></button>
										</div>
									</div>
									<div class="col-7 pt-4">
										<?php  if( $message ){ ?>
											<div class="alert alert-warning" role="alert">
												<h4 class="alert-heading"><?php echo string_get_word('System Message');?></h4>
												<?php echo $message;?>
											</div>					
										<?php }?>
									</div>
								</div>
								
							</div>
						</div>
					</form>
				</div>
			</div> 
			
			<div class="container-fluid">
				<h5><?php echo config_load('site_application_name');?> <?php echo config_load('site_application_version');?></h5>
				<p class="text-justify">
					<?php echo sprintf(string_get_word('login_welcome_text'),config_load('admin_email'),config_load('admin_name'));?>
				</p>
			</div>
			
			<!-- Forgot Password Modal Window -->
			<div class="modal fade" id="forgot-password" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="forgot-passwordLabel" aria-hidden="true">
				<div class="modal-dialog">
					<div class="modal-content">
						<div class="modal-header">
							<h5 class="modal-title" id="staticBackdropLabel"><?php echo string_get_word('Retrieve New Password');?></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
						</div>
						<div class="modal-body">
							<?php echo string_get_word('To retrieve your password press the "Send Email" buttton. An email with instructions will be sent to the email under the account <span>"<strong id="username-placeholder">placeholder</strong>"</span>.</p><p><em>Note: It may take up to 15 minutes to receive the email.</em></p>');?>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo string_get_word('Close');?></button>
							<button id="send-password"  type="button" class="btn btn-success" data-complete-text="<?php echo string_get_word('Re-send Email');?>" data-loading-text="<?php echo string_get_word('Sending Email....');?>">
								<?php echo string_get_word('Send Email');?> 
								<span id="sending_email" class="spinner-grow spinner-grow-sm visually-hidden" role="status" aria-hidden="true"></span>
							</button>
						</div>
					</div>
				</div>
			</div>		
			
			<div class="modal fade" id="missing-username" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="missing-usernameLabel" aria-hidden="true">
				<div class="modal-dialog">
					<div class="modal-content">
						<div class="modal-header">
							<h5 class="modal-title" id="staticBackdropLabel"><?php echo string_get_word('Retrieve New Password');?></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
						</div>
						<div class="modal-body">
							<?php echo string_get_word('Please enter your username first.');?>
						</div>
						<div class="modal-footer">
							<button type="button" id="missing-username-close-btn" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo string_get_word('Close');?></button>
						</div>
					</div>
				</div>
			</div>	
			
			<div class="modal fade" id="email-confirm-message" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="missing-usernameLabel" aria-hidden="true">
				<div class="modal-dialog">
					<div class="modal-content">
						<div class="modal-header">
							<h5 class="modal-title" id="staticBackdropLabel"><?php echo string_get_word('Retrieve New Password');?></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
						</div>
						<div class="modal-body" id="email-confirm-message-body">

						</div>
						<div class="modal-footer">
							<button type="button" id="missing-username-close-btn" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo string_get_word('Close');?></button>
						</div>
					</div>
				</div>
			</div>
			<!-- Forgot Password Modal Window -->
<?php template_load( 'footer' ); ?>

<script type="text/javascript" nonce="<?php echo htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8');?>">
$(document).ready(function(){	
	/* If we have an username, set the cursor in the pass field */
	if( $('#username').val() != '' ){		
		$('#passwd').focus();
		$('#username').blur();
	}else{
		$('#username').focus();
	}
	/* Recovering your password */
	$('#send-password').click(function( e ) {
		var _error = false;
		var _btn = $(this);
		/*Each required field*/
		$("input.required-recover").each(function (i,obj) {
			if( $(this).val() == '' ){				
				alert( '<?php echo string_get_word('Please type your username.');?>' );
				$(this).focus();
				_error = true;
			}						
		});
		
		if( _error )
		{
			$('#forgot-password').modal('hide');
			return false;
		}
		
		/* Continue with submission */
		var _u_name = $('#username').val().trim();
		var _s_ajax = true;
		
		if (_u_name=='') {
			alert('<?php echo string_get_word('Please provide your username.');?>');
		}
		else {
			$('#sending_email').removeClass("visually-hidden");
			$.post( 'index.php',{ 'module':'login','do':'recover','username':_u_name,'ajax':_s_ajax } , 
				function( data ){
					$('#sending_email').addClass("visually-hidden");
					$('#forgot-password').modal('hide');
					
					$('#email-confirm-message-body').html(data.message);					
					$('#email-confirm-message').modal('show');
					//alert(data.message);

					return false;
				}, "json"
			)
		}
	});
	/***/
	$('#forgot-password').modal({
		keyboard: true,
		show: false,
		backdrop: true
	});
	$('#forgot-password-btn').click(function () {
		if ($('#username').val().trim() != "") {
			$('strong[id="username-placeholder"]').text( $('#username').val() );
			$('#forgot-password').modal('show');
		}
		else {
			$('#forgot-password').modal('hide');
			$('#missing-username').modal('show');
		}
	});
	$('#missing-username-close-btn').click(function() {
		$('#username').focus();
	});
});

/*this function will add 'show' and 'hide' event to jquery*/
(function ($) {
  $.each(['show', 'hide'], function (i, ev) {
	var el = $.fn[ev];
	$.fn[ev] = function () {
	  this.trigger(ev);
	  return el.apply(this, arguments);
	};
  });
})(jQuery);
</script>	