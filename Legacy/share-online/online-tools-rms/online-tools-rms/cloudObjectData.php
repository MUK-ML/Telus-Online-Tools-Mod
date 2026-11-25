<?php
	include_once('configuration.php');
	require_once('database/database.php');
	require_once('application.functions.php');
	Start_Session();
	CheckSession();

	include_once('storage.php');

	$objectName = isset($_GET['object']) ? $_GET['object'] : '';

	// Restrict access to the diagrams folder only; block path traversal
	if (strpos($objectName, $diagram_cloud_folder) !== 0 || strpos($objectName, '..') !== false) {
		http_response_code(403);
		exit();
	}

	$storage = new Storage();
	$contents = $storage->getObjectData($objectName);
?>
