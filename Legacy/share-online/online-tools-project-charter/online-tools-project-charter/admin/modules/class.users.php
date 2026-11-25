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
		4=>'company',
		5=>'stakeholder_name',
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
		if( (bool)$preferences['access']['pc'] != true )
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
			case('groups'):
				$this->Groups();
			break;		
			case('group_form'):
				$this->Group_Form();
			break;	
			case('group_form_save'):
				$this->Group_Form_Save();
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

		try {
			$validateData = $_POST;
			
			$validationRules = [
				[
					'id' => 'search',
					'fieldName' => 'Search',
					'mandatory' => false,
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
				],
				[
					'id' => 'filter-group',
					'fieldName' => 'Group Filter',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('users',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('users',array( 'do'=>'main' )) );
			return true;
		}
		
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
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . "firstname REGEXP '". $_search_query_set ."' OR lastname REGEXP '". $_search_query_set ."' OR g.name='". $_search_query ."' OR company REGEXP '". $_search_query_set ."' OR s.label_name='". $_search_query ."' ";

			$_sql_where .= ((strcmp(strtolower($_search_query),'inactive')==0)?'OR enabled=0':'')." ".((strcmp(strtolower($_search_query),'active')==0)?'OR enabled=1':'');

			$whereClause[] = ((!empty($whereClause))? " AND " : "") . "firstname LIKE ? OR lastname LIKE ? OR g.name = ? OR company LIKE ? OR s.label_name=?";
			$queryParams[] = "%{$_search_query}%";
			$queryParams[] = "%{$_search_query}%";
			$queryParams[] = $_search_query;
			$queryParams[] = "%{$_search_query}%";
			$queryParams[] = $_search_query;
			$queryParamsType .= "sssss";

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
		$data_users_groups = app_groups_data( null );
		//Sort groups alphabetically by group_name while maintaining key associations
		uasort($data_users_groups, function($a, $b) {
			return strcmp($a['group_name'], $b['group_name']);
		});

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
	 * Show the Groups main page
	 * @return bool
	 */
	private function Groups(){
		global $Session,$DB,$DB_SECURE,$hiddens,$message,$preferences;
		global $data_users_groups;
			
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'users',
			_Q_VAR_ACTION		=> ''
		);
		
		
		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns[ $this->_f_default ], $this->_f_columns, http_get_var( _Q_VAR_ORDER ), $this->_f_order );
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
			
		#get all users groups
		$_sql = "
			SELECT g.group_id, g.name, g.admin_access, g.preferences
			FROM groups AS g
			ORDER BY g.name";

		$result = $DB_SECURE->query($_sql);
		$rows = $result->findAll();

		$data_users_groups = ['groups' => []];

		foreach ($rows as $_data) {
			$data_users_groups['groups'][$_data['group_id']] = $_data;
			$data_users_groups['groups'][$_data['group_id']]['preferences'] = json_decode($_data['preferences'], true);

			// Count active users
			$_sql_active = "
				SELECT COUNT(user_id) AS user_count
				FROM users
				WHERE group_id = ? AND enabled = ?
				GROUP BY group_id";

			$sqlParams = [(int)$_data['group_id'], 1];
			$sqlParamsType = "ii";

			$result_active = $DB_SECURE->query($_sql_active, $sqlParams, $sqlParamsType);
			$_data_active = $result_active->findOne();
			$data_users_groups['groups'][$_data['group_id']]['active_users'] = $_data_active['user_count'] ?? 0;

			// Count inactive users
			$_sql_inactive = "
				SELECT COUNT(user_id) AS user_count
				FROM users
				WHERE group_id = ? AND enabled = ?
				GROUP BY group_id";

			$sqlParams = [(int)$_data['group_id'], 0];
			$sqlParamsType = "ii";

			$result_inactive = $DB_SECURE->query($_sql_inactive, $sqlParams, $sqlParamsType);
			$_data_inactive = $result_inactive->findOne();
			$data_users_groups['groups'][$_data['group_id']]['inactive_users'] = $_data_inactive['user_count'] ?? 0;
		}

		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();

		# Load module template
		template_load( 'groups',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the group form
	 * @return bool
	 */
	private function Group_Form(){

		
		#global variables declared for users form template
		global $Session,$DB,$DB_SECURE,$hiddens,$message,$preferences;
		global $data_group,$data_users_references;
		global $dropdown;
		
		$_group_id = $_GET['id'];
		
		#get group info
		if (isset($_group_id)) {
			#get all users groups
			$_sql = "
				SELECT 
					g.group_id, 
					g.name, 
					COUNT(u.group_id) AS active_users, 
					g.admin_access,
					g.preferences
				FROM groups AS g
				LEFT JOIN users AS u ON u.group_id = g.group_id
				WHERE g.group_id = ?
				GROUP BY u.group_id, g.name
				ORDER BY g.name";

			$sqlParams = [(int)$_group_id];
			$sqlParamsType = "i";

			$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			$data_group = $result->findOne();
			
			$data_group['preferences'] = json_decode($data_group['preferences'],true);
		}
		
		# For users form template
		$dropdown['data_tier'] = app_tiers_data(null);
		
		#generate new CSRF token
		create_csrf_token();

		# Set message
		$message = $Session->GetMessage();
		
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'group.form' );
		system_garbage_collection();
		return true;		
	}
	/*
	* Function Group_Form_Save()
	* Saving the user group form. Either a new group will be created or an existing group will be updated.
	* @param none
	* @Return none. group form will be saved.
	*/	
	private function Group_Form_Save(){
		global $DB,$DB_SECURE,$DB_old,$Session;
		$vars = $_POST;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('users',array( 'do'=>'groups' )) );
			return true;
		}

		try {
			$validateData = $_POST;

			$checkAccessPermissions = function ($array) {
				foreach ($array as $key => $value) {
					if ($value != "true" && $value != "false") {
						return false;
					}
				}
				return true;
			}; 
			
			$checkStakeholders = function ($array) {
				foreach ($array as $value) {
					if (!is_numeric($value)) {
						return false;
					}
				}
				return true;
			}; 

			$validationRules = [
				[
						'id' => 'name',
						'fieldName' => 'Group Name',
						'mandatory' => true,
						'rules' => ['/^[A-Za-z ]+$/'],
						'errorMessage' => 'Invalid group name. Names can only contain alphabets, and space.'
				],
				[
						'id' => 'admin_access',
						'fieldName' => 'Admin Access',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'tier_access',
						'fieldName' => 'Tier Access',
						'mandatory' => false,
						'rules' => ['/^(1,2,3,4,5,7,8,9|6|1,2,3,4,5,6,7,8,9)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'show_all',
						'fieldName' => 'Show All Projects',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'delete',
						'fieldName' => 'Delete Project',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'pc_v',
						'fieldName' => 'Modify PC-V',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'audit_data',
						'fieldName' => 'Audit Data',
						'mandatory' => false,
						'rules' => ['/^(None|RO|RW)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'add',
						'fieldName' => 'Add New Project',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'close',
						'fieldName' => 'Close Project',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'show_lte_bands_table',
						'fieldName' => 'Show Bands Info Tabs',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'summary_tab',
						'fieldName' => 'Summary',
						'mandatory' => false,
						'rules' => ['/^(HIDE|RO|RW)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'additional_information_tab',
						'fieldName' => 'Additional Information',
						'mandatory' => false,
						'rules' => ['/^(HIDE|RO|RW)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'trp_tab',
						'fieldName' => 'TRP',
						'mandatory' => false,
						'rules' => ['/^(HIDE|RO|RW)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'show_history',
						'fieldName' => 'Show History Tab',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'device_specification_tab',
						'fieldName' => 'Device Specification',
						'mandatory' => false,
						'rules' => ['/^(HIDE|RO|RW)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'project_assets_tab',
						'fieldName' => 'Project Assets',
						'mandatory' => false,
						'rules' => ['/^(HIDE|RO|RW)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'scope_matrix_tab',
						'fieldName' => 'Scope Matrix',
						'mandatory' => false,
						'rules' => ['/^(HIDE|RO|RW)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'design_package_tab',
						'fieldName' => 'Design Package',
						'mandatory' => false,
						'rules' => ['/^(HIDE|RO|RW)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'show_device_family',
						'fieldName' => 'Show Device Family Tab',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'schedule',
						'fieldName' => 'Access Project Schedule',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'schedule_overview',
						'fieldName' => 'Schedule Overview',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'search',
						'fieldName' => 'Project Data Search Functions',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'parser',
						'fieldName' => 'Standalone Log Parser',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'asbuilt_view',
						'fieldName' => 'Access Permission',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'asbuilt_reports',
						'fieldName' => 'Reports',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'asbuilt_show_hidden_projects',
						'fieldName' => 'Show Hidden Projects',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
						'id' => 'asbuilt_add',
						'fieldName' => 'Add Project',
						'mandatory' => false,
						'rules' => ['/^(0|1)$/'],
						'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('users',array( 'do'=>'group_form' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('users',array( 'do'=>'group_form' )) );
			return true;
		}

		
		#build projects data
		$_projects = array (
			'tier_access'			=> $vars['tier_access'],
			'show_all'				=> (bool)$vars['show_all'],
			'add' 					=> (bool)$vars['add'],
			'delete'				=> (bool)$vars['delete'],
			'close'					=> (bool)$vars['close'],
			'show_lte_bands_table'	=> (bool)$vars['show_lte_bands_table'],
			'show_device_family'	=> (bool)$vars['show_device_family'],
			'schedule'				=> (bool)$vars['schedule'],
			'pc_v'					=> (bool)$vars['pc_v'],
			'schedule_overview'		=> (bool)$vars['schedule_overview'],
			'show_history'			=> (bool)$vars['show_history'],
			'audit_data'			=> $vars['audit_data'],
			'search'				=> (bool)$vars['search'],
			'parser'				=> (bool)$vars['parser'],
		);
		
		#build tabs data		
		$_tabs = array (
			'Summary'					=> array ( ($vars['summary_tab']!='HIDE'?true:false),$vars['summary_tab'] ),
			'Device Specification'		=> array ( ($vars['device_specification_tab']!='HIDE'?true:false),$vars['device_specification_tab'] ),
			'Scope Matrix'				=> array ( ($vars['scope_matrix_tab']!='HIDE'?true:false),$vars['scope_matrix_tab'] ),
			'Design Package'			=> array ( ($vars['design_package_tab']!='HIDE'?true:false),$vars['design_package_tab'] ),
			'TRP'						=> array ( ($vars['trp_tab']!='HIDE'?true:false),$vars['trp_tab'] ),
			'Additional Information'	=> array ( ($vars['additional_information_tab']!='HIDE'?true:false),$vars['additional_information_tab'] ),
			'Project Assets'			=> array ( ($vars['project_assets_tab']!='HIDE'?true:false),$vars['project_assets_tab'] ),
		);
		
		#build asbuilt data
		$_asbuilt = array (
			'view'					=> (bool)$vars['asbuilt_view'],
			'reports'				=> (bool)$vars['asbuilt_reports'],
			'show_hidden_projects'	=> (bool)$vars['asbuilt_show_hidden_projects'],
			'add'					=> (bool)$vars['asbuilt_add'],
		);
		
		#include above data arrays under preferences, store in database in json format
		$_preferences = array (
			'projects' 	=> $_projects,
			'tabs'		=> $_tabs,
			'asbuilt'	=> $_asbuilt,
		);
				
		#get values from the form
		$_sql_ary = array(
			'name'			=> trim($vars['name']),
			'admin_access'	=> $vars['admin_access'],
			'preferences'	=> json_encode($_preferences)
		);
							
		//-------------------------------
		//  Adding new group to database
		//-------------------------------			
		if ($vars['id'] == 0) {
			#default values
			$_sql_ary['editable'] = 0;
			$_sql_ary['color'] = null;
			$_sql_ary['description'] = null;
			
			$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "groups", $_sql_ary);

			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);	

			$_message = sprintf( string_get_word('Group <b>%s</b> has been added.'), $_sql_ary['name']);						
			system_set_audit( string_get_word( 'New Group Added' ), array($_sql_ary['name']) );	
		}
		//-------------------------------
		//	Updating existing group
		//-------------------------------
		else {
			//Updating users table
			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "groups", $_sql_ary);

			$build_update_result['query'] .= " WHERE group_id = ?";
			$build_update_result['queryParams'][] = (int)$vars['id'];
			$build_update_result['queryParamsType'] .= "i";

			$DB_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);

			//--------------------------------
			//  Printing the system message
			//--------------------------------
			$_message = sprintf( string_get_word('Group <b>%s</b> has been updated.'), $_sql_ary['name']);	

			system_set_audit( string_get_word( 'Group Update' ),(array) $_sql_ary['name'] );							
		}		

		#Unset
		unset( $_sql_ary );
		
		#Return info
		$Session->AssignMessage( $_message );

		html_send_header( http_get_link('users',array_merge( array( 'do'=>'groups' ),(array)$_http_qry_str) ) );
		return true;
	}
	/**
	 * Show the user form
	 * @return bool
	 */
	private function Form(){
		
		#global variables declared for users form template
		global $message,$Session;
		global $data_users, $data_modules, $data_users_references;
		global $dropdown;
		
		# For users form template
		$dropdown['data_vendor'] = app_vendors_data( null );
		$dropdown['data_ldapflag'] = app_enabled_data();
		$dropdown['data_admin'] = app_admin_data();
		$dropdown['data_wo_manager'] = app_admin_data();
		$dropdown['data_enabled'] = app_active_data();
		$dropdown['data_groups'] = app_groups_data( null,'','','name');
		//Sort groups alphabetically by group_name while maintaining key associations
		uasort($dropdown['data_groups'], function($a, $b) {
			return strcmp($a['group_name'], $b['group_name']);
		});
		$where_clause = [
			"query" => "is_enabled=?",
			"queryParams" => [1],
			"queryParamsType" => "i"
		];
		$dropdown['data_stakeholders'] = app_stakeholders_items_data( null,$where_clause,'','label_order');
		$dropdown['data_labs'] = app_labs_data(null);
		$data_users = app_users_data(http_get_var('id'));
		$data_users['preferences'] = json_decode($data_users['preferences'],true);
		$data_users_references['vendor'] = app_users_references_data (http_get_var('id'),"ref_type='VENDOR'");
		$data_users_references['lab'] = app_users_references_data (http_get_var('id'),"ref_type='LAB'");
		$whereArray = ['query' => 'enabled=?', 'queryParams' => [1], 'queryParamsType' => "i"];
		$data_modules = app_modules_data( null , $whereArray,'','name');
		#check if user is a WO manager
		$_WO_managers = explode(',',config_load('WO_request_recipients_user_id'));
		
		if (in_array(http_get_var('id'),$_WO_managers)) {
			$data_users['wo_manager'] = 1;
		}
		else {
			$data_users['wo_manager'] = 0;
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
	
	/*
	* Function Save()
	* Saving the users form. Either a new user will be created or an existing user will be updated.
	* @param none
	* @Return none. users form will be saved.
	* Written by Kenny Wong
	*/	
	private function Save(){
		global $DB,$DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('users',array( 'do'=>'main' )) );
			return true;
		}

		try {
			$validateData = $_POST;

			$checkAccessPermissions = function ($array) {
				foreach ($array as $key => $value) {
					if ($value != "true" && $value != "false") {
						return false;
					}
				}
				return true;
			}; 
			
			$checkStakeholders = function ($array) {
				foreach ($array as $value) {
					if (!is_numeric($value)) {
						return false;
					}
				}
				return true;
			}; 

			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'user id',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid user id.'
				],
				[
					'id' => 'group',
					'fieldName' => 'User group',
					'mandatory' => true,
					'rules' => ['/^\d+$/'],
					'errorMessage' => 'Invalid selection. Please select from the drop down list.'
				],
				[
					'id' => 'firstname',
					'fieldName' => 'First Name',
					'mandatory' => true,
					'rules' => ['/^[a-zA-Z\'-]+$/'],
					'errorMessage' => 'Invalid first name. Names can only contain alphabets, hyphens, and apostrophes.'
				],
				[
					'id' => 'lastname',
					'fieldName' => 'Last Name',
					'mandatory' => true,
					'rules' => ['/^[a-zA-Z\'-]+$/'],
					'errorMessage' => 'Invalid last name. Names can only contain alphabets, hyphens, and apostrophes.'
				],
				[
					'id' => 'company',
					'fieldName' => 'Company Name',
					'mandatory' => true,
					'rules' => ['/^[a-zA-Z\'\s-]+$/'],
					'errorMessage' => 'Invalid company name. Names can only contain alphabets, hyphens, space, and apostrophes.'
				],
				[
					'id' => 'role',
					'fieldName' => 'Role',
					'mandatory' => false,
					'rules' => ['/^[a-zA-Z\'\s-]+$/'],
					'errorMessage' => 'Invalid company name. Names can only contain alphabets, hyphens, space, and apostrophes.'
				],
				[
					'id' => 'email',
					'fieldName' => 'Email Address',
					'mandatory' => true,
					'rules' => ['/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/'],
					'errorMessage' => 'Invalid email address. Please provide a valid email in the format: example@domain.com.'
				],
				[
					'id' => 'enabled',
					'fieldName' => 'Account Status',
					'mandatory' => false,
					'rules' => ['/^[01]$/'],
					'errorMessage' => 'Invalid selection. Please select from the drop down list.'
				],
				[
					'id' => 'admin',
					'fieldName' => 'Admin Access',
					'mandatory' => false,
					'rules' => ['/^[01]$/'],
					'errorMessage' => 'Invalid selection. Please select from the drop down list.'
				],
				[
					'id' => 'wo_manager',
					'fieldName' => 'Work Order Manager',
					'mandatory' => false,
					'rules' => ['/^[01]$/'],
					'errorMessage' => 'Invalid selection. Please select from the drop down list.'
				],
				[
					'id' => 'stakeholder',
					'fieldName' => 'Stakeholder Group',
					'mandatory' => false,
					'rules' => [$checkStakeholders],
					'errorMessage' => 'Invalid selection. Please select from the available options.'
				],
				[
					'id' => 'access',
					'fieldName' => 'Access Permissions',
					'mandatory' => false,
					'rules' => [$checkAccessPermissions],
					'errorMessage' => 'Invalid selection. Please select from the available options.'
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			// Return link
			$returnLink = '';
			$userId = (int)$validateData['id'];
			
			if($userId > 0) {
				$returnLink = http_get_link('users',array( 'do'=>'form', 'id' =>  $userId));
			} else {
				$returnLink = http_get_link('users',array( 'do'=>'form'));
			}

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( $returnLink);
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( $returnLink);
			return true;
		}

		//-------------------------------------------
		//	Get selected user and preferences values
		//-------------------------------------------
		$vars = $_POST;
		$_user_id = http_get_var(_Q_VAR_ID);
		$_data_user = app_users_data( (int)$_user_id );
		$_data_modules = app_modules_data( null );
		$_data_vendor = http_get_var('vendor');
		$_data_lab = http_get_var('lab');
		$_data_users_references['vendor'] = app_users_references_data ($_user_id,'ref_type="VENDOR"');
		$_data_users_references['lab'] = app_users_references_data ($_user_id,'ref_type="LAB"');
		$_data_user['preferences'] = json_decode($_data_user['preferences'],true);
		$_access = http_get_var('access');
		$_data_user['preferences']['system_picture'] = $_data_user['preferences']['system_picture']==""?"":$_data_user['preferences']['system_picture'];
		$_data_user['preferences']['language'] = $_data_user['preferences']['language']==null?(int)config_load('site_language'):$_data_user['preferences']['language'];
		$_data_user['preferences']['results_per_page'] = $_data_user['preferences']['results_per_page']==null?config_load('default_record_limit'):$_data_user['preferences']['results_per_page'];
		//$_projects_filters = $_data_user['preferences']['projects_filters']==null?0:$_data_user['preferences']['projects_filters'];
	
		//-------------------------------------------------------------
		//  Fixing preferences > access array to include checked and unchecked item
		//-------------------------------------------------------------
		foreach ($_data_modules as $module) {
				if (isset($_access[$module['alias']]) AND $_access[$module['alias']] == 'true') {
					$_access[$module['alias']]=true;
				} else {
					$_access[$module['alias']]=false;
				}
		}

		//Sorting arrays		
		ksort($_access);	
		$_data_user['preferences']['access'] = $_access;
		ksort($_data_user['preferences']);
		
		//-------------------------------
		//  Getting the values from PHP
		//-------------------------------
		$_sql_ary = array(
			'group_id'				=> (int)http_get_var('group'),
			'firstname'				=> (string)http_get_var('firstname'),
			'lastname'				=> (string)http_get_var('lastname'),
			'enabled'					=> (int)http_get_var('enabled'),
			'email'						=> (String)http_get_var('email'),
			'last_activity'				=> $_data_user['last_activity']==""?0:(int)$_data_user['last_activity'],
			'last_real_activity'	=> $_data_user['last_real_activity']==""?0:(int)$_data_user['last_real_activity'],
			'preferences'					=>  json_encode($_data_user['preferences']),			
			'admin_access'				=> (int)http_get_var('admin'),
			'stakeholder_id'			=> (string)implode(",",(array)$vars['stakeholder']),
			'role'								=> (string)http_get_var('role'),
			'company'							=> (string)http_get_var('company')
		);				
		
		//-------------------------------
		//  Adding new user to database
		//-------------------------------		
		if ($_user_id == 0) {
			//check if the email address is already being used for one of the existing user
			
			$row = $this->findUserByEmail($vars['email'],$DB_SECURE);
			
			if (!$row) {	//new email address, continue with account creation	
		
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "users", $_sql_ary);

				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				); 			

				//Getting the user data (for the id) after inserting a new user
				$where_clause = [
					'query' => "email=?",
					'queryParams' => [$_sql_ary['email']],
					'queryParamsType' => "s"
				];
				$_new_data = reset(app_users_data( null ,$where_clause));

				//---------------------------------------------------
				// Insert new item to users_references list if needed.
				//---------------------------------------------------				
				if ($_data_vendor != 0) {
					$_sql_ary = array(
						'ref_type'		  => 'VENDOR',
						'user_id'				=> $_new_data['user_id'],
						'related_id'		=> (string)$_data_vendor,
					);

					//Start query
					$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "users_references", $_sql_ary);

					$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
					);
				}
				
				if ($_data_lab != 0) {
					$_sql_ary = array(
						'ref_type'		  => 'LAB',
						'user_id'				=> $_new_data['user_id'],
						'related_id'		=> (string)$_data_lab,
					);

					//Start query
					$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "users_references", $_sql_ary);

					$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
					);
				}
				$_message = sprintf( string_get_word('User <b>%s</b> has been added. <br/>Email: %s'), $_sql_ary['firstname']." ".$_sql_ary['lastname'], (string)http_get_var('email'));						
				system_set_audit( string_get_word( 'New User Added' ), (array)$_audit );
				
				//check Single Login and look for existing user account with matching email address
				$_link_result = $this->linkSingleLoginAccount($vars['email'],$_SESSION['U_SINGLE_LOGIN_SITE_ID']);	
				
				$_message .= "<br/>".$_link_result;
			}
			else {
				//email is already being used in one of the existing user account
				$_message = sprintf(sprintf( string_get_word('Email address <b>%s</b> already used for user <b>%s</b>.'),(string)http_get_var('email'),(string)http_get_var('firstname').' '.(string)http_get_var('lastname')));
				$Session->AssignMessage( $_message );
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
			
				//Updating users table
				$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "users", $_sql_ary);

				$build_update_result['query'] .= " WHERE user_id = ?";
				$build_update_result['queryParams'][] = (int)$_user_id;
				$build_update_result['queryParamsType'] .= "i";

				$DB_SECURE->query(
					$build_update_result['query'],
					$build_update_result['queryParams'],
					$build_update_result['queryParamsType']
				);

				//Preparing data for users_references VENDOR
				$_sql_ary = array(
					'ref_type'		  => 'VENDOR',
					'user_id'				=> $_user_id,
					'related_id'		=> (int)$_data_vendor,
				);

				//---------------------------------------------------
				// Insert, Detete or Update vendor relation list
				//---------------------------------------------------
				if ($_data_users_references['vendor'] == null && $_data_vendor != 0) {
					
					//Insert
					$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "users_references", $_sql_ary);

					$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
					);
				
				} elseif ($_data_users_references['vendor'] != null && $_data_vendor == 0) {
					
					//Delete
					$_sql = "
						DELETE FROM users_references 
						WHERE user_id = ? 
						AND ref_type = ?";

					$sqlParams = [
							(int)$_user_id,
							'VENDOR'
					];
					$sqlParamsType = "is";

					$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				
				} elseif ($_data_users_references['vendor'] != null && $_data_vendor != 0 && $_data_users_references['vendor']['related_id'] != $_data_vendor) {
				
					//Update
					$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "users_references", $_sql_ary);

					$build_update_result['query'] .= " WHERE user_id = ? AND ref_type = ?";
					$build_update_result['queryParams'][] = (int)$_user_id;
					$build_update_result['queryParams'][] = 'VENDOR';
					$build_update_result['queryParamsType'] .= "is";

					$DB_SECURE->query(
						$build_update_result['query'],
						$build_update_result['queryParams'],
						$build_update_result['queryParamsType']
					);
				}
				
				//Preparing data for users_references LAB
				$_sql_ary = array(
					'ref_type'		  => 'LAB',
					'user_id'				=> $_user_id,
					'related_id'		=> (int)$_data_lab,
				);

				//---------------------------------------------------
				// Insert, Detete or Update lab relation list
				//---------------------------------------------------
				if ($_data_users_references['lab'] == null && $_data_lab != 0) {
					// Insert
					$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "users_references", $_sql_ary);
					
					$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
					);
			
				} elseif ($_data_users_references['lab'] != null && $_data_lab == 0) {
					// Delete
					$_sql = "
						DELETE FROM users_references 
						WHERE user_id = ? 
						AND ref_type = ?";
			
					$sqlParams = [
						(int)$_user_id,
						'LAB'
					];
					$sqlParamsType = "is";
			
					$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				
				} elseif ($_data_users_references['lab'] != null && $_data_lab != 0 && $_data_users_references['lab']['related_id'] != $_data_lab) {
					// Update
					$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "users_references", $_sql_ary);
			
					$build_update_result['query'] .= " WHERE user_id = ? AND ref_type = ?";
					$build_update_result['queryParams'][] = (int)$_user_id;
					$build_update_result['queryParams'][] = 'LAB';
					$build_update_result['queryParamsType'] .= "is";
			
					$DB_SECURE->query(
						$build_update_result['query'],
						$build_update_result['queryParams'],
						$build_update_result['queryParamsType']
					);
				}
				
				//---------------------------------------------------
				// Update WO Managers on configuration table
				//---------------------------------------------------
				$_old_WO_managers = explode(',',config_load('WO_request_recipients_user_id'));
				$_update_WO_manager = false;
				if (http_get_var('wo_manager')==1) {
					if (!in_array($_user_id,$_old_WO_managers)) {					
						$_new_WO_managers = array_filter(array_merge_recursive($_old_WO_managers,array($_user_id)));
						$_update_WO_manager = true;
					}
				}
				else {
					if (in_array($_user_id,$_old_WO_managers)) {
						$_new_WO_managers = array_filter(array_diff($_old_WO_managers, array($_user_id)));
						$_update_WO_manager = true;
					}
				}
				
				if ($_update_WO_manager) {
					$_sql = "
						UPDATE configuration
						SET configvalue = ?
						WHERE configname = ?";
			
					$sqlParams = [
						implode(",", $_new_WO_managers),
						'WO_request_recipients_user_id'
					];
					$sqlParamsType = "ss";
			
					$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				}
				
				//--------------------------------
				//  Printing the system message
				//--------------------------------
				$_message = sprintf( string_get_word('User <b>%s</b> has been updated.'), $_data_user['fullname'] );
				
				system_set_audit( string_get_word( 'User Update' ),(array) $_audit );	
				
				//check Single Login and look for existing user account with matching email address
				$_link_result = $this->linkSingleLoginAccount($vars['email'],$_SESSION['U_SINGLE_LOGIN_SITE_ID']);	

				$_message .= "<br/>".$_link_result;
			}
			else {	// duplicated email
				//email is already being used in one of the existing user account
				$_message = sprintf( string_get_word('Update failed.  Email address <b>%s</b> already used for user <b>%s</b>.'),$vars['email'],$row['firstname'].' '.$row['lastname']);
				$Session->AssignMessage( $_message );
				$queryParams = [
					"do" => "form",
					"id" => $_user_id 
				];

				html_send_header( http_get_link('users', $queryParams));
				return true;	
			}
		}
				
		#Audit
		$_audit = array(
				(string)$_data_user['fullname'],
				(string)$_data_user['email'],
			);
		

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
	 * Delete
	 * @return bool
	 */
	private function Delete(){
		global $DB,$DB_SECURE,$Session,$preferences;
		#		
		$_success = false;
		$_message = string_get_word( 'No action has been set' );

		switch( http_get_var('task') )
		{
			case('mass-delete'):
				#get all selected user ids
				$_selected_users = http_get_var('sel-all');
				
				# if one or more users selected, then delete selected users
				if (!empty($_selected_users)) {
					$_deletable_users = array();
					$_deletable_users_name = array();
					$_nondeletable_users_name = array();
					foreach( $_selected_users as $_id) {
						//get user's fullname
						$_user_data = app_users_data($_id);
						
						//check if this user is a stakeholder or owner of any projects
						if( app_user_deletable($_id) !== false) {
							array_push($_nondeletable_users_name,$_user_data['fullname']);
						}
						else {
							array_push($_deletable_users,$_id);
							array_push($_deletable_users_name,$_user_data['fullname']);
						}
					}
					
					/**
					* Delete the users...
					*/
					# Delete the users_projects relation
					$placeholders = implode(',', array_fill(0, count($_deletable_users), '?'));

					// Delete the users_projects relation
					$_sql = "DELETE FROM users_projects WHERE user_id IN ($placeholders)";
					$sqlParams = array_map('intval', $_deletable_users);
					$sqlParamsType = str_repeat('i', count($_deletable_users));
					$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);

					// Delete the users_reference relation
					$_sql = "DELETE FROM users_references WHERE user_id IN ($placeholders)";
					$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);

					// Delete the users accounts
					$_sql = "DELETE FROM users WHERE user_id IN ($placeholders)";
					$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
					
					asort($_deletable_users_name);
					asort($_nondeletable_users_name);
					$_message = sprintf( string_get_word( 'The following user(s) have been deleted:<br /><i>%s</i>' ), preg_replace( '/, $/', '', implode(',',(array)$_deletable_users_name) ) );
					if (!empty($_nondeletable_users_name)) {
						$_message .= '</br></br>'.sprintf( string_get_word( 'Unable to delete following users because users are either a owner or stakeholder of one or more projects:<br /><i>%s</i>' ), preg_replace( '/, $/', '', implode(',',$_nondeletable_users_name) ) );
					}
					$_audit_message = string_get_word( 'One or more projects have been deleted' );
				}
			break;
			default:
				//get user's fullname
				$_user_data = app_users_data(http_get_var('id'));
				
				//Delete user
				$_sql = "DELETE FROM users WHERE user_id = ?";
				$sqlParams = [(int)http_get_var('id')];
				$sqlParamsType = "i";
				$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);

				// Delete users projects relation
				$_sql = "DELETE FROM users_projects WHERE user_id = ?";
				$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);

				// Delete users references relation
				$_sql = "DELETE FROM users_references WHERE user_id = ?";
				$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				
				$_message = sprintf( string_get_word( 'User <b>'.$_user_data['fullname'] .'</b> has been deleted.' ));	
				$_audit_message = string_get_word( 'Deleted user.' );
		}	
		#Audit
		system_set_audit( $_audit_message );
		#Return info
		if( (bool)http_get_var( _Q_VAR_AJAX ) ){
			http_json_return( $_success, $_message );
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_get_link('users',array_merge( array( 'do'=>_Q_ACT_MAIN ),(array)$_http_qry_str) ) );
						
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

		//Decode user preferences to check access
		$user_preferences = json_decode($user_data['preferences'], true);

		//Get user's group to check group-level permissions
		$user_group = app_groups_data($user_data['group_id']);
		$group_preferences = json_decode($user_group['preferences'], true);

		//Determine which tools to link to
		$tools_to_link = array();

		//Check Project Charter access
		if (isset($user_preferences['access']['pc']) && $user_preferences['access']['pc'] === true) {
			$tools_to_link['pc'] = $site_id;
		}

		//Check As-Built access
		if (isset($group_preferences['asbuilt']['view']) && $group_preferences['asbuilt']['view'] === true) {
			$asbuilt_site_id = config_load('single_login_site_id_asbuilt');
			if ($asbuilt_site_id) {
				$tools_to_link['asbuilt'] = (int)$asbuilt_site_id;
			}
		}

		#find SL user_id with matching email address from SL_db
		$rows = $this->findUserByEmail($email,$DB_SL_SECURE);
							
		#did we find a matching user account in single login?
		if ($rows==null) {	#no matching account
			#check if TELUS user
			$isTelus = (strtolower(substr($email, strpos($email, "@") + 1)) === 'telus.com');

			if ($isTelus) {	#TELUS user - create account in Single Login
				#generate a username
				$_username = $this->getUsername($user_data['firstname'],$user_data['lastname']);
				$_secretword = null;

				//Determine Single Login group based on local group
				$_sl_group_id = 2;	#default to General Users
				if ((int)$user_data['group_id'] === 32) {	#as-built only
					$_sl_group_id = 33;
				}
				elseif ((int)$user_data['group_id'] === 3) {	#Device Vendor
					$_sl_group_id = 29;
				}
				elseif ((int)$user_data['group_id'] === 8) {	#Device Lab
					$_sl_group_id = 32;
				}

				//-------------------------------
				//  Prepare database array
				//-------------------------------
				$_sql_ary = array(
					'username'					=> $_username,
					'group_id'					=> $_sl_group_id,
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
					//link account to tools based on user preferences
					$_result_msg = $this->linkUserToTools($newRow['user_id'], $site_user_id, $tools_to_link);
				}
			}
			else {	#non-TELUS user - don't create account on Single Login
				$_result_msg = "Please contact Single Login Admin to create the user account on Single Login tool";
			}
		}
		else { #if we found matching account, we update the SL users_references
			$_result_msg = $this->linkUserToTools($rows['user_id'], $site_user_id, $tools_to_link);
		}
		
		return $_result_msg;
	}
	/**
	 * Link/unlink user to/from tools based on user/group preferences
	 * @param int $sl_user_id Single Login user ID
	 * @param int $site_user_id Local site user ID
	 * @param array $tools_to_link Array of tool aliases => site_ids
	 * @return string message
	 */
	private function linkUserToTools($sl_user_id, $site_user_id, $tools_to_link) {
		global $DB_SL_SECURE;

		$linked_tools = array();
		$tool_names = array(
			'pc' => 'Project Charter',
			'asbuilt' => 'As-Built'
		);

		//Get current links for this user
		$query = "SELECT * FROM users_references WHERE user_id=? AND ref_type=?";
		$queryParams = [$sl_user_id, 'SITE'];
		$queryParamsType = "is";
		$result = $DB_SL_SECURE->query($query, $queryParams, $queryParamsType);
		$current_links = $result->findAll();

		//Get list of site_ids user should have access to
		$site_ids_to_keep = array_values($tools_to_link);

		//Unlink from tools no longer needed
		if (!empty($current_links)) {
			foreach ($current_links as $link) {
				if (!in_array($link['related_id'], $site_ids_to_keep)) {
					$delete_query = "DELETE FROM users_references WHERE user_id=? AND ref_type=? AND related_id=?";
					$delete_params = [$sl_user_id, 'SITE', $link['related_id']];
					$delete_param_type = "isi";
					$DB_SL_SECURE->query($delete_query, $delete_params, $delete_param_type);
				}
			}
		}

		//Link to tools that should be linked
		if (empty($tools_to_link)) {
			return "No tools available for this user based on their permissions.";
		}

		foreach ($tools_to_link as $tool_alias => $site_id) {
			$result = $this->updateSingleLoginUserReference($sl_user_id, $site_id, $site_user_id);
			if (strpos($result, 'successfully') !== false) {
				$tool_name = isset($tool_names[$tool_alias]) ? $tool_names[$tool_alias] : $tool_alias;
				$linked_tools[] = $tool_name;
			}
		}

		if (!empty($linked_tools)) {
			return "Account linked to Single login successfully. Tools linked: " . implode(", ", $linked_tools) . ".";
		} else {
			return "Account linking to Single login completed.";
		}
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