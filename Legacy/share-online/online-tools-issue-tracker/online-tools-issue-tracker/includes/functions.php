<?php
/**
* @version	$Id: functions.php 255 2020-09-24 22:27:44Z x119808 $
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
	global $DB,$DB_SECURE,$TelusApp,$vars;	
	$html = "";

	$pageInfo = http_extract_current_page(__FILE__);
	if( app_get_browser() === _MOBILE || (strstr($pageInfo['script_path'], '/mobile/')) ){
		$html .= '<li class="menu-item-logout"><a href="'.http_site_url().'/index.php?action=logout" class="menu-item-logout">'.$TelusApp->lang['system_menu_logout'].'</a></li>';
	}else{	
		
		$query = "
			SELECT name,class,description,access,menu_alias,query_string,css_class
			FROM ".TBL_PREFIX."modules
			WHERE access & ".( ( (int)$_SESSION['groupId']===1 )?'access':'(SELECT modules FROM groups WHERE group_id=?)' )."
				AND show_on_menu=1 
			ORDER BY show_order";
		
		$queryParams = [];
		$queryParamsType = "";
		if((int)$_SESSION['groupId'] != 1) {
			$queryParams[] = (int)$_SESSION['groupId'];
			$queryParamsType = "i";
		}

		$sql = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $sql->findAll();

		// Get the menu for the user group
		foreach ($rows as $row){		
			$class = ($row['name']==$vars['module'])?' chosen':'';
			if (!empty($extraQueryString[$row['name']])) {
				$extraUrl = $extraQueryString[$row['name']];	
			}				
			$html .= '<li class="'.$row['css_class'].''.$class.'"><a href="'.http_site_url().'/index.php?module='.$row['name'].'&'.$row['query_string'].$extraUrl.'" class="'.$row['css_class'].''.$class.'">'.$TelusApp->lang[$row['menu_alias']].'</a></li>';		
		}	
		// Fixed menu items
		$html .= '<li class="menu-item-logout"><a href="'.http_site_url().'/index.php?action=logout" class="menu-item-logout">'.$TelusApp->lang['system_menu_logout'].'</a></li>';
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
function app_get_default_fields($groupID, $view = 'issues') {
	global $DB_SECURE;
	
	$groupID = empty($groupID) ? 0 : (int)$groupID;
	$fields = array();
	$tableSize = 0;
	
	$sql_query = "
		SELECT field_name, field_type, column_size, column_align, 
			excel_column_size, real_field_name
		FROM " . TBL_PREFIX . "issues_index_fields as f
				JOIN issues_index_groups_fields USING(field_id)
		WHERE group_id = ?
		ORDER BY " . ($view == 'issues' ? 'f.field_order' : 'f.excel_field_order');
	
	$sqlParams = [$groupID];
	$sqlParamsType = "i";
	
	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	
	if ($result->getAffectedRows() > 0) {
		$rows = $result->findAll();
		foreach ($rows as $row) {
			$type = empty($row['field_type']) ? false : $row['field_type'];
			$excelColumnSize = round(($row['column_size'] * 10) / 75); #10 chars is 75px (reference)
			
			//show,type[html,label..],html column size,column align,excel column size
			$fields[$row['field_name']] = array(
				true,
				$type,
				$row['column_size'],
				$row['column_align'],
				$excelColumnSize,
				$row['real_field_name']
			);
			
			$tableSize += $row['column_size'];
		}
	} else {
		// Check if we have admin group fields
		$sql_query = "
			SELECT field_name
			FROM " . TBL_PREFIX . "issues_index_fields as f
				JOIN issues_index_groups_fields USING(field_id)            
			LIMIT 1";
		
		$result = $DB_SECURE->query($sql_query);
		
		if ($result->getAffectedRows() == 0) {
			// Insert default fields for admin (this prevent the PHP recursive error)
			$sql_query = "
				INSERT INTO " . TBL_PREFIX . "issues_index_groups_fields 
					(field_id, group_id, field_order)
				SELECT field_id, 1, 0 
				FROM " . TBL_PREFIX . "issues_index_fields 
				WHERE is_default = 1";
			
			$DB_SECURE->query($sql_query);
		}
		
		$fields = app_get_default_fields(1);
	}
	
	return array($fields, $tableSize);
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

function app_get_quick_search_secure($term, $fields) {
	global $vars;

	$query = '';
	$queryParams = [];
	$queryParamsType = '';
	$queries = explode(' ', $term);

	if (!empty($term) && sizeof($fields)) {
		foreach ($fields as $field) {
			foreach ($queries as $term) {
				$query .= $field . "= ? OR ";
				$queryParams[] = $term;
				$queryParamsType .= "s";
			}
		}
		
		$query = preg_replace('/ OR $/', '', $query);
		$query = '(' . $query . ')';
		
		$vars['page'] = 0;
	} else {
		return [
			'query' => '',
			'queryParams' => [],
			'queryParamsType' => ''
		];
	}

	return [
		'query' => $query,
		'queryParams' => $queryParams,
		'queryParamsType' => $queryParamsType
	];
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
	$term = str_replace(',','',$term);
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

function app_get_quick_search_full_text_secure($term, $fields, $int = false) {
	global $vars;

	$query = '';
	$queryParams = [];
	$queryParamsType = '';
	$term = str_replace(',', '', $term);
	$queries = explode(' ', $term);

	if (!empty($term) && sizeof($fields)) {
		$matches = implode(',', $fields);
		$terms = '';
		$numbers = '';

		foreach ($queries as $term) {
			if (is_numeric($term)) {
				$numbers .= $term . ' ';
			} else {
				$terms .= $term . ',';
			}
		}

		if (!empty($terms) && !$int) {
			$query = 'MATCH(' . $matches . ') AGAINST(? IN BOOLEAN MODE)';
			$queryParams[] = rtrim($terms, ',');
			$queryParamsType .= 's';
		}

		// Do we have any number? assume we are searching for "Issue Number"
		if (!empty($numbers) && !$int) {
			$extra = app_get_quick_search_secure(trim($numbers), array('number'));
			if (!empty($terms)) {
				$query .= ' OR ' . $extra['query'];
			} else {
				$query = $extra['query'];
			}
			$queryParams = array_merge($queryParams, $extra['queryParams']);
			$queryParamsType .= $extra['queryParamsType'];
		} else {
			$extra = app_get_quick_search_secure(trim($numbers), array('number'));
			if (!empty($terms)) {
				$query .= $extra['query'];
			} else {
				$query = $extra['query'];
			}
			$queryParams = array_merge($queryParams, $extra['queryParams']);
			$queryParamsType .= $extra['queryParamsType'];
		}

		$vars['page'] = ($vars['extended']) ? $vars['page'] : 0;
	} else {
		return ['query' => '', 'queryParams' => [], 'queryParamsType' => ''];
	}

	return [
		'query' => $query,
		'queryParams' => $queryParams,
		'queryParamsType' => $queryParamsType
	];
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
function app_check_project_permission($projectId, $userId, $showError = true) {
	global $DB_SECURE;

	$projectId = empty($projectId) ? 0 : (int)$projectId;
	$userId = empty($userId) ? 0 : (int)$userId;
	
	// Admin user or admin group?
	if ((int)$userId === 1) return true;
	if ((int)$projectId === -1) return true;
	
	$sql_query = "
		SELECT user_id, project_id
		FROM " . TBL_PREFIX . "projects_users
		WHERE user_id = ? 
		AND project_id = ?";
	
	$sqlParams = [
		(int)$userId,
		(int)$projectId
	];
	$sqlParamsType = "ii";
	
	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	
	if ($result->getAffectedRows() == 0 && $showError) {
		trigger_error('You don\'t have enough access privileges to see this page.<br />If you think there is an error regarding your user access please contact your System Administrator.', E_USER_ERROR);
	} elseif ($result->getAffectedRows() == 0) {
		return false;
	} else {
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
function app_get_default_project($userId) {
	global $DB_SECURE;
	
	$userId = empty($userId) ? 0 : (int)$userId;
	
	// If admin, take any project randomly
	if ((int)$userId === 1) {
		$sql_query = "
			SELECT project_id
			FROM " . TBL_PREFIX . "projects
			WHERE is_enabled = 1
			ORDER BY RAND()
			LIMIT 1";
		
		$result = $DB_SECURE->query($sql_query);
		$row = $result->findOne();
		return $row['project_id'] ?? 0;
	}
	
	// Search project
	$sql_query = "
		SELECT project_id
		FROM " . TBL_PREFIX . "projects_users
		WHERE user_id = ?
		LIMIT 1";
	
	$sqlParams = [$userId];
	$sqlParamsType = "i";
	
	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	
	return $row['project_id'] ?? 0;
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
	$required = ($properties['required']==1)?'required="1"':'';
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
				<td width="'.$cellLabelWidth.'%" class="issues-row-field"><label for="'.$name.'" name="label_'.$name.'" id="label_'.$name.'" '.$required.' class="spacer">'.$label.'</label></td>	
				<td width="'.$cellInputWidth.'%" class="issues-row-input" id="issues-row-input">
					<input type="text" name="'.$name.'" id="'.$name.'" class="std-textbox" value="%issues.'.$name.'%" '.$maxLength.' '.$required.' message="'.$errorMessage.'" '.$minLength.' />';
				//display internal only checkbox if this is 'status_id' row
				if ($name=='brief') {
					$html .= '<span style="padding-left: 20px;"><input type="checkbox" name="status_internal[]" value="1" %issues.checkbox.status_internal% /> Internal Use Only</span>';
				}
					
			$html .='</td>
			</tr>	
			';
		break;
		case('select'):
			$html ='
			<tr class="'.$class.'">	
				<td width="'.$cellLabelWidth.'%" class="issues-row-field"><label for="'.$name.'" name="label_'.$name.'" id="label_'.$name.'" '.$required.' class="spacer">'.$label.'</label></td>
				<td width="'.$cellInputWidth.'%" class="issues-row-input" id="issues-row-input">
					<select name="'.$name.'" class="std-select" id="'.$name.'" '.$required.' message="'.$errorMessage.'">%issues.box.'.$name.'%</select>
				</td>
			</tr>
			';
		break;
		case('checkbox'):
			$html ='
			<tr class="'.$class.'">	
				<td width="'.$cellLabelWidth.'%" class="issues-row-field"><label for="'.$name.'" name="label_'.$name.'" id="label_'.$name.'" '.$required.' class="spacer">'.$label.'</label></td>
				<td width="'.$cellInputWidth.'%" class="issues-row-input" id="issues-row-input">
					%issues.checkbox.'.$name.'%
				</td>
			</tr>
			';
		break;
		case('textarea'):
			$html ='
			<tr class="'.$class.'">	
				<td width="'.$cellLabelWidth.'%" class="issues-row-field"><label for="'.$name.'" name="label_'.$name.'" id="label_'.$name.'" '.$required.' class="spacer">'.$label.'</label></td>
				<td width="'.$cellInputWidth.'%" class="issues-row-input" id="issues-row-input">
					'.$timestamp.'
					<div class="clear"></div>
					<textarea name="'.$name.'" class="std-textarea" id="'.$name.'" '.$required.'  message="'.$errorMessage.'" rows="10">%issues.'.$name.'%</textarea>
				</td>
			</tr>
			';
		break;
		case('date'):
			$html ='
			<tr class="'.$class.'">
				<td width="'.$cellLabelWidth.'%" class="issues-row-field"><label for="'.$name.'" name="label_'.$name.'" id="label_'.$name.'" '.$required.' class="spacer">'.$label.'</label></td>
				<td width="'.$cellInputWidth.'%" class="issues-row-input" id="issues-row-input">
					<input type="text" name="'.$name.'" id="'.$name.'" class="std-textbox" value="%issues.'.$name.'%" '.$maxLength.' '.$required.' message="'.$errorMessage.'" '.$minLength.' '.$mask.' /><img src="templates/original/images/cal.gif" onclick="return showCalendar(\''.$name.'\', \'%d/%m/%Y\');" style="padding-left:5px;" />
				</td>
			</tr>	
			';
		break;
		case('label'):
			$html ='
			<tr class="'.$class.'">
				<td width="'.$cellLabelWidth.'%" class="issues-row-field"><label for="'.$name.'" name="label_'.$name.'" id="label_'.$name.'" '.$required.' class="spacer">'.$label.'</label></td>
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
function app_check_permission($groupId, $module, $action, $bool = false) {
	global $DB_SECURE;
	
	$module = empty($module) ? 'hack' : $module;
	
	// Prepare the base query
	$sql_query = "
		SELECT COUNT(name) AS total
		FROM " . TBL_PREFIX . "modules
		WHERE access & ". (((int)$_SESSION['groupId'] === 1)? 'access' : "(SELECT modules FROM groups WHERE group_id = ?)") ." 
		AND name = ?";
	
	// Prepare parameters
	$sqlParams = [];
	$sqlParamsType = "";
	
	// Handle different group scenarios
	if ((int)$_SESSION['groupId'] !== 1) {
		$sqlParams[] = (int)$_SESSION['groupId'];
		$sqlParamsType .= "i";
	}
	
	// Add module parameter
	$sqlParams[] = (string)$module;
	$sqlParamsType .= "s";
	
	// Execute the query
	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	
	if ($row['total'] > 0) {
		return true;
	} else {
		if (!$bool) {
			log_save('error', "Tried to get into a restricted area", array($_SESSION));
			trigger_error('You don\'t have enough access privileges to see this page.<br />If you think there is an error regarding your user access please contact your System Administrator.', E_USER_ERROR);
			exit();
		} else {
			return false;
		}
	}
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
	global $DB_SECURE;
			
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
	}

	//
	$fields = array();
	$tableSize = 0;
	$userInfo['pref_issues_fields'] = empty($userInfo['pref_issues_fields'])?0:$userInfo['pref_issues_fields'];
	
	if( !empty($userInfo['pref_issues_fields']) || $profile>0 ){
		// Create placeholders for IN clause
		$fieldIds = explode(';', $userInfo['pref_issues_fields']);
		$placeholders = implode(',', array_fill(0, count($fieldIds), '?'));

		$sql_query = "
			SELECT field_id, field_name, field_type, column_size, 
				column_align, field_order, real_field_name
			FROM " . TBL_PREFIX . "issues_index_fields as f
			WHERE field_id IN ($placeholders)
			ORDER BY f.field_order";

		// Prepare parameters array with proper type casting
		$sqlParams = array_map('intval', $fieldIds);
		// Generate type string with "i" for each parameter
		$sqlParamsType = str_repeat("i", count($fieldIds));

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$fieldsArray = array();
		$fieldOrder = array();

		foreach ($rows as $row) {
			$row['field_order'] = empty($preferences['field_orders'][$row['field_id']]) 
				? $row['field_order'] 
				: $preferences['field_orders'][$row['field_id']];
			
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
	global $DB_SECURE,$DB_old,$vars;

	$newExportVars = array_merge($vars,$_SESSION);
	
	#we clean data before insert into db.
	foreach($newExportVars AS $_key => $_data) {
		#if data is string, we clean it
		if (is_string($_data)) {
			$text='';
			// 1. Swap hidden/fancy spaces for normal keyboard spaces
			$text = preg_replace('/\x{202F}|\x{200A}|\x{200B}|\x{A0}/u', ' ', $_data);

			// 2. Let iconv handle the rest (smart quotes, dashes, etc.) safely
			$text = iconv("UTF-8", "ISO-8859-1//TRANSLIT//IGNORE", $text);
			
			$newExportVars[$_key] = $text;
		}
	}
	
	//if password exist in vars, remove it
	if (isset($newExportVars['password'])) {
		unset($newExportVars['password']);
	}
	if (isset($newExportVars['secretword'])) {
		unset($newExportVars['secretword']);
	}	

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
	$build_insert_result = $DB_old->sql_build_array_secure("INSERT", TBL_PREFIX . "audit", $sql_ary);

	$DB_SECURE->query(
		$build_insert_result['query'],
		$build_insert_result['queryParams'],
		$build_insert_result['queryParamsType']
	);
	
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
	global $DB_SECURE,$Session;
	if ($issueId<1) return true;
	if (empty($action)) return true;
	
	$categoryLocked = false;
	
	// We just want to unlock all issues.. this prevent idling issues when exiting from edition mode
	if(  $action==='unlockall' ){
		if( $userId ){
			$sql_query = "
				UPDATE " . TBL_PREFIX . "issues 
				SET readonly = 0,
					readonly_date = 0,
					locked_by = 0 
				WHERE locked_by = ?";

			$sqlParams = [(int)$userId];
			$sqlParamsType = "i";

			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		}
		return true;		
	}
	
	// Check for issue's locked time and deleted status
	$sql_query = "
	SELECT i.deleted, i.readonly, i.readonly_date, i.locked_by, i.category_id,
		CONCAT(u.firstname, ' ', u.lastname) AS full_name
	FROM " . TBL_PREFIX . "issues AS i
	LEFT JOIN " . TBL_PREFIX . "users AS u ON (u.user_id = i.locked_by)
	WHERE i.issue_id = ?";

	$sqlParams = [(int)$issueId];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	$row = $result->findOne();

	// The Issue is deleted, just go back as locked
	if( $row['deleted'] ){
		$ojb->message = $ojb->lang['issues_error_issue_is_closed'];
		return true;
	}	
	// Validate time, if the issue has been idle for n minutes or more, we unlock it
	if( ($row['readonly_date']) && telus_date_diff( $row['readonly_date'],time(),'minutes' )>=config_load('issues_locking_time') ){
		$row['readonly'] = 0;
		$row['locked_by'] = 0;
		$action = 'lock';
	}	
	// If read only, return with message
	if( $row['readonly'] && ( $row['locked_by']!=$userId  ) ){
		$ojb->message = sprintf($ojb->lang['issues_error_issue_is_locked'],$row['full_name'],telus_date_diff( $row['readonly_date'],time(),'minutes' ) );
		return true;
	}
	
	// If the user does not have the issue category assigned, we make it read only.
	$sql_query = "
    SELECT categories
    FROM " . TBL_PREFIX . "groups
    WHERE group_id = ?";

	$sqlParams = [(int)$_SESSION['groupId']];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	$groupInfo = $result->findOne();

	$categories = explode(';',$groupInfo['categories']);	
	if ( !in_array($row['category_id'],$categories) ){	
		$ojb->message = $ojb->lang['issues_error_issue_is_locked_category'];
		return true;
	}
	//
	switch( $action ){
		case('lock'):
			$sql_query = "
				UPDATE " . TBL_PREFIX . "issues 
				SET readonly = 1,
					readonly_date = ?,
					locked_by = ?
				WHERE issue_id = ?";

			$sqlParams = [
				time(),
				(int)$userId,
				(int)$issueId
			];
			$sqlParamsType = "sii";

			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		break;
		case('unlock'):
			$sql_query = "
				UPDATE " . TBL_PREFIX . "issues 
				SET readonly = 0,
					readonly_date = 0,
					locked_by = 0 
				WHERE issue_id = ?";

			$sqlParams = [(int)$issueId];
			$sqlParamsType = "i";

			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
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
function app_issues_filter_conditions( $tableAlias='i.',$inView=true, $get_deleted=false ){
	global $vars;
	
	$filtered = false;
	$preferences = app_get_users_preferences($_SESSION['userId']);
	$where = '';
	$whereClause = [
		'query' => '',
		'queryParams' => [],
		'queryParamsType' => ''
	];

	$fields = array(
		$tableAlias.'status_internal'						=> 'f_status_internal',
		$tableAlias.'mb_brands'						=> 'f_brand',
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
		$tableAlias.'found_sw_version'	=> 'f_found_sw_version',
		$tableAlias.'found_hw_version'	=> 'f_found_hw_version',
		$tableAlias.'still_phase_id'		=> 'f_phase_still',
		$tableAlias.'still_sw_version'	=> 'f_still_sw_version',
	);
	// Only return the filters keys
	if( !$inView ){
		return array_values($fields);
	}	
	// Make some exceptions
	if( $vars['recent'] === 'true' ){	
		$howManyDays = config_load('recently_updated_days');
		$past = mktime(0, 0, 0, date('m'),date('d')-$howManyDays,date('Y'));
		if( date('w',$past)==0 ){#is saturday
			$past = mktime(0, 0, 0, date('m'),date('d')-($howManyDays+2),date('Y'));
		}elseif( date('w',$past)==6 ){#is sunday
			$past = mktime(0, 0, 0, date('m'),date('d')-($howManyDays+2),date('Y'));
		}	
		$where .= $tableAlias.'date_modified BETWEEN '.$past.' AND '.time().' AND ' ;
		$whereClause['query'] .= "{$tableAlias}date_modified BETWEEN ? AND ? AND";
		$whereClause['queryParams'][] = $past;
		$whereClause['queryParams'][] = time();
		$whereClause['queryParamsType'] .= "ss";

	}else{	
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
			//multi-brand special case.  use LIKE to cover all cases
			$where_array = [];
			if ($post == 'f_brand') {
				$where .= '(';
				foreach($value AS $_id) {
					$where .= $dbField." LIKE '".$_id."' OR ";
					$where .= $dbField." LIKE '".$_id.";%' OR ";
					$where .= $dbField." LIKE '%;".$_id.";%' OR ";
					$where .= $dbField." LIKE '%;".$_id."' OR ";

					$where_array[] = "{$dbField} LIKE ? OR {$dbField} LIKE ? OR {$dbField} LIKE ? OR {$dbField} LIKE ?";
					$whereClause['queryParams'] = array_merge($whereClause['queryParams'], [$_id, "{$_id};%", "%;{$_id};%", "%;{$_id}"]);
					$whereClause['queryParamsType'] .= "ssss";
				}
				$where = substr($where,0,-3);
				$where .= ') AND ';

				$whereClause['query'] .= "(". implode(" OR ", $where_array) .") AND ";
			} elseif( is_array($value) ){
				array_walk($value,'app_add_quotes');
				$where .= $dbField. ' IN ('.implode(',',$value).') AND ';

				// Create placeholders for IN clause
				$placeholders = implode(',', array_fill(0, count($value), '?'));
				$whereClause['query'] .= "{$dbField} IN ({$placeholders}) AND ";
				$whereClause['queryParams'] = array_merge($whereClause['queryParams'], $value);
				$whereClause['queryParamsType'] .= str_repeat("s", count($value));


			}else{
				$where .= $dbField. '=\''. $value .'\' AND ' ;

				$whereClause['query'] .= "{$dbField}=? AND ";
				$whereClause['queryParams'][] = $value;
				$whereClause['queryParamsType'] .= "s";
			}
			$filtered = true;
		}	
	}
	if( empty( $vars['f_status'] ) && $get_deleted == false ){
		$where .= $tableAlias.'status_id IN (1,2,3,5,6) AND ' ;

		$whereClause['query'] .= "{$tableAlias}status_id IN (?,?,?,?,?) AND ";
		$whereClause['queryParams'] = array_merge($whereClause['queryParams'], [1,2,3,5,6]);
		$whereClause['queryParamsType'] .= "iiiii";
	}

	$whereClause['query'] = preg_replace( '/ AND $/','',$whereClause['query']);
	$where = preg_replace( '/ AND $/','',$where );
	return array($where,$filtered,$whereClause);
}

/**
 * Gets where condition for audit when filtering is on
 * @param string Table alias
 * @return array SQL where condition
 */
