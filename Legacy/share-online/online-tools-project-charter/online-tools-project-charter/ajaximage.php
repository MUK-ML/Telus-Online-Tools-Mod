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

// Set secure SQL mode to enforce data type validation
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
if (!isset($_FILES['photoimg']) OR $_FILES['photoimg']['error'] !== 0) {
	echo htmlspecialchars("File upload failed.  Please try again.", ENT_QUOTES, 'UTF-8');
	exit();
}

#do we have matching csrf token?
if (!validate_csrf_token($_POST['token'])) {
	echo htmlspecialchars("Token expired.  Please refresh the page and try again.", ENT_QUOTES, 'UTF-8');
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

//image resize function
// Function for resizing any jpg, gif, or png image files
function ak_img_resize($target, $newcopy, $w, $ext) {
    list($w_orig, $h_orig) = getimagesize($target);

    //if original width is bigger than $w, then resize
    if ($w < $w_orig) {
        $percentage = $w / $w_orig;
        $h = (int) ($h_orig * $percentage);
        $w = $w;
    } else {
        $h = $h_orig;
        $w = $w_orig;
    }

    $img = "";
    $ext = strtolower($ext);
    if ($ext == "gif") {
        $img = imagecreatefromgif($target);
    } elseif ($ext == "png") {
        $img = imagecreatefrompng($target);
    } else {
        $img = imagecreatefromjpeg($target);
    }
    $tci = imagecreatetruecolor($w, $h);
    // imagecopyresampled(dst_img, src_img, dst_x, dst_y, src_x, src_y, dst_w, dst_h, src_w, src_h)
    imagecopyresampled($tci, $img, 0, 0, 0, 0, $w, $h, $w_orig, $h_orig);

    if ($ext == "gif") {
        imagegif($tci, $newcopy);
    } elseif ($ext == "png") {
        imagepng($tci, $newcopy, 2);
    } else {
        imagejpeg($tci, $newcopy, 80);
    }
}

$path = "uploads/phones/";

$error_message =
    "<span style='font-size: 8pt;'>Max size: 2MB<br/><br/>Supported File type: GIF, PNG, JPG, JPEG.<br/><br/>Convert your image <a href='http://www.pngconverter.com/' target='blank'>Here</a></span>";

//supported file types
$valid_formats = ["png", "gif","jpg","jpeg"];
$exif_imagetype_arr = array(
	'png' => 3,
	'gif' => 1,
	'jpg' => 2,
	'jpeg' => 2
);
if (isset($_POST) and $_SERVER["REQUEST_METHOD"] == "POST") {
    //get image info
    $name = $_FILES["photoimg"]["name"];
	
	//remove null byte
	$name = str_replace("\0", "", trim($name));
	$name = str_replace(chr(0), "", $name);
	
	//filter filename
	$name = filter_filename($name);
	
	// Validate and sanitize POST input to prevent path traversal
	$project_id = isset($_POST['imageForm_project_id']) ? preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['imageForm_project_id']) : '';
	$item_id = isset($_POST['imageForm_item_id']) ? preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['imageForm_item_id']) : '';
	
	if (empty($project_id) || empty($item_id)) {
		echo htmlspecialchars('Invalid project or item ID.', ENT_QUOTES, 'UTF-8');
		exit();
	}
	
    $size = $_FILES["photoimg"]["size"];

    if (strlen($name)) {
        //check if there are any space in the file name
        if (strpos($name, " ") === false) {
            $src = $_FILES["photoimg"];
			
			//we get extension by last delimeter of "."
			$parts = explode('.', $name);
			$ext = array_pop($parts);
			$txt = implode('.', $parts);
			
			//limit filename length to max of 50 characters, trim trailing hyphens left by truncation
			$txt = rtrim(substr($txt,0,50), '-');	

            if (in_array(strtolower($ext), $valid_formats)) {
                $uploaded_content_type = $_FILES['photoimg']['type'];
                $expected_content_types = [
                    'jpg' => 'image/jpeg',
                    'jpeg' => 'image/jpeg', 
                    'png' => 'image/png',
                    'gif' => 'image/gif'
                ];
                if ($expected_content_types[strtolower($ext)] !== $uploaded_content_type) {
                    echo "Content-Type header mismatch. Upload failed.";
                    exit();
                }
                
                //check for matching file type
                // $_esif_imagetype_check = exif_imagetype($_FILES['photoimg']['tmp_name']);
                $imageInfo = getimagesize($_FILES['photoimg']['tmp_name']);
                $imageType = $imageInfo[2]; 
                if (!$imageType OR $exif_imagetype_arr[strtolower($ext)] != $imageType) {
                    echo "File error.  Please use another file and try again.";
                    exit();
                }
				
                if ($size < 1024 * 1024 * 2) {
                    $actual_image_name = str_replace(" ", "_", $txt);
                    $tmp = $_FILES["photoimg"]["tmp_name"];

                    //resize file to 200px width
                    ak_img_resize($tmp, $tmp, 200, $ext);
					
					//rename the file 
				$_new_filename = $project_id.'-'.$item_id.'-'.$actual_image_name.'-'.uniqid().".".$ext;
					#find previously uploaded files for this field.  Delete if exist
				$_matching_list = $storage->list_objects_with_prefix($path . $project_id.'-'.$item_id.'-');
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
							echo "File scanner failed  Please contact administrator.";
							exit();	
						}
						elseif($fileScanResult['scanDetails']['isInfected'] == true) {
							echo "File is infected with virus. Upload failed.";
							exit();	
						}					
					}

                    if ( $storage->uploadObject($path . $_new_filename, $tmp) ) {						
						//we return the path of the photo in phones folder
                        $actual_file =
                            "/pc/cloudObjectData.php?object=" .
                            $path .
                            $_new_filename;
                        echo "<img src='" .
                            htmlspecialchars($actual_file, ENT_QUOTES, 'UTF-8') .
                            "'  class='preview'>";
						
						//also return the new filename in a hidden item
						echo "<input type='hidden' id='imageForm_new_filename' value='" . htmlspecialchars($_new_filename, ENT_QUOTES, 'UTF-8') . "' />";
                    } else {
                        echo htmlspecialchars("Upload failed.  Please try again.", ENT_QUOTES, 'UTF-8');
                    }
                } else {
                    echo $error_message;
                }
            } else {
                echo $error_message;
            }
        } else {
            echo "File name cannot contain space character.";
        }
    } else {
        echo $error_message;
    }
    exit();
}
?>
