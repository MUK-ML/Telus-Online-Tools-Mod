<?php
defined('_RUN') or define('_RUN', 1);

$include_path = '/var/www/html/php_libraries';
set_include_path(get_include_path() . PATH_SEPARATOR . $include_path);

session_name('PC_APPDEV_PUBLIC');

// Load config early to register db-backed session handler before session_start()
require_once("application.dbconfig.php");
require_once("application.config.php");

$sessionDriver = strtolower((string)(defined('SESSION_STORAGE_DRIVER') ? SESSION_STORAGE_DRIVER : 'database'));
$sessionTable = (string)(defined('SESSION_STORAGE_TABLE') ? SESSION_STORAGE_TABLE : 'php_session_store');
$sessionTtl = (int)(defined('SESSION_STORAGE_TTL') ? SESSION_STORAGE_TTL : 7200);
if ($sessionTtl <= 0) { $sessionTtl = 7200; }
@ini_set('session.gc_maxlifetime', (string)$sessionTtl);

if ($sessionDriver === 'database') {
	$DB_SESSION = new mysqli(
		$dbconfig['server'],
		$dbconfig['username'],
		$dbconfig['password'],
		$dbconfig['database'],
		(int)$dbconfig['port']
	);
	if (!$DB_SESSION->connect_error) {
		include_once('class.session_database.php');
		$sessionHandler = new Session_Database($DB_SESSION, $sessionTable, $sessionTtl);
		session_set_save_handler($sessionHandler, true);
	}
}

session_start();

include_once "class.storage.php";
include_once('functions.main.php'); 
require_once("application.functions.php");
$storage = new Storage();

//db connection
require_once("application.dbconfig.php");
require_once("application.config.php");
include('php_libraries/database/core.php');
$db_class = new dbclass;
include('php_libraries/database/mysql.php');
include('php_libraries/database/database.php');
// db definition
$sql_db = 'mysql';
$DB_old = new $sql_db;
/**
* Connect to the database
*/

