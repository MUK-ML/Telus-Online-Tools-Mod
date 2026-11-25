<?php
include("configuration.php"); 
require_once("database/database.php");
require_once("validator.php");
require_once("app_functions.php");

//start session
Start_Session();

//check if session is active
CheckSession();

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

// SECURITY FIX: Validate CSRF token on AJAX endpoint for defense-in-depth protection
if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
	error_log('Security: CSRF token validation failed on ajax_req_list.php for IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
	die('Security validation failed. Please refresh the page and try again.');
}

// Validation
if ($_POST['view_option']=='selected' OR $_POST['view_option']=='all') {
	//skip numeric validation if user select default empty value or 'all'
}
else {
	try {
		$validateData = $_POST;

		$validationRules = [
			[
				'id' => 'view_option',
				'fieldName' => "Requirements ID",
				'rules' => ['numeric'],
				'errorMessage' => "Invalid requirements ID. Only numeric value allowed."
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
}

//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

echo "<table class='projectInfo' cellspacing='0'>";
	//get device category array pair
	$sqlSELECT = "SELECT * FROM ". $category_table ." ORDER BY device_category_id";
	$result2 = $DB->query($sqlSELECT);
	$cat = array();
	while($row2 = $result2->fetch_assoc()) {
		$cat[$row2['device_category_id']] = substr($row2['display_name'], 0,1);
	}												
	//get brand array pair
	$sqlSELECT = "SELECT * FROM ". $brand_table ." ORDER BY brand_id";
	$result2 = $DB->query($sqlSELECT);
	$brand = array();
	while($row2 = $result2->fetch_assoc()) {
		$brand[$row2['brand_id']] = substr($row2['display_name'], 0,1);
	}

	//get spec version array pair
	$sqlSELECT = "SELECT * FROM ". $rms_version_table ." ORDER BY ver_id";
	$result2 = $DB->query($sqlSELECT);
	$spec_ver = array();
	while($row2 = $result2->fetch_assoc()) {
		$spec_ver[$row2['ver_id']] = $row2['display_name'];
	}
	//get latest 3 spec ver_id
	$_max3SpecVer = array_slice($spec_ver,-3,3,true);
	$_whereArr = array();
	foreach($_max3SpecVer AS $_key => $_val) {
		$_whereArr[] = 'version LIKE "%,'.$_key.',%"';
	}
	$_whereStr = ' WHERE ('. implode(' OR ',$_whereArr) .')';
	
	// SECURITY FIX: Use prepared statements instead of string concatenation to prevent SQL injection
	$sqlSELECT = "SELECT req.*, lvl.display_name AS reqLvlName, sub.display_name AS subjectName FROM ". $rms_req_table ." AS req";
	$sqlSELECT = $sqlSELECT. " LEFT JOIN ". $rms_subject_table ." AS sub ON sub.subject_id=req.subject_id";
	$sqlSELECT = $sqlSELECT. " LEFT JOIN ". $rms_req_level_table ." AS lvl ON lvl.req_level_id=req.req_level";
	$sqlSELECT = $sqlSELECT. $_whereStr;
	
	// Build additional WHERE conditions using prepared statement with bound parameters
	if ($_POST['view_option'] == 'selected') {
		// Use prepared statement for LIKE pattern with user input (string parameter)
		$sqlSELECT .= " AND ? LIKE CONCAT('%,',req.req_id,',%')";
		$DB_SECURE->query($sqlSELECT, array($_POST['selected_req_list']), 's');
	} elseif ($_POST['view_option'] != 'all') {
		// Use prepared statement for numeric subject_id (integer parameter)
		$sqlSELECT .= " AND req.subject_id = ?";
		$DB_SECURE->query($sqlSELECT, array((int)$_POST['view_option']), 'i');
	} else {
		// No additional filtering, execute query as-is
		$DB_SECURE->query($sqlSELECT, array(), '');
	}
	
	$result2 = $DB_SECURE->findAll();
	$sqlSELECT = $sqlSELECT. " ORDER BY sub.display_name, req.subject_ref_id, req_version DESC";
	$lastSubRefID = '';
	$lastVer = '';
	$tcCount = count($result2);
	if ($tcCount > 0) {
		foreach($result2 as $row2) {
			//if (strpos($_POST['selected_req_list'],",".$row2['req_id'].",") !== false OR $lastSubRefID != $row2['subject_ref_id']) 
			//{
				$lastSubRefID = $row2['subject_ref_id'];
				$lastVer = $row2['req_version'];
				echo "<tr id='req_row-". $row2['req_id'] ."' ";
				/*
				if (strpos($rowCurrent['tdg_requirement'],",".$row2['req_id'].",") === false)
					echo " class='req_notSelected' style='display: none;' ";
				else
					echo " class='req_selected' ";
				*/
				echo ">";
					echo "<td class='center_l req_id' style='border-right: 0;border-left: 1px solid #ccc;width: 10px;padding: 0;'>&nbsp;</td>";
					//Requirement ID / Version
					echo "<td class='even req_id' style='width: 100px;'><div id='reqID_display-". (int)$row2['req_id'] ."'>". htmlspecialchars($row2['subjectName'], ENT_QUOTES, 'UTF-8') ."-". (int)$row2['subject_ref_id'] ." (Ver.". (int)$row2['req_version'] .")</div></td>";
					//Name
					echo "<td class='even req' style='width: 290px;padding-left: 5px;word-wrap: break-word;'><div style='width: 290px; word-wrap: break-word;'>". htmlspecialchars($row2['requirement_description'], ENT_QUOTES, 'UTF-8') ."</div></td>";
					//Requirement Level
					echo "<td class='even req' style='width: 30px;text-align: center;'>". htmlspecialchars($row2['reqLvlName'], ENT_QUOTES, 'UTF-8') ."</td>";
					//Device Category
					echo "<td class='even req' style='width: 60px;text-align: center;'>";
					$inscope_categories = array_filter(explode('::',$row2['device_category']));
				
					$inscope_category_names = '';
					foreach ($inscope_categories AS $catID) {
						if ($cat[$catID] != '')
							$inscope_category_names = $inscope_category_names. substr($cat[$catID],0,1).", ";
					}
					if ($inscope_category_names != '')
						echo substr($inscope_category_names,0,-2);

					echo "</td>";
					//brands
					echo "<td class='even req' style='width: 60px;text-align: center;'>";
					$inscope_brands = array_filter(explode('::',$row2['brands']));
					$inscope_brand_names = '';
					foreach ($inscope_brands AS $brandID) {
						if (isset($brand[$brandID]) && $brand[$brandID] != '')
							$inscope_brand_names = $inscope_brand_names. substr($brand[$brandID],0,1).", ";
					}
					if ($inscope_brand_names != '')
						echo substr($inscope_brand_names,0,-2);

					echo "</td>";
					//spec version
					echo "<td class='even req' style='width: 60px;text-align: center;'>";
					$inscope_ver = array_filter(explode(',',$row2['version']));
					$inscope_ver_names = '';
					foreach ($inscope_ver AS $verID) {
						if (isset($spec_ver[$verID]) && $spec_ver[$verID] != '')
							$inscope_ver_names = $inscope_ver_names. $spec_ver[$verID].", ";
					}
					if ($inscope_ver_names != '')
						echo substr($inscope_ver_names,0,-2);

					echo "</td>";
					//covered test case
					echo "<td class='even req' style='width: 80px;text-align: left;padding-left: 10px;'>";
					// SECURITY FIX: Use prepared statement instead of string concatenation
					$sqlTC = "SELECT DISTINCT tc.subject_ref_id, sub.display_name AS subName FROM ". $trpms_test_case_table ." AS tc";
					$sqlTC = $sqlTC. " LEFT JOIN ". $trpms_subject_table ." AS sub ON sub.tcg_subject_id=tc.tcg_subject";
					$sqlTC = $sqlTC. " WHERE tc.tdg_requirement LIKE CONCAT('%,',?,',%')";
					$DB_SECURE->query($sqlTC, array($row2['req_id']), 'i');
					$resultTC = $DB_SECURE->findAll();
					$tcCount = count($resultTC);
					if ($tcCount > 0) {
						$tc = '';
						foreach($resultTC AS $rowTC) {
							$tc = $tc. htmlspecialchars($rowTC['subName'], ENT_QUOTES, 'UTF-8') ."-TC-". (int)$rowTC['subject_ref_id'] ."<br>";
						}
						echo substr($tc,0,-4);
					}
					echo "</td>";
					echo "<td class='even req' style='text-align: center;border-right: 0px;'><input name='reqID_checkbox' id='reqID-". $row2['req_id'] ."' type='checkbox' ";
					if (strpos($_POST['selected_req_list'],",".$row2['req_id'].",") !== false)
						echo "checked='checked' ";
					echo "/></td>";
					echo "<td class='center_r' style='width: 10px;border-left: 0px;'>&nbsp;</td>";
				echo "</tr>";
			//}
		}
	}
	else 
		echo "<td style='text-align: center;'>No Requirements Found</td>";
echo "</table>";

?>