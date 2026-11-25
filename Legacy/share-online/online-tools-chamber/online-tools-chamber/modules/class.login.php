<?php
/**
* @version $Id: class.login.php 96 2014-02-27 19:21:26Z x119808 $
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
	private function getSingleLoginUrl(){
		$url = trim((string)config_load('single_login_url'));
		$parts = parse_url($url);
		if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) || $parts === false || empty($parts['host']) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || isset($parts['user'], $parts['pass'])) {
			http_response_code(500);
			exit('Invalid single-login configuration');
		}
		return rtrim($url, '/').'/';
	}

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
			case('single_login'):
				$this->ProcessSingleLogin();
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
		global $DB_SL,$DB_old,$DB_SECURE,$DB_SL_SECURE;
		
		$_login_method = $_SESSION['U_LOGIN_METHOD'];
		
		#Hiddens for template
		$hiddens = array(
			'module'=> 'index',
			'do' 		=> 'login',
			'ajax' 	=> true,
			'redirect_module' 	=> (string)(http_get_var('module')=='login'?'':http_get_var('module')),
			'redirect_do' 	=> (string)http_get_var('do'),
			'redirect_id' 	=> (string)http_get_var('id')
		);

		#is this single login? if so, redirect back to single login page
		if ($_login_method =="single_login") {
			$_site_id = $_SESSION['U_SINGLE_LOGIN_SITE_ID'];
			$_session_id = $_SESSION['U_SINGLE_LOGIN_SESSION'];
			$_last_activity_int = $_SESSION['S_LAST_ACTIVITY'];
			$_module = 'logout';
			
			$single_login_url = $this->getSingleLoginUrl();
			//update last activity timestamp on single login session table
			//$login_result = file_get_contents($single_login_url.'index.php?module=tools&do=update_session_activity&site_id='.$_site_id.'&session_id='.$_session_id.'&last_activity_int='.$_last_activity_int.'&module_name='.$_module);
			
			
			#look for the session ID in session table and update
			#last_activity, module, last_activity_int
			$query = "SELECT s.* FROM info_sites s WHERE site_id = ?";
			$queryParams = [sanitize_input($_site_id)];
			$queryParamsType = 's';

			$_result = $DB_SL_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);

			$site_data = $_result->findOne();
			$module = $site_data['name'].'-'.$_module;

			$_sql_ary = array(
				'module'		=> $module,
				'last_activity_int'		=> $_last_activity_int,
				'last_activity'			=> date( config_load('date_format_session'),$_last_activity_int ),
			);

			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "sessions", $_sql_ary);
						
			// Adding the WHERE clause
			$build_update_result['query'] .=  " WHERE session_id = ?";
			$build_update_result['queryParams'][] = $_session_id;
			$build_update_result['queryParamsType'] .= "s";

			// $DB_SL->query("
			// 	UPDATE sessions
			// 	SET ". $DB_old->sql_build_array('UPDATE', $_sql_ary) ."
			// 	WHERE session_id = '" . $_session_id. "'
			// ");	
			$DB_SL_SECURE->query($build_update_result['query'], sanitize_input($build_update_result['queryParams']), $build_update_result['queryParamsType']);
			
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

			//return back to single login 
			system_garbage_collection();
			html_send_header($single_login_url.'index.php?module=index&site_id='.$_site_id.'&message_code=logout');
			exit();
		}
		else {
			$single_login_url = $this->getSingleLoginUrl();
			
			#redirect user to single login page instead of login page on this tool.
			html_send_header($single_login_url);
			#Load module template
			//template_load( 'login' );
			system_garbage_collection();
		}
		return true;		
	}
	/**
	* Validates Single login
	* 
	* Note: Account disabling is done with users table trigger (trg_users_disable_account)
	* @return bool
	*/
	private function ProcessSingleLogin(){
		global $DB,$DB_SL,$DB_SECURE,$DB_SL_SECURE,$Session,$vars;		
		
		$single_login_url = $this->getSingleLoginUrl();
		$site_passcode = config_load('single_login_passcode');
		
		#check if we have phpsessid and access_token, if not, then redirect user back to single login
		if (!isset($_COOKIE['PHPSESSID']) OR !isset($_GET['access_token']) ) {
			#nothing found, return user back to single login with error message
			#redirect back to single login
		
			html_send_header($single_login_url.'index.php?module=index&message_code=session_not_found');
			return false;
		}
		
		#use PHPSESSID to look for access_token info from single login session table
		$_phpsessionid = $_COOKIE['PHPSESSID'];
		$_access_token = $_GET['access_token'];		
		
		/*
		#find matching active phpsessionID from SL db
		$sql = $DB_SL->query("
			SELECT access_tokens,user_id
			FROM sessions
			WHERE session_id='".$_phpsessionid."'
		");*/
		
		$query = "SELECT access_tokens,user_id FROM sessions WHERE session_id= ? ";
		$queryParams = [$_phpsessionid];
		$queryParamsType = 's';
		
		$sql = $DB_SL_SECURE->query($query, $queryParams, $queryParamsType);
		
		$row = $sql->findOne();
		
		#do we have any matching return?
		//if ($sql->num_rows > 0) {
			//$row = $sql->fetch_assoc();
		if (!is_null($row)) {
			
			#check if access key is still active (1 minutes)
			$_access_token_arr = json_decode($row['access_tokens'],true);
			$_site_id = $_access_token_arr['site_id'];
			$_passcode = $_access_token_arr['passcode'];
			$_sl_user_id=$row['user_id'];
			
			#destroy the access token since we've already used it once.			
			$query = "UPDATE sessions SET access_tokens='' WHERE session_id= ?";
			$queryParams = [$_phpsessionid];
			$queryParamsType = 's';
			
			$DB_SL_SECURE->query($query, $queryParams, $queryParamsType);	
			
			if (( $_access_token_arr['time_created']+ (1*60) ) > time() AND $_access_token==$_access_token_arr['access_token'] AND $site_passcode==$_passcode) {
				#token still active and matching.  We can fetch for the account id from Single Login user_reference table				
				$query = "	SELECT link_id
							FROM users_references
							WHERE user_id=? AND related_id=?";
				$queryParams = [$_sl_user_id,$_site_id];
				$queryParamsType = 'ii';
				$DB_SL_SECURE->query($query, $queryParams, $queryParamsType);	
				
				$row2 = $sql->findOne();
				
				if (!is_null($row2)) {					
					#we got the user_id for this tool.  Let's process the login
					$_user_id = $row2['link_id'];
				}
				else {
					#linked account not found, redirect user back to single login with error message
					html_send_header($single_login_url.'index.php?module=index&message_code=not_found&site_id='.$_site_id);
					return false;
				}				
			}
			else {
				#token expired, redirect user back to single login
				html_send_header($single_login_url.'index.php?module=index&message_code=token_expired&site_id='.$_site_id);
				return false;
			}
		}
		else {
			#nothing found, return user back to single login with error message
			#redirect back to single login
			html_send_header($single_login_url.'index.php?module=index&message_code=session_not_found');
			return false;
		}		

		#If valid post data we do login stuff
		$query = "
			SELECT u.user_id,u.enabled,u.firstname,u.lastname,g.group_id,g.name as groupname
			FROM ".DB_TBL_USERS." AS u
				JOIN ".DB_TBL_GROUPS." as g USING(group_id)
			WHERE u.user_id = ?";
		$queryParams = [(int)$_user_id];
		$queryParamsType = "i";

		$sql = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$row = $sql->findOne();
		
		
		
		if(!($row['user_id'])){
				#redirect back to single login
				html_send_header($single_login_url.'index.php?module=index&site_id='.$_site_id.'&message_code=not_found');
				return false;
		}else{			
			#Second validation: Is the user enabled?
			if( !$row['enabled'] ){
				#redirect back to single login
				html_send_header($single_login_url.'index.php?module=index&site_id='.$_site_id.'&message_code=disabled');
				return false;
			}			
		}

		#If login ok, create a session handler		
		#Set attempts to 0
		$query = "UPDATE ".DB_TBL_USERS." SET attempts = ? WHERE user_id = ?";
		$queryParams = [0, (int)$row['user_id']];
		$queryParamsType = 'ii'; 
		// $update = $DB->query("UPDATE ".DB_TBL_USERS." SET attempts=0 WHERE user_id=".$row['user_id']);
		$update = $DB_SL_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		
		#Assign session variables
		$Session->AssignVars(array(
			'S_INIT_TIME' => time(),
			'U_USER_ID' 	=> (int)$row['user_id'],
			'U_GROUP_ID' 	=> (int)$row['group_id'],
			'U_FULL_NAME' => $row['firstname']." ".$row['lastname'],
			'U_LOGIN_METHOD'			=> 'single_login',
			'U_SINGLE_LOGIN_SESSION'	=> $_phpsessionid,
			'U_SINGLE_LOGIN_SITE_ID'	=> $_site_id,
		));
		
		#Create session on database
		$Session->CreateSessionTable();
		#Audit
		system_set_audit($this->lang['system_audit_login_done']);
		html_send_header('index.php?module=index&do=main');
	}
}
?>