<?php
/**
* @version $Id: class.charter.php 468 2022-11-23 02:35:09Z x119808 $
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
class Charter{		
	/**
	 * 
	 * @var array
	 */
	var	$import_fields = array(
		1 => 'item_id',
		2 => 'category',
		3 => 'item_name',
		4 => 'description',
		5 => 'imported_value',
		6 => 'comment'
	);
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
				$this->Save();
			break;
			case('save-continue'):
				$this->Save();
			break;
			case('pcv-bulk-verification'):
				$this->PCVBulkVerification();
			break;			
			case('pcv-batch-verification'):
				$this->PCVBatchVerification();
			break;
			case('clone'):
				$this->CloneProject();
			break;
			case('follow_up'):
				$this->SendNotificationToOEM();
			break;
			case('upload'):
				$this->Upload();
			break;
			case('access'):
				$this->UserAccess();
			break;
			case('access_save'):
				$this->UserAccessSave();
			break;
			case('close'):
				$this->CloseProject();
			break;
			case('data_verification'):
				$this->DataVerification();
			break;
			case('audit_data'):
				$this->AuditData();
			break;
			case('bulk_backfill'):
				$this->BulkBackfill();
			break;
			case('apply_backfill'):
				$this->ApplyBulkBackfill();
			break;
			case('import'):
				$this->ImportDeviceSpecs();
			break;
			case('save_import'):
				$this->Import();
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
		//global $dbconfig_asbuilt;
		global $message,$Session,$DB,$DB_SECURE,$DB_old,$hiddens,$preferences;
		global $data_project,$data_tabs,$data_categories_items,$data_stakeholders,$data_auto_log_items,$data_auto_pcv_items,$data_device_family,$data_acc_items,$data_negative_log_items,$data_negative_test_items;
		global $data_vendor,$data_msa,$data_nda,$data_consumer,$data_project_type,$data_platform,$data_apn,$data_tier;
		global $data_cr,$data_device_category,$data_device_type,$data_brands,$data_mr_release_type,$data_releases;
		global $data_users_stakeholders;
		global $data_history,$data_ic_approval_bands, $data_lte_bands_items,$data_nr_bands_items,$data_ca_combos,$data_endc_combos,$data_endc_roam_combos,$data_saDL_combos;
		#user tab permission
		$_user_tab_permission = app_tabs_user_permission( (int)$Session->user['U_USER_ID'] );
		$_summary_read_only = ( $_user_tab_permission[ 'Summary' ]['mode'] === 'RO' );
		//$_project_details_write = ($_user_tab_permission[ 'Asbuilt Project' ]['mode']==='RW');
		$_vendor_prime_write = ($_user_tab_permission[ 'Vendor Prime' ]['mode']==='RW');
		unset($_user_tab_permission);

		try {
			$validateData = array_merge($_GET);

			$validationRules = [
				[
					'id' => 'id',
					'rules' => ['numeric']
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

		#check if has audit permissions
		if(isset($preferences['group_preferences']['projects']['audit_data'])){
			$_has_audit_permissions = ($preferences['group_preferences']['projects']['audit_data'] == 'RW' || $preferences['group_preferences']['projects']['audit_data'] == 'RO') ? true : false;
		}

		#
		$_project_id = (int)http_get_var(_Q_VAR_ID);		
		# Get selected project
		$_rs_data_project = app_projects_data( $_project_id );

		# Fields default values		
		http_set_vars( $data_project,
			array(
				'project_id'		=> $_rs_data_project['project_id'],
				'project_name'	=> $_rs_data_project['project_name'],
				'vendor' 				=> $_rs_data_project['vendor_id'],
				'model_name' 		=> $_rs_data_project['model_name'],
				'model_data_verification_status'	=> $_rs_data_project['model_data_verification_status'],
				'model_data_verification_user_id'	=> $_rs_data_project['model_data_verification_user_id'],
				'model_data_verification_date'	=> $_rs_data_project['model_data_verification_date'],
				'model_data_verification_history'	=> $_rs_data_project['model_data_verification_history'],
				'oem_codename' 	=> $_rs_data_project['oem_codename'],
				'msa' 					=> $_rs_data_project['msa'],
				'nda' 					=> $_rs_data_project['nda'],
				'consumer'				=> $_rs_data_project['consumer'],
				'project_type' 	=> $_rs_data_project['project_type_id'],
				'platform' 			=> $_rs_data_project['platform_id'],
				'apn' 					=> $_rs_data_project['apn_id'],
				'mb_apn' 					=> $_rs_data_project['mb_apn_id'],
				'ta_date' 			=> ( $_rs_data_project['expected_date'] == '0000-00-00' ) ? '' : $_rs_data_project['expected_date'] ,
				'tier' 					=> $_rs_data_project['tier_id'],
				'device_category'		=> $_rs_data_project['device_category_id'],
				'multibrand' 		=> $_rs_data_project['multibrand'],
				'device_type' 	=> $_rs_data_project['device_type'],
				'release_type' 	=> $_rs_data_project['release_type'],
				'brand' 				=> $_rs_data_project['brand'],
				'brand_supported'		=> $_rs_data_project['brand_supported'],
				'ddr' 					=> $_rs_data_project['ddr_id'],
				'details' 			=> $_rs_data_project['details'],
				'certification_reuse' => $_rs_data_project['certification_reuse'],
				'status_name' 	=> $_rs_data_project['status'],
				'tier_name' 		=> $_rs_data_project['tier_name'],
				'draft' 				=> $_rs_data_project['draft'],
				'locked' 				=> $_rs_data_project['locked'],
				'closed' 				=> $_rs_data_project['closed'],
				//'asbuilt_project_id'	=> $_rs_data_project['asbuilt_project_id'],
				'processing_type'			=> $_rs_data_project['processing_type']
				)
			);
		#summary tab audit results
		$data_project['summary_tab_audit_results'] = $_rs_data_project['summary_tab_audit_results'];
		#extract brand into array
		$data_project['brand'] = explode("::",$_rs_data_project['brand']);
		if($_rs_data_project['brand_supported']==null OR $_rs_data_project['brand_supported']=='')
			$data_project['brandSupported'] = $data_project['brand'];
		else
			$data_project['brandSupported'] = explode("::",$_rs_data_project['brand_supported']);
			
		#extract ta date
		if ($data_project['multibrand'] == "YES") {
			$data_project['ta_date'] = explode("::",$_rs_data_project['mb_expected_date']);
		}
		else {
			$data_project['ta_date'] = explode("::",$_rs_data_project['expected_date']);
		}
		#extract apn
		if (count($data_project['brandSupported']) > 1) {
			$data_project['apn'] = explode("::",$_rs_data_project['mb_apn_id']);
		}
		else {
			$data_project['apn'] = explode("::",$_rs_data_project['apn_id']);
		}

		# Fixed data
		$data_project['tier_id'] = $_rs_data_project['tier_id'];
		$data_project['bits'] = $_rs_data_project['bits'];
		$data_project['workflow'] = $_rs_data_project['workflow'];			
		$data_project['release_id'] = $_rs_data_project['release_id'];			
		$data_project['parent_id'] = $_rs_data_project['parent_id'];			
		$data_project['preferences'] = json_decode( $_rs_data_project['system_preferences'], true );		
		$data_project['device_spec_selection'] = $data_project['preferences']['categories'];
		$data_project['extras'] = json_decode( $_rs_data_project['extras'], true );
		
		# Get items
		$_sql_where	= ' (enabled = 1 AND ( i.tiers & ' . (int)$_rs_data_project['bits'] . ' AND i.platforms & ' . (int)$_rs_data_project['platform_bits'];
		$whereArray = [
			'query' => '(enabled = 1 AND ( i.tiers & ? AND i.platforms & ?',
			'queryParams' => [(int)$_rs_data_project['bits'], (int)$_rs_data_project['platform_bits']],
			'queryParamsType' => "ii"
		];
		#do we have a device_category selected? if yes, we filter the items by device_category as well
		if (isset($_rs_data_project['device_category_bits'])) {
			$_sql_where	.=' AND i.device_categories & '. (int)$_rs_data_project['device_category_bits'];

			$whereArray['query'] .= " AND i.device_categories & ?";
			$whereArray['queryParams'][] = (int)$_rs_data_project['device_category_bits'];
			$whereArray['queryParamsType'] .= "i";
		}
		
		unset($_rs_data_project);
		
		# if this is Launch release, we want to exclude items mr_only=1
		if ($data_project['project_type']==1) {
			$_sql_where .= ' AND mr_only=0';
			$whereArray['query'] .= ' AND mr_only=?';
			$whereArray['queryParams'][] = 0;
			$whereArray['queryParamsType'] .= "i";
		}
		$_sql_where .=') ) OR (pitem.project_id='. $_project_id .' AND pitem.item_id=i.item_id )';
		
		$whereArray['query'] .= ') ) OR (pitem.project_id=? AND pitem.item_id=i.item_id )';
		$whereArray['queryParams'][] = $_project_id;
		$whereArray['queryParamsType'] .= "i";
		
		$_sql_sort 	= 'c.tab_order,c.category_order,i.item_order';		
		#		
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
			
		$_fields = '
			c.category_id,
			c.`category_name`,
			c.`properties` AS category_properties,
			c.`tab`,
			c.`tab_order` ,
			i.item_id, 
			i.item_name,
			i.description AS item_description,
			i.properties AS item_properties,
			i.mandatory,
			i.data_verification,
			i.audit_data_verification,
			pitem.data_verification_status,
			pitem.data_verification_user_id,
			pitem.data_verification_date,
			pitem.data_verification_history,
			pitem.`tab` AS project_tab,
			pitem.item_id AS project_item_id, 
			pitem.description AS project_description,
			pitem.date_added';
		
		$data_categories_items = app_projects_items_data( $_project_id,$whereArray,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,0,$_fields );

		#list of items that can be auto-PC-V
		$data_auto_pcv_items = array (
			930 	=> 1212,
			1192 	=> 1213,
			1193 	=> 1214,
			1209 	=> 1215,
			1116 	=> 1216,
			16 		=> 1217,
			17		=> 1218,
			18		=> 1219,
			1207	=> 1221,
			1210	=> 1222,
			928		=> 1204,
			1205	=> 1205,
			1206	=> 1206,
			1239	=> 1236,
			1248	=> 1249,
			1256	=> '256QAM UL',
		);
		
		#list of negative test items and the expected result
		$data_negative_test_items = array (
			1262	=> 'No',
		);
		
		#list of items under each ACC sub-category
		$data_acc_items = array(
			105 => array(	//category ID
				'item_id'	=> array(
					947,
					961,
					946,
					945,
					1179,
					953,
					1178
				),
				'items_arr' => array(),
				'passed_items'	=> 0,
				'blank_items'	=> 0
			),
			99 	=> array(
				'item_id' => array (
					977,
					970,
					971,
					1180,
					980,
					1181,
					969,
					1231,
					1232,
					1234,
					959
				),
				'items_arr' => array(),
				'passed_items'	=> 0,
				'blank_items'	=> 0
			),
			103	=> array(
				'item_id' => array(
					1186,
					983,
					1227,
					954,
					1230,
					1188,
					1233,
					1187,
					1191,
					981,
					1185
				),
				'items_arr' => array(),
				'passed_items'	=> 0,
				'blank_items'	=> 0
			),
			104	=> array(
				'item_id' => array(
					1228,
					1229,
					990,
					991,
					992,
					988
				),
				'items_arr' => array(),
				'passed_items'	=> 0,
				'blank_items'	=> 0
			)
		);
		
		foreach( $data_categories_items as $_data => $_item ){
			#if this item is under log item list, save it
			if (in_array($_item['item_id'],$data_auto_pcv_items)) {
			
				$data_auto_log_items[$_item['item_id']] = array(
					'project_description'	=> $_item['project_description'],
					'item_properties'		=> $_item['item_properties'],
				);				
			}
			#if this item is under negative test item list, save it
			if (isset($data_negative_test_items[$_item['item_id']])) {
				$data_negative_log_items[$_item['item_id']] = $_item;
			}
			#if this item is under acc, save it
			if (isset($data_acc_items[$_item['category_id']]) AND in_array($_item['item_id'],$data_acc_items[$_item['category_id']]['item_id'])) {
				$_cat_id = $_item['category_id'];
				
				$data_acc_items[$_cat_id]['category_name'] = $_item['category_name'];
				
				//$data_acc_items[$_cat_id]['items_arr'][$_item['item_id']] = $_item;
				$data_acc_items[$_cat_id]['items_arr'][$_item['item_id']] = array (
					'item_name'			=> $_item['item_name'],
					'item_properties'	=> $_item['item_properties'],
					'project_description'	=> $_item['project_description'],
					'project_description'	=> $_item['project_description'],
				);
				
				#did this item pass?  Pass if stored data is "Yes".  
				#OR if this is M-Rating or T-Rating, then M3/M4(#991) or T3/T4(#992)
				$_item_desc = json_decode($_item['project_description'],true);
				if (trim($_item_desc['cols']['col_1']['selected_value'])=="Yes") {
					$data_acc_items[$_cat_id]['passed_items']++;
				}
				elseif(($_item_desc['cols']['col_1']['selected_value']=="M3" OR $_item_desc['cols']['col_1']['selected_value']=="M4") AND $_item['item_id']==991) {
					$data_acc_items[$_cat_id]['passed_items']++;
				}
				elseif(($_item_desc['cols']['col_1']['selected_value']=="T3" OR $_item_desc['cols']['col_1']['selected_value']=="T4") AND $_item['item_id']==992) {
					$data_acc_items[$_cat_id]['passed_items']++;
				}
				elseif(trim($_item_desc['cols']['col_1']['selected_value'])=="") {
					$data_acc_items[$_cat_id]['blank_items']++;
				}
			}
		
			
			$_item_properties = json_decode($_item['item_properties'],true);
			#check if Carrier Aggregation item captured proper value.  if not, clear the saved data
			if ($_item_properties['col_1']['var_type']=='option_ca_bands') {
				if ($_item['project_description'] != '') {
					$_project_description = json_decode($_item['project_description'],true);
					
					#if $_project_description is not an array, we try to json_decode it
					if (!is_array($_project_description['cols']['col_1']['selected_value'])) {
						$_json_test = json_decode($_project_description['cols']['col_1']['selected_value'],true);
						if (json_last_error() != JSON_ERROR_NONE) {
							#reformat selected_value into 'empty selection'
							$_item['project_description'] = '';
						}
					}
					
					//save all CA combos entries.  to display it in frequency band table tab
					#get bands list
					$data_ca_combos['band_list'] = app_get_field_type( $_item_properties['col_1']['source'],$_item_project_description['cols']['col_1']['selected_value'],'array');
					
					#master list
					$_actual_value = array();
					foreach($_project_description['cols']['col_1']['selected_value']['CA_selector'] AS $_id => $_combo) {
						#drop all BW info
						#bw1, bw2, bw3
						$_ca_combo = $_combo;
						unset($_ca_combo['bw1'],$_ca_combo['bw2'],$_ca_combo['bw3']);
						if (!in_array($_ca_combo, $data_ca_combos['master_list'] ?? [])) {
							$data_ca_combos['master_list'][] = $_ca_combo;
						}
						
						$_actual_value[] = $_ca_combo;
					}
					
					//only save item if actual_value is not empty
					if (!empty($_actual_value)) {
						#item list
						$data_ca_combos['item'][$_data] = array(
							'item_name' => $_item['item_name'],
							'actual_value' => $_actual_value,
						);
					}
				}
			}
			elseif ($_item_properties['col_1']['var_type']=='ca_excel') {
				//save all CA combos into $data_ca_combos for bands information tab usage
				if ($_item['project_description'] != '') {
					$_project_description = json_decode($_item['project_description'],true);
					$_json_ca = json_decode($_project_description['cols']['col_1']['selected_value'],true);
					
					if (json_last_error() == JSON_ERROR_NONE) {
						//store all combos into master list
						if (!is_array($data_ca_combos['ca_excel']['master_list'])) {
							$data_ca_combos['ca_excel']['master_list'] = array();
						}

						//do we have proper values? if yes, store them in master list
						if (is_array($_json_ca['CA_128']['combos'])) {
							$data_ca_combos['ca_excel']['master_list'] = array_merge($data_ca_combos['ca_excel']['master_list'],$_json_ca['CA_128']['combos']);
						}
					
						//sort master list
						$data_ca_combos['ca_excel']['master_list'] = sort_ca_combos($data_ca_combos['ca_excel']['master_list']);
						
						//remove duplicated combos
						//#1 remove ca_num and band array first
						foreach($data_ca_combos['ca_excel']['master_list'] AS $_key => $_combo_data) {
							unset($data_ca_combos['ca_excel']['master_list'][$_key]['ca_num']);
						}
						$data_ca_combos['ca_excel']['master_list'] = array_values(array_unique($data_ca_combos['ca_excel']['master_list'] , SORT_REGULAR));
					}
					
					//strip out unncessary data before saving item actual value
					//also, find out max mimo length
					$_item_actual_value = array();
					foreach($_json_ca['CA_128']['combos'] AS $_key => $_combo_data) {
						$_item_actual_value[$_key] = array(
							'ca_config' => $_combo_data['ca_config'],
							'bcs' 		=> $_combo_data['bcs'],
							'direction' => $_combo_data['direction'],
							'pcc' 		=> $_combo_data['pcc'],
							'mimo' 		=> $_combo_data['mimo'],
						);
						
						//check mimo length
						if (count($_combo_data['mimo']) > $data_ca_combos['ca_excel']['max_mimo_length']) {
							$data_ca_combos['ca_excel']['max_mimo_length'] = count($_combo_data['mimo']);
						}
					}
					
					//store item 
					$data_ca_combos['ca_excel']['item'][$_data] = array(
						'item_name' => $_item['item_name'],
						'actual_value' => $_item_actual_value,
					);
				}				
			}
			elseif ($_item_properties['col_1']['var_type']=='endc_excel' AND $_item['item_id']==1250) {
				//save all ENDC combos into $data_endc_combos for bands information tab usage
				if ($_item['project_description'] != '') {
					$_project_description = json_decode($_item['project_description'],true);
					$_json_ca = json_decode($_project_description['cols']['col_1']['selected_value'],true);

					if (json_last_error() == JSON_ERROR_NONE) {
						

						//do we have proper values? if yes, store them in master list
						/*
						if (is_array($_json_ca['ENDC_final'])) {
							$data_endc_combos['endc_excel']['excel_item'] = $_json_ca['ENDC_final'];
						}
						*/
						
						//store all combos into master list
						if (!is_array($data_endc_combos['endc_excel']['master_list'])) {
							$data_endc_combos['endc_excel']['master_list'] = array();
						}
						
						//strip out unncessary data before saving item actual value
						$_item_actual_value = array();
						$_combo_count = 0;
						foreach($_json_ca['ENDC_final'] AS $_key => $_combo_data) {
							foreach($_combo_data['fsc_sets']['fsc_mimo']['fsc_combo'] AS $_fsc_key => $_fsc_data) {
								$_combo_count++;
								
								$_item_actual_value[$_combo_count] = array(
									'combo_count' 	=> $_combo_count,
									'combo_num' 	=> $_combo_data['combo_num'],
									'DL_config' 	=> $_combo_data['DL_config'],
									'UL_config' 	=> $_combo_data['UL_config'],
									'fsc' 			=> $_combo_data['fsc'],
									'bcs'			=> $_combo_data['bcs'],
									'intraband_bcs'	=> $_combo_data['intraband_bcs'],
									'mimo_set' 		=> $_fsc_data['mimo_set'],
									'maxBW_set' 	=> $_fsc_data['maxBW_set'],
								);
								
								
							}
						}
						
						//store formatted value into master list
						$data_endc_combos['endc_excel']['master_list'] = $_item_actual_value;
						
						//also, find out max mimo length
						$data_endc_combos['endc_excel']['max_fsc_mimo_length'] = $_json_ca['final_fsc_mapping']['max_fsc_mimo_length'];
					}					
				}				
			}
			elseif ($_item_properties['col_1']['var_type']=='endc_excel' AND in_array($_item['item_id'],array(1282,1283,1287,1291,1295,1299,1303,1307,1311,1315,1319,1323,1327,1331,1335,1339,1343)) ) { #roaming 
				//save all ENDC combos into $data_endc_roam_combos for bands information tab usage

				if ($_item['project_description'] != '') {
					$_project_description = json_decode($_item['project_description'],true);
					$_json_ca = json_decode($_project_description['cols']['col_1']['selected_value'],true);

					if (json_last_error() == JSON_ERROR_NONE) {
						
	
						//do we have proper values? if yes, store them in master list
						if (is_array($_json_ca['ENDC_final'])) {
							$data_endc_roam_combos[$_item['item_id']]['endc_excel']['excel_item'] = $_json_ca['ENDC_final'];
						}
						else {
							//no value, we skip to next item
							continue;
						}
						
						//store all combos into master list
						if (!is_array($data_endc_roam_combos[$_item['item_id']]['endc_excel']['master_list'])) {
							$data_endc_roam_combos[$_item['item_id']]['endc_excel']['master_list'] = array();
						}
						
						//strip out unncessary data before saving item actual value
						$_item_actual_value = array();
						$_combo_count = 0;
						foreach($_json_ca['ENDC_final'] AS $_key => $_combo_data) {
							foreach($_combo_data['fsc_sets']['fsc_mimo']['fsc_combo'] AS $_fsc_key => $_fsc_data) {
								$_combo_count++;
								
								$_item_actual_value[$_combo_count] = array(
									'combo_count' 	=> $_combo_count,
									'combo_num' 	=> $_combo_data['combo_num'],
									'DL_config' 	=> $_combo_data['DL_config'],
									'UL_config' 	=> $_combo_data['UL_config'],
									'fsc' 			=> $_combo_data['fsc'],
									'bcs'			=> $_combo_data['bcs'],
									'intraband_bcs'	=> $_combo_data['intraband_bcs'],
									'mimo_set' 		=> $_fsc_data['mimo_set'],
									'maxBW_set' 	=> $_fsc_data['maxBW_set'],
								);
								
								
							}
						}
						
						//store formatted value into master list
						$data_endc_roam_combos[$_item['item_id']]['endc_excel']['master_list'] = $_item_actual_value;
						
						//also, find out max mimo length
						$data_endc_roam_combos[$_item['item_id']]['endc_excel']['max_fsc_mimo_length'] = $_json_ca['final_fsc_mapping']['max_fsc_mimo_length'];
						
						//store field name for display purpose 
						$data_endc_roam_combos[$_item['item_id']]['field_name'] = $_item['item_name'];
					}					
				}			
			}
			elseif ($_item_properties['col_1']['var_type']=='endc_excel' AND $_item['item_id']==1278) {
				//save all saDL combos into $data_saDL_combos for bands information tab usage
				if ($_item['project_description'] != '') {
					$_project_description = json_decode($_item['project_description'],true);
					$_json_ca = json_decode($_project_description['cols']['col_1']['selected_value'],true);

					if (json_last_error() == JSON_ERROR_NONE) {
						
						//do we have proper values? if yes, store them in master list
						if (is_array($_json_ca['saDL_final'])) {
							$data_saDL_combos['saDL_excel']['excel_item'] = $_json_ca['saDL_final'];
						}
						
						//store all combos into master list
						if (!is_array($data_saDL_combos['saDL_excel']['master_list'])) {
							$data_saDL_combos['saDL_excel']['master_list'] = array();
						}
						
						//strip out unncessary data before saving item actual value
						$_item_actual_value = array();
						$_combo_count = 0;
						foreach($_json_ca['saDL_final'] AS $_key => $_combo_data) {
							foreach($_combo_data['fsc_sets']['fsc_mimo']['fsc_combo'] AS $_fsc_key => $_fsc_data) {
								$_combo_count++;
								
								$_item_actual_value[$_combo_count] = array(
									'combo_count' 	=> $_combo_count,
									'combo_num' 	=> $_combo_data['combo_num'],
									'DL_config' 	=> $_combo_data['DL_config'],
									'UL_config' 	=> $_combo_data['UL_config'],
									'fsc' 			=> $_combo_data['fsc'],
									'bcs'			=> $_combo_data['bcs'],
									//'intraband_bcs'	=> $_combo_data['intraband_bcs'],
									'mimo_set' 		=> $_fsc_data['mimo_set'],
									'maxBW_set' 	=> $_fsc_data['maxBW_set'],
									'aggBW_set'		=> $_combo_data['aggBW_set'],
								);								
							}
						}
						
						//store formatted value into master list
						$data_saDL_combos['saDL_excel']['master_list'] = $_item_actual_value;
						
						//also, find out max mimo length
						$data_saDL_combos['saDL_excel']['max_fsc_mimo_length'] = $_json_ca['final_fsc_mapping']['max_fsc_mimo_length'];
					}					
				}								
			}
			elseif ($_item['item_name'] == 'IC Approval') { #saved IC Approval selected value if exist
				$_project_description = json_decode($_item['project_description'],true);
				$data_ic_approval_bands = explode(',',$_project_description['cols']['col_1']['selected_value']);
			}
			elseif( $_item_properties['col_1']['var_type']=='option_multiple' AND $_item_properties['col_1']['source']=='bands_lte') {
				$_item_project_description = json_decode($_item['project_description'],true);
				$_selected_value = app_get_field_type( $_item_properties['col_1']['source'],$_item_project_description['cols']['col_1']['selected_value'],'array');
				$_selected_value_3gpp_format = app_get_field_type( 'bands_lte_3gpp_format',$_item_project_description['cols']['col_1']['selected_value'],'array');
				//take out bands that are not selected
				foreach($_selected_value AS $_bit => $_band_name) {
					if (($_item_project_description['cols']['col_1']['selected_value'] & $_bit) != $_bit) {
						unset($_selected_value[$_bit]);
						unset($_selected_value_3gpp_format[$_bit]);
					}
				}
				
				$data_lte_bands_items['item'][$_data] = array(
					'item_name' => str_replace(')',"",str_replace('Frequency Bands - LTE (','',$_item['item_name'])),
					'selected_value' => $_selected_value_3gpp_format,
					'actual_value'	=> $_item_project_description['cols']['col_1']['selected_value'],
				);
				
				//collect all supported bands
				if (!is_array($data_lte_bands_items['master_list'])) {
					$data_lte_bands_items['master_list'] = array();
				}
				
				$data_lte_bands_items['master_list'] = $data_lte_bands_items['master_list'] + $_selected_value;
			}
			elseif( $_item_properties['col_1']['var_type']=='lte_band_excel') {
				$_item_project_description = json_decode($_item['project_description'],true);
				$_selected_value = json_decode($_item_project_description['cols']['col_1']['selected_value'],true);
				
				//update array to use band name number as the key
				$_new_selected_value = array();
				foreach($_selected_value['LTE_bands_final'] AS $_key => $_value) {
					$_band_num = str_replace("B","",$_value['band_name']);
					
					$_new_selected_value[$_band_num] = array(
						'band_name' => $_value['band_name'],
						'mimo'		=> $_value['mimo'],
					);
				}
				
				//store element into data_lte_bands_items
				$data_lte_bands_items['item_excel'][$_data] = array(
					'item_name' => str_replace(')',"",str_replace('LTE Bands Support (','',$_item['item_name'])),
					'selected_value' => $_new_selected_value,
					'actual_value'	=> $_item_project_description['cols']['col_1']['selected_value'],
				);
				
				//are these UE capability anritsu log fields? if yes, let's collect a master list to replace the old #1159 UE Cap old field
				#1204 HOME, #1205 Asia, #1206 Europe
				if (in_array($_data, array(1204,1205,1206,1238))) {
					if (!is_array($data_lte_bands_items['master_list_ue_cap_log'])) {
						$data_lte_bands_items['master_list_ue_cap_log'] = array();
					}
					$data_lte_bands_items['master_list_ue_cap_log'] = $data_lte_bands_items['master_list_ue_cap_log'] + $_new_selected_value;
				}
			}
			elseif( $_item_properties['col_1']['var_type']=='nr_band_excel') {
				$_item_project_description = json_decode($_item['project_description'],true);
				$_selected_value = json_decode($_item_project_description['cols']['col_1']['selected_value'],true);
				
				//update array to use band name number as the key
				$_new_selected_value = array();
				foreach($_selected_value['NR_bands_final'] AS $_key => $_value) {	
					//do we have any bw_dl_tmpl data? if no, we put in an empty array
					if (!empty($_value['bw_dl_tmpl']) ) {
						$_bw_dl_tmpl_arr = $_value['bw_dl_tmpl'];
					}
					else {
						$_bw_dl_tmpl_arr = array (
							0 => array('scs_name' => 'N/A')
						);
					}
				
					$_new_selected_value[$_value['band_name']] = array(
						'band_name' 	=> $_value['band_name'],
						'dss'			=> $_value['dss'],
						'ul_256_qam'	=> $_value['ul_256_qam'],
						'asymetricBCS'	=> $_value['asymetricBCS'],
						'bw_dl_tmpl'	=> $_bw_dl_tmpl_arr
					);
				}

				//store element into data_nr_bands_items
				$data_nr_bands_items['item_excel'][$_data] = array(
					'item_name' => $_item['item_name'],
					'selected_value' => $_new_selected_value,
					'actual_value'	=> $_item_project_description['cols']['col_1']['selected_value'],
				);
				
				//collect all supported bands
				if (!is_array($data_nr_bands_items['master_list'])) {
					$data_nr_bands_items['master_list'] = array();
				}
				
				//we go through the selected list.  we replace all available data on the master list as excel version has dss support data.
				foreach($_new_selected_value AS $_band_id => $_band_data) {
					$data_nr_bands_items['master_list'][$_band_id] = $_band_data;
				}
			}
			elseif( $_item_properties['col_1']['var_type']=='option_multiple_id' AND $_item_properties['col_1']['source']=='bands_nr_id') {
				$_item_project_description = json_decode($_item['project_description'],true);
				$_selected_value = explode(",",$_item_project_description['cols']['col_1']['selected_value']);
				$_all_nr_bands = app_get_field_type( $_item_properties['col_1']['source'],$_item_project_description['cols']['col_1']['selected_value'],'array');

				//take out bands that are not selected
				$_selected_list = array();
				foreach($_all_nr_bands AS $_band_id => $_band_name) {
					if (!in_array($_band_id,$_selected_value)) {
						//unset($_all_nr_bands[$_band_id]);
					}
					else {
						#we only want the band number
						$_formatted_band_name = substr($_band_name,strpos($_band_name,"(")+2);
						$_formatted_band_name = substr($_formatted_band_name,0,strpos($_formatted_band_name,")")-1);
						$_selected_list[$_formatted_band_name] = $_formatted_band_name;
					}
				}
				unset($_all_nr_bands);
				
				$data_nr_bands_items['item'][$_data] = array(
					'item_name' => $_item['item_name'],
					'selected_value' => $_selected_list,
					'actual_value'	=> $_item_project_description['cols']['col_1']['selected_value'],
				);
				
				//collect all supported bands
				if (!is_array($data_nr_bands_items['master_list'])) {
					$data_lte_bands_items['master_list'] = array();
				}
				
				//we go through the selected list, if any of the band not available in master list, we add it in without dss support data and ul 256qam data
				foreach ($_selected_list AS $_band_id => $_band_name) {
					if (!isset($data_nr_bands_items['master_list'][$_band_id])) {
						$data_nr_bands_items['master_list'][$_band_id]=array(
							'band_name'		=> $_band_name,
							'dss'			=> '',
							'ul_256_qam' 	=> '',
							);
					}
				}
			}
			
			$_data_categories_items[ $_item['tab_order'] ][$_item['item_id']] = $_item;			
			/**
			* Get number of items for Device Spec and Scope Matrix
			* This is to control the percentage completion
			*/
			$_items_per_stage['items_per_stage'][ $_item['tab'] ]++;
			$_items_selected_per_stage['items_per_stage'][ $_item['project_tab'] ]++;
			
			/*
			*	If this is #1251, we store the selected parent data in data_device_family array
			*/
			if ($_item['item_id'] ==1251 ) {
				$_pro_desc = json_decode($_item['project_description'],true);
				$data_device_family['parent_id'] = explode(",",$_pro_desc['cols']['col_1']['selected_value']);
				$data_device_family['parent_id'] = $data_device_family['parent_id'][1];
			}
		}
		$data_categories_items = $_data_categories_items;
		unset($_data_categories_items);

		#check if all NR bands from anritsu log supports 256QAM UL
		if (!empty($data_nr_bands_items['item_excel'][1249]['selected_value'] )) {
			$_256QAM_UL_support = 'Supported';
			foreach($data_nr_bands_items['item_excel'][1249]['selected_value'] AS $_band_name => $_band_data) {
				#if one or more brand not supporting 256qam ul, then we don't need to check the rest.  We will mark it as Not Supported
				if ($_band_data['ul_256_qam'] == '') {
					$_256QAM_UL_support = 'Data Not Available';
					break;
				}
				elseif ($_band_data['ul_256_qam'] != 'Supported') {
					$_256QAM_UL_support = 'Not Supported';
					break;
				}
			}
			#save $_256QAM_UL_support value into auto log items array.  (use comment from #1249 as data is extracted from this field)
			$data_auto_log_items['256QAM UL'] = $data_auto_log_items[1249];
			$data_auto_log_items['256QAM UL']['item_id'] = '256QAM UL';
			//modify col_1 selected value to 256QAM UL support value only
			$_pro_desc = json_decode($data_auto_log_items['256QAM UL']['project_description'],true);
			$_pro_desc['cols']['col_1']['selected_value'] = $_256QAM_UL_support;
			$data_auto_log_items['256QAM UL']['project_description'] = json_encode($_pro_desc);
			//remove var_type from 1249 field
			$_pro_prop = json_decode($data_auto_log_items['256QAM UL']['item_properties'],true);
			$_pro_prop['col_1']['var_type'] = '';
			$data_auto_log_items['256QAM UL']['item_properties'] = json_encode($_pro_prop);
		}
		
		#clean up data for Frequency Bands table tab
		//get full list of LTE bands, to fix custom ordering of the final master list
		$_lte_master = app_get_field_type( 'bands_lte_3gpp_format',null,'array');
		$_new_master_list = array();
		foreach($_lte_master AS $_bit => $_name) {
			if (isset($data_lte_bands_items['master_list'][$_bit])) {		
				//update the key into band name
				$_new_master_list[str_replace("B","",$_name)]= array (
					'band_name' => $_name,
				);
			}
		}		
		$data_lte_bands_items['master_list'] = $_new_master_list;
		unset($_new_master_list);
		unset($_lte_master);

		//go through all lte_excel items to build master list with MIMO data
		foreach($data_lte_bands_items['item_excel'] AS $_item_id => $_item_data) {
			foreach($_item_data['selected_value'] AS $_band_num => $_band_data) {				
				//add or update band with MIMO info
				if (!isset($data_lte_bands_items['master_list'][$_band_num]) OR !isset($data_lte_bands_items['master_list'][$_band_num]['mimo'])) {
					$data_lte_bands_items['master_list'][$_band_num] = $_band_data;
				}				
			}
		}
		//sort lte_master list by key
		ksort($data_lte_bands_items['master_list']);

		#
		$_sql = "
			SELECT DISTINCT(tab) as tab, tab_order
			FROM categories
			ORDER BY tab_order";

		$result = $DB_SECURE->query($_sql);
		$rows = $result->findAll();

		foreach ($rows as $_data) {
			if ((bool)$preferences['group_preferences']['tabs'][$_data['tab']][0]) {
				if (!in_array($data_project['tier'], array(1, 2)) && $_data['tab'] == 'Design Package') {
					continue;
				} else {
					$data_tabs[$_data['tab_order']] = $_data['tab'];
				}
			}
		}
		
		#Set stakeholders
		$_sql_where=$_sql_group=$_sql_sort=$_sql_limit=$_sql_offset='';
		$_sql_where="";
		$_sql_sort = 'label_order';
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$data_stakeholders = app_stakeholders_items_data( null,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );
		foreach( $data_stakeholders as $_id => $_data ) {
			#DB data or HTTP post?
			if( ( http_get_var('stk_name_'.$_data['label_id']) ) || ( http_get_var('stk_email_'.$_data['label_id']) ) ){
				$_data['name'] = http_get_var('stk_name_'.$_data['label_id']);
				$_data['email'] = http_get_var('stk_email_'.$_data['label_id']);
			}else{
			
			}
			#decode json to array
			$_data['preferences'] = json_decode( $_data['preferences'],true );
			#
			$data_stakeholders[$_data['label_id']] = $_data;
		}
		
		/**
		* Get users / stakeholders
		*/
		$_where = "u.stakeholder_id>0 OR s.stakeholder_id IS NOT NULL";
		$whereArray = [
			'query' => "u.stakeholder_id > ? OR s.stakeholder_id IS NOT NULL",
			'queryParams' => [0],
			'queryParamsType' => "i"
		];
		if ($_summary_read_only) {
			#if this is a DL, we let him see all vendor primes selections
			if ($_vendor_prime_write) {
				$_where = "s.stakeholder_id IS NOT NULL OR (u.stakeholder_id=1 AND r.related_id=".$data_project['vendor'].')';

				$whereArray = [
					'query' => "s.stakeholder_id IS NOT NULL OR (u.stakeholder_id=? AND r.related_id=?",
					'queryParams' => [1, (int)$data_project['vendor']],
					'queryParamsType' => "ii"
				];
			}
			else {
				$_where = "s.stakeholder_id IS NOT NULL";
				$whereArray = [
					'query' => "s.stakeholder_id IS NOT NULL",
					'queryParams' => [],
					'queryParamsType' => ""
				];
			}
		}

		$_sql = "
			SELECT 
				u.user_id,
				u.firstname,
				u.lastname,
				u.email,
				u.stakeholder_id,
				u.company,
				r.related_id AS vendor_id,
				s.stakeholder_id AS selected_id,
				s.label_id AS prev_stakeholder_id,
				u.enabled
			FROM users AS u
			LEFT JOIN (
				SELECT * 
				FROM projects_stakeholders 
				WHERE project_id = ?
			) AS s ON (u.user_id = s.user_id AND project_id = ?)
			LEFT JOIN users_references AS r ON (u.user_id = r.user_id AND ref_type = 'VENDOR')
			WHERE " . $whereArray['query'] . "
			ORDER BY company, firstname, lastname";

		$sqlParams = array_merge(
			[(int)$_project_id,(int)$_project_id],
			$whereArray['queryParams'],
		);
		$sqlParamsType = "ii" . $whereArray['queryParamsType'];

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
		
		#capture what stakeholder labels are being used
		$_used_stakeholder_labels = array();
		
		foreach ($rows as $_data){
			$stakeholder_ids = explode(",",$_data['stakeholder_id']);
			
			#check if this stakeholder was previously selected
			if ($_data['selected_id']!="") {
				$_used_stakeholder_labels = array_unique(array_merge($_used_stakeholder_labels,$stakeholder_ids));
			}
			
			//check if any previously selected stakeholders has changed stakeholder group, if so, add previous stakeholder group as one of the available choice of stakeholder group.
			
			if ($_data['selected_id']!="" AND !in_array( $_data['prev_stakeholder_id'],$stakeholder_ids)) {
				$stakeholder_ids[] = $_data['prev_stakeholder_id'];
			}
		
			foreach ($stakeholder_ids AS $_id) {
				$mod_data = $_data;
				$mod_data['stakeholder_id'] = $_id;
				if ($_data['prev_stakeholder_id'] == $_id AND $mod_data['selected_id']!='') {
					#previous stakeholder id is current stakeholder_id, we don't need to update the selected_id value
				}
				elseif($data_users_stakeholders[ $_id ][$mod_data['user_id']]['selected_id'] !='') {
					#we already have the selected_id value from previous arounds, keep the value
					$mod_data['selected_id'] = $data_users_stakeholders[ $_id ][$mod_data['user_id']]['selected_id'];
				}
				else {
					#no selected value found
					$mod_data['selected_id'] ='';
				}
			
				$data_users_stakeholders[ $_id ][$mod_data['user_id']] = $mod_data;
			}
		};
		#remove stakeholder_labels that are enabled=0 and not previously selected
		foreach($data_stakeholders AS $_id => $_data) {
			if ($_data['is_enabled']==0 AND !in_array($_id,$_used_stakeholder_labels)) {
				unset($data_stakeholders[$_id]);
			}
		}
		unset($_used_stakeholder_labels);

		/**
		* Calculate PC Completion %
		*/
		$_total_items = (int)$_items_per_stage['items_per_stage'][ 'Device Specification' ];		
		$_total_selected = (int)$_items_selected_per_stage['items_per_stage'][ 'Device Specification' ];
		$data_project['percentage_completion'] = (int)numbers_get_percentage($_total_selected, $_total_items);
				
		# Dropdowns
		$_sql_where=$_sql_group=$_sql_sort=$_sql_limit=$_sql_offset='';
		
		if ($_summary_read_only) {
			$data_vendor[(int)$data_project['vendor']] = app_vendors_data($data_project['vendor'] );
			$data_msa = app_msa_data( $data_project['msa'] );
			$data_nda = app_nda_data( $data_project['nda'] );
			$data_consumer = app_consumer_data( $data_project['consumer'] );
			$data_platform[(int)$data_project['platform']] = app_platforms_data( $data_project['platform'] );
			$data_cr = app_certification_reuse_data( $data_project['certification_reuse'] );
			$data_device_category = app_device_category_data( null);
			$data_project_type = app_project_type_data( $data_project['project_type'] );
			$data_device_type = app_device_type_data( $data_project['device_type'] );
			$data_mr_release_type = app_mr_release_data( $data_project['release_type'] );

			$bands_array = array_merge($data_project['brand'],$data_project['brandSupported']);

			$placeholders = implode(",", array_fill(0, count($bands_array), '?'));
			$whereArray = [
				'query' => "b.brand_name IN($placeholders)", 
				'queryParams' => $bands_array, 
				'queryParamsType' => str_repeat("i", count($bands_array))
			];
			$data_brands = app_brands_data( $whereArray);
			
			if ($data_project['mb_apn']==null OR $data_project['mb_apn']=='') {
				$data_apn[$data_project['apn'][0]] = app_apns_data( $data_project['apn'][0] );
			}
			else {
				$apn_ids = explode(',', str_replace("::", ",", $data_project['mb_apn']));
				$placeholders = implode(',', array_fill(0, count($apn_ids), '?'));

				$where_clause = [
					'query' => "p.apn_id IN ({$placeholders})",
					'queryParams' => $apn_ids,
					'queryParamsType' => str_repeat('s', count($apn_ids)) 
				];
				$data_apn = app_apns_data( null, $where_clause);
			}
			$data_releases[$data_project['release_id']] = app_releases_data( $data_project['release_id'] );
			$data_tier[(int)$data_project['tier']] = app_tiers_data( $data_project['tier'] );
			
		}
		else {
			$data_vendor = app_vendors_data( null,'','','vendor_name',0,0,0,'v.vendor_id,v.vendor_name' );
			$data_msa = app_msa_data( null );
			$data_nda = app_nda_data( null );
			$data_consumer = app_consumer_data( null );
			$data_platform = app_platforms_data( null,'','','',0,0,0,'p.app_platform_id,p.app_platform_name' );
			$data_cr = app_certification_reuse_data( null );
			$data_device_category = app_device_category_data( null );
			$data_project_type = app_project_type_data( null );
			$data_device_type = app_device_type_data( null );
			$data_mr_release_type = app_mr_release_data( null ,$data_project['release_type']);
			$data_brands = app_brands_data( null );
			$data_apn = app_apns_data( null );
			$data_releases = app_releases_data( null );
			$data_tier = app_tiers_data( null, 'enabled=1 or tier_id='.$data_project['tier'] );

			#check consumer/m2m permission for this user
			if (isset($preferences['access']['consumer_project']) AND $preferences['access']['consumer_project']==0 AND $data_project['consumer']!='consumer') {
				//do not show consumer projects for this user
				unset($data_consumer['consumer']);
			}
			elseif (isset($preferences['access']['m2m_project']) AND $preferences['access']['m2m_project']==0 AND $data_project['consumer']!='M2M') {
				//do not show m2m projects for this user
				unset($data_consumer['M2M']);
			}
		}
		
		/*
		*	Do we have a selected Device Family Parent? #1251
		*/
		#we store the list of items that we want to display on the UI
		$data_device_family['table_list_mapping'] = array (
			'release_name'	=> 'Latest Release',
			'status'		=> 'Release Status',
			'vendor_name' 	=> 'Vendor',
			'project_name' 	=> 'Project Name',
			'commercial_name'	=> 'Commercial Name',		
			1132			=> 'Software Version',
			1002			=> 'Embedded Module Vendor',
			1136			=> 'Embedded Module',
			1137			=> 'Module Firmware Version',
			1163			=> 'PTCRB Model Number',
			1252			=> 'PTCRB Request #',
			1177			=> 'Production TAC',
			1133			=> 'SVN',
			1164			=> 'Chipset Make',
			9					=> 'Chipset Model - Baseband',
			10				=> 'Chipset build ID and Version',
			1253			=> 'IC Approval ID',
			930				=> 'Highest LTE Category',
			928				=> 'Frequency Bands - LTE',
			1109			=> 'VoLTE',
			
		);
		
		if (!isset($data_device_family['parent_id'])) {
			#maybe this is parent?
			$data_device_family['parent_id'] = $_project_id;
		}
		
		#is the selected parent_id launch release?
		$_sql = "
			SELECT parent_id
			FROM projects
			WHERE project_id = ?";

		$sqlParams = [(int)$data_device_family['parent_id']];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$_data = $result->findOne();
		$_parent_project_data['parent_id'] = $_data['parent_id'];
		
		#if the parent project is not launch release, we fix the parent_id
		if ($_parent_project_data['parent_id'] > 1) {
			$data_device_family['parent_id'] = $_parent_project_data['parent_id'];
		}
		unset($_parent_project_data);
		
		#we add parent project all releases into the child array for now.
		$_sql = "
			SELECT project_id
			FROM projects
			WHERE parent_id = ? OR project_id = ?";

		$sqlParams = [
			(int)$data_device_family['parent_id'],
			(int)$data_device_family['parent_id']
		];
		$sqlParamsType = "ii";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$_parent_all_releases = array();
		foreach ($rows as $_data) {
			$_parent_all_releases[] = $_data['project_id'];
		}		
		#we save parent project's all releases into child array first
		$data_device_family['child'] = $_parent_all_releases;
		unset($_parent_all_releases);

		#try to find child that matches parent_id, add them to the child array	
		$_sql = "
			SELECT project_id, description
			FROM projects_items
			WHERE item_id = ? 
			AND description LIKE ?";

		$sqlParams = [1251, '%' . $data_device_family['parent_id'] . '%'];
		$sqlParamsType = "is";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$_device_family_parent_items = array();
		foreach ($rows as $_data) {
			$_device_family_parent_items[$_data['project_id']] = array(
				'project_id' => $_data['project_id'],
				'description' => json_decode($_data['description'], true),
			);		
		}

		foreach($_device_family_parent_items AS $_pid => $_iData) {
			#does it match device family parent id?
			$_selected_value = explode(",",$_iData['description']['cols']['col_1']['selected_value']);
			if ($_selected_value[1]==$data_device_family['parent_id'] AND isset($_selected_value[1])) {
				$data_device_family['child'][] = $_pid;
			}
		}	
		unset($_device_family_parent_items);
		
		$placeholders = implode(',', array_fill(0, count($data_device_family['child']), '?'));

		$_sql = "
			SELECT 
				JSON_FAST(i1125.description,'selected_value') AS commercial_name, 
				mr.release_name,
				mr.custom_order AS release_order,
				v.vendor_name,
				p.project_name, 
				p.model_name,
				p.status, 
				p.parent_id,
				p.project_id,
				p.release_id,
				p.*
			FROM projects AS p
			LEFT JOIN info_vendors AS v ON v.vendor_id = p.vendor_id
			LEFT JOIN info_maintenance_releases AS mr ON mr.release_id = p.release_id
			LEFT JOIN projects_items AS i1125 ON i1125.project_id = p.project_id AND i1125.item_id = 1125
			WHERE p.project_id IN ($placeholders)
			ORDER BY project_name, release_id DESC";
	
		$sqlParams = array_map('intval', $data_device_family['child']);
		$sqlParamsType = str_repeat('i', count($data_device_family['child']));
	
		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
		
		#we go through all child and pull required info for the device family table
		foreach ($rows as $_child_pData){
			$_cData = $_child_pData['project_id'];
			
			#if this is CANCELLED, we skip this release
			if ($_child_pData['status']=='CANCELLED') {
				continue;
			}
			
			#is this launch release?
			if ($_child_pData['parent_id'] <= 1) {
				$_parent_release_id = $_cData;
			}
			else {
				$_parent_release_id = $_child_pData['parent_id'];
			}
			#fix release_id 0 to 1
			if ($_child_pData['release_id']==0) {
				$_child_pData['release_id']=1;
			}
			
			#is this the latest release?
			if ( !isset($data_device_family['family_projects'][$_parent_release_id]['latest_release_order']) OR $data_device_family['family_projects'][$_parent_release_id]['latest_release_order'] < $_child_pData['release_order']) {
				$data_device_family['family_projects'][$_parent_release_id]['latest_release_order'] = $_child_pData['release_order'];
				$data_device_family['family_projects'][$_parent_release_id]['latest_release'] = $_child_pData['release_id'];
				
				$data_device_family['family_projects'][$_parent_release_id]['release'][$_child_pData['release_id']] = array(
					'project_id'	=> $_child_pData['project_id'],
					'model_name' 	=> $_child_pData['model_name'],
					'vendor_name' 	=> $_child_pData['vendor_name'],
					'project_name' 	=> $_child_pData['project_name'],
					'commercial_name'	=> $_child_pData['commercial_name'],
					'release_name'	=> $_child_pData['release_name'],
					'release_order'	=> $_child_pData['release_order'],
					'status'		=> $_child_pData['status'],
				);
				
				#get project items
				#1132 - Software Version
				#1136 - Embedded Module
				#1137 - Embedded Module Firmware Version
				#1133 - SVN
				#1109 - VoLTE
				$_item_arr = array(1132,1136,1137,1133,1109);
				foreach($_item_arr AS $_item_id) {
					$_item_data = app_projects_item_data_by_id($_cData,$_item_id);
					$_selected_value = json_decode($_item_data[$_cData]['description']['cols']['col_1']['selected_value'],true);
					#if brands identical=0N, we only take TELUS data for display
					if ($_selected_value['brands_identical']=="on") {
						$data_device_family['family_projects'][$_parent_release_id]['release'][$_child_pData['release_id']][$_item_id] = $_selected_value['TELUS'];
					}
					else {
						$_selected_val_html = array();
						#display all brands
						foreach($data_brands AS $_brand_key => $_brand_data) {
							if (isset($_selected_value[$_brand_key])) {
								$_selected_val_html[] = $_brand_data['display_name'].': '.$_selected_value[$_brand_key];
							}
						}
						$data_device_family['family_projects'][$_parent_release_id]['release'][$_child_pData['release_id']][$_item_id] = implode('<br>',$_selected_val_html);
					}
				}

				#get project items
				#1002 - Embedded Module Vendor
				#1164 - chipset Make
				#9 - chipset model - baseband
				#10 - chipset build ID and version
				#1163 - PTCRB Model Number
				#1177 - TAC
				#930 - Highest LTE Category
				#928 - Frequency Bands - LTE
				#1252 - PTCRB Request #
				#1253 - IC Approval ID
				$_item_arr = array(1002,1164,9,10,1163,1177,930,928,1252,1253);
				foreach($_item_arr AS $_item_id) {
					$_item_data = app_projects_item_data_by_id($_cData,$_item_id);
					$_selected_value = $_item_data[$_cData]['description']['cols']['col_1']['selected_value'];
					
					if ($_item_id==928) {
						$_lte_bands_list = app_get_field_type( 'bands_lte',$_selected_value,'array');
						$_selected_list = array();
						foreach($_lte_bands_list As $_bits => $_band_name) {
							if ($_selected_value & $_bits) {
								$_selected_list[] = $_band_name;
							}
						}
						$_selected_value = implode("<br>",$_selected_list);
					}				
					$data_device_family['family_projects'][$_parent_release_id]['release'][$_child_pData['release_id']][$_item_id] = $_selected_value;
					
					
				}
			}
		}

		/**
		* Get all projects launch release project_id and vendor_id array.  use it for Device Family field
		*/		
		#get all launch releases
		$_sql = "
			SELECT 
				p.project_id,
				p.project_name,
				p.vendor_id
			FROM projects AS p
			WHERE p.release_id <= 1";

		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);

		$result = $DB_SECURE->query($q);
		$rows = $result->findAll();

		$_projects_launch = array();
		foreach ($rows as $_data) {
			$_projects_launch[$_data['project_id']]['project_name'] = $_data['project_name'];
			$_projects_launch[$_data['project_id']]['vendor_id'] = $_data['vendor_id'];
		}
		
		foreach($_projects_launch AS $_pl_id => $_pl_data) {
			$data_device_family['all_selections'][$_pl_data['vendor_id']][$_pl_id] = array(
				'project_name' => $_pl_data['project_name'],
				//'commercial_name'	=> ($_pl_data['commercial_name']==''?'': $_pl_data['commercial_name'])
			);
		}	
		unset($_projects_launch);
		#sort projects by project_name
		foreach($data_device_family['all_selections'] AS $_vid => $_vdata) {
			$_vendor_data = $_vdata;
			uasort($_vendor_data, function ($a, $b) { return $a['project_name'] > $b['project_name']; });
			$data_device_family['all_selections'][$_vid] = $_vendor_data;
		}
		
		/**
		* Search related projects for import...
		* Must be: Same vendor, same platform, same tier, have access to it
		*/ 
		#Get projects based on permission
		/*
		if( (bool)$preferences['group_preferences']['projects']['show_all'] )
		{
			$_sql_where	= '';
		}else{
			//$_sql_where	= ' ( p.project_id IN ( SELECT project_id FROM projects_stakeholders WHERE user_id = ' . (int)$Session->user['U_USER_ID'] . '  ) OR p.project_id IN ( SELECT project_id FROM projects WHERE owner_id = ' . (int)$Session->user['U_USER_ID'] . '  ) ) ';
			
			#get project_id from projects_stakeholders table where user_id= this user
			$_result = $DB->query('
				SELECT project_id 
				FROM projects_stakeholders
				WHERE user_id = '. (int)$Session->user['U_USER_ID']
			);
			$_project_IDs = array();
			while ( $_row = $_result->fetch_assoc() ):
				$_project_IDs[] = $_row['project_id'];
			endwhile;
			
			#get project_id from projects table where owner_id= this user
			$_result = $DB->query('
				SELECT project_id 
				FROM projects
				WHERE owner_id = '. (int)$Session->user['U_USER_ID']
			);
			$_project_IDs = array();
			while ( $_row = $_result->fetch_assoc() ):
				$_project_IDs[] = $_row['project_id'];
			endwhile;
			
			#remove duplicate
			$_project_IDs = array_unique($_project_IDs);
						
			#if there is one or more project id, we add to $_sql_where
			if (!empty($_project_IDs)) {
				$_sql_where	= ' ( p.project_id IN ( '.implode(',',$_project_ID) .' ) ) ';
			}			
		}
		
		#Filter tiers based on group access
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . $DB_old->sql_in_set( 'p.tier_id' , explode( ',', $preferences['group_preferences']['projects']['tier_access'] ), false, true );		
		#More filtering.. vendor, tier, platform
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'p.vendor_id = ' . (int)$_rs_data_project['vendor_id'];
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'p.tier_id = ' . (int)$_rs_data_project['tier_id'];
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'p.platform_id = ' . (int)$_rs_data_project['platform_id'];
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'p.workflow = 8 ';
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'p.project_id <>  ' . (int)$_rs_data_project['project_id'];
		#
		$_sql_sort 		= 'project_name';
		$_sql_offset 	= 0;
		$_sql_limit 	= 0;
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);	
		
		$data_projects_related = app_projects_data( null,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );
		*/

		/**
		* Search history if allowed
		*/
		if( $preferences['group_preferences']['projects']['show_history'] || $_has_audit_permissions)
		{
			$_sql_sort 		= 'date_added DESC';
			$_sql_where		= 'project_id=' . (int)$_project_id;
			$whereArray = [
				'query' => 'project_id=?',
				'queryParams' => [(int)$_project_id],
				'queryParamsType' => "i"
			];
			$_sql_offset 	= 0;
			$_sql_limit 	= 0;
			list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);				
			$_fields = "
				history_id, 
				h.item_name, 
				DATE_FORMAT(date_added, '%Y-%m-%d %H:%i:%s') as date_added, 
				CONCAT(firstname,' ',lastname) as fullname, 
				JSON_FAST( new_value , 'selected_value') AS new_value,
				JSON_FAST( old_value , 'selected_value') AS old_value,
				new_value AS new_value_full,
				old_value AS old_value_full,
				ci.properties AS item_properties";

			$data_history = app_projects_history( null,$whereArray,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,0,$_fields );
		}
		
		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title( sprintf( string_get_word('%s'), $data_project['project_name'] ) );	
		# Hiddens for template

		$hiddens = array(			
			'pct_items'			=> $_total_items,
			'pct_selected'	=> $_total_selected,
			'pct_total'			=> $data_project['percentage_completion'],
			'stage_selected'=> $data_project['workflow'],
			'stage_actual'	=> $data_project['workflow'],
			'return_tab'	=> http_get_var('return_tab'),
		);
		# View only?
		if (http_get_var('do')=='view')
			$data_project['view_only'] = true;

		# Load module template
		template_load( 'charters' );

		return true;		
	}

	/**
	 * Pre screen for importing
	 * @return bool
	 */
	private function ImportDeviceSpecs(){
		global $Session,$DB_SECURE,$hiddens;
		global $data_project;
		#
		include_once('functions.files.php');
		#		
		$_project_id = (int)http_get_var(_Q_VAR_ID);
		# Get selected project
		$data_project = app_projects_data( $_project_id );
		#Delete any temp tables and files in server
		$sqlQuery = "
			DELETE FROM temp_projects_items 
			WHERE session_id = ?";

		$sqlParams = [
			(string)$Session->user['S_ID']
		];
		$sqlParamsType = "s";

		$DB_SECURE->query($sqlQuery, $sqlParams, $sqlParamsType);
		// files_delete_temp( 'uploads/temp', 120 );
		# Title
		$Session->title = html_set_title( sprintf( string_get_word('%s'), $data_project['project_name'] ) );	
		# Hiddens for template
		$hiddens = array(			
			'project_id' => (int)$_project_id,
		);
		# Load module template
		template_load( 'charters.import' );
		system_garbage_collection();
		return true;		
	}

	/**
	*
	*/
	function Import(){
		global $Session, $DB_SECURE,$DB_old;
		$_success = true;
		#
		$_project_id = http_get_var('id');
		$_rs_data_project = app_projects_data( $_project_id );
		$_delete_tabs = array('Device Specification');
		#
		if( $_success ){
			/**
			* Delete all the items from the Device Specs tab
			*/
			$placeholders = implode(",", array_fill(0, count($_delete_tabs), '?'));

			$sqlQuery = "
				DELETE FROM projects_items 
				WHERE project_id = ? 
				AND tab IN ({$placeholders})";
		
			$sqlParams = array_merge(
				[(int)$_project_id],
				array_values($_delete_tabs)
			);
		
			$sqlParamsType = "i" . str_repeat("s", count($_delete_tabs));
		
			$DB_SECURE->query($sqlQuery, $sqlParams, $sqlParamsType);

			/**
			* Insert the data from the temp table..
			*/
			$sqlQuery = "			
				INSERT INTO projects_items (
					category_id
					,category_name
					,category_order
					,category_properties
					,tab				
					,tab_access
					,tab_order
					,item_id
					,item_name
					,item_order
					,item_description
					,item_properties
					,project_id
					,date_added
					,description
					,description_redable
					,project_version				
				)
				SELECT 
					category_id
					,category_name
					,category_order
					,category_properties
					,tab				
					,tab_access
					,tab_order
					,item_id
					,item_name
					,item_order
					,item_description
					,item_properties
					,project_id
					,date_added
					,description
					,description_redable
					,project_version
				FROM
					temp_projects_items
				WHERE project_id = ? 
				AND session_id = ?";
		
			$sqlParams = [
				(int)$_project_id,
				(string)$Session->user['S_ID']
			];
			$sqlParamsType = "is";
		
			$DB_SECURE->query($sqlQuery, $sqlParams, $sqlParamsType);
			/**
			* Calculate pct completion!
			*/
			$_project_preferences = json_decode( $_rs_data_project['system_preferences'], true );		
			$sqlQuery = "
				SELECT 
				( ( SELECT 
					COUNT(i.category_id)
					FROM (categories_items i) 
					LEFT JOIN categories c ON (i.category_id=c.category_id) 
					LEFT JOIN projects_items pitem ON (pitem.item_id=i.item_id AND pitem.project_id=?) 
					LEFT JOIN projects p ON (p.project_id=pitem.project_id) 
					WHERE  enabled = 1 
					AND i.tiers & ? 
					AND ( pitem.category_id > 0 OR pitem.category_id IS NOT NULL)
					AND c.tab IN ( 'Device Specification' ) ) * 100 / 
				( SELECT 
					COUNT(i.category_id)
					FROM (categories_items i) 
					LEFT JOIN categories c ON (i.category_id=c.category_id) 
					LEFT JOIN projects_items pitem ON (pitem.item_id=i.item_id AND pitem.project_id=?) 
					LEFT JOIN projects p ON (p.project_id=pitem.project_id) 
					WHERE  enabled = 1 
					AND i.tiers & ? 
					AND i.platforms & ? 
					AND c.tab IN ( 'Device Specification' ) ) ) AS 'total_pct'
			";
		
			$sqlParams = [
				(int)$_project_id,
				(int)$_rs_data_project['bits'],
				(int)$_project_id,
				(int)$_rs_data_project['bits'],
				(int)$_rs_data_project['platform_bits']
			];
			$sqlParamsType = "iiiii";
		
			$result = $DB_SECURE->query($sqlQuery, $sqlParams, $sqlParamsType);
			$_data = $result->findOne();
			$_percentage_completion = array( 'total_pct'=>( $_data['total_pct'] ) ,'device_specification'=>0 , 'scope_matrix'=>0 );
			$_sql_ary = array();
			$_sql_ary['percentage_completion'] = (string)json_encode( $_percentage_completion );
			/**
			* Get actual values and just replace those we are really changing
			* Update extras field (list of contacts, etc)
			*/
			#Update completion
			$build_update_result = $DB_old->sql_build_array_secure('UPDATE', 'projects', $_sql_ary);
	
			// Adding the WHERE clause
			$build_update_result['query'] .= " WHERE project_id = ?";
			$build_update_result['queryParams'][] = (int)$_project_id;
			$build_update_result['queryParamsType'] .= "i";

			$DB_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);

			#Rebuild tables
			sql_rebuild_tables( array( 'projects','projects_values' ) );			
		}		
		#Audit
		if( $_success ){
			$_audit = array(
				
			);
			system_set_audit( string_get_word( 'Imported Device Specs from Excel file' ), $_audit );
			$_message = string_get_word('Your file has been imported, please check your Device Specifications Tab to validate the data.');
		}
		#Unset		
		#Return info
		$_http_qry_str = array(
			'id' => $_project_id
		);		
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_get_link('charters',array_merge( array( 'do'=>_Q_ACT_MAIN ),(array)$_http_qry_str) ) );
		}
		return true;		
	}

	/**
	 * Close a project
	 * @return bool
	 */
	private function CloseProject(){
		global $DB,$DB_SECURE,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('projects',array( 'do'=>'main' )) );
			return true;
		}
		
		//global $dbconfig_asbuilt;
		$vars = $_POST;

		try {
			$validateData = array_merge($_POST);

			$validationRules = [
				[
					'id' => 'id',
					'rules' => ['numeric']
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
		
		$_project_id = http_get_var(_Q_VAR_ID);
		# Get selected project
		$_rs_data_project = app_projects_data( (int)$_project_id );

		/**
		* Close the project...
		*/	
		$_sql_ary = array(
			'status'		=> 'CLOSED',
			'locked'		=> 1,
			'draft'			=> 0
		);
		#Run SQL query
		$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "projects", $_sql_ary);

		$build_update_result['query'] .= " WHERE project_id = ?";
		$build_update_result['queryParams'][] = (int)$_project_id;
		$build_update_result['queryParamsType'] .= "i";
	
		$DB_SECURE->query(
			$build_update_result['query'],
			$build_update_result['queryParams'],
			$build_update_result['queryParamsType']
		);

		$_message = sprintf( string_get_word('Project %s has been closed.'), $_rs_data_project['project_name'] );
		
		#Update history_projects_items table
		$_sql_ary_diff = array();
		$_sql_ary_diff[] = array(
			'project_id'	=> (int)$_project_id,
			'item_id'		=> 0,
			'item_name'		=> 'Project Status',
			'old_value'		=> (string)'{"selected_value":"'.$_rs_data_project['status'].'"}',
			'new_value'		=> (string)'{"selected_value":"CLOSED"}',
			'date_added'	=> date_get_current( true ),
			'user_id'		=> (int)$Session->user['U_USER_ID']
		);
		
		//$DB->sql_transaction('begin');
		//$DB->sql_multi_insert( 'history_projects_items',$_sql_ary_diff );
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
		//$DB->sql_transaction('commit');
		
		/*
		#send email notification if we are closing an As-Built project's MR phase
		if (config_load('mail_enabled') AND $vars['release_id'] > 1) {
			#find parent_id
			$_result = $DB->query("
				SELECT parent_id
				FROM projects
				WHERE project_id=".$vars['id']."
			");
			$_row = $_result->fetch_assoc();
			$_parent_id = $_row['parent_id'];
						
			#check if this project is linked to as-built (find parent project first)
						
			#connection to asbuilt db
			//$DB_asbuilt = mysql_connect($dbconfig_asbuilt['server'], $dbconfig_asbuilt['username'], $dbconfig_asbuilt['password'], true); 
			//mysql_select_db($dbconfig_asbuilt['database'],$DB_asbuilt);
			$DB_asbuilt = new mysqli($dbconfig_asbuilt['server'],$dbconfig_asbuilt['username'], $dbconfig_asbuilt['password'],$dbconfig_asbuilt['database'], (int)$dbconfig_asbuilt['port']);
			
			$qry = $DB_asbuilt->query("
				SELECT project_id
				FROM projects
				WHERE project_charter_id=".$_parent_id."
			");

			if ($qry->num_rows > 0) {
				#this project is created on As-built.  need to send email notification to users.
				$_result = $qry->fetch_assoc();
				$_asbuilt_project_id = $_result['project_id'];
								
				require_once('functions.mail.php');
				
				#Get As-built project notification distribution list
				$qry = $DB_asbuilt->query("
					SELECT configvalue
					FROM configuration
					WHERE configname='projects_notification_recipients'
				");
				
				$_result = $qry->fetch_assoc();
				$_distribution_list = $_result['configvalue'];
				#replace comma with semi-colon
				$_distribution_list = str_replace(",",";",$_distribution_list);
				
				#to
				$_to = array();
								
				#cc
				$_cc = array();
								
				#bcc
				$_bcc = explode(";",$_distribution_list);
				$_bcc = array_unique( array_map('strtolower', $_bcc) );			
				
				$_from = array(
					'mail' => config_load('mail_from'),
					'name' => config_load('site_application_name'),
				);				
				$_keys = array( 
					'%submitter%',
					'%codename%',
					'%url%',
				);
				
				#asbuilt url
				$_base_url = (isset($_SERVER['HTTPS'])?'https://':'http://').$_SERVER['SERVER_NAME'];
				$_asbuilt_url = $_base_url."/asbuilt/";
				
				
				#get vendor name
				$_vendor = app_vendors_data( (int)$vars['vendor'] );
				
				#Create slug
				$_slugs = array(
					(string)$_vendor['vendor_name'],
					(string)$vars['oem_codename'],
				);	
				$_slugs = app_create_page_slug( $_slugs );
				
				$_values = array(  
					(string)$Session->user['U_FULL_NAME'],
					(string)$vars['oem_codename'],
					(string)$_asbuilt_url.'devices/'.$_asbuilt_project_id.'/'.$_slugs,
				);
				
				$body = str_replace( $_keys,$_values,file_load_email_template( 'project_phase_added','en' ) );
				
				$subject = sprintf( string_get_word('A new phase / iteration has been added for project %s'), $vars['oem_codename'] );

				#
				#Store in database or send immediately, Bcc all recipients
				if( config_load('mail_method')==MAIL_METHOD_DB ){
					pc_mail_insert_db( $_from,implode(";",(array)$_to),implode(";",(array)$_cc),implode(";",(array)$_bcc),$subject,$body );
				}else{
					$_email_sent = pc_mail_send( $_to,$_cc,$_bcc,$_from,$subject,$body,true);
				}		
			}
			#close connection to asbuilt db
			//mysql_close($DB_asbuilt);
		}
		*/
		
		#Audit
		
		$_audit = array(
			(string)$_rs_data_project['project_name'],
			(string)$_rs_data_project['model_number'],
			(string)$_rs_data_project['oem_codename']
		);
		system_set_audit( string_get_word( 'Closed project' ), $_audit );
		
		#As-Built check
		##is this project on As-Built? if yes, check if we need to update the latest_release project_id on asbuilt_projects table
		if ($_rs_data_project['parent_id']==0) {
			$_parent_id = $_project_id;
		}
		else {
			$_parent_id = $_rs_data_project['parent_id'];
		}
		
		#find latest release project_id and image name, then we update the asbuilt_projects table
		#check and see if this project has any closed MRs (or BACKFILL status)
		$_sql = "
			SELECT 
				p.project_id,
				JSON_FAST(pItems.description,'selected_value') AS image_name
			FROM projects AS p
			LEFT JOIN projects_items AS pItems ON pItems.item_id = ? AND pItems.project_id = p.project_id
			WHERE parent_id = ? OR p.project_id = ?
			ORDER BY release_id DESC
			LIMIT 1";

		$sqlParams = [1123, (int)$_parent_id, (int)$_parent_id];
		$sqlParamsType = "iii";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$_data = $result->findOne();

		if ($_data) {
			$_update_sql = "
				UPDATE asbuilt_projects
				SET latest_release = ?, image_name = ?
				WHERE project_charter_id = ?";

			$updateParams = [
				(int)$_data['project_id'],
				$_data['image_name'],
				(int)$_parent_id
			];
			$updateParamsType = "isi";

			$DB_SECURE->query($_update_sql, $updateParams, $updateParamsType);
		}

		#Unset
		unset( $_rs_data_project );
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Main();
			else
				html_send_header( http_get_link('index',array_merge( array( 'do'=>_Q_ACT_MAIN ),(array)$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	 * Data Verification
	 * @return bool
	 */
	private function DataVerification(){
		global $DB,$DB_SECURE,$DB_old,$Session;

		$_project_id = http_get_var(_Q_VAR_ID);
		$_task = html_entity_decode(http_get_var("task"));
		$_json = json_decode(stripslashes($_task),true);
		$_item_id = $_json['item_id'];
		$_item_tab = $_json['tab'];
		$_data_verification_status = $_json['status'];
		
		#check if this is model_number verification
		if ($_json['item_id']=='model_number') {
			#update data verification for model number
			
			$_project_data = app_projects_data( $_project_id );
			
			if ($_project_data['model_name']=='') {
				$_message = string_get_word("No data saved for this field.  Please fill in data and click 'save' before verifying.");
			}
			else {
				# get data_verification_history
				$_data_verification_history = json_decode($_project_data['model_data_verification_history'],true);
				$_data_verification_history[] = array(
					'data_verification_status'		=>	$_data_verification_status,
					'data_verification_user_id'		=>	(int)$Session->user['U_USER_ID'],
					'data_verification_user_name'	=>  $Session->user['U_FULL_NAME'],
					'data_verification_date'		=>	date_get_current(true),
				);
				
				$_data = array(
					'model_data_verification_status'	=>	$_data_verification_status,
					'model_data_verification_user_id'	=>	(int)$Session->user['U_USER_ID'],
					'model_data_verification_date'	=>	date_get_current(true),
					'model_data_verification_history'	=>	json_encode($_data_verification_history)
				);
				
				$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "projects", $_data);

				$build_update_result['query'] .= " WHERE project_id = ?";
				$build_update_result['queryParams'][] = (int)$_project_id;
				$build_update_result['queryParamsType'] .= "i";
			
				$DB_SECURE->query(
					$build_update_result['query'],
					$build_update_result['queryParams'],
					$build_update_result['queryParamsType']
				);
				
				$_message = string_get_word("Item Data Verification updated.");
				
				system_set_audit( string_get_word( 'Item Data Verification updated' ), $_data);
			}
			
		}
		else {	#general data verification

			#update data validation into database
			$result = $DB_SECURE->query(
				"SELECT pitem.project_value_id, pitem.data_verification_history
				FROM projects_items pitem
				INNER JOIN categories_items i ON i.item_id = pitem.item_id AND i.category_id = pitem.category_id
				WHERE pitem.project_id = ? AND pitem.item_id = ?",
				[(int)$_project_id, (int)$_item_id],
				"ii"
			);
			$_item_rows = $result->findAll();
			$_data_project_item = empty($_item_rows) ? null : end($_item_rows);
			
			if ($_data_project_item==null) {
				$_message = string_get_word("No data saved for this field.  Please fill in data and click 'save' before verifying.");
			}
			else {			
				# get data_verification_history
				$_data_verification_history = json_decode($_data_project_item['data_verification_history'],true);
				$_data_verification_history[] = array(
					'data_verification_status'		=>	$_data_verification_status,
					'data_verification_user_id'		=>	(int)$Session->user['U_USER_ID'],
					'data_verification_user_name'	=>  $Session->user['U_FULL_NAME'],
					'data_verification_date'		=>	date_get_current(true),
				);

				$_data = array(
					'data_verification_status'	=>	$_data_verification_status,
					'data_verification_user_id'	=>	(int)$Session->user['U_USER_ID'],
					'data_verification_date'	=>	date_get_current(true),
					'data_verification_history'	=>	json_encode($_data_verification_history)
				);			

				$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "projects_items", $_data);

				#update by primary key; WHERE project_id AND item_id triggers a very slow index_merge on this table
				$_pk_ids = array_map('intval', array_column($_item_rows, 'project_value_id'));
				$build_update_result['query'] .= " WHERE project_value_id IN (" . implode(',', array_fill(0, count($_pk_ids), '?')) . ")";
				$build_update_result['queryParams'] = array_merge($build_update_result['queryParams'], $_pk_ids);
				$build_update_result['queryParamsType'] .= str_repeat('i', count($_pk_ids));
			
				$DB_SECURE->query(
					$build_update_result['query'],
					$build_update_result['queryParams'],
					$build_update_result['queryParamsType']
				);
				
				$_message = string_get_word("Item Data Verification updated.");
				
				system_set_audit( string_get_word( 'Item Data Verification updated' ), $_data);
			}
		}
				
		#Return info
		$_http_qry_str = array(
			'id' 			=> $_project_id,
			'return_tab'	=> $_item_tab,
		);
		
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Main();
			else
				html_send_header( http_get_link('charters',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/*
	 * Audit data function
	 * returns audit history
	 */
	private function AuditData(){
		global $Session, $DB_SECURE;
		$vars = $_POST;
		//set the post data variables
		$_status= $vars['status'];
		$_comment= $vars['comment'];
		$_user= $Session->user['U_USER_ID'];
		$_user_name = $Session->user['U_FULL_NAME'];
		$_date = $vars['date'];
		$_itemId = $vars['itemId'];
		$_projectId = $vars['projectId'];
		#summary tab item id's array
		$_summary_tab_item_id = array(
			'model_number' => -1,
			'oem_codename' => -2,
			'device_type' => -3
		);
		#check if summary tab item is audited then update the item_id to int
		if(in_array($_itemId, array_keys($_summary_tab_item_id))){
			$_itemId = $_summary_tab_item_id[$_itemId];
		}
		//create data array
		$_data_arr = array(
				'status' => $_status,
				'comment' => $_comment,
				'userId' => $_user,
				'userName' => $_user_name,
				'date' => $_date,
		);
		$object = new stdClass();
		#insert the audit data in projects_items_audit table"
		$_sql = "
			INSERT INTO projects_items_audit (
				item_id,
				project_id,
				audit_status,
				audit_date,
				audit_comment,
				audit_user_id
			) VALUES (?, ?, ?, ?, ?, ?)";

		$sqlParams = [
			(int)$_itemId,
			(int)$_projectId,
			$_data_arr['status'],
			$_data_arr['date'],
			addslashes($_data_arr['comment']),
			(int)$_data_arr['userId']
		];
		$sqlParamsType = "iisssi";

		if($DB_SECURE->query($_sql, $sqlParams, $sqlParamsType)){
			#if success update query get the new audit history
			$_audit_data_history = get_audit_history_by_item($_projectId, $_itemId);
			$object->success = true;
			$object->msg = string_get_word('audit_request_save');
			$object->data = $_audit_data_history;
		}else{ #if updates goes wrong send this object
			$object->success = false;
			$object->msg = string_get_word('audit_request_error');
		}

		#return the json response back
		echo json_encode($object);
	}
	/**
	 * PCV bulk Verification
	 * @return bool
	 */
	private function PCVBulkVerification(){
		global $DB,$DB_SECURE,$DB_old,$Session;

		$_project_id = http_get_var(_Q_VAR_ID);
		$_task = html_entity_decode(http_get_var("task"));
		$_json = json_decode(stripslashes($_task),true);
		$_item_list = array_values(array_unique(array_filter(array_map('intval', explode(",",$_json['item_list'])))));

		#fetch only the history of the selected items in one query (app_projects_items_data per item was too slow)
		$_project_items_history = array();
		if (!empty($_item_list)) {
			$placeholders = implode(',', array_fill(0, count($_item_list), '?'));
			$result = $DB_SECURE->query(
				"SELECT project_value_id, item_id, data_verification_history FROM projects_items WHERE project_id = ? AND item_id IN ($placeholders)",
				array_merge([(int)$_project_id], $_item_list),
				str_repeat('i', count($_item_list) + 1)
			);
			foreach ($result->findAll() as $_row) {
				$_project_items_history[(int)$_row['item_id']][] = $_row;
			}
		}

		foreach($_item_list AS $_item_id) {
			$_item_rows = isset($_project_items_history[$_item_id]) ? $_project_items_history[$_item_id] : array();
			
			foreach ($_item_rows AS $_data_project_item) {			
				# get data_verification_history
				$_data_verification_history = json_decode($_data_project_item['data_verification_history'],true);
				$_data_verification_history[] = array(
					'data_verification_status'		=>	'pass',
					'data_verification_user_id'		=>	(int)$Session->user['U_USER_ID'],
					'data_verification_user_name'	=>  $Session->user['U_FULL_NAME'],
					'data_verification_date'		=>	date_get_current(true),
				);

				$_data = array(
					'data_verification_status'	=>	'pass',
					'data_verification_user_id'	=>	(int)$Session->user['U_USER_ID'],
					'data_verification_date'	=>	date_get_current(true),
					'data_verification_history'	=>	json_encode($_data_verification_history)
				);			
					
				$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "projects_items", $_data);

				#update by primary key; WHERE project_id AND item_id triggers a very slow index_merge on this table
				$build_update_result['query'] .= " WHERE project_value_id = ?";
				$build_update_result['queryParams'][] = (int)$_data_project_item['project_value_id'];
				$build_update_result['queryParamsType'] .= "i";
			
				$DB_SECURE->query(
					$build_update_result['query'],
					$build_update_result['queryParams'],
					$build_update_result['queryParamsType']
				);
			}		
		}		
		
		$_message = string_get_word("Data Verification has been passed for selected items.");
		system_set_audit( string_get_word( 'Data Verification has been passed for selected items' ), $_item_list);		
						
		#Return info
		$_http_qry_str = array(
			'id' 			=> $_project_id,
			'return_tab'	=> 'pc_v',
		);
		
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Main();
			else
				html_send_header( http_get_link('charters',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}	
	/**
	 * PCV Batch Verification
	 * @return bool
	 */
	private function PCVBatchVerification(){
		global $DB,$DB_SECURE,$DB_old,$Session;
		
		$_project_id = http_get_var(_Q_VAR_ID);
			
		#get parent ID
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$_rs_data_project = app_projects_data( $_project_id, null, $_sql_group, $_sql_sort, $_sql_limit );
		$_parent_id = $_rs_data_project['parent_id'];
		$_model_name = $_rs_data_project['model_name'];
		
		#find the latest release before this MR
		$_sql_where = 'parent_id = ' . (int)$_parent_id .' AND p.project_id<>'.$_project_id;
		$whereArray = [
			'query' => "parent_id=? AND p.project_id<>?",
			'queryParams' => [(int)$_parent_id, (int)$_project_id],
			'queryParamsType' => 'ii'
		];
		$_sql_sort = 'r.custom_order DESC';
		$_sql_limit = 1 ;
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$_rs_data_project = array_values(app_projects_data( null, $whereArray, $_sql_group, $_sql_sort, $_sql_limit ));
		
		if( !empty($_rs_data_project) )
		{	
			$_prev_release_project_id = $_rs_data_project[0]['project_id'];
		}
		else {
			#use parent as the latest release
			$_prev_release_project_id=$_parent_id;
		}

		#get all verified items from previous release
		$_sql_where = 'pitem.data_verification_status="pass"';
		$whereArray = [
			'query' => 'pitem.data_verification_status=?',
			'queryParams' => ["pass"],
			'queryParamsType' => "s"
		];
		$_prev_project_items = app_projects_items_data( $_prev_release_project_id,$whereArray);
		
		#get all items from this MR
		$_project_items = app_projects_items_data( $_project_id);

		#update by primary key; WHERE project_id AND item_id triggers a very slow index_merge on this table
		$_project_value_ids = array();
		$result = $DB_SECURE->query(
			"SELECT project_value_id, item_id FROM projects_items WHERE project_id = ?",
			[(int)$_project_id],
			"i"
		);
		foreach ($result->findAll() as $_row) {
			$_project_value_ids[(int)$_row['item_id']][] = (int)$_row['project_value_id'];
		}
		
		#go through each verified item in previous MR, if value matches this MR, then carry data verification info to this current MR
		foreach($_prev_project_items AS $_id => $_data) {
			$_prev_json = json_decode($_data['project_description'],true);
			$_current_json = json_decode($_project_items[$_id]['project_description'],true);
			
			if (!empty($_project_value_ids[(int)$_id]) AND $_prev_json['cols']['col_1']['selected_value'] == $_current_json['cols']['col_1']['selected_value'] AND $_prev_json['cols']['col_2']['selected_value'] == $_current_json['cols']['col_2']['selected_value']) {
				#copy PC-V data to this project's item
				
				$_data = array(
					'data_verification_status'	=>	$_data['data_verification_status'],
					'data_verification_user_id'	=>	$_data['data_verification_user_id'],
					'data_verification_date'	=>	$_data['data_verification_date'],
					'data_verification_history'	=>	$_data['data_verification_history'],
				);			
					
				$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "projects_items", $_data);

				$_pk_ids = $_project_value_ids[(int)$_id];
				$build_update_result['query'] .= " WHERE project_value_id IN (" . implode(',', array_fill(0, count($_pk_ids), '?')) . ")";
				$build_update_result['queryParams'] = array_merge($build_update_result['queryParams'], $_pk_ids);
				$build_update_result['queryParamsType'] .= str_repeat('i', count($_pk_ids));
			
				$DB_SECURE->query(
					$build_update_result['query'],
					$build_update_result['queryParams'],
					$build_update_result['queryParamsType']
				);

			}
		}	

		#check data verification on summary tab -> model number as well
		#get prev model name
		$_prev_rs_data_project = app_projects_data( $_prev_release_project_id);
		if ($_prev_rs_data_project['model_name']==$_model_name AND $_prev_rs_data_project['model_data_verification_status']=="pass") {
			#copy data verification data for model_name
			$_data = array(
				'model_data_verification_status'	=>	$_prev_rs_data_project['model_data_verification_status'],
				'model_data_verification_user_id'	=>	$_prev_rs_data_project['model_data_verification_user_id'],
				'model_data_verification_date'	=>	$_prev_rs_data_project['model_data_verification_date'],
				'model_data_verification_history'	=>	$_prev_rs_data_project['model_data_verification_history'],
			);
			
			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "projects", $_data);

			$build_update_result['query'] .= " WHERE project_id = ?";
			$build_update_result['queryParams'][] = (int)$_project_id;
			$build_update_result['queryParamsType'] .= "i";
		
			$DB_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);				
		}
		
		$_message = string_get_word("Data Verification has been cloned from previous MR.");
		system_set_audit( string_get_word( 'Data Verification cloned from previous MR' ), $_prev_project_items);		
						
		#Return info
		$_http_qry_str = array(
			'id' 	=> $_project_id,
		);
		
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Main();
			else
				html_send_header( http_get_link('charters',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}

	private function checkScriptTags($data, $parentKey = '') {
    // Regular expression to check for script tags (including escaped versions)
    $pattern = '/(?:<script|<\/script|&lt;script|&lt;\/script|&#60;script|&#60;\/script|&#x3c;script|&#x3c;\/script).*?(?:>|&gt;|&#62;|&#x3e;)/i';
    
    $issues = [];
    
    foreach ($data as $key => $value) {
        // Build the current key path
        $currentKey = $parentKey ? $parentKey . '.' . $key : $key;
        
        if (is_array($value)) {
            // Recursively check nested arrays
            $nestedIssues = $this->checkScriptTags($value, $currentKey);
            $issues = array_merge($issues, $nestedIssues);
        } elseif (is_string($value)) {
            // Check string values for script tags
            if (preg_match($pattern, $value)) {
                $issues[] = [
                    'key' => $currentKey,
                    'value' => $value
                ];
            }
        }
    }
    
    return $issues;
}
	/**
	 * Save/Modify
	 * @return bool
	 */
	private function Save(){
		global $DB,$DB_SECURE,$DB_old,$Session;
		global $vars;
		#

		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			#if we have a project id, then we redirect user back to the project edit page
			if (isset($_POST['id'])) {
				html_send_header( http_get_link('charters',array( 'do'=>'main', 'id' => $_POST['id'] )) );
			}
			else {
				html_send_header( http_get_link('index',array( 'do'=>'main' )) );
			}
			
			return true;
		}

		try {
			$validateData = array_merge($_POST, $_GET);

			$consumerCheck = function($value) {
				return $value === 'consumer' || $value === 'M2M';
			};
			$processingTypeCheck = function($value) {
				return $value === 'Testing' || $value === 'Documentation Record Only';
			};
			$signedCheck = function($value) {
				return $value === 'SIGNED' || $value === 'NOT SIGNED';
			};

			$validationRules = [
				[
					'id' => 'consumer',
					'rules' => [$consumerCheck]
				],
				[
					'id' => 'processing_type',
					'rules' => [$processingTypeCheck]
				],
				[
					'id' => 'tier',
					'rules' => ['numeric']
				],
				[
					'id' => 'vendor',
					'rules' => ['numeric']
				],
				[
					'id' => 'model_name',
					'rules' => ['no_script']
				],
				[
					'id' => 'oem_codename',
					'rules' => ['no_script']
				],
				[
					'id' => 'msa',
					'rules' => [$signedCheck]
				],
				[
					'id' => 'nda',
					'rules' => [$signedCheck]
				],
				[
					'id' => 'platform',
					'rules' => ['numeric']
				],
				[
					'id' => 'device_category',
					'rules' => ['numeric']
				],
				[
					'id' => 'device_type',
					'rules' => ['alphanumeric_space']
				],
				[
					'id' => 'project_type',
					'rules' => ['numeric']
				],
				[
					'id' => 'release_type',
					'rules' => ['no_script']
				],
				[
					'id' => 'details',
					'rules' => ['no_script']
				],
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				
				html_send_header( http_get_link('charters',array( 'do'=>'main', 'id' => $_POST['id'] )) );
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
		
		$vars = $_POST;
		// echo "<pre>";
		// print_r($vars);die;
		$_pcv_update_fields = array();
		if($_POST['pcv_updates'] !== ''){
			$_pcv_update_fields = explode(',',$_POST['pcv_updates']);
		}
		$_item_updated_value = '';
		// echo "<pre>";
		// print_r($_pcv_update_fields);//die;

		foreach($_pcv_update_fields as $_item_id){
			$_item_updated_value = $vars['info'][$_item_id]['col_1'];
			data_verification_update($_item_id, $_item_updated_value);
		}
		$message = '';
		$_success = true;
		$_return = _PAGE_MAIN;
		$_sql_limit = 1;
		$_sql_where = '';
		$_preferences = '';
		$_project_id = http_get_var(_Q_VAR_ID);
		$_is_draft = ( http_get_var(_Q_VAR_TASK)==='submit' || http_get_var('button-close')==='close' ) ? false : true;
		$_http_qry_str = array( 
			_Q_VAR_PAGE=>(int)http_get_var(_Q_VAR_PAGE),
			_Q_VAR_ORDER=>(string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX=>(string)http_get_var(_Q_VAR_SEARCHBOX)
		);
		# Get selected project
		$_rs_data_project = app_projects_data( (int)$_project_id );
		$_old_project_data = $_rs_data_project;

		/**
		* Get next stage on the workflow
		* If we are submitting from the same stage the projec tis, we want to go to the next one
		* If we are submitting from a different one we just want to save
		*/
		if( (int)http_get_var('stage_selected') === (int)$_rs_data_project['workflow'] )
		{
			$_workflow_next = app_workflow_get_next( (int)http_get_var(_Q_VAR_ID),http_get_var(_Q_VAR_TASK), (int)$Session->user['U_USER_ID'] );
		}else{
			$_workflow_next = $_rs_data_project['workflow'];		
		}
		/*
		* Get workflow info and determine y we need to notify TS
		*/
		$_rs_workflow_info = app_workflow_data( );
		$_rs_workflow_info['preferences'] = json_decode( $_rs_workflow_info['preferences'], true );
		$_workflow_next_preferences = json_decode( $_rs_workflow_info[$_workflow_next]['preferences'], true );		
		$_notify_ts = $_workflow_next_preferences['notify_ts'];
		/**
		* Get info for the tier (email notification prime, etc)
		*/
		$_rs_tiers = app_tiers_data( (int)$_rs_data_project['tier_id'] );
		$_rs_tiers_preferences = json_decode( $_rs_tiers['preferences'], true );
		# Tab permissiones per gorup
		$_user_tab_permission = app_tabs_user_permission( (int)$Session->user['U_USER_ID'] );
		$_summary_read_only = ( $_user_tab_permission[ 'Summary' ]['mode'] === 'RO' ) ? true : false;
		$_project_details_write = ( $_user_tab_permission[ 'Project Details' ]['mode'] === 'RW') ? true : false;	
		//$_asbuilt_project_write = ( $_user_tab_permission[ 'Asbuilt Project' ]['mode'] === 'RW') ? true : false;
		$_model_number_write = ( $_user_tab_permission[ 'Model Number' ]['mode'] === 'RW') ? true : false;
		$_vendor_prime_write = ( $_user_tab_permission[ 'Vendor Prime' ]['mode'] === 'RW') ? true : false;
		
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
		//http_set_var('username',app_username_format( http_get_var('username') ));
		# Data array
		$validate = array(
			array('n',_Q_VAR_ID,'No ID has been defined'),
			array('n','vendor','Vendor information is missing'),
			array('s','model_name','Model Name information is missing'),
			array('s','oem_codename','OEM Codename information is missing'),
			array('s','msa','MSA information is missing'),
			array('s','nda','NDA information is missing'),
			array('s','consumer','Consumer information is missing'),
			array('n','project_type','Type of Project information is missing'),
			array('s','device_type','Device Type information is missing'),
			array('n','platform','Platform information is missing'),
			array('s','apn','APN information is missing'),
			array('s','ta_date','Expected TA Date information is missing'),			
			//array('y','ta_date','Expected TA Date information is missing'),			
			array('n','tier','Tier information is missing'),			
			array('s','brand','Brand information is missing'),
			array('s','details','Project Details information is missing')
			//array('s','release_type','Release Type information is missing'),
		);
		$stakeholdersValue = !empty(http_get_var('stakeholders'))? http_get_var('stakeholders') : [];
		/** 
		* Stakeholders info.
		* Get all the stakeholders and validate if they are valid based on the selected vendor
		*/
		$stakeholders =  empty($stakeholdersValue)? [0] : array_values($stakeholdersValue);
		$placeholders = implode(',', array_fill(0, count($stakeholders), '?'));
	
		$_sql = "
			SELECT user_id, related_id as vendor_id
			FROM users_references
			WHERE user_id IN ($placeholders) AND ref_type = ?";
	
		$sqlParams = array_map('intval', $stakeholders);
		$sqlParams[] = 'VENDOR';
		$sqlParamsType = str_repeat('i', count($stakeholders)) . "s";
	
		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		foreach ($rows as $_data) {
			if (isset($_data['vendor_id']) && (int)$_data['vendor_id'] != 0 && (int)http_get_var('vendor') != (int)$_data['vendor_id']) {
				$_success = false;
				$validate[] = array('n', 'just_a_dummy_error', 'You selected an invalid vendor from the list.');
				if ($_is_draft) {
					$_message = string_get_word('You selected an invalid vendor from the list');
					$_return = _PAGE_FORM;
				}
			}
		}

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
				unset( $validate[ 13 ],$validate[ 7 ], $validate[ 16 ] );
			break;
			case( 2 ):
				unset( $validate[ 16 ] );
			break;
			case( 3 ):
				unset( $validate[ 13 ],$validate[ 7 ] );
			break;
			case( 4 ):
				//
			break;
			case( 5 ):
				unset( $validate[ 13 ],$validate[ 7 ] );
			break;
			case( 6 ):
				unset( $validate[ 2 ],$validate[ 3 ], $validate[ 13 ],$validate[ 7 ], $validate[ 9 ],$validate[ 16 ] );
			break;
		}
		# Validate http post data only if we are submitting.. override if we are saving a draft
		if( !$_is_draft && (!$_summary_read_only || ($_summary_read_only && $_project_details_write)))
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
		/**
		* We validate if we can submit based on percentage and next stage
		* We need at least 80% (taken from the config table) AND the submission should be from the Scope Matrix
		*/
		if( !$_is_draft && (int)$_rs_data_project['workflow'] >= 4 )
		{
			if( (int)http_get_var('pct_total') < (int)config_load('project_pct_submit') && (int)http_get_var('stage_selected') >= 4 )
			{
				$_success = false;
				$_return = _PAGE_FORM;
				$_message = sprintf( string_get_word( 'You cannot submit the Project Charter with only %s%% completion' ), (int)http_get_var('pct_total')  );
			}
		}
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
			
			// Guard against max_input_vars exceeded or missing items
			if( !is_array($_items) ){
				$_items = array();
			}

			foreach( $_items as $_item_id ){
				$_item_info = http_get_var( 'info',array( $_item_id ) );
				// Guard against null/truncated data (e.g., from max_input_vars exceeded)
				if( is_array($_item_info) ){
					$_item = array_filter($_item_info);
				} else {
					$_item = array();
				}
				//if( count($_item)>0 )
					$_item_values[ $_item_id ] = $_item;
			}			
			#No items? just initialize the array
			//if( count($_item_values)<1 ) $_item_values = array(0);			
			if( count($_item_values)<1 ) $_item_values = array();			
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
		
			$result = $DB_SECURE->query($_sql, ['PUSH'], 's');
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
			$data_consumer = app_consumer_data( (string)http_get_var('consumer') );
			$data_project_type = app_project_type_data( (int)http_get_var('project_type') );
			$data_platform = app_platforms_data( (int)http_get_var('platform') );
			$data_device_category = app_device_category_data( (int)http_get_var('device_category') );
			$_data_apn = http_get_var('apn');
			#set apn to 0 by default if no apn data is being selected when saving a draft.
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
				(string)$data_device_category['device_category_name'],
				(string)$data_vendor['vendor_name'],
				(string)$data_project_type['name'],
				(string)$data_platform['app_platform_name'],
				(string)$_data_apn,
				(string)$data_tier['tier_name'],
				(string)$data_multibrand
			);
			
			# store apn and ta_date according to multibrand value
			$_data_apn = (count($selected_brands_supported)>1)?'': http_get_var('apn');
			$_data_mb_apn = (count($selected_brands_supported)==1)?'': http_get_var('apn');
			$_data_ta_date = (http_get_var('multibrand')=='YES')?'': http_get_var('ta_date');
			$_data_mb_ta_date= (http_get_var('multibrand')!='YES')?'': http_get_var('ta_date');
			
			#Prepare for database
			$_project_preferences = array( 'categories' => $_data_categories_selection );			
			$_sql_ary = array(
				'project_name'		=> (string)http_get_var('project_name'),
				'vendor_id'				=> (int)http_get_var('vendor'),
				'submitter_id'		=> (int)$Session->user['U_USER_ID'],
				'model_name'			=> (string)http_get_var('model_name'),
				'model_number'		=> (string)http_get_var('model_number'),
				'oem_codename'		=> (string)http_get_var('oem_codename'),
				'msa'							=> (string)http_get_var('msa'),
				'nda'							=> (string)http_get_var('nda'),
				'consumer'						=> (string)http_get_var('consumer'),
				'project_type_id'	=> (int)http_get_var('project_type'),
				'platform_id'			=> (int)http_get_var('platform'),
				'modified_by'			=> (int)$Session->user['U_USER_ID'],
				'apn_id'				=> (int)$_data_apn,
				'mb_apn_id'				=> (string)$_data_mb_apn,
				'expected_date'			=> empty($_data_ta_date)? null : (string)$_data_ta_date,
				'mb_expected_date'		=> (string)$_data_mb_ta_date,
				'details'					=> (string)http_get_var('details'),
				'tier_id'					=> (int)http_get_var('tier'),
				'device_category_id'		=> (int)http_get_var('device_category'),				
				'device_type'					=> (string)http_get_var('device_type'),
				'release_type'				=> (string)http_get_var('release_type'),
				'certification_reuse'	=> (string)http_get_var('certification_reuse')? (string)http_get_var('certification_reuse') : 'Not Applicable',
				'brand'					=> (string)http_get_var('brand'),
				'brand_supported'		=> (string)http_get_var('brandSupported'),	
				'multibrand'					=> empty(http_get_var('multibrand'))? "No" : (string)http_get_var('multibrand'),
				'ddr_id'							=> (int)http_get_var('ddr'),
				'release_id'					=> (int)http_get_var('release_id'),
				'date_modified'		=> date_get_current(true),
				'is_enabled'			=> 1,
				'images'					=> (string)http_get_var('images'),
				'locked'					=> 0,
				//'owner_id'				=> (int)$Session->user['U_USER_ID'],
				'status'					=> (string)$_rs_data_project['status'],
				'keywords' 				=> (string)db_create_keywords( $_keywords, 1 ),
				'workflow'				=> $_workflow_next,
				'draft'						=> ( ( $_is_draft ) ? 1 : 0 ),				
				'slug'						=> string_create_slug( array ( (string)$_rs_data_project['vendor_name'], (string)$_rs_data_project['project_name'], (string)$_rs_data_project['release_name'] ) ),
				'system_preferences'	=> (string)json_encode( $_project_preferences )	,
				//'asbuilt_project_id'	=> http_get_var('asbuilt_id'),
				'processing_type'			=> http_get_var('processing_type'),
			);			

			if( http_get_var(_Q_VAR_TASK)==='submit' )
			{
				//$_sql_ary['submission_date'] = date_get_current();
			}
			/**
			* If is read only, we just need to modify the latest update date, no the whole project data
			*/
			if( $_summary_read_only )
			{
				$_sql_ary = array();
				$_sql_ary['date_modified'] = date_get_current(true);
				$_sql_ary['workflow']			 = $_workflow_next;

				// If project details is marked as RW in database.
				if ($_project_details_write)
				{ 
					$_sql_ary['details'] = (string)http_get_var('details');
				}		

				/*
				// If asbuilt project is marked as RW in database.
				if ($_asbuilt_project_write)
				{ 
					$_sql_ary['asbuilt_project_id'] = http_get_var('asbuilt_id');
				}	
				*/
				
				// If model number is marked as RW in database.
				if ($_model_number_write)
				{ 
					$_sql_ary['model_name'] = http_get_var('model_name');
				}
			}
			
			if (isset($_sql_ary['details'])) {
				#fix details for firefox 
				$_sql_ary['details'] = str_replace("\r","",str_replace("\n","",$_sql_ary['details']));
				
				# remove slashes if magic quote is on
				//if (get_magic_quotes_gpc()) {
					$_sql_ary['details'] = stripslashes(trim($_sql_ary['details']));
				//}
			}

			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "projects", $_sql_ary);

			$build_update_result['query'] .= " WHERE project_id = ?";
			$build_update_result['queryParams'][] = (int)http_get_var(_Q_VAR_ID);
			$build_update_result['queryParamsType'] .= "i";
		
			$DB_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);

			$_message = sprintf( string_get_word( 'Project %s has been modified.'),http_get_var('project_name') );
			# Get items if we have items in array
			
			if( count($_item_values) > 0 )
			{
				$_sql_where = $_sql_group = $_sql_sort = $_sql_limit = $_sql_offset = '';
				$_sql_where	= $DB_old->sql_in_set( 'item_id',array_keys($_item_values) );
				$where_clause	= $DB_old->sql_in_set_secure( 'item_id',array_keys($_item_values) );
				#
				list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
				$_data_items = app_categories_items_data( null,$where_clause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );						
				#values table			
				$_sql_ary = array();
				#
				foreach( $_item_values as $_item_id => $_columns ){
					$_cat_props = json_decode( $_data_items[ $_item_id ]['category_properties'] ,true );
					$_description_readable = $_data_items[ $_item_id ]['tab']
						."\n".$_data_items[ $_item_id ]['category_name']
						."\n".$_cat_props[ 'main_column' ].': '.$_data_items[ $_item_id ]['item_name'];				
					#for each column category
					$_cols_description = null;
					foreach( $_columns as $_column => $_column_value ){
						/**
						* If $_column_value is an array, we SUM its values, assuming we are using bit comparison tables (standard procedure)
						*/
						#get item properties
						$_this_item_properties = app_categories_items_data($_item_id);
						$_this_item_properties = json_decode($_this_item_properties['item_properties'],true);
						
						if( is_array( $_column_value ) )
						{														
							#check if this is CA_bands item
							if ($_this_item_properties['col_1']['var_type'] =='option_ca_bands') { 
								$_json_arr['CA_counter'] = $_column_value['CA_counter'];
								if ($_column_value['CA_counter']!='Not Supported') {
									$_json_arr['CA_selector'] = array_slice((array)$_column_value['CA_selector'],0,(int)$_column_value['CA_counter'],true);
								}
								else {
									$_json_arr['CA_selector'] = null;
								}
								
								$_column_value = $_json_arr;
							}
							elseif( $_this_item_properties['col_1']['var_type']=='option_lte_max_bandwidth') {
								$_column_value = array_filter($_column_value);
							}
							elseif( $_this_item_properties['col_1']['var_type']=='option_multiple_id') {	#multiselect using item ID
								$_column_value = implode(",",$_column_value);
							}
							elseif( $_this_item_properties['col_1']['var_type']=='datepicker') {
								$_column_value = json_encode($_column_value);
							}
							elseif( $_this_item_properties['col_1']['var_type']=='textbox' AND $_this_item_properties['col_1']['source']=='brands') {
								$_column_value = json_encode($_column_value);
							}
							elseif( $_this_item_properties['col_1']['var_type']=='option_brands') {
								$_column_value = json_encode($_column_value);
							}
							else {
								$_column_value = array_sum( array_values( $_column_value ) );
							}						
						}
						elseif( $_this_item_properties['col_1']['var_type']=='option' AND $_this_item_properties['col_1']['source']=='device_family_parent') {
							#we combine both vendor selection and project_id value together
							$_column_value = $_column_value.",".$_columns['col_1-device_family_parent'];
						}


						#if this is col_2, we replace all double quote with HTML entities &quot;
						if ($_column == "col_2") {
								$_column_value = str_replace('"',"&quot;",$_column_value);
						}						
						#
						$_description_readable .= "\n".$_cat_props[ 'cols' ][ $_column ]['title'].': '.$_column_value;
						$_cols_description[ $_column ] = array( 
							'title' 					=> $_cat_props[ 'cols' ][ $_column ]['title'],
							'size' 						=> $_cat_props[ 'cols' ][ $_column ]['size'],
							'selected_value' 	=> $_column_value
						);
					}
					#
					$_description = array(
						'main_column' => array( $_cat_props[ 'main_column' ],$_data_items[ $_item_id ]['item_name'] ),
						'cols' 				=> $_cols_description,
						'expand' 			=> (bool)$_cat_props['expand'],
						'desc_field' 	=> (bool)$_cat_props['desc_field'],					
					);

					#
					$_sql_ary[] = array(
						'category_id' 				=> (int)$_data_items[ $_item_id ]['category_id'],
						'category_name' 			=> (string)$_data_items[ $_item_id ]['category_name'],
						'category_order' 			=> (int)$_data_items[ $_item_id ]['category_order'],
						'category_properties' => (string)$_data_items[ $_item_id ]['category_properties'],
						'tab' 								=> (string)$_data_items[ $_item_id ]['tab'],
						'tab_access' 					=> (string)$_data_items[ $_item_id ]['tab_access'],
						'tab_order' 					=> (string)$_data_items[ $_item_id ]['tab_order'],
						'item_id' 						=> (int)$_item_id,
						'item_name' 					=> (string)$_data_items[ $_item_id ]['item_name'],					
						'item_order' 					=> (string)$_data_items[ $_item_id ]['item_order'],
						'item_description' 		=> (string)$_data_items[ $_item_id ]['item_description'],
						'item_properties' 		=> (string)$_data_items[ $_item_id ]['item_properties'],					
						'project_id'					=> (int)$_project_id,
						'date_added' 					=> date_get_current( true ),
						'description' 				=> json_encode( utf8ize($_description) ),
						'description_redable' => $_description_readable,
						'project_version' 		=> config_load('latest_project_charter_version'),
						'user_id' 						=> (int)$Session->user['U_USER_ID'],
					);
				}
				#Unset
				unset($_data_items);
				/**
				* We need to delete only those the logged in user can change.... 
				*/
				$_user_tab_permission = app_tabs_user_permission( (int)$Session->user['U_USER_ID'] );				
				$_delete_this_items = array();
				foreach( $_user_tab_permission as $_tab => $_access  )
				{
					if( $_access['mode'] === 'RW' )
					{
						$_delete_this_items[] = $_tab;
					}
				}
				/*
				* We are ready to UPDATE / INSERT in the database
				* For each item found we update, if not we crete a new one.
				* Select the existent data in the database for this project
				*/
				$whereArray = [
					'query' => 'pitem.item_id>?',
					'queryParams' => [0],
					'queryParamsType' => "i"
				];
				$_data_project_items = ( app_projects_items_data( $_project_id, $whereArray ) );
				
				$_existent_items = array_keys((array)$_data_project_items);

				#update by primary key; WHERE project_id AND item_id triggers a very slow index_merge on this table
				$_project_value_ids = array();
				$result = $DB_SECURE->query(
					"SELECT project_value_id, item_id FROM projects_items WHERE project_id = ?",
					[(int)$_project_id],
					"i"
				);
				foreach ($result->findAll() as $_row) {
					$_project_value_ids[(int)$_row['item_id']][] = (int)$_row['project_value_id'];
				}

				#item history used to be written by a DB trigger on projects_items, lost in the 2026-05 server transition
				$_item_history = array();
				
				#
				foreach( $_sql_ary as $_id => $_data )
				{
					#Update if exists... 
					if( in_array( $_data['item_id'], array_keys( (array)$_data_project_items ) ) )
					{
						if( strtolower( $_data['description'] ) != strtolower( $_data_project_items[ $_data['item_id'] ]['project_description'] ) && !empty( $_project_value_ids[ (int)$_data['item_id'] ] ) )
						{
							//update database entry
							$_pk_ids = $_project_value_ids[ (int)$_data['item_id'] ];
							$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "projects_items", $_data);

							$build_update_result['query'] .= " WHERE project_value_id IN (" . implode(',', array_fill(0, count($_pk_ids), '?')) . ")";
							$build_update_result['queryParams'] = array_merge($build_update_result['queryParams'], $_pk_ids);
							$build_update_result['queryParamsType'] .= str_repeat('i', count($_pk_ids));
						
							$DB_SECURE->query(
								$build_update_result['query'],
								$build_update_result['queryParams'],
								$build_update_result['queryParamsType']
							);

							$_item_history[] = array(
								'project_id'	=> (int)$_project_id,
								'item_id'		=> (int)$_data['item_id'],
								'item_name'		=> (string)$_data['item_name'],
								'old_value'		=> (string)$_data_project_items[ $_data['item_id'] ]['project_description'],
								'new_value'		=> (string)$_data['description'],
								'date_added'	=> date_get_current( true ),
								'user_id'		=> (int)$Session->user['U_USER_ID']
							);

							//remove the previous file from the server if user removed it from the field.
							$_properties = json_decode($_data['item_properties'],true);
							if ($_properties['col_1']['var_type']=="attachment_upload") {
								
								//upload folder path
								$_dir='uploads/charters/';
								
								//new filename
								$_description = json_decode($_data['description'],true);
								
								//parse filenames into array
								$_file_arr = explode("{::}",$_description['cols']['col_1']['selected_value']);
								$_file_arr = array_filter($_file_arr);
								
								//add project-item prepend to filenames
								foreach($_file_arr AS $_key => $_filename) {
									$_file_arr[$_key] = $_dir.$_project_id.'-'.$_data['item_id'].'-'.html_entity_decode($_filename);
								}
								
								//get all files under this item_id for this project only
								$_dir_files_arr = glob($_dir.$_project_id.'-'.$_data['item_id'].'-*');
								foreach($_dir_files_arr AS $_filename) {
									if (!in_array(html_entity_decode($_filename),$_file_arr)) {
										//remove the file
										unlink($_filename);
									}
								}
							}
						}else{
							#anything changed...
						}
					}else{#Insert if it doesnt...
						$_sql_ary_insert[] = $_data;						
					}
					$_included_ids[] = (int)$_data['item_id'];					
				}
				#Commit the new values
				//$DB->sql_transaction('begin');
				//$DB->sql_multi_insert( 'projects_items',$_sql_ary_insert );	
				foreach ($_sql_ary_insert as $ary){
					if (!is_array($ary)){
						return false;
					}
					$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "projects_items", $ary);

					$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
					);
				}				
				//$DB->sql_transaction('commit');
				
				#find out if user have permission to each tab.  if user have permission to each tab.
				$_user_tab_permission = app_tabs_user_permission( (int)$Session->user['U_USER_ID'] );
				$_items_to_remove = array_values( array_diff($_existent_items, $_included_ids));
				
				foreach($_items_to_remove AS $_key => $_item_id) {
					if ($_user_tab_permission[$_data_project_items[$_item_id]['tab']]['mode'] != 'RW') {
						unset($_items_to_remove[$_key]);
					}
				}
				
				#At the end we delete those that we dont want to have info
				if (count($_items_to_remove) > 0 ) {
					$placeholders = implode(',', array_fill(0, count($_items_to_remove), '?'));

					$_sql = "
						DELETE FROM projects_items 
						WHERE project_id = ? 
						AND item_id IN ($placeholders)";
				
					$sqlParams = array_merge(
						[(int)$_project_id],
						array_map('intval', $_items_to_remove)
					);
					$sqlParamsType = "i" . str_repeat('i', count($_items_to_remove));
				
					$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);

					foreach ($_items_to_remove AS $_item_id) {
						$_item_history[] = array(
							'project_id'	=> (int)$_project_id,
							'item_id'		=> (int)$_item_id,
							'item_name'		=> (string)$_data_project_items[$_item_id]['item_name'],
							'old_value'		=> (string)$_data_project_items[$_item_id]['project_description'],
							'new_value'		=> '',
							'date_added'	=> date_get_current( true ),
							'user_id'		=> (int)$Session->user['U_USER_ID']
						);
					}
				}

				foreach ($_item_history as $ary) {
					$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "history_projects_items", $ary);
					$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
					);
				}
			}
			/**
			*	Stakeholders info. Get ALL stakeholders and control by non empty fields
			* Only modify stakeholders if the summary tab has RW permissions
			*/
			
			#save original stakeholder list
			$_sql_where = "s.user_id IS NOT NULL";
			$where_clause = ["query" => "s.user_id IS NOT NULL", "queryParams" => [], "queryParamsType" => ""];			
			$_old_stakeholders = app_stakeholders_data((int)$_project_id,$where_clause);

			if( !$_summary_read_only )
			{
				/** 
				* Stakeholders info.
				* Get users defined as stakeholders to save readable data
				*/			
				$_sql_ary = array();
				$_to_stakeholders = array();
				$stakeholdersValue = !empty(http_get_var('stakeholders'))? http_get_var('stakeholders'): [];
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
				//$DB->sql_transaction('begin');
				$_sql = "DELETE FROM projects_stakeholders WHERE project_id = ?";
				$sqlParams = [(int)$_project_id];
				$sqlParamsType = "i";
			
				$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				//$DB->sql_multi_insert( 'projects_stakeholders',$_sql_ary );
				foreach ($_sql_ary as $ary){
					if (!is_array($ary)){
						return false;
					}
					$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "projects_stakeholders", $ary);

					$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
					);
				}
				//$DB->sql_transaction('commit');
			}
			elseif($_vendor_prime_write) {
				#only update vendor prime stakeholder selection
				$_users_stakeholders = http_get_var('stakeholders');
				$_vendor_prime_stakeholder = app_users_data($_users_stakeholders[1]);
				$_sql_ary = array();
				$_sql_ary[] = array(
					'label_id' 		=> 1,
					'project_id'	=> (int)$_project_id,
					'name'			=> (string)$_vendor_prime_stakeholder['fullname'],
					'email'			=> (string)$_vendor_prime_stakeholder[ 'email' ],
					'user_id'		=> (int)$_vendor_prime_stakeholder['user_id'],
					'date_added'	=> date_get_current( true )
				);
				
				#Database include (stakeholders)
				//$DB->sql_transaction('begin');
				//$DB->query('DELETE FROM projects_stakeholders WHERE project_id='.(int)$_project_id.' AND label_id=1');
				$build_insert_result = $DB_old->sql_build_array_secure("MULTI_INSERT", "projects_stakeholders", $_sql_ary);

				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);
				foreach ($_sql_ary as $ary){
					if (!is_array($ary)){
						return false;
					}
					$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "projects_stakeholders", $ary);

					$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
					);
				}
				//$DB->sql_transaction('commit');
			}
			
			#save new stakeholder list
			$_sql_where = "s.user_id IS NOT NULL";
			$where_clause = ["query" => "s.user_id IS NOT NULL", "queryParams" => [], "queryParamsType" => ""];			
			$_new_stakeholders = app_stakeholders_data((int)$_project_id,$where_clause);
			
			#end values table
			/**
			* Calculate pct completion!
			*/
			$_project_preferences = json_decode( $_rs_data_project['system_preferences'], true );	

			#do we have "device_category_bits"?
			if (!empty($_rs_data_project['device_category_bits']) && $_rs_data_project['device_category_bits'] != 0) {
				$_filter_where = "((enabled = ?
					AND i.tiers & ? 
					AND i.platforms & ? 
					AND i.device_categories & ?) OR pitem.project_id = ?)
					AND c.tab IN (?)";
					
				$sqlParams = [
					1,
					(int)$_rs_data_project['bits'],
					(int)$_rs_data_project['platform_bits'],
					(int)$_rs_data_project['device_category_bits'],
					(int)$_project_id,
					'Device Specification'
				];
				$sqlParamsType = "iiiiis";
			} else {
				$_filter_where = "((enabled = ? 
					AND i.tiers & ? 
					AND i.platforms & ?) OR pitem.project_id = ?)
					AND c.tab IN (?)";
					
				$sqlParams = [
					1,
					(int)$_rs_data_project['bits'],
					(int)$_rs_data_project['platform_bits'],
					(int)$_project_id,
					'Device Specification'
				];
				$sqlParamsType = "iiiis";
			}
		
			$_sql = "
				SELECT 
				((SELECT 
					COUNT(i.category_id)
					FROM (categories_items i) 
					LEFT JOIN categories c ON (i.category_id = c.category_id) 
					LEFT JOIN projects_items pitem ON (pitem.item_id = i.item_id AND pitem.project_id = ?) 
					LEFT JOIN projects p ON (p.project_id = pitem.project_id) 
					WHERE " . $_filter_where . " AND (pitem.category_id > 0 OR pitem.category_id IS NOT NULL)
				) * 100 
				/ 
				(SELECT 
					COUNT(i.category_id)
					FROM (categories_items i) 
					LEFT JOIN categories c ON (i.category_id = c.category_id) 
					LEFT JOIN projects_items pitem ON (pitem.item_id = i.item_id AND pitem.project_id = ?) 
					LEFT JOIN projects p ON (p.project_id = pitem.project_id) 
					WHERE " . $_filter_where . "
				)) AS 'total_pct'";
		
			// Add project_id twice for both subqueries
			$fullSqlParams = array_merge(
				[(int)$_project_id],
				$sqlParams,
				[(int)$_project_id],
				$sqlParams
			);
			$fullSqlParamsType = "i" . $sqlParamsType . "i" . $sqlParamsType;
		
			$result = $DB_SECURE->query($_sql, $fullSqlParams, $fullSqlParamsType);
			$_data = $result->findOne();

			$_percentage_completion = array( 'total_pct'=>( $_data['total_pct'] ) ,'device_specification'=>0 , 'scope_matrix'=>0 );
			$_sql_ary = array();
			$_sql_ary['percentage_completion'] = (string)json_encode( $_percentage_completion );
			/**
			* Get actual values and just replace those we are really changing
			* Update extras field (list of contacts, etc)
			*/
			$_projects_extras = json_decode( $_rs_data_project['extras'], true );
			if( http_get_var('extras_contact_list') != '' )
			{
				$_projects_extras['contact_list'] = explode( ',', http_get_var('extras_contact_list') );
			}
			$_projects_extras['contact_list'] = !is_array( $_projects_extras['contact_list'] ) ? array() : $_projects_extras['contact_list'];
			$_sql_ary['extras'] = (string)json_encode( (array)$_projects_extras );
			#Update completion
			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "projects", $_sql_ary);

			$build_update_result['query'] .= " WHERE project_id = ?";
			$build_update_result['queryParams'][] = (int)$_project_id;
			$build_update_result['queryParamsType'] .= "i";
		
			$DB_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);

			#Rebuild tables
			sql_rebuild_tables( array( 'projects','projects_values' ) );
			
			###############FIND SUMMARY TAB MODIFICATIONS###
			#clean up stakeholders arrays
			foreach($_old_stakeholders AS $_key => $_data) {
				#remove unnecessary information
				unset($_old_stakeholders[$_key]['label_id']);
				unset($_old_stakeholders[$_key]['preferences']);
				unset($_old_stakeholders[$_key]['stakeholder_id']);
				unset($_old_stakeholders[$_key]['email']);
				unset($_old_stakeholders[$_key]['user_id']);
			}
			
			foreach($_new_stakeholders AS $_key => $_data) {
				#remove unnecessary information
				unset($_new_stakeholders[$_key]['label_id']);
				unset($_new_stakeholders[$_key]['preferences']);
				unset($_new_stakeholders[$_key]['stakeholder_id']);
				unset($_new_stakeholders[$_key]['email']);
				unset($_new_stakeholders[$_key]['user_id']);
			}

			#build old/new project data array, and compare to find the differences
			#old data
			$_tier = app_tiers_data($_old_project_data['tier_id']);
			$_platform = app_platforms_data($_old_project_data['platform_id']);
			$_project_type = app_project_type_data($_old_project_data['project_type_id']);		
			$_ta_date = ($_old_project_data['expected_date'] == '0000-00-00' ) ? '' : $_old_project_data['expected_date'];
			// localItem
			// $_ta_date = $_old_project_data['mb_expected_date'];
			if ($_ta_date=='') {
				$_ta_date = $_old_project_data['mb_expected_date'];
			}
			$_apn = ($_old_project_data['apn_id'] == '0')? '': $_old_project_data['apn_id'];
			if ($_apn == '') {
				$_apn = $_old_project_data['mb_apn_id'];
			}

			$_arr_old = array(
				'Tier' => $_tier['tier_name'],
				'Vendor' => $_old_project_data['vendor_name'],
				'Model Number' => $_old_project_data['model_name'],
				'OEM Codename' => $_old_project_data['oem_codename'],
				'MSA' => $_old_project_data['msa'],
				'NDA' => $_old_project_data['nda'],
				'Consumer M2M' => $_old_project_data['nda'],
				'Processing Type' => $_old_project_data['processing_type'],
				'Platform' => $_platform['app_platform_name'],
				'Project Type' => $_project_type['name'],
				'Certification Reuse' => $_old_project_data['certification_reuse'],
				'Device Type' => $_old_project_data['device_type'],
				'Release Type' => $_old_project_data['release_type'],
				'Details' => $_old_project_data['details'],
				'Expected TA Date' => $_ta_date ,						
				'APN' => $_apn,
				'Brand Scope' => $_old_project_data['brand'],
				'Brand Supported' => $_old_project_data['brand_supported'],
				'Stakeholders' => $_old_stakeholders,
			);

			#new data
			$_tier = app_tiers_data(http_get_var('tier'));
			$_platform = app_platforms_data(http_get_var('platform'));
			$_project_type = app_project_type_data(http_get_var('project_type'));
			$_ta_date = $_data_ta_date;
			if ($_ta_date=='') {
				$_ta_date = $_data_mb_ta_date;
			}
			$_apn = $_data_apn;
			if ($_apn == '') {
				$_apn = $_data_mb_apn;
			}
			
			$_arr_new = array(
				'Tier' => $_tier['tier_name'],
				'Vendor' => $data_vendor['vendor_name'],
				'Model Number' => http_get_var('model_name'),
				'OEM Codename' => http_get_var('oem_codename'),
				'MSA' => http_get_var('msa'),
				'NDA' => http_get_var('nda'),
				'Consumer M2M' => http_get_var('nda'),
				'Processing Type' => http_get_var('processing_type'),
				'Platform' => $_platform['app_platform_name'],
				'Project Type' => $_project_type['name'],
				'Certification Reuse' => http_get_var('certification_reuse'),
				'Device Type' => http_get_var('device_type'),
				'Release Type' => http_get_var('release_type'),
				'Details' => http_get_var('details'),
				'Expected TA Date' => $_ta_date,
				'APN' => $_apn,
				'Brand Scope' => http_get_var('brand'),
				'Brand Supported' => http_get_var('brandSupported'),
				'Stakeholders' => $_new_stakeholders,
			);
								
			#
			$_arr_diff = array();
			foreach($_arr_old AS $_key => $_data_old) {
				#check if the value matches
				if ($_data_old != $_arr_new[$_key]) {
					$_arr_diff[$_key] = array(
						'old' => $_data_old,
						'new' => $_arr_new[$_key],
					);
				}
			}
			
			#if stakeholders differences found, then unset the ones that are matching.  leave the differences in array.
			if (isset($_arr_diff['Stakeholders'])) {
				foreach($_arr_diff['Stakeholders']['old'] AS $_key => $_data) {
					if ($_data == $_arr_diff['Stakeholders']['new'][$_key]) {
						unset($_arr_diff['Stakeholders']['old'][$_key]);
						unset($_arr_diff['Stakeholders']['new'][$_key]);
					}
					else {
						#format into single line string
						$_string = $_arr_diff['Stakeholders']['old'][$_key]['label_name'].' - '.$_arr_diff['Stakeholders']['old'][$_key]['name'];
						$_arr_diff['Stakeholders']['old'][$_key] = $_string;
						
						$_string = $_arr_diff['Stakeholders']['new'][$_key]['label_name'].' - '.$_arr_diff['Stakeholders']['new'][$_key]['name'];
						$_arr_diff['Stakeholders']['new'][$_key] = $_string;
					}
				}
				
				#check if there are any new items in new stakeholder array, if so, format into one line string
				foreach($_arr_diff['Stakeholders']['new'] AS $_key => $_data) {
					if (is_array($_data)) {
						$_string = $_data['label_name'].' - '.$_data['name'];
						$_arr_diff['Stakeholders']['new'][$_key] = $_string;
					}
				}

				#implode into one line
				if (!empty($_arr_diff['Stakeholders']['old'])) {
					$_arr_diff['Stakeholders']['old'] = implode("; ",$_string = $_arr_diff['Stakeholders']['old']);
				}
				else {
					$_arr_diff['Stakeholders']['old'] = '';
				}
				$_arr_diff['Stakeholders']['new'] = implode("; ",$_string = $_arr_diff['Stakeholders']['new']);
			}
			
			#if brand scope, brand support, TA Date, or APN has changed, then replace the brand_support list with brand display name
			if (isset($_arr_diff['Expected TA Date']) OR isset($_arr_diff['Brand Scope']) OR isset($_arr_diff['APN']) OR isset($_arr_diff['Brand Supported'])) {
				#get brand display name from database
				$_brand_list = app_brands_data(null);
				
				#if APN is in arr_diff, then use brand display name to display APN list
				if (isset($_arr_diff['APN'])) {
					#get APN list
					$_apn_list = app_apns_data(null);
					
					# get Brand Supported and add in brand name to each APN
					$_brands_old = explode("::", $_arr_old['Brand Supported']);
					$_brands_new = explode("::", $_arr_new['Brand Supported']);

					#old APN
					$_apn_old = explode("::", $_arr_diff['APN']['old']);
					$_string = array();
					foreach($_brands_old AS $_key => $_brand) {
						$_string[] = $_brand_list[$_brand]['display_name'].' - '.$_apn_list[$_apn_old[$_key]]['apn_name'];
					}
					$_arr_diff['APN']['old'] = implode("; ", $_string);
					
					#new APN
					$_apn_new = explode("::", $_arr_diff['APN']['new']);
					$_string = array();
					foreach($_brands_new AS $_key => $_brand) {
						$_string[] = $_brand_list[$_brand]['display_name'].' - '.$_apn_list[$_apn_new[$_key]]['apn_name'];
					}
					$_arr_diff['APN']['new'] = implode("; ", $_string);
				}
				
				#if TA Date is in arr_diff, then use brand display name to display TA Date list
				if (isset($_arr_diff['Expected TA Date'])) {
					# get Brand Scope and add in brand name to each TA date
					$_brands_old = explode("::", $_arr_old['Brand Scope']);
					$_brands_new = explode("::", $_arr_new['Brand Scope']);

					#old TA Dates
					$_dates_old = explode("::", $_arr_diff['Expected TA Date']['old']);
					$_string = array();
					foreach($_brands_old AS $_key => $_brand) {
						$_string[] = $_brand_list[$_brand]['display_name'].' - '.$_dates_old[$_key];
					}
					$_arr_diff['Expected TA Date']['old'] = implode("; ", $_string);
					
					#new TA Dates
					$_dates_new = explode("::", $_arr_diff['Expected TA Date']['new']);
					$_string = array();
					foreach($_brands_new AS $_key => $_brand) {
						$_string[] = $_brand_list[$_brand]['display_name'].' - '.$_dates_new[$_key];
					}
					$_arr_diff['Expected TA Date']['new'] = implode("; ", $_string);
				}
				
				#if Brand scope is in arr_diff, then use brand display name to display brand scope list
				if (isset($_arr_diff['Brand Scope'])) {
					# get Brand scope
					$_brands_old = explode("::", $_arr_old['Brand Scope']);
					$_brands_new = explode("::", $_arr_new['Brand Scope']);
					
					#Old brand list
					$_string = array();
					foreach($_brands_old AS $_brand_key) {
						$_string[] = $_brand_list[$_brand_key]['display_name'];
					}
					$_arr_diff['Brand Scope']['old'] = implode("; ",$_string);
					
					#New brand list
					$_string = array();
					foreach($_brands_new AS $_brand_key) {
						$_string[] = $_brand_list[$_brand_key]['display_name'];
					}
					$_arr_diff['Brand Scope']['new']  = implode("; ",$_string);
				}
				
				#if Brand supported is in arr_diff, then use brand display name to display brand supported list
				if (isset($_arr_diff['Brand Supported'])) {
					# get Brand scope
					$_brands_old = explode("::", $_arr_old['Brand Supported']);
					$_brands_new = explode("::", $_arr_new['Brand Supported']);
					
					#Old brand list
					$_string = array();
					foreach($_brands_old AS $_brand_key) {
						$_string[] = $_brand_list[$_brand_key]['display_name'];
					}
					$_arr_diff['Brand Supported']['old'] = implode("; ",$_string);
					
					#New brand list
					$_string = array();
					foreach($_brands_new AS $_brand_key) {
						$_string[] = $_brand_list[$_brand_key]['display_name'];
					}
					$_arr_diff['Brand Supported']['new'] = implode("; ",$_string);
				}
			}
			
			#save modifications into the history_projects_items table
			if (!empty($_arr_diff) AND (!$_summary_read_only OR $_project_details_write)) {
				$_sql_ary_diff = array();
				foreach ($_arr_diff AS $_item_name => $_details) {
					#if this is project details field.  check if there are any html font tags, we want to strip it out to avoid errors.
					if ($_item_name=='Details') {
						$_details['old'] = strip_tags($_details['old']);
						$_details['new'] = strip_tags($_details['new']);
					}
					
					$_sql_ary_diff[] = array(
						'project_id'	=> (int)$_project_id,
						'item_id'		=> 0,
						'item_name'		=> (string)$_item_name,
						'old_value'		=> (string)'{"selected_value":"'.$_details['old'].'"}',
						'new_value'		=> (string)'{"selected_value":"'.$_details['new'].'"}',
						'date_added'	=> date_get_current( true ),
						'user_id'		=> (int)$Session->user['U_USER_ID']
					);
				}
				
				#Database include (stakeholders)
				//$DB->sql_transaction('begin');
				//$DB->sql_multi_insert( 'history_projects_items',$_sql_ary_diff );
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
				//$DB->sql_transaction('commit');
			}
			
			# 
			$_return = (http_get_var(_Q_VAR_TASK)==='save')?_PAGE_FORM:_PAGE_MAIN;
		}				
		#Audit
		if( $_success ){
			$_audit = array(
				(string)$_rs_data_project['project_name'],
				(string)$_rs_data_project['model_number'],
				(string)$_rs_data_project['oem_codename'],
				$data_vendor['vendor_name']
			);
			system_set_audit( string_get_word( 'Modified project' ), $_audit );
		}
		#Unset
		unset( $_rs_data_project );
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$message);
		}else{
			$Session->AssignMessage( $_message);
			if (http_get_var('do')=='save-continue')
				html_send_header( http_get_link('charters',array_merge( array( 'do'=>_Q_ACT_MAIN, 'id'=>http_get_var('id') ),$_http_qry_str) ) );
			elseif( $_return == _PAGE_FORM )
				$this->Main();
			else
				html_send_header( http_get_link('index',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	 * Clone Project
	 * @return bool
	 */
	private function CloneProject(){
		global $DB,$DB_SECURE,$Session;

		try {
			$validateData = array_merge($_POST);

			$validationRules = [
				[
					'id' => 'id',
					'rules' => ['numeric']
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

		#
		$_message = '';
		$_success = true;
		$_return = _PAGE_MAIN;
		$_project_id = $_parent_id = http_get_var(_Q_VAR_ID);
		$_release_id = 1;
		$_rs_data_project = null;
		$_http_qry_str = array( 
			_Q_VAR_PAGE=>(int)http_get_var(_Q_VAR_PAGE),
			_Q_VAR_ORDER=>(string)http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX=>(string)http_get_var(_Q_VAR_SEARCHBOX)
		);
		/**
		* The user has access to this page?
		*/
		if( (bool)$preferences['group_preferences']['projects']['add'] === true )
		{
			trigger_error( string_get_word( 'Sorry, you have reach a page that does not exist.'), E_USER_ERROR );
		}
		# Data array
		$validate = array(
			array('n',_Q_VAR_ID,'No ID has been defined')
		);
		if ( !http_validate_data( $validate ) ){
			$_message = $Session->GetMessage();
			$_success = false;
			$_return = _PAGE_FORM;
		}
		/**
		* Get selected project		
		*/
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$_rs_data_project = app_projects_data( (int)$_project_id );		
		if( (int)$_rs_data_project['parent_id'] > 0 ) #We are trying to clone a MR (this is NOT permitted)
		{
			#We set the project id to the parent project... and get the data
			$_parent_id = $_project_id = (int)$_rs_data_project['parent_id'];
		}
		/*
		* Find the latest MR
		*/
		$where_clause = [
			'query' => "",
			'queryParams' => [],
			'queryParamsType' => ''
		];
		if( http_get_var('task') == 'release' )
		{
			$where_clause['query'] = "parent_id=?";
			$where_clause['queryParams'][] = (int)$_project_id;
			$where_clause['queryParamsType'] = "i";

			$_sql_where = 'parent_id = ' . (int)$_project_id ;
			$_sql_sort = 'r.custom_order DESC';
			$_sql_limit = 1 ;
			list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
			$_rs_data_project = array_values( (array)app_projects_data( null, $where_clause, $_sql_group, $_sql_sort, $_sql_limit ) );
			if( (int)$_rs_data_project[0]['project_id'] > 0 )
			{
				$_project_id = $_rs_data_project[0]['project_id']; #Assign new project id.. usually the latest MR							
				/**
				* Get the next MR release..
				*/
				$_sql_where = 'custom_order > ' . (int)$_rs_data_project[0]['release_order'] ;
				$_sql_sort = 'custom_order ASC';
				$_sql_limit = 1 ;
				$_rs_data_releases = array_values( app_releases_data( null, $_sql_where, $_sql_group, $_sql_sort, $_sql_limit ) );				
			}else{
			
			}
			$_sql_where = $_sql_sort = $_sql_limit = '';
		}
		/**
		* Get selected project		
		*/
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$_rs_data_project = app_projects_data( (int)$_project_id );
		/*
		* Check if we need to clone or create a maintenance release
		*/
		switch( http_get_var('task') )
		{
			case('clone'):
				$_project_name = $_slug_name = 'Clone from ';
				$_parent_id = 0;				
				$_release_type = 'release_type';
				$_project_type = 'project_type_id';
			break;
			case('release'):
				$_project_name = '';
				$_release_id = ( (int)$_rs_data_releases[0]['release_id'] > 0 ) ? $_rs_data_releases[0]['release_id'] : 2 ;
				$_slug_name = 'mr';
				$_release_type = "'Maintenance Release'";
				$_project_type = "2";
			break;
		}
		/**
		*
		*/
		if( $_success )
		{
			#Clone the project... 
			$_sql = "
				INSERT INTO projects (
					project_name, vendor_id, submitter_id, model_name,
					model_number, 
					model_data_verification_status,
					model_data_verification_user_id,
					model_data_verification_date,
					model_data_verification_history,
					oem_codename, msa, nda, consumer, project_type_id, submission_date,
					revision_date, modified_by, apn_id, mb_apn_id, expected_date, mb_expected_date, details,
					tier_id, device_category_id, date_added, date_modified, is_enabled, images, locked,
					owner_id, `status`, keywords, platform_id, workflow, multibrand,
					parent_id, slug, device_type, release_type, certification_reuse, brand,
					ddr_id, percentage_completion, draft, system_preferences, extras, release_id, processing_type, asbuilt_project_id
				) 
				SELECT 
					CONCAT(?, project_name),
					vendor_id,
					?,
					model_name,
					model_number,
					model_data_verification_status,
					model_data_verification_user_id,
					model_data_verification_date,
					model_data_verification_history,
					CONCAT(?, oem_codename),
					msa,
					nda,
					consumer,
					?,
					?,
					revision_date,
					?,
					apn_id,
					mb_apn_id,
					expected_date,
					mb_expected_date,
					details,
					tier_id,
					device_category_id,
					?,
					NULL,
					is_enabled,
					images,
					locked,
					?,
					'OPEN',
					keywords,
					platform_id,
					workflow,
					multibrand,
					?,
					CONCAT(slug, '-', ?),
					device_type,
					?,
					certification_reuse,
					brand,
					ddr_id,
					percentage_completion,
					1,
					system_preferences,
					extras,
					?,
					processing_type,
					asbuilt_project_id
				FROM
					projects 
				WHERE project_id = ?";
		
			$sqlParams = [
				$_project_name,
				(int)$Session->user['U_USER_ID'],
				$_project_name,
				$_project_type,
				date_get_current(),
				(int)$Session->user['U_USER_ID'],
				date_get_current(true),
				(int)$Session->user['U_USER_ID'],
				$_parent_id,
				string_create_slug(array($_slug_name)),
				$_release_type,
				$_release_id,
				(int)$_project_id
			];
		
			$sqlParamsType = "sisssisiissii";
		
			$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			$_new_project_id = $DB_SECURE->getLastInsertId();

			#Clone the project items... 
			$_sql = "
				INSERT INTO projects_items (
					category_id, category_name, category_order, category_properties,
					tab, tab_access, tab_order, item_id,
					item_name, item_order, item_description, item_properties,
					project_id, date_added, description, description_redable, project_version, user_id,
					data_verification_status,
					data_verification_user_id,
					data_verification_date,
					data_verification_history
				) 
				SELECT 
					category_id,
					category_name,
					category_order,
					category_properties,
					tab,
					tab_access,
					tab_order,
					item_id,
					item_name,
					item_order,
					item_description,
					item_properties,
					?,
					?,
					description,
					description_redable,
					project_version,
					user_id,
					data_verification_status,
					data_verification_user_id,
					data_verification_date,
					data_verification_history
				FROM
					projects_items
				WHERE project_id = ?";
		
			$sqlParams = [
				(int)$_new_project_id,
				date_get_current(true),
				(int)$_project_id
			];
		
			$sqlParamsType = "isi";
		
			$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			#if items are under Additional Tab->Project Closure checklist, then we'll clear all data verification related data on the items, EXCEPT for the following items
			# 1123, 1124, 1125
			$_sql = "
				UPDATE projects_items
				SET 
					data_verification_status = NULL, 
					data_verification_user_id = NULL, 
					data_verification_date = NULL, 
					data_verification_history = NULL
				WHERE project_id = ? 
				AND category_id = ? 
				AND item_id NOT IN (?, ?, ?)";

			$sqlParams = [(int)$_new_project_id, 114, 1123, 1124, 1125];
			$sqlParamsType = "iiiii";

			$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			
			#we'll delete the following items under Project Closure checklist as they are always different on next release
			#1132    Software Version
			#1133    SVN Number
			#1141    Baseband Version
			#1142    Build Number
			#1172    Security Patch Level
			#1223    MR FOTA Date
			$_sql = "
				DELETE FROM projects_items
				WHERE project_id = ? 
				AND item_id IN (?, ?, ?, ?, ?, ?)";

			$sqlParams = [
				(int)$_new_project_id,
				1132, 1133, 1141, 1142, 1172, 1223
			];
			$sqlParamsType = "iiiiiii";

			$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			
			#if items are under Project Assets, then we'll delete them because we do not want to carry them over to new MR.
			$_sql = "
				DELETE FROM projects_items
				WHERE project_id = ? 
				AND tab = ?";

			$sqlParams = [
				(int)$_new_project_id,
				'Project Assets'
			];
			$sqlParamsType = "is";

			$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			
			#if this is MR release, we clone the users_projects as well
			if (http_get_var('task') == "release") {
				$_sql = "
					INSERT INTO users_projects (
							project_id, user_id, project_charter, issues_tracker, asbuilt
					) 
					SELECT 
							?,
							user_id,
							project_charter,
							issues_tracker,
							asbuilt
					FROM users_projects
					WHERE project_id = ?";

				$sqlParams = [
					(int)$_new_project_id,
					(int)$_project_id
				];
				$sqlParamsType = "ii";

				$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				
				//we clone the stakeholder list as well
				$_sql = "
					INSERT INTO projects_stakeholders(
							label_id, project_id, NAME, email, date_added, user_id
					)
					SELECT 
							label_id,
							?,
							name,
							email,
							date_added,
							user_id
					FROM projects_stakeholders
					WHERE project_id = ?";

				$sqlParams = [
					(int)$_new_project_id,
					(int)$_project_id
				];
				$sqlParamsType = "ii";

				$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			}
			
			#Rebuild tables
			sql_rebuild_tables( array( 'projects' ) );
			/*
			#Send email notification 
			if( config_load('mail_enabled') )
			{
				#
				require_once('functions.mail.php');
				# Init
				$_args = array(  );
				$_subject = string_get_word( 'Project ' . (string)$_rs_data_project['project_name']  . ' has been cloned' );
				$_template	= 'project_cloned';
				$_to = null;
				$_attachements = array();
				#
				$_keys = array( 
					'%submitter_name%',
					'%vendor_name%',
					'%project_name%',
					'%model_name%',
					'%oem_codename%',
					'%project_url%'
				);
				$_values = array(  
					(string)$Session->user['U_FULL_NAME'],
					(string)$_rs_data_project['vendor_name'],
					(string)$_rs_data_project['project_name'],
					(string)$_rs_data_project['model_name'],
					(string)$_rs_data_project['oem_codename'],
					(string)http_get_link('projects',array( ))
				);				
				$_from = null;
				$_lang = 'en';
				#
				list( $_to, $_from, $_content, $_use_template ) = mail_prepare( $_template, $_keys, $_values, $_to, $_from, $_lang );
				#
				$_email_sent = mail_send( $_to,	$_from,	$_subject, $_content,	$_use_template, $_attachements );
			}
			*/
			#
			$_message = sprintf( string_get_word('Project %s has been cloned, please modify the information below to suit your new project.'), $_rs_data_project['project_name'] );
		}				
		#Audit
		if( $_success ){
			$_audit = array(
				(string)$_rs_data_project['project_id'],
				(string)$_rs_data_project['project_name'],
				(string)$_rs_data_project['model_number'],
				(string)$_rs_data_project['oem_codename'],
				$data_vendor['vendor_name']
			);
			system_set_audit( string_get_word( 'Cloned project' ), $_audit );
		}
		#Unset
		#Return info
		$Session->AssignMessage( $_message );
		$_http_qry_str = array(
			'id' => $_new_project_id
		);
		html_send_header( http_get_link('charters',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
		return true;
	}
	/**
	 * Send email notification with missing items (follow up)
	 * 
	 * @return string Message containing error or succes for recovering password
	 */
	private function SendNotificationToOEM(){
		global $DB,$Session;
		#Couple of seconds of delay, this maker the animation looks cool!
		sleep(3);
		$success = true;
		$message = 'Your email has been sent. <br /> Thank you';
		return http_json_return($success,$message);
		exit();		
	}
	/**
	*
	*/
	function Upload(){
		global $Session, $DB,$DB_SECURE,$DB_old;
		
		$_success = true;
		$_first_row = true; # Do not show the first line
		$_project_id = http_get_var('project_id');
		/**
		* We need to know if the user has access to this project
		*/
		if( !app_user_project_access( (int)http_get_var('id'), (int)$Session->user['U_USER_ID'] ) ){
			$_success = false;
			$_message = string_get_word('Sorry, you dont have access to this project');
		}		
		#
		if( $_success ){
			#Init upload class
			require_once ( 'class.upload.php' );
			$upload = new Upload();

			$upload->set_allowed_extensions( array( 'csv' ) );
			$file = $upload->form_upload('files');
			
			#
			if ($file->init_error){
				$error = $file->error[0];
			}	

			#Set the max filesize
			$allowed_filesize = 5 * 1024 * 1024;
			if( $allowed_filesize )
				$file->upload->set_max_filesize( (int)$allowed_filesize );
			#Clean the filename
			$file->clean_filename('real');
			#Store file in server
			if ( !$error ){
				$file_hash = md5_file( $_FILES['files']['tmp_name'] );#Hash before we move it
				// $file->move_file( 'uploads/temp',true,true,0644 );
			}
			#
			if (sizeof($file->error)){
				// $file->remove();
				// $_message = $file->error[0];
				// $_success = false;
			}
		}	
		/**
		* The file is uploaded lets parse it and include it in the database
		*/		
		if( $_success ){
			#store all cell values in this array
			$sheet_cell_value = array();

			$file_to_read = fopen($_FILES['files']['tmp_name'], 'r');
			$data = fgetcsv($file_to_read);

			if($file_to_read !== FALSE){
				$rowIndex = 1;				
				while(($data = fgetcsv($file_to_read)) !== FALSE){
					//we leave out first row which is the header row
					if ($rowIndex > 1) {
						//store entire row of cells into array first
						$cells = array();
						for($i = 0; $i < count($data); $i++) {
							$cells[$i] = $data[$i];
						}
						$sheet_cell_value[$rowIndex] = $cells;
						
						#Validate if we have an error... 
						$_format_error = '';
						#
						$_final_data[ $cells[0] ] = array(
							'col_1' 		=> (string)$cells[4],
							'col_2' 		=> (string)$cells[5],							
							'return_item_id' 			=> (int)$cells[0],
							'return_category' 		=> (string)$cells[1],
							'return_item_name' 		=> (string)$cells[2],
							'return_description' 	=> (string)$cells[3],
							'return_value' 				=> (string)$cells[4],
							'return_comment' 			=> (string)$cells[5],
							#Create some special return values to chos errors and warnings..
							'format_error'				=> $_format_error
						);
						$item_id = $category = $item_name = $description = $imported_value = $comment = '';
					}
					$rowIndex++;
				}					
				fclose($file_to_read);
			}
			//debug_screen($_final_data);
			
			/*
			require_once( 'PHPExcel/PHPExcel.php' );
			$objReader = PHPExcel_IOFactory::createReader('Excel5');
			$objReader->setReadDataOnly(true);
			$objPHPExcel = $objReader->load( $file->destination_file );
			$objWorksheet = $objPHPExcel->getActiveSheet();
			#
			foreach ($objWorksheet->getRowIterator() as $row) {
				
				if ( !$_first_row ){
					$cellIterator = $row->getCellIterator();
					$cellIterator->setIterateOnlyExistingCells(false);				
					#Reset all fields..
					foreach( $this->XMLIssuesFields as $field ){
						${$field} = '';
					}
					#For each row we get the valuess
					foreach ($cellIterator as $cell) {
						if (!is_null( $cell->getValue() )) {					
							${ $this->import_fields[  (int)$cell->columnIndexFromString ( $cell->getColumn() ) ] } = $cell->getValue();
						}
					}
					// We MUST have a final value, if not there is no point including it in the database.
					if( !empty( $imported_value ) && (int)$item_id > 0 )
					{
						#Validate if we have an error... 
						$_format_error = '';
						#
						$_final_data[ $item_id ] = array(
							'col_1' 		=> (string)$imported_value,
							'col_2' 		=> (string)$comment,							
							'return_item_id' 			=> (int)$item_id,
							'return_category' 		=> (string)$category,
							'return_item_name' 		=> (string)$item_name,
							'return_description' 	=> (string)$description,
							'return_value' 				=> (string)$imported_value,
							'return_comment' 			=> (string)$comment,
							#Create some special return values to chos errors and warnings..
							'format_error'				=> $_format_error
						);
					}
					$item_id = $category = $item_name = $description = $imported_value = $comment = '';
				}
				$_first_row = false;				
			}
			*/
		}
		
		# Parse the received information to include it in the database safely.
		if( $_success ){
			$_sql_where = $_sql_group = $_sql_sort = $_sql_limit = $_sql_offset = '';
			$_sql_where = $DB_old->sql_in_set( 'i.item_id' , array_keys( $_final_data ), false, true );		
			$where_clause = $DB_old->sql_in_set_secure( 'i.item_id' , array_keys( $_final_data ), false, true );		
			list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
			$_data_items = app_categories_items_data( null,$where_clause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );
			#values table			
			$_sql_ary = array();
			#
			foreach( $_final_data as $_item_id => $_columns ){
				$_cat_props = json_decode( $_data_items[ $_item_id ]['category_properties'] ,true );
				$_description_readable = $_data_items[ $_item_id ]['tab']
					."\n".$_data_items[ $_item_id ]['category_name']
					."\n".$_cat_props[ 'main_column' ].': '.$_data_items[ $_item_id ]['item_name'];				
				#for each column category
				$_cols_description = null;
				foreach( $_columns as $_column => $_column_value ){
					$_final = null;
					if( $_column == 'col_1' || $_column == 'col_2' )
					{
						/**
						* If $_column_value is an array, we SUM its values, assuming we are using bit comparison tables (standard procedure)
						*/
						if( is_array( $_column_value ) )
						{
							$_column_value = array_sum( array_values( $_column_value ) );
						}						
						#
						$_description_readable .= "\n".$_cat_props[ 'cols' ][ $_column ]['title'].': '.$_column_value;
						/*
						$_cols_description[ $_column ] = array( 
							'title' 					=> $_cat_props[ 'cols' ][ $_column ]['title'],
							'size' 						=> $_cat_props[ 'cols' ][ $_column ]['size'],
							'selected_value' 	=> $_column_value
						);*/
						#We validate the real value (col_1) against the proper expected value to show an error 
						if( $_column == 'col_1' )
						{
							$_item_properties = json_decode( $_data_items[ $_item_id ]['item_properties'], true );
							$_var_type 		= $_item_properties['col_1']['var_type'];
							$_var_format 	= $_item_properties['col_1']['var_format'];
							$_data_source = $_item_properties['col_1']['source'];
							$_format_error = '';
							
							switch( $_var_type )
							{
								case('textbox'):
									
								break;
								case('option'):									
									#Check the data against the source for this dropdwon
									$_options = array_values( app_get_field_type( $_data_source, '', 'array' ) );
									
									#if user used 'yes/no' answer on an supported/not supported option, then we translate for them
									if ($_data_source=='applicable_all') {
										if (strtolower($_column_value)=='yes') {
											$_column_value='Supported';
										}
										elseif(strtolower($_column_value)=='no') {
											$_column_value='Not Supported';
										}
										elseif(strtolower($_column_value)=='n/a') {
											$_column_value='Not Applicable';
										}
									}
									elseif($_data_source=='yes_no_option') {
									#if yes/no option, format it to captialize the first letter only
										if (strtolower($_column_value)=='yes') {
											$_column_value='Yes';
										}
										elseif(strtolower($_column_value)=='no') {
											$_column_value='No';
										}
										elseif(strtolower($_column_value)=='n/a') {
											$_column_value='No';
										}
									}
									elseif ($_data_source=='3gpp_release') {
									#if 3gpp_release option did not include the word 'Release', we can try to prepend it to the input value, we assume user only input a numeric value
										if (strpos($_column_value,'Release')===false) {
											$_column_value = 'Release '.trim($_column_value);
										}
									}
									elseif (in_array($_data_source,array('positioning_methods','yes_no_applicable','supl_options'))) {
									#if user enter 'n/a', we translate it to not applicable
										if (strtolower($_column_value)=='n/a') {
											$_column_value='Not Applicable';
										}
									}
									elseif (in_array($_data_source,array('wispr_options','sim_wifi_auth'))) {
									#if user enter 'n/a', we translate it to not supported
										if (strtolower($_column_value)=='n/a') {
											$_column_value='Not Supported';
										}
									}
									
									if( !in_array( $_column_value , $_options ) )
									{
										$_format_error = 'Please correct this value. Acceptable values are: ' . implode( ',', $_options ) ;
									}
								break;
								case('option_multiple'):
									$_options = ( app_get_field_type( $_data_source, '', 'array' ) );
									/**
									* Parse the column value.. this is mostly for frecuency bands which are included as values separated by /
									*/
									
									if (in_array($_data_source,array('bands_dual','bands_lte'))) {
									#if user enter 'n/a', we translate it to not applicable
										if (strtolower($_column_value)=='n/a') {
											$_column_value='Not Applicable';
										}
									}
									
									#can use ", to separate choices
									$_column_value_parsed = array_map('trim',array_map('strtolower', explode(',', $_column_value ) ) );
									
									foreach( $_options as $_id => $_value  )
									{
										if( in_array( strtolower( $_value ) , $_column_value_parsed ) )
										{
											$_final[] = $_id;
										}
									}
									$_column_value = array_sum(array_values($_final ?? []));
									if( (int)$_column_value <= 0 )
									{
										$_format_error = 'Please correct this value. Acceptable values are: ' . implode( ',', $_options ) ;
									}
								break;
								case('option_multiple_id'):
									$_options = ( app_get_field_type( $_data_source, '', 'array' ) );
									/**
									* Parse the column value.. this is mostly for frecuency bands which are included as values separated by /
									*/
									
									if (in_array($_data_source,array('bands_lte_id','bands_nr_id'))) {
									#if user enter 'n/a', we translate it to not applicable
										if (strtolower($_column_value)=='n/a') {
											$_column_value='Not Applicable';
										}
									}
									
									#can use ","to separate choices
									$_column_value_parsed = array_map('trim',array_map('strtolower', explode(',', $_column_value ) ) );
									
									foreach( $_options as $_id => $_value  )
									{
										if( in_array( strtolower( $_value ) , $_column_value_parsed ) )
										{
											$_final[] = $_id;
										}
									}
									$_column_value = implode(",",$_final ?? [] );
									if( count((array)$_column_value) <= 0 )
									{
										$_format_error = 'Please correct this value. Acceptable values are: ' . implode( ',', $_options ) ;
									}
								break;
								default:
								$_format_error = 'This field does not support Import feature.  Please use the web form to input the value.';
							}							
							$_final_data[ $_item_id ]['format_error'] = $_format_error;
						}
						/**/
						$_cols_description[ $_column ] = array( 
							'title' 					=> $_cat_props[ 'cols' ][ $_column ]['title'],
							'size' 						=> $_cat_props[ 'cols' ][ $_column ]['size'],
							'selected_value' 	=> $_column_value
						);
					}
				}
				#
				$_description = array(
					'main_column' => array( $_cat_props[ 'main_column' ],$_data_items[ $_item_id ]['item_name'] ),
					'cols' 				=> $_cols_description,
					'expand' 			=> (bool)$_cat_props['expand'],
					'desc_field' 	=> (bool)$_cat_props['desc_field'],					
				);
				#
				$_sql_ary[] = array(
					'category_id' 				=> (int)$_data_items[ $_item_id ]['category_id'],
					'category_name' 			=> (string)$_data_items[ $_item_id ]['category_name'],
					'category_order' 			=> (int)$_data_items[ $_item_id ]['category_order'],
					'category_properties' => (string)$_data_items[ $_item_id ]['category_properties'],
					'tab' 								=> (string)$_data_items[ $_item_id ]['tab'],
					'tab_access' 					=> (string)$_data_items[ $_item_id ]['tab_access'] ?? "0",
					'tab_order' 					=> (string)$_data_items[ $_item_id ]['tab_order'],
					'item_id' 						=> (int)$_item_id,
					'item_name' 					=> (string)$_data_items[ $_item_id ]['item_name'],					
					'item_order' 					=> (string)$_data_items[ $_item_id ]['item_order'],
					'item_description' 		=> (string)$_data_items[ $_item_id ]['item_description'],
					'item_properties' 		=> (string)$_data_items[ $_item_id ]['item_properties'],					
					'project_id'					=> (int)$_project_id,
					'date_added' 					=> date_get_current( true ),
					'description' 				=> json_encode( $_description ),
					'description_redable' => $_description_readable,
					'project_version' 		=> config_load('latest_project_charter_version'),
					'session_id' 					=> $Session->user['S_ID'],
				);
			}

			#Unset
			unset($_data_items);
			#Database include
			$_sql = "
				DELETE FROM temp_projects_items 
				WHERE session_id = ?";

			$sqlParams = [(string)$Session->user['S_ID']];
			$sqlParamsType = "s";

			$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);

			foreach ($_sql_ary as $ary){
				if (!is_array($ary)){
					return false;
				}
				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "temp_projects_items", $ary);


				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);
			}
		}
		#		
		$_output = array(
			'name' 	=> $file->uploadname,
			"size" 	=> $file->filesize,
			"delete_url"	=> "#restricted",
			"delete_type"	=> "DELETE",
			"type"				=> $file->mimetype,
			"data"				=> json_encode($_final_data)
		);
		http_json_return( $_success, $_message, $_output, true, true );
	}
	/**
	 * Screen for user access
	 * @return bool
	 */
	private function UserAccess(){
		global $Session,$DB,$DB_SECURE,$hiddens;
		global $data_project,$data_users,$data_users_stakeholders;

		try {
			$validateData = array_merge($_POST);

			$validationRules = [
				[
					'id' => 'id',
					'rules' => ['numeric']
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
		#		
		$_project_id = (int)http_get_var(_Q_VAR_ID);
		#
		$data_project = app_projects_data( (int)$_project_id );
		/**
		* Users list.. the first one without any vendor and then only the vendors for the project
		* We exclude the groups that can see all projects and those with different tiers
		*/
		$_sql = "
			SELECT u.user_id, CONCAT(firstname, ' ', lastname) as fullname, u.company, 
				u.email, u.group_id, g.name as group_name, g.name as custom_order, 
				g.preferences, u.enabled
			FROM users AS u
			LEFT JOIN groups AS g ON (u.group_id = g.group_id)
			WHERE user_id NOT IN (
				SELECT user_id 
				FROM users_references 
				WHERE ref_type = ?
			)
			UNION
			SELECT u.user_id, CONCAT(firstname, ' ', lastname) as fullname, u.company, 
				u.email, u.group_id, g.name as group_name, g.name as custom_order, 
				g.preferences, u.enabled
			FROM users AS u
			LEFT JOIN groups AS g ON (u.group_id = g.group_id)
			LEFT JOIN users_references AS r ON (u.user_id = r.user_id)
			WHERE related_id = ? AND ref_type = ?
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

			// Check if group has any charter tabs enabled
			$_has_charter_access = false;
			if (isset($_group_preferences['tabs']) && is_array($_group_preferences['tabs'])) {
				foreach ($_group_preferences['tabs'] as $_tab_config) {
					if (is_array($_tab_config) && (bool)$_tab_config[0] === true) {
						$_has_charter_access = true;
						break;
					}
				}
			}

			if (in_array($data_project['tier_id'], $_tiers) && 
				!(bool)$_group_preferences['projects']['show_all'] && 
				$_data['enabled'] == 1 &&
				$_has_charter_access) {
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
		template_load( 'charters.access' );
		system_garbage_collection();
		return true;		
	}
	/**
	*
	*/
	function UserAccessSave(){
		global $Session, $DB,$DB_SECURE,$DB_old;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('index',array( 'do'=>'main' )) );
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
				WHERE u.stakeholder_id > 0 AND project_id = ?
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
			//$DB->sql_transaction('begin');
			$_sql = "
				DELETE FROM users_projects 
				WHERE project_id = ?";

			$sqlParams = [(int)$_project_id];
			$sqlParamsType = "i";

			$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			//$DB->sql_multi_insert( 'users_projects',$_sql_ary );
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
			//$DB->sql_transaction('commit');	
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
				html_send_header( http_get_link('index',array_merge( array( 'do'=>_Q_ACT_MAIN ),(array)$_http_qry_str) ) );
			return true;
		}
		return true;
	}
	/**
	 * Bulk Backfill 
	 * @return bool
	 */
	private function BulkBackfill(){
		global $Session,$DB,$hiddens,$pagination,$message,$preferences;
		global $data_categories_items,$data_selected_item,$data_projects,$data_OEMs;

		try {
			$validateData = array_merge($_POST);

			$validationRules = [
				[
					'id' => 'item_list_search',
					'fieldName' => 'Field',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select a valid option from the dropdown menu.',
				],
				[
					'id' => 'item_id_search',
					'fieldName' => 'Item ID',
					'rules' => ['numeric'],
					'errorMessage' => 'Numeric value only.',
				],
				[
					'id' => 'item_name_search',
					'fieldName' => 'Item Name',
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
				],
				[
					'id' => 'oem_id',
					'fieldName' => 'OEM',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select a valid option from the dropdown menu.',
					'mandatory' => isset($validateData['oem_id'])
				],
				[
					'id' => 'project_id',
					'fieldName' => 'Project',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select a valid option from the dropdown menu.',
					'mandatory' => isset($validateData['project_id'])
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);

				html_send_header( http_get_link('charters',array( 'do'=>'bulk_backfill' )) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('charters',array( 'do'=>'bulk_backfill' )) );
			return true;
		}

		/**
		* The user has access to this page?
		*/
		if( (bool)$preferences['access']['bulk_backfill'] != true )
		{
			trigger_error( string_get_word( 'Sorry, you have reach a page that does not exist.'), E_USER_ERROR );
		}
		
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'charters',
			_Q_VAR_ACTION		=> 'bulk_backfill'
		);		
				
		#1-look for item id selection
		if (!empty($_POST['item_list_search'])) {
			$data_selected_item = app_categories_items_data($_POST['item_list_search']);
		}
		elseif(!empty($_POST['item_id_search'])) {
			
			$data_selected_item = app_categories_items_data($_POST['item_id_search']);
			
			if ($data_selected_item ==null) {
				$data_selected_item['error_message']['item_id_search'] = "Invalid item ID.  Please try again";
			}
		}
		elseif(!empty($_POST['item_name_search'])) {
			$where_clause = [
				"query" => "enabled=? AND item_name=?",
				"queryParams" => [1, trim($_POST['item_name_search'])],
				"queryParamsType" => "is"
			];
			$data_selected_item = app_categories_items_data(null,$where_clause,'','category_id,item_order');
				
			if ($data_selected_item == null) {
				$data_selected_item['error_message']['item_name_search'] = "Invalid item name.  Please try again";
			} 
			else {
				$data_selected_item = array_shift($data_selected_item);
			}
		}
		
		#if we have a selected item
		if (isset($data_selected_item['category_id'])) {
			#add item_id into hidden array
			$hiddens['item_id_search'] = $data_selected_item['item_id'];
			
			#check if we have an OEM selected
			if (empty($_POST['oem_id'])) {
				#get all OEMs
				$data_OEMs = app_vendors_data(null);
			}
			else {
				#save selected oem_id
				$data_selected_item['oem_id'] = $_POST['oem_id'];

				#get selected OEM name
				$data_OEMs = app_vendors_data($_POST['oem_id']);

				#add item_id into hidden array
				$hiddens['oem_id'] = $_POST['oem_id'];
				$hiddens['oem_name'] = $data_OEMs['vendor_name'];	

				#check if we have a project id selected
				if (empty($_POST['project_id'])) {
					$whereArray = [
						'query' => 'p.vendor_id=? AND p.release_id<=1',
						'queryParams' => [$_POST['oem_id']],
						'queryParamsType' => "i"
					];
					#get all projects that are under the selected OEM
					$data_projects = app_projects_data(null,$whereArray,'','v.vendor_name,p.project_name,p.release_id');
				}
				else {
					#save selected project_id
					$data_selected_item['project_id'] = $_POST['project_id'];
					
					$whereArray = [
						'query' => 'p.project_id=? OR p.parent_id=?',
						'queryParams' => [(int)$_POST['project_id'], (int)$_POST['project_id']],
						'queryParamsType' => "ii"
					];

					#get all releases of this project
					$data_projects = app_projects_data(null,$whereArray,'','v.vendor_name,p.project_name,p.release_id');
					
					#extract all release data into array
					$_project_releases = array();
					foreach($data_projects AS $_project_id => $_release_data) {
						$_release_name = ($_release_data['release_name']=='')?'LAUNCH':$_release_data['release_name'];
						$_project_releases[$_release_data['project_id']] = array(
							'project_id' 	=> $_release_data['project_id'],
							'release_name'	=> $_release_data['release_name'],
							'release_id'	=> $_release_data['release_id'],
							'project_name' 	=> $_release_data['project_name'],
							'oem_codename'	=> $_release_data['oem_codename'],
							'commercial_name'	=> $_release_data['commercial_name'],
						);
					}
					
					#get project name from launch release
					$_launch_data = reset($_project_releases);
					$data_projects = array(
						'project_name' => $_launch_data['project_name'],
						'commercial_name' => $_launch_data['commercial_name'],
						'oem_codename' => $_launch_data['oem_codename'],
					);
					
					$data_projects['releases'] = $_project_releases;
					
					#get item data for each release
					foreach($data_projects['releases'] AS $_project_id => $_release_data) {
						$_item_data = app_projects_item_data_by_id($_project_id, $data_selected_item['item_id'],'','','pi.project_id, pi.date_added',0,0,0, $_fields='pi.project_id,pi.description,pi.data_verification_status');

						$data_projects['releases'][$_project_id]['item_data'] = $_item_data[$_project_id]['description']['cols'];
						if (!empty($_item_data[$_project_id]['description']['cols'])) {
							$data_projects['releases'][$_project_id]['item_data']['data_verification_status'] = $_item_data[$_project_id]['data_verification_status'];
						}
					}
				}
			}
		}
		else {	
			#get all enabled items on database
			$where_clause = [
				"query" => "enabled=?",
				"queryParams" => [1],
				"queryParamsType" => "i"
			];
			$data_categories_items = app_categories_items_data(null,$where_clause,'','category_id,item_order');
		}
		
		if (!empty($_message)) {
			# Set message
			$message = $_message;
		}
		else {
			# Set message from session
			$message = $Session->GetMessage();
		}
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'charters.bulk_backfill',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Apply Bulk Backfill 
	 * @return bool
	 */
	private function ApplyBulkBackfill(){
		global $Session,$DB,$DB_SECURE,$DB_old,$hiddens,$pagination,$message,$preferences;
		global $data_categories_items,$data_selected_item,$data_projects,$data_OEMs;

		try {
			$validateData = array_merge($_POST);

			$checkTargetRelease = function($values) {
				foreach ($values as $value) {
					if (!is_numeric($value)) {
							return false;
					}
				}
				return true;
			};

			$validationRules = [
				[
					'id' => 'source_project_id',
					'fieldName' => 'Source Release',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select a valid option from the dropdown menu.',
					'mandatory' => isset($validateData['source_project_id'])
				],
				[
					'id' => 'target_project_ids',
					'fieldName' => 'Target Release',
					'rules' => [$checkTargetRelease],
					'errorMessage' => 'Invalid selection. Please select a valid option from the dropdown menu.',
					'mandatory' => isset($validateData['target_project_ids'])
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				html_send_header( http_get_link('charters',array( 'do'=>'bulk_backfill' )) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('charters',array( 'do'=>'bulk_backfill' )) );
			return true;
		}


		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'charters',
			_Q_VAR_ACTION		=> 'bulk_backfill',
			'item_id_search' 	=> $_POST['item_id_search'],
		);
		$_source_project_id = $_POST['source_project_id'];
		$_item_id = $_POST['item_id_search'];

		#get source item data first
		$_sql = "
			SELECT * 
			FROM projects_items 
			WHERE project_id = ? 
			AND item_id = ?";

		$sqlParams = [
			(int)$_source_project_id,
			(int)$_item_id
		];
		$sqlParamsType = "ii";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$_source_item_data = $result->findOne();

		#check if data exist
		if (empty($_source_item_data)) {
			$_message = string_get_word('The selected SOURCE project does not have any value in the selected item.  Please double check and try again.');
		}
		else {
		
			#backfill selected releases projects
			$_backfill_releases = $_POST['target_project_ids'];
			$_sql_ary = array();		

			#Update history_projects_items table
			$_sql_ary_diff = array();
			
			foreach($_backfill_releases AS $_release_pid) {			
				$_insert_arr = $_source_item_data;
				#unset project_value_id
				unset($_insert_arr['project_value_id']);
				#change the following values
				$_insert_arr['project_id'] = $_release_pid; 
				$_insert_arr['date_added'] = date_get_current(true);
				$_insert_arr['user_id'] = (int)$Session->user['U_USER_ID'];
				
				#does the source value have PC-V data? if yes, pass the new data with current user_id and current datetime.  update the data verificatio history
				if (!empty($_insert_arr['data_verification_status'])) {
					#push existing data into history first
					$_data_history = json_decode($_insert_arr['data_verification_history'],true);

					$_data_history[] = array (
						'data_verification_status' => 'pass',
						'data_verification_user_id' => (int)$Session->user['U_USER_ID'],
						'data_verification_user_name' => (string)$Session->user['U_FULL_NAME'],
						'data_verification_date' => date_get_current( true ),
					);
					
					
					#update latest data
					$_insert_arr['data_verification_status'] = 'pass';
					$_insert_arr['data_verification_user_id'] = (int)$Session->user['U_USER_ID'];
					$_insert_arr['data_verification_date'] = date_get_current( true );
					$_insert_arr['data_verification_history'] = json_encode($_data_history);
				}
				
				#add values into multi_insert array
				$_sql_ary[] = $_insert_arr;				
				
				#check if we have existing data
				$_sql = "
					SELECT * 
					FROM projects_items 
					WHERE project_id = ? 
					AND item_id = ?";

				$sqlParams = [
					(int)$_release_pid,
					(int)$_item_id
				];
				$sqlParamsType = "ii";

				$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
				$_target_item_old_data = $result->findOne();
				
				if(!empty($_target_item_old_data)) {
					#check if existing value exist.  If yes, delete it first
					$_sql = "
						DELETE FROM projects_items 
						WHERE project_id = ? 
						AND item_id = ?";

					$sqlParams = [
						(int)$_release_pid,
						(int)$_item_id
					];
					$sqlParamsType = "ii";

					$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
					
					#push history_projects_items array
					$_sql_ary_diff[] = array(
						'project_id'	=> (int)$_release_pid,
						'item_id'		=> $_item_id,
						'item_name'		=> $_insert_arr['item_name'],
						'old_value'		=> (string)$_target_item_old_data['description'],
						'new_value'		=> (string)$_insert_arr['description'],
						'date_added'	=> date_get_current( true ),
						'user_id'		=> (int)$Session->user['U_USER_ID']
					);
				}
			}
			##when $_sql_ary is too big, it will cause error as data exceeded mysql max_allowed_packet.
			#complete them one by one instead
			
			foreach($_sql_ary AS $_ary) {
				$_temp_ary[0] = $_ary;

				#Database include (stakeholders)
				//$DB->sql_transaction('begin');
				
				//$DB->sql_multi_insert( 'projects_items',$_temp_ary );
				foreach ($_temp_ary as $ary){
					if (!is_array($ary)){
						return false;
					}
					$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "projects_items", $ary);

					$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
					);
				}
				//$DB->sql_transaction('commit');
				
			}

			#show message to users to explain what was being done on this backfill
			$_message = string_get_word('Backfill has been completed successfully.');
			
			#complete them one by one instead
			foreach($_sql_ary_diff AS $_ary_diff) {
				$_temp_ary[0] = $_ary_diff;

				#update history_projects_items			
				//$DB->sql_transaction('begin');
				//$DB->sql_multi_insert( 'history_projects_items',$_temp_ary );
				foreach ($_temp_ary as $ary){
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
				//$DB->sql_transaction('commit');
			}
		}
		
		# Set message
		$Session->AssignMessage( $_message );
		# Title
		$Session->title = html_set_title();
		
		#Return info
		$Session->AssignMessage( $_message );

		html_send_header( http_get_link('charters',array( 'do'=>'bulk_backfill' ) ) );
		system_garbage_collection();
		return true;		
	}
}
?>