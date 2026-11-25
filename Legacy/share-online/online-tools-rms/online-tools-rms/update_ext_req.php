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

include('storage.php');
//Validation Projects->Projects Info->add project btn

// Validation
try {
	$validateData = $_POST;

	$noScriptCheck = function($value) {
		return preg_match('/<script>/', $value) === 0;
	};

	$validationRules = [
		[
			'id' => 'req_description',
			'fieldName' => "Requirement Description",
			'rules' => [$noScriptCheck],
			'errorMessage' => "Script tags are not allowed in this field"
		],
		[
			'id' => 'source',
			'fieldName' => "Source",
			'rules' => [$noScriptCheck],
			'errorMessage' => "Script tags are not allowed in this field"
		],
		[
			'id' => 'technical_comment',
			'fieldName' => "Technical Comment",
			'rules' => [$noScriptCheck],
			'errorMessage' => "Script tags are not allowed in this field"
		],
		[
			'id' => 'req_level',
			'fieldName' => "Requirement Level",
			'rules' => ['/^[1-4]$/'],
			'errorMessage' => "Invalid option selected. Valid options are:
				<ul>
					<li><b>1</b>: Mandatory (SHALL/SHALL NOT)</li>
					<li><b>2</b>: Highly Desirable (SHOULD)</li>
					<li><b>3</b>: Optional (MAY)</li>
					<li><b>4</b>: Informative</li>
				</ul>"
		],
		[
			'id' => 'owner',
			'fieldName' => 'Owner',
			'rules' => ['/^[\p{L}\'\-]{1,}(?:[\s\-][\p{L}\'\-\s]{1,})*$/u'],
			'errorMessage' => "Please enter a valid name. Examples:
			<ul>
				<li>Single name (John, Smith)</li>
				<li>Full name (John Doe)</li>
				<li>With apostrophe (O'Connor)</li>
				<li>With hyphen (Jane-Smith)</li>
			</ul>"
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
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

$storage = new Storage();
//--------------------------------------------------------------------
// toMagicQuoteString
// Converting all \r\n (Windows return chars) to \n (linux)
// Checking for magic quote string
//--------------------------------------------------------------------
function toMagicQuoteString ($s) {
	//Magic code off
	//if (!get_magic_quotes_gpc()) { 
		return str_replace("\r\n", "\n", trim($s));
	//} 
	//Magic code on
	//else { 
	//	return str_replace("\r\n", "\n", addslashes(trim($s)));
	//}
}

/*updateType
1=add new Requirement
2=update existing requirement
*/

//add new requirement
if ($_POST['updateType'] == 1 ) {
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}
	
	//look for last used req_ref_id 
	$sqlSELECT = "
		SELECT subject_ref_id 
		FROM " . $rms_external_requirement_table . "
		WHERE subject_id = ?
		ORDER BY subject_ref_id DESC";

	$sqlParams = [(int)$_POST['tcg_subject_id']];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $result->getAffectedRows();
	
	//check if previous requirement exist, if so, increment req_ref_id by 1 from the last req
	if ($count > 0 ) {
		$row = $result->findOne();
		$next_ref_id = $row['subject_ref_id'] + 1;
	} else {
		//start from 1
		$next_ref_id = 1;
	}	
	
	$updateSQL = "
		INSERT INTO " . $rms_external_requirement_table . "
		(subject_ref_id, subject_id, source, requirement_description, req_level, 
		technical_comments, owner, version, created_by, modified_by, last_modified)
		VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

	$sqlParams = [
		$next_ref_id,
		(int)$_POST['tcg_subject_id'],
		$_POST['source'],
		$_POST['req_description'],
		(int)$_POST['req_level'],
		$_POST['technical_comment'],
		$_POST['owner'],
		1,
		$current_user_id,
		$current_user_id,
		date("Y-m-d H:i:s")
	];
	$sqlParamsType = "iississiiis";

	$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);

	if (!$result) {
		db_fail('Unable to add Requirement', $DB_SECURE->getError());
	}
	else {
		//get new ext_req_id
		$sqlSELECT = "
			SELECT ext_id 
			FROM " . $rms_external_requirement_table . "
			WHERE subject_id = ? AND subject_ref_id = ?";

		$sqlParams = [
			(int)$_POST['tcg_subject_id'],
			$next_ref_id
		];
		$sqlParamsType = "ii";

		$resultID = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$rowID = $resultID->findOne();

		$new_ext_req_id = $rowID['ext_id'];

		echo "updateResult_1-".$new_ext_req_id;
		
	}
}
elseif ($_POST['updateType'] == 2) {	//updateType=2 = update existing requirement

	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}

	//check if there are any changes comparing to previous info
	//get existing requirement's info
	$sqlSELECT = "
		SELECT * 
		FROM " . $rms_external_requirement_table . "
		WHERE ext_id = ?";

	$sqlParams = [(int)$_POST['ext_req_id']];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	
	//compare old and new values
	$change = false;
	//requirement description
	if (toMagicQuoteString($row['requirement_description']) != trim($_POST['req_description'])) {
		$change = true;
	}
	
	//source
	if (!$change AND toMagicQuoteString($row['source']) != trim($_POST['source'])) {
		$change = true;
	}
	
	//technical comment
	if (!$change AND toMagicQuoteString($row['technical_comments']) != trim($_POST['technical_comment'])) {
		$change = true;
	}
	
	//requirement level
	if (!$change AND $row['req_level'] != trim($_POST['req_level'])) {
		$change = true;
	}
	
	//owner
	if (!$change AND toMagicQuoteString($row['owner']) != trim($_POST['owner'])) {
		$change = true;
	}
	
	if (!$change) {
		echo "All fields are identical to the current record.  No changes made.";
	}
	else {
		//check if existing requirement is being used in any closed version technical requirements of previous specs release. if so, create new row
		//and create new row for the related technical requirements
		
		$sqlSELECT = "
			SELECT version 
			FROM " . $rms_req_table . "
			WHERE external_requirement LIKE ?";

		$sqlParams = ['%::' . $_POST['ext_req_id'] . '::%'];
		$sqlParamsType = "s";

		$resultReq = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$count = $resultReq->getAffectedRows();
		$newRow = false;

		if ($count > 0) {
			$rowsReq = $resultReq->findAll();
			foreach ($rowsReq as $rowReq) {
				$sqlSELECT = "
					SELECT ver_id 
					FROM " . $rms_version_table . "
					WHERE ? LIKE CONCAT('%,', ver_id, ',%') 
					AND status = 1";

				$sqlParams = [$rowReq['version']];
				$sqlParamsType = "s";

				$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$count2 = $result2->getAffectedRows();

				if ($count2 > 0) {
					$newRow = true;
					break;
				}
			}
		}

		if ($newRow) {	//create new row with same subject_ref_id
			$updateSQL = "
				INSERT INTO " . $rms_external_requirement_table . "
				(subject_ref_id, subject_id, source, requirement_description, req_level, 
				technical_comments, owner, version, created_by, modified_by, last_modified)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
		
			$sqlParams = [
				$row['subject_ref_id'],
				(int)$_POST['tcg_subject_id'],
				$_POST['source'],
				$_POST['req_description'],
				(int)$_POST['req_level'],
				$_POST['technical_comment'],
				$_POST['owner'],
				($row['version'] + 1),
				$current_user_id,
				$current_user_id,
				date("Y-m-d H:i:s")
			];
			$sqlParamsType = "iississiiis";
		
			$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);
		
			if (!$result) {
				db_fail('Unable to update Requirement', $DB_SECURE->getError());
			}
			else {
				//create new rows for related tech req that has closed versions
				//get new extID					
				$sqlSELECT = "
					SELECT 
						ext.ext_id, 
						ext.subject_ref_id, 
						sub.display_name AS subName 
					FROM " . $rms_external_requirement_table . " AS ext
					LEFT JOIN " . $rms_subject_table . " AS sub 
						ON sub.subject_id = ext.subject_id
					WHERE ext.subject_ref_id = ? 
					AND ext.subject_id = ? 
					AND ext.version = ?";
			
				$sqlParams = [
					$row['subject_ref_id'],
					(int)$_POST['tcg_subject_id'],
					($row['version'] + 1)
				];
				$sqlParamsType = "iii";
			
				$resultNew = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$rowNew = $resultNew->findOne();
				
				
				//create new rows for related tech req that has closed versions
			
				//look for related tech req
				$sqlSELECT = "
					SELECT * 
					FROM " . $rms_req_table . "
					WHERE external_requirement LIKE ?";
			
				$sqlParams = ['%::' . $row['ext_id'] . '::%'];
				$sqlParamsType = "s";
			
				$resultExistingRows = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$count = $resultExistingRows->getAffectedRows();
				$rowsExisting = $resultExistingRows->findAll();
				
				if ($count > 0 ) {
					foreach ($rowsExisting as $rowExisting){
						//check if this is the latest version of the requirement. if not, skip it.
						$sqlSELECT = "
							SELECT req_id 
							FROM " . $rms_req_table . "
							WHERE subject_ref_id = ? 
							AND subject_id = ? 
							ORDER BY req_version DESC";
					
						$sqlParams = [
							$rowExisting['subject_ref_id'],
							$rowExisting['subject_id']
						];
						$sqlParamsType = "ii";
					
						$resultLatestRow = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
						$rowLatest = $resultLatestRow->findOne();
						
						//if rowExisting is not the latest version, then skip to next row
						if ($rowLatest['req_id'] == $rowExisting['req_id']) {
						
							//check if this row has closed versions attached, 
							$sqlSELECT = "
								SELECT status, ver_id 
								FROM " . $rms_version_table;
						
							$result = $DB_SECURE->query($sqlSELECT);
							$rows = $result->findAll();
						
							$closed = false;
							$openVer = ',';
						
							foreach ($rows as $rowVer) {
								if ($rowVer['status'] == 1 && 
									strpos($rowExisting['version'], ',' . $rowVer['ver_id'] . ',') !== false) {
									$closed = true;
								} elseif ($rowVer['status'] == 0 && 
									strpos($rowExisting['version'], ',' . $rowVer['ver_id'] . ',') !== false) {
									$openVer = $openVer . $rowVer['ver_id'] . ",";
								}
							}
							//if yes, create new row and copy open versions to it
							$newExtReqList = str_replace("::".$row['ext_id']."::","::".$rowNew['ext_id']."::",$rowExisting['external_requirement']);
							
							if ($closed) {
								$updateSQL = "
									INSERT INTO " . $rms_req_table . "
									(subject_ref_id, subject_id, brands, device_category, header_id, 
									requirement_description, req_level, external_requirement, internal_comment, 
									diagram, exclude_from_cm, exclude_from_spec, version, req_version, 
									created_by, modified_by, last_modified)
									VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
							
								$sqlParams = [
									$rowExisting['subject_ref_id'],
									$rowExisting['subject_id'],
									$rowExisting['brands'],
									$rowExisting['device_category'],
									$rowExisting['header_id'],
									$rowExisting['requirement_description'],
									$rowExisting['req_level'],
									$newExtReqList,
									$rowExisting['internal_comment'],
									$rowExisting['diagram'],
									$rowExisting['exclude_from_cm'],
									$rowExisting['exclude_from_spec'],
									$openVer,
									($rowExisting['req_version'] + 1),
									$rowExisting['created_by'],
									$current_user_id,
									date("Y-m-d H:i:s")
								];
								$sqlParamsType = "iisssissssiisiiis";
							
								$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);
							
								if (!$result) {
									db_fail('Unable to update Requirement', $DB_SECURE->getError());
								}
							}
							else {

								//if not, then modify the ext req info to the new ext_id
								$updateSQL = "
									UPDATE " . $rms_req_table . "
									SET 
										external_requirement = ?,
										modified_by = ?,
										last_modified = ?
									WHERE req_id = ?";
							
								$sqlParams = [
									$newExtReqList,
									$current_user_id,
									date("Y-m-d H:i:s"),
									$rowExisting['req_id']
								];
								$sqlParamsType = "sisi";
							
								$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);
							
								if (!$result) {
									db_fail('Unable to update Requirement', $DB_SECURE->getError());
								}

							}	
						}
					}
				}
				echo "updateResult_3-". $rowNew['ext_id'];	//ext added sucessfully	
						
			}
		}
		else {	//update existing row
				
			$updateSQL = "
				UPDATE " . $rms_external_requirement_table . "
				SET 
					requirement_description = ?,
					source = ?,
					technical_comments = ?,
					req_level = ?,
					owner = ?,
					modified_by = ?,
					last_modified = ?
				WHERE ext_id = ?";

			$sqlParams = [
				$_POST['req_description'],
				$_POST['source'],
				$_POST['technical_comment'],
				(int)$_POST['req_level'],
				$_POST['owner'],
				$current_user_id,
				date("Y-m-d H:i:s"),
				(int)$_POST['ext_req_id']
			];
			$sqlParamsType = "sssisisi";

			$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);

			if (!$result) {
				db_fail('Unable to update Requirement', $DB_SECURE->getError());
			} else {
				echo "updateResult_2";  // requirement updated successfully
			}
		}
		
	}
}

?>