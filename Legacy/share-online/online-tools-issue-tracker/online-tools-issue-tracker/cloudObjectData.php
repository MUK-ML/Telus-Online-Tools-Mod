<?php
	// Bootstrap the DB-backed session handler — same as index.php uses
	define('_RUN', 1); // required by Session_Database

	require_once('includes/dbconfig.php');
	require_once('php_libraries/class.session_database.php');

	$_sessionDb = new mysqli(
		$dbconfig['server'],
		$dbconfig['username'],
		$dbconfig['password'],
		$dbconfig['database'],
		(int)$dbconfig['port']
	);
	unset($dbconfig);

	$_sessionHandler = new Session_Database($_sessionDb, 'php_session_store', 7200);
	session_set_save_handler($_sessionHandler, true);

	session_name('ISSUES_PUBLIC');
	session_start();
	session_write_close();

	if (empty($_SESSION['userId'])) {
		http_response_code(403);
		exit();
	}

	include_once("class.storage.php");

	$objectName = isset($_GET['object'])? $_GET['object'] : '';

	$storage = new Storage();
	$contents = $storage->getExcelPdfObjectData($objectName, 'excel');
?>
