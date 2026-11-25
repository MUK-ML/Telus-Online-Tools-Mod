<?php
/**
* @version $Id: class.inventory.php 45 2012-05-30 21:10:08Z x124246 $
* @package AppName
* @subpackage	Modules
* Inventory module class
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
class Inventory{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1=>'asset_number',
		2=>'modelname',
		3=>'codename',
		4=>'vendor_name',
		5=>'carrier_name',
		6=>'status_name',
		7=>'fullname',
		8=>'date_last_given_out',
		9=>'date_expected_return'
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
		// Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		// Load dictionaries to use
		$this->lang = file_load_dictionary( array('inventory'),$preferences['language'] );
		// Get the action to execute
		switch( $this->action ){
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
		global $data_inventory;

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
				html_send_header( http_get_link('inventory',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('inventory',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}

		#
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_where = 'a.deleted=0 and a.status_name=\'SIGNED OUT\' and a.latest_user_id='.$userId;
		$whereClause = [
			"query" => "a.deleted=? AND a.status_name=? AND a.latest_user_id=?",
			"queryParams" => [0, 'SIGNED OUT', $userId],
			"queryParamsType" => "isi"
		];
		$_sql_limit = 0;
		$_sql_sort	= sql_get_order( 
			$this->_f_columns[$this->_f_default],
			$this->_f_columns,
			http_get_var(_Q_VAR_ORDER),
			$this->_f_order
		);
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$data_inventory = app_assets_data( null,$whereClause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,0,$_extra_db_fields );
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'inventory',
			_Q_VAR_ACTION		=> 'main'
		);
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title(string_get_word('My Inventory'));
		# Load module template
		template_load( 'inventory' );
		system_garbage_collection();
		return true;		
	}
}
?>