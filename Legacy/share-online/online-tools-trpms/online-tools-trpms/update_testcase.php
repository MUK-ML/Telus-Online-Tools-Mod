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

// Validation
try {
	// Ignore client overrides: default new cases to All-Brand; edits load the saved value below.
	if (isset($_POST['updateType']) && ($_POST['updateType'] == 1 || $_POST['updateType'] == 2)) {
		$_POST['multibrand'] = 1;
	}
	$validateData = $_POST;

	if (isset($_POST['updateType']) && ($_POST['updateType'] == 1 || $_POST['updateType'] == 2)) {
		if (!validate_csrf_token($_POST['token'] ?? '')) {
			echo "Page token expired.  Please refresh the page and try again.";
			exit;
		}

		// Both new and edited test cases include every active brand, ignoring client options.
		$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
		$activeBrands = $DB_SECURE->query("SELECT brand_id FROM {$brand_table} WHERE brand_status = 1 ORDER BY brand_id")->findAll();
		$validateData['brand_option'] = ',';
		foreach ($activeBrands as $brand) {
			$validateData['brand_option'] .= (int)$brand['brand_id'] . ',';
		}
		$_POST['brand_option'] = $validateData['brand_option'];
	}

	$noScriptCheck = function($value) {
		return preg_match('/<script>/', $value) === 0;
	};

	$validationRules = [
		[
			'id' => 'updateType',
			'fieldName' => "Update Type Code",
			'rules' => ['numeric'],
			'errorMessage' => "Invalid option selected. Valid options are:
				<ul>
					<li>Add new testcase</li>
					<li>Update existing testcase</li>
					<li>Return index order drop down list</li>
					<li>Update existing testcase, change header</li>
				</ul>"
		],
		[
			'id' => 'ver_id',
			'fieldName' => "Version ID",
			'rules' => ['numeric'],
			'errorMessage' => "Should be a numeric value."
		],
		[
			'id' => 'tcg_subject_id',
			'fieldName' => "TCG Subject ID",
			'rules' => ['numeric'],
			'errorMessage' => "Should be a numeric value."
		],
		[
			'id' => 'header_id',
			'fieldName' => "Section Header",
			'rules' => ['numeric'],
			'errorMessage' => "The header ID must be a numeric value."
		],
		[
			'id' => 'order_index',
			'fieldName' => "Test Case Order Index",
			'rules' => ['numeric'],
			'errorMessage' => "The index ID must be a numeric value."
		],
		[
			'id' => 'test_case_name',
			'fieldName' => "Test Case Name",
			'rules' => [$noScriptCheck],
			'errorMessage' => "Script tags are not allowed in this field"
		],
		[
			'id' => 'test_description',
			'fieldName' => "Test Description",
			'rules' => [$noScriptCheck],
			'errorMessage' => "Script tags are not allowed in this field"
		],
		[
			'id' => 'preconditions',
			'fieldName' => "Preconditions",
			'rules' => [$noScriptCheck],
			'errorMessage' => "Script tags are not allowed in this field"
		],
		[
			'id' => 'test_procedure',
			'fieldName' => "Test Procedure",
			'rules' => [$noScriptCheck],
			'errorMessage' => "Script tags are not allowed in this field"
		],
		[
			'id' => 'expected_results',
			'fieldName' => "Expected Results",
			'rules' => [$noScriptCheck],
			'errorMessage' => "Script tags are not allowed in this field"
		],
		[
			'id' => 'comment',
			'fieldName' => "Internal Comment",
			'rules' => [$noScriptCheck],
			'errorMessage' => "Script tags are not allowed in this field"
		],
		[
			'id' => 'time_required',
			'fieldName' => "Time Required",
			'rules' => ['numeric'],
			'errorMessage' => "Only numeric value allowed."
		],
		[
			'id' => 'selected_req_list',
			'fieldName' => "Selected Requirement(s) ID(s)",
			'rules' => ['/^[0-9,]+$/'],
			'errorMessage' => "Please select valid requirement(s) ID(s) in the format ,REQUIREMENT_ID,. Example: <b>,998,879,</b> OR <b>,3,654,678,</b>"
		],
		[
			'id' => 'ue_program',
			'fieldName' => "Scope Options - Program - UE",
			'rules' => ['/^[0-1]$/'],
			'errorMessage' => "Please select either Yes or No"
		],
		[
			'id' => 'sim_program',
			'fieldName' => "Scope Options - Program - SIM",
			'rules' => ['/^[0-1]$/'],
			'errorMessage' => "Please select either Yes or No"
		],
		[
			'id' => 'tier',
			'fieldName' => "Scope Options - Tier",
			'rules' => ['/^[1-9][0-9]*$/'],
			'errorMessage' => "Invalid tier selected. Valid options are:
				<ul>
					<li>User Experience (Full)</li>
					<li>Interoperability (PT)</li>
					<li>Regulatory (SFN)</li>
				</ul>"
		],
		[
			'id' => 'device_category',
			'fieldName' => "Scope Options - Device Category",
			'rules' => ['/^(,([1-3],)+)$/'],
			'errorMessage' => "Invalid selection. Please select one of the following:
				<ul>
					<li>Standalone </li>
					<li>Module </li>
					<li>Integration </li>
				</ul>"
		],
		[
			'id' => 'brand_option',
			'fieldName' => "Scope Options - Brand",
			'rules' => ['/^(,([1-9][0-9]*,)+)$/'],
			'errorMessage' => "No valid active brands are configured. Please contact an administrator."
		],
		[
			'id' => 'multibrand',
			'fieldName' => "Scope Options - Multi-Brands Option",
			'rules' => ['numeric'],
			'errorMessage' => "Only numeric value allowed."
		],
		[
			'id' => 'vr_phase',
			'fieldName' => "Scope Options - Test Phase - VR",
			'rules' => ['/^[0-1]$/'],
			'errorMessage' => "Please select either Yes or No"
		],
		[
			'id' => 'oem_phase',
			'fieldName' => "Scope Options - Test Phase - OEM",
			'rules' => ['/^[0-1]$/'],
			'errorMessage' => "Please select either Yes or No"
		],
		[
			'id' => 'telus_phase',
			'fieldName' => "Scope Options - Program - TELUS",
			'rules' => ['/^[0-1]$/'],
			'errorMessage' => "Please select either Yes or No"
		],
		[
			'id' => 'core',
			'fieldName' => "Scope Options - Scope - Core",
			'rules' => ['/^[0-1]$/'],
			'errorMessage' => "Please select either Yes or No"
		],
		[
			'id' => 'v1',
			'fieldName' => "Scope Options - Scope - V1",
			'rules' => ['/^[0-1]$/'],
			'errorMessage' => "Please select either Yes or No"
		],
		[
			'id' => 'test_env',
			'fieldName' => "Test Environment",
			'rules' => ['numeric'],
			'errorMessage' => "Only numeric value allowed."
		],
		[
			'id' => 'requires_logging',
			'fieldName' => "Requires Logging",
			'rules' => ['/^[0-1]$/'],
			'errorMessage' => "Please select either Yes or No"
		],
		[
			'id' => 'related_tc_trp_id',
			'fieldName' => "Related Test Case",
			'rules' => ['numeric'],
			'errorMessage' => "Only numeric value allowed."
		],
		[
			'id' => 'related_tc_ref_id',
			'fieldName' => "Related Test Case Reference ID",
			'rules' => ['numeric'],
			'errorMessage' => "Only numeric value allowed."
		],
		[
			'id' => 'versions',
			'fieldName' => "Include In Version",
			'rules' => ['/^[0-9,]+$/'],
			'errorMessage' => "Please select valid version(s) ID(s) in the format ,VERSION_ID,. Example: <b>,1,2,</b> OR <b>,3,654,678,</b>"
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
		'message' => $e
	]);
	exit;
}

