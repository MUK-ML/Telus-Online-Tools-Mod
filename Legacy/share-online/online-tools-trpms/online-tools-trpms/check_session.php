<?php
include("configuration.php");
require_once("database/database.php");
require_once("app_functions.php");

//start session
Start_Session();

//check if session is active
CheckSession();

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

// SECURITY FIX: Validate CSRF token on session check endpoint for defense-in-depth
// Note: Token validation is optional here since this is a read-only endpoint already protected by:
// 1. Referer check (Disable_Direct_Access)
// 2. Session validation (CheckSession)
// If token is provided, validate it. If not provided, still allow (token may not be available early in page load)
if (!empty($_POST['csrf_token']) && !validate_csrf_token($_POST['csrf_token'])) {
	error_log('Security: CSRF token validation failed on check_session.php for IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
	die('Security validation failed. Please refresh the page and try again.');
}

$postLog = $_POST['log'];
$sessionLog = $_SESSION['log'];

/*
sessoin_x
0=no session found
1=logged in
2=timeout
3=logged out by user
*/

// Check for the unique fingerprint of a user and see if it matches the session fingerprint
$fingerprint = generateFingerprint();
if(!empty($_SESSION)) {
	if($_SESSION['fingerprint'] != $fingerprint) {
		// Trigger logout
		$postLog = 3;
	}
}

//if not logged in, then return status and destroy session info
if (!isset($sessionLog)) {
	echo "session_0";
}
elseif ($sessionLog != 1) {
	echo "session_". $sessionLog;
	
	//destroy session properly
	// Unset all of the session variables.
	$_SESSION = array();
	
	// If it's desired to kill the session, also delete the session cookie.
	// Note: This will destroy the session, and not just the session data!
	if (ini_get("session.use_cookies")) {
		$params = session_get_cookie_params();
		setcookie(session_name(), '', time() - 42000,
			$params["path"], $params["domain"],
			$params["secure"], $params["httponly"]
		);
	}
	
	// Destroy session handler
	session_destroy();
}
else {
	//if user logout, then change session to 3 and return status
	if ($postLog == 3 ) {
	
		//check if user logged in via single login
		if ($_SESSION['login_method']=='single_login') {
			//store necessary single login session information
			$site_id=$_SESSION['single_login_site_id'];
			$last_activity=$_SESSION['timeout'];
			$session_id=$_SESSION['single_login_session_id'];
			
			//update last activity on single login session table
			Update_SingleLogin_Last_Activity();
			
			//destroy session from sessions table
			DestroySession(session_id());	
			
			//destroy session properly
			// Unset all of the session variables.
			$_SESSION = array();
			
			// If it's desired to kill the session, also delete the session cookie.
			// Note: This will destroy the session, and not just the session data!
			if (ini_get("session.use_cookies")) {
				$params = session_get_cookie_params();
				setcookie(session_name(), '', time() - 42000,
					$params["path"], $params["domain"],
					$params["secure"], $params["httponly"]
				);
			}
			
			// Destroy session handler
			session_destroy();
			
			//redirect back to single login page
			echo 'singleLogin_logout::'.$single_login_url.'index.php?module=index&site_id='.$site_id.'&message_code=logout';
		} else {
			//normal logout
			$_SESSION['log'] = 3;
			echo 'reload';
		}
	}
	else {
		//if session info exist, then check timeout info
		$session_life = time() - $_SESSION['timeout'];
		//if last action is within timeout limit, then user is still logged in
		if ($session_life < $inactive) {
			$_SESSION['timeout']=time();	//update activity time
			
			//connect to DB
			$DB_SECURE = new Database($server,$DBusername, $DBpassword,$DBname, $DBPort);
	
			$_active_session = true;
			//check against session table on db
			$sql = "
				SELECT session_id
				FROM sessions
				WHERE session_id = ? and phpsessid = ?";

			$sqlParams = [
				(string)session_id(),
				(string)$_COOKIE['PHPSESSID']
			];
			$sqlParamsType = "ss";

			$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
			$row = $result->findOne();

			if( !$row['session_id'] ){
				$_active_session = false;
			}
			else {
				//update db session table
				UpdateSessionTable();

				//update last activity on single login session table						
				Update_SingleLogin_Last_Activity();
				
				echo "session_1";	//logged in
			}			
		}
		else {
			$_active_session = false;
		}
		
		if (!$_active_session) {
			//if exceed timeout limit, then change session status to 2 and return status info
			
			//store necessary single login session information
			$site_id=$_SESSION['single_login_site_id'];
			$last_activity=$_SESSION['timeout'];
			$session_id=$_SESSION['single_login_session_id'];
			
			//update last activity on single login session table						
			Update_SingleLogin_Last_Activity();
			
			//destroy session properly
			// Unset all of the session variables.
			$_SESSION = array();
			
			// If it's desired to kill the session, also delete the session cookie.
			// Note: This will destroy the session, and not just the session data!
			if (ini_get("session.use_cookies")) {
				$params = session_get_cookie_params();
				setcookie(session_name(), '', time() - 42000,
					$params["path"], $params["domain"],
					$params["secure"], $params["httponly"]
				);
			}
			
			// Destroy session handler
			DestroySession(session_id()); 
			session_destroy();
	
			//redirect back to single login page
			echo 'singleLogin_logout::'.$single_login_url.'index.php?module=index&message_code=key_error';
		}
	}
}
?>