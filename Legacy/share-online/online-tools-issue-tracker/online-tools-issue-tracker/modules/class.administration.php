<?php
/**
* $Id: class.administration.php 198 2013-01-16 14:48:37Z x119808 $
* Class for application administration
*
* This file contains methods for administrating the application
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
class Administration extends Data{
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
		$this->lang = file_load_dictionary(array('administration'),$preferences['language']);

		// Check permission
		app_check_permission( $_SESSION['groupId'],$this->module,$this->action );
		
		// Get the action to execute
		switch( $this->action ){		
			case('main'):
				self::Tables();
			break;	
			case('delete'):
				self::Delete();
			break;
			case('broadcast'):
				self::Broadcast();
			break;
			case('email'):
				self::Email();
			break;
			case('tables'):
				self::Tables();
			break;
			case('add_tables'):
				self::AddTables();
			break;
			case('save_tables'):
				self::SaveTables();
			break;
			case('delete_tables'):
				self::DeleteTables();
			break;
			case('system_variables'):
				self::SystemVariables();
			break;
			case('audit'):
				self::Audit();
			break;
			case('tip'):
				self::TIP();
			break;
			case('update_version'):
				self::UpdateVersion();
			break;
			default:
				trigger_error("There is no action defined, please contact the System Administrator", E_USER_ERROR);
			break;
		}
	}
	/**
	 * Delete records from the database
	 * 
	 * @return string JSON data for mootools
	 */
	private function Delete(){
		global $DB,$Session,$vars;

		$return = array(
			'status' 	=> false,
			'message' => $this->lang['administration_error_could_not_process'],
		);
		switch( $vars['ref'] ){
			case('sessions'):
				$delete = $Session->DestroySession( (string)trim($vars['id']) );
				if($delete){
					$return = array(
						'status' 	=> true,
						'message' => $this->lang['administration_message_session_deleted'],
					);
				}else{
					$return['message'] = $this->lang['administration_error_session_not_deleted'];
				}
			break;
		}
		//
		echo json_encode($return);
		// Audit
		app_audit($this->lang['system_audit_administration_record_deleted']);		
		exit();
	}
	/**
	 * Broadcasts a message for every user in the database except the sender
	 * 
	 * @return string JSON data for mootools
	 */
	private function Broadcast(){
		global $DB_SECURE,$Session,$vars;
		//		
		$error = false;
		$return = array(
			'status' 	=> false,
			'message' => $this->lang['administration_error_could_not_process'],
		);
		$hash = md5(time()*microtime());
		
		// validate HTTP post data, if we get an error show previous page
		if ( !parent::Validate( array(
			array('broadcast_message','s',administration_error_broadcast_message),			
			array('broadcast_expiry','s',administration_error_date)
		) ) ){
			$return['message'] = $this->message;
			$error = true;
		}		

		//Get the time
		$hour = ($vars['broadcast_time']=='1')?$vars['broadcast_hours']:($vars['broadcast_hours']+12);
		$hour = ($hour>23)?0:$hour;
		$minutes = $vars['broadcast_minutes'];
		
		// Validate
		$vars['broadcast_expiry'] = date_validation( $vars['broadcast_expiry'],array($hour,$minutes,0) );
		if( !$vars['broadcast_expiry'] ){
			$return['message'] = $this->lang['administration_error_date_format'];
			$error = true;
		}
		
		if ( $vars['broadcast_expiry']<=time() ){
			$error = true;
			$return['message'] = $this->lang['administration_error_date_past'];
		}
				
		if( !$error ){
			$this->DBAction = 'save';

			$sql_query = "
				SELECT user_id
				FROM " . TBL_PREFIX . "users";

			$result = $DB_SECURE->query($sql_query);
			$rows = $result->findAll();

			foreach($rows as $row){			
				$notifications[] = array(
					'user_id' 			=> (int)$row['user_id'],
					'date_sent' 		=> (int)time(),
					'date_expiry'		=> (int)$vars['broadcast_expiry'],
					'notification'	=> (string)$vars['broadcast_message'],
					'severity'			=> 1,
					'hash'					=> (string)$hash,
					'module'				=> _NOTIFICATION_ADMIN,
					'data'					=> ''
				);
			}
			parent::MultiInsert( TBL_PREFIX.'notifications',$notifications );
			
			$return['status'] = true;
			$return['message'] = $this->lang['administration_message_broadcast_sent'];
		}
		
		//
		echo json_encode($return);		
		// Audit
		app_audit($this->lang['system_audit_administration_message_broadcasted']);		
		//
		system_garbage_collection();		
		exit();
	}
	/**
	 * Send an email to the Admin user to test email functions availability
	 * 
	 * @return string JSON data
	 */
	private function Email(){
		global $DB_SECURE,$Session,$vars;
			
		$error = false;
		$return = array(
			'status' 	=> false,
			'message' => $this->lang['administration_error_could_not_process'],
		);		
		// validate HTTP post data, if we get an error show previous page
		if ( !parent::Validate( array(
			array('email_message','s',administration_error_email_message),
		) ) ){
			$return['message'] = $this->message;
			$error = true;
		}				
		if( !$error ){		
			require_once(GLOBAL_PATH.'functions_mail.php');
			
			$to = array(trim((string)config_load('admin_email')));	
			$from = array(
				'mail' => config_load('mail_from'),
				'name' => config_load('site_application_name'),
			);			
			$body = file_load_email_template('administration_test_email',LANG_CODE);
			$emailVariables = array('%message%');
			$emailValues = array($vars['email_message']);
			$body = str_replace( $emailVariables, $emailValues , $body );
			// Depending on the method we execute
			if( config_load('mail_method')=='db' ){
				$sql_ary = array(
					'mail_from'		=> implode(';',$from),
					'mail_to'			=> implode(';',$to),
					'mail_subject'=> $this->lang['administration_email_message_test'],
					'mail_body'		=> $body,
					'mail_date'		=> time(),
					'mail_sent'		=> 0
				);

				$build_insert_result = $DB_old->sql_build_array_secure("INSERT", TBL_PREFIX . "mails", $sql_ary);
				$DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
				);

				$return = array(
					'status' 	=> true,
					'message' => sprintf($this->lang['administration_message_email_stored'],config_load('admin_email')),
				);				
			}else{
				// Finally send the email
				if ( mail_send($to,$from,$this->lang['administration_email_message_test'],$body) ){
					$return = array(
						'status' 	=> true,
						'message' => sprintf($this->lang['administration_message_email_sent'],config_load('admin_email')),
					);
				}else{			
					$return = array(
						'status' 	=> false,
						'message' => sprintf($this->lang['administration_error_email_sent'],config_load('admin_email')),
					);
				}
			}
		}
		//
		echo json_encode($return);		
		// Audit
		app_audit($this->lang['system_audit_administration_message_email']);		
		//
		system_garbage_collection();		
		exit();
	}
	/**
	 * Shows page with all system tables
	 * @returns bool
	 */
	private function Tables(){
		global $DB_SECURE,$Session,$vars;	
		
		// Search all issues per table
		$result = $DB_SECURE->query("
			(SELECT band_id AS id,COUNT(issue_id) AS total,'bands' AS mytable
			FROM ".TBL_PREFIX."issues
			GROUP BY band_id)
			UNION ALL
			(SELECT carrier_id AS id,COUNT(issue_id) AS total,'carriers' AS mytable
			FROM ".TBL_PREFIX."issues
			GROUP BY carrier_id)
			UNION ALL
			(SELECT functional_area_id AS id,COUNT(issue_id) AS total,'areas' AS mytable
			FROM ".TBL_PREFIX."issues
			GROUP BY functional_area_id)
			UNION ALL
			(SELECT impact_category_id AS id,COUNT(issue_id) AS total,'impact' AS mytable
			FROM ".TBL_PREFIX."issues
			GROUP BY impact_category_id)
			UNION ALL
			(SELECT found_phase_id AS id,COUNT(issue_id) AS total,'phases' AS mytable
			FROM ".TBL_PREFIX."issues
			GROUP BY found_phase_id)
			UNION ALL
			(SELECT oem_id AS id,COUNT(issue_id) AS total,'oems' AS mytable
			FROM ".TBL_PREFIX."issues
			GROUP BY oem_id)
		");
		$rows = $result->findAll();

		$totals = [];
		foreach($rows as $row){			
			$totals[$row['mytable']][$row['id']] += $row['total']; 
		}
		unset($row);
		
		// Set query
		$queryArray = [
			"query" => "SELECT band_id AS id,name
									FROM ".TBL_PREFIX."bands
									ORDER BY name",
			"queryParams" => [],
			"queryParamsType" => ""
		];
		parent::GetData_secure($queryArray);
		
		$HTMLBandsList = "";
		if( sizeof($this->data) ){
			$x = 1;
			$htmlListFile = file_load_html( 'administration_bands_list' );
			
			foreach( $this->data as $key=>$field ){
				$htmlInfo = array(
					'band.id' 		=> $field['id'],
					'band.name' 	=> $field['name'],
					'total.issues'=> sprintf($this->lang['administration_tables_total_issues'],(int)$totals['bands'][$field['id']]),
					'system.class'=> ( ($x++ % 2)?'bg-blue':'bg-white' ),
					'token'			=> $_SESSION['csrf_token'],
				);
				$HTMLBandsList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );				
			}			
		} else{
			$HTMLBandsList = parent::SetNoRecordsFound('div');
		}

		// Set query for carriers
		$queryArray = [
			"query" => "SELECT carrier_id AS id,name
									FROM ".TBL_PREFIX."carriers
									ORDER BY name",
			"queryParams" => [],
			"queryParamsType" => ""
		];
		parent::GetData_secure($queryArray);
		
		$HTMLCarriersList = "";
		if( sizeof($this->data) ){
			$x = 1;
			$htmlListFile = file_load_html( 'administration_carriers_list' );
			
			foreach( $this->data as $key=>$field ){
				$htmlInfo = array(
					'carrier.id' 		=> $field['id'],
					'carrier.name' 	=> $field['name'],
					'total.issues'=> sprintf($this->lang['administration_tables_total_issues'],(int)$totals['carriers'][$field['id']]),
					'system.class'=> ( ($x++ % 2)?'bg-blue':'bg-white' ),
					'token'			=> $_SESSION['csrf_token'],
				);
				$HTMLCarriersList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );				
			}			
		}else{
			$HTMLCarriersList = parent::SetNoRecordsFound('div');
		}

		// Set query for functional areas
		$queryArray = [
			"query" => "SELECT functional_area_id AS id ,name,description,category_name
									FROM ".TBL_PREFIX."functional_areas
									JOIN ".TBL_PREFIX."functional_areas_categories USING(category_id)
									ORDER BY name",
			"queryParams" => [],
			"queryParamsType" => ""
		];
		parent::GetData_secure($queryArray);

		$HTMLAreasList = "";
		if( sizeof($this->data) ){
			$x = 1;
			$htmlListFile = file_load_html( 'administration_areas_list' );
			
			foreach( $this->data as $key=>$field ){
				$htmlInfo = array(
					'area.id' 				=> $field['id'],
					'area.name' 			=> $field['name'],
					'area.description'=> $field['description'],
					'area.category'		=> $field['category_name'],
					'total.issues'=> sprintf($this->lang['administration_tables_total_issues'],(int)$totals['areas'][$field['id']]),
					'system.class'=> ( ($x++ % 2)?'bg-blue':'bg-white' ),
					'token'			=> $_SESSION['csrf_token'],
				);
				$HTMLAreasList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );				
			}			
		}else{
			$HTMLAreasList = parent::SetNoRecordsFound('div');
		}	

		// Set query for impact categories
		$queryArray = [
			"query" => "SELECT impact_category_id AS id,name
									FROM ".TBL_PREFIX."impact_categories
									ORDER BY name",
			"queryParams" => [],
			"queryParamsType" => ""
		];
		parent::GetData_secure($queryArray);

		$HTMLImpactList = "";
		if( sizeof($this->data) ){
			$x = 1;
			$htmlListFile = file_load_html( 'administration_impact_category_list' );
			
			foreach( $this->data as $key=>$field ){
				$htmlInfo = array(
					'category.id' 		=> $field['id'],
					'category.name' 	=> $field['name'],
					'total.issues'=> sprintf($this->lang['administration_tables_total_issues'],(int)$totals['impact'][$field['id']]),
					'system.class'=> ( ($x++ % 2)?'bg-blue':'bg-white' )
				);
				$HTMLImpactList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );				
			}			
		}else{
			$HTMLImpactList = parent::SetNoRecordsFound('div');
		}

		// Set query for phases
		$queryArray = [
			"query" => "SELECT p.phase_id AS id,p.name,c.phase_category_id,c.category_name
									FROM ".TBL_PREFIX."phases as p JOIN phases_categories as c ON (c.phase_category_id=p.phase_category_id)
									ORDER BY p.phase_category_id,phase_order",
			"queryParams" => [],
			"queryParamsType" => ""
		];
		parent::GetData_secure($queryArray);
	
		$HTMLPhaseList = "";
		if( sizeof($this->data) ){
			$x = 1;
			$htmlListFile = file_load_html( 'administration_phases_list' );
			$x = 1;
			foreach( $this->data as $key=>$field ){
				if( $last != $field['phase_category_id'] ){
					if ($x>1) $HTMLPhaseList .= '</ul>';
					
					$HTMLPhaseList .= '<ul class="boxes-row-container pointer"><li class="box-ul box-ul-success bold">'.$field['category_name'].'</li>';
					$last = $field['phase_category_id'] ;
				}
				//
				$htmlInfo = array(
					'phase.id' 		=> $field['id'],
					'phase.name' 	=> $field['name'],
					'total.issues'=> sprintf($this->lang['administration_tables_total_issues'],(int)$totals['phases'][$field['id']]),
					'system.class'=> ( ($x++ % 2)?'bg-blue':'bg-white' ),
					'token'			=> $_SESSION['csrf_token'],
				);
				$HTMLPhaseList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );				
				$x++;
			}
			$HTMLPhaseList .= '</ul>';
		}else{
			$HTMLPhaseList = parent::SetNoRecordsFound('div');
		}

		// Set query for oems
		$queryArray = [
			"query" => "SELECT oem_id AS id,name
									FROM ".TBL_PREFIX."oems
									ORDER BY name",
			"queryParams" => [],
			"queryParamsType" => ""
		];
		parent::GetData_secure($queryArray);
		
		$HTMLOemsList = "";
		if( sizeof($this->data) ){
			$x = 1;
			$htmlListFile = file_load_html( 'administration_oems_list' );
			
			foreach( $this->data as $key=>$field ){
				$htmlInfo = array(
					'oem.id' 		=> $field['id'],
					'oem.name' 	=> $field['name'],
					'total.issues'=> sprintf($this->lang['administration_tables_total_issues'],(int)$totals['oems'][$field['id']]),
					'system.class'=> ( ($x++ % 2)?'bg-blue':'bg-white' ),
					'token'			=> $_SESSION['csrf_token'],
				);
				$HTMLOemsList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );				
			}			
		}else{
			$HTMLOemsList = parent::SetNoRecordsFound('div');
		}

		// Generate CSRF token for the form
		create_csrf_token();

		// Get current application version
		$current_version = config_load('site_application_version');

		// Information to replace in template
		$htmlInfo = array(
			'bands.list' 		=> $HTMLBandsList,
			'carriers.list' => $HTMLCarriersList,
			'areas.list' 		=> $HTMLAreasList,
			'impact.list' 	=> $HTMLImpactList,
			'phases.list' 	=> $HTMLPhaseList,
			'oem.list' 			=> $HTMLOemsList,
			'application.version' => $current_version,
			'token' => $_SESSION['csrf_token'],
		);	
		// Set the window title
		$Session->title = sprintf($this->lang['admin_window_main_title'],config_load('application_name'));		
		
		// Parse the file
		$this->HTML  = html_format( file_load_html( 'administration_tables' ),$this->lang,$htmlInfo );
		unset($htmlInfo);
		return true;
	}
	/**
	 * Updates the application version in the configuration table
	 * @returns void
	 */
	private function UpdateVersion(){
		global $Session, $vars;

		# validate CSRF token
		if (!validate_csrf_token($vars['token'])) {
			$Session->AssignVars(array('lastMessage' => 'Page token expired. Please try again.'));
			html_send_header('index.php?module=administration&action=tables');
			return true;
		}

		# validate version format
		$version = trim((string)$vars['application_version']);
		if (empty($version)) {
			$Session->AssignVars(array('lastMessage' => 'Version cannot be empty.'));
			html_send_header('index.php?module=administration&action=tables');
			return true;
		}

		# update config table
		config_set('site_application_version', $version);
		$Session->AssignVars(array('lastMessage' => sprintf('Application version updated to: %s', $version)));

		html_send_header('index.php?module=administration&action=tables');
		return true;
	}
	/**
	 * Shows form for requested table
	 * @returns bool
	 */
	private function AddTables(){
		global $DB_SECURE,$vars;

		// Validation
		try {
			$validateData = $vars;

			$validationRules = [
				[
					'id' => 'id',
					'rules' => ['numeric']
				],
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				http_response_code(400);
				echo json_encode([
					'status' => 'error',
					'message' => 'Validation failed',
					'errors' => $validator->getErrors()
				]);
				exit;
			}
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode([
				'status' => 'error',
				'message' => 'Internal server error'
			]);
			exit;
		}

		$htmlInfoDB = array();
		
		$htmlMainFile = array(
			'bands' => 'administration_form_bands',
			'carriers' => 'administration_form_carriers',
			'areas' => 'administration_form_areas',
			'phases' => 'administration_form_phases',
			'oems' => 'administration_form_oems',
		);
		$pageTitle = array(
			'bands' => 'administration_form_bands',
			'carriers' => 'administration_form_carriers',
			'areas' => 'administration_form_areas',
			'phases' => 'administration_form_phases',
			'oems' => 'administration_form_oems',
		);
		//
		$oemusers[0] = $this->lang['system_select_none'];
		
		// Functional Areas Categories
		$sql_query = "
				( SELECT category_id AS id, category_name AS name, 'categories' as combo
				FROM " . TBL_PREFIX . "functional_areas_categories
				ORDER BY category_name )
				UNION
				( SELECT phase_category_id AS id, category_name AS name, 'phasesCategories' as combo
				FROM " . TBL_PREFIX . "phases_categories
				ORDER BY category_name )
				UNION
				( SELECT user_id AS id, CONCAT(firstname,' ',lastname) AS name, 'oemusers' as combo
				FROM " . TBL_PREFIX . "users
				WHERE group_id = (SELECT group_id FROM " . TBL_PREFIX . "groups WHERE NAME = LOWER(?))
				ORDER BY name )";

		$sqlParams = ['vendors'];
		$sqlParamsType = "s";

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		foreach ($rows as $row) {
				${$row['combo']}[$row['id']] = htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8');
		}
		unset($row);
	
		$yesNoOptions = array(0=>'Yes',1=>'No');

		$sql = "";
		$sqlParams = [(int)$vars['id']];
		$sqlParamsType = "i";

		switch ($vars['ref']) {
			case 'bands':
					$sql = "SELECT band_id, name FROM " . TBL_PREFIX . "bands WHERE band_id = ?";
					$arrayInfo = [
							'table.band.name' => ['db', 'name']
					];
					break;
			case 'carriers':
					$sql = "SELECT carrier_id, name FROM " . TBL_PREFIX . "carriers WHERE carrier_id = ?";
					$arrayInfo = [
							'table.carrier.name' => ['db', 'name']
					];
					break;
			case 'areas':
					$sql = "SELECT functional_area_id, name, description, category_id, disabled 
									FROM " . TBL_PREFIX . "functional_areas 
									WHERE functional_area_id = ?";
					$arrayInfo = [
							'table.area.name' => ['db', 'name'],
							'table.area.desc' => ['db', 'description'],
							'table.area.category' => ['option', $categories, 'category_id'],
							'table.area.disabled' => ['option', $yesNoOptions, 'disabled']
					];
					break;
			case 'phases':
					$sql = "SELECT phase_id, name FROM " . TBL_PREFIX . "phases WHERE phase_id = ?";
					$arrayInfo = [
							'table.phase.name' => ['db', 'name'],
							'table.phase.category' => ['option', $phasesCategories, 'category_id'],
					];
					break;
			case 'oems':
					$sql = "SELECT oem_id, name, user_id FROM " . TBL_PREFIX . "oems WHERE oem_id = ?";
					$arrayInfo = [
							'table.oem.name' => ['db', 'name'],
							'table.oem.users' => ['option', $oemusers, 'user_id'],
					];
					break;
			default:
					// Handle unexpected case
					throw new Exception("Unexpected reference type: " . $vars['ref']);
		}
		
		// Here we search the information depending on the selected table only if we have an ID
		if( $vars['id'] ){
			$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
    	$row = $result->findOne();
			foreach ($arrayInfo as $key => $val ){
				if ( $val[0]==='db' ){
					$htmlInfoDB[$key] = $row[$val[1]];
				}elseif( $val[0]==='option' ){
					$htmlInfoDB[$key] = html_select_options( $val[1],$row[$val[2]] );
				}
			}
		}else{
			foreach ($arrayInfo as $key => $val ){
				if ( $val[0]==='db' ){
					$htmlInfoDB[$key] = '';
				}elseif( $val[0]==='option' ){
					$htmlInfoDB[$key] = html_select_options( $val[1],0 );
				}
			}
		}
		
		// Set some hidden inputs
		$hiddens = html_input_hiddens(
			array(
				'id' => $vars['id'],
				'ref' => $vars['ref'],
				'action' => 'save_tables',
				'token'		=> $_SESSION['csrf_token'],
			)
		);
		
		// Information to replace in template
		$htmlInfo = array(		
			'tables.input.hiddens' => $hiddens,
			'tables.page.title' => sprintf($this->lang[$pageTitle[$vars['ref']]],(( $row['name'] )?$row['name']:'')),

			'system.siteurl' 	=> http_site_url(false,true)
		);		
		$htmlInfo = array_merge($htmlInfoDB,$htmlInfo);

		// Parse the file
		$this->HTML = html_format( file_load_html( $htmlMainFile[$vars['ref']] ),$this->lang,$htmlInfo );		
		
		//
		app_audit($this->lang['system_audit_administration_table_shown']);		
		
		//
		echo $this->HTML ;
		system_garbage_collection();
		exit();
	}
	/**
	 * Saves system table information
	 * @return void
	 */	
	private function SaveTables(){
		global $DB_SECURE,$vars;
		
		// #do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {	
			$return = array(
				'status' 	=> false,
				'message' => 'Page token expired.  Please refresh the page and try again.',
			);				
			//
			echo json_encode($return);
			exit();
		}

		// Validation
		try {
			$validateData = $vars;

			$validationRules = [
				[
					'id' => 'band_name',
					'fieldName' => 'Band Name',
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
				],
				[
					'id' => 'carrier_name',
					'fieldName' => 'Carrier Name',
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
				],
				[
					'id' => 'area_name',
					'fieldName' => 'Area Name',
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
				],
				[
					'id' => 'area_description',
					'fieldName' => 'Area Description',
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
				],
				[
					'id' => 'category_id',
					'fieldName' => 'Category',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select a valid option from the dropdown menu.',
				],
				[
					'id' => 'active',
					'fieldName' => 'Active',
					'rules' => ['/^(0|1)$/'],
					'errorMessage' => 'Invalid selection. Please select a valid option from the dropdown menu.',
				],
				[
					'id' => 'phase_name',
					'fieldName' => 'Phase Name',
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
				],
				[
					'id' => 'oem_name',
					'fieldName' => 'OEM Name',
					'rules' => ['no_script'],
					'errorMessage' => 'No script tags allowed.',
				],
				[
					'id' => 'user_id',
					'fieldName' => 'Default User',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid selection. Please select a valid option from the dropdown menu.',
				],
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
			
			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$return = array(
					'status' 	=> false,
					'message' => $message,
				);				
				echo json_encode($return);
				exit();
			}
		} catch (Exception $e) {
			$return = array(
				'status' 	=> false,
				'message' => "Internal Server Error",
			);				
			echo json_encode($return);
			exit();
		}
		
		$validate = array();		
		//
		$return = array(
			'status' 	=> false,
			'message' => $this->lang['administration_error_could_not_process'],
		);
		//
		$this->DBAction = 'save';
		if( $vars['id'] ){
			$this->DBAction = 'modify';
		}			
			
		switch ($vars['ref']) {
			case 'bands':
				$table = TBL_PREFIX . 'bands';
				$whereClause = [
					'query' => 'band_id = ?',
					'queryParams' => [(int)$vars['id']],
					'queryParamsType' => 'i'
				];
				// HTTP POST DATA
				$validate = [
					['band_name', 's', 'adminsitration_error_band_name']
				];
				// Set data to save/modify!
				$this->data = [
					'name' => (string)trim($vars['band_name'])
				];
				break;
	
			case 'carriers':
				$table = TBL_PREFIX . 'carriers';
				$whereClause = [
					'query' => 'carrier_id = ?',
					'queryParams' => [(int)$vars['id']],
					'queryParamsType' => 'i'
				];
				// HTTP POST DATA
				$validate = [
					['carrier_name', 's', 'administration_error_carrier_name']
				];
				// Set data to save/modify!
				$this->data = [
					'name' => (string)trim($vars['carrier_name'])
				];
				break;
	
			case 'areas':
				$table = TBL_PREFIX . 'functional_areas';
				$whereClause = [
					'query' => 'functional_area_id = ?',
					'queryParams' => [(int)$vars['id']],
					'queryParamsType' => 'i'
				];
				// HTTP POST DATA
				$validate = [
					['area_name', 's', 'administration_error_area_name'],
					['area_desc', 's', 'administration_error_area_desc'],
					['category_id', 'n', 'administration_error_area_category']
				];
				// Set data to save/modify!
				$this->data = [
					'name' => (string)trim($vars['area_name']),
					'description' => (string)trim($vars['area_desc']),
					'category_id' => (int)trim($vars['category_id']),
					'disabled' => (int)trim($vars['disabled'])
				];
				break;
	
			case 'phases':
				$table = TBL_PREFIX . 'phases';
				$whereClause = [
					'query' => 'phase_id = ?',
					'queryParams' => [(int)$vars['id']],
					'queryParamsType' => 'i'
				];
				// HTTP POST DATA
				$validate = [
					['phase_name', 's', 'administration_error_phase_name'],
					['category_id', 's', 'administration_error_phase_category']
				];

				// Get the MAX value of phase_order and custom_order for the selected category ID
				$sql = "
					SELECT 
						MAX(phase_order) AS max_phase_order,
						MAX(custom_order) AS max_custom_order
					FROM 
						phases
					WHERE 
						phase_category_id = ?";
				$queryParams = [(int)$vars['category_id']];
				$queryParamsType = 'i';

				$result = $DB_SECURE->query($sql, $queryParams, $queryParamsType);
				$row = $result->findOne();

				// Set data to save/modify!
				$this->data = [
					'name' => (string)trim($vars['phase_name']),
					'phase_category_id' => (int)$vars['category_id'],
					'phase_order' => (int)$row['max_phase_order'] + 1,
					'custom_order' => (int)$row['max_custom_order'] + 1,
					'enabled' => 1,
				];
				break;
	
			case 'oems':
				$table = TBL_PREFIX . 'oems';
				$whereClause = [
					'query' => 'oem_id = ?',
					'queryParams' => [(int)$vars['id']],
					'queryParamsType' => 'i'
				];
				// HTTP POST DATA
				$validate = [
					['oem_name', 's', 'administration_error_oem_name']
				];
				// Set data to save/modify!
				$this->data = [
					'name' => (string)trim($vars['oem_name']),
					'user_id' => (int)trim($vars['user_id'])
				];
				break;
	
			default:
				throw new Exception("Invalid reference type: " . $vars['ref']);
		}

		// validate HTTP post data, if we get an error show previous page
		if ( !parent::Validate( $validate ) ){
			$return['message'] = $this->message;
		}else{		
			// Save data
			parent::SaveData_secure( TBL_PREFIX.$table, $whereClause );
			$return = array(
				'status' 	=> true,
				'message' => $this->lang['administration_message_tables_data_saved'],
			);			
		}		
		//
		app_audit($this->lang['system_audit_administration_table_saved']);		
		//
		echo json_encode($return);
		system_garbage_collection();
		exit();
	}
	/**
	 * Deletes records from the systemn table requested
	 * 
	 * @return string JSON data for mootools
	 */
	private function DeleteTables(){
		global $DB_SECURE,$Session,$vars;
		
				
		#do we have matching csrf token?
		if (!validate_csrf_token($_GET['token'])) {	
			$return = array(
				'message' => 'Page token expired. Please refresh the page and try again.',
			);			
			//
			echo json_encode($return);
			exit();
		}

		// Validation
		try {
			$validateData = $vars;

			$validationRules = [
				[
					'id' => 'id',
					'rules' => ['numeric']
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
			
			if (!$isValid) {
				http_response_code(400);
				echo json_encode([
					'status' => 'error',
					'message' => 'Validation failed',
					'errors' => $validator->getErrors()
				]);
				exit;
			}
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode([
				'status' => 'error',
				'message' => 'Internal server error'
			]);
			exit;
		}
		
		$error = false;
		//
		$return = array(
			'status' 	=> false,
			'message' => $this->lang['administration_error_could_not_process'],
		);
		switch( $vars['ref'] ){
			case('bands'):
				$table = 'bands';
				$field = 'band_id';
				$related = array(
					array('issues','band_id','administration_error_tables_band_related_issues')
				); 
			break;
			case('carriers'):
				$table = 'carriers';
				$field = 'carrier_id';
				$related = array(
					array('issues','carrier_id','administration_error_tables_carrier_related_issues')
				); 
			break;
			case('areas'):
				$table = 'functional_areas';
				$field = 'functional_area_id';
				$related = array(
					array('issues','functional_area_id','administration_error_tables_areas_related_issues')
				);
			break;
			case('phases'):
				$table = 'phases';
				$field = 'phase_id';
				$related = array(
					array('issues','found_phase_id','administration_error_tables_phases_related_issues'),
					array('issues','still_phase_id','administration_error_tables_phases_related_issues'),
					array('issues','fixed_phase_id','administration_error_tables_phases_related_issues')
				);
			break;
			case('oems'):
				$table = 'oems';
				$field = 'oem_id';
				$related = array(
					array('issues','oem_id','administration_error_tables_oem_related_issues'),
					array('projects','oem_id','administration_error_tables_oem_related_projects')
				);
			break;
		}
		//
		foreach( $related as $relations ){		
			$sql_query = "
        SELECT " . $relations[1] . "
        FROM " . TBL_PREFIX . $relations[0] . "
        WHERE " . $relations[1] . " = ?";
    
			$sqlParams = [(int)$vars['id']];
			$sqlParamsType = "i";
			$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);

			if($result->getAffectedRows()){
				$error = true;
				$return['message'] = $this->lang[$relations[2]];
			}	
		}		
		//
		if ( !parent::Validate( array(
			array('id','n','administration_error_table_id')
		) ) ){
			$error = true;
			$return['message'] = $this->message;
		}
		//		
		if(!$error){
			$sql_query = "DELETE FROM " . TBL_PREFIX . $table . " WHERE " . $field . " = ?";
			$sqlParams = [(int)$vars['id']];
			$sqlParamsType = "i";
			$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			if($result->getAffectedRows() > 0){
				$return = array(
					'status' 	=> true,
					'message' => $this->lang['administration_message_record_deleted'],
				);
			}else{
				$return['message'] = $this->lang['administration_message_record_not_deleted'];
			}			
		}		
		// Audit
		app_audit($this->lang['system_audit_administration_table_record_deleted']);			
		//
		echo json_encode($return);
		system_garbage_collection();
		exit();
	}
	/**
	 * System Variables page
	 * @returns bool
	 */
	private function SystemVariables(){
		global $DB_SECURE,$Session,$vars;	
		global $config;
		
		$x = 1;
		$htmlListFile = file_load_php( 'administration_config_list',$this->lang );
		//Query
		$result = $DB_SECURE->query( "SELECT configname,configvalue,configdescription FROM ".TBL_PREFIX."configuration ORDER BY configname" );
		$rows = $result->findAll();

		//
		$infoKeys = array('%field.name%','%field.value%','%field.description%','%system.class%');
		
		$HTMLList = "";
		foreach($rows as $row){
			$infoValues = array($row['configname'],$row['configvalue'],$row['configdescription'],(($x++ % 2)?'bg-blue':'bg-white'));
			$HTMLList .= str_replace( $infoKeys,$infoValues,$htmlListFile );
			unset($infoValues);
		}		
		// Information to replace in template
		$htmlInfo = array(
			'variable.list' => $HTMLList
		);
		// Set the window title
		$Session->title = sprintf($this->lang['administration_window_system_variables'],config_load('application_name'));				
		// Parse the file	
		$this->HTML  = html_format( file_load_php('administration_config'),$this->lang,$htmlInfo );		
		unset($htmlInfo);
		return true;
	}
	/**
	 * Audit table
	 * @returns bool
	 */
	private function Audit(){
		global $DB_SECURE,$Session,$vars;	
		global $config;
		
		$x = 1;
		$where = '';
		$htmlListFile = file_load_php( 'administration_audit_list',$this->lang );
	
		$whereArray = app_generic_filter_conditions( 
			array(
			'user_id'	=> 'f_username',
			'module'	=> 'f_module',
			'ip_address'=> 'f_ip_address',
			)
		);
		// Get total count
		$this->GetCountSecure( TBL_PREFIX.'audit', 'audit_id', $whereArray );
		// Get pagination		
		$page = http_extract_current_page(__FILE__);
		$url = http_site_url().'/'.$page['page_name'].'?'.http_get_query_string(array()).'&action=audit&';		
		$this->pagination = html_pagination( $vars['page'],$this->rowsPerPage,$this->dataCount,$url );		
		//
		list ($orderBy) = self::GetAuditColumnOrder( $vars['order'],$vars['order_type'] );
		
		//Query
		$sql_query = "
		SELECT a.audit_id, a.user_id, a.module, a.date_added, a.action, a.ip_address, u.username 
		FROM " . TBL_PREFIX . "audit AS a 
		JOIN " . TBL_PREFIX . "users AS u USING (user_id)";
		
		$sqlParams = [];
		$sqlParamsType = "";

		// Add WHERE clause if it exists
		if (!empty($whereArray['query'])) {
			$sql_query .= " WHERE " . $whereArray['query'];

			if (!empty($whereArray['queryParams'])) {
				$sqlParams = $where['queryParams'];
				$sqlParamsType = $where['queryParamsType'];
			}
		}

		$sql_query .= $orderBy;
		$sql_query .= "LIMIT ". $this->pagination['from'] .",". $this->pagination['to'];
		
		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$infoKeys = array(
			'%field.username%',
			'%field.module%',
			'%field.date_added%',
			'%field.action%',
			'%field.ip_address%',
			'%system.class%'
		);
	
		$HTMLList = "";
		foreach($rows as $row){
			$infoValues = array(
				$row['username'],
				$row['module'],
				$row['date_added'],
				$row['action'],
				$row['ip_address'],
				(($x++ % 2)?'bg-blue':'bg-white')
			);
			$HTMLList .= str_replace( $infoKeys,$infoValues,$htmlListFile );
			unset($infoValues);
		}		
		// Information to replace in template
		$htmlInfo = array(
			'audit.list' => $HTMLList,			
			'audit.filters.data'	=> self::JavascriptFiltersData(),
		);
		// Set the window title
		$Session->title = sprintf($this->lang['administration_window_audit'],config_load('application_name'));
		// Parse the file	
		$this->HTML  = html_format( file_load_php('administration_audit'),$this->lang,$htmlInfo );
		unset($htmlInfo);		
		// Audit
		//app_audit($this->lang['system_audit_administration_audit_view']);
		return true;
	}
	/**
	 * TIP Audit table
	 * @returns bool
	 */
	private function TIP(){
		global $DB_SECURE,$Session,$vars;	
		global $config;
		
		// Try to get project from query query string, if not from preferences.. not set? from cookie
		$selectedProject 	= 0;
		if( empty($vars['project']) ){
			$selectedProject = empty($preferences['project'])?http_get_cookie('initproject'):$preferences['project'];
		}else{
			$selectedProject = $vars['project'];
		}
		// Check project permission, if false set to 0 the project
		// this prevents the user to be in a loop on the index page
		if ( !app_check_project_permission($selectedProject,$_SESSION['userId'],false) ){		
			$selectedProject = 0;
		}
		// Still No project?, let's be sure and search one by default
		$selectedProject = ($selectedProject==0)?app_get_default_project( $_SESSION['userId'] ):$selectedProject;
		/**
		* Combos
		*/
		// Projects
		$projects = app_get_user_projects( $_SESSION['userId'],false );
		//Get the project info
		$sql_query = "
			SELECT *
			FROM " . TBL_PREFIX . "projects
			WHERE project_id = ?";

		$sqlParams = [(int)$selectedProject];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$projectInfo = $result->findOne();

		$x = 1;
		$where = ' e.project_id='.(int)$selectedProject;
		$whereArray = [
			"query" => "project_id=?",
			"queryParams" => [(int)$selectedProject],
			"queryParamsType" => "i"
		];
		$htmlListFile = file_load_php( 'administration_tip_list',$this->lang );
		// Get total count
		$this->GetCountSecure(TBL_PREFIX.'export_tip_document','export_id',$whereArray);
		// Get pagination		
		$page = http_extract_current_page();
		$url = http_site_url().'/'.$page['page_name'].'?'.http_get_query_string(array()).'&action=tip&';		
		$this->pagination = html_pagination( $vars['page'],$this->rowsPerPage,$this->dataCount,$url );
		
		//Query
		$sql_query = "
			SELECT e.export_id, e.tip_hash, e.tip_issue_number, e.date_added, e.tip_title,
				i.issue_id, i.number, i.brief, i.technical_description,
				u.firstname, u.lastname
			FROM " . TBL_PREFIX . "export_tip_document e
			JOIN " . TBL_PREFIX . "users u USING (user_id)
			JOIN " . TBL_PREFIX . "issues i USING (issue_id)";
		
		$sqlParams = [];
		$sqlParamsType = "";

		// Add WHERE clause if it exists
		if (!empty($whereArray['query'])) {
			$sql_query .= " WHERE " . $whereArray['query'];

			if (!empty($whereArray['queryParams'])) {
				$sqlParams = $where['queryParams'];
				$sqlParamsType = $where['queryParamsType'];
			}
		}

		$sql_query .= "
			ORDER BY e.date_added desc,tip_hash,tip_issue_number
			LIMIT ".$this->pagination['from'].",".$this->pagination['to'];
	
		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$infoKeys = array(
			'%export.date_added%',
			'%export.brief%',
			'%export.detailed_description%',
			'%export.hash%',
			'%export.issue_number%',
			'%export.tip_number%',
			'%system.class%'
		);
		
		$HTMLList = "";
		foreach($rows as $row){
			$link = 'index.php?module=issues&action=edit&issueID='.$row['issue_id'];
			$infoValues = array(
				date_human_readable($row['date_added'],'date_format_normal_time'),
				string_unclean_value($row['brief']),
				string_unclean_value($row['technical_description']),
				$row['tip_hash'],
				html_add_href($row['number'],$link,'','_blank'),
				$row['tip_issue_number'],
				(($x++ % 2)?'bg-blue':'bg-white')
			);
			$HTMLList .= str_replace( $infoKeys,$infoValues,$htmlListFile );
			unset($infoValues);
		}		
		// Information to replace in template
		$htmlInfo = array(
			'export.list' => $HTMLList,
			'project.name' => $projectInfo['name'],
			'project.model' => $projectInfo['model'],
			'project.model_number' => $projectInfo['model_number'],
			'export.box.projects' => html_select_options( $projects,$selectedProject ),
		);
		// Set the window title
		$Session->title = sprintf($this->lang['administration_window_export_tip'],config_load('application_name'));
		// Parse the file	
		$this->HTML  = html_format( file_load_php('administration_tip'),$this->lang,$htmlInfo );
		unset($htmlInfo);		
		// Audit
		app_audit($this->lang['system_audit_administration_tip_view']);
		return true;
	}
	/**
	 * Get the order we want for columns
	 * @param string Field to order by
	 * @param string Order type [ desc | asc ]
	 * @return string SQL for query 
	 */
	private function GetAuditColumnOrder( $field,$type ){		
		$a = array(
			'date_added'=> array('a.date_added',''),
			'username' 	=> array('u.username',''),
			'module' 		=> array('a.module',''),
			'action' 		=> array('a.action',''),
			'ip_address'=> array('a.ip_address','')
		);
		if( empty( $a[$field][0] ) ){
			$order = 'ORDER BY date_added DESC';
		}else{
			$order = 'ORDER BY '.$a[$field][0].' '.$type;
		}		
		return array($order);
	}
	/**
	* Gets the filters for every column in the header
	*/
	private function JavascriptFiltersData() {
    global $DB_SECURE;
    
    $queries = [
			[
				"query" => "SELECT DISTINCT(user_id) AS id, CONCAT(firstname,' ',lastname) AS name, 'f_username' AS filter_name, 'username' AS header_name 
										FROM " . TBL_PREFIX . "users AS u 
										JOIN " . TBL_PREFIX . "audit AS a USING (user_id) 
										ORDER BY username"
			],
			[
				"query" => "SELECT DISTINCT(module) AS id, module AS name, 'f_module' AS filter_name, 'module' AS header_name 
										FROM " . TBL_PREFIX . "audit 
										ORDER BY module"
			],
			[
				"query" => "SELECT DISTINCT(ip_address) AS id, ip_address AS name, 'f_ip' AS filter_name, 'ip_address' AS header_name 
										FROM " . TBL_PREFIX . "audit 
										ORDER BY module"
			]
    ];

    $filters = '';
    foreach ($queries as $q) {
			$result = $DB_SECURE->query($q['query']);
			$rows = $result->findAll();
			
			if (!empty($rows)) {
				$headerName = $rows[0]['header_name'];
				$filterName = $rows[0]['filter_name'];
				
				$filters .= "filters_headers['" . htmlspecialchars($headerName, ENT_QUOTES, 'UTF-8') . "'] = {\"name\":\"" . htmlspecialchars($filterName, ENT_QUOTES, 'UTF-8') . "\",\"data\":[";
				
				foreach ($rows as $row) {
					$filters .= "[\"" . urlencode($row['id']) . "\",\"" . htmlspecialchars(string_truncate($row['name'], 25), ENT_QUOTES, 'UTF-8') . "\"],";
				}
				
				$filters = rtrim($filters, ',') . "]};\n";
			}
    }

    return $filters;
	}
}
?>