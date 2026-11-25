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

//Validation Projects->Projects Info->add project btn

// Validation
try {
	$validateData = $_POST;

	$noScriptCheck = function($value) {
		return preg_match('/<script>/', $value) === 0;
	};

	$validationRules = [
		[
			'id' => 'updateType',
			'rules' => ['numeric']
		],
		[
			'id' => 'tcg_subject_id',
			'rules' => ['numeric']
		],
		[
			'id' => 'header_id',
			'fieldName' => "Section Header",
			'rules' => ['numeric'],
			'errorMessage' => "The header ID must be a numeric value."
		],
		[
			'id' => 'bullet_index',
			'fieldName' => "Order Index",
			'rules' => ['numeric'],
			'errorMessage' => "The index ID must be a numeric value."
		],
		[
			'id' => 'specification',
			'fieldName' => "Specification",
			'rules' => [$noScriptCheck],
			'errorMessage' => "Script tags are not allowed in this field"
		],
		[
			'id' => 'req_lvl',
			'fieldName' => "Requirement Level",
			'rules' => ['/^[1-4]$/'],
			'errorMessage' => "Invalid option selected. Valid options are:
				<ul>
					<li>Mandatory (SHALL/SHALL NOT)</li>
					<li>Highly Desirable (SHOULD)</li>
					<li>Optional (MAY)</li>
					<li>Informative</li>
				</ul>"
		],
		[
			'id' => 'reference',
			'fieldName' => "Internal Comment",
			'rules' => [$noScriptCheck],
			'errorMessage' => "Script tags are not allowed in this field"
		],
		[
			'id' => 'device_category',
			'fieldName' => "Scope Options - Device Category",
			'rules' => ['/^(::([1-3]::)+)$/'],
			'errorMessage' => "Invalid selection. Please select one of the following:
				<ul>
					<li>Standalone </li>
					<li>Module </li>
					<li>Integration </li>
				</ul>"
		],
		[
			'id' => 'brand_option',
			'fieldName' => "Scope Options - Band",
			'rules' => ['/^(::([1-5]::)+)$/'],
			'errorMessage' => "Invalid selection. Please select one of the following:
				<ul>
					<li>TELUS</li>
					<li>Koodo</li>
					<li>Clearnet</li>
					<li>PC Mobile </li>
					<li>Public Mobile </li>
				</ul>"
		],
		[
			'id' => 'exclude_from_cm',
			'fieldName' => "Scope Options - Exclude From - CM",
			'rules' => ['/^[0-1]$/'],
			'errorMessage' => "Invalid selection: 'Uncheck' for No, 'Check' for Yes"
		],
		[
			'id' => 'exclude_from_spec',
			'fieldName' => "Scope Options - Exclude From - Spec",
			'rules' => ['/^[0-1]$/'],
			'errorMessage' => "Invalid selection: 'Uncheck' for No, 'Check' for Yes"
		],
		[
			'id' => 'versions',
			'fieldName' => "Include Into Versions",
			'rules' => ['/^[0-9,]+$/'],
			'errorMessage' => "Please select valid version(s) ID(s) in the format ,VERSION_ID,. Example: <b>,1,2,</b> OR <b>,3,654,678,</b>"
		],
		[
			'id' => 'format',
			'fieldName' => "Format",
			'rules' => ['/^[1-4]$/'],
			'errorMessage' => "Invalid format option selected. Valid options are:
				<ul>
					<li><b>1</b>: Requirement</li>
					<li><b>2</b>: Unordered Bullet</li>
					<li><b>3</b>: Ordered Bullet</li>
					<li><b>4</b>: Reference</li>
				</ul>"
		],
		[
			'id' => 'bullet_parent_id',
			'fieldName' => "Bullet Under Requirement",
			'rules' => ['numeric'],
			'errorMessage' => "The requirement ID must be a numeric value."
		],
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
		'message' => $e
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
1=add new Requirement
2=update existing requirement
3=delete requirement
4=update existing requirement, change header
*/
//function to fix parent versions when bullet child change it's version
function checkParentVer ($post_bullet_parent_id,$post_versions) {		
	global $rms_req_table;
	global $rms_version_table;
	global $con;
	global $DB;
	global $DB_SECURE;
	
	//if child has no version inscope, no action needed
	if ($post_versions != ',' AND $post_versions != '' AND $post_versions != null) {
		$sqlSELECT = "
			SELECT version, bullet_parent_id 
			FROM " . $rms_req_table . "
			WHERE req_id = ?";

		$sqlParams = [(int)$post_bullet_parent_id];
		$sqlParamsType = "i";

		$resultParent = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$rowParent = $resultParent->findOne();
						
		$childVer = explode(',',substr($post_versions,1,-1));
		$addVer = '';
				
		foreach($childVer AS $ver) {
			if (strpos($rowParent['version'],','.$ver.',') === false){
				$addVer = $addVer. $ver .",";
			}
			else {
				//check if this version is closed, if so, keep it
				$sqlSELECT = "
					SELECT status 
					FROM " . $rms_version_table . "
					WHERE ver_id = ?";
			
				$sqlParams = [(int)$ver];
				$sqlParamsType = "i";
			
				$resultVer = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$rowVer = $resultVer->findOne();
					
				if ($rowVer['status'] == 1) {
					$addVer = $addVer. $ver .",";
				}
			}
		}
						
		//if found version inscope for child but not for parent, then add version for parent
		if ($addVer != '') {
			$updateSQL = "
				UPDATE " . $rms_req_table . "
				SET version = ?
				WHERE req_id = ?";
		
			$sqlParams = [
				$rowParent['version'] . $addVer,
				(int)$post_bullet_parent_id
			];
			$sqlParamsType = "si";
		
			$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);
		
			if (!$result) {
				db_fail('Unable to modify inscope version for parent requirement', $DB_SECURE->getError());
				$updateSuccess = false;
			}
		}
			
		if ($rowParent['bullet_parent_id'] != 0)
			checkParentVer($rowParent['bullet_parent_id'],$rowParent['version'].$addVer);
	}
}

//function to fix child versions when parent changes it's version
function checkChildVer ($post_req_id,$post_open_ver) {
	global $con;
	global $rms_req_table;
	global $rms_version_table;
	global $DB_SECURE;
				
	//check if there are any child under this requirement
	$sqlSELECT = "
		SELECT version, req_id 
		FROM " . $rms_req_table . "
		WHERE bullet_parent_id = ?";

	$sqlParams = [(int)$post_req_id];
	$sqlParamsType = "i";

	$resultChild = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$countChild = $resultChild->getAffectedRows();
	$rowsChild = $resultChild->findAll();
	if ($countChild > 0) {
		foreach ($rowsChild as $rowChild) {
			//check if child is included in any version, if not, no action required
			if ($rowChild['version'] != ',' AND $rowChild['version'] != '' AND $rowChild['version'] != null) {
				$keepVer = ',';
				//check if parent has any version inscope, if not, no need to check child, just empty all versions
				//if ($postOpenVer != ',' AND $postOpenVer != '') {								
					$childVer = explode(',',substr($rowChild['version'],1,-1));
					//check which version inscope for the child but not parent, remove those versions from child
					foreach ($childVer AS $ver) {
						if (strpos($post_open_ver,','.$ver.',') !== false) {
							$keepVer = $keepVer. $ver .',';
						}
						else {
							//check if this version is closed, if so, keep it
							$sqlSELECT = "
								SELECT status 
								FROM " . $rms_version_table . "
								WHERE ver_id = ?";
						
							$sqlParams = [(int)$ver];
							$sqlParamsType = "i";
						
							$resultVer = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
							$rowVer = $resultVer->findOne();
							
							if ($rowVer['status'] == 1) {
								$keepVer = $keepVer. $ver .',';
							}
						}
					}
				//}
								
				//update child inscope versions
				$updateSQL = "
					UPDATE " . $rms_req_table . "
					SET version = ?
					WHERE req_id = ?";
			
				$sqlParams = [
					$keepVer,
					(int)$rowChild['req_id']
				];
				$sqlParamsType = "si";
			
				$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);
			
				if (!$result) {
					db_fail('Unable to update Child inscope versions', $DB_SECURE->getError());
				} else {
					$updateSuccess = true;
				}
				checkChildVer($rowChild['req_id'],$keepVer);
			}
		}
	}
}

