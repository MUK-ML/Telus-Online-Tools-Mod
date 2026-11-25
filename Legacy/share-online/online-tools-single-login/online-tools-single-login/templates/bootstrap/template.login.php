<?php
  /**
  * @version $Id: template.login.php 40 2012-11-13 16:16:37Z t864604 $
  * @package 
  * @subpackage	Templates
  */
  template_load( 'header' );	
  $action = $_GET['do'];

?>
<div class="row-fluid">
  <header id="overview" class="">
  </header>
  <div class="bg-well" style="border: 0; border-radius: 0; box-shadow: none;">
    <div class="row">
      <div class="col-md-12">
        <form class="form-horizontal" name="subform" id="subform" action="index.php" method="post" autocomplete="off" />
        <?php echo html_input_hiddens( $hiddens );?>
        <fieldset>
          <?php  if( $message ){ ?>
          <div class="alert alert-warning">
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            <h4 class="alert-heading fs-5"><?php echo string_get_word('System Message');?></h4>
            <p><?php echo $message;?></p>
          </div>
          <div class="clear"></div>
          <?php }?>
          <legend><?php echo string_get_word('Login');?></legend>
          <div class="row">

            <div class="control-group col-md-4">
              <label label-default="label-default" class="control-label"
                for="username"><?php echo string_get_word('Username');?></label>
              <div class="controls">
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-person"></i></span><input
                    class="form-control required-recover" id="username" name="username" size="16" type="text"
                    placeholder="<?php echo string_get_word('Type your username');?>" required="required" minlength="3"
                    maxlength="20" value="">
                </div>
                <p class="help-block"><?php echo string_get_word('');?></p>
              </div>
              <label label-default="label-default" class="control-label"
                for="passwd"><?php echo string_get_word('Password');?></label>
              <div class="controls">
                <div class="input-group ">
                  <span class="input-group-text"><i class="bi bi-asterisk"></i></span><input class="form-control"
                    name="passwd" id="passwd" size="16" type="password"
                    placeholder="<?php echo string_get_word('Type your password');?>" required="required"
                    maxlength="20">
                  <span class="help-inline"></span>
                </div>
              </div>
              <!-- Hidden input for reCAPTCHA token -->
			  <input type="hidden" id="recaptcha-check" name="recaptcha-check" value='<?php echo config_load('check_recaptcha') == 1 ? '0' : '1'; ?>'>
              <!-- Honeypot field: must remain empty — bots fill this in -->
              <div style="display:none" aria-hidden="true">
                <input type="text" name="url" value="" tabindex="-1" autocomplete="off">
              </div>
              <div class="controls">
                <br />
                <button id="loginBtn" type="submit" class="btn btn-success" ><?php echo string_get_word('Login');?></button>				
                <p>OR</p>
                <button type="button" class="btn btn-secondary" 
                  id="login-sso"><?php echo string_get_word('Login with TELUS SSO');?></button>
              </div>
            </div>
			
            <div class="col-md-3">
              <img width="300px" src="<?php echo template_get();?>/images/DCC_Homepage_Feature_tile_1.webp"
                class="img-thumbnail" alt="..." style="background-color: #f5f5f5;border: 0;">
            </div>

          </div>
		  <div id="general_error" class="error-box" style="width: fit-content;margin-top: 10px;"></div>
        </fieldset>
        </form>
      </div>
    </div>
  </div>
</div>
<div class="row">
  <div class="col-md-12">
    <p style="text-align:justify;color: rgb(65, 69, 71);">
      <?php echo sprintf(string_get_word('login_welcome_text'),config_load('admin_name'));?>
    </p>
  </div>
</div>
<!--/row-->

<?php template_load( 'footer' ); ?>
<?php if (config_load('check_recaptcha') == 1) { ?>
<script<?php echo app_script_nonce_attribute();?> src="https://www.google.com/recaptcha/api.js?render=<?php echo rawurlencode((string)($_SERVER['CAPTCHA_SITE_KEY'] ?? '')); ?>"></script>
<?php } ?>
<script<?php echo app_script_nonce_attribute();?> type="text/javascript">
var action = "<?php echo preg_match('/^[a-zA-Z_]+$/', $action) ? $action : ''; ?>";
var is_sso = "<?php echo (isset($_SESSION['IS_SSO'])?"true":"false");?>";
if (action === 'logout' && is_sso === "true") {
  var newWindow = window.open('https://teamsso-its04.telus.com/idp/startSLO.ping', '_blank');

  setTimeout(function() {
    if (newWindow && newWindow.closed === false) {
      window.location.replace(window.location.pathname);
      newWindow.close();
    }
  }, 2000);
}

<?php if (config_load('check_recaptcha') == 1) { ?>
function verifyReCaptchaToken(token,callback) {
  $.ajax({
    url: 'index.php?module=login&do=verify_recaptcha',
    type: 'POST',
	dataType: 'json',
    data: {
      token: token,
	  username: $('#username').val()
    },
   success: function(response) {
      callback(response);
    }
  });
}

function recursiveReCaptchaCheck(index) {
	grecaptcha.ready(function() {
		grecaptcha.execute('<?php echo $_SERVER['CAPTCHA_SITE_KEY']; ?>', {
			action: 'submit'
		  }).then(function(token) {
			//ajax verify token
        verifyReCaptchaToken(token,function (response){
				if (response.status===true) {
					//check successful, proceed with submit.
					$('#recaptcha-check').val(1);
					 $('#subform').submit();
					return true;
				}
				else if (response.status=='maxout'){
					//max tries reached.  prompt user about the failure and ask to retry
					$("#general_error").html('ReCAPTCHA failed.  Please refresh and try again.').show();
					$('#loginBtn').removeAttr('disabled');
					return false;
				}
				else if (response.status=='error'){
					//error returned.  Contact Administrator
					$("#general_error").html('Unable to login.  Please contact administrator').show();
					$('#loginBtn').removeAttr('disabled');
					return false;
				}
        else if (index >= 9) {
          $("#general_error").html('ReCAPTCHA failed. Please refresh and try again.').show();
          $('#loginBtn').removeAttr('disabled');
          return false;
        }
				return recursiveReCaptchaCheck(index + 1); // Trigger next iteration
			});
		});
	});
}
<?php } ?>

$(document).ready(function() {
  $('#login-sso').on('click', function() {
    window.location.assign('sso/login.php');
  });

	function setHeader(xhr) {
		xhr.setRequestHeader('X_API_KEY', '<?php echo config_load('ws_api_key');?>');
	}
	/* If we have an username, set the cursor in the pass field */
	if ($('#username').val() != '') {
		$('#passwd').focus();
		$('#username').blur();
	} else {
		$('#username').focus();
	}

	<?php if (config_load('check_recaptcha') == 1) { ?>
	//when submit non-SSO login, we try to get fresh reCAPTCHA token before submit
	$('#subform').on('submit',function (e) {
		if ($('#recaptcha-check').val()==0) {
			event.preventDefault(); // Stops the form from submitting normally
			$('#loginBtn').attr("disabled","disabled");
			$("#general_error").html('').hide();

			//we allow 10 tries for reCaptcha v3
			recursiveReCaptchaCheck(0);
		}
		else {
			this.submit();
		}
	});
	<?php } ?>
});

/*this function will add 'show' and 'hide' event to jquery*/
(function($) {
  $.each(['show', 'hide'], function(i, ev) {
    var el = $.fn[ev];
    $.fn[ev] = function() {
      this.trigger(ev);
      return el.apply(this, arguments);
    };
  });
})(jQuery);
</script>