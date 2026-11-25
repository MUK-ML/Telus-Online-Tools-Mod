<?php
/**
* @version $Id: class.special.php 68 2017-06-22 15:27:41Z x119808 $
* @package AppName
* @subpackage	Modules
* Special Inventory module class
*
* This file contains methods for request module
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
class Special{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1=>'asset_number',
		2=>'vendor_name',
		3=>'modelname',
		4=>'release_name',
		5=>'carrier_name',
		6=>'codename',
		7=>'commercial_name',
		8=>'status_name',
		9=>'fullname',
		10=>'date_last_given_out',
		11=>'date_expected_return',
		12=>'latest_business_case'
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
		#Check permission for this page
		if( (int)$preferences['special_inventory']<1 ){
			html_send_header( http_get_link('index',array( 'do'=>_Q_ACT_MAIN ) ) );
		}
		#Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		#Load dictionaries to use
		$this->lang = file_load_dictionary( array('special'),$preferences['language'] );
		#Get the action to execute
		switch( $this->action ){
			case('transfer'):#Transfer
				$this->Transfer();
			break;
			case('transfer-save'):#Transfer Save
				$this->TransferSave();
			break;
			case('ownership'):#Change Ownership
				$this->Ownership();
			break;
			case('ownership-save'):#Ownership Save
				$this->OwnershipSave();
			break;
			case('model-info'):#Model info via ajax
				$this->GetModelInfo();
			break;
			case('export-csv'):#export special inventory to CSV
				$this->ExportCSV();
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
		global $Session,$hiddens,$vars,$message,$preferences,$pagination;
		global $data_inventory,$data_special_inventory_group,$data_search;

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
				[
					'id' => 's_special_inventory_id',
					'fieldName' => "Special Inventory",
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('special',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('special',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}
		
		#get special inventory group available for the current user
		// $_sql_where = 'ur.user_id='.$_SESSION['U_USER_ID'];
		$whereClause = [
			"query" => "ur.user_id=?",
			"queryParams" => [(int)$_SESSION['U_USER_ID']],
			"queryParamsType" => "i"
		];
		$data_special_inventory_group = app_special_inventory_extra_data( null , $whereClause);
		
		#set special inventory group to display
		if (count($data_special_inventory_group) == 1) {
			$selected_group = current(array_keys($data_special_inventory_group));
		}
		else {
			$selected_group = (int)http_get_var('s_special_inventory_id');
		}
		
		#get selected special inventory group
		http_set_vars( $data_search,
			array(
				's_special_inventory_id'	=> $selected_group
			)
		);

		$whereClause = [
			"query" => "",
			"queryParams" => [],
			"queryParamsType" => ""
		];
		
		#search box
		if( http_get_var('search') ){
			$_search_query = http_get_var('search');
			if (strlen($_search_query) > 3) {
				$_search_box = "MATCH(a.keywords) AGAINST('".(string)$_search_query ."' IN BOOLEAN MODE)";

				$whereClause['query'] = "MATCH(a.keywords) AGAINST(? IN BOOLEAN MODE)";
				$whereClause['queryParams'] = [(string)$_search_query];
				$whereClause['queryParamsType'] = "s";

				$_extra_db_fields = "MATCH(a.keywords) AGAINST('".(string)$_search_query."' IN BOOLEAN MODE) AS relevance ";
			}
			else {
				$_search_box = "(a.keywords LIKE '".(string)$_search_query ." %' OR a.keywords LIKE '% ".(string)$_search_query ." %' OR a.keywords LIKE '% ".(string)$_search_query ."' OR a.keywords='".(string)$_search_query ."')";

				$whereClause['query'] = "(a.keywords LIKE ? OR a.keywords LIKE ? OR a.keywords LIKE ? OR a.keywords=?)";
				$whereClause['queryParams'] = [(string)$_search_query . " %", "% ".(string)$_search_query ." %", "% ".(string)$_search_query, (string)$_search_query];
				$whereClause['queryParamsType'] = "ssss";

				$_extra_db_fields = "(a.keywords LIKE '".(string)$_search_query ." %' OR a.keywords LIKE '% ".(string)$_search_query ." %' OR a.keywords LIKE '% ".(string)$_search_query ."' OR a.keywords='".(string)$_search_query ."') AS relevance ";
			}
		}
		#special inventory selection
		if ($data_search['s_special_inventory_id'] != ''){
			$_show_inventory = $data_search['s_special_inventory_id'];
		}
		else {
			$_show_inventory = -1;
		}
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_where		= ( ($_search_box)?$_search_box.' AND ':'' ).'deleted=0 AND a.special_inventory_id='.(int)$_show_inventory;

		$whereClause['query'] .= (($_search_box) ? ' AND ':'' ).'deleted=? AND a.special_inventory_id=?';
		$whereClause['queryParams'] = array_merge($whereClause['queryParams'], [0, (int)$_show_inventory]);
		$whereClause['queryParamsType'] .= 'ii';

		$_sql_limit = $preferences['results_per_page'];
		$_sql_sort	= sql_get_order( 
			$this->_f_columns[$this->_f_default],
			$this->_f_columns,
			http_get_var(_Q_VAR_ORDER),
			$this->_f_order
		);		
			
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		if ($_show_inventory > -1) {
			$data_inventory = app_assets_data( null,$whereClause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,0,$_extra_db_fields );
			$_total_assets 	= app_assets_data( -1,$whereClause );
		}
		else {
			$data_inventory = array();
			$_total_assets = 0;
		}
		#Set pagination environment
		$pagination = html_pagination( 
			$_sql_offset,
			$_sql_limit,
			(int)$_total_assets,
			(string)http_get_link('special',array( _Q_VAR_ORDER=>http_get_var(_Q_VAR_ORDER),_Q_VAR_SEARCHBOX=>urlencode( http_get_var(_Q_VAR_SEARCHBOX)),'s_special_inventory_id'=>$_show_inventory))
		);
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'special',
			_Q_VAR_ACTION		=> 'main'
		);
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title(string_get_word('Special Inventory'));
		# Load module template
		#
		template_load( 'special',false,$this);	
		system_garbage_collection();
		return true;		
	}
	/**
	 * Transfer
	 * @return bool
	 */
	private function Transfer(){
		global $DB,$DB_old,$Session,$hiddens,$message,$preferences,$vars;
		global $data_asset,$data_assets,$data_users;
		#Fields default values
		http_set_vars( $data_asset,
			array(
				'user_id'			=> (string)$_db_source['user_id'],
				'assets_list'	=> (string)$_db_source['assets_list']
			)
		);
		#
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'special',
			_Q_VAR_ACTION		=> 'transfer-save',
			_Q_VAR_PAGE			=> (int)http_get_var(_Q_VAR_PAGE),			
			_Q_VAR_ID 				=> (int)http_get_var(_Q_VAR_ID),
			_Q_VAR_ORDER			=> (string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX	=> (string)urlencode(http_get_var(_Q_VAR_SEARCHBOX)),
			'assets_list'			=> '',
			'task_search'				=> (string)http_get_var('task_search'),
			's_special_inventory_id'	=> (int)http_get_var('s_special_inventory_id')
		);
		# Search assets info
		$_assets_list = (int)http_get_var('id')>0?array( (int)http_get_var('id') ):http_get_var('sel-all');
		if( is_array( $_assets_list ) ){
			// $_sql_where 	= $DB->sql_in_set( 'asset_id',$_assets_list );
			$whereClause = $DB_old->sql_in_set_secure('asset_id',$_assets_list);			
			$data_assets 	= app_assets_data(null,$whereClause,null,'modelname');
		}else{			
			$data_assets= null;
		}
		#
		$whereClause = [
			"query" => "enabled = ?",
			"queryParams" => [1],
			"queryParamsType" => "i"
		];
		$data_users = app_users_data(null,$whereClause,null,'fullname');
		# Set message
		$message = $Session->GetMessage();		
		# Load module template
		template_load( 'special.transfer' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Save Sign Out Information
	 * @return bool
	 */
	private function TransferSave(){
		global $DB_SECURE,$DB_old,$Session;
		#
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
			_Q_VAR_SEARCHBOX=>(string)http_get_var(_Q_VAR_SEARCHBOX),
			'task_search'				=> (string)http_get_var('task_search')
		);
		# Transform necessary data
		# Data array
		$validate = array(
			array('s','assets_list','Please add at least one asset #'),
			array('n','user_id','Please select an employee from the list')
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
			$_assets_list = array_filter( explode( '|',http_get_var('assets_list') ) );
			if( is_array($_assets_list) ){				
				$whereClause = $DB_old->sql_in_set_secure('asset_number',$_assets_list);
				$_data_assets = app_assets_data(null,$whereClause,null,'modelname');				
			}else{
				$_success = false;
			}
		}
		#
		if( $_success ){
			foreach( $_data_assets as $_id => $_data ){
				# First thing to do is insert in the "history" table
				$_insert_data_history[] = array(
					'asset_id' 						=> (int)$_data['asset_id'],
					'user_id' 						=> (int)http_get_var('user_id'),
					'date_given_out' 			=> (string)$_data['date_last_given_out'],
					'date_expected_return'=> NULL,
					'business_case' 			=> (string)$_data['latest_business_case'],
					'comments' 						=> (string)$_data['comments'],
					'status_name' 				=> 'TRANSFERRED',
					'transaction'				=> 'Transfer',
					'date_added' 					=> date('Y-m-d')
				);
				# Information in the main assets table (this one is an update table)
				$_update_data_main[ (int)$_data['asset_id'] ] = array(
					'latest_user_id' 		=> (int)http_get_var('user_id'),
					'status_name' 			=> 'TRANSFERRED',
					'date_last_updated'	=> date('Y-m-d H:i:s'),
					'comments' 					=> (string)http_get_var('comments'),
					'latest_business_case'		=> (string)http_get_var('business_case'),
				);
			}			
			#Update assets table before doing hisroty
			foreach( $_update_data_main as $_id => $_sql_ary ){
				$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "assets", $_sql_ary);

				// Adding the WHERE clause
				$build_update_result['query'] .= " WHERE asset_id = ?";
				$build_update_result['queryParams'][] = (int)$_id;
				$build_update_result['queryParamsType'] .= "i";

				$DB_SECURE->query(
					$build_update_result['query'],
					$build_update_result['queryParams'],
					$build_update_result['queryParamsType']
				);
			}
			$_message = string_get_word( 'Assets have been transferred.' );			
			# Rebuild tables
			sql_rebuild_tables( array( 'assets','assets_history_signout' ) );
		}
		#
		if( $_success ){
			#Audit
			$_audit = array(
				'Transfer',
				(int)http_get_var('user_id'),
				(string)( str_replace('|',' ',http_get_var('assets_list') ) )
			);
			system_set_audit( string_get_word( 'Asset(s) have been transfered' ), $_audit );
		}
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Transfer();
			else
				html_send_header( http_get_link('special',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	 * Gets model info based on asset id
	 */
	private function GetModelInfo(){
		global $DB,$Session;
		$_success = false;
		$_message = string_get_word('Asset number does not exists or is not Signed Out');

		try {
			$postData = $_POST;
			
			$validationRules = [
				[
					'id' => 'asset_number', 
					'fieldName' => 'Asset#',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid input.',
					'mandatory' => true
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($postData, $validationRules);

			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('special',array_merge( array( 'do'=> 'ownership' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('special',array_merge( array( 'do'=> 'ownership' )) ) );
			return true;
		}

		# Get asset info
		// $_sql_where = "asset_number='".(string)http_get_var('asset_number')."'";		
		$whereClause = [
			"query" => "asset_number=?",
			"queryParams" => [(string)http_get_var('asset_number')],
			"queryParamsType" => "s"
		];
		$_data_asset = app_assets_data( null,$whereClause);
		$_data_asset = current($_data_asset);
		#
		if( $_data_asset['asset_id'] ){
			$_success = true;
			$_message = '';
			$_extra_return = array(
				'modelname' 	=> $_data_asset['modelname'],
				'asset_number'=> $_data_asset['asset_number'],
				'status_name' => $_data_asset['status_name'],
				'vendor_name' => $_data_asset['vendor_name'],
				'release_name'=> $_data_asset['release_name'],
				'carrier_name'=> $_data_asset['carrier_name'],
				'special' 		=> ( $_data_asset['special_inventory_id']>0 )?true:false
			);			
		}else{
			$_message = string_get_word('Asset number does not exists');
		}
		#filter signed out models only!
		if( $_success ){
			if( http_get_var('signed_out')=='true' ) {				
				if( $_data_asset['status_name'] != 'SIGNED OUT' ){
					$_success = false;
					$_message = string_get_word('The asset number '.$_data_asset['asset_number'].' is not Signed Out, the real status is '.$_data_asset['status_name'].'');
				}
			}		
		}
		# Return
		http_json_return( $_success,$_message,$_extra_return );
		exit();
	}
	/**
	 * Ownership
	 * @return bool
	 */
	private function Ownership(){
		global $DB,$DB_old,$Session,$hiddens,$message,$preferences;
		global $data_asset,$data_assets,$data_users;
		
		#Fields default values
		http_set_vars( $data_asset,
			array(
				'actual_owner'=> (string)$_db_source['actual_owner'],
				'user_id'			=> (string)$_db_source['user_id'],
				'assets_list'	=> (string)$_db_source['assets_list']
			)
		);
		#
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'special',
			_Q_VAR_ACTION		=> 'ownership-save',
			_Q_VAR_PAGE			=> (int)http_get_var(_Q_VAR_PAGE),			
			_Q_VAR_ID 				=> (int)http_get_var(_Q_VAR_ID),
			_Q_VAR_ORDER			=> (string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX	=> (string)urlencode(http_get_var(_Q_VAR_SEARCHBOX)),
			'assets_list'			=> '',
			'date_given_out_null'				=> '',
			'date_expected_return_null'	=> '',
			'business_case_null'				=> '',
			'comments_null'							=> '',
			'task_search'				=> (string)http_get_var('task_search'),
			's_vendor_id' 			=> http_get_var('s_vendor_id'),
			's_tech_id' 				=> http_get_var('s_tech_id'),
			's_type_id' 				=> http_get_var('s_type_id'),
			's_carrier_id' 			=> http_get_var('s_carrier_id'),
			's_model_id' 				=> http_get_var('s_model_id'),
			's_user_id' 				=> http_get_var('s_user_id'),
			's_release_id' 			=> http_get_var('s_release_id'),
			's_special_id' 			=> http_get_var('s_special_id'),
			's_status_id' 			=> http_get_var('s_status_id'),
			's_business_case' 	=> http_get_var('s_business_case'),
			's_date_given_out' 	=> http_get_var('s_date_given_out'),
			's_date_given_out_condition' 	=> http_get_var('s_date_given_out_condition'),
			's_date_expected_return' 			=> http_get_var('s_date_expected_return'),
			's_date_expected_return_condition' => http_get_var('s_date_expected_return_condition')
		);
		# Search assets info
		$_assets_list = (int)http_get_var('id')>0?array( (int)http_get_var('id') ):http_get_var('sel-all');
		if( is_array( $_assets_list ) ){
			// $_sql_where 	= $DB_old->sql_in_set( 'asset_id',$_assets_list );
			$whereClause = $DB_old->sql_in_set_secure('asset_id',$_assets_list);			
			$data_assets 	= app_assets_data(null,$whereClause,null,'modelname');
		}else{			
			$data_assets= null;
		}
		#
		$whereClause = [
			"query" => "enabled = ?",
			"queryParams" => [1],
			"queryParamsType" => "i"
		];
		$data_users = app_users_data(null,$whereClause,null,'fullname');
		
		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();		
		# Load module template
		template_load( 'special.ownership' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Save Change ownership information
	 * @return bool
	 */
	private function OwnershipSave(){
		global $DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('special',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}

		// Validation
		try {
			$validateData = $_POST;
			
			$validatePipeDelimitedAlphanumericDash = function($value) {
				$segments = explode('|', $value);
				foreach ($segments as $segment) {
					// Skip empty segments
					if ($segment === '') {
						continue;
					}
					
					//alphanumeric with hash
					$pattern =  '/^[a-zA-Z0-9-]+$/';
					if (!preg_match($pattern,$segment)) {
						return false;
					}
				}
				return true;
			};

			$validationRules = [
				[
					'id' => 'assets_list',
					'fieldName' => 'Asset List',
					'rules' => [$validatePipeDelimitedAlphanumericDash],
					'errorMessage' => 'Invalid selection. Asset # should be a numeric value.',
					'mandatory' => true
				],
				[
					'id' => 'user_id', 
					'fieldName' => 'User',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid user.',
					'mandatory' => true
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('special',array_merge( array( 'do'=> 'ownership' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('special',array_merge( array( 'do'=> 'ownership' )) ) );
			return true;
		}

		#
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
			_Q_VAR_SEARCHBOX=>(string)http_get_var(_Q_VAR_SEARCHBOX),
			'task_search'				=> (string)http_get_var('task_search'),
			's_vendor_id' 			=> http_get_var('s_vendor_id'),
			's_tech_id' 				=> http_get_var('s_tech_id'),
			's_type_id' 				=> http_get_var('s_type_id'),
			's_carrier_id' 			=> http_get_var('s_carrier_id'),
			's_model_id' 				=> http_get_var('s_model_id'),
			's_user_id' 				=> http_get_var('s_user_id'),
			's_release_id' 			=> http_get_var('s_release_id'),
			's_special_id' 			=> http_get_var('s_special_id'),
			's_status_id' 			=> http_get_var('s_status_id'),
			's_business_case' 	=> http_get_var('s_business_case'),
			's_date_given_out' 	=> http_get_var('s_date_given_out'),
			's_date_given_out_condition' 	=> http_get_var('s_date_given_out_condition'),
			's_date_expected_return' 			=> http_get_var('s_date_expected_return'),
			's_date_expected_return_condition' => http_get_var('s_date_expected_return_condition')
		);
		# Transform necessary data
		# Data array
		$validate = array(
			array('s','assets_list','Please add at least one asset #'),
			array('n','user_id','Please select an employee from the list')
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
			$_assets_list = array_filter( explode( '|',http_get_var('assets_list') ) );
			if( is_array($_assets_list) ){				
				// $_sql_where 	= $DB_old->sql_in_set( 'asset_number',$_assets_list );
				$whereClause = $DB_old->sql_in_set_secure('asset_number',$_assets_list);
				$_data_assets = app_assets_data(null,$whereClause,null,'modelname');				
			}else{
				$_success = false;
			}
		}
		#
		if( $_success ){
			foreach( $_data_assets as $_id => $_data ){
							
				# First thing to do is insert in the "history" table
				$_insert_data_history[] = array(
					'asset_id' 						=> (int)$_data['asset_id'],
					'user_id' 						=> (int)http_get_var('user_id'),
					'date_given_out' 			=> (string)$_data['date_last_given_out'],
					'date_expected_return'=> (string)$_data['date_expected_return'],
					'business_case' 			=> (string)$_data['latest_business_case'],
					'comments' 						=> (string)'Changed Ownership :: Previous Owner: '.$_data['fullname'],
					'status_name' 				=> (string)$_data['status_name'],
					'transaction'				=> 'Change Ownership',
					'date_added' 					=> date('Y-m-d')
				);
				# Information in the main assets table (this one is an update table)
				$_update_data_main[ (int)$_data['asset_id'] ] = array(
					'latest_user_id' 				=> (int)http_get_var('user_id'),
					'date_last_updated'			=> date('Y-m-d H:i:s')
				);			
			
				$_save = false;
				/* Comments */
				if( (string)http_get_var( 'comments_null' ) === 'true' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['comments'] = NULL;
					$_save = true;
				}elseif( http_get_var( 'comments' ) != '' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['comments'] = (string)http_get_var('comments');
					$_save = true;
				}else{
				
				}
				/* date_given_out_null */
				if( (string)http_get_var( 'date_given_out_null' ) === 'true' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['date_last_given_out'] = NULL;
					$_save = true;
				}elseif( http_get_var( 'date_given_out' ) != '' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['date_last_given_out'] = (string)http_get_var('date_given_out');
					$_save = true;
				}else{
				
				}
				/* date_expected_return_null */
				if( (string)http_get_var( 'date_expected_return_null' ) === 'true' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['date_expected_return'] = NULL;
					$_save = true;
				}elseif( http_get_var( 'date_expected_return' ) != '' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['date_expected_return'] = (string)http_get_var('date_expected_return');
					$_save = true;
				}else{
				
				}
				/* business_case_null */
				if( (string)http_get_var( 'business_case_null' ) === 'true' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['latest_business_case'] = NULL;
					$_save = true;
				}elseif( http_get_var( 'business_case' ) != '' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['latest_business_case'] = http_get_var('business_case');
					$_save = true;
				}else{
				
				}
				#if( !$_save ) $_update_data_main = null;
				
				#Get previous user email to send notification
				if( !empty($_data['email']) && (bool)$_data['notifications'] )
					$_recipients_old[ $_data['email'] ][] = $_data;
			}
			#Update assets table before doing history
			foreach( $_update_data_main as $_id => $_sql_ary ){
				$build_update_result = $DB_old->sql_build_array_secure('UPDATE', 'assets', $_sql_ary);

				// Adding the WHERE clause
				$build_update_result['query'] .= " WHERE asset_id = ?";
				$build_update_result['queryParams'][] = (int)$_id;
				$build_update_result['queryParamsType'] .= "i";

				$DB_SECURE->query(
					$build_update_result['query'],
					$build_update_result['queryParams'],
					$build_update_result['queryParamsType']
				);
			}

			$build_insert_result = $DB_old->sql_build_array_secure('MULTI_INSERT', 'assets_history_signout', $_insert_data_history);
			
			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);
			$_message = string_get_word( 'Assets have been changed of ownership.' );			
			# Rebuild tables
			sql_rebuild_tables( array( 'assets','assets_history_signout' ) );
		}
		#
		if( $_success ){			
			global $assets_list;
			#
			$_data_user = app_users_data( (int)http_get_var('user_id') );
			require_once('functions.mail.php');
			#We first send email to previous owners
			$_args = array( 'do'=>_Q_ACT_MAIN,'redirect_module'=>'inventory' );
			$keys = array( 
				'%fullname%',
				'%new_owner%',
				'%site%',
				'%site_name%',
				'%assets_list%'
			);
			#
			$_previous_owners = array();
			foreach( $_recipients_old as $_email => $_assets ){
				$assets_list = $_assets;
				$values = array(
					(string)$_assets[0]['firstname'],
					(string)$_data_user['fullname'],
					(string)str_replace('admin/','',http_get_link('inventory',$_args) ),
					(string)config_load( 'site_application_name' ),
					template_load( 'special.ownership.list',false,null,true )
				);
				$from = array(
					'mail' => config_load('mail_from'),
					'name' => config_load('site_application_name'),
				);	
				$_body = str_replace( $keys,$values,file_load_email_template( 'special_ownership_previous','en' ) );
				if( config_load('mail_method')=='db' ){
					$sql_ary = array(
						'mail_from'		=> implode(';',$from),
						'mail_to'		=> $_email,
						'mail_subject'	=> string_get_word( 'Inventory Database: Change of Ownership' ),
						'mail_body'		=> $_body,
						'mail_date'		=> time(),
						'mail_sent'		=> 0
					);
					
					//check if there is a mail_to, if not, then we set mail_sent=2 to indicate issue on the mails table
					if (trim($sql_ary['mail_to']) == '' OR empty($sql_ary['mail_to']) ) {
						$sql_ary['mail_sent'] = 2;
					}
	
					$build_insert_result = $DB_old->sql_build_array_secure('INSERT', 'mails', $sql_ary);

					$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
					);
					
					//push email via mailer script
					send_db_mails();
				}else{
					mail_send( $_email,null,string_get_word( 'Inventory Database: Change of Ownership' ),$_body,true );	
				}					
				$_previous_owners[] = $_assets[0]['fullname'];
			}
			#Then we send to new owner
			$_args = array( 'do'=>_Q_ACT_MAIN,'redirect_module'=>'inventory' );
			
			# Convert assets with new values to array
			if( is_array($_assets_list) ){				
				// $_sql_where 	= $DB_old->sql_in_set( 'asset_number',$_assets_list );
				$whereClause 	= $DB_old->sql_in_set_secure('asset_number',$_assets_list);
				$_data_assets = app_assets_data(null,$whereClause,null,'modelname');				
			}
			
			$assets_list = $_data_assets;
			
			#display all assets in the status message
			foreach ($assets_list AS $asset => $_data) {
				$_message .= "<br/>";
				$_message .= $_data['asset_number'] .' - ';
				$_message .= $_data['vendor_name'].' - ';
				$_message .= $_data['modelname'].' - ';
				$_message .= $_data['commercial_name'].' - ';
				$_message .= $_data['release_name'].' - ';
				$_message .= $_data['carrier_name'];
			}
			$keys = array( 
				'%fullname%',
				'%previous_owners%',
				'%site%',
				'%site_name%',
				'%assets_list%'
			);
			$values = array(
				(string)$_data_user['firstname'],
				(string)implode(',',$_previous_owners),
				(string)str_replace('admin/','',http_get_link(_MODULE_LOGIN,$_args) ),
				(string)config_load( 'site_application_name' ),
				template_load( 'special.ownership.list',false,null,true )
			);
			$_body = str_replace( $keys,$values,file_load_email_template( 'special_ownership_new','en' ) );
			if( (bool)$_data_user['notifications'] )
			{
				if( config_load('mail_method')=='db' ){
					$from = array(
						'mail' => config_load('mail_from'),
						'name' => config_load('site_application_name'),
					);
				
					$sql_ary = array(
						'mail_from'		=> implode(';',$from),
						'mail_to'		=> $_data_user['email'],
						'mail_subject'	=> string_get_word( 'Inventory Database: You have new devices under your name' ),
						'mail_body'		=> $_body,
						'mail_date'		=> time(),
						'mail_sent'		=> 0
					);
					
					$build_insert_result = $DB_old->sql_build_array_secure('INSERT', 'mails', $sql_ary);

					$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
					);
					
					//push email via mailer script
					send_db_mails();
				}else{
					mail_send( $_data_user['email'],null,string_get_word( 'Inventory Database: You have new devices under your name' ),$_body,true );		
				}
			}
		}
		if( $_success ){
			#Audit
			$_audit = array(
				'Changed Ownership',
				(int)http_get_var('user_id'),
				(string)( str_replace('|',' ',http_get_var('assets_list') ) )
			);
			system_set_audit( string_get_word( 'Asset(s) have changed of owner' ), $_audit );
		}
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Form();
			else
				html_send_header( http_get_link('special',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	 * Export CSV
	 * @return CSV file
	 */
	private function ExportCSV(){
		global $DB,$Session;

		// Validation
		try {
			$validateData = $_POST;

			$validationRules = [
				[
					'id' => 's_special_inventory_id',
					'fieldName' => "Special Inventory",
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('special',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('special',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}
		
		$selected_group = (int)http_get_var('s_special_inventory_id');
		
		// $_sql_where		= 'deleted=0 AND a.special_inventory_id='.$selected_group;
		$whereClause = [
			"query" => "deleted=? AND a.special_inventory_id=?",
			"queryParams" => [0, (string)$selected_group],
			"queryParamsType" => "is"
		];
		$data_inventory = app_assets_data( null,$whereClause);
		/*
		* send response headers to the browser
		* following headers instruct the browser to treat the data as a csv file called export.csv
		*/
		$date = date_create();
		header('Content-Type: text/csv');
		header('Content-Disposition: attachment;filename=export_special_inventory-'.date_timestamp_get($date).'.csv');

		/*
		* output header row (if atleast one row exists)
		*/	
		$headerArr = array('Asset Number','Vendor','Model#','Release','Carrier','Codename','Commercial Name','Status','Employee',	'Signed Out','Due Date','Business Case','S/W Release');
		echocsv($headerArr);
		/*
		 * output data rows (if atleast one row exists)
		 */		 
		foreach( $data_inventory AS $asset => $_data) {		
			$dataArr = array($_data['asset_number'],$_data['vendor_name'],$_data['modelname'],$_data['release_name'],$_data['carrier_name'],$_data['codename'],$_data['commercial_name'],$_data['status_name'],$_data['fullname'],$_data['date_last_given_out'],$_data['date_expected_return'],$_data['latest_business_case'],$_data['software_release']);
			echocsv($dataArr);
		}
	}
}
?>