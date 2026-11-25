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
				'id' => 'tcg_subject_id',
				'rules' => ['numeric']
			],
			[
				'id' => 'display_name',
				'fieldName' => "Subject Acronym",
				'rules' => ['/^[a-zA-Z0-9\s.-]+$/'],
				'errorMessage' => "Subject Acronym can only use letters, numbers, spaces, period(.), and Hyphen(-). Try something like 'Wi-Fi 6' or 'LTE-A Pro'."
			],
			[
				'id' => 'description',
				'fieldName' => "Full Name",
				'rules' => [$noScriptCheck],
				'errorMessage' => "Script tags are not allowed in this field"
			],
			[
				'id' => 'introduction',
				'fieldName' => "Introduction",
				'rules' => [$noScriptCheck],
				'errorMessage' => "Script tags are not allowed in this field"
			],
			[
				'id' => 'scope',
				'fieldName' => "Scope Description",
				'rules' => [$noScriptCheck],
				'errorMessage' => "Script tags are not allowed in this field"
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


	$updateSQL = "
		UPDATE " . $rms_subject_table . " 
		SET 
			display_name = ?,
			description = ?,
			introduction = ?,
			scope = ?,
			modified_by = ?,
			last_modified = ?
		WHERE subject_id = ?";

	$sqlParams = [
		$_POST['display_name'],
		$_POST['description'],
		$_POST['introduction'],
		$_POST['scope'],
		$current_user_id,
		date("Y-m-d H:i:s"),
		(int)$_POST['tcg_subject_id']
	];
	$sqlParamsType = "ssssisi";

	$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);

	if (!$result) {
		db_fail('Unable to Modify General Information', $DB_SECURE->getError());
	} else {
		echo "updateResult_1";  // general information updated successfully
	}
?>