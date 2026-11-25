<?php
	include_once('configuration.php');
	require_once('database/database.php');
	require_once('application.functions.php');
	Start_Session();
	CheckSession();

	include_once('storage.php');
	
	header('Content-Type: application/json');

	// Check if the objectName is set in the POST data. If not throw error
	if (!isset($_POST['objectName']) || empty($_POST['objectName'])) {
			$response = array(
					'success' => false,
					'message' => 'Object name is required.'
			);
			echo json_encode($response);
			http_response_code(400);
			exit;
	}

	$objectName = $_POST['objectName'];
	$storage = new Storage();
	$contents = $storage->deleteObject($objectName);
?>
