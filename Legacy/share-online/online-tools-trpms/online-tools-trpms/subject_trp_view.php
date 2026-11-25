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
			'id' => 'ver_id',
			'fieldName' => "Version ID Code",
			'rules' => ['numeric'],
			'errorMessage' => 'Should be a numeric value.'
		],
		[
			'id' => 'tcg_subject',
			'fieldName' => "TCG Subject ID",
			'rules' => ['numeric'],
			'errorMessage' => 'Should be a numeric value.'
		],
	];

	$validator = new Validator();
	$isValid = $validator->validate($validateData, $validationRules);

	if (!$isValid) {
    echo $validator->getErrorHtml('/TRPMS/#trpVersions-0', 'Invalid url parameters');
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

?>
<div id="validationSummary">
	<div id="content-list-wrapper">
		<div id="content-list">
		<table class="status_table" cellspacing="0">
			<tr>
			<td id="update_status" class="update_status" style="display: none;" colspan="3"></td>
			</tr>
		</table>
		<?php
			#get test environments
			$_query = "
				SELECT * 
				FROM test_environments 
				ORDER BY custom_order, environment_id";

			$_result = $DB_SECURE->query($_query);
			$rows = $_result->findAll();

			$_test_envs = array();
			foreach($rows as $_item) {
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
			foreach($rows as $_row) {
				$trpArr[$_row['tcg_subject_id']] = $_row['display_name'];
			}		
			
			//get tcg_sub display name
			$sqlSELECT = "
				SELECT display_name 
				FROM {$trpms_subject_table}
				WHERE tcg_subject_id = ?";

			$sqlParams = [(int)$_POST['tcg_subject']];
			$sqlParamsType = "i";

			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$row = $result->findOne();
							
			$testAreaName = $row['display_name'];
			echo "<div id='subject_name' style='display: none;'>". htmlspecialchars($testAreaName, ENT_QUOTES, 'UTF-8') ."</div>";
			//ver id (hidden)
			echo "<div id='ver_id' style='display: none;'>". htmlspecialchars($_POST['ver_id'], ENT_QUOTES, 'UTF-8') ."</div>";
			//tcg subject id (hidden)
			echo "<div id='tcg_subject_id' style='display: none;'>". htmlspecialchars($_POST['tcg_subject'], ENT_QUOTES, 'UTF-8') ."</div>";
			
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
			echo "<div id='header_id' style='display: none;'>". htmlspecialchars((isset($_POST['header_id'])?$_POST['header_id']:''), ENT_QUOTES, 'UTF-8') ."</div>";
			
			//get brands arr
			$sqlSELECT = "
				SELECT 
					brand_id, 
					display_name 
				FROM {$brand_table}
				ORDER BY brand_id";

			$result = $DB_SECURE->query($sqlSELECT);
			$rows = $result->findAll();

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

			$result = $DB_SECURE->query($sqlSELECT);
			$rows = $result->findAll();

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

			$result = $DB_SECURE->query($sqlSELECT);
			$rows = $result->findAll();

			$categoryArr = array();
			foreach($rows as $rowTemp){
				$categoryArr[$rowTemp['device_category_id']] = $rowTemp['display_name'];
			}
			
			//function to output requirement under specific header id
			function get_testcase(int $headerID, int $tcgSub, string $tcgSubName): void {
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
				global $rtst_arr;
				global $brandArr;
				global $multibrandArr;
				global $categoryArr;
				global $_test_envs;
				global $trpArr;
				global $DB;
				global $DB_SECURE;
				
				//look for test case under this header
				$sqlSELECT = "
					SELECT 
						tc.*, 
						user.display_name AS modifier_name, 
						mb.display_name AS multibrand_name, 
						tier.display_name AS tier_name 
					FROM {$trpms_test_case_table} AS tc
					LEFT JOIN {$user_table} AS user ON user.user_id = tc.modified_by
					LEFT JOIN {$trpms_multibrand_table} AS mb ON mb.multibrand_id = tc.multibrand_option
					LEFT JOIN {$tier_table} AS tier ON tier.realization_tier_id = tc.tier
					WHERE tc.tcg_subject = ? 
					AND tc.header_id = ?
					ORDER BY tc.order_index, tc.subject_ref_id, Version DESC";

				$sqlParams = [
					(int)$tcgSub,
					(int)$headerID
				];
				$sqlParamsType = "ii";

				$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$tc_count = $result2->getAffectedRows();
				$rows2 = $result2->findAll();
				$prevSubRefID = '';
				$prevTCID = '';
				if ($tc_count > 0) {		
					foreach($rows2 as $row2){
						if ($_POST['ver_id'] > 0 AND $prevSubRefID != $row2['subject_ref_id'] AND strpos($row2['version_control'],','.$_POST['ver_id'].',') === false) {
							//this test case is not used in this version, use this clause as a place holder for now
							//echo $row2['subject_ref_id']."=".$prevSubRefID."::".$prevReqID.",ver=". $row2['req_version']." ";
						}
						else {							
							$newSubRefID = $row2['subject_ref_id']; 
							$startNewRow = false;
							if ($newSubRefID != $prevSubRefID) { 
								$startNewRow = true;
							}
							
							if ($startNewRow) { 
								//update rtst array
								if (!isset($rtst_arr['total_tc'])) 
									$rtst_arr['total_tc'] = 0;
								
								$rtst_arr['total_tc'] += 1;
								//standalone telus full/regression												
								if (strpos($row2['inscope_device_category'],",1,") !== false) {								
									if (strpos($row2['inscope_brands'],",1,") !== false) {
										if (strpos($row2['inscope_phases'],',1,') === false) {
											if (!isset($rtst_arr['standalone_telus_tc_full'])) 
												$rtst_arr['standalone_telus_tc_full'] = 0;
											$rtst_arr['standalone_telus_tc_full']+=1;
											
											if (!isset($rtst_arr['standalone_telus_tr_full'])) 
												$rtst_arr['standalone_telus_tr_full'] = 0;
											$rtst_arr['standalone_telus_tr_full']+=$row2['time_required'];
											if ($row2['core']==1) {
												if (!isset($rtst_arr['standalone_telus_tc_reg'])) 
													$rtst_arr['standalone_telus_tc_reg'] = 0;
												$rtst_arr['standalone_telus_tc_reg']+=1;
												
												if (!isset($rtst_arr['standalone_telus_tr_reg'])) 
													$rtst_arr['standalone_telus_tr_reg'] = 0;
												$rtst_arr['standalone_telus_tr_reg']+=$row2['time_required'];
												
												if (!isset($rtst_arr['standalone_telus_tc_v1'])) 
													$rtst_arr['standalone_telus_tc_v1'] = 0;
												$rtst_arr['standalone_telus_tc_v1']+=1;
												
												if (!isset($rtst_arr['standalone_telus_tr_v1'])) 
													$rtst_arr['standalone_telus_tr_v1'] = 0;
												$rtst_arr['standalone_telus_tr_v1']+=$row2['time_required'];
											}
											elseif($row2['v1']==1) {
												if (!isset($rtst_arr['standalone_telus_tc_v1'])) 
													$rtst_arr['standalone_telus_tc_v1'] = 0;
												$rtst_arr['standalone_telus_tc_v1']+=1;
												
												if (!isset($rtst_arr['standalone_telus_tr_v1'])) 
													$rtst_arr['standalone_telus_tr_v1'] = 0;
												$rtst_arr['standalone_telus_tr_v1']+=$row2['time_required'];
											}
										}
									}
								}
								
								//standalone koodo full/regression
								if (strpos($row2['inscope_device_category'],",1,") !== false) {								
									if (strpos($row2['inscope_brands'],",2,") !== false) {
										if (strpos($row2['inscope_phases'],',1,') === false) {
											if ($row2['multibrand_option'] != 2) {
												if (!isset($rtst_arr['standalone_koodo_tc_full'])) 
													$rtst_arr['standalone_koodo_tc_full'] = 0;
												$rtst_arr['standalone_koodo_tc_full']+=1;
												
												if (!isset($rtst_arr['standalone_koodo_tr_full'])) 
													$rtst_arr['standalone_koodo_tr_full'] = 0;
												$rtst_arr['standalone_koodo_tr_full']+=$row2['time_required'];
												if ($row2['core']==1) {
													if (!isset($rtst_arr['standalone_koodo_tc_reg'])) 
														$rtst_arr['standalone_koodo_tc_reg'] = 0;
													$rtst_arr['standalone_koodo_tc_reg']+=1;
													
													if (!isset($rtst_arr['standalone_koodo_tr_reg'])) 
														$rtst_arr['standalone_koodo_tr_reg'] = 0;
													$rtst_arr['standalone_koodo_tr_reg']+=$row2['time_required'];
													
													if (!isset($rtst_arr['standalone_koodo_tc_v1'])) 
														$rtst_arr['standalone_koodo_tc_v1'] = 0;
													$rtst_arr['standalone_koodo_tc_v1']+=1;
													
													if (!isset($rtst_arr['standalone_koodo_tr_v1'])) 
														$rtst_arr['standalone_koodo_tr_v1'] = 0;
													$rtst_arr['standalone_koodo_tr_v1']+=$row2['time_required'];
												}
												elseif ($row2['v1']==1) {
													if (!isset($rtst_arr['standalone_koodo_tc_v1'])) 
														$rtst_arr['standalone_koodo_tc_v1'] = 0;
													$rtst_arr['standalone_koodo_tc_v1']+=1;
													if (!isset($rtst_arr['standalone_koodo_tr_v1'])) 
														$rtst_arr['standalone_koodo_tr_v1'] = 0;
													$rtst_arr['standalone_koodo_tr_v1']+=$row2['time_required'];
												}
											}
										}
									}
								}

								//module telus full/regression
								if (strpos($row2['inscope_device_category'],",2,") !== false) {								
									if (strpos($row2['inscope_brands'],",1,") !== false) {
										if (strpos($row2['inscope_phases'],',1,') === false) {
											if (!isset($rtst_arr['module_telus_tc_full'])) 
												$rtst_arr['module_telus_tc_full'] = 0;
											$rtst_arr['module_telus_tc_full']+=1;
											
											if (!isset($rtst_arr['module_telus_tr_full'])) 
												$rtst_arr['module_telus_tr_full'] = 0;
											$rtst_arr['module_telus_tr_full']+=$row2['time_required'];
											if ($row2['core']==1) {
												if (!isset($rtst_arr['module_telus_tc_reg'])) 
													$rtst_arr['module_telus_tc_reg'] = 0;
												$rtst_arr['module_telus_tc_reg']+=1;
												
												if (!isset($rtst_arr['module_telus_tr_reg'])) 
													$rtst_arr['module_telus_tr_reg'] = 0;
												$rtst_arr['module_telus_tr_reg']+=$row2['time_required'];
												
												if (!isset($rtst_arr['module_telus_tc_v1'])) 
													$rtst_arr['module_telus_tc_v1'] = 0;
												$rtst_arr['module_telus_tc_v1']+=1;
												
												if (!isset($rtst_arr['module_telus_tr_v1'])) 
													$rtst_arr['module_telus_tr_v1'] = 0;
												$rtst_arr['module_telus_tr_v1']+=$row2['time_required'];
											}
											elseif ($row2['core']==1) {
												if (!isset($rtst_arr['module_telus_tc_v1'])) 
													$rtst_arr['module_telus_tc_v1'] = 0;
												$rtst_arr['module_telus_tc_v1']+=1;
												if (!isset($rtst_arr['module_telus_tr_v1'])) 
													$rtst_arr['module_telus_tr_v1'] = 0;
												$rtst_arr['module_telus_tr_v1']+=$row2['time_required'];
											}
										}
									}
								}
								
								//integration telus full/regression
								if (strpos($row2['inscope_device_category'],",3,") !== false) {								
									if (strpos($row2['inscope_brands'],",1,") !== false) {
										if (strpos($row2['inscope_phases'],',1,') === false) {
											if (!isset($rtst_arr['integration_telus_tc_full'])) 
													$rtst_arr['integration_telus_tc_full'] = 0;
											$rtst_arr['integration_telus_tc_full']+=1;
											if (!isset($rtst_arr['integration_telus_tr_full'])) 
													$rtst_arr['integration_telus_tr_full'] = 0;
											$rtst_arr['integration_telus_tr_full']+=$row2['time_required'];
											if ($row2['core']==1) {
												if (!isset($rtst_arr['integration_telus_tc_reg'])) 
													$rtst_arr['integration_telus_tc_reg'] = 0;
												$rtst_arr['integration_telus_tc_reg']+=1;
												
												if (!isset($rtst_arr['integration_telus_tr_reg'])) 
													$rtst_arr['integration_telus_tr_reg'] = 0;
												$rtst_arr['integration_telus_tr_reg']+=$row2['time_required'];
												
												if (!isset($rtst_arr['integration_telus_tc_v1'])) 
													$rtst_arr['integration_telus_tc_v1'] = 0;
												$rtst_arr['integration_telus_tc_v1']+=1;
												
												if (!isset($rtst_arr['integration_telus_tr_v1'])) 
													$rtst_arr['integration_telus_tr_v1'] = 0;
												$rtst_arr['integration_telus_tr_v1']+=$row2['time_required'];
											}
											elseif ($row2['v1']==1) {
												if (!isset($rtst_arr['integration_telus_tc_v1'])) 
													$rtst_arr['integration_telus_tc_v1'] = 0;
												$rtst_arr['integration_telus_tc_v1']+=1;
												
												if (!isset($rtst_arr['integration_telus_tr_v1'])) 
													$rtst_arr['integration_telus_tr_v1'] = 0;
												$rtst_arr['integration_telus_tr_v1']+=$row2['time_required'];
											}
										}
									}
								}

								//SFN telus full
								if ($row2['tier']==3) {
									if (strpos($row2['inscope_device_category'],",1,") !== false) {								
										if (strpos($row2['inscope_brands'],",1,") !== false) {
											if (strpos($row2['inscope_phases'],',1,') === false) {
												if (!isset($rtst_arr['sfn_telus_tc_full'])) 
													$rtst_arr['sfn_telus_tc_full'] = 0;
												$rtst_arr['sfn_telus_tc_full']+=1;
												
												if (!isset($rtst_arr['sfn_telus_tr_full'])) 
													$rtst_arr['sfn_telus_tr_full'] = 0;
												$rtst_arr['sfn_telus_tr_full']+=$row2['time_required'];
											}
										}
									}
								}
								
								//VR telus full
								if (strpos($row2['inscope_device_category'],",1,") !== false) {								
									if (strpos($row2['inscope_brands'],",1,") !== false) {
										if (strpos($row2['inscope_phases'],',1,') !== false) {
											if (!isset($rtst_arr['vr_telus_tc_full'])) 
												$rtst_arr['vr_telus_tc_full'] = 0;
											$rtst_arr['vr_telus_tc_full']+=1;
											
											if (!isset($rtst_arr['vr_telus_tr_full'])) 
												$rtst_arr['vr_telus_tr_full'] = 0;
											$rtst_arr['vr_telus_tr_full']+=$row2['time_required'];
										}
									}
								}
								
								echo "<tr";
								echo ">";
								echo "<td id='rowStart-". $row2['test_case_id'] ."' class='center_l req_id' ";
								if (($test_case_id == $row2['test_case_id']) AND $startNewRow)
									echo "rowspan='2' ";
								echo "style='border-right: 0;border-left: 1px solid #ccc;'>&nbsp;</td>";
								//test case ID
								echo "<td id='rowSubRefID-". (int)$row2['test_case_id'] ."' class='even req_id' ";
								if (($test_case_id == $row2['test_case_id']) AND $startNewRow)
									echo "rowspan='2' ";
								echo ">";
								
								echo htmlspecialchars($tcgSubName, ENT_QUOTES, 'UTF-8')."-TC-".(int)$row2['subject_ref_id'];
								echo "</td>";				
								//test_case_name
								echo "<td class='even req' style='padding: 5px;'>";
								echo "<div>". htmlspecialchars($row2['test_case_name'], ENT_QUOTES, 'UTF-8') ."</div></td>";
								
								//time required
								echo "<td class='even req' style='padding: 5px;text-align: center;'>";								
								echo $row2['time_required']."</td>";
								
								//core
								echo "<td class='even req' style='padding: 5px;text-align: center;'>";
								if ($row2['core']==1)
									echo "C";
								elseif($row2['v1']==1)
									echo "V1";
								echo "</td>";
									
								//test phase
								echo "<td class='even req' style='padding: 5px;text-align: center;'>";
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
									
									if (strpos($row2['inscope_device_category'],",".$_id.",") !== false)
											echo substr($_name,0,1);
										echo "</td>";
								}
													
								//brand
								$inBrand = '';
								echo "<td class='even req' style='text-align: center;'>";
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
									if (isset($_test_envs[$row2['test_environment']]))
										echo htmlspecialchars($_test_envs[$row2['test_environment']]['environment_name'], ENT_QUOTES, 'UTF-8') ;
									echo "</td>";
									
								//requires logging
								echo "<td class='even req' style='text-align: center;'>";
								if (!$startNewRow AND $row2['requires_logging'] != $rowLatest['requires_logging'])
									echo "<span style='color: red;'>&lowast;</span> ";
									echo ($row2['requires_logging']=='1'?'Yes':'No') ;
									echo "</td>";
									
								//tier
								echo "<td class='even req' style='text-align: center;'>";
									echo htmlspecialchars(substr($row2['tier_name'],strpos($row2['tier_name'],"(")+1,-1), ENT_QUOTES, 'UTF-8');
								echo "</td>";
											

								//view/develop requirements button
								echo "<td class='even'>";	
									//view req details button											
									echo "<div id='viewTCDetail-". $row2['test_case_id'] ."' style='padding-left: 15px;cursor: pointer;float: left;";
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
									
									/*
									echo "<div style='float: right;'>";
									echo "<input type='checkbox' value='". $row2['test_case_id'] ."' name='selected_TC'>";
									echo "</div>";
									*/
								echo "</td>";
								echo "<td class='center_r'>&nbsp;</td>";
								echo "</tr>";
												
								//view details
								echo "<tr id='tc_details-". $row2['test_case_id'] ."' ";
								if ($test_case_id != $row2['test_case_id'])
									echo "style='display: none;'";
								echo ">";
									echo "<td class='even req' style='padding-left: 5px;";
										echo "' colspan='12'";
									echo ">";
										
										echo "<div style='padding-top: 10px;width: 670px;'>";
											echo "<div style='padding-top: 10px;padding-bottom: 10px;'>";
												echo "<span class='separator' style='padding-left: 5px;'>Test Case Version</span> ". htmlspecialchars($row2['Version'], ENT_QUOTES, 'UTF-8');
												echo "<span class='separator' style='padding-left: 50px;'>Last Modified:</span> ". htmlspecialchars($row2['last_modified'], ENT_QUOTES, 'UTF-8');
												if ($row2['modifier_name'] == '')
													$modifierName = "N/A";
												else
													$modifierName = $row2['modifier_name'];
												  echo "<span class='separator' style='padding-left: 50px;'>Modified By:</span> ". htmlspecialchars($modifierName, ENT_QUOTES, 'UTF-8');
											echo "</div>";
											
											echo "<table style='border: 0;'>";
											
											//test description		
											echo "<tr><th class='tc_detail' style='width: 160px;' align='left'>Test Description ";
											echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";											
											echo "<td class='tc_detail' >". nl2br(htmlspecialchars($row2['test_description'], ENT_QUOTES, 'UTF-8')) ."</td>";
											echo "</tr>";
											
											//precondition		
											echo "<tr><th class='tc_detail' align='left'>Precondition ";
											echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";											
											echo "<td class='tc_detail'>". nl2br(htmlspecialchars($row2['preconditions'], ENT_QUOTES, 'UTF-8')) ."</td>";
											echo "</tr>";
											
											//test procedure		
											echo "<tr><th class='tc_detail' align='left'>Test Procedure ";
											echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";											
											echo "<td class='tc_detail'>". nl2br(htmlspecialchars($row2['test_procedure'], ENT_QUOTES, 'UTF-8'));
											echo "</td>";
											echo "</tr>";
											
											//expected result		
											echo "<tr><th class='tc_detail' align='left'>Expected Results ";
											echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";											
											echo "<td class='tc_detail'>". nl2br(htmlspecialchars($row2['expected_results'], ENT_QUOTES, 'UTF-8')) ."</td>";
											echo "</tr>";
											
											//Internal Comment	
											echo "<tr><th class='tc_detail' align='left'>Internal Comment ";
											echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";											
											echo "<td class='tc_detail'>". nl2br($row2['comment']) ."</td>";
											echo "</tr>";
											
											//requirement IDS		
											echo "<tr><th class='tc_detail' align='left'>Requirement ID ";
											//compare with current version
											echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";											
											echo "<td class='tc_detail'>";
											$sqlSELECT = "
												SELECT 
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

											$req_count = count($rows);
											$req_list = '';
											if ($req_count > 0) {
												foreach($rows as $row_req){
													$req_list .= $row_req['display_name'] . "-" . $row_req['subject_ref_id'] . "(Ver." . $row_req['req_version'] . "), ";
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
											echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";
											echo "<td class='tc_detail'>";
												echo htmlspecialchars($row2['multibrand_name'], ENT_QUOTES, 'UTF-8');
											echo "</td>";
											echo "</tr>";
											
											#related test case
											echo "<tr><th class='tc_detail' align='left'>Related Test Case";
											echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";
											echo "<td class='tc_detail'>";
											if ($row2['related_tc_ref_id']!='')
												echo htmlspecialchars($trpArr[$row2['related_tc_trp_id']], ENT_QUOTES, 'UTF-8')."-TC-".htmlspecialchars($row2['related_tc_ref_id'], ENT_QUOTES, 'UTF-8');
											else
												echo "N/A";
											echo "</th>";
											echo "</tr>";

											#test environment
											echo "<tr><th class='tc_detail' align='left'>Test Environment";
											echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";
											echo "<td class='tc_detail'>";
											echo htmlspecialchars($_test_envs[$row2['test_environment']]['environment_name'], ENT_QUOTES, 'UTF-8');
											echo "</td>";
											echo "</tr>";
											
											#requires logging
											echo "<tr><th class='tc_detail' align='left'>Requires Logging";
											echo "<div style='float: right;padding-right: 5px;'><span class='separator' ></span></div></th>";
											echo "<td class='tc_detail'>";
											echo ($row2['requires_logging']=='1'?'Yes':'No');
											echo "</td>";
											echo "</tr>";
											
											//old test case id		
											echo "<tr><th class='tc_detail' align='left'>Prev Test Case ID ";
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
											echo "<div style='float: right;padding-right: 5px;padding-bottom : 5px;'><span class='separator' ></span></div></th>";
											echo "<td class='tc_detail'>";										
											if ($row2['version_control'] != ',') {
												$sqlSELECT = "
													SELECT * 
													FROM {$trpms_version_table}
													WHERE ? LIKE CONCAT('%,', ver_id, ',%')
													ORDER BY ver_id";

												$sqlParams = [
													$row2['version_control']
												];
												$sqlParamsType = "s";

												$result_ver = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
												$rows = $result_ver->findAll();

												$ver_count = count($rows);
												$allVerID = '';
												if ($ver_count > 0) {
													foreach($rows as $row_ver){
														$allVerID .= $row_ver['display_name'] . ", ";
													}
													echo substr($allVerID, 0, -2);
												} else {
													echo "N/A";
												}							
											}
											else {
												echo "N/A";
											}
			
											echo "</td>";
											echo "</tr>";
											echo "</table>";
										echo "</div>";
									echo "</td>";
									
									
										//buttons
										echo "<td class='even'>";
											/*
											//edit req details button	
											echo "<div id='editTCDetail-". $row2['test_case_id'] ."' style='cursor: pointer;padding-left: 15px;'>";
												echo "<img border='0' src='images/edit_icon.png' alt='Edit Test Case' height='20' width='20'/>";	
											echo "</div>";
											*/
										echo "</td>";
										
										$prevSubRefID = $row2['subject_ref_id'];
										$prevTCID = $row2['test_case_id'];
										$rowLatest = $row2;
									
									
									echo "<td class='center_r'>&nbsp;</td>";
								echo "</tr>";
							}
						}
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
					$countHeaderCheck = $resultHeaderCheck->getAffectedRows();
					$rows = $resultHeaderCheck->findAll();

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
				global $DB;
				global $DB_SECURE;
				
				//if outputType=1, output requirements that are not under any header
				if ($outputType==1 AND $parentID==0 AND $currentHeader != -1)
					get_testcase(0,$_POST['tcg_subject'],$tcgSubName);
				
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
							//specification/header
							echo "<td class='reqHeader' style='border-right: 0;font-size: ";
								if ($id_prefix == "") {
									echo "13pt;";
								} 
								else {
									echo "11pt;";
								}
							echo "' colspan='14'>References</td>";
								//edit header button
								/*
								echo "<div id='editHeader-". $row['header_id'] ."' style='cursor: pointer;padding-right: 30px;float: right;'>";
									echo "<img width='20' height='20' border='0' alt='Edit Requirement' src='images/edit_icon.png'>";
								echo "</div>";
								*/
																					
									
						echo "<td class='center_r reqHeader'>&nbsp;</td>";
						echo "</tr>";	
							
						//look for test case under this header
						get_testcase(-1,$_POST['tcg_subject'],$tcgSubName);
						
				}
				else if ($count > 0) {
					foreach($rows as $row){
						//check if there are any test case under this header, if not, then dont display
						$headerActive = check_header_active($row['header_id']);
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
								echo "<tr>";
								echo "<td class='center_l' style='background-color: #eee;border: 1px solid #ccc;border-right: 0; border-top: 0;'>&nbsp;</td>";
									//testcase/header
									echo "<td class='reqHeader' style='border-right: 0;font-size: ";
										if ($id_prefix == "") {
											echo "13pt;";
										} 
										else {
											echo "11pt;";
										}
									echo "' colspan='14'><div id='section_header_number-".(int)$row['header_id'] ."' style='display: inline;'>". $header_id. "</div> - ". htmlspecialchars($header, ENT_QUOTES, 'UTF-8') ."</td>";
										//edit header button
										/*
										echo "<div id='editHeader-". $row['header_id'] ."' style='cursor: pointer;padding-right: 30px;float: right;'>";
											echo "<img width='20' height='20' border='0' alt='Edit Requirement' src='images/edit_icon.png'>";
										echo "</div>";
										*/
																							
									
								echo "<td class='center_r reqHeader'>&nbsp;</td>";
								echo "</tr>";	
								
								//look for testcase under this header
								get_testcase($row['header_id'],$_POST['tcg_subject'],$tcgSubName);
								
							}
							else {
								if ($outputType != 3 OR $row['header_id']!= $selfHeaderID) {
									//output drop down choices
									echo "<option value='". (int)$row['header_id'] ."'";
										if ($currentHeader == $row['header_id'])
											echo " selected='selected'";
									echo ">". $header_id ." - ". htmlspecialchars($header, ENT_QUOTES, 'UTF-8') ."</option>";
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
				//echo " for ";
				//version
				echo "<select id='generate_version_option' style='display: none;'>";
				$sqlSELECT = "
					SELECT * 
					FROM {$trpms_version_table}
					WHERE ver_id = ?
					ORDER BY ver_id DESC";
				
				$sqlParams = [
					(int)$_POST['ver_id']
				];
				$sqlParamsType = "i";
				
				$resultVersion = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$rows = $resultVersion->findAll();
				
				foreach($rows as $rowVersion){
					echo "<option value='" . htmlspecialchars($rowVersion['ver_id']) . "'>" . htmlspecialchars($rowVersion['display_name']) . "</option>";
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
			/*
			echo "<form id='download_pdf' action='export_spec_to_pdf.php' method='POST' target='results'>";
				echo "<input id='filename_pdf' type='text' name='filename_pdf' />";
				echo "<input type='text' name='check' value='999' />";
			echo "</form>";
			*/
			echo "</div>";
			echo "<iframe id='results' name='results' style='display: none;'></iframe>";
			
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
							echo "<th class='project_name' colspan=''>";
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
								/*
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
								*/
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
												echo "<div id='updateGeneralInfo_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Update General Info'>";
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
			echo "<div id='test_case_list_wrapper' style ='width:1040px'>";
			echo "<div id='test_case_marker'></div>";
				echo "<table class='projectInfo noTop' cellspacing=0 style= 'width:100%;'>";
					echo "<thead>";
						echo "<tr>";
							echo "<th class='center_l'>&nbsp;</th>";	
							//get version name
							$sqlSELECT = "
								SELECT display_name 
								FROM {$trpms_version_table} 
								WHERE ver_id = ?";

							$sqlParams = [
								(int)$_POST['ver_id']
							];
							$sqlParamsType = "i";

							$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
							$rowTemp = $resultTemp->findOne();
							$ver_name = $rowTemp['display_name'];
							
							echo "<th class='project_name' colspan='3'><div style='float: left;padding-top: 7px;'>". htmlspecialchars($testAreaName, ENT_QUOTES, 'UTF-8') ." - Test Cases ";
							echo "(". $ver_name .")";
							echo "</div>";
							
							/*
							//Requirements Summary Table
								echo "<div id='test_result_summary_Btn-".$current_ver_id ."-pid-0-tid-". $current_phase ."-phid' style='float: right;'>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Test Result Summary'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";		
							*/
							echo "</th>";
							echo "<th class='center_r'>&nbsp;</th>";
						echo "</tr>";
					echo "</thead>";	
				echo "</table>";
					
					echo "<table class='projectInfo' cellspacing=0>";
					echo "<thead>";
						echo "<tr class='col_name' >";
							echo "<th class='center_l' rowspan='2'>&nbsp;</th>";
							echo "<th width='90' rowspan='2' style='text-align: center;vertical-align: top;'>Test Case ID</th>";
							echo "<th rowspan='2' style='text-align: center;vertical-align: top;'>Test Case Name</th>";
							echo "<th width='20' rowspan='2' style='text-align: center;vertical-align: top;'>Time Req. (min)</th>";
							echo "<th width='20' rowspan='2' style='text-align: center;vertical-align: top;'>Scope</th>";
							echo "<th width='50' rowspan='2' style='text-align: center;vertical-align: top;'>Test Phase</th>";
							echo "<th width='70' colspan='3'style='text-align: center;vertical-align: top;border: 0;'>Device Category</th>";
							echo "<th width='50' rowspan='2' style='text-align: center;vertical-align: top;'>Brands</th>";
							echo "<th width='50' rowspan='2' style='text-align: center;vertical-align: top;'>Multi-Brand Option</th>";
							echo "<th width='70' rowspan='2' style='text-align: center;vertical-align: top;'>Test Env.</th>";
							echo "<th width='40' rowspan='2' style='text-align: center;vertical-align: top;'>Req. Logging</th>";
							echo "<th width='40' rowspan='2' style='text-align: center;vertical-align: top;'>Tier</th>";
							echo "<th width='10' rowspan='2'></th>"; //button holder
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

							foreach($rows as $row){
								echo "<th style='width: 20px;text-align: center;'>" . htmlspecialchars(substr($row['display_name'], 0, 1)) . "</th>";
							}
						echo "</tr>";
					echo "</thead>";
															
					//initialize all rtst information into array
					$rtst_arr = array();
					
					//get all requirements including headers
					get_subject_tc_n_header($_POST['tcg_subject'],$testAreaName,0,"",1,0,0);
					
					//button wrapper
					echo "<tr>";
						echo "<td class='center_b_l'>&nbsp;</td>";
							
						echo "<td class='odd' colspan='14'>";
							//back to subject list button
							echo "<div id='development-". htmlspecialchars($_POST['ver_id'], ENT_QUOTES, 'UTF-8') ."' style='float: left;padding-top: 1px;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Back To Test Areas List'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
						echo "</td>";
						
						echo "<td class='center_b_r'>&nbsp;</td>";
					echo "</tr>"; ?>
					<tr>
						<td class="center_l">&nbsp;</td>
						<td class="even" colspan="14" style="padding: 20px">
						<?php 
							render_rtst_table($_POST['ver_id'], $testAreaName, true);
							?>
						</td>
						<td class="center_r">&nbsp;</td>
					</tr>
				</table>
			</div><br/>
		</div>
	</div>
</div>
