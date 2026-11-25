<?php
/**
* @version $Id: class.models.php 31 2011-09-28 20:20:34Z x124246 $
* @package Inventory V2
* @subpackage	Modules
* Models module class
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
class Models{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1=>'vendor_name',
		2=>'model_number',
		3=>'release_name',
		4=>'carrier_name',
		5=>'codename',
		6=>'commercial_name',
		7=>'type_name',
		8=>'tech_name',
		9=>'total_assets'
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
		$this->lang = file_load_dictionary( array('models'),$preferences['language'] );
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
				case('edit-batch'):#Edit batch
					$this->Edit();
				break;
				case('edit-batch-save'):#Edit batch Save
					$this->EditSave();
				break;
				case(_Q_ACT_DEL):#Delete
					$this->Delete();
				break;
				case(_Q_ACT_BATCH):#Batch
					$this->Batch();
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
		global $data_search,$data_models,$data_vendors,$data_tech,$data_types,$data_carriers,$data_releases;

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
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('models',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('models',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}

		$whereClause = [
			"query" => "",
			"queryParams" => [],
			"queryParamsType" => ""
		];

		$_search_query_array = [];

		#Fields default values
		http_set_vars( $data_search,
			array(
				's_vendor_id'	=> (string)$_db_source['s_vendor_id'],
				's_tech_id'		=> (string)$_db_source['s_tech_id'],
				's_type_id'		=> (string)$_db_source['s_type_id'],
				's_carrier_id'=> (string)$_db_source['s_carrier_id'],
				's_model_id'	=> (string)$_db_source['s_model_id'],
				's_release_id'=> (string)$_db_source['s_release_id'],
				'task_search'	=> (string)$_db_source['task_search']
			)
		);
		if( http_get_var('task_search') =='advanced' ){
			#array( 'data type','comparison','form_field_name','database_field_name' )		
			# comparison = l=like; e=equals to
			$_search_fields = array(
				array('N','e','s_vendor_id','m.vendor_id'),
				array('N','e','s_tech_id','m.tech_id'),
				array('N','e','s_type_id','m.type_id'),
				array('N','e','s_carrier_id','m.carrier_id'),
				array('N','e','s_release_id','m.release_id')
			);
			#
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

						$_search_query_array[] = $_database_field_name . "=?";
						$whereClause['queryParams'][] = http_get_var( $_form_field_name );
						$whereClause['queryParamsType'] .= 's';
					}
				}
			}
			#Lets do dates separelety as is more complex
			$_dates = array(
				'date_given_out' => http_get_var('date_given_out'),
				'date_given_out_condition' => http_get_var('date_given_out_condition'),
				'date_expected_return' => http_get_var('date_expected_return'),
				'date_expected_return_condition' => http_get_var('date_expected_return_condition')
			);
			$_conditions = array(
				'eq' => '=',
				'gt' => '>=',
				'lt' => '<='
			);
			if( http_get_var('date_given_out') != '' ){
				$_search_query_dates .= "date_last_given_out ".$_conditions[ http_get_var('date_given_out_condition') ]." '".http_get_var( 'date_given_out' )."' AND ";

				$_search_query_array[] = "date_last_given_out" . $_conditions[http_get_var('date_given_out_condition')] . "?";
				$whereClause['queryParams'][] = http_get_var('date_given_out');
				$whereClause['queryParamsType'] .= 's';
			}
			if( http_get_var('date_expected_return') != '' ){
				$_search_query_dates .= "date_expected_return ".$_conditions[ http_get_var('date_expected_return_condition') ]." '".http_get_var( 'date_expected_return' )."' AND ";

				$_search_query_array[] = "date_expected_return" . $_conditions[http_get_var('date_expected_return_condition')] . "?";
				$whereClause['queryParams'][] = http_get_var('date_expected_return');
				$whereClause['queryParamsType'] .= 's';
			}			
			#			
			$_search_query 	.= !empty($_search_query_dates)?$_search_query_dates:'';
			$_search_query 	= preg_replace("/ AND $/","",$_search_query);
			$_search_box 	= implode(' AND ', $_search_query_array);
			$whereClause['query'] = $_search_box;
			$preferences['results_per_page'] = 50;
		}else{			
			if( http_get_var('search') ){
				$_search_query = app_local_clean_search_query( http_get_var( _Q_VAR_SEARCHBOX ) );
				$_search_box = sql_quick_search( http_get_var('search'),array( 'model_number','codename','vendor_name','type_name','tech_name','carrier_name' ) );
				$resultSearch = sql_quick_search_secure( $_search_query, array( 'model_number','codename','vendor_name','type_name','tech_name','carrier_name' ) );
				$whereClause['query'] = $resultSearch['query'];
				$whereClause['queryParams'] = $resultSearch['queryParams'];
				$whereClause['queryParamsType'] = $resultSearch['queryParamsType'];
			}
		}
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
		$data_models 		= app_models_data( null,$whereClause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );
		$_total_models 	= app_models_data( -1,$whereClause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );
		$data_vendors 	= app_vendors_data(null,null,null,'vendor_name');
		$data_tech 			= app_tech_data(null,null,null,'tech_name');		
		$data_types 		= app_device_types_data(null,null,null,'type_name');		
		$data_carriers 	= app_carriers_data(null,null,null,'carrier_name');
		$data_releases 	= app_releases_data(null,null,null,'release_name');
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE => 'models',
			_Q_VAR_ACTION => 'main',
			_Q_VAR_TASK 	=> '',
			'task_search'				=> (string)http_get_var('task_search'),
			's_vendor_id' 			=> $data_search['s_vendor_id'],
			's_tech_id' 				=> $data_search['s_tech_id'],
			's_type_id' 				=> $data_search['s_type_id'],
			's_carrier_id' 			=> $data_search['s_carrier_id'],
			's_release_id' 			=> $data_search['s_release_id']
		);
		#Set pagination environment
		$pagination = html_pagination( 
			$_sql_offset,
			$_sql_limit,
			(int)$_total_models,
			(string)http_get_link('models',array_merge(array( _Q_VAR_ORDER=>http_get_var(_Q_VAR_ORDER),_Q_VAR_SEARCHBOX=>urlencode( http_get_var(_Q_VAR_SEARCHBOX) )),$data_search))
		);		
		
		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();		
		# Set Title
		$Session->title = html_set_title(string_get_word('Models Page'));
		# Load module template
		template_load( 'models',false,$this);		
		system_garbage_collection();
		return true;		
	}
	/**
	 * Shows form page
	 * @return bool
	 */
	private function Form(){
		global $DB,$Session,$hiddens,$message,$preferences;
		global $data_model,$data_vendors,$data_tech,$data_types,$data_carriers,$data_releases;
		#		
		$_sql_limit = 1;
		$_sql_where = '';
		# Get data if we are in edit mode
		if( $this->action === _Q_ACT_EDIT ){
			$_db_source = app_models_data( (int)http_get_var( _Q_VAR_ID ) );
			if( !$_db_source ){
				$Session->SetMessage( string_get_word( 'system_error_no_id' ) );
				$this->Main();
				exit();
			}
		}#Fields default values
		http_set_vars( $data_model,
			array(
				'modelname'				=> (string)$_db_source['modelname'],
				'codename' 				=> (string)$_db_source['codename'],				
				'commercial_name' => (string)$_db_source['commercial_name'],
				'vendor_id' 			=> (int)$_db_source['vendor_id'],
				'type_id'					=> (int)$_db_source['type_id'],				
				'tech_id' 				=> (int)$_db_source['tech_id'],
				'carrier_id' 			=> (int)$_db_source['carrier_id'],
				'release_id' 			=> (int)$_db_source['release_id']
			)
		);
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'models',
			_Q_VAR_ACTION		=> ( ( $this->action===_Q_ACT_NEW || $this->action===_Q_ACT_SAVE )?_Q_ACT_SAVE:_Q_ACT_MOD ),
			_Q_VAR_PAGE			=> (int)http_get_var(_Q_VAR_PAGE),			
			_Q_VAR_ID 				=> (int)http_get_var(_Q_VAR_ID),
			_Q_VAR_ORDER			=> (string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX	=> (string)urlencode(http_get_var(_Q_VAR_SEARCHBOX)),			
			'task_search'				=> (string)http_get_var('task_search'),
			's_vendor_id' 			=> http_get_var('s_vendor_id'),
			's_tech_id' 				=> http_get_var('s_tech_id'),
			's_type_id' 				=> http_get_var('s_type_id'),
			's_carrier_id' 			=> http_get_var('s_carrier_id'),
			's_release_id' 			=> http_get_var('s_release_id')
		);		
		#		
		$data_vendors 	= app_vendors_data(null,null,null,'vendor_name');		
		$data_tech 			= app_tech_data(null,null,null,'tech_name');		
		$data_types 		= app_device_types_data(null,null,null,'type_name');		
		$data_carriers 	= app_carriers_data(null,null,null,'carrier_name');		
		$data_releases 	= app_releases_data(null,null,null,'release_name');
		
		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();		
		# Load module template
		template_load( 'models.add' );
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

			html_send_header( http_get_link('models',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}
		
		// Validation
		try {
			$validateData = $_POST;

			$validationRules = [
				[
					'id' => 'vendor_id', 
					'fieldName' => 'Vendor',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
					'mandatory' => true
				],
				[
					'id' => 'tech_id', 
					'fieldName' => 'Technology',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
					'mandatory' => true
				],
				[
					'id' => 'type_id', 
					'fieldName' => 'Unit Type',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
					'mandatory' => true
				],
				[
					'id' => 'carrier_id', 
					'fieldName' => 'Carrier',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
					'mandatory' => true
				],
				[
					'id' => 'release_id', 
					'fieldName' => 'Release',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
					'mandatory' => true
				],
				[
					'id' => 'modelname', 
					'fieldName' => 'Model #',
					'rules' => ['/^[a-zA-Z0-9()\[\]\- ]+$/'],
					'errorMessage' => 'Invalid input. Only alphanumeric value with hyphen(-), brackets and space allowed.',
					'mandatory' => true
				],
				[
					'id' => 'codename', 
					'fieldName' => 'Codename',
					'rules' => ['/^[a-zA-Z0-9()\[\]\- ]+$/'],
					'errorMessage' => 'Invalid input. Only alphanumeric value with hyphen(-), brackets and space allowed.',
				],
				[
					'id' => 'commercial_name', 
					'fieldName' => 'Commercial Name',
					'rules' => ['/^[a-zA-Z0-9()\[\]\- ]+$/'],
					'errorMessage' => 'Invalid input. Only alphanumeric value with hyphen(-), brackets and space allowed.',
				],
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('models',array_merge( array( 'do'=> 'new' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('models',array_merge( array( 'do'=> 'new' )) ) );
			return true;
		}

		$_message = '';
		$_success = true;
		$_return = _PAGE_MAIN;
		$_sql_limit = 1;
		$_sql_where = '';
		$_ctrl_pass = false;
		$_preferences = '';
		$http_qry_str = array( 
			_Q_VAR_PAGE=>(int)http_get_var(_Q_VAR_PAGE),
			_Q_VAR_ORDER=>(string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX=>(string)http_get_var(_Q_VAR_SEARCHBOX),		
			'task_search'				=> (string)http_get_var('task_search'),
			's_vendor_id' 			=> http_get_var('s_vendor_id'),
			's_tech_id' 				=> http_get_var('s_tech_id'),
			's_type_id' 				=> http_get_var('s_type_id'),
			's_carrier_id' 			=> http_get_var('s_carrier_id'),
			's_release_id' 			=> http_get_var('s_release_id')
		);
		# Transform necessary data
		# Data array
		$validate = array(
			array('s','modelname','models_form_error_modelname'),
			//array('s','codename','models_form_error_codename'),
			//array('s','commercial_name','models_form_error_commercial_name'),
			array('n','type_id','models_form_error_type_id'),
			array('n','vendor_id','models_form_error_vendor_id'),
			array('n','tech_id','models_form_error_tech_id'),
			array('n','carrier_id','models_form_error_carrier_id'),
			array('n','release_id','models_form_error_release_id'),
		);
		# Push ID if modifying
		if( $this->action==_Q_ACT_MOD ){
			array_push($validate, array( 'n',_Q_VAR_ID,'system_error_no_id' ) );
		}	
		# Validate http post data
		if ( !http_validate_data( $validate ) ){
			$message = $Session->GetMessage();
			$_success = false;
			$_return = _PAGE_FORM;
		}
		#
		if( $_success ){
			#Check if any duplicate exists
			if( $message = $this->CheckExists( $this->action ) ){				
				$_success = false;
				$_return = _PAGE_FORM;
			}
		}
		#
		if( $_success ){
			#		
			$_data_vendors 	= app_vendors_data( http_get_var('vendor_id') );
			$_data_tech 		= app_tech_data( http_get_var('tech_id') );
			$_data_types 		= app_device_types_data( http_get_var('type_id') );
			$_data_carriers = app_carriers_data( http_get_var('carrier_id') );
			$_data_releases = app_releases_data( http_get_var('release_id') );
			#Create keywords
			$_keywords = array(
				(string)http_get_var('modelname'),
				(string)http_get_var('codename'),
				(string)http_get_var('commercial_name'),
				(string)$_data_vendors[(int)http_get_var('vendor_id')],
				(string)$_data_tech[(int)http_get_var('tech_id')],
				(string)$_data_types[(int)http_get_var('type_id')],
				(string)$_data_carriers[(int)http_get_var('carrier_id')],
				(string)$_data_releases[(int)http_get_var('release_id')]
			);
			# Prepare for database
			$_sql_ary = array(
				'model_number' 		=> (string)http_get_var('modelname'),
				'codename' 				=> (string)http_get_var('codename'),
				'commercial_name' => (string)http_get_var('commercial_name'),
				'tech_id' 				=> (int)http_get_var('tech_id'),
				'carrier_id' 			=> (int)http_get_var('carrier_id'),
				'release_id' 			=> (int)http_get_var('release_id'),
				'type_id' 				=> (int)http_get_var('type_id'),
				'vendor_id' 			=> (int)http_get_var('vendor_id'),
				'keywords' 				=> (string)db_create_keywords( $_keywords )
			);			
			#
			if( $this->action==_Q_ACT_SAVE ){
				# Run SQL query
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "models", $_sql_ary);

				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);

				$_latest_id = $DB_SECURE->getLastInsertId();

				$_message = sprintf(string_get_word( 'models_message_added'),http_get_var('modelname') );				
			}elseif( $this->action==_Q_ACT_MOD ){				
				# Run SQL query
				$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "models", $_sql_ary);

				// Adding the WHERE clause
				$build_update_result['query'] .= " WHERE model_id = ?";
				$build_update_result['queryParams'][] = (int)http_get_var(_Q_VAR_ID);
				$build_update_result['queryParamsType'] .= "i";

				$DB_SECURE->query(
					$build_update_result['query'],
					$build_update_result['queryParams'],
					$build_update_result['queryParamsType']
				);

				$_latest_id = http_get_var(_Q_VAR_ID);
				$_message = sprintf(string_get_word( 'models_message_modified'),http_get_var('modelname') );
			}			
			# Rebuild tables
			sql_rebuild_tables( array( 'models' ) );
		}
		#Audit
		$_audit = array(
			(string)http_get_var('modelname'),
			(string)http_get_var('codename'),
			(string)$_data_vendors[(int)http_get_var('vendor_id')],
			(string)$_data_tech[(int)http_get_var('tech_id')],
			(string)$_data_types[(int)http_get_var('type_id')],
			(string)$_data_carriers[(int)http_get_var('carrier_id')],
			(string)$_data_releases[(int)http_get_var('release_id')]
		);
		system_set_audit( string_get_word( 'New model has been added' ), $_audit );
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Form();
			else
				html_send_header( http_get_link('models',array_merge( array( 'do'=>_Q_ACT_MAIN ),$http_qry_str) ) );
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

			html_send_header( http_get_link('models',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}
		
		$modelId = $_GET["id"];
		
		// Validation
		if(!preg_match('/^\d+$/', $modelId)) {
			http_response_code(400);
			echo json_encode([
				'status' => 'error',
				'message' => 'Invalid Model ID.'
			]);
			exit;
		}

		$_success = true;
		$_message = string_get_word( 'system_error_could_not_delete' );
		$_http_qry_str = array( _Q_VAR_PAGE=>0,_Q_VAR_ORDER=>(string)http_get_var(_Q_VAR_ORDER) );
		#Validate HTTP post data
		if ( !http_validate_data( array(
			array('n',_Q_VAR_ID,'system_error_no_id')
		) ) ){
			$_message = $Session->GetMessage();
			$_success = false;
		}
		#Get record
		$_data = ($_success)?app_models_data( (int)http_get_var(_Q_VAR_ID) ):false;		
		#Here we can have a private class for checking external / related tables
		if( !$this->CheckRelated( $_data ) ){
			$_success=false;
			$_message = $Session->GetMessage();
		}
		#Proceed to delete record
		if( $_success ){
			#Delete main table
			$sql_query = "
			DELETE FROM models
			WHERE model_id = ?";

			$sqlParams = [(int)$_data['model_id']];
			$sqlParamsType = "i";

			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);

			$_message = sprintf( string_get_word( 'Model <em>%s</em> has been deleted from the database.' ),$_data['modelname'] );
			#Rebuild tables
			sql_rebuild_tables( array( 'models' ) );
		}
		#Audit
		$_audit = array(
			(string)$_data['modelname'],
			(string)$_data['codename'],
			(string)$_data['commercial_name']
		);
		system_set_audit( string_get_word( 'Model has been deleted' ), $_audit );
		#
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_get_link('models',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return false;
		}
		exit();
	}
	/**
	 * Do batch actions like delete, edit, etc
	 * @return bool
	 */
	private function Batch(){
		global $DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('models',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}

		#		
		$_success = true;
		$_message = string_get_word( 'system_error_could_not_batch' );
		$_http_qry_str = array( 
			_Q_VAR_PAGE			=>0,
			_Q_VAR_ORDER		=>(string)http_get_var(_Q_VAR_ORDER) ,
			'task_search'		=> (string)http_get_var('task_search'),
			's_vendor_id' 	=> http_get_var('s_vendor_id'),
			's_tech_id' 		=> http_get_var('s_tech_id'),
			's_type_id' 		=> http_get_var('s_type_id'),
			's_carrier_id' 	=> http_get_var('s_carrier_id'),
			's_release_id' 	=> http_get_var('s_release_id')
		);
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
		#Get records
		$_sql_where = $DB_old->sql_in_set('model_id',array_values( http_get_var('sel-all') ));
		$whereClause = $DB_old->sql_in_set_secure('model_id',array_values( http_get_var('sel-all') ));
		$_data = ($_success)?app_models_data( null,$whereClause ):false;
		#Here we can have a private class for checking external / related tables
		if( $_data ){
			foreach( $_data as $_id => $_models ){
				if( !$this->CheckRelated( $_models ) ){
					$_success = false;
					$_message = $Session->GetMessage();
				}
			}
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
						$sql_query = "
						DELETE FROM models
						WHERE model_id = ?";

						$sqlParams = [
						(int)$_id
						];
						$sqlParamsType = "i";

						$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);

						#Sum total rows deleted
						$_total_deleted++;
					}
					#Rebuild tables
					sql_rebuild_tables( array( 'models' ) );
					#
					$_message = sprintf( string_get_word( 'A total of %s models have been deleted' ),$_total_deleted );
				break;
			}
		}
		#Audit
		$_audit = array(
			(int)$_total_deleted,
			(string)implode(':',$_array_selected)
		);
		system_set_audit( string_get_word( 'Models have been deleted via batch' ),$_audit );
		#
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_get_link('models',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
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
		if( empty( $_action ) && $_action!=_Q_ACT_SAVE && $_action!=_Q_ACT_MOD ){
			trigger_error("There is no action defined, please contact the System Administrator", E_USER_ERROR);
		}		
		#Database field,HHTP post field,message
		$_validate = array(
			//array( '','',string_get_word('') )
		);	
		#Search every existent validation
		foreach( $_validate as $k => $_props ){		
			#Define
			$_field = $_props[0];
			$_post 	= trim(http_get_var( $_props[1]) );
			$_msg 	= string_get_word( $_props[2] );
			
			$sql_query = "
				SELECT model_id, {$_field}
				FROM models
				WHERE {$_field}=?";

			$sqlParams = [$_post];
			$sqlParamsType = "s";

			$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			$_row = $result->findOne();

			if( $_action==_Q_ACT_SAVE ){
				if( strtolower( trim( $_row[$_field] ) )==strtolower( $_post ) && !empty( $_row[$_field] ) ){
					return $_msg;
				}
			}elseif( $_action==_Q_ACT_MOD ){
				if( strtolower( trim( $_row[$_field] ) )==strtolower( $_post ) && (int)http_get_var(_Q_VAR_ID)!=$_row['user_id'] && !empty( $_row[$_field] ) ){
					return $_msg;					
				}
			}
		}
		return false;
	}
	/**
	*
	*/
	private function CheckRelated( $_data ){
		global $Session;
		
		$_success = true;
		$_message = null;		
		#Check for assets
		// $_sql_where = 'm.model_id='.(int)$_data['model_id'];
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
	 * Edit multiple
	 * @return bool
	 */
	private function Edit(){
		global $DB,$DB_old,$Session,$hiddens,$message,$preferences;
		global $data_model,$data_models,$data_vendors,$data_tech,$data_types,$data_carriers,$data_releases;
		#Fields default values
		http_set_vars( $data_model,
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
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'models',
			_Q_VAR_ACTION		=> 'edit-batch-save',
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
			's_release_id' 			=> http_get_var('s_release_id')
		);
		# Search assets info
		$_models_list = (int)http_get_var('id')>0?array( (int)http_get_var('id') ):http_get_var('sel-all');
		if( is_array( $_models_list ) ){
			$_sql_where 	= $DB_old->sql_in_set( 'model_id',$_models_list );
			$whereClause = $DB_old->sql_in_set_secure('model_id',$_models_list);
			$data_models 	= app_models_data(null,$whereClause,null,'modelname');
		}else{
			$_sql_where  = "";
			$data_models= null;
		}
		#	
		$data_vendors 	= app_vendors_data(null,null,null,'vendor_name');
		$data_tech 			= app_tech_data(null,null,null,'tech_name');		
		$data_types 		= app_device_types_data(null,null,null,'type_name');		
		$data_carriers 	= app_carriers_data(null,null,null,'carrier_name');		
		$data_releases 	= app_releases_data(null,null,null,'release_name');	

		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();		
		# Load module template
		template_load( 'models.edit' );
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

			html_send_header( http_get_link('models',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}
		
		// Validation
		try {
			$validateData = $_POST;

			$validatePipeDelimitedNumbers = function($value) {
				$segments = explode('|', $value);
				foreach ($segments as $segment) {
					// If segment is not empty, it must be numeric
					if ($segment !== '' && !is_numeric($segment)) {
						return false;
					}
				}
				return true;
			};

			$validationRules = [
				[
					'id' => 'assets_list',
					'fieldName' => 'Asset List',
					'rules' => [$validatePipeDelimitedNumbers],
					'errorMessage' => 'Invalid selection. Asset # should be a numeric value.',
					'mandatory' => true
				],
				[
					'id' => 'vendor_id', 
					'fieldName' => 'Vendor',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
				],
				[
					'id' => 'tech_id', 
					'fieldName' => 'Technology',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
				],
				[
					'id' => 'type_id', 
					'fieldName' => 'Unit Type',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
				],
				[
					'id' => 'carrier_id', 
					'fieldName' => 'Carrier',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
				],
				[
					'id' => 'release_id', 
					'fieldName' => 'Release',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
				],
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				http_response_code(400);
				echo json_encode([
					'status' => 'error',
					'message' => 'Validation failed',
					'errors' => $validator->getErrors()
				]);
				exit;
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
			's_release_id' 			=> http_get_var('s_release_id')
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
			# Convert models to array and valid information
			$_models_list = array_filter( explode( '|',http_get_var('assets_list') ) );
			if( is_array($_models_list) ){				
				$_sql_where 	= $DB_old->sql_in_set( 'model_id',$_models_list );
				$whereClause = $DB_old->sql_in_set_secure('model_id',$_models_list);
				$_data_models = app_models_data(null,$whereClause,null,'modelname');				
			}else{
				$_success = false;
			}
		}
		#
		if( $_success ){
			foreach( $_data_models as $_id => $_data ){
				$_save = false;
				$_update_data_main[ (int)$_data['model_id'] ] = array( );								
				/* tech_id_null */
				if( (int)http_get_var( 'tech_id_null' ) === 'true' ){
					$_update_data_main[ (int)$_data['model_id'] ]['tech_id'] = NULL;
					$_save = true;
				}elseif( http_get_var( 'tech_id' ) != '' ){
					$_update_data_main[ (int)$_data['model_id'] ]['tech_id'] = (int)http_get_var('tech_id');
					$_save = true;
				}else{
				
				}
				/* type_id_id_null */
				if( (int)http_get_var( 'type_id_null' ) === 'true' ){
					$_update_data_main[ (int)$_data['model_id'] ]['type_id'] = NULL;
					$_save = true;
				}elseif( (int)http_get_var( 'type_id' ) > 0 ){
					$_update_data_main[ (int)$_data['model_id'] ]['type_id'] = (int)http_get_var('type_id');
					$_save = true;
				}else{
				
				}

				/* vendor_id */
				if( (int)http_get_var('vendor_id') > 0 ){
					$_update_data_main[ (int)$_data['model_id'] ]['vendor_id'] = (string)http_get_var('vendor_id');
					$_save = true;
				}else{
				
				}
				/* release_id */
				if( (int)http_get_var( 'release_id' ) > 0 ){
					$_update_data_main[ (int)$_data['model_id'] ]['release_id'] = (int)http_get_var('release_id');
					$_save = true;
				}else{
				
				}
				/* carrier_id */
				if( (int)http_get_var( 'carrier_id' ) > 0 ){
					$_update_data_main[ (int)$_data['model_id'] ]['carrier_id'] = (int)http_get_var('carrier_id');
					$_save = true;
				}else{
				
				}
				if( !$_save ) $_update_data_main = null;				
			}
			#Update models table before doing hisroty
			foreach( $_update_data_main as $_id => $_sql_ary ){
				$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "models", $_sql_ary);

				// Adding the WHERE clause
				$build_update_result['query'] .= " WHERE model_id = ?";
				$build_update_result['queryParams'][] = (int)$_id;
				$build_update_result['queryParamsType'] .= "i";

				$DB_SECURE->query(
					$build_update_result['query'],
					$build_update_result['queryParams'],
					$build_update_result['queryParamsType']
				);
			}
			$_message = string_get_word( 'Models have been updated.' );
			# Rebuild tables
			sql_rebuild_tables( array( 'models' ) );
		}
		#Audit
		$_audit = array(			
			(string)( str_replace('|',' ',http_get_var('models_list') ) )
		);
		system_set_audit( string_get_word( 'Model(s) have been updated' ), $_audit );
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Form();
			else
				html_send_header( http_get_link('models',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
}
?>