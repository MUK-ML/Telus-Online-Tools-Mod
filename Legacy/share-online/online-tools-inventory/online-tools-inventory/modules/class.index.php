<?php
/**
* @version $Id: class.index.php 48 2013-08-12 14:54:06Z x119808 $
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
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $preferences;
		// Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		// Load dictionaries to use
		$this->lang = file_load_dictionary( array('index'),$preferences['language'] );
		// Get the action to execute
		switch( $this->action ){
			case('search-dropdowns'):#Dropdowns
				$this->SearchDropdowns();
			break;
			case('search-dropdowns-software-release'):#Dropdowns
				$this->SearchDropdownsSoftwareRelease();
			break;				
			case('model-info'):#Model info via ajax
				$this->GetModelInfo();
			break;
			case('signout-save'):#Sign Out Save
				$this->SignOutSave();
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
		global $Session,$hiddens,$vars,$message;
		global $data_search,$data_user,$data_assets,$data_vendors,$data_tech,$data_types,$data_carriers,$data_releases,$data_models;
		global $data_due_devices;

		#
		$data_user 			= app_users_data( $Session->user['U_USER_ID'] );
		$data_vendors 	= app_vendors_data(null,null,null,'vendor_name');		
		$data_tech 			= app_tech_data(null,null,null,'tech_name');		
		$data_types 		= app_device_types_data(null,null,null,'type_name');		
		$data_carriers 	= app_carriers_data(null,null,null,'carrier_name');		
		$data_releases 	= app_releases_data(null,null,null,'release_name');	
		$data_models 		= app_models_data(null,null,null,'modelname');		
		
		#
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_where = 'a.status_name=\'SIGNED OUT\' and a.latest_user_id='.(int)$Session->user['U_USER_ID'].' and ( date_expected_return<=\''.date('Y-m-d').'\' and date_expected_return IS NOT NULL)';

		$whereClause = [
			"query" => "a.status_name=? AND a.latest_user_id=? AND (date_expected_return<=? AND date_expected_return IS NOT NULL)",
			"queryParams" => ["SIGNED OUT", (int)$Session->user['U_USER_ID'], date('Y-m-d')],
			"queryParamsType" => "sis"
		];

		$_sql_limit = 0;
		$_sql_sort	= 'date_expected_return desc';
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$data_due_devices = app_assets_data( null,$whereClause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,0 );		
		# Set vars
		http_set_vars( $data_search,
			array(
				'date_expected_return'	=> (string)$_db_source['date_expected_return'],
				'assets_list'						=> (string)$_db_source['assets_list'],
				'assets_sw'							=> (string)$_db_source['assets_sw'],
				'assets_qts'						=> (string)$_db_source['assets_qts'],
			)
		);
		$_future_date = date( 'Y-m-d',strtotime(date("Y-m-d", strtotime(date('Y-m-d'))) . " +6 month") );		
		//$data_search['date_expected_return'] = empty( $data_search['date_expected_return'] )?$_future_date:$data_search['date_expected_return'];		
		$data_search['qt'] = empty( $data_search['qt'] )?'':$data_search['qt'];
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'index',
			_Q_VAR_ACTION		=> 'signout-save',
			'assets_list'		=> '',
			'assets_sw'		=> '',
			'assets_qts'		=> ''
		);
		
		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		# Load module template
		template_load( 'index' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Gets model info based on asset id
	 */
	private function GetModelInfo(){
		global $DB,$Session;

		try {
			$postData = $_POST;
			
			$validationRules = [
				[
					'id' => 'model_id', 
					'fieldName' => 'Model',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
					'mandatory' => true
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($postData, $validationRules);
		
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('index',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('index',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}

		$_success = false;
		$_message = string_get_word('Selected model does not exists');
		# Get asset info
		$_data_model = app_models_data( $postData['model_id'] );
		#
		if( $_data_model['model_id'] ){
			$_success = true;
			$_message = '';
			$_extra_return = array(
				'modelname' 	=> $_data_model['modelname']
			);			
		}
		# Return
		http_json_return( $_success,$_message,$_extra_return );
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
			array('N','e','vendor_id','m.vendor_id'),
			array('N','e','tech_id','m.tech_id'),
			array('N','e','type_id','m.type_id'),
			array('N','e','carrier_id','m.carrier_id'),
			array('N','e','model_id','m.model_id'),
			array('N','e','release_id','m.release_id')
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
					$whereClause["queryParams"][] = http_get_var( $_form_field_name );
					$whereClause["queryParamsType"] .= "s";
				}
			}
		}
		$whereClause["query"] = implode(" AND ", $_search_query_array);
		// $_search_query = preg_replace("/ AND $/","",$_search_query);
		$_data_models = app_models_data(null,$whereClause,null,'modelname');
		//$_data_models['total'] = count($_data_models);
		foreach( $_data_models as $_id => $_data ){
			$_return_data[ $_id ] = $_data['modelname'].' - '.$_data['release_name'].' - '.string_default_word($_data['codename']).' - '.string_default_word($_data['commercial_name']);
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
	/*
	*
	*/
	private function SearchDropdownsSoftwareRelease(){
		global $DB,$Session;
		$_success = false;
		$_message = string_get_word('');

		// Validation to check if model_id is a number
		$modelID = (int)http_get_var('model_id');

		if(!preg_match('/^\d+$/', $modelID)) {
			http_response_code(400);
			echo json_encode([
				'status' => 'error',
				'message' => 'Internal Model ID.'
			]);
			exit;
		}

		$_data_software_release = app_software_release_data($modelID);

		foreach( $_data_software_release as $_id => $_data ){
			$_return_data[ $_data['software_release' ]] = $_data['software_release'];
		}

		#
		if( $_return_data ){
			$_success = true;
			$_extra_return = array(
				'software_release' 	=> json_encode( $_return_data )
			);			
		}
		# Return
		http_json_return( $_success,$_message,$_extra_return );
		exit();
	}
	/**
	 * Save Sign Out Information
	 * @return bool
	 */
	private function SignOutSave(){
		global $DB_SECURE,$DB_old,$Session;
		global $data_assets,$assets_qts;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('index',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}

		try {
			$postData = $_POST;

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
					'errorMessage' => 'Invalid selection. Please select from the available options.',
					'mandatory' => true
				],
				[
					'id' => 'assets_sw',
					'fieldName' => 'Asset List',
					'rules' => ['no_script'],
					'errorMessage' => 'Invalid selection. Please select from the available options.'
				],
				[
					'id' => 'assets_qts',
					'fieldName' => 'Asset List',
					'rules' => [$validatePipeDelimitedNumbers],
					'errorMessage' => 'Invalid selection. Please enter a valid quantity for each asset.',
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
					'id' => 'model_id', 
					'fieldName' => 'Model',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.',
				],
				[
					'id' => 'software_release', 
					'fieldName' => 'Software Release',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'qt', 
					'fieldName' => 'Quantity',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid input. Please enter a valid quantity.',
				],
				[
					'id' => 'date_expected_return', 
					'fieldName' => 'Expected return date',
					'rules' => ['/^\d{4}-\d{2}-\d{2}$/'],
					'errorMessage' => 'Invalid date. Must be of format YYYY-MM-DD',
					'mandatory' => true
				],
				[
					'id' => 'business_case', 
					'fieldName' => 'Business Case',
					'rules' => ['no_script'],
					'errorMessage' => 'Script tags are not allowed',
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
			$isValid = $validator->validate($postData, $validationRules);

			if (!$isValid) {
				$messageHtml = "<h4>Validation error:</h5>";
				$messageHtml .= "<ul style='padding-left: 20px;'>";
			
				foreach($validator->getErrors() as $field => $error) {
					$messageHtml .= "<li>{$field} : {$error[0]}</li>";
				}
				$messageHtml .= "</ul>";
				$Session->SetMessage( $messageHtml );
				html_send_header( http_get_link('index',array_merge( array( 'do'=>'main' ) ) ));
				return true;
			}
		
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('index',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('index',array_merge( array( 'do'=> 'main' )) ) );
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
		$http_qry_str = array( 
			_Q_VAR_PAGE			=>(int)http_get_var(_Q_VAR_PAGE),
			_Q_VAR_ORDER		=>(string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX=>(string)http_get_var(_Q_VAR_SEARCHBOX)
		);
		# Transform necessary data
		# Data array
		$validate = array(
			array('s','assets_list','Please add at least one asset #'),
			array('s','business_case','Please type a business case'),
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
			$assets_sw = explode( '|',http_get_var('assets_sw') );
			$assets_qts = explode( '|',http_get_var('assets_qts'));
			if( is_array($_assets_list) ){				
				$_sql_where 	= $DB_old->sql_in_set( 'm.model_id',$_assets_list );
				$whereClause = $DB_old->sql_in_set_secure( 'm.model_id',$_assets_list );
				$data_assets = app_models_data(null,$whereClause,null,'modelname');				
			}else{
				$_success = false;
			}
		}
		#
		if( $_success ){
			$_hash = md5( string_random_word() );
			$_x = 0;
			foreach( $data_assets as $_id => $_data ){	
				
				#add in request quantity and software release in email notification
				$data_assets[$_id]['software_release'] = (string)$assets_sw[array_search($_id,$_assets_list)];
				$data_assets[$_id]['qts'] = (string)$assets_qts[array_search($_id,$_assets_list)];
				
				# Include in request table
				$_sql_ary[] = array(
					'user_id' 							=> (int)$Session->user['U_USER_ID'],
					'date_expected_return'	=> (string)http_get_var('date_expected_return'),
					'business_case' 				=> (string)http_get_var('business_case'),
					'comments' 			=> (string)http_get_var('comments'),
					'model_id' 			=> (int)$_id,
					'software_release'	=> (string)$assets_sw[array_search($_id,$_assets_list)],
					'quantity' 			=> (int)$assets_qts[array_search($_id,$_assets_list)],				
					'hash' 					=> (string)$_hash,
					'date_request' 	=> date('Y-m-d'),	
					'request_status'=> 'IN PROCESS'
				);			
			}
			
			#Database include
			//$DB->sql_transaction('begin');
			//$DB->sql_multi_insert( 'requests',$_sql_ary );
			// $DB->query('INSERT INTO requests ' . $DB_old->sql_build_array('MULTI_INSERT', $_sql_ary));
			$build_insert_result = $DB_old->sql_build_array_secure('MULTI_INSERT', 'requests', $_sql_ary);

			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);
			//$DB->sql_transaction('commit');
			$_message = string_get_word( 'Request has been sent to the administrator.' );
			# Rebuild tables
			sql_rebuild_tables( array( 'requests' ) );
		}
		#Send email notification to admin
		if( $_success && config_load('mail_enabled') ){
			$_args = array( 'do'=>_Q_ACT_MAIN );
			require_once('functions.mail.php');
			$to = explode(';',config_load('requests_recipients') );
			$from = array(
				'mail' => config_load('mail_from'),
				'name' => config_load('site_application_name'),
			);
			$keys = array( 
				'%username%',
				'%assets%'
			);
			$values = array(  
				$Session->user['U_FULL_NAME'],
				template_load( 'email.assets.list',false,null,true )
			);
			$body = str_replace( $keys,$values,file_load_email_template( 'request_sign_out','en' ) );
			
			if( config_load('mail_method')=='db' ){
				$sql_ary = array(
					'mail_from'		=> implode(';',$from),
					'mail_to'		=> implode(';',$to),
					'mail_subject'	=> string_get_word( 'Inventory Database: A new request has been created' ),
					'mail_body'		=> $body,
					'mail_date'		=> time(),
					'mail_sent'		=> 0
				);
				
				//check if there is a mail_to, if not, then we set mail_sent=2 to indicate issue on the mails table
				if (trim($sql_ary['mail_to']) == '' OR empty($sql_ary['mail_to']) ) {
					$sql_ary['mail_sent'] = 2;
				}
	
				$build_insert_result = $DB_old->sql_build_array_secure('INSERT', 'mails', $sql_ary);

				//replace mail body to keep html format
				$build_insert_result['queryParams'][3] = $body;
				
				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);
				
				//push email via mailer script
				send_db_mails();
			}else{
				mail_send( $to,$from,string_get_word( 'Inventory Database: A new request has been created' ),$body,true );
			}
		}
		#Audit
		$_audit = array(
			(string)http_get_var('date_expected_return'),
			(string)http_get_var('business_case'),
			(string)( str_replace('|',' ',http_get_var('assets_list') ) ),
			(string)( str_replace('|',' ',http_get_var('assets_sw') ) ),
			(string)( str_replace('|',' ',http_get_var('assets_qts') ) )
		);
		system_set_audit( string_get_word( 'Request has been made' ), $_audit );
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Form();
			else
				html_send_header( http_get_link('requests',array_merge( array( 'do'=>'main' ),$http_qry_str) ) );
			return true;
		}
		return true;
	}
}
?>