$DB = new mysqli($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database'],(int)$dbconfig['port']);
$DB_SECURE = new Database($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database'],(int)$dbconfig['port']);

$DB_SECURE->query("SET sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");

unset($dbconfig);

$single_login_url = config_load('single_login_url');

if (!isset(($Session))) {	
	if (isset($_COOKIE['PHPSESSID'])) {	
		
		include_once('class.session_public.php'); 

		//default classes in session_public construct
		require_once("modules/class.index.php");
		require_once("modules/class.login.php");
	
		$vars['IP_ADDRESS'] = $_SERVER['REMOTE_ADDR'];

		$Session = new Session_Public;
	}
	else {
		html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
		exit();
	}
}

//check for active session against db table
$_checkResult = $Session->CheckSessionTable();

if (!$_checkResult) {
	html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
	exit();
}

//restrict direct access
if (!isset($_SERVER['HTTP_REFERER']) OR parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST) != $_SERVER['SERVER_NAME']){
	echo 'Something went wrong.  Please re-login and try again.';
	exit();
} 

#look for file upload error
if (!isset($_FILES['attachment']) OR $_FILES['attachment']['error'] !== 0) {
	echo htmlspecialchars("File upload failed.  Please try again.", ENT_QUOTES, 'UTF-8');
	exit();
}

#do we have matching csrf token?
if (!isset($_POST['token']) || !validate_csrf_token($_POST['token'])) {
	echo htmlspecialchars("Page token expired.  Please refresh the page and try again.", ENT_QUOTES, 'UTF-8');
	exit();
}

#is it a valid session?
$timeout_result = true;
if( !$_SESSION['S_LAST_ACTIVITY'] ){
	echo htmlspecialchars("Session expired.  Please refresh the page and try again.", ENT_QUOTES, 'UTF-8');
	exit();
}
// session expired?  kick out
if ( date_time_diff( $_SESSION['S_LAST_ACTIVITY'],time(),'minutes' ) > 120 ){
	echo htmlspecialchars("Session expired.  Please refresh the page and try again.", ENT_QUOTES, 'UTF-8');
	exit();
}

$path = "uploads/charters/";

$attachment_category_id = isset($_POST['attachment_category_id']) ? (int)$_POST['attachment_category_id'] : 0;

//Pull item information, find out whether we are expecting pdf or csv.
if ($attachment_category_id === 119) {
	$valid_formats = ["csv"];
	
	$size_limit_mb = 15; //15MB
	
	$mime_type_match = ["text/plain","text/csv"];
}
elseif($attachment_category_id === 116) {
	$valid_formats = ["pdf"];
	
	$size_limit_mb = 2; //2MB
	
	$mime_type_match = ["application/pdf"];
}	
else {
	echo htmlspecialchars("File type not supported.  Please contact administrator.", ENT_QUOTES, 'UTF-8');
	exit();
}

$error_message ="<span style='font-size: 8pt;'>Max size: ".$size_limit_mb."MB<br/><br/>Supported File type: ".implode(", ",$valid_formats)."</span>";

if (isset($_POST) and $_SERVER["REQUEST_METHOD"] == "POST") {
    //get image info
    $name = $_FILES["attachment"]["name"];
	
	//remove null byte
	$name = str_replace("\0", "", trim($name));
	$name = str_replace(chr(0), "", $name);
	
	//filter filename
	$name = filter_filename($name);
	
    $size = $_FILES["attachment"]["size"];

    //get project_id, item_id
	$project_id = isset($_POST["attachment_project_id"]) ? preg_replace('/[^0-9]/', '', $_POST["attachment_project_id"]) : '';
	$item_id = isset($_POST["attachment_item_id"]) ? preg_replace('/[^0-9]/', '', $_POST["attachment_item_id"]) : '';

	if ($project_id === '' || $item_id === '') {
		echo htmlspecialchars("Invalid project or item id.", ENT_QUOTES, 'UTF-8');
		exit();
	}

	$currentUserId = isset($Session->user['U_USER_ID']) ? (int)$Session->user['U_USER_ID'] : 0;
	if ($currentUserId <= 0) {
		echo htmlspecialchars("Session expired.  Please refresh the page and try again.", ENT_QUOTES, 'UTF-8');
		exit();
	}

	// app_user_project_access depends on global user preferences.
	$preferences = app_users_preferences($currentUserId);
	if (!app_user_project_access((int)$project_id, $currentUserId)) {
		echo htmlspecialchars("You do not have access to this project.", ENT_QUOTES, 'UTF-8');
		exit();
	}

    $cloudChartersPath = "uploads/charters/";

    if (strlen($name)) {
		
        //check if there are any space in the file name, replace it with underscore
        if (strpos($name, " ") !== false) {
            $name = str_replace(" ", "_", $name);
        }

        //remove double quote and single quote characters
        $name = preg_replace("/[^a-z0-9_\.\-[:space:]]/i", "_", $name);

        $name_arr = explode(".", $name);
        $ext = array_pop($name_arr);
        $txt = implode(".", $name_arr);
		
		//limit filename length to max of 50 characters, trim trailing hyphens left by truncation
		$txt = rtrim(substr($txt,0,50), '-');	

        if (in_array(strtolower($ext), $valid_formats)) {
			
            //make sure file size is less than size limit
            if ($size <= (1024*1024*$size_limit_mb) ) {

							$uploaded_content_type = $_FILES['attachment']['type'];

							// For CSV files
							if ($attachment_category_id === 119) {
									$expected_content_types = ["text/csv", "text/plain", "application/csv"];
									if (!in_array($uploaded_content_type, $expected_content_types)) {
										echo htmlspecialchars("Content-Type header mismatch for CSV file.", ENT_QUOTES, 'UTF-8');
											exit();
									}
							}
							// For PDF files  
							elseif($attachment_category_id === 116) {
									if ($uploaded_content_type !== "application/pdf") {
										echo htmlspecialchars("Content-Type header mismatch for PDF file.", ENT_QUOTES, 'UTF-8');
											exit();
									}
							}
				//check mime type				
				$finfo = finfo_open(FILEINFO_MIME); 
				$mime_type = explode(";",finfo_file($finfo, $_FILES['attachment']['tmp_name']));
				finfo_close($finfo);
				if (in_array($mime_type[0],$mime_type_match)) {
					//prepend to file name: [project_id]-[item_id]-attachment_name
					$actual_attachment_name = $txt . '-'.uniqid()."." . $ext;
					$tmp = $_FILES["attachment"]["tmp_name"];
					$objectName = $path . $project_id . "-" . $item_id . "-" . $actual_attachment_name;
										
					#find previously uploaded files for this field.  Delete if exist
					$_matching_list = $storage->list_objects_with_prefix($path . $project_id . "-" . $item_id . "-");
					
					if (!empty($_matching_list)) {
						foreach($_matching_list AS $_obj_name) {
							$storage->deleteObject($_obj_name);
						}
					}
				
					// Check for virus
					if (config_load('filescanner_status')==1) {
						//try default scanner
						$fileScanResult = $storage->scanFileForViruses($tmp);
						
						//if empty result came back, then we try alternative scanner url
						if(!isset($fileScanResult['scanDetails']['isInfected'])) {
							$fileScanResult = $storage->scanFileForViruses($tmp,config_load('filescanner_alt_url'));
						}
						
						// do we have scan result? if no, then report back to user
						if(!isset($fileScanResult['scanDetails']['isInfected'])) {
							echo htmlspecialchars("File scanner failed  Please contact administrator.", ENT_QUOTES, 'UTF-8');
							exit();	
						}
						elseif($fileScanResult['scanDetails']['isInfected'] == true) {
							echo htmlspecialchars("File is infected with virus. Upload failed.", ENT_QUOTES, 'UTF-8');
							exit();	
						}					
					}
					
					if ($storage->uploadObject($objectName, $tmp)) {
						$file =
							"/pc/cloudObjectData.php?object=" .
							$cloudChartersPath . $project_id . "-" . $item_id . "-" . $actual_attachment_name;

						$safeItemId = htmlspecialchars((string)$item_id, ENT_QUOTES, 'UTF-8');
						$safeAttachmentName = htmlspecialchars($actual_attachment_name, ENT_QUOTES, 'UTF-8');
						$safeDataFileName = htmlspecialchars($project_id . "-" . $item_id . "-" . $actual_attachment_name, ENT_QUOTES, 'UTF-8');
						$safeFileUrl = htmlspecialchars($file, ENT_QUOTES, 'UTF-8');

						echo "<div id='attachment_link_wrapper-" .
							$safeItemId .
							"-" .
							$safeAttachmentName .
							"'><button type='button' data-filename='".
													$safeDataFileName .
													"' id='delete_attachment_btn-" .
							$safeItemId .
							"-" .
							$safeAttachmentName .
							"' class='btn btn-danger btn-mini'><i class='icon-remove icon-white'></i></button> <a href='" .
							$safeFileUrl .
							"' target='_blank'>" .
							$safeAttachmentName .
							"</a></div>";
					} else {
						echo htmlspecialchars("failed", ENT_QUOTES, 'UTF-8');
					}
				}
				else {
					echo htmlspecialchars("File error.  Please check the file and try again.", ENT_QUOTES, 'UTF-8');
					exit();
				}
            } else {
                echo $error_message;
            }
        } else {	
            echo $error_message;
        }
    } else {
        echo $error_message;
    }

    exit();
}
?>