<?php
/**
*	$Id: index.php 236 2014-11-10 21:12:39Z x119808 $
* Index file (Wrapper)
*
* This file initialises the application, require system files and renders the html result
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Issues Tracker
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
* Defines root path
*/
define('ROOT_PATH', '' );
/**
* Defines global path libraries
*/
@define('GLOBAL_PATH' ,'includes/global/');
$include_path = '/var/www/html/php_libraries';
/**
* Defines includes path (database configuration, app. contants,app. functions)
*/
@define('INCLUDES_PATH' ,'includes/');
/**
* @ignore
* Set runtime php configuration (php config must allow this)
*/
//@set_magic_quotes_runtime( 0 );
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
		'GLOBALS'		=> true,
		'_GET'		=> true,
		'_POST'		=> true,
		'_COOKIE'		=> true,
		'_REQUEST'		=> true,
		'_SERVER'		=> true,
		'_SESSION'		=> true,
		'_ENV'		=> true,
		'_FILES'		=> true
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
// global files
require_once(GLOBAL_PATH.'functions.php');
// local files
require_once(INCLUDES_PATH."dbconfig.php");
require_once(INCLUDES_PATH."constants.php");
require_once(INCLUDES_PATH."functions.php");
include_once('class.validator.php');
include_once('class.session_database.php');
/**
* Autoload classes
* @param string $className Class name (filename must be the same)
*/
spl_autoload_register ( function ($className) {	
	$path = array();
	$path[0] = GLOBAL_PATH.'class.'. strtolower($className) . '.php'; 
	//$path[1] = GLOBAL_PATH.'database/'. strtolower($className) . '.php';
	$path[2] = 'modules/class.'. strtolower($className). '.php';
	$path[3] = GLOBAL_PATH.'mailer/class.'. strtolower($className) . '.php';
	foreach($path as $thisPath){ 
		if(file_exists($thisPath)){ 
			require_once $thisPath; 
			return; 
		}
	}	
});

/**
* Load cache class
*/
//$cache = new cache();
/**
* @ignore
* Our custom made error handler
*/
set_error_handler('system_error_handler');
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
* @ignore
* Starts the session
*/
session_name('ISSUES_PUBLIC');
// Toggle session backend from code configuration.
$sessionDriver = strtolower((string)(defined('SESSION_STORAGE_DRIVER') ? SESSION_STORAGE_DRIVER : 'database'));
$sessionTable = (string)(defined('SESSION_STORAGE_TABLE') ? SESSION_STORAGE_TABLE : 'php_session_store');
$sessionTtl = (int)(defined('SESSION_STORAGE_TTL') ? SESSION_STORAGE_TTL : 7200);
if ($sessionTtl <= 0) {
	$sessionTtl = 7200;
}
@ini_set('session.gc_maxlifetime', (string)$sessionTtl);

if ($sessionDriver !== 'database' && $sessionDriver !== 'files') {
	trigger_error('Invalid SESSION_STORAGE_DRIVER value. Falling back to files.', E_USER_WARNING);
	$sessionDriver = 'files';
}

if ($sessionDriver === 'database') {
	// Database connection is needed before loading constants
	require_once(INCLUDES_PATH."dbconfig.php");

	$DB_SESSION = new mysqli(
		$dbconfig['server'],
		$dbconfig['username'],
		$dbconfig['password'],
		$dbconfig['database'],
		(int)$dbconfig['port']
	);
	if ($DB_SESSION->connect_error) {
		trigger_error('Unable to connect to database session backend.', E_USER_ERROR);
	}

	$sessionHandler = new Session_Database($DB_SESSION, $sessionTable, $sessionTtl);
	if (!session_set_save_handler($sessionHandler, true)) {
		trigger_error('Failed to register database session handler.', E_USER_ERROR);
	}
}
/* This is a add-on for features that can not handle session, for example FANCY UPLOAD*/
if ( $vars['SID'] ){
	session_id($vars['SID']);
}
@session_start();
//session_destroy();

if (empty($_SESSION)) {
    header('Location: ' . $_SERVER['DOMAIN_URL']);
    //header('Location: https://dev.wdcdc.local/single_login/');
}

/**
* Load the database layer
*/
include('database/core.php');

$db_class = new dbclass;
include('database/mysql.php');
include('database/database.php');
$DB_old = new $sql_db;

/**
* Connect to the database
*/
//$DB->sql_connect( $dbconfig['server'], $dbconfig['username'], $dbconfig['password'], $dbconfig['database'], $dbconfig['port'] );

$DB = new mysqli($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database'],(int)$dbconfig['port']);
$DB_SECURE = new Database($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database'],(int)$dbconfig['port']);
$DB_SL = new mysqli($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database_sl'],(int)$dbconfig['port']);
$DB_SL_SECURE = new Database($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database_sl'],(int)$dbconfig['port']);
$DB_trp = new mysqli($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database_trp'],(int)$dbconfig['port']);
$DB_trp_SECURE = new Database($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database_trp'],(int)$dbconfig['port']);
unset($dbconfig);

/**
* Get the configuration variables
*/
$config = config_load('all');
/**
* Is the site offline?
*/
if( $config['site_maintenance'] ){
	trigger_error("This site is offline due to maintenance", E_USER_ERROR);
}
/**
* Executes automated jobs
*/
app_execute_jobs();
/**
* Is a mobile phone?.. Redirect
*/
if ( app_get_browser()==_MOBILE ){
	html_send_header(http_site_url().'/mobile/index.php','');
}
/**
 * Search the requested module and handle session
 */
$Session = new Session;
//if single login detected, then add action to current session
if ($vars['do']=='single_login') {
	$Session->action='single_login';
}

/**
* Initialise application
*/
$classLoad = $Session->module;
$TelusApp  = new $classLoad;
// Load application standards
$TelusApp->LoadApp();
/**
 * @ignore
 * Run program specific unload functions
 */
if( function_exists('app_unload') )
	app_unload();
/**
* Garbage collection
*/
system_garbage_collection();
/**
 * Send all content to browser
 */ 
html_send_to_browser(html_set_all_content($TelusApp->HTML,$TelusApp->userMenu,$TelusApp->lang,$TelusApp->message,$TelusApp->pagination,array(),$TelusApp->legend));

?>