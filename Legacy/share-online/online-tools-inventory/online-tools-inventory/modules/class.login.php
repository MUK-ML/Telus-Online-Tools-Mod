<?php
/**
* @version $Id: class.login.php 65 2017-06-15 20:30:11Z x119808 $
* @package Inventory V2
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
		global $DB_SL_SECURE,$DB_old,$Session,$hiddens,$vars,$message;
		$_login_method = $_SESSION['U_LOGIN_METHOD'];
		
		#Hiddens for template
		$hiddens = array(
			'module'=> 'index',
			'do' 		=> 'login',
			'ajax' 	=> true,
			'redirect_module' 	=> (string)http_get_var('redirect_module')
		);
		
		// Validation
		try {

			$postData = [
				'site_id' => $_SESSION['U_SINGLE_LOGIN_SITE_ID'],
				'session_id' => $_SESSION['U_SINGLE_LOGIN_SESSION'],
				'last_activity_int' => $_SESSION['S_LAST_ACTIVITY'],
			];
		
			$validationRules = [
				[
					'id' => 'site_id',
					'rules' => ['numeric']
				],
				[
					'id' => 'session_id',
					'rules' => ['alphanumeric']
				],
				[
					'id' => 'last_activity_int', 
					'rules' => ['numeric']
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($postData, $validationRules);
		
			if (!$isValid) {
				http_response_code(400);
				echo json_encode([
					'status' => 'error',
					'message' => 'Validation failed',
					'errors' => $validator->getErrors()
				]);
				exit;
			}
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode([
				'status' => 'error',
				'message' => 'Internal server error'
			]);
			exit;
		}		
		
		#Set message
		$message = $Session->GetMessage();
		
		#is this single login? if so, redirect back to single login page
		if ($_login_method =="single_login") {
			$_site_id = $_SESSION['U_SINGLE_LOGIN_SITE_ID'];
			$_session_id = $_SESSION['U_SINGLE_LOGIN_SESSION'];
			$_last_activity_int = $_SESSION['S_LAST_ACTIVITY'];
			$_module = 'logout';
			
			$single_login_url = config_load('single_login_url');
			//update last activity timestamp on single login session table
			// $login_result = file_get_contents($single_login_url.'index.php?module=tools&do=update_session_activity&site_id='.$_site_id.'&session_id='.$_session_id.'&last_activity_int='.$_last_activity_int.'&module_name='.$_module);
			
			#look for the session ID in session table and update
			#last_activity, module, last_activity_int
			$sqlSELECT = "
				SELECT s.* 
				FROM info_sites s 
				WHERE site_id = ?";

			$sqlParams = [
				(int)$_site_id
			];
			$sqlParamsType = "i";

			$result = $DB_SL_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$site_data = $result->findOne();
			$module = $site_data['name'].'-'.$_module;

			$_sql_ary = array(
				'module'		=> $module,
				'last_activity_int'		=> $_last_activity_int,
				'last_activity'			=> date( config_load('date_format_session'),$_last_activity_int ),
			);

			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "sessions", $_sql_ary);

			// Adding the WHERE clause
			$build_update_result['query'] .= " WHERE session_id = ?";
			$build_update_result['queryParams'][] = $_session_id;
			$build_update_result['queryParamsType'] .= "s";

			$DB_SL_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);
			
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
				
				//ensure ADMIN cookie also delete if exist
				setcookie('INVENTORY_ADMIN', '', time() - 42000,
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
			$single_login_url = config_load('single_login_url');
			//redirect back to single login
			html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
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
		global $DB_SECURE,$DB_SL_SECURE,$Session,$vars;
		
		#check if we have phpsessid and access_token, if not, then redirect user back to single login
		if (!isset($_COOKIE['PHPSESSID']) OR !isset($_GET['access_token']) ) {
			#nothing found, return user back to single login with error message
			#redirect back to single login

			header('Location: '.$single_login_url.'index.php?module=index&message_code=session_not_found');
			return false;
		}

		try {
			$postData = [
				'session_id' => $_COOKIE['PHPSESSID']
			];
		
			$validationRules = [
				[
					'id' => 'session_id',
					'rules' => ['alphanumeric']
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($postData, $validationRules);
		
			if (!$isValid) {
				http_response_code(400);
				echo json_encode([
					'status' => 'error',
					'message' => 'Validation failed',
					'errors' => $validator->getErrors()
				]);
				exit;
			}
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode([
				'status' => 'error',
				'message' => 'Internal server error'
			]);
			exit;
		}


		
		$single_login_url = config_load('single_login_url');
		$site_passcode = config_load('single_login_passcode');
		
		#use PHPSESSID to look for access_token info from single login session table
		$_phpsessionid = $_COOKIE['PHPSESSID'];
		$_access_token = $_GET['access_token'];		
		
		#find matching active phpsessionID from SL db
		$sql = "
			SELECT access_tokens, user_id
			FROM sessions
			WHERE session_id = ?";

		$sqlParams = [
			$_phpsessionid
		];
		$sqlParamsType = "s";

		$result = $DB_SL_SECURE->query($sql, $sqlParams, $sqlParamsType);
		
		#do we have any matching return?
		if ($result->getAffectedRows() > 0) {
			$row = $result->findOne();
			
			#check if access key is still active (1 minutes)
			$_access_token_arr = json_decode($row['access_tokens'],true);
			$_site_id = $_access_token_arr['site_id'];
			$_passcode = $_access_token_arr['passcode'];
			$_sl_user_id=$row['user_id'];
			
			#destroy the access token since we've already used it once.
			$sql = "
				UPDATE sessions 
				SET access_tokens = ? 
				WHERE session_id = ?";

			$sqlParams = [
				'',
				$_phpsessionid
			];
			$sqlParamsType = "ss";

			$DB_SL_SECURE->query($sql, $sqlParams, $sqlParamsType);
			
			if (( $_access_token_arr['time_created']+ (1*60) ) > time() AND $_access_token==$_access_token_arr['access_token'] AND $site_passcode==$_passcode) {
				#token still active and matching.  We can fetch for the account id from Single Login user_reference table
				$sql2 = "
					SELECT link_id
					FROM users_references
					WHERE user_id = ? AND related_id = ?";

				$sqlParams = [
					(int)$_sl_user_id,
					(int)$_site_id
				];
				$sqlParamsType = "ii";

				$result = $DB_SL_SECURE->query($sql2, $sqlParams, $sqlParamsType);

				if ($result->getAffectedRows() > 0) {
					$row2 = $result->findOne();
					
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
		$sql = "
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

		$sqlParams = [
			(int)$_user_id
		];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
		$row = $result->findOne();

		if (!($row['user_id'])) {
			#redirect back to single login
			html_send_header($single_login_url.'index.php?module=index&site_id='.$_site_id.'&message_code=not_found');
			return false;
		} else {			
			#Second validation: Is the user enabled?
			if (!$row['enabled']) {
				#redirect back to single login
				html_send_header($single_login_url.'index.php?module=index&site_id='.$_site_id.'&message_code=disabled');
				return false;
			}			
		}
		#If login ok, create a session handler				
		
		#Assign session variables
		$Session->AssignVars(array(
			'S_INIT_TIME' => time(),
			'U_USER_ID' 	=> (int)$row['user_id'],
			'U_FULL_NAME' => $row['firstname']." ".$row['lastname'],
			'U_LOGIN_METHOD'			=> 'single_login',
			'U_SINGLE_LOGIN_SESSION'	=> $_phpsessionid,
			'U_SINGLE_LOGIN_SITE_ID'	=> $_site_id,
		));
		
		#Create session on database
		$Session->CreateSessionTable();
		#Audit
		system_set_audit($this->lang['system_audit_login_done']);
		html_send_header('index.php?module=inventory&do=main');
	}
}
?>