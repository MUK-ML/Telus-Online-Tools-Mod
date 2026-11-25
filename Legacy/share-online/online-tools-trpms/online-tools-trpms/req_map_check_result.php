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
			'id' => 'tcg_subject_id',
			'fieldName' => "TCG Subject ID",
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
		echo "<th style='width: 300px;'>Test Case ID</th>";
		echo "<th style='width: 300px;'>Requirement ID</th>";
		echo "<th style='width: 200px;'>Problem</th>";
	echo "</tr>";
	
	if ($rms_ver_id != 0 AND $rms_ver_id != '') {
		//look for test cases that are attached to older version of the test case
		$sqlSELECT = "
			SELECT 
				req.requirement_description,
				tc.test_case_name,
				req.subject_id AS reqSubID,
				sub.display_name AS subjectName,
				tc.subject_ref_id AS tcSubRefID,
				tc.Version,
				rsub.display_name AS reqSubName,
				req.subject_ref_id AS reqSubRefID,
				req.req_version
			FROM {$trpms_test_case_table} AS tc
			LEFT JOIN {$trpms_subject_table} AS sub 
				ON sub.tcg_subject_id = tc.tcg_subject
			LEFT JOIN {$rms_req_table} AS req 
				ON tc.tdg_requirement LIKE CONCAT('%,', req.req_id, ',%')
			LEFT JOIN {$rms_subject_table} AS rsub 
				ON rsub.subject_id = req.subject_id
			WHERE req.version NOT LIKE ? 
			AND tc.version_control LIKE ? 
			AND tc.tcg_subject = ?
			ORDER BY tc.subject_ref_id, req.subject_ref_id";

		$sqlParams = [
			'%,' . $rms_ver_id . ',%',
			'%,' . $_POST['ver_id'] . ',%',
			(int)$_POST['tcg_subject_id']
		];
		$sqlParamsType = "ssi";

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$count = $DB_SECURE->getAffectedRows();
												
		if ($count > 0) {
			$rows = $result->findAll();
			foreach ($rows as $row) {
				echo "<tr>";
					//test case id
					echo "<td>";
						echo htmlspecialchars($row['subjectName'], ENT_QUOTES, 'UTF-8')."-TC-".(int)$row['tcSubRefID']." (Ver.". (int)$row['Version'] .")</br>";
						echo htmlspecialchars($row['test_case_name'], ENT_QUOTES, 'UTF-8');
					echo "</td>";
				
					//requirement id
					echo "<td>";
						echo htmlspecialchars($row['reqSubName'], ENT_QUOTES, 'UTF-8')."-".(int)$row['reqSubRefID']." (Ver.". (int)$row['req_version'] .")</br>";
						echo htmlspecialchars($row['requirement_description'], ENT_QUOTES, 'UTF-8');
					echo "</td>";
					
					//problem
					echo "<td>";
						//check if this requirement has newer version that is used for $_POST['ver_id']
						$sqlSELECT = "
							SELECT req_version 
							FROM {$rms_req_table} AS req
							WHERE req.subject_id = ? 
							AND req.subject_ref_id = ? 
							AND req.version LIKE ?
							ORDER BY req.req_version DESC";
					
						$sqlParams = [
							(int)$row['reqSubID'],
							(int)$row['reqSubRefID'],
							'%,' . $rms_ver_id . ',%'
						];
						$sqlParamsType = "iis";
					
						$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
						$count = $DB_SECURE->getAffectedRows();
					
						if ($count > 0) {
							$rowTemp = $resultTemp->findOne();
							echo "Newer version available.</br>" . 
								htmlspecialchars($row['reqSubName'], ENT_QUOTES, 'UTF-8') . "-" . 
								(int)$row['reqSubRefID'] . 
								" (Ver." . (int)$rowTemp['req_version'] . ")";
						}
						else {
							echo "This requirement has been retired.";
						}
					echo "</td>";
				echo "</tr>";
			}
		}
		else {
			echo "<tr><td colspan='4' style='padding: 5px;text-align: center;'>No problem found.</td></tr>";
		}
	}
	else {
		echo "<tr><td colspan='4' style='padding: 5px;text-align: center;'>This version of specification does not exist on database.</td></tr>";
	}
echo "</table>";

?>