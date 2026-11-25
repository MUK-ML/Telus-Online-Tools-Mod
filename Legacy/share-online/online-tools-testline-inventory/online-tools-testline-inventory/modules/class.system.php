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
	var $_f_columns_sim_assignments = array(
		1=>'iccid',
		2=>'msisdn',
		3=>'imsi',
		4=>'b.ban',
		5=>'sim_status',
		6=>'sim_type_name',
		7=>'requestor',
		8=>'current_user_fullname',
		9=>'vip',
		10=>'project',
		11=>'expire_date',
	);
	var $_f_columns_user_group = array(
		1=>'name',
	);
	var $_f_columns_ban = array(
		1=>'ban',
		2=>'carrier_name',
		3=>'user',
		4=>'type',
		5=>'enabled',
	);
	/**
	*
	*/
	var $_f_default = 1;
	/**
	 * @var string Default sort order
	*/
	public $_f_order = SQL_ASC;
	/**
	 * @var string Active module name
	 */
	public $module = '';
	/**
	 * @var string Active action name
	 */
	public $action = '';
	/**
	 * @var array Loaded language dictionary
	 */
	public $lang = [];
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
			case('user_group'):
				$this->User_Group();
			break;		
			case('user_group_form'):
				$this->User_Group_Form();
			break;	
			case('user_group_save'):
				$this->User_Group_Save();
			break;
			case('ban'):
				$this->Ban();
			break;	
			case('ban_form'):
				$this->Ban_Form();
			break;	
			case('ban_save'):
				$this->Ban_Save();
			break;
			case('sim_assignments'):
				$this->SIM_Assignments();
			break;
			case('sim_assignment_form'):
				$this->SIM_Assignment_Form();
			break;
			case('sim_assignment_form_save'):
				$this->SIM_Assignment_Form_Save();
			break;
			case('sim_assignment_bulk_action_save'):
				$this->SIM_Assignment_Bulk_Action_Save();
			break;
			case('sim_assignment_edit_group'):
				$this->SIM_Assignment_Edit_Group();
			break;
			case('sim_assignment_edit_group_form_save'):
				$this->SIM_Assignment_Edit_Group_Form_Save();
			break;
			case('sim_assignment_export'):
				$this->SIM_Assignment_Export();
			break;	
			case('sim_assignment_clone'):
				$this->SIM_Assignment_Clone();
			break;		
			case('sim_assignment_change_sim'):
				$this->SIM_Assignment_Change_SIM();
			break;	
			case('system_change_sim_expiry_range'):
				$this->SIM_Expiry_Range_Change();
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
		
		#get active/inactive count for each system table
		$data_tables['user_group'] = app_groups_data(-1);
		$data_tables['users']['active'] = app_users_data(-1,"u.enabled=1");
		$data_tables['users']['inactive'] = app_users_data(-1,"u.enabled=0");
		$data_tables['ban']['active'] = app_bans_data(-1,["query" => ["b.enabled = ?"], "queryParams" => [1], "queryParamsType" => "i"]);
		$data_tables['ban']['inactive'] = app_bans_data(-1,["query" => ["b.enabled = ?"], "queryParams" => [0], "queryParamsType" => "i"]);

		$today = date("Y-m-d");
		$today = DateTime::createFromFormat('Y-m-d', $today);
		$_today_string = $today->format("Y-m-d");		
		
		#sim assignments
		##active
		$whereClauseArray = [
			"query" => ['s.sim_status = ?'],
			"queryParams" => ["active"],
			"queryParamsType" => "s"
		];
		$_sim_assignments = app_get_sim_assignments(null,$whereClauseArray);
		$data_tables['sim_assignments']['active'] = ($_sim_assignments==false?0:count($_sim_assignments));
		
		##active POSTPAID
		$whereClauseArray = [
			"query" => ['s.sim_status = ?', 's.sim_category = ?'],
			"queryParams" => ["active", "POSTPAID"],
			"queryParamsType" => "ss"
		];
		$_sim_assignments = app_get_sim_assignments(null,$whereClauseArray);
		$data_tables['sim_assignments']['active_postpaid'] = ($_sim_assignments==false?0:count($_sim_assignments));
		
		##active Jasper
		$whereClauseArray = [
			"query" => ['s.sim_status = ?', 's.sim_category = ?'],
			"queryParams" => ["active", "Jasper"],
			"queryParamsType" => "ss"
		];
		$_sim_assignments = app_get_sim_assignments(null,$whereClauseArray);
		$data_tables['sim_assignments']['active_jasper'] = ($_sim_assignments==false?0:count($_sim_assignments));
		
		##active Lab
		$whereClauseArray = [
			"query" => ['s.sim_status = ?', 's.sim_category = ?'],
			"queryParams" => ["active", "Lab"],
			"queryParamsType" => "ss"
		];
		$_sim_assignments = app_get_sim_assignments(null,$whereClauseArray);
		$data_tables['sim_assignments']['active_lab'] = ($_sim_assignments==false?0:count($_sim_assignments));
		
		##active Prepaid MVNOs
		$whereClauseArray = [
			"query" => ['s.sim_status = ?', 's.sim_category = ?'],
			"queryParams" => ["active", "Prepaid_MVNOs"],
			"queryParamsType" => "ss"
		];
		$_sim_assignments = app_get_sim_assignments(null,$whereClauseArray);
		$data_tables['sim_assignments']['active_prepaid_mvnos'] = ($_sim_assignments==false?0:count($_sim_assignments));
		
		##suspended
		$whereClauseArray = [
			"query" => ['s.sim_status = ?'],
			"queryParams" => ["suspended"],
			"queryParamsType" => "s"
		];
		$_sim_assignments = app_get_sim_assignments(null,$whereClauseArray);
		$data_tables['sim_assignments']['suspended'] = ($_sim_assignments==false?0:count($_sim_assignments));
		
		##suspended POSTPAID
		$whereClauseArray = [
			"query" => ['s.sim_status = ?', 's.sim_category = ?'],
			"queryParams" => ["suspended", "POSTPAID"],
			"queryParamsType" => "ss"
		];
		$_sim_assignments = app_get_sim_assignments(null,$whereClauseArray);
		$data_tables['sim_assignments']['suspended_postpaid'] = ($_sim_assignments==false?0:count($_sim_assignments));
		
		##suspended Jasper
		$whereClauseArray = [
			"query" => ['s.sim_status = ?', 's.sim_category = ?'],
			"queryParams" => ["suspended", "Jasper"],
			"queryParamsType" => "ss"
		];
		$_sim_assignments = app_get_sim_assignments(null,$whereClauseArray);
		$data_tables['sim_assignments']['suspended_jasper'] = ($_sim_assignments==false?0:count($_sim_assignments));
		
		##suspended Lab
		$whereClauseArray = [
			"query" => ['s.sim_status = ?', 's.sim_category = ?'],
			"queryParams" => ["suspended", "Lab"],
			"queryParamsType" => "ss"
		];
		$_sim_assignments = app_get_sim_assignments(null,$whereClauseArray);
		$data_tables['sim_assignments']['suspended_lab'] = ($_sim_assignments==false?0:count($_sim_assignments));
		
		##suspended Prepaid MVNOs
		$whereClauseArray = [
			"query" => ['s.sim_status = ?', 's.sim_category = ?'],
			"queryParams" => ["suspended", "Prepaid_MVNOs"],
			"queryParamsType" => "ss"
		];
		$_sim_assignments = app_get_sim_assignments(null,$whereClauseArray);
		$data_tables['sim_assignments']['suspended_prepaid_mvnos'] = ($_sim_assignments==false?0:count($_sim_assignments));
		
		#get list of users that will receive admin email notifications
		$data_tables['admin_email']['users'] = app_get_admin_email_users();
		
		#generate new CSRF token
		create_csrf_token();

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
	 * Show the User Group
	 * @return bool
	 */
	private function User_Group(){
		global $Session,$DB,$hiddens,$pagination,$message,$preferences;
		global $data_user_groups,$data_filter_groups;
		
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'system',
			_Q_VAR_ACTION		=> 'user_group'
		);
		
		
		$_filter_control = ( (string)http_get_var('filter') === 'true' ) ? true : false;

		/**
		* Get / Set defaults
		* We try to get all the defaults here, filtering etc from the database. 
		* If a filter has been set manually, it will be taken as top priority
		* Set filter_control to TRUE as we want to filter out the data
		*/
		/*
		if( $preferences['system_user_group_filters']['status'] != '' && !$_filter_control )
		{
			$_filter_control = true;
			http_set_var( 'filter-group', ($preferences['system_user_group_filters']['status']!=''?$preferences['system_user_group_filters']['status']:-1));
		}
		*/

		#Set the condition for the filter dropdowns later on....
		$_sql_where = '';
		$_sql_group = '';
		$_sql_where_filter = $_sql_where;
		$whereClause = [];
		$queryParams = [];
		$queryParamsType = "";
		#More filtering.. did we set any filter?
		/*
		if( $_filter_control )
		{
			if( http_get_var('filter-group') >= 0 )
			{
				$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 's.enabled = ' . (int)http_get_var('filter-group');
			}
		}
		*/
		#Do we have a search term?
		$_search_query = trim( http_get_var( _Q_VAR_SEARCHBOX ) );
		if( $_search_query != '' ){
			$whereClause[] = "g.name LIKE ?";
			$queryParams[] = "% {$_search_query} %";
			$queryParamsType .= "s";
			
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . "g.name LIKE '%". $_search_query ."%'";
		}
		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns_user_group[ $this->_f_default ], $this->_f_columns_user_group, http_get_var( _Q_VAR_ORDER ), $this->_f_order );

		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);

		$whereClauseArray = [
			"query" => $whereClause,
			"queryParams" => $queryParams,
			"queryParamsType" => $queryParamsType
		];
		$_total_user_groups = app_groups_data( -1,false,$whereClauseArray );

		$data_user_groups = ( (int)$_total_user_groups > 0 ) ? app_groups_data( null,false,$whereClauseArray,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) : null;	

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
			(int)$_total_user_groups,
			(string)http_get_link('system',array_merge(array( 'do'=>'user_group'), $_http_query)) 
		);		
		/**
		*	Set Filtering groups
		*/		
		//$data_filter_groups = array(1 => 'Active', 0 => 'Inactive');
		
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		# Extra tasks.. we save all user preferences based on filters, etc.
		/*
		if( $_filter_control )
		{
			$_pref = array(
				'status' => http_get_var('filter-group')
			);
			app_save_user_preferences( 'system_po_status_filters', $_pref );
		}
		*/
		# Load module template
		template_load( 'system.user_group',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the user group form
	 * @return bool
	 */
	private function User_Group_Form(){
		
		#global variables declared for form template
		global $message,$Session;
		global $data_user_group;
		global $dropdown;

		# For users form template
		$dropdown['yes_no'] = app_yes_no_option();
		$data_user_group = app_groups_data(http_get_var('id'));
		
		#generate new CSRF token
		create_csrf_token();

		# Set message
		$message = $Session->GetMessage();
		
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'system.user_group_form' );
		system_garbage_collection();
		return true;		
	}
	/*
	* Function User_Group_Save()
	* Saving the user group form. Either a new user group will be created or an existing user group will be updated.
	* @param none
	* @Return none
	*/	
	private function User_Group_Save(){
		global $DB,$DB_old,$DB_SECURE,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('system',array( 'do'=>'user_group' )) );
			return true;
		}
		
		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages

		// Fetch field values
		$valueName = trim($_POST['name']) ?? '';
		$valueDescription = trim($_POST['description']) ?? '';
		$valueAdminAccess = $_POST['admin_access'] ?? '';
		$valueSimExpiryAlert = $_POST['sim_expiry_alert'] ?? '';
		
		// Name - Alphabets and spaces and apostrophes
		if ($valueName == '') {
			$validationError = true;
			$validationErrorMessage[] = "Please provide a User Group Name.";
		}
		elseif ($valueName && !preg_match("/^[a-zA-Z0-9-' ]+$/", $valueName)) {
			$validationError = true;
			$validationErrorMessage[] = "User Group Name. Only alphabets, numbers, spaces, hyphens, and apostrophes are allowed.";
		}
		
		if ($valueDescription=='') {
			$validationError = true;
			$validationErrorMessage[] = "Please provide a Description.";
		}
		elseif ($valueDescription && preg_match('/<script.*?>/i', $valueDescription)) {
			$validationError = true;
			$validationErrorMessage[] = "Description cannot contain script tags.";
		}
		
		// Admin Access - Can be 0 or 1
		if ($valueAdminAccess && !preg_match('/^[01]$/', $valueAdminAccess)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid selection for Admin Access field.";
		}
		
		// Admin Access - Can be 0 or 1
		if ($valueSimExpiryAlert && !preg_match('/^[01]$/', $valueSimExpiryAlert)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid selection for Sim Expiry Alert field.";
		}
		
		// If any validation failed
		if ($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			$Session->AssignMessage("<p>Invalid Parameters.  Please try again.</p> <ul>" . implode("", $errorListHtml) ."</ul>");
			
			#is this existing row? if so we return user back to same group id
			if ($_POST['id'] != 0) {
				html_send_header(http_get_link('system', array('do'=> 'user_group', 'id' => $_POST['id'])));
			}
			else { //back to empty form
				html_send_header(http_get_link('system', array('do'=> 'user_group',)));
			}
			return true;
		}
	
		//-------------------------------------------
		//	Get selected item and preferences values
		//-------------------------------------------
		$vars = $_POST;
		$_user_group_id = $vars[_Q_VAR_ID];
		
		#prepare preferences array
		$preferences['sim_expiry_alert'] = $vars['sim_expiry_alert'];

		//-------------------------------
		//  Prepare database array
		//-------------------------------
		$_sql_ary = array(
			'name'						=> (string)$vars['name'],
			'admin_access'				=> (int)$vars['admin_access'],
			'preferences'				=> json_encode($preferences),
			'description'				=> (string)$vars['description'],
		);				

		//-------------------------------
		//  Adding new user group to database
		//-------------------------------			
		if ($_user_group_id == 0) {
			$whereClauseArray = [
				"query" => ["name = ?"],
				"queryParams" => [$vars["name"]],
				"queryParamsType" => "s"
			];
			$existing_user_group = app_groups_data(null,false,$whereClauseArray);

			if ($existing_user_group !==false) {
				$_message = sprintf( string_get_word( 'User group <i><b>%s</b></i> already exists.'),$vars['name'] );							
				$_audit = $_sql_ary;			
				system_set_audit( string_get_word( 'Failed adding new user group.  User group already exist.' ), $_audit );	
			}
			else {
				
				#Run SQL query
				$build_result = $DB_old->sql_build_array_secure("INSERT", 'groups', $_sql_ary);
				
				#store json preferences before sanitization
				$_preferences = $_sql_ary['preferences'];
			
				#get original requestor string to prevent double sanitization
				$build_result['queryParams'][0] = $_sql_ary['name'];
				$build_result['queryParams'][3] = $_sql_ary['description'];
				
				#replace json preferences back to queryParams
				$build_result['queryParams'][2] = $_preferences;
				

				$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);			

				$_message = sprintf( string_get_word( 'User Group <b>%s</b> has been added.'),$vars['name'] );							
				$_audit = $_sql_ary;			
				system_set_audit( string_get_word( 'New User Group Added' ), $_audit );	
			}
		}
		//-------------------------------
		//	Updating existing user group
		//-------------------------------
		else {
			
			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "groups", $_sql_ary);
			
			// Adding the WHERE clause
			$build_update_result['query'] .=  " WHERE group_id = ?";
			$build_update_result['queryParams'][] = (int)$_user_group_id;
			$build_update_result['queryParamsType'] .= "i";

			#store json preferences before sanitization
			$_preferences = $build_update_result['queryParams'][2];

			#replace json preferences back to queryParams
			$build_update_result['queryParams'][2] = $_preferences;

			#update sim assignment on sim assignments table	
			$DB_SECURE->query($build_update_result['query'], $build_update_result['queryParams'], $build_update_result['queryParamsType']);
				
			//--------------------------------
			//  Printing the system message
			//--------------------------------
			$_message = sprintf( string_get_word( 'User Group <b>%s</b> has been updated.'),$vars['name'] );	

			$_audit = $_sql_ary;
			system_set_audit( string_get_word( 'User Group Updated' ), $_audit );							
		}			
		
		#Return info
		$Session->AssignMessage( $_message );
		html_send_header( http_get_link('system',array( 'do'=>'user_group' )) );
		return true;
	}
	/**
	 * Show the BAN list page
	 * @return bool
	 */
	private function Ban(){
		global $Session,$DB,$hiddens,$pagination,$message,$preferences;
		global $data_bans;
		
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'system',
			_Q_VAR_ACTION		=> 'bans'
		);

		$whereClause = [];
		$queryParams = [];
		$queryParamsType = "";
		
		
		$_filter_control = ( http_get_var('filter-ban-type') != '' ) ? true : false;

		/**
		* Get / Set defaults
		* We try to get all the defaults here, filtering etc from the database. 
		* If a filter has been set manually, it will be taken as top priority
		* Set filter_control to TRUE as we want to filter out the data
		*/
		
		if( $preferences['system_ban_filters']['filter-ban-type'] != '' && !$_filter_control )
		{
			$_filter_control = true;
			http_set_var( 'filter-ban-type', ($preferences['system_ban_filters']['filter-ban-type']!=''?$preferences['system_ban_filters']['filter-ban-type']:""));
		}
		
		#More filtering.. did we set any filter?
		$_sql_where = '';
		$_sql_group = '';
		$whereClause = [];
		$queryParams = [];
		$queryParamsType = "";
		if( $_filter_control )
		{
			if( http_get_var('filter-ban-type') != '' AND http_get_var('filter-ban-type') != '0' )
			{
				$whereClause[] = "b.type = ?";
				$queryParams[] = http_get_var('filter-ban-type');
				$queryParamsType .= "s";

				$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'b.type = "' .http_get_var('filter-ban-type').'"';
			}
		}
		
		#Do we have a search term?
		$_search_query = trim( http_get_var( _Q_VAR_SEARCHBOX ) );
		if( $_search_query != '' ){
			$whereClause[] = "b.user LIKE ? OR b.ban = ?";
			$queryParams[] = "%{$_search_query}%";
			$queryParams[] = $_search_query;
			$queryParamsType .= "ss";

			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . "b.user LIKE '%". $_search_query ."%' OR b.ban='". $_search_query ."'";
		}
		
		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns_ban[ $this->_f_default ], $this->_f_columns_ban, http_get_var( _Q_VAR_ORDER ), $this->_f_order );

		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);

		$whereClauseArray = [
			"query" => $whereClause,
			"queryParams" => $queryParams,
			"queryParamsType" => $queryParamsType
		];

		// echo "<pre>";
		// var_dump($whereClauseArray);
		// exit;

		$_total_bans = count((array)app_bans_data( -1,$whereClauseArray ));

		$data_bans = ( $_total_bans > 0 ) ? app_bans_data( -1,$whereClauseArray,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) : null;	

		#Set pagination environment
		$_http_query = array(
			_Q_VAR_ORDER => http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX => urlencode( http_get_var(_Q_VAR_SEARCHBOX) ),
			#Filters
			'filter' => http_get_var('filter'),
			'filter-ban-type' => http_get_var('filter-ban-type')
		);
		$pagination = html_pagination( 
			(int)$_sql_offset,
			(int)$_sql_limit,
			(int)$_total_bans,
			(string)http_get_link('system',array_merge(array( 'do'=>'ban'), $_http_query)) 
		);		
		
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		# Extra tasks.. we save all user preferences based on filters, etc.
		
		if( $_filter_control )
		{
			$_pref = array(
				'filter-ban-type' => http_get_var('filter-ban-type')
			);
			app_save_user_preferences( 'system_ban_filters', $_pref );
		}
		
		# Load module template
		template_load( 'system.bans',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the ban form
	 * @return bool
	 */
	private function Ban_Form(){
		
		#global variables declared for form template
		global $message,$Session;
		global $data_ban, $data_carrier;
		global $dropdown;

		# For users form template
		$dropdown['yes_no'] = app_yes_no_option();
		if (http_get_var('id') != '') {
			$data_ban = app_bans_data(http_get_var('id'));
		}
		$data_carrier = app_get_carrier_by_id();
		
		#generate new CSRF token
		create_csrf_token();

		# Set message
		$message = $Session->GetMessage();
		
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'system.ban_form' );
		system_garbage_collection();
		return true;		
	}
	/*
	* Function Ban_Save()
	* Saving the ban form. Either a new ban will be created or an existing ban will be updated.
	* @param none
	* @Return none
	*/	
	private function Ban_Save(){
		global $DB,$DB_old,$DB_SECURE,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('system',array( 'do'=>'ban' )) );
			return true;
		}
		
		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages

		// Fetch field values
		$valueBan = trim($_POST['ban']) ?? '';
		$valueCarrier = $_POST['carrier'] ?? '';
		$valueUser = trim($_POST['user']) ?? '';
		$valueType = $_POST['type'] ?? '';
		$valueEnabled = $_POST['enabled'] ?? '';

		// Ban - Only numbers
		if ($valueBan =='') {
			$validationError = true;
			$validationErrorMessage[] = "Please provide Ban number.";
		}
		elseif ($valueBan && !preg_match('/^\d+$/', $valueBan)) {
			$validationError = true;
			$validationErrorMessage[] = "Ban can only contain numbers.";
		}
		
		// Carrier - Only numbers
		if ($valueCarrier == '') {
			$validationError = true;
			$validationErrorMessage[] = "Invalid Carrier selection.";
		}
		elseif ($valueCarrier && !preg_match('/^\d+$/', $valueCarrier)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid Carrier selection.";
		}
		
		// User - Alphabets and spaces and apostrophes
		if ($valueUser == '') {
			$validationError = true;
			$validationErrorMessage[] = "Please provide a User.";
		}
		elseif ($valueUser && !preg_match("/^[a-zA-Z0-9-' ]+$/", $valueUser)) {
			$validationError = true;
			$validationErrorMessage[] = "User can only contain alphabets, hyphens (-), apostrophes ('), and spaces.";
		}
		
		// Type - Accepted values: ['Business', 'Consumer', 'Prepaid']
		$allowedOptions = ['Business', 'Consumer', 'Prepaid'];
		if ($valueType == '') {
			$validationError = true;
			$validationErrorMessage[] = "Invalid selection for Type field.";
		}
		elseif ($valueType && !in_array($valueType, $allowedOptions, true)) {
			$validationError = true;
			$validationErrorMessage[] = "Type field selection must be one of 'Buisness', 'Consumer', or 'Prepaid'.";
		}

		// Enabled - Can be 0 or 1
		if ($valueEnabled && !preg_match('/^[01]$/', $valueEnabled)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid selection for Enabled field.";
		}
		
		// If any validation failed
		if ($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			$Session->AssignMessage("<p>Invalid Parameters.  Please try again.</p> <ul>" . implode("", $errorListHtml) ."</ul>");
			
			#is this existing row? if so we return user back to same ban id
			if ($_POST['id'] != 0) {
				html_send_header(http_get_link('system', array('do'=> 'ban_form', 'id' => $_POST['id'])));
			}
			else { //back to empty form
				html_send_header(http_get_link('system', array('do'=> 'ban_form',)));
			}
			return true;
		}

		//-------------------------------------------
		//	Get selected item and preferences values
		//-------------------------------------------
		$vars = $_POST;
		$_ban_id = $vars[_Q_VAR_ID];

		//-------------------------------
		//  Prepare database array
		//-------------------------------
		$_sql_ary = array(
			'ban'				=> (int)$vars['ban'],
			'carrier'		=> (int)$vars['carrier'],
			'user'			=> (string)$vars['user'],
			'type'			=> (string)$vars['type'],
			'enabled'		=> (int)$vars['enabled'],
		);
		
	

		//-------------------------------
		//  Adding new ban to database
		//-------------------------------			
		if ($_ban_id == 0 ) {
		
			$existing_ban = app_bans_data($vars['ban']);
			
			if (!is_null($existing_ban) AND $existing_ban !==false) {
				$_message = sprintf( string_get_word( 'BAN <i><b>%s</b></i> already exists.'),$vars['ban'] );							
				$_audit = $_sql_ary;			
				system_set_audit( string_get_word( 'Failed adding new BAN.  BAN already exist.' ), $_audit );	
			}
			else {
				
				#Run SQL query
				$build_result = $DB_old->sql_build_array_secure("INSERT", 'info_ban', $_sql_ary);

				#get original requestor string to prevent double sanitization
				$build_result['queryParams'][2] = $_sql_ary['user'];

				$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);	

				$_message = sprintf( string_get_word( 'BAN <i><b>%s</b></i> has been added.'),$vars['ban'] );							
				$_audit = $_sql_ary;			
				system_set_audit( string_get_word( 'New BAN Added' ), $_audit );	
			}
		}
		//-------------------------------
		//	Updating existing BAN
		//-------------------------------
		else {
			
			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "info_ban", $_sql_ary);
			
			// Adding the WHERE clause
			$build_update_result['query'] .=  " WHERE ban = ?";
			$build_update_result['queryParams'][] = (int)$_ban_id;
			$build_update_result['queryParamsType'] .= "i";

			// echo "<pre>";
			// var_dump($build_update_result);
			// exit;
			#update sim assignment on sim assignments table	
			$DB_SECURE->query($build_update_result['query'], $build_update_result['queryParams'], $build_update_result['queryParamsType']);
						
			//--------------------------------
			//  Printing the system message
			//--------------------------------
			$_message = sprintf( string_get_word( 'BAN <i><b>%s</b></i> has been updated.'),$vars['ban'] );	

			$_audit = $_sql_ary;
			system_set_audit( string_get_word( 'BAN Updated' ), $_audit );							
		}			
		
		#Return info
		$Session->AssignMessage( $_message );
		html_send_header( http_get_link('system',array( 'do'=>'ban' )) );
		return true;
	}
	/**
	 * Show all SIM assignments
	 * @return bool
	 */
	private function SIM_Assignments(){
		global $Session,$DB,$DB_SECURE,$hiddens,$pagination,$message,$preferences;
		global $data_sim_assignments_users, $data_sim_assignments,$data_extra_url, $data_carriers;
		
		#get carrier table
		$data_carriers = app_get_carrier_by_id();

		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'system',
			_Q_VAR_ACTION		=> 'sim_assignments'
		);

		// #INPUT VALIDATIONS
		$validationError = false; // Flag to track if any validation fails
    $validationErrorMessage = []; // Array to store error messages

    // SEARCH VALUES
    $valueIccid = sanitize_input(trim(http_get_var('search_iccid') ?? ''));
    $valueMsisdn = sanitize_input(trim(http_get_var('search_msisdn') ?? ''));
    $valueImsi = sanitize_input(trim(http_get_var('search_imsi') ?? ''));
    $valueBan = sanitize_input(trim(http_get_var('search_ban') ?? ''));
    $valueRequestor = sanitize_input(trim(http_get_var('search_requestor') ?? ''));
    $valueVip = sanitize_input(trim(http_get_var('search_vip') ?? ''));
    $valueProject = sanitize_input(trim(http_get_var('search_project') ?? ''));

		// FILTER VALUES
		$valueStatus = sanitize_input(trim(http_get_var('filter-status')));
		$valueSimCategory = sanitize_input(trim(http_get_var('filter-sim_category')));
		$valueCarrier = sanitize_input(trim(http_get_var('filter-carrier')));
		$valueSimUser = sanitize_input(trim(http_get_var('filter-current_sim_user')));

    // Validation Rules

    // valueIccid - Only numbers
    if (!empty($valueIccid) && !preg_match('/^\d+$/', $valueIccid)) {
        $validationError = true;
        $validationErrorMessage[] = "ICCID can only contain numbers.";
    }

    // valueMsisdn - Only numbers and '-'
    if (!empty($valueMsisdn) && !preg_match('/^[\d-]+$/', $valueMsisdn)) {
        $validationError = true;
        $validationErrorMessage[] = "MSISDN can only contain numbers and '-'.";
    }

    // valueImsi - Only numbers
    if (!empty($valueImsi) && !preg_match('/^\d+$/', $valueImsi)) {
        $validationError = true;
        $validationErrorMessage[] = "IMSI can only contain numbers.";
    }

    // valueBan - Only numbers
    if (!empty($valueBan) && !preg_match('/^\d+$/', $valueBan)) {
        $validationError = true;
        $validationErrorMessage[] = "BAN can only contain numbers.";
    }

    // valueRequestor - Alphabets, numbers, and spaces
    if (!empty($valueRequestor) && !preg_match('/^[a-zA-Z0-9 ]+$/', $valueRequestor)) {
        $validationError = true;
        $validationErrorMessage[] = "Requestor can only contain alphabets, numbers, and spaces.";
    }

    // valueVip - Only 0 or 1
    if (!empty($valueVip) && !preg_match('/^[01]$/', $valueVip)) {
        $validationError = true;
        $validationErrorMessage[] = "VIP can only be 0 or 1.";
    }

    // valueProject - No <script> tags or any HTML tags
    if (!empty($valueProject) && (preg_match('/<[^>]*script.*?>.*<\/.*script.*?>/i', $valueProject) || preg_match('/<.*?>/i', $valueProject))) {
        $validationError = true;
        $validationErrorMessage[] = "Project field cannot contain any tags.";
    }

		// valueStatus - Accepted values: ['active', 'cancelled', 'not activated', 'suspended']
		$allowedStatusValues = ['active', 'cancelled', 'not activated', 'suspended'];
		if ($valueStatus && !in_array(strtolower($valueStatus), $allowedStatusValues)) {
				$validationError = true;
				$validationErrorMessage[] = "Status can only be 'active', 'cancelled', 'not activated', or 'suspended'.";
		}

		// valueSimCategory - Accepted values: ['POSTPAID', 'Prepaid_MVNOs', 'Jasper', 'Lab']
		$allowedSimCategories = ['POSTPAID', 'Prepaid_MVNOs', 'Jasper', 'Lab'];
		if ($valueSimCategory && !in_array($valueSimCategory, $allowedSimCategories)) {
				$validationError = true;
				$validationErrorMessage[] = "SIM Category can only be 'POSTPAID', 'Prepaid_MVNOs', 'Jasper', or 'Lab'.";
		}

		// valueCarrier - Accepted values: 1, 2, 3
		$allowedCarrierValues = ['1', '2', '3'];
		if ($valueCarrier && !in_array($valueCarrier, $allowedCarrierValues)) {
				$validationError = true;
				$validationErrorMessage[] = "Carrier can only be 1, 2, or 3.";
		}

		// valueSimUser - Only numbers
		if ($valueSimUser && !preg_match('/^\d+$/', $valueSimUser)) {
				$validationError = true;
				$validationErrorMessage[] = "SIM User can only contain numbers.";
		}

    // If any validation failed
    if ($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			$Session->AssignMessage("<p>Invalid Parameters</p> <ul>" . implode("", $errorListHtml) ."</ul>");
			html_send_header(http_get_link('system', array('do'=> 'sim_assignments')));
			return true;
    }

		$_filter_control = ( http_get_var('filter-status') != '' OR http_get_var('filter-current_sim_user') != '' OR http_get_var('filter-sim_category') != '' OR http_get_var('filter-carrier') != '') ? true : false;

		/**
		* Get / Set defaults
		* We try to get all the defaults here, filtering etc from the database. 
		* If a filter has been set manually, it will be taken as top priority
		* Set filter_control to TRUE as we want to filter out the data
		*/
		// Load user preferences - only merge filter preferences to avoid overwriting admin_access and group_preferences
		$_sim_user_prefs = app_get_users_preferences($_SESSION['U_USER_ID']);
		$preferences['system_sim_assignments_filters'] = $_sim_user_prefs['system_sim_assignments_filters'] ?? [];

		$_sql_where = '';
		$_sql_group = '';

		if( ($preferences['system_sim_assignments_filters']['status'] != '' OR $preferences['system_sim_assignments_filters']['current_sim_user'] != '' OR $preferences['system_sim_assignments_filters']['sim_category'] != '' OR $preferences['system_sim_assignments_filters']['carrier'] != '') && !$_filter_control )
		{
			
			$_filter_control = true;
			http_set_var( 'filter-status', ($preferences['system_sim_assignments_filters']['status']!=''?$preferences['system_sim_assignments_filters']['status']:''));
			
			http_set_var( 'filter-current_sim_user', ($preferences['system_sim_assignments_filters']['current_sim_user']!=''?$preferences['system_sim_assignments_filters']['current_sim_user']:''));
			
			http_set_var( 'filter-sim_category', ($preferences['system_sim_assignments_filters']['sim_category']!=''?$preferences['system_sim_assignments_filters']['sim_category']:''));
			
			http_set_var( 'filter-carrier', ($preferences['system_sim_assignments_filters']['carrier']!=''?$preferences['system_sim_assignments_filters']['carrier']:''));
			
			// FILTER VALUES
			$valueStatus = http_get_var('filter-status');
			$valueSimCategory = http_get_var('filter-sim_category');
			$valueCarrier = http_get_var('filter-carrier');
			$valueSimUser = http_get_var('filter-current_sim_user');
		}

		#Set the condition for the filter dropdowns later on....
		$_sql_where_filter = $_sql_where;
		#More filtering.. did we set any filter?
		$whereClause = [];
		$queryParams = [];
		$queryParamsType = "";

		if( $_filter_control )
		{
			if( http_get_var('filter-status') != '0' AND http_get_var('filter-status') != '' )
			{ 
				$whereClause[] = 's.sim_status = ?';
				$queryParams[] = $valueStatus;
				$queryParamsType .= "s";
				$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 's.sim_status = "' . http_get_var('filter-status') .'"';
			}
			
			if( http_get_var('filter-current_sim_user') != '0' AND http_get_var('filter-current_sim_user') != '' )
			{	
				$whereClause[] = 's.current_sim_user = ?';
				$queryParams[] = (int)$valueSimUser;
				$queryParamsType .= "i";
				$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 's.current_sim_user = "' . http_get_var('filter-current_sim_user') .'"';
			}
			
			if( http_get_var('filter-sim_category') != '0' AND http_get_var('filter-sim_category') != '' )
			{ 
				$whereClause[] = 's.sim_category = ?';
				$queryParams[] = $valueSimCategory;
				$queryParamsType .= "s";
				$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 's.sim_category = "' . http_get_var('filter-sim_category') .'"';
			}
			
			if( http_get_var('filter-carrier') != '0' AND http_get_var('filter-carrier') != '' )
			{ 
				$whereClause[] = 'b.carrier = ?';
				$queryParams[] = (int)$valueCarrier;
				$queryParamsType .= "i";
				$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'b.carrier = "' . http_get_var('filter-carrier') .'"';
			}
		}

		$_filter_control = ( http_get_var('filter-status') != '' OR http_get_var('filter-current_sim_user') != '' OR http_get_var('filter-sim_category') != '' OR http_get_var('filter-carrier') != '') ? true : false;
		
		#Do we have a search term?
		if (trim(http_get_var('search_iccid')) != '' OR trim(http_get_var('search_msisdn')) != '' OR trim(http_get_var('search_imsi')) != '' OR trim(http_get_var('search_ban')) != '' OR trim(http_get_var('search_requestor')) != '' OR trim(http_get_var('search_vip')) != '' OR trim(http_get_var('search_project')) != '') {
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' );
			
			#search array
			$_search_arr = array();
			
			#ICCID
			if (!empty($valueIccid)) {
				$whereClause[] = 's.iccid LIKE ?';
				$queryParams[] = '%'.$valueIccid.'%';
				$queryParamsType .= "s";
				$_search_arr[] = 's.iccid LIKE "'.trim(http_get_var('search_iccid')).'"';
			}
			
			#MSISDN
			if (!empty($valueMsisdn)) {
				$whereClause[] = 's.msisdn LIKE ?';
				$queryParams[] ='%'.$valueMsisdn.'%';
				$queryParamsType .= "s";
				$_search_arr[] = 's.msisdn LIKE "'.trim(http_get_var('search_msisdn')).'"';
			}
			
			#imsi
			if (!empty($valueImsi)) {
				$whereClause[] = 's.imsi LIKE ?';
				$queryParams[] = '%'.$valueImsi.'%';
				$queryParamsType .= "s";
				$_search_arr[] = 's.imsi LIKE "'.trim(http_get_var('search_imsi')).'"';
			}
			
			#ban
			if (!empty($valueBan)) {
				$whereClause[] = 's.ban LIKE ?';
				$queryParams[] = '%'.$valueBan.'%';
				$queryParamsType .= "s";
				$_search_arr[] = 's.ban LIKE "'.trim(http_get_var('search_ban')).'"';
			}
			
			#requestor
			if (!empty($valueRequestor)) {
				$whereClause[] = 's.requestor LIKE ?';
				$queryParams[] = "%" . $valueRequestor . "%";
				$queryParamsType .= "s";
				$_search_arr[] = 's.requestor LIKE "%'.trim(http_get_var('search_requestor')).'%"';
			}
			
			#vip
			if (!empty($valueVip)) {
				$whereClause[] = 's.vip = ?';
				$queryParams[] = (int)$valueVip;
				$queryParamsType .= "i";
				$_search_arr[] = 's.vip='.http_get_var('search_vip');
			}
			
			#project
			if (!empty($valueProject)) {
				$whereClause[] = 's.project LIKE ?';
				$queryParams[] = "%" . $valueProject . "%";
				$queryParamsType .= "s";
				$_search_arr[] = 's.project LIKE "'.trim(http_get_var('search_project')).'"';
			}
			
			$_sql_where .= '('. implode(' AND ',$_search_arr) .')';
		}		
		
		$_search_query = trim( http_get_var( _Q_VAR_SEARCHBOX ) );
		if( $_search_query != '' ){
			$whereClause[] = 'g.name LIKE ?';
			$queryParams[] = "%" . $_search_query . "%";
			$queryParamsType .= "s";
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . "g.name LIKE '%". $_search_query ."%'";
		}

		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns_sim_assignments[ $this->_f_default ], $this->_f_columns_sim_assignments, http_get_var( _Q_VAR_ORDER ), $this->_f_order );
		#

		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		
		$whereClauseArray = [
			"query" => $whereClause,
			"queryParams" => $queryParams,
			"queryParamsType" => $queryParamsType
		];

		#get sim assignments data
		$data_sim_assignments = app_get_sim_assignments(null,$whereClauseArray,'',$_sql_sort,$_sql_group);
		$_total_sim_assignments = count((array)$data_sim_assignments);
		
		$data_sim_assignments = ( (int)$_total_sim_assignments > 0 ) ? app_get_sim_assignments(null,$whereClauseArray,'',$_sql_sort,$_sql_group,$_sql_limit,$_sql_offset):null;	
		
		#extract all users that has 1 or more sim assignments (for filter)
		$data_sim_assignments_users = array();
		$_all_sim_assignments = app_get_sim_assignments(null,['query'=>[],'queryParams'=>[],'queryParamsType'=>''],'');
		foreach($_all_sim_assignments AS $_id => $_data) {
			#we exclude null or 0 values
			if ($_data['current_sim_user'] != 0 AND $_data['current_sim_user'] != null) {
				$data_sim_assignments_users[$_data['current_sim_user']] = $_data['current_user_firstname'].' '.$_data['current_user_lastname'];
			}
		}
		#sort array by user fullname
		asort($data_sim_assignments_users);


		#Set pagination environment
		$_http_query = array(
			_Q_VAR_ORDER => http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX => urlencode( http_get_var(_Q_VAR_SEARCHBOX) ),
			'search_iccid' => http_get_var('search_iccid'),
			'search_msisdn' => http_get_var('search_msisdn'),
			'search_imsi' => http_get_var('search_imsi'),
			'search_ban' => http_get_var('search_ban'),
			'search_requestor' => http_get_var('search_requestor'),
			'search_vip' => http_get_var('search_vip'),
			'search_project' => http_get_var('search_project'),
			#Filters
			'filter' => http_get_var('filter'),
			'filter-status' => http_get_var('filter-status'),
			'filter-current_sim_user' => http_get_var('filter-current_sim_user'),
			'filter-sim_category' => http_get_var('filter-sim_category'),
			'filter-carrier' => http_get_var('filter-carrier'),
		);
		$pagination = html_pagination( 
			(int)$_sql_offset,
			(int)$_sql_limit,
			(int)$_total_sim_assignments,
			(string)http_get_link('system',array_merge(array( 'do'=>'sim_assignments'), $_http_query)) 
		);		
		
		$data_extra_url = $_http_query;
		
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		# Extra tasks.. we save all user preferences based on filters, etc.
		
		if( $_filter_control )
		{
			$_pref = array(
				'status' => sanitize_input(http_get_var('filter-status')),
				'current_sim_user' => sanitize_input(http_get_var('filter-current_sim_user')),
				'sim_category' => sanitize_input(http_get_var('filter-sim_category')),		
				'carrier' => sanitize_input(http_get_var('filter-carrier')),
			);
			app_save_user_preferences( 'system_sim_assignments_filters', $_pref );
		}
		
		#generate new CSRF token
		create_csrf_token();
		
		# Load module template
		template_load( 'system.sim_assignments',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the SIM Assignment form
	 * @return bool
	 */
	private function SIM_Assignment_Form(){
		
		#global variables declared for form template
		global $message,$Session;
		global $data_sim_assignment,$data_sim_types,$data_users,$data_sim_assignment_history,$data_sim_assignment_comments;
		global $dropdown;

		#do we have an id (iccid)?
		if (http_get_var('id')!='') {
			#pull data
			$data_sim_assignment = app_get_sim_assignments(http_get_var('id'));
			$data_sim_assignment_history = app_get_sim_assignment_history(http_get_var('id'));
			$data_sim_assignment_comments = app_get_sim_assignment_comments(http_get_var('id'));
		}
		$data_sim_types = app_get_sim_types();
		$data_users = app_users_data();

		#change date format for given_out field
		if ($data_sim_assignment['given_out'] != null AND $data_sim_assignment['given_out'] != '0000-00-00') {
			$data_sim_assignment['given_out'] = date("m/d/Y",strtotime($data_sim_assignment['given_out']));
		}
		else {
			$data_sim_assignment['given_out'] = null;
		}
		
		#change date format for expire_date field
		if ($data_sim_assignment['expire_date'] != null AND $data_sim_assignment['expire_date'] != '0000-00-00') {
			$data_sim_assignment['expire_date'] = date("m/d/Y",strtotime($data_sim_assignment['expire_date']));
		}
		else {
			$data_sim_assignment['expire_date'] = null;
		}
		
		#generate new CSRF token
		create_csrf_token();
		
		#did we find a sim assignment?  if yes, we strip the first layer of array
		if ($data_sim_assignment != null) {						
			# Set message
			$message = $Session->GetMessage();
			
			# Title
			$Session->title = html_set_title();
			
			# Load module template
			template_load( 'system.sim_assignment_form' );
			system_garbage_collection();
			return true;	
		}
		else {
			#return back to system.sim_assignments page with system message
			$_message = "ICCID #".http_get_var('id') ."not found.";
			
			#Return info
			$Session->AssignMessage( $_message );
			html_send_header( http_get_link('system',array( 'do'=>'sim_assignments' )));
			return true;
		}	
	}
	/*
	* Function SIM Assignment Form Save()
	* Saving the SIM Assignment details.
	* @param none
	* @Return none
	*/	
	private function SIM_Assignment_Form_Save(){
		global $DB,$DB_old,$DB_SECURE,$Session,$preferences;	
		$message = false;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('system',array( 'do'=>'sim_assignments' )));
			return true;
		}

		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages

		// Fetch field values
		$valueMsisdn = $_POST['msisdn'] ?? '';
		$valueRequestor = $_POST['requestor'] ?? '';
		$valueSimCategory = $_POST['sim_category'] ?? '';
		$valueIntCalling = $_POST['int_calling'] ?? '';
		$valueImsi = $_POST['imsi'] ?? '';
		$valueCurrentSimUser = $_POST['current_sim_user'] ?? '';
		$valueSimType = $_POST['sim_type'] ?? '';
		$valueIntVoiceRoam = $_POST['int_voice_roam'] ?? '';
		$valueGivenOut = $_POST['given_out'] ?? '';
		$valueVip = $_POST['vip'] ?? '';
		$valueCurrentRate = $_POST['current_rate'] ?? '';
		$valueIntDataRoam = $_POST['int_data_roam'] ?? '';
		$valueIccid = $_POST['iccid_list'] ?? ($_POST['iccid'] ?? '');
		$valueExpireDate = $_POST['expire_date'] ?? '';
		$valueBan = $_POST['ban'] ?? '';
		$value5g = $_POST['5g'] ?? '';
		$valueSimStatus = $_POST['sim_status'] ?? '';
		$valueProject = $_POST['project'] ?? '';
		$valueDescription = $_POST['description'] ?? '';
		$valueMiscMod = $_POST['misc_mod'] ?? '';
		$valueAdminComment = $_POST['admin_comment'] ?? '';

		// Validation Rules

		// msisdn - Only numbers
		if ($valueMsisdn && !preg_match('/^\d+$/', $valueMsisdn)) {
				$validationError = true;
				$validationErrorMessage[] = "MSISDN can only contain numbers.";
		}

		// requestor - Alphabets and spaces and apostrophes
		if ($valueRequestor && !preg_match("/^[' a-zA-Z]+$/", $valueRequestor)) {
				$validationError = true;
				$validationErrorMessage[] = "Requestor can only contain alphabets and spaces.";
		}

		// sim_category - Accepted values: ['POSTPAID', 'Prepaid_MVNOs', 'Jasper', 'Lab']
		$allowedSimCategories = ['POSTPAID', 'Prepaid_MVNOs', 'Jasper', 'Lab'];
		if ($valueSimCategory && !in_array($valueSimCategory, $allowedSimCategories, true)) {
				$validationError = true;
				$validationErrorMessage[] = "SIM Category must be one of 'POSTPAID', 'Prepaid_MVNOs', 'Jasper', or 'Lab'.";
		}

		// int_calling - Can be 0 or 1
		if ($valueIntCalling && !preg_match('/^[01]$/', $valueIntCalling)) {
				$validationError = true;
				$validationErrorMessage[] = "Int Calling can only be 0 or 1.";
		}

		// imsi - Only numbers
		if ($valueImsi && !preg_match('/^\d+$/', $valueImsi)) {
				$validationError = true;
				$validationErrorMessage[] = "IMSI can only contain numbers.";
		}

		// current_sim_user - Only numbers
		if ($valueCurrentSimUser && !preg_match('/^\d+$/', $valueCurrentSimUser)) {
				$validationError = true;
				$validationErrorMessage[] = "Current SIM User can only contain numbers.";
		}

		// sim_type - Only numbers
		if ($valueSimType && !preg_match('/^\d+$/', $valueSimType)) {
				$validationError = true;
				$validationErrorMessage[] = "SIM Type can only contain numbers.";
		}

		// int_voice_roam - Can be 0 or 1
		if ($valueIntVoiceRoam && !preg_match('/^[01]$/', $valueIntVoiceRoam)) {
				$validationError = true;
				$validationErrorMessage[] = "Int Voice Roam can only be 0 or 1.";
		}

		// given_out - Date format mm/dd/yyyy
		if ($valueGivenOut && !preg_match('/^(0[1-9]|1[0-2])\/(0[1-9]|[12][0-9]|3[01])\/\d{4}$/', $valueGivenOut)) {
				$validationError = true;
				$validationErrorMessage[] = "Given Out must be in the format mm/dd/yyyy.";
		}

		// Vip - Can be 0 or 1
		if ($valueVip && !preg_match('/^[01]$/', $valueVip)) {
				$validationError = true;
				$validationErrorMessage[] = "VIP can only be 0 or 1.";
		}

		// current_rate - Alphanumeric and slash
		if ($valueCurrentRate && !preg_match('/^[\/ a-zA-Z0-9]+$/', $valueCurrentRate)) {
				$validationError = true;
				$validationErrorMessage[] = "Current Rate can only be alphanumeric and slash.";
		}

		// int_data_roam - Can be 0 or 1
		if ($valueIntDataRoam && !preg_match('/^[01]$/', $valueIntDataRoam)) {
				$validationError = true;
				$validationErrorMessage[] = "Int Data Roam can only be 0 or 1.";
		}

		// iccid - Mandatory, must be a number
		if (!$valueIccid) {
				$validationError = true;
				$validationErrorMessage[] = "Please provide at least 1 ICCID.";
		} elseif (!preg_match('/^\d+(,\d+)*$/', $valueIccid)) {
				$validationError = true;
				$validationErrorMessage[] = "ICCID must contain only numeric values.";
		}

		// expire_date - Date format mm/dd/yyyy
		if ($valueExpireDate && !preg_match('/^(0[1-9]|1[0-2])\/(0[1-9]|[12][0-9]|3[01])\/\d{4}$/', $valueExpireDate)) {
				$validationError = true;
				$validationErrorMessage[] = "Expire Date must be in the format mm/dd/yyyy.";
		}

		// Ban - Only numbers
		if ($valueBan && !preg_match('/^\d+$/', $valueBan)) {
				$validationError = true;
				$validationErrorMessage[] = "BAN can only contain numbers.";
		}

		// 5g - Can be 0 or 1
		if ($value5g && !preg_match('/^[01]$/', $value5g)) {
				$validationError = true;
				$validationErrorMessage[] = "5G can only be 0 or 1.";
		}

		// sim_status - Accepted values: ['active', 'cancelled', 'not activated', 'suspended']
		$allowedSimStatuses = ['active', 'cancelled', 'not activated', 'suspended'];
		if ($valueSimStatus && !in_array(strtolower($valueSimStatus), $allowedSimStatuses, true)) {
				$validationError = true;
				$validationErrorMessage[] = "SIM Status must be one of 'active', 'cancelled', 'not activated', or 'suspended'.";
		}

		// project, description, misc_mod, admin_comment - No <script> tags
		if ($valueProject && preg_match('/<script.*?>/i', $valueProject)) {
				$validationError = true;
				$validationErrorMessage[] = "Project cannot contain script tags.";
		}
		if ($valueDescription && preg_match('/<script.*?>/i', $valueDescription)) {
				$validationError = true;
				$validationErrorMessage[] = "Description cannot contain script tags.";
		}
		if ($valueMiscMod && preg_match('/<script.*?>/i', $valueMiscMod)) {
				$validationError = true;
				$validationErrorMessage[] = "Misc Mod cannot contain script tags.";
		}
		if ($valueAdminComment && preg_match('/<script.*?>/i', $valueAdminComment)) {
				$validationError = true;
				$validationErrorMessage[] = "Admin Comment cannot contain script tags.";
		}

		// If any validation failed
    if ($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			$Session->AssignMessage("<p>Invalid Parameters.  Please try again.</p> <ul>" . implode("", $errorListHtml) ."</ul>");
			
			#is this existing row? if so we return user back to same iccid
			if ($_POST['id'] != '') {
				html_send_header(http_get_link('system', array('do'=> 'sim_assignment_form', 'id' => $valueIccid)));
			}
			else { //back to empty form
				html_send_header(http_get_link('system', array('do'=> 'sim_assignment_form',)));
			}
			return true;
    }

		
		#do we have more than 1 iccid? If so, then we process them 1 by 1
		$_iccid_list = $_POST['iccid_list'];
		$_iccid_single = $_POST['iccid'];
		
		if ($_iccid_list !='') {
			$_iccid_arr = explode(",",$_iccid_list); 
		}
		else {
			#we put the single ICCID into array
			$_iccid_arr = array($_iccid_single);
		}
			
		#master ui message array
		$_ui_msg_arr = array();
		
		#we go through each ICCID
		foreach($_iccid_arr AS $_iccid) {
			#pull original SIM Assignment
			$_orig_sim_assignment = app_get_sim_assignments($_iccid);

			#convert dates from m/d/Y to Y-m-d
			if ($valueGivenOut != '') {
				$_given_out_obj = DateTime::createFromFormat('m/d/Y', $valueGivenOut);
				$_given_out_str = $_given_out_obj->format("Y-m-d");
			}
			else {
				$_given_out_str = null;
			}
			
			if ($valueExpireDate != '') {
				$_expire_date_obj = DateTime::createFromFormat('m/d/Y',$valueExpireDate);
				$_expire_date_str = $_expire_date_obj->format("Y-m-d");
			}
			else {
				$_expire_date_str = null;
			}
			
			#build new SIM Assignment array
			$_new_sim_assignment = array (
				'sim_category'			=> $valueSimCategory,
				'msisdn'						=> $valueMsisdn,
				'sim_type'					=> $valueSimType,
				'sim_status'				=> $valueSimStatus,
				'current_rate'			=> $valueCurrentRate,
				'int_calling'				=> $valueIntCalling,
				'int_voice_roam'		=> $valueIntVoiceRoam,
				'int_data_roam'			=> $valueIntDataRoam,
				'ban'								=> $valueBan,
				'requestor'					=> $valueRequestor,
				'current_sim_user'	=> $valueCurrentSimUser,
				'project'						=> $valueProject,
				'description'				=> $valueDescription,
				'misc_mod'					=> $valueMiscMod,
				'5g'								=> $value5g,
				'imsi'							=> $valueImsi,
				'vip'								=> (int)$valueVip,
				'created_by'				=> $_orig_sim_assignment['created_by'],
				'modified_by'				=> (int)$Session->user['U_USER_ID'],
				'given_out'					=> $_given_out_str,
				'expire_date'				=> $_expire_date_str,
				'last_modified'			=> date('Y-m-d H:i:s')
			);
			
			#is this a new line? if so, we add the new line into the system without comparing with existing lines
			if (!$_orig_sim_assignment) {
				#save today's date for the new line
				$_new_sim_assignment['iccid'] = $_iccid;
				$_new_sim_assignment['created_by'] = (int)$Session->user['U_USER_ID'];
				$_new_sim_assignment['date_created'] = date('Y-m-d H:i:s');
				
				#Run SQL query
				$build_result = $DB_old->sql_build_array_secure("INSERT", 'sim_assignments', $_new_sim_assignment);

				#get original requestor string to prevent double sanitization
				$build_result['queryParams'][9] = $_new_sim_assignment['requestor'];

				$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);
				
				#system message
				$_message = '<b class="text-success">SIM Assignment added successfully. ICCID:'. $_iccid. '.</b>';
				
				#Audit
				$_audit = array(
					'new_value='.json_encode($_new_sim_assignment),
					'system_message=added successfully',
					'modified_by='.$Session->user['U_USER_ID']
				);
				system_set_audit( string_get_word( 'Added SIM Assignment' ), $_audit );
			}	
			else {
				
				#did anything change?
				$_exclude_fields = array('created_by','modified_by','last_modified');
				$_changes_found = false;
				foreach($_new_sim_assignment AS $_field_key => $_field_data) {
					if (!in_array($_field_key,$_exclude_fields)) {
						#compare old vs new value
						if ($_field_data != $_orig_sim_assignment[$_field_key]) {
							$_changes_found = true;
							break;
						}
					}
				}

				#if we found changes, we save new values into database
				if ($_changes_found) {
					#push old/new value into history table
					$_new_sim_assignment_json = json_encode($_new_sim_assignment);
					$_orig_sim_assignment_json = json_encode($_orig_sim_assignment);
					
					$_sql_ary = array(
						'iccid'			=> $_iccid,
						'old_value'		=> $_orig_sim_assignment_json,
						'new_value'		=> $_new_sim_assignment_json,
						'date_added'	=> date('Y-m-d H:i:s'),
						'added_by'		=> (int)$Session->user['U_USER_ID']
					);

					#Run SQL query
					$build_result = $DB_old->sql_build_array_secure("INSERT", 'sim_assignment_history', $_sql_ary);
										
					#replace 
					$build_result['queryParams'][1] = $_orig_sim_assignment_json;
					$build_result['queryParams'][2] = $_new_sim_assignment_json;
						
					$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);

					$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "sim_assignments", $_new_sim_assignment);
			
					// Adding the WHERE clause
					$build_update_result['query'] .=  " WHERE iccid = ?";
					$build_update_result['queryParams'][] = $_iccid;
					$build_update_result['queryParamsType'] .= "s";

					// #update sim assignment on sim assignments table
					$DB_SECURE->query($build_update_result['query'], $build_update_result['queryParams'], $build_update_result['queryParamsType']);
					
					#system message
					$_message = '<b class="text-success">SIM Assignment updated successfully. ICCID:'. $_iccid. '.</b>';
					
					#Audit
					$_audit = array(
						'new_value='.$_new_sim_assignment_json,
						'system_message=updated successfully',
						'modified_by='.$Session->user['U_USER_ID']
					);
					system_set_audit( string_get_word( 'Updated SIM Assignment' ), $_audit );
				}
				else {
					#system message
					$_message = '<b class="text-success">No changes found for SIM Assignment ICCID:'. $_iccid. '.</b>';
				}
			}
			
			#do we have an admin comment to save?
			if (trim($_POST['admin_comment']) != '') {
				$_sql_ary = array(
					'iccid'			=> $_iccid,
					'comment_type'	=> 'admin',
					'comment'		=> $_POST['admin_comment'],
					'date_added'	=> date('Y-m-d H:i:s'),
					'added_by'		=> (int)$Session->user['U_USER_ID']
				);

				#Run SQL query
				$build_result = $DB_old->sql_build_array_secure("INSERT", 'sim_assignment_comments', $_sql_ary);

				$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);

				#system message
				$_message .= ' <b class="text-success">Admin comment saved.</b>';
			}
			
			#store system message into master array
			$_ui_msg_arr[] = $_message;
		}
		
		#format all messages into flat message
		$_message = implode("<br/>",$_ui_msg_arr);
		
		#Return info
		$Session->AssignMessage( $_message );
		html_send_header( http_get_link('system',array( 'do'=>'sim_assignments' )));

		return true;	
	}
	/*
	* Function SIM Assignment Edit Group Form Save()
	* Saving the SIM Assignment details.
	* @param none
	* @Return none
	*/	
	private function SIM_Assignment_Edit_Group_Form_Save(){
		global $DB,$DB_old,$DB_SECURE,$Session,$preferences;	
		$message = false;
	
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('system',array( 'do'=>'sim_assignments' )));
			return true;
		}

		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages

		// Fetch field values
		$valueRequestor = $_POST['requestor'] ?? '';
		$valueSimCategory = $_POST['sim_category'] ?? '';
		$valueIntCalling = $_POST['int_calling'] ?? '';
		$valueCurrentSimUser = $_POST['current_sim_user'] ?? '';
		$valueSimType = $_POST['sim_type'] ?? '';
		$valueIntVoiceRoam = $_POST['int_voice_roam'] ?? '';
		$valueGivenOut = $_POST['given_out'] ?? '';
		$valueVip = $_POST['vip'] ?? '';
		$valueCurrentRate = $_POST['current_rate'] ?? '';
		$valueIntDataRoam = $_POST['int_data_roam'] ?? '';
		$valueIccid = $_POST['iccid_list'] ?? ($_POST['iccid'] ?? '');
		$valueExpireDate = $_POST['expire_date'] ?? '';
		$valueBan = $_POST['ban'] ?? '';
		$value5g = $_POST['5g'] ?? '';
		$valueSimStatus = $_POST['sim_status'] ?? '';
		$valueProject = $_POST['project'] ?? '';
		$valueDescription = $_POST['description'] ?? '';
		$valueMiscMod = $_POST['misc_mod'] ?? '';
		$valueAdminComment = $_POST['admin_comment'] ?? '';

		// Validation Rules

		// requestor - alphabets, apostrophes (') and spaces.
		if ($valueRequestor && !preg_match("/^[' a-zA-Z]+$/", $valueRequestor)) {
				$validationError = true;
				$validationErrorMessage[] = "Requestor can only contain alphabets, apostrophes (') and spaces.";
		}

		// sim_category - Accepted values: ['POSTPAID', 'Prepaid_MVNOs', 'Jasper', 'Lab']
		$allowedSimCategories = ['POSTPAID', 'Prepaid_MVNOs', 'Jasper', 'Lab'];
		if ($valueSimCategory && !in_array($valueSimCategory, $allowedSimCategories, true)) {
				$validationError = true;
				$validationErrorMessage[] = "SIM Category must be one of 'POSTPAID', 'Prepaid_MVNOs', 'Jasper', or 'Lab'.";
		}

		// int_calling - Can be 0 or 1
		if ($valueIntCalling && !preg_match('/^[01]$/', $valueIntCalling)) {
				$validationError = true;
				$validationErrorMessage[] = "Invalid Int Calling selection.";
		}

		// current_sim_user - Only numbers
		if ($valueCurrentSimUser && !preg_match('/^\d+$/', $valueCurrentSimUser)) {
				$validationError = true;
				$validationErrorMessage[] = "Invalid Current SIM User.";
		}

		// sim_type - Only numbers
		if ($valueSimType && !preg_match('/^\d+$/', $valueSimType)) {
				$validationError = true;
				$validationErrorMessage[] = "Invalid SIM Type selection.";
		}

		// int_voice_roam - Can be 0 or 1
		if ($valueIntVoiceRoam && !preg_match('/^[01]$/', $valueIntVoiceRoam)) {
				$validationError = true;
				$validationErrorMessage[] = "Invalid Int Voice Roam selection.";
		}

		// given_out - Date format mm/dd/yyyy
		if ($valueGivenOut && !preg_match('/^(0[1-9]|1[0-2])\/(0[1-9]|[12][0-9]|3[01])\/\d{4}$/', $valueGivenOut)) {
				$validationError = true;
				$validationErrorMessage[] = "Given Out must be in the format mm/dd/yyyy.";
		}

		// Vip - Can be 0 or 1
		if ($valueVip && !preg_match('/^[01]$/', $valueVip)) {
				$validationError = true;
				$validationErrorMessage[] = "Invalid VIP selection.";
		}

		// current_rate - Alphanumeric, no special characters
		if ($valueCurrentRate && !preg_match('/^[\/ a-zA-Z0-9]+$/', $valueCurrentRate)) {
				$validationError = true;
				$validationErrorMessage[] = "Current Rate can only be alphanumeric and slash.";
		}

		// int_data_roam - Can be 0 or 1
		if ($valueIntDataRoam && !preg_match('/^[01]$/', $valueIntDataRoam)) {
				$validationError = true;
				$validationErrorMessage[] = "Invalid Int Data Roam selection.";
		}

		// iccid - Mandatory, must be a number
		if (!$valueIccid) {
				$validationError = true;
				$validationErrorMessage[] = "Please provide at least 1 ICCID.";
		} elseif (!preg_match('/^\d+(,\d+)*$/', $valueIccid)) {
				$validationError = true;
				$validationErrorMessage[] = "ICCID must contain only numeric values.";
		}

		// expire_date - Date format mm/dd/yyyy
		if ($valueExpireDate && !preg_match('/^(0[1-9]|1[0-2])\/(0[1-9]|[12][0-9]|3[01])\/\d{4}$/', $valueExpireDate)) {
				$validationError = true;
				$validationErrorMessage[] = "Expire Date must be in the format mm/dd/yyyy.";
		}

		// Ban - Only numbers
		if ($valueBan && !preg_match('/^\d+$/', $valueBan)) {
				$validationError = true;
				$validationErrorMessage[] = "BAN can only contain numbers.";
		}

		// 5g - Can be 0 or 1
		if ($value5g && !preg_match('/^[01]$/', $value5g)) {
				$validationError = true;
				$validationErrorMessage[] = "Invalid 5G selection.";
		}

		// sim_status - Accepted values: ['active', 'cancelled', 'not activated', 'suspended']
		$allowedSimStatuses = ['active', 'cancelled', 'not activated', 'suspended'];
		if ($valueSimStatus && !in_array(strtolower($valueSimStatus), $allowedSimStatuses, true)) {
				$validationError = true;
				$validationErrorMessage[] = "SIM Status must be one of 'active', 'cancelled', 'not activated', or 'suspended'.";
		}

		// project, description, misc_mod, admin_comment - No <script> tags
		if ($valueProject && preg_match('/<script.*?>/i', $valueProject)) {
				$validationError = true;
				$validationErrorMessage[] = "Project cannot contain script tags.";
		}
		if ($valueDescription && preg_match('/<script.*?>/i', $valueDescription)) {
				$validationError = true;
				$validationErrorMessage[] = "Description cannot contain script tags.";
		}
		if ($valueMiscMod && preg_match('/<script.*?>/i', $valueMiscMod)) {
				$validationError = true;
				$validationErrorMessage[] = "Misc Mod cannot contain script tags.";
		}
		if ($valueAdminComment && preg_match('/<script.*?>/i', $valueAdminComment)) {
				$validationError = true;
				$validationErrorMessage[] = "Admin Comment cannot contain script tags.";
		}

		// If any validation failed
		if ($validationError) {
				$errorListHtml = array_map(function ($error) {
					return "<li>" . htmlspecialchars($error) . "</li>";
				}, $validationErrorMessage);
				$Session->AssignMessage("<p>Invalid Parameters.  Please try again.</p> <ul>" . implode("", $errorListHtml) ."</ul>");
				html_send_header(http_get_link('system', array('do'=> 'sim_assignments')));
				return true;
		}

		#extract iccid list
		$_iccid_list = $_POST['iccid_list'];
		$_iccid_arr = explode(",",$_iccid_list); 

		#master ui message array
		$_ui_msg_arr = array();
		
		#we go through each ICCID
		foreach($_iccid_arr AS $_iccid) {
			#pull original SIM Assignment
			$_orig_sim_assignment = app_get_sim_assignments($_iccid);
			
			#we go through each field.  If it is not empty, then we overwrite the field to this ICCID
			$_new_sim_assignment = array ();
			
			#sim_status 
			if ($_POST['sim_status'] != '') {
				$_new_sim_assignment['sim_status'] = $_POST['sim_status'];
			}
			
			#given_out
			if (trim($_POST['given_out']) != '') {
				$_given_out_obj = DateTime::createFromFormat('m/d/Y',$_POST['given_out']);
				$_given_out_str = $_given_out_obj->format("Y-m-d");
				
				$_new_sim_assignment['given_out'] = $_given_out_str;
			}
			
			#expire_date 
			if (trim($_POST['expire_date']) != '') {
				$_expire_date_obj = DateTime::createFromFormat('m/d/Y',$_POST['expire_date']);
				$_expire_date_str = $_expire_date_obj->format("Y-m-d");
				
				$_new_sim_assignment['expire_date'] = $_expire_date_str;
			}		
			
			#requestor 
			if (trim($_POST['requestor']) != '') {
				$_new_sim_assignment['requestor'] = trim($_POST['requestor']);
			}
			
			#current_sim_user
			if ($_POST['current_sim_user'] != '') {
				$_new_sim_assignment['current_sim_user'] = (int)$_POST['current_sim_user'];
			}
			
			#sim_category 
			if ($_POST['sim_category'] != '') {
				$_new_sim_assignment['sim_category'] = $_POST['sim_category'];
			}
			
			#sim_type 
			if ($_POST['sim_type'] != '') {
				$_new_sim_assignment['sim_type'] = (int)$_POST['sim_type'];
			}
			
			#current_rate 
			if (trim($_POST['current_rate']) != '') {
				$_new_sim_assignment['current_rate'] = trim($_POST['current_rate']);
			}
			
			#ban
			if (trim($_POST['ban']) != '') {
				$_new_sim_assignment['ban'] = trim($_POST['ban']);
			}
			
			#vip 
			if ($_POST['vip'] != '') {
				$_new_sim_assignment['vip'] = (int)$_POST['vip'];
			}
			
			#int_calling 
			if ($_POST['int_calling'] != '') {
				$_new_sim_assignment['int_calling'] = (int)$_POST['int_calling'];
			}
			
			#int_voice_roam 
			if ($_POST['int_voice_roam'] != '') {
				$_new_sim_assignment['int_voice_roam'] = (int)$_POST['int_voice_roam'];
			}
			
			#int_data_roam 
			if ($_POST['int_data_roam'] != '') {
				$_new_sim_assignment['int_data_roam'] = (int)$_POST['int_data_roam'];
			}
			
			#5g 
			if ($_POST['5g'] != '') {
				$_new_sim_assignment['5g'] = (int)$_POST['5g'];
			}
			
			#project 
			if (trim($_POST['project']) != '') {
				$_new_sim_assignment['project'] = trim($_POST['project']);
			}
			
			#description 
			if (trim($_POST['description']) != '') {
				$_new_sim_assignment['description'] = trim($_POST['description']);
			}
			
			#misc_mod 
			if (trim($_POST['misc_mod']) != '') {
				$_new_sim_assignment['misc_mod'] = trim($_POST['misc_mod']);
			}
			
			/*
			#admin_comment 
			if (trim($_POST['admin_comment']) != '') {
				$_new_sim_assignment['admin_comment'] = trim($_POST['admin_comment']);
			}
			*/
			
			#do we have anything to update?			
			if (!empty($_new_sim_assignment)) {
				$_new_sim_assignment['modified_by'] = (int)$Session->user['U_USER_ID'];
				$_new_sim_assignment['last_modified'] = date('Y-m-d H:i:s');
			}
			
			#did anything change?
			$_exclude_fields = array('created_by','modified_by','last_modified');
			$_changes_found = false;
			foreach($_new_sim_assignment AS $_field_key => $_field_data) {
				if (!in_array($_field_key,$_exclude_fields)) {
					#compare old vs new value
					if ($_field_data != $_orig_sim_assignment[$_field_key]) {
						$_changes_found = true;
						break;
					}
				}
			}
				
			#if we found changes, we save new values into database
			if ($_changes_found) {
				#push old/new value into history table
				$_new_sim_assignment_json = json_encode($_new_sim_assignment);
				$_orig_sim_assignment_json = json_encode($_orig_sim_assignment);
				
				$_sql_ary = array(
					'iccid'			=> $_iccid,
					'old_value'		=> $_orig_sim_assignment_json,
					'new_value'		=> $_new_sim_assignment_json,
					'date_added'	=> date('Y-m-d H:i:s'),
					'added_by'		=> (int)$Session->user['U_USER_ID']
				);

				#Run SQL query
				$build_result = $DB_old->sql_build_array_secure("INSERT", "sim_assignment_history", $_sql_ary);
				
				#prevent double sanitization, replace json objects
				$build_result['queryParams'][1] = $_orig_sim_assignment_json;
				$build_result['queryParams'][2] = $_new_sim_assignment_json;
				
				$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);


				$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "sim_assignments", $_new_sim_assignment);
			
				// Adding the WHERE clause
				$build_update_result['query'] .=  " WHERE iccid = ?";
				$build_update_result['queryParams'][] = $_iccid;
				$build_update_result['queryParamsType'] .= "s";

				$DB_SECURE->query($build_update_result['query'], $build_update_result['queryParams'], $build_update_result['queryParamsType']);

				#system message
				$_message = '<b class="text-success">SIM Assignment updated successfully. ICCID:'. $_iccid. '.</b>';
				
				#Audit
				$_audit = array(
					'new_value='.$_new_sim_assignment_json,
					'system_message=updated successfully',
					'modified_by='.$Session->user['U_USER_ID']
				);
				system_set_audit( string_get_word( 'Updated SIM Assignment' ), $_audit );
			}
			else {
				#system message
				$_message = '<b class="text-success">No changes found for SIM Assignment ICCID:'. $_iccid. '.</b>';
			}

			
			#do we have an admin comment to save?
			if (trim($_POST['admin_comment']) != '') {
				$_sql_ary = array(
					'iccid'			=> $_iccid,
					'comment_type'	=> 'admin',
					'comment'		=> $_POST['admin_comment'],
					'date_added'	=> date('Y-m-d H:i:s'),
					'added_by'		=> (int)$Session->user['U_USER_ID']
				);

				#Run SQL query
				$build_result = $DB_old->sql_build_array_secure("INSERT", "sim_assignment_comments", $_sql_ary);
				$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);

				#system message
				$_message .= ' <b class="text-success">Admin comment saved.</b>';
			}
			
			#store system message into master array
			$_ui_msg_arr[] = $_message;
		}
		
		#format all messages into flat message
		$_message = implode("<br/>",$_ui_msg_arr);
		
		#Return info
		$Session->AssignMessage( $_message );
		html_send_header( http_get_link('system',array( 'do'=>'sim_assignments' )));

		return true;	
	}
	/*
	* Function SIM Assignment Bulk Action Save()
	* Saving the SIM Assignment details.
	* @param none
	* @Return none
	*/	
	private function SIM_Assignment_Bulk_Action_Save(){
		global $DB,$DB_old,$DB_SECURE,$Session,$preferences;	
		$message = false;
		$_return_sim_assignments = (($_POST['return'] ?? '') === 'sim_assignments');

		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			if ($_return_sim_assignments) {
				html_send_header( http_get_link('system',array( 'do'=>'sim_assignments')));
			}
			else {
				html_send_header( http_get_link('users',array( 'do'=>'form','id'=>$_POST['id'] )));
			}
			
			return true;
		}
			
		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages

		// Fetch field values
		$valueIMSISelections = $_POST['bulk-action-selections'] ?? '';
		$valueAdminComment = $_POST['bulk-action-admin-comment'] ?? "";

		// Validation Rules
		
		//selections
		if (!$valueIMSISelections) {
			$validationError = true;
			$validationErrorMessage[] = "No assignment selections found.  Please try again.";
		}
		else {
			$_selections_arr = explode(",",$valueIMSISelections);
			
			foreach($_selections_arr AS $_selected_iccid) {
				if ($_selected_iccid && !preg_match('/^\d+$/', $_selected_iccid)) {
					$validationError = true;
					$validationErrorMessage[] = "Invalid assignment selections found.  Please try again.";
					break;
				}
			}
		}
		
		// Admin comment - no script tag
		if ($valueAdminComment && preg_match('/<script.*?>/i', $valueAdminComment)) {
				$validationError = true;
				$validationErrorMessage[] = "Admin comment cannot contain script tags.";
		}
		
		// If any validation failed
		if ($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			$Session->AssignMessage("<p>Invalid Parameters.  Please try again.</p> <ul>" . implode("", $errorListHtml) ."</ul>");
			
			html_send_header(http_get_link('system', array('do'=> 'sim_assignments',)));
			return true;
		}

		$_action_type = $_POST['bulk-action-type'];
		$_admin_comment = $_POST['bulk-action-admin-comment'];
		
		#if this is copy_sim_assignment action, we take out the master iccid first
		if ($_action_type == 'copy_sim_assignment') {
			$_simArr = explode("-",$_POST['bulk-action-selections']);
			$_master_iccid = $_simArr[0];
			$_selections = explode(",",$_simArr[1]);
			
			#pull master SIM assignment data
			$_master_sim_assignment = app_get_sim_assignments($_master_iccid);
			#remove unncessary columns returned from function
				unset($_master_sim_assignment['mod_by_fullname']);
				unset($_master_sim_assignment['sim_type_name']);
				unset($_master_sim_assignment['current_user_firstname']);
				unset($_master_sim_assignment['current_user_lastname']);
				unset($_master_sim_assignment['current_user_fullname']);
				unset($_master_sim_assignment['carrier']);
		}
		else {
			$_selections = explode(",",$_POST['bulk-action-selections']);
		}
		
		#list of iccid updated
		$_successful_iccid_arr = array();
		
		foreach($_selections AS $_iccid) {
			
			#are we deleting the SIM?
			if ($_action_type=='del') {
				#pull original SIM Assignment
				$_orig_sim_assignment = app_get_sim_assignments($_iccid);
				
				#delete from sim_assignments table
				$tablesToDeleteFrom = ["sim_assignments", "sim_assignment_history", "sim_assignment_comments"];
				foreach($tablesToDeleteFrom as $tableName) {
					$query = "DELETE FROM {$tableName} WHERE iccid = ?";
					$queryParams = [$_iccid];
					$queryParamsType = "s";

					$DB_SECURE->query($query, $queryParams, $queryParamsType);
				}
				
				#system message
				$_successful_iccid_arr[] = $_iccid;	
				
				#Audit
				$_audit = array(
					'old_value='.json_encode($_orig_sim_assignment),
					'system_message=deleted successfully',
					'modified_by='.$Session->user['U_USER_ID']
				);
				system_set_audit( string_get_word( 'Deleted SIM Assignment' ), $_audit );
			}
			else {
		
				#pull original SIM Assignment
				$_orig_sim_assignment = app_get_sim_assignments($_iccid);
				
				#remove unncessary columns returned from function
				unset($_orig_sim_assignment['mod_by_fullname']);
				unset($_orig_sim_assignment['sim_type_name']);
				unset($_orig_sim_assignment['current_user_firstname']);
				unset($_orig_sim_assignment['current_user_lastname']);
				unset($_orig_sim_assignment['current_user_fullname']);
				unset($_orig_sim_assignment['carrier']);
				
				if ($_action_type == 'copy_sim_assignment') {
					#build new SIM Assignment array based on master array
					$_new_sim_assignment = $_master_sim_assignment;
					
					##keep following values from original sim assignment
					$_new_sim_assignment['iccid'] = $_iccid;
					$_new_sim_assignment['msisdn'] = $_orig_sim_assignment['msisdn'];
					$_new_sim_assignment['imsi'] = $_orig_sim_assignment['imsi'];
					$_new_sim_assignment['created_by'] = $_orig_sim_assignment['created_by'];
					$_new_sim_assignment['date_created'] = $_orig_sim_assignment['date_created'];
					
					$_new_sim_assignment['modified_by'] = (int)$Session->user['U_USER_ID'];
					$_new_sim_assignment['last_modified'] = date('Y-m-d H:i:s');	
				}
				else {
					#build new SIM Assignment array
					$_new_sim_assignment = $_orig_sim_assignment;
					
					##overwritet following values
					$_new_sim_assignment['sim_status'] = $_action_type;
					$_new_sim_assignment['modified_by'] = (int)$Session->user['U_USER_ID'];
					$_new_sim_assignment['last_modified'] = date('Y-m-d H:i:s');
					
					#what type of action? for some, we'll remove specific field data
					#cancelled -> remove MSISDN
					if ($_action_type=="cancelled") {
						$_new_sim_assignment['msisdn'] = null;
					}
				}
				
				#we save new values into database
				
				#sanitize inputs
				$_sanitized_new_sim_assignment = sanitize_input($_new_sim_assignment);
				$_sanitized_orig_sim_assignment = sanitize_input($_orig_sim_assignment);
				
				#push old/new value into history table
				$_new_sim_assignment_json = json_encode($_sanitized_new_sim_assignment);
				$_orig_sim_assignment_json = json_encode($_sanitized_orig_sim_assignment);
				
				$_sql_ary = array(
					'iccid'			=> $_iccid,
					'old_value'		=> $_orig_sim_assignment_json,
					'new_value'		=> $_new_sim_assignment_json,
					'date_added'	=> date('Y-m-d H:i:s'),
					'added_by'		=> (int)$Session->user['U_USER_ID']
				);

				#Run SQL query
				$build_result = $DB_old->sql_build_array_secure("INSERT", "sim_assignment_history", $_sql_ary);
				
				#replace json objects to prevent double sanitization
				$build_result['queryParams'][1] = $_orig_sim_assignment_json;
				$build_result['queryParams'][2] = $_new_sim_assignment_json;
				
				$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);

				#unset iccid parameter from "Set" array as we don't need to overwrite this value
				unset($_new_sim_assignment['iccid']);
				$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "sim_assignments", $_new_sim_assignment);
			
				// Adding the WHERE clause
				$build_update_result['query'] .=  " WHERE iccid = ?";
				$build_update_result['queryParams'][] = $_iccid;
				$build_update_result['queryParamsType'] .= "s";

				$DB_SECURE->query($build_update_result['query'], $build_update_result['queryParams'], $build_update_result['queryParamsType']);
				
				#system message
				$_successful_iccid_arr[] = $_iccid;	
				
				#Audit
				$_audit = array(
					'new_value='.$_new_sim_assignment_json,
					'system_message=updated successfully',
					'modified_by='.$Session->user['U_USER_ID']
				);
				system_set_audit( string_get_word( 'Updated SIM Assignment' ), $_audit );
			
				#do we have an admin comment to save?
				if (trim($_admin_comment) != '') {
					$_sql_ary = array(
						'iccid'			=> $_iccid,
						'comment_type'	=> 'admin',
						'comment'		=> trim($_admin_comment),
						'date_added'	=> date('Y-m-d H:i:s'),
						'added_by'		=> (int)$Session->user['U_USER_ID']
					);

					#Run SQL query
					$build_result = $DB_old->sql_build_array_secure("INSERT", "sim_assignment_comments", $_sql_ary);
					$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);
				}
			}
		}

		if ($_action_type=='delete') {
			$_message = '<b class="text-success">SIM Assignment deleted successfully. ICCID:'. implode(', ',$_successful_iccid_arr). '.</b>';
		}
		else {
			$_message = '<b class="text-success">SIM Assignment updated successfully. ICCID:'. implode(', ',$_successful_iccid_arr). '.</b>';
		}
		
		#Return info
		$Session->AssignMessage( $_message );
		#do we have a return page listed? if yes, we will use it, if no, we will return to users form by default
		if ($_return_sim_assignments) {
			html_send_header( http_get_link('system',array( 'do'=>'sim_assignments')));
		}
		else {
			html_send_header( http_get_link('users',array( 'do'=>'form','id'=>$_POST['id'] )));
		}

		return true;	
	}
	/*
	* Function SIM Assignment Edit Group()
	* Bring up form to edit multiple SIMs.
	* @param none
	* @Return none
	*/	
	private function SIM_Assignment_Edit_Group(){
		global $DB,$Session,$preferences,$message;	
		global $data_selected_iccids,$data_sim_types,$data_users;
		global $dropdown;
		$message = false;
		
		//pull static data
		$data_sim_types = app_get_sim_types();
		$data_users = app_users_data();
		
		#extract ICCID selections
		$data_selected_iccids = explode(",",$_POST['edit_group-selections']);
		
		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();
		
		# Title
		$Session->title = html_set_title();

		# Load module template
		template_load( 'system.sim_assignment_edit_group_form' );
		system_garbage_collection();
		return true;	
	}
	/*
	* Function SIM Assignment Clone
	* Saving the SIM Assignment details.
	* @param none
	* @Return none
	*/	
	private function SIM_Assignment_Clone(){
		global $DB,$DB_old,$DB_SECURE,$Session,$preferences;	
		$message = false;

		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('system',array( 'do'=>'sim_assignments' )));
			return true;
		}
		
		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages

		// Fetch field values
		$valueMasterICCID = $_POST['id'] ?? '';
		$valueNewAssignments = $_POST['clone-action-new_assignments'] ?? '';
		$valueAdminComment = $_POST['clone-action-admin-comment'] ?? '';

		// Validation Rules

		// Master ICCID - Only numbers
		if ($valueMasterICCID=='' OR !preg_match('/^\d+$/', $valueMasterICCID)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid Target ICCID.  Please try again.";
		}
		
		// ICCID - Only numbers
		if ($valueNewAssignments) {
			$_assignment_arr = explode(",",$valueNewAssignments);
			foreach($_assignment_arr AS $_combo_pos => $_combo_str) {
				#combo pattern: ICCID-MSISDN-IMSI
				$_combo_arr = explode("-",$_combo_str);
				
				#all values should be numeric only
				foreach($_combo_arr AS $_pos=>$_num) {
					if ($_num && !preg_match('/^\d+$/', $_num)) {
						$validationError = true;
						$validationErrorMessage[] = "ICCID, MSISDN, IMSI can only contain numbers.";
						break;
					}
				}
			}
		}
				
		// Admin comment - no script tag
		if ($valueAdminComment && preg_match('/<script.*?>/i', $valueAdminComment)) {
				$validationError = true;
				$validationErrorMessage[] = "Admin comment cannot contain script tags.";
		}
		
		// If any validation failed
		if ($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			$Session->AssignMessage("<p>Invalid Parameters.  Please try again.</p> <ul>" . implode("", $errorListHtml) ."</ul>");
			
			html_send_header(http_get_link('system', array('do'=> 'sim_assignments',)));
			return true;
		}

		$_admin_comment = $_POST['clone-action-admin-comment'];
		$_master_iccid = $_POST['id'];
		
		#pull master SIM assignment data
		$_master_sim_assignment = app_get_sim_assignments($_master_iccid);
		
		#remove unncessary columns returned from function
		unset($_master_sim_assignment['mod_by_fullname']);
		unset($_master_sim_assignment['sim_type_name']);
		unset($_master_sim_assignment['current_user_firstname']);
		unset($_master_sim_assignment['current_user_lastname']);
		unset($_master_sim_assignment['current_user_fullname']);
		unset($_master_sim_assignment['carrier']);
		
		#extract new sim assignments unique fields iccid-msisdn-imsi
		$_new_sim_assignmentsArr = explode(",",$_POST['clone-action-new_assignments']);

		#go through each assignment and clone it into database
		$_successful_clone_arr = array();
		$_failed_clone_arr = array();
		foreach($_new_sim_assignmentsArr AS $_paramStr) {
			#we extract the string iccid-msisdn-imsi
			$_paramArr = explode("-",$_paramStr);
			$_new_iccid = $_paramArr[0];
			$_new_msisdn = $_paramArr[1];
			$_new_imsi = $_paramArr[2];
			
			#do we have this iccid yet?
			$_iccid_check = app_get_sim_assignments($_new_iccid);
			
			if (is_null($_iccid_check)) {
				#prepare for database
				#build new SIM Assignment array based on master array
				$_new_sim_assignment = $_master_sim_assignment;
				
				##change following values from new sim assignment parameters
				$_new_sim_assignment['iccid'] = $_new_iccid;
				$_new_sim_assignment['msisdn'] = $_new_msisdn;
				$_new_sim_assignment['imsi'] = $_new_imsi;
				$_new_sim_assignment['created_by'] = (int)$Session->user['U_USER_ID'];
				$_new_sim_assignment['date_created'] = date('Y-m-d H:i:s');
				
				$_new_sim_assignment['modified_by'] = (int)$Session->user['U_USER_ID'];
				$_new_sim_assignment['last_modified'] = date('Y-m-d H:i:s');	
				
				#create new sim assignment
				#Run SQL query
				$build_result = $DB_old->sql_build_array_secure("INSERT", "sim_assignments", $_new_sim_assignment);
							
				#reverse requestor field back to original string to prevent double sanitization
				$build_result['queryParams'][10] = $_master_sim_assignment['requestor'];

				$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);
		
				#Audit
				$_audit = array(
					'new_value='.json_encode($_new_sim_assignment),
					'system_message=insert successfully',
					'modified_by='.$Session->user['U_USER_ID']
				);
				system_set_audit( string_get_word( 'Inserted SIM Assignment' ), $_audit );
			
				#do we have an admin comment to save?
				if (trim($_admin_comment) != '') {
					$_sql_ary = array(
						'iccid'			=> $_new_iccid,
						'comment_type'	=> 'admin',
						'comment'		=> trim($_admin_comment),
						'date_added'	=> date('Y-m-d H:i:s'),
						'added_by'		=> (int)$Session->user['U_USER_ID']
					);

					#Run SQL query
					$build_result = $DB_old->sql_build_array_secure("INSERT", "sim_assignment_comments", $_sql_ary);
					$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);
				}

				#store for system message
				$_successful_clone_arr[] = "ICCID:".$_new_iccid.", MSISDN:".$_new_msisdn.", IMSI:".$_new_imsi;	
			}
			else {
				$_failed_clone_arr[] = "ICCID:".$_new_iccid.", MSISDN:".$_new_msisdn.", IMSI:".$_new_imsi;	
			}			
		}
		
		$_message = '<b class="text-success">Clone Result.<br/>Successful:<br/>'. implode('<br/>',$_successful_clone_arr). '.</b>';
		#do we have failed clones?
		if (!empty($_failed_clone_arr)) {
			$_message .= '<br/><b class="text-danger"><br/>Failed:<br/>'. implode('<br/>',$_failed_clone_arr). '.</b>';
		}		
		
		#Return info
		$Session->AssignMessage( $_message );
		html_send_header( http_get_link('system',array( 'do'=>'sim_assignments' )));

		return true;	
	}
	/*
	* Function SIM Assignment Change SIM
	* clone new SIM and cancel old SIM
	* @param none
	* @Return none
	*/	
	private function SIM_Assignment_Change_SIM(){
		global $DB,$DB_old,$DB_SECURE,$Session,$preferences;	
		$message = false;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('system',array( 'do'=>'sim_assignments' )));
			return true;
		}
		
		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages

		// Fetch field values
		$valueImsi = $_POST['change_sim-action-new_imsi'] ?? '';
		$valueIccid = $_POST['change_sim-action-new_iccid'] ?? '';
		$valueOrigIccid = $_POST['change_sim-action-original_iccid'] ?? '';
		$valueAdminComment = $_POST['change_sim-action-admin-comment'] ?? '';

		// Validation Rules

		// IMSI - Only numbers
		if ($valueImsi && !preg_match('/^\d+$/', $valueImsi)) {
			$validationError = true;
			$validationErrorMessage[] = "IMSI can only contain numbers.";
		}
		
		// ICCID - Only numbers
		if ($valueIccid && !preg_match('/^\d+$/', $valueIccid)) {
			$validationError = true;
			$validationErrorMessage[] = "ICCID can only contain numbers.";
		}
		
		// Orig ICCID - Only numbers
		if ($valueOrigIccid && !preg_match('/^\d+$/', $valueOrigIccid)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid Original ICCID.  Please try again.";
		}
		
		// Admin comment - no script tag
		if ($valueAdminComment && preg_match('/<script.*?>/i', $valueAdminComment)) {
				$validationError = true;
				$validationErrorMessage[] = "Admin comment cannot contain script tags.";
		}
		
		// If any validation failed
		if ($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			$Session->AssignMessage("<p>Invalid Parameters.  Please try again.</p> <ul>" . implode("", $errorListHtml) ."</ul>");
			
			html_send_header(http_get_link('system', array('do'=> 'sim_assignments',)));
			return true;
		}

		$_admin_comment = $_POST['change_sim-action-admin-comment'];
		$_original_iccid = $_POST['change_sim-action-original_iccid'];
		$_new_iccid = $_POST['change_sim-action-new_iccid'];
		$_new_imsi = $_POST['change_sim-action-new_imsi'];
		
		#check if the new iccid is being used already on the database
		$_new_sim_check = app_get_sim_assignments($_new_iccid);
		
		if (empty($_new_sim_check)) {  #ICCID is new
			#pull master SIM assignment data
			$_master_sim_assignment = app_get_sim_assignments($_original_iccid);
			#remove unncessary columns returned from function
			unset($_master_sim_assignment['mod_by_fullname']);
			unset($_master_sim_assignment['sim_type_name']);
			unset($_master_sim_assignment['current_user_firstname']);
			unset($_master_sim_assignment['current_user_lastname']);
			unset($_master_sim_assignment['current_user_fullname']);
			unset($_master_sim_assignment['carrier']);
					
			#prepare for database
			#build new SIM Assignment array based on master array
			$_new_sim_assignment = $_master_sim_assignment;
			
			##change following values from new sim assignment parameters
			$_new_sim_assignment['iccid'] = $_new_iccid;
			$_new_sim_assignment['imsi'] = $_new_imsi;
			$_new_sim_assignment['created_by'] = (int)$Session->user['U_USER_ID'];
			$_new_sim_assignment['date_created'] = date('Y-m-d H:i:s');
			$_new_sim_assignment['sim_status'] = 'active';
			$_new_sim_assignment['modified_by'] = (int)$Session->user['U_USER_ID'];
			$_new_sim_assignment['last_modified'] = date('Y-m-d H:i:s');	
			
			#clear VIP and 5G value as they should not carry to new SIM
			$_new_sim_assignment['5g'] = 0;
			$_new_sim_assignment['vip'] = 0;
			
			#create new sim assignment
			#Run SQL query
			$build_result = $DB_old->sql_build_array_secure("INSERT", "sim_assignments", $_new_sim_assignment);
			
			#we use original requestor string to prevent double sanitization which breaks special character
			$build_result['queryParams'][10] = $_new_sim_assignment['requestor'];

			$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);
			
			#Audit
			$_audit = array(
				'new_value='.json_encode($_new_sim_assignment),
				'system_message=insert successfully',
				'modified_by='.$Session->user['U_USER_ID']
			);
			system_set_audit( string_get_word( 'Inserted SIM Assignment' ), $_audit );
		
			#do we have an admin comment to save?
			if (trim($_admin_comment) != '') {
				$_sql_ary = array(
					'iccid'			=> $_new_iccid,
					'comment_type'	=> 'admin',
					'comment'		=> trim($_admin_comment),
					'date_added'	=> date('Y-m-d H:i:s'),
					'added_by'		=> (int)$Session->user['U_USER_ID']
				);

				#Run SQL query
				$build_result = $DB_old->sql_build_array_secure("INSERT", "sim_assignment_comments", $_sql_ary);
				$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);
			}

			#set original SIM assignment SIM status to cancelled
			#push old/new value into history table
			$_cancelled_sim_assignment = $_master_sim_assignment;
			$_cancelled_sim_assignment['sim_status'] = 'cancelled';
			$_cancelled_sim_assignment['modified_by'] = (int)$Session->user['U_USER_ID'];
			$_cancelled_sim_assignment['last_modified'] = date('Y-m-d H:i:s');	
			
			#sanitize inputs
			$_sanitized_cancelled_sim_assignment = sanitize_input($_cancelled_sim_assignment);
			$_sanitized_master_sim_assignment = sanitize_input($_master_sim_assignment);
			
			$_cancelled_sim_assignment_json = json_encode($_sanitized_cancelled_sim_assignment);
			$_orig_sim_assignment_json = json_encode($_sanitized_master_sim_assignment);
			
			$_sql_ary = array(
				'iccid'			=> $_original_iccid,
				'old_value'		=> $_orig_sim_assignment_json,
				'new_value'		=> $_cancelled_sim_assignment_json,
				'date_added'	=> date('Y-m-d H:i:s'),
				'added_by'		=> (int)$Session->user['U_USER_ID']
			);

			#Run SQL query
			$build_result = $DB_old->sql_build_array_secure("INSERT", "sim_assignment_history", $_sql_ary);
			
			#replace json objects to prevent double sanitization
			$build_result['queryParams'][1] = $_orig_sim_assignment_json;
			$build_result['queryParams'][2] = $_cancelled_sim_assignment_json;
			
			$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);
			
			#update sim assignment on sim assignments table	
			$build_update_result['query'] = "UPDATE sim_assignments SET sim_status='cancelled', modified_by = ?, last_modified = ? WHERE iccid = ?";
			$build_update_result['queryParams'] = [(int)$Session->user['U_USER_ID'],date('Y-m-d H:i:s'),$_original_iccid];
			$build_update_result['queryParamsType'] = "iss";

			$DB_SECURE->query($build_update_result['query'], $build_update_result['queryParams'], $build_update_result['queryParamsType']);
			
			#Audit
			$_audit = array(
				'new_value='.$_cancelled_sim_assignment_json,
				'system_message=cancelled successfully',
				'modified_by='.$Session->user['U_USER_ID']
			);
			system_set_audit( string_get_word( 'Cancelled SIM Assignment' ), $_audit );
			
			#system message
			$_message = '<b class="text-success">SIM Assignment changed successfully. NEW ICCID:'. $_new_iccid. ', OLD ICCID:'. $_original_iccid .'.</b>';
		}
		else {  #iccid already used			
			#system message
			$_message = '<b class="text-danger">ICCID '. $_new_iccid. ' already exist.</b>';
		}
		
		
		#Return info
		$Session->AssignMessage( $_message );
		html_send_header( http_get_link('system',array( 'do'=>'sim_assignments' )));

		return true;	
	}
	/*
	* Function SIM Expiry Range Change
	* update configuration table value
	* @param none
	* @Return none
	*/	
	private function SIM_Expiry_Range_Change(){
		global $DB,$DB_SECURE,$Session,$preferences;	
		$message = false;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('system',array( 'do'=>'main' )));
			return true;
		}

		$_new_expiry_range = intval($_POST['new_sim_expiry_range'],10);
		
		#double check if new expiry range value is 1-365
		if ($_new_expiry_range > 0 AND $_new_expiry_range <= 365) {
			#update configuration table row sim_expiry_range => configvalue
			$query = "
				UPDATE configuration
				SET configvalue = ?
				WHERE configname = ?
			";
			$queryParams = [(int)$_new_expiry_range, "sim_expiry_range"];
			$queryParamsType = "is";
			$DB_SECURE->query($query, $queryParams, $queryParamsType);
			
			#Audit
			$_audit = array(
				'new_value='. $_new_expiry_range,
				'system_message=updated successfully',
				'modified_by='.$Session->user['U_USER_ID']
			);
			system_set_audit( string_get_word( 'SIM Expiry Range Change' ), $_audit );
			
			#system message
			$_message = '<b class="text-success">SIM Expiry Range changed successfully. NEW SIM Expiry Range:'. $_new_expiry_range. '.</b>';
			
		}
		else {
			#system message
			$_message = '<b class="text-danger">SIM Expiry Range changed failed. Invalid value:'. $_POST['new_sim_expiry_range']. '.</b>';
		}
		
		#Return info
		$Session->AssignMessage( $_message );
		html_send_header( http_get_link('system',array( 'do'=>'main' )));

		return true;	
	}
	/*
	* Function SIM Assignment export()
	* Export the SIM Assignment details to Excel
	* @param none
	* @Return Excel
	*/	
	private function SIM_Assignment_Export(){
		global $Session,$DB,$DB_SECURE,$hiddens,$pagination,$message,$preferences;
		global $data_sim_assignments_users, $data_sim_assignments,$data_extra_url;

		$_extra_url = json_decode($_GET['extra_url'],true);


		// TODO: VALIDATION
		// #INPUT VALIDATIONS
		$validationError = false; // Flag to track if any validation fails
    $validationErrorMessage = []; // Array to store error messages

    // SEARCH VALUES
    $valueIccid = sanitize_input(trim($_extra_url['search_iccid'] ?? ''));
    $valueMsisdn = sanitize_input(trim($_extra_url['search_msisdn'] ?? ''));
    $valueImsi = sanitize_input(trim($_extra_url['search_imsi'] ?? ''));
    $valueBan = sanitize_input(trim($_extra_url['search_ban'] ?? ''));
    $valueRequestor = sanitize_input(trim($_extra_url['search_requestor'] ?? ''));
    $valueVip = sanitize_input(trim($_extra_url['search_vip'] ?? ''));
    $valueProject = sanitize_input(trim($_extra_url['search_project'] ?? ''));

		// FILTER VALUES
		$valueStatus = sanitize_input(trim($_extra_url['filter-status']));
		$valueSimCategory = sanitize_input(trim($_extra_url['filter-sim_category']));
		$valueCarrier = sanitize_input(trim($_extra_url['filter-carrier']));
		$valueSimUser = sanitize_input(trim($_extra_url['filter-current_sim_user']));

    // Validation Rules

    // valueIccid - Only numbers
    if (!empty($valueIccid) && !preg_match('/^\d+$/', $valueIccid)) {
        $validationError = true;
        $validationErrorMessage[] = "ICCID can only contain numbers.";
    }

    // valueMsisdn - Only numbers and '-'
    if (!empty($valueMsisdn) && !preg_match('/^[\d-]+$/', $valueMsisdn)) {
        $validationError = true;
        $validationErrorMessage[] = "MSISDN can only contain numbers and '-'.";
    }

    // valueImsi - Only numbers
    if (!empty($valueImsi) && !preg_match('/^\d+$/', $valueImsi)) {
        $validationError = true;
        $validationErrorMessage[] = "IMSI can only contain numbers.";
    }

    // valueBan - Only numbers
    if (!empty($valueBan) && !preg_match('/^\d+$/', $valueBan)) {
        $validationError = true;
        $validationErrorMessage[] = "BAN can only contain numbers.";
    }

    // valueRequestor - Alphabets, numbers, and spaces
    if (!empty($valueRequestor) && !preg_match('/^[a-zA-Z0-9 ]+$/', $valueRequestor)) {
        $validationError = true;
        $validationErrorMessage[] = "Requestor can only contain alphabets, numbers, and spaces.";
    }

    // valueVip - Only 0 or 1
    if (!empty($valueVip) && !preg_match('/^[01]$/', $valueVip)) {
        $validationError = true;
        $validationErrorMessage[] = "VIP can only be 0 or 1.";
    }

    // valueProject - No <script> tags or any HTML tags
    if (!empty($valueProject) && (preg_match('/<[^>]*script.*?>.*<\/.*script.*?>/i', $valueProject) || preg_match('/<.*?>/i', $valueProject))) {
        $validationError = true;
        $validationErrorMessage[] = "Project field cannot contain any tags.";
    }

		// valueStatus - Accepted values: ['active', 'cancelled', 'not activated', 'suspended']
		$allowedStatusValues = ['active', 'cancelled', 'not activated', 'suspended'];
		if ($valueStatus && !in_array(strtolower($valueStatus), $allowedStatusValues)) {
				$validationError = true;
				$validationErrorMessage[] = "Status can only be 'active', 'cancelled', 'not activated', or 'suspended'.";
		}

		// valueSimCategory - Accepted values: ['POSTPAID', 'Prepaid_MVNOs', 'Jasper', 'Lab']
		$allowedSimCategories = ['POSTPAID', 'Prepaid_MVNOs', 'Jasper', 'Lab'];
		if ($valueSimCategory && !in_array($valueSimCategory, $allowedSimCategories)) {
				$validationError = true;
				$validationErrorMessage[] = "SIM Category can only be 'POSTPAID', 'Prepaid_MVNOs', 'Jasper', or 'Lab'.";
		}

		// valueCarrier - Accepted values: 1, 2, 3
		$allowedCarrierValues = ['1', '2', '3'];
		if ($valueCarrier && !in_array($valueCarrier, $allowedCarrierValues)) {
				$validationError = true;
				$validationErrorMessage[] = "Carrier can only be 1, 2, or 3.";
		}

		// valueSimUser - Only numbers
		if ($valueSimUser && !preg_match('/^\d+$/', $valueSimUser)) {
				$validationError = true;
				$validationErrorMessage[] = "SIM User can only contain numbers.";
		}

    // If any validation failed
    if ($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			$Session->AssignMessage("<p>Invalid Parameters</p> <ul>" . implode("", $errorListHtml) ."</ul>");
			html_send_header(http_get_link('system', array('do'=> 'sim_assignments')));
			return true;
    }

		$_sql_where = '';
		$whereClause = [];
		$queryParams = [];
		$queryParamsType = "";


		#did we set any filter?
		if( $valueStatus != '0' AND $valueStatus != '' )
		{ 
			$whereClause[] = 's.sim_status = ?';
			$queryParams[] = $valueStatus;
			$queryParamsType .= "s";
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 's.sim_status = "' . $valueStatus .'"';
		}
		
		if( $valueSimUser != '0' AND $valueSimUser != '' )
		{ 
			$whereClause[] = 's.current_sim_user = ?';
			$queryParams[] = $valueSimUser;
			$queryParamsType .= "s";
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 's.current_sim_user = "' . $valueSimUser .'"';
		}
		
		if( $valueSimCategory != '0' AND $valueSimCategory != '' )
		{ 
			$whereClause[] = 's.sim_category = ?';
			$queryParams[] = $valueSimCategory;
			$queryParamsType .= "s";
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 's.sim_category = "' . $valueSimCategory .'"';
		}
		
		if( $valueCarrier != '0' AND $valueCarrier != '' )
		{ 
			$whereClause[] = 'b.carrier = ?';
			$queryParams[] = (int)$valueCarrier;
			$queryParamsType .= "i";
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'b.carrier = "' . $valueCarrier .'"';
		}
		
		#Do we have a search term?
		if (trim($_extra_url['search_iccid']) != '' OR trim($_extra_url['search_msisdn']) != '' OR trim($_extra_url['search_imsi']) != '' OR trim($_extra_url['search_ban']) != '' OR trim($_extra_url['search_requestor']) != '' OR trim($_extra_url['search_vip']) != '' OR trim($_extra_url['search_project']) != '') {
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' );
			
			#search array
			$_search_arr = array();
			
			#ICCID
			if (trim($valueIccid != '')) {
				
				$whereClause[] = 's.iccid LIKE ?';
				$_search_arr[] = 's.iccid LIKE "'.trim($valueIccid).'"';
				
				$queryParams[] = '%'.$valueIccid.'%';
				$queryParamsType .= "s";
			}
			
			#MSISDN
			if (trim($valueMsisdn != '')) {
				$whereClause[] = 's.msisdn LIKE ?';
				$_search_arr[] = 's.msisdn LIKE "'.trim($valueMsisdn).'"';
				
				$queryParams[] = '%'.$valueMsisdn.'%';
				$queryParamsType .= "s";
			}
			
			#imsi
			if (trim($valueImsi != '')) {
				$whereClause[] = 's.imsi LIKE ?';
				$_search_arr[] = 's.imsi LIKE "'.trim($valueImsi).'"';
				
				$queryParams[] = '%'.$valueImsi.'%';
				$queryParamsType .= "s";
			}
			
			#ban
			if (trim($valueBan != '')) {
				$whereClause[] = 's.ban LIKE ?';
				$_search_arr[] = 's.ban LIKE "'.trim($valueBan).'"';
				
				$queryParams[] = '%'.$valueBan.'%';
				$queryParamsType .= "s";
			}
			
			#requestor
			if (trim($valueRequestor != '')) {
				$whereClause[] = 's.requestor LIKE ?';
				$queryParams[] = '%'.$valueRequestor.'%';
				$queryParamsType .= "s";
				$_search_arr[] = 's.requestor LIKE "%'.trim($valueRequestor).'%"';
			}
			
			#vip
			if ($valueVip != '') {
				$whereClause[] = 's.vip = ?';
				$queryParams[] = (int)$valueVip;
				$queryParamsType .= "i";
				$_search_arr[] = 's.vip='.$valueVip;
			}
			
			#project
			if (trim($valueProject != '')) {
				$whereClause[] = 's.project LIKE ?';
				$queryParams[] = '%'.$valueProject.'%';
				$queryParamsType .= "s";
				$_search_arr[] = 's.project LIKE "%'.trim($valueProject).'%"';
			}
			
			$_sql_where .= '('. implode(' AND ',$_search_arr) .')';
		}		
		
		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns_sim_assignments[ $this->_f_default ], $this->_f_columns_sim_assignments, http_get_var( _Q_VAR_ORDER ), $this->_f_order );
		$_sql_group		= '';
		#

		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		
		#get sim assignments data
		$whereClauseArray = [
			"query" => $whereClause,
			"queryParams" => $queryParams,
			"queryParamsType" => $queryParamsType
		];

		$data_sim_assignments = app_get_sim_assignments(null,$whereClauseArray,'',$_sql_sort,$_sql_group);

		#format data header and columns 
		$_final_arr = array();
		foreach($data_sim_assignments AS $_id => $_data) {
			$_final_arr[$_id] = array(
				'ICCID' 		=> $_data['iccid'],
				'MSISDN' 		=> $_data['msisdn'],
				'IMSI' 			=> $_data['imsi'],
				'BAN' 			=> $_data['ban'],
				'Status' 		=> $_data['sim_status'],
				'SIM Category' 	=> $_data['sim_category'],
				'SIM Type' 		=> $_data['sim_type_name'],
				'Requestor' 	=> $_data['requestor'],
				'Current User' 	=> $_data['current_user_fullname'],
				'Current Rate'	=> $_data['current_rate'],
				'Int. Calling' 	=> $_data['int_calling'],
				'Int. Voice Roam' 	=> $_data['int_voice_roam'],
				'Int. Data Roam' 	=> $_data['int_data_roam'],
				'Misc. Mod' 	=> $_data['misc_mod'],
				'5G' 			=> $_data['5g'],
				'VIP' 			=> $_data['vip'],
				'Project' 		=> $_data['project'],
				'Description' 	=> $_data['description'],
				'Date Given Out' 	=> $_data['given_out'],
				'Date Expire' 	=> $_data['expire_date'],
				'Last Modified' => $_data['last_modified'],
				'Modified By' 	=> $_data['mod_by_fullname'],
			);
		}
		
		app_export_csv($_final_arr, 'sim_assignment_export');
		
		return true;		
	}
}
?>