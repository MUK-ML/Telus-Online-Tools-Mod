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

$storage = new Storage();
//Validation Projects->Projects Info->add project btn

// Validation
try {
	$validateData = $_POST;

	$noScriptCheck = function($value) {
		return preg_match('/<script>/', $value) === 0;
	};

	$validationRules = [
		[
			'id' => 'diagram_name',
			'fieldName' => "Name",
			'rules' => [$noScriptCheck],
			'errorMessage' => "Script tags are not allowed in this field"
		],
		[
			'id' => 'diagram_description',
			'fieldName' => "Description",
			'rules' => [$noScriptCheck],
			'errorMessage' => "Script tags are not allowed in this field"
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
1=add new
2=update existing 
*/



//add new diagram
if ($_POST['updateType'] == 1 ) {
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}

	//look for last used subject_ref_id 
	$sqlSELECT = "
		SELECT subject_ref_id 
		FROM " . $rms_diagram_table . "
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
		INSERT INTO " . $rms_diagram_table . "
		(subject_ref_id, subject_id, version, display_name, description, 
		file_name, created_by, modified_by, last_modified)
		VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

	$sqlParams = [
		$next_ref_id,
		(int)$_POST['tcg_subject_id'],
		1,
		$_POST['diagram_name'],
		$_POST['diagram_description'],
		$_POST['file_name'],
		$current_user_id,
		$current_user_id,
		date("Y-m-d H:i:s")
	];
	$sqlParamsType = "iiisssiis";

	$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);

	if (!$result) {
		db_fail('Unable to add Visual Aid', $DB_SECURE->getError());
	}
	else {
		$sqlSELECT = "
			SELECT diagram_id 
			FROM " . $rms_diagram_table . "
			WHERE subject_id = ? AND subject_ref_id = ?";

		$sqlParams = [
			(int)$_POST['tcg_subject_id'],
			$next_ref_id
		];
		$sqlParamsType = "ii";

		$resultID = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$rowID = $resultID->findOne();

		$new_diagram_id = $rowID['diagram_id'];

		$sqlSELECT = "
			SELECT 
				dia.diagram_id, 
				dia.subject_ref_id, 
				sub.display_name as subName 
			FROM " . $rms_diagram_table . " AS dia
			LEFT JOIN " . $rms_subject_table . " AS sub 
				ON sub.subject_id = dia.subject_id
			WHERE dia.subject_ref_id = ? AND dia.subject_id = ?";

		$sqlParams = [
			$next_ref_id,
			(int)$_POST['tcg_subject_id']
		];
		$sqlParamsType = "ii";

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$row = $result->findOne();

		$newFileName = $row['subName'] . '-VA-' . $row['subject_ref_id'] . '-' . $row['diagram_id'] . "-" . uniqid() . substr($_POST['file_name'], strrpos($_POST['file_name'], "."));

		// Rename File On cloud
		$storage->renameUploadedFile($diagram_cloud_folder, $_POST['file_name'], $newFileName);

		$updateSQL = "
			UPDATE " . $rms_diagram_table . "
			SET file_name = ?
			WHERE diagram_id = ?";

		$sqlParams = [
			$newFileName,
			(int)$row['diagram_id']
		];
		$sqlParamsType = "si";

		$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);

		if (!$result) {
			db_fail('Unable to add Visual Aid', $DB_SECURE->getError());
		}

		echo "updateResult_1-" . $new_diagram_id;  // diagram added successfully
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
		FROM " . $rms_diagram_table . "
		WHERE diagram_id = ?";

	$sqlParams = [(int)$_POST['diagram_id']];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	
	//compare old and new values
	$change = false;
	//name
	if (toMagicQuoteString($row['display_name']) != trim($_POST['diagram_name'])) {
		$change = true;
	}
	
	//description
	if (!$change AND toMagicQuoteString($row['description']) != trim($_POST['diagram_description'])) {
		$change = true;
	}
	
	//file name
	if (!$change AND $row['file_name'] != trim($_POST['file_name'])) {
		$change = true;
	}
	
	//requirement level
	if (!$change AND $row['req_level'] != trim($_POST['req_level'])) {
		$change = true;
	}
	
	if (!$change) {
		echo "All fields are identical to the current record.  No changes made.";
	}
	else {
		//check if existing requirement is being used in any closed version technical requirements of previous specs release. if so, create new row
		//and create new row for the related technical requirements
		
		//check for related tech req with closed version
		$sqlSELECT = "
			SELECT version 
			FROM " . $rms_req_table . "
			WHERE diagram LIKE ?";

		$sqlParams = ['%::' . $_POST['diagram_id'] . '::%'];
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
				INSERT INTO " . $rms_diagram_table . "
				(subject_ref_id, subject_id, version, display_name, description, 
				created_by, modified_by, last_modified)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
		
			$sqlParams = [
				$row['subject_ref_id'],
				(int)$_POST['tcg_subject_id'],
				($row['version'] + 1),
				$_POST['diagram_name'],
				$_POST['diagram_description'],
				$current_user_id,
				$current_user_id,
				date("Y-m-d H:i:s")
			];
			$sqlParamsType = "iiissiis";
		
			$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);
		
			if (!$result) {
				db_fail('Unable to update Visual Aid', $DB_SECURE->getError());
			}
			else {	
				//get new diagramID					
				$sqlSELECT = "
					SELECT 
						dia.diagram_id, 
						dia.subject_ref_id, 
						sub.display_name AS subName 
					FROM " . $rms_diagram_table . " AS dia
					LEFT JOIN " . $rms_subject_table . " AS sub 
						ON sub.subject_id = dia.subject_id
					WHERE dia.subject_ref_id = ? 
					AND dia.subject_id = ? 
					AND dia.version = ?";
			
				$sqlParams = [
					$row['subject_ref_id'],
					(int)$_POST['tcg_subject_id'],
					($row['version'] + 1)
				];
				$sqlParamsType = "iii";
			
				$resultNew = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$rowNew = $resultNew->findOne();
				$newFileName = $rowNew['subName'].'-VA-'.$rowNew['subject_ref_id'].'-'.$rowNew['diagram_id']."-".uniqid().substr($_POST['file_name'], strrpos($_POST['file_name'],"."));
					
				//if no change to image, copy and rename to newID.[ext]
				//if new file, then just rename it to newID.[ext]
					
				//check if old file name=new file name
				if ($row['file_name'] == $_POST['file_name']) {
					// Rename Bucket image name with new ID
					$storage->renameUploadedFile($diagram_cloud_folder, $row['file_name'], $newFileName);
				} else {
					// Rename New image name with  new ID
					$storage->renameUploadedFile($diagram_cloud_folder, $_POST['file_name'], $newFileName);
				}
					
				$updateSQL = "
					UPDATE " . $rms_diagram_table . "
					SET file_name = ?
					WHERE diagram_id = ?";
			
				$sqlParams = [
					$newFileName,
					(int)$rowNew['diagram_id']
				];
				$sqlParamsType = "si";
			
				$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);
			
				if (!$result) {
					db_fail('Unable to update Visual Aid', $DB_SECURE->getError());
				}
				else {
					//create new rows for related tech req that has closed versions
					
					//look for related tech req
					$sqlSELECT = "
						SELECT * 
						FROM " . $rms_req_table . "
						WHERE diagram LIKE ?";
				
					$sqlParams = ['%::' . $row['diagram_id'] . '::%'];
					$sqlParamsType = "s";
				
					$resultExistingRows = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
					$count = $resultExistingRows->getAffectedRows();
					$rowsExisting = $resultExistingRows->findAll();

					if ($count > 0 ) {
						foreach($rowsExisting as $rowExisting){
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
								$sqlSELECT = "SELECT status,ver_id FROM ". $rms_version_table;
								$resultVer=$DB_SECURE->query($sqlSELECT);
								$rowsVer = $resultVer->findAll();
								$closed = false;
								$openVer = ',';
								foreach($rowsVer as $rowVer){
									if ($rowVer['status']==1 AND strpos($rowExisting['version'],','.$rowVer['ver_id'].',') !== false) {
										$closed = true;
									}
									elseif ($rowVer['status']==0 AND strpos($rowExisting['version'],','.$rowVer['ver_id'].',') !== false) {
										$openVer = $openVer. $rowVer['ver_id'] .",";
									}
								}
								//if yes, create new row and copy open versions to it
								$newDiagramList = str_replace("::".$row['diagram_id']."::","::".$rowNew['diagram_id']."::",$rowExisting['diagram']);
								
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
										$rowExisting['external_requirement'],
										$rowExisting['internal_comment'],
										$newDiagramList,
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
									//if not, then modify the diagram info to the new diagram_id
									$updateSQL = "
										UPDATE " . $rms_req_table . "
										SET 
											diagram = ?,
											modified_by = ?,
											last_modified = ?
										WHERE req_id = ?";
								
									$sqlParams = [
										$newDiagramList,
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
					echo "updateResult_3-". $rowNew['diagram_id'];	//diagram added sucessfully	
				}
			}
		}
		else {	//update existing row
			//remove old file and rename new file
			//get old filename from db
			$sqlSELECT = "
				SELECT 
					dia.file_name, 
					dia.subject_ref_id, 
					sub.display_name AS subName 
				FROM " . $rms_diagram_table . " AS dia
				LEFT JOIN " . $rms_subject_table . " AS sub 
					ON sub.subject_id = dia.subject_id
				WHERE dia.diagram_id = ?";
		
			$sqlParams = [(int)$_POST['diagram_id']];
			$sqlParamsType = "i";
		
			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$row = $result->findOne();

			if ($row['file_name'] != $_POST['file_name'] ) {
				// Remove existing file from bucket if we receive new file from user
				$storage->deleteObject($diagram_cloud_folder.$row['file_name']);
				// unlink(dirname(__FILE__).$diagram_folder.$row['file_name']);
				
				//rename new file
				$newFileName = $row['subName'].'-VA-'.$row['subject_ref_id'].'-'.$_POST['diagram_id']."-".uniqid().substr($_POST['file_name'], strrpos($_POST['file_name'],"."));
				
				// Rename Object in the cloud
				$storage->renameUploadedFile($diagram_cloud_folder, $_POST['file_name'], $newFileName);
				//rename file to req_id.ext
				// rename(dirname(__FILE__).$diagram_folder.$_POST['file_name'],dirname(__FILE__).$diagram_folder.$newFileName);
			}
			else 
				$newFileName = $row['file_name'];
			
			$updateSQL = "
				UPDATE " . $rms_diagram_table . "
				SET 
					display_name = ?,
					description = ?,
					file_name = ?,
					modified_by = ?,
					last_modified = ?
				WHERE diagram_id = ?";

			$sqlParams = [
				$_POST['diagram_name'],
				$_POST['diagram_description'],
				$newFileName,
				$current_user_id,
				date("Y-m-d H:i:s"),
				(int)$_POST['diagram_id']
			];
			$sqlParamsType = "sssisi";

			$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);

			if (!$result) {
				db_fail('Unable to update Visual Aid', $DB_SECURE->getError());
			} else {
				echo "updateResult_2";  // diagram updated successfully
			}
		}		
	}
}

?>