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

//function to output testcase under specific header id
function get_testcase ($headerID,$tcgSub,$tcgSubName,$project_id,$inscope_test_cases) {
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
	global $last_subject_area_name;
	global $DB;
	global $DB_SECURE;
	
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

	$selectParams = [(int)$project_id]; // Bind the project_id
	$selectParamsType = "i"; // Parameter type for project_id

	$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
	$all_project_phases_arr = [];

	$resultData = $result->findAll();
	foreach ($resultData as $row) {
		$all_project_phases_arr[$row['phase_id']] = $row;
	}

	//get all inscope test case for this header for all phases
	$_filtered_header_tc = array();

	foreach($inscope_test_cases AS $_tc_id => $_tc_data) {
		//check if the test case is inscope filter by following criterias
		#tier
		#device category
		#brand
		#ue program
		#header id
		if ($_tc_data['tier'] >= $_POST['tier_id']
			AND strpos($_tc_data['inscope_device_category'],','.$_POST['category_id'].',') !== false
			AND strpos($_tc_data['inscope_brands'],','.$_POST['brand_id'].',') !== false
			AND $_tc_data['ue_program']==1
			AND $_tc_data['header_id']==$headerID) {
				
				#check if same test case with different version already inserted into the $_filtered_header_tc
				foreach($_filtered_header_tc AS $_order_index => $_arrData) {
					if ($_arrData['tcg_subject']==$_tc_data['tcg_subject'] AND $_arrData['subject_ref_id']==$_tc_data['subject_ref_id']) {
						#we can drop the existing array item and create one with new order_index
						unset($_filtered_header_tc[$_order_index]);
						break;
					}						
				}
				
				#store test case into array
				$_filtered_header_tc[$_tc_data['subject_ref_id'].'.'.$_tc_data['order_index']] = array(
					'tcg_subject' 		=> $_tc_data['tcg_subject'],
					'subject_ref_id' 	=> $_tc_data['subject_ref_id'],
					'header_id'			=> $_tc_data['header_id'],
				);
		}	
	}
	
	#order by order_index
	ksort($_filtered_header_tc);

	foreach($_filtered_header_tc AS $_order_index => $row) {
		//is this the first test case in the subject area? if so, display subject area name header
		if ($last_subject_area_name != $tcgSubName AND $headerID==0) {
			echo "<tr >";
				//testcase/header
				echo "<td class='reqHeader' style='font-size: 13pt;";
				echo "' colspan='". ($totalPhases+2) ."'><div id='section_header_number-".$tcgSubName."' style='display: inline;'></div>". $tcgSubName ."</td>";
			echo "</tr>";
			$last_subject_area_name = $tcgSubName;
		}
		
		#scan through all test cases to find all versions of test cases with this subject_ref_id
		$_matching_subject_ref_id_arr = array();
		foreach($inscope_test_cases AS $_tc_id => $_tc_data) {
			if ($_tc_data['subject_ref_id']==$row['subject_ref_id']) {
				$_matching_subject_ref_id_arr[$_tc_data['Version']] = $_tc_data;
			}
		}
		krsort($_matching_subject_ref_id_arr);
		$count2 = count($_matching_subject_ref_id_arr);

		$correctHeader = true;
		if ($count2 > 0) {
			$row2 = reset($_matching_subject_ref_id_arr);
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
			echo "<tr>";
			echo "<td id='tc_name__". $test_case_id ."__' class='testcase_name' style='width: 300px;white-space: normal;'><div style='word-wrap: break-word; width: 300px;font-weight: bold;'>". $test_case_tcg_id . "</div><div style='word-wrap: break-word;width: 300px;'>". $test_case_name ."</div></td>";
			
			$comment = "";
			$current_result_id = "";
			$phaseCounter = 1;
			
			foreach($all_project_phases_arr AS $_phase_id => $row2) {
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
						WHERE tc.subject_ref_id = ? 
							AND tc.tcg_subject = ? 
							AND tr.project_id = ? 
							AND tr.tcg_subject = ? 
							AND tr.phase_id = ?
				";

				$selectParams = [
						(int)$test_case_subject_ref_id, // `subject_ref_id`
						(int)$tcgSub,             // `tcg_subject`
						(int)$project_id,         // `project_id`
						(int)$tcgSub,             // `tcg_subject`
						(int)$row2['phase_id']    // `phase_id`
				];

				$selectParamsType = "iiiii"; // Parameter types: string for `subject_ref_id`, integers for others

				$result3 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
				$_allResults_arr = $result3->findAll();
				//$row3 = $result3->findOne();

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
							FROM {$test_result_table} AS tr
							LEFT JOIN {$test_result_type_table} AS trt ON tr.result_type_id = trt.result_type_id
							LEFT JOIN {$test_case_table} AS tc ON tc.test_case_id = tr.test_case_id
							LEFT JOIN {$tcg_subject_table} AS sub ON sub.tcg_subject_id = tc.tcg_subject
							WHERE tc.subject_ref_id = ? 
									AND tc.tcg_subject = ? 
									AND tr.project_id = ? 
									AND tr.tcg_subject = ? 
									AND tr.phase_id = ?
					";

					$selectParams = [
						$test_case_related_tc_ref_id, // `subject_ref_id`
						(int)$test_case_related_tc_trp_id, // `tcg_subject`
						(int)$project_id,                 // `project_id`
						(int)$test_case_related_tc_trp_id, // `tcg_subject`
						(int)$row2['phase_id']            // `phase_id`
					];

					$selectParamsType = "siiii"; // Parameter types: string for `subject_ref_id`, integers for others

					$resultRelatedTC = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

					// Any test result found?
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
					if ($result3->getAffectedRows() OR $related_TC_result_found)
						//For general results (pass, fail, n/a, etc.)
						echo " style='display: none;' ";
					else 
						//For "Not In Scope"
						echo " style='display: none;font-size: 8pt;color: #999999;'"; 
				}
				
				//if result exist, display result
				//if ($result3->getAffectedRows()) {
				if (!empty($_allResults_arr)) {
					//$row3 = $result3->findOne();	
					foreach($_allResults_arr AS $_result_row_key => $row3) {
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
			#replace with html linebreak
			echo "<td class='comment_field'><div id='comment-". $current_result_id ."_' style='width: ".$comment_width."px;'>". nl2br($comment) ."</div></td>";
			echo "</tr>";
		}
	}
}

//get all header under a specific subject id
function get_headers_by_subject_id($sub_id) {
	global $DB;
	global $DB_SECURE;
	
	$sqlSELECT = "
			SELECT * 
			FROM trpms_test_case_header
			WHERE subject_id = ?
			ORDER BY parent_id, header_index
	";

	$selectParams = [(int)$sub_id]; // Parameter for `subject_id`
	$selectParamsType = "i"; // Parameter type: integer for `subject_id`

	$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
	$rows = $result->findAll();

	$header_arr = [];
	foreach ($rows as $row) {
		$header_arr[$row['parent_id']][$row['header_id']] = $row;
	}

	return $header_arr;	
}

//function check header active or not
function check_header_active($header_id, $project_id,$inscope_test_cases,$tcgSub,$header_arr) {
	global $test_case_table;
	global $trpms_header_table;
	global $versionList;

	//check and see if any of the test cases are in this header
	$found = false;
	foreach($inscope_test_cases AS $_tc_id => $_tc_data) {
		//is the test case inscope for this project type?
		//check if the test case is inscope filter by following criterias
		#tier
		#device category
		#brand
		#ue program
		#header id
		if ($_tc_data['tier'] >= $_POST['tier_id']
			AND strpos($_tc_data['inscope_device_category'],','.$_POST['category_id'].',') !== false
			AND strpos($_tc_data['inscope_brands'],','.$_POST['brand_id'].',') !== false
			AND $_tc_data['ue_program']==1
			AND $_tc_data['header_id']==$header_id) {
			$found = true;
			break;
		}				
	}
	
	//if ($countTCCheck > 0) {
	if ($found) {
		return true;
	}
	else {
		if (isset($header_arr[$header_id]) AND count($header_arr[$header_id]) > 0) {
			foreach($header_arr[$header_id] AS $_hid => $row) {
				$activeHeader = check_header_active($row['header_id'],$project_id,$inscope_test_cases,$tcgSub,$header_arr);
				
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
function get_subject_tc_n_header($tcgSub,$inscope_test_cases,$tcgSubName,$parentID,$id_prefix,$outputType,$currentHeader,$selfHeaderID,$project_id,$phaseCounter,$header_arr,$inscope_tc_id_arr) {
	global $trpms_verion_table;
	global $trpms_test_case_table;
	global $trpms_header_table;
	global $brand_table;
	global $category_table;
	global $trpms_multibrand_table;
	global $last_subject_area_name;
	global $totalPhases;
		
	//if outputType=1, output requirements that are not under any header
	if ($outputType==1 AND $parentID==0 AND $currentHeader != -1) {
		get_testcase(0,$tcgSub,$tcgSubName,$project_id,$inscope_tc_id_arr);
	}
	
	$header_counter = 1;
	if (count($header_arr[$parentID]) > 0 ) {
		foreach($header_arr[$parentID] AS $_header_id => $row) {		
			//check if there are any test case under this header, if not, then dont display
			$headerActive = check_header_active($row['header_id'],$project_id,$inscope_tc_id_arr,$tcgSub,$header_arr);
			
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
					//is this the first test case in the subject area? if so, display subject area name header
					if ($last_subject_area_name != $tcgSubName) {
						echo "<tr >";
							//testcase/header
							echo "<td class='reqHeader' style='font-size: 13pt;";
							echo "' colspan='". ($totalPhases+2) ."'><div id='section_header_number-".$tcgSubName."' style='display: inline;'></div>". $tcgSubName ."</td>";
						echo "</tr>";
						$last_subject_area_name = $tcgSubName;
					}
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
						echo "' colspan='" . ($phaseCounter + 2) . "'><div id='section_header_number-" . (int)$row['header_id'] . "' style='display: inline;'>" . htmlspecialchars((string)$header_id, ENT_QUOTES, 'UTF-8') . "</div> - " . htmlspecialchars((string)$header, ENT_QUOTES, 'UTF-8') . "</td>";
					echo "</tr>";	

					//look for testcase under this header
					get_testcase($row['header_id'],$tcgSub,$tcgSubName,$project_id,$inscope_tc_id_arr);
					
				}
				else {
					if ($outputType != 3 OR $row['header_id']!= $selfHeaderID) {
						//output drop down choices
						echo "<option value='". $row['header_id'] ."'";
							if ($currentHeader == $row['header_id'])
								echo " selected='selected'";
						echo ">" . htmlspecialchars((string)$header_id, ENT_QUOTES, 'UTF-8') . " - " . htmlspecialchars((string)$header, ENT_QUOTES, 'UTF-8') . "</option>";
					}
				}
				
				/************************************************/	
				if ($outputType != 3 OR $row['header_id']!= $selfHeaderID) {
					//if child exist, loop get_subject_header to get children 
					if (isset($header_arr[$row['header_id']]) AND count($header_arr[$row['header_id']])) {
						$new_id_prefix = $id_prefix.$header_counter.".";
						get_subject_tc_n_header($tcgSub,$inscope_test_cases,$tcgSubName,$row['header_id'],$new_id_prefix,$outputType,$currentHeader,$selfHeaderID,$project_id,$phaseCounter,$header_arr,$inscope_tc_id_arr);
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
	#get tcg_subject_id for this test case first
	$sqlSELECT = "
		SELECT 
			tcg_subject
		FROM test_cases
		WHERE test_case_id = ?
	";

	$selectParams = [(int)$_POST['testcase_id']]; // Parameter for `test_case_id`
	$selectParamsType = "i"; // Parameter type: integer for `test_case_id`

	$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
	$row = $result->findOne();

	$insertSQL = "
			INSERT INTO {$test_result_table} 
			(project_id, test_case_id, tcg_subject, phase_id, date_created) 
			VALUES (?, ?, ?, ?, ?)
	";

	$insertParams = [
		(int)$_POST['project_id'],     // project_id
		(int)$_POST['testcase_id'],   // test_case_id
		(int)$row['tcg_subject'],     // tcg_subject
		(int)$_POST['phase_id'],      // phase_id
		date("Y-m-d H:i:s")   // date_created
	];
	$insertParamsType = "iiiis"; // Parameter types: integers and string (date_created)

	if (!$DB_SECURE->query($insertSQL, $insertParams, $insertParamsType)) {
		die('Error: ' . $DB_SECURE->getError());
	} else {
		echo "added";
	}
}
else {
	//handle 'back<->forward' navigation
	//check for existing test cases	
	$multibrand_scope = get_project_multibrand_scope($_POST['project_id']);
	$_all_test_cases_arr = get_test_cases_in_scope_bundle($_POST['scope_bundle_id'], $_POST['category_id'],$_POST['brand_id'],$_POST['tier_id'],$_POST['latest_version'],$_POST['phase_id'],$multibrand_scope);
	$_all_test_cases_arr_v1_scope = get_test_cases_in_scope_bundle($_POST['scope_bundle_id'], $_POST['category_id'],$_POST['brand_id'],$_POST['tier_id'],$_POST['latest_version'],3,$multibrand_scope);
	//get all test_case_id from all subject_areas
	$_all_tc_ids_arr = array();
	foreach($_all_test_cases_arr_v1_scope AS $_sub_id => $_tc_arr) {
		$_all_tc_ids_arr = array_merge($_all_tc_ids_arr,array_keys($_tc_arr));
	}
	
	//check for existing test results
	$_existing_test_results_breakdown = get_scope_bundle_test_result_counts($_all_test_cases_arr, $_POST['project_id'],$_POST['phase_id']);

	//START TESTING: if no result in result_table, then create results
	//if ($_POST["totalTC"]==0 AND $_POST["totalTC"] != 'v') {
	if ($_POST["totalTC"] != 'v') {
		//$count = $_existing_test_results_breakdown['totalTC'];

		/*//if no existing test result, create
		if ($count ==0 ) */ 
		
		#we check and see if we need to create any new test results based on the scope of test cases
		{
		
			// $insertSQL = "INSERT INTO ". $test_result_table;
			// $insertSQL = $insertSQL. " (project_id,test_case_id,tcg_subject,phase_id,date_created)";
			// $insertSQL = $insertSQL. " VALUES ";

			$insertSQL = "
				INSERT INTO {$test_result_table} 
				(project_id, test_case_id, tcg_subject, phase_id, date_created) 
				VALUES (?,?,?,?,?)
			";

			$insertParams = [];
			$insertParamsType = [];

			if (isset($rowTemp['scope_override'])) {
				$scopeOverride = explode(',',$rowTemp['scope_override']);
			}
			else {
				$scopeOverride = array();
			}
			$scope_override_id = 0;
			foreach ($scopeOverride AS $_subject) {
				$tempArr = explode('-',$_subject);
				if ($_POST["scope_bundle_id"] == $tempArr[0]) {
					$scope_override_id = $tempArr[1];
					break;
				}
			}	
			
			//we'll go through each subject area and loop through each test case
			$counter = 0;
			//get all existing test results from current phase
			$_current_phase_test_results = get_scope_bundle_test_results_in_phase($_all_test_cases_arr_v1_scope,$_POST['project_id'],$_POST['phase_id']);
			foreach($_all_test_cases_arr_v1_scope AS $_sub_id => $_tc_arr) {
				$insertSubRefID = array();
				foreach($_tc_arr AS $_tc_id => $row) {
		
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
								AND (tr.test_case_id = ? 
									OR (tc.subject_ref_id = ? AND tc.tcg_subject = ?))
							ORDER BY ph.phase_order DESC
						";

						$selectParams = [
							(int)$_POST['project_id'],  // project_id
							(int)$row['test_case_id'], // test_case_id
							(int)$row['subject_ref_id'], // subject_ref_id
							(int)$row['tcg_subject']  // tcg_subject
						];
						$selectParamsType = "iiii"; // Parameter types: integers

						$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

						$count = $result2->getAffectedRows(); // Replacing num_rows
						$rows2 = $result2->findAll();
						//if test result exist in previous phases
						if ($count > 0) {
							$found = false;
							foreach($rows2 AS $row2) {
								//if is VR test result, skip it
								if ($row2['phase_id']==1) {
									$found = true;
									break;
								}
								elseif ($row2['result_type_id']==2 OR $row2['result_type_id']==4 OR $row2['result_type_id']==null OR $row2['result_type_id']=='') { //if result= fail, then create test case for this phase
									//check if test result already created for this subject_ref_id
									if (!in_array($row2['subject_ref_id'],$insertSubRefID)) {
										#check if we already have this test case result created?  If no, then we create it
										if (!isset($_current_phase_test_results[$row['tcg_subject']][$row['subject_ref_id']])) {
											$counter = $counter + 1;
											
											$insertParams[] = [
												(int)$_POST['project_id'],
												(int)$row['test_case_id'],
												(int)$_sub_id,
												(int)$_POST['phase_id'],
												date("Y-m-d H:i:s")
											];
		
											$insertParamsType[] = 'iiiis';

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
									if (!isset($_current_phase_test_results[$row['tcg_subject']][$row['subject_ref_id']])) {
										$counter = $counter + 1;
										
										$insertParams[] = [
											(int)$_POST['project_id'],
											(int)$row['test_case_id'],
											(int)$_sub_id,
											(int)$_POST['phase_id'],
											date("Y-m-d H:i:s")
										];
	
										$insertParamsType[] = 'iiiis';

										array_push($insertSubRefID,$row['subject_ref_id']);
									}			
								}									
							}
						}
					}
					else {	//test case inscope for this phase
						
						if (!in_array($row['subject_ref_id'],$insertSubRefID)) {
							#check if we already have this test case result created?  If no, then we create it
							if (!isset($_current_phase_test_results[$row['tcg_subject']][$row['subject_ref_id']])) {
								$counter = $counter + 1;

								$insertParams[] = [
									(int)$_POST['project_id'],
									(int)$row['test_case_id'],
									(int)$_sub_id,
									(int)$_POST['phase_id'],
									date("Y-m-d H:i:s")
								];

								$insertParamsType[] = 'iiiis';

								array_push($insertSubRefID,$row['subject_ref_id']);
							}							
						}
					}
				}
			}
			
			if ($counter > 0 ) {
				
				//insert all rows
				$insertParamsType = 'iiiis';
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
				} else { */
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
						FROM trpms_scope_bundle 
						WHERE scope_bundle_id = ?
					";

					$selectParams = [(int)$_POST['scope_bundle_id']]; // scope_bundle_id
					$selectParamsType = "i"; // Parameter type: integer

					$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
					$row = $result->findOne(); // Replacing fetch_assoc()
					$scope_bundle_name = $row['display_name'];
					
					// $updateSQL = "INSERT INTO ". $changes_log_table;
					// $updateSQL = $updateSQL. " (table_name, project_id, phase, user, transaction_type, details, date) VALUES ('". $test_result_table ."',". $_POST['project_id'] .",". $_POST['phase_id'] .",". $current_user_id .",1";
					// $updateSQL = $updateSQL. ",'Created ". $counter ." test cases for phase=". $phase_name .", Scope Bundle=". $scope_bundle_name ."'";
					// $updateSQL = $updateSQL. ",'". date("Y-m-d H:i:s") ."')";
					
					// if (!$DB->query($updateSQL))
					// {
					// 	die('Error: '. $DB->error);
					// }
					$updateSQL = "
							INSERT INTO {$changes_log_table} 
							(table_name, project_id, phase, user, transaction_type, details, date) 
							VALUES (?, ?, ?, ?, 1, ?, ?)
					";

					$updateParams = [
						$test_result_table, // table_name
						(int)$_POST['project_id'], // project_id
						(int)$_POST['phase_id'], // phase_id
						(int)$current_user_id, // user
						"Created {$counter} test cases for phase = {$phase_name}, Scope Bundle = {$scope_bundle_name}", // details
						date("Y-m-d H:i:s") // date
					];

					$updateParamsType = "siiiss";

					if (!$DB_SECURE->query($updateSQL, $updateParams, $updateParamsType)) {
							die('Error: ' . $DB_SECURE->getError());
					}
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
				sb.display_name AS scope_bundle_name, 
				p.phase_id AS phase_id,
				p.project_prime_id
			FROM {$project_table} AS p
			JOIN {$vendor_table} AS v ON p.vendor_id = v.vendor_id
			JOIN {$tier_table} AS t ON p.realization_tier_id = t.realization_tier_id
			JOIN {$brand_table} AS b ON p.brand_id = b.brand_id
			JOIN {$user_table} AS u ON p.project_prime_id = u.user_id
			JOIN {$phase_table} AS ph ON p.phase_id = ph.phase_id
			JOIN trpms_scope_bundle AS sb ON sb.scope_bundle_id = ?
			WHERE p.project_id = ?
		";

		$selectParams = [
			(int)$_POST['scope_bundle_id'], // scope_bundle_id
			(int)$_POST['project_id'] // project_id
		];

		$selectParamsType = "ii"; // Parameter types: integer, integer

		$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
		$row = $result->findOne(); // Replaced fetch_assoc() with findOne()

		$current_phase_order = $row['phase_order']; //current phase's phase order number
		$current_project_prime = $row['project_prime_id'];
		$scopeBundleName = $row['scope_bundle_name'];
		echo "<div id='validationSummary'>";
			echo "<div id='content-list-wrapper'>";
				echo "<div id='content-list' style='position: relative;'>";
					//store hidden info for js use
					echo "<div id='project_id' style='display: none;'>" . (int)$_POST['project_id'] . "</div>";
					echo "<div id='scope_bundle_id' style='display: none;'>" . (int)$_POST['scope_bundle_id'] . "</div>";
					echo "<div id='phase_id' style='display: none;'>" . (int)$_POST['phase_id'] . "</div>";
					echo "<table class='projectInfo' cellspacing='0'>";
						echo "<thead>";
							echo "<th class='center_l'>&nbsp;</th>";
							echo "<th class='project_name' colspan='3'><span class='separator'>" . htmlspecialchars($row['vendor_name'] ?? '', ENT_QUOTES, 'UTF-8') . " " . htmlspecialchars($row['project_name'] ?? '', ENT_QUOTES, 'UTF-8');
							//display model number
							echo " (" . htmlspecialchars($row['model_number'] ?? '', ENT_QUOTES, 'UTF-8') . ")";
							echo " - " . htmlspecialchars($row['brand_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</span> " . htmlspecialchars($row['scope_bundle_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</th>";
							echo "<th class='project_name' colspan='2' >";
								//Test Result Summary Table
								echo "<div id='test_result_summary_scope_bundle_Btn-" . (int)$_POST['project_id'] . "-pid-" . (int)$_POST['scope_bundle_id'] . "-tid-" . (int)$_POST['phase_id'] . "-phid' style='float: right;'>";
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
									SELECT 
										sw, 
										hw
									FROM {$version_control_table}
									WHERE project_id = ? 
										AND phase_id = ?
								";

								$selectParams = [
									(int)$_POST['project_id'], // project_id
									(int)$row['phase_id'] // phase_id
								];

								$selectParamsType = "ii"; // Parameter types: integer, integer

								$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
								$count = $result2->getAffectedRows();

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
								// $sqlSELECT = "SELECT primary_project_id FROM ". $mb_relation_table ." AS mb";
								// $sqlSELECT .= " WHERE mb.project_id=". $_POST['project_id']  ." AND mb.mb_active=1";
								// $resultTemp = $DB->query($sqlSELECT);
								// $countTemp = $resultTemp->num_rows;

								$sqlSELECT = "
									SELECT 
										primary_project_id 
									FROM {$mb_relation_table} AS mb
									WHERE mb.project_id = ? 
										AND mb.mb_active = ?
								";

								$selectParams = [
									(int)$_POST['project_id'], // project_id
									1 // MB Active
								];

								$selectParamsType = "ii"; // Parameter type: integer

								$resultTemp = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
								$countTemp = $resultTemp->getAffectedRows();

								if ($countTemp < 1 ) {
									$_scope_type = "Primary";						
								}
								else {
									$rowTemp = $resultTemp->findOne();
									$_scope_type = "MB";
									$_primary_project_id = $rowTemp['primary_project_id'];
									
									#pull primary project data for SW/HW/Details
						
									// $sqlSELECT = "SELECT vc.sw, vc.hw";
									// $sqlSELECT .= " FROM ". $version_control_table . " AS vc";
									// $sqlSELECT .= " LEFT JOIN ". $version_table . " AS v ON v.version_id=vc.version_id";
									// $sqlSELECT .= " WHERE vc.project_id=". $_primary_project_id;
									// $sqlSELECT .= " AND vc.phase_id=". $row['phase_id'];
									// $resultTemp = $DB->query($sqlSELECT);
									// $countTemp = $resultTemp->num_rows;
									$sqlSELECT = "
										SELECT 
											vc.sw, 
											vc.hw
										FROM {$version_control_table} AS vc
										LEFT JOIN {$version_table} AS v ON v.version_id = vc.version_id
										WHERE vc.project_id = ? 
											AND vc.phase_id = ?
									";

									$selectParams = [
										(int)$_primary_project_id, // project_id
										(int)$row['phase_id']      // phase_id
									];

									$selectParamsType = "ii"; // Parameter types: both are integers

									$resultTemp = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
									$countTemp = $resultTemp->getAffectedRows();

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
								// $sqlSELECT = "SELECT lab_assignment FROM ". $lab_assignment_table . " WHERE project_id=". $_POST['project_id'] . " AND phase_id=". $_POST['phase_id'];
								// $result2 = $DB->query($sqlSELECT);
								// $count = $result2->num_rows;
								$sqlSELECT = "
									SELECT 
										lab_assignment
									FROM {$lab_assignment_table}
									WHERE project_id = ? 
										AND phase_id = ?
								";

								$selectParams = [
									(int)$_POST['project_id'], // project_id
									(int)$_POST['phase_id']    // phase_id
								];

								$selectParamsType = "ii"; // Parameter types: both are integers

								$result2 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
								$count = $result2->getAffectedRows();

								//display result row if is correct lab assignment
								if ($count > 0){
									$row2 = $result2->findOne();

									if (($current_project_prime!=$_SESSION['trp_user_id']) AND (strpos($row2['lab_assignment'], ",sb.".$_POST['scope_bundle_id']."-".$_SESSION['user_type'].",") === false) )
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
										SELECT 
											sw_ver, 
											hw_ver, 
											MIN, 
											IMEI 
										FROM {$test_result_table} 
										WHERE tester_id = ? 
											AND project_id = ? 
											AND test_case_id IN (" . implode(",", array_fill(0, count($_all_tc_ids_arr), "?")) . ")
											AND phase_id = ? 
										ORDER BY date_modified DESC";

									// Prepare the query parameters and types
									$selectParams = array_merge(
										[(int)$current_user_id, (int)$_POST['project_id']], // tester_id and project_id
										array_map('intval', $_all_tc_ids_arr),              // test_case_id IN values
										[(int)$_POST['phase_id']]                           // phase_id
									);
									$selectParamsType = str_repeat("i", count($selectParams)); // All params are integers

									// Execute the query
									$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

									// Get the count of affected rows
									$count = $result->getAffectedRows();
									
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
									SELECT 
										p.display_name AS phase_name,
										p.phase_id,
										v.display_name AS version_name,
										v.version_id
									FROM {$version_control_table} AS vc
									LEFT JOIN {$phase_table} AS p ON p.phase_id = vc.phase_id
									LEFT JOIN {$version_table} AS v ON v.version_id = vc.version_id
									WHERE vc.project_id = ?
									ORDER BY p.phase_order";

								// Prepare the query parameters and types
								$selectParams = [(int)$_POST['project_id']]; // project_id parameter
								$selectParamsType = "i"; // Single integer parameter

								// Execute the query
								$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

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
										SELECT 
											DISTINCT version_id 
										FROM {$version_control_table} 
										WHERE project_id = ? 
										ORDER BY version_id";

									// Prepare the query parameters and types
									$selectParams = [(int)$_POST['project_id']]; // project_id parameter
									$selectParamsType = "i"; // Single integer parameter

									// Execute the query
									$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
									$rows = $result->findAll();
									$ver_count = 0;
									foreach($rows as $row){
										$versionList[$ver_count] = "%,". $row['version_id'] .",%";
										$ver_count++;
										$last_ver_id = $row['version_id'];
									}

									/*******display test cases*********/
									
									//check if the latest version uses header or not
									$sqlSELECT2 = "
										SELECT use_header 
										FROM {$version_table} 
										WHERE version_id = ?";

									// Prepare the query parameters and types
									$selectParams2 = [(int)$last_ver_id]; // version_id parameter
									$selectParamsType2 = "i"; // Single integer parameter

									// Execute the query
									$resultTemp = $DB_SECURE->query($sqlSELECT2, $selectParams2, $selectParamsType2);

									// Fetch the result
									$rowTemp = $resultTemp->findOne();
									$useHeader = $rowTemp['use_header'];
									
									$resultCounter = 1;
										
									//we want to loop through each in-scope subject 
									// $sqlSELECT = "
									// 	SELECT test_cases
									// 	FROM trpms_scope_bundle_versions AS sbv
									// 	WHERE sbv.scope_bundle_id=".$_POST['scope_bundle_id']." AND sbv.ver_id=".$current_version_id;
									// $result = $DB->query($sqlSELECT);
									$sqlSELECT = "
										SELECT test_cases 
										FROM trpms_scope_bundle_versions AS sbv 
										WHERE sbv.scope_bundle_id = ? 
											AND sbv.ver_id = ?";

									// Prepare the query parameters and types
									$selectParams = [
										(int)$_POST['scope_bundle_id'],
										(int)$current_version_id
									];
									$selectParamsType = "ii"; // Both parameters are integers

									// Execute the query
									$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

									if ($result->getAffectedRows()) {
										$row = $result->findOne();
										$_test_cases_arr = json_decode($row['test_cases'],true);
										
										#get all subject area names
										 $sqlSELECT = "
										 	SELECT display_name, tcg_subject_id 
										 	FROM tcg_subjects
										 	WHERE tcg_subject_id IN (".implode(",",array_keys($_test_cases_arr)).")
										 	ORDER BY display_name";

										// $result = $DB->query($sqlSELECT);
										$sqlSELECT = "
											SELECT 
												display_name, 
												tcg_subject_id 
											FROM tcg_subjects 
											WHERE tcg_subject_id IN (" . str_repeat('?,', count(array_keys($_test_cases_arr)) - 1) . "?) 
											ORDER BY display_name";

										// Prepare the query parameters and types
										$selectParams = array_map('intval', array_keys($_test_cases_arr)); // Convert array keys to integers
										$selectParamsType = str_repeat('i', count($selectParams)); // All parameters are integers

										// Execute the query
										$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
										$rows = $result->findAll();

										$tcg_subjects_arr = array();									
										foreach($rows as $row){
											$tcg_subjects_arr[$row['tcg_subject_id']] = $row['display_name'];
										}
										
										$last_subject_area_name = "";
										foreach($tcg_subjects_arr AS $_tcg_subject_id => $_tcg_subject_name) {
											//get all headers under this subject_id
											$_header_arr = get_headers_by_subject_id($_tcg_subject_id);
											//get all test cases inscope under this subject_id
											$inscope_tc_id_arr = get_tc_by_subject_ref_id($_tcg_subject_id, explode(",",$_test_cases_arr[$_tcg_subject_id]));
											
											get_subject_tc_n_header($_tcg_subject_id,$_test_cases_arr[$_tcg_subject_id],$_tcg_subject_name,0,"",1,0,0,$_POST['project_id'],$phaseCounter,$_header_arr,$inscope_tc_id_arr);
										}												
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
