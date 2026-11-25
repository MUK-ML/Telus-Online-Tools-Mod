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
<div id="validationSummary" style='width: 1050px;'>
	<div id="content-list-wrapper">
		<div id="content-list">
		<table class="status_table" cellspacing="0">
			<tr>
			<td id="update_status" class="update_status" style="display: none;" colspan="3"></td>
			</tr>
		</table>
		<?php
			//get version info
			$sqlSELECT = "
				SELECT * 
				FROM {$trpms_version_table}
				WHERE ver_id = ?";

			$sqlParams = [(int)$_POST['ver_id']];
			$sqlParamsType = "i";

			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$rows = $result->findAll();

			foreach($rows as $row) {
				//store info on variables
				$current_ver_id = $row['ver_id'];
				
				//ver id (hidden)
				echo "<div id='ver_id' style='display: none;'>". (int)$row['ver_id'] ."</div>";
				
				echo "<table class='projectInfo' cellspacing=0>";
					echo "<thead>";
						echo "<tr>";
							echo "<th class='center_l'>&nbsp;</th>";
							echo "<th class='project_name' ><div style='float: left;padding-top: 7px;'>". htmlspecialchars($row['display_name'], ENT_QUOTES, 'UTF-8');
							echo " (";
							if ($row['status'] == 0)
								echo "Open";
							else
								echo "Closed";
							echo ")</div>";
							
							echo "<div style='float: right;'>";
								echo "<span class='ds'>";
									echo "<span class='lsbb'>";
										echo "<input id='generate_scope_bundle_package_Btn' class='lsb' type='button' value='Generate Scope Bundle Package'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
							
							echo "<div style='float: right;'>";
								echo "<span class='ds'>";
									echo "<span class='lsbb'>";
										echo "<input id='generate_trp_package_Btn' class='lsb' type='button' value='Generate TRP Package'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
							
							//get list of brands
							$sqlSELECT = "
								SELECT brand_id 
								FROM {$brand_table}";

							$resultBrand = $DB_SECURE->query($sqlSELECT);
							$rows = $resultBrand->findAll();

							$brandArr = '';
							foreach($rows as $rowBrand) {
								$brandArr .= $rowBrand['brand_id'] . "::";
							}
							echo "<div id='all_brand_arr' style='display: none;'>". substr($brandArr,0,-2) ."</div>";
							
							//get list of device categories
							$sqlSELECT = "
								SELECT device_category_id 
								FROM {$category_table}";

							$resultCat = $DB_SECURE->query($sqlSELECT);
							$rows = $resultCat->findAll();

							$catArr = '';
							foreach($rows as $rowCat) {
								$catArr .= $rowCat['device_category_id'] . "::";
							}
							echo "<div id='all_category_arr' style='display: none;'>". substr($catArr,0,-2) ."</div>";
							
							echo "<div style='display: none;'>";
							echo "<form id='download_excel' action='export_trp_to_excel.php' method='POST' target='results'>";
								echo "<input id='filename_excel' type='text' name='filename_excel' />";
								echo "<input type='text' name='check' value='998' />";
							echo "</form>";
							echo "<form id='download_excel_scope_bundle' action='export_scope_bundle_to_excel.php' method='POST' target='results'>";
								echo "<input id='filename_excel_scope_bundle' type='text' name='filename_excel' />";
								echo "<input type='text' name='check' value='998' />";
							echo "</form>";
							echo "</div>";
							echo "<iframe id='results' name='results' style='display: none;'></iframe>";
			
							echo "</th>";
							echo "<th class='center_r'>&nbsp;</th>";
						echo "</tr>";
					echo "</thead>";				
					echo "</table>";
					$total_arr = array(
							'TC#' => 0,
							'SP-Full-TC#' => 0,
							'SP-Full-Time' => 0,
							'SP-Reg-TC#' => 0,
							'SP-Reg-Time' => 0,
							'SS-Full-TC#' => 0,
							'SS-Full-Time' => 0,
							'SS-Reg-TC#' => 0,
							'SS-Reg-Time' => 0,
							'MP-Full-TC#' => 0,
							'MP-Full-Time' => 0,
							'MP-Reg-TC#' => 0,
							'MP-Reg-Time' => 0,
							'IP-Full-TC#' => 0,
							'IP-Full-Time' => 0,
							'IP-Reg-TC#' => 0,
							'IP-Reg-Time' => 0,
							'SSP-Full-TC#' => 0,
							'SSP-Full-Time' => 0,
							'VRSP-Full-TC#' => 0,
							'VRSP-Full-Time' => 0
					);
					?>
		<?php 
		#rtst for tcg_subjects
		render_rtst_table($current_ver_id); 
		echo "<br/>";
		#rtst for scope bundles
		//do we have any scope bundle with test cases in it?
		$all_scope_bundles_arr = get_all_ver_scope_bundle_data ($current_ver_id);
		$_found_tc = false;
		foreach($all_scope_bundles_arr AS $_sb_id => $_sb_data) {
			$_tc_arr = json_decode($_sb_data['test_cases'],true);
			if (count($_tc_arr) > 0) {
				$_found_tc = true;
				break;
			}
		}
		
		//if we have scope bundle to display we render the rtst table
		if ($_found_tc) {
			render_rtst_table($current_ver_id,'',false,'scope_bundle');
		}
		//get_rtst_table_data_scope_bundle($current_ver_id); 
		?>
			<table class="projectInfo" cellspacing="0" border="1" style="border-collapse: collapse; border: 1px solid #ccc;">
				<tbody>	
					<tr>
						<td class='odd' colspan='32' style='padding-left: 10px;'>
			<!--back to ver list button -->
							<div id='trp_versions' style='float: left;'>
								<span class='ds'>
									<span class='lsbb'>
										<input class='lsb' type='button' value='Back To Version List'>
									</span>
								</span>
							</div>
						</td>
					</tr>
				</tbody>
			</table> <br />			
		<?php
			} 
		
		?>
		</div>
	</div>
</div>
