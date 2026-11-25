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
$DB = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

//Variables for calculating the comment field width
$total_width = 975; //Total wide of the test results table.
$tc_name_width = 318; //300 + paddings width
$phase_width = 94; // 90 + padding width
$comment_width = 0;

/******************************* functions*****************************/
//function to calculate the comment field width
function get_comment_width($totalPhases) {
	//Getting the required variables to calculate the comment field width
	global $total_width;
	global $tc_name_width;
	global $phase_width;
	
	//Calculating the comment_width
	$phase_width_total = $phase_width* (($totalPhases > 5)? 5:$totalPhases);
	return $total_width - $tc_name_width - $phase_width_total;	
}

//function to output requirement under specific header id
function get_testcase ($headerID,$tcgSub,$tcgSubName,$project_id) {
	global $test_case_table;
	global $test_result_table;
	global $test_result_type_table;
	global $version_table;
	global $version_control_table;
	global $phase_table;
	global $current_version_id;
	global $resultCounter;
	global $versionList;
	global $max_phase_col;
	global $totalPhases;
	global $comment_width;
	global $tcg_subject_table;
	global $DB;
	global $DB_SECURE;
	
	//get all inscope test case for this header for all phases
	$sqlSELECT = "
		SELECT DISTINCT tcg_subject, subject_ref_id, header_id, tc.order_index, tc.version_control, tc.Version
			FROM {$test_case_table} AS tc
			WHERE 
					tc.tcg_subject = ? AND
					tc.tier >= ? AND
					tc.inscope_device_category LIKE ? AND
					tc.inscope_brands LIKE ? AND
					tc.ue_program = ? AND
					tc.header_id = ? AND
					(";

	// Append conditions for version control
	$versionConditions = [];
	foreach ($versionList as $ver_id) {
		$versionConditions[] = "tc.version_control LIKE ?";
	}
	$sqlSELECT .= implode(" OR ", $versionConditions) . ")
	ORDER BY tc.order_index";

	// Define the parameters and types
	$selectParams = [
		(int)$_POST["tcg_subject_id"], // tcg_subject
		(int)$_POST["tier_id"],        // tier
		"%," . $_POST["category_id"] . ",%", // inscope_device_category
		"%," . $_POST["brand_id"] . ",%",    // inscope_brands
		1,																	// ue_program
		(int)$headerID               // header_id
	];

	// Add version control parameters
	foreach ($versionList as $ver_id) {
		$selectParams[] = "%" . $ver_id . "%";
	}

	// Define parameter types
	$selectParamsType = "iissii" . str_repeat("s", count($versionList));

	// Execute the query
	$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

	//$resultCounter = 1;
	
	//get all rows into array first and loop through each row (workaround DB connection bug issue)
	$allRows = $result->findAll();

	//a test case (subject_ref_id) may have a row per version it existed in; only keep the row for the version currently being displayed
	$_rowsBySubjectRefID = [];
	foreach ($allRows AS $row) {
		$_rowsBySubjectRefID[$row['subject_ref_id']][] = $row;
	}

	$allRows = [];
	foreach ($_rowsBySubjectRefID AS $_subjectRefID => $_versionRows) {
		$_selectedRow = null;
		foreach ($_versionRows AS $_vRow) {
			if (strpos($_vRow['version_control'], ",".$current_version_id.",") !== false) {
				$_selectedRow = $_vRow;
				break;
			}
		}

		//no row matches the current version (e.g. retired test case); keep it visible using its most recent version, so previously captured results still display
		if ($_selectedRow === null) {
			foreach ($_versionRows AS $_vRow) {
				if ($_selectedRow === null OR $_vRow['Version'] > $_selectedRow['Version']) {
					$_selectedRow = $_vRow;
				}
			}
		}

		$allRows[] = $_selectedRow;
	}

	//restore display order by order_index
	usort($allRows, function($a, $b) {
		return $a['order_index'] <=> $b['order_index'];
	});

	foreach($allRows AS $_rowKey => $row) {
	//while($row = $result->findOne()){
		//check if this test case is inscope for current version
		$sqlSELECT = "
			SELECT test_case_id, subject_ref_id, test_case_name, header_id, related_tc_trp_id, related_tc_ref_id
			FROM {$test_case_table}
			WHERE subject_ref_id = ? 
				AND tcg_subject = ? 
				AND (";

		// Append conditions for version control
		$versionConditions = [];
		foreach ($versionList as $ver_id) {
			$versionConditions[] = "version_control LIKE ?";
		}
		$sqlSELECT .= implode(" OR ", $versionConditions) . ")
		ORDER BY Version DESC";

		// Define the parameters and types
		$selectParams = [
			(int)$row['subject_ref_id'], // subject_ref_id
			(int)$tcgSub                // tcg_subject
		];

		// Add version control parameters
		foreach ($versionList as $ver_id) {
			$selectParams[] = "%" . $ver_id . "%";
		}

		// Define parameter types
		$selectParamsType = "ii" . str_repeat("s", count($versionList));

		// Execute the query
		$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

		// Get the count of rows
		$count2 = $result2->getAffectedRows();

		$correctHeader = true;
		if ($count2 > 0) {
			$row2 = $result2->findOne();
			$test_case_id = $row2['test_case_id'];
			$test_case_tcg_id = $tcgSubName."-".$row2['subject_ref_id'];
			$test_case_subject_ref_id = $row2['subject_ref_id'];
			$test_case_name = $row2['test_case_name'];
			$test_case_related_tc_trp_id = $row2['related_tc_trp_id'];
			$test_case_related_tc_ref_id = $row2['related_tc_ref_id'];
			
			if ($row['header_id'] != $row2['header_id']) {
				$correctHeader = false;
			}
		}
		else {
			$test_case_id = "-1";
			$test_case_tcg_id = 'none';
			$test_case_subject_ref_id = 0;
			$test_case_name = 'n/a';
		}

		if ($correctHeader) {
			echo "<td id='tc_name__". $test_case_id ."__' class='testcase_name' style='width: 300px;white-space: normal;'><div style='word-wrap: break-word; width: 300px;font-weight: bold;'>". $test_case_tcg_id . "</div><div style='word-wrap: break-word;width: 300px;'>". $test_case_name ."</div></td>";
			
			//display all phases until current phase
			$sqlSELECT = "
				SELECT 
						p.phase_id, 
						p.display_name AS phase_name, 
						vc.version_id
				FROM 
						{$version_control_table} AS vc
				LEFT JOIN 
						{$phase_table} AS p ON p.phase_id = vc.phase_id
				WHERE 
						vc.project_id = ?
				ORDER BY 
						p.phase_order";

			// Define the parameters and types
			$selectParams = [(int)$project_id]; // project_id
			$selectParamsType = "i"; // Parameter type

			// Execute the query
			$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

			$comment = "";
			$current_result_id = "";
			$phaseCounter = 1;
			
			//get all rows into array first (work around DB connection bug issue)
			$_allPhasesResult_arr = $result2->findAll();
			//while($row2 = $result2->findOne()){
			foreach($_allPhasesResult_arr AS $_pResult_key => $row2) {
				//find test result for the current test case id in each phase
				$sqlSELECT = "
						SELECT 
								tr.result_type_id, 
								trt.display_name AS result_name, 
								tr.result_id, 
								tr.comment, 
								tc.version_control, 
								tr.test_case_id
						FROM 
								{$test_result_table} AS tr
						LEFT JOIN 
								{$test_result_type_table} AS trt ON tr.result_type_id = trt.result_type_id
						LEFT JOIN 
								{$test_case_table} AS tc ON tc.test_case_id = tr.test_case_id
						WHERE 
								tc.subject_ref_id = ? AND
								tc.tcg_subject = ? AND
								tr.project_id = ? AND
								tr.tcg_subject = ? AND
								tr.phase_id = ?
				";

				// Define the parameters and types
				$selectParams = [
						(int)$test_case_subject_ref_id, // subject_ref_id
						(int)$tcgSub,                  // tcg_subject
						(int)$project_id,              // project_id
						(int)$tcgSub,                  // tcg_subject again
						(int)$row2['phase_id']         // phase_id
				];
				$selectParamsType = "iiiii"; // Parameter types for the query

				// Execute the query
				$result3 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
				$_all_rows_result3 = $result->findAll();

				//is there any related test case?  If yes, try to fetch for past result on the related test case.
				if (!empty($test_case_related_tc_trp_id) AND !empty($test_case_related_tc_ref_id)) {
					$sqlSELECT = "
							SELECT 
									sub.display_name AS tcg_subject,
									tr.result_type_id, 
									trt.display_name AS result_name, 
									tr.result_id, 
									tr.comment, 
									tc.version_control, 
									tr.test_case_id
							FROM 
									{$test_result_table} AS tr
							LEFT JOIN 
									{$test_result_type_table} AS trt ON tr.result_type_id = trt.result_type_id
							LEFT JOIN 
									{$test_case_table} AS tc ON tc.test_case_id = tr.test_case_id
							LEFT JOIN 
									{$tcg_subject_table} AS sub ON sub.tcg_subject_id = tc.tcg_subject
							WHERE 
									tc.subject_ref_id = ? AND
									tc.tcg_subject = ? AND
									tr.project_id = ? AND
									tr.tcg_subject = ? AND
									tr.phase_id = ?
					";

					// Define parameters and types
					$selectParams = [
						(int)$test_case_related_tc_ref_id, // subject_ref_id
						(int)$test_case_related_tc_trp_id, // tcg_subject
						(int)$project_id,                  // project_id
						(int)$test_case_related_tc_trp_id, // tcg_subject again
						(int)$row2['phase_id']             // phase_id
					];
					$selectParamsType = "iiiii"; // Parameter types for the query

					// Execute the query
					$resultRelatedTC = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

					// Get the number of results
					$_result_count = $resultRelatedTC->getAffectedRows();

					if ($_result_count > 0) {
						$related_TC_result_found = true;
					}
					else {
						$related_TC_result_found = false;
					}
				}
				else {
					$related_TC_result_found = false;
				}
				
				echo "<td ";

				//if more than max_phase_cols, hide it
				if (($totalPhases - $phaseCounter) > $max_phase_col-1) {
					//if ($result3->getAffectedRows() OR $related_TC_result_found)
					if (!empty($_all_rows_result3) OR $related_TC_result_found)	
						//For general results (pass, fail, n/a, etc.)
						echo " style='display: none;' ";
					else 
						//For "Not In Scope"
						echo " style='display: none;font-size: 8pt;color: #999999;'"; 
				}
				
				//if result exist, display result
				if (!empty($_all_rows_result3)) {
				//if ($result3->getAffectedRows()) {
					//$row3 = $result3->findOne();	
					$row3 = array_pop($_all_rows_result3);
					//if is current phase, result is selectable
					if ($row2['phase_id']==$_POST['phase_id']) {
						echo "id='". $row3['result_id'] ."-".$test_case_id."-". $resultCounter ."-' class='currentResult_selectable'>";
						$resultCounter = $resultCounter+1;
						$prevResult = false;
					}
					else {
						echo " class='prevResult'>";
						$prevResult = true;
					}
					
					echo "<span id='resultSpan_" . (int)$row3['result_id'] . "' class='result_" . (int)$row3['result_type_id'] . "'>" . htmlspecialchars($row3['result_name'] ?? '', ENT_QUOTES, 'UTF-8');
					//if this is prev phases, check version difference
					if ($prevResult) {
						if ($row2['version_id'] != $current_version_id) {
							if (strpos($row3['version_control'],",".$row2['version_id'].",") !== false AND strpos($row3['version_control'],",".$current_version_id.",") === false ) { 
								echo "<div id='tc_name-__". $row3['test_case_id'] ."-' class='ver_dif' style='display: inline; padding-left: 2px;'>*</div>";
							}
						}
					}
					echo "</span></td>";
					if ($row3['comment'] != "") {
						$comment .= "[" . htmlspecialchars($row2['phase_name'] ?? '', ENT_QUOTES, 'UTF-8') . "] - " . htmlspecialchars(stripcslashes($row3['comment']), ENT_QUOTES, 'UTF-8') . "<br/>";
					}
					$current_result_id = $row3['result_id'];
				}
				elseif($row2['phase_id'] != $_POST['phase_id'] AND $related_TC_result_found){ //if result exist on related Test case, display it with the related test case ID.  Will never display related result on current phase
				
					$rowRelatedTC = $resultRelatedTC->findOne();

					//result will not be selectable (never display current phase)
					echo " class='prevResult'>";
										
					echo "<span id='resultSpan_" . (int)$rowRelatedTC['result_id'] . "' class='result_" . (int)$rowRelatedTC['result_type_id'] . "'>" . htmlspecialchars($rowRelatedTC['result_name'] ?? '', ENT_QUOTES, 'UTF-8');
					//check version difference
					if ($row2['version_id'] != $current_version_id) {
						if (strpos($rowRelatedTC['version_control'],",".$row2['version_id'].",") !== false AND strpos($rowRelatedTC['version_control'],",".$current_version_id.",") === false ) { 
							echo "<div id='tc_name-__". $rowRelatedTC['test_case_id'] ."-' class='ver_dif' style='display: inline; padding-left: 2px;'>*</div>";
						}
					}
					
					echo "</span>";
					
					//display related testcase id
					echo "<br>(" . htmlspecialchars($rowRelatedTC['tcg_subject'] ?? '', ENT_QUOTES, 'UTF-8') . "-" . htmlspecialchars((string)$test_case_related_tc_ref_id, ENT_QUOTES, 'UTF-8') . ")";
					
					echo "</td>";
					if ($rowRelatedTC['comment'] != "") {
						$comment .= "[" . htmlspecialchars($row2['phase_name'] ?? '', ENT_QUOTES, 'UTF-8') . "] - " . htmlspecialchars(stripcslashes($rowRelatedTC['comment']), ENT_QUOTES, 'UTF-8') . "<br/>";
					}
					$current_result_id = $rowRelatedTC['result_id'];
					
				}
				else {	//result doesnt exist for this test case
					if ($row2['phase_id']==$_POST['phase_id'])
						echo " id='not_in_scope-".$test_case_id ."'"; 
					echo " class='prevResult' style='font-size: 8pt;color: #999999;'>";
					if ($_POST["totalTC"] == 'v' AND $row2['phase_id']==$_POST['phase_id'])
						echo "</td>";
					else
						echo "Not in Scope</td>";
				}
				
				$phaseCounter = $phaseCounter + 1;
				if($row2['phase_id']==$_POST['phase_id']) 
					break;
			}
			echo "<td class='comment_field'><div id='comment-". $current_result_id ."_' style='width: ".$comment_width."px;'>". nl2br($comment) ."</div></td>";
			echo "</tr>";
		}
	}
}

//function check header active or not
function check_header_active($header_id, $project_id) {
	global $test_result_table;
	global $test_case_table;
	global $trpms_header_table;
	global $versionList;
	global $DB;
	global $DB_SECURE;
	
	//get all inscope test case for this tcg subject for all phases
	$sqlSELECT = "
			SELECT DISTINCT 
				tcg_subject, 
				subject_ref_id,
				order_index
			FROM 
				{$test_case_table}
			WHERE 
				tcg_subject = ? AND
				tier >= ? AND
				inscope_device_category LIKE ? AND
				inscope_brands LIKE ? AND
				ue_program = ? AND
				header_id = ? AND
				(
	";

	// Dynamically append placeholders for `version_control`
	$versionPlaceholders = implode(' OR ', array_fill(0, count($versionList), "version_control LIKE ?"));
	$sqlSELECT .= $versionPlaceholders . "
			)
			ORDER BY 
				order_index
	";

	// Build parameters
	$selectParams = [
			(int)$_POST["tcg_subject_id"],  // tcg_subject
			(int)$_POST["tier_id"],         // tier
			"%,{$_POST["category_id"]},%",  // inscope_device_category
			"%,{$_POST["brand_id"]},%",     // inscope_brands
			1,                              // ue_program
			(int)$header_id                 // header_id
	];

	// Add dynamic version parameters
	foreach ($versionList as $ver_id) {
		$selectParams[] = "%{$ver_id}%"; // version_control LIKE
	}

	// Define parameter types
	$selectParamsType = "iissii" . str_repeat("s", count($versionList));

	// Execute query
	$resultTCCheck = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

	// Get row count
	$countTCCheck = $resultTCCheck->getAffectedRows();

	if ($countTCCheck > 0) {
		return true;
	}
	else {
		//check if there are any headers under this header
		$sqlSELECT = "
				SELECT header_id 
				FROM {$trpms_header_table} 
				WHERE parent_id = ?
		";

		// Define parameters
		$selectParams = [(int)$header_id]; // Ensure `header_id` is cast to an integer

		// Execute query using prepared statements
		$resultHeaderCheck = $DB_SECURE->query($sqlSELECT, $selectParams, "i");

		// Get row count
		$countHeaderCheck = $resultHeaderCheck->getAffectedRows();
		$childHeaders = $resultHeaderCheck->findAll();

		if ($countHeaderCheck > 0) {
			foreach($childHeaders AS $row) {
				$activeHeader = check_header_active($row['header_id'],$project_id);
				
				if ($activeHeader) 
					return true;
			}
		}
		else
			return false;
			
		return false;
	}
}

//function to get header levels
function get_subject_tc_n_header($tcgSub,$tcgSubName,$parentID,$id_prefix,$outputType,$currentHeader,$selfHeaderID,$project_id,$phaseCounter) {
	global $trpms_verion_table;
	global $trpms_test_case_table;
	global $trpms_header_table;
	global $brand_table;
	global $category_table;
	global $trpms_multibrand_table;
	global $DB;
	global $DB_SECURE;
	
	//if outputType=1, output requirements that are not under any header
	if ($outputType==1 AND $parentID==0 AND $currentHeader != -1) {
		get_testcase(0,$tcgSub,$tcgSubName,$project_id);
	}
	
	//look into all headers
	$sqlSELECT = "
			SELECT * 
			FROM {$trpms_header_table}
			WHERE subject_id = ? 
				AND parent_id = ?
			ORDER BY header_index
	";

	// Define parameters
	$selectParams = [(int)$tcgSub, (int)$parentID]; // Cast both to integers for type safety
	
	// Execute query using prepared statements
	$result = $DB_SECURE->query($sqlSELECT, $selectParams, "ii");
	$resultData = $result->findAll();
	// Get row count
	$count = $result->getAffectedRows();
	
	$header_counter = 1;
	if ($count > 0) {
		foreach($resultData as $row){
			//check if there are any test case under this header, if not, then dont display
			$headerActive = check_header_active($row['header_id'],$project_id);
			//$headerActive = true; //always display header in editing mode
			if ($headerActive) {
				//display header ID (auto increment)	[section_id] - [header text]
				$header_id = $id_prefix.$header_counter;
				//display header text
				$header = $row['header_name'];
				
				//Output type
				//case 1 - echo header and test cases
				//case 2 - echo as drop down options
				//case 3 - echo as drop down option without itself ($selfHeaderID)
				if ($outputType == 1) {
					//output header
					echo "<tr >";
						//testcase/header
						echo "<td class='reqHeader' style='font-size: ";
							if ($id_prefix == "") {
								echo "13pt;";
							} 
							else {
								echo "11pt;";
							}
						echo "' colspan='". ($phaseCounter+2) ."'><div id='section_header_number-".$row['header_id'] ."' style='display: inline;'>". $header_id. "</div> - ". $header ."</td>";
					echo "</tr>";	
					
					//look for testcase under this header
					get_testcase($row['header_id'],$tcgSub,$tcgSubName,$project_id);
					
				}
				else {
					if ($outputType != 3 OR $row['header_id']!= $selfHeaderID) {
						//output drop down choices
						echo "<option value='". $row['header_id'] ."'";
							if ($currentHeader == $row['header_id'])
								echo " selected='selected'";
						echo ">". $header_id ." - ". $header ."</option>";
					}
				}
				
				/************************************************/	
				if ($outputType != 3 OR $row['header_id']!= $selfHeaderID) {
					//check if child exist
					$sqlSELECT = "
							SELECT * 
							FROM {$trpms_header_table}
							WHERE subject_id = ?
							AND parent_id = ?
					";

					// Define parameters
					$selectParams = [(int)$tcgSub, (int)$row['header_id']]; // Cast to integers for type safety

					// Execute query using prepared statements
					$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, "ii");

					// Get row count
					$child_count = $result2->getAffectedRows();

					//if child exist, loop get_subject_header to get children 
					if ($child_count > 0) {
						$new_id_prefix = $id_prefix.$header_counter.".";
						get_subject_tc_n_header($tcgSub,$tcgSubName,$row['header_id'],$new_id_prefix,$outputType,$currentHeader,$selfHeaderID,$project_id,$phaseCounter);
					}
				}
				$header_counter++;
			}
		}
	}

}
/****************************** function ends **************************/

//enable specific test case
if ($_POST['totalTC']=='enableTestCase') {
	$insertSQL = "
			INSERT INTO {$test_result_table} 
			(project_id, test_case_id, tcg_subject, phase_id, date_created)
			VALUES (?, ?, ?, ?, ?)
	";

	// Define parameters
	$insertParams = [
		(int)$_POST['project_id'],
		(int)$_POST['testcase_id'],
		(int)$_POST['tcg_subject_id'],
		(int)$_POST['phase_id'],
		date("Y-m-d H:i:s")
	];
	
	if (!$DB_SECURE->query($insertSQL, $insertParams, "iiiis")){
		die('Error: ' . $DB_SECURE->getError());
	}
	else {
		echo "added";
	}
}
else {

	//START TESTING: if no result in result_table, then create results
	//if ($_POST["totalTC"]==0 AND $_POST["totalTC"] != 'v') {
	if ($_POST["totalTC"] != 'v') {
		//handle 'back<->forward' navigation
		//check for existing test cases
		$sqlSELECT = "
				SELECT result_id
				FROM {$test_result_table}
				WHERE project_id = ? 
					AND phase_id = ? 
					AND tcg_subject = ?
		";

		// Define parameters
		$selectParams = [
			(int)$_POST['project_id'],
			(int)$_POST['phase_id'],
			(int)$_POST['tcg_subject_id']
		];

		// Execute query using prepared statements
		$result = $DB_SECURE->query($sqlSELECT, $selectParams, "iii");
		$count = $result->getAffectedRows();

				
		/*//if no existing test result, create
		if ($count ==0 )*/ 
		
		#we check and see if we need to create any new test results based on the scope of test cases
		// Prepare insert SQL statement
		$insertSQL = "
			INSERT INTO {$test_result_table} 
			(project_id, test_case_id, tcg_subject, phase_id, date_created, date_modified) 
			VALUES (?,?,?,?,?,?)";

		$insertParams = [];
		//$insertParamsType = [];

		//get all inscope test case for this tcg subject
		$sqlSELECT = "
				SELECT 
					test_case_id, 
					subject_ref_id, 
					inscope_phases, 
					version_control
				FROM {$test_case_table}
				WHERE tcg_subject = ? 
					AND tier >= ?
					AND inscope_device_category LIKE ?
					AND inscope_brands LIKE ?
					AND ue_program = ?
					AND version_control LIKE ?
		";

		$selectParams = [
			(int)$_POST["tcg_subject_id"],						// tcg_subject
			(int)$_POST["tier_id"],										// tier
			'%,' . $_POST["category_id"] . ',%',			// category
			'%,' . $_POST["brand_id"] . ',%',					// brand
			1,																				// ue_program					
			'%,' . $_POST["latest_version"] . ',%' 		// version_control	
		];

		$selectParamsType = 'iissis';

		//check if this project is a MB project with MB scope
		$sqlSELECT2 = "
				SELECT project_id
				FROM {$mb_relation_table}
				WHERE project_id = ? 
				AND mb_active = ?
		";

		$selectParams2 = [
			(int)$_POST['project_id'],	// project_id
			1														// mb_active				
		];

		$selectParamsType2 = 'ii';
		
		$resultTemp = $DB_SECURE->query($sqlSELECT2, $selectParams2, $selectParamsType2);
		$countTemp = $resultTemp->getAffectedRows();
		
		if ($countTemp > 0 ) {
			$sqlSELECT .= " AND multibrand_option <> ?";
			$selectParams[] = 2;
			$selectParamsType .= 'i';
		}
		$sqlSELECT .= " ORDER BY subject_ref_id, Version DESC";
		$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
		$resultData = $result->findAll();
		$counter = 0;
		$insertSubRefID = array();
		
		// Check for scope override
		$sqlSELECT = "
				SELECT scope_override
				FROM {$lab_assignment_table}
				WHERE project_id = ? 
					AND phase_id = ?
		";
		$selectParams = [
			(int)$_POST['project_id'], // project_id 
			(int)$_POST['phase_id']   // phase_id
		];

		$selectParamsType = 'ii';
		
		$resultTemp = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
		$rowTemp = $resultTemp->findOne();
		
		$scopeOverride = explode(',',$rowTemp['scope_override']);
		$scope_override_id = 0;
		foreach ($scopeOverride AS $_subject) {
			$tempArr = explode('-',$_subject);
			if ($_POST["tcg_subject_id"] == $tempArr[0]) {
				$scope_override_id = $tempArr[1];
				break;
			}
		}	
		
		//get all existing test results from current phase			
		$_current_phase_test_results = get_tcg_subject_test_results_in_phase($_POST["tcg_subject_id"],$_POST['project_id'],$_POST['phase_id']);

		foreach ($resultData as $row) {

			//check if it is inscope for current version
			$inscope = strpos($row['version_control'],",".$_POST["latest_version"].",");
			if ($inscope !== false) {
				//check if this test case is in current phase
				if ($scope_override_id == 0) {
					$inscope = strpos($row['inscope_phases'], ",".$_POST["scope_id"] .",");
				}
				else {
					$inscope = strpos($row['inscope_phases'], ",".$scope_override_id .",");
				}
			}
			//test case not in scope for this phase
			if ($inscope === false){
				//check if previous iteration has fails or not, if so, test case inscope for this iteration
				$sqlSELECT = "
						SELECT 
							tr.result_type_id, 
							tr.phase_id, 
							tc.subject_ref_id
						FROM {$test_result_table} AS tr
						LEFT JOIN {$phase_table} AS ph ON ph.phase_id = tr.phase_id
						LEFT JOIN {$test_case_table} AS tc ON tc.test_case_id = tr.test_case_id
						WHERE tr.project_id = ?
							AND (tr.test_case_id = ? OR (tc.subject_ref_id = ? AND tc.tcg_subject = ?))
						ORDER BY ph.phase_order DESC
				";

				$sqlParams = [
					(int)$_POST['project_id'],  // project_id
					(int)$row['test_case_id'],  // test_case_id
					(int)$row['subject_ref_id'], // subject_ref_id
					(int)$_POST['tcg_subject_id'] // tcg_subject
				];

				$sqlParamsType = "iiii";  // Integer type for all parameters

				$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$count = $result2->getAffectedRows();
				
				//if test result exist in previous phases
				if ($count > 0) {
					$found = false;
					$resultData2 = $result2->findAll();
					foreach($result2 as $row2) {
						//if is VR test result, skip it
						if ($row2['phase_id']==1) {
							$found = true;
							break;
						}
						elseif ($row2['result_type_id']==2 OR $row2['result_type_id']==4 OR $row2['result_type_id']==null OR $row2['result_type_id']=='') { //if result= fail, then create test case for this phase
							//check if test result already created for this subject_ref_id
							if (!in_array($row2['subject_ref_id'],$insertSubRefID)) {
								#check if we already have this test case result created?  If no, then we create it
								if (!isset($_current_phase_test_results[$row['subject_ref_id']])) {
									$counter = $counter + 1;
									
									$insertParams[] = [
										(int)$_POST['project_id'],
										(int)$row['test_case_id'],
										(int)$_POST['tcg_subject_id'],
										(int)$_POST['phase_id'],
										date("Y-m-d H:i:s"),
										date("Y-m-d H:i:s")
									];

									//$insertParamsType[] = 'iiiis';
		
									array_push($insertSubRefID,$row2['subject_ref_id']);
								}
							}
							$found = true;
							break;
						}	//if pass or n/a, then skip this test case and stop checking
						elseif ($row2['result_type_id']==1 OR $row2['result_type_id']==3){	//if result=pass, then stop checking
							$found = true;
							break;
						}
					}
					
					//if informative or undetermined for all of the past phases, then create test case
					if (!$found) {
						if (!in_array($row['subject_ref_id'],$insertSubRefID)) {
							#check if we already have this test case result created?  If no, then we create it
							if (!isset($_current_phase_test_results[$row['subject_ref_id']])) {
								$counter = $counter + 1;
								
								$insertParams[] = [
									(int)$_POST['project_id'],
									(int)$row['test_case_id'],
									(int)$_POST['tcg_subject_id'],
									(int)$_POST['phase_id'],
									date("Y-m-d H:i:s"),
									date("Y-m-d H:i:s")
								];

								//$insertParamsType[] = 'iiiis';

								array_push($insertSubRefID,$row['subject_ref_id']);
							}
						}							
					}
				}
			}
			else {	//test case inscope for this phase
				
				if (!in_array($row['subject_ref_id'],$insertSubRefID)) {
					#check if we already have this test case result created?  If no, then we create it
					if (!isset($_current_phase_test_results[$row['subject_ref_id']])) {
						$counter = $counter + 1;				
						
						$insertParams[] = [
							(int)$_POST['project_id'],
							(int)$row['test_case_id'],
							(int)$_POST['tcg_subject_id'],
							(int)$_POST['phase_id'],
							date("Y-m-d H:i:s"),
							date("Y-m-d H:i:s")
						];

						$insertParamsType[] = 'iiiiss';
						
						array_push($insertSubRefID,$row['subject_ref_id']);
					}
				}
			}
		}
		if ($counter > 0) {
			
			//insert all rows
			$insertParamsType = 'iiiiss';
			// echo "<pre>";
			// echo $insertSQL;
			// var_dump($insertParams);
			// exit;
			$stmt = $DB_SECURE->prepare_only($insertSQL);
			
			foreach($insertParams AS $_dataArr) {
				$stmt->bind_param($insertParamsType, ...$_dataArr);
				$stmt->execute();
			}
			
			/*
			// Flattening the params array
			$allInsertParams = [];
			foreach ($params as $row) {
				$insertParams = array_merge($insertParams, $row);
			}		

			// Flattening the paramsType array
			$allInsertParamsType = implode('', $paramsType);  // Combine all types into a single string

			if (!$DB_SECURE->query($insertSQL, $allInsertParams, $allInsertParamsType)){
				die('Error: ' . $DB_SECURE->getError());
			}
			else { */
			{
				//log changes - Created test cases for this test area
				$sqlSELECT = "
						SELECT display_name 
						FROM {$phase_table} 
						WHERE phase_id = ?
				";
				
				$sqlParams = [(int)$_POST['phase_id']];  // phase_id as an integer
				$sqlParamsType = "i";  // Parameter type is integer
				
				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$row = $result->findOne();  // Fetch the single result
				$phase_name = $row['display_name'];  // Extract the display_name
		
				$sqlSELECT = "
						SELECT display_name 
						FROM {$tcg_subject_table} 
						WHERE tcg_subject_id = ?
				";

				$sqlParams = [(int)$_POST['tcg_subject_id']];  // tcg_subject_id as an integer
				$sqlParamsType = "i";  // Parameter type is integer

				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$row = $result->findOne();  // Fetch the single result
				$tcg_subject_name = $row['display_name'];  // Extract the display_name

				$updateSQL = "
						INSERT INTO {$changes_log_table} 
						(table_name, project_id, phase, user, transaction_type, details, date) 
						VALUES (?, ?, ?, ?, ?, ?, ?)
				";

				$updateParams = [
					$test_result_table,              // table_name
					(int)$_POST['project_id'],       // project_id
					(int)$_POST['phase_id'],         // phase_id
					(int)$current_user_id,           // user
					1,                               // transaction_type (assuming it's a constant value)
					"Created {$counter} test cases for phase={$phase_name}, Test Area={$tcg_subject_name}", // details
					date("Y-m-d H:i:s")             // date
				];

				$updateParamsType = "siiiiss";  // String, Integer, Integer, Integer, Integer, String, String
				
				if (!$DB_SECURE->query($updateSQL, $updateParams, $updateParamsType))
				{
					die('Error: '. $DB_SECURE->getError());
				}
			}
		}
	}

		//get project info
		$sqlSELECT = "
				SELECT 
						p.project_name, 
						p.model_number, 
						p.project_folder, 
						v.display_name AS vendor_name, 
						t.display_name AS tier_name, 
						b.display_name AS brand_name, 
						u.display_name AS project_prime_name, 
						u.fname AS project_prime_fname, 
						ph.display_name AS phase_name, 
						ph.phase_order AS phase_order, 
						ts.display_name AS tcg_subject_name, 
						p.phase_id AS phase_id,
						p.project_prime_id
				FROM {$project_table} AS p
				JOIN {$vendor_table} AS v ON p.vendor_id = v.vendor_id
				JOIN {$tier_table} AS t ON p.realization_tier_id = t.realization_tier_id
				JOIN {$brand_table} AS b ON p.brand_id = b.brand_id
				JOIN {$user_table} AS u ON p.project_prime_id = u.user_id
				JOIN {$phase_table} AS ph ON p.phase_id = ph.phase_id
				JOIN {$tcg_subject_table} AS ts ON ts.tcg_subject_id = ?
				WHERE p.project_id = ?
		";

		$sqlParams = [
				(int)$_POST['tcg_subject_id'],   // tcg_subject_id as integer
				(int)$_POST['project_id']        // project_id as integer
		];

		$sqlParamsType = "ii";  // Integer for tcg_subject_id and project_id

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$row = $result->findOne();  // Fetch the first result

		$current_phase_order = $row['phase_order']; //current phase's phase order number
		$current_project_prime = $row['project_prime_id'];
		$tcgSubName = $row['tcg_subject_name'];
		echo "<div id='validationSummary'>";
			echo "<div id='content-list-wrapper'>";
				echo "<div id='content-list' style='position: relative;'>";
					//store hidden info for js use
					echo "<div id='project_id' style='display: none;'>" . (int)$_POST['project_id'] . "</div>";
					echo "<div id='tcg_subject_id' style='display: none;'>" . (int)$_POST['tcg_subject_id'] . "</div>";
					echo "<div id='phase_id' style='display: none;'>" . (int)$_POST['phase_id'] . "</div>";
					echo "<table class='projectInfo' cellspacing='0'>";
						echo "<thead>";
							echo "<th class='center_l'>&nbsp;</th>";
							echo "<th class='project_name' colspan='3'><span class='separator'>" . htmlspecialchars($row['vendor_name'] ?? '', ENT_QUOTES, 'UTF-8') . " " . htmlspecialchars($row['project_name'] ?? '', ENT_QUOTES, 'UTF-8');
							//display model number
							echo " (" . htmlspecialchars($row['model_number'] ?? '', ENT_QUOTES, 'UTF-8') . ")";
							echo " - " . htmlspecialchars($row['brand_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</span> " . htmlspecialchars($row['tcg_subject_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</th>";
							echo "<th class='project_name' colspan='2' >";
								//Test Result Summary Table
								echo "<div id='test_result_summary_Btn-" . (int)$_POST['project_id'] . "-pid-" . (int)$_POST['tcg_subject_id'] . "-tid-" . (int)$_POST['phase_id'] . "-phid' style='float: right;'>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Test Result Summary'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";
								//Back to Test Areas List
								echo "<div id='validation-" . (int)$_POST['project_id'] . "' style='float: right;'>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Back to Test Areas List'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";

							echo "</th>";
							echo "<th class='center_r'>&nbsp;</th>";
						echo "</thead>";
						echo "<tbody>";
							echo "<tr class='fixed_data'>";
								echo "<td class='center_l'>&nbsp;</td>";
												
								//tier
								echo "<td class='even' width='180'><span class='separator'>Tier</span> ";
								echo htmlspecialchars($row['tier_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
								
								//Phase
								echo "<td class='even' width='130'><span class='separator'>Phase</span> ";
								echo "<span id='phase_name'>" . htmlspecialchars($row['phase_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</span></td>";
								
								//Project Prime
								echo "<td class='even' width=''><span class='separator'>Device Lead</span> ";
								echo htmlspecialchars($row['project_prime_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
								
								$sqlSELECT = "
										SELECT sw, hw 
										FROM {$version_control_table} 
										WHERE project_id = ? 
										AND phase_id = ?
								";
								
								$sqlParams = [
									(int)$_POST['project_id'],    // project_id as integer
									(int)$row['phase_id']         // phase_id as integer
								];
								
								$sqlParamsType = "ii";  // Integer for project_id and phase_id
								
								$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
								$count = $result2->getAffectedRows();  // Get the number of rows returned
						
								if ($count > 0) {
									$row2 = $result2->findOne();
									if ($row2['sw'] == '') 
										$sw = 'n/a';
									else
										$sw = $row2['sw'];
										
									if ($row2['hw'] == '')
										$hw = 'n/a';
									else
										$hw = $row2['hw'];
								}
								else {
									$sw = "n/a";
									$hw = "n/a";
								}
								
								//is this MB project? if yes, we want to pull the Primary brand SW/HW
								//check if this is primary brand
								$sqlSELECT = "
										SELECT primary_project_id 
										FROM {$mb_relation_table} AS mb
										WHERE mb.project_id = ? 
										AND mb.mb_active = ?
								";

								$sqlParams = [
									(int)$_POST['project_id'],  // project_id as integer
									1, 													// mb_active as integer
								];

								$sqlParamsType = "ii";  // Integer for project_id

								$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
								$countTemp = $resultTemp->getAffectedRows();  // Get the number of rows returned

								if ($countTemp < 1 ) {
									$_scope_type = "Primary";						
								}
								else {
									$rowTemp = $resultTemp->findOne();
									$_scope_type = "MB";
									$_primary_project_id = $rowTemp['primary_project_id'];
									
									#pull primary project data for SW/HW/Details
									$sqlSELECT = "
											SELECT vc.sw, vc.hw
											FROM {$version_control_table} AS vc
											LEFT JOIN {$version_table} AS v ON v.version_id = vc.version_id
											WHERE vc.project_id = ? 
											AND vc.phase_id = ?
									";

									$sqlParams = [
										(int)$_primary_project_id,  // project_id as integer
										(int)$row['phase_id']       // phase_id as integer
									];

									$sqlParamsType = "ii";  // Both parameters are integers

									$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
									$countTemp = $resultTemp->getAffectedRows();  // Get the number of rows returned

									if ($countTemp < 1) {
										$_primary_project_sw = "n/a";
										$_primary_project_hw = "n/a";
									}
									else {
										$rowTemp = $resultTemp->findOne();
										
										$_primary_project_sw = $rowTemp['sw'];
										$_primary_project_hw = $rowTemp['hw'];
										
										if ($_primary_project_sw == ""){
											$_primary_project_sw = "n/a";
										}
										
										if ($_primary_project_hw == ""){
											$_primary_project_hw = "n/a";
										}
									}						
								}	
							
								//SW
								echo "<td class='even' width=''><span class='separator'>Software ver:</span> ". $sw;
								if ($_scope_type=="MB") {
									echo "[Primary: ".$_primary_project_sw ."]";
								}
								echo "</td>";
								
								//HW
								echo "<td class='even' width=''><span class='separator'>Hardware ver:</span> ". $hw;
								if ($_scope_type=="MB") {
									echo "[Primary: ".$_primary_project_hw ."]";
								}
								echo "</td>";
								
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
							echo "<tr class='fixed_data'". $display .">";
								echo "<td class='center_l'>&nbsp;</td>";
							
								//Project Folder
								echo "<td class='even' colspan='5'><span class='separator'>Project Folder</span>&nbsp;" . htmlspecialchars($row['project_folder'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
								
								echo "<td class='center_r'>&nbsp;</td>";
							echo "</tr>";		
							echo "<tr class='input_data'>";
								echo "<td class='center_l'>&nbsp;</td>";
								//testing info
								
								//check user type
								$sqlSELECT = "
										SELECT lab_assignment 
										FROM {$lab_assignment_table} 
										WHERE project_id = ? 
											AND phase_id = ?
								";

								$sqlParams = [
									(int)$_POST['project_id'],  // project_id as integer
									(int)$_POST['phase_id']     // phase_id as integer
								];

								$sqlParamsType = "ii";  // Both parameters are integers

								$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
								$count = $result2->getAffectedRows();  // Get the number of rows returned

								//display result row if is correct lab assignment
								if ($count > 0){
									$row2 = $result2->findOne();

									if (($current_project_prime!=$_SESSION['trp_user_id']) AND (strpos($row2['lab_assignment'], ",".$_POST['tcg_subject_id']."-".$_SESSION['user_type'].",") === false) )
											$show = false;
										else
											$show = true;
								}
								else
									$show = false;

								echo "<td class='even' colspan='5'>";
								if ($show) {
									//check previous device info from same user
									$sqlSELECT = "
											SELECT sw_ver, hw_ver, MIN, IMEI
											FROM {$test_result_table}
											WHERE tester_id = ?
												AND project_id = ?
												AND tcg_subject = ?
												AND phase_id = ?
											ORDER BY date_modified DESC
									";

									$sqlParams = [
											(int)$current_user_id,        // tester_id as integer
											(int)$_POST['project_id'],    // project_id as integer
											(int)$_POST['tcg_subject_id'],// tcg_subject as integer
											(int)$_POST['phase_id']       // phase_id as integer
									];

									$sqlParamsType = "iiii";  // All parameters are integers

									$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
									$count = $result->getAffectedRows();  // Get the number of rows returned

									if ($count >= 1) {
										$row = $result->findOne();
										$lastSW = htmlspecialchars($row['sw_ver'], ENT_QUOTES);
										$lastHW = htmlspecialchars($row['hw_ver'], ENT_QUOTES);
										$lastMIN = $row['MIN'];
										$lastIMEI = $row['IMEI'];
									}
									else {
										$lastSW = "";
										$lastHW = "";
										$lastMIN = "";
										$lastIMEI = "";
									}
									//sw ver
									echo "<span class='separator'>Software Ver: ";
									echo "<input id='sw' type='text' value='". $lastSW ."'>";
									echo "</span>";
									
									//hw ver
									echo " <span class='separator'>Hardware Ver: ";
									echo "<input id='hw' type='text' value='". $lastHW ."'>";
									echo "</span>";
									
									//MIN
									echo " <span class='separator'>MIN: ";
									echo "<input id='MIN' type='text' maxlength='10' size='10' value='". $lastMIN ."'>";
									echo "</span>";
									
									//IMEI
									echo " <span class='separator_n'>IMEI: ";
									echo "<input id='IMEI' type='text' maxlength='15' size='15' value='". $lastIMEI ."'>";
									echo "</span>";
								}
								
								//Tester's comment
								echo " <div id='showComment_Btn' style='float: right; cursor: pointer;color: #49166D;padding-top: 3px;'>Show Comment [+]";
								echo "</div>";
								
								echo "</td>";
								echo "<td class='center_r'>&nbsp;</td>";
							echo "</tr>";
							echo "<tr id='comment_tr' style='display: none;'>";
								echo "<td class='center_l'>&nbsp;</td>";
								echo "<td class='even' colspan='5'>";
									echo "<div id='comment_area'></div>";
								echo "</td>";
								echo "<td class='center_r'>&nbsp;</td>";
							echo "</tr>";
						echo "</tbody>";
						echo "</table>";
						
						//test case result list
						echo "<table id='testResult' class='testResult_header' cellspacing='0'>";
							echo "<thead>";
								echo "<th class='resultCol' style='width: 300px;padding: 2px 2px 2px 10px;'><div style='float: left; width: 280px;'>Test Case ID/Name</div>";
								
								//Only count phases rendered through the selected phase, not later project phases.
								$sqlSELECT = "
										SELECT p.display_name AS phase_name, p.phase_id, v.display_name AS version_name, v.version_id
										FROM {$version_control_table} AS vc
										LEFT JOIN {$phase_table} AS p ON p.phase_id = vc.phase_id
										LEFT JOIN {$version_table} AS v ON v.version_id = vc.version_id
										WHERE vc.project_id = ?
										ORDER BY p.phase_order
								";

								$sqlParams = [
									(int)$_POST['project_id']  // project_id as integer
								];

								$sqlParamsType = "i";  // project_id is an integer

								$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
								$displayPhases = [];
								foreach ($result->findAll() as $row) {
									$displayPhases[] = $row;
									if ($row['phase_id'] == $_POST['phase_id']) {
										break;
									}
								}

								$totalPhases = count($displayPhases);
								$comment_width = get_comment_width($totalPhases);
								
								//show previous phase button
								if ($totalPhases > $max_phase_col)
									echo "<div id='showPrevPhaseDIV' class='phaseControl' style='float: right;cursor: pointer;'><a id='showPrevPhase' >&#9668;</a></div>";
									
								echo "<div class='clear'></div></th>";
								
								//display all phases until current phase
								$phaseCounter = 1;
								
								foreach($displayPhases as $row){
									
									echo "<th class='resultCol'";
										//hide columns if exceed maximum display cols "max_phase_col"
										if (($totalPhases - $phaseCounter) > $max_phase_col-1)
											echo " style='display: none;'";
									
									//display phase name and version name
									echo ">" . htmlspecialchars($row['phase_name'] ?? '', ENT_QUOTES, 'UTF-8') . "<br />(" . htmlspecialchars($row['version_name'] ?? '', ENT_QUOTES, 'UTF-8') . ")</th>";
									$phaseCounter = $phaseCounter+1;
									
									//stop when reaches current phase
									if ($row['phase_id']==$_POST['phase_id']) {
										$current_version_id = $row['version_id'];
										break;
									}
								}
								echo "<th >";
								
								//show next phase button
								echo "<div id='showNextPhaseDIV' class='phaseControl' style='float: left;display: none;width: 15px;cursor: pointer;'><a id='showNextPhase' >&#9658;</a></div>";
								echo "<div style='float: right; width: 40%;color: #49166D;text-align: right;'>.</div><div style='float: right;'>Comments</div></th>";
							echo "</thead>";
						echo "</table>";
						echo "<DIV id='testResult_overflow' style='position: relative;'>";
							echo "<table id='testResult_body' class='testResult_body' width='100%'>";
								echo "<body>";
									//get all versions used for this project
									$sqlSELECT = "
											SELECT DISTINCT version_id
											FROM {$version_control_table}
											WHERE project_id = ?
											ORDER BY version_id
									";

									$sqlParams = [
										(int)$_POST['project_id']  // project_id as integer
									];

									$sqlParamsType = "i";  // project_id is an integer

									$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

									$ver_count = 0;
									$resultData = $result->findAll();
									foreach($resultData as $row){
										$versionList[$ver_count] = "%,". $row['version_id'] .",%";
										$ver_count++;
										$last_ver_id = $row['version_id'];
									}

									/*******display test cases*********/
									
									//check if the latest version uses header or not
									$sqlSELECT2 = "
											SELECT use_header
											FROM {$version_table}
											WHERE version_id = ?
									";

									$sqlParams = [
										(int)$last_ver_id  // version_id as integer
									];

									$sqlParamsType = "i";  // version_id is an integer

									$resultTemp = $DB_SECURE->query($sqlSELECT2, $sqlParams, $sqlParamsType);
									$rowTemp = $resultTemp->findOne();

									$useHeader = $rowTemp['use_header'];
									
									if ($useHeader == 0) {							
								
										//get all inscope test case for this tcg subject for all phases
										$sqlSELECT = "
												SELECT DISTINCT test_case_tcg_id
												FROM {$test_case_table}
												WHERE tcg_subject = ?
												AND tier >= ?
												AND inscope_device_category LIKE ?
												AND inscope_brands LIKE ?
												AND active = ?
												AND ue_program = ?
												AND (";

										$versionPlaceholders = [];
										$versionParams = [];
										foreach ($versionList as $ver_id) {
											$versionPlaceholders[] = "version_control LIKE ?";
											$versionParams[] = "%{$ver_id}%"; // Assuming we are using LIKE with wildcards
										}

										// Add the placeholders for version control
										$sqlSELECT .= implode(" OR ", $versionPlaceholders) . ") ORDER BY test_case_tcg_id";

										// Prepare the parameters
										$sqlParams = [
											(int)$_POST["tcg_subject_id"],   // tcg_subject_id
											(int)$_POST["tier_id"],          // tier_id
											"%,{$_POST["category_id"]},%",   // category_id (assuming comma-separated values)
											"%,{$_POST["brand_id"]},%",      // brand_id (assuming comma-separated values)
											1, 															 // active
											1, 															 // ue_program
										];

										$sqlParams = array_merge($sqlParams, $versionParams); // Merge version params

										// Parameter types
										$sqlParamsType = "iissii" . str_repeat("s", count($versionParams)); 

										// Execute the query
										$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

										$resultCounter = 1;
										$resultData = $result->findAll();
										foreach($resultData as $row){
											//check if this test case is inscope for current version
											$sqlSELECT = "
													SELECT test_case_id, test_case_tcg_id, test_case_name 
													FROM {$test_case_table}
													WHERE test_case_tcg_id = ?
													ORDER BY test_case_id DESC
											";

											// Prepare the parameters
											$sqlParams = [(int)$row['test_case_tcg_id']];  // Bind the test_case_tcg_id value
											$sqlParamsType = 'i'; // 's' for string since test_case_tcg_id is likely a string

											// Execute the query
											$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
											$count2 = $result2->getAffectedRows();  // Get the number of rows returned

											
											if ($count2 > 0) {
												$row2 = $result2->findOne();
												$test_case_id = $row2['test_case_id'];
												$test_case_tcg_id = $row2['test_case_tcg_id'];
												$test_case_name = $row2['test_case_name'];
											}
											else {
												$test_case_id = "-1";
												$test_case_tcg_id = 'none';
												$test_case_name = 'n/a';
											}
											
											echo "<td id='tc_name__". $test_case_id ."__' class='testcase_name' style='width: 300px;white-space: normal;'><div style='word-wrap: break-word; width: 300px;font-weight: bold;'>". $row['test_case_tcg_id']. "</div><div style='word-wrap: break-word;width: 300px;'>". $test_case_name ."</div></td>";
											
											//display all phases until current phase
											$sqlSELECT = "
													SELECT 
														p.phase_id, 
														p.display_name AS phase_name, 
														vc.version_id
													FROM {$version_control_table} AS vc
													LEFT JOIN {$phase_table} AS p ON p.phase_id = vc.phase_id
													WHERE vc.project_id = ?
													ORDER BY p.phase_order
											";

											$sqlParams = [(int)$_POST['project_id']]; // project_id
											$sqlParamsType = "i"; // Parameter type for project_id

											$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

											$comment = "";
											$current_result_id = "";
											$phaseCounter = 1;
											$resultData2 = $result2->findAll();
											foreach($resultData2 as $row2){
												//find test result for the current test case id in each phase
												$sqlSELECT = "
														SELECT 
															tr.result_type_id, 
															trt.display_name AS result_name, 
															tr.result_id, 
															tr.comment, 
															tc.version_control, 
															tr.test_case_id
														FROM {$test_result_table} AS tr
														LEFT JOIN {$test_result_type_table} AS trt ON tr.result_type_id = trt.result_type_id
														LEFT JOIN {$test_case_table} AS tc ON tc.test_case_id = tr.test_case_id
														WHERE tc.test_case_tcg_id = ?
															AND tr.project_id = ?
															AND tr.tcg_subject = ?
															AND tr.phase_id = ?
												";

												$sqlParams = [
														(int)$test_case_tcg_id,  // test_case_tcg_id
														(int)$_POST['project_id'], // project_id
														(int)$_POST['tcg_subject_id'], // tcg_subject
														(int)$row2['phase_id'] // phase_id
												];

												$sqlParamsType = "iiii"; // Parameter types: all integers

												$result3 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

												echo "<td ";
																					
												//if more than max_phase_cols, hide it
												if (($totalPhases - $phaseCounter) > $max_phase_col-1) {
													if ($result3->getAffectedRows())
														//For general results (pass, fail, n/a, etc.)
														echo " style='display: none;' ";
													else 
														//For "Not In Scope"
														echo " style='display: none;font-size: 8pt;color: #999999;'"; 
												}
												
												//if result exist, display result
												if ($result3->getAffectedRows()) {
													$row3 = $result3->findOne();										
													//if is current phase, result is selectable
													if ($row2['phase_id']==$_POST['phase_id']) {
														echo "id='". $row3['result_id'] ."-".$test_case_id."-". $resultCounter ."-' class='currentResult_selectable'>";
														$resultCounter = $resultCounter+1;
														$prevResult = false;
													}
													else {
														echo " class='prevResult'>";
														$prevResult = true;
													}
													
													echo "<span id='resultSpan_" . (int)$row3['result_id'] . "' class='result_" . (int)$row3['result_type_id'] . "'>" . htmlspecialchars($row3['result_name'] ?? '', ENT_QUOTES, 'UTF-8');
													//if this is prev phases, check version difference
													if ($prevResult) {
														if ($row2['version_id'] != $current_version_id) {
															if (strpos($row3['version_control'],",".$row2['version_id'].",") !== false AND strpos($row3['version_control'],",".$current_version_id.",") === false ) { 
																echo "<div id='tc_name-__". $row3['test_case_id'] ."-' class='ver_dif' style='display: inline; padding-left: 2px;cursor: pointer;'>*</div>";
															}
														}
													}
													echo "</span></td>";
													if ($row3['comment'] != "") {
														$comment .= "[" . htmlspecialchars($row2['phase_name'] ?? '', ENT_QUOTES, 'UTF-8') . "] - " . htmlspecialchars(stripcslashes($row3['comment']), ENT_QUOTES, 'UTF-8') . "<br/>";
													}
													$current_result_id = $row3['result_id'];
												}
												else {	//result doesnt exist for this test case
													if ($row2['phase_id']==$_POST['phase_id'])
														echo " id='not_in_scope-".$test_case_id ."'"; 
													echo " class='prevResult' style='font-size: 8pt;color: #999999;'>";
													if ($_POST["totalTC"] == 'v' AND $row2['phase_id']==$_POST['phase_id'])
														echo "</td>";
													else
														echo "Not in Scope</td>";
												}
												
												$phaseCounter = $phaseCounter + 1;
												if($row2['phase_id']==$_POST['phase_id']) 
													break;
											}
											echo "<td class='comment_field'><div id='comment-". $current_result_id ."_' style='width: ".$comment_width."px;'>". nl2br($comment) ."</div></td>";
											echo "</tr>";
										}
									}
									else {	//display by headers
										$resultCounter = 1;
										get_subject_tc_n_header($_POST['tcg_subject_id'],$tcgSubName,0,"",1,0,0,$_POST['project_id'],$phaseCounter);			
									}
									/*******************display test case ends here********************/
								echo "</body>";
							echo "</table>";
						echo "</div>"; //overflow div ends here (test case result table)
						echo "<div id='placeHolder' style='position: relative;'></div>";
						echo "<div id='showTestCase' STYLE='width: 100%;position: absolute;'></div>";
						echo "<div id='expandTestcaseList'>&#9650; | &#9660;</div>";
				echo "</div>";
			echo "</div>";
		echo "</div>";
}
?>
