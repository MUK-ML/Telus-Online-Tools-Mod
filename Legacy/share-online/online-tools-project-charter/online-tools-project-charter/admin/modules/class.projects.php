<?php
/**
* @version $Id: class.projects.php 40 2012-11-13 16:16:37Z t864604 $
* @package AppName
* @subpackage	Modules
* Index module class
*
* This file contains methods for projects module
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
class Projects{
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
		5=>'tier_name',
		6=>'date_added',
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
			case( 'reopen' ):
				$this->reOpen();
			break;
			case( 'reopen_draft' ):
				$this->reOpen_draft();
			break;
			case( 'reopen_backfill' ):
				$this->reOpenBackfill();
			break;
			case( 'reopen_backfill_draft' ):
				$this->reOpenBackfill_draft();
			break;
			case( 'close_project' ):
				$this->close_project();
			break;
			case( 'toggle' ):
				$this->toggleAccess();
			break;
			case( 'grantAccess' ):
				$this->grantAccess();
			break;
			case( 'removeAccess' ):
				$this->removeAccess();
			break;
			case( 'projectsAccess' ):
				$this->projectsAccess();
			break;
			case( 'userAccess' ):
				$this->userAccess();
			break;
			case('access_save'):
				$this->UserAccessSave();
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
		global $Session,$DB,$DB_old,$hiddens,$pagination,$message,$preferences;
		global $data_projects, $data_projects_vendors, $data_projects_children;
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'projects',
			_Q_VAR_ACTION		=> ''
		);
		$_filter_control = ( (string)http_get_var('filter') === 'true' ) ? true : false;

		try {
			$validateData = $_POST;
			
			$validationRules = [
				[
					'id' => 'search',
					'fieldName' => 'Search',
					'mandatory' => false,
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
				],
				[
					'id' => 'filter-vendor',
					'fieldName' => 'Vendor Filter',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'filter-status',
					'fieldName' => 'Status Filter',
					'mandatory' => false,
					'rules' => ['/^(|OPEN|CLOSED|BACKFILL|CANCELLED)$/'],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}

		/**
		* Get / Set defaults
		* We try to get all the defaults here, filtering etc from the database. 
		* If a filter has been set manually, it will be taken as top priority
		* Set filter_control to TRUE as we want to filter out the data
		*/
		
		//check if any one of the filter is being used this time.  If yes, we pull saved preference for other filters
		if ($_filter_control) {
			if ((int)http_get_var('filter-vendor') > 0) {
				http_set_var( 'filter-status', $preferences['projects_filters']['status'] );
			}
			elseif (in_array((string)$preferences['projects_filters']['status'],array('OPEN','CLOSED','BACKFILL','CANCELLED')))
			{
				http_set_var( 'filter-vendor', (int)$preferences['projects_filters']['vendor'] );
			}
		}		
		else {//if no filter being used at all, we check for saved preferences
			if ((int)$preferences['projects_filters']['vendor'] > 0) {
				http_set_var( 'filter-vendor', (int)$preferences['projects_filters']['vendor'] );
				$_filter_control = true;
			}
			
			if( in_array((string)$preferences['projects_filters']['status'],array('OPEN','CLOSED','BACKFILL','CANCELLED')))
			{
				http_set_var( 'filter-status', $preferences['projects_filters']['status'] );
				$_filter_control = true;
			}
		}

		$where_clause = [
			'query' => "",
			'queryParams' => [],
			'queryParamsType' => ""
		];
		
		#Get projects based on permission
		if( (bool)$preferences['group_preferences']['projects']['show_all'] )
		{
			$_sql_where	= '';
		}else{
			$_sql_where	= ' ( p.project_id IN ( SELECT project_id FROM projects_stakeholders WHERE user_id = ' . (int)$Session->user['U_USER_ID'] . '  ) OR p.project_id IN ( SELECT project_id FROM projects WHERE owner_id = ' . (int)$Session->user['U_USER_ID'] . '  ) OR p.project_id IN ( SELECT project_id FROM users_projects WHERE user_id = ' . (int)$Session->user['U_USER_ID'] . '  ) ) ';

			$where_clause['query'] .= "(p.project_id IN (SELECT project_id FROM projects_stakeholders WHERE user_id=?) OR p.project_id IN (SELECT project_id FROM projects WHERE owner_id=?) OR p.project_id IN (SELECT project_id FROM users_projects WHERE user_id=?))";
			$where_clause['queryParams'] = array_merge($where_clause['queryParams'], [(int)$Session->user['U_USER_ID'], (int)$Session->user['U_USER_ID'], (int)$Session->user['U_USER_ID']]);
			$where_clause['queryParamsType'] .= "iii";

		}
		#Filter by parent projects only
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'parent_id=0';
		
		if(!empty($where_clause['query'])) {
			$where_clause['query'] .= " AND ";
		}
		$where_clause['query'] .= "parent_id=?";
		$where_clause['queryParams'][] = 0;
		$where_clause['queryParamsType'] = "i";

		$whereInArray = $DB_old->sql_in_set_secure( 'p.tier_id' , explode( ',', $preferences['group_preferences']['projects']['tier_access'] ), false, true );

		if(!empty($whereInArray['query'])) {
			$where_clause['query'] .= " AND " . $whereInArray['query'];
			$where_clause['queryParams'] = array_merge($where_clause['queryParams'], $whereInArray['queryParams']);
			$where_clause['queryParamsType'] .= $whereInArray['queryParamsType'];
		}
		
		#Filter tiers based on group access		
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . $DB_old->sql_in_set( 'p.tier_id' , explode( ',', $preferences['group_preferences']['projects']['tier_access'] ), false, true );
		#Set the condition for the filter dropdowns later on....
		$_sql_where_filter = $_sql_where;
		$where_filter_array = [
			'query' => $where_clause['query'],
			'queryParams' => $where_clause['queryParams'],
			'queryParamsType' => $where_clause['queryParamsType']
		];
		#More filtering.. did we set any filter?
		if( $_filter_control )
		{
			if( (int)http_get_var('filter-vendor') > 0 )
			{
				$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'p.vendor_id = ' . (int)http_get_var('filter-vendor');

				if(!empty($where_clause['query'])) {
					$where_clause['query'] .= " AND ";
				}
				$where_clause['query'] .= "p.vendor_id=?";
				$where_clause['queryParams'][] = (int)http_get_var('filter-vendor');
				$where_clause['queryParamsType'] .= "i";

			}
			
			if( in_array(http_get_var('filter-status'),array('OPEN','CLOSED','BACKFILL','CANCELLED'))  )
			{
				$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . '(p.status = "' . http_get_var('filter-status') .'" OR EXISTS (SELECT * FROM projects WHERE parent_id=p.project_id AND STATUS="'. http_get_var('filter-status').'") )';

				if(!empty($where_clause['query'])) {
					$where_clause['query'] .= " AND ";
				}
				// $where_clause['query'] .= "(p.status=? OR EXISTS (SELECT * FROM projects WHERE parent_id=p.project_id AND STATUS=?))";
				$where_clause['query'] .= "p.status=?";
				$where_clause['queryParams'][] = http_get_var('filter-status');
				// $where_clause['queryParams'][] = http_get_var('filter-status');
				$where_clause['queryParamsType'] .= "s";
			}
		}
		#Do we have a search term?
		$_search_query = trim( http_get_var( _Q_VAR_SEARCHBOX ) );
				
		if( $_search_query != '' ){
			$_search_terms = explode(" ", $_search_query);
			
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' );
			if(!empty($where_clause['query'])) {
				$where_clause['query'] .= " AND ";
			}
				
			foreach ($_search_terms AS $word) {
				$_sql_where .= "(";
				$_sql_where .= " project_name LIKE '% ". $word ." %' OR project_name LIKE '". $word ." %' OR project_name LIKE '% ". $word ."' OR project_name='". $word ."'";
				$_sql_where .= " OR model_name LIKE '% ". $word ." %' OR model_name LIKE '". $word ." %' OR model_name LIKE '% ". $word ."' OR model_name='". $word ."'";
				$_sql_where .= " OR t.tier_name = '". $word ."') AND ";

				$where_clause['query'] .= "(project_name LIKE ? OR project_name LIKE ? OR project_name LIKE ? OR project_name=? OR model_name LIKE ? OR model_name LIKE ? OR model_name LIKE ? OR model_name=? OR t.tier_name=?) AND ";
				$where_clause['queryParams'] = array_merge($where_clause['queryParams'], [
					"% $word %",
					"$word %",
					"% $word",
					$word,
					"% $word %",
					"$word %",
					"% $word",
					$word,
					$word,
				]);
				$where_clause['queryParamsType'] .= "sssssssss";
			}
			$_sql_where = substr($_sql_where, 0 , -5);
			$where_clause['query'] = substr($where_clause['query'], 0 , -5);
		}
		
		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns[ $this->_f_default ], $this->_f_columns, http_get_var( _Q_VAR_ORDER ), $this->_f_order );
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);				
		$_total_projects = app_projects_data( -1,$where_clause );
		$data_projects = ( (int)$_total_projects > 0 ) ? app_projects_data( null,$where_clause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) : null;	
		#Set pagination environment
		$_http_query = array(
			_Q_VAR_ORDER => http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX => urlencode( http_get_var(_Q_VAR_SEARCHBOX) ),
			#Filters
			'filter' => http_get_var('filter'),
			'filter-vendor' => (int)http_get_var('filter-vendor'),
			'filter-status' => (int)http_get_var('filter-status')
		);
		$pagination = html_pagination( 
			(int)$_sql_offset,
			(int)$_sql_limit,
			(int)$_total_projects,
			(string)http_get_link( 'projects', $_http_query )
		);		
		/**
		*	Get all projects for per vendors (to filter out)
		*/
		$_fields = 'DISTINCT( v.vendor_name ), v.vendor_id';
		$_sql_sort = 'v.vendor_name';
		$_sql_limit = 0;
		$_sql_offset = 0;
		$data_projects_vendors = app_projects_data( null,$where_filter_array,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset, false, $_fields, 'vendor_id' );		
		/**
		* Get all mrs or children projects
		*/
		$_fields = 'p.project_id, p.project_name, p.model_name, p.model_number, p.parent_id, p.date_added, t.tier_name, v.vendor_name, r.release_name,p.percentage_completion,p.locked,p.status';
		$_sql_sort = 'r.custom_order ASC';
		$_sql_where = $_sql_group = $_sql_limit = $_sql_offset = '';
		$_sql_where = $DB_old->sql_in_set( 'p.parent_id' , array_keys( (array)$data_projects ), false, true );

		$where_array = $DB_old->sql_in_set_secure('p.parent_id' , array_keys( (array)$data_projects ), false, true);

		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);				
		$data_projects_children = app_projects_data( null,$where_array,$_sql_group ,$_sql_sort, $_sql_limit, $_sql_offset, 0, $_fields );		
		foreach( $data_projects_children as $_id => $_data )
		{
			$_data_projects_children[ $_data['parent_id'] ][] = $_data;
		}
		$data_projects_children = $_data_projects_children;
		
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
				'vendor' => (int)http_get_var('filter-vendor'),
				'status' => http_get_var('filter-status')
			);
			
			app_save_user_preferences( 'projects_filters', $_pref );
		}

		# Load module template
		template_load( 'projects',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the project access page for specific user
	 * @return bool
	 */
	private function projectsAccess(){
		global $Session,$DB,$DB_old,$hiddens,$pagination,$message,$preferences;
		global $data_projects, $data_projects_vendors, $data_projects_children;
		global $data_user_access, $data_user_info, $data_user;

		try {
			$validateData = $_POST;
			
			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'Project ID',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid Project ID.',
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}
		
		#get user data
		$data_user = app_users_data(http_get_var('id'));
				
		#get all projects that this user has access to
		$data_user_access = app_user_project_relation_data(http_get_var('id'));
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'projects',
			_Q_VAR_ACTION		=> ''
		);
		$_filter_control = ( (string)http_get_var('filter') === 'true' ) ? true : false;
		/**
		* Get / Set defaults
		* We try to get all the defaults here, filtering etc from the database. 
		* If a filter has been set manually, it will be taken as top priority
		* Set filter_control to TRUE as we want to filter out the data
		*/
		if( (int)$preferences['projectsAccess_filters']['vendor'] > 0 && !$_filter_control )
		{
			$_filter_control = true;
			http_set_var( 'filter-vendor', (int)$preferences['projectAccess_filters']['vendor'] );
		}

		$whereArray = [
			"query" => "",
			"queryParams" => [],
			"queryParamsType" => ""
		];

		#Get projects based on user's group type (show all if not a vendor)
		if( is_null($data_user['vendor_id'] ))
		{
			$_sql_where	= '';
		}else{
			$_sql_where	= ' p.vendor_id='. $data_user['vendor_id'];
			$whereArray['query'] = ' p.vendor_id=?';
			$whereArray['queryParams'][] = (int)$data_user['vendor_id'];
			$whereArray['queryParamsType'] .= 'i'; 
		}
		#Filter by parent projects only
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'parent_id=0';
		$whereArray['query'] .= ($whereArray['query']? ' AND ' : '') . 'parent_id=?';
		$whereArray['queryParams'][] = 0;
		$whereArray['queryParamsType'] .= "i"; 
		

		#Filter tiers based on group access		
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . $DB_old->sql_in_set( 'p.tier_id' , explode( ',', $preferences['group_preferences']['projects']['tier_access'] ), false, true );

		$whereInArray = $DB_old->sql_in_set_secure('p.tier_id' , explode( ',', $preferences['group_preferences']['projects']['tier_access'] ), false, true);
		$whereArray['query'] .= ($whereArray['query']? ' AND ' : '') . $whereInArray['query'];
		$whereArray['queryParams'][] = array_merge($whereArray['queryParams'], $whereInArray['queryParams']);
		$whereArray['queryParamsType'] .= $whereInArray['queryParamsType']; 


		#Set the condition for the filter dropdowns later on....
		$_sql_where_filter = $_sql_where;
		$whereFilterArray = $whereArray;
		#More filtering.. did we set any filter?
		if( $_filter_control )
		{
			if( (int)http_get_var('filter-vendor') > 0 )
			{
				$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'p.vendor_id = ' . (int)http_get_var('filter-vendor');

				$whereArray['query'] .= ($whereArray['query']? ' AND ' : '') . 'p.vendor_id=?';
				$whereArray['queryParams'][] = (int)http_get_var('filter-vendor');
				$whereArray['queryParamsType'] .= "i";
			}
		}
		#Do we have a search term?
		$_search_query = trim( http_get_var( _Q_VAR_SEARCHBOX ) );
		if( $_search_query != '' ){
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . "MATCH(keywords) AGAINST('".(string)$_search_query."' IN BOOLEAN MODE)";

			$whereArray['query'] .= ($whereArray['query']? ' AND ' : '') . "MATCH(keywords) AGAINST(? IN BOOLEAN MODE)";
			$whereArray['queryParams'][] = (string)$_search_query;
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
		$data_projects = ( (int)$_total_projects > 0 ) ? app_projects_data( null,$whereArray,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) : null;	
		#Set pagination environment
		$_http_query = array(
			_Q_VAR_ORDER => http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX => urlencode( http_get_var(_Q_VAR_SEARCHBOX) ),
			#Filters
			'filter' => http_get_var('filter'),
			'filter-vendor' => (int)http_get_var('filter-vendor')
		);
		$pagination = html_pagination( 
			(int)$_sql_offset,
			(int)$_sql_limit,
			(int)$_total_projects,
			(string)http_get_link( 'projects', $_http_query ).'&do=projectsAccess&id='.http_get_var('id')
		);		
		/**
		*	Get all projects for per vendors (to filter out)
		*/
		$_fields = 'DISTINCT( v.vendor_name ), v.vendor_id';
		$_sql_sort = 'v.vendor_name';
		$_sql_limit = 0;
		$_sql_offset = 0;
		$data_projects_vendors = ( (int)$_total_projects > 0 ) ? app_projects_data( null,$whereFilterArray,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset, false, $_fields, 'vendor_id' ) : null;		
		/**
		* Get all mrs or children projects
		*/
		$_fields = 'p.project_id, p.project_name, p.model_name, p.model_number, p.parent_id, p.date_added, v.vendor_name, r.release_name,p.percentage_completion,p.locked,p.status';
		$_sql_sort = 'r.custom_order ASC';
		$_sql_where = $_sql_group = $_sql_limit = $_sql_offset = '';
		$_sql_where = $DB_old->sql_in_set( 'p.parent_id' , array_keys( $data_projects ), false, true );
		$whereInArray = $DB_old->sql_in_set_secure( 'p.parent_id' , array_keys( $data_projects ), false, true );
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);				
		$data_projects_children = app_projects_data( null,$whereInArray,$_sql_group ,$_sql_sort, $_sql_limit, $_sql_offset, 0, $_fields );		
		foreach( $data_projects_children as $_id => $_data )
		{
			$_data_projects_children[ $_data['parent_id'] ][] = $_data;
		}
		$data_projects_children = $_data_projects_children;
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		# Extra tasks.. we save all user preferences based on filters, etc.
		if( $_filter_control )
		{
			$_pref = array(
				'vendor' => (int)http_get_var('filter-vendor')
			);
			app_save_user_preferences( 'projects_filters', $_pref );
		}
		# Load module template
		template_load( 'projects.projectsAccess',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * toggleAccess
	 * written by: Iris Wu
	 * @return bool
	 */
	private function toggleAccess(){
		global $DB,$DB_SECURE,$Session,$preferences;

		try {
			$validateData = $_POST;
			
			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'Project ID',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid Project ID.',
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}
		
		$_idArr=explode("::",http_get_var('id'));
		$_uid=$_idArr[1];
		$_pid=$_idArr[0];
		
		#		
		$_success = false;
		$_message = string_get_word( 'No action has been set' );
		/**
		*
		*/
		
		#check if user already has access to this project
		$whereArray = [
			"query" => 'p.project_id=?',
			"queryParams" => [$_pid],
			"queryParamsType" => "i"
		];
		$data_project_relation = app_user_project_relation_data($_uid,$whereArray);
		
		if ($data_project_relation) {
			#have access, then remove access
			# remove users projects relation for project charter
			$_sql = "
					DELETE FROM users_projects 
					WHERE project_id = ? 
					AND user_id = ?";

			$sqlParams = [
					(int)$_pid,
					(int)$_uid
			];
			$sqlParamsType = "ii";

			$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			
			/**/
			#get project name
			$_data_projects = app_projects_data( $_pid) ;
			$_message = sprintf( string_get_word( 'Removed user access for project:'. $_data_projects['project_name'] ));	
			$_audit_message = string_get_word( 'Toggled user access for project:'. $_data_projects['project_name'] );
		}
		else {
			#no access, then grant access
			
			#check if project_id+user_id row already exist on the table
			$user_access = app_check_users_projects($_uid,$_pid);
			
			if ($user_access) {
				$_sql = "
					UPDATE users_projects 
					SET project_charter = ? 
					WHERE project_id = ? 
					AND user_id = ?";
		
				$sqlParams = [
					1,
					(int)$_pid,
					(int)$_uid
				];
				$sqlParamsType = "iii";
		
				$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			} else {
				$_sql = "
					INSERT INTO users_projects 
					(project_id, user_id, project_charter) 
					VALUES (?, ?, ?)";
		
				$sqlParams = [
					(int)$_pid,
					(int)$_uid,
					1
				];
				$sqlParamsType = "iii";
		
				$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			}
			/**/
			#get project name
			$_data_projects = app_projects_data( $_pid) ;
			$_message = sprintf( string_get_word( 'Granted user access for project:'. $_data_projects['project_name'] ));	
			$_audit_message = string_get_word( 'Toggled user access for project:'. $_data_projects['project_name'] );
		}
			
		
		
		#Audit
		system_set_audit( $_audit_message );
		#Return info
		if( (bool)http_get_var( _Q_VAR_AJAX ) ){
			http_json_return( $_success, $_message );
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_site_url( false,true ) . http_site_url_module( 'projects','projectsAccess' ) . '&id='.$_uid );			
		}
		return true;		
	}
	/**
	 * Screen for users access for specific project
	 * @return bool
	 */
	private function UserAccess(){
		global $Session,$DB,$DB_SECURE,$hiddens;
		global $data_project,$data_users,$data_users_stakeholders;

		try {
			$validateData = $_POST;
			
			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'Project ID',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid Project ID.',
				],
				[
					'id' => 'project_id',
					'fieldName' => 'Project ID',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid Project ID.',
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}

		#		
		$_project_id = (int)http_get_var(_Q_VAR_ID);
		#
		$data_project = app_projects_data( (int)$_project_id );
		/**
		* Users list.. the first one without any vendor and then only the vendors for the project
		* We exclude the groups that can see all projects and those with different tiers
		*/
		$_sql = "
			SELECT 
				u.user_id,
				CONCAT(firstname, ' ', lastname) as fullname,
				u.company, 
				u.email,
				u.group_id,
				g.name as group_name,
				g.name as custom_order,
				g.preferences
			FROM users AS u
			LEFT JOIN groups AS g ON (u.group_id = g.group_id)
			WHERE user_id NOT IN (
				SELECT user_id 
				FROM users_references 
				WHERE ref_type = ?
			)
			UNION
			SELECT 
				u.user_id,
				CONCAT(firstname, ' ', lastname) as fullname,
				u.company, 
				u.email,
				u.group_id,
				g.name as group_name,
				g.name as custom_order,
				g.preferences
			FROM users AS u
			LEFT JOIN groups AS g ON (u.group_id = g.group_id)
			LEFT JOIN users_references AS r ON (u.user_id = r.user_id)
			WHERE related_id = ? 
			AND ref_type = ?
			ORDER BY custom_order ASC, fullname";

		$sqlParams = [
			'VENDOR',
			(int)$data_project['vendor_id'],
			'VENDOR'
		];
		$sqlParamsType = "sis";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$data_users = array();
		foreach ($rows as $_data) {
			$_group_preferences = json_decode($_data['preferences'], true);
			$_tiers = explode(',', $_group_preferences['projects']['tier_access']);
			
			if (in_array($data_project['tier_id'], $_tiers) && 
				!(bool)$_group_preferences['projects']['show_all']) {
				$data_users[$_data['user_id']] = $_data;
			}
		}
	
		/**
		* Get users / stakeholders
		*/
		$_sql = "
			SELECT u.user_id
			FROM users AS u
			LEFT JOIN projects_stakeholders AS s ON (u.user_id = s.user_id)
			LEFT JOIN users_references AS r ON (u.user_id = r.user_id AND ref_type = ?)
			WHERE u.stakeholder_id > 0 AND project_id = ?
			UNION 
			SELECT user_id
			FROM users_projects
			WHERE project_id = ?";

		$sqlParams = [
			'VENDOR',
			(int)$_project_id,
			(int)$_project_id
		];
		$sqlParamsType = "sii";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$data_users_stakeholders = array();
		foreach ($rows as $_data) {
			$data_users_stakeholders[] = $_data['user_id'];
		}
		
		#generate new CSRF token
		create_csrf_token();
		
		# Title
		$Session->title = html_set_title( sprintf( string_get_word('%s'), $data_project['project_name'] ) );	
		# Hiddens for template
		$hiddens = array(			
			'project_id' => (int)$_project_id,
		);
		# Load module template
		template_load( 'projects.userAccess' );
		system_garbage_collection();
		return true;		
	}
	/**
	*save users access for specific project
	*/
	function UserAccessSave(){
		global $Session,$DB,$DB_SECURE,$DB_old;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}

		try {
			$validateData = $_POST;

			$allNumeric = function ($array) {
				return array_reduce($array, function($carry, $item) {
						return $carry && is_numeric($item);
				}, true);
			};
			
			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'Project ID',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid Project ID.',
				],
				[
					'id' => 'project_id',
					'fieldName' => 'Project ID',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid Project ID.',
				],
				[
					'id' => 'sel-all',
					'fieldName' => "User ID's",
					'mandatory' => false,
					'rules' => [$allNumeric],
					'errorMessage' => "Invalid user ID's."
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}
		
		$_success = true;
		$_project_id = http_get_var('project_id');
		/**
		* We need to know if the user has access to this project
		*/
		if( !app_user_project_access( (int)http_get_var('id'), (int)$Session->user['U_USER_ID'] ) ){
			$_success = false;
			$_message = string_get_word('Sorry, you dont have access to this project');
		}	
		/**
		* 
		*/
		if( $_success ){
			#
			/**
			* Get stakeholders to exclude them from the sent array
			* They wont be added to this new list.
			*/
			$_sql = "
				SELECT u.user_id
				FROM users AS u
				LEFT JOIN projects_stakeholders AS s ON (u.user_id = s.user_id)
				LEFT JOIN users_references AS r ON (u.user_id = r.user_id AND ref_type = ?)
				WHERE u.stakeholder_id > 0 
				AND project_id = ?
				ORDER BY company, firstname, lastname";

			$sqlParams = [
				'VENDOR',
				(int)$_project_id
			];
			$sqlParamsType = "si";

			$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			$rows = $result->findAll();

			$_data_users_stakeholders = array();
			foreach ($rows as $_data) {
				$_data_users_stakeholders[] = $_data['user_id'];
			}
			/**
			* Loop through the new list
			*/
			foreach( http_get_var('sel-all') as $_id )
			{
				if( !in_array( $_id, $_data_users_stakeholders ) )
				{
					$_sql_ary[] = array(
						'project_id'			=> (int)$_project_id,
						'user_id' 				=> $_id,
						'project_charter' => 1,
					);
				}
			}
			#Unset
			unset($_data_users_stakeholders);
			#Database include
			$_sql = "
				DELETE FROM users_projects 
				WHERE project_id = ?";

			$sqlParams = [(int)$_project_id];
			$sqlParamsType = "i";

			$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			foreach ($_sql_ary as $ary){
				if (!is_array($ary)){
					return false;
				}
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "users_projects", $ary);

				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);
			}
			#
			$_message = string_get_word('Access granted to the selected users.');
		}#Audit
		if( $_success ){
			$_audit = array(
				(string)$_rs_data_project['project_name'],
				(string)$_rs_data_project['model_number'],
				(string)$_rs_data_project['oem_codename'],
				$data_vendor['vendor_name']
			);
			system_set_audit( string_get_word( 'Granted Access' ), $_audit );
		}
		#Unset
		unset( $_rs_data_project );
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Main();
			else
				html_send_header( http_get_link('projects',array_merge( array( 'do'=>'main' ),(array)$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	 * re-open a project
	 * written by: Iris Wu
	 * @return bool
	 */
	private function reOpen(){
		global $DB,$DB_SECURE,$DB_old,$Session,$preferences;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_GET['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}

		try {
			$validateData = $_POST;
			
			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'Vendor ID',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid vendor ID.',
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}
		
		$_pid=http_get_var('id');
		
		#		
		$_success = false;
		$_message = string_get_word( 'No action has been set' );
		/**
		*
		*/

		#update project status to OPEN
		$_sql = "
			UPDATE projects 
			SET status = ?, 
				locked = ? 
			WHERE project_id = ?";

		$sqlParams = [
			'OPEN',
			0,
			(int)$_pid
		];
		$sqlParamsType = "sii";

		$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		
		#Update history_projects_items table
		$_sql_ary_diff = array();
		$_sql_ary_diff[] = array(
			'project_id'	=> (int)$_pid,
			'item_id'		=> 0,
			'item_name'		=> 'Project Status',
			'old_value'		=> (string)'{"selected_value":"CLOSED"}',
			'new_value'		=> (string)'{"selected_value":"OPEN"}',
			'date_added'	=> date_get_current( true ),
			'user_id'		=> (int)$Session->user['U_USER_ID']
		);
		
		foreach ($_sql_ary_diff as $ary){
			if (!is_array($ary)){
				return false;
			}
			$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "history_projects_items", $ary);

			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);
		}
					
		#get project name being updated
		$_data_projects = app_projects_data($_pid) ;	
		$_project_name = $_data_projects['project_name'];
		
		$_message = sprintf( string_get_word( 'Re-opened project: '. $_project_name));		
		
		$_audit_message = string_get_word( 'Re-opened project' );
	
		#Audit
		system_set_audit( $_audit_message );
		#Return info
		if( (bool)http_get_var( _Q_VAR_AJAX ) ){
			http_json_return( $_success, $_message );
		}else{
			$Session->AssignMessage( $_message );	
			html_send_header( http_get_link('projects',array_merge( array( 'do'=>_Q_ACT_MAIN ),(array)$_http_qry_str) ) );
		}
		return true;		
	}
	/**
	 * re-open a project in draft mode
	 * written by: Iris Wu
	 * @return bool
	 */
	private function reOpen_draft(){
		global $DB,$DB_SECURE,$DB_old,$Session,$preferences;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_GET['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}

		try {
			$validateData = $_POST;
			
			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'Vendor ID',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid vendor ID.',
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}
		
		$_pid=http_get_var('id');
		
		#		
		$_success = false;
		$_message = string_get_word( 'No action has been set' );
		/**
		*
		*/

		#update project status to OPEN
		$_sql = "
			UPDATE projects 
			SET status = ?, 
				locked = ?, 
				draft = ? 
			WHERE project_id = ?";

		$sqlParams = [
			'OPEN',
			0,
			1,
			(int)$_pid
		];
		$sqlParamsType = "siii";

		$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		
		#Update history_projects_items table
		$_sql_ary_diff = array();
		$_sql_ary_diff[] = array(
			'project_id'	=> (int)$_pid,
			'item_id'		=> 0,
			'item_name'		=> 'Project Status',
			'old_value'		=> (string)'{"selected_value":"CLOSED"}',
			'new_value'		=> (string)'{"selected_value":"OPEN (Draft)"}',
			'date_added'	=> date_get_current( true ),
			'user_id'		=> (int)$Session->user['U_USER_ID']
		);
		
		foreach ($_sql_ary_diff as $ary){
			if (!is_array($ary)){
				return false;
			}
			$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "history_projects_items", $ary);

			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);
		}

		#get project name being updated
		$_data_projects = app_projects_data($_pid) ;	
		$_project_name = $_data_projects['project_name'];
		
		$_message = sprintf( string_get_word( 'Re-opened (Draft) project: '. $_project_name));		
		
		$_audit_message = string_get_word( 'Re-opened (Draft) project' );
	
		#Audit
		system_set_audit( $_audit_message );
		#Return info
		if( (bool)http_get_var( _Q_VAR_AJAX ) ){
			http_json_return( $_success, $_message );
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_get_link('projects',array_merge( array( 'do'=>_Q_ACT_MAIN ),(array)$_http_qry_str) ) );		
		}
		return true;		
	}
	/**
	 * re-open a project in backfill status
	 * @return bool
	 */
	private function reOpenBackfill(){
		global $DB,$DB_SECURE,$DB_old,$Session,$preferences;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_GET['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}

		try {
			$validateData = $_POST;
			
			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'Vendor ID',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid vendor ID.',
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}
		
		$_pid=http_get_var('id');

		#		
		$_success = false;
		$_message = string_get_word( 'No action has been set' );
		/**
		*
		*/

		#update project status to OPEN
		$_sql = "
			UPDATE projects 
			SET status = ?, 
				locked = ? 
			WHERE project_id = ?";

		$sqlParams = [
			'BACKFILL',
			0,
			(int)$_pid
		];
		$sqlParamsType = "sii";

		$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		
		#Update history_projects_items table
		$_sql_ary_diff = array();
		$_sql_ary_diff[] = array(
			'project_id'	=> (int)$_pid,
			'item_id'		=> 0,
			'item_name'		=> 'Project Status',
			'old_value'		=> (string)'{"selected_value":"CLOSED"}',
			'new_value'		=> (string)'{"selected_value":"BACKFILL"}',
			'date_added'	=> date_get_current( true ),
			'user_id'		=> (int)$Session->user['U_USER_ID']
		);
		
		foreach ($_sql_ary_diff as $ary){
			if (!is_array($ary)){
				return false;
			}
			$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "history_projects_items", $ary);

			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);
		}
					
		#get project name being updated
		$_data_projects = app_projects_data($_pid) ;	
		$_project_name = $_data_projects['project_name'];
		
		$_message = sprintf( string_get_word( 'Re-opened project in Backfill status: '. $_project_name));		
		
		$_audit_message = string_get_word( 'Re-opened project in Backfill status' );
	
		#Audit
		system_set_audit( $_audit_message );
		#Return info
		if( (bool)http_get_var( _Q_VAR_AJAX ) ){
			http_json_return( $_success, $_message );
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_get_link('projects',array_merge( array( 'do'=>_Q_ACT_MAIN ),(array)$_http_qry_str) ) );		
		}
		return true;		
	}
	/**
	 * re-open a project in backfill status and draft mode
	 * @return bool
	 */
	private function reOpenBackfill_draft(){
		global $DB,$DB_SECURE,$DB_old,$Session,$preferences;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_GET['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}

		try {
			$validateData = $_POST;
			
			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'Vendor ID',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid vendor ID.',
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}

		$_pid=http_get_var('id');
		
		#		
		$_success = false;
		$_message = string_get_word( 'No action has been set' );
		/**
		*
		*/

		#update project status to OPEN
		$_sql = "
			UPDATE projects 
			SET status = ?, 
				locked = ?, 
				draft = ? 
			WHERE project_id = ?";

		$sqlParams = [
			'BACKFILL',
			0,
			1,
			(int)$_pid
		];
		$sqlParamsType = "siii";

		$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		
		#Update history_projects_items table
		$_sql_ary_diff = array();
		$_sql_ary_diff[] = array(
			'project_id'	=> (int)$_pid,
			'item_id'		=> 0,
			'item_name'		=> 'Project Status',
			'old_value'		=> (string)'{"selected_value":"CLOSED"}',
			'new_value'		=> (string)'{"selected_value":"BACKFILL (Draft)"}',
			'date_added'	=> date_get_current( true ),
			'user_id'		=> (int)$Session->user['U_USER_ID']
		);
		
		foreach ($_sql_ary_diff as $ary){
			if (!is_array($ary)){
				return false;
			}
			$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "history_projects_items", $ary);

			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);
		}
		
		#get project name being updated
		$_data_projects = app_projects_data($_pid) ;	
		$_project_name = $_data_projects['project_name'];
		
		$_message = sprintf( string_get_word( 'Re-opened (Draft) project in Backfill status: '. $_project_name));		
		
		$_audit_message = string_get_word( 'Re-opened (Draft) project in Backfill status' );
	
		#Audit
		system_set_audit( $_audit_message );
		#Return info
		if( (bool)http_get_var( _Q_VAR_AJAX ) ){
			http_json_return( $_success, $_message );
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_get_link('projects',array_merge( array( 'do'=>_Q_ACT_MAIN ),(array)$_http_qry_str) ) );		
		}
		return true;		
	}
	/**
	 * close project
	 * written by: Iris Wu
	 * @return bool
	 */
	private function close_project(){
		global $DB,$DB_SECURE,$DB_old,$Session,$preferences;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_GET['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}

		try {
			$validateData = $_POST;
			
			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'Vendor ID',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid vendor ID.',
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}
		
		$_pid=http_get_var('id');
		
		#		
		$_success = false;
		$_message = string_get_word( 'No action has been set' );
		/**
		*
		*/
		
		#get project data
		$_data_projects = app_projects_data($_pid) ;
				
		#update project status to OPEN
		$_sql = "
			UPDATE projects 
			SET status = ?, 
				locked = ?, 
				draft = ? 
			WHERE project_id = ?";

		$sqlParams = [
			'CLOSED',
			1,
			0,
			(int)$_pid
		];
		$sqlParamsType = "siii";

		$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);

		#Update history_projects_items table
		$_sql_ary_diff = array();
		$_sql_ary_diff[] = array(
			'project_id'	=> (int)$_pid,
			'item_id'		=> 0,
			'item_name'		=> 'Project Status',
			'old_value'		=> (string)'{"selected_value":"'.$_data_projects['status'].'"}',
			'new_value'		=> (string)'{"selected_value":"CLOSED"}',
			'date_added'	=> date_get_current( true ),
			'user_id'		=> (int)$Session->user['U_USER_ID']
		);
		
		foreach ($_sql_ary_diff as $ary){
			if (!is_array($ary)){
				return false;
			}
			$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "history_projects_items", $ary);

			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);
		}	
		
		#get project name being updated
		$_project_name = $_data_projects['project_name'];
		$_message = sprintf( string_get_word( 'Closed project: '. $_project_name));		
		
		$_audit_message = string_get_word( 'Closed project' );
		
		#As-Built check
		##is this project on As-Built? if yes, check if we need to update the latest_release project_id on asbuilt_projects table
		if ($_data_projects['parent_id']==0) {
			$_parent_id = $_pid;
		}
		else {
			$_parent_id = $_data_projects['parent_id'];
		}
		
		#find latest release project_id and image name, then we update the asbuilt_projects table
		#check and see if this project has any closed MRs (or BACKFILL status)
		$_sql = "
			SELECT 
				p.project_id,
				JSON_FAST(pItems.description,'selected_value') AS image_name
			FROM projects AS p
			LEFT JOIN projects_items AS pItems ON pItems.item_id = 1123 AND pItems.project_id = p.project_id
			WHERE p.parent_id = ? OR p.project_id = ?
			ORDER BY release_id DESC
			LIMIT 1";

		$sqlParams = [
			(int)$_parent_id,
			(int)$_parent_id
		];
		$sqlParamsType = "ii";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$_data = $result->findOne();

		if ($_data) {
			$_update_sql = "
				UPDATE asbuilt_projects
				SET latest_release = ?,
					image_name = ?
				WHERE project_charter_id = ?";

			$updateParams = [
				(int)$_data['project_id'],
				$_data['image_name'],
				(int)$_parent_id
			];
			$updateParamsType = "isi";

			$DB_SECURE->query($_update_sql, $updateParams, $updateParamsType);
		}	
			
		#Audit
		system_set_audit( $_audit_message );
		#Return info
		if( (bool)http_get_var( _Q_VAR_AJAX ) ){
			http_json_return( $_success, $_message );
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_get_link('projects',array_merge( array( 'do'=>_Q_ACT_MAIN ),(array)$_http_qry_str) ) );
		}
		return true;		
	}
	/**
	 * grantAccess
	 * written by: Iris Wu
	 * @return bool
	 */
	private function grantAccess(){
		global $DB,$DB_SECURE,$DB_old,$Session,$preferences;

		try {
			$validateData = $_POST;
			
			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'Vendor ID',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid vendor ID.',
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}
		
		$_uid=http_get_var('id');
		
		#		
		$_success = false;
		$_message = string_get_word( 'No action has been set' );
		/**
		*
		*/

		#get all selected projects
		$_selected_projects = http_get_var('sel-all');
		$_granted_projects = array();
		if (!empty($_selected_projects)) {
			$_update_projects = array();
			foreach($_selected_projects AS $_pid) {
				$whereArray = [
					"query" => 'p.project_id=?',
					"queryParams" => [$_pid],
					"queryParamsType" => "i"
				];
				$_data_project = app_user_project_relation_data($_uid,$whereArray);
				#check if relation already exist in users_projects table
				if (!$_data_project) {
					if (app_check_users_projects($_uid,$_pid)) {
						array_push($_update_projects,$_pid);
					}
					else {
						#INSERT users project relation
						$_sql = "
							INSERT INTO users_projects 
							(project_id, user_id, project_charter) 
							VALUES (?, ?, ?)";

						$sqlParams = [
							(int)$_pid,
							(int)$_uid,
							1
						];
						$sqlParamsType = "iii";

						$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
					}
					array_push($_granted_projects,$_pid);
				}
			}
			
			#UPDATE all existing projects
			$placeholders = implode(',', array_fill(0, count($_update_projects), '?'));

			$_sql = "
				UPDATE users_projects 
				SET project_charter = ? 
				WHERE user_id = ? 
				AND project_id IN ($placeholders)";

			$sqlParams = array_merge(
				[1, (int)$_uid],
				array_map('intval', $_update_projects)
			);
			$sqlParamsType = "i" . "i" . str_repeat('i', count($_update_projects));

			$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			
			if (!empty($_granted_projects)) {
				#get all project names being updated
				$_sql_where = $DB_old->sql_in_set( 'p.project_id' , $_granted_projects , false, true );
				$whereInArray = $DB_old->sql_in_set_secure( 'p.project_id' , $_granted_projects , false, true );
				$_data_projects = app_projects_data( null, $whereInArray ) ;	
				foreach( $_data_projects as $_k => $_data )
				{
					$_projects .= $_data['project_name'] . ', ';
				}
					
				
				$_message = sprintf( string_get_word( 'Granted access for the following projects:<br /><i>%s</i>' ), preg_replace( '/, $/', '', $_projects ) );		
				
				$_audit_message = string_get_word( 'Granted access to selected projects' );
			}
		}
	
		#Audit
		system_set_audit( $_audit_message );
		#Return info
		if( (bool)http_get_var( _Q_VAR_AJAX ) ){
			http_json_return( $_success, $_message );
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_site_url( false,true ) . http_site_url_module( 'projects','projectsAccess' ) . '&id='.$_uid );			
		}
		return true;		
	}
	/**
	 * removeAccess
	 * written by: Iris Wu
	 * @return bool
	 */
	private function removeAccess(){
		global $DB,$DB_SECURE,$DB_old,$Session,$preferences;

		try {
			$validateData = $_POST;
			
			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'Vendor ID',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid vendor ID.',
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}
		
		$_uid=http_get_var('id');
		
		#		
		$_success = false;
		$_message = string_get_word( 'No action has been set' );
		/**
		*
		*/

		#get all selected projects
		$_selected_projects = http_get_var('sel-all');
		
		if (!empty($_selected_projects)) {
			$_update_projects = array();
			foreach($_selected_projects AS $_pid) {
				#check if relation exist in users_projects table
				$whereArray = ['query' => "project_charter=?", 'queryParams' => [1], 'queryParamsType' => "i"];
				if (app_check_users_projects($_uid,$_pid,$whereArray)) {
					array_push($_update_projects,$_pid);
				}
			}
			
			if (!empty($_update_projects)) {
			
				#UPDATE all existing projects
				$placeholders = implode(',', array_fill(0, count($_update_projects), '?'));

				$_sql = "
					DELETE FROM users_projects 
					WHERE user_id = ? 
					AND project_id IN ($placeholders)";

				$sqlParams = array_merge(
					[(int)$_uid],
					array_map('intval', $_update_projects)
				);
				$sqlParamsType = "i" . str_repeat('i', count($_update_projects));

				$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
							
				#get all project names being updated
				$_sql_where = $DB_old->sql_in_set( 'p.project_id' , $_update_projects , false, true );
				$whereInArray = $DB_old->sql_in_set_secure( 'p.project_id' , $_update_projects , false, true );
				$_data_projects = app_projects_data( null, $whereInArray ) ;	
				foreach( $_data_projects as $_k => $_data )
				{
					$_projects .= $_data['project_name'] . ', ';
				}
						
				$_message = sprintf( string_get_word( 'Removed access for the following projects:<br /><i>%s</i>' ), preg_replace( '/, $/', '', $_projects ) );				
				$_audit_message = string_get_word( 'Removed access to selected projects' );
			}
		}
	
		#Audit
		system_set_audit( $_audit_message );
		#Return info
		if( (bool)http_get_var( _Q_VAR_AJAX ) ){
			http_json_return( $_success, $_message );
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_site_url( false,true ) . http_site_url_module( 'projects','projectsAccess' ) . '&id='.$_uid );			
		}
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

			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}

		try {
			$validateData = $_POST;

			$allNumeric = function ($array) {
				return array_reduce($array, function($carry, $item) {
						return $carry && is_numeric($item);
				}, true);
			};
			
			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'Vendor ID',
					'mandatory' => false,
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid vendor ID.',
				],
				[
					'id' => 'sel-all',
					'fieldName' => "Vendor ID's",
					'mandatory' => false,
					'rules' => [$allNumeric],
					'errorMessage' => "Invalid vendor ID's."
				]
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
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
				if (http_get_var('sel-all') != '') {
					#Get project information based on selection.. and access level
					if( (bool)$preferences['group_preferences']['projects']['show_all'] )
					{
						$_sql_where	= '';
					}else{
						#$_sql_where	= ' ( project_id IN ( SELECT project_id FROM projects_stakeholders WHERE user_id = ' . (int)$Session->user['U_USER_ID'] . '  ) OR project_id IN ( SELECT project_id FROM projects WHERE owner_id = ' . (int)$Session->user['U_USER_ID'] . '  ) ) ';
					}
					$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . $DB_old->sql_in_set( 'p.project_id' , http_get_var('sel-all') , false, true );
					$whereInArray = $DB_old->sql_in_set_secure( 'p.project_id' , http_get_var('sel-all') , false, true );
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
					$whereQuery = str_replace('p.', '', $whereInArray['query']);

					// Delete from projects_items
					$_sql = "DELETE FROM projects_items WHERE " . $whereQuery;
					$DB_SECURE->query(
							$_sql,
							$whereInArray['queryParams'],
							$whereInArray['queryParamsType']
					);

					// Delete from projects_stakeholders
					$_sql = "DELETE FROM projects_stakeholders WHERE " . $whereQuery;
					$DB_SECURE->query(
							$_sql,
							$whereInArray['queryParams'],
							$whereInArray['queryParamsType']
					);

					// Delete from projects
					$_sql = "DELETE FROM projects WHERE " . $whereQuery;
					$DB_SECURE->query(
							$_sql,
							$whereInArray['queryParams'],
							$whereInArray['queryParamsType']
					);
					/**/
					$_message = sprintf( string_get_word( 'The following projects have been deleted:<br /><i>%s</i>' ), preg_replace( '/, $/', '', $_projects ) );	
					$_audit_message = string_get_word( 'One or more projects have been deleted' );
				}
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
			html_send_header( http_get_link('projects',array_merge( array( 'do'=>_Q_ACT_MAIN ),(array)$_http_qry_str) ) );		
		}
		return true;		
	}
}
?>