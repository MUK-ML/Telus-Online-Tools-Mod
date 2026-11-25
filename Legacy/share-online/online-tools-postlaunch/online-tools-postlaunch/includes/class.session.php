<?php
/**
* $Id: class.session.php 22 2011-11-22 19:54:03Z x124246 $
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
	 * @return bool
	 */	
	public function __construct(){
		global $vars;
		
		// Is the module set?
		$this->module = empty($vars['module'])?'login':$vars['module'];		
		
		// if action is set to logout we destroy the session no matter what!
		if( isset($vars['action']) && strtolower($vars['action'])==='logout' ){
			if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
				$vars['action'] = '';
				return false;
			}

			$csrfToken = isset($vars['csrf_token']) ? $vars['csrf_token'] : '';
			if (!validate_csrf_token($csrfToken)) {
				$vars['action'] = '';
			} else {
			Session::Logout();
			return false;
			}
		}		
		//If we have a session message we assign it!
		if( $_SESSION['lastMessage'] ){
			$this->message = $_SESSION['lastMessage'];
			unset($_SESSION['lastMessage']); 
		}
		// 
		Session::CheckSession();
		return true;
	}
	/**
	 * Assigns session variables to the application
	 * @param array Keys and values for every assigned var
	 * @return void
	 */
	function AssignVars( $arr=array()){
		foreach ( $arr as $key=>$val ){
			$_SESSION[$key] = $val;	
		}
		return true;
	}
	/**
	 * Generate fingerprint for verification
	 */
	function generateFingerprint() {
		return hash('sha256', json_encode([
			'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
		]));
	}
	/**
	 * Check if there is already a session
	 */
	function CheckSession(){	
		global $DB_SECURE;
		// Override Session Login ONLY FOR TESTING
		if( $this->testing ){
			$_SESSION['init_time'] = time();
			$_SESSION['user_id'] = 1;#Admin user
			$_SESSION['last_activity'] = time();
		}		
		$fingerprint = $this->generateFingerprint();
		
		// We have a start time for the session? if not, we show the login module
		if( !isset($_SESSION['init_time']) || !isset($_SESSION['user_id']) ){
			//if we lost the $_SESSION from the server.  Let's try to verify client side session id, ip address, and fingerprint
			$_client_ip = $vars['IP_ADDRESS'] ?? $_SERVER['REMOTE_ADDR'];
			$_client_session_id = session_id();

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
				if ( app_date_diff( $_session_data['last_activity_int'],time(),'minutes' ) > config_load('session_timeout') ){
					$this->module = 'login';	
					return false;
					exit();
				}
				else {
					
					//recreate the session with new PHPsession
					$_user_id = $_session_data['user_id'];
					#find user account by user_id
					$sqlSELECT = "
						SELECT user_id, group_id, firstname, lastname, email 
						FROM " . DB_TBL_USERS . " 
						WHERE user_id = ?
					";
					
					$result = $DB_SECURE->query($sqlSELECT, [$_user_id], "i");
					$row = $result->findOne();
					
					//if we found a valid user account, we continue creating new PHP session
					if (isset($row['user_id']) AND $row['user_id'] > 0) {
						$now = time();
						
						#Assign session variables						
						$this->AssignVars(array(
							'init_time' => $now,
							'last_activity' => $now,
							'user_id' => (int)$row['user_id'],
							'group_id' => (int)$row['group_id'],
							'full_name' => $row['firstname']." ".$row['lastname'],
							'S_INIT_TIME' => $now,
							'S_LAST_ACTIVITY' => $now,
							'U_USER_ID' 	=> (int)$row['user_id'],
							'U_GROUP_ID' 	=> (int)$row['group_id'],
							'U_FULL_NAME' => $row['firstname']." ".$row['lastname'],
							'U_LOGIN_METHOD'			=> 'single_login',
							'U_SINGLE_LOGIN_SESSION'	=> $_COOKIE['PHPSESSID'],
							'U_SINGLE_LOGIN_SITE_ID'	=> config_load('single_login_site_id'),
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
				return false;
			}
		}else{			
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
			// Set some session variables
			$_SESSION['last_activity'] = time();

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
	 * @return True when record is deleted 
	 */
	function DestroySession($sessionId) {
    global $DB_SECURE;
    
    $sqlDELETE = "
        DELETE FROM " . TBL_PREFIX . "sessions
        WHERE session_id = ?
    ";
    
    $result = $DB_SECURE->query($sqlDELETE, [$sessionId], "s");
    
    return $result->getAffectedRows() > 0;
}
	/**
	 * Creates a session on the database
	 * @return True when table is created 
	 */
	function CreateSessionTable() {
    global $DB_SECURE, $dbId_old, $vars;
    
    # Delete from table just in case it is duplicated
    $this->DestroySessionTable();

	//regenerate new session id on every login
	session_regenerate_id(true);
	$fingerprint = $this->generateFingerprint();
	
    $sql_ary = array(
			'phpsessid'				=> (string) $_SESSION['U_SINGLE_LOGIN_SESSION'],
			'session_id'            => (string)session_id(),
			'user_id'               => (string)$_SESSION['user_id'],
			'last_activity'         => date(config_load('date_format_session'), $_SESSION['last_activity']),
			'last_activity_int'     => (int)$_SESSION['last_activity'],
			'module'                => (string)$this->module,
			'ip_address'            => (string)$vars['IP_ADDRESS'],
			'fingerprint'				=> $fingerprint
    );

    $build_insert_result = $dbId_old->sql_build_array_secure("INSERT", "sessions", $sql_ary);
    
    $result = $DB_SECURE->query(
			$build_insert_result['query'],
			$build_insert_result['queryParams'],
			$build_insert_result['queryParamsType']
    );
	
	$_SESSION['fingerprint'] =  $fingerprint;

    return true;
	}
	/**
	 * Checks if a session really exists 
	 * @return True when session found 
	 */
	function CheckSessionTable() {
    global $DB_SECURE;
    
    // Override Session Login ONLY FOR TESTING
    if ($this->testing) {
        return true;
    }
    
    $sqlSELECT = "
			SELECT session_id 
			FROM sessions 
			WHERE session_id = ? AND phpsessid = ?
    ";

	$singleLoginSessionId = isset($_SESSION['U_SINGLE_LOGIN_SESSION']) ? (string)$_SESSION['U_SINGLE_LOGIN_SESSION'] : '';
	if ($singleLoginSessionId === '' && isset($_COOKIE['PHPSESSID'])) {
		$singleLoginSessionId = (string)$_COOKIE['PHPSESSID'];
	}

	$result = $DB_SECURE->query($sqlSELECT, [session_id(), $singleLoginSessionId], "ss");
    $row = $result->findOne();

    if (!$row['session_id']) {
			Session::Logout();
			return false;
    }
    
    return true;
	}
	/**
	 * Updates a session on the database 
	 * @return True when table is updated 
	 */
	function UpdateSessionTable() {
    global $DB_SECURE, $dbId_old, $vars;
    
    $sql = array(
			'user_id'          => (string)$_SESSION['user_id'],
			'last_activity'     => date(config_load('date_format_session'), $_SESSION['last_activity']),
			'last_activity_int' => (int)$_SESSION['last_activity'],
			'module'            => (string)$this->module,
			'ip_address'        => (string)$vars['IP_ADDRESS']
    );
    
    $build_update_result = $dbId_old->sql_build_array_secure("UPDATE", "sessions", $sql);
    
    // Adding the WHERE clause
    $build_update_result['query'] .= " WHERE session_id = ?";
    $build_update_result['queryParams'][] = session_id();
    $build_update_result['queryParamsType'] .= "s";
    
    $result = $DB_SECURE->query(
			$build_update_result['query'],
			$build_update_result['queryParams'],
			$build_update_result['queryParamsType']
    );
    
    return true;
	}
	/**
	 * Destroy a session on the database 
	 * @return True when table is updated 
	 */
	function DestroySessionTable() {
		global $DB_SECURE;
		
		$sqlDELETE = "
			DELETE FROM sessions
			WHERE session_id = ?
		";
		
		$result = $DB_SECURE->query($sqlDELETE, [session_id()], "s");
		
		return true;
	}

	/**
	* Destroy all idle sessions 
	* @return True when table is updated 
	*/
	function PurgeSessionTable() {
		global $DB_SECURE;
		
		$idleTime = time() - config_load('session_timeout') * 60;
		
		$sqlDELETE = "
			DELETE FROM " . TBL_PREFIX . "sessions
			WHERE last_activity_int < ?
		";
		
		$result = $DB_SECURE->query($sqlDELETE, [(int)$idleTime], "i");
		
		return true;
	}
	/**
	 * Checks if have to terminate the session
	 * @return bool True if timeout
	 */
	private function TimeOut(){
		// If we do not have last activity, we assume is the firts attemp
		// so we let him in
		if( !$_SESSION['last_activity'] ){
			return false;			
		}
		// Does the idle time greater than set up? go out!
		if ( app_date_diff( $_SESSION['last_activity'],time(),'minutes' ) > config_load('session_timeout') ){
			Session::Logout();
			return true;
		}
		return false;
	}
	/**
	 * Destroy a session handler
	 * @return bool True when session is destroyed
	 */
	public function Logout(){
		
		$this->valid = false;
		$this->module = 'login';
		
		// If there is no session already do not show the logout message
		if( $_SESSION['last_activity'] )
			$this->message = 'system_logout';

		// Destroy database session
		Session::DestroySessionTable();
		
		// Purge sessions, just double checking
		Session::PurgeSessionTable();

		// Clear session data and cookie before destroying the session handler
		$_SESSION = array();
		if (ini_get('session.use_cookies')) {
			http_secure_setcookie(session_name(), '', time() - 42000);
		}

		// Destroy session handler
		session_destroy();
		
		return true;
	}
	/**
	 * Check if a form was already submitted
	 * 
	 * @param mixed Validation key to compare
	 * @return bool True if form already submitted
	 */
	function CheckSubmit( $valdiationKey=false ){
		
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