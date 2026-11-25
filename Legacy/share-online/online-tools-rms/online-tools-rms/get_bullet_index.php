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
	AND bullet_parent_id = ? 
	AND bullet_index = 0";

$sqlParams = [
	(int)$_POST['tcg_subject'],
	(int)$_POST['parent_id']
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
		AND bullet_parent_id = ? 
		ORDER BY bullet_index ASC, subject_ref_id ASC, req_version DESC";

	$sqlParams = [
		(int)$_POST['tcg_subject'],
		(int)$_POST['parent_id']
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

//display drop down list
$sqlSELECT = "
	SELECT 
		req.req_id, 
		req.subject_id, 
		req.subject_ref_id, 
		req.bullet_index, 
		sub.display_name AS subName, 
		req.requirement_description 
	FROM {$rms_req_table} AS req
	LEFT JOIN {$rms_subject_table} AS sub ON sub.subject_id = req.subject_id
	WHERE req.bullet_parent_id = ? 
	AND req.req_id <> ?
	ORDER BY req.bullet_index, req.req_version DESC";

$sqlParams = [
	(int)$_POST['parent_id'],
	(int)$_POST['req_id']
];
$sqlParamsType = "ii";

$result3 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
$rows3 = $result3->findAll();
$count = $result3->getAffectedRows();
echo "<select id='bullet_index'>";
echo "<option value='1'>First</option>";
if ($count>0) {
	$lastSubRefID = 0;
	foreach($rows3 as $row3){
		//check if this is the latest version, if not, don't display
		$sqlSELECT = "
			SELECT req_id 
			FROM {$rms_req_table} 
			WHERE subject_ref_id = ? 
			AND subject_id = ? 
			ORDER BY req_version DESC";

		$sqlParams = [
			(int)$row3['subject_ref_id'],
			(int)$row3['subject_id']
		];
		$sqlParamsType = "ii";

		$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$rowTemp = $resultTemp->findOne();
		
		//only display the latest version
		if ($rowTemp['req_id'] == $row3['req_id']) {
			$lastSubRefID = $row3['subject_ref_id'];
			
			echo "<option value='". ($row3['bullet_index']+1) ."' ";
			if ($rowCurrent['bullet_index'] > $row3['bullet_index'] AND $_POST['req_id'] != 0)
				echo "selected='selected' ";
			echo ">After: ". $row3['subName'] ."-".$row3['subject_ref_id']." - ". substr($row3['requirement_description'],0,50);
			if (strlen($row3['requirement_description']) > 50)
				echo "...";
			echo "</option>";	
		}
	}
} 
echo "</select>";
?>