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

//Validation Projects->Validation Tool->resultForm

//connect to DB
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

//check multiAccess
$updateResult = "";
//update test result
//0=show info form
//1=update form
//2=fail to update with status_msg
if ($_POST['update']==1) {
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		$updateResult = "Page token expired.  Please refresh the page and try again.";
	}
	else {		
		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages

		// Fetch field values
		$valueSW = trim($_POST['sw']) ?? '';
		$valueHW = trim($_POST['hw']) ?? '';
		$valueMIN = trim($_POST['MIN']) ?? '';
		$valueIMEI = trim($_POST['IMEI']) ?? '';
		$valueResultTypeID = $_POST['result_type_id'] ?? '';
		$valueComment = trim($_POST['comment']) ?? '';
		
		// Checking SW
		if (!$valueSW) {
			$validationErrorMessage[] = "Software Version is required.";
			$validationError = true;
		}
		elseif(!preg_match("/^(?!.*<script>).*$/i", $valueSW)) {
			$validationErrorMessage[] = "Invalid Software version.";
			$validationError = true;
		}
		
		// Checking HW
		if($valueHW AND !preg_match("/^(?!.*<script>).*$/i", $valueHW)) {
			$validationErrorMessage[] = "Invalid Hardware version.";
			$validationError = true;
		}
		
		//check MIN
		if (!$valueMIN) {
			$validationErrorMessage[] = "MIN is required.";
			$validationError = true;
		}
		elseif(!ctype_digit($valueMIN) OR strlen($valueMIN) != 10) {
			$validationErrorMessage[] = 'Please provide 10 digits MIN number (ex. 6478841234)';
			$validationError = true;
		}
		
		//check IMEI
		if (!$valueIMEI) {
			$validationErrorMessage[] = "IMEI is required.";
			$validationError = true;
		}
		elseif(!ctype_digit($valueIMEI) OR strlen($valueIMEI) < 14 OR strlen($valueIMEI) > 15) {
			$validationErrorMessage[] = 'Please provide 14-15 digits IMEI number (ex. 357930040012345)';
			$validationError = true;
		}

		//check Result Type ID
		if (!$valueResultTypeID OR $valueResultTypeID==0) {
			$validationErrorMessage[] = "Test Result is required.";
			$validationError = true;
		}
		elseif(!ctype_digit($valueResultTypeID) OR $valueResultTypeID > 5) {
			$validationErrorMessage[] = 'Invalid Test Result selection.  Please select a test result from the list.';
			$validationError = true;
		}

		// Checking comment
		if($valueComment AND preg_match("/<script.*?>/i", $valueComment)) {
			$validationErrorMessage[] = "Invalid comment.  Comment cannot contain script tags.";
			$validationError = true;
		}
		
		if($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			
			$updateResult = "<p>Invalid Parameters</p> <ul style='text-align:left;'>" . implode("", $errorListHtml) ."</ul>";
		}
		else {
		
			//check multiaccess overwrite
			$sqlSELECT = "
				SELECT 
					tr.date_modified, 
					u.display_name, 
					tr.project_id, 
					tr.phase_id, 
					tr.tcg_subject
				FROM {$test_result_table} AS tr
				LEFT JOIN {$user_table} AS u ON tr.tester_id = u.user_id
				WHERE tr.result_id = ?";

			$selectParams = [(int)$_POST['result_id']];  // result_id from POST request
			$selectParamsType = "i";  // Integer type for result_id

			$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
			$row = $result->findOne();

			$project_id = $row['project_id'];
			$phase_id = $row['phase_id'];
			if ($row['date_modified'] == $_POST['date_modified']) {
				$updateSQL = "
					UPDATE {$test_result_table}
					SET sw_ver = ?, hw_ver = ?, MIN = ?, IMEI = ?, tester_id = ?, result_type_id = ?, comment = ?, date_modified = ?, modified_by = ?
					WHERE result_id = ?";

				$updateParams = [
					$valueSW,
					$valueHW,
					$valueMIN,
					$valueIMEI,
					(int)$_POST['tester_id'],
					(int)$_POST['result_type_id'],
					$valueComment,
					date("Y-m-d H:i:s"),
					(int)$current_user_id,
					(int)$_POST['result_id']
				];

				$updateParamsType = "ssiiiissii";  // Types for each parameter: string, string, string, string, string, integer, string, string, integer, integer
				$updateResult = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);

				if (!$updateResult) {
						die('Error: ' . $DB_SECURE->getError());
				} else {
						$updateResult = "Test result saved. (" . date("Y-m-d H:i:s") . ")";
				}

			}
			else {
				$lastUser = $row['display_name'];
				$updateResult = "Test result was being modified by ". $row['display_name'] . " on ". $row['date_modified'] .". Please review the result.";
			}
		}
	}
}
elseif ($_POST['update']==2) {
	$updateResult = $_POST['status_msg'];
}
else {
	#generate new CSRF token
	create_csrf_token();
}
	
