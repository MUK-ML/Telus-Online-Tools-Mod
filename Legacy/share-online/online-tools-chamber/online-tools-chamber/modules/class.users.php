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
			case('save'):
				$this->Save();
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
		global $data_users,$data_users_groups,$data_modules;
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'users',
			_Q_VAR_ACTION		=> ''
		);
		$_filter_control = ( (string)http_get_var('filter') === 'true' ) ? true : false;

		/**
		* Get / Set defaults
		* We try to get all the defaults here, filtering etc from the database. 
		* If a filter has been set manually, it will be taken as top priority
		* Set filter_control to TRUE as we want to filter out the data
		*/
		if( (int)$preferences['users_filters']['group'] > 0 && !$_filter_control )
		{
			$_filter_control = true;
			http_set_var( 'filter-group', (int)$preferences['users_filters']['group'] );
		}

		#Set the condition for the filter dropdowns later on....
		$_sql_where_filter = $_sql_where;

		$whereClause = [];
		$queryParams = [];
		$queryParamsType = "";


		#More filtering.. did we set any filter?
		if( $_filter_control )
		{
			if( (int)http_get_var('filter-group') > 0 )
			{
				$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'g.group_id = ' . (int)http_get_var('filter-group');
				$whereClause[] = ((!empty($whereClause))? "AND " : "") . "g.group_id = ?";
				$queryParams[] = (int)http_get_var('filter-group');
				$queryParamsType .= "i";
			}
		}
		#Do we have a search term?
		$_search_query = trim( http_get_var( _Q_VAR_SEARCHBOX ) );
		if( $_search_query != '' ){
			$_search_query_set = '[[:<:]]'.str_replace(' ',"[[:>:]]|[[:<:]]",$_search_query).'[[:>:]]';
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . "firstname REGEXP '". $_search_query_set ."' OR lastname REGEXP '". $_search_query_set ."' OR g.name='". $_search_query ."'";
			$whereClause[] = ((!empty($whereClause))? " AND " : "") . "(firstname LIKE ? OR lastname LIKE ? OR g.name = ?)";
			$queryParams[] = "%{$_search_query}%";
			$queryParams[] = "%{$_search_query}%";
			$queryParams[] = $_search_query;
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

		$_total_users = app_users_data( -1,$where_clause );

		$data_users = ( (int)$_total_users > 0 ) ? app_users_data( null,$where_clause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) : null;	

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
		#get modules names
		$data_modules = app_modules_data(null);
		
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
		global $data_users, $data_modules;
		global $dropdown;

		# For users form template
		$dropdown['yes_no'] = app_yes_no_option();
		$dropdown['data_groups'] = app_groups_data( null,'','','name');
		$data_users = app_users_data(http_get_var('id'));
		$data_users['preferences'] = json_decode($data_users['preferences'],true);
		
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
	
	/*
	* Function Save()
	* Saving the users form. Either a new user will be created or an existing user will be updated.
	* @param none
	* @Return none. users form will be saved.
	*/	
	private function Save(){
		global $DB,$DB_old,$DB_SECURE,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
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
		$_data_user['preferences'] = json_decode($_data_user['preferences'],true);
		$_data_user['preferences']['system_picture'] = $_data_user['preferences']['system_picture']==""?"":$_data_user['preferences']['system_picture'];
		$_data_user['preferences']['language'] = $_data_user['preferences']['language']==null?(int)config_load('site_language'):$_data_user['preferences']['language'];
		$_data_user['preferences']['results_per_page'] = $_data_user['preferences']['results_per_page']==null?config_load('default_record_limit'):$_data_user['preferences']['results_per_page'];
		
		//Sorting arrays		
		ksort($_data_user['preferences']);

		//-------------------------------
		//  Prepare database array
		//-------------------------------

		$validationError = false;
		$validationErrorMessage = [];

		// INPUT VALIDATION		
		if(!preg_match("/^[a-zA-Z]+([ '-][a-zA-Z]+)*$/", $vars['firstname'])) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid first name. Only alphabets, spaces, hyphens, and apostrophes are allowed.";
		}
		
		if(!preg_match("/^[a-zA-Z]+([ '-][a-zA-Z]+)*$/", $vars['lastname'])) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid last name. Only alphabets, spaces, hyphens, and apostrophes are allowed";
		}
		
		if(!filter_var((string)$vars['email'], FILTER_VALIDATE_EMAIL)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid email address.";
		}
		
		if(!in_array((int)$vars['enabled'], [0, 1], true)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid selection for account enabled. Must be Yes/No.";
		}

		if(!ctype_digit($vars['group'])) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid user group selection. Please choose a group from the drop down list.";
		}
		
		if(!in_array((int)$vars['admin'], [0, 1], true)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid selection for admin access. Must be Yes/No.";
		}
		
		if(!in_array((int)$vars['admin_email'], [0, 1], true)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid selection for admin email access. Must be Yes/No.";
		}

		if($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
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

		$_sql_ary = array(
			'group_id'							=> (int)$vars['group'],
			'firstname'							=> (string)$vars['firstname'],
			'lastname'							=> (string)$vars['lastname'],
			'enabled'								=> (int)$vars['enabled'],
			'email'									=> (String)$vars['email'],
			'last_activity'					=> $_data_user['last_activity'] == ""? 0 : (int)$_data_user['last_activity'],
			'last_real_activity'		=> $_data_user['last_real_activity'] == ""? 0 : (int)$_data_user['last_real_activity'],
			'preferences'						=> ($_user_id == 0? '' : json_encode($_data_user['preferences'])),	
			'admin_access'					=> (int)$vars['admin'],
			'admin_email'						=> (int)$vars['admin_email'],
		);			

		//-------------------------------
		//  Adding new user to database
		//-------------------------------			
		if ($_user_id == 0) {
			//check if the email address is already being used for one of the existing user
			$row = $this->findUserByEmail($vars['email'],$DB_SECURE);
						
			if (!$row) {	//new email address, continue with account creation		
				
				$_sql_ary['preferences']='{"system_picture":"","results_per_page":20,"language":"en"}';
				//$DB->sql_transaction('begin');
				$built_result = $DB_old->sql_build_array_secure("INSERT", "users", $_sql_ary);
				
				#do not sanitize preferences object in json format
				$built_result['queryParams'][7] = $_sql_ary['preferences'];
				
				$DB_SECURE->query($built_result['query'], $built_result['queryParams'], $built_result['queryParamsType']);		

				//Getting the user data (for the id) after inserting a new user
				$where_clause = [
					"query" => "email = ?",
					"queryParams" => [(string)$_sql_ary['email']],
					"queryParamsType" => "s"
				];
				$_new_data = reset(app_users_data(null, $where_clause));

				$_message = sprintf( string_get_word('User <b>%s</b> has been added.'), htmlspecialchars((string)($_sql_ary['firstname']." ".$_sql_ary['lastname']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
				$_audit = $_sql_ary;			
				system_set_audit( string_get_word( 'New User Added' ), $_audit );	
				
				//check Single Login and look for existing user account with matching email address
				$_link_result = $this->linkSingleLoginAccount($_sql_ary['email'],$_SESSION['U_SINGLE_LOGIN_SITE_ID']);	

				$_message .= "<br/>".$_link_result;
			}
			else {
				//email is already being used in one of the existing user account
				$Session->AssignMessage(sprintf( string_get_word('Email address <b>%s</b> already used for user <b>%s</b>.'), htmlspecialchars((string)$_sql_ary['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), htmlspecialchars((string)($row['firstname'].' '.$row['lastname']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')));
				$queryParams = [
					"do" => "form"
				];

				html_send_header( http_get_link('users', $queryParams));
				return true;				
			}
		}
		//-------------------------------
		//	Updating existing user
		//-------------------------------
		else {
			//check if the email address is already being used on another existing user account
			$row = $this->findUserByEmail($vars['email'],$DB_SECURE);
			if (!$row OR $row['user_id']==$_user_id) {	//email check passed, continue with account update
				$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "users", $_sql_ary);
				
				#do not sanitize preferences object in json format
				$build_update_result['queryParams'][7] = $_sql_ary['preferences'];

				// Adding the WHERE clause
				$build_update_result['query'] .=  " WHERE user_id = ?";
				$build_update_result['queryParams'][] = (int)$_user_id;
				$build_update_result['queryParamsType'] .= "i";

				$DB_SECURE->query($build_update_result['query'], $build_update_result['queryParams'], $build_update_result['queryParamsType']);


				//--------------------------------
				//  Printing the system message
				//--------------------------------
				if ($pass_chg) {
					$_message = sprintf( string_get_word('User <b>%s</b> has been updated.'), htmlspecialchars((string)$_data_user['fullname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
				} else {
					$_message = sprintf( string_get_word('User <b>%s</b> has been updated.'), htmlspecialchars((string)$_data_user['fullname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') );
				}
				$_audit = $_sql_ary;
				system_set_audit( string_get_word( 'User Update' ), $_audit );		

				//check Single Login and look for existing user account with matching email address
				$_link_result = $this->linkSingleLoginAccount($_sql_ary['email'],$_SESSION['U_SINGLE_LOGIN_SITE_ID']);	

				$_message .= "<br/>".$_link_result;
			}
			else {	// duplicated email
				//email is already being used in one of the existing user account
				$Session->AssignMessage(sprintf( string_get_word('Update failed.  Email address <b>%s</b> already used for user <b>%s</b>.'), htmlspecialchars((string)$_sql_ary['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), htmlspecialchars((string)($row['firstname'].' '.$row['lastname']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')));
				$queryParams = [
					"do" => "form",
					"id" => $_user_id 
				];

				html_send_header( http_get_link('users', $queryParams));
				return true;	
			}			
		}	

		#update booking_request_recipients_user_id on configuration table
		app_update_admin_email_user_ids();

		#Unset
		unset( $_data_user );

		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Main();
			else
				html_send_header( http_get_link('users',array_merge( array( 'do'=>_Q_ACT_MAIN ),(array)$_http_qry_str) ) );
			return true;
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
				FROM " . DB_TBL_USERS . " AS u
				WHERE u.username = ?
			";
			
			$params = [trim($_name)];
			$paramTypes = "s";
			
			$result = $DB_SL_SECURE->query($query, $params, $paramTypes);
			$_row = $result->findOne();
			
			if (!$_row) {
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
	private function linkSingleLoginAccount($email, $site_id)
	{
		global $DB,$DB_old,$DB_SECURE,$DB_SL,$DB_SL_SECURE;	
		
		//Getting the user data (for the id) after inserting a new user
		$user_data = reset(app_users_data( null ,'email="'.$email.'"'));
		
		$site_user_id = $user_data['user_id'];

		#find SL user_id with matching email address from SL_db
		$rows = $this->findUserByEmail($email,$DB_SL_SECURE);
							
		#did we find a matching user account in single login?
		if ($rows==null) {	#no matching account. we will create account in Single Login
			$email_domain = strtolower(substr((string)$email, strrpos((string)$email, '@') + 1));
			if ($email_domain !== 'telus.com') {
				return 'This user is not a TELUS user, please contact Single Login administrator to create the account for this user in Single Login.';
			}

			#generate a username
			$_username = $this->getUsername($user_data['firstname'],$user_data['lastname']);
			
			#TELUS users use Single Login SSO and do not need a local secretword.
			$_secretword = null;
			
			//-------------------------------
			//  Prepare database array
			//-------------------------------
			$_sql_ary = array(
				'username'					=> $_username,
				'group_id'					=> 2,	#default to General Users
				'secretword'				=> $_secretword,
				'firstname'					=> (string)$user_data['firstname'],
				'lastname'					=> (string)$user_data['lastname'],
				'enabled'					=> 1,
				'attempts'					=> 0,
				'email'						=> (String)$email,
				'change_password'			=> ($_secretword==null)?0:1,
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
			
			#santitze preferences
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
			$newRow = $this->findUserByEmail($email,$DB_SL_SECURE);

			if (!$newRow) {
				$_result_msg = "Something went wrong.  Please contact Single Login Administrator";
			}
			else {
				//link account between single login and testline
				$_result_msg = $this->updateSingleLoginUserReference($newRow['user_id'], $site_id, $site_user_id);
				
				#if this is non-telus account.  we display user credentials.
				if ($_secretword != null) {
					$_result_msg .= "<br/><br/>Account created on Single Login.<br/>Username: ".$_username."<br/>Temporary Password: ".$_newpass;
				}
			}			
		}
		else { #if we found matching account, we update the SL users_references
			$_result_msg = $this->updateSingleLoginUserReference($rows['user_id'], $site_id, $site_user_id);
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
		global $DB,$DB_SECURE,$DB_SL,$DB_SL_SECURE;	
				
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
	 * find user from users table by email address
	 * @param string, db connection 
	 * @return arraay
	 */
	private function findUserByEmail($email,$target_DB) {
		//check if the email address is already being used for one of the existing user
		 $sqlSELECT = "
				SELECT u.*
				FROM " . DB_TBL_USERS . " AS u
				WHERE u.email = ?
		";
		
		$result = $target_DB->query($sqlSELECT, [$email], "s");
		$row = $result->findOne();
		
		return $row;
	}
}
?>