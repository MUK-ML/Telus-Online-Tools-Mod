<?php
include("configuration.php");
require_once("database/core.php");
require_once("database/database.php");

//start session
Start_Session();

//check if session is active
CheckSession();

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

//Validation Projects->Projects Info->add project btn

//connect to DB
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

// Only assigned testers may update test-case notes, and every mutation requires the page token.
$currentUserId = (int)($_SESSION['trp_user_id'] ?? 0);
$currentUserType = (int)($_SESSION['user_type'] ?? 0);
if ($currentUserId < 1 || $currentUserType < 1 || ($_SESSION['tester_type'] ?? ',') === ',') {
	http_response_code(403);
	exit('You are not authorized to update test cases.');
}
if (!validate_csrf_token($_POST['token'] ?? null)) {
	http_response_code(403);
	exit('Page token expired. Please refresh the page and try again.');
}

$readPositivePostInt = static function (string $name) {
	$value = $_POST[$name] ?? null;
	if (!is_string($value)) {
		return false;
	}
	$validated = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
	return $validated === false ? false : $validated;
};

$testCaseId = $readPositivePostInt('testcase_id');
$projectId = $readPositivePostInt('project_id');
$phaseId = $readPositivePostInt('phase_id');
$scopeBundleId = ($_POST['scope_bundle_id'] ?? '') === '' ? null : $readPositivePostInt('scope_bundle_id');
$updateDetails = $_POST['update_details'] ?? null;
if (
	$testCaseId === false
	|| $projectId === false
	|| $phaseId === false
	|| $scopeBundleId === false
	|| !is_string($updateDetails)
	|| trim($updateDetails) === ''
) {
	http_response_code(400);
	exit('Invalid test-case update parameters.');
}
$updateDetails = trim($updateDetails);

// Verify that the current user is assigned to the project/phase and testcase context.
$sqlSELECT = "
	SELECT p.inscope_subject, la.lab_assignment, vc.version_id
	FROM {$project_table} AS p
	JOIN {$lab_assignment_table} AS la
		ON la.project_id = p.project_id AND la.phase_id = ?
	JOIN {$version_control_table} AS vc
		ON vc.project_id = p.project_id AND vc.phase_id = la.phase_id
	WHERE p.project_id = ?
	ORDER BY vc.version_id DESC
	LIMIT 1";
$projectContextResult = $DB_SECURE->query($sqlSELECT, [$phaseId, $projectId], 'ii');
$projectContext = $projectContextResult->findOne();

$sqlSELECT = "
	SELECT tcg_subject, subject_ref_id, version_control, inscope_phases
	FROM {$test_case_table}
	WHERE test_case_id = ?";
$testCaseResult = $DB_SECURE->query($sqlSELECT, [$testCaseId], 'i');
$testCase = $testCaseResult->findOne();

$authorizedContext = false;
if ($projectContext && $testCase) {
	$projectScopes = ',' . trim((string)$projectContext['inscope_subject'], ',') . ',';
	$labAssignments = (string)$projectContext['lab_assignment'];
	$testCaseSubjectId = (int)$testCase['tcg_subject'];
	$testCaseVersionId = (int)$projectContext['version_id'];
	$testCaseMatchesVersion = strpos((string)$testCase['version_control'], ",{$testCaseVersionId},") !== false;
	$testCaseMatchesPhase = strpos((string)$testCase['inscope_phases'], ",{$phaseId},") !== false;

	if ($scopeBundleId !== null) {
		$bundleIsInProject = strpos($projectScopes, ",sb.{$scopeBundleId},") !== false;
		$bundleIsAssigned = strpos($labAssignments, ",sb.{$scopeBundleId}-{$currentUserType},") !== false;
		if ($bundleIsInProject && $bundleIsAssigned && $testCaseMatchesVersion && $testCaseMatchesPhase) {
			$sqlSELECT = "
				SELECT test_cases
				FROM trpms_scope_bundle_versions
				WHERE scope_bundle_id = ? AND ver_id = ?";
			$bundleResult = $DB_SECURE->query($sqlSELECT, [$scopeBundleId, $testCaseVersionId], 'ii');
			$bundle = $bundleResult->findOne();
			$bundleCases = $bundle ? json_decode((string)$bundle['test_cases'], true) : null;
			$subjectRefs = is_array($bundleCases) ? ($bundleCases[$testCaseSubjectId] ?? null) : null;
			if (is_string($subjectRefs)) {
				$subjectRefs = explode(',', $subjectRefs);
			}
			if (is_array($subjectRefs)) {
				$authorizedContext = in_array(
					(string)$testCase['subject_ref_id'],
					array_map('strval', $subjectRefs),
					true
				);
			}
		}
	} else {
		$subjectIsInProject = strpos($projectScopes, ",{$testCaseSubjectId},") !== false;
		$subjectIsAssigned = strpos($labAssignments, ",{$testCaseSubjectId}-{$currentUserType},") !== false;
		$authorizedContext = $subjectIsInProject && $subjectIsAssigned && $testCaseMatchesVersion && $testCaseMatchesPhase;
	}
}

