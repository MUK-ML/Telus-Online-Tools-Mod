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

//connect to DB
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

$tcg_subject = isset($_GET['tcg_subject']) ? (int)$_GET['tcg_subject'] : null;
$subject_ref_id = isset($_GET['subject_ref_id']) ? (int)$_GET['subject_ref_id'] : null;
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$ranking_id = isset($_GET['ranking_id']) ? (int)$_GET['ranking_id'] : '';
$readOnly = isset($_GET['RO']) ? (bool)$_GET['RO'] : false;

if ($ranking_id !== '') {
    // Get all items and previously captured data for specific ranking
    $sqlSELECT = "
        SELECT 
            ti.`item_id`,
            ti.`item_description`,
            pro_i.`captured_data`,
            ti.`item_unit`,
            ph.display_name AS 'phase_name',
            ph.phase_id,
            u.display_name AS 'user_name',
            pro_i.last_modified,
            ti.order,
            ti.enabled
        FROM {$score_testcase_item_table} AS ti
        LEFT JOIN {$score_project_items_table} AS pro_i 
            ON pro_i.`testcase_item_id` = ti.`item_id` 
            AND pro_i.`project_id` = ?
        LEFT JOIN {$phase_table} AS ph ON ph.phase_id = pro_i.phase_id
        LEFT JOIN {$user_table} AS u ON u.user_id = pro_i.last_modified_by
        LEFT JOIN {$score_sub_category_table} AS subCat 
            ON subCat.category_id = ti.sub_category_id
        WHERE ti.enabled = 1 
        AND subCat.ranking_id = ?
        ORDER BY -ti.order DESC, ti.item_id ASC";

    $sqlParams = [
        $project_id,
        $ranking_id
    ];
    $sqlParamsType = "ii";
    
    // Get phases
    $sqlSELECT_phase = "
        SELECT 
            p.phase_id,
            p.`display_name` AS 'phase_name'
        FROM version_control AS verC
        LEFT JOIN phases AS p ON verC.`phase_id` = p.`phase_id`
        WHERE verC.`project_id` = ?
        ORDER BY verC.`phase_id` DESC";
    
    $result_phase = $DB_SECURE->query($sqlSELECT_phase, [$project_id], "i");
    $phase_rows = $result_phase->findAll();
    
    $phase = [];
    foreach($phase_rows as $row) {
        $phase[$row['phase_id']] = $row['phase_name'];
    }
} else {
    // Get all items and previously captured data for specific test case
    $sqlSELECT = "
        SELECT 
            ti.`item_id`,
            ti.`item_description`,
            pro_i.`captured_data`,
            ti.`item_unit`,
            ph.display_name AS 'phase_name',
            ph.phase_id AS 'phase_id',
            u.display_name AS 'user_name',
            pro_i.last_modified,
            ti.order,
            ti.enabled
        FROM {$score_testcase_item_table} AS ti
        LEFT JOIN {$score_project_items_table} AS pro_i 
            ON pro_i.`testcase_item_id` = ti.`item_id` 
            AND pro_i.`project_id` = ?
        LEFT JOIN {$phase_table} AS ph ON ph.phase_id = pro_i.phase_id
        LEFT JOIN {$user_table} AS u ON u.user_id = pro_i.last_modified_by
        WHERE ti.enabled = 1 
        AND ti.tcg_subject_id = ?
        AND ti.subject_ref_id = ?
        ORDER BY -ti.order DESC, ti.item_id ASC";
    
    $sqlParams = [
        $project_id,
        $tcg_subject,
        $subject_ref_id
    ];
    $sqlParamsType = "iii";
}

$result_SCORE = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
$score_rows = $result_SCORE->findAll();

// HTML Output
echo "<input type='hidden' value='" . (int)$subject_ref_id . "' id='score_subject_ref_id' />";
echo "<div style='display: none;' id='score_project_id'>" . (int)$project_id . "</div>";

if (!$readOnly) {
	#generate new CSRF token
	create_csrf_token();
	
	echo "<input type='hidden' id='token' value='".$_SESSION['csrf_token']."' />";
    echo "<div id='score_save_btn' style='float: right;'>";
    echo "<span class='ds'>";
    echo "<span class='lsbb'>";
    echo "<input class='lsb' type='button' value='Save Value(s)'>";
    echo "</span>";
    echo "</span>";
    echo "</div>";
    echo "<div class='clear'></div>";
}

echo "<div id='score_history_wrapper' style='display: none;'></div><br/>";
echo "<table id='score_table' border=1 style='border-collapse: collapse;'>";
echo "<tr>";
echo "<th width='150'>Item Description<br>(Click to view History)</th>";
echo "<th width='140'>Captured Value</th>";
echo "<th width='80'>Captured Phase</th>";
echo "<th width='100'>Modified By</th>";
echo "<th width='120'>Modified Date</th>";
echo "</tr>";

foreach($score_rows as $row) {
    echo "<tr>";
    echo "<td><div style='cursor: pointer;font-weight: bold;color: #49166D;' id='score_history-" . 
         (int)$row['item_id'] . "'>" . htmlspecialchars($row['item_description'], ENT_QUOTES) . "</div></td>";
    echo "<td>";
    
    if ($readOnly) {
        if($row['captured_data'] != '') {
            echo htmlspecialchars($row['captured_data'], ENT_QUOTES) . " " . 
                 htmlspecialchars($row['item_unit'], ENT_QUOTES);
        }
    } else {
        echo "<input id='score_data-" . (int)$row['item_id'] . 
             "' class='score_value_box' type='textbox' style='text-align: right;' value='" . 
             htmlspecialchars($row['captured_data'] ?? '', ENT_QUOTES) . 
             "' size='12' maxlength='13' onkeyup='if(this.value.length>14) {this.value=this.value.substr(0,12)}'/> " . 
             htmlspecialchars($row['item_unit'] ?? '', ENT_QUOTES);
    }
    echo "</td>";
    echo "<td>";
    
    if ($ranking_id !== '') {
        echo "<select id='phase-" . (int)$row['item_id'] . "' class='score_phase_box'>";
        foreach ($phase as $id => $name) {
            echo "<option value='" . (int)$id . "'" . 
                 ($row['phase_id'] == $id ? " selected" : "") . ">" . 
                 htmlspecialchars($name, ENT_QUOTES) . "</option>";
        }
        echo "</select>";
    } else {
        echo htmlspecialchars($row['phase_name'], ENT_QUOTES);
    }
    
    echo "</td>";
    echo "<td>" . htmlspecialchars($row['user_name'] ?? '', ENT_QUOTES) . "</td>";
    echo "<td>" . htmlspecialchars($row['last_modified'] ?? '', ENT_QUOTES) . "</td>";
    echo "</tr>";
}
echo "</table>";
?>