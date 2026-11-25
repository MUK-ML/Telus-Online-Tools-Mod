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

//Validation Projects->Validation Tool

//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

// Lab assignment and scope-override changes are limited to admins and the project's device lead.
$canManageProjectPhase = static function ($projectIdInput, $phaseIdInput) use ($DB_SECURE, $project_table, $version_control_table) {
	$projectId = is_string($projectIdInput) || is_int($projectIdInput)
		? filter_var((string)$projectIdInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
		: false;
	$phaseId = is_string($phaseIdInput) || is_int($phaseIdInput)
		? filter_var((string)$phaseIdInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
		: false;
	if ($projectId === false || $phaseId === false) {
		return false;
	}

	$sql = "SELECT p.project_prime_id
		FROM {$project_table} AS p
		JOIN {$version_control_table} AS vc
			ON vc.project_id = p.project_id AND vc.phase_id = ?
		WHERE p.project_id = ?";
	$result = $DB_SECURE->query($sql, [$phaseId, $projectId], 'ii');
	$project = $result->findOne();
	if (!$project) {
		return false;
	}

	return (int)($_SESSION['user_type'] ?? 0) === 1
		|| (int)$project['project_prime_id'] === (int)($_SESSION['trp_user_id'] ?? 0);
};

if($_POST['update']==1){
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
	}
	elseif (!$canManageProjectPhase($_POST['project_id'] ?? null, $_POST['phase_id'] ?? null)) {
		http_response_code(403);
		exit('You are not authorized to change lab assignments for this project.');
	}
	else {

		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages

		// Fetch field values
		$valueAssignList = $_POST['assignList'] ?? '';
		
		//ensure test area is numeric value, lab assignment is numeric value.
		if (!$valueAssignList) {
			$validationErrorMessage[] = "Something went wrong, please refresh the page and try again.";
			$validationError = true;
		}
		else {
			$assignmentArr = array_filter(explode(",",$valueAssignList));

			foreach($assignmentArr AS $_key => $_assignment) {
				//format: [test_area or scope bundle]-[lab_id]
				$_valArr = explode("-",$_assignment);
				
				//check test area or scope bundle, take out "sb." prefix from scope bundle and we should be left with only digit.
				if (!ctype_digit(str_replace("sb.","",$_valArr[0]))) {
					$validationErrorMessage[] = "Something went wrong, please refresh the page and try again.";
					$validationError = true;
					
					break;
				}
				
				//check lab id
				if (!ctype_digit($_valArr[1])) {
					$validationErrorMessage[] = "Something went wrong, please refresh the page and try again.";
					$validationError = true;
					
					break;
				}				
			}
		}
		
		if($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			
			echo "<p>Invalid Parameters</p> <ul style='text-align:left;'>" . implode("", $errorListHtml) ."</ul>";
			exit();
		}

		//check for existing assignment
		$sqlSELECT = "SELECT lab_assignment 
					  FROM {$lab_assignment_table}
					  WHERE project_id = ? 
					  AND phase_id = ?";

		$queryParams = [
			(int)$_POST['project_id'],
			(int)$_POST['phase_id']
		];

		$queryParamsType = "ii"; // two integers

		$result = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
		$count = $result->getAffectedRows();
		$pass = false;
		//if no existing assignment, create new
		if ($count < 1) {
			$updateSQL = "INSERT INTO {$lab_assignment_table}
						 (project_id, phase_id, lab_assignment, last_modified, scope_override) 
						 VALUES (?, ?, ?, ?, ',')";
						 
			$queryParams = [
				(int)$_POST['project_id'],
				(int)$_POST['phase_id'],
				$_POST['assignList'],
				date("Y-m-d H:i:s")
			];
			
			$queryParamsType = "iiss"; // two integers, two strings
			
			//log changes - added lab assignment
			$updateSQL2 = "INSERT INTO {$changes_log_table}
						  (table_name, project_id, phase, user, transaction_type, details, date) 
						  VALUES (?, ?, ?, ?, ?, ?, ?)";
						  
			$queryParams2 = [
				$lab_assignment_table,
				(int)$_POST['project_id'],
				(int)$_POST['phase_id'],
				(int)$current_user_id,
				1,
				'Created default lab assignment for this phase.',
				date("Y-m-d H:i:s")
			];
			
			$queryParamsType2 = "siiiiss";
			
			$pass = true;
		}
		else {	//update old assignment
			$row = $result->findOne();
			if ($row['lab_assignment'] != $_POST['assignList']) {
				$updateSQL = "UPDATE {$lab_assignment_table} 
							 SET lab_assignment = ?
							 WHERE project_id = ? 
							 AND phase_id = ?";
				
				$queryParams = [
					$_POST['assignList'],
					(int)$_POST['project_id'],
					(int)$_POST['phase_id']
				];
				
				$queryParamsType = "sii"; // string, two integers
				
				//log changes - updated lab assignment
				$updateSQL2 = "INSERT INTO {$changes_log_table}
							  (table_name, project_id, phase, user, transaction_type, details, 
							   previous_values, new_values, date) 
							  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
				
				$queryParams2 = [
					$lab_assignment_table,
					(int)$_POST['project_id'],
					(int)$_POST['phase_id'],
					(int)$current_user_id,
					2,
					'Updated lab assignment for this phase.',
					'lab_assignment=' . $row['lab_assignment'],
					'lab_assignment=' . $_POST['assignList'],
					date("Y-m-d H:i:s")
				];
				
				$queryParamsType2 = "siiiissss"; 
				
				$pass = true;
			}
			else {
				echo "No changes made.";
			}
		}
		
		//if changes is required, run sql update.
		if ($pass) {
			if (!$DB_SECURE->query($updateSQL, $queryParams, $queryParamsType)) {
				$DB_SECURE->getError(); // Log database details without returning them to the client.
				http_response_code(500);
				exit('Unable to update lab assignment. Please contact an administrator.');
			} else {
				echo "Lab assignment updated Successfully.";
				
				//log changes
				if (!$DB_SECURE->query($updateSQL2, $queryParams2, $queryParamsType2)) {
					$DB_SECURE->getError(); // Log database details without returning them to the client.
					http_response_code(500);
					exit('Unable to record the lab assignment change. Please contact an administrator.');
				}
			}
		}
	}
}
elseif($_POST['update']==2){
	
	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
	}
	elseif (!$canManageProjectPhase($_POST['project_id'] ?? null, $_POST['phase_id'] ?? null)) {
		http_response_code(403);
		exit('You are not authorized to change scope overrides for this project.');
	}
	else {
		
		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages

		// Fetch field values
		$valueOverrideList = $_POST['overrideList'] ?? '';
		
		
		//ensure test area is numeric value, lab assignment is numeric value.
		if (!$valueOverrideList) {
			$validationErrorMessage[] = "Something went wrong, please refresh the page and try again.";
			$validationError = true;
		}
		else {
			$overrideArr = array_filter(explode(",",$valueOverrideList));

			foreach($overrideArr AS $_key => $_override_val) {
				//format: [test_area]-[lab_id]
				$_valArr = explode("-",$_override_val);
				
				//check test area, should be only digit.
				if (!ctype_digit($_valArr[0])) {
					$validationErrorMessage[] = "Something went wrong, please refresh the page and try again.";
					$validationError = true;
					
					break;
				}
				
				//check lab id
				if (!ctype_digit($_valArr[1])) {
					$validationErrorMessage[] = "Something went wrong, please refresh the page and try again.";
					$validationError = true;
					
					break;
				}				
			}
		}
		
		if($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			
			echo "<p>Invalid Parameters</p> <ul style='text-align:left;'>" . implode("", $errorListHtml) ."</ul>";
			exit();
		}
		
		//check for existing scope override
		$sqlSELECT = "SELECT scope_override 
					  FROM {$lab_assignment_table}
					  WHERE project_id = ? 
					  AND phase_id = ?";

		$queryParams = [
			(int)$_POST['project_id'],
			(int)$_POST['phase_id']
		];

		$queryParamsType = "ii"; // two integers

		$result = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
		$count = $result->getAffectedRows();
		$pass = false;
		$row = $result->findOne();
		$old_override_list = $row['scope_override'];
		//update old override list
		
		if ($row['scope_override'] != $_POST['overrideList']) {
			$updateSQL = "UPDATE {$lab_assignment_table} 
						 SET scope_override = ?
						 WHERE project_id = ? 
						 AND phase_id = ?";
			
			$queryParams = [
				$_POST['overrideList'],
				(int)$_POST['project_id'],
				(int)$_POST['phase_id']
			];
			
			$queryParamsType = "sii"; // string, two integers
			
			//log changes - updated lab assignment
			$updateSQL2 = "INSERT INTO {$changes_log_table}
						  (table_name, project_id, phase, user, transaction_type, details, 
						   previous_values, new_values, date) 
						  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
			
			$queryParams2 = [
				$lab_assignment_table,
				(int)$_POST['project_id'],
				(int)$_POST['phase_id'],
				(int)$current_user_id,
				2,
				'Updated test scope override selection for this phase.',
				'scope_override=' . $row['scope_override'],
				'scope_override=' . $_POST['overrideList'],
				date("Y-m-d H:i:s")
			];
			
			$queryParamsType2 = "siiiissss"; // string, 3 integers, 5 strings
			
			$pass = true;
		}
		else {
			echo "No changes made.";
		}
		
		//if changes is required, run sql update.
		if ($pass) {
			if (!$DB_SECURE->query($updateSQL, $queryParams, $queryParamsType))
			{
				$DB_SECURE->getError(); // Log database details without returning them to the client.
				http_response_code(500);
				exit('Unable to update scope overrides. Please contact an administrator.');
			}
			else {
				echo "Scope Override updated Successfully.";	//scope updated successfully
				
				//log changes
				if (!$DB_SECURE->query($updateSQL2, $queryParams2, $queryParamsType2))
				{
					$DB_SECURE->getError(); // Log database details without returning them to the client.
					http_response_code(500);
					exit('Unable to record the scope override change. Please contact an administrator.');
				}
			}
			
			//check if there are any new test area changed test scope, if so, then fix it's test scope test cases if already started testing
			#find all test areas changed test scope
			$old_list_arr = array_filter(explode(",",$old_override_list));
			$new_list_arr = array_filter(explode(",",$_POST['overrideList']));
			$delta_list_arr = array();
			$new_override_arr = array();
			
			#find delta in old list
			foreach($old_list_arr AS $_item) {
				if (!in_array($_item,$new_list_arr) AND $_item != '') {
					array_push($delta_list_arr,$_item);
				}
			}
			
			#find delta in new list
			foreach($new_list_arr AS $_item) {
				$itemArr = explode("-",$_item);
				$new_override_arr[$itemArr[0]] = $itemArr[1];
				if (!in_array($_item,$old_list_arr) AND $_item != '') {
					array_push($delta_list_arr,$_item);
				}
			}
			
			//ger project information
			$project_info = array();
			$project_info['project_id'] = $_POST['project_id'];
			$project_info['phase_id'] = $_POST['phase_id'];
			
			#get scope_id 
			$sqlSELECT = "SELECT scope_id 
						  FROM {$phase_table} 
						  WHERE phase_id = ?";

			$queryParams = [
				(int)$project_info['phase_id']
			];

			$queryParamsType = "i";

			$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
			$rowTemp = $resultTemp->findOne();
			$project_info['scope_id'] = $rowTemp['scope_id'];
			
			#get phase trp version
			$sqlSELECT = "SELECT * 
						  FROM {$version_control_table} 
						  WHERE project_id = ? 
						  AND phase_id = ?";

			$queryParams = [
				(int)$_POST['project_id'],
				(int)$_POST['phase_id']
			];

			$queryParamsType = "ii";

			$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
			$rowTemp = $resultTemp->findOne();
			$project_info['trp_version'] = $rowTemp['version_id'];
			
			#get project details
			$sqlSELECT = "SELECT realization_tier_id, device_category_id, brand_id 
						  FROM {$project_table} 
						  WHERE project_id = ?";

			$queryParams = [
				(int)$_POST['project_id']
			];

			$queryParamsType = "i";

			$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
			$rowTemp = $resultTemp->findOne();
			$project_info['tier_id'] = $rowTemp['realization_tier_id'];
			$project_info['device_category_id'] = $rowTemp['device_category_id'];
			$project_info['brand_id'] = $rowTemp['brand_id'];
			
			#get multi-brand project type
			$sqlSELECT = "SELECT * 
				  FROM {$mb_relation_table} 
				  WHERE project_id = ? 
				  AND mb_active = ?";

			$queryParams = [
				(int)$project_info['project_id'],
				1
			];

			$queryParamsType = "ii";

			$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
			$countTemp = $resultTemp->getAffectedRows();
			if ($countTemp > 0) {
				$project_info['multibrand_scope'] = 'secondary';
			} else {
				$project_info['multibrand_scope'] = 'primary';
			}
			
			#check if each test area started testing or not
			foreach($delta_list_arr AS $_item) {
				$_itemArr = explode("-",$_item);
				$subject_id = $_itemArr[0];

				$sqlSELECT = "SELECT * 
							  FROM {$test_result_table} 
							  WHERE project_id = ? 
							  AND phase_id = ? 
							  AND tcg_subject = ?";

				$queryParams = [
					(int)$project_info['project_id'],
					(int)$project_info['phase_id'],
					(int)$_itemArr[0]
				];

				$queryParamsType = "iii";

				$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
				$countTemp = $resultTemp->getAffectedRows();
				
				#if started already, then fix test scope
				if ($countTemp > 0) {
					#remove all existing test result rows that are no longer in the newest scope
					$updateSQL = "DELETE FROM {$test_result_table}
								 WHERE project_id = ? 
								 AND tcg_subject = ? 
								 AND phase_id = ?
								 AND result_type_id IS NULL
								 AND test_case_id NOT IN (
									SELECT test_case_id 
									FROM {$test_case_table}
									WHERE version_control LIKE ?
									AND tcg_subject = ?
									AND tier >= ?
									AND inscope_device_category LIKE ?
									AND inscope_brands LIKE ?";

					// Add multibrand scope condition if needed
					if ($project_info['multibrand_scope'] == 'secondary') {
						$updateSQL .= " AND (multibrand_option = 1 OR multibrand_option = 3)";
					}

					// Add scope condition
					if (isset($new_override_arr[$subject_id])) {
						$updateSQL .= " AND inscope_phases LIKE ?";
						$scopeParam = "%,{$new_override_arr[$subject_id]},%";
					} else {
						$updateSQL .= " AND inscope_phases LIKE ?";
						$scopeParam = "%,{$project_info['scope_id']},%";
					}

					$updateSQL .= ")";

					$queryParams = [
						(int)$project_info['project_id'],
						(int)$subject_id,
						(int)$project_info['phase_id'],
						"%,{$project_info['trp_version']},%",
						(int)$subject_id,
						(int)$project_info['tier_id'],
						"%,{$project_info['device_category_id']},%",
						"%,{$project_info['brand_id']},%",
						$scopeParam
					];

					$queryParamsType = "iiisiisss"; // 3 integers, string, integer, integer, 3 strings

					if (!$DB_SECURE->query($updateSQL, $queryParams, $queryParamsType)) {
						$DB_SECURE->getError(); // Log database details without returning them to the client.
						echo "<br/>Unable to update test cases. Please contact an administrator.";
					}
					
					#add new test cases that is not yet created on test_results table			
					#get all inscope test case id for the new selected scope
					$sqlSELECT = "SELECT test_case_id 
								  FROM {$test_case_table}
								  WHERE version_control LIKE ?
								  AND tcg_subject = ?
								  AND tier >= ?
								  AND inscope_device_category LIKE ?
								  AND inscope_brands LIKE ?";

					// Add multibrand scope condition if needed
					if ($project_info['multibrand_scope'] == 'secondary') {
						$sqlSELECT .= " AND (multibrand_option = 1 OR multibrand_option = 3)";
					}

					// Add scope condition
					if (isset($new_override_arr[$subject_id])) {
						$sqlSELECT .= " AND inscope_phases LIKE ?";
						$scopeParam = "%,{$new_override_arr[$subject_id]},%";
					} else {
						$sqlSELECT .= " AND inscope_phases LIKE ?";
						$scopeParam = "%,{$project_info['scope_id']},%";
					}

					$sqlSELECT .= " AND test_case_id NOT IN (
									SELECT test_case_id 
									FROM {$test_result_table}
									WHERE project_id = ?
									AND tcg_subject = ?
									AND phase_id = ?)";

					$queryParams = [
						"%,{$project_info['trp_version']},%",
						(int)$subject_id,
						(int)$project_info['tier_id'],
						"%,{$project_info['device_category_id']},%",
						"%,{$project_info['brand_id']},%",
						$scopeParam,
						(int)$project_info['project_id'],
						(int)$subject_id,
						(int)$project_info['phase_id']
					];

					$queryParamsType = "siisssiii";

					$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
					$countTemp = $resultTemp->getAffectedRows();
					
					if ($countTemp > 0) {
						$insertSQL = "INSERT INTO {$test_result_table}
									  (project_id, test_case_id, tcg_subject, phase_id, date_created)
									  VALUES (?, ?, ?, ?, ?)";

						while ($rowTemp = $resultTemp->findOne()) {
							$queryParams = [
								(int)$project_info['project_id'],
								(int)$rowTemp['test_case_id'],
								(int)$subject_id,
								(int)$project_info['phase_id'],
								date("Y-m-d H:i:s")
							];

							$queryParamsType = "iiiis"; // 4 integers, 1 string

							if (!$DB_SECURE->query($insertSQL, $queryParams, $queryParamsType)) {
								$DB_SECURE->getError(); // Log database details without returning them to the client.
								echo "<br/>Unable to update test cases. Please contact an administrator.";
							}
						}
					}
					
					#check if there are any fail/undetermined/not complete test cases from previous test phase, if so, make sure those test results are created
					#1) get the previous test phase_id
					$sqlSELECT = "SELECT DISTINCT vc.phase_id, p.phase_order
								  FROM {$version_control_table} AS vc
								  LEFT JOIN {$phase_table} AS p ON p.phase_id = vc.phase_id
								  WHERE vc.project_id = ? 
								  AND vc.phase_id <> ?
								  ORDER BY p.phase_order DESC";

					$queryParams = [
						(int)$project_info['project_id'],
						(int)$project_info['phase_id']
					];

					$queryParamsType = "ii"; // two integers

					$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
					$countTemp = $resultTemp->getAffectedRows();
					if ($countTemp > 0) {
						$rowTemp = $resultTemp->findOne();
						$prev_phase_id = $rowTemp['phase_id'];
						
						#2) get all failed/undetermined/incomplete test results in previous test phase that is still in-scope for current trp version
						$sqlSELECT = "SELECT tc_id.test_case_id 
									  FROM {$test_result_table} AS tr
									  LEFT JOIN {$test_case_table} AS tc ON tc.test_case_id = tr.test_case_id 
									  LEFT JOIN {$test_case_table} AS tc_id ON tc_id.subject_ref_id = tc.subject_ref_id
									  AND tc_id.tcg_subject = tc.tcg_subject 
									  AND tc_id.version_control LIKE ?
									  WHERE tr.project_id = ?
									  AND tr.phase_id = ?
									  AND tr.tcg_subject = ?
									  AND (tr.result_type_id IS NULL OR tr.result_type_id = 2 OR tr.result_type_id = 4)
									  AND tc_id.test_case_id IS NOT NULL
									  AND tc_id.test_case_id NOT IN (
										SELECT test_case_id 
										FROM {$test_result_table}
										WHERE project_id = ?
										AND phase_id = ?
										AND tcg_subject = ?
									  )";

						$queryParams = [
							"%,{$project_info['trp_version']},%",
							(int)$project_info['project_id'],
							(int)$prev_phase_id,
							(int)$subject_id,
							(int)$project_info['project_id'],
							(int)$project_info['phase_id'],
							(int)$subject_id
						];

						$queryParamsType = "siiiiii"; // string, 6 integers

						$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
						$countTemp = $resultTemp->getAffectedRows();
						
						#3)add the failed/undetermined/incomplete test results to current test phase if not added yet
						if ($countTemp > 0) {
							$insertSQL = "INSERT INTO {$test_result_table}
					  (project_id, test_case_id, tcg_subject, phase_id, date_created)
					  VALUES (?, ?, ?, ?, ?)";

							while ($rowTemp = $resultTemp->findOne()) {
								$queryParams = [
										(int)$project_info['project_id'],
										(int)$rowTemp['test_case_id'],
										(int)$subject_id,
										(int)$project_info['phase_id'],
										date("Y-m-d H:i:s")
								];

								$queryParamsType = "iiiis"; // 4 integers, 1 string

							}
							if (!$DB_SECURE->query($insertSQL, $queryParams, $queryParamsType)) {
									$DB_SECURE->getError(); // Log database details without returning them to the client.
									echo "<br/>Unable to update test cases. Please contact an administrator.";
							}
						}
					}
				}
			}
		}
	}
}
else{
#generate new CSRF token
create_csrf_token();

#get phase info
$phase_info = array();
$sqlSELECT = "SELECT * FROM {$phase_table}";

$resultTemp = $DB_SECURE->query($sqlSELECT, [], ''); // No parameters needed for this query

while($rowTemp = $resultTemp->findOne()) {
    $phase_info[$rowTemp['phase_id']] = $rowTemp;
}

?>
<div id="validationSummary">
	<div id="content-list-wrapper">
		<div id="content-list">
		<table class="status_table" cellspacing="0">
			<tr>
			<td id="update_status" class="update_status" style="display: none;" colspan="3"></td>
			<input type='hidden' id='token' value='<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>' />
			</tr>
		</table>
		<?php
			
			// SELECT all active projects
			$sqlSELECT = "SELECT p.project_id, p.oem_codename, p.model_number, p.project_folder, 
							 p.status, p.date_modified, p.realization_tier_id, p.device_category_id, 
							 p.phase_id, p.brand_id, p.project_prime_id,
							 v.display_name AS vName,      -- vendor name
							 b.display_name AS bName,      -- brand name
							 t.display_name AS tName,      -- tier name
							 c.display_name AS cName,      -- category name
							 u.display_name AS ppName,     -- project prime name
							 ph.display_name AS phName,    -- phase name
							 ph.scope_id AS scope_id,      -- scope_id
							 lm.display_name AS lmName     -- last modified by
					  FROM {$project_table} AS p
					  LEFT JOIN {$vendor_table} AS v ON p.vendor_id = v.vendor_id
					  LEFT JOIN {$brand_table} AS b ON p.brand_id = b.brand_id
					  LEFT JOIN {$tier_table} AS t ON p.realization_tier_id = t.realization_tier_id
					  LEFT JOIN {$category_table} AS c ON p.device_category_id = c.device_category_id
					  LEFT JOIN {$user_table} AS u ON p.project_prime_id = u.user_id
					  LEFT JOIN {$phase_table} AS ph ON p.phase_id = ph.phase_id
					  LEFT JOIN {$user_table} AS lm ON p.last_modified_by = lm.user_id";

			$queryParams = [];
			$queryParamsType = '';

			// valType=1=all projects
			if ($_POST['valType'] == 1) {
				$sqlSELECT .= " WHERE p.is_enabled = 1 AND status = 1
								ORDER BY p.date_modified DESC";
			} else { 
				// specific project "by project_id"
				$sqlSELECT .= " WHERE p.project_id = ?";
				$queryParams[] = (int)$_POST['project_id'];
				$queryParamsType = 'i';
			}

			$result = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
			while($row = $result->findOne()){
				//store info on variables
				$current_project_id = $row['project_id'];
				$current_tier = $row['realization_tier_id'];
				$current_category = $row['device_category_id'];
				$current_phase = $row['phase_id'];
				$current_brand = $row['brand_id'];
				$current_scope = $row['scope_id'];
				$current_device_lead = $row['project_prime_id'];
				
				#get scope_override information for this test phase
				$current_scope_override_arr = array();
				
				$sqlSELECT = "SELECT scope_override 
              FROM {$lab_assignment_table}
              WHERE project_id = ? 
              AND phase_id = ?";

				$queryParams = [
						(int)$current_project_id,
						(int)$current_phase
				];

				$queryParamsType = "ii"; // two integers

				$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
				$rowTemp = $resultTemp->findOne();
				if ($rowTemp['scope_override'] != '' AND $rowTemp['scope_override'] != null AND $rowTemp['scope_override'] != ',') {
					$current_scope_override_arr = array_filter(explode(",",$rowTemp['scope_override']));
				}			
				
				echo "<table class='projectInfo' cellspacing=0>";
					echo "<thead>";
						echo "<tr>";
							echo "<th class='center_l'>&nbsp;</th>";
							echo "<th class='project_name' colspan='3'><div style='float: left;padding-top: 7px;'>" . htmlspecialchars($row['vName'] ?? '', ENT_QUOTES, 'UTF-8') . " " . htmlspecialchars($row['oem_codename'] ?? '', ENT_QUOTES, 'UTF-8');
							//display model number
							echo " (" . htmlspecialchars($row['model_number'] ?? '', ENT_QUOTES, 'UTF-8') . ")";
							echo " - " . htmlspecialchars($row['bName'] ?? '', ENT_QUOTES, 'UTF-8');
							//check if this is MB project
							$sqlSELECT = "SELECT project_id 
              FROM {$mb_relation_table} 
              WHERE (project_id = ? OR primary_project_id = ?) 
              AND mb_active = 1";

							$queryParams = [
									(int)$row['project_id'],
									(int)$row['project_id']
							];

							$queryParamsType = "ii"; // two integers

							$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
							$countTemp = $resultTemp->getAffectedRows();
							if ($countTemp > 0) {
								//check if this is primary brand
								$sqlSELECT = "SELECT mb.project_id, brand.display_name AS brandName 
									FROM {$mb_relation_table} AS mb
									LEFT JOIN {$project_table} AS pro ON pro.project_id = mb.project_id
									LEFT JOIN {$brand_table} AS brand ON brand.brand_id = pro.brand_id
									WHERE mb.primary_project_id = ? 
									AND mb.mb_active = 1";

									$queryParams = [
											(int)$row['project_id']
									];

									$queryParamsType = "i"; // one integer

									$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
									$countTemp = $resultTemp->getAffectedRows();
								
								if ($countTemp > 0 ) {	//primary brand
									echo " (Full Scope)";
									
									//view child projects
									echo " <span style='padding-left: 30px;'>View Other Brands:</span> ";
									while ($rowTemp = $resultTemp->findOne()) {
										echo "<div style='display: inline; padding-right: 10px;color: #49166D; text-decoration: underline; cursor: pointer;' id='validation-" . (int)($rowTemp['project_id'] ?? 0) . "'><b>" . htmlspecialchars($rowTemp['brandName'] ?? '', ENT_QUOTES, 'UTF-8') . "</b> (MB Scope)</div>";
									}							
								}
								else {	//child brands
									echo "(MB Scope)";
									
									//view primary projects
									echo " <span style='padding-left: 50px;'>Other Brands:</span> ";
									$sqlSELECT = "SELECT pro.project_id, brand.display_name AS brandName 
																FROM {$mb_relation_table} AS mb
																LEFT JOIN {$project_table} AS pro ON pro.project_id = mb.primary_project_id
																LEFT JOIN {$brand_table} AS brand ON brand.brand_id = pro.brand_id
																WHERE mb.project_id = ? 
																AND mb.mb_active = 1";

									$queryParams = [
										(int)$row['project_id']
									];

									$queryParamsType = "i"; // one integer

									$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
									$rowTemp = $resultTemp->findOne(); 
									echo "<div style='display: inline; padding-right: 10px;color: #49166D; text-decoration: underline; cursor: pointer;' id='validation-" . (int)($rowTemp['project_id'] ?? 0) . "'><b>" . htmlspecialchars($rowTemp['brandName'] ?? '', ENT_QUOTES, 'UTF-8') . "</b> (Full Scope)</div>";
									

									//check if there are other child projects, if so, display it
									$sqlSELECT = "SELECT mb.project_id, brand.display_name AS brandName 
																FROM {$mb_relation_table} AS mb
																LEFT JOIN {$project_table} AS pro ON pro.project_id = mb.project_id
																LEFT JOIN {$brand_table} AS brand ON brand.brand_id = pro.brand_id
																WHERE mb.primary_project_id = ? 
																AND mb.project_id <> ? 
																AND mb.mb_active = 1";

									$queryParams = [
										(int)$rowTemp['project_id'],
										(int)$row['project_id']
									];

									$queryParamsType = "ii"; // two integers

									$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
									$countTemp = $resultTemp->getAffectedRows();
				
									if ($countTemp > 0 ) {
										//view child projects
										while ($rowTemp = $resultTemp->findOne()) {
										echo "<div style='display: inline; padding-right: 10px;color: #49166D; text-decoration: underline; cursor: pointer;' id='validation-" . (int)($rowTemp['project_id'] ?? 0) . "'><b>" . htmlspecialchars($rowTemp['brandName'] ?? '', ENT_QUOTES, 'UTF-8') . "</b> (MB Scope)</div>";
										}							
									}
								}
							}
							
							echo "</div>";
							//Test Result Summary Table
								echo "<div id='test_result_summary_Btn-" . (int)$current_project_id . "-pid-0-tid-" . (int)$current_phase . "-phid' style='float: right;'>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Test Result Summary'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";							
							echo "</th>";
							echo "<th class='center_r'>&nbsp;</th>";
						echo "</tr>";
					echo "</thead>";
					echo "<tr>";
						echo "<td class='center_l'>&nbsp;</td>";
										
						//tier
						echo "<td class='even' width='200'><span class='separator'>Tier</span> ";
						echo htmlspecialchars($row['tName'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
						
						//Category
						echo "<td class='even' width='200'><span class='separator'>Category</span> ";
						echo htmlspecialchars($row['cName'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
						
						//Project Prime
						echo "<td class='even' width=''><span class='separator'>Device Lead</span> ";
						echo htmlspecialchars($row['ppName'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
						
						echo "<td class='center_r'>&nbsp;</td>";
					echo "</tr>";
					
					echo "<tr>";
						echo "<td class='center_l'>&nbsp;</td>";						
						//Phase
						echo "<td class='even' ><span class='separator'>Phase</span> ";
						echo htmlspecialchars($row['phName'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
						
						//status
						echo "<td class='even' ><span class='separator'>Status</span> ";
						if ($row['status']==1)
							echo "Open</td>";
						else
							echo "Closed</td>";
												
						//Last Modified
						echo "<td class='even' width=''><span class='separator'>Last Modified</span> ";
						echo htmlspecialchars($row['date_modified'] ?? '', ENT_QUOTES, 'UTF-8') . " By " . htmlspecialchars($row['lmName'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
						
						echo "<td class='center_r'>&nbsp;</td>";
					echo "</tr>";
					
					//check user type - only admin will see this button
					//check admin = 1, device lead = 2
					$displayUserArr = array("1","2","3","5");
					$display = " style='display: none;'";
					
					foreach ($displayUserArr as $userType) {
						if ($_SESSION['user_type'] == $userType) {
							$display = "";
							break;
						}
					}					
					echo "<tr ". $display .">";
						echo "<td class='center_l'>&nbsp;</td>";
					
						//Project Folder
						echo "<td class='even' colspan='3'><span class='separator'>Project Folder</span>&nbsp;" . htmlspecialchars($row['project_folder'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
						
						echo "<td class='center_r'>&nbsp;</td>";
					echo "</tr>";
					echo "</table>";
					
					//TCG subject
					echo "<table class='projectInfo' cellspacing=0>";
					echo "<thead>";
						echo "<tr class='col_name'>";
							echo "<th class='center_l'>&nbsp;</th>";
							echo "<th width='100'>Test Area</th>";
							echo "<th width='110'># of test cases</th>";
							echo "<th width='320'>Progress </th>";
							echo "<th width='130'>Lab Assignment</th>";
							echo "<th width='150'>Scope Override</th>";
							echo "<th ></th>";
							echo "<th class='center_r'>&nbsp;</th>";
						echo "</tr>";
					echo "</thead>";
										
					//get assigned version number
					$sqlSELECT = "SELECT version_id 
												FROM {$version_control_table} 
												WHERE project_id = ? 
												AND phase_id = ?";

					$queryParams = [
						(int)$current_project_id,
						(int)$current_phase
					];

					$queryParamsType = "ii"; // two integers

					$result2 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
					$row2 = $result2->findOne();
					$latest_version = $row2['version_id'];
						
					//get all in-scope tcg_subject 
					//if external labs, only display assigned tcg subjects "tester_type=4"
					$all_tested_subjects = '';
					$queryParams = [];
					$queryParamsType = '';
					//if tester type is not 4, then display all
					if (strpos($_SESSION['tester_type'],",4,") === false OR strpos($_SESSION['tester_type'],",3,") !== false) {
						//get all previously tested tcg subjects from test results.
						$sqlSELECT = "SELECT GROUP_CONCAT(DISTINCT tr.tcg_subject) AS all_sub
													FROM {$test_result_table} AS tr
													LEFT JOIN projects AS p ON p.project_id = ?
													WHERE tr.project_id = ? 
													AND p.inscope_subject NOT LIKE CONCAT('%,', tr.tcg_subject, ',%')";

						$queryParams = [
							(int)$current_project_id,
							(int)$current_project_id
						];

						$queryParamsType = "ii"; // two integers

						$resultAllSub = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
						$rowAllSub = $resultAllSub->findOne();
						$all_tested_subjects = $rowAllSub['all_sub'];

						$sqlSELECT = "SELECT ts.tcg_subject_id, ts.display_name
													FROM {$tcg_subject_table} AS ts
													JOIN {$project_table} AS p
													ON p.inscope_subject LIKE CONCAT('%,', ts.tcg_subject_id, ',%')";

						//if some out of scope test ares was previously tested in past test phases, display them as well
						if ($all_tested_subjects != '') {
							$sqlSELECT .= " OR ',". $all_tested_subjects .",' LIKE CONCAT( '%,' , ts.tcg_subject_id , ',%' )";
						}
						$sqlSELECT .= " WHERE p.project_id = ?";
						$sqlSELECT .= " ORDER BY ts.display_name";
						
						$queryParams = [
							(int)$current_project_id
						];
						$queryParamsType = "i";
					}
					else {
						//display only assigned tcg subject if is external lab
						$sqlSELECT = "SELECT ts.tcg_subject_id, ts.display_name
													FROM {$tcg_subject_table} AS ts
													LEFT JOIN {$lab_assignment_table} AS la 
													ON la.lab_assignment LIKE CONCAT('%,', ts.tcg_subject_id, '-', ?, ',%')
													LEFT JOIN {$project_table} AS p
													ON p.inscope_subject LIKE CONCAT('%,', ts.tcg_subject_id, ',%')
													WHERE la.project_id = ? 
													AND la.phase_id = ? 
													AND p.project_id = ?
													ORDER BY ts.display_name";

						$queryParams = [
								(int)$_SESSION['user_type'],
								(int)$current_project_id,
								(int)$current_phase,
								(int)$current_project_id
						];

						$queryParamsType = "iiii"; // four integers
					}
					
					$counter=0;
					$result2 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
					$testAreaRows = $result2->findAll();
					//we store all sub-scope TRPs in array first
					$sub_scope_rows_arr = array();
					$not_in_scope_rows_arr = array();
					foreach ($testAreaRows as $row2) {
						$counter = $counter+1;
						$current_tcg_subject = $row2['tcg_subject_id'];
						//scope override
						$subject_override_status = '';
						if ($all_tested_subjects == '' OR !in_array($row2['tcg_subject_id'],explode(',',$all_tested_subjects))) {
							#check whether there are any scope override selected for this test area
							$override_phase = 0;
							foreach($current_scope_override_arr AS $_item) {
								$_itemArr = explode("-",$_item);
								if ((int)$_itemArr[0]==(int)$current_tcg_subject) {
									$override_phase = $_itemArr[1];
									$subject_override_status = $phase_info[$override_phase]['display_name'];
									break;
								}
							}
						}

						//check if test result exist on test_result table, show progress bar
						$sqlSELECT = "SELECT tr.result_type_id, COUNT(tr.result_id) AS totalTC
									  FROM {$test_result_table} AS tr
									  LEFT JOIN {$test_case_table} AS tc ON tc.test_case_id = tr.test_case_id
									  WHERE tr.project_id = ?
									  AND tr.tcg_subject = ?
									  AND tr.phase_id = ?
									  AND tc.inscope_device_category LIKE ?
									  AND tc.inscope_brands LIKE ?
									  AND tc.tier >= ?
									  GROUP BY tr.result_type_id";

						$queryParams = [
							(int)$current_project_id,
							(int)$current_tcg_subject,
							(int)$current_phase,
							"%,{$current_category},%",
							"%,{$current_brand},%",
							(int)$current_tier
						];
						$queryParamsType = "iiissi";

						$result3 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
					
						$totalNotDone = 0;
						$totalTC = 0;
						while ($row3 = $result3->findOne()) {
							if ($row3['result_type_id']==NULL) {
								$totalNotDone = $totalNotDone+$row3['totalTC'];
							}
										
							$totalTC = $totalTC+$row3['totalTC'];
						}
						$totalDone = $totalTC - $totalNotDone;
				
						//store entire row into a variable first.  decide to print or not at the end of the loop
						$tr_row = "";

						//parentDiv's ID (for POST paremeters)
						$parentID = $current_project_id ."-". $current_tcg_subject ."-". $current_tier ."-". $current_scope ."-". $current_phase ."-". $current_category ."-". $current_brand ."-". $latest_version ."-". $totalTC;
						$tr_row .= "<tr class='highlight'>";
						$tr_row .= "<td class='center_l'>&nbsp;</td>";
							//subject name
							$tr_row .= "<td class='even'><b>" . htmlspecialchars($row2['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</b></td>";
																
							//show 'view result' button?
							$showViewResultBtn = false;
							//progress		
							/*
							if ($totalTC > 0 AND false) {
								echo "<td class='even'>". $totalTC ."</td>";
								//progress bar
								echo "<td class='even'>";
								echo "<div class='validation_progress'>";
								echo "<div class='project_entry_progress'>";
								$percentageBarWidth = ((int) ($totalDone/$totalTC*100)) . "%";
								echo "<div id='test' class='project_entry_bar' style='width: ". $percentageBarWidth ."'>&nbsp;</div>";
								echo "<div class='project_progress_text'>". $percentageBarWidth ." completed</div>";
								echo "</td>";
								$showViewResultBtn = true;
							}
							else*/ {
								$sub_scope = false;
								$not_in_scope = false;
								//check if the current tcg subject is inscope or not.
								if ($all_tested_subjects == '' OR !in_array($row2['tcg_subject_id'],explode(',',$all_tested_subjects))) {
									//get previous test phase id
									$sqlSELECT = "SELECT lab.phase_id
													  FROM {$lab_assignment_table} AS lab
													  LEFT JOIN {$phase_table} AS ph ON ph.phase_id = lab.phase_id
													  WHERE lab.project_id = ? AND lab.phase_id <> ?
													  ORDER BY ph.phase_order DESC";
									$queryParams = [(int)$current_project_id, (int)$current_phase];
									$resultPast = $DB_SECURE->query($sqlSELECT, $queryParams, 'ii');
									$countPast = $resultPast->getAffectedRows();
									
									$addPastTC = array();
									if ($countPast > 0) {
										$rowPast = $resultPast->findOne();
										$prevPhase = $rowPast['phase_id'];

										//get all failed/incomplete/undetermined test results from previous test phase
										$sqlSELECT = "SELECT tc.subject_ref_id, tr.phase_id
														  FROM {$test_result_table} AS tr
														  LEFT JOIN {$phase_table} AS ph ON ph.phase_id = tr.phase_id
														  LEFT JOIN {$test_case_table} AS tc ON tc.test_case_id = tr.test_case_id
														  WHERE tr.project_id = ?
														  AND (tr.result_type_id NOT IN (1, 3, 5) OR tr.result_type_id IS NULL)
														  AND tr.phase_id = ?
														  AND tr.tcg_subject = ?
														  AND tr.phase_id <> 1";
										$queryParams = [(int)$current_project_id, (int)$prevPhase, (int)$row2['tcg_subject_id']];
										$resultPast = $DB_SECURE->query($sqlSELECT, $queryParams, 'iii');
										$previousPhaseResults = $resultPast->findAll();
										$countPast = count($previousPhaseResults);
										$lastPhase = 0;

										if ($countPast > 0) {
											foreach ($previousPhaseResults as $rowPast) {
												if ($lastPhase == 0) {
													$lastPhase = $rowPast['phase_id'];
												}
												
												if($lastPhase != $rowPast['phase_id']) {
													break;
												}
												else {
													//check if this test case is still inscope in this TRP version
													$sqlSELECT_check = "SELECT test_case_id
																			FROM {$test_case_table}
																			WHERE tcg_subject = ?
																			AND subject_ref_id = ?
																			AND version_control LIKE ?";
													$queryParams = [
														(int)$row2['tcg_subject_id'],
														(int)$rowPast['subject_ref_id'],
														"%,{$latest_version},%"
													];
													$result_check = $DB_SECURE->query($sqlSELECT_check, $queryParams, 'iis');
													$matchingTestCase = $result_check->findOne();
													
													if ($matchingTestCase !== null) {
														if (!in_array($rowPast['subject_ref_id'],$addPastTC))
															array_push($addPastTC,$rowPast['subject_ref_id']);
													}
												}
											}
										}
									}
									
									//get all inscope test case for this tcg subject
									$sqlSELECT = "SELECT COUNT(DISTINCT subject_ref_id) AS totalTC
													  FROM {$test_case_table}
													  WHERE tcg_subject = ?
													  AND tier >= ?
													  AND ((inscope_phases LIKE ?
													  AND inscope_device_category LIKE ?
													  AND inscope_brands LIKE ?
													  AND ue_program = 1
													  AND version_control LIKE ?)";
									$queryParams = [
										(int)$row2['tcg_subject_id'],
										(int)$current_tier,
										"%," . (int)($subject_override_status == '' ? $current_scope : $override_phase) . ",%",
										"%," . (int)$current_category . ",%",
										"%," . (int)$current_brand . ",%",
										"%," . (int)$latest_version . ",%"
									];
									$queryParamsType = 'iissss';
									
									//have test case from previous test phase to add
									if (count($addPastTC) > 0) {
										$pastTestCasePlaceholders = implode(',', array_fill(0, count($addPastTC), '?'));
										$sqlSELECT .= " OR subject_ref_id IN ({$pastTestCasePlaceholders})";
										foreach ($addPastTC as $pastTestCaseId) {
											$queryParams[] = (int)$pastTestCaseId;
										}
										$queryParamsType .= str_repeat('i', count($addPastTC));
									}
									$sqlSELECT .= ")";
									
									//check if this project is a MB project with MB scope
									$sqlSELECT2 = "SELECT project_id FROM {$mb_relation_table} WHERE project_id = ? AND mb_active = ?";
									$multibrandParams = [(int)$current_project_id, 1];
									$resultTemp = $DB_SECURE->query($sqlSELECT2, $multibrandParams, 'ii');
									$multibrandProject = $resultTemp->findOne();
									if ($multibrandProject !== null) {
										$sqlSELECT = $sqlSELECT. " AND multibrand_option<>2";
									}
										
									$result3 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
									$row3 = $result3->findOne();
									if ($row3 === null) {
										error_log('No in-scope test-case count was returned for the validation tool.');
										http_response_code(500);
										exit('A database error occurred. Please contact an administrator.');
									}
									
									#do we have more in-scope test cases detected than currently enabled test cases? if so, update totalTC
									if ($row3['totalTC'] > $totalTC) {
										$totalTC = $row3['totalTC'];
									}
									
									$tr_row .= "<td class='even alignMiddle'>". $totalTC ."</td>";
									$tr_row .= "<td class='even'>";
									if ($totalTC == 0 ) {
										$tr_row .= "<div class='validation_progress'>N/A</div>";
									}
									else {
										#do we have any test caes enabled already?
										if ($totalDone > 0 OR $totalNotDone > 0) {
											//progress bar
											$tr_row .= "<div class='validation_progress'>";
											$tr_row .= "<div class='project_entry_progress'>";
											$percentageBarWidth = ((int) ($totalDone/$totalTC*100)) . "%";
											$tr_row .= "<div id='test' class='project_entry_bar' style='width: ". $percentageBarWidth ."'>&nbsp;</div>";
											$tr_row .= "<div class='project_progress_text'>". $percentageBarWidth ." completed</div>";
										}
										else {
											$tr_row .= "<div class='validation_progress'>Not started yet</div>";
										}
									}
									$tr_row .= "</td>";
								}
								else {
									$showViewResultBtn = true;
									
									#any subscope test cases enabled in other scope bundles?
									if ($totalTC > 0) {
										$tr_row .= "<td class='even alignMiddle'><i>".$totalTC." (SB)</i></td>";
										$tr_row .= "<td class='even'>";

											//SB progress bar
											$tr_row .= "<div class='validation_progress'>";
											$tr_row .= "<div class='project_entry_progress'>";
											$percentageBarWidth = ((int) ($totalDone/$totalTC*100)) . "%";
											$tr_row .= "<div id='test' class='project_entry_bar' style='width: ". $percentageBarWidth ." ;background-color: #FFA500;'>&nbsp;</div>";
											$tr_row .= "<div class='project_progress_text'>". $percentageBarWidth ." completed</div>";
										$tr_row .= "</td>";
										$sub_scope = true;
									}
									else {
										$tr_row .= "<td class='even alignMiddle'>N/A</td>";
										$tr_row .= "<td class='even'>";
											$tr_row .= "<div class='validation_progress'>Not in Scope</div>";
										$tr_row .= "</td>";
										$not_in_scope = true;
									}
								}
							}
							
							//check lab assignment for each tcg subject
							$sqlSELECT = "SELECT ut.display_name, ut.user_type_id
												  FROM {$user_type_table} AS ut
												  JOIN {$lab_assignment_table} AS la
												  ON la.project_id = ?
												  AND la.phase_id = ?
												  AND la.lab_assignment LIKE CONCAT('%,', ?, '-', ut.user_type_id, ',%')";
							$queryParams = [(int)$current_project_id, (int)$current_phase, (int)$current_tcg_subject];
							$result4 = $DB_SECURE->query($sqlSELECT, $queryParams, 'iii');
							$assignedLabs = $result4->findAll();
							$count = count($assignedLabs);
							$row4 = $assignedLabs[0] ?? ['display_name' => '', 'user_type_id' => 0];
							
							$tr_row .= "<td class='even'>";
								//asigned lab name display
								$tr_row .= "<div id='labAssigned-" . (int)$current_tcg_subject . "'>";
								if ($count < 1)
									$tr_row .= "N/A";
								else {
									$tr_row .= htmlspecialchars($row4['display_name'] ?? '', ENT_QUOTES, 'UTF-8');
								}
								$tr_row .= "</div>";
								
								//drop down list for update purpose, display only if tcg subject is inscope
								if ($all_tested_subjects == '' OR !in_array($row2['tcg_subject_id'],explode(',',$all_tested_subjects))) {
									$tr_row .= "<div id='labAssignList-".(int) $current_tcg_subject ."' style='display: none;'>";
										$sqlSELECT = "SELECT ut.display_name, ut.user_type_id
														  FROM {$user_type_table} AS ut
														  LEFT JOIN {$phase_table} AS ph ON ut.tester_type LIKE CONCAT('%,', ph.lab_assignment, ',%')
														  WHERE ph.phase_id = ?";
										$eligibleLabParams = [(int)$current_phase];
										
										$tr_row .= "<select id='labAssignList_dd-" . (int)$current_tcg_subject . "' alt='Select a Lab'>";
										$result5 = $DB_SECURE->query($sqlSELECT, $eligibleLabParams, 'i');
										$eligibleLabs = $result5->findAll();
										$totalLabs = count($eligibleLabs);
										
										foreach ($eligibleLabs as $row5) {
											//check if this user is external DL, if so then only display TELUS lab and this DL's lab
											//if already selected lab previously, then display as well
											if ((isset($row4['user_type_id']) AND $row4['user_type_id']==$row5['user_type_id']) OR $row5['user_type_id']==3 OR ($_SESSION['ext_lab']==0 OR $_SESSION['ext_lab'] == '' OR $_SESSION['ext_lab']==$row5['user_type_id'])) {
												$tr_row .= "<option value='". (int)$row5['user_type_id'] ."' ";
												
												if ($count > 0) {
													if ($row4['user_type_id']==$row5['user_type_id']){ 
														$tr_row .= "selected";
													}
												}
												$tr_row .= ">" . htmlspecialchars($row5['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</option>";
											}
										}
										$tr_row .= "</select>";
									$tr_row .= "</div>";
								}
							$tr_row .= "</td>";

							$tr_row .= "<td class='even'>";
								//asigned lab name display
								$tr_row .= "<div id='scopeOverride-". (int)$current_tcg_subject ."'>";
									$tr_row .= htmlspecialchars($subject_override_status, ENT_QUOTES, 'UTF-8');
								$tr_row .= "</div>";
								
								//drop down list for update purpose, display only if tcg subject is inscope
								if ($all_tested_subjects == '' OR !in_array($row2['tcg_subject_id'],explode(',',$all_tested_subjects))) {
									$tr_row .= "<div id='scopeOverrideList-" . (int)$current_tcg_subject . "' style='display: none;'>";
										$tr_row .= "<select id='scopeOverrideList_dd-" . (int)$current_tcg_subject . "' alt='Select a choice'>";
											$tr_row .= "<option value='0' ";
											if ($subject_override_status == '') {
												$tr_row .= "selected";
											}
											$tr_row .= ">None</option>";
											
											if ($current_phase==3) {
												$tr_row .= "<option value='5'";
												if ($subject_override_status != '') {
													$tr_row .= "selected";
												}
												$tr_row .= ">" . htmlspecialchars($phase_info[5]['display_name'] ?? '', ENT_QUOTES, 'UTF-8');
											}
											else {
												$tr_row .= "<option value='3'";
												if ($subject_override_status != '') {
													$tr_row .= "selected";
												}
												$tr_row .= ">" . htmlspecialchars($phase_info[3]['display_name'] ?? '', ENT_QUOTES, 'UTF-8');
											}
										$tr_row .= "</select>";
									$tr_row .= "</div>";
								}
							$tr_row .= "</td>";
							
							//available action
							$tr_row .= "<td class='even'>";	
							//testing button
							$viewPastResult = false;
							
							if ($totalTC > 0 ) {
								$tr_row .= "<div id='testBtn-" . htmlspecialchars($parentID, ENT_QUOTES, 'UTF-8') . "' class='test_btn'";
								if ( ($current_device_lead!=$_SESSION['trp_user_id']) AND (($_SESSION['tester_type']=="," OR $_SESSION['user_type'] != $row4['user_type_id']) AND !$showViewResultBtn) ){
									$tr_row .= " style='display: none;'";
									$viewPastResult = true;
								}
								$tr_row .= ">";
									$tr_row .= "<span class='ds' style=''>";
										$tr_row .= "<span class='lsbb'>";
											//check user type
											//if is tester then button shows 'Start Validation'
											//if not tester 'button shows 'Validation Progress'
											//button feature is exactly the same.
											if (($current_device_lead!=$_SESSION['trp_user_id']) AND ($_SESSION['tester_type']=="," OR $_SESSION['user_type'] != $row4['user_type_id']) ){
												$btn_val = "View Results";
											}
											else {
												$btn_val = "Test";
											}
											$tr_row .= "<input class='lsb' type='button' value='".$btn_val."'>";
										$tr_row .= "</span>";
									$tr_row .= "</span>";		
								$tr_row .= "</div>";
							}
							else {
								$viewPastResult = true;
							}
							
							//if no test cases for this phase OR testing havent started yet, view past results button will be enabled
							if ($viewPastResult) {
								$tr_row .= "<div id='viewPrevResult_Btn-" . htmlspecialchars($parentID, ENT_QUOTES, 'UTF-8') . "' class='test_btn'>";
									$tr_row .= "<span class='ds' style=''>";
										$tr_row .= "<span class='lsbb'>";
											$tr_row .= "<input class='lsb' type='button' value='View Results'>";
										$tr_row .= "</span>";
									$tr_row .= "</span>";		
								$tr_row .= "</div>";
							}
							$tr_row .= "</td>";
						$tr_row .= "<td class='center_r'>&nbsp;</td>";
						$tr_row .= "</tr>";	

						//is this a sub-scope? if so, we do not display it for now.  we display it later
						if ($sub_scope) {
							$sub_scope_rows_arr[] = $tr_row;
						} elseif ($not_in_scope) {
							$not_in_scope_rows_arr[] = $tr_row;
						} else {
							echo $tr_row;
						}
					}
					
					//display all scope bundles
					//get all in-scope scope bundles
					//if external labs, only display assigned scope bundle "tester_type=4"
					$all_tested_subjects = '';
					//if tester type is not 4, then display all
					if (strpos($_SESSION['tester_type'],",4,") === false OR strpos($_SESSION['tester_type'],",3,") !== false) {
						#get all selected scope bundles for this project
						$sqlSELECT = "SELECT sb.display_name, sb.scope_bundle_id
										  FROM trpms_scope_bundle AS sb
										  LEFT JOIN {$project_table} AS p
											  ON p.inscope_subject LIKE CONCAT('%,sb.', sb.scope_bundle_id, ',%')
										  WHERE p.project_id = ?
										  ORDER BY sb.display_name";
						$scopeBundleParams = [(int)$current_project_id];
					}
					else {
						//display only assigned scope bundle if is external lab
						$sqlSELECT = "SELECT sb.display_name, sb.scope_bundle_id
										  FROM trpms_scope_bundle AS sb
										  LEFT JOIN {$lab_assignment_table} AS la
											  ON la.lab_assignment LIKE CONCAT('%,sb.', sb.scope_bundle_id, '-', ?, ',%')
										  LEFT JOIN {$project_table} AS p
											  ON p.inscope_subject LIKE CONCAT('%,sb.', sb.scope_bundle_id, ',%')
										  WHERE p.project_id = ?
										  AND la.project_id = ?
										  AND la.phase_id = ?
										  ORDER BY sb.display_name";
						$scopeBundleParams = [
							(int)$_SESSION['user_type'],
							(int)$current_project_id,
							(int)$current_project_id,
							(int)$current_phase
						];
					}
					
					$counter=0;
					$result2 = $DB_SECURE->query($sqlSELECT, $scopeBundleParams, str_repeat('i', count($scopeBundleParams)));
					$scopeBundleRows = $result2->findAll();
					foreach ($scopeBundleRows as $row2) {
						$counter = $counter+1;
						$current_scope_bundle = $row2['scope_bundle_id'];
						//scope override						
						$subject_override_status = '';
						//if (!in_array($row2['scope_bundle_id'],explode(',',$all_tested_subjects))) {
							#check whether there are any scope override selected for this scope bundle
							
							$override_phase = 0;
							foreach($current_scope_override_arr AS $_item) {
								$_itemArr = explode("-",$_item);
								if ($_itemArr[0]=='sb.'.$current_scope_bundle) {
									$override_phase = $_itemArr[1];
									$subject_override_status = $phase_info[$override_phase]['display_name'];
									break;
								}
							}
						//}

						//pull all test case id for test cases in this scope bundle
						$multibrand_scope = get_project_multibrand_scope($current_project_id);
						$testcase_arr = get_test_cases_in_scope_bundle($current_scope_bundle, $current_category,$current_brand,$current_tier,$latest_version,$current_scope,$multibrand_scope);
						$testcase_arr_v1_scope = get_test_cases_in_scope_bundle($current_scope_bundle, $current_category,$current_brand,$current_tier,$latest_version,3,$multibrand_scope);
						
						$all_test_results = get_scope_bundle_test_result_counts($testcase_arr_v1_scope, $current_project_id,$current_phase);
																
						$totalNotDone = $all_test_results['totalNotDone'];
						$totalTC = $all_test_results['totalTC'];						
												
						$totalDone = $totalTC - $totalNotDone;

						//store entire row into a variable first.  decide to print or not at the end of the loop
						$tr_row = "";

						//parentDiv's ID (for POST paremeters)
						$parentID = $current_project_id ."-". $current_scope_bundle ."-". $current_tier ."-". $current_scope ."-". $current_phase ."-". $current_category ."-". $current_brand ."-". $latest_version ."-". $totalTC;
						$tr_row .= "<tr class='highlight'>";
						$tr_row .= "<td class='center_l'>&nbsp;</td>";
							//subject name
							$tr_row .= "<td class='even'><b>" . htmlspecialchars($row2['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</b></td>";
																
							//show 'view result' button?
							$showViewResultBtn = false;
							//progress	
							/*
							if ($totalTC > 0 AND false) {
								echo "<td class='even'>". $totalTC ."</td>";
								//progress bar
								echo "<td class='even'>";
								echo "<div class='validation_progress'>";
								echo "<div class='project_entry_progress'>";
								$percentageBarWidth = ((int) ($totalDone/$totalTC*100)) . "%";
								echo "<div id='test' class='project_entry_bar' style='width: ". $percentageBarWidth ."'>&nbsp;</div>";
								echo "<div class='project_progress_text'>". $percentageBarWidth ." completed</div>";
								echo "</td>";
								$showViewResultBtn = true;
							}
							else */ {
								
								//check if the current scope bundle is inscope or not.
								if (!in_array('sb.'.$row2['scope_bundle_id'],explode(',',$all_tested_subjects))) {
									//get previous test phase id
									$sqlSELECT = "SELECT lab.phase_id
														  FROM {$lab_assignment_table} AS lab
														  LEFT JOIN {$phase_table} AS ph ON ph.phase_id = lab.phase_id
														  WHERE lab.project_id = ? AND lab.phase_id <> ?
														  ORDER BY ph.phase_order DESC";
									$queryParams = [(int)$current_project_id, (int)$current_phase];
									$resultPast = $DB_SECURE->query($sqlSELECT, $queryParams, 'ii');
									$rowPast = $resultPast->findOne();
									$countPast = $rowPast === null ? 0 : 1;
									$addPastTC = array();
									if ($countPast > 0) {
										$prevPhase = $rowPast['phase_id'];

										//get all test results from prevPhase
										$prev_test_results = get_scope_bundle_test_results_in_phase($testcase_arr,$current_project_id,$prevPhase);
										
										//get all failed/incomplete/undetermined test results from previous test phase
										$_retest_tc_arr = array();
										$countPast = 0;
										foreach($prev_test_results AS $_sub_id => $_results_arr) {
											foreach($_results_arr AS $_sub_ref_id => $_result_data) {
												//if test result_type_id <>1, <>3, <>5 OR IS NULL , we add them to the array
												if (!in_array($_result_data['result_type_id'], array(1,3,5))) {
													$_retest_tc_arr[$_sub_id][$_sub_ref_id] = $_result_data;
												}
											}
											if (isset($_retest_tc_arr[$_sub_id])) {
												$countPast += count($_retest_tc_arr[$_sub_id]);
											}
										}
										
										/*
										$sqlSELECT = "SELECT tc.subject_ref_id,tr.phase_id";
										$sqlSELECT .= " FROM ". $test_result_table." AS tr";
										$sqlSELECT .= " LEFT JOIN ". $phase_table ." AS ph ON ph.`phase_id`=tr.`phase_id`";
										$sqlSELECT .= " LEFT JOIN ". $test_case_table ." AS tc ON tc.`test_case_id`=tr.`test_case_id`";
										$sqlSELECT .= " WHERE project_id=". $current_project_id ." AND ((tr.`result_type_id`!=1 AND tr.`result_type_id`!=3 AND tr.`result_type_id`!=5) OR tr.result_type_id IS NULL) AND tr.phase_id=".$prevPhase. " AND tr.tcg_subject=".$row2['tcg_subject_id'] ." AND tr.phase_id <> 1";
										
										$resultPast = mysql_query($sqlSELECT);
										$countPast = mysql_num_rows($resultPast);
										*/
										$lastPhase = 0;

										if ($countPast > 0) {
											//while ($rowPast = mysql_fetch_array($resultPast)) {
											foreach($_retest_tc_arr AS $_sub_id => $_test_results_arr) {
												foreach($_test_results_arr AS $_sub_ref_id => $rowPast) {
													//debug_screen($rowPast);
													if ($lastPhase == 0) {
														$lastPhase = $rowPast['phase_id'];
													}
													
													if($lastPhase != $rowPast['phase_id']) {
														break;
													}
													else {
														//check if this test case is still inscope in this TRP version
														$_tc_found = false;
														foreach($testcase_arr_v1_scope[$_sub_id] AS $_tc_id => $_tc_data) {
															if ($_tc_data['subject_ref_id']==$rowPast['subject_ref_id']) {
																$_tc_found = true;
																break;
															}
														}
														
														/*
														//check if this test case is still inscope in this TRP version
														$sqlSELECT_check = "
															SELECT *
															FROM test_cases
															WHERE tcg_subject=".$_sub_id." AND subject_ref_id=".$rowPast['subject_ref_id']." AND version_control LIKE '%,".$latest_version.",%'";
														
														$result_check = mysql_query($sqlSELECT_check);
														$count_check = mysql_num_rows($result_check);
														
														
														if ($count_check > 0) {
														*/
														if ($_tc_found) {
															$_add_tc = false;
															if (isset($addPastTC[$_sub_id])) {
																if (!in_array($rowPast['subject_ref_id'],$addPastTC[$_sub_id]))
																	$_add_tc = true;
															}
															else {
																
																$_add_tc = true;
															}
															
															if ($_add_tc) {
																$addPastTC[$_sub_id][$rowPast['subject_ref_id']] = $rowPast['subject_ref_id'];
																//array_push($addPastTC[$_sub_id],$rowPast['subject_ref_id']);
															}
														}
													}
												}
											}
										}
									}
									
									//get all inscope test case for this tcg subject
									$totalTC = 0;
									
									foreach($testcase_arr AS $_sub_id => $_tc_arr) {
										$totalTC += count($_tc_arr);
										foreach($_tc_arr AS $_tc_id => $_tc_data) {											
											//check for $addPastTC too											
											//do we have the same test case in addPastTC? if so, remove it from the array
											if (isset($addPastTC[$_sub_id][$_tc_data['subject_ref_id']])) {
												unset($addPastTC[$_sub_id][$_tc_data['subject_ref_id']]);
											}
										}
									}
									//do we have any addPastTC that are not inscope yet? if so, add them to the counter
									foreach($addPastTC AS $_sub_id => $_sub_ref_id_arr) {
										$totalTC += count($_sub_ref_id_arr);
									}
									
									//did we enable extra test cases than the current in-scope test cases? if so, update the totalTC
									if ($all_test_results['totalTC'] > $totalTC) {
										$totalTC = $all_test_results['totalTC'];
									}
									
									/*
									$sqlSELECT = "SELECT COUNT(DISTINCT subject_ref_id) AS totalTC";
									$sqlSELECT = $sqlSELECT. " FROM ". $test_case_table;
									$sqlSELECT = $sqlSELECT. " WHERE tcg_subject=". $row2['tcg_subject_id']; //tcg subject
									$sqlSELECT = $sqlSELECT. " AND tier>=". $current_tier; //tier
									$sqlSELECT = $sqlSELECT. " AND ((inscope_phases LIKE '%,". ($subject_override_status==''?$current_scope:$override_phase) .",%'"; //phase
									$sqlSELECT = $sqlSELECT. " AND inscope_device_category LIKE '%,". $current_category.",%'"; //category
									$sqlSELECT = $sqlSELECT. " AND inscope_brands LIKE '%,". $current_brand .",%'"; //brand
									//$sqlSELECT = $sqlSELECT. " AND active=1"; //active
									$sqlSELECT = $sqlSELECT. " AND ue_program=1"; //ue program
									$sqlSELECT = $sqlSELECT. " AND version_control LIKE '%,". $latest_version .",%')";
									
									//have test case from previous test phase to add
									if (count($addPastTC) > 0) {
										$sqlSELECT = $sqlSELECT. " OR (subject_ref_id IN (". implode(",",$addPastTC) ."))";
									}
									$sqlSELECT .= ")";
									
									//check if this project is a MB project with MB scope
									$sqlSELECT2 = "SELECT project_id FROM ". $mb_relation_table ." WHERE project_id=". $current_project_id ." AND mb_active=1";
									$resultTemp = mysql_query($sqlSELECT2);
									$countTemp = mysql_num_rows($resultTemp);
									if ($countTemp > 0 ) {
										$sqlSELECT = $sqlSELECT. " AND multibrand_option<>2";
									}
									
											debug_screen($sqlSELECT);	
									$result3 = mysql_query($sqlSELECT);
									$row3 = mysql_fetch_array($result3) or die(mysql_error());
												
									$totalTC = $row3['totalTC'];
									*/
									$tr_row .= "<td class='even alignMiddle'>". $totalTC ."</td>";
									$tr_row .= "<td class='even'>";
									if ($totalTC == 0 ) {
										$tr_row .= "<div class='validation_progress'>N/A</div>";
									}
									else {
										#do we have any test caes enabled already?
										if ($totalDone > 0 OR $totalNotDone > 0) {
											//progress bar
											$tr_row .= "<div class='validation_progress'>";
											$tr_row .= "<div class='project_entry_progress'>";
											$percentageBarWidth = ((int) ($totalDone/$totalTC*100)) . "%";
											$tr_row .= "<div id='test' class='project_entry_bar' style='width: ". $percentageBarWidth ."'>&nbsp;</div>";
											$tr_row .= "<div class='project_progress_text'>". $percentageBarWidth ." completed</div>";
										}
										else {
											$tr_row .= "<div class='validation_progress'>Not started yet</div>";
										}
									}
									$tr_row .= "</td>";
								}
								else {
									$tr_row .= "<td class='even alignMiddle'>N/A</td>";
									$tr_row .= "<td class='even'>";
										$tr_row .= "<div class='validation_progress'>Not in Scope</div>";
									$tr_row .= "</td>";
								}
							}
							
							//check lab assignment for each tcg subject
							$sqlSELECT = "SELECT ut.display_name, ut.user_type_id
												  FROM {$user_type_table} AS ut
												  JOIN {$lab_assignment_table} AS la
												  ON la.project_id = ?
												  AND la.phase_id = ?
												  AND la.lab_assignment LIKE CONCAT('%,sb.', ?, '-', ut.user_type_id, ',%')";
							$queryParams = [(int)$current_project_id, (int)$current_phase, (int)$current_scope_bundle];
							$result4 = $DB_SECURE->query($sqlSELECT, $queryParams, 'iii');
							$assignedScopeBundleLabs = $result4->findAll();
							$count = count($assignedScopeBundleLabs);
							$row4 = $assignedScopeBundleLabs[0] ?? ['display_name' => '', 'user_type_id' => 0];
							
							$tr_row .= "<td class='even'>";
								//asigned lab name display
								$tr_row .= "<div id='labAssigned-sb." . (int)$current_scope_bundle . "'>";
								if ($count < 1)
									$tr_row .= "N/A";
								else {
												$tr_row .= htmlspecialchars($row4['display_name'] ?? '', ENT_QUOTES, 'UTF-8');
								}
								$tr_row .= "</div>";
								
								//drop down list for update purpose, display only if scope bundle is inscope
								if (!in_array('sb'.$current_scope_bundle,explode(',',$all_tested_subjects))) {
									$tr_row .= "<div id='labAssignList-sb." . (int)$current_scope_bundle . "' style='display: none;'>";
										$sqlSELECT = "SELECT ut.display_name, ut.user_type_id
														  FROM {$user_type_table} AS ut
														  LEFT JOIN {$phase_table} AS ph ON ut.tester_type LIKE CONCAT('%,', ph.lab_assignment, ',%')
														  WHERE ph.phase_id = ?";
										$eligibleLabParams = [(int)$current_phase];
										
										$tr_row .= "<select id='labAssignList_dd-sb." . (int)$current_scope_bundle . "' alt='Select a Lab'>";
										$result5 = $DB_SECURE->query($sqlSELECT, $eligibleLabParams, 'i');
										$eligibleScopeBundleLabs = $result5->findAll();
										$totalLabs = count($eligibleScopeBundleLabs);
										
										foreach ($eligibleScopeBundleLabs as $row5) {
											//check if this user is external DL, if so then only display TELUS lab and this DL's lab
											//if already selected lab previously, then display as well
											if ($row4['user_type_id']==$row5['user_type_id'] OR $row5['user_type_id']==3 OR ($_SESSION['ext_lab']==0 OR $_SESSION['ext_lab'] == '' OR $_SESSION['ext_lab']==$row5['user_type_id'])) {
												$tr_row .= "<option value='" . (int)$row5['user_type_id'] . "' ";
												
												if ($count > 0) {
													if ($row4['user_type_id']==$row5['user_type_id']){ 
														$tr_row .= "selected";
													}
												}
												$tr_row .= ">" . htmlspecialchars($row5['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</option>";
											}
										}
										$tr_row .= "</select>";
									$tr_row .= "</div>";
								}
							$tr_row .= "</td>";

							$tr_row .= "<td class='even'>";
								//asigned lab name display
								$tr_row .= "<div id='scopeOverride-sb." . (int)$current_scope_bundle . "'>";
									$tr_row .= htmlspecialchars($subject_override_status, ENT_QUOTES, 'UTF-8');
								$tr_row .= "</div>";
								
								/*
								//drop down list for update purpose, display only if tcg subject is inscope (DISABLED FOR SCOPE BUNDLE)
								if (!in_array('sb.'.$current_scope_bundle,explode(',',$all_tested_subjects))) {
									$tr_row .= "<div id='scopeOverrideList-sb.". $current_scope_bundle ."' style='display: none;'>";										
										$tr_row .= "<select id='scopeOverrideList_dd-sb.". $current_scope_bundle ."' alt='Select a choice'>";
											$tr_row .= "<option value='0' ";
											if ($subject_override_status == '') {
												$tr_row .= "selected";
											}
											$tr_row .= ">None</option>";
											
											if ($current_phase==3) {
												$tr_row .= "<option value='5'";
												if ($subject_override_status != '') {
													$tr_row .= "selected";
												}
												$tr_row .= ">" . htmlspecialchars($phase_info[5]['display_name'] ?? '', ENT_QUOTES, 'UTF-8');
											}
											else {
												$tr_row .= "<option value='3'";
												if ($subject_override_status != '') {
													$tr_row .= "selected";
												}
												$tr_row .= ">" . htmlspecialchars($phase_info[3]['display_name'] ?? '', ENT_QUOTES, 'UTF-8');
											}
										$tr_row .= "</select>";
									$tr_row .= "</div>";
								}*/
							$tr_row .= "</td>";

							//available action
							$tr_row .= "<td class='even'>";	
							//testing button
							$viewPastResult = false;
							if ($totalTC > 0 ) {
								$tr_row .= "<div id='sb_testBtn-" . htmlspecialchars($parentID, ENT_QUOTES, 'UTF-8') . "' class='test_btn'";
								if (($current_device_lead!=$_SESSION['trp_user_id']) AND (($_SESSION['tester_type']=="," OR $_SESSION['user_type'] != $row4['user_type_id']) AND !$showViewResultBtn) ){
									$tr_row .= " style='display: none;'";
									$viewPastResult = true;
								}
								$tr_row .= ">";
									$tr_row .= "<span class='ds' style=''>";
										$tr_row .= "<span class='lsbb'>";
											//check user type
											//if is tester then button shows 'Start Validation'
											//if not tester 'button shows 'Validation Progress'
											//button feature is exactly the same.
											if (($current_device_lead!=$_SESSION['trp_user_id']) AND ($_SESSION['tester_type']=="," OR $_SESSION['user_type'] != $row4['user_type_id']) ){
												$btn_val = "View Results";
											}
											else {
												$btn_val = "Test";
											}
											$tr_row .= "<input class='lsb' type='button' value='".$btn_val."'>";
										$tr_row .= "</span>";
									$tr_row .= "</span>";		
								$tr_row .= "</div>";
							}
							else {
								$viewPastResult = true;
							}
							
							//if no test cases for this phase OR testing havent started yet, view past results button will be enabled
							if ($viewPastResult) {
								$tr_row .= "<div id='viewPrevResult_sb_Btn-" . htmlspecialchars($parentID, ENT_QUOTES, 'UTF-8') . "' class='test_btn'>";
									$tr_row .= "<span class='ds' style=''>";
										$tr_row .= "<span class='lsbb'>";
											$tr_row .= "<input class='lsb' type='button' value='View Results'>";
										$tr_row .= "</span>";
									$tr_row .= "</span>";		
								$tr_row .= "</div>";
							}
							$tr_row .= "</td>";
						$tr_row .= "<td class='center_r'>&nbsp;</td>";
						$tr_row .= "</tr>";	
						
						echo $tr_row;
					}
					
					//do we have sub-scope TRPs? if yes, we display them  now
					foreach($sub_scope_rows_arr AS $_key => $_sub_scope_row) {
						echo $_sub_scope_row;
					}
					
					//do we have not-in-scope TRPs? if yes, we display them  now
					foreach($not_in_scope_rows_arr AS $_key => $_not_in_scope_row) {
						echo $_not_in_scope_row;
					}
				
					echo "<tr>";
						echo "<td class='center_b_l'>&nbsp;</td>";
							
						echo "<td class='odd' colspan='3'>";
							//project info button
							echo "<div id='projectList_btn' style='float: left;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Back to Project List'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
						echo "</td>";
						
						echo "<td class='odd' colspan='1' >";
							if (isset($totalLabs) AND $totalLabs > 1) {
							//edit lab assignment button
							echo "<div id='editLabAssign_Btn' style='float: left;";
							
							//check user type - only admin will see this button
							//check admin = 1, device lead = 2
							$displayUserArr = array("1","2");
							$display = " display: none;";
							
							foreach ($displayUserArr as $userType) {
								if ($_SESSION['user_type'] == $userType) {
									//check if this is external DL, if so, button will only show if this project is assigned to this DL
									if ($_SESSION['user_type'] != 2 OR ($_SESSION['user_type']==2 AND ($_SESSION['ext_lab'] == 0 OR $_SESSION['ext_lab'] == '' OR $current_device_lead==$current_user_id))) {
										$display = "";
										break;
									} 
								}
							}
							echo $display. "'>";


								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Edit Lab Assignment'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
							
							
							//update lab assignment button
								echo "<div id='updateLabAssign_Btn-" . (int)$current_project_id . "-" . (int)$current_phase . "' style='float: left; display: none;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Update Lab Assignment'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
							}
						echo "</td>";
						echo "<td class='odd' colspan='2' >";
							if (isset($totalLabs) AND $totalLabs > 1) {
							//edit scope override button
							echo "<div id='editScopeOverride_Btn' style='float: left;";
							
							//check user type - only admin will see this button
							//check admin = 1, device lead = 2
							$displayUserArr = array("1","2");
							$display = " display: none;";
							
							foreach ($displayUserArr as $userType) {
								if ($_SESSION['user_type'] == $userType) {
									//check if this is external DL, if so, button will only show if this project is assigned to this DL
									if ($_SESSION['user_type'] != 2 OR ($_SESSION['user_type']==2 AND ($_SESSION['ext_lab'] == 0 OR $_SESSION['ext_lab'] == '' OR $current_device_lead==$current_user_id))) {
										$display = "";
										break;
									} 
								}
							}
							echo $display. "'>";


								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Edit Scope Override'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
							
							
							//update scope override button
								echo "<div id='updateScopeOverride_Btn-" . (int)$current_project_id . "-" . (int)$current_phase . "' style='float: left; display: none;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Update Scope Override'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
							}
						echo "</td>";
						
						echo "<td class='center_b_r'>&nbsp;</td>";
					echo "</tr>";
				echo "</table>";
			echo "<br />";
			} 
		
		?>
		</div>
	</div>
</div>
<?php
}
?>
