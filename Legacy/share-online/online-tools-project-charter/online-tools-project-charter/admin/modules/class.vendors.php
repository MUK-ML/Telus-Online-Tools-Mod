<?php
/**
* @version $Id: class.vendors.php 2012-11-22 11:07 
* @package AppName
* @subpackage	Modules
* Index module class
*
* This file contains methods for vendors module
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
		1=>'vendor_name',
		/*2=>'',
		3=>'',
		4=>'',
		5=>'',*/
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
			case('check_vendorname'):
				$this->checkVendorName();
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
		global $data_vendors,$data_modules,$_sql_where;

		try {
			$validateData = $_POST;
			
			$validationRules = [
				[
					'id' => 'search',
					'fieldName' => 'Search',
					'mandatory' => false,
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('vendors',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('vendors',array( 'do'=>'main' )) );
			return true;
		}

		$where_clause = [
			"query" => "",
			"queryParams" => [],
			"queryParamsType" => ""
		];
		
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'vendors',
			_Q_VAR_ACTION		=> ''
		);

		#Do we have a search term?
		$_search_query = trim( http_get_var( _Q_VAR_SEARCHBOX ) );
		if( $_search_query != '' ){
			$_sql_where = " vendor_name like '%". $_search_query ."%'";
			$where_clause['query'] = "vendor_name LIKE ?";
			$where_clause['queryParams'][] = "%$_search_query%";
			$where_clause['queryParamsType'] = "s";
		} 
		
		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns[ $this->_f_default ], $this->_f_columns, http_get_var( _Q_VAR_ORDER ), $this->_f_order );
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
	
		$_total_vendors = app_vendors_data( -1 );

		$data_vendors = ( (int)$_total_vendors > 0 ) ? app_vendors_data( 0,$where_clause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,0 ) : null;	
		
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
			(int)$_total_vendors,
			(string)http_get_link( 'vendors', $_http_query )
		);		

		#get modules names
		$data_modules = app_modules_data(null);
		
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();

		# Load module template
		template_load( 'vendors',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the vendor form
	 * @return bool
	 */
	private function Form(){
		
		#global variables declared for vendors form template
		global $message,$Session;
		global $data_vendors, $data_modules, $data_tiers;
		global $dropdown;
		
		# For vendors form template
		$dropdown['data_vendor'] = app_vendors_data( null );
		$dropdown['data_enabled'] = app_enabled_data();
		$data_vendors = app_vendors_data(http_get_var('id'));
		$data_vendors['preferences'] = json_decode($data_vendors['preferences'],true);
		$whereArray = [
			'query' => 'enabled=? AND super_admin=? AND alias NOT IN(?,?)', 
			'queryParams' => [1, 0, "consumer_project", "m2m_project"], 
			'queryParamsType' => "iiss"
		];
		$data_modules = app_modules_data( null , $whereArray,'','name');
		$data_tiers = app_tiers_data( null );
		
		#generate new CSRF token
		create_csrf_token();	

		# Set message
		$message = $Session->GetMessage();
		
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'vendors.form' );
		system_garbage_collection();
		return true;		
	}
	
	/*
	* Function Save()
	* Saving the vendors form. Either a new vendor will be created or an existing vendor will be updated.
	* @param none
	* @Return none. vendors form will be saved.
	* Written by Kenny Wong
	*/	
	private function Save() {
		global $DB,$DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('vendors',array( 'do'=>'main' )) );
			return true;
		}

		try {
			$validateData = $_POST;
			
			$validationRules = [
				[
					'id' => 'vendorname',
					'fieldName' => 'Vendor Name',
					'mandatory' => true,
					'rules' => ['/^[A-Za-z ]+$/'],
					'errorMessage' => 'Invalid vendor name. Names can only contain alphabets, and space.'
				],
				[
					'id' => 'enabled',
					'fieldName' => 'Account Status',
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
				
				html_send_header( http_get_link('vendors',array( 'do'=>'form' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('vendors',array( 'do'=>'form' )) );
			return true;
		}
		
		//-------------------------------------------
		//	Get selected vendor and preferences values
		//-------------------------------------------
		$_vendor_id = http_get_var(_Q_VAR_ID);
		$_data_vendor = app_vendors_data( (int)$_vendor_id );
		$_data_modules = app_modules_data( null );
		$_data_vendor['preferences'] = json_decode($_data_vendor['preferences'],true);
		$_access = http_get_var('access');
		$_tiers = http_get_var('tiers');
		$_preference = array();
		//debug_screen($_data_vendor['preferences'],false);
		//debug_screen($_tiers , true); 
		
		//-------------------------------------------------------------
		//  Fixing preferences > access array to include checked and unchecked item
		//-------------------------------------------------------------
		foreach ($_data_modules as $module) {
        $_i = 0;			
				//Assigning module access
				if (isset($_access[$module['alias']])) {
          $_preference[$module['alias']]['enabled'] = true;                            
				} else {
          $_preference[$module['alias']]['enabled'] = false;
				} 
				//Assigning tiers
        foreach ($_tiers[$module['alias']] as $_id => $t) {
          $_tiers[$module['alias']][$_id] = $_i;
          $_i++;
        }
        ($_i==0)?'':$_preference[$module['alias']]['tiers']=array_flip($_tiers[$module['alias']]);
		}
	
		//Sorting arrays		
		ksort($_preference);
    //debug_screen($_preference, true);			
		$_data_vendor['preferences'] = $_preference;
		ksort($_data_vendor['preferences']);
		
		//-------------------------------
		//  Getting the values from PHP
		//-------------------------------
		$_sql_ary = array(
				'vendor_name'			=> (string)http_get_var('vendorname'),
				'enabled'					=> (int)http_get_var('enabled'),
				'preferences'			=>  json_encode($_data_vendor['preferences']),			
			);
			
		//-------------------------------
		//  Adding new user to database
		//-------------------------------			
		if ($_vendor_id == 0) {
			
			//Getting vendor name for new vendor
			$_sql_ary['vendor_name']=(string)http_get_var('vendorname');	
			$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "info_vendors", $_sql_ary);

			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			); 			

			//Getting the vendor data (for the id) after inserting a new user
			$where_clause = [
				'query' => "vendor_name=?",
				'queryParams' => [$_sql_ary['vendor_name']],
				'queryParamsType' => "s"
			];
			$_new_data = reset(app_vendors_data( null ,$where_clause));

			$_message = sprintf( string_get_word('Vendor <b>%s</b> has been added.'), (string)http_get_var('vendorname'));						
			system_set_audit( string_get_word( 'New Vendor Added' ), $_audit );	
			
    }
		//-------------------------------
		//	Updating existing vendor
		//-------------------------------
		else {
			
			//Updating vendors table
			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "info_vendors", $_sql_ary);

			$build_update_result['query'] .= " WHERE vendor_id = ?";
			$build_update_result['queryParams'][] = (int)$_vendor_id;
			$build_update_result['queryParamsType'] .= "i";

			$DB_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);
		
			//--------------------------------
			//  Printing the system message
			//--------------------------------
			if ($_data_vendor['vendor_name'] == (string)http_get_var('vendorname')) {
			  $_message = sprintf( string_get_word('Vendor <b>%s</b> has been updated.'), $_data_vendor['vendor_name']);
      } else {
        $_message = sprintf( string_get_word('Vendor <b>%s</b> has been updated to <b>%s</b>.'), $_data_vendor['vendor_name'], (string)http_get_var('vendorname') );
			}
			system_set_audit( string_get_word( 'Vendor Update' ), $_audit );							
		}

		#Unset
		unset( $_data_vendor );
		
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Main();
			else
				html_send_header( http_get_link('vendors',array_merge( array( 'do'=>_Q_ACT_MAIN ),(array)$_http_qry_str) ) );
			return true;
		}
		return true;
	}

	/**
	* ajax call: checking whether a vendor name exists in the database or not.
	* @return none. checkVendorNameExist() function will be invoked.
	*/	
	private function checkVendorName(){
		global $DB,$Session,$preferences;
		echo checkVendorNameExist();		
	}	
}
?>