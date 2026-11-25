<?php
/**
* @version $Id$
* @package AppName
* @subpackage	Modules
* Login module class
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Class definition
* @package AppName
* @subpackage	Modules
*/
class Login{
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $preferences;		
		#Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do'); 
		#Load dictionaries to use
		$this->lang = file_load_dictionary( array('login'),$preferences['language'] );
		#Get the action to execute
		switch( $this->action ){
			//case('login'):
			//	$this->ProcessLogin();
			//break;
			case('single_login'):
				$this->ProcessSingleLogin();
			break;
			case('single_login_logout'):
				$this->SingleLogin_Logout();
			break;
			default:
				$this->Main();
			break;
		}
	}
	/**
	 * Show the login page
	 * @return bool
	 */
	private function Main(){
		global $Session,$hiddens,$vars,$message;
		global $DB_SL,$DB_SL_SECURE,$DB_old;

		$_login_method = $_SESSION['U_LOGIN_METHOD'];
		
		#Hiddens for template
		$hiddens = array(
			'module'=> 'index',
			'do' 		=> 'login',
			'ajax' 	=> true,
			'redirect_module' 	=> (string)http_get_var('redirect_module')
		);
		#Check username (cookie or vars)
		$vars['username'] = empty($vars['username'])?http_get_cookie('username','cookie_name_public'):$vars['username'];

		if ($_login_method =="single_login") {
			$_site_id = $_SESSION['U_SINGLE_LOGIN_SITE_ID'];
			$_session_id = $_SESSION['U_SINGLE_LOGIN_SESSION'];
			$_last_activity_int = $_SESSION['S_LAST_ACTIVITY'];
			$_module = 'logout';
			
			$single_login_url = config_load('single_login_url');		
			
			#look for the session ID in session table and update
			#last_activity, module, last_activity_int
			$_result = $DB_SL_SECURE->query(
					'SELECT s.* FROM (info_sites s) WHERE site_id = ?',
					[(int)$_site_id],
					'i'
			);
			$site_data = $_result->findOne();
			$module = $site_data['name'].'-'.$_module;

			$_sql_ary = array(
				'module'		=> $module,
				'last_activity_int'		=> $_last_activity_int,
				'last_activity'			=> date( config_load('date_format_session'),$_last_activity_int ),
			);

			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "sessions", $_sql_ary);

			// Adding the WHERE clause
			$build_update_result['query'] .= " WHERE session_id = ?";
			$build_update_result['queryParams'][] = $_session_id;
			$build_update_result['queryParamsType'] .= "s";

			$DB_SL_SECURE->query(
					$build_update_result['query'],
					$build_update_result['queryParams'],
					$build_update_result['queryParamsType']
			);
			
			// $DB_SL->query("
			// 	UPDATE sessions
			// 	SET ". $DB_old->sql_build_array('UPDATE', $_sql_ary) ."
			// 	WHERE session_id = '" . $_session_id. "'
			// ");

			//return back to single login 
			system_garbage_collection();
			html_send_header($single_login_url.'index.php?module=index&site_id='.$_site_id.'&message_code=logout');
			exit();
		}
		else {
			$single_login_url = config_load('single_login_url');
			//redirect back to single login
			html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
			
			#Load module template
			//template_load( 'login' );
			system_garbage_collection();
		}
		
		return true;		
	}
	/**
	* Validates session variable in single login page and secret passcode
	* 
	* @return bool
	*/
	private function ProcessSingleLogin() {
		global $DB_SECURE, $DB_SL_SECURE, $Session;

		// Reduce token leakage and caching for single-login URL-based token exchange.
		header('Referrer-Policy: no-referrer');
		header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
		header('Pragma: no-cache');
		
		$single_login_url = config_load('single_login_url');
		$site_passcode = config_load('single_login_passcode');
		
		#check if we have phpsessid, if not, then redirect user back to single login
		if (!isset($_COOKIE['PHPSESSID'])) {
			#nothing found, return user back to single login with error message
			#redirect back to single login

			html_send_header($single_login_url.'index.php?module=index&message_code=session_not_found');
			return false;
		}

		$_access_token = '';
		if (isset($_GET['access_token']) && is_string($_GET['access_token']) && $_GET['access_token'] !== '') {
			$_access_token = $_GET['access_token'];
			$_SESSION['single_login_access_token'] = $_access_token;
			$_redirectUrl = 'index.php?module=login&do=single_login';
			if (defined('_HTTP_QUERY_VAR_SESSION')) {
				$_sessionQueryVar = _HTTP_QUERY_VAR_SESSION;
				$_sessionQueryVal = http_get_var($_sessionQueryVar);
				if ($_sessionQueryVal !== '' && $_sessionQueryVal !== null) {
					$_redirectUrl .= '&' . $_sessionQueryVar . '=' . rawurlencode((string)$_sessionQueryVal);
				}
			}
			html_send_header($_redirectUrl);
			return false;
		} elseif (isset($_SESSION['single_login_access_token']) && is_string($_SESSION['single_login_access_token']) && $_SESSION['single_login_access_token'] !== '') {
			$_access_token = $_SESSION['single_login_access_token'];
		}

		if ($_access_token === '') {
			html_send_header($single_login_url.'index.php?module=index&message_code=session_not_found');
			return false;
		}
		
		$_phpsessionid = $_COOKIE['PHPSESSID'];
		unset($_SESSION['single_login_access_token']);
		
		$sql = "
			SELECT access_tokens, user_id
			FROM sessions
			WHERE session_id = ?";
		
		$sqlParams = [$_phpsessionid];
		$sqlParamsType = "s";
		
		$result = $DB_SL_SECURE->query($sql, $sqlParams, $sqlParamsType);
		
		if ($result->getAffectedRows() > 0) {
			$row = $result->findOne();
			
			$_access_token_arr = json_decode($row['access_tokens'], true);
			$_site_id = $_access_token_arr['site_id'];
			$_passcode = $_access_token_arr['passcode'];
			$_sl_user_id = $row['user_id'];
			
			$updateSql = "UPDATE sessions SET access_tokens = '' WHERE session_id = ?";
			$DB_SL_SECURE->query($updateSql, $sqlParams, $sqlParamsType);

			$isTokenMatch = function_exists('hash_equals')
				? hash_equals((string)$_access_token_arr['access_token'], (string)$_access_token)
				: ((string)$_access_token_arr['access_token'] === (string)$_access_token);
			$isPasscodeMatch = function_exists('hash_equals')
				? hash_equals((string)$_passcode, (string)$site_passcode)
				: ((string)$_passcode === (string)$site_passcode);

			if (($_access_token_arr['time_created'] + (1*60)) > time() && $isTokenMatch && $isPasscodeMatch) {
				$sql2 = "
					SELECT link_id
					FROM users_references
					WHERE user_id = ? AND related_id = ?";
				
				$sqlParams2 = [
					(int)$_sl_user_id,
					(int)$_site_id
				];
				$sqlParamsType2 = "ii";
				
				$result2 = $DB_SL_SECURE->query($sql2, $sqlParams2, $sqlParamsType2);
				
				if ($result2->getAffectedRows() > 0) {
					$row2 = $result2->findOne();
					$_user_id = $row2['link_id'];
				} else {
					html_send_header($single_login_url.'index.php?module=index&message_code=not_found&site_id='.$_site_id);
					return false;
				}               
			} else {
				html_send_header($single_login_url.'index.php?module=index&message_code=token_expired&site_id='.$_site_id);
				return false;
			}
		} else {
			html_send_header($single_login_url.'index.php?module=index&message_code=session_not_found');
			return false;
		}

		$sql3 = "
			SELECT u.user_id, u.enabled, u.firstname, u.lastname, g.group_id, g.name as groupname
			FROM " . DB_TBL_USERS . " AS u
				JOIN " . DB_TBL_GROUPS . " as g USING(group_id)
			WHERE u.user_id = ?";
		
		$sqlParams3 = [(int)$_user_id];
		$sqlParamsType3 = "i";
		
		$result3 = $DB_SECURE->query($sql3, $sqlParams3, $sqlParamsType3);
		$row = $result3->findOne();

		if (!$row['user_id']) {
			html_send_header($single_login_url.'index.php?module=index&site_id='.$_site_id.'&message_code=not_found');
			return false;   
		} else {      
			if (!$row['enabled']) {
				html_send_header($single_login_url.'index.php?module=index&site_id='.$_site_id.'&message_code=disabled');
				return false;   
			}   
		}
		
		$Session->AssignVars(array(
			'S_INIT_TIME'       => time(),
			'S_LAST_ACTIVITY'   => time(),
			'U_USER_ID'         => (int)$row['user_id'],
			'U_SINGLE_LOGIN_SESSION'    => $_phpsessionid,
			'U_SINGLE_LOGIN_SITE_ID'    => $_site_id,
			'U_GROUP_ID'        => (int)$row['group_id'],
			'U_LOGIN_METHOD'    => 'single_login',
			'U_FULL_NAME'       => $row['firstname']." ".$row['lastname']
		));
		
		$Session->CreateSessionTable();
		system_set_audit($this->lang['system_audit_login_done']);
		$redirectModule = (string)http_get_var('redirect_module');
		$redirectDo = (string)http_get_var('redirect_do');
		$redirectId = (string)http_get_var('redirect_id');
		$hasSafeRedirect = (
			$redirectModule !== '' &&
			preg_match('/^[a-z0-9_]+$/i', $redirectModule) &&
			($redirectDo === '' || preg_match('/^[a-z0-9_]+$/i', $redirectDo)) &&
			($redirectId === '' || preg_match('/^[0-9]+$/', $redirectId))
		);

		if ($hasSafeRedirect) {
			$redirectUrl = 'index.php?module=' . $redirectModule;
			if ($redirectDo !== '') {
				$redirectUrl .= '&do=' . $redirectDo;
			}
			if ($redirectId !== '') {
				$redirectUrl .= '&id=' . $redirectId;
			}
			html_send_header($redirectUrl);
		} else {
			html_send_header('index.php?module=index&do=main');
		}
	}
	
	
	/**
	 * Logout
	 * return back to Single Login page
	 */
	private function SingleLogin_Logout(){
		global $DB,$Session;

		$isTimeoutLogout = (http_get_var('message') === 'timeout' && function_exists('app_check_timeout') && app_check_timeout());
		if (!$isTimeoutLogout) {
			if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
				html_send_header('index.php?module=index&do=main');
				return false;
			}

			$csrfToken = http_get_var('csrf_token');
			if (!isset($_SESSION['csrf_token']) || !is_string($csrfToken) || $csrfToken === '') {
				html_send_header('index.php?module=index&do=main');
				return false;
			}

			if (function_exists('hash_equals')) {
				if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
					html_send_header('index.php?module=index&do=main');
					return false;
				}
			} elseif ($_SESSION['csrf_token'] !== $csrfToken) {
				html_send_header('index.php?module=index&do=main');
				return false;
			}
		}

		$Session->valid = false;
		$Session->module = $this->class = 'login';
		
		#update session activity data in single login database
		$module = 'logout';
		$session_id = $_SESSION['U_SINGLE_LOGIN_SESSION'];
		$last_activity_int = $_SESSION['S_LAST_ACTIVITY'];
		$site_id = $_SESSION['U_SINGLE_LOGIN_SITE_ID'];
		$single_login_url = config_load('single_login_url');
		$message_code = http_get_var('message');
		
		$login_result = file_get_contents($single_login_url.'index.php?module=tools&do=update_session_activity&site_id='.$site_id.'&session_id='.$session_id.'&last_activity_int='.$last_activity_int.'&module_name='.$module);

		// Destroy database session
		$Session->DestroySessionTable();
		
		// Purge sessions, just double checking
		$Session->PurgeSessionTable();
		
		//destroy session properly
		// Unset all of the session variables.
		$_SESSION = array();
		
		// If it's desired to kill the session, also delete the session cookie.
		// Note: This will destroy the session, and not just the session data!
		if (ini_get("session.use_cookies")) {
			http_secure_setcookie(session_name(), '', time() - 42000);
		}

		// Destroy session handler
		session_destroy();
		
		#Audit
		system_set_audit( string_get_word('Logged out.  Back to Single Login Page.') );
		#Return
		$_http_query_string = http_set_query_string( array() );
		Session::AssignMessage( $message_code );
		html_send_header($single_login_url.'index.php?module=index&site_id='.$site_id.'&message_code='.$message_code);
		exit();
	}
}
?>