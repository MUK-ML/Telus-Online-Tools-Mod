<?php
/**
* @version $Id: class.index.php 411 2019-11-27 19:05:03Z x119808 $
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
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1=>'vendor_name',
		2=>'project_name',
		3=>'model_name',
		4=>'oem_codename',
		5=>'commercial_name',
		6=>'date_added',
		7=>'device_lead_name',
		8=>'consumer',
	);
	/**
	*
	*/
	var $_f_default = 6;
	/**
	*
	*/
	var $_f_order = SQL_DESC;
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
			case( 'cancel' ):
				$this->Cancel();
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
		global $Session,$DB,$DB_SECURE,$DB_old,$hiddens,$pagination,$message,$preferences;
		global $data_projects, $data_projects_vendors, $data_projects_children,$data_asbuilt_projects;

		try {
			$validateData = array_merge($_POST);

			$filterOpenCheck = function($value) {
				return $value == "" || $value == "OPEN";
			};

			$validationRules = [
				[
					'id' => 'search',
					'rules' => ['no_script']
				],
				[
					'id' => 'filter-vendor',
					'rules' => ['numeric']
				],
				[
					'id' => 'filter-open',
					'rules' => [$filterOpenCheck]
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$messageHtml = "<h4>Validation error:</h5>";
				$messageHtml .= "<ul>";
			
				foreach($validator->getErrors() as $field => $error) {
					$messageHtml .= "<li>{$field} : {$error[0]}</li>";
				}
				$messageHtml .= "</ul>";
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('index',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode([
				'status' => 'error',
				'message' => 'Internal server error'
			]);
			exit;
		}

		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'index',
			_Q_VAR_ACTION		=> ''
		);
		$_filter_control = ( (string)http_get_var('filter') === 'true' ) ? true : false;
		/**
		* Get / Set defaults
		* We try to get all the defaults here, filtering etc from the database. 
		* If a filter has been set manually, it will be taken as top priority
		* Set filter_control to TRUE as we want to filter out the data
		*/
		if( ((int)$preferences['projects_filters']['vendor'] > 0 OR $preferences['projects_filters']['open'] != '') && !$_filter_control )
		{
			$_filter_control = true;
			http_set_var( 'filter-vendor', (int)$preferences['projects_filters']['vendor'] );
			http_set_var( 'filter-open', $preferences['projects_filters']['open'] );
		}

		$whereArray = [
			'query' => '',
			'queryParams' => [],
			'queryParamsType' => ''
		];

		#Get projects based on permission
		if( (bool)$preferences['group_preferences']['projects']['show_all'] )
		{
			$_sql_where	= '';
		}else{
			#only make this request when user doesn't have full permissions
			$_latest_release_ids = get_all_accessible_projects_for_user((int)$Session->user['U_USER_ID']);
			$placeholders = implode(',', array_fill(0, count($_latest_release_ids), '?'));
			$whereArray['query'] = "(p.project_id IN($placeholders))";
			$whereArray['queryParams'] = $_latest_release_ids;
			$whereArray['queryParamsType'] =  str_repeat('i', count($_latest_release_ids));
			$_sql_where	= ' (
				p.project_id IN ( ' .implode(",", $_latest_release_ids) . '))';
		}
		#Filter by parent projects only
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'parent_id=0';
		$whereArray['query'] .= ($whereArray['query']? ' AND ' : '') . "parent_id=?";
		$whereArray['queryParams'][] = 0;
		$whereArray['queryParamsType'] .= "i";

		#Set the condition for the filter dropdowns later on....
		$_sql_where_filter = $_sql_where;
		#More filtering.. did we set any filter?
		if( $_filter_control )
		{
			if( (int)http_get_var('filter-vendor') > 0 )
			{
				$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'p.vendor_id = ' . (int)http_get_var('filter-vendor');

				$whereArray['query'] .= ($whereArray['query']? ' AND ' : '') . "p.vendor_id=?";
				$whereArray['queryParams'][] = (int)http_get_var('filter-vendor');
				$whereArray['queryParamsType'] .= "i";
			}
			
			if( (string)http_get_var('filter-open') == 'OPEN' )
			{
				
				$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . '(p.status = "OPEN" OR EXISTS (SELECT * FROM projects WHERE parent_id=p.project_id AND STATUS="OPEN") )';

				$whereArray['query'] .= ($whereArray['query']? ' AND ' : '') . '(p.status=? OR EXISTS (SELECT * FROM projects WHERE parent_id=p.project_id AND STATUS=?) )';
				$whereArray['queryParams'] = array_merge($whereArray['queryParams'], ["OPEN", "OPEN"]);
				$whereArray['queryParamsType'] .= "ss";
				
			}
		}
		#Do we have a search term?
		$_search_query = trim( http_get_var( _Q_VAR_SEARCHBOX ) );
		
		#check consumer/m2m permission for this user
		if (isset($preferences['access']['consumer_project']) AND $preferences['access']['consumer_project']==0) {
			//do not show consumer projects for this user
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' );
			$_sql_where .= 'p.consumer<>"consumer"';

			$whereArray['query'] .= ($whereArray['query']? ' AND ' : '') . 'p.consumer<>?';
			$whereArray['queryParams'][] = "consumer";
			$whereArray['queryParamsType'] .= "s";
		}
		
		if (isset($preferences['access']['m2m_project']) AND $preferences['access']['m2m_project']==0) {
			//do not show m2m projects for this user
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' );
			$_sql_where .= 'p.consumer<>"M2M"';

			$whereArray['query'] .= ($whereArray['query']? ' AND ' : '') . 'p.consumer<>?';
			$whereArray['queryParams'][] = "M2M";
			$whereArray['queryParamsType'] .= "s";
		}		

		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns[ $this->_f_default ], $this->_f_columns, http_get_var( _Q_VAR_ORDER ), $this->_f_order );

		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		
		$_total_projects = app_projects_data( -1,$whereArray );

		if( $_search_query != '' ){
			#remove the sql limit if we have a search term
			$_sql_limit = 0;
		}

		$data_projects = ( (int)$_total_projects > 0 ) ? app_projects_data( null,$whereArray,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) : [];
		
		#if we have a search term, then do a keyword search on all project fields returned in $data_projects
		if( $_search_query != '' ){
			#all words must match something
			$_search_terms = explode(" ", $_search_query);
						
			#go through all returned projects and look for matching ones
			foreach($data_projects AS $_pid =>$_details) {
				#search fields: vendor_name,project_name,model_name,commercial_name,device_lead_name,consumer
				foreach ($_search_terms AS $word) {		
					if (stripos($_details['vendor_name'],$word) !== false) {
						continue;
					}
					elseif(stripos($_details['project_name'],$word) !== false) {
						continue;
					}
					elseif(stripos($_details['model_name'],$word) !== false) {
						continue;
					}
					elseif(stripos($_details['commercial_name'],$word) !== false) {
						continue;
					}
					elseif(stripos($_details['device_lead_name'],$word) !== false) {
						continue;
					}
					elseif(stripos($_details['consumer'],$word) !== false) {
						continue;
					}
					else {
						//cannot find a match for this keyword, we'll drop this project
						unset($data_projects[$_pid]);
						break;
					}
				}
			}
								
			#update the $_total_projects count after the keyword search filtering
			$_total_projects = count($data_projects);
		}	
		
		#Set pagination environment
		$_http_query = array(
			_Q_VAR_ORDER => http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX => urlencode( http_get_var(_Q_VAR_SEARCHBOX) ),
			#Filters
			'filter' => http_get_var('filter'),
			'filter-vendor' => (int)http_get_var('filter-vendor'),
			'filter-open' => (string)http_get_var('filter-open')
		);
		
		$pagination = html_pagination( 
			(int)$_sql_offset,
			(int)$preferences['results_per_page'],
			(int)$_total_projects,
			(string)http_get_link( 'index', $_http_query )
		);	

		//get user data
		$_db_user_rs = app_users_data( (int)$Session->user['U_USER_ID'] );
		if ($_db_user_rs['vendor_id'] != '') {
			$_vendor_where = 'p.vendor_id = '.$_db_user_rs['vendor_id'];
		}
		else {
			$_vendor_where = 'p.vendor_id <> 0';
		}
		/**
		*	Get all vendors that has at least 1 project
		*/		
		$_sql = "
			SELECT DISTINCT 
				v.vendor_name, 
				v.vendor_id
			FROM projects AS p
			LEFT JOIN info_vendors AS v ON v.vendor_id = p.vendor_id
			WHERE {$_vendor_where}
			ORDER BY v.vendor_name";

		$result = $DB_SECURE->query($_sql);
		$rows = $result->findAll();

		$data_projects_vendors = array();
		foreach ($rows as $_row) {
			$data_projects_vendors[(int)$_row['vendor_id']] = $_row;
		}

		/**
		* Get all mrs or children projects
		*/
		$_fields = 'p.project_id, p.project_name, p.model_name, p.model_number, p.parent_id, p.date_added, p.release_type, t.tier_name, v.vendor_name, r.release_name,p.percentage_completion,p.locked,p.status';
		$_sql_sort = 'r.custom_order ASC';
		$_sql_where = $_sql_group = $_sql_limit = $_sql_offset = '';

		$_sql_where = $DB_old->sql_in_set( 'p.parent_id' , array_keys( $data_projects ), false, true );
		$whereInArray = $DB_old->sql_in_set_secure( 'p.parent_id' , array_keys( $data_projects ), false, true );
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);				
		$data_projects_children = app_projects_data( null,$whereInArray,$_sql_group ,$_sql_sort, $_sql_limit, $_sql_offset, 0, $_fields );		
		foreach( $data_projects_children as $_id => $_data )
		{
			if ( $_data['status']!='CLOSED' AND $_data['status']!='CANCELLED') {
				$data_projects[$_data['parent_id']]['child_open'] = true;
			}
			$_data_projects_children[ $_data['parent_id'] ][] = $_data;
		}
		$data_projects_children = $_data_projects_children;
		
		/**
		* check if project is already on asbuilt?
		*/
		$data_asbuilt_projects = array();
		$_sql = "
			SELECT project_charter_id, latest_release
			FROM asbuilt_projects";

		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);

		$result = $DB_SECURE->query($q);
		$rows = $result->findAll();

		$data_asbuilt_projects = array();
		foreach ($rows as $_data) {
			$data_asbuilt_projects[$_data['project_charter_id']] = $_data['latest_release'];
		}
		
		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		# Extra tasks.. we save all user preferences based on filters, etc.
		if( $_filter_control )
		{
			$_pref = array(
				'vendor' 	=> (int)http_get_var('filter-vendor'),
				'open'		=> (string)http_get_var('filter-open')
			);
			app_save_user_preferences( 'projects_filters', $_pref );
		}
		# Load module template
		template_load( 'index',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Delete
	 * @return bool
	 */
	private function Delete(){
		global $DB,$DB_SECURE,$DB_old,$Session,$preferences;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('index',array( 'do'=>'main' )) );
			return true;
		}
		
		#		
		$_success = false;
		$_message = string_get_word( 'No action has been set' );
		/**
		*
		*/
		if( (bool)$preferences['group_preferences']['projects']['delete'] === false ){
			exit;
		}
		/**
		*
		*/
		switch( http_get_var('task') )
		{
			case('mass-delete'):
				#Get project information based on selection.. and access level
				if( (bool)$preferences['group_preferences']['projects']['show_all'] )
				{
					$_sql_where	= '';
				}else{
					#$_sql_where	= ' ( project_id IN ( SELECT project_id FROM projects_stakeholders WHERE user_id = ' . (int)$Session->user['U_USER_ID'] . '  ) OR project_id IN ( SELECT project_id FROM projects WHERE owner_id = ' . (int)$Session->user['U_USER_ID'] . '  ) ) ';
				}

				$projectIDToDelete = http_get_var('sel-all')? http_get_var('sel-all') : [];

				if(empty($projectIDToDelete)) {
					$Session->AssignMessage( "Please select atlease one project to delete" );
					html_send_header( http_site_url( false,true ) . http_site_url_module( 'index','main' ) . http_set_query_string( $_http_qry_str ) );	
				}

				$_sql_where = $DB_old->sql_in_set( 'p.project_id' , $projectIDToDelete , false, true );
				$whereInArray = $DB_old->sql_in_set_secure( 'p.project_id' , $projectIDToDelete , false, true );
		
				$_data_projects = app_projects_data( null, $whereInArray ) ;	
				foreach( $_data_projects as $_k => $_data )
				{
					$_projects .= $_data['project_name'] . ', ';
					/**
					* We need to know if the user has access to this project
					*/
					if( !app_user_project_access( (int)$_data['project_id'], (int)$Session->user['U_USER_ID'] ) ){
						trigger_error( string_get_word('Sorry, you dont have access to this project.'), E_USER_ERROR);
					}	
				}
				/**
				* Delete the projects...
				*/
				# Delete the records
				$whereClause = str_replace( 'p.','', $whereInArray['query']);
				$sql_delete_items = "DELETE FROM projects_items WHERE " . $whereClause;
				$DB_SECURE->query($sql_delete_items, $whereInArray['queryParams'], $whereInArray['queryParamsType']);

				$sql_delete_stakeholders = "DELETE FROM projects_stakeholders WHERE " . $whereClause;
				$DB_SECURE->query($sql_delete_stakeholders, $whereInArray['queryParams'], $whereInArray['queryParamsType']);

				$sql_delete_projects = "DELETE FROM projects WHERE " . $whereClause;
				$DB_SECURE->query($sql_delete_projects, $whereInArray['queryParams'], $whereInArray['queryParamsType']);

				/**/
				$_message = sprintf( string_get_word( 'The following projects have been deleted:<br /><i>%s</i>' ), preg_replace( '/, $/', '', $_projects ) );	
				$_audit_message = string_get_word( 'One or more projects have been deleted' );
			break;
			default:
				# Get prpoject info for informational purpose only
				$_data_projects = app_projects_data( (int)http_get_var('id') ) ;	
				# Delete the records
				$_sql = "DELETE FROM projects_items WHERE project_id = ?";
				$sqlParams = [(int)http_get_var('id')];
				$sqlParamsType = "i";
				$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			
				$_sql = "DELETE FROM projects_stakeholders WHERE project_id = ?";
				$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			
				$_sql = "DELETE FROM projects WHERE project_id = ?";
				$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				#Set message
				$_message = sprintf( string_get_word( 'Project <i>%s</i> has been deleted.' ), $_data_projects['project_name'] );	
				$_audit_message = string_get_word( 'Project has been deleted' );
		}	
		#Audit
		system_set_audit( $_audit_message );
		#Return info
		if( (bool)http_get_var( _Q_VAR_AJAX ) ){
			http_json_return( $_success, $_message );
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_site_url( false,true ) . http_site_url_module( 'index','main' ) . http_set_query_string( $_http_qry_str ) );			
		}
		return true;		
	}
		/**
	 * Cancel
	 * @return bool
	 */
	private function Cancel(){
		global $DB,$DB_SECURE,$Session,$preferences;
		#		
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('index',array( 'do'=>'main' )) );
			return true;
		}
		
		$_success = false;
		$_message = string_get_word( 'No action has been set' );
		/**
		*
		*/
		if( (bool)$preferences['group_preferences']['projects']['delete'] === false AND (bool)$preferences['group_preferences']['projects']['cancel'] === false){
			exit;
		}
		/**
		*
		*/
		# Get prpoject info for informational purpose only
		$_data_projects = app_projects_data( (int)http_get_var('id') ) ;	
		#update project
		$_sql = "UPDATE projects SET locked=?, status=? WHERE project_id = ?";
		$sqlParams = [1, 'CANCELLED', (int)http_get_var('id')];
		$sqlParamsType = "isi";
		$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		#Set message
		$_message = sprintf( string_get_word( 'Project <i>%s</i> has been cancelled.' ), $_data_projects['project_name'] );	
		$_audit_message = string_get_word( 'Project has been cancelled' );
		#Audit
		system_set_audit( $_audit_message );
		#Return info
		if( (bool)http_get_var( _Q_VAR_AJAX ) ){
			http_json_return( $_success, $_message );
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_site_url( false,true ) . http_site_url_module( 'index','main' ) . http_set_query_string( $_http_qry_str ) );			
		}
		return true;		
	}
}
?>