//add new requirement
if ($_POST['updateType'] == 1 ) {
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}
	
	//look for last used req_ref_id for this version and subject
	$sqlSELECT = "
		SELECT subject_ref_id 
		FROM " . $rms_req_table . "
		WHERE subject_id = ?
		ORDER BY subject_ref_id DESC";

	$sqlParams = [(int)$_POST['tcg_subject_id']];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $result->getAffectedRows();

	if ($count > 0) {
		$row = $result->findOne();
		$next_ref_id = $row['subject_ref_id'] + 1;
	} else {
		$next_ref_id = 1;
	}	
	
	if ($_POST['format'] > 1) {
		if ($_POST['format'] == 4) 
			$newHeader_id = -1;
		else {
			//use same header_id as parent, change for all versions
			$sqlSELECT = "
				SELECT header_id 
				FROM " . $rms_req_table . "
				WHERE req_id = ?";
		
			$sqlParams = [(int)$_POST['bullet_parent_id']];
			$sqlParamsType = "i";
		
			$resultHeader = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$rowHeader = $resultHeader->findOne();
			$newHeader_id = $rowHeader['header_id'];
		}
	}
	else 
		$newHeader_id = $_POST['header_id'];
		
	if ($_POST['diagram'] == '') 
		$newDiagram = "::";
	else
		$newDiagram = $_POST['diagram'];
		
	if ($_POST['ext_req'] == '') 
		$newExtReq = "::";
	else
		$newExtReq = $_POST['ext_req'];
		
	//check if there are any existing bullet req under the same parent id that needs to shift index
	if ($_POST['format'] > 1 AND $_POST['format'] < 4) {
		$sqlSELECT = "
			SELECT req_id 
			FROM " . $rms_req_table . "
			WHERE bullet_parent_id = ? 
			AND subject_id = ? 
			AND bullet_index >= ? 
			ORDER BY bullet_index ASC, subject_ref_id ASC, req_version DESC";

		$sqlParams = [
			(int)$_POST['bullet_parent_id'],
			(int)$_POST['tcg_subject_id'],
			(int)$_POST['bullet_index']
		];
		$sqlParamsType = "iii";

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$count = $result->getAffectedRows();
		$countIndex = (int)$_POST['bullet_index'];

		if ($count > 0) {
			$rows = $result->findAll();
			foreach ($rows as $rowCheck) {
				$countIndex++;
				$updateSQL = "
					UPDATE " . $rms_req_table . "
					SET bullet_index = ?
					WHERE req_id = ?";

				$updateParams = [
					$countIndex,
					(int)$rowCheck['req_id']
				];
				$updateParamsType = "ii";

				$updateResult = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);

				if (!$updateResult) {
					db_fail('Unable to add Requirement', $DB_SECURE->getError());
				}
			}
		}
	}
	elseif ($_POST['format'] == 1) {	//check if there are any requirement under the same header_id that needs to be shifted
		$sqlSELECT = "
			SELECT req_id 
			FROM " . $rms_req_table . "
			WHERE header_id = ? 
			AND subject_id = ? 
			AND bullet_index >= ? 
			AND format_id = 1
			ORDER BY bullet_index ASC, subject_ref_id ASC, req_version DESC";

		$sqlParams = [
			(int)$newHeader_id,
			(int)$_POST['tcg_subject_id'],
			(int)$_POST['bullet_index']
		];
		$sqlParamsType = "iii";

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$count = $result->getAffectedRows();
		$countIndex = (int)$_POST['bullet_index'];

		if ($count > 0) {
			$rows = $result->findAll();
			foreach ($rows as $rowCheck) {
				$countIndex++;
				$updateSQL = "
					UPDATE " . $rms_req_table . "
					SET bullet_index = ?
					WHERE req_id = ?";

				$updateParams = [
					$countIndex,
					(int)$rowCheck['req_id']
				];
				$updateParamsType = "ii";

				$updateResult = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);

				if (!$updateResult) {
					db_fail('Unable to add Requirement', $DB_SECURE->getError());
				}
			}
		}
	}

	$updateSQL = "
		INSERT INTO " . $rms_req_table . "
		(subject_ref_id, subject_id, brands, device_category, header_id, requirement_description, 
		req_level, external_requirement, internal_comment, diagram, exclude_from_cm, 
		exclude_from_spec, format_id, bullet_parent_id, bullet_index, req_version, version, 
		created_by, modified_by, last_modified)
		VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

	$sqlParams = [
		$next_ref_id,
		(int)$_POST['tcg_subject_id'],
		$_POST['brand_option'],
		$_POST['device_category'],
		$newHeader_id,
		$_POST['specification'],
		(int)$_POST['req_lvl'],
		$newExtReq,
		$_POST['reference'],
		$newDiagram,
		(int)$_POST['exclude_from_cm'],
		(int)$_POST['exclude_from_spec'],
		(int)$_POST['format'],
		(int)$_POST['bullet_parent_id'],
		(int)$_POST['bullet_index'],
		1,
		$_POST['versions'],
		$current_user_id,
		$current_user_id,
		date("Y-m-d H:i:s")
	];

	$sqlParamsType = "iissisisssiiiiiiiiis";

	$updateSuccess = false;
	$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);

	if (!$result) {
		db_fail('Unable to add Requirement', $DB_SECURE->getError());
	} else {
		$updateSuccess = true;
		
		//get new req_id
		$sqlSELECT = "
			SELECT req_id 
			FROM " . $rms_req_table . "
			WHERE subject_id = ? 
			AND subject_ref_id = ?";

		$sqlParams = [
			(int)$_POST['tcg_subject_id'],
			$next_ref_id
		];
		$sqlParamsType = "ii";

		$resultID = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$rowID = $resultID->findOne();
		
		$new_req_id = $rowID['req_id'];
	}
		
		//check version for parent 
		if ($updateSuccess) {
			//check if parent is inscope for the same versions
			if ($_POST['format'] == 2 OR $_POST['format'] == 3) {	
				checkParentVer($_POST['bullet_parent_id'],$_POST['versions']);
			}
		}
		
		//fix index ordering
		if ($updateSuccess ) {
			//fix ordering for bullets
			if ($_POST['format'] == 2 OR $_POST['format'] == 3) {
				$sqlSELECT = "
					SELECT req_id 
					FROM " . $rms_req_table . "
					WHERE subject_id = ? 
					AND bullet_parent_id = ? 
					ORDER BY bullet_index ASC, subject_ref_id ASC, req_version DESC";
			
				$sqlParams = [
					(int)$_POST['tcg_subject_id'],
					(int)$_POST['bullet_parent_id']
				];
				$sqlParamsType = "ii";
			
				$resultIndex = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$countIndex = $resultIndex->getAffectedRows();
			
				if ($countIndex > 0) {
					$rows = $resultIndex->findAll();
					$order_index = 1;
					
					foreach ($rows as $rowIndex) {
						$updateSQL = "
							UPDATE " . $rms_req_table . "
							SET bullet_index = ?
							WHERE req_id = ?";
			
						$updateParams = [
							$order_index,
							(int)$rowIndex['req_id']
						];
						$updateParamsType = "ii";
			
						$result = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);
			
						if (!$result) {
							db_fail('Unable to update Requirement', $DB_SECURE->getError());
						} else {
							$updateSuccess = true;
						}
						$order_index++;
					}
				}
			} elseif ($_POST['format'] ==1) {
				$sqlSELECT = "
					SELECT req_id 
					FROM " . $rms_req_table . "
					WHERE subject_id = ? 
					AND header_id = ? 
					AND format_id = 1
					ORDER BY bullet_index ASC, subject_ref_id ASC, req_version DESC";
			
				$sqlParams = [
					(int)$_POST['tcg_subject_id'],
					(int)$newHeader_id
				];
				$sqlParamsType = "ii";
			
				$resultIndex = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$countIndex = $resultIndex->getAffectedRows();
			
				if ($countIndex > 0) {
					$rows = $resultIndex->findAll();
					$order_index = 1;
			
					foreach ($rows as $rowIndex) {
						$updateSQL = "
							UPDATE " . $rms_req_table . "
							SET bullet_index = ?
							WHERE req_id = ?";
			
						$updateParams = [
							$order_index,
							(int)$rowIndex['req_id']
						];
						$updateParamsType = "ii";
			
						$result = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);
			
						if (!$result) {
							db_fail('Unable to update Requirement', $DB_SECURE->getError());
						} else {
							$updateSuccess = true;
						}
						$order_index++;
					}
				}
			}
		}
		
		if ($updateSuccess)
			echo "updateResult_1-".$new_req_id;	//requirement added sucessfully	
} elseif ($_POST['updateType'] == 2) {	//updateType=2 = update existing requirement

	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}

	//get existing requirement's info
	$sqlSELECT = "
		SELECT * 
		FROM " . $rms_req_table . "
		WHERE req_id = ?";

	$sqlParams = [(int)$_POST['req_id']];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	
	//check if there are any changes comparing new and old values
	$change = false;
	
	if ($row['header_id'] != $_POST['header_id']) { //header
		$change = true;
		$changeOn = 'header_id';
		$postOn = $changeOn;
	}
	elseif ( toMagicQuoteString($row['requirement_description']) != $_POST['specification']) { //requiement_description
		$change = true;
		$changeOn = 'requirement_description';
		$postOn = 'specification';
	}
	elseif ( $row['req_level'] != $_POST['req_lvl'] ) { //req level
		$change = true;
		$changeOn = 'req_level';
		$postOn = 'req_lvl';
	}
	elseif ( toMagicQuoteString($row['internal_comment']) != $_POST['reference'] ) { //internal comment
		$change = true;
		$changeOn = 'internal_comment';
		$postOn = 'reference';
	}
	elseif ( $row['external_requirement'] != $_POST['ext_req'] ) { //ext req
		$change = true;
		$changeOn = 'external_requirement';
		$postOn = 'ext_req';
	}
	elseif ( $row['diagram'] != $_POST['diagram'] ) { //diagram
		$change = true;
		$changeOn = 'diagram';
		$postOn = $changeOn;
	}
	elseif ( $row['device_category'] != $_POST['device_category'] ) { //device category
		$change = true;
		$changeOn = 'device_category';
		$postOn = $changeOn;
	}
	elseif ( $row['brands'] != $_POST['brand_option'] ) { //brands
		$change = true;
		$changeOn = 'brands';
		$postOn = 'brand_option';
	}
	elseif ( $row['exclude_from_cm'] != $_POST['exclude_from_cm'] ) { //exclude from cm
		$change = true;
		$changeOn = 'exclude_from_cm';
		$postOn = $changeOn;
	}
	elseif ( $row['exclude_from_spec'] != $_POST['exclude_from_spec'] ) { //exclude from spec
		$change = true;
		$changeOn = 'exclude_from_cm';
		$postOn = $changeOn;
	}
	elseif ( $row['format_id'] != $_POST['format'] ) { //format
		$change = true;
		$changeOn = 'format';
		$postOn = $changeOn;
	}
	elseif ( $row['bullet_parent_id'] != $_POST['bullet_parent_id'] ) { //bullet_parent_id
		$change = true;
		$changeOn = 'bullet_parent_id';
		$postOn = $changeOn;
	}
	elseif ( $row['bullet_index'] != $_POST['bullet_index'] AND $_POST['format'] != 4) { //bullet_index, check only if it is not a reference item
		$change = true;
		$changeOn = 'bullet_index';
		$postOn = $changeOn;
	}
	
	//check for version changes
	$onlyVersionChanged = false;
	if (!$change) {
		//only compare the OPEN spec versions
		
		//remove all closed versions from the $_POST['versions']
		$postVer = $_POST['versions'];
		$dbVer = $row['version'];
		$sqlSELECT = "
			SELECT * 
			FROM " . $rms_version_table . "
			WHERE status = ?";

		$sqlParams = [1];
		$sqlParamsType = "i";

		$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$countTemp = $resultTemp->getAffectedRows();

		if ($countTemp > 0) {
			$rows = $resultTemp->findAll();
			foreach ($rows as $rowTemp) {
				$postVer = str_replace(',' . $rowTemp['ver_id'] . ',', ',', $postVer);
				$dbVer = str_replace(',' . $rowTemp['ver_id'] . ',', ',', $dbVer);
			}
		}
		//compare $row['version_control'] and $postVer
		$postArr = explode(',',$postVer);
		$dbArr = explode(',',$dbVer);
		
		$diff1 = array_diff($dbArr,$postArr);
		$diff2 = array_diff($postArr,$dbArr);

		if (count($diff1) > 0 OR count($diff2) > 0) {
			$change = true;
			//echo "version changed";
			$onlyVersionChanged = true;
			$changeOn = "version";
			$postOn = "versions";
		}
	}
	
	if (!$change) {
		echo "All fields are identical to the current record. No changes made.";
	}
	/******* for testing purpose, to display the strings being compared ************
	elseif ($change) {
		//display the item that found changes on
		echo "Found changes on ";
		echo $changeOn;
		echo "</br>".$row[$changeOn];
		echo "</br>". $_POST[$postOn]."</br>";
	}
	/*********************************************************************/
	else {
		if ($_POST['format'] > 1 AND $_POST['format'] < 4) {
			//use same header_id as parent, change for all versions
			$sqlSELECT = "
				SELECT header_id 
				FROM " . $rms_req_table . "
				WHERE req_id = ?";
		
			$sqlParams = [(int)$_POST['bullet_parent_id']];
			$sqlParamsType = "i";
		
			$resultHeader = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$rowHeader = $resultHeader->findOne();
			$newHeader_id = $rowHeader['header_id'];
		}
		else 
			$newHeader_id = $_POST['header_id'];
			
		if ($_POST['diagram'] == '') 
			$newDiagram = "::";
		else
			$newDiagram = $_POST['diagram'];
			
		if ($_POST['ext_req'] == '') 
			$newExtReq = "::";
		else
			$newExtReq = $_POST['ext_req'];
			
		//check if the existing requirement belongs to any closed versions, if so, create new row, if not, then modify existing row
		$sqlSELECT = "SELECT status, ver_id FROM ". $rms_version_table;
		$result2 = $DB_SECURE->query($sqlSELECT);
		$rows2 = $result2->findAll();
		$modExisting = true;
		$postOpenVer = ',';
		$inscopeClosedVer = ',';
		$oldReqOpenVer = ',';
		foreach($rows2 as $row2){
			if ($row2['status'] == 1 AND strpos($row['version'],",".$row2['ver_id'].",") !== false) {
				//closed versions linked to this requirement, need to create new row
				$modExisting = false;
				$inscopeClosedVer = $inscopeClosedVer.$row2['ver_id'] .',';
			}
			elseif ($row2['status'] == 0 AND strpos($_POST['versions'],",".$row2['ver_id'].",") !== false) {
				//store open versions into new string
				$postOpenVer = $postOpenVer. $row2['ver_id'] .",";
			}
			
			if ($row2['status'] == 0 AND strpos($row['version'],",".$row2['ver_id'].",") !== false) {
				//open version in old req version
				$oldReqOpenVer = $oldReqOpenVer. $row2['ver_id'] .",";
			}
		}
		$updateSuccess = false;
		
		if ($_POST['format'] == 2 OR $_POST['format'] == 3) {
			//check if there are any existing req under the same parent id that needs to shift index
			$sqlSELECT = "
				SELECT req_id 
				FROM " . $rms_req_table . "
				WHERE bullet_parent_id = ? 
				AND subject_id = ? 
				AND bullet_index >= ? 
				ORDER BY bullet_index ASC, subject_ref_id ASC, req_version DESC";
		
			$sqlParams = [
				(int)$_POST['bullet_parent_id'],
				(int)$_POST['tcg_subject_id'],
				(int)$_POST['bullet_index']
			];
			$sqlParamsType = "iii";
		
			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$count = $result->getAffectedRows();
			$countIndex = (int)$_POST['bullet_index'];
		
			if ($count > 0) {
				$rows = $result->findAll();
				foreach ($rows as $rowCheck) {
					$countIndex++;
					$updateSQL = "
						UPDATE " . $rms_req_table . "
						SET bullet_index = ?
						WHERE req_id = ?";
		
					$updateParams = [
						$countIndex,
						(int)$rowCheck['req_id']
					];
					$updateParamsType = "ii";
		
					$updateResult = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);
		
					if (!$updateResult) {
						db_fail('Unable to modify Requirement', $DB_SECURE->getError());
					}
				}
			}
		}
		elseif ($_POST['format'] == 1) {
			//check if there are any existing req under the same header id that needs to shift index
			$sqlSELECT = "
				SELECT req_id 
				FROM " . $rms_req_table . "
				WHERE header_id = ? 
				AND subject_id = ? 
				AND bullet_index >= ? 
				AND format_id = 1
				ORDER BY bullet_index ASC, subject_ref_id ASC, req_version DESC";
		
			$sqlParams = [
				(int)$newHeader_id,
				(int)$_POST['tcg_subject_id'],
				(int)$_POST['bullet_index']
			];
			$sqlParamsType = "iii";
		
			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$count = $result->getAffectedRows();
			$countIndex = (int)$_POST['bullet_index'];
		
			if ($count > 0) {
				$rows = $result->findAll();
				foreach ($rows as $rowCheck) {
					$countIndex++;
					$updateSQL = "
						UPDATE " . $rms_req_table . "
						SET bullet_index = ?
						WHERE req_id = ?";
		
					$updateParams = [
						$countIndex,
						(int)$rowCheck['req_id']
					];
					$updateParamsType = "ii";
		
					$updateResult = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);
		
					if (!$updateResult) {
						db_fail('Unable to modify Requirement', $DB_SECURE->getError());
					}
				}
			}
		}
		
		//--------------------------------
		// Update existing test version for version_control only
		//--------------------------------		
		if ($onlyVersionChanged) {
			//get db closed vers + POST open vers
			$newVer = str_replace(',,',',',$inscopeClosedVer.$postOpenVer);
			
			//update existing testcase on db			
			$updateSQL = "
				UPDATE " . $rms_req_table . "
				SET 
					version = ?,
					modified_by = ?,
					last_modified = ?
				WHERE req_id = ?";
		
			$sqlParams = [
				$newVer,
				$current_user_id,
				date("Y-m-d H:i:s"),
				(int)$_POST['req_id']
			];
			$sqlParamsType = "sisi";
		
			$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);
		
			if (!$result) {
				db_fail('Unable to update Requirement', $DB_SECURE->getError());
			} else {
				$updateSuccess = true;
			}
		}	
		elseif ($modExisting) {
			//update existing req on db
			$updateSQL = "
				UPDATE " . $rms_req_table . "
				SET 
					brands = ?,
					device_category = ?,
					header_id = ?,
					requirement_description = ?,
					req_level = ?,
					external_requirement = ?,
					internal_comment = ?,
					diagram = ?,
					exclude_from_cm = ?,
					exclude_from_spec = ?,
					format_id = ?,
					bullet_parent_id = ?,
					bullet_index = ?,
					version = ?,
					modified_by = ?,
					last_modified = ?
				WHERE req_id = ?";
		
			$sqlParams = [
				$_POST['brand_option'],
				$_POST['device_category'],
				$newHeader_id,
				$_POST['specification'],
				(int)$_POST['req_lvl'],
				$newExtReq,
				$_POST['reference'],
				$newDiagram,
				(int)$_POST['exclude_from_cm'],
				(int)$_POST['exclude_from_spec'],
				(int)$_POST['format'],
				(int)$_POST['bullet_parent_id'],
				(int)$_POST['bullet_index'],
				$postOpenVer,
				$current_user_id,
				date("Y-m-d H:i:s"),
				(int)$_POST['req_id']
			];
		
			$sqlParamsType = "ssisisssiiiiisisi";
		
			$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);
		
			if (!$result) {
				db_fail('Unable to update Requirement', $DB_SECURE->getError());
			} else {
				$updateSuccess = true;
				//echo "updateResult_2";	//requirement updated sucessfully
				
				//check version for child/parent 
				//check if parent is inscope for the same versions
				if ($_POST['format'] == 2 OR $_POST['format'] == 3) {
					checkParentVer($_POST['bullet_parent_id'],$postOpenVer);
				}
				
				checkChildVer($_POST['req_id'],$postOpenVer);
				
				$new_req_id = $_POST['req_id'];
			}
		}
		else {
			//create new row
			$updateSQL = "
				INSERT INTO " . $rms_req_table . "
				(subject_ref_id, subject_id, brands, device_category, header_id, requirement_description, 
				req_level, external_requirement, internal_comment, version, diagram, exclude_from_cm, 
				exclude_from_spec, format_id, bullet_parent_id, bullet_index, req_version, created_by, 
				modified_by, last_modified)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
		
			$sqlParams = [
				$row['subject_ref_id'],
				(int)$_POST['tcg_subject_id'],
				$_POST['brand_option'],
				$_POST['device_category'],
				$newHeader_id,
				$_POST['specification'],
				(int)$_POST['req_lvl'],
				$newExtReq,
				$_POST['reference'],
				$postOpenVer,
				$newDiagram,
				(int)$_POST['exclude_from_cm'],
				(int)$_POST['exclude_from_spec'],
				(int)$_POST['format'],
				(int)$_POST['bullet_parent_id'],
				(int)$_POST['bullet_index'],
				($row['req_version'] + 1),
				$current_user_id,
				$current_user_id,
				date("Y-m-d H:i:s")
			];
		
			$sqlParamsType = "iissisissssiiiiiiiis";
		
			$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);
		
			if (!$result) {
				db_fail('Unable to modify Requirement', $DB_SECURE->getError());
			}
			else {
				//get new req_id
				$sqlSELECT = "
					SELECT req_id 
					FROM " . $rms_req_table . "
					WHERE subject_ref_id = ? 
					AND subject_id = ? 
					AND req_version = ?";
			
				$sqlParams = [
					$row['subject_ref_id'],
					(int)$_POST['tcg_subject_id'],
					($row['req_version'] + 1)
				];
				$sqlParamsType = "iii";
			
				$resultID = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$rowID = $resultID->findOne();
				$new_req_id = $rowID['req_id'];
			
				if ($oldReqOpenVer != ',') {
					$updateSQL = "
						UPDATE " . $rms_req_table . "
						SET version = ?
						WHERE req_id = ?";
			
					$updateParams = [
						$inscopeClosedVer,
						(int)$row['req_id']
					];
					$updateParamsType = "si";
			
					$result = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);
			
					if (!$result) {
						db_fail('Unable to modify Requirement', $DB_SECURE->getError());
					} else {
						$updateSuccess = true;
					}
				} else {
					$updateSuccess = true;
				}
				
				//check if there are any child under old req_id, if so, update them to follow new req_id
				$sqlSELECT = "
					SELECT req_id, req_version, subject_ref_id, subject_id 
					FROM " . $rms_req_table . "
					WHERE bullet_parent_id = ?";
			
				$sqlParams = [(int)$row['req_id']];
				$sqlParamsType = "i";
			
				$resultChild = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$countChild = $resultChild->getAffectedRows();
			
				if ($countChild > 0) {
					$rowsChild = $resultChild->findAll();
					foreach ($rowsChild as $rowChild) {
						$sqlSELECT = "
							SELECT req_id 
							FROM " . $rms_req_table . "
							WHERE subject_ref_id = ? 
							AND subject_id = ? 
							ORDER BY req_version DESC";
			
						$sqlParams = [
							$rowChild['subject_ref_id'],
							$row['subject_id']
						];
						$sqlParamsType = "ii";
			
						$resultCheckVer = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
						$rowCheckVer = $resultCheckVer->findOne();
			
						if ($rowCheckVer['req_id'] == $rowChild['req_id']) {
							$updateSQL = "
								UPDATE " . $rms_req_table . "
								SET bullet_parent_id = ?
								WHERE req_id = ?";
			
							$updateParams = [
								(int)$new_req_id,
								(int)$rowChild['req_id']
							];
							$updateParamsType = "ii";
			
							$result = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);
			
							if (!$result) {
								db_fail('Unable to modify bullet parent for existing child', $DB_SECURE->getError());
								$updateSuccess = false;
							}
						}
					}
				}
				
				//check version for child/parent 
				//check if parent is inscope for the same versions
				if ($_POST['format'] == 2 OR $_POST['format'] == 3) {
					checkParentVer($_POST['bullet_parent_id'],$postOpenVer);
				}
				
				checkChildVer($new_req_id,$postOpenVer);
			}
		}
		
		//fix index ordering
		if ($updateSuccess ) {
			//fix ordering for bullets
			if ($_POST['bullet_parent_id'] != 0) {
				$sqlSELECT = "
					SELECT req_id 
					FROM " . $rms_req_table . "
					WHERE subject_id = ? 
					AND bullet_parent_id = ? 
					ORDER BY bullet_index ASC, subject_ref_id ASC, req_version DESC";
		
				$sqlParams = [
					(int)$row['subject_id'],
					(int)$_POST['bullet_parent_id']
				];
				$sqlParamsType = "ii";
		
				$resultIndex = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$countIndex = $resultIndex->getAffectedRows();
		
				if ($countIndex > 0) {
					$order_index = 1;
					$rows = $resultIndex->findAll();
		
					foreach ($rows as $rowIndex) {
						$updateSQL = "
							UPDATE " . $rms_req_table . "
							SET bullet_index = ?
							WHERE req_id = ?";
		
						$updateParams = [
							$order_index,
							(int)$rowIndex['req_id']
						];
						$updateParamsType = "ii";
		
						$result = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);
		
						if (!$result) {
							db_fail('Unable to update Requirement', $DB_SECURE->getError());
						} else {
							$updateSuccess = true;
						}
						$order_index++;
					}
				}
			} elseif ($_POST['format'] == 1) {	//fix order for requirements
				$sqlSELECT = "
					SELECT req_id 
					FROM " . $rms_req_table . "
					WHERE subject_id = ? 
					AND header_id = ? 
					AND format_id = 1
					ORDER BY bullet_index ASC, subject_ref_id ASC, req_version DESC";
			
				$sqlParams = [
					(int)$row['subject_id'],
					(int)$newHeader_id
				];
				$sqlParamsType = "ii";
			
				$resultIndex = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$countIndex = $resultIndex->getAffectedRows();
			
				if ($countIndex > 0) {
					$order_index = 1;
					$rows = $resultIndex->findAll();
			
					foreach ($rows as $rowIndex) {
						$updateSQL = "
							UPDATE " . $rms_req_table . "
							SET bullet_index = ?
							WHERE req_id = ?";
			
						$updateParams = [
							$order_index,
							(int)$rowIndex['req_id']
						];
						$updateParamsType = "ii";
			
						$result = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);
			
						if (!$result) {
							db_fail('Unable to update Requirement', $DB_SECURE->getError());
						} else {
							$updateSuccess = true;
						}
						$order_index++;
					}
				}
			}
		}
		
		if ($updateSuccess)
			echo "updateResult_2";	//requirement added sucessfully	
	}
}
elseif ($_POST['updateType'] == 3 ) { //delete req
	//check if this requirement is mapped to other versions, if so, then only remove this version's mapping to the requirement
		
	//get version info for this requirement
	$sqlSELECT = "
		SELECT version 
		FROM " . $rms_req_table . "
		WHERE req_id = ?";

	$sqlParams = [(int)$_POST['req_id']];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$row = $result->findOne();

	$currentVer = $row['version'];
	$version = substr($currentVer, 0, strpos($currentVer, ',' . $_POST['ver_id'] . ',') + 1);
	$version .= substr($currentVer, strpos($currentVer, ',' . $_POST['ver_id'] . ',') + strlen($_POST['ver_id']) + 2);

	$updateSQL = "
		UPDATE " . $rms_req_table . "
		SET 
			version = ?,
			modified_by = ?,
			last_modified = ?
		WHERE req_id = ?";

	$sqlParams = [
		$version,
		$current_user_id,
		date("Y-m-d H:i:s"),
		(int)$_POST['req_id']
	];
	$sqlParamsType = "sisi";

	$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);

	if (!$result) {
		db_fail('Unable to delete Requirement', $DB_SECURE->getError());
	} else {
		echo "updateResult_3";  // requirement deleted successfully
	}
} elseif ($_POST['updateType'] == 4 ) { //change req header
	//check if the requirement belongs to multi versions, if so, then create new requirement for this version
	//ver_id: ver_id, req_arr: req_arr
	$resultver="";
	//loop through each requirement
	$req_arr = explode("::",$_POST['req_arr']);
	foreach($req_arr AS $req) {
		//get req info
		$sqlSELECT = "
			SELECT * 
			FROM " . $rms_req_table . "
			WHERE req_id = ?";

		$sqlParams = [(int)$req];
		$sqlParamsType = "i";

		$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$row = $resultTemp->findOne();
		
		//check if the existing requirement belongs to any closed versions, if so, create new row, if not, then modify existing row
		$sqlSELECT = "SELECT status, ver_id FROM ". $rms_version_table;
		$result2 = $DB_SECURE->query($sqlSELECT);
		$rows2 = $result2->findAll();
		$modExisting = true;
		$postOpenVer = ',';
		$inscopeClosedVer = ',';
		$oldReqOpenVer = ',';
		foreach($rows2 as $row2){
			if ($row2['status'] == 1 AND strpos($row['version'],",".$row2['ver_id'].",") !== false) {
				//closed versions linked to this requirement, need to create new row
				$modExisting = false;
				$inscopeClosedVer = $inscopeClosedVer.$row2['ver_id'] .',';
			}
			elseif ($row2['status'] == 0 AND strpos($row['version'],",".$row2['ver_id'].",") !== false) {
				//store open versions into new string
				$postOpenVer = $postOpenVer. $row2['ver_id'] .",";
			}
			
			if ($row2['status'] == 0 AND strpos($row['version'],",".$row2['ver_id'].",") !== false) {
				//open version in old req version
				$oldReqOpenVer = $oldReqOpenVer. $row2['ver_id'] .",";
			}
		}
		$updateSuccess = false;
		if ($modExisting) {
			//update existing req on db
			$updateSQL = "
				UPDATE " . $rms_req_table . "
				SET 
					header_id = ?,
					modified_by = ?,
					last_modified = ?
				WHERE req_id = ?";
		
			$sqlParams = [
				(int)$_POST['header_id'],
				$current_user_id,
				date("Y-m-d H:i:s"),
				(int)$req
			];
			$sqlParamsType = "iisi";
		
			$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);
		
			if (!$result) {
				db_fail('Unable to update Requirement', $DB_SECURE->getError());
			} else {
				$updateSuccess = true;
				
				// Check version for child/parent
				checkChildVer($req, $postOpenVer);
			}
		}
		else {
			//create new row
			$updateSQL = "
				INSERT INTO " . $rms_req_table . "
				(subject_ref_id, subject_id, brands, device_category, header_id, requirement_description, 
				req_level, external_requirement, internal_comment, version, diagram, exclude_from_cm, 
				exclude_from_spec, format_id, bullet_parent_id, bullet_index, req_version, created_by, 
				modified_by, last_modified)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
		
			$sqlParams = [
				$row['subject_ref_id'],
				$row['subject_id'],
				$row['brands'],
				$row['device_category'],
				(int)$_POST['header_id'],
				$row['requirement_description'],
				$row['req_level'],
				$row['external_requirement'],
				$row['internal_comment'],
				$postOpenVer,
				$row['diagram'],
				$row['exclude_from_cm'],
				$row['exclude_from_spec'],
				$row['format_id'],
				$row['bullet_parent_id'],
				$row['bullet_index'],
				($row['req_version'] + 1),
				$current_user_id,
				$current_user_id,
				date("Y-m-d H:i:s")
			];
		
			$sqlParamsType = "ssssisssssssssssiiis";
		
			$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);
		
			if (!$result) {
				db_fail('Unable to modify Requirement', $DB_SECURE->getError());
			}
			else {
				//get new req_id
					$sqlSELECT = "
						SELECT req_id 
						FROM " . $rms_req_table . "
						WHERE subject_ref_id = ? 
						AND subject_id = ? 
						AND req_version = ?";

					$sqlParams = [
						$row['subject_ref_id'],
						$row['subject_id'],
						($row['req_version'] + 1)
					];
					$sqlParamsType = "iii";

					$resultID = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
					$rowID = $resultID->findOne();
					$new_req_id = $rowID['req_id'];

					if ($oldReqOpenVer != ',') {
						$updateSQL = "
							UPDATE " . $rms_req_table . "
							SET version = ?
							WHERE req_id = ?";

						$updateParams = [
							$inscopeClosedVer,
							(int)$req
						];
						$updateParamsType = "si";

						$result = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);

						if (!$result) {
							db_fail('Unable to modify Requirement', $DB_SECURE->getError());
						} else {
							$updateSuccess = true;
						}
					}
				else
					$updateSuccess = true;
				//echo "updateResult_2";	//requirement added sucessfully
				
				//check if there are any child under old req_id, if so, update them to follow new req_id
				$sqlSELECT = "
					SELECT req_id, req_version, subject_ref_id, subject_id 
					FROM " . $rms_req_table . "
					WHERE bullet_parent_id = ?";
			
				$sqlParams = [(int)$row['req_id']];
				$sqlParamsType = "i";
			
				$resultChild = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$countChild = $resultChild->getAffectedRows();
			
				if ($countChild > 0) {
					$rowsChild = $resultChild->findAll();
					foreach ($rowsChild as $rowChild) {
						$sqlSELECT = "
							SELECT req_id 
							FROM " . $rms_req_table . "
							WHERE subject_ref_id = ? 
							AND subject_id = ? 
							ORDER BY req_version DESC";
			
						$sqlParams = [
							$rowChild['subject_ref_id'],
							$row['subject_id']
						];
						$sqlParamsType = "ii";
			
						$resultCheckVer = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
						$rowCheckVer = $resultCheckVer->findOne();
			
						if ($rowCheckVer['req_id'] == $rowChild['req_id']) {
							$updateSQL = "
								UPDATE " . $rms_req_table . "
								SET bullet_parent_id = ?
								WHERE req_id = ?";
			
							$updateParams = [
								(int)$new_req_id,
								(int)$rowChild['req_id']
							];
							$updateParamsType = "ii";
			
							$result = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);
			
							if (!$result) {
								db_fail('Unable to modify bullet parent for existing child', $DB_SECURE->getError());
								$updateSuccess = false;
							}
						}
					}
				}
				
				//check version for child
								
				checkChildVer($new_req_id,$postOpenVer);
			}
		}
			
		/*
			//check if header is a reference, if so, switch format to 'requirment'
			$sqlSELECT = "SELECT format_id FROM ". $rms_req_table ." WHERE req_id=". $req;
			$result=mysql_query($sqlSELECT);
			$row = mysql_fetch_array($result);
			
			$updateSQL = "UPDATE ". $rms_req_table ." SET ";
			$updateSQL = $updateSQL. " header_id=". $_POST['header_id'];
			if ($row['format_id'] == 4) 
				$updateSQL = $updateSQL. ", format_id=1";
			$updateSQL = $updateSQL. ", modified_by=". $current_user_id;
			$updateSQL = $updateSQL. ", last_modified='" .date("Y-m-d H:i:s") ."'";
			$updateSQL = $updateSQL. " WHERE req_id=". $req;
			
			if (!mysql_query($updateSQL, $con))
			{
				die('Unable to update Requirement. Error: '. mysql_error() . "<br>". $updateSQL);
			}
		//}
		*/
	}
	
	echo "updateResult_4";	//requirement updated sucessfully
}

?>