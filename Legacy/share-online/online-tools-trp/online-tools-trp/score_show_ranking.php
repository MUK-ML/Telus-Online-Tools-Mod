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

//Validation Projects->Validation Tool->resultForm

//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

$ranking_id = $_POST['ranking_id'];

if(!(is_numeric($ranking_id) && $ranking_id >= 1 && $ranking_id <= 8)) {
	echo "Invalid ranking id";
	exit;
}

function aasort (&$array, $key) {
	$sorter=array();
	$ret=array();
	reset($array);
	foreach ($array as $ii => $va) {
		$sorter[$ii]=$va[$key];
	}
	asort($sorter);
	foreach ($sorter as $ii => $va) {
		$ret[$ii]=$array[$ii];
	}
	$array=$ret;
}
?>

<?php
echo "<input type='hidden' id='showing_ranking_id' value='".$ranking_id."'/>";
echo "<br/><div id='project_details_wrapper'></div><br/>";
//Audio Performance
if ($ranking_id == 2) {
	//testcase_item_id for each rank
	$nbIDs = array(37,38,39,40);
	$wbIDs = array(41,42,43,44);

	//get NB RANKING for each project with captured data for nb
	$sqlSELECT = "
    SELECT pItems.project_id, 
           v.display_name AS vendor_name, 
           p.project_name, 
           AVG(pItems.captured_data) AS avg_score, 
           FIND_IN_SET(AVG(pItems.captured_data), (
               SELECT GROUP_CONCAT(DISTINCT avg_score ORDER BY avg_score)
               FROM (
                   SELECT project_id, AVG(captured_data) AS avg_score
                   FROM score_project_items
                   WHERE testcase_item_id IN (?, ?, ?, ?)
                   GROUP BY project_id
               ) AS nb_avg
           )) AS `rank`
    FROM score_project_items AS pItems
    LEFT JOIN projects AS p ON p.project_id = pItems.project_id
    LEFT JOIN vendors AS v ON v.vendor_id = p.vendor_id
    WHERE pItems.testcase_item_id IN (?, ?, ?, ?)
    GROUP BY pItems.project_id, v.display_name, p.project_name
    ORDER BY `rank`";

	$selectParams = array_merge($nbIDs,$nbIDs);
	$selectParamsType = str_repeat("i", count($selectParams));

	$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
	$rows = $result->findAll();
	$nb_rank = array();
	foreach($rows as $row){
		if (!is_array($nb_rank[$row['rank']]) ) {
			$nb_rank[$row['rank']] = array();
		}
		array_push($nb_rank[$row['rank']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name']));
	}
	
	//get WB RANKING for each project with captured data for nb
	$sqlSELECT = "
    SELECT 
			pItems.project_id, 
			v.display_name AS vendor_name, 
			p.project_name, 
			AVG(pItems.captured_data), 
			FIND_IN_SET(AVG(pItems.captured_data), (
				SELECT GROUP_CONCAT(DISTINCT avg_score)
				FROM (
					SELECT project_id, AVG(captured_data) AS avg_score
					FROM score_project_items
					WHERE testcase_item_id IN (?, ?, ?, ?)
					GROUP BY project_id
					ORDER BY avg_score DESC
				) AS nb_avg
			)) AS `rank`
    FROM score_project_items AS pItems
    LEFT JOIN projects AS p ON p.project_id = pItems.project_id
    LEFT JOIN vendors AS v ON v.vendor_id = p.vendor_id
    WHERE pItems.testcase_item_id IN (?, ?, ?, ?)
    GROUP BY pItems.project_id
    ORDER BY `rank`";

	$selectParams = array_merge($wbIDs,$wbIDs);
	$selectParamsType = str_repeat("i", count($selectParams));

	$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
	$rows = $result->findAll();
	$wb_rank = array();
	foreach($rows as $row){
		if (!is_array($wb_rank[$row['rank']]) ) {
			$wb_rank[$row['rank']] = array();
		}
		array_push($wb_rank[$row['rank']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name']));
	}
	
	//actual ranking table
	echo "<table border='1' style='border-collapse: collapse;'>";
	echo "<tr>";
		echo "<th colspan='3' style='text-align: center;'>Audio Performance</th>";
	echo "</tr>";
	
	echo "</tr>";
	echo "<tr>";
		echo "<th>Ranking</th>";
		echo "<th>HD Voice</th>";
		echo "<th>Standard Voice</th>";
	echo "</tr>";
	
	$rank_length = max(count($nb_rank),count($wb_rank));
	$current_rank = 1;
	while($current_rank <= $rank_length) {
		echo "<tr><td>". $current_rank."</td>";
		
		//WB
		echo "<td>";
			//get all projects in this rank
			if(is_array($wb_rank[$current_rank])) {
				foreach($wb_rank[$current_rank] AS $proArr) {
					echo "<div id='score_project_details-".$proArr['project_id']."' style='cursor:pointer;color: #49166D;'>". $proArr['vendor_name'].' '.$proArr['project_name'] ."</div>";
				}
			}
		echo "</td>";
		
		//NB
		echo "<td>";
			//get all projects in this rank
			if(is_array($nb_rank[$current_rank])) {
				foreach($nb_rank[$current_rank] AS $proArr) {
					echo "<div id='score_project_details-".$proArr['project_id']."' style='cursor:pointer;color: #49166D;'>". $proArr['vendor_name'].' '.$proArr['project_name'] ."</div>";
				}
			}
		echo "</td>";
		
		echo "</tr>";
		$current_rank++;
	}
	echo "</table>";
}
elseif ($ranking_id == 3) { //registration performance (ROAM)
	//testcase_item_id for each rank
	$lteIDs = array(50, 48, 51);
	$umtsIDs = array(54, 56, 55);

	//get LTE RANKING for each project with captured data for LTE
	$sqlSELECT = "
			SELECT 
					pItems.project_id,
					v.`display_name` AS vendor_name,
					p.project_name,
					AVG(pItems.captured_data) AS avg_captured_data,
					FIND_IN_SET(
							AVG(pItems.captured_data),
							(
									SELECT GROUP_CONCAT(DISTINCT avg_score)
									FROM (
											SELECT project_id, AVG(captured_data) AS avg_score
											FROM score_project_items
											WHERE testcase_item_id IN (" . implode(",", array_fill(0, count($lteIDs), '?')) . ")
											GROUP BY project_id
											ORDER BY avg_score DESC
									) AS nb_avg
							)
					) AS `rank`
			FROM score_project_items AS pItems
			LEFT JOIN projects AS p ON p.`project_id` = pItems.`project_id`
			LEFT JOIN vendors AS v ON v.`vendor_id` = p.`vendor_id`
			WHERE pItems.testcase_item_id IN (" . implode(",", array_fill(0, count($lteIDs), '?')) . ")
			GROUP BY pItems.`project_id`
			ORDER BY `rank`
	";

	$sqlParams = array_merge($lteIDs, $lteIDs); // Parameters for the IN clause in the subquery and main query
	$sqlParamsType = str_repeat('i', count($lteIDs) * 2); // All parameters are integers

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	
	$lte_rank = array();
	
	while($row = $result->findOne()){
		if (!is_array($lte_rank[$row['rank']]) ) {
			$lte_rank[$row['rank']] = array();
		}
		array_push($lte_rank[$row['rank']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name']));
	}
	
	//get UMTS RANKING for each project with captured data for UMTS
	// Convert the array of UMTS IDs to a string with placeholders for prepared statement
		$placeholders = implode(",", array_fill(0, count($umtsIDs), '?'));

		//get UMTS RANKING for each project with captured data for UMTS
		$sqlSELECT = "
				SELECT 
						pItems.project_id, 
						v.`display_name` AS vendor_name, 
						p.project_name, 
						AVG(pItems.captured_data),
						FIND_IN_SET(
								AVG(pItems.captured_data), 
								(
										SELECT 
												GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT 
														project_id, 
														AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score
										) AS nb_avg
								)
						) AS `rank`
				FROM score_project_items AS pItems
				LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
				LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
				WHERE pItems.testcase_item_id IN ($placeholders)
				GROUP BY pItems.`project_id`
				ORDER BY `rank`
		";

		$sqlParams = array_merge($umtsIDs, $umtsIDs); // Combine UMTS IDs for both usages in the query
		$sqlParamsType = str_repeat("i", count($umtsIDs) * 2); // 'i' for integers, repeated twice the number of UMTS IDs

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

		$umts_rank = array();

		$rows = $result->findAll();  // Fetch all rows at once
		foreach ($rows as $row) {
			if (!is_array($umts_rank[$row['rank']])) {
					$umts_rank[$row['rank']] = array();
			}
			array_push($umts_rank[$row['rank']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name']));
		}
	
	//actual ranking table
	echo "<table border='1' style='border-collapse: collapse;'>";
	echo "<tr>";
		echo "<th colspan='3' style='text-align: center;'>Registration Performance</th>";
	echo "</tr>";
	
	echo "</tr>";
	echo "<tr>";
		echo "<th>Ranking</th>";
		echo "<th>UMTS</th>";
		echo "<th>LTE</th>";
	echo "</tr>";
	
	$rank_length = max(count($lte_rank),count($umts_rank));
	$current_rank = 1;
	while($current_rank <= $rank_length) {
		echo "<tr><td>". $current_rank."</td>";
		
		//UMTS
		echo "<td>";
			//get all projects in this rank
			if(is_array($umts_rank[$current_rank])) {
				foreach($umts_rank[$current_rank] AS $proArr) {
					echo "<div id='score_project_details-".$proArr['project_id']."' style='cursor:pointer;color: #49166D;'>". $proArr['vendor_name'].' '.$proArr['project_name'] ."</div>";
				}
			}
		echo "</td>";
		
		//LTE
		echo "<td>";
			//get all projects in this rank
			if(is_array($lte_rank[$current_rank])) {
				foreach($lte_rank[$current_rank] AS $proArr) {
					echo "<div id='score_project_details-".$proArr['project_id']."' style='cursor:pointer;color: #49166D;'>". $proArr['vendor_name'].' '.$proArr['project_name'] ."</div>";
				}
			}
		echo "</td>";
		
		echo "</tr>";
		$current_rank++;
	}
	echo "</table>";
}
elseif ($ranking_id == 1) { //antenna performance
	//testcase_item_id for each rank
	
	/********************#UMTS free space START *********************/
	$umts_freespace_1900_TRP_IDs = array(28,29,30);
	$umts_freespace_1900_TIS_IDs = array(10,11,12);
	$umts_freespace_850_TRP_IDs = array(19,20,21);
	$umts_freespace_850_TIS_IDs = array(1,2,3);
	
	//get UMTS 850/1900 TRP RANKING for each project with captured data for UMTS
	// Prepare placeholders for IN statement
	$umtsIDs = array_merge($umts_freespace_1900_TRP_IDs, $umts_freespace_850_TRP_IDs);
	$placeholders = implode(",", array_fill(0, count($umtsIDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data),
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($umtsIDs, $umtsIDs);
	$sqlParamsType = str_repeat("i", count($umtsIDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$umts_freespace_TRP_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($umts_freespace_TRP_rank[$row['project_id']]) OR !is_array($umts_freespace_TRP_rank[$row['project_id']]) ) {
					$umts_freespace_TRP_rank[$row['project_id']] = array();
			}
			array_push($umts_freespace_TRP_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//get UMTS 850/1900 TIS RANKING for each project with captured data for UMTS
	// Prepare placeholders for IN statement
	$umtsIDs = array_merge($umts_freespace_1900_TIS_IDs, $umts_freespace_850_TIS_IDs);
	$placeholders = implode(",", array_fill(0, count($umtsIDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data),
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($umtsIDs, $umtsIDs);
	$sqlParamsType = str_repeat("i", count($umtsIDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$umts_freespace_TIS_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($umts_freespace_TIS_rank[$row['project_id']]) OR !is_array($umts_freespace_TIS_rank[$row['project_id']]) ) {
					$umts_freespace_TIS_rank[$row['project_id']] = array();
			}
			array_push($umts_freespace_TIS_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//calculate avg for UMTS by avg the ranking for 1900/850 TRP/ 1900/850 TIS
	#get all project ids into one array
	$all_projects = array_merge(array_keys($umts_freespace_TRP_rank),array_keys($umts_freespace_TIS_rank));
	$all_projects = array_unique($all_projects);
	$umts_freespace_avg = array();
	#get UMTS avg for each project
	foreach($all_projects AS $project_id) {
		$arr = array();
		if (isset($umts_freespace_TRP_rank[$project_id])) {
			array_push($arr,$umts_freespace_TRP_rank[$project_id][0]['rank']);
			$umts_freespace_avg[$project_id]['1900_TRP'] = $umts_freespace_TRP_rank[$project_id][0]['rank'];
		}
			
		if (isset($umts_freespace_TIS_rank[$project_id]))
			array_push($arr,$umts_freespace_TIS_rank[$project_id][0]['rank']);
			$umts_freespace_avg[$project_id]['1900_TIS'] = $umts_freespace_TIS_rank[$project_id][0]['rank'];
			
		$umts_freespace_avg[$project_id]['project_id'] = $project_id;
		$umts_freespace_avg[$project_id]['avg'] = array_sum($arr)/count($arr);
		
		#get project name
		#TRP
		if (isset($umts_freespace_TRP_rank[$project_id])) {
			$umts_freespace_avg[$project_id]['vendor_name'] = $umts_freespace_TRP_rank[$project_id][0]['vendor_name'];
			$umts_freespace_avg[$project_id]['project_name'] = $umts_freespace_TRP_rank[$project_id][0]['project_name'];
		}
		
		if (!isset($umts_freespace_avg[$project_id]['project_name']) OR $umts_freespace_avg[$project_id]['project_name']=='') {
			#TIS
			$umts_freespace_avg[$project_id]['vendor_name'] = $umts_freespace_TIS_rank[$project_id][0]['vendor_name'];
			$umts_freespace_avg[$project_id]['project_name'] = $umts_freespace_TIS_rank[$project_id][0]['project_name'];
		}
	}
	
	//multi-dimentional array sort by 'avg'
	aasort($umts_freespace_avg,"avg");
	$rank_score = array();
	$rank_count = 1;
	foreach($umts_freespace_avg AS $id=>$data) {
		if (!in_array($data['avg'],$rank_score)) {
			$rank_score[$rank_count] = $data['avg'];
			$rank_count++;
		}
	}
	/********************#UMTS free space END *********************/

	/********************#UMTS BHH START *********************/
	$umts_BHH_1900_TRP_IDs = array(430,431,432,433,434,435);
	$umts_BHH_1900_TIS_IDs = array(424,425,426,427,428,429);
	$umts_BHH_850_TRP_IDs = array(442,443,444,445,446,447);
	$umts_BHH_850_TIS_IDs = array(436,437,438,439,440,441);
	
	//get UMTS 850/1900 TRP RANKING for each project with captured data for UMTS
	// Prepare placeholders for IN statement
	$umtsIDs = array_merge($umts_BHH_1900_TRP_IDs, $umts_BHH_850_TRP_IDs);
	$placeholders = implode(",", array_fill(0, count($umtsIDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data),
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($umtsIDs, $umtsIDs);
	$sqlParamsType = str_repeat("i", count($umtsIDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$umts_BHH_TRP_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($umts_BHH_TRP_rank[$row['project_id']]) OR !is_array($umts_BHH_TRP_rank[$row['project_id']])) {
					$umts_BHH_TRP_rank[$row['project_id']] = array();
			}
			array_push($umts_BHH_TRP_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//get UMTS 850/1900 TIS RANKING for each project with captured data for UMTS
	// Prepare placeholders for IN statement
	$umtsIDs = array_merge($umts_BHH_1900_TIS_IDs, $umts_BHH_850_TIS_IDs);
	$placeholders = implode(",", array_fill(0, count($umtsIDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data),
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($umtsIDs, $umtsIDs);
	$sqlParamsType = str_repeat("i", count($umtsIDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$umts_BHH_TIS_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($umts_BHH_TIS_rank[$row['project_id']]) OR !is_array($umts_BHH_TIS_rank[$row['project_id']])) {
					$umts_BHH_TIS_rank[$row['project_id']] = array();
			}
			array_push($umts_BHH_TIS_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//calculate avg for UMTS by avg the ranking for 1900TRP/1900TIS/850TRP/850TIS
	#get all project ids into one array
	$all_projects = array_merge(array_keys($umts_BHH_TRP_rank),array_keys($umts_BHH_TIS_rank));
	$all_projects = array_unique($all_projects);
	$umts_BHH_avg = array();
	#get UMTS avg for each project
	foreach($all_projects AS $project_id) {
		$arr = array();
		if (isset($umts_BHH_TRP_rank[$project_id])) {
			array_push($arr,$umts_BHH_TRP_rank[$project_id][0]['rank']);
			$umts_BHH_avg[$project_id]['1900_TRP'] = $umts_BHH_TRP_rank[$project_id][0]['rank'];
		}
			
		if (isset($umts_BHH_TIS_rank[$project_id]))
			array_push($arr,$umts_BHH_TIS_rank[$project_id][0]['rank']);
			$umts_BHH_avg[$project_id]['1900_TIS'] = $umts_BHH_TIS_rank[$project_id][0]['rank'];
			
		$umts_BHH_avg[$project_id]['project_id'] = $project_id;
		$umts_BHH_avg[$project_id]['avg'] = array_sum($arr)/count($arr);
		
		#get project name 
		#TRP
		if (isset($umts_BHH_TRP_rank[$project_id])) {
			$umts_BHH_avg[$project_id]['vendor_name'] = $umts_BHH_TRP_rank[$project_id][0]['vendor_name'];
			$umts_BHH_avg[$project_id]['project_name'] = $umts_BHH_TRP_rank[$project_id][0]['project_name'];
		}
		
		if (!isset($umts_BHH_avg[$project_id]['project_name']) OR $umts_BHH_avg[$project_id]['project_name']=='') {
			#TIS
			$umts_BHH_avg[$project_id]['vendor_name'] = $umts_BHH_TIS_rank[$project_id][0]['vendor_name'];
			$umts_BHH_avg[$project_id]['project_name'] = $umts_BHH_TIS_rank[$project_id][0]['project_name'];
		}
	}
	
	//multi-dimentional array sort by 'avg'
	aasort($umts_BHH_avg,"avg");
	$rank_score = array();
	$rank_count = 1;
	foreach($umts_BHH_avg AS $id=>$data) {
		if (!in_array($data['avg'],$rank_score)) {
			$rank_score[$rank_count] = $data['avg'];
			$rank_count++;
		}
	}
	/********************#UMTS BHH END *********************/
	
	/********************#UMTS BHHR START *********************/
	$umts_BHHR_1900_TRP_IDs = array(431,433,435);
	$umts_BHHR_1900_TIS_IDs = array(425,427,429);
	$umts_BHHR_850_TRP_IDs = array(443,445,447);
	$umts_BHHR_850_TIS_IDs = array(437,439,441);
	
	//get UMTS TRP RANKING for each project with captured data for UMTS
	// Prepare placeholders for IN statement
	$umtsIDs = array_merge($umts_BHHR_1900_TRP_IDs, $umts_BHHR_850_TRP_IDs);
	$placeholders = implode(",", array_fill(0, count($umtsIDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data),
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($umtsIDs, $umtsIDs);
	$sqlParamsType = str_repeat("i", count($umtsIDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$umts_BHHR_TRP_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($umts_BHHR_TRP_rank[$row['project_id']]) OR !is_array($umts_BHHR_TRP_rank[$row['project_id']])) {
					$umts_BHHR_TRP_rank[$row['project_id']] = array();
			}
			array_push($umts_BHHR_TRP_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}

	//get UMTS TIS RANKING for each project with captured data for UMTS
	// Prepare placeholders for IN statement
	$umtsIDs = array_merge($umts_BHHR_1900_TIS_IDs, $umts_BHHR_850_TIS_IDs);
	$placeholders = implode(",", array_fill(0, count($umtsIDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($umtsIDs, $umtsIDs);
	$sqlParamsType = str_repeat("i", count($umtsIDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$umts_BHHR_TIS_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($umts_BHHR_TIS_rank[$row['project_id']]) OR !is_array($umts_BHHR_TIS_rank[$row['project_id']])) {
					$umts_BHHR_TIS_rank[$row['project_id']] = array();
			}
			array_push($umts_BHHR_TIS_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//calculate avg for UMTS by avg the ranking for 1900TRP/1900TIS/850TRP/850TIS
	#get all project ids into one array
	$all_projects = array_merge(array_keys($umts_BHHR_TRP_rank),array_keys($umts_BHHR_TIS_rank));
	$all_projects = array_unique($all_projects);
	$umts_BHHR_avg = array();
	#get UMTS avg for each project
	foreach($all_projects AS $project_id) {
		$arr = array();
		if (isset($umts_BHHR_TRP_rank[$project_id])) {
			array_push($arr,$umts_BHHR_TRP_rank[$project_id][0]['rank']);
			$umts_BHHR_avg[$project_id]['1900_TRP'] = $umts_BHHR_TRP_rank[$project_id][0]['rank'];
		}
			
		if (isset($umts_BHHR_TIS_rank[$project_id])) {
			array_push($arr,$umts_BHHR_TIS_rank[$project_id][0]['rank']);
			$umts_BHHR_avg[$project_id]['1900_TIS'] = $umts_BHHR_TIS_rank[$project_id][0]['rank'];
		}
		$umts_BHHR_avg[$project_id]['project_id'] = $project_id;
		$umts_BHHR_avg[$project_id]['avg'] = array_sum($arr)/count($arr);
		
		# get project name
		# TRP
		if (isset($umts_BHHR_TRP_rank[$project_id])) {
			$umts_BHHR_avg[$project_id]['vendor_name'] = $umts_BHHR_TRP_rank[$project_id][0]['vendor_name'];
			$umts_BHHR_avg[$project_id]['project_name'] = $umts_BHHR_TRP_rank[$project_id][0]['project_name'];
		}
		
		if (!isset($umts_BHHR_avg[$project_id]['project_name']) OR $umts_BHHR_avg[$project_id]['project_name'] == '') {
			# TIS
			$umts_BHHR_avg[$project_id]['vendor_name'] = $umts_BHHR_TIS_rank[$project_id][0]['vendor_name'];
			$umts_BHHR_avg[$project_id]['project_name'] = $umts_BHHR_TIS_rank[$project_id][0]['project_name'];
		}
	}
	
	//multi-dimentional array sort by 'avg'
	aasort($umts_BHHR_avg,"avg");
	$rank_score = array();
	$rank_count = 1;
	foreach($umts_BHHR_avg AS $id=>$data) {
		if (!in_array($data['avg'],$rank_score)) {
			$rank_score[$rank_count] = $data['avg'];
			$rank_count++;
		}
	}
	/********************#UMTS BHHR END *********************/
	
	/********************#UMTS HL/HR START *********************/
	$umts_HLHR_1900_TRP_IDs = array(474,475,476,477,478,479);
	$umts_HLHR_1900_TIS_IDs = array(468,469,470,471,472,473);
	$umts_HLHR_850_TRP_IDs = array(462,463,464,465,466,467);
	$umts_HLHR_850_TIS_IDs = array(456,457,458,459,460,461);
	
	//get UMTS TRP RANKING for each project with captured data for UMTS
	// Prepare placeholders for IN statement
	$umtsIDs = array_merge($umts_HLHR_1900_TRP_IDs, $umts_HLHR_850_TRP_IDs);
	$placeholders = implode(",", array_fill(0, count($umtsIDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data),
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($umtsIDs, $umtsIDs);
	$sqlParamsType = str_repeat("i", count($umtsIDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$umts_HLHR_TRP_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($umts_HLHR_TRP_rank[$row['project_id']]) OR !is_array($umts_HLHR_TRP_rank[$row['project_id']])) {
					$umts_HLHR_TRP_rank[$row['project_id']] = array();
			}
			array_push($umts_HLHR_TRP_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}

	//get UMTS TIS RANKING for each project with captured data for UMTS
	// Prepare placeholders for IN statement
	$umtsIDs = array_merge($umts_HLHR_1900_TIS_IDs, $umts_HLHR_850_TIS_IDs);
	$placeholders = implode(",", array_fill(0, count($umtsIDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($umtsIDs, $umtsIDs);
	$sqlParamsType = str_repeat("i", count($umtsIDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$umts_HLHR_TIS_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($umts_HLHR_TIS_rank[$row['project_id']]) OR !is_array($umts_HLHR_TIS_rank[$row['project_id']])) {
					$umts_HLHR_TIS_rank[$row['project_id']] = array();
			}
			array_push($umts_HLHR_TIS_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//calculate avg for UMTS by avg the ranking for 1900TRP/1900TIS/850TRP/850TIS
	#get all project ids into one array
	$all_projects = array_merge(array_keys($umts_HLHR_TRP_rank),array_keys($umts_HLHR_TIS_rank));
	$all_projects = array_unique($all_projects);
	$umts_HLHR_avg = array();
	#get UMTS avg for each project
	foreach($all_projects AS $project_id) {
		$arr = array();
		if (isset($umts_HLHR_TRP_rank[$project_id])) {
			array_push($arr,$umts_HLHR_TRP_rank[$project_id][0]['rank']);
			$umts_HLHR_avg[$project_id]['1900_TRP'] = $umts_HLHR_TRP_rank[$project_id][0]['rank'];
		}
			
		if (isset($umts_HLHR_TIS_rank[$project_id]))
			array_push($arr,$umts_HLHR_TIS_rank[$project_id][0]['rank']);
			$umts_HLHR_avg[$project_id]['1900_TIS'] = $umts_HLHR_TIS_rank[$project_id][0]['rank'];
			
		$umts_HLHR_avg[$project_id]['project_id'] = $project_id;
		$umts_HLHR_avg[$project_id]['avg'] = array_sum($arr)/count($arr);
		
		# get project name
		# TRP
		if (isset($umts_HLHR_TRP_rank[$project_id])) {
			$umts_HLHR_avg[$project_id]['vendor_name'] = $umts_HLHR_TRP_rank[$project_id][0]['vendor_name'];
			$umts_HLHR_avg[$project_id]['project_name'] = $umts_HLHR_TRP_rank[$project_id][0]['project_name'];
		}
		
		if (!isset($umts_HLHR_avg[$project_id]['project_name']) OR $umts_HLHR_avg[$project_id]['project_name'] == '') {
			# TIS
			$umts_HLHR_avg[$project_id]['vendor_name'] = $umts_HLHR_TIS_rank[$project_id][0]['vendor_name'];
			$umts_HLHR_avg[$project_id]['project_name'] = $umts_HLHR_TIS_rank[$project_id][0]['project_name'];
		}
	}
	
	//multi-dimentional array sort by 'avg'
	aasort($umts_HLHR_avg,"avg");
	$rank_score = array();
	$rank_count = 1;
	foreach($umts_HLHR_avg AS $id=>$data) {
		if (!in_array($data['avg'],$rank_score)) {
			$rank_score[$rank_count] = $data['avg'];
			$rank_count++;
		}
	}
	/********************#UMTS HL/HR END *********************/
	
	/********************#UMTS HR START *********************/
	$umts_HR_1900_TRP_IDs = array(475,477,479);
	$umts_HR_1900_TIS_IDs = array(469,471,473);
	$umts_HR_850_TRP_IDs = array(463,465,467);
	$umts_HR_850_TIS_IDs = array(457,459,461);
	
	//get UMTS TRP RANKING for each project with captured data for UMTS
	// Prepare placeholders for IN statement
	$umtsIDs = array_merge($umts_HR_1900_TRP_IDs, $umts_HR_850_TRP_IDs);
	$placeholders = implode(",", array_fill(0, count($umtsIDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($umtsIDs, $umtsIDs);
	$sqlParamsType = str_repeat("i", count($umtsIDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$umts_HR_TRP_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($umts_HR_TRP_rank[$row['project_id']]) OR !is_array($umts_HR_TRP_rank[$row['project_id']])) {
					$umts_HR_TRP_rank[$row['project_id']] = array();
			}
			array_push($umts_HR_TRP_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//get UMTS TIS RANKING for each project with captured data for UMTS
	// Prepare placeholders for IN statement
	$umtsIDs = array_merge($umts_HR_1900_TIS_IDs, $umts_HR_850_TIS_IDs);
	$placeholders = implode(",", array_fill(0, count($umtsIDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data),
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($umtsIDs, $umtsIDs);
	$sqlParamsType = str_repeat("i", count($umtsIDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$umts_HR_TIS_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($umts_HR_TIS_rank[$row['project_id']]) OR !is_array($umts_HR_TIS_rank[$row['project_id']])) {
					$umts_HR_TIS_rank[$row['project_id']] = array();
			}
			array_push($umts_HR_TIS_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}

	//calculate avg for UMTS by avg the ranking for 1900TRP/1900TIS/850TRP/850TIS
	#get all project ids into one array
	$all_projects = array_merge(array_keys($umts_HR_TRP_rank),array_keys($umts_HR_TIS_rank));
	$all_projects = array_unique($all_projects);
	$umts_HR_avg = array();
	#get UMTS avg for each project
	foreach($all_projects AS $project_id) {
		$arr = array();
		if (isset($umts_HR_TRP_rank[$project_id])) {
			array_push($arr,$umts_HR_TRP_rank[$project_id][0]['rank']);
			$umts_HR_avg[$project_id]['1900_TRP'] = $umts_HR_TRP_rank[$project_id][0]['rank'];
		}
			
		if (isset($umts_HR_TIS_rank[$project_id]))
			array_push($arr,$umts_HR_TIS_rank[$project_id][0]['rank']);
			$umts_HR_avg[$project_id]['1900_TIS'] = $umts_HR_TIS_rank[$project_id][0]['rank'];
			
		$umts_HR_avg[$project_id]['project_id'] = $project_id;
		$umts_HR_avg[$project_id]['avg'] = array_sum($arr)/count($arr);
		
		# get project name
		#  TRP
		$umts_HR_avg[$project_id]['vendor_name'] = $umts_HR_TRP_rank[$project_id][0]['vendor_name'];
		$umts_HR_avg[$project_id]['project_name'] = $umts_HR_TRP_rank[$project_id][0]['project_name'];
		
		if ($umts_HR_avg[$project_id]['project_name'] =='') {
			#  TIS
			$umts_HR_avg[$project_id]['vendor_name'] = $umts_HR_TIS_rank[$project_id][0]['vendor_name'];
			$umts_HR_avg[$project_id]['project_name'] = $umts_HR_TIS_rank[$project_id][0]['project_name'];
		}
	}
	
	//multi-dimentional array sort by 'avg'
	aasort($umts_HR_avg,"avg");
	$rank_score = array();
	$rank_count = 1;
	foreach($umts_HR_avg AS $id=>$data) {
		if (!in_array($data['avg'],$rank_score)) {
			$rank_score[$rank_count] = $data['avg'];
			$rank_count++;
		}
	}
	/********************#UMTS HR END *********************/
	
	/********************#LTE free space START *********************/
	$LTE_freespace_band4_TRP_IDs = array(380,381,382);
	$LTE_freespace_band4_TIS_IDs = array(371,372,373);
	
	//get LTE band4 TRP RANKING for each project with captured data for LTE
	// Prepare placeholders for IN statement
	$placeholders = implode(",", array_fill(0, count($LTE_freespace_band4_TRP_IDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($LTE_freespace_band4_TRP_IDs, $LTE_freespace_band4_TRP_IDs);
	$sqlParamsType = str_repeat("i", count($LTE_freespace_band4_TRP_IDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$LTE_freespace_band4_TRP_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($LTE_freespace_band4_TRP_rank[$row['project_id']]) OR !is_array($LTE_freespace_band4_TRP_rank[$row['project_id']])) {
					$LTE_freespace_band4_TRP_rank[$row['project_id']] = array();
			}
			array_push($LTE_freespace_band4_TRP_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//get LTE band4 TIS RANKING for each project with captured data for LTE
	// Prepare placeholders for IN statement
	$placeholders = implode(",", array_fill(0, count($LTE_freespace_band4_TIS_IDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($LTE_freespace_band4_TIS_IDs, $LTE_freespace_band4_TIS_IDs);
	$sqlParamsType = str_repeat("i", count($LTE_freespace_band4_TIS_IDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$LTE_freespace_band4_TIS_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($LTE_freespace_band4_TIS_rank[$row['project_id']]) OR !is_array($LTE_freespace_band4_TIS_rank[$row['project_id']])) {
					$LTE_freespace_band4_TIS_rank[$row['project_id']] = array();
			}
			array_push($LTE_freespace_band4_TIS_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//calculate avg for LTE by avg the ranking for band4TRP/band4TIS/850TRP/850TIS
	#get all project ids into one array
	$all_projects = array_merge(array_keys($LTE_freespace_band4_TRP_rank),array_keys($LTE_freespace_band4_TIS_rank));
	$all_projects = array_unique($all_projects);
	$LTE_freespace_avg = array();
	#get LTE avg for each project
	foreach($all_projects AS $project_id) {
		$arr = array();
		if (isset($LTE_freespace_band4_TRP_rank[$project_id])) {
			array_push($arr,$LTE_freespace_band4_TRP_rank[$project_id][0]['rank']);
			$LTE_freespace_avg[$project_id]['band4_TRP'] = $LTE_freespace_band4_TRP_rank[$project_id][0]['rank'];
		}
			
		if (isset($LTE_freespace_band4_TIS_rank[$project_id])) {
			array_push($arr,$LTE_freespace_band4_TIS_rank[$project_id][0]['rank']);
			$LTE_freespace_avg[$project_id]['band4_TIS'] = $LTE_freespace_band4_TIS_rank[$project_id][0]['rank'];
		}
		$LTE_freespace_avg[$project_id]['project_id'] = $project_id;
		$LTE_freespace_avg[$project_id]['avg'] = array_sum($arr)/count($arr);
		
		# get project name
		# band4 TRP
		$LTE_freespace_avg[$project_id]['vendor_name'] = $LTE_freespace_band4_TRP_rank[$project_id][0]['vendor_name'];
		$LTE_freespace_avg[$project_id]['project_name'] = $LTE_freespace_band4_TRP_rank[$project_id][0]['project_name'];
		
		if ($LTE_freespace_avg[$project_id]['project_name'] == '') {
			#band4 TIS
			$LTE_freespace_avg[$project_id]['vendor_name'] = $LTE_freespace_band4_TIS_rank[$project_id][0]['vendor_name'];
			$LTE_freespace_avg[$project_id]['project_name'] = $LTE_freespace_band4_TIS_rank[$project_id][0]['project_name'];
		}
	}
	
	//multi-dimentional array sort by 'avg'
	aasort($LTE_freespace_avg,"avg");
	$rank_score = array();
	$rank_count = 1;
	foreach($LTE_freespace_avg AS $id=>$data) {
		if (!in_array($data['avg'],$rank_score)) {
			$rank_score[$rank_count] = $data['avg'];
			$rank_count++;
		}
	}
	/********************#LTE free space END *********************/
	
	/********************#LTE BHH START *********************/
	$LTE_BHH_band4_TRP_IDs = array(383,384,385,386,387,388);
	$LTE_BHH_band4_TIS_IDs = array(374,375,376,377,378,379);
	
	//get LTE band4 TRP RANKING for each project with captured data for LTE
	// Prepare placeholders for IN statement
	$placeholders = implode(",", array_fill(0, count($LTE_BHH_band4_TRP_IDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($LTE_BHH_band4_TRP_IDs, $LTE_BHH_band4_TRP_IDs);
	$sqlParamsType = str_repeat("i", count($LTE_BHH_band4_TRP_IDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$LTE_BHH_band4_TRP_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($LTE_BHH_band4_TRP_rank[$row['project_id']]) OR !is_array($LTE_BHH_band4_TRP_rank[$row['project_id']])) {
					$LTE_BHH_band4_TRP_rank[$row['project_id']] = array();
			}
			array_push($LTE_BHH_band4_TRP_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//get LTE band4 TIS RANKING for each project with captured data for LTE
	// Prepare placeholders for IN statement
	$placeholders = implode(",", array_fill(0, count($LTE_BHH_band4_TIS_IDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($LTE_BHH_band4_TIS_IDs, $LTE_BHH_band4_TIS_IDs);
	$sqlParamsType = str_repeat("i", count($LTE_BHH_band4_TIS_IDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$LTE_BHH_band4_TIS_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($LTE_BHH_band4_TIS_rank[$row['project_id']]) OR !is_array($LTE_BHH_band4_TIS_rank[$row['project_id']])) {
					$LTE_BHH_band4_TIS_rank[$row['project_id']] = array();
			}
			array_push($LTE_BHH_band4_TIS_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//calculate avg for LTE by avg the ranking for band4TRP/band4TIS/850TRP/850TIS
	#get all project ids into one array
	$all_projects = array_merge(array_keys($LTE_BHH_band4_TRP_rank),array_keys($LTE_BHH_band4_TIS_rank));
	$all_projects = array_unique($all_projects);
	$LTE_BHH_avg = array();
	#get LTE avg for each project
	foreach($all_projects AS $project_id) {
		$arr = array();
		if (isset($LTE_BHH_band4_TRP_rank[$project_id])) {
			array_push($arr,$LTE_BHH_band4_TRP_rank[$project_id][0]['rank']);
			$LTE_BHH_avg[$project_id]['band4_TRP'] = $LTE_BHH_band4_TRP_rank[$project_id][0]['rank'];
		}
			
		if (isset($LTE_BHH_band4_TIS_rank[$project_id])) {
			array_push($arr,$LTE_BHH_band4_TIS_rank[$project_id][0]['rank']);
			$LTE_BHH_avg[$project_id]['band4_TIS'] = $LTE_BHH_band4_TIS_rank[$project_id][0]['rank'];
		}
		$LTE_BHH_avg[$project_id]['project_id'] = $project_id;
		$LTE_BHH_avg[$project_id]['avg'] = array_sum($arr)/count($arr);
		
		#get project name
		#band4 TRP
		$LTE_BHH_avg[$project_id]['vendor_name'] = $LTE_BHH_band4_TRP_rank[$project_id][0]['vendor_name'];
		$LTE_BHH_avg[$project_id]['project_name'] = $LTE_BHH_band4_TRP_rank[$project_id][0]['project_name'];
		
		if ($LTE_BHH_avg[$project_id]['project_name']=='') {
			#band4 TIS
			$LTE_BHH_avg[$project_id]['vendor_name'] = $LTE_BHH_band4_TIS_rank[$project_id][0]['vendor_name'];
			$LTE_BHH_avg[$project_id]['project_name'] = $LTE_BHH_band4_TIS_rank[$project_id][0]['project_name'];
		}
	}
	
	//multi-dimentional array sort by 'avg'
	aasort($LTE_BHH_avg,"avg");
	$rank_score = array();
	$rank_count = 1;
	foreach($LTE_BHH_avg AS $id=>$data) {
		if (!in_array($data['avg'],$rank_score)) {
			$rank_score[$rank_count] = $data['avg'];
			$rank_count++;
		}
	}
	/********************#LTE BHH END *********************/
	
	/********************#LTE BHHR START *********************/
	$LTE_BHHR_band4_TRP_IDs = array(384,386,388);
	$LTE_BHHR_band4_TIS_IDs = array(375,377,379);
	
	//get LTE band4 TRP RANKING for each project with captured data for LTE
	// Prepare placeholders for IN statement
	$placeholders = implode(",", array_fill(0, count($LTE_BHHR_band4_TRP_IDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($LTE_BHHR_band4_TRP_IDs, $LTE_BHHR_band4_TRP_IDs);
	$sqlParamsType = str_repeat("i", count($LTE_BHHR_band4_TRP_IDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$LTE_BHHR_band4_TRP_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($LTE_BHHR_band4_TRP_rank[$row['project_id']]) OR !is_array($LTE_BHHR_band4_TRP_rank[$row['project_id']])) {
					$LTE_BHHR_band4_TRP_rank[$row['project_id']] = array();
			}
			array_push($LTE_BHHR_band4_TRP_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}

	//get LTE band4 TIS RANKING for each project with captured data for LTE
	// Prepare placeholders for IN statement
	$placeholders = implode(",", array_fill(0, count($LTE_BHHR_band4_TIS_IDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($LTE_BHHR_band4_TIS_IDs, $LTE_BHHR_band4_TIS_IDs);
	$sqlParamsType = str_repeat("i", count($LTE_BHHR_band4_TIS_IDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$LTE_BHHR_band4_TIS_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($LTE_BHHR_band4_TIS_rank[$row['project_id']]) OR !is_array($LTE_BHHR_band4_TIS_rank[$row['project_id']])) {
					$LTE_BHHR_band4_TIS_rank[$row['project_id']] = array();
			}
			array_push($LTE_BHHR_band4_TIS_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}

	//calculate avg for LTE by avg the ranking for band4TRP/band4TIS/850TRP/850TIS
	#get all project ids into one array
	$all_projects = array_merge(array_keys($LTE_BHHR_band4_TRP_rank),array_keys($LTE_BHHR_band4_TIS_rank));
	$all_projects = array_unique($all_projects);
	$LTE_BHHR_avg = array();
	#get LTE avg for each project
	foreach($all_projects AS $project_id) {
		$arr = array();
		if (isset($LTE_BHHR_band4_TRP_rank[$project_id])) {
			array_push($arr,$LTE_BHHR_band4_TRP_rank[$project_id][0]['rank']);
			$LTE_BHHR_avg[$project_id]['band4_TRP'] = $LTE_BHHR_band4_TRP_rank[$project_id][0]['rank'];
		}
			
		if (isset($LTE_BHHR_band4_TIS_rank[$project_id]))
			array_push($arr,$LTE_BHHR_band4_TIS_rank[$project_id][0]['rank']);
			$LTE_BHHR_avg[$project_id]['band4_TIS'] = $LTE_BHHR_band4_TIS_rank[$project_id][0]['rank'];
			
		$LTE_BHHR_avg[$project_id]['project_id'] = $project_id;
		$LTE_BHHR_avg[$project_id]['avg'] = array_sum($arr)/count($arr);
		
		#get project name
		# band4 TRP
		$LTE_BHHR_avg[$project_id]['vendor_name'] = $LTE_BHHR_band4_TRP_rank[$project_id][0]['vendor_name'];
		$LTE_BHHR_avg[$project_id]['project_name'] = $LTE_BHHR_band4_TRP_rank[$project_id][0]['project_name'];
		
		if ($LTE_BHHR_avg[$project_id]['project_name']=='') {
			# band4 TIS
			$LTE_BHHR_avg[$project_id]['vendor_name'] = $LTE_BHHR_band4_TIS_rank[$project_id][0]['vendor_name'];
			$LTE_BHHR_avg[$project_id]['project_name'] = $LTE_BHHR_band4_TIS_rank[$project_id][0]['project_name'];
		}
	}
	
	//multi-dimentional array sort by 'avg'
	aasort($LTE_BHHR_avg,"avg");
	$rank_score = array();
	$rank_count = 1;
	foreach($LTE_BHHR_avg AS $id=>$data) {
		if (!in_array($data['avg'],$rank_score)) {
			$rank_score[$rank_count] = $data['avg'];
			$rank_count++;
		}
	}
	/********************#LTE BHHR END *********************/
	
	/********************#LTE HL/HR START *********************/
	$LTE_HLHR_band4_TRP_IDs = array(486,487,488,489,490,491);
	$LTE_HLHR_band4_TIS_IDs = array(480,481,482,483,484,485);
	
	//get LTE band4 TRP RANKING for each project with captured data for LTE
	// Prepare placeholders for IN statement
	$placeholders = implode(",", array_fill(0, count($LTE_HLHR_band4_TRP_IDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($LTE_HLHR_band4_TRP_IDs, $LTE_HLHR_band4_TRP_IDs);
	$sqlParamsType = str_repeat("i", count($LTE_HLHR_band4_TRP_IDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$LTE_HLHR_band4_TRP_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($LTE_HLHR_band4_TRP_rank[$row['project_id']]) OR !is_array($LTE_HLHR_band4_TRP_rank[$row['project_id']])) {
					$LTE_HLHR_band4_TRP_rank[$row['project_id']] = array();
			}
			array_push($LTE_HLHR_band4_TRP_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//get LTE band4 TIS RANKING for each project with captured data for LTE
	// Prepare placeholders for IN statement
	$placeholders = implode(",", array_fill(0, count($LTE_HLHR_band4_TIS_IDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($LTE_HLHR_band4_TIS_IDs, $LTE_HLHR_band4_TIS_IDs);
	$sqlParamsType = str_repeat("i", count($LTE_HLHR_band4_TIS_IDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$LTE_HLHR_band4_TIS_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($LTE_HLHR_band4_TIS_rank[$row['project_id']]) OR !is_array($LTE_HLHR_band4_TIS_rank[$row['project_id']])) {
					$LTE_HLHR_band4_TIS_rank[$row['project_id']] = array();
			}
			array_push($LTE_HLHR_band4_TIS_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//calculate avg for LTE by avg the ranking for band4TRP/band4TIS/850TRP/850TIS
	#get all project ids into one array
	$all_projects = array_merge(array_keys($LTE_HLHR_band4_TRP_rank),array_keys($LTE_HLHR_band4_TIS_rank));
	$all_projects = array_unique($all_projects);
	$LTE_HLHR_avg = array();
	#get LTE avg for each project
	foreach($all_projects AS $project_id) {
		$arr = array();
		if (isset($LTE_HLHR_band4_TRP_rank[$project_id])) {
			array_push($arr,$LTE_HLHR_band4_TRP_rank[$project_id][0]['rank']);
			$LTE_HLHR_avg[$project_id]['band4_TRP'] = $LTE_HLHR_band4_TRP_rank[$project_id][0]['rank'];
		}
			
		if (isset($LTE_HLHR_band4_TIS_rank[$project_id])) {
			array_push($arr,$LTE_HLHR_band4_TIS_rank[$project_id][0]['rank']);
			$LTE_HLHR_avg[$project_id]['band4_TIS'] = $LTE_HLHR_band4_TIS_rank[$project_id][0]['rank'];
		}
		$LTE_HLHR_avg[$project_id]['project_id'] = $project_id;
		$LTE_HLHR_avg[$project_id]['avg'] = array_sum($arr)/count($arr);
		
		#get project name
		# band4 TRP
		if (isset($LTE_HLHR_band4_TRP_rank[$project_id])) {
			$LTE_HLHR_avg[$project_id]['vendor_name'] = $LTE_HLHR_band4_TRP_rank[$project_id][0]['vendor_name'];
			$LTE_HLHR_avg[$project_id]['project_name'] = $LTE_HLHR_band4_TRP_rank[$project_id][0]['project_name'];
		}
		
		if (!isset($LTE_HLHR_avg[$project_id]['project_name']) OR $LTE_HLHR_avg[$project_id]['project_name']=='') {
			# band4 TIS
			$LTE_HLHR_avg[$project_id]['vendor_name'] = $LTE_HLHR_band4_TIS_rank[$project_id][0]['vendor_name'];
			$LTE_HLHR_avg[$project_id]['project_name'] = $LTE_HLHR_band4_TIS_rank[$project_id][0]['project_name'];
		}
	}
	
	//multi-dimentional array sort by 'avg'
	aasort($LTE_HLHR_avg,"avg");
	$rank_score = array();
	$rank_count = 1;
	foreach($LTE_HLHR_avg AS $id=>$data) {
		if (!in_array($data['avg'],$rank_score)) {
			$rank_score[$rank_count] = $data['avg'];
			$rank_count++;
		}
	}
	/********************#LTE HL/HR END *********************/
	
	/********************#LTE HR START *********************/
	$LTE_HR_band4_TRP_IDs = array(487,489,491);
	$LTE_HR_band4_TIS_IDs = array(481,483,485);
	
	//get LTE band4 TRP RANKING for each project with captured data for LTE
	// Prepare placeholders for IN statement
	$placeholders = implode(",", array_fill(0, count($LTE_HR_band4_TRP_IDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($LTE_HR_band4_TRP_IDs, $LTE_HR_band4_TRP_IDs);
	$sqlParamsType = str_repeat("i", count($LTE_HR_band4_TRP_IDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$LTE_HR_band4_TRP_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($LTE_HR_band4_TRP_rank[$row['project_id']]) OR !is_array($LTE_HR_band4_TRP_rank[$row['project_id']])) {
					$LTE_HR_band4_TRP_rank[$row['project_id']] = array();
			}
			array_push($LTE_HR_band4_TRP_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//get LTE band4 TIS RANKING for each project with captured data for LTE
	// Prepare placeholders for IN statement
	$placeholders = implode(",", array_fill(0, count($LTE_HR_band4_TIS_IDs), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($LTE_HR_band4_TIS_IDs, $LTE_HR_band4_TIS_IDs);
	$sqlParamsType = str_repeat("i", count($LTE_HR_band4_TIS_IDs) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$LTE_HR_band4_TIS_rank = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($LTE_HR_band4_TIS_rank[$row['project_id']]) OR !is_array($LTE_HR_band4_TIS_rank[$row['project_id']])) {
					$LTE_HR_band4_TIS_rank[$row['project_id']] = array();
			}
			array_push($LTE_HR_band4_TIS_rank[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//calculate avg for LTE by avg the ranking for band4TRP/band4TIS/850TRP/850TIS
	#get all project ids into one array
	$all_projects = array_merge(array_keys($LTE_HR_band4_TRP_rank),array_keys($LTE_HR_band4_TIS_rank));
	$all_projects = array_unique($all_projects);
	$LTE_HR_avg = array();
	#get LTE avg for each project
	foreach($all_projects AS $project_id) {
		$arr = array();
		if (isset($LTE_HR_band4_TRP_rank[$project_id])) {
			array_push($arr,$LTE_HR_band4_TRP_rank[$project_id][0]['rank']);
			$LTE_HR_avg[$project_id]['band4_TRP'] = $LTE_HR_band4_TRP_rank[$project_id][0]['rank'];
		}
			
		if (isset($LTE_HR_band4_TIS_rank[$project_id])) {
			array_push($arr,$LTE_HR_band4_TIS_rank[$project_id][0]['rank']);
			$LTE_HR_avg[$project_id]['band4_TIS'] = $LTE_HR_band4_TIS_rank[$project_id][0]['rank'];
		}
		$LTE_HR_avg[$project_id]['project_id'] = $project_id;
		$LTE_HR_avg[$project_id]['avg'] = array_sum($arr)/count($arr);
		
		#get project name
		# band4 TRP
		if (isset($LTE_HR_band4_TRP_rank[$project_id])) {
			$LTE_HR_avg[$project_id]['vendor_name'] = $LTE_HR_band4_TRP_rank[$project_id][0]['vendor_name'];
			$LTE_HR_avg[$project_id]['project_name'] = $LTE_HR_band4_TRP_rank[$project_id][0]['project_name'];
		}
		
		if (!isset($LTE_HR_avg[$project_id]['project_name']) OR $LTE_HR_avg[$project_id]['project_name']=='') {
			# band4 TIS
			$LTE_HR_avg[$project_id]['vendor_name'] = $LTE_HR_band4_TIS_rank[$project_id][0]['vendor_name'];
			$LTE_HR_avg[$project_id]['project_name'] = $LTE_HR_band4_TIS_rank[$project_id][0]['project_name'];
		}
	}
	
	//multi-dimentional array sort by 'avg'
	aasort($LTE_HR_avg,"avg");
	$rank_score = array();
	$rank_count = 1;
	foreach($LTE_HR_avg AS $id=>$data) {
		if (!in_array($data['avg'],$rank_score)) {
			$rank_score[$rank_count] = $data['avg'];
			$rank_count++;
		}
	}
	/********************#LTE HR END *********************/
	
	//put project names into ranking arrays for each ranking
	# UMTS freespace ranking array
	$umts_freespace_ranking_arr = array();
	$current_rank = 1;
	$prev_avg = 0;
	$html = '';
	
	if (count($umts_freespace_avg) > 0) {
		while(count($umts_freespace_avg)>0) {
			$current_item = array_shift($umts_freespace_avg);
			$current_avg = $current_item['avg'];
			if ($prev_avg != 0 AND $prev_avg != $current_avg ) {
				$umts_freespace_ranking_arr[$current_rank] = $html;
				$html = '';
				$current_rank++;
			}
			
			$html .= "<div id='score_project_details-".$current_item['project_id']."' style='cursor:pointer;color: #49166D;'>". $current_item['vendor_name'].' '.$current_item['project_name'] ."</div>";
			$prev_avg = $current_avg;
		}
		
		$umts_freespace_ranking_arr[$current_rank] = $html;
	}
	
	# UMTS BHH ranking array
	$umts_BHH_ranking_arr = array();
	$current_rank = 1;
	$prev_avg = 0;
	$html = '';
	
	if (count($umts_BHH_avg) > 0) {
		while(count($umts_BHH_avg)>0) {
			$current_item = array_shift($umts_BHH_avg);
			$current_avg = $current_item['avg'];
			if ($prev_avg != 0 AND $prev_avg != $current_avg ) {
				$umts_BHH_ranking_arr[$current_rank] = $html;
				$html = '';
				$current_rank++;
			}
			
			$html .= "<div id='score_project_details-".$current_item['project_id']."' style='cursor:pointer;color: #49166D;'>". $current_item['vendor_name'].' '.$current_item['project_name'] ."</div>";
			$prev_avg = $current_avg;
		}
		
		$umts_BHH_ranking_arr[$current_rank] = $html;
	}
	
	# UMTS BHHR ranking array
	$umts_BHHR_ranking_arr = array();
	$current_rank = 1;
	$prev_avg = 0;
	$html = '';

	if (count($umts_BHHR_avg) > 0) {
		while(count($umts_BHHR_avg)>0) {
			$current_item = array_shift($umts_BHHR_avg);
			$current_avg = $current_item['avg'];
			if ($prev_avg != 0 AND $prev_avg != $current_avg ) {
				$umts_BHHR_ranking_arr[$current_rank] = $html;
				$html = '';
				$current_rank++;
			}
			
			$html .= "<div id='score_project_details-".$current_item['project_id']."' style='cursor:pointer;color: #49166D;'>". $current_item['vendor_name'].' '.$current_item['project_name'] ."</div>";
			$prev_avg = $current_avg;
		}
		
		$umts_BHHR_ranking_arr[$current_rank] = $html;
	}
	
	# UMTS HL/HR ranking array
	$umts_HLHR_ranking_arr = array();
	$current_rank = 1;
	$prev_avg = 0;
	$html = '';
	
	if (count($umts_HLHR_avg) > 0) {
		while(count($umts_HLHR_avg)>0) {
			$current_item = array_shift($umts_HLHR_avg);
			$current_avg = $current_item['avg'];
			if ($prev_avg != 0 AND $prev_avg != $current_avg ) {
				$umts_HLHR_ranking_arr[$current_rank] = $html;
				$html = '';
				$current_rank++;
			}
			
			$html .= "<div id='score_project_details-".$current_item['project_id']."' style='cursor:pointer;color: #49166D;'>". $current_item['vendor_name'].' '.$current_item['project_name'] ."</div>";
			$prev_avg = $current_avg;
		}
		
		$umts_HLHR_ranking_arr[$current_rank] = $html;
	}	
	
	# UMTS HR ranking array
	$umts_HR_ranking_arr = array();
	$current_rank = 1;
	$prev_avg = 0;
	$html = '';
	
	if (count($umts_HR_avg) > 0) {
		while(count($umts_HR_avg)>0) {
			$current_item = array_shift($umts_HR_avg);
			$current_avg = $current_item['avg'];
			if ($prev_avg != 0 AND $prev_avg != $current_avg ) {
				$umts_HR_ranking_arr[$current_rank] = $html;
				$html = '';
				$current_rank++;
			}
			
			$html .= "<div id='score_project_details-".$current_item['project_id']."' style='cursor:pointer;color: #49166D;'>". $current_item['vendor_name'].' '.$current_item['project_name'] ."</div>";
			$prev_avg = $current_avg;
		}
		
		$umts_HR_ranking_arr[$current_rank] = $html;
	}	
	
	# LTE freespace ranking array
	$LTE_freespace_ranking_arr = array();
	$current_rank = 1;
	$prev_avg = 0;
	$html = '';
	
	if (count($LTE_freespace_avg) > 0) {
		while(count($LTE_freespace_avg)>0) {
			$current_item = array_shift($LTE_freespace_avg);
			$current_avg = $current_item['avg'];
			if ($prev_avg != 0 AND $prev_avg != $current_avg ) {
				$LTE_freespace_ranking_arr[$current_rank] = $html;
				$html = '';
				$current_rank++;
			}
			
			$html .= "<div id='score_project_details-".$current_item['project_id']."' style='cursor:pointer;color: #49166D;'>". $current_item['vendor_name'].' '.$current_item['project_name'] ."</div>";
			$prev_avg = $current_avg;
		}
		
		$LTE_freespace_ranking_arr[$current_rank] = $html;
	}
	
	# LTE BHH ranking array
	$LTE_BHH_ranking_arr = array();
	$current_rank = 1;
	$prev_avg = 0;
	$html = '';
	
	if (count($LTE_BHH_avg)>0) {
		while(count($LTE_BHH_avg)>0) {
			$current_item = array_shift($LTE_BHH_avg);
			$current_avg = $current_item['avg'];
			if ($prev_avg != 0 AND $prev_avg != $current_avg ) {
				$LTE_BHH_ranking_arr[$current_rank] = $html;
				$html = '';
				$current_rank++;
			}
			
			$html .= "<div id='score_project_details-".$current_item['project_id']."' style='cursor:pointer;color: #49166D;'>". $current_item['vendor_name'].' '.$current_item['project_name'] ."</div>";
			$prev_avg = $current_avg;
		}
		
		$LTE_BHH_ranking_arr[$current_rank] = $html;
	}
	
	# LTE BHHR ranking array
	$LTE_BHHR_ranking_arr = array();
	$current_rank = 1;
	$prev_avg = 0;
	$html = '';
	
	if (count($LTE_BHHR_avg)>0) {
		while(count($LTE_BHHR_avg)>0) {
			$current_item = array_shift($LTE_BHHR_avg);
			$current_avg = $current_item['avg'];
			if ($prev_avg != 0 AND $prev_avg != $current_avg ) {
				$LTE_BHHR_ranking_arr[$current_rank] = $html;
				$html = '';
				$current_rank++;
			}
			
			$html .= "<div id='score_project_details-".$current_item['project_id']."' style='cursor:pointer;color: #49166D;'>". $current_item['vendor_name'].' '.$current_item['project_name'] ."</div>";
			$prev_avg = $current_avg;
		}
		
		$LTE_BHHR_ranking_arr[$current_rank] = $html;
	}
	
	# LTE HL/HR ranking array
	$LTE_HLHR_ranking_arr = array();
	$current_rank = 1;
	$prev_avg = 0;
	$html = '';
	
	if (count($LTE_HLHR_avg)>0) {
		while(count($LTE_HLHR_avg)>0) {
			$current_item = array_shift($LTE_HLHR_avg);
			$current_avg = $current_item['avg'];
			if ($prev_avg != 0 AND $prev_avg != $current_avg ) {
				$LTE_HLHR_ranking_arr[$current_rank] = $html;
				$html = '';
				$current_rank++;
			}
			
			$html .= "<div id='score_project_details-".$current_item['project_id']."' style='cursor:pointer;color: #49166D;'>". $current_item['vendor_name'].' '.$current_item['project_name'] ."</div>";
			$prev_avg = $current_avg;
		}
		
		$LTE_HLHR_ranking_arr[$current_rank] = $html;
	}
	
	# LTE HR ranking array
	$LTE_HR_ranking_arr = array();
	$current_rank = 1;
	$prev_avg = 0;
	$html = '';
	
	if (count($LTE_HR_avg)>0) {
		while(count($LTE_HR_avg)>0) {
			$current_item = array_shift($LTE_HR_avg);
			$current_avg = $current_item['avg'];
			if ($prev_avg != 0 AND $prev_avg != $current_avg ) {
				$LTE_HR_ranking_arr[$current_rank] = $html;
				$html = '';
				$current_rank++;
			}
			
			$html .= "<div id='score_project_details-".$current_item['project_id']."' style='cursor:pointer;color: #49166D;'>". $current_item['vendor_name'].' '.$current_item['project_name'] ."</div>";
			$prev_avg = $current_avg;
		}
		
		$LTE_HR_ranking_arr[$current_rank] = $html;
	}
	
	//actual ranking table
	echo "<table border='1' style='border-collapse: collapse;font-size: 8pt;'>";
	echo "<tr>";
		echo "<th colspan='11' style='text-align: center;'>Antenna Performance</th>";
	echo "</tr>";
	
	echo "</tr>";
	echo "<tr>";
		echo "<th>Ranking</th>";
		echo "<th>UMTS-Free Space</th>";
		echo "<th>UMTS-BHH</th>";
		echo "<th>UMTS-BHHR</th>";
		echo "<th>UMTS-HL/HR</th>";
		echo "<th>UMTS-HR</th>";
		echo "<th>LTE-Free Space</th>";
		echo "<th>LTE-BHH</th>";
		echo "<th>LTE-BHHR</th>";
		echo "<th>LTE-HL/HR</th>";
		echo "<th>LTE-HR</th>";
	echo "</tr>";	
	
	#print rankings
	$max_ranking = max(count($umts_freespace_ranking_arr),count($umts_BHH_ranking_arr),count($umts_BHHR_ranking_arr),count($umts_HLHR_ranking_arr),count($umts_HR_ranking_arr),count($LTE_freespace_ranking_arr),count($LTE_BHH_ranking_arr),count($LTE_BHHR_ranking_arr),count($LTE_HLHR_ranking_arr),count($LTE_HR_ranking_arr));
	$current_rank = 1;
	while($current_rank <= $max_ranking) {
		echo "<tr><td>". $current_rank."</td>";
		echo "<td >".(isset($umts_freespace_ranking_arr[$current_rank])?$umts_freespace_ranking_arr[$current_rank]:'')."</td>";
		echo "<td >".(isset($umts_BHH_ranking_arr[$current_rank])?$umts_BHH_ranking_arr[$current_rank]:'')."</td>";
		echo "<td >".(isset($umts_BHHR_ranking_arr[$current_rank])?$umts_BHHR_ranking_arr[$current_rank]:'')."</td>";
		echo "<td >".(isset($umts_HLHR_ranking_arr[$current_rank])?$umts_HLHR_ranking_arr[$current_rank]:'')."</td>";
		echo "<td >".(isset($umts_HR_ranking_arr[$current_rank])?$umts_HR_ranking_arr[$current_rank]:'')."</td>";
		echo "<td >".(isset($LTE_freespace_ranking_arr[$current_rank])?$LTE_freespace_ranking_arr[$current_rank]:'')."</td>";
		echo "<td >".(isset($LTE_BHH_ranking_arr[$current_rank])?$LTE_BHH_ranking_arr[$current_rank]:'')."</td>";
		echo "<td >".(isset($LTE_BHHR_ranking_arr[$current_rank])?$LTE_BHHR_ranking_arr[$current_rank]:'')."</td>";
		echo "<td >".(isset($LTE_HLHR_ranking_arr[$current_rank])?$LTE_HLHR_ranking_arr[$current_rank]:'')."</td>";
		echo "<td >".(isset($LTE_HR_ranking_arr[$current_rank])?$LTE_HR_ranking_arr[$current_rank]:'')."</td>";
		$current_rank++;
	}
	
	echo "</table>";
}
elseif ($ranking_id == 6) { //Wi-Fi performance
	/************free space****************/
	//testcase_item_id for each rank ( Free Space)
	$TRP_IDs_free_space = array(420,422,416,418);
	$TIS_IDs_free_space = array(421,423,417,419);
	
	//get TRP RANKING for each project with captured data for Wi-Fi
	// Prepare placeholders for IN statement
	$placeholders = implode(",", array_fill(0, count($TRP_IDs_free_space), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($TRP_IDs_free_space, $TRP_IDs_free_space);
	$sqlParamsType = str_repeat("i", count($TRP_IDs_free_space) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$TRP_rank_free_space = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!is_array($TRP_rank_free_space[$row['project_id']])) {
					$TRP_rank_free_space[$row['project_id']] = array();
			}
			array_push($TRP_rank_free_space[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	
	//get TIS RANKING for each project with captured data for Wi-Fi
	// Prepare placeholders for IN statement
	$placeholders = implode(",", array_fill(0, count($TIS_IDs_free_space), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($TIS_IDs_free_space, $TIS_IDs_free_space);
	$sqlParamsType = str_repeat("i", count($TIS_IDs_free_space) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$TIS_rank_free_space = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($TIS_rank_free_space[$row['project_id']]) OR !is_array($TIS_rank_free_space[$row['project_id']])) {
					$TIS_rank_free_space[$row['project_id']] = array();
			}
			array_push($TIS_rank_free_space[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}
	/************free space END****************/
	
	/************SAM Right****************/
	//testcase_item_id for each rank ( Free Space)
	$TRP_IDs_SAM_Right = array(448,449,452,454);
	$TIS_IDs_SAM_Right = array(450,451,453,455);
	
	//get TRP RANKING for each project with captured data for Wi-Fi
	// Prepare placeholders for IN statement
	$placeholders = implode(",", array_fill(0, count($TRP_IDs_SAM_Right), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($TRP_IDs_SAM_Right, $TRP_IDs_SAM_Right);
	$sqlParamsType = str_repeat("i", count($TRP_IDs_SAM_Right) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$TRP_rank_SAM_Right = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($TRP_rank_SAM_Right[$row['project_id']]) OR !is_array($TRP_rank_SAM_Right[$row['project_id']])) {
					$TRP_rank_SAM_Right[$row['project_id']] = array();
			}
			array_push($TRP_rank_SAM_Right[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}

	//get TIS RANKING for each project with captured data for Wi-Fi
	// Prepare placeholders for IN statement
	$placeholders = implode(",", array_fill(0, count($TIS_IDs_SAM_Right), '?'));

	// Build SQL query
	$sqlSELECT = "SELECT pItems.project_id, v.`display_name` AS vendor_name, p.project_name, AVG(pItems.captured_data), 
								FIND_IN_SET(AVG(pItems.captured_data), (
										SELECT GROUP_CONCAT(DISTINCT avg_score)
										FROM (
												SELECT project_id, AVG(captured_data) AS avg_score
												FROM score_project_items
												WHERE testcase_item_id IN ($placeholders)
												GROUP BY project_id
												ORDER BY avg_score DESC
										) AS nb_avg
								)) AS `rank`
								FROM score_project_items AS pItems
								LEFT JOIN projects AS p ON p.`project_id`=pItems.`project_id`
								LEFT JOIN vendors AS v ON v.`vendor_id`=p.`vendor_id`
								WHERE pItems.testcase_item_id IN ($placeholders)
								GROUP BY pItems.`project_id`
								ORDER BY `rank`";

	// Bind parameters for IN statement in both main query and subquery
	$sqlParams = array_merge($TIS_IDs_SAM_Right, $TIS_IDs_SAM_Right);
	$sqlParamsType = str_repeat("i", count($TIS_IDs_SAM_Right) * 2);

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$TIS_rank_SAM_Right = array();

	$rows = $result->findAll();

	foreach ($rows as $row) {
			if (!isset($TIS_rank_SAM_Right[$row['project_id']]) OR !is_array($TIS_rank_SAM_Right[$row['project_id']])) {
					$TIS_rank_SAM_Right[$row['project_id']] = array();
			}
			array_push($TIS_rank_SAM_Right[$row['project_id']], array('project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'vendor_name' => $row['vendor_name'], 'rank' => $row['rank']));
	}

	/************SAM Right END****************/
	
	//calculate avg for Wi-Fi by avg the ranking for TRP/TIS
	
	/******free space ranking calculation*******/
	#get all project ids into one array
	$all_projects = array_merge(array_keys($TRP_rank_free_space),array_keys($TIS_rank_free_space));
	$all_projects = array_unique($all_projects);
	$wifi_avg_freespace = array();
	#get Wi-Fi avg for each project
	foreach($all_projects AS $project_id) {
		$arr = array();
		if (isset($TRP_rank_free_space[$project_id])) {
			array_push($arr,$TRP_rank_free_space[$project_id][0]['rank']);
			$wifi_avg_freespace[$project_id]['TRP'] = $TRP_rank_free_space[$project_id][0]['rank'];
		}
			
		if (isset($TIS_rank_free_space[$project_id]))
			array_push($arr,$TIS_rank_free_space[$project_id][0]['rank']);
			$wifi_avg_freespace[$project_id]['TIS'] = $TIS_rank_free_space[$project_id][0]['rank'];
			
		$wifi_avg_freespace[$project_id]['project_id'] = $project_id;
		$wifi_avg_freespace[$project_id]['avg'] = array_sum($arr)/count($arr);
		$wifi_avg_freespace[$project_id]['vendor_name'] = $TRP_rank_free_space[$project_id][0]['vendor_name'];
		$wifi_avg_freespace[$project_id]['project_name'] = $TRP_rank_free_space[$project_id][0]['project_name'];
	}
	
	//multi-dimentional array sort by 'avg'
	aasort($wifi_avg_freespace,"avg");
	$rank_score = array();
	$wifi_freespace_ranking = array();
	$rank_count = 0;
	foreach($wifi_avg_freespace AS $id=>$data) {
		if (!in_array($data['avg'],$rank_score)) {
			$rank_count++;
			$rank_score[$rank_count] = $data['avg'];
			$wifi_freespace_ranking[$rank_count][] = "<div id='score_project_details-".$data['project_id']."' style='cursor:pointer;color: #49166D;'>". $data['vendor_name'].' '.$data['project_name'] ."</div>";
		}
		else {
			$wifi_freespace_ranking[$rank_count][] = "<div id='score_project_details-".$data['project_id']."' style='cursor:pointer;color: #49166D;'>". $data['vendor_name'].' '.$data['project_name'] ."</div>";
		}
	}
	
	/******SAM Right ranking calculation*******/
	#get all project ids into one array
	$all_projects = array_merge(array_keys($TRP_rank_SAM_Right),array_keys($TIS_rank_SAM_Right));
	$all_projects = array_unique($all_projects);
	$wifi_avg_SAM_Right = array();
	#get Wi-Fi avg for each project
	foreach($all_projects AS $project_id) {
		$arr = array();
		if (isset($TRP_rank_SAM_Right[$project_id])) {
			array_push($arr,$TRP_rank_SAM_Right[$project_id][0]['rank']);
			$wifi_avg_SAM_Right[$project_id]['TRP'] = $TRP_rank_SAM_Right[$project_id][0]['rank'];
		}
			
		if (isset($TIS_rank_SAM_Right[$project_id]))
			array_push($arr,$TIS_rank_SAM_Right[$project_id][0]['rank']);
			$wifi_avg_SAM_Right[$project_id]['TIS'] = $TIS_rank_SAM_Right[$project_id][0]['rank'];
			
		$wifi_avg_SAM_Right[$project_id]['project_id'] = $project_id;
		$wifi_avg_SAM_Right[$project_id]['avg'] = array_sum($arr)/count($arr);
		$wifi_avg_SAM_Right[$project_id]['vendor_name'] = $TRP_rank_SAM_Right[$project_id][0]['vendor_name'];
		$wifi_avg_SAM_Right[$project_id]['project_name'] = $TRP_rank_SAM_Right[$project_id][0]['project_name'];
	}
	
	//multi-dimentional array sort by 'avg'
	aasort($wifi_avg_SAM_Right,"avg");
	$rank_score = array();
	$wifi_SAM_Right_ranking = array();
	$rank_count = 0;
	foreach($wifi_avg_SAM_Right AS $id=>$data) {
		if (!in_array($data['avg'],$rank_score)) {
			$rank_count++;
			$rank_score[$rank_count] = $data['avg'];
			$wifi_SAM_Right_ranking[$rank_count][] = "<div id='score_project_details-".$data['project_id']."' style='cursor:pointer;color: #49166D;'>". $data['vendor_name'].' '.$data['project_name'] ."</div>";
		}
		else {
			$wifi_SAM_Right_ranking[$rank_count][] = "<div id='score_project_details-".$data['project_id']."' style='cursor:pointer;color: #49166D;'>". $data['vendor_name'].' '.$data['project_name'] ."</div>";
		}
	}

	/***print all ranked projects***/
	echo "<table border='1' style='border-collapse: collapse;'>";
	echo "<tr>";
		echo "<th colspan='3' style='text-align: center;'>Wi-Fi Performance</th>";
	echo "</tr>";
	
	echo "</tr>";
	echo "<tr>";
		echo "<th>Ranking</th>";
		echo "<th width='250'>Avg of TIS and TRP - Free Space</th>";
		echo "<th width='250'>Avg of TIS and TRP - SAM Right</th>";
	echo "</tr>";
	
	
	$max_rank = max(count($wifi_freespace_ranking),count($wifi_SAM_Right_ranking));
	$current_rank = 1;
	while ($current_rank <= $max_rank) {
		echo "<tr><td>". $current_rank."</td>";
		if (is_array($wifi_freespace_ranking[$current_rank])) {
			echo "<td>".implode(" ",$wifi_freespace_ranking[$current_rank])."</td>";
		} else {
			echo "<td></td>";
		}
		
		if (is_array($wifi_SAM_Right_ranking[$current_rank])) {
			echo "<td>".implode(" ",$wifi_SAM_Right_ranking[$current_rank])."</td>";
		} else {
			echo "<td></td>";
		}
		
		echo "</tr>";
		$current_rank++;
	}
	
	echo "</table>";
}
else {
	echo "Development in progress.  Please try again later.";
}
?>