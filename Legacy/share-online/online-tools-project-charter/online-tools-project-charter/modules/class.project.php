<?php
/**
* @version $Id: class.project.php 383 2019-03-18 15:19:28Z x119808 $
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
class Project{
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
		#Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		#Load dictionaries to use
		$this->lang = file_load_dictionary( array('index'),$preferences['language'] );
		/**
		* Check user permission... if can't create new projects, the user is not welcome here
		*/
		if( (bool)$preferences['group_preferences']['projects']['add'] != true ){
			trigger_error( string_get_word('Your profile does not allow adding new projects'), E_USER_ERROR);
		}
		#Get the action to execute
		switch( $this->action ){
			case('save'):
				$this->Save();
			break;
			case('get_data'):
				$this->GetData();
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
		global $message,$Session,$DB,$DB_SECURE,$hiddens,$preferences;
		global $data_project,$data_tabs,$data_categories_items,$data_stakeholders,$data_categories_selection;
		global $data_vendor,$data_msa,$data_nda,$data_consumer,$data_project_type,$data_platform,$data_apn,$data_tier;
		global $data_cr,$data_device_category,$data_device_type,$data_brands,$data_mr_release_type,$data_ddr_results;
		global $data_users_stakeholders;
		#Fields default values
		http_set_vars( $data_project,
			array(
				'project_name'	=> '',
				'vendor' 				=> '',
				'model_name' 		=> '',
				'oem_codename' 	=> '',
				'msa' 					=> '',
				'nda' 					=> '',
				'project_type' 	=> '',
				'platform' 			=> '',
				'apn' 					=> '',
				'ta_date' 			=> '',
				'tier' 					=> '',
				'device_category'		=> '',
				'multibrand' 		=> '',
				'certification_reuse' 		=> '',
				'device_type' 	=> '',
				'release_type' 	=> '',
				'brand' 				=> '',
				'ddr' 					=> '',
				'details' 			=> ''
			)
		);
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'project',
			_Q_VAR_ACTION		=> 'save',
			_Q_VAR_TASK			=> ''
		);
		# Get items
		$_sql_where	= '';
		$_sql_sort 	= 'tab_order,category_order,item_order';
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$data_categories_items = app_categories_items_data( null,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );		
		foreach( $data_categories_items as $_data => $_item ){
			$_data_categories_items[ $_item['tab_order'] ][] = $_item;
		}
		$data_categories_items = $_data_categories_items;
		#
		$_sql = "
			SELECT DISTINCT(tab) as tab, tab_order
			FROM categories
			ORDER BY tab_order";

		$result = $DB_SECURE->query($_sql);
		$rows = $result->findAll();

		$data_tabs = array();
		foreach ($rows as $_data) {
			$data_tabs[$_data['tab_order']] = $_data['tab'];
		}

		#Set stakeholders
		$_sql_where=$_sql_group=$_sql_sort=$_sql_limit=$_sql_offset='';
		$_sql_where	= '';
		$_sql_sort 	= 'label_order';
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$data_stakeholders = app_stakeholders_items_data( null,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );
		foreach( $data_stakeholders as $_id => $_data ) {			
			#
			$_selected = ( in_array( $_data['label_id'],(array)$_stakeholders ) )?true:false;
			$_data['selected'] = $_selected;
			#DB data or HTTP post?
			if( ( http_get_var('stk_name_'.$_data['label_id']) ) || ( http_get_var('stk_email_'.$_data['label_id']) ) ){
				$_data['name'] = http_get_var('stk_name_'.$_data['label_id']);
				$_data['email'] = http_get_var('stk_email_'.$_data['label_id']);
			}else{
				if( !empty($_data['name']) && !empty($_data['email']) ){
					$_data['selected'] = true;
				}
			}
			#decode json to array
			$_data['preferences'] = json_decode( $_data['preferences'],true );
			#
			$data_stakeholders[$_data['label_id']] = $_data;
		}
		# Dropdowns
		$_sql_where=$_sql_group=$_sql_sort=$_sql_limit=$_sql_offset='';
		$data_vendor = 	app_vendors_data( null );
		$data_msa = app_msa_data( null );
		$data_nda = app_nda_data( null );
		$data_project_type = app_project_type_data( null );
		$data_platform = app_platforms_data( null );
		$data_device_category = app_device_category_data( null );
		$data_apn = app_apns_data( null );
		$data_tier = app_tiers_data( null, 'enabled=1');
		$data_cr = app_certification_reuse_data( null );
		$data_device_type = app_device_type_data( null );
		$data_brands = app_brands_data( null );
		$data_mr_release_type = app_mr_release_data( null );
		$data_consumer = app_consumer_data( null );

		#check consumer/m2m permission for this user
		if (isset($preferences['access']['consumer_project']) AND $preferences['access']['consumer_project']==0) {
			//do not show consumer projects for this user
			unset($data_consumer['consumer']);
		}
		elseif (isset($preferences['access']['m2m_project']) AND $preferences['access']['m2m_project']==0) {
			//do not show m2m projects for this user
			unset($data_consumer['M2M']);
		}
		
		#$data_ddr_results = app_ddr_assessment_data( null );		
		/**
		* $data_categories_selection
		*/		
		$_sql = "
			SELECT category_id, category_name
			FROM categories
			WHERE selectable_list = ?";

		$sqlParams = ['YES'];
		$sqlParamsType = "s";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$data_categories_selection = array();
		foreach ($rows as $_data) {
			$data_categories_selection[$_data['category_id']] = $_data;
		}
		
		/**
		* Get users / stakeholders
		*/
		$_sql = "
			SELECT 
				u.user_id,
				u.firstname,
				u.lastname,
				u.email,
				u.stakeholder_id,
				u.company,
				r.related_id as vendor_id,
				u.enabled
			FROM users AS u
			LEFT JOIN users_references AS r ON (u.user_id = r.user_id AND ref_type = ?)
			WHERE stakeholder_id > 0
			ORDER BY company, firstname, lastname";

		$sqlParams = ['VENDOR'];
		$sqlParamsType = "s";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$data_users_stakeholders = array();
		foreach ($rows as $_data) {
			$stakeholder_ids = explode(",", $_data['stakeholder_id']);
			foreach ($stakeholder_ids as $_id) {
				$mod_data = $_data;
				$mod_data['stakeholder_id'] = $_id;
				$data_users_stakeholders[$_id][] = $mod_data;
			}
		}
		
		#generate new CSRF token
		create_csrf_token();

		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		# Load module template
		template_load( 'project' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Save/Modify
	 * @return bool
	 */
	private function Save(){
		global $vars, $DB,$DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('index',array( 'do'=>'main' )) );
			return true;
		}
		
		try {
			$validateData = $_POST;

			$isDraftMode = $validateData['draft-mode'] == 'YES';

			$validationRules = [
				[
					'id' => 'consumer',
					'fieldName' => 'Consumer/M2M',
					'rules' => ['/^(|consumer|M2M)$/'],
					'errorMessage' => 'Invalid selection. Can be either consumer or M2M.',
					'mandatory' => !$isDraftMode
				],
				[
					'id' => 'processing_type',
					'fieldName' => 'TELUS Link',
					'rules' => ['/^(|Testing|Documentation Record Only)$/'],
					'errorMessage' => 'Invalid selection. Can be either Testing or Documentation Record Only.',
					'mandatory' => !$isDraftMode
				],
				[
					'id' => 'tier',
					'fieldName' => 'Tier',
					'rules' => ['/^(0|7|8|9)$/'],
					'errorMessage' => 'Invalid selection. Can be either T1, T2 or T3.',
					'mandatory' => !$isDraftMode
				],
				[
					'id' => 'vendor',
					'fieldName' => 'Vendor',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select a valid option from the dropdown menu.',
					'mandatory' => !$isDraftMode
				],
				[
					'id' => 'model_name',
					'fieldName' => 'Model Number',
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
					'mandatory' => !$isDraftMode
				],
				[
					'id' => 'oem_codename',
					'fieldName' => 'OEM Codename',
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
					'mandatory' => !$isDraftMode
				],
				[
					'id' => 'msa',
					'fieldName' => 'MSA Signed',
					'rules' => ['/^(|SIGNED|NOT SIGNED)$/'],
					'errorMessage' => 'Invalid selection. Can be either Signed or Not Signed.',
					'mandatory' => !$isDraftMode
				],
				[
					'id' => 'nda',
					'fieldName' => 'NDA Signed',
					'rules' => ['/^(|SIGNED|NOT SIGNED)$/'],
					'errorMessage' => 'Invalid selection. Can be either Signed or Not Signed.',
					'mandatory' => !$isDraftMode
				],
				[
					'id' => 'platform',
					'fieldName' => 'Platform',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select a valid option from the dropdown menu.',
					'mandatory' => !$isDraftMode
				],
				[
					'id' => 'device_category',
					'fieldName' => 'Device Category',
					'rules' => ['/^(0|1|2|3)$/'],
					'errorMessage' => 'Invalid selection. Can be Standalone, Module or Integration.',
					'mandatory' => !$isDraftMode
				],
				[
					'id' => 'device_type',
					'fieldName' => 'Device Type',
					'rules' => ['/^(0|Not Applicable|Handheld|Notebook|Module|Modem|Tablet|Specialty|MIK|SmartHub|Smartwatch|WHP)$/'],
					'errorMessage' => 'Invalid selection. Please select a valid option from the dropdown menu.',
					'mandatory' => !$isDraftMode
				],
				[
					'id' => 'project_type',
					'fieldName' => 'Project Type',
					'rules' => ['/^(0|1|2)$/'],
					'errorMessage' => 'Invalid selection. Can be NEW or Maintenance LOAD.',
					'mandatory' => !$isDraftMode
				],
				[
					'id' => 'release_type',
					'fieldName' => 'Release Type',
					'rules' => ['/^(Not Applicable|Bug Fix-MR|OS-MR|SMR|MR-VoLTE Enablement|MR-Technology Enablement|MR-Out Of Box)$/'],
					'errorMessage' => 'Invalid selection. Please select a valid option from the dropdown menu.',
					'mandatory' => !$isDraftMode
				],
				[
					'id' => 'details',
					'fieldName' => 'Project Details',
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
					'mandatory' => !$isDraftMode
				],
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			// Custom Validations
			if(!$isDraftMode) {
				// Check if at least one brand is selected
				if(!isset($validateData['apn-TELUS']) && !isset($validateData['apn-TELUS']) && !isset($validateData['apn-TELUS'])) {
					$validator->addError('Brand', 'Brand', 'Please select at least one brand');
				}
				// Check if TA Date is selected
				$bandsArray = ['TELUS', 'Koodo', 'PublicMobile'];
				foreach($bandsArray as $brand) {
					if(isset($validateData["apn-{$brand}"]) && (!isset($validateData["ta_date-{$brand}"]) || empty($validateData["ta_date-{$brand}"]))) {
						$validator->addError("Brand - {$brand}", "Brand - {$brand}", "Please select the Expected TA Date for {$brand}");
					}
				}

				// Check stakeholders
				if(isset($validateData['device_category']) && !empty($validateData['device_category'])) {
					$stakeholdersArr = $validateData['device_category'] == '1'? [['id' => 'stakeholders_1', 'name' => 'Vendor Prime'], ['id' => 'stakeholders_2', 'name' => 'PD Acquisition Prime'], ['id' => 'stakeholders_3', 'name' => 'PD Realization Prime']] : [['id' => 'stakeholders_1', 'name' => 'Vendor Prime']];
				
					foreach($stakeholdersArr as $stakeholder) {
						if(!isset($validateData[$stakeholder['id']])) {
							$validator->addError("Stakeholder - {$stakeholder['name']}", "Stakeholder - {$stakeholder['name']}", "Please select at least one stakeholder from the list.");
						}
					}
				}
			}

			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('project',array( 'do'=>'main' )) );
				return true;
			}
		} catch (Exception $e) {
			$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage("Internal Server Error");
				
				html_send_header( http_get_link('project',array( 'do'=>'main' )) );
				return true;
		}

		// SET DEFAULTS
		if($vars['device_type'] == "0") {
			$vars['device_type'] = "Not Applicable";
		}

		$_message = '';
		$_success = true;
		$_return = _PAGE_MAIN;
		$_sql_limit = 1;
		$_sql_where = '';
		$_preferences = '';
		$_is_draft = ( http_get_var(_Q_VAR_TASK)==='submit' ) ? false : true;
		$_http_qry_str = array( 
			_Q_VAR_PAGE=>(int)http_get_var(_Q_VAR_PAGE),
			_Q_VAR_ORDER=>(string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX=>(string)http_get_var(_Q_VAR_SEARCHBOX)
		);		
		/*QUICK HACK FOR SUPPORITNG OLD TEMPLATES (TELUS)*/
		for( $_j=1; $_j<=20; $_j++ )
		{
			if( http_get_var('stk_name_' . $_j) )
			{
				$_stk[$_j] = http_get_var('stk_name_' . $_j);
			}
			if( http_get_var('stakeholders_' . $_j) )
			{
				$_stk[$_j] = http_get_var('stakeholders_' . $_j);
			}
		}
		http_set_var('stakeholders', $_stk);
		/*QUICK HACK FOR SUPPORITNG OLD TEMPLATES (TELUS)*/		
		# Transform necessary data
		# Data array
		$validate = array(
			//array('s','project_name','Project Name information is missing'),
			array('n','vendor','Vendor information is missing'),
			array('s','model_name','Model Name information is missing'),
			array('s','oem_codename','OEM Codename information is missing'),
			array('s','msa','MSA information is missing'),
			array('s','nda','NDA information is missing'),
			array('n','project_type','Type of Project information is missing'),
			array('s','device_type','Device Type information is missing'),
			array('n','platform','Platform information is missing'),
			array('s','apn','APN information is missing'),
			array('s','ta_date','Expected TA Date information is missing'),			
			array('y','ta_date','Expected TA Date information is missing'),			
			array('n','tier','Tier information is missing'),			
			array('s','brand','Brand information is missing'),
			array('s','details','Project Details information is missing')
			//array('s','release_type','Release Type information is missing')
		);
		# Stack more validations depending on tier
		$_val_tiers = array(
			1 => 'FULL',
			2 => 'FULL-DO',
			3 => 'PT-VAS',
			4 => 'PT-DO',
			5 => 'SFN',
			6 => 'SIM'
		);
		
		switch( (int)http_get_var('tier') )
		{
			case( 1 ):
				unset( $validate[ 12 ],$validate[ 6 ],$validate[ 15 ] );
			break;
			case( 2 ):
				unset( $validate[ 15 ] );
			break;
			case( 3 ):
				unset( $validate[ 12 ],$validate[ 6 ] );
			break;
			case( 4 ):
				//
			break;
			case( 5 ):
				unset( $validate[ 12 ],$validate[ 6 ] );
			break;
			case( 6 ):
				unset( $validate[ 1 ], $validate[ 2 ], $validate[ 12 ],$validate[ 6 ], $validate[ 8 ],$validate[ 15 ] );
			break;
		}		
		/** 
		* Stakeholders info.
		* Get all the stakeholders and validate if they are valid based on the selected vendor
		*/
		$stakeholdersList = http_get_var('stakeholders');
		if($stakeholdersList && is_array($stakeholdersList)) {
			$stakeholders = array_values($stakeholdersList);
			$placeholders = implode(',', array_fill(0, count($stakeholders), '?'));

			$_sql = "
				SELECT user_id, related_id as vendor_id
				FROM users_references
				WHERE user_id IN ($placeholders) 
				AND ref_type = ?";

			$sqlParams = array_merge(
				array_map('intval', $stakeholders),
				['VENDOR']
			);
			$sqlParamsType = str_repeat('i', count($stakeholders)) . 's';

			$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			$rows = $result->findAll();

			foreach ($rows as $_data) {
				if (isset($_data['vendor_id']) && 
					(int)$_data['vendor_id'] != 0 && 
					(int)http_get_var('vendor') != $_data['vendor_id']) {
					
					$_success = false;
					$validate[] = array('n', 'just_a_dummy_error', 'You selected an invalid vendor from the list.');
					if ($_is_draft) {
						$_message = string_get_word('You selected an invalid vendor from the list');
						$_return = _PAGE_FORM;
					}
				}
			}
		}
		

		# Validate http post data only if we are submitting.. override if we are saving a draft
		if( !$_is_draft )
		{
			if ( !http_validate_data( $validate ) ){
				$_message = $Session->GetMessage();
				$_success = false;
				$_return = _PAGE_FORM;
			}
		}
		/**
		* "Hard code" the project name
		*/
		http_set_var('project_name', http_get_var('oem_codename') );
		#
		/*
		if( $_success ){
			#Check if a project already exists
			if( $_message = $this->CheckExists( $this->action ) ){				
				$_success = false;
				$_return = _PAGE_FORM;
			}
		}*/		
		#Get selected items
		if( $_success ){
		$_item_values = array();
		$_items = http_get_var('items');
			foreach( $_items as $_item_id ){
				$_item = array_filter(http_get_var( 'info',array( $_item_id ) ));
				//if( count($_item)>0 )
					$_item_values[ $_item_id ] = $_item;
			}
		}	
		/**
		* Get which categories were chosen for the template
		* DISABLED, ALL CATS ARE PUSHED!
		*/	
		$_data_categories_selection = array();
		if( $_success ){	
			
			if( is_array( http_get_var('category_add') ) )
			{
				foreach( http_get_var('category_add') as $_id ){
					$_data_categories_selection[] = (int)$_id;
				}
			}
			# Get pushed categories
			$_sql = "
				SELECT category_id, category_name
				FROM categories
				WHERE selectable_list = ?";

			$sqlParams = ['PUSH'];
			$sqlParamsType = "s";

			$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			$rows = $result->findAll();

			$_data_categories_selection = array();
			foreach ($rows as $_data) {
				$_data_categories_selection[] = (int)$_data['category_id'];
			}
			
		}
		#
		if( $_success ){
			#Get values for keywords
			$data_vendor = 	app_vendors_data( (int)http_get_var('vendor') );
			$data_msa = app_msa_data( (string)http_get_var('msa') );
			$data_nda = app_nda_data( (string)http_get_var('nda') );
			$data_project_type = app_project_type_data( (int)http_get_var('project_type') );
			$data_platform = app_platforms_data( (int)http_get_var('platform') );
			$data_device_category = app_device_category_data( (int)http_get_var('device_category') );
			$_data_apn = http_get_var('apn');
			#set apn to 0 by default if no apn data is being selected when saving a draft
			if ($_is_draft AND http_get_var('apn')==null) {
				$_data_apn = '0';
			}
			$apn_ids = explode(',', str_replace("::", ",", $_data_apn));
			$placeholders = implode(',', array_fill(0, count($apn_ids), '?'));

			$where_clause = [
				'query' => "p.apn_id IN ({$placeholders})",
				'queryParams' => $apn_ids,
				'queryParamsType' => str_repeat('s', count($apn_ids)) 
			];

			$data_apn = app_apns_data( null, $where_clause);
			$data_tier = app_tiers_data( (int)http_get_var('tier') );
			$data_multibrand = (http_get_var('multibrand')=="YES")?'Multi-Brand':'';
			#			
			#prepare multibrand items
			#Brand
			# convert brands into 'display_name' for keywords
			$data_brands = app_brands_data( null );
			$selected_brands = explode("::",http_get_var('brand'));
			$selected_brands_supported = explode("::",http_get_var('brandSupported'));
			$selected_brands = array_merge($selected_brands,$selected_brands_supported);
			$selected_brands = array_unique($selected_brands);
			$_data_brand = '';
			foreach ($selected_brands AS $_brand) {
				$_data_brand .= $data_brands[$_brand]['display_name'].' ';
			}			
			#apn
			$_data_apn = '';
			foreach($data_apn AS $_id => $_data){
				$_data_apn .= ' '.$_data['apn_name'];
			}
			$_data_apn = substr($_data_apn, 1);

			$_keywords = array(
				(string)http_get_var('project_name'),
				(string)http_get_var('model_name'),
				(string)http_get_var('model_number'),
				(string)http_get_var('oem_codename'),				
				(string)http_get_var('msa'),
				(string)http_get_var('nda'),
				(string)http_get_var('consumer'),
				(string)http_get_var('certification_reuse'),
				(string)$_data_brand,
				(string)http_get_var('release_type'),
				(string)http_get_var('device_type'),
				(string)$data_vendor['vendor_name'],
				(string)$data_project_type['name'],
				(string)$data_platform['app_platform_name'],
				(string)$data_device_category['device_category_name'],
				(string)$_data_apn,
				(string)$data_tier['tier_name'],
				(string)$data_multibrand
			);
			#
			$_percentage_completion = array( 'device_specification'=>0 , 'scope_matrix'=>0 );
			$_project_preferences = array( 'categories' => $_data_categories_selection );
			
			# store apn and ta_date according to multibrand value
			$_data_apn = (count($selected_brands_supported)>1)?'': http_get_var('apn');
			$_data_mb_apn = (count($selected_brands_supported)==1)?'': http_get_var('apn');
			$_data_ta_date = (http_get_var('multibrand')=='YES')?'': http_get_var('ta_date');
			$_data_mb_ta_date= (http_get_var('multibrand')!='YES')?'': http_get_var('ta_date');
			
			#Prepare for database
			$_sql_ary = array(
				'project_name'			=> (string)http_get_var('project_name'),
				'vendor_id'				=> (int)http_get_var('vendor'),
				'submitter_id'			=> (int)$Session->user['U_USER_ID'],
				'model_name'			=> (string)http_get_var('model_name'),
				'model_number'			=> (string)http_get_var('model_number'),
				'oem_codename'			=> (string)http_get_var('oem_codename'),
				'msa'					=> http_get_var('msa') == ""? "NOT SIGNED" : (string)http_get_var('msa'),
				'nda'					=> http_get_var('nda') == ""? "NOT SIGNED" : (string)http_get_var('nda'),
				'consumer'				=> (string)http_get_var('consumer'),
				'project_type_id'		=> (int)http_get_var('project_type'),
				'platform_id'			=> (int)http_get_var('platform'),
				'multibrand' 			=> http_get_var('multibrand') == "" ? "NO" : (string)http_get_var('multibrand'),
				'images'				=> (string)http_get_var('images'),
				'apn_id'				=> (int)$_data_apn,
				'mb_apn_id'				=> (string)$_data_mb_apn,
				'expected_date'			=> empty($_data_ta_date)? null : (string)$_data_ta_date,
				'mb_expected_date'		=> (string)$_data_mb_ta_date,
				'details'				=> (string)http_get_var('details'),
				'tier_id'				=> (int)http_get_var('tier'),	
				'device_category_id'	=> (int)http_get_var('device_category'),
				'device_type'			=> (string)http_get_var('device_type'),				
				'release_type'			=> (string)http_get_var('release_type'),				
				'certification_reuse'	=> empty(http_get_var('certification_reuse'))? null : (string)http_get_var('certification_reuse'),				
				'brand'					=> (string)http_get_var('brand'),	
				'brand_supported'		=> (string)http_get_var('brandSupported'),	
				'ddr_id'				=> (int)http_get_var('ddr'),
				'submission_date'		=> date_get_current(),
				'revision_date'			=> date_get_current(),				
				'date_added'			=> date_get_current(true),
				'date_modified'			=> date_get_current(true),
				'modified_by'			=> (int)$Session->user['U_USER_ID'],
				'owner_id'				=> (int)$Session->user['U_USER_ID'],								
				//'workflow' 			=> (int)$_workflow,				
				'parent_id' 			=> (int)$_parent_id,
				'keywords' 				=> (string)db_create_keywords( $_keywords, 1 ),
				'is_enabled'			=> 1,
				'locked'				=> 0,
				'status'				=> 'OPEN',
				'workflow'				=> ( ( $_is_draft ) ? 8 : 8 ),
				'draft'					=> ( ( $_is_draft ) ? 1 : 0 ),
				'percentage_completion'	=> (string)json_encode( $_percentage_completion ),
				'system_preferences'	=> (string)json_encode( $_project_preferences ),
				'release_id'			=> 1,				
				//'submission_date'	=> (string)http_get_var('submission_date'),
				//'revision_date'		=> (string)http_get_var('last_revision_date'),
				'processing_type'			=> (string)http_get_var("processing_type"),		
			);
			
			#fix details for firefox 
			$_sql_ary['details'] = str_replace("\r","",str_replace("\n","",$_sql_ary['details']));

			# remove slashes if magic quote is on
			//if (get_magic_quotes_gpc()) {
				$_sql_ary['details'] = stripslashes(trim($_sql_ary['details']));
			//}

			#
			if( $this->action==_Q_ACT_SAVE ){
				#Push more data to sql array
				#Run SQL query
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "projects", $_sql_ary);

				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);
				#
				$_project_id = $DB_SECURE->getLastInsertId();

				$_message = sprintf( string_get_word( 'Your project %s has been added.'),http_get_var('project_name') );
			}
			/** 
			* Stakeholders info.
			* Get users defined as stakeholders to save readable data
			*/			
			$_sql_ary = array();
			$_to_stakeholders = array();
			$stakeholdersValue = !empty(http_get_var('stakeholders'))? http_get_var('stakeholders') : [];
			$_sql_where = $DB_old->sql_in_set( 'u.user_id' , array_values( $stakeholdersValue ), false, true );
			$where_clause = $DB_old->sql_in_set_secure( 'u.user_id' , array_values( $stakeholdersValue ), false, true );
			
			$_users_stakeholders = app_users_data( null, $where_clause );
			
			foreach($stakeholdersValue AS $_stakeholder_label_id => $_stakeholder_user_id) {
				$_sql_ary[] = array(
					'label_id' 	=> (int)$_stakeholder_label_id,
					'project_id'=> (int)$_project_id,
					'name'			=> (string)$_users_stakeholders[$_stakeholder_user_id]['fullname'],
					'email'			=> (string)$_users_stakeholders[$_stakeholder_user_id][ 'email' ],
					'user_id'		=> (int)$_stakeholder_user_id,
					'date_added'=> date_get_current( true )
				);
				
				/* this block will control what stakeholder will receive project creation email notifications
				#email notification to PD-A (2), PD-R (3), TS Program Manager (7)
				$_email_stakeholder_group = array(2,3,7);
				if (in_array($_stakeholder_label_id,$_email_stakeholder_group)) {
					$_to[] = $_users_stakeholders[$_stakeholder_user_id][ 'email' ];
					$_to_names[] = $_users_stakeholders[$_stakeholder_user_id]['fullname'];
				}
				*/
			}
			#Database include (stakeholders)
			$_sql = "DELETE FROM projects_stakeholders WHERE project_id = ?";
			$sqlParams = [(int)$_project_id];
			$sqlParamsType = "i";

			$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);

			foreach ($_sql_ary as $ary) {
				if (!is_array($ary)) {
					return false;
				}
				
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "projects_stakeholders", $ary);
				
				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);
			}

			#end values table
			#Rebuild tables
			sql_rebuild_tables( array( 'projects','projects_values' ) );
			
		}		
		#Unset
		#Audit
		$_audit = array(
			(string)http_get_var('project_name'),
			(string)http_get_var('model_name'),
			(string)http_get_var('oem_codename'),
			$data_vendor['vendor_name']
		);
		system_set_audit( string_get_word( 'Added new project' ), $_audit );
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Main();
			else
				html_send_header( http_get_link('index',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	* Gets the data for importing project data (or cloning)
	*/
	function GetData()
	{
		global $DB, $Session, $preferences;
		/**
		* Search related projects for import...
		* Must be: Same vendor, same platform, same tier, have access to it
		*/ 
		$whereArray = [
			'query' => "",
			'queryParams' => [],
			'queryParamsType' => ""
		];
		#Get projects based on permission
		if( (bool)$preferences['group_preferences']['projects']['show_all'] )
		{
			$_sql_where	= '';
		}else{
			$_sql_where	= ' ( p.project_id IN ( SELECT project_id FROM projects_stakeholders WHERE user_id = ' . (int)$Session->user['U_USER_ID'] . '  ) OR p.project_id IN ( SELECT project_id FROM projects WHERE owner_id = ' . (int)$Session->user['U_USER_ID'] . '  ) ) ';

			$whereArray['query'] .= ' ( p.project_id IN (SELECT project_id FROM projects_stakeholders WHERE user_id =?) OR p.project_id IN (SELECT project_id FROM projects WHERE owner_id=?)) ';
			$whereArray['queryParams'] = array_merge($whereArray['queryParams'], [(int)$Session->user['U_USER_ID'], (int)$Session->user['U_USER_ID']]);
			$whereArray['queryParamsType'] .= "ii";
		}
		#Filter tiers based on group access
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'p.project_id =  ' . (int)http_get_var('id');

		$whereArray['query'] .= ($whereArray['query']? ' AND ' : '') . 'p.project_id=?';
		$whereArray['queryParams'][] = (int)http_get_var('id');
		$whereArray['queryParamsType'] .= "i";


		#
		$_sql_sort 		= 'project_name';
		$_sql_offset 	= 0;
		$_sql_limit 	= 0;
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);				
		$_rs_data_project = app_projects_data( (int)http_get_var('id'),$whereArray,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );	
		# Get items
		$_sql_where	= ' enabled = 1 AND pitem.item_id > 0 AND pitem.tab = \'Device SPecification\' AND i.tiers & ' . (int)$_rs_data_project['bits'] . ' AND i.platforms & ' . (int)$_rs_data_project['platform_bits'];

		$whereArray = [
			'query' => ' enabled = ? AND pitem.item_id > ? AND pitem.tab = ? AND i.tiers & ? AND i.platforms & ?',
			'queryParams' => [1,0, 'Device SPecification', (int)$_rs_data_project['bits'], (int)$_rs_data_project['platform_bits']],
			'queryParamsType' => 'iisii'
		];

		$_sql_sort 	= 'c.tab_order,c.category_order,i.item_order';		
		$_sql_limit = 0;
		$_fields = 'i.item_id, pitem.item_id AS project_item_id,pitem.description AS project_description,pitem.item_properties AS project_item_properties';
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$data_categories_items = app_projects_items_data( (int)http_get_var('id'),$whereArray,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset, 0, $_fields );
		$_message = 'Returned';
		http_json_return($_success,$_message, array( 'data' => json_encode( $data_categories_items ) ) );
	}
}
?>