function app_generic_filter_conditions( $fields ){
	global $vars;

	$whereClause = [
		'query' => '',
		'queryParams' => [],
		'queryParamsType' => ''
	];
	$preferences = [];

	foreach ($fields as $dbField => $post) {
		if ( !$vars[$post] ){
			if( $preferences[$post] && trim($vars[$post])==='' ){
				$vars[$post][] = $preferences[$post];
			}else{ 
				continue;
			}
		}

		$value = $vars[$post];			
		if( is_array($value) ){
			array_walk($value,'app_add_quotes');

			// Create placeholders for IN clause
			$placeholders = implode(',', array_fill(0, count($value), '?'));
			$whereClause['query'] .= "{$dbField} IN ({$placeholders}) AND ";
			$whereClause['queryParams'] = array_merge($whereClause['queryParams'], $value);
			$whereClause['queryParamsType'] .= str_repeat("s", count($value));
		}else{
			$whereClause['query'] .= "{$dbField}=? AND ";
			$whereClause['queryParams'][] = $value;
			$whereClause['queryParamsType'] .= "s";
		}
	}

	$whereClause['query'] = preg_replace( '/ AND $/','',$whereClause['query']);
	$where = preg_replace( '/ AND $/','',$where );
	return $whereClause;
}
/**
 * Retrieves the user information given an user id
 * @param int User ID
 * @return array User information from database
 */
