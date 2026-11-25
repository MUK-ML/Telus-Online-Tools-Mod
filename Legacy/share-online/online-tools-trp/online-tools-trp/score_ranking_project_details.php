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
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

$rankingIdInput = $_POST['ranking_id'] ?? null;
$projectIdInput = $_POST['project_id'] ?? null;
$ranking_id = is_string($rankingIdInput) ? filter_var($rankingIdInput, FILTER_VALIDATE_INT) : false;
$view_project_id = is_string($projectIdInput)
	? filter_var($projectIdInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
	: false;
$project_name = isset($_POST['project_name']) && is_string($_POST['project_name']) ? $_POST['project_name'] : '';

if ($ranking_id === false || $ranking_id < 1 || $ranking_id > 8 || $view_project_id === false) {
	http_response_code(400);
	exit('Invalid ranking request.');
}
?>

<?php
echo "<input type='hidden' id='showing_ranking_id' value='" . (int)$ranking_id . "'/>";
//Audio Performance
if ($ranking_id == 2) {
	//testcase_item_id
	$nbIDs_ear = array(37,38);
	$nbIDs_mic = array(39,40);
	$wbIDs_ear = array(41,42);
	$wbIDs_mic = array(43,44);

	// Function to get band ranking
	function getAudioRanking($DB_SECURE, $bandIDs, $view_project_id) {
			$placeholders = implode(',', array_fill(0, count($bandIDs), '?'));
			
			$sqlSELECT = "
				SELECT 
						AVG(pItems.captured_data) AS score,
						FIND_IN_SET(AVG(pItems.captured_data), (
								SELECT GROUP_CONCAT(DISTINCT avg_score)
								FROM (
										SELECT project_id, AVG(captured_data) AS avg_score
										FROM score_project_items
										WHERE testcase_item_id IN ({$placeholders})
										GROUP BY project_id
										ORDER BY avg_score DESC
								) AS nb_avg
						)) AS rank
				FROM score_project_items AS pItems
				LEFT JOIN projects AS p ON p.`project_id` = pItems.`project_id`
				LEFT JOIN vendors AS v ON v.`vendor_id` = p.`vendor_id`
				WHERE pItems.testcase_item_id IN ({$placeholders})
				AND pItems.project_id = ?
				GROUP BY pItems.`project_id`
				ORDER BY rank";
			
			$sqlParams = array_merge(
					$bandIDs,
					$bandIDs,
					[(int)$view_project_id]
			);
			$sqlParamsType = str_repeat('i', count($bandIDs) * 2) . 'i';
			
			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$row = $result->findOne();
			return array('score' => $row['score'], 'rank' => $row['rank']);
	}
	
	// Get rankings for all bands
	$nb_ear_rank = getAudioRanking($DB_SECURE, $nbIDs_ear, $view_project_id);
	$nb_mic_rank = getAudioRanking($DB_SECURE, $nbIDs_mic, $view_project_id);
	$wb_ear_rank = getAudioRanking($DB_SECURE, $wbIDs_ear, $view_project_id);
	$wb_mic_rank = getAudioRanking($DB_SECURE, $wbIDs_mic, $view_project_id);

	// HTML output remains the same
	echo "Score Detail - " . htmlspecialchars($project_name, ENT_QUOTES, 'UTF-8');
	echo "<table border='1' style='border-collapse: collapse;'>";
	echo "<tr>";
			echo "<th rowspan='2'></th>";
			echo "<th colspan='2' style='text-align: center;'>HD Voice</th>";
			echo "<th colspan='2' style='text-align: center;'>Standard Voice</th>";
	echo "</tr>";
	
	echo "<tr>";
			echo "<th style='text-align: center;width: 100px;'>Earpiece</th>";
			echo "<th style='text-align: center;width: 100px;'>Mic</th>";
			echo "<th style='text-align: center;width: 100px;'>Earpiece</th>";
			echo "<th style='text-align: center;width: 100px;'>Mic</th>";
	echo "</tr>";
	
	echo "<tr>";
			echo "<th>Ranking</th>";
			echo "<td>" . (int)$wb_ear_rank['rank'] . "</td>";
			echo "<td>" . (int)$wb_mic_rank['rank'] . "</td>";
			echo "<td>" . (int)$nb_ear_rank['rank'] . "</td>";
			echo "<td>" . (int)$nb_mic_rank['rank'] . "</td>";
	echo "</tr>";
	
	echo "<tr>";
			echo "<th>Score</th>";
			echo "<td>" . number_format(round($wb_ear_rank['score'],2),2,'.','') . "</td>";
			echo "<td>" . number_format(round($wb_mic_rank['score'],2),2,'.','') . "</td>";
			echo "<td>" . number_format(round($nb_ear_rank['score'],2),2,'.','') . "</td>";
			echo "<td>" . number_format(round($nb_mic_rank['score'],2),2,'.','') . "</td>";
	echo "</tr>";
	
	echo "</table>";
}
elseif ($ranking_id == 3) { //Registration performance (ROAM)
	//testcase_item_id
	$band2IDs = array(54);
	$band5IDs = array(55);
	$band1IDs = array(56);
	$band4IDs = array(50);
	$band17IDs = array(51);
	$band7IDs = array(48);
	$_2gIDs = array(57);

	// Function to get band ranking
	function getRoamRanking($DB_SECURE, $bandIDs, $view_project_id) {
			$placeholders = implode(',', array_fill(0, count($bandIDs), '?'));
			
			$sqlSELECT = "
					SELECT 
							AVG(pItems.captured_data) AS score,
							FIND_IN_SET(AVG(pItems.captured_data), (
									SELECT GROUP_CONCAT(DISTINCT avg_score)
									FROM (
											SELECT project_id, AVG(captured_data) AS avg_score
											FROM score_project_items
											WHERE testcase_item_id IN ({$placeholders})
											GROUP BY project_id
											ORDER BY avg_score
									) AS nb_avg
							)) AS rank
					FROM score_project_items AS pItems
					LEFT JOIN projects AS p ON p.`project_id` = pItems.`project_id`
					LEFT JOIN vendors AS v ON v.`vendor_id` = p.`vendor_id`
					WHERE pItems.testcase_item_id IN ({$placeholders})
					AND pItems.project_id = ?
					GROUP BY pItems.`project_id`
					ORDER BY rank";
			
			$sqlParams = array_merge(
					$bandIDs,
					$bandIDs,
					[(int)$view_project_id]
			);
			$sqlParamsType = str_repeat('i', count($bandIDs) * 2) . 'i';
			
			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$row = $result->findOne();
			return array('score' => $row['score'], 'rank' => $row['rank']);
	}

	// Get rankings for all bands
	$band2_rank = getRoamRanking($DB_SECURE, $band2IDs, $view_project_id);
	$band5_rank = getRoamRanking($DB_SECURE, $band5IDs, $view_project_id);
	$band1_rank = getRoamRanking($DB_SECURE, $band1IDs, $view_project_id);
	$band4_rank = getRoamRanking($DB_SECURE, $band4IDs, $view_project_id);
	$band17_rank = getRoamRanking($DB_SECURE, $band17IDs, $view_project_id);
	$band7_rank = getRoamRanking($DB_SECURE, $band7IDs, $view_project_id);
	$_2g_rank = getRoamRanking($DB_SECURE, $_2gIDs, $view_project_id);

	// HTML output
	echo "Score Detail - " . htmlspecialchars($project_name, ENT_QUOTES, 'UTF-8');
	echo "<table border='1' style='border-collapse: collapse;'>";
	echo "<tr>";
			echo "<th rowspan='2'></th>";
			echo "<th colspan='3' style='text-align: center;'>UMTS</th>";
			echo "<th colspan='3' style='text-align: center;'>LTE</th>";
			echo "<th colspan='1' style='text-align: center;'>2G</th>";
	echo "</tr>";
	
	echo "<tr>";
			echo "<th style='text-align: center;width: 100px;'>Band II</th>";
			echo "<th style='text-align: center;width: 100px;'>Band V</th>";
			echo "<th style='text-align: center;width: 100px;'>Band I</th>";
			echo "<th style='text-align: center;width: 100px;'>Band 4</th>";
			echo "<th style='text-align: center;width: 100px;'>Band 17</th>";
			echo "<th style='text-align: center;width: 100px;'>Band 7</th>";
			echo "<th style='text-align: center;width: 100px;'>900MHz</th>";
	echo "</tr>";
	
	// Print ranking row
	echo "<tr>";
			echo "<th>Ranking</th>";
			echo "<td>" . (int)$band2_rank['rank'] . "</td>";
			echo "<td>" . (int)$band5_rank['rank'] . "</td>";
			echo "<td>" . (int)$band1_rank['rank'] . "</td>";
			echo "<td>" . (int)$band4_rank['rank'] . "</td>";
			echo "<td>" . (int)$band17_rank['rank'] . "</td>";
			echo "<td>" . (int)$band7_rank['rank'] . "</td>";
			echo "<td>" . (int)$_2g_rank['rank'] . "</td>";
	echo "</tr>";
	
	// Print score row
	echo "<tr>";
			echo "<th>Score</th>";
			echo "<td>" . number_format(round($band2_rank['score'],2),2,'.','') . " Sec</td>";
			echo "<td>" . number_format(round($band5_rank['score'],2),2,'.','') . " Sec</td>";
			echo "<td>" . number_format(round($band1_rank['score'],2),2,'.','') . " Sec</td>";
			echo "<td>" . number_format(round($band4_rank['score'],2),2,'.','') . " Sec</td>";
			echo "<td>" . number_format(round($band17_rank['score'],2),2,'.','') . " Sec</td>";
			echo "<td>" . number_format(round($band7_rank['score'],2),2,'.','') . " Sec</td>";
			echo "<td>" . number_format(round($_2g_rank['score'],2),2,'.','') . " Sec</td>";
	echo "</tr>";
	
	echo "</table>";
}
elseif ($ranking_id == 1) { //antenna performance
	
	function getAntennaRanking($DB_SECURE, $itemIds, $view_project_id, $orderDesc = true) {
    $placeholders = implode(',', array_fill(0, count($itemIds), '?'));
    $orderDirection = $orderDesc ? 'DESC' : '';
    
    $sqlSELECT = "
        SELECT 
            AVG(pItems.captured_data) AS score,
            FIND_IN_SET(AVG(pItems.captured_data), (
                SELECT GROUP_CONCAT(DISTINCT avg_score)
                FROM (
                    SELECT project_id, AVG(captured_data) AS avg_score
                    FROM score_project_items
                    WHERE testcase_item_id IN ({$placeholders})
                    GROUP BY project_id
                    ORDER BY avg_score {$orderDirection}
                ) AS nb_avg
            )) AS rank
        FROM score_project_items AS pItems
        LEFT JOIN projects AS p ON p.`project_id` = pItems.`project_id`
        LEFT JOIN vendors AS v ON v.`vendor_id` = p.`vendor_id`
        WHERE pItems.testcase_item_id IN ({$placeholders})
        AND pItems.project_id = ?
        GROUP BY pItems.`project_id`
        ORDER BY rank";

    $sqlParams = array_merge(
        $itemIds,
        $itemIds,
        [(int)$view_project_id]
    );
    $sqlParamsType = str_repeat('i', count($itemIds) * 2) . 'i';
    
    $result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
    $row = $result->findOne();
    
    return isset($row) ? array('score' => $row['score'], 'rank' => $row['rank']) : array('score' => '', 'rank' => '');
	}

	/***************** UMTS Free Space Start*******************/
	$umts_freespace_1900_TRP_IDs = array(28,29,30);
	$umts_freespace_1900_TIS_IDs = array(10,11,12);
	$umts_freespace_850_TRP_IDs = array(19,20,21);
	$umts_freespace_850_TIS_IDs = array(1,2,3);

	$umts_freespace_1900_TRP_rank = getAntennaRanking($DB_SECURE, $umts_freespace_1900_TRP_IDs, $view_project_id, true);
	$umts_freespace_1900_TIS_rank = getAntennaRanking($DB_SECURE, $umts_freespace_1900_TIS_IDs, $view_project_id, false);
	$umts_freespace_850_TRP_rank = getAntennaRanking($DB_SECURE, $umts_freespace_850_TRP_IDs, $view_project_id, true);
	$umts_freespace_850_TIS_rank = getAntennaRanking($DB_SECURE, $umts_freespace_850_TIS_IDs, $view_project_id, false);
	/***************** UMTS Free Space END*******************/
	
	/***************** UMTS BHH Start*******************/
	$umts_BHH_1900_TRP_IDs = array(430,431,432,433,434,435);
	$umts_BHH_1900_TIS_IDs = array(424,425,426,427,428,429);
	$umts_BHH_850_TRP_IDs = array(442,443,444,445,446,447);
	$umts_BHH_850_TIS_IDs = array(436,437,438,439,440,441);
	
	$umts_BHH_1900_TRP_rank = getAntennaRanking($DB_SECURE, $umts_BHH_1900_TRP_IDs, $view_project_id, true);
	$umts_BHH_1900_TIS_rank = getAntennaRanking($DB_SECURE, $umts_BHH_1900_TIS_IDs, $view_project_id, false);
	$umts_BHH_850_TRP_rank = getAntennaRanking($DB_SECURE, $umts_BHH_850_TRP_IDs, $view_project_id, true);
	$umts_BHH_850_TIS_rank = getAntennaRanking($DB_SECURE, $umts_BHH_850_TIS_IDs, $view_project_id, false);
	/***************** UMTS BHH END*******************/
	
	/***************** UMTS BHHR Start*******************/
	$umts_BHHR_1900_TRP_IDs = array(431,433,435);
	$umts_BHHR_1900_TIS_IDs = array(425,427,429);
	$umts_BHHR_850_TRP_IDs = array(443,445,447);
	$umts_BHHR_850_TIS_IDs = array(437,439,441);
	
	$umts_BHHR_1900_TRP_rank = getAntennaRanking($DB_SECURE, $umts_BHHR_1900_TRP_IDs, $view_project_id, true);
	$umts_BHHR_1900_TIS_rank = getAntennaRanking($DB_SECURE, $umts_BHHR_1900_TIS_IDs, $view_project_id, false);
	$umts_BHHR_850_TRP_rank = getAntennaRanking($DB_SECURE, $umts_BHHR_850_TRP_IDs, $view_project_id, true);
	$umts_BHHR_850_TIS_rank = getAntennaRanking($DB_SECURE, $umts_BHHR_850_TIS_IDs, $view_project_id, false);
	/***************** UMTS BHHR END*******************/
	
	/***************** UMTS HL/HR Start*******************/
	$umts_HLHR_1900_TRP_IDs = array(474,475,476,477,478,479);
	$umts_HLHR_1900_TIS_IDs = array(468,469,470,471,472,473);
	$umts_HLHR_850_TRP_IDs = array(462,463,464,465,466,467);
	$umts_HLHR_850_TIS_IDs = array(456,457,458,459,460,461);
	
	$umts_HLHR_1900_TRP_rank = getAntennaRanking($DB_SECURE, $umts_HLHR_1900_TRP_IDs, $view_project_id, true);
	$umts_HLHR_1900_TIS_rank = getAntennaRanking($DB_SECURE, $umts_HLHR_1900_TIS_IDs, $view_project_id, false);
	$umts_HLHR_850_TRP_rank = getAntennaRanking($DB_SECURE, $umts_HLHR_850_TRP_IDs, $view_project_id, true);
	$umts_HLHR_850_TIS_rank = getAntennaRanking($DB_SECURE, $umts_HLHR_850_TIS_IDs, $view_project_id, false);
	/***************** UMTS HL/HR END*******************/
	
	/***************** UMTS HR Start*******************/
	$umts_HR_1900_TRP_IDs = array(475,477,479);
	$umts_HR_1900_TIS_IDs = array(469,471,473);
	$umts_HR_850_TRP_IDs = array(463,465,467);
	$umts_HR_850_TIS_IDs = array(457,459,461);
	
	$umts_HR_1900_TRP_rank = getAntennaRanking($DB_SECURE, $umts_HR_1900_TRP_IDs, $view_project_id, true);
	$umts_HR_1900_TIS_rank = getAntennaRanking($DB_SECURE, $umts_HR_1900_TIS_IDs, $view_project_id, false);
	$umts_HR_850_TRP_rank = getAntennaRanking($DB_SECURE, $umts_HR_850_TRP_IDs, $view_project_id, true);
	$umts_HR_850_TIS_rank = getAntennaRanking($DB_SECURE, $umts_HR_850_TIS_IDs, $view_project_id, false);
	/***************** UMTS HR END*******************/


	/***************** LTE Band4 Free Space Start*******************/
	$LTE_freespace_band4_TRP_IDs = array(380,381,382);
	$LTE_freespace_band4_TIS_IDs = array(371,372,373);
	
	$LTE_freespace_band4_TRP_rank = getAntennaRanking($DB_SECURE, $LTE_freespace_band4_TRP_IDs, $view_project_id, true);
	$LTE_freespace_band4_TIS_rank = getAntennaRanking($DB_SECURE, $LTE_freespace_band4_TIS_IDs, $view_project_id, false);
	/***************** LTE Band4 Free Space END*******************/
	
	/***************** LTE Band4 BHH Start*******************/
	$LTE_BHH_band4_TRP_IDs = array(383,384,385,386,387,388);
	$LTE_BHH_band4_TIS_IDs = array(374,375,376,377,378,379);
	
	$LTE_BHH_band4_TRP_rank = getAntennaRanking($DB_SECURE, $LTE_BHH_band4_TRP_IDs, $view_project_id, true);
	$LTE_BHH_band4_TIS_rank = getAntennaRanking($DB_SECURE, $LTE_BHH_band4_TIS_IDs, $view_project_id, false);
	/***************** LTE Band4 BHH END*******************/
	
	/***************** LTE Band4 BHHR Start*******************/
	$LTE_BHHR_band4_TRP_IDs = array(384,386,388);
	$LTE_BHHR_band4_TIS_IDs = array(375,377,379);
	
	$LTE_BHHR_band4_TRP_rank = getAntennaRanking($DB_SECURE, $LTE_BHHR_band4_TRP_IDs, $view_project_id, true);
	$LTE_BHHR_band4_TIS_rank = getAntennaRanking($DB_SECURE, $LTE_BHHR_band4_TIS_IDs, $view_project_id, false);
	/***************** LTE Band4 BHHR END*******************/
	
	/***************** LTE Band4 HL/HR Start*******************/
	$LTE_HLHR_band4_TRP_IDs = array(486,487,488,489,490,491);
	$LTE_HLHR_band4_TIS_IDs = array(480,481,482,483,484,485);
	
	$LTE_HLHR_band4_TRP_rank = getAntennaRanking($DB_SECURE, $LTE_HLHR_band4_TRP_IDs, $view_project_id, true);
	$LTE_HLHR_band4_TIS_rank = getAntennaRanking($DB_SECURE, $LTE_HLHR_band4_TIS_IDs, $view_project_id, false);
	/***************** LTE Band4 HL/HR END*******************/
	
	/***************** LTE Band4 HR Start*******************/
	$LTE_HR_band4_TRP_IDs = array(487,489,491);
	$LTE_HR_band4_TIS_IDs = array(481,483,485);
	
	$LTE_HR_band4_TRP_rank = getAntennaRanking($DB_SECURE, $LTE_HR_band4_TRP_IDs, $view_project_id, true);
	$LTE_HR_band4_TIS_rank = getAntennaRanking($DB_SECURE, $LTE_HR_band4_TIS_IDs, $view_project_id, false);
	/***************** LTE Band4 HR END*******************/
	
	//table header
	echo "Score Detail - " . htmlspecialchars($project_name, ENT_QUOTES, 'UTF-8');
	echo "<table border='1' style='border-collapse: collapse;font-size: 8pt;'>";
	echo "<tr>";
		echo "<th rowspan='3'></th>";
		echo "<th colspan='10' style='text-align: center;'>UMTS 1900</th>";
		echo "<th colspan='10' style='text-align: center;'>UMTS 850</th>";
		echo "<th colspan='10' style='text-align: center;'>LTE Band 4</th>";
	echo "</tr>";
	
	echo "<tr>";
		echo "<th colspan='2' style='text-align: center;'>Free Space</th>";
		echo "<th colspan='2' style='text-align: center;'>BHH</th>";
		echo "<th colspan='2' style='text-align: center;'>BHHR</th>";
		echo "<th colspan='2' style='text-align: center;'>HL/HR</th>";
		echo "<th colspan='2' style='text-align: center;'>HR</th>";
		echo "<th colspan='2' style='text-align: center;'>Free Space</th>";
		echo "<th colspan='2' style='text-align: center;'>BHH</th>";
		echo "<th colspan='2' style='text-align: center;'>BHHR</th>";
		echo "<th colspan='2' style='text-align: center;'>HL/HR</th>";
		echo "<th colspan='2' style='text-align: center;'>HR</th>";
		echo "<th colspan='2' style='text-align: center;'>Free Space</th>";
		echo "<th colspan='2' style='text-align: center;'>BHH</th>";
		echo "<th colspan='2' style='text-align: center;'>BHHR</th>";
		echo "<th colspan='2' style='text-align: center;'>HL/HR</th>";
		echo "<th colspan='2' style='text-align: center;'>HR</th>";
	echo "</tr>";
	
	echo "<tr>";
		echo "<th style='text-align: center;'>TRP</th>";
		echo "<th style='text-align: center;'>TIS</th>";
		echo "<th style='text-align: center;'>TRP</th>";
		echo "<th style='text-align: center;'>TIS</th>";
		echo "<th style='text-align: center;'>TRP</th>";
		echo "<th style='text-align: center;'>TIS</th>";
		echo "<th style='text-align: center;'>TRP</th>";
		echo "<th style='text-align: center;'>TIS</th>";
		echo "<th style='text-align: center;'>TRP</th>";
		echo "<th style='text-align: center;'>TIS</th>";
		echo "<th style='text-align: center;'>TRP</th>";
		echo "<th style='text-align: center;'>TIS</th>";
		echo "<th style='text-align: center;'>TRP</th>";
		echo "<th style='text-align: center;'>TIS</th>";
		echo "<th style='text-align: center;'>TRP</th>";
		echo "<th style='text-align: center;'>TIS</th>";
		echo "<th style='text-align: center;'>TRP</th>";
		echo "<th style='text-align: center;'>TIS</th>";
		echo "<th style='text-align: center;'>TRP</th>";
		echo "<th style='text-align: center;'>TIS</th>";
		echo "<th style='text-align: center;'>TRP</th>";
		echo "<th style='text-align: center;'>TIS</th>";
		echo "<th style='text-align: center;'>TRP</th>";
		echo "<th style='text-align: center;'>TIS</th>";
		echo "<th style='text-align: center;'>TRP</th>";
		echo "<th style='text-align: center;'>TIS</th>";
		echo "<th style='text-align: center;'>TRP</th>";
		echo "<th style='text-align: center;'>TIS</th>";
		echo "<th style='text-align: center;'>TRP</th>";
		echo "<th style='text-align: center;'>TIS</th>";
	echo "</tr>";
	
	//print ranking row
	echo "<tr>";
		echo "<th>Ranking</th>";
		echo "<td>".(isset($umts_freespace_1900_TRP_rank['rank'])?$umts_freespace_1900_TRP_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_freespace_1900_TIS_rank['rank'])?$umts_freespace_1900_TIS_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_BHH_1900_TRP_rank['rank'])?$umts_BHH_1900_TRP_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_BHH_1900_TIS_rank['rank'])?$umts_BHH_1900_TIS_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_BHHR_1900_TRP_rank['rank'])?$umts_BHHR_1900_TRP_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_BHHR_1900_TIS_rank['rank'])?$umts_BHHR_1900_TIS_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_HLHR_1900_TRP_rank['rank'])?$umts_HLHR_1900_TRP_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_HLHR_1900_TIS_rank['rank'])?$umts_HLHR_1900_TIS_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_HR_1900_TRP_rank['rank'])?$umts_HR_1900_TRP_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_HR_1900_TIS_rank['rank'])?$umts_HR_1900_TIS_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_freespace_850_TRP_rank['rank'])?$umts_freespace_850_TRP_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_freespace_850_TIS_rank['rank'])?$umts_freespace_850_TIS_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_BHH_850_TRP_rank['rank'])?$umts_BHH_850_TRP_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_BHH_850_TIS_rank['rank'])?$umts_BHH_850_TIS_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_BHHR_850_TRP_rank['rank'])?$umts_BHHR_850_TRP_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_BHHR_850_TIS_rank['rank'])?$umts_BHHR_850_TIS_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_HLHR_850_TRP_rank['rank'])?$umts_HLHR_850_TRP_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_HLHR_850_TIS_rank['rank'])?$umts_HLHR_850_TIS_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_HR_850_TRP_rank['rank'])?$umts_HR_850_TRP_rank['rank']:'')."</td>";
		echo "<td>".(isset($umts_HR_850_TIS_rank['rank'])?$umts_HR_850_TIS_rank['rank']:'')."</td>";
		echo "<td>".(isset($LTE_freespace_band4_TRP_rank['rank'])?$LTE_freespace_band4_TRP_rank['rank']:'')."</td>";
		echo "<td>".(isset($LTE_freespace_band4_TIS_rank['rank'])?$LTE_freespace_band4_TIS_rank['rank']:'')."</td>";
		echo "<td>".(isset($LTE_BHH_band4_TRP_rank['rank'])?$LTE_BHH_band4_TRP_rank['rank']:'')."</td>";
		echo "<td>".(isset($LTE_BHH_band4_TIS_rank['rank'])?$LTE_BHH_band4_TIS_rank['rank']:'')."</td>";
		echo "<td>".(isset($LTE_BHHR_band4_TRP_rank['rank'])?$LTE_BHHR_band4_TRP_rank['rank']:'')."</td>";
		echo "<td>".(isset($LTE_BHHR_band4_TIS_rank['rank'])?$LTE_BHHR_band4_TIS_rank['rank']:'')."</td>";
		echo "<td>".(isset($LTE_HLHR_band4_TRP_rank['rank'])?$LTE_HLHR_band4_TRP_rank['rank']:'')."</td>";
		echo "<td>".(isset($LTE_HLHR_band4_TIS_rank['rank'])?$LTE_HLHR_band4_TIS_rank['rank']:'')."</td>";
		echo "<td>".(isset($LTE_HR_band4_TRP_rank['rank'])?$LTE_HR_band4_TRP_rank['rank']:'')."</td>";
		echo "<td>".(isset($LTE_HR_band4_TIS_rank['rank'])?$LTE_HR_band4_TIS_rank['rank']:'')."</td>";
	echo "</tr>";
	
	//print score row
	echo "<tr>";
		echo "<th>Score</th>";
		echo "<td>".($umts_freespace_1900_TRP_rank['score']!=''?number_format(round($umts_freespace_1900_TRP_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_freespace_1900_TIS_rank['score']!=''?number_format(round($umts_freespace_1900_TIS_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_BHH_1900_TRP_rank['score']!=''?number_format(round($umts_BHH_1900_TRP_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_BHH_1900_TIS_rank['score']!=''?number_format(round($umts_BHH_1900_TIS_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_BHHR_1900_TRP_rank['score']!=''?number_format(round($umts_BHHR_1900_TRP_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_BHHR_1900_TIS_rank['score']!=''?number_format(round($umts_BHHR_1900_TIS_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_HLHR_1900_TRP_rank['score']!=''?number_format(round($umts_HLHR_1900_TRP_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_HLHR_1900_TIS_rank['score']!=''?number_format(round($umts_HLHR_1900_TIS_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_HR_1900_TRP_rank['score']!=''?number_format(round($umts_HR_1900_TRP_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_HR_1900_TIS_rank['score']!=''?number_format(round($umts_HR_1900_TIS_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_freespace_850_TRP_rank['score']!=''?number_format(round($umts_freespace_850_TRP_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_freespace_850_TIS_rank['score']!=''?number_format(round($umts_freespace_850_TIS_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_BHH_850_TRP_rank['score']!=''?number_format(round($umts_BHH_850_TRP_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_BHH_850_TIS_rank['score']!=''?number_format(round($umts_BHH_850_TIS_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_BHHR_850_TRP_rank['score']!=''?number_format(round($umts_BHHR_850_TRP_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_BHHR_850_TIS_rank['score']!=''?number_format(round($umts_BHHR_850_TIS_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_HLHR_850_TRP_rank['score']!=''?number_format(round($umts_HLHR_850_TRP_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_HLHR_850_TIS_rank['score']!=''?number_format(round($umts_HLHR_850_TIS_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_HR_850_TRP_rank['score']!=''?number_format(round($umts_HR_850_TRP_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($umts_HR_850_TIS_rank['score']!=''?number_format(round($umts_HR_850_TIS_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($LTE_freespace_band4_TRP_rank['score']!=''?number_format(round($LTE_freespace_band4_TRP_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($LTE_freespace_band4_TIS_rank['score']!=''?number_format(round($LTE_freespace_band4_TIS_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($LTE_BHH_band4_TRP_rank['score']!=''?number_format(round($LTE_BHH_band4_TRP_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($LTE_BHH_band4_TIS_rank['score']!=''?number_format(round($LTE_BHH_band4_TIS_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($LTE_BHHR_band4_TRP_rank['score']!=''?number_format(round($LTE_BHHR_band4_TRP_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($LTE_BHHR_band4_TIS_rank['score']!=''?number_format(round($LTE_BHHR_band4_TIS_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($LTE_HLHR_band4_TRP_rank['score']!=''?number_format(round($LTE_HLHR_band4_TRP_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($LTE_HLHR_band4_TIS_rank['score']!=''?number_format(round($LTE_HLHR_band4_TIS_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($LTE_HR_band4_TRP_rank['score']!=''?number_format(round($LTE_HR_band4_TRP_rank['score'],2),2,'.',''):'')."</td>";
		echo "<td>".($LTE_HR_band4_TIS_rank['score']!=''?number_format(round($LTE_HR_band4_TIS_rank['score'],2),2,'.',''):'')."</td>";
	echo "</tr>";
	
	echo "</table>";
}
elseif ($ranking_id == 6) { //WiFi performance
	function getWifiRanking($DB_SECURE, $itemIds, $view_project_id, $orderDesc = true) {
			$placeholders = implode(',', array_fill(0, count($itemIds), '?'));
			$orderDirection = $orderDesc ? 'DESC' : '';
			
			$sqlSELECT = "
					SELECT 
							AVG(pItems.captured_data) AS score,
							FIND_IN_SET(AVG(pItems.captured_data), (
									SELECT GROUP_CONCAT(DISTINCT avg_score)
									FROM (
											SELECT project_id, AVG(captured_data) AS avg_score
											FROM score_project_items
											WHERE testcase_item_id IN ({$placeholders})
											GROUP BY project_id
											ORDER BY avg_score {$orderDirection}
									) AS nb_avg
							)) AS rank
					FROM score_project_items AS pItems
					LEFT JOIN projects AS p ON p.`project_id` = pItems.`project_id`
					LEFT JOIN vendors AS v ON v.`vendor_id` = p.`vendor_id`
					WHERE pItems.testcase_item_id IN ({$placeholders})
					AND pItems.project_id = ?
					GROUP BY pItems.`project_id`
					ORDER BY rank";

			$sqlParams = array_merge(
					$itemIds,
					$itemIds,
					[(int)$view_project_id]
			);
			$sqlParamsType = str_repeat('i', count($itemIds) * 2) . 'i';
			
			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$row = $result->findOne();
			
			return isset($row) ? array('score' => $row['score'], 'rank' => $row['rank']) : array('score' => '', 'rank' => '');
	}

	/********************Free Space******************/
	$TRP_IDs_freespace = array(420,422,416,418);
	$TIS_IDs_freespace = array(421,423,417,419);
	
	$TRP_rank_freespace = getWifiRanking($DB_SECURE, $TRP_IDs_freespace, $view_project_id, true);
	$TIS_rank_freespace = getWifiRanking($DB_SECURE, $TIS_IDs_freespace, $view_project_id, false);
	
	/********************SAM Right******************/
	$TRP_IDs_SAM_Right = array(448,449,452,454);
	$TIS_IDs_SAM_Right = array(450,451,453,455);
	
	$TRP_rank_SAM_Right = getWifiRanking($DB_SECURE, $TRP_IDs_SAM_Right, $view_project_id, true);
	$TIS_rank_SAM_Right = getWifiRanking($DB_SECURE, $TIS_IDs_SAM_Right, $view_project_id, false);

	// HTML Output
	echo "Score Detail - " . htmlspecialchars($project_name, ENT_QUOTES, 'UTF-8');
	echo "<table border='1' style='border-collapse: collapse;'>";
	echo "<tr>";
			echo "<th colspan='1'></th>";
			echo "<th colspan='2'>Free Space</th>";
			echo "<th colspan='2'>SAM Right</th>";
	echo "</tr>";
	echo "<tr>";
			echo "<th rowspan='1'></th>";
			echo "<th colspan='1' style='text-align: center;'>TRP</th>";
			echo "<th colspan='1' style='text-align: center;'>TIS</th>";
			echo "<th colspan='1' style='text-align: center;'>TRP</th>";
			echo "<th colspan='1' style='text-align: center;'>TIS</th>";
	echo "</tr>";
	
	// Print ranking row
	echo "<tr>";
			echo "<th>Ranking</th>";
			echo "<td>" . (int)$TRP_rank_freespace['rank'] . "</td>";
			echo "<td>" . (int)$TIS_rank_freespace['rank'] . "</td>";
			echo "<td>" . (int)$TRP_rank_SAM_Right['rank'] . "</td>";
			echo "<td>" . (int)$TIS_rank_SAM_Right['rank'] . "</td>";
	echo "</tr>";
	
	// Print score row
	echo "<tr>";
			echo "<th>Score</th>";
			echo "<td>" . number_format(round($TRP_rank_freespace['score'],2),2,'.','') . "</td>";
			echo "<td>" . number_format(round($TIS_rank_freespace['score'],2),2,'.','') . "</td>";
			echo "<td>" . number_format(round($TRP_rank_SAM_Right['score'],2),2,'.','') . "</td>";
			echo "<td>" . number_format(round($TIS_rank_SAM_Right['score'],2),2,'.','') . "</td>";
	echo "</tr>";
	
	echo "</table>";
}
?>