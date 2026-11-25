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
	private function GetModule(){
		global $DB;
		
		$result = $DB->sql_query("
			SELECT module_id,name,class
			FROM ".DB_TBL_MODULES."
			WHERE name='".trim($this->module)."'
		");
		
		if( !$DB->sql_get_num_rows($result) ){
			trigger_error("The specified module does not exists. Please contact the system administrator.", E_USER_ERROR);
		}else{
			$row = $DB->sql_fetch();
		}		
		// Check if class REALLY exists
		if( !class_exists( $row['class'] ) ){
			trigger_error("The specified module file or class does not exists. Please contact the system administrator.", E_USER_ERROR);
		}
		$this->class = $row['class'];
		return true;
	}
	/**
	 * Check if there is already a session
	 */
	function CheckSession(){
		global $TelusApp;
		
		// Override Session Login ONLY FOR TESTING
		if( $this->testing ){
			$_SESSION['S_INIT_TIME'] = time();
			$_SESSION['S_LAST_ACTIVITY'] = time();
			$_SESSION['U_USER_ID'] = 1;#Admin user
			$_SESSION['U_GROUP_ID'] = 1;#Admin Group
			$_SESSION['U_FULL_NAME'] = 'Test User';	
		}		
		// We have a strat time for the session? if not, we sho the login module
		if( !isset($_SESSION['S_INIT_TIME']) || !isset($_SESSION['U_USER_ID']) ){
			$this->module = 'login';
			return false;
		}else{			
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
	function DestroySession( $sessionId ){
		global $DB;
		
		$DB->sql_query("
			DELETE FROM ".DB_TBL_SESSIONS."
			WHERE session_id='".$sessionId."'
				AND target='B'
		");
		
		if( $DB->sql_affected_rows() )
			return true;
		else
			return false;
	}
	/**
	 * Creates a session on the database
	 * @return True when table is created 
	 */
	function CreateSessionTable(){
		global $DB,$vars;
		
		// Delete form table just in case is duplicated
		$this->DestroySessionTable();
		
		$sql_ary = array(
			'session_id'				=> (string) session_id(),	
			'user_id'					=> (int) $_SESSION['U_USER_ID'],
			'last_activity'			=> date( config_load('date_format_session'),$_SESSION['S_LAST_ACTIVITY'] ),
			'last_activity_int'	=> (int) $_SESSION['S_LAST_ACTIVITY'],
			'module'						=> (string) $this->module,
			'ip_address'				=> (string)$vars['IP_ADDRESS'],
			'target'						=> (string)'B'
		);		
		
		$DB->sql_query("
			INSERT INTO ".DB_TBL_SESSIONS."
			". $DB->sql_build_array('INSERT', $sql_ary) ."
		");
		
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
		$sql = $DB->sql_query("
			SELECT session_id
			FROM ".DB_TBL_SESSIONS."
			WHERE session_id='".session_id()."'
				AND target='B'
		");
		$row = $DB->sql_fetch( $sql );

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
		global $DB,$vars;		
		//Really update session? do not update if we are running a job module (eg notifications)
		if( function_exists(app_get_job_modules) ){
			if( in_array($this->module,app_get_job_modules()) ){
				return true;
			}
		}
		#	
		$sql = array(
			'user_id'					=> (int) $_SESSION['U_USER_ID'],
			'last_activity'			=> date_human_readable( $_SESSION['S_LAST_ACTIVITY'],'date_format_session' ),
			'last_activity_int'	=> (int) $_SESSION['S_LAST_ACTIVITY'],
			'module'						=> (string) $this->module,
			'ip_address'				=> (string)$vars['IP_ADDRESS'],
			'target'						=> (string)'B'
		);				
		$DB->sql_query("
			UPDATE ".DB_TBL_SESSIONS."
			SET ". $DB->sql_build_array('UPDATE', $sql) ."
			WHERE session_id='".session_id()."'
				AND target='B'
		");
		#Update las user activity			
		if( $this->module != 'login' ){
			$DB->sql_query("
				UPDATE ".DB_TBL_USERS."
				SET last_real_activity=last_activity
				WHERE user_id='".(int)$_SESSION['U_USER_ID']."'			
			");
		}
		#
		$DB->sql_query("
			UPDATE ".DB_TBL_USERS."
			SET last_activity=".time()."
			WHERE user_id='".(int)$_SESSION['U_USER_ID']."'			
		");		
		return true;
	}
	/**
	 * Destroy a session on the database 
	 * @return True when table is updated 
	 */
	function DestroySessionTable(){
		global $DB;
		
		$DB->sql_query("
			DELETE FROM ".DB_TBL_SESSIONS."
			WHERE session_id='".session_id()."'
				AND target='B'
		");		
		return true;
	}
	/**
	 * Destroy all idle sessions 
	 * @return True when table is updated 
	 */
	function PurgeSessionTable(){
		global $DB;
		
		$idleTime = time() - config_load('session_timeout')*60;
		
		$DB->sql_query("
			DELETE FROM ".DB_TBL_SESSIONS."
			WHERE last_activity_int<".$idleTime."
				AND target='B'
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