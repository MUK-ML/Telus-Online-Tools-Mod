<?php
include("configuration.php"); 
require_once("database/database.php");

// Start session
Start_Session();

// Check if session is active
CheckSession();

// Restrict direct access, only load from referer of this domain
Disable_Direct_Access();

// Initialize Database connection
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

// Display logs
if ($_POST['logType'] == 1) {
    // Show project details change log
    echo "<table class='projectInfo' cellspacing='0'>";
    echo "<thead>";
    echo "<tr class='col_name'>";
    echo "<th class='center_l'>&nbsp;</th>";
    echo "<th width='150'>Timestamp</th>";
    echo "<th>Changes</th>";
    echo "<th class='center_r'>&nbsp;</th>";
    echo "</tr>";
    echo "</thead>";
    
    // Display changes logs for this project in DESC timestamp order
    $sqlSELECT = "
        SELECT date, details 
        FROM {$changes_log_table} 
        WHERE project_id = ? 
        ORDER BY date DESC";
        
    $sqlParams = [(int)$_POST['project_id']];
    $sqlParamsType = "i";
    
    $result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
    $rows = $result->findAll();
    
    foreach ($rows as $row) {
        echo "<tr>";
        echo "<td class='center_l'>&nbsp;</td>";
        echo "<td class='even vtop'>" . htmlspecialchars($row['date']) . "</td>";
        echo "<td class='even vtop'>" . str_replace('\n', '<br>', htmlspecialchars($row['details'])) . "</td>";
        echo "<td class='center_r'>&nbsp;</td>";
        echo "</tr>";
    }
    
    echo "</table>";
}
?>