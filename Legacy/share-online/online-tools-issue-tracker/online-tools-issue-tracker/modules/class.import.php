<?php
/**
* $Id: class.import.php 198 2013-01-16 14:48:37Z x119808 $
* Import module
* 
* Handles import functions for issues.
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
* @package IssuesTracker
* @subpackage	Modules
*/
class Import extends Data{
	/**
	 * Constructor
	 * @return void
	 */
		
	/**
	 * 
	 * @var array
	 */
	var	$XMLIssuesFields = array(
		1 => 'brief',
		2 => 'desc',
		3 => 'category',
		4 => 'functional',
		5 => 'discovered',
		6 => 'foundPhase',
		7 => 'foundSW',
		8 => 'testCase',
		9 => 'technology',
		10 => 'band',
		11 => 'carrier',
		12 => 'impact',
		13 => 'probability',
		14 => 'impactDesc',
		15 => 'reporterComments',
		16 => 'telusActions',
		17 => 'isvActions',
		18 => 'oemActions'
	);
	/**
	 * 
	 * @var string
	 */
	var $NoData = '** NO DATA **';
	/**
	 * Fields keys identify the column number on the import file.
	 * This is created automatically depending on the column header
	 * @var array
	 */
	var	$XMLFields = array();
	/**
	*
	*/
	function __construct(){
		global $vars;
		
		// Set class vars
		$this->module = $vars['module']; 
		$this->action = $vars['action'];
		// Load user preferences
		$preferences = app_get_users_preferences($_SESSION['userId']);
		// Load dictionaries to use
		$this->lang = file_load_dictionary(array('issues','import'),$preferences['language']);
		// Check permission
		app_check_permission( $_SESSION['groupId'],$this->module,$this->action );		
		// Get the action to execute
		switch( $this->action ){
			case('main'):
				$this->ShowIndex();
			break;
			case('issues_form'):
				$this->IssuesForm();
			break;			
			case('issues_preview'):
				$this->PreviewIssues();
			break;	
			case('issues_import'):
				$this->ImportIssues();
			break;			
			case('upload'):
				$this->Upload();
			break;
			case('vendors_form'):
				$this->FormVendors();
			break;		
			case('vendors_preview'):
				$this->PreviewVendors();
			break;	
			case('vendors_import'):
				$this->ImportVendors();
			break;
			case('business_form'):
				$this->FormBusiness();
			break;		
			case('business_preview'):
				$this->PreviewBusiness();
			break;	
			case('business_import'):
				$this->ImportBusiness();
			break;				
			default:
				trigger_error("There is no action defined, please contact the System Administrator", E_USER_ERROR);
			break;
		}
	}
	/**
	 * Show the import main page
	 * @returns bool
	 */
	private function ShowIndex(){
		global $DB,$Session,$vars;
		
		// Delete all temporal attachments
		$DB->query("DELETE FROM ".TBL_PREFIX."attachments_temp WHERE handler='".session_id()."'");			
	
		// Information to replace in template
		$htmlInfo = array(
						
		);
	
		// Set the window title
		$Session->title = $this->lang['import_window_main_title'];	
	
		// Set the last project view, so we can parse it and add it to the menu button
		$this->extraQueryString = array();
		$this->extraQueryString['index'] = '&project='.$_SESSION['lastProject'];		
		
		// Parse the file
		$this->HTML  = html_format( file_load_html( 'import_main' ),$this->lang,$htmlInfo );		

		return true;
	}
	/**
	 * Show the import page for new issues
	 * @returns bool
	 */
	private function IssuesForm(){
		global $DB,$Session,$vars;
		
		// Delete all temporal attachments
		$DB->query("DELETE FROM ".TBL_PREFIX."attachments_temp WHERE handler='".session_id()."'");			
		
		// Combo for projects
		$projects = app_get_user_projects( $_SESSION['userId'] );
		
		// Information to replace in template
		$htmlInfo = array(
			'import.box.projects' => html_select_options( $projects,$_SESSION['lastProject'] ),			
		);	
		// Set the window title
		$Session->title = $this->lang['import_window_issues_new'];		
		// Set the last project view, so we can parse it and add it to the menu button
		$this->extraQueryString['index'] = '&project='.$_SESSION['lastProject'];		
		
		// Parse the file
		$this->HTML  = html_format( file_load_html( 'import_issues' ),$this->lang,$htmlInfo );		

		return true;
	}
	/**
	 * Show the form for issues submission or modification
	 * @returns bool
	 */
	private function PreviewIssues(){
		global $DB,$Session,$vars;
		
		$return['success'] = false;
		$data = array();
		$project = $vars['project'];

		if( empty($project) ){
			$return = array(
				'success' => false,
				'message' => 'No project selected.',
			);
			system_garbage_collection();			
			// Return data in JSON format so Mootools can handle
			echo json_encode( $return );
			exit();		
		}
		
		//Get the file from the database
		$sql = $DB->sql_query("
			SELECT filename,file_ext
			FROM ".TBL_PREFIX."attachments_temp
			WHERE handler='".session_id()."'
				AND file_ext='xml'
			LIMIT 1
		");
		$row = $DB->sql_fetch( $sql );
		
		$fileName = 'upload/tmp/'.$row['filename'];
		
		if( !file_exists( $fileName ) ){
			$return = array(
				'success' => false,
				'message' => 'File does not exists.',
			);
			system_garbage_collection();
			
			// Return data in JSON format so Mootools can handle
			echo json_encode( $return );
			exit();
		}
		
		// Search all the information that will be fixed for checking values
		// Just make un query with all the tables and create combos dinamically		
		$sql = $DB->sql_query("
			( SELECT p.phase_id AS id,p.name AS name,'phases' AS combo
			FROM ".TBL_PREFIX."phases AS p )
			UNION ALL 
			( SELECT b.band_id AS id,b.name AS name,'bands' AS combo
			FROM ".TBL_PREFIX."bands AS b)
			UNION ALL
			( SELECT c.impact_category_id AS id,c.name AS name,'impacts' as combo
			FROM ".TBL_PREFIX."impact_categories AS c)
			UNION ALL
			( SELECT t.technical_prob_id AS id,t.name AS name,'techprob' as combo
			FROM ".TBL_PREFIX."technical_probability AS t)
			UNION ALL
			( SELECT o.oem_id AS id,o.name AS name,'oems' as combo
			FROM ".TBL_PREFIX."oems AS o)
			UNION ALL
			( SELECT t.technology_id AS id,t.name AS name,'technologies' as combo
			FROM ".TBL_PREFIX."technologies AS t)
			UNION ALL
			( SELECT f.functional_area_id AS id,CONCAT(f.name) AS name,'areas' as combo
			FROM ".TBL_PREFIX."functional_areas AS f)
			UNION ALL
			( SELECT c.carrier_id AS id,c.name AS name,'carriers' as combo
			FROM ".TBL_PREFIX."carriers AS c)
			UNION ALL
			( SELECT t.technical_impact_id AS id,t.name AS name,'techimpact' as combo
			FROM ".TBL_PREFIX."technical_impact AS t)
			UNION ALL
			( SELECT c.category_id AS id,c.category_name  AS name,'categories' as combo
			FROM ".TBL_PREFIX."functional_areas_categories AS c)
			UNION ALL
			( SELECT t.telus_impact_id AS id,t.name AS name,'telusimpact' as combo
			FROM ".TBL_PREFIX."telus_impact AS t)
			UNION ALL
			( SELECT t.status_id AS id,t.name AS name,'telusstatus' as combo
			FROM ".TBL_PREFIX."telus_status AS t )
		");		
		while( $row=$DB->sql_fetch($sql) ){			
			${$row['combo']}[strtolower($row['name'])] = $row['id']; 
		}
		unset($row);
		$DB->sql_free_result( $sql );
		
		//Functional Areas
		$areas = array();	
		$sql = $DB->sql_query("
			SELECT f.functional_area_id AS id,CONCAT(f.name) AS name,c.category_name
			FROM ".TBL_PREFIX."functional_areas AS f
			JOIN ".TBL_PREFIX."functional_areas_categories AS c ON (f.category_id=c.category_id)
		");		
		while( $row=$DB->sql_fetch($sql) ){			
			$areas[strtolower($row['name'])][strtolower( $row['category_name'] )] = $row['id'];
		}
		unset($row);
		$DB->sql_free_result( $sql );		
		
	  // Open file
		$dom = DOMDocument::load( $fileName );

		// Validate file opening

		// Parse XML File
		$wsInd = 1;
	  $ws = $dom->getElementsByTagName( 'Worksheet' );
	  foreach ($ws as $worksheet){
			if( $wsInd>1 ) continue;#Only accept the first worksheet
			
	  	$rows = $worksheet->getElementsByTagName( 'Row' );
		  $first_row = true; # Do not show the first line
		  $j = 0;
		  foreach ($rows as $row){
		  	if ( !$first_row ){
				  $error = '';
		  		foreach( $this->XMLIssuesFields as $field ){
		  			${$field} = '';
		  		}
		  		
				  $index = 1;
				  $cells = $row->getElementsByTagName( 'Cell' );
				  foreach( $cells as $cell ){ 
				  	
					  $ind = $cell->getAttribute( 'Index' );
					  if ( $ind != null ) $index = $ind;
					  
					  ${$this->XMLIssuesFields[$index]} = (strtolower($cell->nodeValue)===strtolower($this->NoData))?'':$cell->nodeValue;
					  
					  $index += 1;
				  }
					//
					$discovered = $this->checkDiscoveredDate($discovered);					
				  // If we have at least the brief we show it
				  if( !empty( $brief ) ){
				  	
				  	// Check if the data really exists
				  	$error .= ( empty( $categories[strtolower($category)] ) )?'<li>Category does not exist.'.'</li>':false;		  	
				  	$error .= ( empty( $areas[ strtolower($functional) ][strtolower($category)] ) )?'<li>Functional Area does not exist.'.'</li>':false;
				  	$error .= ( ( !date_validation($discovered,array()) ) )?'<li>Discovered date is not valid.'.'</li>':false;
				  	$error .= ( empty( $phases[strtolower($foundPhase)] ) )?'<li>Found in Phase does not exist.'.'</li>':false;
				  	$error .= ( empty( $technologies[strtolower($technology)] ) )?'<li>Technology does not exist.'.'</li>':false;
				  	$error .= ( empty( $bands[strtolower($band)] ) )?'<li>Band does not exist.'.'</li>':false;
				  	$error .= ( empty( $carriers[strtolower($carrier)] ) )?'<li>Carrier/Network does not exist.'.'</li>':false;
				  	$error .= ( empty( $techimpact[strtolower($impact)] ) )?'<li>Technical Impact does not exist.'.'</li>':false;
				  	$error .= ( empty( $techprob[strtolower($probability)] ) )?'<li>Technical Probability does not exist.'.'</li>':false;
	
				  	$data[$j] = array(
				  		$brief,
				  		string_nl2br($desc),
				  		($category),
				  		($functional),
				  		$discovered,
				  		($foundPhase),
				  		$foundSW,
				  		$testCase,
				  		($technology),
				  		($band),
				  		($carrier),
				  		($impact),
				  		($probability),
				  		string_nl2br($impactDesc),
				  		string_nl2br($reporterComments),
				  		string_nl2br($telusActions),
				  		string_nl2br($isvActions),
				  		string_nl2br($oemActions)
				  	);
				  	//Save error per row
				  	$errorArray[$j] = $error;
				  }	
			  }
			  $first_row = false;
			  $j++;
		  }
		  $wsInd++;
	  }
	  // Validate if we really have data
	  	
	  // Put all data on table rows
	  foreach( $data as $ind => $content ){
			
	  	// Check for error, if true we make the row different
	  	$class='';
	  	if( strlen($errorArray[$ind])>0 ){
	  		$class = 'Tips import-error';
	  	}
	  	
	  	$trs .= '<tr class="'.$class.'" message="'.$errorArray[$ind].'">';
	  	
	  	foreach ( $content as $field ){
					$trs .= '<td  align="center">'.$field.'</td>';	  		
	  	}
	  	
			$trs .= '</tr>';	  	
	  }
		//All fine, return values
		$return = array(
			'success' => true,
			'data' => $data,
			'content' => $trs
		);
		// Audit
		app_audit($this->lang['import_issues_message_comments_previewed']);
		
		system_garbage_collection();
		
		// Return data in JSON format so Mootools can handle
		echo json_encode( $return );
		exit();
	}
	/**
	 * Import Vendors to database
	 * @returns bool
	 */
	private function ImportIssues(){
		global $DB,$Session,$vars;

		$return['success'] = false;
		$project = (int)$vars['project'];
		
		if( empty($project) ){
			$return = array(
				'success' => false,
				'message' => 'No project selected.',
			);
			system_garbage_collection();
			
			// Return data in JSON format so Mootools can handle
			echo json_encode( $return );
			exit();		
		}
		
		$user = app_get_user($_SESSION['userId']);
		
		//Get the project info
		$sql = $DB->sql_query("
			SELECT oem_id
			FROM ".TBL_PREFIX."projects
			WHERE project_id=".$project."
			LIMIT 1
		");
		$projectInfo = $DB->sql_fetch( $sql );
		
		//Get the file from the database
		$sql = $DB->sql_query("
			SELECT filename,file_ext
			FROM ".TBL_PREFIX."attachments_temp
			WHERE handler='".session_id()."'
				AND file_ext='xml'
			LIMIT 1
		");
		$row = $DB->sql_fetch( $sql );
		
		$fileName = 'upload/tmp/'.$row['filename'];
		if( !file_exists( $fileName ) ){
			$return = array(
				'success' => false,
				'message' => 'File does not exists.',
			);
			system_garbage_collection();
			
			// Return data in JSON format so Mootools can handle
			echo json_encode( $return );
			exit();
		}
		// Search all the information that will be fixed for checking values
		// Just make un query with all the tables and create combos dinamically		
		$sql = $DB->sql_query("
			( SELECT p.phase_id AS id,p.name AS name,'phases' AS combo
			FROM ".TBL_PREFIX."phases AS p )
			UNION ALL 
			( SELECT b.band_id AS id,b.name AS name,'bands' AS combo
			FROM ".TBL_PREFIX."bands AS b)
			UNION ALL
			( SELECT c.impact_category_id AS id,c.name AS name,'impacts' as combo
			FROM ".TBL_PREFIX."impact_categories AS c)
			UNION ALL
			( SELECT t.technical_prob_id AS id,t.name AS name,'techprob' as combo
			FROM ".TBL_PREFIX."technical_probability AS t)
			UNION ALL
			( SELECT o.oem_id AS id,o.name AS name,'oems' as combo
			FROM ".TBL_PREFIX."oems AS o)
			UNION ALL
			( SELECT t.technology_id AS id,t.name AS name,'technologies' as combo
			FROM ".TBL_PREFIX."technologies AS t)
			UNION ALL
			( SELECT f.functional_area_id AS id,CONCAT(f.name) AS name,'areas' as combo
			FROM ".TBL_PREFIX."functional_areas AS f)
			UNION ALL
			( SELECT c.carrier_id AS id,c.name AS name,'carriers' as combo
			FROM ".TBL_PREFIX."carriers AS c)
			UNION ALL
			( SELECT t.technical_impact_id AS id,t.name AS name,'techimpact' as combo
			FROM ".TBL_PREFIX."technical_impact AS t)
			UNION ALL
			( SELECT c.category_id AS id,c.category_name  AS name,'categories' as combo
			FROM ".TBL_PREFIX."functional_areas_categories AS c)
			UNION ALL
			( SELECT t.telus_impact_id AS id,t.name AS name,'telusimpact' as combo
			FROM ".TBL_PREFIX."telus_impact AS t)
			UNION ALL
			( SELECT t.status_id AS id,t.name AS name,'telusstatus' as combo
			FROM ".TBL_PREFIX."telus_status AS t )
		");		
		while( $row=$DB->sql_fetch($sql) ){			
			${$row['combo']}[strtolower($row['name'])] = $row['id']; 
		}
		unset($row);
		$DB->sql_free_result( $sql );		
		
		//Functional Areas
		$areas = array();	
		$sql = $DB->sql_query("
			SELECT f.functional_area_id AS id,CONCAT(f.name) AS name,c.category_name
			FROM ".TBL_PREFIX."functional_areas AS f
			JOIN ".TBL_PREFIX."functional_areas_categories AS c ON (f.category_id=c.category_id)
		");		
		while( $row=$DB->sql_fetch($sql) ){			
			$areas[strtolower($row['name'])][strtolower( $row['category_name'] )] = $row['id'];
		}
		unset($row);
		$DB->sql_free_result( $sql );			
		
		// Set db action
		$this->DBAction = 'save';
		
	  // Open file
		$dom = DOMDocument::load( $fileName );

		// Validate file opening

		// Parse XML File
		$wsInd = 1;
	  $ws = $dom->getElementsByTagName( 'Worksheet' );
	  foreach ($ws as $worksheet){
			if( $wsInd>1 ) continue;#Only accept the first worksheet		
	  
			$rows = $worksheet->getElementsByTagName( 'Row' );
		  $first_row = true; # Do not show the first line
		  $j = 0;
		  foreach ($rows as $row){
		  	if ( !$first_row ){
				  $error = false;
		  		foreach( $this->XMLIssuesFields as $field ){
		  			${$field} = '';
		  		}
		  		
				  $index = 1;
				  $cells = $row->getElementsByTagName( 'Cell' );
				  foreach( $cells as $cell ){ 
				  	
					  $ind = $cell->getAttribute( 'Index' );
					  if ( $ind != null ) $index = $ind;
					  
						${$this->XMLIssuesFields[$index]} = (strtolower($cell->nodeValue)===strtolower($this->NoData))?'':$cell->nodeValue;
					  
					  $index += 1;
				  }
				  //
					$discovered = $this->checkDiscoveredDate($discovered);
	
				  // If we have at least the brief we show it
				  if( !empty( $brief ) ){
	
				  	// Check if the data really exists
				  	if( empty( $categories[strtolower($category)] ) 
				  		|| empty( $areas[ strtolower($functional) ][strtolower($category)] )
				  		|| !date_validation($discovered,array())
				  		|| empty( $phases[strtolower($foundPhase)] )
				  		|| empty( $technologies[strtolower($technology)] )
				  		|| empty( $bands[strtolower($band)] )
				  		|| empty( $carriers[strtolower($carrier)] )
				  		|| empty( $techimpact[strtolower($impact)] )
				  		|| empty( $techprob[strtolower($probability)] )
				  		)
				  	{
				  			$error = true;
				  	}				  	
				  	// Set array
				  	$data[$j] = array(
				  		$brief,
				  		string_nl2br($desc),
				  		(int)($categories[strtolower($category)]),
				  		//(int)($areas[strtolower($functional)]),
							(int)$areas[ strtolower($functional) ][strtolower($category)],
				  		(int)date_validation($discovered,array()),
				  		(int)($phases[strtolower($foundPhase)]),
				  		$foundSW,
				  		$testCase,
				  		(int)($technologies[strtolower($technology)]),
				  		(int)($bands[strtolower($band)]),
				  		(int)($carriers[strtolower($carrier)]),
				  		(int)($techimpact[strtolower($impact)]),
				  		(int)($techprob[strtolower($probability)]),
				  		string_nl2br($impactDesc),
				  		string_nl2br($reporterComments),
				  		string_nl2br($telusActions),
				  		string_nl2br($isvActions),
				  		string_nl2br($oemActions)
				  	);
				  	//Save error per row
				  	$errorArray[$j] = $error;
				  }	
			  }
			  $first_row = false;
			  $j++;
		  }
		  $wsInd++;
	  }
	  // Validate if we really have data

	  // Put all data on table rows
	  foreach( $data as $ind => $content ){			
	  	if( $errorArray[$ind] ){
	  		continue;
	  	}
	  	$totalImpact = app_calculate_tec_impact( (int)$content[11],(int)$content[12] );	  	
	  	// 
			$this->data = array(							
				'brief' 		=> (string)$content[0],
				'technical_description' => (string)$content[1],
				'category_id' 		=> (int)$content[2],
				'functional_area_id' 	=> (int)$content[3],
				'date_discovered' => (int)$content[4],
				'found_phase_id' 	=> (int)$content[5],
				'found_sw_version'=> (string)$content[6],
				'test_case' 			=> (string)$content[7],
				'technology_id' 	=> (int)$content[8],
				'band_id' 				=> (int)$content[9],
				'carrier_id' 			=> (int)$content[10],
				'technical_impact' 				=> (int)$content[11],
				'technical_probability' 	=> (int)$content[12],
				'telus_impact_description'=> (string)$content[13],
				'reporter_comments' => (string)$content[14],
				'telus_actions' 		=> (string)$content[15],
				'isv_actions' 			=> (string)$content[16],
				'oem_actions' 			=> (string)$content[17],
						
				'user_id' 		=> (int)$_SESSION['userId'],
				'reported_by' => $user['firstname'].' '.$user['lastname'],
				'project_id' 	=> (int)$project,
				'oem_id' 			=> (int)$projectInfo['oem_id'],
				'number'			=> (int)self::NextProjectNumber( $project ),
				'date_added'	=> time(),				
				'technical_total_impact'	=> (int)$totalImpact,

				'status_id' 				=> 1,
				'priority'					=> 0,
				'resolution_id' 		=> 0,
				'still_phase_id' 		=> 0,
				'still_sw_version' 	=> '',
				'fixed_phase_id' 		=> 0,
				'fixed_sw_version' 	=> '',
				'fixed_hw_version' 	=> '',
				'date_closed' 	=> 0,
				'waived_by' 		=> '',
				'future_fix' 		=> 0,
				'bounced_id' 		=> 0,
				'likelihood_id' => 0,
				'oem_commit_fix_date' => 0,
				'imported' => 1,
				'telus_bussiness_impact' 	=> 0,
			);

			// make an insert
			parent::SaveData( TBL_PREFIX.'issues' );
	  }

		//All fine, return values
		$return = array(
			'success' => true,
			'message' => $this->lang['import_message_issues_saved']
		);
		
		// Delete file
		@unlink($fileName);
		
		// Delete all temporal attachments
		$DB->sql_query("DELETE FROM ".TBL_PREFIX."attachments_temp WHERE handler='".session_id()."'");
		
		// Audit
		app_audit($this->lang['import_message_issues_saved']);
		
		system_garbage_collection();
		
		// Return data in JSON format so Mootools can handle
		echo json_encode( $return );
		exit();
	}	
	/**
	 * Show the import page for vendor
	 * @returns bool
	 */
	private function FormVendors(){
		global $DB,$Session,$vars;
		
		// Delete all temporal attachments
		$DB->query("DELETE FROM ".TBL_PREFIX."attachments_temp WHERE handler='".session_id()."'");			
		
		// Combo for projects
		$projects = app_get_user_projects( $_SESSION['userId'] );
		
		// Information to replace in template
		$htmlInfo = array(
			'import.box.projects' => html_select_options( $projects,$_SESSION['lastProject'] ),			
		);
	
		// Set the window title
		$Session->title = $this->lang['import_window_main_title'];	
	
		// Set the last project view, so we can parse it and add it to the menu button
		$this->extraQueryString = array();
		$this->extraQueryString['index'] = '&project='.$_SESSION['lastProject'];		
		
		// Parse the file
		$this->HTML  = html_format( file_load_html( 'import_vendors' ),$this->lang,$htmlInfo );		

		return true;
	}
	/**
	 * Show the form for issues submission or modification
	 * @returns bool
	 */
	private function PreviewVendors(){
		global $DB,$Session,$vars;
		
		$return['success'] = false;
		$data = array();
		$project = $vars['project'];
		
		if( empty($project) ){
			$return = array(
				'success' => false,
				'message' => 'No project selected.',
			);
			system_garbage_collection();
			
			// Return data in JSON format so Mootools can handle
			echo json_encode( $return );
			exit();		
		}		
		//Get the file from the database
		$sql = $DB->sql_query("
			SELECT filename,file_ext
			FROM ".TBL_PREFIX."attachments_temp
			WHERE handler='".session_id()."'
				AND file_ext='xml'
			LIMIT 1
		");
		$row = $DB->sql_fetch( $sql );
		
		$fileName = 'upload/tmp/'.$row['filename'];
		if( !file_exists( $fileName ) ){
			$return = array(
				'success' => false,
				'message' => 'File does not exists.',
			);
			system_garbage_collection();
			
			// Return data in JSON format so Mootools can handle
			echo json_encode( $return );
			exit();
		}
		
	  // Open file
		$dom = DOMDocument::load( $fileName );

		// Validate file opening
		
		// Parse XML File
		$wsInd = 1;
	  $ws = $dom->getElementsByTagName( 'Worksheet' );
	  foreach ($ws as $worksheet){
			if( $wsInd>1 ) continue;#Only accept the first worksheet
			
	  	$rows = $worksheet->getElementsByTagName( 'Row' );

	  	$first_row = true; # Do not show the first line
		  $j = 0;
		  foreach ($rows as $row){
		  	if ( !$first_row ){
				  $error = '';
		  		foreach( $this->XMLFields as $field ){
		  			${$field} = '';
		  		}					
				  $index = 1;
				  $cells = $row->getElementsByTagName( 'Cell' );
				  foreach( $cells as $cell ){ 
				  	
					  $ind = $cell->getAttribute( 'Index' );
					  if ( $ind != null ) $index = $ind;
					  
					  if( in_array($index,array_keys($this->XMLFields)) )
					  	${$this->XMLFields[$index]} = $cell->nodeValue;
					  
					  $index += 1;
				  }
				  // Check for data and format it
				 
				  // If we have at least the brief we show it
				  if( !empty( $brief ) ){				  	
				  	// Check if the data really exists
				  	$data[$number] = array($number,$brief,$reporterComments,$oemComments);
				  	//Save error per row
				  	$errorArray[$j] = $error;
				  }
			  }else{ #get header information here
					$langAndField = array(
						'field_number' => 'number',
						'field_brief' => 'brief',
						'field_oem_actions' => 'oemComments',
						'field_reporter_comments' => 'reporterComments'
					);				
					self::GetHeaders( $row,$langAndField );
				}
			  $first_row = false;
			  $j++;
		  }
		  $wsInd++;
	  }
	  // Get all imported issues per porject
	  $sql = $DB->sql_query("
	  	SELECT issue_id,number,brief,oem_actions as vendor_comments,reporter_comments
	  	FROM ".TBL_PREFIX."issues
	  	WHERE number IN (".implode(array_keys($data),',').")
	  		AND project_id=".$project."
	  ");
	  while ( $row = $DB->sql_fetch( $sql ) ){
	  	$dbData[$row['number']] = array($row['number'],$row['brief'],string_unclean_value($row['reporter_comments']),string_unclean_value($row['vendor_comments']));
	  }
		
	  foreach( $data as $issueNumber => $values){
	  	
	  	$importIssue = empty($values[0])?$this->NoData:$values[0];
	  	$importBrief = empty($values[1])?$this->NoData:$values[1];
	  	$importReporter = empty($values[2])?$this->NoData:$values[2];
	  	$importComment = empty($values[3])?$this->NoData:$values[3];
	  	$dbIssue = empty($dbData[$issueNumber][0])?$this->NoData:$dbData[$issueNumber][0];
	  	$dbBrief = empty($dbData[$issueNumber][1])?$this->NoData:$dbData[$issueNumber][1];
	  	$dbReporter = empty($dbData[$issueNumber][2])?$this->NoData:$dbData[$issueNumber][2];
	  	$dbComment = empty($dbData[$issueNumber][3])?$this->NoData:$dbData[$issueNumber][3];

	  	//Give some format
	  	$importReporter = string_nl2br($importReporter);
	  	$importComment = string_nl2br($importComment);
	  	$dbReporter = string_nl2br($dbReporter);
	  	$dbComment = string_nl2br($dbComment);	  		  	
	  	$sendData[]	  = array($importIssue,$importBrief,$importReporter,$importComment,$dbIssue,$dbBrief,$dbReporter,$dbComment);	
	  }
		
	  // Validate if we really have data
	  
		//All fine, return values
		$return = array(
			'success' => true,
			'data' => $sendData,
		);
		// Audit
		app_audit($this->lang['import_vendors_message_comments_previewed']);
		
		system_garbage_collection();
		
		// Return data in JSON format so Mootools can handle
		echo json_encode( $return );
		exit();
	}	
	/**
	 * Import Vendors to database
	 * @returns bool
	 */
	private function ImportVendors(){
		global $DB,$Session,$vars;
		
		$return['success'] = false;
		$project = $vars['project'];
		//
		if( empty($project) ){
			$return = array(
				'success' => false,
				'message' => 'No project selected.',
			);
			system_garbage_collection();
			
			// Return data in JSON format so Mootools can handle
			echo json_encode( $return );
			exit();		
		}
		
		//Get the file from the database
		$sql = $DB->sql_query("
			SELECT filename,file_ext
			FROM ".TBL_PREFIX."attachments_temp
			WHERE handler='".session_id()."'
				AND file_ext='xml'
			LIMIT 1
		");
		$row = $DB->sql_fetch( $sql );
		
		$fileName = 'upload/tmp/'.$row['filename'];
		if( !file_exists( $fileName ) ){
			$return = array(
				'success' => false,
				'message' => 'File does not exists.',
			);
			system_garbage_collection();
			
			// Return data in JSON format so Mootools can handle
			echo json_encode( $return );
			exit();
		}
	  // Open file
		$dom = DOMDocument::load( $fileName );

		// Validate file opening
		$wsInd = 1;
	  $ws = $dom->getElementsByTagName( 'Worksheet' );
	  foreach ($ws as $worksheet){
			if( $wsInd>1 ) continue;#Only accept the first worksheet
			
	  	$rows = $worksheet->getElementsByTagName( 'Row' );

		  $first_row = true; # Do not show the first line
	  	foreach ($rows as $row){
		  	if ( !$first_row ){
				  $error = '';
		  		foreach( $this->XMLFields as $field ){
		  			${$field} = '';
		  		}
				  $index = 1;
				  $cells = $row->getElementsByTagName( 'Cell' );
				  foreach( $cells as $cell ){ 
				  	
					  $ind = $cell->getAttribute( 'Index' );
					  if ( $ind != null ) $index = $ind;
					  
					  if( in_array($index,array_keys($this->XMLFields)) )
					  	${$this->XMLFields[$index]} = $cell->nodeValue;
					  
					  $index += 1;
				  }
				  // Check for data and format it
				 
				  // If we have at least the brief we show it
				  if( !empty( $brief ) ){				  	
				  	// Check if the data really exists
				  	$data[$number] = array($number,$brief,string_nl2br($reporterComments),string_nl2br($oemComments));
				  	//Save error per row
				  	$errorArray[$j] = $error;
				  }
			  }else{ #get header information here
					$langAndField = array(
						'field_number' 			=> 'number',
						'field_brief' 			=> 'brief',
						'field_oem_actions' => 'oemComments',
						'field_reporter_comments' => 'reporterComments'
					);				
					self::GetHeaders( $row,$langAndField );
				}
			  $first_row = false;
			  $j++;
		  }
		  $wsInd++;
	  }	  
	  // Get all imported issues per project
	  $sql = $DB->sql_query("
	  	SELECT issue_id,number,brief,oem_actions as vendor_comments,reporter_comments
	  	FROM ".TBL_PREFIX."issues
	  	WHERE number IN (".implode(array_keys($data),',').")
	  		AND project_id=".$project."
	  ");
	  while ( $row = $DB->sql_fetch( $sql ) ){
	  	$dbData[$row['number']] = array($row['number'],$row['brief'],$row['vendor_comments']);
	  	$history[] = self::GetHistory( $row['issue_id'],$this->lang['field_vendor_comments'],$row['vendor_comments'] );
	  }		
	  $DB->sql_free_result($sql);
	  $this->DBAction = 'modify';
	  //
	  foreach( $dbData as $issueNumber => $values){

	  	if( strlen($data[$issueNumber][3])>0 && strtolower($data[$issueNumber][3])!=strtolower($this->NoData) ){
	  		$newComment = '<b>Imported By: '.$_SESSION['fullName'].' on '.date('d/m/Y \a\t h:i:s a').':</b> '.$data[$issueNumber][3];
				// Set data to save/modify!				
	  		$this->data = array(
					'oem_actions' 		=> (string)trim($newComment),
					'vendor_comments' => (string)trim($newComment),
				);
				//
				$where = 'number='.$issueNumber.' AND project_id='.$project;
	  		parent::SaveData( TBL_PREFIX.'issues',$where );
	  	}	  	
	  }
	  // Save history data
		parent::MultiInsert( TBL_PREFIX.'issues_history',$history );

	  // Validate if we really have data
	  
		//All fine, return values
		$return = array(
			'success' => true,
			'message' => $this->lang['import_message_comments_saved']
		);
		
		// Delete file
		@unlink($fileName);
		
		// Delete all temporal attachments
		$DB->sql_query("DELETE FROM ".TBL_PREFIX."attachments_temp WHERE handler='".session_id()."'");
		
		// Audit
		app_audit($this->lang['import_message_comments_saved']);
		
		system_garbage_collection();
		
		// Return data in JSON format so Mootools can handle
		echo json_encode( $return );
		exit();
	}
	/**
	 * Show the import page for business impact
	 * @returns bool
	 */
	private function FormBusiness(){
		global $DB,$Session,$vars;
		
		// Delete all temporal attachments
		$DB->query("DELETE FROM ".TBL_PREFIX."attachments_temp WHERE handler='".session_id()."'");			
		
		// Combo for projects
		$projects = app_get_user_projects( $_SESSION['userId'] );
		
		// Information to replace in template
		$htmlInfo = array(
			'import.box.projects' => html_select_options( $projects,$_SESSION['lastProject'] ),			
		);
	
		// Set the window title
		$Session->title = $this->lang['import_window_main_title'];	
	
		// Set the last project view, so we can parse it and add it to the menu button
		$this->extraQueryString = array();
		$this->extraQueryString['index'] = '&project='.$_SESSION['lastProject'];		
		
		// Parse the file
		$this->HTML  = html_format( file_load_html( 'import_business' ),$this->lang,$htmlInfo );		

		return true;
	}
	/**
	 * Show the form for issues submission or modification
	 * @returns bool
	 */
	private function PreviewBusiness(){
		global $DB,$Session,$vars;
		
		$return['success'] = false;
		$data = array();
		$project = $vars['project'];
		
		if( empty($project) ){
			$return = array(
				'success' => false,
				'message' => $this->lang['import_error_no_project_selected'],
			);
			system_garbage_collection();
			
			// Return data in JSON format so Mootools can handle
			echo json_encode( $return );
			exit();		
		}
		
		//Get the file from the database
		$sql = $DB->sql_query("
			SELECT filename,file_ext
			FROM ".TBL_PREFIX."attachments_temp
			WHERE handler='".session_id()."'
				AND file_ext='xml'
			LIMIT 1
		");
		$row = $DB->sql_fetch( $sql );
		
		$fileName = 'upload/tmp/'.$row['filename'];
		if( !file_exists( $fileName ) ){
			$return = array(
				'success' => false,
				'message' => $this->lang['import_error_file_no_exists'],
			);
			system_garbage_collection();
			
			// Return data in JSON format so Mootools can handle
			echo json_encode( $return );
			exit();
		}
		
	  // Open file
		$dom = DOMDocument::load( $fileName );

		// Validate file opening
		
		// Parse XML File
		$wsInd = 1;
	  $ws = $dom->getElementsByTagName( 'Worksheet' );
	  foreach ($ws as $worksheet){
			if( $wsInd>1 ) continue;#Only accept the first worksheet
			
	  	$rows = $worksheet->getElementsByTagName( 'Row' );
		  $first_row = true; # Do not show the first line
		  $j = 0;
		  foreach ($rows as $row){
		  	if ( !$first_row ){
				  $error = '';
		  		foreach( $this->XMLFields as $field ){
		  			${$field} = '';
		  		}
		  		
				  $index = 1;
				  $cells = $row->getElementsByTagName( 'Cell' );
				  foreach( $cells as $cell ){ 
				  	
					  $ind = $cell->getAttribute( 'Index' );
					  if ( $ind != null ) $index = $ind;
					  
					  if( in_array($index,array_keys($this->XMLFields)) )
					  	${$this->XMLFields[$index]} = $cell->nodeValue;
					  
					  $index += 1;
				  }
				  // Check for data and format it
				 
				  // If we have at least the brief we show it
				  if( !empty( $brief ) ){
				  	
				  	// Check if the data really exists
				  	$data[$number] = array($number,$brief,$reporterComments,$businessComments);

				  	//Save error per row
				  	$errorArray[$j] = $error;
				  }
			  }else{ #get header information here
					$langAndField = array(
						'field_number' 			=> 'number',
						'field_brief' 			=> 'brief',
						'field_telus_impact_description' => 'businessComments',
						'field_reporter_comments' => 'reporterComments'
					);
					self::GetHeaders( $row,$langAndField );
				}
			  $first_row = false;
			  $j++;
		  }
		  $wsInd++;
	  }	  
	  // Get all imported issues per porject
	  $sql = $DB->sql_query("
	  	SELECT issue_id,number,brief,telus_impact_description,reporter_comments
	  	FROM ".TBL_PREFIX."issues
	  	WHERE number IN (".implode(array_keys($data),',').")
	  		AND project_id=".$project."
	  ");
	  while ( $row = $DB->sql_fetch( $sql ) ){
	  	$dbData[$row['number']] = array($row['number'],$row['brief'],string_unclean_value($row['reporter_comments']),string_unclean_value($row['telus_impact_description']));
	  }
		
	  foreach( $data as $issueNumber => $values){
	  	
	  	$importIssue = empty($values[0])?$this->NoData:$values[0];
	  	$importBrief = empty($values[1])?$this->NoData:$values[1];
	  	$importReporter = empty($values[2])?$this->NoData:$values[2];
	  	$importComment = empty($values[3])?$this->NoData:$values[3];
	  	$dbIssue = empty($dbData[$issueNumber][0])?$this->NoData:$dbData[$issueNumber][0];
	  	$dbBrief = empty($dbData[$issueNumber][1])?$this->NoData:$dbData[$issueNumber][1];
	  	$dbReporter = empty($dbData[$issueNumber][2])?$this->NoData:$dbData[$issueNumber][2];
	  	$dbComment = empty($dbData[$issueNumber][3])?$this->NoData:$dbData[$issueNumber][3];

	  	//Give some format
	  	$importReporter = string_nl2br($importReporter);
	  	$importComment = string_nl2br($importComment);
	  	$dbReporter = string_nl2br($dbReporter);
	  	$dbComment = string_nl2br($dbComment);
	  		  	
	  	$sendData[]	  = array($importIssue,$importBrief,$importReporter,$importComment,$dbIssue,$dbBrief,$dbReporter,$dbComment);	
	  }
		
	  // Validate if we really have data
	  
		//All fine, return values
		$return = array(
			'success' => true,
			'data' => $sendData,
		);

		// Audit
		app_audit($this->lang['system_audit_import_business_preview']);
		
		system_garbage_collection();
		
		// Return data in JSON format so Mootools can handle
		echo json_encode( $return );
		exit();
	}	
	/**
	 * Import TELUS Business Impact to database
	 * @returns bool
	 */
	private function ImportBusiness(){
		global $DB,$Session,$vars;
		
		$return['success'] = false;
		$project = $vars['project'];
		
		if( empty($project) ){
			$return = array(
				'success' => false,
				'message' => $this->lang['import_error_no_project_selected'],
			);
			system_garbage_collection();
			
			// Return data in JSON format so Mootools can handle
			echo json_encode( $return );
			exit();		
		}
		
		//Get the file from the database
		$sql = $DB->sql_query("
			SELECT filename,file_ext
			FROM ".TBL_PREFIX."attachments_temp
			WHERE handler='".session_id()."'
				AND file_ext='xml'
			LIMIT 1
		");
		$row = $DB->sql_fetch( $sql );
		
		$fileName = 'upload/tmp/'.$row['filename'];
		if( !file_exists( $fileName ) ){
			$return = array(
				'success' => false,
				'message' => $this->lang['import_error_file_no_exists'],
			);
			system_garbage_collection();
			
			// Return data in JSON format so Mootools can handle
			echo json_encode( $return );
			exit();
		}		
		
	  // Open file
		$dom = DOMDocument::load( $fileName );

		// Validate file opening
		$wsInd = 1;
	  $ws = $dom->getElementsByTagName( 'Worksheet' );
	  foreach ($ws as $worksheet){
			if( $wsInd>1 ) continue;#Only accept the first worksheet
			
	  	$rows = $worksheet->getElementsByTagName( 'Row' );

		  $first_row = true; # Do not show the first line
	  	foreach ($rows as $row){
		  	if ( !$first_row ){
				  $error = '';
		  		foreach( $this->XMLFields as $field ){
		  			${$field} = '';
		  		}
		  		
				  $index = 1;
				  $cells = $row->getElementsByTagName( 'Cell' );
				  foreach( $cells as $cell ){ 
				  	
					  $ind = $cell->getAttribute( 'Index' );
					  if ( $ind != null ) $index = $ind;
					  
					  if( in_array($index,array_keys($this->XMLFields)) )
					  	${$this->XMLFields[$index]} = $cell->nodeValue;
					  
					  $index += 1;
				  }
				  // Check for data and format it
				 
				  // If we have at least the brief we show it
				  if( !empty( $brief ) ){
				  	
				  	// Check if the data really exists
				  	$data[$number] = array($number,$brief,string_nl2br($reporterComments),string_nl2br($businessComments));

				  	//Save error per row
				  	$errorArray[$j] = $error;
				  }
			  }else{ #get header information here
					$langAndField = array(
						'field_number' 			=> 'number',
						'field_brief' 			=> 'brief',
						'field_telus_impact_description' => 'businessComments',
						'field_reporter_comments' => 'reporterComments'
					);
					self::GetHeaders( $row,$langAndField );
				}
			  $first_row = false;
			  $j++;
		  }
		  $wsInd++;
	  }	  
	  // Get all imported issues per project
	  $sql = $DB->sql_query("
	  	SELECT issue_id,number,brief,telus_impact_description,reporter_comments
	  	FROM ".TBL_PREFIX."issues
	  	WHERE number IN (".implode(array_keys($data),',').")
	  		AND project_id=".$project."
	  ");
	  while ( $row = $DB->sql_fetch( $sql ) ){
	  	$dbData[$row['number']] = array($row['number'],$row['brief'],$row['telus_impact_description']);
	  	$history[] = self::GetHistory( $row['issue_id'],$this->lang['field_telus_impact_description'],$row['telus_impact_description'] );
	  }
		
	  $DB->sql_free_result($sql);
	  $this->DBAction = 'modify';
	  
	  foreach( $dbData as $issueNumber => $values){

			if( strlen($data[$issueNumber][3])>0 && strtolower($data[$issueNumber][3])!=strtolower($this->NoData) ){
	  		$newComment = '<b>Imported By: '.$_SESSION['fullName'].' on '.date('d/m/Y \a\t h:i:s a').':</b> '.$data[$issueNumber][3];
	  		//$newComment = ( !empty($dbData[$issueNumber][3]) )?$dbData[$issueNumber][3].'<br />'.$newComment: $newComment ;
				// Set data to save/modify!
				
	  		$this->data = array(
					'telus_impact_description' => (string)trim($newComment)
				);
				//
				$where = 'number='.$issueNumber.' AND project_id='.$project;
	  		parent::SaveData( TBL_PREFIX.'issues',$where );
	  	}
	  }
	  // Save history data
		parent::MultiInsert( TBL_PREFIX.'issues_history',$history );
			
	  // Validate if we really have data
	  
		//All fine, return values
		$return = array(
			'success' => true,
			'message' => $this->lang['import_message_comments_saved']
		);
		
		// Delete file
		@unlink($fileName);
		
		// Delete all temporal attachments
		$DB->sql_query("DELETE FROM ".TBL_PREFIX."attachments_temp WHERE handler='".session_id()."'");
		
		// Audit
		app_audit($this->lang['system_audit_import_business']);
		
		system_garbage_collection();
		
		// Return data in JSON format so Mootools can handle
		echo json_encode( $return );
		exit();
	}
	/**
	 * Upload files to server
	 * 
	 * @return string JSON data
	 */
	private function Upload(){
		global $vars;
		$result = array();

		$result['time'] = date('r');
		$result['addr'] = substr_replace(gethostbyaddr($_SERVER['REMOTE_ADDR']), '******', 0, 6);
		$result['agent'] = $_SERVER['HTTP_USER_AGENT'];
		$result['session'] = session_id(); 
		
		if (count($_GET)) {
			$result['get'] = $_GET;
		}
		if (count($_POST)) {
			$result['post'] = $_POST;
		}
		if (count($_FILES)) {
			$result['files'] = $_FILES;
		}
		
		// we kill an old file to keep the size small
		if (file_exists('logs/uploads.log') && filesize('logs/uploads.log') > 102400) {
			unlink('logs/uploads.log');
		}

		$log = @fopen('logs/uploads.log', 'a');
		if ($log) {
			fputs($log, print_r($result, true) . "\n---\n");
			fclose($log);
		}
			
		// Validation		
		$error = false;
		if (!isset($_FILES['Filedata']) || !is_uploaded_file($_FILES['Filedata']['tmp_name'])) {
			$error = 'Invalid Upload';
		}
		
		// Init upload class
		$upload = new Upload();
		$upload->set_allowed_extensions(array('xml'));
		
		//$file = ($local) ? $upload->local_upload($local_storage, $local_filedata) : $upload->form_upload($fieldname);
		$file = $upload->form_upload('Filedata');		

		if ($file->init_error){
			$error = $file->error[0];
		}		
		
		/*set the max filesize*/
		$allowed_filesize = 2 * 1024 * 1024;
		 
		if( $allowed_filesize )
			$file->upload->set_max_filesize($allowed_filesize);		

		// Clean the filename
		$file->clean_filename('real');			
		
		// Store file in server
		if ( !$error ){
			$fileHash = md5_file($_FILES['Filedata']['tmp_name']);#Hash before we move it
			$file->move_file( 'upload/tmp/',true,true,0777 );
		}

		/**/
		if (sizeof($file->error)){
			$file->remove();
			$error = $file->error[0];
		}
		
		// Return results per file
		if ($error) {		
			$return = array(
				'status' => '0',
				'error' => $error,
				'mime'	=> $file->mimetype,
			);		
		} else {
			// Store on the database
			$this->DBAction = 'save';
			$this->data = array(
				'real_filename' => (string)trim($file->uploadname),
				'file_ext' 			=> (string)trim($file->extension),
				'filename' 			=> (string)trim($file->realname),
				'filesize' 			=> (int)trim($file->filesize),
				'mimetype' 			=> (string)trim($file->mimetype),
				'file_hash'			=> (string)$fileHash,
				'handler' 			=> (string)session_id(),
				'date_added' 		=> time()
				
			);	
			parent::SaveData( TBL_PREFIX.'attachments_temp' );			
			//
			$return = array(
				'status' 	=> '1',
				'name' 		=> $_FILES['Filedata']['name'],
				'hash' 		=> $fileHash,
				'mime' 		=> $file->mimetype,
				'session' => session_id(),
				'fileId' 	=> $this->lastId,
			);
		}
		unset($upload);		
		// Output
		if (isset($_REQUEST['response']) && $_REQUEST['response'] == 'xml') {
			// header('Content-type: text/xml');
		
			// Really dirty, use DOM and CDATA section!
			echo '<response>';
			foreach ($return as $key => $value) {
				echo "<$key><![CDATA[$value]]></$key>";
			}
			echo '</response>';
		} else {
			// header('Content-type: application/json');		
			echo json_encode($return);
		}
		// Audit
		app_audit(sprintf($this->lang['system_audit_import_file_uploaded'],$_FILES['Filedata']['name']));
		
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
		global $DB;

		if( !$projectId )
			trigger_error($this->lang['issues_error_project_not_defined'],E_USER_ERROR);
		
		$sql = $DB->sql_query("
			SELECT MAX(number) as nextNumber
			FROM ".TBL_PREFIX."issues
			WHERE project_id=".$projectId."
		");
		$row = $DB->sql_fetch( $sql );
		$DB->sql_free_result();
		
		return ($row['nextNumber']>0)?($row['nextNumber']+1):1;
	}
	/**
	 * Make info array to save into database
	 * 
	 * @param int Issue ID
	 * @param string Field name
	 * @param string Value of the field
	 * @return array Array with information to save
	 */
	private function GetHistory($id,$field,$value){		
		
		$history = array(
			'issue_id' 			=> (int)$id,	
			'changed_field' => (string)$field, #check the dictionary
			'old_value' 		=> (string)$value,
			'date_changed' 	=> (int)time(),
			'user_id' 			=> (int)$_SESSION['userId'],
		);			
		return $history;
	}	
	/**
	* Gets headers, this way we can have any profile imported for vendor comments
	*
	* @param
	* @param
	* @return 
	*/
	private function GetHeaders( $row,$langAndField ){		
		$cells = $row->getElementsByTagName( 'Cell' );
		// Assign real value from language file
		foreach( $langAndField as $k => $v ){
			$myField[strip_tags(strtolower($this->lang[$k]))] = $v;						
			$myIndex[] = strip_tags(strtolower($this->lang[$k]));
		}
		// Each cell on the header row
		foreach( $cells as $cell ){
			$colHeader = strip_tags(strtolower($cell->nodeValue));						
			$ind = $cell->getAttribute( 'Index' );
			if ( $ind != null ) $index = $ind;
			// Is the header available?
			if( in_array($colHeader,$myIndex) ){
				// Set index to cloumn header
				$this->XMLFields[($index+1)] = $myField[$colHeader];							
			}
			$index += 1;							
		}
		// Calculate array diff between file content and required fields
		$arrayDiff = array_diff(array_values($langAndField),array_values($this->XMLFields));					
		// Check if the import file is complete					
		if( count($arrayDiff)>0 ){
			$return = array(
				'success' => false,
				'message' => 'The import file is missing one or more columns',
			);
			system_garbage_collection();							
			// Return data in JSON format so Mootools can handle
			echo json_encode( $return );
			exit();						
		}
		return true;
	}
	/**
	*
	*/
	private function checkDiscoveredDate( $date ){
		// Check for data and format it
		$date = substr( $date,0,10 );
		list($day,$month,$year) = split('[/.-]', $date);
		$discovered = date('d/m/Y',mktime(0, 0, 0, $month, $day, $year));
		return $discovered;
	}
}
?>