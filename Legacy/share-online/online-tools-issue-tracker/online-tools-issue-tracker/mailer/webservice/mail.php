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
		if (session_status() === PHP_SESSION_NONE) {
			session_start();
		}
		$_SESSION = array();
		session_write_close();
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
require_once("../../includes/dbconfig.php");
require_once("../../includes/constants.php");
//require_once("../../includes/functions.php");
include_once('../../php_libraries/functions.main.php'); 

/**
* Set the vars passed thru POST and GET HTTP data
* @var array store all data passed via POST and GET HTTP data
*/
$vars = http_parse_incoming();
/*
 * Restrict access to internal/localhost callers only (cron/mailer job).
 */
$_allowed_ips = ['127.0.0.1', '::1'];
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', $_allowed_ips, true)) {
	http_response_code(403);
	exit(json_encode(['error' => 'Forbidden']));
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
include('../../php_libraries/database/mysql.php');
$DB_old = new $sql_db;
/**
* Connect to the database
*/
$DB = new mysqli($dbconfig['server'], $dbconfig['username'], $dbconfig['password'], $dbconfig['database'], $dbconfig['port']);

unset($dbconfig);
/**
* Get the configuration variables
*/
$config = config_load('all');
/**
*
*/
if( $vars['type']==='retrieve' ){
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
	$ids = array_filter(array_map('intval', explode(',', (string)$vars['ids'])));
	if ( empty($ids) ) {
		http_response_code(400);
		echo json_encode(array('error' => 'Invalid ids'));
		exit();
	}
	$safeIds = implode(',', $ids);
	$sql = array(
		'mail_sent'					=> 1,
		'mail_sent_date'		=> time()
	);	
	$result = $DB->query("
		UPDATE ".TBL_PREFIX."mails
		SET ". $DB_old->sql_build_array('UPDATE', $sql) ."
		WHERE mail_id IN (".$safeIds.") AND mail_sent=0
	");	
	$return = array( 		
		'data' => false,
		'message' => 'Updated ids: '.$safeIds."\n"
	);
}else{
	http_response_code(400);
	echo json_encode(array('error' => 'Invalid request type'));
	exit();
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