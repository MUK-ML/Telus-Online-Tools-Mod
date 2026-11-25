<?php
/**
* @version $Id: template.login.php 152 2014-08-01 16:23:37Z x119808 $
* @package 
* @subpackage	Templates
*/
header("Location: /pc/admin/index.php?module=index&do=main");
exit;
template_load( 'header' );	
?>

<div class="row-fluid">
  <header id="overview" class="">
    <h2><?php echo string_get_word('Welcome,');?></h2>
    <p class="lead"><?php echo string_get_word('Please login to your account');?></p>
  </header>
  <div class="well">
    <div class="row-fluid">
      <div class="span6">
        <form class="form-horizontal" name="subform" id="subform" action="index.php" method="post" autocomplete="off" />
        <?php echo html_input_hiddens( $hiddens );?>
        <fieldset>
          <?php  if( $message ){ ?>
          <div class="alert alert-block">
            <a class="close" data-dismiss="alert" href="#">x</a>
            <h4 class="alert-heading"><?php echo string_get_word('System Message');?></h4>
            <?php echo $message;?>
          </div>
          <div class="clear"></div>
          <?php }?>
          <legend><?php echo string_get_word('Login');?></legend>
          <div id='project_charter_login'>
            <h3>Project Charter Account</h3>
            <div class="control-group">
              <label class="control-label" for="username"><?php echo string_get_word('Username');?></label>
              <div class="controls">
                <div class="input-prepend">
                  <span class="add-on"><i class="icon-user"></i></span><input
                    class="input-large input-normal-login required-recover" id="username" name="username" size="16"
                    type="text" placeholder="<?php echo string_get_word('Type your username....');?>"
                    pattern="^[a-z][a-z]*$" minlength="5" maxlength="12" value="<?php echo http_get_var('username');?>">
                </div>
                <p class="help-block"><?php echo string_get_word('');?></p>
              </div>
              <label class="control-label" for="passwd"><?php echo string_get_word('Password');?></label>
              <div class="controls">
                <div class="input-prepend">
                  <span class="add-on"><i class="icon-asterisk"></i></span><input class="input-large input-normal-login"
                    name="passwd" id="passwd" size="16" type="password" maxlength="20">
                  <span class="help-inline"></span>
                </div>
              </div>
              <div class="controls">
                <label class="checkbox">
                  <input type="checkbox"
                    <?php echo ( (http_get_var('remember')==='on' || http_get_cookie('remember','cookie_name_public'))?'checked':'' );?>
                    name="remember" id="remember"><?php echo string_get_word('Remember me');?>
                </label>
              </div>
              <div class="controls">
                <label class="checkbox">
                  <a href="#forgot-password"
                    data-toggle="modal"><?php echo string_get_word( 'Forgot you password?' );?></a>
                </label>
              </div>
              <div class="controls">
                <br />
                <button type="submit" id='pc_login'
                  class="btn btn-success"><?php echo string_get_word('Login');?></button>
              </div>
            </div>
          </div>
          <?php if (config_load('google_login_enabled') == 1) {?>
          <h3>Google Account</h3>
          <div class="control-group">
            <div class="controls">
              <div id="gConnect">
                <button class="g-signin" data-scope="https://www.googleapis.com/auth/plus.me"
                  data-clientId="<?php echo config_load("google_client_id");?>" data-callback="onSignInCallback"
                  data-theme="dark" data-cookiepolicy="none">
                </button>
              </div>

              <div id="authOps" style="display:none;">
                <div id="profile"></div>
                <div id="pc_account_link" style="display:none;">
                  <div>
                    <b>*One-time setup</b>: Please provide your Project Charter account credential so we can link your
                    accounts together.
                  </div>
                  <br />
                  <label class="control-label" for="username"
                    style="width: 70px;text-align: left;"><?php echo string_get_word('Username');?></label>
                  <div class="controls" style="margin-left: 10px;">
                    <div class="input-prepend">
                      <span class="add-on"><i class="icon-user"></i></span><input
                        class="input-large input-google-link-account required-recover" id="link_username"
                        name="link_username" size="16" type="text"
                        placeholder="<?php echo string_get_word('Type your username....');?>" pattern="^[a-z][a-z]*$"
                        minlength="5" maxlength="12" value="<?php echo http_get_var('username');?>">
                    </div>
                    <p class="help-block"><?php echo string_get_word('');?></p>
                  </div>
                  <label class="control-label" for="passwd"
                    style="width: 70px;text-align: left;"><?php echo string_get_word('Password');?></label>
                  <div class="controls" style="margin-left: 10px;">
                    <div class="input-prepend">
                      <span class="add-on"><i class="icon-asterisk"></i></span><input
                        class="input-large input-google-link-account" name="link_passwd" id="link_passwd" size="16"
                        type="password" maxlength="20">
                      <span class="help-inline"></span>
                    </div>
                  </div>
                  <br />
                  <button class="btn btn-info"
                    id="link_google_account"><?php echo string_get_word('Link Accounts');?></button>
                  <br /><br />
                  <div class="span12 alert warning-error">If you want to login with your Project Charter account
                    credential instead of Google account, please use the button below to use Project Charter login.
                  </div>
                  <button class="btn btn-default unlink_google" id="unlink_google_btn">Project Charter Login</button>
                </div>
                <div id="google_proceed_login">
                  <button class="btn btn-success"
                    id="google_login"><?php echo string_get_word('Proceed with Google Login');?></button>

                  <br /><br />
                  <div class="alert">If you want to login with your Project Charter account credential instead of Google
                    account, please use the button below to un-link the application with your Google account.</div>
                  <button class="btn btn-default unlink_google" id="unlink_google">Un-Link Google Account</button>
                  <div id='authResult_wrapper' style='display: none;'>
                    <h2>Authentication Logs</h2>
                    <pre id="authResult"></pre>
                  </div>
                </div>
              </div>
              <br /><br />
              <div class="span12 alert alert-error hide-important" id="browser-alert-google">
                <p>
                <h3><?php echo string_get_word('Google Sign-In Compatibility');?></h3>
                <?php echo string_get_word('We have detected you are using <strong><u>Internet Explorer</u></strong> as your browser.<br/><br/>If you want to use Google Sign-In feature, please ensure: ');?>
                <br /><br />
                <ol>
                  <li><b><u>Protected Mode</u></b> is turned on. You can turn it on under <i>Setting-> Internet Options
                      -> Security -> Internet -> Enable Protected Mode [check]</i>.</li>
                  <li><b>NOTE:</b> You must restart Internet Explorer after modifying the above settings</li>
                </ol>
                </p>
              </div>
            </div>
          </div>
          <?php } ?>
        </fieldset>
        </form>
      </div>
      <div class="span6">
        <fieldset>
          <legend><?php echo string_get_word('Your account gives you access to');?></legend>
          <br />
          <p class="access hide" id="app_dit"><img style="padding:0 3px 0 0;"
              alt="<?php echo string_get_word('Device Realization Issues Tracker');?>"
              src="<?php echo html_get_template_image('icons/device.png');?>" /><?php echo string_get_word('Device Realization Issues Tracker');?>
          </p>
          <p class="access hide" id="app_ait"><img style="padding:0 3px 0 0;"
              alt="<?php echo string_get_word('App Realization Issues Tracker');?>"
              src="<?php echo html_get_template_image('icons/application.png');?>" /><?php echo string_get_word('App Realization Issues Tracker');?>
          </p>
          <p class="access hide" id="app_sit"><img style="padding:0 3px 0 0;"
              alt="<?php echo string_get_word('SIM Realization Issues Tracker');?>"
              src="<?php echo html_get_template_image('icons/sim.png');?>" width="16"
              height="16" /><?php echo string_get_word('SIM Realization Issues Tracker');?></p>
          <p class="access hide" id="app_pc"><img style="padding:0 3px 0 0;"
              alt="<?php echo string_get_word('Online Project Charter');?>"
              src="<?php echo html_get_template_image('icons/projects.png');?>" width="16"
              height="16" /><?php echo string_get_word('Online Project Charter');?></p>
          <p class="access hide" id="app_ab"><img style="padding:0 3px 0 0;"
              alt="<?php echo string_get_word('As Built Database');?>"
              src="<?php echo html_get_template_image('icons/asbuilt.png');?>" width="16"
              height="16" /><?php echo string_get_word('As Built Database');?></p>
        </fieldset>
      </div>
    </div>
  </div>
