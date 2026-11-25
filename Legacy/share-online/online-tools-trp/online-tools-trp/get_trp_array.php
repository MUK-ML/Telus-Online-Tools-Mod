<?php

if (!isset($_GET['key']) || $_GET['key'] != 'kd98djel') {
    echo "Access Denied";
} else {
    include("configuration.php");
		require_once("database/database.php");
    
    // Restrict direct access, only load from referer of this domain
    Disable_Direct_Access();
    
    $DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
    $DB_SECURE->query("SET NAMES utf8");
    
    // This script gets TRP information in a json format
    
    // Phases VR, V1, V2
    $phases = [1, 3, 5, 6];
    
    // Format to TRP tier_id
    $tier = (int)$_GET['tier'];
    if ($tier <= 2) $tier = 1;
    elseif ($tier <= 4) $tier = 2;
    elseif ($tier == 5) $tier = 3;
    
    // UE/SIM program
    $ue_program = ($tier == 6) ? 0 : 1;
    $sim_program = ($tier == 6) ? 1 : 0;
    
    $category = $_GET['category'];
    $brands = explode(",", $_GET['brands']);
    
    // Scope array brand->version->phase->primary/secondary
    $scope_arr = [];
    
    // Get all TRP versions (15 should cover 7 years of TRP versions)
    $sqlSELECT = "
        SELECT *
        FROM versions
        ORDER BY version_id DESC
        LIMIT 15";
        
    $result = $DB_SECURE->query($sqlSELECT);
    $rows = $result->findAll();
    
    foreach ($rows as $row) {
        $_version_id = $row['version_id'];
        
        if ($category == '') {
            $scope_arr[$_version_id] = $row['display_name'];
        } else {
            foreach ($brands as $_brand_id) {
                foreach ($phases as $_phase_id) {
                    $sqlSELECT = "
                        SELECT  
                          tc.tcg_subject,  
                          ts.display_name AS 'test_area_name',
                          COUNT(tc.test_case_id) AS tc_count
                        FROM
                          test_cases AS tc 
                          LEFT JOIN tcg_subjects AS ts ON ts.tcg_subject_id = tc.tcg_subject 
                          LEFT JOIN device_category AS dc ON dc.display_name = ? 
                        WHERE tc.tier >= ? 
                          AND tc.inscope_device_category LIKE CONCAT('%,', dc.device_category_id, ',%') 
                          AND tc.inscope_brands LIKE ?
                          AND tc.inscope_phases LIKE ?
                          AND tc.version_control LIKE ?
                          AND " . ($ue_program == 1 ? "ue_program = 1" : "sim_program = 1") . "
                        GROUP BY tc.tcg_subject
                        ORDER BY ts.display_name";
                    
                    $sqlParams = [
                        $category,
                        ($tier == 6 ? 1 : $tier),
                        "%,{$_brand_id},%",
                        "%,{$_phase_id},%",
                        "%,{$_version_id},%"
                    ];
                    $sqlParamsType = "sisss";
                    
                    $resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
                    $rowsTemp = $resultTemp->findAll();
                    
                    if (!empty($rowsTemp)) {    
                        $test_area_arr = [];
                        $tc_count_arr = [];
                        foreach ($rowsTemp as $rowTemp) {
                            $test_area_arr[$rowTemp['tcg_subject']] = $rowTemp['test_area_name'];
                            $tc_count_arr[$rowTemp['tcg_subject']] = $rowTemp['tc_count'];
                        }
                        $scope_arr[$_brand_id][$_version_id]['version_name'] = $row['display_name'];
                        $scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id]['primary'] = $test_area_arr;
                        $scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id]['primary_tc_count'] = $tc_count_arr;
                    } else {
                        $scope_arr[$_brand_id][$_version_id]['version_name'] = $row['display_name'];
                        $scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id]['primary'] = 'No Scope';
                    }
                    
                    // Ensure RIA and PC-V are listed for non-VR phases
                    if ($_phase_id != "1") {
                        if (!isset($test_area_arr[15])) {
                            $test_area_arr[15] = "RIA";
                            $tc_count_arr[15] = 0;
                        }
                        if (!isset($test_area_arr[47])) {
                            $test_area_arr[47] = "PC-V";
                            $tc_count_arr[47] = 0;
                        }
                    }
                    
                    // For secondary multi-brand scope
                    $sqlSELECT = "
                        SELECT  
                          tc.tcg_subject,
                          ts.display_name AS 'test_area_name',
                          COUNT(tc.test_case_id) AS tc_count
                        FROM
                          test_cases AS tc 
                          LEFT JOIN tcg_subjects AS ts ON ts.tcg_subject_id = tc.tcg_subject 
                          LEFT JOIN device_category AS dc ON dc.display_name = ? 
                        WHERE tc.tier >= ? 
                          AND tc.inscope_device_category LIKE CONCAT('%,', dc.device_category_id, ',%') 
                          AND tc.inscope_brands LIKE ?
                          AND tc.inscope_phases LIKE ?
                          AND tc.version_control LIKE ?
                          AND " . ($ue_program == 1 ? "ue_program = 1" : "sim_program = 1") . "
                          AND (tc.multibrand_option = 1 OR tc.multibrand_option = 3)
                        GROUP BY tc.tcg_subject
                        ORDER BY ts.display_name";
                    
                    $resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
                    $rowsTemp = $resultTemp->findAll();
                    
                    if (!empty($rowsTemp)) {    
                        $test_area_arr = [];
                        $tc_count_arr = [];
                        foreach ($rowsTemp as $rowTemp) {
                            $test_area_arr[$rowTemp['tcg_subject']] = $rowTemp['test_area_name'];
                            $tc_count_arr[$rowTemp['tcg_subject']] = $rowTemp['tc_count'];
                        }
                        $scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id]['secondary'] = $test_area_arr;
                        $scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id]['secondary_tc_count'] = $tc_count_arr;
                    } else {
                        $scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id]['secondary'] = 'No Scope';
                    }
                }            
            }
        }
    }    
    
    if (!empty($scope_arr)) {
        $return = [ 
            'data' => true,
            'content' => $scope_arr,
            'message' => false
        ];        
    } else {
        $return = [ 
            'data' => false,
            'message' => false
        ];
    }
    
    // Json return
    echo json_encode($return);
}
?>