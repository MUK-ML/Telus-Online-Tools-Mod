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
class asbuilt{
	/**
	* Global class vars
	*/


	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $preferences;		
		/**
		* The user has access to this page?
		*/
		if( (bool)$preferences['group_preferences']['asbuilt']['view'] != true )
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
			case( "custom_script_copy_ab_data" ):
				$this->Custom_Script_Copy_AB_Data();
			break;
			case( 'projects' ):
			case( 'search' ):
			case( 'advanced_search' ):
				$this->Projects();
			break;
			case( 'advanced_search_form' ):
				$this->Advanced_Search_Form();
			break;
			case( 'details' ):
				$this->Details();
			break;
			case( 'add_project' ):
				$this->Add_Project();
			break;
			case( 'reports' ):
				$this->Reports();
			break;
			break;
			case( 'release_report' ):
				$this->Release_Report();
			break;
			case( 'modules_report' ):
				$this->Modules_Report();
			break;
			case( 'modem_specialty_report' ):
				$this->Modem_Specialty_Report();
			break;		
			case( 'godadi_production_generic_report' ):
			case( 'godadi_production_datalake_report' ):
			case( 'godadi_test_generic_report' ):
			case( 'godadi_test_datalake_report' ):
				$this->GoDadi_Report();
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
	private function Main() {
    global $Session, $DB_SECURE, $hiddens, $pagination, $message, $preferences;
    global $data_projects, $data_brands, $data_vendors;

    # Hiddens for template
    $hiddens = array(
			_Q_VAR_MODULE => 'index',
			_Q_VAR_ACTION => ''
    );
    
    #get brands data
    $data_brands = app_brands_data(null);
    
    #get all vendors data
    $data_vendors = $this->asbuilt_vendors();
    
    #get the latest 3 projects. Check if user have permission to see 'hidden' projects. 
    $base_sql = "
			SELECT p.consumer, ap.*, JSON_FAST(pItems.description,'selected_value') AS display_to_external_team
			FROM asbuilt_projects AS ap
			LEFT JOIN projects_items AS pItems ON pItems.item_id = 1124 AND pItems.project_id = ap.latest_release
			LEFT JOIN projects AS p ON p.project_id = ap.latest_release
			WHERE p.consumer = ?
			" . ($preferences['group_preferences']['asbuilt']['show_hidden_projects'] != 1 ? 
						"AND JSON_FAST(pItems.description,'selected_value') <> 'No'" : "") . "
			ORDER BY project_date_added DESC
			LIMIT 3";

    $data_projects = array();
    $consumers = ['consumer', 'M2M'];

    foreach ($consumers as $consumer) {
			$result = $DB_SECURE->query($base_sql, [$consumer], "s");
			$rows = $result->findAll();
			
			foreach ($rows as $_data) {
				#get the project data of the latest_release
				$data_projects[strtolower($consumer)][$_data['project_id']] = app_projects_data($_data['latest_release']);
				$data_projects[strtolower($consumer)][$_data['project_id']]['asbuilt_project_date_added'] = $_data['project_date_added'];
				$data_projects[strtolower($consumer)][$_data['project_id']]['image_name'] = $_data['image_name'];
				$data_projects[strtolower($consumer)][$_data['project_id']]['display_to_external_team'] = $_data['display_to_external_team'];
				$data_projects[strtolower($consumer)][$_data['project_id']]['asbuilt_project_id'] = $_data['project_id'];    
			}
    }

    # Set message
    $message = $Session->GetMessage();
    # Title
    $Session->title = html_set_title();
    
