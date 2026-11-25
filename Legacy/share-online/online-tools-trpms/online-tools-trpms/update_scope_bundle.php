<?php
include("configuration.php"); 
require_once("database/database.php");
require_once("validator.php");

//start session
Start_Session();

//check if session is active
CheckSession();

$current_user_id = (int)($_SESSION['user_id'] ?? 0);

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

#do we have matching csrf token?
if (!validate_csrf_token($_POST['token'])) {
	echo "Page token expired.  Please refresh the page and try again.";
	exit();
}

// Validation
try {
	$validateData = $_POST;

	$noScriptCheck = function($value) {
		return preg_match('/<script>/', $value) === 0;
	};

	$validationRules = [
		[
			'id' => 'scope_bundle_name',
			'fieldName' => 'Acronym',
			'rules' => ['/^[a-zA-Z0-9\s.-]+$/'],
			'errorMessage' => 'Must contain only letters, numbers, spaces, and periods. Eg. (3GTTY, ROAM, Wi-Fi)'
		],
		[
			'id' => 'scope_bundle_full_name',
			'fieldName' => 'Full Name',
			'rules' => [$noScriptCheck],
			'errorMessage' => "Script tags are not allowed in this field"
		],
		[
			'id' => 'scope_bundle_id',
			'fieldName' => 'Scope Bundle ID',
			'rules' => ['numeric'],
			'errorMessage' => 'Scope bundle id should be a numeric value.'
		],
		[
			'id' => 'tcg_subject',
			'fieldName' => 'TCG Subject ID',
			'rules' => ['numeric'],
			'errorMessage' => 'Scope bundle id should be a numeric value.'
		],
		[
			'id' => 'tc_arr',
			'fieldName' => 'Test Case ID(s)',
			'rules' => ['/^[0-9,-]+$/'],
			'errorMessage' => 'Test case id(s) should be numeric values that are comma (,) and hyphen (-) separated. Example: 3,4 OR 56,78 OR 1-5,1-6'
		],
	];

	$validator = new Validator();
	$isValid = $validator->validate($validateData, $validationRules);

	if (!$isValid) {
		echo $validator->getErrorHtml();
		exit;
	}

} catch (Exception $e) {
	http_response_code(500);
	echo json_encode([
		'status' => 'error',
		'message' => 'Internal server error'
	]);
	exit;
}

//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);


/*updateType
1=add new Version
2=update existing version
3=delete test case from existing version
4=delete multiple test cases from existing version
*/

