<?php
	include("configuration.php");
	require_once("database/database.php");

	//start session
	Start_Session();

	//check if session is active
	CheckSession();

	//connect to DB
	$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

	//get version 1 names
	$result = $DB_SECURE->query(
		"SELECT display_name, inscope_subject FROM {$trpms_version_table} WHERE ver_id = ?",
		[(int)$_POST['ver_id_1']],
		'i'
	);
	$row = $result->findOne();
	$ver_id_1_name = $row['display_name'] ?? '';
	$ver1_inscope_subject = $row['inscope_subject'] ?? '';

	//get version 2 names
	$result = $DB_SECURE->query(
		"SELECT display_name, inscope_subject FROM {$trpms_version_table} WHERE ver_id = ?",
		[(int)$_POST['ver_id_2']],
		'i'
	);
	$row = $result->findOne();
	$ver_id_2_name = $row['display_name'] ?? '';
	$ver2_inscope_subject = $row['inscope_subject'] ?? '';

	//get test cases from selected versions
	$sqlSELECT = "
		SELECT 
			tc.*,
			sub.display_name AS subjectName
		FROM {$trpms_test_case_table} AS tc
		LEFT JOIN {$trpms_subject_table} AS sub 
			ON sub.tcg_subject_id = tc.tcg_subject
		WHERE (tc.version_control LIKE ? OR tc.version_control LIKE ?)";

	$sqlParams = [
		'%,' . $_POST['ver_id_1'] . ',%',
		'%,' . $_POST['ver_id_2'] . ',%'
	];
	$sqlParamsType = "ss";

	//if checking for specific test area
	if ($_POST['tcg_subject'] != 0) {
		$sqlSELECT .= " AND tc.tcg_subject = ?";
		$sqlParams[] = (int)$_POST['tcg_subject'];
		$sqlParamsType .= "i";
	} else {
		$sqlSELECT .= " AND ? LIKE CONCAT('%,',tc.tcg_subject,',%')";
		$sqlParams[] = $ver1_inscope_subject . $ver2_inscope_subject;
		$sqlParamsType .= "s";
	}

	$sqlSELECT .= "
		ORDER BY tc.tcg_subject, tc.subject_ref_id, tc.Version DESC, tc.test_case_id DESC";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count = $result->getAffectedRows();
	$rows = $result->findAll();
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
			if (strpos($ver1_inscope_subject.$ver2_inscope_subject,','.$row['tcg_subject'].',') !== false) {
				if ($lastSubject != $row['tcg_subject']) {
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
					
					$lastSubject = $row['tcg_subject'];
					$lastSubRefID = $row['subject_ref_id'];
					$displayRow = true;				
					echo "</br>".htmlspecialchars($row['subjectName'], ENT_QUOTES, 'UTF-8');
					//open new table
					echo "<table cellspacing='0' border='1' style='border-width:1px;border-collapse: collapse;'>";
						//header row
						echo "<tr>";
							echo "<th style='width: 300px;'>Test Case ID</th>";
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
				
				//check if this test case has any changes, if both versions are inscope for this test case, then no changes
				if (strpos($row['version_control'], ','.$_POST['ver_id_1'].',') !== false AND strpos($row['version_control'], ','.$_POST['ver_id_2'].',') !== false) {
					//check if the test area is still active for ver1
					if (strpos($ver1_inscope_subject,','.$row['tcg_subject'].',') === false) {
						$newCount++;
						$message = "New Test Case.";
					}
					elseif (strpos($ver2_inscope_subject,','.$row['tcg_subject'].',') === false) {
						$retiredCount++;
						$message = "Retired.";
					}
					else {
						$noChangeCount++;
						$message = "No Change.";
						$displayRow = false;
					}
				}
				elseif(strpos($row['version_control'], ','.$_POST['ver_id_1'].',') !== false) {
					$retiredCount++;
					$message = "Retired.";
				}
				elseif(strpos($row['version_control'], ','.$_POST['ver_id_2'].',') !== false) {
					//check if there are older version of this test case in ver_id_1
					$sqlSELECT = "
						SELECT *
						FROM {$trpms_test_case_table}
						WHERE tcg_subject = ?
							AND subject_ref_id = ?
							AND version_control LIKE ?
							AND test_case_id <> ?";

					$sqlParams = [
						(int)$row['tcg_subject'],
						(int)$row['subject_ref_id'],
						'%,' . $_POST['ver_id_1'] . ',%',
						(int)$row['test_case_id']
					];
					$sqlParamsType = "iisi";

					$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
					$count2 = $result2->getAffectedRows();
					
					if ($count2 > 0) {
						$modifiedCount++;
						$message = "Modified.";	
						//check what has been modified
					}
					else {
						$newCount++;
						$message = "New Test Case.";
					}					
				}
			}
			
			//display role if it is delta
			if ($displayRow) {
				echo "<tr>";
				//test case id
				echo "<td>";
					echo htmlspecialchars($row['subjectName'], ENT_QUOTES, 'UTF-8')."-TC-".(int)$row['subject_ref_id']."</br>";
					echo htmlspecialchars($row['test_case_name'], ENT_QUOTES, 'UTF-8');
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
			echo "</br><u>Total for all Test Areas</u></br>";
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
		echo "<tr><td colspan='2' style='padding: 5px;text-align: center;'>No test case found for this Test Area.</td></tr>";
	}
echo "</table>";

?>