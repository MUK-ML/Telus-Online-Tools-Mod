<?php
/**
* @version $Id: class.users.php 70 2018-08-16 18:28:25Z x119808 $
* @package Inventory V2
* @subpackage	Modules
* Users module class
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
		1=>'fullname',
		2=>'email',
		3=>'group_name',
		4=>'enabled',
		5=>'total_devices',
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
	function __construct( $_load=true ){
		global $preferences;		
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do'); 
		#Load dictionaries
		$this->lang = file_load_dictionary( array('users'),$preferences['language'] );
		if( $_load ){
			#Get the action to execute
			switch( $this->action ){
				case(_Q_ACT_NEW): #New
				case(_Q_ACT_EDIT):#Edit
					$this->Form();
				break;
				case(_Q_ACT_SAVE):#Save
				case(_Q_ACT_MOD):#Modify
					$this->Save();
				break;
				case(_Q_ACT_DEL):#Delete
					$this->Delete();
				break;
				case(_Q_ACT_BATCH):#Batch
					$this->Batch();
				break;
				case('edit-batch'):#Edit batch
					$this->Edit();
				break;
				case('edit-batch-save'):#Edit batch Save
					$this->EditSave();
				break;
				default:
					$this->Main();
				break;
			}
		}else{
			# Just load the class
		}
	}
	/**
	 * Show the main page
	 * @return bool
	 */
	private function Main(){
		global $Session,$DB,$hiddens,$message,$preferences,$pagination;
		global $data_users,$data_groups;

		// Validation
		try {
			$validateData = $_POST;

			$checkForSQLInjectionChars = function($value) {
				if (preg_match("/['\";]|--|\/\*|\*\//", $value)) {
					return false;
				}
				return true;

			};

			$validationRules = [
				[
					'id' => 'search',
					'fieldName' => "Search Text",
					'rules' => [$checkForSQLInjectionChars],
					'errorMessage' => "Invalid characters in search input."
				],
				[
					'id' => 'search',
					'fieldName' => "Search Text",
					'rules' => ['no_script'],
					'errorMessage' => "No Script Tags Allowed."
				],
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('users',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('users',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}

		# Search condition
		$_search_box = sql_quick_search( http_get_var('search'),array( 'firstname','lastname','email','name',"fullnanme" ) );
		$whereClause = sql_quick_search_secure( http_get_var('search'), array( 'firstname','lastname','email','name',"concat(firstname,' ',lastname)" ) );

		#
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit		= (int)$preferences['results_per_page'];		
		$_sql_where		= ($_search_box)?$_search_box:'';		
		$_sql_sort 		= sql_get_order( 
			$this->_f_columns[$this->_f_default],
			$this->_f_columns,
			http_get_var(_Q_VAR_ORDER),
			$this->_f_order
		);
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$data_users 	= app_users_data( null,$whereClause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );
		$_total_users = app_users_data( -1,$whereClause );
		$data_groups 	= app_groups_data(null,null,null,null,null,null);
		# Hiddens for template
		$hiddens = array(
			'module' 	=> 'users',
			'do' 			=> 'main'
		);
		#Set pagination environment
		$pagination = html_pagination( 
			$_sql_offset,
			$_sql_limit,
			(int)$_total_users,
			(string)http_get_link(_MODULE_USERS,array( _Q_VAR_ORDER=>http_get_var(_Q_VAR_ORDER),_Q_VAR_SEARCHBOX=>urlencode( http_get_var(_Q_VAR_SEARCHBOX) )))
		);
		
		#generate new CSRF token
		create_csrf_token();
	
		# Set message
		$message = $Session->GetMessage();		
		# Set Title
		$Session->title = html_set_title(string_get_word('Users Page'));
		# Load module template
		template_load( 'users',false,$this);		
		system_garbage_collection();
		return true;		
	}
	/**
	 * Shows form page
	 * @return bool
	 */
	private function Form() {
    global $DB_SECURE, $Session, $hiddens, $message, $preferences;
    global $user, $groups, $data_special;
    
		// Validation
		try {
			$validateData = $_GET;

			$validationRules = [
				[
					'id' => 'id', 
					'fieldName' => 'User ID',
					'rules' => ['numeric'],
					'errorName' => 'Invalid user ID.'
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('users',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('users',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}

    $_sql_limit = 1;
    $_sql_where = '';
    
    # Get data if we are in edit mode
    if ($this->action === _Q_ACT_EDIT) {
        $_db_user_rs = app_users_data((int)http_get_var(_Q_VAR_ID));
        if (!$_db_user_rs) {
            $Session->SetMessage(string_get_word('system_error_no_id'));
            $this->Main();
            exit();
        }
        $_preferences = app_users_preferences(false, $_db_user_rs['preferences']);
        
        #Get users references
        $sql_query = "
					SELECT related_id
					FROM " . DB_TBL_USERS_REFERENCES . "
					WHERE ref_type = ? AND user_id = ?
					LIMIT 1";
        
        $sqlParams = [
            _REF_INVENTORY_SPECIAL,
            (int)http_get_var(_Q_VAR_ID)
        ];
        $sqlParamsType = "si";
        
        $result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
        $_user_references = $result->findOne();
        $_db_user_rs['special_inventory'] = $_user_references['related_id'] ?? null;
        unset($_user_references);
    }
    
    # Check for user's image
    $_user_picture = ($_preferences['system_picture'] ?? false) ? '../' . $_preferences['system_picture'] : html_get_template_image('user-blank.gif');
    $_user_picture = (!is_file($_user_picture)) ? html_get_template_image('user-blank.gif') : $_user_picture;
    
    #Fields default values
    http_set_vars($user, [
        'firstname'         => (string)($_db_user_rs['firstname'] ?? ''),
        'lastname'          => (string)($_db_user_rs['lastname'] ?? ''),
        'email'             => (string)($_db_user_rs['email'] ?? ''),
        'group'             => (int)($_db_user_rs['group_id'] ?? 0),
        'enabled'           => (int)($_db_user_rs['enabled'] ?? 0),
        'delivery'          => (int)($_db_user_rs['notifications'] ?? 0),
        'admin_access'      => (int)($_db_user_rs['admin_access'] ?? 0),
        'special_inventory' => (int)($_db_user_rs['special_inventory'] ?? 0),
        'picture'           => $_user_picture
    ]);
    
    # TODO Auto defaults
    global $vars;
    $user['enabled'] = (!isset($vars['enabled']) && ($this->action == _Q_ACT_SAVE || $this->action == _Q_ACT_NEW)) ? 'on' : $user['enabled'];
    $user['delivery'] = (!isset($vars['delivery']) && ($this->action == _Q_ACT_SAVE || $this->action == _Q_ACT_NEW)) ? 'on' : $user['delivery'];
    $user['admin_access'] = (!isset($vars['admin_access']) && ($this->action == _Q_ACT_SAVE || $this->action == _Q_ACT_NEW)) ? 'off' : $user['admin_access'];
    
    # Hiddens for template
    $hiddens = [
        _Q_VAR_MODULE    => _MODULE_USERS,
        _Q_VAR_ACTION    => (($this->action === _Q_ACT_NEW || $this->action === _Q_ACT_SAVE) ? _Q_ACT_SAVE : _Q_ACT_MOD),
        _Q_VAR_PAGE      => (int)http_get_var(_Q_VAR_PAGE),
        _Q_VAR_ID        => (int)http_get_var(_Q_VAR_ID),
        _Q_VAR_ORDER     => (string)http_get_var(_Q_VAR_ORDER),
        _Q_VAR_SEARCHBOX => urlencode((string)http_get_var(_Q_VAR_SEARCHBOX))
    ];
    
    $groups = app_groups_data(null, null, null, 'name');
    $data_special = app_special_inventory_data();
	
	#generate new CSRF token
	create_csrf_token();
    
    # Set message
    $message = $Session->GetMessage();
    
    # Load module template
    template_load('users.add');
    system_garbage_collection();
    return true;
}
	/**
	 * Save/Modify
	 * @return bool
	 */
	private function Save(){
		global $DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('users',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}

		// Validation
		try {
			$validateData = $_POST;

			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => "User ID",
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid user ID.'
				],
				[
					'id' => 'group',
					'fieldName' => "Group",
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'firstname',
					'fieldName' => "First Name",
					'rules' => ['/^[\p{L}\'\-]{1,}(?:[\s\-][\p{L}\'\-\s]{1,})*$/u'],
					'errorMessage' => 
						"Please enter a valid name. Examples:
							<ul>
								<li>Single name (John, Smith)</li>
								<li>With apostrophe (O'Connor)</li>
								<li>With hyphen (Jane-Smith)</li>
							</ul>",
					'mandatory' => true
				],
				[
					'id' => 'lastname',
					'fieldName' => "Last Name",
					'rules' => ['/^[\p{L}\'\-]{1,}(?:[\s\-][\p{L}\'\-\s]{1,})*$/u'],
					'errorMessage' => 
						"Please enter a valid name. Examples:
							<ul>
								<li>Single name (John, Smith)</li>
								<li>With apostrophe (O'Connor)</li>
								<li>With hyphen (Jane-Smith)</li>
							</ul>",
					'mandatory' => true
				],
				[
					'id' => 'email', 
					'fieldName' => "Email Address",
					'rules' => ['email'],
					'errorMessage' => 'Invalid email address.'
				],
				[
					'id' => 'enabled',
					'fieldName' => "Enable User Account",
					'rules' => ['/^on$/'],
					'errorMessage' => 'Invalid selection. It can be either enabled or disabled.'
				],
				[
					'id' => 'admin_access', 
					'fieldName' => "Grant Access to Admin Panel",
					'rules' => ['/^on$/'],
					'errorMessage' => 'Invalid selection. It can be either enabled or disabled.'
				],
				[
					'id' => 'delivery', 
					'fieldName' => "Enable Notification",
					'rules' => ['/^on$/'],
					'errorMessage' => 'Invalid selection. It can be either enabled or disabled.'
				],
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('users',array_merge( array( 'do'=> 'new' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('users',array_merge( array( 'do'=> 'new' )) ) );
			return true;
		}

		$message = '';
		$_success = true;
		$_return = _PAGE_MAIN;
		$_sql_limit = 1;
		$_sql_where = '';
		$_ctrl_pass = false;
		$_preferences = '';
		$_http_qry_str = array( 
			_Q_VAR_PAGE=>(int)http_get_var(_Q_VAR_PAGE),
			_Q_VAR_ORDER=>(string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX=>(string)http_get_var(_Q_VAR_SEARCHBOX)
		);

		# Data array
		$validate = array(
			array('n','group','users_form_error_group'),
			array('s','firstname','users_form_error_firstname'),
			array('s','lastname','users_form_error_lastname'),
			array('s','email','users_form_error_email'),
			array('m','email','users_form_error_email_format')
		);

		# Push ID if modifying
		if( $this->action==_Q_ACT_MOD ){
			array_push($validate, array( 'n',_Q_VAR_ID,'system_error_no_id' ) );
		}		
		# Auto defaults
		http_set_var('delivery', ( ( http_get_var('delivery')!='on' )?0:http_get_var('delivery') ) );
		http_set_var('enabled', ( ( http_get_var('enabled')!='on' )?0:http_get_var('enabled') ) );		
		http_set_var('admin_access', ( ( http_get_var('admin_access')!='on' )?0:http_get_var('admin_access') ) );		
		# Validate http post data
		if ( !http_validate_data( $validate ) ){
			$message = $Session->GetMessage();
			$_success = false;
			$_return = _PAGE_FORM;
		}

		#
		if( $_success ){
			#Check if an account under this [email] exists
			if( $message = $this->CheckExists( $this->action ) ){				
				$_success = false;
				$_return = _PAGE_FORM;
			}
		}
		#
		
		if( $_success ){
			#Set preferences
			$_preferences = array(
				'system_picture' => http_get_var('picture')
			);
			#Prepare for database
			$_sql_ary = array(
				'group_id' 				=> (int)http_get_var('group'),
				'firstname' 			=> (string)string_unclean_value( string_unclean_value_path( http_get_var('firstname') ) ),
				'lastname' 				=> (string)string_unclean_value( string_unclean_value_path( http_get_var('lastname') ) ),
				'email' 					=> (string)string_unclean_value( string_unclean_value_path(http_get_var('email')) ),
				'enabled' 				=> ( ( http_get_var('enabled')=='on' )?1:0 ),
				'last_activity'		=> 0,
				'preferences'			=> json_encode( $_preferences ),
				'notifications'		=> (int)(http_get_var('delivery')==='on'?1:0),
				'admin_access'		=> (int)(http_get_var('admin_access')==='on'?1:0)
			);			
			#
			if( $this->action==_Q_ACT_SAVE ){
				#Run SQL query
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", DB_TBL_USERS, $_sql_ary);
				$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
				);

				$_user_id = $DB_SECURE->getLastInsertId();
				$message = sprintf(string_get_word( 'users_message_added'),http_get_var('firstname').' '.http_get_var('lastname') );	

				//check Single Login and look for existing user account with matching email address
				$_link_result = $this->linkSingleLoginAccount($_sql_ary['email'],$_SESSION['U_SINGLE_LOGIN_SITE_ID']);	

				$message .= "<br/>".$_link_result;
			}elseif( $this->action==_Q_ACT_MOD ){
				#Run SQL query
				$build_update_result = $DB_old->sql_build_array_secure("UPDATE", DB_TBL_USERS, $_sql_ary);

				// Adding the WHERE clause
				$build_update_result['query'] .= " WHERE user_id = ?";
				$build_update_result['queryParams'][] = (int)http_get_var(_Q_VAR_ID);
				$build_update_result['queryParamsType'] .= "i";

				$DB_SECURE->query(
					$build_update_result['query'],
					$build_update_result['queryParams'],
					$build_update_result['queryParamsType']
				);
				#
				$_user_id = http_get_var(_Q_VAR_ID);
				$message = sprintf(string_get_word( 'users_message_modified'),http_get_var('firstname').' '.http_get_var('lastname') );
				
				//check Single Login and look for existing user account with matching email address
				$_link_result = $this->linkSingleLoginAccount($_sql_ary['email'],$_SESSION['U_SINGLE_LOGIN_SITE_ID']);	

				$message .= "<br/>".$_link_result;
			}
			#Rebuild tables
			sql_rebuild_tables( array( DB_TBL_CONFIGURATION,DB_TBL_USERS,DB_TBL_USERS_PASS_RECOVER,DB_TBL_AUDIT,DB_TBL_USERS_REFERENCES ) );
		}

		#Audit
		$_audit = array(
			(string)string_unclean_value( string_unclean_value_path(http_get_var('firstname')) ),
			(string)string_unclean_value( string_unclean_value_path(http_get_var('lastname')) ) ,
			(string)string_unclean_value( string_unclean_value_path(http_get_var('email')) )
		);
		system_set_audit( string_get_word( 'New user has been saved' ), $_audit );
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$message);
		}else{
			$Session->AssignMessage( $message );
			if( $_return == _PAGE_FORM )
				$this->Form();
			else
				html_send_header( http_get_link(_MODULE_USERS,array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	 * Delete
	 * @return bool
	 */
	private function Delete() {
    global $DB_SECURE, $Session;
	
		#do we have matching csrf token?
		if (!validate_csrf_token($_GET['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('users',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}
    
    $userId = $_GET["id"];
    
    // Validation
    if (!preg_match('/^\d+$/', $userId)) {
			http_response_code(400);
			echo json_encode([
				'status' => 'error',
				'message' => 'Invalid User ID.'
			]);
			exit;
    }

    $_success = true;
    $message = string_get_word('system_error_could_not_delete');
    
    #Validate HTTP post data
    if (!http_validate_data(array(
			array('n', _Q_VAR_ID, 'system_error_no_id')
    ))) {
			$message = $Session->GetMessage();
			$_success = false;
    }
    
    #Get record
    $_user = ($_success) ? app_users_data((int)http_get_var(_Q_VAR_ID)) : false;
    
    #Prevent deletion of "admin" user_error
    if ($_success) {
			if ((int)http_get_var(_Q_VAR_ID) === 1 || (string)$_user['user_id'] === 1) {
				$message = string_get_word('users_error_admin_account');
				$_success = false;
			}
    }
    
    #Proceed to delete record
    if ($_success) {
			#Migrate audit to history for this user
			$sql_query = "
				INSERT INTO " . DB_TBL_AUDIT_HISTORY . " 
				(fullname, module, date_original, action, description, ip_address, browser, date_created, keywords)
				SELECT ?, module, date_added, action, description, ip_address, browser, ?, keywords
				FROM " . DB_TBL_AUDIT . "
				WHERE user_id = ?";
					
			$sqlParams = [
				$_user['firstname'] . ' ' . $_user['lastname'],
				time(),
				(int)$_user['user_id']
			];
			$sqlParamsType = "ssi";
			
			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			
			#Delete audit table
			$sql_query = "
				DELETE FROM " . DB_TBL_AUDIT . "
				WHERE user_id = ?";
					
			$sqlParams = [
				(int)$_user['user_id']
			];
			$sqlParamsType = "i";
			
			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			
			#Delete users table
			$sql_query = "
				DELETE FROM " . DB_TBL_USERS . "
				WHERE user_id = ?";
					
			$sqlParams = [
				(int)$_user['user_id']
			];
			$sqlParamsType = "i";
			
			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			
			$message = sprintf(string_get_word('User <em>%s</em> has been deleted from the database.'), $_user['fullname']);
			
			#Rebuild tables
			sql_rebuild_tables(array(
				DB_TBL_CONFIGURATION,
				DB_TBL_USERS,
				DB_TBL_USERS_PASS_RECOVER,
				DB_TBL_AUDIT,
				DB_TBL_USERS_REFERENCES
			));
    }
    
    #Audit
    $_audit = array(
			(string)$_user['firstname'],
			(string)$_user['lastname'],
			(string)date_human_readable($_user['lastactivity']),
    );
    system_set_audit(string_get_word('User has been deleted'), $_audit);
    
    #
    if ((bool)http_get_var(_Q_VAR_AJAX)) {
			http_json_return($_success, $message);
    } else {
			$Session->AssignMessage($message);
			html_send_header(http_get_link(_MODULE_USERS, array_merge(array('do' => _Q_ACT_MAIN), (array)$http_qry_str)));
			return false;
    }
    exit();
	}
	/**
	 * Do batch actions like delete, edit, etc
	 * @return bool
	 */
	private function Batch() {
    global $DB_SECURE, $Session, $cache;
	
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('users',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}
    
    // Validation
    try {
			$validateData = $_POST;

			$validateNumericArray = function($array) {
				foreach ($array as $value) {
					if (!is_numeric($value)) {
						return false;
					}
				}
				return true;
			};

			$validationRules = [
				[
					'id' => 'sel-all',
					'fieldName' => 'User IDs',
					'rules' => [$validateNumericArray],
					'errorMessage' => 'Invalid user ID'
				],
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('users',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('users',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}

    $_success = true;
    $message = string_get_word('system_error_could_not_batch');
    $http_qry_str = array(_Q_VAR_PAGE => 0, _Q_VAR_ORDER => (string)http_get_var(_Q_VAR_ORDER));
    $tasks = array('delete', 'disable');
    $array_selected = array();
    $total_deleted = 0;
    $_total = 0;

    #Check if task exists
    if (!in_array(http_get_var(_Q_VAR_TASK), $tasks)) {
			trigger_error(string_get_word('system_error_batch_action_not_found'), E_USER_ERROR);
			$message = string_get_word('system_error_batch_action_not_found');
			$_success = false;
    }

    #Validate HTTP post data
    if (!http_validate_data(array(
			array('a', 'sel-all', 'system_error_none_selected')
    ))) {
			$message = $Session->GetMessage();
			$_success = false;
    }

    #Choose case depending on task
    if ($_success) {
			#Selected items            
			$array_selected = array_values(http_get_var('sel-all'));

			switch (http_get_var(_Q_VAR_TASK)) {
				case('disable'): #Proceed to disable user accounts
					#for each user id
					foreach ($array_selected as $_id) {
						if ($_id <= 1) continue; #Prevents admin user to be deleted

						#Update user table
						$sql_query = "
							UPDATE " . DB_TBL_USERS . "
							SET enabled = !enabled 
							WHERE user_id > 1 AND user_id = ?";

						$sqlParams = [(int)$_id];
						$sqlParamsType = "i";

						$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);

						#Sum total rows updated
						$_total++;
					}
					#Rebuild tables
					sql_rebuild_tables(array(DB_TBL_USERS));

					$message = sprintf(string_get_word('A total of %s user(s) have been updated'), $_total);
					break;
			}
    }

    system_set_audit(string_get_word('Batch process for users triggered'));

    if ((bool)http_get_var(_Q_VAR_AJAX)) {
			http_json_return($_success, $message);
    } else {
			$Session->AssignMessage($message);
			html_send_header(http_get_link(_MODULE_USERS, array_merge(array('do' => _Q_ACT_MAIN), (array)$http_qry_str)));
			return false;
    }
    exit();
	}
	/**
	 * Search if an user exists on the database, the condition is diferent if we need to save a new user or modify one
	 * @return bool false if user exists or any other validation
	 * @param string Action [save|modify]
	 */
	protected function CheckExists($action) {
    global $DB_SECURE;
    
    if (empty($action) && $action != _Q_ACT_SAVE && $action != _Q_ACT_MOD) {
			trigger_error("There is no action defined, please contact the System Administrator", E_USER_ERROR);
    }
	$validate = array();
    #Allow email duplication?
    if (!config_load('users_allow_email_duplication')) {
			array_push($validate, array('email', 'email', 'Email already exist.'));
    }
    
    #Search every existent validation
    foreach ($validate as $k => $props) {
			#Define
			$field = $props[0];
			$post = trim(http_get_var($props[1]));
			$msg = string_get_word($props[2]);
			
			$sql_query = "
				SELECT user_id, {$field}
				FROM " . DB_TBL_USERS . "
				WHERE {$field} = ?";
			
			$sqlParams = [$post];
			$sqlParamsType = "s";
			
			$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			$row = $result->findOne();
			
			if ($action == _Q_ACT_SAVE) {
				if (strtolower(trim($row[$field])) == strtolower($post) && !empty($row[$field])) {
					return $msg;
				}
			} elseif ($action == _Q_ACT_MOD) {
				if (strtolower(trim($row[$field])) == strtolower($post) && 
					(int)http_get_var(_Q_VAR_ID) != $row['user_id'] && 
					!empty($row[$field])) {
					return $msg;
				}
			}
    }
	return false;
}
	/**
	 * Edit multiple
	 * @return bool
	 */
	private function Edit(){
		global $DB,$DB_old,$Session,$hiddens,$message,$preferences;
		global $data_users,$data_groups,$data_special;
		
		#Fields default values
		http_set_vars( $data_asset,
			array(
				'vendor_id'							=> (string)$_db_source['vendor_id'],
				'model_id'							=> (string)$_db_source['model_id'],
				'date_received'					=> (string)$_db_source['date_received'],
				'software_release'			=> (string)$_db_source['software_release'],
				'special_inventory_id'	=> (string)$_db_source['special_inventory_id'],
				'comments'							=> (string)$_db_source['comments'],
				'users_list'						=> (string)$_db_source['users_list']
			)
		);
		#
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'users',
			_Q_VAR_ACTION		=> 'edit-batch-save',			
			_Q_VAR_PAGE			=> (int)http_get_var(_Q_VAR_PAGE),			
			_Q_VAR_ID 				=> (int)http_get_var(_Q_VAR_ID),
			_Q_VAR_ORDER			=> (string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX	=> (string)urlencode(http_get_var(_Q_VAR_SEARCHBOX)),
			'users_list'		=> ''
		);
		# Search users info
		$_list = (int)http_get_var('id')>0?array( (int)http_get_var('id') ):http_get_var('sel-all');
		if( is_array( $_list ) ){
			$_sql_where 	= $DB_old->sql_in_set( 'user_id',$_list );
			$_sql_where  .= "";
			$whereClause = $DB_old->sql_in_set_secure('user_id',$_list);
			$data_users 	= app_users_data(null,$whereClause,null,'fullname');
		}else{
			$_sql_where  = "";
			$data_users= null;
		}
		#
		$data_groups 	= app_groups_data(null,null,null,'name');
		$data_special = app_special_inventory_data();	
		
		#generate new CSRF token
		create_csrf_token();
	
		# Set message
		$message = $Session->GetMessage();		
		# Load module template
		template_load( 'users.edit' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Save Edit batch information
	 * @return bool
	 */
	private function EditSave(){
		global $DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('users',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}

		// Validation
    try {
			$validateData = $_POST;

			$validateNumericArray = function($array) {
				foreach ($array as $value) {
					if (!is_numeric($value)) {
						return false;
					}
				}
				return true;
			};

			$validationRules = [
				[
					'id' => 'users_list',
					'fieldName' => 'User IDs',
					'rules' => [$validateNumericArray],
					'errorMessage' => 'Invalid user IDs'
				],
				[
					'id' => 'group',
					'fieldName' => "Group",
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'status',
					'fieldName' => "Enable User Account",
					'rules' => ['/^(true|false)$/'],
					'errorMessage' => 'Invalid selection. It can be either enabled or disabled.'
				],
				[
					'id' => 'delivery', 
					'fieldName' => "Notifications",
					'rules' => ['/^(true|false)$/'],
					'errorMessage' => 'Invalid selection. It can be either enabled or disabled.'
				],
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('users',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('users',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}

		$_message = '';
		$_success = true;
		$_return = _PAGE_MAIN;
		$_sql_limit = 1;
		$_sql_where = '';
		$_ctrl_pass = false;
		$_preferences = '';
		$_data_model 	= null;
		$_http_qry_str = array( 
			_Q_VAR_PAGE=>(int)http_get_var(_Q_VAR_PAGE),
			_Q_VAR_ORDER=>(string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX=>(string)http_get_var(_Q_VAR_SEARCHBOX)
		);
		# Transform necessary data
		# Data array
		$validate = array(
			array('s','users_list','Please add at least one user to the list')
		);
		# Validate http post data
		if ( !http_validate_data( $validate ) ){
			$message = $Session->GetMessage();
			$_success = false;
			$_return = _PAGE_FORM;
		}
		#
		if( $_success ){			
			# Convert assets to array and valid information
			$_list = array_filter( explode( '|',http_get_var('users_list') ) );
			if( is_array($_list) ){				
				$_sql_where 	= $DB_old->sql_in_set( 'user_id',array_map ('intval', $_list) );
				$whereClause 	= $DB_old->sql_in_set_secure( 'user_id',array_map ('intval', $_list) );
				$_data_users = app_users_data(null,$whereClause,null);
			}else{
				$_success = false;
			}
		}
		#
		if( $_success ){
			foreach( $_data_users as $_id => $_data ){
				$_save = false;
				$_save_special = false;
				$_update_data_main[ (int)$_data['user_id'] ] = array( );				
				/* Group */
				if( (string)http_get_var( 'group_null' ) === 'true' ){
					$_update_data_main[ (int)$_data['user_id'] ]['group_id'] = NULL;
					$_save = true;
				}elseif( (int)http_get_var( 'group' ) > 0 ){
					$_update_data_main[ (int)$_data['user_id'] ]['group_id'] = (int)http_get_var('group');
					$_save = true;
				}else{
				}
				/* notifications */
				if( http_get_var('delivery') != '' ){
					$_update_data_main[ (int)$_data['user_id'] ]['notifications'] = (string)http_get_var('delivery')=='true'?1:0;
					$_save = true;
				}
				/* status */
				if( http_get_var('status') != '' ){
					$_update_data_main[ (int)$_data['user_id'] ]['enabled'] = (string)http_get_var('status')=='true'?1:0;
					$_save = true;
				}
				/* For later use (special inventory) */
				if( http_get_var('special_inventory') != '' ){
					$_update_data_special[ (int)$_data['user_id'] ] = (int)http_get_var('special_inventory');
					$_save_special = true;
				}
				if( !$_save ) $_update_data_main = null;				
				if( !$_save_special ) $_update_data_special = null;				
			}
			#Update users table
			foreach( $_update_data_main as $_id => $_sql_ary ){
				$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "users", $_sql_ary);

				// Adding the WHERE clause
				$build_update_result['query'] .= " WHERE user_id = ?";
				$build_update_result['queryParams'][] = (int)$_id;
				$build_update_result['queryParamsType'] .= "i";

				$DB_SECURE->query(
					$build_update_result['query'],
					$build_update_result['queryParams'],
					$build_update_result['queryParamsType']
				);
			}
			#reference table
			$_sql_ary = array();
			if (!empty($_update_data_special)) {
				$placeholders = implode(",", array_fill(0, count(array_keys($_update_data_special)), '?'));

				$sql_query = "
					DELETE FROM " . DB_TBL_USERS_REFERENCES . "
					WHERE ref_type = ? 
					AND user_id IN ($placeholders)";

				$sqlParams = array_merge(
					[_REF_INVENTORY_SPECIAL],
					array_keys($_update_data_special)
				);

				$sqlParamsType = "s" . str_repeat("i", count(array_keys($_update_data_special)));

				$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			}
			#Inset users references
			foreach( $_update_data_special as $_id => $_value ){				
				$_sql_ary = array(
					'ref_type' 		=> (string)_REF_INVENTORY_SPECIAL,
					'user_id' 		=> (int)$_id,
					'related_id'	=> (int)$_value
				);	
				#Run SQL query
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", DB_TBL_USERS_REFERENCES, $_sql_ary);

				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);
			}		
			$_message = string_get_word( 'Users have been updated.' );
			# Rebuild tables
			sql_rebuild_tables( array( DB_TBL_USERS,DB_TBL_USERS_REFERENCES ) );
		}
		#Audit
		$_audit = array(			
			(string)( str_replace('|',' ',http_get_var('users_list') ) )
		);
		system_set_audit( string_get_word( 'Users(s) have been updated' ), $_audit );
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Form();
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
			#generate a username
			$_username = $this->getUsername($user_data['firstname'],$user_data['lastname']);
			
			#if TELUS user.  we do not need a secretword because user will use TELUS SSO Login
			if (strtolower(substr($email, strpos($email, "@") + 1)) === 'telus.com' ) {
				$_secretword = null;
			}
			else {
				#generate a secretword and force user to change password after Login
				#Generate the password based on input/random
				
				include_once('class.passwordValidator.php');
				$Password = new PasswordValidator($_SESSION['U_USER_ID'], $_SESSION['U_FULL_NAME']);
				$_password_success = false;
				while(!$_password_success) {
					$_newpass = $this->generate_secure_password(12);
					$result = $Password->validatePassword($_newpass);
					if(!$result['policy_all_valid']){
						$_message = $Password->getErrorMessage();
						$_password_success = false;
					}
					else {
						$_password_success = true;
					}
				}
				$_secretword = password_hash($_newpass, PASSWORD_DEFAULT);
			}
			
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