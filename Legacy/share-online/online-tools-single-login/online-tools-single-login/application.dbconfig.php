<?php
/**
* @version $Id: application.dbconfig.php 40 2012-11-13 16:16:37Z$
* @package Single Login
* @subpackage Constants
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
	'database'=> $_SERVER['DB_NAME_SL'],
	'port'		=> $_SERVER['DB_PORT'],
);

$targetdb_config = [
	$_SERVER['DB_NAME_PC'] => [
		'DB_HOST' => $_SERVER['DB_HOST'],
		'DB_USERNAME' => $_SERVER['DB_USERNAME'],
		'DB_PASSWORD' => $_SERVER['DB_PASSWORD'],
		'DB_PORT' => $_SERVER['DB_PORT'],
	],
	$_SERVER['DB_NAME_TRP'] => [
		'DB_HOST' => $_SERVER['DB_HOST'],
		'DB_USERNAME' => $_SERVER['DB_USERNAME'],
		'DB_PASSWORD' => $_SERVER['DB_PASSWORD'],
		'DB_PORT' => $_SERVER['DB_PORT'],
	],
	$_SERVER['DB_NAME_CHAMBER'] => [
		'DB_HOST' => $_SERVER['DB_HOST'],
		'DB_USERNAME' => $_SERVER['DB_USERNAME'],
		'DB_PASSWORD' => $_SERVER['DB_PASSWORD'],
		'DB_PORT' => $_SERVER['DB_PORT'],
	],
	$_SERVER['DB_NAME_INVENTORY'] => [
		'DB_HOST' => $_SERVER['DB_HOST'],
		'DB_USERNAME' => $_SERVER['DB_USERNAME'],
		'DB_PASSWORD' => $_SERVER['DB_PASSWORD'],
		'DB_PORT' => $_SERVER['DB_PORT'],
	],
	$_SERVER['DB_NAME_RMS'] => [
		'DB_HOST' => $_SERVER['DB_HOST'],
		'DB_USERNAME' => $_SERVER['DB_USERNAME'],
		'DB_PASSWORD' => $_SERVER['DB_PASSWORD'],
		'DB_PORT' => $_SERVER['DB_PORT'],
	],
	$_SERVER['DB_NAME_POSTLAUNCH'] => [
		'DB_HOST' => $_SERVER['DB_HOST'],
		'DB_USERNAME' => $_SERVER['DB_USERNAME'],
		'DB_PASSWORD' => $_SERVER['DB_PASSWORD'],
		'DB_PORT' => $_SERVER['DB_PORT'],
	],
	$_SERVER['DB_NAME_TRPMS'] => [
		'DB_HOST' => $_SERVER['DB_HOST'],
		'DB_USERNAME' => $_SERVER['DB_USERNAME'],
		'DB_PASSWORD' => $_SERVER['DB_PASSWORD'],
		'DB_PORT' => $_SERVER['DB_PORT'],
	],
	$_SERVER['DB_NAME_IT'] => [
		'DB_HOST' => $_SERVER['DB_HOST'],
		'DB_USERNAME' => $_SERVER['DB_USERNAME'],
		'DB_PASSWORD' => $_SERVER['DB_PASSWORD'],
		'DB_PORT' => $_SERVER['DB_PORT'],
	],
	$_SERVER['DB_NAME_TESTLINE_INVENTORY'] => [
		'DB_HOST' => $_SERVER['DB_HOST'],
		'DB_USERNAME' => $_SERVER['DB_USERNAME'],
		'DB_PASSWORD' => $_SERVER['DB_PASSWORD'],
		'DB_PORT' => $_SERVER['DB_PORT'],
	],
	$_SERVER['DB_NAME_ASBUILT'] => [
		'DB_HOST' => $_SERVER['DB_HOST'],
		'DB_USERNAME' => $_SERVER['DB_USERNAME'],
		'DB_PASSWORD' => $_SERVER['DB_PASSWORD'],
		'DB_PORT' => $_SERVER['DB_PORT'],
	],
];

?>