function app_get_user($userId) {
	global $DB_SECURE;
	
	$sql_query = "
		SELECT firstname, lastname, email
		FROM " . TBL_PREFIX . "users
		WHERE user_id = ?";
	
	$sqlParams = [(int)$userId];
	$sqlParamsType = "i";
	
	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	
	$user = $result->findOne() ?: [];
	
	return $user;
}
/**
 * Get users projects
 * @param int User Id
 * @param bool True if adding "All Projects" options is enabled
 * @param string Text prefix for projects names
 * @return array Project information with value and description
 */
function app_get_user_projects($userId, $addAll = false, $prefix = '') {
	global $DB_SECURE, $TelusApp;
	
	$projects = [];
	$where = "";
	$join = "";
	$sqlParams = [];
	$sqlParamsType = "";

	if ((int)$userId > 1) {
		$where = "WHERE u.user_id = ? AND is_enabled = 1";
		$join = 'JOIN projects_users AS u USING (project_id)';
		$sqlParams[] = (int)$userId;
		$sqlParamsType .= "i";
	}

	$sql_query = "
		(SELECT -1 AS project_id, 'All Projects' as project_name)
		UNION
		(SELECT DISTINCT(p.project_id) AS project_id, p.name as project_name
		FROM " . TBL_PREFIX . "projects AS p
		$join
		$where)
		ORDER BY project_name";

	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	$rows = $result->findAll();

	if (!empty($rows)) {
		foreach ($rows as $row) {
			$projects[$row['project_id']] = str_replace('&#092;', '', $prefix . $row['project_name']);
		}
		if (!$addAll) {
			unset($projects[-1]);
		}
	} else {
		$projects[0] = $TelusApp->lang['issues_no_project_assigned'];
	}

	return $projects;
}


