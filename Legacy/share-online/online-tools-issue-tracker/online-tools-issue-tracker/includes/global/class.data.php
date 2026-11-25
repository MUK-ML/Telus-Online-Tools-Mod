<?php
/**
* $Id: class.data.php 244 2015-07-14 19:58:04Z x119808 $
* Data handling class
*
* This file contains methods for data handling 
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Global
* @subpackage	Application
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/

defined( '_RUN' ) or die( 'Restricted access' );

/**
* Class definition
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Global
* @subpackage	Classes
*/
Abstract class Data{
	/*
	* Stores information for save/get
	*/	
	public $data = array();	
	/*
	* Fields to get from database
	*/	
	public $fields = array();	
	/**
	* Stores module name
	* @var string $module
	*/
	protected $module = '';
	/**
	* Stores action to execute
	* @var string $action
	*/
	protected $action = '';
	/**
	* Stores HTML display data
	* @var string $HTML
	*/
	public $HTML = '';
	/**
	* Stores user menu
	* @var string $userMenu
	*/
	public $userMenu = array();
	/**
	* Stores pagination information in case we need it
	* @var array $pagination
	*/
	public $pagination = array();
	/**
	* Stores dictionaries loaded words
	* @var array $lang
	*/
	public $lang = array();	
	/**
	* Error message 
	*/	
	public $message = '';
	/**
	* Defaults values 
	*/	
	protected $default = array();
	/**
	* What kind of action to commit 
	*/	
	protected $DBAction = '';
	/**
	* Validation key
	*/	
	protected $validationKey = '';
	/**
	* Total rows per page
	*/		
	protected $rowsPerPage = 20;
	/**
	* Total rows in a query
	*/		
	protected $dataCount = 0;
	/**
	 * 
	 * @var unknown_type
	 */
	protected $extraQueryString = '';
	/**
	 * Loads the application data, this is the application wrapper
	 * 
	 * @return bool True when application loads
	 */
	public function LoadApp(){
		global $Session;
		
		if( !$Session->valid ){
			$this->message = (empty($Session->message))?$this->message:$Session->message;
			return false;
		}
		
		// If we have a session message override the one from the class
		$this->message = (empty($Session->message))?$this->message:$Session->message;
		
		// Get the user menu
		$this->UserMenu();
		
		return true;
	}
	/**
	 * 
	 * @return unknown_type
	 */
	function UserMenu(){
		global $Session;

		if( $Session->valid )
			$this->CreateMenu();		
	}
	/**
	 * Set the default values for the html page (forms)
	 * @return bool True when function finished
	 * @param array Associative array  where pos[0] is the data passed via POST and pos[1] is taken from database if available 
	 */
	function SetVars( $array ){
		global $vars;
		foreach( $array as $k=>$v ){
			$value = (!empty($vars[$k]))?$vars[$k]:$v;
			$this->default[$k] = $value;			
		}		
		return true;
	}
	/**
	* Save information into the database, the infroamtion stored here msut be straight forward
	* If you need to update a table with specific characterisstics, do it within the extended class
	* @return True if transaction commited 
	* @param string Table name to save to
	* @param string condition for modifying
	*/	
	protected function SaveData($table,$where=''){
		global $DB,$DB_old,$Session;

		$sql = $DB_old->sql_build_array((($this->DBAction == 'save') ? 'INSERT' : 'UPDATE'), $this->data);
		//$DB->sql_transaction('begin');
		if( $this->DBAction == 'save' ){
			$DB->query('INSERT INTO '.$table.$sql);
			$this->lastId = $DB->insert_id;
		}else{
			$DB->query('UPDATE '.$table.' SET '.$sql.' '.(empty($where)?'':'WHERE '.$where));
		}	
		//$DB->sql_transaction('commit');
		// Create the form validation key in the session to prevent double submission
		if( $this->validationKey ){
			Session::AssignVars( array('formValKey' => $this->validationKey) );
		}		
		return true;
	}
	
	
	protected function SaveData_secure($table, $where = []) {
		global $DB_SECURE, $DB_old, $Session;

		if ($this->DBAction == 'save') {
			// Handle INSERT
			$build_insert_result = $DB_old->sql_build_array_secure("INSERT", $table, $this->data);
			//we undo the htmlentities in sanitize input function, as it will be saved as html entities during insert query later on
			function decode($toDecode) {
				return html_entity_decode($toDecode);
			}
			$build_insert_result['queryParams'] = array_map('decode',$build_insert_result['queryParams']);
			
			$result = $DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
			);
			
			$this->lastId = $DB_SECURE->getLastInsertId();

		} else {
			// Handle UPDATE
			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", $table, $this->data);
			
			// If where clause is provided, add it to the query
			if (!empty($where)) {
				$build_update_result['query'] .= " WHERE " . $where['query'];
				$build_update_result['queryParams'] = array_merge(
					$build_update_result['queryParams'],
					$where['queryParams']
				);
				$build_update_result['queryParamsType'] .= $where['queryParamsType'];
			}
			
			$result = $DB_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);
		}

		// Create the form validation key in the session to prevent double submission
		if ($this->validationKey) {
				Session::AssignVars(['formValKey' => $this->validationKey]);
		}

		return true;
	}
	/**
	 * Multi insert an array of data into the database
	 * @param string Table name to insert
	 * @param array Data to insert
	 * @return bool True when action commited 
	 */
	function MultiInsert($table, $arrData) {
    global $DB_SECURE, $DB_old;
    
		if(empty($arrData)) {
			return true;
		}

    $build_insert_result = $DB_old->sql_build_array_secure("MULTI_INSERT", $table, $arrData);
    
    $DB_SECURE->query(
			$build_insert_result['query'],
			$build_insert_result['queryParams'],
			$build_insert_result['queryParamsType']
    );

    return true;
	}
	/**
	* Delete information from the database
	* 
	* @return bool True when record deleted
	*/
	protected function DeleteData(){
		//TODO: Delete data from database (global)
		
		return true;
	}
	/**
	* Get information from the database
	* 
	* @return True if query executed
	* @param string query to execute
	*/
	protected function GetData( $query ){
		global $DB;
		
		$this->data = array();
		
		$result = $DB->query( $query );
		$x = 0;
		if( $result ){
			while( $row=$result->fetch_assoc() ){
				foreach( $row as $field=>$value ){
					$this->data[$x][$field] = string_unclean_value( $value );
				}
				$x++;
			}
		}else{
			return false;
		}
		if ($result) {
			mysqli_free_result($result);
		}
		
		return true;
	}
	protected function GetData_secure( $queryArray ){
		global $DB_SECURE;
		
		$this->data = array();
		
		$result = $DB_SECURE->query($queryArray['query'], $queryArray['queryParams'], $queryArray['queryParamsType']);
		$rows = $result->findAll();

		$x = 0;
		if($DB_SECURE->getAffectedRows() > 0){
			foreach($rows as $row){
				foreach($row as $field=>$value){
					$this->data[$x][$field] = string_unclean_value( $value );
				}
				$x++;
			}
		}else{
			return false;
		}
		return true;
	}
	/**
	* Get information from the database
	* 
	* @return True if query executed
	* @param string query to execute
	* @execute without string_unclean_value
	*/
	protected function GetData_no_unclean( $query ){
		global $DB;
		
		$this->data = array();
		
		$result = $DB->query( $query );
		$x = 0;
		if( $result ){
			while( $row=$result->fetch_assoc() ){
				foreach( $row as $field=>$value ){
					$this->data[$x][$field] = $value;
				}
				$x++;
			}
		}else{
			return false;
		}
		if ($result) {
			mysqli_free_result($result);
		}
		
		return true;
	}
	protected function GetData_no_unclean_secure( $queryArray ){
		global $DB_SECURE;
		
		$result = $DB_SECURE->query($queryArray['query'], $queryArray['queryParams'], $queryArray['queryParamsType']);
		$rows = $result->findAll();

		$x = 0;
		$this->data = array();
		if($DB_SECURE->getAffectedRows() > 0){
			foreach($rows as $row){
				foreach( $row as $field=>$value ){
					$this->data[$x][$field] = $value;
				}
				$x++;
			}
		}else{
			return false;
		}

		return true;
	}
	/**
	 * Get the total count from a table
	 * @return int Total rows in a query
	 * @param string Table name
	 * @param string Field to count 
	 * @param string Query condition
	 */
	function GetCount( $table,$field,$where='' ){
		global $DB;
		
		// Set query
		$sql = $DB->query("
			SELECT COUNT(".$field.") AS total 
			FROM ".$table."
			".( (!empty( $where ))?'WHERE '.$where:'' )."
		");
		
		$row = $sql->fetch_assoc();

		$this->dataCount = empty($row['total'])?0:$row['total'];
		
		return $this->dataCount;
	}
	function GetCountSecure($table,$field,$where=[]){
		global $DB_SECURE;
		
		// Set query
		$query = "
			SELECT COUNT($field) AS total
			FROM $table";
		$queryParams = [];
		$queryParamsType = "";

		if(!empty($where) && !empty($where['query'])) {
			$query .= " WHERE {$where['query']}";
			$queryParams = $where['queryParams'];
			$queryParamsType = $where['queryParamsType'];
		}

		$result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		
		$row = $result->findOne();

		$this->dataCount = empty($row['total'])?0:$row['total'];
		
		return $this->dataCount;
	}
	/**
	* Validate input data and set class error message
	* @return void
	* @param array Data to be validated
	* @param array Flag for returning all errors or one by one
	*/
	protected function Validate( $data,$checkAll=false ){
		global $vars;

		$msg = '';
		$error = false;

		foreach( $data as $key => $info ){
		
			$fieldName 	= $info[0];
			$fieldType 	= $info[1];
			$dictionary = $info[2];
			$fieldValue = $vars[$fieldName];

			switch( $fieldType ){
				case('n'): #numeric
					if( !is_numeric($fieldValue) || $fieldValue<1 ) $error = true;
				break;
				case('s'): #string
					if( empty($fieldValue) ) $error = true;
				break;
				case('a'): #array
					if( count($fieldValue) <1 ) $error = true;
				break;
				case('d'): #date
					if( !empty($fieldValue) ){
						if( !date_validation($fieldValue) ) $error = true;
					}
				break;
				case('u'): #url
					if( !empty($fieldValue) ){
						if( !http_url_validation($fieldValue) ) $error = true;
					}
				break;
				case('m'): #email
					if( !empty($fieldValue) ){
						if( !http_email_validation($fieldValue) ) $error = true;
					}
				break;
				default:
					$msg = '';
				break;
			}
			
			$msg .= ($error)?$this->lang[(string)$dictionary]:'';
			
			if( $error && empty($msg) ) $msg = 'An unspecified error ocurred.';
			
			// Do we have an error?, if we do and $checkAll set to false exit switch
			if( !empty($msg) ){
				if( !$checkAll ) break(1);
			}
		}
		if( empty( $msg ) ){
			return true;
		}else{
			$this->message = $msg;
			return false;
		}
		return true;
	}
	/**
	* Creates the menu based on the internal application functions
	* this allows the developer to create a customize menu
	* @return bool True when menu is created
	*/
	protected function CreateMenu(){
		global $Session;

		if( !function_exists('app_html_menu') ) return false;
		
		list( $html ) = app_html_menu( $this->extraQueryString  );
		
		$this->userMenu['html'] = $html;
		
		return true;
	}
	/**
	 * Creates a row or div when no data is found
	 * @param string Type of HTML code
	 * @return string HTML with information
	 */
	function SetNoRecordsFound( $type='table',$colspan=0 ){

		$myColspan = count($this->fields);
		$myColspan = ( empty($myColspan) || $colspan>0 )?$colspan:$myColspan;
		//TODO: HTML FILE
		if ($type=='table'){
			return '<tr><td colspan="'.$myColspan.'" align="center">NO RECORDS FOUND</td></tr>';
		}
	}
}
?>