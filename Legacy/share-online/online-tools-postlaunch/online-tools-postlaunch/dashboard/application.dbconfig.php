<?php
/**
* @version $Id: application.dbconfig.php 17 2011-09-12 20:06:12Z x124246 $
* @package AppName
* @subpackage	Constants
* @author	Alexander Guevara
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
	'database'=> $_SERVER['DB_NAME_POSTLAUNCH'],
	'database_sl'=> $_SERVER['DB_NAME_SL'],
	'port'		=> $_SERVER['DB_PORT'],
);
?>