</div>
<div class="row-fluid">
  <div class="span4">
    <h2><?php echo config_load('site_application_name');?> <?php echo config_load('site_application_version');?></h2>
    <p style="text-align:justify;">
      <?php echo sprintf(string_get_word('login_welcome_text'),config_load('admin_email'),config_load('admin_name'));?>
    </p>
  </div>
  <div class="span3 alert alert-error hide-important" id="browser-alert">
    <p>
    <h3><?php echo string_get_word('Browser Compatibility');?></h3>
    <?php echo string_get_word('We have detected you are using <strong><u>Internet Explorer</u></strong> as your browser. If you want to take advantage of the full HTML5 version of this website you\'ll need to use <a href="http://habitat.tmi.telus.com/collaborate/display/myPC/Firefox" target="_blank" title="Download Firefox">download and install</a> Mozilla Firefox.');?>
    </p>
    <p>
      <?php echo string_get_word('This Online Tool is fully supported in Firefox only. Some features may not work properly in any other browser.');?>
    </p>
  </div>
</div>
<!--/row-->
<!-- Forgot Password Modal Window -->
<div class="modal hide" id="forgot-password">
  <div class="modal-header">
    <button type="button" class="close" data-dismiss="modal">x</button>
    <h3><?php echo string_get_word('Retrieve New Password');?></h3>
  </div>
  <div class="modal-body">
    <p>
      <?php echo string_get_word('To retrieve your password press the "Send Email" buttton. An email with instructions will be sent to the email under the account <span>"<strong id="username-placeholder">placeholder</strong>"</span>.</p><p><em>Note: It make take up to ten minutes to receive the email.</em>');?>
    </p>
  </div>
  <div class="modal-footer">
    <a href="#" class="btn" data-dismiss="modal"><?php echo string_get_word('Close');?></a>
    <button id="send-password" data-complete-text="<?php echo string_get_word('Email Sent');?>"
      data-loading-text="<?php echo string_get_word('Sending Email....');?>"
      class="btn btn-success"><?php echo string_get_word('Send Email');?></button>
  </div>
