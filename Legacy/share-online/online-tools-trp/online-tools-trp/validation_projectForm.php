<?php
include("configuration.php");
require_once("database/database.php");

//start session
Start_Session();

//check if session is active
CheckSession();

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

#generate new CSRF token
create_csrf_token();

//Validation Projects->Projects Info->add project btn

// VALIDATE POST PARAMS
$isValidationFailed = false;
$invalidParamsResponse = [];

if(isset($_POST['formType']) && !ctype_digit($_POST['formType'])) {
	$isValidationFailed = true;
	$invalidParamsResponse[] = "Form Type invalid. Only numeric value allowed.";
}
if(isset($_POST['project_id']) && !ctype_digit($_POST['project_id'])) {
	$isValidationFailed = true;
	$invalidParamsResponse[] = "Vendor ID invalid. Only numeric value allowed.";
}
if(isset($_POST['status_msg']) && !(ctype_digit($_POST['status_msg']))) {
	$isValidationFailed = true;
	$invalidParamsResponse[] = "Status message code invalid. Only numeric value allowed.";
}

//connect to DB
$DB = new mysqli($server, $DBusername, $DBpassword, $DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

?>
<?php if($isValidationFailed) { ?>
	<div id="warning-alert" class="alert alert-warning">
		<div class="flex justify-between align-center">
			<h3>Invalid Params:</h3>
			<!-- <button class="cross-warning" onclick="document.getElementById('warning-alert').style.display = 'none';">X</button> -->
			<div id="clearFilter_Btn" style="float: left; padding-top: 8px; padding-left: 30px;cursor: pointer;color: #C98657; vertical-align: middle;">
				<div class="filter_links" style="float: left;padding-right: 2px;border: 0px;">Reset params</div>
			</div>
		</div>
		<ul>
			<?php foreach($invalidParamsResponse as $error) { ?>
				<li>
					<?php echo $error; ?>
				</li>
			<?php } ?>
		</ul>
	</div>
<?php } else { ?>
<div id="addProject">
	<div id="content-list-wrapper">
		<div id="content-list">
			<input type="hidden" id="token" value="<?php echo $_SESSION['csrf_token'];?>" />
			<?php
			/*formType
			1=add new project
			2=edit existing project,without project_id
			3=edit existing project, with project_id
			4=view project info only (with project id)
			5=view project info only (without project id)
			*/
			if ($_POST['formType'] >= 2) {
				// Initialize the base SQL query
				$sqlSELECT = "SELECT phase_id, project_id, vendor_id, project_name, model_name, model_number, brand_id, realization_tier_id, device_category_id, project_prime_id, project_folder, inscope_subject, details, status, is_enabled ";
				$sqlSELECT .= "FROM $project_table "; // Add table name dynamically

				// Initialize where clauses and parameters
				$where_clauses = [];
				$queryParams = [];
				$queryParamsType = ""; // For bind_param types

				// Check if formType is 2 or 5 to filter by vendor, project name, and brand
				if ($_POST['formType'] == 2 || $_POST['formType'] == 5) {
					$where_clauses[] = "vendor_id = ?";
					$queryParams[] = (int)$_POST['vendor_id'];
					$queryParamsType .= "i";

					$where_clauses[] = "project_name = ?";
					$queryParams[] = $_POST['project_name'];
					$queryParamsType .= "s";

					$where_clauses[] = "brand_id = ?";
					$queryParams[] = (int)$_POST['brand_id'];
					$queryParamsType .= "i";
				} else { // Otherwise, filter by project_id
					$where_clauses[] = "project_id = ?";
					$queryParams[] = (int)$_POST['project_id'];
					$queryParamsType .= "i";
				}

				// Combine where clauses if any
				if (count($where_clauses) > 0) {
					$sqlSELECT .= "WHERE " . implode(" AND ", $where_clauses);
				}

				$result = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
				$row = $result->findOne();
				//update status msg - hidden inititally
				echo "<table class='status_table' cellspacing=0>";
				echo "<tr>";
				echo "<td id='update_status' class='update_status' colspan='3' ";
				if (isset($_POST['status_msg'])) {
					if ($_POST['status_msg'] == 1) {
						echo "style='display: block;'>";
						echo "Project created successfully. (" . date("Y-m-d H:i:s") . ").";
						echo "</td>";
					} elseif ($_POST['status_msg'] == 2) {
						echo "style='display: block;'>";
						echo "Project updated successfully. (" . date("Y-m-d H:i:s") . ").";
						echo "</td>";
					} else
						echo "></td>";
				} else
					echo "></td>";
				echo "</tr>";
				echo "</table>";
				
				//project id (hidden)
				echo "<div id='project_id' style='display: none;'>" . $row['project_id'] . "</div>";

				//show project info
				echo "<table class='addProject' cellspacing=0>";

				//vendor
				echo "<tr><th class='row_name' width='150'>Vendor</th>";
				echo "<td class='input_data'>";
				// Initialize the base SQL query for vendor table
				$sqlSELECT = "SELECT display_name ";
				$sqlSELECT .= "FROM $vendor_table "; // Add table name dynamically

				// Initialize where clauses and parameters
				$where_clauses = [];
				$queryParams = [];
				$queryParamsType = ""; // For bind_param types

				// Add condition to filter by vendor_id using the value from the first query
				$where_clauses[] = "vendor_id = ?";
				$queryParams[] = (int)$row['vendor_id'];  // Casting to integer for vendor_id
				$queryParamsType .= "i"; // The type for vendor_id is integer

				// Combine where clauses if any
				if (count($where_clauses) > 0) {
					$sqlSELECT .= "WHERE " . implode(" AND ", $where_clauses);
				}

				// Execute the query
				$result2 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);

				// Fetch the result
				$row2 = $result2->findOne();
				echo htmlspecialchars($row2['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";

				//Project Name
				echo "<tr><th class='row_name'>Project Name</th>";
				echo "<td class='input_data'>" . htmlspecialchars($row['project_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";

				//Model Name
				echo "<tr><th class='row_name'>Model Name</th>";
				echo "<td class='input_data'>" . htmlspecialchars($row['model_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";

				//Model Number
				echo "<tr><th class='row_name'>Model Number</th>";
				echo "<td class='input_data'>" . htmlspecialchars($row['model_number'] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";

				//brand
				echo "<tr><th class='row_name'>Brand</th>";
				echo "<td class='input_data'>";
				// Initialize the base SQL query for the brand table
				$sqlSELECT = "SELECT display_name ";
				$sqlSELECT .= "FROM $brand_table "; // Add table name dynamically

				// Initialize where clauses and parameters
				$where_clauses = [];
				$queryParams = [];
				$queryParamsType = ""; // For bind_param types

				// Add condition to filter by brand_id using the value from the previous query
				$where_clauses[] = "brand_id = ?";
				$queryParams[] = (int)$row['brand_id'];  // Casting to integer for brand_id
				$queryParamsType .= "i"; // The type for brand_id is integer

				// If there's only one query param, directly append the WHERE clause
				if (count($queryParams) > 1) {
					$sqlSELECT .= "WHERE " . implode(" AND ", $where_clauses);
				} else {
					$sqlSELECT .= "WHERE " . $where_clauses[0];
				}

				// Execute the query
				$result2 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);

				// Fetch the result using findOne()
				$row2 = $result2->findOne();

				// Check if this is an MB project, if so, display [MB]
				$sqlSELECT = "SELECT project_id FROM " . $mb_relation_table . " WHERE (project_id = ? OR primary_project_id = ?) AND mb_active = ?";

				// Initialize query parameters and types
				$queryParams = [(int)$row['project_id'], (int)$row['project_id'], 1];
				$queryParamsType = "iii";

				// Execute the query with prepared statements
				$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);

				// Get the affected rows (instead of num_rows)
				$countTemp = $resultTemp->getAffectedRows();

				if ($countTemp > 0) {
					echo "<span style='color: #888888;padding-right: 5px;'>[Multi-Brand Project]</span> ";
				}
				echo "<b>" . htmlspecialchars($row2['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</b>";

				$_scope_type = "FULL";

				//check if this is primary brand
				if ($countTemp > 0) {
					// Initialize the base SQL query for the MB relation table with JOINs
					$sqlSELECT = "SELECT mb.project_id, brand.display_name AS brandName FROM " . $mb_relation_table . " AS mb ";
					$sqlSELECT .= "LEFT JOIN " . $project_table . " AS pro ON pro.project_id = mb.project_id ";
					$sqlSELECT .= "LEFT JOIN " . $brand_table . " AS brand ON brand.brand_id = pro.brand_id ";
					$sqlSELECT .= "WHERE mb.primary_project_id = ? AND mb.mb_active = ?";

					// Initialize query parameters and types
					$queryParams = [(int)$row['project_id'], 1]; // The 1 represents mb_active
					$queryParamsType = "ii"; // Two integer parameters

					// Execute the query with prepared statements
					$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);

					// Get the affected rows (instead of num_rows)
					$countTemp = $resultTemp->getAffectedRows();

					if ($countTemp > 0) {
						echo " (Full Scope)";

						//view child projects
						echo " <span style='padding-left: 30px;'>View Other Brands:</span> ";
						while ($rowTemp = $resultTemp->findOne()) {
							echo "<div style='display: inline; padding-right: 10px;color: #49166D; text-decoration: underline; cursor: pointer;' id='detailsProject-" . $rowTemp['project_id'] . "'</div><b>" . $rowTemp['brandName'] . "</b> (MB Scope)</div>";
						}
					} else {
						echo "(MB Scope)";

						//view primary projects
						echo " <span style='padding-left: 30px;'>View Other Brands:</span> ";
						// Initialize the base SQL query for the MB relation table with JOINs
						$sqlSELECT = "SELECT pro.project_id, brand.display_name AS brandName FROM " . $mb_relation_table . " AS mb ";
						$sqlSELECT .= "LEFT JOIN " . $project_table . " AS pro ON pro.project_id = mb.primary_project_id ";
						$sqlSELECT .= "LEFT JOIN " . $brand_table . " AS brand ON brand.brand_id = pro.brand_id ";
						$sqlSELECT .= "WHERE mb.project_id = ? AND mb.mb_active = ?";

						// Initialize query parameters and types
						$queryParams = [(int)$row['project_id'], 1]; // The 1 represents mb_active
						$queryParamsType = "ii"; // Two integer parameters

						// Execute the query with prepared statements
						$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);

						// Get the first result (replace fetch_assoc with findOne)
						$rowTemp = $resultTemp->findOne();

						echo "<div style='display: inline; padding-right: 10px;color: #49166D; text-decoration: underline; cursor: pointer;' id='detailsProject-" . $rowTemp['project_id'] . "'</div><b>" . $rowTemp['brandName'] . "</b> (Full Scope)</div>";

						//keep scope record for pulling primary brand data
						$_scope_type = "MB";
						$_primary_project_id = $rowTemp['project_id'];

						//check if there are other child projects, if so, display it
						// Initialize the base SQL query for the MB relation table with JOINs
						$sqlSELECT = "SELECT mb.project_id, brand.display_name AS brandName FROM " . $mb_relation_table . " AS mb ";
						$sqlSELECT .= "LEFT JOIN " . $project_table . " AS pro ON pro.project_id = mb.project_id ";
						$sqlSELECT .= "LEFT JOIN " . $brand_table . " AS brand ON brand.brand_id = pro.brand_id ";
						$sqlSELECT .= "WHERE mb.primary_project_id = ? AND mb.project_id <> ? AND mb.mb_active = ?";

						// Initialize query parameters and types
						$queryParams = [(int)$rowTemp['project_id'], (int)$row['project_id'], 1]; // The 1 represents mb_active
						$queryParamsType = "iii"; // Three integer parameters

						// Execute the query with prepared statements
						$resultTemp = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);

						// Get the affected rows
						$countTemp = $resultTemp->getAffectedRows();

						if ($countTemp > 0) {

							//view child projects
							while ($rowTemp = $resultTemp->findOne()) {
								echo "<div style='display: inline; padding-right: 10px;color: #49166D; text-decoration: underline; cursor: pointer;' id='detailsProject-" . $rowTemp['project_id'] . "'</div><b>" . $rowTemp['brandName'] . "</b> (MB Scope)</div>";
							}
						}
					}
				}
				echo "</td></tr>";

				// Tier
				echo "<tr><th class='row_name'>Tier</th>";
				echo "<td class='input_data'>";

				// Prepare SQL query with parameterization
				$sqlSELECT = "SELECT display_name FROM " . $tier_table . " WHERE realization_tier_id = ?";
				$queryParams = [(int)$row['realization_tier_id']];
				$queryParamsType = "i"; // Integer parameter

				// Execute query
				$result2 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
				$row2 = $result2->findOne();

				echo htmlspecialchars($row2['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";

				// Category
				echo "<tr><th class='row_name'>Category</th>";
				echo "<td class='input_data'>";

				// Prepare SQL query with parameterization
				$sqlSELECT = "SELECT device_category_id, display_name FROM " . $category_table . " WHERE device_category_id = ?";
				$queryParams = [(int)$row['device_category_id']];
				$queryParamsType = "i"; // Integer parameter

				// Execute query
				$result2 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
				$row2 = $result2->findOne();

				echo htmlspecialchars($row2['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";

				// Project Prime
				echo "<tr><th class='row_name'>Device Lead</th>";
				echo "<td class='input_data'>";

				if ($_POST['formType'] < 4) {
					echo "<select id='projectPrime'>";

					// Prepare SQL query for user selection
					$sqlSELECT = "SELECT user_id, display_name FROM " . $user_table . " WHERE user_type = ? AND (account_status = 1 OR user_id = ?)";
					$queryParams = [2, (int)$row['project_prime_id']]; // Include the currently assigned lead even if inactive.
					$queryParamsType = "ii";

					// Check if this is an external DL and modify query
					if ((int)($_SESSION['user_type'] ?? 0) === 2 && (int)($_SESSION['ext_lab'] ?? 0) !== 0) {
						$sqlSELECT .= " AND external_lab = ?";
						$queryParams[] = (int)$_SESSION['ext_lab'];
						$queryParamsType .= "i"; // Restrict device leads to the signed-in user's lab.
					}

					$sqlSELECT .= " ORDER BY display_name";

					// Execute query
					$result2 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
					while ($row2 = $result2->findOne()) {
						echo "<option value='" . (int)$row2['user_id'] . "'";
						if ($row2['user_id'] == $row['project_prime_id']) {
							echo " selected='selected'";
						}
						echo ">" . htmlspecialchars($row2['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</option>";
					}
					echo "</select>";
				} else {
					// Prepare SQL query to get the project prime's name
					$sqlSELECT = "SELECT display_name FROM " . $user_table . " WHERE user_id = ?";
					$queryParams = [(int)$row['project_prime_id']];
					$queryParamsType = "i"; // Integer parameter

					// Execute query
					$result2 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
					$row2 = $result2->findOne();

					echo htmlspecialchars($row2['display_name'] ?? '', ENT_QUOTES, 'UTF-8');
				}

				echo "</td></tr>";

				//Phase and version
				echo "<tr><th class='row_name'>Phase</th>";
				echo "<td class='input_data'>";

				#is this MB scope? if so, we want to pull Primary Brand scope and display it as well
				if ($_scope_type == "MB") {
					#pull primary project data for SW/HW/Details

					// Prepare SQL query with parameterization
					$sqlSELECT = "SELECT vc.sw, vc.hw FROM " . $version_control_table . " AS vc";
					$sqlSELECT .= " LEFT JOIN " . $version_table . " AS v ON v.version_id = vc.version_id";
					$sqlSELECT .= " WHERE vc.project_id = ? AND vc.phase_id = ?";
					$queryParams = [(int)$_primary_project_id, (int)$row['phase_id']];
					$queryParamsType = "ii"; // Two integer parameters

					// Execute query
					$result2 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
					$count = $result2->getAffectedRows();

					if ($count < 1) {
						$_primary_project_sw = "n/a";
						$_primary_project_hw = "n/a";
					} else {
						$row2 = $result2->findOne();

						$_primary_project_sw = $row2['sw'];
						$_primary_project_hw = $row2['hw'];

						if ($_primary_project_sw == "") {
							$_primary_project_sw = "n/a";
						}

						if ($_primary_project_hw == "") {
							$_primary_project_hw = "n/a";
						}
					}
				}

				if ($_POST['formType'] < 4) {
					// Phase Dropdown
					echo "<select id='phase'>";
					$sqlSELECT = "SELECT phase_id, display_name FROM " . $phase_table;
					$sqlSELECT .= " ORDER BY phase_order";
					$result2 = $DB_SECURE->query($sqlSELECT);

					while ($row2 = $result2->findOne()) {
						echo "<option value='" . (int)$row2['phase_id'] . "'";
						if ($row2['phase_id'] == $row['phase_id']) {
							echo " selected='selected'";
						}
						echo ">" . htmlspecialchars($row2['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</option>";
					}
					echo "</select>";

					// Version Control: Find previously assigned version
					$sqlSELECT = "SELECT version_id, sw, hw FROM " . $version_control_table . " WHERE project_id = ? AND phase_id = ?";
					$queryParams = [(int)$row['project_id'], (int)$row['phase_id']];
					$queryParamsType = "ii"; // Two integer parameters

					$result2 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
					$count = $result2->getAffectedRows();

					if ($count < 1) {
						$set_ver = 0;
						$sw = 'n/a';
						$hw = 'n/a';
					} else {
						$row2 = $result2->findOne();
						$set_ver = $row2['version_id'];
						$sw = $row2['sw'];
						$hw = $row2['hw'];
					}

					// Display Version Dropdown
					echo "<span style='padding-left: 100px;font-weight:'><b>Phase Info - </b> TRP version: ";
					echo "<select id='version'>";
					$sqlSELECT = "SELECT version_id, display_name FROM " . $version_table . " ORDER BY version_id DESC";
					$result2 = $DB_SECURE->query($sqlSELECT);

					while ($row2 = $result2->findOne()) {
						echo "<option value='" . (int)$row2['version_id'] . "'";
						if ($row2['version_id'] == $set_ver) {
							echo " selected='selected'";
						}
						echo ">" . htmlspecialchars($row2['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</option>";
					}
					echo "</select>";

					echo "<span style='padding-left: 20px;'>SW: <INPUT id='sw' type='text' size='10' maxlength='50' value='" . $sw . "'></span>";
					echo "<span style='padding-left: 20px;'>HW: <INPUT id='hw' type='text' size='10' maxlength='50' value='" . $hw . "'></span>";
					echo "</span>";

					// Copy selected_version id
					$_selected_version = $set_ver;
				} else {
					// Phase
					$sqlSELECT = "SELECT display_name FROM " . $phase_table . " WHERE phase_id = ?";
					$queryParams = [(int)$row['phase_id']];
					$queryParamsType = "i"; // Single integer parameter

					$result2 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
					$row2 = $result2->findOne();

										echo htmlspecialchars($row2['display_name'] ?? '', ENT_QUOTES, 'UTF-8');

					// Version, SW/HW
					$sqlSELECT = "SELECT v.display_name, vc.sw, vc.hw, vc.version_id FROM " . $version_control_table . " AS vc";
					$sqlSELECT .= " LEFT JOIN " . $version_table . " AS v ON v.version_id = vc.version_id";
					$sqlSELECT .= " WHERE vc.project_id = ? AND vc.phase_id = ?";
					$queryParams = [(int)$row['project_id'], (int)$row['phase_id']];
					$queryParamsType = "ii"; // Two integer parameters

					$result2 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
					$count = $result2->getAffectedRows(); // Get the number of rows

					echo "<span style='padding-left: 20px;font-weight:'><b>Phase Info - </b> TRP version: ";
					if ($count < 1) {
						echo " no version assigned yet";
					} else {
						$row2 = $result2->findOne();
						$_selected_version = $row2['version_id'];

						echo htmlspecialchars($row2['display_name'] ?? '', ENT_QUOTES, 'UTF-8');
						if ($row2['sw'] == '')
							$sw = 'n/a';
						else
							$sw = $row2['sw'];
						if ($row2['hw'] == '')
							$hw = 'n/a';
						else
							$hw = $row2['hw'];

						echo "<span style='padding-left: 20px;font-weight:'><b>Software version:</b> " . $sw;
						if ($_scope_type == "MB") {
							echo "[Primary: " . $_primary_project_sw . "]";
						}
						echo "</span>";

						echo "<span style='padding-left: 20px;font-weight:'><b>Hardware version:</b> " . $hw;
						if ($_scope_type == "MB") {
							echo "[Primary: " . $_primary_project_hw . "]";
						}
						echo "</span>";
					}
					echo "</span>";
				}
				echo "</td></tr>";

				//Project Folder
				echo "<tr><th class='row_name'>Project Folder</th>";
				echo "<td class='input_data'>";
				if ($_POST['formType'] < 4)
							echo "<input id='projectFolder' type='text' size='100' value='" . htmlspecialchars($row['project_folder'] ?? '', ENT_QUOTES, 'UTF-8') . "'>";
				else
							echo htmlspecialchars($row['project_folder'] ?? '', ENT_QUOTES, 'UTF-8');
				echo "</td></tr>";

				//In-scope test areas
				#selected TRP version ID = $_selected_version
				// TILL HERE FINISHED


				#get the list of TRPs that are inscope for the selected version					
				echo "<tr><th class='row_name'>In-scope Test Areas</th><td class='input_data'>";

				$sqlSELECT = "
					SELECT DISTINCT tc.tcg_subject AS tcg_subject_id, sub.display_name
					FROM " . $test_case_table . " AS tc
					LEFT JOIN " . $tcg_subject_table . " AS sub ON sub.tcg_subject_id = tc.tcg_subject
					WHERE tc.version_control LIKE ? AND tc.ue_program = ?";

				$queryParams = ["%,{$_selected_version},%", 1]; // Binding the selected version to the LIKE clause
				$queryParamsType = "si"; // String type

				// Additional conditions if formType is between 2 and 4 (editing an existing project)
				if ($_POST['formType'] >= 2 and $_POST['formType'] < 4) {
					$sqlSELECT .= " AND tc.tier >= ? AND tc.inscope_device_category LIKE CONCAT('%,', ?, ',%')";
					$queryParams[] = (int)$row['realization_tier_id']; // Binding tier value
					$queryParams[] = (int)$row['device_category_id']; // Binding device category ID
					$queryParamsType .= "ii"; // Adding types for two integer parameters
				}

				$sqlSELECT .= " ORDER BY sub.display_name";

				// Execute the query securely
				$result2 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);

				$inscopeStr = '';
				while ($row2 = $result2->findOne()) {
					if ($_POST['formType'] < 4) {
						echo "<div class='tcgSub_checkbox'><div style='float: left;'><input id='tcgSub-" . $row2['tcg_subject_id'] . "' value='" . $row2['tcg_subject_id'] . "' type='checkbox'";
						$pos = strpos($row['inscope_subject'], "," . $row2['tcg_subject_id'] . ",");
						if ($pos !== false)
							echo " checked";
						echo "></div><div style='padding-top: 2px;float: left;'>" . $row2['display_name'] . "</div></div>";
					} else {
						$pos = strpos($row['inscope_subject'], "," . $row2['tcg_subject_id'] . ",");
						if ($pos !== false) {
							$inscopeStr = $inscopeStr . " " . $row2['display_name'] . ",";
						}
					}
				}
				if ($_POST['formType'] >= 4) {
					echo $inscopeStr;
				}
				echo "</td></tr>";

				//In-scope Scope Bundles

				#get the list of Scope Bundles that are inscope for the selected version	
				$sqlSELECT = "
					SELECT DISTINCT sb.display_name, sbv.scope_bundle_id
					FROM trpms_scope_bundle_versions AS sbv
					LEFT JOIN trpms_scope_bundle AS sb ON sb.scope_bundle_id = sbv.scope_bundle_id
					WHERE sbv.ver_id = ?
					ORDER BY sb.display_name";

				$queryParams = [$_selected_version]; // Binding the selected version ID
				$queryParamsType = "i"; // Type for integer parameter

				// Execute the query securely using $DB_SECURE
				$resultSB = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);

				echo "<tr><th class='row_name'>In-scope Scope Bundles</th><td class='input_data'>";

				$inscopeArr = array();
				while ($rowSB = $resultSB->findOne()) {
					#if we are only showing read-only, then we just pull the selected list of scope bundles for display only
					$pos = strpos($row['inscope_subject'], ",sb." . $rowSB['scope_bundle_id'] . ",");

					if ($_POST['formType'] >= 4) {	//read only						
						if ($pos !== false) {
							$inscopeArr[] = $rowSB['display_name'];
						}
					} else { //edit
						echo "<div class='tcgSub_checkbox'><div style='float: left;'><input id='scopeBundle-" . $rowSB['scope_bundle_id'] . "' value='" . $rowSB['scope_bundle_id'] . "' type='checkbox'";

						if ($pos !== false)
							echo " checked";
						echo "></div><div style='padding-top: 2px;float: left;'>" . $rowSB['display_name'] . "</div></div>";
					}
				}

				//if display only, we show the scope bundle names only
				if ($_POST['formType'] >= 4) {
					echo implode(", ", $inscopeArr);
				}

				echo "</td></tr>";
				//Details

				#if this is MB scope, we want to pull the primary project's details
				if ($_scope_type == "MB") {
					$sqlSELECT = "SELECT details FROM " . $project_table . " WHERE project_id = ?";
					$queryParams = [$_primary_project_id]; // Parameter to bind
					$queryParamsType = "i"; // Integer type for project_id

					// Secure execution
					$result2 = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
					$count = $result2->getAffectedRows();

					if ($count < 1) {
						$_primary_project_details = "n/a";
					} else {
						$row2 = $result2->findOne();

						$_primary_project_details = $row2['details'];
					}
				}

				echo "<tr><th class='row_name'>Details</th>";
				echo "<td class='input_data'>";
				if ($_POST['formType'] < 4)
					echo "<textarea id='details' cols='90' rows='3'>" . htmlspecialchars($row['details'] ?? '', ENT_QUOTES, 'UTF-8') . "</textarea>";
				else
					echo nl2br(htmlspecialchars($row['details'] ?? '', ENT_QUOTES, 'UTF-8'));
				if ($_scope_type == "MB") {
					echo "<br/><br/>[Primary:]<br/>";
					echo nl2br(htmlspecialchars($_primary_project_details ?? '', ENT_QUOTES, 'UTF-8'));
				}
				echo "</td></tr>";

				//Status
				echo "<tr><th class='row_name'>Status</th>";
				echo "<td class='input_data'>";
				if ($_POST['formType'] <= 3) {
					echo "<div style='float: left; display: none;'><select id='projectStatus' >";
					echo "<option value='1'";
					if ($row['status'] == 1)
						echo " selected";
					echo ">Open</option>";

					echo "<option value='2'";
					if ($row['status'] == 2)
						echo " selected";
					echo ">Closed</option>";
					echo "</select></div>";

					echo "<div style='float: left;padding-left: 5px;padding-top: 3px;font-weight: bold;'>Cancelled</div>";
					echo "<div style='float: left;padding-top: 1px;'><input id='is_enabled' type='checkbox'";
					if ($row['is_enabled'] != 1)
						echo " checked";
					echo "></div>";
				} else {
					/*
						if ($row['status'] == 1 )
							echo "Open";
						else
							echo "Closed";
						*/

					if ($row['is_enabled'] != 1)
						echo "Cancelled";
					else
						echo "Active";
				}
				echo "</td></tr>";

				//form buttons
				echo "<tr>";
				echo "<td class='odd' colspan='3' >";
				//project info button
				echo "<div id='projectList_btn' style='float: left;'>";
				echo "<span class='ds' style=''>";
				echo "<span class='lsbb'>";
				echo "<input class='lsb' type='button' value='Back to Project List'>";
				echo "</span>";
				echo "</span>";
				echo "</div>";
				if ($_POST['formType'] < 4) {

					//save button
					echo "<div id='updateProject_Btn' style='float: right;'>";
					echo "<span class='ds' style=''>";
					echo "<span class='lsbb'>";
					echo "<input class='lsb' type='button' value='Update Project'>";
					echo "</span>";
					echo "</span>";
					echo "</div>";

					//cancel button
					echo "<div id='cancel_updateProject_Btn' style='float: right;'>";
					echo "<span class='ds' style=''>";
					echo "<span class='lsbb'>";
					echo "<input class='lsb' type='button' value='Cancel'>";
					echo "</span>";
					echo "</span>";
					echo "</div>";
				} else {
					//edit button
					echo "<div id='editProject-" . $row['project_id'] . "' class='project_control' style='";
					//check user type - only admin will see this button
					//check admin = 1, device lead = 2
					$displayUserArr = array("1", "2");
					$display = " display: none;";
					foreach ($displayUserArr as $userType) {
						if ($_SESSION['user_type'] == $userType) {
							//check if this is external DL, if so, button will only show if this project is assigned to this DL
							if ($_SESSION['user_type'] != 2 or ($_SESSION['user_type'] == 2 and ($_SESSION['ext_lab'] == 0 or $_SESSION['ext_lab'] == '' or $row['project_prime_id'] == $current_user_id))) {
								$display = "";
								break;
							}
						}
					}
					echo $display . "'>";
					echo "<span class='ds' style=''>";
					echo "<span class='lsbb'>";
					echo "<input class='lsb' type='button' value='Edit Project'>";
					echo "</span>";
					echo "</span>";
					echo "</div>";

					if ($row['status'] == 1 and $row['is_enabled'] == 1) {
						//Validation button
						echo "<div id='validation-" . $row['project_id'] . "' class='project_control'>";
						echo "<span class='ds' style=''>";
						echo "<span class='lsbb'>";
						//check user type
						//if is tester then button shows 'Start Validation'
						//if not tester 'button shows 'Validation Progress'
						//button feature is exactly the same.
						if ($_SESSION['tester_type'] == ",") {
							$btn_val = "Validation Progress";
						} else {
							$btn_val = "Start Validation";
						}
						echo "<input class='lsb' type='button' value='" . $btn_val . "'>";
						echo "</span>";
						echo "</span>";
						echo "</div>";
					}
				}
				echo "</td>";
				echo "</tr>";
				echo "</table>";
				echo "<div id='showLog_Btn' style='float: right; cursor: pointer;color: #49166D;padding-top: 5px;'>Show change logs [+]</div>";
				//update log table
				echo "<br><br>";
				echo "<div id='logs_area'></div>";
			} else {	//new project formType=1
				echo "<table class='status_table' cellspacing=0>";
				//update result row
				echo "<tr>";
				echo "<td id='update_status' class='update_status' colspan='3' ></td>";
				echo "</tr>";
				echo "</table>";

				echo "<table class='addProject' cellspacing=0>";

				//vendor
				echo "<tr><th class='row_name' width='150'>Vendor</th>";
				echo "<td class='input_data'><select id='vendor'>";
				echo "<option value='0'>Choose...</option>";

				$sqlSELECT = "SELECT vendor_id, display_name FROM " . $vendor_table . " ORDER BY display_name";

				// Execute the query securely
				$result = $DB_SECURE->query($sqlSELECT);

				while ($row = $result->findOne()) {
					echo "<option value='" . (int)$row['vendor_id'] . "'>" . htmlspecialchars($row['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</option>";
				}
				echo "</select></td></tr>";

				//Project Name
				echo "<tr><th class='row_name'>Project Name</th>";
				echo "<td class='input_data'><input id='projectName' type='text' size='40'></td></tr>";

				//Model Name
				echo "<tr><th class='row_name'>Model Name</th>";
				echo "<td class='input_data'><input id='modelName' type='text' size='40'></td></tr>";

				//Model Number
				echo "<tr><th class='row_name'>Model Number</th>";
				echo "<td class='input_data'><input id='modelNum' type='text' size='40'></td></tr>";

				//brand
				echo "<tr><th class='row_name'>Brand</th>";
				echo "<td class='input_data'>";
				/*
					echo "<select id='brand'>";
					echo "<option value='0'>Choose...</option>";
					*/
				$sqlSELECT = "SELECT brand_id, display_name FROM " . $brand_table . " WHERE brand_status = ?";
				$queryParams = [1]; // Parameter to bind (brand_status = 1)
				$queryParamsType = "i"; // Integer type for brand_status

				// Secure execution
				$result = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);

				$brandPrimaryChoices = '';
				while ($row = $result->findOne()) {
					//show checkboxes of all brands
					$brandId = (int)$row['brand_id'];
					$brandName = htmlspecialchars($row['display_name'] ?? '', ENT_QUOTES, 'UTF-8');
					echo "<div style='float: left; padding-right: 10px;'><input type='checkbox' name='brandSelect' id='brandSelect-" . $brandId . "' value='" . $brandId . "' />" . $brandName . "</div>";
					$brandPrimaryChoices .= "<option value='" . $brandId . "'>" . $brandName . "</option>";
				}
				//primary brand dropdown
				echo "<div style='float: left;padding-left: 30px;'>Primary Brand: <select id='brandPrimary' disabled='disabled'>";
				echo $brandPrimaryChoices;
				echo "</select></div>";
				echo "<div class='clear'></div>";
				echo "</td></tr>";

				//Tier
				echo "<tr><th class='row_name'>Tier</th>";
				echo "<td class='input_data'><select id='tier'>";
				echo "<option value='0'>Choose...</option>";

				$sqlSELECT = "SELECT realization_tier_id, display_name FROM " . $tier_table . " WHERE tier_status = ?";
				$queryParams = [1];
				$queryParamsType = "i";

				// Secure execution: only list active realization tiers.
				$result = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);
				while ($row = $result->findOne()) {
					echo "<option value='" . (int)$row['realization_tier_id'] . "'>" . htmlspecialchars($row['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</option>";
				}
				echo "</select></td></tr>";

				//Category
				echo "<tr><th class='row_name'>Category</th>";
				echo "<td class='input_data'><select id='category'>";
				echo "<option value='0'>Choose...</option>";

				$sqlSELECT = "SELECT device_category_id, display_name FROM " . $category_table;

				// Secure execution
				$result = $DB_SECURE->query($sqlSELECT);
				while ($row = $result->findOne()) {
					echo "<option value='" . (int)$row['device_category_id'] . "'>" . htmlspecialchars($row['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</option>";
				}
				echo "</select></td></tr>";

				//Starting Phase
				echo "<tr><th class='row_name'>Start Phase</th>";
				echo "<td class='input_data'><select id='phase'>";
				echo "<option value='0'>Choose...</option>";

				$sqlSELECT = "SELECT phase_id, display_name FROM " . $phase_table . " ORDER BY phase_order";

				// Secure execution
				$result = $DB_SECURE->query($sqlSELECT);
				while ($row = $result->findOne()) {
					echo "<option value='" . (int)$row['phase_id'] . "'>" . htmlspecialchars($row['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</option>";
				}
				echo "</select></td></tr>";

				//Project Prime
				echo "<tr><th class='row_name'>Device Lead</th>";
				echo "<td class='input_data'><select id='projectPrime'>";
				echo "<option value='0'>Choose...</option>";

				$sqlSELECT = "SELECT user_id, display_name, email FROM " . $user_table . " WHERE user_type = ? AND account_status = 1";
				$queryParams = [2]; // Parameter to bind for user_type
				$queryParamsType = "i"; // Integer type for user_type

				// Check if this is an external DL
				if ((int)($_SESSION['user_type'] ?? 0) === 2 && (int)($_SESSION['ext_lab'] ?? 0) !== 0) {
					$sqlSELECT .= " AND external_lab = ?";
					$queryParams[] = (int)$_SESSION['ext_lab'];
					$queryParamsType .= "i"; // Restrict device leads to the signed-in user's lab.
				}

				$sqlSELECT .= " ORDER BY display_name";

				// Secure execution
				$result = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);

				while ($row = $result->findOne()) {
					echo "<option value='" . (int)$row['user_id'] . "'>" . htmlspecialchars($row['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</option>";
				}
				echo "</select></td></tr>";

				//Project Folder
				echo "<tr><th class='row_name'>Project Folder</th>";
				echo "<td class='input_data'><input id='projectFolder' type='text' size='100'></td></tr>";

				//In-scope TCG Subjects
				#since this is new project, we only show TRPs that are inscope for the latest TRP version on the system.
				#get latest TRP version ID
				$sqlSELECT = "SELECT MAX(version_id) AS version_id FROM versions";
				$result = $DB_SECURE->query($sqlSELECT);
				$row = $result->findOne();
				$_max_version_id = $row['version_id'];

				echo "<tr><th class='row_name'>In-scope Test Areas</th><td class='input_data'>";
				#get the list of TRPs that are inscope for the max_version_id
				$sqlSELECT = "
					SELECT DISTINCT tc.tcg_subject AS tcg_subject_id,sub.display_name
					FROM " . $test_case_table . " AS tc
					LEFT JOIN " . $tcg_subject_table . " AS sub ON sub.tcg_subject_id=tc.tcg_subject
					WHERE tc.version_control LIKE ? AND tc.ue_program = ?
					ORDER BY sub.display_name";

				$queryParams = ["%,{$_max_version_id},%", 1];
				$queryParamsType = "si";

				$result = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);

				while ($row = $result->findOne()) {
					$tcgSubjectId = (int)$row['tcg_subject_id'];
					echo "<div class='tcgSub_checkbox'><div style='float: left;'><input id='tcgSub-" . $tcgSubjectId . "' value='" . $tcgSubjectId . "' type='checkbox'></div><div style='padding-top: 2px;float: left;'>" . htmlspecialchars($row['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</div></div>";
				}
				echo "</td></tr>";

				//In-scope Scope Bundles
				#since this is new project, we only show Scope Bundles that are inscope for the latest TRP version on the system.

				echo "<tr><th class='row_name'>In-scope Scope Bundles</th><td class='input_data'>";
				#get the list of TRPs that are inscope for the max_version_id
				$sqlSELECT = "
					SELECT DISTINCT sb.display_name, sbv.scope_bundle_id
					FROM trpms_scope_bundle_versions AS sbv
					LEFT JOIN trpms_scope_bundle AS sb ON sb.scope_bundle_id=sbv.scope_bundle_id
					WHERE sbv.ver_id = ?
					ORDER BY sb.display_name";

					$queryParams = [(int)$_max_version_id];
					$queryParamsType = "i";
					
					$result = $DB_SECURE->query($sqlSELECT, $queryParams, $queryParamsType);

				while ($row = $result->findOne()) {
					$scopeBundleId = (int)$row['scope_bundle_id'];
					echo "<div class='tcgSub_checkbox'><div style='float: left;'><input id='scopeBundle-" . $scopeBundleId . "' value='" . $scopeBundleId . "' type='checkbox'></div><div style='padding-top: 2px;float: left;'>" . htmlspecialchars($row['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</div></div>";
				}
				echo "</td></tr>";

				//Details
				echo "<tr><th class='row_name'>Details</th>";
				echo "<td class='input_data'><textarea id='details' cols='90' rows='3'></textarea></td></tr>";


				//control row
				echo "<tr>";
				echo "<td class='odd' colspan='3' >";
				//project info button
				echo "<div id='projectList_btn' style='float: left;'>";
				echo "<span class='ds' style=''>";
				echo "<span class='lsbb'>";
				echo "<input class='lsb' type='button' value='Back to Project List'>";
				echo "</span>";
				echo "</span>";
				echo "</div>";

				//save button
				echo "<div id='createProject_Btn' style='float: right;'>";
				echo "<span class='ds' style=''>";
				echo "<span class='lsbb'>";
				echo "<input class='lsb' type='button' value='Create Project'>";
				echo "</span>";
				echo "</span>";
				echo "</div>";

				//select project from project charter
				echo "<div id='pc_import' style='float: right;padding-right: 50px;padding-top: 5px;'>";
				echo "Import from Project Charter: <select id='pc_list' disabled>";
				echo "<option value='1'>Select a Project</option>";
				echo "<option value='1'>pc #1 - dummy</option>";
				echo "<option value='1'>pc #2 - dummy</option>";
				echo "<option value='1'>pc #3 - dummy</option>";
				echo "</select>";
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
<?php } ?>