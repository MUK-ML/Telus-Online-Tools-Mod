<?php
require_once '../includes/functions.php';

Disable_Direct_Access();
$vars = http_parse_incoming();
$isValid = initInternalPage('adm_application_settings', false);

if (!$isValid || !isAdmin($_SESSION['user_id'])) {
	http_response_code(!$isValid ? 401 : 403);
	exit('Access denied.');
}

if ($vars['action'] === 'save') {
	if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
		http_response_code(405);
		header('Allow: POST');
		header('Content-Type: application/json; charset=UTF-8');
		echo json_encode(array('status' => false, 'message' => 'Method not allowed.'));
		exit;
	}

	if (!validate_csrf_token($vars['token'] ?? '')) {
		http_response_code(403);
		header('Content-Type: application/json; charset=UTF-8');
	echo json_encode(array('status' => false, 'message' => 'Invalid security token.'));
	exit;
	}

	$version = trim((string)($vars['version'] ?? ''));
	if ($version === '' || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,31}$/', $version)) {
		http_response_code(400);
		header('Content-Type: application/json; charset=UTF-8');
	echo json_encode(array('status' => false, 'message' => 'Invalid application version.'));
	exit;
	}

	if (!config_set('site_application_version', $version)) {
		http_response_code(500);
		header('Content-Type: application/json; charset=UTF-8');
		echo json_encode(array('status' => false, 'message' => 'Unable to update application version.'));
		exit;
	}

	header('Content-Type: application/json; charset=UTF-8');
	echo json_encode(array('status' => true, 'message' => 'Application version updated.'));
	exit;
}

$version = (string)(config_load('site_application_version') ?? '');
$saved = isset($vars['saved']) && $vars['saved'] === '1';
$settingsPath = '/postlaunch/pages/admin-application-settings.php';
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<title>Application Settings</title>
</head>
<body>
	<h1>Application Settings</h1>
	<p id="versionStatus" role="status"><?php if ($saved) { ?>Application version updated.<?php } ?></p>
	<form id="applicationVersionForm" method="post" action="<?php echo htmlspecialchars($settingsPath, ENT_QUOTES, 'UTF-8'); ?>">
		<input type="hidden" name="action" value="save">
		<input type="hidden" name="token" value="<?php echo htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
		<label for="version">Application version</label>
		<input id="version" name="version" type="text" maxlength="32" value="<?php echo htmlspecialchars($version, ENT_QUOTES, 'UTF-8'); ?>" required>
		<button type="submit">Save</button>
	</form>
	<script>
		document.getElementById('applicationVersionForm').addEventListener('submit', function (event) {
			event.preventDefault();
			var form = event.currentTarget;
			var status = document.getElementById('versionStatus');
			fetch(form.getAttribute('action'), {
				method: 'POST',
				body: new FormData(form),
				credentials: 'same-origin'
			})
			.then(function (response) {
				return response.json().then(function (data) {
					if (!response.ok || !data.status) throw new Error(data.message || 'Update failed.');
					return data;
				});
			})
			.then(function (data) {
				status.textContent = data.message;
			})
			.catch(function (error) {
				status.textContent = error.message;
			});
		});
	</script>
</body>
</html>
