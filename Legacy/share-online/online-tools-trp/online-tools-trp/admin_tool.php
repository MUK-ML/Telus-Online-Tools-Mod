<?php
include("configuration.php"); 
require_once('database/database.php');
//start session
Start_Session();

//check if session is active
CheckSession();

// This endpoint exposes account management and TRP version import actions.
// Admin menu visibility is only a UI restriction, so enforce the role here too.
if ((int)($_SESSION['user_type'] ?? 0) !== 1) {
	http_response_code(403);
	exit('Forbidden');
}

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();
	
//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

// Device leads choose a lab; external-lab groups use their own group ID.
$resolveExternalLab = static function ($accountType, $selectedLab) use ($DB_SECURE, $user_type_table) {
	$result = $DB_SECURE->query("SELECT tester_type FROM {$user_type_table} WHERE user_type_id = ?", [(int)$accountType], 'i');
	$group = $result->findOne();
	if (!$group) {
		return 0;
	}
	if ((int)$accountType === 2) {
		return $selectedLab;
	}
	return ($group['tester_type'] ?? '') === ',2,4,' ? (int)$accountType : 0;
};

	
//if check=1, update user page transition preference
if ($_POST['check'] == 1) {    
	$updateSQL = "UPDATE {$user_table} SET page_transition = ? WHERE user_id = ?";
	$sqlParams = [(int)$_POST['page_trans'], (int)$_POST['user_id']];
	$sqlParamsType = "ii";
	
	if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
			die('Error: ' . $DB_SECURE->getError());
	} else {
			echo "updated";    //project updated successfully
	}
}
elseif ($_POST['check'] == 2) {    //if check=2, return user account search
	$sqlSELECT = "SELECT u.*, ut.display_name AS accountType
								FROM {$user_table} AS u
								LEFT JOIN {$user_type_table} AS ut ON u.user_type = ut.user_type_id";
	
	$sqlParams = [];
	$sqlParamsType = "";
	
	if ($_POST['searchType'] == "userName") {
			$sqlSELECT .= " WHERE u.display_name LIKE ?";
			$sqlParams[] = "%" . $_POST['searchVal'] . "%";
			$sqlParamsType .= "s";
	} else {
			$searchVal_arr = explode(",", substr($_POST['searchVal'], 0, -1));
			$placeholders = implode(',', array_fill(0, count($searchVal_arr), '?'));
			$sqlSELECT .= " WHERE user_type IN ({$placeholders})";
			$sqlParams = $searchVal_arr;
			$sqlParamsType = str_repeat("i", count($searchVal_arr));
	}
	
	$sqlSELECT .= " ORDER BY u.display_name";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$rows = $result->findAll();

	echo "<table class='projectInfo' cellspacing='0'>";
	echo "<thead>";
	echo "<tr class='col_name'>";
	echo "<th class='center_l'>&nbsp;</th>";
	echo "<th width='250'>Name</th>";
	echo "<th width='250'>User Type</th>";
	echo "<th width='250'>E-mail</th>";
	echo "<th colspan='2'>Status</th>";
	echo "<th class='center_r'>&nbsp;</th>";
	echo "</tr></thead>";
	
	if (count($rows) > 0) {
			foreach($rows as $row) {
					echo "<tr><td class='center_l'>&nbsp;</td>";
					echo "<td class='even'>" . htmlspecialchars($row['display_name']) . "</td>";
					echo "<td class='even'>" . htmlspecialchars($row['accountType']) . "</td>";
					echo "<td class='even'>" . htmlspecialchars($row['email']) . "</td>";
					echo "<td class='even'>";
					echo ($row['account_status'] == 1) ? "Active" : "Inactive";
					echo "</td>";
					echo "<td class='even'>";
					echo "<div id='edit_user_Btn-" . $row['user_id'] . "' style='float: right;'>";
					echo "<span class='ds' style=''>";
					echo "<span class='lsbb'>";
					echo "<input class='lsb' type='button' value='Edit'>";
					echo "</span>";
					echo "</span>";
					echo "</div>";
					echo "<td class='center_r'>&nbsp;</td>";
					echo "</tr>";
			}
	} else {
			echo "<tr><td class='center_l'>&nbsp;</td>";
			echo "<td class='even' colspan='4' style='text-align: center;'>No Match</td>";
			echo "<td class='center_r'>&nbsp;</td>";
			echo "</tr>";
	}
	echo "</table>";
}
elseif ($_POST['check'] == 3) {    //if check=3, edit user account
	$sqlSELECT = "SELECT * FROM {$user_table} WHERE user_id = ?";
	$sqlParams = [(int)$_POST['user_id']];
	$sqlParamsType = "i";
	
	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	
	//hidden user_ID DIV
	echo "<div id='edit_account_id' style='display: none;'>" . (int)$_POST['user_id'] . "</div>";
	echo "<input type='hidden' id='token' value='" . htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') . "' />";
	
	//update status table
	echo "<table class='status_table' cellspacing='0'>";
	echo "<tr>";
	echo "<td id='update_status' class='update_status' style='display: none;'></td>";
	echo "</tr>";
	echo "</table>";
	
	//user info table
	echo "<table class='editUser' cellspacing='0'>";
	
	//name
	echo "<tr>";
	echo "<th class='row_name'>Name</th>";
	echo "<td class='input_data'>" . htmlspecialchars($row['display_name']) . "</td>";
	echo "</tr>";
	
	//email
	echo "<tr>";
	echo "<th class='row_name'>E-mail</th>";
	echo "<td class='input_data'>" . htmlspecialchars($row['email']) . "</td>";
	echo "</tr>";
	
	//Account type
	echo "<tr>";
	echo "<th class='row_name'>Account Type</th>";
	echo "<td class='input_data'>";
	echo "<select id='acc_type'" . ((int)$row['user_type'] === 7 ? ' disabled' : '') . ">";
	
	$sqlSELECT = "SELECT * FROM {$user_type_table}";
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	$ext_lab_options = '<option value="0">Please select External Lab (If Applicable)</option>';
	foreach ($rows as $row2) {
			echo "<option value='" . (int)$row2['user_type_id'] . "' data-external-lab-applicable='" . (((int)$row2['user_type_id'] === 2 || ($row2['tester_type'] ?? '') === ',2,4,') ? '1' : '0') . "'";
			if ($row['user_type'] == $row2['user_type_id'])
					echo " selected";
			echo ">" . htmlspecialchars($row2['display_name']) . "</option>";
			
			if ($row2['tester_type'] == ',2,4,') {
					$ext_lab_options .= "<option value='" . $row2['user_type_id'] . "'";
					if ($row['external_lab'] == $row2['user_type_id']) {
							$ext_lab_options .= " selected";
					}
					$ext_lab_options .= ">" . htmlspecialchars($row2['display_name']) . "</option>";
			}
	}
	echo "</select>";
	
	//can assign specific user to be under external lab
	echo "<select id='ext_lab'>";
	echo $ext_lab_options;
	echo "</select>";
	echo "</td>";
	echo "</tr>";
	
	//account status
	echo "<tr>";
	echo "<th class='row_name'>Status</th>";
	echo "<td class='input_data'>";
	echo "<input type='radio' value='1' name='account_status'";
	if ($row['account_status'] == 1)
			echo " checked";
	echo "> Active <br />";
	echo "<input type='radio' value='0' name='account_status'";
	if ($row['account_status'] == 0)
			echo " checked";
	echo "> Inactive";
	echo "</td>";
	echo "</tr>";

	//update button
	echo "<tr>";
	echo "<td class='odd' colspan='2'>";
	echo "<div id='update_account_Btn' style='float: right;'>";
	echo "<span class='ds'>";
	echo "<span class='lsbb'>";
	echo "<input class='lsb' type='button' value='Update'>";
	echo "</span>";
	echo "</span>";
	echo "</div>";
	echo "</td>";
	echo "</tr>";
	echo "</table>";
}
elseif ($_POST['check'] == 4) {    //if check=4, update user account

	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
	}
	else {
		#passed the test, we replace the CSRF token with a fresh one
		create_csrf_token();
				
		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages

		// Fetch field values
		$valueStatus = $_POST['account_status'] ?? '';
		$valueType = $_POST['account_type'] ?? '';
		$valueExtLab = $_POST['ext_lab'] ?? '';
		$valueExtLab = (string)$resolveExternalLab($valueType, $valueExtLab);
		
		//check status
		if($valueStatus != 1 AND $valueStatus != 0) {
			$validationErrorMessage[] = 'Invalid Status selection.  Please refresh the page and try again.';
			$validationError = true;
		}
		
		//check Account Type
		if(!$valueType OR !ctype_digit($valueType)) {
			$validationErrorMessage[] = "Invalid Account Type selection.  Please refresh the page and try again.";
			$validationError = true;
		}
		
		//check Ext Lab
		if($valueExtLab =='' OR !ctype_digit($valueExtLab)) {
			$validationErrorMessage[] = "Invalid External Lab selection.  Please refresh the page and try again.";
			$validationError = true;
		}
		
		if($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			
			echo "<p>Invalid Parameters</p> <ul style='text-align:left;'>" . implode("", $errorListHtml) ."</ul>";
			exit();
		}
		
		// OEM accounts must retain their existing group, even for crafted requests.
		$existingAccount = $DB_SECURE->query(
			"SELECT user_type FROM {$user_table} WHERE user_id = ?",
			[(int)($_POST['account_id'] ?? 0)],
			'i'
		)->findOne();
		if (!$existingAccount) {
			http_response_code(404);
			exit('User account not found.');
		}
		if ((int)$existingAccount['user_type'] === 7 && (int)$valueType !== 7) {
			http_response_code(403);
			exit('The account type of an OEM user cannot be changed.');
		}

		$updateSQL = "UPDATE {$user_table} SET 
									account_status = ?, 
									user_type = ?, 
									external_lab = ?";
		$sqlParams = [
			(int)$_POST['account_status'],
			$_POST['account_type'],
			(int)$valueExtLab
		];
		$sqlParamsType = "isi";
		$updateSQL .= " WHERE user_id = ?";
		$sqlParams[] = (int)$_POST['account_id'];
		$sqlParamsType .= "i";
		
		if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
			die('Error: ' . $DB_SECURE->getError());
		} else {
			#get email address for this Account
			$_user_data = getUserById($_POST['account_id']);
			
			$_message = "Account updated successfully. Email: " . htmlspecialchars($_user_data['email'] ?? '', ENT_QUOTES, 'UTF-8') . ".";
			//check Single Login and look for existing user account with matching email address
			$_link_result = linkSingleLoginAccount($_user_data['email'], $_SESSION['single_login_site_id']);
			$_message .= "<br/>" . $_link_result;

			echo $_message;
		}
	}
}
elseif ($_POST['check'] == 5) {    //if check=5, create user account
	$username = '';
	$oem_name = '';
	$oem_display_name = '';
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
	}
	else {
		#passed the test, we replace the CSRF token with a fresh one
		create_csrf_token();
		
		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages

		// Fetch field values
		$valueFName = trim((string)($_POST['account_fname'] ?? ''));
		$valueLName = trim((string)($_POST['account_lname'] ?? ''));
		$valueEmail = trim((string)($_POST['account_email'] ?? ''));
		$valueType = $_POST['account_type'] ?? '';
		$valueOEM = $_POST['oem_id'] ?? '';
		$valueOEMName = (isset($_POST['oem_name'])? trim($_POST['oem_name']) : '');
		$valueExtLab = $_POST['ext_lab'] ?? '';

		// Creating a new OEM only creates the vendor placeholder; it is not a user account.
		if ((string)$valueType === '7' && $valueOEM === 'add_new_oem') {
			if ($valueOEMName === '' || !preg_match("/^[a-zA-Z]+([ '-][a-zA-Z]+)*$/", $valueOEMName)) {
				exit('Please provide a valid OEM name.');
			}

			$sqlSELECT = "SELECT vendor_id FROM {$vendor_table} WHERE LOWER(display_name) = ?";
			$resultOEM = $DB_SECURE->query($sqlSELECT, [strtolower($valueOEMName)], 's');
			if ($resultOEM->findOne()) {
				exit('This OEM already exists. Select it from the OEM list instead.');
			}

			$insertSQL = "INSERT INTO {$vendor_table} (display_name, vendor_user_id) VALUES (?, ?)";
			if (!$DB_SECURE->query($insertSQL, [$valueOEMName, ','], 'ss')) {
				$DB_SECURE->getError();
				http_response_code(500);
				exit('Unable to add OEM. Please contact an administrator.');
			}

			echo 'OEM added successfully: ' . htmlspecialchars($valueOEMName, ENT_QUOTES, 'UTF-8') . '.';
			exit();
		}
	
		
		// Regular accounts and users under an existing OEM need a name and email.
		if ($valueFName === '' || !preg_match("/^[a-zA-Z]+([ '-][a-zA-Z]+)*$/", $valueFName)) {
			$validationErrorMessage[] = $valueFName === '' ? "First Name is required." : "Invalid First Name.";
			$validationError = true;
		}
		if ($valueLName === '' || !preg_match("/^[a-zA-Z]+([ '-][a-zA-Z]+)*$/", $valueLName)) {
			$validationErrorMessage[] = $valueLName === '' ? "Last Name is required." : "Invalid Last Name.";
			$validationError = true;
		}
		if ($valueEmail === '') {
			$validationErrorMessage[] = "Email is required.";
			$validationError = true;
		} elseif (!filter_var($valueEmail, FILTER_VALIDATE_EMAIL)) {
			$validationErrorMessage[] = "Invalid email address.";
			$validationError = true;
		}

		if ((string)$valueType === '7' && !ctype_digit((string)$valueOEM)) {
			$validationErrorMessage[] = "Invalid OEM selection.";
			$validationError = true;
		}

		if ($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			echo "<p>Invalid Parameters</p> <ul style='text-align:left;'>" . implode("", $errorListHtml) . "</ul>";
			exit();
		}

		if ((string)$valueType === '7') {
			$sqlSELECT = "SELECT vendor_id FROM {$vendor_table} WHERE vendor_id = ?";
			$resultOEM = $DB_SECURE->query($sqlSELECT, [(int)$valueOEM], 'i');
			if (!$resultOEM->findOne()) {
				exit('Invalid OEM selection. Please refresh the page and try again.');
			}
		}
		
		#check if email address already exist.
		$row = findUserByEmail($_POST['account_email'],$DB_SECURE);
		
		if ($row) {
			echo "Email address already exist.";
			exit();
		}
		
		$accountFirstName = $valueFName;
		$accountLastName = $valueLName;
		$accountDisplayName = $valueFName . " " . $valueLName;
		$insertSQL = "INSERT INTO {$user_table} 
									(fname, lname, display_name, email, user_type, external_lab)
									VALUES ( ?, ?, ?, ?, ?, ?)";
		
		$sqlParams = [
				$accountFirstName,
				$accountLastName,
				$accountDisplayName,
				$valueEmail,
				$valueType,
				(int)$resolveExternalLab($valueType, $valueExtLab)
		];
		$sqlParamsType = "ssssii";
		
		if (!$DB_SECURE->query($insertSQL, $sqlParams, $sqlParamsType)) {
				die('Error: ' . $DB_SECURE->getError());
		} else {
				$pass = true;
				// If acc_type = OEM, then add user account into vendor table
				if ($_POST['account_type'] == 7) {
						$sqlSELECT = "SELECT user_id FROM {$user_table} WHERE email = ?";
						$result = $DB_SECURE->query($sqlSELECT, [$_POST['account_email']], "s");
						$row = $result->findOne();

						$updateSQL = "UPDATE {$vendor_table} SET vendor_user_id = CONCAT(vendor_user_id, ?) WHERE vendor_id = ?";
						$sqlParams = [$row['user_id'] . ',', (int)$valueOEM];
						$sqlParamsType = "si";
						
						if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
							$DB_SECURE->getError();
							http_response_code(500);
							exit('Unable to associate user with OEM. Please contact an administrator.');
						}
				}
				
				if ($pass) {
						$_message = "Account added successfully. Email: " . htmlspecialchars($valueEmail, ENT_QUOTES, 'UTF-8') . ".";
						// Link regular users, including users assigned to an existing OEM, to Single Login.
						$_link_result = linkSingleLoginAccount($valueEmail, $_SESSION['single_login_site_id']);
						$_message .= "<br/>" . $_link_result;
						
						echo $_message;
				}
		}
	}
}
elseif ($_POST['check'] == 6) {    //if check=6, create new TRP version
	ini_set('max_execution_time', '3600'); //3600 seconds = 60 minutes
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
	}
	else {
		#passed the test, we replace the CSRF token with a fresh one
		create_csrf_token();
		
		// Get version name from TRPMS tool
		$sqlSELECT = "
				SELECT display_name, rms_ver_id, inscope_subject 
				FROM {$trpms_version_table} 
				WHERE ver_id = ?";
		
		$resultTemp = $DB_SECURE->query($sqlSELECT, [(int)$_POST['ver_id']], "i");
		$rowTemp = $resultTemp->findOne();
		
		$ver_name = $rowTemp['display_name'];
		$rms_ver_id = $rowTemp['rms_ver_id'];
		$inscope_testArea = $rowTemp['inscope_subject'];

		// Look for new or modified Test Areas
		$sqlSELECT = "
				SELECT trpms.tcg_subject_id, trpms.display_name 
				FROM {$trpms_subject_table} AS trpms
				WHERE display_name NOT IN (SELECT display_name FROM {$tcg_subject_table})";
		
		$resultTemp = $DB_SECURE->query($sqlSELECT);
		$rows = $resultTemp->findAll();
		
		$existingMod = 0;
		$existingModStr = '';
		$newSub = 0;
		$newSubStr = '';
		
		foreach($rows as $rowTemp) {
				$sqlSELECT = "
						SELECT tcg_subject_id, display_name 
						FROM {$tcg_subject_table} 
						WHERE tcg_subject_id = ?";
						
				$resultTemp2 = $DB_SECURE->query($sqlSELECT, [(int)$rowTemp['tcg_subject_id']], "i");
				
				if ($DB_SECURE->getAffectedRows() > 0) {
						$existingMod++;
						$rowTemp2 = $resultTemp2->findOne();
						$existingModStr .= $rowTemp2['display_name'] . "=>" . $rowTemp['display_name'] . ", ";
						
						$updateSQL = "
								UPDATE {$tcg_subject_table} 
								SET display_name = ? 
								WHERE tcg_subject_id = ?";
								
						if (!$DB_SECURE->query($updateSQL, [$rowTemp['display_name'], (int)$rowTemp['tcg_subject_id']], "si")) {
								die('Unable to update Test Area name. Error: ' . $DB_SECURE->getError());
						}
				} else {
						$newSub++;
						$newSubStr .= $rowTemp['display_name'] . ", ";
						
						$updateSQL = "
								INSERT INTO {$tcg_subject_table} 
								(tcg_subject_id, display_name) 
								VALUES (?, ?)";
								
						if (!$DB_SECURE->query($updateSQL, [(int)$rowTemp['tcg_subject_id'], $rowTemp['display_name']], "is")) {
								die('Unable to add new Test Area. Error: ' . $DB_SECURE->getError());
						}
				}
		}
		
		echo "<u>Test Area Update</u></br>";
		echo "New Test Area count: " . $newSub . "</br>";
		echo "New Test Area Name: " . substr($newSubStr, 0, -2) . "</br>";
		echo "Existing Test Area with new name count: " . $existingMod . "</br>";
		echo "Existing Test Area with new name: " . substr($existingModStr, 0, -2) . "</br>";
		
		// Requirements
		$sqlSELECT = "
				SELECT tdg.version, tdg.req_id, rms.req_id AS rmsReqID, 
							 tdg.display_name, rms.subject_ref_id, 
							 sub.display_name AS subject_name 
				FROM {$tdg_req_table} AS tdg
				LEFT JOIN {$rms_req_table} AS rms ON rms.req_id = tdg.req_id
				LEFT JOIN {$rms_subject_table} AS sub ON sub.subject_id = rms.subject_id";
				
		$resultTemp = $DB_SECURE->query($sqlSELECT);
		$rows = $resultTemp->findAll();
		
		$keepExisting = 0;
		$retired = 0;
		
		foreach($rows as $rowTemp) {
				$sqlSELECT = "
						SELECT test_case_id 
						FROM {$trpms_test_case_table} 
						WHERE tdg_requirement LIKE ? 
						AND version_control LIKE ?";
						
				$resultTemp2 = $DB_SECURE->query(
						$sqlSELECT, 
						["%,{$rowTemp['req_id']},%", "%,{$_POST['ver_id']},%"], 
						"ss"
				);
				
				if ($DB_SECURE->getAffectedRows() > 0) {
						$keepExisting++;
						$setStr = '';
						$sqlParams = [];
						$sqlParamsType = "";
						
						if (strpos($rowTemp['version'], ',' . $_POST['ver_id'] . ',') === false) {
								$setStr .= " version = CONCAT(version, ?)";
								$sqlParams[] = $_POST['ver_id'] . ",";
								$sqlParamsType .= "s";
						}
						
						if ($rowTemp['display_name'] != $rowTemp['subject_name'] . '-' . $rowTemp['subject_ref_id'] 
								&& $rowTemp['rmsReqID'] != null) {
								if ($setStr != '') {
										$setStr .= ", ";
								}
								$setStr .= "display_name = ?";
								$sqlParams[] = $rowTemp['subject_name'] . '-' . $rowTemp['subject_ref_id'];
								$sqlParamsType .= "s";
						}
						
						if ($setStr != '') {
								$updateSQL = "
										UPDATE {$tdg_req_table} 
										SET {$setStr}
										WHERE req_id = ?";
										
								$sqlParams[] = (int)$rowTemp['req_id'];
								$sqlParamsType .= "i";
								
								if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
										die('Unable to update existing requirement. Error: ' . $DB_SECURE->getError());
								}
						}
				} else {
						$retired++;
				}
		}
		
		// Look for new requirements
		$sqlSELECT = "
				SELECT req.req_id, req.subject_ref_id, sub.display_name AS subject_name 
				FROM {$rms_req_table} AS req 
				LEFT JOIN {$rms_subject_table} AS sub ON sub.subject_id = req.subject_id
				WHERE `version` LIKE ? 
				AND req.req_id NOT IN (SELECT req_id FROM {$tdg_req_table})";
				
		$resultTemp = $DB_SECURE->query($sqlSELECT, ["%,{$rms_ver_id},%"], "s");
		$rows = $resultTemp->findAll();
		$newReq = 0;
		
		foreach($rows as $rowTemp) {
				$insertSQL = "
						INSERT INTO {$tdg_req_table} 
						(req_id, display_name, version) 
						VALUES (?, ?, ?)";
						
				if (!$DB_SECURE->query(
						$insertSQL, 
						[
								(int)$rowTemp['req_id'], 
								$rowTemp['subject_name'] . "-" . $rowTemp['subject_ref_id'], 
								"," . $_POST['ver_id'] . ","
						], 
						"iss"
				)) {
						die('Unable to add new requirement. Error: ' . $DB_SECURE->getError());
				}
				$newReq++;
		}
		
		echo "</br><u>Requirements Update</u></br>";
		echo "Reused Requirements without modification: " . $keepExisting . "</br>";
		echo "New or modified requirements: " . $newReq . "</br>";
		echo "Total Requirements: " . ($newReq + $keepExisting) . "</br>";
		
		// Test cases - look for reused test cases without modification
		$sqlSELECT = "
				SELECT trp.test_case_id, trp.version_control, trpms.inscope_brands 
				FROM {$test_case_table} AS trp
				LEFT JOIN {$trpms_test_case_table} AS trpms ON trpms.test_case_id = trp.test_case_id
				WHERE trpms.version_control LIKE ? 
				AND ? LIKE CONCAT('%,', trpms.tcg_subject, ',%')";
				
		$resultTemp = $DB_SECURE->query(
				$sqlSELECT, 
				["%,{$_POST['ver_id']},%", $inscope_testArea], 
				"ss"
		);
		$rows = $resultTemp->findAll();
		$existingCount = 0;
		
		foreach($rows as $rowTemp) {
				if (strpos($rowTemp['version_control'], ',' . $_POST['ver_id'] . ',') === false) {
						$updateSQL = "
								UPDATE {$test_case_table} 
								SET version_control = CONCAT(?, ?), 
										inscope_brands = ?
								WHERE test_case_id = ?";
								
						if (!$DB_SECURE->query(
								$updateSQL, 
								[
										$rowTemp['version_control'], 
										$_POST['ver_id'] . ",", 
										$rowTemp['inscope_brands'], 
										(int)$rowTemp['test_case_id']
								], 
								"sssi"
						)) {
								die('Unable to update existing test case. Error: ' . $DB_SECURE->getError());
						}
				}
				$existingCount++;
		}
		
		// Look for new or updated test cases
		$sqlSELECT = "
				SELECT * 
				FROM {$trpms_test_case_table}
				WHERE version_control LIKE ? 
				AND ? LIKE CONCAT('%,', tcg_subject, ',%')
				AND test_case_id NOT IN (SELECT test_case_id FROM {$test_case_table})
				ORDER BY tcg_subject, subject_ref_id, Version DESC, test_case_id DESC";
				
		$resultTemp = $DB_SECURE->query(
				$sqlSELECT, 
				["%,{$_POST['ver_id']},%", $inscope_testArea], 
				"ss"
		);
		$rows = $resultTemp->findAll();
		
		$lastSubRefID = 0;
		$newCount = 0;
		
		foreach($rows as $rowTemp) {
				if ($lastSubRefID != $rowTemp['subject_ref_id']) {
						$lastSubRefID = $rowTemp['subject_ref_id'];
						
						$sqlSELECT = "
								SELECT test_case_id 
								FROM {$test_case_table} 
								WHERE tcg_subject = ? 
								AND subject_ref_id = ? 
								AND version_control LIKE ?";
								
						$resultTemp2 = $DB_SECURE->query(
								$sqlSELECT, 
								[
										(int)$rowTemp['tcg_subject'], 
										(int)$rowTemp['subject_ref_id'], 
										"%,{$_POST['ver_id']},%"
								], 
								"iis"
						);
						
						if ($DB_SECURE->getAffectedRows() == 0) {
								$insertSQL = "
										INSERT INTO {$test_case_table} 
										(test_case_id, subject_ref_id, header_id, order_index, 
										 test_case_tcg_id, test_case_name, test_description, 
										 preconditions, test_procedure, expected_results, 
										 tcg_group, tcg_subject, tcg_topic, comment, active, 
										 active_comment, Version, version_control, ue_program, 
										 sim_program, inscope_phases, tier, inscope_brands, 
										 multibrand_option, inscope_device_category, tdg_requirement, 
										 related_tc_trp_id, related_tc_ref_id)
										VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
										
								$sqlParams = [
										(int)$rowTemp['test_case_id'],
										(int)$rowTemp['subject_ref_id'],
										(int)$rowTemp['header_id'],
										(int)$rowTemp['order_index'],
										$rowTemp['test_case_tcg_id'],
										$rowTemp['test_case_name'],
										$rowTemp['test_description'],
										$rowTemp['preconditions'],
										$rowTemp['test_procedure'],
										$rowTemp['expected_results'],
										(int)$rowTemp['tcg_group'],
										(int)$rowTemp['tcg_subject'],
										$rowTemp['tcg_topic'],
										$rowTemp['comment'],
										(int)$rowTemp['active'],
										$rowTemp['active_comment'],
										(int)$rowTemp['Version'],
										$rowTemp['version_control'],
										(int)$rowTemp['ue_program'],
										(int)$rowTemp['sim_program'],
										$rowTemp['inscope_phases'],
										(int)$rowTemp['tier'],
										$rowTemp['inscope_brands'],
										(int)$rowTemp['multibrand_option'],
										$rowTemp['inscope_device_category'],
										$rowTemp['tdg_requirement'],
										$rowTemp['related_tc_trp_id'] ?: null,
										$rowTemp['related_tc_ref_id'] ?: null
								];
								
								$sqlParamsType = "iiiissssssiisissisississsiis";
								
								if (!$DB_SECURE->query($insertSQL, $sqlParams, $sqlParamsType)) {
										die('Unable to add new test case. Error: ' . $DB_SECURE->getError());
								}
								$newCount++;
						}
				}
		}
		
		echo "</br><u>Test Cases Update</u></br>";
		echo "Reused Test Cases: " . $existingCount . "</br>";
		echo "New or modified Test Cases: " . $newCount . "</br>";    
		echo "Total Test Cases: " . ($existingCount + $newCount) . "</br>";
		
		// Insert new ver_id to version table
		$insertSQL = "
				INSERT INTO {$version_table} 
				(version_id, display_name, use_header) 
				VALUES (?, ?, ?)";
				
		if (!$DB_SECURE->query($insertSQL, [(int)$_POST['ver_id'], $ver_name, 1], "isi")) {
				die('Unable to add new version. Error: ' . $DB_SECURE->getError());
		}
		
		echo "</br><u>Version</u></br>";
		echo "Version " . htmlspecialchars($ver_name) . " Added Successfully!";
	}
}
elseif ($_POST['check'] == 7) {    // Update the application version, not the imported TRP test-case version.
	header('Content-Type: application/json; charset=utf-8');
	$token = $_POST['token'] ?? '';
	if (!is_string($token) || !validate_csrf_token($token)) {
		http_response_code(403);
		exit(json_encode(['message' => 'Page token expired. Please refresh the page and try again.']));
	}

	$version = $_POST['app_version_value'] ?? '';
	if (!is_string($version)) {
		$version = '';
	}
	$version = trim($version);
	if (strlen($version) > 50 || !preg_match('/\Av?[0-9]+(?:\.[0-9]+)*\z/', $version)) {
		http_response_code(400);
		exit(json_encode(['message' => 'Enter a version number of up to 50 characters, such as v1.2.3 or 1.0.0.']));
	}

	$configName = 'site_application_version';
	$existingVersion = $DB_SECURE->query(
		'SELECT configvalue FROM configuration WHERE configname = ?',
		[$configName],
		's'
	)->findOne();
	if (!$existingVersion) {
		http_response_code(409);
		exit(json_encode(['message' => 'The application version configuration was not found. Please contact an administrator.']));
	}

	$DB_SECURE->query(
		'UPDATE configuration SET configvalue = ? WHERE configname = ?',
		[$version, $configName],
		'ss'
	);
	create_csrf_token();
	echo json_encode(['status' => 'updated', 'version' => $version, 'token' => $_SESSION['csrf_token']]);
}
else {
	
	#generate new CSRF token
	create_csrf_token();
?>
<div id='admin_tool_main' style="max-width: 1300px; margin: 2rem auto;">
	<div id='form-wrapper'>
		<fieldset>
			<p>
				<label for="page_transition" style="opacity: 1;font-weight: bold;float: left;">What would you like to modify?</label>
				<div style='float: left;padding-left: 10px;'>
					<select id='admin_mod_type' alt='Type of modification'>
					<option value='0' selected>Please Select</option>";
					<option value='add_user_accounts' >Add New User Account</option>";
					<option value='existing_user_accounts' >Existing User Accounts</option>";
					<option value='import_new_trp_version' >Import new TRP version</option>";
					<option value='application_version'>Application Version</option>
					</select>
				</div>
				<div class='clear'></div>
			</p>
			<p>
				<div id='mod_area' ></div>
			</p>
		</fieldset>
	</div>
</div>
<div id='application_version'>
	<input type='hidden' id='app_version_token' value='<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>' />
	<table class='status_table' cellspacing='0'>
		<tr><td id='app_version_status' class='update_status' role='status' style='display: none;'></td></tr>
	</table>
	<table class='editUser' cellspacing='0'>
		<tr>
			<th class='row_name'>Current Version</th>
			<td class='input_data' id='app_version_current'><?php echo htmlspecialchars((string)config_load('site_application_version'), ENT_QUOTES, 'UTF-8'); ?></td>
		</tr>
		<tr>
			<th class='row_name'><label for='app_version_value'>New Version</label></th>
			<td class='input_data'><input id='app_version_value' type='text' size='30' maxlength='50' placeholder='e.g. v1.2.3' /></td>
		</tr>
		<tr>
			<td class='odd' colspan='2'>
				<div id='app_version_alert_msg' role='alert' style='float: left; color: red; font-weight: bold; padding: 7px 0 0 10px;'></div>
				<div id='update_app_version_Btn' style='float: right;'>
					<span class='ds'><span class='lsbb'><input class='lsb' type='button' value='Update' /></span></span>
				</div>
			</td>
		</tr>
	</table>
</div>
<div id='add_user_accounts'>
	<table class="status_table" cellspacing="0">
		<tr>
			<td id="update_status" class="update_status" style="display: none;"></td>
			<input type='hidden' id='token' value='<?php echo $_SESSION['csrf_token'];?>' />
		</tr>
	</table>
	<table class='editUser' cellspacing='0'>
		<tr>
			<th class='row_name'>Account Type</th>
			<td class='input_data'>
			<select id='acc_type'>
			<?php
			$sqlSELECT = "SELECT * FROM ". $user_type_table;
			$result = $DB->query($sqlSELECT);
			$ext_lab_options = "<option value='0'>Select External Lab (If Applicable)</option>";
			while ($row = $result->fetch_assoc()) {
				echo "<option value='" . (int)$row['user_type_id'] . "' data-external-lab-applicable='" . (((int)$row['user_type_id'] === 2 || ($row['tester_type'] ?? '') === ',2,4,') ? '1' : '0') . "'>" . htmlspecialchars($row['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</option>";
				
				if ($row['tester_type'] == ',2,4,') {
					$ext_lab_options .= "<option value='" . (int)$row['user_type_id'] . "'";
					$ext_lab_options .= ">" . htmlspecialchars($row['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</option>";
				}
			}
			?>
			</select>
			<select id='ext_lab'>
			<?php echo $ext_lab_options;?>
			</select>
			</td>
		</tr>
		<tr id='oem_id_row' style='display: none;'>
			<th class='row_name'>OEM</th>
			<td class='input_data'>
				<select id='oem_id'>
				<?php
				$sqlSELECT = "SELECT * FROM ". $vendor_table ." ORDER BY display_name";
				$result = $DB->query($sqlSELECT);
				while ($row = $result->fetch_assoc()) {
					echo "<option value='" . (int)$row['vendor_id'] . "'>" . htmlspecialchars($row['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</option>";
				}
				?>
				<option value='add_new_oem'>*Add New OEM</option>
				</select>
			</td>
		</tr>
		
		<tr id='oem_name_row' style='display: none;'>
			<th class='row_name'>OEM Name</th>
			<td class='input_data'><input id='oem_name' type='text' size='50' maxlength='50' /></td>
		</tr>
		
		<tr id='fname_row'>
			<th class='row_name'>First Name</th>
			<td class='input_data'><input id='acc_fname' type='text' size='50' maxlength='50' /></td>
		</tr>
		
		<tr id='lname_row'>
			<th class='row_name'>Last Name</th>
			<td class='input_data'><input id='acc_lname' type='text' size='50' maxlength='50' /></td>
		</tr>
		
		<tr id='email_row'>
			<th class='row_name'>E-mail</th>
			<td class='input_data'><input id='acc_email' type='text' size='50' maxlength='50' /></td>
		</tr>
		
		
		
		<tr>
			<td class="odd" colspan="2">
				<div id='acc_alert_msg' style="float: left; color: red; font-weight: bold;padding: 7px 0 0 10px;"></div>
				<div id="create_account_Btn" style="float: right;">
					<span class="ds">
						<span class="lsbb">
							<input class="lsb" type="button" value="Create">
						</span>
					</span>
				</div>
			</td>
		</tr>
	</table>
</div>
<div id='existing_user_accounts'>
	<div id='search_options' style='padding-left: 10px;'>
		<div style='float: left;height: 70px;padding-right: 20px;padding-top: 35px;'>
			<b>Search by name:</b> <input type='text' id='user_name' size='30'/>
		</div>
		<div style='float: left;background-color: #ccc;width: 1px; height: 60px;margin-top: 20px'></div>
		<div style='float: left;height: 70px;font-weight: bold;padding: 40px 20px 0 20px;'>
		Or
		</div>
		<div style='float: left;background-color: #ccc;width: 1px; height: 60px;margin-top: 20px'></div>
		<div style='float: left;height: 200px;padding: 0 20px;'>
			<div style='float: left;padding-top: 35px;padding-right: 5px;'><b>Search by account type:</b></div>
			<div style='float: left;'>
			<?php
				$sqlSELECT = "SELECT user_type_id, display_name";
				$sqlSELECT = $sqlSELECT. " FROM ". $user_type_table;
				
				$result = $DB->query($sqlSELECT);
				while($row = $result->fetch_assoc()){
					echo "<input type='checkbox' name='user_type' value='" . (int)$row['user_type_id'] . "' />" . htmlspecialchars($row['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "<br />";
				}
			?>
			</div>
		</div>
		<div style='float: left;background-color: #ccc;width: 1px; height: 60px;margin-top: 20px'></div>
		<div id='search_button' style='float: left;padding: 30px 0 0 20px;'>
			<?php
				echo "<div id='search_user_Btn' >";
					echo "<span class='ds' style=''>";
						echo "<span class='lsbb'>";
							echo "<input class='lsb' type='button' value='Search'>";
						echo "</span>";
					echo "</span>";
				echo "</div>";
			?>
		</div>
	</div>
	<div class='clear'></div>
	<div id='search_result' style='padding-top: 20px;'></div>
</div>
<div id='import_new_trp_version'>
	<div style='padding-left: 10px;'>
		<div style='float: left;padding-top: 5px;'>
			<input type='hidden' id='token' value='<?php echo $_SESSION['csrf_token'];?>' />
			<b>New TRP version:</b> 
			<select id='ver_name'>
				<option value='0'>--Please Select--</option>
				<?php
					//display all versions from TRPMS that are not imported to the database yet.
					$sqlSELECT = "SELECT * FROM ". $trpms_version_table ." WHERE ver_id NOT IN (SELECT version_id FROM ". $version_table .") AND status=1 ORDER BY ver_id DESC";
					$result = $DB->query($sqlSELECT);
					$count=$result->num_rows;
					
					if ($count > 0) {
						while($row = $result->fetch_assoc()){
							echo "<option value='" . (int)$row['ver_id'] . "'>" . htmlspecialchars($row['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</option>";
						}
					}				
				?>
				</select>
		</div>
		<div id='add_new_trp_ver_Btn' style='float: left;padding-left: 5px;'>
			<span class='ds' style=''>
				<span class='lsbb'>
					<input class='lsb' type='button' value='Add'>
				</span>
			</span>
		</div>
		<div class='clear'></div>
		<div id='new_ver_result'></div>
	</div>
</div>
<div id='OEM_list'>
	OEM list mod
</div>
<?php
}

?>