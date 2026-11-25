<?php
if (!isset($_SERVER['HTTP_REFERER']) OR parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST) != $_SERVER['SERVER_NAME']){
   die('Direct access not permitted');
} 
/**
* @version $Id: webservice.php 164 2014-11-10 21:15:36Z x119808 $
* @package WebServices
* @subpackage	Application
* @author	Alexander Guevara
* Webservice wrapper file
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
//$include_path = 'C:/xampp/htdocs/php_libraries' . PATH_SEPARATOR . 'C:/xampp/php/PEAR';
$include_path = '/var/www/html/php_libraries';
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
	if (file_exists("webservices/class.".strtolower($class). ".php")) {
		require_once ('webservices/class.'. strtolower($class) . '.php');
	}
	if (file_exists("modules/class.".strtolower($class). ".php")) {
		require_once("modules/class.".strtolower($class). ".php");
	}
	
	/*
	$path = array();
	include_once ('class.'. strtolower($className) . '.php');
	include_once ('webservices/class.'. strtolower($className) . '.php');
	include_once ('mailer/class.'. strtolower($className) . '.php');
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
session_name('PC_APPDEV_PUBLIC');
require_once("application.dbconfig.php");
require_once("application.config.php");
require_once("application.functions.php");
# global files (Include path must be set in PHP.ini)
include_once('global.constants.php'); 
include_once('functions.main.php'); 
include_once('functions.templates.php');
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
$DB = new mysqli($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database'], (int)$dbconfig['port']);
$DB_SECURE = new Database($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database'], (int)$dbconfig['port']);
/**
* Set up session handler and start session
*/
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
unset($dbconfig);
/**
* Get the configuration variables
*/
$config = config_load('all');
/**
* Is the webservice offline?
*/
/*if( (bool)$config['site_maintenance'] ){
	trigger_error("This site is offline for maintenance", E_USER_ERROR);
}*/
/**
* Valid modules
* "users"
*/
$_valid_modules = array (
	'users' 			=> 'WS_Users',
	'vendors' 			=> 'WS_Vendors',
	'platforms' 		=> 'WS_Platforms',
	'projecttypes' 		=> 'WS_ProjectTypes',
	'googleid'			=> 'WS_GoogleID',
	'linkgoogle'		=> 'WS_LinkGoogle',
	'singlelogin'		=> 'WS_SingleLogin'
);
/**
*
*/

RestUtils::checkAuth();

/**
* Require an active authenticated session
*/
if (!isset($_SESSION['S_INIT_TIME']) || !isset($_SESSION['U_USER_ID'])) {
	RestUtils::sendResponse(401);
}

/**
* Validate if the module is permitted
*/
$_class_name = $_valid_modules[ http_get_var('module') ];
$WS_Class = new $_class_name ;
$WS_Class->RequestData = RestUtils::processRequest();
$WS_Class->request_vars = $WS_Class->RequestData->getRequestVars();		
$WS_Class->Execute();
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