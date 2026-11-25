<?php
/**
*	@version $Id: index.php 163 2014-11-03 21:43:34Z x119808 $
* @package Inventory Database V2
* @subpackage	Application
* @author	Alexander Guevara
* Index file (Wrapper)
*
* This file initialises the application, require system files and renders the html result
*/
/**#@+
* Constants
*/
/**
* Initialises the wrapper, control flag
*/
define( '_RUN', 1 );
/**
* Set some PHP variables
*/

$include_path = '/var/www/html/php_libraries';
// echo set_include_path($include_path);
set_include_path(get_include_path() . PATH_SEPARATOR . $include_path);
/**
* Defines the real path of the application
*/
define('REAL_PATH', dirname(__FILE__) );
/**
* @ignore
* Set runtime php configuration (php config must allow this)
*/
//@set_magic_quotes_runtime( 0 );
@ini_set('zend.ze1_compatibility_mode','0');
@error_reporting(E_ALL ^ E_NOTICE);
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
		'_GET'			=> true,
		'_POST'			=> true,
		'_COOKIE'		=> true,
		'_REQUEST'	=> true,
		'_SERVER'		=> true,
		'_SESSION'	=> true,
		'_ENV'			=> true,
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
* Autoload classes
* @param string $className Class name (filename must be the same)
*/
spl_autoload_register ( function ($class) {
	
	
	include_once("class.".strtolower($class). ".php");
	include_once ('mailer/class.'. strtolower($class) . '.php');

	if (file_exists("modules/class.".strtolower($class). ".php")) {
		require_once("modules/class.".strtolower($class). ".php");
	}
	
	
	/*
	$path = array();
	include_once ('class.'. strtolower($className) . '.php'); 	
	include_once ('mailer/class.'. strtolower($className) . '.php');
	$path[0] = 'modules/class.'. strtolower($className). '.php';
	foreach($path as $thisPath){ 			
		if(file_exists($thisPath)){ 
			require_once $thisPath; 
			return;
		}
	}
	*/
});

/**
* Include system files
*/
# local files
require_once("application.dbconfig.php");
require_once("application.config.php");
require_once("application.functions.php");
# global files (Include path must be set in PHP.ini)
include_once('global.constants.php'); 
include_once('functions.main.php'); 
include_once('functions.templates.php');
include_once('class.cache.php');
include_once('class.validator.php');

/**
* Load cache class
*/
$cache = new cache();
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
session_name('PC_APPDEV_PUBLIC');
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
if ( $vars[ _Q_VAR_SESSION ] ){
	@session_id( $vars[ _Q_VAR_SESSION ] );
}
@session_start();
/**
* Load the database layer
*/

include('php_libraries/database/core.php');
$db_class = new dbclass;
include('php_libraries/database/mysql.php');
include('php_libraries/database/database.php');
$DB_old = new $sql_db;
/**
* Connect to the database
*/
$DB = new mysqli($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database'],(int)$dbconfig['port']);
$DB_SECURE = new Database($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database'],(int)$dbconfig['port']);
$DB_SL = new mysqli($dbconfig_sl['server'],$dbconfig_sl['username'], $dbconfig_sl['password'],$dbconfig_sl['database'],(int)$dbconfig_sl['port']);
$DB_SL_SECURE = new Database($dbconfig_sl['server'],$dbconfig_sl['username'], $dbconfig_sl['password'],$dbconfig_sl['database'],(int)$dbconfig_sl['port']);

$DB_SECURE->query("SET sql_mode = ''");
$DB_SL_SECURE->query("SET sql_mode = ''");

unset($dbconfig);
/**
* Get the configuration variables
*/
$config = config_load('all');
/*
* Check server address
*/
http_check_redirect();
/**
* Is the site offline?
*/
if( (bool)$config['site_maintenance'] ){
	trigger_error("This site is offline for maintenance", E_USER_ERROR);
}
/**
* Executes automated jobs
*/
if( function_exists('app_execute_jobs') ){
	app_execute_jobs();
}

/**
* If this is Single Login session, check if PC has timeout already, if so, redirect user back to Single Login page
**/
if ($_SESSION['U_LOGIN_METHOD']=='single_login') {
	//Check PC system timeout
	$timeout_result = app_check_timeout();

	 //if timeout on pc, then run single_login_logout function to return user back to single login
	if ($timeout_result) {
		//logout with module=login, do=Single, message=timeout
		http_set_var('module','login');
		http_set_var('do','single_login_logout');
		http_set_var('message','timeout');
		
		$Session = new Session_Public( false );
	}
	else {
		/**
		* No timeout, search the requested module and handle session
		*/
		$Session = new Session_Public( true );
	}
}
else {
	/**
	* Search the requested module and handle session
	*/
	$Session = new Session_Public( true );
}

/**
* Global Variables
*/
$javascript = false;
$pagination = false;
$order=array();
if( $Session->valid )
	$preferences = app_users_preferences( $_SESSION['U_USER_ID'] );
/**
*/
$_template = template_get_name($vars['module']);
if( is_file( 'templates/'.$_template.'/template.functions.php' ) ){
	include_once( 'templates/'.$_template.'/template.functions.php' );
}
/**
*
*/
//ob_start("ob_gzhandler");
/**
* Initialise application
*/
$classLoad = $Session->class;
if( class_exists( $classLoad ) )
	$TelusApp = new $classLoad;
else
	trigger_error( "The requested module [ <em>$classLoad</em> ] does not exist.", E_USER_ERROR );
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

?>