//display testcase/test result info
if (isset($_POST['next_result_id']) AND $_POST['next_result_id'] > -1){
	//get next row's test case info and result info
	$sqlSELECT = "
    SELECT sub.display_name AS subName, 
			tc.subject_ref_id, 
			tc.test_case_tcg_id, 
			tc.test_case_name, 
			tc.test_description, 
			tc.preconditions, 
			tc.test_procedure, 
			tc.expected_results, 
			tr.comment, 
			tr.result_type_id, 
			tr.date_modified, 
			tr.project_id, 
			tr.phase_id, 
			tr.tcg_subject, 
			tc.tdg_requirement, 
			tc.multibrand_option
    FROM {$test_result_table} AS tr
    JOIN {$test_case_table} AS tc ON tr.test_case_id = tc.test_case_id
    LEFT JOIN {$tcg_subject_table} AS sub ON sub.tcg_subject_id = tc.tcg_subject
    WHERE tr.result_id = ?";

	$selectParams = [(int)$_POST['next_result_id']]; // next_result_id
	$selectParamsType = "i"; // Integer type for result_id
}	
elseif ($_POST['result_id'] != 'not_in_scope') {
	//get selected test case info and result info
	$sqlSELECT = "
    SELECT sub.display_name AS subName, 
			tc.subject_ref_id, 
			tc.test_case_tcg_id, 
			tc.test_case_name, 
			tc.test_description, 
			tc.preconditions, 
			tc.test_procedure, 
			tc.expected_results, 
			tr.comment, 
			tr.result_type_id, 
			tr.date_modified, 
			tr.project_id, 
			tr.phase_id, 
			tr.tcg_subject, 
			tc.tdg_requirement, 
			tc.multibrand_option
    FROM {$test_result_table} AS tr
    JOIN {$test_case_table} AS tc ON tr.test_case_id = tc.test_case_id
    LEFT JOIN {$tcg_subject_table} AS sub ON sub.tcg_subject_id = tc.tcg_subject
    WHERE tr.result_id = ?";

	$selectParams = [(int)$_POST['result_id']]; // result_id
	$selectParamsType = "i"; // Integer type for result_id
}
else {
	//display test case info only
	$sqlSELECT = "
    SELECT sub.display_name AS subName, 
			tc.subject_ref_id, 
			tc.test_case_tcg_id, 
			tc.test_case_name, 
			tc.test_description, 
			tc.preconditions, 
			tc.test_procedure, 
			tc.expected_results, 
			tc.tcg_subject, 
			tc.tdg_requirement, 
			tc.multibrand_option
    FROM {$test_case_table} AS tc
    LEFT JOIN {$tcg_subject_table} AS sub ON sub.tcg_subject_id = tc.tcg_subject
    WHERE tc.test_case_id = ?";

	$selectParams = [(int)$_POST['testcase_id']]; // testcase_id
	$selectParamsType = "i"; // Integer type for test_case_id
}
$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

