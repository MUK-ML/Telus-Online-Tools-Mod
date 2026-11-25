<?php
include("configuration.php");
require_once("database/database.php");
require_once("app_functions.php");

// Start session
Start_Session();

//check if session is active
CheckSession();

// Restrict direct access, only load from referer of this domain
Disable_Direct_Access();

$postLog = $_POST['log'];
$sessionLog = $_SESSION['log'];

/*
session_x
0=no session found
1=logged in
2=timeout
3=logged out by user
*/

function destroySessionAndCookies() {
	if (session_status() === PHP_SESSION_NONE) {
		session_start();
	}
    // Unset all of the session variables.
    $_SESSION = array();
    // If it's desired to kill the session, also delete the session cookie.
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    // Destroy session — triggers DB handler destroy() to remove row from php_session_store_trp
    session_destroy();
}

// If not logged in, then return status and destroy session info
if (!isset($sessionLog)) {
    echo "session_0";
} elseif ($sessionLog != 1) {
    echo "session_" . $sessionLog;
    destroySessionAndCookies();
} else {
    // If user logout, then change session to 3 and return status
    if ($postLog == 3) {
        if ($_SESSION['login_method'] == 'single_login') {
            // Single login logout
            $site_id = $_SESSION['single_login_site_id'];
            $last_activity = $_SESSION['timeout'];
            $session_id = $_SESSION['single_login_session_id'];
            error_log('[SESSION_LOGOUT] reason=manual_logout user=' . ($_SESSION['trp_user_id'] ?? 'unknown') . ' session=' . session_id());
            Update_SingleLogin_Last_Activity();
            DestroySession(session_id());    // Using the existing DestroySession function
            destroySessionAndCookies();
            
            echo 'singleLogin_logout::' . $single_login_url . '/index.php?module=index&site_id=' . $site_id . '&message_code=logout';
        } else {
			if (session_status() === PHP_SESSION_NONE) {
				session_start();
			}
            // Normal logout
            $_SESSION['log'] = 3;
			session_write_close();
            echo 'reload';
        }
    } else {
        // Check session timeout
        $session_life = time() - $_SESSION['timeout'];
        if ($session_life < $inactive) {
			if (session_status() === PHP_SESSION_NONE) {
				session_start();
			}
            $_SESSION['timeout'] = time();    // Update activity time
            session_write_close();
            $DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
    
            $sqlSELECT = "SELECT session_id FROM sessions WHERE session_id = ?";
            $result = $DB_SECURE->query($sqlSELECT, [session_id()], "s");
            
            if ($DB_SECURE->getAffectedRows() > 0) {
                UpdateSessionTable();
                Update_SingleLogin_Last_Activity();
                echo "session_1";    // Logged in
            } else {
                $site_id = $_SESSION['single_login_site_id'];
                $last_activity = $_SESSION['timeout'];
                $session_id = $_SESSION['single_login_session_id'];
                
                //Update_SingleLogin_Last_Activity();
				DestroySession(session_id());    // Using the existing DestroySession function
                destroySessionAndCookies();
        
                echo 'singleLogin_logout::' . $single_login_url . '/index.php?module=index&message_code=key_error';
            }
        } else {
            $site_id = $_SESSION['single_login_site_id'];
            $last_activity = $_SESSION['timeout'];
            $session_id = $_SESSION['single_login_session_id'];
            
            //Update_SingleLogin_Last_Activity();
			DestroySession(session_id());    // Using the existing DestroySession function
            destroySessionAndCookies();
    
            echo 'singleLogin_logout::' . $single_login_url . '/index.php?module=index&site_id=' . $site_id . '&message_code=timeout';
        }
    }
}
?>