</div>
<!-- Forgot Password Modal Window -->
<?php template_load( 'footer' ); ?>

<script type="text/javascript">
$(document).ready(function() {
  if ($.browser.msie) {
    $('#browser-alert').removeClass('hide-important');
    $('#browser-alert-google').removeClass('hide-important');
  }

  //submit normal login form when user press enter button from these fields
  $('.input-normal-login').keypress(function(e) {
    if (e.which == 13) {
      $('#pc_login').click();
      return false;
    }
  });

  <?php if (config_load('google_login_enabled') == 1) {?>
  //submit 'link google account' form when user press enter button from these fields
  $('.input-google-link-account').keypress(function(e) {
    if (e.which == 13) {
      $('#link_google_account').click();
      return false;
    }
  });

  /**
   *	Unlink google account with PC APP
   **/
  $('.unlink_google').click(helper.unlink_google);
  <?php } ?>

  /**
   * Check username credentials and access
   */
  $('#username_disabled').blur(function(e) {
    /*Hide all access icons*/
    $('.access').addClass('hide');

    if ($('#username').val() != '') {
      /*Get user access based on typed username*/
      $.ajax({
        url: "<?php echo http_get_link( 'webservice', array('users'), '', 'permalink' );?>/" + $(
          '#username').val(),
        type: 'GET',
        crossDomain: true,
        cache: false,
        dataType: 'json',
        success: function(data) {
          $.each(data, function(i, item) {
            var pref = jQuery.parseJSON(item.preferences);
            if (pref.access === undefined) {

            } else {
              if (pref.access.dit) $('#app_dit').removeClass('hide');
              if (pref.access.ait) $('#app_ait').removeClass('hide');
              if (pref.access.sit) $('#app_sit').removeClass('hide');
              if (pref.access.ab) $('#app_ab').removeClass('hide');
              if (pref.access.pc) $('#app_pc').removeClass('hide');
            }
          });
        },
        error: function() {},
        statusCode: {
          401: function() {
            alert("Could not authenticate, please check your API Key.");
          }
        },
        beforeSend: setHeader
      });
      return false;
    }
  });

  /**
   *	Proceed with PC account
   */
  $('#pc_login').click(function(e) {
    if ($.trim($('#username').val()) == '') {
      bootbox.alert('<?php echo string_get_word('Please provide your username');?>');
      $('#username').focus();
      return false;
    } else if ($.trim($('#passwd').val()) == '') {
      bootbox.alert('<?php echo string_get_word('Please provide your password');?>');
      $('#passwd').focus();
      return false;
    }
    $('#subform').submit();
  });

  <?php if (config_load('google_login_enabled') == 1) {?>
  /**
   * Link google account to pc account
   */
  $('#link_google_account').click(function(e) {
    /*Hide all access icons*/
    $('.access').addClass('hide');

    //validate username & password
    if ($.trim($('#link_username').val()) == '') {
      bootbox.alert('<?php echo string_get_word('Please type in your username.');?>');
      return false;
    }

    if ($.trim($('#link_passwd').val()) == '') {
      bootbox.alert('<?php echo string_get_word('Please type in your password.');?>');
      return false;
    }
    
    return false;
  });
  <?php } ?>

  function setHeader(xhr) {
    xhr.setRequestHeader('X_Api_Key', '<?php echo config_load('ws_api_key');?>');
  }
  /* If we have an username, set the cursor in the pass field */
  if ($('#username').val() != '') {
    $('#passwd').focus();
    $('#username').blur();
  } else {
    $('#username').focus();
  }
  /* Recovering your password */
  $('#send-password').click(function(e) {
    var _error = false;
    var _btn = $(this);
    /*Each required field*/
    $("input.required-recover").each(function(i, obj) {
      if ($(this).val() == '') {
        bootbox.alert('<?php echo string_get_word('Please type your username.');?>');
        $(this).focus();
        _error = true;
      }
    });
    if (_error) {
      $('#forgot-password').modal('hide');
      return false;
    }
    /* Continue with submission */
    var _u_name = $('#username').val();
    var _s_ajax = true;
    _btn.button('loading');
    $.post('index.php', {
        'module': 'login',
        'do': 'recover',
        'username': _u_name,
        'ajax': _s_ajax
      },
      function(data) {
        _btn.button('complete');
      }, "json"
    )
  });
  /***/
  $('#forgot-password').modal({
    keyboard: true,
    show: false,
    backdrop: true
  });
  $('#forgot-password').on('show', function() {
    $('#username-placeholder').html($('#username').val());
  });
});
</script>
<?php if (config_load('google_login_enabled') == 1) {?>
<!-- Place this asynchronous JavaScript just before your </body> tag -->
<script type="text/javascript">
(function() {
  var po = document.createElement('script');
  po.type = 'text/javascript';
  po.async = true;
  po.src = 'https://apis.google.com/js/client:plusone.js';
  var s = document.getElementsByTagName('script')[0];
  s.parentNode.insertBefore(po, s);
})();
</script>
<?php } ?>