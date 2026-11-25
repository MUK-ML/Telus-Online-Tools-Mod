<?php
/**
* $Id: class.issues.php 254 2020-06-01 23:19:29Z x119808 $
* Issues module
* 
* Handles the submission of issues and the views related to them.
*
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
* @package		IssuesTracker
* @subpackage	Modules
*/
class Issues extends Data{
	var $history = array();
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
		$this->lang = file_load_dictionary(array('issues'),$preferences['language']);
		
		// Check permission
		//TODO: New permissions with add,modify and delete options
		//app_check_permission( $_SESSION['groupId'],$this->module,$this->action );

		// Get the action to execute
		switch( $this->action ){
			case('add'):
			case('edit'):
				$this->AddIssue();
			break;
			case('save'):
			case('modify'):
				$this->Save();
			break;	
			case('delete'):
				$this->Delete();
			break;
			case('indexinfo'):
				$this->GetIssue();
			break;
			case('upload'):				
				$this->Upload();
			break;				
			default:
				//trigger_error("There is no action defined, please contact the System Administrator", E_USER_ERROR);
			break;
		}
	}
	/**
	 * Show the form for issues submission or modification
	 * @returns bool
	 */
	private function AddIssue(){
		global $DB_SECURE,$Session,$vars;

		ini_set("post_max_size", "200M");
		ini_set("upload_max_filesize", "200M");
		ini_set("memory_limit", -1 );	

		#generate new CSRF token
		create_csrf_token();
		
		$issueInfo = array();

		$hideNextButton = true;
		$hidePdfButton = true;
		$hideSaveButton = false;
		$isOwner = true;
		
		// Logged in user
		$userInfo = app_get_user( $_SESSION['userId'] );
		// Get user's group
		$groupCategories = 0;
		$sql_query = "
			SELECT categories
			FROM " . TBL_PREFIX . "groups AS g
			JOIN " . TBL_PREFIX . "users AS u USING (group_id)
			WHERE user_id = ?";

		$sqlParams = [(int)$_SESSION['userId']];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$row = $result->findOne();

		if( !empty($row['categories']) ){
			$groupCategories = str_replace(';',',',$row['categories']);
		}

		
		
		// We have some id to get the data from the database?
		if( $vars['issueID'] ){		
			self::GetIssue(true);
			$issueInfo = $this->data;

			// Check project permission
			if ( !app_check_project_permission((int)$issueInfo['project_id'],$_SESSION['userId'],false) ){
				unset($issueInfo);
			}
			// Really exists?
			if( !$issueInfo['issue_id'] ){		
				$Session->AssignVars( array('lastMessage'=>$this->lang['issues_error_id_doesnt_exists']) );
				html_send_header( 'index.php?project='.$_SESSION['lastProject'] );
				exit();
			}
			// Lock Issue
			$locked = app_issues_locking('lock',$issueInfo['issue_id'],$_SESSION['userId'],$this);
			
			// Hide Save and Next Button?
			$hideNextButton = ($locked)?true:false;
			$hideSaveButton = ($locked)?true:false;
			$hidePdfButton = ($locked)?true:false;
		}		
		
		// Here we check passed vars or variables to pre-set field values
		parent::SetVars(
			array(
				'mb_brands'				=> $this->data['mb_brands'],
				'brief' 							=> string_clean_value( $this->data['brief'] ),	
				'project_id' 					=> $this->data['project_id'],
				'prl' 								=> $this->data['prl'],
				'found_phase_id' 			=> $this->data['found_phase_id'],
				'found_sw_version' 		=> $this->data['found_sw_version'],
				'band_id' 						=> $this->data['band_id'],
				'impact_category_id' 	=> $this->data['impact_category_id'],
				'technical_probability'	=> $this->data['technical_probability'],
				'test_case' 						=> $this->data['test_case'],
				'oem_id' 								=> $this->data['oem_id'],
				'technology_id' 				=> $this->data['technology_id'],
				'found_hw_version' 			=> $this->data['found_hw_version'],
				'functional_area_id' 		=> $this->data['functional_area_id'],
				'carrier_id' 						=> $this->data['carrier_id'],
				'technical_impact' 			=> $this->data['technical_impact'],
				'date_discovered' 			=> (empty($this->data['date_discovered'])?'':date(config_load('date_format_normal'),$this->data['date_discovered'])),
				'group_id' 							=> $this->data['group_id'],
				'category_id' 					=> $this->data['category_id'],
				'technical_description' => ($this->data['technical_description']),
				'client_impact_description' => ($this->data['client_impact_description']),
				'potential_workaround' 			=> ($this->data['potential_workaround']),
				'likelihood_comments' 			=> ($this->data['likelihood_comments']),
				'vendor_comments' 					=> ($this->data['vendor_comments']),
				'telus_impact_description' 	=> ($this->data['telus_impact_description']),
				'reporter_comments' 				=> ($this->data['reporter_comments']),
				'telus_actions' 						=> ($this->data['telus_actions']),
				'isv_actions' 							=> ($this->data['isv_actions']),
				'oem_actions' 							=> ($this->data['oem_actions']),
				'telus_bussiness_impact' 		=> $this->data['telus_bussiness_impact'],
				'oem_commit_fix_date' 			=> (empty($this->data['oem_commit_fix_date'])?'':date(config_load('date_format_normal'),$this->data['oem_commit_fix_date'])),
				'priority' 									=> $this->data['priority'],			
				'status_id' 								=> $this->data['status_id'],
				'status_internal' 							=> $this->data['status_internal'],
				'fixed_sw_version' 					=> $this->data['fixed_sw_version'],
				'fixed_hw_version' 					=> $this->data['fixed_hw_version'],
				'likelihood_id' 						=> $this->data['likelihood_id'],
				'bounced_id' 								=> $this->data['bounced_id'],
				'date_closed' 							=> (empty($this->data['date_closed'])?'':date(config_load('date_format_normal'),$this->data['date_closed'])),
				'future_fix' 								=> $this->data['future_fix'],
				'fixed_phase_id' 						=> $this->data['fixed_phase_id'],
				'technical_total_impact' 		=> $this->data['technical_total_impact'],
				'still_phase_id' 						=> $this->data['still_phase_id'],
				'still_sw_version' 					=> $this->data['still_sw_version'],
				'submitter' 								=> $this->data['full_name'],
				'reported_by' 							=> $this->data['reported_by'],
				'waived_by' 								=> $this->data['waived_by'],
				'waived_phase_id' 					=> $this->data['waived_phase_id'],
				'delete_comments' 					=> $this->data['delete_comments'],
			)
		);	
		// Init combos
		$projects 		= array(0=>$this->lang['issues_select_project']);
		//$phases 			= array(0=>$this->lang['issues_select_phase']);
		//$bands 				= array(0=>$this->lang['issues_select_band']);
		$impacts 			= array(0=>$this->lang['issues_select_impact_category']);
		$techprob 		= array(0=>$this->lang['issues_select_technical_probability']);
		$oems 				= array(0=>$this->lang['issues_select_oems']);
		$technologies = array(0=>$this->lang['issues_select_technologies']);
		//$areas 				= array(0=>$this->lang['issues_select_areas']);
		//$carriers 		= array(0=>$this->lang['issues_select_carrier']);
		$techimpact 	= array(0=>$this->lang['issues_select_technical_impact']);
		$categories 	= array(0=>$this->lang['issues_select_category']);
		$futurefix 		= array(0=>$this->lang['issues_select_future_fix_no'],1=>$this->lang['issues_select_future_fix_yes']);
		
		if ($vars['issueID']) {
			// Prepare selected brands
			$selected_brands_array = empty($issueInfo['mb_brands']) ? [0] : array_map('intval', explode(';', $issueInfo['mb_brands']));
			
			// Get Project's selected brands
			$sql_query1 = "
				SELECT mb_brands
				FROM " . TBL_PREFIX . "projects
				WHERE project_id = ?";
			
			$sqlParams1 = [(int)$this->data['project_id']];
			$sqlParamsType1 = "i";
			
			$result = $DB_SECURE->query($sql_query1, $sqlParams1, $sqlParamsType1);
			$row = $result->findOne();
			
			if (empty($row['mb_brands'])) {
				$project_brands_array = [0];
			} else {
				$project_brands_array = array_map('intval', explode(';', $row['mb_brands']));
				$selected_brands_array = array_merge($selected_brands_array, $project_brands_array);
			}
		} else {
				$selected_brands_array = [0];
				$project_brands_array = [];
		}
		
		// Prepare the query for brands
		$sql_query2 = "
			SELECT brand_id AS id, brand_name AS name, 'brands' AS combo
			FROM " . TBL_PREFIX . "info_brands
			WHERE (enabled = 1 OR brand_id IN (" . 
			implode(',', array_fill(0, count($selected_brands_array), '?')) . "))";
		
		if (!empty($project_brands_array)) {
			$sql_query2 .= " AND brand_id IN (" . 
			implode(',', array_fill(0, count($project_brands_array), '?')) . ")";
		}
		
		$sql_query2 .= " ORDER BY combo, name";
		
		$sqlParams2 = array_merge($selected_brands_array, $project_brands_array);
		$sqlParamsType2 = str_repeat('i', count($sqlParams2));
		
		$result = $DB_SECURE->query($sql_query2, $sqlParams2, $sqlParamsType2);
		$rows = $result->findAll();
		
		$brands = [];
		foreach ($rows as $row) {
			${$row['combo']}[$row['id']] = $row['name']; 
		}

		if (is_array($brands)) {
			ksort($brands);
		}
		
		// For modification
		$telusimpact 	= array(0=>$this->lang['issues_select_telus_impact']);
		//$telusstatus 	= array(0=>$this->lang['issues_select_telus_status']);
		$likelihood 	= array(0=>$this->lang['issues_select_likelihood_occur']);
		
		//$projects = array_merge($projects,app_get_user_projects( $_SESSION['userId'] ));
		$projects = app_get_user_projects( $_SESSION['userId'] );
		
		// Just make un query with all the tables and create combos dinamically	
		if($groupCategories !== 0) {
			$categoryIds = array_map('intval', explode(',', $groupCategories));
			$placeholdersGroupCategories = implode(',', array_fill(0, count($categoryIds), '?'));
			$queryParams = $categoryIds;
			$queryParamsType = str_repeat('i', count($categoryIds));
		} else {
			$placeholdersGroupCategories = "?";
			$queryParams = [0];
			$queryParamsType = "i";
		}

		$whereImpactChangesArray =$this->PreventImpactChange();

		if(!empty($whereImpactChangesArray['queryParams'])) {
			$queryParams = array_merge($queryParams, $whereImpactChangesArray['queryParams']);
			$queryParamsType .= $whereImpactChangesArray['queryParamsType'];
		}

		$sql_query = "
			( SELECT p.phase_id AS id,p.name AS name,'phases' AS combo
			FROM ".TBL_PREFIX."phases AS p
			ORDER BY p.phase_order )
			UNION ALL 
			( SELECT b.band_id AS id,b.name AS name,'bands' AS combo
			FROM ".TBL_PREFIX."bands AS b
			ORDER BY b.name )
			UNION ALL
			( SELECT c.impact_category_id AS id,c.name AS name,'impacts' as combo
			FROM ".TBL_PREFIX."impact_categories AS c
			ORDER BY c.name )
			UNION ALL
			( SELECT t.technical_prob_id AS id,t.name AS name,'techprob' as combo
			FROM ".TBL_PREFIX."technical_probability AS t
			ORDER BY t.internalorder )
			UNION ALL
			( SELECT o.oem_id AS id,o.name AS name,'oems' as combo
			FROM ".TBL_PREFIX."oems AS o
			ORDER BY o.name )
			UNION ALL
			( SELECT t.technology_id AS id,t.name AS name,'technologies' as combo
			FROM ".TBL_PREFIX."technologies AS t
			ORDER BY t.name )
			UNION ALL
			( SELECT f.functional_area_id AS id,CONCAT(f.name,' - ',f.description) AS name,'areas' as combo
			FROM ".TBL_PREFIX."functional_areas AS f
			WHERE disabled=0
			ORDER BY f.name )
			UNION ALL
			( SELECT c.carrier_id AS id,c.name AS name,'carriers' as combo
			FROM ".TBL_PREFIX."carriers AS c
			ORDER BY c.name )
			UNION ALL
			( SELECT t.technical_impact_id AS id,t.name AS name,'techimpact' as combo
			FROM ".TBL_PREFIX."technical_impact AS t
			". $whereImpactChangesArray['query'] ."
			ORDER BY t.internalorder )
			UNION ALL
			( SELECT c.category_id AS id,c.category_name  AS name,'categories' as combo
			FROM ".TBL_PREFIX."functional_areas_categories AS c
			WHERE c.category_id IN ($placeholdersGroupCategories)
			ORDER BY c.category_name )
			UNION ALL
			( SELECT t.telus_impact_id AS id,t.name AS name,'telusimpact' as combo
			FROM ".TBL_PREFIX."telus_impact AS t
			ORDER BY t.internalorder )
			UNION ALL
			( SELECT t.status_id AS id,t.name AS name,'telusstatus' as combo
			FROM ".TBL_PREFIX."telus_status AS t 
			ORDER BY t.status_order, t.name LIMIT 50)
			UNION ALL
			( SELECT t.likelihood_id AS id,t.name AS name,'likelihood' as combo
			FROM ".TBL_PREFIX."likelihood AS t
			ORDER BY t.internalorder )
			UNION ALL
			( SELECT t.bounced_id AS id,t.name AS name,'bounced' as combo
			FROM ".TBL_PREFIX."bounced AS t
			ORDER BY t.internalorder )";

		$result = $DB_SECURE->query($sql_query, $queryParams, $queryParamsType);
		$rows = $result->findAll();

		foreach($rows as $row){			
			${$row['combo']}[$row['id']] = $row['name']; 
		}
		unset($row);
		
		// Create special phases combo
		$sql = $DB_SECURE->query("
			SELECT p.phase_id AS id,p.name
				,c.phase_category_id,c.category_name,c.phase_category_order,p.custom_order
			FROM ".TBL_PREFIX."phases as p JOIN phases_categories as c ON (c.phase_category_id=p.phase_category_id)
			ORDER BY p.phase_category_id,phase_order		
		");		
		unset($phases);
		$rows = $sql->findAll();
		foreach($rows as $row){
			$phases[] = array( $row['phase_category_id'],$row['category_name'],$row['id'],$row['name'] );
			if( (int)$issueInfo['found_phase_id']>0 ){
				if( (int)$issueInfo['found_phase_custom_order'] < (int)$row['custom_order'] ){
					$phases_still[] = array( $row['phase_category_id'],$row['category_name'],$row['id'],$row['name'] );
				}
			}			
		}

		// NEW VERSION FOR DYNAMIC FIELDS
		$sql_query = "
			SELECT gf.access,
				f.field_id, f.field_name, f.field_html_type, f.http_field_name, f.is_required, f.category,
				f.max_length, f.min_length, f.special_validation_mask, f.field_order,
				f.display_on, f.read_only_on_edit, f.enable_timestamp, f.subtitle
			FROM " . TBL_PREFIX . "issues_groups_fields AS gf
			JOIN " . TBL_PREFIX . "issues_available_fields AS f USING (field_id)
			WHERE gf.group_id=?
				AND f.show_on_screen=?
				AND f.display_on " . (($vars['action'] == 'edit' || $vars['action'] == 'modify') ? '>=' : '=') . " ?
			ORDER BY tab_order, field_order";

		$sqlParams = [
			(int)$_SESSION['groupId'],
			1,
			1
		];
		$sqlParamsType = "iii";

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$x = 1;
		$j = 0;
		$y = 0;
		foreach($rows as $row){
			if( $lastCategory != $row['category'] ){
				if( $x>1 ){
					$html .= app_html_issues_close_tab();
					$y=0;
				}
				$text = ( empty($this->lang['issues_tab_'.$row['category']]) ? 'issues_tab_'.$row['category'] : $this->lang['issues_tab_'.$row['category']] );
				$html .= app_html_issues_open_tab( $text,$j++ );
				$lastCategory = $row['category'];				
			}
			// Has subtitle?
			if( $lastSubtitle != $row['subtitle'] && !empty($row['subtitle'])){
				$html .= '<tr><td class="issues-subtitle" colspan="2">{'.$row['subtitle'].'}</td></tr>';
				$lastSubtitle = $row['subtitle'];
			}
			// If locked, we set ALL fields to READ ONLY mode
			if( $locked ){
				$row['field_html_type'] = 'label';					
			}else{
				// Check access (read/write)
				// If only read access, force to label
				// Edit or read for textareas?
				if( $row['access']<2 ){
					$row['field_html_type'] = 'label';						
				}else{
					// Are we on edition mode? Force read only fields
					if( ($vars['action']=='edit' || $vars['action']=='modify') && $row['read_only_on_edit']==1 ){
						$row['field_html_type'] = 'label';					
					}				
					if ( $row['field_html_type'] =='textarea' ){
						$this->default[$row['field_name']] = string_br2nl( $this->default[$row['field_name']] );
					}
				}
			}	
			// Create field
			$properties = array(
				'name' 			=> $row['http_field_name'],
				'type' 			=> $row['field_html_type'],
				'required' 	=> $row['is_required'],
				'maxlength' => $row['max_length'],
				'minlength' => $row['min_length'],
				'mask' 			=> $row['special_validation_mask'],
				'columns' 	=> $row['columns'],
				'timestamp' => $row['enable_timestamp'],
			);
			$class = ($y%2)?'bg-white':'bg-blue';
			$html .= app_create_html_field( $properties,$this->lang,$class );
			$x++;
			$y++;
		}		
		$html .= app_html_issues_close_tab();
		
		// If we are adding we clean up the combos that are auto populate
		if( $vars['action']=='add' || $vars['action']=='save' ){
			$areas = array(0=>$this->lang['issues_select_areas']);
			$oems = array(0=>$this->lang['issues_select_oems']);
		}
		// Check extra validation for fields
		$this->default['project_id'] = empty($this->default['project_id'])?$_SESSION['lastProject']:$this->default['project_id'];
		$this->default['date_discovered'] = empty($this->default['date_discovered'])?date('d/m/Y'):$this->default['date_discovered'];
		$this->default['reported_by'] = empty($this->default['reported_by'])?$userInfo['firstname'].' '.$userInfo['lastname']:$this->default['reported_by'];		
		//Sorting
		asort($areas);
		//asort($phases);
		asort($carriers);
		asort($bands);
		// Previous and Next links
		list($previousLink,$nextLink,$nextIssue,$previousIssue) = self::GetNextPrevious( $issueInfo['project_id'],$vars['issueID'],urldecode($vars['searchtext']) );		
		// Set some hidden inputs
		$_hidden_fields_arr = array(
				'issueID' => $vars['issueID'],
				'functionalSelectedId' => $this->default['functional_area_id'],
				'oemSelectedId' 		=> $this->default['oem_id'],
				'svFoundSelectedId' => $this->default['found_phase_id'],
				'svStillSelectedId' => $this->default['found_phase_id'],
				'projectIdModify' 	=> $this->default['project_id'],
				'saveAction' 				=> 0,
				'nextIssue' 				=> $nextIssue,
				'previousIssue' 		=> $previousIssue,
				/*'nextIssue' 				=> $previousIssue,
				'previousIssue' 		=> $nextIssue,*/
				'order' 			=> $vars['order'],
				'order_type'	=> $vars['order_type'],
				'recent'			=> $vars['recent'],				
				'searchtext'	=> urlencode($vars['searchtext']),
				'tab_reset'	=> (($this->action=='add')?1:0),
				'current_SID'	=> session_id(),
				'token'					=> $_SESSION['csrf_token'], 
			);
		//if we already have an issue id, we put project_id as hidden value
		if ($vars['issueID'] != null) {
			$_hidden_fields_arr['project_id'] = $issueInfo['project_id'];
		}
			
		$hiddens = html_input_hiddens(
			$_hidden_fields_arr
		);

		// Create hiddens for filters
		$filters = app_issues_filter_conditions(null,false);
		foreach( $filters as $name){
			foreach( $vars[$name] as $value ){
				$hiddens .= "<input type=\"hidden\" id=\"".$name."\"  name=\"".$name."[]\" value=\"".$value."\" />\n";
			}
		}
		// Add hidden field contains mb_brands info for each project
		$sql = $DB_SECURE->query("
			SELECT project_id,mb_brands
			FROM ".TBL_PREFIX."projects		
		");
		$rows = $sql->findAll();
		foreach($rows as $row){
			$project_brands .= $row['project_id'].'::'.$row['mb_brands'].',';
		}
		$hiddens .= "<input type=\"hidden\" id=\"project_brands\"  name=\"project_brands\" value=\"".$project_brands."\" />\n";
		// Set export URL
		$extra = '&issueID='.$vars['issueID'];
		$exportUrl = http_site_url(false,true).'?module=export&action=pdf'.app_get_vars(array('issueID'));
		// Information to replace in template
		$htmlInfo = array(
			'issues.fields'							=> $html,
			'issues.box.project_id' 		=> html_select_options( $projects,$this->default['project_id'] ),			
			'issues.box.found_phase_id' => html_select_options_group( $phases,$this->default['found_phase_id'],$this->lang['issues_select_phase'] ),
			'issues.box.still_phase_id' => html_select_options_group( $phases_still,$this->default['still_phase_id'],$this->lang['issues_select_phase'] ),			
			'issues.box.band_id' 				=> html_select_options( $bands,$this->default['band_id'],$this->lang['issues_select_band'] ),
			'issues.box.impact_category_id' 	=> html_select_options( $impacts,$this->default['impact_category_id'] ),
			'issues.checkbox.mb_brands' 	=> html_checkbox_options($brands,$this->default['mb_brands'],"brand[]",true),
			'issues.mb_brands' 	=> html_checkbox_options($brands,$this->default['mb_brands'],"brand[]",true,true),
			'issues.box.technical_probability'=> html_select_options( $techprob,$this->default['technical_probability'] ),
			'issues.box.oem_id'							=> html_select_options( $oems,$this->default['oem_id'] ),
			'issues.box.technology_id'			=> html_select_options( $technologies,$this->default['technology_id'] ),
			'issues.box.functional_area_id'	=> html_select_options( $areas,$this->default['functional_area_id'],$this->lang['issues_select_areas'] ),
			'issues.box.carrier_id'					=> html_select_options( $carriers,$this->default['carrier_id'],$this->lang['issues_select_carrier'] ),
			'issues.box.technical_impact'		=> html_select_options( $techimpact,$this->default['technical_impact'] ),
			'issues.box.group_id'						=> html_select_options( $groups,$this->default['group_id'] ),
			'issues.box.category_id'				=> html_select_options( $categories,$this->default['category_id'] ),
			'issues.brief' 									=> $this->default['brief'],
			'issues.prl' 										=> $this->default['prl'],
			'issues.found_sw_version' 			=> $this->default['found_sw_version'],
			'issues.test_case' 							=> $this->default['test_case'],
			'issues.found_hw' 							=> $this->default['found_hw'],
			'issues.date_discovered'				=> $this->default['date_discovered'],
			'issues.client_impact'					=> $this->default['client_impact'],
			'issues.potential_workaround'		=> $this->default['potential_workaround'],
			'issues.vendor_comments'				=> $this->default['vendor_comments'],
			'issues.still_sw_version'				=> (empty($issueInfo['still_sw_version'])?'':$issueInfo['still_sw_version']),
			'issues.technical_total_impact'	=> $this->default['technical_total_impact'],		
			'issues.technical_description'	=> ( $this->default['technical_description'] ),
			'issues.reporter_comments'			=> ( $this->default['reporter_comments'] ),
			'issues.likelihood_comments'		=> ( $this->default['likelihood_comments'] ),
			'issues.submitter'							=> ( $this->default['submitter'] ),
			'issues.reported_by'						=> ( $this->default['reported_by'] ),
			'issues.found_hw_version'				=> ( $this->default['found_hw_version'] ),
		
			// Modify screen
			'issues.id'	=> $vars['issueID'],
			'issues.box.telus_bussiness_impact'	=> html_select_options( $telusimpact,$this->default['telus_bussiness_impact'] ),
			'issues.box.status_id'				=> html_select_options( $telusstatus,$this->default['status_id'] ),
			'issues.checkbox.status_internal'		=> ($this->default['status_internal']==1?'checked':''),
			'issues.box.fixed_phase_id'		=> html_select_options_group( $phases,$this->default['fixed_phase_id'],$this->lang['issues_select_phase'] ),
			'issues.box.waived_phase_id' => html_select_options_group( $phases,$this->default['waived_phase_id'],$this->lang['issues_select_phase'] ),
			'issues.box.likelihood_id'		=> html_select_options( $likelihood,$this->default['likelihood_id'] ),
			'issues.box.bounced_id'				=> html_select_options( $bounced,$this->default['bounced_id'] ),
			'issues.box.future_fix'				=> html_select_options( $futurefix,$this->default['future_fix'] ),
			'issues.oem_commit_fix_date' 	=> $this->default['oem_commit_fix_date'],
			'issues.priority' 						=> $this->default['priority'],
			'issues.oem_commit_fix_date' 	=> $this->default['oem_commit_fix_date'],
			'issues.telus_priority'				=> $this->default['priority'],
			'issues.fixed_sw_version'			=> (empty($this->default['fixed_sw_version'])?'':$this->default['fixed_sw_version']),
			'issues.fixed_hw_version'			=> $this->default['fixed_hw_version'],
			'issues.date_closed'					=> (empty($this->default['date_closed'])?'':$this->default['date_closed']),
			'issues.telus_impact_description' 	=> htmlspecialchars($this->default['telus_impact_description'], ENT_QUOTES, 'UTF-8'),
			'issues.delete_comments' 			=> $this->default['delete_comments'],
			'issues.telus_actions' 				=> $this->default['telus_actions'],
			'issues.isv_actions' 					=> $this->default['isv_actions'],
			'issues.oem_actions' 					=> $this->default['oem_actions'],
			'issues.client_impact_description' 	=> $this->default['client_impact_description'],
			'issues.issues_comments' 			=> $this->default['issues_comments'],
			'issues.submitter_name'				=> $this->default['submitter'],
			'issues.waived_by'						=> $this->default['waived_by'],
			'issues.export.url'						=> $exportUrl,
			
			// For combo box in read mode only
			'issues.project_id'					=>	$issueInfo['project_name'],
			'issues.project_name_info'	=>	(( $issueInfo['project_name'] )?'Project: '.$issueInfo['project_name']:'Select project from dropdown'),
			'issues.oem_id'							=>	$issueInfo['oem_name'],
			'issues.group_id'						=>	$issueInfo['group_name'],
			'issues.category_id'				=>	$issueInfo['category_name'],
			'issues.functional_area_id'	=>	$issueInfo['functional_area_name'],
			'issues.found_phase_id'			=>	$issueInfo['found_phase_name'],
			'issues.still_phase_id'			=>	(empty($issueInfo['still_phase_name'])?'':$issueInfo['still_phase_name']),
			'issues.waived_phase_id'		=>	(empty($issueInfo['waived_phase_name'])?'':$issueInfo['waived_phase_name']),
			'issues.technology_id'			=>	$issueInfo['technology_name'],
			'issues.band_id'						=>	$issueInfo['band_name'],
			'issues.carrier_id'					=>	$issueInfo['carrier_name'],
			'issues.technical_impact'		=>	$issueInfo['technical_impact_name'],
			'issues.technical_probability'	=>	$issueInfo['technical_impact_name'],
			'issues.telus_bussiness_impact'	=>	$issueInfo['technical_probability_name'],
			'issues.future_fix'				=> ( ( $issueInfo['future_fix']==='0' )?'NO':'YES' ),
			'issues.fixed_phase_id'		=> (empty($issueInfo['fixed_phase_name'])?'':$issueInfo['fixed_phase_name']),
			'issues.status_id' 				=> $issueInfo['status_name'],
		
			'issues.input.hiddens'	=> $hiddens,
		
			'issues.number'					=> $issueInfo['number'],
			'issues.action'					=> ( $vars['action']=='edit' || $vars['action']=='modify' )?'modify':'save',
			'issues.form.title'			=> ( ( $vars['action']=='edit' || $vars['action']=='modify' )?sprintf($this->lang['issues_title_modify'],$issueInfo['number'],htmlspecialchars($issueInfo['brief'])):$this->lang['issues_form']),
			
			'issues.links.previous'	=> $previousLink,
			'issues.links.next'			=> $nextLink,
			'issues.button.next.hide'		=> ($hideNextButton)?'hide':'',
			'issues.button.pdf.hide'		=> ($hidePdfButton)?'hide':'',
			'issues.button.save.hide'		=> ($hideSaveButton)?'hide':'',
		
			'issues.user_timestamp' => sprintf($this->lang['issues_timestamp_format'],$_SESSION['fullName'],date_human_readable(time(),'date_format_normal')),
			// Javascript
			'issues.js.version' => (string)filemtime(__DIR__.'/../templates/original/javascript/issues.telus'),
			'issues.js.autopopulate'	=> self::GetJavascriptHeader(
				$issueInfo['functional_area_id'] ?? null,
				!empty($issueInfo['issue_id']) ? array((int)$issueInfo['project_id']) : array_keys($projects)
			),
			'issues.reported_by_tokens'	=> self::GetReportedByUsers(),
				
			//History
			'issues.history' => $issueInfo['history'],
			'tab.history.hide' => ( $vars['action']=='edit' || $vars['action']=='modify' )?'':'hide',
			
		);
		// Set the window title
		$Session->title = ( $vars['action']=='edit' )?sprintf($this->lang['issues_title_modify'],$issueInfo['number'],''):'Add issue';
		
		// Set the last project view, so we can parse it and add it to the menu button
		$this->extraQueryString = array();
		$this->extraQueryString['index'] = '&project='.$_SESSION['lastProject'];
		$this->extraQueryString['index'] .= '&'.http_get_query_string(array('module','project','issueID'));
		
		// parse the file
		$template = ($vars['action']=='edit')?'issues_form_add':'issues_form_add';
		$this->HTML  =& html_format( file_load_html( $template ),$this->lang,$htmlInfo,false );
		return true;
	}
	/**
	 * Save issues data
	 * 
	 * @return bool
	 */
	private function Save(){
		global $DB_SECURE,$Session,$vars;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {			
			$Session->AssignVars( array('lastMessage'=>"Page token expired.  Please try again.") );
			html_send_header( 'index.php?module=index&action=main&project='.$vars['project_id'].'&page='.$vars['page']);
			return true;
		}
		
		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);

			$validationRules = [
				[
					'id' => 'issueID',
					'fieldName' => 'Issue ID',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid Issue ID."
				],
				[
					'id' => 'project_id',
					'fieldName' => 'Issue ID',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid Project ID."
				],
				[
					'id' => 'reported_by',
					'fieldName' => 'Reported By',
					'rules' => ['/^[\p{L}\'\-]{1,}(?:[\s\-][\p{L}\'\-\s]{1,})*$/u'],
					'errorMessage' => "Please enter a valid name. Examples:
					<ul>
						<li>Single name (John, Smith)</li>
						<li>Full name (John Doe)</li>
						<li>With apostrophe (O'Connor)</li>
						<li>With hyphen (Jane-Smith)</li>
					</ul>"
				],
				[
					'id' => 'brief',
					'fieldName' => 'Issue Brief',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags are not allowed in this field"
				],
				[
					'id' => 'technical_description',
					'fieldName' => 'Detailed Description',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags are not allowed in this field"
				],
				[
					'id' => 'category_id',
					'fieldName' => 'Category',
					'rules' => ['/^(1|2|3|4)$/'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'functional_area_id',
					'fieldName' => 'Functional Area',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'date_discovered',
					'fieldName' => 'Date Discovered',
					'rules' => ["/^(0[1-9]|[12][0-9]|3[01])\/(0[1-9]|1[0-2])\/(19|20)\d{2}$/"],
					'errorMessage' => "Invalid date format. Should be of format DD/MM/YYYY."
				],
				[
					'id' => 'found_phase_id',
					'fieldName' => 'Found in Phase',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'found_sw_version',
					'fieldName' => 'Found in S/W Version',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags are not allowed in this field"
				],
				[
					'id' => 'found_hw_version',
					'fieldName' => 'Found in H/W Version',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags are not allowed in this field"
				],
				[
					'id' => 'test_case',
					'fieldName' => 'Test Case #',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags are not allowed in this field"
				],
				[
					'id' => 'technology_id',
					'fieldName' => 'Technology',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'band_id',
					'fieldName' => 'Band',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'carrier_id',
					'fieldName' => 'Carrier/Network',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'technical_impact',
					'fieldName' => 'Technical Impact',
					'rules' => ['/^(1|2|3)$/'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'telus_impact_description',
					'fieldName' => 'TELUS Impact Description',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags are not allowed in this field"
				],
				[
					'id' => 'client_impact_description',
					'fieldName' => 'Client Impact Description',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags are not allowed in this field"
				],
				[
					'id' => 'reporter_comments',
					'fieldName' => 'Reporter Comments',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags are not allowed in this field"
				],
				[
					'id' => 'potential_workaround',
					'fieldName' => 'Work Around',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags are not allowed in this field"
				],
				[
					'id' => 'likelihood_comments',
					'fieldName' => 'Likelihood of Occurring',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags are not allowed in this field"
				],
				[
					'id' => 'telus_actions',
					'fieldName' => 'TELUS Activities/Comments',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags are not allowed in this field"
				],
				[
					'id' => 'isv_actions',
					'fieldName' => 'ISV Activities/Comments',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags are not allowed in this field"
				],
				[
					'id' => 'oem_actions',
					'fieldName' => 'OEM Actions/Comments',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags are not allowed in this field"
				],
				[
					'id' => 'telus_bussiness_impact',
					'fieldName' => 'TELUS Business Impact',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => $validator->getErrorHtml()));
				
				//if we are modifying existing issue, we redirect user back to the issue edit mode
				if ( $vars['action']=='modify' && $vars['issueID'] ){
					html_send_header('index.php?module=issues&action=edit&page=&issueID='.$vars['issueID']);
				}
				else {
					html_send_header('index.php?module=issues&action=add&filterId=0');
				}				
				
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignVars(array('lastMessage' => "Internal Server Error"));
				html_send_header('index.php?module=issues&action=add&filterId=0');
				return true;
		}

		$validationKey = $this->validationKey = $vars['formValKey'];
		$where = '';
		$whereArray = [
			"query" => "",
			"queryParams" => [],
			"queryParamsType" => ""
		];

		$finalMessage = ($vars['action']=='save')?$this->lang['issues_message_saved']:$this->lang['issues_message_modified'];

		// If we want to modify, we have to search the project just in case we have read only access and need the project id
		if ( $vars['action']=='modify' && $vars['issueID'] ){
			// Get issue information
			self::GetIssue(true);
			$issueInfo = $this->data;			
			$vars['project_id'] = $issueInfo['project_id'];
			//
			$where = 'issue_id='.$vars['issueID'].' and project_id='.$issueInfo['project_id'];
			$whereArray = [
				"query" => "issue_id=? AND project_id=?",
				"queryParams" => [(int)$vars['issueID'], (int)$vars['project_id']],
				"queryParamsType" => "ii"
			];

			// Really exists?
			if( !$issueInfo['issue_id'] ){		
				$Session->AssignVars( array('lastMessage'=>$this->lang['issues_error_id_doesnt_exists']) );
				html_send_header( 'index.php?project='.$_SESSION['lastProject'] );
				exit();
			}
			// is it closed or locked?
			if( app_issues_locking('lock',$issueInfo['issue_id'],$_SESSION['userId'],$this) ){
				self::AddIssue();
				return false;
			}
		}		
		
		// Validation types
		$valTypes = array(
			'select' 	=> 'n',
			'text' 		=> 's',
			'textarea'=> 's',
			'date' 		=> 'd',
			'checkbox'	=> 'c',
		);
		// Search field for the user and create valiadtion and saving arrays
		$sql_query = "
			SELECT gf.access,
				f.field_id, f.field_name, f.field_html_type, f.http_field_name, f.is_required, f.category,
				f.max_length, f.min_length, f.special_validation_mask, f.field_order,
				f.display_on, f.read_only_on_edit
			FROM " . TBL_PREFIX . "issues_groups_fields AS gf
			JOIN " . TBL_PREFIX . "issues_available_fields AS f USING (field_id)
			WHERE gf.group_id = ?
				AND gf.access > ?
				AND f.display_on " . ($vars['action'] == 'modify' ? '>=' : '=') . " ?
			ORDER BY tab_order, field_order";

		$sqlParams = [
			(int)$_SESSION['groupId'],
			1,
			1
		];
		$sqlParamsType = "iii";

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$reqFields = array();
		$nonReqFields = array();
		$x = 1;
		foreach($rows as $row){			
			if( $row['is_required'] && $row['access']>1 ){				
				// Are we on edition mode? Force read only fields
				if( ($vars['action']=='modify') && $row['read_only_on_edit']==1 ){
					//					
				}else{				
					$reqFields[] = array( $row['http_field_name'],$valTypes[$row['field_html_type']],'issues_error_'.$row['http_field_name'] );
				}
			}else{// create not required just to check when they have data
				if( ($vars['action']=='modify') && $row['read_only_on_edit']==1 ){
						//
				}else{
						$nonReqFields[] = array( $row['http_field_name'],$valTypes[$row['field_html_type']],'issues_error_'.$row['http_field_name'] );
				}
			}
			$x++;
		}		
		// validate HTTP post data, if we get an error show previous page
		if ( !parent::Validate( $reqFields ) ){
			self::AddIssue();
			return false;
		}		
		//Check project permission
		app_check_project_permission($vars['project_id'],$_SESSION['userId']);
		// Check if the form was submitted only when saving
		if ( $vars['action']=='save' && !Session::CheckSubmit( $validationKey ) ){
			html_send_header( 'index.php' );
			exit();
		}else{// Safe to commit the transaction
			// Calculations
			$vars['technical_total_impact'] = app_calculate_tec_impact( (int)$vars['technical_impact'],(int)$vars['technical_probability'] );
			
			// brands
			$vars['mb_brands']=(string)((implode(";",(array)$vars['brand'])=='-1')?'':implode(";",(array)$vars['brand']));
			
			// If we want to modify, we set the vars
			if( $vars['action']=='modify' ){
				$this->DBAction = 'modify';
				// State "Open" we clean validation data
				if ($vars['status_id']=='1' OR $vars['status_id']=='6'){
					$vars['date_closed']=NULL;
					$vars['future_fix']=0;
					$vars['fixed_phase_id']=0;
					$vars['fixed_sw_version']=NULL;
					$vars['waived_by']=NULL;
				}
				
				//$vars['priority'] = app_calculate_telus_impact( (int)$vars['technical_total_impact'],(int)$vars['telus_bussiness_impact'] );
				$vars['priority'] = app_calculate_telus_priority( (int)$vars['technical_impact'],(int)$vars['telus_bussiness_impact'] );
				$vars['waived_by']= ($vars['status_id']=='3')?$vars['waived_by']:NULL; #The issue was waived				
				// If the status is fixed OR waived, check "Date Closed"
				// Create it automatically only if no data was in the field
				if( (int)$vars['status_id']!=1 AND (int)$vars['status_id']!=6 ){
					$vars['date_closed'] = (trim(empty($vars['date_closed'])))?date_human_readable(time()):$vars['date_closed'];
					// validate date data
					if ( !parent::Validate( array(
						array('date_closed'	,'d','issues_error_date_closed'),
					) ) ){
						self::AddIssue();
						return false;
					}
				}else{
					$vars['date_closed'] = NULL;
				} 
				$finalMessage = sprintf( $this->lang['issues_message_modified'],$issueInfo['number'] );				
				// Create history table
				self::CreateHistory();
				//unset($issueInfo);
			}else{
				// Set save vars 
				$vars['status_id'] 			= 1; #Status open
				$vars['resolution_id'] 	= 0;
				$vars['still_phase_id']	= 0;
				$vars['still_sw_version'] = 0;
				$vars['fixed_phase_id']		= 0;
				$vars['fixed_sw_version'] = '';
				$vars['fixed_hw_version'] = '';
				$vars['date_closed']		= 0;
				$vars['telus_impact']  	= 0;
				//$vars['telus_impact_description'] = '';
				$vars['waived_by'] 			= 0;
				$vars['future_fix'] 		= 0;
				$vars['times_fix_bounced'] = 0;
				$vars['likelihood_id'] 	= 0;
				$vars['oem_commit_fix_date'] = 0;
				//$vars['reporter_comments'] = '';
				//$vars['telus_actions'] 	= '';
				//$vars['isv_actions'] 		= '';
				//$vars['oem_actions'] 		= '';
				//$vars['issues_comments'] = '';
				$vars['priority'] = 0;

				// We search the OEM automatically with the selected project
				$sql_query = "
					SELECT oem_id
					FROM " . TBL_PREFIX . "projects
					WHERE project_id = ?";

				$sqlParams = [(int)$vars['project_id']];
				$sqlParamsType = "i";

				$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
				$issuesInfo = $result->findOne();
				
				if( !$issuesInfo['oem_id'] )
					trigger_error($this->lang['issues_error_no_oem_found'], E_USER_ERROR);
				
				$this->DBAction = 'save';
			}
			
			$saveFields = array_merge( $reqFields,$nonReqFields );
			//Set data to save/modify!
			
			foreach( $saveFields as $key => $properties ){
				$realValue = ( $vars[$properties[0]] );
				if( $properties[1]=='s' ){
					#we want to clean up the string so db can handle all characters.
					$text='';
					$clean_text='';
					
					// 1. Swap hidden/fancy spaces for normal keyboard spaces
					$text = preg_replace('/\x{202F}|\x{200A}|\x{200B}|\x{A0}/u', ' ', $vars[$properties[0]]);

					// 2. Let iconv handle the rest (smart quotes, dashes, etc.) safely
					$clean_text = iconv("UTF-8", "ISO-8859-1//TRANSLIT//IGNORE", $text);
					
					$realValue = (string)string_nl2br( $clean_text );
				}elseif( $properties[1]=='d' ){
					$realValue = date_validation( $vars[$properties[0]] );
				}elseif( $properties[1]=='n' ){
					$realValue = (int)$vars[$properties[0]];
				}
				$this->data[$properties[0]] = trim($realValue);		
			}
			
			//issue for internal only?
			$this->data['status_internal'] = (implode('',(array)$vars['status_internal'])==1)?1:0;

			// Fixed fields
			if ( $vars['action']=='save' ){
				$this->data['user_id'] 		= (int)$_SESSION['userId'];
				$this->data['oem_id'] 		= (int)$issuesInfo['oem_id'];
				$this->data['status_id'] 	= 1;
				$this->data['number']			= (int)self::NextProjectNumber( (int)$vars['project_id'] );
				$this->data['date_added']	= time();				
				$this->data['priority']		= 0;
				$this->data['technical_total_impact']		= (int)$vars['technical_total_impact'];
				$this->data['last_modification_by']	= (int)$_SESSION['userId'];
				$this->data['date_modified']	= time();
			}else{
				$this->data['date_modified'] = time();
				$this->data['last_modification_by']	= (int)$_SESSION['userId'];
				
				if( (int)$vars['status_id']==4 ){
					$this->data['deleted']	= 1;
					$this->data['deleted_date']	= time();
				}else{
					$this->data['deleted']	= 0;
					$this->data['deleted_date']	= 0;
				}
				// Added this as date_closed was being sent as blank which gave SQL error				
				$this->data['date_closed']	= $this->data['date_closed']? $this->data['date_closed']: 0;

				app_issues_locking('unlock',$vars['issueID'],$_SESSION['userId'],$this);
			}

			//Check if priority is a number
			if(isset($this->data['priority']) AND !is_numeric($this->data['priority'])) {
				$this->data['priority'] = 0;
			}

			parent::SaveData_secure( TBL_PREFIX.'issues',$whereArray );
			// Set the project
			$vars['issueID'] = ($vars['action']=='save')?$this->lastId:$vars['issueID'];
		}		
		// Move uploaded files
		//self::MoveUploads( $vars['issueID'] );			
		$Session->AssignVars( array('lastMessage'=>$finalMessage) );		
		// Audit
		app_audit($this->lang['system_audit_issues_saved']);		
		// Send notifications
		self::SendNotifications();
		
		// Filters post
		$a = array_values(app_issues_filter_conditions(null,false));
		$a[] = 'order';
		$a[] = 'order_type';
		$a[] = 'recent';
		$a[] = 'searchtext';
		$extraUrl = app_get_vars($a);		
		//Depending on action button we send to the requested page
		if( $vars['saveAction']==='2' and $vars['previousIssue']>0 ){
			html_send_header( 'index.php?module=issues&action=edit&page='.$vars['page'].'&issueID='.$vars['previousIssue'].$extraUrl );
		}elseif( $vars['saveAction']==='1' and $vars['nextIssue']>0 ){
			html_send_header( 'index.php?module=issues&action=edit&page='.$vars['page'].'&issueID='.$vars['nextIssue'].$extraUrl );
		}elseif( $vars['saveAction']==='3' ){
			html_send_header( 'index.php?module=issues&action=edit&page='.$vars['page'].'&issueID='.$vars['issueID'].$extraUrl );
		}else{
			html_send_header( 'index.php?module=index&action=main&project='.$vars['project_id'].'&page='.$vars['page'].$extraUrl );
		}
		return true;
	}
	/**
	 * Sends the bufffer to the browser or AJAX call with the issue requested
	 * 
	 * @return void
	 * @param bool True if we are retrieving data locally and not for AJAX request
	 * @param array Fields to retrieve if none we select all
	 * @param bool True if we want to retrieve history
	 */
	function GetIssue( $local=false,$getFields=array(),$getHistory=true ){
		global $DB_SECURE,$vars;

		$historyList = '';
		
		// We ALWAYS need issueID var to get the issue, if not set, force it
		if( !$vars['issueID'] ){
			echo 0;
			system_garbage_collection();
			exit();
		}
		
		// Set condition
		$where = 'issue_id='.$vars['issueID'];
		// Set query
		$fields = '*';
		if (count($getFields) > 0) {
			$fields = implode(',', $getFields);
		}

		$queryArray = [
			'query' => "SELECT " . $fields . "
    							FROM " . TBL_PREFIX . "view_issues2 WHERE issue_id=?",
			'queryParams' => [(int)$vars['issueID']],
			'queryParamsType' => "i"						
		];

		parent::GetData_secure( $queryArray );

		if( $getHistory ){
			// Set the history
			$template = file_load_html( 'issues_history_table_list' );
			$sql_query = "
				SELECT * 
				FROM ".TBL_PREFIX."view_issues_history
				WHERE issue_id=?
				ORDER BY date_changed DESC";
			$queryParams = [(int)$vars['issueID']];
			$queryParamsType = "i";
			$result = $DB_SECURE->query($sql_query, $queryParams, $queryParamsType);
			$rows = $result->findAll();
			
			// Inject history data
			$x = 0;
			foreach($rows as $row){
				$htmlInfo = array(
					'history.field' 	=> $row['changed_field'],
					'history.value' 	=> string_unclean_value($row['old_value']),
					'history.date' 		=> date_human_readable( $row['date_changed'],'date_format_normal_time' ),
					'history.user_id' 	=> $row['user_id'],
					'history.user_name' => $row['full_name'],
					'system.class' 		=> ( ($x++ % 2)?'bg-white':'bg-blue' ),
				);			
				// parse the file			
				$historyList .= html_format( $template,$this->lang,$htmlInfo );		
			}	
			$historyList = html_format( file_load_html( 'issues_history_table' ),$this->lang,array('history.list'=>$historyList) );
			$this->data[0]['history'] = $historyList;
		}
		
		// Convert to assoc. array
		$this->data = $this->data[0];
		
		// Return with data loaded in class
		if( $local ) return true;
		
		// Return data in JSON format so Mootools can handle
		echo json_encode( $this->data );
		
		//
		system_garbage_collection();		
		exit();
	}
	/**
	 * Retrieve the next project id number
	 * @return int New issue number for specific project
	 * @param int Project ID
	 * @access Public
	 */
	private function NextProjectNumber( $projectId ){
		global $DB_SECURE;
		
		if( !$projectId )
			trigger_error($this->lang['issues_error_project_not_defined'],E_USER_ERROR);

		$sql_query = "
			SELECT MAX(number) as nextNumber
			FROM " . TBL_PREFIX . "issues
			WHERE project_id = ?";

		$sqlParams = [(int)$projectId];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$row = $result->findOne();

		return ($row['nextNumber']>0)?($row['nextNumber']+1):1;
	}
	/**
	 * Creates the history for a specific issue, it parses every post variable and check if the old value is different
	 * @return bool True when finished inserting history on the database
	 * @param array Data passed by post ($vars)
	 * @access Private
	 */
	private function CreateHistory(){
		global $DB_SECURE,$vars;		
		
		// Just make un query with all the tables and create combos dinamically		
		$sql = $DB_SECURE->query("
			( SELECT p.phase_id AS id,p.name AS name,'found_phase_id' AS combo
			FROM ".TBL_PREFIX."phases AS p
			ORDER BY p.phase_order )
			UNION ALL 
			( SELECT p.phase_id AS id,p.name AS name,'fixed_phase_id' AS combo
			FROM ".TBL_PREFIX."phases AS p
			ORDER BY p.phase_order )
			UNION ALL 
			( SELECT b.band_id AS id,b.name AS name,'band_id' AS combo
			FROM ".TBL_PREFIX."bands AS b
			ORDER BY b.name )
			UNION ALL
			( SELECT c.impact_category_id AS id,c.name AS name,'impacts' as combo
			FROM ".TBL_PREFIX."impact_categories AS c
			ORDER BY c.name )
			UNION ALL
			( SELECT t.technical_prob_id AS id,t.name AS name,'techprob' as combo
			FROM ".TBL_PREFIX."technical_probability AS t
			ORDER BY t.internalorder )
			UNION ALL
			( SELECT o.oem_id AS id,o.name AS name,'oems' as combo
			FROM ".TBL_PREFIX."oems AS o
			ORDER BY o.name )
			UNION ALL
			( SELECT t.technology_id AS id,t.name AS name,'technology_id' as combo
			FROM ".TBL_PREFIX."technologies AS t
			ORDER BY t.name )
			UNION ALL
			( SELECT f.functional_area_id AS id,CONCAT(f.name,' - ',f.description) AS name,'functional_area_id' as combo
			FROM ".TBL_PREFIX."functional_areas AS f
			WHERE disabled=0
			ORDER BY f.name )
			UNION ALL
			( SELECT c.carrier_id AS id,c.name AS name,'carrier_id' as combo
			FROM ".TBL_PREFIX."carriers AS c
			ORDER BY c.name )
			UNION ALL
			( SELECT t.technical_impact_id AS id,t.name AS name,'technical_impact' as combo
			FROM ".TBL_PREFIX."technical_impact AS t
			ORDER BY t.internalorder )
			UNION ALL
			( SELECT c.category_id AS id,c.category_name  AS name,'categories' as combo
			FROM ".TBL_PREFIX."functional_areas_categories AS c
			ORDER BY c.category_name )
			UNION ALL
			( SELECT t.telus_impact_id AS id,t.name AS name,'telus_bussiness_impact' as combo
			FROM ".TBL_PREFIX."telus_impact AS t
			ORDER BY t.internalorder )
			UNION ALL
			( SELECT t.status_id AS id,t.name AS name,'status_id' as combo
			FROM ".TBL_PREFIX."telus_status AS t )
			UNION ALL
			( SELECT t.likelihood_id AS id,t.name AS name,'likelihood' as combo
			FROM ".TBL_PREFIX."likelihood AS t
			ORDER BY t.internalorder )
			UNION ALL
			( SELECT t.bounced_id AS id,t.name AS name,'bounced' as combo
			FROM ".TBL_PREFIX."bounced AS t
			ORDER BY t.internalorder )
			UNION ALL
			( SELECT brand.brand_id AS id, brand.brand_name AS name, 'mb_brands' AS combo
			FROM ".TBL_PREFIX."info_brands AS brand
			ORDER BY brand.brand_name)
		");
		$rows = $sql->findAll();	
		foreach($rows as $row){			
			${$row['combo']}[$row['id']] = $row['name']; 
		}
		unset($row);
		
		$postData = $vars;		
		// Get the issue
		self::GetIssue(true);		
		$localInfo  = $this->data;

		$this->data = array(); #clean to set database insert data
		
		// Assoc array ( database field,http post field [array special field to save],allow zeros (0) )
		$checkForChanges = array(
			'test_case' 						=> array('test_case',false),
			'brief' 								=> array('brief',false),
			'technical_description' => array('technical_description',false),
			'date_discovered' 			=> array('date_discovered','function::date_human_readable'),
			'found_sw_version' 			=> array('found_sw_version',false),
			'found_hw_version' 			=> array('found_hw_version',false),
			'still_sw_version' 			=> array('still_sw_version',false),
			'fixed_sw_version' 			=> array('fixed_sw_version',false),
			'fixed_hw_version' 			=> array('fixed_hw_version',false),
			'date_closed' 					=> array('date_closed','function::date_human_readable'),
			'prl' 									=> array('prl',false),
			'technical_impact' 			=> array('technical_impact','alias::technical_impact_name'),
			//'technical_probability' => array('technical_probability','alias::technical_probability_name'),
			//'technical_total_impact' 	=> array('technical_total_impact',false),
			'telus_bussiness_impact' 		=> array('telus_bussiness_impact','alias::telus_impact_name'),
			'telus_impact_description' 	=> array('telus_impact_description',false),
			'waived_by' 								=> array('waived_by',false),
			'future_fix' 								=> array('future_fix',false),
			'oem_commit_fix_date' 			=> array('oem_commit_fix_date','function::date_human_readable'),
			'potential_workaround' 			=> array('potential_workaround',false),
			'likelihood_comments' 			=> array('likelihood_comments',false),
			'reporter_comments' 				=> array('reporter_comments',false),
			'telus_actions' 						=> array('telus_actions',false),
			'isv_actions' 							=> array('isv_actions',false),
			'oem_actions' 							=> array('oem_actions',false),
			'client_impact_description' => array('client_impact_description',false),
			'vendor_comments' 					=> array('vendor_comments',false),
			//'last_activities' 			=> array('last_activities',false),
			'priority' 									=> array('priority',false,false),
			//'project_id' 							=> array('project_id','alias::project_name'),
			//'oem_id' 									=> array('oem_id','alias::oem_name'),
			'status_id' 								=> array('status_id','alias::status_name'),
			//'resolution_id' 					=> array('resolution_id','alias::resolution_name'),
			//'user_id' 								=> array('user_id','alias::full_name'),
			'group_id' 									=> array('group_id','alias::group_name'),
			'functional_area_id' 				=> array('functional_area_id','alias::functional_area_name'),
			'found_phase_id' 						=> array('found_phase_id','alias::found_phase_name'),
			//'still_phase_id' 					=> array('still_phase_id','alias::still_pshase_name'),
			'fixed_phase_id' 						=> array('fixed_phase_id','alias::fixed_phase_name'),
			'technology_id' 						=> array('technology_id','alias::technology_name'),
			'band_id' 									=> array('band_id','alias::band_name'),
			'carrier_id' 								=> array('carrier_id','alias::carrier_name'),
			'impact_category_id' 				=> array('impact_category_id','alias::impact_category_name'),
			'likelihood_id' 						=> array('likelihood_id','alias::likelihood_name'),
			'bounced_id' 								=> array('bounced_id','alias::bounced_name'),
			'reported_by' 							=> array('reported_by',false),
			'waived_phase_id' 					=> array('waived_phase_id','alias::waived_phase_name'),
			'delete_comments' 					=> array('delete_comments',false),
			'mb_brands'							=> array('brand',false),
		);

		// We have to set some special fields
		$specialDateFields = array('date_discovered','date_closed','oem_commit_fix_date');
		$specialMemoFields = array('technical_description','potential_workaround','client_impact_description','vendor_comments','telus_actions'
			,'oem_actions','telus_impact_description','reporter_comments','isv_actions','issues_comments','delete_comments');
		
		foreach( $specialDateFields as $f ){
			$postData[$f] = date_validation($postData[$f]);
		}
		foreach( $specialMemoFields as $f ){
			$postData[$f]= string_nl2br($postData[$f]);
		}
		// Find the real WRITE access fields to only change those
		$sql_query = "
			SELECT gf.access,
				f.field_id, f.field_name, f.field_html_type, f.http_field_name, f.is_required, f.category,
				f.max_length, f.min_length, f.special_validation_mask, f.field_order,
				f.display_on
			FROM " . TBL_PREFIX . "issues_groups_fields AS gf
			JOIN " . TBL_PREFIX . "issues_available_fields AS f USING (field_id)
			WHERE gf.group_id = ?
				AND gf.access > ?
			ORDER BY tab_order, field_order";

		$sqlParams = [(int)$_SESSION['groupId'], 1];
		$sqlParamsType = "ii";

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$writeFields = [];
		$x = 1;
		foreach ($rows as $row) {
			$writeFields[] = $row['field_name'];
			$x++;
		}

		// Loop every field to get if it has really changed, if we find a change we pull it into the history table
		foreach( $checkForChanges as $field=>$post ){
			
			// Not a write field for the group? skip it!
			if ( !in_array($field,$writeFields) ) continue;
			
			if ($field=='mb_brands') {
				$localInfoUnclean = string_unclean_value($localInfo[$field]);
				$postDataUnclean = implode(';',(array)$postData[$post[0]]);
			}
			else {
				$localInfoUnclean = string_unclean_value($localInfo[$field]);
				$postDataUnclean = string_unclean_value($postData[$post[0]]);
			}
			
			//special fields to confirm empty values
			if ($field=='fixed_phase_id') {
				if ($postDataUnclean == 0) {
					$postDataUnclean = '';
				}
			}
			elseif( $field=='mb_brands') {
				if ($localInfoUnclean=='' AND $postDataUnclean == '-1') {
					$postDataUnclean = '';
				}
			}
			
			if( $localInfoUnclean != $postDataUnclean ){
				// 
				if ( $post[1] ){
					$temp = explode('::',$post[1]);
					if( $temp[0]=='function' ){
						$realValue = call_user_func( $temp[1],$localInfo[$field] );						
						$actualValue = call_user_func( $temp[1],$postData[$field] );
					}elseif( $temp[0]=='alias' ){
						/*echo 'here----'.$field.'<pre>';
						print_r($temp);
						echo '</pre>';*/
						$realValue = $localInfo[$temp[1]];
						if( is_array( ${$field} ) ){							
							$actualValue = ${$field} [ $postData[$post[0]] ];
							//echo 'there-----Post data: '.$postData[$post[0]].'------'.$actualValue;
						}else{
							$actualValue = $postData[$post[0]];
						}
						//echo '<hr>';
					}					
				}else{
					if ($field == 'mb_brands') {
						$realValueArr = explode(';',$localInfo[$field]);
						$actualValueArr = $postData[$post[0]];
						$realValue = '';
						$actualValue = '';
						foreach($mb_brands AS $_id => $name){
							if (in_array($_id,$realValueArr))
								$realValue .= $name.' ';
							if (in_array($_id,$actualValueArr))
								$actualValue .= $name.' ';
						}
						
						if ($realValue == '') {
							$realValue = 'N/A';
						}
						if ($actualValue == '') {
							$actualValue = 'N/A';
						}
					}
					else {
						$realValue = $localInfo[$field];
						$actualValue = $postData[$post[0]];
					}
				}
				// Date closed and zero values?
				if( (int)$actualValue==0 && $field == 'date_closed' ) continue;
				//Check if we allow zeros in data
				if( isset($post[2]) AND $post[2] ){
					if( trim($realValue)==='' ) continue;
				}else{
					if( !empty($actualValue) && $field != 'date_closed' && $field != 'fixed_phase_id' ){
						$historyEmail[$this->lang['field_'.$field]] = array(
							'field' 				=> $field,	
							'issue_id' 			=> (int)$postData['issueID'],	
							'changed_field' => (string)$this->lang['field_'.$field], #check the dictionary
							'actual_value' 	=> (string)$actualValue,
							'old_value' 		=> (string)$realValue,
							'date_changed' 	=> (int)time(),
							'user_id' 			=> (int)$_SESSION['userId'],					
						);
					}
					if( empty($realValue) && $field != 'date_closed' && $field != 'fixed_phase_id' ) continue;
				}
				// 
				$history[] = array(
					'issue_id' 			=> (int)$postData['issueID'],	
					'changed_field' => (string)$this->lang['field_'.$field], #check the dictionary
					'old_value' 		=> (string)$realValue,
					'date_changed' 	=> (int)time(),
					'user_id' 			=> (int)$_SESSION['userId'],					
				);
				// 
				$historyEmail[$this->lang['field_'.$field]] = array(
					'field' 				=> $field,	
					'issue_id' 			=> (int)$postData['issueID'],	
					'changed_field' => (string)$this->lang['field_'.$field], #check the dictionary
					'actual_value' 	=> (string)$actualValue,
					'old_value' 		=> (string)$realValue,
					'date_changed' 	=> (int)time(),
					'user_id' 			=> (int)$_SESSION['userId'],					
				);				
			}else{
				//$history = [];
			}
		}

		$this->history = $historyEmail;
		// Make a database multi insert
		parent::MultiInsert( TBL_PREFIX.'issues_history',$history );		
		return true;
	}
	/**
	 * Delete issue data
	 * 
	 * @return void
	 */
	private function Delete(){
		global $DB_SECURE,$Session,$vars;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_GET['token'])) {			
			$Session->AssignVars( array('lastMessage'=>"Page token expired.  Please try again.") );
			html_send_header( 'index.php?module=index&action=main&project='.$vars['project'].'&page='.$vars['page'] );
			return true;
		}

		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);

			$validationRules = [
				[
					'id' => 'issueId',
					'fieldName' => 'Issue ID',
					'rules' => ['numeric'],
					'errorMessage' => 'Invalid Issue ID'
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => $validator->getErrorHtml()));
				html_send_header('index.php?module=index&action=main');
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
		
		$where = '';
		$finalMessage = '';
 
		// validate HTTP post data, if we get an error show previous page
		if ( !parent::Validate( array(
			array('issueID'	,'n','issues_error_issue_id'),
			array('reason'	,'s','issues_error_delete_comments_link'),
		) ) ){
			$Session->AssignVars( array('lastMessage'=>$this->message) );
			html_send_header( 'index.php?module=index&action=main&project='.$vars['project'].'&page='.$vars['page'] );
			exit();
		}
		
		//
		self::GetIssue(true,array(),false);
		$localInfo = $this->data;
		
		// Check if its locked
		if( app_issues_locking('check',$vars['issueID'],$_SESSION['userId'],$this) ){
			$Session->AssignVars( array('lastMessage'=>$this->message) );
			html_send_header( 'index.php?module=index&action=main&project='.$vars['project'].'&page='.$vars['page'] );
			exit();			
		}

		// Does the issue exist?
		if( !(int)$localInfo['user_id']  ){
			$Session->AssignVars( array('lastMessage'=>$this->lang['issues_error_doesnt_exists']) );
			html_send_header( 'index.php?module=index&action=main&page='.$vars['page'] );
			exit();			
		}		
		
		// Only allow Issue Submitter(Owner), or Admin/DLs to delete issue
		if( (int)$localInfo['user_id'] != (int)$_SESSION['userId'] && $_SESSION['groupId'] > 2 ){
			$Session->AssignVars( array('lastMessage'=>$this->lang['issues_error_different_user']) );
			html_send_header( 'index.php?module=index&action=main&project='.$vars['project'].'&page='.$vars['page'] );
			exit();			
		}
		// Mark as deleted, set the time and change status to 4 (deleted)		
		$sql_query = "
			UPDATE " . TBL_PREFIX . "issues
			SET deleted = ?,
				deleted_date = ?,
				status_id = ?,
				delete_comments = ?,
				date_modified = ?
			WHERE issue_id = ?";

		$currentTime = time();

		$sqlParams = [
			1,
			$currentTime,
			4,
			$vars['reason'],
			$currentTime,
			(int)$localInfo['issue_id']
		];
		$sqlParamsType = "isissi";

		$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		
		$finalMessage = sprintf($this->lang['issues_message_deleted'],$localInfo['number']);

		$Session->AssignVars( array('lastMessage'=>$finalMessage) );
		
		// Audit
		app_audit($this->lang['system_audit_issues_deleted']);
		
		html_send_header( 'index.php?module=index&action=main&project='.$vars['project'].'&page='.$vars['page'] );
		exit();
	}
	/**
	 * Search functional areas per group and create the javascript array
	 * @param int Functional area to push if disabled
	 * @return string javascript array
	 */
	private function GetJavascriptHeader($pushed=null,$projectIds=array()){
		global $DB_SECURE;
		
		// Functional Areas
		$sql = $DB_SECURE->query("
			SELECT c.category_id,c.category_name,f.functional_area_id,CONCAT(f.name,' - ',f.description) AS functional_area,disabled
			FROM ".TBL_PREFIX."functional_areas_categories AS c 
				LEFT JOIN ".TBL_PREFIX."functional_areas AS f USING(category_id)
			ORDER BY c.category_id,f.name
		");
		$i = 0;
		if( $sql->getAffectedRows() > 0){
			while ( $row = $sql->findOne() ){
				if( $row['functional_area_id']>0 ){
					if( $lastCategory != $row['category_id'] ){
						if ($i>0){
							$javascript = preg_replace( '/,$/','',$javascript );
							$javascript .= "];\n";
						}
						$javascript .= 'var myCategory_'.$row['category_id'].' = [';
						$lastCategory = $row['category_id'];
					}
					if( !$row['disabled'] || $row['functional_area_id'] == $pushed)
						$javascript .= '"'.str_replace(",",'',$row['functional_area_id']).'::'.str_replace(",",'',$row['functional_area']).'",';
					$i++;
				}
			}
			$javascript = preg_replace( '/,$/','',$javascript );
			$javascript .= "];\n";
		}

		// OEMs
		$sql = $DB_SECURE->query("
			SELECT p.project_id,p.oem_id,o.name
			FROM ".TBL_PREFIX."projects AS p
			JOIN ".TBL_PREFIX."oems AS o USING(oem_id)
			ORDER BY p.name
		");
		$i = 0;
		if( $sql->getAffectedRows() > 0 ){
			while ( $row = $sql->findOne() ){			
				if( $lastProject != $row['project_id'] ){
					if ($i>0){
						$javascript = preg_replace( '/,$/','',$javascript );
						$javascript .= "];\n";
					}
					$javascript .= 'var myProject_'.$row['project_id'].' = [';
					$lastProject = $row['project_id'];
				}
				$javascript .= '"'.str_replace(",",'',$row['oem_id']).'::'.str_replace(",",'',$row['name']).'",';
				$i++;	
			}
			$javascript = preg_replace( '/,$/','',$javascript );
			$javascript .= "];\n";		
		}
		// Software Versions
		// Edit forms only need their current project; add forms need the selectable projects.
		$projectIds = array_values(array_unique(array_filter(array_map('intval', $projectIds), function ($id) {
			return $id > 0;
		})));
		if (empty($projectIds)) {
			return $javascript;
		}
		$placeholders = implode(',', array_fill(0, count($projectIds), '?'));
		// Do not nest queries while consuming this wrapper's active result.
		$result = $DB_SECURE->query("
			SELECT project_id, phase_id, brand_id, found_sw_version, still_sw_version,
				COALESCE(NULLIF(fixed_sw_version, ''), found_sw_version) AS fixed_sw_version, found_hw_version
			FROM ".TBL_PREFIX."projects_software_versions
			WHERE project_id IN ($placeholders)
				AND (COALESCE(found_sw_version, '') <> '' OR COALESCE(still_sw_version, '') <> ''
					OR COALESCE(fixed_sw_version, '') <> '' OR COALESCE(found_hw_version, '') <> '')
			ORDER BY project_id, phase_id, brand_id
		", $projectIds, str_repeat('i', count($projectIds)));
		$versionFields = array(
			'myFoundVersion' => 'found_sw_version',
			'myStillVersion' => 'still_sw_version',
			'myFixedVersion' => 'fixed_sw_version',
			'myFoundHardware' => 'found_hw_version'
		);
		while ($version = $result->findOne()) {
			$suffix = (int)$version['project_id'].'_'.(int)$version['phase_id'].'_'.(int)$version['brand_id'];
			foreach ($versionFields as $variable => $field) {
				$value = json_encode((string)$version[$field], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
				$javascript .= 'var '.$variable.'_'.$suffix.' = '.$value.";\n";
			}
		}
		return $javascript;
	}
	/**
	 * Gets previous and next links for issues
	 * @param int Project ID
	 * @param int Actual issue ID
	 * @return array Previous and Next Links. Issues Ids for next and previous
	 */
	function GetNextPrevious($projectId,$issuesId,$searchString=''){
		global $DB_SECURE,$vars;		
		$nextId = 0;
		$previousId = 0;
		
		list($where, $filtered, $whereClause) = app_issues_filter_conditions('');

		$sql = "
			(SELECT issue_id,project_id,number,'previous' as link
			FROM ".TBL_PREFIX."issues
			WHERE issue_id< ?
				AND project_id= ?
				".((!empty($where))?'AND '.$where:'')."
			ORDER BY issue_id DESC
			LIMIT 1 )
			UNION 
			(SELECT issue_id,project_id,number,'next' as link
			FROM ".TBL_PREFIX."issues
			WHERE issue_id> ?
				AND project_id= ?
				".((!empty($where))?'AND '.$where:'')."
			ORDER BY issue_id ASC
			LIMIT 1 )
		";
		
		$paramArr = array(
			(int)$issuesId,
			(int)$projectId,
			(int)$issuesId,
			(int)$projectId,
		);

		$result = $DB_SECURE->query($sql, $paramArr, 'iiii');
		$rows = $result->findAll();
		
		foreach($rows as $row){
			if( $row['link']=='previous' ){
				$previousLink = '<a href="index.php?module=issues&action=edit&issueID='.$row['issue_id'].app_get_vars(array('f_status','f_category','f_priority','f_phase','f_fix','order','order_type','recent','project','searchtext')).'" class="issue-link" id="previous_link">&laquo;Previous</a>';
				$previousId = $row['issue_id'];
			}else{
				$nextLink = '<a href="index.php?module=issues&action=edit&issueID='.$row['issue_id'].app_get_vars(array('f_status','f_category','f_priority','f_phase','f_fix','order','order_type','recent','project','searchtext')).'" class="issue-link" id="previous_link">Next&raquo;</a>';
				$nextId = $row['issue_id'];
			}
		}
		
		return array($previousLink,$nextLink,$nextId,$previousId);
	}
	/**
	 * Retrieves usernames from the users table and issues table (reporte_by field) to get autocomplete function
	 * @return string Usernames separated by comma for json like array
	 */
	private function GetReportedByUsers(){
		global $DB_SECURE,$vars;
			
		$sql = $DB_SECURE->query("
			SELECT CONCAT(firstname,' ',lastname) AS full_name
			FROM ".TBL_PREFIX."users
			UNION
			SELECT DISTINCT reported_by as full_name
			FROM ".TBL_PREFIX."issues
			ORDER BY full_name
		");
		$rows = $sql->findAll();
		$result = "";	
		foreach($rows as $row){
			$result .= "'".addslashes(html_entity_decode($row['full_name']))."',";
		}

		$result = preg_replace('/,$/','',$result);
		return $result;				
	}
	/**
	* Sends notifications when an issue is created or modified
	*/
	private function SendNotifications(  ){
		global $DB_SECURE,$DB_old,$vars;
		$separation = "\n<br />==========================================================<br />\n";
		$userInfo = app_get_user( $_SESSION['userId'] );		
		self::GetIssue(true);
		$issueInfo = $this->data;
		$onDemand = true;
		$history = "";
		foreach( $this->history as $key=>$value ){
			#we replace the <br/> tags with \n first, so we can convert it back after htmlspecialcharcters
			$_nl_converted_value = str_replace(["<br>", "<br/>", "<br />"], "\n", $value['actual_value']);
			$history .= '<li><b>'.$value['changed_field'].':</b> "'.nl2br(htmlspecialchars(html_entity_decode($_nl_converted_value), ENT_NOQUOTES)).'"</li>';
		}		
		
		if( !$history && $vars['action']=='modify' ){
			$onDemand = false;
		}elseif( $vars['action']=='save' ){
			$history = $this->lang['issues_message_email_blank_history'];
		}		
		// real time email?
		if( $onDemand ){
			// Send email to user with the password only if email functions are enabled
			if( config_load('mail_enabled') ){	
				$to = array();
				require_once(GLOBAL_PATH.'functions_mail.php');				
				// Get project owner (PRIME)
				$sql_query = "
					SELECT u.user_id, email, firstname, lastname,u.enabled
					FROM " . TBL_PREFIX . "projects p
					JOIN " . TBL_PREFIX . "users u ON p.user_id = u.user_id
					WHERE p.project_id = ?";

				$sqlParams = [(int)$issueInfo['project_id']];
				$sqlParamsType = "i";

				$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
				$ownerInfo = $result->findOne();

				// Does this user have enable the notifications? (Ignore user notification setting)
				//$preferences = app_get_users_preferences( $ownerInfo['user_id'] );
				
				// email sent ON and is not the same user modifying the isssue?
				//if( (bool)$preferences['notifications'] && ( trim($ownerInfo['email']) != trim( $userInfo['email'] ) ) ){
				if( ( trim($ownerInfo['email']) != trim( $userInfo['email'] ) ) AND $ownerInfo['enabled']==1 ){
					$to[] = trim($ownerInfo['email']);
				}
				#Search vendor email patch Aug 2nd, 2011
				$sql_query = "
					SELECT u.user_id, u.email, u.firstname, u.lastname, o.name,u.enabled
					FROM " . TBL_PREFIX . "projects p
					JOIN " . TBL_PREFIX . "oems o ON o.oem_id = p.oem_id
					JOIN " . TBL_PREFIX . "users u ON u.user_id = o.user_id
					WHERE p.project_id = ?
					AND u.user_id=o.user_id
					AND o.oem_id=p.oem_id
					LIMIT 1";

				$sqlParams = [(int)$issueInfo['project_id']];
				$sqlParamsType = "i";

				$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
				$vendorInfo = $result->findOne();

				if (isset($vendorInfo['email']) AND $vendorInfo['email'] != $userInfo['email'] AND $vendorInfo['enabled']==1) {
					$to[] = $vendorInfo['email'];
				}
				#END Search vendor email
				
				#Search issue creator email 
				$sql_query = "
					SELECT u.user_id, u.email, u.firstname, u.lastname,u.enabled
					FROM issues AS i
					LEFT JOIN users AS u ON u.user_id=i.user_id
					WHERE i.issue_id= ?";

				$sqlParams = [(int)$issueInfo['issue_id']];
				$sqlParamsType = "i";

				$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
				$creatorInfo = $result->findOne();

				if (isset($creatorInfo['email']) AND $creatorInfo['email'] != $userInfo['email'] AND $creatorInfo['enabled']==1) {
					$to[] = $creatorInfo['email'];
				}
				#END Search issue creator email
				$from = array(
					'mail' => config_load('mail_from'),
					'name' => config_load('site_application_name'),
				);
				if ( $vars['action']=='save' ){
					$body = file_load_email_template('issues_notification_new',LANG_CODE);
				}else{
					$body = file_load_email_template('issues_notification',LANG_CODE);
				}
				
				$emailVariables = array('%prime%','%username%','%number%','%project%','%history%','%siteurl%','%brief%');
				$emailValues = array( $ownerInfo['firstname'],$userInfo['firstname'].' '.$userInfo['lastname'], $issueInfo['number'],$issueInfo['project_name'],$history,http_site_url().'/index.php?module=issues&action=edit&page=&issueID='.$issueInfo['issue_id'],htmlspecialchars($issueInfo['brief']) );
				$body = str_replace( $emailVariables, $emailValues , $body );	
				
				#Get the subject
				if( config_load('mail_method')=='db' ){
					$_real_subject_init = sprintf($this->lang['issues_message_email_update_batch'],$issueInfo['project_name'],$issueInfo['number'],$userInfo['firstname'].' '.$userInfo['lastname'] );
				}else{
					if ( $vars['action']=='save' ){
						$_real_subject_init = sprintf($this->lang['issues_message_email_created'],$issueInfo['project_name'],$issueInfo['number'],$userInfo['firstname'].' '.$userInfo['lastname'] );
					}else{
						$_real_subject_init = sprintf($this->lang['issues_message_email_update'],$issueInfo['project_name'],$issueInfo['number'],$userInfo['firstname'].' '.$userInfo['lastname'] );
					}
				}
				#For each email in the TO address
				foreach( $to as $_email_address ){
					// Depending on the method we execute					
					if( config_load('mail_method')=='db' ){
						$final_body = '';
						// Check if user already has a pending email
						$sql_query = "
							SELECT LOWER(mail_id) as mail_id, mail_body
							FROM " . TBL_PREFIX . "mails
							WHERE mail_to = ?
								AND module = ?
								AND mail_sent = 0
							LIMIT 1";

						$sqlParams = [
							trim(strtolower($_email_address)),
							_NOTIFICATION_ISSUE
						];
						$sqlParamsType = "si";  // string, int

						$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
						$base_email = $result->findOne();

						if( $base_email['mail_id'] ){
							$_real_subject = $this->lang['issues_message_email_multiple'];
							$final_body = $base_email['mail_body'].$separation.$body; 
						}else{
							$_real_subject = $_real_subject_init;
							$final_body = $body;						
						}
						//
						$sql_ary = array(
							'mail_from'		=> implode(';',$from),
							'mail_to'			=> $_email_address,
							'mail_subject'=> $_real_subject,
							'mail_body'		=> $final_body,
							'mail_date'		=> time(),
							'mail_sent'		=> 0,
							'mail_send_at'=> 0,
							'module'			=> _NOTIFICATION_ISSUE
						);
						if (!isset($base_email['mail_id'])) {
							$build_insert_result = $DB_old->sql_build_array_secure("INSERT", TBL_PREFIX . "mails", $sql_ary, false);

							//we reverse the htmlentities after sanitization on the mail body
							$build_update_result['queryParams'][3] = html_entity_decode($build_update_result['queryParams'][3],ENT_QUOTES | ENT_HTML5, 'UTF-8');
							
							$DB_SECURE->query(
								$build_insert_result['query'],
								$build_insert_result['queryParams'],
								$build_insert_result['queryParamsType']
							);
						} else {
							
							$build_update_result = $DB_old->sql_build_array_secure("UPDATE", TBL_PREFIX . "mails", $sql_ary);
							
							//we reverse the htmlentities after sanitization on the mail body
							$build_update_result['queryParams'][3] = html_entity_decode($build_update_result['queryParams'][3]);

							$build_update_result['query'] .= " WHERE mail_id = ?";
							$build_update_result['queryParams'][] = (int)$base_email['mail_id'];
							$build_update_result['queryParamsType'] .= "i";
							
							$DB_SECURE->query(
								$build_update_result['query'],
								$build_update_result['queryParams'],
								$build_update_result['queryParamsType']
							);
						}
					}else{# assume a real email method
						mail_send($_email_address,$from, $_real_subject ,$body);
					}
				}#end for each email
				
				#run issues_mailer.php script to push out emails 
				//URL from which to get webpage contents.
				$url = 'https://'.$_SERVER['HTTP_HOST'].'/issues/mailer/issues_mailer.php';
				//$url = 'http://host.docker.internal/issues/mailer/issues_mailer.php';
				 
				// Initialize a CURL session.
				$newCurl = curl_init();
				 
				//grab URL and pass it to the variable.
				curl_setopt($newCurl, CURLOPT_URL, $url);

				// Return Page contents.
				curl_setopt($newCurl, CURLOPT_RETURNTRANSFER, true);
				 
				$output = curl_exec($newCurl);
			}#end of If email_enabled
		}		
		return true;			
	}
	/*
	* This was a special request to prevent users change the priority. If users == PM we don't allow to change it.
	*/
	private function PreventImpactChange(){
		global $DB_SECURE;

		$whereArray = [
			"query" => "",
			"queryParams" => [],
			"queryParamsType" => ""
		];
		
		$sql_query = "
			SELECT change_technical_impact
			FROM " . TBL_PREFIX . "users
			JOIN " . TBL_PREFIX . "groups USING (group_id)
			WHERE user_id = ?";

		$sqlParams = [(int)$_SESSION['userId']];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$_user = $result->findOne();
		
		if( (int)$_user['change_technical_impact']<1 ){
			if( (int)$this->data['technical_impact']>0 ){
				$whereArray['query'] = "WHERE technical_impact_id=?";
				$whereArray['queryParams'][] = (int)$this->data['technical_impact'];
				$whereArray['queryParamsType'] = "i";
			}
		}
		# Override if the user is the owner
		if( (int)$this->data['user_id'] === (int)$_SESSION['userId'] ) {
			return [
				"query" => "",
				"queryParams" => [],
				"queryParamsType" => ""
			];
		}
		return $whereArray;
	}

	private function sanitizeFileName($filename) {
    // Replace all non-alphanumeric characters (including dashes and spaces) with an underscore
    $sanitized = preg_replace('/[^A-Za-z0-9\.]/', '_', $filename);

    // Replace multiple underscores with a single one
    $sanitized = preg_replace('/_+/', '_', $sanitized);

    return $sanitized;
	}
}
?>