/*updateResult
1=scope bundle updated successfully
*/
if ($_POST['updateType'] == 1 ) {
	//check if scope bundle name already exist in the database
	$sqlSELECT = "
		SELECT * 
		FROM trpms_scope_bundle 
		WHERE display_name = ?";

	$sqlParams = [
		$_POST['scope_bundle_name']
	];
	$sqlParamsType = "s";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $DB_SECURE->getAffectedRows();
	if ($count < 1 ) {
		$insertSQL = "
			INSERT INTO trpms_scope_bundle (
				display_name,
				Description,
				created_by,
				modified_by,
				last_modified
			) VALUES (?, ?, ?, ?, ?)";

		$sqlParams = [
			check_magic_quote_real_escape_string($_POST['scope_bundle_name']),
			check_magic_quote_real_escape_string($_POST['scope_bundle_full_name']),
			(int)$current_user_id,
			(int)$current_user_id,
			date("Y-m-d H:i:s")
		];
		$sqlParamsType = "ssiis";

		if (!$DB_SECURE->query($insertSQL, $sqlParams, $sqlParamsType)) {
			handleDatabaseError('Error adding scope bundle: ' . $DB_SECURE->getError() . ' SQL: ' . $insertSQL, 'Unable to add Scope Bundle.');
		}
		else {
			$scope_bundle_id = $DB_SECURE->getLastInsertId();
			#add in trpms_scope_bundle_versions row for the latest draft version
			
			#latest draft version id
			$sqlSELECT = "
				SELECT MAX(ver_id) as max_ver_id
				FROM trpms_versions
				WHERE status = ?";
		
			$sqlParams = [0];
			$sqlParamsType = "i";
		
			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$row = $result->findOne();
			$latest_trpms_draft_ver = $row['max_ver_id'];
		
			#prepare the empty test cases array in json format
			$_tc_json_str = json_encode(array());
		
			$insertSQL = "
				INSERT INTO trpms_scope_bundle_versions (
					scope_bundle_id,
					ver_id,
					test_cases,
					modified_by,
					last_modified
				) VALUES (?, ?, ?, ?, ?)";
		
			$insertParams = [
				(int)$scope_bundle_id,
				(int)$latest_trpms_draft_ver,
				$_tc_json_str,
				(int)$current_user_id,
				date("Y-m-d H:i:s")
			];
			$insertParamsType = "iisss";
		
			if (!$DB_SECURE->query($insertSQL, $insertParams, $insertParamsType)) {
				handleDatabaseError('Error creating bundle version: ' . $DB_SECURE->getError() . ' SQL: ' . $insertSQL, 'Scope Bundle added, but unable to create bundle version row.');
			}
			else {
				echo "updateResult_1";	//Scope Bundle created successfully
			}
		}
	}
	else 
		echo "Scope Bundle Name already exist.";
} elseif ($_POST['updateType'] == 2 ) {
	//get all info
	#scope bundle id
	$scope_bundle_id = $_POST['scope_bundle_id'];
	#tcg_subject_id
	$tcg_subject = $_POST['tcg_subject'];
	#selected test cases (tc_arr)
	$tr_arr = $_POST['tc_arr'];
	
	#latest draft version id
	$sqlSELECT = "
		SELECT MAX(ver_id) as max_ver_id
		FROM trpms_versions
		WHERE status = ?";

	$sqlParams = [0];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	$latest_trpms_draft_ver = $row['max_ver_id'];

	//do we have an existing row created on trpms_scope_bundle table for the latest version?
	$sqlSELECT = "
		SELECT *
		FROM trpms_scope_bundle_versions
		WHERE scope_bundle_id = ? 
		AND ver_id = ?";

	$sqlParams = [
		(int)$scope_bundle_id,
		(int)$latest_trpms_draft_ver
	];
	$sqlParamsType = "ii";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $DB_SECURE->getAffectedRows();
	
	if ($count < 1) { //if no, create a new row
		#prepare the test cases in json format
		$_tc_arr_full = array(
			$tcg_subject => $tr_arr
		);
		
		$_tc_json_str = json_encode($_tc_arr_full);
	
		$insertSQL = "
			INSERT INTO trpms_scope_bundle_versions (
				scope_bundle_id,
				ver_id,
				test_cases,
				modified_by,
				last_modified
			) VALUES (?, ?, ?, ?, ?)";

		$sqlParams = [
			(int)$scope_bundle_id,
			(int)$latest_trpms_draft_ver,
			$_tc_json_str,                  //tc in json format
			(int)$current_user_id,          //modified by
			date("Y-m-d H:i:s")            //last modified
		];
		$sqlParamsType = "iisis";

		if (!$DB_SECURE->query($insertSQL, $sqlParams, $sqlParamsType)) {
			handleDatabaseError('Error adding scope bundle: ' . $DB_SECURE->getError() . ' SQL: ' . $insertSQL, 'Unable to add Scope Bundle.');
		}
		else {
			echo "updateResult_1";	//Scope Bundle created successfully
		}
	}
	else { //if yes, update existing row
		#extract existing test case selections in array format
		$row = $result->findOne();
		
		$_existing_tc_arr = json_decode($row['test_cases'],true);
		
		#do we have anything recorded?
		if (is_array($_existing_tc_arr)) {
			#do we have existing selection in current subject area?
			if (isset($_existing_tc_arr[$tcg_subject])) {
				#we get existing and new test cases into array 
				$_existing_tc = explode(",",$_existing_tc_arr[$tcg_subject]);
				$_new_tc = explode(",",$tr_arr);
				
				#we combine them
				$_new_tc_arr = array_merge($_existing_tc,$_new_tc);
				
				#we take out duplicates and empty elements
				$_new_tc_arr = array_filter(array_unique($_new_tc_arr));
				
				#we save the new list back to the master test case list
				$_existing_tc_arr[$tcg_subject] = implode(",",$_new_tc_arr);
			}
			else {
				#add new subject area and selected test cases
				$_existing_tc_arr[$tcg_subject] = $tr_arr;
			}
		}
		else {
			#we create a new master tc list
			$_existing_tc_arr[$tcg_subject] = $tr_arr;
		}
		
		#we format test case list into json format
		$_tc_json_str = json_encode($_existing_tc_arr);
		
		$updateSQL = "
			UPDATE trpms_scope_bundle_versions
			SET test_cases = ?,
				modified_by = ?,
				last_modified = ?
			WHERE ver_id = ? 
			AND scope_bundle_id = ?";

		$sqlParams = [
			$_tc_json_str,
			(int)$current_user_id,
			date("Y-m-d H:i:s"),
			(int)$latest_trpms_draft_ver,
			(int)$scope_bundle_id
		];
		$sqlParamsType = "sisii";

		if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
			handleDatabaseError('Error updating scope bundle version details: ' . $DB_SECURE->getError() . ' SQL: ' . $updateSQL, 'Unable to update scope bundle version details.');
		}
		else {
			echo "updateResult_1";	//scope bundle version updated successfully
		}
	}
} elseif ($_POST['updateType'] == 3 ) { //delete test case from existing version

	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}

	//get all info
	#scope bundle id
	$scope_bundle_id = $_POST['scope_bundle_id'];
	#ver_id
	$ver_id = $_POST['ver_id'];
	#delete test case
	$delete_tc = explode("-",$_POST['tc_id']);
	$tcg_subject = $delete_tc[0];
	$tc_id = $delete_tc[1];
	
	//do we have an existing row created on trpms_scope_bundle table for the latest version?
	$sqlSELECT = "
		SELECT *
		FROM trpms_scope_bundle_versions
		WHERE scope_bundle_id = ? 
		AND ver_id = ?";

	$sqlParams = [
		(int)$scope_bundle_id,
		(int)$ver_id
	];
	$sqlParamsType = "ii";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $DB_SECURE->getAffectedRows();	

	//if yes, update existing row
	#extract existing test case selections in array format
	$row = $result->findOne();
	
	$_existing_tc_arr = json_decode($row['test_cases'],true);
	
	#do we have anything recorded?
	if (is_array($_existing_tc_arr)) {
		#do we have existing selection in current subject area?
		if (isset($_existing_tc_arr[$tcg_subject])) {
			#we get existing and new test cases into array 
			$_existing_tc = explode(",",$_existing_tc_arr[$tcg_subject]);
			
			#we'll remove the test case from the existing selections
			$_new_tc_arr = array_diff($_existing_tc,array($tc_id));
			
			#do we still havy any test case left in this tcg_subject?
			if (count($_new_tc_arr) > 0) {
				#we save the new list back to the master test case list
				$_existing_tc_arr[$tcg_subject] = implode(",",$_new_tc_arr);
			}
			else {
				#we remove the tcg_subject from master array
				unset($_existing_tc_arr[$tcg_subject]);
			}
			
			#we format test case list into json format
			$_tc_json_str = json_encode($_existing_tc_arr);
			
			$updateSQL = "
				UPDATE trpms_scope_bundle_versions
				SET test_cases = ?,
					modified_by = ?,
					last_modified = ?
				WHERE ver_id = ? 
				AND scope_bundle_id = ?";
		
			$sqlParams = [
				$_tc_json_str,
				(int)$current_user_id,
				date("Y-m-d H:i:s"),
				(int)$ver_id,
				(int)$scope_bundle_id
			];
			$sqlParamsType = "sisii";
		
			if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
					handleDatabaseError('Error updating scope bundle version details: ' . $DB_SECURE->getError() . ' SQL: ' . $updateSQL, 'Unable to update scope bundle version details.');
			}
			else {
				echo "updateResult_1";	//scope bundle version updated successfully
			}
		}
	}
} elseif ($_POST['updateType'] == 4 ) { //delete multiple test cases from existing version

	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}
	
	//get all info
	#scope bundle id
	$scope_bundle_id = $_POST['scope_bundle_id'];
	#ver_id
	$ver_id = $_POST['ver_id'];
	#delete test cases
	$tc_arr = explode(",",$_POST['tc_arr']);
	
	//do we have an existing row created on trpms_scope_bundle table for the latest version?
	$sqlSELECT = "
		SELECT *
		FROM trpms_scope_bundle_versions
		WHERE scope_bundle_id = ? 
		AND ver_id = ?";

	$sqlParams = [
		(int)$scope_bundle_id,
		(int)$ver_id
	];
	$sqlParamsType = "ii";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $DB_SECURE->getAffectedRows();	
	
	if ($count > 0) {
		//if yes, update existing row
		#extract existing test case selections in array format
		$row = $result->findOne();
		
		$_existing_tc_arr = json_decode($row['test_cases'],true);

		#do we have anything recorded?
		if (is_array($_existing_tc_arr)) {
			#go through each test case on the "delete tc" arr to remove them 
			foreach($tc_arr AS $_tc_data) {
				$_idArr = explode("-",$_tc_data);
				$tcg_subject = $_idArr[0];
				$tc_id = $_idArr[1];
		
				#do we have existing selection in current subject area?
				if (isset($_existing_tc_arr[$tcg_subject])) {
					#we get existing and new test cases into array 
					$_existing_tc = explode(",",$_existing_tc_arr[$tcg_subject]);
					
					#we'll remove the test case from the existing selections
					$_new_tc_arr = array_diff($_existing_tc,array($tc_id));
					
					#do we still havy any test case left in this tcg_subject?
					if (count($_new_tc_arr) > 0) {
						#we save the new list back to the master test case list
						$_existing_tc_arr[$tcg_subject] = implode(",",$_new_tc_arr);
					}
					else {
						#we remove the tcg_subject from master array
						unset($_existing_tc_arr[$tcg_subject]);
					}
				}
			}
			
			#we format test case list into json format
			$_tc_json_str = json_encode($_existing_tc_arr);
			
			$updateSQL = "
				UPDATE trpms_scope_bundle_versions
				SET test_cases = ?,
					modified_by = ?,
					last_modified = ?
				WHERE ver_id = ? 
				AND scope_bundle_id = ?";
		
			$sqlParams = [
				$_tc_json_str,
				(int)$current_user_id,
				date("Y-m-d H:i:s"),
				(int)$ver_id,
				(int)$scope_bundle_id
			];
			$sqlParamsType = "sisii";
		
			if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
				handleDatabaseError('Error updating scope bundle version details: ' . $DB_SECURE->getError() . ' SQL: ' . $updateSQL, 'Unable to update scope bundle version details.');
			}
			else {
				echo "updateResult_1";	//scope bundle version updated successfully
			}
		}
	}	
}

?>