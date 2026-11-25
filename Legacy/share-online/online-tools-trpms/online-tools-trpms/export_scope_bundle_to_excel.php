<?php
include("configuration.php");
require_once("database/database.php");

//start session
Start_Session();

//check if session is active
CheckSession();

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

//start output buffering to prevent notices/warnings from corrupting JSON response
ob_start();

/**
 * Log error details server-side while returning generic message to user
 * @param string $errorMessage The detailed error message for logging
 * @param string $userMessage Optional generic message to return to user
 */
function handleError($errorMessage, $userMessage = 'An error occurred processing your request') {
	// Log the detailed error server-side
	error_log('[export_scope_bundle_to_excel.php] ' . $errorMessage);
	
	// Return generic message to user
	ob_end_clean();
	die($userMessage);
}

include_once("storage.php"); 

require '/var/www/html/vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Protection;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

//connect to DB
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

/**
 * Validate filename to prevent path traversal attacks
 * @param string $filename The filename to validate
 * @return bool True if filename is valid, false otherwise
 */
function validateCloudStoragePath($filename) {
	// Reject paths with directory traversal sequences
	if (strpos($filename, '..') !== false || strpos($filename, './') !== false || strpos($filename, '.\\') !== false) {
		return false;
	}
	
	// Reject absolute paths or paths starting with / or \
	if (strpos($filename, '/') === 0 || strpos($filename, '\\') === 0) {
		return false;
	}
	
	// Reject paths with drive letters (Windows) like C: or D:
	if (preg_match('/^[a-zA-Z]:/', $filename)) {
		return false;
	}
	
	// Reject paths containing backslashes (Windows paths)
	if (strpos($filename, '\\') !== false) {
		return false;
	}
	
	// Ensure path starts with uploads/temp/ (allow any filename after that)
	if (!preg_match('/^uploads\/temp\/.+\.xlsx$/', $filename)) {
		return false;
	}
	
	return true;
}

/**
 * Validate and sanitize POST parameters
 * @param array $required Array of required parameter names
 * @param array $types Array mapping parameter names to their expected types
 * @return bool True if all validations pass, false otherwise
 */
function validatePostParameters($required = [], $types = []) {
	// Check required parameters are set
	foreach ($required as $param) {
		if (!isset($_POST[$param]) || $_POST[$param] === '' || $_POST[$param] === 'null') {
			handleError('Missing required parameter: ' . $param, 'Invalid request');
		}
	}
	
	// Validate parameter types
	foreach ($types as $param => $type) {
		if (!isset($_POST[$param]) || $_POST[$param] === '' || $_POST[$param] === 'null') {
			continue;
		}
		
		if ($type === 'int') {
			// Trim whitespace and check if value is a valid integer
			$value = trim(strval($_POST[$param]));
			if ($value === '' || !ctype_digit($value)) {
				handleError('Invalid parameter type for: ' . $param . ' (value: ' . $value . ')', 'Invalid request');
			}
			// Convert to int for use later
			$_POST[$param] = intval($value);
		} elseif ($type === 'string') {
			// Ensure it's a string
			if (!is_string($_POST[$param])) {
				handleError('Invalid parameter type for: ' . $param, 'Invalid request');
			}
		}
	}
	
	return true;
}

//brand array
$sqlSELECT = "
	SELECT *
	FROM {$brand_table}";

$result = $DB_SECURE->query($sqlSELECT, [], "");
$rows = $result->findAll();

$brandArrName = [];
foreach($rows as $row) {
	$brandArrName[$row['brand_id']] = $row['display_name'];
}

//Device Category array
$sqlSELECT = "
	SELECT *
	FROM {$category_table}";

$result = $DB_SECURE->query($sqlSELECT, [], "");
$rows = $result->findAll();

$catArrName = [];
foreach($rows as $row) {
	$catArrName[$row['device_category_id']] = $row['display_name'];
}

//tier array
$sqlSELECT = "
	SELECT *
	FROM {$tier_table}";

$result = $DB_SECURE->query($sqlSELECT, [], "");
$rows = $result->findAll();

$tierArrName = [];
foreach($rows as $row) {
	$tierArrName[$row['realization_tier_id']] = $row['display_name'];
}

#get test environments
$_query = "
	SELECT *
	FROM test_environments
	ORDER BY custom_order, environment_id";

$_result = $DB_SECURE->query($_query, [], "");
$_rows = $_result->findAll();

$test_envs = [];
foreach($_rows as $_item) {
	$test_envs[$_item['environment_id']] = $_item;
}

#get TRP area list first
$trpArr = [];
//get display name $trpms_subject_table
$sqlSELECT = "
	SELECT tcg_subject_id, display_name
	FROM {$trpms_subject_table}
	ORDER BY display_name";

$resultReq = $DB_SECURE->query($sqlSELECT, [], "");
$rows = $resultReq->findAll();

foreach($rows as $_row) {
	$trpArr[$_row['tcg_subject_id']] = $_row['display_name'];
}	

