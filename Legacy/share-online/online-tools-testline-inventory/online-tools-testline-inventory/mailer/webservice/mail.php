<?php
/**
*	Mail daemon webservice
*
* Extract email pending to be sent from the database, and acknowledge sent/failed status.
* Called exclusively by the internal cron/mailer job — not a public endpoint.
*
* @subpackage	Application
* @copyright	Copyright (C) TELUS. All rights reserved.
*/

define( '_RUN', 1 );
@define('TBL_PREFIX' ,'');

@ini_set('zend.ze1_compatibility_mode', '0');
@error_reporting(E_ALL ^ E_NOTICE);

if (@ini_get('register_globals') == '1' || strtolower(@ini_get('register_globals')) == 'on'){
	deregister_globals();
}

$sql_db = 'mysql';

function deregister_globals(){
	$not_unset = array(
		'GLOBALS'	=> true,
		'_GET'		=> true,
		'_POST'		=> true,
		'_COOKIE'	=> true,
		'_REQUEST'	=> true,
		'_SERVER'	=> true,
		'_SESSION'	=> true,
		'_ENV'		=> true,
		'_FILES'	=> true
	);
	if (!isset($_SESSION) || !is_array($_SESSION)){
		$_SESSION = array();
	}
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
			exit;
		}
		unset($GLOBALS[$varname]);
	}
	unset($input);
}

require_once("../../application.dbconfig.php");
require_once("../../application.config.php");
require_once("../../application.functions.php");
include_once('../../php_libraries/functions.main.php');

$vars = http_parse_incoming();

include('../../php_libraries/database/core.php');
$db_class = new dbclass;
include('../../php_libraries/database/mysql.php');
$DB_old = new $sql_db;

$DB = new mysqli($dbconfig['server'], $dbconfig['username'], $dbconfig['password'], $dbconfig['database'], $dbconfig['port']);
unset($dbconfig);

/**
 * Restrict access to internal/localhost callers only (cron/mailer job).
 */
$_allowed_ips = ['127.0.0.1', '::1'];
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', $_allowed_ips, true)) {
	http_response_code(403);
	exit(json_encode(['error' => 'Forbidden']));
}

/**
 * Handle request types
 */
$return = array('data' => false, 'message' => false);

if ($vars['type'] === 'retrieve') {

	$result = $DB->query("SELECT * FROM ".TBL_PREFIX."mails WHERE mail_sent = 0");

	if ((int)$DB->affected_rows > 0) {
		$data = array();
		while ($row = $result->fetch_array(MYSQLI_ASSOC)) {
			$data[$row['mail_id']] = array(
				'mail_from'    => $row['mail_from'],
				'mail_to'      => $row['mail_to'],
				'mail_cc'      => $row['mail_cc'],
				'mail_bcc'     => $row['mail_bcc'],
				'mail_subject' => $row['mail_subject'],
				'mail_body'    => $row['mail_body'],
				'mail_date'    => $row['mail_date'],
				'mail_sent'    => $row['mail_sent']
			);
		}
		$return = array(
			'data'    => true,
			'content' => $data,
			'message' => false
		);
	} else {
		$return = array(
			'data'    => false,
			'message' => false
		);
	}

} elseif ($vars['type'] === 'sent') {

	// Whitelist: accept only comma-separated positive integers to prevent SQL injection
	$_safeIds = implode(',', array_filter(array_map('intval', explode(',', (string)$vars['ids'])), function($id) { return $id > 0; }));
	if (empty($_safeIds)) {
		$return = array('data' => false, 'message' => 'No valid IDs provided');
	} else {
		$result = $DB->query("UPDATE ".TBL_PREFIX."mails SET mail_sent = 1, mail_sent_date = ".time()." WHERE mail_id IN ($_safeIds) AND mail_sent = 0");
		$return = array('data' => false, 'message' => 'Updated ids: '.$_safeIds."\n");
	}

} elseif ($vars['type'] === 'failed') {

	// Whitelist: accept only comma-separated positive integers to prevent SQL injection
	$_safeIds = implode(',', array_filter(array_map('intval', explode(',', (string)$vars['ids'])), function($id) { return $id > 0; }));
	if (empty($_safeIds)) {
		$return = array('data' => false, 'message' => 'No valid IDs provided');
	} else {
		$result = $DB->query("UPDATE ".TBL_PREFIX."mails SET mail_sent = 2, mail_sent_date = ".time()." WHERE mail_id IN ($_safeIds) AND mail_sent = 0");
		$return = array('data' => false, 'message' => 'Updated ids: '.$_safeIds."\n");
	}

}

system_garbage_collection();
echo json_encode($return);
exit();
?>
