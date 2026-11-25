<?php
include_once("class.storage.php");
require '/var/www/html/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;


/**
* $Id: class.tip.php 253 2020-04-28 17:49:11Z x119808 $
* Class for TIP documents
*
* This file contains all the functions for auditing TIP documents creation
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @version 1.0
* @package IssuesTracker
* @subpackage Modules
* @copyright Copyright (C) 2009 TELUS. All rights reserved.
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
class Tip extends Data{
	/**
	 * 
	 * @var string
	 */
	var $NoData = '** NO DATA **';
	/**
	 * 
	 * @var string
	 */
	var $TIPTextNumber = '';
	/**
	 * 
	 * @var string
	 */
	var $TIPTextScope = 'This TIP addresses current Technical Issues with the ';
	/**
	 * 
	 * @var string
	 */
	var $TIPTextInfo = 'Refer to attached Issues List for Outstanding Items';	
	/**
	 * 
	 * @var string
	 */
	var $TIPTextComments = '';
	/**
	 * 
	 * @var object
	 */
	var $workbook = null;
	/**
	 * 
	 * @var int
	 */
	var $column = 0;
	/**
	 * 
	 * @var int
	 */
	var $row = 0;
	/**
	 * 
	 * @var int
	 */
	var $counter= 1;
	/**
	 * 
	 * @var string
	 */
	var $TIPTextHeader = 'TS Wireless Devices, Program Planning & Mgmt';
	/**
	 * 
	 * @var string
	 */
	var $TIPTextVersion = 'TIP Version 7.0';
	/**
	 * 
	 * @var array
	 */
	var $TIPTechnicalInfo = array();
	/**
	 * 
	 * @var int
	 */
	var $tipAutoNumber=1;
	/**
	 * 
	 * @var string
	 */
	var $FileHeaderText='&A';
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $vars;
		
		// Set class vars
		$this->module = $vars['module']; 
		$this->action = (isset($vars['doaction']))?$vars['doaction']:$vars['action'];
		
		// Load user preferences
		$preferences = app_get_users_preferences($_SESSION['userId']);
		// Load dictionaries to use
		$this->lang = file_load_dictionary(array('index','issues','export','projects','administration'),$preferences['language']);

		// Check permission
		app_check_permission( $_SESSION['groupId'],$this->module,$this->action );		
		// Preload technical inforamtion for TIP
		$this->TIPTechnicalInfo = array(
			'system' => array(
				'tip-system-umts' => $this->lang['export_system_umts'],
				//'tip-system-pcs' => $this->lang['export_system_pcs'],
				//'tip-system-iden' => $this->lang['export_system_iden'],
			),
			'element' => array(
				'tip-element-handset' => $this->lang['export_element_handset'],
				'tip-element-device' => $this->lang['export_element_device'],
				'tip-element-module' => $this->lang['export_element_module'],
				'tip-element-notebook' => $this->lang['export_element_notebook'],
				'tip-element-speciality' => $this->lang['export_element_speciality'],
				'tip-element-data' => $this->lang['export_element_data'],
				'tip-element-smartphone' => $this->lang['export_element_smartphone'],
			),
			'features' => array(
				'tip-features-hspa' => $this->lang['export_features_hspa'],
				'tip-features-hspap' => $this->lang['export_features_hspap'],
				'tip-features-gprs' => $this->lang['export_features_gprs'],
				'tip-features-egprs' => $this->lang['export_features_egprs'],
				'tip-features-gsm' => $this->lang['export_features_gsm'],
				'tip-features-lte' => $this->lang['export_features_lte'],
				'tip-features-5g' => $this->lang['export_features_5g'],
			),
			'stock' => array(
				'tip-stock-yes' => $this->lang['export_stock_yes'],
				'tip-stock-no' => $this->lang['export_stock_no'],
			),
		);
		
		// Get the action to execute
		switch( $this->action ){
			case('export'):
				self::Export2TipGetData();
			break;
			case('remove'):
				self::Remove();
			break;
			case('save'):
				self::SaveIssue();
			break;
			case('excel'):
				self::Export2Excel();
			break;
			default:
				trigger_error("There is no action defined, please contact the System Administrator", E_USER_ERROR);
			break;
		}
	}

	/**
	 * Show the initial form to get information for the TIP cover
	 * @returns bool
	 */
	private function Export2TipGetData(){
		global $DB,$Session,$vars;

		// No search? not allowed.			
		/*if( empty($vars['searchtext']) ){
			$Session->AssignVars( array('lastMessage'=>$this->lang['export_no_search']) );
			html_send_header( 'index.php?module=index&project='.(int)$vars['project'].'' );
			exit();
		}*/
		//		
		$enabled=false;
		$preferences = app_get_users_preferences($_SESSION['userId']);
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
		$selectedProject = ($selectedProject<=0)?app_get_default_project( $_SESSION['userId'] ):$selectedProject;
		//
		if( empty( $selectedProject ) )
			trigger_error($this->lang['export_error_no_project'], E_USER_ERROR);


		// Set condition
		$where = 'project_id='.$selectedProject;		
		// Set query
		$sql = "
			SELECT * 
			FROM ".TBL_PREFIX."projects
			".( ( !empty($where) )?'WHERE '.$where:'')."
		";
		
		parent::GetData( $sql );

		// Convert to assoc. array
		$this->data = $this->data[0];


		
		//// Get project info
		//Projects::GetProject($selectedProject,true);

		$projectInfo = $this->data;
		//if( empty($projectInfo['model']) || empty($projectInfo['model_number']) ){
		if( empty($projectInfo['model_number']) ){
		
		}else{
			$enabled=true;
		}
		//OEMS
		$oems = app_get_oems();
		// Combos
		$sql = $DB->query("
			( SELECT p.phase_category_id AS id,p.category_name AS name,'phases' AS combo
			FROM ".TBL_PREFIX."phases_categories AS p
			ORDER BY p.phase_category_order )
		");		
		while( $row=$sql->fetch_assoc() ){			
			${$row['combo']}[$row['name']] = $row['name']; 
		}
		unset($row);
		if ($sql) {
			mysqli_free_result($sql);
		}

		// Get tip exported info (if exists)		
		$sql = $DB->query("
			( SELECT export_id,tip_phase,tip_number,tip_scope,tip_general,tip_comments,tip_tech,tip_releases,issues_id
				,tip_sw_version,tip_hw_version
			FROM ".TBL_PREFIX."export_tip_document_main
			WHERE project_id=".(int)$selectedProject."
			ORDER BY date_added DESC
			LIMIT 1)
		");		
		$exportInfo = $sql->fetch_assoc();		
		$projectInfo['model_number'] = !empty($projectInfo['model_number'])?' '.$projectInfo['model_number']:'';
		$projectInfo['model'] = !empty($projectInfo['model'])?' '.$projectInfo['model']:'';
		#		
		$this->TIPTextNumber = empty($exportInfo['tip_number'])?$this->TIPTextNumber:$exportInfo['tip_number'];
		$this->TIPTextScope = empty($exportInfo['tip_scope'])?$this->TIPTextScope.''.$projectInfo['model_number'].''.$projectInfo['model']:$exportInfo['tip_scope'];
		$this->TIPTextInfo = empty($exportInfo['tip_general'])?$this->TIPTextInfo:$exportInfo['tip_general'];
		$this->TIPTextComments = empty($exportInfo['tip_comments'])?$this->TIPTextComments:string_br2nl( string_unclean_value($exportInfo['tip_comments']) );
		if ($sql) {
			mysqli_free_result($sql);
		}

		$savedIssues = explode(';',$exportInfo['issues_id']);
		if( count($savedIssues)>0 ){
			foreach( $savedIssues as $issue ){
				$vars['searchtext'] .= " ".$issue;
			}
			$vars['searchtext'] = preg_replace('/ $/','',$vars['searchtext']);
			$vars['searchtext'] = preg_replace('/^ /','',$vars['searchtext']);
			$vars['searchtext'] = implode(' ',( array_unique(explode(' ',$vars['searchtext']))));
		}
		//
		if( count($savedIssues)>0 ){
			$filterUrl = '&'.http_get_query_string(array('action','module','filterId','profile','dummy','searchtext'));
			$filterUrl .= '&searchtext='.$vars['searchtext'];
		}else{
			$filterUrl = '&'.http_get_query_string(array('action','module','filterId','profile','dummy'));
		}
		parse_str(http_get_query_string(array('dummy','action','module','filterId','profile','project')),$filters);
		// Get applied filters
		if( sizeof( $filters )>0 ){
			foreach( $filters as $filter => $value){
				if( substr( $filter,0,2 )=='f_' ){
					$title = empty($this->lang['field_'.substr($filter,2,strlen($filter))])?$this->lang['field_'.substr($filter,2,strlen($filter)).'_name']:$this->lang['field_'.substr($filter,2,strlen($filter))];
					$appliedFilters .= $title.', ';
				}
			}
			$appliedFilters = preg_replace('/, $/','',$appliedFilters);
		}
		// Do we have search?
		if( !empty($vars['searchtext']) ){
			$appliedFilters .= !empty($appliedFilters)?' / ':'Search keywords: '.$vars['searchtext'];
		}
		//
		$appliedFilters = empty($appliedFilters)?$this->lang['export_no_filter']:$appliedFilters;
		// Search phases versions and hardware versions
		$sql = $DB->query("			
			SELECT c.category_name,v.project_id,v.phase_id,v.brand_id,found_sw_version,found_hw_version,p.phase_id,p.phase_order
			FROM ".TBL_PREFIX."projects_software_versions AS v
				JOIN ".TBL_PREFIX."phases AS p ON (p.phase_id=v.phase_id)
				JOIN ".TBL_PREFIX."phases_categories AS c ON (c.phase_category_id=p.phase_category_id)
			WHERE project_id=".(int)$selectedProject."
				AND ( found_sw_version <> '' AND found_sw_version IS NOT NULL )
			ORDER BY c.phase_category_order DESC,p.phase_order DESC			
		");		
		$x = 0;
		while( $row=$sql->fetch_assoc() ){			
			$versions[ $row['project_id'] ]['software'] = !empty($row['found_sw_version'])?$row['found_sw_version']:$versions[ $row['project_id'] ]['software'];
			$versions[ $row['project_id'] ]['hardware'] = !empty($row['found_hw_version'])?$row['found_hw_version']:$versions[ $row['project_id'] ]['hardware'];
			//
			if( $x<1 ){
				$exportInfo['tip_sw_version'] = empty($exportInfo['tip_sw_version'])?$versions[ $row['project_id'] ]['software']:$exportInfo['tip_sw_version'];
				$exportInfo['tip_hw_version'] = empty($exportInfo['tip_hw_version'])?$versions[ $row['project_id'] ]['hardware']:$exportInfo['tip_hw_version'];
			}
			$x++;
			${'comboSW.'.$row['brand_id']}[$row['found_sw_version'] ] = $row['found_sw_version'];
			$comboSW[ $row['found_sw_version'] ] = $row['found_sw_version'];
			${'comboHW.'.$row['brand_id']}[$row['found_hw_version'] ] = $row['found_hw_version'];
			$comboHW[ $row['found_hw_version'] ] = $row['found_hw_version'];
		}	
		
		//
		$x = 0;
		$hw_sw = true;
		if( empty($versions[ $projectInfo['project_id'] ]['software']) || empty($versions[ $projectInfo['project_id'] ]['hardware']) )
			$hw_sw = false;
		// Get issues
		// Set search condition (if exists)
		$searchField = app_get_quick_search_full_text( $vars['searchtext'],array('brief','technical_description'),true );
		// Get filters conditions
		list ( $filterWhere ) = app_issues_filter_conditions();		 
		// Query condition		
		if( $selectedProject>=0 )
			$where = 'i.project_id='.$selectedProject.( empty($searchField)?'':' AND '.$searchField );
		elseif( $selectedProject==-1 )
			$where = 'i.project_id IN ('.implode(',',array_keys($projects)).')'.( empty($searchField)?'':' AND '.$searchField );			
		$where .= ( ( empty($where) || empty($filterWhere) )?'':' AND '.$filterWhere );
		//get brands info
		$sql = $DB->query("
			( SELECT brand_id AS id, brand_name AS name
				FROM ".TBL_PREFIX."info_brands
			)
			ORDER BY custom_order
		");	
		while( $row=$sql->fetch_assoc() ){			
			$brands[$row['id']] = $row['name'];
		}
		unset($row);
		if ($sql) {
			mysqli_free_result($sql);
		}

		// Issues query
		$this->data = array();
		if( !empty($searchField) ){
			$sql = "
				SELECT i.issue_id,i.mb_brands,i.number,i.client_impact_description,i.likelihood_comments,i.potential_workaround,i.telus_impact_description
				FROM ".TBL_PREFIX."issues i
				".( ( !empty($where) )?'WHERE '.$where:'')."			
			";
			//
			parent::GetData( $sql );
		}
		// The data cannot be fixed, we have to searh every field to show
		$noData = false;
		if( sizeof($this->data) ){
			$x = 1;
			$htmlListFile = file_load_html( 'export_tip_issues' );		
			foreach( $this->data as $field=>$value ){	
				$error = '';
				if( empty($value['client_impact_description'])
					|| empty($value['likelihood_comments']) || empty($value['potential_workaround']) 
					|| strtolower($value['likelihood_comments']) === strtolower($this->NoData) || strtolower($value['potential_workaround']) === strtolower($this->NoData) || strtolower($value['client_impact_description']) === strtolower($this->NoData)
					){
						$error = ' font-color-red';
						$noData = true;
				}
				$link = 'index.php?module=tip&action=remove&export='.$exportInfo['export_id'].'&issue='.$value['number'].$filterUrl.'';
				//translate brands into brand names
				if ($projectInfo['mb_brands'] == null OR $projectInfo['mb_brands'] == '' OR strpos($projectInfo['mb_brands'],';') === false) {
					$brandNames = '';
					$fieldHeader_mb_brands = '';
				}
				else {
					$selectedBrands = explode(';',$value['mb_brands']);
					$brandNames = '<td align="left">';
					foreach ($selectedBrands AS $_id) {
						$brandNames .= $brands[$_id] ."<br/>";
					}
					$brandNames .= "</td>";
					$fieldHeader_mb_brands = '<td width="10%" align="center" class="height-25">'.$this->lang['field_brands'].'</td>';
				}
				$htmlInfo = array(
					'issues.id' 				=> $value['issue_id'],
					'issues.number' 		=> $value['number'],
					'issues.mb_brands'			=> $brandNames,
					'issues.impact' 		=> empty($value['telus_impact_description'])?$this->NoData:($value['telus_impact_description']),
					'issues.client' 		=> empty($value['client_impact_description'])?$this->NoData:string_br2nl($value['client_impact_description']),
					'issues.likelihood'	=> empty($value['likelihood_comments'])?$this->NoData:string_br2nl($value['likelihood_comments']),
					'issues.workaround'	=> empty($value['potential_workaround'])?$this->NoData:string_br2nl($value['potential_workaround']),
					'issues.remove'			=> html_add_href('['.$this->lang['export_remove'].']',$link ),
					'system.class' 			=> ( ($x++ % 2)?'bg-white'.$error:'bg-blue'.$error )
				);
				$HTMLList .= html_format( $htmlListFile,$this->lang,$htmlInfo,true );				
			}
		}		
		// Set some hidden inputs
		$hiddens = html_input_hiddens(
			array(
				'project' => $selectedProject,
				'url' 		=> $filterUrl,
				'enabled'	=> ($enabled)?'1':'0',
				'hw_sw'		=> ($hw_sw)?'1':'0',
				'no_data'	=> ($noData)?'0':'1',
				'devices'	=> '',
				'allinfo'	=> '',
				'module'	=> 'export',
				'doaction'	=> 'tip_export',
				'inpage'	=> (($vars['inpage']==='true')?'true':'false'),
				'mb_brand'	=> (($projectInfo['mb_brands'] == null OR $projectInfo['mb_brands'] == '' OR strpos($projectInfo['mb_brands'],';') === false)?'':$projectInfo['mb_brands'])
			)
		);
		//check if this is a multi-brand project, if so, then provide brand specific inputs
		if ($projectInfo['mb_brands'] == null OR $projectInfo['mb_brands'] == '' OR strpos($projectInfo['mb_brands'],';') === false){
			$mb_brands_select = '';
			$tipNumbers_input = '<input type="text" message="{export_error_tip_number}" format="{export_error_tip_number_format}" required="1" maxlength="8" value="%export.tip_number%" class="std-textbox" id="tip_number" name="tip_number" autocomplete="off">';
			$tipComments_input = '<td id="issues-row-input" class="issues-row-input"><textarea message="{export_error_tip_comment}" required="0" class="std-textbox" rows="5" id="tip_comment" name="tip_comment">%export.tip_comment%</textarea></td>';
			$sw_input = '<td width="80%" id="project_sw_version" class="issues-row-input"><select class="std-select" id="sw_version" name="sw_version">%export.box.sw_version%</select></td>';
			$hw_input = '<td width="80%" id="project_hw_version" class="issues-row-input"><select class="std-select" id="hw_version" name="hw_version">%export.box.hw_version%</select></td>';
		}
		else {
			$sql = $DB->query("
				( SELECT brand_id AS id, brand_name AS name
					FROM ".TBL_PREFIX."info_brands
					WHERE brand_id IN (". str_replace(";",",",$projectInfo['mb_brands']).")
				)
				ORDER BY custom_order
			");	
			$mb_brands_select = ' Export Brand: <select class="" id="brand" name="brand">';
			$mb_brands_select .= '<option value="0">Select a Brand</option>';
			$brandArr = explode(";",$projectInfo['mb_brands']);
			$tipNumbers_input = '';
			$tipComments_input = '<td id="issues-row-input" class="issues-row-input" style="vertical-align: top;">';
			$sw_input = '<td width="80%" id="project_sw_version" class="issues-row-input">';
			$hw_input = '<td width="80%" id="project_hw_version" class="issues-row-input">';
			while( $row=$sql->fetch_assoc() ){			
				if (in_array($row['id'],$brandArr)) {
					//export brand selection
					$mb_brands_select .= '<option value="'.$row['id'].'">'. $row['name'] .'</option>';
					//brand's tip number text box
					$tipNumbers_input .= '<div style="width: 100px;display: inline-block;">'.$row['name'].'</div> <input type="text" message="{export_error_tip_number}" format="{export_error_tip_number_format}" required="0" maxlength="8" value="%export.tip_number.'.$row['id'].'%" class="std-textbox" id="tip_number.'.$row['id'].'" name="tip_number.'.$row['id'].'" autocomplete="off"><br/>';
					//brand's tip comment teatarea
					$tipComments_input .= $row['name'].'<br/><textarea message="{export_error_tip_comment}" required="0" class="std-textbox" rows="5" id="tip_comment.'.$row['id'].'" name="tip_comment.'.$row['id'].'">%export.tip_comment.'.$row['id'].'%</textarea><br/>';
					//SW version dropdowns
					$sw_input .= '<div style="width: 100px;display: inline-block;">'.$row['name'].'</div> <select class="std-select" id="sw_version.'.$row['id'].'" name="sw_version.'.$row['id'].'">%export.box.sw_version.'.$row['id'].'%</select><br/>';
					//HW version dropdowns
					$hw_input .= '<div style="width: 100px;display: inline-block;">'.$row['name'].'</div> <select class="std-select" id="hw_version.'.$row['id'].'" name="hw_version.'.$row['id'].'">%export.box.hw_version.'.$row['id'].'%</select><br/>';
				}
			}
			unset($row);
			if ($sql) {
				mysqli_free_result($sql);
			}
			
			$mb_brands_select .= '</select>';
			//brands tip number hidden text box 
			$tipNumbers_input .= '<input type="hidden" value="%export.tip_number%" id="tip_number" name="tip_number" />';
			$tipComments_input .= '</td><input type="hidden" value="%export.tip_comment%" id="tip_comment" name="tip_comment" />';
			$sw_input .= '</td><input type="hidden" value="'.$exportInfo['tip_sw_version'].'" id="sw_version" name="sw_version" />';
			$hw_input .= '</td><input type="hidden" value="'.$exportInfo['tip_hw_version'].'" id="hw_version" name="hw_version" />';
		}
		// Information to replace in template
		$htmlInfo = array(
			'tip.numbers'				=> $tipNumbers_input,
			'tip.comments'				=> $tipComments_input,
			'releases.sw'				=> $sw_input,
			'releases.hw'				=> $hw_input,
			'fields.header.mb_brands'	=> $fieldHeader_mb_brands,
			'export.project.id'=> $projectInfo['project_id'],
			'export.project.name'=> $projectInfo['name'],
			'export.project.oem'=> $oems[$projectInfo['oem_id']],
			//'export.project.model'=> ( empty($projectInfo['model'])?html_add_href($this->lang['export_tip_modify_project_link'],'index.php?module=projects&action=edittip&projectId='.$projectInfo['project_id'],'external','','boxed'):$projectInfo['model'] ),
			//'export.project.model'=> html_add_href('','index.php?module=projects&action=edittip&projectId='.$projectInfo['project_id'],'external2','','boxed').HTML_WHITE_SPACE.$projectInfo['model'],
			'export.project.model'=> HTML_WHITE_SPACE.$projectInfo['model'],
			//'export.project.model_number'=> ( empty($projectInfo['model_number'])?html_add_href($this->lang['export_tip_modify_project_link'],'index.php?module=projects&action=edittip&projectId='.$projectInfo['project_id'],'external','','boxed'):$projectInfo['model_number'] ),
			//'export.project.model_number'=> html_add_href('','index.php?module=projects&action=edittip&projectId='.$projectInfo['project_id'],'external2','','boxed').HTML_WHITE_SPACE.$projectInfo['model_number'],
			'export.project.model_number'=> HTML_WHITE_SPACE.$projectInfo['model_number'],
			'export.input.hiddens'	=> $hiddens,
			'export.filter.applied'	=> $appliedFilters,
			'export.filter.url'		=> $filterUrl,
			'export.box.phases'		=> html_select_options( $phases,$exportInfo['tip_phase'] ),
			'export.box.mb_brands'		=> $mb_brands_select,
			'export.box.sw_version'	=> html_select_options( $comboSW,$exportInfo['tip_sw_version'],$this->lang['export_tip_select_sw_version'] ),
			'export.box.hw_version'	=> html_select_options( $comboHW,$exportInfo['tip_hw_version'],$this->lang['export_tip_select_hw_version'] ),
			'export.tip_number'		=> $this->TIPTextNumber,
			'export.tip_scope'		=> $this->TIPTextScope,
			'export.tip_info'			=> $this->TIPTextInfo,
			'export.tip_comment'	=> $this->TIPTextComments,
			'export.project.sw_version'	=> $versions[ $projectInfo['project_id'] ]['software'],
			'export.project.hw_version'	=> $versions[ $projectInfo['project_id'] ]['hardware'],
			'export.tip.sharepoint.site'	=> sprintf( $this->lang['export_tip_sharepoint_site'],html_add_href($this->lang['system_click_here'],config_load('external_tip_sharepoint_site'),'external','_blank') ),
			'export.issues.list'=> $HTMLList
		);
		//if multibrand project, then parse tip number by brand ID
		if ($projectInfo['mb_brands'] != null AND $projectInfo['mb_brands'] != '') {
			$mb_brands = explode(";",$projectInfo['mb_brands']);
			$tip_numbers = explode(";",$htmlInfo['export.tip_number']);
			$tip_comments = explode("{::}",$htmlInfo['export.tip_comment']);
			$release_sw = explode("{::}",$exportInfo['tip_sw_version']);
			$release_hw = explode("{::}",$exportInfo['tip_hw_version']);
			foreach($mb_brands AS $key => $id) {
				$htmlInfo['export.tip_number.'.$id] = $tip_numbers[$key];
				$htmlInfo['export.tip_comment.'.$id] = $tip_comments[$key];
				$htmlInfo['export.box.sw_version.'.$id] = html_select_options( ${'comboSW.'.$id},$release_sw[$key],$this->lang['export_tip_select_sw_version'] );
				$htmlInfo['export.box.hw_version.'.$id] = html_select_options( ${'comboHW.'.$id},($release_hw[$key]==''?'null':$release_hw[$key]),$this->lang['export_tip_select_hw_version'] );
			}
		}
		//
		$techInfo = json_decode($exportInfo['tip_tech'],true);
		foreach( $this->TIPTechnicalInfo as $element => $subelement ){			
			foreach( $subelement as $k => $v ){
				if ( is_array($techInfo[$element]) ){
					$x = '';
					foreach( $techInfo[$element] as $k2 => $v2 ){
						if( $techInfo[$element][$x]===$v2 ){
							$htmlInfo[''.$v2.'-checked'] = 'checked';
						}
						$x++;
					}
				}else{
					if( $techInfo[$element]===$k || $techInfo[$element]===$v )
						$htmlInfo[''.$k.'-checked'] = 'checked';
				}
			}
		}
		// Releases
		$releaseInfo = json_decode(string_unclean_value($exportInfo['tip_releases']),true);
		$x = 0;
		$htmlInfo['tip.releases.list'] = '';
		foreach( $releaseInfo as $row => $cells ){		
			$class = ( ($x++%2)?'bg-blue':'bg-white').' height-25 releases-extra';
			$header = ( ($cells['dHeader']==='true') ?' subtitle_header':'');
			$htmlInfo['tip.releases.list'] .= '
			<div id="ntr" class="'.$class.''.$header.'">
				<div align="center" class="content" style="width:10%;float:left;" rel="'.$cells['dHeader'].'">&nbsp;</div>
				<div align="center" class="content" style="padding-top:5px;width:35%;float:left;" rel="'.$cells['dTitle'].'">'.$cells['dTitle'].'</div>
				<div align="center" class="content" style="padding-top:5px;width:35%;float:left;" rel="'.$cells['dDesc'].'">'.$cells['dDesc'].'</div>
				<div align="center" class="pointer content remove" style="padding-top:5px;width:19%;float:left;" rel="">[Remove]</div>
			</div>
			';
		}
		//
		$this->extraQueryString = array();
		$this->extraQueryString['index'] .= '&'.http_get_query_string(array('module','issueID','inpage'));
		// Set the window title
		$Session->title = $this->lang['export_tip_window_title'];		
		// parse the file
		$this->HTML  =& html_format( file_load_html( 'export_tip_form' ),$this->lang,$htmlInfo );
		return true;
	}	
	/**
	 * Removes an issue from the list
	 * @returns bool
	 */
	private function Remove() {
		global $DB_old,$DB_SECURE, $Session, $vars;
		$searchIssues = array();
		$newIssues = array();
		
		// Get tip exported info (if exists)		
		$sqlQuery = "
			SELECT export_id, issues_id
			FROM " . TBL_PREFIX . "export_tip_document_main
			WHERE export_id = ?
		";
		
		$sqlParams = [(int)$vars['export']];
		$sqlParamsType = "i";
		
		$result = $DB_SECURE->query($sqlQuery, $sqlParams, $sqlParamsType);
		$exportInfo = $result->findOne();
		
		$savedIssues = explode(';', $exportInfo['issues_id']);
		if (count($savedIssues) > 0) {
			foreach ($savedIssues as $issue) {
				if ($issue != $vars['issue'] && !empty($issue))
					$newIssues[] = $issue;
			}
		}
		
		$searched = explode(' ', $vars['searchtext']);
		if (count($searched) > 0) {
			foreach ($searched as $issue) {
				if ($issue != $vars['issue'] && !empty($issue))
					$searchIssues[] = $issue;
			}
		}
		
		$finalIssues = array_merge((array)$searchIssues, (array)$newIssues);
		
		// Set new issues for export info
		$sql_ary = array(
			'issues_id' => (string)implode(';', $newIssues)
		);
		
		$build_update_result = $DB_old->sql_build_array_secure("UPDATE", TBL_PREFIX . "export_tip_document", $sql_ary);
		
		// Adding the WHERE clause
		$build_update_result['query'] .= " WHERE export_id = ?";
		$build_update_result['queryParams'][] = (int)$exportInfo['export_id'];
		$build_update_result['queryParamsType'] .= "i";
		
		$DB_SECURE->query(
			$build_update_result['query'],
			$build_update_result['queryParams'],
			$build_update_result['queryParamsType']
		);
		
		$build_update_result = $DB_old->sql_build_array_secure("UPDATE", TBL_PREFIX . "export_tip_document_main", $sql_ary);
		
		// Adding the WHERE clause
		$build_update_result['query'] .= " WHERE export_id = ?";
		$build_update_result['queryParams'][] = (int)$exportInfo['export_id'];
		$build_update_result['queryParamsType'] .= "i";
		
		$DB_SECURE->query(
			$build_update_result['query'],
			$build_update_result['queryParams'],
			$build_update_result['queryParamsType']
		);
		
		html_send_header('index.php?module=tip&action=export&searchtext=' . implode(' ', $finalIssues) . '&project=' . (int)$vars['project']);
		return true;
	}
	/**
	 * Saves issues fields for TIPs
	 * @returns bool
	 */
	private function SaveIssue(){
		global $DB_SECURE, $vars,$Session;

		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);
			
			$checkArrayForScriptTag = function($array) use (&$checkArrayForScriptTag) {
				if(is_string($array)) {
					$newArray = json_decode($array, true);
				} else {
					$newArray = $array;
				}
				foreach ($newArray as $key => $value) {
						if (is_array($value)) {
								// If it's an array, recursively check it
								if ($checkArrayForScriptTag($value)) {
										return true; // Script tag found in nested array
								}
						} elseif (is_string($value)) {
								// If it's a string, check for script tags
								if (preg_match('/^(?!.*(?:<script|<\/script|&lt;script|&lt;\/script|&#60;script|&#60;\/script|&#x3c;script|&#x3c;\/script).*(?:>|&gt;|&#62;|&#x3e;)).*$/i', $value)) {
										return true; // Script tag found in string
								}
						}
						// Skip other types (int, bool, etc.)
				}
				return false; // No script tags found
			};

			$validationRules = [
				[
					'id' => 'project',
					'fieldName' => 'Project ID',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid project ID."
				],
				[
					'id' => 'allinfo',
					'fieldName' => 'Preview Issues - Issues List',
					'rules' => [$checkArrayForScriptTag],
					'errorMessage' => "List contains script tag which is not allowed."
				],
				[
					'id' => 'phase',
					'fieldName' => 'TIP Information - Phase',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'tip_scope',
					'fieldName' => 'TIP Information - Scope',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
					'mandatory' => true,
				],
				[
					'id' => 'tip_info',
					'fieldName' => 'TIP Information - General Information',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
					'mandatory' => true,
				],
				[
					'id' => 'tip_comment',
					'fieldName' => 'TIP Information - Comments',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'tip_system',
					'fieldName' => 'Technical Information - System',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'tip_element',
					'fieldName' => 'Technical Information - Element',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'tip_features',
					'fieldName' => 'Technical Information - Feature',
					'rules' => [$checkArrayForScriptTag],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'tip_stock',
					'fieldName' => 'Technical Information - Stock',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'sw_version',
					'fieldName' => 'Release - Firmware Version',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'hw_version',
					'fieldName' => 'Release - Hardware Version',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'devices',
					'fieldName' => 'Release - Devices List',
					'rules' => [$checkArrayForScriptTag],
					'errorMessage' => "List contains script tag which is not allowed."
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
			$Session->AssignVars(array('lastMessage' => "Internal Server Error"));
			html_send_header('index.php?module=index&action=main');
			return true;
		}
		
		$validate = array();		
		//
		$return = array(
			'status' 	=> false,
			'message' => $this->lang['export_error_could_not_process'],
		);
		//
		$vars['allinfo'] = str_replace( "&#092;&#092;&#092;&quot;","'", $vars['allinfo'] );
		$this->DBAction = 'modify';		
		$info = json_decode($validateData['allinfo'], true);		
		//
		foreach( $info as $key=>$issue ){		
			$whereArray = [
				'query' => 'issue_id=?',
				'queryParams' => [(int)$issue['iId']],
				'queryParamsType' => 'i'
			];			
			// Set data to save/modify!			
			$issue['iClient'][0] = ( $issue['iClient'][0]==$this->NoData )?'':$issue['iClient'][0];
			$issue['dWork'][0] = ( $issue['dWork'][0]==$this->NoData )?'':$issue['dWork'][0];
			$issue['dLike'][0] = ( $issue['dLike'][0]==$this->NoData )?'':$issue['dLike'][0];			
			$this->data = array(
				'client_impact_description' => (string)string_nl2br(trim($issue['iClient'][0])),
				'potential_workaround' 			=> (string)string_nl2br(trim($issue['dWork'][0])),
				'likelihood_comments' 			=> (string)string_nl2br(trim($issue['dLike'][0]))
			);
			parent::SaveData_secure( TBL_PREFIX.'issues',$whereArray );
		}
		# Convert to json
		$techInfo = array(
			'system'=>$vars['tip_system'],
			'element'=>$vars['tip_element'],
			'features'=>$vars['tip_features'],
			'stock'=>$vars['tip_stock']
		);			
		$this->data = array(
			'project_id'	=> (int)$vars['project'],
			'date_added'=> (int)time(),
			'user_id' 	=> (int)$_SESSION['userId'],
			'tip_phase' 	=> $vars['phase'],
			'tip_sw_version' 	=> (string)$vars['sw_version'],
			'tip_hw_version' 	=> (string)$vars['hw_version'],
			'tip_number' 	=> $vars['tip_number'] == null ? 0 : $vars['tip_number'],
			'tip_scope' 	=> $vars['tip_scope'],
			'tip_general' => $vars['tip_info'],
			'tip_comments'=> $vars['tip_comment'],
			'tip_tech' 		=> json_encode($techInfo),
			'tip_releases'=> $vars['devices'],
			'issues_id'=> trim(str_replace(' ',';',$vars['searchtext']))
		);
		// Check if we have saved data
		$sqlQuery = "
			SELECT export_id
			FROM " . TBL_PREFIX . "export_tip_document_main
			WHERE project_id = ?
		";

		$sqlParams = [
			(int)$vars['project']
		];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sqlQuery, $sqlParams, $sqlParamsType);
		$exportInfo = $result->findOne();

		$whereArray = [
			'query' => '',
			'queryParams' => [],
			'queryParamsType' => ''
		];

		if ($exportInfo['export_id']) {
			$this->DBAction = 'modify';
			$where = 'project_id = ?';
			$whereArray['query'] = 'project_id=?';
			$whereArray['queryParams'][] = (int)$vars['project'];
			$whereArray['queryParamsType'] = "i";
		} else {
			$this->DBAction = 'save';
		}
		parent::SaveData_secure( TBL_PREFIX.'export_tip_document_main',$whereArray );		
		//
		$return = array(
			'status' 	=> true,
			'message' => $this->lang['export_message_issues_saved'],
			'saving' => true
		);					
		//
		app_audit($this->lang['system_audit_export_issues_updated']);
		//
		echo json_encode($return);
		system_garbage_collection();
		exit();
	}
	/*
	*
	*/
	private function CleanHTMLCode( $realValue ){
		$realValue = string_br2Excelnl($realValue);
		$realValue = strip_tags($realValue);					  	
		$realValue = str_replace('�','"',$realValue);
		$realValue = str_replace('�','"',$realValue);
		$realValue = str_replace('�','\'',$realValue);
		$realValue = iconv('utf-8', 'latin1', $realValue);
		//$realValue = preg_replace("/([\xC2\xC4])([\x80-\xBF])/e",  "chr(ord('\\1')<<6&0xC0|ord('\\2')&0x3F)", $realValue);
		return $realValue;
	}	
	/**
	*
	*/
	private function GetProfile($template) {
		global $DB_SECURE, $vars;
		
		if ($template > 0) {
			$sqlQuery = "
				SELECT profile_id
				FROM " . TBL_PREFIX . "system_profiles
				WHERE profile_template = ?
			";
			
			$sqlParams = [
				(int)$template
			];
			$sqlParamsType = "i";
			
			$result = $DB_SECURE->query($sqlQuery, $sqlParams, $sqlParamsType);
			$infoTemplate = $result->findOne();
			
			if ($infoTemplate) {
				$profile = 's_' . $infoTemplate['profile_id'];
				return $profile;
			}
		} else {
			return $vars['profile'];
		}
		
		return 0;
	}
	/**
	 * Show the index page
	 *
	 * @param int Profile Template 
	 * @returns bool
	 */
	private function Export2Excel( $template=_PROFILE_TIP ){
		global $DB,$DB_SECURE,$DB_old,$vars,$Session;
		global $fields;
		set_time_limit(120);

		// Validation Rules
		try {
			$validateData = array_merge($_POST, $_GET);
			
			$checkArrayForScriptTag = function($array) use (&$checkArrayForScriptTag) {
				if(is_string($array)) {
					$newArray = json_decode($array, true);
				} else {
					$newArray = $array;
				}
				foreach ($newArray as $key => $value) {
						if (is_array($value)) {
								// If it's an array, recursively check it
								if ($checkArrayForScriptTag($value)) {
										return true; // Script tag found in nested array
								}
						} elseif (is_string($value)) {
								// If it's a string, check for script tags
								if (preg_match('/^(?!.*(?:<script|<\/script|&lt;script|&lt;\/script|&#60;script|&#60;\/script|&#x3c;script|&#x3c;\/script).*(?:>|&gt;|&#62;|&#x3e;)).*$/i', $value)) {
										return true; // Script tag found in string
								}
						}
						// Skip other types (int, bool, etc.)
				}
				return false; // No script tags found
			};

			$validationRules = [
				[
					'id' => 'project',
					'fieldName' => 'Project ID',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid project ID."
				],
				[
					'id' => 'allinfo',
					'fieldName' => 'Preview Issues - Issues List',
					'rules' => [$checkArrayForScriptTag],
					'errorMessage' => "List contains script tag which is not allowed."
				],
				[
					'id' => 'phase',
					'fieldName' => 'TIP Information - Phase',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'tip_scope',
					'fieldName' => 'TIP Information - Scope',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
					'mandatory' => true,
				],
				[
					'id' => 'tip_info',
					'fieldName' => 'TIP Information - General Information',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
					'mandatory' => true,
				],
				[
					'id' => 'tip_comment',
					'fieldName' => 'TIP Information - Comments',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'tip_system',
					'fieldName' => 'Technical Information - System',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'tip_element',
					'fieldName' => 'Technical Information - Element',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'tip_features',
					'fieldName' => 'Technical Information - Feature',
					'rules' => [$checkArrayForScriptTag],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'tip_stock',
					'fieldName' => 'Technical Information - Stock',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'sw_version',
					'fieldName' => 'Release - Firmware Version',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'hw_version',
					'fieldName' => 'Release - Hardware Version',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed",
				],
				[
					'id' => 'devices',
					'fieldName' => 'Release - Devices List',
					'rules' => [$checkArrayForScriptTag],
					'errorMessage' => "List contains script tag which is not allowed."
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
			$Session->AssignVars(array('lastMessage' => "Internal Server Error"));
			html_send_header('index.php?module=index&action=main');
			return true;
		}
		
		//if multi-brand project, parse multi-brand info
		if ($vars['mb_brand'] != '' AND strpos($vars['mb_brand'],';') !== false) {
			$mb_brands = explode(';',$vars['mb_brand']);
			$mb_key = array_search($vars['brand'],$mb_brands);
			
			$mb_tip_numbers = explode(";",$vars['tip_number']);
			//$selected_tip_number = $mb_tip_numbers[$mb_key];
			
			$mb_tip_comments = explode("{::}",$vars['tip_comment']);
			$selected_tip_comment = $mb_tip_comments[$mb_key];
			
			$mb_sw_versions = explode("{::}",$vars['sw_version']);
			$selected_sw_version = $mb_sw_versions[$mb_key];
			
			$mb_hw_versions = explode("{::}",$vars['hw_version']);
			$selected_hw_version = $mb_hw_versions[$mb_key];
			
		}
		else {
			//$selected_tip_number = $vars['tip_number'];
			$selected_tip_comment = $vars['tip_comment'];
			$selected_sw_version = $vars['sw_version'];
			$selected_hw_version = $vars['hw_version'];
		}
		
		//save issue info
		$vars['allinfo'] = str_replace( "&#092;&#092;&#092;&quot;","'", $vars['allinfo'] );
		$this->DBAction = 'modify';		
		$info = json_decode($validateData['allinfo'],true);				
		//
		foreach( $info as $key=>$issue ){		
			$whereArray = [
				'query' => 'issue_id=?',
				'queryParams' => [(int)$issue['iId']],
				'queryParamsType' => 'i'
			];			
			// Set data to save/modify!			
			$issue['iClient'][0] = ( $issue['iClient'][0]==$this->NoData )?'':$issue['iClient'][0];
			$issue['dWork'][0] = ( $issue['dWork'][0]==$this->NoData )?'':$issue['dWork'][0];
			$issue['dLike'][0] = ( $issue['dLike'][0]==$this->NoData )?'':$issue['dLike'][0];			
			$this->data = array(
				'client_impact_description' => (string)string_nl2br(trim($issue['iClient'][0])),
				'potential_workaround' 			=> (string)string_nl2br(trim($issue['dWork'][0])),
				'likelihood_comments' 			=> (string)string_nl2br(trim($issue['dLike'][0]))
			);
			parent::SaveData_secure( TBL_PREFIX.'issues',$whereArray );
		}
		
		// Set the profile depending on template, leave default if no template selected
		$vars['profile'] = self::GetProfile( $template );
		// Init vars
		$selectedProject = empty($vars['project'])?http_get_cookie('initproject'):$vars['project'];

		// Check project permission
		app_check_project_permission($selectedProject,$_SESSION['userId']);	
		
		// Load user preferences
		$preferences = app_get_users_preferences($_SESSION['userId']);
		
		// Get projects per user
		$projects = app_get_user_projects( $_SESSION['userId'] );
		$whereArray = [
			'query' => "",
			'queryParams' => [],
			'queryParamsType' => ""
		];
		if( $selectedProject>0 ) {

			$where = 'i.project_id='.$selectedProject;
			
			$whereArray["query"] = "i.project_id=?";
			$whereArray['queryParams'] = [(int)$selectedProject];
			$whereArray['queryParamsType'] = "i";
		} elseif( $selectedProject==-1 ) {
			$where = 'i.project_id IN ('.implode(',',array_keys($projects)).')';

			$placeholders = implode(',', array_fill(0, count($projects), '?'));
			$whereArray["query"] = "i.project_id IN ($placeholders)";
			$whereArray['queryParams'] = array_map('intval', array_keys($projects));
			$whereArray['queryParamsType'] = str_repeat('i', count($projects));
		}
				
		// Get the project info
		// If All projects are selected we "make up" the information
		if( $selectedProject>0 ){
			$sql_query = "
					SELECT p.name, model, model_number, o.name AS oem_name
					FROM " . TBL_PREFIX . "projects as p
					JOIN " . TBL_PREFIX . "oems AS o USING(oem_id)
					WHERE project_id = ?";

			$sqlParams = [(int)$selectedProject];
			$sqlParamsType = "i";

			$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			$infoProject = $result->findOne();
		}else{
			$infoProject['name'] = 'All Projects';
		}
		$fields = self::GetFields( $vars['profile'],$_SESSION['groupId'] );
		$x=0;
		foreach( $fields as $key=> $value){
			$fieldCol[$key] = $x;
			$x++;
		}
		$x=0;
		// Generate the fields for the query
		foreach( $fields as $field => $value ){
			$this->fields[$field] = $field;
		}
		
		//Regular expression search and replace special characters for model number
		$pattern = array("/[^a-zA-Z0-9]/", "/_+/", "/_$/");
		$replace = array("_", "_", "");
		$infoProject['model_number'] = mb_convert_encoding(trim($infoProject['model_number']), 'UTF-8', 'HTML-ENTITIES');
		$infoProject['model'] = mb_convert_encoding(trim($infoProject['model']), 'UTF-8', 'HTML-ENTITIES'); 
		
		//Getting brand from Export Brand dropdown field
		if ($vars['brand'] != '') {
			$infoProject['brand'] = get_brand_name($DB,	$vars['brand']);	
		//For single brand projects
		} else if ($infoProject['mb_brands'] != null) {
		  $infoProject['brand'] = get_brand_name($DB,	$infoProject['mb_brands']);
		//For old projects without multi-brand info
		} else {
		  $exportInfo = get_device_types($DB,$infoProject['type_id'],'brand_id'); 
		  $infoProject['brand'] = get_brand_name($DB,$exportInfo['brand_id']);
		}
		
		// Init Excel spreadsheet
		$fileHash = substr(md5(microtime()*5*64),0,5);
		$fileName = 'TIP- '.$infoProject['brand'].' '.$infoProject['oem_name'].' '.preg_replace($pattern, $replace, $infoProject['model']).' '.preg_replace($pattern, $replace, $infoProject['model_number']).' '.$vars['phase'].'.xls';
		
		$spreadsheet = new Spreadsheet();
		
		$titleStyle = [
			'font' => [
				'bold' => true,
				'size' => 10
			],
			'alignment' => [
				'horizontal' => Alignment::HORIZONTAL_CENTER,
				'vertical' => Alignment::VERTICAL_CENTER,
				'wrapText' => true
			]
		];

		// Center format
		$centerStyle = [
			'font' => [
					'size' => 8
			],
			'alignment' => [
				'horizontal' => Alignment::HORIZONTAL_CENTER,
				'vertical' => Alignment::VERTICAL_CENTER,
				'wrapText' => true
			]
		];

		// Left format
		$leftStyle = [
			'font' => [
				'size' => 10
			],
			'alignment' => [
				'horizontal' => Alignment::HORIZONTAL_LEFT,
				'vertical' => Alignment::VERTICAL_CENTER,
				'wrapText' => true
			]
		];

		// Set search condition (if exists)
		$searchField = app_get_quick_search_full_text( $vars['searchtext'],array('brief','technical_description') );		
		// Get filters conditions
		list ( $filterWhere ) = app_issues_filter_conditions();		 
		// Query condition		
		if( $selectedProject>=0 ) {
			$where = 'i.project_id='.$selectedProject.( empty($searchField)?'':' AND '.$searchField );

			$whereClauseArray['query'][] = "i.project_id=?";
			$whereClauseArray['queryParams'][] = (int)$selectedProject;
			$whereClauseArray['queryParamsType'] .= 'i';
		} elseif( $selectedProject==-1 ) {
			$where = 'i.project_id IN ('.implode(',',array_keys($projects)).')'.( empty($searchField)?'':' AND '.$searchField );	
			
			// Create placeholders for IN clause
			$placeholders = implode(',', array_fill(0, count(array_keys($projects)), '?'));

			$whereClauseArray['query'][] = "i.project_id IN ($placeholders)";
			$whereClauseArray['queryParams'] = array_merge($whereClauseArray['queryParams'], array_keys($projects));
			$whereClauseArray['queryParamsType'] .= str_repeat('i', count(array_keys($projects)));

		}
		$where .= ( ( empty($where) || empty($filterWhere) )?'':' AND '.$filterWhere );

		// Just make un query with all the tables and create combos dinamically		
		$sqlQuery = "
			( SELECT p.phase_id AS id, p.name AS name, 'phases' AS combo
			FROM " . TBL_PREFIX . "phases AS p)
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
			( SELECT f.functional_area_id AS id, f.name AS name, 'areas' as combo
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
			FROM " . TBL_PREFIX . "telus_status AS t )
			UNION ALL
			( SELECT t.likelihood_id AS id, t.name AS name, 'likelihood' as combo
			FROM " . TBL_PREFIX . "likelihood AS t )
			UNION ALL
			( SELECT t.bounced_id AS id, t.name AS name, 'bounced' as combo
			FROM " . TBL_PREFIX . "bounced AS t )
			UNION ALL
			( SELECT o.oem_id AS id, o.name AS name, 'oems' as combo
			FROM " . TBL_PREFIX . "oems AS o )
		";

		$result = $DB_SECURE->query($sqlQuery);
		$rows = $result->findAll();

		foreach($rows as $row) {
			${$row['combo']}[$row['id']] = $row['name']; 
		}

		// Search phases versions and hardware versions
		$sqlQuery1 = "
			SELECT v.project_id, v.phase_id, found_sw_version, found_hw_version, p.phase_id, p.phase_order
			FROM " . TBL_PREFIX . "projects_software_versions AS v
			JOIN " . TBL_PREFIX . "phases AS p ON (p.phase_id = v.phase_id)
			ORDER BY v.project_id, p.phase_order
		";

		$result1 = $DB_SECURE->query($sqlQuery1);
		$rows1 = $result1->findAll();

		foreach($rows1 as $row) {
			$versions[$row['project_id']]['software'] = !empty($row['found_sw_version']) ? $row['found_sw_version'] : $versions[$row['project_id']]['software'];
			$versions[$row['project_id']]['hardware'] = !empty($row['found_hw_version']) ? $row['found_hw_version'] : $versions[$row['project_id']]['hardware'];
		}

		// Get phases categories
		$sqlQuery2 = "
			SELECT p.phase_id, p.name, c.phase_category_id, c.category_name
			FROM " . TBL_PREFIX . "phases as p 
			JOIN " . TBL_PREFIX . "phases_categories as c ON (c.phase_category_id = p.phase_category_id)
			ORDER BY p.phase_category_id, phase_order
		";

		$result2 = $DB_SECURE->query($sqlQuery2);
		$rows2 = $result2->findAll();

		foreach($rows2 as $row) {
			$phaseCategories[$row['phase_id']] = $row['category_name'];
		}

		$this->data = array();
		if ( !empty( $searchField ) ){
			// Issues query
			$sql = "
				SELECT
					i.issue_id    
					,i.mb_brands
					,i.number                    
					,i.test_case                 
					,i.brief                     
					,i.technical_description     
					,i.date_discovered           
					,i.date_added                
					,i.found_sw_version          
					,i.found_hw_version          
					,i.still_sw_version          
					,i.fixed_sw_version          
					,i.fixed_hw_version          
					,i.date_closed               
					,i.prl                       
					,i.technical_impact          
					,i.technical_probability     
					,i.technical_total_impact    
					,i.telus_bussiness_impact    
					,i.waived_by                 
					,i.future_fix                
					,i.oem_commit_fix_date       
					,i.priority                  
					,i.deleted
					,i.category_id as category_name
					,i.oem_id as oem_name
					,i.status_id as status_name
					,i.functional_area_id as functional_area_name
					,i.found_phase_id as found_phase_name 
					,i.still_phase_id as still_phase_name
					,i.fixed_phase_id as fixed_phase_name 
					,i.waived_phase_id as waived_phase_name 
					,i.technology_id as  technology_name
					,i.band_id as band_name
					,i.carrier_id as carrier_name
					,i.impact_category_id
					,i.technical_impact
					,i.technical_probability
					,i.telus_bussiness_impact
					,i.oem_actions
					,i.telus_impact_description
					,i.client_impact_description
					,i.reporter_comments
					,i.potential_workaround
					,i.likelihood_comments
					,i.isv_actions
					,i.telus_actions
					,i.reported_by
					,CONCAT(u.firstname,' ',u.lastname) AS username
					,CONCAT(uw.firstname,' ',uw.lastname) AS waived_by_full_name
					,p.name as project_name
					,p.model
					,p.model_number
					,p.project_id
				FROM ".TBL_PREFIX."issues AS i
					JOIN ".TBL_PREFIX."projects p ON (p.project_id = i.project_id)
					JOIN ".TBL_PREFIX."users u ON (u.user_id = i.user_id)
					LEFT JOIN ".TBL_PREFIX."users uw ON (uw.user_id = i.waived_by)";
			
			if(!empty($whereClauseArray['query'])) {
				$sql .= " WHERE " . implode(" AND ", $whereClauseArray['query']);
				$queryParams = $whereClauseArray['queryParams'];
				$queryParamsType = $whereClauseArray['queryParamsType'];
			}

			$sql .= " ORDER BY ".(($selectedProject==-1)?'p.name,':'')."number";		
			$sqlArray = [
				'query' => $sql,
				'queryParams' => $queryParams,
				'queryParamsType' => $queryParamsType
			];

			parent::GetData_secure( $sqlArray );
		}		
		// Make cover page	
		$infoProject['model_number'] = !empty($infoProject['model_number'])?' '.trim($infoProject['model_number']):'';
		$infoProject['model'] = !empty($infoProject['model'])?' '.trim($infoProject['model']):'';
		#
		$tipTitle = trim($infoProject['oem_name']).''.$infoProject['model_number']. ( empty($infoProject['model'])?'':' '.$infoProject['model'] ).' '.$vars['phase'];
		$tipNumber = empty($vars['tip_number'])?$this->TIPTextNumber:$vars['tip_number'];
		$tipScope = empty($vars['tip_scope'])?$this->TIPTextScope.$infoProject['model_number'].$infoProject['model']:$vars['tip_scope'];
		$tipInfo = empty($vars['tip_info'])?$this->TIPTextInfo:$vars['tip_info'];
		$tipModelNumber = $infoProject['model_number'];
		$this->FileHeaderText = empty( $infoProject['model'] )?$tipModelNumber:$infoProject['model'];
		// Comments
		$check = explode("<br>", $selected_tip_comment);
		$tipCommentsLines = count($check);
		$tipComment = empty($selected_tip_comment)?'':self::CleanHTMLCode(string_nl2br( string_unclean_value( $selected_tip_comment ) ));
		// Selected technical information
		$tipSystem = empty($vars['tip_system'])?$this->NoData:$this->TIPTechnicalInfo['system'][$vars['tip_system']];
		$tipElement = empty($vars['tip_element'])?$this->NoData:$this->TIPTechnicalInfo['element'][$vars['tip_element']];
		$tipFeatures = empty($vars['tip_features'])?array($this->NoData):$vars['tip_features'];
		$tipStock = empty($vars['tip_stock'])?$this->NoData:$this->TIPTechnicalInfo['stock'][$vars['tip_stock']];
		$TIPFormatTitle = [
			'font' => ['size' => 16, 'bold' => true],
			'alignment' => [
				'horizontal' => Alignment::HORIZONTAL_CENTER,
				'vertical' => Alignment::VERTICAL_CENTER,
				'wrapText' => true
			],
			'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THICK]]
		];

		$TIPFormatSubject = [
			'font' => ['size' => 16, 'bold' => true, 'underline' => true],
			'alignment' => [
				'horizontal' => Alignment::HORIZONTAL_LEFT,
				'vertical' => Alignment::VERTICAL_CENTER
			]
		];

		$TIPFormatSubtitles = [
			'font' => ['size' => 14, 'bold' => true, 'underline' => true],
			'alignment' => [
				'horizontal' => Alignment::HORIZONTAL_LEFT,
				'vertical' => Alignment::VERTICAL_CENTER
			]
		];

		$TIPFormatHeaders = [
			'font' => ['size' => 11, 'color' => ['rgb' => 'FFFFFF']],
			'alignment' => [
				'horizontal' => Alignment::HORIZONTAL_CENTER,
				'vertical' => Alignment::VERTICAL_CENTER
			],
			'fill' => [
				'fillType' => Fill::FILL_SOLID,
				'startColor' => ['rgb' => '008000']
			],
			'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
		];

		$TIPFormatExtraHeaders = [
			'font' => ['size' => 10, 'italic' => true, 'color' => ['rgb' => 'FFFFFF']],
			'alignment' => [
				'horizontal' => Alignment::HORIZONTAL_LEFT,
				'vertical' => Alignment::VERTICAL_CENTER
			],
			'fill' => [
				'fillType' => Fill::FILL_SOLID,
				'startColor' => ['rgb' => '808080']
			],
			'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
		];

		$TIPFormatBorders = [
			'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
		];

		$TIPFormatBordersCenter = [
			'font' => ['size' => 12, 'bold' => true],
			'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THICK]],
			'alignment' => [
				'horizontal' => Alignment::HORIZONTAL_CENTER,
				'vertical' => Alignment::VERTICAL_CENTER
			]
		];

		$TIPFormatBigHeader = [
			'font' => ['size' => 16],
			'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
		];

		$TIPFormatDate = [
			'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]
		];

		$TIPFormatTIPNumber = [
			'font' => ['bold' => true],
			'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]
		];

		$TIPFormatTIPBold = [
			'font' => ['bold' => true]
		];

		$TIPFormatTopHeader = [
			'font' => ['size' => 12, 'bold' => true],
			'alignment' => [
				'horizontal' => Alignment::HORIZONTAL_RIGHT,
				'vertical' => Alignment::VERTICAL_BOTTOM
			]
		];

		$TIPFormatRegular = [
			'alignment' => ['wrapText' => true]
		];

		$TIPFormatTIPVersion = [
			'font' => ['size' => 8],
			'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]
		];

		// Create a new worksheet
		$sheet = $spreadsheet->createSheet();
		$sheet->setTitle('TIP COVER ' . $infoProject['project_name']);

		$this->row = 0;

		// Set row height and column widths
		$sheet->getRowDimension(1)->setRowHeight(25);
		$sheet->getColumnDimension('A')->setWidth(22);
		$sheet->getColumnDimension('B')->setWidth(22);

		// Insert header logo
		$logo = 'templates/original/images/pdf_header_logo.bmp';
		$drawing = new Drawing();
		$drawing->setName('Logo');
		$drawing->setDescription('Logo');
		$drawing->setPath($logo);
		$drawing->setCoordinates('A1');
		$drawing->setWidth(75);
		$drawing->setHeight(75);
		$drawing->setWorksheet($sheet);

		// Write header text
		$sheet->setCellValue('B1', $this->TIPTextHeader);
		$sheet->getStyle('B1')->applyFromArray($TIPFormatTopHeader);
		$sheet->mergeCells('B1:D1');

		// TIP Title
		$this->row += 2;
		$sheet->getColumnDimension('D')->setWidth(22);

		// Insert TIP logo
		$logo = 'templates/original/images/tip_logo.bmp';
		$drawing = new Drawing();
		$drawing->setName('TIP Logo');
		$drawing->setDescription('TIP Logo');
		$drawing->setPath($logo);
		$drawing->setCoordinates('A' . ($this->row + 1));
		$drawing->setOffsetY(50);
		$drawing->setWidth(100);
		$drawing->setHeight(100);
		$drawing->setWorksheet($sheet);

		$sheet->mergeCells('A' . ($this->row + 1) . ':E' . ($this->row + 1));
		$sheet->getRowDimension($this->row + 1)->setRowHeight(50);

		// Date and TIP number
		$this->row += 2;
		$sheet->getColumnDimension('D')->setWidth(22);
		$sheet->setCellValue('A' . ($this->row + 1), 'Date Issued: ' . date('F d, Y'));
		$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatDate);
		$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));

		$this->row++;
		$sheet->getColumnDimension('D')->setWidth(22);
		$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));

		// Headers
		$this->row += 2;
		$rowset = ['System', 'Element', 'Features', 'Stocked Item'];
		$sheet->getColumnDimension('D')->setWidth(22);
		$sheet->fromArray($rowset, NULL, 'A' . ($this->row + 1));
		$sheet->getStyle('A' . ($this->row + 1) . ':D' . ($this->row + 1))->applyFromArray($TIPFormatTitle);
		$sheet->getRowDimension($this->row + 1)->setRowHeight(25);

		// Options
		$count = 0;
		$even = 0;
		$a = '';
		foreach ($tipFeatures as $feats => $feature) {
				if ($even < 2) {
						$a .= $this->TIPTechnicalInfo['features'][$feature] . ' , ';
						$even++;
				} else {
						$even = 1;
						$this->row++;
						$sheet->getRowDimension($this->row + 1)->setRowHeight(25);
						if ($count < 1) {
								$rowset = [$tipSystem, $tipElement, rtrim($a, ' , '), $tipStock];
						} else {
								$rowset = ['', '', rtrim($a, ' , '), ''];
						}
						$sheet->fromArray($rowset, NULL, 'A' . ($this->row + 1));
						$sheet->getStyle('A' . ($this->row + 1) . ':D' . ($this->row + 1))->applyFromArray($TIPFormatBordersCenter);
						$count++;
						$a = $this->TIPTechnicalInfo['features'][$feature] . ' , ';
				}
		}

		$this->row++;
		$sheet->getRowDimension($this->row + 1)->setRowHeight(25);
		if ($count < 1) {
				$rowset = [$tipSystem, $tipElement, rtrim($a, ' , '), $tipStock];
		} else {
				$rowset = ['', '', rtrim($a, ' , '), ''];
		}
		$sheet->fromArray($rowset, NULL, 'A' . ($this->row + 1));
		$sheet->getStyle('A' . ($this->row + 1) . ':D' . ($this->row + 1))->applyFromArray($TIPFormatBordersCenter);

		// Model title
		$this->row += 3;
		$sheet->setCellValue('A' . ($this->row + 1), $tipTitle);
		$sheet->getRowDimension($this->row + 1)->setRowHeight(25);
		$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatSubject);
		$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));

		// Scope
		$this->row += 3;
		$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));
		$sheet->setCellValue('A' . ($this->row + 1), 'Scope:');
		$sheet->getRowDimension($this->row + 1)->setRowHeight(25);
		$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatSubtitles);

		$this->row++;
		$sheet->setCellValue('A' . ($this->row + 1), $tipScope);
		$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));
		$sheet->getRowDimension($this->row + 1)->setRowHeight(25);

		// General Info
		$this->row += 2;
		$sheet->setCellValue('A' . ($this->row + 1), 'General Information:');
		$sheet->getRowDimension($this->row + 1)->setRowHeight(25);
		$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatSubtitles);
		$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));

		$this->row++;
		$sheet->setCellValue('A' . ($this->row + 1), $tipInfo);
		$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));
		$sheet->getRowDimension($this->row + 1)->setRowHeight(25);
		
		// Comments
		if (!empty($tipComment)) {
			$this->row++;
			$sheet->setCellValue('A' . ($this->row + 1), $tipComment);
			$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatRegular);
			$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));
			$sheet->getRowDimension($this->row + 1)->setRowHeight(50);
		}

		// Releases
		$this->row += 3;
		$sheet->setCellValue('A' . ($this->row + 1), 'Releases:');
		$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));
		$sheet->getRowDimension($this->row + 1)->setRowHeight(25);
		$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatSubtitles);

		$this->row += 2;
		$sheet->getColumnDimension('D')->setWidth(22);

		// Headers
		$sheet->setCellValue('A' . ($this->row + 1), 'Component');
		$sheet->setCellValue('B' . ($this->row + 1), '');
		$sheet->mergeCells('A' . ($this->row + 1) . ':B' . ($this->row + 1));
		$sheet->getStyle('A' . ($this->row + 1) . ':B' . ($this->row + 1))->applyFromArray($TIPFormatHeaders);

		$sheet->setCellValue('C' . ($this->row + 1), 'Version');
		$sheet->setCellValue('D' . ($this->row + 1), '');
		$sheet->mergeCells('C' . ($this->row + 1) . ':D' . ($this->row + 1));
		$sheet->getStyle('C' . ($this->row + 1) . ':D' . ($this->row + 1))->applyFromArray($TIPFormatHeaders);

		// Releases Content
		$this->row++;
		$sheet->mergeCells('A' . ($this->row + 1) . ':B' . ($this->row + 1));
		$sheet->setCellValue('A' . ($this->row + 1), 'Firmware Version');
		$sheet->getStyle('A' . ($this->row + 1) . ':B' . ($this->row + 1))->applyFromArray($TIPFormatBorders);

		$sheet->mergeCells('C' . ($this->row + 1) . ':D' . ($this->row + 1));
		$sheet->setCellValue('C' . ($this->row + 1), (string)$selected_sw_version);
		$sheet->getStyle('C' . ($this->row + 1) . ':D' . ($this->row + 1))->applyFromArray($TIPFormatBorders);

		$this->row++;
		$sheet->mergeCells('A' . ($this->row + 1) . ':B' . ($this->row + 1));
		$sheet->setCellValue('A' . ($this->row + 1), 'Hardware Version');
		$sheet->getStyle('A' . ($this->row + 1) . ':B' . ($this->row + 1))->applyFromArray($TIPFormatBorders);

		$sheet->mergeCells('C' . ($this->row + 1) . ':D' . ($this->row + 1));
		$sheet->setCellValue('C' . ($this->row + 1), (string)$selected_hw_version);
		$sheet->getStyle('C' . ($this->row + 1) . ':D' . ($this->row + 1))->applyFromArray($TIPFormatBorders);

		// Releases Dynamic
		if (!empty($vars['devices'])) {
			$releases = json_decode(string_unclean_value($vars['devices']));
			foreach ($releases as $rel => $release) {
					$this->row++;
					
					// First merged cell group (A & B columns)
					$sheet->mergeCells('A' . ($this->row + 1) . ':B' . ($this->row + 1));
					$sheet->setCellValue('A' . ($this->row + 1), $release->dTitle);
					$style = ($release->dHeader === 'true') ? $TIPFormatExtraHeaders : $TIPFormatBorders;
					$sheet->getStyle('A' . ($this->row + 1) . ':B' . ($this->row + 1))->applyFromArray($style);
					
					// Second merged cell group (C & D columns)
					$sheet->mergeCells('C' . ($this->row + 1) . ':D' . ($this->row + 1));
					$sheet->setCellValue('C' . ($this->row + 1), $release->dDesc);
					$sheet->getStyle('C' . ($this->row + 1) . ':D' . ($this->row + 1))->applyFromArray($style);
			}
		}						
		// Page Info
		$this->row = 40;
		$rowset = ['For Internal Use', '', 'Page 1 of 1', 'TELUS Confidential'];

		// Write row of data
		$sheet->fromArray($rowset, NULL, 'A' . ($this->row + 1));

		// Version info
		$this->row++;
		$sheet->setCellValue('D' . ($this->row + 1), $this->TIPTextVersion);
		$sheet->getStyle('D' . ($this->row + 1))->applyFromArray($TIPFormatTIPVersion);

		// Page Footer
		$sheet->getHeaderFooter()
				->setOddFooter('Exported from Issues Tracking Tool -- File Hash: ' . $fileHash);

		// Hide gridlines
		$sheet->setShowGridlines(false);

		// Set margins
		$sheet->getPageMargins()
				->setTop(0.7)
				->setBottom(0.7)
				->setLeft(0.4)
				->setRight(0.4);
		
		// The data cannot be fixed, we have to searh every field to show
		if( sizeof($this->data) ){
			foreach( $this->data as $field=>$value ){
				//if multi-brand project, then only export selected brand issues
				if (($vars['mb_brand'] == '' OR strpos($vars['mb_brand'],';') === false) OR (in_array($vars['brand'],explode(';',$value['mb_brands'])))) {
					$value['project_name'] = $this->CleanProjectName($value['project_name']);
					if( $lastProject != $value['project_name'] ){
						// Begin regular issues list
						$this->row = 0;

						// Add the worksheet
						$sheet = $spreadsheet->createSheet();
						$sheet->setTitle($value['project_name']);

						// Set page orientation to landscape
						$sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);

						// Set header
						$sheet->getHeaderFooter()->setOddHeader('&"Tahoma,Bold"' . $this->FileHeaderText . ' Page &P of &N');

						// Set footer
						$sheet->getHeaderFooter()->setOddFooter('Exported from Issues Tracking Tool -- File Hash: ' . $fileHash);

						// Set margins
						$sheet->getPageMargins()
								->setTop(0.7)
								->setBottom(0.7)
								->setLeft(0.3)
								->setRight(0.3);

						// Set freeze pane
						$sheet->freezePane('C3');

						$freeze = [1, 2];
						// Extra haeders?
						if ($template == _PROFILE_TIP) {
							// Title
							$sheet->setCellValue('A' . ($this->row + 1), $tipTitle);
							$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatTIPBold);
							$sheet->mergeCells('A' . ($this->row + 1) . ':F' . ($this->row + 1));
							
							// Software Version
							$this->row++;
							$swVersion = 'SW: ' . (empty($selected_sw_version) ? 'TYPE LATEST SOFTWARE VERSION' : $selected_sw_version);
							$sheet->setCellValue('A' . ($this->row + 1), $swVersion);
							$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatTIPBold);
							$sheet->mergeCells('A' . ($this->row + 1) . ':F' . ($this->row + 1));
							
							// Hardware Version
							$this->row++;
							$hwVersion = 'HW: ' . (empty($selected_hw_version) ? 'TYPE LATEST SOFTWARE VERSION' : $selected_hw_version);
							$sheet->setCellValue('A' . ($this->row + 1), $hwVersion);
							$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatTIPBold);
							$sheet->mergeCells('A' . ($this->row + 1) . ':F' . ($this->row + 1));
							
							$this->row++;
							
							// Logo section
							$logo = 'templates/original/images/pdf_header_logo.bmp';
							
							// Set column widths for logo area
							$sheet->getColumnDimension('G')->setWidth(22);
							$sheet->getColumnDimension('H')->setWidth(22);
							
							// Merge cells for logo area
							$sheet->mergeCells('G1:H' . $this->row);
							
							// Insert logo
							$drawing = new Drawing();
							$drawing->setName('Logo');
							$drawing->setDescription('Logo');
							$drawing->setPath($logo);
							$drawing->setCoordinates('G1');
							$drawing->setOffsetX(2);
							$drawing->setOffsetY(10);
							$drawing->setWidth(50);  // 50% of original
							$drawing->setHeight(75); // 75% of original
							$drawing->setWorksheet($sheet);
						}
						// Create standard headers
						self::CreateListHeaderUpdated($sheet, $titleStyle );				

						$lastProject = $value['project_name'];
					}			
					$y = 0;
					$this->col = 0;
					//
					$value['found_phase_name'] = $phaseCategories[$value['found_phase_name']].' - '.$phases[$value['found_phase_name']];
					$value['still_phase_name'] = $phaseCategories[$value['still_phase_name']].' - '.$phases[$value['still_phase_name']];
					$value['fixed_phase_name'] = $phaseCategories[$value['fixed_phase_name']].' - '.$phases[$value['fixed_phase_name']];
					
					$value['found_phase_name'] = ( trim( $value['found_phase_name'] )==='-'?'':$value['found_phase_name'] );
					$value['still_phase_name'] = ( trim( $value['still_phase_name'] )==='-'?'':$value['still_phase_name'] );
					$value['fixed_phase_name'] = ( trim( $value['fixed_phase_name'] )==='-'?'':$value['fixed_phase_name'] );
					
					$value['category_name'] = $categories[$value['category_name']];
					$value['functional_area_name'] = $areas[$value['functional_area_name']];
					$value['technology_name'] = $technologies[$value['technology_name']];
					$value['band_name'] = $bands[$value['band_name']];
					$value['carrier_name'] = $carriers[$value['carrier_name']];				
					$value['status_name'] = $telusstatus[$value['status_name']];
					$value['technical_probability'] = $techprob[$value['technical_probability']];
					$value['technical_impact'] = $techimpact[$value['technical_impact']];
					$value['telus_bussiness_impact'] = $telusimpact[$value['telus_bussiness_impact']];				
					// Set the format depending on Issue's status and if user has customized columns				
					$cellFormatStatus = '';
					if( $userExcelColor[strtolower($value['status_name'])] )
						$cellFormatStatus = '_'.strtolower($value['status_name']);				
					
					//Create table for TIP
					if( $template==_PROFILE_TIP ){
						$tipRelatedIssueNumber[$value['issue_id']] = array('id'=>$this->tipAutoNumber,'project'=>$value['project_id']);
						$realNumber = $value['number'];
						$value['number'] = $this->tipAutoNumber;
						$this->tipAutoNumber++;
						$tipIssues .= $realNumber.';';
					}
					// for each cell!
					foreach( $value as $properties => $realValue ){
						// We dont want to show a specific field
						if( !$fields[$properties][0] ) continue;					
						if( $fields[$properties] ){
							//
						}else{
							continue;
						}					
						if( !$mainId && $fields[$properties][1] =='mainid' ){
							$mainId = $realValue; 
						}					
						switch( $fields[$properties][1] ){
							case('date'):
								$realValue = empty($realValue)?0:(date(config_load('date_format_normal'),$realValue));
								$setFormat = 'center';
							break;						
						}					
						// Individual fields validation
						if( $fields[$properties][5]=='future_fix' ){
							$realValue = ($realValue)?$this->lang['issues_select_future_fix_yes']:$this->lang['issues_select_future_fix_none'];
						}					
						// Just check if we have zero (0)					
						if ( empty($realValue)){
							$realValue = $this->NoData;
							$fields[$properties][3] = 'center';						
						}else{
						}
						//Clean HTML code
						$realValue = self::CleanHTMLCode($realValue);
						// Format cell depending on user preferences. If template is applied do not format cells
						$formatCell = $format[$fields[$properties][3]];
						$formatCellUser = $format[$fields[$properties][3].$cellFormatStatus];
						if (!$template) {
							// Determine which format to use
							if ($preferences['export_fill'] != _EXPORT_FILL_NONE) {
								$format = ($y > 0 && $preferences['export_fill'] != _EXPORT_FILL_ROW) 
										? $formatCell 
										: $formatCellUser;
							} else {
								$format = $formatCell;
							}
						} else {
							$format = $formatCell;
						}
						
						// Get the column letter for the current field
						$columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($fieldCol[$properties] + 1);
						
						// Write the value and apply format
						$sheet->setCellValue(
							$columnLetter . ($this->row + 1), 
							trim($realValue)
						);
						$sheet->getStyle($columnLetter . ($this->row + 1))->applyFromArray($TIPFormatRegular);
						
						// Update the width tracking array
						if (strlen($realValue) > $greater[$properties]) {
							$greater[$properties] = [(int)strlen($realValue), $this->col];
						}
						
						// Set column width
						$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($y + 1))->setWidth((int)$fields[$properties][4]);
						
						$y++;
					}
					$this->row++;;
					
					//add this issue number to all brands number
					$tipAllBrandsIssues .= $realNumber.';';
				}
				else {
					//add this issue number to all brands number
					$realNumber = $value['number'];
					$value['number'] = $this->tipAutoNumber;
					$this->tipAutoNumber++;
					$tipAllBrandsIssues .= $realNumber.';';
				}				
			}
		}else{
		}		
		// No headers sent?, we can show the workbook
		if( headers_sent() ){
			log_save( 'error',"Could not create excel file.",array() );
			trigger_error("The Excel file could not be generated, please try again later or contact the system administrator.", E_USER_ERROR);
		}
		
		// Exporting TIP? create history and send email
		if( $template==_PROFILE_TIP ){
			$fn = str_replace('export/excel/','',$fileName);	
	
			# Convert to json
			$techInfo = array(
				'system'=>$tipSystem,
				'element'=>$tipElement,
				'features'=>$tipFeatures,
				'stock'=>$tipStock
			);			
			foreach( $tipRelatedIssueNumber as $issueId => $tipIssueInfo ){
				$export[] = array(
					'filename' => $fn,
					'issue_id' => $issueId,
					'tip_issue_number' 	=> $tipIssueInfo['id'],
					'project_id'	=> (int)$infoProject['project_id'],
					'date_added'=> (int)time(),
					'user_id' 	=> (int)$_SESSION['userId'],
					'tip_title' => $tipTitle,
					'tip_hash' 	=> $fileHash,					
					'tip_phase' 	=> $vars['phase'],
					'tip_sw_version' 	=> (string)$selected_sw_version,
					'tip_hw_version' 	=> (string)$selected_hw_version,
					'tip_number' => 0,
					'tip_scope' 	=> $tipScope,
					'tip_general' => $tipInfo,
					'tip_comments'=> $tipComment,
					'tip_tech' 		=> json_encode($techInfo),
					'tip_releases'=> $vars['devices'],
					'issues_id'=> $tipIssues
				);
			}
			// Make a database multi insert
			parent::MultiInsert( TBL_PREFIX.'export_tip_document',$export );

			//
			$this->data = array(
				'project_id'	=> (int)$infoProject['project_id'],
				'date_added'=> (int)time(),
				'user_id' 	=> (int)$_SESSION['userId'],
				'tip_phase' 	=> $vars['phase'],
				'tip_sw_version' 	=> (string)$vars['sw_version'],
				'tip_hw_version' 	=> (string)$vars['hw_version'],
				'tip_number' 	=> $tipNumber === null? 0 : $tipNumber,
				'tip_scope' 	=> $tipScope,
				'tip_general' => $tipInfo,
				'tip_comments'=> $vars['tip_comment'],
				'tip_tech' 		=> json_encode($techInfo),
				'tip_releases'=> $vars['devices'],
				'issues_id'=> (string)$tipAllBrandsIssues
			);
			// Check if we have saved data
			$sqlQuery = "
				SELECT export_id
				FROM " . TBL_PREFIX . "export_tip_document_main
				WHERE project_id = ?
			";

			$sqlParams = [
				(int)$tipIssueInfo['project']
			];
			$sqlParamsType = "i";

			$result = $DB_SECURE->query($sqlQuery, $sqlParams, $sqlParamsType);
			$exportInfo = $result->findOne();	
			$whereArray = [
				'query' => '',
				'queryParams' => [],
				'queryParamsType' => ''
			];	
			if( $exportInfo['export_id'] ){
				$this->DBAction = 'modify';
				$where = 'project_id='.(int)$infoProject['project_id'];
				$whereArray['query'] = 'project_id=?';
				$whereArray['queryParams'][] = (int)$tipIssueInfo['project'];
				$whereArray['queryParamsType'] = "i";
			}else{
				$this->DBAction = 'save';
			}
			parent::SaveData_secure( TBL_PREFIX.'export_tip_document_main',$whereArray );
			// Sending email
			/*
			if( config_load('mail_enabled') ){
				require_once(GLOBAL_PATH.'functions_mail.php');				
				$to = array(config_load('tip_admin_email'));	
				$from = array(
					'mail' => config_load('mail_from'),
					'name' => config_load('site_application_name'),
				);				
				$body = file_load_email_template('export_tip',LANG_CODE);
				$emailVariables = array('%project%');
				$emailValues = array($projects[$tipIssueInfo['project']]);
				$body = str_replace( $emailVariables, $emailValues , $body );
				// Depending on the method we execute
				if( config_load('mail_method')=='db' ){
					$sql_ary = array(
						'mail_from'		=> implode(';',$from),
						'mail_to'			=> implode(';',$to),
						'mail_subject'=> sprintf( $this->lang['export_email_tip_created'],$projects[$infoProject['project_id']] ),
						'mail_body'		=> $body,
						'mail_date'		=> time(),
						'mail_sent'		=> 0
					);
					$DB->query("
						INSERT INTO ".TBL_PREFIX."mails
						". $DB_old->sql_build_array('INSERT', $sql_ary) ."
					");
				}else{			
					// Finally send the email
					mail_send($to,$from,sprintf( $this->lang['export_email_tip_created'],$projects[$infoProject['project_id']] ),$body,true,array($fileName));
				}
			}*/
		}
		$spreadsheet->removeSheetByIndex(0);
		$objWriter = IOFactory::createWriter($spreadsheet, 'Xlsx');

    //SAVING THE FILE TEMPORARILY TO GCP BUCKET
    $memoryStream = fopen('php://memory', 'r+');

    // Save the spreadsheet to the in-memory file
    $objWriter->save($memoryStream);
    $gcpStorage = new Storage();
    $objectName = 'uploads/temp/' . $fileName;

		$fileScanResult = $gcpStorage->scanFileForViruses($memoryStream);

		if($fileScanResult['scanDetails']['isInfected'] == true) {
			$return = array(
				'status' 	=> false,
				'fileUrl' => '',
			);	
			echo json_encode($return);
			exit();	
		}

    $gcpStorage->uploadExcelObject($objectName, $memoryStream);

		// Audit
		app_audit($this->lang['system_audit_export_done'].' -- File hash: '.$fileHash);
		system_garbage_collection();
		// Return 
		$return = array(
			'status' 	=> true,
			'fileUrl' => http_site_url(false,false).'/cloudObjectData.php?object='. urlencode($objectName),
		);			
		echo json_encode($return);		
		exit();
	}
	/**
	 * Creates header for the excel file
	 * @param object Format object for excel file
	 * @return bool True when finished
	 */
	private function CreateListHeaderUpdated($sheet, $format=[]) {
    global $fields;
    $this->col = 0;
    
    foreach ($this->fields as $k => $v) {
        $width = strlen($this->lang['field_' . $v]) + 5;
        
        // Set column width
        $sheet->getColumnDimensionByColumn($this->col)->setWidth($fields[$v][4]);
        
        // Write header text
        $sheet->setCellValue(
            Coordinate::stringFromColumnIndex($this->col + 1) . ($this->row + 1),
            $this->lang['field_' . $v]
        );
        
        $this->col++;
    }
    
    // Set row height and format
    $sheet->getRowDimension($this->row + 1)->setRowHeight(25);
    
    // Apply format to the entire header row
    $sheet->getStyle(
        Coordinate::stringFromColumnIndex(1) . ($this->row + 1) . ':' .
        Coordinate::stringFromColumnIndex($this->col) . ($this->row + 1)
    )->applyFromArray($format);
    
    $this->row++;
    return true;
	}
	/*
	*this function removes all the characters froma string which is not supported by the file systems
	*return clean string "projectname"
	*/
	public static function CleanProjectName($_project_name){
		$_illegal_characters = array("%", "/", ":", "<", ">", "*" , '"', "?", "|");
		// can not add \ to $_illegal_character array as it's the escape character, so let's replace it html_enity converted by stripslashes
		$_project_name = str_replace("&#092;", " ", stripslashes($_project_name));
		$_project_name = html_entity_decode ($_project_name);
		$_temp_project_name = mb_convert_encoding($_project_name, 'ASCII', 'UTF-8');
		$strlen = strlen($_temp_project_name);
		$_temp_project_name_arr = array();
		for($_i = 0; $_i < $strlen; $_i++ ){
			$char = substr($_temp_project_name, $_i, 1);
			if(!in_array($char, $_illegal_characters)){
				array_push($_temp_project_name_arr, $char);
			}else{
				array_push($_temp_project_name_arr, "-");
			}
		}
		$_temp_project_name = implode("", $_temp_project_name_arr);
		
		return $_temp_project_name;
	}
	/**
	 * Gets fields for exporting to the excel file depending on the selected profile
	 * @param int Selected profile
	 * @param int Group id for the user in session
	 * @return array Fields to show with properties
	 */
	private function GetFields( $profile,$groupId ){

		$fields = array();
		// Search the fields the user chose for viewing,these are stored in a cookie
		// We set it as a matrix, to be sure what we want to show
		$forced = array();
		
		// Search the fields the user chose for viewing,these are stored in a cookie
		// show,type[html,label..],html column size,column align,excel column size
		$forcedAfter = array();
		list ($fields,$columnSize) = app_issues_get_fields($_SESSION['userId'],$profile);
		if ($fields){
			//
		}else{			
			list ($fields,$columnSize) = app_get_default_fields( $groupId );
			$fields = array_merge( $forced,$fields );
		}		
		// Merge all fields
		$fields = array_merge( $forcedAfter,$forced,$fields );
		return $fields;
	}
	/**
	 * Set excel properties depending on selected profile
	 * @param int Profile
	 * @return void
	 */
	function ExcelProperties($freeze){
		$this->worksheet->freezePanes($freeze);
		return true;
	}
}
?>