<?php
/**
* @version $Id$
* @package Global
* @subpackage	Authentication
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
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
	static function AssignMessage( $message,$type='S_LAST_MESSAGE' ){
		$_SESSION[$type] = empty($message)?'No message defined':$message;
		return true;
	}
	/**
	 * Assigns session variables to the application
	 * @param array Keys and values for every assigned var
	 * @return void
	 */
	function SetMessage( $message,$type='S_LAST_MESSAGE' ){
		$_SESSION[$type] = empty($message)?'No message defined':$message;
		return true;
	}
	/**
	 * Retrieves the session message
	 * @return string Message
	 */
	function GetMessage(){
		$message = ( !empty( $this->message )?$this->message:$_SESSION['S_LAST_MESSAGE'] );		
		//$message = $_SESSION['S_LAST_MESSAGE'];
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
	private function GetModule() {
    global $DB_SECURE;
    
    $sql_query = "
			SELECT module_id, name, class
			FROM " . DB_TBL_MODULES . "
			WHERE name = ?";
    
    $sqlParams = [trim($this->module)];
    $sqlParamsType = "s";
    
    $result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
    
    if ($result->getAffectedRows() == 0) {
			trigger_error("The specified module does not exist. Please contact the system administrator.", E_USER_ERROR);
    } else {
			$row = $result->findOne();
    }
    
    // Check if class REALLY exists
    if (!class_exists($row['class'])) {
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

		// Override Session Login ONLY FOR TESTING
		if( $this->testing ){
			$_SESSION['S_INIT_TIME'] = time();
			$_SESSION['S_LAST_ACTIVITY'] = time();
			$_SESSION['U_USER_ID'] = 1;#Admin user
			$_SESSION['U_GROUP_ID'] = 1;#Admin Group
			$_SESSION['U_FULL_NAME'] = 'Test User';	
		}		
		// The database-backed PHP session is the authoritative session state.
		if( !isset($_SESSION['S_INIT_TIME']) || !isset($_SESSION['U_USER_ID']) ){
			$this->module = 'login';
			return false;
		}
		
		//if we got to this point, continue with the check session and update all variables
		{			
			// Make validations for created session
			$this->valid = true;
			$this->user = array(
				'U_USER_ID' 	=> (int)$_SESSION['U_USER_ID'],
				'U_GROUP_ID' 	=> (int)$_SESSION['U_GROUP_ID'],
				'U_FULL_NAME' => $_SESSION['U_FULL_NAME'],
				'S_INIT_TIME' => $_SESSION['S_INIT_TIME'],
				'S_ID' => session_id()
			);
			// Check session time
			if ( $this->TimeOut() ){
				$this->module = 'login';
				$this->message = string_get_word('system_session_timeout');
				return false;
			}
			// Set some session variables
			$_SESSION['S_LAST_ACTIVITY'] = time();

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
    
    $sql_query = "
			DELETE FROM " . DB_TBL_SESSIONS . "
			WHERE session_id = ?
			AND target = 'B'";
    
    $sqlParams = [$sessionId];
    $sqlParamsType = "s";
    
    $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
    
    if ($DB_SECURE->getAffectedRows() > 0) {
			return true;
    } else {
			return false;
    }
	}
	/**
	 * Creates a session on the database
	 * @return True when table is created 
	 */
	function CreateSessionTable() {
    global $DB_SECURE, $DB_old, $vars;
    
    // Delete form table just in case is duplicated
    $this->DestroySessionTable();
    
    //regenerate new session id on every login, delete old session to avoid orphan rows
    session_regenerate_id(true);
    
		$fingerprint = $this->generateFingerprint();

    $sql_ary = array(
			'phpsessid'			=> (string) $_COOKIE['PHPSESSID'],
			'session_id'        => (string)session_id(),    
			'user_id'          => (string)$_SESSION['U_USER_ID'],
			'last_activity'     => date(config_load('date_format_session'), $_SESSION['S_LAST_ACTIVITY']),
			'last_activity_int' => (int)$_SESSION['S_LAST_ACTIVITY'],
			'module'            => (string)$this->module,
			'ip_address'        => (string)$vars['IP_ADDRESS'],
			'target'            => (string)'B',
			'fingerprint'				=> $fingerprint
    );
    
    $build_insert_result = $DB_old->sql_build_array_secure("INSERT", DB_TBL_SESSIONS, $sql_ary);
    
    $DB_SECURE->query(
			$build_insert_result['query'],
			$build_insert_result['queryParams'],
			$build_insert_result['queryParamsType']
    );
    
		$_SESSION['fingerprint_admin'] =  $fingerprint;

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
    
    $fingerprint = $this->generateFingerprint();
    $sql_query = "
			SELECT session_id
			FROM " . DB_TBL_SESSIONS . "
			WHERE session_id = ?
			AND target = 'B'
			AND fingerprint = ?";

	$sqlParams = [session_id(), $fingerprint];
	$sqlParamsType = "ss";
    
    $result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
    $row = $result->findOne();

    if (empty($row['session_id'])) {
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
    global $DB_SECURE, $DB_old, $vars;
    
    //Really update session? do not update if we are running a job module (eg notifications)
    if (function_exists('app_get_job_modules')) {
			if (in_array($this->module, app_get_job_modules())) {
				return true;
			}
    }

    #    
    $sql = array(
			'user_id'          => (string)$_SESSION['U_USER_ID'],
			'last_activity'     => date_human_readable($_SESSION['S_LAST_ACTIVITY'], 'date_format_session'),
			'last_activity_int' => (int)$_SESSION['S_LAST_ACTIVITY'],
			'module'            => (string)substr($this->module, 0, 15),
			'ip_address'        => (string)$vars['IP_ADDRESS'],
			'target'            => (string)'B'
    );

    // First Update Sessions Query
    $build_update_result = $DB_old->sql_build_array_secure("UPDATE", DB_TBL_SESSIONS, $sql);
    
    // Adding the WHERE clause
    $build_update_result['query'] .= " WHERE session_id = ? AND target = 'B'";
    $build_update_result['queryParams'][] = session_id();
    $build_update_result['queryParamsType'] .= "s";
    
    $DB_SECURE->query(
			$build_update_result['query'],
			$build_update_result['queryParams'],
			$build_update_result['queryParamsType']
    );

    #Update last user activity            
    if ($this->module != 'login') {
			$sql_query = "
				UPDATE " . DB_TBL_USERS . "
				SET last_real_activity = last_activity
				WHERE user_id = ?";
					
			$sqlParams = [(int)$_SESSION['U_USER_ID']];
			$sqlParamsType = "i";
			
			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
    }

    #Update current activity time
    $sql_query = "
			UPDATE " . DB_TBL_USERS . "
			SET last_activity = ?
			WHERE user_id = ?";
        
    $sqlParams = [
			time(),
			(int)$_SESSION['U_USER_ID']
    ];
    $sqlParamsType = "ii";
    
    $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
    
    return true;
	}

	/**
	 * Destroy a session on the database 
	 * @return True when table is updated 
	 */
	function DestroySessionTable() {
    global $DB_SECURE;
		$sessionIds = [session_id()];
		$queryParamsType = "s";

		$placeholder = rtrim(str_repeat('?,', count($sessionIds)), ',');
		$query = "
			DELETE FROM sessions
			WHERE session_id IN ($placeholder)
			AND target = 'B'
		";

		$DB_SECURE->query($query, $sessionIds, $queryParamsType);	
		
		return true;
	}

	/**
	 * Destroy all idle sessions 
	 * @return True when table is updated 
	 */
	function PurgeSessionTable() {
    global $DB_SECURE;
    
    $idleTime = time() - config_load('session_timeout') * 60;
    
    $sql_query = "
			DELETE FROM " . DB_TBL_SESSIONS . "
			WHERE last_activity_int < ?
			AND target = 'B'";
    
    $sqlParams = [(int)$idleTime];
    $sqlParamsType = "i";
    
    $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
    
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
		$this->module = $this->class = 'login';
		
		// If there is no session already do not show the logout message
		if( $_SESSION['S_LAST_ACTIVITY'] )
			$this->message = string_get_word('system_message_logout');

		// Destroy database session
		Session::DestroySessionTable();
		
		// Purge sessions, just double checking
		Session::PurgeSessionTable();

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