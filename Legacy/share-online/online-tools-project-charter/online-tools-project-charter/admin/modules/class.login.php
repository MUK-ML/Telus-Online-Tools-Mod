<?php
/**
* @version $Id: class.login.php 142 2014-07-09 18:52:04Z x119808 $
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
			case('login'):
				$this->ProcessLogin();
			break;
			case('update'):
				$this->PasswordUpdate();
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
			'redirect_module' 	=> (string)http_get_var('redirect_module')
		);

		header("Location: /pc/index.php?module=login&do=single_login_logout&message=logout");	
	}
	/**
	* Validates user and creates session variables
	* 
	* Note: Account disabling is done with users table trigger (trg_users_disable_account)
	* @return bool
	*/
	private function ProcessLogin(){
		global $DB,$DB_SECURE,$Session;

		#check if user have valid session on db
		$idleTime = time() - config_load('session_timeout')*60;
		$_sql = "
			SELECT last_activity_int
			FROM sessions
			WHERE session_id = ? 
			AND last_activity_int > ?";

		$sqlParams = [
			$_COOKIE['PC_APPDEV_PUBLIC'],
			$idleTime
		];
		$sqlParamsType = "si";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);

		if ($result->getAffectedRows() < 1) {
			#no active session, redirect user back to single login.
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
			
			#Return
			$single_login_url = config_load('single_login_url');
			html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
			exit();
		}
		
		#get session row data
		$sql = $DB->query("
			SELECT *
			FROM ".DB_TBL_SESSIONS."
			WHERE session_id='".$_COOKIE['PC_APPDEV_PUBLIC']."'
				AND target='F'
		");
		$rowSession = $sql -> fetch_array(MYSQLI_ASSOC) ;

		#we continue if we found valid session
		$user_id = $rowSession['user_id'];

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
			WHERE u.user_id = ? 
			AND u.admin_access = ?";

		$sqlParams = [
			(int)$user_id,
			1
		];
		$sqlParamsType = "ii";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$row = $result->findOne();
		if(!($row['user_id'])){
			Session::AssignMessage( string_get_word('Either something went wrong, or you do not have access to Admin panel') );
			$this->Main();
			return false;
		}else{	
			#Second validation: Is the user enabled?
			if( !$row['enabled'] ){
				Session::AssignMessage($this->lang['login_error_username_disabled']);
				$this->Main();
				return false;
			}
		}
		#If login ok, create a session handler			
		#Assign session variables
		$Session->AssignVars(array(
			'S_INIT_TIME' => time(),
			'U_USER_ID' 	=> (int)$row['user_id'],
			'U_GROUP_ID' 	=> (int)$row['group_id'],
			'U_LOGIN_METHOD'	=> 'single_login',
			'U_SINGLE_LOGIN_SITE_ID'	=> $_GET['site_id'],
			'U_FULL_NAME' => $row['firstname']." ".$row['lastname']
		));

		#Create session on database
		$Session->CreateSessionTable();
		#Audit
		system_set_audit($this->lang['system_audit_login_done']);
		html_send_header('index.php?module=index&do=main');
	}
}
?>