/**
 * Get oems
 * @return array OEM information with value and description
 */
function app_get_oems() {
	global $DB_SECURE, $TelusApp;
	
	$oems = [];
	
	$sql_query = "
		SELECT oem_id, `name`
		FROM " . TBL_PREFIX . "oems
		ORDER BY `name`";
	
	$result = $DB_SECURE->query($sql_query);
	$rows = $result->findAll();
	
	if (!empty($rows)) {
		foreach ($rows as $row) {
			$oems[$row['oem_id']] = str_replace('&#092;', '', $row['name']);
		}
	} else {
		$oems[0] = $TelusApp->lang['issues_no_oem_assigned'];
	}
	
	return $oems;
}
/**
 * Get status
 * @return array Status information with value and description
 */
function app_get_status() {
	global $DB_SECURE, $TelusApp;
	
	$status = [];
	
	$sql_query = "
		SELECT status_id, `name`, status_order, excel_format_scheme
		FROM " . TBL_PREFIX . "telus_status
		ORDER BY status_order, name";
	
	$result = $DB_SECURE->query($sql_query);
	$rows = $result->findAll();
	
	if (!empty($rows)) {
		foreach ($rows as $row) {
			$status[$row['status_id']] = $row;
		}
	} else {
		$status[0] = $TelusApp->lang['issues_no_status_assigned'];
	}
	
	return $status;
}
/**
 * Get all templates for exporting files
 * @param int User Id
 * @param int Group Id
 * @param string Text prefix for projects names
 * @return array Profile values
 */
