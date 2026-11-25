<?php
include("configuration.php"); 
require_once("database/database.php");
require_once("application.functions.php");
//start session
Start_Session();

//check if session is active
CheckSession();

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

$postLog = $_POST['log'] ?? '';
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
	echo "session_". $_SESSION['log'];
	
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
			//normal logout — redirect to single login like the single_login path does
			$site_id = $_SESSION['single_login_site_id'] ?? '';
			DestroySession(session_id());
			$_SESSION = array();
			if (ini_get("session.use_cookies")) {
				$params = session_get_cookie_params();
				setcookie(session_name(), '', time() - 42000,
					$params["path"], $params["domain"],
					$params["secure"], $params["httponly"]
				);
			}
			session_destroy();
			echo 'singleLogin_logout::' . $single_login_url . 'index.php?module=index&site_id=' . $site_id . '&message_code=logout';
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
			$sqlSelect = "
				SELECT 
					session_id
				FROM sessions
				WHERE session_id = ? AND phpsessid = ? ";

			$sqlParams = [session_id(),$_COOKIE['PHPSESSID']];
			$sqlParamsType = "ss";

			$result = $DB_SECURE->query($sqlSelect, $sqlParams, $sqlParamsType);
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
			
			//remove session from db
			DestroySession( session_id() );
			
			// Destroy session handler
			session_destroy();
	
			//redirect back to single login page
			echo 'singleLogin_logout::'.$single_login_url.'index.php?module=index&message_code=key_error';

		}
	}
}
?>