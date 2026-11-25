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

// Validation
try {
	$validateData = $_POST;

	$noScriptCheck = function($value) {
		return preg_match('/<script>/', $value) === 0;
	};

	$validationRules = [
		[
			'id' => 'subject_id',
			'fieldName' => "Subject ID",
			'rules' => ['numeric'],
			'errorMessage' => "Only numeric values allowed."
		],
		[
			'id' => 'ver_id',
			'fieldName' => "Version ID",
			'rules' => ['numeric'],
			'errorMessage' => "Only numeric values allowed."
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

//get requirement ver_id
$sqlSELECT = "
	SELECT rms_ver_id 
	FROM {$trpms_version_table} 
	WHERE ver_id = ?";

$sqlParams = [
	(int)$_POST['ver_id']
];
$sqlParamsType = "i";

$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
$row = $result->findOne();
$rms_ver_id = $row['rms_ver_id'];

//result table
echo "<table cellspacing='0' border='1' style='border-width:1px;border-collapse: collapse;'>";
	//header row
	echo "<tr>";
		echo "<th style='width: 300px;'>Requirement ID</th>";
		echo "<th style='width: 30px;'>Req Lvl</th>";
		echo "<th style='width: 300px;'>Problem</th>";
	echo "</tr>";
	
	if ($rms_ver_id != 0 AND $rms_ver_id != '') {
		//get requirements according to selected view
		$sqlSELECT = "
			SELECT 
				req.*,
				lvl.display_name AS reqLvlName,
				sub.display_name AS subjectName 
			FROM {$rms_req_table} AS req
			LEFT JOIN {$rms_subject_table} AS sub 
				ON sub.subject_id = req.subject_id
			LEFT JOIN {$rms_req_level_table} AS lvl 
				ON lvl.req_level_id = req.req_level
			WHERE req.subject_id = ? 
			AND req.version LIKE ?
			ORDER BY sub.display_name, req.subject_ref_id, req_version DESC";

		$sqlParams = [
			(int)$_POST['subject_id'],
			'%,' . $rms_ver_id . ',%'
		];
		$sqlParamsType = "is";

		$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$lastSubRefID = '';
		$lastVer = '';
		$tcCount = $DB_SECURE->getAffectedRows();

		if ($tcCount > 0) {
			$rows2 = $result2->findAll();
			foreach ($rows2 as $row2) {
				//look for requirements that is not covered by any test cases
				$sqlSELECT = "
					SELECT DISTINCT 
						tc.subject_ref_id,
						sub.display_name AS subName 
					FROM {$trpms_test_case_table} AS tc
					LEFT JOIN {$trpms_subject_table} AS sub 
						ON sub.tcg_subject_id = tc.tcg_subject
					WHERE tc.tdg_requirement LIKE ?";
			
				$sqlParams = [
					'%,' . $row2['req_id'] . ',%'
				];
				$sqlParamsType = "s";
			
				$resultTC = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$tcCount = $DB_SECURE->getAffectedRows();
						
				if ($tcCount == 0) {
					echo "<tr>";
							//Requirement ID / Version
							echo "<td >". htmlspecialchars($row2['subjectName'], ENT_QUOTES, 'UTF-8') ."-". (int)$row2['subject_ref_id'] ." (Ver.". (int)$row2['req_version'] .")</br>";
							echo htmlspecialchars($row2['requirement_description'], ENT_QUOTES, 'UTF-8');
							echo "</td>";
							
							//req lvl
							echo "<td style='text-align: center;'>";
								echo htmlspecialchars($row2['reqLvlName'], ENT_QUOTES, 'UTF-8');
							echo "</td>";
							
							//problem
							echo "<td >";
								//check if there is a previous requirement version that is attached to a test case
								
								//get previous versions
								$sqlSELECT = "
									SELECT req_id 
									FROM {$rms_req_table}
									WHERE subject_id = ? 
									AND subject_ref_id = ? 
									AND req_id != ?
									ORDER BY req_version DESC";
							
								$sqlParams = [
									(int)$row2['subject_id'],
									(int)$row2['subject_ref_id'],
									(int)$row2['req_id']
								];
								$sqlParamsType = "iii";
							
								$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
								$count = $DB_SECURE->getAffectedRows();
							
								if ($count > 0) {
									$found = false;
									$rows = $resultTemp->findAll();
									foreach ($rows as $rowTemp) {
										if (!$found) {
											//check if there are any test case attached to this version of the requirement
											$sqlSELECT = "
												SELECT 
													sub.display_name AS subName,
													tc.subject_ref_id,
													tc.Version 
												FROM {$trpms_test_case_table} AS tc
												LEFT JOIN {$trpms_subject_table} AS sub 
													ON sub.tcg_subject_id = tc.tcg_subject
												WHERE tc.tdg_requirement LIKE ?
												ORDER BY sub.display_name, tc.subject_ref_id, tc.Version DESC";
										
											$sqlParams = [
												'%,' . $rowTemp['req_id'] . ',%'
											];
											$sqlParamsType = "s";
										
											$resultTemp2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
											$count2 = $DB_SECURE->getAffectedRows();
										
											if ($count2 > 0) {
												$found = true;
												//display test cases attached to previous version
												echo "This requirement has been modified. Previous version were covered by the following test cases:</br>";
												
												$rows = $resultTemp2->findAll();
												foreach ($rows as $rowTemp2) {
													echo htmlspecialchars($rowTemp2['subName'], ENT_QUOTES, 'UTF-8') . 
														"-TC-" . 
														(int)$rowTemp2['subject_ref_id'] . 
														" (Ver." . 
														htmlspecialchars($rowTemp2['Version'], ENT_QUOTES, 'UTF-8') . 
														")</br>";
												}
											}
											else {
												echo "Requirement is not covered by any test case.";
											}
										}
									}
								}
								else {
									echo "Requirement is not covered by any test case.";
								}
								
							echo "</td>";
					echo "</tr>";
				}
			}
		}
		else 
			echo "<td colspan='3' style='text-align: center;padding: 5px;'>No Requirements Found</td>";
	}
	else {
		echo "<tr><td colspan='4' style='padding: 5px;text-align: center;'>This version of specification does not exist on database.</td></tr>";
	}
echo "</table>";

?>