function app_get_user_export_templates($userId, $groupId, $prefix = '') {
	global $DB_SECURE;
	
	$profiles = [
		0 => '{index_export_profile_all}'
	];
	
	// System profiles
	$sql_query = "
		SELECT profile_id, profile_name, issues_fields, fields_properties, exclude_groups
		FROM " . TBL_PREFIX . "system_profiles
		WHERE enabled = 1";
	
	$result = $DB_SECURE->query($sql_query);
	$system_rows = $result->findAll();
	
	foreach ($system_rows as $row) {
		$excluded = explode(';', $row['exclude_groups']);
		// Group does not have permission for this profile
		if (in_array($groupId, $excluded)) continue;
		$profiles['s_' . $row['profile_id']] = $prefix . $row['profile_name'];
	}
	
	// Users profiles    
	$sql_query = "
		SELECT profile_id, profile_name, issues_fields, fields_properties
		FROM " . TBL_PREFIX . "users_profiles
		WHERE user_id = ?";
	
	$sqlParams = [(int)$userId];
	$sqlParamsType = "i";
	
	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	$user_rows = $result->findAll();
	
	foreach ($user_rows as $row) {
		$profiles['u_' . $row['profile_id']] = $prefix . $row['profile_name'];
	}
	
	return $profiles;
}
/**
 * Gets how many rows per page the user wants to see
 * @param int User Id
 * @return int Rows per page
 */
