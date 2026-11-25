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

include_once('class.storage.php');
include_once('functions.main.php');
require_once('application.functions.php');

// db connection
require_once('application.dbconfig.php');
require_once('application.config.php');
include('php_libraries/database/core.php');
$db_class = new dbclass;
include('php_libraries/database/mysql.php');
include('php_libraries/database/database.php');

$sql_db = 'mysql';
$DB_old = new $sql_db;
$DB = new mysqli($dbconfig['server'], $dbconfig['username'], $dbconfig['password'], $dbconfig['database'], (int)$dbconfig['port']);
$DB_SECURE = new Database($dbconfig['server'], $dbconfig['username'], $dbconfig['password'], $dbconfig['database'], (int)$dbconfig['port']);
$DB_SECURE->query("SET sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");

unset($dbconfig);

header('Content-Type: application/json');

function json_response($httpCode, $success, $message) {
	http_response_code((int)$httpCode);
	echo json_encode(array(
		'success' => (bool)$success,
		'message' => (string)$message
	));
	exit();
}

function extract_project_id_from_object_name($objectName) {
	if (strpos($objectName, 'uploads/charters/') !== 0) {
		return 0;
	}

	$filename = basename($objectName);
	if (!preg_match('/^(\d+)-\d+-/', $filename, $matches)) {
		return 0;
	}

	return (int)$matches[1];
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

$single_login_url = config_load('single_login_url');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	json_response(405, false, 'Method not allowed.');
}

// restrict direct access
if (!isset($_SERVER['HTTP_REFERER']) || parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST) != $_SERVER['SERVER_NAME']) {
	json_response(403, false, 'Direct access not permitted.');
}

if (!isset($_COOKIE['PHPSESSID'])) {
	json_response(401, false, 'Session invalid. Please login again.');
}

if (!isset($Session)) {
	include_once('class.session_public.php');
	require_once('modules/class.index.php');
	require_once('modules/class.login.php');

	$vars['IP_ADDRESS'] = $_SERVER['REMOTE_ADDR'];
	$Session = new Session_Public;
}

$_checkResult = $Session->CheckSessionTable();
if (!$_checkResult) {
	json_response(401, false, 'Session invalid. Please login again.');
}

if (!isset($_POST['token']) || !validate_csrf_token($_POST['token'])) {
	json_response(403, false, 'Page token expired. Please refresh the page and try again.');
}

if (!isset($_POST['objectName']) || empty($_POST['objectName'])) {
	json_response(400, false, 'Object name is required.');
}

$objectName = trim((string)$_POST['objectName']);
if (!preg_match('/^[a-zA-Z0-9._\-\/]+$/', $objectName) || is_malformed_object_key($objectName)) {
	json_response(400, false, 'Invalid object name.');
}

if (strpos($objectName, 'uploads/charters/') !== 0) {
	json_response(403, false, 'Invalid object path.');
}

$projectId = extract_project_id_from_object_name($objectName);
if ($projectId <= 0) {
	json_response(400, false, 'Invalid object identifier.');
}

$currentUserId = isset($Session->user['U_USER_ID']) ? (int)$Session->user['U_USER_ID'] : 0;
if ($currentUserId <= 0) {
	json_response(401, false, 'Session invalid. Please login again.');
}

// app_user_project_access relies on global preferences.
$preferences = app_users_preferences($currentUserId);
if (!app_user_project_access($projectId, $currentUserId)) {
	json_response(403, false, 'You do not have access to this project.');
}

try {
	$storage = new Storage();
	$storage->deleteObject($objectName);
	json_response(200, true, 'File deleted successfully.');
} catch (Exception $e) {
	error_log('Delete cloud object failed: ' . $e->getMessage());
	json_response(500, false, 'Failed to delete file from storage.');
}
?>
