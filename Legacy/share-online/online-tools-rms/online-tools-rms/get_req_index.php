<?php
include("configuration.php"); 
require_once("database/database.php");

//start session
Start_Session();

//check if session is active
CheckSession();

//This script is to get the list of bullet index under POST['parent_id']

//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

//test area name
$testAreaName = $_POST['test_area_name'];

//get row current
if ($_POST['req_id'] != 0) {
	$sqlSELECT = "
		SELECT * 
		FROM {$rms_req_table} 
		WHERE req_id = ?";

	$sqlParams = [
		(int)$_POST['req_id']
	];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$rowCurrent = $result->findOne();
}

//if there are requirements with bullet_order=0, then fix ordering first
$sqlSELECT = "
	SELECT req_id 
	FROM {$rms_req_table} 
	WHERE subject_id = ? 
	AND header_id = ? 
	AND bullet_index = 0 
	AND format_id = 1";

$sqlParams = [
	(int)$_POST['tcg_subject'],
	(int)$_POST['header_id']
];
$sqlParamsType = "ii";

$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
$countTemp = $resultTemp->getAffectedRows();

if ($countTemp > 0) {
	//fix ordering for bullets
	$sqlSELECT = "
		SELECT req_id 
		FROM {$rms_req_table} 
		WHERE subject_id = ? 
		AND header_id = ? 
		AND format_id = 1 
		ORDER BY bullet_index ASC, subject_ref_id ASC, req_version DESC";

	$sqlParams = [
		(int)$_POST['tcg_subject'],
		(int)$_POST['header_id']
	];
	$sqlParamsType = "ii";

	$resultIndex = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$rowsIndex = $resultIndex->findAll();
	$countIndex = $resultIndex->getAffectedRows();

	if ($countIndex > 0) {
		$order_index = 1;
		foreach($rowsIndex as $rowIndex){
			$updateSQL = "
				UPDATE {$rms_req_table} 
				SET bullet_index = ? 
				WHERE req_id = ?";

			$updateParams = [
				(int)$order_index,
				(int)$rowIndex['req_id']
			];
			$updateParamsType = "ii";

			$updateResult = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);
			
			if ($updateResult->getAffectedRows() === -1) {
				db_fail('Unable to fix Requirement Order Index', $DB_SECURE->getError());
			}
			
			$order_index++;
		}
	}
}				

//display drop down list with all requirements within the same header group		
echo "<select id='req_order_index' ";
	if (isset($rowCurrent) AND $rowCurrent['format_id'] > 1) {
		echo " disabled='disabled'";
	}
echo ">";
	echo "<option value='1'>First</option>";
	//get all requirement under root header as drop down list option
	$sqlSELECT = "
		SELECT * 
		FROM {$rms_req_table}
		WHERE subject_id = ? 
		AND header_id = ? 
		AND req_id <> ? 
		AND format_id = 1
		ORDER BY bullet_index ASC, subject_ref_id ASC, req_version DESC";

	$sqlParams = [
		(int)$_POST['tcg_subject'],
		(int)$_POST['header_id'],
		(int)$_POST['req_id']
	];
	$sqlParamsType = "iii";

	$resultIndex = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$rowsIndex = $resultIndex->findAll();
	$countIndex = $resultIndex->getAffectedRows();

	if ($countIndex > 0) {
		$lastSubRefID = 0;
		$found = false;
		foreach($rowsIndex as $rowIndex){
			//check if this is the latest version. if not, dont show
			$sqlSELECT = "
				SELECT req_id 
				FROM {$rms_req_table} 
				WHERE subject_id = ? 
				AND subject_ref_id = ? 
				ORDER BY req_version DESC";

			$sqlParams = [
				(int)$_POST['tcg_subject'],
				(int)$rowIndex['subject_ref_id']
			];
			$sqlParamsType = "ii";

			$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$rowTemp = $resultTemp->findOne();
			
			if ($rowTemp['req_id'] == $rowIndex['req_id'] ) {
				//show requirements under header sorted by order index
				echo "<option value='". ($rowIndex['bullet_index']+1) ."'";
				if (isset($rowCurrent) AND $rowIndex['bullet_index']>=$rowCurrent['bullet_index'] AND $_POST['req_id'] != 0)
					$found = true;
				if ($_POST['req_id'] != 0 AND !$found) {
					echo " selected='selected'";	
				}
				echo ">After: ". $testAreaName ."-". $rowIndex['subject_ref_id'] ." - ". substr($rowIndex['requirement_description'],0,50);
				if (strlen($rowIndex['requirement_description']) > 50)
					echo "...";
				echo "</option>";

			}
		}
	}
echo "</select>";

?>