<?php
/**
* $Id: class.users.php 198 2013-01-16 14:48:37Z x119808 $
* Class for system users
*
* This file contains methods for users creation and modification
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
* @package IssuesTracker
* @subpackage Modules
*/
class Users extends Data{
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
		$this->lang = file_load_dictionary(array('users','administration'),$preferences['language']);

		// Check permission
		app_check_permission( $_SESSION['groupId'],$this->module,$this->action );

		// Get the action to execute
		switch( $this->action ){
			case('main'):
				self::ShowMain();
			break;
			case('add'):
			case('edit'):
				self::ShowForm();
			break;
			case('save'):
			case('modify'):
				self::Save();
			break;
			case('delete'):
				self::Delete();
			break;
			default:
				trigger_error("There is no action defined, please contact the System Administrator", E_USER_ERROR);
			break;
		}
	}
	/**
	 * Searches a user in the database and retrieve the information.
	 * The information can be returned as json format for AJAX calls or
	 * for local handling
	 *
	 * @return void
	 * @param int user ID
	 * @param bool True if we are retrieving data locally and not for AJAX request
	 * @param array Fields to retrieve if none we select all
	 */
	function GetUser( $userId,$local=false,$getFields=array() ){
		global $vars;

		$userId = empty($userId)?0:$userId;

		if( !$userId ){
			if (!$local){
				echo 0;
				system_garbage_collection();
				exit();
			}else{
				return false;
			}
		}

		$fields = '*';
		if (count($getFields) > 0) {
			$fields = implode(',', $getFields);
		}

		$dataQueryArray = [
			'query' => "SELECT {$fields} FROM " . TBL_PREFIX . "users WHERE user_id=?",
			'queryParams' => [(int)$userId],
			'queryParamsType' => "i"
		];

		parent::GetData_secure( $dataQueryArray );

		// Convert to assoc. array
		$this->data = $this->data[0];

		// Return with data loaded in class
		if( $local ) return true;

		// Return data in JSON format so Mootools can handle it
		echo json_encode( $this->data );

		//
		system_garbage_collection();
		exit();
	}
	/**
	 * Shows the initial page or user list
	 * @returns bool
	 */
	private function ShowMain(){
		global $DB_SECURE,$Session,$vars;

		#generate new CSRF token
		create_csrf_token();

		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);

			$validationRules = [
				[
					'id' => 'searchtext',
					'fieldName' => 'Search Field',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed"
				],
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => $validator->getErrorHtml()));
				html_send_header('index.php?module=users&action=main');
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignVars(array('lastMessage' => "Internal Server Error"));
			html_send_header('index.php?module=users&action=main');
			return true;
		}

		$HTMLList = '';

		// Set search condition (if exists)
		$searchFieldArray = app_get_quick_search_secure( $vars['searchtext'],array('firstname','lastname') );

		// Query condition
		$where = 'user_id>1 '.( empty($searchField)?'':' AND '.$searchField );

		$whereArray = [
			'query' => "user_id > ?",
			'queryParams' => [1],
			'queryParamsType' => "i"
		];

		if(!empty($searchFieldArray) && !empty($searchFieldArray['query'])) {
			$whereArray['query'] .= " AND " . $searchFieldArray['query'];
			$whereArray['queryParams'] = array_merge($whereArray['queryParams'], $searchFieldArray['queryParams']);
			$whereArray['queryParamsType'] .= $searchFieldArray['queryParamsType'];
		}

		// Get total count
		$this->GetCountSecure(TBL_PREFIX.'users','user_id', $whereArray);

		// Get pagination
		$page = http_extract_current_page(__FILE__);
		$url = http_site_url().'/'.$page['page_name'].'?'.http_get_query_string().'&action=main&';
		$this->pagination = html_pagination( $vars['page'],$this->rowsPerPage,$this->dataCount,$url );

		// Get total issues per user
		$result = $DB_SECURE->query("
			SELECT user_id,COUNT(issue_id) AS total_issues
			FROM ".TBL_PREFIX."issues
			GROUP BY user_id
		");
		$rows = $result->findAll();
		foreach($rows as $row){
			$totalIssues[$row['user_id']] = $row['total_issues'];
		}

		$dataQueryArray = [
			'query' => "SELECT u.user_id,u.email,u.firstname,u.lastname,u.enabled,g.name as group_name
									FROM ".TBL_PREFIX."users as u
									JOIN ".TBL_PREFIX."groups as g USING(group_id)",
			'queryParams' => [],
			'queryParamsType' => ""
		];

		if(!empty($whereArray) && !empty($whereArray['query'])) {
			$dataQueryArray['query'] .= " WHERE " . $whereArray['query'];
			$dataQueryArray['queryParams'] = $whereArray['queryParams'];
			$dataQueryArray['queryParamsType'] = $whereArray['queryParamsType'];
		}

		$dataQueryArray['query'] .= " ORDER BY u.firstname
			LIMIT ".$this->pagination['from'].",".$this->pagination['to'];

		parent::GetData_secure( $dataQueryArray );

		if( sizeof($this->data) ){
			$x = 1;
			$htmlListFile = file_load_html( 'users_list' );

			foreach( $this->data as $key=>$field ){
				$htmlInfo = array(
					'user.id' 			=> $field['user_id'],
					'user.email' => $field['email'],
					'user.firstname'=> $field['firstname'],
					'user.lastname' => $field['lastname'],
					'user.group' 		=> $field['group_name'],
					'user.enabled' 	=> ($field['enabled'])?'Yes':'No',
					'user.issues'		=> empty($totalIssues[$field['user_id']])?0:$totalIssues[$field['user_id']],
					'system.class' 	=> ( ($x++ % 2)?'bg-white':'bg-blue' ),
					'token'			=> $_SESSION['csrf_token']
				);
				$HTMLList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );
			}
		}else{
			$HTMLList = parent::SetNoRecordsFound('table',5);
		}

		$this->data = array();

		// Information to replace in template
		$htmlInfo = array(
			'users.list' => $HTMLList,
		);

		// Set the window title
		$Session->title = $this->lang['users_window_main_title'];

		// Parse the file
		$this->HTML  = html_format( file_load_html( 'users' ),$this->lang,$htmlInfo );
		unset($htmlInfo);
		return true;
	}
	/**
	 * Show the form for user creation and modification
	 * @returns bool
	 */
	private function ShowForm(){
		global $DB_SECURE,$Session,$vars;

		#generate new CSRF token
		create_csrf_token();

		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);

			$validationRules = [
				[
					'id' => 'userId',
					'fieldName' => 'User ID',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid User ID'
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => $validator->getErrorHtml()));
				html_send_header('index.php?module=users&action=main');
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignVars(array('lastMessage' => "Internal Server Error"));
			html_send_header('index.php?module=users&action=main');
			return true;
		}

		$userInfo = array();
		$action = ($vars['action']=='add'||$vars['action']=='save')?'save':'modify';

		// We have some id to get the data from the database?
		if( $vars['userId'] ){
			self::GetUser($vars['userId'],true);
			$userInfo = $this->data;

			// Search group projects
			$dataQueryArray = [
				'query' => "SELECT project_id
										FROM ".TBL_PREFIX."projects_users
										WHERE user_id=?",
				'queryParams' => [(int)$userInfo['user_id']],
				'queryParamsType' => "i"
			];

			parent::GetData_secure( $dataQueryArray );

			if( sizeof($this->data) ){
				$myProjects = array();
				foreach( $this->data as $key=>$field ){
					$myProjects[] = $field['project_id'];
				}
			}
			$this->data = array();
		}

		// Here we check passed vars or variables to pre-set field values
		parent::SetVars(
			array(
			'email' 	=> (string)$userInfo['email'],
			'group_id' 	=> (int)$userInfo['group_id'],
			'firstname' => (string)$userInfo['firstname'],
			'lastname' 	=> (string)$userInfo['lastname'],
			'email' 		=> (string)$userInfo['email'],
			'enabled' 	=> (string)$userInfo['enabled']
			)
		);

		// Search availabe projects
		$sql = "
			SELECT project_id,name as project_name
			FROM ".TBL_PREFIX."projects
			ORDER BY name
		";
		$dataQueryArray = [
			'query' => "SELECT project_id,name as project_name
									FROM ".TBL_PREFIX."projects
									ORDER BY name",
			'queryParams' => [],
			'queryParamsType' => ""
		];

		parent::GetData_secure( $dataQueryArray);
		if( sizeof($this->data) ){
			$x = 1;
			$HTMLProjectsList = '';
			$htmlListFile = file_load_html( 'users_projects_list' );

			foreach( $this->data as $key=>$field ){
				//
				$htmlInfo = array(
					'project.id' 			=> $field['project_id'],
					'project.name' 		=> $field['project_name'],
					'project.checked'	=> ( ( in_array( $field['project_id'],(array)$myProjects ) )?'checked':'' ),
					'system.class' 		=> ( ($x++ % 2)?'bg-white':'bg-blue' ),
				);
				$HTMLProjectsList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );
			}
		}
		$this->data = array();

		// Init combos
		$groups	= array(0=>$this->lang['users_select_group']);

		// Just make un query with all the tables and create combos dinamically
		$sql_query = "
				SELECT g.group_id AS id, g.name AS name, 'groups' AS combo
				FROM " . TBL_PREFIX . "groups AS g
				ORDER BY g.name";

		$result = $DB_SECURE->query($sql_query);
		$rows = $result->findAll();
		foreach($rows as $row){
			$groups[$row['id']] = $row['name'];
		}

		unset($row);

		// Set some hidden inputs
		$hiddens = html_input_hiddens(
			array(
				'action' => $action,
				'userId' => $vars['userId'],
				'tab_reset' => 1,
				'token'		=> $_SESSION['csrf_token'],
			)
		);

		// Set the window title
		$isModifying = ( $vars['action']=='edit'||$vars['action']=='modify' );
		$fullname = sprintf("'%s %s'", $userInfo['firstname'], $userInfo['lastname']);
		$Session->title = $isModifying ? sprintf($this->lang['users_title_modify'],$fullname) : $this->lang['users_title_add'];

		// Information to replace in template
		$htmlInfo = array(
			'users.box.groups'	=> html_select_options( $groups,$this->default['group_id'] ),
			'users.firstname'	=> $this->default['firstname'],
			'users.lastname'	=> $this->default['lastname'],
			'users.email'		=> $this->default['email'],
			// Modify screen
			'users.enabled.yes'	=> ( ($this->default['enabled'])?'checked':'' ),
			'users.enabled.no'	=> ( (!$this->default['enabled'])?'checked':'' ),

			// Common
			'users.projects'	=> $HTMLProjectsList,
			'users.input.hiddens' => $hiddens,
			'users.page.title'	=> $Session->title,
		);

		// parse the file
		$template = 'users_form_add';
		$this->HTML  =& html_format( file_load_html( $template ),$this->lang,$htmlInfo );
		return true;
	}
	/**
	 * Save users data
	 *
	 * @return bool True when finished
	 */
	private function Save(){
		global $DB_SECURE,$DB_old,$Session,$vars;

		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {

			$Session->AssignVars( array('lastMessage'=>'Page token expired.  Please try again.') );
			html_send_header( 'index.php?module=users&action=main&page='.$vars['page'] );

			return true;
		}

		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);

			$allElementsNumeric = function (array $arr) {
				foreach ($arr as $element) {
					if (!is_numeric($element)) {
						return false;
					}
				}
				return true;
			};

			$validationRules = [
				[
					'id' => 'userId',
					'fieldName' => "User ID",
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid user ID'
				],
				[
					'id' => 'group_id',
					'fieldName' => "Group",
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'firstname',
					'rules' => ['/^[\p{L}\'\-]{1,}(?:[\s\-][\p{L}\'\-\s]{1,})*$/u'],
					'errorMessage' => "Please enter a valid name. Examples:
					<ul>
						<li>Single name (John, Smith)</li>
						<li>Full name (John Doe)</li>
						<li>With apostrophe (O'Connor)</li>
						<li>With hyphen (Jane-Smith)</li>
					</ul>"
				],
				[
					'id' => 'lastname',
					'rules' => ['/^[\p{L}\'\-]{1,}(?:[\s\-][\p{L}\'\-\s]{1,})*$/u'],
					'errorMessage' => "Please enter a valid name. Examples:
					<ul>
						<li>Single name (John, Smith)</li>
						<li>Full name (John Doe)</li>
						<li>With apostrophe (O'Connor)</li>
						<li>With hyphen (Jane-Smith)</li>
					</ul>"
				],
				[
					'id' => 'email',
					'fieldName' => "Email",
					'rules' => ['email']
				],
				[
					'id' => 'enabled',
					'fieldName' => 'User Enabled/Disabled',
					'rules' => ['/^[01]+$/'],
					'errorMessage' => 'Invalid selection. Should be either Yes or No.'
				],
				[
					'id' => 'projects',
					'fieldName' => 'Projects',
					'rules' => [$allElementsNumeric],
					'errorMessage' => 'Invalid selection. Choose from one of the available options.'
				],
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => $validator->getErrorHtml()));
				html_send_header('index.php?module=users&action=main');
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignVars(array('lastMessage' => "Internal Server Error"));
			html_send_header('index.php?module=users&action=main');
			return true;
		}

		$validationKey = $this->validationKey = $vars['formValKey'];
		$where = '';
		$finalMessage = '';
 		$changePass = false;

		// validate HTTP post data, if we get an error show previous page
		if ( !parent::Validate( array(
			array('group_id'	,'n','users_error_group_id'),
			array('firstname'	,'s','users_error_firstname'),
			array('lastname'	,'s','users_error_lastname'),
			array('email'		,'s','users_error_email'),
			array('email'		,'m','users_error_email_format'),
			//array('projects'	,'a','group_error_projects'),
		) ) ){
			self::ShowForm();
			return false;
		}

		// Check if user exists
		if( !self::CheckIfExists( $vars['action'] ) ){
			self::ShowForm();
			return false;
		}

		$is_modifying_existing_user = $vars['action']=='modify';

		// Check if the form was submitted only when saving
		if ( (!$validationKey) || ( $vars['action']=='save' && !Session::CheckSubmit( $validationKey ) ) ){
			html_send_header( 'index.php?module=users&action=main' );
			exit();
		}else{// Safe to commit the transaction
			// If we want to modify, we set the vars
			if( $is_modifying_existing_user ){
				$this->DBAction = 'modify';

				$whereArray = [
					'query' => 'user_id=?',
					'queryParams' => [(int)$vars['userId']],
					'queryParamsType' => "i"
				];
				// Get user information
				self::GetUser($vars['userId'],true);
				$userInfo = $this->data;
				$finalMessage = sprintf( $this->lang['users_message_modified'],$vars['firstname'],$vars['lastname'],$vars['email'] );

				unset($userInfo);
			}else{
				// Set save vars
				$this->DBAction = 'save';

				$vars['enabled'] = 1;
				$finalMessage = sprintf( $this->lang['users_message_saved'],$vars['firstname'],$vars['lastname'],$vars['email'] );
			}

			// Set data to save/modify!
			$this->data = array(
				'group_id' 		=> (int)$vars['group_id'],
				'firstname' 	=> (string)$vars['firstname'],
				'lastname' 		=> (string)$vars['lastname'],
				'email' 		=> (string)$vars['email'],
				'enabled'		=> (int)$vars['enabled'],
			);

			parent::SaveData_secure( TBL_PREFIX.'users', $whereArray );

			$user_id = $is_modifying_existing_user ? $vars['userId'] : $this->lastId;

			# link this user account to an existing account in Single Login,
			# or create an account in Single Login if it doesn't exist
			$_link_result = $this->linkSingleLoginAccount($vars['email'], $user_id, $_SESSION['singleLogin_site_id']);

			$finalMessage .= "<br/>".$_link_result;

			// if 'modify', then existing user => delete previously assigned projects and set any assigned from the form
			if( $is_modifying_existing_user ) {
				$deleteQuery = "DELETE FROM ".TBL_PREFIX."projects_users WHERE user_id=?";
				$deleteQueryParams = [(int)$user_id];
				$deleteQueryParamsType = "i";

				$DB_SECURE->query($deleteQuery, $deleteQueryParams, $deleteQueryParamsType);

				// Save newly assigend projects (these might be the same)
				if( isset($vars['projects']) AND count($vars['projects'])>0 ){
					$x = 1;
					foreach( $vars['projects'] as $projectId ){
						$projects[] = array(
							'project_id'	=> (int)$projectId,
							'user_id'		=> (int)$user_id,
						);
					}
					// Make a database multi insert
					parent::MultiInsert( TBL_PREFIX.'projects_users',$projects );
				}
			}
		}

		// Send email to user with the password only if email functions are enabled
		/*
		if( config_load('mail_enabled') && $vars['action']=='save' ){
		 	require_once(GLOBAL_PATH.'functions_mail.php');

	 		$to = array(trim((string)$vars['email']));
		 	$from = array(
		 		'mail' => config_load('mail_from'),
		 		'name' => config_load('site_application_name'),
		 	);

			$body = file_load_email_template('users_new',LANG_CODE);
			$emailVariables = array('%site%');
			$emailValues = array(http_site_url().'/index.php');
			$body = str_replace( $emailVariables, $emailValues , $body );
			// Depending on the method we execute
			if( config_load('mail_method')=='db' ){
				$sql_ary = array(
					'mail_from'		=> implode(';',$from),
					'mail_to'		=> implode(';',$to),
					'mail_subject'	=> $this->lang['users_email_account_created'],
					'mail_body'		=> $body,
					'mail_date'		=> time(),
					'mail_sent'		=> 0
				);

				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", TBL_PREFIX . "mails", $sql_ary);
				$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
				);
			}else{
				// Finally send the email
				mail_send($to,$from,$this->lang['users_email_account_created'],$body);
			}
	 	}
		*/
		$Session->AssignVars( array('lastMessage'=>$finalMessage) );
		// Audit
		app_audit($this->lang['system_audit_users_updated']);
		html_send_header( 'index.php?module=users&action=main&page='.$vars['page'] );
		return true;
	}
	/**
	 * Delete users data
	 *
	 * @return bool True when finished
	 */
	private function Delete(){
		global $DB_SECURE,$Session,$vars;

		#do we have matching csrf token?
		if (!validate_csrf_token($_GET['token'])) {
			$Session->AssignVars( array('lastMessage'=>'Page token expired.  Please try again.') );

			html_send_header( 'index.php?module=users&action=main&page='.$vars['page'] );
			return true;
		}

		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);

			$validationRules = [
				[
					'id' => 'userId',
					'fieldName' => 'User ID',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid User ID'
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => $validator->getErrorHtml()));
				html_send_header('index.php?module=users&action=main');
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignVars(array('lastMessage' => "Internal Server Error"));
			html_send_header('index.php?module=users&action=main');
			return true;
		}

		$where = '';
		$finalMessage = '';

		// Prevent admin user deletion
		if( $vars['userId']==='1' ){
			$this->message = $this->lang['users_error_admin_delete'];
			self::ShowMain();
			return false;
		}

		// validate HTTP post data, if we get an error show previous page
		if ( !parent::Validate( array(
			array('userId'	,'n','users_error_user_id'),
		) ) ){
			self::ShowMain();
			return false;
		}

		// Validate if there is no related data
		$query = "SELECT user_id FROM ".TBL_PREFIX."issues WHERE user_id=?";
		$queryParams = [(int)$vars['userId']];
		$queryParamsType = "i";
		$result = $DB_SECURE->query($query, $queryParams, $queryParamsType);

		if($result->getAffectedRows() > 0){
			$this->message = $this->lang['users_error_related_issues'];
			self::ShowMain();
			return false;
		}

		self::GetUser($vars['userId'],true);
		$userInfo = $this->data;

		// Delete the user
		$query = "DELETE FROM ".TBL_PREFIX."users WHERE user_id=?";
		$queryParams = [(int)$userInfo['user_id']];
		$queryParamsType = "i";
		$DB_SECURE->query($query, $queryParams, $queryParamsType);

		$finalMessage = sprintf($this->lang['users_message_deleted'],$userInfo['email']);

		$Session->AssignVars( array('lastMessage'=>$finalMessage) );

		// Audit
		app_audit($this->lang['system_audit_users_deleteed']);

		html_send_header( 'index.php?module=users&action=main&page='.$vars['page'] );
		return true;
	}
	/**
	 * Search if an user exists on the database, the condition is diferent if we need to save a new user or create a new one
	 * @return bool False if user exists
	 * @param string Type of search [save|modify]
	 */
	protected function CheckIfExists( $type ){
		global $DB_SECURE,$vars;

		if( empty( $type ) && $type!='save' && $type!='modify' ){
			trigger_error("There is no type defined, please contact the System Administrator", E_USER_ERROR);
		}

		$sql_query = "SELECT user_id,email FROM " . TBL_PREFIX . "users WHERE email = ?";
		$sqlParams = [trim($vars['email'])];
		$sqlParamsType = "s"; // Assuming the value is a string, change if necessary

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$user = $result->findOne();

		$matchingEmailRecord = strtolower(trim($user['email']))==strtolower(trim($vars['email']));
        if( $type=='save' ){
			if( $matchingEmailRecord ){
				// trying to save a new user but a record with the email address already exists
				$this->message = $this->lang['users_error_email_exists'];
				return false;
			}
		}elseif( $type=='modify' ){
			if( $matchingEmailRecord && $vars['userId']!=$user['user_id'] ){
				// trying to modify an existing user's record but the user id in the database does not match the user id from the form
				$this->message = $this->lang['users_error_email_exists'];
				return false;
			}
		}

		return true;
	}
	/**
	* check against single login DB to generate a new username
	* @return string
	*/
	private function getUsername($_firstname,$_lastname){
		global $DB_SL_SECURE;
		$_username = false;

		$firstname = string_unclean_value(string_unclean_value_path($_firstname));
		$lastname = string_unclean_value(string_unclean_value_path($_lastname));

		$_username_ary = array(
			strtolower(substr($firstname, 0, 1) . $lastname),
			strtolower($lastname . substr($firstname, 0, 1)),
			strtolower($lastname . substr($firstname, 0, 4)),
			strtolower($firstname . $lastname)
		);

		foreach ($_username_ary as $_name) {
			$query = "
				SELECT u.user_id
				FROM ".TBL_PREFIX."users AS u
				WHERE u.username = ?
			";

			$params = [trim($_name)];
			$paramTypes = "s";

			$result = $DB_SL_SECURE->query($query, $params, $paramTypes);
			$_sl_user = $result->findOne();

			if (!$_sl_user) {
				$_username = $_name;
				break;
			}
		}

		// No username at all? create a random one (admin could change this later)
		$_username = !$_username ? string_random_word() : $_username;

		return $_username;
	}
	/**
	 * return validation result against Single Login users_reference table
	 * add user account link references to single login DB
	 * create user account in single login DB if necessary
	 * @param mixed
	 * @return string message
	 */
	private function linkSingleLoginAccount($email, $site_user_id, $site_id)
	{
		global $DB_old,$DB_SL_SECURE,$vars;

		#find SL user_id with matching email address from SL_db
		$sl_user = $this->findUserByEmail($email,$DB_SL_SECURE);

		if ($sl_user!=null) {
			# we found a matching account, update the SL users_references
			$_result_msg = $this->updateSingleLoginUserReference($sl_user['user_id'], $site_id, $site_user_id);
		} else {
			# no matching account in Single Login
			# check if this is a TELUS user

			$not_a_telus_user = strtolower(substr($email, strpos($email, "@") + 1)) !== 'telus.com';

			if ($not_a_telus_user) {
				# Non-TELUS user: do not create in Single Login
				# Instead, show message to contact admin
				$_result_msg = "User account has been created successfully. However, since this is a non-TELUS email address, the account has NOT been created in Single Login. Please contact the Single Login Administrator to provide credentials for this user.";
			} else {
				# TELUS user: create account in Single Login
				# 1. generate a username
				# 2. create account in Single Login (TELUS users will use SSO)
				# 3. link issue-tracker user to new user in Single Login

				# generate a username
				$_username = $this->getUsername($vars['firstname'],$vars['lastname']);

				//-------------------------------
				//  Prepare database array
				//-------------------------------
				$_sql_ary = array(
					'username'					=> $_username,
					'group_id'					=> 2,	#default to General Users
					'secretword'				=> null,
					'firstname'					=> (string)$vars['firstname'],
					'lastname'					=> (string)$vars['lastname'],
					'enabled'					=> 1,
					'attempts'					=> 0,
					'email'						=> (String)$email,
					'change_password'			=> 0,
					'last_activity'				=> 0,
					'last_real_activity'		=> 0,
					'last_password_change'		=> 0,
					'preferences'				=> '{"system_picture":"","results_per_page":20,"language":"en"}',
					'phone'						=> '',
					'admin_access'				=> 0,
					'role'						=> ''
				);

				//-------------------------------
				//  Adding new user to database
				//-------------------------------
				$build_insert_result = $DB_old->sql_build_array_secure('INSERT', 'users', $_sql_ary);

				#sanitize preferences
				$_preferences_ary = json_decode($_sql_ary['preferences'],true);
				$_sanitized_val = sanitize_input($_preferences_ary);
				$build_insert_result['queryParams'][12] = json_encode($_sanitized_val);

				$DB_SL_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);

				//get single login account id
				#find SL user_id with matching email address from SL_db
				$new_sl_user = $this->findUserByEmail($email,$DB_SL_SECURE);

				if (!$new_sl_user) {
					$_result_msg = "Something went wrong. Please contact Single Login Administrator";
				}
				else {
					//link account between single login and testline
					$_result_msg = $this->updateSingleLoginUserReference($new_sl_user['user_id'], $site_id, $site_user_id);
				}
			}
		}

		return $_result_msg;
	}
	/**
	 * return validation result against Single Login users_reference table
	 * add user account link references to single login DB
	 * @param mixed
	 * @return string message
	 */
	private function updateSingleLoginUserReference ($sl_user_id, $site_id, $site_user_id) {
		global $DB_SL_SECURE;

		#check if we already have a row in users_references
		$query = "
			SELECT *
			FROM users_references
			WHERE user_id=? AND related_id=?
		";
		$queryParams = [$sl_user_id,$site_id];
		$queryParamsType = "ii";
		$result = $DB_SL_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $result->findOne();

		if ($rows==null) {
			#insert link row into users_references table
			$insertSQL = "INSERT INTO users_references (ref_type, user_id, related_id, link_id)	VALUES (?, ?, ?, ?)";

			$sqlParams = [
				'SITE',
				$sl_user_id,
				$site_id,
				$site_user_id,
			];
			$sqlParamsType = "siii";

			if (!$DB_SL_SECURE->query($insertSQL, $sqlParams, $sqlParamsType)) {
				die('Error: ' . $DB_SL_SECURE->getError());
			}
			else {
				$_result_msg = "Account linked to Single login successfully."; //users_refernces row created
			}
		}
		else {
			#is the row data matching? if not, we update the values
			if ($rows['link_id']==$site_user_id) {
				#matching, don't need to update
				$_result_msg = "Account linked to Single login successfully.";    //users_references row already exist and matching
			}
			else {
				#update users_references table
				$updateSQL = " UPDATE users_references SET link_id = ? WHERE user_id=? AND related_id=?";

				$sqlParams = [
					$site_user_id,
					$sl_user_id,
					$site_id,
				];
				$sqlParamsType = "iii";

				if (!$DB_SL_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
					die('Error: ' . $DB_SL_SECURE->getError());
				}
				else {
					$_result_msg = "Account linked to Single login successfully.";    //users_references row updated.
				}
			}
		}

		return $_result_msg;
	}
	/**
	 * generate random password
	 * combination of allowed characters
	 * @param int
	 * @return string
	 */
	private function generate_secure_password($length = 12): string {
		$upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
		$lower = 'abcdefghijklmnopqrstuvwxyz';
		$numbers = '0123456789';
		$special = '!@#$%^&*()-=+[]{}|<>?';

		// Combine all allowed characters into one string
		$allChars = $upper.$lower.$numbers.$special;

		$charactersLength = strlen($allChars);
		$randomPassword = '';
		for ($i = 0; $i < $length; $i++) {
			// random_int() is cryptographically secure
			$index = random_int(0, $charactersLength - 1);
			$randomPassword .= $allChars[$index];
		}
		return $randomPassword;
	}
	/**
	 * find user from users table by email address
	 * @param string, db connection
	 * @return array
	 */
	private function findUserByEmail($email,$target_DB) {
		//check if the email address is already being used for one of the existing user
		 $sqlSELECT = "
				SELECT u.*
				FROM ".TBL_PREFIX."users AS u
				WHERE u.email = ?
		";

		$result = $target_DB->query($sqlSELECT, [$email], "s");
		$user = $result->findOne();

		return $user;
	}
}
?>