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

	$validationRules = [
		[
			'id' => 'updateType',
			'rules' => ['numeric']
		],
		[
			'id' => 'ver_id',
			'rules' => ['numeric']
		],
		[
			'id' => 'tcg_subject_id',
			'rules' => ['numeric']
		],
		[
			'id' => 'parent_id',
			'fieldName' => "Add Under Section",
			'rules' => ['numeric'],
			'errorMessage' => "Section ID should be a numeric value."
		],
		[
			'id' => 'header_index',
			'fieldName' => "Order Index",
			'rules' => ['numeric'],
			'errorMessage' => "The index ID should be a numeric value"
		],
		[
			'id' => 'header_name',
			'fieldName' => "Section Header Name",
			'rules' => ['alphanumeric_space'],
			'errorMessage' => "Name can only contain Alphabets, Numbers and Space. Eg. (NR Operating Bands, 3GPP Release)"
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
		'message' => 'Internal server error'
	]);
	exit;
}

//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);


/*updateType
1=add new SEction header
2=update existing section header
3= get header index
*/

//add new header
if ($_POST['updateType'] == 1 ) {
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}
	
	//check if there are any existing header under the same parent that needs to shift index
	$sqlSELECT = "
		SELECT * 
		FROM " . $rms_req_header_table . "
		WHERE parent_id = ? 
		AND subject_id = ? 
		AND header_index >= ? 
		ORDER BY header_index";

	$sqlParams = [
		(int)$_POST['parent_id'],
		(int)$_POST['tcg_subject_id'],
		(int)$_POST['header_index']
	];
	$sqlParamsType = "iii";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $result->getAffectedRows();
	$countIndex = (int)$_POST['header_index'];

	if ($count > 0) {
		$rows = $result->findAll();
		foreach ($rows as $row) {
			$countIndex++;
			$updateSQL = "
				UPDATE " . $rms_req_header_table . "
				SET header_index = ?
				WHERE header_id = ?";

			$updateParams = [
				$countIndex,
				(int)$row['header_id']
			];
			$updateParamsType = "ii";

			$result = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);

			if (!$result) {
				db_fail('Unable to add Section header', $DB_SECURE->getError());
			}
		}
	}
	
	$updateSQL = "
		INSERT INTO " . $rms_req_header_table . "
		(parent_id, subject_id, header_name, created_by, modified_by, last_modified, header_index)
		VALUES (?, ?, ?, ?, ?, ?, ?)";

	$sqlParams = [
		(int)$_POST['parent_id'],
		(int)$_POST['tcg_subject_id'],
		$_POST['header_name'],
		$current_user_id,
		$current_user_id,
		date("Y-m-d H:i:s"),
		(int)$_POST['header_index']
	];
	$sqlParamsType = "iisiisi";

	$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);

	if (!$result) {
		db_fail('Unable to Modify Section header', $DB_SECURE->getError());
	} else {
		echo "updateResult_1";  // header added successfully
	}
}
elseif ($_POST['updateType'] == 2 ) {	//updateType=2 = update existing header

	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}
	
	//check if there are any existing header under the same parent that needs to shift index
	$sqlSELECT = "
		SELECT * 
		FROM " . $rms_req_header_table . "
		WHERE parent_id = ? 
		AND subject_id = ? 
		AND header_index >= ? 
		ORDER BY header_index";

	$sqlParams = [
		(int)$_POST['parent_id'],
		(int)$_POST['tcg_subject_id'],
		(int)$_POST['header_index']
	];
	$sqlParamsType = "iii";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $result->getAffectedRows();
	$countIndex = (int)$_POST['header_index'];

	if ($count > 0) {
		$rows = $result->findAll();
		foreach ($rows as $row) {
			$countIndex++;
			$updateSQL = "
				UPDATE " . $rms_req_header_table . "
				SET header_index = ?
				WHERE header_id = ?";

			$updateParams = [
				$countIndex,
				(int)$row['header_id']
			];
			$updateParamsType = "ii";

			$result = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);

			if (!$result) {
				db_fail('Unable to add Section header', $DB_SECURE->getError());
			}
		}
	}
	
	$updateSQL = "
		UPDATE " . $rms_req_header_table . "
		SET 
			parent_id = ?,
			header_index = ?,
			header_name = ?,
			modified_by = ?,
			last_modified = ?
		WHERE header_id = ?";

	$sqlParams = [
		(int)$_POST['parent_id'],
		(int)$_POST['header_index'],
		$_POST['header_name'],
		$current_user_id,
		date("Y-m-d H:i:s"),
		(int)$_POST['header_id']
	];
	$sqlParamsType = "iisisi";

	$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);

	if (!$result) {
		db_fail('Unable to Modify Section header', $DB_SECURE->getError());
	} else {
		echo "updateResult_2";  // header updated successfully
	}
}
elseif($_POST['updateType'] == 3 ) { //get header index
	$sqlSELECT = "
		SELECT header_name, header_index 
		FROM " . $rms_req_header_table . "
		WHERE subject_id = ? 
		AND parent_id = ? 
		ORDER BY header_index";

	$sqlParams = [
		(int)$_POST['tcg_subject'],
		(int)$_POST['parent_id']
	];
	$sqlParamsType = "ii";

	$resultSib = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $resultSib->getAffectedRows();

	echo "<select id='header_index_option'>";
	echo "<option value='1'>First</option>";

	if ($count > 0) {
		$rows = $resultSib->findAll();
		foreach ($rows as $rowSib) {
			echo "<option value='" . ($rowSib['header_index'] + 1) . "'>After: " . $rowSib['header_name'] . "</option>";
		}
	}
	echo "</select>";
}

?>