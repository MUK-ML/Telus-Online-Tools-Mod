<?php
include("configuration.php"); 
require_once("database/database.php");
require_once("validator.php");

//start session
Start_Session();

//check if session is active
CheckSession();

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

//Validation Projects->Projects Info

//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

// Validation
try {
	$validateData = $_POST;

	$noScriptCheck = function($value) {
		return preg_match('/<script>/', $value) === 0;
	};

	$validationRules = [
		[
			'id' => 'updateType',
			'fieldName' => "Update Type",
			'rules' => ['/^(1|2)+$/'],
			'errorMessage' => "It can be either 1 - for adding new version, 2 - for updating existing version."
		],
		[
			'id' => 'ver_id',
			'fieldName' => "Version ID",
			'rules' => ['numeric']
		],
		[
			'id' => 'version_name',
			'fieldName' => "Version Name",
			'rules' => ['/^[a-zA-Z0-9\s.]+$/'],
			'errorMessage' => 'Must contain only letters, numbers, spaces, and periods. Eg. (v10.1, v20, v21.2.1)'
		],
		[
			'id' => 'inscope_sub',
			'fieldName' => "In-scope Subjects",
			'rules' => ['/^[0-9,]+$/'],
			'errorMessage' => "Invalid selections.  Please refresh the page and try again."
		],
		[
			'id' => 'details',
			'fieldName' => "Details",
			'rules' => [$noScriptCheck],
			'errorMessage' => "Script tags are not allowed in this field"
		],
		[
			'id' => 'cloneVer',
			'fieldName' => "Clone Version",
			'rules' => ['numeric'],
			'errorMessage' => "Invalid selection.  Please refresh the page and try again."
		],
		[
			'id' => 'status',
			'rules' => ['numeric']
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

/*updateType
1=add new Version
2=update existing version
*/

/*updateResult
0=version already exist (when trying to add version)
1=version added successfully
2=version updated successfully
3=get phase info details
*/
if ($_POST['updateType'] == 1 ) {
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}

	//check if this version already exist in database
	$sqlSELECT = "
		SELECT ver_id 
		FROM " . $rms_version_table . "
		WHERE display_name = ?";

	$sqlParams = [$_POST['version_name']];
	$sqlParamsType = "s";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $result->getAffectedRows();
	
	//if version doesn't exist yet, create new version
	if ($count < 1) {

		$updateSQL = "
			INSERT INTO " . $rms_version_table . "
			(display_name, inscope_subject, details, status, created_by, modified_by, last_modified)
			VALUES (?, ?, ?, ?, ?, ?, ?)";

		$sqlParams = [
			$_POST['version_name'],
			$_POST['inscope_sub'],
			$_POST['details'],
			0,
			$current_user_id,
			$current_user_id,
			date("Y-m-d H:i:s")
		];
		$sqlParamsType = "sssiiis";

		$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);

		if ($result->getAffectedRows() < 1) {
			db_fail('Unable to add Version', $DB_SECURE->getError());
		}
		else {
			$sqlSELECT = "
				SELECT ver_id, inscope_subject 
				FROM " . $rms_version_table . "
				WHERE display_name = ?";
		
			$sqlParams = [$_POST['version_name']];
			$sqlParamsType = "s";
		
			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$row = $result->findOne();
			$newVer_id = $row['ver_id'];
			$inscopeSub = $row['inscope_subject'];
		
			$sqlSELECT = "
				SELECT version, req_id, req_version, subject_id, subject_ref_id 
				FROM " . $rms_req_table . "
				WHERE version LIKE ? 
				AND ? LIKE CONCAT('%,', subject_id, ',%') 
				ORDER BY subject_ref_id";
		
			$sqlParams = [
				'%,' . $_POST['cloneVer'] . ',%',
				$inscopeSub
			];
			$sqlParamsType = "ss";
		
			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$count = $result->getAffectedRows();
		
			$updateSuccess = true;
			if ($count > 0) {
				$rows = $result->findAll();
				foreach ($rows as $row) {
					$sqlSELECT = "
						SELECT req_id, subject_id, subject_ref_id, version, req_version 
						FROM " . $rms_req_table . "
						WHERE subject_id = ? 
						AND subject_ref_id = ? 
						ORDER BY req_version DESC";
		
					$sqlParams = [
						(int)$row['subject_id'],
						(int)$row['subject_ref_id']
					];
					$sqlParamsType = "ii";
		
					$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
					$row2 = $result2->findOne();
		
					$updateSQL = "
						UPDATE " . $rms_req_table . "
						SET version = CONCAT(version, ?)
						WHERE req_id = ?";
		
					$sqlParams = [
						$newVer_id . ',',
						(int)$row2['req_id']
					];
					$sqlParamsType = "si";
		
					$updateResult = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);
					if ($updateResult->getAffectedRows() < 1) {
						db_fail('Unable to Clone Version', $DB_SECURE->getError());
						$updateSuccess = false;
					}
				}
			}

			if ($updateSuccess) {
				echo "updateResult_1";	//version added sucessfully
			}
		}
	}
	else {
		echo "This version already exist in the database."; //version already exist
	}	
}
else if ($_POST['updateType'] == 2 ) {
	
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}
	
	//get previous values
	$sqlSELECT = "
		SELECT * 
		FROM " . $rms_version_table . "
		WHERE ver_id = ?";

	$sqlParams = [(int)$_POST['ver_id']];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$row = $result->findOne();

	$updateSQL = "
		UPDATE " . $rms_version_table . "
		SET 
			inscope_subject = ?,
			details = ?,
			status = ?,
			modified_by = ?,
			last_modified = ?
		WHERE ver_id = ?";

	$sqlParams = [
		$_POST['inscope_sub'],
		$_POST['details'],
		(int)$_POST['status'],
		(int)$current_user_id,
		date("Y-m-d H:i:s"),
		(int)$_POST['ver_id']
	];
	$sqlParamsType = "ssiisi";

	$updateResult = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);

	if ($updateResult->getAffectedRows() < 1) {
		db_fail('Unable to update version details', $DB_SECURE->getError());
	} else {
		echo "updateResult_2";  // version updated successfully
	}
	
} else {	
	//phase change during "project info edit"- update phase info values {updateType:3, project_id: project_id.val(), phase_id: phase.val()}
	$sqlSELECT = "
		SELECT version_id, sw, hw 
		FROM " . $version_control_table . "
		WHERE project_id = ? 
		AND phase_id = ?";

	$sqlParams = [
		(int)$_POST['project_id'],
		(int)$_POST['phase_id']
	];
	$sqlParamsType = "ii";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $result->getAffectedRows();

	if ($count < 1) {
		$sqlSELECT = "
			SELECT version_id 
			FROM " . $version_table . "
			ORDER BY version_id DESC";

		$result = $DB_SECURE->query($sqlSELECT);
		$row = $result->findOne();
		echo $row['version_id'] . "-n/a-n/a";
	} else {
		$row = $result->findOne();
		$sw = empty($row['sw']) ? 'n/a' : $row['sw'];
		$hw = empty($row['hw']) ? 'n/a' : $row['hw'];
		
		echo $row['version_id'] . "-" . $sw . "-" . $hw;
	}
}

?>
