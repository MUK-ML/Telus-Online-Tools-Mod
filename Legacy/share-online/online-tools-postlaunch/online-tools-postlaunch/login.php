<?php
/**
*	$Id: login.php 54 2021-10-07 19:06:32Z x119808 $
*/
define( '_RUN', 1 );
require_once __DIR__ . '/includes/session.bootstrap.php';
app_bootstrap_session('PostLaunch');
session_start();	
require_once 'includes/functions.php';
$vars = http_parse_incoming();

// Handle logout before Session constructor to avoid duplicate logout/CSRF processing.
if ($vars['action'] === 'logout') {
	if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
		$single_login_url = config_load('single_login_url');
		html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
		return false;
	}

	$csrfToken = isset($vars['csrf_token']) ? $vars['csrf_token'] : '';
	if (!validate_csrf_token($csrfToken)) {
		$single_login_url = config_load('single_login_url');
		html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
		return false;
	}

	$isSingleLogin = (isset($_SESSION['U_LOGIN_METHOD']) && $_SESSION['U_LOGIN_METHOD'] === 'single_login');

	// Clear action so Session constructor does not process logout again.
	$vars['action'] = '';
	$Session = new Session;

	if ($isSingleLogin) {
		SingleLogin_Logout();
		return false;
	}

	// Local logout path.
	$Session->Logout();
	html_send_header('index.php');
	return false;
}

$Session = new Session;

//login via single login?
if ($vars['do']=="single_login") {
	ProcessSingleLogin();
}	
else {
	// redirect user to single login page
	$single_login_url = config_load('single_login_url');
	html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
	return false;
}
