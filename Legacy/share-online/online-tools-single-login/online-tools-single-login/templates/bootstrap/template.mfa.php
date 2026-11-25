<?php
  /**
  * @version $Id: template.login.php 40 2012-11-13 16:16:37Z t864604 $
  * @package 
  * @subpackage	Templates
  */
  template_load( 'header' );	
  $action = $_GET['do'];
  $error = $_GET['error'];
  $resendCooldownSeconds = max(0, (int)($_SESSION['MFA_RESEND_AVAILABLE_AT'] ?? time()) - time());
  $error_message = '';
  if($error === 'expired') {
    $error_message = "The 2FA code has expired. Please generate a new one and try again.";
  } else if($error === 'invalid') {
    $error_message = "The 2FA code you entered is invalid. Please generate a new one and try again.";
  } else if($error === 'mailError') {
    $error_message = "Error occurred while sending the 2FA code.";
  }
?>
<div style="padding: 5rem 0 15rem 0;">
  <header id="overview" class=""></header>
  <div style="width: 50%; margin: 0 auto;">
    <div style="border: 0; border-radius: 0; box-shadow: none;">
      <h2 style="text-align:center; margin-bottom: 2rem;">Two-factor Authentication</h2>
      <form class="mfa-form" name="mfa-form" id="mfa-form" action="index.php?module=login&do=mfa_process" method="post"
        autocomplete="off">
        <h4>Authentication Code</h3>
          <p>Enter the 6-digit code that you received in your email</p>
          <div class="mfa-code-main">
            <input type="text" maxlength="1" class="mfa-input" id="mfa-input-1" value="">
            <input type="text" maxlength="1" class="mfa-input" id="mfa-input-2" value="">
            <input type="text" maxlength="1" class="mfa-input" id="mfa-input-3" value="">
            <input type="text" maxlength="1" class="mfa-input" id="mfa-input-4" value="">
            <input type="text" maxlength="1" class="mfa-input" id="mfa-input-5" value="">
            <input type="text" maxlength="1" class="mfa-input" id="mfa-input-6" value="">
          </div>
          <input type="hidden" id="mfa_code" name="mfa_code" value="" />
      <input type='hidden' id='mfa-csrf-token' name='csrf_token' value='<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>' />
          <button id="mfa_verify" class="btn btn-success-custom" type="submit" disabled>Verify</button>
          <?php if($error_message) { ?>
          <div class="mfa-error">
            <?php echo $error_message; ?>
          </div>
          <?php } ?>
      </form>
    </div>
    <p style="text-align:center; margin-top: 2rem">Didn't receive the email? <button id="resend-mfa" type="button"
      class="button-link" aria-describedby="resend-countdown"<?php echo $resendCooldownSeconds > 0 ? ' disabled' : ''; ?>>Resend code</button></p>
    <p id="resend-countdown" role="status" aria-live="polite" style="text-align:center; margin-top: .5rem;"></p>
    <div class="mfa-success">
      Your new 2FA code has been sent to your email address
    </div>
  </div>
</div>
<!--/row-->
<!-- Forgot Password Modal Window -->
<?php template_load( 'footer' ); ?>
<script<?php echo app_script_nonce_attribute();?> type="text/javascript">
$(document).ready(function() {
  var resendTimer = null;
  var resendPermanentlyDisabled = false;

  function formatCooldown(seconds) {
    var minutes = Math.floor(seconds / 60);
    var remainingSeconds = seconds % 60;
    return String(minutes).padStart(2, '0') + ':' + String(remainingSeconds).padStart(2, '0');
  }

  function startResendCooldown(seconds) {
    var remaining = Math.max(0, parseInt(seconds, 10) || 0);
    var $button = $('#resend-mfa');
    var $status = $('#resend-countdown');

    if (resendTimer) {
      clearInterval(resendTimer);
      resendTimer = null;
    }

    if (remaining <= 0) {
      if (!resendPermanentlyDisabled) {
        $button.prop('disabled', false).text('Resend code');
        $status.text('');
      }
      return;
    }

    $button.prop('disabled', true).text('Resend code (' + formatCooldown(remaining) + ')');
    $status.text('You can request another code in ' + formatCooldown(remaining) + '.');
    resendTimer = setInterval(function() {
      remaining -= 1;
      if (remaining <= 0) {
        clearInterval(resendTimer);
        resendTimer = null;
        if (!resendPermanentlyDisabled) {
          $button.prop('disabled', false).text('Resend code');
          $status.text('You can request another code now.');
        }
        return;
      }
      $button.text('Resend code (' + formatCooldown(remaining) + ')');
      $status.text('You can request another code in ' + formatCooldown(remaining) + '.');
    }, 1000);
  }

  startResendCooldown(<?php echo (int)$resendCooldownSeconds;?>);

  // Focus on the first input when the page loads
  $('#mfa-input-1').focus();

  // Handle input events on all 2FA input fields
  $('.mfa-input').on('input', function() {
    $(".mfa-error").hide();

    // Move to the next input if there's a value
    if ($(this).val().length === 1) {
      $(this).next('.mfa-input').focus();
    }

    // Concatenate all input values
    let code = '';
    $('.mfa-input').each(function() {
      code += $(this).val();
    });

    // Set the concatenated code to the hidden input field
    $('#mfa_code').val(code);

    // Enable or disable the verify button based on the length of the code
    if (code.length === 6) {
      $('#mfa_verify').prop('disabled', false);
    } else {
      $('#mfa_verify').prop('disabled', true);
    }
  });

  // Handle backspace key press to move to the previous input
  $('.mfa-input').on('keydown', function(e) {
    if (e.key === 'Backspace' && $(this).val() === '') {
      $(this).prev('.mfa-input').focus();
    }
  });

  $('#resend-mfa').click(function() {
    if ($(this).prop('disabled') || resendPermanentlyDisabled) {
      return;
    }
    // Disable immediately; the server remains authoritative if the request fails or races.
    startResendCooldown(30);
    $('.mfa-error').hide();
    $('.mfa-success').hide();

    $.ajax({
      url: '/single_login/index.php?module=login&do=resend_mfa',
      type: 'POST',
      dataType: 'json',
      data: {
        csrf_token: $('#mfa-csrf-token').val()
      },
      success: function(response) {
        $(".mfa-error").hide();
        $(".mfa-success").text(response.message);
        $(".mfa-success").show();
        startResendCooldown(response.retry_after || 0);
      },
      error: function(xhr) {
        $(".mfa-success").hide();
        var response = xhr.responseJSON || {};
        $(".mfa-error").text(response.message || 'Unable to resend the code. Please try again later.').show();
        if (response.resend_limit_reached) {
          resendPermanentlyDisabled = true;
          if (resendTimer) {
            clearInterval(resendTimer);
            resendTimer = null;
          }
          $('#resend-mfa').prop('disabled', true).text('Resend limit reached');
          $('#resend-countdown').text('Please sign in again to receive a new code.');
        } else if (typeof response.retry_after === 'number' && response.retry_after > 0) {
          startResendCooldown(response.retry_after);
        }
      }
    });
  });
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