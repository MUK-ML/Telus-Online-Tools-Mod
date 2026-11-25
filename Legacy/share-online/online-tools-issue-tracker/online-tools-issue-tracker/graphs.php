<?php
/**
*	$Id: graphs.php 198 2013-01-16 14:48:37Z x119808 $
* Graphic generator file (Wrapper)
*
* This file handles the operation for handling graphics in the application. Initialises all the wrapper functions
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Issues Tracker
* @subpackage	Graphic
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
* Defines global path libraries
*/
@define('GLOBAL_PATH' ,'includes/global/');
/**
* Defines includes path (database configuration, app. contants,app. functions)
*/
@define('INCLUDES_PATH' ,'includes/');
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
 * Register class autoloader — must run before any class instantiation (session, DB, etc.)
 */
spl_autoload_register(function($className) {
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
});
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
 * Search the requested module and handle session
 */
$Session = new Session;

if (!$Session->valid) {
	http_response_code(403);
	exit();
}

// Get OS
$server = ( getOS($_ENV["_INIT_UTS_SYSNAME"]) =='Sun OS')?'sunos':'win';
$server = 'sunos';
//Include chartdir file
require_once(GLOBAL_PATH."chartdirector/".$server."/phpchartdir.php");

//Include pchart file
require_once(GLOBAL_PATH."pchart/pData.class");
require_once(GLOBAL_PATH."pchart/pChart.class");
require_once(GLOBAL_PATH."pchart/pChartExt.class");
//
if( $vars['type']=='report' ){
	//Search report
	$sql = $DB->sql_query("
		SELECT callback_function
		FROM ".TBL_PREFIX."reports
		WHERE report_id=".(int)$vars['id']."
	");
	$row = $DB->sql_fetch( $sql );

	//Include graph
	include_once('graphs/reports/chartdirector/'.(string)$row['callback_function'].'.php');
}
/**
* Garbage collection
*/
system_garbage_collection();

/**
 * 
 * @param $user_agent
 * @return unknown_type
 */
function getOS($user_agent){

	$oses = array (
		'Windows 3.11' => 'Win16',
		'Windows 95' => '(Windows 95)|(Win95)|(Windows_95)',
		'Windows 98' => '(Windows 98)|(Win98)',
		'Windows 2000' => '(Windows NT 5.0)|(Windows 2000)',
		'Windows XP' => '(Windows NT 5.1)|(Windows XP)',
		'Windows 2003' => '(Windows NT 5.2)',
		'Windows NT 4.0' => '(Windows NT 4.0)|(WinNT4.0)|(WinNT)|(Windows NT)',
		'Windows ME' => 'Windows ME',
		'Open BSD'=>'OpenBSD',
		'Sun OS'=>'SunOS',
		'Linux'=>'(Linux)|(X11)',
		'Macintosh'=>'(Mac_PowerPC)|(Macintosh)',
		'QNX'=>'QNX',
		'BeOS'=>'BeOS',
		'OS/2'=>'OS/2',
		'Search Bot'=>'(nuhk)|(Googlebot)|(Yammybot)|(Openbot)|(Slurp/cat)|(msnbot)|(ia_archiver)'
	);	
	foreach($oses as $os=>$pattern){
		if (eregi($pattern, $user_agent))
			return $os;
	}
	return 'Unknown';
}
?>