//function to output requirement under specific header id
function get_test_case ($headerID,$tcgSub,$tcgSubName,$bullet_parent_id) {
	global $trpms_test_case_table;
	global $trpms_subject_table;
	global $category_table;
	global $brand_table;
	global $trpms_version_table;
	global $testAreaName;
	global $user_table;
	global $nextRowNum;
	global $sheet2;
	global $rms_req_table;
	global $rms_subject_table;
	global $tier_table;
	global $trpms_multibrand_table;
	global $objConditional2;
	global $_all_tc_arr;
	global $test_envs,$trpArr,$tierArrName;
	global $DB_SECURE;
			
	$startRow = $nextRowNum;
	
	//look for test case under this header
	$_header_tc_arr = array();
	if (isset($_all_tc_arr[$tcgSub])) {
		foreach($_all_tc_arr[$tcgSub] AS $_tc_sub_ref_id => $_tc_data) {
			if ($_tc_data['header_id']==$headerID) {
				$_header_tc_arr[] = $_tc_data;
			}
		}	
	}

	$prevSubRefID = '';
	$prevReqID = '';
	//if ($req_count > 0) {
	if (count($_header_tc_arr) > 0) {		
		//while($row2 = mysqli_fetch_array($result2)){
		foreach($_header_tc_arr AS $row2) {
			//Require Modification
			$objValidation = $sheet2->getCell('A'.$nextRowNum)->getDataValidation();
			$objValidation->setType(DataValidation::TYPE_LIST);
			$objValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
			$objValidation->setAllowBlank(true);
			$objValidation->setShowInputMessage(false);
			$objValidation->setShowErrorMessage(true);
			$objValidation->setShowDropDown(true);
			$objValidation->setErrorTitle('Invalid Choice');
			$objValidation->setError('Please chose a value from the dropdown list.');
			$objValidation->setFormula1('"Yes,No"');
			
			//reviewer's comment (B column)
			
			//ID
			$tcID = $tcgSubName.'-TC-'.$row2['subject_ref_id'];
			$oldTCID = $row2['test_case_tcg_id'];
			$displayID = $tcID;
			if ($oldTCID != '' AND $oldTCID != null)
				$displayID = $displayID. "\n(". $oldTCID .")";

			$sheet2->setCellValue('C'. $nextRowNum, $displayID );
			
			//test case name
			$sheet2->setCellValue('D'. $nextRowNum, $row2['test_case_name']);
			
			//test description
			$sheet2->setCellValue('E'. $nextRowNum, $row2['test_description']);
			
			//preconditions
			$sheet2->setCellValue('F'. $nextRowNum, $row2['preconditions']);
			
			//test procedure
			$sheet2->setCellValue('G'. $nextRowNum, $row2['test_procedure']);
			
			//expected result
			$sheet2->setCellValue('H'. $nextRowNum, $row2['expected_results']);
			
			//Requirement ID
			$sqlSELECT = "
			SELECT 
				req.subject_ref_id,
				sub.display_name AS subName
			FROM {$rms_req_table} AS req
			LEFT JOIN {$rms_subject_table} AS sub ON sub.subject_id = req.subject_id
			WHERE ? LIKE CONCAT('%,',req.req_id,',%')";
			//echo $sqlSELECT;

			$sqlParams = [
				$row2['tdg_requirement']
			];
			$sqlParamsType = "s";

			$resultReq = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$countReq = $resultReq->getAffectedRows();
			$reqDisplay = '';

			if ($countReq > 0) {
				$rows = $resultReq->findAll();
				foreach($rows as $rowReq) {
					$reqDisplay = $reqDisplay . $rowReq['subName'] . "-" . $rowReq['subject_ref_id'] . "\n";
				}
				$reqDisplay = substr($reqDisplay, 0, -1);
			}
			
			$sheet2->setCellValue('I'. $nextRowNum, $reqDisplay);
			
			//Program
			$program = '';
			if ( $row2['ue_program'] == 1)
				$program = 'UE\n';
			if ( $row2['sim_program'] == 1)
				$program = $program. 'SIM\n';
				
			if ($program != '') 
				$program = substr($program,0,-2);
				
			$sheet2->setCellValue('J'. $nextRowNum, $program);
			
			//tier
			$sheet2->setCellValue('K'. $nextRowNum, $tierArrName[$row2['tier']]);
			
			//device category
			$sqlSELECT = "
				SELECT display_name
				FROM {$category_table}
				WHERE ? LIKE CONCAT('%,',device_category_id,',%')";

			$sqlParams = [
				$row2['inscope_device_category']
			];
			$sqlParamsType = "s";

			$resultReq = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$countReq = $resultReq->getAffectedRows();
			$reqDisplay = '';

			if ($countReq > 0) {
				$rows = $resultReq->findAll();
				foreach($rows as $rowReq) {
					$reqDisplay = $reqDisplay . $rowReq['display_name'] . "\n";
				}
				$reqDisplay = substr($reqDisplay, 0, -1);
			}
			
			$sheet2->setCellValue('L'. $nextRowNum, $reqDisplay);
			
			//brands
			$sqlSELECT = "
				SELECT display_name
				FROM {$brand_table}
				WHERE ? LIKE CONCAT('%,',brand_id,',%')";

			$sqlParams = [
				$row2['inscope_brands']
			];
			$sqlParamsType = "s";

			$resultReq = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$countReq = $resultReq->getAffectedRows();
			$reqDisplay = '';

			if ($countReq > 0) {
				$rows = $resultReq->findAll();
				foreach($rows as $rowReq) {
					$reqDisplay = $reqDisplay . $rowReq['display_name'] . "\n";
				}
			}
			
			$sheet2->setCellValue('M'. $nextRowNum, $reqDisplay);
			
			//test phase
			//VR
			if (strpos($row2['inscope_phases'],',1,') !== false)
				$phase = 'VR';
			else {
				//OEM
				$phase = '';
				if (strpos($row2['inscope_phases'],',2,') !== false)
					$phase = "OEM\n";
				//TELUS
				if (strpos($row2['inscope_phases'],',3,') !== false)
					$phase = $phase. "TELUS\n";
			}
			$sheet2->setCellValue('N'. $nextRowNum, $phase);
			
			//multibrand
			$sheet2->setCellValue('O'. $nextRowNum, $row2['multibrand_name']);
			#test environment
			$_test_environment = '';
			if($row2['test_environment'] != '' && $row2['test_environment'] != 0){
				$_test_environment = $test_envs[$row2['test_environment']]['environment_name'];
			}
			$sheet2->setCellValue('P'. $nextRowNum, $_test_environment);
			
			#requires logging
			$_requires_logging = 'No';
			if($row2['requires_logging'] == '1'){
				$_requires_logging = 'Yes';
			}
			$sheet2->setCellValue('Q'. $nextRowNum, $_requires_logging);
			
			//Core
			if ($row2['core'] == 1)
				$phase = "Core";
			else
				$phase = '';
			$sheet2->setCellValue('R'. $nextRowNum, $phase);
			
			//V1
			if ($row2['v1'] == 1)
				$phase = "V1";
			else
				$phase = '';
			$sheet2->setCellValue('S'. $nextRowNum, $phase);
			
			//related test case
			if ($row2['related_tc_ref_id']!='')
				$_related_tc = $trpArr[$row2['related_tc_trp_id']].'-TC-'.$row2['related_tc_ref_id'];
			else 
				$_related_tc = "";
			$sheet2->setCellValue('T'. $nextRowNum, $_related_tc);
			
			//style 
			//test case ID wrap text
			$sheet2->getStyle('A'. $nextRowNum .':T'. $nextRowNum)->getAlignment()->setWrapText(true);
			$sheet2->getStyle('A'. $nextRowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
			
			//set color to red if require modification
			$conditionalStyles = $sheet2->getStyle('A'. $nextRowNum)->getConditionalStyles();
			array_push($conditionalStyles, $objConditional2);
			$sheet2->getStyle('A'. $nextRowNum)->setConditionalStyles($conditionalStyles);

			$sheet2->getStyle('A' .$nextRowNum .':B'. $nextRowNum)->getProtection()->setLocked(Protection::PROTECTION_UNPROTECTED);
			
			$nextRowNum++;
		}
	}
	//change to smaller font size than default
	$sheet2->getStyle('A'.$startRow.':T'.$nextRowNum)->getFont()->setSize(8);
}
			
//function check header active or not
function check_header_active($header_id,$tcgSub) {
	global $trpms_test_case_table;
	global $trpms_header_table;
	global $_all_tc_arr; 
	global $DB_SECURE;

	#do we have any selected test cases under this header?
	$_active_header = false;
	foreach($_all_tc_arr[$tcgSub] AS $_tc_sub_ref_id => $_tc_data) {
		#is this test case in this header_id?
		if ($_tc_data['header_id']==$header_id) {
			$_active_header = true;
			break;
		}
	}

	if ($_active_header) {
		return true;
	} else {
		//check if there are any headers under this header
		$sqlSELECT = "
			SELECT header_id
			FROM {$trpms_header_table}
			WHERE parent_id = ?";

		$sqlParams = [
			(int)$header_id
		];
		$sqlParamsType = "i";

		$resultHeaderCheck = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$countHeaderCheck = $resultHeaderCheck->getAffectedRows();

		if ($countHeaderCheck > 0) {
			$rows = $resultHeaderCheck->findAll();
			foreach($rows as $row) {
				$activeHeader = check_header_active($row['header_id'], $tcgSub);
				if ($activeHeader) {
					return true;
				}
			}
		} else {
			return false;
		}
		return false;
	}
}
			
//function to get header levels
function get_subject_req_n_header($tcgSub,$tcgSubName,$parentID,$id_prefix,$currentHeader) {
	global $trpms_verion_table;
	global $trpms_test_case_table;
	global $trpms_header_table;
	global $brand_table;
	global $category_table;
	global $trpmsms_multibrand_table;
	global $nextRowNum;
	global $sheet2;
	global $DB_SECURE;
				
	//if outputType=1, output requirements that are not under any header
	if ($parentID==0 AND $currentHeader != -1)
		get_test_case(0,$tcgSub,$tcgSubName,0);
				
	$sqlSELECT = "
		SELECT *
		FROM {$trpms_header_table}
		WHERE subject_id = ? AND parent_id = ?
		ORDER BY header_index";
	
	$sqlParams = [
		(int)$tcgSub,
		(int)$parentID
	];
	$sqlParamsType = "ii";
	
	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $result->getAffectedRows();
	$header_counter = 1;
	
	if ($count > 0) {
		$rows = $result->findAll();
		foreach($rows as $row) {	
			//check if there are any testcase under this header, if not, then dont display
			$headerActive = check_header_active($row['header_id'],$tcgSub);			
			
			if ($headerActive) {
								
				//display header ID (auto increment)	[section_id] - [header text]
				$header_id = $id_prefix.$header_counter;
				//display header text
				$header = $row['header_name'];
				
				//output header
				$sheet2->setCellValue('A'. $nextRowNum, $header_id." - ".$header);
				
				//format header size
				if ($parentID==0) {
					$sheet2->getStyle('A'. $nextRowNum)->getFont()->setSize(16);
					$sheet2->getStyle('A'. $nextRowNum)->getFont()->setBold(true);
				}
				else {
					$sheet2->getStyle('A'. $nextRowNum)->getFont()->setSize(14);
					$sheet2->getStyle('A'. $nextRowNum)->getFont()->setBold(true);
				}
				$nextRowNum++;	
				
				//look for requirements under this header
				get_test_case($row['header_id'],$tcgSub,$tcgSubName,0);		
				
											
				/************************************************/
				//check if child exist
				$sqlSELECT = "
					SELECT *
					FROM {$trpms_header_table}
					WHERE subject_id = ? AND parent_id = ?";

				$sqlParams = [
					(int)$tcgSub,
					(int)$row['header_id']
				];
				$sqlParamsType = "ii";

				$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$child_count = $result2->getAffectedRows();
						
				//if child exist, loop get_subject_header to get children 
				if ($child_count > 0) {
					$new_id_prefix = $id_prefix.$header_counter.".";
					get_subject_req_n_header($tcgSub,$tcgSubName,$row['header_id'],$new_id_prefix,$currentHeader);
				}		
				$header_counter++;
			}
		}
	}

}

// Array of filename for zip
$objectList = [];

// Validate POST parameters based on the check value
if (!isset($_POST['check'])) {
	handleError('Missing required parameter: check', 'Invalid request');
}

// Validate check parameter - whitelist allowed values
$check_value = intval($_POST['check']);

if ($check_value === 999 || $check_value === 998) {
	// File download mode - validate filename parameter
	validatePostParameters(['filename_excel'], ['filename_excel' => 'string']);
} else {
	// Report generation mode - validate other parameters
	// Only validate if parameters are set
	$params_to_validate = [];
	$types_to_validate = [];
	
	// Always require ver_id
	if (isset($_POST['ver_id'])) {
		$params_to_validate[] = 'ver_id';
		$types_to_validate['ver_id'] = 'int';
	}
	
	// zipPackage determines if scope_bundle_id is required
	$zipPackage = isset($_POST['zipPackage']) ? intval($_POST['zipPackage']) : 0;
	
	// Only require scope_bundle_id if NOT generating a package (zipPackage=0)
	if ($zipPackage === 0 && isset($_POST['scope_bundle_id'])) {
		$params_to_validate[] = 'scope_bundle_id';
		$types_to_validate['scope_bundle_id'] = 'int';
	}
	
	if (isset($_POST['zipPackage'])) {
		$params_to_validate[] = 'zipPackage';
		$types_to_validate['zipPackage'] = 'int';
	}
	
	if (!empty($params_to_validate)) {
		validatePostParameters($params_to_validate, $types_to_validate);
	}
	
	// Additional validation for zipPackage value if it exists
	if (isset($_POST['zipPackage']) && !in_array(intval($_POST['zipPackage']), [0, 1])) {
		handleError('Invalid zipPackage value: ' . $_POST['zipPackage'], 'Invalid request');
	}
}

//if check=0 show button.
if ($_POST['check'] == 999) {	
	// DOWNLOAD FILE FROM GCP AND THEM REMOVE IT FROM THE BUCKET
	// Validate filename to prevent path traversal
	if (!isset($_POST['filename_excel']) || !validateCloudStoragePath($_POST['filename_excel'])) {
		handleError('Invalid filename: ' . (isset($_POST['filename_excel']) ? $_POST['filename_excel'] : 'not set'), 'Invalid request');
	}
	
	ob_end_clean();
	$gcpStorage = new Storage();
	// Downloads files from GCP and creates a Zip
	$gcpStorage->getObjectData($_POST['filename_excel']);
} elseif ($_POST['check'] == 998) {	//998 = download file or package
	// Check if it's a JSON package or a simple filename
	$dataObject = json_decode($_POST['filename_excel'], true);
	
	if ($dataObject && isset($dataObject['fileNames']) && isset($dataObject['folderName'])) {
		// JSON package format - validate each file path
		$fileNames = explode("@@", $dataObject['fileNames']);
		foreach ($fileNames as $file) {
			if (!validateCloudStoragePath($file)) {
				handleError('Invalid file path in package: ' . $file, 'Invalid request');
			}
		}
		
		ob_end_clean();
		$gcpStorage = new Storage();
		$objectList = $fileNames;
		// Downloads files from GCP and creates a Zip
		$gcpStorage->downloadFolderAsZip($objectList, $dataObject['folderName']);
	} else {
		// Simple filename format - validate and download single file
		if (!isset($_POST['filename_excel']) || $_POST['filename_excel'] === '') {
			handleError('Missing filename_excel parameter', 'Invalid request');
		}
		
		$filename = $_POST['filename_excel'];
		if (!validateCloudStoragePath($filename)) {
			handleError('Invalid file path: ' . $filename, 'Invalid request');
		}
		
		ob_end_clean();
		$gcpStorage = new Storage();
		// Downloads files from GCP
		$gcpStorage->getObjectData($filename);
	}
} else {		
	//get Version Name
	$sqlSELECT = "
		SELECT *
		FROM {$trpms_version_table}
		WHERE ver_id = ?";

	$sqlParams = [
		(int)$_POST['ver_id']
	];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	$version_name = $row['display_name'];
	$version_status = $row['status'];
	
	//generate package
	if ($_POST['zipPackage'] == 1) {
		#find all inscope scope bundles for this version
		$sqlSELECT = "
			SELECT sb.display_name, sb_ver.* 
			FROM trpms_rms.trpms_scope_bundle_versions AS sb_ver
			LEFT JOIN trpms_rms.trpms_scope_bundle AS sb
				ON sb.scope_bundle_id = sb_ver.scope_bundle_id
			WHERE ver_id = ?
			ORDER BY sb.display_name";

		$sqlParams = [
			(int)$_POST['ver_id']
		];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$ver_scope_bundle_data = array();
		foreach($rows as $row) {
			$ver_scope_bundle_data[$row['scope_bundle_id']] = $row;
		}

		// $ver_scope_bundle_data = get_all_ver_scope_bundle_data($_POST['ver_id']);
		$_all_scope_bundle_id_arr = array_keys($ver_scope_bundle_data);
		
		$scope_bundle_IN = implode(",",$_all_scope_bundle_id_arr);
		$folderName = $version_name."_scope_bundle_". $current_user_id ."/";
	} else {
		$scope_bundle_IN = $_POST['scope_bundle_id'];
		$folderName = '';
	}

	$scope_bundle_arr = $scope_bundle_IN != '' ? explode(",",$scope_bundle_IN): [];

	foreach ($scope_bundle_arr AS $_scope_bundle_id) {
		//clear all sub area array
		$_all_sub_areas = array();
		
		//Get test area description and name
		$sqlSELECT = "
			SELECT *
			FROM trpms_scope_bundle
			WHERE scope_bundle_id = ?";

		$sqlParams = [
			(int)$_scope_bundle_id
		];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$_row = $result->findOne();
		$subject_description = $_row['Description'];
		$subject_name = $_row['display_name'];
				
		#We first get all test cases under this scope_bundle
		$sqlSELECT = "
			SELECT *
			FROM trpms_scope_bundle_versions
			WHERE ver_id = ?
				AND scope_bundle_id = ?";

		$sqlParams = [
			(int)$_POST['ver_id'],
			(int)$_scope_bundle_id
		];
		$sqlParamsType = "ii";

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$_row = $result->findOne();
		$_sub_ref_tc_arr = json_decode($_row['test_cases'],true);				
		
		if (!empty($_sub_ref_tc_arr)) {
			
			#store all test cases in master array
			$_all_tc_arr = array();
			
			#go through each test case, pull the actual test case details for the current version
			foreach($_sub_ref_tc_arr AS $_sub_id => $_tc_arr) {
				#we pull all selected test cases in this subject area						
				$placeholders = implode(",", array_fill(0, count(explode(",", $_tc_arr)), "?"));

				$sqlSELECT = "
					SELECT 
						tc.*,
						user.display_name AS modifier_name,
						mb.display_name AS multibrand_name,
						tier.display_name AS tier_name 
					FROM {$trpms_test_case_table} AS tc
					LEFT JOIN {$user_table} AS user 
						ON user.user_id = tc.modified_by
					LEFT JOIN {$trpms_multibrand_table} AS mb 
						ON mb.multibrand_id = tc.multibrand_option
					LEFT JOIN {$tier_table} AS tier 
						ON tier.realization_tier_id = tc.tier
					WHERE tcg_subject = ?
						AND version_control LIKE ?
						AND subject_ref_id IN ({$placeholders})
					ORDER BY tc.tcg_subject, tc.order_index";

				$tc_array = explode(",", $_tc_arr);
				$sqlParams = array_merge(
					[
						(int)$_sub_id,
						'%,' . $_POST['ver_id'] . ',%'
					],
					array_map('intval', $tc_array)
				);

				$sqlParamsType = "is" . str_repeat("i", count($tc_array));

				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$rows = $result->findAll();

				foreach($rows as $_row) {
					$_all_tc_arr[$_sub_id][$_row['subject_ref_id']] = $_row;
				}
			}
			
			#get an array of all selected subject areas sort by acronym alphabetical order
			$placeholders = implode(",", array_fill(0, count($_sub_ref_tc_arr), "?"));

			$sqlSELECT = "
				SELECT *
				FROM trpms_subjects
				WHERE tcg_subject_id IN ({$placeholders})
				ORDER BY display_name";

			$sqlParams = array_map('intval', array_keys($_sub_ref_tc_arr));
			$sqlParamsType = str_repeat("i", count($sqlParams));

			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$rows = $result->findAll();

			$_all_sub_areas = [];
			foreach($rows as $_row) {
				$_all_sub_areas[$_row['tcg_subject_id']] = $_row;
			}			
			
			// Create new Spreadsheet object
			$spreadsheet = new Spreadsheet();

			// Hide grid lines
			$sheet = $spreadsheet->getActiveSheet();
			$sheet->setShowGridlines(false);
			$sheet->setPrintGridlines(false);

			// Set properties
			$spreadsheet->getProperties()->setCreator("TELUS Device Validation");
			$spreadsheet->getProperties()->setTitle("TELUS Terminal TRP Review");
			$spreadsheet->getProperties()->setSubject("TELUS Terminal TRP Review");
			$spreadsheet->getProperties()->setDescription("TELUS Terminal TRP Review");

			// Add some data
			$spreadsheet->setActiveSheetIndex(0);
			
			// Add TELUS Logo
			$objDrawing = new Drawing();
			$objDrawing->setName('TELUS logo');
			$objDrawing->setDescription('TELUS logo');
			$objDrawing->setPath('./images/telus-logo-big.jpg');
			$objDrawing->setCoordinates('B2');
			$objDrawing->setWorksheet($sheet);
			
			//Write text
			//Document explanation
			$sheet->setCellValue('B8', 'TELUS Terminal TRP Review');
			$sheet->setCellValue('B9', 'This file is for TRP review purpose.');
								
			//General Information
			$sheet->setCellValue('B13', 'General Information');
			$sheet->setCellValue('B14', 'Scope Bundle:');
			$sheet->setCellValue('B15', 'Version:');
			$sheet->setCellValue('B16', 'Reviewer:');

				
			$sheet->setCellValue('C14', $subject_description);
			$sheet->setCellValue('C15', $version_name);
			
			//Test Case Count
			$sheet->setCellValue('B18', 'Test Case Count');
			$sheet->setCellValue('B19', 'Total Test Cases:');
			$sheet->setCellValue('B20', 'Not Yet Reviewed:');
			$sheet->setCellValue('B21', 'Modification Required:');
			$sheet->setCellValue('B22', 'Acceptable:');
					
			$sheet->setCellValue('C20', "='Test Cases'!AA5");
			$sheet->setCellValue('C21', "='Test Cases'!AA3");
			$sheet->setCellValue('C22', "='Test Cases'!AA4");
			$sheet->setCellValue('C19', "=SUM(C20:C22)");
							
			//set font
			$spreadsheet->getDefaultStyle()->getFont()
			->setName('Arial')
			->setSize(10);
			
			//set column width
			$sheet->getColumnDimension('B')->setWidth(20);
			$sheet->getColumnDimension('C')->setWidth(15);
			$sheet->getColumnDimension('D')->setWidth(60);
			$sheet->getColumnDimension('E')->setWidth(20);
			$sheet->getColumnDimension('F')->setWidth(20);
			
			//Document explanation
			//header 
			$sheet->getStyle('B8')->getFont()->setSize(18);
			$sheet->getStyle('B8')->getFont()->setBold(true);
			//description
			$sheet->getStyle('B9:B11')->getFont()->setSize(8);
			
			//General Information
			//header
			$sheet->getStyle('B13')->getFont()->setSize(12);
			$sheet->getStyle('B13')->getFont()->setBold(true);
			$sheet->mergeCells('B13:D13');
			$sheet->getStyle('B13:D13')->getFill()->setFillType(Fill::FILL_SOLID);
			$sheet->getStyle('B13:D13')->getFill()->getStartColor()->setRGB('CCCCCC');
			//info
			$sheet->mergeCells('C14:D14');
			$sheet->mergeCells('C15:D15');
			$sheet->mergeCells('C16:D16');
			$sheet->getStyle('C14:C16')->getFont()->getColor()->setRGB("0000ff");
			$sheet->getStyle('C14:C16')->getFont()->setSize(8);
			
			//Test Case Count
			//header
			$sheet->getStyle('B18')->getFont()->setSize(12);
			$sheet->getStyle('B18')->getFont()->setBold(true);
			$sheet->mergeCells('B18:D18');
			$sheet->getStyle('B18:D18')->getFill()->setFillType(Fill::FILL_SOLID);
			$sheet->getStyle('B18:D18')->getFill()->getStartColor()->setRGB('CCCCCC');
			//info
			$sheet->mergeCells('C19:D19');
			$sheet->mergeCells('C20:D20');
			$sheet->mergeCells('C21:D21');
			$sheet->mergeCells('C22:D22');
			$sheet->getStyle('C19')->getFont()->setBold(true);
			$sheet->getStyle('C21')->getFont()->getColor()->setRGB("ff0000");
			$sheet->getStyle('C22')->getFont()->getColor()->setRGB("00cc00");
			$sheet->getStyle('C19:C22')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
			$sheet->getStyle('C19:C22')->getFont()->setSize(8);
			
			//setting border
			//set inner border for all tables
			$styleInnerBlackGridlineArray = [
				'borders' => [
					'allBorders' => [
						'borderStyle' => Border::BORDER_THIN,
						'color' => ['argb' => '000000'],
					],
				],
			];

			//set inner grey border for all tables
			$styleInnerGridlineArray = [
				'borders' => [
					'allBorders' => [
						'borderStyle' => Border::BORDER_THIN,
						'color' => ['argb' => 'CCCCCC'],
					],
				],
			];

			$sheet->getStyle('B14:D16')->applyFromArray($styleInnerGridlineArray);
			$sheet->getStyle('B18:D22')->applyFromArray($styleInnerGridlineArray);

			// Set thin black border outline around column
			$styleThinBlackBorderOutline = [
				'borders' => [
					'outline' => [
						'borderStyle' => Border::BORDER_THIN,
						'color' => ['argb' => '000000'],
					],
				],
			];
			$sheet->getStyle('B13:D16')->applyFromArray($styleThinBlackBorderOutline);
			$sheet->getStyle('B18:D22')->applyFromArray($styleThinBlackBorderOutline);

			// Rename sheet
			$sheet->setTitle('TRP Main');

			//create sheet Test Cases
			$spreadsheet->createSheet(1);
			$spreadsheet->getSheet(1)->setTitle('Test Cases');	
			$spreadsheet->setActiveSheetIndex(1);

			$sheet2 = $spreadsheet->getSheet(1);
			
			//hide gridlines
			$sheet2->setShowGridlines(false);
			$sheet2->setPrintGridlines(false);
			
			//Write header row
			$sheet2->setCellValue('A1', 'Modification Required');
			$sheet2->setCellValue('B1', 'Reviewer\'s Comment');
			$sheet2->setCellValue('C1', 'ID');
			$sheet2->setCellValue('D1', 'Test Case Name');
			$sheet2->setCellValue('E1', 'Test Description');
			$sheet2->setCellValue('F1', 'Preconditions');
			$sheet2->setCellValue('G1', 'Test Procedure');
			$sheet2->setCellValue('H1', 'Expected Results');
			$sheet2->setCellValue('I1', 'Requirement ID');
			$sheet2->setCellValue('J1', 'Program');
			$sheet2->setCellValue('K1', 'Tier');
			$sheet2->setCellValue('L1', 'Device Category');
			$sheet2->setCellValue('M1', 'Brand');
			$sheet2->setCellValue('N1', 'Test Phase');
			$sheet2->setCellValue('O1', 'Multi-Brand Option');
			$sheet2->setCellValue('P1', 'Test Environment');
			$sheet2->setCellValue('Q1', 'Requires Logging');
			$sheet2->setCellValue('R1', 'Core');
			$sheet2->setCellValue('S1', 'V1');
			$sheet2->setCellValue('T1', 'Related Test Case');
			$sheet2->getStyle('A1:T1')->getFont()->setBold(true);
			
			//header wrap text
			$sheet2->getStyle('A1:T1')->getAlignment()->setWrapText(true);
			
			//set background color
			$sheet2->getStyle('A1:T1')->getFill()->setFillType(Fill::FILL_SOLID);
			$sheet2->getStyle('A1:T1')->getFill()->getStartColor()->setRGB('87ceeb');
			//set column width
			$sheet2->getColumnDimension('A')->setWidth(12);
			$sheet2->getColumnDimension('B')->setWidth(30);
			$sheet2->getColumnDimension('C')->setWidth(15);
			$sheet2->getColumnDimension('D')->setWidth(30);
			$sheet2->getColumnDimension('E')->setWidth(30);
			$sheet2->getColumnDimension('F')->setWidth(30);
			$sheet2->getColumnDimension('G')->setWidth(70);
			$sheet2->getColumnDimension('H')->setWidth(70);
			$sheet2->getColumnDimension('I')->setWidth(15);
			$sheet2->getColumnDimension('J')->setWidth(10);
			$sheet2->getColumnDimension('K')->setWidth(12);
			$sheet2->getColumnDimension('L')->setWidth(9);
			$sheet2->getColumnDimension('M')->setWidth(9);
			$sheet2->getColumnDimension('N')->setWidth(8);
			$sheet2->getColumnDimension('O')->setWidth(8);
			$sheet2->getColumnDimension('P')->setWidth(15);
			$sheet2->getColumnDimension('Q')->setWidth(15);
			$sheet2->getColumnDimension('R')->setWidth(8);
			$sheet2->getColumnDimension('S')->setWidth(8);
			$sheet2->getColumnDimension('T')->setWidth(15);
			
			//center text
			$sheet2->getStyle('A1:T1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
			
			//test cases big header
			$sheet2->setCellValue('A2', 'Test Cases');
			$sheet2->getStyle('A2')->getFont()->setSize(18);
			$sheet2->getStyle('A2')->getFont()->setBold(true);
			
			//conditional formatting
			$objConditional2 = new Conditional();
			$objConditional2->setConditionType(Conditional::CONDITION_CONTAINSTEXT);
			$objConditional2->setOperatorType(Conditional::OPERATOR_CONTAINSTEXT);
			$objConditional2->setText('Yes');
			$objConditional2->getStyle()->getFont()->getColor()->setARGB(Color::COLOR_RED);
			$objConditional2->getStyle()->getFont()->setBold(true);
			
			//output test cases
			$nextRowNum = 3;
			
			//loop through each subject area
			foreach($_all_sub_areas AS $_subject_id => $_sub_data) {
				//TRP Area big header
				$sheet2->setCellValue('A'.$nextRowNum, $_sub_data['display_name']);
				$sheet2->getStyle('A'.$nextRowNum)->getFont()->setSize(16);
				$sheet2->getStyle('A'.$nextRowNum)->getFont()->setBold(true);
				
				//set row background color
				//set background color
				$sheet2->getStyle('A'.$nextRowNum.':T'.$nextRowNum)->getFill()->setFillType(Fill::FILL_SOLID);
				$sheet2->getStyle('A'.$nextRowNum.':T'.$nextRowNum)->getFill()->getStartColor()->setRGB('cccccc');
			
				$nextRowNum++;			
				
				get_subject_req_n_header($_subject_id,$_sub_data['display_name'],0,"",0);
			}			
			
			//calcualtions
			//get total 'needs modiciation'
			$sheet2->setCellValue('AA3', '=COUNTIF(A3:A'. ($nextRowNum-1) .',"Yes")');		//Yes
			//total 'acceptable' 
			$sheet2->setCellValue('AA4', '=COUNTIF(A3:A'. ($nextRowNum-1) .',"No")');			//No
			//total blanks
			$sheet2->setCellValue('AA5', '=COUNTBLANK(A3:A'. ($nextRowNum-1) .')');			//empty
			//hide column
			$sheet2->getColumnDimension('AA')->setVisible(false);
			
			//set alignment for all cells
			$sheet2->getStyle('A1:T'. ($nextRowNum-1))->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
			
			//set inner border for all tables
			$styleInnerBlackGridlineArray = [
				'borders' => [
					'allBorders' => [
						'borderStyle' => Border::BORDER_THIN,
						'color' => ['argb' => '000000'],
					],
				],
			];
			
			//apply black gridline to whole table
			$sheet2->getStyle('A1:T'.($nextRowNum-1))->applyFromArray($styleInnerBlackGridlineArray);
			
			//freeze pane
			$sheet2->freezePane('D2');
			
			//lock TRP Main
			$sheet->getProtection()->setPassword('PHPExcel');
			$sheet->getProtection()->setSheet(true); 
			$sheet->getStyle('C16')->getProtection()->setLocked(Protection::PROTECTION_UNPROTECTED);
							
			if (strpos($subject_name,"/") !== false) 
				$subject_name = str_replace('/','_',$subject_name);
				
			$filename = "TELUS_Terminal_Scope_Bundle_".$subject_name."_".$version_name."_";
			if ($version_status == 0)
				$filename = $filename."(draft)_";
			
			$objWriter = IOFactory::createWriter($spreadsheet, 'Xlsx');
			$filename = $filename. date("Y-m-d") ."-(". date("H-i-s").").xlsx";
			
			//SAVING THE FILE TEMPORARILY TO GCP BUCKET
			// Create an in-memory file using php://memory
			$memoryStream = fopen('php://memory', 'r+');

			// Save the spreadsheet to the in-memory file
			$objWriter->save($memoryStream);
			$gcpStorage = new Storage();
			$objectName = 'uploads/temp/' . $filename;
			array_push($objectList, $objectName);
			$gcpStorage->uploadObject($objectName, $memoryStream);
			
		} elseif($folderName == '')
			$filename = 'No test case under this version.';
	}
		
	//clear any buffered output (notices, warnings, etc.) before sending JSON response
	ob_end_clean();
	
	if ($folderName == '') {
		//only output one trp
		echo $objectName;
	} else {
		// In case of Zip
		$filename = "Full_".$version_name."_Terminal_Scope_Bundle_Package_";
		if ($version_status == 0)
			$filename = $filename."(draft)_";
		$filename = $filename. date("Y-m-d") ."-(". date("H-i-s").").zip";

		echo json_encode(["fileNames" => implode("@@", $objectList), "folderName" => $filename]);
	}
}
?>