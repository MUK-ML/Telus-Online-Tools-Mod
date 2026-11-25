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
//Validation Projects->Validation Tool

#generate new CSRF token
create_csrf_token();

function decode_post_data(mixed $data): mixed {
	if (is_array($data)) {
		return array_map('decode_post_data', $data);
	}
	return is_string($data) ? urldecode($data) : $data;
}

$_POST = decode_post_data($_POST);

// Validation
try {
	$validateData = $_POST;

	$validationRules = [
		[
			'id' => 'tcg_subject',
			'fieldName' => "Tcg Subject ID",
			'rules' => ['numeric'],
			'errorMessage' => 'Should be a numeric value.'
		],
		[
			'id' => 'test_case_id',
			'fieldName' => "Test Case ID",
			'rules' => ['numeric'],
			'errorMessage' => 'Should be a numeric value.'
		],
		[
			'id' => 'ver_id',
			'fieldName' => "Version ID Code",
			'rules' => ['numeric'],
			'errorMessage' => 'Should be a numeric value.'
		],
		[
			'id' => 'header_id',
			'fieldName' => "Header ID",
			'rules' => ['numeric'],
			'errorMessage' => 'Should be a numeric value.'
		],
	];

	$validator = new Validator();
	$isValid = $validator->validate($validateData, $validationRules);

	if (!$isValid) {
    echo $validator->getErrorHtml('/TRPMS/#trpEditor', 'Invalid url parameters');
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
function toMagicQuoteString(string $s): string {
	//Magic code off
	//if (!get_magic_quotes_gpc()) { 
		return str_replace("\r\n", "\n", trim($s));
	//} 
	//Magic code on
	//else { 
	//	return str_replace("\r\n", "\n", addslashes(trim($s)));
	//}
}

//get all trpms versions
$trpms_Versions =  get_all_ver_data();

//get the max draft version from all trpms versions
$trpms_MaxDraftVer = get_max_draft_version($trpms_Versions);	

#version in ASC order
$_trpms_versions = $trpms_Versions;					
ksort($_trpms_versions);

?>
<div id="validationSummary">
	<div id="content-list-wrapper">
		<div id="content-list">
		<table class="status_table" cellspacing="0">
			<tr>
			<td id="update_status" class="update_status" style="display: none;" colspan="3"></td>
			<input type='hidden' id='token' value='<?php echo $_SESSION['csrf_token'];?>' />
			</tr>
		</table>
		<?php
			#to avoid making too many sql queries during each page load.  We first get all test cases under this tcg_subject
			$sqlSELECT = "
				SELECT 
					u.display_name AS modifier_name, 
					mb.display_name AS multibrand_name, 
					tier.display_name AS tier_name, 
					ttc.*
				FROM {$trpms_test_case_table} AS ttc 
				LEFT JOIN {$user_table} AS u ON u.user_id = ttc.modified_by
				LEFT JOIN {$trpms_multibrand_table} AS mb ON mb.multibrand_id = ttc.multibrand_option
				LEFT JOIN {$tier_table} AS tier ON tier.realization_tier_id = ttc.tier
				WHERE ttc.tcg_subject = ?
				ORDER BY ttc.subject_ref_id, ttc.Version";

			$sqlParams = [
				(int)$_POST['tcg_subject']
			];
			$sqlParamsType = "i";

			$resultReq = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$rows = $resultReq->findAll();

			$_tc_arr = array();           // HOLD ALL TEST CASES BY test_case_id
			$_tc_sub_ref_arr = array();   // HOLD ALL TEST CASES BY SUB_REF_ID/Version

			foreach ($rows as $_row) {
				$_tc_arr[$_row['test_case_id']] = $_row;

				// We store all test cases by sub_ref_id
				$_tc_sub_ref_arr[$_row['subject_ref_id']][$_row['Version']] = $_row['test_case_id'];
			}
			
			#do we have a "show test case in" selection? if so, then we want to remove the sub_ref_id that are not used in the selected ver_id		
			if ($_POST['ver_id'] != 0) {
				foreach($_tc_sub_ref_arr AS $_sub_ref_id => $_tc_data) {
					#check each test case and see if the selected version was inscope
					$_ver_found = false;
					foreach($_tc_data AS $_tc_ver => $_tc_id) {
						#get inscope version
						$_inscope_ver = array_filter(explode(",",$_tc_arr[$_tc_id]['version_control']));
						
						#is the selected version inscope?
						if (in_array($_POST['ver_id'],$_inscope_ver)) {
							$_ver_found = true;
							break;
						}
					}
					
					#if we didnt find the selected version in any verion of the test cases, we remove it from the master array
					if (!$_ver_found) {
						unset($_tc_sub_ref_arr[$_sub_ref_id]);
					}
				}
				
			}			
		
			#get test environments
			$_query = "
				SELECT * 
				FROM test_environments 
				ORDER BY custom_order, environment_id";

			$_result = $DB_SECURE->query($_query);
			$_rows = $_result->findAll();

			$_test_envs = array();
			foreach($_rows as $_item) {
				$_test_envs[$_item['environment_id']] = $_item;
			}
			#get TRP area list first
			$trpArr = array();
			//get display name $trpms_subject_table
			$sqlSELECT = "
				SELECT 
					tcg_subject_id, 
					display_name 
				FROM {$trpms_subject_table}
				ORDER BY display_name";

			$resultReq = $DB_SECURE->query($sqlSELECT);
			$rows = $resultReq->findAll();

			$trpArr = array();
			foreach ($rows as $_row) {
				$trpArr[$_row['tcg_subject_id']] = $_row['display_name'];
			}	
								
			//get tcg_sub display name
			$sqlSELECT = "
				SELECT display_name 
				FROM {$trpms_subject_table}
				WHERE tcg_subject_id = ?";

			$sqlParams = [
				(int)$_POST['tcg_subject']
			];
			$sqlParamsType = "i";

			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$row = $result->findOne();
							
			$testAreaName = $row['display_name'];
			echo "<div id='subject_name' style='display: none;'>". htmlspecialchars($testAreaName, ENT_QUOTES, 'UTF-8') ."</div>";
			//ver id (hidden)
			echo "<div id='ver_id' style='display: none;'>". (int)$_POST['ver_id'] ."</div>";
			//tcg subject id (hidden)
			echo "<div id='tcg_subject_id' style='display: none;'>". (int)$_POST['tcg_subject'] ."</div>";
			
			//test case id (hidden)
			if (isset($_POST['test_case_id']) AND $_POST['test_case_id'] != 0) {
				//test_case_id (hidden)
				//check if this is the latest version of the test case
				$sqlSELECT = "
					SELECT 
						subject_ref_id, 
						Version 
					FROM {$trpms_test_case_table} 
					WHERE test_case_id = ?";

				$sqlParams = [
					(int)$_POST['test_case_id']
				];
				$sqlParamsType = "i";

				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$row = $result->findOne();
				
				$origSubRefID = $row['subject_ref_id'];
				$origVersion = $row['Version'];
				
				$sqlSELECT = "
					SELECT 
						test_case_id, 
						Version 
					FROM {$trpms_test_case_table} 
					WHERE tcg_subject = ? 
					AND subject_ref_id = ?
					ORDER BY Version DESC";

				$sqlParams = [
					(int)$_POST['tcg_subject'],
					(int)$origSubRefID
				];
				$sqlParamsType = "ii";

				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$row = $result->findOne();

				$test_case_id = $row['test_case_id'];
			}
			else
				$test_case_id = 0;
			echo "<div id='test_case_id' style='display: none;'>". $test_case_id ."</div>";
			echo "<div id='header_id' style='display: none;'>". (isset($_POST['header_id'])?(int)$_POST['header_id']:0) ."</div>";
			
			//get brands arr
			$sqlSELECT = "
				SELECT 
					brand_id, 
					display_name 
				FROM {$brand_table}
				ORDER BY brand_id";

			$resultTemp = $DB_SECURE->query($sqlSELECT);
			$rows = $resultTemp->findAll();

			$brandArr = array();
			foreach($rows as $rowTemp){
				$brandArr[$rowTemp['brand_id']] = $rowTemp['display_name'];
			}
			
			//get multi-brand option arr
			$sqlSELECT = "
				SELECT 
					multibrand_id, 
					display_name 
				FROM {$trpms_multibrand_table}
				ORDER BY multibrand_id";

			$resultTemp = $DB_SECURE->query($sqlSELECT);
			$rows = $resultTemp->findAll();

			$multibrandArr = array();
			foreach($rows as $rowTemp){
				$multibrandArr[$rowTemp['multibrand_id']] = $rowTemp['display_name'];
			}
			
			//get device category arr
			$sqlSELECT = "
				SELECT 
					device_category_id, 
					display_name 
				FROM {$category_table}
				ORDER BY device_category_id";

			$resultTemp = $DB_SECURE->query($sqlSELECT);
			$rows = $resultTemp->findAll();

			$categoryArr = array();
			foreach($rows as $rowTemp){
				$categoryArr[$rowTemp['device_category_id']] = $rowTemp['display_name'];
			}
			
			//function to output requirement under specific header id
			function get_testcase(int $headerID, int $tcgSub, string $tcgSubName, int $checkTCVer): void {
				global $trpms_test_case_table;
				global $category_table;
				global $brand_table;
				global $trpms_version_table;
				global $rms_req_table;
				global $rms_subject_table;
				global $testAreaName;
				global $user_table;
				global $trpms_multibrand_table;
				global $tier_table;
				global $test_case_id;
				global $brandArr;
				global $multibrandArr;
				global $categoryArr;
				global $_test_envs;
				global $trpArr;
				global $_trpms_versions;
				global $_tc_sub_ref_arr, $_tc_arr;
				global $DB;
				global $DB_SECURE;
				
				if ($checkTCVer == 0) {	
					//return all test case within same header
					
					//go through the loop of tc_sub_ref_arr to find out the header_id for the latest version tc
					$_header_tc_arr = array();		//#####HOLD ALL HEADER_ID -> ORDER_INDEX -> SUB_REF_ID
					foreach($_tc_sub_ref_arr AS $_sub_ref_id => $_ver_data) {
						#find the max version tc_id
						$_max_ver_tc_id = $_ver_data[max(array_keys($_ver_data))];
						
						#get header_id and store it in array
						$_header_tc_arr[$_tc_arr[$_max_ver_tc_id]['header_id']][$_sub_ref_id] = $_tc_arr[$_max_ver_tc_id]['order_index'];
						
						#sort by order_index
						asort($_header_tc_arr[$_tc_arr[$_max_ver_tc_id]['header_id']]);
					}
					
					//test case count under the current header
					if (isset($_header_tc_arr[$headerID])) {
						$tc_count= count($_header_tc_arr[$headerID]);
					}
					else {
						$tc_count = 0;
					}
									
				}
				else {	
					//return test case with the same subject_ref_id			
					
					#for version comparison
					$rowLatest = $_tc_arr[$checkTCVer];
					
					#find sub_ref_id from the provided test_case_id
					$newestVer_subject_ref_id = $_tc_arr[$checkTCVer]['subject_ref_id'];
					
					#find test case count
					
					//go through the loop of tc_sub_ref_arr to find out the header_id for the latest version tc
					$_header_tc_arr = $_tc_sub_ref_arr[$newestVer_subject_ref_id];		//#####HOLD ALL HEADER_ID -> ORDER_INDEX -> SUB_REF_ID
					#remove the latest version
					$_header_tc_arr = array_diff($_header_tc_arr, array($checkTCVer));
				
					//sort decending
					arsort($_header_tc_arr);
								
					//test case count under the current sub_ref_id
					$tc_count= count($_header_tc_arr);
								
				}
				
				if ($checkTCVer == 0) {
					$prevSubRefID = '';
					$prevTCID = '';
				}
				else {
					$prevSubRefID = $newestVer_subject_ref_id;
					$prevTCID = $checkTCVer;
				}
				if ($tc_count > 0) {	
					//while($row2 = mysql_fetch_array($result2,MYSQL_ASSOC)){
						
					if ($checkTCVer == 0) {
						#if we are going through the latest test case for each sub_ref_id, then we use header_tc_arr[$headerID]
						$_tc_list_arr = $_header_tc_arr[$headerID];
					} else {
						#if we are looking for past versions of a specific test case, we use
						$_tc_list_arr = $_header_tc_arr;
					}
					
						
					#we go through each sub_ref_id and bring up the actual test case data
					foreach($_tc_list_arr AS $_key => $_value) {
						
						if ($checkTCVer == 0) {
							#find the max version tc_id
							$_lookup_tc_id = $_tc_sub_ref_arr[$_key][max(array_keys($_tc_sub_ref_arr[$_key]))];
						}
						else {
							$_lookup_tc_id = $_value;
						}
	
						#get the test case row
						$row2 = $_tc_arr[$_lookup_tc_id];
							
							$newSubRefID = $row2['subject_ref_id']; 
							$startNewRow = false;
							if ($newSubRefID != $prevSubRefID) { 
								$startNewRow = true;
							}
							//echo "startNewRow=(".$startNewRow.")".$row2['subject_ref_id']."=".$prevSubRefID."::".$prevReqID.",ver=". $row2['req_version']." ";
							echo "<tr";
							if (!$startNewRow)
								echo " class='subRefID-". $prevTCID ."' style='display: none;'";
							echo ">";
							echo "<td id='rowStart-". $row2['test_case_id'] ."' class='center_l req_id' ";
							if (($test_case_id == $row2['test_case_id']) AND $startNewRow)
								echo "rowspan='2' ";
							if (!$startNewRow) {
								echo " rowspan='2' style='background-color: #EDF9E1;border-right: 0px;border-left: 1px solid #ccc'";
							}
							echo "style='border-right: 0;border-left: 1px solid #ccc;'>&nbsp;</td>";
							//test case ID
							echo "<td id='rowSubRefID-". (int)$row2['test_case_id'] ."' class='even req_id' ";
							if (($test_case_id == $row2['test_case_id']) AND $startNewRow)
								echo "rowspan='2' ";
							if (!$startNewRow) {
								echo " rowspan='2' style='background-color: #EDF9E1;'";
							}
							echo ">";
							if ($startNewRow) {
								echo htmlspecialchars($tcgSubName, ENT_QUOTES, 'UTF-8')."-TC-".(int)$row2['subject_ref_id'];
							}
							else
								echo "Ver.". htmlspecialchars($row2['Version'], ENT_QUOTES, 'UTF-8');
							echo "</td>";				
							//test_case_name
							echo "<td class='even req' style='padding: 5px;'>";
							if (!$startNewRow AND toMagicQuoteString($row2['test_case_name']) != toMagicQuoteString($rowLatest['test_case_name']))
								echo "<span style='color: red;'>&lowast;</span> ";
							echo "<div style='width: 350px;'>". htmlspecialchars($row2['test_case_name'], ENT_QUOTES, 'UTF-8') ."</div></td>";
							
							//time required
							echo "<td class='even req' style='padding: 5px;text-align: center;'>";
							if (!$startNewRow AND $row2['time_required'] != $rowLatest['time_required'])
								echo "<span style='color: red;'>&lowast;</span> ";
							
							echo $row2['time_required']."</td>";
								
							//core
							echo "<td class='even req' style='padding: 5px;text-align: center;'>";
							if (!$startNewRow AND $row2['core'] != $rowLatest['core'] OR !$startNewRow AND $row2['v1'] != $rowLatest['v1'])
								echo "<span style='color: red;'>&lowast;</span> ";
							if ($row2['core']==1)
								echo "C";
							elseif ($row2['v1']==1)
								echo "V1";							
							echo "</td>";
								
							//test phase
							echo "<td class='even req' style='padding: 5px;text-align: center;'>";
							if (!$startNewRow AND $row2['inscope_phases'] != $rowLatest['inscope_phases'])
								echo "<span style='color: red;'>&lowast;</span> ";
							$testphase = '';
							//vr
							if (strpos($row2['inscope_phases'],',1,') !== false)
								$testphase = $testphase. "VR, ";
							else {
								//oem
								if (strpos($row2['inscope_phases'],',2,') !== false)
									$testphase = $testphase. "OEM, ";
									
								//TELUS
								if (strpos($row2['inscope_phases'],',3,') !== false)
									$testphase = $testphase. "TELUS, ";
							}
							
							echo substr($testphase,0,-2)."</td>";
							
							//device category							
							foreach ($categoryArr AS $_id => $_name) {
								echo "<td class='even req' style='text-align: center;'>";								
								
								$diff=false;
								if (!$startNewRow) {
									if (strpos($row2['inscope_device_category'],",".$_id.",") !== false AND strpos($rowLatest['inscope_device_category'],",".$_id.",") === false)
										$diff = true;
									
									if (!$diff AND strpos($row2['inscope_device_category'],",".$_id.",") === false AND strpos($rowLatest['inscope_device_category'],",".$_id.",") !== false)
										$diff = true;
								}
								
								if ($diff)
									echo "<span style='color: red;'>&lowast;</span> ";
								
								if (strpos($row2['inscope_device_category'],",".$_id.",") !== false)
										echo substr($_name,0,1);
									echo "</td>";
							}
												
							//brand
							$inBrand = '';
							echo "<td class='even req' style='text-align: center;'>";
							if (!$startNewRow AND $row2['inscope_brands'] != $rowLatest['inscope_brands'])
								echo "<span style='color: red;'>&lowast;</span> ";
							foreach($brandArr AS $_id => $_name) {
								if (strpos($row2['inscope_brands'],",".$_id.",") !== false) {
									//echo "<td class='even req' style='text-align: center;'>". substr($row3['display_name'],0,1) ."</td>";
									$inBrand = $inBrand. substr($_name,0,1) .", ";
								}
								//else { 
									//echo "<td class='even req' style='text-align: center;'></td>";
								//}
							}
							echo substr($inBrand,0,-2);
							echo "</td>";
							
							//multi-brand option
							echo "<td class='even req' style='text-align: center;'>";
								echo $multibrandArr[$row2['multibrand_option']];
							echo "</td>";
								
							//test Environment
							echo "<td class='even req' style='text-align: center;'>";
							if (!$startNewRow AND $row2['test_environment'] != $rowLatest['test_environment'])
								echo "<span style='color: red;'>&lowast;</span> ";
							
								if ($row2['test_environment'] > 0) {
									echo htmlspecialchars($_test_envs[$row2['test_environment']]['environment_name'], ENT_QUOTES, 'UTF-8') ;
								}
								echo "</td>";
								
							//Requires Logging
							echo "<td class='even req' style='text-align: center;'>";
							if (!$startNewRow AND $row2['requires_logging'] != $rowLatest['requires_logging'])
								echo "<span style='color: red;'>&lowast;</span> ";
								echo ($row2['requires_logging']==1?'Yes':'No') ;
								echo "</td>";
								
							//tier
							echo "<td class='even req' style='text-align: center;'>";
							if (!$startNewRow AND $row2['tier'] != $rowLatest['tier'])
								echo "<span style='color: red;'>&lowast;</span> ";
								echo htmlspecialchars(substr($row2['tier_name'],strpos($row2['tier_name'],"(")+1,-1), ENT_QUOTES, 'UTF-8') ;
							echo "</td>";
							
							
							//Included version
							echo "<td class='even req' ";
							if (!$startNewRow)
								echo " colspan='2' style='text-align: center;border-right: 0px;'";
							else
								echo " style='text-align: center;'";
							echo ">";
								if ($startNewRow) {
									//if current display is for 'all versions', then display all versions attached to this requirement
									//if current display is for 'specific version', then display only specific version name
									if ($_POST['ver_id']==0) {
										if ($row2['version_control']) {
											$versionControl = trim($row2['version_control'], ',');
											$versionNumbers = explode(",", $versionControl);

											if (!empty($versionNumbers)) {
												$latestVersionId = max($versionNumbers);
												echo isset($_trpms_versions[$latestVersionId]['display_name']) ? htmlspecialchars($_trpms_versions[$latestVersionId]['display_name'], ENT_QUOTES, 'UTF-8') : '';
											}
										}
										else {
											//look for previous version to find the max version used for this test case
											#find all test cases for this subject_ref_id
											$_tc_ver_list = $_tc_sub_ref_arr[$row2['subject_ref_id']];
											
											#do we have more than 1 version? if yes, we proceed to find the prev version of the test case
											if (count($_tc_ver_list) > 1) { 
												#we remove the latest version
												unset($_tc_ver_list[$row2['Version']]);
												#we get the 2nd lastest version test case id
												$_2nd_lastest_tc_id = $_tc_ver_list[max(array_keys($_tc_ver_list))];
												#we find the inscope versions for the 2nd lastest testcase
												$_2nd_latest_ver = $_tc_arr[$_2nd_lastest_tc_id]['version_control'];
												
												#we extract and convert to readable trpms version
												echo htmlspecialchars($_trpms_versions[max(array_filter(explode(",",$_2nd_latest_ver)))]['display_name'], ENT_QUOTES, 'UTF-8');
											}
										}
										
									}
									else {	//display only the current viewing version
										echo htmlspecialchars($_trpms_versions[$_POST['ver_id']]['display_name'], ENT_QUOTES, 'UTF-8');
									}
								}
							echo "</td>";
																
							if ($startNewRow) {
								//view/develop requirements button
								echo "<td class='even'>";	
									//view req details button											
									echo "<div id='viewTCDetail-". $row2['test_case_id'] ."' style='padding-left: 8px;cursor: pointer;float: left;";
									if ($test_case_id == $row2['test_case_id'])
										echo "display: none;";
									echo "'>";
										echo "[+]";	
									echo "</div>";
													
									//hide req details button											
									echo "<div id='hideTCDetail-". $row2['test_case_id'] ."' style='padding-left: 15px;cursor: pointer;float: left;";
									if ($test_case_id != $row2['test_case_id'])
										echo "display: none;";
									echo "'>";
										echo "[-]";	
									echo "</div>";
									
									echo "<div style='float: right;margin-right: -14px'>";
									echo "<input type='checkbox' value='". $row2['test_case_id'] ."' class='header-".$row2['header_id']."' name='selected_TC'>";
									//store subject_ref_id reference in hidden element
									echo "<input type='hidden' value='".$row2['subject_ref_id']."' id='lookup_sub_ref_id-tc_id-". $row2['test_case_id']."' />";
									echo "</div>";
									
								echo "</td>";
							}
							echo "<td class='center_r'>&nbsp;</td>";
							echo "</tr>";
											
							//view details
							echo "<tr id='tc_details-". $row2['test_case_id'] ."' ";
							if ($test_case_id != $row2['test_case_id'])
								echo "style='display: none;'";
							if (!$startNewRow)
								echo " class='subRefID-". $prevTCID ."' ";
							echo ">";
								echo "<td class='even req' style='padding-left: 5px;";
								if ($startNewRow)
									echo "' colspan='13'";
								else 
									echo "border-right: 0px;' colspan='14'";
								echo ">";
									
									echo "<div style='padding-top: 10px;width: 670px;'>";
										echo "<div style='padding-top: 10px;padding-bottom: 10px;'>";
											echo "<span class='separator' style='padding-left: 5px;'>Test Case Version</span> ". (int)$row2['Version'];
											echo "<span class='separator' style='padding-left: 50px;'>Last Modified:</span> ". htmlspecialchars($row2['last_modified'], ENT_QUOTES, 'UTF-8');
											if ($row2['modifier_name'] == '')
												$modifierName = "N/A";
											else
												$modifierName = $row2['modifier_name'];
											  echo "<span class='separator' style='padding-left: 50px;'>Modified By:</span> ". htmlspecialchars($modifierName, ENT_QUOTES, 'UTF-8');
												echo "</div>";
										
										echo "<table style='border: 0;'>";
												
										//test description		
										echo "<tr><th class='tc_detail' align='left' style='width: 160px;'>Test Description ";
										//compare with current version
										if (!$startNewRow AND toMagicQuoteString($row2['test_description']) != toMagicQuoteString($rowLatest['test_description']))
											echo "<span style='color: red;'>&lowast;</span>";
										echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";											
										echo "<td class='tc_detail' >". nl2br(htmlspecialchars($row2['test_description'], ENT_QUOTES, 'UTF-8')) ."</td>";
										echo "</tr>";
										
										//precondition		
										echo "<tr><th class='tc_detail' align='left'>Precondition ";
										//compare with current version
										if (!$startNewRow AND toMagicQuoteString($row2['preconditions']) != toMagicQuoteString($rowLatest['preconditions']))
											echo "<span style='color: red;'>&lowast;</span>";
										echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";											
										echo "<td class='tc_detail'>". nl2br(htmlspecialchars($row2['preconditions'], ENT_QUOTES, 'UTF-8')) ."</td>";
										echo "</tr>";
										//test procedure		
										echo "<tr><th class='tc_detail' align='left'>Test Procedure ";
										//compare with current version
										if (!$startNewRow AND toMagicQuoteString($row2['test_procedure']) != toMagicQuoteString($rowLatest['test_procedure']))
											echo "<span style='color: red;'>&lowast;</span>";
										echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";											
										echo "<td class='tc_detail'>". nl2br(htmlspecialchars($row2['test_procedure'], ENT_QUOTES, 'UTF-8'));
										echo "</td>";
										echo "</tr>";
										
										//expected result		
										echo "<tr><th class='tc_detail' align='left'>Expected Results ";
										//compare with current version
										if (!$startNewRow AND toMagicQuoteString($row2['expected_results']) != toMagicQuoteString($rowLatest['expected_results']))
											echo "<span style='color: red;'>&lowast;</span>";
										echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";											
										echo "<td class='tc_detail'>". nl2br(htmlspecialchars($row2['expected_results'], ENT_QUOTES, 'UTF-8')) ."</td>";
										echo "</tr>";
										
										//Internal Comment	
										echo "<tr><th class='tc_detail' align='left'>Internal Comment ";
										//compare with current version
										if (!$startNewRow AND toMagicQuoteString($row2['comment']) != toMagicQuoteString($rowLatest['comment']))
											echo "<span style='color: red;'>&lowast;</span>";
										echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";											
										echo "<td class='tc_detail'>". nl2br($row2['comment']) ."</td>";
										echo "</tr>";
										
										//requirement IDS		
										echo "<tr><th class='tc_detail' align='left'>Requirement ID ";
										//compare with current version
										if (!$startNewRow AND $row2['tdg_requirement'] != $rowLatest['tdg_requirement'])
											echo "<span style='color: red;'>&lowast;</span>";
										echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";											
										echo "<td class='tc_detail'>";
										$sqlSELECT = "
											SELECT 
												req.req_id, 
												req.subject_id, 
												req.subject_ref_id, 
												sub.display_name, 
												req.req_version 
											FROM {$rms_req_table} AS req
											LEFT JOIN {$rms_subject_table} AS sub ON sub.subject_id = req.subject_id
											WHERE ? LIKE CONCAT('%,', req.req_id, ',%')
											ORDER BY sub.subject_id, req.subject_ref_id";

										$sqlParams = [
											$row2['tdg_requirement']
										];
										$sqlParamsType = "s";

										$result_req = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
										$rows = $result_req->findAll();

										$req_count = $result_req->getAffectedRows();
										$req_list = '';
										if ($req_count > 0) {
											foreach($rows as $row_req){
												if ($startNewRow) {
													//check if this is the latest version of the requirement. if not, then notify user.
													$sqlSELECT = "
														SELECT 
															req_id,
															version 
														FROM {$rms_req_table}
														WHERE subject_ref_id = ? 
														AND subject_id = ?
														ORDER BY req_version DESC";

													$sqlParams = [
														(int)$row_req['subject_ref_id'],
														(int)$row_req['subject_id']
													];
													$sqlParamsType = "ii";

													$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
													$rowTemp = $resultTemp->findOne();
													if ($rowTemp['req_id'] != $row_req['req_id']) {
														$diffVer = "<span style='color: red;'>*Old Version</span>";
													}
													else
														$diffVer = '';
												}
												else
													$diffVer = '';
													
												$req_list = $req_list. $row_req['display_name'] ."-". $row_req['subject_ref_id'] ."(Ver.". $row_req['req_version'] ." ".$diffVer."), ";
											}
										}
										if ($req_list == '') 
											echo "N/A";
										else
											echo substr($req_list,0,-2);
										echo "</td>";
										echo "</tr>";
										//Program type	
										echo "<tr><th class='tc_detail' align='left'>Program ";
										//compare with current version
										if (!$startNewRow AND ($row2['ue_program'] != $rowLatest['ue_program'] OR $row2['sim_program'] != $rowLatest['sim_program']))
											echo "<span style='color: red;'>&lowast;</span>";
										echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";
										echo "<td class='tc_detail'>";
										$program = '';
										if ($row2['sim_program'] == 1) 
											$program = $program. "SIM, ";
										if ($row2['ue_program'] == 1) 
											$program = $program. "UE, ";
										
										echo substr($program, 0, -2);
										echo "</td>";
										echo "</tr>";
										
										//multibrand	
										echo "<tr><th class='tc_detail' align='left'>Multi-Brand Option ";
										//compare with current version
										if (!$startNewRow AND $row2['multibrand_option'] != $rowLatest['multibrand_option'])
											echo "<span style='color: red;'>&lowast;</span>";
										echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";
										echo "<td class='tc_detail'>";
											echo htmlspecialchars($row2['multibrand_name'], ENT_QUOTES, 'UTF-8');
										echo "</td>";
										echo "</tr>";
										//Related Test Case
										echo "<tr><th class='tc_detail' align='left'>Related Test Case";
										//compare with current version
										if (!$startNewRow AND ($row2['related_tc_trp_id'] != $rowLatest['related_tc_trp_id'] OR $row2['related_tc_ref_id'] != $rowLatest['related_tc_ref_id']))
											echo "<span style='color: red;'>&lowast;</span>";
										echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";
										echo "<td class='tc_detail'>";
											if ($row2['related_tc_ref_id']!="") 
												echo htmlspecialchars($trpArr[$row2['related_tc_trp_id']], ENT_QUOTES, 'UTF-8')."-TC-".htmlspecialchars($row2['related_tc_ref_id'], ENT_QUOTES, 'UTF-8');
											else 
												echo "N/A";

										echo "</th>";
										echo "</tr>";
											
										//Test Environment
										echo "<tr><th class='tc_detail' align='left'>Test Environment";
										//compare with current version
										if (!$startNewRow AND $row2['test_environment'] != $rowLatest['test_environment'])
											echo "<span style='color: red;'>&lowast;</span>";
											echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";
											echo "<td class='tc_detail'>";
											if ($row2['test_environment'] > 0) {
												echo htmlspecialchars($_test_envs[$row2['test_environment']]['environment_name'], ENT_QUOTES, 'UTF-8');
											}
											echo "</td>";
											echo "</tr>";
											
										//Requires Logging
										echo "<tr><th class='tc_detail' align='left'>Requires Logging";
										//compare with current version
										if (!$startNewRow AND $row2['requires_logging'] != $rowLatest['requires_logging'])
											echo "<span style='color: red;'>&lowast;</span>";
											echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";
											echo "<td class='tc_detail'>";
											echo ($row2['requires_logging']==1?'Yes':'No');
											echo "</td>";
											echo "</tr>";
										
										//old test case id		
										echo "<tr><th class='tc_detail' align='left'>Prev Test Case ID ";
										//compare with current version
										if (!$startNewRow AND $row2['test_case_tcg_id'] != $rowLatest['test_case_tcg_id'])
											echo "<span style='color: red;'>&lowast;</span>";
										echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";
										echo "<td class='tc_detail'>";
										if ($row2['test_case_tcg_id'] == '') 
											echo "N/A";
										else 
											echo nl2br($row2['test_case_tcg_id']);
										echo "</td>";
										echo "</tr>";

 										//used in versions
										echo "<tr><th class='tc_detail' align='left'>Used in TRP Versions";
										echo "<div style='float: right;padding-right: 5px;padding-bottom: 5px;'><span class='separator' ></span></div></th>";										
										if ($row2['version_control'] != ',') {
											/*
											$sqlSELECT = "SELECT * FROM ". $trpms_version_table;
											$sqlSELECT = $sqlSELECT ." WHERE '". $row2['version_control'] ."' LIKE CONCAT('%,',ver_id,',%')";
											$sqlSELECT = $sqlSELECT ." ORDER BY ver_id";
											
											$result_ver = mysql_query($sqlSELECT);
											$ver_count=mysql_num_rows($result_ver);
											$allVerID = '';
											if ($ver_count > 0) {		
												while($row_ver = mysql_fetch_array($result_ver)){
													$allVerID = $allVerID. $row_ver['display_name'] .", ";
												}
												echo "<td class='tc_detail'>". substr($allVerID,0,-2) ."</td>";
											} 
											*/											
											
											$_ver_id_arr = array_filter(explode(",",$row2['version_control']));
											$allVerID = array();
											foreach($_ver_id_arr AS $_ver_id) {
												$allVerID[] = $_trpms_versions[$_ver_id]['display_name'];
											}
																						
											if(true) {
												echo "<td class='tc_detail'>". implode(",",$allVerID) ."</td>";
											}												
											else
												echo "<td class='tc_detail'>N/A</td>";									
										}	else
											echo "<td class='tc_detail'>N/A</td>";
										echo "</tr>";
										
										echo "</table>";
																
																			
										///check if there are previous versions
										if ($startNewRow) {
											/*
											$sqlSELECT = "SELECT version_control FROM ". $trpms_test_case_table ." WHERE subject_ref_id=". $row2['subject_ref_id'] ." AND tcg_subject=". $row2['tcg_subject'] ." AND test_case_id<>". $row2['test_case_id'] ." AND Version<". $row2['Version'];
											
											$resultPrev = mysql_query($sqlSELECT);
											$count = mysql_num_rows($resultPrev);
											*/
											
											$count = count($_tc_sub_ref_arr[$row2['subject_ref_id']]);	

											if ($count > 1) {
												echo "<div id='tc_list_showPrev_btn-". (int)$row2['test_case_id'] ."' style='float: left;padding-bottom: 7px;padding-top: 5px;font-weight: bold;cursor: pointer;'>[+ Show Previous Versions]</div>";
												echo "<div id='tc_list_hidePrev_btn-". (int)$row2['test_case_id'] ."' style='float: left;padding-bottom: 7px;padding-top: 5px;font-weight: bold;cursor: pointer;display: none;'>[- Hide Previous Versions]</div>";
											}
										}
									echo "</div>";
								echo "</td>";
								
								if ($startNewRow) {
									//buttons
									echo "<td class='even'>";
										//edit req details button	
										echo "<div id='editTCDetail-". $row2['test_case_id'] ."' style='cursor: pointer;padding-left: 15px;'>";
											echo "<img border='0' src='images/edit_icon.png' alt='Edit Test Case' height='20' width='20'/>";	
										echo "</div>";
									echo "</td>";
									
									$prevSubRefID = $row2['subject_ref_id'];
									$prevTCID = $row2['test_case_id'];
									$rowLatest = $row2;
								}
								
								echo "<td class='center_r'>&nbsp;</td>";
							echo "</tr>";
							
							if ($checkTCVer==0) {
								
								//check if there are previous versions, if so, display them first, before going to next subject ref id
								/*
								$sqlSELECT = "SELECT test_case_id FROM ". $trpms_test_case_table ." WHERE tcg_subject=". $row2['tcg_subject'] ." AND subject_ref_id=". $row2['subject_ref_id'] . " AND Version < ". $row2['Version'];
								$resultPrev = mysql_query($sqlSELECT);
								$count = mysql_num_rows($resultPrev);
								*/
								$count = count($_tc_sub_ref_arr[$row2['subject_ref_id']]);
								if ($count > 0) {
									get_testcase ($headerID,$tcgSub,$tcgSubName,$row2['test_case_id']);
								}
							}
							
							
						//}
					}
				}
			}
			
			//function check header active or not
			function check_header_active(int $header_id): bool {
				global $trpms_test_case_table;
				global $trpms_header_table;
				global $DB;
				global $DB_SECURE;
				
				$sqlSELECT = "
					SELECT test_case_id 
					FROM {$trpms_test_case_table} 
					WHERE header_id = ?";

				$sqlParams = [
					$header_id
				];
				$sqlParamsType = "i";

				if ($_POST['ver_id'] != 0) {
					$sqlSELECT .= " AND version_control LIKE ?";
					$sqlParams[] = "%," . (int)$_POST['ver_id'] . ",%";
					$sqlParamsType .= "s";
				}

				$resultTCCheck = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$countTCCheck = $resultTCCheck->getAffectedRows();
				
				if ($countTCCheck > 0) {
					return true;
				}
				else {
					//check if there are any headers under this header
					$sqlSELECT = "
						SELECT header_id 
						FROM {$trpms_header_table} 
						WHERE parent_id = ?";

					$sqlParams = [
						$header_id
					];
					$sqlParamsType = "i";

					$resultHeaderCheck = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
					$rows = $resultHeaderCheck->findAll();

					$countHeaderCheck = count($rows);

					if ($countHeaderCheck > 0) {
						foreach($rows as $row){
							$activeHeader = check_header_active($row['header_id']);
							
							if ($activeHeader)
								return true;
						}
					}
					else {
						return false;
					}

					return false;
				}
			}
			
			//function to get header levels
			function get_subject_tc_n_header(int $tcgSub, string $tcgSubName, int $parentID, string $id_prefix, int $outputType, int $currentHeader, int $selfHeaderID): void {
				global $trpms_verion_table;
				global $trpms_test_case_table;
				global $trpms_header_table;
				global $brand_table;
				global $category_table;
				global $trpms_multibrand_table;
				global $trpms_Versions,$trpms_MaxDraftVer;
				global $DB;
				global $DB_SECURE;
				
				//if outputType=1, output requirements that are not under any header
				if ($outputType==1 AND $parentID==0 AND $currentHeader != -1)
					get_testcase(0,$_POST['tcg_subject'],$tcgSubName,0);
				
				$sqlSELECT = "
					SELECT * 
					FROM {$trpms_header_table}
					WHERE subject_id = ? 
					AND parent_id = ?
					ORDER BY header_index";
				
				$sqlParams = [
					(int)$_POST['tcg_subject'],
					$parentID
				];
				$sqlParamsType = "ii";
				
				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$count = $result->getAffectedRows();
				$rows = $result->findAll();
				
				$header_counter = 1;
				//if header_id=-1 then display references only
				if ($currentHeader == -1) {
						
					echo "<tr>";
						echo "<td class='center_l' style='background-color: #eee;border: 1px solid #ccc;border-right: 0; border-top: 0;'>&nbsp;</td>";
							//testcase ID holder
							echo "<td class='reqHeader' style='border-right: 0;'></td>";
							//specification/header
							echo "<td class='reqHeader' style='border-right: 0;font-size: ";
								if ($id_prefix == "") {
									echo "13pt;";
								} 
								else {
									echo "11pt;";
								}
							echo "'>References</td>";									
							//place holder for buttons
							echo "<td class='reqHeader' style='border-right: 0;' colspan='12'>";
								//edit header button
								/*
								echo "<div id='editHeader-". $row['header_id'] ."' style='cursor: pointer;padding-right: 30px;float: right;'>";
									echo "<img width='20' height='20' border='0' alt='Edit Requirement' src='images/edit_icon.png'>";
								echo "</div>";
								*/
							echo "</td>";
																					
									
						echo "<td class='center_r reqHeader'>&nbsp;</td>";
						echo "</tr>";	
							
						//look for requirements under this header
						get_testcase(-1,$_POST['tcg_subject'],$tcgSubName,0);
						
				}
				else if ($count > 0) {
					foreach($rows as $row){
					
						//check if there are any requirements under this header, if not, then dont display
						//$headerActive = check_header_active($row['header_id']);
						$headerActive = true; //always display header in editing mode
						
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
								echo "<tr>";
								echo "<td class='center_l' style='background-color: #eee;border: 1px solid #ccc;border-right: 0; border-top: 0;'>&nbsp;</td>";
									//testcase ID holder
									echo "<td class='reqHeader' style='border-right: 0;'></td>";
									//testcase/header
									echo "<td class='reqHeader' style='border-right: 0;font-size: ";
										if ($id_prefix == "") {
											echo "13pt;";
										} 
										else {
											echo "11pt;";
										}
									echo "'><div id='section_header_number-".$row['header_id'] ."' style='display: inline;'>". $header_id. "</div> - ". $header ."</td>";									
									//place holder for buttons
									echo "<td class='reqHeader' style='border-right: 0;' colspan='13'>";
										//select-all checkbox
										echo "<div style='float: right;font-size: 8pt;'>";
											echo "Select All<input type='checkbox' id='checkAll-". $row['header_id'] ."'>";
										echo "</div>";
										
										//edit header button								
										echo "<div id='editHeader-". $row['header_id'] ."' style='cursor: pointer;padding-right: 30px;float: right;'>";
											echo "<img width='20' height='20' border='0' alt='Edit Requirement' src='images/edit_icon.png'>";
										echo "</div>";
										
									echo "</td>";
																							
									
								echo "<td class='center_r reqHeader'>&nbsp;</td>";
								echo "</tr>";	
								
								//look for testcase under this header
								get_testcase($row['header_id'],$_POST['tcg_subject'],$tcgSubName,0);
								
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
									AND parent_id = ?";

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
									get_subject_tc_n_header($tcgSub,$tcgSubName,$row['header_id'],$new_id_prefix,$outputType,$currentHeader,$selfHeaderID);
								}
							}
							$header_counter++;
						}
					}
				}

			}
			
			//generate TRP buttons
			echo "<div id='generate_choices' style='float: right;padding-top: 4px;padding-left: 5px;padding-right: 10px;'>";
				echo " for ";
				//version
				echo "<select id='generate_version_option'>";

					foreach($trpms_Versions AS $_ver_id => $rowVersion) {
						echo "<option value='". (int)$rowVersion['ver_id'] ."'>". htmlspecialchars($rowVersion['display_name'], ENT_QUOTES, 'UTF-8') ."</option>";
					}
					
				echo "</select>";
				
			echo "</div>";
			echo "<div style='float: right;'>";
				echo "<span class='ds' style=''>";
					echo "<span class='lsbb'>";
							echo "<input id='generateTRP_Btn' class='lsb' type='button' value='Generate TRP'>";
					echo "</span>";
				echo "</span>";
			echo "</div>";
			
			echo "<div style='display: none;'>";
			echo "<form id='download_excel' action='export_trp_to_excel.php' method='POST' target='results'>";
				echo "<input id='filename_excel' type='text' name='filename_excel' />";
				echo "<input type='text' name='check' value='999' />";
			echo "</form>";
			
			echo "</div>";
			echo "<iframe id='results' name='results' style='display: none;'></iframe>";
			
			
			//separator
			echo "<div style='float: right;padding-top: 7px;padding-right: 20px;'><span class='separator'></span></div>";
			
			//Requirement mapping checker
			echo "<div id='req_mapping_checker' style='float: right;padding-right: 20px;'>";
				echo "<span class='ds'>";
					echo "<span class='lsbb'>";
						echo "<input class='lsb' type='button' value='Requirement Mapping Checker'>";
					echo "</span>";
				echo "</span>";
			echo "</div>";	
							
			echo "<div class='clear'></div>";	
			
			//tabs
			echo "<ul class='tabrow'>";
				echo "<li class='selected' id='test_case_tab'>Test Cases</li>";			
				echo "<li id='general_info_tab'>General Info</li>";
			echo "</ul>";
			echo "<div class='clear'></div>";
			
			//General info table
			echo "<div id='general_info_list_wrapper' style='display: none;'>";
			echo "<div id='general_info_marker'></div>";
			echo "<table class='projectInfo noTop' cellspacing=0>";
					//top row
					echo "<thead>";
						echo "<tr>";
							echo "<th class='center_l'>&nbsp;</th>";						
							echo "<th class='project_name' colspan='3'>";
								echo "<div style='float: left;padding-top: 5px;'>". htmlspecialchars($testAreaName, ENT_QUOTES, 'UTF-8') ." - General Information</div>";
							echo "</th>";
							echo "<th class='center_r'>&nbsp;</th>";
						echo "</tr>";
					echo "</thead>";
					
					//control row
					echo "<tr class='fixed_data'>";
						echo "<td class='center_l'>&nbsp;</td>";
						echo "<td class='even' colspan='3'>";
						
							//buttons
							echo "<div style='width: 100%;padding-top: 10px;'>";
								
								if ($test_case_id == 0) {
							
								//modify button
								echo "<div id='modify_general_info_btn' style='float: left;>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Modify General Info'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";
								}
								echo "<div class='clear'></div>";
							echo "</div>";
							
							//show info
							echo "<div id='show_general_info' style='padding-top: 10px;'>";
							$sqlSELECT = "
								SELECT 
									sub.*, 
									user.display_name AS modifierName 
								FROM {$trpms_subject_table} AS sub
								LEFT JOIN {$user_table} AS user ON user.user_id = sub.modified_by
								WHERE sub.tcg_subject_id = ?";
							
							$sqlParams = [
								(int)$_POST['tcg_subject']
							];
							$sqlParamsType = "i";
							
							$resultSub = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
							$rowSub = $resultSub->findOne();
								
								echo "<table class='addProject' cellspacing='0'>";							
									//display name
									echo "<tr>";
										echo "<th class='row_name' width='150'>Test Area Acronym</th>";
										echo "<td class='input_data'>";
										echo "<div style='padding: 5px;word-wrap: break-word;white-space: normal;width: 800px;'>";
											echo htmlspecialchars($rowSub['display_name'], ENT_QUOTES, 'UTF-8');
										echo "</div>";
										echo "</td>";
									echo "</tr>";
									
									//full name description
									echo "<tr>";
										echo "<th class='row_name' width='150'>Full Name</th>";
										echo "<td class='input_data'>";
										echo "<div style='padding: 5px;word-wrap: break-word;white-space: normal;width: 800px;'>";
											echo htmlspecialchars($rowSub['Description'], ENT_QUOTES, 'UTF-8');
										echo "</div>";
										echo "</td>";
									echo "</tr>";
									
									//Last Modified
									echo "<tr>";
										echo "<th class='row_name' width='150'>Last Modified</th>";
										echo "<td class='input_data'>";
										echo "<div style='padding: 5px;word-wrap: break-word;white-space: normal;width: 800px;'>";
											echo htmlspecialchars($rowSub['last_modified'], ENT_QUOTES, 'UTF-8');
										echo "</div>";
										echo "</td>";
									echo "</tr>";
									
									//Modified by
									echo "<tr>";
										echo "<th class='row_name' width='150'>Modified By</th>";
										echo "<td class='input_data'>";
										echo "<div style='padding: 5px;word-wrap: break-word;white-space: normal;width: 800px;'>";
											echo htmlspecialchars($rowSub['modifierName'], ENT_QUOTES, 'UTF-8');
										echo "</div>";
										echo "</td>";
									echo "</tr>";
								echo "</table><br>";
							echo "</div>";
							
							//edit info
							echo "<div id='edit_general_info' style='padding-top: 10px;display: none;'>";
								echo "<form name='general_info_form' id='general_info_form'>";
								echo "<table class='addProject' cellspacing='0'>";							
									//display name
									echo "<tr>";
										echo "<th class='row_name' width='150'>Test Area Acronym</th>";
										echo "<td class='input_data'>";
										echo "<input id='generalInfo_display_name' type='text' size='30' maxlength='50' value='". htmlspecialchars($rowSub['display_name'], ENT_QUOTES) ."'>";
										echo "</td>";
									echo "</tr>";
									
									//full name description
									echo "<tr>";
										echo "<th class='row_name' width='150'>Full Name</th>";
										echo "<td class='input_data'>";
										echo "<input id='generalInfo_description' type='text' size='100' maxlength='500' value='". htmlspecialchars($rowSub['Description'], ENT_QUOTES) ."'>";
										echo "</td>";
									echo "</tr>";
									
									//buttons
									echo "<tr>";
										echo "<td class='odd' colspan='4'>";
												//Cancel button
												echo "<div id='cancelUpdateGeneralInfo_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Cancel'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";
												
												//update header button
												echo "<div style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input id='updateGeneralInfo_Btn' class='lsb' type='button' value='Update General Info'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";											
										echo "</td>";
									echo "</tr>";
								echo "</table><br>";
								echo "</form>";
							echo "</div>";
						echo "</td>";
						echo "<td class='center_r'>&nbsp;</td>";
					echo "</tr>";
			echo "</table>";
			echo "</div>";
			
			//testcase table
			echo "<div id='test_case_list_wrapper'>";
			echo "<div id='test_case_marker'></div>";
			echo "<table class='projectInfo noTop' cellspacing=0>";
					echo "<thead>";
						echo "<tr>";
							echo "<th class='center_l'>&nbsp;</th>";						
							echo "<th class='project_name' colspan='3'>
								<div style='float: left;padding-top: 7px;'>". htmlspecialchars($testAreaName, ENT_QUOTES, 'UTF-8') ." - Test Cases</div>";
								
							
							//Scope Bundle Control
							#are we on the latest draft version?
							if ($_POST['ver_id']==$trpms_MaxDraftVer AND $trpms_MaxDraftVer != false) {
								echo "<div style='float: right;padding-top: 5px;padding-left: 5px;'>";
									echo "<select id='scope_bundle_id'>";
										//get all scope bundle
										$sqlSELECT = "
											SELECT * 
											FROM trpms_scope_bundle 
											ORDER BY display_name ASC";

										$result2 = $DB_SECURE->query($sqlSELECT);
										$rows = $result2->findAll();

										echo "<option value='0'>------</option>";
										foreach($rows as $row2){
											echo "<option value='" . htmlspecialchars($row2['scope_bundle_id']) . "'>";
											echo htmlspecialchars($row2['display_name']) . "</option>";
										}
									echo "</select>";
								echo "</div>";
							
								//filter ver button
								echo "<div id='add_tc_in_scope_bundle_btn' style='float: right;padding-top: 1px;'>";
									echo "<span class='ds' style=''>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Add selected test case(s) in Scope Bundle'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";
							}
							else {
								echo "<div style='float: right;padding-top: 7px;font-style: italic;color: #B8860B;'><u>Scope Bundle</u>:  Please select latest DRAFT version first</div>";
							}
							echo "</th>";
							echo "<th class='center_r'>&nbsp;</th>";
						echo "</tr>";
					echo "</thead>";	
					
					//test case modification area
					echo "<tr class='fixed_data'>";
					echo "<td class='center_l'>&nbsp;</td>";
					echo "<td class='even' colspan='3'>";
						if ((!isset($_POST['header_id']) OR $_POST['header_id']==0) AND $test_case_id == 0) {
						//Add new header
						echo "<div style='float: left;width: 100%;'>";
							
								echo "<div id='show_new_header_form' style='float: left;padding-top: 1px;'>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Add Section Header'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";	
								
								//Add new test case
								echo "<div id='show_new_test_case_form' style='float: left;padding-top: 1px;'>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Add Test Case'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";
							
							//version filter
							//drop down menu
							echo "<div style='float: right;padding-top: 5px;padding-left: 5px;'>";
								echo "<select id='ver_filter_option'>";
									echo "<option value='0'>All Versions</option>";
									
									foreach($trpms_Versions AS $_ver_id => $_ver_data) {
										echo "<option value='". $_ver_id ."'";
											if ($_POST['ver_id'] == $_ver_id)
												echo " selected";
										echo ">". htmlspecialchars($_ver_data['display_name'], ENT_QUOTES, 'UTF-8');
										if ($_ver_data['status']==0) {
											echo " [DRAFT]";
										}
										echo "</option>";
									}
								echo "</select>";
							echo "</div>";
						
							//filter ver button
							echo "<div id='filter_ver_btn' style='float: right;padding-top: 1px;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Show Test Cases In'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
						echo "</div>";
						}
						//add header form
						echo "<div id='add_header_form' style='padding-top: 10px;padding-bottom: 10px;";
							if (!isset($_POST['header_id']) OR $_POST['header_id'] == 0)
								echo "display: none;";
						echo "'>";
							echo "<b><u>";
							if (isset($_POST['header_id']) AND $_POST['header_id'] == 0)
								echo " Add New Section Header";
							else 
								echo " Edit Section Header";
							echo "</u></b><br>";
							echo "<form name='header_form' id='header_form'>";
							echo "<table class='addProject' cellspacing='0'>";
							
								//get current header info
								$rowHeader = [];
								if (isset($_POST['header_id']) AND $_POST['header_id'] != 0) {
									$sqlSELECT = "
										SELECT * 
										FROM {$trpms_header_table} 
										WHERE header_id = ?";

									$sqlParams = [
										(int)$_POST['header_id']
									];
									$sqlParamsType = "i";

									$resultHeader = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
									$rowHeader = $resultHeader->findOne();
									$parent_id = $rowHeader['parent_id'];
								}
								else
									$parent_id = 0;

								//parent header
								echo "<tr>";
									echo "<th class='row_name' width='150'>Add Under Section</th>";
									echo "<td class='input_data'>";
										//select header
										echo "<select id='header_option_header_form'>";
											echo "<option value='0'>--Root--</option>";
											//get all headers as drop down list option
											get_subject_tc_n_header($_POST['tcg_subject'],$testAreaName,0,"",3,$parent_id,(isset($_POST['header_id']) ? (int)$_POST['header_id'] : 0));
										echo "</select>";
									echo "</td>";
								echo "</tr>";
								
								//header index
								echo "<tr>";
									echo "<th class='row_name' width='150'>Order Index</th>";
									echo "<td class='input_data'><div id='header_index_option_wrapper'>";
										//select index
										echo "<select id='header_index_option'>";
											echo "<option value='1'>First</option>";
											//get all headers under the same parent 
											$sqlSELECT = "
												SELECT 
													header_name, 
													header_index,
													header_id 
												FROM {$trpms_header_table} 
												WHERE subject_id = ?";

											$sqlParams = [
												(int)$_POST['tcg_subject']
											];
											$sqlParamsType = "i";

											if (($_POST['header_id'] ?? 0) == 0) {	
												$sqlSELECT .= " AND parent_id = 0";
											} else {
												$sqlSELECT .= " AND parent_id = ?";
												$sqlParams[] = (int)$rowHeader['parent_id'];
												$sqlParamsType .= "i";
											}

											$sqlSELECT .= " ORDER BY header_index";

											$resultSib = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
											$rows = $resultSib->findAll();

											$count = count($rows);
											if ($count > 0) {
												$found = false;
												foreach($rows as $rowSib){
													if ($rowSib['header_id'] == ($_POST['header_id'] ?? 0)){
														$found = true;
													}
													else {
														echo "<option value='". ($rowSib['header_index']+1) ."'";
														if ($rowSib['header_id'] != ($_POST['header_id'] ?? 0) AND !$found)
															echo " selected='selected'";
														echo ">After: ". htmlspecialchars($rowSib['header_name'], ENT_QUOTES, 'UTF-8') ."</option>";
													}
												}
											}												
										echo "</select>";
									echo "</div></td>";
								echo "</tr>";
								
								//header
								echo "<tr>";
									echo "<th class='row_name' width='150'>Section Header Name</th>";
									echo "<td class='input_data'><input id='header_name' type='text' size='80' maxlength='500'";
									if (isset($_POST['header_id']) AND $_POST['header_id'] != 0 )
										echo "value='". htmlspecialchars($rowHeader['header_name'], ENT_QUOTES, 'UTF-8') ."'";
									echo "></td>";
								echo "</tr>";
								
								if (isset($_POST['header_id']) AND $_POST['header_id'] != 0 ) {
								//current header number
									echo "<tr>";
										echo "<th class='row_name' width='150'>Section Number</th>";
										echo "<td class='input_data'><div id='current_header_num'></div></td>";
									echo "</tr>";
								}
								
								//buttons
								echo "<tr>";
									echo "<td class='odd' colspan='4'>";
										if (isset($_POST['header_id']) AND $_POST['header_id'] != 0) {
											//Cancel button
											echo "<div id='cancelUpdateHeader_Btn' style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input class='lsb' type='button' value='Cancel'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";
											
											//update header button
											echo "<div style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input id='updateHeader_Btn' class='lsb' type='button' value='Update Section Header'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";											
										}
										else {
											//cancel form button
											echo "<div id='cancelHeader_Btn' style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input class='lsb' type='button' value='Cancel'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";
											
											//add button
											echo "<div style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input id='addHeader_Btn' class='lsb' type='button' value='Create Section Header'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";
										}
									echo "</td>";
								echo "</tr>";
							echo "</table>";
							echo "</form>";
							echo "<br>";
						echo "</div>";
										
						//add test case form
						echo "<div id='add_test_case_form' style='padding-top: 10px;padding-bottom: 10px;";
							if ($test_case_id == 0 )
								echo "display: none;";
								
						echo "'>";
							echo "<b><u>";
								if ($test_case_id != 0) {
									echo "Edit Test Case";
								}
								else {
									echo "Add New Test Case";
								}
							echo "</u></b><br>";
							echo "<form name='test_case_form' id='test_case_form'>";
							echo "<table class='addProject' cellspacing='0'>";
								if ($test_case_id != 0) {
									//get existing test case values
									$sqlSELECT = "
										SELECT * 
										FROM {$trpms_test_case_table}
										WHERE test_case_id = ?";

									$sqlParams = [
										(int)$test_case_id
									];
									$sqlParamsType = "i";

									$resultCurrent = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
									$rowCurrent = $resultCurrent->findOne();						
									
									//Test Case ID
									echo "<tr>";
										echo "<th class='row_name' width='150'>Test Case ID</th>";
										echo "<td class='input_data'>";
											echo htmlspecialchars($testAreaName, ENT_QUOTES, 'UTF-8')."-TC-".(int)$rowCurrent['subject_ref_id'];
											if (isset($rowCurrent['test_case_tcg_id']) AND $rowCurrent['test_case_tcg_id'] != '' )
												echo " <i>(Prev ID: ". $rowCurrent['test_case_tcg_id'] .")</i>";
										echo "</td>";
									echo "</tr>";
								}
								
								//header
								echo "<tr>";
									echo "<th class='row_name' width='150'>Section Header</th>";
									echo "<td class='input_data'>";
										//select header
										echo "<select id='header_option_tc_form'>";
											//if ($req_id != 0) {
												echo "<option value='0'>--Root--</option>";
											//}
											//get all headers as drop down list option
											$correctHeaderID = 0;
											if ($test_case_id != 0 && $rowCurrent['header_id'] != -1) 
												$correctHeaderID = $rowCurrent['header_id'];
											get_subject_tc_n_header($_POST['tcg_subject'],$testAreaName,0,"",2,$correctHeaderID,0);
										echo "</select>";
									echo "</td>";
								echo "</tr>";
								
								//order index
								echo "<tr>";
									echo "<th class='row_name' width='150'>Test Case Order Index</th>";
									echo "<td class='input_data'>";
										//select index
										echo "<div id='tc_order_index_wrapper'>";
										echo "<select id='tc_index_option'>";
											echo "<option value='1'>First</option>";
											//get all test case under the same header, index as value
											if ($test_case_id == 0) {
												$headerPick = 0;
											}
											else {
												$headerPick = $rowCurrent['header_id'];
											}
										
											$sqlSELECT = "
												SELECT 
													tc.test_case_id, 
													tc.test_case_name, 
													tc.order_index,
													tc.subject_ref_id, 
													sub.display_name 
												FROM {$trpms_test_case_table} AS tc
												LEFT JOIN {$trpms_subject_table} AS sub ON sub.tcg_subject_id = tc.tcg_subject
												WHERE tc.header_id = ? 
												AND tc.tcg_subject = ?
												ORDER BY tc.order_index ASC, tc.Version DESC";

											$sqlParams = [
												(int)$headerPick,
												(int)$_POST['tcg_subject']
											];
											$sqlParamsType = "ii";

											$resultTC = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
											$rows = $resultTC->findAll();

											$countTC = count($rows);

											if ($countTC > 0) {
												$lastSubRefID = 0;
												foreach ($rows as $rowTC) {
													if ($lastSubRefID != $rowTC['subject_ref_id']) {
														//check if this is latest version of the test case
														$sqlSELECT = "
															SELECT test_case_id 
															FROM {$trpms_test_case_table}
															WHERE tcg_subject = ? 
															AND subject_ref_id = ?
															ORDER BY Version DESC";

														$sqlParams = [
															(int)$_POST['tcg_subject'],
															(int)$rowTC['subject_ref_id']
														];
														$sqlParamsType = "ii";

														$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
														$rowTemp = $resultTemp->findOne();
														if ($rowTemp['test_case_id'] == $rowTC['test_case_id'] ) {
															$lastSubRefID = $rowTC['subject_ref_id'];
															
															if ($rowCurrent['subject_ref_id'] != $rowTC['subject_ref_id']) {
																$test_case_name = $rowTC['test_case_name'];
																if (strlen($test_case_name) > 30)
																	$test_case_name = substr($test_case_name,0,27)."...";
																echo "<option value='". ($rowTC['order_index']+1) ."'";
																if ($rowTC['order_index']<$rowCurrent['order_index'])
																	echo " selected='selected' ";
																echo ">After: (". htmlspecialchars($rowTC['display_name'], ENT_QUOTES, 'UTF-8') ."-TC-".(int)$rowTC['subject_ref_id'] .") ". htmlspecialchars($test_case_name, ENT_QUOTES, 'UTF-8') ."</option>";
															}
														}
													}
												}
											}
											
										echo "</select>";
										echo "</div>";
									echo "</td>";
								echo "</tr>";
								
								//Test Case Name
								echo "<tr>";
									echo "<th class='row_name' width='150'>Test Case Name</th>";
									echo "<td class='input_data'><input id='test_case_name' type='text' size='100' maxlength='1000'";
										if ($test_case_id != 0) {
											echo " value='". htmlspecialchars($rowCurrent['test_case_name'], ENT_QUOTES) ."'";
										}
									echo "></td>";
								echo "</tr>";
								
								//Test description
								echo "<tr>";
									echo "<th class='row_name'>Test Description</th>";
									echo "<td class='input_data'><textarea id='test_description' rows='3' cols='90'>";
										if ($test_case_id != 0) {
											echo htmlspecialchars($rowCurrent['test_description'], ENT_QUOTES);
										}
									echo "</textarea></td>";
								echo "</tr>";
								
								//Precondtions
								echo "<tr>";
									echo "<th class='row_name'>Preconditions</th>";
									echo "<td class='input_data'><textarea id='preconditions' rows='3' cols='90'>";
										if ($test_case_id != 0) {
											echo htmlspecialchars($rowCurrent['preconditions'], ENT_QUOTES);
										}
									echo "</textarea></td>";
								echo "</tr>";
								
								//Test Procedure
								echo "<tr>";
									echo "<th class='row_name'>Test Procedure</th>";
									echo "<td class='input_data'><textarea id='test_procedure' rows='3' cols='90'>";
										if ($test_case_id != 0) {
											echo htmlspecialchars($rowCurrent['test_procedure'], ENT_QUOTES);
										}
									echo "</textarea></td>";
								echo "</tr>";
								
								//Expected REsult
								echo "<tr>";
									echo "<th class='row_name'>Expected Result</th>";
									echo "<td class='input_data'><textarea id='expected_result' rows='3' cols='90'>";
										if ($test_case_id != 0) {
											echo htmlspecialchars($rowCurrent['expected_results'], ENT_QUOTES);
										}
									echo "</textarea></td>";
								echo "</tr>";
								
								//Internal Comment
								echo "<tr>";
									echo "<th class='row_name'>Internal Comment</th>";
									echo "<td class='input_data'><textarea id='comment' rows='3' cols='90'>";
										if ($test_case_id != 0) {
											echo htmlspecialchars($rowCurrent['comment'], ENT_QUOTES);
										}
									echo "</textarea></td>";
								echo "</tr>";
								
								//time required
								echo "<tr>";
									echo "<th class='row_name'>Time Required</th>";
									echo "<td class='input_data'><input type='text' id='time_required' size='4' maxlength='4' value='";
										if ($test_case_id != 0) {
											echo $rowCurrent['time_required'];
										}
									echo "' /> Minutes</td>";
								echo "</tr>";
								
								$display_req_list = '';
								//if editing test case, get Req list
								if ($test_case_id != 0) {
									// First query
									$sqlSELECT1 = "
										SELECT tdg_requirement 
										FROM {$trpms_test_case_table} 
										WHERE test_case_id = ?";

									$sqlParams1 = [(int)$test_case_id];
									$sqlParamsType1 = "i";

									$resultTC = $DB_SECURE->query($sqlSELECT1, $sqlParams1, $sqlParamsType1);
									$rowTC = $resultTC->findOne();

									$sqlSELECT2 = "
										SELECT 
											req.*, 
											sub.display_name AS subName 
										FROM {$rms_req_table} AS req
										LEFT JOIN {$rms_subject_table} AS sub ON sub.subject_id = req.subject_id
										WHERE ? LIKE CONCAT('%,', req.req_id, ',%')";

									$sqlParams2 = [$rowTC['tdg_requirement']];
									$sqlParamsType2 = "s";

									$resultReqCheck = $DB_SECURE->query($sqlSELECT2, $sqlParams2, $sqlParamsType2);
									$rows = $resultReqCheck->findAll();

									$countReqCheck = count($rows);
									$display_req_list = '';
									if ($countReqCheck > 0) {
										foreach ($rows as $rowReqCheck) {
											$display_req_list .= htmlspecialchars($rowReqCheck['subName']) . "-" . 
												(int)$rowReqCheck['subject_ref_id'] . " (Ver." . 
												(int)$rowReqCheck['req_version'] . ")<br>";
										}
									}
								
									$editTC_req = $rowTC['tdg_requirement'];
								}
								
								//Requirements
								echo "<tr>";
									echo "<th class='row_name'>Requirement ID</th>";
									echo "<td class='input_data'>";									
										echo "<div style='float: left;'>";
										//div to store db recorded req
										if ($test_case_id != 0) {
											//display original db req list
											//hidden
											echo "<div id='db_req_list' style='display: none;'>";
												echo $rowCurrent['tdg_requirement'];											
											echo "</div>";
											//show
											echo "<div><b>Original Requirement List:</b> ";
											echo "<div id='db_req_list_show' style='display: inline;'>";
												//get display name
												$sqlSELECT = "
													SELECT 
														req.subject_id, 
														req.req_id, 
														req.subject_ref_id, 
														sub.display_name, 
														req.req_version 
													FROM {$rms_req_table} AS req
													LEFT JOIN {$rms_subject_table} AS sub ON sub.subject_id = req.subject_id
													WHERE ? LIKE CONCAT('%,', req.req_id, ',%')
													ORDER BY sub.display_name, req.subject_ref_id";

												$sqlParams = [$rowCurrent['tdg_requirement']];
												$sqlParamsType = "s";

												$resultReq = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
												$rows = $resultReq->findAll();

												$reqCount = count($rows);

												if ($reqCount > 0) {
													$db_req_list = '';
													foreach ($rows as $rowReq) {										
														//check if this is the latest version of the requirement. if not, then notify user.
														$sqlSELECT = "SELECT req_id,version FROM ". $rms_req_table;
														$sqlSELECT = $sqlSELECT." WHERE subject_ref_id=". $rowReq['subject_ref_id'] ." AND subject_id=". $rowReq['subject_id'];
														$sqlSELECT = $sqlSELECT." ORDER BY req_version DESC";

														$resultTemp = $DB->query($sqlSELECT);

														$rowTemp = $resultTemp->fetch_assoc();
														if ($rowTemp['req_id'] != $rowReq['req_id']) {
															$diffVer = "<span style='color: red;'>*Old Version</span>";
														}
														else
															$diffVer = '';

															
														$db_req_list = $db_req_list. $rowReq['display_name']."-".$rowReq['subject_ref_id']." (Ver.". $rowReq['req_version'] . " ". $diffVer."), ";
													}
													echo substr($db_req_list,0,-2);
												}
												else 'N/A';										
											echo "</div></div>";
										}
										//div to store new selected req
										//show
										echo "<div><b>Selected Requirement List:</b> ";
										echo "<div id='selected_req_list_show' style='display: inline;'>";
											//get display name
											$reqCount = 0;
											if (isset($rowCurrent['tdg_requirement'])) {
												$sqlSELECT = "
													SELECT 
														req.subject_ref_id, 
														sub.display_name, 
														req.req_version 
													FROM {$rms_req_table} AS req
													LEFT JOIN {$rms_subject_table} AS sub ON sub.subject_id = req.subject_id
													WHERE ? LIKE CONCAT('%,', req.req_id, ',%')
													ORDER BY sub.display_name, req.subject_ref_id";

												$sqlParams = [
													$rowCurrent['tdg_requirement']
												];
												$sqlParamsType = "s";

												$resultReq = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
												$reqCount = $resultReq->getAffectedRows();
												$rows = $resultReq->findAll();
											}
											
											if ($reqCount > 0 ) {
												$db_req_list = '';
												foreach ($rows as $row) {
													$db_req_list = $db_req_list. $rowReq['display_name']."-".$rowReq['subject_ref_id']." (Ver.". $rowReq['req_version'] ."), ";
												}
												echo substr($db_req_list,0,-2);
											}
											else 'N/A';										
										echo "</div></div>";
										echo "</div>";
										//Help
										echo "<div id='help_req_select' class='help' style='float: right;padding-left: 10px;padding-right: 10px;'>";
											echo "Need Help?";
										echo "</div>";
										echo "<div class='clear'></div>";
										//hidden
										echo "<div id='selected_req_list' style='display: none;'>";
										echo $rowCurrent['tdg_requirement'] ?? '';;											
										echo "</div>";
										
										if ($test_case_id != 0) {
											//undo req changes button
											echo "<div id='undo_req_changes_btn' style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input class='lsb' type='button' value='Undo Changes'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";
										}
										
										//remove selected req button
										echo "<div id='remove_req_btn' style='float: right;'>";
											echo "<span class='ds' style=''>";
												echo "<span class='lsbb'>";
													echo "<input class='lsb' type='button' value='Remove All'>";
												echo "</span>";
											echo "</span>";
										echo "</div>";
										
										//dropdown menu to control what subject of requirements to show
										echo "<div id='req_list_control' style='float: left;padding-top: 5px;'>";
											echo "<select id='req_list_view_option'>";
												echo "<option value='selected'>Selected Requirements Only</option>";
												//echo "<option value='all'>All Requirements</option>";
												//show all Subject choices
												$sqlSELECT = "
													SELECT * 
													FROM {$rms_subject_table} 
													ORDER BY display_name";

												$resultSub = $DB_SECURE->query($sqlSELECT);
												$rows = $resultSub->findAll();

												foreach ($rows as $rowSub) {
													echo "<option value='" . htmlspecialchars($rowSub['subject_id']) . "'>- " . htmlspecialchars($rowSub['display_name']) . "</option>";
												}
											echo "</select>";
										echo "</div>";
										echo "<div class='clear'></div>";
										
										//list of test areas
										echo "<table class='projectInfo' cellspacing='0'>";
											echo "<thead><tr class='col_name'>";
												echo "<th class='center_l' style='width: 10px;'>&nbsp;</th>";
												//req id
												echo "<th style='width: 100px;'>Requirement ID</th>";
												//req name
												echo "<th style='width: 290px;padding-left: 10px;'>Name</th>";
												//req level
												echo "<th style='width: 30px;text-align: center;'>Req Lvl</th>";
												//device category
												echo "<th style='width: 60px;text-align: center;'>Device Category</th>";
												//brands
												echo "<th style='width: 60px;text-align: center;'>Brands</th>";
												//Spec Version
												echo "<th style='width: 60px;text-align: center;'>Spec Version</th>";
												//Covered by Test Case
												echo "<th style='width: 80px;text-align: center;'>Covered by Test Case</th>";
												//button place holder
												echo "<th style='text-align: center;'></th>";
												echo "<th class='center_r'>&nbsp;</th>";
											echo "</tr></thead>";
										echo "</table>";
										echo "<div id='req_list_wrapper' style='overflow: auto; height: auto;max-height: 300px;width: 100%'>";
											echo "<table class='projectInfo' cellspacing='0'>";
												//get device category array pair
												// Get category array pair
												$sqlSELECT1 = "
													SELECT * 
													FROM {$category_table} 
													ORDER BY device_category_id";

												$result2 = $DB_SECURE->query($sqlSELECT1);
												$rows = $result2->findAll();

												$cat = array();
												foreach($rows as $row2) {
													$cat[$row2['device_category_id']] = substr($row2['display_name'], 0, 1);
												}

												// Get brand array pair
												$sqlSELECT2 = "
													SELECT * 
													FROM {$brand_table} 
													ORDER BY brand_id";

												$result2 = $DB_SECURE->query($sqlSELECT2);
												$rows = $result2->findAll();

												$brand = array();
												foreach($rows as $row2) {
													$brand[$row2['brand_id']] = substr($row2['display_name'], 0, 1);
												}

												// Get spec version array pair
												$sqlSELECT3 = "
													SELECT * 
													FROM {$rms_version_table} 
													ORDER BY ver_id";

												$result2 = $DB_SECURE->query($sqlSELECT3);
												$rows = $result2->findAll();

												$spec_ver = array();
												foreach($rows as $row2) {
													$spec_ver[$row2['ver_id']] = $row2['display_name'];
												}
												
												//get selected requirements only
												if (isset($rowCurrent['tdg_requirement'])) {
													$sqlSELECT = "
														SELECT 
															req.*, 
															lvl.display_name AS reqLvlName, 
															sub.display_name AS subjectName 
														FROM {$rms_req_table} AS req
														LEFT JOIN {$rms_subject_table} AS sub ON sub.subject_id = req.subject_id
														LEFT JOIN {$rms_req_level_table} AS lvl ON lvl.req_level_id = req.req_level
														WHERE ? LIKE CONCAT('%,', req.req_id, ',%')
														ORDER BY sub.display_name, req.subject_ref_id, req_version DESC";

													$sqlParams = [
														$rowCurrent['tdg_requirement']
													];
													$sqlParamsType = "s";

													$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
													$rows = $result2->findAll();

													$lastSubRefID = '';
													$lastVer = '';

													foreach($rows as $row2) {
														if (strpos($rowCurrent['tdg_requirement'],",".$row2['req_id'].",") !== false OR $lastSubRefID != $row2['subject_ref_id']) 
														{
															$lastSubRefID = $row2['subject_ref_id'];
															$lastVer = $row2['req_version'];
															echo "<tr id='req_row-". $row2['req_id'] ."' ";
															/*
															if (strpos($rowCurrent['tdg_requirement'],",".$row2['req_id'].",") === false)
																echo " class='req_notSelected' style='display: none;' ";
															else
																echo " class='req_selected' ";
															*/
															echo ">";
																echo "<td class='center_l req_id' style='border-right: 0;border-left: 1px solid #ccc;width: 10px;padding: 0;'>&nbsp;</td>";
																//Requirement ID / Version
																echo "<td class='even req_id' style='width: 100px;'><div id='reqID_display-". (int)$row2['req_id'] ."'>". htmlspecialchars($row2['subjectName'], ENT_QUOTES, 'UTF-8') ."-". (int)$row2['subject_ref_id'] ." (Ver.". (int)$row2['req_version'] .")</div></td>";
																//Name
																echo "<td class='even req' style='width: 290px;padding-left: 5px;word-wrap: break-word;'><div style='width: 290px; word-wrap: break-word;'>". htmlspecialchars($row2['requirement_description'], ENT_QUOTES, 'UTF-8') ."</div></td>";
																//Requirement Level
																echo "<td class='even req' style='width: 30px;text-align: center;'>". htmlspecialchars($row2['reqLvlName'], ENT_QUOTES, 'UTF-8') ."</td>";
																//Device Category
																echo "<td class='even req' style='width: 60px;text-align: center;'>";
																$inscope_categories = explode('::',substr($row2['device_category'],2));
																$inscope_category_names = '';
																foreach ($inscope_categories AS $catID) {
																	if (isset($cat[$catID]) AND $cat[$catID] != '')
																		$inscope_category_names = $inscope_category_names. substr($cat[$catID],0,1).", ";
																}
																if ($inscope_category_names != '')
																	echo substr($inscope_category_names,0,-2);

																echo "</td>";
																//brands
																echo "<td class='even req' style='width: 60px;text-align: center;'>";
																$inscope_brands = explode('::',substr($row2['brands'],2));
																$inscope_brand_names = '';
																foreach ($inscope_brands AS $brandID) {
																	if (isset($brand[$brandID]) AND $brand[$brandID] != '')
																	$inscope_brand_names = $inscope_brand_names. substr($brand[$brandID],0,1).", ";
																}
																if ($inscope_brand_names != '')
																	echo substr($inscope_brand_names,0,-2);

																echo "</td>";
																//spec version
																echo "<td class='even req' style='width: 60px;text-align: center;'>";
																$inscope_ver = explode(',',substr($row2['version'],1));
																$inscope_ver_names = '';
																foreach ($inscope_ver AS $verID) {
																	if (isset($spec_ver[$verID]) AND $spec_ver[$verID] != '')
																	$inscope_ver_names = $inscope_ver_names. $spec_ver[$verID].", ";
																}
																if ($inscope_ver_names != '')
																	echo substr($inscope_ver_names,0,-2);

																echo "</td>";
																//covered test case
																echo "<td class='even req' style='width: 80px;text-align: left;padding-left: 10px;'>";
																$sqlSELECT = "
																	SELECT DISTINCT 
																		tc.subject_ref_id, 
																		sub.display_name AS subName 
																	FROM {$trpms_test_case_table} AS tc
																	LEFT JOIN {$trpms_subject_table} AS sub ON sub.tcg_subject_id = tc.tcg_subject
																	WHERE tc.tdg_requirement LIKE ?";

																$sqlParams = [
																	'%,' . (int)$row2['req_id'] . ',%'
																];
																$sqlParamsType = "s";

																$resultTC = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
																$rows = $resultTC->findAll();

																$tcCount = count($rows);

																if ($tcCount > 0) {
																	$tc = '';
																	foreach($rows as $rowTC) {
																		$tc .= htmlspecialchars($rowTC['subName']) . 
																			"-TC-" . 
																			(int)$rowTC['subject_ref_id'] . 
																			"<br>";
																	}
																	echo substr($tc, 0, -4);
																}
																echo "</td>";
																echo "<td class='even req' style='text-align: center;border-right: 0px;'><input name='reqID_checkbox' id='reqID-". $row2['req_id'] ."' type='checkbox' ";
																if (strpos($rowCurrent['tdg_requirement'],",".$row2['req_id'].",") !== false)
																	echo "checked='checked' ";
																echo "/></td>";
																echo "<td class='center_r' style='width: 10px;border-left: 0px;'>&nbsp;</td>";
															echo "</tr>";
														}
													}
												}
												
											echo "</table>";
										echo "</div>";
									echo "</td>";
								echo "</tr>";
								
								//scope filtering option
								echo "<tr>";
									echo "<th class='row_name'>Scope Options</th>";
									echo "<td class='input_data'>";
										//UE/SIM program
										echo "<div style='float: left;padding-left: 10px;padding-right: 40px;'>";
											//program name
											echo "<div>";
												echo "<div style='padding-left: 5px;text-decoration: underline;font-weight: bold;'>Program</div>";
											echo "</div>";
									
												//UE
												echo "<div>";
													echo "<div style='float: left;'><input type='checkbox' name='ue_program'";
														if ($test_case_id != 0 AND $rowCurrent['ue_program']==1){
															echo " checked='checked'";														
														}
													echo "></div>";
													echo "<div style='padding-top: 2px;float: left;'>UE</div>";
													echo "<div class='clear'></div>";
												echo "</div>";
												
												//SIM
												echo "<div>";
													echo "<div style='float: left;'><input type='checkbox' name='sim_program'";
														if ($test_case_id != 0 AND $rowCurrent['sim_program']==1){
															echo " checked='checked'";														
														}
													echo "></div>";
													echo "<div style='padding-top: 2px;float: left;'>SIM</div>";
													echo "<div class='clear'></div>";
												echo "</div>";
												
										echo "</div>";
										
										//Tier
										echo "<div style='float: left;padding-right: 40px;'>";
											//group title
											echo "<div>";
												echo "<div style='padding-left: 5px; text-decoration: underline;font-weight: bold;'>Tier</div>";
											echo "</div>";
											$sqlSELECT = "
												SELECT * 
												FROM {$tier_table}
												WHERE tier_status = 1
												ORDER BY realization_tier_id";

											$result2 = $DB_SECURE->query($sqlSELECT);
											$rows = $result2->findAll();

											foreach($rows as $row2) {
												echo "<div>";
												echo "<div style='float: left;'><input type='radio' name='tier' value='" . htmlspecialchars($row2['realization_tier_id']) . "'";
												
												if ($test_case_id != 0 && ($rowCurrent['tier'] == $row2['realization_tier_id'])) {
													echo " checked='checked'";
												}
												elseif (($test_case_id == 0 || $rowCurrent['tier'] == null || $rowCurrent['tier'] == '') && $row2['realization_tier_id'] == 2) {
													echo " checked='checked'";
												}
												
												echo "></div>";
												echo "<div style='padding-top: 2px;float: left;width: 130px;'>" . htmlspecialchars($row2['display_name']) . "</div>";		
												echo "<div class='clear'></div>";
												echo "</div>";
											}
										echo "</div>";
										
										//Device Category
										echo "<div style='float: left;padding-right: 40px;'>";
											//group title
											echo "<div>";
												echo "<div style='padding-left: 5px;text-decoration: underline;font-weight: bold;'>Device Category</div>";
											echo "</div>";
											$sqlSELECT = "
												SELECT * 
												FROM {$category_table}
												ORDER BY device_category_id";

											$result2 = $DB_SECURE->query($sqlSELECT);
											$rows = $result2->findAll();

											foreach($rows as $row2) {
												// Output device category choice in db
												echo "<div>";
												echo "<div style='float: left;'><input type='checkbox' name='device_category' value='" . htmlspecialchars($row2['device_category_id']) . "'";
												
												if ($test_case_id != 0 && strpos($rowCurrent['inscope_device_category'], "," . $row2['device_category_id'] . ",") !== false) {
													echo " checked='checked'";
												}
												
												echo "></div>";
												echo "<div style='padding-top: 2px;float: left;'>" . htmlspecialchars($row2['display_name']) . "</div>";
												echo "<div class='clear'></div>";
												echo "</div>";
											}
										echo "</div>";
										
										//brands
										echo "<div style='float: left;padding-right: 40px;'>";
											//group title
											echo "<div>";
												echo "<div style='padding-left: 5px; text-decoration: underline;font-weight: bold;'>Brands</div>";
											echo "</div>";
											//All-Brand (this type of test case will be included in all brand
											echo "<div>";
												//brand options
												$sqlSELECT = "
													SELECT brand_id, display_name, brand_status
													FROM {$brand_table}
													WHERE brand_status = 1";

												$result = $DB_SECURE->query($sqlSELECT);
												$rows = $result->findAll();

												foreach($rows as $row) {
													echo "<div>";
													echo "<div style='float: left;'><input type='checkbox' name='brand_option' value='" . htmlspecialchars($row['brand_id']) . "' disabled checked='checked'";

													echo "/></div>";
													echo "<div style='padding-top: 2px;float: left;'>" . htmlspecialchars($row['display_name']) . "</div>";
													echo "<div class='clear'></div>";
													echo "</div>";
												}
												echo "<div>";
													echo "<div style='padding-left: 5px; text-decoration: underline;font-weight: bold;'>Multi-Brands Option</div>";
												echo "</div>";
												$sqlSELECT = "
													SELECT multibrand_id, display_name
													FROM {$trpms_multibrand_table}
													ORDER BY multibrand_id";

												$result2 = $DB_SECURE->query($sqlSELECT);
												$rows = $result2->findAll();

												foreach ($rows as $row2) {
													echo "<div>";
													echo "<div style='float: left;'><input type='radio' name='multibrand' value='" . htmlspecialchars($row2['multibrand_id']) . "' disabled";
													if (($test_case_id == 0 && $row2['multibrand_id'] == 1) ||
														($test_case_id != 0 && $rowCurrent['multibrand_option'] == $row2['multibrand_id'])) {
														echo " checked='checked'";
													}
													echo "></div>";
													echo "<div style='padding-top: 2px;float: left;width: 80px;'>" . htmlspecialchars($row2['display_name']) . "</div>";
													echo "<div class='clear'></div>";
													echo "</div>";
												}
											echo "</div>";
										echo "</div>";	
										
										//Test phases
										echo "<div style='float: left;padding-left: 10px;padding-right: 20px;'>";
											//group title
											echo "<div>";
												echo "<div style='padding-left: 5px;text-decoration: underline;font-weight: bold;'>Test Phase</div>";
											echo "</div>";
											
											//VR
												echo "<div>";
													echo "<div style='float: left;'><input id='vr_box' type='checkbox' name='vr'";
														if ($test_case_id != 0 AND strpos($rowCurrent['inscope_phases'],',1,') !== false) {
															echo " checked='checked'";														
														}
													echo "></div>";
													echo "<div style='padding-top: 2px;float: left;'>VR</div>";
													echo "<div class='clear'></div>";
												echo "</div>";
												echo "<i>-- OR --</i>";												
											//OEM lab
											echo "<div>";
												echo "<div style='float: left;'><input id='oem_box' type='checkbox' name='oem_lab'";
													if ($test_case_id != 0 AND ((strpos($rowCurrent['inscope_phases'],',2,') !== false) OR (strpos($rowCurrent['inscope_phases'],',4,') !== false))) {
														echo " checked='checked'";														
													}
													elseif ($test_case_id == 0)  {
														echo " checked='checked'";		
													}
												echo "></div>";
												echo "<div style='padding-top: 2px;float: left;'>OEM</div>";
												echo "<div class='clear'></div>";
											echo "</div>";	
											
											//TELUS lab
											echo "<div>";
												echo "<div style='float: left;'><input id='telus_box' type='checkbox' name='telus_lab'";
													if ($test_case_id != 0 AND ((strpos($rowCurrent['inscope_phases'],',3,') !== false) OR (strpos($rowCurrent['inscope_phases'],',5,') !== false))) {
														echo " checked='checked'";														
													}
													elseif ($test_case_id == 0)  {
														echo " checked='checked'";		
													}
												echo "></div>";
												echo "<div style='padding-top: 2px;float: left;'>TELUS</div>";
												echo "<div class='clear'></div>";
											echo "</div>";
											
											echo "<br><div>";
												echo "<div style='padding-left: 5px;text-decoration: underline;font-weight: bold;'>Scope</div>";
											echo "</div>";
											//Core
												echo "<div>";
													echo "<div style='float: left;'><input id='core_box' type='checkbox' name='core'";
														if ($test_case_id != 0 AND $rowCurrent['core']==1){
															echo " checked='checked'";														
														}
													echo "></div>";
													echo "<div style='padding-top: 2px;float: left;'>Core</div>";
													echo "<div class='clear'></div>";
												echo "</div>";
											//V1
											echo "<div>";
												echo "<div style='float: left;'><input id='v1_box' type='checkbox' name='v1'";
													if ($test_case_id != 0 AND ($rowCurrent['v1']==1 OR $rowCurrent['core']==1)){
														echo " checked='checked'";														
													}
												echo "></div>";
												echo "<div style='padding-top: 2px;float: left;'>V1</div>";
												echo "<div class='clear'></div>";
											echo "</div>";
										echo "</div>";

										//Help
										echo "<div id='help_scope' class='help' style='float: right;padding-left: 10px;padding-right: 10px;'>";
											echo "Need Help?";
										echo "</div>";
									echo "</td>";
								echo "</tr>";
								
								//related test case
								echo "<tr>";
									echo "<th class='row_name'>Related Test Case</th>";
									echo "<td class='input_data'>";
									//TRP area dropdown
									echo "<select id='related_tc_trp_id'>";
									echo "<option value=''>Please select</option>";
									foreach($trpArr AS $_id => $_name) {
										#check and see if we have related test case data 
										if ($test_case_id !=0 AND $rowCurrent['related_tc_trp_id']==$_id) {
											$_selected = 'selected';
										}
										else {
											$_selected = '';
										}
										echo "<option value='". (int)$_id ."' ".$_selected.">". htmlspecialchars($_name, ENT_QUOTES, 'UTF-8') ."</option>";
									}
									echo "</select>-TC-";
									
									//ref ID									
									echo "<input type='text' size='4' id='related_tc_ref_id' value='";
										if ($test_case_id != 0) {
											echo htmlspecialchars($rowCurrent['related_tc_ref_id'], ENT_QUOTES, 'UTF-8');
										}
									echo "' /></td>";
								echo "</tr>";
								
								# test environment option
								?>
								<tr>
									 <th class="row_name">Test Environment</th>
									 <td>
									 	<div>
								<?php 
									foreach($_test_envs as $_env_id => $_env) {
										$_checked = '';
										if(($test_case_id == 0 && $_env_id == 1) || ( isset($rowCurrent['test_environment']) AND $_env_id == $rowCurrent['test_environment'])){
											$_checked = 'checked';
										}
										?>
										<!-- Show the environments only if ther are enabled or was previously selected -->
										<?php if(($_checked == 'checked' && isset($rowCurrent['test_environment']) AND $_env_id == $rowCurrent['test_environment']) || $_env['enable'] == 1){ ?>
											<div style='float:left;width: 30%;'>
												<div style='float:left'>
													<input  type='radio' name='test_environment' value="<?php echo $_env['environment_id']?>" <?php echo $_checked;?>>
												</div>
												<div style='padding-top: 2px;float:left'><?php echo htmlspecialchars($_env['environment_name'], ENT_QUOTES, 'UTF-8')?></div>
											</div>
								 		<?php }?>
								<?php 
									}
								?>
									 	</div>
									 </td>
								 </tr>
								<?php 
								 # Requires Logging option
								?>
								<tr>
									 <th class="row_name">Requires Logging</th>
									 <td>
									 	<div>
											<select id="requires_logging">
												<option <?php echo (isset($rowCurrent['requires_logging']) AND $rowCurrent['requires_logging']==0)?'selected':'';?> value="0">No</option>
												<option <?php echo (isset($rowCurrent['requires_logging']) AND $rowCurrent['requires_logging']==1)?'selected':'';?> value="1">Yes</option>
											</select>
									 	</div>
									 </td>
								 </tr>
								 
								<?php 
								//if ($test_case_id !=0) {
								//version
								echo "<tr>";
									echo "<th class='row_name'>Test Case Version</th>";
									echo "<td class='input_data' style='padding-left: 10px;'>";
										echo isset($rowCurrent['Version']) ? (int)$rowCurrent['Version'] : '';
									echo "</td>";									
								echo "</tr>";
								
								//inscope versions
								echo "<tr>";
									echo "<th class='row_name'>Include In Version</th>";
									echo "<td class='input_data'>";
										//Published In
										echo "<div style='float: left;padding-left: 10px;padding-right: 50px;'>";
											if ($test_case_id != 0) {
												//get all previous versions
												$sqlSELECT = "
													SELECT version_control 
													FROM {$trpms_test_case_table} 
													WHERE subject_ref_id = ? 
													AND tcg_subject = ? 
													AND test_case_id <> ?";

												$sqlParams = [
													(int)$rowCurrent['subject_ref_id'],
													(int)$rowCurrent['tcg_subject'],
													(int)$rowCurrent['test_case_id']
												];
												$sqlParamsType = "iii";

												$resultPrev = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
												$rows = $resultPrev->findAll();

												$count = count($rows);
												$allVersion = $rowCurrent['version_control'];

												if ($count > 0) {
													foreach($rows as $rowPrev) {
														$allVersion .= $rowPrev['version_control'];
													}
												}
											}
											//group title
											/*
											$sqlSELECT = "SELECT * FROM ". $trpms_version_table;
											$sqlSELECT = $sqlSELECT ." ORDER BY ver_id";
											$result2 = mysql_query($sqlSELECT);
											*/
											
											//sort master trpms_Versions array in ASC order
											$_ksorted_trpms_Versions = $trpms_Versions;
											ksort($_ksorted_trpms_Versions);
											
											foreach($_ksorted_trpms_Versions AS $_ver_id => $row2) {
											//while($row2 = mysql_fetch_array($result2)){
												if (($test_case_id == 0 AND $row2['status'] == 0) OR $test_case_id != 0) {
													//output versions in db
													echo "<div style='float: left;'>";
														echo "<div style='float: left;'><input type='checkbox' name='versions' value='". $row2['ver_id'] ."'";
															if ($test_case_id != 0 AND $row2['status'] == 1 AND strpos($allVersion,",".$row2['ver_id'].",") !== false){
																echo " checked='checked'";														
															}
															elseif ($test_case_id != 0 AND $row2['status'] == 0 AND strpos($rowCurrent['version_control'],",".$row2['ver_id'].",") !== false){
																echo " checked='checked'";														
															}
															
															if ($row2['status'] == 1) {
																echo "disabled='disabled'";
															}
															
														echo "></div>";
														echo "<div style='padding-top: 2px;float: left;'>". htmlspecialchars($row2['display_name'], ENT_QUOTES, 'UTF-8') ."</div>";
														echo "<div class='clear'></div>";
													echo "</div>";
												}
											}
										echo "</div>";
									echo "</td>";									
								echo "</tr>";
								//}
								
								//buttons
								echo "<tr>";
									echo "<td class='odd' colspan='4'>";
										
										if ($test_case_id != 0) {
											//Cancel button
											echo "<div id='cancelTCUpdate_Btn' style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input class='lsb' type='button' value='Cancel'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";
											
											//update requirement button
											echo "<div style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input id='updateTC_Btn' class='lsb' type='button' value='Update Test Case'>";
													echo "</span>";												
												echo "</span>";
											echo "</div>";
																																							
										}
										else {
											//cancel form button
											echo "<div id='cancelTC_Btn' style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input class='lsb' type='button' value='Cancel'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";
											
											//add button
											echo "<div style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input id='addTC_Btn' class='lsb' type='button' value='Create Test Case'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";
										}

										//Previous versions
										$count = 0;
										$rowsPrevVer = [];
										if ($test_case_id != 0) {
											$sqlSELECT = "
												SELECT 
													tc.*, 
													user.display_name AS modifier_name, 
													tier.display_name AS tierName, 
													mb.display_name AS multibrandOptionName 
												FROM {$trpms_test_case_table} AS tc
												LEFT JOIN {$user_table} AS user ON user.user_id = tc.modified_by
												LEFT JOIN {$tier_table} AS tier ON tier.realization_tier_id = tc.tier
												LEFT JOIN {$trpms_multibrand_table} AS mb ON mb.multibrand_id = tc.multibrand_option
												WHERE tc.subject_ref_id = ? 
												AND tc.tcg_subject = ?
												AND tc.test_case_id <> ?
												ORDER BY Version DESC";

											$sqlParams = [
												(int)$rowCurrent['subject_ref_id'],
												(int)$rowCurrent['tcg_subject'],
												(int)$rowCurrent['test_case_id']
											];
											$sqlParamsType = "iii";

											$resultPrevVer = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
											$count = $resultPrevVer->getAffectedRows();
											$rowsPrevVer = $resultPrevVer->findAll();

											if ($count > 0) { 
												echo "<div id='TC_form_showPrev_btn' style='float: left;padding-top: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;'>[+ Show Previous Versions]</div>";
												echo "<div id='TC_form_hidePrev_btn' style='float: left;padding-top: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;display: none;'>[- Hide Previous Versions]</div>";
											}
										}
									echo "</td>";
								echo "</tr>";
								
								//Previous versions
									if ($test_case_id != 0) {									
										if ($count > 0) {
											echo "<tr id='TC_edit_prev_row' style='display: none;'>"; 
												echo "<th class='row_name' width='150' style='background-color: #EDF9E1;'>Previous Versions</th>";
												echo "<td class='input_data'>";
													foreach ($rowsPrevVer as $rowPrevVer) {
														echo "<div style='padding-top: 20px;padding-bottom: 10px;'>";
															echo "<span class='separator' style='padding-left: 10px;'>Test Case Version</span> ". (int)$rowPrevVer['Version'];
															echo "<span class='separator' style='padding-left: 50px;'>Last Modified</span> ". htmlspecialchars($rowPrevVer['last_modified'], ENT_QUOTES, 'UTF-8');
															if ($rowPrevVer['modifier_name'] == '')
																$modifierName = "N/A";
															else
																$modifierName = $rowPrevVer['modifier_name'];
															echo "<span class='separator' style='padding-left: 50px;'>Modified By</span> ". htmlspecialchars($modifierName, ENT_QUOTES, 'UTF-8');
														echo "</div>";
														echo "<div style='padding-bottom: 20px;width: 100%;'>";
														
															//Test case name
															echo "<div style='float: left;'>";
																echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Test Case Name";
																	echo "<div style='float: right;'><span class='separator'>";
																	//compare with current version
																	if (toMagicQuoteString($rowCurrent['test_case_name']) != toMagicQuoteString($rowPrevVer['test_case_name']))
																		echo "<span style='color: red;'>&lowast;</span>";
																	echo "</span></div>";
																echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
																echo nl2br(htmlspecialchars($rowPrevVer['test_case_name'], ENT_QUOTES, 'UTF-8'));
															echo "</div>";
															echo "<div class='clear'></div>";
															
															//Test description
															echo "<div style='float: left;'>";
																echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Test Description";
																	echo "<div style='float: right;'><span class='separator'>";
																	//compare with current version
																	if (toMagicQuoteString($rowCurrent['test_description']) != toMagicQuoteString($rowPrevVer['test_description']))
																		echo "<span style='color: red;'>&lowast;</span>";
																	echo "</span></div>";
																echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
															if ($rowPrevVer['test_description'] == '') 
																echo "N/A";
															else
																echo nl2br(htmlspecialchars($rowPrevVer['test_description'], ENT_QUOTES, 'UTF-8'));
															echo "</div>";
															echo "<div class='clear'></div>";
															
															//preconditions
															echo "<div style='float: left;'>";
																echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Preconditions";
																	echo "<div style='float: right;'><span class='separator'>";
																	//compare with current version
																	if (toMagicQuoteString($rowCurrent['preconditions']) != toMagicQuoteString($rowPrevVer['preconditions']))
																		echo "<span style='color: red;'>&lowast;</span>";
																	echo "</span></div>";
																echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
															if ($rowPrevVer['preconditions'] == '') 
																echo "N/A";
															else
																echo nl2br(htmlspecialchars($rowPrevVer['preconditions'], ENT_QUOTES, 'UTF-8'));
															echo "</div>";
															echo "<div class='clear'></div>";
															
															//Test Procedure
															echo "<div style='float: left;'>";
																echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Test Procedure";
																	echo "<div style='float: right;'><span class='separator'>";
																	//compare with current version
																	if (toMagicQuoteString($rowCurrent['test_procedure']) != toMagicQuoteString($rowPrevVer['test_procedure']))
																		echo "<span style='color: red;'>&lowast;</span>";
																	echo "</span></div>";
																echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
															if ($rowPrevVer['test_procedure'] == '') 
																echo "N/A";
															else
																echo nl2br(htmlspecialchars($rowPrevVer['test_procedure'], ENT_QUOTES, 'UTF-8'));
															echo "</div>";
															echo "<div class='clear'></div>";
															
															//Expected REsult
															echo "<div style='float: left;'>";
																echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Expected Result";
																	echo "<div style='float: right;'><span class='separator'>";
																	//compare with current version
																	if (toMagicQuoteString($rowCurrent['expected_results']) != toMagicQuoteString($rowPrevVer['expected_results']))
																		echo "<span style='color: red;'>&lowast;</span>";
																	echo "</span></div>";
																echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
															if ($rowPrevVer['expected_results'] == '') 
																echo "N/A";
															else
																echo nl2br(htmlspecialchars($rowPrevVer['expected_results'], ENT_QUOTES, 'UTF-8'));
															echo "</div>";
															echo "<div class='clear'></div>";
															
															//internal comment
															echo "<div style='float: left;'>";
																echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Internal Comment";
																	echo "<div style='float: right;'><span class='separator'>";
																	//compare with current version
																	if (toMagicQuoteString($rowCurrent['comment']) != toMagicQuoteString($rowPrevVer['comment']))
																		echo "<span style='color: red;'>&lowast;</span>";
																	echo "</span></div>";
																echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
															if ($rowPrevVer['comment'] == '') 
																echo "N/A";
															else
																echo nl2br(htmlspecialchars($rowPrevVer['comment'], ENT_QUOTES, 'UTF-8'));
															echo "</div>";
															echo "<div class='clear'></div>";
															
															//time required
															echo "<div style='float: left;'>";
																echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Time Required";
																	echo "<div style='float: right;'><span class='separator'>";
																	//compare with current version
																	if ($rowCurrent['time_required'] != $rowPrevVer['time_required'])
																		echo "<span style='color: red;'>&lowast;</span>";
																	echo "</span></div>";
																echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
																echo $rowPrevVer['time_required'];
															echo "</div>";
															echo "<div class='clear'></div>";
															
															//Requirement ID
															echo "<div style='float: left;'>";
																echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Requirement ID";
																	echo "<div style='float: right;'><span class='separator'>";
																	//compare with current version
																	if ($rowCurrent['tdg_requirement'] != $rowPrevVer['tdg_requirement'])
																		echo "<span style='color: red;'>&lowast;</span>";
																	echo "</span></div>";
																echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
															if ($rowPrevVer['tdg_requirement'] == ',' OR $rowPrevVer['tdg_requirement'] == '') 
																echo "N/A";
															else {
																//get display name of the requirements
																$sqlSELECT = "
																	SELECT 
																		req.*, 
																		sub.display_name AS subName 
																	FROM {$rms_req_table} AS req
																	LEFT JOIN {$rms_subject_table} AS sub ON sub.subject_id = req.subject_id
																	WHERE ? LIKE CONCAT('%,', req.req_id, ',%')
																	ORDER BY sub.display_name, req.subject_ref_id, req.req_version";

																$sqlParams = [
																	$rowPrevVer['tdg_requirement']
																];
																$sqlParamsType = "s";

																$resultReq = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
																$rows = $resultReq->findAll();

																$countReq = count($rows);

																if ($countReq > 0) {
																	$inReq = '';
																	foreach ($rows as $rowReq) {
																		$inReq .= htmlspecialchars($rowReq['subName']) . "-" . 
																			(int)$rowReq['subject_ref_id'] . " (Ver." . 
																			(int)$rowReq['req_version'] . "), ";
																	}
																	echo substr($inReq, 0, -2);
																} else {
																	echo "N/A";
																}	
															}
															echo "</div>";
															echo "<div class='clear'></div>";
															
															//program
															echo "<div style='float: left;'>";
																echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Program";
																	echo "<div style='float: right;'><span class='separator'>";
																	//compare with current version
																	if ($rowCurrent['ue_program'] != $rowPrevVer['ue_program'] OR $rowCurrent['sim_program'] != $rowPrevVer['sim_program'])
																		echo "<span style='color: red;'>&lowast;</span>";
																	echo "</span></div>";
																echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
																$inProgram = '';
																if ($rowPrevVer['ue_program'] == 1)
																	$inProgram = $inProgram. "UE, ";
																if ($rowPrevVer['sim_program'] == 1)
																	$inProgram = $inProgram. "SIM, ";
																	
																echo substr($inProgram,0,-2);
															echo "</div>";
															echo "<div class='clear'></div>";	

															//tier
															echo "<div style='float: left;'>";
																echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Tier";
																	echo "<div style='float: right;'><span class='separator'>";
																	//compare with current version
																	if ($rowCurrent['tier'] != $rowPrevVer['tier'])
																		echo "<span style='color: red;'>&lowast;</span>";
																	echo "</span></div>";
																echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
																echo htmlspecialchars($rowPrevVer['tierName'], ENT_QUOTES, 'UTF-8');
															echo "</div>";
															echo "<div class='clear'></div>";	
															
															//Device category
															echo "<div style='float: left;'>";
																echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Device Category";
																	echo "<div style='float: right;'><span class='separator'>";
																	//compare with current version
																	if ($rowCurrent['inscope_device_category'] != $rowPrevVer['inscope_device_category'])
																		echo "<span style='color: red;'>&lowast;</span>";
																	echo "</span></div>";
																echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
																//get device category names
																$sqlSELECT = "
																	SELECT display_name 
																	FROM {$category_table}
																	WHERE ? LIKE CONCAT('%,', device_category_id, ',%')";

																$sqlParams = [
																	$rowPrevVer['inscope_device_category']
																];
																$sqlParamsType = "s";

																$resultCat = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
																$rows = $resultCat->findAll();

																$countCat = count($rows);

																if ($countCat > 0) {
																	$inCat = '';
																	foreach ($rows as $rowCat) {
																		$inCat .= htmlspecialchars($rowCat['display_name']) . ", ";
																	}
																	echo substr($inCat, 0, -2);
																} else {
																	echo "N/A";
																}
																
															echo "</div>";
															echo "<div class='clear'></div>";	
															
															//brands
															echo "<div style='float: left;'>";
																echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Brand";
																	echo "<div style='float: right;'><span class='separator'>";
																	//compare with current version
																	if ($rowCurrent['inscope_brands'] != $rowPrevVer['inscope_brands'])
																		echo "<span style='color: red;'>&lowast;</span>";
																	echo "</span></div>";
																echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
																//get brand names
																$sqlSELECT = "
																	SELECT display_name 
																	FROM {$brand_table}
																	WHERE ? LIKE CONCAT('%,', brand_id, ',%')";

																$sqlParams = [
																	$rowPrevVer['inscope_brands']
																];
																$sqlParamsType = "s";

																$resultBrand = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
																$rows = $resultBrand->findAll();

																$countBrand = count($rows);

																if ($countBrand > 0) {
																	$inBrand = '';
																	foreach ($rows as $rowBrand) {
																		$inBrand .= htmlspecialchars($rowBrand['display_name']) . ", ";
																	}
																	echo substr($inBrand, 0, -2);
																} else {
																	echo "N/A";
																}
																
															echo "</div>";
															echo "<div class='clear'></div>";	
															
															//multibrand option
															echo "<div style='float: left;'>";
																echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Multi-Brand Option";
																	echo "<div style='float: right;'><span class='separator'>";
																	//compare with current version
																	if ($rowCurrent['multibrand_option'] != $rowPrevVer['multibrand_option'])
																		echo "<span style='color: red;'>&lowast;</span>";
																	echo "</span></div>";
																echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
																echo htmlspecialchars($rowPrevVer['multibrandOptionName'], ENT_QUOTES, 'UTF-8');
															echo "</div>";
															echo "<div class='clear'></div>";
															
															//related test case
															echo "<div style='float: left;'>";
															echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Related Test Case";
															echo "<div style='float: right;'><span class='separator'>";
															//compare with current version
															if ($rowCurrent['related_tc_trp_id'] != $rowPrevVer['related_tc_trp_id'] OR $rowCurrent['related_tc_ref_id'] != $rowPrevVer['related_tc_ref_id'])
																echo "<span style='color: red;'>&lowast;</span>";
															echo "</span></div>";
															echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
																if ($rowPrevVer['related_tc_ref_id'] != "" )
																	echo htmlspecialchars($trpArr[$rowPrevVer['related_tc_trp_id']], ENT_QUOTES, 'UTF-8')."-TC-".htmlspecialchars($rowPrevVer['related_tc_ref_id'], ENT_QUOTES, 'UTF-8');
																else 
																	echo "N/A";
															echo "</div>";
															echo "<div class='clear'></div>";
																
															//test environments
															echo "<div style='float: left;'>";
															echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Test Environment";
															echo "<div style='float: right;'><span class='separator'>";
															//compare with current version
															if ($rowCurrent['test_environment'] != $rowPrevVer['test_environment'])
																echo "<span style='color: red;'>&lowast;</span>";
																echo "</span></div>";
																echo "</div>";
																echo "</div>";
																echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
																echo htmlspecialchars($_test_envs[$rowPrevVer['test_environment']]['environment_name'] ?? 'N/A', ENT_QUOTES, 'UTF-8');
																echo "</div>";
																echo "<div class='clear'></div>";
															
															//Requires Logging
															echo "<div style='float: left;'>";
															echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Requires Logging";
															echo "<div style='float: right;'><span class='separator'>";
															//compare with current version
															if ($rowCurrent['requires_logging'] != $rowPrevVer['requires_logging'])
																echo "<span style='color: red;'>&lowast;</span>";
																echo "</span></div>";
																echo "</div>";
																echo "</div>";
																echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
																echo ($rowPrevVer['requires_logging']==1?'Yes':'No');
																echo "</div>";
																echo "<div class='clear'></div>";
																
															//test phase
															echo "<div style='float: left;'>";
																echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Test Phase";
																	echo "<div style='float: right;'><span class='separator'>";
																	//compare with current version
																	if ($rowCurrent['inscope_phases'] != $rowPrevVer['inscope_phases'])
																		echo "<span style='color: red;'>&lowast;</span>";
																	echo "</span></div>";
																echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> ";
																//vr
																if (strpos($rowPrevVer['inscope_phases'],',1,') !== false)
																	echo "VR";
																else {
																	$inPhase = '';
																	//OEM
																	if (strpos($rowPrevVer['inscope_phases'],',2,') !== false)
																		$inPhase = $inPhase. "OEM, ";
																	//TELUS
																	if (strpos($rowPrevVer['inscope_phases'],',3,') !== false)
																		$inPhase = $inPhase. "TELUS, ";
																		
																	if ($inPhase != '') 
																		echo substr($inPhase,0,-2);
																	else
																		echo "N/A";
																}
																
																//core
																if ($rowPrevVer['core'] == 1)
																	echo " (Core)";
															echo "</div>";

															//Used in versions
															if ($rowPrevVer['version_control'] == ',' OR $rowPrevVer['version_control'] == '') {
																$inVer = 'N/A';
															}
															else {
																/*
																$sqlSELECT = "SELECT display_name FROM ". $trpms_version_table ." WHERE '". $rowPrevVer['version_control'] ."' LIKE CONCAT('%,',ver_id,',%')";
																$resultVer = mysql_query($sqlSELECT);
																$countVer = mysql_num_rows($resultVer);
																
																$inVer = '';
																
																if ($countVer > 0) {
																	while ($rowVer = mysql_fetch_array($resultVer)) {
																		$inVer = $inVer. $rowVer['display_name'] ."ss, ";
																	}
																	$inVer = substr($inVer,0,-2);
																}		
																*/

																$_pre_used_vers_arr = array_filter(explode(",",$rowPrevVer['version_control']));

																$inVer = '';
																if (count($_pre_used_vers_arr) > 0) {
																	foreach($_pre_used_vers_arr AS $_key => $_ver_id) {
																		$inVer .= $trpms_Versions[$_ver_id]['display_name'] .", ";
																	}
																	$inVer = substr($inVer,0,-2);
																}																
															}
															echo "<div style='float: left;'>";
																echo "<div style='padding-left: 10px; width: 150px;padding-bottom: 10px;font-weight: bold;'>Used In TRP Versions";
																	echo "<div style='float: right;'><span class='separator'>";
																	echo "</span></div>";
																echo "</div>";
															echo "</div>";
															echo "<div style='float: left;padding-left: 5px;padding-bottom: 10px;width: 600px;'> " . $inVer;
															echo "</div>";
															echo "<div class='clear'></div>";	
																														
														echo "</div>";
														echo "<hr style='border-top: solid 1px #e2e2e2'>"; 
													}												
												echo "</td>";
											echo "</tr>";
										}
									}	
								
							echo "</table>";
							echo "</form>";
							echo "<br>";
						echo "</div>";		
						
					echo "</td>";
					echo "<td class='center_r'>&nbsp;</td>";
					echo "</tr>";
					echo "</table>";
					
					echo "<table class='projectInfo' cellspacing=0>";
					echo "<thead>";
						echo "<tr class='col_name' >";
							echo "<th class='center_l' rowspan='2'>&nbsp;</th>";
							echo "<th width='90' rowspan='2' style='text-align: center;vertical-align: top;'>Test Case ID</th>";
							echo "<th rowspan='2' style='text-align: center;vertical-align: top;'>Test Case Name</th>";
							echo "<th width='40' rowspan='2' style='text-align: center;vertical-align: top;'>Time Req. (min)</th>";
							echo "<th width='30' rowspan='2' style='text-align: center;vertical-align: top;'>Scope</th>";
							echo "<th width='100' rowspan='2' style='text-align: center;vertical-align: top;'>Test Phase</th>";
							echo "<th width='90' colspan='3'style='text-align: center;vertical-align: top;border: 0;'>Device Category</th>";
							echo "<th width='80' rowspan='2' style='text-align: center;vertical-align: top;'>Brands</th>";
							echo "<th width='80' rowspan='2' style='text-align: center;vertical-align: top;'>Multi-Brand Option</th>";
							echo "<th width='80' rowspan='2' style='text-align: center;vertical-align: top;'>Test Env.</th>";
							echo "<th width='80' rowspan='2' style='text-align: center;vertical-align: top;'>Req. Logging</th>";
							echo "<th width='60' rowspan='2' style='text-align: center;vertical-align: top;'>Tier</th>";
							echo "<th width='70' rowspan='2' style='text-align: center;vertical-align: top;'>Included In Version</th>";
							echo "<th width='80' rowspan='2'></th>"; //button holder
							echo "<th class='center_r' rowspan='2'>&nbsp;</th>";
						echo "</tr>";
							
						echo "<tr class='col_name'>";
							//display device category type
							$sqlSELECT = "
								SELECT display_name 
								FROM {$category_table}
								ORDER BY device_category_id";

							$result = $DB_SECURE->query($sqlSELECT);
							$rows = $result->findAll();

							foreach($rows as $row) {
								echo "<th style='width: 20px;text-align: center;'>" . htmlspecialchars(substr($row['display_name'], 0, 1)) . "</th>";
							}
						echo "</tr>";
					echo "</thead>";
															
					//get all requirements including headers
					get_subject_tc_n_header($_POST['tcg_subject'],$testAreaName,0,"",1,0,0);
					
					echo "<tr>";
						echo "<td class='center_b_l'>&nbsp;</td>";
							
						echo "<td class='odd' colspan='15'>";
							//back to subject list button
							echo "<div id='trp_editor' style='float: left;padding-top: 1px;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Back To Test Areas List'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
							
							
							//Move selected requiremnts to specific section header
							//drop down menu
							echo "<div style='float: right;padding-top: 5px;padding-left: 5px;'>";
								echo "<select id='move_to_header_option'>";
									//get all headers as drop down list option
									echo "<option value='0'>--Root--</option>";
									get_subject_tc_n_header($_POST['tcg_subject'],$testAreaName,0,"",2,0,0);
								echo "</select>";
							echo "</div>";
						
							//move button
							echo "<div style='float: right;padding-top: 1px;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input id='change_to_section' class='lsb' type='button' value='Move Selected Test Cases To'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
							
						echo "</td>";
						
						echo "<td class='center_b_r'>&nbsp;</td>";
					echo "</tr>";
				echo "</table>";
			echo "</div>";
		
		?>
		<br/><br/>
		</div>
	</div>
</div>

	