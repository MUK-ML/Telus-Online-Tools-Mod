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
//Validation Projects->Projects Info->add project btn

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
			'id' => 'rmsVer',
			'fieldName' => "Spec Version",
			'rules' => ['numeric'],
			'errorMessage' => "Invalid selections.  Please refresh the page and try again."
		],
		[
			'id' => 'version_name',
			'fieldName' => "TRP Version Name",
			'rules' => ['/^[a-zA-Z0-9\s.]+$/'],
			'errorMessage' => 'Must contain only letters, numbers, spaces, and periods. Eg. (v10.1, Version 20, v21.2.1)'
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
			'fieldName' => "Clone From TRP Version",
			'rules' => ['numeric'],
			'errorMessage' => "Invalid selections.  Please refresh the page and try again."
		],		
		[
			'id' => 'status',
			'fieldName' => "Status",
			'rules' => ['/^(0|1)+$/'],
			'errorMessage' => "Status can be either Open or Closed"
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

	//check if new version use same name as spec version
	if ($_POST['sameAsSpecName'] == 1) {
		//get spec name
		$sqlSELECT = "
			SELECT display_name 
			FROM {$rms_version_table} 
			WHERE ver_id = ?";

		$sqlParams = [(int)$_POST['rmsVer']];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$row = $result->findOne();
		$version_name = $row['display_name'];
	}
	else 
		$version_name = $_POST['version_name'];

	//check if this version already exist in database
	$sqlSELECT = "
    SELECT ver_id
    FROM {$trpms_version_table}
    WHERE display_name = ?";

	$sqlParams = [$version_name];
	$sqlParamsType = "s";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count=$result->getAffectedRows();
	
	//if version doesn't exist yet, create new version
	if ($count < 1) {

		$updateSQL = "
			INSERT INTO {$trpms_version_table}
			(rms_ver_id, display_name, inscope_subject, details, status, created_by, modified_by, last_modified)
			VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

		$sqlParams = [
			(int)$_POST['rmsVer'],
			$version_name,
			$_POST['inscope_sub'],
			$_POST['details'],
			0,                          
			(int)$current_user_id,     
			(int)$current_user_id,      
			date("Y-m-d H:i:s")
		];
		$sqlParamsType = "isssiiis";

		$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);

		if (!$result->getAffectedRows()) {
			die('Unable to add Version. Please try again.');
		}
		else {
			//get new ver_id
			$sqlSELECT = "
				SELECT 
					ver_id, 
					inscope_subject 
				FROM {$trpms_version_table} 
				WHERE display_name = ?";

			$sqlParams = [$version_name];
			$sqlParamsType = "s";

			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$row = $result->findOne();
			$newVer_id = $row['ver_id'];
			$inscopeSub = $row['inscope_subject'];
			
			//clone Version.  Append new version number to existing requirements used in the specified cloneVer.
			
			//get all requirements that are used in cloneVer version
			$sqlSELECT = "
				SELECT 
					version_control, 
					test_case_id,
					Version, 
					tcg_subject, 
					subject_ref_id 
				FROM {$trpms_test_case_table} 
				WHERE version_control LIKE ? 
				AND ? LIKE CONCAT('%,', tcg_subject, ',%') 
				ORDER BY test_case_id";

			$sqlParams = [
				'%,' . $_POST['cloneVer'] . ',%',
				$inscopeSub
			];
			$sqlParamsType = "ss";

			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$count = $result->getAffectedRows();
			$rows = $result->findAll();

			$updateSuccess = true;
			if ($count > 0) {
				foreach($rows as $row){
					
					//for each req, get the latest version to use in newest version
					$sqlSELECT = "
						SELECT 
							test_case_id,
							tcg_subject,
							subject_ref_id,
							version_control,
							Version 
						FROM {$trpms_test_case_table} 
						WHERE tcg_subject = ? 
						AND subject_ref_id = ? 
						ORDER BY Version DESC";

					$sqlParams = [
						(int)$row['tcg_subject'],
						(int)$row['subject_ref_id']
					];
					$sqlParamsType = "ii";

					$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
					$row2 = $result2->findOne();

					$updateSQL = "
						UPDATE {$trpms_test_case_table} 
						SET version_control = CONCAT(version_control, ?) 
						WHERE test_case_id = ?";

					$updateParams = [
						$newVer_id . ',',
						(int)$row2['test_case_id']
					];
					$updateParamsType = "si";

					$result = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);
					if (!$result->getAffectedRows()) {
						$updateSuccess = false;
						die('Unable to Clone Version.');
					}
				}
				
				//copy all scope bundle rows from the previous version and use it in new version
				$_scope_bundle_arr = get_all_ver_scope_bundle_data($_POST['cloneVer']);
				foreach($_scope_bundle_arr AS $_sb_id => $_sb_data) {
					$updateSQL = "
						INSERT INTO trpms_scope_bundle_versions
						(scope_bundle_id, ver_id, test_cases, modified_by, last_modified)
						VALUES (?, ?, ?, ?, ?)";

					$sqlParams = [
						(int)$_sb_id,
						(int)$newVer_id,
						$_sb_data['test_cases'],
						(int)$_sb_data['modified_by'],
						$_sb_data['last_modified']
					];
					$sqlParamsType = "iisis"; 

					$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);
					if (!$result->getAffectedRows()) {
						die('Unable to add Scope Bundle.');
					}
				}
			}

			if ($updateSuccess) {
				echo "updateResult_1-".$version_name;	//version added sucessfully
			}
		}
	}
	else {
		echo "This version already exist in the database."; //version already exist
	}	
}
else if ($_POST['updateType'] == 2 ) {
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}

	//get previous values
	$sqlSELECT = "
    SELECT * 
    FROM {$trpms_version_table}
    WHERE ver_id = ?";

	$selectParams = [(int)$_POST['ver_id']];
	$selectParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
	$row = $result->findOne();

	$updateSQL = "
		UPDATE {$trpms_version_table}
		SET 
			inscope_subject = ?,
			details = ?,
			status = ?,
			rms_ver_id = ?,
			modified_by = ?,
			last_modified = ?
		WHERE ver_id = ?";

	$updateParams = [
		$_POST['inscope_sub'],
		$_POST['details'],
		(int)$_POST['status'],
		(int)$_POST['rmsVer'],
		(int)$current_user_id,
		date("Y-m-d H:i:s"),
		(int)$_POST['ver_id']
	];
	$updateParamsType = "ssiiisi";

	$result = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);

	if (!$result->getAffectedRows()) {
		die('Unable to update version details.');
	} else {
		echo "updateResult_2";  // version updated successfully
	}
	
}

?>
