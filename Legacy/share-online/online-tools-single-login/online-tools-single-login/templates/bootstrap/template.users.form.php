<?php
/**
* @version $Id:
* @package 
* @subpackage	Templates
*/
global $data_project,$data_tabs;
global $data_users, $data_modules, $data_user_references,$data_sites;
global $dropdown;
$super_admin = ($_SESSION['U_GROUP_ID']==1?true:false);

#
template_load( 'header' );
?>
			<div class="">
				<form class="form" name="form-create" id="form-create" action="<?php echo http_get_link('users',array());?>" method="post">
				<?php echo html_input_hiddens( array( _Q_VAR_ID =>(int)$data_users['user_id'] ) );?>
				<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'save') );?>
				<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
				<input type="hidden" name="site_id" id="site_id" value="" />
				<input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');?>" />
				<!--BREADCRUMB-->
				<?php  if( $message ){ ?>
					<div class="alert alert-warning">
						<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
						<h4 class="alert-heading fs-5"><?php echo string_get_word('System Message');?></h4>
						<?php echo $message;?>
					</div>					
					<div class="clear"></div>
				<?php }?>	
				<ul class="breadcrumb">
					<li class="breadcrumb-item"><?php echo string_get_word('Admin Panel');?></li>
					<li class="breadcrumb-item"><a href="<?php echo http_get_link('users',array('do'=>'main'))?>"><?php echo string_get_word('Users');?></a></li>				
					<li class="breadcrumb-item"><?php echo isset($data_users['user_id']) && $data_users['user_id'] ? htmlspecialchars((string)$data_users['fullname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : string_get_word('New User');?></li>
				</ul>	
				<!--BREADCRUMB END-->
				
				<!--BUTTONS-->
				<div id="fixed-buttons" class="btn-toolbar" role="toolbar" style='padding-bottom: 10px;'>
					<button class="btn btn-primary validate me-2" name="button-save" id="button-save" type="submit" value="submit">Save</button>
					<button class="btn btn-neutral" name="button-cancel" id="button-cancel" type="submit" value="submit">Cancel</button>
				</div>
				<!--BUTTONS ENDS-->
				
				<!--USER INFORMATION-->
				<?php if ($data_users['user_id'] != null) {?>
					<div class="card mb-3">
						<div class="card-header"><?php echo string_get_word('Current User Information');?></div>
						<div class="card-body">
							<span class=""><h4><strong><?php echo htmlspecialchars((string)$data_users['fullname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></strong></h4></span>
							<p>
								<span class=""><strong><?php echo string_get_word('Account Status');?>:</strong> <b><?php echo (($data_users['enabled']=='1')?"<font color='green'>Active</font>":"<font color='red'>Inactive</font>"); ?></b></span>
							</p>
							<p>
								<span class=""><strong><?php echo string_get_word('Last Login');?>:</strong> <?php echo ($data_users['last_activity']==0?"<b><font color='red'>Never logged in</font></b>":"<font color='green'>".date_human_readable($data_users['last_activity'],"date_format_normal_time")."</font>"); ?></span>
							</p>
							<?php
								$_is_locked_out = false;
								if (!empty($data_users['locked_out_till'])) {
									$_locked_until = new DateTime($data_users['locked_out_till']);
									if (new DateTime() < $_locked_until) {
										$_is_locked_out = true;
									}
								}
							?>
							<p>
								<span class=""><strong><?php echo string_get_word('Lockout Status');?>:</strong>
								<?php if ($_is_locked_out) { ?>
									<b><font color='red'>&#128274; Locked out until <?php echo htmlspecialchars(date_human_readable(strtotime($data_users['locked_out_till']), "date_format_normal_time")); ?></font></b>
								<?php } else { ?>
									<font color='green'>&#128275; Not locked out</font>
								<?php } ?>
								</span>
							</p>
							<?php if ($_is_locked_out) { ?>
							<p>
								<button type="button" class="btn btn-danger" id="unlock-account">
									&#128275; Unlock Account
								</button>
							</p>
							<?php } ?>
						</div>
					</div>
				<?php } ?>
				<!--USER INFORMATION END-->
				
				<div class="tabbable"> <!-- Only required for left/right tabs -->
					<ul id="project-tabs" class="nav nav-tabs" role="tablist">
						<li class="nav-item" role="presentation"><a class="nav-link active" href="#tabs-summary" data-bs-toggle="tab" role="tab"><?php echo string_get_word('Account Details');?></a></li>
						<?php if ($data_users['user_id'] != null) { ?>
							<li class="nav-item" role="presentation"><a class="nav-link" href="#tabs-linked_tools" data-bs-toggle="tab" role="tab"><?php echo string_get_word('Linked Tools');?></a></li>
						<?php } ?>
					</ul>
					<div class="tab-content">
						<div class="tab-pane active" id="tabs-summary">
							<br/>
							<div class="row">
								<div class="col-md-3"><!-- LEFT SIDE-->
									<div class="form-group mb-3">
										<label for="first_name"><?php echo string_get_word('First Name');?><em class="error">*</em></label><br />
										<input class="form-control required" type="text" name="firstname" value="<?php echo htmlspecialchars((string)$data_users['firstname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" id="first_name" alt="<?php echo string_get_word('Please provide the <b>First Name</b>.');?>" />
									</div>
									<div class="form-group mb-3">
										<label for="last_name"><?php echo string_get_word('Last Name');?><em class="error">*</em></label><br />
										<input class="form-control required" type="text" name="lastname" value="<?php echo htmlspecialchars((string)$data_users['lastname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" id="last_name" alt="<?php echo string_get_word('Please provide the <b>Last Name</b>.');?>" />
									</div>
									<div class="form-group mb-3">
										<label for="role"><?php echo string_get_word('Role');?><em class="error"></em></label><br />
										<input class="form-control" type="text" name="role" value="<?php echo htmlspecialchars((string)$data_users['role'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" id="role" alt="<?php echo string_get_word('Please provide the <b>Role</b>.');?>" />
									</div>										
									<div class="form-group mb-3">
										<label for="email"><?php echo string_get_word('Email Address');?><em class="error">*</em></label><br />
										<input class="form-control required" type="text" name="email" value="<?php echo htmlspecialchars((string)$data_users['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" id="email" alt="<?php echo string_get_word('Please provide the <b>Email Address</b>.');?>" />
									</div>
									<div class="form-group mb-3">
										<label for="phone"><?php echo string_get_word('Phone Number');?><em class="error"></em></label><br />
										<input class="form-control" type="text" name="phone" value="<?php echo htmlspecialchars((string)$data_users['phone'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" id="phone" alt="<?php echo string_get_word('Please provide the <b>Phone Number</b>.');?>" />
									</div>	
									<div class="form-group mb-3">
										<label for="enabled"><?php echo string_get_word('Account Enabled');?><em class="error">*</em></label><br />
										<select id="enabled" name="enabled" class="form-select required" alt="<?php echo string_get_word('Please choose an option for <b>Account Status</b>.');?>" >
											<?php foreach( $dropdown['yes_no'] as $_id => $_data ) {?>
												<option value="<?php echo $_id;?>"<?php echo ( ($_id==$data_users['enabled'])?'selected':'');?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
											<?php }?>							
										</select>
									</div>											
								</div><!-- ENDS LEFT SIDE-->
								
								<div class="col-md-3"><!-- MIDDLE SIDE-->
									<div class="form-group mb-3">
										<label for="user_name"><?php echo string_get_word('User Name');?><?php if (strtolower(substr(trim((string)($data_users['email'] ?? '')), strrpos(trim((string)($data_users['email'] ?? '')), '@') + 1)) !== 'telus.com' && $data_users['user_id'] == null) {?><em class="error">*</em><?php } ?></label><br />
										<input class="form-control<?php if (strtolower(substr(trim((string)($data_users['email'] ?? '')), strrpos(trim((string)($data_users['email'] ?? '')), '@') + 1)) !== 'telus.com' && $data_users['user_id'] == null) {?> required<?php } ?>" type="text" name="username" value="<?php echo htmlspecialchars((string)$data_users['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" id="user_name" alt="<?php echo string_get_word('Please provide the <b>User Name</b>.');?>"<?php if ($data_users['user_id'] != null) {?> readonly='' <?php } ?>/>
									</div>
									<div class="form-group mb-3">
									<?php if ($data_users['user_id'] == null) {?> 
										<label for="password" id="padding" style="padding-right:5px;"><?php echo string_get_word('Temporary Password');?><em class="error">*</em></label>
										<button id="generateRandomPassword" type="button" style="border:0; background:none; color:#686868; ">
											<i class="bi bi-key"></i>
											<span style="margin-left: 0.5rem; text-decoration:underline; font-weight:700;letter-spacing:0.07px;">Generate
											password
										</button>
										<br />
										<input class="form-control required" readonly type="text" name="secretword" value="" id="password" alt="<?php echo string_get_word('Please provide the <b>Password</b>.');?>"/>
									<?php } else { ?>
										<label for="password" id="padding" style="padding-right:5px;"><?php echo string_get_word('Change Password');?></label><em class="error" id="errorpass" style="display: none;">*</em>
										<label class="radio"><input type="radio" name="optionsRadios" id="optionsRadios1" value="Yes"><?php echo string_get_word('Yes');?></label>
										<label class="radio"><input type="radio" name="optionsRadios" id="optionsRadios2" value="No" checked><?php echo string_get_word('No');?></label>
										<input class="form-control" style="margin-top: 1px;" type="text" name="secretword" value="" id="password" alt="<?php echo string_get_word('Please provide the <b>Password</b>.');?>" readonly=''/>	
									<?php }?>
									</div>								
									<div class="form-group mb-3">
										<label for="group"><?php echo string_get_word('Group');?><em class="error">*</em></label><br />
										<select id="group" name="group" class="form-select required" alt="<?php echo string_get_word('Please select a <b>Group</b>.');?>" >
											<option value=""><?php echo string_get_word('Select from the list');?></option>
											<?php foreach( $dropdown['data_groups'] as $_id=>$_data ){
												#only allow super admin user to assign another account as super admin
												if ($_id!=1 OR ($_id==1 AND ($super_admin OR $data_users['group_id']==1))) {
											?>
													<option value="<?php echo (int)$_id;?>" <?php echo ( ($_data['group_id']==$data_users['group_id'])?'selected':'' );?>><?php echo htmlspecialchars((string)$_data['group_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?><?php echo string_get_word('system_white_space');?></option>
											<?php 
												}
											}?>
										</select>
									</div>						
								</div><!-- ENDS MIDDLE SIDE-->
							
								<div class="col-md-6"><!-- RIGHT SIDE-->
									<div class="row">
										<h4 id="preferences"><?php echo string_get_word('Custom Permissions');?></h4>
										<div class="form-group mb-3">
											<label for="admin_access"><?php echo string_get_word('Admin Access');?><em class="error"></em></label><br />
											<div class="col-md-3">
												<select id="admin_access" name="admin_access" class="form-select required" alt="<?php echo string_get_word('Please choose an option for <b>Admin Access</b>.');?>" <?php echo ($super_admin?'':'disabled');?> >
													<?php foreach( $dropdown['yes_no'] as $_id=>$_data ){?>
													<option value="<?php echo $_id;?>" <?php echo (($_id==$data_users['admin_access'])?'selected':'' );?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
													<?php }?>							
												</select >
											</div>
											<?php if (!$super_admin) { ?>
												<input type='hidden' name='admin_access' value='<?php echo $data_users['admin_access'];?>' />
											<?php } ?>
										</div>								
									</div>		
								</div><!-- End RIGHT SIDE-->
							</div><!-- End row-fluid -->
						</div><!-- End TAB SUMMARY -->		
						<?php if ($data_users['user_id'] != null) { ?>
							<div class="tab-pane" id="tabs-linked_tools">
								<br/>
								<button type="button" class="btn btn-primary me-2 user-link-action" data-user-action="link_all"><i class="bi bi-link-45deg"></i> Link all tools by Email Address</button>
								<button type="button" class="btn btn-neutral user-link-action" data-user-action="unlink_all"><i class="bi bi-slash-circle"></i> Unlink all tools</button>
								<br/><br/>
								<div class="row">
									<div class="col-md-12"><!-- FULL SCREEN-->
										<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
											<thead>
												<th width="3%" class="center"><input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" /></th>
												<th width="20%" class="">Tool</th>
												<th width="50%" class="">Linked Acount</th>
												<th width="" class="center"><a href="#"><?php echo string_get_word('Actions');?></a></th>
											</thead>
											<tbody id="content-grid" name="content-grid">	
												<?php
													foreach($data_sites AS $_site_id => $_site_data) { 
														if ($_site_data['enabled']==1) {
												?>
													<tr>
														<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_site_data['site_id'];?>" class="sel-all" value="<?php echo $_site_data['site_id'];?>" /></td>
														<td class="link pointer <?php echo $_class;?>" id=""><?php echo htmlspecialchars((string)$_site_data['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></td>
														<td class="link pointer <?php echo $_class;?>" id="">
															<?php if (isset($data_user_references['SITE'][$_site_id]['link_id'])) { ?>
															<div class="row">
																<div class="col-md-2">
																	User ID: <?php echo $data_user_references['SITE'][$_site_id]['link_id'];?>
																</div>
																<div class="col-md-4">
																Name: <?php echo htmlspecialchars((string)$data_user_references['SITE'][$_site_id]['firstname'].' '.$data_user_references['SITE'][$_site_id]['lastname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>
																</div>
																<div class="col-md-6">
																Email: <?php echo htmlspecialchars((string)$data_user_references['SITE'][$_site_id]['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>
																</div>
															</div>
															<?php } ?>
														</td>
														<td class="center <?php echo $_class;?>" id="">								
															<div class='float-end' style='width: 90%;'>
															<div class="btn-group">									  
																<button type="button" data-bs-toggle="dropdown" aria-expanded="false" class="btn btn-primary"><i class="bi bi-list"></i> Actions</button>
																	<a href="#" data-bs-toggle="dropdown" class="btn btn-primary dropdown-toggle"></a>
																<ul class="dropdown-menu" role="menu" style="text-align: left;">
																	<?php if (!isset($data_user_references['SITE'][$_site_id]['link_id'])) { ?>
																		<li><button type="button" class="dropdown-item user-link-action" data-user-action="link_tool" data-site-id="<?php echo (int)$_site_id;?>"><i class="bi bi-link-45deg"></i> Link by Email Address</button></li>
																	<?php } else { ?>
																		<li><button type="button" class="dropdown-item user-link-action" data-user-action="unlink_tool" data-site-id="<?php echo (int)$_site_id;?>"><i class="bi bi-trash"></i> Unlink</button></li>
																	<?php } ?>
																</ul>
															</div>
															</div>
														</td>
													</tr>
													<?php 
														}
													} ?>
											</tbody>
										</table>
									</div><!-- ENDS LEFT SIDE-->
									
									
								</div><!-- End row-fluid -->
							</div><!-- End TAB linked Tools -->		
						<?php } ?>
				  </div><!-- End TAB Content -->		
			  </div><!-- End Tabbable -->		
		  </div><!-- End Class -->						
			<?php template_load( 'footer' );?>
			
<script<?php echo app_script_nonce_attribute();?>>

$(document).ready(function(){
	
	//-----------------------------------------
	// Ajax: Auto generating the username
	//-----------------------------------------
	if ($("#user_name").val() == "") {
		$("#last_name,#first_name").blur(function() {
			if ($("#first_name").val() != "" && $("#last_name").val() != "") {
				/*call this javascript when first name and last name fields are not empty*/
				 $.ajax({
					url: "<?php echo http_get_link('users',array('do'=>'get_username','firstname'=>'" + $("#first_name").val() + "','lastname'=>'" + $("#last_name").val() + "'));?>",
					type: 'GET',
					dataType: 'text',
					success: function( data ) { 
						$('#user_name').val(data);
					}
				});
			}
		});
	}
	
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
	
	$(function() {
		$('#unlock-account').on('click', function() {
			if (!confirm('Unlock this account?')) {
				return;
			}
			$('#<?php echo _Q_VAR_ACTION;?>').val('unlock');
			$('#<?php echo _Q_VAR_TASK;?>').val('');
			HTMLFormElement.prototype.submit.call(document.getElementById('form-create'));
		});
		$('.user-link-action').on('click', function() {
			const form = document.getElementById('form-create');
			$('#<?php echo _Q_VAR_ACTION;?>').val($(this).data('user-action'));
			$('#<?php echo _Q_VAR_TASK;?>').val('');
			$('#site_id').val($(this).data('site-id') || '');
			HTMLFormElement.prototype.submit.call(form);
		});
		
		$("#generateRandomPassword").on('click', function() {
			const password = generatePassword(12);
			$("#password").val(password);
		 });
		
		//-----------------------------------------
		// For password change
		//-----------------------------------------
		$("#optionsRadios1,#optionsRadios2").on('click', function( ) {

	    if ( $(this).val() == "Yes" ) {
				const password = generatePassword(12);
				$('#password').val(password);
				$('#password').removeAttr('readonly');
				//$('#password').removeAttr('readonly');
				$('#password').addClass('required');
				$('#padding').css('padding-right', '0px');
				$('#errorpass').show();			
	    } else if( $(this).val() == "No" ) {
	    	$('#password').attr('readonly', 'readonly');
	    	$('#password').removeClass('required');
	    	$('#padding').css('padding-right', '5px');
	    	$('#errorpass').hide();
	    	$('#password').val("");
	    }
		});

		//-----------------------------------------
		// Save button
		//-----------------------------------------
		$('.button-save').each(function() { 
			$(this).click(function( e ) {
				var _selection=false;
				$('#<?php echo _Q_VAR_TASK;?>').val('save');
				$('#form-create').submit();
				return false;
			});
		});
		
		//-----------------------------------------
		// Cancel button
		//-----------------------------------------
		$('#button-cancel').click(function( e ) {			
			$('#<?php echo _Q_VAR_ACTION;?>').val('main');
			$('#form-create').submit();
		});
		
		//-----------------------------------------
		// Validate data
		//-----------------------------------------
		$('.validate').click(function(e) { 
			e.preventDefault();
			$('#<?php echo _Q_VAR_TASK;?>').val('submit');
			$('#<?php echo _Q_VAR_ACTION;?>').val('save');

			let validationError = false;
			const validationErrorMessage = [];

			// Form fields
			const firstName = $("#first_name").val().trim();
			const lastName = $("#last_name").val().trim();
			const userRole = $("#role").val().trim();
			const emailAddress = $("#email").val().trim();
			const phoneNumber = $("#phone").val().trim();
			const accountEnabled = $("#enabled").val().trim();
			const username = $("#user_name").val().trim();
			const password = $("#password").val().trim();
			const userGroup = $("#group").val().trim();
			const adminAccess = $("#admin_access").val().trim();

			// Regex patterns
			const nameRegex = /^[a-zA-Z0-9-' ]+$/;
			const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
			const phoneRegex = /^\d{10}$/;
			const roleRegex = /^[a-zA-Z0-9-' ]+$/;
			const usernameRegex = /^[a-zA-Z0-9]+$/;

			// Helper function to check required fields
			const checkRequired = (field, fieldName) => {
				if (!field) {
					validationError = true;
					validationErrorMessage.push(`${fieldName} is required.`);
					return false;
				}
				return true;
			};

			// First name validation
			if (checkRequired(firstName, "First name") && !nameRegex.test(firstName)) {
				validationError = true;
				validationErrorMessage.push("Invalid first name. Only alphabets, spaces, hyphens, and apostrophes are allowed.");
			}

			// Last name validation
			if (checkRequired(lastName, "Last name") && !nameRegex.test(lastName)) {
				validationError = true;
				validationErrorMessage.push("Invalid last name. Only alphabets, spaces, hyphens, and apostrophes are allowed.");
			}

			// Optional fields
			// Role validation
			if (userRole && !roleRegex.test(userRole)) {
				validationError = true;
				validationErrorMessage.push("Invalid role. Only alphabets, spaces, hyphens, and apostrophes are allowed.");
			}

			// Email validation
			if (checkRequired(emailAddress, "Email address") && !emailRegex.test(emailAddress)) {
				validationError = true;
				validationErrorMessage.push("Invalid email address.");
			}

			// Phone number validation
			if (phoneNumber && !phoneRegex.test(phoneNumber)) {
				validationError = true;
				validationErrorMessage.push("Invalid phone number. Must be exactly 10 digits.");
			}

			// Account enabled validation
			if (checkRequired(accountEnabled, "Account enabled") && accountEnabled !== "0" && accountEnabled !== "1") {
				validationError = true;
				validationErrorMessage.push("Invalid value for account enabled. Please select Yes/No");
			}

			// Username validation — required only for new non-SSO users
			const isNewUser = <?php echo ((int)($data_users['user_id'] ?? 0) === 0 ? 'true' : 'false'); ?>;
			const isSSOEmail = emailAddress.toLowerCase().endsWith('@telus.com');
			if (isNewUser && !isSSOEmail) {
				if (checkRequired(username, "Username") && !usernameRegex.test(username)) {
					validationError = true;
					validationErrorMessage.push("Invalid username. No spaces or special characters are allowed.");
				}
			} else if (isNewUser && isSSOEmail && username) {
				if (!usernameRegex.test(username)) {
					validationError = true;
					validationErrorMessage.push("Invalid username. No spaces or special characters are allowed.");
				}
			}
			// Existing users: username is readonly, skip validation
			
			// User group validation
			if (checkRequired(userGroup, "User group") && !/^\d+$/.test(userGroup)) {
				validationError = true;
				validationErrorMessage.push("Invalid user group. Please select from drop down list.");
			}

			// Admin access validation
			if (checkRequired(adminAccess, "Admin access") && adminAccess !== "0" && adminAccess !== "1") {
				validationError = true;
				validationErrorMessage.push("Invalid value for admin access. Please select Yes/No");
			}

			checkPasswordCompliance(password, function(error, result) {
				if (error) {
					appModalAlert(error);
					return;
				}

				// Password is required for new non-TELUS users
				if (isNewUser && !isSSOEmail && !password) {
					validationError = true;
					validationErrorMessage.push("Password is required for non-TELUS users.");
				}

				if(password && !result?.policy_all_valid) {
					validationError = true;
					validationErrorMessage.push(`Invalid Password. <ul>
							<li>have at least 8 characters</li>
							<li>contain elements from three of the four following types of characters: Upper case letters, Lower case letters, Digits, Punctuation marks or other symbols</li>
							<li>not contain your username, any part of your full name, or the name portion of your email address</li>
							<li>not contain more than 2 consecutive identical characters (e.g. 000, 111, ddd, !!!)</li>
							<li>not be one of last 5 passwords</li>
							<li>not contain an exact dictionary word match (e.g. xyzword123)</li>
					</ul>`);
				}

				if (validationError) {
					const errorHtml = `
						<h3>Validation error:</h3>
						<hr/>
						<ol style="display: flex; flex-direction: column; gap: 1rem; padding-left: 25px; padding-top: 10px;">
							${validationErrorMessage.map((error) => `<li style="font-size: 16px;">${error}</li>`).join('')}
						</ol>
					`;
					appModalAlert(errorHtml);
					return;
				}
				
				$.ajax({
					url: "<?php echo http_get_link('users',array('do'=>'check_username','username'=>'" + $("#user_name").val() + "'));?>",
					type: 'GET',
					dataType: 'text',
					success: function( data ) { 
						if (data == true && !$("#user_name").is('[readonly]') ) {
							appModalAlert("Username '" + $('#user_name').val() + "' already exists in the database. Please try another username.", function() {$("#user_name").focus();});
							return false;
						} else {
							$('#form-create').submit();
						}
					}
				});
				
			});
		});
	});
});

//------------------------------------------------
//	Function to Validating the email address
//	@param emailAddress
//	@return true if it's a valid email address
//------------------------------------------------
function isValidEmailAddress(emailAddress) {
    var pattern = new RegExp(/^((([a-z]|\d|[!#\$%&'\*\+\-\/=\?\^_`{\|}~]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])+(\.([a-z]|\d|[!#\$%&'\*\+\-\/=\?\^_`{\|}~]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])+)*)|((\x22)((((\x20|\x09)*(\x0d\x0a))?(\x20|\x09)+)?(([\x01-\x08\x0b\x0c\x0e-\x1f\x7f]|\x21|[\x23-\x5b]|[\x5d-\x7e]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])|(\\([\x01-\x09\x0b\x0c\x0d-\x7f]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF]))))*(((\x20|\x09)*(\x0d\x0a))?(\x20|\x09)+)?(\x22)))@((([a-z]|\d|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])|(([a-z]|\d|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])([a-z]|\d|-|\.|_|~|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])*([a-z]|\d|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])))\.)+(([a-z]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])|(([a-z]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])([a-z]|\d|-|\.|_|~|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])*([a-z]|[\u00A0-\uD7FF\uF900-\uFDCF\uFDF0-\uFFEF])))\.?$/i);
    return pattern.test(emailAddress);
};

//------------------------------------------------
//	Function to check if a string contains spaces
//	@param target string "s"
//	@return true if the string contains spaces.
//------------------------------------------------
function containSpaces(s) {
    return s.indexOf(' ') >= 0;
};

//------------------------------------------------
// Purpose: 
// if we've scrolled more than the navigation, 
// change its position to fixed to stick to top,
// otherwise change it back to relative
//------------------------------------------------
$(function() { 
	// grab the initial top offset of the navigation
	var sticky_navigation_offset_top = $('#fixed-buttons').offset().top;   
	// our function that decides weather the navigation bar should have "fixed" css position or not.
	var sticky_navigation = function(){
		var scroll_top = $(window).scrollTop(); // our current vertical position from the top         

		if (scroll_top > sticky_navigation_offset_top) {
			$('#fixed-buttons').addClass('subnav-fixed');
			$('#pct_progress').css('width','85%');
		} else {
			$('#fixed-buttons').removeClass('subnav-fixed');
			$('#pct_progress').css('width','100%');
		}  
	};     
	// run our function on load
	sticky_navigation();     
	// and run it again every time you scroll
	$(window).scroll(function() {
			 sticky_navigation();
	}); 
});
</script>