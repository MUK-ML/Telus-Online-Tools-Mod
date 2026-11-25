<?php
	include("configuration.php");
	require_once("database/database.php");

	//start session
	Start_Session();

	//check if session is active
	CheckSession();

	//connect to DB
	$DB_SECURE = new Database($server,$DBusername, $DBpassword,$DBname, $DBPort);

	//get version 1 names
	$sqlSELECT = "
		SELECT 
			display_name, 
			inscope_subject 
		FROM {$rms_version_table} 
		WHERE ver_id = ?";

	$sqlParams = [(int)$_POST['ver_id_1']];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	$ver_id_1_name = $row['display_name'];
	$ver1_inscope_subject = $row['inscope_subject'];

	//get version 2 names
	$sqlSELECT = "
		SELECT 
			display_name, 
			inscope_subject 
		FROM {$rms_version_table} 
		WHERE ver_id = ?";

	$sqlParams = [(int)$_POST['ver_id_2']];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	$ver_id_2_name = $row['display_name'];
	$ver2_inscope_subject = $row['inscope_subject'];

	//get requirements from selected versions
	$sqlSELECT = "
		SELECT 
			rms.*, 
			sub.display_name AS subjectName 
		FROM {$rms_req_table} AS rms
		LEFT JOIN {$rms_subject_table} AS sub ON sub.subject_id = rms.subject_id
		WHERE (rms.version LIKE ? OR rms.version LIKE ?) 
		AND rms.format_id <> 4";

	$sqlParams = [
		'%,' . $_POST['ver_id_1'] . ',%',
		'%,' . $_POST['ver_id_2'] . ',%'
	];
	$sqlParamsType = "ss";

	if ($_POST['tcg_subject'] != 0) {
		$sqlSELECT .= " AND rms.subject_id = ?";
		$sqlParams[] = (int)$_POST['tcg_subject'];
		$sqlParamsType .= "i";
	} else {
		$sqlSELECT .= " AND ? LIKE CONCAT('%,', rms.subject_id, ',%')";
		$sqlParams[] = $ver1_inscope_subject . $ver2_inscope_subject;
		$sqlParamsType .= "s";
	}

	$sqlSELECT .= " ORDER BY rms.subject_id, rms.subject_ref_id, rms.req_version DESC, rms.req_id DESC";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$rows = $result->findAll();
	$count = $result->getAffectedRows();

	//test area count
	$noChangeCount = 0;
	$newCount = 0;
	$retiredCount = 0;
	$modifiedCount = 0;
	
	//store last row's subject, subject ref id
	$lastSubject = 0;
	$lastSubRefID = 0;
	
	//final total of all test areas
	$totalNoChange = 0;
	$totalNew = 0;
	$totalRetired = 0;
	$totalModified = 0;
		
	if ($count > 0 ) {
		foreach($rows as $row){
			$displayRow = false;
			//new test area
			if (strpos($ver1_inscope_subject.$ver2_inscope_subject,','.$row['subject_id'].',') !== false) {
				if ($lastSubject != $row['subject_id']) {
					//if this is not the first subject, then do it after every test area ends
					if ($lastSubject != 0) {
						echo "</table>";
						echo "New: ". $newCount ."</br>";
						echo "Modified: ". $modifiedCount ."</br>";
						echo "Retired: ". $retiredCount ."</br>";
						//echo "No Change: ". $noChangeCount ."</br>";
						
						//save to total counter
						$totalNoChange = $totalNoChange+$noChangeCount;
						$totalNew = $totalNew+$newCount;
						$totalRetired = $totalRetired+$retiredCount;
						$totalModified = $totalModified+$modifiedCount;
						
						//clear test area counter
						$noChangeCount = 0;
						$newCount = 0;
						$retiredCount = 0;
						$modifiedCount = 0;					
					}
					
					$lastSubject = $row['subject_id'];
					$lastSubRefID = $row['subject_ref_id'];
					$displayRow = true;				
					echo "</br>".$row['subjectName'];
					//open new table
					echo "<table cellspacing='0' border='1' style='border-width:1px;border-collapse: collapse;'>";
						//header row
						echo "<tr>";
							echo "<th style='width: 300px;'>Requirement ID</th>";
							echo "<th style='width: 300px;'>Changes</th>";
						echo "</tr>";
				}
				elseif ($lastSubRefID != $row['subject_ref_id']) {	//new subject ref id
					$lastSubRefID = $row['subject_ref_id'];
					$displayRow = true;
				}
			}
			$message = '';
			if ($displayRow) {
				//changes?
				
				//check if this requirement has any changes, if both versions are inscope for this requirement, then no changes
				if (strpos($row['version'], ','.$_POST['ver_id_1'].',') !== false AND strpos($row['version'], ','.$_POST['ver_id_2'].',') !== false) {
					//check if the test area is still active for ver1
					if (strpos($ver1_inscope_subject,','.$row['subject_id'].',') === false) {
						$newCount++;
						$message = "New Requirement.";
					}
					elseif (strpos($ver2_inscope_subject,','.$row['subject_id'].',') === false) {
						$retiredCount++;
						$message = "Retired.";
					}
					else {
						$noChangeCount++;
						$message = "No Change.";
						$displayRow = false;
					}
				}
				elseif(strpos($row['version'], ','.$_POST['ver_id_1'].',') !== false) {
					$retiredCount++;
					$message = "Retired.";
				}
				elseif(strpos($row['version'], ','.$_POST['ver_id_2'].',') !== false) {
					//check if there are older version of this requirement in ver_id_1
					$sqlSELECT = "
						SELECT 
							* 
						FROM {$rms_req_table}
						WHERE subject_id = ? 
						AND subject_ref_id = ? 
						AND version LIKE ? 
						AND req_id <> ?";

					$sqlParams = [
						(int)$row['subject_id'],
						(int)$row['subject_ref_id'],
						'%,' . $_POST['ver_id_1'] . ',%',
						(int)$row['req_id']
					];
					$sqlParamsType = "iisi";

					$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
					$count2 = $result2->getAffectedRows();
					if (strpos($ver2_inscope_subject,','.$row['subject_id'].',') === false) {
						$retiredCount++;
						$message = "Retired.";
					}
					elseif ($count2 > 0) {
						$modifiedCount++;
						$message = "Modified.";	
						//check what has been modified
					}
					else {
						$newCount++;
						$message = "New Requirement.";
					}					
				}
			}
			
			//display role if it is delta
			if ($displayRow) {
				echo "<tr>";
				//test case id
				echo "<td>";
					echo $row['subjectName']."-TC-".$row['subject_ref_id']."</br>";
					echo $row['requirement_description'];
				echo "</td>";
				//delta message
				echo "<td>";
					echo $message;
				echo "</td>";
				echo "</tr>";
			}			
		}
		
		echo "</table>";
		echo "New: ". $newCount ."</br>";
		echo "Modified: ". $modifiedCount ."</br>";
		echo "Retired: ". $retiredCount ."</br>";
		//echo "No Change: ". $noChangeCount ."</br>";
		
		if ($_POST['tcg_subject']==0) {
			echo "</br><u>Total for all Subject Areas</u></br>";
			//save to total counter
			$totalNoChange = $totalNoChange+$noChangeCount;
			$totalNew = $totalNew+$newCount;
			$totalModified = $totalModified+$modifiedCount;
			$totalRetired = $totalRetired+$retiredCount;
			echo "New: ". $totalNew ."</br>";
			echo "Modified: ". $totalModified ."</br>";
			echo "Retired: ". $totalRetired ."</br>";
			//echo "No Change: ". $totalNoChange ."</br>";
		}		
	}
	else {
		echo "<tr><td colspan='2' style='padding: 5px;text-align: center;'>No requirement found for this Subject Area.</td></tr>";
	}
echo "</table>";

?>