<?php
/**
* @version $Id: class.index.php 470 2022-12-22 06:28:48Z x119808 $
* @package AppName
* @subpackage	Modules
* Index module class
*
* This file contains methods for index module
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
class Index{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1=>'item_id',
		2=>'item_name',
		3=>'category_name',
		4=>'data_verification',
		5=>'audit_data_verification',
		6=>'mandatory',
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
			case('categories_items'):
				$this->CategoriesItems();
			break;
			case('categories_item_edit'):
			case('categories_item_add'):
				$this->CategoriesItemsEdit();
			break;
			case('categories_item_save'):
				$this->CategoriesItemsSave();
			break;
			case('custom_report'):			
				$this->Generate_Custom_Report();
			break;
			case('save_app_version'):
				$this->SaveAppVersion();
				break;			default:
				$this->Main();
			break;
		}
	}
	/**
	 * Show the main page
	 * @return bool
	 */
	private function Main(){
		global $Session,$DB,$DB_SECURE,$hiddens,$pagination,$message,$preferences;
		global $data_projects, $data_projects_vendors, $data_projects_children;
		global $data_users,$data_users_groups;
		global $total_projects, $total_users, $total_vendors,$total_status_update;
		global $total_active_users, $total_open_projects, $total_closed_projects;
		global $system_tables, $app_version;
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'index',
			_Q_VAR_ACTION		=> ''
		);

		#get number of enabled vendors
		$_sql_where = ['query' => 'enabled=?', 'queryParams' => [1], 'queryParamsType' => "i"];
		$total_vendors['enabled'] = app_vendors_data( -1,$_sql_where );
		
		#get number of disabled vendors
		$_sql_where = ['query' => 'enabled=?', 'queryParams' => [0], 'queryParamsType' => "i"];
		$total_vendors['disabled'] = app_vendors_data( -1,$_sql_where );		
		
		#get number of active users
		$_sql_where = ['query' => 'u.enabled=?', 'queryParams' => [1], 'queryParamsType' => "i"];
		
		$total_users['active'] = app_users_data( -1,$_sql_where );
		
		#get number of inactive users
		$_sql_where = ['query' => 'enabled=?', 'queryParams' => [0], 'queryParamsType' => "i"];
		$total_users['inactive'] = app_users_data( -1,$_sql_where );
		
		#get number of admin users
		$_sql_where = ['query' => 'u.group_id=? AND enabled=?', 'queryParams' => [1,1], 'queryParamsType' => "ii"];
		$total_users['admin'] = app_users_data( -1,$_sql_where );
		
		#get number of users having access to project charter module
		$_sql_where = "enabled=1 HAVING access LIKE '%\"pc\":true%'";
		$data_users = app_users_data(null,$_sql_where);
		$total_users['pc'] = count($data_users);
		
		#get number of users having access to trp module
		$_sql_where = ['query' => "enabled=? HAVING access LIKE ?", 'queryParams' => [1,'%\"trp\":true%'], 'queryParamsType' => "is"];
		$data_users = app_users_data(null,$_sql_where);
		if(!empty($data_users))
			$total_users['trp'] = count($data_users);
		else
			$total_users['trp'] = 0;
		
		#get number of users having access to device issue tracker module
		$_sql_where = ['query' => "enabled=? HAVING access LIKE ?", 'queryParams' => [1,'%\"dit\":true%'], 'queryParamsType' => "is"];
		$data_users = app_users_data(null,$_sql_where);
		if(!empty($data_users))
			$total_users['dit'] = count($data_users);
		else
			$total_users['dit'] = 0;
			
		#get number of users having access to as-built module
		$_sql_where = ['query' => "enabled=? HAVING access LIKE ?", 'queryParams' => [1,'%\"ab\":true%'], 'queryParamsType' => "is"];
		$data_users = app_users_data(null,$_sql_where);
		if(!empty($data_users))
			$total_users['ab'] = count($data_users);
		else
			$total_users['ab'] = 0;
		
		#users groups: get number of users groups
		#find if there are 1 or more users in each
		$_sql = "
			SELECT 
				g.group_id, 
				g.name, 
				COUNT(u.group_id) AS active_count
			FROM groups AS g
			LEFT JOIN users AS u ON u.group_id = g.group_id
			GROUP BY g.group_id, g.name
			ORDER BY g.name";

		$result = $DB_SECURE->query($_sql);
		$rows = $result->findAll();

		$data_users_groups['inactive_count'] = 0;
		$data_users_groups['active_count'] = 0;

		foreach ($rows as $_data) {
			if ($_data['active_count'] == 0) {
				$data_users_groups['inactive_count']++;
			} else {
				$data_users_groups['active_count']++;
			}
		}
		
		#get number of OPEN projects
		$_sql_where = ["query" => "is_enabled=? AND status=?", "queryParams" => [1, 'OPEN'], "queryParamsType" => "is"];
		$total_projects['open'] = app_projects_data(-1,$_sql_where);
		
		$_sql_where = ["query" => "is_enabled=? AND status=? AND parent_id<>?", "queryParams" => [1, 'OPEN',0], "queryParamsType" => "isi"];
		$total_projects['open_mr'] = app_projects_data(-1,$_sql_where);
		
		#get number of CLOSED projects
		$_sql_where = ["query" => "is_enabled=? AND status=?", "queryParams" => [1, 'CLOSED'], "queryParamsType" => "is"];
		$total_projects['closed'] = app_projects_data(-1,$_sql_where);
		
		$_sql_where = ["query" => "is_enabled=? AND status=? AND parent_id<>?", "queryParams" => [1, 'CLOSED',0], "queryParamsType" => "isi"];
		$total_projects['closed_mr'] = app_projects_data(-1,$_sql_where);
		
		#get number of BACKFILL projects
		$_sql_where = ["query" => "is_enabled=? AND status=?", "queryParams" => [1, 'BACKFILL'], "queryParamsType" => "is"];
		$total_projects['backfill'] = app_projects_data(-1,$_sql_where);
		
		$_sql_where = ["query" => "is_enabled=? AND status=? AND parent_id<>?", "queryParams" => [1, 'BACKFILL',0], "queryParamsType" => "isi"];
		$total_projects['backfill_mr'] = app_projects_data(-1,$_sql_where);
		
		#get number of disabled projects
		$_sql_where = ["query" => "is_enabled=?", "queryParams" => [0], "queryParamsType" => "i"];
		$total_projects['disabled'] = app_projects_data(-1,$_sql_where);
		
		#get number of categories items
		$_sql_where = ["query" => "i.enabled=?", "queryParams" => [1], "queryParamsType" => "i"];
		$system_tables['categories_items']['enabled'] = app_categories_items_data(-1,$_sql_where);
		
		$_sql_where = ["query" => "i.enabled=?", "queryParams" => [0], "queryParamsType" => "i"];
		$system_tables['categories_items']['disabled'] = app_categories_items_data(-1,$_sql_where);

		$app_version = config_load('site_application_version');

		# Generate CSRF token for version update form
		create_csrf_token();

		# Load module template
		template_load( 'index',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the list of categories items
	 * @return bool
	 */
	private function CategoriesItems(){
		global $Session,$DB,$hiddens,$pagination,$message,$preferences;
		global $data_categories,$data_categories_items;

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
					'id' => 'filter-category',
					'fieldName' => 'Categories Filter',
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
				
				html_send_header( http_get_link('index',array( 'do'=>'categories_items' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('index',array( 'do'=>'categories_items' )) );
			return true;
		}

		$where_clause = [
			"query" => "",
			"queryParams" => [],
			"queryParamsType" => ""
		];

		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'index',
			_Q_VAR_ACTION		=> 'categories_items'
		);
		$_filter_control = ( (string)http_get_var('filter') === 'true' ) ? true : false;
		/**
		* Get / Set defaults
		* We try to get all the defaults here, filtering etc from the database. 
		* If a filter has been set manually, it will be taken as top priority
		* Set filter_control to TRUE as we want to filter out the data
		*/
		if( (int)$preferences['categories_items_filters']['category'] > 0 && !$_filter_control )
		{
			$_filter_control = true;
			http_set_var( 'filter-category', (int)$preferences['categories_items_filters']['category'] );
		}

		#Set the condition for the filter dropdowns later on....
		#More filtering.. did we set any filter?
		if( $_filter_control )
		{
			if( (int)http_get_var('filter-category') > 0 )
			{
				$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'i.category_id = ' . (int)http_get_var('filter-category');

				$where_clause['query'] = "i.category_id=?";
				$where_clause['queryParams'][] = (int)http_get_var('filter-category');
				$where_clause['queryParamsType'] .= "i";
			}
		}

		#Do we have a search term?
		$_search_query = trim( http_get_var( _Q_VAR_SEARCHBOX ) );
		if( $_search_query != '' ){
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . "MATCH(item_name) AGAINST('".(string)$_search_query."' IN BOOLEAN MODE)";
			
			if(!empty($where_clause['query'])) {
				$where_clause['query'] .= " AND ";
			}

			$where_clause['query'] .= "LOWER(i.item_name) LIKE CONCAT('%', LOWER(?), '%') OR LOWER(i.description) LIKE CONCAT('%', LOWER(?), '%')";
			$where_clause['queryParams'][] = (string)$_search_query;
			$where_clause['queryParams'][] = (string)$_search_query;
			$where_clause['queryParamsType'] .= "ss";
		}
		
		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns[ $this->_f_default ], $this->_f_columns, http_get_var( _Q_VAR_ORDER ), $this->_f_order );
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);				
		$_total_categories_items = app_categories_items_data( -1,$where_clause );
		$data_categories_items = ( (int)$_total_categories_items > 0 ) ? app_categories_items_data( null,$where_clause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) : null;	
		
		$data_categories = app_categories_data(null,'','','tab,category_name');

		#Set pagination environment
		$_http_query = array(
			'do'=>'categories_items',
			_Q_VAR_ORDER => http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX => urlencode( http_get_var(_Q_VAR_SEARCHBOX) ),
			#Filters
			'filter' => http_get_var('filter'),
			'filter-category' => (int)http_get_var('filter-category')
		);
		$pagination = html_pagination( 
			(int)$_sql_offset,
			(int)$_sql_limit,
			(int)$_total_categories_items,
			(string)http_get_link( 'index', $_http_query )
		);		
		
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		# Extra tasks.. we save all user preferences based on filters, etc.
		if( $_filter_control )
		{
			$_pref = array(
				'category' => (int)http_get_var('filter-category')
			);
			app_save_user_preferences( 'categories_items_filters', $_pref );
		}
		# Load module template
		template_load( 'index.categories_items',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the categories item edit form
	 * @return bool
	 */
	private function CategoriesItemsEdit(){
		
		#global variables declared for users form template
		global $message,$Session;
		global $data_category_item;
		global $dropdown, $data_tiers, $data_platforms,$data_device_categories;

		try {
			$validateData = array_merge($_POST, $_GET);
			
			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'Category Item ID',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid ID.',
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('index',array( 'do'=>'categories_items' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('index',array( 'do'=>'categories_items' )) );
			return true;
		}
		
		# For users form template
		$dropdown['data_enabled'] = app_active_data();
		$dropdown['data_categories'] = app_categories_data(null,'','','tab,category_name');
		$data_tiers = app_tiers_data(null);
		$data_platforms = app_platforms_data(null);
		$data_device_categories = app_device_category_data(null);
		
		if (http_get_var('id')!=0 AND http_get_var('id')!=null) {
			$data_category_item = app_categories_items_data(http_get_var('id'));
		}
		
		#generate new CSRF token
		create_csrf_token();

		# Set message
		$message = $Session->GetMessage();
		
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'index.categories_items.form' );
		system_garbage_collection();
		return true;		
	}
	/*
	* Function CategoriesItemsSave()
	* Saving the category item form. Either a new item will be created or an existing item will be updated.
	* @param none
	* @Return none.
	*/	
	private function CategoriesItemsSave() {
		global $DB,$DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('index',array( 'do'=>'categories_items' )) );
			return true;
		}

		try {
			$validateData = $_POST;

			$allNumeric = function ($array) {
				return array_reduce($array, function($carry, $item) {
						return $carry && is_numeric($item);
				}, true);
			};
			
			$validationRules = [
				[
						'id' => 'id',
						'fieldName' => 'Category Item ID',
						'mandatory' => false,
						'rules' => ['numeric'],
						'errorMessage' => 'Invalid category item ID.',
				],
				[
						'id' => 'item_name',
						'fieldName' => 'Item Name',
						'mandatory' => true,
						'rules' => ['no_script'],
						'errorMessage' => 'No script tags allowed.',
				],
				[
						'id' => 'category_id',
						'fieldName' => 'Category',
						'mandatory' => true,
						'rules' => ['/^\d+$/'],
						'errorMessage' => 'Invalid selection. Please select from the drop down list.'
				],
				[
						'id' => 'description',
						'fieldName' => 'Description',
						'mandatory' => true,
						'rules' => ['no_script'],
						'errorMessage' => 'No script tags allowed.',
				],
				[
						'id' => 'properties',
						'fieldName' => 'Properties',
						'mandatory' => true,
						'rules' => ['no_script'],
						'errorMessage' => 'No script tags allowed.',
				],
				[
						'id' => 'tiers',
						'fieldName' => 'Tiers',
						'mandatory' => true,
						'rules' => [$allNumeric],
						'errorMessage' => 'Invalid selection. Please choose from one of the available options.',
				],
				[
						'id' => 'device_categories',
						'fieldName' => 'Device Categories',
						'mandatory' => true,
						'rules' => [$allNumeric],
						'errorMessage' => 'Invalid selection. Please choose from one of the available options.',
				],
				[
						'id' => 'platforms',
						'fieldName' => 'Platforms',
						'mandatory' => true,
						'rules' => [$allNumeric],
						'errorMessage' => 'Invalid selection. Please choose from one of the available options.',
				],
				[
						'id' => 'mandatory',
						'fieldName' => 'Mandatory',
						'mandatory' => false,
						'rules' => ['/^[01]$/'],
						'errorMessage' => 'Invalid selection. Please select from the drop down list.'
				],
				[
						'id' => 'data_verification',
						'fieldName' => 'Data Verification (PC-V)',
						'mandatory' => false,
						'rules' => ['/^[01]$/'],
						'errorMessage' => 'Invalid selection. Please select from the drop down list.'
				],
				[
						'id' => 'audit_data_verification',
						'fieldName' => 'Audit Data (Mandatory)',
						'mandatory' => false,
						'rules' => ['/^[01]$/'],
						'errorMessage' => 'Invalid selection. Please select from the drop down list.'
				],
				[
						'id' => 'mr_only',
						'fieldName' => 'MR Only',
						'mandatory' => false,
						'rules' => ['/^[01]$/'],
						'errorMessage' => 'Invalid selection. Please select from the drop down list.'
				],
				[
						'id' => 'enabled',
						'fieldName' => 'Status',
						'mandatory' => false,
						'rules' => ['/^[01]$/'],
						'errorMessage' => 'Invalid selection. Please select from the drop down list.'
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);

				$redirectParams = (isset($validateData['id']) && is_numeric($validateData['id']))? ['do' => 'categories_item_edit', 'id' => $validateData['id']] : ['do'=>'categories_item_add'];
				
				html_send_header( http_get_link('index', $redirectParams));
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('index',array( 'do'=>'categories_item_add' )) );
			return true;
		}
		
		#
		$vars = $_POST;
		
		#prepare for database		
		$_sql_ary = array(
			'item_name'			=> (string)trim($vars['item_name']),
			'category_id'			=> (int)$vars['category_id'],
			'description'		=> (string)trim($vars['description']),	
			'tiers'				=> (int)array_sum($vars['tiers']),
			'platforms'			=> (int)array_sum($vars['platforms']),
			'device_categories'	=> (int)array_sum($vars['device_categories']),
			'mandatory'			=> (int)$vars['mandatory'],
			'data_verification'	=> (int)$vars['data_verification'],
			'audit_data_verification'	=> (int)$vars['audit_data_verification'],
			'enabled'			=> (int)$vars['enabled'],
			'mr_only'			=> (int)$vars['mr_only'],
		);

		#if new item
		if ($vars['id']==0 AND $vars['id'] != '') {	
			#save "properties" field as well
			$_sql_ary['properties'] = (string)trim($vars['properties']);			
			
			#check if magicquote is on, if so, stripslashes before saving
			//if(get_magic_quotes_gpc()) {
				$_sql_ary['properties'] = stripslashes($_sql_ary['properties']);
			//}
			
			#find last item position in the category
			$where_clause = [
				"query" => "i.category_id=?",
				"queryParams" => [$vars['category_id']],
				"queryParamsType" => "i"
			];
			$_item_in_category = app_categories_items_data(null,$where_clause,'','i.item_order DESC');
			$_last_item = array_shift($_item_in_category);
			$_sql_ary['item_order'] = $_last_item['item_order']+1;

			#add new item
			$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "categories_items", $_sql_ary);

			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			); 	
			
			$_message = sprintf( string_get_word('Item <b>%s</b> has been added.'), (string)$vars['item_name']);						
			system_set_audit( string_get_word( 'New Category Item Added' ), $_audit );	
		}
		else {
			#Updating item
			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "categories_items", $_sql_ary);

			$build_update_result['query'] .= " WHERE item_id = ?";
			$build_update_result['queryParams'][] = (int)$vars['id'];
			$build_update_result['queryParamsType'] .= "i";

			$DB_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);
			
			$_message = sprintf( string_get_word('Item <b>%s</b> has been updated.'), (string)$vars['item_name']);						
			system_set_audit( string_get_word( 'Category Item Updated' ), $_audit );	
		}
		
		#Return info
		$Session->AssignMessage( $_message );
		html_send_header( http_get_link('index',array( 'do'=>'categories_items' )));
		return true;
	}
	/**
	 * Generate Custom report for single use
	 * @return csv file
	 */
	private function Generate_Custom_Report(){
		global $Session,$DB,$DB_SECURE,$hiddens,$preferences;
		
		#get all #1109 items
		$_sql = "
			SELECT
				p.project_id,
				p.asbuilt_project_id,
				p.parent_id,
				v.vendor_name AS 'Vendor',
				pItems_1125.description AS commercial_name,
				p.model_name AS model_number,  
				mr.release_id AS mr_release_id,
				mr.release_name AS MR,
				pItems.description AS 1109_value,
				pItems_1240.description AS 1240_value
			FROM
				projects_items AS pItems
				LEFT JOIN projects AS p
						ON p.project_id = pItems.project_id
				LEFT JOIN info_vendors AS v
						ON v.vendor_id = p.vendor_id
				LEFT JOIN info_maintenance_releases AS mr
						ON mr.release_id = p.release_id
				LEFT JOIN projects_items AS pItems_1125
						ON p.project_id = pItems_1125.project_id AND pItems_1125.item_id = ?
				LEFT JOIN projects_items AS pItems_1240
						ON p.project_id = pItems_1240.project_id AND pItems_1240.item_id = ?
			WHERE pItems.item_id = ?
			ORDER BY v.vendor_name, p.model_name";

		$sqlParams = [
			1125,
			1240,
			1109
		];
		$sqlParamsType = "iii";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$_data_projects = array();
		foreach ($rows as $_data) {
			$_data_projects[$_data['project_id']] = $_data;
			
			$_data_1109 = json_decode($_data['1109_value'], true);
			$_data_projects[$_data['project_id']]['1109_value'] = json_decode($_data_1109['cols']['col_1']['selected_value'], true);
			
			$_data_1240 = json_decode($_data['1240_value'], true);
			$_data_projects[$_data['project_id']]['1240_value'] = json_decode($_data_1240['cols']['col_1']['selected_value'], true);
			
			$_data_commercial_name = json_decode($_data['commercial_name'], true);
			$_data_projects[$_data['project_id']]['commercial_name'] = $_data_commercial_name['cols']['col_1']['selected_value'];
		}
		
		#get all project ids
		$_all_project_ids = array_keys($_data_projects);
		
		#get max trans list
		$placeholders = implode(',', array_fill(0, count($_all_project_ids), '?'));

		$_sql = "
			SELECT project_id, MAX(transaction_id) AS max_trans
			FROM project_schedule_items
			WHERE field_id = ? 
			AND project_id IN ($placeholders)
			GROUP BY project_id";

		$sqlParams = array_merge(
			[7],
			array_map('intval', $_all_project_ids)
		);
		$sqlParamsType = "i" . str_repeat('i', count($_all_project_ids));

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$_data_max_trans = array();
		foreach ($rows as $_data) {
			$_data_max_trans[$_data['project_id']] = $_data['max_trans'];
		}

		// Second Query
		$_sql = "
			SELECT project_id, transaction_id, value
			FROM project_schedule_items 
			WHERE field_id = ? 
			AND project_id IN ($placeholders)";

		$sqlParams = array_merge(
			[7],
			array_map('intval', $_all_project_ids)
		);
		$sqlParamsType = "i" . str_repeat('i', count($_all_project_ids));

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$_data_ta_date_items = array();
		foreach ($rows as $_data) {
			if ($_data['transaction_id'] == $_data_max_trans[$_data['project_id']]) {
				$_value = json_decode($_data['value'], true);
				$_data_ta_date_items[$_data['project_id']] = json_decode($_value['end'], true);
			}
		}
		
		#fill in TA date data into projects array
		foreach($_data_projects AS $_project_id => $_project_data) {
			#get TA date for the parent
			if ($_project_data['parent_id']==0) {
				$_launch_project_id = $_project_id;
			}
			else {
				$_launch_project_id = $_project_data['parent_id'];
			}
			$_data_projects[$_project_id]['launch_ta_date'] = $_data_ta_date_items[$_launch_project_id];
			
			
			#get TA date for the release
			$_data_projects[$_project_id]['ta_date'] = $_data_ta_date_items[$_project_id];
		}
		
		##we only want the latest MR for each project.  Use AB project ID as key
		$_projects_latest_mr_only = array();
		foreach($_data_projects AS $_project_id => $_project_data) {
			if (isset($_projects_latest_mr_only[$_project_data['model_number']])) {
				#is it a newer MR? if yes, we overwrite the data
				if ($_project_data['mr_release_id'] >= $_projects_latest_mr_only[$_project_data['model_number']]['mr_release_id']) {
					#overwrite with newer MR
					$_projects_latest_mr_only[$_project_data['model_number']] = $_project_data;
				}
			}
			else {
				$_projects_latest_mr_only[$_project_data['model_number']] = $_project_data;
			}
		}
		
		##prepare flat array for output
		$_final_array = array();
		
		foreach($_projects_latest_mr_only AS $_model_number => $_project_data) {
			$_final_array[] = array(
					"OPC Project ID"		=> $_project_data['project_id'],
					"AsBuilt Project ID"	=> $_project_data['asbuilt_project_id'],
					"Vendor"				=> $_project_data['Vendor'],
					"Commercial Name"		=> $_project_data['commercial_name'],
					"Model Number"			=> $_project_data['model_number'],
					"Full Name"				=> $_project_data['Vendor'].' '.$_project_data['commercial_name'].' ('.$_project_data['model_number'].')',
					"MR"					=> ($_project_data['MR']=='')?'Launch':$_project_data['MR'],
					"VoLTE TELUS (1109)"	=> $_project_data['1109_value']['TELUS'],
					"VoLTE Koodo (1109)"	=> $_project_data['1109_value']['Koodo'],
					"VoLTE PMO (1109)"		=> $_project_data['1109_value']['PublicMobile'],
					"VoLTE Roam TELUS (1240)"	=> $_project_data['1240_value']['TELUS'],
					"VoLTE Roam Koodo (1240)"	=> $_project_data['1240_value']['Koodo'],
					"VoLTE Roam PMO (1240)"		=> $_project_data['1240_value']['PublicMobile'],
				);
		}
		
		//debug_screen($_final_array);
		
		app_export_csv($_final_array,'pc-custom_report');
		exit;
	}
	/**
	 * Save the application version from the admin main page form
	 * @return bool
	 */
	private function SaveAppVersion() {
		global $DB_SECURE, $Session;

		# CSRF validation
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired. Please try again.");
			html_send_header( http_get_link('index', array('do' => 'main')) );
			return true;
		}

		try {
			$validateData = $_POST;
			$validationRules = [
				[
					'id'           => 'app_version',
					'fieldName'    => 'Application Version',
					'mandatory'    => true,
					'rules'        => ['/^[\w\.\-]+$/'],
					'errorMessage' => 'Invalid version format. Use alphanumeric characters, dots, and hyphens only.',
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$Session->AssignMessage($validator->getErrorHtml());
				html_send_header( http_get_link('index', array('do' => 'main')) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('index', array('do' => 'main')) );
			return true;
		}

		$new_version = trim($_POST['app_version']);

		$DB_SECURE->query(
			"UPDATE ".DB_TBL_CONFIGURATION." SET configvalue = ? WHERE configname = ?",
			[$new_version, 'site_application_version'],
			"ss"
		);

		$Session->AssignMessage( sprintf( string_get_word('Application version updated to <b>%s</b>.'), htmlspecialchars($new_version, ENT_QUOTES, 'UTF-8') ) );
		html_send_header( http_get_link('index', array('do' => 'main')) );
		return true;
	}
}
?>