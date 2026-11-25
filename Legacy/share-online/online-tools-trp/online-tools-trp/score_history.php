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

$project_id = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
$item_id = isset($_POST['item_id']) ? (int)$_POST['item_id'] : 0;
$item_name = isset($_POST['item_name']) ? htmlspecialchars($_POST['item_name'], ENT_QUOTES) : '';

$sqlSELECT = "
    SELECT 
        h.`description`,
        h.`modified_date`,
        u.`display_name` AS 'modified_by', 
        pOld.`display_name` AS 'old_phase', 
        pNew.`display_name` AS 'new_phase', 
        h.`old_value`, 
        h.`new_value`
    FROM {$score_history_table} AS h
    LEFT JOIN {$user_table} AS u ON u.`user_id` = h.`modified_by`
    LEFT JOIN {$phase_table} AS pOld ON pOld.`phase_id` = h.`old_phase_id`
    LEFT JOIN {$phase_table} AS pNew ON pNew.`phase_id` = h.`phase_id`
    WHERE project_id = ? AND item_id = ?
    ORDER BY modified_date DESC";

$sqlParams = [
    (int)$project_id,
    (int)$item_id
];
$sqlParamsType = "ii";

$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
$rows = $result->findAll();
$count = count($rows);

echo "<div style='text-decoration: underline;float: left;font-weight: bold;padding-top: 7px;padding-bottom: 10px;color: #49166D;'>{$item_name} - History</div>";
//save button
echo "<div id='score_history_close' style='padding-left: 20px; float: left;'>";
echo "<span class='ds'>";
    echo "<span class='lsbb'>";
        echo "<input class='lsb' type='button' value='Close History'>";
    echo "</span>";
echo "</span>";
echo "</div>";
echo "<div class='clear'></div>";
echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr>";
echo "<th style='width: 100px;word-wrap: break-word;'>Date Modified</th>";
echo "<th style='width: 200px;'>Action</th>";
echo "<th style='width: 120px;'>Phase</th>";
echo "<th style='width: 120px;'>Value</th>";
echo "<th style='width: 100px;'>Modified By</th>";
echo "</tr>";
if ($count == 0) {
    echo "<tr>";
            echo "<td colspan='5'>No history for this item.</td>";
    echo "</tr>";
}
else {
    foreach($rows as $row){
        echo "<tr>";
            echo "<td style='width: 80px;word-wrap: break-word;'>" . htmlspecialchars($row['modified_date'], ENT_QUOTES) . "</td>";
            echo "<td style='width: 200px;word-wrap: break-word;'>" . htmlspecialchars($row['description'], ENT_QUOTES) . "</td>";
            echo "<td style='width: 120px;word-wrap: break-word;'>Old: " . htmlspecialchars($row['old_phase'], ENT_QUOTES) . "<br>New: " . htmlspecialchars($row['new_phase'], ENT_QUOTES) . "</td>";
            echo "<td style='width: 120px;word-wrap: break-word;'>Old: " . htmlspecialchars($row['old_value'], ENT_QUOTES) . "<br>New: " . htmlspecialchars($row['new_value'], ENT_QUOTES) . "</td>";
            echo "<td style='width: 100px;word-wrap: break-word;'>" . htmlspecialchars($row['modified_by'], ENT_QUOTES) . "</td>";
        echo "</tr>";
    }
}
echo "</table>";
?>