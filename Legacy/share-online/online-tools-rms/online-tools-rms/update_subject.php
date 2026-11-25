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
				'id' => 'subject_name',
				'fieldName' => 'Subject Acronym',
				'rules' => ['/^[a-zA-Z0-9\s.-]+$/'],
				'errorMessage' => 'Must contain only letters, numbers, spaces, and periods. Eg. (5G SA, ROAM, Wi-Fi)'
			],
			[
				'id' => 'subject_full_name',
				'fieldName' => 'Subject Full Name',
				'rules' => [$noScriptCheck],
				'errorMessage' => "Script tags are not allowed in this field"
			]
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

	//check if subject name already exist in the database
	$sqlSELECT = "
		SELECT * 
		FROM " . $rms_subject_table . "
		WHERE display_name = ?";

	$sqlParams = [$_POST['subject_name']];
	$sqlParamsType = "s";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $result->getAffectedRows();

	if ($count < 1) {
		$updateSQL = "
			INSERT INTO " . $rms_subject_table . "
			(display_name, description, modified_by, last_modified)
			VALUES (?, ?, ?, ?)";

		$sqlParams = [
			$_POST['subject_name'],
			$_POST['subject_full_name'],
			(int)$current_user_id,
			date("Y-m-d H:i:s")
		];
		$sqlParamsType = "ssis";

		$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);

		if (!$result) {
			db_fail('Unable to add Subject', $DB_SECURE->getError());
		} else {
			echo "updateResult_1";  // general information updated successfully
		}
	} else {
		echo "Subject Name already exist.";
	}
		

?>