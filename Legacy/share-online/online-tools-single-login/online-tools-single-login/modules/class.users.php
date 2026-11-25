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
class Users{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1=>'firstname',
		2=>'lastname',
		3=>'group_name',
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
		/**
		* The user has access to this page?
		*/
		if( $preferences['admin_access'] != 1 AND $preferences['group_preferences']['admin_access'] != 1)
		{
			trigger_error( string_get_word( 'Sorry, you have reach a page that does not exist.'), E_USER_ERROR );
		}		
		// Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		// Load dictionaries to use
		$this->lang = file_load_dictionary( array('index'),$preferences['language'] );
		// Get the action to execute
		switch( $this->action ){
			case( _Q_ACT_DEL ):
				$this->Delete();
			break;
			case('form'):
				$this->Form();
			break;
			case('unlink_all'):
			case('link_all'):
			case('unlink_tool'):
			case('link_tool'):
				$this->HandleLinkAction();
			break;
			case('save'):
				$this->Save();
			break;
			case('unlock'):
				$this->Unlock();
			break;
			case('get_username'):
				$this->getUsername();
			break;
			case('check_username'):
				$this->checkUsername();
			break;		
			case('user_sessions'):
				$this->UserSessions();
			break;
			default:
				$this->Main();
			break;
		}
	}
	/**
	 * Show the main page
	 * @return bool
	 */
	private function Main(){
		global $Session,$hiddens,$pagination,$message,$preferences;
		global $data_users,$data_users_groups,$data_sites;
		
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'users',
			_Q_VAR_ACTION		=> ''
		);
		$_filter_control = ((string)http_get_var('filter') === 'true') ? true : false;

		/**
		* Get / Set defaults
		* We try to get all the defaults here, filtering etc from the database. 
		* If a filter has been set manually, it will be taken as top priority
		* Set filter_control to TRUE as we want to filter out the data
		*/
		if( (int)$preferences['users_filters']['group'] > 0 && !$_filter_control ){
			$_filter_control = true;
			http_set_var( 'filter-group', (int)$preferences['users_filters']['group'] );
		}
		$_sql_where = '';
		
		$whereClause = [];
		$queryParams = [];
		$queryParamsType = "";

		#More filtering.. did we set any filter?
		if( $_filter_control ){
			if( (int)http_get_var('filter-group') > 0 ) {
				$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'g.group_id = ' . (int)http_get_var('filter-group');
				
				$whereClause[] = "g.group_id = ?";
				$queryParams[] = (int)http_get_var('filter-group');
				$queryParamsType .= "i";
			}
		}
		#Do we have a search term?
		$_search_query = trim( http_get_var( _Q_VAR_SEARCHBOX ) );
		if( $_search_query != '' ){
			$_search_query_set = '[[:<:]]'.str_replace(' ',"[[:>:]]|[[:<:]]",$_search_query).'[[:>:]]';
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . "firstname REGEXP '". $_search_query_set ."' OR lastname REGEXP '". $_search_query_set ."' OR g.name='". $_search_query ."'";
			
			$whereClause[] = ((!empty($whereClause))? " AND " : "") . "firstname LIKE ? OR lastname LIKE ? OR g.name = ?";
			$queryParams[] = "%{$_search_query}%";
			$queryParams[] = "%{$_search_query}%";
			$queryParams[] = "%{$_search_query}%";
			$queryParamsType .= "sss";

			if(strcmp(strtolower($_search_query),'inactive') == 0) {
				$whereClause[] = "OR enabled = ?";
				$queryParams[] = 0;
				$queryParams .= "i";
			}
			
			if(strcmp(strtolower($_search_query),'active') == 0) {
				$whereClause[] = "OR enabled = ?";
				$queryParams[] = 1;
				$queryParams .= "i";
			}

			$_sql_where .= ((strcmp(strtolower($_search_query),'inactive')==0)?'OR enabled=0':'')." ".((strcmp(strtolower($_search_query),'active')==0)?'OR enabled=1':'');
		}
		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns[ $this->_f_default ], $this->_f_columns, http_get_var( _Q_VAR_ORDER ), $this->_f_order );
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
	
		$where_clause = [
			"query" => implode("",$whereClause),
			"queryParams" => $queryParams,
			"queryParamsType" => $queryParamsType
		];

		$_total_users = app_users_data( -1, $where_clause );

		$data_users = ( (int)$_total_users > 0 ) ? app_users_data( null,$where_clause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) : null;	
		
		#get sites data
		$data_sites = app_sites_data(null);

		#Set pagination environment
		$_http_query = array(
			_Q_VAR_ORDER => http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX => urlencode( http_get_var(_Q_VAR_SEARCHBOX) ),
			#Filters
			'filter' => http_get_var('filter'),
			'filter-group' => (int)http_get_var('filter-group')
		);
		$pagination = html_pagination( 
			(int)$_sql_offset,
			(int)$_sql_limit,
			(int)$_total_users,
			(string)http_get_link( 'users', $_http_query )
		);		
		/**
		*	Get all groups for per groups (to filter out)
		*/
		$_fields = 'g.name , g.group_id';
		$_sql_sort = 'g.name';
		$_sql_limit = 0;
		$_sql_offset = 0;
		$data_users_groups = app_users_data( null,'','',$_sql_sort,0,0, 0, $_fields, 'group_id' );
		create_csrf_token();
				
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		# Extra tasks.. we save all user preferences based on filters, etc.
		if( $_filter_control )
		{
			$_pref = array(
				'group' => (int)http_get_var('filter-group')
			);
			app_save_user_preferences( 'users_filters', $_pref );
		}
		# Load module template
		template_load( 'users',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the user form
	 * @return bool
	 */
	private function Form(){
		
		#global variables declared for users form template
		global $message,$Session;
		global $data_users, $data_modules, $data_sites,$data_user_references;
		global $dropdown;

		# For users form template
		$dropdown['yes_no'] = app_yes_no_option();
		$dropdown['data_groups'] = app_groups_data( null,'','','name');
		$data_users = app_users_data(http_get_var('id'));
		if (!$data_users) {
			$Session->AssignMessage("User not found.");
			html_send_header( http_get_link('users', array('do' => _Q_ACT_MAIN)) );
			return true;
		}
		$data_users['preferences'] = json_decode($data_users['preferences'],true);
		$data_sites = app_sites_data(null);
		$data_user_references = app_users_references_data((int)$data_users['user_id']);
		$data_user_references = is_array($data_user_references) ? $data_user_references : [];
		$data_user_references['SITE'] = $data_user_references['SITE'] ?? [];
		foreach($data_user_references['SITE'] as $_site_key => $_site_data) {
			$_site_user_account = find_site_account_by_user_id($_site_key, $_site_data['link_id']);
			if ($_site_user_account !== false) {
				$data_user_references['SITE'][$_site_key]['firstname'] = $_site_user_account['firstname'];
				$data_user_references['SITE'][$_site_key]['lastname'] = $_site_user_account['lastname'];
				$data_user_references['SITE'][$_site_key]['email'] = $_site_user_account['email'];
			}
		}
		
		#generate new CSRF token
		create_csrf_token();

		# Set message
		$message = $Session->GetMessage();
		
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'users.form' );
		system_garbage_collection();
		return true;		
	}

	private function HandleLinkAction(){
		global $Session;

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

		$userId = filter_var($_POST[_Q_VAR_ID] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$userData = $userId === false ? false : app_users_data($userId);
		if (!$userData) {
			$Session->AssignMessage('Invalid user.');
			html_send_header(http_get_link('users', ['do' => _Q_ACT_MAIN]));
			return false;
		}

		$sites = app_sites_data(null);
		$sites = is_array($sites) ? $sites : [];
		$siteId = null;
		if (in_array($this->action, ['link_tool', 'unlink_tool'], true)) {
			$siteId = filter_var($_POST['site_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			if ($siteId === false || !isset($sites[$siteId]) || ($this->action === 'link_tool' && (int)$sites[$siteId]['enabled'] !== 1)) {
				$Session->AssignMessage('Invalid tool.');
				html_send_header(http_get_link('users', ['do' => 'form', 'id' => $userId]));
				return false;
			}
		}

		$references = app_users_references_data($userId);
		$references = is_array($references) ? $references : [];
		$references['SITE'] = $references['SITE'] ?? [];
		$message = 'Invalid account-link action.';
		switch ($this->action) {
			case 'unlink_all':
				unlink_site_account($userId, null);
				$message = 'All tools unlinked.';
				break;
			case 'unlink_tool':
				unlink_site_account($userId, $siteId);
				$message = 'Tool '.htmlspecialchars((string)$sites[$siteId]['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').' unlinked.';
				break;
			case 'link_tool':
				if (isset($references['SITE'][$siteId]['link_id'])) {
					$message = 'Tool is already linked.';
				} elseif (find_site_account($userId, $siteId, $userData['email'])) {
					$message = 'Tool '.htmlspecialchars((string)$sites[$siteId]['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').' linked.';
				} else {
					$message = 'No matching enabled account was found for this tool.';
				}
				break;
			case 'link_all':
				foreach ($sites as $currentSiteId => $site) {
					if ($site['enabled'] == 1 && !isset($references['SITE'][$currentSiteId]['link_id'])) {
						find_site_account($userId, $currentSiteId, $userData['email']);
					}
				}
				$message = 'All tools with matching email address are linked.';
				break;
		}

		$Session->AssignMessage($message);
		html_send_header(http_get_link('users', ['do' => 'form', 'id' => $userId]));
		return true;
	}
	
	private function Unlock(){
		global $DB_SECURE, $Session;

		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
			http_response_code(405);
			header('Allow: POST');
			echo 'Method Not Allowed';
			return false;
		}
		if (!validate_csrf_token($_POST['token'] ?? '')) {
			$Session->AssignMessage("Page token expired. Please try again.");
			html_send_header(http_get_link('users', ['do' => _Q_ACT_MAIN]));
			return true;
		}

		$_user_id = (int)($_POST[_Q_VAR_ID] ?? 0);
		if ($_user_id <= 0) {
			$Session->AssignMessage("Invalid user.");
			html_send_header(http_get_link('users', ['do' => _Q_ACT_MAIN]));
			return true;
		}

		$DB_SECURE->query(
			"UPDATE users SET locked_out_till = NULL, attempts = 0 WHERE user_id = ?",
			[$_user_id],
			'i'
		);

		$_data_user = app_users_data($_user_id);
		if (!$_data_user) {
			$Session->AssignMessage("User not found.");
			html_send_header(http_get_link('users', ['do' => _Q_ACT_MAIN]));
			return true;
		}

		system_set_audit('User Unlock', ['user_id' => $_user_id, 'username' => $_data_user['username']]);

		$Session->AssignMessage(sprintf(
			string_get_word('Account for <b>%s</b> has been unlocked.'),
			htmlspecialchars((string)$_data_user['fullname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
		));
		html_send_header(http_get_link('users', ['do' => 'form', 'id' => $_user_id]));
		return true;
	}

	/*
	* Function Save()
	* Saving the users form. Either a new user will be created or an existing user will be updated.
	* @param none
	* @Return none. users form will be saved.
	*/	
	private function Save(){
		global $DB_SECURE,$DB_old,$Session;

		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'] ?? '')) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('users',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}

		//-------------------------------------------
		//	Get selected user and preferences values
		//-------------------------------------------
		$vars = $_POST;
		$_user_id = $vars[_Q_VAR_ID];
		$_data_user = app_users_data( $_user_id );
		if (!$_data_user) {
			$Session->AssignMessage("User not found.");
			html_send_header( http_get_link('users', array('do' => _Q_ACT_MAIN)) );
			return true;
		}
		$_data_user['preferences'] = json_decode($_data_user['preferences'],true);
		$_data_user['preferences']['system_picture'] = $_data_user['preferences']['system_picture']==""?"":$_data_user['preferences']['system_picture'];
		$_data_user['preferences']['language'] = $_data_user['preferences']['language']==null?(int)config_load('site_language'):$_data_user['preferences']['language'];
		$_data_user['preferences']['results_per_page'] = $_data_user['preferences']['results_per_page']==null?config_load('default_record_limit'):$_data_user['preferences']['results_per_page'];
		
		//Sorting arrays		
		ksort($_data_user['preferences']);

		$validationError = false;
		$validationErrorMessage = [];

		// INPUT VALIDATION		
		if(!preg_match("/^[a-zA-Z0-9-' ]+$/", $vars['firstname'])) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid first name. Only alphabets, spaces, hyphens, and apostrophes are allowed.";
		}
		
		if(!preg_match("/^[a-zA-Z0-9-' ]+$/", $vars['lastname'])) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid last name. Only alphabets, spaces, hyphens, and apostrophes are allowed";
		}

		if($vars['role'] != null && !preg_match("/^[a-zA-Z0-9-' ]+$/", (string)$vars['role'])) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid role. Only alphabets and spaces are allowed.";
		}
		
		if(!filter_var((string)$vars['email'], FILTER_VALIDATE_EMAIL)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid email address.";
		}
		
		if($vars['phone'] != null && !preg_match('/^\d{10}$/', (string)$vars['phone'])) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid phone number. Must be exactly 10 digits.";
		}
		
		if(!in_array((int)$vars['enabled'], [0, 1], true)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid value for account enabled. Must be Yes/No.";
		}

		$_is_sso_email = (strtolower(substr(trim((string)$vars['email']), strrpos(trim((string)$vars['email']), '@') + 1)) === 'telus.com');
		if ((int)$_user_id == 0 && !$_is_sso_email) {
			// New non-SSO user: username is required and must be alphanumeric
			if (!preg_match("/^[a-zA-Z0-9]+$/", (string)$vars['username'])) {
				$validationError = true;
				$validationErrorMessage[] = "Invalid username. No spaces or special characters are allowed.";
			}
		} elseif ((int)$_user_id == 0 && $_is_sso_email && !empty($vars['username'])) {
			// New SSO user: validate only if username was provided
			if (!preg_match("/^[a-zA-Z0-9]+$/", (string)$vars['username'])) {
				$validationError = true;
				$validationErrorMessage[] = "Invalid username. No spaces or special characters are allowed.";
			}
		}
		// Existing users: username is not updated on save, skip validation

		$groupValue = $vars['group'] ?? '';
		$groupIdIsValid = is_string($groupValue) && ctype_digit($groupValue);
		$requestedGroupId = $groupIdIsValid ? (int)$groupValue : 0;
		$requestedGroup = false;
		if ($groupIdIsValid) {
			$requestedGroupResult = $DB_SECURE->query(
				"SELECT group_id, admin_access FROM ".DB_TBL_GROUPS." WHERE group_id = ? LIMIT 1",
				[$requestedGroupId],
				"i"
			);
			$requestedGroup = $requestedGroupResult->findOne();
		}
		if (!$groupIdIsValid || !$requestedGroup) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid user group selection.";
		}
		$adminAccessRaw = $vars['admin_access'] ?? null;
		$adminAccessValue = is_string($adminAccessRaw) ? $adminAccessRaw : '';
		if (!in_array($adminAccessValue, ['0', '1'], true)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid value for admin access. Must be Yes/No.";
		}

		$isSuperAdmin = (int)($_SESSION['U_GROUP_ID'] ?? 0) === 1;
		if (!$isSuperAdmin && $requestedGroup && in_array($adminAccessValue, ['0', '1'], true)) {
			$currentGroupId = (int)($_data_user['group_id'] ?? 0);
			$currentAdminAccess = (int)($_data_user['admin_access'] ?? 0);
			$currentGroupAdminAccess = (int)($_data_user['group_admin_access'] ?? 0);
			$requestedAdminAccess = (int)$adminAccessValue;
			$requestedGroupAdminAccess = (int)($requestedGroup['admin_access'] ?? 0);
			$changesPrivilegedGroup = $requestedGroupId !== $currentGroupId && (
				$currentGroupId === 1 || $requestedGroupId === 1 ||
				$currentGroupAdminAccess === 1 || $requestedGroupAdminAccess === 1
			);
			$grantsAdminAccess = ($currentAdminAccess !== 1 && $currentGroupAdminAccess !== 1) &&
				($requestedAdminAccess === 1 || $requestedGroupAdminAccess === 1);

			if ($requestedAdminAccess !== $currentAdminAccess || $changesPrivilegedGroup || $grantsAdminAccess) {
				$validationError = true;
				$validationErrorMessage[] = "Only super admins can change user admin access or privileged group assignments.";
			}
		}

		include_once('class.passwordValidator.php');
		if (!empty($vars['secretword'])) {
			$targetUsername = (int)$_user_id > 0 ? ($_data_user['username'] ?? '') : ($vars['username'] ?? '');
			$targetFullName = trim((string)($vars['firstname'] ?? '').' '.(string)($vars['lastname'] ?? ''));
			$Password = new PasswordValidator(
				$_user_id,
				$targetFullName,
				(string)$targetUsername,
				(string)($vars['email'] ?? '')
			);
			$result = $Password->validatePassword($vars['secretword']);
			if (!$result['policy_all_valid']) {
				$validationError = true;
				$validationErrorMessage[] = $Password->getErrorMessage();
			}
		}

		if($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . $error . "</li>";
			}, $validationErrorMessage);
			$Session->AssignMessage("<ol>" . implode("", $errorListHtml) ."</ol>");
			$queryParams = [
				"do" => "form"
			];
			if((int)$_user_id > 0){
				$queryParams['id'] = $_user_id;
			}
			html_send_header( http_get_link('users', $queryParams));
			return true;
		}

		//-------------------------------
		//  Prepare database array
		//-------------------------------
		$_sql_ary = array(
			'group_id'					=> (int)$vars['group'],
			'firstname'					=> (string)$vars['firstname'],
			'lastname'					=> (string)$vars['lastname'],
			'enabled'					=> (int)$vars['enabled'],
			'email'						=> (String)$vars['email'],
			'last_activity'				=> $_data_user['last_activity']==""?0:(int)$_data_user['last_activity'],
			'last_real_activity'		=> $_data_user['last_real_activity']==""?0:(int)$_data_user['last_real_activity'],
			'last_password_change'		=> $_data_user['last_password_change'],
			'preferences'				=> ($_user_id==0?'':json_encode($_data_user['preferences'])),	
			'phone'						=> (string)$vars['phone'],
			'admin_access'				=> (int)$vars['admin_access'],
			'role'						=> (string)$vars['role']
		);

		//Changing password for existing users and new users
		if ((string)$vars['secretword']!="") {
			$_sql_ary['secretword'] = app_password_hash($vars['secretword']);
			$_sql_ary['change_password'] = 1;
			$_sql_ary['attempts'] = 0;
			$_sql_ary['last_password_change']=time();
			$pass_chg = true;
		}				

		//-------------------------------
		//  Adding new user to database
		//-------------------------------			
		if ($_user_id == 0) {
			
			//Getting username for new user (SSO users may have no username)
			if ((string)$vars['username'] !== '') {
				$_sql_ary['username'] = (string)$vars['username'];
			}
			$_sql_ary['preferences']='{"system_picture":"","results_per_page":20,"language":"en"}';
			$build_insert_result = $DB_old->sql_build_array_secure('INSERT', 'users', $_sql_ary);
			
			#santitze preferences
			$_preferences_ary = json_decode($_sql_ary['preferences'],true);
			$_sanitized_val = sanitize_input($_preferences_ary);
			$build_insert_result['queryParams'][8] = json_encode($_sanitized_val);

			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);

			//Getting the user data (for the id) after inserting a new user
			if ((string)$vars['username'] !== '') {
				$_new_data = reset(app_users_data(null, ['query' => 'username = ?', 'queryParams' => [$_sql_ary['username']], 'queryParamsType' => 's']));
			} else {
				$_new_data = reset(app_users_data(null, ['query' => 'email = ?', 'queryParams' => [(string)$vars['email']], 'queryParamsType' => 's']));
			}

			$_message = sprintf(
				string_get_word('User <b>%s</b> has been added. <br/>User Name: %s'),
				htmlspecialchars((string)$_sql_ary['firstname'].' '.(string)$_sql_ary['lastname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
				htmlspecialchars((string)$vars['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
			);
			$_audit = $_sql_ary;			
			system_set_audit( string_get_word( 'New User Added' ), $_audit );	
		}
		//-------------------------------
		//	Updating existing user
		//-------------------------------
		else {
			
			//Updating users table
			$build_update_result = $DB_old->sql_build_array_secure('UPDATE', 'users', $_sql_ary);

			// Adding the WHERE clause
			$build_update_result['query'] .= " WHERE user_id = ?";
			$build_update_result['queryParams'][] = (int)$_user_id;
			$build_update_result['queryParamsType'] .= "i";

			$DB_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);

			//--------------------------------
			//  Printing the system message
			//--------------------------------
			if ($pass_chg) {
				$_message = sprintf(
					string_get_word('User <b>%s</b> has been updated. <br/>User Name: %s'),
					htmlspecialchars((string)$_data_user['fullname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
					htmlspecialchars((string)$vars['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
				);
			} else {
				$_message = sprintf(
					string_get_word('User <b>%s</b> has been updated.'),
					htmlspecialchars((string)$_data_user['fullname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
				);
			}
			$_audit = $_sql_ary;
			system_set_audit( string_get_word( 'User Update' ), $_audit );							
		}			

		#Unset
		unset( $_data_user );
		
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Main();
			else {
				if (is_array($_http_qry_str)) {
					$param_array = array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str);
				}
				else {
					$param_array = array( 'do'=>_Q_ACT_MAIN );
				}
				html_send_header( http_get_link('users', $param_array) );
			}
			return true;
		}
		return true;
	}


	/**
	* ajax call: return a username that has not been used in the database yet
	* @return none. generateUsername function will be invoked.
	*/
	private function getUsername(){
		echo generateUsername();		
	}

	/**
	* ajax call: checking whether a username exists in the database or not.
	* @return none. checkUserNameExist() function will be invoked.
	*/	
	private function checkUsername(){
		echo checkUserNameExist();		
	}
	
	/**
	 * Delete
	 * @return bool
	 */
	private function Delete(){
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
		#		
		$_success = false;
		$_message = string_get_word( 'No action has been set' );
		$_audit_message = string_get_word('User delete request rejected.');

		switch( $_POST['task'] ?? '' )
		{
			case('mass-delete'):
				#get all selected user ids
				$_selected_users = $_POST['sel-all'] ?? [];
				if (!is_array($_selected_users)) {
					$_selected_users = [];
				}
				$_selected_users = array_values(array_unique(array_filter(array_map(function ($id) {
					if (!is_string($id) && !is_int($id)) {
						return null;
					}
					$validatedId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
					return $validatedId === false ? null : (int)$validatedId;
				}, $_selected_users))));
				
				# if one or more users selected, then delete selected users
				if (!empty($_selected_users)) {
					$_deletable_users = array();
					$_deletable_users_name = array();
					foreach( $_selected_users as $_id) {
						//get user's fullname
						$_user_data = app_users_data($_id);
						if (!$_user_data) {
							continue; // skip if user not found
						}
						$_deletable_users[] = (int)$_id;
						$_deletable_users_name[] = $_user_data['fullname'];
					}
					
					/**
					* Delete the users...
					*/
					
					if (!empty($_deletable_users)) {
						$placeholders = implode(',', array_fill(0, count($_deletable_users), '?'));
						$params = array_map('intval', $_deletable_users);
						$paramTypes = str_repeat('i', count($_deletable_users));
						$DB_SECURE->query(
							"DELETE FROM ".DB_TBL_USERS_REFERENCES." WHERE user_id IN ($placeholders)",
							$params,
							$paramTypes
						);
						$DB_SECURE->query(
							"DELETE FROM ".DB_TBL_SESSIONS." WHERE user_id IN ($placeholders)",
							$params,
							$paramTypes
						);
						$query = "DELETE FROM ".DB_TBL_USERS." WHERE user_id IN ($placeholders)";
						$DB_SECURE->query($query, $params, $paramTypes);
					}
					
					asort($_deletable_users_name);
					$_safe_deleted_names = array_map(function ($name) {
						return htmlspecialchars((string)$name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
					}, $_deletable_users_name);
					$_message = !empty($_deletable_users_name)
						? sprintf(string_get_word('The following user(s) have been deleted:<br /><i>%s</i>'), implode(', ', $_safe_deleted_names))
						: string_get_word('No valid users were selected.');
					$_audit_message = string_get_word( 'One or more users have been deleted' );
				} else {
					$_message = string_get_word('No valid users were selected.');
				}
			break;
			case('single-delete'):
			//$DB->sql_transaction('begin');
			//get user's fullname
			$_user_id = filter_var($_POST[_Q_VAR_ID] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			$_user_data = $_user_id === false ? false : app_users_data($_user_id);
			if (!$_user_data) {
				$_message = string_get_word('User not found.');
				$_audit_message = string_get_word('Delete user failed - user not found.');
			} else {
				//Delete user references first (cascade delete)
				$DB_SECURE->query(
					"DELETE FROM " . DB_TBL_USERS_REFERENCES . " WHERE user_id = ?",
					[$_user_id],
					'i'
				);
				$DB_SECURE->query(
					"DELETE FROM " . DB_TBL_SESSIONS . " WHERE user_id = ?",
					[$_user_id],
					'i'
				);

				//Delete user
				$query = "DELETE FROM users WHERE user_id = ?";

				$params = [$_user_id];
				$paramTypes = "i";

				$DB_SECURE->query($query, $params, $paramTypes);
				//$DB->sql_transaction('commit');

				$_message = sprintf(string_get_word('User <b>%s</b> has been deleted.'), htmlspecialchars((string)$_user_data['fullname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
				$_audit_message = string_get_word( 'Deleted user.' );
			}
			break;
			default:
				$_message = string_get_word('Invalid delete request.');
		}	
		#Audit
		system_set_audit( $_audit_message );
		#Return info
		if( !empty($_POST[_Q_VAR_AJAX]) ){
			http_json_return( $_success, $_message );
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_get_link('users', ['do' => _Q_ACT_MAIN]) );
		}
		return true;		
	}
	/**
	 * Show the current list of logged in user sessions in all tools
	 * @return array user session data
	 */
	private function UserSessions(){
		
		#global variables declared for users form template
		global $message,$Session,$DB_SECURE,$data_user_sessions,$data_tool_session_count;

		#get all active sessions with preset list of tools
		$_sql = "
			(SELECT 'CHAMBER' AS tool_name,u.user_id,CONCAT(u.firstname,' ',u.lastname) AS user_name,g.name AS user_group, s.last_activity_int AS last_activity_time
			FROM chamber.sessions AS s
			LEFT JOIN chamber.users AS u ON s.user_id=u.user_id
			LEFT JOIN chamber.groups AS g ON g.group_id = u.group_id)
			UNION
			(SELECT 'ISSUES' AS tool_name,u.user_id,CONCAT(u.firstname,' ',u.lastname) AS user_name, g.name AS user_group, s.last_activity_int AS last_activity_time
			FROM issues.sessions AS s
			LEFT JOIN issues.users AS u ON s.user_id=u.user_id
			LEFT JOIN issues.groups AS g ON g.group_id = u.group_id)
			UNION
			(SELECT 'SINGLE LOGIN' AS tool_name,u.user_id,CONCAT(u.firstname,' ',u.lastname) AS user_name, g.name AS user_group, s.last_activity_int AS last_activity_time
			FROM single_login.sessions AS s
			LEFT JOIN single_login.users AS u ON s.user_id=u.user_id
			LEFT JOIN single_login.groups AS g ON g.group_id = u.group_id)
			UNION
			(SELECT 'TESTLINE' AS tool_name,u.user_id,CONCAT(u.firstname,' ',u.lastname) AS user_name, g.name AS user_group, s.last_activity_int AS last_activity_time
			FROM testline_inventory.sessions AS s
			LEFT JOIN testline_inventory.users AS u ON s.user_id=u.user_id
			LEFT JOIN testline_inventory.groups AS g ON g.group_id = u.group_id)
			UNION
			(SELECT 'TRP' AS tool_name,u.user_id,CONCAT(u.fname,' ',u.lname) AS user_name, ut.display_name AS user_group, s.last_activity_int AS last_activity_time
			FROM trp_online_tool.sessions AS s
			LEFT JOIN trp_online_tool.users AS u ON s.user_id=u.user_id
			LEFT JOIN trp_online_tool.user_type AS ut ON ut.user_type_id = u.user_type)
			UNION
			(SELECT 'TRPMS/RMS' AS tool_name,u.user_id,CONCAT(u.fname,' ',u.lname) AS user_name, ut.display_name AS user_group, s.last_activity_int AS last_activity_time
			FROM trpms_rms.sessions AS s
			LEFT JOIN trpms_rms.users AS u ON s.user_id=u.user_id
			LEFT JOIN trpms_rms.user_type AS ut ON ut.user_type_id = u.user_type)
			UNION
			(SELECT 'INVENTORY' AS tool_name,u.user_id,CONCAT(u.firstname,' ',u.lastname) AS user_name,g.name AS user_group, s.last_activity_int AS last_activity_time
			FROM wtdc_inventory.sessions AS s
			LEFT JOIN wtdc_inventory.users AS u ON s.user_id=u.user_id
			LEFT JOIN wtdc_inventory.groups AS g ON g.group_id=u.group_id)
			UNION
			(SELECT 'PC/AB' AS tool_name,u.user_id,CONCAT(u.firstname,' ',u.lastname) AS user_name, g.name AS user_group, s.last_activity_int AS last_activity_time
			FROM wtdc_project_charter.sessions AS s
			LEFT JOIN wtdc_project_charter.users AS u ON s.user_id=u.user_id
			LEFT JOIN wtdc_project_charter.groups AS g ON g.group_id=u.group_id)
			UNION
			(SELECT 'PLIT' AS tool_name,u.user_id,CONCAT(u.firstname,' ',u.lastname) AS user_name, g.name AS user_group, s.last_activity_int AS last_activity_time
			FROM postlaunch.sessions AS s
			LEFT JOIN postlaunch.users AS u ON s.user_id=u.user_id
			LEFT JOIN postlaunch.groups AS g ON g.group_id=u.group_id)
			ORDER BY last_activity_time DESC, user_name, user_group, tool_name
		";
		
		$result = $DB_SECURE->query($_sql);
		$data_user_sessions = $result->findAll();
		
		#let's count the number of users in each tool
		$data_tool_session_count = array(
			'SINGLE LOGIN'	=> 0,
			'CHAMBER'	=> 0,
			'ISSUES'	=> 0,			
			'TESTLINE'	=> 0,
			'TRP'		=> 0,
			'TRPMS/RMS'	=> 0,
			'INVENTORY'	=> 0,
			'PC/AB'	=> 0,
			'PLIT'	=> 0,
		);
		foreach($data_user_sessions AS $_session_data) {
			$data_tool_session_count[$_session_data['tool_name']]++;
		}

		# Set message
		$message = $Session->GetMessage();
		
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'users.sessions' );
		system_garbage_collection();
		return true;		
	}
}
?>