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

#generate new CSRF token
create_csrf_token();

//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

function decode_post_data($data) {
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
			'id' => 'formType',
			'fieldName' => 'Form Type Code',
			'rules' => ['/^[1-5]$/'],
			'errorMessage' => "Should be a numeric value between 1-5."
		],
		[
			'id' => 'version_name',
			'fieldName' => "Version Name Code",
			'rules' => ['/^[a-zA-Z0-9\s.]+$/'],
			'errorMessage' => 'Must contain only letters, numbers, spaces, and periods. Eg. (v10.1, v20, v21.2.1)'
		],
		[
			'id' => 'status_msg',
			'fieldName' => "Status Message Code",
			'rules' => ['numeric'],
			'errorMessage' => 'Should be a numeric value.'
		],
		[
			'id' => 'ver_id',
			'fieldName' => "Version ID Code",
			'rules' => ['numeric'],
			'errorMessage' => 'Should be a numeric value.'
		],
	];

	$validator = new Validator();
	$isValid = $validator->validate($validateData, $validationRules);

	if (!$isValid) {
    echo $validator->getErrorHtml('/RMS/#reqVersions-0', 'Invalid url parameters');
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
<div id="addProject">
	<div id="content-list-wrapper">
		<div id="content-list">
			<input type='hidden' id='token' value='<?php echo $_SESSION['csrf_token'];?>' />
		<?php
			/*formType
			1=add new ver
			
			2=edit existing version,without ver_id
			3=edit existing version, with ver_id
			4=view version info only (with version id)
			5=view version info only (without version id)
			*/
			if ($_POST['formType']>= 2 ) {
				$sqlSELECT = "SELECT * FROM " . $rms_version_table;
				$sqlParams = [];
				$sqlParamsType = "";
			
				if ($_POST['formType'] == 5) {
					$sqlSELECT .= " WHERE display_name = ?";
					$sqlParams[] = $_POST['version_name'];
					$sqlParamsType .= "s";
				} else {
					$sqlSELECT .= " WHERE ver_id = ?";
					$sqlParams[] = (int)$_POST['ver_id'];
					$sqlParamsType .= "i";
				}
			
				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$row = $result->findOne();
				//update status msg - hidden inititally
				echo "<table class='status_table' cellspacing=0>";
					echo "<tr>";
						echo "<td id='update_status' class='update_status' colspan='3' ";
							if(isset($_POST['status_msg'])) {
								if($_POST['status_msg']==1) {
									echo "style='display: block;'>";
									echo "Requirement version created successfully. (". date("Y-m-d H:i:s") .").";
									echo "</td>";
								}
								elseif($_POST['status_msg']==2) {
									echo "style='display: block;'>";
									echo "Requirement version updated successfully. (". date("Y-m-d H:i:s") .").";
									echo "</td>";
								}
								else
									echo "></td>";
							}
							else
								echo "></td>";
					echo "</tr>";
				echo "</table>";
				
				//ver id (hidden)
				echo "<div id='ver_id' style='display: none;'>". $row['ver_id'] ."</div>";
				
				//show version info
				echo "<table class='addProject' cellspacing=0>";
												
					//Project Name
					echo "<tr><th class='row_name'>Version Name</th>";
					echo "<td class='input_data'>". $row['display_name'] ."</td></tr>";
								
					//In-scope test areas
					echo "<tr><th class='row_name'>In-scope Subjects</th><td class='input_data'>";
					$sqlSELECT = "
						SELECT * 
						FROM " . $rms_subject_table . "
						ORDER BY display_name";
				
					$result2 = $DB_SECURE->query($sqlSELECT);
					$rows2 = $result2->findAll();
					$inscopeStr = '';
				
					foreach ($rows2 as $row2) {
						if ($_POST['formType'] < 4) {
							echo "<div class='tcgSub_checkbox'><div style='float: left;'>";
							echo "<input id='tcgSub-" . $row2['subject_id'] . "' value='" . $row2['subject_id'] . "' type='checkbox'";
							$pos = strpos($row['inscope_subject'], "," . $row2['subject_id'] . ",");
							if ($pos !== false) {
								echo " checked";
							}
							echo "></div><div style='padding-top: 2px;float: left;'>" . $row2['display_name'] . "</div></div>";
						} else {
							$pos = strpos($row['inscope_subject'], "," . $row2['subject_id'] . ",");
							if ($pos !== false) {
								$inscopeStr = $inscopeStr . " " . $row2['display_name'] . ",";
							}
						}
					}
					if ($_POST['formType'] >= 4) {	//view mode, list out in-scope test area in text only mode.
						echo $inscopeStr;
					}
					echo "</td></tr>";
					
					//Details
					echo "<tr><th class='row_name'>Details</th>";
					echo "<td class='input_data'>";
					if ($_POST['formType'] < 4) 
						echo "<textarea id='details' cols='90' rows='3' onkeyup='if(this.value.length>500) {this.value=this.value.substr(0,499)}' maxlength='500'>". $row['details'] ."</textarea>";
					else
						echo $row['details'];
					echo "</td></tr>";
					
					//Status
					echo "<tr><th class='row_name'>Status</th>";
					echo "<td class='input_data'>";
					
					//edit mode
					if ($_POST['formType'] <= 3) {	
						echo "<div style='float: left;'><select id='versionStatus' >";
							echo "<option value='0'";
							if ($row['status'] == 0) 
								echo " selected";
							echo ">Open</option>";
							
							echo "<option value='1'";
							if ($row['status'] == 1) 
								echo " selected";
							echo ">Closed</option>";
						echo "</select></div>";	
					}	//view mode
					else {
						
						if ($row['status'] == 0 )
							echo "Open";
						else
							echo "Closed";
					}					
					echo "</td></tr>";					
					
					//form buttons
					echo "<tr>";
						echo "<td class='odd' colspan='3' >";
							//project info button
							echo "<div id='req_versions' style='float: left;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Back to Version List'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
							if ($_POST['formType'] < 4) {
							
								//save button
								echo "<div id='updateVersion_Btn' style='float: right;'>";
									echo "<span class='ds' style=''>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Update Details'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";
								
								//cancel button
								echo "<div id='version_details-". $row['ver_id'] ."' style='float: right;'>";
									echo "<span class='ds' style=''>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Cancel'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";
							}
							else {
								//edit button
								echo "<div id='editVersion-". $row['ver_id'] ."' class='project_control' style='";
								//check user type - only admin will see this button
								//check admin = 1, device evolution = 5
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
										echo "<input class='lsb' type='button' value='Edit Version Details'>";
									echo "</span>";
								echo "</span>";
								echo "</div>";
								
								
								//Validation button
								echo "<div id='development-". $row['ver_id'] ."' class='project_control'>";
									echo "<span class='ds' style=''>";
										echo "<span class='lsbb'>";
											/*if ($row['status'] == 0) {
											//check user type
											//if is tester then button shows 'Start Validation'
											//if not tester 'button shows 'Validation Progress'
											//button feature is exactly the same.
												if ($_SESSION['tester_type']==","){
													$btn_val = "Development Progress";
												}
												else {
													$btn_val = "Start Development";
												}
											}
											else {*/
												$btn_val = "View Requirements";
											//}
											echo "<input class='lsb' type='button' value='".$btn_val."'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";
								
							}
						echo "</td>";
					echo "</tr>";
				echo "</table>";
				echo "<div id='showLog_Btn' style='float: right; cursor: pointer;color: #49166D;padding-top: 5px;display: none;'>Show change logs [+]</div>";
				//update log table
				echo "<br><br>";
				echo "<div id='logs_area'></div>";			
			}
			else {	//new project formType=1
				echo "<table class='status_table' cellspacing=0>";
				//update result row
					echo "<tr>";
						echo "<td id='update_status' class='update_status' colspan='3' ></td>";
					echo "</tr>";
				echo "</table>";
							
				echo "<table class='addProject' cellspacing=0>";				
					//Version Name
					echo "<tr><th class='row_name'>Version Name</th>";
					echo "<td class='input_data'><input id='verName' type='text' size='30' maxlength='50'></td></tr>";
				
					//In-scope TCG Subjects
					echo "<tr><th class='row_name'>In-scope Subjects</th><td class='input_data'>";
					$sqlSELECT = "
						SELECT DISTINCT ts.subject_id, ts.display_name 
						FROM " . $rms_subject_table . " AS ts
						ORDER BY ts.display_name";
				
					$result = $DB_SECURE->query($sqlSELECT);
					$rows = $result->findAll();
				
					foreach ($rows as $row) {
						echo "<div class='tcgSub_checkbox'><div style='float: left;'>";
						echo "<input id='tcgSub-" . $row['subject_id'] . "' value='" . $row['subject_id'] . "' type='checkbox'>";
						echo "</div><div style='padding-top: 2px;float: left;'>" . $row['display_name'] . "</div></div>";
					}
					echo "</td></tr>";
					
					//Details
					echo "<tr><th class='row_name'>Details</th>";
					echo "<td class='input_data'><textarea id='details' cols='90' rows='3' onkeyup='if(this.value.length>500) {this.value=this.value.substr(0,499)}' maxlength='500'></textarea></td></tr>";
					echo "<tr><th class='row_name'>Clone from version</th>";
					echo "<td class='input_data'>";
						echo "<select id='cloneVer'>";
							$sqlSELECT = "SELECT * FROM ". $rms_version_table ." ORDER BY ver_id DESC";
							$result2 = $DB_SECURE->query($sqlSELECT);
							$rows2 = $result2->findAll();
							foreach($rows2 as $row2) {
								echo "<option value='". $row2['ver_id'] ."'>". $row2['display_name'] ."</option>";
							}
						echo "</select>";
					echo "</td></tr>";					
					
					//control row
					echo "<tr>";
						echo "<td class='odd' colspan='3' >";
							//project info button
							echo "<div id='req_versions' style='float: left;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Back to Requirement Versions List'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
													
							//save button
							echo "<div id='createVersion_Btn' style='float: right;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Create Version'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
							
						echo "</td>";
					echo "</tr>";
				echo "</table>";
				echo "<br />";
			}
		
		?>
		</div>
	</div>
</div>
<script src="/RMS/javascript/modal.js"></script>
<script src="/RMS/javascript/validations/updateVersionDetailsValidator.js"></script>
<script>
	function handleAssetFormValidation() {
		const {isValid, errors} = window.UpdateVersionDetailsValidator.validate();
		if(!isValid) {
			const errorHtml = `
				<ol>
					${errors.map((error) => `<li>${error}</li>`).join('')}
				</ol>
			`;
			document.getElementById('modal-body').innerHTML = errorHtml;
			openModal();
			return false;
		}
	}
</script>