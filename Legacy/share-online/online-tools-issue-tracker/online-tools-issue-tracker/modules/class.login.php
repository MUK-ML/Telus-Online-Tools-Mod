<?php
/**
* $Id: class.login.php 236 2014-11-10 21:12:39Z x119808 $
* Login module class
*
* This file contains methods for login module
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		IssuesTracker
* @subpackage	Modules
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Class definition
* @package		IssuesTracker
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
		
		if ($vars['do']=='single_login') {
			$this->action = 'single_login';
		}

		// Load user preferences
		$preferences = app_get_users_preferences($_SESSION['userId']);		
		// Load dictionaries to use
		$this->lang = file_load_dictionary(array('login'),$preferences['language']);
		// Get the action to execute
		switch( $this->action ){
			case('single_login'):
				$this->SingleLogin();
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
		
		$single_login_url = config_load('single_login_url');
		html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
		system_garbage_collection();
		return true;
	}
	/**
	 * Login user via single login
	 * 
	 * Note: Account disabling is done with users table trigger (trg_users_disable_account)
	 * @return string Message containing error or succes for login page
	 */
	private function SingleLogin(){
		global $DB_SECURE,$DB_SL_SECURE,$Session,$vars;

		$return = array(
			'status' 	=> true,
			'message' => '',
			'force' => false
		);
		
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
		$sql_query = "
			SELECT access_tokens, user_id
			FROM sessions
			WHERE session_id = ?";

		$sqlParams = [$_phpsessionid];
		$sqlParamsType = "s";

		$result = $DB_SL_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		
		#do we have any matching return?
		if ($result->getAffectedRows() > 0) {
			$row = $result->findOne();
			
			#check if access key is still active (1 minutes)
			$_access_token_arr = json_decode($row['access_tokens'],true);
			$_site_id = $_access_token_arr['site_id'];
			$_passcode = $_access_token_arr['passcode'];
			$_sl_user_id=$row['user_id'];
			
			#destroy the access token since we've already used it once.
			$sql_query = "
				UPDATE sessions 
				SET access_tokens = ? 
				WHERE session_id = ?";

			$sqlParams = ['', $_phpsessionid];
			$sqlParamsType = "ss";

			$DB_SL_SECURE->query($sql_query, $sqlParams, $sqlParamsType);

			if (( $_access_token_arr['time_created']+ (1*60) ) > time() AND $_access_token==$_access_token_arr['access_token'] AND $site_passcode==$_passcode) {
				#token still active and matching.  We can fetch for the account id from Single Login user_reference table
				$sql_query = "
					SELECT link_id
					FROM users_references
					WHERE user_id = ? 
					AND related_id = ?";

				$sqlParams = [
					(int)$_sl_user_id,
					(int)$_site_id
				];
				$sqlParamsType = "ii";

				$result = $DB_SL_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
				$row2 = $result->findOne();

				if ($result->getAffectedRows() > 0) {
					#we got the user_id for this tool. Let's process the login
					$_user_id = $row2['link_id'];
				} else {
					#linked account not found, redirect user back to single login with error message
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
		
		// If valid post data we do login stuff
		if ( $return['status'] ){
			$sql_query = "
				SELECT u.user_id, u.enabled, u.firstname, u.lastname, g.group_id, g.name as groupname
				FROM " . TBL_PREFIX . "users AS u
				JOIN " . TBL_PREFIX . "groups AS g USING(group_id)
				WHERE u.user_id = ?";

			$sqlParams = [(int)$_user_id];
			$sqlParamsType = "i";

			$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			$row = $result->findOne();

			if(!($row['user_id'])){
				#redirect back to single login
				html_send_header($single_login_url.'index.php?module=index&site_id='.$_site_id.'&message_code=not_found');
				return false;				
			}else{				
				// Second validation: Is the user enabled?
				if( !$row['enabled'] ){
					#redirect back to single login
					html_send_header($single_login_url.'index.php?module=index&site_id='.$_site_id.'&message_code=disabled');
					return false;
				}
			}
		}		
		// If login ok, create a session handler	
		
		#login method
		if($_GET['session_id']!='') {
			$login_method = 'single_login';
		}
		else {
			$login_method = 'default';
		}
		
		// Assign session variables
		$Session->AssignVars(array(
			'initTime' 					=> time(),
			'userId' 					=> $row['user_id'],
			'fullName' 					=> $row['firstname']." ".$row['lastname'],
			'groupId' 					=> $row['group_id'],
			'groupName' 				=> $row['groupname'],
			'loginMethod'				=> 'single_login',
			'singleLogin_session_id'	=> $_phpsessionid,
			'singleLogin_site_id'		=> $_site_id,
		));
		
		// User has predefined filter?
		$filters = app_users_filters( $row['user_id'] );
		if( $filters[(int)http_get_cookie('initfilter')]['query_string'] )
			$return['filter_query_string'] = '&project='.$vars['project'].'&filterId='.(int)http_get_cookie('initfilter').$filters[(int)http_get_cookie('initfilter')]['query_string'];
		else
			$return['filter_query_string'] = '&project='.$vars['project'];
		// Create session on database
		$Session->CreateSessionTable();			
		// Audit
		app_audit($this->lang['system_audit_login_done']);					
		
		unset($row);
		system_garbage_collection();				

		//redirect to main page
		html_send_header('index.php?module=index'.$return['filter_query_string']);
		exit();

	}
}
?>