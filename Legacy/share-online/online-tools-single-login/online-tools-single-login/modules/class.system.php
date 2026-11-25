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
class System{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns_sites = array(
		1=>'name',
		2=>'enabled',
	);
	
	var $_f_columns_users_groups = array(
	1=>'name',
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
			trigger_error( string_get_word( 'Sorry, you have reach a page that does not exists.'), E_USER_ERROR );
		}		
		// Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		// Load dictionaries to use
		$this->lang = file_load_dictionary( array('index'),$preferences['language'] );
		// Get the action to execute
		switch( $this->action ){
			case('sites'):
				$this->Sites();
			break;
			case('sites_form'):
				$this->Sites_Form();
			break;
			case('sites_save'):
				$this->Sites_Save();
			break;
			case('users_groups'):
				$this->Users_Groups();
			break;
			case('users_groups_form'):
				$this->Users_Groups_Form();
			break;
			case('users_groups_save'):
				$this->Users_Groups_Save();
			break;
			case('config_save'):
				$this->Config_Save();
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
		global $Session,$DB,$hiddens,$pagination,$message,$preferences;
		global $data_tables;

		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'system',
			_Q_VAR_ACTION		=> ''
		);
		
		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns[ $this->_f_default ], $this->_f_columns, http_get_var( _Q_VAR_ORDER ), $this->_f_order );
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		
		#get active/inactive count for each system table
		$data_tables['sites']['active'] = app_sites_data(-1,['query' => 's.enabled = ?', 'queryParams' => [1], 'queryParamsType' => 'i']);
		$data_tables['sites']['inactive'] = app_sites_data(-1,['query' => 's.enabled = ?', 'queryParams' => [0], 'queryParamsType' => 'i']);
		$data_tables['users']['active'] = app_users_data(-1,['query' => 'u.enabled = ?', 'queryParams' => [1], 'queryParamsType' => 'i']);
		$data_tables['users']['inactive'] = app_users_data(-1,['query' => 'u.enabled = ?', 'queryParams' => [0], 'queryParamsType' => 'i']);
		$data_tables['users_groups']['active'] = app_groups_data(-1);

		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'system',false,$this );
		system_garbage_collection();
		return true;		
	}

	
	/**
	 * Show the Online tool sites
	 * @return bool
	 */
	private function Sites(){
		global $Session,$DB,$hiddens,$pagination,$message,$preferences;
		global $data_sites;
		
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'system',
			_Q_VAR_ACTION		=> 'sites'
		);
		
		
		
		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns_sites[ $this->_f_default ], $this->_f_columns_sites, http_get_var( _Q_VAR_ORDER ), $this->_f_order );
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
	
		$_total_sites = app_sites_data( -1,$_sql_where );
		
		$data_sites = ( (int)$_total_sites > 0 ) ? app_sites_data( null,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) : null;	
		
		#get linked users count for each site
		foreach($data_sites AS $_site_id => $_site_data) {
			$whereClause = [
				'query' => "ur.related_id = ?",
				'queryParams' => [(int)$_site_id],
				'queryParamsType' => "i"
			];
			$data_sites[$_site_id]['linked_users'] = app_users_references_data(-1, $whereClause);
		}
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
			(int)$_total_sites,
			(string)http_get_link('system',array_merge(array( 'do'=>'sites'), $_http_query)) 
		);		
				
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'system.sites',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the sites form
	 * @return bool
	 */
	private function Sites_Form(){
		
		#global variables declared for form template
		global $message,$Session;
		global $data_sites;
		global $dropdown;

		# For users form template
		$dropdown['yes_no'] = app_yes_no_option();
		$data_sites = app_sites_data(http_get_var('id'));
		
		#generate new CSRF token
		create_csrf_token();

		# Set message
		$message = $Session->GetMessage();
		
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'system.sites_form' );
		system_garbage_collection();
		return true;		
	}
	/*
	* Function Sites_Save()
	* Saving the project form. Either a new project will be created or an existing project will be updated.
	* @param none
	* @Return none
	*/	
	private function Sites_Save(){
		global $DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'] ?? '')) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('system',array( 'do'=>'sites' )) );
			return true;
		}
			
		//-------------------------------------------
		//	Get selected user and preferences values
		//-------------------------------------------
		$vars = $_POST;
		$_site_id = $vars[_Q_VAR_ID];

		$validationError = false;
		$validationErrorMessage = [];

		// Form fields (you'd get these from $_POST or $_GET, depending on your form submission method)
		$toolName = trim($vars['name']);
		$loginUrl = trim($vars['login_url']);
		$passcode = trim($vars['passcode']);
		$preferenceMatch = trim($vars['preference_match']);
		$enabled = trim($vars['enabled']);

		// Regex patterns
		$toolNameRegex = "/^[a-zA-Z0-9-' ]+$/";
		$urlRegex = '/https?:\/\/[^\s\/$.?#].[^\s]*/i';
		$scriptTagRegex = '/<\/?script\b[^<]*>/i';

		// Helper function to check required fields
		function checkedRequiredTools($field, $fieldName) {
			global $validationError, $validationErrorMessage;
			if ($field == '' || $field == null) {
				$validationError = true;
				$validationErrorMessage[] = "$fieldName is required.";
				return false;
			}
			return true;
		}

		// Tool name validation
		if (!checkedRequiredTools($toolName, "Tool name")) {
			$validationError = true;
			$validationErrorMessage[] = "Tool name is required";
		}
		elseif (!preg_match($toolNameRegex, $toolName)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid tool name. Only alphabets, numbers,spaces, hyphens, and apostrophes are allowed.";
		}

		// Single Login URL validation
		if (!checkedRequiredTools($loginUrl, "Single Login URL")) {
			$validationError = true;
			$validationErrorMessage[] = "Single Login URL is required";
		}
		elseif (!preg_match($urlRegex, $loginUrl)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid Single Login URL.";
		}
		
		// Preference Match validation (checking for script tags)
		if ($preferenceMatch!='' && preg_match($scriptTagRegex, $preferenceMatch)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid tag in Preference Match.";
		}

		// Passcode validation (checking for script tags)
		if (!checkedRequiredTools($passcode, "Passcode")) {
			$validationError = true;
			$validationErrorMessage[] = "Passcode URL is required";
		}
		elseif (preg_match($scriptTagRegex, $passcode)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid tag in Passcode.";
		}

		// Enabled/Disabled validation
		if (!checkedRequiredTools($enabled, "Enabled")) {
			$validationError = true;
			$validationErrorMessage[] = "Enabled field is required";
		}
		elseif ($enabled !== "0" && $enabled !== "1") {
			$validationError = true;
			$validationErrorMessage[] = "Invalid value for Enabled field. Must be Yes/No.";
		}

		if($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars((string)$error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</li>";
			}, $validationErrorMessage);
			
			$Session->AssignMessage("<ol>" . implode("", $errorListHtml) ."</ol>");
			
			$queryParams = [
				"do" => "sites_form"
			];
			if((int)$_site_id > 0){
				$queryParams['id'] = $_site_id;
			}
			html_send_header( http_get_link('system', $queryParams));
			return true;
		}

		//-------------------------------
		//  Prepare database array
		//-------------------------------
		$_sql_ary = array(
			'name'						=> (string)$vars['name'],
			'login_url'					=> (string)$vars['login_url'],
			'preference_match'					=> (string)$vars['preference_match'],
			'passcode'					=> (string)$vars['passcode'],
			'enabled'					=> (int)$vars['enabled'],
		);				

		//-------------------------------
		//  Adding new site to database
		//-------------------------------			
		if ($_site_id == 0) {
		
			//check if project name already exist
			$whereClause = [
				'query' => "name = ?",
				'queryParams' => [$vars['name']],
				'queryParamsType' => "s"
			];
			$existing_project = app_sites_data(null,$whereClause);
			
			if ($existing_project!==false) {
				$_message = sprintf(
					string_get_word('Online Tool <i><b>%s</b></i> already exists.'),
					htmlspecialchars((string)$vars['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
				);
				$_audit = $_sql_ary;			
				system_set_audit( string_get_word( 'Add New Site Failed.  Site already exists.' ), $_audit );
			}
			else {
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "info_sites", $_sql_ary);
				
				if (trim($_sql_ary['preference_match']) != '') {
					$_json_decode_pre_match = json_decode($_sql_ary['preference_match'],true);
					#we sanitize values in json_object
					$_sanitized_pre_match_val = sanitize_input($_json_decode_pre_match);
					#restore it back to json_object string
					$_json_encoded_pre_match = json_encode($_sanitized_pre_match_val);
					
					#replace it back into queryParams
					$build_insert_result['queryParams'][2] = $_json_encoded_pre_match;
				}
				
				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);

				$_message = sprintf(
					string_get_word('Online Tool <b>%s</b> has been added.'),
					htmlspecialchars((string)$vars['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
				);
				$_audit = $_sql_ary;			
				system_set_audit( string_get_word( 'New Site Added' ), $_audit );
			}
		}
		//-------------------------------
		//	Updating existing site
		//-------------------------------
		else {
			
			//Updating project table
			$build_update_result = $DB_old->sql_build_array_secure('UPDATE', 'info_sites', $_sql_ary);

			// Adding the WHERE clause
			$build_update_result['query'] .= " WHERE site_id = ?";
			$build_update_result['queryParams'][] = (int)$_site_id;
			$build_update_result['queryParamsType'] .= "i";

			$DB_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);
			
			//--------------------------------
			//  Printing the system message
			//--------------------------------
			$_message = sprintf(
				string_get_word('Online Tool <b>%s</b> has been updated.'),
				htmlspecialchars((string)$vars['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
			);

			$_audit = $_sql_ary;
			system_set_audit( string_get_word( 'Site Updated' ), $_audit );							
		}			
		
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Main();
			else
				html_send_header( http_get_link('system',array( 'do'=>'sites' )) );
			return true;
		}
		return true;
	}
	
	/**
	 * Show the Users Groups
	 * @return bool
	 */
	private function Users_Groups(){
		global $Session,$hiddens,$pagination,$message,$preferences;
		global $data_users_groups;
		
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'system',
			_Q_VAR_ACTION		=> 'users_groups'
		);
		
		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns_users_groups[ $this->_f_default ], $this->_f_columns_users_groups, http_get_var( _Q_VAR_ORDER ), $this->_f_order );
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
	
		$_total_users_groups = app_groups_data( -1,$_sql_where );
		
		$data_users_groups = ( (int)$_total_users_groups > 0 ) ? app_groups_data( null,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) : null;

		#get info
		$data_sites = app_sites_data(null);
		
		foreach($data_users_groups AS $_id => $_item) {		
			#extract tools access permission
			$_tools_access = explode(",",$_item['preferences']['tools_access']);
			
			$data_users_groups[$_id]['tools_access']=array();
			foreach($_tools_access AS $_site_id) {
				if(isset($data_sites[$_site_id])) {
					$data_users_groups[$_id]['tools_access'][] = $data_sites[$_site_id]['name'];
				}
			}
			
			#get users count for each user group
			$data_users_groups[$_id]['users_count']	= app_users_data(-1,['query' => 'u.group_id = ?', 'queryParams' => [(int)$_id], 'queryParamsType' => 'i']);
		}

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
			(int)$_total_users_groups,
			(string)http_get_link('system',array_merge(array( 'do'=>'users_groups'), $_http_query)) 
		);		
				
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'system.users_groups',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the users groups form
	 * @return bool
	 */
	private function Users_Groups_Form(){
		
		#global variables declared for form template
		global $message,$Session;
		global $data_group,$data_sites;
		global $dropdown;

		# For users form template
		$dropdown['yes_no'] = app_yes_no_option();
		$data_group = app_groups_data(http_get_var('id'));
		$data_sites = app_sites_data(null);
		
		#generate new CSRF token
		create_csrf_token();

		# Set message
		$message = $Session->GetMessage();
		
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'system.users_groups_form' );
		system_garbage_collection();
		return true;		
	}
	/*
	* Function Users_Group_Save()
	* Saving the user group form. Either a new user group will be created or an existing user group will be updated.
	* @param none
	* @Return none
	*/	
	private function Users_Groups_Save(){
		global $DB_SECURE,$DB_old, $Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'] ?? '')) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('system',array( 'do'=>'users_groups' )) );
			return true;
		}

		//-------------------------------------------
		//	Get selected user and preferences values
		//-------------------------------------------
		$vars = $_POST;
		$groupIdValue = $vars[_Q_VAR_ID] ?? '';
		$validatedGroupId = filter_var($groupIdValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
		$_group_id = $validatedGroupId === false ? -1 : (int)$validatedGroupId;

		$validationError = false;
		$validationErrorMessage = [];
		if ($validatedGroupId === false) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid user group.";
		}

		// Form fields
		$groupName = trim($vars['name'] ?? '');
		$groupDescription = trim($vars['description'] ?? '');
		$adminAccessRaw = $vars['admin_access'] ?? null;
		$adminAccess = is_string($adminAccessRaw) ? trim($adminAccessRaw) : '';
		$toolsAccess = $vars['tools_access'] ?? [];

		// Regex patterns
		$groupNameRegex = "/^[a-zA-Z0-9-' ]+$/";
		$groupDescriptionRegex = "/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/i";

		function checkedRequiredGroup($field, $fieldName) {
			global $validationError, $validationErrorMessage;
			if ($field == '' || $field == null) {
				$validationError = true;
				$validationErrorMessage[] = "$fieldName is required.";
				return false;
			}
			return true;
		}

		// Group name validation
		if (!checkedRequiredGroup($groupName, "Group name")) {
			$validationError = true;
			$validationErrorMessage[] = "Group Name is required.";
		}
		elseif (!preg_match($groupNameRegex, $groupName)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid group name. Only alphabets, spaces, hyphens, and apostrophes are allowed.";
		}

		// Group description validation
		if (!empty($groupDescription) && preg_match($groupDescriptionRegex, $groupDescription)) {
			$validationError = true;
			$validationErrorMessage[] = "Description contains invalid characters or tags. Can only contain alphabets, numbers, spaces, and punctuation.";
		}

		// Admin access validation
		if (!in_array($adminAccess, ['0', '1'], true)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid value for admin access. Must be Yes/No.";
		}

		$isSuperAdmin = (int)($_SESSION['U_GROUP_ID'] ?? 0) === 1;
		if (!$isSuperAdmin && in_array($adminAccess, ['0', '1'], true)) {
			if ($_group_id === 1) {
				$validationError = true;
				$validationErrorMessage[] = "Only super admins can modify the super admin group.";
			} elseif ($_group_id === 0 && $adminAccess === '1') {
				$validationError = true;
				$validationErrorMessage[] = "Only super admins can create groups with admin access.";
			} elseif ($_group_id > 0) {
				$existingGroupResult = $DB_SECURE->query(
					"SELECT group_id, admin_access FROM ".DB_TBL_GROUPS." WHERE group_id = ? LIMIT 1",
					[$_group_id],
					"i"
				);
				$existingGroup = $existingGroupResult->findOne();
				if (!$existingGroup) {
					$validationError = true;
					$validationErrorMessage[] = "User group not found.";
				} elseif ((int)$existingGroup['admin_access'] !== (int)$adminAccess) {
					$validationError = true;
					$validationErrorMessage[] = "Only super admins can change group admin access.";
				}
			}
		}

		// Tools access validation
		if (!empty($toolsAccess)) {
			foreach ($toolsAccess as $tool) {
				if (!preg_match("/^\d+$/", $tool)) {
					$validationError = true;
					$validationErrorMessage[] = "Invalid tools ID. Please select from the list.";
					break;
				}
			}
		}

		if($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			
			$Session->AssignMessage("<ol>" . implode("", $errorListHtml) ."</ol>");
			
			$queryParams = [
				"do" => "users_groups"
			];
			if((int)$_group_id > 0){
				$queryParams['id'] = $_group_id;
				
				html_send_header( http_get_link('system',array( 'do'=>'users_groups_form', 'id'=>$_group_id )) );
			}
			else {
				html_send_header( http_get_link('system',array( 'do'=>'users_groups_form' )) );
			}
			
			return true;
		}

		#build preferences array
		$preferences = array();
		
		#tools_access
		$preferences['tools_access'] = implode(',',$toolsAccess);
		
		//-------------------------------
		//  Prepare database array
		//-------------------------------
		$_sql_ary = array(
			'name'						=> (string)$groupName,
			'admin_access'				=> (int)$adminAccess,
			'preferences'				=> json_encode($preferences),
			'description'				=> (string)$groupDescription,
		);				

		//-------------------------------
		//  Adding new user group to database
		//-------------------------------			
		if ($_group_id == 0) {
		
			//check if group name already exist
			$existing_group = app_groups_data(null,['query' => 'name = ?', 'queryParams' => [$vars['name']], 'queryParamsType' => 's']);
			
			if ($existing_group!==false) {
				$_message = sprintf(
					string_get_word('User Group <i><b>%s</b></i> already exists.'),
					htmlspecialchars((string)$vars['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
				);
				$_audit = $_sql_ary;			
				system_set_audit( string_get_word( 'Add New User Group Failed.  Group already exists.' ), $_audit );
			}
			else {
				$build_insert_result = $DB_old->sql_build_array_secure('INSERT', 'groups', $_sql_ary);

				#sanitize preferences json object values
				$_sanitized_preferences = sanitize_input($preferences);
				$build_insert_result['queryParams'][2] = json_encode($_sanitized_preferences);

				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);			

				$_message = sprintf(
					string_get_word('User Group <b>%s</b> has been added.'),
					htmlspecialchars((string)$vars['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
				);
				$_audit = $_sql_ary;			
				system_set_audit( string_get_word( 'New User Group Added' ), $_audit );
			}
		}
		//-------------------------------
		//	Updating existing user group
		//-------------------------------
		else {
			
			//Updating groups table
			$build_update_result = $DB_old->sql_build_array_secure('UPDATE', 'groups', $_sql_ary);

			// Adding the WHERE clause
			$build_update_result['query'] .= " WHERE group_id = ?";
			$build_update_result['queryParams'][] = (int)$_group_id;
			$build_update_result['queryParamsType'] .= "i";

			$DB_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);
			
			//--------------------------------
			//  Printing the system message
			//--------------------------------
			$_message = sprintf(
				string_get_word('User Group <b>%s</b> has been updated.'),
				htmlspecialchars((string)$vars['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
			);

			$_audit = $_sql_ary;
			system_set_audit( string_get_word( 'User Group Updated' ), $_audit );							
		}			
		
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Main();
			else
				html_send_header( http_get_link('system',array( 'do'=>'users_groups' )) );
			return true;
		}
		return true;
	}

	private function Config_Save(){
		global $DB_SECURE, $Session;

		if (!validate_csrf_token($_POST['token'] ?? '')) {
			$Session->AssignMessage("Page token expired. Please try again.");
			html_send_header(http_get_link('system'));
			return true;
		}

		$check_recaptcha = isset($_POST['check_recaptcha']) ? (int)$_POST['check_recaptcha'] : 0;
		$site_application_version = isset($_POST['site_application_version']) ? trim($_POST['site_application_version']) : '';

		$updates = [];
		$messages = [];

		// Update check_recaptcha
		$sqlUPDATE = "
			UPDATE " . DB_TBL_CONFIGURATION . "
			SET configvalue = ?
			WHERE configname = ?
		";

		$result = $DB_SECURE->query(
			$sqlUPDATE,
			[$check_recaptcha, 'check_recaptcha'],
			"is"
		);

		if ($result) {
			$messages[] = $check_recaptcha == 1 ? 'reCAPTCHA check enabled.' : 'reCAPTCHA check disabled.';
			$updates['check_recaptcha'] = $check_recaptcha;
		} else {
			$messages[] = 'Failed to update reCAPTCHA check.';
		}

		// Update site_application_version
		if (!empty($site_application_version)) {
			$result = $DB_SECURE->query(
				$sqlUPDATE,
				[$site_application_version, 'site_application_version'],
				"ss"
			);

			if ($result) {
				$messages[] = 'Application version updated.';
				$updates['site_application_version'] = $site_application_version;
			} else {
				$messages[] = 'Failed to update application version.';
			}
		}

		system_set_audit(string_get_word('Configuration Updated'), $updates);
		$Session->AssignMessage(implode(' ', $messages));
		html_send_header(http_get_link('system'));
		return true;
	}
}
?>