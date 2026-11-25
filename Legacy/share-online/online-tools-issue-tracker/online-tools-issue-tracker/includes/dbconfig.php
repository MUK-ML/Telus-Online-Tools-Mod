<?php
/**
* @version	$Id: dbconfig.php 187 2011-08-02 19:15:18Z x124246 $
* @package	IssuesTracker
* @subpackage	Constants
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* Database configuration file
*/
/**
 * @var array Contains information for database connection
 */
$dbconfig = array(
	'server'	=> $_SERVER['DB_HOST'],
	'username'=> $_SERVER['DB_USERNAME'],
	'password'=> $_SERVER['DB_PASSWORD'],
	'database'=> $_SERVER['DB_NAME_ISSUE_TRACKER'],
	'database_sl'=> $_SERVER['DB_NAME_SL'],
	'database_trp'=> $_SERVER['DB_NAME_TRP'],
	'port'		=> $_SERVER['DB_PORT'],
);
?>