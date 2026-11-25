<?php
/**
* $Id: class.session.php 237 2014-11-20 16:49:57Z x119808 $
* Session handling class
*
* This file contains methods for session handling 
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Global
* @subpackage	Authentication
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/

defined( '_RUN' ) or die( 'Restricted access' );

/**
* Class definition
* @package		Global
* @subpackage	Classes
*/
Class Session{
	/**
	 * 
	 * @var string Holds module name
	 */
	public $module = '';
	/**
	 * 
	 * @var string Message ocurred in the session
	 */
	public $message = '';
	/**
	 * Set if the session is valid
	 * @var bool Flag for session
	 */
	public $valid = false;
	/**
	 * Contains the user information for the session
	 * @var array user information
	 */
	public $user = array();
	/**
	 * Overrides session login, testing user
	 * @var bool True when testing is enabled
	 */
	public $testing = false;
	/**
	 *
	 * @var string Session action
	 */
	public $action = '';
	/**
	 * 
	 * @return bool
	 */	
	public function __construct(){
		global $vars;
		
		// Is the module set?
		$vars['module'] = empty($vars['module'])?'index':$vars['module'];
		$this->module = empty($vars['module'])?'index':$vars['module'];
		
		// if action is set to logout we destroy the session no matter what!
		if( isset($vars['action']) && strtolower($vars['action'])==='logout' ){
			Session::Logout();
			return false;
		}
		
		//If we have a session message we assign it!
		if( $_SESSION['lastMessage'] ){
			if (session_status() === PHP_SESSION_NONE) {
				session_start();
			}
			$this->message = $_SESSION['lastMessage'];
			unset($_SESSION['lastMessage']); 
			session_write_close();
		}
		// 
		Session::CheckSession();	
		// Search on database if module exists
		Session::GetModule();
		return true;
	}
	/**
	 * Assigns session variables to the application
	 * @param array $arr Keys and values for every assigned var
	 * @return void
	 */
	static function AssignVars( $arr=array()){
		if (session_status() === PHP_SESSION_NONE) {
			session_start();
		}
		foreach ( $arr as $key=>$val ){
			$_SESSION[$key] = $val;	
		}
		session_write_close();
		return true;
	}
	/**
	 * Get the requested module. If not exists a system message os thrown
	 * @return bool True if module found
	 */
	private function GetModule(){
		global $DB;
		
		$result = $DB->query("
			SELECT module_id,name
			FROM ".TBL_PREFIX."modules
			WHERE name='".trim($this->module)."'
		");
		
		if( !$result->num_rows){
			trigger_error("The specified module does not exists. Please contact the system administrator.", E_USER_ERROR);
		}else{
			$row = $result->fetch_assoc();
		}		
		// Check if class REALLY exists
		if( !class_exists($row['name']) ){
			trigger_error("The specified module file or class does not exists. Please contact the system administrator.", E_USER_ERROR);
		}		
		return true;
	}
	function generateFingerprint() {
		return hash('sha256', json_encode([
			'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
		]));
	}
	/**
	 * Check if there is already a session
	 */
	function CheckSession(){
		global $TelusApp,$DB_SECURE,$vars;
				
		// Override Session Login ONLY FOR TESTING
		if( $this->testing ){
			if (session_status() === PHP_SESSION_NONE) {
				session_start();
			}
			$_SESSION['initTime'] = time();
			$_SESSION['userId'] = 1;#Admin user
			$_SESSION['fullName'] = 'Test User';
			$_SESSION['groupId'] = 1;#Admin group
			$_SESSION['groupName'] = 'Test Group';
			$_SESSION['lastActivity'] = time();
			$_SESSION['lastProject'] = 1;
			session_write_close();			
		}		
		# We have a start time for the session? if not, double check session against db session table.
		if( !isset($_SESSION['initTime']) || !isset($_SESSION['userId']) ){
			//if we lost the $_SESSION from the server.  Let's try to verify client side session id, ip address, and fingerprint
			$_client_ip = $vars['IP_ADDRESS'] ?? $_SERVER['REMOTE_ADDR'];
			$_client_session_id = session_id();
			$fingerprint = $this->generateFingerprint();

			$query = "
				SELECT * FROM sessions
				WHERE session_id = ? AND ip_address = ? AND fingerprint = ?
			";
			$queryParams = array(
				$_client_session_id,
				$_client_ip,
				$fingerprint
			);
			$queryParamsType = 'sss';

			$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
			$_session_data = $_result->findOne();
			
			//if session found, we check the last_activity_int and see if the session expired
			if (isset($_session_data['last_activity_int'])) {	
				// Does the idle time greater than set up? go out!
				if ( telus_date_diff( $_session_data['last_activity_int'],time(),'minutes' ) > config_load('session_timeout') ){
					$this->module = 'login';
					return false;
					exit();
				}
				else {
					
					//recreate the session with new PHPsession
					$_user_id = $_session_data['user_id'];
					#find user account by user_id
					$sqlSELECT = "
						SELECT u.user_id, u.group_id, u.firstname, u.lastname, u.email,g.name AS groupname
						FROM users AS u
						LEFT JOIN groups as g on g.group_id=u.group_id
						WHERE u.user_id = ?
					";
					
					$result = $DB_SECURE->query($sqlSELECT, [$_user_id], "i");
					$row = $result->findOne();
					
					//if we found a valid user account, we continue creating new PHP session
					if (isset($row['user_id']) AND $row['user_id'] > 0) {
						
						#Assign session variables												
						$this->AssignVars(array(
							'initTime' 					=> time(),
							'userId' 					=> $row['user_id'],
							'fullName' 					=> $row['firstname']." ".$row['lastname'],
							'groupId' 					=> $row['group_id'],
							'groupName' 				=> $row['groupname'],
							'loginMethod'				=> 'single_login',
							'singleLogin_session_id'	=> $_COOKIE['PHPSESSID'],
							'singleLogin_site_id'		=> config_load('single_login_site_id'),
						));

						// #Create session on database
						$this->CreateSessionTable();
					}
					else {
						$this->module = 'login';
						return false;
						exit();
					}
				}
			}else {				
				$this->module = 'login';
				$this->message = 'system_session_timeout';
				return false;
				exit();
				
			}
		}
		
		//if we got to this point, continue with the check session and update all variables
		{			
			// Make validations for created session
			$this->valid = true;
			$this->user = array(
				'userName' => $_SESSION['fullName'],
				'groupName' => $_SESSION['groupName'],
				'initTime' => $_SESSION['initTime'],
			);
			// Check session time
			if ( $this->TimeOut() ){
				$this->module = 'login';
				$this->message = 'system_session_timeout';
				return false;
			}
			if (session_status() === PHP_SESSION_NONE) {
				session_start();
			}
			// Set some session variables
			$_SESSION['lastActivity'] = time();
			session_write_close();

			// Do we really have a sesion? maybe the session table handler is no present
			$this->CheckSessionTable(); 
			
			// Update session table (database) for admin use only
			$this->UpdateSessionTable();
			
			// Update session table (database) for admin use only
			$this->PurgeSessionTable();			
		}		
		return true;
	}
	/**
	 * Destroy a specific session on the database
	 * @param string $sessionId
	 * @return True when record is deleted
	 */
	function DestroySession( $sessionId ){
		global $DB;

		$DB->query("
			DELETE FROM ".TBL_PREFIX."sessions
			WHERE session_id='".$sessionId."'
		");

		if( $DB->affected_rows )
			return true;
		else
			return false;
	}
	/**
	 * Creates a session on the database
	 * @return True when table is created 
	 */
	function CreateSessionTable(){
		global $DB,$DB_old,$vars;
		
		// Delete form table just in case is duplicated
		$this->DestroySessionTable();

		//regenerate new session id on every login
		session_regenerate_id();
		$fingerprint = $this->generateFingerprint();

		$sql_ary = array(
			'phpsessid'					=> (string) $_SESSION['singleLogin_session_id'],
			'session_id'				=> (string) session_id(),	
			'user_id'					=> (int)$_SESSION['userId'],
			'last_activity'			=> date( (string) config_load('date_format_session'),$_SESSION['lastActivity'] ),
			'last_activity_int'	=> (int) $_SESSION['lastActivity'],
			'module'						=> (string) $this->module,
			'ip_address'				=> (string)$vars['IP_ADDRESS'],
			'fingerprint'				=> $fingerprint
		);		

		$DB->query("
			INSERT INTO sessions
			". $DB_old->sql_build_array('INSERT', $sql_ary) ."
		");
		if (session_status() === PHP_SESSION_NONE) {
			session_start();
		}
		$_SESSION['fingerprint'] =  $fingerprint;
		session_write_close();
		
		return true;
	}
	/**
	 * Checks if a session really exists 
	 * @return True when session found 
	 */
	function CheckSessionTable(){
		global $DB;
		
		// Override Session Login ONLY FOR TESTING
		if( $this->testing ){
			return true;
		}
		//
		$sql = $DB->query("
			SELECT session_id
			FROM ".TBL_PREFIX."sessions
			WHERE session_id='".session_id()."'
		");
		$row = $sql->fetch_assoc();

		if( !$row['session_id'] ){
			Session::Logout();
			return false;
		}
		return true;
	}
	/**
	 * Updates a session on the database 
	 * @return True when table is updated 
	 */
	function UpdateSessionTable(){
		global $DB,$DB_old,$vars;

		//Really update session? do not update if we are running a job module (eg notifications)
		if( in_array($this->module, app_get_job_modules()) ){
			return true;
		}
		
		$sql = array(
			'user_id'					=> (int) $_SESSION['userId'],
			'last_activity'			=> date( (string) config_load('date_format_session'),$_SESSION['lastActivity'] ),
			'last_activity_int'	=> (int) $_SESSION['lastActivity'],
			'module'						=> (string) $this->module,
			'ip_address'				=> (string)$vars['IP_ADDRESS']
		);		
		
		$DB->query("
			UPDATE ".TBL_PREFIX."sessions
			SET ". $DB_old->sql_build_array('UPDATE', $sql) ."
			WHERE session_id='".session_id()."'
		");		
		
		#Update last user activity	
		$offset = (3600 * (string) config_load('date_gmt'));
		$sql = array(
			'last_activity'	=> time()+$offset,
		);				
		$DB->query("
			UPDATE users
			SET ". $DB_old->sql_build_array('UPDATE', $sql) ."
			WHERE user_id='".(int)$_SESSION['userId']."'
		");				
		
		return true;
	}
	/**
	 * Destroy a session on the database 
	 * @return True when table is updated 
	 */
	function DestroySessionTable(){
		global $DB,$DB_SECURE;
		
		$DB->query("
			DELETE FROM ".TBL_PREFIX."sessions
			WHERE session_id='".session_id()."'
		");		
		return true;
	}
	/**
	 * Destroy all idle sessions 
	 * @return True when table is updated 
	 */
	function PurgeSessionTable(){
		global $DB;
		
		$idleTime = time() - (int) config_load('session_timeout')*60;
		
		$DB->query("
			DELETE FROM ".TBL_PREFIX."sessions
			WHERE last_activity_int<".$idleTime."
		");		
		return true;
	}
	/**
	 * Checks if have to terminate the session
	 * @return bool True if timeout
	 */
	private function TimeOut(){
		
		// If we do not have last activity, we assume is the firts attemp
		// so we let him in
		if( !$_SESSION['lastActivity'] ){
			return false;			
		}
		// Does the idle time greater than set up? go out!
		if ( telus_date_diff( $_SESSION['lastActivity'],time(),'minutes' ) > config_load('session_timeout') ){
			Session::Logout('timeout');
			return true;
		}
		return false;
	}
	/**
	 * Destroy a session handler
	 * @return bool True when session is destroyed
	 */
	public function Logout($_module='logout'){
		global $DB_SL,$DB_old;
		
		$this->valid = false;
		$this->module = 'login';

		if( $_SESSION['loginMethod']=='single_login') {
			$_back_to_single_login = true;
			$_site_id = $_SESSION['singleLogin_site_id'];
			$_session_id = $_SESSION['singleLogin_session_id'];
			$_last_activity_int = $_SESSION['lastActivity'] ?? 0;
		}
		else {
			$_back_to_single_login = false;
		}

		// If there is no session already do not show the logout message
		if( $_SESSION['lastActivity'] )
			$this->message = 'system_logout';

		// Destroy database session
		Session::DestroySessionTable();
		
		// Purge sessions, just double checking
		Session::PurgeSessionTable();
		
		if (session_status() === PHP_SESSION_NONE) {
			session_start();
		}
		// Destroy session handler (must be called before clearing $_SESSION)
		session_destroy();

		// If it's desired to kill the session, also delete the session cookie.
		// Note: This will destroy the session, and not just the session data!
		if (ini_get("session.use_cookies")) {
			$params = session_get_cookie_params();
			setcookie(session_name(), '', time() - 42000,
				$params["path"], $params["domain"],
				$params["secure"], $params["httponly"]
			);
		}
		if ($_back_to_single_login==true) {
			$single_login_url = (string) config_load('single_login_url');
			//update last activity timestamp on single login session table
			//$login_result = file_get_contents($single_login_url.'index.php?module=tools&do=update_session_activity&site_id='.$_site_id.'&session_id='.$_session_id.'&last_activity_int='.$_last_activity_int.'&module_name='.$_module);
			
			#look for the session ID in session table and update
			#last_activity, module, last_activity_int
			$_result = $DB_SL->query('SELECT s.* FROM (info_sites s) WHERE site_id='.$_site_id);
			$site_data = $_result->fetch_assoc();
			$module = $site_data['name'].'-'.$_module;

			$_sql_ary = array(
				'module'		=> $module,
				'last_activity_int'		=> $_last_activity_int,
				'last_activity'			=> date( (string) config_load('date_format_session'),$_last_activity_int ),
			);
			
			$DB_SL->query("
				UPDATE sessions
				SET ". $DB_old->sql_build_array('UPDATE', $_sql_ary) ."
				WHERE session_id = '" . $_session_id. "'
			");

			//return back to single login 
			html_send_header($single_login_url.'index.php?module=index&site_id='.$_site_id.'&message_code='.$_module);
			exit();
		}	
		
		return true;
	}
	/**
	 * Check if a form was already submitted
	 *
	 * @param mixed $valdiationKey Validation key to compare
	 * @return bool True if form already submitted
	 */
	static function CheckSubmit( $valdiationKey=false ){
		
		if (isset($_SESSION['formValKey']) && $valdiationKey ) {
	      // Is the form posted and do the keys match
	      if( $valdiationKey == $_SESSION['formValKey'] ){
	        return false;
	      }
	    }
	    return true;
	}
}
?>