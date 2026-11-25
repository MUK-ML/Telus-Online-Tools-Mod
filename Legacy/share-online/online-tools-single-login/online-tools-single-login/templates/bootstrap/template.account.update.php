<?php
/**
* @version $Id: template.account.update.php 40 2012-11-13 16:16:37Z t864604 $
* @package
* @subpackage	Templates
*/
global $data_user;
template_load( 'header' );
?>
<div class="row-fluid">
  <h3><?php echo string_get_word('Update your account information');?></h3>
  <div class="bg-well">
    <div class="row">
      <div class="col-md-12">
        <?php  if( $message ){ ?>
        <div class="alert alert-warning">
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          <h4 class="alert-heading fs-5"><?php echo string_get_word('System Message');?></h4>
          <?php echo $message;?>
        </div>
        <div class="clear"></div>
        <?php }?>
        <form class="form-horizontal" name="subform" id="subform" action="index.php" method="post" autocomplete="off" />
        <?php echo html_input_hiddens( $hiddens );?>
		<input type="hidden" name="token" value=<?php echo $_SESSION['csrf_token'];?> />
        <fieldset>
          <legend><?php echo string_get_word('Account');?></legend>
          <div class="control-group-custom">
            <label class="control-label-custom" for="username"><?php echo string_get_word('Full Name');?></label>
            <div class="controls-custom">
              <div class="input-prepend">
                <span class="add-on"><i class="bi bi-person"></i></span>
                <input class="input-large-custom" id="employee" name="employee" size="16" type="text"
                  value="<?php echo $data_user['fullname'];?>" disabled>
              </div>
            </div>
          </div>
          <div class="control-group-custom">
            <label class="control-label-custom" for="oldpass"><?php echo string_get_word('Current Password');?></label>
            <div class="controls-custom">
              <div class="input-prepend">
                <span class="add-on"><i class="bi bi-asterisk"></i></span>
                <input class="input-large-custom" name="oldpass" id="oldpass" size="16" type="password" autocomplete="new-password" readonly />
                <span class="toggle-password" style="top: 47%;"><i class="bi bi-eye-slash"></i></span>
              </div>
            </div>
          </div>
          <p id="oldpass_error" class="error-box">required</p>
          <div class="password-policy-container">
            <strong class="password-policy-label">The password must:</strong>
            <ul>
              <li id="policy_min_length">have at least 8 characters</li>
              <li id="policy_character_type">contain elements from three of the four following types of characters:
                Upper case letters, Lower case letters, Digits, Punctuation marks or other symbols</li>
              <li id="policy_personal_data">not contain your username, any part of your full name, or the name portion of your email address</li>
              <li id="policy_consecutive_characters">not contain more than 2 consecutive identical characters (e.g. 000,
                111, ddd, !!!)</li>
              <li id="policy_recent_5_password">not be one of last 5 passwords</li>
              <li id="policy_dictionary_word">not contain an exact dictionary word match (e.g. xyzword123)</li>
            </ul>
          </div>
          <div class="control-group-custom">
            <label class="control-label-custom" for="newpass"><?php echo string_get_word('New Password');?></label>
            <div class="controls-custom">
              <div class="input-prepend">
                <span class="add-on"><i class="bi bi-asterisk"></i></span>
                <input class="input-large-custom" name="newpass" id="newpass" type="password" />
                <span class="toggle-password" style="top: 36%;"><i class="bi bi-eye-slash"></i></span>
              </div>
              <div style="margin-top: 1rem;">
                <button id="generateRandomPassword" type="button" style="border:0; background:none; color:#686868; ">
                  <i class="bi bi-key"></i>
                  <span
                    style="margin-left: 0.5rem; text-decoration:underline; font-weight:700;font-size:14px; letter-spacing:0.07px;">Generate
                    password</button>
              </div>
            </div>
          </div>
          <p id="newpass_error" class="error-box">required</p>
          <div class="control-group-custom">
            <label class="control-label-custom"
              for="retypepass"><?php echo string_get_word('Retype New Password');?></label>
            <div class="controls-custom">
              <div class="input-prepend">
                <span class="add-on"><i class="bi bi-asterisk"></i></span>
                <input class="input-large-custom" name="retypepass" id="retypepass" type="password"
                  data-equals="newpass" disabled />
                <span class="toggle-password"><i class="bi bi-eye-slash"></i></span>
              </div>
            </div>
          </div>
          <p id="retypepass_error" class="error-box">required</p>
          <div class="control-group-custom">
            <div class="controls-custom">
              <br />
              <button type="button" class="btn btn-success-custom"
                id='btn-submit'><?php echo string_get_word('Save Profile');?></button>
            </div>
          </div>
        </fieldset>
        </form>
        <p id="general_error" class="error-box" style="width: fit-content"></p>
      </div>
    </div>
  </div>
