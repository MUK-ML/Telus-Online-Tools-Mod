<?php
/**
* @version $Id: class.users.php 2012-11-22 11:07 
* @package AppName
* @subpackage	Modules
* Index module class
*
* This file contains methods for users module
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
class Tools{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1=>'',
	);
	/**
	*
	*/
	var $_f_default = 1;
	/**
	*
	*/
	var $_f_order = SQL_ASC;
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $preferences;		
				
		// Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		// Load dictionaries to use
		$this->lang = file_load_dictionary( array('index'),$preferences['language'] );
		// Get the action to execute
		switch( $this->action ){
			case('login_validation'):
				$this->LoginValidation();
			break;	
			case('update_session_activity'):
				$this->UpdateSessionActivity();
			break;	
			case('check_account'):
				$this->Check_Account();
			break;
			case('unlink_account'):
				$this->Unlink_Account();
			break;
		}
	}
	
	/**
	 * try to login to the tool
	 * check passcode, check session id
	 * @return bool
	 */
	private function LoginValidation(){
		
		#global variables declared for users form template
		global $message,$Session,$vars,$DB_SECURE;
		$vars = $_GET;
		$validation_result = 0;
		#try to pass secret code and session ID to the Tool and login there

		#check if passcode/site_id is correct, check if session_id exist in sessions table
		$site_data = app_sites_data($vars['site_id']);

		if ($site_data['passcode'] == $vars['passcode']) {
			$session_status = app_session_data($vars['session_id']);

			if ($session_status) {
				$validation_result = 1;

				// Minimize exposure window: remove token payload right after successful validation.
				$DB_SECURE->query(
					"UPDATE sessions SET access_tokens = ? WHERE session_id = ?",
					['', (string)$vars['session_id']],
					"ss"
				);
			}
		}

		echo $validation_result;
		return;
		exit();
	}
	/**
	 * update session activity
	 * param: site_id,module
	 * @return bool
	 */
	private function UpdateSessionActivity(){
		
		#global variables declared for users form template
		global $vars;
		$vars = $_GET;
		
		#look for the session ID in session table and update
		#last_activity, module, last_activity_int
		$site_data = app_sites_data($vars['site_id']);
		$module = $site_data['name'].'-'.$vars['module_name'];
		$session_id = $vars['session_id'];
		$last_activity_int = $vars['last_activity_int'];
		
		$update_result = app_update_session_data( $session_id,$module,$last_activity_int );
		
		return '123';
		exit();
	}
	/*
	* Function Check_Account()
	* check link user account to the destination site user_id via direct db check
	* @param none
	* @Return none
	*/	
	private function Check_Account(){
		include __DIR__ . '/../php_libraries/database/database.php';
		global $Session,$targetdb_config;

		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
			http_response_code(405);
			header('Allow: POST');
			echo 'Method Not Allowed';
			return false;
		}
		if (!validate_csrf_token($_POST['token'] ?? '')) {
			http_response_code(403);
			echo 'Forbidden';
			return false;
		}

		//-------------------------------------------
		//	Get selected user and preferences values
		//-------------------------------------------
		$vars = $_POST;
		$siteId = filter_var($vars['site_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$site_data = $siteId === false ? false : app_sites_data($siteId);
		if (!$site_data || (int)$site_data['enabled'] !== 1 || empty($site_data['db_name']) || !isset($targetdb_config[$site_data['db_name']])) {
			$Session->AssignMessage('Invalid tool selection.');
			html_send_header(http_get_link('index', ['do' => 'main']));
			return false;
		}
		
		$ssoLoginUserEmail = (string)($_SESSION['SSO_USER_EMAIL'] ?? '');
		$username = $vars['username'] ?? '';
		$secretword = $vars['secretword'] ?? null;
		if ((!is_string($username) && !is_numeric($username)) || !is_string($secretword) || $secretword === '') {
			$Session->AssignMessage('Either username or password is incorrect.  Please try again or contact the administrator.');
			html_send_header(http_get_link('index', ['do' => 'main']));
			return false;
		}
		
		// Get the correct database configuration based on the value of $site_data['db_name']
		$db_config_array = $targetdb_config[$site_data['db_name']];

		// Connect to the database using the correct configuration
		$DB_target = new Database($db_config_array['DB_HOST'], $db_config_array['DB_USERNAME'], $db_config_array['DB_PASSWORD'], $site_data['db_name'], $db_config_array['DB_PORT']);  

		#try to get user account on target site db		
		$_user_found = true;
		if($ssoLoginUserEmail) {
			#get user by email
			$query = "
				SELECT *
				FROM users
				WHERE email = ?
			";
			$params = [$ssoLoginUserEmail];
			$paramTypes = "s";	
		} else {
			#get user by username
			$query = "
				SELECT *
				FROM users
				WHERE username = ?
			";
			$params = [(string)$username];
			$paramTypes = "s";						
		}
		$_result = $DB_target->query($query, $params, $paramTypes);

		$_user_data = $_result->findOne();
		if (!$_user_data) {
			$_result_msg = 'Either username or password is incorrect.  Please try again or contact the administrator.';
		} else {
			if (filter_var($_user_data['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
				$Session->AssignMessage('Unable to verify the selected account. Please try again.');
				html_send_header(http_get_link('index', ['do' => 'main']));
				return false;
			}
			#does password match?
			if (isset($_user_data['secretword'])) {
				if ($_user_data['secretword'] !== $secretword) {
					$_user_found = false;
				}
			}	
			else {
				if ($_user_data['password'] !== $secretword) {
					$_user_found = false;
				}
			}			
			
			#is account enabled?
			if ($_user_found) {
				if (isset($_user_data['enabled'])) {
					if ($_user_data['enabled']!=1) {
						$_user_found=false;
					}
				}
				else {
					if ($_user_data['account_status']!=1) {
						$_user_found=false;
					}
				}
			}
			
			if (!$_user_found) {
				$_result_msg = 'Your account is currently disabled.  Please contact administrator.';
			}
			else {
				$existingReferences = app_users_references_data((int)$Session->user['U_USER_ID']);
				$existingReferences = is_array($existingReferences) ? $existingReferences : [];
				$existingLink = $existingReferences['SITE'][(int)$siteId] ?? null;
				if (is_array($existingLink) && (int)$existingLink['link_id'] !== (int)$_user_data['user_id']) {
					$_result_msg = 'An account is already linked to this tool. Unlink it before selecting another account.';
				} elseif (!is_array($existingLink)) {
					link_site_account((int)$Session->user['U_USER_ID'], (int)$siteId, (int)$_user_data['user_id']);
					$_result_msg = sprintf(string_get_word('Your account has been successfully linked to your <b>%s</b> account.'), $site_data['name']);
				} else {
					$_result_msg = sprintf(string_get_word('Your account is already linked to your <b>%s</b> account.'), $site_data['name']);
				}
			}
		}	

		#Return info
		$Session->AssignMessage( $_result_msg );
		html_send_header(http_get_link('index', ['do' => 'main']));
		return true;
	}
	/*
	* Function Unlink_Account()
	* unlink user account to the destination site
	* @param none
	* @Return none
	*/	
	private function Unlink_Account(){
		global $DB_SECURE,$Session;
		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
			http_response_code(405);
			header('Allow: POST');
			echo 'Method Not Allowed';
			return false;
		}
		if (!validate_csrf_token($_POST['token'] ?? '')) {
			http_response_code(403);
			echo 'Forbidden';
			return false;
		}
	
		//-------------------------------------------
		//	Get selected user and preferences values
		//-------------------------------------------
		$vars = $_POST;
		$siteId = filter_var($vars['site_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$site = $siteId === false ? false : app_sites_data($siteId);
		$references = app_users_references_data((int)$Session->user['U_USER_ID']);
		if (!$site || !isset($references['SITE'][$siteId])) {
			http_response_code(400);
			$Session->AssignMessage('Invalid account link.');
			html_send_header(http_get_link('index', ['do' => 'main']));
			return false;
		}

		//-------------------------------
		//  Remove user's references to this site
		//-------------------------------			
		$query = "
			DELETE FROM users_references 
			WHERE user_id = ? 
			AND related_id = ?
		";

		$params = [
			(int)$Session->user['U_USER_ID'],
			(int)$siteId
		];
		$paramTypes = "ii";

		$DB_SECURE->query($query, $params, $paramTypes);
		
		$_message = sprintf(
			string_get_word('Account has been unlinked from <b>%s</b>.'),
			htmlspecialchars((string)$site['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
		);
		$_audit_message = string_get_word('Unlink account.');
		system_set_audit($_audit_message, ['user_id' => (int)$Session->user['U_USER_ID'], 'site_id' => (int)$siteId]);
		
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return(true, $_message);
		}else{
			$Session->AssignMessage( $_message );
			html_send_header(http_get_link('index', ['do' => 'main']));
			return true;
		}
		return true;
	}
}
?>