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


function search($array, $key, $value)
{
    $results = array();

    if (is_array($array))
    {
        if (isset($array[$key]) && $array[$key] == $value)
            $results[] = $array;

        foreach ($array as $subarray)
            $results = array_merge($results, search($subarray, $key, $value));
    }

    return $results;
}

?>
<div id='form-wrapper'>
    <fieldset>
        <p>
            <label for="page_transition" style="opacity: 1;font-weight: bold;color: #49166D;"><i>Review/Edit Project Results</i></label>
            <div style='padding-left: 10px;'>
                <div style='padding-left: 5px;padding-bottom: 10px;'>
                    Project: <select id='project_id'>
                        <option value='0'>Please Select a Project</option>
                        <?php
                            $sqlSELECT = "
                                SELECT 
                                    p.project_id,
                                    p.project_name, 
                                    v.display_name AS 'vendor_name', 
                                    b.display_name AS 'brand_name'
                                FROM projects AS p
                                LEFT JOIN vendors AS v ON v.`vendor_id` = p.`vendor_id`
                                LEFT JOIN brands AS b ON b.`brand_id` = p.`brand_id`
                                WHERE p.`is_enabled` = ?
                                ORDER BY vendor_name, project_name, b.`brand_id`";
                            
                            $sqlParams = [1];
                            $sqlParamsType = "i";
                            
                            $result_project = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
                            $rows = $result_project->findAll();
                            
                            $vendor = '';
                            foreach($rows as $row) {
                                if ($vendor != $row['vendor_name']) {
                                    if ($vendor != '') {
                                        echo "</optgroup>";
                                    }
                                    echo "<optgroup label='" . htmlspecialchars($row['vendor_name'] ?? '', ENT_QUOTES, 'UTF-8') . "'>";
                                    $vendor = $row['vendor_name'];
                                }
                                echo "<option value='" . (int)$row['project_id'] . "'>" . 
                                     $row['project_name'] . " :: " . 
                                     $row['brand_name'] . "</option>";    
                            }
                        ?>
                    </select>                    
                </div>
                <div style='padding-left: 5px;padding-bottom: 10px;'>
                    Ranking: <select id='ranking_id'>
                        <option value='0'>Please Select a Ranking</option>
                        <?php
                            $sqlSELECT = "
                                SELECT * 
                                FROM {$score_ranking_table} 
                                WHERE enabled = ?";
                            
                            $sqlParams = [1];
                            $sqlParamsType = "i";
                            
                            $result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
                            $rows = $result->findAll();
                            
                            foreach($rows as $row) {
                                echo "<option value='" . (int)$row['ranking_id'] . "'>" . 
                                     htmlspecialchars($row['ranking_name'], ENT_QUOTES) . "</option>";    
                            }
                        ?>
                    </select>                    
                </div>
                                    
                <div id='score_show_values' style='float: left;'>
                    <span class='ds'>
                        <span class='lsbb'>
                            <input class='lsb' type='button' value='Display Values'>
                        </span>
                    </span>
                </div>
            </div>
        </p>
    </fieldset>
    <br/>
    <fieldset>
        <p>
            <label for="page_transition" style="opacity: 1;font-weight: bold;color: #49166D;"><i>Rankings</i></label>
            <div style='padding-left: 10px;'>
                <div style='padding-left: 5px;padding-bottom: 10px;'>
                    Ranking: <select id='score_show_ranking'>
                        <option value='0'>Please Select a Ranking</option>
                        <?php
                            $sqlSELECT = "
                                SELECT * 
                                FROM {$score_ranking_table} 
                                WHERE enabled = ?";
                            
                            $sqlParams = [1];
                            $sqlParamsType = "i";
                            
                            $result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
                            $rows = $result->findAll();
                            
                            foreach($rows as $row) {
                                echo "<option value='" . (int)$row['ranking_id'] . "'>" . 
                                     htmlspecialchars($row['ranking_name'], ENT_QUOTES) . "</option>";    
                            }
                        ?>
                    </select>    
                </div>
                                    
                <div id='score_show_ranking_btn' style='float: left;'>
                    <span class='ds'>
                        <span class='lsbb'>
                            <input class='lsb' type='button' value='Display Ranking'>
                        </span>
                    </span>
                </div>
                
            </div>
            <div class='clear'></div>
            <div id='score_show_ranking_wrapper' style='padding-left: 10px;padding-top: 10px;'></div>
        </p>
    </fieldset>
</div>