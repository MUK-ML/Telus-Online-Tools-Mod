<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="author" content="Iris Wu (Alexander Guevara's css template)" />
    <title>Past Results from all projects</title>
<?php
    include("configuration.php"); 
    require_once("database/database.php");

    // Start session
    Start_Session();

    // Check if session is active
    CheckSession();

    // Restrict direct access, only load from referer of this domain
    Disable_Direct_Access();
?>
    <link rel="icon" type="image/ico" href="<?php echo $favicon_link?>"> 
    <link rel="stylesheet" type="text/css" href="<?php echo $main_css_link ?>" />
    
    <!--****************************************BEGIN = jquery from alex's template*****************************-->
    <script type="text/javascript" src="<?php echo http_site_url(false, false) . "/js/jquery-4.0.0.min.js"; ?>"></script>
    <script type="text/javascript" src="<?php echo http_site_url(false, false) . "/js/custom_jquery.js?v=" . filemtime(__DIR__ . "/js/custom_jquery.js"); ?>"></script>
</head>
<body>
<?php 
    
// Connect to DB
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

// Get test area name
$sqlSELECT = "SELECT display_name FROM {$tcg_subject_table} WHERE tcg_subject_id = ?";
$resultTemp = $DB_SECURE->query($sqlSELECT, [(int)$_GET['tcg_subject_id']], "i");
$rowTemp = $resultTemp->findOne();

$tcgSubName = $rowTemp['display_name'];
    
$project_id = (int)$_GET['project_id'];
$subject_ref_id = (int)$_GET['subject_ref_id'];
$tcg_subject_id = (int)$_GET['tcg_subject_id'];

// Get test case name
$sqlSELECT = "SELECT test_case_name, related_tc_trp_id, related_tc_ref_id 
              FROM {$test_case_table} 
              WHERE subject_ref_id = ? AND tcg_subject = ? 
              ORDER By Version";
$resultTemp = $DB_SECURE->query($sqlSELECT, [$subject_ref_id, $tcg_subject_id], "ii");
$rowsTemp = $resultTemp->findAll();

$_related_tc_arr = array();
foreach ($rowsTemp as $rowTemp) {
    $test_case_name = $rowTemp['test_case_name'];
    
    // Related test case?
    if (!empty($rowTemp['related_tc_trp_id']) && !empty($rowTemp['related_tc_ref_id'])) {
        $_related_tc_arr[] = array(
            'related_tc_trp_id' => $rowTemp['related_tc_trp_id'],
            'related_tc_ref_id' => $rowTemp['related_tc_ref_id']
        );
    }
}

// Hidden filter value
echo "<div id='current_vendorf' style='display: none;'>" . htmlspecialchars($_GET['vendorf']) . "</div>";
echo "<div id='current_brandf' style='display: none;'>" . htmlspecialchars($_GET['brandf']) . "</div>";
echo "<div id='current_phasef' style='display: none;'>" . htmlspecialchars($_GET['phasef']) . "</div>";
echo "<div id='current_resultf' style='display: none;'>" . htmlspecialchars($_GET['resultf']) . "</div>";
echo "<div id='current_subject_ref_id' style='display: none;'>" . htmlspecialchars($_GET['subject_ref_id']) . "</div>";
echo "<div id='current_tcg_subject_id' style='display: none;'>" . htmlspecialchars($_GET['tcg_subject_id']) . "</div>";
echo "<div id='current_project_id' style='display: none;'>" . htmlspecialchars($_GET['project_id']) . "</div>";

echo "<div style='margin: 0 auto;padding-top: 20px; width: 800px;'>";
echo "<div id='result_summary_wrapper' style='float: left; font-weight: bold;padding-bottom: 10px;'>( " . htmlspecialchars($tcgSubName) . "-" . htmlspecialchars($_GET['subject_ref_id']) . " ) " . htmlspecialchars($test_case_name) . "</div>";
// Clear all filter button
echo "<div id='clear_pastresult_Filter_Btn' style='float: left; font-weight: bold; padding-bottom: 10px; padding-left: 30px;cursor: pointer;color: #C98657; vertical-align: middle;'><div class='filter_links' style='float: left;padding-right: 2px;border: 0px;'>Clear All Filters</div><img src='images/broom.png'/></div>";
echo "<div class='clear'></div>";

