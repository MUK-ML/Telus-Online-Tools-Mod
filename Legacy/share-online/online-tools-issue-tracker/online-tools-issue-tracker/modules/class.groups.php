<?php
/**
* $Id: class.groups.php 202 2013-03-07 22:30:55Z x119808 $
* Class for system groups
*
* This file contains methods for group creation and handling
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
class Groups extends Data{
	/**
	 * 
	 */
	var $HTMLType = array(
		'select' 	=> 'Dropdown Menu',
		'checkbox'	=> 'Checkboxes',
		'text' 		=> 'Input Text',
		'textarea'=> 'Memo',
		'label' 	=> 'Label',
		'date' 		=> 'Date',
	);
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
		$this->lang = file_load_dictionary(array('groups','issues','index','administration'),$preferences['language']);
		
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
	function GetGroup( $groupId,$local=false,$getFields=array() ){
		global $DB,$vars;
		
		$groupId = empty($groupId)?0:$groupId;
		
		if( !$groupId ){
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
			'query' => "SELECT {$fields} FROM " . TBL_PREFIX . "groups WHERE group_id=?",
			'queryParams' => [(int)$groupId],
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
				],
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => $validator->getErrorHtml()));
				html_send_header('index.php?module=groups&action=main');
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignVars(array('lastMessage' => "Internal Server Error"));
			html_send_header('index.php?module=groups&action=main');
			return true;
		}

		// 
		$HTMLList = '';
		
		// Set search condition (if exists)
		$searchFieldArray = app_get_quick_search_secure( $vars['searchtext'],array('name') ); 
		// Query condition
		$whereArray = $searchFieldArray;

		// Get total count
		$this->GetCountSecure( TBL_PREFIX.'groups','group_id',$whereArray );

		// Get pagination
		$page = http_extract_current_page(__FILE__);
		$url = http_site_url().'/'.$page['page_name'].'?'.http_get_query_string().'&action=main&';
		$this->pagination = html_pagination( $vars['page'],$this->rowsPerPage,$this->dataCount,$url );

		// Set query
		$dataQueryArray = [
			'query' => "SELECT g.group_id,g.name as group_name,g.access,g.modules,g.editable,g.prime_list
									FROM ".TBL_PREFIX."groups as g",
			'queryParams' => [],
			'queryParamsType' => ""
		];

		if(!empty($whereArray) && !empty($whereArray['query'])) {
			$dataQueryArray['query'] .= " WHERE " . $whereArray['query'];
			$dataQueryArray['queryParams'] = $whereArray['queryParams'];
			$dataQueryArray['queryParamsType'] = $whereArray['queryParamsType'];
		}

		$dataQueryArray['query'] .= " ORDER BY g.name
			LIMIT ".$this->pagination['from'].",".$this->pagination['to'];

		parent::GetData_secure( $dataQueryArray );

		// 
		if( sizeof($this->data) ){
			$x = 1;
			$htmlListFile = file_load_html( 'groups_list' );
			foreach( $this->data as $key=>$field ){
				//Search modules per group
				$modules = '';
				if( $field['modules']>0 ){
					$sql_query = "
							SELECT m.menu_alias
							FROM " . TBL_PREFIX . "modules as m
							WHERE m.access & ?
							ORDER BY m.menu_alias";

					$sqlParams = [(int)$field['modules']];
					$sqlParamsType = "i";

					$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
					$rows = $result->findAll();
					foreach($rows as $row){
						$modules .= $this->lang[$row['menu_alias']].'<br />';
					}
				}else{
					$modules = $this->lang['group_no_modules'];										
				}
				
				//
				$htmlInfo = array(
					'group.id' 		=> $field['group_id'],
					'group.name' 	=> $field['group_name'],
					'group.modules'	=> $this->lang['group_module_title'].'::'.$modules,
					'group.prime' 	=> ( ($field['prime_list'])?$this->lang['system_yes']:$this->lang['system_no'] ),
					'system.class' 	=> ( ($x++ % 2)?'bg-white':'bg-blue' ),
					'token'			=> $_SESSION['csrf_token'],
				);
				$HTMLList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );				
			}			
		}else{
			$HTMLList = parent::SetNoRecordsFound();
		}
		//
		$this->data = array();
	
		// Information to replace in template
		$htmlInfo = array(
			'group.list' => $HTMLList,
		);
	
		// Set the window title
		$Session->title = $this->lang['group_window_main_title'];		
	
		// Parse the file
		$this->HTML  = html_format( file_load_html( 'groups' ),$this->lang,$htmlInfo );		
		
		unset($htmlInfo);
		
		return true;
	}
	/**
	 * Shows the form for group creation and modification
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
					'id' => 'groupId',
					'fieldName' => 'Group ID',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid Group ID'
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => $validator->getErrorHtml()));
				html_send_header('index.php?module=groups&action=main');
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignVars(array('lastMessage' => "Internal Server Error"));
			html_send_header('index.php?module=groups&action=main');
			return true;
		}
		
		$groupInfo = array();
		$action = ($vars['action']=='add'||$vars['action']=='save')?'save':'modify';
		$access = array(1=>$this->lang['group_select_read_access'],2=>$this->lang['group_select_read_write_access']);	
		
		// We have some id to get the data from the database?
		if( $vars['groupId'] ){
			self::GetGroup($vars['groupId'],true);
			$groupInfo = $this->data;
			
			// Search group projects
			$dataQueryArray = [
				'query' => "SELECT field_id
										FROM ".TBL_PREFIX."issues_index_groups_fields
										WHERE group_id=?",
				'queryParams' => [(int)$groupInfo['group_id']],
				'queryParamsType' => "i"
			];

			parent::GetData_secure( $dataQueryArray );

			if( sizeof($this->data) ){
				$myViewFields = array();
				foreach( $this->data as $key=>$field ){
					$myViewFields[] = $field['field_id'];
				}	
			}
			$this->data = array();
			
			// Search group form fields, this are for the ADD ISSUE form
			$dataQueryArray = [
				'query' => "SELECT field_id,access
										FROM ".TBL_PREFIX."issues_groups_fields
										WHERE group_id=?",
				'queryParams' => [(int)$groupInfo['group_id']],
				'queryParamsType' => "i"
			];

			parent::GetData_secure( $dataQueryArray );

			if( sizeof($this->data) ){
				$myFormFields = array();
				foreach( $this->data as $key=>$field ){
					$myFormFields['ids'][] = $field['field_id'];
					$myFormFields['access'][$field['field_id']] = $field['access'];
				}	
			}
			$this->data = array();
			
			// Search group projects
			$dataQueryArray = [
				'query' => "SELECT project_id
										FROM ".TBL_PREFIX."projects_groups
										WHERE group_id=?",
				'queryParams' => [(int)$groupInfo['group_id']],
				'queryParamsType' => "i"
			];

			parent::GetData_secure( $dataQueryArray );

			if( sizeof($this->data) ){
				$myProjects = array();
				foreach( $this->data as $key=>$field ){
					$myProjects[] = $field['project_id'];
				}	
			}
			$this->data = array();
		}
		// Here we check passed vars or variables to pre-set field values
		parent::SetVars(
			array(
			'groupname'	=> (string)$groupInfo['name'],
			'prime' 		=> (string)$groupInfo['prime_list'],
			'categories'=> (string)$groupInfo['categories'],			
			)
		);		
		// Search modules
		$dataQueryArray = [
			'query' => "SELECT m.module_id,m.name,m.access,m.menu_alias,m.forced
									FROM ".TBL_PREFIX."modules as m
									WHERE m.forced=?
									ORDER BY m.show_order",
			'queryParams' => [0],
			'queryParamsType' => "i"
		];

		parent::GetData_secure( $dataQueryArray );

		if( sizeof($this->data) ){
			$x = 1;
			$HTMLModuleList = '';
			$htmlListFile = file_load_html( 'groups_modules_list' );
			
			foreach( $this->data as $key=>$field ){		
				//
				$htmlInfo = array(
					'module.id' 		=> $field['module_id'],
					'module.name' 	=> $this->lang[$field['menu_alias']],
					'module.access'	=> $field['access'],
					'module.checked'=> ( ( (int)$groupInfo['modules'] & (int)$field['access'] )?'checked':'' ),				
					'system.class' 	=> ( ($x++ % 2)?'bg-white':'bg-blue' )
				);
				$HTMLModuleList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );	
			}			
		}
		$this->data = array();
		
		// Search availabe fields
		$dataQueryArray = [
			'query' => "SELECT f.field_id,f.field_name,f.field_type,f.column_size,f.column_align
									FROM ".TBL_PREFIX."issues_index_fields as f
									ORDER BY f.field_order",
			'queryParams' => [],
			'queryParamsType' => ""
		];

		parent::GetData_secure( $dataQueryArray );

		if( sizeof($this->data) ){
			$x = 1;
			$HTMLAvailableList = '';
			$htmlListFile = file_load_html( 'groups_available_fields_list' );
			
			foreach( $this->data as $key=>$field ){		
				//
				$htmlInfo = array(
					'field.id' 		=> $field['field_id'],
					'field.name' 	=> $this->lang['field_'.$field['field_name']],
					'field.checked'	=> ( ( in_array( $field['field_id'],(array)$myViewFields ) )?'checked':'' ),				
					'system.class' 	=> ( ($x++ % 2)?'bg-white':'bg-blue' ),
				);
				$HTMLAvailableList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );	
			}			
		}		
		$this->data = array();
		
		// Search availabe fields for ADD ISSUE screen
		$dataQueryArray = [
			'query' => "SELECT f.field_id,f.field_name,f.category,f.field_html_type
									FROM ".TBL_PREFIX."issues_available_fields as f
									WHERE show_on_screen=?
									ORDER BY f.tab_order,f.field_order",
			'queryParams' => [1],
			'queryParamsType' => "i"
		];

		parent::GetData_secure( $dataQueryArray );

		if( sizeof($this->data) ){
			$x = 1;
			$HTMLFormList = '';
			$htmlListFile = file_load_html( 'groups_available_form_fields_list' );
			
			foreach( $this->data as $key=>$field ){		
			
				if( $lastCategory != $field['category'] ){					
					//TODO: HTML FILE OR FUNCTION
					if( $x>1 )
						$HTMLFormList .= '</tr>';
					
					$HTMLFormList .= '
					<tr>
						<td colspan="4" class="highlight">'.$this->lang['issues_tab_'.$field['category']].'</td>
					</tr>';
						
					$lastCategory = $field['category'];
				}
				// If label ust show READ option
				$optAccess = $access;
				if( $field['field_html_type']==='label' ){
					//unset($optAccess[2]);
				}				
				//
				$htmlInfo = array(
					'field.id' 			=> $field['field_id'],
					'field.name' 		=> $this->lang['field_'.$field['field_name']],
					'field.type' 		=> $this->HTMLType[$field['field_html_type']],
					'field.checked'		=> ( ( in_array( $field['field_id'],(array)$myFormFields['ids'] ) )?'checked':'' ),
					'field.box.access' 	=> html_select_options( $optAccess,$myFormFields['access'][$field['field_id']] ),				
					'system.class' 		=> ( ($x++ % 2)?'bg-white':'bg-blue' ),
				);
				$HTMLFormList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );	
			}
			$HTMLFormList .= '</tr>';			
		}		
		$this->data = array();
		
		// Search availabe projects
		$dataQueryArray = [
			'query' => "SELECT project_id,name as project_name
									FROM ".TBL_PREFIX."projects
									ORDER BY name",
			'queryParams' => [],
			'queryParamsType' => ""
		];

		parent::GetData_secure( $dataQueryArray );

		if( sizeof($this->data) ){
			$x = 1;
			$HTMLProjectsList = '';
			$htmlListFile = file_load_html( 'groups_projects_list' );
			
			foreach( $this->data as $key=>$field ){
				//
				$htmlInfo = array(
					'project.id' 			=> $field['project_id'],
					'project.name' 		=> $field['project_name'],
					'project.checked'	=> ( ( in_array( $field['project_id'],(array)$myProjects ) )?'checked':'' ),				
					'system.class' 		=> ( ($x++ % 2)?'bg-white':'bg-blue' ),
				);
				$HTMLProjectsList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );	
			}			
		}		
		$this->data = array();
		// Init combos
		
		// Just make un query with all the tables and create combos dinamically		
		$sql_query = "
    SELECT category_id AS id, category_name AS name, 'categories' as combo
    FROM " . TBL_PREFIX . "functional_areas_categories
    ORDER BY category_name";

		$result = $DB_SECURE->query($sql_query);
		$rows = $result->findAll();

		foreach ($rows as $row) {
			${$row['combo']}[$row['id']] = $row['name'];
		}
		
		unset($row);
		
		// Set some hidden inputs
		$hiddens = html_input_hiddens(
			array(
				'action' => $action,
				'groupId' => $vars['groupId'],
				'token'		=> $_SESSION['csrf_token']
			)
		);
		// Information to replace in template
		$htmlInfo = array(
			'group.groupname'			=> $this->default['groupname'],
			'group.prime.yes'			=> ( ($this->default['prime'])?'checked':'' ),
			'group.prime.no'			=> ( (!$this->default['prime'])?'checked':'' ),
			'group.modules'				=> $HTMLModuleList,
			'group.fields.view'		=> $HTMLAvailableList,
			'group.fields.form'		=> $HTMLFormList,
			//'group.projects'			=> $HTMLProjectsList,
			'group.box.categories'=> html_select_options( $categories,$this->default['categories'] ),
				
			// Modify screen
			'group.group_title'	=> $this->data['group_name'],
			
			// Common
			'group.input.hiddens'	=> $hiddens,
			'group.page.title'		=> ( ( $vars['action']=='edit'||$vars['action']=='modify' )?sprintf($this->lang['group_title_modify'],$groupInfo['name']):$this->lang['group_title_add']),			
		);
		
		// Set the window title
		$Session->title = ( $vars['action']=='edit'||$vars['action']=='modify' )?sprintf($this->lang['group_title_modify'],$groupInfo['name']):$this->lang['group_title_add'];
		
		// parse the file
		$template = ($vars['action']=='edit'||$vars['action']=='modify')?'groups_form_add':'groups_form_add';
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
			html_send_header( 'index.php?module=groups&action=main&page='.$vars['page'] );		
			
			return true;
		}

		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);
			
			$allElementsNumeric = function (array $arr) {
				foreach ($arr as $element) {
					if (!is_numeric($element)) {
						return false;
					}
				}
				return true;
			};

			$validationRules = [
				[
					'id' => 'groupId',
					'fieldName' => 'Group ID',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid group ID'
				],
				[
					'id' => 'groupname',
					'fieldName' => 'Group Name',
					'rules' => ['no_script'],
					'errorMessage' => 'Invalid group ID',
					'mandatory' => true
				],
				[
					'id' => 'prime',
					'fieldName' => 'Primes Group Holder',
					'rules' => ['/^(0|1)$/'],
					'errorMessage' => 'Invalid selection. Please select from the available options.',
					'mandatory' => true
				],
				[
					'id' => 'categories',
					'fieldName' => 'Categories',
					'rules' => [$allElementsNumeric],
					'errorMessage' => 'Invalid selection. Please select a option from the dropdown menu.',
					'mandatory' => true
				],
				[
					'id' => 'modules',
					'fieldName' => 'Modules',
					'rules' => [$allElementsNumeric],
					'errorMessage' => 'Invalid selection. Please select a option from the dropdown menu.',
				],
				[
					'id' => 'available',
					'fieldName' => 'Field Available',
					'rules' => [$allElementsNumeric],
					'errorMessage' => 'Invalid selection. Please select a option from the dropdown menu.',
				],
				[
					'id' => 'form_field',
					'fieldName' => 'Fields Access',
					'rules' => [$allElementsNumeric],
					'errorMessage' => 'Invalid selection. Please select a option from the dropdown menu.',
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => $validator->getErrorHtml()));
				html_send_header('index.php?module=groups&action=add');
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignVars(array('lastMessage' => "Internal Server Error"));
			html_send_header('index.php?module=groups&action=add');
			return true;
		}

		$validationKey = $this->validationKey = $vars['formValKey'];
		$finalMessage = '';

		// Check if group exists
		if( !self::CheckIfExists( $vars['action'] ) ){
			self::ShowForm();
			return false;			
		}
		
		// Check if the form was submitted only when saving
		if ( (!$validationKey) || ( $vars['action']=='save' && !Session::CheckSubmit( $validationKey ) ) ){
			html_send_header( 'index.php?module=groups&action=main' );
			exit();
		}else{// Safe to commit the transaction

			// Search mandatory modules
			$dataQueryArray = [
				'query' => "SELECT m.access
										FROM ".TBL_PREFIX."modules as m
										WHERE m.forced=?",
				'queryParams' => [1],
				'queryParamsType' => "i"
			];

			parent::GetData_secure( $dataQueryArray );

			if( sizeof($this->data) ){
				if ( !is_array($vars['modules']) ){
					$vars['modules'] = array();
				}				
				foreach( $this->data as $key=>$field ){				
					$vars['modules'][] = $field['access'];
				}
			}
			$this->data = array();

			// Set global vars 
			$vars['access'] 	= 15;
			$vars['editable'] 	= 1;
			
			// If we want to modify, we set the vars
			if( $vars['action']=='modify' ){
				$this->DBAction = 'modify';
				
				$whereArray = [
					'query' => "group_id=?",
					'queryParams' => [(int)$vars['groupId']],
					'queryParamsType' => "i"
				];
				
				// Get user information
				self::GetGroup($vars['groupId'],true);
				$groupInfo = $this->data; 
				$finalMessage = sprintf( $this->lang['group_message_modified'],$vars['groupname'] );

				unset($groupInfo);			
			}else{
				$this->DBAction = 'save';
				
				$finalMessage = sprintf( $this->lang['group_message_saved'],$vars['groupname'] );
			}

			// Set data to save/modify!
			$this->data = array(
				'name' 		=> (string)trim($vars['groupname']),
				'access' 	=> (int)$vars['access'],
				'modules' 	=> (int)array_sum($vars['modules']),
				'editable' 	=> (int)$vars['editable'],
				'prime_list'=> (int)$vars['prime'],
				'categories'=> implode(';',$vars['categories'])
			);	
			parent::SaveData_secure( TBL_PREFIX.'groups',$whereArray );
			
			// Get Group ID
			$groupId = ($vars['action']=='modify')?$vars['groupId']:$this->lastId;
			
			// Delete previous fields
			$sql_query = "
				DELETE FROM " . TBL_PREFIX . "issues_index_groups_fields 
				WHERE group_id = ?";

			$sqlParams = [(int)$groupId];
			$sqlParamsType = "i";

			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			// Save available fields
			if(!empty($vars['available']) && count($vars['available'])>0 ){
				$x = 1;
				foreach( $vars['available'] as $field ){
					// 
					$available[] = array(
						'field_id' 		=> (int)$field,	
						'group_id' 		=> (int)$groupId,
						'field_order' 	=> $x++,					
					);
				}
				// Make a database multi insert
				parent::MultiInsert( TBL_PREFIX.'issues_index_groups_fields',$available );
				$available = array();
			}

			// Delete previous fields
			$sql_query = "
				DELETE FROM " . TBL_PREFIX . "issues_index_groups_fields 
				WHERE group_id = ?";

			$sqlParams = [(int)$groupId];
			$sqlParamsType = "i";

			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			// Save available fields for ADD ISSUE form
			if( count($vars['form_field'])>0 ){
				$available = array();
				$x = 1;
				foreach( $vars['form_field'] as $key => $field ){
					// 
					$available[] = array(
						'field_id' 	=> (int)$field,	
						'group_id' 	=> (int)$groupId,
						'access' 	=> $vars['form_field_access_'.$field],					
					);
				}
				// Make a database multi insert
				parent::MultiInsert( TBL_PREFIX.'issues_groups_fields',$available );
				$available = array();
			}		
		}		
		$Session->AssignVars( array('lastMessage'=>$finalMessage) );
		// Audit
		app_audit($this->lang['system_audit_groups_updated']);
		
		html_send_header( 'index.php?module=groups&action=main&page='.$vars['page'] );		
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

			html_send_header( 'index.php?module=groups&action=main&page='.$vars['page'] );		
			return true;
		}

		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);

			$validationRules = [
				[
					'id' => 'groupId',
					'rules' => ['numeric']
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => $validator->getErrorHtml()));
				html_send_header('index.php?module=groups&action=main');
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignVars(array('lastMessage' => "Internal Server Error"));
			html_send_header('index.php?module=groups&action=main');
			return true;
		}

		$where = '';
		$finalMessage = '';
 
		// Prevent admin user deletion
		if( $vars['groupId']==='1' ){
			$this->message = $this->lang['group_error_admin_delete'];
			self::ShowMain();
			return false;
		}
		
		// validate HTTP post data, if we get an error show previous page
		if ( !parent::Validate( array(
			array('groupId'	,'n','group_error_group_id'),
		) ) ){
			self::ShowMain();
			return false;
		}
		
		// Validate if there is no related data
		$sql_query = "
			SELECT user_id 
			FROM " . TBL_PREFIX . "users 
			WHERE group_id = ?";

		$sqlParams = [(int)$vars['groupId']];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);

		if ($result->getAffectedRows() > 0) {
			$this->message = $this->lang['group_error_related_issues'];
			self::ShowMain();
			return false;
		}

		self::GetGroup($vars['groupId'],true);
		$groupInfo = $this->data;		
		
		// Delete the group and dependencies
		$sql_query1 = "
		DELETE FROM " . TBL_PREFIX . "projects_groups
		WHERE group_id = ?";

		// Delete from issues_index_groups_fields
		$sql_query2 = "
		DELETE FROM " . TBL_PREFIX . "issues_index_groups_fields
		WHERE group_id = ?";

		// Delete from groups
		$sql_query3 = "
		DELETE FROM " . TBL_PREFIX . "groups
		WHERE group_id = ?";

		$sqlParams = [(int)$groupInfo['group_id']];
		$sqlParamsType = "i";

		$DB_SECURE->query($sql_query1, $sqlParams, $sqlParamsType);
		$DB_SECURE->query($sql_query2, $sqlParams, $sqlParamsType);
		$DB_SECURE->query($sql_query3, $sqlParams, $sqlParamsType);

		$finalMessage = sprintf($this->lang['group_message_deleted'],$groupInfo['name']);

		$Session->AssignVars( array('lastMessage'=>$finalMessage) );
		
		// Audit
		app_audit($this->lang['system_audit_groups_deleted']);
		
		html_send_header( 'index.php?module=groups&action=main&page='.$vars['page'] );		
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
		// Database field,HHTP post field,Message
		$validate = array(
			array( 'name','groupname','group_error_name_exists'),
		); 
		
		foreach( $validate as $rec => $properties ){		
			$sql_query = "
					SELECT group_id, " . $properties[0] . "
					FROM " . TBL_PREFIX . "groups
					WHERE " . $properties[0] . " = ?";

			$sqlParams = [trim($vars[$properties[1]])];
			$sqlParamsType = "s"; // Assuming the value is a string, change if necessary

			$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			$row = $result->findOne();

			if( $type=='save' || $type=='add' ){
				if(  strtolower(trim($row[$properties[0]]))==strtolower(trim($vars[$properties[1]])) ){
					$this->message = $this->lang[$properties[2]];
					return false;
				}
			}elseif( $type=='modify' || $type=='edit' ){
				if( strtolower(trim($row[$properties[0]]))==strtolower(trim($vars[$properties[1]])) && $vars['groupId']!=$row['group_id'] ){
					$this->message = $this->lang[$properties[2]];
					return false;
				}
			}
		}
		return true;
	}
}
?>