if (!$result) {
	$DB_SECURE->getError();
	error_log('Unable to load test-case result form.');
	http_response_code(500);
	exit('Unable to load test-case details. Please try again or contact an administrator.');
}
$row = $result->findOne();

if ($_POST['result_id'] != 'not_in_scope') {
	$project_id = $row['project_id'];
	$phase_id = $row['phase_id'];
	$inscope = true;
}
else
	$inscope = false;
	
$tcg_subject = $row['tcg_subject'];

//update status msg 
if ($updateResult!="") {
	echo "<table class='status_table' cellspacing=0>";
		echo "<tr>";
			echo "<td id='update_status' class='update_status' colspan='3' style='display: block;'>";
				echo htmlspecialchars((string)$updateResult, ENT_QUOTES, 'UTF-8');
			echo "</td>";
		echo "</tr>";
	echo "</table>";
}

//display test case info and result form
echo "<div id='expandTestcaseList' style='padding-left: 50px;'>&#9650; | &#9660;<div id='closeTestcase' style='float: right; font-weight: bold;padding-right: 10px;font-size: 8pt;cursor: pointer;'>Close [X]</div></div>";
echo "<form name='resultForm'><TABLE class='testResult_body'>";
echo "<input type='hidden' id='token' name='token' value='" . htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') . "' />";
//result

if ($inscope) {

	if (isset($_POST['next_result_id']) AND $_POST['next_result_id'] > -1){
		echo "<div id='result_id' style='display: none;'>" . (int)$_POST['next_result_id'] . "</div>";
		echo "<div id='testcase_id' style='display: none;'>" . (int)$_POST['next_testcase_id'] . "</div>";
		echo "<div id='test_row_id' style='display: none;'>" . (int)$_POST['next_row_id'] . "</div>";
	}else{
		echo "<div id='result_id' style='display: none;'>" . (int)$_POST['result_id'] . "</div>";
		echo "<div id='testcase_id' style='display: none;'>" . (int)$_POST['testcase_id'] . "</div>";
		echo "<div id='test_row_id' style='display: none;'>" . (int)$_POST['test_row_id'] . "</div>";
	}

	echo "<div id='date_modified' style='display: none;'>" . htmlspecialchars($row['date_modified'] ?? '', ENT_QUOTES, 'UTF-8') . "</div>";
	//check user type
	$sqlSELECT = "
		SELECT lab_assignment 
		FROM {$lab_assignment_table} 
		WHERE project_id = ? 
		AND phase_id = ?";

	$selectParams = [(int)$project_id, (int)$phase_id]; // project_id and phase_id
	$selectParamsType = "ii"; // Integer type for both project_id and phase_id

	$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
	$count = $result2->getAffectedRows(); // Replacement for num_rows
	$show = false;

	//display result row if is correct lab assignment
	if ($count > 0){
		$row2 = $result2->findOne();

		//is this a scope bundle or traditional TRP Subject Area?
		if (isset($_POST['scope_bundle_id']) AND $_POST['scope_bundle_id']!='null' AND $_POST['scope_bundle_id'] != null AND !empty($_POST['scope_bundle_id'])) {
			if (strpos($row2['lab_assignment'], ",sb.".$_POST['scope_bundle_id']."-".$_SESSION['user_type'].",") === false)
				$show = false;
			else
				$show = true;

		} else {	
			if (strpos($row2['lab_assignment'], ",".$tcg_subject."-".$_SESSION['user_type'].",") === false)
					$show = false;
			else
				$show = true;
		}
	}
}
else
	$show = false;

$canUpdateTestCase = ($_SESSION['tester_type'] ?? ',') !== ',' && $show;
	
//if is tester (and correct lab assignment) or project DL, then button shows result rows
$sqlSELECT = "
	SELECT project_prime_id 
	FROM projects 
	WHERE project_id = ?";

$selectParams = [(int)$_POST['project_id']]; // project_id
$selectParamsType = "i"; // Integer type for project_id
$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
$row2 = $result2->findOne();
$project_prime_id = $row2['project_prime_id'];

