<?php
/**
* $Id: class.index.php 145 2010-02-23 22:21:23Z x124246 $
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
			case('main'):
				self::ShowIndex();
			break;
			case('detail'):
				self::ShowDetail();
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
		global $DB,$Session,$vars;
		global $fields;
		
		// Init vars
		$x=0;
		$ligtherFactor = 30;# For ligther background on cells
		$preferences = app_get_users_preferences($_SESSION['userId']);
		$HTMLIssuesHeader = '';
		$HTMLIssuesList 	= '';
		$selectedProfile 	= 0;
	
		if( $vars['profile']==='' || !isset($vars['profile']) ){
			$pc = http_get_cookie('initprofile');
			$selectedProfile = empty($pc)?0:(int)$pc;
		}else{
			$selectedProfile = $vars['profile'];
		}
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
		// Combo for projects
		$projects = app_get_user_projects( $_SESSION['userId'],true );
		// Set search condition (if exists)
		$searchField = app_get_quick_search_full_text( $vars['searchtext'],array('brief','technical_description') );
		// Search words to highlight
		foreach (explode(' ', trim($vars['searchtext'])) as $word){
			if (trim($word))		{
				$word = str_replace('\*', '\w+?', preg_quote($word, '#'));
				$word = preg_replace('#(^|\s)\\\\w\*\?(\s|$)#', '$1\w+?$2', $word);
				$highlight_match .= (($highlight_match != '') ? '|' : '') . $word;
			}
		}
		$highlight = urlencode($vars['searchtext']);
		// Query condition
		if( $selectedProject>=0 )
			$where = 'i.project_id='.$selectedProject.( empty($searchField)?'':' AND '.$searchField );
		elseif( $selectedProject==-1 )
			$where = 'i.project_id IN ('.implode(',',array_keys($projects)).')'.( empty($searchField)?'':' AND '.$searchField );			
		$where .= ( ( empty($where) || empty($filterWhere) )?'':' AND '.$filterWhere );

		// Get total count
		$this->GetCount( TBL_PREFIX.'issues as i','issue_id',$where );		
		// Get user pagination setting for issues
		$userPagination = app_get_user_pagination($_SESSION['userId']);
		$this->rowsPerPage = (!$userPagination)?$this->rowsPerPage:$userPagination;
		// Get pagination
		$page = http_extract_current_page();
		$url = http_site_url().'/mobile/'.$page['page_name'].'?'.http_get_query_string(array('searchtext','extended')).'&action=main&extended=true&searchtext='.$vars['searchtext'].'&';
		$this->pagination = html_pagination( $vars['page'],$this->rowsPerPage,$this->dataCount,$url );
		// Issues query
		$sql = "
			SELECT
				i.issue_id
				,i.number
				,i.brief
			  ,i.date_discovered
				,i.date_closed				
				,p.name as project_name
			 FROM issues AS i
				JOIN projects p ON (p.project_id = i.project_id)
			".( ( !empty($where) )?'WHERE '.$where:'')."			
			ORDER BY issue_id DESC
			LIMIT ".$this->pagination['from'].",".$this->pagination['to']."				
		";
		// Get Data
		parent::GetData( $sql );
		//
		if( sizeof($this->data) ){
			$htmlListFile = file_load_html( 'index_issues_list' );
			$x=0;
			foreach( $this->data as $field=>$value ){
				$htmlInfo = array(
					'issue.id' 			=> $value['issue_id'],
					'issue.number' 	=> $value['number'],
					'issue.brief' 	=> $value['brief'],
					'issue.link'		=> http_site_url(false,false).'/mobile/index.php?module=index&action=detail&page='.(int)$vars['page'].'&id='.$value['issue_id'].'&project='.(int)$vars['project'],
					'system.class' 	=> ( ($x++ % 2)?'bg-white':'bg-blue' ),
				);
				$HTMLList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );					
			}
		}else{
			$HTMLList = parent::SetNoRecordsFound();
		}
		// Set some hidden inputs
		$hiddens = html_input_hiddens(
			array(
				
			)
		);		
		// Create project HTML list
		foreach( $projects as $id=>$name ){
			$projectHtmlList .= '<li class="project"><a href="index.php?module=index&action=mobile_main&project='.$id.'">'.$name.'</a></li>';
		}		
		//Get project information
		if( $selectedProject>0 ){
			$sql = $DB->sql_query("
				SELECT name
				FROM ".TBL_PREFIX."projects
				WHERE project_id=".$selectedProject."
			");
			$infoProject = $DB->sql_fetch($sql);
		}else{
			$infoProject['name'] = 'All Projects';
		}		
		// Information to replace in template
		$htmlInfo = array(
			'issues.list' 				=> $HTMLList,
			'project.project_id' 	=> $vars['project'],
			'project.name' 				=> $infoProject['name'],#taken from the las iteration in list
			'issues.box.projects' => $projectHtmlList,		
			
			'index.hiddens'		=> $hiddens,
		);
		// Set the window title
		$Session->title = $this->lang['index_window_title'];		
		// Parse the file
		$this->HTML  = html_format( file_load_html( 'index' ),$this->lang,$htmlInfo );				
		// Set the last project view, so we can parse it and add it to the menu button
		$this->extraQueryString['index'] = '&project='.$_SESSION['lastProject'];
		// Assign session vars
		$Session->AssignVars( array('lastProject'=>$selectedProject) );
		// Audit
		app_audit($this->lang['system_audit_view_issues']);
		// Set cookies
		http_set_cookie('initproject',$selectedProject);
		return true;
	}
	/**
	 * Show the detail view for mobile issue
	 * @returns bool
	 */
	private function ShowDetail(){
		global $DB,$Session,$vars;		
		
		// Issues query
		$sql = "
			SELECT * 
			FROM ".TBL_PREFIX."view_issues2
			WHERE issue_id=".(int)$vars['id']."
		";
		// Get Data
		parent::GetData( $sql );
		$infoIssue = $this->data[0];
		// Information to replace in template
		$htmlInfo = array(
			'issue.number' 	=> $infoIssue['number'],
			'issue.project' => $infoIssue['project_name'],
			'issue.reported_by' => $infoIssue['reported_by'],
			'issue.submitter' => $infoIssue['full_name'],
			'issue.status' => $infoIssue['status_name'],
			'issue.brief' => $infoIssue['brief'],
			'issue.description' => $infoIssue['technical_description'],
			'issue.category' => $infoIssue['category_name'],
			'issue.functional_area' => $infoIssue['functional_area_name'],
			'issue.discovered_date' => date_human_readable($infoIssue['date_discovered']),
			'issue.found_phase' => $infoIssue['found_phase_name'],
			'issue.found_sw_version' => $infoIssue['found_sw_version'],
			'issue.found_hw_version' => $infoIssue['found_hw_version'],
			'issue.test_case' => $infoIssue['test_case'],
			'issue.still_in_phase' => $infoIssue['still_phase_name'],
			'issue.still_sw_version' => $infoIssue['still_sw_version'],
			'issue.technology' => $infoIssue['technology_name'],
			'issue.band' => $infoIssue['band_name'],
			'issue.carrier' => $infoIssue['carrier_name'],
			'issue.tech_impact' => $infoIssue['technical_impact_name'],
			'issue.tech_prob' => $infoIssue['technical_probability_name'],
			'issue.tech_priority' => $infoIssue['technical_total_impact'],
			
			'issue.telus_priority' => $infoIssue['priority'],
			'issue.telus_impact' => $infoIssue['telus_impact_name'],
			'issue.date_closed' => ($infoIssue['date_closed'])?date_human_readable($infoIssue['date_closed']):'',
			'issue.fixed_sw_version' => $infoIssue['fixed_sw_version'],
			'issue.fixed_in_phase' => $infoIssue['fixed_phase_name'],
			'issue.future_fix' => ($infoIssue['future_fix'])?$this->lang['index_filter_fix_yes']:$this->lang['index_filter_fix_no'],
			'issue.waived_by' => $infoIssue['waived_by'],
			
			'issue.telus_impact_description' => $infoIssue['telus_impact_description'],
			'issue.reporter_comments' => $infoIssue['reporter_comments'],
			'issue.telus_comments' => $infoIssue['telus_actions'],
			'issue.isv_comments' => $infoIssue['isv_actions'],
			'issue.oem_actions' => $infoIssue['oem_actions'],
			
			'project.id' => $infoIssue['project_id']
		);
		// Set the window title
		$Session->title = $this->lang['index_window_title'];		
		// Parse the file
		$this->HTML  = html_format( file_load_html( 'index_issue_detail' ),$this->lang,$htmlInfo );				
		// Set the last project view, so we can parse it and add it to the menu button
		$this->extraQueryString['index'] = '&project='.$_SESSION['lastProject'];
		// Assign session vars
		$Session->AssignVars( array('lastProject'=>$selectedProject) );
		// Audit
		app_audit($this->lang['system_audit_view_issues']);
		return true;
	}
}
?>