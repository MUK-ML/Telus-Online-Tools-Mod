<?php
/**
* @version $Id: application.dbconfig.php 40 2012-11-13 16:16:37Z$
* @package Test Line Inventory Tool
* @subpackage Constants
* @author	Iris Wu
* Database configuration file
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
 * @var array Contains information for database connection
 */
$dbconfig = array(
	'server'	=> $_SERVER['DB_HOST'],
	'username'=> $_SERVER['DB_USERNAME'],
	'database'=> $_SERVER['DB_NAME_TESTLINE_INVENTORY'],
	'password'=> $_SERVER['DB_PASSWORD'],
	'port'		=> $_SERVER['DB_PORT'],
	'database_sl'=> $_SERVER['DB_NAME_SL'],

);
?>