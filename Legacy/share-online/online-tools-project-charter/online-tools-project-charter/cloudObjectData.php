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

//db connection
require_once("application.dbconfig.php");
require_once("application.config.php");
include('php_libraries/database/core.php');
$db_class = new dbclass;
include('php_libraries/database/mysql.php');
include('php_libraries/database/database.php');
// db definition - use secure mysqli/PDO based Database class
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

// Load user preferences
$preferences = app_users_preferences($Session->user['U_USER_ID']);

//restrict direct access
if (!isset($_SERVER['HTTP_REFERER']) OR parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST) != $_SERVER['SERVER_NAME']){
	html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
	exit();
}

// CSRF token validation (optional - only validate if token is provided)
if (isset($_GET['csrf_token']) && (!isset($_SESSION['csrf_token']) || $_GET['csrf_token'] !== $_SESSION['csrf_token'])) {
	$userInfo = isset($Session->UserID) ? $Session->UserID : 'unknown';
	error_log("CSRF token validation failed for user: " . $userInfo);
	html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
	exit();
} 

/**
 * Extract project id from object name using known object key format:
 * uploads/charters/{project_id}-{item_id}-...
 *
 * Note: uploads/phones/* assets are used by As-Built pages and are treated as
 * session-protected shared assets, so they should not be project-scoped here.
 */
function extract_project_id_from_object_name($objectName) {
	$filename = basename($objectName);

	if (strpos($objectName, 'uploads/charters/') === 0) {
		if (!preg_match('/^(\d+)-\d+-/', $filename, $matches)) {
			return 0;
		}

		return (int)$matches[1];
	}

	if (strpos($objectName, 'uploads/phones/') === 0 || strpos($objectName, 'uploads/phones/thumbs/') === 0) {
		// Phone images/thumbnails are not project-authorized in this endpoint.
		return null;
	}

	return null;
}

function is_allowed_object_prefix($objectName) {
	$allowedPrefixes = array(
		'uploads/charters/',
		'uploads/phones/',
		'uploads/phones/thumbs/'
	);

	foreach ($allowedPrefixes as $prefix) {
		if (strpos($objectName, $prefix) === 0) {
			return true;
		}
	}

	return false;
}

function is_malformed_object_key($objectName) {
	if ($objectName === '') {
		return true;
	}

	if (strpos($objectName, '..') !== false || strpos($objectName, '//') !== false) {
		return true;
	}

	if ($objectName[0] === '/') {
		return true;
	}

	return false;
}
	

	$objectName = isset($_GET['object'])? $_GET['object'] : '';
	
	// Validate and sanitize object name to prevent path traversal and injection
	if (!preg_match('/^[a-zA-Z0-9._\-\/]+$/', $objectName)) {
		error_log("Invalid object name attempted: " . $objectName);
		html_send_header($single_login_url.'index.php?module=index&message_code=invalid_input');
		exit();
	}

	if (is_malformed_object_key($objectName)) {
		error_log("Malformed object key attempted: " . $objectName);
		html_send_header($single_login_url.'index.php?module=index&message_code=invalid_input');
		exit();
	}

	if (!is_allowed_object_prefix($objectName)) {
		error_log("Disallowed object key prefix attempted: " . $objectName);
		html_send_header($single_login_url.'index.php?module=index&message_code=invalid_input');
		exit();
	}

	$currentUserId = isset($Session->user['U_USER_ID']) ? (int)$Session->user['U_USER_ID'] : 0;
	if ($currentUserId <= 0) {
		error_log("Missing or invalid session user for object access: " . $objectName);
		html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
		exit();
	}

	$projectId = extract_project_id_from_object_name($objectName);
	if ($projectId === 0) {
		error_log("Could not parse project id from object key: " . $objectName);
		html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
		exit();
	}

	if ($projectId !== null && !app_user_project_access($projectId, $currentUserId)) {
		error_log("Unauthorized object access. user_id=" . $currentUserId . " object=" . $objectName . " project_id=" . $projectId);
		html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
		exit();
	}
	
	$storage = new Storage();
	$contents = $storage->getObjectData($objectName);
?>