</div>
<?php template_load( 'footer' ); ?>
<script<?php echo app_script_nonce_attribute();?> type="text/javascript">
function generatePassword(length = 10) {
  const upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
  const lower = 'abcdefghijklmnopqrstuvwxyz';
  const numbers = '0123456789';
  const special = '!@#$%^&*()-=+[]{}|<>?';

  // Combine all allowed characters into one string
  const allChars = upper + lower + numbers + special;

  // Function to get a random character from a string of characters
  const getRandomChar = (chars) => chars.charAt(Math.floor(Math.random() * chars.length));

  // Initialize the password with at least one character from each set
  let password = [
    getRandomChar(upper),
    getRandomChar(lower),
    getRandomChar(numbers),
    getRandomChar(special)
  ];

  // Add additional random characters from the combined set until reaching the desired length
  for (let i = 4; i < length; i++) {
    password.push(getRandomChar(allChars));
  }

  // Shuffle the array to mix the guaranteed characters
  for (let i = password.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [password[i], password[j]] = [password[j], password[i]];
  }

  // Join the array into a string to form the final password
  const finalPassword = password.join('');

  // Validate to ensure only allowed characters are present
  if (/^[A-Za-z0-9!@#$%^&*()\-=+\[\]{}|<>?]+$/.test(finalPassword)) {
    return finalPassword;
  } else {
    // In the unlikely event of an invalid character, regenerate
    return generatePassword(length);
  }
}

function checkPasswordCompliance(password, callback) {
  if (!password) {
    callback(null, { policy_all_valid: true });
    return;
  }

  $.ajax({
    url: '/single_login/api/test-password.php',
    type: 'POST',
    data: {
      password: password,
      token: $('input[name="token"]').val()
    },
    success: function(response) {
      callback(null, response);
    },
    error: function() {
      callback('Password validation could not be completed. Your session may have expired; refresh the page and try again.');
    }
  });
}

$(document).ready(function() {
  $("#oldpass").on('focus', function() {
    this.removeAttribute('readonly');
  });

  // Validate password against password policies
  $("#newpass").on('blur', function() {
    var newPassword = $(this).val();
    $("#retypepass").prop("disabled", false);

    checkPasswordCompliance(newPassword, function(error, response) {
      if (error) {
        $("#general_error").text(error).show();
        return;
      }

      Object.entries(response).forEach(function([policyName, isValid]) {
        if (isValid) {
          $(`#${policyName}`).addClass('valid').removeClass('invalid');
        } else {
          $(`#${policyName}`).addClass('invalid').removeClass('valid');
        }
      });
    });
  });

  // Password view toggle
  $(".toggle-password").on('click', function() {
    var passwordField = $(this).siblings('input');
    var type = passwordField.attr("type");

    if (type === 'password') {
      passwordField.prop('type', 'text');
      $(this).children().removeClass('bi-eye-slash').addClass('bi-eye');
    } else {
      passwordField.prop('type', 'password');
      $(this).children().removeClass('bi-eye').addClass('bi-eye-slash');
    }
  });

  $("#retypepass").on('blur', function() {
    const retypePassword = $(this).val();
    const newPassword = $("#newpass").val();

    if (newPassword === retypePassword) {
      $("#retypepass_error").hide();
    } else {
      $("#retypepass_error").html("password doesn't match").show();
    }
  })

  $("#generateRandomPassword").on('click', function() {
    const password = generatePassword(12);
    $("#newpass, #retypepass").val(password);
    $("#newpass, #retypepass").prop('type', 'text');
    $("#newpass, #retypepass").prop('disabled', false);
    $(".toggle-password").children().removeClass('bi-eye-slash').addClass('bi-eye');
    $("#newpass, #retypepass").trigger('blur');
  });

  //validate form
  $('#btn-submit').click(function(e) {
    e.preventDefault();

    //check if user wants to change password
    //if user provided old, new or retype password, then we have to validate
    var oldpass = ($('#oldpass').val() || '').trim();
    var newpass = ($('#newpass').val() || '').trim();
    var retypepass = ($('#retypepass').val() || '').trim();

    $("#oldpass_error, #newpass_error, #retypepass_error").hide();

    if (!oldpass || !newpass || !retypepass || newpass !== retypepass) {
      if (!oldpass)
        $("#oldpass_error").html("required").show();
      if (!newpass)
        $("#newpass_error").html("required").show();
      if (!retypepass)
        $("#retypepass_error").html("required").show();
      else if (newpass && newpass !== retypepass)
        $("#retypepass_error").html("password doesn't match").show();
    } else {
      checkPasswordCompliance(newpass, function(error, response) {
        if (error) {
          $("#general_error").text(error).show();
          return;
        }
        if (!response.policy_all_valid) {
          $("#general_error").html("Please ensure your password meets the required rules.").show();
          return;
        }
        $('#subform').submit();
      });
    }

  });
});
</script>