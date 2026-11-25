<?php
/**
* @version $Id: class.login.php 163 2014-11-03 21:43:34Z x119808 $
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
		#Hiddens for template
		$hiddens = array(
			'module'=> 'index',
			'do' 		=> 'login',
			'ajax' 	=> true,
			'redirect_module' 	=> (string)(http_get_var('module')=='login'?'':http_get_var('module')),
			'redirect_do' 	=> (string)http_get_var('do'),
			'redirect_id' 	=> (string)http_get_var('id')
		);

		#Set message
		$message = $Session->GetMessage();
		#Load module template
		//template_load( 'login' );
		system_garbage_collection();
		
		$this->SingleLogin_Logout();
		return true;		
	}
	/**
	* Validates session variable in single login page and secret passcode
	* 
	* @return bool
	*/
	private function ProcessSingleLogin(){
		global $DB,$DB_SECURE,$DB_SL_SECURE,$DB_SL,$Session;
		
		$single_login_url = config_load('single_login_url');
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
		
		#find matching active phpsessionID from SL db
		$_sql = "
			SELECT access_tokens, user_id
			FROM sessions
			WHERE session_id = ?";

		$sqlParams = [$_phpsessionid];
		$sqlParamsType = "s";

		$sql = $DB_SL_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		
		#do we have any matching return?
		if ($sql->getAffectedRows() > 0) {
			$row = $sql->findOne();
			
			#check if access key is still active (1 minutes)
			$_access_token_arr = json_decode($row['access_tokens'],true);
			$_site_id = $_access_token_arr['site_id'];
			$_passcode = $_access_token_arr['passcode'];
			$_sl_user_id=$row['user_id'];
			
			#destroy the access token since we've already used it once.
			$_sql = "
				UPDATE sessions 
				SET access_tokens = ? 
				WHERE session_id = ?";

			$sqlParams = [
				'',
				$_phpsessionid
			];
			$sqlParamsType = "ss";

			$DB_SL_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			
			if (( $_access_token_arr['time_created']+ (1*60) ) > time() AND $_access_token==$_access_token_arr['access_token'] AND $site_passcode==$_passcode) {
				#token still active and matching.  We can fetch for the account id from Single Login user_reference table
				$_sql = "
					SELECT link_id
					FROM users_references
					WHERE user_id = ? 
					AND related_id = ?";

				$sqlParams = [
					(int)$_sl_user_id,
					(int)$_site_id
				];
				$sqlParamsType = "ii";

				$result = $DB_SL_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				$row = $result->findOne();

				if ($row) {
					$_user_id = $row['link_id'];
				} else {
					html_send_header($single_login_url . 'index.php?module=index&message_code=not_found&site_id=' . $_site_id);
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
		$_sql = "
			SELECT 
				u.user_id,
				u.enabled,
				u.firstname,
				u.lastname,
				g.group_id,
				g.name as groupname
			FROM " . DB_TBL_USERS . " AS u
			JOIN " . DB_TBL_GROUPS . " as g USING(group_id)
			WHERE u.user_id = ?";

		$sqlParams = [(int)$_user_id];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$row = $result->findOne();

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
		
		#Assign session variables
		$Session->AssignVars(array(
			'S_INIT_TIME' 		=> time(),
			'S_LAST_ACTIVITY'	=> time(),
			'U_USER_ID' 		=> (int)$row['user_id'],
			'U_SINGLE_LOGIN_SESSION'	=> $_phpsessionid,
			'U_SINGLE_LOGIN_SITE_ID'	=> $_site_id,
			'U_GROUP_ID' 		=> (int)$row['group_id'],
			'U_LOGIN_METHOD'	=> 'single_login',
			'U_FULL_NAME' 		=> $row['firstname']." ".$row['lastname']
		));
		
		#Create session on database
		$Session->CreateSessionTable();
		#Audit
		system_set_audit($this->lang['system_audit_login_done']);
		if (http_get_var('redirect_module') != '' AND !$change) {
			html_send_header( 'index.php?module='.http_get_var('redirect_module').'&do='.http_get_var('redirect_do').'&id='.http_get_var('redirect_id') );
		}
		else {
			html_send_header('index.php?module=index&do=main');
		}
	}
	/**
	 * Logout from Project Charter
	 * return back to Single Login page
	 */
	private function SingleLogin_Logout(){
		global $DB,$DB_SL,$DB_SL_SECURE, $DB_old,$Session;
		$Session->valid = false;
		$Session->module = $this->class = 'login';
		
		#update session activity data in single login database
		$module = 'logout';
		$session_id = $_SESSION['U_SINGLE_LOGIN_SESSION'];
		$last_activity_int = $_SESSION['S_LAST_ACTIVITY'];
		$site_id = $_SESSION['U_SINGLE_LOGIN_SITE_ID'];
		$single_login_url = config_load('single_login_url');
		$message_code = http_get_var('message');
		
		$_site_id = $_SESSION['U_SINGLE_LOGIN_SITE_ID'];
		$_module = 'logout';
		
		//update last activity timestamp on single login session table
		//$login_result = file_get_contents($single_login_url.'index.php?module=tools&do=update_session_activity&site_id='.$site_id.'&session_id='.$session_id.'&last_activity_int='.$last_activity_int.'&module_name='.$module);
		
		#do we have session data?  if yes, we update Single Login sessions table before we logout
		if (isset($_SESSION['U_SINGLE_LOGIN_SITE_ID'])) {
			
			#look for the session ID in session table and update
			#last_activity, module, last_activity_int

			$_sql = "
				SELECT s.* 
				FROM info_sites s 
				WHERE site_id = ?";

			$sqlParams = [(int)$_site_id];
			$sqlParamsType = "i";

			$_result = $DB_SL_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			$site_data = $_result->findOne();
			$module = $site_data['name'].'-'.$_module;

			$_sql_ary = array(
				'module'		=> $module,
				'last_activity_int'		=> $_last_activity_int,
				'last_activity'			=> date( config_load('date_format_session'),$_last_activity_int ),
			);
			
			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "sessions", $_sql_ary);

			$build_update_result['query'] .= " WHERE session_id = ?";
			$build_update_result['queryParams'][] = $_session_id;
			$build_update_result['queryParamsType'] .= "s";

			$DB_SL_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);
		}

		// Destroy database session
		$Session->DestroySessionTable();
		
		// Purge sessions, just double checking
		$Session->PurgeSessionTable();
		
		//destroy session properly
		// Unset all of the session variables.
		if (session_status() === PHP_SESSION_NONE) {
			session_start();
		}
		session_unset();
		
		// If it's desired to kill the session, also delete the session cookie.
		// Note: This will destroy the session, and not just the session data!
		if (ini_get("session.use_cookies")) {
			$params = session_get_cookie_params();
			setcookie(session_name(), '', time() - 42000,
				$params["path"], $params["domain"],
				$params["secure"], $params["httponly"]
			);
			
			//ensure ADMIN cookie also delete if exist
			setcookie('PC_APPDEV_ADMIN', '', time() - 42000,
				$params["path"], $params["domain"],
				$params["secure"], $params["httponly"]
			);
		}
			
		// Destroy session handler
		session_destroy();
		
		#Audit
		system_set_audit( string_get_word('Logged out.  Back to Single Login Page.') );
		#Return
		$_http_query_string = http_set_query_string( array() );
		html_send_header($single_login_url.'index.php?module=index&site_id='.$site_id.'&message_code='.$message_code);
		exit();
	}
}
?>