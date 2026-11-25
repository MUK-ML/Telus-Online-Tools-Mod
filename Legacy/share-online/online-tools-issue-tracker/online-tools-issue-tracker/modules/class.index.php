<?php
/**
* $Id: class.index.php 255 2020-09-24 22:27:44Z x119808 $
* Application load class
*
* This file contains methods for application load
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
class Index extends Data{
	var $extraCellsWidths = array(
		'date_discovered' => 40,		
		'delete_column' 	=> 60,
		'project_name' 	=> 150
	);
	/**
	*
	*/
	var $selFields = array();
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
		$this->lang = file_load_dictionary(array('index','issues'),$preferences['language']);
		
		// Get the action to execute
		switch( $this->action ){
			case('mobile_main'):
				self::ShowIndexMobile();
			break;
			case('mobile_detail'):
				self::ShowDetailMobile();
			break;
			default:
				self::ShowIndex();
			break;
		}
	}
	/**
	 * Show the index page
	 * @returns bool
	 */
	private function ShowIndex(){
		global $DB_SECURE,$Session,$vars;
		global $fields;		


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
				[
					'id' => 'project',
					'fieldName' => 'Project',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'page',
					'fieldName' => 'Page',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection."
				],
				[
					'id' => 'filterId',
					'fieldName' => 'Filter',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'profile',
					'fieldName' => 'Profile',
					'rules' => ['/^(0|s_[23])$/'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'order',
					'rules' => ['/^[a-zA-Z_]+$/'],
					'errorMessage' => "Invalid selection. Please select an option from the dropdown menu."
				],
				[
					'id' => 'order_type',
					'fieldName' => 'Order Type',
					'rules' => ['/^(asc|desc)$/'],
					'errorMessage' => "Invalid selection. Can be either Asc or Desc."

				],
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => $validator->getErrorHtml()));
				html_send_header('index.php?module=index&action=main');
				return true;
			}
		} catch (Exception $e) {
			if (!$isValid) {
				$Session->AssignVars(array('lastMessage' => "Internal Service Error"));
				html_send_header('index.php?module=index&action=main');
				return true;
			}
		}


		// Init vars
		// Initialize the session token before rendering issue deletion links.
		create_csrf_token();
		$x=0;
		$ligtherFactor = 30;# For ligther background on cells
		$preferences = app_get_users_preferences($_SESSION['userId']);
		$HTMLIssuesHeader = '';
		$HTMLIssuesList 	= '';
		$extraCellHTML 		= file_load_html( 'index_extra_cells' );
		$selectedProfile 	= 0;
		$selectedFilter = 0;

		$where = '';
		$queryParams = [];
		$queryParamsType = "";

		if( $vars['profile']==='' || !isset($vars['profile']) ){			
			$pc = http_get_cookie('initprofile');
			$selectedProfile = empty($pc)?0:$pc;
			app_profiles_set_vars( $selectedProfile );			
		}else{		
			$selectedProfile = $vars['profile'];
			$selectedProfile = app_validate_user_export_template( $_SESSION['userId'],$_SESSION['groupId'],$selectedProfile );			
		}
		// Try to get project from query query string, if not from preferences.. not set? from cookie
		$selectedProject 	= 0;
		if( empty($vars['project']) ){
			$selectedProject = http_get_cookie('initproject');
			if( $selectedProject <=0 )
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
		$projects = app_get_user_projects( $_SESSION['userId'],true );
		// Export Profiles
		$profiles = app_get_user_export_templates( $_SESSION['userId'],$_SESSION['groupId'] );
		// Filters
		$comboFilters = '<option value="0" rel="0">'.$this->lang['index_my_filters_combo'].'</option>';
		foreach( ( list($a) = app_users_filters($_SESSION['userId']) ) as $id => $info ){
			$selected = ( $vars['filterId']==$info['filter_id'] )?'selected':'';
			$comboFilters .= '<option value="'.$info['query_string'].'" rel="'.$info['filter_id'].'" '.$selected.'>'.$info['filter_name'].'</option>';
		}
		// Search the fields the user chose for viewing,these are stored in a cookie
		// We set it as a matrix, to be sure what we want to show
		$forced = array(
			'issue_id' => array(false,'mainid'),
			'deleted' => array(false,'delete_mark'),
		);
		// Get user fields
		list ($fields,$columnSize) = app_issues_get_fields($_SESSION['userId'],$selectedProfile);

		if ($fields){
			$fields = array_merge( $forced,$fields );
		}else{
			list ($fields,$columnSize) = app_get_default_fields( $_SESSION['groupId'] );
			$fields = array_merge( $forced,$fields );
		}
		// Generate the fields for the query
		foreach( $fields as $field => $value ){
			$this->fields[$field] = $field;
			if (!empty($value[5]))
				$this->selFields[] = $value[5];
		}
		array_push($this->selFields,'issue_id');
		//add 'status_internal' into field list
		array_push($this->selFields,'status_internal');

		// Set search condition (if exists)
		$searchFieldArray = app_get_quick_search_full_text_secure( $vars['searchtext'],array('brief','technical_description') );
		
		// Search words to highlight
		$highlight_match = "";
		foreach (explode(' ', trim($vars['searchtext'])) as $word){
			if (trim($word))		{
				$word = str_replace('\*', '\w+?', preg_quote($word, '#'));
				$word = preg_replace('#(^|\s)\\\\w\*\?(\s|$)#', '$1\w+?$2', $word);
				$highlight_match .= (($highlight_match != '') ? '|' : '') . $word;
			}
		}
		$highlight = urlencode($vars['searchtext']);
		// Get filters conditions
		list ($filterWhere,$filtered,$filterWhereArray) = app_issues_filter_conditions();

		if($selectedProject >= 0) {
			$where .= "i.project_id=?";
			$queryParams[] = (int)$selectedProject;
			$queryParamsType .= "i";

		} elseif($selectedProject === -1) {
			$placeholders = implode(',', array_fill(0, count(array_keys($projects)), '?'));
			$where .= "i.project_id IN ($placeholders)";
			$queryParams = array_merge($queryParams, array_map('intval', array_keys($projects)));
			$queryParamsType .= str_repeat('i', count(array_keys($projects)));
		}

		// Adding the Search params
		if(!empty($searchFieldArray['query'])) {
			$where .= " AND " . $searchFieldArray['query'];
			$queryParams = array_merge($queryParams, $searchFieldArray['queryParams']);
			$queryParamsType .= $searchFieldArray['queryParamsType'];
		}

		// Adding the filter where
		if(!empty($filterWhereArray['query'])) {
			$where .= " AND " . $filterWhereArray['query'];
			$queryParams = array_merge($queryParams, $filterWhereArray['queryParams']);
			$queryParamsType .= $filterWhereArray['queryParamsType'];
		}

		// Get total count
		$whereArray = [
			'query' => $where,
			'queryParams' => $queryParams,
			'queryParamsType' => $queryParamsType
		];

		$count = $this->GetCountSecure( TBL_PREFIX.'issues as i','issue_id',$whereArray );

		// Get user pagination setting for issues
		$userPagination = app_get_user_pagination($_SESSION['userId']);
		$this->rowsPerPage = (!$userPagination)?$this->rowsPerPage:$userPagination;

		// Get pagination
		$page = http_extract_current_page(__FILE__);
		$url = http_site_url().'/'.$page['page_name'].'?'.http_get_query_string(array('searchtext','extended')).'&action=main&extended=true&searchtext='.$vars['searchtext'].'&';
		
		$this->pagination = html_pagination($vars['page'], $this->rowsPerPage, $this->dataCount, $url);

		// Query with all the tables to create combos dinamically		
		$sql_query = "
			( SELECT p.phase_id AS id, p.name AS name, 'phases' AS combo
			FROM " . TBL_PREFIX . "phases AS p
			ORDER BY phase_order)
			UNION ALL 
			( SELECT b.band_id AS id, b.name AS name, 'bands' AS combo
			FROM " . TBL_PREFIX . "bands AS b)
			UNION ALL
			( SELECT c.impact_category_id AS id, c.name AS name, 'impacts' as combo
			FROM " . TBL_PREFIX . "impact_categories AS c)
			UNION ALL
			( SELECT t.technical_prob_id AS id, t.name AS name, 'techprob' as combo
			FROM " . TBL_PREFIX . "technical_probability AS t)
			UNION ALL
			( SELECT o.oem_id AS id, o.name AS name, 'oems' as combo
			FROM " . TBL_PREFIX . "oems AS o)
			UNION ALL
			( SELECT t.technology_id AS id, t.name AS name, 'technologies' as combo
			FROM " . TBL_PREFIX . "technologies AS t)
			UNION ALL
			( SELECT f.functional_area_id AS id, CONCAT(f.name,':::',f.description) AS name, 'areas' as combo
			FROM " . TBL_PREFIX . "functional_areas AS f )
			UNION ALL
			( SELECT c.carrier_id AS id, c.name AS name, 'carriers' as combo
			FROM " . TBL_PREFIX . "carriers AS c )
			UNION ALL
			( SELECT t.technical_impact_id AS id, t.name AS name, 'techimpact' as combo
			FROM " . TBL_PREFIX . "technical_impact AS t)
			UNION ALL
			( SELECT c.category_id AS id, c.category_name AS name, 'categories' as combo
			FROM " . TBL_PREFIX . "functional_areas_categories AS c )
			UNION ALL
			( SELECT t.telus_impact_id AS id, t.name AS name, 'telusimpact' as combo
			FROM " . TBL_PREFIX . "telus_impact AS t )
			UNION ALL
			( SELECT t.status_id AS id, t.name AS name, 'telusstatus' as combo
			FROM " . TBL_PREFIX . "telus_status AS t 
			ORDER BY t.status_order, t.name LIMIT 50)
			UNION ALL
			( SELECT t.likelihood_id AS id, t.name AS name, 'likelihood' as combo
			FROM " . TBL_PREFIX . "likelihood AS t )
			UNION ALL
			( SELECT t.bounced_id AS id, t.name AS name, 'bounced' as combo
			FROM " . TBL_PREFIX . "bounced AS t )
			UNION ALL
			( SELECT o.oem_id AS id, o.name AS name, 'oems' as combo
			FROM " . TBL_PREFIX . "oems AS o )";

		$result = $DB_SECURE->query($sql_query);
		$rows = $result->findAll();

		foreach ($rows as $row) {
			${$row['combo']}[$row['id']] = $row['name'];
		}
		unset($row);
		//get brand info
		$sql_query = "
			SELECT brand_id AS id, brand_name AS name, 'brands' AS combo
			FROM " . TBL_PREFIX . "info_brands
			ORDER BY combo, name";

		$result = $DB_SECURE->query($sql_query);
		$rows = $result->findAll();

		foreach ($rows as $row) {
			${$row['combo']}[$row['id']] = $row['name'];
		}
				
		// Get phases categories
		$sql_query = "
		SELECT p.phase_id, p.name,
					c.phase_category_id, c.category_name
		FROM " . TBL_PREFIX . "phases as p 
		JOIN " . TBL_PREFIX . "phases_categories as c ON (c.phase_category_id = p.phase_category_id)
		ORDER BY p.phase_category_id, phase_order";

		$result = $DB_SECURE->query($sql_query);
		$rows = $result->findAll();	
		foreach ($rows as $row) {
			$phaseCategories[$row['phase_id']] = $row['category_name'];
		}
		unset($row);
	
		// Get the order
		list ($orderBy,$orderJoin) = self::GetColumnOrder( $vars['order'],$vars['order_type'] );
		//Create query based on fields
		foreach( $this->selFields as $f ){
			$selFields .= 'i.'.(string)$f.',';
		}		
		// If we made a search we do a different orderBy
		if(!empty($searchFieldArray) && !empty($searchFieldArray['query'])){
			$orderBy = 'ORDER BY i.number asc ';
		}	
		
		// if vendor group, then hide 'internal only' issues
		if ((int)$_SESSION['groupId']===5) {
			$where .= (empty($where))? 'status_internal=?': " AND status_internal=?";
			$queryParams[] = 0;
			$queryParamsType .= "i";
		}

		// Issues query
		$sql = "
			SELECT
				".$selFields."			  
				i.date_discovered,
				i.date_closed,
				u.email,
				CONCAT(u.firstname,' ',u.lastname) AS full_name,
				p.name as project_name
			FROM issues AS i
			JOIN projects p ON (p.project_id = i.project_id)
			JOIN users u ON (u.user_id = i.user_id)
			".$orderJoin."								
			".( ( !empty($where) )?'WHERE '.$where:'')."
			".$orderBy."
			LIMIT ".$this->pagination['from'].",".$this->pagination['to']."
		";

		unset($selFields);
		
		$queryArray = [
			'query' => $sql,
			'queryParams' => $queryParams,
			'queryParamsType' => $queryParamsType
		];
		parent::GetData_no_unclean_secure( $queryArray );
		//check if this is multibrand project
		$mb_project = true;
		if( $selectedProject>0 ) {
			$mb_project = app_mb_project($selectedProject);
		}
		
		// Create the cells template for every user field
		$htmlListFile = file_load_html( 'index_issues_list' );
		foreach ( $fields as $fieldName => $properties ){
			if (!$mb_project AND $properties[1]=='mb') continue;
			if($properties[0]){					
				$temp .= app_html_index_issues_cells($fieldName,$properties,$preferences);#CELL
				$x++;
			}
		}				
		$totalColumns=$x;#Total number of columns
		// Create the headers
		$HTMLIssuesHeader = self::CreateListHeader( $selectedProject );
		//
		if( sizeof($this->data) ){
			// Keys to replace in HTML code
			$infoKeys = array(
				'%issue.issue_id%','%issue.number%','%issue.mb_brands%','%issue.test_case%','%issue.brief%',
				'%issue.waived_by%','%issue.future_fix%','%issue.date_discovered%',
				'%issue.date_added%','%issue.found_sw_version%','%issue.found_hw_version%',
				'%issue.still_sw_version%','%issue.fixed_sw_version%','%issue.fixed_hw_version%',
				'%issue.date_closed%','%issue.prl%','%issue.technical_impact%',
				'%issue.found_phase_name%','%issue.still_phase_name%','%issue.fixed_phase_name%',
				'%issue.technology_name%','%issue.band_name%','%issue.carrier_name%',
				'%issue.oem_commit_fix_date%','%issue.technical_probability%','%issue.technical_total_impact%',
				'%issue.telus_bussiness_impact%','%issue.functional_area_name%','%issue.impact_category_name%',
				'%issue.likelihood_name%','%issue.bounced_name%','%issue.technical_impact_name%',
				'%issue.telus_impact_name%','%issue.waived_by_full_name%','%issue.priority%',
				'%issue.deleted%','%issue.project_name%','%issue.oem_name%',
				'%issue.status_name%','%issue.username%','%issue.category_name%',
				'%issue.technical_probability_name%','%issue.technical_description%',
				'%issue.oem_actions%','%issue.telus_actions%','%issue.telus_impact_description%',
				'%issue.isv_actions%','%issue.reporter_comments%','%issue.reported_by%',
				'%cell.color_1%','%cell.color_2%','%cell.color_3%','%cell.color_4%',				
				'%issues.url%',
				'%issue.potential_workaround%','%issue.likelihood_comments%',
				'%issue.client_impact_description%','%issue.date_modified%',
				'%issue.waived_phase_name%'
			);
			// Get columns' alternate colours
			for(  $i=1;$i<=4;$i++ )
				$preferences['view_column_color_'.$i.'_light'] = html_hex_lighter($preferences['view_column_color_'.$i],$ligtherFactor);
			//
			$x=0;
			$extraUrl = '&'.http_get_query_string(array('module'));//app_get_vars(array('order','order_type','page'));
			foreach( $this->data as $field=>$value ){
				// Get info with combos
				$value['category_name'] = $categories[$value['category_id']];
				$value['status_name'] = $telusstatus[$value['status_id']];
				
				$tempFA = explode(':::',$areas[$value['functional_area_id']]);
				$value['functional_area_name'] = $tempFA[0];
				$value['functional_area_desc'] = $tempFA[1];				
				
				$value['found_phase_name'] = $phases[$value['found_phase_id']];
				$value['still_phase_name'] = $phases[$value['still_phase_id']];
				$value['fixed_phase_name'] = $phases[$value['fixed_phase_id']];
				$value['waived_phase_name'] = $phases[$value['waived_phase_id']];
				$value['technology_name'] = $technologies[$value['technology_id']];
				$value['band_name'] = $bands[$value['band_id']];
				$value['carrier_name'] = $carriers[$value['carrier_id']];
				$value['technical_probability'] = $techprob[$value['technical_probability']];
				$value['technical_impact'] = $techimpact[$value['technical_impact']];
				$value['telus_bussiness_impact'] = $telusimpact[$value['telus_bussiness_impact']];				
				//
				$link = 'index.php?module=issues&action=edit&page='.$vars['page'].'&issueID='.$value['issue_id'].$extraUrl.'&searchtext='.urlencode($vars['searchtext']);
				// is it internal only issue?
				$internal_only = ($value['status_internal']==1)?'<br/>Internal Only':'';
				
				$issueLink = '<span><a href="'.$link.'" class="issue-link font-10" id="issue_link">'.$value['number'].'</a> '.$internal_only.'</span>';				
				// Highlight results only if we searched
				if( $vars['searchtext'] ){
					$value['brief'] = preg_replace('#(?!<.*)(?<!\w)(' . $highlight_match . ')(?!\w|[^<>]*(?:</s(?:cript|tyle))?>)#is', '<span class="word-highlight">\1</span>', $value['brief']);
					$value['technical_description'] = preg_replace('#(?!<.*)(?<!\w)(' . $highlight_match . ')(?!\w|[^<>]*(?:</s(?:cript|tyle))?>)#is', '<span class="word-highlight">\1</span>', $value['technical_description']);
				}
				// Memos
				$memoTechnicalDesc = empty($value['technical_description'])?HTML_WHITE_SPACE:$value['technical_description'];

				$memoOemActions = empty($value['oem_actions'])?HTML_WHITE_SPACE:$value['oem_actions'];
				$memoTelusActions = empty($value['telus_actions'])?HTML_WHITE_SPACE:$value['telus_actions'];
				$memoTelusImpactDesc = empty($value['telus_impact_description'])?HTML_WHITE_SPACE:$value['telus_impact_description'];
				$memoIsvActions = empty($value['isv_actions'])?HTML_WHITE_SPACE:$value['isv_actions'];
				$memoReporterComments = empty($value['reporter_comments'])?HTML_WHITE_SPACE:$value['reporter_comments'];
				$memoWorkAround = empty($value['potential_workaround'])?HTML_WHITE_SPACE:$value['potential_workaround'];
				$memoLikelihood = empty($value['likelihood_comments'])?HTML_WHITE_SPACE:$value['likelihood_comments'];
				$memoClientImpact = empty($value['client_impact_description'])?HTML_WHITE_SPACE:$value['client_impact_description'];
				//
				$WWRegExp = '/([^\s-]{25})([^\s-]{25})/';
				$browser = system_browser_version();
				if( $browser=='Firefox' ){ // Forced Wordwrap
					//$memoTechnicalDesc = preg_replace($WWRegExp,"$1-$2",$memoTechnicalDesc );
					$memoOemActions = preg_replace($WWRegExp,"$1-$2",$memoOemActions );
					$memoTelusActions = preg_replace($WWRegExp,"$1-$2",$memoTelusActions );
					$memoTelusImpactDesc = preg_replace($WWRegExp,"$1-$2",$memoTelusImpactDesc );
					$memoIsvActions = preg_replace($WWRegExp,"$1-$2",$memoIsvActions );
					$memoReporterComments = preg_replace($WWRegExp,"$1-$2",$memoReporterComments );					
					$memoWorkAround = preg_replace($WWRegExp,"$1-$2",$memoWorkAround );					
					$memoLikelihood = preg_replace($WWRegExp,"$1-$2",$memoLikelihood );					
					$memoClientImpact = preg_replace($WWRegExp,"$1-$2",$memoClientImpact );					
				}
				//Get Brand Names
				$mb_brands = explode(";",$value['mb_brands']);
				$selected_brands = '';
				foreach ($mb_brands AS $key) {
					$selected_brands .= $brands[$key].'<br/>';
				}	
				if ($selected_brands == '<br/>') {
					$selected_brands = 'N/A';
				}

				// Reformat Test Case value
				$value['test_case'] = str_replace('.',' ',$value['test_case']);			
				// Make yes or no fields
				$value['future_fix'] = ($value['future_fix'])?$this->lang['issues_select_future_fix_yes']:$this->lang['issues_select_future_fix_none'];
				// Values to replace (same order for infoKeys)
				$infoValues = array(			
					$value['issue_id'],
					$issueLink,
					$selected_brands,
					$value['test_case'],
					$value['brief'],
					$value['waived_by'],
					$value['future_fix'],					
					date(config_load('date_format_normal'),$value['date_discovered']),
					date(config_load('date_format_normal_time'),$value['date_added']),
					$value['found_sw_version'],
					$value['found_hw_version'],
					empty($value['still_sw_version'])?HTML_WHITE_SPACE:$value['still_sw_version'],
					empty($value['fixed_sw_version'])?HTML_WHITE_SPACE:$value['fixed_sw_version'],
					empty($value['fixed_hw_version'])?HTML_WHITE_SPACE:$value['fixed_hw_version'],
					($value['date_closed'])?date(config_load('date_format_normal'),$value['date_closed']):HTML_WHITE_SPACE,
					$value['prl'],
					$value['technical_impact'],					
					$phaseCategories[$value['found_phase_id']].' - '.$value['found_phase_name'],
					empty($value['still_phase_name'])?HTML_WHITE_SPACE:$phaseCategories[$value['still_phase_id']].' - '.$value['still_phase_name'],
					empty($value['fixed_phase_name'])?HTML_WHITE_SPACE:$phaseCategories[$value['fixed_phase_id']].' - '.$value['fixed_phase_name'],
					$value['technology_name'],
					$value['band_name'],
					$value['carrier_name'],
					$value['oem_commit_fix_date'],
					$value['technical_probability'],
					$value['technical_total_impact'],
					$value['telus_bussiness_impact'],
					'<span title="'.$value['functional_area_desc'].'">'.$value['functional_area_name'].'</span>',
					$value['impact_category_name'],
					$value['likelihood_name'],
					$value['bounced_name'],
					$value['technical_impact_name'],
					$value['telus_impact_name'],
					$value['waived_by_full_name'],
					empty($value['priority'])?'N/A':$value['priority'],
					$value['deleted'],
					$value['project_name'],
					$value['oem_name'],
					$value['status_name'],
					$value['full_name'],
					$value['category_name'],
					$value['technical_probability_name'],
					$memoTechnicalDesc,
					$memoOemActions,
					$memoTelusActions,
					$memoTelusImpactDesc,
					$memoIsvActions,
					$memoReporterComments,
					$value['reported_by'],
					($x%2)?$preferences['view_column_color_1']:$preferences['view_column_color_1_light'],
					($x%2)?$preferences['view_column_color_2']:$preferences['view_column_color_2_light'],
					($x%2)?$preferences['view_column_color_3']:$preferences['view_column_color_3_light'],
					($x%2)?$preferences['view_column_color_4']:$preferences['view_column_color_4_light'],
					$link,
					$memoWorkAround,
					$memoLikelihood,
					$memoClientImpact,
					date(config_load('date_format_normal_time'),$value['date_modified']),
					empty($value['waived_phase_name'])?HTML_WHITE_SPACE:$phaseCategories[$value['waived_phase_id']].' - '.$value['waived_phase_name'],
				);
				$dynamicCells = str_replace( $infoKeys,$infoValues,$temp );
				unset($infoValues);			
				// Opening rows
				$HTMLIssuesList .= ($x>0)?app_html_close_tr().app_index_html_open_tr($value['issue_id']):app_index_html_open_tr($value['issue_id']);
				//Create or prepend cells
				$HTMLIssuesList .= self::ExtraCells( $extraCellHTML,$value );
				// All projects?, force project name column
				if( $selectedProject==-1 ){
					$color = ($x%2)?$preferences['view_column_color_4']:$preferences['view_column_color_4_light'];
					$HTMLIssuesList .= '<td width="'.$this->extraCellsWidths['project_name'].'px" align="center" class="font-10 my-index-td" style="background-color:'.$color.';">'.$value['project_name'].'</td>';
				}
				// Concat created cells
				$HTMLIssuesList .= $dynamicCells;				
				// Forced values (calculations) and get color for column
				$color = ($x%2)?$preferences['view_column_color_'.(($totalColumns % 4)+1).'']:$preferences['view_column_color_'.(($totalColumns % 4)+1).'_light'];
				$HTMLIssuesList .= self::CalculatedFields($value,$color);				
				$x++;
			}
		}else{
			$HTMLIssuesList = parent::SetNoRecordsFound('table',(count($this->fields)+1));
		}
		// Sum extra fields to columnSize
		$columnSize += array_sum($this->extraCellsWidths); 
		//
		$this->fields = array();
		$this->data = array();
		// Set export URL
		$extra = '&project='.$selectedProject.'&searchtext='.$vars['searchtext']; //.app_get_vars();
		$exportUrl = http_site_url(false,true).'?module=export&action=excel'.$extra;

		// Set some hidden inputs
		$hiddens = html_input_hiddens(
			array(
				'order' => $vars['order'],
				'order_type' => $vars['order_type']
			)
		);
		//
		$filterSaveUrl = '&searchtext='.urlencode($vars['searchtext']).'&'.http_get_query_string(array('module'));
		$tipUrl = '&searchtext='.urlencode($vars['searchtext']).'&project='.$selectedProject.'&'.http_get_query_string(array('module','project'));
		$newIssuesUrl = http_site_url(false,true).'?module=index&action=main&order=date_modified&order_type=desc&recent=true'.'&'.app_get_vars(array('project'));
		list( $filterIconParent,$filterIconSet ) = app_users_headers_preferences($_SESSION['userId']);
		// Information to replace in template
		$htmlInfo = array(
			'issues.header' 				=> $HTMLIssuesHeader,	
			'issues.list' 					=> $HTMLIssuesList,
			'index.project_id' 				=> $vars['project'],
			'issues.box.projects' 			=> app_html_select_options_homepage( $projects,$selectedProject ),
			'issues.box.projects_vendors' 	=> app_html_select_options_homepage_vendors( $projects,$selectedProject ),
			'issues.box.profiles' 			=> app_profiles_html_select_options( $profiles,$selectedProfile ),
			'issues.table.width' 		=> $columnSize,
			'index.export.url' 			=> $exportUrl,
			'issues.filter.status'	=> $vars['f_status'],
			'issues.filter.category'=> $vars['f_category'],
			'issues.filter.priority'=> $vars['f_priority'],
			'issues.filter.phase'		=> $vars['f_phase'],
			'issues.filter.fix'			=> $vars['f_fix'],
			'issues.filter.brand'	=> $vars['f_brand'],
			'issues.filter.status_internal'	=> $vars['f_status_internal'],
			
			'index.filters.data'		=> self::JavascriptFiltersData(),
			'index.custom_filters.data'		=> self::JavascriptPreferencesFiltersData(),
			'index.search_filters.data'		=> self::JavascriptSearchFilter(),
			
			'index.js_index_icon_parent'=> $filterIconParent,
			'index.js_index_icon_set'		=> $filterIconSet,
			
			'index.search.clear'		=> empty($searchField)?'':'<a class="search-clear" href="index.php?module=index&action=main&project='.$_SESSION['lastProject'].'">'.$this->lang['search_clean_results'].'</a>',
			'index.filter.save'			=> (!$filtered)?'<img id="filters-save-dis" class="img-pad-up" src="templates/original/images/filters_save_disabled.png" width="16" height="16" alt="'.$this->lang['index_filters_alt'].'" title="'.$this->lang['index_filters_asve_disabled'].'"/>':'<a id="filters-save" class="img-pad-up" href="index.php?module=account&action=save_filter&page='.$vars["page"].''.$filterSaveUrl.'"><img id="filters-save-img" src="templates/original/images/filters_save.png" width="16" height="16" alt="'.$this->lang['index_filters_alt'].'" title="'.$this->lang['index_filters_asve'].'" border="0" /></a>',
			'index.box.filters' 		=> $comboFilters,
			'index.tip.url'					=> $filterSaveUrl,
			'index.new.url'					=> $newIssuesUrl,
			
			'index.export.buttons'	=> app_users_export_permission($_SESSION['userId'],$exportUrl,$tipUrl),

			'index.hiddens'		=> $hiddens,
		);
		// Set the window title
		$Session->title = $this->lang['index_window_title'];		
		// Parse the file
		$this->HTML  = html_format( file_load_html( 'index' ),$this->lang,$htmlInfo );
		if( $preferences['header_icon_set']=='th-line' )
			$this->legend = html_format( file_load_html( 'index_legend' ),$this->lang,$htmlInfo );
		// Set the last project view, so we can parse it and add it to the menu button

		$this->extraQueryString = array();
		$this->extraQueryString['index'] = '&project='.$_SESSION['lastProject'];
		$this->extraQueryString['issues'] = '&filterId='.(int)$vars['filterId'];

		// Assign session vars
		$Session->AssignVars( array('lastProject'=>$selectedProject) );		
		// Audit
		app_audit($this->lang['system_audit_view_issues']);
		// Set cookies
		http_set_cookie('initproject',$selectedProject);
		http_set_cookie('initprofile',$selectedProfile);
		http_set_cookie('initfilter',$vars['filterId']);		
		return true;
	}
	/**
	 * Create HTML for columns with calculated data
	 * @param array Database information
	 * @param string Hex color for column
	 * @return string HTML columns
	 */
	private function CalculatedFields( $row,$columnColor ){
		$html = '';
		// Duration
		if( $row['date_discovered'] ){
			$dateTo = ( $row['date_closed']>1 )?$row['date_closed']:time();
			$html = '<td class="font-10 my-index-td" align="center" onclick="" style="background-color:'.$columnColor.';" width="'.$this->extraCellsWidths['date_discovered'].'px">'.telus_date_diff($row['date_discovered'],$dateTo,'days').'</td>';
		}				
		return $html;
	} 
	/**
	 * Creates the headers for the listing
	 * @return string HTML header list 
	 * @param int Project ID
	 */
	private function  CreateListHeader($project){
		global $DB,$fields,$vars;

		$x = 0;
		$HTMLIssuesHeader = '<th id="" width="'.$this->extraCellsWidths['delete_column'].'px">&nbsp;</th>';		
		// Want to see all projects?
		if( $project==-1 ){
			$HTMLIssuesHeader .= '<th id="" width="'.$this->extraCellsWidths['project_name'].'px">
				<div class="header-filter" style="line-height:20px;height:90%;width:100%;text-align:center;border:0px dashed #000;">
					<li>
						<span class="header-filter-arrow" rel="project_name"><a href="#" class="order-header" title="{index_project_name}">{index_project_name}</a></span>
					</li>
				</div>
			</th>';
		}		
		if( empty($vars['order_type']) ){
			$type='ASC';
		}elseif( $vars['order_type']=='DESC' ){
			$type='ASC';
		}else{
			$type='DESC';
		}
		//check if this is multibrand project
		$mb_project = true;
		if( $project>0 ) {
			$mb_project = app_mb_project($project);
		}
		
		//
		foreach( $fields as $field=>$properties ){	
			if( !$fields[$field][0] OR ($properties[1]=="mb" AND !$mb_project)) continue;			
			$header = (!empty($this->lang['field_'.$field])?$this->lang['field_'.$field]:$field);
			$header = '<div class="header-filter" style="line-height:15px;width:100%;text-align:center;border:0px dashed #000;">
				<ul>
					<li class="header-filter-arrow-icon">
						<span class="header-filter-arrow" rel="'.$field.'"><a href="#" class="order-header" title="'.$header.'">'.app_truncate_header($header,$properties[2]).'</a></span>
					</li>
				</ul>
			</div>';			
			$HTMLIssuesHeader .= app_html_open_th(($properties[2])).$header.app_html_close_th();
		}		
		// Duration header?
		$HTMLIssuesHeader .= app_html_open_th($this->extraCellsWidths['date_discovered']).$this->lang['issues_days_open'].app_html_close_th();
		
		return $HTMLIssuesHeader;
	}
	/**
	 * Create the extra cells for every row
	 * @param string HTML code
	 * @param array Record information
	 * @return string HTML with extra cells
	 */
	private function ExtraCells($html,$row){
		global $DB_SECURE;		
		$_attachments = '';
		/*
		#Get attachment per issue
		
		$sql_query = "
			SELECT COUNT(attachment_id) as total
			FROM " . TBL_PREFIX . "attachments 
			WHERE module = ?
			AND related_id = ?";

		$sqlParams = [
			'issues',
			(int)$row['issue_id']
		];
		$sqlParamsType = "si";

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$_attach = $result->findOne();

		if( (int)$_attach['total'] > 0 ){
			$_attachments = '<a href="index.php?module=issues&action=edit&page=&issueID='.(int)$row['issue_id'].'&project='.(int)$row['project_id'].'&attachments=true#attachments" rel="" class="font-10" title="List attachments"><img src="templates/original/images/attach.png" width="16" height="16" alt="Attachments" border="0" class="pointer" /></a>';
		}
		*/
		$infoKeys = array(
			'%issue.number%','%issue.id%','%issue.deleted%',
			'%project.id%','%project.name%','%issue.message.delete%',
			'%issue.attachments%',
			'%token%'
		);
		$infoValues = array(
			(int)$row['number'],
			(int)$row['issue_id'],
			(int)$row['deleted'],
			(int)$row['project_id'],
			(int)$row['project_name'],
			sprintf($this->lang['issues_message_delete'],$row['number']),
			$_attachments,
			$_SESSION['csrf_token']
		);
		return str_replace( $infoKeys,$infoValues,$html );		
	}
	/**
	 * Get the order we want for columns
	 * @param string Field to order by
	 * @param string Order type [ desc | asc ]
	 * @return string SQL for query 
	 */
	private function GetColumnOrder( $field,$type ){
		$a = array(
			'number' => array('i.number',''),
			'mb_brands' => array("(SELECT GROUP_CONCAT(brand_name SEPARATOR ',') FROM info_brands WHERE FIND_IN_SET(brand_id,REPLACE(i.mb_brands,';',',')) != 0 GROUP BY '1' ORDER BY brand_name)",''),
			'brief' => array('i.brief',''),
			'priority' => array('i.priority',''),
			'reported_by' => array('i.reported_by',''),
			'status_name' => array('myJoin.name','LEFT JOIN '.TBL_PREFIX.'telus_status AS myJoin ON (myJoin.status_id=i.status_id)'),
			'category_name' => array('myJoin.category_name','LEFT JOIN '.TBL_PREFIX.'functional_areas_categories AS myJoin ON (myJoin.category_id=i.category_id)'),
			'functional_area_name' => array('myJoin.name','LEFT JOIN '.TBL_PREFIX.'functional_areas AS myJoin ON (myJoin.functional_area_id=i.functional_area_id)'),
			'username' => array('full_name',''),
			'date_discovered' => array('i.date_discovered',''),
			'found_phase_name' => array('myJoin.name','LEFT JOIN '.TBL_PREFIX.'phases AS myJoin ON (myJoin.phase_id=i.found_phase_id)'),
			'found_sw_version' => array('i.found_sw_version',''),
			'still_phase_name' => array('myJoin.name','LEFT JOIN '.TBL_PREFIX.'phases AS myJoin ON (myJoin.phase_id=i.still_phase_id)'),
			'still_sw_version' => array('i.still_sw_version',''),
			'fixed_phase_name' => array('myJoin.name','LEFT JOIN '.TBL_PREFIX.'phases AS myJoin ON (myJoin.phase_id=i.fixed_phase_id)'),
			'fixed_sw_version' => array('i.fixed_sw_version',''),
			'date_closed' => array('i.date_closed',''),
			'technology_name' => array('myJoin.name','LEFT JOIN '.TBL_PREFIX.'technologies AS myJoin ON (myJoin.technology_id=i.technology_id)'),
			'band_name' => array('myJoin.name','LEFT JOIN '.TBL_PREFIX.'bands AS myJoin ON (myJoin.band_id=i.band_id)'),
			'carrier_name' => array('myJoin.name','LEFT JOIN '.TBL_PREFIX.'carriers AS myJoin ON (myJoin.carrier_id=i.carrier_id)'),				
			'project_name' => array('p.name',''),
			'reported_by' => array('reported_by',''),
			'technical_description' => array('technical_description',''),
			'date_modified' => array('i.date_modified','')
		);
		
		if( empty( $a[$field][0] ) ){
			$order = 'ORDER BY date_added DESC,i.number DESC';
			$join = '';
		}else{
			$order = 'ORDER BY '.$a[$field][0].' '.$type;
			$join = $a[$field][1];
		}		
		return array($order,$join);
	}
	/**
	* Gets the filters for every column in the header
	*/
	private function JavascriptFiltersData(){
		global $DB_SECURE,$vars;

		// Where clauses
		$value = $vars['f_category'];
		if (!empty($value)) {
			array_walk($value,'app_add_quotes');
		}

		$query_FunctionalAreas = "";
		$queryParams_FunctionalAreas = [];
		$queryParamsType_FunctionalAreas = "";
		
		$query_ProjectId = "";
		$queryParams_ProjectId = [];
		$queryParamsType_ProjectId = "";

		if($value) {
			$placeholders = implode(',', array_fill(0, count($value), '?'));
			$query_FunctionalAreas .= "category_id IN ($placeholders)";
			$queryParams_FunctionalAreas = array_map('intval', $value);
			$queryParamsType_FunctionalAreas .= str_repeat("i", count($value));
		}
		
		// Try to get project from query query string, if not from preferences.. not set? from cookie
		$selectedProject 	= 0;
		if( empty($vars['project']) ){
			$selectedProject = empty($preferences['project'])? http_get_cookie('initproject') : $preferences['project'];
		}else{
			$selectedProject = $vars['project'];
		}

		if($selectedProject > 0) {
			$query_ProjectId .= "project_id=?";
			$queryParams_ProjectId[] = (int)$selectedProject;
			$queryParamsType_ProjectId .= "i";
		}
		
		// Init combos
		$fPriority 	= array(1=>$this->lang['index_filter_priority_1'],2=>$this->lang['index_filter_priority_2'],3=>$this->lang['index_filter_priority_3'],4=>$this->lang['index_filter_priority_4']);	
		
		//Queries
		$queries = array(
			[
					"query" => "SELECT t.status_id AS id, t.name AS name, 'f_status' as filter_name, 'status_name' as header_name 
											FROM " . TBL_PREFIX . "telus_status AS t 
											ORDER BY t.status_order, t.name",
					"params" => [],
					"types" => ""
			],
			[
					"query" => "SELECT brand_id AS id, brand_name AS name, 'f_brand' as filter_name, 'mb_brands' as header_name 
											FROM " . TBL_PREFIX . "info_brands AS ib",
					"params" => [],
					"types" => ""
			],
			[
					"query" => "SELECT phase_id AS id, CONCAT(category_name,'::',name) AS name, 'f_phase' as filter_name, 'found_phase_name' as header_name 
											FROM " . TBL_PREFIX . "phases AS p 
											JOIN " . TBL_PREFIX . "phases_categories AS c USING(phase_category_id)
											ORDER BY c.phase_category_id, phase_order",
					"params" => [],
					"types" => ""
			],
			[
					"query" => "SELECT DISTINCT(user_id) AS id, CONCAT(firstname,' ',lastname) AS name, 'f_submitter' AS filter_name, 'username' AS header_name 
											FROM " . TBL_PREFIX . "users AS u 
											JOIN " . TBL_PREFIX . "issues AS i USING (user_id) 
											" . ($query_ProjectId ? " WHERE " . $query_ProjectId : "") . " 
											ORDER BY CONCAT(firstname,' ',lastname)",
					"params" => $query_ProjectId ? $queryParams_ProjectId : [],
					"types" => $query_ProjectId ? $queryParamsType_ProjectId : ""
			],
			[
					"query" => "SELECT DISTINCT(reported_by) AS id, reported_by AS name, 'f_reported' AS filter_name, 'reported_by' AS header_name 
											FROM " . TBL_PREFIX . "issues AS i 
											" . ($query_ProjectId ? " WHERE " . $query_ProjectId : "") . "
											ORDER BY reported_by",
					"params" => $query_ProjectId ? $queryParams_ProjectId : [],
					"types" => $query_ProjectId ? $queryParamsType_ProjectId : ""
			],
			[
					"query" => "SELECT DISTINCT(waived_by) AS id, waived_by AS name, 'f_waived_by' AS filter_name, 'waived_by' AS header_name 
											FROM " . TBL_PREFIX . "issues AS i 
											WHERE LENGTH(waived_by) > 1 
											" . ($query_ProjectId ? "AND " . $query_ProjectId : "") . "
											ORDER BY waived_by",
					"params" => $query_ProjectId ? $queryParams_ProjectId : [],
					"types" => $query_ProjectId ? $queryParamsType_ProjectId : ""
			],
			[
					"query" => "SELECT category_id AS id, category_name AS name, 'f_category' as filter_name, 'category_name' as header_name 
											FROM " . TBL_PREFIX . "functional_areas_categories 
											ORDER BY category_name",
					"params" => [],
					"types" => ""
			],
			[
					"query" => "SELECT functional_area_id AS id, CONCAT(category_name,'::',name) AS name, 'f_functional_area' as filter_name, 'functional_area_name' as header_name 
											FROM " . TBL_PREFIX . "functional_areas AS f 
											JOIN " . TBL_PREFIX . "functional_areas_categories AS c USING(category_id) 
											" . ($query_FunctionalAreas ? " WHERE " . $query_FunctionalAreas : "") . " 
											ORDER BY category_id, name",
					"params" => $query_FunctionalAreas ? $queryParams_FunctionalAreas : [],
					"types" => $query_FunctionalAreas ? $queryParamsType_FunctionalAreas : ""
			],
			[
					"query" => "SELECT technology_id AS id, name AS name, 'f_technology' as filter_name, 'technology_name' as header_name 
											FROM " . TBL_PREFIX . "technologies 
											ORDER BY name",
					"params" => [],
					"types" => ""
			],
			[
					"query" => "SELECT band_id AS id, name AS name, 'f_band' as filter_name, 'band_name' as header_name 
											FROM " . TBL_PREFIX . "bands 
											ORDER BY name",
					"params" => [],
					"types" => ""
			],
			[
					"query" => "SELECT carrier_id AS id, name AS name, 'f_carrier' as filter_name, 'carrier_name' as header_name 
											FROM " . TBL_PREFIX . "carriers 
											ORDER BY name",
					"params" => [],
					"types" => ""
			],
			[
					"query" => "SELECT technical_impact_id AS id, name AS name, 'f_tech_impact' as filter_name, 'technical_impact' as header_name 
											FROM " . TBL_PREFIX . "technical_impact 
											ORDER BY internalorder",
					"params" => [],
					"types" => ""
			],
			[
					"query" => "SELECT technical_prob_id AS id, name AS name, 'f_tech_prob' as filter_name, 'technical_probability' as header_name 
											FROM " . TBL_PREFIX . "technical_probability 
											ORDER BY internalorder",
					"params" => [],
					"types" => ""
			],
			[
					"query" => "SELECT phase_id AS id, CONCAT(category_name,'::',name) AS name, 'f_phase' as filter_name, 'found_phase_name' as header_name 
											FROM " . TBL_PREFIX . "phases AS p 
											JOIN " . TBL_PREFIX . "phases_categories AS c USING(phase_category_id) 
											ORDER BY c.phase_category_id, phase_order",
					"params" => [],
					"types" => ""
			],
			[
					"query" => "SELECT DISTINCT(found_sw_version) AS id, found_sw_version AS name, 'f_found_sw_version' AS filter_name, 'found_sw_version' AS header_name 
											FROM " . TBL_PREFIX . "issues AS i 
											WHERE found_sw_version IS NOT NULL AND found_sw_version <> '' 
											" . ($query_ProjectId ? "AND " . $query_ProjectId : "") . " 
											ORDER BY found_sw_version",
					"params" => $query_ProjectId ? $queryParams_ProjectId : [],
					"types" => $query_ProjectId ? $queryParamsType_ProjectId : ""
			],
			[
					"query" => "SELECT DISTINCT(found_hw_version) AS id, found_hw_version AS name, 'f_found_hw_version' AS filter_name, 'found_hw_version' AS header_name 
											FROM " . TBL_PREFIX . "issues AS i 
											WHERE found_hw_version IS NOT NULL AND found_hw_version <> '' 
											" . ($query_ProjectId ? "AND " . $query_ProjectId : "") . " 
											ORDER BY found_hw_version",
					"params" => $query_ProjectId ? $queryParams_ProjectId : [],
					"types" => $query_ProjectId ? $queryParamsType_ProjectId : ""
			],
			[
					"query" => "SELECT phase_id AS id, CONCAT(category_name,'::',name) AS name, 'f_phase_still' as filter_name, 'still_phase_name' as header_name 
											FROM " . TBL_PREFIX . "phases AS p 
											JOIN " . TBL_PREFIX . "phases_categories AS c USING(phase_category_id) 
											ORDER BY c.phase_category_id, phase_order",
					"params" => [],
					"types" => ""
			],
			[
					"query" => "SELECT DISTINCT(still_sw_version) AS id, still_sw_version AS name, 'f_still_sw_version' AS filter_name, 'still_sw_version' AS header_name 
											FROM " . TBL_PREFIX . "issues AS i 
											WHERE still_sw_version IS NOT NULL AND still_sw_version <> '' 
											" . ($query_ProjectId ? "AND " . $query_ProjectId : "") . " 
											ORDER BY still_sw_version",
					"params" => $query_ProjectId ? $queryParams_ProjectId : [],
					"types" => $query_ProjectId ? $queryParamsType_ProjectId : ""
			]
		);

		$filters = "";
		foreach ($queries as $queryData) {
			$result = $DB_SECURE->query($queryData['query'], $queryData['params'], $queryData['types']);
			$rows = $result->findAll();
			
			$i = 0;
			if (!empty($rows)) {
				foreach ($rows as $row) {
					if ($i < 1) {
						$filters .= 'filters_headers[\'' . htmlspecialchars($row['header_name'], ENT_QUOTES, 'UTF-8') . '\'] = {"name":"' . htmlspecialchars($row['filter_name'], ENT_QUOTES, 'UTF-8') . '","data":[';
					}
					$filters .= '["' . urlencode($row['id']) . '","' . htmlspecialchars(string_truncate($row['name'], 25), ENT_QUOTES, 'UTF-8') . '"],';
					$i++;
				}
				$filters = rtrim($filters, ',') . ']};' . "\n";
			}
		}

		//add in internal_only fiilter
		$filters .= 'filters_headers[\'number\'] = {"name":"f_status_internal","data":[';
		$filters .= '["1","Internal Only"],';
		$filters = preg_replace('/,$/','',$filters).']}'."\n";
		//
		$i=0;
		foreach($fPriority as $k=>$v){
			if( $i<1 ){
				$filters .= 'filters_headers[\'priority\'] = {"name":"f_priority","data":[';
			}
			$filters .= '["'.$k.'","'.string_truncate($v,25).'"],';
			$i++;
		}
		$filters = preg_replace('/,$/','',$filters).']}'."\n";
		return $filters;
	}
	/**
	* Gets filters from users' preferences
	* 
	* @return string URI type variables
	*/
	private function JavascriptPreferencesFiltersData(){
		$filters = '';
		$preferences = app_get_users_preferences($_SESSION['userId']);		
		foreach( $preferences as $k=>$v ){
			if( substr( $k,0,2 )=='f_' && !empty( $v ) ){			
				$filters .= '&'.$k.'[]='.$v;
			}
		}
		return $filters;
	}
	/**
	* Gets filters from search
	* 
	* @return string URI type variables
	*/
	private function JavascriptSearchFilter(){
		global $vars;
		$filters = '';
		$filters .= '&searchtext='.urlencode( $vars['searchtext'] );
		return $filters;
	}
}
?>