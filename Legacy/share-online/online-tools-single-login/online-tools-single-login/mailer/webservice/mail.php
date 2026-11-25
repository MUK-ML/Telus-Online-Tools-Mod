<?php
/**
*	$Id: mail.php 129 2009-11-19 17:57:06Z x124246 $
* Mail daemon
*
* Extract email pending to be sent from the database
* @subpackage	Application
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
/**#@+
* Constants
*/
/**
* Initialises the wrapper, control flag
*/
define( '_RUN', 1 );

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
	http_response_code(403);
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode(['data' => false, 'message' => 'Forbidden']);
	exit;
}

/**
* Defines database tables prefix
*/
@define('TBL_PREFIX' ,'');

//@set_magic_quotes_runtime( 0 );
@ini_set('zend.ze1_compatibility_mode', '0');
@error_reporting(E_ALL ^ E_NOTICE);
//reserved :: ini_set('upload_max_filesize','10M');
if (@ini_get('register_globals') == '1' || strtolower(@ini_get('register_globals')) == 'on'){
	deregister_globals();
}

// db definition
$sql_db = 'mysql';

/**
* Remove variables created by register_globals from the global scope.
* @author Matt Kavanagh
* @return null
* @package	
* @subpackage Functions
*/
function deregister_globals(){
	$not_unset = array(
		'GLOBALS'	=> true,
		'_GET'		=> true,
		'_POST'		=> true,
		'_COOKIE'	=> true,
		'_REQUEST'=> true,
		'_SERVER'	=> true,
		'_SESSION'=> true,
		'_ENV'		=> true,
		'_FILES'	=> true
	);	
	// Not only will array_merge and array_keys give a warning if
	// a parameter is not an array, array_merge will actually fail.
	// So we check if _SESSION has been initialised.
	if (!isset($_SESSION) || !is_array($_SESSION)){
		$_SESSION = array();
	}
	// Merge all into one extremely huge array; unset this later
	$input = array_merge(
		array_keys($_GET),
		array_keys($_POST),
		array_keys($_COOKIE),
		array_keys($_SERVER),
		array_keys($_SESSION),
		array_keys($_ENV),
		array_keys($_FILES)
	);
	foreach ($input as $varname){
		if (isset($not_unset[$varname])){
			// Hacking attempt. No point in continuing.
			exit;
		}
		unset($GLOBALS[$varname]);
	}
	unset($input);
}

/**
* Include system files
*/
// global files
//require_once(GLOBAL_PATH.'functions.php');
// local files
require_once("../../application.dbconfig.php");
require_once("../../application.config.php");
require_once("../../application.functions.php");
include_once('../../php_libraries/functions.main.php'); 
/**
* Set the vars passed thru POST and GET HTTP data
* @var array store all data passed via POST and GET HTTP data
*/
$vars = http_parse_incoming();
/**
* Flag for controling configuration loading
* @var bool Is the configuration loaded?
*/
$configLoaded = false;
/**
* Load the database layer
*/
include('../../php_libraries/database/core.php');

$db_class = new dbclass;
include('../../php_libraries/database/mysql.php');
$DB_old = new $sql_db;

/**
* Connect to the database
*/
$DB = new mysqli($dbconfig['server'], $dbconfig['username'], $dbconfig['password'], $dbconfig['database'], $dbconfig['port']);

unset($dbconfig);

/**
*
*/
if( $vars['type']==='retrieve' ){
	$data = [];
	// Set query
	$sql = "
		SELECT *
		FROM ".TBL_PREFIX."mails
		WHERE mail_sent=0
	";			
			
	$result = $DB->query( $sql );
	// 
	if( (int)$DB->affected_rows > 0 ){		
		while( $row = $result -> fetch_array(MYSQLI_ASSOC)){
			$data[$row['mail_id']] = array(
				'mail_from' => $row['mail_from'],
				'mail_to' 	=> $row['mail_to'],
				'mail_cc' 	=> $row['mail_cc'],
				'mail_bcc' 	=> $row['mail_bcc'],
				'mail_subject' => $row['mail_subject'],
				'mail_body' => $row['mail_body'],
				'mail_date' => $row['mail_date'],
				'mail_sent' => $row['mail_sent']
			);
		}
		$return = array( 
			'data' => true,
			'content' => $data,
			'message' => false
		);		
	}else{
		$return = array( 
			'data' => false,
			'message' => false
		);
	}
}elseif (in_array($vars['type'] ?? '', ['sent', 'failed'], true)) {
	$rawIds = $vars['ids'] ?? '';
	$idParts = is_string($rawIds) ? explode(',', $rawIds) : [];
	$ids = [];
	if (count($idParts) > 0 && count($idParts) <= 500) {
		foreach ($idParts as $idPart) {
			$idPart = trim($idPart);
			$id = filter_var($idPart, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			if ($id === false || (string)$id !== $idPart) {
				$ids = [];
				break;
			}
			$ids[$id] = $id;
		}
	}

	if (empty($ids)) {
		http_response_code(400);
		$return = ['data' => false, 'message' => 'Invalid mail IDs'];
	} else {
		$mailStatus = $vars['type'] === 'sent' ? 1 : 2;
		$placeholders = implode(',', array_fill(0, count($ids), '?'));
		$statement = $DB->prepare(
			"UPDATE ".TBL_PREFIX."mails
			 SET mail_sent=?, mail_sent_date=?
			 WHERE mail_id IN ($placeholders) AND mail_sent=0"
		);
		$parameters = array_merge([$mailStatus, time()], array_values($ids));
		if (!$statement || !$statement->execute($parameters)) {
			http_response_code(500);
			$return = ['data' => false, 'message' => 'Unable to update mail status'];
		} else {
			$return = [
				'data' => false,
				'message' => 'Updated ids: '.implode(',', $ids)."\n"
			];
		}
	}
} else {
	http_response_code(400);
	$return = ['data' => false, 'message' => 'Invalid mail action'];
}
/**
* Garbage collection
*/
system_garbage_collection();
/**
* Json return
*/
echo json_encode( $return );
exit();
?>