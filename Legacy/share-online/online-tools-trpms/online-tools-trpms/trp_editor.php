<?php
include("configuration.php"); 
require_once("database/database.php");

//start session
Start_Session();

//check if session is active
CheckSession();

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();
//Validation Projects->Projects Info

#generate new CSRF token
create_csrf_token();

//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

?>
<div id="projectSummary">
	<div id="content-list-wrapper">
		<div id="content-list">
		<table class="status_table" cellspacing="0">
		<tbody>
		<tr>
		<td id="update_status" class="update_status" colspan="3" style="display: none;"></td>
		<input type='hidden' id='token' value='<?php echo $_SESSION['csrf_token'];?>' />
		</tr>
		</tbody>
		</table>
		<?php						
			//tabs
			echo "<ul class='tabrow'>";
				echo "<li class='selected' id='test_areas_tab'>Test Areas</li>";			
				echo "<li id='scope_bundle_tab'>Scope Bundle</li>";
			echo "</ul>";
			echo "<div class='clear'></div>";
			
			//testcase table
			echo "<div id='test_areas_list_wrapper'>";
			echo "<div id='test_areas_marker'></div>";
			echo "<table class='projectInfo' cellspacing=0>";
				echo "<thead>";
					echo "<tr>";
						echo "<th class='center_l'>&nbsp;</th>";
						echo "<th class='project_name' colspan='3'>";
						
						//add new subject button
							echo "<div id='show_new_subject_form' class='project_control' style='float: right;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Add New Test Area' >";;										
									echo "</span>";
								echo "</span>";
							echo "</div>";
						
						echo "</th>";
						echo "<th class='center_r'>&nbsp;</th>";
					echo "</tr>";
					echo "<tr class='fixed data'>";
						echo "<td class='center_l'>&nbsp;</td>";
						echo "<td class='even' colspan='3' style='text-align: left;'>";
							//add new subject form
							echo "<div id='add_subject_form' style='padding-top: 10px;padding-bottom: 10px;display: none;'";

							echo "'>";
								echo "<b><u>";
								
									echo " Add New Test Area";

								echo "</u></b><br>";
								echo "<form name='subject_form' id='subject_form'>";
								echo "<table class='addProject' cellspacing='0'>";
															
									//Subject Name
									echo "<tr>";
										echo "<th class='row_name' width='150'>Test Area Acronym</th>";
										echo "<td class='input_data'><input id='subject_name' type='text' size='30' maxlength='50' >";
										echo "</td>";
									echo "</tr>";
									
									//Subject Full Name
									echo "<tr>";
										echo "<th class='row_name' width='150'>Test Area Full Name</th>";
										echo "<td class='input_data'><input id='subject_full_name' type='text' size='100' maxlength='500' >";
										echo "</td>";
									echo "</tr>";
									
									//buttons
									echo "<tr>";
										echo "<td class='odd' colspan='4'>";
												//cancel form button
												echo "<div id='cancelSubject_Btn' style='float: right;'>";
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
															echo "<input id='createSubject_Btn' class='lsb' type='button' value='Create Test Area'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";
										echo "</td>";
									echo "</tr>";
								echo "</table>";
								echo "</form>";
								echo "<br>";
							echo "</div>";
						echo "</td>";
						echo "<td class='center_r'>&nbsp;</td>";
					echo "</tr>";
					echo "<tr class='col_name'>";
						echo "<th class='center_l'>&nbsp;</th>";
						echo "<th width='100'>Test Areas</th>";
						echo "<th width='150' style='text-align: center;' ># of Test Cases</th>";						
						echo "<th ></th>";
						echo "<th class='center_r'>&nbsp;</th>";
					echo "</tr>";
				echo "</thead>";
				
			//get all subjects into array first
			$sqlSELECT = "
				SELECT *
				FROM trpms_subjects
				ORDER BY display_name";

			$result = $DB_SECURE->query($sqlSELECT);
			$rows = $result->findAll();

			$_all_subjects = array();
			foreach($rows as $row){
				$_all_subjects[$row['tcg_subject_id']] = $row;
				$_all_subjects[$row['tcg_subject_id']]['tc_count'] = 0;
			}
				
			//get total requirement counts for all subject areas
			#****(we do this in 2 shots because using RIGHT JOIN takes much longer.  we use this method to cover subject areas with 0 TC count)
			$sqlSELECT = "
				SELECT
					ttc.tcg_subject,
					COUNT(DISTINCT ttc.subject_ref_id) AS tc_count, 
					sub.display_name, 
					sub.tcg_subject_id
				FROM {$trpms_test_case_table} AS ttc
				LEFT JOIN {$trpms_subject_table} AS sub ON sub.tcg_subject_id = ttc.tcg_subject
				GROUP BY ttc.tcg_subject, sub.display_name, sub.tcg_subject_id
				ORDER BY sub.display_name";

			$result = $DB_SECURE->query($sqlSELECT);
			$rows = $result->findAll();

			foreach($rows as $row){
				$_all_subjects[$row['tcg_subject_id']]['tc_count'] = $row['tc_count'];
			}
		
			//$result = mysql_query($sqlSELECT);
			//$count = mysql_num_rows($result);
			if (count($_all_subjects) < 1 ) {
				echo "<tr><td class='center_l'>&nbsp;</td>";
				echo "<td class='even' colspan='5' style='text-align: center;'>No TRP versions found.</td>";	
				echo "<td class='center_r'>&nbsp;</td></tr>";
			}
			else {
				//while($row = mysql_fetch_array($result)){
				$counter = 0;
				foreach($_all_subjects AS $_sub_id => $row) {
					//get total Test case count
					$counter = $counter+1;
						echo "<tr >";
							echo "<td class='center_l' >&nbsp;</td>";
								
							//subject name
							echo "<td class='even vtop' >". htmlspecialchars($row['display_name'], ENT_QUOTES, 'UTF-8') ."</td>";	
							
							//test case count for this subject
							echo "<td class='even vtop' style='text-align: center;' >". $row['tc_count'] ."</td>";
							
							//buttons
							echo "<td class='even vtop' style='padding-top: 2px;'>";								
								//Edit button
								echo "<div id='trpEdit-". $row['tcg_subject_id'] ."' class='project_control'>";
									echo "<span class='ds' style=''>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Edit' >";;										
										echo "</span>";
									echo "</span>";
								echo "</div>";
						
							echo "</td>";
								
							echo "<td class='center_r' >&nbsp;</td>";
						echo "</tr>";

				}
			}
			echo "</table>";
			echo "</div>";
			
			//scope bundle table
			echo "<div id='scope_bundle_list_wrapper' style='display: none;'>";
			echo "<div id='scope_bundle_marker'></div>";
			echo "<table class='projectInfo noTop' cellspacing=0 style='width: 100%;'>";
			echo "<thead>";
					echo "<tr>";
						echo "<th class='center_l'>&nbsp;</th>";
						echo "<th class='project_name' colspan='3'>";
						
						//add new scope bundle button
							echo "<div id='show_new_scope_bundle_form' class='project_control' style='float: right;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Add New Scope Bundle' >";
									echo "</span>";
								echo "</span>";
							echo "</div>";
						echo "</th>";
						echo "<th class='center_r'>&nbsp;</th>";
					echo "</tr>";
					echo "<tr class='fixed data'>";
						echo "<td class='center_l'>&nbsp;</td>";
						echo "<td class='even' colspan='3' style='text-align: left;'>";
							//add new scope bundle form
							echo "<div id='add_scope_bundle_form' style='padding-top: 10px;padding-bottom: 10px;display: none;'";
							echo "'>";
								echo "<b><u>";
								
									echo " Add New Scope Bundle";

								echo "</u></b><br>";
								echo "<form name='scope_bundle_form' id='scope_bundle_form'>";
								echo "<table class='addProject' cellspacing='0'>";
															
									//Scope Bundle Name
									echo "<tr>";
										echo "<th class='row_name' width='150'>Acronym</th>";
										echo "<td class='input_data'><input id='scope_bundle_name' type='text' size='30' maxlength='50' >";
										echo "</td>";
									echo "</tr>";
									
									//Scope Bundle Full Name
									echo "<tr>";
										echo "<th class='row_name' width='150'>Full Name</th>";
										echo "<td class='input_data'><input id='scope_bundle_full_name' type='text' size='100' maxlength='500' >";
										echo "</td>";
									echo "</tr>";
									
									//buttons
									echo "<tr>";
										echo "<td class='odd' colspan='4'>";
												//cancel form button
												echo "<div id='cancelScopeBundle_Btn' style='float: right;'>";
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
															echo "<input id='createScopeBundle_Btn' class='lsb' type='button' value='Create Scope Bundle'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";
										echo "</td>";
									echo "</tr>";
								echo "</table>";
								echo "</form>";
								echo "<br>";
							echo "</div>";
						echo "</td>";
						echo "<td class='center_r'>&nbsp;</td>";
					echo "</tr>";
					echo "<tr class='col_name'>";
						echo "<th class='center_l'>&nbsp;</th>";
						echo "<th width='100'>Scope Bundles</th>";
						echo "<th width='150' style='text-align: center;' ># of Test Cases</th>";						
						echo "<th ></th>";
						echo "<th class='center_r'>&nbsp;</th>";
					echo "</tr>";
				echo "</thead>";
				
				#get all bundles
				
				
				//SELECT all scope bundle and get total test case counts for each bundle on latest version
				$sqlSELECT = "
					SELECT
						sb.scope_bundle_id,
						sb.display_name,
						sb.Description,
						sbv.test_cases
					FROM
						trpms_scope_bundle AS sb
						LEFT JOIN trpms_scope_bundle_versions AS sbv
							ON sbv.scope_bundle_id = sb.scope_bundle_id
							AND sbv.ver_id IN (
								SELECT MAX(ver_id) AS max_ver_id
								FROM trpms_versions
							)";

				$result = $DB_SECURE->query($sqlSELECT);
				$count = $result->getAffectedRows();
				$rows = $result->findAll();
				
				if ($count < 1 ) {
					echo "<tr><td class='center_l'>&nbsp;</td>";
					echo "<td class='even' colspan='3' style='text-align: center;'>No Scope Bundles found.</td>";	
					echo "<td class='center_r'>&nbsp;</td></tr>";
				}
				else {
					#we decode the test_cases that are in json_format
					foreach($rows as $row){
						$_test_cases_arr = array();
						//extract test_cases in json format
						if (!is_null($row['test_cases'])) {
							$_test_cases_arr = json_decode($row['test_cases'],true);
						}
						
						$_tc_count = 0;
						
						#do we have test cases?
						if (is_array($_test_cases_arr)) {	
							foreach($_test_cases_arr AS $_subject => $_sub_testcases) {
								$_tc_count += count(explode(',',$_sub_testcases));
							}
						}
						
						//display scope bundle name and test case count
						echo "<tr >";
							echo "<td class='center_l' >&nbsp;</td>";
								
							//scope bundle name
							echo "<td class='even vtop' >". htmlspecialchars($row['display_name'], ENT_QUOTES, 'UTF-8') ."</td>";	
							
							//test case count for this scope bundle
							echo "<td class='even vtop' style='text-align: center;' >". $_tc_count ."</td>";
							
							//buttons
							echo "<td class='even vtop' style='padding-top: 2px;'>";								
								//Edit button
								echo "<div id='scopeBundleEdit-". $row['scope_bundle_id'] ."' class='project_control'>";
									echo "<span class='ds' style=''>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Edit' >";;										
										echo "</span>";
									echo "</span>";
								echo "</div>";
						
							echo "</td>";
								
							echo "<td class='center_r' >&nbsp;</td>";
						echo "</tr>";
					}					
				}
			echo "</table>";
			echo "<br />";
		
		?>
		</div>
	</div>
</div>