<?php
/**
* $Id: class.reports.php 198 2013-01-16 14:48:37Z x119808 $
* Reports load class
*
* This file contains methods for reports loading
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
class Reports extends Data{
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
		$this->lang = file_load_dictionary(array('reports'),$preferences['language']);
		// Check permission
		app_check_permission( $_SESSION['groupId'],$this->module,$this->action );
		// Get the action to execute
		switch( $this->action ){
			case('get'):
				self::GetInfo();
			break;
			default:
				self::Show();
			break;
		}
	}
	/**
	 * Show the reports page
	 * @returns bool
	 */
	private function Show(){
		global $DB,$Session,$vars;
		
		// Init vars
		$preferences = app_get_users_preferences($_SESSION['userId']);		
		// User projects
		$projects = app_get_user_projects( $_SESSION['userId'] );		
		
		// Oems list
		$sql = $DB->query("
			SELECT oem_id,name
			FROM ".TBL_PREFIX."oems 
			ORDER BY name		
		");
		$i=0;
		while ( $row = $sql->fetch_assoc() ){
			$oems[$row['oem_id']] = $row['name'];
			$i++;
		}		
		
		// Reports list
		$sql = $DB->query("
			SELECT r.report_id,r.report_name
				,c.category_id,c.category_name,c.css_class
			FROM ".TBL_PREFIX."reports AS r 
			JOIN ".TBL_PREFIX."reports_categories AS c USING (category_id)
			WHERE enabled=1 and show_on_selection=1
			ORDER BY category_order,report_name		
		");
		$i=0;
		while ( $row = $sql->fetch_assoc() ){
			if ( $lastCategory != $row['category_id'] ){				
				$reportsList .= ($i>0)?'</ul><h3 class="'.$row['css_class'].'">'.$this->lang[$row['category_name']].'</h3><ul class="">':'<h3 class="'.$row['css_class'].'">'.$this->lang[$row['category_name']].'</h3><ul class="">';				
				$lastCategory = $row['category_id'];
			}
			$reportsList .= '<li class="rlist" rel="'.$row['report_id'].'" title="">'.$this->lang[$row['report_name']]."</li>";
			$i++;
		}
		$reportsList .= "</ul>\n";
		
		// Information to replace in template
		$htmlInfo = array(
			'reports.menu.projects' => html_create_list( $projects,'plist' ),
			'reports.menu.oem' => html_create_list( $oems,'olist' ),
			'reports.menu.reports' => $reportsList					
		);
	
		// Set the window title
		$Session->title = $this->lang['reports_window_title'];
		
		// Parse the file
		$this->HTML  = html_format( file_load_html( 'reports' ),$this->lang,$htmlInfo );		
		
		// Set the last project view, so we can parse it and add it to the menu button
		$this->extraQueryString = array();
		$this->extraQueryString['index'] = '&project='.$_SESSION['lastProject'];

		// Audit
		app_audit($this->lang['system_audit_view_reports']);		
		return true;
	}
	/**
	 * Information wrapper for passing to reports
	 * 
	 * @return string JSON data for mootools
	 */
	private function GetInfo(){
		global $DB,$Session,$vars;

		$error = false;
		//
		$return = array(
			'status' 	=> false,
			'message' => 'Could not process',
			'projects' => implode(',',$vars['projects'])
		);
		//		
		if ( !parent::Validate( array(
			array('ref'	,'n','reports_error_report_selected')
		) ) ){
			$error = true;
			$return['message'] = $this->message;
		}else{
			//Search callback function for selected report
			$sql = $DB->query("
				SELECT callback_function
				FROM ".TBL_PREFIX."reports
				WHERE report_id=".(int)$vars['ref']."
			");
			$row = $sql->fetch_assoc();
			$callback = $row['callback_function'];
			
			if( !$callback ){
				$error = true;
				$return['message'] = $this->lang['reports_error_report_selected'];
			}
			
			if( !method_exists( $this,$callback) ){
				$error = true;
				$return['message'] = $this->lang['reports_error_report_unavailable'];				
			}
		}
		//
		if(!$error){
			$return['message'] = 'Present report';
			$return['status'] = true;
			//Get report data calling callback function
			list($return['data'],$return['graph']) = self::$callback( (int)$vars['ref'] );						
		}else{
		}
		//
		echo json_encode($return);		
		// Audit
		app_audit($this->lang['system_audit_reports_requested']);
		system_garbage_collection();		
		exit();
	}
	/**
	 * Gets connected users
	 * @param int Report ID
	 * @return string HTML report data
	 */
	private function UsersConnected( $reportId ){
		global $DB,$Session,$vars;
		
		// Set query
		$sql = "
			SELECT s.session_id,s.username,s.last_activity,s.ip_address
			FROM ".TBL_PREFIX."sessions as s
			ORDER BY s.username
		";
		//
		parent::GetData( $sql );
		// 
		if( sizeof($this->data) ){
			$x = 0;
			foreach( $this->data as $key=>$field ){
				//
				$htmlInfo = array(
				);
				$html .= '
				<ul id="boxes-list" class="boxes-row-container '.( ($x++ % 2)?'bg-white':'bg-blue' ).'">
					<li class="">'.$field['username'].' '.( (session_id()==$field['session_id'])?' (Me) ':'' ).'</li>
					<li class=""><b>'.$this->lang['system_last_activity'].':</b> '.$field['last_activity'].'</li>
				</ul>
				';
			}			
		}else{
			$html = parent::SetNoRecordsFound('div');
		}		
		// Set final output
		$finalHTML  = app_reports_get_text($this->lang['reports_users_connected_title'],$html);
		$finalHTML .= app_reports_get_graphic($reportId);
		return array($finalHTML,$graph);
	}
	/**
	 * Gets issues per users
	 * @param int Report ID
	 * @return string HTML report data
	 */
	private function UsersIssues( $reportId ){
		global $DB,$Session,$vars;
		//
		list( $projectsString,$oemsString ) = app_reports_get_projects(_SQL_STRING);
		$timeVars = app_reports_get_time_options();
		
		// Set query
		$sql = "
			SELECT COUNT(issue_id) AS 'issues',u.user_id,CONCAT(firstname,' ',lastname) AS username
			FROM ".TBL_PREFIX."issues AS i
			 JOIN ".TBL_PREFIX."users AS u USING (user_id)
			WHERE ".( ($vars['type']==='oems')?'i.oem_id IN ('.$oemsString.')':'i.project_id IN ('.$projectsString.')' )."
				AND date_discovered BETWEEN ".$timeVars['from']." AND ".$timeVars['to']."
			GROUP BY user_id
			ORDER BY COUNT(issue_id) DESC
		";
		//
		parent::GetData( $sql );
		// 
		if( sizeof($this->data) ){
			$x = 0;
			foreach( $this->data as $key=>$field ){
				//
				$htmlInfo = array();
				$html .= '
				<ul id="boxes-list" class="boxes-row-container '.( ($x++ % 2)?'bg-white':'bg-blue' ).'">
					<li class="">'.$field['username'].'</li>
					<li class=""><b>'.$this->lang['system_total_issues'].':</b> '.$field['issues'].'</li>
				</ul>
				';
			}			
		}else{
			$html = parent::SetNoRecordsFound('div');
		}		
		// Set final output
		$finalHTML  = app_reports_get_text($this->lang['reports_users_issues_title'],$html);
		$finalHTML .= app_reports_get_graphic($reportId,app_get_vars(array('projects')));
		return array($finalHTML,$graph);
	}
	/**
	 * Gets connections per day
	 * @param int Report ID
	 * @return string HTML report data
	 */
	private function UsersConnections( $reportId ){
		global $DB,$Session,$vars;
		
		$months = array((date('m')-2),(date('m')-1),date('m'));
		$year = date('Y');
		foreach( $months as $n ){$monthsCondition .= "MONTH(date_added)=".$n." OR ";}
		$monthsCondition = preg_replace('/ OR $/','',$monthsCondition);		
		// Set query
		$sql = "
			SELECT COUNT(DISTINCT(user_id)) AS  total_users,MONTH(date_added) AS conn_date,'unique_users' AS alias_type
			FROM ".TBL_PREFIX."audit
			WHERE user_id>0
				AND module='login'
				AND ( ".$monthsCondition." ) AND YEAR(date_added)=".$year."
			GROUP BY MONTH(date_added)
			ORDER BY date_added
		";
		//
		parent::GetData( $sql );
		// 
		if( sizeof($this->data) ){
			$x = 0;
			foreach( $this->data as $key=>$field ){
				//
				$htmlInfo = array();
				$html .= '
				<ul id="boxes-list" class="boxes-row-container '.( ($x++ % 2)?'bg-white':'bg-blue' ).'">
					<li class="">'.sprintf($this->lang['reports_users_connections_total_users'],(date("F", mktime(0, 0, 0, (int)$field['conn_date'], 1, $year)))).'</li>
					<li class=""><b>'.$this->lang['system_total'].': </b>'.$field['total_users'].'</li>
				</ul>
				';
			}			
		}else{
			$html = parent::SetNoRecordsFound('div');
		}
		//Get total connections per month
		$sql = $DB->sql_query("
			SELECT COUNT(DISTINCT(user_id)) AS  total_users,DATE(date_added) AS conn_date
			FROM ".TBL_PREFIX."audit
			WHERE user_id>0
				AND module='login'
				AND ( ".$monthsCondition." ) AND YEAR(date_added)=".$year."
			GROUP BY DATE(date_added)
			ORDER BY date_added
		");
		while ( $row = $DB->sql_fetch( $sql ) ){
			$date = explode('-',$row['conn_date']);
			$totalConn[(int)$date[1]] += $row['total_users'];
		}
		if( is_array($totalConn) ){
			$html .= '
			<ul id="boxes-list" class="boxes-row-container boxes-separator">
				<li class=""></li>
			</ul>
			';
			foreach( $totalConn as $month => $total ){
					$html .= '
					<ul id="boxes-list" class="boxes-row-container '.( ($x++ % 2)?'bg-white':'bg-blue' ).'">
						<li class="">'.sprintf($this->lang['reports_users_connections_total_connections'],(date("F", mktime(0, 0, 0, (int)$month, 1, $year)))).'</li>
						<li class=""><b>'.$this->lang['system_total'].': </b>'.$total.'</li>
					</ul>
					';
			}
		}
		// Set final output
		$finalHTML  = app_reports_get_text($this->lang['reports_users_connections_title'],$html);
		$finalHTML .= app_reports_get_graphic($reportId,app_get_vars(array('projects')));
		return array($finalHTML,$graph);
	}
	/**
	 * Gets Issues by status
	 * @param int Report ID
	 * @return string HTML report data
	 */
	private function IssuesStatus( $reportId ){
		global $DB,$Session,$vars;

		//
		list( $projectsString,$oemsString ) = app_reports_get_projects(_SQL_STRING);
		$timeVars = app_reports_get_time_options();
		
		// Set query
		$sql = "
			SELECT `name` AS status_name,COUNT(issue_id) AS total
			FROM ".TBL_PREFIX."issues AS i
				JOIN ".TBL_PREFIX."telus_status AS s USING(status_id)
			WHERE ".( ($vars['type']==='oems')?'i.oem_id IN ('.$oemsString.')':'i.project_id IN ('.$projectsString.')' )."
				AND date_discovered BETWEEN ".$timeVars['from']." AND ".$timeVars['to']."
			GROUP BY status_id
			ORDER BY total DESC
		";
		//
		parent::GetData( $sql );
		// 
		if( sizeof($this->data) ){
			$x = 0;
			// Sum all issues
			foreach( $this->data as $key=>$field ){
				$total += $field['total']; 
			}
			//
			foreach( $this->data as $key=>$field ){
				//
				$htmlInfo = array(
				);
				$html .= '
				<ul id="boxes-list" class="boxes-row-container '.( ($x++ % 2)?'bg-white':'bg-blue' ).'">
					<li class="">'.$field['status_name'] .' ('.round($field['total']*100/$total,2).'%)</li>
					<li class=""><b>'.$this->lang['system_total'].':</b> '.$field['total'].'</li>
				</ul>
				';
			}
			$html .= '
			<ul id="boxes-list" class="boxes-row-container">
				<li class="" style="text-align:right;"><b>Total: '.$total.'</b></li>
			</ul>
			<ul id="boxes-list" class="boxes-row-container boxes-separator">
				<li class=""><a href="#" id="rep-issues-status-detail" onclick="reportViewDetail(this.id);" rel="22"><img src="templates/original/images/details.png" class="" border="0" />Detailed View</a></li>
			</ul>
			';
		}else{
			$html = parent::SetNoRecordsFound('div');
		}		
		// Set final output
		$finalHTML  = app_reports_get_text($this->lang['reports_issues_status_title'],$html);
		$finalHTML .= app_reports_get_graphic($reportId);
		return array($finalHTML,$graph);
	}
	/**
	 * Gets Issues by quality
	 * @param int Report ID
	 * @return string HTML report data
	 */
	private function IssuesQuality( $reportId ){
		global $DB,$Session,$vars;
		
		$preferences = app_get_users_preferences($_SESSION['userId']);
		
		//Get Vars (projects and dates)
		list( $projectsString,$oemsString ) = app_reports_get_projects(_SQL_STRING);
		$timeVars = app_reports_get_time_options();
		$phasesString = '';
		$categoriesString = '1';
		$myTotal = array();#Totals for issues per phase/status
		
		//Get status data from database
		$sql = $DB->sql_query("
			SELECT s.status_id,s.`name` AS status_name
			FROM ".TBL_PREFIX."telus_status AS s
			WHERE status_id<4
			ORDER BY s.status_order
		");
		while ( $row = $DB->sql_fetch( $sql ) ){
			$status[$row['status_id']] = $row['status_name'];	
		}		
		//Get functional areas data from database
		$sql = $DB->sql_query("
			SELECT c.category_name,f.functional_area_id,f.`name` as functional_name,f.category_id,f.description
			FROM ".TBL_PREFIX."functional_areas AS f
				JOIN ".TBL_PREFIX."functional_areas_categories AS c USING (category_id)
			WHERE f.category_id IN (".$categoriesString.")
			ORDER BY c.category_id,f.`name`
		");
		while ( $row = $DB->sql_fetch( $sql ) ){
			$areas[$row['category_id']][$row['functional_area_id']] = $row['functional_name'];
			$areasId[$row['functional_name']] = $row['functional_area_id'];	
		}
		//Get phases data from database
		$sql = $DB->sql_query("
			SELECT phase_id,`name` as phase_name
			FROM ".TBL_PREFIX."phases
			".( empty($phasesString)?'':'WHERE phase_id IN ('.$phasesString.')' )."
			ORDER BY phase_order
		");
		while ( $row = $DB->sql_fetch( $sql ) ){
			$phases[$row['phase_id']] = $row['phase_name'];	
		}		
		// Lets create arrays to display data
		foreach ($areas as $cat => $area){			
			foreach ($area as $areaId => $areaName){				
				foreach ($phases as $phaseId => $phaseName){						
					foreach ($status as $statusId => $statusName){												
						//Get issues data from database
						$sql = $DB->sql_query("
							SELECT COUNT(issue_id) AS total
							FROM ".TBL_PREFIX."issues AS i
							WHERE ".( ($vars['type']==='oems')?'i.oem_id IN ('.$oemsString.')':'i.project_id IN ('.$projectsString.')' )."
								AND date_discovered BETWEEN ".$timeVars['from']." AND ".$timeVars['to']."
								AND status_id=".(int)$statusId."
								AND functional_area_id=".(int)$areaId."
								AND found_phase_id=".(int)$phaseId."
							ORDER BY ".( ($vars['type']=='oems')?'oem_id':'project_id' )."	
						");						
						$row = $DB->sql_fetch( $sql );
						$data[$areaName][$phaseName][$statusId] = (int)$row['total'];
						$DB->sql_free_result();						
						//Phase/Status totals
						$total[$phaseName][$statusId] +=(int)$row['total'];
					}
				}
			}			
		}
		// 
		if( sizeof($data) ){
			// Set the headers
			foreach( $data as $area=>$row ){
				$html .='<tr id="" rel="">';
				$html .='<td>&nbsp;</td>';
				$x = 0;
				$j = 0;
				foreach( $row as $phase=>$statusInner ){					
					$html .='<td class="report-table-cell column_'.$j.'" id="column_'.$j.'" colspan="3" style="border-bottom:1px solid #000;background-color:'.$preferences['view_column_color_'.(($x % 4)+1)].';"><a href="#" class="no-line font-10" onClick="reportDeleteColumn(\'column_'.$j.'\');" title="Delete Column">'.$phase.'</a></td>'."\n";
					$x++;
					$j++;
				}
				$html .="</tr>\n";
				
				$html .='<tr>';
				$html .='<td class="highlight font-10 report-category-header" style="">'.$this->lang['reports_functional_area'].'</td>';
				
				$j = 0;
				foreach( $row as $phase=>$statusInner ){					
					foreach( $statusInner as $id=>$total ){
						$html .='<td class="highlight bold report-category-header report-table-cell column_'.$j.'" id="column_'.$j.'" style="" title="'.$status[$id].'">'.substr($status[$id],0,1).'</td>'."\n";	
					}
					$j++;
				}				
				$html .="</tr>\n";
				break;
			}
			//
			$j=0;
			foreach( $data as $area=>$row ){
				$htmlTemp ='<tr id="area_'.$j.'" rel="'.$area.'">';
				$htmlTemp .='<td class="report-table-cell-left font-10" style=""><a href="#" class="no-line font-10" onClick="getQualityDetail('.$areasId[$area].'); reportDeleteRow(\'area_'.$j.'\')">'.$area.'</a></td>';
				$x = 0;
				$y = 0;
				$totalTemp = 0; #Controls row total
				foreach( $row as $phase=>$status ){					
					$bgColor = html_hex_lighter($preferences['view_column_color_'.(($x % 4)+1)],60);
					$x++;
					foreach( $status as $id=>$total ){
						$htmlTemp .='<td class="report-table-cell column_'.$y.'" id="column_'.$y.'" style="background-color:'.$bgColor.';">'.$total.'</td>';
						$totalTemp += $total;
						
						// Total per phase per status
						$myTotal[$phase][$id] += $total;
					}
					$y++;	
				}
				$htmlTemp .="</tr>\n";
				$j++;
				
				//Add internal data to the table
				if ( $totalTemp )
					$html .= $htmlTemp; 
			}
			// Create total row
			$j=0;
			foreach( $data as $area=>$row ){
				$html .='<tr id="" rel="'.$area.'">';
				$html .='<td class="font-10 report-table-cell" style="">'.$this->lang['system_total'].'</td>';
				$x = 0;
				$y = 0;
				foreach( $row as $phase=>$status ){					
					$bgColor = html_hex_lighter($preferences['view_column_color_'.(($x % 4)+1)],60);
					$x++;
					foreach( $status as $id=>$total ){
						$html .='<td class="bold report-table-cell column_'.$y.'" id="column_'.$y.'" style="background-color:'.$bgColor.';">'.$myTotal[$phase][$id].'</td>';
					}
					$y++;	
				}
				$htmlTemp .="</tr>\n";
				$j++;
				break;
			}
		}else{
			$html = parent::SetNoRecordsFound('div');
		}
		$html = '<table id="list-table" class="list-table" cellspacing="1" cellpadding="0" border="0" width="98%" name="list-table">'.$html.'</table>';
		// Set final output
		$finalHTML  = app_reports_get_text($this->lang['reports_issues_quality_title'],$html,'none','subcontent-table');
		//$finalHTML .= app_reports_get_graphic($reportId);
		return array($finalHTML,$graph);
	}
	/**
	 * Gets Issues Quality detail
	 * @param int Report ID
	 * @return string HTML report data
	 */
	private function IssuesQualityDetail( $reportId ){
		global $DB,$Session,$vars;

		//
		list( $projectsString,$oemsString ) = app_reports_get_projects(_SQL_STRING);
		$timeVars = app_reports_get_time_options();
		
		// Get Functional area information
		$sql = $DB->sql_query("
			SELECT functional_area_id,`name`
			FROM ".TBL_PREFIX."functional_areas
			WHERE functional_area_id=".(int)$vars['area']."
		");
		$areaInfo = $DB->sql_fetch( $sql );		
		// Set query
		$sql = "
			SELECT COUNT(issue_id) AS total,s.name AS status_name,p.name AS phase_name
			FROM ".TBL_PREFIX."issues AS i
				JOIN ".TBL_PREFIX."phases AS p ON (found_phase_id=phase_id)
				JOIN ".TBL_PREFIX."telus_status AS s USING (status_id)
			WHERE functional_area_id=".(int)$vars['area']."
				AND ".( ($vars['type']==='oems')?'i.oem_id IN ('.$oemsString.')':'i.project_id IN ('.$projectsString.')' )."
				AND date_discovered BETWEEN ".$timeVars['from']." AND ".$timeVars['to']."
			GROUP BY status_name,found_phase_id
			ORDER BY phase_order,status_id
		";
		//
		parent::GetData( $sql );
		// 
		if( sizeof($this->data) ){
			$x = 0;		
			//
			foreach( $this->data as $key=>$field ){
				//Main cat
				if( $lastCat != $field['phase_name'] ){
					$html .= '
					<ul id="boxes-list" class="boxes-row-container">
						<li class="title">'.$field['phase_name'].'</li>
					</ul>
					';					
					$lastCat = $field['phase_name'];
				}
				//
				$htmlInfo = array(
				);
				$html .= '
				<ul id="boxes-list" class="boxes-row-container '.( ($x++ % 2)?'bg-white':'bg-blue' ).'">
					<li class="">'.$field['status_name'] .' : '.(int)$field['total'].'</li>
				</ul>
				';
				$totalIssues += (int)$field['total'];
			}
		}else{
			$html = parent::SetNoRecordsFound('div');
		}
		$html .= '
		<ul id="boxes-list" class="boxes-row-container '.( ($x++ % 2)?'bg-white':'bg-blue' ).'">
			<li class="bold align-right">'.$this->lang['system_total_issues'].': '.(int)$totalIssues.'</li>
		</ul>
		<ul id="boxes-list" class="boxes-row-container boxes-separator">
			<li class="" style="">
				<span style=""><a href="#" id="rep-issues-quality-detail" onclick="setPreviousContent();" rel="24"><img src="templates/original/images/details.png" class="" border="0" />'.$this->lang['reports_go_back'].'</a></span>
				<span style="float:right;"><a href="#" id="rep-issues-quality-detail" onclick="getQualityDetail('.(int)$vars['area'].');" rel="24" title="'.$this->lang['system_refresh'].'"><img src="templates/original/images/refresh.png" class="" border="0" alt="'.$this->lang['system_refresh'].'" title="'.$this->lang['system_refresh'].'" /></a></span>
			</li>				
		</ul>
		';
		// Set final output
		$finalHTML  = app_reports_get_text(sprintf($this->lang['reports_issues_quality_detail_title'],$areaInfo['name']),$html);
		$finalHTML .= app_reports_get_graphic($reportId);
		return array($finalHTML,$graph);
	}
}
?>