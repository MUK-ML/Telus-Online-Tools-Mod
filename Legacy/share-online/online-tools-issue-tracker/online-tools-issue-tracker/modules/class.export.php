<?php
require_once __DIR__ . '/../php_libraries/class.exceldownload.php';
require '/var/www/html/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
/**
* $Id: class.export.php 249 2017-03-24 19:11:21Z x186809 $
* Export Class for different type of files
*
* This file contains methods for exporting data to different type of files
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
* Description goes here
* @package IssuesTracker
*/
class Export extends Data{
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
	var $TIPTextHeader = 'Wireless Devices, Program Planning & Mgmt';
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
	 * @var string
	 */
	var $NoData = '** NO DATA **';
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
		$this->lang = file_load_dictionary(array('index','issues','export','projects'),$preferences['language']);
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
			),
			'stock' => array(
				'tip-stock-yes' => $this->lang['export_stock_yes'],
				'tip-stock-no' => $this->lang['export_stock_no'],
			),
		);		
		// Get the action to execute
		switch( $this->action ){
			case('excel'):
				self::Export2Excel( _PROFILE_STANDARD );
			break;
			case('pdf'):
				self::Export2Pdf();
			break;
			case('tip'):
				self::Export2TipGetData();
			break;
			case('tip_export'):
				self::Export2Excel( _PROFILE_TIP );
			break;
			default:
				trigger_error("There is no action defined, please contact the System Administrator", E_USER_ERROR);
			break;
		}
	}/*
	*
	*/
	private function CleanHTMLCode( $realValue ){
		
		$realValue = string_br2Excelnl($realValue);
		
		$realValue = strip_tags($realValue);					  	
		$realValue = str_replace('”','"',$realValue);
		$realValue = str_replace('“','"',$realValue);
		$realValue = str_replace('’','\'',$realValue);
		
		$realValue = iconv('utf-8', 'latin1//IGNORE', $realValue);
		
		//$realValue = preg_replace("/([\xC2\xC4])([\x80-\xBF])/e",  "chr(ord('\\1')<<6&0xC0|ord('\\2')&0x3F)", $realValue); 									
		$realValue = utf8_decode( $realValue );
		
		return $realValue;
	}	
	/**
	*
	*
	*
	*/
	private function GetProfile($template){
		global $DB_SECURE,$vars;
		if( $template>0 ){			
			$sql_query = "
					SELECT profile_id
					FROM " . TBL_PREFIX . "system_profiles
					WHERE profile_template = ?";

			$sqlParams = [(int)$template];
			$sqlParamsType = "i";

			$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			$infoTemplate = $result->findOne();
			$profile = 's_'.$infoTemplate['profile_id'];
			return $profile;
		}else{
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
	private function Export2Excel( $template=_PROFILE_STANDARD ){
		global $DB_SECURE,$DB_old,$vars,$Session;
		global $fields;
		set_time_limit(120);
		// require_once( GLOBAL_PATH.'excel/Writer.php' );


		// Validation
		try {
			$validateData = array_merge($_POST, $_GET);

			$validationRules = [
				[
					'id' => 'project',
					'fieldName' => 'Project ID',
					'rules' => ['numeric', 'no_script'],
					'errorMessage' => 'Invalid project ID'
				],
				[
					'id' => 'profile',
					'fieldName' => 'Profile',
					'rules' => ['no_script'],
					'errorMessage' => 'Invalid profile'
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
			$Session->AssignVars(array('lastMessage' => "Internal Server Error"));
			html_send_header('index.php?module=index&action=main');
			return true;
		}


		// Set the profile depending on template, leave default if no template selected
		$vars['profile'] = self::GetProfile( $template );
		$vars['profile'] = app_validate_user_export_template( $_SESSION['userId'],$_SESSION['groupId'],$vars['profile'] );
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
		} elseif( $selectedProject==-1 ){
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
		// Init Excel spreadsheet
		$fileHash = substr(md5(microtime()*5*64),0,5);
		if( $template==_PROFILE_TIP ){
			$fileName = 'export/excel/TIP-'.$vars['tip_number'].'  '.$infoProject['oem_name'].' '.$infoProject['model'].' '.$infoProject['model_number'].' '.$vars['phase'].'.xlsx';
		}else{
			//created static clean method in Tip class to clean the project name so now i can use it without initiating the Tip class
			$_temp_project_name = Tip::CleanProjectName($infoProject['name']);
			// $fileName = 'export/excel/'.str_replace(' ','',$_temp_project_name.'-'.date('Y_m_d').'-'.$_SESSION['userId'].'-'.$fileHash.'.xls');
			$fileName = str_replace(' ','',$_temp_project_name.'-'.date('Y_m_d').'-'.$_SESSION['userId'].'-'.$fileHash.'.xlsx');
		}
		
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

		// Format for status issues (open)		
		$status = app_get_status();
		$colorIndex = 16;#color index

		if ($template < 1) {
			foreach ($status as $ts => $stat) {
				if (!empty($preferences['format_excel_color_' . $stat['excel_format_scheme']])) {
					$userExcelColor[strtolower($stat['excel_format_scheme'])] = true;

					$rgb = html_hex_to_rgb($preferences['format_excel_color_' . $stat['excel_format_scheme']]);

					$format['center_' . $stat['excel_format_scheme']] = [
						'alignment' => [
							'horizontal' => Alignment::HORIZONTAL_CENTER,
							'vertical' => Alignment::VERTICAL_CENTER,
							'wrapText' => true
						],
						'font' => [
							'size' => 8
						],
						'fill' => [
							'fillType' => Fill::FILL_SOLID,
							'startColor' => [
								'rgb' => sprintf('%02X%02X%02X', $rgb[0], $rgb[1], $rgb[2])
							]
						],
						'borders' => [
							'allBorders' => [
								'borderStyle' => Border::BORDER_THIN
							]
						]
					];

					$format['left_' . $stat['excel_format_scheme']] = [
						'alignment' => [
							'horizontal' => Alignment::HORIZONTAL_LEFT,
							'vertical' => Alignment::VERTICAL_CENTER,
							'wrapText' => true
						],
						'font' => [
							'size' => 8
						],
						'fill' => [
							'fillType' => Fill::FILL_SOLID,
							'startColor' => [
								'rgb' => sprintf('%02X%02X%02X', $rgb[0], $rgb[1], $rgb[2])
							]
						],
						'borders' => [
							'allBorders' => [
								'borderStyle' => Border::BORDER_THIN
							]
						]
					];
				}
			}
		}

		// Hashing format
		$TIPFormatHash = [
			'alignment' => [
					'horizontal' => Alignment::HORIZONTAL_LEFT
			],
			'font' => [
					'size' => 8
			]
		];


		$whereClauseArray = [
			'query' => [],
			'queryParams' => [],
			'queryParamsType' => ''
		];

		
		// Set search condition (if exists)
		$searchField = app_get_quick_search_full_text( $vars['searchtext'],array('brief','technical_description') );		
		$searchFieldArray = app_get_quick_search_full_text_secure( $vars['searchtext'],array('brief','technical_description') );		
		
		if(!empty($searchFieldArray['query'])) {
			$whereClauseArray['query'][] = $searchFieldArray['query'];
		}
		if(!empty($searchFieldArray['queryParams'])) {
			$whereClauseArray['queryParams'] = $searchFieldArray['queryParams'];
		}
		if(!empty($searchFieldArray['queryParamsType'])) {
			$whereClauseArray['queryParamsType'] .= $searchFieldArray['queryParamsType'];
		}
		
		// Get filters conditions
		$get_deleted = ( $vars['export_deleted'] == 'true' ) ? true : false;
		list ( $filterWhere,, $filterWhereArray) = app_issues_filter_conditions( 'i.',true, $get_deleted );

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
		if(!empty($filterWhereArray['query'])) {
			$whereClauseArray['query'][] = $filterWhereArray['query'];
		}
		if(!empty($filterWhereArray['queryParams'])) {
			$whereClauseArray['queryParams'] = array_merge($whereClauseArray['queryParams'], $filterWhereArray['queryParams']);
		}
		if(!empty($filterWhereArray['queryParamsType'])) {
			$whereClauseArray['queryParamsType'] .= $filterWhereArray['queryParamsType'];
		}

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

		$sqlQuery = "
			SELECT brand_id, brand_name
			FROM " . TBL_PREFIX . "info_brands AS b
			ORDER BY custom_order
		";

		$result = $DB_SECURE->query($sqlQuery);
		$rows = $result->findAll();

		foreach($rows as $row) {
			$brands[$row['brand_id']] = $row['brand_name'];
		}
		// Issues query
		$queryParams = [];
		$queryParamsType = '';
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
		
		// The data cannot be fixed, we have to searh every field to show
		if( sizeof($this->data) ){
			foreach( $this->data as $field=>$value ){	
				// $value['project_name'] has been used at lot of places to create to worksheets so we need to replace it with sanitized project name
				$value['project_name'] = $_temp_project_name;
				if( $lastProject != $value['project_name'] ){		
					// If we have a system temlpate defined we create the cover page
					if( $template==_PROFILE_TIP ){
						$tipTitle = $oems[$value['oem_name']].' '.$value['model_number'].' '.$value['model'].' '.$vars['phase'];
						$tipNumber = empty($vars['tip_number'])?$this->TIPTextNumber:$vars['tip_number'];
						$tipScope = empty($vars['tip_scope'])?$this->TIPTextScope.trim($value['model_number']).' '.trim($value['model']):$vars['tip_scope'];
						$tipInfo = empty($vars['tip_info'])?$this->TIPTextInfo:$vars['tip_info'];
						$this->FileHeaderText = $value['model'];
						// Comments
						$check = explode("<br>", $vars['tip_comment']);
						$tipCommentsLines = count($check);
						$tipComment = empty($vars['tip_comment'])?'':self::CleanHTMLCode(string_nl2br($vars['tip_comment']));												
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

						// Write sheet
						$sheet = $spreadsheet->createSheet();
						$sheet->setTitle('TIP COVER ' . $value['project_name']);
						$this->row = 0;

						// Set row height and column widths
						$sheet->getRowDimension(1)->setRowHeight(25);
						$sheet->getColumnDimension('A')->setWidth(22);
						$sheet->getColumnDimension('B')->setWidth(22);

						// Insert header logo
						$logo = 'templates/original/images/pdf_header_logo.bmp';
						$drawing = new Drawing();
						$drawing->setName('Header Logo');
						$drawing->setDescription('Header Logo');
						$drawing->setPath($logo);
						$drawing->setCoordinates('A1');
						$drawing->setWidth(75);  // 75% of original
						$drawing->setHeight(75); // 75% of original
						$drawing->setWorksheet($sheet);

						// Write header text
						$sheet->setCellValue('B1', $this->TIPTextHeader);
						$sheet->getStyle('B1')->applyFromArray($TIPFormatTopHeader);
						$sheet->mergeCells('B1:D1');

						// TIP Title section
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
						$drawing->setWidth(100);  // Original size
						$drawing->setHeight(100); // Original size
						$drawing->setWorksheet($sheet);

						// Merge cells for logo area
						$sheet->mergeCells('A' . ($this->row + 1) . ':E' . ($this->row + 1));
						$sheet->getRowDimension($this->row + 1)->setRowHeight(50);

						// Date and TIP number
						$this->row += 2;
						$sheet->getColumnDimension('D')->setWidth(22);

						// Write Date
						$sheet->setCellValue('A' . ($this->row + 1), 'Date Issued: ' . date('F d, Y'));
						$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatDate);
						$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));

						// Write TIP number
						$this->row++;
						$sheet->getColumnDimension('D')->setWidth(22);
						$sheet->setCellValue('A' . ($this->row + 1), 'TIP # ' . $tipNumber);
						$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatTIPNumber);
						$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));

						// Headers
						$this->row += 2;
						$rowset = ['System', 'Element', 'Features', 'Stocked Item'];
						$sheet->getColumnDimension('D')->setWidth(22);

						// Write header row
						$columnIndex = 0;
						foreach ($rowset as $headerText) {
							$cellCoordinate = Coordinate::stringFromColumnIndex($columnIndex + 1) . ($this->row + 1);
							$sheet->setCellValue($cellCoordinate, $headerText);
							$columnIndex++;
						}

						// Apply formatting to header row
						$headerRange = 'A' . ($this->row + 1) . ':' . Coordinate::stringFromColumnIndex(count($rowset)) . ($this->row + 1);
						$sheet->getStyle($headerRange)->applyFromArray($TIPFormatTitle);
						$sheet->getRowDimension($this->row + 1)->setRowHeight(25);
						// Options
						$even = 0;
						$count = 0;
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
								
								// Write row
								for ($col = 0; $col < count($rowset); $col++) {
									$cellCoordinate = Coordinate::stringFromColumnIndex($col + 1) . ($this->row + 1);
									$sheet->setCellValue($cellCoordinate, $rowset[$col]);
								}
								
								// Apply formatting
								$rowRange = 'A' . ($this->row + 1) . ':' . Coordinate::stringFromColumnIndex(count($rowset)) . ($this->row + 1);
								$sheet->getStyle($rowRange)->applyFromArray($TIPFormatBordersCenter);
								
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

						// Write final row
						for ($col = 0; $col < count($rowset); $col++) {
							$cellCoordinate = Coordinate::stringFromColumnIndex($col + 1) . ($this->row + 1);
							$sheet->setCellValue($cellCoordinate, $rowset[$col]);
						}

						// Apply formatting to final row
						$rowRange = 'A' . ($this->row + 1) . ':' . Coordinate::stringFromColumnIndex(count($rowset)) . ($this->row + 1);
						$sheet->getStyle($rowRange)->applyFromArray($TIPFormatBordersCenter);						
			
						// Model title
						$this->row += 3;
						$sheet->setCellValue('A' . ($this->row + 1), $tipTitle);
						$sheet->getRowDimension($this->row + 1)->setRowHeight(25);
						$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatSubject);
						$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));

						// Scope section
						$this->row += 3;
						$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));
						$sheet->setCellValue('A' . ($this->row + 1), 'Scope:');
						$sheet->getRowDimension($this->row + 1)->setRowHeight(25);
						$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatSubtitles);

						$this->row++;
						$sheet->setCellValue('A' . ($this->row + 1), $tipScope);
						$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));
						$sheet->getRowDimension($this->row + 1)->setRowHeight(15); // Default row height

						// General Info section
						$this->row += 2;
						$sheet->setCellValue('A' . ($this->row + 1), 'General Information:');
						$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));
						$sheet->getRowDimension($this->row + 1)->setRowHeight(25);
						$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatSubtitles);

						$this->row++;
						$sheet->setCellValue('A' . ($this->row + 1), $tipInfo);
						$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));
						$sheet->getRowDimension($this->row + 1)->setRowHeight(15); // Default row height

						// Comments section
						if (!empty($tipComment)) {
							$this->row++;
							$sheet->setCellValue('A' . ($this->row + 1), $tipComment);
							$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatRegular);
							$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));
							$sheet->getRowDimension($this->row + 1)->setRowHeight(15 * $tipCommentsLines);
						}
						// Releases section
						$this->row += 3;
						$sheet->setCellValue('A' . ($this->row + 1), 'Releases:');
						$sheet->mergeCells('A' . ($this->row + 1) . ':D' . ($this->row + 1));
						$sheet->getRowDimension($this->row + 1)->setRowHeight(25);
						$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatSubtitles);

						// Headers
						$this->row += 2;
						$sheet->getColumnDimension('D')->setWidth(22);

						// Component header
						$sheet->setCellValue('A' . ($this->row + 1), 'Component');
						$sheet->setCellValue('B' . ($this->row + 1), '');
						$sheet->mergeCells('A' . ($this->row + 1) . ':B' . ($this->row + 1));
						$sheet->getStyle('A' . ($this->row + 1) . ':B' . ($this->row + 1))->applyFromArray($TIPFormatHeaders);

						// Version header
						$sheet->setCellValue('C' . ($this->row + 1), 'Version');
						$sheet->setCellValue('D' . ($this->row + 1), '');
						$sheet->mergeCells('C' . ($this->row + 1) . ':D' . ($this->row + 1));
						$sheet->getStyle('C' . ($this->row + 1) . ':D' . ($this->row + 1))->applyFromArray($TIPFormatHeaders);

						// Releases Content
						// Firmware Version
						$this->row++;
						$sheet->mergeCells('A' . ($this->row + 1) . ':B' . ($this->row + 1));
						$sheet->setCellValue('A' . ($this->row + 1), 'Firmware Version');
						$sheet->getStyle('A' . ($this->row + 1) . ':B' . ($this->row + 1))->applyFromArray($TIPFormatBorders);

						$sheet->mergeCells('C' . ($this->row + 1) . ':D' . ($this->row + 1));
						$sheet->setCellValue('C' . ($this->row + 1), $versions[$value['project_id']]['software']);
						$sheet->getStyle('C' . ($this->row + 1) . ':D' . ($this->row + 1))->applyFromArray($TIPFormatBorders);

						// Hardware Version
						$this->row++;
						$sheet->mergeCells('A' . ($this->row + 1) . ':B' . ($this->row + 1));
						$sheet->setCellValue('A' . ($this->row + 1), 'Hardware Version');
						$sheet->getStyle('A' . ($this->row + 1) . ':B' . ($this->row + 1))->applyFromArray($TIPFormatBorders);

						$sheet->mergeCells('C' . ($this->row + 1) . ':D' . ($this->row + 1));
						$sheet->setCellValue('C' . ($this->row + 1), $versions[$value['project_id']]['hardware']);
						$sheet->getStyle('C' . ($this->row + 1) . ':D' . ($this->row + 1))->applyFromArray($TIPFormatBorders);
						// Releases Dynamic
						if (!empty($vars['devices'])) {
							$releases = json_decode(string_unclean_value($vars['devices']));
							foreach ($releases as $rel => $release) {
								$this->row++;
								$sheet->mergeCells('A' . ($this->row + 1) . ':B' . ($this->row + 1));
								$sheet->setCellValue('A' . ($this->row + 1), $release->dTitle);
								$style = ($release->dHeader === 'true') ? $TIPFormatExtraHeaders : $TIPFormatBorders;
								$sheet->getStyle('A' . ($this->row + 1) . ':B' . ($this->row + 1))->applyFromArray($style);

								$sheet->mergeCells('C' . ($this->row + 1) . ':D' . ($this->row + 1));
								$sheet->setCellValue('C' . ($this->row + 1), $release->dDesc);
								$sheet->getStyle('C' . ($this->row + 1) . ':D' . ($this->row + 1))->applyFromArray($style);
							}
						}

						// Page Info
						$this->row = 40;
						$rowset = ['For Internal Use', '', 'Page 1 of 1', 'TELUS Confidential'];
						for ($i = 0; $i < count($rowset); $i++) {
							$sheet->setCellValue(chr(65 + $i) . ($this->row + 1), $rowset[$i]);
						}

						$this->row++;
						$sheet->setCellValue('D' . ($this->row + 1), $this->TIPTextVersion);
						$sheet->getStyle('D' . ($this->row + 1))->applyFromArray($TIPFormatTIPVersion);

						// Page Footer
						$sheet->getHeaderFooter()->setOddFooter('Exported from Issues Tracking Tool -- File Hash: ' . $fileHash);

						// Hide gridlines
						$sheet->setShowGridlines(false);

						// Set margins
						$sheet->getPageMargins()->setTop(0.7);
						$sheet->getPageMargins()->setBottom(0.7);
						$sheet->getPageMargins()->setLeft(0.4);
						$sheet->getPageMargins()->setRight(0.4);
					}					
					
					$this->row = 0;
					// Add the worksheet
					$sheet = $spreadsheet->createSheet();
					$sheet->setTitle($value['project_name']);
					
					// Set landscape orientation
					$sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
					
					// Set header
					$sheet->getHeaderFooter()->setOddHeader('&"Tahoma,Bold"' . $this->FileHeaderText . ' Page &P of &N');
					
					// Set footer
					$sheet->getHeaderFooter()->setOddFooter('Exported from Issues Tracking Tool -- File Hash: ' . $fileHash);
					
					// Set margins
					$sheet->getPageMargins()->setTop(0.7);
					$sheet->getPageMargins()->setBottom(0.7);
					$sheet->getPageMargins()->setLeft(0.3);
					$sheet->getPageMargins()->setRight(0.3);
					
					// Set freeze pane
					$sheet->freezePane('C1');

					// Extra haeders?
					if( $template==_PROFILE_TIP ){
						$sheet->setCellValue('A' . ($this->row + 1), empty($value['model']) ? 'TYPE MODEL NAME' : $tipTitle);
						$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatTIPBold);
						$sheet->mergeCells('A' . ($this->row + 1) . ':F' . ($this->row + 1));
						$this->row++;

						$sheet->setCellValue('A' . ($this->row + 1), 'SW: ' . (empty($versions[$value['project_id']]['software']) ? 'TYPE LATEST SOFTWARE VERSION' : $versions[$value['project_id']]['software']));
						$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatTIPBold);
						$sheet->mergeCells('A' . ($this->row + 1) . ':F' . ($this->row + 1));
						$this->row++;

						$sheet->setCellValue('A' . ($this->row + 1), 'HW: ' . (empty($versions[$value['project_id']]['hardware']) ? 'TYPE LATEST HARDWARE VERSION' : $versions[$value['project_id']]['hardware']));
						$sheet->getStyle('A' . ($this->row + 1))->applyFromArray($TIPFormatTIPBold);
						$sheet->mergeCells('A' . ($this->row + 1) . ':F' . ($this->row + 1));
						$this->row++;
			
						// logo
						$logo = 'templates/original/images/pdf_header_logo.bmp';
						$sheet->mergeCells('G1:H' . $this->row);

						$sheet->getColumnDimension('G')->setWidth(10);
						$sheet->getColumnDimension('H')->setWidth(10);

						$drawing = new Drawing();
						$drawing->setName('Logo');
						$drawing->setDescription('Logo');
						$drawing->setPath($logo);
						$drawing->setCoordinates('G1');
						$drawing->setOffsetX(2);
						$drawing->setOffsetY(10);
						$drawing->setWidth(50);  // 50% of original width
						$drawing->setHeight(75); // 75% of original height
						$drawing->setWorksheet($sheet);
						$freeze = array(4);
					}
					// Create standard headers
					self::CreateListHeaderUpdated($sheet, $titleStyle );					
					// Excel properties
					// self::ExcelProperties( $freeze );
					$lastProject = $value['project_name'];

				}
				

				$y = 0;
				$this->col = 0;
				//
				$value['found_phase_name'] = $phaseCategories[$value['found_phase_name']].' - '.$phases[$value['found_phase_name']];
				$value['still_phase_name'] = $phaseCategories[$value['still_phase_name']].' - '.$phases[$value['still_phase_name']];
				$value['fixed_phase_name'] = $phaseCategories[$value['fixed_phase_name']].' - '.$phases[$value['fixed_phase_name']];
				$value['waived_phase_name'] = $phaseCategories[$value['waived_phase_name']].' - '.$phases[$value['waived_phase_name']];
				
				$value['found_phase_name'] = ( trim( $value['found_phase_name'] )==='-'?'':$value['found_phase_name'] );
				$value['still_phase_name'] = ( trim( $value['still_phase_name'] )==='-'?'':$value['still_phase_name'] );
				$value['fixed_phase_name'] = ( trim( $value['fixed_phase_name'] )==='-'?'':$value['fixed_phase_name'] );
				$value['waived_phase_name'] = ( trim( $value['waived_phase_name'] )==='-'?'':$value['waived_phase_name'] );
				
				$value['category_name'] = $categories[$value['category_name']];
				$value['functional_area_name'] = $areas[$value['functional_area_name']];
				$value['technology_name'] = $technologies[$value['technology_name']];
				$value['band_name'] = $bands[$value['band_name']];
				$value['carrier_name'] = $carriers[$value['carrier_name']];				
				$value['status_name'] = $telusstatus[$value['status_name']];
				$value['technical_probability'] = $techprob[$value['technical_probability']];
				$value['technical_impact'] = $techimpact[$value['technical_impact']];
				$value['telus_bussiness_impact'] = $telusimpact[$value['telus_bussiness_impact']];				
				
				/* PATCH FOR WORD SPECIAL CHARACTERS 2011-09-13*/
				//$value['technical_description'] = utf8_decode($value['technical_description']);
				/* PATCH FOR WORD SPECIAL CHARACTERS 2011-09-13*/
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
					
					if( !isset($fields[$properties][0]) OR $fields[$properties][0]!=1 ) {
						continue;					
					}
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
					
					//format Multi-Brands into actual display names
					if ($fields[$properties][5]=='mb_brands') {
						$selected_brands = explode(";",$realValue);
						$brand_names = '';
						foreach($selected_brands AS $_id) {
							$brand_names .= $brands[$_id] ."\n";
						}
						$realValue = $brand_names;
						$fields[$properties][3] = 'left';
					}					
					// Format cell depending on user preferences. If template is applied do not format cells
					$formatCell = $format[$fields[$properties][3]];
					$formatCellUser = $format[$fields[$properties][3].$cellFormatStatus];

					if (!$template) {
						if ($preferences['export_fill'] != _EXPORT_FILL_NONE) {
							$format = ($y > 0 && $preferences['export_fill'] != _EXPORT_FILL_ROW) ? $formatCell : $formatCellUser;
						} else {
							$format = $formatCell;
						}
					} else {
						$format = $formatCell;
					}
				
					$cellCoordinate = Coordinate::stringFromColumnIndex($fieldCol[$properties] + 1) . ($this->row + 1);
					$sheet->setCellValue($cellCoordinate, trim($realValue));
					$sheet->getStyle($cellCoordinate)->applyFromArray($leftStyle);


					// Get real width or higher width
					if( strlen($realValue) > $greater[$properties] ){
						$greater[$properties] = array((int)strlen($realValue),$this->col); 
					}
					// $this->worksheet->setColumn($y,$y,(int)$fields[$properties][4]);
					$columnLetter = Coordinate::stringFromColumnIndex($y + 1);
					$sheet->getColumnDimension($columnLetter)->setWidth((int)$fields[$properties][4]);
					$y++;
				}
				$this->row++;;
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
			$export = [];		
			foreach( $tipRelatedIssueNumber as $issueId => $tipIssueInfo ){
				$export[] = array(
					'filename' => $fn,
					'issue_id' => $issueId,
					'tip_issue_number' 	=> $tipIssueInfo['id'],
					'project_id'	=> $tipIssueInfo['project'],
					'date_added'=> (int)time(),
					'user_id' 	=> (int)$_SESSION['userId'],
					'tip_title' => $tipTitle,
					'tip_hash' 	=> $fileHash,					
					'tip_phase' 	=> $vars['phase'],
					'tip_number' 	=> $tipNumber,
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
				'project_id'	=> (int)$tipIssueInfo['project'],
				'date_added'=> (int)time(),
				'user_id' 	=> (int)$_SESSION['userId'],
				'tip_phase' 	=> $vars['phase'],
				'tip_number' 	=> $tipNumber,
				'tip_scope' 	=> $tipScope,
				'tip_general' => $tipInfo,
				'tip_comments'=> $tipComment,
				'tip_tech' 		=> json_encode($techInfo),
				'tip_releases'=> $vars['devices'],
				'issues_id'=> $tipIssues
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
				$where = 'project_id='.(int)$tipIssueInfo['project'];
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
						'mail_subject'=> $this->lang['export_email_tip_created'],
						'mail_body'		=> $body,
						'mail_date'		=> time(),
						'mail_sent'		=> 0
					);
					$build_insert_result = $DB_old->sql_build_array_secure("INSERT", TBL_PREFIX . "mails", $sql_ary);

					$result = $DB_SECURE->query(
						$build_insert_result['query'],
						$build_insert_result['queryParams'],
						$build_insert_result['queryParamsType']
					);
				}else{}
			}*/			
		}
		$spreadsheet->removeSheetByIndex(0);
		$objWriter = IOFactory::createWriter($spreadsheet, 'Xlsx');

		ExcelDownload::send($objWriter, $fileName, $this->lang['system_audit_export_done'].' -- File hash: '.$fileHash);
	}
	/**
	 * Creates header for the excel file
	 * @param object Format object for excel file
	 * @return bool True when finished
	 */
	private function CreateListHeader( $format ) {
		global $fields;
		$this->col = 0;		
		foreach( $this->fields as $k => $v ){
			$width = strlen($this->lang['field_'.$v])+5;
			
			$this->worksheet->setColumn($this->col,$this->col,$fields[$v][4]);
			$this->worksheet->write( $this->row,$this->col,$this->lang['field_'.$v]);
			$this->col++;
		}
		$this->worksheet->setRow($this->row, 25, $format);
		$this->row++;		
		return true;
	}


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
		// $this->worksheet->freezePanes($freeze);
		return true;
	}
	/**
	 * Export Issue's detail to PDF
	 * 
	 * @returns bool
	 */
	private function Export2Pdf(){
		global $DB,$vars;

		sleep(2);
		// Variables
		$charSpace = 1;
		$lineSpace = 1;
		//
		$issue = new Issues();
		$issue->GetIssue(true);

		//Issues::GetIssue(true);
		//$issueInfo = $this->data;
		$issueInfo = $issue->data;
		// Check project permission
		if ( !app_check_project_permission((int)$issueInfo['project_id'],$_SESSION['userId'],false) ){
			unset($issueInfo);
		}
		// Really exists?
		if( !$issueInfo['issue_id'] ){
			app_audit($issue->lang['system_audit_export_no_issue']);
			system_garbage_collection();
			// Return 
			$return = array(
				'status' 	=> false,
				'message' => $issue->lang['issues_error_export_issue_not_exist']
			);		
			echo json_encode($return);		
			exit();
		}
		$fileName = ''.str_replace(' ','',$issueInfo['project_name'].'_'.date('Y_m_d').'_'.$_SESSION['userId'].'_'.substr(md5(microtime()*5*64),0,5).'.pdf');

		// Fields
		$fields = array(
			// Title, DB Field, Title cell width, Value cell width, Cell height
			'Issue #:' => array($issueInfo['number'],45,160,4),
			'Priority:' => array($issueInfo['priority'],45,160,4),
			'Project Name:' => array($issueInfo['project_name'],45,160,4),
			'Issue State:' => array($issueInfo['status_name'],45,160,4),
			'Issue Brief:' => array($issueInfo['brief'],45,160,4),
			'Detailed Description:' => array(string_br2nl($issueInfo['technical_description']),45,160,4),
			'Category:' => array($issueInfo['category_name'],45,160,4),
			'Functional Area:' => array($issueInfo['functional_area_name'],45,160,4),
			'Discovered Date:' => array(date_human_readable($issueInfo['date_discovered']),45,160,4),
			'Found in Phase:' => array($issueInfo['found_phase_name'],45,160,4),
			'Found in S/W Version:' => array($issueInfo['found_sw_version'],45,160,4),
			'Test Case #:' => array($issueInfo['test_case'],45,160,4),
			'Still an Issue in Phase:' => array($issueInfo['still_phase_name'],45,160,4),
			'Still an Issue in S/W Version:' => array($issueInfo['still_sw_version'],45,160,4),
			'Techonology:' => array($issueInfo['technology_name'],45,160,4),
			'Band:' => array($issueInfo['band_name'],45,160,4),
			'Carrier Network:' => array($issueInfo['carrier_name'],45,160,4),
			'Technical Impact:' => array($issueInfo['technical_impact_name'],45,160,4),			
		);

		
		
		//		
		$pdf = new PDF();
		$pdf->AddPage();
		// $pdf->Ln(5);
		// foreach($fields as $title => $value){
		// 	$pdf->SetFont('TIMES','BU',8);
		// 	$pdf->MultiCell($value[1],$value[3],$title);
		// 	$pdf->SetFont('TIMES','',8);
		// 	$pdf->MultiCell($value[2],$value[3],$value[0]);
		// 	$pdf->Ln($lineSpace);
		// }
		// //
		// $pdf->SetCreator(config_load('app_name'));
		// $pdf->Output('export/pdf/'.$fileName,'F');		
		
		// Audit
		app_audit($issue->lang['system_audit_export_done']);
		system_garbage_collection();
		// Return 
		$return = array(
			'status' 	=> true,
			'fileName' => $fileName,
		);		
		echo json_encode($return);		
		exit();
	}
}
/**
*
*/
/**
* Require files
*/
//require_once(GLOBAL_PATH.'fpdf/fpdf.php');
require_once(GLOBAL_PATH.'fpdf/rotation.php');
class PDF extends PDF_Rotate{
	function Header(){
		//Select Arial bold 15
		$this->SetFont('Arial','BU',12);
		//Move to the right
		$this->Cell(80);
		//Framed title
		$this->Cell(30,5,'Issue Detail',0,0,'C');
		//Line break
		$this->Ln(10);			
		$this->Image('templates/original/images/pdf-header.jpg',10,8,50,10);		
		//Put the watermark
    /*$this->SetFont('Arial','',30);
    $this->SetTextColor(255,192,203);
    $this->RotatedText(55,210,'CONFIDENTIAL INFORMATION',45);*/
	}
	/**
	*
	*/
	function Footer(){
		//Go to 1.5 cm from bottom
		$this->SetY(-20);
		//Select Arial italic 8
		$this->SetFont('Arial','I',5);		
		$this->MultiCell(200,3,'
			This document may contain confidential and/or legally privileged information. The information is intended for TELUS internal use only. Any disclosure, copying, distribution, or use of the contents of information received in error is strictly prohibited.');		
		//Print centered page number
		$this->Cell(0,10,'Page '.$this->PageNo(),0,0,'C');
	}	
	/**
	*
	*/
	function RotatedText($x, $y, $txt, $angle){
		//Text rotated around its origin
		$this->Rotate($angle,$x,$y);
		$this->Text($x,$y,$txt);
		$this->Rotate(0);
	}	
}
?>