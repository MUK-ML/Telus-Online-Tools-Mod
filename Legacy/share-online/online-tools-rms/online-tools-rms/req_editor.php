<?php
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);
include("configuration.php"); 
require_once("database/database.php");
require_once("validator.php");

//start session
Start_Session();

//check if session is active
CheckSession();

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

#generate new CSRF token
create_csrf_token();

//Validation Projects->Projects Info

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
			echo "<table class='projectInfo' cellspacing=0>";
				echo "<thead>";
					echo "<tr>";
						echo "<th class='center_l'>&nbsp;</th>";
						echo "<th class='project_name' colspan='6'>";
						
						//add new subject button
							echo "<div id='show_new_subject_form' class='project_control' style='float: right;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Add New Subject' >";;										
									echo "</span>";
								echo "</span>";
							echo "</div>";
						
						echo "</th>";
						echo "<th class='center_r'>&nbsp;</th>";
					echo "</tr>";
					echo "<tr class='fixed data'>";
						echo "<td class='center_l'>&nbsp;</td>";
						echo "<td class='even' colspan='6' style='text-align: left;'>";
							//add new subject form
							echo "<div id='add_subject_form' style='padding-top: 10px;padding-bottom: 10px;display: none;'";

							echo "'>";
								echo "<b><u>";
								
									echo " Add New Subject";

								echo "</u></b><br>";
								echo "<form name='subject_form' id='subject_form'>";
								echo "<table class='addProject' cellspacing='0'>";
															
									//Subject Name
									echo "<tr>";
										echo "<th class='row_name' width='150'>Subject Acronym</th>";
										echo "<td class='input_data'><input id='subject_name' type='text' size='30' maxlength='50' >";
										echo "</td>";
									echo "</tr>";
									
									//Subject Full Name
									echo "<tr>";
										echo "<th class='row_name' width='150'>Subject Full Name</th>";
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
												echo "<div id='createSubject_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Create Subject'>";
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
						echo "<th width='100'>Subject</th>";
						echo "<th width='150' style='text-align: center;' ># of Technical Requirements</th>";		
						echo "<th width='150' style='text-align: center;' ># of External Requirements</th>";	
						echo "<th width='150' style='text-align: center;' ># of Visual Aids</th>";	
						echo "<th width='150' style='text-align: center;' ># of References</th>";						
						echo "<th ></th>";
						echo "<th class='center_r'>&nbsp;</th>";
					echo "</tr>";
				echo "</thead>";
			//SELECT all subjects and get total requirement counts for each
			$sqlSELECT = "
				SELECT DISTINCT 
					MIN(req.subject_ref_id) AS subject_ref_id,  -- or MAX()
					COUNT(req.subject_id) AS totalReq, 
					sub.subject_id, 
					sub.display_name
				FROM " . $rms_subject_table . " AS sub
				LEFT JOIN " . $rms_req_table . " AS req 
					ON sub.subject_id = req.subject_id
				GROUP BY sub.subject_id, sub.display_name
				ORDER BY sub.display_name";

			$result = $DB_SECURE->query($sqlSELECT);
			$count = $result->getAffectedRows();
			$rows = $result->findAll();
			if ($count < 1 ) {
				echo "<tr><td class='center_l'>&nbsp;</td>";
				echo "<td class='even' colspan='5' style='text-align: center;'>No Requirement versions found.</td>";	
				echo "<td class='center_r'>&nbsp;</td></tr>";
			}
			else {
				$counter = 0;
				foreach($rows as $row){
					$counter = $counter+1;
						echo "<tr >";
							echo "<td class='center_l' >&nbsp;</td>";
								
							//subject name
							echo "<td class='even vtop' >". $row['display_name'] ."</td>";	
							
							//technical req count for this subject
							$sqlSELECT = "
								SELECT DISTINCT subject_ref_id 
								FROM " . $rms_req_table . "
								WHERE subject_id = ? 
								AND header_id > -1";
						
							$sqlParams = [(int)$row['subject_id']];
							$sqlParamsType = "i";
						
							$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
							$count = $result2->getAffectedRows();
							echo "<td class='even vtop' style='text-align: center;' >". $count ."</td>";
							
							//business requirements
							$sqlSELECT = "
								SELECT DISTINCT subject_ref_id 
								FROM " . $rms_external_requirement_table . "
								WHERE subject_id = ?";
						
							$sqlParams = [(int)$row['subject_id']];
							$sqlParamsType = "i";
						
							$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
							$count = $result2->getAffectedRows();				
							echo "<td class='even vtop' style='text-align: center;' >". $count ."</td>";
							
							//diagram requirements
							$sqlSELECT = "
								SELECT DISTINCT subject_ref_id 
								FROM " . $rms_diagram_table . "
								WHERE subject_id = ?";
						
							$sqlParams = [(int)$row['subject_id']];
							$sqlParamsType = "i";
						
							$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
							$count = $result2->getAffectedRows();				
							echo "<td class='even vtop' style='text-align: center;' >". $count ."</td>";
							
							//references
							$sqlSELECT = "
								SELECT DISTINCT subject_ref_id 
								FROM " . $rms_req_table . "
								WHERE subject_id = ? 
								AND header_id = -1";
						
							$sqlParams = [(int)$row['subject_id']];
							$sqlParamsType = "i";
						
							$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
							$count = $result2->getAffectedRows();	
							echo "<td class='even vtop' style='text-align: center;' >". $count ."</td>";
							
							//buttons
							echo "<td class='even vtop' style='padding-top: 2px;'>";								
								//Edit button
								echo "<div id='reqEdit-". $row['subject_id'] ."' class='project_control'>";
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