if ($project_prime_id == $_SESSION['trp_user_id'] OR ($_SESSION['tester_type']!="," AND $show)){
	$display = '';
	$show = true;
}
else {
	$display = "display: none;";
}
echo "<tr style='".$display.";'><th class='row_name'>Result</th><td class='input_data'>";

//display result types
$sqlSELECT = "
	SELECT * 
	FROM {$test_result_type_table} 
	WHERE status = ?";

$selectParams = [1]; // status is fixed to 1
$selectParamsType = "i"; // Integer type for status

$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
$rows = $result2->findAll();

foreach($rows as $row2){
		echo "<div class='result_btn result_" . (int)$row2['result_type_id'] . "' ><span id='result_name-" . (int)$row2['result_type_id'] . "'>" . htmlspecialchars($row2['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</span><input type='radio' name='result' id='result_val' value='" . (int)$row2['result_type_id'] . "' ";
	if ($row['result_type_id']==$row2['result_type_id'])
		echo "checked";
	echo "/></div>";
}
//score data button
$sqlSELECT = "
	SELECT * 
	FROM {$score_testcase_item_table} 
	WHERE tcg_subject_id = ? 
	AND subject_ref_id = ? 
	AND enabled = ?";

$selectParams = [
	(int)$tcg_subject, 
	(int)$row['subject_ref_id'], 
	1
]; // tcg_subject, subject_ref_id, enabled
$selectParamsType = "iii"; // Integer type for tcg_subject_id, subject_ref_id, and enabled

$result_SCORE = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
$count_SCORE = $result_SCORE->getAffectedRows(); // Replacement for num_rows

if ($count_SCORE > 0) {
//score capturing button
	echo "<div id='score_btn-".$row['subject_ref_id']."' style='float: left;'>";
		echo "<span class='ds'>";
			echo "<span class='lsbb'>";
				echo "<input class='lsb' type='button' value='Results Values'>";
			echo "</span>";
		echo "</span>";
	echo "</div>";
}
//save button will use "update_testResult.php"
echo "<div id='save_result_btn'>";
echo "<span class='ds'>";
	echo "<span class='lsbb'>";
		echo "<input class='lsb' type='button' value='Save Result'>";
	echo "</span>";
echo "</span>";
echo "</div>";

//save button will use "update_testResult.php"
echo "<div style='float: right;padding-top: 5px;'>";
echo "Goto Next Test Case <input type='checkbox' id='goto_next' ";
if (isset($_POST['next_result_id']) AND $_POST['next_result_id'] > -1) {
	echo "checked='checked'";
}
echo "/>";
echo "</div>";
echo "<div class='clearFloat'></div></td></tr>";
//comment
if ($show) {
	echo "<tr style='".$display.";'><th class='row_name'>Comment</th><td class='input_data'><textarea id='comment' rows='3' cols='90' maxlength='1000' onkeyup='if(this.value.length>1000) {this.value=this.value.substr(0,999)}'>" . ((isset($row['comment']))?htmlspecialchars(stripcslashes($row['comment'])):'') ."</textarea></td></tr>";
}

if (isset($_POST['next_result_id']) AND $_POST['next_result_id'] > -1) {
	$current_testcase_id = $_POST['next_testcase_id'];
}
else {
	$current_testcase_id = $_POST['testcase_id'];
}

//if ($_POST['result_id'] != 'not_in_scope') {
	//existing result info
	echo "<tr><th width='150' class='row_name'>Tester Info</th><td class='fixed_data'>";
	
	#get test case info
	$sqlSELECT = "
		SELECT 
			tcg_subject, 
			subject_ref_id, 
			related_tc_trp_id, 
			related_tc_ref_id 
		FROM {$test_case_table} 
		WHERE test_case_id = ?";

	$selectParams = [(int)$current_testcase_id]; // current_testcase_id
	$selectParamsType = "i"; // Integer type for test_case_id

	$resultTC = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
	$rowTC = $resultTC->findOne(); // Replacement for fetch_assoc

	$_related_tc_trp_id = $rowTC['related_tc_trp_id'];
	$_related_tc_ref_id = $rowTC['related_tc_ref_id'];
	$_tcg_subject_id = $rowTC['tcg_subject'];
	$_subject_ref_id = $rowTC['subject_ref_id'];
	
	//get tester name, sw info from previous test results for each phases
	$sqlSELECT = "
		SELECT u.display_name AS user, 
			tr.min, 
			tr.sw_ver, 
			tr.hw_ver, 
			tr.imei, 
			tr.date_modified, 
			ph.display_name AS phase, 
			ph.phase_order, 
			tr.test_case_id, 
			ut.display_name AS accountType
		FROM {$test_result_table} AS tr
		LEFT JOIN {$user_table} AS u ON u.user_id = tr.modified_by
		LEFT JOIN {$user_type_table} AS ut ON u.user_type = ut.user_type_id
		LEFT JOIN {$phase_table} AS ph ON ph.phase_id = tr.phase_id
		LEFT JOIN {$test_case_table} AS tc ON tc.test_case_id = tr.test_case_id
		WHERE tr.project_id = ? 
			AND tc.tcg_subject = ? 
			AND tc.subject_ref_id = ? 
			AND result_type_id IS NOT NULL
		ORDER BY ph.phase_order";

	$selectParams = [
		(int)$_POST['project_id'], 
		(int)$_tcg_subject_id, 
		(int)$_subject_ref_id
	]; // project_id, tcg_subject, subject_ref_id
	$selectParamsType = "iii"; // Integer type for all three parameters

	$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
	
	//store previous test results rows into array first
	$_prevTestResultsArr = array();
	while($_temp = $result2->findOne()){
		$_prevTestResultsArr[$_temp['phase_order']] = $_temp;
	}

	//any related test case?  if yes, pull the test results	
	if (!empty($_related_tc_trp_id) AND !empty($_related_tc_ref_id)) {
		//get all test case id
		$sqlSELECT = "
			SELECT u.display_name AS user, 
				tr.min, 
				tr.sw_ver, 
				tr.hw_ver, 
				tr.imei, 
				tr.date_modified, 
				ph.display_name AS phase, 
				ph.phase_order, 
				tr.test_case_id, 
				ut.display_name AS accountType
			FROM {$test_result_table} AS tr
			LEFT JOIN {$user_table} AS u ON u.user_id = tr.modified_by
			LEFT JOIN {$user_type_table} AS ut ON u.user_type = ut.user_type_id
			LEFT JOIN {$phase_table} AS ph ON ph.phase_id = tr.phase_id
			LEFT JOIN {$test_case_table} AS tc ON tc.test_case_id = tr.test_case_id
			WHERE tr.project_id = ? 
				AND tc.tcg_subject = ? 
				AND tc.subject_ref_id = ? 
				AND result_type_id IS NOT NULL
			ORDER BY ph.phase_order";

		$selectParams = [
			(int)$_POST['project_id'], 
			(int)$_related_tc_trp_id, 
			(int)$_related_tc_ref_id
		]; // project_id, tcg_subject, subject_ref_id
		$selectParamsType = "iii"; // Integer type for all three parameters

		$resultRelated = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
		$_result_count = $resultRelated->getAffectedRows(); // Replacement for num_rows

		if ($_result_count > 0)
			$resultRelated_found = true;
		else 
			$resultRelated_found = false;
	}
	else {
		$resultRelated_found = false;
	}
	
	//combine the current test case's result and related test case's result in array
	$_result_combined = array();
	
	#related test case result
	if ($resultRelated_found) {
		while($row2 = $resultRelated->findOne()){
			$_result_combined[$row2['phase_order']] = $row2;
		}
	}
	
	#current test case result.  Overwrite -> always use current test case result if available	
	foreach($_prevTestResultsArr AS $_phase_order => $_data) {
		$_result_combined[$_phase_order] = $_data;
	}
	
	foreach($_result_combined AS $_phase_order => $row2) {
		echo "<div style='float: left; width: 250px'><b>Phase:</b> ". $row2['phase']. "</div>";
		echo "<div style='float: left; width: 300px'><b>Tester:</b> ". $row2['user'] ." (". $row2['accountType'] .")</div>";
		echo "<div style='float: left; width: 200px'><b>Date Modified:</b> ". $row2['date_modified'] ."</div><br>";
		echo "<div style='float: left; width: 250px'><b>SW:</b> ". $row2['sw_ver'] ."</div>";
		echo "<div style='float: left; width: 150px'><b>HW:</b> ". $row2['hw_ver'] ."</div>";
		echo "<div style='float: left; width: 150px'><b>IMEI:</b> ". $row2['imei'] ."</div>";
		echo "<div style='float: left; width: 100px'><b>MIN:</b> ". $row2['min'] ."</div><br><br>";
	}
echo "</td></tr>";
//}
//TDG requirements

echo "<tr><th width='150' class='row_name'>TDG Requirement ID</th><td class='fixed_data'>";

//we fetch for TDG requirement if there is one or more requirement
$tdgCount = 0;
if (!empty($row['tdg_requirement'])) {
	$sqlSELECT = "
		SELECT req_id, display_name 
		FROM {$tdg_req_table} 
		WHERE CONCAT('%,', req_id, ',%') LIKE ?";

	$selectParams = [
	  '%' . $row['tdg_requirement'] . '%'
	]; // Construct the parameter value for the LIKE clause
	$selectParamsType = "s"; // String type for the LIKE parameter

	$result3 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
	$tdgCount = $result3->getAffectedRows(); // Replacement for num_rows
}
if ($tdgCount > 0) {
	while($row3 = $result3->findOne()){
		echo "<div class='tdgReqView_links' id='tdgReqView-" . (int)$row3['req_id'] . "'>" . htmlspecialchars($row3['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</div>, ";
	}
}
else 
	echo "n/a";

echo "</td></tr>";
//test case ID
echo "<tr><th width='150' class='row_name'>Test Case ID</th><td class='fixed_data'><div style='float: left;padding-top: 8px;'>".$row['subName']."-".$row['subject_ref_id'];
//if old test case id exist, display it
if ($row['test_case_tcg_id'] != null) {
	echo " (". $row['test_case_tcg_id'] .")";
}
echo "</div>";
//show "Multi-Brand" if this is a multi-brand test case
if ($row['multibrand_option'] == 2 ) {
	echo " <div style='float: left;padding-left: 10px;padding-top: 7px;color: #993300;font-weight: bold;'>(Multibrand Test Case)</div>";
}

	//show 'past test results' button.  it will pop a new window and show all past results for all projects
	echo "<div style='float: right;' id='showPastResults_btn__". $row['subject_ref_id'] ."__".$tcg_subject."'>";
		echo "<span class='ds'>";
			echo "<span class='lsbb'>";
				echo "<input class='lsb' type='button' value='Show past results from other projects'>";
			echo "</span>";
		echo "</span>";
	echo "</div>";
	
	if ($count_SCORE > 0 AND $display == "display: none;") {
	//score capturing button
		echo "<div id='score_RO_btn-".$row['subject_ref_id']."' style='float: right;'>";
			echo "<span class='ds'>";
				echo "<span class='lsbb'>";
					echo "<input class='lsb' type='button' value='Results Values'>";
				echo "</span>";
			echo "</span>";
		echo "</div>";
	}
	
	//show 'enable test case' button if it is 'out of scope' for the phase and it is admin account
	if ($_POST['result_id'] == 'not_in_scope' AND $_SESSION['user_type'] == 1) {
		echo "<div class='clear'></div>";
		echo "<div style='float: right;' id='enableTestCase_btn-" . (int)$_POST['testcase_id'] . "'>";
		echo "<span class='ds'>";
			echo "<span class='lsbb'>";
				echo "<input class='lsb' type='button' value='Enable this test case for testing'>";
			echo "</span>";
		echo "</span>";
		echo "</div>";
	}
	
echo "</td></tr>";		
//test case name
echo "<tr><th class='row_name'>Test Case Name</th><td class='fixed_data'>" . htmlspecialchars($row['test_case_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";
//test description
echo "<tr><th class='row_name'>Test Description</th><td class='fixed_data'>" . nl2br(htmlspecialchars($row['test_description'] ?? '', ENT_QUOTES, 'UTF-8')) . "</td></tr>";
//preconditions
echo "<tr><th class='row_name'>Preconditions</th><td class='fixed_data'>" . nl2br(htmlspecialchars($row['preconditions'] ?? '', ENT_QUOTES, 'UTF-8')) . "</td></tr>";
//test procedure
echo "<tr><th class='row_name'>Test Procedure</th><td class='fixed_data'>" . nl2br(htmlspecialchars($row['test_procedure'] ?? '', ENT_QUOTES, 'UTF-8')) . "</td></tr>";
//expected results
echo "<tr><th class='row_name'>Expected Results</th><td class='fixed_data'>" . nl2br(htmlspecialchars($row['expected_results'] ?? '', ENT_QUOTES, 'UTF-8')) . "</td></tr>";
//test case update
echo "<tr><th class='row_name'>Test Case Update</th><td class='fixed_data'>";
//show update button only when this user has the active phase/test-area assignment
echo "<div id='testcase_update_fixed'>";	
	if ($canUpdateTestCase) {
		echo "<div style='float: right;' id='updateTestCase_Btn'>";
			echo "<span class='ds'>";
				echo "<span class='lsbb'>";
					echo "<input class='lsb' type='button' value='Update Test Case'>";
				echo "</span>";
			echo "</span>";
		echo "</div>";
	}
	
	//display update details
	echo "<div id='update_details_fixed' style='float: left;padding-top: 10px;'>";
		$sqlSELECT = "
			SELECT 
				u.display_name AS updated_by, 
				tcu.details, 
				tcu.date_updated
			FROM {$test_case_update_table} AS tcu
			LEFT JOIN {$user_table} AS u ON u.user_id = tcu.updated_by
			WHERE tcu.test_case_id = ?";

		$selectParams = [
			(int)$_POST['testcase_id']
		]; // test_case_id
		$selectParamsType = "i"; // Integer type for test_case_id

		$result4 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
		$count = $result4->getAffectedRows(); // Replacement for num_rows

		if ($count > 0) {
			$row4 = $result4->findOne();
			echo "<b>Updated By: ". $row4['updated_by'] ." on ". $row4['date_updated'] ."</b>";
			echo "<br><br>";
			echo nl2br(htmlspecialchars($row4['details'] ?? '', ENT_QUOTES, 'UTF-8'));
		}
		else {
			echo "N/A";
		}
	echo "</div>";
echo "</div>";

//update input section
echo "<div id='testcase_update_input' style='display: none;'>";
	echo "<div style='float: right;'>";
		//save button
		echo "<div id='saveUpdateTestCase_btn-" . (int)$_POST['testcase_id'] . "'>";
			echo "<span class='ds'>";
				echo "<span class='lsbb'>";
					echo "<input class='lsb' type='button' value='Save'>";
				echo "</span>";
			echo "</span>";
		echo "</div>";
		//cancel button
		echo "<div id='cancelUpdateTestCase_Btn'>";
			echo "<span class='ds'>";
				echo "<span class='lsbb'>";
					echo "<input class='lsb' type='button' value='Cancel'>";
				echo "</span>";
			echo "</span>";
		echo "</div>";
	echo "</div>";
	//textarea
	echo "<div style='float: left;'>";
		echo "<textarea id='update_details' cols='90' rows='3'>";
		if ($count > 0)
			echo htmlspecialchars($row4['details'] ?? '', ENT_QUOTES, 'UTF-8');
		echo "</textarea>";
	echo "</div>";
echo "</div>";
echo "</td></tr>";
echo "</form></table>";
?>