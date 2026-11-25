<?php
/**
*   @version $Id: admin-users-add.php 38 2014-04-29 20:21:05Z x109829 $
*/
require_once '../includes/functions.php';

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

$vars = http_parse_incoming();
$action = 'user_save';
// Saving
if ($vars['action'] === 'user_save' || $vars['action'] === 'user_modify') {        
	if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
		http_response_code(405);
		header('Allow: POST');
		echo json_encode(array('status' => false, 'message' => LANG_GENERAL_NO_PAGE_ACCESS));
		exit();
	}

    $isValid = initInternalPage('adm_users_add', false);
	if (!$isValid || !isAdmin($_SESSION['user_id'])) {
        $return = array(
            'status'    => false,
			'message' => !$isValid ? LANG_GENERAL_NO_SESSION_AVAILABLE : LANG_GENERAL_NO_PAGE_ACCESS
        );
        echo json_encode($return);
        exit();
    }    
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		$return = array(
			'status'    => false,
			'message' => "Page token expired.  Please refresh the page and try again."
		);  
				
		echo json_encode($return);
		exit();
	}
		
	// INPUT VALIDATIONS
	$validationError = false; // To track if any validation fails
	$validationErrorMessage = []; // Array to store error messages
	
	// Fetch field values
	$valueFirstName = trim($_POST['firstname']) ?? '';
	$valueLastName = trim($_POST['lastname']) ?? '';
	$valueEmail = trim($_POST['email']) ?? '';
	$valueGroup = $_POST['group'] ?? '';
	$valueEnabled = $_POST['enabled'] ?? '';
	
	
	//check First Name
	if (!$valueFirstName) {
		$validationErrorMessage[] = 'First Name is required.';
		$validationError = true;
	}
	elseif(!preg_match("/^[a-zA-Z0-9-' ]+$/", $valueFirstName)) {
		$validationErrorMessage[] = "Invalid First Name. Only alphabets, numbers, spaces, hyphens, and apostrophes are allowed.";
		$validationError = true;
	}
	
	//check Last Name
	if (!$valueFirstName) {
		$validationErrorMessage[] = 'Last Name is required.';
		$validationError = true;
	}
	elseif(!preg_match("/^[a-zA-Z0-9-' ]+$/", $valueLastName)) {
		$validationErrorMessage[] = "Invalid Last Name. Only alphabets, numbers, spaces, hyphens, and apostrophes are allowed.";
		$validationError = true;
	}
	
	//check Email
	if (!$valueEmail) {
		$validationErrorMessage[] = 'Email is required.';
		$validationError = true;
	}
	elseif(!preg_match("/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/", $valueEmail)) {
		$validationErrorMessage[] = "Invalid Email address.";
		$validationError = true;
	}
	
	//check Group
	if (!$valueGroup) {
		$validationErrorMessage[] = 'Group is required.';
		$validationError = true;
	}
	elseif(!ctype_digit($valueGroup)) {
		$validationErrorMessage[] = 'Invalid Group selection. Please select from the drop down list.';
		$validationError = true;
	}
	
	//check Group
	if (!$valueGroup) {
		$validationErrorMessage[] = 'Group is required.';
		$validationError = true;
	}
	elseif(!ctype_digit($valueGroup)) {
		$validationErrorMessage[] = 'Invalid Group selection. Please select from the drop down list.';
		$validationError = true;
	}
	
	//check Enabled
	if(!in_array((int)$vars['enabled'], [0, 1], true)) {
		#if value is not 0 or 1, we force value to 0 (disabled)
		$vars['enabled']=0;
	}
	
	if($validationError) {
		$errorListHtml = array_map(function ($error) {
			return "<li>" . htmlspecialchars($error) . "</li>";
		}, $validationErrorMessage);
		
		$return = array(
			'status'    => false,
			'message' => "<p>Invalid Parameters</p> <ul>" . implode("", $errorListHtml) ."</ul>"
		);   
				
		echo json_encode($return);
		exit();
	}	
	
    // validate HTTP post data, if we get an error stop
    if (!validateForm(array(
        array('firstname', 's', LANG_USERS_NAME),
        array('lastname', 's', LANG_USERS_LASTNAME),
        array('email', 'm', LANG_USERS_EMAIL)
    ))) {
        setSimpleJsonReturn(false, sprintf(LANG_GENERAL_FORM_ERROR, $vars['message']));
    }
    
    //
    if ($vars['action'] === 'user_modify') {
        if (empty($vars['user'])) {
            setSimpleJsonReturn(false, LANG_GENERAL_NO_ID);
        }

        //Check for email duplication
        if (!config_load('users_mail_allow_duplicates')) {
            $sqlSELECT = "SELECT user_id FROM users WHERE email = ? AND user_id <> ?";
            $result = $DB_SECURE->query($sqlSELECT, [(string)$vars['email'], (int)$vars['user']], "si");
            if ($result->getAffectedRows() > 0) {
                setSimpleJsonReturn(false, LANG_USERS_ERROR_EMAIL_EXISTS);
            }        
        }
        //
        $update = array(           
            'group_id'  => $vars['group'],
            'firstname' => $vars['firstname'],
            'lastname'  => $vars['lastname'],
            'email'     => $vars['email'],
            'enabled'   => (int)$vars['enabled']
        );
        $build_update_result = $dbId_old->sql_build_array_secure("UPDATE", "users", $update);
        $build_update_result['query'] .= " WHERE user_id = ?";
        $build_update_result['queryParams'][] = (int)$vars['user'];
        $build_update_result['queryParamsType'] .= "i";
        
        $result = $DB_SECURE->query($build_update_result['query'], $build_update_result['queryParams'], $build_update_result['queryParamsType']);
        //
        if ($result->getAffectedRows() > 0) {
            $message = LANG_USERS_MODIFIED;
            $status = true;
			
			//check Single Login and look for existing user account with matching email address
			$_link_result = linkSingleLoginAccount($vars['email'],$_SESSION['U_SINGLE_LOGIN_SITE_ID']);	

			$message .= "<br/>".$_link_result;
        } else {
            $message = LANG_USERS_ERROR_MODIFIED;
            $status = false;
        }
        
        setSimpleJsonReturn($status, $message);                
    } elseif ($vars['action'] === 'user_save') {
        //Check for email duplication
        if (!config_load('users_mail_allow_duplicates')) {
            $sqlSELECT = "SELECT user_id FROM users WHERE email = ?";
            $result = $DB_SECURE->query($sqlSELECT, [(string)$vars['email']], "s");
            if ($result->getAffectedRows() > 0) {
                setSimpleJsonReturn(false, LANG_USERS_ERROR_EMAIL_EXISTS);
            }        
        }
        //
        $insert = array(           
            'group_id'  => $vars['group'],            
            'firstname' => $_POST['firstname'],
            'lastname'  => $_POST['lastname'],
            'email'     => $_POST['email'],
            'enabled'   => (int)$vars['enabled'],                   
            'last_activity'     => 0
        );
        $build_insert_result = $dbId_old->sql_build_array_secure("INSERT", "users", $insert);
				
        $result = $DB_SECURE->query($build_insert_result['query'], $build_insert_result['queryParams'], $build_insert_result['queryParamsType']);
        //
        if ($result->getAffectedRows() > 0) {
			$message = sprintf(LANG_USERS_CREATED, $vars['firstname'].' '.$vars['lastname']);
			
			//check Single Login and look for existing user account with matching email address
			$_link_result = linkSingleLoginAccount($_POST['email'],$_SESSION['U_SINGLE_LOGIN_SITE_ID']);	

			$message .= "<br/>".$_link_result;
			
            setSimpleJsonReturn(true, $message);
        } else {
            setSimpleJsonReturn(false, LANG_USERS_ERROR_CREATED);
        }
    }
    exit();
} else {        
    $isValid = initInternalPage('adm_users_add');
	if (!isAdmin($_SESSION['user_id'])) {
		http_response_code(403);
		exit('Access denied.');
	}
    $groups = getGroups();
    // User Information
    if ($vars['user']) {
        $action = 'user_modify';
        // Get User
        $sqlSELECT = "SELECT * FROM users WHERE user_id = ?";
        $result = $DB_SECURE->query($sqlSELECT, [(int)$vars['user']], "i");
        $userInfo = $result->findOne();
    }        
}
?>
<div id="formWrapper">
	<form name="myform" id="myform" action="pages/admin-users-add.php" method="post" autocomplete="off" />
		<input type="hidden" id="user" name="user" value="<?php echo (int)$vars['user']; ?>" class="post" />
		<input type="hidden" name="token" value="<?php echo htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>" class="post" />
		<fieldset>  
			<legend><span><?php echo LANG_USERS_BASIC_INFO;?></span></legend>  
			<ol>
				<li>  
					<label for="firstname"><?php echo LANG_USERS_FIRSTNAME;?>:<em>*</em></label>  
					<input id="firstname" name="firstname" class="post text validate['required']" type="text" value="<?php echo htmlspecialchars((string)$userInfo['firstname'], ENT_QUOTES, 'UTF-8'); ?>" />
				</li>
				<li>
					<label for="lastname"><?php echo LANG_USERS_LASTNAME;?>:<em>*</em></label>  
					<input id="lastname" name="lastname" class="post text validate['required']" type="text" value="<?php echo htmlspecialchars((string)$userInfo['lastname'], ENT_QUOTES, 'UTF-8'); ?>" />
				</li>
				<li>
					<label for="email"><?php echo LANG_USERS_EMAIL;?>:<em>*</em></label>  
					<input id="email" name="email" class="post text validate['required','email']" type="text" value="<?php echo htmlspecialchars((string)$userInfo['email'], ENT_QUOTES, 'UTF-8'); ?>" />
				</li>
				<li>
					<label for="model"><?php echo LANG_USERS_GROUP;?>:<em>*</em></label>  
					<select id="group" name="group" class="post text"/>  
					<?php foreach( $groups as $key => $value ){ ?>
						<?php $selected = ($userInfo['group_id']==$value['group_id'])?'selected':''; ?>
						<option value="<?php echo (int)$value['group_id']; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars((string)$value['group_name'], ENT_QUOTES, 'UTF-8'); ?></option>
					<?php } ?>
					</select>  
				</li>
				<li>
					<label for="enabled"><?php echo LANG_USERS_ENABLED;?>:</label>  
					<input id="enabled" name="enabled" class="post" type="checkbox" <?php echo (($userInfo['enabled'])?'checked':'') ?> />
				</li>
			</ol>
		</fieldset>	
		<fieldset class="submit">
			<input class="submit" id="submit" type="submit" value="<?php echo LANG_GENERAL_SAVE;?>" />
			<?php if( $action == 'user_modify' ){?>
				<input class="submit new" id="b_new" rel="" type="button" value="<?php echo LANG_GENERAL_ADD;?>" />
				<input class="submit delete" id="b_delete" rel="<?php echo $vars['user']?>" type="button" value="<?php echo LANG_GENERAL_DELETE;?>" />
			<?php }?>
		</fieldset>
	</form>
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
</div>
<script>
	(function() {
		const modal = document.getElementById('customModal');
		const backdrop = document.getElementById('modalBackdrop');

		// Function to open the modal
		window.openModal = function() {
			modal.classList.add('show');
			backdrop.style.display = 'block';
		};

		// Function to close the modal
		window.closeModal = function() {
			modal.classList.remove('show');
			backdrop.style.display = 'none';
		};
	})();