if (!$authorizedContext) {
	http_response_code(403);
	exit('You are not assigned to update this test case.');
}

//check for existing update record for this testcase_id
$sqlSELECT = "
	SELECT 
		update_id 
	FROM {$test_case_update_table}
	WHERE test_case_id = ?";

$sqlParams = [$testCaseId];
$sqlParamsType = "i"; // 'i' for integer type for test_case_id

$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
$count = $result->getAffectedRows();

//if update already exist, modify same update_id record
if ($count > 0) {
	$row = $result->findOne();
	
	$updateSQL = "
		UPDATE {$test_case_update_table} 
		SET details = ?, 
			date_updated = ?, 
			updated_by = ? 
		WHERE update_id = ?";

	$sqlParams = [
		check_magic_quote_real_escape_string($updateDetails),
		date("Y-m-d H:i:s"),
		$currentUserId,
		(int)$row['update_id']
	];

	$sqlParamsType = "ssii"; // 's' for string (details, date_updated), 'i' for integer (updated_by, update_id)
		
	if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
		error_log('Unable to update test-case note: ' . $DB_SECURE->getError());
		http_response_code(500);
		exit('Unable to update. Please contact an administrator.');
	} else {
		$updateResult = "<span style='color: red;font-weight: bold;'>Updated successfully!</span><br><br>";
		$updateResult .= "<b>Modified By: " . htmlspecialchars($_SESSION['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . " on " . date("Y-m-d H:i:s") . "</b><br><br>";
		
		//bypassing magic quote by getting details from db instead of POST
		$sqlSELECT = "
			SELECT 
				details 
			FROM {$test_case_update_table} 
			WHERE test_case_id = ?";

		$sqlParams = [$testCaseId];
		$sqlParamsType = "i"; // 'i' for integer type for test_case_id

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$row = $result->findOne();

		$updateResult .= htmlspecialchars($row['details'] ?? '', ENT_QUOTES, 'UTF-8');
		
		echo nl2br($updateResult);
	}
}
else {	
	//create new update record
	$updateSQL = "
		INSERT INTO {$test_case_update_table} 
		(test_case_id, details, updated_by, date_updated) 
		VALUES (?, ?, ?, ?)";

	$sqlParams = [
		$testCaseId,
		check_magic_quote_real_escape_string($updateDetails),
		$currentUserId,
		date("Y-m-d H:i:s")
	];

	$sqlParamsType = "isis"; // 'i' for integer (test_case_id, updated_by), 's' for string (details), 's' for string (date_updated)
	
	if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
		error_log('Unable to insert test-case note: ' . $DB_SECURE->getError());
		http_response_code(500);
		exit('Unable to update. Please contact an administrator.');
	} else {
		$updateResult = "<span style='color: red;font-weight: bold;'>Updated successfully!</span><br><br>";
		$updateResult .= "<b>Modified By: " . htmlspecialchars($_SESSION['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . " on " . date("Y-m-d H:i:s") . "</b><br><br>";
		//bypassing magic quote by getting details from db instead of POST
		$sqlSELECT = "
			SELECT 
				details 
			FROM {$test_case_update_table} 
			WHERE test_case_id = ?";

		$sqlParams = [$testCaseId];
		$sqlParamsType = "i"; // 'i' for integer type for test_case_id

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$row = $result->findOne();

		$updateResult .= htmlspecialchars($row['details'] ?? '', ENT_QUOTES, 'UTF-8');
		
		echo nl2br($updateResult);
	}
}
?>
