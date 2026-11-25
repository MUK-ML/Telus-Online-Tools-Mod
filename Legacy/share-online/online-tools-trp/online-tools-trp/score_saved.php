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

#do we have matching csrf token?
if (!validate_csrf_token($_POST['token'])) {
	echo "Page token expired.  Please refresh the page and try again.";
}
else {
	
	
	
	// INPUT VALIDATIONS
	$validationError = false; // To track if any validation fails
	$validationErrorMessage = []; // Array to store error messages

	// Fetch field values
	$valueScoreArr = $_POST['scoreArr'] ?? [];
	if (!is_array($valueScoreArr)) {
		echo "Invalid score data.";
		exit();
	}
	
	foreach($valueScoreArr AS $_key => $_val) {
		//optional, numeric value only
		if (trim($_val) != '' AND $_val != 'undefined' AND !is_numeric($_val)) {
			$validationError = true;
			break;
		}
	}
	
	if($validationError) {		
		echo "Invalid Parameters.  Data field only accept a numeric value no greater than 10 digits with 2 decimal place. Example: 1234567890.12";
		exit();
	}	

	//connect to DB
	$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

	$scoreArr = $valueScoreArr;
	$phaseArr = $_POST['phaseArr'] ?? [];
	if (!is_array($phaseArr)) {
		echo "Invalid phase data.";
		exit();
	}
	$project_id = (int)($_POST['project_id'] ?? 0);
	$phase_id = (isset($_POST['phase_id'])?$_POST['phase_id']:'');
	$updateResult = false;

	//get phase from database if not available from post
	if ($phase_id == '' OR $phase_id == null OR $phase_id=='null') {
		$sqlSELECT = "SELECT phase_id FROM {$project_table} WHERE project_id = ?";
		$sqlParams = [(int)$project_id];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$row = $result->findOne();
		$phase_id = $row['phase_id'];
	}

	foreach($scoreArr AS $id => $value) {
		//remove undefined items from array
		if ($scoreArr[$id] == 'undefined') {
				unset($scoreArr[$id]);
		}
		else {
				//compare value with db. If changed, then update.
				$sqlSELECT = "
						SELECT *
						FROM {$score_project_items_table}
						WHERE testcase_item_id = ? 
						AND project_id = ?";
						
				$sqlParams = [
						(int)$id,
						(int)$project_id
				];
				$sqlParamsType = "ii";
				
				$result_SCORE = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$count_SCORE = $result_SCORE->getAffectedRows();
				
				//check if phase_id is being specified or not.
				if (!isset($phaseArr[$id]) || $phaseArr[$id] == 'undefined') {
						$item_phase_id = $phase_id;
				}
				else {
						$item_phase_id = $phaseArr[$id];
				}
				
				//check if score already exist
				if ($count_SCORE > 0) {
						$row = $result_SCORE->findOne();
						//if score is different, then update
						
						if (($row['captured_data'] != $value OR $row['phase_id'] != $item_phase_id) AND $value != '') {
								$updateSQL = "
										UPDATE {$score_project_items_table}
										SET captured_data = ?,
												phase_id = ?,
												last_modified = ?,
												last_modified_by = ?
										WHERE project_id = ? 
										AND testcase_item_id = ?";
								
								$sqlParams = [
										$value,
										(int)$item_phase_id,
										date("Y-m-d H:i:s"),
										(int)$current_user_id,
										(int)$project_id,
										(int)$id
								];
								$sqlParamsType = "sisiii";
								
								$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);
								if ($result->getAffectedRows() === -1) {
										die('Error: ' . $DB_SECURE->getError());
										$updateResult = false;
								}
								else {
										$updateResult = true;
								}
								
								if ($row['phase_id'] != $phase_id) {
										$description = 'New phase value.';
								}
								else {
										$description = "Change current phase value.";
								}
								$old_phase_id = $row['phase_id'];
								
								//save history of changes
								$insertSQL = "
										INSERT INTO {$score_history_table}
										(project_id, item_id, description, old_phase_id, phase_id, old_value, new_value, modified_by, modified_date)
										VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
								
								$sqlParams = [
										(int)$project_id,
										(int)$id,
										$description,
										(int)$old_phase_id,
										(int)$item_phase_id,
										$row['captured_data'],
										$value,
										(int)$current_user_id,
										date("Y-m-d H:i:s")
								];
								$sqlParamsType = "iisiissis";
								
								$result = $DB_SECURE->query($insertSQL, $sqlParams, $sqlParamsType);
								if ($result->getAffectedRows() === -1) {
										die('Error1: ' . $DB_SECURE->getError());
								}
						}
				}
				elseif ($value != '') {    //score does not exist, insert new row
						$insertSQL = "
								INSERT INTO {$score_project_items_table}
								(testcase_item_id, project_id, captured_data, phase_id, last_modified, last_modified_by)
								VALUES (?, ?, ?, ?, ?, ?)";
						
						$sqlParams = [
								(int)$id,
								(int)$project_id,
								$value,
								(int)$item_phase_id,
								date("Y-m-d H:i:s"),
								(int)$current_user_id
						];
						$sqlParamsType = "iisisi";
						
						$result = $DB_SECURE->query($insertSQL, $sqlParams, $sqlParamsType);
						if ($result->getAffectedRows() === -1) {
								die('Error: ' . $DB_SECURE->getError());
								$updateResult = false;
						}
						else {
								$updateResult = true;
						}
						
						$description = "New value captured";
						//save history of changes
						$insertSQL = "
								INSERT INTO {$score_history_table}
								(project_id, item_id, description, old_phase_id, phase_id, old_value, new_value, modified_by, modified_date)
								VALUES (?, ?, ?, NULL, ?, NULL, ?, ?, ?)";
						
						$sqlParams = [
								(int)$project_id,
								(int)$id,
								$description,
								(int)$item_phase_id,
								$value,
								(int)$current_user_id,
								date("Y-m-d H:i:s")
						];
						$sqlParamsType = "iisisis";
						
						$result = $DB_SECURE->query($insertSQL, $sqlParams, $sqlParamsType);
						if ($result->getAffectedRows() === -1) {
								die('Error: ' . $DB_SECURE->getError());
						}
				}            
		}
	}

	if ($updateResult)
		echo "Value(s) Saved!";
	else 
		echo "No Changes made.";
}
?>