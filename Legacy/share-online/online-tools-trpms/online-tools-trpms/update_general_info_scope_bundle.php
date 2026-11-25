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
				'id' => 'tcg_subject_id',
				'rules' => ['numeric']
			],
			[
				'id' => 'display_name',
				'fieldName' => "Test Area Acronymm",
				'rules' => ['/^[a-zA-Z0-9\s.-]+$/'],
				'errorMessage' => "Subject Acronym can only use letters, numbers, spaces, period(.), and Hyphen(-). Try something like '3GTTY' or '	IPv6'."
			],
			[
				'id' => 'description',
				'fieldName' => "Full Name",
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
	$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

	$updateSQL = "
		UPDATE trpms_scope_bundle 
		SET display_name = ?,
			Description = ?,
			modified_by = ?,
			last_modified = ?
		WHERE scope_bundle_id = ?";

	$sqlParams = [
		check_magic_quote_real_escape_string($_POST['display_name']),
		check_magic_quote_real_escape_string($_POST['description']),
		(int)$current_user_id,
		date("Y-m-d H:i:s"),
		(int)$_POST['scope_bundle_id']
	];
	$sqlParamsType = "ssisi";

	if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
		handleDatabaseError('Error modifying scope bundle general information: ' . $DB_SECURE->getError() . ' SQL: ' . $updateSQL, 'Unable to Modify General Information.');
	}
	else {
		echo "updateResult_1";	//general information updated successfully
	}
?>