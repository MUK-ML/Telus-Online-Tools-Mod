<?php
/**
* @version $Id: class.index.php 302 2017-09-20 13:52:19Z x119808 $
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
class Search{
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
		if( (bool)$preferences['group_preferences']['projects']['search'] != true )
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
			case( 'ta_tip' ):
				$this->TA_TIP();
			break;
			case( 'logs' ):
				$this->Logs();
			break;
			default:
				$this->Project_Data();
			break;
		}
	}
	/**
	 * Delete
	 * @return bool
	 */
	private function Project_Data(){
		global $Session,$DB,$DB_SECURE,$hiddens,$pagination,$message,$preferences;
		global $data_categories_items,$data_selected_item,$data_projects,$data_brands;
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'search',
			_Q_VAR_ACTION		=> 'project_data'
		);

		try {
			$validateData = array_merge($_POST);

			$checkSearchValue = function ($data) use (&$checkSearchValue) {
				$scriptPattern = '/<script|<\/script|&lt;script|&lt;\/script|&#60;script|&#60;\/script|&#x3c;script|&#x3c;\/script/i';
		
				$checkValue = function($value) use ($scriptPattern) {
					return !is_string($value) || preg_match($scriptPattern, $value) === 0;
				};
		
				if (is_string($data)) {
					return $checkValue($data);
				}
		
				if (is_array($data)) {
					foreach ($data as $item) {
						if (is_array($item)) {
							if (!$checkSearchValue($item)) {
								return false;
							}
						} elseif (!$checkValue($item)) {
							return false;
						}
					}
					return true;
				}
		
				return true;
			};

			$validationRules = [
				[
					'id' => 'item_list_search',
					'fieldName' => 'Field',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select a valid option from the dropdown menu.',
				],
				[
					'id' => 'item_value_search',
					'fieldName' => 'Search Keywords',
					'rules' => [$checkSearchValue],
					'errorMessage' => 'No script tags allowed.',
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
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$messageHtml = $validator->getErrorHtml();
				$Session->AssignMessage($messageHtml);
				html_send_header( http_get_link('search',array( 'do'=>'project_data' )) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage("Internal Server Error");
			html_send_header( http_get_link('search',array( 'do'=>'project_data' )) );
			return true;
		}


		
		#get all brands
		$whereArray = ['query' => "enabled=?", 'queryParams' => [1], 'queryParamsType' => "i"];
		$data_brands = app_brands_data($whereArray);
				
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

			#check if we have search value
			$data_selected_item['item_properties'] = json_decode($data_selected_item['item_properties'],true);
			$_var_type = $data_selected_item['item_properties']['col_1']['var_type'];
			$_source = $data_selected_item['item_properties']['col_1']['source'];
			
			#did user provide a search value?
			if (!empty($_POST['item_value_search'])) {	
				if (is_array($_POST['item_value_search'])) {
					$_search_value = $_POST['item_value_search'];
				}
				else {
					$_search_value = trim($_POST['item_value_search']);
				}
				#store search value in hiddens array
				$hiddens['last_searched_value']=$_search_value;
				
				
				#if this is FGI field search and user selected "show all values in bits".  We format it as a wildcard search for textbox fields
				$_is_fgi = false;
				if ($_var_type=="textbox" AND $_source=='fgi') {
					#store original FGI search value
					$_fgi_search_value = $_search_value;
					$_is_fgi = true;
					
					#cast search value and source type
					$_source='';
					$_search_value = '%';
					$hiddens['last_searched_value']=$_search_value;
				}
				
				#field type
				$whereArray = [
					'query' => "",
					'queryParams' => [],
					'queryParamsType' => ""
				];
				if ($_var_type=='textbox' AND $_source=='') {
					#do we have a search_value?
					if($_search_value=='' OR $_search_value=='%') {
						$_where = 'JSON_FAST(JSON_FAST(description,"col_1"),"selected_value") LIKE "%"';
						$whereArray['query'] = 'JSON_FAST(JSON_FAST(description,"col_1"),"selected_value") LIKE "%"';
					}
					else {
						$_search_value = strtolower($_search_value);
						
						#do we have an "AND" condition parameter?
						if (strpos($_search_value," and ")!==false) {
							#split the conditions into array objects
							$_and_arr = explode(" and ",$_search_value);
						}
						else {
							$_and_arr = array($_search_value);
						}
						
						#check each array item and see if we need to add double quote and wildcard
						foreach($_and_arr AS $_key => $_string) {
							if (strpos($_string,'"')===false) {
								$_and_arr[$_key] = 'JSON_FAST(JSON_FAST(description,"col_1"),"selected_value") LIKE "%'.$_string.'%"';							
							}
							else {
								$_and_arr[$_key] = 'JSON_FAST(JSON_FAST(description,"col_1"),"selected_value") LIKE '.$_string;			
							}
						}
						
						#format the array back into a string using AND delimiter
						$_where = implode(" AND ",$_and_arr);
						$whereArray['query'] = implode(" AND ",$_and_arr);
					}

				}
				elseif( $_var_type=='option') {
					#search for projects with the provided keyword or phrase = 'XXX'
					$_where = "JSON_FAST(JSON_FAST(description,'col_1'),'selected_value') = '".$_search_value."'";
					$whereArray['query'] = "JSON_FAST(JSON_FAST(description,'col_1'),'selected_value') = ?";
					$whereArray['queryParams'][] = $_search_value;
					$whereArray['queryParamsType'] = "s";
				}
				elseif( $_var_type=='option_multiple') {
					#search for projects that supports all selected values "bits"
					#get total bits
					$_total_selected_bits = 0;
					$_where_arr = array();
					#store search value in hiddens array
					$hiddens['last_searched_value']=array();
					foreach($_POST['item_value_search'] AS $_id => $_bits) {
						$_where_arr[] = $_bits." & JSON_FAST(JSON_FAST(description,'col_1'),'selected_value')";
						
						#store search value in hiddens array
						$hiddens['last_searched_value'][$_bits] = $_bits;
					}
					$_where = implode(" AND ",$_where_arr);
					$whereArray['query'] = implode(" AND ",$_where_arr);
				}
				elseif( $_var_type=='option_brands' OR ($_var_type=='textbox' AND $_source=='brands')) {			
					#store search value in hiddens array
					$_search_value_arr = array();
					foreach($_POST['item_value_search'] AS $_brand_key => $_search_value) {
						if ($_search_value=='') {
							$_search_value = 'ANY';
						}
						$_search_value_arr[] = $data_brands[$_brand_key]['display_name'].'='.$_search_value;
					}
					$hiddens['last_searched_value'] = implode(", ",$_search_value_arr);
					
					#only return projects_items with selected_value <> NULL
					$_where = "JSON_FAST(pi.description,'col_1') IS NOT NULL";
					$whereArray['query'] = "JSON_FAST(pi.description,'col_1') IS NOT NULL";
				}

				$_projects_items_value = app_projects_item_data_by_id(null,$data_selected_item['item_id'],$whereArray);

				#filter out non-match project items AFTER pulling all projects data
				if ($_var_type=='option_brands') {
					foreach($_projects_items_value AS $_pid => $_data) {
						$_selected_value = '';
						$_selected_value = $_data['description']['cols']['col_1']['selected_value'];
						$_json_selected_value = json_decode($_selected_value,true);
						#if is single value.  we apply that to all brands
						if (!is_array($_json_selected_value)) {
							foreach($data_brands AS $_brand_id => $_brand_name) {
								$_json_selected_value[$_brand_id] = $_selected_value;
							}
						}
						
						#replace original selected_value with array format
						$_selected_value = $_json_selected_value;
						
						#does this project value match search criteria?
						$_match = true;
						foreach($_POST['item_value_search'] AS $_brand_key => $_search_value) {
							if ($_selected_value[$_brand_key] != $_search_value AND $_search_value !='') {
								$_match = false;
								break;
							}
						}
						
						if ($_match) {
							#replace selected_value array back into projects_items_value array
							$_projects_items_value[$_pid]['description']['cols']['col_1']['selected_value'] = $_selected_value;
						}
						else {
							unset($_projects_items_value[$_pid]);
						}
					}					
				}
				elseif ($_var_type=='textbox' AND $_source=='brands') {
					foreach($_projects_items_value AS $_pid => $_data) {
						$_selected_value = '';
						$_selected_value = $_data['description']['cols']['col_1']['selected_value'];
						$_json_selected_value = json_decode($_selected_value,true);
						#if is single value.  we apply that to all brands
						if (!is_array($_json_selected_value)) {
							foreach($data_brands AS $_brand_id => $_brand_name) {
								$_json_selected_value[$_brand_id] = $_selected_value;
							}
						}
						
						#replace original selected_value with array format
						$_selected_value = $_json_selected_value;
						
						#does this project value match search criteria?
						$_match = true;
						foreach($_POST['item_value_search'] AS $_brand_key => $_search_value) {
							$_search_value = trim($_search_value);
							if (strpos($_selected_value[$_brand_key],$_search_value) === false AND ($_search_value !='' AND $_search_value !='ANY')) {
								$_match = false;
								break;
							}
						}
						
						if ($_match) {
							#replace selected_value array back into projects_items_value array
							$_projects_items_value[$_pid]['description']['cols']['col_1']['selected_value'] = $_selected_value;
						}
						else {
							unset($_projects_items_value[$_pid]);
						}
					}					
				}
				elseif ($_var_type=='textbox' AND $_is_fgi==true) {
					#go through each returned value and remove the ones that does not match standard format
					#32 bits (0 and 1 only)
					#remove all whitespace characters
					foreach($_projects_items_value AS $_pid => $_data) {
						$_selected_value = '';
						$_selected_value = $_data['description']['cols']['col_1']['selected_value'];
						
						#remove whitespace
						$_selected_value = str_replace(' ','',$_selected_value);
						
						#validation
						$_match = true;
						
						#is it 32 bits length?
						if (strlen($_selected_value) !=32) {
							$_match = false;
						}
						#is it only 0 and 1?
						elseif (strlen(str_replace('0','',str_replace('1','',$_selected_value))) > 0) {
							$_match = false;
						}
						
						if ($_match) {
							#replace selected_value array back into projects_items_value array
							$_projects_items_value[$_pid]['description']['cols']['col_1']['selected_value'] = chunk_split($_selected_value,8,' ');
						}
						else {
							unset($_projects_items_value[$_pid]);
						}
					}
					
					##compare values against search criterias
					# -1=exact string match
					# 0=plain 32 bits. include everything
					# something else selected? we do bit matching
					if (in_array(-1,$_fgi_search_value)) {						
						#format search string into chunk split 8
						$_search_string = chunk_split($_POST['fgi_string'],8,' ');
						
						#update the search criteria values into hidden field
						$hiddens['last_searched_value']=$_search_string;
						
						#loop through each project and find exact match
						foreach($_projects_items_value AS $_pid => $_data) {
							$_selected_value = '';
							$_selected_value = $_data['description']['cols']['col_1']['selected_value'];
							
							//is it exact match?
							if ($_selected_value != $_search_string) {
								#not a match, discard the project
								unset($_projects_items_value[$_pid]);	
							}
						}

					}
					elseif (!in_array(0,$_fgi_search_value)) {
						#update the search criteria values into hidden field
						$hiddens['last_searched_value']=implode(",",$_fgi_search_value);
						
						#loop through each project and try to match all selected bits
						foreach($_projects_items_value AS $_pid => $_data) {
							$_selected_value = '';
							$_selected_value = $_data['description']['cols']['col_1']['selected_value'];
							
							#remove whitespace
							$_selected_value = str_replace(' ','',$_selected_value);
							
							//split each bit into array value
							$_selected_value_arr = str_split($_selected_value);
							
							//loop through each selected criteria and see if it is a match
							foreach($_fgi_search_value AS $_bit) {
								#find the array key position
								$_bit_position = $_bit-101;
								
								#is the bit in $_bit_position=1?
								if ($_selected_value_arr[$_bit_position]!=1) {
									#not a match, discard the project
									unset($_projects_items_value[$_pid]);	
									break;
								}							
							}
						}
					}					
				}
				
				
				#do we have any projects returned with the result?
				if (!empty($_projects_items_value)) {					
					#get the project_id from all the returned projects
					$_project_ids = array_keys($_projects_items_value);

					$placeholders = implode(',', array_fill(0, count($_project_ids), '?'));
					$whereArray = [
						'query' => "p.project_id IN($placeholders)",
						'queryParams' => $_project_ids,
						'queryParamsType' => str_repeat("i", count($_project_ids))
					];
					#get all the projects data
					$_projects = app_projects_data(null,$whereArray,'','v.vendor_name,p.project_name,p.release_id');
				
					$data_projects['projects'] = $_projects;
					$data_projects['projects_items_value'] = $_projects_items_value;
					
					#search for the parents for each project
					#find out all releases that matched the value
					$_parent_projects = array();
					foreach($data_projects['projects'] AS $_id => $_data) {
						if($_data['parent_id']==0) {
							if (!isset($_parent_project[$_id])) {
								$_parent_projects[$_id] = array(
									'mr' => array(),
									'latest_release' => null,
									'latest_matching_release' => 0,
									'unmatch_releases' => array(),
								);
							}
						}
						else {
							$_parent_projects[$_data['parent_id']]['mr'][$_data['release_id']] = $_id;
						}						
					}
					
					
					#pull all projects. then sort them into arrays of key=parent_id=>child arrays
					$_all_projects = app_projects_data(null,'','','p.vendor_id,p.project_name,p.release_id');
					$_parent_child = array();
					foreach($_all_projects AS $_id => $_data) {
						if ($_data['parent_id']==0) {
							if (!isset($_parent_child[$_id])) {
								$_parent_child[$_id] = array();
							}
						}
						else {
							$_parent_child[$_data['parent_id']][$_data['release_id']] = $_id;
							
							#sort release
							ksort($_parent_child[$_data['parent_id']]);
						}
					}

					#find out latest release of each project
					foreach($_parent_projects AS $_parent_id => $_data) {
						$_mr_projects = $_parent_child[$_parent_id];
						
						if (!empty($_mr_projects)) {					
							foreach($_mr_projects AS $_mr_release => $_mr_pid) {
								$_parent_projects[$_parent_id]['latest_release'] = $_mr_release;
								if (!in_array($_mr_pid,$_parent_projects[$_parent_id]['mr'])) {
									
									$_parent_projects[$_parent_id]['unmatch_releases'][$_mr_release] = $_mr_pid;
									
									#add project into master project list
									$data_projects['projects'][$_mr_pid] = $_all_projects[$_mr_pid];
								}
								else {
									$_parent_projects[$_parent_id]['latest_matching_release'] = $_mr_release;
								}
							}
						}
					}
					
					#only run this if we are using bits value
					if ($_var_type=='option_multiple') {
						if ($_source=="bands_lte") {
							$_band_category = "LTE";
						}
						elseif($_source=="bands_gsm") {
							$_band_category = "GSM";
						}
						elseif($_source=="bands_hspa" OR $_source=="bands_dual") {
							$_band_category = "HSPA";
						}
						#get the band names selected for search value
						$_where_arr = array();
						foreach($hiddens['last_searched_value'] AS $_bits) {
							$_where_arr[] =  $_bits." & bits = bits";
						}	
						$_where = implode(" OR ",$_where_arr);

						#get all selected bands
						$_sql = "
							SELECT 
									band_id,
									band_name,
									band_support,
									custom_order,
									bits,
									tested
							FROM info_bands
							WHERE (" . $_where . ") 
							AND category = ?
							ORDER BY custom_order ASC";

						$sqlParams = [$_band_category];
						$sqlParamsType = "s";

						$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
						$rows = $result->findAll();

						$_band_selected = array();
						foreach ($rows as $row) {
							$_band_selected[$row['band_id']] = $row['band_support'] . ' ( ' . $row['band_name'] . ' )';
						}
						$hiddens['last_searched_value'] = implode(",",$_band_selected);
						
						#for each project.  we want to get the list of supported values for each latest matching release
						foreach($_parent_projects AS $_parent_id => $_data) {
							#is Launch the only release?
							if (empty($_data['mr'])) {
								$_pid = $_parent_id;
							}
							else {
								$_pid = $_data['mr'][$_data['latest_matching_release']];	
							}
							#find the selected_value of the latest release
							$_selected_value = $data_projects['projects_items_value'][$_pid]['description']['cols']['col_1']['selected_value'];
							
							#get all supported bands for this release
							$_sql = "
								SELECT 
									band_id,
									band_name,
									band_support,
									custom_order,
									bits,
									tested
								FROM info_bands
								WHERE ? & bits = bits 
								AND category = ?
								ORDER BY custom_order ASC";
							
							$sqlParams = [
									$_selected_value,
									$_band_category
							];
							$sqlParamsType = "is";
							
							$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
							$rows = $result->findAll();
							
							$_band_supported = array();
							foreach ($rows as $row) {
								$_band_supported[$row['band_id']] = $row['band_support'] . ' ( ' . $row['band_name'] . ' )';
							}
							
							#implode supported bands in single string value
							$_band_supported = implode("<br/>",$_band_supported);
							
							#store the supported bands as a string back in to replace the selected_value
							$data_projects['projects_items_value'][$_pid]['description']['cols']['col_1']['selected_value'] = $_band_supported;
						}						
					}

					#check if there are any mismatch projects.  If so, pull the latest release values
					foreach($_parent_projects AS $_parent_id => $_data) {
						if ($_data['latest_release'] != $_data['latest_matching_release']) {
							#get the project id for latest release
							$_latest_release_pid = $_data['unmatch_releases'][$_data['latest_release']];
							
							#get project value for the latest release
							$_temp = app_projects_item_data_by_id($_latest_release_pid,$data_selected_item['item_id']);
							if (is_null($_temp)) {
								$_selected_value = '';
							}
							else {
								$_projects_items_value = array_shift(app_projects_item_data_by_id($_latest_release_pid,$data_selected_item['item_id']));
								$_selected_value = $_projects_items_value['description']['cols']['col_1']['selected_value'];
							}
							#check if this is multibrand value.  
							$_json_value = json_decode($_selected_value,true);
							
							if (is_array($_json_value)) { #multibrand
								#loop through each band display name and format values into a string
								$_output_arr = array();
								foreach($_json_value AS $_brand_key => $_value) {
									$_output_arr[] = $data_brands[$_brand_key]['display_name'].':'.$_value;
								}
								$_latest_release_value = implode("<br/>",$_output_arr);
								
								#store in parent_projects array
								$_parent_projects[$_parent_id]['latest_release_value'] = $_latest_release_value;
							}
							else { #single brand
								if ($_var_type=='option_multiple') {
									if ($_selected_value=='') {
										#if no value, we cast bit to 0
										$_selected_value = 0;
									}
									
									#get all supported bands for this release
									$_sql = "
										SELECT 
											band_id,
											band_name,
											band_support,
											custom_order,
											bits,
											tested
										FROM info_bands
										WHERE ? & bits = bits 
										AND category = ?
										ORDER BY custom_order ASC";

									$sqlParams = [
										$_selected_value,
										$_band_category
									];
									$sqlParamsType = "is";

									$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
									$rows = $result->findAll();

									$_band_supported = array();
									foreach ($rows as $row) {
										$_band_supported[$row['band_id']] = $row['band_support'] . ' ( ' . $row['band_name'] . ' )';
									}
									
									#implode supported bands in single string value
									$_band_supported = implode("<br/>",$_band_supported);
									
									$_parent_projects[$_parent_id]['latest_release_value'] = $_band_supported;
								}
								else {
									$_parent_projects[$_parent_id]['latest_release_value']=$_selected_value;
								}
							}
						}
					}
					#save project release data to main array
					$data_projects['parent_child'] = $_parent_projects;
				}
				else {
					$data_projects['no_projects'] = true;
				}
			}
			
			#get all options/selected_values
			#textbox
			if ($_var_type=='textbox' AND $data_selected_item['item_properties']['col_1']['source']=='') {
				//pull all projects items from database and extract all values and store in an array
				$_projects_items_value = app_projects_item_data_by_id(null,$data_selected_item['item_id']);
				
				$_value_list = array();
				foreach($_projects_items_value AS $_project_id => $_item_data) {
					if (isset($_item_data['description']['cols']['col_1']['selected_value'])) {
						$_selected_value = trim($_item_data['description']['cols']['col_1']['selected_value']);
						
						//save into value_list
						if ($_selected_value != '') {
							if (!in_array($_selected_value,$_value_list)) {
								$_value_list[] = $_selected_value;
							}
						}
					}
				}
				//sort value_list
				asort($_value_list);
				$data_selected_item['selected_value_list'] = $_value_list;
			}
			elseif ($_var_type=='textbox' AND $data_selected_item['item_properties']['col_1']['source']=='brands') {
				//pull all projects items from database and extract all values and store in an array
				$_projects_items_value = app_projects_item_data_by_id(null,$data_selected_item['item_id']);
				
				$_value_list = array();
				foreach($_projects_items_value AS $_project_id => $_item_data) {
					if (isset($_item_data['description']['cols']['col_1']['selected_value'])) {
						$_selected_value = json_decode($_item_data['description']['cols']['col_1']['selected_value'],true);

						//save into value_list
						foreach($_selected_value AS $_brand_key => $_value) {
							$_value = trim($_value);
							if ($_value != '') {
								// Initialize the array if it doesn't exist
								if (!isset($_value_list[$_brand_key]) || !is_array($_value_list[$_brand_key])) {
									$_value_list[$_brand_key] = array();
								}
								
								// Now safely check if value exists in array
								if (!in_array($_value, $_value_list[$_brand_key])) {
									$_value_list[$_brand_key][] = $_value;
								}
							}
						}
					}
				}
				//sort value_list
				asort($_value_list);
				$data_selected_item['selected_value_list'] = $_value_list;
			}
			elseif (in_array($_var_type,array('option','option_multiple','option_brands'))) {	#option
				#get source list
				$_source_list = app_get_field_type($data_selected_item['item_properties']['col_1']['source'],'','array');
				$data_selected_item['source_list'] = $_source_list;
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
		template_load( 'search.project_data',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Search for TA and TIP documents for each project
	 * @return bool
	 */
	private function TA_TIP(){
		global $Session,$DB,$DB_old,$hiddens,$pagination,$message,$preferences;
		global $data_projects, $data_projects_vendors, $data_projects_children, $data_ta, $data_tip;

		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'search',
			_Q_VAR_ACTION		=> 'ta_tip'
		);
		$_filter_control = ( (string)http_get_var('filter') === 'true' ) ? true : false;
		/**
		* Get / Set defaults
		* We try to get all the defaults here, filtering etc from the database. 
		* If a filter has been set manually, it will be taken as top priority
		* Set filter_control to TRUE as we want to filter out the data
		*/
		if( (int)$preferences['projects_filters']['vendor'] > 0 && !$_filter_control )
		{
			$_filter_control = true;
			http_set_var( 'filter-vendor', (int)$preferences['projects_filters']['vendor'] );
		}
		if( $preferences['projects_filters']['open'] != '' && !$_filter_control )
		{
			$_filter_control = true;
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
			$_sql_where	= ' (
				p.project_id IN ( ' .implode(",", $_latest_release_ids) . '))';
			
			$placeholders = implode(',', array_fill(0, count($_latest_release_ids), '?'));
			$whereArray['query'] = "(p.project_id IN($placeholders))";
			$whereArray['queryParams'] = $_latest_release_ids;
			$whereArray['queryParamsType'] =  str_repeat('i', count($_latest_release_ids));
		}
		#Filter by parent projects only
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'parent_id=0';
		$whereArray['query'] .= ($whereArray['query']? ' AND ' : '') . "parent_id=?";
		$whereArray['queryParams'][] = 0;
		$whereArray['queryParamsType'] .= "i";
		#Filter tiers based on group access		
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . $DB_old->sql_in_set( 'p.tier_id' , explode( ',', $preferences['group_preferences']['projects']['tier_access'] ), false, true );
		
		$whereInArray = $DB_old->sql_in_set_secure( 'p.tier_id' , explode( ',', $preferences['group_preferences']['projects']['tier_access'] ), false, true );
		
		$whereArray['query'] .= ($whereArray['query']? ' AND ' : '') . $whereInArray['query'];
		$whereArray['queryParams'] = array_merge($whereArray['queryParams'], $whereInArray['queryParams']);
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
	
		$data_projects = ( (int)$_total_projects > 0 ) ? app_projects_data( null,$whereArray,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) : null;	
		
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
			'filter-open' => (string)http_get_var('filter-open'),
			'do' => 'ta_tip'
		);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$pagination = html_pagination( 
			(int)$_sql_offset,
			(int)$_sql_limit,
			(int)$_total_projects,
			(string)http_get_link( 'search', $_http_query )
		);		
		/**
		*	Get all projects for per vendors (to filter out)
		*/
		$_fields = 'DISTINCT( v.vendor_name ), v.vendor_id';
		$_sql_sort = 'v.vendor_name';
		$_sql_limit = 0;
		$_sql_offset = 0;
		$data_projects_vendors = app_projects_data( null,$whereFilterArray,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset, false, $_fields, 'vendor_id' );
		/**
		* Get all mrs or children projects
		*/
		$_fields = 'p.project_id, p.project_name, p.model_name, p.model_number, p.parent_id, p.date_added, p.release_type, t.tier_name, v.vendor_name, r.release_name,p.percentage_completion,p.locked,p.status';
		$_sql_sort = 'r.custom_order ASC';
		$_sql_where = $_sql_group = $_sql_limit = $_sql_offset = '';
		
		$_sql_where = $DB_old->sql_in_set( 'p.parent_id' , array_keys( $data_projects ), false, true );
		$whereArray = $DB_old->sql_in_set_secure( 'p.parent_id' , array_keys( $data_projects ), false, true );
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);				
		$data_projects_children = app_projects_data( null,$whereArray,$_sql_group ,$_sql_sort, $_sql_limit, $_sql_offset, 0, $_fields );		

		foreach( $data_projects_children as $_id => $_data )
		{
			if ( $_data['status']!='CLOSED' AND $_data['status']!='CANCELLED') {
				$data_projects[$_data['parent_id']]['child_open'] = true;
			}
			$_data_projects_children[ $_data['parent_id'] ][] = $_data;
		}
		$data_projects_children = $_data_projects_children;
		
		#get all TA letter items #1173
		$data_ta = app_projects_item_data_by_id(null,1173);
		#construct the actual saved project name with the stucture of pid-item_id-filename
		foreach($data_ta AS $_project_id => $_data) {
			//build the filename if data exist
			if (isset($_data['description']['cols']['col_1']['selected_value']) AND $_data['description']['cols']['col_1']['selected_value']!='') {
				//extract item(s) into array
				$_item_arr = explode("{::}",$_data['description']['cols']['col_1']['selected_value']);
				foreach($_item_arr AS $_filename) {
					$data_ta[$_project_id]['filename_arr'][] = $_project_id.'-1173-'.$_filename;
				}
			}
			else {
				//discard the record if filename not found.
				unset($data_ta[$_project_id]);
			}
		}
		
		#get all TIP Document items #1174
		$data_tip = app_projects_item_data_by_id(null,1174);
		#construct the actual saved project name with the stucture of pid-item_id-filename
		foreach($data_tip AS $_project_id => $_data) {
			//build the filename if data exist
			if (isset($_data['description']['cols']['col_1']['selected_value']) AND $_data['description']['cols']['col_1']['selected_value']!='') {
				//extract item(s) into array
				$_item_arr = explode("{::}",$_data['description']['cols']['col_1']['selected_value']);
				foreach($_item_arr AS $_filename) {
					$data_tip[$_project_id]['filename_arr'][] = $_project_id.'-1174-'.$_filename;
				}
			}
			else {
				//discard the record if filename not found.
				unset($data_tip[$_project_id]);
			}
		}
		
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
		template_load( 'search.ta_tip',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Search for project releases with Logs available
	 * @return bool
	 */
	private function Logs(){
		global $Session,$DB,$DB_old,$hiddens,$pagination,$message,$preferences;
		global $data_projects, $data_projects_vendors, $data_projects_children, $data_logs;
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'search',
			_Q_VAR_ACTION		=> 'logs'
		);
		$_filter_control = ( (string)http_get_var('filter') === 'true' ) ? true : false;
		/**
		* Get / Set defaults
		* We try to get all the defaults here, filtering etc from the database. 
		* If a filter has been set manually, it will be taken as top priority
		* Set filter_control to TRUE as we want to filter out the data
		*/
		if( (int)$preferences['projects_filters']['vendor'] > 0 && !$_filter_control )
		{
			$_filter_control = true;
			http_set_var( 'filter-vendor', (int)$preferences['projects_filters']['vendor'] );
		}
		if( $preferences['projects_filters']['open'] != '' && !$_filter_control )
		{
			$_filter_control = true;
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
			$_sql_where	= ' (
				p.project_id IN ( ' .implode(",", $_latest_release_ids) . '))';

			$placeholders = implode(',', array_fill(0, count($_latest_release_ids), '?'));
			$whereArray['query'] = "(p.project_id IN($placeholders))";
			$whereArray['queryParams'] = $_latest_release_ids;
			$whereArray['queryParamsType'] =  str_repeat('i', count($_latest_release_ids));
		}
		#Filter by parent projects only
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'parent_id=0';
		$whereArray['query'] .= ($whereArray['query']? ' AND ' : '') . "parent_id=?";
		$whereArray['queryParams'][] = 0;
		$whereArray['queryParamsType'] .= "i";	
		#Filter tiers based on group access		
		$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . $DB_old->sql_in_set( 'p.tier_id' , explode( ',', $preferences['group_preferences']['projects']['tier_access'] ), false, true );

		$whereInArray = $DB_old->sql_in_set_secure( 'p.tier_id' , explode( ',', $preferences['group_preferences']['projects']['tier_access'] ), false, true );
		
		$whereArray['query'] .= ($whereArray['query']? ' AND ' : '') . $whereInArray['query'];
		$whereArray['queryParams'] = array_merge($whereArray['queryParams'], $whereInArray['queryParams']);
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
			'filter-open' => (string)http_get_var('filter-open'),
			'do' => 'logs'
		);
		
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$pagination = html_pagination( 
			(int)$_sql_offset,
			(int)$_sql_limit,
			(int)$_total_projects,
			(string)http_get_link( 'search', $_http_query )
		);		
		/**
		*	Get all projects for per vendors (to filter out)
		*/
		$_fields = 'DISTINCT( v.vendor_name ), v.vendor_id';
		$_sql_sort = 'v.vendor_name';
		$_sql_limit = 0;
		$_sql_offset = 0;
		$data_projects_vendors = app_projects_data( null,$whereFilterArray,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset, false, $_fields, 'vendor_id' );
		/**
		* Get all mrs or children projects
		*/
		$_fields = 'p.project_id, p.project_name, p.model_name, p.model_number, p.parent_id, p.date_added, p.release_type, t.tier_name, v.vendor_name, r.release_name,p.percentage_completion,p.locked,p.status';
		$_sql_sort = 'r.custom_order ASC';
		$_sql_where = $_sql_group = $_sql_limit = $_sql_offset = '';
		$_sql_where = $DB_old->sql_in_set( 'p.parent_id' , array_keys( $data_projects ), false, true );
		$whereArray = $DB_old->sql_in_set_secure( 'p.parent_id' , array_keys( $data_projects ), false, true );

		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);				
		$data_projects_children = app_projects_data( null,$whereArray,$_sql_group ,$_sql_sort, $_sql_limit, $_sql_offset, 0, $_fields );		
		foreach( $data_projects_children as $_id => $_data )
		{
			if ( $_data['status']!='CLOSED' AND $_data['status']!='CANCELLED') {
				$data_projects[$_data['parent_id']]['child_open'] = true;
			}
			$_data_projects_children[ $_data['parent_id'] ][] = $_data;
		}
		$data_projects_children = $_data_projects_children;
				
		#get all Anritsu B4 log items #1198
		$data_logs[1198] = app_projects_item_data_by_id(null,1198);
		#construct the actual saved project name with the stucture of pid-item_id-filename
		foreach($data_logs[1198] AS $_project_id => $_data) {
			//build the filename if data exist
			if (isset($_data['description']['cols']['col_1']['selected_value']) AND $_data['description']['cols']['col_1']['selected_value']!='') {
				//extract item(s) into array
				$_item_arr = explode("{::}",$_data['description']['cols']['col_1']['selected_value']);
				foreach($_item_arr AS $_filename) {
					$data_logs[1198][$_project_id]['filename_arr'][] = $_project_id.'-1198-'.$_filename;
				}
			}
			else {
				//discard the record if filename not found.
				unset($data_logs[1198][$_project_id]);
			}
		}
		
		#get all Anritsu B8 log items #1202
		$data_logs[1202] = app_projects_item_data_by_id(null,1202);
		#construct the actual saved project name with the stucture of pid-item_id-filename
		foreach($data_logs[1202] AS $_project_id => $_data) {
			//build the filename if data exist
			if (isset($_data['description']['cols']['col_1']['selected_value']) AND $_data['description']['cols']['col_1']['selected_value']!='') {
				//extract item(s) into array
				$_item_arr = explode("{::}",$_data['description']['cols']['col_1']['selected_value']);
				foreach($_item_arr AS $_filename) {
					$data_logs[1202][$_project_id]['filename_arr'][] = $_project_id.'-1202-'.$_filename;
				}
			}
			else {
				//discard the record if filename not found.
				unset($data_logs[1202][$_project_id]);
			}
		}
		
		#get all Anritsu B19 log items #11203
		$data_logs[1203] = app_projects_item_data_by_id(null,1203);
		#construct the actual saved project name with the stucture of pid-item_id-filename
		foreach($data_logs[1203] AS $_project_id => $_data) {
			//build the filename if data exist
			if (isset($_data['description']['cols']['col_1']['selected_value']) AND $_data['description']['cols']['col_1']['selected_value']!='') {
				//extract item(s) into array
				$_item_arr = explode("{::}",$_data['description']['cols']['col_1']['selected_value']);
				foreach($_item_arr AS $_filename) {
					$data_logs[1203][$_project_id]['filename_arr'][] = $_project_id.'-1203-'.$_filename;
				}
			}
			else {
				//discard the record if filename not found.
				unset($data_logs[1203][$_project_id]);
			}
		}
		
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
		template_load( 'search.logs',false,$this );
		system_garbage_collection();
		return true;		
	}
}
?>