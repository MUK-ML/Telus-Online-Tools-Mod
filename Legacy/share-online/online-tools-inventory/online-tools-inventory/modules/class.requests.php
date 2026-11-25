<?php
/**
* @version $Id: class.requests.php 55 2013-10-31 18:28:29Z x119808 $
* @package AppName
* @subpackage	Modules
* Request module class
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
class Requests{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1=>'quantity',
		2=>'vendor_name',
		3=>'modelname',
		4=>'codename',
		5=>'carrier_name',
		6=>'status_name'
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
		#Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		#Load dictionaries to use
		$this->lang = file_load_dictionary( array('requests'),$preferences['language'] );
		#Get the action to execute
		switch( $this->action ){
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
		global $Session,$hiddens,$vars,$message;
		global $data_requests;

		// Validation
		$userId = (int)$Session->user['U_USER_ID'];

		try {
			$validateData = ['user_id' => $userId];
			
			$validationRules = [
				[
					'id' => 'user_id', 
					'fieldName' => 'User ID',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid user id.',
				]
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

		#
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_where = 'rq.user_id='.$userId;
		$whereClause = [
			"query" => "rq.user_id=?",
			"queryParams" => [$userId],
			"queryParamsType" => "i"
		];
		$_sql_limit = 200;
		$_sql_sort	= sql_get_order( 
			$this->_f_columns[$this->_f_default],
			$this->_f_columns,
			http_get_var(_Q_VAR_ORDER),
			$this->_f_order
		);
		$_sql_sort = 'vendor_name,modelname';
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$data_requests 	= app_requests_data( null,$whereClause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'requests',
			_Q_VAR_ACTION		=> 'main'
		);
		
		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		# Load module template
		template_load( 'requests' );
		system_garbage_collection();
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

		try {
			$validateData = [
				'user_id' => (int)$Session->user['U_USER_ID'],
				'request_id' => (int)$_GET['request_id'],
			];
			
			$validationRules = [
				[
					'id' => 'user_id', 
					'fieldName' => 'User ID',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid user id.',
				],
				[
					'id' => 'request_id', 
					'fieldName' => 'Request ID',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid request id.',
				]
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

		#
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
				WHERE request_id = ? AND user_id = ?";

			$sqlParams = [
				(int)$_data['request_id'],
				(int)$Session->user['U_USER_ID']
			];
			$sqlParamsType = "ii";

			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);

			$_message = string_get_word( 'Your Request has been deleted from the database.' );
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
		global $DB_SECURE,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('requests',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}

		$_success = true;
		$_message = string_get_word( 'system_error_could_not_batch' );
		$_http_qry_str = array( _Q_VAR_PAGE=>0,_Q_VAR_ORDER=>(string)http_get_var(_Q_VAR_ORDER) );
		$_tasks = array('delete');
		$_array_selected = array();
		$_total_deleted = 0;

		//validation
		try {
			$validateData = array_merge($_POST, ['user_id' => (int)$Session->user['U_USER_ID']]);
			
			$allNumericValues = function($array) {
				foreach ($array as $value) {
					if (!is_numeric($value)) {
						return false;
					}
				}
				return true;
			};

			$validationRules = [
				[
					'id' => 'user_id', 
					'fieldName' => 'User ID',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid user id.',
				],
				[
					'id' => 'sel-all', 
					'fieldName' => "Request ID's",
					'rules' => [$allNumericValues],
					'errorMessage' => "Invalid request id's.",
				]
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

		#Selected items			
		$_array_selected = array_values( http_get_var('sel-all') );
		
		# Check if task exists
		if( !in_array( http_get_var(_Q_VAR_TASK),$_tasks ) ){
			trigger_error(string_get_word( 'system_error_batch_action_not_found' ), E_USER_ERROR);
			$_message = string_get_word( 'system_error_batch_action_not_found' );
			$_success = false;
		}
	
		# Choose case depeding on task
		if( $_success ){
			
			#
			switch( http_get_var(_Q_VAR_TASK) ){
				case('delete'):#Proceed to delete record
					#for each user id
					foreach( $_array_selected as $_id ){
						#Delete main table
						$sql_query = "
							DELETE FROM requests
							WHERE request_id=? AND user_id=?";
						$queryParams = [
							(int)$_id,
							(int)$Session->user['U_USER_ID']
						];
						$queryParamsType = "ii";
						$DB_SECURE->query( $sql_query, $queryParams, $queryParamsType );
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