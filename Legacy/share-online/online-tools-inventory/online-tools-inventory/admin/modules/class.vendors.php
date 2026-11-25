<?php
/**
* @version $Id$
* @package Inventory V2
* @subpackage	Modules
* Vendor module class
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
class Vendors{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1=>'vendor_id',
		2=>'vendor_name'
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
	function __construct( $_load=true ){
		global $preferences;		
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do'); 
		#Load dictionaries
		$this->lang = file_load_dictionary( array('users'),$preferences['language'] );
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
		global $data_vendors;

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
				html_send_header( http_get_link('vendors',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('vendors',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}

		# Search condition
		$_search_box = sql_quick_search( http_get_var('search'),array( 'vendor_name' ) );
		$whereClause = sql_quick_search_secure( http_get_var('search'), array( 'vendor_name' ) );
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
		$data_vendors 	= app_vendors_data( null,$whereClause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );
		$_total_vendors = app_vendors_data( -1,$whereClause );
		# Hiddens for template
		$hiddens = array(
			'module' 	=> 'vendors',
			'do' 			=> 'main'
		);
		#Set pagination environment
		$pagination = html_pagination( 
			$_sql_offset,
			$_sql_limit,
			(int)$_total_vendors,
			(string)http_get_link('vendors',array( _Q_VAR_ORDER=>http_get_var(_Q_VAR_ORDER),_Q_VAR_SEARCHBOX=>urlencode( http_get_var(_Q_VAR_SEARCHBOX) )))
		);
		
		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();		
		# Set Title
		$Session->title = html_set_title(string_get_word('Vendors Page'));
		# Load module template
		template_load( 'vendors',false,$this);		
		system_garbage_collection();
		return true;		
	}
	/**
	 * Shows form page
	 * @return bool
	 */
	private function Form(){
		global $DB,$Session,$hiddens,$message,$preferences;
		global $vendor;
		#		
		$_sql_limit = 1;
		$_sql_where = '';
		# Get data if we are in edit mode
		if( $this->action === _Q_ACT_EDIT ){
			$_db_rs = app_vendors_data( (int)http_get_var( _Q_VAR_ID ) );
			if( !$_db_rs ){
				$Session->SetMessage( string_get_word( 'system_error_no_id' ) );
				$this->Main();
				exit();
			}
		}
		#Fields default values
		http_set_vars( $vendor,
			array(
				'vendor_name'	=> (string)$_db_rs['vendor_name']
			)
		);
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'vendors',
			_Q_VAR_ACTION		=> ( ( $this->action===_Q_ACT_NEW || $this->action===_Q_ACT_SAVE )?_Q_ACT_SAVE:_Q_ACT_MOD ),
			_Q_VAR_PAGE			=> (int)http_get_var(_Q_VAR_PAGE),			
			_Q_VAR_ID 				=> (int)http_get_var(_Q_VAR_ID),
			_Q_VAR_ORDER			=> (string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX	=> (string)urlencode(http_get_var(_Q_VAR_SEARCHBOX))
		);
		
		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();		
		# Load module template
		template_load( 'vendors.add' );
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

			html_send_header( http_get_link('vendors',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}
		
		// Validation
		try {
			$validateData = $_POST;

			$validationRules = [
				[
					'id' => 'vendor_name',
					'fieldName' => 'Vendor Name',
					'rules' => ['/^[a-zA-Z0-9\- ]+$/'],
					'errorMessage' => 'Invalid input. Only alphanumeric value with hyphen(-) and space allowed.',
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('vendors',array_merge( array( 'do'=> 'new' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('vendors',array_merge( array( 'do'=> 'new' )) ) );
			return true;
		}

		$message = '';
		$_success = true;
		$_return = _PAGE_MAIN;
		$_sql_limit = 1;
		$_sql_where = '';
		$_ctrl_pass = false;
		$_preferences = '';
		$_http_qry_str = array( 
			_Q_VAR_PAGE=>(int)http_get_var(_Q_VAR_PAGE),
			_Q_VAR_ORDER=>(string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX=>(string)http_get_var(_Q_VAR_SEARCHBOX)
		);
		# Data array
		$validate = array(
			array('s','vendor_name','Vendor name is missing')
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
			#Check if exists
			if( $message = $this->CheckExists( $this->action ) ){				
				$_success = false;
				$_return = _PAGE_FORM;
			}
		}
		#
		if( $_success ){
			#Prepare for database
			$_sql_ary = array(
				'vendor_name'	=> (string)http_get_var('vendor_name'),
			);			
			#
			if ($this->action == _Q_ACT_SAVE) {
				#Push more data to sql array
				$_sql_ary['total_devices'] = 0;
				
				#Run SQL query
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "info_vendors", $_sql_ary);
				
				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);
				
				#
				$_vendor_id = $DB_SECURE->getLastInsertId();
				$message = sprintf(string_get_word('Vendor %s has been added to the database'), http_get_var('vendor_name'));
				
			} elseif ($this->action == _Q_ACT_MOD) {
				#Run SQL query
				$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "info_vendors", $_sql_ary);
				
				// Adding the WHERE clause
				$build_update_result['query'] .= " WHERE vendor_id = ?";
				$build_update_result['queryParams'][] = (int)http_get_var(_Q_VAR_ID);
				$build_update_result['queryParamsType'] .= "i";
				
				$DB_SECURE->query(
					$build_update_result['query'],
					$build_update_result['queryParams'],
					$build_update_result['queryParamsType']
				);
				
				#
				$_vendor_id = http_get_var(_Q_VAR_ID);
				$message = sprintf(string_get_word('Vendor %s has been modified'), http_get_var('vendor_name'));
			}
			#Rebuild tables
			sql_rebuild_tables( array( 'info_vendors' ) );
		}

		#Audit
		$_audit = array(
			(int)$_vendor_id,
			(string)http_get_var('vendor_name')
		);
		system_set_audit( string_get_word( 'Vendor has been added / modified' ), $_audit );
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$message);
		}else{
			$Session->AssignMessage( $message );
			if( $_return == _PAGE_FORM )
				$this->Form();
			else
				html_send_header( http_get_link('vendors',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	 * Delete
	 * @return bool
	 */
	private function Delete() {
    global $DB_SECURE, $Session;
	
		#do we have matching csrf token?
		if (!validate_csrf_token($_GET['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('vendors',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}

		// Validation
		try {
			$validateData = $_GET;

			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'Vendor ID',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid vendor ID',
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('vendors',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('vendors',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}

    $vendorId = $_GET["id"];

    $_success = true;
    $message = string_get_word('system_error_could_not_delete');
    
    #Validate HTTP post data
    if (!http_validate_data(array(
			array('n', _Q_VAR_ID, 'system_error_no_id')
    ))) {
			$message = $Session->GetMessage();
			$_success = false;
    }
    
    #Get record
    $_vendor = ($_success) ? app_vendors_data((int)http_get_var(_Q_VAR_ID)) : false;
    
    #Check external / related tables
    $sql = "SELECT vendor_id FROM models WHERE vendor_id = ?";
    $sqlParams = [(int)http_get_var(_Q_VAR_ID)];
    $sqlParamsType = "i";
    
    $result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
    if ($result->getAffectedRows() > 0) {
			$message = string_get_word('One or more devices are related to this vendors. Cannot delete.');
			$_success = false;
    }
    
    #Proceed to delete record
    if ($_success) {
			#Delete vendors table
			$sql_query = "DELETE FROM info_vendors WHERE vendor_id = ?";
			$sqlParams = [(int)$_vendor['vendor_id']];
			$sqlParamsType = "i";
			
			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			$message = sprintf(string_get_word('Vendor <em>%s</em> has been deleted from the database.'), $_vendor['vendor_name']);
			
			#Rebuild tables
			sql_rebuild_tables(array('info_vendors'));
    }
    
    #Audit
    $_audit = array(
			(string)$_vendor['vendor_name']
    );
    system_set_audit(string_get_word('Vendor has been deleted'), $_audit);
    
    #
    if ((bool)http_get_var(_Q_VAR_AJAX)) {
        http_json_return($_success, $message);
    } else {
			$Session->AssignMessage($message);
			if (is_array($http_qry_str)) {
					$_arr_data = array_merge(array('do' => _Q_ACT_MAIN), $http_qry_str);
			} else {
					$_arr_data = array('do' => _Q_ACT_MAIN);
			}

			html_send_header(http_get_link('vendors', $_arr_data));
			return false;
    }
    exit();
}
	/**
	 * Do batch actions like delete, edit, etc
	 * @return bool
	 */
	private function Batch() {
    global $DB_SECURE, $Session, $cache;
	
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('vendors',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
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
					'fieldName' => 'Vendor IDs',
					'rules' => [$validateNumericArray],
					'errorMessage' => 'Invalid vendor ID.'
				],
			];
	
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
	
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('vendors',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('vendors',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}

    $_success = true;
    $message = string_get_word('system_error_could_not_batch');
    $http_qry_str = array(
			_Q_VAR_PAGE => 0,
			_Q_VAR_ORDER => (string)http_get_var(_Q_VAR_ORDER)
    );
    $tasks = array('delete', 'disable');
    $array_selected = array();
    $total_deleted = 0;
    
    #Check if task exists
    if (!in_array(http_get_var(_Q_VAR_TASK), $tasks)) {
			trigger_error(string_get_word('system_error_batch_action_not_found'), E_USER_ERROR);
			$message = string_get_word('system_error_batch_action_not_found');
			$_success = false;
    }
    
    #Validate HTTP post data
    if (!http_validate_data(array(
			array('a', 'sel-all', 'system_error_none_selected')
    ))) {
			$message = $Session->GetMessage();
			$_success = false;
    }
    
    #Choose case depending on task
    if ($_success) {
			#Selected items            
			$array_selected = array_values(http_get_var('sel-all'));
			
			switch (http_get_var(_Q_VAR_TASK)) {
				case('delete'): #Proceed to delete record
					#for each vendor id
					foreach ($array_selected as $_id) {
						#Delete vendors table
						$sql_query = "
							DELETE FROM info_vendors
							WHERE vendor_id = ?";
						
						$sqlParams = [
							(int)$_id
						];
						$sqlParamsType = "i";
						
						$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
						#Sum total rows deleted
						$total_deleted++;
					}
					#Rebuild tables
					sql_rebuild_tables(array('info_vendors'));
					#
					$message = sprintf(string_get_word('%s vendors have been deleted from the database'), $total_deleted);
					break;
			}
    }
    
    #
    system_set_audit(string_get_word('Batch process for vendors triggered'));
    
    #
    if ((bool)http_get_var(_Q_VAR_AJAX)) {
			http_json_return($_success, $message);
    } else {
			$Session->AssignMessage($message);
			html_send_header(http_get_link('vendors', array_merge(array('do' => _Q_ACT_MAIN), $http_qry_str)));
			return false;
    }
    exit();
	}
	/**
	 * Search if an user exists on the database, the condition is diferent if we need to save a new user or modify one
	 * @return bool false if user exists or any other validation
	 * @param string Action [save|modify]
	 */
	protected function CheckExists( $action ){
		global $DB_SECURE;
		if( empty( $action ) && $action!=_Q_ACT_SAVE && $action!=_Q_ACT_MOD ){
			trigger_error("There is no action defined, please contact the System Administrator", E_USER_ERROR);
		}		
		#Database field,HHTP post field,message
		$validate = array(
			array( 'vendor_name','vendor_name',string_get_word('Vendor already exists') )
		);		
		#Search every existent validation
		foreach( $validate as $k => $props ){		
			#Define
			$field = $props[0];
			$post = trim(http_get_var($props[1]));
			$msg = string_get_word($props[2]);
			#
			$sql_query = "
            SELECT vendor_id, {$field}
            FROM info_vendors
            WHERE {$field} = ?";
        
        $sqlParams = [$post];
        $sqlParamsType = "s";
        
        $result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
        $row = $result->findOne();
			if( $action==_Q_ACT_SAVE ){
				if( strtolower( trim( $row[$field] ) )==strtolower( $post ) && !empty( $row[$field] ) ){
					return $msg;
				}
			}elseif( $action==_Q_ACT_MOD ){
				if( strtolower( trim( $row[$field] ) )==strtolower( $post ) && (int)http_get_var(_Q_VAR_ID)!=$row['vendor_id'] && !empty( $row[$field] ) ){
					return $msg;					
				}
			}
		}
		return false;
	}
}
?>