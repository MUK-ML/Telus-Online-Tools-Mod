<?php
/**
*	$Id: index.php 152 2010-03-11 16:26:41Z x124246 $
* Index file MObile
*
* This file initialises the application, require system files and renders the html result
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @version 1.0
* @package Issues Tracker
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
@define(TBL_PREFIX ,'');
/**
* Defines root path
*/
define('ROOT_PATH', '../' );
/**
* Defines global path libraries
*/
@define(GLOBAL_PATH ,'../includes/global/');
/**
* Defines includes path (database configuration, app. contants,app. functions)
*/
@define(INCLUDES_PATH ,'../includes/');
/**
* @ignore
* Set runtime php configuration (php config must allow this)
*/
@set_magic_quotes_runtime( 0 );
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
session_name('Private');
/* This is a add-on for features that can not handle session, for example FANCY UPLOAD*/
if ( $vars['SID'] ){
	session_id($vars['SID']);
}
session_start();
session_write_close();
//session_destroy();
/**
* Load the database layer
*/
$DB = new $sql_db;
/**
* Connect to the database
*/
$DB->sql_connect( $dbconfig['server'], $dbconfig['username'], $dbconfig['password'], $dbconfig['database'], $dbconfig['port'] );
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
 * Search the requested module and handle session
 */
$Session = new Session;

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
if( function_exists(app_unload) )
	app_unload();
/**
* Garbage collection
*/
system_garbage_collection();
/**
 * Send all content to browser
 */ 
html_send_to_browser(html_set_all_content($TelusApp->HTML,$TelusApp->userMenu,$TelusApp->lang,$TelusApp->message,$TelusApp->pagination,array(),$TelusApp->legend));
/**
* Autoload classes
* @param string $className Class name (filename must be the same)
*/
function __autoload($className){	
	$path = array();
	$path[0] = GLOBAL_PATH.'class.'. strtolower($className) . '.php'; 
	$path[1] = GLOBAL_PATH.'database/'. strtolower($className) . '.php';
	$path[2] = 'modules/class.'. strtolower($className). '.php';
	$path[3] = GLOBAL_PATH.'mailer/class.'. strtolower($className) . '.php';
	foreach($path as $thisPath){ 
		if(file_exists($thisPath)){ 
			require_once $thisPath; 
			return; 
		}
	}
}
?>