//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
if (!isset($DB_SECURE)) {
	$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
}

// Add and edit must use current active scope options, not hidden legacy IDs.
if (isset($_POST['updateType']) && ($_POST['updateType'] == 1 || $_POST['updateType'] == 2)) {
	if (!validate_csrf_token($_POST['token'] ?? '')) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit;
	}

	$activeTier = $DB_SECURE->query(
		"SELECT realization_tier_id FROM {$tier_table} WHERE tier_status = 1 AND realization_tier_id = ?",
		[(int)($validateData['tier'] ?? 0)],
		"i"
	)->findOne();
	if (!$activeTier) {
		echo "Please select an active tier. Refresh the form if the available options have changed.";
		exit;
	}

	$activeBrandRows = $DB_SECURE->query("SELECT brand_id FROM {$brand_table} WHERE brand_status = 1")->findAll();
	$activeBrandIds = array_map('intval', array_column($activeBrandRows, 'brand_id'));
	$selectedBrandIds = array_map('intval', explode(',', trim($validateData['brand_option'] ?? '', ',')));
	if (empty($validateData['brand_option']) || array_diff($selectedBrandIds, $activeBrandIds)) {
		echo "Please select one or more active brands. Refresh the form if the available options have changed.";
		exit;
	}
}

//--------------------------------------------------------------------
// toMagicQuoteString
// Converting all \r\n (Windows return chars) to \n (linux)
// Checking for magic quote string
//--------------------------------------------------------------------
function toMagicQuoteString (string $s): string {
	//Magic code off
	//if (!get_magic_quotes_gpc()) { 
		return str_replace("\r\n", "\n", trim($s));
	//} 
	//Magic code on
	//else { 
	//	return str_replace("\r\n", "\n", addslashes(trim($s)));
	//}
}

//===================================================
//  updateType
//	1=add new testcase
//	2=update existing testcase
//	3=return index order drop down list
//	4=update existing testcase, change header
//===================================================

