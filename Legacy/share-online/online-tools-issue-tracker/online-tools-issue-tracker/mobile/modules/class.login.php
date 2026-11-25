<?php
/**
* $Id: class.login.php 198 2013-01-16 14:48:37Z x119808 $
* Login module class for mobile
*
* This file contains methods for login module
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @version 1.0
* @package IssuesTracker
* @subpackage	Modules
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Class definition
* @package IssuesTracker
* @subpackage	Modules
*/
class Login extends Data{
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $vars;		
		// Set class vars
		$this->module = $vars['module']; 
		$this->action = $vars['action'];
		// Load user preferences
		$preferences = app_get_users_preferences($_SESSION['userId']);		
		// Load dictionaries to use
		$this->lang = file_load_dictionary(array('login'),$preferences['language']);
		// Get the action to execute
		switch( $this->action ){
			case('login'):
				$this->DoLogin();
			break;
			default:
				$this->ShowLogin();
			break;
		}
	}
	/**
	 * Show the login page
	 * @return bool
	 */
	private function ShowLogin(){
		global $DB,$Session,$vars;
		/*init external info to replace*/
		$htmlInfo = array(
			'login.box.projects' => html_select_options( $projects,http_get_cookie('initproject') ),
			'login.input.username' => http_get_cookie('username'),
			'admin.email'	=> config_load('admin_email'),
		);	
		// Set the window title
		$Session->title = $this->lang['login_window_main_title'];
		// parse the file
		$this->HTML  = html_format( file_load_html( 'login' ),$this->lang,$htmlInfo );
		return true;
	}
	/**
	 * Validates username and password and creates session variables
	 * 
	 * Note: Account disabling is done with users table trigger (trg_users_disable_account)
	 * @return string Message containing error or succes for login page
	 */
	private function DoLogin(){
		global $DB,$Session,$vars;
		$return = array(
			'status' 	=> true,
			'message' => '',
			'force' => false
		);
		// validate HTTP post data
		if ( !$this->Validate( array(
			array('username','s',login_error_username),
			array('password','s',login_error_password),
		) ) ){
			$return['message'] = $this->errorMessage;
		}
		// If valid post data we do login stuff
		if ( $return['status'] ){
			$sql = $DB->sql_query("
				SELECT u.user_id,u.enabled,u.last_password_change,u.firstname,u.lastname,u.username,g.group_id,g.name as groupname
				FROM ".TBL_PREFIX."users AS u
					JOIN groups as g USING(group_id)
				WHERE u.username='".trim($vars['username'])."'
			");			
			$row = $DB->sql_fetch($sql);
			if(!($row['user_id'])){
				$return = array(
					'status' 	=> false,
					'message' => $this->lang['login_error_username_doesnt_exists'],
					'force' => false
				);				
			}else{				
				// Second validation: Is the user enabled?
				if( !$row['enabled'] ){
					$return = array(
						'status' 	=> false,
						'message' => $this->lang['login_error_username_disabled'],
						'force' => false
					);
				}
			}
		}		
		// If login ok, create a session handler
		if ( $return['status'] ){
			// Set attempts to 0
			$update = $DB->sql_query("UPDATE ".TBL_PREFIX."users SET attempts=0 WHERE user_id=".$row['user_id']);			
			// Assign session variables
			$Session->AssignVars(array(
				'initTime' 	=> time(),
				'userId' 		=> $row['user_id'],
				'fullName' 	=> $row['firstname']." ".$row['lastname'],
				'groupId' 	=> $row['group_id'],
				'groupName' => $row['groupname'],
			));
			// setting cookies destroy all cookies to recreate
			$cookieName = config_load('cookie_name');
			http_handle_cookies(
				array(
					'username' => $row['username'],
				),'rebuild'
			);
			// User has predefined filter?
			$filters = app_users_filters( $row['user_id'] );
			if( $filters[(int)http_get_cookie('initfilter')]['query_string'] )
				$return['filter_query_string'] = '&filterId='.(int)http_get_cookie('initfilter').$filters[(int)http_get_cookie('initfilter')]['query_string'];
			else
				$return['filter_query_string'] = '';
			// Create session on database
			$Session->CreateSessionTable();			
			// Audit
			app_audit($this->lang['system_audit_login_done']);					
		}
		unset($row);		
		if ( $return['status'] ){
			html_send_header('index.php?module=index&action=_main');
		}else{
			self::ShowLogin();				
			return false;
		}
	}
}
?>