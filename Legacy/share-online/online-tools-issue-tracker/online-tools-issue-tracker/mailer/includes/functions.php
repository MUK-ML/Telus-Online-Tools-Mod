<?
/**
* @version	$Id: functions.php 164 2010-05-26 18:20:40Z x124246 $
* @package	IssuesTracker
* @subpackage	Local Functions
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* Application specific functions
*/
/**
* Application Menu
* 
* When the user belongs to the administrator group we show every module, no matter what the permissions are
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @param 
* @return
*/
function app_html_menu( $extraQueryString ){
	global $DB,$TelusApp,$vars;	
	
	$pageInfo = http_extract_current_page();
	if( app_get_browser() === _MOBILE || (strstr($pageInfo['script_path'], '/mobile/')) ){
		$html .= '<li class="menu-item-logout"><a href="'.http_site_url().'/index.php?action=logout" class="menu-item-logout">'.$TelusApp->lang['system_menu_logout'].'</a></li>';
	}else{	
		// Get the menu for the user group
		$sql = $DB->sql_query("
			SELECT name,class,description,access,menu_alias,query_string,css_class
			FROM ".TBL_PREFIX."modules
			WHERE access & ".( ( (int)$_SESSION['groupId']===1 )?'access':'(SELECT modules FROM groups WHERE group_id='.(int)$_SESSION['groupId'].')' )."
				AND show_on_menu=1 
			ORDER BY show_order
		");	
		while ( $row = $DB->sql_fetch( $sql ) ){		
			$class = ($row['name']==$vars['module'])?' chosen':'';
			$extraUrl = $extraQueryString[$row['name']];		
			$html .= '<li class="'.$row['css_class'].''.$class.'"><a href="'.http_site_url().'/index.php?module='.$row['name'].'&'.$row['query_string'].$extraUrl.'" class="'.$row['css_class'].''.$class.'">'.$TelusApp->lang[$row['menu_alias']].'</a></li>';		
		}	
		// Fixed menu items
		$html .= '<li class="menu-item-logout"><a href="'.http_site_url().'/index.php?action=logout" class="menu-item-logout">'.$TelusApp->lang['system_menu_logout'].'</a></li>';
		$html .= '<li class="menu-item-feedback" style="float:right;"><a href="'.config_load('system_bugtracker_url').'" target="_blank" class="menu-item-feedback">'.$TelusApp->lang['system_menu_feedback'].'</a></li>';
		$html .= '<li class="menu-item-help" style="float:right;"><a href="'.http_site_url().'/help/releases.html" target="_blank" class="menu-item-help" id="help">'.$TelusApp->lang['system_menu_help'].'</a></li>';
	}
	return array( $html );
}
/**
 * Calculates the real technical impact to get the Priority
 * 
 * @author	Alexander Guevara (Alexander.Guevara@telus.com) 
 * @param int $impact Technical impact
 * @param int $probability Technical probability
 * @return int Calculated technical impact
 */
function app_calculate_tec_impact( $impact,$probability ){
	// impact / prob
	$matrix[1][1] = 4; #LL
	$matrix[1][2] = 3; #LM
	$matrix[1][3] = 3; #LH
	$matrix[2][1] = 3; #ML
	$matrix[2][2] = 2; #MM
	$matrix[2][3] = 1; #MH
	$matrix[3][1] = 2; #HL
	$matrix[3][2] = 1; #HM
	$matrix[3][3] = 1; #HH
	
	return $matrix[$impact][$probability];
}
/**
 * Calculates the priority
 * 
 * @author	Alexander Guevara (Alexander.Guevara@telus.com) 
 * @param int Technical priority
 * @param int TELUS Business Impact
 * @return int Calculated priority
 */
function app_calculate_telus_impact( $impact,$telus ){

	// impact / telus impact
	$matrix[1][1] = 2;
	$matrix[1][2] = 1;
	$matrix[1][3] = 1;
	$matrix[2][1] = 3;
	$matrix[2][2] = 2;
	$matrix[2][3] = 1;
	$matrix[3][1] = 4;
	$matrix[3][2] = 3;
	$matrix[3][3] = 2;
	$matrix[4][1] = 4;
	$matrix[4][2] = 4;
	$matrix[4][3] = 3;	
	return $matrix[$impact][$telus];
}
/**
 * Calculates the priority (version 2)
 * Notes: 3 = High 
 *				2 = Medium
 *				1 = Low
 * 
 * @author	Alexander Guevara (Alexander.Guevara@telus.com) 
 * @param int Technical Impact
 * @param int TELUS Business Impact
 * @return int Calculated priority
 */
function app_calculate_telus_priority( $impact,$telus ){
	// impact / telus impact
	$matrix[1][1] = 4;
	$matrix[1][2] = 3;
	$matrix[1][3] = 3;
	$matrix[2][1] = 3;
	$matrix[2][2] = 2;
	$matrix[2][3] = 2;
	$matrix[3][1] = 3;
	$matrix[3][2] = 2;
	$matrix[3][3] = 1;
	return $matrix[$impact][$telus];
}
/**
 * Opens a tr tag for the index page rows
 * @author	Alexander Guevara (Alexander.Guevara@telus.com) 
 * @return string TR opening tag
 */
function app_index_html_open_tr( $issueId ){
	return "<tr class=\"full-row\" rel=\"".$issueId."\" >\n";
}
/**
 * 
 * @author	Alexander Guevara (Alexander.Guevara@telus.com) 
 * @return string TR closing tag
 */
function app_html_close_tr(){
	return "</tr>\n";
}
/**
 * 
 * @author	Alexander Guevara (Alexander.Guevara@telus.com)
 * @return string TH opening tag
 */
function app_html_open_th($width){
	return '<th width="'.($width).'px" id="" class="locked">';
}
/**
 * 
 * @author	Alexander Guevara (Alexander.Guevara@telus.com) 
 * @return string TR closing tag
 */
function app_html_close_th(){
	return "</th>\n";
}
/**
 * 
 * @param string DB field name
 * @param array Field/Cell properties
 * @param array User preferences
 * @return string HTML cell format
 */
function app_html_index_issues_cells($fieldName,$properties,$preferences){
	static $cellColor=0;
	$cellColor++;
	if(!($cellColor % 5))$cellColor++;
	$color = '%cell.color_'.($cellColor % 5).'%';
	return "\n".'<td class="font-10 my-index-td" style="background-color:'.$color.';" align="'.$properties[3].'" width="'.$properties[2].'px" rel="'.$fieldName.'" goto="%issues.url%" ><span width="'.$properties[2].'" class="" style="width:'.$properties[2].';font-size:inherit;word-wrap:break-word;">%issue.'.$fieldName.'%</span></td>';
}
/**
 * Get defaults fields for the index page
 * @author	Alexander Guevara (Alexander.Guevara@telus.com) 
 * @return array Set of fields
 * @param mixed List of fields or condition to search fields
 * @param string Where to see the fields, only for order fields
 */
function app_get_default_fields( $groupID,$view='issues' ) {
	global $DB;
	
	$groupID = empty($groupID)?0:$groupID;
	$fields = array();
	$tableSize = 0;
	
	$sql = $DB->sql_query("
		SELECT field_name,field_type,column_size,column_align,excel_column_size,real_field_name
		FROM ".TBL_PREFIX."issues_index_fields as f
			JOIN issues_index_groups_fields USING(field_id)
		WHERE group_id=".$groupID."
		ORDER BY ".( ($view =='issues')?'f.field_order':'f.excel_field_order' )."
	");
	if( $DB->sql_get_num_rows( $sql ) ){
		while ( $row = $DB->sql_fetch( $sql ) ) {
			$type = ( empty($row['field_type']) )?false:$row['field_type'];
			$excelColumnSize = round(($row['column_size']*10)/75); #10 chars is 75px (reference)
			
			//show,type[html,label..],html column size,column align,excel column size
			$fields[$row['field_name']] = array(true,$type,$row['column_size'],$row['column_align'],$excelColumnSize,$row['real_field_name']);
			
			$tableSize += $row['column_size'];
		}
		$DB->sql_free_result();
	}else{
		// Check if we have admin group fields
		$sql = $DB->sql_query("
			SELECT field_name
			FROM ".TBL_PREFIX."issues_index_fields as f
				JOIN issues_index_groups_fields USING(field_id)			
			LIMIT 1
		");
		if( !$DB->sql_get_num_rows( $sql ) ){
			// Insert default fields for admin (this prevent the PHP recursive error)
			$sql = $DB->sql_query("
				INSERT INTO ".TBL_PREFIX."issues_index_groups_fields ( field_id,group_id,field_order ) 
				SELECT field_id,'1','0' FROM ".TBL_PREFIX."issues_index_fields WHERE is_default=1	
			");	
		}
		$fields = app_get_default_fields( 1 );		
	}
	return array($fields,$tableSize);
}
/**
 * Returns a string with a condition to pass to a query
 * 
 * @author	Alexander Guevara (Alexander.Guevara@telus.com) 
 * @param string term to search
 * @param array set of database fields to search in
 * @return string Query condition
 */
function app_get_quick_search( $term,$fields ){
	global $vars;

	$query = '';
	$queries = explode(' ',$term);

	if( !empty($term) && sizeof($fields) ){
		
		foreach( $fields as $field ){
			
			foreach ( $queries as $term ){		
				$query .= $field."='{$term}' or ";
			}
		}
		$query = preg_replace('/ or $/','',$query);
		$query = '('.$query.')';		
		$vars['page'] = 0;
	}else{
		return '';
	}
	return $query;
}
/**
 * Returns a string with a condition to pass to a query with full text search
 * 
 * @author	Alexander Guevara (Alexander.Guevara@telus.com) 
 * @param string term to search
 * @param array set of database fields to search in
 * @return string Query condition
 */
function app_get_quick_search_full_text( $term,$fields,$int=false ){
	global $vars;

	$query = '';
	$queries = explode(' ',$term);

	if( !empty($term) && sizeof($fields) ){
		
		foreach( $fields as $field ){
			$matches .= $field.',';
		}			
		foreach ( $queries as $term ){		
			if( is_numeric($term) ){
				$numbers .= $term.' ';
			}else{
				$terms .= $term.',';
			}
		}
		if( !empty($terms) && !$int )
			$query = 'MATCH( '.preg_replace( "/,$/","",$matches ).' ) AGAINST (\''.preg_replace( "/,$/","",$terms ).'\' IN BOOLEAN MODE )';
				
		// Do we have any number? assume we are searching for "Issue Number"
		if( !empty($numbers) && !$int ){
			$extra =  app_get_quick_search(trim($numbers),array('number'));
			$query .=( empty($terms)?$extra:' OR '.$extra );
		}	else{
			$extra =  app_get_quick_search(trim($numbers),array('number'));
			$query .=( empty($terms)?$extra:''.$extra );		
		}
		$vars['page'] = ($vars['extended'])?$vars['page']:0;		
	}else{
		return '';
	}
	return $query;
}
/**
 * 
 * @author	Alexander Guevara (Alexander.Guevara@telus.com) 
 * @param int Project ID
 * @param int User group ID
 * @param int User ID
 * @param bool True if we want to show system error to the user
 * @return bool False if the user does not have permission
 */
function app_check_project_permission( $projectId,$userId,$showError=true){
	global $DB;

	$projectId= empty($projectId)?0:$projectId;
	$userId 	= empty($userId)?0:$userId;
	
	// Admin user or admin group?
	if( (int)$userId===1 ) return true;
	if( (int)$projectId===-1 ) return true;
	
	$sql = $DB->sql_query("
		SELECT user_id,project_id
		FROM ".TBL_PREFIX."projects_users
		WHERE user_id=".$userId." 
			AND project_id=".$projectId."
	");
	
	if( !$DB->sql_get_num_rows( $sql ) && $showError ){
		trigger_error('You don\'t have enough access privileges to see this page.<br />If you think there is an error regarding your user access please contact your System Administrator.', E_USER_ERROR);
	}elseif( !$DB->sql_get_num_rows( $sql ) ){
		return false;
	}else{
		return true;
	}	
	return false;
}
/**
 * Sets default project for user
 * 
 * @param int user Group ID
 * @return int Project ID
 */
function app_get_default_project( $userId ){
	global $DB;
	
	$userId = empty($userId)?0:$userId;
	
	// If admin, take any project randomly
	if((int)$userId===1){
		$sql = $DB->sql_query("
			SELECT project_id
			FROM ".TBL_PREFIX."projects
			WHERE is_enabled=1
			ORDER BY RAND()
			LIMIT 1
		");
		$row = $DB->sql_fetch( $sql );
		return $row['project_id'];		
	}	
	// Search project
	$sql = $DB->sql_query("
		SELECT project_id
		FROM ".TBL_PREFIX."projects_users
		WHERE user_id=".$userId."
		LIMIT 1
	");
	
	$row = $DB->sql_fetch( $sql );	
	if( !$row['project_id'] ){
		return 0;
	}else{
		return $row['project_id'];
	}
	$DB->sql_free_result( $sql );
	return 0;	
}
/**
 * Creates fields for adding issues dynamically
 * @param array Field Properties
 * @param array Dictionary loaded words
 * @param string CSS class name
 * @return string HTML code
 */
function app_create_html_field($properties,$words,$class){
	$html = '';
	
	$name = $properties['name'];
	$type = $properties['type'];
	$required = $properties['required'];
	$maxLength = empty( $properties['maxlength'] )?'':'maxlength="'.$properties['maxlength'].'"';
	$minLength = empty( $properties['minlength'] )?'':'minlength="'.$properties['maxlength'].'"';
	$mask = empty( $properties['mask'] )?'':'mask="'.$properties['mask'].'"';
	
	$label = empty($words['issues_'.$name])?'issues_'.$name:$words['issues_'.$name];
	$errorMessage = empty($words['issues_error_'.$name])?'issues_error_'.$name:$words['issues_error_'.$name];
	
	$cellLabelWidth=15;
	$cellInputWidth=85;
	
	$timestamp = '';
	if( $properties['timestamp'] )
		$timestamp = '
			<div class="actions">
				<a class="button-plain timestamp" href="#" ref="'.$name.'">{issues_add_timestamp}</a>
			</div>';	
	switch($type){
		case('text'):
			$html ='
			<tr class="'.$class.'">	
				<td width="'.$cellLabelWidth.'%" class="issues-row-field"><label for="'.$name.'" name="label_'.$name.'" id="label_'.$name.'" required="'.$required.'" class="spacer">'.$label.'</label></td>	
				<td width="'.$cellInputWidth.'%" class="issues-row-input" id="issues-row-input">
					<input type="text" name="'.$name.'" id="'.$name.'" class="std-textbox" value="%issues.'.$name.'%" '.$maxLength.' required="'.$required.'" message="'.$errorMessage.'" '.$minLength.' />
				</td>
			</tr>	
			';
		break;
		case('select'):
			$html ='
			<tr class="'.$class.'">	
				<td width="'.$cellLabelWidth.'%" class="issues-row-field"><label for="'.$name.'" name="label_'.$name.'" id="label_'.$name.'" required="'.$required.'" class="spacer">'.$label.'</label></td>
				<td width="'.$cellInputWidth.'%" class="issues-row-input" id="issues-row-input">
					<select name="'.$name.'" class="std-select" id="'.$name.'" required="'.$required.'"  message="'.$errorMessage.'">%issues.box.'.$name.'%</select>
				</td>
			</tr>
			';
		break;
		case('textarea'):
			$html ='
			<tr class="'.$class.'">	
				<td width="'.$cellLabelWidth.'%" class="issues-row-field"><label for="'.$name.'" name="label_'.$name.'" id="label_'.$name.'" required="'.$required.'" class="spacer">'.$label.'</label></td>
				<td width="'.$cellInputWidth.'%" class="issues-row-input" id="issues-row-input">
					'.$timestamp.'
					<div class="clear"></div>
					<textarea name="'.$name.'" class="std-textarea" id="'.$name.'" required="'.$required.'"  message="'.$errorMessage.'" rows="10">%issues.'.$name.'%</textarea>
				</td>
			</tr>
			';
		break;
		case('date'):
			$html ='
			<tr class="'.$class.'">
				<td width="'.$cellLabelWidth.'%" class="issues-row-field"><label for="'.$name.'" name="label_'.$name.'" id="label_'.$name.'" required="'.$required.'" class="spacer">'.$label.'</label></td>
				<td width="'.$cellInputWidth.'%" class="issues-row-input" id="issues-row-input">
					<input type="text" name="'.$name.'" id="'.$name.'" class="std-textbox" value="%issues.'.$name.'%" '.$maxLength.' required="'.$required.'" message="'.$errorMessage.'" '.$minLength.' '.$mask.' /><img src="templates/original/images/cal.gif" onclick="return showCalendar(\''.$name.'\', \'%d/%m/%Y\');" style="padding-left:5px;" />
				</td>
			</tr>	
			';
		break;
		case('label'):
			$html ='
			<tr class="'.$class.'">
				<td width="'.$cellLabelWidth.'%" class="issues-row-field"><label for="'.$name.'" name="label_'.$name.'" id="label_'.$name.'" required="'.$required.'" class="spacer">'.$label.'</label></td>
				<td width="'.$cellInputWidth.'%" class="issues-row-input" id="read_'.$name.'">
					%issues.'.$name.'%
				</td>
			</tr>	
			';
		break;		
	}
	return $html;
}
/**
 * Check permission for a specific module and action
 * @param $groupId
 * @param $module
 * @param $action
 * @return unknown_type
 */
function app_check_permission($groupId,$module,$action,$bool=false){
	global $DB;
	
	$module = (empty($module))?'hack':$module;
	
	// Get the permission
	$sql = $DB->sql_query("
		SELECT COUNT(name) AS total
		FROM ".TBL_PREFIX."modules
		WHERE access & ".( ( (int)$_SESSION['groupId']===1 )?'access':'(SELECT modules FROM groups WHERE group_id='.(int)$_SESSION['groupId'].')' )."
			AND name='".(string)$module."'
		
	");	
	$row = $DB->sql_fetch( $sql );
	
	if ($row['total']){
		return true;
	}else{
		if( !$bool ){
			log_save( 'error',"Tried to get into a restricted area",array($_SESSION));
			trigger_error('You don\'t have enough access privileges to see this page.<br />If you think there is an error regarding your user access please contact your System Administrator.', E_USER_ERROR);
			exit();
		}else{
			return false;
		}
	}
	return false;
}
/**
 * Creates the tab and table wrapper for the form
 * @param string Tab title
 * @param int index for the tab
 * @return string HTML Code 
 */
function app_html_issues_open_tab($text,$index){ 
	$html ='
		<h4 title=""><span class="tab-index" rel="'.$index.'">'.$text.'</span></h4>
		<div id="issue-form-height">
		<table width="100%" cellpadding="0" cellspacing="1" border="0">
	';
	return (string)$html;
}
/**
 * Closes the tab and table for the form
 * @return string HTML Code
 */
function app_html_issues_close_tab(){
	$html = '</table>';
	$html .= '</div>';	
	return (string)$html ;
}
/**
 * 
 * @param $userid
 * @param $profile
 * @return unknown_type
 */
function app_issues_get_fields($userId,$profile=0){
	global $DB;
			
	// Load user preferences
	$preferences = app_get_users_preferences($userId);
	
	// A profile was requested, get info from profile table
	if( !empty($profile) ){
		$profilesInfo = app_get_profile_fields($userId,$profile);
		$userInfo['pref_issues_fields'] = $profilesInfo['issues_fields'];
		
		$temp = json_decode($profilesInfo['fields_properties'],true);
		$preferences['field_widths'] = $temp['field_widths'];
		$preferences['field_orders'] = $temp['field_orders'];
		unset($temp);
	}else{
		// Set query
		/*$sql = $sql = $DB->sql_query("
			SELECT u.pref_issues_fields				
			FROM ".TBL_PREFIX."users as u
			WHERE user_id=".$userId."
		");
		//
		$userInfo = $DB->sql_fetch( $sql );
		$DB->sql_free_result();*/
	}		
	//
	$fields = array();
	$tableSize = 0;
	$userInfo['pref_issues_fields'] = empty($userInfo['pref_issues_fields'])?0:$userInfo['pref_issues_fields'];
	
	if( !empty($userInfo['pref_issues_fields']) || $profile>0 ){
		$sql = $DB->sql_query("
			SELECT field_id,field_name,field_type,column_size,column_align,field_order,real_field_name
			FROM ".TBL_PREFIX."issues_index_fields as f
			WHERE field_id IN (".str_replace(';',',',$userInfo['pref_issues_fields']).")
			ORDER BY f.field_order
		");
		$fieldsArray = array();
		while ( $row = $DB->sql_fetch( $sql ) ) {
			
			$row['field_order'] = (empty($preferences['field_orders'][$row['field_id']])?$row['field_order']:$preferences['field_orders'][$row['field_id']]);
			
			$fieldsArray[$row['field_id']] = $row;
			$fieldOrder[$row['field_id']] = $row['field_order'];
		}
		asort($fieldOrder);
		
		foreach( $fieldOrder as $key=>$value ){
			$row = $fieldsArray[$key];
			$type = ( empty($row['field_type']) )?false:$row['field_type'];
			
			// Get column size
			$columnSize = (empty($preferences['field_widths'][$row['field_id']])?$row['column_size']:$preferences['field_widths'][$row['field_id']]);
			$excelColumnSize = round(($columnSize*10)/75); #10 chars is 75px (reference)
			
			$fields[$row['field_name']] = array(true,$type,(int)$columnSize,$row['column_align'],$excelColumnSize,$row['real_field_name']);
			
			$tableSize += $columnSize;
		}
	}else{
		return false;
	}
	unset($userInfo);
	return array($fields,$tableSize);
}
/**
 * Insert in to the database the application activiy
 * @param string Brief explanation of the action comitted
 * @return bool True when executed
 */
function app_audit( $brief ){
	global $DB,$vars;

	$newExportVars = array_merge($vars,$_SESSION);
	
	/*foreach( $exportVars as $k => $v ){
		if ( strstr($v,'password') ){
			$v = '********';
		}
		$newExportVars[$k] = $v;
	}*/

	$sql_ary = array(				
		'user_id'			=> (int)$_SESSION['userId'],
		'module'			=> $vars['module'],
		'date_added'	=> date('Y-m-d H:i:s'),
		'action'			=> (string)$brief,
		'description'	=> var_export( $newExportVars,true ),
		'ip_address'	=> (string)( $vars['IP_ADDRESS'] ),
		'browser'	=> (string)system_browser_version()
	);
	// Insert
	$DB->sql_query("
		INSERT INTO ".TBL_PREFIX."audit
		". $DB->sql_build_array('INSERT', $sql_ary) ."
	");	
	
	return true;
}
/**
 * Checks, locks or unlocks an Issue
 * 
 * If an Issue has more than X minutes locked, set it free. Maybe the user logged out or got disconnected
 * @param string Action to perform [check|lock|unlock]
 * @param int Issue ID
 * @param int User Id
 * @param object Actual PHP object (module) 
 * @return bool True when Issue is locked
 */
function app_issues_locking( $action,$issueId,$userId,&$ojb ){
	global $DB,$Session;
	if ($issueId<1) return true;
	if (empty($action)) return true;
	
	//
	$categoryLocked = false;
	
	// We just want to unlock all issues.. this prevent idling issues when exiting from edition mode
	if(  $action==='unlockall' ){
		if( $userId ){
			$DB->sql_query("UPDATE ".TBL_PREFIX."issues SET readonly=0,readonly_date=0,locked_by=0 WHERE locked_by=".$userId."");
		}
		return true;		
	}
	
	// Check for issue's locked time and deleted status
	$sql = $DB->sql_query("
		SELECT i.deleted,i.readonly,i.readonly_date,i.locked_by,i.category_id
			,CONCAT(u.firstname,' ',u.lastname) AS full_name
		FROM ".TBL_PREFIX."issues AS i
			LEFT JOIN ".TBL_PREFIX."users AS u ON(u.user_id=i.locked_by)
		WHERE i.issue_id=".$issueId."
	");
	$row = $DB->sql_fetch( $sql );
	$DB->sql_free_result($sql);

	// The Issue is deleted, just go back as locked
	if( $row['deleted'] ){
		$ojb->message = $ojb->lang['issues_error_issue_is_closed'];
		return true;
	}	
	// Validate time, if the issue has been idle for n minutes or more, we unlock it
	if( ($row['readonly_date']) && date_diff1( $row['readonly_date'],time(),'minutes' )>=config_load('issues_locking_time') ){
		$row['readonly'] = 0;
		$row['locked_by'] = 0;
		$action = 'lock';
	}	
	// If read only, return with message
	if( $row['readonly'] && ( $row['locked_by']!=$userId  ) ){
		$ojb->message = sprintf($ojb->lang['issues_error_issue_is_locked'],$row['full_name'],date_diff1( $row['readonly_date'],time(),'minutes' ) );
		return true;
	}
	
	// If the user does not have the issue category assigned, we make it read only.
	//echo $row['category_id'];exit;
	$sql = $DB->sql_query("
		SELECT categories
		FROM ".TBL_PREFIX."groups
		WHERE group_id=".(int)$_SESSION['groupId']."
	");
	$groupInfo = $DB->sql_fetch( $sql );	
	$DB->sql_free_result($sql);
	$categories = explode(';',$groupInfo['categories']);	
	if ( !in_array($row['category_id'],$categories) ){	
		$ojb->message = $ojb->lang['issues_error_issue_is_locked_category'];
		return true;
	}
	//
	switch( $action ){
		case('lock'):
			$DB->sql_query("UPDATE ".TBL_PREFIX."issues SET readonly=1,readonly_date=".time().",locked_by=".$userId." WHERE issue_id=".$issueId."");
		break;
		case('unlock'):
			$DB->sql_query("UPDATE ".TBL_PREFIX."issues SET readonly=0,readonly_date=0,locked_by=0 WHERE issue_id=".$issueId."");
		break;
		case('check'):
			return false;
		break;
		default:
			return true;	
		break;
	}
	return false;
}
/**
 * Gets where condition for issues when filtering is on
 * @param string Table alias
 * @param bool Determines view mode screen
 * @return array SQL where condition
 */
function app_issues_filter_conditions( $tableAlias='i.',$inView=true ){
	global $vars;
	
	$filtered = false;
	$preferences = app_get_users_preferences($_SESSION['userId']);
	$where = '';
	$fields = array(
		$tableAlias.'status_id'						=> 'f_status',
		$tableAlias.'category_id'					=> 'f_category',
		$tableAlias.'priority'						=> 'f_priority',
		$tableAlias.'found_phase_id'			=> 'f_phase',
		$tableAlias.'future_fix'					=> 'f_fix',
		$tableAlias.'user_id'							=> 'f_submitter',
		$tableAlias.'reported_by'					=> 'f_reported',
		$tableAlias.'functional_area_id'	=> 'f_functional_area',
		$tableAlias.'waived_by'						=> 'f_waived_by',
		$tableAlias.'technology_id'				=> 'f_technology',
		$tableAlias.'band_id'							=> 'f_band',
		$tableAlias.'carrier_id'					=> 'f_carrier',
		$tableAlias.'technical_impact'		=> 'f_tech_impact',
		$tableAlias.'technical_probability'	=> 'f_tech_prob',
	);
	// Only return the filters keys
	if( !$inView ){
		return array_values($fields);
	}	
	foreach ($fields as $dbField => $post) {
		if ( !$vars[$post] ){
			if( $preferences[$post] && trim($vars[$post])==='' ){
				$vars[$post][] = $preferences[$post];
			}else{ 
				continue;
			}
		}
		//
		$value = $vars[$post];
		// If the variable is present in preferences add it to the filter
		if( $preferences[ $post ] && $value ){
			$vars[$post][] = $preferences[ $post ];
		}
		//		
		if( is_array($value) ){
			array_walk($value,'app_add_quotes');
			$where .= $dbField. ' IN ('.implode(',',$value).') AND ';
		}else{
			$where .= $dbField. '='. $value .' AND ' ;
		}
		$filtered = true;
	}	
	if( empty( $vars['f_status'] ) ){
		$where .= $tableAlias.'status_id<4 AND ' ;
	}
	$where = preg_replace( '/ AND $/','',$where );
	return array($where,$filtered);
}
/**
 * Gets where condition for audit when filtering is on
 * @param string Table alias
 * @return array SQL where condition
 */
function app_generic_filter_conditions( $fields ){
	global $vars;
	$where = '';
	foreach ($fields as $dbField => $post) {
		if ( !$vars[$post] ){
			if( $preferences[$post] && trim($vars[$post])==='' ){
				$vars[$post][] = $preferences[$post];
			}else{ 
				continue;
			}
		}
		//
		$value = $vars[$post];		
		//		
		if( is_array($value) ){
			array_walk($value,'app_add_quotes');
			$where .= $dbField. ' IN ('.implode(',',$value).') AND ';
		}else{
			$where .= $dbField. '='. $value .' AND ' ;
		}
	}
	$where = preg_replace( '/ AND $/','',$where );
	return $where;
}
/**
 * Retrieves the user information given an user id
 * @param int User ID
 * @return array User information from database
 */
function app_get_user($userId){
	global $DB;
	
	$user = array();
	
	//
	$sql = $DB->sql_query("
		SELECT username,firstname,lastname
		FROM ".TBL_PREFIX."users
		WHERE user_id=".(int)$userId."
	");		
	if( $DB->sql_get_num_rows($sql) ){
		$user = $DB->sql_fetch($sql);
	}
	$DB->sql_free_result();
	return $user;
}
/**
 * Get users projects
 * @param int User Id
 * @param bool True if adding "All Projects" options is enabled
 * @param string Text prefix for projects names
 * @return array Project information with value and description
 */
function app_get_user_projects( $userId,$addAll=false,$prefix='' ){
	global $DB;
	if( (int)$userId>1 ){
		$where = "WHERE u.user_id=".$userId." AND is_enabled=1";
		$join = 'JOIN projects_users AS u USING (project_id)';
	}
	// List of projects for filtering
	$sql = $DB->sql_query("
		(SELECT -1 AS project_id,'All Projects' as project_name)
		UNION
		(SELECT DISTINCT(p.project_id) AS project_id,p.name as project_name
		FROM ".TBL_PREFIX."projects AS p
		".$join."
		".$where.")
		ORDER BY project_name
	");
	if( $DB->sql_get_num_rows($sql) ){
		while( $row=$DB->sql_fetch($sql) ){
			$projects[$row['project_id']] = str_replace('&#092;','',($prefix.$row['project_name'])); 
		}
		if( !$addAll )
			unset($projects[-1]);
	}else{
		$projects[0] = $TelusApp->lang['issues_no_project_assigned'];
	}	
	$DB->sql_free_result();
	return $projects;
}
/**
 * Get oems
 * @return array OEM information with value and description
 */
function app_get_oems(){
	global $DB,$TelusApp;
	
	// List of oems
	$sql = $DB->sql_query("
		SELECT oem_id,`name`
		FROM ".TBL_PREFIX."oems
		ORDER BY `name`
	");		
	if( $DB->sql_get_num_rows($sql) ){
		while( $row=$DB->sql_fetch($sql) ){
			$oems[$row['oem_id']] = str_replace('&#092;','',$row['name']); 
		}
	}else{
		$oems[0] = $TelusApp->lang['issues_no_oem_assigned'];
	}	
	$DB->sql_free_result();	
	return $oems;
}
/**
 * Get status
 * @return array Status information with value and description
 */
function app_get_status(){
	global $DB,$TelusApp;
	
	// List of status
	$sql = $DB->sql_query("
		SELECT status_id,`name`,status_order,excel_format_scheme
		FROM ".TBL_PREFIX."telus_status
		ORDER BY `name`
	");		
	if( $DB->sql_get_num_rows($sql) ){
		while( $row=$DB->sql_fetch($sql) ){
			$status[$row['status_id']] = $row; 
		}
	}else{
		$status[0] = $TelusApp->lang['issues_no_status_assigned'];
	}	
	$DB->sql_free_result();	
	return $status;
}
/**
 * Get all templates for exporting files
 * @param int User Id
 * @param string Text prefix for projects names
 * @return array Profile values
 */
function app_get_user_export_templates($userId,$prefix=''){
	global $DB;
	
	$profiles = array(
		0 => '{index_export_profile_all}'
	);
	// System profiles
	$sql = $DB->sql_query("
		SELECT profile_id,profile_name,issues_fields,fields_properties
		FROM ".TBL_PREFIX."system_profiles
		WHERE enabled=1
	");
	while ( $row = $DB->sql_fetch( $sql ) ){
		$profiles['s_'.$row['profile_id']] = $prefix.$row['profile_name'];
	}
	// Users profiles	
	$sql = $DB->sql_query("
		SELECT profile_id,profile_name,issues_fields,fields_properties
		FROM ".TBL_PREFIX."users_profiles
		WHERE user_id=".(int)$userId."
	");
	while ( $row = $DB->sql_fetch( $sql ) ){
		$profiles['u_'.$row['profile_id']] = $prefix.$row['profile_name'];
	}
	$DB->sql_free_result();	
	return $profiles;
}
/**
 * Gets how many rows per page the user wants to see
 * @param int User Id
 * @return int Rows per page
 */
function app_get_user_pagination($userId){
	global $DB;
	
	$userId = empty($userId)?0:$userId;
	
	$sql = $DB->sql_query("
		SELECT pref_rows_per_page
		FROM ".TBL_PREFIX."users
		WHERE user_id=".$userId."
	");
	$row = $DB->sql_fetch( $sql );
	
	return ((int)$row['pref_rows_per_page']?(int)$row['pref_rows_per_page']:0);
}
/**
 * 
 * @param int User ID
 * @return array user preferences
 */
function app_get_users_preferences($userId){
	global $DB;
	
	$sql = $DB->sql_query("
		SELECT pref_startup
		FROM ".TBL_PREFIX."users
		WHERE user_id=".(int)$userId."
	");	
	$row = $DB->sql_fetch( $sql );
	$preferences = json_decode($row['pref_startup'],true);
	$preferences['language'] = empty($preferences['language'])?'en':$preferences['language'];
	return $preferences;
}
/**
 * Gets users' filters
 * @param int Filter ID
 * @return array users' filters
 */
function app_get_filters($filterId=0){
	global $DB;

	$sql = $DB->sql_query("
		SELECT filter_id,filter_name,user_id,query_string,date_created,filter_description
		FROM ".TBL_PREFIX."users_filters
		".( ($filterId>0)?'WHERE user_id='.(int)$filterId:'' )."
	");
	if( $filterId>0 ){
		while ( $row = $DB->sql_fetch( $sql ) ){
			$filters[$row['filter_id']] = $row;
		}
	}else{
		$filters = $DB->sql_fetch( $sql );
	}
	$DB->sql_free_result();
	return $filters;
}
/**
 * 
 * @param array Fields to parse
 * @return string QueryString with fields
 */
function app_get_vars($fields){
	global $vars;
	
	foreach( $fields as $field ){
		if( is_array($vars[$field]) ){
			foreach( $vars[$field] as $key=>$val ){
				$queryString .= '&'.$field.'[]='.$val;
			}
		}else{
			$queryString .= (!empty($vars[$field]))?'&'.$field.'='.$vars[$field]:'';
		}
	}
	return $queryString;
}
/**
 * Executes final function for every request
 * @return bool True when finished
 */
function app_unload(){
	global $vars;
	
	if( $vars['module']!='issues' ){
		app_issues_locking('unlockall',99999999999999999,$_SESSION['userId'],$TelusApp);
	}
	
	return true;
}
/**
 * Gets all modules that runs on "job" mode
 * @return unknown_type
 */
function app_get_job_modules(){
	return array(
		'notifications'
	);
}
/**
 * Returns HTML text code
 * @param string Header title
 * @param string Content
 * @param string CSS class for external div
 * @return string HTML code
 */
function app_reports_get_text($title,$content,$h2Class='',$divClass='subcontent'){	
	return '
		<h2 class="'.$h2Class.'">'.$title.'</h2>
		<div class="'.$divClass.'">				
		 '.$content.'
		</div>
	';
}	
/**
 * Returns HTML graphic image code
 * @param int Report ID
 * @param string Query String to be passed to the graphic generator
 * @param string Type of graphic [report]
 * @param string CSS class for external div
 * @param string CSS class for chart div
 * @return string HTML code
 */
function app_reports_get_graphic($reportId,$queryString='',$type='report',$divClass='subcontent-chart',$chartClass='chart'){
	return '		
		<div class="'.$divClass.'" id="progress-bar">
			<div class="'.$chartClass.' report-content-loading" id="images-holder" style="height:450px;"></div>
		</div>
	';
}
/**
 * Retrieves all projects related to an user for using it in a query, or as an array
 * @param string Constant for getting projects information (see includes/constants.php)
 * @return mixed Related projects
 */
function app_reports_get_projects($type){
	global $vars;

	//Get projects
	$projects = app_get_user_projects( $_SESSION['userId'] );
	if( $type=='_sql' ){
		
		//Get projects
		$projects = app_get_user_projects( $_SESSION['userId'] );		
		if( $vars['projects'] ){#expecting selection from project list
			$projectsString = $vars['projects'];
			if( is_array($projectsString ) ) $projectsString = implode(',',array_values($projectsString));
		}else{
			$projectsString = implode(',',array_keys($projects));
		}
		//Get Oems
		$oems = app_get_oems();
		if( $vars['oems'] ){#expecting selection from project list
			$oemsString = $vars['oems'];
			if( is_array($oemsString) ) $oemsString = implode(',',array_values($oemsString));
		}else{
			$oemsString = implode(',',array_keys($oems));
		}
	}else{
		$projectsString = 0;
	}	
	return array($projectsString,$oemsString);
}
/**
 * Retrieves time options for reports sucha as year, date from, date to, etc
 * @return array Time variables
 */
function app_reports_get_time_options(){
	global $vars;
	
	$yearFrom = 2009;
	$yearTo = date('Y');
	
	list($from,$to) = date_create_range('01-01-'.$yearFrom,'31-12-'.$yearTo);
	
	return array(
		'year' => $yearFrom.' - '.$yearTo,
		'from' => $from,
		'to' => $to,
	);
}
/**
 * Gets all the colors for grapchis depending on the chart library
 * @param string Chart library
 * @return mixed Color array
 */
function app_reports_get_colors( $library ){
	if( $library=='_cd' )
		return array(0xffcc33,0xcccccc,0xcc9999,0x339966,0x999900,0xcc3300,0xff3333, 0x33ff33,0xf040f0,0xff66ff,0x99ffff);
}
/**
 * Gets the profiles information for an user
 * @param int User ID
 * @param int Profile ID
 * @return array Profile information
 */
function app_get_profile_fields($userId,$profileId){
	global $DB;
	$type = (substr( $profileId,0,1 )=='s')?'system':'user';
	$profileId = substr( $profileId,2,strlen($profileId) );	
	if ( $type=='system' ){
		$sql = $DB->sql_query("
			SELECT profile_id,profile_name,issues_fields,fields_properties
			FROM ".TBL_PREFIX."system_profiles
			WHERE profile_id=".(int)$profileId."
		");	
	}else{
		$sql = $DB->sql_query("
			SELECT profile_id,profile_name,issues_fields,fields_properties
			FROM ".TBL_PREFIX."users_profiles
			WHERE user_id=".(int)$userId."
				".( ($profileId)?' AND profile_id='.(int)$profileId:'' )."
		");
	}
	$row = $DB->sql_fetch( $sql );
	$DB->sql_free_result();
	return $row;
}
/**
* Create a select option menu for profiles
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Html code for options menu
* @param array Data with key and value for the options
* @param array Default value for option list
*/
function app_profiles_html_select_options( $data,$default ){
	
	$html = '';
	$x = 0;
	// If seprarated by ; convert to array
	$default = explode( ";",$default );
	// 
	foreach( $data as $k=>$v ){		
		if( $lastCategory != substr($k,0,1) ){
			$html .= ( $x>1 )?'</optgroup>':'';
			$html .= "<optgroup label=\"".( (substr($k,0,1)=='s'||$x<1)?'System Profiles':'User Profiles' )."\">\n";
			$lastCategory = ($x<1)?'s':substr($k,0,1);
		}
		$selected = (in_array( $v,$default )||in_array( $k,$default ))?'selected':'';
		$html .= "<option value=\"".$k."\" ".$selected.">".$v."</option>\n";
		$x++;
	}
	$html .= '</optgroup>';
	return $html;
}
/**
 * Calculates and truncate text depending on the column width
 * @param string Header text
 * @param int Column width
 * @return string New header
 */
function app_truncate_header($header,$width){	
	$chars = (($width*12)/75); #10 chars is 75px (reference)
	$words = str_word_count($header,1,'#');
		
	foreach( $words as $word ){
		$ret .= substr($word,0,ceil($chars)).' ';
	}
	return $ret;
}
/**
* Adds quotes to values in array if necessary
*
* @param array Values
* @return mixed New value
*/
function app_add_quotes(&$val,$key){
   if (is_array($val)) array_walk($val,'app_add_quotes',$new);
   else {
      $val = (!is_numeric($val)?'\'':'').''. $val .''.(!is_numeric($val)?'\'':'');
   }
}
/**
* Gets browser type
* @return string Browser type
*/
function app_get_browser(){	
	$b = false;
	$browser = new Browser();
	if( $browser->getBrowser() == Browser::BROWSER_POCKET_IE || $browser->getBrowser() == Browser::BROWSER_IPHONE 
		|| $browser->getBrowser() == Browser::BROWSER_IPOD || $browser->getBrowser() == Browser::BROWSER_ANDROID
		|| $browser->getBrowser() == Browser::BROWSER_BLACKBERRY ) {
		$b = _MOBILE;
	}
	return $b;
}
/**
* Executes automated jobs (e.g. temp files removing)
*
* @return void
*/
function app_execute_jobs(){
	// Dirs to scan
	$dirs = array('upload/tmp/','export/excel/','export/pdf/');
	foreach( $dirs as $dir ){
		// Files to exclude
		$files = array_diff( scandir( $dir ), array( '.','..','index.html','.htaccess','.svn' ) ); 
		// Check each file time
		foreach($files as $file){			
			if( date_diff1( filemtime($dir.$file),time(),'minutes' )>=config_load('files_delete_temp') ){
				@unlink($dir.$file);
			}			
		}
	}
}
/**
*
* @return
* @param
*/
function app_get_languages(){
	// Dirs to scan
	$dirs = array('lang/');		
	foreach( $dirs as $dir ){
		// Files to exclude
		$files = array_diff( scandir( $dir ), array( '.','..','index.html','.htaccess','.svn' ) );		
		// Check each file time
		foreach($files as $language){
			@include_once('lang/'.$language.'/info.php');
			$languages[$languageInfo['code']] = $languageInfo['name'];
		}
	}
	unset($languageInfo);
	return $languages;
}
/**
*
* @return
* @param
*/
function app_update_password( $userId ){
	global $DB;
	$sql = $DB->sql_query("
		SELECT u.last_password_change
		FROM ".TBL_PREFIX."users AS u
		WHERE user_id = ".(int)$userId."
	");
	$row = $DB->sql_fetch($sql);
	return ( date_diff1($row['last_password_change'],time()) > config_load('password_days_change') )?true:false;
}
/**
*
* @return
* @param
*/
function app_users_filters( $userId ){
	global $DB;
	$sql = $DB->sql_query("
		SELECT f.filter_id,f.filter_name,f.user_id,f.query_string,f.date_created,filter_description
		FROM ".TBL_PREFIX."users_filters AS f
		WHERE f.user_id=".(int)$userId."
		ORDER BY filter_name
	");		
	while( $row=$DB->sql_fetch($sql) ){			
		$filters[$row['filter_id']] = $row;
	}
	$DB->sql_free_result();
	return $filters;
}
/**
* Get preferences icon sets for headers filtering
*
* @return
* @param
*/
function app_users_headers_preferences( $userId ){
	$preferences = app_get_users_preferences($userId);	
	$headerType = explode('-',$preferences['header_icon_set']);	
	$iconParent = empty($headerType[0])?'div':$headerType[0];
	$iconSet = empty($headerType[1])?'icon':$headerType[1];
	return array($iconParent,$iconSet);
}
/**
* Get if user has permission for exporting and create respective links
*
* @return
* @param
*/
function app_users_export_permission( $userId,$exportUrl,$tipUrl ){
	global $DB;
	
	$sql = $DB->sql_query("
		SELECT group_id
		FROM ".TBL_PREFIX."users
		WHERE user_id=".(int)$userId."		
	");	
	$row = $DB->sql_fetch( $sql );
	//
	$buttons = '';
	if ( app_check_permission($row['group_id'],_MODULE_EXPORT,false,true) ){		
		$buttons .= '		
			<li class=""><a href="templates/original/process_excel_file.html" id="excel-button" rel="boxed" class="export-excel" excelurl="'.$exportUrl.'"><img src="templates/original/images/icon-excel.png" title="{index_export_excel}" alt="{index_export_excel}" border="0" class="pointer" width="16px" height="16px" onload="fixPNG(this);" /><b>Export to Excel</b></a></li>
		';
	}else{
	
	}
	//
	if ( app_check_permission($row['group_id'],_MODULE_TIP,false,true) ){		
		$buttons .= '		
			<li class="no-border"><a href="index.php?module=tip&action=export'.$tipUrl.'" id="tip-button"><img src="templates/original/images/tip-document.png" title="{index_export_tip}" alt="{index_export_tip}" border="0" class="pointer" width="16px" height="16px" onload="fixPNG(this);" /><b>Export to TIP Document</b></a></li>
		';
	}else{
	
	}
	return $buttons;
}
?>