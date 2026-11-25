<?php
include("configuration.php");
require_once("database/core.php");
require_once("database/database.php");

//start session
Start_Session();

//check if session is active
CheckSession();

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

//Validation Projects->Projects Info->add project btn

//connect to DB
$DB = new mysqli($server, $DBusername, $DBpassword, $DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
/*updateType
1=add new Project
2=update existing project
*/

/*updateResult
0=project already exist (when trying to add project)
1=project added successfully
2=project updated successfully
3=get phase info details
*/
if ($_POST['updateType'] == 1) {
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}
	
	// INPUT VALIDATIONS
	$validationError = false; // To track if any validation fails
	$validationErrorMessage = []; // Array to store error messages

	// Fetch field values
	$valueVendor = $_POST['vendor_id'] ?? '';
	$valueProjectName = trim($_POST['project_name']) ?? '';
	$valueModelName = trim($_POST['model_name']) ?? '';
	$valueModelNumber = trim($_POST['model_number']) ?? '';
	$valueBrand = trim($_POST['brand']) ?? '';
	$valueBrandPrimary = $_POST['brand_primary'] ?? '';
	$valueTier = $_POST['tier_id'] ?? '';
	$valueCategory = $_POST['category_id'] ?? '';
	$valuePhase = $_POST['phase_id'] ?? '';
	$valueProjectPrime = $_POST['projectPrime_id'] ?? '';
	$valueProjectFolder = trim($_POST['project_folder']) ?? '';
	$valueInscopeSub = trim($_POST['inscope_sub']) ?? '';
	$valueInscopeBundle = trim($_POST['inscope_scopeBundle']) ?? '';
	$valueDetails = trim($_POST['details']) ?? '';
	
	//check Vendor
	if (!$valueVendor OR $valueVendor==0) {
		$validationErrorMessage[] = "Vendor selection is required.";
		$validationError = true;
	}
	elseif(!ctype_digit($valueVendor)) {
		$validationErrorMessage[] = 'Invalid Vendor selection. Please select a vendor from the list.';
		$validationError = true;
	}

	// Checking Project Name
	if (!$valueProjectName) {
		$validationErrorMessage[] = "Project Name is required.";
		$validationError = true;
	}
	elseif(!preg_match("/^[a-zA-Z0-9-()' ]+$/", $valueProjectName)) {
		$validationErrorMessage[] = "Invalid Project Name. Only alphabets, spaces, hyphens, brackets, and apostrophes are allowed.";
		$validationError = true;
	}
	
	// Checking Model Name
	if (!$valueModelName) {
		$validationErrorMessage[] = "Model Name is required.";
		$validationError = true;
	}
	elseif(!preg_match("/^[a-zA-Z0-9-()' ]+$/", $valueModelName)) {
		$validationErrorMessage[] = "Invalid Model Name. Only alphabets, spaces, hyphens, and apostrophes are allowed.";
		$validationError = true;
	}
	
	// Checking Model Number
	if (!$valueModelNumber) {
		$validationErrorMessage[] = "Model Number is required.";
		$validationError = true;
	}
	elseif(!preg_match("/^[a-zA-Z0-9-()' ]+$/", $valueModelNumber)) {
		$validationErrorMessage[] = "Invalid Model Number. Only alphabets, spaces, hyphens, and apostrophes are allowed.";
		$validationError = true;
	}
	
	//check Brand
	if (!$valueBrand OR $valueBrand==',') {
		$validationErrorMessage[] = "Brand selection is required.";
		$validationError = true;
	}
	elseif(!ctype_digit(str_replace(",","",$valueBrand) )) {
		$validationErrorMessage[] = 'Invalid Brand selection. Please select one or more brands from the list.';
		$validationError = true;
	}
	
	//check Brand Primary
	if($valueBrandPrimary AND !ctype_digit($valueBrandPrimary)) {
		$validationErrorMessage[] = 'Invalid Primary Brand selection. Please select a brand from the list.';
		$validationError = true;
	}
	
	//check Tier
	if (!$valueTier OR $valueTier==0) {
		$validationErrorMessage[] = "Tier selection is required.";
		$validationError = true;
	}
	elseif(!ctype_digit($valueTier)) {
		$validationErrorMessage[] = 'Invalid Tier selection. Please select a tier from the list.';
		$validationError = true;
	}
	
	//check Category
	if (!$valueCategory OR $valueCategory==0) {
		$validationErrorMessage[] = "Category selection is required.";
		$validationError = true;
	}
	elseif(!ctype_digit($valueCategory)) {
		$validationErrorMessage[] = 'Invalid Category selection. Please select a category from the list.';
		$validationError = true;
	}
	
	//check Phase
	if (!$valuePhase OR $valuePhase==0) {
		$validationErrorMessage[] = "Phase selection is required.";
		$validationError = true;
	}
	elseif(!ctype_digit($valuePhase)) {
		$validationErrorMessage[] = 'Invalid Phase selection. Please select a phase from the list.';
		$validationError = true;
	}
	
	//check Project Prime
	if (!$valueProjectPrime OR $valueProjectPrime==0) {
		$validationErrorMessage[] = "Device Lead selection is required.";
		$validationError = true;
	}
	elseif(!ctype_digit($valueProjectPrime)) {
		$validationErrorMessage[] = 'Invalid Device Lead selection. Please select a Device Lead from the list.';
		$validationError = true;
	}
	
	// Checking Project Folder
	if($valueProjectFolder AND !preg_match("/^(?!.*<script>).*$/i", $valueProjectFolder)) {
		$validationErrorMessage[] = "Invalid project folder path.";
		$validationError = true;
	}
	
	//check Inscope Sub
	if($valueInscopeSub AND $valueInscopeSub!=',' AND !(ctype_digit(str_replace(",","",$valueInscopeSub) ))) {
		$validationErrorMessage[] = 'Invalid Test Area selection. Please select test areas from the list.';
		$validationError = true;
	}
	
	//check Inscope Bundle
	if($valueInscopeBundle AND $valueInscopeBundle!=',' AND !(ctype_digit(str_replace(",","",$valueInscopeBundle) )) ) {
		$validationErrorMessage[] = 'Invalid Scope Bundle selection. Please select scope bundles from the list.';
		$validationError = true;
	}
	
	//check Details
	if($valueDetails && preg_match('/<script.*?>/i', $valueDetails)) {
		$validationErrorMessage[] = 'Invalid details. Please use only letters, numbers, spaces, and common punctuation.';
		$validationError = true;
	}
	
	if($validationError) {
		$errorListHtml = array_map(function ($error) {
			return "<li>" . htmlspecialchars($error) . "</li>";
		}, $validationErrorMessage);
		
		echo "<p>Invalid Parameters</p> <ul style='text-align:left;'>" . implode("", $errorListHtml) ."</ul>";
		exit();
	}

	//brand array
	$brandArr = explode(',', substr($_POST['brand'], 1, -1));
	$alreadyExistBrand = '';

	foreach ($brandArr as $brand) {
		//check if this project already exist in database
		$sqlSELECT = "
		SELECT project.project_id, brand.display_name AS brandName
		FROM " . $project_table . " AS project
		LEFT JOIN " . $brand_table . " AS brand ON brand.brand_id = project.brand_id
		WHERE project.project_name = ?
		AND project.vendor_id = ?
		AND project.brand_id = ?";

		$queryParams = [
			str_replace("-", "&#150;", check_magic_quote_real_escape_string($_POST['project_name'])),
			(int)$_POST['vendor_id'],
			(int)$brand
		];

		$queryParamsType = "sii"; // "s" for string, "i" for integer (vendor_id and brand_id)

		$result = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);

		$count = $result->getAffectedRows();

		if ($count > 0) {
			$row = $result->findOne();
			$alreadyExistBrand = $alreadyExistBrand . $row['brandName'] . ", ";
		}
	}

	if ($alreadyExistBrand != '') {
		echo "This project already exist in the database for brand(s): " . substr($alreadyExistBrand, 0, -2); //project already exist
	} else {
		//array to store all created projects' project_id
		$project_id_arrs = array();

		//create project for each selected brand
		foreach ($brandArr as $brand) {
			$sqlSELECT = "
				INSERT INTO {$project_table} 
				(
					project_name, 
					vendor_id, 
					creator_id, 
					model_name, 
					model_number, 
					oem_codename, 
					project_type_id, 
					modified_by, 
					details, 
					realization_tier_id, 
					device_category_id, 
					date_added, 
					date_modified, 
					is_enabled, 
					owner_id, 
					status, 
					last_modified_by, 
					project_prime_id, 
					brand_id, 
					project_folder, 
					phase_id, 
					inscope_subject
				)
				VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

			$queryParams = [
				str_replace("-", "&#150;", check_magic_quote_real_escape_string($_POST['project_name'])), 	// Project Name
				(int)$_POST['vendor_id'], 																																																// Vendor ID
				(int)$current_user_id, 																																																		// Creator ID
				check_magic_quote_real_escape_string($_POST['model_name']), 																													// Model Name
				check_magic_quote_real_escape_string($_POST['model_number']), 																												// Model Number
				check_magic_quote_real_escape_string($_POST['project_name']), 																												// OEM Codename
				1, 																																																												// Project Type ID
				'Project Created by ' . $current_user_id . ' on ' . date("Y-m-d H:i:s"), 																					// Modified By
				check_magic_quote_real_escape_string($_POST['details']), 																														// Details
				(int)$_POST['tier_id'], 																																																	// Realization Tier ID
				(int)$_POST['category_id'], 																																															// Device Category ID
				date("Y-m-d H:i:s"), 																																															// Date Added
				date("Y-m-d H:i:s"), 																																															// Date Modified
				1, 																																																												// Is Enabled
				(int)$current_user_id, 																																																		// Owner ID
				1, 																																																												// Status
				(int)$current_user_id, 																																																		// Last Modified By
				(int)$_POST['projectPrime_id'], 																																													// Project Prime ID
				(int)$brand, 																																																							// Brand ID
				check_magic_quote_real_escape_string($_POST['project_folder']), 																											// Project Folder
				(int)$_POST['phase_id'] 																																																	// Phase ID
			];

			// Process inscope_subject based on selected brand and scope bundle
			$inscopeSub = ","; // Default value
			if ($brand == $_POST['brand_primary']) {
				$subArr = explode(",", substr($_POST['inscope_sub'], 1, -1));
				foreach ($subArr as $sub) {
					$sqlSELECT_TC = "
						SELECT COUNT(test_case_id) AS tc_count 
						FROM " . $test_case_table . " 
						WHERE tier >= ? 
						AND inscope_brands LIKE CONCAT('%,', ?, ',%')
						AND inscope_device_category LIKE CONCAT('%,', ?, ',%')
						AND tcg_subject = ?";

					$queryParamsTC = [(int)$_POST['tier_id'], (int)$brand, (int)$_POST['category_id'], $sub];
					$queryParamsTypeTC = "iiis"; // Integer for tier_id, category_id, and string for tcg_subject

					$result2 = $DB_SECURE->query($sqlSELECT_TC, $queryParamsTC, $queryParamsTypeTC);
					$row2 = $result2->findOne();

					if ($row2['tc_count'] > 0) {
						$inscopeSub .= $sub . ",";
					}
				}

				// Process selected scope bundles and add to inscope_subject
				$sbArr = explode(",", substr($_POST['inscope_scopeBundle'], 1, -1));
				foreach ($sbArr as $sb_id) {
					$inscopeSub .= "sb." . $sb_id . ",";
				}
			}

			$queryParams[] = $inscopeSub; // Add the final inscope_sub value to the parameters

			$queryParamsType = "siisssissiissiiiiiisis"; // Adjusted parameter types for the insertion query

			if (!$DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType)) {
				die('Error: ' . $DB_SECURE->getError());
			} else {
				//get the last inserted id
				$_last_inserted_id = $DB_SECURE->getLastInsertId();
				$project_id_arrs[] = $_last_inserted_id;

				//get project id, phase id from database and create phase version control
				$sqlSELECT = "SELECT project_id, phase_id, inscope_subject, project_name FROM {$project_table} WHERE project_id = ?";
				$queryParams = [(int)$_last_inserted_id];
				$queryParamsType = "i";

				$result = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
				$row = $result->findOne();

				//if this is primary brand, save project id
				if ($brand == $_POST['brand_primary']) {
					$primary_brand_project_id = $row['project_id'];
				} else {
					#if this is secondary brand, let's remove the project details
					$updateSQL = "UPDATE {$project_table} SET details = ? WHERE project_id = ?";
					$queryParams = ['', (int)$row['project_id']];
					$queryParamsType = 'si';

					$DB_SECURE->query($updateSQL, $queryParams, $queryParamsType);
				}

				//log changes - added project
				$sqlLogInsert = "
					INSERT INTO {$changes_log_table} 
					(table_name, project_id, phase, user, transaction_type, details, date)
					VALUES (?, ?, ?, ?, ?, ?, ?)";

				$queryParams = [
					$project_table,                           		// table_name
					(int)$row['project_id'],                      // project_id
					2,                                        		// phase
					(int)$current_user_id,                        // user
					1,                                        		// transaction_type
					'Created project ' . $row['project_name'],		// details
					date("Y-m-d H:i:s")                   // date
				];

				$queryParamsType = "siiiiss"; // Parameter types for the log insert query

				$DB_SECURE->query($sqlLogInsert, $queryParams, $queryParamsType);

				//get newest version id
				$sqlSelect = "
					SELECT version_id 
					FROM {$version_table} 
					ORDER BY version_id DESC";

				$queryParams = []; // No parameters required for this query
				$queryParamsType = ""; // No parameter types needed

				$result2 = $DB_SECURE->query($sqlSelect, $queryParams, $queryParamsType);
				$row2 = $result2->findOne();

				$updateSQL = "
					INSERT INTO " . $version_control_table . " 
					(project_id, phase_id, version_id, date) 
					VALUES (?, ?, ?, ?)";

				$queryParams = [
					(int)$row['project_id'],     	// project_id
					(int)$row['phase_id'],       	// phase_id
					(int)$row2['version_id'],    	// version_id
					date("Y-m-d H:i:s") 	// date
				];

				$queryParamsType = "iiis"; // Parameter types for the version control insert query

				if (!$DB_SECURE->query($updateSQL, $queryParams, $queryParamsType)) {
					die('Error: SQL ERROR ' . $DB_SECURE->getError());
				} else {
					//log changes - added version control
					//get display name for the log description
					$sqlSELECT = "
						SELECT display_name AS phase_name
						FROM {$phase_table} 
						WHERE phase_id = ?";

					$queryParams = [(int)$row['phase_id']];
					$queryParamsType = "i"; // Parameter types for the phase name query

					$result3 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
					$row3 = $result3->findOne();

					// Log changes - added version control
					$updateSQL = "
						INSERT INTO {$changes_log_table}
						(table_name, project_id, phase, user, transaction_type, details, date) 
						VALUES (?, ?, ?, ?, ?, ?, ?)";

					$logParams = [
						$version_control_table,               									// table_name
						(int)$row['project_id'],                   							// project_id
						(int)$row['phase_id'],                     							// phase
						(int)$current_user_id,                     							// user
						1,                                    									// transaction_type
						"Created version control for " . $row3['phase_name'], 	// details
						date("Y-m-d H:i:s")                   					// date
					];

					$logParamsType = "siiiiss"; // Parameter types for the log insert query

					if (!$DB_SECURE->query($updateSQL, $logParams, $logParamsType)) {
						die('Error: SQL ERROR ' . $DB_SECURE->getError());
					}


					//create Lab assignment

					// Get phase tester assignment
					$sqlSELECT = "
						SELECT ut.user_type_id
						FROM {$user_type_table} AS ut
						LEFT JOIN " . $phase_table . " AS ph 
						ON ut.tester_type LIKE CONCAT('%,', ph.lab_assignment, ',%')
						WHERE ph.phase_id = ?
						ORDER BY ut.user_type_id";

					$queryParams = [(int)$row['phase_id']];
					$queryParamsType = "i"; // Parameter types for the phase tester assignment query

					$result2 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
					$row2 = $result2->findOne();

					//$subArr = explode(",",substr($_POST['inscope_sub'],1,-1));
					$subArr = array_filter(explode(",", $row['inscope_subject']));
					$labAssign = ",";
					foreach ($subArr as $sub) {
						$labAssign = $labAssign . $sub . "-" . $row2['user_type_id'] . ",";
					}
					//if we have inscope scope bundle
					if (isset($row['inscope_scopeBundle'])) {
						$sbArr = array_filter(explode(",", $row['inscope_scopeBundle']));
						foreach ($sbArr as $sb) {
							$labAssign = $labAssign . 'sb.' . $sb . "-" . $row2['user_type_id'] . ",";
						}
					}

					$updateSQL = "
						INSERT INTO {$lab_assignment_table} 
						(project_id, phase_id, lab_assignment, last_modified, scope_override)
						VALUES (?, ?, ?, ?, ?)";

					$queryParams = [
						(int)$row['project_id'],  		// project_id
						(int)$row['phase_id'],    		// phase_id
						$labAssign,          					// lab_assignment
						date("Y-m-d H:i:s"), 	// last_modified
						','                  					// scope_override
					];
					$queryParamsType = "iisss"; // Parameter types for the lab assignment insert query

					if (!$DB_SECURE->query($updateSQL, $queryParams, $queryParamsType)) {
							die('Error: SQL ERROR ' . $DB_SECURE->getError());
					} else {
						$updateSuccess = true;

						//log changes - added lab assignment
						//get display name for the log description
						$selectSQL = "
							SELECT display_name AS phase_name 
							FROM {$phase_table} 
							WHERE phase_id = ?";

						$selectParams = [(int)$row['phase_id']]; // phase_id
						$selectParamsType = "i"; // Parameter types for the phase name query

						$result3 = $DB_SECURE->query($selectSQL, $selectParams, $selectParamsType);
						$row3 = $result3->findOne();

						$insertSQL = "
							INSERT INTO {$changes_log_table}
							(table_name, project_id, phase, user, transaction_type, details, date)
							VALUES (?, ?, ?, ?, ?, ?, ?)";

						$insertParams = [
							$lab_assignment_table,               									// table_name
							(int)$row['project_id'],                  						// project_id
							(int)$row['phase_id'],                    						// phase
							(int)$current_user_id,                    						// user
							1,                                   									// transaction_type
							"Created lab assignment for " . $row3['phase_name'], 	// details
							date("Y-m-d H:i:s")                  					// date
						];
						$insertParamsType = "siiiiss"; // Parameter types for the log insert query

						$DB_SECURE->query($insertSQL, $insertParams, $insertParamsType);
					}
				}
			}
		}

		//check if this is primary brand, if not, then create MB relation on 'mb_relation' table
		//check if this is MB project by checking the number of brands selected
		if (count($brandArr) > 1) {
			//loop through all projects ids
			foreach ($project_id_arrs as $_pid) {
				//is this primary project?
				if ($_pid != $primary_brand_project_id) {

					// Create MB relation
					$insertSQL = "
						INSERT INTO " . $mb_relation_table . " 
						(project_id, primary_project_id, mb_active) 
						VALUES (?, ?, ?)";

					$insertParams = [
						(int)$_pid,                				// project_id
						(int)$primary_brand_project_id, 	// primary_project_id
						1                      						// mb_active (set to 1 for active)
					];
					$insertParamsType = "iii"; // Parameter types for the MB relation insert query

					if (!$DB_SECURE->query($insertSQL, $insertParams, $insertParamsType)) {
						die('Unable to add Multibrand Relation. Error: <br>' . $insertSQL);
					}
				}
			}
		}

		if ($updateSuccess) {
			echo "updateResult_1";	//projects added sucessfully
		}
	}
} else if ($_POST['updateType'] == 2) {
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}
	
	// INPUT VALIDATIONS
	$validationError = false; // To track if any validation fails
	$validationErrorMessage = []; // Array to store error messages

	// Fetch field values
	$valueProjectPrime = $_POST['projectPrime_id'] ?? '';
	$valueProjectFolder = trim($_POST['project_folder']) ?? '';
	$valueInscopeSub = trim($_POST['inscope_sub']) ?? '';
	$valueInscopeBundle = trim($_POST['inscope_scopeBundle']) ?? '';
	$valueDetails = trim($_POST['details']) ?? '';
	$valuePhase = $_POST['phase_id'] ?? '';
	$valueStatus = $_POST['status'] ?? '';
	$valueIsEnabled = $_POST['is_enabled'] ?? '';
	$valueVersion = $_POST['version'] ?? '';
	$valueSW = trim($_POST['sw']) ?? '';
	$valueHW = trim($_POST['hw']) ?? '';
	
	//check Project Prime
	if (!$valueProjectPrime OR $valueProjectPrime==0) {
		$validationErrorMessage[] = "Device Lead selection is required.";
		$validationError = true;
	}
	elseif(!ctype_digit($valueProjectPrime)) {
		$validationErrorMessage[] = 'Invalid Device Lead selection. Please select a Device Lead from the list.';
		$validationError = true;
	}
	
	// Checking Project Folder
	if($valueProjectFolder AND !preg_match("/^(?!.*<script>).*$/i", $valueProjectFolder)) {
		$validationErrorMessage[] = "Invalid project folder path.";
		$validationError = true;
	}
	
	//check Inscope Sub
	if($valueInscopeSub AND $valueInscopeSub!=',' AND !(ctype_digit(str_replace(",","",$valueInscopeSub) ))) {
		$validationErrorMessage[] = 'Invalid Test Area selection. Please select test areas from the list.';
		$validationError = true;
	}
	
	//check Inscope Bundle
	if($valueInscopeBundle AND $valueInscopeBundle!=',' AND !(ctype_digit(str_replace(",","",$valueInscopeBundle) )) ) {
		$validationErrorMessage[] = 'Invalid Scope Bundle selection. Please select scope bundles from the list.';
		$validationError = true;
	}
	
	//check details
	if($valueDetails && preg_match('/<script.*?>/i', $valueDetails)) {
		$validationErrorMessage[] = 'Invalid details. Please use only letters, numbers, spaces, and common punctuation.';
		$validationError = true;
	}
	
	//check Phase
	if (!$valuePhase OR $valuePhase==0) {
		$validationErrorMessage[] = "Phase selection is required.";
		$validationError = true;
	}
	elseif(!ctype_digit($valuePhase)) {
		$validationErrorMessage[] = 'Invalid Phase selection. Please select a phase from the list.';
		$validationError = true;
	}
	
	//check Status
	if (!$valueStatus) {
		$validationErrorMessage[] = "Something wrong with the data.  Please refresh the page and try again1.";
		$validationError = true;
	}
	elseif($valueStatus != 0 AND $valueStatus != 1) {
		$validationErrorMessage[] = 'Something wrong with the data.  Please refresh the page and try again.2';
		$validationError = true;
	}
	
	//check is enabled
	if ($valueIsEnabled == '') {
		$validationErrorMessage[] = "Something wrong with the data.  Please refresh the page and try again.3";
		$validationError = true;
	}
	elseif($valueIsEnabled != 0 AND $valueIsEnabled != 1) {
		$validationErrorMessage[] = 'Something wrong with the data.  Please refresh the page and try again.4';
		$validationError = true;
	}
	
	//check Version
	if (!$valueVersion OR $valueVersion==0) {
		$validationErrorMessage[] = "TRP Version selection is required.";
		$validationError = true;
	}
	elseif(!ctype_digit($valueVersion)) {
		$validationErrorMessage[] = 'Invalid TRP Version selection. Please select a TRP Version from the list.';
		$validationError = true;
	}
	
	// Checking SW
	if($valueSW AND !preg_match("/^(?!.*<script>).*$/i", $valueSW)) {
		$validationErrorMessage[] = "Invalid SW.";
		$validationError = true;
	}
	
	// Checking HW
	if($valueHW AND !preg_match("/^(?!.*<script>).*$/i", $valueHW)) {
		$validationErrorMessage[] = "Invalid HW.";
		$validationError = true;
	}
	
	if($validationError) {
		$errorListHtml = array_map(function ($error) {
			return "<li>" . htmlspecialchars($error) . "</li>";
		}, $validationErrorMessage);
		
		echo "<p>Invalid Parameters</p> <ul style='text-align:left;'>" . implode("", $errorListHtml) ."</ul>";
		exit();
	}	
	
	//get previous values
	$sqlSELECT = "
    SELECT project_prime_id, project_folder, inscope_subject, details, phase_id, date_modified, status, is_enabled
    FROM {$project_table}
    WHERE project_id = ?
	";

	$selectParams = [(int)$_POST['project_id']]; // project_id
	$selectParamsType = "i"; // Parameter type for project_id (integer)

	$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
	$row = $result->findOne();

	$prev_val = "";
	$new_val = "";
	$updated_items = "";
	$logDetails = "";


	$prev_val_arr = [];
	$new_val_arr = [];


	//compare current and new values for updates
	//project prime
	if ($row['project_prime_id'] != $_POST['projectPrime_id']) {
		$prev_val = $prev_val . "project_prime_id=" . $row['project_prime_id'] . ",";
		$prev_val_arr['project_prime_id'] = $row['project_prime_id'];
		$new_val = $new_val . "project_prime_id=" . $_POST['projectPrime_id'] . ",";
		$new_val_arr['project_prime_id'] = $_POST['projectPrime_id'];
		$updated_items = $updated_items . "Device Lead,";

		//get prev device lead name
		$sqlSELECT = "
			SELECT display_name
			FROM {$user_table}
			WHERE user_id = ?
		";

		$selectParams = [(int)$row['project_prime_id']]; // user_id
		$selectParamsType = "i"; // Parameter type for user_id (integer)

		$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
		$row2 = $result2->findOne();

		$logDetails = $logDetails . " Device Lead: " . $row2['display_name'] . " => ";

		//get new device lead name
		$sqlSELECT = "
			SELECT display_name
			FROM {$user_table}
			WHERE user_id = ?
		";

		$selectParams = [(int)$_POST['projectPrime_id']]; // user_id
		$selectParamsType = "i"; // Parameter type for user_id (integer)

		$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
		$row2 = $result2->findOne();

		$logDetails = $logDetails . $row2['display_name'] . ",";
	}
	//project folder
	if ($DB->real_escape_string($row['project_folder']) != check_magic_quote_real_escape_string($_POST['project_folder'])) {
		$prev_val = $prev_val . "project_folder='" . $DB->real_escape_string($row['project_folder']) . "',";
		$prev_val_arr['project_folder'] = $DB->real_escape_string($row['project_folder']);
		$new_val = $new_val . "project_folder='" . check_magic_quote_real_escape_string($_POST['project_folder']) . "',";
		$new_val_arr['project_folder'] = check_magic_quote_real_escape_string($_POST['project_folder']);
		$updated_items = $updated_items . "Project Folder,";

		$logDetails = $logDetails . " Project Folder: " . $DB->real_escape_string($row['project_folder']) . " => ";
		$logDetails = $logDetails . check_magic_quote_real_escape_string($_POST['project_folder']) . ",";
	}
	//inscope_subject

	//selected scope bundle using abbrev "sb-"
	$sbArr = explode(",", substr($_POST['inscope_scopeBundle'], 1, -1));
	$inscope_scopeBundle = '';
	foreach ($sbArr as $sb_id) {
		$inscope_scopeBundle = $inscope_scopeBundle . "sb." . $sb_id . ",";
	}

	if ($row['inscope_subject'] != $_POST['inscope_sub'] . $inscope_scopeBundle) {
		$prev_val = $prev_val . "inscope_subject='" . $row['inscope_subject'] . "',";
		$prev_val_arr['inscope_subject'] = $row['inscope_subject'];
		$new_val = $new_val . "inscope_subject='" . $_POST['inscope_sub'] . $inscope_scopeBundle . "',";
		$new_val_arr['inscope_subject'] = $_POST['inscope_sub'] . $inscope_scopeBundle;
		$updated_items = $updated_items . "Test Areas & Scope Bundles,";

		//get inscope subjects
		$sqlSELECT = "
			SELECT display_name, tcg_subject_id
			FROM {$tcg_subject_table}
			WHERE ? LIKE CONCAT('%,', tcg_subject_id, ',%')
		";

		$selectParams = [$row['inscope_subject'] . $_POST['inscope_sub']]; // Combined string to be matched
		$selectParamsType = "s"; // Parameter type for the string

		$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

		$oldVal = '';
		$newVal = '';
		$addedSub = ',';
		while ($row2 = $result2->findOne()) {
			$currentSub = "," . $row2['tcg_subject_id'] . ",";
			$oldPass = false;
			//old val
			if (strpos($row['inscope_subject'], $currentSub) !== false) {
				$oldVal = $oldVal . $row2['display_name'] . ",";
				$oldPass = true;
			}

			//new val
			if (strpos($_POST['inscope_sub'], $currentSub) !== false) {
				$newVal = $newVal . $row2['display_name'] . ",";

				//if added new subject, then add it onto the list for lab assigment update usage.
				if ($oldPass) {
					$addedSub = $addedSub . $row2['tcg_subject_id'] . ",";
				}
			}
		}

		//get scope bundles
		$sqlSELECT = "
			SELECT display_name, scope_bundle_id
			FROM trpms_scope_bundle
			WHERE ? LIKE CONCAT('%,sb.',scope_bundle_id,',%')
		";

		$selectParams = [$row['inscope_subject'] . $inscope_scopeBundle]; // Combined string to be matched
		$selectParamsType = "s"; // Parameter type for the string

		$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

		while ($row2 = $result2->findOne()) {
			$currentSub = "sb." . $row2['scope_bundle_id'] . ",";
			$oldPass = false;
			//old val
			if (strpos($row['inscope_subject'], $currentSub) !== false) {
				$oldVal = $oldVal . $row2['display_name'] . ",";
				$oldPass = true;
			}

			//new val
			if (strpos($inscope_scopeBundle, $currentSub) !== false) {
				$newVal = $newVal . $row2['display_name'] . ",";

				//if added new subject, then add it onto the list for lab assigment update usage.
				if ($oldPass) {
					$addedSub = $addedSub . 'sb.' . $row2['scope_bundle_id'] . ",";
				}
			}
		}


		$logDetails = $logDetails . " Test Area & Scope Bundle: " . $oldVal . " => " . $newVal . ",";
	}
	//details
	if ($DB->real_escape_string($row['details']) != check_magic_quote_real_escape_string($_POST['details'])) {
		$prev_val = $prev_val . "details='" . $DB->real_escape_string($row['details']) . "',";
		$prev_val_arr['details'] = $DB->real_escape_string($row['details']);
		$new_val = $new_val . "details='" . check_magic_quote_real_escape_string($_POST['details']) . "',";
		$new_val_arr['details'] = check_magic_quote_real_escape_string($_POST['details']);
		$updated_items = $updated_items . "Details,";

		$logDetails = $logDetails . " Details: " . $DB->real_escape_string($row['details']) . " => ";
		$logDetails = $logDetails . check_magic_quote_real_escape_string($_POST['details']) . ",";
	}
	//phase
	if ($row['phase_id'] != $_POST['phase_id']) {
		$prev_val = $prev_val . "phase_id=" . $row['phase_id'] . ",";
		$prev_val_arr['phase_id'] = $row['phase_id'];
		$new_val = $new_val . "phase_id=" . $_POST['phase_id'] . ",";
		$new_val_arr['phase_id'] = $_POST['phase_id'];
		$updated_items = $updated_items . "Phase,";

		//get prev phase name
		$sqlSELECT = "
			SELECT display_name
			FROM {$phase_table}
			WHERE phase_id = ?
		";

		$selectParams = [(int)$row['phase_id']]; // phase_id
		$selectParamsType = "i"; // Parameter type for phase_id (integer)

		$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
		$row2 = $result2->findOne();

		$logDetails = $logDetails . " Phase: " . $row2['display_name'] . " => ";

		//get new phase name
		$sqlSELECT = "
			SELECT display_name
			FROM {$phase_table}
			WHERE phase_id = ?
		";

		$selectParams = [(int)$_POST['phase_id']]; // phase_id
		$selectParamsType = "i"; // Parameter type for phase_id (integer)

		$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
		$row2 = $result2->findOne();

		$logDetails = $logDetails . $row2['display_name'] . ",";
	}
	//status
	if ($row['status'] != $_POST['status']) {
		$prev_val = $prev_val . "status=" . $row['status'] . ",";
		$prev_val_arr['status'] = $row['status'];
		$new_val = $new_val . "status=" . $_POST['status'] . ",";
		$new_val_arr['status'] = $_POST['status'];
		$updated_items = $updated_items . "Status,";
	}
	//is_enabled
	if ($row['is_enabled'] != $_POST['is_enabled']) {
		$prev_val = $prev_val . "is_enabled=" . $row['is_enabled'] . ",";
		$prev_val_arr['is_enabled'] = $row['is_enabled'];
		$new_val = $new_val . "is_enabled=" . $_POST['is_enabled'] . ",";
		$new_val_arr['is_enabled'] = $_POST['is_enabled'];
		$updated_items = $updated_items . "Cancel option,";

		$logDetails = $logDetails . " Cancel option: ";
		if ($row['is_enabled'] == 0)
			$logDetails = $logDetails . "Active => ";
		else
			$logDetails = $logDetails . "Cancelled => ";

		if ($_POST['is_enabled'] == 0)
			$logDetails = $logDetails . "Active,";
		else
			$logDetails = $logDetails . "Cancelled,";
	}

	//if values changed, update DB
	$pass = false;
	$changes = false;
	
	if ($new_val != "") {
		$new_val_arr['date_modified'] = date("Y-m-d H:i:s");
		$new_val_arr['last_modified_by'] = (int)$current_user_id;

		$build_update_result = sql_build_array_secure("UPDATE", $project_table, $new_val_arr);

		// Adding the WHERE clause
		$build_update_result['query'] .=  " WHERE project_id = ?";
		$build_update_result['queryParams'][] = (int)$_POST['project_id'];
		$build_update_result['queryParamsType'] .= "i";

		if (!$DB_SECURE->query($build_update_result['query'], sanitize_input($build_update_result['queryParams']), $build_update_result['queryParamsType'])) {
			die('Error: ' . $DB_SECURE->getError());
		} else {
			$updateSQL = "
				INSERT INTO {$changes_log_table} 
				(table_name, project_id, phase, user, transaction_type, details, previous_values, new_values, date)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
			";

			$updateParams = [
				$project_table, 																																			// table_name
				(int)$_POST['project_id'], 																														// project_id
				(int)$row['phase_id'], 																																// phase
				(int)$current_user_id, 																																// user
				2, 																																										// transaction_type
				'Updated project info items: ' . substr($logDetails, 0, -1), 	// details
				$DB->real_escape_string($prev_val), 																					// previous_values
				$DB->real_escape_string($new_val), 																						// new_values
				date("Y-m-d H:i:s"), 																													// date
			];

			$updateParamsType = "siiiissss"; // Parameter types for the log insert query

			if (!$DB_SECURE->query($updateSQL, $updateParams, $updateParamsType)) {
				die('Error: ' . $DB_SECURE->getError());
			}
		}
		$pass = true;
		$changes = true;
	}

	//if values changed, then check lab assignment
	if ($pass) {
		//check if lab assigment exist, if not, then create
		$sqlSELECT = "
			SELECT project_id, phase_id, lab_assignment
			FROM {$lab_assignment_table}
			WHERE project_id = ? AND phase_id = ?
		";

		$selectParams = [
			(int)$_POST['project_id'], // project_id
			(int)$_POST['phase_id'],   // phase_id
		];

		$selectParamsType = "ii"; // Parameter types: both are integers

		$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

		$count2 = $result2->getAffectedRows();
		if ($count2 < 1) { //create Lab assignment
			//get phase tester assignment
			$sqlSELECT = "
				SELECT ut.user_type_id
				FROM {$user_type_table} AS ut
				LEFT JOIN {$phase_table} AS ph ON ut.tester_type LIKE CONCAT('%,', ph.lab_assignment, ',%')
				WHERE ph.phase_id = ?
				ORDER BY ut.user_type_id
			";

			$selectParams = [(int)$_POST['phase_id']]; // phase_id
			$selectParamsType = "i"; // Parameter type for phase_id (integer)

			$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
			$row2 = $result2->findOne();

			$subArr = explode(",", substr($_POST['inscope_sub'], 1, -1));
			$labAssign = ",";
			foreach ($subArr as $sub) {
				$labAssign = $labAssign . $sub . "-" . $row2['user_type_id'] . ",";
			}
			$sbArr = explode(",", substr($_POST['inscope_scopeBundle'], 1, -1));
			foreach ($sbArr as $sb) {
				$labAssign = $labAssign . 'sb.' . $sb . "-" . $row2['user_type_id'] . ",";
			}

			$updateSQL = "
				INSERT INTO {$lab_assignment_table} 
				(project_id, phase_id, lab_assignment, last_modified, scope_override)
				VALUES (?, ?, ?, ?, ?)
			";

			$updateParams = [
				(int)$_POST['project_id'],  		// project_id
				(int)$_POST['phase_id'],    		// phase_id
				$labAssign,                 		// lab_assignment
				date("Y-m-d H:i:s"),    // date
				','                        		  // another_column (assuming this is a static value for the example)
			];

			$updateParamsType = "iisss"; // Parameter types: integer, integer, string, string, string

			if (!$DB_SECURE->query($updateSQL, $updateParams, $updateParamsType)) {
				die('Error: ' . $DB_SECURE->getError());
			} else {
				//log changes - created lab assignment
				$updateSQL = "
					INSERT INTO {$changes_log_table} 
					(table_name, project_id, phase, user, transaction_type, details, date)
					VALUES (?, ?, ?, ?, ?, ?, ?)
				";

				$updateParams = [
					$lab_assignment_table,              									// table_name
					(int)$_POST['project_id'],          								 	// project_id
					(int)$_POST['phase_id'],            								 	// phase
					(int)$current_user_id,              								 	// user
					1,                                  								 	// transaction_type
					'Created lab assignment. Assigned to default lab.', 	// details
					date("Y-m-d H:i:s")                 					// date
				];

				$updateParamsType = "siiiiss"; // Parameter types for the log insert query


				if (!$DB_SECURE->query($updateSQL, $updateParams, $updateParamsType)) {
					die('Error: ' . $DB_SECURE->getError());
				}
			}
		} else {
			$row3 = $result2->findOne();
			$currentLabAssign = explode(',', $row3['lab_assignment']);
			$newLabAssignment = array();
			//if tcg sub changed, update lab assignment
			if (strpos($updated_items, "Test Areas") !== false or strpos($updated_items, "Phase") !== false) {
				//$row3 = $result2->fetch_assoc();

				//get phase default tester assignment
				$sqlSELECT = "
					SELECT ut.user_type_id
					FROM {$user_type_table} AS ut
					LEFT JOIN {$phase_table} AS ph ON ut.tester_type LIKE CONCAT('%,', ph.lab_assignment, ',%')
					WHERE ph.phase_id = ?
					ORDER BY ut.user_type_id
				";

				$selectParams = [(int)$_POST['phase_id']]; // phase_id
				$selectParamsType = "i"; // Parameter type for phase_id (integer)

				$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
				$row2 = $result2->findOne();

				$subArr = explode(",", substr($_POST['inscope_sub'], 1, -1));
				foreach ($subArr as $sub) {
					//check if subject area is already in currentLab assignment, if so, move it over to newLab Assignment
					$found = false;
					foreach ($currentLabAssign as $subAssign) {
						if (strpos($subAssign, $sub . '-') !== false) {
							array_push($newLabAssignment, $subAssign);
							$found = true;
							break;
						}
					}
					//add new lab assignment if not previously assigned
					if (!$found) {
						array_push($newLabAssignment, $sub . '-' . $row2['user_type_id']);
					}
				}
				$sbArr = explode(",", substr($_POST['inscope_scopeBundle'], 1, -1));
				foreach ($sbArr as $sb) {
					//check if scope bundle is already in currentLab assignment, if so, move it over to newLab Assignment
					$found = false;
					foreach ($currentLabAssign as $sbAssign) {
						if (strpos($sbAssign, 'sb.' . $sb . '-') !== false) {
							array_push($newLabAssignment, $sbAssign);
							$found = true;
							break;
						}
					}
					//add new lab assignment if not previously assigned
					if (!$found) {
						array_push($newLabAssignment, 'sb.' . $sb . '-' . $row2['user_type_id']);
					}
				}

				//update existing lab assignment
				$updateSQL = "
					UPDATE {$lab_assignment_table}
					SET lab_assignment = ?, last_modified = ?
					WHERE project_id = ? AND phase_id = ?
				";

				$updateParams = [
					',' . implode(',', $newLabAssignment) . ',',  // lab_assignment
					date("Y-m-d H:i:s"),                        						// last_modified
					(int)$_POST['project_id'],                   										// project_id
					(int)$_POST['phase_id']                      										// phase_id
				];

				$updateParamsType = "ssii"; // Parameter types: string, string, integer, integer

				if (!$DB_SECURE->query($updateSQL, $updateParams, $updateParamsType)) {
					die('Error: ' . $DB_SECURE->getError());
				} else {
					//log changes - updated lab assignment
					$updateSQL = "
						INSERT INTO {$changes_log_table}
						(table_name, project_id, phase, user, transaction_type, details, previous_values, new_values, date)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
					";

					$updateParams = [
						$lab_assignment_table,                         				// table_name
						(int)$_POST['project_id'],                     				// project_id
						(int)$_POST['phase_id'],                       				// phase
						(int)$current_user_id,                         				// user
						2,                                             				// transaction_type
						'Updated lab assignment.',                     				// details
						implode(',', $currentLabAssign),    // previous_values
						implode(',', $newLabAssignment),    // new_values
						date("Y-m-d H:i:s")                           // date
					];

					$updateParamsType = "siiiissss"; // Parameter types: string, integer, integer, integer, integer, string, string, string, string

					if (! $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType)) {
						die('Error: ' . $DB_SECURE->getError());
					}
				}
			}
		}
	}

	//check version control
	$sqlSELECT = "
		SELECT version_id, sw, hw
		FROM {$version_control_table}
		WHERE project_id = ? AND phase_id = ?
	";

	$selectParams = [
		(int)$_POST['project_id'],  // project_id
		(int)$_POST['phase_id']     // phase_id
	];

	$selectParamsType = "ii"; // Parameter types: integer for project_id and phase_id

	$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

	$checkVer = true;
	//if changes made, check if version control exist for this phase
	if ($pass) {
		$count = $result->getAffectedRows();

		if ($count < 1) {
			//create new version control record in db for this phase
			$updateSQL = "
				INSERT INTO {$version_control_table}
				(project_id, phase_id, version_id, sw, hw, date)
				VALUES (?, ?, ?, ?, ?, ?)
			";

			// Check if user provided sw or hw info
			$sw = ($_POST['sw'] == '') ? 'n/a' : $_POST['sw'];
			$hw = ($_POST['hw'] == '') ? 'n/a' : $_POST['hw'];

			// Prepare the parameters for the query
			$updateParams = [
				(int)$_POST['project_id'],  // project_id
				(int)$_POST['phase_id'],    // phase_id
				(int)$_POST['version'],     // version_id
				check_magic_quote_real_escape_string($sw), // sw
				check_magic_quote_real_escape_string($hw), // hw
				date("Y-m-d H:i:s")        // date
			];

			$updateParamsType = "iiisss"; // Parameter types: integer, integer, integer, string, string, string

			if (!$DB_SECURE->query($updateSQL, $updateParams, $updateParamsType)) {
				die('Error: ' . $DB_SECURE->getError());
			} else {
				$changes = true;	//project updated sucessfully

				//log changes - created version control
				$updateSQL = "
					INSERT INTO {$changes_log_table}
					(table_name, project_id, phase, user, transaction_type, details, date)
					VALUES (?, ?, ?, ?, ?, ?, ?)
				";

				// Prepare the parameters for the query
				$updateParams = [
					$version_control_table,        // table_name
					(int)$_POST['project_id'],     // project_id
					(int)$_POST['phase_id'],       // phase
					(int)$current_user_id,         // user
					1,                             // transaction_type (created)
					'Created version control',    // details
					date("Y-m-d H:i:s")           // date
				];

				$updateParamsType = "siiiiss"; // Parameter types: string, integer, integer, integer, integer, string, string

				if (!$DB_SECURE->query($updateSQL, $updateParams, $updateParamsType)) {
					die('Error: ' . $DB_SECURE->getError());
				}
			}

			//dont need to check for version changes anymore
			$checkVer = false;
		}
	}

	//if version control already exist for this phase, check for changed values
	if ($checkVer) {
		$row = $result->findOne();

		$oldVal = "";
		$oldVal_arr = [];
		$newVal = "";
		$new_val_arr = [];
		$logDetails = "";
		//check if version has changed
		if ($row['version_id'] != $_POST['version']) {
			$oldVal = $oldVal . " version_id=" . $row['version_id'] . ",";
			$oldVal_arr['version_id'] = $row['version_id'];
			$newVal = $newVal . " version_id=" . $_POST['version'] . ",";
			$new_val_arr['version_id'] = $_POST['version'];

			//get version names
			$sqlSELECT = "
				SELECT display_name
				FROM {$version_table}
				WHERE version_id = ?
			";

			// Prepare the parameters for the query
			$selectParams = [(int)$row['version_id']];  // version_id
			$selectParamsType = "i";  // Parameter type for integer

			// Execute the query
			$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

			// Fetch the result
			$row2 = $result2->findOne();

			$logDetails = $logDetails . " Version: " . $row2['display_name'] . " => ";

			$sqlSELECT = "
				SELECT display_name
				FROM {$version_table}
				WHERE version_id = ?
			";

			// Prepare the parameters for the query
			$selectParams = [(int)$_POST['version']];  // version_id from POST data
			$selectParamsType = "i";  // Parameter type for integer

			// Execute the query
			$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

			// Fetch the result
			$row2 = $result2->findOne();

			$logDetails = $logDetails . $row2['display_name'] . ",";
		}
		//check if sw has changed
		if ($row['sw'] != $_POST['sw']) {
			$oldVal = $oldVal . " sw='" . (empty($row['sw'])?'':$DB->real_escape_string($row['sw'])) . "',";
			$oldVal_arr['sw'] = (empty($row['sw'])?'':$DB->real_escape_string($row['sw']));
			$newVal = $newVal . " sw='" . check_magic_quote_real_escape_string($_POST['sw']) . "',";
			$new_val_arr['sw'] = check_magic_quote_real_escape_string($_POST['sw']);

			$logDetails = $logDetails . " sw: " . $row['sw'] . " => " . $_POST['sw'] . ",";
		}
		//check if hw has changed
		if ($row['hw'] != $_POST['hw']) {
			$oldVal = $oldVal . " hw='" . (empty($row['hw'])?'':$DB->real_escape_string($row['hw'])) . "',";
			$oldVal_arr['hw'] = (empty($row['hw'])?'':$DB->real_escape_string($row['hw']));
			$newVal = $newVal . " hw='" . check_magic_quote_real_escape_string($_POST['hw']) . "',";
			$new_val_arr['hw'] = check_magic_quote_real_escape_string($_POST['hw']);

			$logDetails = $logDetails . " hw: " . $row['hw'] . " => " . $_POST['hw'] . ",";
		}
		//check if version_id has changed
		if ($row['version_id'] != $_POST['version']) {
			$oldVal = $oldVal . " version_id=" . $row['version_id'] . ",";
			$oldVal_arr['version_id'] = $row['version_id'];
			$newVal = $newVal . " version_id=" . $_POST['version'] . ",";
			$new_val_arr['version_id'] = $_POST['version'];

			$logDetails = $logDetails . " version_id: " . $row['version_id'] . " => " . $_POST['version'] . ",";
		}

		if ($newVal != '') {
			$new_val_arr['date'] = date("Y-m-d H:i:s");
			//update version id in existing record
			$build_update_result = sql_build_array_secure("UPDATE", $version_control_table, $new_val_arr);
						
			// Adding the WHERE clause
			$build_update_result['query'] .=  " WHERE project_id = ? AND phase_id = ?";
			$build_update_result['queryParams'][] = (int)$_POST['project_id'];
			$build_update_result['queryParams'][] = (int)$_POST['phase_id'];
			$build_update_result['queryParamsType'] .= "ii";

			if (!$DB_SECURE->query($build_update_result['query'], sanitize_input($build_update_result['queryParams']), $build_update_result['queryParamsType'])) {
				die('Error: ' . $DB_SECURE->getError());
			} else {
				$changes = true;	//project updated sucessfully
				//log changes - updated version control
				$updateSQL = "
					INSERT INTO {$changes_log_table} 
					(table_name, project_id, phase, user, transaction_type, details, previous_values, new_values, date) 
					VALUES (?, ?, ?, ?, 2, ?, ?, ?, ?)
				";

				// Prepare the parameters for the query
				$updateParams = [
					$version_control_table, 
					(int)$_POST['project_id'], 
					(int)$_POST['phase_id'], 
					(int)$current_user_id, 
					'Updated version control. ' . $logDetails, 
					$DB->real_escape_string($oldVal), 
					$DB->real_escape_string($newVal), 
					date("Y-m-d H:i:s")
				];

				// Define the parameter types
				$updateParamsType = "siiissss";  // Parameter types for the log insert query

				if (!$DB_SECURE->query($updateSQL, $updateParams, $updateParamsType)) {
					die('Error: ' . $DB_SECURE->getError());
				}
			}
			$changes = true;
		}
	}

	//return changes result
	if (!$changes) {
		echo "No changes made.";
	} else {
		echo "updateResult_2";	//project updated sucessfully
	}
} else {	//phase change during "project info edit"- update phase info values {updateType:3, project_id: project_id.val(), phase_id: phase.val()}
	$selectSQL = "
    SELECT version_id, sw, hw 
    FROM {$version_control_table} 
    WHERE project_id = ? 
    AND phase_id = ?
	";

	$selectParams = [(int)$_POST['project_id'], (int)$_POST['phase_id']]; // project_id and phase_id
	$selectParamsType = "ii"; // Parameter types for project_id and phase_id (both integers)

	$result = $DB_SECURE->query($selectSQL, $selectParams, $selectParamsType);

	$count = $result->getAffectedRows();

	//if no version control found, then return default value of "latest_trp_version-n/a-n/a"
	if ($count < 1) {
		//get latest trp version
		$selectSQL = "
			SELECT version_id 
			FROM {$version_table} 
			ORDER BY version_id DESC
		";

		$selectParams = []; // No parameters needed for this query
		$selectParamsType = ""; // No parameters to bind

		$result = $DB_SECURE->query($selectSQL, $selectParams, $selectParamsType);
		$row = $result->findOne();

		echo $row['version_id'] . "-n/a-n/a";
	} else {
		$row = $result->findOne();
		if ($row['sw'] == '')
			$sw = 'n/a';
		else
			$sw = $row['sw'];

		if ($row['hw'] == '')
			$hw = 'n/a';
		else
			$hw = $row['hw'];

		echo $row['version_id'] . "-" . $sw . "-" . $hw;
	}
}
