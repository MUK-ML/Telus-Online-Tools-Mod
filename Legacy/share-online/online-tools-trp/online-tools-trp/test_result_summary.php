<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
	<meta name="author" content="Iris Wu (Alexander Guevara's css template)" />
	<title>Test Result Summary</title>
<?php
	include("configuration.php");
	require_once("database/core.php");
	require_once("database/database.php");

	//start session
	Start_Session();

	//check if session is active
	CheckSession();

	//restrict direct access, only load from referer of this domain
	Disable_Direct_Access();
?>
	<link rel="icon" type="image/ico" href="<?php echo $favicon_link?>"> 
	<link rel="stylesheet" type="text/css" href="<?php echo $main_css_link ?>" />

<?php 

	//connect to DB
	$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

	$project_id = $_GET['project_id'];
	$tcg_subject_id = (isset($_GET['tcg_subject_id'])?$_GET['tcg_subject_id']:0);
	$scope_bundle_id = (isset($_GET['scope_bundle_id'])?$_GET['scope_bundle_id']:'');
	$phase_id = $_GET['phase_id'];

	// Validate parameters
	if (!is_numeric($project_id) || !is_numeric($tcg_subject_id) || !is_numeric($phase_id)) {
		header("HTTP/1.1 400 Bad Request");
		echo json_encode([
				"error" => "Invalid parameters"
		]);
		exit;
	}
	
	$sqlSELECT = "
		SELECT * 
		FROM {$test_result_type_table} 
		ORDER BY result_type_id";

	$sqlParams = []; // No parameters for this query
	$sqlParamsType = ""; // No parameter types required

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$rows = $result->findAll();
	//get test result type list into array
	foreach( $rows as $row ) {
		$result_type_id[$row['result_type_id']] = $row['display_name'];
	}
	
	echo "<div><div style='margin: 0 auto;padding-top: 20px; width: 800px;'>";
	//display test area info
	$sqlSELECT = "
		SELECT 
			project_name 
		FROM {$project_table} 
		WHERE project_id = ?";

	$sqlParams = [(int)$project_id]; // Bind the project_id
	$sqlParamsType = "i"; // 'i' for integer parameter type

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$row = $result->findOne(); // Replaces fetch_assoc()

	//project name
	echo "<div id='result_summary_wrapper' style='float: left; font-weight: bold;padding-bottom: 10px;'>Project Name: " . htmlspecialchars($row['project_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</div>";
	//clipboard button
	echo "<div id='copy_result_summary_Btn' style='float: right;display: none;'>";
		echo "<span class='ds'>";
			echo "<span class='lsbb'>";
				echo "<input class='lsb' type='button' value='Copy All'>";
			echo "</span>";
		echo "</span>";
	echo "</div>";
	echo "<div class='clear'></div>";
	
	//result summary section
	echo "<div id='resultSummary'>";
	
	//display table of test result for all phases in this test area
	
	if ($scope_bundle_id != '') {
		//get all inscope tcg subject area for this scope_bundle_id
		
		//get all versions used for this project
		$sqlSELECT = "
			SELECT DISTINCT 
				version_id 
			FROM {$version_control_table} 
			WHERE project_id = ? 
			ORDER BY version_id";

		$sqlParams = [(int)$project_id]; // Bind the project_id
		$sqlParamsType = "i"; // 'i' for integer parameter type

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
		$versionList = [];
		foreach ($rows as $row) {
			$versionList[] = $row['version_id'];
		}

		//get test scopes for all used versions for this scope_bundle_id
		$sqlSELECT = "
			SELECT 
				ver_id, 
				test_cases 
			FROM trpms_scope_bundle_versions 
			WHERE 
			scope_bundle_id = ? 
				AND ver_id IN (" . implode(",", array_fill(0, count($versionList), "?")) . ")";

		$sqlParams = array_merge(
			[(int)$scope_bundle_id], 
			array_map('intval', $versionList)
		);
		$sqlParamsType = str_repeat("i", count($sqlParams)); // 'i' for each integer parameter
			
		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

		$rows = $result->findAll();

		$testScope_arr = array();
		foreach($rows as $row){
			$_testScope = json_decode($row['test_cases'],true);

			foreach($_testScope AS $_sub_id => $_tc_str) {
				$_tc_arr = explode(",",$_tc_str);
				
				#merge and remove duplicated test cases
				if (!isset($testScope_arr[$_sub_id])) {
					$testScope_arr[$_sub_id] = $_tc_arr;
				}
				else {
					$testScope_arr[$_sub_id] = array_unique(array_merge($testScope_arr[$_sub_id],$_tc_arr));
				}
			}
		}
		
		#get all inscope subject areas under this scope bundle
		$sqlSELECT = "
			SELECT ts.tcg_subject_id, ts.display_name
			FROM {$tcg_subject_table} AS ts
			WHERE ts.tcg_subject_id IN (" . implode(",", array_fill(0, count($testScope_arr), "?")) . ")
			ORDER BY ts.display_name";

		$selectParams = array_keys($testScope_arr);  // Extract tcg_subject_id keys
		$selectParamsType = str_repeat("i", count($selectParams));  // All integer parameters for tcg_subject_id
	}
	elseif ($tcg_subject_id == 0 ) { //0 = display all inscope test areas
		//get all versions used for this project
		$selectSQL = "
			SELECT 
				DISTINCT version_id
			FROM {$version_control_table}
			WHERE project_id = ?
			ORDER BY version_id";

		$selectParams = [(int)$project_id]; // project_id
		$selectParamsType = "i"; // Parameter type for project_id (integer)

		$result = $DB_SECURE->query($selectSQL, $selectParams, $selectParamsType);

		$rows = $result->findAll();

		$versionList = array();
		foreach($rows as $row){
			$versionList[] = $row['version_id'];
		}
		
		//find all inscope scope bundles and extract all the tcg subjects inscope for the scope bundles
		$selectSQL = "
			SELECT 
				sbv.scope_bundle_id, 
				sbv.test_cases
			FROM trpms_scope_bundle_versions AS sbv
			LEFT JOIN {$project_table} AS p 
			ON p.inscope_subject LIKE CONCAT('%,sb.', sbv.scope_bundle_id, ',%')
			WHERE p.project_id = ? 
				AND sbv.ver_id IN (" . implode(",", array_fill(0, count($versionList), '?')) . ")";

		$selectParams = array_merge([(int)$project_id], array_map('intval', $versionList)); // Combine project_id and versionList
		$selectParamsType = str_repeat("i", count($selectParams)); // Parameter types for project_id and versionList (all integers)

		$result = $DB_SECURE->query($selectSQL, $selectParams, $selectParamsType);

		$rows = $result->findAll();
		//master array holding all scope bundle test cases
		$testScope_arr = array();
		foreach($rows as $row){
			$_testScope = json_decode($row['test_cases'],true);

			foreach($_testScope AS $_sub_id => $_tc_str) {
				$_tc_arr = explode(",",$_tc_str);
				
				#merge and remove duplicated test cases
				if (!isset($testScope_arr[$_sub_id])) {
					$testScope_arr[$_sub_id] = $_tc_arr;
				}
				else {
					$testScope_arr[$_sub_id] = array_unique(array_merge($testScope_arr[$_sub_id],$_tc_arr));
				}
			}
		}

		//get all inscope tcg subject area from project table
		
		//if tester type is not 4, then display all
		if (strpos($_SESSION['tester_type'],",4,") === false) {
			$whereClause = count($testScope_arr) > 0 
			? " OR ts.tcg_subject_id IN (" . implode(",", array_fill(0, count($testScope_arr), '?')) . ") "
			: '';
		
			$sqlSELECT = "
				SELECT ts.tcg_subject_id, ts.display_name
				FROM {$tcg_subject_table} AS ts
				JOIN {$project_table} AS p
				ON (
					p.inscope_subject LIKE CONCAT('%,', ts.tcg_subject_id, ',%')
					{$whereClause}
				)
				WHERE p.project_id = ?
				ORDER BY ts.display_name";
			
			$selectParams = [];
			$selectParamsType = "";
			
			if (count($testScope_arr) > 0) {
				$selectParams = array_merge($selectParams, array_map('intval', array_keys($testScope_arr)));
				$selectParamsType .= str_repeat("i", count($testScope_arr)); // Parameter types for testScope_arr (all integers)
			}
			
			$selectParams[] = (int)$project_id; // Add project_id to parameters
			$selectParamsType .= "i"; // Add parameter type for project_id
		}
		else {
			//display only assigned tcg subject if is external lab
			$sqlSELECT = "
				SELECT 
					ts.tcg_subject_id, 
					ts.display_name
				FROM {$tcg_subject_table} AS ts
				JOIN {$lab_assignment_table} AS la
				ON la.lab_assignment LIKE CONCAT('%,', ts.tcg_subject_id, '-?,%')
				WHERE la.project_id = ? 
					AND la.phase_id = ?";

			$selectParams = [
				(int)$_SESSION['user_type'], // user_type
				(int)$project_id,           // project_id
				(int)$phase_id              // phase_id
			];

			$selectParamsType = "iii"; // Parameter types: user_type, project_id, phase_id are all integers
		}
	} else {	//display only specific test area
		$sqlSELECT = "
			SELECT display_name, tcg_subject_id
			FROM {$tcg_subject_table}
			WHERE tcg_subject_id = ?";

		$selectParams = [(int)$tcg_subject_id]; // tcg_subject_id
		$selectParamsType = "i"; // Parameter type for tcg_subject_id (integer)
	}
	
	$result_all_sub = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
	$rows = $result_all_sub->findAll();	
	foreach ($rows as $row_all_sub) {
	
		//display header row
		echo "<table border='1' style='border-collapse: collapse;font-size: 10pt'>";
		echo "<tr><td style='width: 100px;text-align: center;font-weight: bold;'><u>". $row_all_sub['display_name'] ."</u></td>";
		
		foreach ($result_type_id as $key => $value) {
			echo "<td class='result_". $key ."' style='text-align: center; width: 100px;font-weight: bold;'>". $value ."</td>";
		}
		echo "<td style='text-align: center; width: 100px;font-weight: bold;'>Incomplete Test Cases</td>";
		echo "<td style='text-align: center; width: 100px;font-weight: bold;'>Completed Test Cases</td>";
		echo "<td style='text-align: center; width: 100px;font-weight: bold;'>Total Test Cases</td>";
		echo "<td style='text-align: center; width: 200px;font-weight: bold;'>Tested By</td>";
		echo "</tr>";
		
		//display each in-scope phases
		$sqlSELECT = "
			SELECT 
				ph.display_name,
				ph.phase_id
			FROM {$lab_assignment_table} AS la
			JOIN {$phase_table} AS ph 
			ON ph.phase_id = la.phase_id
			WHERE la.project_id = ?
			ORDER BY ph.phase_order";

		$selectParams = [(int)$project_id]; // project_id
		$selectParamsType = "i"; // Parameter type for project_id (integer)

		$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
		$rows2 = $result->findAll();
		foreach ($rows2 as $row) {
			//display phase name
			echo "<tr><td style='text-align: right;padding-right: 5px;'>" . htmlspecialchars($row['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
			
			$total_tc_count = 0;
			$testers = "";
			foreach ($result_type_id as $key => $value) {
				$sqlSELECT = "
					SELECT 
						COUNT(tr.result_type_id) AS tr_count, 
						tr.result_type_id
					FROM {$test_result_table} AS tr
					LEFT JOIN test_cases AS tc 
					ON tc.test_case_id = tr.test_case_id
					WHERE tr.project_id = ?
						AND tr.phase_id = ?
						AND tr.tcg_subject = ?
						AND tr.result_type_id = ?";
				
				$selectParams = [
					(int)$project_id,                     // project_id
					(int)$row['phase_id'],                // phase_id
					(int)$row_all_sub['tcg_subject_id'],  // tcg_subject
					(int)$key                             // result_type_id
				];
				
				$selectParamsType = "iiii"; // All parameters are integers

				# Check for scope bundle
				if ($scope_bundle_id != '') {
					$placeholders = implode(",", array_fill(0, count($testScope_arr[$row_all_sub['tcg_subject_id']]), "?"));
					$sqlSELECT .= " AND tc.subject_ref_id IN ({$placeholders})";
					$selectParams = array_merge($selectParams, $testScope_arr[$row_all_sub['tcg_subject_id']]);
					$selectParamsType .= str_repeat("i", count($testScope_arr[$row_all_sub['tcg_subject_id']])); // Add integer types for scope bundle
				}

				$sqlSELECT .= " GROUP BY tr.result_type_id";
				$result3 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

				// #is this scope bundle?  if so, we only want to pull results that are in-scope for the scope bundle
				echo "<td style='text-align: center;'>";
				$count=$result3->getAffectedRows();

				if ($count>0) {
					$row3 = $result3->findOne(); 
					$tc_count = $row3['tr_count'];
				}	
				else
					$tc_count = 0;
					
				$total_tc_count = $total_tc_count + $tc_count;
				echo $tc_count. "</td>";				
			}		
			
			//incomplete test case count
			$sqlSELECT = "
				SELECT 
					COUNT(*) AS tr_count, 
					tr.result_type_id
				FROM {$test_result_table} AS tr
				LEFT JOIN test_cases AS tc 
				ON tc.test_case_id = tr.test_case_id
				WHERE tr.project_id = ?
					AND tr.phase_id = ?
					AND tr.tcg_subject = ?
					AND tr.result_type_id IS NULL";

			$selectParams = [
				(int)$project_id,                     // project_id
				(int)$row['phase_id'],                // phase_id
				(int)$row_all_sub['tcg_subject_id'],  // tcg_subject
			];

			$selectParamsType = "iii"; // Initial parameter types

			# Check for scope bundle
			if ($scope_bundle_id != '') {
				$placeholders = implode(",", array_fill(0, count($testScope_arr[$row_all_sub['tcg_subject_id']]), "?"));
				$sqlSELECT .= " AND tc.subject_ref_id IN ({$placeholders})";
				$selectParams = array_merge($selectParams, $testScope_arr[$row_all_sub['tcg_subject_id']]);
				$selectParamsType .= str_repeat("i", count($testScope_arr[$row_all_sub['tcg_subject_id']])); // Add integer types for scope bundle
			}

			$sqlSELECT .= " GROUP BY tr.result_type_id";

			$result3 = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);

			echo "<td style='text-align: center;'>";
			$count=$result3->getAffectedRows();

			if ($count>0) {
				$row3 = $result3->findOne(); 
				$null_count = $row3['tr_count'];
			}	
			else
				$null_count = 0;
					
			echo $null_count. "</td>";
			
			//completed test case count
			echo "<td style='text-align: center;'>". $total_tc_count ."</td>";
			
			//Total test case count
			$total_tc_count = $total_tc_count+$null_count;
			if ($total_tc_count == 0)
				$total_tc_count = "Not run";
			echo "<td style='text-align: center;'>". $total_tc_count ."</td>";
			
			//tested by 
			//get tester's name
			$sqlSELECT = "
				SELECT 
					DISTINCT u.display_name, 
					tr.tester_id, 
					ut.display_name AS accountType
				FROM {$user_table} AS u
				JOIN {$user_type_table} AS ut ON u.user_type = ut.user_type_id
				JOIN {$test_result_table} AS tr ON u.user_id = tr.tester_id
				LEFT JOIN test_cases AS tc ON tc.test_case_id = tr.test_case_id
				WHERE tr.project_id = ?
					AND tr.tcg_subject = ?
					AND tr.phase_id = ?";

			$selectParams = [
				(int)$project_id,                     // project_id
				(int)$row_all_sub['tcg_subject_id'],  // tcg_subject
				(int)$row['phase_id'],                // phase_id
			];

			$selectParamsType = "iii"; // Parameter types for the query

			# Check for scope bundle
			if ($scope_bundle_id != '') {
				$placeholders = implode(",", array_fill(0, count($testScope_arr[$row_all_sub['tcg_subject_id']]), "?"));
				$sqlSELECT .= " AND tc.subject_ref_id IN ({$placeholders})";
				$selectParams = array_merge($selectParams, $testScope_arr[$row_all_sub['tcg_subject_id']]);
				$selectParamsType .= str_repeat("i", count($testScope_arr[$row_all_sub['tcg_subject_id']])); // Add integer types for scope bundle
			}

			$result_tester = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
			$count = $result_tester->getAffectedRows();
			$rows = $result_tester->findAll();
			if ($count > 0) {
				foreach ($rows as $row_tester) {
					$testers = $testers. $row_tester['display_name'] ."<br/>(". $row_tester['accountType'] .")<br/>";
				}
			} 
			echo "<td style='padding-left: 5px;'>". substr($testers,0,-5) ."</td>";
			echo "</tr>";
		}
		echo "</table><br/>";
	}
	echo "</div>";
	echo "</div></div>";

?>