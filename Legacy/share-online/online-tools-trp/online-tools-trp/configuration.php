<?php
#application functions
include("app_functions.php");

//provided by Alex.  Used to capture domain of the URL.
include("page_url.php");

$favicon_link = "/images/favicon.ico";

//timezone
date_default_timezone_set("America/Toronto");

//this CSS imports other CSS files
$main_css_link = http_site_url(false,false)."/css/stylesheets.css";

//topNav
$logout_link = "";

//max number of phases displayed in validation tool UI
$max_phase_col = 5;

//DB setting
$server = $_SERVER['DB_HOST'];
$DBusername = $_SERVER['DB_USERNAME'];
$DBpassword = $_SERVER['DB_PASSWORD'];
$DBPort = $_SERVER['DB_PORT'];
$DBname = $_SERVER['DB_NAME_TRP'];
$DBname_SL = $_SERVER['DB_NAME_SL'];


//ubuntu server (development db name)
//$DBname = "trp_online_tool_dev";

//Single Login settings
$single_login_url = $_SERVER['DOMAIN_URL'];
$single_login_passcode = config_load('single_login_passcode');

//session
$session_name_public = config_load("cookie_name_public");

/**
* Session storage configuration.
* SESSION_STORAGE_DRIVER supports: database | files
*/
if (!defined('SESSION_STORAGE_DRIVER')) {
	define('SESSION_STORAGE_DRIVER', 'database');
}

if (!defined('SESSION_STORAGE_TABLE')) {
	define('SESSION_STORAGE_TABLE', 'php_session_store');
}

if (!defined('SESSION_STORAGE_TTL')) {
	define('SESSION_STORAGE_TTL', 7200);
}

//table names (might change when merging to alex's tools)
$project_table = "projects";
$brand_table = "brands";
$category_table = "device_category";
$lab_assignment_table = "lab_assignment";
$phase_table = "phases";
$tier_table = "realization_tier";
$user_table = "users";
$user_type_table = "user_type";
$vendor_table = "vendors";
$tcg_subject_table = "tcg_subjects";
$project_inscope_subject = "project_inscope_subject";
$test_case_table = "test_cases";
$test_case_update_table = "test_case_update";
$version_table = "versions";
$version_control_table = "version_control";
$test_result_table = "test_results";
$test_result_type_table = "test_result_type";
$tdg_req_table = "tdg_requirement";
$tcg_group_table = "tcg_group";
$tcgSub_comment_table = "tcg_subject_test_comment";
$mb_relation_table = "mb_relation";

//SCORE
$score_history_table = "score_history";
$score_project_items_table = "score_project_items";
$score_ranking_table = "score_ranking";
$score_sub_category_table = "score_sub_category";
$score_testcase_item_table = "score_testcase_item";

//RMS
$rms_version_table = "rms_versions";
$rms_req_table = "rms_requirements";
$rms_req_header_table = "rms_requirement_header";
$rms_req_level_table = "rms_req_level";
$rms_issue_level_table = "rms_issue_level";
$rms_multibrand_table = "rms_multibrand";
$rms_subject_table = "rms_subjects";
$rms_external_requirement_table = "rms_external_requirements";
$rms_diagram_table = "rms_diagram";
$rms_format_table = "rms_requirement_format";

//TRPMS
$trpms_version_table = "trpms_versions";
$trpms_subject_table = "trpms_subjects";
$trpms_test_case_table = "trpms_test_cases";
$trpms_multibrand_table = "trpms_multibrand";
$trpms_header_table = "trpms_test_case_header";


$diagram_path = "uploads/diagrams/";
$ext_attachment_path = "uploads/ext_attachment/";

$changes_log_table = "db_changes_log";

//old trp database tables
$old_trpDB_requirement_mapping_table = "tblmappingtcgtotdg";
$old_trpDB_test_case_table = "tbltcg_test_cases";

//login info
$inactive = 3600; //session expires in 60 minutes

?>