$sqlSELECT = "SELECT v.display_name AS vendor, p.project_name, ph.display_name AS phase, 
                     ph.phase_order AS phase_order, trt.display_name AS result, 
                     b.display_name AS brand, tr.comment, tr.result_type_id, 
                     u.display_name AS tester, ut.display_name AS lab,
                     sub.display_name AS tcg_subject_name, tc.subject_ref_id, tc.tcg_subject
              FROM {$test_result_table} AS tr
              LEFT JOIN {$project_table} AS p ON tr.project_id = p.project_id
              LEFT JOIN {$vendor_table} AS v ON p.vendor_id = v.vendor_id
              LEFT JOIN {$phase_table} AS ph ON tr.phase_id = ph.phase_id
              LEFT JOIN {$test_result_type_table} AS trt ON tr.result_type_id = trt.result_type_id
              LEFT JOIN {$test_case_table} AS tc ON tr.test_case_id = tc.test_case_id
              LEFT JOIN {$brand_table} AS b ON p.brand_id = b.brand_id
              LEFT JOIN {$user_table} AS u ON tr.tester_id = u.user_id
              LEFT JOIN {$user_type_table} AS ut ON u.user_type = ut.user_type_id
              LEFT JOIN {$tcg_subject_table} AS sub ON sub.tcg_subject_id = tc.tcg_subject
              WHERE (";

$sqlParams = [];
$sqlParamsType = "";

if (!empty($_related_tc_arr)) {
    foreach($_related_tc_arr as $_key => $_data) {
        $sqlSELECT .= "(tc.subject_ref_id = ? AND tc.tcg_subject = ?) OR ";
        $sqlParams[] = (int)$_data['related_tc_ref_id'];
        $sqlParams[] = (int)$_data['related_tc_trp_id'];
        $sqlParamsType .= "ii";
    }
}

$sqlSELECT .= "(tc.subject_ref_id = ? AND tc.tcg_subject = ?)) 
               AND tr.project_id <> ? 
               AND tr.result_type_id IS NOT NULL";

$sqlParams[] = $subject_ref_id;
$sqlParams[] = $tcg_subject_id;
$sqlParams[] = $project_id;
$sqlParamsType .= "iii";

// Check filters
// Vendor
if ($_GET['vendorf'] != 0) {
    $sqlSELECT .= " AND p.vendor_id = ?";
    $sqlParams[] = (int)$_GET['vendorf'];
    $sqlParamsType .= "i";
}

// Brand
if ($_GET['brandf'] != 0) {
    $sqlSELECT .= " AND p.brand_id = ?";
    $sqlParams[] = (int)$_GET['brandf'];
    $sqlParamsType .= "i";
}

// Phase
if ($_GET['phasef'] != 0) {
    $sqlSELECT .= " AND tr.phase_id = ?";
    $sqlParams[] = (int)$_GET['phasef'];
    $sqlParamsType .= "i";
}

// Result
if ($_GET['resultf'] != 0) {
    $sqlSELECT .= " AND tr.result_type_id = ?";
    $sqlParams[] = (int)$_GET['resultf'];
    $sqlParamsType .= "i";
}

// Only show result under current OEM if this is OEM account
if (strpos($_SESSION['tester_type'], ",3,") !== false) {
    $sqlSELECT2 = "SELECT vendor_id FROM vendors WHERE vendor_user_id LIKE ?";
    $result2 = $DB_SECURE->query($sqlSELECT2, ["%,{$current_user_id},%"], "s");
    $row2 = $result2->findOne();
    
    $sqlSELECT .= " AND p.vendor_id = ?";
    $sqlParams[] = (int)$row2['vendor_id'];
    $sqlParamsType .= "i";
}    

$sqlSELECT .= " ORDER BY vendor, brand, phase_order, p.project_name";

echo "<table class='pastResult' >";
echo "<thead>";
echo "<tr>";
    echo "<th width='100'>";
        // Do not show vendor filter if it is vendor user account
        if (strpos($_SESSION['tester_type'], ",3,") !== false) {
            echo "Vendor";
        } else {
            echo "<div id='vendor_filter' class='filter_header' style='background-position: 50px 0;background-image: url(" . http_site_url(false,false) . "/images/filter.png)'>Vendor</div>";
            echo "<div id='vendor_list_div' class='mousescroll' style='position: absolute;display: none;'>";
                echo "<div id='vendor_list'>";
                
                    // List out all OEM
                    $sqlSELECT2 = "SELECT display_name, vendor_id FROM vendors ORDER BY display_name";
                                
                    $result2 = $DB_SECURE->query($sqlSELECT2);
                    $rows2 = $result2->findAll();
                    echo "<div id='vendorf-0' class='filter_links'>";
                    echo ($_GET['vendorf'] == 0) ? "<img src='images/tick.png'/>" : "<img src='images/untick.png'/>";
                    echo "Show All</div>";
                    foreach ($rows2 as $row2) {
                        echo "<div id='vendorf-" . htmlspecialchars($row2['vendor_id']) . "' class='filter_links'>";
                        echo ($_GET['vendorf'] == $row2['vendor_id']) ? "<img src='images/tick.png'/>" : "<img src='images/untick.png'/>";
                        echo htmlspecialchars($row2['display_name']) . "</div>";
                    }
                    echo "</div>";
                
            echo "</div>";
        }
    echo "</th>";
    echo "<th width='150'>Project Name</th>";
    echo "<th width='100'>";
    echo "<div id='brand_filter' class='filter_header' style='background-position: 50px 0;background-image: url(" . http_site_url(false,false) . "/images/filter.png)'>Brand</div>";
            echo "<div id='brand_list_div' class='mousescroll' style='position: absolute;display: none;'>";
                echo "<div id='brand_list'>";
                // List out all brands
                $sqlSELECT2 = "SELECT display_name, brand_id FROM brands ORDER BY display_name";
                            
                $result2 = $DB_SECURE->query($sqlSELECT2);
                $rows2 = $result2->findAll();
                echo "<div id='brandf-0' class='filter_links'>";
                echo ($_GET['brandf'] == 0) ? "<img src='images/tick.png'/>" : "<img src='images/untick.png'/>";
                echo "Show All</div>";
                foreach ($rows2 as $row2) {
                    echo "<div id='brandf-" . htmlspecialchars($row2['brand_id']) . "' class='filter_links'>";
                    echo ($_GET['brandf'] == $row2['brand_id']) ? "<img src='images/tick.png'/>" : "<img src='images/untick.png'/>";
                    echo htmlspecialchars($row2['display_name']) . "</div>";
                }
                echo "</div>";
            echo "</div>";
    echo "</th>";
    echo "<th width='100'>";
    echo "<div id='phase_filter' class='filter_header' style='background-position: 50px 0;background-image: url(" . http_site_url(false,false) . "/images/filter.png)'>Phase</div>";
            echo "<div id='phase_list_div' class='mousescroll' style='position: absolute;display: none;'>";
                echo "<div id='phase_list'>";
                // List out all phases
                $sqlSELECT2 = "SELECT display_name, phase_id FROM phases ORDER BY phase_order";
                            
                $result2 = $DB_SECURE->query($sqlSELECT2);
                $rows2 = $result2->findAll();
                echo "<div id='phasef-0' class='filter_links'>";
                echo ($_GET['phasef'] == 0) ? "<img src='images/tick.png'/>" : "<img src='images/untick.png'/>";
                echo "Show All</div>";
                foreach ($rows2 as $row2) {
                    echo "<div id='phasef-" . htmlspecialchars($row2['phase_id']) . "' class='filter_links'>";
                    echo ($_GET['phasef'] == $row2['phase_id']) ? "<img src='images/tick.png'/>" : "<img src='images/untick.png'/>";
                    echo htmlspecialchars($row2['display_name']) . "</div>";
                }
                echo "</div>";
            echo "</div>";
    echo "</th>";
    echo "<th width='100'>";
    echo "<div id='result_filter' class='filter_header' style='background-position: 50px 0;background-image: url(" . http_site_url(false,false) . "/images/filter.png)'>Result</div>";
            echo "<div id='result_list_div' class='mousescroll' style='position: absolute;display: none;'>";
                echo "<div id='result_list'>";
								// List out all results
								$sqlSELECT2 = "SELECT display_name, result_type_id FROM test_result_type ORDER BY result_type_id";
						
								$result2 = $DB_SECURE->query($sqlSELECT2);
								$rows2 = $result2->findAll();
								echo "<div id='resultf-0' class='filter_links'>";
								echo ($_GET['resultf'] == 0) ? "<img src='images/tick.png'/>" : "<img src='images/untick.png'/>";
								echo "Show All</div>";
								foreach ($rows2 as $row2) {
										echo "<div id='resultf-" . htmlspecialchars($row2['result_type_id']) . "' class='filter_links'>";
										echo ($_GET['resultf'] == $row2['result_type_id']) ? "<img src='images/tick.png'/>" : "<img src='images/untick.png'/>";
										echo htmlspecialchars($row2['display_name']) . "</div>";
								}
								echo "</div>";
						echo "</div>";
		echo "</th>";
		echo "<th width='150'>TC ID</th>";
		echo "<th width='200'>Comment</th>";
		echo "<th width='150'>Tested By</th>";
echo "</tr>";
echo "</thead>";        

$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
$rows = $result->findAll();

if (empty($rows)) {
		echo "<tr><td colspan='7' style='text-align: center;'>No previous result for this test case</td></tr>";
} else {
		foreach ($rows as $row) {
				echo "<tr>";
                echo "<td>" . htmlspecialchars($row['vendor'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td>" . htmlspecialchars($row['project_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td>" . htmlspecialchars($row['brand'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td>" . htmlspecialchars($row['phase'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td class='result_" . (int)$row['result_type_id'] . "'>" . htmlspecialchars($row['result'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td>" . htmlspecialchars($row['tcg_subject_name'] ?? '', ENT_QUOTES, 'UTF-8') . "-" . htmlspecialchars((string)($row['subject_ref_id'] ?? ''), ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td><div style='word-wrap: break-word;width: 200px;'>" . htmlspecialchars($row['comment'] ?? '', ENT_QUOTES, 'UTF-8') . "</div></td>";
                echo "<td>" . htmlspecialchars($row['tester'] ?? '', ENT_QUOTES, 'UTF-8') . "<br>(" . htmlspecialchars($row['lab'] ?? '', ENT_QUOTES, 'UTF-8') . ")</td>";
				echo "</tr>";
		}
}
echo "</table>";

?>
</div>
</body>
</html>