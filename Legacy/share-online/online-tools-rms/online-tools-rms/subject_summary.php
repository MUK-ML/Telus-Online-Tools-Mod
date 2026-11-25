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
		[
			'id' => 'req_id',
			'rules' => ['numeric']
		],
		[
			'id' => 'ext_req_id',
			'rules' => ['numeric']
		],
		[
			'id' => 'header_id',
			'rules' => ['numeric']
		],
		[
			'id' => 'diagram_id',
			'rules' => ['numeric']
		],
		[
			'id' => 'update',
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
			//get version info
			$_sql = "
				SELECT * 
				FROM " . $rms_version_table . "
				WHERE ver_id = ?";

			$sqlParams = [(int)$_POST['ver_id']];
			$sqlParamsType = "i";

			$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			$rows = $result->findAll();
			foreach($rows as $row){
				//store info on variables
				$current_ver_id = $row['ver_id'];
				
				//ver id (hidden)
				echo "<div id='ver_id' style='display: none;'>". $row['ver_id'] ."</div>";
				
				echo "<table class='projectInfo' cellspacing=0>";
					echo "<thead>";
						echo "<tr>";
							echo "<th class='center_l'>&nbsp;</th>";
							echo "<th class='project_name' colspan='3'><div style='float: left;padding-top: 7px;'>". $row['display_name'];
							echo " (";
							if ($row['status'] == 0)
								echo "Open";
							else
								echo "Closed";
							echo ")</div>";
							
							if ($zipSupport) {
								echo "<div id='generate_spec_package_Btn' style='float: right;'>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Generate Spec Package'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";

								echo "<div id='generate_cm_package_Btn' style='float: right;'>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Generate CM Package'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";	
							}
							
							//get list of brands
							$_sql = "SELECT brand_id FROM " . $brand_table;

							$result = $DB_SECURE->query($_sql);
							$rows = $result->findAll();

							$brandArr = '';
							foreach ($rows as $rowBrand) {
								$brandArr .= $rowBrand['brand_id'] . "::";
							}

							echo "<div id='all_brand_arr' style='display: none;'>". substr($brandArr,0,-2) ."</div>";
							
							//get list of device categories
							$sqlSELECT = "SELECT device_category_id FROM ". $category_table;
							$resultCat = $DB_SECURE->query($sqlSELECT);
							$rowsCat = $resultCat->findAll();
							$catArr = '';
							foreach($rowsCat as $rowCat){
								$catArr = $catArr. $rowCat['device_category_id']. "::";
							}
							echo "<div id='all_category_arr' style='display: none;'>". substr($catArr,0,-2) ."</div>";
							
							echo "<div style='display: none;'>";
							echo "<form id='download_excel' action='export_cm_to_excel.php' method='POST' target='results'>";
								echo "<input id='filename_excel' type='text' name='filename_excel' />";
								echo "<input type='text' name='check' value='998' />";
							echo "</form>";
							echo "<form id='download_pdf' action='export_spec_to_pdf.php' method='POST' target='results'>";
								echo "<input id='filename_pdf' type='text' name='filename_pdf' />";
								echo "<input type='text' name='check' value='998' />";
							echo "</form>";
							echo "</div>";
							echo "<iframe id='results' name='results' style='display: none;'></iframe>";
			
							echo "</th>";
							echo "<th class='center_r'>&nbsp;</th>";
						echo "</tr>";
					echo "</thead>";				
					echo "</table>";
					
					//TCG subject
					echo "<table class='projectInfo' cellspacing=0>";
					echo "<thead>";
						echo "<tr class='col_name'>";
							echo "<th class='center_l'>&nbsp;</th>";
							echo "<th width='150'>Subjects</th>";
							echo "<th width='150'># of Requirements</th>";
							echo "<th width='150'># of Visual Aids</th>";
							echo "<th width='150'># of References</th>";
							echo "<th ></th>";
							echo "<th class='center_r'>&nbsp;</th>";
						echo "</tr>";
					echo "</thead>";
															
					//get all in-scope tcg_subject 
					$_sql = "
						SELECT 
							ts.subject_id,
							ts.display_name
						FROM " . $rms_subject_table . " AS ts
						JOIN " . $rms_version_table . " AS rv 
							ON rv.inscope_subject LIKE CONCAT('%,', ts.subject_id, ',%')
						WHERE rv.ver_id = ?
						ORDER BY ts.display_name";

					$sqlParams = [(int)$current_ver_id];
					$sqlParamsType = "i";

					$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();

					$counter = 0;
					foreach ($rows as $row2) {
						$counter = $counter+1;
						$current_tcg_subject = $row2['subject_id'];

						$_sql = "
							SELECT req_id
							FROM " . $rms_req_table . "
							WHERE version LIKE ?
							AND subject_id = ?";

						$sqlParams = [
							'%,' . (int)$current_ver_id . ',%',
							(int)$current_tcg_subject
						];
						$sqlParamsType = "si";

						$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
						$totalReq = $result->getAffectedRows();
						
						echo "<tr>";
						echo "<td class='center_l'>&nbsp;</td>";
							//subject name
							echo "<td class='even'><b>".$row2['display_name']."</b></td>";
							
							//technical req count for this subject
							$_sql = "
								SELECT DISTINCT subject_ref_id 
								FROM " . $rms_req_table . "
								WHERE subject_id = ?
								AND header_id > -1
								AND version LIKE ?";

							$sqlParams = [
								(int)$row2['subject_id'],
								'%,' . (int)$current_ver_id . ',%'
							];
							$sqlParamsType = "is";

							$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
							$countTemp = $result->getAffectedRows();	
							echo "<td class='even vtop' style='text-align: center;' >". $countTemp ."</td>";
							
							//diagram requirements
							$_sql = "
								SELECT DISTINCT dia.subject_ref_id 
								FROM " . $rms_diagram_table . " AS dia
								LEFT JOIN " . $rms_req_table . " AS req 
									ON req.diagram LIKE CONCAT('%::', dia.diagram_id, '::%')
								WHERE dia.subject_id = ?
								AND req.version LIKE ?";
						
							$sqlParams = [
								(int)$row2['subject_id'],
								'%,' . (int)$current_ver_id . ',%'
							];
							$sqlParamsType = "is";
						
							$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
							$countTemp = $result->getAffectedRows();							
			
							echo "<td class='even vtop' style='text-align: center;' >". $countTemp ."</td>";
							
							//references
							$_sql = "
								SELECT DISTINCT subject_ref_id 
								FROM " . $rms_req_table . "
								WHERE subject_id = ?
								AND header_id = -1
								AND version LIKE ?";
						
							$sqlParams = [
								(int)$row2['subject_id'],
								'%,' . (int)$current_ver_id . ',%'
							];
							$sqlParamsType = "is";
						
							$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
							$countTemp = $result->getAffectedRows();	
							echo "<td class='even vtop' style='text-align: center;' >". $countTemp ."</td>";													
							//view/develop requirements button
							echo "<td class='even'>";
								echo "<div id='reqView-". $current_tcg_subject ."' class='test_btn'>";
									echo "<span class='ds' style=''>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='";
											echo "View Requirements";
											echo "'>";
										echo "</span>";
									echo "</span>";		
								echo "</div>";
							
							echo "</td>";
						echo "<td class='center_r'>&nbsp;</td>";
						echo "</tr>";						
					}
				
					echo "<tr>";
						echo "<td class='center_b_l'>&nbsp;</td>";
							
						echo "<td class='odd' colspan='5'>";
							//back to ver list button
							echo "<div id='req_versions' style='float: left;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Back to Requirement Version List'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
						echo "</td>";
						
						echo "<td class='center_b_r'>&nbsp;</td>";
					echo "</tr>";
				echo "</table>";
			echo "<br />";
			} 
		
		?>
		</div>
	</div>
</div>
