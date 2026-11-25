<?php
/**
* @version $Id: class.requests.php 68 2017-06-22 15:27:41Z x119808 $
* @package Inventory V2
* @subpackage	Modules
* Requests module class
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
class Requests{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1=>'request_id',
		2=>'vendor_name',
		3=>'model_name',
		4=>'type_name',
		5=>'date_request'
	);
	/**
	*
	*/
	var $_f_default = 2;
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
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do'); 
		#Load dictionaries
		$this->lang = file_load_dictionary( array('requests'),$preferences['language'] );
		#Get the action to execute
		switch( $this->action ){
			case(_Q_ACT_SAVE):#Save
				$this->Save();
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
	}
	/**
	 * Show the main page
	 * @return bool
	 */
	private function Main(){
		global $Session,$DB,$hiddens,$message,$preferences,$pagination;
		global $data_requests;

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
				html_send_header( http_get_link('requests',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('requests',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}

		# Search condition
		$_search_box = sql_quick_search( http_get_var('search'),array( 'firstname','lastname','model_number','codename','vendor_name','type_name','tech_name','carrier_name' ) );

		$whereClause = sql_quick_search_secure(http_get_var('search'), ["firstname","lastname","model_number","codename","vendor_name","type_name","tech_name","carrier_name"]);
		#
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit		= 50;#(int)$preferences['results_per_page'];		
		$_sql_where		= ( (http_get_var('search'))?$_search_box.' AND ':'' )." request_status='IN PROCESS'";

		$whereClause['query'] .= ((http_get_var('search'))? ' AND ' : ''). "request_status=?";
		$whereClause['queryParams'][] = 'IN PROCESS';
		$whereClause['queryParamsType'] .= 's';


		$_sql_sort 		= sql_get_order( 
			$this->_f_columns[$this->_f_default],
			$this->_f_columns,
			http_get_var(_Q_VAR_ORDER),
			$this->_f_order
		);
		$_sql_sort = 'vendor_name,modelname';
		#

		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$data_requests 		= app_requests_data( null,$whereClause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );
		$_total_requests 	= app_requests_data( -1,$whereClause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );
		# Hiddens for template
		$hiddens = array(
			'module' 	=> 'requests',
			'do' 			=> 'main'
		);
		#Set pagination environment
		$pagination = html_pagination( 
			$_sql_offset,
			$_sql_limit,
			(int)$_total_models,
			(string)http_get_link('requests',array( _Q_VAR_ORDER=>http_get_var(_Q_VAR_ORDER),_Q_VAR_SEARCHBOX=>urlencode( http_get_var(_Q_VAR_SEARCHBOX) )))
		);		
		
		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();		
		# Set Title
		$Session->title = html_set_title( string_get_word('Requests') );
		# Load module template
		template_load( 'requests');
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

			html_send_header( http_get_link('requests',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}

		// Validation
    try {
			$validateData = $_POST;

			$validateNumericArray = function($array) {
				foreach ($array as $value) {
					if (!is_numeric($value)) {
						return false; // Return false if a non-numeric value is found
					}
				}
				return true; // All values are numeric
			};

			$validationRules = [
				[
					'id' => 'sel-all',
					'fieldName' => 'Request IDs',
					'rules' => [$validateNumericArray],
					'errorMessage' => 'Invalid request ID.'
				],
			];
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
	
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('requests',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('requests',array_merge( array( 'do'=> 'main' )) ) );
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
		$validate = [];
		$_assets_numbers = [];
		
		$http_qry_str = array( 
			_Q_VAR_PAGE=>(int)http_get_var(_Q_VAR_PAGE),
			_Q_VAR_ORDER=>(string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX=>(string)http_get_var(_Q_VAR_SEARCHBOX)
		);

		# Validate http post data
		if ( !http_validate_data( $validate ) ){
			$_message = $Session->GetMessage();
			$_success = false;
			$_return = _PAGE_FORM;
		}

		#
		if( $_success ){			
			$_sql_where = '';
			# Get unique requests numbers
			$_requests = array_map(  "array_filter",http_get_var('esns') );
			$_requests_keys = array_keys( http_get_var('esns') );
			
			$_requests_values = array_map(  "array_filter",array_values( http_get_var('esns') ) );
			
			if( is_array( $_requests_keys ) ){
				$_sql_where = $DB_old->sql_in_set( 'request_id',$_requests_keys);
				$whereClause = $DB_old->sql_in_set_secure( 'request_id',$_requests_keys);
				
				$_data_requests = app_requests_data(null,$whereClause,null);
			}else{
				$_data_requests = null;
				$_success = false;
			}
			# creaate unique array with values to search assets
			foreach( $_requests_values as $_id => $_value ){
				foreach( $_value as $_asset_number ){
					#Create asset array
					$_assets_numbers[] = $_asset_number;
				}
			}

			# creaate unique array with values to search assets
			foreach( $_requests as $_id => $_value ){
				foreach( $_value as $_asset_number ){
					#Assign an asset to a request id
					$_requests_id_asset[ $_asset_number ] = $_id;
				}
			}

			# Search assets data
			$_assets_numbers 	= array_filter( $_assets_numbers );
			
			
			if(empty($_assets_numbers)) {
				$_assets_numbers = $_POST['sel-all'];
			}

			
			// $_sql_where 			= $DB_old->sql_in_set( 'asset_number',$_assets_numbers);
			$whereClause = $DB_old->sql_in_set_secure( 'asset_number',$_assets_numbers);
			$_data_assets 		= app_assets_data(null,$whereClause,null);			

			if( !$_data_assets ) $_success = false;
		}
		
		#
		if( $_success ){
			# Check if all the requests were fulfilled
			$_requests_count = array_map( "count",$_requests );
			$_requests_new_record = array();
			foreach( $_requests_count as $_id => $_total ){
				if ( (int)$_data_requests[ $_id ]['quantity'] > (int)$_total && $_total>0 ){
					$_requests_new_record[ $_id ] = array('new'=>(int)$_data_requests[ $_id ]['quantity'] - (int)$_total,'update'=>$_total);
				}
			}
		}
		#
		if( $_success ){
			foreach( $_data_assets as $_id => $_data ){
				$_request = $_data_requests[ $_requests_id_asset[$_data['asset_number']] ];
				# Add recipient
				$_recipients[] = $_request['email'];
				# First thing to do is insert in the "history" table
				$_insert_data_history[] = array(
					'asset_id' 						=> (int)$_data['asset_id'],
					'user_id' 						=> (int)$_request['user_id'],
					'request_id' 					=> (int)$_request['request_id'],
					'date_expected_return'=> (string)$_request['date_expected_return'],				
					'business_case' 			=> (string)$_request['business_case'],
					'comments' 						=> (string)$_request['comments'],
					'date_given_out' 			=> date('Y-m-d'),
					'date_added' 					=> date('Y-m-d'),
					'status_name' 				=> 'SIGNED OUT',
					'transaction'				=> 'Signed Out',
				);
				# Information in the main assets table (this one is an update table)
				$_update_data_main[ (int)$_data['asset_id'] ] = array(
					'date_expected_return' 	=> (string)$_request['date_expected_return'],
					'latest_business_case' 	=> (string)$_request['business_case'],
					'latest_user_id' 				=> (int)$_request['user_id'],
					'date_last_given_out' 	=> date('Y-m-d'),
					'date_last_updated'			=> date('Y-m-d H:i:s'),
					'status_name' 					=> 'SIGNED OUT'
				);
				# Add info for email
				$_data['recipient_fullname'] = $_request['fullname'];
				$_recipients_assets[ $_request['email'] ][] = $_data;				
			}

			# Update assets table before doing hisroty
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

			# Database include
			foreach($_insert_data_history AS $_iKey => $_iArrData) {
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "assets_history_signout", $_iArrData);

				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);
			}
			
			$_message = string_get_word( 'Assets have been signed out.' );			
			# Rebuild tables
			sql_rebuild_tables( array( 'assets','assets_history_signout' ) );
		}
		# Update requests tables
		if( $_success ){
			foreach( $_requests as $_id => $_request ){				
				if( count($_request)>0 ){
					$_last_id = 0;
					if( is_array( $_requests_new_record[ $_id ] ) ){
						# We have to create a new request and update the old one
						$sql = "
							INSERT INTO requests (
								user_id, model_id, quantity, date_request, date_expected_return, 
								business_case, comments, hash, request_status, parent_id
							)
							SELECT 
								user_id, model_id, ?, date_request, date_expected_return,
								business_case, CONCAT(comments, ' <br /><em>Request created by system</em>'),
								hash, request_status, request_id
							FROM requests
							WHERE request_id = ?";

						$sqlParams = [
							(int)$_requests_new_record[$_id]['new'],
							(int)$_id
						];
						$sqlParamsType = "ii";

						$DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
						$_last_id = $DB_SECURE->getLastInsertId();
					}
					# 
					$_sql_ary = array(					
						'request_status'=> 'COMPLETED'
					);
					if( $_last_id>0 )	$_sql_ary['quantity']	= (int)$_requests_new_record[ $_id ]['update'];
					#
					$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "requests", $_sql_ary);

					// Adding the WHERE clause
					$build_update_result['query'] .= " WHERE request_id = ?";
					$build_update_result['queryParams'][] = (int)$_id;
					$build_update_result['queryParamsType'] .= "i";

					$DB_SECURE->query(
						$build_update_result['query'],
						$build_update_result['queryParams'],
						$build_update_result['queryParamsType']
					);
				}
			}
		}
		# Send emails to recipients
		if( $_success ){
			if( config_load('mail_enabled') ){
				global $return_list;
				$_recipients = array_unique($_recipients);
				$_args = array( 'do'=>_Q_ACT_MAIN,'redirect_module'=>'requests' );
				#
				require_once('functions.mail.php');
				$_from = array(
					'mail' => config_load('mail_from'),
					'name' => config_load('site_application_name'),
				);
				$keys = array( 
					'%fullname%',
					'%site%',
					'%site_name%',
					'%assets_list%'
				);
				#For each recipients send the email
				foreach( $_recipients as $_email ){
					$return_list = $_recipients_assets[ $_email ];
					$to = array( $_email );
					$values = array(  
						$_recipients_assets[ $_email ][0]['recipient_fullname'],
						(string)str_replace('admin/','',http_get_link(_MODULE_LOGIN,$_args) ),
						(string)config_load( 'site_application_name' ),
						template_load( 'email.assets.list.returns',false,null,true )
					);
					$_body = str_replace( $keys,$values,file_load_email_template( 'sign_out_device','en' ) );
					if( config_load('mail_method')=='db' ){
						$sql_ary = array(
							'mail_from'		=> implode(';',$_from),
							'mail_to'		=> implode(';',$to),
							'mail_subject'	=> string_get_word( 'Inventory Database: Devices Ready for Pick-up' ),
							'mail_body'		=> $_body,
							'mail_date'		=> time(),
							'mail_sent'		=> 0
						);
						
						//check if there is a mail_to, if not, then we set mail_sent=2 to indicate issue on the mails table
						if (trim($sql_ary['mail_to']) == '' OR empty($sql_ary['mail_to']) ) {
							$sql_ary['mail_sent'] = 2;
						}
	
						$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "mails", $sql_ary);

						$DB_SECURE->query(
							$build_insert_result['query'],
							$build_insert_result['queryParams'],
							$build_insert_result['queryParamsType']
						);
						
						//push email via mailer script
						send_db_mails();
						
					}else{
						mail_send( $to,$_from,string_get_word( 'Inventory Database: Devices Ready for Pick-up' ),$_body,true );
					}
				}
			}
		}
		# Audit
		if( $_success ){
			$_audit = array(
				(string)http_get_var('date_given_out'),
				(string)http_get_var('date_expected_return'),
				(string)http_get_var('business_case'),
				(string)( str_replace('|',' ',http_get_var('assets_list') ) )
			);
			system_set_audit( string_get_word( 'Asset(s) have been signed out' ), $_audit );
		}
		# Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Form();
			else
				html_send_header( http_get_link('requests',array_merge( array( 'do'=>_Q_ACT_MAIN ),$http_qry_str) ) );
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

			html_send_header( http_get_link('requests',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}
		
		$requestId = $_GET["id"];
    
    // Validation
    if(!preg_match('/^\d+$/', $requestId)) {
			http_response_code(400);
			echo json_encode([
				'status' => 'error',
				'message' => 'Invalid Request ID.'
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
		$_data = ($_success)?app_requests_data( (int)http_get_var(_Q_VAR_ID) ):false;				
		#Proceed to delete record
		if( $_success ){
			#Delete main table
			$sql_query = "
				DELETE FROM requests
				WHERE request_id = ?";

			$sqlParams = [
				(int)$_data['request_id']
			];
			$sqlParamsType = "i";

			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			$_message = sprintf( string_get_word( 'Request <em>%s</em> has been deleted from the database.' ),$_data['request_id'] );
			#Rebuild tables
			sql_rebuild_tables( array( 'requests' ) );
		}
		#Audit
		$_audit = array(
			(string)$_data['modelname'],
			(string)$_data['codename'],
			(string)$_data['commercial_name'],
			(string)$_data['date_request'],
			(string)$_data['date_expected_return'],
			(string)$_data['business_case'],
			(string)$_data['comments'],
			(string)$_data['fullname'],
		);
		system_set_audit( string_get_word( 'Request has been deleted' ), $_audit );
		#
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_get_link('requests',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return false;
		}
		exit();
	}
	/**
	 * Do batch actions like delete, edit, etc
	 * @return bool
	 */
	private function Batch(){
		global $DB,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('requests',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}
		
		// Validation
    try {
			$validateData = $_POST;

			$validateNumericArray = function($array) {
				foreach ($array as $value) {
					if (!is_numeric($value)) {
						return false; // Return false if a non-numeric value is found
					}
				}
				return true; // All values are numeric
			};

			$validationRules = [
				[
					'id' => 'sel-all',
					'fieldName' => 'Request IDs',
					'rules' => [$validateNumericArray],
					'errorMessage' => 'Invalid vendor ID.'
				],
			];
	
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
	
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('requests',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('requests',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}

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
						$sql_query = 'DELETE FROM requests
							WHERE request_id = ' . (int)$_id;
						$DB->query( $sql_query );
						#Sum total rows deleted
						$_total_deleted++;
					}
					#Rebuild tables
					sql_rebuild_tables( array( 'requests' ) );
					#
					$_message = sprintf( string_get_word( 'A total of %s requests have been deleted' ),$_total_deleted );
				break;
			}
		}
		#Audit
		$_audit = array(
			(int)$_total_deleted,
			(string)implode(':',$_array_selected)
		);
		system_set_audit( string_get_word( 'Requests have been deleted via batch' ),$_audit );
		#
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_get_link('requests',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return false;
		}
		exit();
	}
}
?>