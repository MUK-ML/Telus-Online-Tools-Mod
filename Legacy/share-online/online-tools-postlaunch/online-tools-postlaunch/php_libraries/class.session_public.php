<?php
/**
* @version $Id$
* @package Global
* @subpackage	Authentication
* @author	Alexander Guevara
* Session handling class
*
* This file contains methods for session handling 
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Class definition
*/
Class Session_Public{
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
	 * Enables | Disables module checking
	 * @var bool 
	 */
	public $check_modules = false;
	/**
	 * Default module
	 * @var string
	 */
	public $default_module = 'login';
	/**
	 * 
	 * @return bool
	 */	
	public function __construct( $check_modules=true,$default_module='login' ){
		global $vars;
		#
		$this->check_modules = $check_modules;
		$this->default_module = $default_module;
		# Is the module set?
		$vars['module'] = empty($vars['module'])?'index':$vars['module'];
		$this->module = empty($vars['module'])?'index':$vars['module'];
		#Load dictionaries to use
		$this->lang = file_load_dictionary( array() );
		#if do is set to logout we destroy the session no matter what!
		if( isset( $vars['do'] ) && strtolower( $vars['do'] )==='logout' ){
			if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
				return false;
			}

			$csrfToken = isset($vars['csrf_token']) ? $vars['csrf_token'] : '';
			if (!isset($_SESSION['csrf_token']) || !is_string($csrfToken) || $csrfToken === '') {
				return false;
			}

			if (function_exists('hash_equals')) {
				if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
					return false;
				}
			} elseif ($_SESSION['csrf_token'] !== $csrfToken) {
				return false;
			}

			$this->Logout();
			return false;
		}		
		#If we have a session message we assign it!
		if( $_SESSION['S_LAST_MESSAGE'] ){
			$this->message = $_SESSION['S_LAST_MESSAGE'];
			unset($_SESSION['S_LAST_MESSAGE']);
		}		
		#Search on database if module exists
		if( $check_modules ){
			$this->CheckSession();
			$this->GetModule();
		}else{
			$this->class = $this->module;
			$this->valid = true;
			$this->session_id = session_id();
		}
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
	 * Assigns session variables to the application
	 * @param array Keys and values for every assigned var
	 * @return void
	 */
	function AssignMessage( $message,$type='S_LAST_MESSAGE' ){
		$_SESSION[$type] = null;
		$_SESSION[$type] = empty($message)?'No message defined':$message;
		return true;
	}
	/**
	 * Assigns session variables to the application
	 * @param array Keys and values for every assigned var
	 * @return void
	 */
	function SetMessage( $message,$type='S_LAST_MESSAGE' ){
		$_SESSION[$type] = null;
		$_SESSION[$type] = empty($message)?'No message defined':$message;
		return true;
	}
	/**
	 * Retrieves the session message
	 * @return string Message
	 */
	function GetMessage(){
		//$message = ( !empty( $this->message )?$this->message:$_SESSION['S_LAST_MESSAGE'] );		
		$message = ( !empty( $_SESSION['S_LAST_MESSAGE'] )?$_SESSION['S_LAST_MESSAGE']:$this->message );		
		return $message;
	}
	/**
	 * Clears session message
	 * @return string Message
	 */
	function ClearMessage(){
		$_SESSION['S_LAST_MESSAGE'] = null;
		return true;
	}
	/**
	 * Get the requested module. If not exists a system message os thrown
	 * @return bool True if module found
	 */
	private function GetModule(){
		global $DB_SECURE;
		$result = $DB_SECURE->query("
			SELECT module_id,name,class
			FROM ".DB_TBL_MODULES_PUBLIC."
			WHERE name = ?
		", [trim($this->module)], 's');
		if( !$result->getAffectedRows() ){
			trigger_error("The specified module does not exist. Please contact the system administrator.", E_USER_ERROR);
		}else{
			$row = $result->findOne();
		}		
		
		// Check if class REALLY exists
		if( !class_exists( $row['class'] ) ){
			trigger_error("The specified module file or class does not exist. Please contact the system administrator.", E_USER_ERROR);
		}
		$this->class = $row['class'];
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
		global $TelusApp,$DB_SECURE;
		
		// generate fingerprint
		$fingerprint = $this->generateFingerprint();

		// Override Session Login ONLY FOR TESTING
		if( $this->testing ){
			$_SESSION['S_INIT_TIME'] = time();
			$_SESSION['S_LAST_ACTIVITY'] = time();
			$_SESSION['U_USER_ID'] = 1;#Admin user
			$_SESSION['U_FULL_NAME'] = 'Global User';	
		}		
		# We have a strat time for the session? if not, we show the login module
		if( !isset($_SESSION['S_INIT_TIME']) || !isset($_SESSION['U_USER_ID']) ){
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
				if ( date_time_diff( $_session_data['last_activity_int'],time(),'minutes' ) > config_load('session_timeout') ){
					$this->module = $this->default_module;	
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
						
						#Assign session variables						
						$this->AssignVars(array(
							'S_INIT_TIME' => time(),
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
						$this->module = $this->default_module;	
						return false;
						exit();
					}
				}
			}else {	
				$this->module = $this->default_module;			
				return false;
				exit();
			}
		}else{			
			# Make validations for created session
			$this->valid = true;
			$this->user = array(
				'U_USER_ID' 	=> (int)$_SESSION['U_USER_ID'],
				'U_FULL_NAME' => $_SESSION['U_FULL_NAME'],
				'S_INIT_TIME' => $_SESSION['S_INIT_TIME'],
				'S_ID' => session_id()
			);
			# Check session time
			if ( $this->TimeOut() ){
				$this->module = $this->default_module;
				$this->message = string_get_word('system_session_timeout');
				return false;
				exit();
			}
			// Set some session variables
			$_SESSION['S_LAST_ACTIVITY'] = time();

			# Do we really have a sesion? maybe the session table handler is no present
			$this->CheckSessionTable(); 
			
			# Update session table (database) for admin use only
			$this->UpdateSessionTable();
			
			# Update session table (database) for admin use only
			$this->PurgeSessionTable();
		}		
		return true;
	}
	/**
	 * Destroy a specific session on the database 
	 * @return True when record is deleted 
	 */
	function DestroySession( $sessionId ){
		global $DB_SECURE;

		$result = $DB_SECURE->query(
			"DELETE FROM " . DB_TBL_SESSIONS . " WHERE session_id = ? AND target = 'F'",
			[(string)$sessionId],
			"s"
		);

		return ($result->getAffectedRows() > 0);
	}
	/**
	 * Creates a session on the database
	 * @return True when table is created 
	 */
	function CreateSessionTable(){
		global $DB_SECURE,$DB_old,$vars;
		
		// Delete form table just in case is duplicated
		$this->DestroySessionTable();
		
		//regenerate new session id on every login
		session_regenerate_id(true);
		
		$fingerprint = $this->generateFingerprint();

		$sql_ary = array(
			'phpsessid'					=> (string) $_SESSION['U_SINGLE_LOGIN_SESSION'],
			'session_id'				=> (string) session_id(),	
			'user_id'					=> (string) $_SESSION['U_USER_ID'],
			'last_activity'			=> date( config_load('date_format_session'),$_SESSION['S_LAST_ACTIVITY'] ),
			'last_activity_int'	=> (int) $_SESSION['S_LAST_ACTIVITY'],
			'module'						=> (string) $this->module,
			'ip_address'				=> (string)$vars['IP_ADDRESS'],
			'target'						=> (string)'F',
			'fingerprint'				=> $fingerprint
		);		
		
		$insertQuery = $DB_old->sql_build_array_secure('INSERT', DB_TBL_SESSIONS, $sql_ary);
		$DB_SECURE->query(
			$insertQuery['query'],
			$insertQuery['queryParams'],
			$insertQuery['queryParamsType']
		);
		
		$_SESSION['fingerprint'] =  $fingerprint;

		return true;
	}
	/**
	 * Checks if a session really exists 
	 * @return True when session found 
	 */
	function CheckSessionTable(){
		global $DB_SECURE;
		
		// Override Session Login ONLY FOR TESTING
		if( $this->testing ){
			return true;
		}

		$phpSessionId = isset($_COOKIE['PHPSESSID']) ? (string)$_COOKIE['PHPSESSID'] : '';
		$sqlSELECT = "
			SELECT session_id
			FROM " . DB_TBL_SESSIONS . "
			WHERE session_id = ? AND phpsessid = ?
				AND target='F'
		";
		$result = $DB_SECURE->query($sqlSELECT, [session_id(), $phpSessionId], "ss");
		$row = $result->findOne();

		if( !$row['session_id'] ){
			$this->Logout();
			return false;
		}
		return true;
	}
	/**
	 * Updates a session on the database 
	 * @return True when table is updated 
	 */
	function UpdateSessionTable(){
		global $DB_SECURE,$DB_old,$vars;		
		//Really update session? do not update if we are running a job module (eg notifications)
		if( function_exists('app_get_job_modules') ){
			if( in_array($this->module,app_get_job_modules()) ){
				return true;
			}
		}

		$fingerprint = $this->generateFingerprint();
		#	
		$sql = array(
			'user_id'					=> (string) $_SESSION['U_USER_ID'],
			'last_activity'			=> date_human_readable( $_SESSION['S_LAST_ACTIVITY'],'date_format_session' ),
			'last_activity_int'	=> (int) $_SESSION['S_LAST_ACTIVITY'],
			'module'						=> (string) $this->module,
			'ip_address'				=> (string)$vars['IP_ADDRESS'],
			'target'						=> (string)'F',
			'fingerprint'				=> $fingerprint
		);				
		$sessionUpdate = $DB_old->sql_build_array_secure('UPDATE', DB_TBL_SESSIONS, $sql);
		$DB_SECURE->query(
			$sessionUpdate['query'] . ' WHERE session_id = ?',
			array_merge($sessionUpdate['queryParams'], array(session_id())),
			$sessionUpdate['queryParamsType'] . 's'
		);
		#Update las user activity	
		$sql = array(
			'last_activity'	=> time()
		);				
		$userUpdate = $DB_old->sql_build_array_secure('UPDATE', DB_TBL_USERS, $sql);
		$DB_SECURE->query(
			$userUpdate['query'] . ' WHERE user_id = ?',
			array_merge($userUpdate['queryParams'], array((int)$_SESSION['U_USER_ID'])),
			$userUpdate['queryParamsType'] . 'i'
		);	
		
		$_SESSION['fingerprint'] = $fingerprint;
		
		return true;
	}
	/**
	 * Destroy a session on the database 
	 * @return True when table is updated 
	 */
	function DestroySessionTable(){
		global $DB_SECURE;
		$sessionIds = [session_id()];
		$queryParamsType = "s";

		$placeholder = rtrim(str_repeat('?,', count($sessionIds)), ',');
		$query = "
			DELETE FROM sessions
			WHERE session_id IN ($placeholder)
			AND target = 'F'
		";

		$DB_SECURE->query($query, $sessionIds, $queryParamsType);		
		return true;
	}
	/**
	 * Destroy all idle sessions 
	 * @return True when table is updated 
	 */
	function PurgeSessionTable(){
		global $DB_SECURE;
		
		$idleTime = time() - (int)config_load('session_timeout')*60;
		
		$DB_SECURE->query(
			'DELETE FROM '.DB_TBL_SESSIONS.' WHERE last_activity_int < ? AND target = \'F\'',
			array($idleTime),
			'i'
		);		
		return true;
	}
	/**
	 * Checks if have to terminate the session
	 * @return bool True if timeout
	 */
	private function TimeOut(){		
		// If we do not have last activity, we assume is the firts attemp
		// so we let him in
		if( !$_SESSION['S_LAST_ACTIVITY'] ){
			return false;			
		}
		// Does the idle time greater than set up? go out!
		if ( date_time_diff( $_SESSION['S_LAST_ACTIVITY'],time(),'minutes' ) > config_load('session_timeout') ){
			$this->Logout();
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
		$this->module = $this->class = 'login';
		
		// If there is no session already do not show the logout message
		if( $_SESSION['S_LAST_ACTIVITY'] )
			$this->message = string_get_word('system_message_logout');

		// Destroy database session
		$this->DestroySessionTable();
		
		// Purge sessions, just double checking
		$this->PurgeSessionTable();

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
		if (isset($_SESSION['S_FORM_KEY']) && $valdiationKey ) {
			// Is the form posted and do the keys match
			if( $valdiationKey == $_SESSION['S_FORM_KEY'] ){
				return false;
			}
	  }
	  return true;
	}
}
?>