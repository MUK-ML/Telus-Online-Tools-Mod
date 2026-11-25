<?php
/**
* @version $Id: class.assets.php 68 2017-06-22 15:27:41Z x119808 $
* @package Inventory V2
* @subpackage	Modules
* Assets module class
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
class Assets{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1=>'asset_number',
		2=>'vendor_name,modelname',
		3=>'vendor_name,modelname',
		4=>'carrier_name',
		5=>'codename',
		6=>'commercial_name',
		7=>'status_name',
		8=>'fullname',
		9=>'date_last_given_out',
		10=>'date_expected_return',
		11=>'release_name',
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
	function __construct( $_load=true ){
		global $preferences;		
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do'); 
		#Load dictionaries
		$this->lang = file_load_dictionary( array('assets'),$preferences['language'] );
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
				case('sign-out'):#Sign Out 
					$this->SignOut();
				break;
				case('signout-save'):#Sign Out Save
					$this->SignOutSave();
				break;
				case('returns'):#Returns
					$this->Returns();
				break;
				case('returns-save'):#Returns Save
					$this->ReturnsSave();
				break;
				case('ownership'):#Ownership
					$this->Ownership();
				break;
				case('ownership-save'):#Returns Save
					$this->OwnershipSave();
				break;
				case('transfer'):#Transfer
					$this->Transfer();
				break;
				case('transfer-save'):#Transfer Save
					$this->TransferSave();
				break;
				case('vendor'):#Transfer
					$this->Vendor();
				break;
				case('vendor-save'):#Transfer Save
					$this->VendorSave();
				break;
				case('disposal'):#Transfer
					$this->Disposal();
				break;
				case('disposal-save'):#Disposal Save
					$this->DisposalSave();
				break;
				case('extend'):#Extend date
					$this->Extend();
				break;
				case('extend-save'):#Disposal Save
					$this->ExtendSave();
				break;
				case('model-info'):#Model info via ajax
					$this->GetModelInfo();
				break;
				case('import'):#Import Assets
					$this->ImportAssets();
				break;
				case('search-dropdowns'):#Dropdowns
					$this->SearchDropdowns();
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
		global $Session,$DB,$hiddens,$hiddens_export,$message,$preferences,$pagination;
		global $data_search,$data_assets,$data_vendors,$data_tech,$data_types,$data_carriers,$data_releases,$data_models;
		global $data_users,$data_groups,$data_status;
		
		//if this is export button, we pull filter or search data from extra_url to go through validation and query to get the data
		if ($this->action == 'asset-export') {
			$_extra_url = json_decode(html_entity_decode($_GET['extra_url']),true);
			
			//advanced or search box?
			if ($_extra_url['task_search']=='advanced') {
				
			}
			elseif ($_extra_url['search'] != '') {

			}
			else {
				//nothing searched.   response with message ask user to perform a search first
				$Session->AssignMessage( "Please do a search with the searchbox or advanced search first." );
				html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		}
	
		// Validation
		try {
			if ($this->action == 'asset-export') {
				$validateData = $_extra_url;
			}
			else {
				$validateData = $_POST;
			}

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
					'id' => 's_vendor_id',
					'fieldName' => "Vendor",
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 's_tech_id', 
					'fieldName' => "Technology",
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 's_type_id', 
					'fieldName' => "Unit Type",
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 's_carrier_id', 
					'fieldName' => "Carrier",
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 's_release_id', 
					'fieldName' => "Release",
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 's_model_id', 
					'fieldName' => "Model",
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 's_user_id', 
					'fieldName' => "Empolyee",
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 's_special_id', 
					'fieldName' => "Special Inventory",
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 's_status_id',
					'fieldName' => "Status Name",
					'rules' => ['/^(0|DEFECTIVE|DISPOSED|IN STORAGE|MISSING|RETURNED TO VENDOR|SIGNED OUT|TRANSFERRED)$/'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 's_date_given_out', 
					'fieldName' => "Date Given Out",
					'rules' => ['/^\d{4}-\d{2}-\d{2}$/'],
					'errorMessage' => "Invalid date. Date should be of format YYYY-MM-DD"
				],
				[
					'id' => 's_date_expected_return', 
					'fieldName' => "Expected Return Date",
					'rules' => ['/^\d{4}-\d{2}-\d{2}$/'],
					'errorMessage' => "Invalid date. Date should be of format YYYY-MM-DD"
				],
				[
					'id' => 's_business_case', 
					'fieldName' => "Business Case",
					'rules' => [$checkForSQLInjectionChars],
					'errorMessage' => "Invalid characters in search input."
				],
				[
					'id' => 's_date_given_out_condition', 
					'fieldName' => "Date Given Out Condition",
					'rules' => ['/^(eq|lt|gt)$/'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 's_date_expected_return_condition', 
					'fieldName' => "Expected Return Date Condition",
					'rules' => ['/^(eq|lt|gt)$/'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}
		
		

		$whereClause = [
			"query" => "",
			"queryParams" => [],
			"queryParamsType" => ""
		];

		$_search_query_array = [];
		
		if ($this->action == 'asset-export') {
			#Fields default values
			$data_search = $_extra_url;
			#unset case and search field
			unset($data_search['task_search']);
			unset($data_search['search']);
		}
		else {
			#Fields default values
			http_set_vars( $data_search,
				array(
					's_vendor_id'	=> (string)$_db_source['vendor_id'],
					's_tech_id'		=> (string)$_db_source['tech_id'],
					's_type_id'		=> (string)$_db_source['type_id'],
					's_carrier_id'=> (string)$_db_source['carrier_id'],
					's_model_id'	=> (string)$_db_source['model_id'],
					's_release_id'=> (string)$_db_source['release_id'],
					's_special_id'=> (string)$_db_source['s_special_id'],
					's_user_id'		=> (string)$_db_source['user_id'],
					's_status_id'	=> (string)$_db_source['status_id'],
					's_business_case'		=> (string)$_db_source['business_case'],
					's_date_given_out'	=> (string)$_db_source['date_given_out'],
					's_date_given_out_condition'	=> (string)$_db_source['date_given_out_condition'],
					's_date_expected_return'			=> (string)$_db_source['date_expected_return'],
					's_date_expected_return_condition'	=> (string)$_db_source['date_expected_return_condition']
				)
			);
		}
		$data_search['s_date_given_out'] = empty( $data_search['s_date_given_out'] )?'':$data_search['s_date_given_out'];		
		$data_search['s_date_expected_return'] = empty( $data_search['s_date_expected_return'] )?'':$data_search['s_date_expected_return'];		
					
		//$data_search['business_case'] = empty( $data_search['business_case'] )?'Business Case':$data_search['business_case'];		
		# Search condition
		#$_search_box = sql_quick_search( http_get_var('search'),array( 'model_number','codename','vendor_name','type_name','tech_name','carrier_name','asset_number' ) );

		if( http_get_var('task_search') =='advanced' OR ($this->action == 'asset-export' AND $_extra_url['task_search'] == 'advanced') ){
			#array( 'data type','comparison','form_field_name','database_field_name' )		
			# comparison = l=like; e=equals to
			$_search_fields = array(
				array('N','e','s_vendor_id','m.vendor_id'),
				array('N','e','s_tech_id','m.tech_id'),
				array('N','e','s_type_id','m.type_id'),
				array('N','e','s_carrier_id','m.carrier_id'),
				array('N','e','s_model_id','m.model_id'),
				array('N','e','s_release_id','m.release_id'),
				array('N','e','s_user_id','a.latest_user_id'),
				array('N','e','s_special_id','a.special_inventory_id'),
				array('S','e','s_status_id','a.status_name'),
				array('S','l','s_business_case','a.latest_business_case')
			);
			#
			foreach( $_search_fields as  $_all_fileds => $_object ){
				$_database_field_type = $_object[0];
				$_database_match_type = $_object[1];
				$_form_field_name = $_object[2];
				$_database_field_name = $_object[3];
				
				#
				if( $data_search[ $_form_field_name ] != '' ){
					$_include = false;
					switch( $_database_field_type ){
						case('N'):
							if( (int)$data_search[ $_form_field_name ]>0 )
								$_include = true;
						break;
						case('S'):							
							if( $data_search[ $_form_field_name ]!='0' ){
								$_include = true;
							}
						break;
					}
					#just include the field if we have something to search for here
					if( $_include ){
						$_conditions[ $_database_field_name ] = $data_search[ $_form_field_name ];		
						$_search_query .= $_database_field_name."='".$data_search[ $_form_field_name ]."' AND ";

						// Adding fields to the array
						if ($_database_match_type == 'e') {
							$_search_query_array[] = $_database_field_name . "=?";
							$whereClause['queryParams'][] = $data_search[ $_form_field_name ];
						}
						else {
							$_search_query_array[] = $_database_field_name . " LIKE ?";
							$whereClause['queryParams'][] = '%'.trim($data_search[ $_form_field_name ]).'%';
						}
						
						if ($_database_field_type =='N') {
							$whereClause['queryParamsType'] .= 'i';
						}
						else {
							$whereClause['queryParamsType'] .= 's';
						}
					}
				}
			}

			// $whereClause['query'] = implode(' AND ', $_search_query_array);

			#Lets do dates separelety as is more complex
			$_dates = array(
				's_date_given_out' => $data_search['s_date_given_out'],
				's_date_given_out_condition' => $data_search['s_date_given_out_condition'],
				's_date_expected_return' => $data_search['s_date_expected_return'],
				's_date_expected_return_condition' => $data_search['s_date_expected_return_condition']
			);
			$_conditions = array(
				'eq' => '=',
				'gt' => '>=',
				'lt' => '<='
			);
			if( $data_search['s_date_given_out'] != '' ){
				$_search_query_dates .= "date_last_given_out ".$_conditions[ $data_search['s_date_given_out_condition']]." '".$data_search[ 's_date_given_out' ]."' AND ";

				$_search_query_array[] = "date_last_given_out" . $_conditions[$data_search['s_date_given_out_condition']] . "?";
				$whereClause['queryParams'][] = $data_search['s_date_given_out'];
				$whereClause['queryParamsType'] .= 's';
			}
			if( $data_search['s_date_expected_return'] != '' ){
				$_search_query_dates .= "date_expected_return ".$_conditions[ $data_search['s_date_expected_return_condition'] ]." '".$data_search[ 's_date_expected_return' ]."' AND ";

				$_search_query_array[] = "date_expected_return" . $_conditions[$data_search['s_date_expected_return_condition']] . "?";
				$whereClause['queryParams'][] = $data_search['s_date_expected_return'];
				$whereClause['queryParamsType'] .= 's';
			}			
			#			
			$_search_query .= !empty($_search_query_dates)?$_search_query_dates:'';
			$_search_query = preg_replace("/ AND $/","",$_search_query);
			$_search_box 	= implode(' AND ', $_search_query_array);
			$whereClause['query'] = $_search_box;
			$preferences['results_per_page'] = 50;		
		}else{		
			if( http_get_var('search') OR ($this->action == 'asset-export' AND $_extra_url['search'] != '') ){
				if ($this->action == 'asset-export') {
					$_search_query = local_clean_search_query( $_extra_url['search'] );
				}
				else {
					$_search_query = local_clean_search_query( http_get_var( _Q_VAR_SEARCHBOX ) );
				}

				$_search_box = "MATCH(a.keywords) AGAINST('".(string)$_search_query ."' IN BOOLEAN MODE)";
				$whereClause['query'] = "MATCH(a.keywords) AGAINST(? IN BOOLEAN MODE)";
				$whereClause['queryParams'][] = trim((string)$_search_query);
				$whereClause['queryParamsType'] = 's';

				$_extra_db_fields = "MATCH(a.keywords) AGAINST('".(string)$_search_query ."' IN BOOLEAN MODE) AS relevance ";
			}
		}
		
		#
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit		= 99999;		
		$_sql_where		= ( ($_search_box)?$_search_box.' AND ':'' ).'deleted=0';
		$whereClause['query'] .= (($whereClause['query']) ? ' AND ' : '') . 'deleted=?';
		$whereClause['queryParams'][] = 0;
		$whereClause['queryParamsType'] .= 'i';

		$_sql_sort 		= sql_get_order( 
			$this->_f_columns[$this->_f_default],
			$this->_f_columns,
			http_get_var(_Q_VAR_ORDER),
			$this->_f_order
		);
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);		
		if( !empty( $_search_box ) ){
			$data_assets 		= app_assets_data( null,$whereClause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,0,$_extra_db_fields );
		}
		
		if ($this->action == 'asset-export') {
			
			#format data header and columns 
			$_final_arr = array();

			foreach($data_assets AS $_id => $_data) {
				$_final_arr[$_id] = array(
					'Asset #' 	=> $_data['asset_number'],
					'Vendor'	=> $_data['vendor_name'],
					'Model #' 	=> $_data['modelname'],
					'Release' 	=> $_data['release_name'],
					'Carrier' 	=> $_data['carrier_name'],
					'Codename' 	=> $_data['codename'],
					'Commercial Name' => $_data['commercial_name'],
					'Status' 					=> $_data['status_name'],
					'Employee' 				=> $_data['fullname'],
					'Signed Out Date' => $_data['date_last_given_out'],
					'Return Date' 		=> $_data['date_expected_return'],
					'Business Case' 	=> $_data['latest_business_case'],
					'Return Comments' => $_data['comments'],
				);
			}

			app_export_csv($_final_arr, 'asset_export');
			
			return true;		
		}
		else {
		
			$_total_assets 	= app_assets_data( -1,$whereClause );
			$data_vendors 	= app_vendors_data(null,null,null,'vendor_name');
			$data_tech 			= app_tech_data(null,null,null,'tech_name');		
			$data_types 		= app_device_types_data(null,null,null,'type_name');		
			$data_carriers 	= app_carriers_data(null,null,null,'carrier_name');		
			$data_releases 	= app_releases_data(null,null,null,'release_name');	
			$data_models 		= app_models_data(null,null,null,'modelname');	
			$data_users 		= app_users_data();	
			$data_groups 		= app_special_inventory_data();	
			$data_status 		= app_status_data();
			# Hiddens for template
			$hiddens = array(
				_Q_VAR_MODULE 	=> 'assets',
				_Q_VAR_ACTION 	=> 'main',
				_Q_VAR_TASK 		=> ''
			);
			#Set pagination environment
			$pagination = html_pagination( 
				$_sql_offset,
				$_sql_limit,
				(int)$_total_assets,
				(string)http_get_link('assets',array( _Q_VAR_ORDER=>http_get_var(_Q_VAR_ORDER),_Q_VAR_SEARCHBOX=>urlencode( http_get_var(_Q_VAR_SEARCHBOX) )))
			);
			#
			$hiddens = array(
				'task_search'				=> (string)http_get_var('task_search'),
				's_vendor_id' 			=> $data_search['s_vendor_id'],
				's_tech_id' 				=> $data_search['s_tech_id'],
				's_type_id' 				=> $data_search['s_type_id'],
				's_carrier_id' 			=> $data_search['s_carrier_id'],
				's_model_id' 				=> $data_search['s_model_id'],
				's_user_id' 				=> $data_search['s_user_id'],
				's_release_id' 			=> $data_search['s_release_id'],
				's_special_id' 			=> $data_search['s_special_id'],
				's_status_id' 			=> $data_search['s_status_id'],
				's_business_case' 	=> $data_search['s_business_case'],
				's_date_given_out' 	=> $data_search['s_date_given_out'],
				's_date_given_out_condition' 	=> $data_search['s_date_given_out_condition'],
				's_date_expected_return' 			=> $data_search['s_date_expected_return'],
				's_date_expected_return_condition' => $data_search['s_date_expected_return_condition'],
				'search'			=> http_get_var('search'),
			);
			# Hiddens for export
			$hiddens_export = $hiddens;

			#generate new CSRF token
			create_csrf_token();
			
			# Set message		
			$message = $Session->GetMessage();
			# Set Title
			$Session->title = html_set_title(string_get_word('Assets Page'));
			# Load module template
			template_load( 'assets',false,$this);
			system_garbage_collection();
			return true;
		}			
	}
	/**
	 * Shows form page
	 * @return bool
	 */
	private function Form(){
		global $DB,$Session,$hiddens,$message,$preferences;
		global $data_asset,$data_models,$data_vendors,$data_tech,$data_types,$data_carriers,$data_releases,$data_models_list,$data_inventory,$data_status;
		#		
		$_sql_limit = 1;
		$_sql_where = '';
		# Get data if we are in edit mode
		if( $this->action === _Q_ACT_EDIT ){
			$_db_source = app_assets_data( (int)http_get_var( _Q_VAR_ID ) );
			if( !$_db_source ){
				$Session->SetMessage( string_get_word( 'system_error_no_id' ) );
				$this->Main();
				exit();
			}
		}
		#Fields default values
		http_set_vars( $data_asset,
			array(
				'vendor_id'			=> (string)$_db_source['vendor_id'],
				'model_id'			=> (string)$_db_source['model_id'],
				'asset_number'	=> (string)$_db_source['asset_number'],
				'date_received'	=> (string)$_db_source['date_received'],
				'assets_list'					=> (string)$_db_source['assets_list'],
				'software_release'		=> (string)$_db_source['software_release'],
				'special_inventory_id'=> (string)$_db_source['special_inventory_id'],
				'comments'						=> (string)$_db_source['comments'],
				'status_name'					=> (string)$_db_source['status_name'],
				'unlocked'						=> (string)$_db_source['unlocked']
			)
		);		
		#
		$data_asset['date_received'] 	= empty( $data_asset['date_received'] )?date('Y-m-d'):$data_asset['date_received'];		
		$data_asset['status_name'] 		= empty( $data_asset['status_name'] )?'IN STORAGE':$data_asset['status_name'];
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'assets',
			_Q_VAR_ACTION		=> ( ( $this->action===_Q_ACT_NEW || $this->action===_Q_ACT_SAVE )?_Q_ACT_SAVE:_Q_ACT_MOD ),
			_Q_VAR_PAGE			=> (int)http_get_var(_Q_VAR_PAGE),			
			_Q_VAR_ID 				=> (int)http_get_var(_Q_VAR_ID),
			_Q_VAR_ORDER			=> (string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX	=> (string)urlencode(http_get_var(_Q_VAR_SEARCHBOX)),
			'assets_list'			=> '',
			'task_search'				=> (string)http_get_var('task_search'),
			's_vendor_id' 			=> http_get_var('s_vendor_id'),
			's_tech_id' 				=> http_get_var('s_tech_id'),
			's_type_id' 				=> http_get_var('s_type_id'),
			's_carrier_id' 			=> http_get_var('s_carrier_id'),
			's_model_id' 				=> http_get_var('s_model_id'),
			's_release_id' 			=> http_get_var('s_release_id'),
			's_user_id' 				=> http_get_var('s_user_id'),
			's_special_id' 			=> http_get_var('s_special_id'),
			's_status_id' 			=> http_get_var('s_status_id'),
			's_business_case' 	=> http_get_var('s_business_case'),
			's_date_given_out' 	=> http_get_var('s_date_given_out'),
			's_date_given_out_condition' 	=> http_get_var('s_date_given_out_condition'),
			's_date_expected_return' 			=> http_get_var('s_date_expected_return'),
			's_date_expected_return_condition' => http_get_var('s_date_expected_return_condition'),
		);
		#		
		$data_vendors 	= app_vendors_data(null,null,null,'vendor_name');	
		$data_tech 			= app_tech_data(null,null,null,'tech_name');		
		$data_types 		= app_device_types_data(null,null,null,'type_name');		
		$data_carriers 	= app_carriers_data(null,null,null,'carrier_name');		
		$data_releases 	= app_releases_data(null,null,null,'release_name');		
		$data_models 		= app_models_data(null,null,null,'modelname');
		$data_inventory = app_special_inventory_data(null,null,null,'special_inventory_name');
		$data_status 		= app_status_data();
		# Create array for vendors / models list
		foreach( $data_models as $_id => $_item ){
			$data_models_list[ $_item['vendor_id'] ][] = array( $_item['model_id'],$_item['modelname'].' '.$_item['release_name'] );
		}			
		
		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();		
		# Load module template
		template_load( 'assets.add' );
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

			html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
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
					'id' => 'vendor_id', 
					'fieldName' => 'Vendor',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'tech_id', 
					'fieldName' => 'Technology',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'type_id', 
					'fieldName' => 'Unit Type',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'carrier_id', 
					'fieldName' => 'Carrier',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'release_id', 
					'fieldName' => 'Release',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'user_id', 
					'fieldName' => 'User',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid user.'
				],
				[
					'id' => 'special_inventory_id', 
					'fieldName' => 'Special Inventory',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'model_id', 
					'fieldName' => 'Model',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
					'mandatory' => true
				],
				[
					'id' => 'status_id',
					'fieldName' => 'Model',
					'rules' => ['/^(0|DEFECTIVE|DISPOSED|IN STORAGE|MISSING|RETURNED TO VENDOR|SIGNED OUT|TRANSFERRED)$/'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
				],
				[
					'id' => 'date_received', 
					'fieldName' => 'Date Recieved',
					'rules' => ['/^\d{4}-\d{2}-\d{2}$/'],
					'errorMessage' => 'Invalid date. Must be of format YYYY-MM-DD',
					'mandatory' => true
				],
				[
					'id' => 'software_release', 
					'fieldName' => 'Software Release',
					'rules' => ['no_script'],
					'errorMessage' => 'Script tags are not allowed.'
				],
				[
					'id' => 'unlocked', 
					'fieldName' => 'Unlocked',
					'rules' => ['/^(on|""|undefined|null)$/'],
					'errorMessage' => 'Invalid selection. Check the box if unlocked or leave it unchecked in not unlocked.'
				],
				[
					'id' => 'comments', 
					'fieldName' => 'Comments',
					'rules' => ['no_script'],
					'errorMessage' => 'Script tags are not allowed'
				],
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'new' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'new' )) ) );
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
			's_release_id' 			=> http_get_var('s_release_id'),
			's_user_id' 				=> http_get_var('s_user_id'),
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
			array('s','assets_list','Pleast add at least one asset #'),
			array('n','model_id','Please select a Model from the list'),
			array('y','date_received','Please type the date of reception of the asset')
		);
		# Push ID if modifying
		if( $this->action==_Q_ACT_MOD ){
			array_push($validate, array( 'n',_Q_VAR_ID,'system_error_no_id' ) );
		}	
		# Validate http post data
		if ( !http_validate_data( $validate ) ){
			$_message = $Session->GetMessage();
			$_success = false;
			$_return = _PAGE_FORM;
		}
		#
		if( $_success ){
			#Check if any duplicate exists
			if( $_message = $this->CheckExists( $this->action ) ){								
				$_success = false;
				$_return = _PAGE_FORM;
			}
		}		
		#
		if( $_success ){
			#		
			$_data_model = app_models_data( http_get_var('model_id') );
			#Create keywords
			$_keywords = array(
				(string)$_data_model['modelname'],
				(string)$_data_model['codename'],
				(string)$_data_model['commercial_name'],
				(string)$_data_model['vendor_name'],
				(string)$_data_model['type_name'],
				(string)$_data_model['tech_name'],
				(string)$_data_model['carrier_name'],
				(string)$_data_model['release_name'],
				(string)$_data_model['comments'],
				(string)$_data_model['status_id']
			);
			# Convert assets to array
			$_assets_list = array_filter( explode( '|',http_get_var('assets_list') ) );
			$_assets_list = array_unique($_assets_list);
			if( is_array($_assets_list) ){
				foreach( $_assets_list as $_key => $_asset ){
					$_new_keywords = array_merge( array_filter( array_unique( $_keywords ) ),array( $_asset ) );										
					if( $this->action==_Q_ACT_SAVE ){
						$_insert_data[] = array(
							'asset_number' 					=> (string)$_asset,
							'unlocked' 							=> (int)( http_get_var('unlocked')=='on'?1:0 ),
							'special_inventory_id' 	=> (int)http_get_var('special_inventory_id'),
							'model_id' 							=> (string)$_data_model['model_id'],						
							'comments' 							=> (string)http_get_var('comments'),
							'software_release' 			=> (string)http_get_var('software_release'),
							'additional_info' 			=> (string)http_get_var('additional_info'),
							'keywords' 							=> (string)db_create_keywords( $_new_keywords ),
							'date_received' 				=> (string)http_get_var('date_received'),
							'status_name' 					=> 'IN STORAGE',
							'date_last_given_out' 	=> null,
							'date_expected_return' 	=> null,
							'date_last_updated' 		=> null,
							'date_last_received' 		=> null
						);
					}elseif( $this->action==_Q_ACT_MOD ){
						$_data = ($_success)?app_assets_data( (int)http_get_var(_Q_VAR_ID) ):false;
						$_update_data = array(
							'asset_number' 					=> (string)$_asset,
							'unlocked' 							=> (int)( http_get_var('unlocked')=='on'?1:0 ),
							'special_inventory_id' 	=> (int)http_get_var('special_inventory_id'),
							'model_id' 							=> (string)$_data_model['model_id'],						
							'comments' 							=> (string)http_get_var('comments'),
							'software_release' 			=> (string)http_get_var('software_release'),
							'additional_info' 			=> (string)http_get_var('additional_info'),
							'keywords' 							=> (string)db_create_keywords( $_new_keywords ),
							'date_received' 				=> (string)http_get_var('date_received'),
							'status_name' 					=> (string)http_get_var('status_name')
						);
						
						$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "assets", $_update_data);

						// Adding the WHERE clause
						$build_update_result['query'] .= " WHERE asset_id = ?";
						$build_update_result['queryParams'][] = (int)$_data['asset_id'];
						$build_update_result['queryParamsType'] .= "i";

						$DB_SECURE->query(
							$build_update_result['query'],
							$build_update_result['queryParams'],
							$build_update_result['queryParamsType']
						);

						$_message = string_get_word( 'assets_message_modified' );			
					}
				}
				if( $this->action==_Q_ACT_SAVE ){
					$build_insert_result = $DB_old->sql_build_array_secure("MULTI_INSERT", "assets", $_insert_data);
					
					$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
					);
					
					$_message = string_get_word( 'assets_message_added' );
				}
			}
			
			# Rebuild tables
			sql_rebuild_tables( array( 'assets' ) );
		}
		#Audit
		$_audit = array(
			(string)$_data_model['modelname'],
			(string)( str_replace('|',' ',http_get_var('assets_list') ) )
		);
		system_set_audit( string_get_word( 'New asset(s) have been added' ), $_audit );
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Form();
			else
				html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	 * Delete
	 * @return bool
	 */
	private function Delete(){
		global $DB_SECURE,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_GET['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}

		// Validation to check if asset ID is a number
		$assetID = $_GET["id"];

		if(!preg_match('/^\d+$/', $assetID)) {
			http_response_code(400);
			echo json_encode([
				'status' => 'error',
				'message' => 'Invalid User ID.'
			]);
			exit;
		}

		$_success = true;
		$_message = string_get_word( 'system_error_could_not_delete' );
		$_http_qry_str = array( _Q_VAR_PAGE=>0,_Q_VAR_ORDER=>(string)http_get_var(_Q_VAR_ORDER) );

		#Get record
		$_data = ($_success)?app_assets_data( (int)http_get_var(_Q_VAR_ID) ):false;		
		#Here we can have a private class for checking external / related tables
		/*if( !$this->CheckRelated( $_data ) ){
			$_success=false;
			$_message = $Session->GetMessage();
		}*/
		#Proceed to delete record
		if( $_success ){
			#Delete main table
			$sql_query = "
				UPDATE assets 
				SET deleted = ? 
				WHERE asset_id = ?";

			$sqlParams = [
				1,
				(int)$_data['asset_id']
			];
			$sqlParamsType = "ii";

			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			$_message = sprintf( string_get_word( 'Asset <em>%s</em> has been deleted from the database.' ),$_data['asset_number'] );
			#Rebuild tables
			sql_rebuild_tables( array( 'assets' ) );
		}
		#Audit
		$_audit = array(
			(string)$_data['modelname'],
			(string)$_data['codename'],
			(string)$_data['commercial_name'],
			(string)$_data['asset_number']
		);
		system_set_audit( string_get_word( 'Asset has been deleted' ), $_audit );
		#
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return false;
		}
		exit();
	}
	/**
	 * Do batch actions like delete, edit, etc
	 * @return bool
	 */
	private function Batch(){
		global $DB_SECURE,$Session,$vars;
		#		
		$_success = true;
		$_message = string_get_word( 'system_error_could_not_batch' );
		$_http_qry_str = array( _Q_VAR_PAGE=>0,_Q_VAR_ORDER=>(string)http_get_var(_Q_VAR_ORDER) );
		$_tasks = array('delete');
		$_array_selected = array();
		$_total_deleted = 0;
		# Check if task exists
		if( !in_array( http_get_var(_Q_VAR_TASK),$_tasks ) ){
			trigger_error(string_get_word( 'system_error_batch_action_not_found' ), E_USER_ERROR);
			$_message = string_get_word( 'system_error_batch_action_not_found' );
			$_success = false;
		}
		#Validate HTTP post data
		if ( !http_validate_data( array(
			array('a','sel-all','system_error_none_selected')
		) ) ){
			$_message = $Session->GetMessage();
			$_success = false;
		}
		# Choose case depeding on task
		if( $_success ){
			#Selected items			
			$_array_selected = array_values( http_get_var('sel-all') );
			#
			switch( http_get_var(_Q_VAR_TASK) ){
				case('delete'):#Proceed to delete record
					#for each user id
					foreach( $_array_selected as $_id ){
						#Delete main table
						$query = "UPDATE assets SET deleted = ? WHERE asset_id = ?";
						$queryParams = [1, (int)$_id];
						$queryParamsType = 'ii';

						$DB_SECURE->query( $query, $queryParams, $queryParamsType );
						#Sum total rows deleted
						$_total_deleted++;
					}
					#Rebuild tables
					sql_rebuild_tables( array( 'assets' ) );
					#
					$_message = sprintf( string_get_word( 'A total of %s assets have been deleted' ),$_total_deleted );
				break;
			}
		}
		#Audit
		$_audit = array(
			(int)$_total_deleted,
			(string)implode(':',$_array_selected)
		);
		system_set_audit( string_get_word( 'Assets have been deleted via batch' ),$_audit );
		#
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return false;
		}
		exit();
	}
	/**
	 * Search if an user exists on the database, the condition is diferent if we need to save a new user or modify one
	 * @return bool false if user exists or any other validation
	 * @param string Action [save|modify]
	 */
	protected function CheckExists( $_action ){
		global $DB_SECURE;
		$_return_message = false;
		if( empty( $_action ) && $_action!=_Q_ACT_SAVE && $_action!=_Q_ACT_MOD ){
			trigger_error("There is no action defined, please contact the System Administrator", E_USER_ERROR);
		}	
		#
		$_assets_list = array_filter( explode( '|',http_get_var('assets_list') ) );
		#
		if( is_array($_assets_list) ){
			foreach( $_assets_list as $_asset ){
				$_sql_query = "
					SELECT asset_id, asset_number
					FROM assets
					WHERE asset_number = ?";

				$sqlParams = [
					(string)$_asset
				];
				$sqlParamsType = "s";

				$result = $DB_SECURE->query($_sql_query, $sqlParams, $sqlParamsType);
				$_row = $result->findOne();
				if( $_action==_Q_ACT_SAVE ){
					if( strtolower( trim( $_row['asset_number'] ) ) == strtolower( $_asset ) && !empty( $_row['asset_number'] ) ){
						$_return_message[] = $_asset;
					}
				}elseif( $_action==_Q_ACT_MOD ){
					if( strtolower( trim( $_row['asset_number'] ) )==strtolower( $_asset ) && (int)http_get_var(_Q_VAR_ID)!=$_row['asset_id'] && !empty( $_row['asset_number'] ) ){
						$_return_message[] = $_asset;
					}
				}							
			}
			if( $_return_message ){
				$_message = app_html_extra_message( array( sprintf(string_get_word( '%s'),implode(' , ',$_return_message) ) ) );
				return string_get_word('One or more assets exists with the entered data '.$_message);
			}
		}
		return false;
	}
	/**
	 * Sign Out Page
	 * @return bool
	 */
	private function SignOut(){
		global $DB_SECURE,$DB_old,$Session,$hiddens,$message,$preferences;
		global $data_asset,$data_assets,$data_users;

		$whereCaluse = [
			"query" => "",
			"queryParams" => [],
			"queryParamsType" => ""
		];

		#Fields default values
		http_set_vars( $data_asset,
			array(
				'date_given_out'				=> (string)$_db_source['date_given_out'],
				'date_expected_return'	=> (string)$_db_source['date_expected_return'],
				'assets_list'						=> (string)$_db_source['assets_list'],
			)
		);
		#
		$data_asset['date_given_out'] = empty( $data_asset['date_given_out'] )?date('Y-m-d'):$data_asset['date_given_out'];		
		$_future_date = date( 'Y-m-d',strtotime(date("Y-m-d", strtotime($data_asset['date_given_out'])) . " +6 month") );		
		$data_asset['date_expected_return'] = empty( $data_asset['date_expected_return'] )?$_future_date:$data_asset['date_expected_return'];
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'assets',
			_Q_VAR_ACTION		=> 'signout-save',
			_Q_VAR_PAGE			=> (int)http_get_var(_Q_VAR_PAGE),			
			_Q_VAR_ID 				=> (int)http_get_var(_Q_VAR_ID),
			_Q_VAR_ORDER			=> (string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX	=> (string)urlencode(http_get_var(_Q_VAR_SEARCHBOX)),
			'assets_list'			=> '',
			'task_search'				=> (string)http_get_var('task_search'),
			's_vendor_id' 			=> http_get_var('s_vendor_id'),
			's_tech_id' 				=> http_get_var('s_tech_id'),
			's_type_id' 				=> http_get_var('s_type_id'),
			's_carrier_id' 			=> http_get_var('s_carrier_id'),
			's_model_id' 				=> http_get_var('s_model_id'),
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
			$_sql_where 	= $DB_old->sql_in_set( 'asset_id',$_assets_list );

			$setInSecure = $DB_old->sql_in_set_secure('asset_id',$_assets_list);
			$whereCaluse['query'] .= $setInSecure['query'];
			$whereCaluse['queryParams'] = array_merge($whereCaluse['queryParams'],$setInSecure['queryParams']);
			$whereCaluse['queryParamsType'] .= $setInSecure['queryParamsType'];
			
			$whereCaluse['query'] .= " AND status_name=?";
			$whereCaluse['queryParams'][] = 'IN STORAGE';
			$whereCaluse['queryParamsType'] .= 's';

			$_sql_where  .= " AND status_name='IN STORAGE'";
			
			$data_assets 	= app_assets_data(null,$whereCaluse,null,'modelname');
		}else{
			$_sql_where  = " status_name='IN STORAGE'";
			$whereCaluse['query'] .= " AND status_name=?";
			$whereCaluse['queryParams'][] = 'IN STORAGE';
			$whereCaluse['queryParamsType'] .= 's';

			$data_assets= null;
		}
		
		#
		$data_users 	= app_users_data(null,['query' => "enabled=?", "queryParams" => [1], "queryParamsType" => "i"],null,'fullname');
		
		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();		
		# Load module template
		template_load( 'assets.signout' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Save Sign Out Information
	 * @return bool
	 */
	private function SignOutSave(){
		global $DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('assets',array_merge( array( 'do'=>'sign-out' ) ) ));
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
					'errorMessage' => 'Invalid selection. Please select from the available options.'
				],
				[
					'id' => 'user_id',
					'fieldName' => 'Employee',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'date_given_out', 
					'fieldName' => 'Given out date',
					'rules' => ['/^\d{4}-\d{2}-\d{2}$/'],
					'errorMessage' => 'Invalid date. Must be of format YYYY-MM-DD'
				],
				[
					'id' => 'date_expected_return', 
					'fieldName' => 'Expected return date',
					'rules' => ['/^\d{4}-\d{2}-\d{2}$/'],
					'errorMessage' => 'Invalid date. Must be of format YYYY-MM-DD'
				],
				[
					'id' => 'business_case', 
					'fieldName' => 'Business Case',
					'rules' => ['no_script'],
					'errorMessage' => 'Script tags are not allowed'
				],
				[
					'id' => 'comments', 
					'fieldName' => 'Comments',
					'rules' => ['no_script'],
					'errorMessage' => 'Script tags are not allowed'
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('index',array_merge( array( 'do'=> 'main' )) ) );
			}
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode([
				'status' => 'error',
				'message' => 'Internal server error'
			]);
			exit;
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
			_Q_VAR_SEARCHBOX=>(string)http_get_var(_Q_VAR_SEARCHBOX),
			'task_search'				=> (string)http_get_var('task_search'),
			's_vendor_id' 			=> http_get_var('s_vendor_id'),
			's_tech_id' 				=> http_get_var('s_tech_id'),
			's_type_id' 				=> http_get_var('s_type_id'),
			's_carrier_id' 			=> http_get_var('s_carrier_id'),
			's_model_id' 				=> http_get_var('s_model_id'),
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
			array('n','user_id','Please select an employee from the list'),
			array('y','date_given_out','Please type the given out date'),
			array('y','date_expected_return','Please type the expected return date')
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
				$_sql_where 	= $DB_old->sql_in_set('asset_number',$_assets_list);
				
				$whereClause 	= $DB_old->sql_in_set_secure('asset_number',$_assets_list);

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
					'date_given_out' 			=> (string)http_get_var('date_given_out'),
					'date_expected_return'=> (string)http_get_var('date_expected_return'),				
					'business_case' 			=> (string)http_get_var('business_case'),
					'comments' 						=> (string) ( http_get_var('comments') !=''?http_get_var('comments'):'Signed Out' ),
					'status_name' 				=> 'SIGNED OUT',
					'transaction'				=> 'Sign Out',
					'date_added' 					=> date('Y-m-d')
				);
				# Information in the main assets table (this one is an update table)
				$_update_data_main[ (int)$_data['asset_id'] ] = array(
					'date_last_given_out' 	=> (string)http_get_var('date_given_out'),
					'date_expected_return' 	=> (string)http_get_var('date_expected_return'),
					'latest_business_case' 	=> (string)http_get_var('business_case'),
					'latest_user_id' 				=> (int)http_get_var('user_id'),
					'date_last_updated'			=> date('Y-m-d H:i:s'),
					'status_name' 					=> 'SIGNED OUT'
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

			$build_insert_result = $DB_old->sql_build_array_secure("MULTI_INSERT", "assets_history_signout", $_insert_data_history);
			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);

			$_message = string_get_word( 'Assets have been signed out.' );			
			# Rebuild tables
			sql_rebuild_tables( array( 'assets','assets_history_signout' ) );
		}
		#Send email 
		$_user = app_users_data( (int)http_get_var('user_id') );
		if( $_success && config_load('mail_enabled') && (bool)$_user['notifications'] ){
			global $return_list;
			
			$_args = array( 'do'=>_Q_ACT_MAIN );
			require_once('functions.mail.php');
			
			#Pre process data to get unique emails and unique list per user
			foreach( $_data_assets as $_id => $_data ){
				$return_list[] = array(
					'asset_number' 	=> $_data['asset_number'],
					'modelname' 	=> $_data['modelname'],
					'vendor_name' 	=> $_data['vendor_name'],
					'fullname' 		=> $_user['fullname'],
					'carrier_name'	=> $_data['carrier_name'],
					'release_name'	=> $_data['release_name'],
					'software_release'	=> $_data['software_release']
				);
			}
			#
			$from = array(
				'mail' => config_load('mail_from'),
				'name' => config_load('site_application_name'),
			);
			#
			$to = array( $_user['email'], config_load('admin_email') );
			$keys = array( 
				'%username%',
				'%assets%'
			);
			$values = array(  
				$_user['fullname'],
				template_load( 'email.assets.list.returns',false,null,true )
			);
			$body = str_replace( $keys,$values,file_load_email_template( 'sign_out_device_manual','en' ) );
			if( config_load('mail_method')=='db' ){
				$sql_ary = array(
					'mail_from'		=> implode(';',$from),
					'mail_to'		=> implode(';',$to),
					'mail_subject'	=> string_get_word( 'Inventory Database: One or more assets have been signed out' ),
					'mail_body'		=> $body,
					'mail_date'		=> time(),
					'mail_sent'		=> 0
				);

				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "mails", $sql_ary);
				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);
				
				//push email via mailer script
				send_db_mails();
			}else{
				
				mail_send( $to,$from,string_get_word( 'Inventory Database: One or more assets have been signed out' ),$body,true );
			}
		}
		#Audit
		$_audit = array(
			(string)http_get_var('date_given_out'),
			(string)http_get_var('date_expected_return'),
			(string)http_get_var('business_case'),
			(string)( str_replace('|',' ',http_get_var('assets_list') ) )
		);
		system_set_audit( string_get_word( 'Asset(s) have been signed out' ), $_audit );
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Form();
			else
				html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	 * Returns Page
	 * @return bool
	 */
	private function Returns(){
		global $DB,$DB_old,$Session,$hiddens,$message,$preferences;
		global $data_asset,$data_assets;
		#Fields default values
		global $vars;
		http_set_vars( $data_asset,
			array(
				'assets_list'	=> (string)$_db_source['assets_list'],
			)
		);
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'assets',
			_Q_VAR_ACTION		=> 'returns-save',
			_Q_VAR_PAGE			=> (int)http_get_var(_Q_VAR_PAGE),			
			_Q_VAR_ID 				=> (int)http_get_var(_Q_VAR_ID),
			_Q_VAR_ORDER			=> (string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX	=> (string)urlencode(http_get_var(_Q_VAR_SEARCHBOX)),
			'assets_list'			=> '',
			'task_search'				=> (string)http_get_var('task_search'),
			's_vendor_id' 			=> http_get_var('s_vendor_id'),
			's_tech_id' 				=> http_get_var('s_tech_id'),
			's_type_id' 				=> http_get_var('s_type_id'),
			's_carrier_id' 			=> http_get_var('s_carrier_id'),
			's_model_id' 				=> http_get_var('s_model_id'),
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
			// $_sql_where  .= " AND status_name='SIGNED OUT'";
			
			$whereClause 	= $DB_old->sql_in_set_secure('asset_id',$_assets_list);

			$whereClause['query'] .= " AND status_name=?";
			$whereClause['queryParams'][] = 'SIGNED OUT';
			$whereClause['queryParamsType'] .= 's';
			
			$data_assets 	= app_assets_data(null,$whereClause,null,'modelname');
		}else{
			// $_sql_where	= " status_name='SIGNED OUT'";
			$data_assets= null;
		}
		
		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();		
		# Load module template
		template_load( 'assets.returns' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Save Returns Information
	 * @return bool
	 */
	private function ReturnsSave(){
		global $DB_SECURE,$DB_old,$Session;
		global $data_assets;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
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
					'fieldName' => 'Assets List',
					'rules' => [$validatePipeDelimitedAlphanumericDash],
					'errorMessage' => 'Invalid Asset#, Only only numeric values allowed'
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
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
			array('s','assets_list','Pleast add at least one asset #')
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
				$_sql_where 	= $DB_old->sql_in_set( 'asset_number',$_assets_list );

				$whereClause 	= $DB_old->sql_in_set_secure('asset_number',$_assets_list);

				$data_assets = app_assets_data(null,$whereClause,null,'modelname');				
			}else{
				$_success = false;
			}
		}
		#
		if( $_success ){
			foreach( $data_assets as $_id => $_data ){
				# First thing to do is insert in the "history" table
				$_insert_data_history[] = array(
					'asset_id' 						=> (int)$_data['asset_id'],
					'comments' 						=> (string)http_get_var('comments'),
					'date_given_out' 			=> NULL,
					'date_expected_return'=> NULL,
					'business_case' 			=> NULL,
					'user_id' 						=> 0,
					'status_name' 				=> 'IN STORAGE',
					'transaction'				=> 'Return',
					'date_added' 					=> date('Y-m-d')					
				);
				# Information in the main assets table (this one is an update table)
				$_update_data_main[ (int)$_data['asset_id'] ] = array(
					'date_last_given_out' 	=> NULL,
					'date_expected_return' 	=> NULL,
					'latest_business_case' 	=> NULL,
					'latest_user_id' 				=> 0,
					'date_last_updated'			=> date('Y-m-d H:i:s'),
					'date_last_received'		=> date('Y-m-d H:i:s'),
					'status_name' 					=> 'IN STORAGE',
					'last_reminder_date'			=> NULL,
				);
			}
			#Update assets table before doing hisroty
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

			$_message = string_get_word( 'Assets have been returned.' );			
			# Rebuild tables
			sql_rebuild_tables( array( 'assets','assets_history_signout' ) );
		}
		#Send email
		if( $_success && config_load('mail_enabled') ){
			global $return_list;
			$_args = array( 'do'=>_Q_ACT_MAIN );
			require_once('functions.mail.php');
			
			#Pre process data to get unique emails and unique list per user
			foreach( $data_assets as $_id => $_data ){
				if( (bool)$_data['notifications'] )
				{
					$_recipients[ $_data['email'] ][] = array(
						'asset_number' 	=> $_data['asset_number'],
						'modelname' 		=> $_data['modelname'],
						'vendor_name' 	=> $_data['vendor_name'],
						'fullname' 			=> $_data['fullname'],
						'carrier_name' 		=> $_data['carrier_name'],
						'release_name' 			=> $_data['release_name'],
						'software_release'		=> $_data['software_release']
					);
				}
			}
			#
			$from = array(
				'mail' => config_load('mail_from'),
				'name' => config_load('site_application_name'),
			);
			#For each recipients send the email
			foreach( $_recipients as $_email => $_data ){
				$return_list = $_recipients[ $_email ];
				$to = array( $_email );
				$keys = array( 
					'%username%',
					'%assets%'
				);
				$values = array(  
					$_data[0]['fullname'],
					template_load( 'email.assets.list.returns',false,null,true )
				);
				$body = str_replace( $keys,$values,file_load_email_template( 'request_returns','en' ) );
				if( config_load('mail_method')=='db' ){
					$sql_ary = array(
						'mail_from'		=> implode(';',$from),
						'mail_to'		=> implode(';',$to),
						'mail_subject'	=> string_get_word( 'Inventory Database: Confirmation of Handset Returned' ),
						'mail_body'		=> $body,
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
					mail_send( $to,$from,string_get_word( 'Inventory Database: Confirmation of Handset Returned' ),$body,true );
				}
			}
		}
		#Audit
		$_audit = array(
			(string)http_get_var('comments'),
			(string)( str_replace('|',' ',http_get_var('assets_list') ) )
		);
		system_set_audit( string_get_word( 'Asset(s) have been returned' ), $_audit );
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Form();
			else
				html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	*
	*/
	private function CheckRelated( $_data ){
		global $DB,$Session;
		
		$_success = true;
		$_message = null;		
		#Check for assets
		$_sql_where = 'm.model_id='.(int)$_data['model_id'];
		$whereClause = [
			"query" => "m.model_id=?",
			"queryParams" => [(int)$_data['model_id']],
			"queryParamsType" => "i"
		];
		$_result = app_assets_data(null,$whereClause);
		if( is_array($_result) ){
			$_success = false;
			$_message = string_get_word('Could not delete <em>'.$_data['modelname'].'</em>.It has a related Asset in the database.');
		}
		if( $_message )
			$Session->AssignMessage( $_message );
		
		return $_success;
	}
	/**
	 * Gets model info based on asset id
	 */
	private function GetModelInfo(){
		global $Session;
		
		// Validation
		try {
			$validateData = $_POST;

			$validationRules = [
				[
					'id' => 'asset_number',
					'fieldName' => 'Assets #',
					'rules' => ['alphanumeric_dash'],
					'errorMessage' => 'Invalid Asset#, Only only alphanumeric and dash allowed'
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$_message = $validationRules[0]['errorMessage'];
				$Session->AssignMessage( $message );
				# Return
				http_json_return( $_success,$_message,$_extra_return );
				exit();
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}

		$_success = false;
		$_message = string_get_word('Asset number does not exists or is not Signed Out');
		# Get asset info
		$_sql_where = "asset_number='".(string)http_get_var('asset_number')."'";	
		$whereClause = [
			"query" => "asset_number=?",
			"queryParams" => [(string)http_get_var('asset_number')],
			"queryParamsType" => "s"
		];	
		#

		$_data_asset = app_assets_data( null,$whereClause );

		$_data_asset = ($_data_asset)? $_data_asset : [];

		$_data_asset = current($_data_asset);
		#
		if( $_data_asset['asset_id'] ){
			$_success = true;
			$_extra_return = array(
				'modelname' 	=> $_data_asset['modelname'],
				'asset_number'=> $_data_asset['asset_number'],
				'status_name' => $_data_asset['status_name'],
				'vendor_name' => $_data_asset['vendor_name'],
				'release_name'=> $_data_asset['release_name'],
				'carrier_name'=> $_data_asset['carrier_name'],
				'special' 		=> ( $_data_asset['special_inventory_id']>0 )?true:false
			);	
			$_message = string_get_word('Asset found');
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
	 * Import Data
	 */
	private function ImportAssets() {
		global $DB_SECURE, $DB_old, $Session;
		set_time_limit(0);
	
		$sql = "
			SELECT e.*, a.*
			FROM employees e
			JOIN assets_copy a USING (employeeid)
			WHERE LOWER(STATUS) = 'signed out'
			GROUP BY firstname, lastname
			ORDER BY e.employeeid";
	
		$result = $DB_SECURE->query($sql);
		$rows = $result->findAll();
		
		$_total = 0;
		foreach($rows as $_row) {
			// Get the user
			$sql_user = "
				SELECT user_id
				FROM users
				WHERE firstname = ? 
				AND lastname = ?
				LIMIT 1";
	
			$sqlParams = [
				$_row['firstName'],
				$_row['lastName']
			];
			$sqlParamsType = "ss";
	
			$result_user = $DB_SECURE->query($sql_user, $sqlParams, $sqlParamsType);
			$_user = $result_user->findOne();
	
			// User exists? go ahead
			if ((int)$_user['user_id'] > 0) {
				// Search all signed out assets
				$sql_assets = "
					SELECT *
					FROM assets_copy
					WHERE employeeID = ?
					AND status = 'signed out'";
	
				$sqlParams = [
					$_row['employeeID']
				];
				$sqlParamsType = "s";
	
				$result_assets = $DB_SECURE->query($sql_assets, $sqlParams, $sqlParamsType);
				$assets_rows = $result_assets->findAll();
	
				foreach($assets_rows as $_row_asssets) {
					$_update_data_users[$_user['user_id']][] = array(
						'date_expected_return' => $_row_asssets['expectedReturn'],
						'date_last_given_out' => $_row_asssets['dateGivenOut'],
						'latest_business_case' => $_row_asssets['project'],
						'latest_user_id' => (int)$_user['user_id']
					);
	
					$_update_data[$_row_asssets['asset_id']] = array(
						'date_expected_return' => $_row_asssets['expectedReturn'],
						'date_last_given_out' => $_row_asssets['dateGivenOut'],
						'latest_business_case' => $_row_asssets['project'],
						'latest_user_id' => (int)$_user['user_id']
					);
					$_total++;
				}
			}
		}
	
		// Update assets table before doing history
		foreach($_update_data as $_id => $_sql_ary) {
			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "assets", $_sql_ary);
	
			// Adding the WHERE clause
			$build_update_result['query'] .= " WHERE asset_number = ?";
			$build_update_result['queryParams'][] = $_id;
			$build_update_result['queryParamsType'] .= "s";
	
			echo $build_update_result['query'] . ";\n";
			echo '<br />';
		}
	
		exit();
		debug_screen($_total . ' assets have been updated!');
		exit();
	
		// Clean initial database
		$DB_SECURE->query("TRUNCATE TABLE requests");
		$DB_SECURE->query("TRUNCATE TABLE assets_history_signout");
		$DB_SECURE->query("TRUNCATE TABLE audit");
		
		// We do models
		$DB_SECURE->query("TRUNCATE TABLE models");
		
		$sql = "SELECT * FROM model_copy";
		$result = $DB_SECURE->query($sql);
		$model_rows = $result->findAll();
	
		foreach($model_rows as $_row) {
			$_types = array(
				'data device' => 2,
				'pcs' => 1,
				'pda' => 1,
				'accessory' => 6,
				'aircard' => 2,
				'udm' => 2,
				'iden' => 1,
				'handset' => 1,
				'lab equipment' => 8,
				'rim' => 1,
				'laptop' => 4,
				'module' => 3,
				'tablet' => 5
			);
	
			$_row['Release'] = ((int)$_row['Release'] < 1) ? 2 : (int)$_row['Release'];
	
			$_insert_data = array(
				'model_id' => (int)$_row['modelID'],
				'vendor_id' => (int)$_row['vendorID'],
				'model_number' => (string)$_row['modelName'],
				'type_id' => (int)$_types[strtolower($_row['unitType'])],
				'codename' => (string)$_row['codeName'],
				'commercial_name' => NULL,
				'tech_id' => (int)$_row['TechType'],
				'carrier_id' => (string)$_row['Carrier'],
				'release_id' => (string)$_row['Release'],
				'date_added' => NULL,
				'keywords' => NULL,
				'comments' => 'Imported by Script'
			);
	
			$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "models", $_insert_data);
			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);
		}
	
		// We do assets
		$DB_SECURE->query("TRUNCATE TABLE assets");
		
		$sql = "SELECT * FROM assets_copy";
		$result = $DB_SECURE->query($sql);
		$assets_rows = $result->findAll();
	
		foreach($assets_rows as $_row) {
			$_data_model = app_models_data($_row['modelID']);
			
			$_keywords = array(
				(string)$_data_model['modelname'],
				(string)$_data_model['codename'],
				(string)$_data_model['commercial_name'],
				(string)$_data_model['vendor_name'],
				(string)$_data_model['type_name'],
				(string)$_data_model['tech_name'],
				(string)$_data_model['carrier_name'],
				(string)$_data_model['release_name'],
				(string)$_row['asset_id']
			);
	
			$_row['dateGivenOut'] = (strtolower($_row['status']) != 'signed out') ? NULL : $_row['dateGivenOut'];
			$_row['expectedReturn'] = (strtolower($_row['status']) != 'signed out') ? NULL : $_row['expectedReturn'];
			$_row['project'] = (strtolower($_row['status']) != 'signed out') ? NULL : $_row['project'];
			$_row['employeeID'] = (strtolower($_row['status']) != 'signed out') ? NULL : $_row['employeeID'];
	
			$_insert_data = array(
				'asset_number' => (string)$_row['asset_id'],
				'unlocked' => (int)$_row['unlocked'],
				'special_inventory_id' => 0,
				'model_id' => (int)$_row['modelID'],
				'comments' => (string)$_row['comments'],
				'software_release' => (string)$_row['sw_release'],
				'additional_info' => NULL,
				'date_received' => (string)$_row['dateReceived'],
				'status_name' => (string)strtoupper($_row['status']),
				'date_last_given_out' => (string)$_row['dateGivenOut'],
				'date_expected_return' => (string)$_row['expectedReturn'],
				'date_last_updated' => (string)$_row['lastUpdated'],
				'date_last_received' => (string)$_row['dateReceived'],
				'latest_business_case' => (string)$_row['project'],
				'latest_user_id' => (string)$_row['employeeID'],
				'keywords' => (string)db_create_keywords($_keywords)
			);
	
			$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "assets", $_insert_data);
			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);
		}
	
		// Let's make the users now!!
		$DB_SECURE->query("DELETE FROM users WHERE user_id > 1");
		$DB_SECURE->query("ALTER TABLE users AUTO_INCREMENT = 2");
		
		$sql = "SELECT * FROM employees";
		$result = $DB_SECURE->query($sql);
		$employees_rows = $result->findAll();
	
		foreach($employees_rows as $_row) {
			$_insert_data = array(
				'group_id' => 2,
				'firstname' => (string)$_row['firstName'],
				'lastname' => (string)$_row['lastName'],
				'enabled' => 1,
				'email' => (string)$_row['email'],
				'last_activity' => 0,
				'last_real_activity' => 0,
				'preferences' => '',
				'admin_access' => 0,
				'comments' => (string)$_row['departmentName'] . '|' . $_row['title'] . '|' . $_row['groupname']
			);
	
			$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "users", $_insert_data);
			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);
	
			$_old_user[$_row['employeeID']] = $DB_SECURE->getLastInsertId();
		}
	
		foreach($_old_user as $_old_id => $_new_id) {
			$sql = "UPDATE assets SET latest_user_id = ? WHERE latest_user_id = ?";
			$sqlParams = [
				(int)$_new_id,
				$_old_id
			];
			$sqlParamsType = "is";
	
			$DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
		}
	
		debug_screen('Process Finished');
		exit();
	}
	/*
	*
	*/
	private function SearchDropdowns(){
		global $DB,$Session;
		$_success = false;
		$_message = string_get_word('');
		#array( 'data type','comparison','form_field_name','database_field_name' )		
		# comparison = l=like; e=equals to
		$_search_fields = array(
			array('N','e','s_vendor_id','m.vendor_id'),
			array('N','e','s_tech_id','m.tech_id'),
			array('N','e','s_type_id','m.type_id'),
			array('N','e','s_carrier_id','m.carrier_id'),
			array('N','e','s_model_id','m.model_id'),
			array('N','e','s_release_id','m.release_id')
		);
		#
		$whereClause = [
			"query" => "",
			"queryParams" => [],
			"queryParamsType" => ""
		];
		$_search_query_array = [];

		foreach( $_search_fields as  $_all_fileds => $_object ){
			$_database_field_type = $_object[0];
			$_form_field_name = $_object[2];
			$_database_field_name = $_object[3];
			#
			if( http_get_var( $_form_field_name ) != '' ){
				$_include = false;
				switch( $_database_field_type ){
					case('N'):
						if( (int)http_get_var( $_form_field_name )>0 )
							$_include = true;
					break;
					case('S'):							
						if( http_get_var( $_form_field_name )!='0' ){
							$_include = true;
						}
					break;
				}
				#just include the field if we have something to search for here
				if( $_include ){
					$_conditions[ $_database_field_name ] = http_get_var( $_form_field_name );		
					$_search_query .= $_database_field_name."='".http_get_var( $_form_field_name )."' AND ";
					$_search_query_array[] = $_database_field_name."=?";
					$whereClause['queryParams'][] = http_get_var( $_form_field_name );
					$whereClause['queryParamsType'] .= 's';
				}
			}
		}
		$whereClause['query'] = implode(' AND ',$_search_query_array);
		// $_search_query = preg_replace("/ AND $/","",$_search_query);
		$_data_models = app_models_data(null,$whereClause,null,'modelname',-1);
		
		//$_data_models['total'] = count($_data_models);
		foreach( $_data_models as $_id => $_data ){
			$_return_data[ $_id ] = $_data['modelname'].' - '.$_data['release_name'].' - '.$_data['carrier_name'];
		}
		#
		if( $_return_data ){
			$_success = true;
			$_extra_return = array(
				'models' 	=> json_encode( $_return_data )
			);			
		}
		# Return
		http_json_return( $_success,$_message,$_extra_return );
		exit();
	}
	/**
	 * Edit multiple
	 * @return bool
	 */
	private function Edit(){
		global $DB,$DB_old,$Session,$hiddens,$message,$preferences;
		global $data_asset,$data_assets,$data_models,$data_vendors,$data_models_list,$data_inventory,$data_status;		
		#Fields default values
		http_set_vars( $data_asset,
			array(
				'vendor_id'							=> (string)$_db_source['vendor_id'],
				'model_id'							=> (string)$_db_source['model_id'],
				'status_id'							=> (string)$_db_source['status_id'],
				'date_received'					=> (string)$_db_source['date_received'],
				'software_release'			=> (string)$_db_source['software_release'],
				'special_inventory_id'	=> (string)$_db_source['special_inventory_id'],
				'comments'							=> (string)$_db_source['comments'],
				'assets_list'						=> (string)$_db_source['assets_list'],
				'unlocked'							=> (string)$_db_source['unlocked']
			)
		);
		#
		$data_asset['date_received'] = empty( $data_asset['date_received'] )?'':$data_asset['date_received'];
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'assets',
			_Q_VAR_ACTION		=> 'edit-batch-save',
			_Q_VAR_PAGE			=> (int)http_get_var(_Q_VAR_PAGE),			
			_Q_VAR_ID 				=> (int)http_get_var(_Q_VAR_ID),
			_Q_VAR_ORDER			=> (string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX	=> (string)urlencode(http_get_var(_Q_VAR_SEARCHBOX)),
			'assets_list'			=> '',
			'comments_null'		=> '',
			'date_received_null'				=> '',
			'software_release_null'			=> '',
			'special_inventory_id_null'	=> '',
			'task_search'				=> (string)http_get_var('task_search'),
			's_vendor_id' 			=> http_get_var('s_vendor_id'),
			's_tech_id' 				=> http_get_var('s_tech_id'),
			's_type_id' 				=> http_get_var('s_type_id'),
			's_carrier_id' 			=> http_get_var('s_carrier_id'),
			's_model_id' 				=> http_get_var('s_model_id'),
			's_release_id' 			=> http_get_var('s_release_id'),
			's_special_id' 			=> http_get_var('s_special_id'),
			's_user_id' 				=> http_get_var('s_user_id'),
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

			$whereClause 	= $DB_old->sql_in_set_secure('asset_id',$_assets_list);
			
			$data_assets 	= app_assets_data(null,$whereClause,null,'modelname');
		}else{
			$_sql_where  = "";
			$data_assets= null;
		}
		#		
		$data_vendors 	= app_vendors_data(null,null,null,'vendor_name');		
		$data_models 		= app_models_data(null,null,null,'modelname');
		$data_inventory = app_special_inventory_data(null,null,null,'special_inventory_name');
		$data_status 		= app_status_data();
		# Create array for vendors / models list
		foreach( $data_models as $_id => $_item ){
			$data_models_list[ $_item['vendor_id'] ][] = array( $_item['model_id'],$_item['modelname'].' - '.$_item['release_name'].' - '.$_item['carrier_name'] );
		}	
		
		# Set message
		$message = $Session->GetMessage();		
		# Load module template
		template_load( 'assets.edit' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Save Edit batch information
	 * @return bool
	 */
	private function EditSave(){
		global $DB_SECURE,$DB_old,$Session;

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
					'id' => 'vendor_id', 
					'fieldName' => 'Vendor',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'tech_id', 
					'fieldName' => 'Technology',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'type_id', 
					'fieldName' => 'Unit Type',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'carrier_id', 
					'fieldName' => 'Carrier',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'release_id', 
					'fieldName' => 'Release',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'user_id', 
					'fieldName' => 'User',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid user.'
				],
				[
					'id' => 'special_inventory_id', 
					'fieldName' => 'Special Inventory',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'model_id', 
					'fieldName' => 'Model',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'status_id',
					'fieldName' => 'Model',
					'rules' => ['/^(0|DEFECTIVE|DISPOSED|IN STORAGE|MISSING|RETURNED TO VENDOR|SIGNED OUT|TRANSFERRED)$/'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
				],
				[
					'id' => 'date_received', 
					'fieldName' => 'Date Recieved',
					'rules' => ['/^\d{4}-\d{2}-\d{2}$/'],
					'errorMessage' => 'Invalid date. Must be of format YYYY-MM-DD'
				],
				[
					'id' => 'software_release', 
					'fieldName' => 'Software Release',
					'rules' => ['no_script'],
					'errorMessage' => 'Script tags are not allowed.'
				],
				[
					'id' => 'unlocked', 
					'fieldName' => 'Unlocked',
					'rules' => ['/^(true|false)$/'],
					'errorMessage' => 'Invalid selection. Check the box if unlocked or leave it unchecked in not unlocked.'
				],
				[
					'id' => 'comments', 
					'fieldName' => 'Comments',
					'rules' => ['no_script'],
					'errorMessage' => 'Script tags are not allowed'
				],
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('assets') );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'new', 'id' => $_POST['id'] )) ) );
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
			array('s','assets_list','Please add at least one asset #')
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
				$whereClause 	= $DB_old->sql_in_set_secure('asset_number',$_assets_list);
				$_data_assets = app_assets_data(null,$whereClause,null,'modelname');				
			}else{
				$_success = false;
			}
		}
		#
		if( $_success ){
			$_update_data_main = array();
			foreach( $_data_assets as $_id => $_data ){
				$_save = false;
				$_update_data_main[ (int)$_data['asset_id'] ] = array( );				
				/* Comments */
				if( (string)$_POST['comments_null' ] === 'true' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['comments'] = NULL;
					$_save = true;
				}elseif( http_get_var( 'comments' ) != '' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['comments'] = (string)http_get_var('comments');
					$_save = true;
				}else{
				
				}
				
				if( (string)$_POST['date_received_null'] === 'true' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['date_received'] = NULL;
					$_save = true;
				}elseif( http_get_var( 'date_received' ) != '' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['date_received'] = (string)http_get_var('date_received');
					$_save = true;
				}else{
				
				}
				/* software_release_null */
				if( (string)$_POST['software_release_null' ] === 'true' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['software_release'] = NULL;
					$_save = true;
				}elseif( http_get_var( 'software_release' ) != '' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['software_release'] = (string)http_get_var('software_release');
					$_save = true;
				}else{
				
				}
				/* special_inventory_id_null */
				if( (string)$_POST['special_inventory_id_null' ] === 'true' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['special_inventory_id'] = NULL;
					$_save = true;
				}elseif( (int)http_get_var( 'special_inventory_id' ) > 0 ){
					$_update_data_main[ (int)$_data['asset_id'] ]['special_inventory_id'] = (int)http_get_var('special_inventory_id');
					$_save = true;
				}else{
				
				}
				/* status_id */
				if( (string)http_get_var('status_id') != '' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['status_name'] = (string)http_get_var('status_id');
					$_save = true;
				}else{
				
				}
				/* model_id */
				if( (int)http_get_var( 'model_id' ) > 0 ){
					$_update_data_main[ (int)$_data['asset_id'] ]['model_id'] = (int)http_get_var('model_id');
					$_save = true;
				}else{
				
				}
				/* locked / unlocked */
				if( http_get_var('unlocked') != '' ){
					$_update_data_main[ (int)$_data['asset_id'] ]['unlocked'] = (string)http_get_var('unlocked')=='false'?1:0;
					$_save = true;
				}
				if( !$_save ) unset($_update_data_main[ (int)$_data['asset_id'] ]);				
			}

			#Update assets table before doing hisroty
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
			$_message = string_get_word( 'Assets have been updated.' );
			# Rebuild tables
			sql_rebuild_tables( array( 'assets' ) );
		}
		#Audit
		$_audit = array(			
			(string)( str_replace('|',' ',http_get_var('assets_list') ) )
		);
		system_set_audit( string_get_word( 'Asset(s) have been updated' ), $_audit );
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Form();
			else
				html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	 * Ownership
	 * @return bool
	 */
	private function Ownership(){
		global $DB_old,$Session,$hiddens,$message,$preferences;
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
			_Q_VAR_MODULE		=> 'assets',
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
			$whereClause 	= $DB_old->sql_in_set_secure('asset_id',$_assets_list);			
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
		template_load( 'assets.ownership' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Save Sign Out Information
	 * @return bool
	 */
	private function OwnershipSave(){
		global $DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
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
					'fieldName' => 'Employee',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid user.',
					'mandatory' => true
				],
				[
					'id' => 'date_given_out', 
					'fieldName' => 'Given Out',
					'rules' => ['/^\d{4}-\d{2}-\d{2}$/'],
					'errorMessage' => 'Invalid date. Must be of format YYYY-MM-DD',
				],
				[
					'id' => 'date_expected_return', 
					'fieldName' => 'Expected Return',
					'rules' => ['/^\d{4}-\d{2}-\d{2}$/'],
					'errorMessage' => 'Invalid date. Must be of format YYYY-MM-DD',
				],
				[
					'id' => 'business_case', 
					'fieldName' => 'Business Case',
					'rules' => ['no_script'],
					'errorMessage' => 'Script tags are not allowed'
				],
				[
					'id' => 'comments', 
					'fieldName' => 'Comments',
					'rules' => ['no_script'],
					'errorMessage' => 'Script tags are not allowed'
				],
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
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
				$whereClause 	= $DB_old->sql_in_set_secure('asset_number',$_assets_list);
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
					'date_given_out' 			=> (string)$_data['date_last_given_out'] == ""? NULL : (string)$_data['date_last_given_out'],
					'date_expected_return'=> (string)$_data['date_expected_return'] == ""? NULL : (string)$_data['date_expected_return'],
					'business_case' 			=> (string)$_data['latest_business_case'],
					'comments' 						=> (string)'Changed Ownership :: Previous Owner: '.$_data['fullname'].". ".(string)http_get_var('comments'),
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
					$_update_data_main[ (int)$_data['asset_id'] ]['comments'] = $_data['comments'];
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
			//$DB->sql_transaction('commit');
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
			$from = array(
				'mail' => config_load('mail_from'),
				'name' => config_load('site_application_name'),
			);	
			#
			foreach( $_recipients_old as $_email => $_assets ){
				$assets_list = $_assets;
				$values = array(
					(string)$_assets[0]['firstname'],
					(string)$_data_user['fullname'],
					(string)str_replace('admin/','',http_get_link('inventory',$_args) ),
					(string)config_load( 'site_application_name' ),
					template_load( 'assets.ownership.list',false,null,true )
				);
				$_body = str_replace( $keys,$values,file_load_email_template( 'assets_ownership_previous','en' ) );	
				if( config_load('mail_method')=='db' ){
					$sql_ary = array(
						'mail_from'		=> implode(';',$from),
						'mail_to'		=> $_email,
						'mail_subject'	=> string_get_word( 'Inventory Database: Change of Ownership' ),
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
					mail_send( $_email,null,string_get_word( 'Inventory Database: Change of Ownership' ),$_body,true );	
				}					
				$_previous_owners[] = $_assets[0]['fullname'];
			}
			#Then we send to new owner
			$_args = array( 'do'=>_Q_ACT_MAIN,'redirect_module'=>'inventory' );
			$assets_list = $_data_assets;
			$keys = array( 
				'%fullname%',
				'%previous_owners%',
				'%site%',
				'%site_name%',
				'%assets_list%'
			);
			$values = array(
				(string)$_data_user['firstname'],
				(string)(isset($_previous_owners)?implode(',',$_previous_owners):''),
				(string)str_replace('admin/','',http_get_link(_MODULE_LOGIN,$_args) ),
				(string)config_load( 'site_application_name' ),
				template_load( 'assets.ownership.list',false,null,true )
			);
			$_body = str_replace( $keys,$values,file_load_email_template( 'assets_ownership_new','en' ) );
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
				html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	 * Transfer
	 * @return bool
	 */
	private function Transfer(){
		global $DB_SECURE,$DB_old,$Session,$hiddens,$message,$preferences;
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
			_Q_VAR_MODULE		=> 'assets',
			_Q_VAR_ACTION		=> 'transfer-save',
			_Q_VAR_PAGE			=> (int)http_get_var(_Q_VAR_PAGE),			
			_Q_VAR_ID 				=> (int)http_get_var(_Q_VAR_ID),
			_Q_VAR_ORDER			=> (string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX	=> (string)urlencode(http_get_var(_Q_VAR_SEARCHBOX)),
			'assets_list'			=> '',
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
			
			$whereClause 	= $DB_old->sql_in_set_secure('asset_id',$_assets_list);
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
		template_load( 'assets.transfer' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Save Sign Out Information
	 * @return bool
	 */
	private function TransferSave(){
		global $DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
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
					'fieldName' => 'Employee',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
					'mandatory' => true
				],
				[
					'id' => 'comments', 
					'fieldName' => 'Comments',
					'rules' => ['no_script'],
					'errorMessage' => 'Script tags are not allowed'
				],
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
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
				$whereClause 	= $DB_old->sql_in_set_secure('asset_number',$_assets_list);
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
					'date_given_out' 			=> (string)$_data['date_last_given_out'] == ""? NULL : (string)$_data['date_last_given_out'],
					'date_expected_return'=> NULL,
					'business_case' 			=> (string)$_data['latest_business_case'],
					'comments' 						=> (string)http_get_var('comments'),
					'status_name' 				=> 'TRANSFERRED',
					'transaction'				=> 'Transfer',
					'date_added' 					=> date('Y-m-d')
				);
				# Information in the main assets table (this one is an update table)
				$_update_data_main[ (int)$_data['asset_id'] ] = array(
					'latest_user_id' 		=> (int)http_get_var('user_id'),
					'status_name' 			=> 'TRANSFERRED',
					'date_last_updated'	=> date('Y-m-d H:i:s'),
					'comments' 					=> (string)$_data['comments'],
				);
			}			
			#Update assets table before doing hisroty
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
				$this->Form();
			else
				html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	 * Vendor
	 * @return bool
	 */
	private function Vendor(){
		global $DB_SECURE,$DB_old,$Session,$hiddens,$message,$preferences;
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
			_Q_VAR_MODULE		=> 'assets',
			_Q_VAR_ACTION		=> 'vendor-save',
			_Q_VAR_PAGE			=> (int)http_get_var(_Q_VAR_PAGE),			
			_Q_VAR_ID 				=> (int)http_get_var(_Q_VAR_ID),
			_Q_VAR_ORDER			=> (string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX	=> (string)urlencode(http_get_var(_Q_VAR_SEARCHBOX)),
			'assets_list'			=> '',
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
			$whereClause 	= $DB_old->sql_in_set_secure('asset_id',$_assets_list);		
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
		template_load( 'assets.vendor' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Save Sign Out Information
	 * @return bool
	 */
	private function VendorSave(){
		global $DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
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
					'id' => 'comments', 
					'fieldName' => 'Comments',
					'rules' => ['no_script'],
					'errorMessage' => 'Script tags are not allowed'
				],
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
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
			array('s','assets_list','Please add at least one asset #')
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
				$whereClause 	= $DB_old->sql_in_set_secure('asset_number',$_assets_list);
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
					'date_given_out' 			=> (string)$_data['date_last_given_out'] == ""? NULL : (string)$_data['date_last_given_out'],
					'date_expected_return'=> NULL,
					'business_case' 			=> (string)$_data['latest_business_case'],
					'comments' 						=> (string)http_get_var('comments'),
					'status_name' 				=> 'RETURNED TO VENDOR',
					'transaction'				=> 'Return to Vendor',
					'date_added' 					=> date('Y-m-d')
				);
				# Information in the main assets table (this one is an update table)
				$_update_data_main[ (int)$_data['asset_id'] ] = array(
					'latest_user_id' 		=> (int)http_get_var('user_id'),
					'status_name' 			=> 'RETURNED TO VENDOR',
					'date_last_updated'	=> date('Y-m-d H:i:s'),
					'comments' 					=> (string)$_data['comments'],
				);
			}
			#Update assets table before doing hisroty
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

			$_message = string_get_word( 'Assets have been returned to vendor.' );			
			# Rebuild tables
			sql_rebuild_tables( array( 'assets','assets_history_signout' ) );
		}
		#
		if( $_success ){
			#Audit
			$_audit = array(
				'Returned to Vendor',
				(int)http_get_var('user_id'),
				(string)( str_replace('|',' ',http_get_var('assets_list') ) )
			);
			system_set_audit( string_get_word( 'Asset(s) have been returned to vendor' ), $_audit );
		}
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Form();
			else
				html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	 * Disposal
	 * @return bool
	 */
	private function Disposal(){
		global $DB_SECURE,$DB_old,$Session,$hiddens,$message,$preferences;
		global $data_asset,$data_assets,$data_users;

		#Fields default values
		http_set_vars( $data_asset,
			array(
				'assets_list'	=> (string)$_db_source['assets_list']
			)
		);
		#
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'assets',
			_Q_VAR_ACTION		=> 'disposal-save',
			_Q_VAR_PAGE			=> (int)http_get_var(_Q_VAR_PAGE),			
			_Q_VAR_ID 				=> (int)http_get_var(_Q_VAR_ID),
			_Q_VAR_ORDER			=> (string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX	=> (string)urlencode(http_get_var(_Q_VAR_SEARCHBOX)),
			'assets_list'			=> '',
			'task_search'				=> (string)http_get_var('task_search'),
			's_vendor_id' 			=> http_get_var('s_vendor_id'),
			's_tech_id' 				=> http_get_var('s_tech_id'),
			's_type_id' 				=> http_get_var('s_type_id'),
			's_carrier_id' 			=> http_get_var('s_carrier_id'),
			's_user_id' 				=> http_get_var('s_user_id'),
			's_model_id' 				=> http_get_var('s_model_id'),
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
			$whereClause 	= $DB_old->sql_in_set_secure('asset_id',$_assets_list);			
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
		template_load( 'assets.disposal' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Save Sign Out Information
	 * @return bool
	 */
	private function DisposalSave(){
		global $DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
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
					'id' => 'comments', 
					'fieldName' => 'Comments',
					'rules' => ['no_script'],
					'errorMessage' => 'Script tags are not allowed'
				],
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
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
			array('s','assets_list','Please add at least one asset #')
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
				$whereClause 	= $DB_old->sql_in_set_secure('asset_number',$_assets_list);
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
					'user_id' 						=> 0,
					'date_given_out' 			=> null,
					'date_expected_return'=> null,
					'business_case' 			=> '',
					'comments' 						=> (string)http_get_var('comments'),
					'status_name' 				=> 'DISPOSED',
					'transaction'				=> 'Disposal',
					'date_added' 					=> date('Y-m-d')
				);
				# Information in the main assets table (this one is an update table)
				$_update_data_main[ (int)$_data['asset_id'] ] = array(
					'latest_user_id' 		=> 0,
					'status_name' 			=> 'DISPOSED',					
					'date_last_updated'		=> date('Y-m-d H:i:s'),
					'date_expected_return'=> null,
					'comments'						=> (string)$_data['comments'],
				);
			}
			#Update assets table before doing hisroty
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
			
			$_message = string_get_word( 'Assets have been disposed.' );			
			# Rebuild tables
			sql_rebuild_tables( array( 'assets','assets_history_signout' ) );
		}
		#
		if( $_success ){
			#Audit
			$_audit = array(
				'Disposal',
				(string)( str_replace('|',' ',http_get_var('assets_list') ) )
			);
			system_set_audit( string_get_word( 'Asset(s) have been disposed' ), $_audit );
		}
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Form();
			else
				html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	 * Extend
	 * @return bool
	 */
	private function Extend(){
		global $DB_SECURE,$DB_old,$Session,$hiddens,$message,$preferences;
		global $data_asset,$data_assets,$data_users;
		#Fields default values
		http_set_vars( $data_asset,
			array(
				'assets_list'	=> (string)$_db_source['assets_list']
			)
		);
		#
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'assets',
			_Q_VAR_ACTION		=> 'extend-save',
			_Q_VAR_PAGE			=> (int)http_get_var(_Q_VAR_PAGE),			
			_Q_VAR_ID 				=> (int)http_get_var(_Q_VAR_ID),
			_Q_VAR_ORDER			=> (string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX	=> (string)urlencode(http_get_var(_Q_VAR_SEARCHBOX)),
			'assets_list'			=> '',
			'task_search'				=> (string)http_get_var('task_search'),
			's_vendor_id' 			=> http_get_var('s_vendor_id'),
			's_tech_id' 				=> http_get_var('s_tech_id'),
			's_type_id' 				=> http_get_var('s_type_id'),
			's_carrier_id' 			=> http_get_var('s_carrier_id'),
			's_user_id' 				=> http_get_var('s_user_id'),
			's_model_id' 				=> http_get_var('s_model_id'),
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
			$whereClause 	= $DB_old->sql_in_set_secure('asset_id',$_assets_list);			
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
		template_load( 'assets.extend' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Save Extend Information
	 * @return bool
	 */
	private function ExtendSave(){
		global $DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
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
					'id' => 'date_expected', 
					'fieldName' => 'Expected Return Date',
					'rules' => ['/^\d{4}-\d{2}-\d{2}$/'],
					'errorMessage' => 'Invalid date. Must be of format YYYY-MM-DD',
				],
				[
					'id' => 'comments', 
					'fieldName' => 'Comments',
					'rules' => ['no_script'],
					'errorMessage' => 'Script tags are not allowed'
				],
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('assets',array_merge( array( 'do'=> 'main' )) ) );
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
			array('s','assets_list','Please add at least one asset #')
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
				$whereClause 	= $DB_old->sql_in_set_secure('asset_number',$_assets_list);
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
					'user_id' 						=> (int)$_data['user_id'],
					'date_given_out' 			=> $_data['date_last_given_out'] == ""? NULL : $_data['date_last_given_out'],
					'date_expected_return'=> http_get_var('date_expected') == ""? NULL : http_get_var('date_expected'),
					'business_case' 			=> $_data['latest_business_case'],
					'comments' 						=> (string)http_get_var('comments'),
					'transaction'					=> "Extend",
					'date_added' 					=> date('Y-m-d')
				);
				# Information in the main assets table (this one is an update table)
				$_update_data_main[ (int)$_data['asset_id'] ] = array(
					'date_last_updated'		=> date('Y-m-d H:i:s'),
					'date_expected_return'=> http_get_var('date_expected') == ""? NULL : http_get_var('date_expected'),
					'comments'						=> $_data['comments'],
					'last_reminder_date'			=> null,
				);
			}
			#Update assets table before doing hisroty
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
			$_message = string_get_word( 'Assets expected return date have been extended.' );			
			# Rebuild tables
			sql_rebuild_tables( array( 'assets','assets_history_signout' ) );
		}
		#
		if( $_success ){
			#Audit
			$_audit = array(
				'Disposal',
				(string)( str_replace('|',' ',http_get_var('assets_list') ) )
			);
			system_set_audit( string_get_word( 'Asset(s) have been extended' ), $_audit );
		}
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Form();
			else
				html_send_header( http_get_link('assets',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
}
function local_clean_search_query( $_query ){	
	$_query = string_unclean_value($_query);
	//$_query = mysql_real_escape_string($_query);
	return $_query;
}
?>