</script>
<script type="text/javascript">		
	var postDataName = new Array();
	var postDataValue = new Array();
	var form = {
		isFormValid: function() {
			return NativeFormValidation.validate(document.getElementById('myform'));
		}
	};
	
	function customValidation() {
    const formData = new FormData(document.forms['myform']);
    const data = Object.fromEntries(formData.entries());
		const { name, firstname, lastname, email, group, user } = data;

		let validationError =false;
		const validationErrorMessage = [];

		// Regex patterns
		const alphaRegex = /^[a-zA-Z]+$/;
		const nameRegex = /^[a-zA-Z0-9-' ]+$/; // Name with alphabets, number, spaces, hyphens, and apostrophes
		const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
		const numericRegex = /^\d+$/;
		const noSqlInjectionRegex = /^(?!.*<script.*?>).*$/i;

		// Helper function to check required fields
		const checkRequired = (field, fieldName) => {
			if (field === '' || field === null || parseInt(field) === 0) {
				validationError = true;
				validationErrorMessage.push(`${fieldName} is required.`);
				return false;
			}
			return true;
		};

		// First Name validation
		if (checkRequired(firstname, "First Name") && !nameRegex.test(firstname)) {
			validationError = true;
			validationErrorMessage.push("Invalid First name.   Only alphabets, numbers, spaces, hyphens, and apostrophes are allowed.");
		}
		
		// Last Name validation
		if (checkRequired(lastname, "Last Name") && !nameRegex.test(lastname)) {
			validationError = true;
			validationErrorMessage.push("Invalid Last name.   Only alphabets, numbers, spaces, hyphens, and apostrophes are allowed.");
		}
		
		// Email validation
		if (checkRequired(email, "Email Address") && !emailRegex.test(email)) {
			validationError = true;
			validationErrorMessage.push("Invalid Email Address.");
		}

		// Group validation
		if (checkRequired(group, "Group") && !numericRegex.test(group)) {
			validationError = true;
			validationErrorMessage.push("Invalid Group selection.  Please select from drop down list.");
		}

		// Display errors if any
		if (validationError) {
			const errorHtml = `
			<ol>
			${validationErrorMessage.map((error) => `<li>${error}</li>`).join('')}
			</ol>
			`;
			document.getElementById('modal-body').innerHTML =errorHtml;
			openModal();
			return false;
		}

    return true; // Validation passed
	}

	document.getElementById('myform').addEventListener('submit', function (event) {
		event.preventDefault();
		if (!form.isFormValid() || !customValidation()) return;

		var data = new FormData(event.currentTarget);
		data.set('action', '<?php echo $action; ?>');
		data.set('enabled', document.getElementById('enabled').checked ? '1' : '0');
		document.getElementById('spinner').style.visibility = 'visible';
		fetch('pages/admin-users-add.php', { method: 'POST', body: data, credentials: 'same-origin' })
			.then(function (response) {
				if (!response.ok) throw new Error('User save failed.');
				return response.json();
			})
			.then(function (response) {
				NativePanels.notify(response.message);
				if (response.status && data.get('action') === 'user_save') document.getElementById('myform').reset();
			})
			.catch(function () {
				NativePanels.notify('<?php echo LANG_GENERAL_INFORMATION_NOT_SENT;?>');
			})
			.finally(function () {
				document.getElementById('spinner').style.visibility = 'hidden';
			});
	});
	var newButton = document.getElementById('b_new');
	if (newButton) newButton.addEventListener('click', function () {
		NativePanels.loadMainPanel({
			element: document.getElementById('mainPanel'),
			url: 'pages/admin-users-add.php',
			title: '<?php echo LANG_USERS_ADD;?>'
		});
	});

	var deleteButton = document.getElementById('b_delete');
	if (deleteButton) deleteButton.addEventListener('click', function () {
		if (!window.confirm('<?php echo LANG_GENERAL_CONFIRM_BOX_BUTTON ?>')) return;
		var data = new URLSearchParams();
		data.set('user', deleteButton.getAttribute('rel'));
		data.set('action', 'remove');
		data.set('token', '<?php echo $_SESSION['csrf_token'];?>');
		fetch('pages/admin-users-delete.php', { method: 'POST', body: data, credentials: 'same-origin' })
			.then(function (response) { return response.json(); })
			.then(function (response) {
				NativePanels.notify(response.message);
				if (response.status) NativePanels.loadMainPanel({ element: document.getElementById('mainPanel'), url: 'pages/admin-users-list.php' });
			})
			.catch(function () {
				NativePanels.notify('<?php echo LANG_GENERAL_INFORMATION_NOT_SENT;?>');
			});
	});
</script>