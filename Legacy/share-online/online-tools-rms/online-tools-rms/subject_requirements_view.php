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

//Validation Projects->Projects Info

//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

// Validation
try {
	$validateData = $_POST;

	$validationRules = [
		[
			'id' => 'ver_id',
			'rules' => ['numeric']
		],
		[
			'id' => 'tcg_subject',
			'rules' => ['numeric']
		],
	];

	$validator = new Validator();
	$isValid = $validator->validate($validateData, $validationRules);

	if (!$isValid) {
    echo $validator->getErrorHtml('/RMS/#verSummary-2-0');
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
			//get tcg_sub display name
			$_sql = "
				SELECT display_name 
				FROM " . $rms_subject_table . "
				WHERE subject_id = ?";
		
			$sqlParams = [(int)$_POST['tcg_subject']];
			$sqlParamsType = "i";
		
			$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			$row = $result->findOne();
							
			$testAreaName = $row['display_name'];
			echo "<div id='subject_name' style='display: none;'>". $testAreaName ."</div>";
			//ver id (hidden)
			echo "<div id='ver_id' style='display: none;'>". (int)$_POST['ver_id'] ."</div>";
			//tcg subject id (hidden)
			echo "<div id='tcg_subject_id' style='display: none;'>". (int)$_POST['tcg_subject'] ."</div>";
			
			//req id (hidden)
			if (isset($_POST['req_id']) AND $_POST['reg_id'] != 0) {
				//req id (hidden)
				//check if this is the latest version of the req
				$_sql = "
					SELECT subject_ref_id, req_version 
					FROM " . $rms_req_table . "
					WHERE req_id = ?";
			
				$sqlParams = [(int)$_POST['req_id']];
				$sqlParamsType = "i";
			
				$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				$row = $result->findOne();
			
				$origSubRefID = $row['subject_ref_id'];
				$origVersion = $row['req_version'];
			
				$_sql = "
					SELECT req_id, req_version 
					FROM " . $rms_req_table . "
					WHERE subject_id = ? 
					AND subject_ref_id = ?
					ORDER BY req_version DESC";
			
				$sqlParams = [
					(int)$_POST['tcg_subject'],
					(int)$origSubRefID
				];
				$sqlParamsType = "ii";
			
				$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				$row = $result->findOne();
			
				$req_id = $row['req_id'];
			}
			else
				$req_id = 0;
			echo "<div id='req_id' style='display: none;'>". $req_id ."</div>";
			
			//ext id
			if (isset($_POST['ext_req_id']) AND $_POST['ext_req_id'] != 0) {
				//check if this is the latest version of the ext req
				$_sql = "
					SELECT subject_ref_id, version 
					FROM " . $rms_external_requirement_table . "
					WHERE ext_id = ?";
			
				$sqlParams = [(int)$_POST['ext_req_id']];
				$sqlParamsType = "i";
			
				$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				$row = $result->findOne();
			
				$origSubRefID = $row['subject_ref_id'];
				$origVersion = $row['version'];
			
				$_sql = "
					SELECT ext_id, version 
					FROM " . $rms_external_requirement_table . "
					WHERE subject_id = ? 
					AND subject_ref_id = ?
					ORDER BY version DESC";
			
				$sqlParams = [
					(int)$_POST['tcg_subject'],
					(int)$origSubRefID
				];
				$sqlParamsType = "ii";
			
				$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				$row = $result->findOne();
			
				$ext_req_id = $row['ext_id'];
			}
			else 
				$ext_req_id = 0;
			echo "<div id='ext_req_id' style='display: none;'>". $ext_req_id ."</div>";
			echo "<div id='header_id' style='display: none;'>". (isset($_POST['header_id']) ? (int)$_POST['header_id'] : 0) ."</div>";
			if (isset($_POST['diagram_id']) AND $_POST['diagram_id'] != 0) {
				//check if this is the latest version of the diagram
				$_sql = "
					SELECT subject_ref_id, version 
					FROM " . $rms_diagram_table . "
					WHERE diagram_id = ?";
			
				$sqlParams = [(int)$_POST['diagram_id']];
				$sqlParamsType = "i";
			
				$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				$row = $result->findOne();
			
				$origSubRefID = $row['subject_ref_id'];
				$origVersion = $row['version'];
			
				$_sql = "
					SELECT diagram_id, version 
					FROM " . $rms_diagram_table . "
					WHERE subject_id = ? 
					AND subject_ref_id = ?
					ORDER BY version DESC";
			
				$sqlParams = [
					(int)$_POST['tcg_subject'],
					(int)$origSubRefID
				];
				$sqlParamsType = "ii";
			
				$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				$row = $result->findOne();
			
				$latestDiagramID = $row['diagram_id'];
			}
			else 
				$latestDiagramID = 0;
			echo "<div id='diagram_id' style='display: none;'>". $latestDiagramID ."</div>";
			
			//function to output requirement under specific header id
			function get_requirement ($headerID,$tcgSub,$tcgSubName,$bullet_parent_id,$indent_lvl) {
				global $rms_req_table;
				global $rms_req_level_table;
				global $rms_issue_level_table;
				global $category_table;
				global $brand_table;
				global $rms_version_table;
				global $rms_external_requirement_table;
				global $testAreaName;
				global $rms_diagram_table;
				global $user_table;
				global $DB;
				global $DB_SECURE;
				
				if ($indent_lvl > 0) {
					//look for other version of the parent's req_id
					$_sql = "
						SELECT subject_ref_id, subject_id 
						FROM " . $rms_req_table . "
						WHERE req_id = ?";
				
					$sqlParams = [(int)$bullet_parent_id];
					$sqlParamsType = "i";
				
					$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
					$rowTemp = $result->findOne();
				
					$_sql = "
						SELECT req_id 
						FROM " . $rms_req_table . "
						WHERE subject_id = ? 
						AND subject_ref_id = ?";
				
					$sqlParams = [
						(int)$rowTemp['subject_id'],
						(int)$rowTemp['subject_ref_id']
					];
					$sqlParamsType = "ii";
				
					$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();
				
					$allParentID = " (";
					foreach ($rows as $rowTemp) {
						$allParentID .= " req.bullet_parent_id = " . (int)$rowTemp['req_id'] . " OR ";
					}
					$allParentID = substr($allParentID, 0, -3) . ") ";
				}
				
				//look for requirements under this header
				$sqlSELECT = "
					SELECT req.*, reqLvl.display_name AS reqLevelName, user.display_name AS modifier_name 
					FROM " . $rms_req_table . " AS req
					LEFT JOIN " . $user_table . " AS user ON user.user_id = req.modified_by
					LEFT JOIN " . $rms_req_level_table . " AS reqLvl ON reqLvl.req_level_id = req.req_level
					WHERE req.subject_id = ?";
			
				$sqlParams = [(int)$tcgSub];
				$sqlParamsType = "i";
			
				if ($indent_lvl == 0) {
					$sqlSELECT .= " AND req.header_id = ? AND req.bullet_parent_id = ?";
					$sqlParams[] = (int)$headerID;
					$sqlParams[] = (int)$bullet_parent_id;
					$sqlParamsType .= "ii";
				} else {
					$sqlSELECT .= " AND " . $allParentID;
				}
			
				$sqlSELECT .= " ORDER BY bullet_index, req.subject_ref_id, req_version DESC";
			
				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$req_count = $result->getAffectedRows();
				$rows2 = $result->findAll();
				$prevSubRefID = '';
				$prevReqID = '';
				if ($req_count > 0) {		
					foreach($rows2 as $row2){
						if ($_POST['ver_id'] > 0 AND $prevSubRefID != $row2['subject_ref_id'] AND strpos($row2['version'],','.	$_POST['ver_id'].',') === false) {
							//this requirement is not used in this version, use this clause as a place holder for now
							//echo $row2['subject_ref_id']."=".$prevSubRefID."::".$prevReqID.",ver=". $row2['req_version']." ";
						}
						else {
							
							$newSubRefID = $row2['subject_ref_id']; 
							$startNewRow = false;
							if ($newSubRefID != $prevSubRefID) { 
								$startNewRow = true;
							}
							//echo "startNewRow=(".$startNewRow.")".$row2['subject_ref_id']."=".$prevSubRefID."::".$prevReqID.",ver=". $row2['req_version']." ";
							echo "<tr";
							if (!$startNewRow)
								echo " class='subRefID-". $prevReqID ."' style='display: none;'";
							echo ">";
							echo "<td id='rowStart-". $row2['req_id'] ."' class='center_l req_id' ";
							if (!$startNewRow) {
								echo " rowspan='2' style='background-color: #EDF9E1;border-right: 0px;border-left: 1px solid #ccc'";
							}
							echo "style='border-right: 0;border-left: 1px solid #ccc;'>&nbsp;</td>";
							//requirement ID
							echo "<td id='rowSubRefID-". $row2['req_id'] ."' class='even req_id'";
							if (!$startNewRow) {
								echo " rowspan='2' style='background-color: #EDF9E1;'";
							}
							echo ">";
							if ($startNewRow)
								echo $tcgSubName ."-".$row2['subject_ref_id'];
							else
								echo "Ver.". $row2['req_version'];
							echo "</td>";				
							//specification
							echo "<td class='even req' style='padding: 5px;'>";
							if (!$startNewRow AND $row2['requirement_description'] != $rowLatest['requirement_description'])
								echo "<span style='color: red;'>&lowast;</span> ";
							if ($indent_lvl > 0) {
								$printBullet = false;
								if ($row2['format_id'] == 2 ) {
									$bulletPrint ='&bull;';
									$printBullet = true;
								}
								elseif ($row2['format_id'] == 3) {
									$bulletPrint = $row2['bullet_index'].")";
									$printBullet = true;
								}
								
								if ($printBullet) {
									echo "<div style='display: inline; padding-left: ". (($indent_lvl-1)*20+10) ."px;padding-right: 5px;'>".$bulletPrint."</div>";
								}
								
							}
							echo $row2['requirement_description'] ."</td>";									
							//requirement level
							echo "<td class='even req' style='text-align: center;'>";
							if (!$startNewRow AND $row2['req_level'] != $rowLatest['req_level'])
								echo "<span style='color: red;'>*</span> ";
							echo $row2['reqLevelName'] ."</td>";
							//device category
							$sqlSELECT = "SELECT device_category_id, display_name FROM ". $category_table;
							$sqlSELECT = $sqlSELECT ." ORDER BY device_category_id";
							$result3 = $DB_SECURE->query($sqlSELECT);
							$rows3 = $result3->findAll();
							foreach($rows3 as $row3){
								echo "<td class='even req' style='text-align: center;'>";
							
								$diff=false;
								if (!$startNewRow) {
									if (strpos($row2['device_category'],"::".$row3['device_category_id']."::") !== false AND strpos($rowLatest['device_category'],"::".$row3['device_category_id']."::") === false)
										$diff = true;
									
									if (!$diff AND strpos($row2['device_category'],"::".$row3['device_category_id']."::") === false AND strpos($rowLatest['device_category'],"::".$row3['device_category_id']."::") !== false)
										$diff = true;
								}
								
								if ($diff)
									echo "<span style='color: red;'>*</span> ";
								
								if (strpos($row2['device_category'],"::".$row3['device_category_id']."::") !== false)
										echo substr($row3['display_name'],0,1);
									echo "</td>";
							}
								
							//brands
							$sqlSELECT = "SELECT brand_id, display_name FROM ". $brand_table;
							$sqlSELECT = $sqlSELECT ." ORDER BY brand_id";
											
							$result3 = $DB_SECURE->query($sqlSELECT);
							$rows3 = $result3->findAll();
							$inBrand = '';
							echo "<td class='even req' style='text-align: center;'>";
							if (!$startNewRow AND $row2['brands'] != $rowLatest['brands'])
								echo "<span style='color: red;'>*</span> ";
							foreach($rows3 as $row3){
								if (strpos($row2['brands'],"::".$row3['brand_id']."::") !== false) {
									$inBrand = $inBrand. substr($row3['display_name'],0,1) .", ";
								}
							}
							echo substr($inBrand,0,-2);
							echo "</td>";
											
							//exclude from CM
							echo "<td class='even req' style='text-align: center;'>";
							if (!$startNewRow AND $row2['exclude_from_cm'] != $rowLatest['exclude_from_cm'])
								echo "<span style='color: red;'>*</span> ";
								if ($row2['exclude_from_cm']==1)
									echo "C";
							echo "</td>";
							
							//exclude from Spec
							echo "<td class='even req' style='text-align: center;'>";
							if (!$startNewRow AND $row2['exclude_from_spec'] != $rowLatest['exclude_from_spec'])
								echo "<span style='color: red;'>*</span> ";
								if ($row2['exclude_from_spec']==1)
									echo "S";
							echo "</td>";
							
							if ($startNewRow) {
								//view/develop requirements button
								echo "<td class='even'>";	
									//view req details button											
									echo "<div id='viewReqDetail-". $row2['req_id'] ."' style='padding-left: 15px;cursor: pointer;float: left;'>";
										echo "[+]";	
									echo "</div>";
													
									//hide req details button											
									echo "<div id='hideReqDetail-". $row2['req_id'] ."' style='padding-left: 15px;cursor: pointer;display: none;float: left;'>";
										echo "[-]";	
									echo "</div>";
								echo "</td>";
							}
							echo "<td class='center_r'>&nbsp;</td>";
							echo "</tr>";
											
							//view details
							echo "<tr id='req_details-". $row2['req_id'] ."' style='display: none;'";
							if (!$startNewRow)
								echo " class='subRefID-". $prevReqID ."' ";
							echo ">";
								echo "<td class='even req' style='padding-left: 5px;";
								if ($startNewRow)
									echo "' colspan='8'";
								else 
									echo "border-right: 0px;' colspan='10'";
								echo ">";
									
									echo "<div style='padding-top: 10px;width: 800px;'>";
										echo "<div style='padding-top: 10px;padding-bottom: 10px;'>";
											echo "<span class='separator' style='padding-left: 10px;'>Version</span> ". $row2['req_version'];
											echo "<span class='separator' style='padding-left: 50px;'>Last Modified:</span> ". $row2['last_modified'];
											if ($row2['modifier_name'] == '')
												$modifierName = "N/A";
											else
												$modifierName = $row2['modifier_name'];
											echo "</div>";
																				
										//diagram
										echo "<div style='padding-left: 10px; width: 100%;padding-bottom: 10px;'><span class='separator'>Visual Aids ";
										if (!$startNewRow AND $row2['diagram'] != $rowLatest['diagram'])
											echo "<span style='color: red;'>&lowast;</span>";
										echo "</span> ";
											if ($row2['diagram'] != '') {
												$sqlSELECT = "SELECT * FROM ". $rms_diagram_table;
												$sqlSELECT = $sqlSELECT ." WHERE '". $row2['diagram'] ."' LIKE CONCAT('%::',diagram_id,'::%')";
												$sqlSELECT = $sqlSELECT ." ORDER BY subject_ref_id";
												
												$result_dia = $DB_SECURE->query($sqlSELECT);
												$dia_count=$result_dia->getAffectedRows();
												$rows_dia = $result_dia->findAll();
												$allDiaID = '';
												if ($dia_count > 0) {		
													foreach($rows_dia as $row_dia){
														$allDiaID = $allDiaID. "<div style='display: inline;cursor: pointer;font-weight: bold;text-decoration:underline; color: #0000CC;' id='showDia-". $row_dia['diagram_id'] ."'>";
														$allDiaID = $allDiaID. $testAreaName. "-VA-" . $row_dia['subject_ref_id'] ." (Ver.". $row_dia['version'] .")";
														$allDiaID = $allDiaID. "</div>, ";
													}
													echo substr($allDiaID,0,-2);
												}
												else
													echo "N/A";
																					
											}
											else
												echo "N/A";
										echo "</div>";
										
										//used in versions
										echo "<div style='padding-left: 10px; width: 100%;padding-bottom: 10px;'><span class='separator'>Used in Versions</span> ";
											if ($row2['req_version'] != ',') {
												$sqlSELECT = "SELECT * FROM ". $rms_version_table;
												$sqlSELECT = $sqlSELECT ." WHERE '". $row2['version'] ."' LIKE CONCAT('%,',ver_id,',%')";
												$sqlSELECT = $sqlSELECT ." ORDER BY ver_id";
												
												$result_ver = $DB_SECURE->query($sqlSELECT);
												$ver_count=$result_ver->getAffectedRows();
												$rows_ver = $result_ver->findAll();
												$allVerID = '';
												if ($ver_count > 0) {		
													foreach($rows_ver as $row_ver){
														$allVerID = $allVerID. $row_ver['display_name'] .", ";
													}
													echo substr($allVerID,0,-2);
												}
												else
													echo "N/A";
																					
											}
											else
												echo "N/A";
										echo "</div>";
										
										/*
										///check if there are previous versions
										if ($startNewRow) {
											$sqlSELECT = "SELECT version FROM ". $rms_req_table ." WHERE subject_ref_id=". $row2['subject_ref_id'] ." AND subject_id=". $row2['subject_id'] ." AND req_id<>". $row2['req_id'] ." AND req_version<". $row2['req_version'];
											$resultPrev = mysql_query($sqlSELECT);
											$count = mysql_num_rows($resultPrev);
											if ($count > 0) {
												echo "<div id='req_list_showPrev_btn-". $row2['req_id'] ."' style='float: left;padding-bottom: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;'>[+ Show Previous Versions]</div>";
												echo "<div id='req_list_hidePrev_btn-". $row2['req_id'] ."' style='float: left;padding-bottom: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;display: none;'>[- Hide Previous Versions]</div>";
											}
										}
										*/
									echo "</div>";
								echo "</td>";
								
								if ($startNewRow) {
									//buttons
									echo "<td class='even'>";
										//edit req details button	
										/*
										echo "<div id='editReqDetail-". $row2['req_id'] ."' style='cursor: pointer;padding-left: 15px;'>";
											echo "<img border='0' src='images/edit_icon.png' alt='Edit Requirement' height='20' width='20'/>";	
										echo "</div>";
										*/
									echo "</td>";
									
									$prevSubRefID = $row2['subject_ref_id'];
									$prevReqID = $row2['req_id'];
									$rowLatest = $row2;
								}
								
								echo "<td class='center_r'>&nbsp;</td>";
							echo "</tr>";
							
							get_requirement($headerID,$tcgSub,$tcgSubName,$row2['req_id'],($indent_lvl+1));
						}
					}
				}
			}
			
			//function check header active or not
			function check_header_active($header_id) {
				global $rms_req_table, $rms_req_header_table, $DB_SECURE;
		
				$_sql = "
					SELECT req_id 
					FROM " . $rms_req_table . "
					WHERE header_id = ? 
					AND format_id = ?";
		
				$sqlParams = [
					(int)$header_id,
					1
				];
				$sqlParamsType = "ii";
		
				if ($_POST['ver_id'] != 0) {
					$_sql .= " AND version LIKE ?";
					$sqlParams[] = '%,' . (int)$_POST['ver_id'] . ',%';
					$sqlParamsType .= "s";
				}
		
				$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				$countReqCheck = $result->getAffectedRows();
		
				if ($countReqCheck > 0) {
					return true;
				} else {
					// Check if there are any headers under this header
					$_sql = "
						SELECT header_id 
						FROM " . $rms_req_header_table . "
						WHERE parent_id = ?";
		
					$sqlParams = [(int)$header_id];
					$sqlParamsType = "i";
		
					$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();
		
					if (count($rows) > 0) {
						foreach ($rows as $row) {
							$activeHeader = check_header_active($row['header_id']);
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
			function get_subject_req_n_header($tcgSub,$tcgSubName,$parentID,$id_prefix,$outputType,$currentHeader) {
				global $rms_verion_table;
				global $rms_req_table;
				global $rms_req_header_table;
				global $rms_req_level_table;
				global $brand_table;
				global $category_table;
				global $rms_multibrand_table;
				global $rms_issue_level_table;
				global $DB;
				global $DB_SECURE;
				
				//if outputType=1, output requirements that are not under any header
				if ($outputType==1 AND $parentID==0 AND $currentHeader != -1)
					get_requirement(0,$_POST['tcg_subject'],$tcgSubName,0,0);
				
				$_sql = "
					SELECT * 
					FROM " . $rms_req_header_table . "
					WHERE subject_id = ? 
					AND parent_id = ?
					ORDER BY header_index";

				$sqlParams = [
					(int)$_POST['tcg_subject'],
					(int)$parentID
				];
				$sqlParamsType = "ii";

				$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				$count = $result->getAffectedRows();
				$rows = $result->findAll();
				$header_counter = 1;
				//if header_id=-1 then display references only
				if ($currentHeader == -1) {
						
					echo "<tr>";
						echo "<td class='center_l' style='background-color: #eee;border: 1px solid #ccc;border-right: 0; border-top: 0;'>&nbsp;</td>";
							//Spec ID holder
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
							echo "<td class='reqHeader' style='border-right: 0;' colspan='8'>";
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
						get_requirement(-1,$_POST['tcg_subject'],$tcgSubName,0,0);
						
				}
				else if ($count > 0) {
					foreach($rows as $row){
					
						//check if there are any requirements under this header, if not, then dont display
						$headerActive = check_header_active($row['header_id']);
						
						if ($headerActive) {
											
							//display header ID (auto increment)	[section_id] - [header text]
							$header_id = $id_prefix.$header_counter;
							//display header text
							$header = $row['header_name'];
							
							//Output type
							//case 1 - echo header and requirements
							//case 2 - echo as drop down options
							if ($outputType == 1) {
								//output header
								echo "<tr>";
								echo "<td class='center_l' style='background-color: #eee;border: 1px solid #ccc;border-right: 0; border-top: 0;'>&nbsp;</td>";
									//Spec ID holder
									echo "<td class='reqHeader' style='border-right: 0;'></td>";
									//specification/header
									echo "<td class='reqHeader' style='border-right: 0;font-size: ";
										if ($id_prefix == "") {
											echo "13pt;";
										} 
										else {
											echo "11pt;";
										}
									echo "'>". $header_id. " - ". $header ."</td>";									
									//place holder for buttons
									echo "<td class='reqHeader' style='border-right: 0;' colspan='8'>";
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
								get_requirement($row['header_id'],$_POST['tcg_subject'],$tcgSubName,0,0);
								
							}
							else {
								//output drop down choices
								echo "<option value='". $row['header_id'] ."'";
									if ($currentHeader == $row['header_id'])
										echo " selected='selected'";
								echo ">". $header_id ." - ". $header ."</option>";
							}
							
							/************************************************/			
							//check if child exist
							$_sql = "
								SELECT * 
								FROM " . $rms_req_header_table . "
								WHERE subject_id = ? 
								AND parent_id = ?";
						
							$sqlParams = [
								(int)$tcgSub,
								(int)$row['header_id']
							];
							$sqlParamsType = "ii";
						
							$result2 = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
							$child_count = $result2->getAffectedRows();
							
							//if child exist, loop get_subject_header to get children 
							if ($child_count > 0) {
								$new_id_prefix = $id_prefix.$header_counter.".";
								get_subject_req_n_header($tcgSub,$tcgSubName,$row['header_id'],$new_id_prefix,$outputType,$currentHeader);
							}
							$header_counter++;
						}
					}
				}

			}
			
			//generate CM/specs buttons
			echo "<div id='generate_choices' style='float: right;padding-top: 4px;padding-left: 5px;padding-right: 10px;'>";
				echo " for ";
				//version
				echo "<select id='generate_version_option' style='display: none;'>";
				$_sql = "
					SELECT * 
					FROM " . $rms_version_table . "
					WHERE ver_id = ?
					ORDER BY ver_id DESC";
			
				$sqlParams = [(int)$_POST['ver_id']];
				$sqlParamsType = "i";
			
				$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				$rows = $result->findAll();
			
				foreach ($rows as $rowVersion) {
					echo "<option value='" . $rowVersion['ver_id'] . "'>" . $rowVersion['display_name'] . "</option>";
				}				
				echo "</select>";
				//brands
				echo "<select id='generate_brand_option'>";
				$_sql = "SELECT * FROM " . $brand_table;
				$result = $DB_SECURE->query($_sql);
				$rows = $result->findAll();
				foreach ($rows as $rowBrand) {
					echo "<option value='" . $rowBrand['brand_id'] . "'>" . $rowBrand['display_name'] . "</option>";
				}					
				echo "</select>";
				
				//Device Category
				echo " <select id='generate_category_option'>";
				$_sql = "SELECT * FROM " . $category_table;
				$result = $DB_SECURE->query($_sql);
				$rows = $result->findAll();
				foreach ($rows as $rowCategory) {
					echo "<option value='" . $rowCategory['device_category_id'] . "'>" . $rowCategory['display_name'] . "</option>";
				}				
				echo "</select>";
			echo "</div>";
			echo "<div id='generateCM_Btn' style='float: right;'>";
				echo "<span class='ds' style=''>";
					echo "<span class='lsbb'>";
							echo "<input class='lsb' type='button' value='Generate CM'>";
					echo "</span>";
				echo "</span>";
			echo "</div>";
			
			echo "<div id='generateSpec_Btn' style='float: right;'>";
				echo "<span class='ds' style=''>";
					echo "<span class='lsbb'>";
							echo "<input class='lsb' type='button' value='Generate Spec'>";
					echo "</span>";
				echo "</span>";
			echo "</div>";
			echo "<div style='display: none;'>";
			echo "<form id='download_excel' action='export_cm_to_excel.php' method='POST' target='results'>";
				echo "<input id='filename_excel' type='text' name='filename_excel' />";
				echo "<input type='text' name='check' value='999' />";
			echo "</form>";
			echo "<form id='download_pdf' action='export_spec_to_pdf.php' method='POST' target='results'>";
				echo "<input id='filename_pdf' type='text' name='filename_pdf' />";
				echo "<input type='text' name='check' value='999' />";
			echo "</form>";
			echo "</div>";
			echo "<iframe id='results' name='results' style='display: none;'></iframe>";
			
			echo "<div class='clear'></div>";
			
			//tabs
			echo "<ul class='tabrow'>";
				echo "<li ";
				if ($req_id > 0 OR ($latestDiagramID == 0 AND $ext_req_id==0))
					echo "class='selected'";
				echo " id='req_tab'>Technical Requirements</li>";
				/*
				echo "<li ";
				if ($ext_req_id != 0)
					echo "class='selected'";
				echo " id='ext_req_tab'>External Requirements</li>";
				*/
				echo "<li ";
				if ($latestDiagramID != 0)
					echo "class='selected'";
				echo " id='diagram_tab'>Visual Aids</li>";
			echo "</ul>";
						
			echo "<div class='clear'></div>";
			
			//Diagram table
			echo "<div id='diagram_list_wrapper' ";
			if ($latestDiagramID == 0)
				echo " style='display: none;'";
			echo ">";
			echo "<div id='diagram_marker'></div>";
			echo "<table class='projectInfo noTop' cellspacing=0>";
					//top row
					echo "<thead>";
						echo "<tr>";
							echo "<th class='center_l'>&nbsp;</th>";						
							echo "<th class='project_name' colspan='3'>";
								echo "<div style='float: left;padding-top: 5px;'>". $testAreaName ." - Visual Aids</div>";
								/*
								echo "<div id='show_diagram_btn' style='float: right;padding-top: 5px;cursor: pointer;";
								if ($latestDiagramID != 0)
									echo "display: none;";
								echo "'>[+ Show Visual Aids]</div>";
								echo "<div id='hide_diagram_btn' style='float: right;padding-top: 5px;cursor: pointer;";
								if ($latestDiagramID == 0)
									echo "display: none;";
								echo "'>[- Hide Visual Aids]</div>";
								*/
							echo "</th>";
							echo "<th class='center_r'>&nbsp;</th>";
						echo "</tr>";
					echo "</thead>";
			echo "</table>";
			echo "<table id='diagram_list' class='projectInfo' cellspacing='0' style='";
			//if ($latestDiagramID == 0)
			//	echo "display: none;";
			echo "'>";
					//header row
					echo "<thead>";
					echo "<tr class='col_name' >";
						echo "<th class='center_l' rowspan='2'>&nbsp;</th>";
						echo "<th width='80' style='text-align: center;vertical-align: top;'>ID</th>";
						echo "<th width='100' style='text-align: center;vertical-align: top;'>Name</th>";
						echo "<th style='text-align: center;vertical-align: top;'>Description</th>";
						echo "<th width='80' style='text-align: center;vertical-align: top;'>Used in Version</th>";
						echo "<th width='60' ></th>"; //button holder
						echo "<th class='center_r' rowspan='2'>&nbsp;</th>";
					echo "</tr>";
					echo "</thead>";
					
					//diagram
					$_sql = "
						SELECT DISTINCT 
							dia.diagram_id, 
							dia.*, 
							user.display_name AS modifier_name,
							dia.subject_ref_id, 
							dia.version
						FROM " . $rms_diagram_table . " AS dia
						LEFT JOIN " . $user_table . " AS user 
							ON dia.modified_by = user.user_id
						LEFT JOIN " . $rms_req_table . " AS req 
							ON req.diagram LIKE CONCAT('%::', dia.diagram_id, '::%')
						WHERE dia.subject_id = ? 
						AND req.version LIKE ?
						ORDER BY dia.subject_ref_id, dia.version DESC";
				
					$sqlParams = [
						(int)$_POST['tcg_subject'],
						'%,' . (int)$_POST['ver_id'] . ',%'
					];
					$sqlParamsType = "is";
				
					$result2 = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
					$count = $result2->getAffectedRows();
					$rows2 = $result2->findAll();

					if ($count == 0) {
						echo "<tr>";
							echo "<td class='center_l'>&nbsp;</td>";
							echo "<td colspan='5' class='even' style='text-align: center;'>No Visual Aids found.</td>";
							echo "<td class='center_r'>&nbsp;</td>";
						echo "</tr>";
					}
					$prevSubRefID = '';
					$prevDiagramID = '';
					$editReq_ExtReq = '';
					$editReq_diagram = '';
					$display_diagram_list = '';
					$display_ext_req_list = '';
					
					//if editing technical requirement. get selected VA list and External Req list
					if ($req_id != 0) {
						$sqlSELECT = "SELECT diagram, external_requirement FROM ". $rms_req_table ." WHERE req_id=". $req_id;
						$resultReq = $DB_SECURE->query($sqlSELECT);
						$rowReq = $resultReq->findOne();
						
						$editReq_ExtReq = $rowReq['external_requirement'];
						$editReq_diagram = $rowReq['diagram'];
					}
					foreach($rows2 as $row2){
						$newSubRefID = $row2['subject_ref_id'];
						$startNewRow = false;
						if ($newSubRefID != $prevSubRefID) { 
							$startNewRow = true;
						}
						//first row
						echo "<tr";
						if (!$startNewRow)	
							echo " class='diagram_subRefID-". $prevDiagramID ."' style='display: none;'";
						echo ">";
							echo "<td id='diagramRowStart-". $row2['diagram_id'] ."' class='center_l req_id' style='border-right: 0; border-left: 1px solid #ccc;";
							if (!$startNewRow)
								echo "  background-color: #EDF9E1;' rowspan='2";
							echo "'>&nbsp;</td>";
							echo "<td id='diagramRowSubRefID-". $row2['diagram_id' ] ."' class='even req_id'";
							if (!$startNewRow)
								echo " rowspan='2' style='background-color: #EDF9E1;'";
							echo ">";
							if ($startNewRow)
								echo $testAreaName."-VA-". $row2['subject_ref_id'];
							else
								echo "Ver.". $row2['version'];
							echo "</td>";
							echo "<td class='even req' style='padding: 5px;'><div style='padding: 5px;word-wrap: break-word;white-space: normal;width: 200px;'>";
							//compare with current version
							if (!$startNewRow AND $rowLatestDia['display_name'] != $row2['display_name'])
								echo "<span style='color: red;'>&lowast;</span> ";
						echo htmlspecialchars($row2['display_name'], ENT_QUOTES, 'UTF-8') ."</div></td>";
						echo "<td class='even req' style='padding: 5px;'><div style='padding: 5px;word-wrap: break-word;white-space: normal;width: 400px;'>";
						//compare with current version
						if (!$startNewRow AND $rowLatestDia['description'] != $row2['description'])
							echo "<span style='color: red;'>&lowast;</span> ";
						echo htmlspecialchars($row2['description'], ENT_QUOTES, 'UTF-8') ."</div></td>";
								
							if ($startNewRow) {
								//covered in version
								
								echo "<td class='even req' style='text-align: center;'>";
								$_sql = "
									SELECT DISTINCT ver.display_name, ver.ver_id 
									FROM " . $rms_req_table . " AS req
									LEFT JOIN " . $rms_version_table . " AS ver 
										ON req.version LIKE CONCAT('%,', ver.ver_id, ',%')
									WHERE req.diagram LIKE ?";
							
								$sqlParams = ['%::' . $row2['diagram_id'] . '::%'];
								$sqlParamsType = "s";
							
								// Get diagram_id of all versions of this requirement
								$_sql2 = "
									SELECT diagram_id 
									FROM " . $rms_diagram_table . "
									WHERE subject_ref_id = ? 
									AND subject_id = ? 
									AND diagram_id <> ?";
							
								$sqlParams2 = [
									(int)$row2['subject_ref_id'],
									(int)$row2['subject_id'],
									(int)$row2['diagram_id']
								];
								$sqlParamsType2 = "iii";
							
								$result = $DB_SECURE->query($_sql2, $sqlParams2, $sqlParamsType2);
								$rows = $result->findAll();
							
								if (count($rows) > 0) {
									foreach ($rows as $rowID) {
										$_sql .= " OR req.diagram LIKE ?";
										$sqlParams[] = '%::' . $rowID['diagram_id'] . '::%';
										$sqlParamsType .= "s";
									}
								}
							
								$_sql .= " ORDER BY ver.ver_id";
							
								$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
								$rows = $result->findAll();
							
								$inVer = '';
								foreach ($rows as $row3) {
									if ($row3['display_name'] != '') {
										$inVer .= $row3['display_name'] . ", ";
									}
								}							
									echo substr($inVer,0,-2);
								echo "</td>";
								echo "<td class='even'>";
									echo "<div id='viewDiagramDetail-". $row2['diagram_id'] ."' style='padding-left: 15px;cursor: pointer;float: left;'>[+]</div>";
									echo "<div id='hideDiagramDetail-". $row2['diagram_id'] ."' style='padding-left: 15px;cursor: pointer;display: none;float: left;'>[-]</div>";
									/*
									echo "<div style='float: right;'>";
									echo "<input type='checkbox' name='selected_diagram' value='". $row2['diagram_id'] ."'";
									if (strpos($editReq_diagram,"::".$row2['diagram_id']."::") !== false) {
										$display_diagram_list = $display_diagram_list. $testAreaName ."-VA-".$row2['subject_ref_id'] ." (Ver.". $row2['version'] ."), ";
										echo " checked='checked'";
									}
									echo ">";
									echo "</div>";
									*/
								echo "</td>";
							}
							else
								echo "<td class='even' colspan='2'></td>";
							
							echo "<td class='center_r'>&nbsp;</td>";
						echo "</tr>";
						//hidden details row
						
						echo "<tr id='diagram_details-" . $row2['diagram_id'] ."' style='display: none;'";
						if (!$startNewRow)
							echo " class='diagram_subRefID-". $prevDiagramID ."'";
						echo ">";
						echo "<td class='even";
						if ($startNewRow)
							echo " req'";
						echo " style='padding-left: 5px;' ";
						if ($startNewRow)
							echo "colspan='3'>";
						else
							echo "colspan='4'>";
						echo "<div>";
							/*echo "<div style='padding-top: 10px;'>";
								echo "<div style='padding-left: 10px; width: 100%;padding-bottom: 10px;'><span class='separator'>Name</span> ";
								if ($row2['display_name']=='')
									echo "N/A";
								else
									echo $row2['display_name'];
								echo "</div>";
								echo "<div style='padding-left: 10px; width: 100%;padding-bottom: 10px;'><span class='separator' >Description</span> ";
								if ($row2['description'] =='' )
									echo "N/A";
								else
									echo $row2['description'];
								echo "</div>";								
							echo "</div>"; */
							echo "<div style='padding-top: 10px;padding-bottom: 10px;'>";
								echo "<span class='separator' style='padding-left: 10px;'>Version</span> <div id='diagram_ver-".$row2['diagram_id']."' style='display: inline;'>". $row2['version'] ."</div>";
								echo "<span class='separator' style='padding-left: 50px;'>Last Modified:</span> ". $row2['last_modified'];
								/*
								if ($row2['modifier_name'] == '')
									$modifierName = "N/A";
								else
									$modifierName = $row2['modifier_name'];
								echo "<span class='separator' style='padding-left: 50px;'>Modified By:</span> ". $modifierName;
								*/
							echo "</div>";
							echo "<div style='padding-top: 10px;padding-bottom: 10px;'>";
								echo "<span class='separator' style='padding-left: 10px;'>Used in Version</span> ";
								
								
								//get version used on req that uses this diagram id
								$inVer = '';
								$_sql = "
									SELECT version 
									FROM " . $rms_req_table . "
									WHERE diagram LIKE ?";
							
								$sqlParams = ['%::' . $row2['diagram_id'] . '::%'];
								$sqlParamsType = "s";
							
								$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
								$rows = $result->findAll();
							
								if (count($rows) > 0) {
									foreach ($rows as $rowIn) {
										$inVer .= $rowIn['version'];
									}
							
									$_sql = "
										SELECT ver_id, display_name 
										FROM " . $rms_version_table . " AS ver
										WHERE ? LIKE CONCAT('%,', ver_id, ',%')";
							
									$sqlParams = [$inVer];
									$sqlParamsType = "s";
							
									$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
									$rows = $result->findAll();
							
									if (count($rows) > 0) {
										$inVer = '';
										foreach ($rows as $rowIn) {
											$inVer .= $rowIn['display_name'] . ", ";
										}
										echo substr($inVer, 0, -2);
									} else {
										echo "N/A";
									}
								}
								else
									echo "N/A";
								
								
								
							echo "</div>";
							echo "<div style='padding-bottom: 10px;width: 700px;'>";
							
							$fileUrl = '/RMS/cloudObjectData.php?object=' . $diagram_cloud_folder . $row2['file_name'];
							echo "<a href='". $fileUrl ."' target='_blank'><img style='max-width: 50%;max-height: 750px;' src='". $fileUrl ."'></a>";
							echo "</div>";
							
							//check if there are previous versions
							if ($startNewRow) {
								$_sql = "
									SELECT version 
									FROM " . $rms_diagram_table . "
									WHERE subject_ref_id = ? 
									AND subject_id = ? 
									AND diagram_id <> ? 
									AND version < ?";
							
								$sqlParams = [
									(int)$row2['subject_ref_id'],
									(int)$row2['subject_id'],
									(int)$row2['diagram_id'],
									(int)$row2['version']
								];
								$sqlParamsType = "iiii";
							
								$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
								$count = $result->getAffectedRows();
								if ($count > 0) {
									echo "<div id='diagram_list_showPrev_btn-". $row2['diagram_id'] ."' style='float: left;padding-bottom: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;'>[+ Show Previous Versions]</div>";
									echo "<div id='diagram_list_hidePrev_btn-". $row2['diagram_id'] ."' style='float: left;padding-bottom: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;display: none;'>[- Hide Previous Versions]</div>";
								}
							}
							echo "<div class='clear'></div>";
						echo "</div>";
						echo "</td>";
						if ($startNewRow) {
							echo "<td class='even'>";
								/*
								echo "<div id='editDiagramDetail-". $row2['diagram_id'] ."' style='cursor: pointer;padding-left: 15px;'>";
									echo "<img width='20' height='20' border='0' alt='Edit Visual' src='images/edit_icon.png'>";
								echo "</div>";
								*/
							echo "</td>";
							$prevSubRefID = $row2['subject_ref_id'];
							$prevDiagramID = $row2['diagram_id'];
							$rowLatestDia = $row2;
						}
						echo "<td class='center_r'>&nbsp;</td>";
						echo "</tr>";
						
						
					}
			echo "</table><br>";
			echo "</div>";
			
			//external requirements table
			echo "<div id='ext_req_list_wrapper'";
			if ($ext_req_id == 0)
				echo " style='display: none;'";
			echo ">";
			echo "<div id='ext_req_marker'></div>";
			echo "<table class='projectInfo noTop' cellspacing=0>";
					//top row
					echo "<thead>";
						echo "<tr>";
							echo "<th class='center_l'>&nbsp;</th>";						
							echo "<th class='project_name' colspan='3'>";
								echo "<div style='float: left;padding-top: 5px;'>". $testAreaName ." - External Requirements</div>";
								/*echo "<div id='show_ext_req_btn' style='float: right;padding-top: 5px;cursor: pointer;";
								if ($ext_req_id != 0)
									echo "display: none;";
								echo "'>[+ Show External Requirements]</div>";
								echo "<div id='hide_ext_req_btn' style='float: right;padding-top: 5px;cursor: pointer;";
								if ($ext_req_id == 0)
									echo "display: none;";
								echo "'>[- Hide External Requirements]</div>";
								*/
							echo "</th>";
							echo "<th class='center_r'>&nbsp;</th>";
						echo "</tr>";
					echo "</thead>";
					
					//control row
					echo "<tr class='fixed_data'>";
						echo "<td class='center_l'>&nbsp;</td>";
						echo "<td class='even' colspan='3'>";
							echo "<div style='float: left;width: 100%;'>";
							
								//add new external requirement button
								echo "<div id='show_new_ext_req_form' style='float: left;";
									if ($ext_req_id != 0)
										echo "display: none;";
								echo "'>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Add External Requirement'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";
								
							echo "</div>";
							
							//add/edit external requirement form
							if ($ext_req_id != 0) {
								//get req info
								$_sql = "
									SELECT 
										ext.*, 
										user.display_name AS modifier_name 
									FROM " . $rms_external_requirement_table . " AS ext
									LEFT JOIN " . $user_table . " AS user 
										ON user.user_id = ext.modified_by
									WHERE ext.ext_id = ?";
							
								$sqlParams = [(int)$ext_req_id];
								$sqlParamsType = "i";
							
								$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
								$rowExtReq = $result->findOne();
							}
							echo "<div id='add_ext_req_form' style='padding-top: 10px;padding-bottom: 10px;";
								if ($ext_req_id ==0)
									echo 'display: none;';
								
								echo "'>";
								echo "<b><u>";
								if ($ext_req_id ==0)
									echo "Add External Requirement";
								else
									echo "Edit External Requirement";
								echo "</u></b><br>";
								echo "<form name='ext_req_form' id='ext_req_form'>";
								echo "<table class='addProject' cellspacing='0'>";
								if ($ext_req_id != 0) {
									//ext requirement id
									echo "<tr>";
										echo "<th class='row_name' width='150'>External Requirement ID</th>";
										echo "<td class='input_data'>";
											echo $testAreaName."-Ex-". $rowExtReq['subject_ref_id'];
										echo "</td>";
									echo "</tr>";
								
								}
									//Requirement Description
									echo "<tr>";
										echo "<th class='row_name' width='150'>Requirement Description</th>";
										echo "<td class='input_data'>";
											echo "<textarea id='ext_requirement_description' cols='90' rows='3'>";
											if ($ext_req_id != 0)
												echo htmlspecialchars($rowExtReq['requirement_description'], ENT_QUOTES);
											echo "</textarea>";
										echo "</td>";
									echo "</tr>";
									
									//Source
									echo "<tr>";
										echo "<th class='row_name' width='150'>Source</th>";
										echo "<td class='input_data'>";
											echo "<textarea id='ext_source' cols='90' rows='3'>";
											if ($ext_req_id != 0)
												echo htmlspecialchars($rowExtReq['source'],ENT_QUOTES);
											echo "</textarea>";
										echo "</td>";
									echo "</tr>";
									
									//Technical Comment
									echo "<tr>";
										echo "<th class='row_name' width='150'>Technical Comment</th>";
										echo "<td class='input_data'>";
											echo "<textarea id='ext_technical_comment' cols='90' rows='3'>";
											if ($ext_req_id != 0)
												echo htmlspecialchars($rowExtReq['technical_comments'],ENT_QUOTES);
											echo "</textarea>";
										echo "</td>";
									echo "</tr>";
																		
									//Requirement Level
									echo "<tr>";
										echo "<th class='row_name'>Requirement Level</th>";
										//drop down list of req levels
										echo "<td class='input_data'><select id='ext_req_lvl'>";
		
										//get req levels from db
										$_sql = "
											SELECT * 
											FROM " . $rms_req_level_table . "
											ORDER BY req_level_id";
									
										$result = $DB_SECURE->query($_sql);
										$rows = $result->findAll();
									
										foreach ($rows as $row2) {
											echo "<option value='" . $row2['req_level_id'] . "'";
											if ($ext_req_id != 0 && $rowExtReq['req_level'] == $row2['req_level_id']) {
												echo " selected='selected'";
											}
											echo ">" . $row2['display_name'] . " - (" . $row2['description'] . ")</option>";
										}
										echo "</select></td>";									
									echo "</tr>";
									
									//Owner
									echo "<tr>";
										echo "<th class='row_name' width='150'>Owner</th>";
										echo "<td class='input_data'>";
											echo "<input id='ext_owner' type='text' size='100' value='";
												if ($ext_req_id != 0) 
													echo htmlspecialchars($rowExtReq['owner'],ENT_QUOTES);
											echo "'>";
										echo "</td>";
									echo "</tr>";
									
									//version
									if ($ext_req_id != 0) {
										echo "<tr>";
											echo "<th class='row_name' width='150'>Version</th>";
											echo "<td class='input_data'>";
												echo $rowExtReq['version'];
											echo "</td>";
										echo "</tr>";
									}
									
									//Last modified
									if ($ext_req_id != 0) {
										echo "<tr>";
											echo "<th class='row_name' width='150'>Last Modified</th>";
											echo "<td class='input_data'>";
												echo $rowExtReq['last_modified'];
											echo "</td>";
										echo "</tr>";
									}
									
									//Modified By
									if ($ext_req_id != 0) {
										echo "<tr>";
											echo "<th class='row_name' width='150'>Modified By</th>";
											echo "<td class='input_data'>";
												echo $rowExtReq['modifier_name'];
											echo "</td>";
										echo "</tr>";
									}
									
									//Used in ver
									if ($ext_req_id != 0) {
									echo "<tr>";
											echo "<th class='row_name' width='150'>Used in Version</th>";
											echo "<td class='input_data'>";													
														//get version used on req that uses this diagram id
														$inVer = '';
														$_sql = "
															SELECT version 
															FROM " . $rms_req_table . "
															WHERE external_requirement LIKE ?";
													
														$sqlParams = ['%::' . $rowExtReq['ext_id'] . '::%'];
														$sqlParamsType = "s";
													
														$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
														$rows = $result->findAll();
													
														if (count($rows) > 0) {
															foreach ($rows as $rowIn) {
																$inVer .= $rowIn['version'];
															}
													
															$_sql = "
																SELECT ver_id, display_name 
																FROM " . $rms_version_table . " AS ver
																WHERE ? LIKE CONCAT('%,', ver_id, ',%')";
													
															$sqlParams = [$inVer];
															$sqlParamsType = "s";
													
															$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
															$rows = $result->findAll();
													
															if (count($rows) > 0) {
																$inVer = '';
																foreach ($rows as $rowIn) {
																	$inVer .= $rowIn['display_name'] . ", ";
																}
																echo substr($inVer, 0, -2);
															} else {
																echo "N/A";
															}
														}
														else
															echo "N/A";
											echo "</td>";
										echo "</tr>";
									}
									
									//buttons
									echo "<tr>";
										echo "<td class='odd' colspan='4'>";	
											if ($ext_req_id != 0) {
												//Cancel button
												echo "<div id='cancelExtReqUpdate_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Cancel'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";
												
												//update requirement button
												echo "<div id='updateExtReq_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Update Requirement'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";			
											}
											else {
												//cancel form button
												echo "<div id='cancelExtReq_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Cancel'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";
												
												//add button
												echo "<div id='addExtReq_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Create External Requirement'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";
											}
											
											if ($ext_req_id != 0) {
												$sqlSELECT = "
													SELECT 
														ext.*, 
														user.display_name AS modifier_name 
													FROM " . $rms_external_requirement_table . " AS ext
													LEFT JOIN " . $user_table . " AS user 
														ON user.user_id = ext.modified_by
													WHERE ext.subject_ref_id = ?
													AND ext.subject_id = ?
													AND ext.ext_id <> ?
													ORDER BY version DESC";
											
												$sqlParams = [
													(int)$rowExtReq['subject_ref_id'],
													(int)$rowExtReq['subject_id'],
													(int)$rowExtReq['ext_id']
												];
												$sqlParamsType = "iii";
											
												$resultPrevVer = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
												$rowsPrevVer = $resultPrevVer->findAll();
												$count = $resultPrevVer->getAffectedRows();
												if ($count > 0) { 
													echo "<div id='ext_req_form_showPrev_btn' style='float: left;padding-top: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;'>[+ Show Previous Versions]</div>";
													echo "<div id='ext_req_form_hidePrev_btn' style='float: left;padding-top: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;display: none;'>[- Hide Previous Versions]</div>";
												}
											}
										echo "</td>";
									echo "</tr>";
									
									//Previous versions
									if ($ext_req_id != 0) {
										
										if ($count > 0) {
											echo "<tr id='ext_req_edit_prev_row' style='display: none;'>";
												echo "<th class='row_name' width='150' style='background-color: #EDF9E1;vertical-align: top; padding-top: 10px;'>Previous Versions</th>";
												echo "<td class='input_data'>";
													foreach ($rowsPrevVer as $rowPrevVer) {
														echo "<div style='padding-top: 20px;padding-bottom: 10px;'>";
															echo "<span class='separator' style='padding-left: 10px;'>Version</span> ". $rowPrevVer['version'];
															echo "<span class='separator' style='padding-left: 10px;'>Last Modified:</span> ". $rowPrevVer['last_modified'];
															/*
															if ($rowPrevVer['modifier_name'] == '')
																$modifierName = "N/A";
															else
																$modifierName = $rowPrevVer['modifier_name'];
															echo "<span class='separator' style='padding-left: 50px;'>Modified By:</span> ". $modifierName;
															*/
														echo "</div>";
														echo "<div style='padding-bottom: 10px;'>";
														echo "<span class='separator' style='padding-left: 10px;'>Used in Version</span> ";
														
														
														//get version used on req that uses this diagram id
														$inVer = '';
														$sqlSELECT2 = "
															SELECT version 
															FROM " . $rms_req_table . "
															WHERE external_requirement LIKE ?";
													
														$sqlParams = ['%::' . $rowPrevVer['ext_id'] . '::%'];
														$sqlParamsType = "s";
													
														$resultIn = $DB_SECURE->query($sqlSELECT2, $sqlParams, $sqlParamsType);
														$count = $resultIn->getAffectedRows();
													
														if ($count > 0) {
															$rows = $resultIn->findAll();
															foreach ($rows as $rowIn) {
																$inVer = $inVer . $rowIn['version'];
															}
													
															$sqlSELECT = "
																SELECT ver_id, display_name 
																FROM " . $rms_version_table . " AS ver
																WHERE ? LIKE CONCAT('%,', ver_id, ',%')";
													
															$sqlParams = [$inVer];
															$sqlParamsType = "s";
													
															$resultIn = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
															$count = $resultIn->getAffectedRows();
													
															if ($count > 0) {
																$inVer = '';
																$rows = $resultIn->findAll();
																foreach ($rows as $rowIn) {
																	$inVer = $inVer . $rowIn['display_name'] . ", ";
																}
																echo substr($inVer, 0, -2);
															} else {
																echo "N/A";
															}
														}
														else
															echo "N/A";
														
														
														
														echo "</div>";
														echo "<div style='padding-bottom: 20px;'>";
															echo "<div style='padding-left: 10px; width: 750px;padding-bottom: 10px;'><span class='separator'>Requirement Description ";
															//compare with current version
															if (!$startNewRow AND $rowExtReq['requirement_description'] != $rowPrevVer['requirement_description'])
																echo "<span style='color: red;'>&lowast;</span> ";
															echo "</span> ";
															if ($rowPrevVer['requirement_description']=='')
																echo "N/A";
															else
																echo $rowPrevVer['requirement_description'];
															echo "</div>";
															echo "<div style='padding-left: 10px; width: 750px;;padding-bottom: 10px;'><span class='separator' >Source ";
															//compare with current version
															if (!$startNewRow AND $rowExtReq['source'] != $rowPrevVer['source'])
																echo "<span style='color: red;'>&lowast;</span> ";
															echo "</span> ";
															if ($rowPrevVer['source'] =='' )
																echo "N/A";
															else
																echo $rowPrevVer['source'];
															echo "</div>";
															echo "<div style='padding-left: 10px; width: 750px;;padding-bottom: 10px;'><span class='separator'>Technical Comment ";
															//compare with current version
															if (!$startNewRow AND $rowExtReq['technical_comments'] != $rowPrevVer['technical_comments'])
																echo "<span style='color: red;'>&lowast;</span> ";
															echo "</span> ";
															if ($rowPrevVer['technical_comments']=='')
																echo "N/A";
															else
																echo $rowPrevVer['technical_comments'];
															echo "</div>";
															echo "<div style='padding-left: 10px; width: 750px;;padding-bottom: 10px;'><span class='separator' >Requirement Level ";
															//compare with current version
															if (!$startNewRow AND $rowExtReq['req_level'] != $rowPrevVer['req_level'])
																echo "<span style='color: red;'>&lowast;</span> ";
															echo "</span> ";
															$sqlSELECT = "
																SELECT display_name, description 
																FROM " . $rms_req_level_table . "
																WHERE req_level_id = ?";
														
															$sqlParams = [(int)$rowPrevVer['req_level']];
															$sqlParamsType = "i";
														
															$resultReqLvl = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
															$rowReqLvl = $resultReqLvl->findOne();
															
															echo $rowReqLvl['display_name']." - (".$rowReqLvl['description'] .")";															
															echo "</div>";
															echo "<div style='padding-left: 10px; width: 750px;;'><span class='separator' >Owner ";
															//compare with current version
															if (!$startNewRow AND $rowExtReq['owner'] != $rowPrevVer['owner'])
																echo "<span style='color: red;'>&lowast;</span> ";
															echo "</span> ";
															if ($rowPrevVer['owner'] =='' )
																echo "N/A";
															else
																echo $rowPrevVer['owner'];
															echo "</div>";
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
			echo "<table id='ext_req_list' class='projectInfo' cellspacing='0' style='";
			//if ($ext_req_id == 0)
			//	echo "display: none;";
			echo "'>";
					//header row
					echo "<thead>";
					echo "<tr class='col_name' >";
						echo "<th class='center_l' rowspan='2'>&nbsp;</th>";
						echo "<th width='80' style='text-align: center;vertical-align: top;'>Ext ID</th>";
							echo "<th style='text-align: center;vertical-align: top;'>Requirement Description</th>";
							//echo "<th width='150' style='text-align: center;vertical-align: top;'>Source</th>";
							//echo "<th width='150' style='text-align: center;vertical-align: top;'>Technical Comment</th>";
							echo "<th width='30' style='text-align: center;vertical-align: top;'>Req Lvl</th>";
							echo "<th width='60' style='text-align: center;vertical-align: top;'>Covered in Version</th>";
							echo "<th width='60' ></th>"; //button holder
							echo "<th class='center_r' rowspan='2'>&nbsp;</th>";
					echo "</tr>";
					echo "</thead>";
					
					//requirements
					$sqlSELECT = "
						SELECT 
							ext.*, 
							lvl.display_name AS reqLvl, 
							user.display_name AS modifier_name 
						FROM " . $rms_external_requirement_table . " AS ext
						LEFT JOIN " . $rms_req_level_table . " AS lvl 
							ON lvl.req_level_id = ext.req_level
						LEFT JOIN " . $user_table . " AS user 
							ON ext.modified_by = user.user_id
						WHERE subject_id = ?
						ORDER BY subject_ref_id, version DESC";
				
					$sqlParams = [(int)$_POST['tcg_subject']];
					$sqlParamsType = "i";
				
					$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
					$rows = $result2->findAll();

					$prevSubRefID = '';
					$prevExtID = '';
					foreach ($rows as $row2) {
						$newSubRefID = $row2['subject_ref_id'];
						$startNewRow = false;
						if ($newSubRefID != $prevSubRefID) { 
							$startNewRow = true;
						}
						//first row
						echo "<tr";
						if (!$startNewRow)
							echo " class='ext_subRefID-". $prevExtID ."' style='display: none;'";
						echo ">";
							echo "<td id='extRowStart-". $row2['ext_id'] ."' class='center_l req_id' style='border-right: 0; border-left: 1px solid #ccc;";
							if (!$startNewRow)
								echo " background-color: #EDF9E1;' rowspan='2";
							echo "'>&nbsp;</td>";
							echo "<td id='extRowSubRefID-". $row2['ext_id' ] ."' class='even req_id'";
							if (!$startNewRow)
								echo " rowspan='2' style='background-color: #EDF9E1;'";
							echo ">";
							if ($startNewRow)
								echo $testAreaName."-Ex-". $row2['subject_ref_id'];
							else
								echo "Ver.". $row2['version'];
							echo "</td>";
							echo "<td class='even req' style='padding: 5px;'><div style='padding: 5px;word-wrap: break-word;white-space: normal;width: 700px;'>";
							//compare with current version
							if (!$startNewRow AND $rowLatestExt['requirement_description'] != $row2['requirement_description'])
								echo "<span style='color: red;'>&lowast;</span> ";
							echo $row2['requirement_description'] ."</div></td>";
							echo "<td class='even req' style='text-align: center;'>";
							//compare with current version
							if (!$startNewRow AND $rowLatestExt['reqLvl'] != $row2['reqLvl'])
								echo "<span style='color: red;'>*</span> ";
							echo $row2['reqLvl'] ."</td>";
							
							if ($startNewRow) {
								//covered in version
								
								echo "<td class='even req' style='text-align: center;'>";
								$sqlSELECT = "
									SELECT DISTINCT ver.display_name, ver.ver_id 
									FROM " . $rms_req_table . " AS req
									LEFT JOIN " . $rms_version_table . " AS ver 
										ON req.version LIKE CONCAT('%,', ver.ver_id, ',%')
									WHERE req.external_requirement LIKE ?";

								$sqlParams = ['%::' . $row2['ext_id'] . '::%'];
								$sqlParamsType = "s";

								$sqlSELECT2 = "
									SELECT ext_id
									FROM " . $rms_external_requirement_table . "
									WHERE subject_ref_id = ? 
									AND subject_id = ? 
									AND ext_id <> ?";

								$sqlParams2 = [
									(int)$row2['subject_ref_id'],
									(int)$row2['subject_id'],
									(int)$row2['ext_id']
								];
								$sqlParamsType2 = "iii";

								$resultID = $DB_SECURE->query($sqlSELECT2, $sqlParams2, $sqlParamsType2);
								$count = $resultID->getAffectedRows();

								if ($count > 0) {
									$rowsID = $resultID->findAll();
									foreach ($rowsID as $rowID) {
										$sqlSELECT .= " OR req.external_requirement LIKE ?";
										$sqlParams[] = '%::' . $rowID['ext_id'] . '::%';
										$sqlParamsType .= "s";
									}
								}

								$sqlSELECT .= " ORDER BY ver.ver_id";

								$result3 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
								$inVer = '';

								$rows3 = $result3->findAll();
								foreach ($rows3 as $row3) {
									if ($row3['display_name'] != '') {
										$inVer = $inVer . $row3['display_name'] . ", ";
									}
								}						
								echo substr($inVer,0,-2);
								echo "</td>";
								echo "<td class='even'>";
									echo "<div id='viewExtReqDetail-". $row2['ext_id'] ."' style='padding-left: 15px;cursor: pointer;float: left;'>[+]</div>";
									echo "<div id='hideExtReqDetail-". $row2['ext_id'] ."' style='padding-left: 15px;cursor: pointer;display: none;float: left;'>[-]</div>";
									echo "<div style='float: right;'>";
									echo "<input type='checkbox' name='selected_ext_req' value='". $row2['ext_id'] ."'";
									if (strpos($editReq_ExtReq,"::".$row2['ext_id']."::") !== false) {
										$display_ext_req_list = $display_ext_req_list. $testAreaName ."-Ex-".$row2['subject_ref_id'] ." (Ver.". $row2['version'] ."), ";
										echo " checked='checked'";
									}
									echo ">";
									echo "</div>";
								echo "</td>";
							}
							else
								echo "<td class='even' colspan='2'></td>";
							
							echo "<td class='center_r'>&nbsp;</td>";
						echo "</tr>";
						//hidden details row
						
						echo "<tr id='ext_req_details-" . $row2['ext_id'] ."' style='display: none;'";
						if (!$startNewRow)
							echo " class='ext_subRefID-". $prevExtID ."'";
						echo ">";
						echo "<td class='even";
						if ($startNewRow)
							echo " req'";
						echo " style='padding-left: 5px;' ";
						if ($startNewRow)
							echo "colspan='3'>";
						else
							echo "colspan='4'>";
						echo "<div>";
							echo "<div style='padding-top: 10px;padding-bottom: 10px;'>";
								echo "<span class='separator' style='padding-left: 10px;'>Version</span> <div id='ext_req_ver-". $row2['ext_id'] ."' style='display: inline;'>". $row2['version'] ."</div>";
								echo "<span class='separator' style='padding-left: 50px;'>Last Modified:</span> ". $row2['last_modified'];
								if ($row2['modifier_name'] == '')
									$modifierName = "N/A";
								else
									$modifierName = $row2['modifier_name'];
								//echo "<span class='separator' style='padding-left: 50px;'>Modified By:</span> ". $modifierName;
							echo "</div>";
							echo "<div style='padding-bottom: 10px;'>";
								echo "<div style='padding-left: 10px; width: 100%;padding-bottom: 10px;'><span class='separator'>Technical Comment ";
								//compare with current version
								if (!$startNewRow AND $rowLatestExt['technical_comments'] != $row2['technical_comments'])
									echo "<span style='color: red;'>&lowast;</span> ";
								echo "</span> ";
								if ($row2['technical_comments']=='')
									echo "N/A";
								else
									echo $row2['technical_comments'];
								echo "</div>";
								echo "<div style='padding-left: 10px; width: 100%;padding-bottom: 10px;'><span class='separator' >Source ";
								//compare with current version
								if (!$startNewRow AND $rowLatestExt['source'] != $row2['source'])
									echo "<span style='color: red;'>&lowast;</span> ";
								echo "</span> ";
								if ($row2['source'] =='' )
									echo "N/A";
								else
									echo $row2['source'];
								echo "</div>";
								echo "<div style='padding-left: 10px; width: 100%;'><span class='separator' >Owner ";
								//compare with current version
								if (!$startNewRow AND $rowLatestExt['owner'] != $row2['owner'])
									echo "<span style='color: red;'>&lowast;</span> ";
								echo "</span> ";
								if ($row2['owner'] =='' )
									echo "N/A";
								else
									echo $row2['owner'];
								echo "</div>";
							echo "</div>";
							
							echo "<div style='padding-bottom: 10px;'>";
								echo "<span class='separator' style='padding-left: 10px;'>Used in Version</span> ";
								
								
								//get version used on req that uses this diagram id
								$inVer = '';
								$sqlSELECT2 = "
									SELECT version 
									FROM " . $rms_req_table . "
									WHERE external_requirement LIKE ?";
							
								$sqlParams2 = ['%::' . $row2['ext_id'] . '::%'];
								$sqlParamsType2 = "s";
							
								$resultIn = $DB_SECURE->query($sqlSELECT2, $sqlParams2, $sqlParamsType2);
								$count = $resultIn->getAffectedRows();
							
								if ($count > 0) {
									$rowsIn = $resultIn->findAll();
									foreach ($rowsIn as $rowIn) {
										$inVer = $inVer . $rowIn['version'];
									}
							
									$sqlSELECT = "
										SELECT ver_id, display_name 
										FROM " . $rms_version_table . " AS ver
										WHERE ? LIKE CONCAT('%,', ver_id, ',%')";
							
									$sqlParams = [$inVer];
									$sqlParamsType = "s";
							
									$resultIn = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
									$count = $resultIn->getAffectedRows();
							
									if ($count > 0) {
										$inVer = '';
										$rowsIn = $resultIn->findAll();
										foreach ($rowsIn as $rowIn) {
											$inVer = $inVer . $rowIn['display_name'] . ", ";
										}
										echo substr($inVer, 0, -2);
									} else {
										echo "N/A";
									}
								}
								else
									echo "N/A";
								
								
								
							echo "</div>";
							//check if there are previous versions
							if ($startNewRow) {
								$sqlSELECT = "
									SELECT version 
									FROM " . $rms_external_requirement_table . "
									WHERE subject_ref_id = ? 
									AND subject_id = ? 
									AND ext_id <> ?";
							
								$sqlParams = [
									(int)$row2['subject_ref_id'],
									(int)$row2['subject_id'],
									(int)$row2['ext_id']
								];
								$sqlParamsType = "iii";
							
								$resultPrev = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
								$count = $resultPrev->getAffectedRows();
								if ($count > 0) {
									echo "<div id='ext_req_list_showPrev_btn-". $row2['ext_id'] ."' style='float: left;padding-bottom: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;'>[+ Show Previous Versions]</div>";
									echo "<div id='ext_req_list_hidePrev_btn-". $row2['ext_id'] ."' style='float: left;padding-bottom: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;display: none;'>[- Hide Previous Versions]</div>";
								}
							}
							echo "<div class='clear'></div>";
						echo "</div>";
						echo "</td>";
						if ($startNewRow) {
							echo "<td class='even'>";
								echo "<div id='editExtReqDetail-". $row2['ext_id'] ."' style='cursor: pointer;padding-left: 15px;'>";
									echo "<img width='20' height='20' border='0' alt='Edit Requirement' src='images/edit_icon.png'>";
								echo "</div>";
							echo "</td>";
							
							$prevSubRefID = $row2['subject_ref_id'];
							$prevExtID = $row2['ext_id'];
							$rowLatestExt = $row2;
						}
						echo "<td class='center_r'>&nbsp;</td>";
						echo "</tr>";
						
						
					}
			echo "</table><br>";
			echo "</div>";
			
			
			//technical requirements table
			echo "<div id='req_list_wrapper' ";
			if ($latestDiagramID != 0 OR $ext_req_id != 0)
				echo " style='display: none;'";
			echo ">";
			echo "<div id='req_marker'></div>";
			echo "<table class='projectInfo noTop' cellspacing=0>";
					echo "<thead>";
						echo "<tr>";
							echo "<th class='center_l'>&nbsp;</th>";
							//get version name
							$sqlSELECT = "
								SELECT display_name 
								FROM " . $rms_version_table . "
								WHERE ver_id = ?";
						
							$sqlParams = [(int)$_POST['ver_id']];
							$sqlParamsType = "i";
						
							$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
							$rowTemp = $resultTemp->findOne();
							$ver_name = $rowTemp['display_name'];
							
							echo "<th class='project_name' colspan='3'><div style='float: left;padding-top: 7px;'>". $testAreaName ." - Technical Requirements (". $ver_name .")</div>";
							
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
							echo "<th width='60' rowspan='2' style='text-align: center;vertical-align: top;'>Spec ID</th>";
							echo "<th rowspan='2' style='text-align: center;vertical-align: top;'>Specification</th>";
							echo "<th width='30' rowspan='2' style='text-align: center;vertical-align: top;'>Req Lvl</th>";
							echo "<th width='90' colspan='3'style='text-align: center;vertical-align: top;border: 0;'>Device Category</th>";
							//echo "<th width='30' rowspan='2' style='text-align: center;vertical-align: top;'>Core</th>";
							//echo "<th width='100' rowspan='2' style='text-align: center;vertical-align: top;'>Multi-Brand option</th>";
							echo "<th width='60' rowspan='2' style='text-align: center;vertical-align: top;'>Inscope Brands</th>";
							echo "<th width='60' colspan='2' style='text-align: center;vertical-align: top;border: 0;'>Exclude From</th>";
							//echo "<th width='70' rowspan='2' style='text-align: center;vertical-align: top;'>Included In Version</th>";
							echo "<th width='60' rowspan='2'></th>"; //button holder
							echo "<th class='center_r' rowspan='2'>&nbsp;</th>";
						echo "</tr>";
							
						echo "<tr class='col_name'>";
							//display device category type
							$sqlSELECT = "
								SELECT display_name 
								FROM " . $category_table . "
								ORDER BY device_category_id";
						
							$result = $DB_SECURE->query($sqlSELECT);
							$rows = $result->findAll();
						
							foreach ($rows as $row) {
								echo "<th style='width: 20px;text-align: center;'>" . substr($row['display_name'], 0, 1) . "</th>";
							}
							
							/*
							//display brands
							$sqlSELECT = "SELECT display_name FROM ". $brand_table;
							$sqlSELECT = $sqlSELECT. " ORDER BY brand_id";
							$result = mysql_query($sqlSELECT);
							while($row = mysql_fetch_array($result)){
								echo "<th style='width: 20px;text-align: center;'>". substr($row['display_name'],0,1) ."</th>";
							}
							*/
							
							//inclues in CM/spec
							echo "<th style='width: 30px;text-align: center;'>CM</th>";
							echo "<th style='width: 30px;text-align: center;'>Spec</th>";
						echo "</tr>";
					echo "</thead>";
															
					//get all requirements including headers
					get_subject_req_n_header($_POST['tcg_subject'],$testAreaName,0,"",1,0);
					
					//get all references
					get_subject_req_n_header($_POST['tcg_subject'],$testAreaName,0,"",1,-1);
					
					echo "<tr>";
						echo "<td class='center_b_l'>&nbsp;</td>";
							
						echo "<td class='odd' colspan='10'>";
							//back to subject list button
							echo "<div id='development-". (int)$_POST['ver_id'] ."' style='float: left;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Back To Subject List'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
							
							/*
							//Move selected requiremnts to specific section header
							//drop down menu
							echo "<div style='float: right;padding-top: 5px;padding-left: 5px;'>";
								echo "<select id='move_to_header_option'>";
									//get all headers as drop down list option
									echo "<option value='0'>--Root--</option>";
									get_subject_req_n_header($_POST['tcg_subject'],$testAreaName,0,"",2,0);
								echo "</select>";
							echo "</div>";
						
							//move button
							echo "<div id='change_to_section' style='float: right;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Move selected requirements to'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
							*/
						echo "</td>";
						
						echo "<td class='center_b_r'>&nbsp;</td>";
					echo "</tr>";
				echo "</table>";
			echo "</div>";
		
		?>
		</div>
	</div>
</div>