//===================================================
// 1. add new testcase = update existing testcase
//===================================================
if ($_POST['updateType'] == 1 ) {
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}
	

	
	//look for last used req_ref_id for this version and subject
	$sqlSELECT = "
		SELECT subject_ref_id 
		FROM {$trpms_test_case_table} 
		WHERE tcg_subject = ?
		ORDER BY subject_ref_id DESC";

	$sqlParams = [
		(int)$_POST['tcg_subject_id']
	];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $result->getAffectedRows();

	//check if previous requirement exist, if so, increment req_ref_id by 1 from the last req
	if ($count > 0) {
		$row = $result->findOne();
		$next_ref_id = (int)$row['subject_ref_id'] + 1;
	} else {
		//start from 1
		$next_ref_id = 1;
	}	
	
	//phases
	/*
	1 = vr
	2 = oem - v1
	3 = telus - v1
	4 = oem - v2,v3,v4
	5 = telus - v2,v3,v4, MR v2/v3/v4 (regression scope)
	6 = telus MRv1s (NEW)
	*/
	if ($_POST['vr_phase'] == 1)
		$inscopePhases = ',1,';
	else {
		if ($_POST['core'] == 1) {	//core test cases (apply to all phases)
			if ($_POST['oem_phase'] == 1 AND $_POST['telus_phase'] == 1)	//both telus/oem
				$inscopePhases = ",2,3,4,5,6,";
			elseif ($_POST['oem_phase'] == 1) 	//oem only
				$inscopePhases = ",2,4,";
			else	//telus only
				$inscopePhases = ",3,5,6,";
		}
		elseif ($_POST['v1'] == 1) { // v1 test cases, apply to all v1 phases
			if ($_POST['oem_phase'] == 1 AND $_POST['telus_phase'] == 1)	//both telus/oem
				$inscopePhases = ",2,3,6,";
			elseif ($_POST['oem_phase'] == 1) 	//oem only
				$inscopePhases = ",2,";
			else	//telus only
				$inscopePhases = ",3,6,";
		}
		else {
			if ($_POST['oem_phase'] == 1 AND $_POST['telus_phase'] == 1)	//both telus/oem
				$inscopePhases = ",2,3,";
			elseif ($_POST['oem_phase'] == 1) 	//oem only
				$inscopePhases = ",2,";
			else	//telus only
				$inscopePhases = ",3,";				
		}
	}
	
	//check if there are any existing test case under the same header that needs to shift index
	$sqlSELECT = "
			SELECT 
				test_case_id 
			FROM {$trpms_test_case_table} 
			WHERE header_id = ? 
			AND tcg_subject = ? 
			AND order_index >= ? 
			ORDER BY order_index ASC, Version DESC";

	$sqlParams = [
		(int)$_POST['header_id'],
		(int)$_POST['tcg_subject_id'],
		(int)$_POST['order_index']
	];
	$sqlParamsType = "iii";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $result->getAffectedRows();
	$countIndex = $_POST['order_index'];

	if ($count > 0) {
		$rows = $result->findAll();
		foreach($rows as $rowCheck) {
			$countIndex++;
			
			$updateSQL = "
				UPDATE {$trpms_test_case_table} 
				SET order_index = ? 
				WHERE test_case_id = ?";
					
			$updateParams = [
				(int)$countIndex,
				(int)$rowCheck['test_case_id']
			];
			$updateParamsType = "ii";
			
			$updateResult = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);
			if (!$updateResult) {
				handleDatabaseError('Error modifying test case: ' . $DB_SECURE->getError() . ' SQL: ' . $updateSQL, 'Unable to modify test case.');
			}
		}
	}
	
	//--------------------------
	// creating a new row
	//--------------------------
	$updateSQL = "
		INSERT INTO {$trpms_test_case_table} 
		(subject_ref_id, header_id, order_index, test_case_tcg_id, test_case_name, 
		test_description, preconditions, test_procedure, expected_results, time_required, 
		tcg_subject, comment, Version, version_control, ue_program, sim_program, 
		inscope_phases, core, v1, tier, inscope_brands, multibrand_option, 
		inscope_device_category, tdg_requirement, test_environment, requires_logging, 
		created_by, modified_by, last_modified, related_tc_trp_id, related_tc_ref_id) 
		VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

	$sqlParams = [
		(int)$next_ref_id,
		(int)$_POST['header_id'],
		(int)$_POST['order_index'],
		'',
		check_magic_quote_real_escape_string($_POST['test_case_name']),
		check_magic_quote_real_escape_string($_POST['test_description']),
		check_magic_quote_real_escape_string($_POST['preconditions']),
		check_magic_quote_real_escape_string($_POST['test_procedure']),
		check_magic_quote_real_escape_string($_POST['expected_results']),
		(int)$_POST['time_required'],
		(int)$_POST['tcg_subject_id'],
		check_magic_quote_real_escape_string($_POST['comment']),
		1,
		$_POST['versions'],
		(int)$_POST['ue_program'],
		(int)$_POST['sim_program'],
		$inscopePhases,
		(int)$_POST['core'],
		(int)$_POST['v1'],
		(int)$_POST['tier'],
		$validateData['brand_option'],
		(int)$validateData['multibrand'],
		$_POST['device_category'],
		$_POST['selected_req_list'],
		$_POST['test_env'],
		$_POST['requires_logging'],
		(int)$current_user_id,
		(int)$current_user_id,
		date("Y-m-d H:i:s"),
		$_POST['related_tc_trp_id'] == "" ? null : (int)$_POST['related_tc_trp_id'],
		$_POST['related_tc_ref_id'] == "" ? null : (int)$_POST['related_tc_ref_id']
	];

	$sqlParamsType = "iiissssssiisisiisiiisissiiiisss";

	$updateSuccess = false;
	if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType))
	{
		handleDatabaseError('Error adding requirement: ' . $DB_SECURE->getError(), 'Unable to add Requirement.');
	}
	//------------------------------------------
	// Test case added sucessfully
	// Returning updateResult_1 to JavaScript
	// and display a message.
	//------------------------------------------	
	else {
		//fix index ordering
		$sqlSELECT = "
			SELECT 
				* 
			FROM {$trpms_test_case_table} 
			WHERE tcg_subject = ? 
			AND header_id = ? 
			ORDER BY order_index ASC, subject_ref_id, Version DESC";

		$sqlParams = [
			(int)$_POST['tcg_subject_id'],
			(int)$_POST['header_id']
		];
		$sqlParamsType = "ii";

		$resultIndex = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$countIndex = $resultIndex->getAffectedRows();

		if ($countIndex > 0) {
			$rows = $resultIndex->findAll();
			$order_index = 1;
			
			foreach($rows as $rowIndex) {
				$updateSQL = "
					UPDATE {$trpms_test_case_table} 
					SET order_index = ? 
					WHERE test_case_id = ?";

				$updateParams = [
					(int)$order_index,
					(int)$rowIndex['test_case_id']
				];
				$updateParamsType = "ii";

				if (!$DB_SECURE->query($updateSQL, $updateParams, $updateParamsType))
				{
					handleDatabaseError('Error updating test case index: ' . $DB_SECURE->getError(), 'Unable to update Test Case.');
				}
				$order_index++;
			}
		}

		echo "updateResult_1";	//requirement added sucessfully
	}
}
//=============================================
//  2. updateType = update existing testcase
//=============================================
elseif ($_POST['updateType'] == 2) {	//updateType=2 = update existing testcase
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}
	
	//get existing testcase's info
	$sqlSELECT = "
		SELECT 
			* 
		FROM {$trpms_test_case_table} 
		WHERE test_case_id = ?";

	$sqlParams = [
		(int)$_POST['test_case_id']
	];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	
	// Multi-brand remains read-only; brand scope uses the server-derived active brands.
	$_POST['multibrand'] = $row['multibrand_option'];

	$tcg_subject_id = $row['tcg_subject'];
	$subject_ref_id = $row['subject_ref_id'];
	
	//check if there are any changes comparing new and old values
	$change = false;
	
	//phases
	/*
	1 = vr
	2 = oem - v1
	3 = telus - v1
	4 = oem - v2,v3,v4
	5 = telus - v2,v3,v4, MR v2/v3/v4 (regression scope)
	6 = telus MRv1s (NEW)
	*/
	if ($_POST['vr_phase'] == 1)
		$inscopePhases = ',1,';
	else {
		if ($_POST['core'] == 1) {	//core test cases (apply to all phases)
			if ($_POST['oem_phase'] == 1 AND $_POST['telus_phase'] == 1)	//both telus/oem
				$inscopePhases = ",2,3,4,5,6,";
			elseif ($_POST['oem_phase'] == 1) 	//oem only
				$inscopePhases = ",2,4,";
			else	//telus only
				$inscopePhases = ",3,5,6,";
		}
		elseif ($_POST['v1'] == 1) { // v1 test cases, apply to all v1 phases
			if ($_POST['oem_phase'] == 1 AND $_POST['telus_phase'] == 1)	//both telus/oem
				$inscopePhases = ",2,3,6,";
			elseif ($_POST['oem_phase'] == 1) 	//oem only
				$inscopePhases = ",2,";
			else	//telus only
				$inscopePhases = ",3,6,";
		}
		else {
			if ($_POST['oem_phase'] == 1 AND $_POST['telus_phase'] == 1)	//both telus/oem
				$inscopePhases = ",2,3,";
			elseif ($_POST['oem_phase'] == 1) 	//oem only
				$inscopePhases = ",2,";
			else	//telus only
				$inscopePhases = ",3,";				
		}
	}
	
	//---------------------------
	// Comparing fields
	//---------------------------
	if ($row['header_id'] != $_POST['header_id']) { //header
		$change = true;
		$changeOn = "header_id";
	}
	/*
	elseif ($row['order_index'] != $_POST['order_index']) { //order index
		
		$change = true;
		$changeOn = "order_index";
	}
	*/
	elseif ( toMagicQuoteString($row['test_case_name']) != $_POST['test_case_name']) { //test_case_name
		$change = true;
		$changeOn = "test_case_name";
		$postOn = $changeOn;
	}
	elseif ( toMagicQuoteString($row['test_description']) != $_POST['test_description'] ) { //test_description
		$change = true;
		$changeOn = "test_description";
		$postOn = $changeOn;
	}
	elseif ( toMagicQuoteString($row['preconditions']) != $_POST['preconditions'] ) { //preconditions
		$change = true;
		$changeOn = "preconditions";
		$postOn = $changeOn;
	}
	elseif ( toMagicQuoteString($row['test_procedure']) != $_POST['test_procedure'] ) { //test_procedure
		$change = true;
		$changeOn = "test_procedure";
		$postOn = $changeOn;
	}
	elseif ( toMagicQuoteString($row['expected_results']) != $_POST['expected_results'] ) { //expected_result
		$change = true;
		$changeOn = "expected_results";
		$postOn = $changeOn;
	}
	elseif ( toMagicQuoteString($row['comment']) != $_POST['comment'] ) { //comment
		$change = true;
		$changeOn = "comment";
		$postOn = $changeOn;
		
	}
	elseif ( $row['time_required'] != $_POST['time_required'] ) { //time required
		$change = true;
		$changeOn = "time_required";
		$postOn = $changeOn;
	}
	elseif ( $row['ue_program'] != $_POST['ue_program'] ) { //ue_program
		$change = true;
		$changeOn = "ue_program";
		$postOn = $changeOn;
	}
	elseif ( $row['sim_program'] != $_POST['sim_program'] ) { //sim_program
		$change = true;
		$changeOn = "sim_program";
		$postOn = $changeOn;
	}
	elseif ( $row['inscope_phases'] != $inscopePhases ) { //inscope phases
		$change = true;
		$changeOn = "inscope_phases";
		$postOn = $inscopePhases;
	}
	elseif ( $row['core'] != $_POST['core'] ) { //core
		$change = true;
		$changeOn = "core";
		$postOn = $changeOn;
	}
	elseif ( $row['v1'] != $_POST['v1'] ) { //v1
		$change = true;
		$changeOn = "v1";
		$postOn = $changeOn;
	}
	elseif ( $row['tier'] != $_POST['tier'] ) { //tier
		$change = true;
		$changeOn = "tier";
		$postOn = $changeOn;
	}
	elseif ( $row['inscope_brands'] != $_POST['brand_option'] ) { //inscope_brands
		$change = true;
		$changeOn = "inscope_brands";
		$postOn = "brand_option";
	}
	elseif ( $row['multibrand_option'] != $_POST['multibrand'] ) { //multibrand option
		$change = true;
		$changeOn = "multibrand_option";
		$postOn = "multibrand";
	}
	elseif ( $row['inscope_device_category'] != $_POST['device_category'] ) { //inscope device categories
		$change = true;
		$changeOn = "inscope_device_category";
		$postOn = "device_category";
	}
	elseif ( $row['tdg_requirement'] != $_POST['selected_req_list'] ) { //requirements covered
		$change = true;
		$changeOn = "tdg_requirement";
		$postOn = "selected_req_list";
	}elseif($row['test_environment'] != $_POST['test_env']){ #test environment changed
		$change = true;
		$changeOn = "test_environment";
		$postOn = "test_env";
	}elseif($row['requires_logging'] != $_POST['requires_logging']){ #requires logging changed
		$change = true;
		$changeOn = "requires_logging";
		$postOn = "requires_logging";
	}
	elseif($row['related_tc_trp_id'] != $_POST['related_tc_trp_id']){ #related test case changed
		$change = true;
		$changeOn = "related_tc_trp_id";
		$postOn = "related_tc_trp_id";
	}
	elseif($row['related_tc_ref_id'] != $_POST['related_tc_ref_id']){ #related test case changed
		$change = true;
		$changeOn = "related_tc_ref_id";
		$postOn = "related_tc_ref_id";
	}
	
	//check order_index position
	if (!$change) {
		if ($_POST['order_index'] != $row['order_index'] AND $_POST['order_index'] ==1) {
			$change = true;
		}
		elseif ($_POST['order_index'] != $row['order_index']) {
			//get previous test case's subject_ref_id
			$sqlSELECT = "
				SELECT subject_ref_id 
				FROM {$trpms_test_case_table} 
				WHERE tcg_subject = ? 
				AND header_id = ? 
				AND order_index = ?";

			$sqlParams = [
				(int)$row['tcg_subject'],
				(int)$_POST['header_id'],
				(int)$_POST['order_index'] - 1
			];
			$sqlParamsType = "iii";

			$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$rowTemp = $resultTemp->findOne();
			$prev_subRefID = $rowTemp['subject_ref_id'];

			//check if the next subject ref id is the same as the current one on database
			$sqlSELECT = "
				SELECT subject_ref_id 
				FROM {$trpms_test_case_table} 
				WHERE tcg_subject = ? 
				AND header_id = ? 
				AND order_index >= ? 
				ORDER BY order_index ASC, Version DESC";

			$sqlParams = [
				(int)$row['tcg_subject'],
				(int)$_POST['header_id'],
				(int)$_POST['order_index']
			];
			$sqlParamsType = "iii";

			$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$countTemp = $DB_SECURE->getAffectedRows();

			if ($countTemp > 0) { 
				$found = false;
				$rows = $resultTemp->findAll();
				foreach ($rows as $rowTemp) {
					if (!$found) {
						if ($rowTemp['subject_ref_id'] != $row['subject_ref_id'] && $rowTemp['subject_ref_id'] != $prev_subRefID) {
							$found = true;
							$change = true;
						}
						elseif ($rowTemp['subject_ref_id'] == $row['subject_ref_id']) {
							$found = true;
						}
					}
				}
			}
			else {
				$change = true;
			}
		}
		if ($change) {
			$changeOn = "order_index";
			$postOn = $changeOn;
		}
	}

	//check for version changes
	$onlyVersionChanged = false;
	if (!$change) {
		//only compare the OPEN spec versions
		
		//remove all closed versions from the $_POST['versions']
		$postVer = $_POST['versions'];
		$dbVer = $row['version_control'];
		$sqlSELECT = "
			SELECT * 
			FROM {$trpms_version_table} 
			WHERE status = ?";

		$sqlParams = [
			1
		];
		$sqlParamsType = "i";

		$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$countTemp = $DB_SECURE->getAffectedRows();

		if ($countTemp > 0) { 
			$rows = $resultTemp->findAll();
			foreach ($rows as $rowTemp) {
				$postVer = str_replace(',' . $rowTemp['ver_id'] . ',', ',', $postVer);
				$dbVer = str_replace(',' . $rowTemp['ver_id'] . ',', ',', $dbVer);
			}
		}
		//compare $row['version_control'] and $postVer
		$postArr = explode(',',$postVer);
		$dbArr = explode(',',$dbVer);
		
		$diff1 = array_diff($dbArr,$postArr);
		$diff2 = array_diff($postArr,$dbArr);

		if (count($diff1) > 0 OR count($diff2) > 0) {
			$change = true;
			//echo "version changed";
			$onlyVersionChanged = true;
			$changeOn = "version_control";
			$postOn = "versions";
		}
	}
	
	//----------------------------
	// No changes on description		
	//----------------------------
	if (!$change) {
		echo "All fields are identical to the current record. No changes made.";
	}
	/******* for testing purpose, to display the strings being compared ************
	elseif ($change) {
		//display the item that found changes on
		echo "Found changes on ";
		echo $changeOn;
		echo "</br>".toMagicQuoteString($row[$changeOn]);
		echo "</br>". $_POST[$postOn]."</br>";
	}
	/*********************************************************************/
	//----------------------------
	// Changes detected
	//----------------------------	
	else {
		$newHeader_id = $_POST['header_id'];
		//check if the existing testcase belongs to any closed versions, if so, create new row, if not, then modify existing row
		$sqlSELECT = "
			SELECT status, ver_id 
			FROM {$trpms_version_table}";

		$resultTemp = $DB_SECURE->query($sqlSELECT);
		$modExisting = true;
		$postOpenVer = ',';
		$inscopeClosedVer = ',';
		$oldTCOpenVer = ',';

		$rows = $resultTemp->findAll();
		foreach ($rows as $row2) {
			if ($row2['status'] == 1 && strpos($row['version_control'], "," . $row2['ver_id'] . ",") !== false) {
				//closed versions linked to this testcase, need to create new row
				$modExisting = false;
				$inscopeClosedVer = $inscopeClosedVer . $row2['ver_id'] . ',';
			}
			elseif ($row2['status'] == 0 && strpos($_POST['versions'], "," . $row2['ver_id'] . ",") !== false) {
				//store open versions into new string
				$postOpenVer = $postOpenVer . $row2['ver_id'] . ",";
			}
			
			if ($row2['status'] == 0 && strpos($row['version_control'], "," . $row2['ver_id'] . ",") !== false) {
				//open version in old test case version
				$oldTCOpenVer = $oldTCOpenVer . $row2['ver_id'] . ",";
			}
		}
		$updateSuccess = false;
		
		//check if there are any existing test case under the same header that needs to shift index
		$sqlSELECT = "
			SELECT test_case_id 
			FROM {$trpms_test_case_table} 
			WHERE header_id = ? 
			AND tcg_subject = ? 
			AND order_index >= ? 
			ORDER BY order_index ASC, Version DESC";

		$sqlParams = [
			(int)$_POST['header_id'],
			(int)$_POST['tcg_subject_id'],
			(int)$_POST['order_index']
		];
		$sqlParamsType = "iii";

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$count = $DB_SECURE->getAffectedRows();
		$countIndex = $_POST['order_index'];

		if ($count > 0) {
			$rows = $result->findAll();
			foreach ($rows as $rowCheck) {
				$countIndex++;
				
				$updateSQL = "
					UPDATE {$trpms_test_case_table} 
					SET order_index = ? 
					WHERE test_case_id = ?";

				$updateParams = [
					(int)$countIndex,
					(int)$rowCheck['test_case_id']
				];
				$updateParamsType = "ii";

				if (!$DB_SECURE->query($updateSQL, $updateParams, $updateParamsType)) {
					handleDatabaseError('Error modifying test case order: ' . $DB_SECURE->getError() . ' SQL: ' . $updateSQL, 'Unable to modify test case.');
				}
			}
		}
		
		//--------------------------------
		// Update existing test version for version_control only
		//--------------------------------		
		if ($onlyVersionChanged) {
			//get db closed vers + POST open vers
			$newVer = str_replace(',,', ',', $inscopeClosedVer . $postOpenVer);
			
			//update existing testcase on db			
			$updateSQL = "
				UPDATE {$trpms_test_case_table} 
				SET version_control = ?,
					modified_by = ?,
					last_modified = ?
				WHERE test_case_id = ?";

			$sqlParams = [
				$newVer,
				(int)$current_user_id,
				date("Y-m-d H:i:s"),
				(int)$_POST['test_case_id']
			];
			$sqlParamsType = "sisi";

			if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
				handleDatabaseError('Error Unable to update Test Case: ' . $DB_SECURE->getError() . ' SQL: ' . $updateSQL, 'Unable to update Test Case.');
			}
			else {
				$updateSuccess = true;
				//echo "updateResult_2";	//testcase updated sucessfully
			}
		}	
		//--------------------------------
		// Update existing test version for all fields
		//--------------------------------		
		elseif ($modExisting) {
			//update existing testcase on db			
			$updateSQL = "
				UPDATE {$trpms_test_case_table} 
				SET header_id = ?,
					order_index = ?,
					test_case_name = ?,
					test_description = ?,
					preconditions = ?,
					test_procedure = ?,
					expected_results = ?,
					time_required = ?,
					comment = ?,
					version_control = ?,
					ue_program = ?,
					sim_program = ?,
					inscope_phases = ?,
					core = ?,
					v1 = ?,
					tier = ?,
					inscope_brands = ?,
					multibrand_option = ?,
					related_tc_trp_id = ?,
					related_tc_ref_id = ?,
					test_environment = ?,
					requires_logging = ?,
					inscope_device_category = ?,
					tdg_requirement = ?,
					modified_by = ?,
					last_modified = ?
				WHERE test_case_id = ?";

			$sqlParams = [
				(int)$_POST['header_id'],
				(int)$_POST['order_index'],
				check_magic_quote_real_escape_string($_POST['test_case_name']),
				check_magic_quote_real_escape_string($_POST['test_description']),
				check_magic_quote_real_escape_string($_POST['preconditions']),
				check_magic_quote_real_escape_string($_POST['test_procedure']),
				check_magic_quote_real_escape_string($_POST['expected_results']),
				(int)$_POST['time_required'],
				check_magic_quote_real_escape_string($_POST['comment']),
				$postOpenVer,
				(int)$_POST['ue_program'],
				(int)$_POST['sim_program'],
				$inscopePhases,
				(int)$_POST['core'],
				(int)$_POST['v1'],
				(int)$_POST['tier'],
				$_POST['brand_option'],
				(int)$_POST['multibrand'],
				empty($_POST['related_tc_trp_id']) ? null : (int)$_POST['related_tc_trp_id'],
				empty($_POST['related_tc_ref_id']) ? null : (int)$_POST['related_tc_ref_id'],
				$_POST['test_env'],
				$_POST['requires_logging'],
				$_POST['device_category'],
				$_POST['selected_req_list'],
				(int)$current_user_id,
				date("Y-m-d H:i:s"),
				(int)$_POST['test_case_id']
			];
			$sqlParamsType = "iisssssissiisiiisissiissisi";

			if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
				handleDatabaseError('Error Unable to update Test Case: ' . $DB_SECURE->getError() . ' SQL: ' . $updateSQL, 'Unable to update Test Case.');
			}
			else {
				$updateSuccess = true;
				//echo "updateResult_2";	//testcase updated successfully
			}
		}
		//---------------------------
		// Creating a new row
		//---------------------------
		else {
			
			//create new row
			$insertSQL = "
				INSERT INTO {$trpms_test_case_table} (
					subject_ref_id, header_id, order_index, test_case_tcg_id, 
					test_case_name, test_description, preconditions, test_procedure, 
					expected_results, time_required, tcg_subject, comment, 
					Version, version_control, ue_program, sim_program, 
					inscope_phases, core, v1, tier, inscope_brands, 
					multibrand_option, test_environment, requires_logging, 
					inscope_device_category, tdg_requirement, created_by, 
					modified_by, last_modified, related_tc_trp_id, related_tc_ref_id
				) VALUES (
					?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
					?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
				)";

			$sqlParams = [
				(int)$row['subject_ref_id'],
				(int)$_POST['header_id'],
				(int)$_POST['order_index'],
				check_magic_quote_real_escape_string($row['test_case_tcg_id']),
				check_magic_quote_real_escape_string($_POST['test_case_name']),
				check_magic_quote_real_escape_string($_POST['test_description']),
				check_magic_quote_real_escape_string($_POST['preconditions']),
				check_magic_quote_real_escape_string($_POST['test_procedure']),
				check_magic_quote_real_escape_string($_POST['expected_results']),
				(int)$_POST['time_required'],
				(int)$row['tcg_subject'],
				check_magic_quote_real_escape_string($_POST['comment']),
				(int)($row['Version'] + 1),
				$postOpenVer,
				(int)$_POST['ue_program'],
				(int)$_POST['sim_program'],
				$inscopePhases,
				(int)$_POST['core'],
				(int)$_POST['v1'],
				(int)$_POST['tier'],
				$_POST['brand_option'],
				(int)$_POST['multibrand'],
				$_POST['test_env'],
				$_POST['requires_logging'],
				$_POST['device_category'],
				$_POST['selected_req_list'],
				(int)$current_user_id,
				(int)$current_user_id,
				date("Y-m-d H:i:s"),
				empty($_POST['related_tc_trp_id']) ? null : (int)$_POST['related_tc_trp_id'],
				empty($_POST['related_tc_ref_id']) ? null : (int)$_POST['related_tc_ref_id']
			];
			$sqlParamsType = "iiissssssiisisiisiiisissssiisss";

			if (!$DB_SECURE->query($insertSQL, $sqlParams, $sqlParamsType)) {
				handleDatabaseError('Error Unable to modify Test Case: ' . $DB_SECURE->getError() . ' SQL: ' . $insertSQL, 'Unable to modify Test Case.');
			}
			else { 
				
				//check if any open versions are attached to older version, if so, remove the open ver_id from older versions
				if ($oldTCOpenVer != ',') {
					$updateSQL = "
						UPDATE {$trpms_test_case_table} 
						SET version_control = ? 
						WHERE test_case_id = ?";

					$sqlParams = [
						$inscopeClosedVer,
						(int)$row['test_case_id']
					];
					$sqlParamsType = "si";

					if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
						handleDatabaseError('Error Unable to modify Test Case: ' . $DB_SECURE->getError() . ' SQL: ' . $updateSQL, 'Unable to modify Test Case.');
					}
					else {
						$updateSuccess = true;
					}
				}
				else {				
					$updateSuccess = true;
					//echo "updateResult_2";	//requirement added sucessfully
				}
			}
		}
	
		//fix index ordering
		if ($updateSuccess ) {
			$sqlSELECT = "
				SELECT * 
				FROM {$trpms_test_case_table} 
				WHERE tcg_subject = ? 
				AND header_id = ? 
				ORDER BY order_index ASC, subject_ref_id, Version DESC";
		
			$sqlParams = [
				(int)$row['tcg_subject'],
				(int)$row['header_id']
			];
			$sqlParamsType = "ii";
		
			$resultIndex = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$countIndex = $DB_SECURE->getAffectedRows();
		
			if ($countIndex > 0) {
				$order_index = 1;
				$rows = $resultIndex->findAll();
				foreach ($rows as $rowIndex) {
					$updateSQL = "
						UPDATE {$trpms_test_case_table} 
						SET order_index = ? 
						WHERE test_case_id = ?";
		
					$updateParams = [
						(int)$order_index,
						(int)$rowIndex['test_case_id']
					];
					$updateParamsType = "ii";
		
					if (!$DB_SECURE->query($updateSQL, $updateParams, $updateParamsType)) {
						handleDatabaseError('Error Unable to update Test Case: ' . $DB_SECURE->getError() . ' SQL: ' . $updateSQL, 'Unable to update Test Case.');
					}
					else {
						$updateSuccess = true;
						//echo "updateResult_2";	//testcase updated sucessfully
					}
					$order_index++;
				}
			}
		}
			
		//------------------------------------------
		// Test case added sucessfully
		// Returning updateResult_2 to JavaScript
		// and display a message.
		//------------------------------------------
		if ($updateSuccess ) {
			#are we retiring this test case from the latest open draft version? if yes, check if any scope bundle using this test case.  remove it if so
			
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

				$_inscope_open_ver_arr = array_filter(explode(",", $postOpenVer));
			
			if (!in_array($latest_trpms_draft_ver,$_inscope_open_ver_arr)) {
				#we check all scope bundle on the latest draft version and descope the test case
				$sqlSELECT = "
					SELECT *
					FROM trpms_scope_bundle_versions
					WHERE ver_id = ?";
			
				$sqlParams = [
					(int)$latest_trpms_draft_ver
				];
				$sqlParamsType = "i";
			
				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				
				#go through each scope bundle to look for the test case
				$rows = $result->findAll();
				foreach ($rows as $row) {
					#extract all test cases in array format
					$_tc_arr = json_decode($row['test_cases'],true);
					
					#is the tcg_subject inscope?
					if (isset($_tc_arr[$tcg_subject_id])) {
						#check if the test case subject_ref_id is inscope
						$_selected_sub_ref_id_arr = explode(",",$_tc_arr[$tcg_subject_id]);
						if (in_array($subject_ref_id,$_selected_sub_ref_id_arr)) {
							#we remove it from the array and update the selection
							$_new_sub_ref_id_arr = array_diff($_selected_sub_ref_id_arr,array($subject_ref_id));
							$_tc_arr[$tcg_subject_id] = implode(",",$_new_sub_ref_id_arr);
														
							$updateSQL = "
								UPDATE trpms_scope_bundle_versions
								SET 
									test_cases = ?, 
									modified_by = ?, 
									last_modified = ?
								WHERE ver_id = ? 
								AND scope_bundle_id = ?";
						
							$sqlParams = [
								json_encode($_tc_arr),
								(int)$current_user_id,
								date("Y-m-d H:i:s"),
								(int)$latest_trpms_draft_ver,
								(int)$row['scope_bundle_id']
							];
							$sqlParamsType = "sisii";
						
							if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
								handleDatabaseError('Error Unable to update scope bundle version details: ' . $DB_SECURE->getError() . ' SQL: ' . $updateSQL, 'Unable to update scope bundle version details.');
							}
						}
					}									
				}				
			}			
			
			echo "updateResult_2";	//testcase updated sucessfully
		}			
	}
}
//=============================================
//  3. updateType = return index order drop down list
//=============================================
elseif ($_POST['updateType'] == 3 ) { //get index order
	//get original index order and subject_ref_id
	$sqlSELECT = "
		SELECT order_index, subject_ref_id, header_id 
		FROM {$trpms_test_case_table} 
		WHERE test_case_id = ?";

	$sqlParams = [
		(int)$_POST['test_case_id']
	];
	$sqlParamsType = "i";

	$resultCurrent = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$rowCurrent = $resultCurrent->findOne();
	
	echo "<select id='tc_index_option'>";
		echo "<option value='1'>First</option>";
		//get all test case under the same header, index as value
		$headerPick = $_POST['parent_id'];
			
		$sqlSELECT = "
			SELECT tc.test_case_id, tc.test_case_name, tc.order_index,tc.subject_ref_id, sub.display_name 
			FROM {$trpms_test_case_table} AS tc
			LEFT JOIN {$trpms_subject_table} AS sub ON sub.tcg_subject_id = tc.tcg_subject
			WHERE tc.header_id = ? 
			AND tc.tcg_subject = ?
			ORDER BY tc.order_index ASC, tc.Version DESC";
	
		$sqlParams = [
			(int)$headerPick,
			(int)$_POST['tcg_subject']
		];
		$sqlParamsType = "ii";
	
		$resultTC = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$countTC = $DB_SECURE->getAffectedRows();
	
		if ($countTC > 0) {
			$lastSubRefID = 0;
			$rowsTC = $resultTC->findAll();
			foreach ($rowsTC as $rowTC) {
				if ($lastSubRefID != $rowTC['subject_ref_id']) {
					//check if this is latest version of the test case
					$sqlSELECT = "
						SELECT test_case_id 
						FROM {$trpms_test_case_table} 
						WHERE tcg_subject = ? 
						AND subject_ref_id = ? 
						ORDER BY Version DESC";
				
					$sqlParams = [
						(int)$_POST['tcg_subject'],
						(int)$rowTC['subject_ref_id']
					];
					$sqlParamsType = "ii";
				
					$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
					$rowTemp = $resultTemp->findOne();
					if ($rowTemp['test_case_id'] == $rowTC['test_case_id'] ) {
					
						$lastSubRefID = $rowTC['subject_ref_id'];
						
						if (!isset($rowCurrent['subject_ref_id']) OR ($rowCurrent['subject_ref_id'] != $rowTC['subject_ref_id'])) {
							$test_case_name = $rowTC['test_case_name'];
							if (strlen($test_case_name) > 30)
								$test_case_name = substr($test_case_name,0,27)."...";
							echo "<option value='". ($rowTC['order_index']+1) ."'";
							if (isset($rowCurrent['header_id']) AND $rowTC['order_index']<$rowCurrent['order_index'] AND $rowCurrent['header_id'] == $headerPick)
								echo " selected='selected' ";
							echo ">After: (". htmlspecialchars($rowTC['display_name'], ENT_QUOTES, 'UTF-8') ."-TC-".(int)$rowTC['subject_ref_id'] .") ". htmlspecialchars($test_case_name, ENT_QUOTES, 'UTF-8') ."</option>";
						}
					}
				}
			}
		}
		
	echo "</select>";
}
//=============================================
//  4. updateType = changing test case header
//=============================================
elseif ($_POST['updateType'] == 4 ) { //change testcase header
	//check if the requirement belongs to closed versions, if so, then create new requirement for this version
	
	//ver_id: ver_id, req_arr: req_arr
	$resultver="";
	//loop through each requirement
	$tc_arr = explode("::",$_POST['tc_arr']);
	foreach($tc_arr AS $tc) {
		//get test case info
		$sqlSELECT = "
			SELECT * 
			FROM {$trpms_test_case_table} 
			WHERE test_case_id = ?";

		$sqlParams = [(int)$tc];
		$sqlParamsType = "i";

		$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$row = $resultTemp->findOne();

		//check if the existing testcase belongs to any closed versions, if so, create new row, if not, then modify existing row
		$sqlSELECT = "
			SELECT status, ver_id 
			FROM {$trpms_version_table}";

		$result2 = $DB_SECURE->query($sqlSELECT);
		$modExisting = true;
		$postOpenVer = ',';
		$inscopeClosedVer = ',';
		$oldTCOpenVer = ',';

		$rows2 = $result2->findAll();
		foreach ($rows2 as $row2) {
			if ($row2['status'] == 1 AND strpos($row['version_control'],",".$row2['ver_id'].",") !== false) {
				//closed versions linked to this testcase, need to create new row
				$modExisting = false;
				$inscopeClosedVer = $inscopeClosedVer.$row2['ver_id'] .',';
			}
			elseif ($row2['status'] == 0 AND strpos($row['version_control'],",".$row2['ver_id'].",") !== false) {
				//store open versions into new string
				$postOpenVer = $postOpenVer. $row2['ver_id'] .",";
			}
			
			if ($row2['status'] == 0 AND strpos($row['version_control'],",".$row2['ver_id'].",") !== false) {
				//open version in old test case version
				$oldTCOpenVer = $oldTCOpenVer. $row2['ver_id'] .",";
			}
		}
		$updateSuccess = false;
	
		if ($modExisting) {
			//update existing testcase on db			
			$updateSQL = "
				UPDATE {$trpms_test_case_table} 
				SET header_id = ?,
					modified_by = ?,
					last_modified = ?
				WHERE test_case_id = ?";
		
			$sqlParams = [
				(int)$_POST['header_id'],
				(int)$current_user_id,
				date("Y-m-d H:i:s"),
				(int)$tc
			];
			$sqlParamsType = "iisi";
		
			if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
				handleDatabaseError('Error Unable to update Test Case: ' . $DB_SECURE->getError() . ' SQL: ' . $updateSQL, 'Unable to update Test Case.');
			}
			else {
				$updateSuccess = true;
			}
		}
		else {
			//create new row
			$insertSQL = "
				INSERT INTO {$trpms_test_case_table}
				(subject_ref_id, header_id, order_index, test_case_tcg_id, test_case_name, test_description, preconditions, test_procedure, expected_results, tcg_subject, comment, Version, version_control, ue_program, sim_program, inscope_phases, core, v1, tier, inscope_brands, multibrand_option, test_environment, requires_logging, inscope_device_category, tdg_requirement, created_by, modified_by, last_modified)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
		
			$sqlParams = [
				(int)$row['subject_ref_id'],
				(int)$_POST['header_id'],
				(int)$row['order_index'],
				$row['test_case_tcg_id'],
				$row['test_case_name'],
				$row['test_description'],
				$row['preconditions'],
				$row['test_procedure'],
				$row['expected_results'],
				(int)$row['tcg_subject'],
				$row['comment'],
				(int)($row['Version'] + 1),
				$postOpenVer,
				(int)$row['ue_program'],
				(int)$row['sim_program'],
				$row['inscope_phases'],
				(int)$row['core'],
				(int)$row['v1'],
				empty($row['tier']) ? null : (int)$row['tier'],
				$row['inscope_brands'],
				(int)$row['multibrand_option'],
				empty($row['test_env']) ? 0 : (int)$row['test_env'],
				empty($row['requires_logging']) ? 0 : (int)$row['requires_logging'],
				$row['inscope_device_category'],
				$row['tdg_requirement'],
				(int)$current_user_id,
				(int)$current_user_id,
				date("Y-m-d H:i:s")
			];
			$sqlParamsType = "iiissssssisisiisiississssiis";
		
			if (!$DB_SECURE->query($insertSQL, $sqlParams, $sqlParamsType)) {
				handleDatabaseError('Error Unable to modify Test Case: ' . $DB_SECURE->getError() . ' SQL: ' . $insertSQL, 'Unable to modify Test Case.');
			}
			else { 
				//check if any open versions are attached to older version, if so, remove the open ver_id from older versions
				if ($oldTCOpenVer != ',') {
					$updateSQL = "
						UPDATE {$trpms_test_case_table} 
						SET version_control = ? 
						WHERE test_case_id = ?";
		
					$updateParams = [
						$inscopeClosedVer,
						(int)$tc
					];
					$updateParamsType = "si";
		
					if (!$DB_SECURE->query($updateSQL, $updateParams, $updateParamsType)) {
						handleDatabaseError('Error Unable to modify Test Case: ' . $DB_SECURE->getError() . ' SQL: ' . $updateSQL, 'Unable to modify Test Case.');
					}
					else {
						$updateSuccess = true;
					}
				}
				else {				
					$updateSuccess = true;
				}
			}
		}
	}
	//------------------------------------------
	// Test case header updated sucessfully
	// Returning updateResult_4 to JavaScript
	// and display a message.
	//------------------------------------------
	echo "updateResult_4";	//requirement updated sucessfully
}

?>