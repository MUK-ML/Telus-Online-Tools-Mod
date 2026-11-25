<?
/**
* @version $Id: application.dbconfig.php 203 2015-07-09 16:29:34Z x119808 $
* @package AppName
* @subpackage	Constants
* Database configuration file
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
 * @var array Contains information for database connection
 */

$dbconfig = array(

	'server'	=> $_SERVER['DB_HOST'],
	'username'=> $_SERVER['DB_USERNAME'],
	'password'=> $_SERVER['DB_PASSWORD'],
	'database'=> $_SERVER['DB_NAME_PC'],
	'port'		=> $_SERVER['DB_PORT'],
);

$dbconfig_trp_online_tool = array(
 	'server'	=> $_SERVER['DB_HOST'],
	'username'=> $_SERVER['DB_USERNAME'],
	'password'=> $_SERVER['DB_PASSWORD'],
	'database'=> $_SERVER['DB_NAME_TRP'],
	'port'		=> $_SERVER['DB_PORT'],
);

$dbconfig_issues_tracker = array(
 	'server'	=> $_SERVER['DB_HOST'],
	'username'=> $_SERVER['DB_USERNAME'],
	'password'=> $_SERVER['DB_PASSWORD'],
	'database'=> $_SERVER['DB_NAME_IT'],
	'port'		=> $_SERVER['DB_PORT'],
);

$dbconfig_asbuilt = array(
 	'server'	=> $_SERVER['DB_HOST'],
	'username'=> $_SERVER['DB_USERNAME'],
	'password'=> $_SERVER['DB_PASSWORD'],
	'database'=> $_SERVER['DB_NAME_ASBUILT'],
	'port'		=> $_SERVER['DB_PORT'],
 );
 
 $dbconfig_sl = array(
 	'server'	=> $_SERVER['DB_HOST'],
	'username'=> $_SERVER['DB_USERNAME'],
	'password'=> $_SERVER['DB_PASSWORD'],
	'database'=> $_SERVER['DB_NAME_SL'],
	'port'		=> $_SERVER['DB_PORT'],
 );
?>