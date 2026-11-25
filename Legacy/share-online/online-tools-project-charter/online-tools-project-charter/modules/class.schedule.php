<?php
/**
* @version $Id: class.charter.php 81 2013-07-23 20:57:58Z x119808 $
* @package Project Charter
* @subpackage	Modules
* Index module class
*
* This file contains methods for project module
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
class Schedule{		
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1 => 'vendor_name',
		2 => 'project_name',
		3 => 'start_date',
		4 => 'end_date',
		5 => 'device_lead_name',
		6 => 'iteration_name',
		7 => 'invoice_month',
		8 => 'po_number',
		9 => 'ta_date',
	);
	/**
	*
	*/
	var $_f_default = 1;
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $Session,$preferences;		
		/**
		* The user has access to this page?
		*/
		if( (bool)$preferences['access']['pc'] != true )
		{
			trigger_error( string_get_word( 'Sorry, you have reach a page that does not exist.'), E_USER_ERROR );
		}
		#Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		#Load dictionaries to use
		$this->lang = file_load_dictionary( array('index'),$preferences['language'] );
		/**
		* We need to know if the user has access to this project
		*/
		if( !app_user_project_access( (int)http_get_var('id'), (int)$Session->user['U_USER_ID'] ) ){
			trigger_error( string_get_word('Sorry, you dont have access to this project.'), E_USER_ERROR);
		}		
		#Get the action to execute
		switch( $this->action ){
			case('save'):
			case('save-date'):
				$this->Save();
			break;
			case('updatePO'):
				$this->Update_PO();
			case('edit'):
				$this->Edit();
			break;
			case('requestWO'):
				$this->Request_WO();
			break;
			case('approveWO'):
				$this->Approve_WO();
			break;
			case('cancelWO'):
				$this->cancel_WO();
			break;
			case('add_custom_WO'):
			case('edit_custom_WO'):
				$this->Edit_custom_WO();
			break;				
			case('save_custom_WO'):
				$this->Save_custom_WO();
			break;
			case('update_custom_WO'):
			case('cancel_custom_WO'):			
				$this->Update_custom_WO();
			break;
			case('wo_report'):			
				$this->Generate_WO_Report();
			break;
			case('wo_report_schedule_raw'):			
				$this->Generate_Schedule_Raw_Report();
			break;
			case('wo_report_schedule_compression'):			
				$this->Generate_Schedule_Compression_Report();
			break;
			case('wo_report_schedule_changes'):			
				$this->Generate_Schedule_Changes_Report();
			break;
			case('editInvoice'):
				$this->Edit_Invoice();
			break;
			case('clonePriceList'):
				$this->Clone_Price_List();
			break;
			case('overview'):
				$this->Schedule_Overview();
			break;			
			default:
				$this->Main();
			break;
		}
	}
	/**
	 * Show the Main page
	 * @return bool
	 */
	private function Main(){
		global $Session,$DB,$DB_SECURE,$hiddens,$pagination,$message,$preferences;
		global $data_WOs,$data_labs;

		try {
			$validateData = array_merge($_POST);

			$validationRules = [
				[
					'id' => 'search-wo_id',
					'fieldName' => 'WO#',
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
				],
				[
					'id' => 'filter-wo',
					'fieldName' => 'WO Status',
					'rules' => ['/^(all|not_started|in_progress|completed|no_invoice)$/i'],
					'errorMessage' => 'Invalid selection. Please select a valid option from the dropdown menu.',
				],
				[
					'id' => 'filter-lab',
					'fieldName' => 'Lab',
					'rules' => ['/^(all|ML|RO|MT|T)$/i'],
					'errorMessage' => 'Invalid selection. Please select a valid option from the dropdown menu.',
				],
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				html_send_header( http_get_link('schedule',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('schedule',array( 'do'=>'main' )) );
			return true;
		}

		$data_labs = app_labs_data(null);
		
		/**
		* The user has access to this page?
		*/
		if( (bool)$preferences['access']['wo'] != true )
		{
			trigger_error( string_get_word( 'Sorry, you have reach a page that does not exist.'), E_USER_ERROR );
		}
		
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'schedule',
			_Q_VAR_ACTION		=> '',
			'filter-wo'			=> (string)http_get_var('filter-wo'),
			'filter-vendor'			=> (string)http_get_var('filter-vendor'),
			'page'				=> (string)http_get_var('page'),
			'search-wo_id'			=> http_get_var('search-wo_id'),
			'order'				=>http_get_var( _Q_VAR_ORDER ),
		);

		$_filter_control = ( (string)http_get_var('filter') === 'true' ) ? true : false;
		
		/**
		* Get / Set defaults
		* We try to get all the defaults here, filtering etc from the database. 
		* If a filter has been set manually, it will be taken as top priority
		* Set filter_control to TRUE as we want to filter out the data
		*/
		if( ($preferences['wo_filters']['wo'] != '' OR $preferences['projects_filters']['wo'] != '') && !$_filter_control )
		{
			$_filter_control = true;
			http_set_var( 'filter-wo', $preferences['wo_filters']['wo'] );
		}

		$_sql_where	= array();
		
		#More filtering.. did we set any filter?
		if( $_filter_control )
		{			
			if( http_get_var('filter-lab') != '' AND  http_get_var('filter-lab') != 'all')
			{
				$_sql_where[] = 'WO_id LIKE "'.http_get_var('filter-lab').'-%"';
			}
			
			$_sql_where = implode(" AND ",$_sql_where);
		}

		#Do we have a search term? 
		#we override filter, if we have a search term
		$_search_wo_id = trim( http_get_var( 'search-wo_id' ) );

		if( $_search_wo_id != '' ){
			$_sql_where = "WO_id LIKE '%". $_search_wo_id."%'";

			#clear off filter control
			http_set_var('filter-wo','all');
			http_set_var('filter-lab','all');
		}

		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		## if we are using 'no invoice price' filter, we force SQL limit to infinity
		if (http_get_var('filter-wo') != 'all') {
			$_sql_limit = 0;
		}
		$_sql_sort_check = sql_get_order( $this->_f_columns[ $this->_f_default ], $this->_f_columns, http_get_var( _Q_VAR_ORDER ), $this->_f_order );

		if (http_get_var( _Q_VAR_ORDER )=='') {
			$_sql_sort='psi.date_added DESC';
		}
		elseif ($_sql_sort_check=='invoice_month asc' OR $_sql_sort_check=='invoice_month desc') {
			$_sql_sort = 'if(invoice_month = "" or invoice_month is null,1,0),'.str_replace('invoice_month','invoice_year',$_sql_sort_check).','.$_sql_sort_check;
		}
		else {
			$_sql_sort = $_sql_sort_check;
		}

		# we find out all max transaction_id for each project first
		$_sql = "
			SELECT
				project_id,
				MAX(transaction_id) AS transaction_id
			FROM
				project_schedule_items
			WHERE WO_status IS NOT NULL
			GROUP BY project_id";

		$result = $DB_SECURE->query($_sql);
		$rows = $result->findAll();

		$_where_clause_project_id = array();
		foreach ($rows as $_row) {
			$_where_clause_project_id[] = $_row;
		}
		
		$_project_max_transaction_id_arr = implode(', ', array_map(function ($arr) {
		  return "(".$arr['project_id'].",".$arr['transaction_id'].")";
		}, $_where_clause_project_id));
		unset($_where_clause_project_id);
		
		# we find out all max transaction_id for each project's custom WO first
		$_sql = "
			SELECT
				project_id,
				MAX(transaction_id) AS transaction_id
			FROM
				project_schedule_items
			WHERE WO_status IS NOT NULL 
			AND WO_id LIKE ?
			AND project_id > 0
			GROUP BY project_id";

		$sqlParams = ['%-C-%'];
		$sqlParamsType = "s";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$_custom_wo_project_ids = array();
		foreach ($rows as $_row) {
			$_custom_wo_project_ids[] = $_row;
		}
		
		$_project_custom_max_transaction_id_arr = implode(', ', array_map(function ($arr) {
		  return "(".$arr['project_id'].",".$arr['transaction_id'].")";
		}, $_custom_wo_project_ids));
		unset($_custom_wo_project_ids);
		
		#find the WO rows that matches the MAX transaction id for each project
		#use date_added DESC as main sorting method to find the limit number of returns 
		$_sql = "
			SELECT 
					psi.WO_status,
					psi.item_id,
					psi.project_id,
					psi.WO_id,
					v.vendor_name,
					p.project_name,
					psi.value,
					mr.release_name,
					ph.name AS iteration_name, 
					psi.WO_approved_price, 
					psi.po_id
			FROM project_schedule_items AS psi
			LEFT JOIN projects AS p ON p.project_id = psi.project_id
			LEFT JOIN info_vendors AS v ON v.vendor_id = p.vendor_id
			LEFT JOIN info_maintenance_releases AS mr ON mr.release_id = p.release_id
			LEFT JOIN info_schedule_fields AS ph ON ph.field_id = psi.field_id
			WHERE (
					(psi.field_id <> ? AND (psi.project_id, transaction_id) IN (" . $_project_max_transaction_id_arr . "))
					OR 
					(psi.field_id = ? AND (psi.project_id, transaction_id) IN (" . $_project_custom_max_transaction_id_arr . "))
					OR
					psi.project_id <= 0
			)
			AND WO_status IS NOT NULL 
			AND WO_status > 0 " . 
			(!empty($_sql_where) ? " AND " . $_sql_where : "") . "
			ORDER BY psi.date_added DESC";

		if ($_sql_limit != 0) {
				$_sql .= " LIMIT ? " . (!empty($_sql_offset) ? "OFFSET ?" : "");
		}

		$sqlParams = [12, 12];
		$sqlParamsType = "ii";

		if ($_sql_limit != 0) {
			$sqlParams[] = (int)$_sql_limit;
			$sqlParamsType .= "i";
			if (!empty($_sql_offset)) {
				$sqlParams[] = (int)$_sql_offset;
				$sqlParamsType .= "i";
			}
		}

		unset($_project_max_transaction_id_arr);
		unset($_project_custom_max_transaction_id_arr);

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
		
		$data_WOs = array();
		$_all_project_ids = array();
		$_all_WO_ids = array();

		foreach ($rows as $_row) {
			$_json_val = json_decode($_row['value'], true);
			$data_WOs[$_row['item_id']] = $_row;
			$data_WOs[$_row['item_id']]['start_date'] = $_json_val['start'];
			$data_WOs[$_row['item_id']]['end_date'] = $_json_val['end'];
			unset($data_WOs[$_row['item_id']]['value']);
			
			if (empty($_row['release_name'])) {
					$data_WOs[$_row['item_id']]['release_name'] = "LAUNCH";
			}
			
			$_all_project_ids[] = $_row['project_id'];
			$_all_WO_ids[] = $_row['WO_id'];
		}
		
		#find lab lead name
		if (!empty($_all_project_ids)) {
			$placeholders = implode(',', array_fill(0, count($_all_project_ids), '?'));

			$_sql = "
				SELECT project_id, name
				FROM projects_stakeholders as dl
				WHERE project_id IN ($placeholders) AND label_id = ?";

			$sqlParams = array_merge($_all_project_ids, [6]);
			$sqlParamsType = str_repeat('i', count($_all_project_ids)) . 'i';

			unset($_all_project_ids);

			$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			$rows = $result->findAll();

			$_lab_leads = array();
			foreach ($rows as $_row) {
				$_lab_leads[$_row['project_id']] = $_row['name'];
			}		
		}
		
		#find invoice price, invoice month
		$placeholders = !empty($_all_WO_ids) 
    ? implode(',', array_fill(0, count($_all_WO_ids), '?'))
    : 'NULL';

		$_sql = "
				SELECT WO_id, invoice_price, invoice_year, invoice_month
				FROM wo_invoices
				WHERE WO_id IN ($placeholders)";

		$sqlParams = !empty($_all_WO_ids) ? $_all_WO_ids : [];
		$sqlParamsType = !empty($_all_WO_ids) ? str_repeat('s', count($_all_WO_ids)) : '';

		unset($_all_WO_ids);

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$_WO_ids = array();
		foreach ($rows as $_row) {
			$_WO_ids[$_row['WO_id']] = $_row;
		}
		
		#map lab lead name and invoice data back into $data_WOs array
		foreach($data_WOs AS $_item_id => $_data) {
			if (isset($_lab_leads[$_data['project_id']])) {
				$data_WOs[$_item_id]['lab_lead_name'] = $_lab_leads[$_data['project_id']];
			}
			
			if (isset($_WO_ids[$_data['WO_id']])) {
				$data_WOs[$_item_id]['invoice_price'] = $_WO_ids[$_data['WO_id']]['invoice_price'];
				$data_WOs[$_item_id]['invoice_month'] = $_WO_ids[$_data['WO_id']]['invoice_month'];
				$data_WOs[$_item_id]['invoice_year'] = $_WO_ids[$_data['WO_id']]['invoice_year'];
			}
		};
		unset($_lab_leads);
		unset($_WO_ids);
		
		#if filter=no invoice price
		#we remove all WOs that already have invoice price
		if (http_get_var('filter-wo') == 'no_invoice') {
			foreach($data_WOs AS $_item_id => $_data) {
				if (isset($_data['invoice_price']) AND $_data['invoice_price']!=0) {
					unset($data_WOs[$_item_id]);
				}
			}
			
			$_total_WOs = count($data_WOs);
			
			#pagination 
			$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
			$_sql_limit 	= (int)$preferences['results_per_page'];
			
			$data_WOs = array_slice($data_WOs,$_sql_offset);
			$data_WOs = array_slice($data_WOs,0,$_sql_limit);			
		}
		elseif (http_get_var('filter-wo') == 'not_started') { #start date before today
		
			$today = date('Y-m-d');
			
			foreach($data_WOs AS $_item_id => $_data) {
				if (empty($_data['start_date']) OR $_data['start_date'] < $today) {
					unset($data_WOs[$_item_id]);
				}
			}
			
			$_total_WOs = count($data_WOs);
			
			#pagination 
			$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
			$_sql_limit 	= (int)$preferences['results_per_page'];
			
			$data_WOs = array_slice($data_WOs,$_sql_offset);
			$data_WOs = array_slice($data_WOs,0,$_sql_limit);			
		}
		elseif (http_get_var('filter-wo') == 'in_progress') { #start date <= today <= end_date
		
			$today = date('Y-m-d');
			
			foreach($data_WOs AS $_item_id => $_data) {
				if (empty($_data['end_date']) OR $_data['start_date'] > $today OR $_data['end_date'] < $today) {
					unset($data_WOs[$_item_id]);
				}
			}
			
			$_total_WOs = count($data_WOs);
			
			#pagination 
			$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
			$_sql_limit 	= (int)$preferences['results_per_page'];
			
			$data_WOs = array_slice($data_WOs,$_sql_offset);
			$data_WOs = array_slice($data_WOs,0,$_sql_limit);			
		}
		elseif (http_get_var('filter-wo') == 'completed') { # today > end_date
		
			$today = date('Y-m-d');
			
			foreach($data_WOs AS $_item_id => $_data) {
				if (empty($_data['end_date']) OR $_data['end_date'] >= $today) {
					unset($data_WOs[$_item_id]);
				}
			}
			
			$_total_WOs = count($data_WOs);
			
			#pagination 
			$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
			$_sql_limit 	= (int)$preferences['results_per_page'];
			
			$data_WOs = array_slice($data_WOs,$_sql_offset);
			$data_WOs = array_slice($data_WOs,0,$_sql_limit);			
		}
		else {
			$_total_WOs = app_wo_data( -1,$_sql_where );
		}
		
		#if filters are used, we clear out the search term
		if ((http_get_var('filter-wo') !='' AND http_get_var('filter-wo') != 'all') OR (http_get_var('filter-vendor') != '' AND http_get_var('filter-vendor') != 'all')) {
			#clear off search term
			http_set_var('search-wo_id','');
		}
	
		#Set pagination environment
		$_http_query = array(
			_Q_VAR_ORDER => http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX => urlencode( http_get_var(_Q_VAR_SEARCHBOX) ),
			#Filters
			'filter' => http_get_var('filter'),
			'filter-wo' => http_get_var('filter-wo'),
			'filter-lab' => http_get_var('filter-lab'),
			'search-wo_id' => http_get_var( 'search-wo_id' )
		);

		$pagination = html_pagination( 
			(int)$_sql_offset,
			(int)($_sql_limit==0?$_total_WOs:$_sql_limit),
			(int)$_total_WOs,
			(string)http_get_link( 'schedule', $_http_query )
		);		
		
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
				'wo' => (string)http_get_var('filter-wo'),
				'lab' => (string)http_get_var('filter-lab')
			);
			app_save_user_preferences( 'wo_filters', $_pref );
		}
		# Load module template
		template_load( 'schedule' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the edit page
	 * @return bool
	 */
	private function Edit(){
		global $message,$Session,$DB,$DB_SECURE,$hiddens;
		global $data_project,$_schedule_date_fields,$_schedule_text_fields,$_schedule_date_items,$_trp_scope,$_trp_scope_plain,$_brands_arr,$data_brands, $data_brands_by_id,$data_po_id,$_additional_field_data;
		global $data_stakeholders;
		global $data_trp_pl,$data_trp_scope_name,$data_lab_info,$date_stat,$data_sim_versions,$data_groups,$data_group_users,$data_prev_email_recipients;
		
		# get static information
		#get all available trp price list data for the selected trp version
		$data_trp_pl = app_trp_price_list_data(null);
		$data_trp_scope_name = app_trp_scope_name_data();
		#
		$_project_id = (int)http_get_var(_Q_VAR_ID);	
		
		# Get selected project
		$_sql_where='';
		$_sql_group='';
		$_sql_sort='';
		$_sql_limit=0;
		$_sql_offset=0;
		$_cache_ttl=0;
		$_fields='p.project_id, p.project_name,p.model_name, p.status, t.tier_name,t.tier_id,p.locked,p.certification_reuse,p.brand,p.release_id,r.release_name,v.vendor_name,dc.device_category_name';
		$_field_id='project_id';
		$_rs_data_project = app_projects_data($_project_id,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,$_cache_ttl, $_fields, $_field_id);
		# Fields default values		
		http_set_vars( $data_project,
			array(
				'project_id'		=> $_rs_data_project['project_id'],
				'project_name'		=> $_rs_data_project['project_name'],
				'model_name'		=> $_rs_data_project['model_name'],
				'status_name' 		=> $_rs_data_project['status'],
				'tier_name' 		=> $_rs_data_project['tier_name'],
				'tier_id' 			=> $_rs_data_project['tier_id'],
				'draft' 			=> $_rs_data_project['draft'],
				'locked' 			=> $_rs_data_project['locked'],
				'closed' 			=> $_rs_data_project['closed'],
				'certification_reuse' => $_rs_data_project['certification_reuse'],
				'device_category'   => $_rs_data_project['device_category_name'],
				'brand' 			=> $_rs_data_project['brand'],
				'release_id'		=> $_rs_data_project['release_id'],
				'release_name'		=> $_rs_data_project['release_name'],
				'vendor_name'		=> $_rs_data_project['vendor_name'],
			)
		);
		
		#get commercial name
		$_item_data = app_projects_items_data( $_project_id,'i.item_id=1125' );
		if (!empty($_item_data)) {
			$_selected_value = json_decode($_item_data[1125]['project_description'],true);
			$data_project['commercial_name'] = $_selected_value['cols']['col_1']['selected_value'];
		} else {
			$data_project['commercial_name'] = null;
		}
			
		# Get project stakeholders
		$where_clause = ["query" => "s.stakeholder_id IS NOT NULL", "queryParams" => [], "queryParamsType" => ""];
		$data_stakeholders = app_stakeholders_data($_project_id,$where_clause);

		# Get lab info
		$data_lab_info = app_dl_lab_references_data($data_stakeholders[6]['user_id']);
		
		# Get SIM Versions
		$data_sim_versions = app_sim_version_data(null);
		
		# Get groups 
		$data_groups = app_groups_data(null);
		
		# Get PO# 
		$data_po_id = app_po_data(null);
		
		# Get group users info for email purpose
		$groups_arr = array(2,7,21,26,27,28,29,30);
		foreach($groups_arr AS $_group_id) {
			$where_clause = [
				"query" => "u.group_id=? AND enabled=?",
				"queryParams" => [(int)$_group_id, 1],
				"queryParamsType" => "ii"
			];
			$data_group_users[$_group_id] = app_users_data(null,$where_clause);
		}

		# Get schedule related fields
		$_schedule_date_fields = app_schedule_fields('date');
		//Launch or MR?  **if project is in MR stage, we cast V1 TRP scope to be 6 instead of 3 (6=MR-V1 scope)
		if (strpos($data_project['release_name'],"MR") !==false) {
			$_schedule_date_fields[2]['trp_phase_id']=6;
		}

		$_schedule_text_fields = app_schedule_fields('text');
		$_schedule_email_reicpient_field = array_shift(app_schedule_fields('email_recipients'));
		
		# Get schedule items
		$_schedule_date_items = app_schedule_items($_project_id);
					
		# Get TRP Scope from TRP database
		$brands = "'".str_replace("::","','",$data_project['brand'])."'";
		$brands_array = explode(",", $brands);
		$placeholders = implode(",", array_fill(0, count($brands_array), '?'));
		$whereArray = [
			'query' => "brand_name IN($placeholders) AND enabled=1", 
			'queryParams' => $brands_array, 
			'queryParamsType' => str_repeat("i", count($brands_array))
		];

		$_brands_arr = app_brands_data($whereArray);
		$brands = '';
		$data_brands_by_id = app_brands_id_data();
		$data_brands = array();
		foreach ($_brands_arr AS $_brand => $_data) {
			$brands = $brands.$_data['brand_id'].',';
			$data_brands[$_data['brand_id']] = $_brand;
		}
		$brands = substr($brands,0,-1);
		
		#get trp scope from external source
		$trp_source = config_load('external_url_trp_scope');
		
		//if we are using new tier system T1/T2/T3, we cast it into PT-Vas Tier to get TRP scope
		if ($data_project['tier_id']>=7) {
			$_scope_tier = 3;
		}
		else {
			$_scope_tier = $data_project['tier_id'];
		}
		//local testing only.  extend timeout for file_get_contents
		ini_set('default_socket_timeout', 120); // 120 Seconds = 2 Minutes
		

		//$_trp_scope_plain = file_get_contents($trp_source.'&category='.($data_project['device_category'] != ''?$data_project['device_category']:'Standalone').'&brands='.$brands.'&tier='.$_scope_tier );
		#get directly from trp db
		$_trp_scope_plain = get_trp_scope(($data_project['device_category'] != ''?$data_project['device_category']:'Standalone'),$brands,$_scope_tier); 
		$_trp_scope = json_decode( utf8_encode($_trp_scope_plain) ,true );
		
		# Get Additional info fields
		$_additional_field_data = $this->get_additional_field_items($_project_id,$_brands_arr);

		#last_email_recipients_list
		$data_prev_email_recipients = array();
		
		#calculate number of changes for each date vs 1st transaction
		$date_stat = array();
		foreach($_schedule_date_items AS $_id => $_data) {
		
			#look for previously used email recipient list
			if (empty($data_prev_email_recipients)) {
				if (isset($_data[$_schedule_email_reicpient_field['field_id']])) {
					$data_prev_email_recipients = json_decode($_data[$_schedule_email_reicpient_field['field_id']]['value'],true);
					
					#strip out all slashes
					$data_prev_email_recipients['to_other'] = str_replace("\\","",$data_prev_email_recipients['to_other']);
					$data_prev_email_recipients['cc_other'] = str_replace("\\","",$data_prev_email_recipients['cc_other']);
					$data_prev_email_recipients['bcc_other'] = str_replace("\\","",$data_prev_email_recipients['bcc_other']);
				}
			}
			
			foreach($_schedule_date_fields AS $_date_id => $_date_data) {
				if (isset($_data[$_date_id])) {
					$dates = json_decode( $_data[$_date_id]['value'], true );
																	
					#check for date changes
					if (!isset($date_stat[$_date_id])) {
						#first time entering date for this date item, initiate counter
						if( $_date_id != 7) {
							$date_stat[$_date_id]['start']=$dates['start'];
							$date_stat[$_date_id]['end']=$dates['end'];
							$date_stat[$_date_id]['start_changes_counter']=0;
							$date_stat[$_date_id]['end_changes_counter']=0;
							$date_stat[$_date_id]['initial_duration']= app_project_window($dates['start'],$dates['end']);
							$date_stat[$_date_id]['final_duration']= $date_stat[$_date_id]['initial_duration'];
							$date_stat[$_date_id]['final_start_date']=$dates['start'];
							$date_stat[$_date_id]['final_end_date']=$dates['end'];
						}
						else {
							$dates['end'] = json_decode($dates['end'],true);
							
							foreach($_brands_arr AS $_name => $_data_brands) {
								$date_stat[$_date_id]['end'][$_data_brands['brand_id']]=$dates['end'][$_data_brands['brand_id']];
								$date_stat[$_date_id]['end_changes_counter'][$_data_brands['brand_id']]=0;
								$date_stat[$_date_id]['final_end_date'][$_data_brands['brand_id']]=$dates['end'][$_data_brands['brand_id']];
							}
						}
					}
					else {
						#not first time, look for changes to the dates
						if( $_date_id != 7) {
							if ($date_stat[$_date_id]['start']!=$dates['start']) {
								$date_stat[$_date_id]['start_changes_counter'] += 1;
								$date_stat[$_date_id]['start']=$dates['start'];
							}
							
							if ($date_stat[$_date_id]['end']!=$dates['end']) {
								$date_stat[$_date_id]['end_changes_counter'] += 1;
								$date_stat[$_date_id]['end']=$dates['end'];
							}
							$date_stat[$_date_id]['initial_duration']= app_project_window($dates['start'],$dates['end']);
						}
						else {
							$dates['end'] = json_decode($dates['end'],true);
							foreach($_brands_arr AS $_name => $_data_brands) {
								if ($date_stat[$_date_id]['end'][$_data_brands['brand_id']]!=$dates['end'][$_data_brands['brand_id']]) {
									$date_stat[$_date_id]['end_changes_counter'][$_data_brands['brand_id']] += 1;
									$date_stat[$_date_id]['end'][$_data_brands['brand_id']]=$dates['end'][$_data_brands['brand_id']];
								}
							}
						}
					}
				}
			}
		}
		
		#generate new CSRF token
		create_csrf_token();

		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title( sprintf( string_get_word('%s'), $data_project['project_name'] ) );	
		# View only?
		if (http_get_var('do')=='view')
			$data_project['view_only'] = true;
		
		# Load module template
		template_load( 'schedule.edit' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Save/Modify
	 * @return bool
	 */
	private function Save(){
		global $DB,$DB_SECURE,$DB_old,$Session;
		global $vars;

		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('index',array( 'do'=>'main' )) );
			return true;
		}

		#trp_scope info carry from Edit form page
		$_trp_scope_plain = html_entity_decode(http_get_var('trp_scope'));
		$_trp_scope = json_decode( $_trp_scope_plain ,true );

		#
		$vars = $_POST;
		$message = '';
		$_success = true;
		$_return = _PAGE_MAIN;
		$_sql_limit = 1;
		$_sql_where = '';
		$_preferences = '';
		$_project_id = http_get_var(_Q_VAR_ID);

		# Get selected project
		$_sql_where='';
		$_sql_group='';
		$_sql_sort='';
		$_sql_limit=0;
		$_sql_offset=0;
		$_cache_ttl=0;
		$_fields='p.project_id, p.project_name, p.model_number, p.oem_codename, v.vendor_name, p.tier_id,p.brand,r.release_name,p.release_id';
		$_field_id='project_id';
		$_rs_data_project = app_projects_data($_project_id,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,$_cache_ttl, $_fields, $_field_id);
		$_audit = array(
			(string)$_rs_data_project['project_name'],
			(string)$_rs_data_project['model_number'],
			(string)$_rs_data_project['oem_codename'],
			$data_vendor['vendor_name']
		);

		# get stakeholder info
		$where_clause = ["query" => "s.stakeholder_id IS NOT NULL", "queryParams" => [], "queryParamsType" => ""];
		$data_stakeholders = app_stakeholders_data($_project_id,$where_clause);
		$data_brands = app_brands_id_data();

		/**
		* Get inscope brand
		*/
		$brands = "'".str_replace("::","','",$_rs_data_project['brand'])."'";
		$brands_array = explode(",", $brands);
		$placeholders = implode(",", array_fill(0, count($brands_array), '?'));
		$whereArray = [
			'query' => "brand_name IN($placeholders)", 
			'queryParams' => $brands_array, 
			'queryParamsType' => str_repeat("i", count($brands_array))
		];

		$_brands_arr = app_brands_data($whereArray);
		$_schedule_date_items = app_schedule_items($_project_id);
		#get the first and last transaction schedule items
		if (!empty($_schedule_date_items)) {
			reset($_schedule_date_items);
			$last_trans = current($_schedule_date_items);
		}

		/**
		* Loop through all active fields and check if there is anything input by user
		*/
		# Get schedule related fields
		$_schedule_date_fields = app_schedule_fields('date');
		$_schedule_text_fields = app_schedule_fields('text');
		
		$data_dates = array();
		$email_content['data_dates'] = array();
		foreach ($_schedule_date_fields AS $_id => $_data) {
			$_prev_trans_data = $last_trans[$_id];
			$_prev_value = json_decode($_prev_trans_data['value'],true);
			$found = false;
			$start_date = '';
			$end_date = '';
			$scope_define = $_prev_value['scope_define'];
			
			#look for start date value
			if (http_get_var('date-s-'.$_id) != '') {
				$start_date = http_get_var('date-s-'.$_id);
				$found = true;
			}

			#look for end date value
			if (http_get_var('date-e-'.$_id) != '' OR $_data['name'] == 'TA') {
				if ($_data['name'] == 'TA') {
					$TA_found = false;
					#loop through each brand to get brand specific TA date
					$end_date = "{";
					foreach ($_brands_arr AS $_brand => $_data_brands) {
						if (http_get_var('date-e-'.$_id.'-'.$_data_brands['brand_id']) != '') {
							$TA_found = true;
						}
						$end_date .= '\"'.$_data_brands['brand_id'].'\":\"'.http_get_var('date-e-'.$_id.'-'.$_data_brands['brand_id']).'\",';
					}
					
					if ($TA_found) {
						$end_date = substr($end_date,0,-1)."}";
						$found = true;
					}
					else {
						$end_date = '';
					}
				}
				else {
					$end_date = http_get_var('date-e-'.$_id);
					$found = true;
				}				
			}

			#look for scope_define value from previous record
			if ($scope_define != 0) {
				$found = true;
				
				#look for TRP Version
				$trp_version = $_prev_value['trp_version'];
				
				#look for Primary Brand 
				$primary_brand = $_prev_value['primary_brand'];

				#look for selected scope for each brand
				$test_areas = array();
				$_prev_test_areas = json_decode($_prev_value['inscope_test_areas'],true);
				foreach ($_brands_arr AS $_brand => $_data_brand) {				
					if ($_data_brand['brand_id']==$primary_brand) {
						$email_content['data_dates'][$_id]['primary_brand'] = $_brand;
					}

					$test_areas[$_data_brand['brand_id']] = explode(',',$_prev_test_areas[$_data_brand['brand_id']]);
				}
				
				#look for issue verification selection
				$issue_verification = $_prev_value['issue_verification'];
				
				#look for eUAT selection
				$eUAT = $_prev_value['eUAT'];
				
				#look for tc_count data
				$tc_count = json_encode($_prev_value['tc_count']);
			}
			
			if ($found) {
				$email_content['data_dates'][$_id]['field_name'] = $_data['name'];
				$email_content['data_dates'][$_id]['start_date'] = $start_date;
				if ($_id!=7) {
					$email_content['data_dates'][$_id]['end_date'] = $end_date;
				}
				else {
					$end_date_arr = json_decode( str_replace("\\","",$end_date), true );
					$email_content['data_dates'][$_id]['end_date'] = '';
					foreach ($end_date_arr AS $_id_brand => $_date) {
						$email_content['data_dates'][$_id]['end_date'] .= $data_brands[$_id_brand]['display_name'].': '. $_date."<br/>";
					}
				}
				
				$data_dates[$_id] = '{"start":"'.$start_date.'","end":"'.$end_date.'","scope_define":"'.$scope_define.'"';
				if ($scope_define == 1) {
					$data_dates[$_id] .= ',"trp_version":"'.$trp_version.'","primary_brand":"'.$primary_brand.'","issue_verification":'.$issue_verification;
										
					$_test_area_str = ',"inscope_test_areas":"{';
					foreach ($test_areas AS $_brand_id => $_data_test_areas) {
						//save selected test areas in json format
						$_test_area_str .= '\"'.$_brand_id.'\":\"'.implode(",",$_data_test_areas).'\",';
					}
					$_test_area_str = substr($_test_area_str,0,-1).'}"';
					
					$data_dates[$_id] .= $_test_area_str;
					
					#eUAT
					if (!empty($eUAT)) {
						$data_dates[$_id] .= ',"eUAT":'.$eUAT;
					}
					else {
						$data_dates[$_id] .= ',"eUAT":0';
					}
					
					#tc_count
					if (!empty($tc_count)) {
						$data_dates[$_id] .= ',"tc_count":'.$tc_count;
					}
				}
				
				#check if SIM version data exist.  if so, carry forward.
				$_last_value = json_decode($last_trans[$_id]['value'],true);
				if (isset($_last_value['sim_version'])) {
					$data_dates[$_id] .=',"sim_version":"'.$_last_value['sim_version'].'"';
				}
				$data_dates[$_id] .= '}';

			}
		}
		
		$data_texts = array();
		$email_content['data_texts'] = array();
		foreach ($_schedule_text_fields AS $_id => $_data) {
			$email_content['data_texts'][$_id]['field_name'] = $_data['name'];
			if (trim(http_get_var('text_field-'.$_id)) != '') {
				//if (get_magic_quotes_gpc()) {
					$data_texts[$_id] = stripslashes(trim(http_get_var('text_field-'.$_id)));
					$email_content['data_texts'][$_id]['value'] = stripslashes($data_texts[$_id]);
				//}
				//else {
				//	$data_texts[$_id] = trim(http_get_var('text_field-'.$_id));
				//	$email_content['data_texts'][$_id]['value'] = $data_texts[$_id];
				//}
			}
			else {
				$email_content['data_texts'][$_id]['value'] = 'None';
			}
		}
		
		#check if arrays are empty or not, if empty, then skip and return error message.
		if (empty($data_dates) AND empty($data_texts)) {
			$_success = false;
			$message = 'Please fill out the form';
		}
		else {
			if ($this->action=='save') {
				$data_items = $data_dates + $data_texts;
			}
			else {
				$data_items = $data_dates;
			}
		}
		
		#add info into database
		if( $_success ){			
			#Prepare for database
			$_project_preferences = array( 'categories' => $_data_categories_selection );			
			
			//look for last used transaction id for this project
			$next_transaction_id = app_schedule_transaction_id($_project_id);
					
			//Prepare for database insert
			foreach($data_items AS $_id => $_value) {
				$_sql_ary[] = array(
					'project_id' 				=> (int)$_project_id,
					'transaction_id' 			=> (int)$next_transaction_id,
					'field_id' 					=> (int)$_id,
					'value' 					=> (string)$_value,
					'date_added' 				=> date_get_current( true ),
					'user_id' 					=> (int)$Session->user['U_USER_ID'],
					'WO_status'					=> (int)$last_trans[$_id]['WO_status'],
					'WO_comment'				=> (string)$last_trans[$_id]['WO_comment'],
					'WO_id'						=> (string)$last_trans[$_id]['WO_id'],
					'WO_approved_price'			=> (int)$last_trans[$_id]['WO_approved_price'],
					'po_id'						=> (int)$last_trans[$_id]['po_id'],
				);
			}
			
			// store selected email recipients
			#get email recipient field id
			$_schedule_email_reicpient_field = array_shift(app_schedule_fields('email_recipients'));
			
			$email_recipients = array();
			$email_recipients['to'] = http_get_var('email_list_to');
			$email_recipients['to_other'] = http_get_var('other_emails_to');
			$email_recipients['cc'] = http_get_var('email_list_cc');
			$email_recipients['cc_other'] = http_get_var('other_emails_cc');
			$email_recipients['bcc'] = http_get_var('email_list_bcc');
			$email_recipients['bcc_other'] = http_get_var('other_emails_bcc');
			$email_recipients = json_encode($email_recipients);
			
			// store email recipients
			$_sql_ary[] = array(
				'project_id' 				=> (int)$_project_id,
				'transaction_id' 			=> (int)$next_transaction_id,
				'field_id' 					=> (int)$_schedule_email_reicpient_field['field_id'],
				'value' 					=> (string)$email_recipients,
				'date_added' 				=> date_get_current( true ),
				'user_id' 					=> (int)$Session->user['U_USER_ID'],
				'WO_status'					=> 0,
				'WO_comment'				=> '',
				'WO_id'						=> '',
				'WO_approved_price'			=> '',
				'po_id'						=> '',
			);
			
			#Unset
			unset($data_items);
			#Database include
			//$DB->sql_transaction('begin');
			//$DB->sql_multi_insert( 'project_schedule_items',$_sql_ary );
			foreach ($_sql_ary as $ary){
				if (!is_array($ary)){
					return false;
				}
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "project_schedule_items", $ary);

				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);
			}
			//$DB->sql_transaction('commit');

			$_message = sprintf( string_get_word( 'Project %s schedule has been updated'),$_rs_data_project['project_name'] );
			
			#Send email notification (only when saving new user)
			if( ( config_load('mail_enabled')) AND $this->action=='save')
			{	
				#
				require_once('functions.mail.php');
				# Init
				$_args = array(  );
				#
				# Subject and template are different if we are submitting to TS
				# We also add the project as an attachement
				#
				$today_date = date('F jS, Y');
				
				$_template	= 'project_status_update';
												
				#get to recipients from the status update form
				$_to = (http_get_var('email_list_to')==''?array():http_get_var('email_list_to'));
				$_to_other = (http_get_var('other_emails_to')==''?array():explode(";",str_replace(",",";",http_get_var('other_emails_to'))));
				$_to = array_unique( array_map('strtolower',@array_merge( $_to, (array)$_to_other )) );
				
				#get cc recipients from the status update form
				$_cc = (http_get_var('email_list_cc')==''?array():http_get_var('email_list_cc'));
				$_cc_other = (http_get_var('other_emails_cc')==''?array():explode(";",str_replace(",",";",http_get_var('other_emails_cc'))));
				$_cc = array_unique( array_map('strtolower',@array_merge( $_cc, (array)$_cc_other )) );
				
				#get bcc recipients from the status update form
				$_bcc = (http_get_var('email_list_bcc')==''?array():http_get_var('email_list_bcc'));
				$_bcc_other = (http_get_var('other_emails_bcc')==''?array():explode(";",str_replace(",",";",http_get_var('other_emails_bcc'))));
				$_bcc = array_unique( array_map('strtolower',@array_merge( $_bcc, (array)$_bcc_other )) );
				
				#remove duplicates
				# take out to list from the cc list
				$_cc = array_diff($_cc,(array)$_to);
				# take out to,cc lists from the bcc list
				$_bcc = array_diff($_bcc,(array)$_to);
				$_bcc = array_diff($_bcc,(array)$_cc);

				# send mail if there are any email recipients selected
				if (!empty($_to) OR !empty($_cc) OR !empty($_bcc)) {
				
					#from the submitter
					$user_info = app_users_data($Session->user['U_USER_ID']);
					$_from = array(
						'mail' => $user_info['email'],
						'name' => $user_info['fullname'],
					);
					
					# Get Additional info fields
					$additional_info_data = $this->get_additional_field_items($_project_id,$_brands_arr);
					$additional_info = '<table border="1" style="border-collapse: collapse;">';
					$additional_info .= "<tr><th style='width: 150px;'>Project Field ID</th><th style='width: 150px;'>Field Name</th><th style='width: 200px;' >Value</th></tr>";
					foreach($additional_info_data AS $_id => $_data) {
						$additional_info .= "<tr><td>". $_id ."</td>";
						$additional_info .= "<td>". $_data['item_name'] ."</td>";
						$additional_info .= "<td>". $_data['value'] ."</td></tr>";
					}
					$additional_info .= '</table>';
					
					#get all update comments and format into table format
					$update_comment = '';
					foreach($email_content['data_texts'] AS $_id => $_data) {
						$update_comment .= "<b>".$_data['field_name'].":</b><br/>".nl2br($_data['value'])."<br/><br/>";
					}				
					
					#get all schedule information into table format
					$schedule = '<table border="1" style="border-collapse: collapse;">';
					$schedule .= "<tr><th>Phase</th><th style='width: 150px;'>Start Date</th><th style='width: 150px;'>End Date</th></tr>";
					
					#check if project is cancelled, if so, then project stage = 'Cancelled'
					if (http_get_var('date-e-14')=='cancelled') {
						$project_stage = $_rs_data_project['release_name'].' Cancelled';
					}
					else {
						$project_stage = $_rs_data_project['release_name'].' Planning';
						$today = date("Y-m-d");
						foreach($email_content['data_dates'] AS $_id => $_data) {
							$schedule .= "<tr><th>". $_data['field_name'] ."</th>";
							$schedule .= "<td>". $_data['start_date'] ."</td>";
							$schedule .= "<td>". $_data['end_date'] ."</td>";
							
							if ($_data['field_name'] != 'TA') {
								if (strtotime($_data['start_date']) <= strtotime($today) AND strtotime($today) <= strtotime($_data['end_date']) ) {
									$project_stage = $_rs_data_project['release_name'].'-'.$_data['field_name'].' in progress';
								}
								elseif ( strtotime($_data['end_date']) < strtotime($today) AND $_data['end_date']!='') {
									$project_stage = $_rs_data_project['release_name'].'-'.$_data['field_name'].' completed';
								}
							}
							else {
								$ta_dates = json_decode($data_dates[7],true);
								$ta_datesArr = json_decode($ta_dates['end'],true);
								
								foreach($ta_datesArr AS $_brand_id => $_ta_date) {
									if (strtotime($_ta_date) <= strtotime($today)) {
										$project_stage = $_rs_data_project['release_name']." Closure";
									}
								}
							}
						}
					}
					$schedule .= '</table>';
					
					#get commercial name
					$_item_data = app_projects_items_data( $_project_id,'i.item_id=1125' );
					if (!empty($_item_data)) {
						$_selected_value = json_decode($_item_data[1125]['project_description'],true);
						$_project_name = $_selected_value['cols']['col_1']['selected_value'];
					}
					else {
						$_project_name = $_rs_data_project['project_name'];
					}
					
					$_subject = string_get_word( 'Status Update - '. (string)$_rs_data_project['vendor_name'].' '. (string)$_project_name .' ('. $project_stage .') - '.$today_date);
					
					#get update history information into table format
					$update_history = '';
					if (isset($_schedule_date_items) AND count(array_filter($_schedule_date_items)) >= 1) {
						$update_history = '<b>Status Update History:</b><br/><table border="1" style="border-collapse: collapse;">';
						$update_history .= "<tr><th style='width: 200px'>Submitted Date</th><th style='width: 300px;'>Schedule</th><th style='width: 400px'>Comments</th></tr>";
						
						$prev_transaction = null;					
						foreach($_schedule_date_items AS $_key => $_data) {
							$_transaction_data['submission_date'] = null;
							$_transaction_data['schedule'] = '';
							$_transaction_data['comments'] = '';
							#look for schedule dates info
							foreach ($_schedule_date_fields AS $_field_id => $_field_data) {
								if (isset($_data[$_field_id])) {
									$_item = $_data[$_field_id];
									
									#get start/end dates
									$dates = json_decode($_item['value'],true);
									$_transaction_data['schedule'] .=$_rs_data_project['release_name'].'-'.$_field_data['name'].': ';
									
									if ($_field_id!=7) {
										$_transaction_data['schedule'] .= $dates['start'].' to '.$dates['end'].'<br/>';
									}
									else {
										$end_date_arr = json_decode( stripslashes($dates['end']), true );
										$email_content['data_dates'][$_id]['end_date'] = '';
										$_transaction_data['schedule'] .= '<br/>';
										foreach ($end_date_arr AS $_id_brand => $_date) {
											$_transaction_data['schedule'] .= '- '.$data_brands[$_id_brand]['display_name'].': '. $_date."<br/>";
										}
									}				

									#look for submission_date for this transaction
									if ($_transaction_data['submission_date'] == null) {
										$_transaction_data['submission_date'] = $_item['date_added'];
									}
								}
							}
							
							#look for comments info
							foreach ($_schedule_text_fields AS $_field_id => $_field_data) {
								if (isset($_data[$_field_id])) {
									$_item = $_data[$_field_id];
									
									#get comment
									$_transaction_data['comments'] .= $_field_data['name'].':<br/>'.$_item['value']."<br/><br/>";
									
									#look for submission_date for this transaction
									if ($_transaction_data['submission_date'] == null) {
										$_transaction_data['submission_date'] = $_item['date_added'];
									}
								}
							}
							
							#check if the previous transaction was only a WO_status update, if so, then discard previous transaction
							#else, print previous transaction
							if ($prev_transaction == null OR ($prev_transaction['schedule']==$_transaction_data['schedule'] AND $prev_transaction['comments']=='') ) {
								#do nothing, skip to next transaction
							}
							else {
								#add transaction into update history table
								$update_history .= '<tr>';
								$update_history .= '<td>'.$prev_transaction['submission_date'].'</td>';
								$update_history .= '<td>'.$prev_transaction['schedule'].'</td>';
								$update_history .= '<td>'.$prev_transaction['comments'].'</td>';
								$update_history .= '</tr>';
							}				
							$prev_transaction = $_transaction_data;
						}
						#add transaction into update history table
						$update_history .= '<tr>';
						$update_history .= '<td>'.$prev_transaction['submission_date'].'</td>';
						$update_history .= '<td>'.$prev_transaction['schedule'].'</td>';
						$update_history .= '<td>'.$prev_transaction['comments'].'</td>';
						$update_history .= '</tr>';
						$update_history .= '</table><br/><br/>';
					}
									
					$_keys = array( 
						'%project_name%',
						'%date%',
						'%update_comment%',
						'%schedule%',
						'%additional_info%',
						'%update_history%',
						'%submitter%'
					);
					$_values = array(  
						(string)$_rs_data_project['vendor_name'].' '.$_project_name,
						(string)$today_date,
						(string)$update_comment,
						(string)$schedule,
						(string)$additional_info,
						(string)$update_history,
						(string)$Session->user['U_FULL_NAME']
					);				

					$_lang = config_load('site_language');
					#
					list( $_to, $_from, $_content, $_use_template ) = mail_prepare( $_template, $_keys, $_values, $_to, $_from, $_lang );
					#				
					#Store in database or send immediately
					if( config_load('mail_method')==MAIL_METHOD_DB ){
						pc_mail_insert_db( $_from,implode(";",(array)$_to),implode(";",(array)$_cc),implode(";",(array)$_bcc),$_subject,$_content );
					}else{
						$_email_sent = pc_mail_send( $_to,$_cc,$_bcc,$_from,$_subject,$_content,$_use_template,$_attachments);
					}	
				}
			}
		}				
		#Audit
		if( $_success ){
			$_audit = array(
				(string)$_rs_data_project['project_name'],
				(string)$_rs_data_project['model_number'],
				(string)$_rs_data_project['oem_codename'],
				$data_vendor['vendor_name']
			);
			system_set_audit( string_get_word( 'Modified project schedule' ), $_audit );
		}
		#Unset
		unset( $_rs_data_project );
		
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$message);
		}else{
			$Session->AssignMessage( $_message);
			html_send_header( http_get_link('schedule',array( 'do'=>'edit', 'id'=>http_get_var('id') ))); 
			
			return true;
		}
		return true;
	}
	/**
	 * Update PO#
	 * @return bool
	 */
	private function Update_PO(){
		global $DB,$DB_SECURE,$DB_old,$Session;
		global $vars;
				
		#
		if ($vars['request_method']=='get') {
			$vars = $_GET;
		} 
		else {
			$vars = $_POST;
		}
		
		$message = '';
		$_success = true;
		$_return = _PAGE_MAIN;
		$_sql_limit = 1;
		$_sql_where = '';
		$_preferences = '';
		$_project_id = $vars[_Q_VAR_ID];
		$_schedule_field_id = $vars[_Q_VAR_TASK];
		$_current_datetime = date_get_current( true );

		# Get selected project
		$_sql_where='';
		$_sql_group='';
		$_sql_sort='';
		$_sql_limit=0;
		$_sql_offset=0;
		$_cache_ttl=0;	
		$_fields='p.project_id, p.project_name,p.model_name, p.status,p.tier_id, t.tier_name,p.locked,p.certification_reuse,p.brand,p.release_id,r.release_name,v.vendor_name,p.oem_codename,p.model_number';
		$_field_id='project_id';
		$_rs_data_project = app_projects_data($_project_id,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,$_cache_ttl, $_fields, $_field_id);
		$_audit = array(
			(string)$_rs_data_project['project_name'],
			(string)$_rs_data_project['model_number'],
			(string)$_rs_data_project['oem_codename'],
			$data_vendor['vendor_name']
		);
			
		#get all existing date items
		$_schedule_date_items = app_schedule_items($_project_id);
		
		#get the first and last transaction schedule items
		reset($_schedule_date_items);
		$last_trans = current($_schedule_date_items);
		
		#save dates fields again and replace the WO_comment for the field that is being updated		
		if ($vars['WO_comment-'.$_schedule_field_id] != '') {
			//fix magic quote problem (font tags)
			if (get_magic_quotes_gpc()) {
				$vars['WO_comment-'.$_schedule_field_id] = stripslashes(trim($vars['WO_comment-'.$_schedule_field_id]));
			}
		
			if ($last_trans[$_schedule_field_id]['WO_comment'] == '') {
				$last_trans[$_schedule_field_id]['WO_comment'] = "[".$Session->user['U_FULL_NAME'].'-'.$_current_datetime."]\r\n".$vars['WO_comment-'.$_schedule_field_id];
			}
			else {
				$last_trans[$_schedule_field_id]['WO_comment'] .= "\r\n[".$Session->user['U_FULL_NAME'].'-'.$_current_datetime."]\r\n".$vars['WO_comment-'.$_schedule_field_id];
			}
		}
		
		# get date fields
		$_schedule_date_fields = app_schedule_fields('date');
			
		#add info into database
		if( $_success ){					
			//look for last used transaction id for this project
			$next_transaction_id = app_schedule_transaction_id($_project_id);
			
			//Prepare for database insert
			foreach($last_trans AS $_id => $_value) {
				if ($_id==$_schedule_field_id) {										
					# Get PO#
					if (isset($vars['po_id-'.$_id])) {
						$_value['po_id'] = $vars['po_id-'.$_id];
					}
					else {
						$_value['po_id'] = '';
					}
				}

				if (isset($_schedule_date_fields[$_id])) {
					$_sql_ary[] = array(
						'project_id' 				=> (int)$_project_id,
						'transaction_id' 			=> (int)$next_transaction_id,
						'field_id' 					=> (int)$_id,
						'value' 					=> (string)$_value['value'],
						'date_added' 				=> $_current_datetime,
						'user_id' 					=> (int)$Session->user['U_USER_ID'],
						'WO_status'					=> (int)$_value['WO_status'],
						'WO_comment'				=> (string)$_value['WO_comment'],
						'WO_id'						=> (string)$_value['WO_id'],
						'WO_approved_price'			=> $_value['WO_approved_price'],
						'po_id'						=> $_value['po_id']
					);
				}
			}			

			#Database include
			//$DB->sql_transaction('begin');
			//$DB->sql_multi_insert( 'project_schedule_items',$_sql_ary );
			foreach ($_sql_ary as $ary){
				if (!is_array($ary)){
					return false;
				}
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "project_schedule_items", $ary);

				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);
			}
			//$DB->sql_transaction('commit');

			$_message = sprintf( string_get_word( 'Project %s WO has been updated'),$_rs_data_project['project_name'] );
			
		}				
		#Audit
		if( $_success ){
			$_audit = array(
				(string)$_rs_data_project['project_name'],
				(string)$_rs_data_project['model_number'],
				(string)$_rs_data_project['oem_codename'],
				$data_vendor['vendor_name']
			);
			system_set_audit( string_get_word( 'Modified project schedule - Updated PO#' ), $_audit );
		}
		#Unset
		unset( $_rs_data_project );
		unset( $last_trans);
		
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$message);
		}else{
			$Session->AssignMessage( $_message);
			html_send_header( http_get_link('schedule',array( 'do'=>'edit', 'id'=>http_get_var('id') ))); 
						
			return true;
		}
		return true;
	}
	/**
	 * Request Work Order
	 * @return bool
	 */
	private function Request_WO(){
		global $DB,$DB_SECURE,$DB_old,$Session;
		global $vars;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('index',array( 'do'=>'main' )) );
			return true;
		}
	
		#trp_scope info carry from Edit form page
		$_trp_scope_plain = html_entity_decode(http_get_var('trp_scope'));
		$_trp_scope = json_decode( stripslashes($_trp_scope_plain) ,true );

		#
		$_auto_approve_wo = true; //system will auto approve the wo without waiting for admin to approve it.
		$vars = $_POST;
		$message = '';
		$_success = true;
		$_return = _PAGE_MAIN;
		$_sql_limit = 1;
		$_sql_where = '';
		$_preferences = '';
		$_project_id = http_get_var(_Q_VAR_ID);
		$_schedule_field_id = http_get_var(_Q_VAR_TASK);
		$_current_datetime = date_get_current( true );

		# Get selected project
		$_sql_where='';
		$_sql_group='';
		$_sql_sort='';
		$_sql_limit=0;
		$_sql_offset=0;
		$_cache_ttl=0;	
		$_fields='p.project_id, p.project_name,p.model_name, p.status, t.tier_name,p.locked,p.certification_reuse,p.brand,p.release_id,r.release_name,v.vendor_name,p.oem_codename,p.model_number';
		$_field_id='project_id';
		$_rs_data_project = app_projects_data($_project_id,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,$_cache_ttl, $_fields, $_field_id);
		$_audit = array(
			(string)$_rs_data_project['project_name'],
			(string)$_rs_data_project['model_number'],
			(string)$_rs_data_project['oem_codename'],
			$data_vendor['vendor_name']
		);


		# Get inscope brand
		$brands = "'".str_replace("::","','",$_rs_data_project['brand'])."'";
		$brands_array = explode(",", $brands);
		$placeholders = implode(",", array_fill(0, count($brands_array), '?'));
		$whereArray = [
			'query' => "brand_name IN($placeholders)", 
			'queryParams' => $brands_array, 
			'queryParamsType' => str_repeat("i", count($brands_array))
		];

		$_brands_arr = app_brands_data($whereArray);
		$data_brands_by_id = app_brands_id_data();
		$data_brands = array();
		foreach ($_brands_arr AS $_brand => $_data) {
			$data_brands[$_data['brand_id']] = $_brand;
		}
		
		#get all existing date items
		$_schedule_date_items = app_schedule_items($_project_id);
		
		#get the first and last transaction schedule items
		reset($_schedule_date_items);
		$last_trans = current($_schedule_date_items);
		
		#save dates fields again and replace the WO_status and WO_comment for the field that is being requested for WO
		$last_trans[$_schedule_field_id]['WO_status'] = 1;

		if ($vars['WO_comment-'.$_schedule_field_id] != '') {
			//fix magic quote problem (font tags)
			//if (get_magic_quotes_gpc()) {
				$vars['WO_comment-'.$_schedule_field_id] = stripslashes(trim($vars['WO_comment-'.$_schedule_field_id]));
			//}
			
			if ($last_trans[$_schedule_field_id]['WO_comment'] == '') {
				$last_trans[$_schedule_field_id]['WO_comment'] = "[".$Session->user['U_FULL_NAME'].'-'.$_current_datetime."]\r\n".$vars['WO_comment-'.$_schedule_field_id];
			}
			else {
				$last_trans[$_schedule_field_id]['WO_comment'] .= "\r\n[".$Session->user['U_FULL_NAME'].'-'.$_current_datetime."]\r\n".$vars['WO_comment-'.$_schedule_field_id];
			}
		}
		
		# get date fields
		$_schedule_date_fields = app_schedule_fields('date');
		
		#add info into database
		if( $_success ){					
			//look for last used transaction id for this project
			$next_transaction_id = app_schedule_transaction_id($_project_id);
			
			//Prepare for database insert
			
			foreach($last_trans AS $_id => $_value) {
				
				#if this is the phase being requested, grab $_value from the form instead
				if ($_schedule_field_id == $_id) {
					$_old_value =  json_decode( $_value['value'] ,true );
					
					#look for scope_define value from previous record
					$_old_value['scope_define'] = 1;
						
					#look for TRP Version
					$_old_value['trp_version'] = $vars['trp_version-'.$_id];
					
					#look for Primary Brand 
					$_old_value['primary_brand'] = $vars['primary_brand-'.$_id];

					#look for selected scope for each brand
					$test_areas = array();
					foreach ($_brands_arr AS $_brand => $_data_brand) {				
						$checkboxArr_name = 'inscope_test_areas-'.$_id.'-'.$_data_brand['brand_id'].'-'.$_old_value['trp_version'];
						if ($_data_brand['brand_id']==$_old_value['primary_brand']) {
							$checkboxArr_name .= '-primary';
						}
						else {
							$checkboxArr_name .= '-secondary';
						}
						$test_areas[$_data_brand['brand_id']] = implode(",",(array)http_get_var($checkboxArr_name));
					}
					
					$_old_value['inscope_test_areas'] = json_encode($test_areas);
					$_old_value['issue_verification'] = (isset($vars['issue_verification-'.$_id])?1:0);
					$_old_value['eUAT'] = (isset($vars['eUAT-'.$_id])?1:0);
					
					#record scope test case count info
					$_tc_count = array("all"=>$vars['total-tc-allbrand-'.$_id.'-input']);
					foreach($_brands_arr AS $_brand => $_data_brand) {
						if ($_data_brand['brand_id']==$_old_value['primary_brand']) {
							$_tc_count[$_data_brand['brand_id']] = $vars['total-tc-'.$_id.'-'.$_data_brand['brand_id'].'-primary-input'];
						}
						else {
							$_tc_count[$_data_brand['brand_id']] = $vars['total-tc-'.$_id.'-'.$_data_brand['brand_id'].'-secondary-input'];
						}
					}
					$_old_value['tc_count'] = json_encode($_tc_count);
					$_new_value = json_encode($_old_value);
				}
				else {
					$_new_value = $_value['value'];
				}
				
				if (isset($_schedule_date_fields[$_id])) {
					$_sql_ary[] = array(
						'project_id' 				=> (int)$_project_id,
						'transaction_id' 			=> (int)$next_transaction_id,
						'field_id' 					=> (int)$_id,
						'value' 					=> (string)$_new_value,
						'date_added' 				=> $_current_datetime,
						'user_id' 					=> (int)$Session->user['U_USER_ID'],
						'WO_status'					=> (int)$_value['WO_status'],
						'WO_comment'				=> (string)$_value['WO_comment'],
						'WO_id'						=> (string)$_value['WO_id'],
						'WO_approved_price'			=> (int)$_value['WO_approved_price'],
						'po_id'						=> $_value['po_id']
					);
				}				
			}

			#Database include
			//$DB->sql_transaction('begin');
			//$DB->sql_multi_insert( 'project_schedule_items',$_sql_ary );
			foreach ($_sql_ary as $ary){
				if (!is_array($ary)){
					return false;
				}
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "project_schedule_items", $ary);

				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);
			}
			//$DB->sql_transaction('commit');

			$_message = sprintf( string_get_word( 'Project %s WO has been requested'),$_rs_data_project['project_name'] );
			
			#Send email notification (only when saving new user)
			#NOTE: we disable email notification if AUTO APPROVE WO is ON.  We'll push the email in Approve WO instead.
			if( ( config_load('mail_enabled')) AND !$_auto_approve_wo)
			{
				#
				require_once('functions.mail.php');
				# Init
				$_args = array(  );
				#
				# Subject and template are different if we are submitting to TS
				# We also add the project as an attachement
				#
				$_date = date('F jS, Y');

				$_subject = string_get_word( 'WO Request - ' . (string)$_rs_data_project['project_name'] .' - '.$_date);
				$_template	= 'project_WO_request';
				
				# get WO manager emails
				$_WO_managers = array_filter(explode(",",config_load('WO_request_recipients_user_id')));

				$where_clause = $DB_old->sql_in_set_secure( 'u.user_id' , $_WO_managers, false, true );
				$whereArray = $DB_old->sql_in_set_secure( 'u.user_id' , $_WO_managers, false, true );
				$_WO_managers = app_users_data(null,$whereArray);

				foreach($_WO_managers AS $_id => $_data) {
					$_to_WO_managers[] = $_data['email'];
					$_WO_managers_names[] = $_data['fullname'];
				}
				$_to = $_to_WO_managers;
				
				#always cc program manager, device lead, external lab manager
				$where_clause = ["query" => "s.stakeholder_id IS NOT NULL", "queryParams" => [], "queryParamsType" => ""];
				$data_stakeholders = app_stakeholders_data($_project_id,$where_clause);
				$_cc[] = $data_stakeholders[7]['email'];
				$_cc[] = $data_stakeholders[6]['email'];
				
				#lab managers
				$data_lab_reference = app_dl_lab_references_data($data_stakeholders[6]['user_id']);
				$data_lab_preferences = json_decode($data_lab_reference['preferences'],true);
				$data_lab_managers_ids = explode(",",$data_lab_preferences['wo_managers']);
				
				foreach($data_lab_managers_ids AS $id) {
					$_user_data = app_users_data($id);
					$_cc[] = $_user_data['email'];
				}
				
				$_cc = array_map('strtolower',(array)$_cc);
				
				$_bcc = array();
			
				#remove to list from the cc list
				$_cc = array_diff((array)$_cc,(array)$_to);

				#from the submitter
				$user_info = app_users_data($Session->user['U_USER_ID']);
				$_from = array(
					'mail' =>config_load('mail_from'),
					'name' => config_load('site_application_name'),
				);				
								
				$_message = sprintf( string_get_word( 'Project %s WO request has been sent to '. implode(", ",(array)$_WO_managers_names)),$_rs_data_project['project_name'] );

				$_dates = json_decode($last_trans[$_schedule_field_id]['value'],true);
				#get form fields
				$_dates['trp_version'] = $vars['trp_version-'.$_schedule_field_id];
				$_dates['primary_brand'] = $vars['primary_brand-'.$_schedule_field_id];			
				$_dates['issue_verification'] = (isset($vars['issue_verification-'.$_schedule_field_id])?1:0);
				$_dates['eUAT'] = (isset($vars['eUAT-'.$_schedule_field_id])?1:0);
				$test_areas = array();
				foreach ($_brands_arr AS $_brand => $_data_brand) {				
					$checkboxArr_name = 'inscope_test_areas-'.$_schedule_field_id.'-'.$_data_brand['brand_id'].'-'.$_dates['trp_version'];
					if ($_data_brand['brand_id']==$_dates['primary_brand']) {
						$checkboxArr_name .= '-primary';
					}
					else {
						$checkboxArr_name .= '-secondary';
					}
					
					$test_areas[$_data_brand['brand_id']] = http_get_var($checkboxArr_name);
				}
				
				$_dates['inscope_test_areas'] = json_encode($test_areas);
				
				$_scope_of_testing = '';
				
				#include tc count for all brands
				if (isset($_tc_count['all'])) {
					$_scope_of_testing .= "[Total Test Cases - All Brands=".$_tc_count['all']."]<br/><br/>";
				}
				
				#check if issue verification is in-scope
				if ($_dates['issue_verification']==1) {
					$_scope_of_testing .= "Issue Verification<br/>";
				}
				#check if e-UAT is in-scope
				if ($_dates['eUAT']==1) {
					$_scope_of_testing .= "eUAT<br/>";
				}
				#adding extra line if afte the selected testing scope
				if($_dates['eUAT']==1 || $_dates['issue_verification']==1){
					$_scope_of_testing .= "<br/>";
				}
				foreach($_brands_arr AS $_name => $_data_brands) {
					//get the list of test area names for this brand
					$area_names = app_trp_area_names(
						$_trp_scope['content'][$_data_brands['brand_id']][$_dates['trp_version']]['version_data'],
						($_data_brands['brand_id'] == $_dates['primary_brand'] ? 'primary' : 'secondary'),
						array(3, $_schedule_date_fields[$_schedule_field_id]['trp_phase_id'])
					);

					//decode the recorded inscope area json format
					$inscope_areas =$test_areas[$_data_brands['brand_id']];
					$inscope_area_names = array();
					foreach($inscope_areas AS $_id) {
						$inscope_area_names[$_id] = $area_names[$_id];
					}
					$_scope_of_testing .= $_data_brands['display_name'];
					$_scope_of_testing .= ': Price Category: <b>TRP.'.$_trp_scope['content'][$_dates['primary_brand']][$_dates['trp_version']]['version_name'];
					
					//scope type 
					if ($_data_brands['brand_id'] != $_dates['primary_brand']) {
						$_scope_of_testing .= " MB";
					}

					if ($_schedule_date_fields[$_schedule_field_id]['trp_phase_id'] == 6) {
						$_scope_of_testing .= " MR-V1";
					}
					elseif($_schedule_date_fields[$_schedule_field_id]['trp_phase_id']==1) {
						$_scope_of_testing .= " VR";
					}
					elseif($_schedule_date_fields[$_schedule_field_id]['trp_phase_id']==3) {
						$_scope_of_testing .= " Full";
					}
					else {
						$_scope_of_testing .= " Regression";
					}
					
					//add tc count info
					if (isset($_tc_count[$_data_brands['brand_id']])) {
						$_scope_of_testing .= " - [Total Test Case=". $_tc_count[$_data_brands['brand_id']] ."]";
					}
					
					$_scope_of_testing .= "</b><br/>".implode(", ",(array)$inscope_area_names)."<br/><br/>";
					
				}
				$_project_window = app_project_window($_dates['start'],$_dates['end']);
				
				# get WO information a table format
				$_WO_details = '<table border="1" style="border-collapse: collapse;">';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Project Name</th><td>'. $_rs_data_project['vendor_name'].' '.$_rs_data_project['project_name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Model Name</th><td>'. $_rs_data_project['model_name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Stage</th><td>'.$_rs_data_project['release_name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Iteration</th><td>'.$_schedule_date_fields[$_schedule_field_id]['name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Start Date</th><td>'.$_dates['start'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">End Date</th><td>'.$_dates['end'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Project Window</th><td>'.$_project_window .'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Tier</th><td>'.$_rs_data_project['tier_name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">TRP Category</th><td>'.($_rs_data_project['certification_reuse']==''?'Standalone':$_rs_data_project['certification_reuse']).'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Device lead</th><td>'.$data_stakeholders[6]['name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Primary Brand</th><td>'.$data_brands_by_id[$_dates['primary_brand']]['display_name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Scope of Testing</th><td>'.$_scope_of_testing.'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Comments</th><td>'. nl2br($last_trans[$_schedule_field_id]['WO_comment']).'</td></tr>';
				$_WO_details .= '</table>';

				$project_url = http_get_link('schedule',array( 'do'=>'edit', 'id'=>http_get_var('id') ));
								
				$_keys = array( 
					'%project_name%',
					'%date%',
					'%WO_details%',
					'%project_url%',
					'%submitter%'
				);
				$_values = array(  
					(string)$_rs_data_project['project_name'],
					(string)$_date,
					(string)$_WO_details,
					(string)$project_url,
					(string)$Session->user['U_FULL_NAME']
				);				
								
				$_lang = config_load('site_language');
				#
				list( $_to, $_from, $_content, $_use_template ) = mail_prepare( $_template, $_keys, $_values, $_to, $_from, $_lang );
				#				

				#Store in database or send immediately
				if( config_load('mail_method')==MAIL_METHOD_DB ){
					pc_mail_insert_db( $_from,implode(";",(array)$_to),implode(";",(array)$_cc),implode(";",(array)$_bcc),$_subject,$_content );
				}else{
					$_email_sent = pc_mail_send( $_to,$_cc,$_bcc,$_from,$_subject,$_content,$_use_template,$_attachments);
				}				
			}
		}				
		#Audit
		if( $_success ){
			$_audit = array(
				(string)$_rs_data_project['project_name'],
				(string)$_rs_data_project['model_number'],
				(string)$_rs_data_project['oem_codename'],
				$data_vendor['vendor_name']
			);
			system_set_audit( string_get_word( 'Modified project schedule - WO Request' ), $_audit );
		}
		#Unset
		unset( $_rs_data_project );
		unset( $last_trans);
		
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$message);
		}else{
			$Session->AssignMessage( $_message);
			if ($_auto_approve_wo) {
				#we want to auto Approve WO
				$this->Approve_WO();
			} else {
				html_send_header( http_get_link('schedule',array( 'do'=>'edit', 'id'=>http_get_var('id') ))); 
			}
			
			return true;
		}
		return true;
	}
	/**
	 * Approve Work Order
	 * @return bool
	 */
	private function Approve_WO(){
		global $DB,$DB_SECURE,$DB_old,$Session;
		global $vars;	
		
		#
		if ($vars['request_method']=='get') {
			$vars = $_GET;
		} 
		else {
			$vars = $_POST;
		}

		$message = '';
		$_success = true;
		$_return = _PAGE_MAIN;
		$_sql_limit = 1;
		$_sql_where = '';
		$_preferences = '';
		$_project_id = http_get_var(_Q_VAR_ID);
		$_schedule_field_id = http_get_var(_Q_VAR_TASK);
		$_current_datetime = date_get_current( true );
		$where_clause = ["query" => "s.stakeholder_id IS NOT NULL", "queryParams" => [], "queryParamsType" => ""];
		$data_stakeholders = app_stakeholders_data($_project_id,$where_clause);

		# Get selected project
		$_sql_where='';
		$_sql_group='';
		$_sql_sort='';
		$_sql_limit=0;
		$_sql_offset=0;
		$_cache_ttl=0;	
		$_fields='p.project_id, p.project_name,p.model_name, p.status,p.tier_id, t.tier_name,p.locked,p.certification_reuse,p.brand,p.release_id,r.release_name,v.vendor_name,p.oem_codename,p.model_number,dc.device_category_name';
		$_field_id='project_id';
		$_rs_data_project = app_projects_data($_project_id,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,$_cache_ttl, $_fields, $_field_id);
		$_audit = array(
			(string)$_rs_data_project['project_name'],
			(string)$_rs_data_project['model_number'],
			(string)$_rs_data_project['oem_codename'],
			$data_vendor['vendor_name']
		);
			
		# Get inscope brand
		$brands = "'".str_replace("::","','",$_rs_data_project['brand'])."'";
		$brands_array = explode(",", $brands);
		$placeholders = implode(",", array_fill(0, count($brands_array), '?'));
		$whereArray = [
			'query' => "brand_name IN($placeholders)", 
			'queryParams' => $brands_array, 
			'queryParamsType' => str_repeat("i", count($brands_array))
		];

		$_brands_arr = app_brands_data($whereArray);
		$brands = '';
		$data_brands_by_id = app_brands_id_data();
		$data_brands = array();
		foreach ($_brands_arr AS $_brand => $_data) {
			$brands = $brands.$_data['brand_id'].',';
			$data_brands[$_data['brand_id']] = $_brand;
		}
		$brands = substr($brands,0,-1);
				
		#trp_scope info carry from Edit form page
		if (isset($vars['trp_scope'])) {
			$_trp_scope_plain = html_entity_decode(http_get_var('trp_scope'));
			$_trp_scope = json_decode( stripslashes($_trp_scope_plain) ,true );
		}
		else {
			#get trp scope from external source
			$trp_source = config_load('external_url_trp_scope');
			
			//if we are using new tier system T1/T2/T3, we cast it into PT-Vas Tier to get TRP scope
			if ($_rs_data_project['tier_id']>=7) {
				$_scope_tier = 3;
			}
			else {
				$_scope_tier = $_rs_data_project['tier_id'];
			}
			$_trp_scope_plain = file_get_contents($trp_source.'&category='.($_rs_data_project['device_category_name'] != ''?$_rs_data_project['device_category_name']:'Standalone').'&brands='.$brands.'&tier='.$_scope_tier );
			$_trp_scope = json_decode( utf8_encode($_trp_scope_plain) ,true );
		}			
		
		#get all existing date items
		$_schedule_date_items = app_schedule_items($_project_id);
		
		#get the first and last transaction schedule items
		reset($_schedule_date_items);
		$last_trans = current($_schedule_date_items);
		
		#save dates fields again and replace the WO_status and WO_comment for the field that is being requested for WO
		$last_trans[$_schedule_field_id]['WO_status'] = 2;
		
		

		if ($vars['WO_comment-'.$_schedule_field_id] != '') {
			//fix magic quote problem (font tags)
			//if (get_magic_quotes_gpc()) {
				$vars['WO_comment-'.$_schedule_field_id] = stripslashes(trim($vars['WO_comment-'.$_schedule_field_id]));
			//}
		
			if ($last_trans[$_schedule_field_id]['WO_comment'] == '') {
				$last_trans[$_schedule_field_id]['WO_comment'] = "[".$Session->user['U_FULL_NAME'].'-'.$_current_datetime."]\r\n".$vars['WO_comment-'.$_schedule_field_id];
			}
			else {
				$last_trans[$_schedule_field_id]['WO_comment'] .= "\r\n[".$Session->user['U_FULL_NAME'].'-'.$_current_datetime."]\r\n".$vars['WO_comment-'.$_schedule_field_id];
			}
		}
		
		# get date fields
		$_schedule_date_fields = app_schedule_fields('date');
		//Launch or MR?  **if project is in MR stage, we cast V1 TRP scope to be 6 instead of 3 (6=MR-V1 scope)
		if (strpos($_rs_data_project['release_name'],"MR") !==false) {
			$_schedule_date_fields[2]['trp_phase_id']=6;
		}
		
		# generate WO# in the format of LAB_acronym-project_id-stage-iteration
		# get lab acronym
		$lab_info = app_dl_lab_references_data($data_stakeholders[6]['user_id']);
		$lab_acronym = $lab_info['acronym'];
	
		$_WO_id = $lab_acronym.'-'.$_project_id.'-'.$_rs_data_project['release_name'].'-'.$_schedule_date_fields[$_schedule_field_id]['name'];

		$last_trans[$_schedule_field_id]['WO_id'] = $_WO_id;
		
		#add info into database
		if( $_success ){					
			//look for last used transaction id for this project
			$next_transaction_id = app_schedule_transaction_id($_project_id);
			
			//Prepare for database insert
			foreach($last_trans AS $_id => $_value) {
				if ($_value['WO_status'] <=1 ) {
					$approved_price = null;
				}
				elseif ($_value['WO_status']==2 AND $_id==$_schedule_field_id) {
					if ($vars['return_page'] != "wo_manager" AND isset($vars['WO_final_price-'.$_id])) {
						$approved_price = (int)$vars['WO_final_price-'.$_id];
					}
					else {
						//calculate total price
						$_item_value = json_decode($_value['value'],true);
						$_inscope_test_areas = json_decode($_item_value['inscope_test_areas'],true);
						
						
						$device_category=($_rs_data_project['certification_reuse']==''?'Standalone':$_rs_data_project['certification_reuse']);
						
						$approved_price = 0;
						
						foreach($_inscope_test_areas AS $_brand_id => $_areas) {
							$mb = ($_item_value['primary_brand']==$_brand_id?'primary':'secondary');
							$phase_id = app_trp_scope_name_by_id($_schedule_date_fields[$_id]['trp_phase_id'],$mb);
							
							if ($_areas != '') {
								$price = app_scope_price_data($_item_value['trp_version'],$_rs_data_project['tier_id'],$device_category,$_brand_id,$phase_id,$_areas,$lab_info['lab_id']);
							}
							else {
								$price = 0;
							}
							$approved_price += $price;
						}
						
						#check if issue verification is inscope
						if ($_item_value['issue_verification']==1) 
						{
							$issue_verification_price = app_scope_price_data($_item_value['trp_version'],0,'issue_verification',0,0,0,$lab_info['lab_id']);
							$approved_price += $issue_verification_price;							
						}
					}
					
					# add SIM version into value field
					$data_sim_versions = app_sim_version_data(null);
					$_new_value = json_decode($_value['value'],true);
					if (isset($vars['sim_version-'.$_id])) {
						$_new_value['sim_version'] = $vars['sim_version-'.$_id];
					}
					else {
						#use newest SIM version.
						reset($data_sim_versions);
						$_new_value['sim_version'] = key($data_sim_versions);						
					}
					
					# email use
					$_email_sim_version = $data_sim_versions[$_new_value['sim_version']]['name'];
					
					# Get SIM Versions
					$_sim_versions = app_sim_version_data($vars['sim_version-'.$_schedule_field_id]);
					$_value['value'] = json_encode($_new_value);
					
					# Get PO#
					if (isset($vars['po_id-'.$_id])) {
						$_value['po_id'] = $vars['po_id-'.$_id];
					}
					else {
						$_value['po_id'] = '';
					}
				}
				else {
					$approved_price = $_value['WO_approved_price'];
				}

				if (isset($_schedule_date_fields[$_id])) {
					$_sql_ary[] = array(
						'project_id' 				=> (int)$_project_id,
						'transaction_id' 			=> (int)$next_transaction_id,
						'field_id' 					=> (int)$_id,
						'value' 					=> (string)$_value['value'],
						'date_added' 				=> $_current_datetime,
						'user_id' 					=> (int)$Session->user['U_USER_ID'],
						'WO_status'					=> (int)$_value['WO_status'],
						'WO_comment'				=> (string)$_value['WO_comment'],
						'WO_id'						=> (string)$_value['WO_id'],
						'WO_approved_price'			=> $approved_price,
						'po_id'						=> $_value['po_id']
					);
				}
			}
			
			#extract the value of the last transaction - tc_count
			$_last_trans_value = json_decode($last_trans[$_schedule_field_id]['value'],true);
			$_tc_count = json_decode($_last_trans_value['tc_count'],true);

			#Database include
			//$DB->sql_transaction('begin');
			//$DB->sql_multi_insert( 'project_schedule_items',$_sql_ary );
			foreach ($_sql_ary as $ary){
				if (!is_array($ary)){
					return false;
				}
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "project_schedule_items", $ary);

				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);
			}
			//$DB->sql_transaction('commit');

			$_message = sprintf( string_get_word( 'Project %s WO has been approved'),$_rs_data_project['project_name'] );
			
			#Send email notification (only when saving new user)
			if( ( config_load('mail_enabled')) )
			{
				#
				require_once('functions.mail.php');
				# Init
				$_args = array(  );
				#
				# Subject and template are different if we are submitting to TS
				# We also add the project as an attachement
				#
				$_date = date('F jS, Y');

				$_subject = string_get_word( 'WO Approved - ' . (string)$_rs_data_project['project_name'] .' - '.$_date);
				$_template	= 'project_WO_approved';
				
				#always cc program manager and device lead, WO managers
				# get WO manager emails
				$_WO_managers = array_filter(explode(",",config_load('WO_request_recipients_user_id')));
				$where_clause = $DB_old->sql_in_set_secure('u.user_id', $_WO_managers);
				$_WO_managers = app_users_data(null,$where_clause);

				foreach($_WO_managers AS $_id => $_data) {
					$_to_WO_managers[] = $_data['email'];
					$_WO_managers_names[] = $_data['fullname'];
				}
				$_cc = $_to_WO_managers;
				
				# get program manager and device lead
				$where_clause = ["query" => "s.stakeholder_id IS NOT NULL", "queryParams" => [], "queryParamsType" => ""];
				$data_stakeholders = app_stakeholders_data($_project_id,$where_clause);
				$_cc[] = $data_stakeholders[7]['email'];
				$_cc[] = $data_stakeholders[6]['email'];
				$_cc = array_map('strtolower',$_cc);
				
				#to external lab manager
				$data_lab_reference = app_dl_lab_references_data($data_stakeholders[6]['user_id']);
				$data_lab_preferences = json_decode($data_lab_reference['preferences'],true);
				$data_lab_managers_ids = explode(",",$data_lab_preferences['wo_managers']);
				
				foreach($data_lab_managers_ids AS $id) {
					$_user_data = app_users_data($id);
					$_to[] = $_user_data['email'];
				}
				
				$_to = array_map('strtolower',$_to);

				#remove to list from the cc list
				$_cc = array_diff($_cc,$_to);
				
				$_bcc = array();		

				#from the submitter
				$user_info = app_users_data($Session->user['U_USER_ID']);
				$_from = array(
					'mail' => $user_info['email'],
					'name' => config_load('site_application_name'),
				);				
				
				$_message = sprintf( string_get_word( 'Project %s WO has been approved.  Email notification has been sent to External Lab Manager, Device Lead, Program Manager, and WO Managers.'),$_rs_data_project['project_name'] );

				$_dates = json_decode($last_trans[$_schedule_field_id]['value'],true);
				
				$_scope_of_testing = '';
				
				#include tc count for all brands
				if (isset($_tc_count['all'])) {
					$_scope_of_testing .= "[Total Test Cases - All Brands=".$_tc_count['all']."]<br/><br/>";
				}
				
				//extract issue verification information
				if ($_dates['issue_verification']==1) {
					$_scope_of_testing .= "Issue Verification<br/>";
				}
				//extract e-UAT information
				if ($_dates['eUAT']==1) {
					$_scope_of_testing .= "eUAT<br/>";
				}
				#adding extra line if afte the selected testing scope
				if($_dates['eUAT']==1 || $_dates['issue_verification']==1){
					$_scope_of_testing .= "<br/>";
				}
				//extract inscope test area information
				$test_areas = json_decode( $_dates['inscope_test_areas'], true );
				foreach($_brands_arr AS $_name => $_data_brands) {
					//get the list of test area names for this brand
					$area_names = app_trp_area_names(
						$_trp_scope['content'][$_data_brands['brand_id']][$_dates['trp_version']]['version_data'],
						($_data_brands['brand_id'] == $_dates['primary_brand'] ? 'primary' : 'secondary'),
						array(3, $_schedule_date_fields[$_schedule_field_id]['trp_phase_id'])
					);
					
					//decode the recorded inscope area json format
					$inscope_areas = explode(",",$test_areas[$_data_brands['brand_id']]);
					$inscope_area_names = array();
					foreach($inscope_areas AS $_id) {
						$inscope_area_names[$_id] = $area_names[$_id];
					}
					$_scope_of_testing .= $_data_brands['display_name'];
					$_scope_of_testing .= ': Price Category: <b>TRP.'.$_trp_scope['content'][$_dates['primary_brand']][$_dates['trp_version']]['version_name'];
					
					//scope type 
					if ($_data_brands['brand_id'] != $_dates['primary_brand']) {
						$_scope_of_testing .= " MB";
					}

					if ($_schedule_date_fields[$_schedule_field_id]['trp_phase_id'] == 6) {
						$_scope_of_testing .= " MR-V1";
					}
					elseif($_schedule_date_fields[$_schedule_field_id]['trp_phase_id']==1) {
						$_scope_of_testing .= " VR";
					}
					elseif($_schedule_date_fields[$_schedule_field_id]['trp_phase_id']==3) {
						$_scope_of_testing .= " Full";
					}
					else {
						$_scope_of_testing .= " Regression";
					}
					
					//add tc count info
					if (isset($_tc_count[$_data_brands['brand_id']])) {
						$_scope_of_testing .= " - [Total Test Case=". $_tc_count[$_data_brands['brand_id']] ."]";
					}
					
					$_scope_of_testing .= "</b><br/>".implode(", ",$inscope_area_names)."<br/><br/>";
					
				}
				$_project_window = app_project_window($_dates['start'],$_dates['end']);

				# get WO information a table format
				$_WO_details = '<table border="1" style="border-collapse: collapse;">';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">WO#</th><td>'. $_WO_id.'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Project Name</th><td>'. $_rs_data_project['vendor_name'].' '.$_rs_data_project['project_name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Model Name</th><td>'. $_rs_data_project['model_name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Stage</th><td>'.$_rs_data_project['release_name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Iteration</th><td>'.$_schedule_date_fields[$_schedule_field_id]['name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Start Date</th><td>'.$_dates['start'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">End Date</th><td>'.$_dates['end'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Project Window</th><td>'.$_project_window .'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Tier</th><td>'.$_rs_data_project['tier_name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">TRP Category</th><td>'.($_rs_data_project['certification_reuse']==''?'Standalone':$_rs_data_project['certification_reuse']).'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">SIM Version</th><td>'.$_email_sim_version.'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Device lead</th><td>'.$data_stakeholders[6]['name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Primary Brand</th><td>'.$data_brands_by_id[$_dates['primary_brand']]['display_name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Scope of Testing</th><td>'.$_scope_of_testing.'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Comments</th><td>'. nl2br($last_trans[$_schedule_field_id]['WO_comment']).'</td></tr>';
				$_WO_details .= '</table>';

				$project_url = http_get_link('schedule',array( 'do'=>'edit', 'id'=>http_get_var('id') ));
								
				$_keys = array( 
					'%project_name%',
					'%date%',
					'%WO_details%',
					'%project_url%',
					'%submitter%'
				);
				$_values = array(  
					(string)$_rs_data_project['project_name'],
					(string)$_date,
					(string)$_WO_details,
					(string)$project_url,
					(string)$Session->user['U_FULL_NAME']
				);				
				$from = array(
					'mail' => config_load('mail_from'),
					'name' => config_load('site_application_name'),
				);
				$_lang = config_load('site_language');
				#
				list( $_to, $_from, $_content, $_use_template ) = mail_prepare( $_template, $_keys, $_values, $_to, $_from, $_lang );
				#				

				#Store in database or send immediately
	
				if( config_load('mail_method')==MAIL_METHOD_DB ){
					pc_mail_insert_db( $_from,implode(";",$_to),implode(";",$_cc),implode(";",$_bcc),$_subject,$_content );
				}else{
					$_email_sent = pc_mail_send( $_to,$_cc,$_bcc,$_from,$_subject,$_content,$_use_template,$_attachments);
				}				
			}
		}				
		#Audit
		if( $_success ){
			$_audit = array(
				(string)$_rs_data_project['project_name'],
				(string)$_rs_data_project['model_number'],
				(string)$_rs_data_project['oem_codename'],
				$data_vendor['vendor_name']
			);
			system_set_audit( string_get_word( 'Modified project schedule - WO Approved' ), $_audit );
		}
		#Unset
		unset( $_rs_data_project );
		unset( $last_trans);
		
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$message);
		}else{
			$Session->AssignMessage( $_message);
			
			if ($vars['return_page'] == "wo_manager") {
				html_send_header( http_get_link('schedule',array( 'do'=>'main'))); 
			}
			else {
				html_send_header( http_get_link('schedule',array( 'do'=>'edit', 'id'=>http_get_var('id') ))); 
			}			
			return true;
		}
		return true;
	}
	/**
	 * Cancel Work Order
	 * @return bool
	 */
	private function Cancel_WO(){
		global $DB,$DB_SECURE,$DB_old,$Session;
		global $vars;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('index',array( 'do'=>'main' )) );
			return true;
		}

		try {
			$validateData = array_merge($_POST, $_GET);

			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'WO ID',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid WO ID.',
					'mandatory' => true
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				html_send_header( http_get_link('schedule',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('schedule',array( 'do'=>'main' )) );
			return true;
		}
	
		#trp_scope info carry from Edit form page
		$_trp_scope_plain = html_entity_decode(http_get_var('trp_scope'));
		$_trp_scope = json_decode( stripslashes($_trp_scope_plain) ,true );

		#
		$vars = $_POST;
		$message = '';
		$_success = true;
		$_return = _PAGE_MAIN;
		$_sql_limit = 1;
		$_sql_where = '';
		$_preferences = '';
		$_project_id = http_get_var(_Q_VAR_ID);
		$_schedule_field_id = http_get_var(_Q_VAR_TASK);
		$_current_datetime = date_get_current( true );
		$where_clause = ["query" => "s.stakeholder_id IS NOT NULL", "queryParams" => [], "queryParamsType" => ""];
		$data_stakeholders = app_stakeholders_data($_project_id,$where_clause);

		# Get selected project
		$_sql_where='';
		$_sql_group='';
		$_sql_sort='';
		$_sql_limit=0;
		$_sql_offset=0;
		$_cache_ttl=0;	
		$_fields='p.project_id, p.project_name,p.model_name, p.status, t.tier_name,p.locked,p.certification_reuse,p.brand,p.release_id,r.release_name,v.vendor_name,p.oem_codename,p.model_number';
		$_field_id='project_id';
		$_rs_data_project = app_projects_data($_project_id,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,$_cache_ttl, $_fields, $_field_id);
		$_audit = array(
			(string)$_rs_data_project['project_name'],
			(string)$_rs_data_project['model_number'],
			(string)$_rs_data_project['oem_codename'],
			$data_vendor['vendor_name']
		);


		# Get inscope brand
		$brands = "'".str_replace("::","','",$_rs_data_project['brand'])."'";
		$brands_array = explode(",", $brands);
		$placeholders = implode(",", array_fill(0, count($brands_array), '?'));
		$whereArray = [
			'query' => "brand_name IN($placeholders)", 
			'queryParams' => $brands_array, 
			'queryParamsType' => str_repeat("i", count($brands_array))
		];

		$_brands_arr = app_brands_data($whereArray);
		$data_brands_by_id = app_brands_id_data();
		$data_brands = array();
		foreach ($_brands_arr AS $_brand => $_data) {
			$data_brands[$_data['brand_id']] = $_brand;
		}
		
		#get all existing date items
		$_schedule_date_items = app_schedule_items($_project_id);
		
		#get the last transaction schedule items
		reset($_schedule_date_items);
		$last_trans = current($_schedule_date_items);
		
		#save dates fields again and replace the WO_status and WO_comment for the field that is being requested for WO cancellation
		$last_trans[$_schedule_field_id]['WO_status'] = 0;

		if ($vars['WO_comment-'.$_schedule_field_id] != '') {
			//fix magic quote problem (font tags)
			//if (get_magic_quotes_gpc()) {
				$vars['WO_comment-'.$_schedule_field_id] = stripslashes(trim($vars['WO_comment-'.$_schedule_field_id]));
			//}
			
			if ($last_trans[$_schedule_field_id]['WO_comment'] == '') {
				$last_trans[$_schedule_field_id]['WO_comment'] = "[".$Session->user['U_FULL_NAME'].'-'.$_current_datetime."]\r\n".$vars['WO_comment-'.$_schedule_field_id];
			}
			else {
				$last_trans[$_schedule_field_id]['WO_comment'] .= "\r\n[".$Session->user['U_FULL_NAME'].'-'.$_current_datetime."]\r\n".$vars['WO_comment-'.$_schedule_field_id];
			}
		}
		
		# get date fields
		$_schedule_date_fields = app_schedule_fields('date');
		//Launch or MR?  **if project is in MR stage, we cast V1 TRP scope to be 6 instead of 3 (6=MR-V1 scope)
		if (strpos($_rs_data_project['release_name'],"MR") !==false) {
			$_schedule_date_fields[2]['trp_phase_id']=6;
		}
		
		# remove WO#
		$_WO_id = $last_trans[$_schedule_field_id]['WO_id'];
		
		$last_trans[$_schedule_field_id]['WO_id'] = '';
				
		#add info into database
		if( $_success ){					
			//look for last used transaction id for this project
			$next_transaction_id = app_schedule_transaction_id($_project_id);

			//Prepare for database insert
			foreach($last_trans AS $_id => $_value) {
				if ($_id==$_schedule_field_id) {
					$approved_price = null;
				}
				else {
					$approved_price = $_value['WO_approved_price'];
				}
				if (isset($_schedule_date_fields[$_id])) {
					$_sql_ary[] = array(
						'project_id' 				=> (int)$_project_id,
						'transaction_id' 			=> (int)$next_transaction_id,
						'field_id' 					=> (int)$_id,
						'value' 					=> (string)$_value['value'],
						'date_added' 				=> $_current_datetime,
						'user_id' 					=> (int)$Session->user['U_USER_ID'],
						'WO_status'					=> (int)$_value['WO_status'],
						'WO_comment'				=> (string)$_value['WO_comment'],
						'WO_id'						=> (string)$_value['WO_id'],
						'WO_approved_price'			=> $approved_price,
						'po_id'						=> $_value['po_id']
					);
				}
			}
			
			#
						
			#extract the value of the last transaction - tc_count
			$_last_trans_value = json_decode($last_trans[$_schedule_field_id]['value'],true);
			$_tc_count = json_decode($_last_trans_value['tc_count'],true);

			#Database include
			//$DB->sql_transaction('begin');
			//$DB->sql_multi_insert( 'project_schedule_items',$_sql_ary );
			foreach ($_sql_ary as $ary){
				if (!is_array($ary)){
					return false;
				}
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "project_schedule_items", $ary);

				$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
				);
			}
			//$DB->sql_transaction('commit');

			$_message = sprintf( string_get_word( 'Project %s WO has been cancelled'),$_rs_data_project['project_name'] );
			
			#Send email notification (only when saving new user)
			if( ( config_load('mail_enabled')) )
			{
				#
				require_once('functions.mail.php');
				# Init
				$_args = array(  );
				#
				# Subject and template are different if we are submitting to TS
				# We also add the project as an attachement
				#
				$_date = date('F jS, Y');

				$_subject = string_get_word( 'WO'. ($_WO_id==''?'':': '.$_WO_id.' ').' Cancelled - ' . (string)$_rs_data_project['project_name'] .' - '.$_date);
				$_template	= 'project_WO_cancelled';
				
				#always to external lab manager and WO managers
				# get WO manager emails
				$_WO_managers = array_filter(explode(",",config_load('WO_request_recipients_user_id')));
				$where_clause = $DB_old->sql_in_set_secure('u.user_id', $_WO_managers);
				$whereArray = $DB_old->sql_in_set_secure('u.user_id', $_WO_managers);
				$_WO_managers = app_users_data(null,$whereArray);

				foreach($_WO_managers AS $_id => $_data) {
					$_to_WO_managers[] = $_data['email'];
					$_WO_managers_names[] = $_data['fullname'];
				}
				$_to = $_to_WO_managers;
				
				#lab managers
				$data_lab_reference = app_dl_lab_references_data($data_stakeholders[6]['user_id']);
				$data_lab_preferences = json_decode($data_lab_reference['preferences'],true);
				$data_lab_managers_ids = explode(",",$data_lab_preferences['wo_managers']);
				
				foreach($data_lab_managers_ids AS $id) {
					$_user_data = app_users_data($id);
					$_to[] = $_user_data['email'];
				}
				
				#always cc program manager and device lead
				$_cc = array_map('strtolower',array($data_stakeholders[7]['email'],$data_stakeholders[6]['email']));
				
				#remove to list from the cc list
				$_cc = array_diff($_cc,$_to);

				$_bcc = array();

				#from the submitter
				$user_info = app_users_data($Session->user['U_USER_ID']);
				$_from = array(
					'mail' => config_load('mail_from'),
					'name' => config_load('site_application_name'),
				);	
				
				$_message = sprintf( string_get_word( 'WO for project %s has been cancelled.  Email notification has been sent to External Lab Manager, Device Lead, Program Manager, and WO Manager.'),$_rs_data_project['project_name'] );

				$_dates = json_decode($last_trans[$_schedule_field_id]['value'],true);
				$_scope_of_testing = '';
									
				#include tc count for all brands
				if (isset($_tc_count['all'])) {
					$_scope_of_testing .= "[Total Test Cases - All Brands=".$_tc_count['all']."]<br/><br/>";
				}
				
				//extract issue verification information
				if ($_dates['issue_verification']==1) {
					$_scope_of_testing .='Issue Verification<br/>';
				}
				#extract e-UAT infromation
				if ($_dates['eUAT']==1) {
					$_scope_of_testing .='eUAT<br/>';
				}
				#adding extra line if afte the selected testing scope
				if($_dates['eUAT']==1 || $_dates['issue_verification']==1){
					$_scope_of_testing .= "<br/>";
				}
				//extract inscope test area information
				$test_areas = json_decode( $_dates['inscope_test_areas'], true );
				foreach($_brands_arr AS $_name => $_data_brands) {
					//get the list of test area names for this brand
					$area_names = app_trp_area_names(
						$_trp_scope['content'][$_data_brands['brand_id']][$_dates['trp_version']]['version_data'],
						($_data_brands['brand_id'] == $_dates['primary_brand'] ? 'primary' : 'secondary'),
						array(3, $_schedule_date_fields[$_schedule_field_id]['trp_phase_id'])
					);
					
					//decode the recorded inscope area json format
					$inscope_areas = explode(",",$test_areas[$_data_brands['brand_id']]);
					$inscope_area_names = array();
					foreach($inscope_areas AS $_id) {
						$inscope_area_names[$_id] = $area_names[$_id];
					}
					$_scope_of_testing .= $_data_brands['display_name'];
					$_scope_of_testing .= ': Price Category: <b>TRP.'.$_trp_scope['content'][$_dates['primary_brand']][$_dates['trp_version']]['version_name'];
					
					//scope type 
					if ($_data_brands['brand_id'] != $_dates['primary_brand']) {
						$_scope_of_testing .= " MB";
					}

					if ($_schedule_date_fields[$_schedule_field_id]['trp_phase_id'] == 6) {
						$_scope_of_testing .= " Regression";
					}
					elseif($_schedule_date_fields[$_schedule_field_id]['trp_phase_id']==1) {
						$_scope_of_testing .= " VR";
					}
					elseif($_schedule_date_fields[$_schedule_field_id]['trp_phase_id']==3) {
						$_scope_of_testing .= " Full";
					}
					else {
						$_scope_of_testing .= " Regression";
					}
					
					//add tc count info
					if (isset($_tc_count[$_data_brands['brand_id']])) {
						$_scope_of_testing .= " - [Total Test Case=". $_tc_count[$_data_brands['brand_id']] ."]";
					}
					
					$_scope_of_testing .= "</b><br/>".implode(", ",$inscope_area_names)."<br/><br/>";
					
				}
				$_project_window = app_project_window($_dates['start'],$_dates['end']);
				
				# get WO information a table format
				$_WO_details = '<table border="1" style="border-collapse: collapse;">';
				if ($_WO_id != '') {
					$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">WO#</th><td>'. $_WO_id.'</td></tr>';
				}
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Project Name</th><td>'. $_rs_data_project['vendor_name'].' '.$_rs_data_project['project_name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Model Name</th><td>'. $_rs_data_project['model_name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Stage</th><td>'.$_rs_data_project['release_name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Iteration</th><td>'.$_schedule_date_fields[$_schedule_field_id]['name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Start Date</th><td>'.$_dates['start'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">End Date</th><td>'.$_dates['end'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Project Window</th><td>'.$_project_window .'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Tier</th><td>'.$_rs_data_project['tier_name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">TRP Category</th><td>'.($_rs_data_project['certification_reuse']==''?'Standalone':$_rs_data_project['certification_reuse']).'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Device lead</th><td>'.$data_stakeholders[6]['name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Primary Brand</th><td>'.$data_brands_by_id[$_dates['primary_brand']]['display_name'].'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Scope of Testing</th><td>'.$_scope_of_testing.'</td></tr>';
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Comments</th><td>'. nl2br($last_trans[$_schedule_field_id]['WO_comment']).'</td></tr>';
				$_WO_details .= '</table>';

				$project_url = http_get_link('schedule',array( 'do'=>'edit', 'id'=>http_get_var('id') ));
								
				$_keys = array( 
					'%project_name%',
					'%date%',
					'%WO_details%',
					'%project_url%',
					'%submitter%'
				);
				$_values = array(  
					(string)$_rs_data_project['project_name'],
					(string)$_date,
					(string)$_WO_details,
					(string)$project_url,
					(string)$Session->user['U_FULL_NAME']
				);				
		
				$_lang = config_load('site_language');
				#
				list( $_to, $_from, $_content, $_use_template ) = mail_prepare( $_template, $_keys, $_values, $_to, $_from, $_lang );
				#				
				
				#Store in database or send immediately

				if( config_load('mail_method')==MAIL_METHOD_DB ){
					pc_mail_insert_db( $_from,implode(";",(array)$_to),implode(";",(array)$_cc),implode(";",(array)$_bcc),$_subject,$_content );
				}else{
					$_email_sent = pc_mail_send( $_to,$_cc,$_bcc,$_from,$_subject,$_content,$_use_template,$_attachments);
				}				
			}
		}				
		#Audit
		if( $_success ){
			$_audit = array(
				(string)$_rs_data_project['project_name'],
				(string)$_rs_data_project['model_number'],
				(string)$_rs_data_project['oem_codename'],
				$data_vendor['vendor_name']
			);
			system_set_audit( string_get_word( 'Modified project schedule - WO cancelled' ), $_audit );
		}
		#Unset
		unset( $_rs_data_project );
		unset( $last_trans);
		
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$message);
		}else{
			$Session->AssignMessage( $_message);
			html_send_header( http_get_link('schedule',array( 'do'=>'edit', 'id'=>http_get_var('id') ))); 
			
			return true;
		}
		return true;
	}
	/**
	 * Show the Custom WO form
	 * @return bool
	 */
	private function Edit_custom_WO(){
		global $Session,$DB,$DB_SECURE,$hiddens,$pagination,$message,$preferences;
		global $data_projects,$data_lab_leads,$data_WO,$data_WO_history,$_email_recipients,$data_po_id;
				
		//we don't need to validate ID if this is new WO form
		if ($_GET['do'] != 'add_custom_WO') {

			try {
				$validateData = array_merge($_POST, $_GET);

				$validationRules = [
					[
						'id' => 'id',
						'fieldName' => 'WO ID',
						'rules' => ['numeric'],
						'errorMessage' => 'Invalid WO ID.',
						'mandatory' => true
					]
				];
			
				$validator = new Validator();
				$isValid = $validator->validate($validateData, $validationRules);
			
				if (!$isValid) {
					$messageHtml = $validator->getErrorHtml();
					$Session->AssignMessage($messageHtml);
					html_send_header( http_get_link('schedule',array( 'do'=>'main' )) );
					return true;
				}
			} catch (Exception $e) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage("Internal Server Error");
				html_send_header( http_get_link('schedule',array( 'do'=>'main' )) );
				return true;
			}
		}

			
		$_item_id = http_get_var(_Q_VAR_ID);
		$_action = ($this->action =='edit_custom_WO'?'update_custom_WO':'save_custom_WO');
		
		# get existing WO_information
		if ($this->action == 'edit_custom_WO') {
			$_sql_where = 'item_id='.$_item_id;
			$data_WO = app_wo_data( null,$_sql_where);
			$data_WO = $data_WO[$_item_id];
			$data_WO['lab_acronym'] = explode('-',$data_WO['WO_id']);
			$data_WO['lab_acronym'] = $data_WO['lab_acronym'][0];
			$data_WO['lab_id'] = app_labs_by_acronym_data($data_WO['lab_acronym']);
			
			$_sql_where = 'WO_id="'.$data_WO['WO_id'].'"';
			$data_WO_history = app_schedule_items($data_WO['project_id'],"WO_id='".$data_WO['WO_id']."'");
		}		
		
		# extract previous email recipients
		#get email recipient field id
		$_schedule_email_recipient_field = array_shift(app_schedule_fields('email_recipients'));
		$latest_transaction = current((array)$data_WO_history);
		
		if (isset($latest_transaction[$_schedule_email_recipient_field['field_id']])) {
			$_email_recipients = json_decode($latest_transaction[$_schedule_email_recipient_field['field_id']]['value'],true);	
		}
		else {
			$_email_recipients['to_other'] = '';
			$_email_recipients['cc_other'] = '';
			$_email_recipients['bcc_other'] = '';
		}
		
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'schedule',
			_Q_VAR_ACTION		=> $_action,
			_Q_VAR_ID			=> $_item_id,
			'WO_id'				=> $data_WO['WO_id'],
			'transaction_id'	=> $data_WO['transaction_id']
		);	
		
		# get labs data
		$data_labs = app_labs_data(null);
		
		# get data_lab_lead
		$data_lab_leads = app_dl_lab_references_data(null);
		
		# get PO# data
		$data_po_id = app_po_data(null);

		# get all projects data
		# Get selected project
		$_sql_where='';
		$_sql_group='';
		$_sql_sort='v.vendor_name,p.project_name,r.release_name';
		$_sql_limit=0;
		$_sql_offset=0;
		$_cache_ttl=0;
		$_fields='p.project_id, p.project_name,r.release_id,r.release_name,v.vendor_name';
		$_field_id='project_id';
		//$data_projects = app_projects_data(null,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,$_cache_ttl, $_fields, $_field_id);
		
		$_sql = "
				SELECT 
						p.project_id,
						v.vendor_name, 
						p.project_name,
						mr.release_name
				FROM projects AS p
				LEFT JOIN info_vendors AS v ON v.vendor_id = p.vendor_id
				LEFT JOIN info_maintenance_releases AS mr ON mr.release_id = p.release_id
				WHERE p.draft = ? 
				AND p.status <> ? 
				AND p.date_modified >= DATE_SUB(NOW(), INTERVAL ? YEAR)
				ORDER BY v.vendor_name, p.project_name, mr.custom_order";

		$sqlParams = [
			0,
			'CANCELLED',
			2
		];
		$sqlParamsType = "isi";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$data_projects = array();
		foreach ($rows as $_row) {
			$data_projects[$_row['project_id']] = $_row;
		}
		
		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'wo.custom' );
		system_garbage_collection();
		return true;		
	}
	
	/**
	 * Show the Save custom WO
	 * @return bool
	 */
	private function Save_custom_WO(){
		global $DB,$DB_SECURE,$DB_old,$Session;
		global $vars;
		global $data_trp_ver,$data_device_category,$data_tiers,$data_brands_id;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('index',array( 'do'=>'main' )) );
			return true;
		}

		try {
			$validateData = array_merge($_POST);

			$validationRules = [
				[
					'id' => 'project',
					'fieldName' => 'Related Project',
					'rules' => ['/^-?\d+(\.\d+)?$/'],
					'errorMessage' => 'Invalid selection. Please select a option from the dropdown menu.',
					'mandatory' => true
				],
				[
					'id' => 'custom_project_name',
					'fieldName' => 'Project Name',
					'rules' => [],
					'errorMessage' => '',
					'mandatory' => false
				],
				[
					'id' => 'date-start',
					'fieldName' => 'Start Date',
					'rules' => ['/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/'],
					'errorMessage' => 'Invalid date. Must be of format YYYY-MM-DD',
					'mandatory' => true
				],
				[
					'id' => 'date-end',
					'fieldName' => 'End Date',
					'rules' => ['/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/'],
					'errorMessage' => 'Invalid date. Must be of format YYYY-MM-DD',
					'mandatory' => true
				],
				[
					'id' => 'price',
					'fieldName' => 'Price',
					'rules' => ['/^[\d,\.]+$/'],
					'errorMessage' => 'Invalid price. Only numeric values allowed.',
					'mandatory' => true
				],
				[
					'id' => 'po_id',
					'fieldName' => 'Purchase Order#',
					'rules' => ['/^\d+$/'],
					'errorMessage' => 'Invalid Purchase Order ID. Only numeric values allowed',
					'mandatory' => false
				],
				[
					'id' => 'details',
					'fieldName' => 'WO Details',
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
					'mandatory' => true
				],
				[
					'id' => 'comments',
					'fieldName' => 'WO Comments',
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
					'mandatory' => false
				],
				[
					'id' => 'to_other',
					'fieldName' => 'To Others address',
					'rules' => ['/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}(,\s*[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})*$/'],
					'errorMessage' => 'Invalid format: Ensure emails are correctly formatted and separated by commas (e.g., user@example.com, another@domain.com).',
					'mandatory' => false
				],
				[
					'id' => 'cc_other',
					'fieldName' => 'Cc Others address',
					'rules' => ['/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}(,\s*[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})*$/'],
					'errorMessage' => 'Invalid format: Ensure emails are correctly formatted and separated by commas (e.g., user@example.com, another@domain.com).',
					'mandatory' => false
				],
				[
					'id' => 'bcc_other',
					'fieldName' => 'Bcc Others address',
					'rules' => ['/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}(,\s*[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})*$/'],
					'errorMessage' => 'Invalid format: Ensure emails are correctly formatted and separated by commas (e.g., user@example.com, another@domain.com).',
					'mandatory' => false
				],
				[
					'id' => 'lab_lead',
					'fieldName' => 'External Lab Leads',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select from one of the available options.',
					'mandatory' => true
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				html_send_header( http_get_link('schedule',array( 'do'=>'add_custom_WO' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('schedule',array( 'do'=>'add_custom_WO' )) );
			return true;
		}
		
		#
		$vars = $_POST;
		$message = '';
		$_success = true;
		$_return = _PAGE_MAIN;
		$_preferences = '';
		$_current_datetime = date_get_current( true );

		#project info
		if ($vars['project']>0) {
			# Get selected project
			$_sql_where='';
			$_sql_group='';
			$_sql_sort='';
			$_sql_limit=0;
			$_sql_offset=0;
			$_cache_ttl=0;
			$_fields='p.project_id, p.project_name, p.status, t.tier_name,t.tier_id,p.locked,p.certification_reuse,p.brand,p.release_id,r.release_name,v.vendor_name';
			$_field_id='project_id';
			$_rs_data_project = app_projects_data($vars['project'],$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,$_cache_ttl, $_fields, $_field_id);
		}
		
		#look for lab information
		$lab_info = app_dl_lab_references_data($vars['lab_lead']);
		
		#Look for the next Custom WO#
		$_new_WO_id = app_next_custom_WO_id_data($lab_info['acronym'],$vars['project']);

		#get custom_wo field id from db
		$data_custom_wo_field = current(app_schedule_fields('custom_wo'));
		
		#json encode values
		$_value = array(
			'start'		=> $vars['date-start'],
			'end'		=> $vars['date-end'],
			'lab_lead' 	=> $vars['lab_lead'],
			'details'	=> $vars['details']
		);		
		$_value = json_encode($_value);
				
		if (trim($vars['comments']) != '') {
			$comments = "[".$Session->user['U_FULL_NAME'].'-'.$_current_datetime."]\r\n".$vars['comments'];
		}
		
		#prepare data for db
		$_sql_ary = array(
			'project_id'			=> (int)$vars['project'],
			'transaction_id'		=> 1,
			'field_id' 				=> (int)$data_custom_wo_field['field_id'],
			'value'					=> (string)$_value,
			'date_added'			=> date_get_current( true ),
			'user_id'				=> (int)$Session->user['U_USER_ID'],
			'WO_status'				=> 2,
			'WO_comment'			=> (string)$comments,
			'WO_id'					=> (string)$_new_WO_id,
			'WO_approved_price'		=> (int)$vars['price'],
			'po_id'					=> (int)$vars['po_id'],
			'custom_project_name'	=> (string)$vars['custom_project_name'],
		);

		#Run SQL query
		$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "project_schedule_items", $_sql_ary);

		$DB_SECURE->query(
			$build_insert_result['query'],
			$build_insert_result['queryParams'],
			$build_insert_result['queryParamsType']
		);

		unset($_sql_ary);
				
		$_message = sprintf( string_get_word( 'New custom WO has been added'));
		
		// store selected email recipients
		#get email recipient field id
		$_schedule_email_reicpient_field = array_shift(app_schedule_fields('email_recipients'));
		
		$email_recipients = array();
		$email_recipients['to_other'] = http_get_var('to_other');
		$email_recipients['cc_other'] = http_get_var('cc_other');
		$email_recipients['bcc_other'] = http_get_var('bcc_other');
		$email_recipients = json_encode($email_recipients);
		
		// store email fields
		$_sql_ary[] = array(
			'project_id' 				=> (int)$vars['project'],
			'transaction_id' 			=> 1,
			'field_id' 					=> (int)$_schedule_email_reicpient_field['field_id'],
			'value' 					=> (string)$email_recipients,
			'date_added' 				=> date_get_current( true ),
			'user_id' 					=> (int)$Session->user['U_USER_ID'],
			'WO_status'					=> 0,
			'WO_comment'				=> '',
			'WO_id'						=> (string)$_new_WO_id,
			'WO_approved_price'			=> null,
			'po_id'						=> null,
		);
		
		#Database include
		//$DB->sql_transaction('begin');
		//$DB->sql_multi_insert( 'project_schedule_items',$_sql_ary );
		foreach ($_sql_ary as $ary){
			if (!is_array($ary)){
				return false;
			}
			$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "project_schedule_items", $ary);

			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);
		}
		//$DB->sql_transaction('commit');
			
		#Send email notification 
		#email to Lab Lead, cc WO Manager (submitter), if project is selected, CC Program manager.
		if( ( config_load('mail_enabled')) )
		{
			#
			require_once('functions.mail.php');
			# Init
			$_args = array(  );
			#
			$_date = date('F jS, Y');

			$_subject = string_get_word( 'WO#: '. $_new_WO_id.' has been approved - '.$_date);
			$_template	= 'project_WO_custom_approved';
			
			# get lab_lead email
			$_lab_lead = app_users_data($vars['lab_lead']);
			$_to[] = $_lab_lead['email'];
			#look for to_others emails
			if (trim($vars['to_other']) != '') {
				$_to_other = explode(";",$vars['to_other']);
				$_to = array_merge($_to,(array)$_to_other);
			}
			
			# get device lead, WO manager and program manager emails
			$_WO_manager = app_users_data((int)$Session->user['U_USER_ID']);
			$_cc[] = $_WO_manager['email'];
			if ($vars['project']>0) {
				$where_clause = ["query" => "s.stakeholder_id IS NOT NULL", "queryParams" => [], "queryParamsType" => ""];
				$_project_stakeholders = app_stakeholders_data($vars['project'],$where_clause);
				
				$_program_manager = app_users_data($_project_stakeholders[7]['user_id']);
				$_cc[] = $_program_manager['email'];
				
				if ($project_stakeholders[6]['user_id'] != $vars['lab_lead']) {
					$_device_lead = app_users_data($_project_stakeholders[6]['user_id']);
					$_cc[] = $_device_lead['email'];
				}				
			}
			#look for cc_others emails
			if (trim($vars['cc_other']) != '') {
				$_cc_other = explode(";",$vars['cc_other']);
				$_cc = array_merge((array)$_cc,(array)$_cc_other);
			}
			
			$_bcc = array();
			#look for bcc_others emails
			if (trim($vars['bcc_other']) != '') {
				$_bcc_other = explode(";",$vars['bcc_other']);
				$_bcc = array_merge((array)$_bcc,(array)$_bcc_other);
			}
						
			$_to = array_unique(array_map('strtolower',(array)$_to));
			$_cc = array_unique(array_map('strtolower',(array)$_cc));
			$_bcc = array_unique(array_map('strtolower',(array)$_bcc));			

			#remove duplicate $_to > $_cc > $_bcc
			$_cc = array_diff((array)$_cc,(array)$_to);
			$_bcc = array_diff((array)$_bcc,(array)$_to);
			$_bcc = array_diff((array)$_bcc, (array)$_cc);

			#from the submitter
			$user_info = app_users_data($Session->user['U_USER_ID']);
			$_from = array(
				'mail' => $user_info['email'],
				'name' => config_load('site_application_name'),
			);	
			$_fields='p.project_id, p.project_name, p.status, t.tier_name,t.tier_id,p.locked,p.certification_reuse,p.brand,p.release_id,r.release_name,v.vendor_name';
			$_message = sprintf( string_get_word( 'WO %s has been approved.  Email notification has been sent to Lab Lead.'),$_new_WO_id );
			
			# calculate project window days
			$_project_window = app_project_window($vars['date-start'],$vars['date-end']);
			if ((int)$vars['project']==-1) {
				$_project_name = $vars['custom_project_name'];
			}
			elseif ((int)$vars['project']==-2) {
				$_project_name = string_get_word("Project Coordination");
			}
			elseif ((int)$vars['project']==-3) {
				$_project_name = string_get_word("Device Post Launch Support");
			}
			elseif ((int)$vars['project']==-4) {
				$_project_name = string_get_word("Device Realization Support");
			}
			elseif ((int)$vars['project']==-5) {
				$_project_name = string_get_word("On-Site Testing");
			}
			else {
				$_project_name = ($vars['project']>0? $_rs_data_project['vendor_name'].' '.$_rs_data_project['project_name'].' - '.($_rs_data_project['release_name']==''?'LAUNCH':$_rs_data_project['release_name']):'N/A');
			}
			# get WO information a table format
			$_WO_details = '<table border="1" style="border-collapse: collapse;">';
			if ($_WO_id != '') {
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">WO#</th><td>'. $_new_WO_id.'</td>';
			}
			$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Project Name</th><td>'. $_project_name .'</td>';
			$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Start Date</th><td>'.$vars['date-start'].'</td>';
			$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">End Date</th><td>'.$vars['date-end'].'</td>';
			$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">WO Window</th><td>'.$_project_window .'</td>';
			$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Lab lead</th><td>'.$_lab_lead['firstname'].' '.$_lab_lead['lastname'].'</td>';
			$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Details</th><td>'. nl2br($vars['details']).'</td>';
			$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Comments</th><td>'. nl2br($vars['comments']).'</td>';
			$_WO_details .= '</table>';

			if ($vars['project']>0) {
				$project_url = "Project URL: ".(http_get_link('schedule',array( 'do'=>'edit', 'id'=>$vars['project'] ))).'<br/><br/>';
			}
			else {
				$project_url = '';
			}
							
			$_keys = array( 
				'%WO_id%',
				'%date%',
				'%WO_details%',
				'%project_url%',
				'%submitter%'
			);
			$_values = array(  
				(string)$_new_WO_id,
				(string)$_date,
				(string)$_WO_details,
				(string)$project_url,
				(string)$Session->user['U_FULL_NAME']
			);				
	
			$_lang = config_load('site_language');
			#
			list( $_to, $_from, $_content, $_use_template ) = mail_prepare( $_template, $_keys, $_values, $_to, $_from, $_lang );
			#				
			
			#Store in database or send immediately

			if( config_load('mail_method')==MAIL_METHOD_DB ){
				pc_mail_insert_db( $_from,implode(";",(array)$_to),implode(";",(array)$_cc),implode(";",(array)$_bcc),$_subject,$_content );
			}else{
				$_email_sent = pc_mail_send( $_to,$_cc,$_bcc,$_from,$_subject,$_content,$_use_template,$_attachments);
			}				
		}
		
		#Audit
		if( $_success ){
			$_audit = array(
				$vars['details'],
				$vars['price'],
				$_new_WO_id,
				$_project_name
			);
			system_set_audit( string_get_word( 'New custom WO has been added' ), $_audit );
		}
		
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$message);
		}else{
			$Session->AssignMessage( $_message);
			html_send_header( http_get_link('schedule',array( 'do'=>'main' ))); 
			
			return true;
		}
		return true;
	}
	/**
	 * Show the Update custom WO
	 * @return bool
	 */
	private function Update_custom_WO(){
		global $DB,$DB_SECURE,$DB_old,$Session;
		global $vars;
		global $data_trp_ver,$data_device_category,$data_tiers,$data_brands_id;

		try {
			$validateData = array_merge($_POST);

			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => 'WO ID',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid WO ID.',
					'mandatory' => true
				],
				[
					'id' => 'WO_id',
					'fieldName' => 'WO #',
					'rules' => ['/^[A-Za-z0-9-]+$/'],
					'errorMessage' => 'Invalid WO #.',
					'mandatory' => true
				],
				[
					'id' => 'project',
					'fieldName' => 'Related Project',
					'rules' => ['/^-?\d+(\.\d+)?$/'],
					'errorMessage' => 'Invalid selection. Please select a option from the dropdown menu.',
					'mandatory' => true
				],
				[
					'id' => 'custom_project_name',
					'fieldName' => 'Project Name',
					'rules' => [],
					'errorMessage' => '',
					'mandatory' => false
				],
				[
					'id' => 'date-start',
					'fieldName' => 'Start Date',
					'rules' => ['/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/'],
					'errorMessage' => 'Invalid date. Must be of format YYYY-MM-DD',
					'mandatory' => true
				],
				[
					'id' => 'date-end',
					'fieldName' => 'End Date',
					'rules' => ['/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/'],
					'errorMessage' => 'Invalid date. Must be of format YYYY-MM-DD',
					'mandatory' => true
				],
				[
					'id' => 'price',
					'fieldName' => 'Price',
					'rules' => ['/^[\d,\.]+$/'],
					'errorMessage' => 'Invalid price. Only numeric values allowed.',
					'mandatory' => true
				],
				[
					'id' => 'po_id',
					'fieldName' => 'Purchase Order#',
					'rules' => ['/^\d+$/'],
					'errorMessage' => 'Invalid Purchase Order ID. Only numeric values allowed',
					'mandatory' => false
				],
				[
					'id' => 'details',
					'fieldName' => 'WO Details',
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
					'mandatory' => true
				],
				[
					'id' => 'comments',
					'fieldName' => 'WO Comments',
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
					'mandatory' => false
				],
				[
					'id' => 'to_other',
					'fieldName' => 'To Others address',
					'rules' => ['/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}(,\s*[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})*$/'],
					'errorMessage' => 'Invalid format: Ensure emails are correctly formatted and separated by commas (e.g., user@example.com, another@domain.com).',
					'mandatory' => false
				],
				[
					'id' => 'cc_other',
					'fieldName' => 'Cc Others address',
					'rules' => ['/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}(,\s*[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})*$/'],
					'errorMessage' => 'Invalid format: Ensure emails are correctly formatted and separated by commas (e.g., user@example.com, another@domain.com).',
					'mandatory' => false
				],
				[
					'id' => 'bcc_other',
					'fieldName' => 'Bcc Others address',
					'rules' => ['/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}(,\s*[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})*$/'],
					'errorMessage' => 'Invalid format: Ensure emails are correctly formatted and separated by commas (e.g., user@example.com, another@domain.com).',
					'mandatory' => false
				],
				[
					'id' => 'lab_lead',
					'fieldName' => 'External Lab Leads',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select from one of the available options.',
					'mandatory' => true
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				html_send_header( http_get_link('schedule',array( 'do'=>'edit_custom_WO', 'id' => $validateData['id'] )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('schedule',array( 'do'=>'edit_custom_WO', 'id' => $validateData['id'] )) );
			return true;
		}
		
		#
		$vars = $_POST;
		$message = '';
		$_success = true;
		$_return = _PAGE_MAIN;
		$_preferences = '';
		$_current_datetime = date_get_current( true );
		
		#project info
		if ($vars['project']>0) {
			# Get selected project
			$_sql_where='';
			$_sql_group='';
			$_sql_sort='';
			$_sql_limit=0;
			$_sql_offset=0;
			$_cache_ttl=0;
			$_fields='p.project_id, p.project_name, p.status, t.tier_name,t.tier_id,p.locked,p.certification_reuse,p.brand,p.release_id,r.release_name,v.vendor_name';
			$_field_id='project_id';
			$_rs_data_project = app_projects_data($vars['project'],$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,$_cache_ttl, $_fields, $_field_id);
		}

		#look for lab information
		$lab_info = app_dl_lab_references_data($vars['lab_lead']);
		
		#Custom WO#
		$_WO_id = $vars['WO_id'];
		
		#get custom_wo field id from db
		$data_custom_wo_field = current(app_schedule_fields('custom_wo'));
		
		#json encode values
		$_value = array(
			'start'		=> $vars['date-start'],
			'end'		=> $vars['date-end'],
			'lab_lead' 	=> $vars['lab_lead'],
			'details'	=> $vars['details']
		);		
		$_value = json_encode($_value);
		
		#comments
		$comments = $vars['prev_comments'];
		if (trim($vars['comments']) != '') {
			$comments .= "\r\n[".$Session->user['U_FULL_NAME'].'-'.$_current_datetime."]\r\n".$vars['comments'];
		}
		
		if ($this->action=='cancel_custom_WO') {
			$_WO_status = 0;
			$_action = 'cancelled';
		}
		else {
			$_WO_status = 2;
			$_action = 'modified';
		}
		#prepare data for db
		$_sql_ary = array(
			'project_id'			=> (int)$vars['project'],
			'transaction_id'		=> (int)((int)$vars['transaction_id']+1),
			'field_id' 				=> (int)$data_custom_wo_field['field_id'],
			'value'					=> (string)$_value,
			'date_added'			=> date_get_current( true ),
			'user_id'				=> (int)$Session->user['U_USER_ID'],
			'WO_status'				=> (int)$_WO_status,
			'WO_comment'			=> (string)$comments,
			'WO_id'					=> (string)$_WO_id,
			'WO_approved_price'		=> (int)$vars['price'],
			'po_id'					=> (int)$vars['po_id'],
			'custom_project_name'	=> (string)$vars['custom_project_name'],
		);

		
		# for custom wo, we update the old row instead of adding new 
		#Run SQL query
		$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "project_schedule_items", $_sql_ary);

		$build_update_result['query'] .= " WHERE item_id = ?";
		$build_update_result['queryParams'][] = (int)$vars['id'];
		$build_update_result['queryParamsType'] .= "i";

		$DB_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				'iiissiissiisi'
		);

		unset($_sql_ary);
				
		$_message = sprintf( string_get_word( 'WO for '.($_WO_id==''?$_rs_data_project['project_name']:$_WO_id).' has been '.$_action));
		
		// store selected email recipients
		#get email recipient field id
		$_schedule_email_reicpient_field = array_shift(app_schedule_fields('email_recipients'));
		
		$email_recipients = array();
		$email_recipients['to_other'] = http_get_var('to_other');
		$email_recipients['cc_other'] = http_get_var('cc_other');
		$email_recipients['bcc_other'] = http_get_var('bcc_other');
		$email_recipients = json_encode($email_recipients);
		
		//save email reipients fields
		$_sql_ary[] = array(
			'project_id' 				=> (int)$vars['project'],
			'transaction_id' 			=> (int)((int)$vars['transaction_id']+1),
			'field_id' 					=> (int)$_schedule_email_reicpient_field['field_id'],
			'value' 					=> (string)$email_recipients,
			'date_added' 				=> date_get_current( true ),
			'user_id' 					=> (int)$Session->user['U_USER_ID'],
			'WO_status'					=> 0,
			'WO_comment'				=> '',
			'WO_id'						=> (string)$_WO_id,
			'WO_approved_price'			=> null,
			'po_id'						=> null,
		);
		
		#Database include
		//$DB->sql_transaction('begin');
		//$DB->sql_multi_insert( 'project_schedule_items',$_sql_ary );
		foreach ($_sql_ary as $ary){
			if (!is_array($ary)){
				return false;
			}

			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "project_schedule_items", $ary);

			$build_update_result['query'] .= " WHERE WO_id = ? AND field_id = ?";
			$build_update_result['queryParams'][] = $_WO_id;
			$build_update_result['queryParams'][] = (int)$_schedule_email_reicpient_field['field_id'];
			$build_update_result['queryParamsType'] .= "si";

			$DB_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);
		}
		//$DB->sql_transaction('commit');
		
		
		#Send email notification 
		#email to Lab Lead, cc WO Manager (submitter), if project is selected, CC Program manager.
		if( ( config_load('mail_enabled')) )
		{
			#
			require_once('functions.mail.php');
			# Init
			$_args = array(  );
			#
			$_date = date('F jS, Y');

			$_subject = string_get_word( 'WO for '.($_WO_id==''?$_rs_data_project['project_name']:$_WO_id).' has been '.$_action.' - '.$_date);
			$_template	= 'project_WO_custom_modified';
			
			# get lab_lead email
			$_lab_lead = app_users_data($vars['lab_lead']);
			$_to[] = $_lab_lead['email'];
			
			#look for to_others emails
			if (trim($vars['to_other']) != '') {
				$_to_other = explode(";",$vars['to_other']);
				$_to = array_merge((array)$_to,(array)$_to_other);
			}
			
			# get device lead, WO manager and program manager emails
			$_WO_manager = app_users_data((int)$Session->user['U_USER_ID']);
			$_cc[] = $_WO_manager['email'];
			if ($vars['project']>0) {
				$where_clause = ["query" => "s.stakeholder_id IS NOT NULL", "queryParams" => [], "queryParamsType" => ""];
				$_project_stakeholders = app_stakeholders_data($vars['project'],$where_clause);
				
				$_program_manager = app_users_data($_project_stakeholders[7]['user_id']);
				$_cc[] = $_program_manager['email'];
				
				if ($project_stakeholders[6]['user_id'] != $vars['lab_lead']) {
					$_device_lead = app_users_data($_project_stakeholders[6]['user_id']);
					$_cc[] = $_device_lead['email'];
				}				
			}
			
			#look for cc_others emails
			if (trim($vars['cc_other']) != '') {
				$_cc_other = explode(";",$vars['cc_other']);
				$_cc = array_merge((array)$_cc,(array)$_cc_other);
			}
			
			$_bcc = array();
			#look for bcc_others emails
			if (trim($vars['bcc_other']) != '') {
				$_bcc_other = explode(";",$vars['bcc_other']);
				$_bcc = array_merge((array)$_bcc,(array)$_bcc_other);
			}
						
			$_to = array_unique(array_map('strtolower',(array)$_to));
			$_cc = array_unique(array_map('strtolower',(array)$_cc));
			$_bcc = array_unique(array_map('strtolower',(array)$_bcc));		

			#remove to list from the cc list
			$_cc = array_diff($_cc,$_to);
			$_bcc = array_diff($_bcc,$_to);
			$_bcc = array_diff($_bcc,$_cc);

			#from the submitter
			$user_info = app_users_data($Session->user['U_USER_ID']);
			$_from = array(
				'mail' => $user_info['email'],
				'name' => config_load('site_application_name'),
			);	
			$_fields='p.project_id, p.project_name, p.status, t.tier_name,t.tier_id,p.locked,p.certification_reuse,p.brand,p.release_id,r.release_name,v.vendor_name';
			$_message = sprintf( string_get_word( 'WO %s has been '.$_action.'.  Email notification has been sent to Lab Lead.'),$_WO_id );
			
			# calculate project window days
			$_project_window = app_project_window($vars['date-start'],$vars['date-end']);
			if ((int)$vars['project']==-1) {
				$_project_name = $vars['custom_project_name'];
			}
			elseif ((int)$vars['project']==-2) {
				$_project_name = string_get_word("Project Coordination");
			}
			elseif ((int)$vars['project']==-3) {
				$_project_name = string_get_word("Device Post Launch Support");
			}
			elseif ((int)$vars['project']==-4) {
				$_project_name = string_get_word("Device Realization Support");
			}
			elseif ((int)$vars['project']==-5) {
				$_project_name = string_get_word("On-Site Testing");
			}
			else {
				$_project_name = ($vars['project']>0? $_rs_data_project['vendor_name'].' '.$_rs_data_project['project_name'].' - '.($_rs_data_project['release_name']==''?'LAUNCH':$_rs_data_project['release_name']):'N/A');
			}
			
			# get WO information a table format
			$_WO_details = '<table border="1" style="border-collapse: collapse;">';
			if ($_WO_id != '') {
				$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">WO#</th><td>'. $_WO_id.'</td>';
			}
			$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Project Name</th><td>'. $_project_name .'</td>';
			$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Start Date</th><td>'.$vars['date-start'].'</td>';
			$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">End Date</th><td>'.$vars['date-end'].'</td>';
			$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">WO Window</th><td>'.$_project_window .'</td>';
			$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Lab lead</th><td>'.$_lab_lead['firstname'].' '.$_lab_lead['lastname'].'</td>';
			$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Details</th><td>'. nl2br($vars['details']).'</td>';
			$_WO_details .= '<tr><th style="text-align: right;padding-right: 5px;">Comments</th><td>'. nl2br($comments).'</td>';
			$_WO_details .= '</table>';

			if ($vars['project']>0) {
				$project_url = "Project URL: ".(http_get_link('schedule',array( 'do'=>'edit', 'id'=>$vars['project'] ))).'<br/><br/>';
			}
			else {
				$project_url = '';
			}
							
			$_keys = array( 
				'%WO_id%',
				'%date%',
				'%WO_details%',
				'%project_url%',
				'%submitter%',
				'%action%'
			);
			$_values = array(  
				(string)$_WO_id,
				(string)$_date,
				(string)$_WO_details,
				(string)$project_url,
				(string)$Session->user['U_FULL_NAME'],
				(string)$_action
			);				
	
			$_lang = config_load('site_language');
			#
			list( $_to, $_from, $_content, $_use_template ) = mail_prepare( $_template, $_keys, $_values, $_to, $_from, $_lang );
			#				
			
			#Store in database or send immediately

			if( config_load('mail_method')==MAIL_METHOD_DB ){
				pc_mail_insert_db( $_from,implode(";",(array)$_to),implode(";",(array)$_cc),implode(";",(array)$_bcc),$_subject,$_content );
			}else{
				$_email_sent = pc_mail_send( $_to,$_cc,$_bcc,$_from,$_subject,$_content,$_use_template,$_attachments);
			}				
		}
		
		#Audit
		if( $_success ){
			$_audit = array(
				$vars['details'],
				$vars['price'],
				$_WO_id,
				$_project_name,
				$_action
			);
			system_set_audit( string_get_word( 'WO has been '.$_action ), $_audit );
		}
		
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$message);
		}else{
			$Session->AssignMessage( $_message);
			html_send_header( http_get_link('schedule',array( 'do'=>'main' ))); 
			
			return true;
		}
		return true;
	}
	/**
	 * Generate WO Report with all raw data.
	 * @return csv file
	 */
	private function Generate_WO_Report(){
		global $Session,$DB,$DB_SECURE,$hiddens,$preferences;

		set_time_limit(0);
		ignore_user_abort(true);
		#disable output buffering so each flush() reaches nginx immediately
		while (ob_get_level()) { ob_end_clean(); }

		#get static info
		$data_platforms = app_platforms_data(null);
		
		$data_tiers = app_tiers_data(null);
		$trp_source = config_load('external_url_trp_scope');
		
		$data_trp_ver = app_trp_ver_data($trp_source);

		$data_SIM_ver = app_sim_version_data(null);
		$data_labs = app_labs_data(null);
		
		$data_labs_acronym = array();
		$data_brands = app_brands_id_data();
		$data_brands_arr = app_brands_data();
		foreach($data_labs AS $_lab_id => $_lab_data) {
			$data_lab_acronym[$_lab_data['acronym']] = $_lab_data;
		}	
		#get all available TRP versions
		$trp_source = config_load('external_url_trp_scope');
		$data_trp_ver = app_trp_ver_data($trp_source);
		$data_trp_scope = app_trp_scope_data($trp_source);	

		#get all test areas
		
		/*
		#use the latest version of trp
		$test_areas = $data_trp_scope[1]['Standalone'][1][key($data_trp_ver)];
		$test_areas = $test_areas['version_data'][3]['primary'];
		*/
		
		#use all test areas from all TRP versions
		$test_areas = array();
		foreach($data_trp_scope[1]['Standalone'][1] AS $_ver_id => $_ver_data) {
			$_scope = $_ver_data['version_data'][3]['primary'];
			
			foreach($_scope AS $_key => $_trp_name) {
				if (!in_array($_trp_name,$test_areas)) {
					$test_areas[$_key] = $_trp_name;
				}
			}
		}
		foreach($data_trp_scope[3]['Standalone'][1] AS $_ver_id => $_ver_data) {
			$_scope = $_ver_data['version_data'][3]['primary'];
			
			foreach($_scope AS $_key => $_trp_name) {
				if (!in_array($_trp_name,$test_areas)) {
					$test_areas[$_key] = $_trp_name;
				}
			}
		}
		
		foreach($data_trp_scope[2]['Module'][1] AS $_ver_id => $_ver_data) {
			$_scope = $_ver_data['version_data'][3]['primary'];
			
			foreach($_scope AS $_key => $_trp_name) {
				if (!in_array($_trp_name,$test_areas)) {
					$test_areas[$_key] = $_trp_name;
				}
			}
		}
		foreach($data_trp_scope[2]['Integration'][1] AS $_ver_id => $_ver_data) {
			$_scope = $_ver_data['version_data'][3]['primary'];
			
			foreach($_scope AS $_key => $_trp_name) {
				if (!in_array($_trp_name,$test_areas)) {
					$test_areas[$_key] = $_trp_name;
				}
			}
		}
		foreach($data_trp_scope[3]['Module'][1] AS $_ver_id => $_ver_data) {
			$_scope = $_ver_data['version_data'][3]['primary'];
			
			foreach($_scope AS $_key => $_trp_name) {
				if (!in_array($_trp_name,$test_areas)) {
					$test_areas[$_key] = $_trp_name;
				}
			}
		}
		foreach($data_trp_scope[3]['Integration'][1] AS $_ver_id => $_ver_data) {
			$_scope = $_ver_data['version_data'][3]['primary'];
			
			foreach($_scope AS $_key => $_trp_name) {
				if (!in_array($_trp_name,$test_areas)) {
					$test_areas[$_key] = $_trp_name;
				}
			}
		}
		foreach($data_trp_scope[4]['Module'][1] AS $_ver_id => $_ver_data) {
			$_scope = $_ver_data['version_data'][3]['primary'];
			
			foreach($_scope AS $_key => $_trp_name) {
				if (!in_array($_trp_name,$test_areas)) {
					$test_areas[$_key] = $_trp_name;
				}
			}
		}
		foreach($data_trp_scope[4]['Integration'][1] AS $_ver_id => $_ver_data) {
			$_scope = $_ver_data['version_data'][3]['primary'];
			
			foreach($_scope AS $_key => $_trp_name) {
				if (!in_array($_trp_name,$test_areas)) {
					$test_areas[$_key] = $_trp_name;
				}
			}
		}
		foreach($data_trp_scope[5]['Module'][1] AS $_ver_id => $_ver_data) {
			$_scope = $_ver_data['version_data'][3]['primary'];
			
			foreach($_scope AS $_key => $_trp_name) {
				if (!in_array($_trp_name,$test_areas)) {
					$test_areas[$_key] = $_trp_name;
				}
			}
		}
		foreach($data_trp_scope[5]['Integration'][1] AS $_ver_id => $_ver_data) {
			$_scope = $_ver_data['version_data'][3]['primary'];
			
			foreach($_scope AS $_key => $_trp_name) {
				if (!in_array($_trp_name,$test_areas)) {
					$test_areas[$_key] = $_trp_name;
				}
			}
		}
		
		#sort area by names
		natcasesort($test_areas);

		#get project data within 4 years (we export 3 years at the end, just in case the date_added goes over 3 years a little bit)
		# 2=OS Version
		$_sql = "
			SELECT project_id, description
			FROM projects_items
			WHERE item_id = ? 
			AND date_added > (DATE_SUB(CURDATE(), INTERVAL ? YEAR))";

		$sqlParams = [2, 4];
		$sqlParamsType = "ii";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$data_project_items = array();
		foreach ($rows as $_data) {
			$_value = json_decode($_data['description'], true);
			$data_project_items[$_data['project_id']][2] = $_value['cols']['col_1']['selected_value'];
		}
		
		# 1125=Commercial Name
		$_sql = "
			SELECT project_id, description
			FROM projects_items
			WHERE item_id = ? 
			AND date_added > (DATE_SUB(CURDATE(), INTERVAL ? YEAR))";

		$sqlParams = [1125, 4];
		$sqlParamsType = "ii";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$data_project_items = array();
		foreach ($rows as $_data) {
			$_value = json_decode($_data['description'], true);
			$data_project_items[$_data['project_id']][1125] = $_value['cols']['col_1']['selected_value'];
		}
		
		#get all project_schedule_items within 4 years and WO_status=2 within 4 years (custom items)
		$_sql = "
			SELECT ph.name AS iteration_name, psi.* 
			FROM (
				SELECT *
				FROM project_schedule_items
				WHERE WO_status = ? 
				AND date_added > (DATE_SUB(CURDATE(), INTERVAL ? YEAR)) 
				AND project_id <= ?
				ORDER BY WO_id, transaction_id DESC
			) psi
			LEFT JOIN info_schedule_fields AS ph ON ph.field_id = psi.field_id
			GROUP BY psi.WO_id";

		$sqlParams = [
			2,
			4,
			0
		];
		$sqlParamsType = "iii";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$data_WOs = array();
		foreach ($rows as $_data) {
			$data_WOs[$_data['item_id']] = $_data;
			$_value = json_decode($_data['value'], true);
			$data_WOs[$_data['item_id']]['value'] = $_value;
			
			$data_WOs[$_data['item_id']]['start_date'] = $_value['start'];
			$data_WOs[$_data['item_id']]['end_date'] = $_value['end'];
			$data_WOs[$_data['item_id']]['WO_details'] = $_value['details'];
			$data_WOs[$_data['item_id']]['lab_lead'] = $_value['lab_lead'];
		}

		#get all project_schedule_items within 4 years and WO_status=2 within 4 years (project related items)
		$_sql = "
			SELECT 
				ph.name AS iteration_name,
				ph.trp_phase_id, 
				v.vendor_name, 
				mr.release_name, 
				p.release_type, 
				p.tier_id, 
				p.brand_supported, 
				p.multibrand, 
				p.submission_date,
				p.consumer, 
				p.platform_id,
				p.project_name, 
				p.certification_reuse, 
				p.details AS project_details, 
				psi.*
			FROM (
				SELECT *
				FROM project_schedule_items
				WHERE WO_status = ? 
				AND date_added > (DATE_SUB(CURDATE(), INTERVAL ? YEAR)) 
				AND project_id > ?
				ORDER BY project_id, transaction_id DESC
			) psi
			LEFT JOIN projects AS p ON p.project_id = psi.project_id
			LEFT JOIN info_vendors AS v ON v.vendor_id = p.vendor_id
			LEFT JOIN info_maintenance_releases AS mr ON mr.release_id = p.release_id
			LEFT JOIN info_schedule_fields AS ph ON ph.field_id = psi.field_id
			GROUP BY psi.project_id";

		$sqlParams = [
			2,
			4,
			0
		];
		$sqlParamsType = "iii";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$data_WOs = array();
		$_inscope_pids = array();

		foreach ($rows as $_data) {
			$data_WOs[$_data['item_id']] = $_data;
			$_value = json_decode($_data['value'], true);
			$data_WOs[$_data['item_id']]['value'] = $_value;
			
			$data_WOs[$_data['item_id']]['start_date'] = $_value['start'];
			$data_WOs[$_data['item_id']]['end_date'] = $_value['end'];
			$data_WOs[$_data['item_id']]['trp_version'] = $_value['trp_version'];
			$data_WOs[$_data['item_id']]['sim_version'] = $_value['sim_version'];
			$data_WOs[$_data['item_id']]['WO_details'] = $_value['details'];
			$data_WOs[$_data['item_id']]['inscope_test_areas'] = $_value['inscope_test_areas'];
			
			if ($_data['release_name'] == '') {
				$data_WOs[$_data['item_id']]['release_name'] = 'LAUNCH';
			}

			$_inscope_pids[] = $_data['project_id'];
		}

		#get all TA date fields into array
		$placeholders = implode(',', array_fill(0, count($_inscope_pids), '?'));

		$_sql = "
			SELECT project_id, value, transaction_id
			FROM (
				SELECT *
				FROM project_schedule_items
				WHERE field_id = ? AND project_id IN ($placeholders)
				ORDER BY project_id, transaction_id DESC
			) X
			GROUP BY project_id";

		$sqlParams = array_merge([7], $_inscope_pids);
		$sqlParamsType = "i" . str_repeat('i', count($_inscope_pids));

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$_TA_dates = array();
		$_TA_dates_simple = array();

		foreach ($rows as $_data) {
			$_value = json_decode($_data['value'], true);
			$_end = json_decode($_value['end'], true);

			$_date_string = array();
			foreach ($_end as $_brand_id => $_date) {
				$_date_string[] = $data_brands[$_brand_id]['display_name'] . ': ' . $_date;
				
				if (!isset($_TA_dates_simple[$_data['project_id']][$_data['transaction_id']])) {
					$_TA_dates_simple[$_data['project_id']][$_data['transaction_id']] = $_date;
				}
			}
			
			$_TA_dates[$_data['project_id']][$_data['transaction_id']] = implode(", ", $_date_string);
		}

		#get all lab leads
		$placeholders = implode(',', array_fill(0, count($_inscope_pids), '?'));

		$_sql = "
			SELECT 
				project_id,
				name AS lab_lead_name, 
				user_id AS lab_lead
			FROM projects_stakeholders
			WHERE label_id = ? 
			AND project_id IN ($placeholders)";

		$sqlParams = array_merge(
			[6],
			array_map('intval', $_inscope_pids)
		);
		$sqlParamsType = "i" . str_repeat('i', count($_inscope_pids));

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$_project_leads = array();
		foreach ($rows as $_data) {
			$_project_leads[$_data['project_id']] = $_data;
		}
		unset($_inscope_pids);
		
		#get all wo_invoices within 4 years
		$_sql = "
			SELECT 
				WO_id,
				invoice_price,
				invoice_year,
				invoice_month
			FROM wo_invoices
			WHERE date_added > (DATE_SUB(CURDATE(), INTERVAL ? YEAR))";

		$sqlParams = [4];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$_wo_invoices = array();
		foreach ($rows as $_data) {
			$_wo_invoices[$_data['WO_id']] = $_data;
		}

		#keep track of the used TRP areas

		#Pre-pass: scan inscope_test_areas of all WOs to find which test area IDs are
		#actually used. This lets us prune empty columns even in streaming mode.
		$_used_area_ids = [];
		foreach($data_WOs as $_pre_item) {
			if (!empty($_pre_item['inscope_test_areas'])) {
				$_pre_areas = json_decode($_pre_item['inscope_test_areas'], true);
				foreach($_pre_areas as $_brand_areas) {
					foreach(explode(',', $_brand_areas) as $_aid) {
						$_used_area_ids[$_aid] = true;
					}
				}
			}
		}
		#Keep only test areas whose ID was found in at least one WO
		$test_areas = array_filter($test_areas, function($_, $_id) use ($_used_area_ids) {
			return isset($_used_area_ids[$_id]);
		}, ARRAY_FILTER_USE_BOTH);
		unset($_used_area_ids);

		#Build ordered column list, then stream CSV header row immediately.
		#nginx proxy_read_timeout resets each time a byte is received from upstream,
		#so flushing the header row prevents a 504 during long data processing.
		$_csv_columns = [
			"Item ID", "Project ID", "Project Name", "Commercial Name", "Project Details",
			"OEM", "Device Category", "Consumer", "OS Platform", "OS Ver/Name",
			"Validation Start Date", "Validation End Date", "Submission Date", "TA Date",
			"Project Duration", "Project Window", "Year", "Month", "MultiBrand", "Brand(s)",
			"Tier", "TRP Category", "Stage", "Iteration", "Release Type",
			"TRP Ver.", "SIM Ver.", "Device Lead", "Lab", "WO#",
			"WO Details", "WO Comments", "WO Status",
		];
		if ($preferences['access']['trp_price_list']) {
			$_csv_columns = array_merge($_csv_columns, ["Price", "Invoice Price", "Invoice Year", "Invoice Month"]);
		}
		$_csv_columns = array_merge($_csv_columns, ["Scope of Testing", "TC Count(Each Brand)", "TC Count(All Brands)"]);
		foreach ($test_areas as $_ta_name) { $_csv_columns[] = $_ta_name; }
		header("Content-Disposition: attachment; filename=\"pc-wo_raw_data-" . date('Y.m.d.Hi') . ".csv\"");
		header("Content-Type: application/vnd.ms-excel");
		header("X-Accel-Buffering: no"); // tell nginx not to buffer this response
		$_csv_out = fopen("php://output", 'w');
		fputcsv($_csv_out, $_csv_columns, ',', '"');
		flush();

		$_today_year = date("Y");
		#local cache to avoid N+1 DB queries for user lookups
		$_users_cache = array();
		$_csv_row_count = 0;
		foreach($data_WOs AS $_item_id => $_item_data) {		
			//if ($_item_data['WO_status'] != 1) {
				$_start_date = strtotime($_item_data['start_date']);
				$_end_date = strtotime($_item_data['end_date']);
				$_year = date("Y",$_end_date);
				$_month = date("M",$_end_date);
				
				#is this item within 3 years? if not, we skip
				if ($_year < ($_today_year-2)) {
					continue;
				}
				
				$_project_window = app_project_window($_item_data['start_date'],$_item_data['end_date']);
				
				#certificatoin_reuse
				if ($_item_data['certification_reuse']=='' OR $_item_data['certification_reuse']=='Not Applicable') {
					$_certification_reuse = 'Standalone';
				}
				else {
					$_certification_reuse = $_item_data['certification_reuse'];
				}
				
				#device category type
				if ($_item_data['device_category']=='') {
					$_device_category = $_certification_reuse;
				}
				else {
					$_device_category = $_item_data['device_category'];
				}
				#if there is no device category, we use certification reuse
				
				
				//$_certification_reuse = ($_item_data['project_id']==''?'':($_item_data['certification_reuse']==''?'Standalone':$_item_data['certification_reuse']));
				
				#get lead name (use local cache to avoid N+1 DB queries)
				if ($_item_data['lab_lead'] == '' AND isset($_project_leads[$_item_data['project_id']]['lab_lead'])) {
					$_lead_user_id = $_project_leads[$_item_data['project_id']]['lab_lead'];
					if (!isset($_users_cache[$_lead_user_id])) {
						$_users_cache[$_lead_user_id] = app_users_data($_lead_user_id);
					}
					$_lead_name = $_users_cache[$_lead_user_id]['fullname'];
				}
				elseif( $_item_data['lab_lead'] != '') {
					$_lead_user_id = $_item_data['lab_lead'];
					if (!isset($_users_cache[$_lead_user_id])) {
						$_users_cache[$_lead_user_id] = app_users_data($_lead_user_id);
					}
					$_lead_name = $_users_cache[$_lead_user_id]['fullname'];
				}
				else {
					//$_lead_name = $_item_data['lab_lead_name'];
					$_lead_name = $_project_leads[$_item_data['project_id']]['lab_lead_name'];
				}
				
				#lab_name
				$_WO_id = explode("-",$_item_data['WO_id']);
				$_lab_name = $data_lab_acronym[$_WO_id[0]]['name'];
				
				$_item_data['scope_of_testing'] = '';
				$_inscope_areas = '';
				if ($_item_data['inscope_test_areas'] != '') {
					$_inscope_areas = json_decode($_item_data['inscope_test_areas'],true);
					$_test_scope_in_name = array();
					$_test_case_in_count = array();
					$_all_brands_total_tc_count = 0;
					
					foreach($_inscope_areas AS $_brand_id => $_brand_areas) {
						if ($_item_data['scope_of_testing'] != '') {
							$_item_data['scope_of_testing'] .= "\n";
							$_item_data['total_test_cases'] .= "\n";
						}
						$_item_data['scope_of_testing'] .= $data_brands[$_brand_id]['display_name'].": ";
						$_item_data['total_test_cases'] .= $data_brands[$_brand_id]['display_name'].": ";
						
						$_area_ids = explode(',',$_brand_areas);
						#check if this is MR V1, if yes, then cast trp_phase_id=6 (MR-V1)
						if (strstr($_item_data['release_name'],"MR") AND $_item_data['iteration_name']=="V1") {
							$_item_data['trp_phase_id'] = 6;
						}
						else {
							$_item_data['trp_phase_id'] = $_item_data['trp_phase_id'];
						}
						
						# translate T1/2/3 into old tier system
						# T1=1
						# T2/3 = 2
						if ($_item_data['tier_id'] >= 7) {
							$_scope_tier = 3;
						}
						else {
							$_scope_tier = $_item_data['tier_id'];
						}

						$_test_areas = app_trp_area_names(
							$data_trp_scope[$_scope_tier][$_device_category][$_brand_id][$_item_data['trp_version']]['version_data'],
							'primary',
							array(3, $_item_data['trp_phase_id'])
						);
						$_test_areas_tc_count = $data_trp_scope[$_scope_tier][$_device_category][$_brand_id][$_item_data['trp_version']]['version_data'][$_item_data['trp_phase_id']][($_brand_id==$_item_data['primary_brand']?'primary_tc_count':'secondary_tc_count')];
						
						foreach($_area_ids AS $_id) {
							$_test_scope_in_name[$_brand_id][$_id] = $_test_areas[$_id];
							$_test_case_in_count[$_brand_id][$_id] = (isset($_test_areas_tc_count[$_id])?$_test_areas_tc_count[$_id]:0);
						}
						
						$_item_data['scope_of_testing'] .= implode(", ",$_test_scope_in_name[$_brand_id]);
						$_item_data['total_test_cases'] .= array_sum($_test_case_in_count[$_brand_id]);
						
						#add total test cases (all brands)
						$_all_brands_total_tc_count += array_sum($_test_case_in_count[$_brand_id]);
					}

					$_item_data['total_tc_all_brands'] = $_all_brands_total_tc_count;
				}
				
				#get project brands display name
				$_inscope_brands = explode("::",$_item_data['brand_supported']);
				$_project_brands_name = array();
				foreach( $_inscope_brands AS $_brand_id) {
					$_project_brands_name[] = $data_brands_arr[$_brand_id]['display_name'];
				}
				
				#replace open div tags and BRs with newline
				$patterns[0] = '/<div[^>]*>/';
				$patterns[1] = '/<br\/>/';
				$patterns[2] = '/<br \/>/';
				$replacements[0] = "\n";
				$replacements[1] = "\n";
				$replacements[2] = "\n";
				
				#check if it is special project id
				$_project_id = $_item_data['project_id'];
				
				#project duration reset
				$_project_duration = null;
				
				#project name
				if ((int)$_project_id==-1) {
					$_project_name = "Other: ".$_item_data['custom_project_name'];
				}
				elseif ((int)$_project_id==-2) {
					$_project_name = string_get_word("Project Coordination");
				}
				elseif ((int)$_project_id==-3) {
					$_project_name = string_get_word("Device Post Launch Support");
				}
				elseif ((int)$_project_id==-4) {
					$_project_name = string_get_word("Device Realization Support");
				}
				elseif ((int)$_project_id==-5) {
					$_project_name = string_get_word("On-Site Testing");
				}
				else {
					$_project_name = $_item_data['project_name'];
					
					#calculate project duration
					$dateSubmission = new DateTime($_item_data['submission_date']);
					if ($_TA_dates_simple[$_project_id][$_item_data['transaction_id']] != '') {
						$dateTA = new DateTime($_TA_dates_simple[$_project_id][$_item_data['transaction_id']]);
						$interval = $dateSubmission->diff($dateTA);
						$_project_duration = $interval->format('%a');
					}
				}
				
				#project details
				#strip all html tags
				#replace double quote with a space
				#replace all html entities to characters
				$_project_details = str_replace('"','″',html_entity_decode(strip_tags(trim($_item_data['project_details']))));

				$_row = array(
					"Item ID"				=> $_item_id,
					"Project ID" 			=> $_project_id,
					"Project Name" 			=> $_project_name,
					"Commercial Name"		=> $data_project_items[$_item_data['project_id']][1125] ?? '',
					"Project Details" 		=> $_project_details ?? '',
					"OEM"					=> $_item_data['vendor_name'] ?? '',
					"Device Category"		=> (($_item_data['device_type']=='' AND $_item_data['project_id']>-1)?'Handheld':$_item_data['device_type']),
					"Consumer"				=> $_item_data['consumer'] ?? '',
					"OS Platform"			=> $data_platforms[$_item_data['platform_id']]['app_platform_name'] ?? '',
					"OS Ver/Name"			=> $data_project_items[$_item_data['project_id']][2] ?? '',
					"Validation Start Date"	=> $_item_data['start_date'] ?? '',
					"Validation End Date"	=> $_item_data['end_date'] ?? '',
					"Submission Date"		=> $_item_data['submission_date'] ?? '',
					"TA Date"				=> $_TA_dates[$_project_id][$_item_data['transaction_id']] ?? '',
					"Project Duration"		=> $_project_duration ?? '',
					"Project Window"		=> $_project_window ?? '',
					"Year"					=> $_year ?? '',
					"Month"					=> $_month ?? '',
					"MultiBrand"			=> $_item_data['multibrand'] ?? '',
					"Brand(s)"				=> implode(", ",$_project_brands_name),
					"Tier"					=> $data_tiers[$_item_data['tier_id']]['tier_name'] ?? '',
					"TRP Category"			=> $_device_category ?? '',
					"Stage"					=> $_item_data['release_name'] ?? '',
					"Iteration"				=> $_item_data['iteration_name'] ?? '',
					"Release Type"			=> $_item_data['release_type'] ?? '',
					"TRP Ver."				=> $data_trp_ver[$_item_data['trp_version']] ?? '',
					"SIM Ver."				=> $data_SIM_ver[$_item_data['sim_version']]['name'] ?? '',
					"Device Lead"			=> $_lead_name ?? '',
					"Lab"					=> $_lab_name ?? '',
					"WO#" 					=> $_item_data['WO_id'] ?? '',
					"WO Details"			=> str_replace('\r\n',"\n",str_replace('&nbsp;'," ",strip_tags(preg_replace($patterns,$replacements,$_item_data['WO_details'])))),
					"WO Comments"			=> str_replace('\r\n',"\n",str_replace('&nbsp;'," ",strip_tags(preg_replace($patterns,$replacements,$_item_data['WO_comment'])))),
					"WO Status" => ($_item_data['WO_status']==0?'Cancelled':'Approved'),
				);
				
				#if user have access to TRP Price List, then export price information as well.
				if( $preferences['access']['trp_price_list'] ) {
				if (isset($_wo_invoices[$_item_data['WO_id'] ])) {	
					$_row['Price'] = $_item_data['WO_approved_price'] ?? '';
					$_row['Invoice Price'] = $_wo_invoices[$_item_data['WO_id']]['invoice_price'] ?? '';
					$_row['Invoice Year'] = $_wo_invoices[$_item_data['WO_id']]['invoice_year'] ?? '';
					$_row['Invoice Month'] = $_wo_invoices[$_item_data['WO_id']]['invoice_month'] ?? '';
				} else {
					$_row['Price'] = $_item_data['WO_approved_price'] ?? '';
					$_row['Invoice Price'] = '';
					$_row['Invoice Year'] = '';
					$_row['Invoice Month'] = '';
				}
			}
			
			$_row["Scope of Testing"] = $_item_data['scope_of_testing'] ?? '';
			$_row["TC Count(Each Brand)"] = $_item_data['total_test_cases'] ?? '';
			$_row["TC Count(All Brands)"] = $_item_data['total_tc_all_brands'] ?? '';
			
			#explode inscope areas into arrays
			$_inscope_areas_arr = array();
			foreach($_inscope_areas AS $_brand_id => $_brand_areas) {
				$_inscope_areas_arr[$_brand_id] = explode(',',$_brand_areas);
			}

			#check if test area is inscope
			foreach($test_areas AS $_id => $_name) {
				$_row[$_name] = '';
				foreach($_inscope_areas_arr AS $_brand_id => $_areas) {
					if (in_array($_id,$_areas)) {
						$_row[$_name] = 'Yes';
						break;
					}
				}
			}

			#write row in declared column order and flush every 20 rows to keep nginx alive
			$_ordered = [];
			foreach($_csv_columns as $_col) { $_ordered[] = $_row[$_col] ?? ''; }
			fputcsv($_csv_out, $_ordered, ',', '"');
			if (++$_csv_row_count % 20 === 0) { flush(); }
		//}
		}

		#cleanup 
		unset($data_trp_scope);
		unset($data_trp_ver);
		unset($data_platforms);
		unset($data_tiers);
		unset($trp_source);
		unset($data_trp_ver);
		unset($data_SIM_ver);
		unset($data_labs);
		unset($data_labs_acronym);
		unset($data_brands);
		unset($data_brands_arr);
		unset($data_lab_acronym);
		unset($data_project_items);
		unset($_TA_dates);
		unset($_TA_dates_simple);
		unset($_project_leads);
		unset($_wo_invoices);
		unset($test_areas);

		fclose($_csv_out);
		exit;
	}
	/**
	 * Generate Schedule Compression Report with all projects.
	 * @return csv file
	 */
	private function Generate_Schedule_Compression_Report(){
		global $Session,$DB,$DB_SECURE,$hiddens,$preferences;
		
		#get static info
		$data_tiers = app_tiers_data(null);	
				
		#get all report data into array with header name as array item Key
		$_sql_where = 'psi.project_id > 0 AND psi.field_id <> 12';
		$_total_WOs = app_wo_data( -1 ,$_sql_where);
		
		$data_WOs = ( (int)$_total_WOs > 0 ) ? app_wo_data( null,$_sql_where ) : null;
		$_OEMs = array();
		
		foreach($data_WOs AS $_item_id => $_item_data) {
			if ($_item_data['WO_status'] != 1) {
								
				$_stage = ($_item_data['release_name']==''?'LAUNCH':$_item_data['release_name']);
				$_start_date = strtotime($_item_data['start_date']);
				$_end_date = strtotime($_item_data['end_date']);
				$_project_window = app_project_window($_item_data['start_date'],$_item_data['end_date']);			
							
				# number of cycles (# of iterations)
				# number of compression projects
				# number of projects
				
				# % of projects with schedule compression 	(# of compression project / # of projects)
				# Average # of lab cycles					(# of cycles / # of projects)
				# schedule changes % 						(# of changes / # of iterations for each project)
				
				#check if oem already exist
				if (!isset($_OEMs[$_item_data['vendor_name']])) {
					$_OEM[$_item_data['vendor_name']] = array();
				}
				
				#check if project already exist
				if (!isset($_OEMs[$_item_data['vendor_name']][$_item_data['project_name']])) {
					$_OEMs[$_item_data['vendor_name']][$_item_data['project_name']] = array(
						'compression'	=> 0,	#start with 0 compression
						'cycle'			=> 0, 	#number of cycles, start with 0
					);
				}
				
				#add iteration into array
				$_OEMs[$_item_data['vendor_name']][$_item_data['project_name']]['iterations'][$_stage.'-'.$_item_data['iteration_name']] = array(
					'project_window' 	=> $_project_window,
					'final_start_date'		=> $_item_data['start_date'],
					'final_end_date'			=> $_item_data['end_date'],
				);
				
				#check if this is a compression schedule, if so, add 1 to compression count
				if ($_item_data['iteration_name']=='VR' AND $_project_window < 5) {
					$_OEMs[$_item_data['vendor_name']][$_item_data['project_name']]['compression']++;
				}
				elseif ($_item_data['iteration_name'] !='VR' AND $_project_window < 8) {
					$_OEMs[$_item_data['vendor_name']][$_item_data['project_name']]['compression']++;
				}

				#increment cycle count if this is not VR
				if ($_item_data['iteration_name'] != 'VR') {
					$_OEMs[$_item_data['vendor_name']][$_item_data['project_name']]['cycle']++;
				}
			}
		}
		
		#check if project have LAUNCH stage data.  If it does, but does not have 'LAUNCH VR', then compression+1
		foreach($_OEMs AS $_oem => $_project) {
			foreach($_project AS $_project_name => $_project_data) {
				$_found_LAUNCH = false;
				$_found_VR = false;

				foreach($_project_data['iterations'] AS $_iteration => $_iteration_data) {

					#look for LAUNCH iterations
					if (strpos($_iteration,'LAUNCH') !== false) {
						$_found_LAUNCH = true;
					}
					
					#look for VR iterations
					if (strpos($_iteration,'VR') !== false) {
						$_found_VR = true;
					}
				}
				
				#if LAUNCH was run, but did not run VR, increment compression by 1
				if ($_found_LAUNCH AND !$_found_VR) {
					$_OEMs[$_oem][$_project_name]['compression']++;
					
				}
			}
		}
		
		#extract all data into excel format
		foreach($_OEMs As $_oem => $_projects) {
			foreach($_projects AS $_project_name => $_project_data) {
			
				//debug_screen($_project_data);
				
				$_cycles_names = implode(",",array_keys($_project_data['iterations']));

				$data[] = array(
					"OEM"									=> $_oem,
					"Project Name" 							=> $_project_name,
					"# of compressed iterations"			=> $_project_data['compression'],
					"Project Compressed?"					=> ($_project_data['compression'] > 0?'1':'0'),
					"# of Cycles"							=> $_project_data['cycle'],
					"Completed Iterations"					=> $_cycles_names,
				);				
			}
		}

		app_export_csv($data,'pc-schedule_compression_data');
		exit;
	}
	/**
	 * Generate Schedule Raw Report with all raw data.
	 * @return csv file
	 */
	private function Generate_Schedule_Raw_Report(){
		ini_set("max_execution_time", 90);
		global $Session,$DB,$DB_SECURE,$hiddens,$preferences;
		
		#get static info
		$data_tiers = app_tiers_data(null);
		$data_labs = app_labs_data(null);
		$data_labs_acronym = array();
		$data_brands = app_brands_id_data();
		$data_brands_arr = app_brands_data();
		foreach($data_labs AS $_lab_id => $_lab_data) {
			$data_lab_acronym[$_lab_data['acronym']] = $_lab_data;
		}	

		#get project spec items
		$item_ids = array(
			1129 => 'Issues Tracker Project ID'
		);
		
		$placeholders = implode(',', array_fill(0, count(array_keys($item_ids)), '?'));
		
		$_sql = "
			SELECT *
			FROM projects_items
			WHERE item_id IN ($placeholders)";
		
		$sqlParams = array_map('intval', array_keys($item_ids));
		$sqlParamsType = str_repeat('i', count($item_ids));
		
		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
		
		$data_project_items = array();
		foreach ($rows as $_data) {
			$_value = json_decode($_data['description'], true);
			$data_project_items[$_data['project_id']][$_data['item_id']] = $_value['cols']['col_1']['selected_value'];
		}
				
		#get all report data into array with header name as array item Key
		$_sql_where = '';
		
		$data_schedule_items = app_all_schedule_items(null,'psi.project_id>0');

		foreach($data_schedule_items AS $_project_id => $_project_data) {
			foreach($_project_data AS $_transaction_id => $_transaction_data) {
				foreach($_transaction_data AS $_field_id => $_item_data) {

					if ($_item_data['field_type']=='date') {
						$_item_data['value'] = json_decode($_item_data['value'],true);
						$_start_date = strtotime($_item_data['value']['start']);
						$_end_date = strtotime($_item_data['value']['end']);
						$_project_window = app_project_window($_item_data['value']['start'],$_item_data['value']['end']);
						$_year = date("Y",$_end_date);
						$_month = date("M",$_end_date);
						
						#TA date
						if ($_item_data['field_id']==7) {
							$_TA_dates = json_decode($_item_data['value']['end'],true);
							
							$_item_data['value']['end']='';
							foreach($_TA_dates AS $_brand_id => $_ta_date) {
								$_item_data['value']['end'] .= $data_brands[$_brand_id]['display_name'].': '.$_ta_date."\n";
							}
							
							$_project_window = '';
							$_year = '';
							$_month = '';
						}
					}
					else {
						$_item_data['value']['start'] = '';
						$_item_data['value']['end'] = '';
						$_project_window = '';
						$_year = '';
						$_month = '';
					}

					$_certification_reuse = ($_item_data['project_id']==''?'':($_item_data['certification_reuse']==''?'Standalone':$_item_data['certification_reuse']));
						
					#lab_name
					$_WO_id = explode("-",$_item_data['WO_id']);
					$_lab_name = $data_lab_acronym[$_WO_id[0]]['name'];
						
					#get project brands display name
					$_inscope_brands = explode("::",$_item_data['brand']);
					$_project_brands_name = array();
					foreach( $_inscope_brands AS $_brand_id) {
						$_project_brands_name[] = $data_brands_arr[$_brand_id]['display_name'];
					}
						
					#replace open div tags and BRs with newline
					$patterns[0] = '/<div[^>]*>/';
					$patterns[1] = '/<br\/>/';
					$patterns[2] = '/<br \/>/';
					$replacements[0] = " ";
					$replacements[1] = " ";
					$replacements[2] = " ";
						
					#check if it is special project id
					$_project_id = $_item_data['project_id'];
					if ($_project_id==-1) {
						$_project_id="Custom WO";
					}
					elseif($_project_id==-2) {
						$_project_id="Project Coordination";
					}
						
					$data[] = array(
						"Item ID"				=> $_item_data['item_id'],
						"Issues Tracker ID"		=> $data_project_items[$_item_data['project_id']][1129],
						"Project ID" 			=> $_project_id,
						"Project Name" 			=> $_item_data['project_name'],
						"OEM"					=> $_item_data['vendor_name'],
						"Device Category"		=> ($_item_data['device_type']==''?'Handset':$_item_data['device_type']),
						"Consumer"				=> $_item_data['consumer'],
						"Validation Start Date"	=> $_item_data['value']['start'],
						"Validation End Date"	=> $_item_data['value']['end'],
						"Project Window"		=> $_project_window,
						"Year"					=> $_year,
						"Month"					=> $_month,
						"MultiBrand"			=> $_item_data['multibrand'],
						"Brand(s)"				=> implode(", ",$_project_brands_name),
						"Tier"					=> $data_tiers[$_item_data['tier_id']]['tier_name'],
						"TRP Category"			=> $_certification_reuse,
						"Stage"					=> $_item_data['release_name'],
						"Field Name"			=> $_item_data['field_name'],
						"Comment"				=> ($_item_data['field_type']=='text'?str_replace("\r\n"," ",str_replace('&nbsp;'," ",strip_tags(preg_replace($patterns,$replacements,$_item_data['value'])))):''),
						"Transaction ID" 		=> $_transaction_id,
						"Lab"					=> $_lab_name,
						"WO#" 					=> $_item_data['WO_id'],
						"WO Details"			=> str_replace('\r\n'," ",str_replace('&nbsp;'," ",strip_tags(preg_replace($patterns,$replacements,$_item_data['WO_details'])))),
						"WO Comments"			=> str_replace('\r\n'," ",str_replace('&nbsp;'," ",strip_tags(preg_replace($patterns,$replacements,$_item_data['WO_comment'])))),
						"WO Status" => ($_item_data['WO_status']==0?'Cancelled':'Approved'),
					);
						
					/*
					#if user have access to TRP Price List, then export price information as well.
					if( $preferences['access']['trp_price_list'] ) {	
						$data[$_item_id]['Price'] = $_item_data['WO_approved_price'];
						$data[$_item_id]['Invoice Price'] = $_item_data['invoice_price'];
						$data[$_item_id]['Invoice Year'] = $_item_data['invoice_year'];
						$data[$_item_id]['Invoice Month'] = $_item_data['invoice_month'];
					}
					*/
				}
			}
		}
		
		app_export_csv($data,'pc-schedule_raw_data');
		exit;
	}/**
	 * Generate Schedule Changes data.
	 * @return csv file
	 */
	private function Generate_Schedule_Changes_Report(){
		global $Session,$DB,$DB_SECURE,$hiddens,$preferences;
						
		#get all report data into array with header name as array item Key
		$_sql_where = '';
		
		$data_schedule_items = app_all_schedule_items(null,'psi.project_id>0 AND sf.type="date" AND sf.field_id<>7');

		$_OEMs = array();
		foreach($data_schedule_items AS $_project_id => $_project_data) {			
			foreach($_project_data AS $_transaction_id => $_transaction_data) {
				foreach($_transaction_data AS $_field_id => $_item_data) {
					
					$_item_data['value'] = json_decode($_item_data['value'],true);
					$_stage = ($_item_data['release_name']==''?'LAUNCH':$_item_data['release_name']);
					
					#check if OEM already exist
					if (!isset($_OEMs[$_item_data['vendor_name']])) {
						$_OEMs[$_item_data['vendor_name']] = array();
					}
					
					#check if project already exist
					if (!isset($_OEMs[$_item_data['vendor_name']][$_item_data['project_name']])) {
						$_OEMs[$_item_data['vendor_name']][$_item_data['project_name']] = array();
						$_OEMs[$_item_data['vendor_name']][$_item_data['project_name']]['schedule_changed'] = 0;
						$_OEMs[$_item_data['vendor_name']][$_item_data['project_name']]['iteration_changed'] = array();
					}
					
					#check if iteration already exist
					if (!isset($_OEMs[$_item_data['vendor_name']][$_item_data['project_name']]['iterations'][$_stage.'-'.$_item_data['field_name']])) {
						$_OEMs[$_item_data['vendor_name']][$_item_data['project_name']]['iterations'][$_stage.'-'.$_item_data['field_name']] = array(
							'initial_start_date' 		=> $_item_data['value']['start'],
							'initial_end_date'			=> $_item_data['value']['end'],
							'final_start_date'			=> $_item_data['value']['start'],
							'final_end_date'			=> $_item_data['value']['end'],	
						);
					}
					else { #iteration already exist, only update final dates					
						$_OEMs[$_item_data['vendor_name']][$_item_data['project_name']]['iterations'][$_stage.'-'.$_item_data['field_name']]['final_start_date'] = $_item_data['value']['start'];
						$_OEMs[$_item_data['vendor_name']][$_item_data['project_name']]['iterations'][$_stage.'-'.$_item_data['field_name']]['final_end_date'] = $_item_data['value']['end'];
					}
				}	
			}
		}
		
		foreach($_OEMs AS $_oem => $_projects) {
			foreach($_projects AS $_project_name => $_project_data) {
				foreach($_project_data['iterations'] AS $_iteration => $_iteration_data) {
					if ($_iteration_data['initial_start_date'] != $_iteration_data['final_start_date'] OR $_iteration_data['initial_end_date'] != $_iteration_data['final_end_date']) {
						$_OEMs[$_oem][$_project_name]['schedule_changed'] = 1;
						$_OEMs[$_oem][$_project_name]['iteration_changed'][] =$_iteration;
					}
				}
			}
		}
		
		foreach($_OEMs AS $_oem => $_projects) {
			foreach($_projects AS $_project_name => $_project_data) {
				$data[] = array(
					"OEM"					=> $_oem,
					"Project Name" 			=> $_project_name,
					"Schedule Changed"		=> $_project_data['schedule_changed'],
					"Changed Iterations"	=> implode(",",$_project_data['iteration_changed']),
					"Completed Iterations"	=> implode(",",array_keys($_project_data['iterations'])),
				);			
			}
		}	
		
		app_export_csv($data,'pc-schedule_changes_data');
		exit;
	}
	/**
	 * Edit Invoice Price and Date
	 * @return bool
	 */
	private function Edit_Invoice(){
		global $DB,$DB_SECURE,$DB_old,$Session;
		global $vars;

		#do we have matching csrf token?
		if (!validate_csrf_token($_GET['token'])) {			
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('schedule',array( 'do'=>'main' )) );
			return true;
		}

		try {
			$validateData = array_merge($_POST, $_GET);

			$validationRules = [
				[
					'id' => 'price',
					'fieldName' => 'Invoice Price',
					'rules' => ['/^[0-9.]+$/'],
					'errorMessage' => 'Invalid invoice price.',
					'mandatory' => true
				],
				[
					'id' => 'date',
					'fieldName' => 'Invoice Date',
					'rules' => ['/^\d{4}-(0[1-9]|1[0-2])$/'],
					'errorMessage' => 'Invalid date. Please provide year and month in yyyy-mm format.',
					'mandatory' => true
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				html_send_header( http_get_link('schedule',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('schedule',array( 'do'=>'main' )) );
			return true;
		}
		
		#
		$vars = $_GET;
		$message = '';
		$_success = true;
		$_return = _PAGE_MAIN;
		$_preferences = '';
		$_current_datetime = date_get_current( true );
		#get year and month
		$date = explode('-',$vars['date']);
		$invoiceYear = $date[0];
		$invoiceMonth = $date[1];
		
		#check if invoice data already exist on DB
		$data_invoice = app_invoice_data($vars['WO_id']);

		if ($data_invoice != null) {
			#update existing row
			$_action = 'updated';
			
			#prepare data for db
			$_sql_ary = array(
				'invoice_price'			=> (float)$vars['price'],
				'invoice_year' 			=> (int)$invoiceYear,
				'invoice_month'			=> (int)$invoiceMonth,
				'date_modified'			=> $_current_datetime,
				'modified_by'			=> $Session->user['U_USER_ID']
			);

			#Run SQL query
			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "wo_invoices", $_sql_ary);

			$build_update_result['query'] .= " WHERE WO_id = ?";
			$build_update_result['queryParams'][] = $vars['WO_id'];
			$build_update_result['queryParamsType'] .= "s";

			$DB_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);
		}
		else {
			#insert new row
			$_action = 'added';
			
			#prepare data for db
			$_sql_ary = array(
				'WO_id'					=> (string)$vars['WO_id'],
				'invoice_price'			=> (float)$vars['price'],
				'invoice_year' 			=> (int)$invoiceYear,
				'invoice_month'			=> (int)$invoiceMonth,
				'date_added'			=> $_current_datetime,
				'added_by'				=> $Session->user['U_USER_ID']
			);

			#Run SQL query
			$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "wo_invoices", $_sql_ary);

			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);
		}
		
		$_message = sprintf( string_get_word( 'Invoice price and date has been %s for WO#: %s'),$_action,$vars['WO_id'] );
				
		#Audit
		if( $_success ){
			$_audit = array(
				$vars['WO_id'],
				$vars['price'],
				$vars['date']
			);
			system_set_audit( string_get_word( 'WO invoice '.$_action ), $_audit );
		}
		
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message);
			html_send_header( http_get_link('schedule',array( 'do'=>'main','filter-wo'=>$vars['filter-wo'],'page'=>$vars['page'],'search'=>$vars['search'],'order'=>$vars['order'] ))); 
			
			return true;
		}
		return true;
	}
	/**
	 * Show the Schedule Overview
	 * @return bool
	 */
	private function Schedule_Overview(){
		global $Session,$DB,$DB_SECURE,$hiddens,$pagination,$message,$preferences;
		global $data_trp_scope;
		global $data_trp_ver,$data_brands_id,$data_brands_string_id,$data_labs,$data_schedule_items,$data_TA_dates_items;
		
		/**
		* The user has access to this page?
		*/
		if( (bool)$preferences['group_preferences']['projects']['schedule_overview']  != true )
		{
			trigger_error( string_get_word( 'Sorry, you have reach a page that does not exist.'), E_USER_ERROR );
		}
		
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'schedule',
			_Q_VAR_ACTION		=> $this->action,
			'return_tab'	=> http_get_var('return_tab'),
		);
		
		# get labs data
		$data_labs = app_labs_data(null);
		
		# get brands information from database
		$data_brands_id = app_brands_id_data(null);
		$data_brands_string_id = app_brands_data(null);
		
		#get category type from database? get supported brand from database?
		$device_category = app_certification_reuse_data(null);		
		
		#get trp scope from external source
		#each category, each brand, PT tier
		//$trp_source = config_load('external_url_trp_scope');
		
		#get all available TRP versions
		//$data_trp_ver = app_trp_ver_data($trp_source);
		//$data_trp_scope = app_trp_scope_data($trp_source);
		
		#get schedule items
		#do we have a date range to fetch? only within 180 days
		$_days_limit = 180;
		$_sql_where = "psi.project_id > 0 AND JSON_FAST(VALUE,'end') > NOW() - INTERVAL 30 DAY";
		$whereArray = [
			'query' => "psi.project_id > 0 AND JSON_FAST(VALUE,'end') > NOW() - INTERVAL 30 DAY",
			'queryParams' => [],
			'queryParamsType' => ''
		];
		$_total_schedule_items = app_schedule_data( -1 ,$whereArray,$_days_limit);

		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort_check = sql_get_order( $this->_f_columns[ $this->_f_default ], $this->_f_columns, http_get_var( _Q_VAR_ORDER ), $this->_f_order );

		if (http_get_var( _Q_VAR_ORDER )=='' OR in_array($_sql_sort_check, array('vendor_name','ta_date asc','ta_date desc')) ) {
			$_sql_sort = 'end_date,start_date';
		}
		else {
			$_sql_sort = $_sql_sort_check;
		}
	
		$data_schedule_items = ( (int)$_total_schedule_items > 0 ) ? app_schedule_data( null,$whereArray,$_days_limit,'',$_sql_sort ) : null;
		
		#get all project_id from in-range data_schedule_items
		$_in_range_project_ids = array();
		foreach($data_schedule_items AS $_item_id => $_item_data) {
			$_in_range_project_ids[] = $_item_data['project_id'];
		}
		
		#get Commercial name for the project (item #1125)
		if (!empty($_in_range_project_ids)) {
			$placeholders = implode(",", array_fill(0, count($_in_range_project_ids), '?'));
			$whereArray = [
				'query' => "project_id IN ($placeholders)",
				'queryParams' => $_in_range_project_ids,
				'queryParamsType' => str_repeat("i", count($_in_range_project_ids))
			];
			$_commercial_name_items = app_projects_item_data_by_id(null,1125,$whereArray);
		}

		#build an array for project_id=>item_id lookup
		$_item_pid = array();
		
		foreach($data_schedule_items AS $_item_id => $_item_data) {
			#get Commercial name for the project (item #1125)
			if(isset($_commercial_name_items[$_item_data['project_id']])) {
				$_commercial_name = $_commercial_name_items[$_item_data['project_id']]['description']['cols']['col_1']['selected_value'];

				$data_schedule_items[$_item_id]['commercial_name'] = $_commercial_name;
			} else {
				$data_schedule_items[$_item_id]['commercial_name'] = '';
			}
			
			#build item_pid lookup 
			$_item_pid[$_item_data['project_id']][] = $_item_id;
			
			
			#format project details properly.  strip away nested table structure
			if (strpos($_item_data['project_details'],'<table') !== false) {													
				$a = mb_convert_encoding($_item_data['project_details'],"HTML-ENTITIES","UTF-8");
				$doc = new DOMDocument();
				$doc->loadHTML($a);
				$xp = new DomXPath($doc);
				$nodes = $xp->query("//td/node()");
				$text = '';
				foreach ($nodes as $node) {
					 $text .= $doc->saveHTML($node);
				}
				$data_schedule_items[$_item_id]['project_details'] = $text;
			}
		}
		
		
		#get TA dates items
		#do we have a date range to fetch? only within 180 days
		$_days_limit = 180;
		$_sql_where = "psi.project_id > 0 AND psi.field_id=7 AND psi.date_added > NOW() - INTERVAL 30 DAY";
		$whereArray = [
			'query' => "psi.project_id > 0 AND psi.field_id = 7 AND psi.date_added > NOW() - INTERVAL 30 DAY",
			'queryParams' => [],
			'queryParamsType' => ''
		];
		$data_TA_dates_items = app_schedule_data(null,$whereArray,$_days_limit,'',$_sql_sort);

		#store all project IDs
		$_projectIDs = array();
		
		##format the TA date items data
		$_today = new DateTime();
		$_today->setTime(0, 0, 0);
		$_week_start = (clone $_today)->modify('Monday this week');
		$_week_end   = (clone $_week_start)->modify('+6 days');
		$_week_end->setTime(23, 59, 59);

		foreach($data_TA_dates_items AS $_item_id => $_item_data) {
			#TA Date (from "end date")
			$_TA_date_arr = json_decode($_item_data['end_date'],true);
			$_TA_date = array();
			$_display_week = false;
			foreach($_TA_date_arr AS $_brand_id => $_date) {
				$_TA_date[$data_brands_id[$_brand_id]['display_name']] = $_date;
				
				#check if the date falls within the current week (Monday–Sunday)
				if (!empty($_date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_date)) {
					$_ta_date = new DateTime($_date);
					if ($_ta_date >= $_week_start && $_ta_date <= $_week_end) {
						$_display_week = true;
					}
				}
			}
			
			#if more than one brand.  Are the dates all the same? 
			#If yes, then only save date value as single item
			#If no, then keep it as array item
		
			$_TA_date_unique = array_unique($_TA_date);
			if (count($_TA_date_unique) == 1) {
				$_TA_date = $_TA_date_unique;
				$_TA_date = array_shift($_TA_date);
			}
			
			$data_TA_dates_items[$_item_id]['ta_date'] = $_TA_date;
			
			#save the ta_date to data_schedule_items
			foreach($_item_pid[$_item_data['project_id']] AS $_phase_item_id) {
				$data_schedule_items[$_phase_item_id]['ta_date'] = $data_TA_dates_items[$_item_id]['ta_date'];
			}
			
			#if TA date is within same week, we keep the data.  else, discard
			if ($_display_week) {				
				#get Commercial name for the project (item #1125)
				if(isset($_commercial_name_items[$_item_data['project_id']])) {
					$_commercial_name = $_commercial_name_items[$_item_data['project_id']]['description']['cols']['col_1']['selected_value'];

					$data_TA_dates_items[$_item_id]['commercial_name'] = $_commercial_name;
				} else {
					$data_TA_dates_items[$_item_id]['commercial_name'] = '';
				}
				
				#get start/end date of the project
				$_transaction_id = $_item_data['transaction_id'];
				$_project_id = $_item_data['project_id'];
				
				##get all schedule fields data for the latest transaction			
				$_sql = "
					SELECT *
					FROM project_schedule_items
					WHERE project_id = ? 
					AND transaction_id = ? 
					AND field_id <= ?
					ORDER BY field_id";

				$sqlParams = [
					(int)$_project_id,
					(int)$_transaction_id,
					6
				];
				$sqlParamsType = "iii";

				$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				$rows = $result->findAll();

				$_start_date = null;
				$_end_date = null;

				foreach ($rows as $_row) {
					$_values = json_decode($_row['value'], true);

					if ($_start_date == null) {
						$_start_date = $_values['start'];
					} else {
						$_start_old = strtotime($_start_date);
						$_start_new = strtotime($_values['start']);
						
						if ($_start_new < $_start_old) {
							$_start_date = $_values['start'];
						}
					}
					
					if ($_end_date == null) {
						$_end_date = $_values['end'];
					} else {
						$_end_old = strtotime($_end_date);
						$_end_new = strtotime($_values['end']);
						
						if ($_end_new > $_end_old) {
							$_end_date = $_values['end'];
						}
					}
				}
	
				#save start/end date
				$data_TA_dates_items[$_item_id]['start_date'] = $_start_date;
				$data_TA_dates_items[$_item_id]['end_date'] = $_end_date;
				
				#format project details properly.  strip away nested table structure
				if (strpos($_item_data['project_details'],'<table') !== false) {													
					$a = mb_convert_encoding($_item_data['project_details'],"HTML-ENTITIES","UTF-8");
					$doc = new DOMDocument();
					$doc->loadHTML($a);
					$xp = new DomXPath($doc);
					$nodes = $xp->query("//td/node()");
					$text = '';
					foreach ($nodes as $node) {
						 $text .= $doc->saveHTML($node);
					}
					$data_TA_dates_items[$_item_id]['project_details'] = $text;
				}

				$_projectIDs[] = $_item_data['project_id'];
			}
			else {			
				unset($data_TA_dates_items[$_item_id]);
			}
		}

		#sort $data_TA_dates_items by TA date value
		if (!empty($data_TA_dates_items)) {
			uasort($data_TA_dates_items, function($a, $b) {
				return $a['ta_date'] > $b['ta_date'];
			});		
		
			#are we sorting other tabs by TA date? 
			if ($_sql_sort_check == 'ta_date asc') {
				uasort($data_schedule_items, function($a, $b) {
					return $a['ta_date'] > $b['ta_date'];
				});
			}
			elseif ($_sql_sort_check == 'ta_date desc') {
				uasort($data_schedule_items, function($a, $b) {
					return $a['ta_date'] < $b['ta_date'];
				});
			}
		}

		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'schedule.overview' );
		system_garbage_collection();
		return true;		
	}	
	/**
	 * to get field data from additional info tab
	 * @return bool
	 */
	function get_additional_field_items($_project_id,$_brands_arr) {
		# Get Additional info fields
		$_field_ids = array(1131,1132,1133,1140,1141,1142,1172);
		$_additional_field_data = app_projects_items_data( $_project_id,'i.item_id IN ('.implode(",",$_field_ids).')' );
		ksort($_additional_field_data);
		#get field ID, field name, values
		$_additional_field_new = array();
		foreach ($_additional_field_data AS $_id => $_data) {
			$_additional_field_new[$_id]['item_name'] = $_data['item_name'];
			#do we have a value?
			if (!empty($_data['project_description'])) {
				#decode json value
				$_project_description = json_decode($_data['project_description'],true);
				
				#look for cols->col_1->selected_value
				$_str_value = '';
				if (isset($_project_description['cols']['col_1']['selected_value'])) {
					#is it json string for multibrand?
					json_decode($_project_description['cols']['col_1']['selected_value']);
					if (json_last_error() == JSON_ERROR_NONE) {
						#multibrand value
						$_json_str = json_decode($_project_description['cols']['col_1']['selected_value'],true);
						
						#build array into string
						$_str_value = array();
						foreach($_json_str AS $_brand => $_value) {
							#is the brand inscope? if not, exclude it
							if (isset($_brands_arr[$_brand])) {
								$_str_value[] = $_brands_arr[$_brand]['display_name'].':'.$_value;
							}
						}

						$_str_value = implode("<br/>",$_str_value);
					}
					else {
						#single value
						$_str_value = $_project_description['cols']['col_1']['selected_value'];
					}
				}
				$_additional_field_new[$_id]['value'] = $_str_value;
			}
		}
		
		return $_additional_field_new;
	}
}
?>