function app_get_user_pagination($userId) {
	global $DB_SECURE;
	
	$userId = empty($userId) ? 0 : (int)$userId;
	
	$sql_query = "
		SELECT pref_rows_per_page
		FROM " . TBL_PREFIX . "users
		WHERE user_id = ?";
	
	$sqlParams = [$userId];
	$sqlParamsType = "i";
	
	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	
	return $row['pref_rows_per_page'] ?? 0;
}
/**
 * 
 * @param int User ID
 * @return array user preferences
 */
function app_get_users_preferences($userId) {
	global $DB_SECURE;
	
	$sql_query = "
		SELECT pref_startup, enabled
		FROM " . TBL_PREFIX . "users
		WHERE user_id = ?";
	
	$sqlParams = [(int)$userId];
	$sqlParamsType = "i";
	
	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	
	if (!$row) {
		return ['language' => 'en', 'notifications' => ''];
	}
	
	$preferences = json_decode($row['pref_startup'], true) ?: [];
	$preferences['language'] = $preferences['language'] ?? 'en';
	
	if ((int)$row['enabled'] < 1) {
		$preferences['notifications'] = '';
	}
	
	return $preferences;
}
/**
 * Gets users' filters
 * @param int Filter ID
 * @return array users' filters
 */
function app_get_filters($filterId = 0) {
	global $DB_SECURE;
	
	$filters = [];
	$sqlParams = [];
	$sqlParamsType = "";
	
	$sql_query = "
		SELECT filter_id, filter_name, user_id, query_string, 
			date_created, filter_description
		FROM " . TBL_PREFIX . "users_filters";
	
	if ($filterId > 0) {
		$sql_query .= " WHERE user_id = ?";
		$sqlParams[] = (int)$filterId;
		$sqlParamsType .= "i";
	}
	
	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	
	if ($filterId > 0) {
		$rows = $result->findAll();
		foreach ($rows as $row) {
			$filters[$row['filter_id']] = $row;
		}
	} else {
		$filters = $result->findOne() ?: [];
	}
	
	return $filters;
}
/**
 * 
 * @param array Fields to parse
 * @return string QueryString with fields
 */