    template_load('asbuilt.index', 'bootstrap5.0', $this);
    system_garbage_collection();
    return true;        
}
	/**
	 * Show the device details
	 * @return bool
	 */
	private function Details(){
		global $Session,$DB,$DB_SECURE,$DB_old,$hiddens,$message,$preferences;
		global $data_projects,$data_brands;


		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);

			$noScriptCheck = function($value) {
				return preg_match('/<script>/', $value) === 0;
			};

			$validationRules = [
				[
					'id' => 'id',
					'fieldName' => "Project ID",
					'rules' => ['numeric'],
					"errorMessage" => "Invalid project ID."
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				html_send_header( http_get_link('asbuilt',array('do'=> 'projects')));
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
		
		#get brands data
		$data_brands = app_brands_data(null);
		
		#asbuilt project id
		$_asbuilt_pid = $_GET['id'];
		
		#get the latest release of the project first
		$_sql = "
				SELECT * 
				FROM asbuilt_projects
				WHERE project_id = ?";

		$sqlParams = [(int)$_asbuilt_pid];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$_asbuilt_project_data = $result->findOne();
		
		#we search for the project charter data for the latest release only
		$data_projects = app_projects_data($_asbuilt_project_data['latest_release']);
		
		#save asbuilt project details into $data_projects array
		$data_projects['asbuilt_project_date_added'] = $_asbuilt_project_data['project_date_added'];
		$data_projects['image_name'] = $_asbuilt_project_data['image_name'];
		
		#format brand_supported into array
		$data_projects['brand_supported'] = explode("::",$data_projects['brand_supported']);
		
		#get all summary fields
		$_item_arr = array (
			1126 	=> 'launch_date',
			1164 	=> 'chipset_make',
			9		=> 'chipset_model',
			10		=> 'chipset_build_ID_and_version',
			1116	=> 'lte_3gpp_release',
			1204	=> 'lte_ue_home',
			1205	=> 'lte_ue_asia',
			1206	=> 'lte_ue_europe',
			1238	=> 'lte_ue_usa',
			930		=> 'lte_highest_cat',
			1192	=> 'lte_highest_cat_dl',
			1193	=> 'lte_highest_cat_ul',
			63		=> 'a_gps',
			19		=> 'mocn',
			1121	=> 'plmn',
			61		=> 'tty',
			1105	=> 'ent_ipv6',
			990		=> 'hac',
			991		=> 'hac_m_rating',
			992		=> 'hac_t_rating',
			935		=> 'hdvoice',
			1249	=> 'nr_ue_home',
			1250	=> 'bands_endc',
			1199	=> 'bands_ca',
			1128	=> 'sku',
			1278	=> 'bands_sa_dl_ca',
		);
		
		#fetch all required OPC items
		//get all OPC items that is in latest_release range of project_ids
		$placeholders = implode(',', array_fill(0, count(array_keys($_item_arr)), '?'));

		$_sql = "
			SELECT item_id, description
			FROM projects_items
			WHERE item_id IN ($placeholders)
			AND project_id = ?";

		// Prepare parameters
		$queryParams = array_merge(
			array_map('intval', array_keys($_item_arr)),
			[(int)$_asbuilt_project_data['latest_release']]
		);

		// Prepare parameter types
		$queryParamsType = str_repeat('i', count(array_keys($_item_arr))) . 'i';

		$query = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,0 );
		$result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $result->findAll();

		foreach ($rows as $_data){	
			$_json_str = json_decode($_data['description'],true);
			$_selected_val = $_json_str['cols']['col_1']['selected_value'];
			
			#is this launch date? if so we take care of multi-brand data
			if ($_data['item_id']==1126) {	
				#try to parse multi-brand data
				$_selected_val = json_decode($_selected_val,true);
				if (is_null($_selected_val)) {
					$_selected_val = $_json_str;
				}
				
				#if brands_identical=on, we just take the first value
				if ($_selected_val['brands_identical']=='on') {
					foreach($data_brands AS $_bid => $_bData) {
						if (isset($_selected_val[$_bid])) {
							$_selected_val = $_selected_val[$_bid];
							break;
						}
					}
				}
				
				$data_projects['launch_date'] = $_selected_val;
				
			}
			else {
				$data_projects[$_item_arr[$_data['item_id']]] = $_selected_val;
			}				
		};	

		#format LTE bands
		#we build a master list that contains both home and roaming
		$_lte_master = array();
		
		#home 
		$_lte_bands = json_decode($data_projects['lte_ue_home'],true);

		if (!is_null($_lte_bands)) {			
			#add home data into master list
			foreach($_lte_bands['LTE_bands_final'] AS $_key => $_bData) {
				$_band_num = (int) str_replace("B","",$_bData['band_name']);

				$_lte_master[$_band_num]['mimo'] = $_bData['mimo'];
				$_lte_master[$_band_num]['home'] = true;
			}

			#asia
			$_lte_bands = json_decode($data_projects['lte_ue_asia'],true);
			if (!is_null($_lte_bands)) {
				#add data into master list
				foreach($_lte_bands['LTE_bands_final'] AS $_key => $_bData) {
					$_band_num = (int) str_replace("B","",$_bData['band_name']);
					
					$_lte_master[$_band_num]['asia'] = true;
				}
			}
			
			#europe
			$_lte_bands = json_decode($data_projects['lte_ue_europe'],true);
			if (!is_null($_lte_bands)) {
				#add data into master list
				foreach($_lte_bands['LTE_bands_final'] AS $_key => $_bData) {
					$_band_num = (int) str_replace("B","",$_bData['band_name']);
					
					$_lte_master[$_band_num]['europe'] = true;
				}
			}
			
			#usa
			$_lte_bands = json_decode($data_projects['lte_ue_usa'],true);
			if (!is_null($_lte_bands)) {
				#add data into master list
				foreach($_lte_bands['LTE_bands_final'] AS $_key => $_bData) {
					$_band_num = (int) str_replace("B","",$_bData['band_name']);
					
					$_lte_master[$_band_num]['usa'] = true;
				}
			}
			
			#
			ksort($_lte_master);
			
			$data_projects['lte_bands'] = $_lte_master;
			unset($_lte_master);
		}
		else {
			$data_projects['lte_bands'] = 'Not Supported';
		}
		unset($data_projects['lte_ue_home']);
		unset($data_projects['lte_ue_asia']);
		unset($data_projects['lte_ue_europe']);
		unset($data_projects['lte_ue_usa']);
		
		#format 5G bands 
		$_nr_bands = json_decode($data_projects['nr_ue_home'],true);
		
		if (!is_null($_nr_bands)) {
			//remove duplicated NR bands
			if (isset($_nr_bands['NR_bands_final']) && is_array($_nr_bands['NR_bands_final'])) {
				$_unique_nr_bands = array();
				$_seen_nr_bands = array();

				foreach ($_nr_bands['NR_bands_final'] as $_band_data) {
					$_band_key = serialize(array(
						isset($_band_data['band_name']) ? $_band_data['band_name'] : null,
						isset($_band_data['dss']) ? $_band_data['dss'] : null,
					));

					if (!isset($_seen_nr_bands[$_band_key])) {
						$_seen_nr_bands[$_band_key] = true;
						$_unique_nr_bands[] = $_band_data;
					}
				}

				$_nr_bands['NR_bands_final'] = $_unique_nr_bands;
			}

			$data_projects['nr_bands'] = $_nr_bands;
		}
		else {
			$data_projects['nr_bands'] = 'Not Supported';
		}
		unset($data_projects['nr_ue_home']);
		
		#format ENDC
		$_endc = json_decode($data_projects['bands_endc'],true);
		
		if (!is_null($_endc)) {
			$data_projects['bands_endc'] = $_endc;
		}
		else {
			$data_projects['bands_endc'] = 'Not Supported';
		}
		unset($_endc);
		
		#format SA DL CA
		$_sa_dl_ca = json_decode($data_projects['bands_sa_dl_ca'],true);
		
		if (!is_null($_sa_dl_ca)) {
			$data_projects['bands_sa_dl_ca'] = $_sa_dl_ca;
		}
		else {
			$data_projects['bands_sa_dl_ca'] = 'Not Supported';
		}
		unset($_sa_dl_ca);
		
		#format CA 
		$_ca = json_decode($data_projects['bands_ca'],true);
		
		if (!is_null($_ca)) {
			$data_projects['bands_ca'] = $_ca['CA_128'];
		}
		else {
			$data_projects['bands_ca'] = "Not Supported";
		}
		unset($_ca);

		#get all releases data
		##get all releases project IDs first
		if ($data_projects['parent_id']==0) {
			$_parent_id = $data_projects['project_id'];
		}
		else {
			$_parent_id = $data_projects['parent_id'];
		}
		
		#project summary tab data
		$_sql = "
			SELECT 
					p.project_id, 
					p.brand_supported, 
					mr.release_name,
					t.tier_name,
					release_type,
					p.release_id
			FROM projects AS p
			LEFT JOIN info_maintenance_releases AS mr ON mr.release_id = p.release_id
			LEFT JOIN info_tiers AS t ON t.tier_id = p.tier_id 
			WHERE (p.project_id = ? OR p.parent_id = ?) AND (p.status = 'CLOSED' OR p.status = 'BACKFILL')
			ORDER BY mr.custom_order";

		$queryParams = [
			(int)$_parent_id,
			(int)$_parent_id
		];
		$queryParamsType = "ii";
		$query = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,0 );
		$result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $result->findAll();
		
		$data_projects['releases'] = array();		
		foreach ($rows as $_data){	
			$data_projects['releases'][$_data['project_id']] = $_data;
			
			#correct release names if it is LAUNCH
			if ($_data['release_id']==0) {
				$data_projects['releases'][$_data['project_id']]['release_name']='Launch';
			}
			#correct release name if it is SMR 
			elseif ($_data['release_type']=='SMR') {
				$data_projects['releases'][$_data['project_id']]['release_name']='S'.$_data['release_name'];
			}
			
			#format brand_supported into array
			$data_projects['releases'][$_data['project_id']]['brand_supported'] = explode("::",$data_projects['releases'][$_data['project_id']]['brand_supported']);
			
		}

		#get device lead
		$projectIds = array_keys($data_projects['releases']);

		// Create placeholders for IN clause
		$placeholders = implode(',', array_fill(0, count($projectIds), '?'));

		$_sql = "
			SELECT project_id, name
			FROM projects_stakeholders
			WHERE project_id IN ($placeholders) AND label_id = ?";

		$queryParams = array_merge(
			array_map('intval', $projectIds),
			[6] 
		);
		$queryParamsType = str_repeat('i', count($projectIds)) . 'i';

		$query = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,0 );

		$result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $result->findAll();

		foreach ($rows as $_data) {
			$data_projects['releases'][$_data['project_id']]['device_lead'] = $_data['name'];
		}

		#get all TA dates
		$projectIds = array_keys($data_projects['releases']);

		// Create placeholders for IN clause
		$placeholders = implode(',', array_fill(0, count($projectIds), '?'));

		$_sql = "
			SELECT project_id, value
			FROM (
				SELECT 
					project_id, 
					value,
					ROW_NUMBER() OVER (PARTITION BY project_id ORDER BY transaction_id DESC, item_id) as rn
				FROM project_schedule_items 
				WHERE project_id IN ($placeholders) AND field_id = ?
			) AS z
			WHERE rn = 1";

		// Prepare parameters
		$sqlParams = array_merge(
			array_map('intval', $projectIds),
			[7] // field_id
		);

		// Prepare parameter types
		$sqlParamsType = str_repeat('i', count($projectIds)) . 'i';

		$query = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,0 );

		$result = $DB_SECURE->query($query, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		foreach ($rows as $_data) {
			$_json_arr = json_decode($_data['value'], true);
			$_end_arr = json_decode($_json_arr['end'], true);
			
			#end date array uses numeric key, we convert them back to string key 
			foreach ($_end_arr as $_eKey => $_eData) {
				foreach ($data_brands as $_bKey => $_bData) {
						if ($_bData['brand_id'] == $_eKey) {
								$data_projects['releases'][$_data['project_id']]['TA_date'][$_bKey] = $_eData;
								break;
						}
				}
			}
		}

				
		#get other OPC items
		$_item_arr = array(
			1131 	=> 'hardware_version',
			1132	=> 'os_version',
			1223	=> 'mr_fota_date',
			1133	=> 'svn',
			1163	=> 'ptcrb_model_number',
			1109	=> 'volte',
			1240	=> 'volte_roaming',
			1196	=> 'vowifi',
			1211	=> 'evs',
			1200	=> 'vvm',
			1197	=> 'wpa',
			1261	=> 'stir_shaken',
			1255	=> 'apn_protocol',
			1144	=> 'os_version_ios',
			1139	=> 'os_version_android',
			1149	=> 'os_version_bb',
			1151	=> 'os_version_wp',
			1140	=> 'android_version',
			1141	=> 'baseband_version_android',
			1146	=> 'baseband_version_ios',
			1142	=> 'build_number_android',
			1145	=> 'build_version_ios',
			1172	=> 'security_patch_level',
			1136	=> 'embedded_module',
			1137	=> 'module_firmware_version',
			1275	=> '5g_sa_support',
		);
		
		// Get the project IDs and item IDs
		$projectIds = array_keys($data_projects['releases']);
		$itemIds = array_keys($_item_arr);

		// Create placeholders for both IN clauses
		$projectPlaceholders = implode(',', array_fill(0, count($projectIds), '?'));
		$itemPlaceholders = implode(',', array_fill(0, count($itemIds), '?'));

		$_sql = "
			SELECT project_id, item_id, description
			FROM projects_items
			WHERE project_id IN ($projectPlaceholders) 
			AND item_id IN ($itemPlaceholders)";

		// Prepare parameters by merging both arrays
		$sqlParams = array_merge(
			array_map('intval', $projectIds),
			array_map('intval', $itemIds)
		);

		// Prepare parameter types
		$sqlParamsType = str_repeat('i', count($projectIds) + count($itemIds));

		$query = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,0 );
		$result = $DB_SECURE->query($query, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		foreach ($rows as $_data) {
			$_json_str = json_decode($_data['description'], true);
			$_selected_val = $_json_str['cols']['col_1']['selected_value'];
			
			$_json_arr = json_decode($_selected_val, true);
			
			#is this json array? if yes we store in array format
			if (!is_null($_json_arr)) {
				$_selected_val = $_json_arr;
			}
			
			#we store the data into $data_projects
			$data_projects['releases'][$_data['project_id']][$_item_arr[$_data['item_id']]] = $_selected_val;        
		}
		
		#Update hits
		$sql = "
			UPDATE asbuilt_projects
			SET hits = hits + 1
			WHERE project_charter_id = ?";

		$sqlParams = [(int)$_parent_id];
		$sqlParamsType = "i";

		$DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
		
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		
		template_load( 'asbuilt.details','bootstrap5.0',$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the reports page
	 * @return bool
	 */
	private function Reports(){
		global $Session,$DB,$DB_old,$hiddens,$message,$preferences;

		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'index',
			_Q_VAR_ACTION		=> ''
		);

		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		
		template_load( 'asbuilt.reports','bootstrap5.0',$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the advanced search page
	 * @return bool
	 */
	private function Advanced_Search_Form(){
		global $Session,$DB,$DB_SECURE,$DB_old,$hiddens,$message,$preferences;
		global $data_brands,$data_vendors,$data_platforms,$data_chipset_make,$data_sim_types,$data_lte_categories,$data_lte_categories_dl,$data_lte_categories_ul,$data_tty,$data_hac_t_rating,$data_hac_m_rating;
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'index',
			_Q_VAR_ACTION		=> ''
		); 
		
		#get brands data
		$whereArray = ['query' => "enabled=?", 'queryParams' => [1], 'queryParamsType' => "i"];
		$data_brands = app_brands_data($whereArray);
		
		#get all vendors data
		$data_vendors = $this->asbuilt_vendors();
		
		#get all platform data
		$data_platforms = app_platforms_data(null,'','','app_platform_name');
		
		#get all chipset make
		$_sql = "SELECT vendor_id, vendor_name
				FROM info_chipset_vendors
				ORDER BY vendor_name";
		$qry = $DB_SECURE->query($_sql);
		$rows = $qry->findAll();
		$data_chipset_make = array();
		foreach ($rows as $_data){	
			$data_chipset_make[$_data['vendor_id']] = $_data;			
		}

		$data_sim_types = app_get_field_type('SIM_type','','array');
		
		#get all lte categories
		$data_lte_categories = app_get_field_type('lte_category','','array');
		
		#get all lte categories DL
		$data_lte_categories_dl = app_get_field_type('lte_category_dl','','array');
		
		#get all lte categories DL
		$data_lte_categories_ul = app_get_field_type('lte_category_ul','','array');
		
		#get all tty
		$data_tty = app_get_field_type('tty','','array');
		
		#get all HAC m rating
		$data_hac_m_rating = app_get_field_type('hac_m_rating_options','','array');
		
		#get all HAC t rating
		$data_hac_t_rating = app_get_field_type('hac_t_rating_options','','array');

		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		
		template_load( 'asbuilt.advanced_search','bootstrap5.0',$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the projects list page
	 * @return bool
	 */
	private function Projects(){
		global $Session,$DB,$DB_SECURE,$DB_old,$hiddens,$pagination,$message,$preferences;
		global $data_projects,$data_asbuilt_projects,$data_brands,$data_vendors,$data_advanced_search_criterias;
		$vars = $_POST;

		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);

			$noScriptCheck = function($value) {
				return preg_match('/<script>/', $value) === 0;
			};

			$checkForSQLInjectionChars = function($value) {
				if (preg_match("/['\";]|--|\/\*|\*\//", $value)) {
					return false;
				}
				return true;
			};

			$validationRules = [
				[
					'id' => 'device_type',
					'fieldName' => "Device Type",
					'rules' => ['/^(0|Handheld|Module|Specialty|Modem|Tablet|MIK|SmartHub|SmartWatch|WHP)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'consumer',
					'fieldName' => "Project Type",
					'rules' => ['/^(0|consumer|M2M)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'vendor',
					'fieldName' => "Vendor",
					'rules' => ['numeric'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'vendor-consumer',
					'fieldName' => "Vendor",
					'rules' => ['numeric'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'vendor-m2m',
					'fieldName' => "Vendor",
					'rules' => ['numeric'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'platform',
					'fieldName' => "Platform",
					'rules' => ['numeric'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'chipset_make',
					'fieldName' => "Chipset Make",
					'rules' => ['/^(|Altair|Apple|Ericsson|GCT|Gemalto|Google|Hisilicon|Huawei|IMC|Infineon|Intel|Marvell|MediaTek|Nokia|Nordic|Nvidia|Qualcomm|Samsung|Sequans Communications|Sierra Wireless|ST-Ericsson|Texas Instruments|U-Blox)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'chipset_model',
					'fieldName' => "Chipset Model",
					'rules' => [$noScriptCheck],
					'errorMessage' => "Script tags are not allowed in this field."
				],
				[
					'id' => 'sim_type',
					'fieldName' => "Sim Type",
					'rules' => ['/^(0|Standard 2FF pSIM|Micro 3FF pSIM|Nano 4FF pSIM|MFF2 eSIM|Nano pSIM \+ eSIM|iSIM|Other eSIM)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'lte_category',
					'fieldName' => "Highest LTE Category",
					'rules' => ['/^(0|Not Applicable|Category 0|Category 1|Category 3|Category 4|Category 5|Category 6|Category 7|Category 9|Category 11|Category 12)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'lte_category_dl',
					'fieldName' => "Highest LTE Category DL",
					'rules' => ['/^(0|Not Applicable|M1|M2|0|1bis|4|5|6|7|9|10|11|12|13|14|15|16|17|18|19|20|21|22)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'lte_category_ul',
					'fieldName' => "Highest LTE Category UL",
					'rules' => ['/^(0|Not Applicable|M1|M2|0|1bis|3|5|6|7|8|13|14|15|16|17|18|19|20|21)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'tty',
					'fieldName' => "TTY",
					'rules' => ['/^(0|Full TTY Only, with No HCO, with no VCO|Full TTY, with HCO, with VCO|Full TTY with HCO|Full TTY with VCO|No TTY)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'hac_m_rating',
					'fieldName' => "HAC - M Rating",
					'rules' => ['/^(0|M4|M3|Not Applicable)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'hac_t_rating',
					'fieldName' => "HAC - T Rating",
					'rules' => ['/^(0|T4|T3|Not Applicable)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'vowifi-1',
					'fieldName' => "VoWiFi - TELUS",
					'rules' => ['/^(0|Yes|No)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'vowifi-2',
					'fieldName' => "VoWiFi - Koodo",
					'rules' => ['/^(0|Yes|No)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'vowifi-5',
					'fieldName' => "VoWiFi - Public Mobile",
					'rules' => ['/^(0|Yes|No)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'volte-1',
					'fieldName' => "VoLTE - TELUS",
					'rules' => ['/^(0|Supported|Supported in Future MR|Not Supported)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'volte-2',
					'fieldName' => "VoLTE - Koodo",
					'rules' => ['/^(0|Supported|Supported in Future MR|Not Supported)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'volte-5',
					'fieldName' => "VoLTE - Public Mobile",
					'rules' => ['/^(0|Supported|Supported in Future MR|Not Supported)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'volte_roaming-1',
					'fieldName' => "VoLTE Roaming - TELUS",
					'rules' => ['/^(0|Supported|Supported in Future MR|Not Supported)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'volte_roaming-2',
					'fieldName' => "VoLTE Roaming - Koodo",
					'rules' => ['/^(0|Supported|Supported in Future MR|Not Supported)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'volte_roaming-5',
					'fieldName' => "VoLTE Roaming - Public Mobile",
					'rules' => ['/^(0|Supported|Supported in Future MR|Not Supported)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'filter-vendor-consume',
					'fieldName' => "Vendor - Consumer",
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select a option from the dropdown menu."
				],
				[
					'id' => 'filter-vendor-m2m',
					'fieldName' => "Vendor - M2M",
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select a option from the dropdown menu."
				],
				[
					'id' => 'filter-device_type',
					'fieldName' => "Device Type",
					'rules' => ['/^(0|Handheld|Module|Specialty|Modem|Tablet|MIK|SmartHub|SmartWatch|WHP)$/'],
					"errorMessage" => "Invalid Selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'filter-project_name',
					'fieldName' => "Project Name",
					'rules' => [$noScriptCheck],
					'errorMessage' => "Script tags are not allowed in this field."
				],
				[
					'id' => 'filter-project_name',
					'fieldName' => "Project Name",
					'rules' => [$checkForSQLInjectionChars],
					'errorMessage' => "Invalid characters in the input."
				],
				[
					'id' => 'filter-model_name',
					'fieldName' => "Model Name",
					'rules' => [$noScriptCheck],
					'errorMessage' => "Script tags are not allowed in this field."
				],
				[
					'id' => 'filter-model_name',
					'fieldName' => "Model Name",
					'rules' => [$checkForSQLInjectionChars],
					'errorMessage' => "Invalid characters in the input."
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				$action = ($this->action == "advanced_search")? "advanced_search_form" : "search";
				html_send_header( http_get_link('asbuilt',array('do'=> $action)));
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
		
		#get brands data
		$whereArray = ['query' => "enabled=?", 'queryParams' => [1], 'queryParamsType' => "i"];
		$data_brands = app_brands_data($whereArray);
		
		#get all vendors data
		$data_vendors = $this->asbuilt_vendors();
		
		#get all platform data
		$data_platforms = app_platforms_data(null,'','','app_platform_name');

		#clean up search term
		$vars['filter-project_name'] = trim($vars['filter-project_name']);
		$vars['filter-model_name'] = trim($vars['filter-model_name']);
		
		#do we have vendor selected?
		if ($vars['filter-vendor-consumer']!=0) {
			$vars['filter-vendor']=$vars['filter-vendor-consumer'];
		}
		elseif ($vars['filter-vendor-m2m']!=0) {
			$vars['filter-vendor']=$vars['filter-vendor-m2m'];
		}

		#do we really have filter value selected?
		if (empty($vars['filter-project_name']) AND empty($vars['filter-model_name']) AND $vars['filter-vendor']==0 AND $vars['filter-device_type']==0) {
			$vars['filter'] = false;
			http_set_var( 'filter', false );
		}

		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'asbuilt',
			_Q_VAR_ACTION		=> 'projects',
		//	'search'			=> $vars['search']
		);		
		
		# are we using filter?
		if ( $vars['filter']==true) {
			#pagination - turn off for filter
			$_sql_offset = 0;
			$_sql_limit = 0;			
			
					
			#get all latest_release pid
			$_sql = 'SELECT *
					FROM asbuilt_projects';
			$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,0 );
			$qry = $DB_SECURE->query($q);
			$rows = $qry->findAll();
			$_all_latest_release_pids = array();
			foreach ($rows as $_data){	
				$_all_latest_release_pids[] = $_data['latest_release'];			
			}
			
			#break project name words into keyword array
			$_search_terms_arr = explode(" ",$vars['filter-project_name']);
			
			#do we have a project_name to search? If yes, we try to match commercial_name
			if (!empty($vars['filter-project_name'])) {
			
				#we try to search through commercial_name for a match
				//get all #1125 that is in latest_release range of project_ids
				$placeholders = implode(',', array_fill(0, count($_all_latest_release_pids), '?'));

				$_sql = "
					SELECT project_id, description
					FROM projects_items
					WHERE item_id = ? 
					AND project_id IN ($placeholders)";

				// Keep this line as is
				$q = $DB_old->sql_query_limit( $_sql, $_sql_limit, $_sql_offset, 0 );

				// Prepare parameters
				$sqlParams = array_merge(
					[1125], // item_id
					array_map('intval', $_all_latest_release_pids)
				);

				// Prepare parameter types
				$sqlParamsType = 'i' . str_repeat('i', count($_all_latest_release_pids));

				$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
				$rows = $result->findAll();
				
				$_commercial_name_matched_pids = array();
				
				foreach ( $rows as $_data ){	
					$_json_str = json_decode($_data['description'],true);
					$_selected_val = $_json_str['cols']['col_1']['selected_value'];
					
					#does it match all the keywords in project_name filter?
					$_mismatch_found = false;
					foreach($_search_terms_arr AS $_keyword) {
						#does selected_value contains the keyword?
						if (!str_contains(strtolower($_selected_val),strtolower($_keyword))) {
							$_mismatch_found = true;
							//$_commercial_name_matched_pids[$_data['project_id']] = $_selected_val;	
							continue;
						}					
					}

					//we consider it as a match if all keywords are found within the commercial name
					if ($_mismatch_found === false) {
						$_commercial_name_matched_pids[$_data['project_id']] = $_selected_val;
					}
				}
			}		
			
			#we need to try match the following
			
			#device_type
			#project_name
			#model_name

			//build where clause
			$_and_arr = array();
			$_or_arr = array();
			$whereQueryParams = [];
			$whereQueryParamsType = "";
			
			#if we have vendor_id
			if ($vars['filter-vendor'] != 0) {
				$_and_arr[] = 'p.vendor_id=?';
				$whereQueryParams[] = $vars['filter-vendor'];
				$whereQueryParamsType .= "i";
			}
			
			#if we have device_type
			if ($vars['filter-device_type'] != 0) {
				$_and_arr[] = "p.device_type=?";
				$whereQueryParams[] = $vars['filter-device_type'];
				$whereQueryParamsType .= "s";
			}
			
			#if we have model_name
			if (!empty($vars['filter-model_name'])) {
				$_and_arr[] = "p.model_name LIKE ?";
				$whereQueryParams[] = "%". $vars['filter-model_name'] . "%";
				$whereQueryParamsType .= "s";
			}
			
			#if we have project_name			
			if (!empty($vars['filter-project_name'])) {
				$_pKey_arr = array();
				$orQueryParams = [];
				$orQueryParamsType = "";
				foreach($_search_terms_arr AS $_term) {		
					#project_name match
					$_pKey_arr[] = "p.project_name LIKE ?";
					$orQueryParams[] = "%". $_term . "%";
					$orQueryParamsType .= "s";
				}
				
				$_or_arr[] = '('.implode(" AND ",$_pKey_arr).')';
				
				#do we have any matching commercial name projects?
				if (!empty($_commercial_name_matched_pids)) {
					$placeholders = implode(',', array_fill(0, count($_commercial_name_matched_pids), '?'));
					$_or_arr[] =  "ap.latest_release IN ($placeholders)";
					$orQueryParams = array_merge($orQueryParams, array_keys($_commercial_name_matched_pids));
					$orQueryParamsType .= str_repeat('i', count($_commercial_name_matched_pids));
				}		
				
				$whereQueryParams = array_merge($whereQueryParams, $orQueryParams);
				$whereQueryParamsType .= $orQueryParamsType;
			}	
			
			$_where ='';
			#do we have OR clause?
			if (!empty($_or_arr)) {
				$_and_arr[] = '('. implode(" OR ",$_or_arr).')';
			}
			
			#do we have AND clause?
			if (!empty($_and_arr)) {
				$_where = 'WHERE '.implode(" AND ", $_and_arr);
			}			

			#get all matching projects
			$_sql = 'SELECT ap.*,p.model_name
					FROM asbuilt_projects AS ap
					LEFT JOIN projects AS p ON p.project_id=ap.latest_release
					'. $_where. '
					ORDER BY project_date_added DESC';
					
			$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,0 );
			$qry = $DB_SECURE->query($q, $whereQueryParams, $whereQueryParamsType);
			$rows = $qry->findAll();
			
			$_latest_release_pid = array();
			foreach ($rows as $_data){					
				#we save the latest release project IDs into array
				$_latest_release_pid[$_data['latest_release']] = $_data['project_id'];
				
				#we save asbuilt_projects data into array
				$data_asbuilt_projects[$_data['latest_release']] = $_data;
			}	
			
			#update total projects
			$_total_projects = (int) isset($data_asbuilt_projects)?count($data_asbuilt_projects):0;

		}
		# are we using advanced search?
		elseif ( $vars['do']=='advanced_search') {
			
			#we store all search criterias for display purpose
			$data_advanced_search_criterias = array();
			
			#advanced_search form fields and the default empty values
			$_form_fields_arr = array(
				'device_type' 		=> 0,
				'consumer'			=> 0,
				'vendor'			=> 0,
				'platform'			=> 0,
				'chipset_make'		=> '',
				'chipset_model'		=> '',
				'sim_type'			=> 0,
				'lte_category'		=> 0,
				'lte_category_dl'	=> 0,
				'lte_category_ul'	=> 0,
				'tty'				=> 0,
				'hac_m_rating'		=> 0,
				'hac_t_rating'		=> 0,
				'vowifi-mb'			=> 0,
				'volte-mb'			=> 0,
				'volte_roaming-mb' 	=> 0,	
				'5g_sa-mb' 			=> 0,
			);
			
			#clean up vendor selection
			if ($vars['consumer']=='consumer') {
				$vars['vendor'] = $vars['vendor-consumer'];
			}
			elseif ($vars['consumer']=='M2M') {
				$vars['vendor'] = $vars['vendor-m2m'];
			}
			
			#do we have any form fields with non-default value?
			$_field_values = array();
			foreach($_form_fields_arr AS $_field_name => $_default_value) {
				#is this multibrand field?
				$_field_name_arr = explode("-",$_field_name);
				if ($_field_name_arr[1]=='mb') {
					#this is mb field.  we loop through brand specific field value
					foreach($data_brands AS $_bid => $_bData) {
						#do we have non-default value captured?
						if ($vars[$_field_name_arr[0].'-'.$_bData['brand_id']] != $_default_value) {
							$_field_values[$_field_name_arr[0].'-'.$_bData['brand_id']] = $vars[$_field_name_arr[0].'-'.$_bData['brand_id']];
						}
					}
				}
				else {
					#do we have non-default value captured?
					if ($vars[$_field_name] != $_default_value) {
						$_field_values[$_field_name] = $vars[$_field_name];
					}
				}
			}

			#do we have any field with non-default value?
			if (empty($_field_values)) {
				#nothing selected
				# Set message
				$message = "Please provide at least 1 field value.";

				# Title
				$Session->title = html_set_title();
				# Load module template
				template_load( 'asbuilt.advanced_search','bootstrap5.0',$this );
				system_garbage_collection();
				return true;	
			}
			else {
				#we have 1 or more fields used.  Let's build the search conditions

				#pagination - turn off for filter
				$_sql_offset = 0;
				$_sql_limit = 0;		
			
				#get all latest_release pid
				$_sql = 'SELECT *
						FROM asbuilt_projects';
				$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,0 );
				$qry = $DB_SECURE->query($q);
			
				$_all_latest_release_pids = array();
				while ( $_data = $qry->findOne() ):	
					$_all_latest_release_pids[] = $_data['latest_release'];			
				endwhile;
				
				#projects table conditions
				$_pTable_where = array();
				$whereQueryParams = [];
				$whereQueryParamsType = "";
				
				#device type
				if (isset($_field_values['device_type'])) {
					$_pTable_where[] = 'device_type=?';
					$whereQueryParams[] = $_field_values['device_type'];
					$whereQueryParamsType .= "s";
					
					#save for result page
					$data_advanced_search_criterias[] = "Device Type: ".$_field_values['device_type'];
				}
				
				#consumer
				if (isset($_field_values['consumer'])) {
					$_pTable_where[] = 'consumer=?';
					$whereQueryParams[] = $_field_values['consumer'];
					$whereQueryParamsType .= "s";
					
					#save for result page
					$data_advanced_search_criterias[] = "Project Type: ".$_field_values['consumer'];
				}

				#vendor
				if (isset($_field_values['vendor'])) {
					$_pTable_where[] = 'vendor_id=?';
					$whereQueryParams[] = $_field_values['vendor'];
					$whereQueryParamsType .= "i";
	
					#save for result page
					$data_advanced_search_criterias[] = "Vendor: ".$data_vendors['master'][$_field_values['vendor']]['vendor_name'];
				}
				
				#platform
				if (isset($_field_values['platform'])) {
					$_pTable_where[] = 'platform_id='.$_field_values['platform'];
					$whereQueryParams[] = $_field_values['platform'];
					$whereQueryParamsType .= "i";
					
					#save for result page
					$data_advanced_search_criterias[] = "Platform: ".$data_platforms[$_field_values['platform']]['app_platform_name'];
				}
				
				#do we have any search value against projects table? if yes, let's try to filter them first and see if there is any matches
				$_matched_pid = array();
				if (!empty($_pTable_where)) {					
					#get all matching projects
					$placeholders = implode(',', array_fill(0, count($_all_latest_release_pids), '?'));

					$_sql = "
						SELECT project_id
						FROM projects
						WHERE " . implode(" AND ", $_pTable_where) . " 
						AND project_id IN ($placeholders)";

					$queryParams = array_merge(
						$whereQueryParams,
						array_map('intval', $_all_latest_release_pids)
					);
					$queryParamsType = $whereQueryParamsType . str_repeat('i', count($_all_latest_release_pids));
							
					$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,0 );
					$qry = $DB_SECURE->query($q, $queryParams, $queryParamsType);
					$rows = $qry->findAll();					
					
					foreach ($rows as $_data){					
						#we save the latest release project IDs into array
						$_matched_pid[] = $_data['project_id'];
					}	

					$_started_search = true;
				}
				else {
					#do we have any previous search criterias?
					$_started_search = false;
				}

				##search against rest of the fields	
				#chipset_make - PC#1164
				if (isset($_field_values['chipset_make']) AND (!empty($_matched_pid) OR !$_started_search)) {
					#if we did not match against anything yet, lets search within $_all_latest_release_pids
					if (!$_started_search) {
						$_matched_pid = $_all_latest_release_pids;
						
						$_started_search = true;
					}
					
					#pull #1164 
					$placeholders = implode(',', array_fill(0, count($_matched_pid), '?'));

					$_sql = "
						SELECT project_id, description
						FROM projects_items
						WHERE item_id = 1164 
						AND project_id IN ($placeholders)";

					$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
					$sqlParams = array_map('intval', $_matched_pid);
					$sqlParamsType = str_repeat('i', count($_matched_pid));

					$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();

					$_matched_pid = array();
					foreach ($rows as $_data){	
						#check selected_value
						$_json_str = json_decode($_data['description'],true);
						$_selected_val = $_json_str['cols']['col_1']['selected_value'];

						#does value match?
						if ($_field_values['chipset_make']==$_selected_val) {
							$_matched_pid[] = $_data['project_id'];
						}
					}
					
					#save for result page
					$data_advanced_search_criterias[] = "Chipset Make: ".$_field_values['chipset_make'];
				}

				#chipset_model - PC#9
				if (trim(isset($_field_values['chipset_model'])) AND (!empty($_matched_pid) OR !$_started_search)) {
					#if we did not match against anything yet, lets search within $_all_latest_release_pids
					if (!$_started_search) {
						$_matched_pid = $_all_latest_release_pids;
						
						$_started_search = true;
					}
					
					#pull #9 
					$placeholders = implode(',', array_fill(0, count($_matched_pid), '?'));

					$_sql = "
							SELECT project_id, description
							FROM projects_items
							WHERE item_id = 9 
							AND project_id IN ($placeholders)";

					$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);

					$sqlParams = array_map('intval', $_matched_pid);
					$sqlParamsType = str_repeat('i', count($_matched_pid));

					$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();

					$_matched_pid = array();
					foreach ($rows as $_data){
						#check selected_value
						$_json_str = json_decode($_data['description'],true);
						$_selected_val = $_json_str['cols']['col_1']['selected_value'];

						#does value match?
						if (strpos(strtolower($_selected_val),strtolower(trim($_field_values['chipset_model']))) !== false) {
							$_matched_pid[] = $_data['project_id'];
						}
					}
					
					#save for result page
					$data_advanced_search_criterias[] = "Chipset Model: ".$_field_values['chipset_model'];
				}
				
				#sim_type - PC#1120
				if (isset($_field_values['sim_type']) AND (!empty($_matched_pid) OR !$_started_search)) {
					#if we did not match against anything yet, lets search within $_all_latest_release_pids
					if (!$_started_search) {
						$_matched_pid = $_all_latest_release_pids;
						
						$_started_search = true;
					}
					
					#pull #1120
					$placeholders = implode(',', array_fill(0, count($_matched_pid), '?'));

					$_sql = "
						SELECT project_id, description
						FROM projects_items
						WHERE item_id = 1120 
						AND project_id IN ($placeholders)";

					$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);

					$sqlParams = array_map('intval', $_matched_pid);
					$sqlParamsType = str_repeat('i', count($_matched_pid));

					$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();

					$_matched_pid = array();
					foreach ($rows as $_data) {
						$_json_str = json_decode($_data['description'], true);
						$_selected_val = $_json_str['cols']['col_1']['selected_value'];

						if ($_field_values['sim_type'] == $_selected_val) {
							$_matched_pid[] = $_data['project_id'];
						}
					}
					
					#save for result page
					$data_advanced_search_criterias[] = "SIM Type: ".$_field_values['sim_type'];
				}
				
				#lte_category - PC#930
				if (isset($_field_values['lte_category']) AND (!empty($_matched_pid) OR !$_started_search)) {
					#if we did not match against anything yet, lets search within $_all_latest_release_pids
					if (!$_started_search) {
						$_matched_pid = $_all_latest_release_pids;
						
						$_started_search = true;
					}
					
					#pull #930
					$placeholders = implode(',', array_fill(0, count($_matched_pid), '?'));

					$_sql = "
						SELECT project_id, description
						FROM projects_items
						WHERE item_id = 930 
						AND project_id IN ($placeholders)";
				
					$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
				
					$sqlParams = array_map('intval', $_matched_pid);
					$sqlParamsType = str_repeat('i', count($_matched_pid));
				
					$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();
				
					$_matched_pid = array();
					foreach ($rows as $_data) {
						$_json_str = json_decode($_data['description'], true);
						$_selected_val = $_json_str['cols']['col_1']['selected_value'];
				
						if ($_field_values['lte_category'] == $_selected_val) {
							$_matched_pid[] = $_data['project_id'];
						}
					}
					
					#save for result page
					$data_advanced_search_criterias[] = "Highest LTE Category: ".$_field_values['lte_category'];
				}
				
				#lte_category DL - PC#1192
				if (isset($_field_values['lte_category_dl']) AND (!empty($_matched_pid) OR !$_started_search)) {
					#if we did not match against anything yet, lets search within $_all_latest_release_pids
					if (!$_started_search) {
						$_matched_pid = $_all_latest_release_pids;
						
						$_started_search = true;
					}
					
					#pull #1192
					$placeholders = implode(',', array_fill(0, count($_matched_pid), '?'));

					$_sql = "
						SELECT project_id, description
						FROM projects_items
						WHERE item_id = 1192 
						AND project_id IN ($placeholders)";
				
					$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
				
					$sqlParams = array_map('intval', $_matched_pid);
					$sqlParamsType = str_repeat('i', count($_matched_pid));
				
					$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();
				
					$_matched_pid = array();
					foreach ($rows as $_data) {
						$_json_str = json_decode($_data['description'], true);
						$_selected_val = $_json_str['cols']['col_1']['selected_value'];
				
						if ($_field_values['lte_category_dl'] == $_selected_val) {
							$_matched_pid[] = $_data['project_id'];
						}
					}
					
					#save for result page
					$data_advanced_search_criterias[] = "Highest LTE Category DL: ".$_field_values['lte_category_dl'];
				}
				
				#lte_category DL - PC#1193
				if (isset($_field_values['lte_category_ul']) AND (!empty($_matched_pid) OR !$_started_search)) {
					#if we did not match against anything yet, lets search within $_all_latest_release_pids
					if (!$_started_search) {
						$_matched_pid = $_all_latest_release_pids;
						
						$_started_search = true;
					}
					
					#pull #1193
					$placeholders = implode(',', array_fill(0, count($_matched_pid), '?'));

					$_sql = "
						SELECT project_id, description
						FROM projects_items
						WHERE item_id = 1193 
						AND project_id IN ($placeholders)";
				
					$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
				
					$sqlParams = array_map('intval', $_matched_pid);
					$sqlParamsType = str_repeat('i', count($_matched_pid));
				
					$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();
				
					$_matched_pid = array();
					foreach ($rows as $_data) {
						$_json_str = json_decode($_data['description'], true);
						$_selected_val = $_json_str['cols']['col_1']['selected_value'];
				
						if ($_field_values['lte_category_ul'] == $_selected_val) {
							$_matched_pid[] = $_data['project_id'];
						}
					}
					
					#save for result page
					$data_advanced_search_criterias[] = "Highest LTE Category UL: ".$_field_values['lte_category_ul'];
				}
				
				#tty - PC#61
				if (isset($_field_values['tty']) AND (!empty($_matched_pid) OR !$_started_search)) {
					#if we did not match against anything yet, lets search within $_all_latest_release_pids
					if (!$_started_search) {
						$_matched_pid = $_all_latest_release_pids;
						
						$_started_search = true;
					}
					
					#pull #61
					$placeholders = implode(',', array_fill(0, count($_matched_pid), '?'));

					$_sql = "
						SELECT project_id, description
						FROM projects_items
						WHERE item_id = 61 
						AND project_id IN ($placeholders)";
				
					$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
				
					$sqlParams = array_map('intval', $_matched_pid);
					$sqlParamsType = str_repeat('i', count($_matched_pid));
				
					$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();
				
					$_matched_pid = array();
					foreach ($rows as $_data) {
						$_json_str = json_decode($_data['description'], true);
						$_selected_val = $_json_str['cols']['col_1']['selected_value'];
				
						if ($_field_values['tty'] == $_selected_val) {
							$_matched_pid[] = $_data['project_id'];
						}
					}
					
					#save for result page
					$data_advanced_search_criterias[] = "TTY: ".$_field_values['tty'];
				}
				
				#hac m rating - PC#991
				if (isset($_field_values['hac_m_rating']) AND (!empty($_matched_pid) OR !$_started_search)) {
					#if we did not match against anything yet, lets search within $_all_latest_release_pids
					if (!$_started_search) {
						$_matched_pid = $_all_latest_release_pids;
						
						$_started_search = true;
					}
					
					#pull #991
					$placeholders = implode(',', array_fill(0, count($_matched_pid), '?'));

					$_sql = "
						SELECT project_id, description
						FROM projects_items
						WHERE item_id = 991 
						AND project_id IN ($placeholders)";
				
					$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
				
					$sqlParams = array_map('intval', $_matched_pid);
					$sqlParamsType = str_repeat('i', count($_matched_pid));
				
					$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();
				
					$_matched_pid = array();
					foreach ($rows as $_data) {
						$_json_str = json_decode($_data['description'], true);
						$_selected_val = $_json_str['cols']['col_1']['selected_value'];
				
						if ($_field_values['hac_m_rating'] == $_selected_val) {
							$_matched_pid[] = $_data['project_id'];
						}
					}
					
					#save for result page
					$data_advanced_search_criterias[] = "HAC M-Rating: ".$_field_values['hac_m_rating'];
				}
				
				#hac t rating - PC#992
				if (isset($_field_values['hac_t_rating']) AND (!empty($_matched_pid) OR !$_started_search)) {
					#if we did not match against anything yet, lets search within $_all_latest_release_pids
					if (!$_started_search) {
						$_matched_pid = $_all_latest_release_pids;
						
						$_started_search = true;
					}
					
					#pull #992
					$placeholders = implode(',', array_fill(0, count($_matched_pid), '?'));

					$_sql = "
						SELECT project_id, description
						FROM projects_items
						WHERE item_id = 992 
						AND project_id IN ($placeholders)";
				
					$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
				
					$sqlParams = array_map('intval', $_matched_pid);
					$sqlParamsType = str_repeat('i', count($_matched_pid));
				
					$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();
				
					$_matched_pid = array();
					foreach ($rows as $_data) {
						$_json_str = json_decode($_data['description'], true);
						$_selected_val = $_json_str['cols']['col_1']['selected_value'];
				
						if ($_field_values['hac_t_rating'] == $_selected_val) {
							$_matched_pid[] = $_data['project_id'];
						}
					}
					
					#save for result page
					$data_advanced_search_criterias[] = "HAC T-Rating: ".$_field_values['hac_t_rating'];
				}

				#VoWiFi multi-brand - PC#1196
				#do we have any VoWifi filtering selected?
				$_vowifi_filter_found = false;
				foreach($data_brands AS $_bid => $_bData) {
					if (isset($_field_values['vowifi-'.$_bData['brand_id']])) {
						$_vowifi_filter_found = true;
						break;
					}
				}
				
				if ($_vowifi_filter_found AND (!empty($_matched_pid) OR !$_started_search)) {
					#if we did not match against anything yet, lets search within $_all_latest_release_pids
					if (!$_started_search) {
						$_matched_pid = $_all_latest_release_pids;
						
						$_started_search = true;
					}
					
					#pull #1196
					$placeholders = implode(',', array_fill(0, count($_matched_pid), '?'));

					$_sql = "
						SELECT project_id, description
						FROM projects_items
						WHERE item_id = 1196 
						AND project_id IN ($placeholders)";
				
					$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
				
					$sqlParams = array_map('intval', $_matched_pid);
					$sqlParamsType = str_repeat('i', count($_matched_pid));
				
					$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();
				
					$_matched_pid = array();
					foreach ($rows as $_data) {
						$_json_str = json_decode($_data['description'], true);
						$_selected_val = json_decode($_json_str['cols']['col_1']['selected_value'], true);
						
						$_all_matched = true;
						foreach($data_brands AS $_bid => $_bData) {
							if (isset($_field_values['vowifi-'.$_bData['brand_id']]) AND $_selected_val[$_bid] != $_field_values['vowifi-'.$_bData['brand_id']]) {
								$_all_matched = false;
								break;
							}
						}
				
						if ($_all_matched) {
							$_matched_pid[] = $_data['project_id'];
						}
					}
					
					foreach($data_brands AS $_bid => $_bData) {
						if (isset($_field_values['vowifi-'.$_bData['brand_id']])) {
							#save for result page
							$data_advanced_search_criterias[] = "VoWiFi [".$_bData['brand_name']."]: ".$_field_values['vowifi-'.$_bData['brand_id']];
						}
					}
				}
				
				#VoLTE multi-brand - PC#1109
				#do we have any VoLTE filtering selected?
				$_volte_filter_found = false;
				foreach($data_brands AS $_bid => $_bData) {
					if (isset($_field_values['volte-'.$_bData['brand_id']])) {
						$_volte_filter_found = true;
						break;
					}
				}
				
				if ($_volte_filter_found AND (!empty($_matched_pid) OR !$_started_search)) {
					#if we did not match against anything yet, lets search within $_all_latest_release_pids
					if (!$_started_search) {
						$_matched_pid = $_all_latest_release_pids;
						
						$_started_search = true;
					}
					
					#pull #1109
					$placeholders = implode(',', array_fill(0, count($_matched_pid), '?'));

					$_sql = "
						SELECT project_id, description
						FROM projects_items
						WHERE item_id = 1109 
						AND project_id IN ($placeholders)";
				
					$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
				
					$sqlParams = array_map('intval', $_matched_pid);
					$sqlParamsType = str_repeat('i', count($_matched_pid));
				
					$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();
				
					$_matched_pid = array();
					foreach ($rows as $_data) {
						$_json_str = json_decode($_data['description'], true);
						$_selected_val = json_decode($_json_str['cols']['col_1']['selected_value'], true);
						
						$_all_matched = true;
						foreach($data_brands AS $_bid => $_bData) {
							if (isset($_field_values['volte-'.$_bData['brand_id']]) AND $_selected_val[$_bid] != $_field_values['volte-'.$_bData['brand_id']]) {
								$_all_matched = false;
								break;
							}
						}
				
						if ($_all_matched) {
							$_matched_pid[] = $_data['project_id'];
						}
					}
					
					foreach($data_brands AS $_bid => $_bData) {
						if (isset($_field_values['volte-'.$_bData['brand_id']])) {
							#save for result page
							$data_advanced_search_criterias[] = "VoLTE [".$_bData['brand_name']."]: ".$_field_values['volte-'.$_bData['brand_id']];
						}
					}
				}
				
				#VoLTE Roaming multi-brand - PC#1240
				#do we have any VoLTE Roaming filtering selected?
				$_volte_roamimg_filter_found = false;
				foreach($data_brands AS $_bid => $_bData) {
					if (isset($_field_values['volte_roaming-'.$_bData['brand_id']])) {
						$_volte_roamimg_filter_found = true;
						break;
					}
				}
				
				if ($_volte_roamimg_filter_found AND (!empty($_matched_pid) OR !$_started_search)) {
					#if we did not match against anything yet, lets search within $_all_latest_release_pids
					if (!$_started_search) {
						$_matched_pid = $_all_latest_release_pids;
						
						$_started_search = true;
					}
					
					#pull #1240
					$placeholders = implode(',', array_fill(0, count($_matched_pid), '?'));

					$_sql = "
						SELECT project_id, description
						FROM projects_items
						WHERE item_id = 1240 
						AND project_id IN ($placeholders)";
				
					$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
				
					$sqlParams = array_map('intval', $_matched_pid);
					$sqlParamsType = str_repeat('i', count($_matched_pid));
				
					$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();
				
					$_matched_pid = array();
					foreach ($rows as $_data) {
						$_json_str = json_decode($_data['description'], true);
						$_selected_val = json_decode($_json_str['cols']['col_1']['selected_value'], true);
						
						$_all_matched = true;
						foreach($data_brands AS $_bid => $_bData) {
							if (isset($_field_values['volte_roaming-'.$_bData['brand_id']]) AND $_selected_val[$_bid] != $_field_values['volte_roaming-'.$_bData['brand_id']]) {
								$_all_matched = false;
								break;
							}
						}
				
						if ($_all_matched) {
							$_matched_pid[] = $_data['project_id'];
						}
					}
					
					foreach($data_brands AS $_bid => $_bData) {
						if (isset($_field_values['volte_roaming-'.$_bData['brand_id']])) {
							#save for result page
							$data_advanced_search_criterias[] = "VoLTE Roaming [".$_bData['brand_name']."]: ".$_field_values['volte_roaming-'.$_bData['brand_id']];
						}
					}
				}
				
				#VoLTE 5g_sa multi-brand - PC#1275
				#do we have any VoLTE Roaming filtering selected?
				$_5g_sa_filter_found = false;
				foreach($data_brands AS $_bid => $_bData) {
					if (isset($_field_values['5g_sa-'.$_bData['brand_id']])) {
						$_5g_sa_filter_found = true;
						break;
					}
				}
				
				if ($_5g_sa_filter_found AND (!empty($_matched_pid) OR !$_started_search)) {
					#if we did not match against anything yet, lets search within $_all_latest_release_pids
					if (!$_started_search) {
						$_matched_pid = $_all_latest_release_pids;
						
						$_started_search = true;
					}
					
					#pull #1275
					$placeholders = implode(',', array_fill(0, count($_matched_pid), '?'));

					$_sql = "
						SELECT project_id, description
						FROM projects_items
						WHERE item_id = 1275 
						AND project_id IN ($placeholders)";
				
					$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
				
					$sqlParams = array_map('intval', $_matched_pid);
					$sqlParamsType = str_repeat('i', count($_matched_pid));
				
					$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();
				
					$_matched_pid = array();
					foreach ($rows as $_data) {
						$_json_str = json_decode($_data['description'], true);
						$_selected_val = json_decode($_json_str['cols']['col_1']['selected_value'], true);
						
						$_all_matched = true;
						foreach($data_brands AS $_bid => $_bData) {
							if (isset($_field_values['5g_sa-'.$_bData['brand_id']]) AND $_selected_val[$_bid] != $_field_values['5g_sa-'.$_bData['brand_id']]) {
								$_all_matched = false;
								break;
							}
						}
				
						if ($_all_matched) {
							$_matched_pid[] = $_data['project_id'];
						}
					}
					
					foreach($data_brands AS $_bid => $_bData) {
						if (isset($_field_values['5g_sa-'.$_bData['brand_id']])) {
							#save for result page
							$data_advanced_search_criterias[] = "5G SA Support [".$_bData['brand_name']."]: ".$_field_values['5g_sa-'.$_bData['brand_id']];
						}
					}
				}
				
				#do we have matching projects? if not, we return back to the page with message of 0 match.   Else, we continue with other fields match
				if (count($_matched_pid) == 0) {
					# 0 match
					$message = "0 match.  Please refine your search criteria and try again.";

					$Session->title = html_set_title();
					$Session->AssignMessage( $message );
					html_send_header( http_get_link('asbuilt',array_merge( array( 'do'=>'advanced_search_form' ),(array)$_http_qry_str) ) );
				}
				else {					
					#get all matching projects
					$placeholders = implode(',', array_fill(0, count($_matched_pid), '?'));

					$_sql = "
						SELECT ap.*, p.model_name
						FROM asbuilt_projects AS ap
						LEFT JOIN projects AS p ON p.project_id = ap.latest_release
						WHERE ap.latest_release IN ($placeholders)
						ORDER BY project_date_added DESC";
				
					$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
				
					$sqlParams = array_map('intval', $_matched_pid);
					$sqlParamsType = str_repeat('i', count($_matched_pid));
				
					$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();
				
					$_latest_release_pid = array();
					foreach ($rows as $_data) {
						$_latest_release_pid[$_data['latest_release']] = $_data['project_id'];
						$data_asbuilt_projects[$_data['latest_release']] = $_data;
					}	
					
					#update total projects
					$_total_projects = (int) isset($data_asbuilt_projects)?count($data_asbuilt_projects):0;
				}
			}
		}
		else {	#no search or filter
			$_sql_offset = (int)http_get_var(_Q_VAR_PAGE);
			$_sql_limit = 20;
		
			$_sql = "SELECT COUNT(project_id) AS total FROM asbuilt_projects";
			$result = $DB_SECURE->query($_sql);
			$_data = $result->findOne();
			$_total_projects = (int) $_data['total'];
		
			$_sql = "
				SELECT *
				FROM asbuilt_projects
				ORDER BY project_date_added DESC";
		
			$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
		
			$sqlParams = [];
			$sqlParamsType = "";
		
			$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
			$rows = $result->findAll();
		
			$data_asbuilt_projects = array();
			$_latest_release_pid = array();
			foreach ($rows as $_data) {
				$_latest_release_pid[$_data['latest_release']] = $_data['project_id'];
				$data_asbuilt_projects[$_data['latest_release']] = $_data;
			}		
		}		
		
		#pull OPC project data that are 'latest release'
		if (!empty($_latest_release_pid)) {
			$placeholders = implode(',', array_fill(0, count(array_keys($_latest_release_pid)), '?'));
			$whereInArray = [
				'query' => "project_id IN ($placeholders)",
				'queryParams' => array_keys($_latest_release_pid),
				'queryParamsType' => str_repeat('i', count(array_keys($_latest_release_pid)))
			];
			$data_projects = app_projects_data(null,$whereInArray);
		
			#pull #1124 display outside of D&A
			$placeholders = implode(',', array_fill(0, count(array_keys($_latest_release_pid)), '?'));

			$_sql = "
				SELECT project_id, description
				FROM projects_items
				WHERE item_id = 1124 
				AND project_id IN ($placeholders)";
		
			$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
		
			$sqlParams = array_map('intval', array_keys($_latest_release_pid));
			$sqlParamsType = str_repeat('i', count($_latest_release_pid));
		
			$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
			$rows = $result->findAll();
		
			$_1124_arr = array();
			foreach ($rows as $_data) {
				$_json_str = json_decode($_data['description'], true);
				$_selected_val = $_json_str['cols']['col_1']['selected_value'];
				
				$_1124_arr[$_data['project_id']] = $_selected_val;
				
				if ($preferences['group_preferences']['asbuilt']['show_hidden_projects'] != 1 AND $_selected_val == "No") {
					unset($data_projects[$_data['project_id']]);
				}
			}
		}
		else {
			$data_projects = array();
		}

		#do we have any projects?
		if (!empty($data_projects)) {
			#add additional info into the array
			foreach($data_projects AS $_pid => $_pData) {
				$data_projects[$_pid]['asbuilt_project_date_added'] = $data_asbuilt_projects[$_pid]['project_date_added'];
				$data_projects[$_pid]['image_name'] = $data_asbuilt_projects[$_pid]['image_name'];
				$data_projects[$_pid]['display_to_external_team'] = $_1124_arr[$_pid];			
				$data_projects[$_pid]['asbuilt_project_id'] = $data_asbuilt_projects[$_pid]['project_id'];			
			}
			
			#pull extra fields for list view
			$_extra_items = array(
				1164 	=> 'chipset_make',
				9		=> 'chipset_model',
				1249	=> 'nr_ue_home',
				1192 	=> 'lte_cat_dl',
				1193 	=> 'lte_cat_ul',
			);
			
			$placeholders_items = implode(',', array_fill(0, count(array_keys($_extra_items)), '?'));
			$placeholders_projects = implode(',', array_fill(0, count(array_keys($data_projects)), '?'));
		
			$_sql = "
				SELECT project_id, item_id, description
				FROM projects_items
				WHERE item_id IN ($placeholders_items) 
				AND project_id IN ($placeholders_projects)";
		
			$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
		
			$sqlParams = array_merge(
				array_map('intval', array_keys($_extra_items)),
				array_map('intval', array_keys($data_projects))
			);
			$sqlParamsType = str_repeat('i', count(array_keys($_extra_items)) + count(array_keys($data_projects)));
		
			$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
			$rows = $result->findAll();
		
			foreach ($rows as $_data) {
				$_json_str = json_decode($_data['description'], true);
				$_selected_val = $_json_str['cols']['col_1']['selected_value'];
				
				if ($_data['item_id'] == 1249) {
					$_5g_ary = json_decode($_selected_val, true);
					
					if (!empty($_5g_ary)) {
						$data_projects[$_data['project_id']]['5g_support'] = "Supported"; 
					} else {
						$data_projects[$_data['project_id']]['5g_support'] = "Not Supported"; 
					}
				} else {
					$data_projects[$_data['project_id']][$_extra_items[$_data['item_id']]] = $_selected_val;
				}
			}	
			
			#sort the projects by asbuilt_project_date_added
			uasort($data_projects, function($a, $b) {
				return $b['asbuilt_project_date_added'] <=> $a['asbuilt_project_date_added'];
			});
		}

		#Set pagination environment
		$_http_query = array(
			'do' => 'projects',
			_Q_VAR_ORDER => http_get_var(_Q_VAR_ORDER),
		);

		$pagination = html_pagination( 
			(int)$_sql_offset,
			(int)($_sql_limit==0?99999:20), //$preferences['results_per_page']),
			(int)$_total_projects,
			(string)http_get_link( 'asbuilt', $_http_query )
		);	
		
		

		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		# Load module template
		template_load( 'asbuilt.projects','bootstrap5.0',$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Add new project to As-Built
	 * @return bool
	 */
	private function Add_Project(){
		global $Session,$DB,$DB_SECURE,$DB_old,$hiddens,$message,$preferences;

		$_project_id = $_GET['id'];
		
		#build array to add project into asbuilt_projects table
		$_sql = "
			SELECT 
				v.vendor_name, 
				p.project_name, 
				JSON_FAST(pItems.description,'selected_value') AS image_name
			FROM projects AS p
			LEFT JOIN info_vendors AS v ON v.vendor_id = p.vendor_id
			LEFT JOIN projects_items AS pItems ON pItems.item_id = 1123 AND pItems.project_id = p.project_id
			WHERE p.project_id = ?";

		$sqlParams = [(int)$_project_id];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$_data = $result->findOne();
		
		#store project name for system message prompt
		$_project_name = $_data['vendor_name'].' '.$_data['project_name'];
		
		$_insert_arr = array(
			'page_slug' => $_data['vendor_name'].'-'.$_data['project_name'],
			'project_date_added' => date('Y-m-d H:i:s'),
			'hits'					=> 1,
			'project_charter_id'	=> $_project_id,
			'latest_release'		=> $_project_id,
			'image_name'			=> $_data['image_name'],
		);
		
		#check and see if this project has any closed MRs (or BACKFILL status)
		$_sql = "
			SELECT project_id
			FROM projects
			WHERE parent_id = ? AND (status = 'CLOSED' OR status = 'BACKFILL')
			ORDER BY release_id DESC";

		$sqlParams = [(int)$_project_id];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		if (count($rows) > 0) {
			$_data = $rows[0];
			$_insert_arr['latest_release'] = $_data['project_id'];
		}

		$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "asbuilt_projects", $_insert_arr);

		$DB_SECURE->query(
			$build_insert_result['query'],
			$build_insert_result['queryParams'],
			$build_insert_result['queryParamsType']
		);

		$asbuilt_project_id = $DB_SECURE->getLastInsertId();
		#
		$message = "Project ".$_project_name." has been added on As-Built Database";
		$Session->AssignMessage( $message );	

		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		html_send_header( http_site_url( false,true ) . http_site_url_module( 'index','main' ) . http_set_query_string( $_http_qry_str ) );	
		system_garbage_collection();
		return true;	
	}
	/**
	 * Release report
	 * @return csv download
	 */
	private function Release_Report(){
		global $DB,$DB_SECURE,$DB_old,$Session,$preferences;
		
		#large report, we need more memory limit		
		ini_set('memory_limit', '1024M');
		
		$vars = $_GET;
		
		#get all vendors data
		$data_vendors = $this->asbuilt_vendors();
		
		#get all platform data
		$data_platforms = app_platforms_data(null,'','','app_platform_name');
		
		#get all tiers data
		$data_tiers = app_tiers_data(null);
		
		#get brands data
		$data_brands = app_brands_data(null);
		
		#get release data
		$data_releases = app_releases_data(null);
		
		#get all latest_release pid
		$_sql = 'SELECT * FROM asbuilt_projects';

		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$result = $DB_SECURE->query($q);
		$rows = $result->findAll();
	
		$_all_latest_release_pids = array();
		$_asbuilt_projects = array();
		foreach ($rows as $_data) {
			$_all_latest_release_pids[] = $_data['latest_release'];	
			$_asbuilt_projects[$_data['project_charter_id']] = $_data['project_id'];
		}
		
		#get all parent_id
		$placeholders = implode(',', array_fill(0, count($_all_latest_release_pids), '?'));

		$_sql = "
			SELECT project_id, parent_id
			FROM projects 
			WHERE project_id IN ($placeholders)";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_map('intval', $_all_latest_release_pids);
		$sqlParamsType = str_repeat('i', count($_all_latest_release_pids));
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		unset($_all_latest_release_pids);
	
		$_all_parents = array();
		foreach ($rows as $_data) {
			if ($_data['parent_id'] == 0) {
				$_all_parents[] = $_data['project_id'];
			} else {
				$_all_parents[] = $_data['parent_id'];
			}
		}
		
		#get all releases project_ids
		$placeholders = implode(',', array_fill(0, count($_all_parents), '?'));

		$_sql = "
			SELECT project_id
			FROM projects 
			WHERE project_id IN ($placeholders) 
			OR parent_id IN ($placeholders)";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_merge(
			array_map('intval', $_all_parents),
			array_map('intval', $_all_parents)
		);
		$sqlParamsType = str_repeat('i', count($_all_parents) * 2);
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		unset($_all_parents);
	
		$_all_releases = array();
		foreach ($rows as $_data) {
			$_all_releases[] = $_data['project_id'];
		}
		
		#get all TA dates for all releases
		$placeholders = implode(',', array_fill(0, count($_all_releases), '?'));

		$_sql = "
			SELECT project_id, ta_date
			FROM (
				SELECT project_id, 
					VALUE AS ta_date,
					ROW_NUMBER() OVER (PARTITION BY project_id ORDER BY transaction_id DESC, item_id) as rn
				FROM project_schedule_items
				WHERE field_id = 7 AND project_id IN ($placeholders)
			) X 
			WHERE rn = 1";

		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_map('intval', $_all_releases);
		$sqlParamsType = str_repeat('i', count($_all_releases));
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		unset($_all_releases);
	
		$_all_ta_dates = array();
		foreach ($rows as $_data) {
			$_date_arr = json_decode($_data['ta_date'], true);
			$_end_date = json_decode($_date_arr['end'], true);
			
			$_ta_date_arr = array();
			$_in_range = false;
			$_year_today = date("Y");
			foreach($data_brands AS $_bKey => $_bData) {
				if (isset($_end_date[$_bData['brand_id']])) {
					$_ta_date_arr[] = $_bData['brand_name'] . ': ' . $_end_date[$_bData['brand_id']];
					
					$_ta_year = date("Y", strtotime($_end_date[$_bData['brand_id']]));
					if (($_year_today - $vars['years']) <= (int)$_ta_year) {
						$_in_range = true;
					}
				}
			}
			
			if ($_in_range) {
				$_all_ta_dates[$_data['project_id']] = implode(chr(10), $_ta_date_arr);
			}			
		}
		
		#all in-range projects, all releases project_ids
		$_all_projects_releases = array_keys($_all_ta_dates);
		
		#get all projects releases within years range
		$placeholders = implode(',', array_fill(0, count($_all_projects_releases), '?'));

		$_sql = "
			SELECT *
			FROM projects
			WHERE project_id IN ($placeholders)
			ORDER BY date_added";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_map('intval', $_all_projects_releases);
		$sqlParamsType = str_repeat('i', count($_all_projects_releases));
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		$_all_projects = array();
		foreach ($rows as $_data) {
			$_parent_id = ($_data['parent_id'] == 0 ? $_data['project_id'] : $_data['parent_id']);
			$_all_projects[$_parent_id][$_data['project_id']] = $_data;	
		}
		
		#get all OPC items required for the report
		$_items_arr = array(
			1125 	=> 'commercial_name',
			1126 	=> 'launch_date-mb',
			1133 	=> 'svn-mb',
			1 		=> 'ptcrb',
			1164	=> 'chipset_make',
			9		=> 'chipset_model',
			1120	=> 'sim_type',
			1116	=> 'lte_3gpp_rel',
			19		=> 'mocn',
			1132	=> 'software_version-mb',
			1139	=> 'os_version',
			1144	=> 'os_version-mb',
			1149	=> 'os_version-mb',
			1151	=> 'os_version-mb',
			1140	=> 'android_version-mb',
			1204	=> 'lte_bands',
			930		=> 'lte_cat',
			1192	=> 'lte_cat_dl',
			1193	=> 'lte_cat_ul',
			1249	=> 'nr_bands',
			935		=> 'hdvoice',
			61		=> 'tty',
			990		=> 'hac',
			991		=> 'hac_m_rating',
			992		=> 'hac_t_rating',
			1255	=> 'apn_protocol-mb',
			1176	=> 'ipv6-mb',
			1105	=> 'ent_ipv6',
			1109	=> 'volte-mb',
			1240	=> 'volte_roaming-mb',
			1196	=> 'vowifi-mb',
			1211	=> 'evs',
			1197	=> 'wpa',
			1200	=> 'vvm',
			1142	=> 'build_version-mb',
			1145	=> 'build_version-mb',
			1147	=> 'build_version',
			1141	=> 'baseband_version-mb',
			1146	=> 'baseband_version-mb',
			1148	=> 'baseband_version-mb',
			10		=> 'chipset_number',
			1128	=> 'sku',
		);
		$placeholders_items = implode(',', array_fill(0, count(array_keys($_items_arr)), '?'));
		$placeholders_projects = implode(',', array_fill(0, count($_all_projects_releases), '?'));
	
		$_sql = "
			SELECT project_id, item_id, description
			FROM projects_items
			WHERE item_id IN ($placeholders_items) 
			AND project_id IN ($placeholders_projects)";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_merge(
			array_map('intval', array_keys($_items_arr)),
			array_map('intval', $_all_projects_releases)
		);
		$sqlParamsType = str_repeat('i', count(array_keys($_items_arr)) + count($_all_projects_releases));
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		unset($_all_projects_releases);
	
		$_opc_items_arr = array();
		foreach ($rows as $_data) {
			$_mb = strpos($_items_arr[$_data['item_id']], "-mb");
			
			$_json_arr = json_decode($_data['description'], true);
			$_selected_val = $_json_arr['cols']['col_1']['selected_value'];
			
			if ($_mb === false) {
				if ($_data['item_id'] == 1204) {
					$_lte_bands = json_decode($_selected_val, true);
					
					$_bands_arr = array();
					foreach($_lte_bands['LTE_bands_final'] as $_bid => $_bData) {
						$_bands_arr[] = $_bData['band_name'];
					}
					
					$_selected_val = implode(",", $_bands_arr);
					
				} elseif ($_data['item_id'] == 1249) {
					$_bands = json_decode($_selected_val, true);
	
					$_bands_arr = array();
					foreach($_bands['NR_bands_final'] as $_bid => $_bData) {
						$_bands_arr[] = $_bData['band_name'];
					}
					
					$_selected_val = implode(",", $_bands_arr);
					
				}
				
				$_opc_items_arr[$_data['project_id']][$_items_arr[$_data['item_id']]] = $_selected_val;	
			} else {
				$_selected_val = json_decode($_selected_val, true);
				
				$_selected_val_mb = array();
				foreach($data_brands as $_bid => $_bData) {
					if (isset($_selected_val[$_bid]) && !empty($_selected_val[$_bid])) {
						$_selected_val_mb[] = $_bData['display_name'] . ": " . $_selected_val[$_bid];
					}
				}
				
				$_opc_items_arr[$_data['project_id']][str_replace("-mb", "", $_items_arr[$_data['item_id']])] = implode(chr(10), $_selected_val_mb);
			}
		}	

		#add all releases into main $data array
		foreach($_all_projects AS $_parent_id => $_pReleases) {
			foreach($_pReleases AS $_project_id => $_rData) {
				#check HAC field for m/t rating
				if (isset($_opc_items_arr[$_project_id]['hac_m_rating']) AND isset($_opc_items_arr[$_project_id]['hac_t_rating'])) {
					if (substr($_opc_items_arr[$_project_id]['hac_m_rating'],0,1)=="M" AND substr($_opc_items_arr[$_project_id]['hac_t_rating'],0,1)=="T" ) {
						$_opc_items_arr[$_project_id]['hac'] = $_opc_items_arr[$_project_id]['hac_m_rating'].'/'.$_opc_items_arr[$_project_id]['hac_t_rating'];
					}
				}
				
				#format supported brands back to display_name
				$_supported_brands = explode("::",$_rData['brand_supported']);
				$_bArr = array();
				foreach($_supported_brands AS $_bKey) {
					$_bArr[] = $data_brands[$_bKey]['display_name'];
				}
				$_rData['brand_supported']=implode(chr(10),$_bArr);
				
				#format release_id=0 to 1, LAUNCH release
				if ($_rData['release_id']==0) {
					$_rData['release_id']=1;
				}
				
				#push project rows into $data array for final output
				$data[$_project_id] = array(
					"Project ID" 			=> $_asbuilt_projects[$_parent_id],
					"Project Charter ID" 	=> $_project_id,
					"OEM"					=> $data_vendors['master'][$_rData['vendor_id']]['vendor_name'],
					"Project Name" 			=> $_rData['project_name'],
					"Model Number" 			=> $_rData['model_name'],
					"Commercial Name"		=> $_opc_items_arr[$_project_id]['commercial_name'] ?? '',
					"Launch Date"	=> $_opc_items_arr[$_project_id]['launch_date'] ?? '',
					"Project Type"			=> $_rData['consumer'],
					"Device Type"			=> $_rData['device_type'],
					"Brand"					=> $_rData['brand_supported'],
					"Platform"				=> $data_platforms[$_rData['platform_id']]['app_platform_name'],
					"Tier"					=> $data_tiers[$_rData['tier_id']]['tier_name'],
					"Release" 				=> $data_releases[$_rData['release_id']]['release_name'],
					"# MRs"					=> count($_all_projects[$_parent_id]),
					"TA Date" 				=> $_all_ta_dates[$_project_id] ?? '',
					"SVN Number"			=> $_opc_items_arr[$_project_id]['svn'] ?? '',
					"PTCRB Model Number" 	=>  $_opc_items_arr[$_project_id]['ptcrb'] ?? '',					
					"Chipset Make & Model"	=> $_opc_items_arr[$_project_id]['chipset_make']." ".$_opc_items_arr[$_project_id]['chipset_model'] ?? '',
					"SIM Type"				=> $_opc_items_arr[$_project_id]['sim_type'] ?? '',
					"LTE 3GPP Release"		=> $_opc_items_arr[$_project_id]['lte_3gpp_rel'] ?? '',
					"MOCN"					=> $_opc_items_arr[$_project_id]['mocn'] ?? '',
					"Software"				=> $_opc_items_arr[$_project_id]['software_version'] ?? '',
					"OS Version"			=> $_opc_items_arr[$_project_id]['os_version'] ?? '',
					"Android Version"		=> $_opc_items_arr[$_project_id]['android_version'] ?? '',
					"LTE Bands Supported (Home)"	=> $_opc_items_arr[$_project_id]['lte_bands'] ?? '',
					"Highest LTE Category"	=> $_opc_items_arr[$_project_id]['lte_cat'] ?? '',
					"Highest LTE Category DL"	=> $_opc_items_arr[$_project_id]['lte_cat_dl'] ?? '',
					"Highest LTE Category UL"	=> $_opc_items_arr[$_project_id]['lte_cat_ul'] ?? '',
					"NR Bands Supported"	=> $_opc_items_arr[$_project_id]['nr_bands'] ?? '',
					"HD Voice"				=> $_opc_items_arr[$_project_id]['hdvoice'] ?? '',
					"TTY"					=> $_opc_items_arr[$_project_id]['tty'] ?? '',
					"HAC"					=> $_opc_items_arr[$_project_id]['hac'] ?? '',
					"APN Protocol"			=> $_opc_items_arr[$_project_id]['apn_protocol'] ?? '',
					"IPv6"					=> $_opc_items_arr[$_project_id]['ipv6'] ?? '',
					"Enterprise IPv6"		=> $_opc_items_arr[$_project_id]['ent_ipv6'] ?? '',
					"VoLTE"					=> $_opc_items_arr[$_project_id]['volte'] ?? '',
					"VoLTE Roaming"			=> $_opc_items_arr[$_project_id]['volte_roaming'] ?? '',
					"VoWiFi"				=> $_opc_items_arr[$_project_id]['vowifi'] ?? '',
					"EVS"					=> $_opc_items_arr[$_project_id]['evs'] ?? '',
					"WPA"					=> $_opc_items_arr[$_project_id]['wpa'] ?? '',
					"VVM"					=> $_opc_items_arr[$_project_id]['vvm'] ?? '',
					"Build Version/Number"	=> $_opc_items_arr[$_project_id]['build_version'] ?? '',
					"Baseband Version"		=> $_opc_items_arr[$_project_id]['baseband_version'] ?? '',
					"Chipset Build ID & Version"	=> $_opc_items_arr[$_project_id]['chipset_number'] ?? '',
					"SKU"					=> $_opc_items_arr[$_project_id]['sku'] ?? '',
				);
			}
		}
		unset($_opc_items_arr);
		unset($_asbuilt_projects);
		unset($_all_projects);
		unset($_all_ta_dates);
		
		#export data to csv file download
		$_year_today = date("Y");
		app_export_csv($data,'ab-releases_report-('.($_year_today-$vars['years']).'-'.$_year_today.')');
		exit;	
	}
	/**
	 * GoDadi report
	 * @return csv download
	 */
	private function GoDadi_Report(){
		global $DB,$DB_SECURE,$DB_old,$Session,$preferences;
		
		#large report, we need more memory limit		
		ini_set('memory_limit', '2048M');
		
		$vars = $_GET;
		
		#we explode the report type details
		//$_report_arr = explode('_',$vars['do']);
		//$_report_version = $_report_arr[1];		#test/production
		//$_report_type = $_report_arr[2];		#generic/datalake
		$_report_version = $vars['version'] ?? 'production';
		$_report_type = $vars['type'] ?? 'datalake';
		$_report_short = $vars['short'] ?? 0;

		//unset($_report_arr);
		
		#get all vendors data
		$data_vendors = $this->asbuilt_vendors();
		
		 #get all bands
		 $_sql = "SELECT * FROM info_bands ORDER BY category, custom_order";

		 $q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	 
		 $result = $DB_SECURE->query($q);
		 $rows = $result->findAll();
	 
		 $data_bands = array();
		 foreach ($rows as $_data) {
			 $data_bands[$_data['band_id']] = $_data;
		 }
		
		#get all platform data
		$data_platforms = app_platforms_data(null,'','','app_platform_name');
		
		#gett android platform versions
		$data_android_versions = app_get_field_type('android_os_version','','array');
		
		#get all tiers data
		$data_tiers = app_tiers_data(null);
		
		#get brands data
		$data_brands = app_brands_data(null);
		
		#get release data
		$data_releases = app_releases_data(null);
		
		#get all latest_release pid
		$_sql = 'SELECT * FROM asbuilt_projects';

		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$result = $DB_SECURE->query($q);
		$rows = $result->findAll();
	
		$_asbuilt_projects = array();
		foreach ($rows as $_data) {
			$_asbuilt_projects[$_data['project_charter_id']] = $_data['project_id'];
		}
		
		#all project charter parent_ids
		$_all_parents = array_keys($_asbuilt_projects);
		
		#get all releases project_ids
		$placeholders = implode(',', array_fill(0, count($_all_parents), '?'));

		$_sql = "
			SELECT project_id, parent_id
			FROM projects 
			WHERE project_id IN ($placeholders) 
			OR parent_id IN ($placeholders)";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_merge(
			array_map('intval', $_all_parents),
			array_map('intval', $_all_parents)
		);
		$sqlParamsType = str_repeat('i', count($_all_parents) * 2);
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		unset($_all_parents);
	
		$_all_releases = array();
		$_all_projects_parent_mapping = array();
		foreach ($rows as $_data) {
			$_all_releases[] = $_data['project_id'];
			
			$_parent_id = ($_data['parent_id'] == 0 ? $_data['project_id'] : $_data['parent_id']);
			$_all_projects_parent_mapping[$_data['project_id']] = $_parent_id;
		}
		
		#get all TA dates for all releases
		$placeholders = implode(',', array_fill(0, count($_all_releases), '?'));

		$_sql = "
			SELECT * FROM (
				SELECT project_id, 
					VALUE AS ta_date,
					ROW_NUMBER() OVER (PARTITION BY project_id ORDER BY transaction_id DESC, item_id) as rn
				FROM project_schedule_items
				WHERE field_id = 7 AND project_id IN ($placeholders)
			) X 
			WHERE rn = 1";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_map('intval', $_all_releases);
		$sqlParamsType = str_repeat('i', count($_all_releases));
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		unset($_all_releases);
	
		$data_ta_dates = array();
		$_in_range_parent_ids = array();
		foreach ($rows as $_data) {
			$_date_arr = json_decode($_data['ta_date'], true);
			$_end_date = json_decode($_date_arr['end'], true);
			
			$_ta_date_arr = array();
			$_in_range = false;
			$_year_today = date("Y");
			$_single_date = '';
			foreach($data_brands AS $_bKey => $_bData) {
				if (isset($_end_date[$_bData['brand_id']])) {
					$date = date_create($_end_date[$_bData['brand_id']]);
					$date = date_format($date, "d/m/Y");
					
					$_ta_date_arr[] = $_bData['display_name'] . ': ' . $date;
					
					if (!isset($data_ta_dates[$_data['project_id']]['single'])) {
						$data_ta_dates[$_data['project_id']]['single'] = $date;
					}
					
					$_ta_year = date("Y", strtotime($_end_date[$_bData['brand_id']]));
					if (($_year_today - $vars['years']) <= (int)$_ta_year) {
						if ($_single_date == '') {
							$_single_date = $date;
						}
						
						$_in_range = true;
					}		
				}
			}

			$data_ta_dates[$_data['project_id']]['all'] = implode(',', $_ta_date_arr);
			
			if ($_in_range) {
				$_in_range_parent_ids[] = $_all_projects_parent_mapping[$_data['project_id']];
			}			
		}
		
		#clean up parent ids
		$_in_range_parent_ids = array_unique($_in_range_parent_ids);
		
		#we want to make sure we include the entire project, even if some releases were outside of the in-range years
		#get all projects that has 1 or more releases within years range
		$_all_projects = array();
		$_all_modules =array();
		$_all_projects_releases=array();
		$placeholders = implode(',', array_fill(0, count($_in_range_parent_ids), '?'));

		$_sql = "
			SELECT *
			FROM projects
			WHERE (project_id IN ($placeholders) OR parent_id IN ($placeholders))
			AND status IN ('CLOSED', 'BACKFILL')
			ORDER BY date_added";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_merge(
			array_map('intval', $_in_range_parent_ids),
			array_map('intval', $_in_range_parent_ids)
		);
		$sqlParamsType = str_repeat('i', count($_in_range_parent_ids) * 2);
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		foreach ($rows as $_data) {
			$_parent_id = ($_data['parent_id'] == 0 ? $_data['project_id'] : $_data['parent_id']);
			$_all_projects[$_parent_id][$_data['project_id']] = $_data;	
			$_all_projects_releases[$_data['project_id']] = $_data['project_id'];
			
			if ($_data['device_type'] == 'Module' && !isset($_all_modules[$_asbuilt_projects[$_parent_id]])) {
				$_all_modules[$_asbuilt_projects[$_parent_id]] = $_data['project_id'];
			}
		}

		unset($_in_range_parent_ids);
		unset($_all_projects_parent_mapping);
				
		#get all OPC items required for the report
		if ($_report_short==1) { //Short version
			$_items_arr = array(
				1249 => "nr_bands",
				1250 => "endc",
				1177 => "tac",
			);
		}
		else {
			$_items_arr = array(
				1 		=> 'ptcrb',
				9		=> 'chipset_model',
				14 		=> "umts_bands", 
				15 		=> "gsm_bands", 
				16 		=> "hspa_3gpp_rel", 
				17 		=> "hsdpa", 
				18 		=> "hsupa", 
				19		=> 'mocn',
				927 	=> "dual_carrier_bands", 
				928 	=> "lte_bands_oem", 
				930		=> 'lte_cat',
				935		=> 'hdvoice',
				1105	=> 'ent_ipv6',
				1109	=> 'volte-mb',
				1116	=> 'lte_3gpp_rel',
				1120	=> 'sim_type',
				1125 	=> 'commercial_name',
				1126 	=> 'launch_date-mb',
				1132	=> 'software_version-mb',
				1133 	=> 'svn-mb',
				1136	=> 'embedded_module',
				1139	=> 'os_version', 		#android
				1140	=> 'android_version-mb',
				1144	=> 'os_version-mb',		#apple
				1149	=> 'os_version-mb',		#blackberry
				1151	=> 'os_version-mb',		#windows phone
				1164	=> 'chipset_make',
				1172 	=> "security_patch_level",
				1176	=> 'ipv6-mb',
				1177	=> 'tac',
				1192	=> 'lte_cat_dl',
				1193	=> 'lte_cat_ul',
				1196	=> 'vowifi-mb',
				1197	=> 'wpa',
				1199 	=> "carrier_aggregation",
				1200	=> 'vvm',		
				1204	=> 'lte_bands',
				1205 	=> "lte_bands_asia",
				1206 	=> "lte_bands_europe",
				1221	=> 'mdt',
				1222	=> 'tm9_8',
				1236	=> 'tm9_4',
				1238 	=> "lte_bands_usa",
				1240	=> 'volte_roam-mb',
				1244	=> '5g_support',
				1249	=> 'nr_bands',
				1250	=> 'endc',
				1255	=> 'apn_pdn_type-mb',
				1257	=> 'nsa_roam-mb',			
				1260	=> 'volte_switch_removed',
				1261	=> 'stir_shaken',	
				1273	=> '5g_brand_enablement-mb',
				1275 	=> "5g_sa_support-mb",
				1357	=> 'vonr-mb',
			);
		}
		
		#store all opc items
		$_opc_items_arr = array();

		foreach( $_items_arr AS $_item_id => $_item_name) {
			/*
			#this query is slow because of project_id IN
			$_sql = 'SELECT project_id, item_id,description
					FROM projects_items
					WHERE item_id ='.$_item_id.' AND project_id IN ('.implode(",",$_all_projects_releases).')';
			*/
			#faster to filter out out of range project_id in php vs "mysql project_id IN"
				$_sql = "
				SELECT project_id, item_id, description
				FROM projects_items
				WHERE item_id = ?";

			$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);

			$sqlParams = [(int)$_item_id];
			$sqlParamsType = "i";

			$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);	
			$rows = $result->findAll();

			foreach ($rows as $_data){	
				#is this project_id in-range? (faster than "mysql project_id IN")
				if (!isset($_all_projects_releases[$_data['project_id']])) {
					continue;
				}
				#is it multi-brand value?
				$_mb = strpos($_item_name,"-mb");
				
				$_json_arr = json_decode($_data['description'],true);
				$_selected_val = $_json_arr['cols']['col_1']['selected_value'];
				
				#is it multibrand value?
				if ($_mb===false) {
					if (in_array($_data['item_id'],array(1204,1205,1206,1238)) ) { #LTE band home,asia,europe,usa
						if ($_selected_val!="Not Supported" AND !empty($_selected_val)) {
							$_selected_array = json_decode($_selected_val,true);
							
							#do we have LTE_bands_final array? if yes, let's format it
							if (!empty($_selected_array['LTE_bands_final'])) {
								$_final_output = array();
								foreach($_selected_array["LTE_bands_final"] AS $_key => $_bands_data) {
									$_mimo = $_bands_data['mimo'];
									#translate mimo to numeric value
									if ($_mimo=="oneLayer") {
										$_mimo=1;
									}
									elseif ($_mimo=="twoLayers") {
										$_mimo=2;
									}
									elseif($_mimo=="fourLayers") {
										$_mimo=4;
									}
									elseif($_mimo=="eightLayers") {
										$_mimo=8;
									}
									
									#if this is 1204-home, we can make it flat output
									if ($_data['item_id']==1204) {
										$_final_output[] = $_bands_data['band_name'].",".$_mimo;
									}
									else {
										$_final_output[] = array('band_name'=>$_bands_data['band_name'],'mimo'=>$_mimo);
									}
								}
								
								#if this is 1204-home, we can make it flat output
								if ($_data['item_id']==1204) {
									$_selected_val = implode("|",$_final_output);
								}
								else {
									$_selected_val = $_final_output;
								}
							}
							else {
								$_selected_val = '';
							}
						}
						else {
							$_selected_val = '';
						}
					}
					elseif($_data['item_id']==1199) { #Carrier Aggregation
						if (($_selected_val!="Not Supported" OR $_selected_val!="Not Applicable") AND !empty($_selected_val)) {
							$_selected_array = json_decode($_selected_val,true);
							
							if (isset($_selected_array['CA_128'])) {
								#build final output string based on the following pattern
								#pattern: |ca_config:bcs:direction:PCC:MIMO1:MIMO2:MIMO3:MIMO4:MIMO5|
								$_ca_arr = array();
								foreach($_selected_array['CA_128']['combos'] AS $_key => $_cData) {
									#mimo
									$_x = 0;
									$_mimo_arr = array();
									while($_x<5) {
										if (isset($_cData['mimo'][$_x])) {
											#translate to numeric
											if ($_cData['mimo'][$_x]=='oneLayer') {
												$_mimo_arr[$_x] = 1;
											}
											elseif($_cData['mimo'][$_x]=='twoLayers') {
												$_mimo_arr[$_x] = 2;
											}
											elseif($_cData['mimo'][$_x]=='fourLayers') {
												$_mimo_arr[$_x] = 4;
											}
										}
										else {
											$_mimo_arr[$_x] = "";
										}
										$_x++;
									}		
									
									$_output_arr = array(
										'ca_config' => $_cData['ca_config'],
										'bcs'		=> trim($_cData['bcs']),
										'direction'	=> ($_cData['direction']=="")?"DL":$_cData['direction'],
										'pcc'		=> $_cData['pcc'],
										'mimo'		=> implode(",",$_mimo_arr),
									);
									
									$_ca_arr[$_key] = implode(":",$_output_arr);
								}
								
								$_selected_val = implode("|",$_ca_arr);
								if (!empty($_ca_arr)) {
									$_selected_val = "|".$_selected_val."|";
								}
							}
							else {
								$_selected_val = "Not Supported";
							}
						}
						else {
							$_selected_val = "Not Supported";
						}
					}
					elseif ($_data['item_id']==1249) {	#NR band						
						if ($_selected_val!="Not Supported" AND !empty($_selected_val)) {
							$_selected_array = json_decode($_selected_val,true);
							
							#do we have NR_bands_final array? if yes, let's format it
							if (!empty($_selected_array['NR_bands_final'])) {
								$_final_output = array();
								foreach($_selected_array["NR_bands_final"] AS $_key => $_bands_data) {
									$_final_output[] = $_bands_data['band_name'].":".($_band_data['dss']=="Supported"?"Y":"N");
								}				

								$_selected_val = "|".implode("|",$_final_output)."|";
							}
						}
						else {
							$_selected_val = '';
						}		
						
					}
					elseif ($_data['item_id']==1250) {	#EN-DC	
						if ($_selected_val!="Not Supported" AND !empty($_selected_val)) {
							$_selected_value = json_decode($_selected_val,true);

							if (isset($_selected_value['ENDC_final'])) {
								
								#build final output string based on the following pattern
								#pattern: |DL_config:ul_config:mimo1,mimo2,mimo3,...|
								
								$_endc_arr = array();
								foreach($_selected_value['ENDC_final'] AS $_key => $_eData) {
									
									foreach($_eData['fsc_sets']['fsc_mimo']['fsc_combo'] AS $_mimo_key => $_mimo_data) {
										#replace mimo string to integers
										$_mimo_arr = array_filter($_mimo_data['mimo_set']);
										$_mimo_arr = implode(",",$_mimo_arr);
										$_mimo_arr = str_replace("twoLayers","2",$_mimo_arr);
										$_mimo_arr = str_replace("fourLayers","4",$_mimo_arr);
										
										$_endc_combo = array (
											'DL_config'	=> $_eData['DL_config'],
											'UL_config'	=> $_eData['UL_config'],
											'mimo'		=> $_mimo_arr
										);
										
										#push into final EN-DC array
										$_endc_arr[] = implode(":",$_endc_combo);
									}
								}
								
								$_selected_val = "|".implode("|",$_endc_arr)."|";
							}
							else {
								$_selected_val = "Not Supported";
							}
						}
						else {
							$_selected_val = "Not Supported";
						}						
					}
					elseif ($_data['item_id']==1136) { #embedded module
						
						#look for the first brand container with a string
						$_data_arr = json_decode($_selected_val,true);
						$_module_str = '';
						foreach($_data_arr AS $_mData) {
							if (!empty(trim($_mData))) {
								$_module_str = trim($_mData);
								break;
							}
						}

						#did we find a string? if yes, check if it contains vendor name
						if (!empty($_module_str)) {
							foreach($data_vendors['m2m'] AS $_vID => $_vData) {
								$_pos_found = strpos(strtolower($_module_str), strtolower($_vData['vendor_name']));
								
								if($_pos_found !== false AND $_pos_found==0){
									$_module_str = trim(substr($_module_str,strlen($_vData['vendor_name'])));
									break;
								}
							}					
							
							#try to find matching project name to find asbuilt_project_id
							foreach($_all_projects AS $_parent_id => $_pReleases) {
								#take first release, because all releases should have same project name
								$_release_data = current($_pReleases);
								
								#does project name match module name?
								if ($_release_data['project_name']==$_module_str) {
									
									#is it the same project? If so, we will not consider it as embedded module.
									if ($_data['project_id']==$_release_data['project_id'] OR $_data['project_id']==$_release_data['parent_id']) {
										#clear the data, this is not embedded module.
										$_module_str = '';
										break;
									} else {
										#find asbuilt_project_id
										$_rPID = ($_release_data['parent_id']==0?$_release_data['project_id']:$_release_data['parent_id']);
										
										#store embedded module project id
										$_opc_items_arr[$_data['project_id']]['embedded_module_project_id'] = $_asbuilt_projects[$_rPID];
										
										break;
									}
								}							
							}
						}
						
						$_selected_val = $_module_str;
					}
					elseif($_data['item_id']==1139) { #1139 android OS version
						$_selected_val = $data_android_versions[$_selected_val];
					}
					elseif($_data['item_id']==15) { #gsm bands
						$_bands = $this->get_band_data_excel_formatting($_selected_val,$data_bands,'GSM', ',');
						
						$_selected_val = $_bands;
					}
					elseif($_data['item_id']==14) { #umts bands
						$_bands = $this->get_band_data_excel_formatting($_selected_val,$data_bands,'HSPA', ',');
						
						$_selected_val = $_bands;
					}
					elseif($_data['item_id']==927) { #dual_carrier bands
						$_bands = $this->get_band_data_excel_formatting($_selected_val,$data_bands,'HSPA', ',');
						
						$_selected_val = $_bands;
					}
					elseif($_data['item_id']==928) { #lte_bands_oem 						
						$_bands = $this->get_band_data_excel_formatting($_selected_val,$data_bands,'LTE', ',');
						
						$_selected_val = $_bands;
					}
					
					$_opc_items_arr[$_data['project_id']][$_items_arr[$_data['item_id']]] = $_selected_val;	
				}
				else {
					$_selected_val = json_decode($_selected_val,true);
					
					$_selected_val_mb = array();
					#we go through all brands to get brand display_name
					foreach($data_brands AS $_bid => $_bData) {
						if (isset($_selected_val[$_bid])) {
							if (!empty($_selected_val[$_bid])) {
								$_selected_val_mb[] = $_bData['display_name'].": ".$_selected_val[$_bid];
							}
						}
					}
					
					#1126 Launch date
					if ($_data['item_id']==1126) {					
						#store all launch date
						$_opc_items_arr[$_data['project_id']]['launch_date']['all'] = implode(',',$_selected_val_mb);
						
						#get TELUS/Koodo/PC Mobile/Public Mobile					
						foreach($_selected_val_mb AS $_key => $_lData) {
							$_str_arr = explode(": ",$_selected_val_mb[$_key]);
							
							$date = date_create($_str_arr[1]);
							$date = date_format($date, "d/m/Y");
							
							#fix date format
							$_selected_val_mb[$_key] = $_str_arr[0].": ".$date;
							
							#store brand specific launch date
							$_opc_items_arr[$_data['project_id']]['launch_date'][$_str_arr[0]] = $date;
						}
						#get single date (first occurance)
						$_str_arr = explode(": ",$_selected_val_mb[0]);
						$_opc_items_arr[$_data['project_id']]['launch_date']['single'] = $_str_arr[1];
					}
					elseif($_data['item_id']==1132) { #1132 SW version
						$_val_str = explode(": ",$_selected_val_mb[0]);
						#only remove first element
						if (count($_val_str) > 1) {
							array_shift($_val_str);
						}

						$_opc_items_arr[$_data['project_id']]['software_version'] = trim( is_array($_val_str)?implode(": ",$_val_str):$_val_str);						
					}
					elseif($_data['item_id']==1109) { #1109 VoLTE						
						//we only want to keep all brands as individual values
						foreach($_selected_val_mb AS $_vkey => $_vData) {
							$_str = '';
							$_str = explode(": ",$_vData);
							
							if ($_str[0]=="TELUS") {
								$_opc_items_arr[$_data['project_id']]['volte_telus'] = $_str[1];
							}
							elseif ($_str[0]=="Koodo") {
								$_opc_items_arr[$_data['project_id']]['volte_koodo'] = $_str[1];
							}
							elseif ($_str[0]=="Public Mobile") {
								$_opc_items_arr[$_data['project_id']]['volte_pm'] = $_str[1];
							}
							elseif ($_str[0]=="PC Mobile") {
								$_opc_items_arr[$_data['project_id']]['volte_pc'] = $_str[1];
							}
						}
						
						#VoLTE Device column
						if($_opc_items_arr[$_data['project_id']]['volte_telus'] ==  '' || $_opc_items_arr[$_data['project_id']]['volte_telus'] == 'Not Supported' || $_opc_items_arr[$_data['project_id']]['volte_telus'] == 'Not Applicable' ){
							$_opc_items_arr[$_data['project_id']]['volte_device'] ='Not Supported';
						}
						else {
							$_opc_items_arr[$_data['project_id']]['volte_device'] ='Supported';
						}
					}
					elseif($_data['item_id']==1255) {
						$_json_arr = json_decode($_data['description'],true);
						$_selected_val = $_json_arr['cols']['col_1']['selected_value'];
						$_json_arr = json_decode($_selected_val,true);

						if (is_array($_json_arr)) {
							
							//we only want to keep all brands as individual values
							foreach($_selected_val_mb AS $_vkey => $_aData) {
								$_str = '';
								$_str = explode(": ",$_aData);
								
								if ($_str[0]=="TELUS") {
									$_opc_items_arr[$_data['project_id']]['apn_pdn_type_telus'] = $_str[1];
								}
								elseif ($_str[0]=="Koodo") {
									$_opc_items_arr[$_data['project_id']]['apn_pdn_type_koodo'] = $_str[1];
								}
								elseif ($_str[0]=="Public Mobile") {
									$_opc_items_arr[$_data['project_id']]['apn_pdn_type_pm'] = $_str[1];
								}
								elseif ($_str[0]=="PC Mobile") {
									$_opc_items_arr[$_data['project_id']]['apn_pdn_type_pc'] = $_str[1];
								}
							}
						}
						else {
							$_opc_items_arr[$_data['project_id']]['apn_pdn_type'] = $_selected_val;
						}
						
						
					}
					else {
						#1133 SVN
						if ($_data['item_id']==1133) {
							$_opc_items_arr[$_data['project_id']]['svn_single'] = trim(strrchr($_selected_val_mb[0]," "));
						}						
						
						$_opc_items_arr[$_data['project_id']][str_replace("-mb","",$_items_arr[$_data['item_id']])] = implode(',',$_selected_val_mb);
					}
				}
			}
		}
		unset($_all_projects_releases);
		
		#loop through all releases to build SVN data
		$_svn_range_arr = array();
		foreach($_all_projects AS $_parent_id => $_pReleases) {
			foreach($_pReleases AS $_project_id => $_rData) {
				#do we have SVN data?
				if (isset($_opc_items_arr[$_project_id]['svn_single'])) {
					#os_version = android_version>os_version>sw_version
					$_tArr = '';
					$_str = '';
					$_os_version = '';
					if (isset($_opc_items_arr[$_project_id]['android_version'])) {
						$_tArr =  explode(',',$_opc_items_arr[$_project_id]['android_version']);
						$_str = explode(": ",$_tArr[0]);
						$_os_version = $_str[1];
					}
					elseif(isset($_opc_items_arr[$_project_id]['os_version'])) {
						$_tArr =  explode(',',$_opc_items_arr[$_project_id]['os_version']);
						$_str = explode(": ",$_tArr[0]);
						$_os_version = $_str[1];
					}
					elseif(isset($_opc_items_arr[$_project_id]['software_version'])) {
						$_os_version = $_opc_items_arr[$_project_id]['software_version'];
					}
					
					#do we have this SVN+os_version in the array already? if not, we push it in
					if (!isset($_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['all']) OR !isset($_os_version,$_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['all'][$_os_version])) {

						#push into SVN array
						$_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['all'][$_os_version] = $_os_version;
						
						#sort SVN range
						ksort($_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range']);
						
						#min_os
						if (!isset($_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['min_os'])) {
							$_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['min_os'] = $_os_version;
						}
						elseif(strnatcmp($_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['min_os'],$_os_version) > 0) {
							$_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['min_os'] = $_os_version;
						}
						
						#max_os
						if (!isset($_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['max_os'])) {
							$_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['max_os'] = $_os_version;
						}
						elseif(strnatcmp($_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['max_os'],$_os_version) < 0) {
							$_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['max_os'] = $_os_version;
						}
					}
				}
				
				#does this project uses embedded module? if yes, we can push SVN data onto the parent module project
				if (isset($_opc_items_arr[$_project_id]['embedded_module_project_id'])) {
					$_embedded_module_asbuilt_project_id = $_opc_items_arr[$_project_id]['embedded_module_project_id'];
					
					#do we have this SVN+os_version in the array already? if not, we push it in
					if (!isset($_svn_range_arr[$_embedded_module_asbuilt_project_id]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['all']) OR !isset($_svn_range_arr[$_embedded_module_asbuilt_project_id]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['all'][$_os_version])) {
					
						#push into SVN array
						$_svn_range_arr[$_embedded_module_asbuilt_project_id]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['all'][$_os_version] = $_os_version;
											
						#sort SVN range
						ksort($_svn_range_arr[$_embedded_module_asbuilt_project_id]['svn_range']);
											
						#min_os
						if (!isset($_svn_range_arr[$_embedded_module_asbuilt_project_id]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['min_os'])) {
							$_svn_range_arr[$_embedded_module_asbuilt_project_id]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['min_os'] = $_os_version;
						}
						elseif(strnatcmp($_svn_range_arr[$_embedded_module_asbuilt_project_id]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['min_os'],$_os_version) > 0) {
							$_svn_range_arr[$_embedded_module_asbuilt_project_id]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['min_os'] = $_os_version;
						}
						
						#max_os
						if (!isset($_svn_range_arr[$_embedded_module_asbuilt_project_id]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['max_os'])) {
							$_svn_range_arr[$_embedded_module_asbuilt_project_id]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['max_os'] = $_os_version;
						}
						elseif(strnatcmp($_svn_range_arr[$_embedded_module_asbuilt_project_id]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['max_os'],$_os_version) < 0) {
							$_svn_range_arr[$_embedded_module_asbuilt_project_id]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['max_os'] = $_os_version;
						}
						
						#mark down this integration project, we add new row in final array for output
						$_svn_range_arr[$_embedded_module_asbuilt_project_id]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['integration_pids'][$_project_id] = $_project_id;
					}
				}
				
				#M2M projects:  if we don't have a launch date, copy TA date as launch date
				$_ta_date_copied = 'NO';
				if($_rData['consumer'] == 'M2M'){
					if(	$_opc_items_arr[$_project_id]['launch_date']['single'] == '' && $data_ta_dates[$_project_id]['single'] != ''){
						$_opc_items_arr[$_project_id]['launch_date']['single'] = $data_ta_dates[$_project_id]['single'];
						$_ta_date_copied = 'YES';
					}
				}
				$_opc_items_arr[$_project_id]['missing_ta_date'] = $_ta_date_copied;
				
				#OS name
				#use Android version if available, if not, then we use OS Version
				$_platform = $data_platforms[$_rData['platform_id']]['app_platform_name'];
				
				$_os_name = '';
				if ($_platform=="Android") {
					#use OS Version.  Get the string inside brackets (xxx)
					if (isset($_opc_items_arr[$_project_id]['os_version'])) {
						$_os_version = $_opc_items_arr[$_project_id]['os_version'];
					
						$_os_name = trim(str_replace(")","",str_replace("(","",strrchr($_os_version,"("))));
					}
				}
				elseif ($_platform=="Apple" OR $_platform =="Blackberry") {
					#use SW Version.  Remove string iOS, then use first value before first occurrance of a period "."
					if (isset($_opc_items_arr[$_project_id]['software_version'])) {
						$_sw_version = $_opc_items_arr[$_project_id]['software_version'];
						
						$_str_arr = explode(".",str_replace("iOS","",$_sw_version));
						$_os_name = trim($_str_arr[0]);
					}
				}
				elseif ($_platform=="Windows Phone") {
					#use sw version.  
					#If string start with Windows, we keep the entire string
					#else, we take first numeric value before a period "."
					#take out brand name xxx:
					if (isset($_opc_items_arr[$_project_id]['software_version'])) {
						$_sw_version = $_opc_items_arr[$_project_id]['software_version'];
						
						if (strpos($_sw_version,"Windows") !== false) {
							$_os_name = $_sw_version;
						}
						else {
							$_str = $_sw_version;
							
							#try to take away brand name if there is one
							if (strpos($_sw_version,":") !== false) {
								$_str_arr = explode(": ",$_sw_version);
								$_str = $_str_arr[1];
							}
							
							#take str before first period "."
							$_str_arr = explode(".",$_str);
							$_os_name = $_str_arr[0];
						}
					}
				}
				$_opc_items_arr[$_project_id]['os_name'] = $_os_name;
				
				##LTE Bands Roaming
				#do we have any roaming LTE bands support? If yes, let's combine them into one array
				$_lte_ue_roaming_selected = array();
				$_lte_asia = $_opc_items_arr[$_project_id]['lte_bands_asia'];
				$_lte_europe = $_opc_items_arr[$_project_id]['lte_bands_europe'];
				$_lte_usa = $_opc_items_arr[$_project_id]['lte_bands_usa'];
				
				if ($_lte_asia!="Not Supported" AND !empty($_lte_asia) AND $_lte_asia != '[]') {
					$_lte_ue_roaming_selected = $_lte_asia;
				}
				
				if ($_lte_europe!="Not Supported" AND !empty($_lte_europe)) {
					foreach ($_lte_europe AS $_band_val) {
						if (!in_array($_band_val,$_lte_ue_roaming_selected)) {
							array_push($_lte_ue_roaming_selected,$_band_val);
						}
					}
				}
				
				#do we have any roaming LTE bands support? If yes, let's combine them into one array
				if ($_lte_usa!="Not Supported" AND !empty($_lte_usa)) {
					foreach ($_lte_usa AS $_band_val) {
						if (!in_array($_band_val,$_lte_ue_roaming_selected)) {
							array_push($_lte_ue_roaming_selected,$_band_val);
						}
					}
				}
				
				#if we have roaming bands, lets sort them
				if (!empty($_lte_ue_roaming_selected)) {
					
					usort($_lte_ue_roaming_selected,array($this,"compare_bands_LTE"));

					#format into flat string
					$_final_arr = array();
					foreach ($_lte_ue_roaming_selected AS $_band_arr) {
						$_final_arr[] = implode(",",$_band_arr);
					}
					
					$_lte_ue_roaming_selected = "|".implode("|",$_final_arr)."|";
				}
				else {
					$_lte_ue_roaming_selected = '';
				}
				$_opc_items_arr[$_project_id]['lte_roaming'] = $_lte_ue_roaming_selected;		

				#Highest LTE Category combined
				$_opc_items_arr[$_project_id]['highest_lte_category_combined'] = "|".$_opc_items_arr[$_project_id]['lte_cat']."|".$_opc_items_arr[$_project_id]['lte_cat_dl']."|".$_opc_items_arr[$_project_id]['lte_cat_ul']."|";
				
				##Features
				$_features = array();
				
				#VoWifi
				if (isset($_opc_items_arr[$_project_id]['vowifi'])) {
					if (strpos($_opc_items_arr[$_project_id]['vowifi'],'TELUS: Yes') !== false) {
						$_features[] = 'VoWiFi';
					}
				}
				
				#VVM
				if ($_opc_items_arr[$_project_id]['vvm']=='Yes') {
					$_features[] = 'VVM';
				}
				
				#WPA
				if ($_opc_items_arr[$_project_id]['wpa']=='Yes') {
					$_features[] = 'WPA';
				}
			
				#VoLTE Roam
				//include both TELUS and Koodo disregarding to the project's supported brands			
				if (isset($_opc_items_arr[$_project_id]['volte_roam'])) {
					if (strpos($_opc_items_arr[$_project_id]['volte_roam'],'TELUS: Supported') !== false) {
						$_features[] = 'VoLTE Roam TELUS';
					}
					
					if (strpos($_opc_items_arr[$_project_id]['volte_roam'],'Koodo: Supported') !== false) {
						$_features[] = 'VoLTE Roam Koodo';
					}
					
					if (strpos($_opc_items_arr[$_project_id]['volte_roam'],'Public Mobile: Supported') !== false) {
						$_features[] = 'VoLTE Roam Public Mobile';
					}
				}

				#VoLTE support Koodo/Public Mobile
				if ( isset($_opc_items_arr[$_project_id]['volte_koodo']) AND $_opc_items_arr[$_project_id]['volte_koodo'] == "Supported") {
					$_features[] = "VoLTE Koodo";
				}
				
				if ( isset($_opc_items_arr[$_project_id]['volte_pm']) AND $_opc_items_arr[$_project_id]['volte_pm'] == "Supported") {
					$_features[] = "VoLTE Public Mobile";
				}	
				
				#nr_bands
				if ( isset($_opc_items_arr[$_project_id]['5g_support']) AND $_opc_items_arr[$_project_id]['5g_support'] == "Yes") {
					$_features[] = '5G NR';
				}
				
				#TM9 8 Ports HW 1222=YES| TM9 4 Ports HW 1236=YES|
				if ( isset($_opc_items_arr[$_project_id]['tm9_8']) AND $_opc_items_arr[$_project_id]['tm9_8'] == "Yes") {
					$_features[] = 'TM9 8 Ports HW';
				}
				
				if ( isset($_opc_items_arr[$_project_id]['tm9_4']) AND $_opc_items_arr[$_project_id]['tm9_4'] == "Yes") {
					$_features[] = 'TM9 4 Ports HW';
				}
				
				#MDT
				if ( isset($_opc_items_arr[$_project_id]['mdt']) AND in_array($_opc_items_arr[$_project_id]['mdt'],array("Yes","Supported","SUPPORTED") ) ){
					$_features[] = 'MDT';
				}
				
				#VoLTE Swtich removed
				if ( isset($_opc_items_arr[$_project_id]['volte_switch_removed']) AND $_opc_items_arr[$_project_id]['volte_switch_removed'] == "Yes") {
					$_features[] = 'VoLTE Setting Switch Removed';
				}
				
				#APN PDN Type
				if ( isset($_opc_items_arr[$_project_id]['apn_pdn_type_telus'])) {
					$_features[] = $_opc_items_arr[$_project_id]['apn_pdn_type_telus'].' TELUS';
				}
				
				if ( isset($_opc_items_arr[$_project_id]['apn_pdn_type_koodo'])) {
					$_features[] = $_opc_items_arr[$_project_id]['apn_pdn_type_telus'].' Koodo';
				}
				
				if ( isset($_opc_items_arr[$_project_id]['apn_pdn_type_pm'])) {
					$_features[] = $_opc_items_arr[$_project_id]['apn_pdn_type_telus'].' Public Mobile';
				}
				
				if ( isset($_opc_items_arr[$_project_id]['apn_pdn_type'])) {
					$_features[] = $_opc_items_arr[$_project_id]['apn_pdn_type'];
				}
				
				#STIR-SHAKEN
				if ( isset($_opc_items_arr[$_project_id]['stir_shaken']) AND $_opc_items_arr[$_project_id]['stir_shaken'] == "Supported") {
					$_features[] = 'STIR-SHAKEN';
				}
				
				#NSA Roaming
				if (isset($_opc_items_arr[$_project_id]['nsa_roam'])) {
					if (strpos($_opc_items_arr[$_project_id]['nsa_roam'],'TELUS: Yes') !== false) {
						$_features[] = 'NSA Roam TELUS';
					}
					
					if (strpos($_opc_items_arr[$_project_id]['nsa_roam'],'Koodo: Yes') !== false) {
						$_features[] = 'NSA Roam Koodo';
					}
					
					if (strpos($_opc_items_arr[$_project_id]['nsa_roam'],'Public Mobile: Yes') !== false) {
						$_features[] = 'NSA Roam Public Mobile';
					}
				}
				
				#NSA brand enablement
				if (isset($_opc_items_arr[$_project_id]['5g_brand_enablement'])) {
					if (strpos($_opc_items_arr[$_project_id]['5g_brand_enablement'],'TELUS: Yes') !== false) {
						$_features[] = 'NSA TELUS';
					}
					
					if (strpos($_opc_items_arr[$_project_id]['5g_brand_enablement'],'Koodo: Yes') !== false) {
						$_features[] = 'NSA Koodo';
					}
					
					if (strpos($_opc_items_arr[$_project_id]['5g_brand_enablement'],'Public Mobile: Yes') !== false) {
						$_features[] = 'NSA Public Mobile';
					}
				}
								
				#VoWifi brand specific
				if (isset($_opc_items_arr[$_project_id]['vowifi'])) {
					if (strpos($_opc_items_arr[$_project_id]['vowifi'],'TELUS: Yes') !== false) {
						$_features[] = 'VoWiFi TELUS';
					}
					
					if (strpos($_opc_items_arr[$_project_id]['vowifi'],'Koodo: Yes') !== false) {
						$_features[] = 'VoWiFi Koodo';
					}
					
					if (strpos($_opc_items_arr[$_project_id]['vowifi'],'Public Mobile: Yes') !== false) {
						$_features[] = 'VoWiFi Public Mobile';
					}
				}
				
				#5G SA brand specific
				if (isset($_opc_items_arr[$_project_id]['5g_sa_support'])) {
					if (strpos($_opc_items_arr[$_project_id]['5g_sa_support'],'TELUS: Yes') !== false) {
						$_features[] = 'SA TELUS';
					}
					
					if (strpos($_opc_items_arr[$_project_id]['5g_sa_support'],'Koodo: Yes') !== false) {
						$_features[] = 'SA Koodo';
					}
					
					if (strpos($_opc_items_arr[$_project_id]['5g_sa_support'],'Public Mobile: Yes') !== false) {
						$_features[] = 'SA Public Mobile';
					}
				}

				#VoNR
				//include both TELUS and Koodo disregarding to the project's supported brands			
				if (isset($_opc_items_arr[$_project_id]['vonr'])) {
					if (strpos($_opc_items_arr[$_project_id]['vonr'],'TELUS: Supported') !== false) {
						$_features[] = 'VoNR TELUS';
					}
					
					if (strpos($_opc_items_arr[$_project_id]['vonr'],'Koodo: Supported') !== false) {
						$_features[] = 'VoNR Koodo';
					}
					
					if (strpos($_opc_items_arr[$_project_id]['vonr'],'Public Mobile: Supported') !== false) {
						$_features[] = 'VoNR Public';
					}
				}

				//features for Generic/Datalake (it can be different depending on Kenneth's request)
				$_features_datalake = $_features;
				$_features_generic = $_features;

				//TEST ONLY ** If we have any TEST logics
				$_features_test_datalake = $_features_datalake;	
				$_features_test_generic = $_features_generic;			
				
				//TEST ONLY END**				
								
				#flat output for all Features
				#is this (DATALAKE)?
				if ( $_report_type=='datalake' ) {					
					if (!empty($_features_datalake)) {
						#include following for production & TEST report
						$_opc_items_arr[$_project_id]['features']="|".implode("|",$_features_datalake)."|";
						
						#is this test report?  If yes, include following
						if ($_report_version=="test") { //TEST only
							$_opc_items_arr[$_project_id]['features_test']="|".implode("|",$_features_test_datalake)."|";
						}
					} else {
						$_opc_items_arr[$_project_id]['features']="";
						$_opc_items_arr[$_project_id]['features_test']="";
					}
				} # (GENERIC)
				else { 
					if (!empty($_features_generic)) {
						#include following for production & TEST report
						$_opc_items_arr[$_project_id]['features']="|".implode("|",$_features_generic)."|";
						
						#is this test report?  If yes, include following
						if ($_report_version=="test") { //TEST only
							$_opc_items_arr[$_project_id]['features_test']="|".implode("|",$_features_test_generic)."|";
						}
					}
					else {
						$_opc_items_arr[$_project_id]['features']="";
						$_opc_items_arr[$_project_id]['features_test']="";
					}
				}				
			}				
		}
		
		#add all releases into main $data array
		foreach($_all_projects AS $_parent_id => $_pReleases) {
			foreach($_pReleases AS $_project_id => $_rData) {				
				#format release_id=0 to 1, LAUNCH release
				if ($_rData['release_id']==0) {
					$_rData['release_id']=1;
				}
				
				#find svn_range_str if not created yet.
				if (!isset($_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range_str']) AND !is_null($_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'])) {
					$_svn_range_data = array_keys($_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range']);
					
					#build svn range string
					$_svn_range_str = array();
					$_svn_start = 0;
					$_svn_expect_next = 0;
					foreach($_svn_range_data AS $_svnNum) {
						#first svn of the range
						if ($_svn_start==0) {
							$_svn_start=$_svnNum;
							$_svn_expect_next=(int)$_svnNum+1;
							continue;
						}
						elseif((int)$_svnNum==$_svn_expect_next) { #in sequence
							$_svn_expect_next++;
						}
						elseif((int)$_svnNum!=$_svn_expect_next) { #new sequence
							#is there a range? or just single svn number?
							if (((int)$_svn_start+1)==$_svn_expect_next) { #single svn number
								$_svn_range_str[] = sprintf("%02d", $_svn_start);
							}
							else {
								$_svn_range_str[] = sprintf("%02d", $_svn_start).'-'.sprintf("%02d", ((int)$_svn_expect_next-1));
							}							
							
							#reset
							$_svn_start=(int)$_svnNum;
							$_svn_expect_next=(int)$_svnNum+1;
						}
					}
					
					#push final set into array
					#is there a range? or just single svn number?
					if ($_svn_start !=0) {
						if (((int)$_svn_start+1)==$_svn_expect_next) { #single svn number
							$_svn_range_str[] = sprintf("%02d", $_svn_start);
						}
						else {
							$_svn_range_str[] = sprintf("%02d", $_svn_start).'-'.sprintf("%02d", ((int)$_svn_expect_next-1));
						}	
					}
					
					#store flat data into main svn array
					$_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range_str'] = implode(",",$_svn_range_str);
				}
				
				#multiple OS SV?
				$_multiple_OS_SV = 'FALSE';
				if (isset($_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions'])) {
					if (count($_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['all']) > 1) {
						$_multiple_OS_SV = 'TRUE';
					}
				}
				
				if ($_report_short==1) { //Short version
				#push project rows into $data array for final output
					$data[$_project_id] = array(
						"Project Charter ID" 	=> $_project_id,
						"Project ID" 			=> $_asbuilt_projects[$_parent_id],
						"NR Band" 				=> $_opc_items_arr[$_project_id]['nr_bands'] ?? '',
						"EN-DC" 				=> $_opc_items_arr[$_project_id]['endc'] ?? '',
						"TAC" 					=> $_opc_items_arr[$_project_id]['tac'] ?? '',
					);
				}
				else {
					######FORMATTING FIX##########
					#format chipset make and model to ensure OEM name will not appear again in the chipset model entry
					$_chipset_make_n_model = $_opc_items_arr[$_project_id]['chipset_make']." ".trim(str_replace($_opc_items_arr[$_project_id]['chipset_make'],"",$_opc_items_arr[$_project_id]['chipset_model']));
					
					#format android os_version to use multi-brand format as well
					if (isset($_opc_items_arr[$_project_id]['android_version'])) {
						$_brands_arr = explode(",",$_opc_items_arr[$_project_id]['android_version']);
						$_new_os_version_arr = array();
						foreach($_brands_arr AS $_val) {
							$_bArr = explode(": ",$_val);
							$_brand_str = $_bArr[0];
							
							$_new_os_version_arr[] = $_brand_str.": ".$_opc_items_arr[$_project_id]['os_version'];
						}

						#final os_version in multibrand format
						$_opc_items_arr[$_project_id]['os_version'] = implode(",",$_new_os_version_arr);
					}
					
					#format LTE bands to add pipes wraping the flat array 
					if (!empty($_opc_items_arr[$_project_id]['lte_bands']) AND !str_starts_with($_opc_items_arr[$_project_id]['lte_bands'],"|")) {
						$_opc_items_arr[$_project_id]['lte_bands'] = "|".$_opc_items_arr[$_project_id]['lte_bands']."|";
					}
				
					#####FORMATTING FIX END ######
				
					#push project rows into $data array for final output
					$data[$_project_id] = array(
						"Project Charter ID" 	=> $_project_id,
						"Embedded Module Project ID" 	=> $_opc_items_arr[$_project_id]['embedded_module_project_id'] ?? '',
						"Module Model Number" 	=> $_opc_items_arr[$_project_id]['embedded_module'] ?? '',
						"Project ID" 			=> $_asbuilt_projects[$_parent_id],
						"Consumer/M2M"			=> $_rData['consumer'],
						"OEM"					=> $data_vendors['master'][$_rData['vendor_id']]['vendor_name'],
						"Project Name" 			=> $_rData['project_name'],
						"Model Number" 			=> $_rData['model_name'] ?? '',
						"PTCRB Model Number" 	=> $_opc_items_arr[$_project_id]['ptcrb'] ?? '',		
						"Commercial Name"		=> $_opc_items_arr[$_project_id]['commercial_name'] ?? '',
						"Project Launch Date"	=> $_opc_items_arr[$_project_id]['launch_date']['all'] ?? '',
						"Project Launch Date*"	=> $_opc_items_arr[$_project_id]['launch_date']['single'] ?? '',
						"Project Launch TELUS"	=> $_opc_items_arr[$_project_id]['launch_date']['TELUS'] ?? '',
						"Project Launch Koodo"	=> $_opc_items_arr[$_project_id]['launch_date']['Koodo'] ?? '',
						"Project Launch PC"		=> $_opc_items_arr[$_project_id]['launch_date']['PC Mobile'] ?? '',
						"Project Launch PM"		=> $_opc_items_arr[$_project_id]['launch_date']['Public Mobile'] ?? '',
						"Years Since Launch"	=> $this->year_since_launch($_opc_items_arr[$_project_id]['launch_date']['single']),
						"TA Date" 				=> $data_ta_dates[$_project_id]['all'] ?? '',
						"TA Date*"				=> $data_ta_dates[$_project_id]['single'] ?? '',
						"Release" 				=> $data_releases[$_rData['release_id']]['release_name'],
						"Chipset Make & Model"	=> $_chipset_make_n_model,
						"HSPA 3GPP Release"		=> $_opc_items_arr[$_project_id]['hspa_3gpp_rel'] ?? '',
						"LTE 3GPP Release"		=> $_opc_items_arr[$_project_id]['lte_3gpp_rel'] ?? '',
						"HSDPA"					=> $_opc_items_arr[$_project_id]['hsdpa'] ?? '',
						"HSUPA"					=> $_opc_items_arr[$_project_id]['hsupa'] ?? '',
						"Platform"				=> $data_platforms[$_rData['platform_id']]['app_platform_name'],
						"SVN Number"			=> $_opc_items_arr[$_project_id]['svn'] ?? '',
						"SVN Number*"			=> sprintf("%02d", $_opc_items_arr[$_project_id]['svn_single'] ) ?? '',
						"SVN Range"				=> $_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range_str'],
						"SW Version"			=> $_opc_items_arr[$_project_id]['software_version'] ?? '',	
						"OS Version"			=> $_opc_items_arr[$_project_id]['os_version'] ?? '',	
						"Android Version"		=> $_opc_items_arr[$_project_id]['android_version'] ?? '',	
						"MAX OS Version"		=> $_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['max_os'] ?? '',
						"MIN OS Version"		=> $_svn_range_arr[$_asbuilt_projects[$_parent_id]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['min_os'] ?? '',
						"OS Name"				=> $_opc_items_arr[$_project_id]['os_name'] ?? '',
						"SV with multiple OS"	=> $_multiple_OS_SV,
						"Security Patch Level"	=> $_opc_items_arr[$_project_id]['security_patch_level'] ?? '',	
						"Device Type"			=> $_rData['device_type']=="Handheld"?"Handset":$_rData['device_type'],
						"GSM / GPRS / EDGE Bands Supported"	=> $_opc_items_arr[$_project_id]['gsm_bands'] ?? '',
						"UMTS Bands Supported"	=> $_opc_items_arr[$_project_id]['umts_bands'] ?? '',
						"Dual Carrier Bands Supported"	=> $_opc_items_arr[$_project_id]['dual_carrier_bands'] ?? '',
						"LTE Bands Supported"	=> $_opc_items_arr[$_project_id]['lte_bands_oem'] ?? '',
						"UE Frequency Bands - LTE"	=> ";;".($_opc_items_arr[$_project_id]['lte_bands'] ?? '')."//".($_opc_items_arr[$_project_id]['lte_roaming'] ?? ''),
						"LTE Bands with IC Approval"	=> '',	#retired field
						"IC Approval"			=> '',			#retired field
						"Highest LTE Category"	=> $_opc_items_arr[$_project_id]['highest_lte_category_combined'] ?? '',
						"Carrier Aggregation"	=> '',			#retired field
						"UE Carrier Aggregation"	=> $_opc_items_arr[$_project_id]['carrier_aggregation'] ?? '',
						"HD Voice"				=> $_opc_items_arr[$_project_id]['hdvoice'] ?? '',
						"IPv6"					=> $_opc_items_arr[$_project_id]['ipv6'] ?? '',
						"Enterprise IPv6"		=> $_opc_items_arr[$_project_id]['ent_ipv6'] ?? '',
						"MOCN"					=> $_opc_items_arr[$_project_id]['mocn'] ?? '',
						"VoLTE"					=> $_opc_items_arr[$_project_id]['volte_telus'] ?? '',
						"VoLTE Device"			=> $_opc_items_arr[$_project_id]['volte_device'],
						"SIM Type"				=> $_opc_items_arr[$_project_id]['sim_type'] ?? '',
						"Launch Date from TA Date"	=> $_opc_items_arr[$_project_id]['missing_ta_date'],
						"Features"				=> $_opc_items_arr[$_project_id]['features'] ?? '',
					);
				}
				
				if ( $_report_type=='datalake' AND $_report_version=='test' ) {	
					#add Features test column
					$data[$_project_id]['Features TEST'] = $_opc_items_arr[$_project_id]['features_test'] ?? '';
				}
				elseif ( $_report_type!='datalake') {
					#include following for production & TEST Generic report
					$data[$_project_id]['NR Band'] 	= $_opc_items_arr[$_project_id]['nr_bands'] ?? '';
					$data[$_project_id]['EN-DC'] 	= $_opc_items_arr[$_project_id]['endc'] ?? '';
					$data[$_project_id]['TAC'] 		= $_opc_items_arr[$_project_id]['tac'] ?? '';
					$data[$_project_id]['VoLTE Koodo'] = $_opc_items_arr[$_project_id]['volte_koodo'] ?? '';
					
					if ($_report_version=='test') {
						$data[$_project_id]['Features TEST'] = $_opc_items_arr[$_project_id]['features_test'] ?? '';
					}					
				}			
				
				#does this release uses an existing module? if yes, we push another row for the module with this release's SVN, TA date, SW info
				if (isset($_opc_items_arr[$_project_id]['embedded_module_project_id'])) {
					
					#we only create new row for the first occurance of integration project that uses a new SVN/os_version combo under this module
					#we will not create duplicated rows for the module/SVN/os_version combo
					#'integration_pids' holds the integration project_id that should create a new row
					if (isset($_svn_range_arr[$_opc_items_arr[$_project_id]['embedded_module_project_id']]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['integration_pids'])) {
						#should we print this integration svn/os_version combo?
						if (isset($_svn_range_arr[$_opc_items_arr[$_project_id]['embedded_module_project_id']]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['integration_pids'][$_project_id])) {
							
							#does the module project exist in the in-range projects? 
							if (isset($_all_modules[$_opc_items_arr[$_project_id]['embedded_module_project_id']])) {
								#module pc ID
								$_module_pcID = $_all_modules[$_opc_items_arr[$_project_id]['embedded_module_project_id']];
	
								#get module parent project data
								$_module_pData = $_all_projects[$_module_pcID][$_module_pcID];
								
								#parent_id
								if ($_module_pData['parent_id']!=0) {
									$_module_parent_id = $_module_pData['parent_id'];
								}
								else {
									$_module_parent_id = $_module_pcID;
								}
								
								#format release_id=0 to 1, LAUNCH release
								if ($_module_pData['release_id']==0) {
									$_module_pData['release_id']=1;
								}	

								#multiple OS SV?
								$_multiple_OS_SV = 'FALSE';
								if (isset($_svn_range_arr[$_asbuilt_projects[$_module_pcID]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions'])) {
									if (count($_svn_range_arr[$_asbuilt_projects[$_module_pcID]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['all']) > 1) {
										$_multiple_OS_SV = 'TRUE';
									}
								}
								
								if ($_report_short==1) { //Short version
									#push project rows into $data array for final output		
									$data['em.'.$_project_id] = array(
										"Project Charter ID" 	=> '',
										"Project ID" 			=> $_asbuilt_projects[$_module_parent_id],
										"NR Band" 				=> $_opc_items_arr[$_module_pcID]['nr_bands'] ?? '',
										"EN-DC" 				=> $_opc_items_arr[$_module_pcID]['endc'] ?? '',
										"TAC"					=> $_opc_items_arr[$_module_pcID]['tac'] ?? '',
									);
								}
								else {
									/********** FORMATTING*************/
									if (!empty($_opc_items_arr[$_module_pcID]['lte_bands']) AND !str_starts_with($_opc_items_arr[$_module_pcID]['lte_bands'],"|")) {
										$_opc_items_arr[$_module_pcID]['lte_bands'] = '|'.$_opc_items_arr[$_module_pcID]['lte_bands']."|";
									}
									/********** FORMATTING END ********/
								
									$data['em.'.$_project_id] = array(
										"Project Charter ID" 	=> '',
										"Embedded Module Project ID" 	=> '',
										"Module Module Number" 	=> '',
										"Project ID" 			=> $_asbuilt_projects[$_module_parent_id],
										"Consumer/M2M"			=> $_module_pData['consumer'],
										"OEM"					=> $data_vendors['master'][$_module_pData['vendor_id']]['vendor_name'],
										"Project Name" 			=> $_module_pData['project_name'],
										"Model Number" 			=> $_module_pData['model_name'] ?? '',
										"PTCRB Model Number" 	=>  $_opc_items_arr[$_module_pcID]['ptcrb'] ?? '',		
										"Commercial Name"		=> $_opc_items_arr[$_module_pcID]['commercial_name'] ?? '',
										"Project Launch Date"	=> $_opc_items_arr[$_module_pcID]['launch_date']['all'] ?? '',
										"Project Launch Date*"	=> (isset($_opc_items_arr[$_module_pcID]['launch_date']['single'])?$_opc_items_arr[$_module_pcID]['launch_date']['single']:''),
										"Project Launch TELUS"	=> (isset($_opc_items_arr[$_module_pcID]['launch_date']['TELUS'])?$_opc_items_arr[$_module_pcID]['launch_date']['TELUS']:'') ?? '',
										"Project Launch Koodo"	=> (isset($_opc_items_arr[$_module_pcID]['launch_date']['Koodo'])?$_opc_items_arr[$_module_pcID]['launch_date']['Koodo']:'') ?? '',
										"Project Launch PC"		=> (isset($_opc_items_arr[$_module_pcID]['launch_date']['PC Mobile'])?$_opc_items_arr[$_module_pcID]['launch_date']['PC Mobile']:'') ?? '',
										"Project Launch PM"		=> (isset($_opc_items_arr[$_module_pcID]['launch_date']['Public Mobile'])?$_opc_items_arr[$_module_pcID]['launch_date']['Public Mobile']:'') ?? '',
										"Years Since Launch"	=> $this->year_since_launch((isset($_opc_items_arr[$_module_pcID]['launch_date']['single'])?$_opc_items_arr[$_module_pcID]['launch_date']['single']:'')),
										"TA Date" 				=> $data_ta_dates[$_project_id]['all'] ?? '',
										"TA Date*"				=> $data_ta_dates[$_project_id]['single'] ?? '',
										"Release" 				=> $data_releases[$_module_pData['release_id']]['release_name'],
										"Chipset Make & Model"	=> $_opc_items_arr[$_module_pcID]['chipset_make']." ".$_opc_items_arr[$_module_pcID]['chipset_model'],
										"HSPA 3GPP Release"		=> $_opc_items_arr[$_module_pcID]['hspa_3gpp_rel'] ?? '',
										"LTE 3GPP Release"		=> $_opc_items_arr[$_module_pcID]['lte_3gpp_rel'] ?? '',
										"HSDPA"					=> $_opc_items_arr[$_module_pcID]['hsdpa'] ?? '',
										"HSUPA"					=> $_opc_items_arr[$_module_pcID]['hsupa'] ?? '',
										"Platform"				=> $data_platforms[$_module_pData['platform_id']]['app_platform_name'],
										"SVN Number"			=> $_opc_items_arr[$_project_id]['svn'] ?? '',
										"SVN Number*"			=> sprintf("%02d", $_opc_items_arr[$_project_id]['svn_single']) ?? '',
										"SVN Range"				=> $_svn_range_arr[$_asbuilt_projects[$_module_parent_id]]['svn_range_str'],
										"SW Version"			=> $_opc_items_arr[$_project_id]['software_version'] ?? '',
										"OS Version"			=> $_opc_items_arr[$_project_id]['os_version'] ?? '',
										"Android Version"		=> $_opc_items_arr[$_project_id]['android_version'] ?? '',
										"MAX OS Version"		=> $_svn_range_arr[$_asbuilt_projects[$_module_pcID]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['max_os'] ?? '',
										"MIN OS Version"		=> $_svn_range_arr[$_asbuilt_projects[$_module_pcID]]['svn_range'][$_opc_items_arr[$_project_id]['svn_single']]['os_versions']['min_os'] ?? '',
										"OS Name"				=> $_opc_items_arr[$_project_id]['os_name'] ?? '',
										"SV with multiple OS"	=> $_multiple_OS_SV,
										"Security Patch Level"	=> $_opc_items_arr[$_module_pcID]['security_patch_level'] ?? '',
										"Device Type"			=> $_module_pData['device_type']=="Handheld"?"Handset":$_module_pData['device_type'],
										"GSM/GPRS/EDGE Bands Supported"	=> $_opc_items_arr[$_module_pcID]['gsm_bands'] ?? '',
										"UMTS Bands Supported"	=> $_opc_items_arr[$_module_pcID]['umts_bands'] ?? '',
										"Dual Carrier Bands Supported"	=> $_opc_items_arr[$_module_pcID]['dual_carrier_bands'] ?? '',
										"LTE Bands Supported (Home)"	=> $_opc_items_arr[$_module_pcID]['lte_bands_oem'] ?? '',
										"UE Frequency Bands - LTE"	=> ";;".($_opc_items_arr[$_module_pcID]['lte_bands'] ?? '')."//".($_opc_items_arr[$_module_pcID]['lte_roaming'] ?? ''),
										"LTE Bands with IC Approval"	=> '',	#retired
										"IC Approval"			=> '',			#retired
										"Highest LTE Category"	=> $_opc_items_arr[$_module_pcID]['highest_lte_category_combined'] ?? '',
										"Carrier Aggregation"	=> '',			#retired
										"UE Carrier Aggregation"	=> $_opc_items_arr[$_module_pcID]['carrier_aggregation'] ?? '',
										"HD Voice"				=> $_opc_items_arr[$_module_pcID]['hdvoice'] ?? '',
										"IPv6"					=> $_opc_items_arr[$_module_pcID]['ipv6'] ?? '',
										"Enterprise IPv6"		=> $_opc_items_arr[$_module_pcID]['ent_ipv6'] ?? '',
										"MOCN"					=> $_opc_items_arr[$_module_pcID]['mocn'] ?? '',
										"VoLTE"					=> $_opc_items_arr[$_module_pcID]['volte_telus'] ?? '',
										"VoLTE Device"			=> $_opc_items_arr[$_module_pcID]['volte_device'],
										"SIM Type"				=> $_opc_items_arr[$_module_pcID]['sim_type'] ?? '',
										"Launch Date from TA Date"	=> $_opc_items_arr[$_module_pcID]['missing_ta_date'],
										"Features"				=> '',
									);
								}
								
								if ( $_report_type=='datalake' AND $_report_version=='test' ) {	
									#add Features test column
									$data['em.'.$_project_id]['Features TEST'] = $_opc_items_arr[$_module_pcID]['features_test'] ?? '';
								}
								elseif ( $_report_type!='datalake') {
									#include following for production & TEST Generic report
									$data['em.'.$_project_id]['NR Band'] 	= $_opc_items_arr[$_module_pcID]['nr_bands'] ?? '';
									$data['em.'.$_project_id]['EN-DC'] 	= $_opc_items_arr[$_module_pcID]['endc'] ?? '';
									$data['em.'.$_project_id]['TAC'] 		= $_opc_items_arr[$_module_pcID]['tac'] ?? '';
									$data['em.'.$_project_id]['VoLTE Koodo'] = $_opc_items_arr[$_module_pcID]['volte_koodo'] ?? '';
									
									if ($_report_version=='test') {
										$data['em.'.$_project_id]['Features TEST'] = $_opc_items_arr[$_module_pcID]['features_test'] ?? '';
									}					
								}
							}
						}
					}
				}
			}
		}
		
		unset($_opc_items_arr);
		unset($_asbuilt_projects);
		unset($_all_projects);
		unset($data_ta_dates);
		unset($_svn_range_arr);
		unset($_all_modules);
		
		#export data to csv file download
		app_export_csv($data,'ts_device_intelligence_ab_extract'.($_report_short==1?'_short':''),false);
		exit;	
	}
	/**
	 * Modules report
	 * @return csv download
	 */
	private function Modules_Report(){
		global $DB,$DB_SECURE,$DB_old,$Session,$preferences;
		
		#large report, we need more memory limit		
		//ini_set('memory_limit', '1024M');
		
		$vars = $_GET;
		
		#get all vendors data
		$data_vendors = $this->asbuilt_vendors();
		
		#get all tiers data
		$data_tiers = app_tiers_data(null);
		
		#get brands data
		$data_brands = app_brands_data(null);
		
		#get release data
		$data_releases = app_releases_data(null);
		
		#get all latest_release pid
		$_sql = 'SELECT * FROM asbuilt_projects';

		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$result = $DB_SECURE->query($q);
		$rows = $result->findAll();
	
		$_all_latest_release_pids = array();
		$_asbuilt_projects = array();
		foreach ($rows as $_data) {
			$_all_latest_release_pids[] = $_data['latest_release'];	
			$_asbuilt_projects[$_data['project_charter_id']] = $_data['project_id'];
		}
		
		#get all parent_id that are modules
		$placeholders = implode(',', array_fill(0, count($_all_latest_release_pids), '?'));

		$_sql = "
			SELECT project_id, parent_id
			FROM projects 
			WHERE project_id IN ($placeholders) AND device_type = 'Module'";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_map('intval', $_all_latest_release_pids);
		$sqlParamsType = str_repeat('i', count($_all_latest_release_pids));
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		unset($_all_latest_release_pids);
	
		$_all_parents = array();
		foreach ($rows as $_data) {
			if ($_data['parent_id'] == 0) {
				$_all_parents[] = $_data['project_id'];
			} else {
				$_all_parents[] = $_data['parent_id'];
			}
		}
		
		#get all releases project_ids
		$placeholders = implode(',', array_fill(0, count($_all_parents), '?'));

		$_sql = "
			SELECT project_id
			FROM projects 
			WHERE project_id IN ($placeholders) 
			OR parent_id IN ($placeholders)";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_merge(
			array_map('intval', $_all_parents),
			array_map('intval', $_all_parents)
		);
		$sqlParamsType = str_repeat('i', count($_all_parents) * 2);
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		unset($_all_parents);
	
		$_all_releases = array();
		foreach ($rows as $_data) {
			$_all_releases[] = $_data['project_id'];
		}
		
		#get all TA dates for all releases
		$placeholders = implode(',', array_fill(0, count($_all_releases), '?'));

		$_sql = "
			SELECT * FROM (
				SELECT project_id, 
					VALUE AS ta_date,
					ROW_NUMBER() OVER (PARTITION BY project_id ORDER BY transaction_id DESC, item_id) as rn
				FROM project_schedule_items
				WHERE field_id = 7 AND project_id IN ($placeholders)
			) X 
			WHERE rn = 1";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_map('intval', $_all_releases);
		$sqlParamsType = str_repeat('i', count($_all_releases));
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		unset($_all_releases);
	
		$_all_ta_dates = array();
		foreach ($rows as $_data) {
			$_date_arr = json_decode($_data['ta_date'], true);
			$_end_date = json_decode($_date_arr['end'], true);
			
			$_ta_date_arr = array();
			$_in_range = false;
			$_year_today = date("Y");
			foreach($data_brands AS $_bKey => $_bData) {
				if (isset($_end_date[$_bData['brand_id']])) {
					$_ta_date_arr[] = $_bData['brand_name'] . ': ' . $_end_date[$_bData['brand_id']];
					
					$_ta_year = date("Y", strtotime($_end_date[$_bData['brand_id']]));
					if (($_year_today - $vars['years']) <= (int)$_ta_year) {
						$_in_range = true;
					}
				}
			}
			
			if ($_in_range) {
				$_all_ta_dates[$_data['project_id']] = implode(chr(10), $_ta_date_arr);
			}			
		}
		
		#all in-range projects, all releases project_ids
		$_all_projects_releases = array_keys($_all_ta_dates);
		
		#get all projects releases within years range
		$placeholders = implode(',', array_fill(0, count($_all_projects_releases), '?'));

		$_sql = "
			SELECT *
			FROM projects
			WHERE project_id IN ($placeholders)
			ORDER BY date_added";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_map('intval', $_all_projects_releases);
		$sqlParamsType = str_repeat('i', count($_all_projects_releases));
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		$_all_projects = array();
		foreach ($rows as $_data) {
			$_parent_id = ($_data['parent_id'] == 0 ? $_data['project_id'] : $_data['parent_id']);
			$_all_projects[$_parent_id][$_data['project_id']] = $_data;	
		}
		
		#get all OPC items required for the report
		$_items_arr = array(
			1125 	=> 'commercial_name',
			1133 	=> 'svn-mb',
			1 		=> 'ptcrb',
			1164	=> 'chipset_make',
			9		=> 'chipset_model',
			1116	=> 'lte_3gpp_rel',
			19		=> 'mocn',
			1131	=> 'hardware_version-mb',
			1132	=> 'software_version-mb',
			1204	=> 'lte_bands',
			930		=> 'lte_cat',
			1192	=> 'lte_cat_dl',
			1193	=> 'lte_cat_ul',
			1249	=> 'nr_bands',
			1109	=> 'volte-mb',
		);
		$placeholders_items = implode(',', array_fill(0, count(array_keys($_items_arr)), '?'));
		$placeholders_projects = implode(',', array_fill(0, count($_all_projects_releases), '?'));
	
		$_sql = "
			SELECT project_id, item_id, description
			FROM projects_items
			WHERE item_id IN ($placeholders_items) 
			AND project_id IN ($placeholders_projects)";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_merge(
			array_map('intval', array_keys($_items_arr)),
			array_map('intval', $_all_projects_releases)
		);
		$sqlParamsType = str_repeat('i', count(array_keys($_items_arr)) + count($_all_projects_releases));
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		unset($_all_projects_releases);
		
		#store all opc items
		$_opc_items_arr = array();
		foreach ($rows as $_data){	
			#is it multi-brand value?
			$_mb = strpos($_items_arr[$_data['item_id']],"-mb");
			
			$_json_arr = json_decode($_data['description'],true);
			$_selected_val = $_json_arr['cols']['col_1']['selected_value'];
			
			#is it multibrand value?
			if ($_mb===false) {
				if ($_data['item_id']==1204) {	#LTE band
					$_lte_bands = json_decode($_selected_val,true);
					
					$_bands_arr = array();
					foreach($_lte_bands['LTE_bands_final'] AS $_bid => $_bData) {
						$_bands_arr[] = $_bData['band_name'];
					}
					
					$_selected_val = implode(",",$_bands_arr);
					
				}
				elseif ($_data['item_id']==1249) {	#NR band					
					$_bands = json_decode($_selected_val,true);

					$_bands_arr = array();
					foreach($_bands['NR_bands_final'] AS $_bid => $_bData) {
						$_bands_arr[] = $_bData['band_name'];
					}
					
					$_selected_val = implode(",",$_bands_arr);				
				}
				
				$_opc_items_arr[$_data['project_id']][$_items_arr[$_data['item_id']]] = $_selected_val;					
			}
			else {
				$_selected_val = json_decode($_selected_val,true);
				
				$_selected_val_mb = array();
				#we go through all brands to get brand display_name
				foreach($data_brands AS $_bid => $_bData) {
					if (isset($_selected_val[$_bid])) {
						if (!empty($_selected_val[$_bid])) {
							$_selected_val_mb[] = $_bData['display_name'].": ".$_selected_val[$_bid];
						}
					}
				}
				
				$_opc_items_arr[$_data['project_id']][str_replace("-mb","",$_items_arr[$_data['item_id']])] = implode(chr(10),$_selected_val_mb);
			}
		}
		
		#we loop through all projects once to find out the latest TA Date, software,hardware
		$_parent_latest_release = array();
		foreach($_all_projects AS $_parent_id => $_pReleases) {
			foreach($_pReleases AS $_project_id => $_rData) {
				#is this the latest release?
				if (!isset($_all_projects[$_parent_id]['latest_release_pid'])) {
					$_parent_latest_release[$_parent_id] = $_project_id;
				}				
				elseif ($_rData['release_id'] > $_all_projects[$_parent_id][$_all_projects[$_parent_id]['latest_release_pid']]['release_id'] ) {
					$_parent_latest_release[$_parent_id] = $_project_id;
				}
			}
		}

		#add all releases into main $data array
		foreach($_all_projects AS $_parent_id => $_pReleases) {
			foreach($_pReleases AS $_project_id => $_rData) {				
				#format release_id=0 to 1, LAUNCH release
				if ($_rData['release_id']==0) {
					$_release_id = 1;
				}
				else {
					$_release_id = $_rData['release_id'];
				}
				
				#push project rows into $data array for final output
				$data[$_project_id] = array(
					"Project ID" 			=> $_asbuilt_projects[$_parent_id],
					"Project Charter ID" 	=> $_project_id,
					"OEM"					=> $data_vendors['master'][$_rData['vendor_id']]['vendor_name'],
					"Project Name" 			=> $_rData['project_name'],
					"Model Number" 			=> $_rData['model_name'],
					"Commercial Name"		=> $_opc_items_arr[$_project_id]['commercial_name'],
					"TA Date" 				=> $_all_ta_dates[$_project_id],
					"Lastest TA Date"		=> $_all_ta_dates[$_parent_latest_release[$_parent_id]],
					"Release" 				=> $data_releases[$_release_id]['release_name'],
					"Chipset Make & Model"	=> $_opc_items_arr[$_project_id]['chipset_make']." ".$_opc_items_arr[$_project_id]['chipset_model'],
					"LTE 3GPP Release"		=> $_opc_items_arr[$_project_id]['lte_3gpp_rel'],
					"MOCN"					=> $_opc_items_arr[$_project_id]['mocn'],
					"Software"				=> $_opc_items_arr[$_project_id]['software_version'],
					"Latest Software"		=> $_opc_items_arr[$_parent_latest_release[$_parent_id]]['software_version'],
					"Hardware"				=> $_opc_items_arr[$_project_id]['hardware_version'],
					"Lastest Hardware"		=> $_opc_items_arr[$_parent_latest_release[$_parent_id]]['hardware_version'],									
					"# MRs"					=> count($_all_projects[$_parent_id]),
					"Tier"					=> $data_tiers[$_rData['tier_id']]['tier_name'],
					"LTE Bands Supported (Home)"	=> $_opc_items_arr[$_project_id]['lte_bands'],
					"Highest LTE Category"	=> $_opc_items_arr[$_project_id]['lte_cat'],
					"Highest LTE Category DL"	=> $_opc_items_arr[$_project_id]['lte_cat_dl'],
					"Highest LTE Category UL"	=> $_opc_items_arr[$_project_id]['lte_cat_ul'],
					"NR Bands Supported"	=> $_opc_items_arr[$_project_id]['nr_bands'],
					"SVN Number"			=> $_opc_items_arr[$_project_id]['svn'],
					"PTCRB Model Number" 	=>  $_opc_items_arr[$_project_id]['ptcrb'],		
					"VoLTE"					=> $_opc_items_arr[$_project_id]['volte'],
				);
			}
		}
		unset($_opc_items_arr);
		unset($_asbuilt_projects);
		unset($_all_projects);
		unset($_all_ta_dates);
		unset($_parent_latest_release);
		
		#export data to csv file download
		$_year_today = date("Y");
		app_export_csv($data,'ab-modules_report-('.($_year_today-$vars['years']).'-'.$_year_today.')');
		exit;	
	}
	/**
	 * Modem and Specialty devices report
	 * @return csv download
	 */
	private function Modem_Specialty_Report(){
		global $DB,$DB_SECURE,$DB_old,$Session,$preferences;
		
		#large report, we need more memory limit		
		//ini_set('memory_limit', '1024M');
		
		$vars = $_GET;
		
		#get all vendors data
		$data_vendors = $this->asbuilt_vendors();
		
		#get all tiers data
		$data_tiers = app_tiers_data(null);
		
		#get brands data
		$data_brands = app_brands_data(null);
		
		#get release data
		$data_releases = app_releases_data(null);
		
		#get all latest_release pid
		$_sql = 'SELECT * FROM asbuilt_projects';

		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$result = $DB_SECURE->query($q);
		$rows = $result->findAll();
	
		$_all_latest_release_pids = array();
		$_asbuilt_projects = array();
		foreach ($rows as $_data) {
			$_all_latest_release_pids[] = $_data['latest_release'];	
			$_asbuilt_projects[$_data['project_charter_id']] = $_data['project_id'];
		}
		
		#get all parent_id that are modules
		$placeholders = implode(',', array_fill(0, count($_all_latest_release_pids), '?'));

		$_sql = "
			SELECT project_id, parent_id
			FROM projects 
			WHERE project_id IN ($placeholders) 
			AND device_type IN ('Modem', 'Specialty')";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_map('intval', $_all_latest_release_pids);
		$sqlParamsType = str_repeat('i', count($_all_latest_release_pids));
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		unset($_all_latest_release_pids);
	
		$_all_parents = array();
		foreach ($rows as $_data) {
			if ($_data['parent_id'] == 0) {
				$_all_parents[] = $_data['project_id'];
			} else {
				$_all_parents[] = $_data['parent_id'];
			}
		}
		
		#get all releases project_ids
		$placeholders = implode(',', array_fill(0, count($_all_parents), '?'));

		$_sql = "
			SELECT project_id
			FROM projects 
			WHERE project_id IN ($placeholders) 
			OR parent_id IN ($placeholders)";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_merge(
			array_map('intval', $_all_parents),
			array_map('intval', $_all_parents)
		);
		$sqlParamsType = str_repeat('i', count($_all_parents) * 2);
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		unset($_all_parents);
	
		$_all_releases = array();
		foreach ($rows as $_data) {
			$_all_releases[] = $_data['project_id'];
		}
		
		#get all TA dates for all releases
		$placeholders = implode(',', array_fill(0, count($_all_releases), '?'));

		$_sql = "
			SELECT * FROM (
				SELECT project_id, 
					VALUE AS ta_date,
					ROW_NUMBER() OVER (PARTITION BY project_id ORDER BY transaction_id DESC, item_id) as rn
				FROM project_schedule_items
				WHERE field_id = 7 AND project_id IN ($placeholders)
			) X 
			WHERE rn = 1";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_map('intval', $_all_releases);
		$sqlParamsType = str_repeat('i', count($_all_releases));
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		unset($_all_releases);
	
		$_all_ta_dates = array();
		foreach ($rows as $_data) {
			$_date_arr = json_decode($_data['ta_date'], true);
			$_end_date = json_decode($_date_arr['end'], true);
			
			$_ta_date_arr = array();
			$_in_range = false;
			$_year_today = date("Y");
			foreach($data_brands AS $_bKey => $_bData) {
				if (isset($_end_date[$_bData['brand_id']])) {
					$_ta_date_arr[] = $_bData['brand_name'] . ': ' . $_end_date[$_bData['brand_id']];
					
					$_ta_year = date("Y", strtotime($_end_date[$_bData['brand_id']]));
					if (($_year_today - $vars['years']) <= (int)$_ta_year) {
						$_in_range = true;
					}
				}
			}
			
			if ($_in_range) {
				$_all_ta_dates[$_data['project_id']] = implode(chr(10), $_ta_date_arr);
			}			
		}
		
		#all in-range projects, all releases project_ids
		$_all_projects_releases = array_keys($_all_ta_dates);
		
		#get all projects releases within years range
		$placeholders = implode(',', array_fill(0, count($_all_projects_releases), '?'));

		$_sql = "
			SELECT *
			FROM projects
			WHERE project_id IN ($placeholders)
			ORDER BY date_added";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_map('intval', $_all_projects_releases);
		$sqlParamsType = str_repeat('i', count($_all_projects_releases));
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		$_all_projects = array();
		foreach ($rows as $_data) {
			$_parent_id = ($_data['parent_id'] == 0 ? $_data['project_id'] : $_data['parent_id']);
			$_all_projects[$_parent_id][$_data['project_id']] = $_data;	
		}
		
		#get all OPC items required for the report
		$_items_arr = array(
			1125 	=> 'commercial_name',
			1133 	=> 'svn-mb',
			1 		=> 'ptcrb',
			1164	=> 'chipset_make',
			9		=> 'chipset_model',
			1002	=> 'embedded_module_vendor',
			1003	=> 'embedded_module',
			1136	=> 'embedded_module-mb',
			1137	=> 'module_firmware_version-mb',
			1116	=> 'lte_3gpp_rel',
			19		=> 'mocn',
			1131	=> 'hardware_version-mb',
			1132	=> 'software_version-mb',
			1204	=> 'lte_bands',
			930		=> 'lte_cat',
			1192	=> 'lte_cat_dl',
			1193	=> 'lte_cat_ul',
			1249	=> 'nr_bands',
			1109	=> 'volte-mb',
		);
		$placeholders_items = implode(',', array_fill(0, count(array_keys($_items_arr)), '?'));
		$placeholders_projects = implode(',', array_fill(0, count($_all_projects_releases), '?'));
	
		$_sql = "
			SELECT project_id, item_id, description
			FROM projects_items
			WHERE item_id IN ($placeholders_items) 
			AND project_id IN ($placeholders_projects)";
	
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, 0);
	
		$sqlParams = array_merge(
			array_map('intval', array_keys($_items_arr)),
			array_map('intval', $_all_projects_releases)
		);
		$sqlParamsType = str_repeat('i', count(array_keys($_items_arr)) + count($_all_projects_releases));
	
		$result = $DB_SECURE->query($q, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();
	
		unset($_all_projects_releases);
		
		#store all opc items
		$_opc_items_arr = array();
		foreach ($rows as $_data){	
			#is it multi-brand value?
			$_mb = strpos($_items_arr[$_data['item_id']],"-mb");
			
			$_json_arr = json_decode($_data['description'],true);
			$_selected_val = $_json_arr['cols']['col_1']['selected_value'];
			
			#is it multibrand value?
			if ($_mb===false) {
				if ($_data['item_id']==1204) {	#LTE band
					$_lte_bands = json_decode($_selected_val,true);
					
					$_bands_arr = array();
					foreach($_lte_bands['LTE_bands_final'] AS $_bid => $_bData) {
						$_bands_arr[] = $_bData['band_name'];
					}
					
					$_selected_val = implode(",",$_bands_arr);
					
				}
				elseif ($_data['item_id']==1249) {	#NR band
					$_bands = json_decode($_selected_val,true);

					$_bands_arr = array();
					foreach($_bands['NR_bands_final'] AS $_bid => $_bData) {
						$_bands_arr[] = $_bData['band_name'];
					}
					
					$_selected_val = implode(",",$_bands_arr);
					
				}
				
				$_opc_items_arr[$_data['project_id']][$_items_arr[$_data['item_id']]] = $_selected_val;	
			}
			else {
				$_selected_val = json_decode($_selected_val,true);
				
				$_selected_val_mb = array();
				#we go through all brands to get brand display_name
				foreach($data_brands AS $_bid => $_bData) {
					if (isset($_selected_val[$_bid])) {
						if (!empty($_selected_val[$_bid])) {
							$_selected_val_mb[] = $_bData['display_name'].": ".$_selected_val[$_bid];
						}
					}
				}
				
				$_opc_items_arr[$_data['project_id']][str_replace("-mb","",$_items_arr[$_data['item_id']])] = implode(chr(10),$_selected_val_mb);
			}
		}	
		
		#we loop through all projects once to find out the latest TA Date, software,hardware
		$_parent_latest_release = array();
		foreach($_all_projects AS $_parent_id => $_pReleases) {
			foreach($_pReleases AS $_project_id => $_rData) {
				#is this the latest release?
				if (!isset($_all_projects[$_parent_id]['latest_release_pid'])) {
					$_parent_latest_release[$_parent_id] = $_project_id;
				}				
				elseif ($_rData['release_id'] > $_all_projects[$_parent_id][$_all_projects[$_parent_id]['latest_release_pid']]['release_id'] ) {
					$_parent_latest_release[$_parent_id] = $_project_id;
				}
			}
		}

		#add all releases into main $data array
		foreach($_all_projects AS $_parent_id => $_pReleases) {
			foreach($_pReleases AS $_project_id => $_rData) {				
				#format release_id=0 to 1, LAUNCH release
				if ($_rData['release_id']==0) {
					$_release_id = 1;
				}
				else {
					$_release_id = $_rData['release_id'];
				}
				
				#push project rows into $data array for final output
				$data[$_project_id] = array(
					"Project ID" 			=> $_asbuilt_projects[$_parent_id],
					"Project Charter ID" 	=> $_project_id,
					"OEM"					=> $data_vendors['master'][$_rData['vendor_id']]['vendor_name'],
					"Project Name" 			=> $_rData['project_name'],
					"Model Number" 			=> $_rData['model_name'],
					"Commercial Name"		=> $_opc_items_arr[$_project_id]['commercial_name'],
					"TA Date" 				=> $_all_ta_dates[$_project_id],
					"Lastest TA Date"		=> $_all_ta_dates[$_parent_latest_release[$_parent_id]],
					"Release" 				=> $data_releases[$_release_id]['release_name'],
					"Chipset Make & Model"	=> $_opc_items_arr[$_project_id]['chipset_make']." ".$_opc_items_arr[$_project_id]['chipset_model'],
					"Embedded Module Vendor" 	=> $_opc_items_arr[$_project_id]['embedded_module_vendor'],
					"Embedded module Number"	=> $_opc_items_arr[$_project_id]['embedded_module'],
					"Module Firmware Version"	=> $_opc_items_arr[$_project_id]['module_firmware_version'],
					"LTE 3GPP Release"		=> $_opc_items_arr[$_project_id]['lte_3gpp_rel'],
					"MOCN"					=> $_opc_items_arr[$_project_id]['mocn'],
					"Software"				=> $_opc_items_arr[$_project_id]['software_version'],
					"Latest Software"		=> $_opc_items_arr[$_parent_latest_release[$_parent_id]]['software_version'],
					"Hardware"				=> $_opc_items_arr[$_project_id]['hardware_version'],
					"Lastest Hardware"		=> $_opc_items_arr[$_parent_latest_release[$_parent_id]]['hardware_version'],									
					"# MRs"					=> count($_all_projects[$_parent_id]),
					"Device Type" 			=> $_rData['device_type'],
					"Tier"					=> $data_tiers[$_rData['tier_id']]['tier_name'],
					"LTE Bands Supported (Home)"	=> $_opc_items_arr[$_project_id]['lte_bands'],
					"Highest LTE Category"	=> $_opc_items_arr[$_project_id]['lte_cat'],
					"Highest LTE Category DL"	=> $_opc_items_arr[$_project_id]['lte_cat_dl'],
					"Highest LTE Category UL"	=> $_opc_items_arr[$_project_id]['lte_cat_ul'],
					"NR Bands Supported"	=> $_opc_items_arr[$_project_id]['nr_bands'],
					"SVN Number"			=> $_opc_items_arr[$_project_id]['svn'],
					"PTCRB Model Number" 	=>  $_opc_items_arr[$_project_id]['ptcrb'],		
					"VoLTE"					=> $_opc_items_arr[$_project_id]['volte'],
				);
			}
		}
		unset($_opc_items_arr);
		unset($_asbuilt_projects);
		unset($_all_projects);
		unset($_all_ta_dates);
		unset($_parent_latest_release);

		#export data to csv file download
		$_year_today = date("Y");
		app_export_csv($data,'ab-modem_specialty_report-('.($_year_today-$vars['years']).'-'.$_year_today.')');
		exit;	
	}
	/**
	 * custom
	 * @return bool
	 */
	private function Custom_Script_Copy_AB_Data() {
		global $DB_SECURE, $DB_old, $Session, $preferences;

		$result = $DB_SECURE->query("SELECT * FROM asbuilt_projects");
		$rows = $result->findAll();

		foreach ($rows as $data) {
			$_sql = "
				SELECT project_id
				FROM projects
				WHERE (project_id = ? OR parent_id = ?) AND STATUS = 'CLOSED'
				ORDER BY release_id DESC
				LIMIT 1";

			$sqlParams = [(int)$data['project_charter_id'], (int)$data['project_charter_id']];
			$sqlParamsType = "ii";

			$_pc_result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			$_pc_data = $_pc_result->findOne();

			$_sql = "
				SELECT *
				FROM projects_items
				WHERE item_id = 1123 AND project_id = ?";

			$sqlParams = [(int)$_pc_data['project_id']];
			$sqlParamsType = "i";

			$_image_result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
			$_image_data = $_image_result->findOne();
			$_image_data = json_decode($_image_data['description'], true);
			$_image_file_name = $_image_data['cols']['col_1']['selected_value'];

			$_sql = '
				UPDATE asbuilt_projects
				SET latest_release = ?, image_name = ?
				WHERE project_id = ?';

			$sqlParams = [(int)$_pc_data['project_id'], $_image_file_name, (int)$data['project_id']];
			$sqlParamsType = "isi";

			$DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
		}

		$_message = "custom script completed";

		system_set_audit($_audit_message);

		if ((bool)http_get_var(_Q_VAR_AJAX)) {
			http_json_return($_success, $_message);
		} else {
			$Session->AssignMessage($_message);
			html_send_header(http_get_link('asbuilt', array_merge(array('do' => _Q_ACT_MAIN), (array)$_http_qry_str)));
		}
		return true;
	}
	/**
	 * 
	 * @return all vendor names that exist in asbuilt
	 */
	function asbuilt_vendors() {
		global $DB_SECURE, $DB_old;
		
		$_sql = "
			SELECT DISTINCT 
				v.vendor_id, 
				v.vendor_name,
				p.consumer
			FROM info_vendors AS v
			RIGHT JOIN projects AS p ON p.vendor_id = v.vendor_id
			RIGHT JOIN asbuilt_projects AS ap ON ap.latest_release = p.project_id
			ORDER BY v.vendor_name";

		$q = $DB_old->sql_query_limit($_sql, 0, 0, 0);

		$result = $DB_SECURE->query($q);
		$rows = $result->findAll();

		$data_vendors = array();		
		foreach ($rows as $_data) {
			
			//if the returned row is empty (corrupted project data), we skip it
			if ($_data['vendor_id']==null OR $_data['vendor_name']==null) {
				continue;
			}
			$data_vendors['master'][$_data['vendor_id']]['vendor_name'] = $_data['vendor_name'];
			
			if ($_data['consumer'] == 'consumer') {
				$data_vendors['consumer'][$_data['vendor_id']]['vendor_name'] = $_data['vendor_name'];
			} else {
				$data_vendors['m2m'][$_data['vendor_id']]['vendor_name'] = $_data['vendor_name'];
			}
		}
		
		return $data_vendors;		
	}
	/**
	 * 
	 * get years since launch
	 */
	function year_since_launch($olddate){
		$years = '';
		if($olddate != ''){
			$old_date_string = $olddate;
			$current_time=time();
			$current_date = date("d/m/Y",$current_time);
			$current_date = explode("/", $current_date);
			$old_date_string = explode("/", $old_date_string);
			$years_since_launched = (($current_date[2] - $old_date_string[2]) * 12 + ( $current_date[1] -$old_date_string[1] )) / 12;
			$years = number_format($years_since_launched,2);
		}
		return $years;
	}
	/**
	 * 
	 * function to get bands data gsm,utms
	 */
	function get_band_data_excel_formatting($_selected_value,$_bands_array,$_category,$_delimiter){
		if (!is_null($_selected_value)) { # check if value is null
				$_element_arr = array();
				foreach($_bands_array AS $_band_id => $_band_data) {
					if ($_selected_value & $_band_data['bits'] AND $_band_data['category'] == $_category ) {
						$_element_arr[$_band_id] = $_band_data['band_support'].' ( '.$_band_data['band_name'].' )';
					}
				}
				$_element_name = implode($_delimiter,$_element_arr);
		} # if array key value not set then return empty string
		else {
			$_element_name = '';
		}
		return $_element_name;
	}
	/**
	*
	* function to sort LTE bands in "B4,2" format
	*/
	function compare_bands_LTE($a, $b){
		#remove the "B" from band_name
		$a["band_name"] = str_replace("B","",$a['band_name']);
		$b["band_name"] = str_replace("B","",$b['band_name']);
		
		if ($a["band_name"] == $b["band_name"] AND $a['mimo']==$b['mimo']) {
			return 0;
		}
		
		if (intval($a['band_name'])< intval($b['band_name']) OR ($a['band_name']==$b['band_name'] AND intval($a['mimo'])<intval($b['mimo']) ) ) {
			return -1;
		}
		else {
			return 1;
		}
	}
}
?>