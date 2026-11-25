<?php
/**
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
/**
* Defines the real path of the application
*/
define('REAL_PATH', dirname(__FILE__) );
/**
* Defines database tables prefix
*/
@define('TBL_PREFIX' ,'');

/**
* @ignore
* Set runtime php configuration (php config must allow this)
*/
@ini_set('zend.ze1_compatibility_mode', '0');
@error_reporting(E_ALL ^ E_NOTICE);
//reserved :: ini_set('upload_max_filesize','10M');
if (@ini_get('register_globals') == '1' || strtolower(@ini_get('register_globals')) == 'on'){
	deregister_globals();
}
// timer
$startTime = explode(' ', microtime());
$startTime = $startTime[1] + $startTime[0];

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
// local files
require_once("../../includes/db.php");
require_once("../../dashboard/application.config.php");
require_once("../../php_libraries/database/database.php");
include_once('../../php_libraries/functions.main.php'); 
/**
* Set the vars passed thru POST and GET HTTP data
* @var array store all data passed via POST and GET HTTP data
*/
$vars = http_parse_incoming();

$remoteAddress = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
if (!in_array($remoteAddress, array('127.0.0.1', '::1', '::ffff:127.0.0.1'), true)) {
	http_response_code(403);
	header('Content-Type: application/json; charset=UTF-8');
	echo json_encode(array('data' => false, 'message' => 'Local access only'));
	exit;
}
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
$DB_old = new dbclass;
/**
* Connect to the database
*/
$DB = new mysqli($dbconfig['server'], $dbconfig['username'], $dbconfig['password'], $dbconfig['database'], $dbconfig['port']);
$DB_SECURE = new Database($dbconfig['server'], $dbconfig['username'], $dbconfig['password'], $dbconfig['database'], (int)$dbconfig['port']);

unset($dbconfig);
/**
* Get the configuration variables
*/
$config = config_load('all');
/**
*
*/
if( $vars['type']==='retrieve' ){
	$data = array();
	// Set query
	$sql = "
		SELECT *
		FROM ".TBL_PREFIX."mails
		WHERE mail_sent=0
	";
	$rows = $DB_SECURE->query( $sql )->findAll();
	// 
	if( !empty($rows) ){		
		foreach( $rows as $row ){
			$data[$row['mail_id']] = array(
				'mail_from' => $row['mail_from'],
				'mail_to' 	=> $row['mail_to'],
				//'mail_cc' 	=> $row['mail_cc'],
				//'mail_bcc' 	=> $row['mail_bcc'],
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
}elseif ( $vars['type']==='sent' ){
	// Validate ids: must be comma-separated integers only (prevent SQL injection)
	$rawIds = (string)($vars['ids'] ?? '');
	$validatedIds = array_filter(array_map('intval', explode(',', $rawIds)), function($id){ return $id > 0; });
	if ( empty($validatedIds) ) {
		$return = array(
			'data' => false,
			'message' => 'Invalid ids parameter'
		);
	} else {
		$safeIds = implode(',', $validatedIds);
		$placeholders = implode(',', array_fill(0, count($validatedIds), '?'));
		$sentParams = array_merge(array(1, time()), $validatedIds);
		$DB_SECURE->query(
			'UPDATE '.TBL_PREFIX.'mails SET mail_sent = ?, mail_sent_date = ? WHERE mail_id IN ('.$placeholders.') AND mail_sent = 0',
			$sentParams,
			'ii'.str_repeat('i', count($validatedIds))
		);
		$return = array( 		
			'data' => false,
			'message' => 'Updated ids: '.$safeIds."\n"
		);
	}
} else {
	http_response_code(400);
	$return = array('data' => false, 'message' => 'Invalid mail operation');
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