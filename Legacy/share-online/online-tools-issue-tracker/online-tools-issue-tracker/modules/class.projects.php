<?php
/**
* $Id: class.projects.php 222 2013-09-23 21:16:32Z x119808 $
* Class for projects
*
* This file contains methods for project creation and handling
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		IssuesTracker
* @subpackage	Modules
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Class definition
* @package IssuesTracker
* @subpackage Modules
*/
class Projects extends Data{
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $vars;
		
		// Set class vars
		$this->module = $vars['module']; 
		$this->action = $vars['action'];
		// Load user preferences
		$preferences = app_get_users_preferences($_SESSION['userId']);
		// Load dictionaries to use
		$this->lang = file_load_dictionary(array('system','projects'),$preferences['language']);
		
		// Check permission
		app_check_permission( $_SESSION['groupId'],$this->module,$this->action );
		
		// Get the action to execute
		switch( $this->action ){		
			case('main'):
				self::ShowMain();
			break;
			case('add'):
			case('edit'):
				self::ShowForm();
			break;			
			case('save'):
			case('modify'):
				self::Save();
			break;		
			case('delete'):
				self::Delete();
			break;			
			case('edittip'):
				self::ShowFormTip();
			break;			
			case('savetip'):
				self::SaveTip();
			break;			
			default:
				trigger_error("There is no action defined, please contact the System Administrator", E_USER_ERROR);
			break;
		}
	}
	/**
	 * Searches a group in the database and retrieve the information. 
	 * The information can be returned as json format for AJAX calls or for local handling
	 * 
	 * @return void
	 * @param int group ID
	 * @param bool True if we are retrieving data locally and not for AJAX request
	 * @param array Fields to retrieve if none we select all
	 */
	function GetProject( $projectId,$local=false,$getFields=array() ){
		global $DB,$vars;
		
		$projectId = empty($projectId)?0:$projectId;		
		if( !$projectId ){
			if (!$local){
				echo 0;
				system_garbage_collection();
				exit();
			}else{
				return false;
			}
		}

		$fields = '*';
		if (count($getFields) > 0) {
			$fields = implode(',', $getFields);
		}
		
		$dataQueryArray = [
			'query' => "SELECT {$fields} FROM " . TBL_PREFIX . "projects WHERE project_id=?",
			'queryParams' => [(int)$projectId],
			'queryParamsType' => "i"
		];
		
		parent::GetData_secure( $dataQueryArray );
		
		// Convert to assoc. array
		$this->data = $this->data[0];
		
		// Return with data loaded in class
		if( $local ) return true;
		
		// Return data in JSON format so Mootools can handle it
		echo json_encode( $this->data );
		
		//
		system_garbage_collection();		
		exit();
	}
	/**
	 * Shows the main page or group list
	 * @returns bool
	 */
	private function ShowMain(){
		global $DB_SECURE,$Session,$vars;
		
		#generate new CSRF token
		create_csrf_token();
		
		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);

			$validationRules = [
				[
					'id' => 'searchtext',
					'fieldName' => 'Search Field',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed"
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => $validator->getErrorHtml()));
				html_send_header('index.php?module=projects&action=main&filterId=0');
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

		// 
		$HTMLList = '';

		// Set search condition (if exists)
		$searchFieldArray = [
			'query' => "",
			'queryParams' => [],
			'queryParamsType' => ""
		];
		// Set search condition (if exists)
		if ($vars['searchtext'] != '') {
			$searchtext_arr = explode(' ',$vars['searchtext']);
			$searchField = '';
			foreach($searchtext_arr AS $_text) {
				//match 1 of OEM name word
				$searchField .= '(o.name LIKE "'.$_text.' %" OR o.name LIKE "% '.$_text.'" OR o.name LIKE "% '.$_text.' %" OR o.name="'.$_text.'" OR ';
				//match 1 of launch model name
				$searchField .= 'p.model LIKE "'.$_text.' %" OR p.model LIKE "% '.$_text.'" OR p.model LIKE "% '.$_text.' %" OR p.model="'.$_text.'" OR ';
				//match 1 of launch model number
				$searchField .= 'p.model_number LIKE "'.$_text.' %" OR p.model_number LIKE "% '.$_text.'" OR p.model_number LIKE "% '.$_text.' %" OR p.model_number="'.$_text.'" OR ';
				//match 1 of project name word
				$searchField .= 'p.name LIKE "'.$_text.' %" OR p.name LIKE "% '.$_text.'" OR p.name LIKE "% '.$_text.' %" OR p.name="'.$_text.'") AND ';

				$searchFieldArray['query'] .= "
					(o.name LIKE ? OR o.name LIKE ? OR o.name LIKE ? OR o.name=? OR p.model LIKE ? OR p.model LIKE ? OR p.model LIKE ? OR p.model=? OR p.model_number LIKE ? OR p.model_number LIKE ? OR p.model_number LIKE ? OR p.model_number=? OR p.name LIKE ? OR p.name LIKE ? OR p.name LIKE ? OR p.name=?) AND ";
				$params = [
					"{$_text} %",
					"% {$_text}",
					"% {$_text} %",
					$_text,
					"{$_text} %",
					"% {$_text}",
					"% {$_text} %",
					$_text,
					"{$_text} %",
					"% {$_text}",
					"% {$_text} %",
					$_text,
					"{$_text} %",
					"% {$_text}",
					"% {$_text} %",
					$_text,
				];
				$searchFieldArray['queryParams'] = array_merge($searchFieldArray['queryParams'], $params);
				$searchFieldArray['queryParamsType'] .= "ssssssssssssssss";
			} 
			$searchField = substr($searchField,0,-5);
			$searchFieldArray['query'] = substr($searchFieldArray['query'],0,-5);
		}
		
		// Query condition
		$whereArray = $searchFieldArray;
		
		$join = ' LEFT JOIN '.TBL_PREFIX.'oems as o ON o.oem_id=p.oem_id';

		$this->GetCountSecure( TBL_PREFIX.'projects as p'.$join,'project_id',$whereArray );
		
		// Get total count

		// Get pagination
		$page = http_extract_current_page(__FILE__);
		$url = http_site_url().'/'.$page['page_name'].'?'.http_get_query_string().'&action=main&';
		if ($vars['searchtext'] != '') {
			$url .= 'searchtext='.$vars['searchtext']."&";
		}
		$this->pagination = html_pagination( $vars['page'],$this->rowsPerPage,$this->dataCount,$url );

		// Get total issues for displaying
		$sql_query = "
			SELECT project_id, COUNT(issue_id) AS total_issues
			FROM " . TBL_PREFIX . "issues
			GROUP BY project_id";

		$result = $DB_SECURE->query($sql_query);
		$rows = $result->findAll();

		$totalIssues = [];
		foreach ($rows as $row) {
			$totalIssues[(int)$row['project_id']] = (int)$row['total_issues'];
		}
		// Set query
		$dataQueryArray = [
			'query' => "SELECT 
										p.project_id,p.name as project_name,
										p.model,p.model_number,
										CONCAT(u.firstname,' ',u.lastname) as full_name,
										d.device_type_id,
										d.device_name,
										o.oem_id,
										o.name as oem_name
									FROM ".TBL_PREFIX."projects as p
									LEFT JOIN users as u USING (user_id)
									JOIN device_types as d USING (device_type_id)
									JOIN oems as o USING (oem_id)",
			'queryParams' => [],
			'queryParamsType' => ""
		];

		if(!empty($whereArray) && !empty($whereArray['query'])) {
			$dataQueryArray['query'] .= " WHERE " . $whereArray['query'];
			$dataQueryArray['queryParams'] = $whereArray['queryParams'];
			$dataQueryArray['queryParamsType'] = $whereArray['queryParamsType'];
		}

		$dataQueryArray['query'] .= " ORDER BY oem_name,p.name
			LIMIT ".$this->pagination['from'].",".$this->pagination['to'];

		parent::GetData_secure( $dataQueryArray );
 
		if( sizeof($this->data) ){
			$x = 1;
			$htmlListFile = file_load_html( 'projects_list' );
			
			foreach( $this->data as $key=>$field ){
				//
				$htmlInfo = array(
					'project.id' 	=> $field['project_id'],
					'project.name' 	=> $field['project_name'],
					'project.prime' => $field['full_name'],
					'project.oem' 	=> $field['oem_name'],
					'project.device'=> $field['device_name'],
					'project.model' => $field['model'],
					'project.model_number' => $field['model_number'],
					'project.issues'=> empty($totalIssues[$field['project_id']])?0:$totalIssues[$field['project_id']],
					'system.class' 	=> ( ($x++ % 2)?'bg-white':'bg-blue' ),
					'token' 		=> $_SESSION['csrf_token'],
				);
				$HTMLList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );				
			}			
		}else{
			$HTMLList = parent::SetNoRecordsFound('table',6);
		}
		//
		$this->data = array();
	
		// Information to replace in template
		$htmlInfo = array(
			'project.list' => $HTMLList,
			'project.searchtext' => $vars['searchtext'],
		);
	
		// Parse the file
		$this->HTML  = html_format( file_load_html( 'projects' ),$this->lang,$htmlInfo );		
		
		$Session->title = $this->lang['projects_main_view'];
		
		unset($htmlInfo);
		
		return true;
	}
	/**
	 * Shows the form for project creation and modification
	 * @returns bool
	 */
	private function ShowForm(){
		global $DB_SECURE,$Session,$vars;
		
		#generate new CSRF token
		create_csrf_token();

		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);

			$validationRules = [
				[
					'id' => 'projectId',
					'fieldName' => "Project ID",
					'rules' => ['numeric'],
					'errorMessage' => 'Project ID invalid.'
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => $validator->getErrorHtml()));
				html_send_header('index.php?module=projects&action=main&filterId=0');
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
		
		$projectInfo = array();
		$action = ($vars['action']=='add'||$vars['action']=='save')?'save':'modify';

		// We have some id to get the data from the database?
		if( $vars['projectId'] ){
			self::GetProject($vars['projectId'],true);
			$projectInfo = $this->data;
			
			// Search projects groups
			$dataQueryArray = [
				'query' => "SELECT user_id
										FROM ".TBL_PREFIX."projects_users
										WHERE project_id=?",
				'queryParams' => [(int)$projectInfo['project_id']],
				'queryParamsType' => "i"
			];
			
			parent::GetData_secure( $dataQueryArray );

			if( sizeof($this->data) ){
				$myUsers = array();
				foreach( $this->data as $key=>$field ){
					$myUsers[] = $field['user_id'];
				}	
			}
			$this->data = array();
			
			// Search projects phases
			$dataQueryArray = [
				'query' => "SELECT 
											phase_id,brand_id,
											found_sw_version,
											still_sw_version,
											fixed_sw_version,
											found_hw_version,
											still_hw_version,
											fixed_hw_version
										FROM ".TBL_PREFIX."projects_software_versions
										WHERE project_id=?",
				'queryParams' => [(int)$projectInfo['project_id']],
				'queryParamsType' => "i"
			];
			
			parent::GetData_secure( $dataQueryArray );

			if( sizeof($this->data) ){
				$mySoftware = array();
				foreach( $this->data as $key=>$field ){
					$mySoftware['found_sw'][$field['phase_id']][$field['brand_id']] = $field['found_sw_version'];
					$mySoftware['still_sw'][$field['phase_id']][$field['brand_id']] = $field['still_sw_version'];
					$mySoftware['fixed_sw'][$field['phase_id']][$field['brand_id']] = $field['fixed_sw_version'];
					$mySoftware['found_hw'][$field['phase_id']][$field['brand_id']] = $field['found_hw_version'];
				}	
			}
			$this->data = array();
		}else{
			// Add the user whos creating the project
			$myUsers[] = $_SESSION['userId'];
		}
		
		// Here we check passed vars or variables to pre-set field values
		parent::SetVars(
			array(
				'projectname'	=> (string)$projectInfo['name'],
				'device' 		=> (string)$projectInfo['device_type_id'],
				'mb_brands'		=> (string)$projectInfo['mb_brands'],
				'prime' 		=> (string)$projectInfo['user_id'],			
				'oem' 			=> (string)$projectInfo['oem_id'],
				'model' 			=> (string)$projectInfo['model'],
				'model_number'=> (string)$projectInfo['model_number'],
				'trp'			=> (string)$projectInfo['trp_project_id'],
			)
		);		
		// We are returning and have some selected groups?
		if( count((array)$vars['users'])>0 ){
			$myUsers = array();
			foreach( $vars['users'] as $key=>$field ){
				$myUsers[] = (int)$field;
			}
		}		
		// Search availabe users
		$dataQueryArray = [
			'query' => "SELECT 
										user_id,
										CONCAT(firstname,' ',lastname) user_name,
										g.name AS group_name,
										g.group_id,
										g.select_all,
										g.multiple_select
									FROM ".TBL_PREFIX."users			
									JOIN ".TBL_PREFIX."groups AS g USING (group_id)
									WHERE enabled=?
									ORDER BY g.name,firstname,lastname	",
			'queryParams' => [1],
			'queryParamsType' => "i"
		];
		
		parent::GetData_secure( $dataQueryArray );

		if( sizeof($this->data) ){
			$x = 1;
			$HTMLUsersList = '';
			$htmlListFile = file_load_html( 'projects_users_list' );
			
			foreach( $this->data as $key=>$field ){
				if( $lastGroup != $field['group_name'] ){
					//TODO: HTML FILE OR FUNCTION
					if( $x>1 )
						$HTMLUsersList .= '</tr>';
					
					if( (int)$field['select_all'] ){
						$HTMLUsersList .= '
						<tr>
							<td colspan="2" class="highlight"><img align="absbottom" src="templates/original/images/uncheck.jpg" name="img_'.$x.'" id="groups-check-'.$field['group_id'].'" class="GroupName" rel="'.$field['group_id'].'" /> <span class="pointer GroupName" rel="'.$field['group_id'].'"><b>'.$this->lang['system_group_name'].'</b> :: '.$field['group_name'].'</span></td>
						</tr>';
					}else{
						$HTMLUsersList .= '
						<tr>
							<td colspan="2" class="highlight"><span class="" rel="'.$field['group_id'].'"><b>'.$this->lang['system_group_name'].'</b> :: '.$field['group_name'].'</span></td>
						</tr>';					
					}
					$lastGroup = $field['group_name'];
				}			
				//
				$htmlInfo = array(
					'user.id' 			=> $field['user_id'],
					'user.name' 		=> $field['user_name'],
					'user.group' 		=> $field['group_id'],
					'user.checked'	=> ( ( in_array( $field['user_id'],(array)$myUsers ) )?'checked':'' ),				
					'system.class' 	=> ( ($x++ % 2)?'bg-white':'bg-blue' ),
					'system.class.check' 	=> (int)$field['select_all']?'check-me ':'check-me-unique ',
				);
				$HTMLUsersList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );	
			}			
		}		
		
		//get available brands
		$brands = array();
		if ($projectInfo['mb_brands']!='') 
			$selected_brands = str_replace(";",",",$projectInfo['mb_brands']);
		else
			$selected_brands = "0";
		// Just make un query with all the tables and create combos dinamically		
		$placeholders = implode(',', array_fill(0, count(explode(',', $selected_brands)), '?'));

		$sql_query = "
				SELECT brand_id AS id, brand_name AS name, 'brands' AS combo
				FROM " . TBL_PREFIX . "info_brands
				WHERE enabled = 1 OR brand_id IN ($placeholders)
				ORDER BY combo, name";

		$sqlParams = explode(',', $selected_brands);
		$sqlParamsType = str_repeat('i', count($sqlParams));

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		foreach ($rows as $row) {
			${$row['combo']}[$row['id']] = $row['name']; 
		}
		
		ksort($brands);
		$this->data = array();		
		// Search availabe phases
		$sql = "
			SELECT p.phase_id,p.name
				,c.phase_category_id,c.category_name
			FROM ".TBL_PREFIX."phases as p JOIN phases_categories as c ON (c.phase_category_id=p.phase_category_id)
			ORDER BY p.phase_category_id,phase_order
		";		
		parent::GetData( $sql );
		if( sizeof($this->data) ){
			$x = 1;
			$HTMLPhasesList = '';
			$htmlListFile = file_load_html( 'projects_phases_list' );
			$htmlHeaderFile = file_load_html( 'projects_phases_list_header' );
			
			foreach( $this->data as $key=>$field ){
				// Categorize phase
				if( $last != $field['phase_category_id'] ){
					$htmlInfo = array(
						'category.id' 	=> $field['phase_category_id'],
						'category.name' => $field['category_name']
					);
					$HTMLPhasesList .= html_format( $htmlHeaderFile,$this->lang,$htmlInfo,true );	
					$last = $field['phase_category_id'] ;
				}
				//get dynamic version boxes for all available brands
				$phase_found_software_mb = get_version_input_box('found_software','found_sw',$brands,$field['phase_id'],$mySoftware);
				$phase_found_hardware_mb = get_version_input_box('found_hardware','found_hw',$brands,$field['phase_id'],$mySoftware);

				$htmlInfo = array(
					'phase.id' 			=> $field['phase_id'],
					'phase.name' 		=> $field['name'],			
					'system.class' 	=> ( ($x++ % 2)?'bg-white':'bg-blue' ),
					'phase.found_software_mb' 	=>  $phase_found_software_mb,
					'phase.found_hardware_mb' 	=>  $phase_found_hardware_mb
				);
				$HTMLPhasesList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );	
				$x++;
			}
			$HTMLPhaseList .= '</ul>';
		}		
		$this->data = array();
		
		// Init combos
		$devices = array(0=>$this->lang['projects_select_devices']);
		$oems 	= array(0=>$this->lang['projects_select_oems']);
		$primes = array(0=>$this->lang['projects_select_primes']);

		// Just make un query with all the tables and create combos dinamically		
		$sql_query = "
			(SELECT 
				device_type_id AS id,
				device_name AS name,
				'devices' as combo
			FROM " . TBL_PREFIX . "device_types)
			UNION ALL 
			(SELECT 
				u.user_id AS id,
				CONCAT(u.firstname,' ',u.lastname) AS name,
				'primes' AS combo
			FROM " . TBL_PREFIX . "users AS u
			JOIN " . TBL_PREFIX . "groups AS g USING(group_id)
			WHERE g.prime_list = ? AND u.enabled = ?)
			ORDER BY combo, name";

		$sqlParams = [1, 1];  // For prime_list=1 and enabled=1
		$sqlParamsType = "ii";

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		foreach ($rows as $row) {
			${$row['combo']}[$row['id']] = $row['name']; 
		}

		// Set some hidden inputs
		$hiddens = html_input_hiddens(
			array(
				'action' => $action,
				'projectId' => $vars['projectId'],
				'token'		=> $_SESSION['csrf_token'], 
			)
		);

		//Sort select fields
		// Just make un query with all the tables and create combos dinamically		
		$sql_query = "
			SELECT 
				oem_id AS id,
				name AS name,
				user_id,
				'oems' as combo
			FROM " . TBL_PREFIX . "oems
			ORDER BY name";

		$result = $DB_SECURE->query($sql_query);
		$rows = $result->findAll();

		foreach ($rows as $row) {
			${$row['combo']}[] = array($row['id'],$row['name'],(int)$row['user_id']); 
		}

		// Information to replace in template
		$htmlInfo = array(
			'projects.name'		=> $this->default['projectname'],
			'projects.model'	=> $this->default['model'],
			'projects.model_number'	=> $this->default['model_number'],
			'projects.users'	=> $HTMLUsersList,
			'projects.phases'	=> $HTMLPhasesList,
		
			'projects.box.devices'=> html_select_options( $devices,$this->default['device'] ),
			'projects.box.trp'=> html_select_options_trp_projects( config_load('trp_projects_url'),$this->default['trp'],$this->lang['projects_select_oems'] ),
			'projects.checkbox.brands' => html_checkbox_options($brands,$this->default['mb_brands'],"brand[]"),
			'projects.box.oems'		=> html_select_options( $oems,$this->default['oem'],$this->lang['projects_select_oems'] ),
			'projects.box.primes'	=> html_select_options( $primes,$this->default['prime'] ),
				
			// Modify screen
			'projects.project_title'	=> $this->data['project_name'],
			
			// Common
			'projects.input.hiddens'	=> $hiddens,
			'projects.page.title'		=> ( ( $vars['action']=='edit'||$vars['action']=='modify' )?sprintf($this->lang['projects_title_modify'],$projectInfo['name']):$this->lang['projects_title_add']),			
		);
		
		// Set the window title
		$Session->title = ( $vars['action']=='edit'||$vars['action']=='modify' )?sprintf($this->lang['projects_title_modify'],$projectInfo['name']):$this->lang['projects_title_add'];
		
		// parse the file
		$template = ($vars['action']=='edit'||$vars['action']=='modify')?'projects_form_add':'projects_form_add';
		$this->HTML  =& html_format( file_load_html( $template ),$this->lang,$htmlInfo );
		return true;
	}
	/**
	 * Save users data
	 * 
	 * @return bool True when finished
	 */
	private function Save(){
		global $DB_SECURE,$Session,$vars;

		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {	

			$Session->AssignVars( array('lastMessage'=>'Page token expired.  Please try again.') );
			html_send_header( 'index.php?module=projects&action=main&page='.$vars['page'] );		
			return true;
		}

		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);

			$validateNumericArray = function($array) {
				foreach ($array as $value) {
					if (!is_numeric($value)) {
						return false;
					}
				}
				return true;
			};

			$validateFoundSoftware = function($array) {
				$pattern = "/<script.*?>|<\/script>/i"; // Regex to prevent <script> tags

				foreach ($array as $subArray) {
					// Ensure the element is an array
					if (!is_array($subArray)) {
						return false;
					}

					// Check if at least one value in the sub-array matches the regex
					$errorFound = false;
					foreach ($subArray as $value) {
						if (!empty($value) && preg_match($pattern, $value)) {
							echo $value;
							$errorFound = true;
							break;
						}
					}

					// If no valid value found in a sub-array, return false
					if ($errorFound) {
						return false;
					}
				}
				return true; // All sub-arrays contain at least one valid value
			};
		

			$validationRules = [
				[
					'id' => 'projectname',
					'fieldName' => 'Project Name',
					'rules' => ["/^[a-zA-Z0-9()\s\-\&]+$/"],
					'errorMessage' => 'Invalid Project Name.'
				],
				[
					'id' => 'device',
					'fieldName' => 'Device Type',
					'rules' => ["numeric"],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'prime',
					'fieldName' => 'Project Prime',
					'rules' => ["numeric"],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'oem',
					'fieldName' => 'OEM/Vendor',
					'rules' => ["numeric"],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'model',
					'fieldName' => 'Launch Model Name',
					'rules' => ["/^[a-zA-Z0-9()\s\-\&]+$/"],
					'errorMessage' => 'Invalid Model Name.'
				],
				[
					'id' => 'model_number',
					'fieldName' => 'Launch Model Number',
					'rules' => ["/^[a-zA-Z0-9()\s\-\&]+$/"],
					'errorMessage' => 'Invalid Model Number.'
				],
				[
					'id' => 'trp',
					'fieldName' => 'TRP Tool Project Name',
					'rules' => ["numeric"],
					'errorMessage' => 'Invalid selection. Please select an option from the dropdown menu.'
				],
				[
					'id' => 'users',
					'fieldName' => 'Users',
					'rules' => [$validateNumericArray],
					'errorMessage' => 'Invalid selection. Please choose from the options available.'
				],
				[
					'id' => 'found_software',
					'fieldName' => 'Software Version',
					'rules' => [$validateFoundSoftware],
					'errorMessage' => 'Invalid Software version.'
				],
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => $validator->getErrorHtml()));
				html_send_header('index.php?module=projects&action=main&filterId=0');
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

		$validationKey = $this->validationKey = $vars['formValKey'];
		$where = '';
		$whereArray = [
			"query" => "",
			"queryParams" => [],
			"queryParamsType" => ""
		];
		$finalMessage = '';

		// validate HTTP post data, if we get an error show previous page
		if ( !parent::Validate( array(
			array('projectname'	,'s','projects_error_name'),	
			//array('users'			,'a','projects_error_users'),
			array('device'			,'n','projects_error_device'),
			array('prime'				,'n','projects_error_prime'),
			array('oem'					,'n','projects_error_oem'),
			//array('model'				,'s','projects_error_model'),
			//array('model_number','s','projects_error_model_number'),
		) ) ){
			self::ShowForm();
			return false;
		}
		// Check if project exists
		if( !self::CheckIfExists( $vars['action'] ) ){
			self::ShowForm();
			return false;			
		}
		// Check if the form was submitted only when saving
		if ( (!$validationKey) || ( $vars['action']=='save' && !Session::CheckSubmit( $validationKey ) ) ){
			html_send_header( 'index.php?module=projects&action=main' );
			exit();
		}else{// Safe to commit the transaction
			// Just allow one user per group
			$sql_query = "
				SELECT g.group_id, g.name, u.user_id
				FROM " . TBL_PREFIX . "groups AS g 
				JOIN " . TBL_PREFIX . "users AS u USING (group_id)
				WHERE multiple_select = ?";

			$sqlParams = [0];
			$sqlParamsType = "i";

			$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			$rows = $result->findAll();

			foreach ($rows as $row) {
				$multiple[$row['group_id']][] = $row['user_id'];
				$multipleGroup[$row['group_id']] = $row['name'];
			}

			$x=0;			
			foreach( $multiple as $_group_id => $_users ){
				foreach( $_users as $_user_id ){
					if( in_array( $_user_id,$vars['users'] ) ){
						$x++;
					}
				}
				if( $x>1 ){
					$this->message = sprintf( $this->lang['projects_error_multiple_users'],$multipleGroup[$_group_id] );
					self::ShowForm();
					return false;		
				}
				$x = 0;
			}
			// Set global vars
			
			// If we want to modify, we set the vars
			if( $vars['action']=='modify' ){
				$this->DBAction = 'modify';
				
				$where = 'project_id='.$vars['projectId'];
				$whereArray["query"] .= "project_id=?";
				$whereArray["queryParams"][] = (int)$vars['projectId'];
				$whereArray["queryParamsType"] .= "i";
				
				// Get project information
				self::GetProject($vars['userId'],true);
				$projectInfo = $this->data; 
				$finalMessage = sprintf( $this->lang['projects_message_modified'],$vars['projectname'] );

				unset($projectInfo);			
			}else{
				$this->DBAction = 'save';				
				$finalMessage = sprintf( $this->lang['projects_message_saved'],$vars['projectname'] );
			}
			// Just make un query with all the tables and create combos dinamically		
			$sql_query = "
				(SELECT 
					device_type_id AS id,
					device_name AS name,
					'devices' as combo
				FROM " . TBL_PREFIX . "device_types)
				UNION ALL 
				(SELECT 
					brand_id AS id,
					brand_name AS name,
					'brands' AS combo
				FROM " . TBL_PREFIX . "info_brands)
				ORDER BY combo, name";

			$result = $DB_SECURE->query($sql_query);
			$rows = $result->findAll();

			foreach ($rows as $row) {
				${$row['combo']}[$row['id']] = $row['name']; 
			}

			//find correct brand for selected device type
			if (strpos($devices[(int)$vars['device']],'Multi-Brand') === false) {
				foreach($brands AS $key => $name) {
					if (strpos($devices[(int)$vars['device']],$name) !== false) {
						$mb_brands = (string)$key;
						break;
					}
				}
			}
			else {
				$mb_brands = (string)implode(";",$vars['brand']);
			}
			
			// Set data to save/modify!
			$this->data = array(
				'name' 					=> (string)trim($vars['projectname']),
				'device_type_id'		=> (int)$vars['device'],
				'mb_brands' 			=> $mb_brands,
				'user_id' 				=> (int)$vars['prime'],
				'oem_id' 				=> (int)$vars['oem'],
				'model' 				=> (string)trim($vars['model']),
				'model_number'			=> (string)trim($vars['model_number']),
				'device_subcategory_id' => 0,
				'trp_project_id'		=> (int)$vars['trp'],
			);

			parent::SaveData_secure( TBL_PREFIX.'projects',$whereArray );

			// Get project ID
			$projectId = ($vars['action']=='modify')?$vars['projectId']:$this->lastId;

			// Delete previous fields
			$sql_query = "
				DELETE FROM " . TBL_PREFIX . "projects_users 
				WHERE project_id = ?";

			$sqlParams = [(int)$projectId];
			$sqlParamsType = "i";

			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);

			// Save users
			if( count($vars['users'])>0 ){
				$x = 1;
				foreach( $vars['users'] as $field ){
					// 
					$groups[] = array(
						'project_id'=> (int)$projectId,	
						'user_id'		=> (int)$field,					
					);
				}

				// Make a database multi insert
				parent::MultiInsert( TBL_PREFIX.'projects_users',$groups );
			}	
			// Delete previous fields
			$sql_query = "
				DELETE FROM " . TBL_PREFIX . "projects_software_versions 
				WHERE project_id = ?";

			$sqlParams = [(int)$projectId];
			$sqlParamsType = "i";

			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);

			// Save users
			if( count($vars['found_software'])>0 ){
				$x = 1;
				foreach( $vars['found_software'] as $phaseId => $brand){
					foreach($brand as $brandId => $version) {
						// 
						$software[] = array(
							'project_id'			=> (int)$projectId,	
							'phase_id'				=> (int)$phaseId,
							'brand_id'				=> (int)$brandId,
							'found_sw_version'=> (string)$version,
							'still_sw_version'=> (string)$version,
							'fixed_sw_version'=> (string)$version,
							#'still_sw_version'=> (string)$vars['still_software'][$phaseId],
							#'fixed_sw_version'=> (string)$vars['fixed_software'][$phaseId],
							'found_hw_version'=> (string)$vars['found_hardware'][$phaseId][$brandId]
						);
					}
				}
				// Make a database multi insert
				parent::MultiInsert( TBL_PREFIX.'projects_software_versions',$software );
			}				
		}
		$Session->AssignVars( array('lastMessage'=>$finalMessage) );

		// Audit
		app_audit($this->lang['system_audit_project_updated']);		
		
		html_send_header( 'index.php?module=projects&action=main&page='.$vars['page'] );		
		return true;
	}
	/**
	 * Delete users data
	 * 
	 * @return bool True when finished
	 */
	private function Delete(){
		global $DB_SECURE,$Session,$vars;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_GET['token'])) {	

			$Session->AssignVars( array('lastMessage'=>'Page token expired.  Please try again.') );
			html_send_header( 'index.php?module=projects&action=main&page='.$vars['page'] );		
			return true;
		}

		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);

			$validationRules = [
				[
					'id' => 'projectId',
					'fieldName' => "Project ID",
					'rules' => ['numeric'],
					'errorMessage' => 'Project ID invalid.'
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => $validator->getErrorHtml()));
				html_send_header('index.php?module=projects&action=main&filterId=0');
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

		$finalMessage = '';
		
		// validate HTTP post data, if we get an error show previous page
		if ( !parent::Validate( array(
			array('projectId'	,'n','group_error_group_id'),
		) ) ){
			self::ShowMain();
			return false;
		}
		
		// Validate if there is no related data
		$sql_query = "
			SELECT project_id 
			FROM " . TBL_PREFIX . "issues 
			WHERE project_id = ? 
			AND status_id < 4";

		$sqlParams = [(int)$vars['projectId']];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);

		if ($result->getAffectedRows() > 0) {
			$this->message = $this->lang['projects_error_related_issues'];
			self::ShowMain();
			return false;
		}

		self::GetProject($vars['projectId'],true);
		$projectInfo = $this->data;		
		
		// Delete the project and dependencies
		$delete_tables = ["projects_users", "projects_software_versions", "projects_groups", "projects", "issues"];
		foreach ($delete_tables as $tableName) {
			$query = "DELETE FROM " . TBL_PREFIX . "{$tableName} WHERE project_id=?";
			$queryParams = [(int)$projectInfo['project_id']];
			$queryParamsType = "i";
			$DB_SECURE->query($query, $queryParams, $queryParamsType);
		}
		
		$finalMessage = sprintf($this->lang['projects_message_deleted'],$projectInfo['name']);

		$Session->AssignVars( array('lastMessage'=>$finalMessage) );

		// Audit
		app_audit($this->lang['system_audit_project_deleted']);			
		
		html_send_header( 'index.php?module=projects&action=main&page='.$vars['page'] );		
		return true;
	}
	/**
	 * Search if a group exists on the database, the condition is diferent if we need to save a new group or create a new one
	 * @return bool False if exists
	 * @param string Type of search [save|modify]
	 */
	protected function CheckIfExists( $type ){
		global $DB_SECURE,$vars;
		
		if( empty( $type ) && $type!='save' && $type!='modify' ){
			trigger_error("There is no type defined, please contact the System Administrator", E_USER_ERROR);
		}

		//if same project name/device type/oem already exist, then return false
		$sql_query = "
			SELECT project_id, name, device_type_id, oem_id
			FROM " . TBL_PREFIX . "projects
			WHERE name = ? 
			AND device_type_id = ? 
			AND oem_id = ?";

		$sqlParams = [
			trim($vars['projectname']),
			(int)$vars['device'],
			(int)$vars['oem']
		];
		$sqlParamsType = "sii";  // string, integer, integer

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$row = $result->findOne();

		if( $type=='save' || $type=='add' ){
			if(  strtolower(trim($row['name']))==strtolower(trim($vars['projectname'])) ){
				$this->message = $this->lang['projects_error_name_exists'];
				return false;
			}
		}elseif( $type=='modify' || $type=='edit' ){
			if( strtolower(trim($row['name']))==strtolower(trim($vars['projectname'])) && $vars['projectId']!=$row['project_id'] ){
				$this->message = $this->lang['projects_error_name_exists'];
				return false;
			}
		}
		return true;
	}
	/**
	 * Shows form for project tip edition 
	 * @returns bool
	 */
	private function ShowFormTip(){
		global $DB_SECURE,$vars;
		
		$htmlInfoDB = array();
		
		$sql_query = "
			SELECT project_id, name, model, model_number 
			FROM " . TBL_PREFIX . "projects 
			WHERE project_id = ?";

		$sqlParams = [(int)$vars['projectId']];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$projectInfo = $result->findOne();
		
		// Set some hidden inputs
		$hiddens = html_input_hiddens(
			array(
				'id' => $vars['projectId'],
				'action' => 'savetip'
			)
		);
		// Information to replace in template
		$htmlInfo = array(		
			'project.input.hiddens' => $hiddens,
			'page.title' => sprintf($this->lang['projects_title_modify'],$projectInfo['name']),
			'system.siteurl' 	=> http_site_url(false,true),
			'projects.name' 	=> $projectInfo['name'],
			'projects.model' 	=> $projectInfo['model'],
			'projects.model_number' 	=> $projectInfo['model_number']
		);
		// Parse the file
		$this->HTML = html_format( file_load_html( 'projects_form_tip' ),$this->lang,$htmlInfo );
		echo $this->HTML ;
		system_garbage_collection();
		exit();
	}
	/**
	 * Saves system table information
	 * @return void
	 */	
	private function SaveTip(){
		global $DB_SECURE,$vars;
		
		$validate = array();		

		$return = array(
			'status' 	=> false,
			'message' => $this->lang['projects_error_could_not_process'],
		);

		$this->DBAction = 'modify';
		$whereArray = [
			"query" => "project_id=?",
			"queryParams" => [(int)$vars['id']],
			"queryParamsType" => "i"
		];
		// HTTP POST DATA
		$validate = array(
			array('model_number','s','projects_error_model_number')
		);
		// Set data to save/modify!
		$this->data = array(
			'model' => (string)trim($vars['model']),
			'model_number' => (string)trim($vars['model_number'])
		);
		// validate HTTP post data, if we get an error show previous page
		if ( !parent::Validate( $validate ) ){
			$return['message'] = $this->message;
		}else{		
			// Save data
			parent::SaveData_secure(TBL_PREFIX.'projects',$whereArray);
			$return = array(
				'status' 	=> true,
				'message' => sprintf($this->lang['projects_message_modified'],''),
			);			
		}		

		app_audit($this->lang['system_audit_project_updated']);		

		echo json_encode($return);
		system_garbage_collection();
		exit();
	}
}
?>