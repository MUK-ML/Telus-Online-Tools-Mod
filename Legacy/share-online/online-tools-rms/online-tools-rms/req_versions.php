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

//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

?>
<div id="projectSummary">
	<div id="content-list-wrapper">
		<div id="content-list">
		<?php			
			echo "<table class='projectInfo' cellspacing=0>";
				echo "<thead>";
					echo "<tr>";
						echo "<th class='center_l'>&nbsp;</th>";
						echo "<th class='project_name' colspan='4'>";
						
						//Delta Tool
						echo "<div id='deltaTool_Btn' style='float: left;'>";
							echo "<span class='ds' style=''>";
								echo "<span class='lsbb'>";
									echo "<input class='lsb' type='button' value='Delta Generator'>";
								echo "</span>";
							echo "</span>";
						echo "</div>";
						
						//add new version button
						echo "<div id='addVer_Btn' style='float: right;";
						//check user type - only admin or Device Lead will see this button
						//check admin = 1
						$displayUserArr = array("1","5");
						$display = " display: none;";
						foreach ($displayUserArr as $userType) {
							if ($_SESSION['user_type'] == $userType) {
								$display = "";
								break;
							}
						}
						echo $display. "'>";
							echo "<span class='ds' style=''>";
								echo "<span class='lsbb'>";
									echo "<input class='lsb' type='button' value='Add New Version'>";
								echo "</span>";
							echo "</span>";
						echo "</div>";
						
						echo "</th>";
						echo "<th class='center_r'>&nbsp;</th>";
					echo "</tr>";
					echo "<tr class='col_name'>";
						echo "<th class='center_l'>&nbsp;</th>";
						echo "<th width='100'>Status</th>";
						echo "<th width='150'>Version</th>";
						echo "<th width='300' colspan='2'>Subjects</th>";						
						echo "<th class='center_r'>&nbsp;</th>";
					echo "</tr>";
				echo "</thead>";
			//SELECT vers
			$sqlSELECT = "SELECT * FROM " . $rms_version_table;
			$result = $DB_SECURE->query($sqlSELECT);
			$rows = $result->findAll();

			if (count($rows) < 1) {
				echo "<tr><td class='center_l'>&nbsp;</td>";
				echo "<td class='even' colspan='4' style='text-align: center;'>No Requirement versions found.</td>";    
				echo "<td class='center_r'>&nbsp;</td></tr>";
			} else {
				$current_status = "";
				$counter = 0;
				foreach($rows as $row){
					$counter = $counter+1;
						if ($current_status != $row['status']) {
				
							$current_status = $row['status'];
							echo "<tr>";
							echo "<td class='center_l' style='background-color: #eee;border-bottom: 0px'>&nbsp;</td>";
							
							//status
							echo "<td  style='text-align: left; font-weight: bold;background-color: #eee;'>";
							if ($row['status'] == 0) {
								echo "Open";
							}
							else {
								echo "Closed";
							}
							echo "</td>";	
							
							echo "<td  colspan='3' style='background-color: #eee;'></td>"; //place holder for other content
							echo "<td class='center_r' style='background-color: #eee;border-bottom: 0px;'>&nbsp;</td>";
							echo "</tr>";
						}
						echo "<tr >";
							echo "<td class='center_l' >&nbsp;</td>";
							echo "<td class='even vtop' ></td>"; //place holder for cancellation
							
							//version name
							echo "<td class='even vtop' >". $row['display_name'] ."</td>";	
							//subjects
							$sqlSELECT = "
									SELECT display_name
									FROM " . $rms_subject_table . "
									WHERE ? LIKE CONCAT('%,', subject_id, ',%')
									ORDER BY display_name";
							
							$sqlParams = [$row['inscope_subject']];
							$sqlParamsType = "s";
							
							$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
							$rows2 = $result2->findAll();
							
							$inscopeStr = '';
							foreach ($rows2 as $row2) {
								$inscopeStr = $inscopeStr. " ". $row2['display_name'].",";
							}

							echo "<td class='even vtop' style='width: 400px;'>". substr($inscopeStr,0,-1) ."</td>";
														
							//buttons
							echo "<td class='even vtop' style='padding-top: 2px;'>";
								//project info button
								echo "<div id='version_details-". $row['ver_id'] ."' class='project_control' >";
									echo "<span class='ds' style=''>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Details' >";
										echo "</span>";
									echo "</span>";
								echo "</div>";
								
								//Development button
								echo "<div id='development-". $row['ver_id'] ."' class='project_control'>";
									echo "<span class='ds' style=''>";
										echo "<span class='lsbb'>";
											$btn_val = "View Requirements";
											echo "<input class='lsb' type='button' value='".$btn_val."' >";;										
										echo "</span>";
									echo "</span>";
								echo "</div>";
						
							echo "</td>";
								
							echo "<td class='center_r' >&nbsp;</td>";
						echo "</tr>";

				}
				
				if ($counter == 0) {
					echo "<tr><td class='center_l'>&nbsp;</td>";
					echo "<td class='even' colspan='7' style='text-align: center;'>No project found.</td>";	
					echo "<td class='center_r'>&nbsp;</td></tr>";
				}
			}
			echo "</table>";
			echo "<br />";
	
		?>
		</div>
	</div>
</div>