function app_get_vars($fields){
	global $vars;
	$queryString = "";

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
function app_get_profile_fields($userId, $profileId) {
	global $DB_SECURE;
	
	$type = (substr($profileId, 0, 1) == 's') ? 'system' : 'user';
	$profileId = (int)substr($profileId, 2);
	
	$sql_query = "";
	$sqlParams = [];
	$sqlParamsType = "";
	
	if ($type == 'system') {
		$sql_query = "
			SELECT profile_id, profile_name, issues_fields, fields_properties
			FROM " . TBL_PREFIX . "system_profiles
			WHERE profile_id = ?";
		$sqlParams[] = $profileId;
		$sqlParamsType .= "i";
	} else {
		$sql_query = "
			SELECT profile_id, profile_name, issues_fields, fields_properties
			FROM " . TBL_PREFIX . "users_profiles
			WHERE user_id = ?";
		$sqlParams[] = (int)$userId;
		$sqlParamsType .= "i";
		
		if ($profileId) {
			$sql_query .= " AND profile_id = ?";
			$sqlParams[] = $profileId;
			$sqlParamsType .= "i";
		}
	}
	
	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	
	return $row ?: [];
}
/**
 * Valdiates a profile
 * @param int Group ID
 * @param int Profile ID
 * @return array Profile information
 */
function app_validate_user_export_template($userId,$groupId,$profileId){
	global $DB_SECURE;
    
	$type = (substr($profileId, 0, 1) == 's') ? 'system' : 'user';
	$id = (int)substr($profileId, 2);

	$excluded = array();
	
	if ( $type=='system' ){
		$sql_query = "
			SELECT profile_id, profile_name, issues_fields, fields_properties, exclude_groups
			FROM " . TBL_PREFIX . "system_profiles
			WHERE profile_id = ?";
		
		$sqlParams = [$id];
		$sqlParamsType = "i";
		
		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$row = $result->findOne();
	}
	
	// Group does not have permission for this profile
	$excluded = explode(';',$row['exclude_groups']);	
	if( in_array( $groupId,$excluded ) ) return 0;

	return $profileId;
}
/**
* Create a select option menu for profiles
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Html code for options menu
* @param array Data with key and value for the options
* @param array Default value for option list
*/
function app_profiles_html_select_options( $data,$default ){
	global $DB_SECURE;
    
	$html = '';
	$x = 0;
	$extra = [];
	
	// System profiles
	$sql_query = "
		SELECT profile_id, extra_url
		FROM " . TBL_PREFIX . "system_profiles
		WHERE enabled = 1";
	
	$result = $DB_SECURE->query($sql_query);
	$system_profiles = $result->findAll();
	
	foreach ($system_profiles as $row) {
		$extra['s_' . $row['profile_id']] = htmlspecialchars($row['extra_url'], ENT_QUOTES, 'UTF-8');
	}

	// If seprarated by ; convert to array
	$default = explode( ";",$default );

	$lastCategory = '';
	foreach( $data as $k=>$v ){		
		if( $lastCategory != substr($k,0,1) ){
			$html .= ( $x>1 )?'</optgroup>':'';
			$html .= "<optgroup label=\"".( (substr($k,0,1)=='s'||$x<1)?'System Profiles':'User Profiles' )."\">\n";
			$lastCategory = ($x<1)?'s':substr($k,0,1);
		}
		$selected = (in_array( $v,$default )||in_array( $k,$default ))?'selected':'';
		$html .= "<option value=\"".$k."\" ".$selected." rel=\"".$extra[$k]."\">".$v."</option>\n";
		$x++;
	}
	$html .= '</optgroup>';
	return $html;
}
/**
* Sets vars depending on profile extra url
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string 
* @param int Selected profile
*/
function app_profiles_set_vars( $profile ){
	global $DB_SECURE, $vars;

	// System profiles
	$sql_query = "
    SELECT profile_id, extra_url
    FROM " . TBL_PREFIX . "system_profiles
    WHERE enabled = 1";
	$result = $DB_SECURE->query($sql_query);
	$rows = $result->findAll();

	foreach($rows as $row){
		if( !empty($row['extra_url']) )
			$extra['s_'.$row['profile_id']] = $row['extra_url'];
	}
	$args = explode('&', $extra[$profile]);
	foreach ($args as $key => $argument){
		$a = explode('=', $argument );
		if( sizeof( $a )>1 )
			$vars[$a[0]] = $a[1];
	}
	return true;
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
	$ret = "";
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
			if( telus_date_diff( filemtime($dir.$file),time(),'minutes' )>=config_load('files_delete_temp') ){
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
			if ($language != 'disabled') {
				@include_once('lang/'.$language.'/info.php');
				$languages[$languageInfo['code']] = $languageInfo['name'];
			}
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
function app_users_filters( $userId ){
	global $DB_SECURE;
	$sql_query = "
		SELECT f.filter_id, f.filter_name, f.user_id, f.query_string, 
			f.date_created, filter_description
		FROM " . TBL_PREFIX . "users_filters AS f
		WHERE f.user_id = ?
		ORDER BY filter_name";

	$sqlParams = [(int)$userId];
	$sqlParamsType = "i";	
	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	$rows = $result->findAll();

	$filters = [];
	foreach ($rows as $row) {
		$filters[$row['filter_id']] = $row;
	}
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
	global $DB_SECURE;

	$sql_query = "
		SELECT group_id
		FROM " . TBL_PREFIX . "users
		WHERE user_id = ?";

	$sqlParams = [(int)$userId];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	$row = $result->findOne();

	$buttons = '';
	if (app_check_permission($row['group_id'],_MODULE_EXPORT,false,true)){		
		$buttons .= '		
			<li class=""><a href="templates/original/process_excel_file.html" id="excel-button" rel="boxed" class="export-excel" excelurl="'.$exportUrl.'"><img src="templates/original/images/icon-excel.png" title="{index_export_excel}" alt="{index_export_excel}" border="0" class="pointer" width="16px" height="16px" onload="fixPNG(this);" /><b>Export to Excel</b></a> [ <label for="export_deleted">Include deleted issues</label> <input style="vertical-align:middle;" type="checkbox" name="export_deleted" id="export_deleted" value="1" /> ]</li>			
		';
	}

	/*
	if (app_check_permission($row['group_id'],_MODULE_TIP,false,true)){		
		$buttons .= '		
			<li class="no-border"><a href="index.php?module=tip&action=export'.$tipUrl.'" id="tip-button"><img src="templates/original/images/tip-document.png" title="{index_export_tip}" alt="{index_export_tip}" border="0" class="pointer" width="16px" height="16px" onload="fixPNG(this);" /><b>Export to TIP Document</b></a></li>
		';
	}*/
	
	return $buttons;
}

/**
* Create a select option menu
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Html code for options menu
* @param array Data with key and value for the options
* @param array Default value for option list
*/
function app_html_select_options_homepage( $data,$default ){
	global $DB_SECURE, $DB_old;

	$preferences = app_get_users_preferences($_SESSION['userId']);
	$_my_projects = $preferences['myprojects'];

	// Create placeholders for IN clause
	$placeholders = implode(',', array_fill(0, count(array_keys($data)), '?'));

	$sql_query = "
    SELECT p.project_id, p.name as project_name, p.model as model_name, 
           p.model_number, v.name as vendor_name, d.device_name AS device_type_name
    FROM " . TBL_PREFIX . "projects AS p                
        LEFT JOIN oems AS v USING (oem_id)
        LEFT JOIN device_types AS d USING (device_type_id)
    WHERE project_id IN ($placeholders)
    ORDER BY vendor_name, project_name";

	// Prepare parameters array with proper type casting
	$sqlParams = array_map('intval', array_keys($data));
	// Generate type string with "i" for each parameter
	$sqlParamsType = str_repeat("i", count(array_keys($data)));

	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	$rows = $result->findAll();
	
	$x = 1;
	$html = "";
	foreach ($rows as $row){	
		$device_type_name = explode(' ',$row['device_type_name']);
		if (count($device_type_name) > 1) {
			$device_type_name = " :: ". $device_type_name[0];
		}else {
			$device_type_name = '';
		}
		#
		if( in_array( $row['project_id'],(array)$_my_projects ) ){
			$lastVendor = $row['vendor_name'];
			continue;
		}
		#
		if( $lastVendor != $row['vendor_name'] ){
			$html .= ( $x>1 )?'</optgroup>':'';
			$html .= "<optgroup label=\"".$row['vendor_name']."\">\n";
			$lastVendor = $row['vendor_name'];
		}	
		$selected = ( (int)$default == (int)$row['project_id'] )?'selected':'';
		$html .= "<option style=\"padding-left: 1em;\" value=\"".(int)$row['project_id']."\" ".$selected.">".$row['project_name'].$device_type_name ."</option>\n";
		
		$x++;
	}		
	$html .= '</optgroup>';
	return $html;
}
/**
* Create a select option menu of vendors only
*/
function app_html_select_options_homepage_vendors($data, $default) {
	global $DB_SECURE, $DB_old;

	$preferences = app_get_users_preferences($_SESSION['userId']);
	$_my_projects = $preferences['myprojects'];
	
	// Create placeholders for IN clause
	$placeholders = implode(',', array_fill(0, count(array_keys($data)), '?'));
	
	$sql_query = "
		SELECT p.project_id, v.name as vendor_name
		FROM " . TBL_PREFIX . "projects AS p                
			LEFT JOIN oems AS v USING (oem_id)
		WHERE project_id IN ($placeholders)
		ORDER BY vendor_name, p.name";
	
	// Prepare parameters array with proper type casting
	$sqlParams = array_map('intval', array_keys($data));
	$sqlParamsType = str_repeat("i", count(array_keys($data)));
	
	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	
	#all vendors option
	$_vendor_arr = array();
	while ($row = $result->findOne()) {    
		if (in_array($row['project_id'], (array)$_my_projects)) {
			$lastVendor = $row['vendor_name'];
			continue;
		}
		#do we have this vendor yet?
		if (!isset($_vendor_arr[$row['vendor_name']])) {
			$_vendor_arr[$row['vendor_name']]['first_project_id'] = $row['project_id'];
			$lastVendor = $row['vendor_name'];
		}
		
		#is this vendor selected?
		if ((int)$default == (int)$row['project_id']) {
			$_vendor_arr[$row['vendor_name']]['selected'] = 'selected';
		}        
	}    

	$html = "";
	foreach ($_vendor_arr AS $_vendor_name => $_data) {
		$html .= "<option value=\"" . $_data['first_project_id'] . "\" " . $_data['selected'] . ">" . $_vendor_name . "</option>\n";    
	}

	return $html;
}
/**
* Check if project is a multi-brand project
* @author		Iris Wu (Iris.Wu@telus.com)
* @return boolean value
* @param int project = project_id
*/
function app_mb_project($project) {
	global $DB_SECURE;
	
	$sql_query = "
		SELECT COUNT(project_id) as total
		FROM " . TBL_PREFIX . "projects 
		WHERE project_id = ?
			AND mb_brands IS NOT NULL AND LENGTH(replace(mb_brands,';','')) < LENGTH(mb_brands)";
	
	$sqlParams = [(int)$project];
	$sqlParamsType = "i";
	
	$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
	$_count = $result->findOne();

	$mb_project = ((int)$_count['total'] > 0) ? true : false;
	
	return $mb_project;
}	
/**
*
*/
function debug_screen( $_arr,$_stop=true ){	
	global $vars;	
	if( empty($_arr) && count( (array)$_arr )<1 ) $_arr = $vars;	
	#
	if( !$_stop ){
		echo( '<pre>'.print_r( $_arr,true ).'</pre>');	
		echo '<hr />';
	}else{
		trigger_error( '<pre>'.print_r( $_arr,true ).'</pre>' , E_USER_ERROR);
		exit();
	}
	return;
}
/**
 * return random generated CSRF token
 * @param int 
 * @return string
 */
function create_csrf_token(){
	#generate new random token
	$token = md5(time());
	if (session_status() === PHP_SESSION_NONE) {
		session_start();
	}
	#store token into session
	$_SESSION['csrf_token'] = $token;
	session_write_close();
	return $token;
}
/**
 * return validate CSRF token against session
 * @param int 
 * @return mixed info | false
 */
function validate_csrf_token($token){
	return isset($_SESSION['csrf_token']) && $_SESSION['csrf_token'] == $token;
}
/**
 * return filename without any system reserved characters
 * @param string
 * @return string
 */
function filter_filename($filename, $beautify=true) {
    // sanitize filename
    $filename = preg_replace(
        '~
        [<>:"/\\\|?*]|            # file system reserved https://en.wikipedia.org/wiki/Filename#Reserved_characters_and_words
        [\x00-\x1F]|             # control characters http://msdn.microsoft.com/en-us/library/windows/desktop/aa365247%28v=vs.85%29.aspx
        [\x7F\xA0\xAD]|          # non-printing characters DEL, NO-BREAK SPACE, SOFT HYPHEN
        [#\[\]@!$&\'()+,;=]|     # URI reserved https://www.rfc-editor.org/rfc/rfc3986#section-2.2
        [{}^\~`]                 # URL unsafe characters https://www.ietf.org/rfc/rfc1738.txt
        ~x',
        '-', $filename);
    // avoids ".", ".." or ".hiddenFiles"
    $filename = ltrim($filename, '.-');
    // optional beautification
    if ($beautify) $filename = beautify_filename($filename);
    // maximize filename length to 255 bytes http://serverfault.com/a/9548/44086
    $ext = pathinfo($filename, PATHINFO_EXTENSION);
    $filename = mb_strcut(pathinfo($filename, PATHINFO_FILENAME), 0, 255 - ($ext ? strlen($ext) + 1 : 0), mb_detect_encoding($filename)) . ($ext ? '.' . $ext : '');
    return $filename;
}
/**
 * return filename without unncessary string patterns
 * @param string
 * @return string
 */
function beautify_filename($filename) {
    // reduce consecutive characters
    $filename = preg_replace(array(
        // "file   name.zip" becomes "file-name.zip"
        '/ +/',
        // "file___name.zip" becomes "file-name.zip"
        '/_+/',
        // "file---name.zip" becomes "file-name.zip"
        '/-+/'
    ), '-', $filename);
    $filename = preg_replace(array(
        // "file--.--.-.--name.zip" becomes "file.name.zip"
        '/-*\.-*/',
        // "file...name..zip" becomes "file.name.zip"
        '/\.{2,}/'
    ), '.', $filename);
    // lowercase for windows/unix interoperability http://support.microsoft.com/kb/100625
    //$filename = mb_strtolower($filename, mb_detect_encoding($filename));
    // ".file-name.-" becomes "file-name"
    $filename = trim($filename, '.-');
    return $filename;
}
?>