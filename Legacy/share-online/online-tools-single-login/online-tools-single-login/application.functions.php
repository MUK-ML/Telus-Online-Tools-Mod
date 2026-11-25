<?php
/**
* @version $Id: application.functions.php 102 2014-03-11 22:15:50Z$
* @package Single Login
* @subpackage Local functions
* Application specific functions
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* HTML functions
*/
/**
* Sanitize users inputs to prevent storing special characters or unwanted HTML markups and SQL Injection
* @deprecated Use prepared statements with $DB_SECURE->query() instead of this function.
* The mysql_* functions are removed in PHP 7.0+. Use MySQLi prepared statements for SQL injection prevention.
**/
function sanitize($input,$db_clean=true) {
	$cleaned_input = addslashes(htmlspecialchars(strip_tags(trim($input))));
	if ($db_clean && function_exists('mysqli_real_escape_string')) {
		global $DB;
		$cleaned_input = mysqli_real_escape_string($DB, $cleaned_input);
	}
	return $cleaned_input;
}

/**
* Send baseline security headers for HTTP responses.
*
* @return void
*/
function app_send_security_headers() {
	if (headers_sent()) {
		return;
	}
	$GLOBALS['APP_CSP_NONCE'] = base64_encode(random_bytes(32));

	$headers = array(
		'X-Content-Type-Options: nosniff',
		'X-Frame-Options: SAMEORIGIN',
		'Referrer-Policy: strict-origin-when-cross-origin',
		'Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=(), usb=()'
	);

	$csp = implode('; ', array(
		"default-src 'self'",
		"base-uri 'self'",
		"form-action 'self'",
		"frame-ancestors 'self'",
		"object-src 'none'",
		"script-src 'self' 'nonce-" . $GLOBALS['APP_CSP_NONCE'] . "' https://www.google.com https://www.gstatic.com",
		"style-src 'self' 'unsafe-inline'",
		"img-src 'self' data: https:",
		"font-src 'self' data:",
		"connect-src 'self' https://www.google.com https://www.gstatic.com",
		"frame-src 'self' https://www.google.com https://www.gstatic.com"
	));
	$headers[] = 'Content-Security-Policy: ' . $csp;

	$_forwarded_proto = strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
	$_is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_forwarded_proto === 'https';
	if ($_is_https) {
		$headers[] = 'Strict-Transport-Security: max-age=31536000; includeSubDomains';
	}

	foreach ($headers as $headerLine) {
		header($headerLine);
	}
}

function app_script_nonce_attribute() {
	$nonce = (string)($GLOBALS['APP_CSP_NONCE'] ?? '');
	return $nonce === '' ? '' : ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
}

/**
* restore text to html format
**/
function text_to_html($text,$db_clean=true) {
	#restore \r\n to actual characters
	$text = str_replace('\r\n',"\r\n",$text);
	#remove backslash in front of single quote
	$text = remove_backslash_before_quote($text);
	
	return $text;
}
/**
* remove backslashes before single quote
**/
function remove_backslash_before_quote($text) {
	#remove backslash before single quote
	if (strpos($text,"\\'") !== false) {
		$text = remove_backslash_before_quote(str_replace("\\'","'",$text));
	}

	return $text;
}

/**
* Menu builder function, parentId 0 is the root
*/
function app_html_build_menu( ){
	global $Session; 	
	#
	$_menu_data = app_html_get_menu( (int)$Session->user['U_GROUP_ID'],(int)$Session->user['U_USER_ID'] );
	#
	foreach( $_menu_data['parents'] as $_id => $_items ){
		#
		foreach( $_items as $_id_item ){		
			$_module_id 	= $_menu_data['items'][$_id_item]['module_id'];
			$_name 				= $_menu_data['items'][$_id_item]['name'];
			$_alias 			= $_menu_data['items'][$_id_item]['menu_alias'];
			$_class 			= $_menu_data['items'][$_id_item]['class'];
			$_description = $_menu_data['items'][$_id_item]['description'];
			$_show 				= $_menu_data['items'][$_id_item]['show_on_menu'];
			$_order 			= $_menu_data['items'][$_id_item]['show_order'];
			$_forced 			= $_menu_data['items'][$_id_item]['forced'];
			$_qs 					= $_menu_data['items'][$_id_item]['query_string'];
			$_css 				= $_menu_data['items'][$_id_item]['css_class'];
			$_parent 			= $_menu_data['items'][$_id_item]['parent'];
			$_selectable 	= $_menu_data['items'][$_id_item]['selectable'];
			$_enabled 		= $_menu_data['items'][$_id_item]['enabled'];
			#
			if( !in_array( $_module_id,$_added ) ){
				$_html[] = '<li><a href="'.http_get_link($_name).'&'.$_qs.'">'.string_get_word($_alias).'</a>';			
				if( count( $_menu_data['parents'][$_module_id] ) ){
					$_html[] = '<ul class="subnav">';
					foreach( $_menu_data['parents'][$_module_id] as $_id_2 => $_items_2 ){
						$_html[] = '<li><a href="'.http_get_link( $_menu_data['items'][$_items_2]['name'] ).'&'.$_menu_data['items'][$_items_2]['query_string'].'">'.string_get_word( $_menu_data['items'][$_items_2]['menu_alias'] ).'</a></li>';
						$_added[] = $_menu_data['items'][$_items_2]['module_id'];
					}
					$_html[] = '</ul>';					
				}
				$_added[] = $_module_id;
				$_html[] = '</li>';
			}
		}
		#
	}	
	return implode( $_html,'' );	
}
/**
*
*/
function app_html_get_menu($groupId, $userId, $selectable = false, $all_data = false) {
	global $DB_SECURE;
	
	$modules = array();
	$access = array();
	$menuData = array(
		'items' => array(),
		'parents' => array()
	);
	
	$group = app_groups_data($groupId);
	
	if (sizeof($group)) {
		// First query for groups modules
		if ((int)$userId === 1 || (int)$groupId === 1) {
			$query1 = "SELECT module_id, group_id, access FROM " . DB_TBL_MODULES;
			$params1 = [];
			$paramTypes1 = "";
		} else {
			$query1 = "SELECT module_id, group_id, access FROM " . DB_TBL_MODULES . " WHERE group_id = ?";
			$params1 = [(int)$groupId];
			$paramTypes1 = "i";
		}
		
		$result1 = $DB_SECURE->query($query1, $params1, $paramTypes1);
		$rows1 = $result1->findAll();
		
		foreach ($rows1 as $data) {
			$modules[] = $data['module_id'];
			$access[] = $data['access'];
		}
		
		// Second query for modules
		if (!$all_data) {
			if ((int)$userId === 1 || (int)$groupId === 1) {
				$query2 = "
					SELECT * FROM " . DB_TBL_MODULES . " 
					WHERE enabled = 1 
					AND show_on_menu = 1" . ($selectable ? " OR selectable = 1" : "") . " 
					ORDER BY parent_id, show_order";
				$params2 = [];
				$paramTypes2 = "";
			} else {
				// Create placeholders for IN clause
				$placeholders = implode(',', array_fill(0, count($modules), '?'));
				
				$query2 = "
					SELECT * FROM " . DB_TBL_MODULES . "
					WHERE enabled = 1 AND show_on_menu = 1 
					AND module_id IN (" . $placeholders . ")
					ORDER BY parent_id, show_order";
				
				$params2 = array_map('intval', $modules);
				$paramTypes2 = str_repeat('i', count($modules));
			}
		} else {
			$query2 = "SELECT * FROM " . DB_TBL_MODULES . " ORDER BY parent_id, show_order";
			$params2 = [];
			$paramTypes2 = "";
		}
		
		$result2 = $DB_SECURE->query($query2, $params2, $paramTypes2);
		$rows2 = $result2->findAll();
		
		foreach ($rows2 as $data) {
			$menuData['items'][$data['module_id']] = $data;
			$menuData['parents'][$data['parent_id']][] = $data['module_id'];
		}
	}
	return $menuData;
}
/**
 * Gets user information
 *
 * If no user id is passed, it will attempt to get the ID from the session
 * 
 * @param int User ID
 * @return mixed User info | false
 */
function app_users_data($_id=null,$_sql_where=[],$_sql_group='',$_sql_sort='fullname',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='',$_field_id='user_id' ){
	global $DB,$DB_old,$DB_SECURE;
	#
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = "u.user_id,u.username, u.group_id, u.secretword, u.firstname, u.lastname, u.enabled, u.attempts, u.email, u.phone,u.admin_access, u.change_password, u.last_activity,u.last_real_activity, u.last_password_change, u.preferences, u.admin_access, CONCAT(firstname,' ',lastname) as fullname,u.role,g.name as group_name, JSON_FAST(g.preferences,'show_all') as show_all, g.admin_access AS group_admin_access, u.locked_out_till";
	}
	$_table = array(DB_TBL_USERS => 'u');
	$_join = array(
		array(
			'FROM'=> array( 'groups' => 'g' ),
			'ON'	=> 'u.group_id=g.group_id'
		)
	);		
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "u.user_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(u.user_id) AS total';

		if(is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];

		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $query,
			'GROUP_BY'	=> $_sql_group
		);

		$query = $DB_old->sql_build_query('SELECT', $_sql_array);	
	
		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		if( !empty( $_sql_group ) ){
			$_total = (int) $DB_SECURE->getAffectedRows();	
		}else{
			$_row = $_result->findOne();
			$_total = (int) $_row['total'];
		}	
		return $_total;	
	}else{
		if(is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];

		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $query,
			'GROUP_BY'	=> $_sql_group,
			'ORDER_BY'	=> $_sql_sort
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $_result->findAll();

		foreach( $rows as $row) {
			$_data[ (int)$row[(string)$_field_id] ] = $row;
		}
	}

	return $_data;
}
/**
*
*/
function app_sql_total_records( $_field,$_table,$_sql_where,$_sql_group ){
	global $DB;
	# Get total count from table
	$_fields = 'COUNT('.$_field.') AS total';
	$_table = array($_table => '');
	$_sql_array = array(
		'SELECT'		=> $_fields,
		'FROM'			=> $_table,
		'WHERE'			=> $_sql_where,
		'GROUP_BY'	=> $_sql_group
	);
	$_sql = $DB->sql_build_query('SELECT', $_sql_array);	
	$_result = $DB->sql_query($_sql);
	if( !empty( $_sql_group ) ){
		$_total = (int) $DB->sql_affected_rows();	
	}else{
		$_total = (int) $DB->sql_fetch_field('total');
	}	
	$DB->sql_free_result($_result);
	return $_total;
}
/**
 * 
 * @param int User ID
 * @param string JSON preferenecs
 * @return array user preferences
 */
function app_users_preferences($_user_id, $_decode = false, $_get_group = true) {
	global $DB_SECURE;
	$_preferences = [];
	$_row = [];

	if ($_user_id > 0 && $_decode == false) {
		// Get user preferences
		$query1 = "
			SELECT group_id, preferences, admin_access
			FROM " . DB_TBL_USERS . "
			WHERE user_id = ?
		";
		
		$params1 = [(int)$_user_id];
		$paramTypes1 = "i";

		$result1 = $DB_SECURE->query($query1, $params1, $paramTypes1);
		$_row = $result1->findOne();
		
		if ($_row) {
			$_preferences = json_decode($_row['preferences'], true);
		}
	} else {
		$_preferences = json_decode($_decode, true);
	}

	// Set default preferences
	$_preferences['language'] = empty($_preferences['language']) ? 'en' : $_preferences['language'];
	$_preferences['results_per_page'] = empty($_preferences['results_per_page']) 
		? config_load('default_record_limit') 
		: (int)$_preferences['results_per_page'];
	$_preferences['admin_access'] = $_row['admin_access'] ?? null;

	if ($_user_id > 0 && $_decode == false) {
		// Get users references
		$query2 = "
			SELECT related_id
			FROM " . DB_TBL_USERS_REFERENCES . "
			WHERE ref_type = ? 
			AND user_id = ?
			LIMIT 1
		";
		
		$params2 = [
			_REF_INVENTORY_SPECIAL,
			(int)$_user_id
		];
		$paramTypes2 = "si";

		$result2 = $DB_SECURE->query($query2, $params2, $paramTypes2);
		$_user_references = $result2->findOne();

		/**
		 * Get groups preferences for the user
		 */
		if ($_get_group && isset($_row['group_id'])) {
			$query3 = "
				SELECT preferences, admin_access
				FROM groups
				WHERE group_id = ?
				LIMIT 1
			";
			
			$params3 = [(int)$_row['group_id']];
			$paramTypes3 = "i";

			$result3 = $DB_SECURE->query($query3, $params3, $paramTypes3);
			$_group_data = $result3->findOne();
			
			if ($_group_data) {
				$_preferences['group_preferences'] = json_decode($_group_data['preferences'], true);
				$_preferences['group_preferences']['admin_access'] = $_group_data['admin_access'];
			}
		}
	}

	return $_preferences;
}
/**
 * Gets groups information
 * 
 * @param int Group ID
 * @return mixed Group info | false
 */
function app_groups_data( $_id=null,$sql_where=[],$sql_group='',$sql_sort='',$sql_limit=0,$sql_offset=0,$cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#	
	$data = false;
	$fields = 'g.group_id,g.name as group_name,g.admin_access,g.preferences,g.description';
	$table = array(DB_TBL_GROUPS => 'g');
	$cache_ttl = !empty( $sql_where )?0:$cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'WHERE'			=> "group_id = ?"
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);
		$query = $DB_old->sql_query_limit($sql, $sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result =  $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$data = $_result->findOne();
		$data['preferences'] = json_decode(string_unclean_value($data['preferences']),true);
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$fields = 'COUNT(g.group_id) AS total';

		if(is_array($sql_where)) {
			$query = $sql_where['query'];
			$queryParams = $sql_where['queryParams'];
			$queryParamsType = $sql_where['queryParamsType'];
		} else {
			$query = $sql_where;
		}

		$_sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'LEFT_JOIN'	=> $join,
			'WHERE'			=> $query,
			'GROUP_BY'	=> $sql_group
		);
		$query = $DB_old->sql_build_query('SELECT', $_sql_array);	
		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		if( !empty( $_sql_group ) ){
			$_total = $DB_SECURE->getAffectedRows();	
		}else{
			$_row = $_result->findOne();
			$_total = (int) $_row['total'];
		}
		return $_total;	
	}else{
		if(is_array($sql_where)) {
			$query = $sql_where['query'];
			$queryParams = $sql_where['queryParams'];
			$queryParamsType = $sql_where['queryParamsType'];
		} else {
			$query = $sql_where;
		}

		$sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'WHERE'			=> $query,
			'GROUP_BY'	=> $sql_group,
			'ORDER_BY'	=> $sql_sort
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);			
		$query = $DB_old->sql_query_limit($sql, $sql_limit,$sql_offset,$cache_ttl);
		$result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $result->findAll();
		foreach($rows as $row) {
			$data[ (int)$row['group_id'] ] = string_unclean_value($row);
			$data[ (int)$row['group_id'] ]['preferences'] = json_decode(string_unclean_value($row['preferences']),true);
		}		
	}
	return $data;
}
/**
* Tranforms the username to application standards
* @param
* @return
*/
function app_username_format( $_username ){	
	$_username = trim( strtolower( $_username ) );
	$_username = preg_replace( '/\s+/','_',$_username );
	return $_username;
}
/**
 * Validates if password needs to be changed
 * @param int User ID
 * @return bool
 */
function app_users_password_change($_user_id) {
	global $DB_SECURE;

	$_by_date = false;

	$query = "
		SELECT change_password, last_password_change
		FROM " . DB_TBL_USERS . " AS u
		WHERE u.user_id = ?
	";

	$params = [(int)$_user_id];
	$paramTypes = "i";

	$result = $DB_SECURE->query($query, $params, $paramTypes);
	$_user = $result->findOne();

	if ((int)config_load('password_days_change') > 0) {
		$_by_date = (date_time_diff($_user['last_password_change'], time()) > (int)config_load('password_days_change')) ? true : false;
	}

	if ($_user && ($_user['change_password'] || $_by_date)) {
		return true;
	}
	
	return false;
}
/**
*
**/
function app_tabs_user_permission($_user_id = null) {
	global $DB_SECURE;
	
	$_permissions = array();
	
	$query = "
		SELECT g.preferences
		FROM groups as g 
		JOIN users as u USING(group_id)
		WHERE u.user_id = ?
	";
	
	$params = [(int)$_user_id];
	$paramTypes = "i";

	$result = $DB_SECURE->query($query, $params, $paramTypes);
	$_data = $result->findOne();
	
	if ($_data) {
		$_preferences = json_decode($_data['preferences'], true);
		
		if (isset($_preferences['tabs']) && is_array($_preferences['tabs'])) {
			foreach ($_preferences['tabs'] as $_tab => $_access) {
				$_permissions[$_tab] = array(
					'access' => $_access[0], 
					'mode' => $_access[1]
				);
			}
		}
	}
	
	return $_permissions;
}
/**
*
*/
function app_html_extra_message( $data=array(),$prefix=null,$title='Details',$title_tag='h3',$spacer='<br />' ){
	$message = '';
	if( $title )
		$message = '<'.$title_tag.'>'.$title.'</'.$title_tag.'>';
		
	foreach( $data as $text ){
		$message .= $prefix.' '.$text;
	}	
	return $message;
}
/**
/
*/
function app_local_clean_search_query( $_query ){	
	$_query = string_unclean_value($_query);
	$_query = urldecode($_query);
	return $_query;
}
/**
* Set CSS class for order link
*/
function app_order_icon( $_index,$_fields,$_default=false,$_order=false ){
	#
	if ( preg_match( '/[0-9]+/', http_get_var(_Q_VAR_ORDER ),$regs ) ) {
		$lc_field = $regs[0];
	}	
	if ( preg_match( '/[a-zA-Z]+/', http_get_var(_Q_VAR_ORDER ),$regs ) ) {
		$lc_order = $regs[0];
	}
	#
	$ret_class = '';
	if( (int)$lc_field===(int)$_index ){
		if ( strtolower( trim( $lc_order ) ) === 'asc' ){
			$ret_class = 'asc sorting_asc';
		}else{
			$ret_class = 'desc sorting_desc';
		}
	}else{
		$ret_class = 'sorting';
	}
	#no class, make the default
	if( $_default && !$lc_field ){
		if ( $_default==$_index ){
			$ret_class = ( strtolower($_order)==SQL_DESC )?'desc sorting_desc':'asc sorting_asc';
		}
	}
	return $ret_class;
}
/**
*
*/
function app_get_field_type( $_type,$_default, $_format='html' ){
	$blank = '------------------';
	switch( $_type ){
		case('yes_no_applicable'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Yes" '.( $_default=='Yes'?'selected':'' ).'>Yes</option>
			<option value="No" '.( $_default=='No'?'selected':'' ).'>No</option>
			<option value="Not Applicable" '.( $_default=='Not Applicable'?'selected':'' ).'>Not Applicable</option>
			';
			$_ary_options = array(
				'Yes' => 'Yes',
				'No' => 'No',
				'Not Applicable' => 'Not Applicable',
			);
		break;
		case('yes_no_not_applicable'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Yes" '.( $_default=='Yes'?'selected':'' ).'>Yes</option>
			<option value="No" '.( $_default=='No'?'selected':'' ).'>No</option>
			<option value="Not Applicable" '.( $_default=='Not Applicable'?'selected':'' ).'>Not Applicable</option>
			';
			$_ary_options = array(
				'Yes' => 'Yes',
				'No' => 'No',
				'Not Applicable' => 'Not Applicable',
			);
		break;
		case('applicable_all'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Supported" '.( $_default=='Supported'?'selected':'' ).'>Supported</option>
			<option value="Not Supported" '.( $_default=='Not Supported'?'selected':'' ).'>Not Supported</option>
			<option value="Not Applicable" '.( $_default=='Not Applicable'?'selected':'' ).'>Not Applicable</option>
			';
			$_ary_options = array(
				'Supported' => 'Supported',
				'Not Supported' => 'Not Supported',
				'Not Applicable' => 'Not Applicable',
			);
		break;
		case('yes_no_na_option'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Supported - IN Scope" '.( $_default=='Supported - IN Scope'?'selected':'' ).'>Supported - IN Scope</option>
			<option value="Supported - NOT IN Scope" '.( $_default=='Supported - NOT IN Scope'?'selected':'' ).'>Supported - NOT IN Scope</option>
			<option value="NOT Supported" '.( $_default=='NOT Supported'?'selected':'' ).'>NOT Supported</option>
			';
			$_ary_options = array(
				'Supported - IN Scope' => 'Supported - IN Scope',
				'Supported - NOT IN Scope' => 'Supported - NOT IN Scope',
				'NOT Supported' => 'NOT Supported',
			);
		break;
		case('accepted_rejected_option'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Accepted" '.( $_default=='Accepted'?'selected':'' ).'>Accepted</option>
			<option value="Rejected" '.( $_default=='Rejected'?'selected':'' ).'>Rejected</option>
			<option value="Partially Accepted" '.( $_default=='Partially Accepted'?'selected':'' ).'>Partially Accepted</option>
			<option value="Not Applicable" '.( $_default=='Not Applicable'?'selected':'' ).'>Not Applicable</option>
			';
			$_ary_options = array(
				'Accepted' => 'Accepted',
				'Rejected' => 'Rejected',
				'Partially Accepted' => 'Partially Accepted',
				'Not Applicable' => 'Not Applicable',
			);
		break;
		case('yes_no_option'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Yes" '.( $_default=='Yes'?'selected':'' ).'>Yes</option>
			<option value="No" '.( $_default=='No'?'selected':'' ).'>No</option>
			';
			$_ary_options = array(
				'Yes' => 'Yes',
				'No' => 'No',
			);
		break;
	}
	/**
	*
	*/
	if( $_format == 'array' )
		return $_ary_options;
	else
		return $options;
}
/**
*
*/
function app_save_user_preferences($_section, $_args){
	global $DB_SECURE, $DB_old, $Session;
	
	$_user_preferences = app_users_preferences((int)$Session->user['U_USER_ID'], false, false);
	$_new_preferences = array($_section => $_args);        
	$_final_preferences = array_merge($_user_preferences, $_new_preferences);
	
	// Update user preferences...
	$_sql_ary = array(
		'preferences'     => json_encode($_final_preferences),
	);
	
	$build_update_result = $DB_old->sql_build_array_secure('UPDATE', 'users', $_sql_ary);
	
	// Adding the WHERE clause
	$build_update_result['query'] .= " WHERE user_id = ?";
	$build_update_result['queryParams'][] = (int)$Session->user['U_USER_ID'];
	$build_update_result['queryParamsType'] .= "i";

	$DB_SECURE->query(
		$build_update_result['query'],
		$build_update_result['queryParams'],
		$build_update_result['queryParamsType']
	);

	return true;
}
/**
 * Function generateUsername()
 * Generates an username that hasn't been used in the database based on first and last name
 * @return username
 */
function generateUsername() {
	global $DB_SECURE;
	$_username = false;
	
	$firstname = string_unclean_value(string_unclean_value_path(http_get_var('firstname')));
	$lastname = string_unclean_value(string_unclean_value_path(http_get_var('lastname')));
	
	$_username_ary = array(
		strtolower(substr($firstname, 0, 1) . $lastname),
		strtolower($lastname . substr($firstname, 0, 1)),
		strtolower($lastname . substr($firstname, 0, 4)),
		strtolower($firstname . $lastname)
	);
	
	foreach ($_username_ary as $_name) {
		$query = "
			SELECT u.user_id
			FROM " . DB_TBL_USERS . " AS u
			WHERE u.username = ?
		";
		
		$params = [trim($_name)];
		$paramTypes = "s";
		
		$result = $DB_SECURE->query($query, $params, $paramTypes);
		$_row = $result->findOne();
		
		if (!$_row) {
			$_username = $_name;
			break;
		}
	}
	
	// No username at all? create a random one (admin could change this later)
	$_username = !$_username ? string_random_word() : $_username;
	
	return $_username;
}

/*
* Function checkUserNameExist()
* To check whether the user name has been used in the database
* @Return true if username has been used, false otherwise
*/
function checkUserNameExist() {
	global $DB_SECURE;
	
	$_username = http_get_var('username');
	
	$query = "
		SELECT u.user_id
		FROM " . DB_TBL_USERS . " AS u
		WHERE u.username = ?
	";
	
	$params = [trim($_username)];
	$paramTypes = "s";
	
	$result = $DB_SECURE->query($query, $params, $paramTypes);
	$_row = $result->findOne();
	
	return ($_row) ? true : false;
}
/**
 * return all accessible modules with full module name
 * @param int 
 * @return mixed info | false
 */
function app_get_module_names($_arr_modules_permission,$_arr_module_names,$_return_field='name'){
	$_data = false;
	// display modules that user has access to
	$access_arr = json_decode($_arr_modules_permission,true);
	$module_access = array();
	foreach( $access_arr AS $module => $access) {
		if ($access) {
			foreach ($_arr_module_names as $_item) {
				if ($_item['alias'] == $module) {
					echo $_arr_module_names[$module];
					$module_name = $_item[$_return_field];
					array_push($module_access,$module_name);
				}
		   }			
		}
	}
	
	asort($module_access);
	return $module_access;
}
/**
* Creates the link for ordering columns with action != main
*/
function http_order_link_with_action( $action, $index,$fields,$default=false,$order=false,$extra_array=array() ){
	return str_replace('=main','='.$action,http_order_link( $index,$fields,$default,$order,$extra_array));
}
/**
 * Sort array by sub-element
 * 
 * @param int 
 * @return mixed info | false
 */
function subval_sort($a,$subkey,$order='asc') {
	foreach($a as $k=>$v) {
		$b[$k] = strtolower($v[$subkey]);
	}
	if ($order=='asc')
		asort($b);
	else
		arsort($b);
	foreach($b as $key=>$val) {
		$c[] = $a[$key];
	}
	return $c;
} 
/*
* Function login_mail_insert_db()
* insert mail into mail table in db
* @param 
* @Return
*/
function login_mail_insert_db($from, $to, $cc, $bcc, $subject, $body) {
	global $DB_SECURE, $DB_old;
	
	$sql_ary = array(
		'mail_from'     => implode(';', $from),
		'mail_to'       => $to,
		'mail_cc'       => $cc,
		'mail_bcc'      => $bcc,
		'mail_subject'  => utf8_decode($subject),
		'mail_body'     => utf8_decode($body),
		'mail_date'     => time(),
		'mail_sent'     => 0
	);

	$build_insert_result = $DB_old->sql_build_array_secure('INSERT', DB_TBL_MAILS, $sql_ary);

	$DB_SECURE->query(
		$build_insert_result['query'],
		$build_insert_result['queryParams'],
		$build_insert_result['queryParamsType']
	);
	
	return;
}
/*
* Function app_export_csv()
* Export array data to csv and prompt for download
* @param array data, string file name
* @Return csv file
*/
function app_export_csv($data, $filename){
		function cleanData(&$str) {
			// escape new lines
			//$str = preg_replace("/\r?\n/", "\\n", $str);

			/*// force certain number/date formats to be imported as strings
			if(preg_match("/^0/", $str) || preg_match("/^\+?\d{8,}$/", $str)) {
			  $str = "'$str";
			}*/

			// escape fields that include double quotes
			if(strstr($str, '"')) $str = '"' . str_replace('"', '""', $str) . '"';
		}

		# filename for download
		$filename = $filename."-" . date('Y.m.d.Hi') . ".csv";

		header("Content-Disposition: attachment; filename=\"$filename\"");
		header("Content-Type: application/vnd.ms-excel");

		$out = fopen("php://output", 'w');
		  
		$flag = false;
		foreach($data as $row) {
			if(!$flag) {
				// display field/column names as first row
				fputcsv($out, array_keys($row), ',', '"');
				$flag = true;
			}
			array_walk($row, 'cleanData');
			fputcsv($out, array_values($row), ',', '"');
		}
		fclose($out);
}
/**
 * Gets email recipient field type data
 * return all recipient field type in array
 * @param 
 * @return mixed info
 */
function app_recipient_field_type_data() {
	return array(
		'to' => 'To',
		'cc' => 'Cc',
		'bcc' => 'Bcc',
	);	
}
/**
 * return array of boolean Yes/No options
 * @param int 
 * @return mixed info | false
 */
function app_yes_no_option() {
	return array(
		1 => 'Yes',
		0 => 'No',
	);	
}
/**
 * Gets site information
 * 
 * @param int site ID
 * @return mixed site info | false
 */
function app_sites_data( $_id=null,$sql_where=[],$sql_group='',$sql_sort='s.name',$sql_limit=0,$sql_offset=0,$cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#	
	$data = false;
	$fields = 's.*';
	$table = array('info_sites' => 's');
	$cache_ttl = !empty( $sql_where )?0:$cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'WHERE'			=> "site_id = ?"
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);
		$query = $DB_old->sql_query_limit($sql, $sql_limit);
		
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(s.site_id) AS total';

		if(is_array($sql_where)) {
			$query = $sql_where['query'];
			$queryParams = $sql_where['queryParams'];
			$queryParamsType = $sql_where['queryParamsType'];

		} else {
			$query = $sql_where;
		}
		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $query,
			'GROUP_BY'	=> $_sql_group
		);
	
		$query = $DB_old->sql_build_query('SELECT', $_sql_array);	
		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);

		if( !empty( $_sql_group ) ){
			$_total = $DB_SECURE->getAffectedRows();	
		}else{
			$_row = $_result->findOne();
			$_total = (int) $_row['total'];
		}	

		return $_total;	
	}else{
		if(is_array($sql_where)) {
			$query = $sql_where['query'];
			$queryParams = $sql_where['queryParams'];
			$queryParamsType = $sql_where['queryParamsType'];

		} else {
			$query = $sql_where;
		}

		$sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'WHERE'			=> $query,
			'GROUP_BY'	=> $sql_group,
			'ORDER_BY'	=> $sql_sort
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);			
		$query = $DB_old->sql_query_limit($sql, $sql_limit,$sql_offset,$cache_ttl);
		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $_result->findAll();
		foreach($rows as $row) {
			$data[ (int)$row['site_id'] ] = $row;
		}
	}
	return $data;
}
/**
 * Gets users references information
 * 
 * @param int user id
 * @return mixed info | false
 */
function app_users_references_data( $_id=null,$sql_where=[],$sql_group='',$sql_sort='',$sql_limit=0,$sql_offset=0,$cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#	
	$data = false;
	$fields = 'ur.*';
	$table = array('users_references' => 'ur');
	$cache_ttl = !empty( $sql_where )?0:$cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'WHERE'			=> "user_id = ?"
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);			
		$query = $DB_old->sql_query_limit($sql, $sql_limit,$sql_offset,$cache_ttl);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();
		foreach($rows as $row) {
			$data[$row['ref_type']][(int)$row['related_id']] = $row;
		};
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(ur.user_id) AS total';

		if(is_array($sql_where)) {
			$query = $sql_where['query'];
			$queryParams = $sql_where['queryParams'];
			$queryParamsType = $sql_where['queryParamsType'];

		} else {
			$query = $sql_where;
		}

		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $table,
			'LEFT_JOIN'	=> $join,
			'WHERE'			=> $query,
			'GROUP_BY'	=> $sql_group
		);
		$query = $DB_old->sql_build_query('SELECT', $_sql_array);	
		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		if( !empty( $_sql_group ) ){
			$_total = $DB_SECURE->getAffectedRows();	
		}else{
			$_row = $_result->findOne();
			$_total = (int) $_row['total'];
		}	
		
		return $_total;	
	}else{
		if(is_array($sql_where)) {
			$query = $sql_where['query'];
			$queryParams = $sql_where['queryParams'];
			$queryParamsType = $sql_where['queryParamsType'];

		} else {
			$query = $sql_where;
		}

		$sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'WHERE'			=> $query,
			'GROUP_BY'	=> $sql_group,
			'ORDER_BY'	=> $sql_sort
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);			
		$query = $DB_old->sql_query_limit($sql, $sql_limit,$sql_offset,$cache_ttl);
		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $_result->findAll();
		foreach($rows as $row){
			$data[ (int)$row['user_id'] ][$row['ref_type']][(int)$row['related_id']] = $row;
		}		
	}
	return $data;
}
/**
 * Gets session information
 * 
 * @param int session id
 * @return mixed info | false
 */
function app_session_data( $_id=null,$sql_where='',$sql_group='',$sql_sort='',$sql_limit=0,$sql_offset=0,$cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#	
	$data = false;
	$fields = 's.*';
	$table = array('sessions' => 's');
	$cache_ttl = !empty( $sql_where )?0:$cache_ttl;
	#
	if( ( $_id != null ) ){		
		$sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'WHERE'			=> "session_id = ?"
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);
		
		$query = $DB_old->sql_query_limit($sql, $sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$data = $result->findOne();
	}elseif( $_id == -1 ){#assume we want the total number of rows
		$_fields = 'COUNT(ur.user_id) AS total';
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $_sql_where,
			'GROUP_BY'	=> $_sql_group
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);	
		$_result = $DB_SECURE->query($_sql);
		if( !empty( $_sql_group ) ){
			$_total = $_result->getAffectedRows();	
		}else{
			$_data = $_result->findOne();
			$_total = (int) $_data['total'];
		}
		return $_total;	
	}else{
		$sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'WHERE'			=> $sql_where,
			'GROUP_BY'	=> $sql_group,
			'ORDER_BY'	=> $sql_sort
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);			
		$q = $DB_old->sql_query_limit($sql, $sql_limit,$sql_offset,$cache_ttl);
		$result = $DB_SECURE->query($q);
		$rows = $result->findAll();
		foreach($rows as $row) {
			$data[(int)$row['session_id']] = $row;
		}
	}
	return $data;
}
/**
 * update session information
 * 
 * @param int session id
 * @return mixed info | false
 */
function app_update_session_data($session_id, $module, $last_activity_int){
    global $DB_SECURE, $DB_old;
    
    $_sql_ary = array(
			'module'             => $module,
			'last_activity_int'  => $last_activity_int,
			'last_activity'      => date(config_load('date_format_session'), $last_activity_int),
    );
    
    $build_update_result = $DB_old->sql_build_array_secure('UPDATE', 'sessions', $_sql_ary);
    
    // Adding the WHERE clause
    $build_update_result['query'] .= " WHERE session_id = ?";
    $build_update_result['queryParams'][] = $session_id;
    $build_update_result['queryParamsType'] .= "s";

    $DB_SECURE->query(
			$build_update_result['query'],
			$build_update_result['queryParams'],
			$build_update_result['queryParamsType']
    );

    return true;
}
/*
* Function pc_mail_insert_db()
* insert mail into mail table in db
* @param 
* @Return
*/
function pc_mail_insert_db($from, $to, $cc, $bcc, $subject, $body) {
	global $DB_SECURE, $DB_old;

	try {
		// Prepare the data array for insertion
		$sql_ary = array(
			'mail_from'     => implode(';', $from),
			'mail_to'       => $to,
			'mail_cc'       => $cc,
			'mail_bcc'      => $bcc,
			'mail_subject'  => utf8_decode($subject),
			'mail_body'     => utf8_decode($body),
			'mail_date'     => time(),
			'mail_sent'     => 0
		);

		// Use the secure sql_build_array function for INSERT
		$build_insert_result = $DB_old->sql_build_array_secure('INSERT', DB_TBL_MAILS, $sql_ary,false);

		// Execute the secure query with parameters
		$result = $DB_SECURE->query(
			$build_insert_result['query'],
			$build_insert_result['queryParams'],
			$build_insert_result['queryParamsType']
		);

		if ($result->getAffectedRows() < 1) {
			return false;
		}

		$url = 'http://127.0.0.1:8080/single_login/mailer/single_login_mailer.php';

		// Initialize a CURL session
		$newCurl = curl_init();

		// Set CURL options
		curl_setopt($newCurl, CURLOPT_URL, $url);
		curl_setopt($newCurl, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($newCurl, CURLOPT_CONNECTTIMEOUT, 3);
		curl_setopt($newCurl, CURLOPT_TIMEOUT, 10);

		// Execute CURL and check for errors
		$output = curl_exec($newCurl);
		if ($output === false) {
			curl_close($newCurl);
			return false;
		}

		// Close the CURL session
		curl_close($newCurl);

		return true;
	} catch (Exception $e) {
			// Log the error here if needed
			return false;
	}
}

/*
* Function find_site_account()
* scan for matching email account and link it
* @param none
* @Return none
*/	
function find_site_account($_sl_user_id, $site_id, $email = '') {
	global $targetdb_config;

	// Pull site data 
	$site_data = app_sites_data($site_id);

	// Get the correct database configuration based on the value of $site_data['db_name']
	$db_config_array = $targetdb_config[$site_data['db_name']];

	// Connect to the database using the secure Database class
	$DB_target_SECURE = new Database(
		$db_config_array['DB_HOST'],
		$db_config_array['DB_USERNAME'],
		$db_config_array['DB_PASSWORD'],
		$site_data['db_name'],
		$db_config_array['DB_PORT']
	);

	// Get user by email using prepared statement
	$query = "
		SELECT *
		FROM users
		WHERE LOWER(email) = ?
	";
	
	$params = [strtolower($email)];
	$paramTypes = "s";

	$result = $DB_target_SECURE->query($query, $params, $paramTypes);
	
	if ($result->getAffectedRows() < 1) {
		// Account not found or disabled return false
		return false;
	}

	$_user_data = $result->findOne();
	
	// Is account enabled?
	if (isset($_user_data['enabled'])) {
		if ($_user_data['enabled'] != 1) {
			// Account disabled return false
			return false;
		}
		
		// Do we have any special preference checks for this site?
		if (!empty($site_data['preference_match'])) {
			// Check site specific access permission
			
			// Get special check criteria
			$_match_arr = json_decode($site_data['preference_match'], true);
			
			if ($_match_arr["target_preferences"] == 'groups') {
					// Get group preferences
					$prefQuery = "
						SELECT preferences
						FROM groups
						WHERE group_id = ?
					";
					$prefParams = [(int)$_user_data['group_id']];
					$prefParamTypes = "i";
			} else {
				// Get users preferences
				$prefQuery = "
					SELECT preferences
					FROM users
					WHERE user_id = ?
				";
				$prefParams = [(int)$_user_data['user_id']];
				$prefParamTypes = "i";
			}
			
			$prefResult = $DB_target_SECURE->query($prefQuery, $prefParams, $prefParamTypes);
			$_preferences_data = $prefResult->findOne();
			$_preferences = json_decode($_preferences_data['preferences'], true);
			
			$_arr_layers = explode(",", $_match_arr['array_layers']);
			// Get preference value
			$_current = $_preferences;
			foreach ($_arr_layers as $_key) {
				$_current = $_current[$_key] ?? null;
				if ($_current === null) {
						return false;
				}
			}

			// Does the value match?
			if (!in_array($_current, explode(",", $_match_arr['value']))) {
				// No permission
				return false;
			}
		}
	} else {
		if ($_user_data['account_status'] != 1) {
			// Account disabled return false
			return false;
		}
	}

	// Link account and return true
	link_site_account($_sl_user_id,$site_id, $_user_data['user_id']);
	
	return true;
}
/*
* Function find_site_account_by_user_id()
* find remote site account by user_id
* @param none
* @Return none
*/	
function find_site_account_by_user_id($site_id, $user_id) {
	global $targetdb_config;

	// Pull site data 
	$site_data = app_sites_data($site_id);

	// Get the correct database configuration based on the value of $site_data['db_name']
	$db_config_array = $targetdb_config[$site_data['db_name']];

	// Connect to the database using the secure Database class
	$DB_target_SECURE = new Database(
		$db_config_array['DB_HOST'],
		$db_config_array['DB_USERNAME'],
		$db_config_array['DB_PASSWORD'],
		$site_data['db_name'],
		$db_config_array['DB_PORT']
	);

	// Get user by user_id using prepared statement
	$query = "
		SELECT *
		FROM users
		WHERE user_id = ?
	";
	
	$params = [(int)$user_id];
	$paramTypes = "i";

	$result = $DB_target_SECURE->query($query, $params, $paramTypes);
	
	if ($result->getAffectedRows() < 1) {
		// Account not found or disabled return false
		return false;
	}

	$_user_data = $result->findOne();
	
	// Is account enabled?
	if (isset($_user_data['enabled'])) {
		if ($_user_data['enabled'] != 1) {
			// Account disabled return false
			return false;
		}
		
		// Do we have any special preference checks for this site?
		if (!empty($site_data['preference_match'])) {
			// Check site specific access permission
			
			// Get special check criteria
			$_match_arr = json_decode($site_data['preference_match'], true);
			
			if ($_match_arr["target_preferences"] == 'groups') {
				// Get group preferences
				$prefQuery = "
					SELECT preferences
					FROM groups
					WHERE group_id = ?
				";
				$prefParams = [(int)$_user_data['group_id']];
				$prefParamTypes = "i";
			} else {
				// Get users preferences
				$prefQuery = "
					SELECT preferences
					FROM users
					WHERE user_id = ?
				";
				$prefParams = [(int)$_user_data['user_id']];
				$prefParamTypes = "i";
			}
			
			$prefResult = $DB_target_SECURE->query($prefQuery, $prefParams, $prefParamTypes);
			$_preferences_data = $prefResult->findOne();
			$_preferences = json_decode($_preferences_data['preferences'], true);
			
			$_arr_layers = explode(",", $_match_arr['array_layers']);
			// Get preference value
			$_current = $_preferences;
			foreach ($_arr_layers as $_key) {
				$_current = $_current[$_key] ?? null;
				if ($_current === null) {
					return false;
				}
			}

			// Does the value match?
			if (!in_array($_current, explode(",", $_match_arr['value']))) {
				// No permission
				return false;
			}
		}
	} else {
		if ($_user_data['account_status'] != 1) {
			// Account disabled return false
			return false;
		}
	}
	
	// Standardize db column names
	if (isset($_user_data['fname'])) {
		$_user_data['firstname'] = $_user_data['fname'];
	}
	
	if (isset($_user_data['lname'])) {
		$_user_data['lastname'] = $_user_data['lname'];
	}

	// Return user account data
	return $_user_data;
}
/*
* Function link_site_account()
* link user account to the destination site user_id
* @param none
* @Return none
*/	
function link_site_account($_sl_user_id,$_site_id, $_site_user_id) {
	global $DB_SECURE, $DB_old, $Session;

	// Prepare database array
	$_sql_ary = array(
		'ref_type'   => 'SITE',
		'user_id'    => (int)$_sl_user_id,
		'related_id' => (int)$_site_id,
		'link_id'    => (int)$_site_user_id,
	);

	// Adding new user references link to database using secure method
	$build_insert_result = $DB_old->sql_build_array_secure('INSERT', 'users_references', $_sql_ary);

	$DB_SECURE->query(
		$build_insert_result['query'],
		$build_insert_result['queryParams'],
		$build_insert_result['queryParamsType']
	);

	// Save audit data
	$_audit = $_sql_ary;
	system_set_audit(string_get_word('New User Account Link Added'), $_audit);

	return true;
}
/*
* Function link_site_account()
* link user account to the destination site user_id
* @param none
* @Return none
*/	
function unlink_site_account($_user_id, $_site_id = null) {
	global $DB_SECURE;
	
	if ($_site_id === null) {
		$query = "
			DELETE FROM users_references 
			WHERE user_id = ? 
			AND ref_type = ?
		";
		
		$params = [
			(int)$_user_id,
			'SITE'
		];
		$paramTypes = "is";
	} else {
		$query = "
			DELETE FROM users_references 
			WHERE user_id = ? 
			AND related_id = ? 
			AND ref_type = ?
		";
		
		$params = [
			(int)$_user_id,
			(int)$_site_id,
			'SITE'
		];
		$paramTypes = "iis";
	}

	$DB_SECURE->query($query, $params, $paramTypes);
	
	// Save audit data
	$_audit = array(
		'user_id' => $_user_id,
		'site_id' => $_site_id
	);
	system_set_audit(string_get_word('User Account unlinked'), $_audit);

	return true;
}
/*
* Function add_new_user()
* link user account to the destination site user_id
* @param none
* @Return none
*/	
function add_new_user($_firstname, $_lastname, $_username, $_secretword, $_email, $_phone) {
	global $DB_SECURE, $DB_old, $Session;

	// Prepare database array
	$_sql_ary = array(
		'group_id'              => 2, // General Users - no specific tool access
		'firstname'             => (string)$_firstname,
		'lastname'              => (string)$_lastname,
		'enabled'               => 1,
		'email'                 => (string)$_email,
		'last_activity'         => 0,
		'last_real_activity'    => 0,
		'last_password_change'  => 0,
		'preferences'           => '{"system_picture":"","results_per_page":20,"language":"en"}',
		'phone'                 => (string)$_phone,
		'admin_access'          => 0,
		'role'                  => '',
		'username'              => (string)$_username,
		'secretword'            => (string)$_secretword
	);

	// Adding new user to database using secure method
	$build_insert_result = $DB_old->sql_build_array_secure('INSERT', 'users', $_sql_ary);

	$DB_SECURE->query(
		$build_insert_result['query'],
		$build_insert_result['queryParams'],
		$build_insert_result['queryParamsType']
	);

	// Save first audit entry
	$_audit = $_sql_ary;
	system_set_audit(string_get_word('New User Added'), $_audit);

	// Save second audit entry
	system_set_audit(string_get_word('New User Account Link Added'), $_audit);

	// Getting the user data (for the id) after inserting a new user
	// Note: app_users_data is already using secure parameters as shown in the original code
	$whereClause = [
		'query' => 'username = ?',
		'queryParams' => [$_username],
		'queryParamsType' => 's'
	];
	$_new_data = reset(app_users_data(null, $whereClause));

	return $_new_data;
}

/*
* Password hashing helpers
*/
function app_password_hash($password) {
	return password_hash((string)$password, PASSWORD_DEFAULT);
}

function app_password_is_modern_hash($storedHash) {
	if (!is_string($storedHash) || $storedHash === '') {
		return false;
	}

	$info = password_get_info($storedHash);
	return !empty($info['algo']);
}

function app_password_verify($password, $storedHash) {
	if (!is_string($storedHash) || $storedHash === '') {
		return false;
	}

	if (app_password_is_modern_hash($storedHash)) {
		return password_verify((string)$password, $storedHash);
	}

	return md5((string)$password) === $storedHash;
}

function app_password_needs_rehash($storedHash) {
	if (!app_password_is_modern_hash($storedHash)) {
		return true;
	}

	return password_needs_rehash($storedHash, PASSWORD_DEFAULT);
}
/*
* Function find_matching_account()
* try to find matching account either by sso email or username/password
* @param none
* @Return none
*/	
function find_matching_account($email = '', $username = '', $secretword = '') {
	global $targetdb_config;
	
	// Get list of active tools using secure parameters
	$whereCaluse = [
		'query' => 'enabled = ?', 
		'queryParams' => [1], 
		'queryParamsType' => 'i'
	];
	
	$_data_sites = app_sites_data(null, $whereCaluse);

	// Go through each tool and try to find a match
	foreach ($_data_sites as $_site_id => $_site_data) {
		// Get the correct database configuration
		$db_config_array = $targetdb_config[$_site_data['db_name']];

		// Connect using secure Database class
		$DB_target_SECURE = new Database(
			$db_config_array['DB_HOST'],
			$db_config_array['DB_USERNAME'],
			$db_config_array['DB_PASSWORD'],
			$_site_data['db_name'],
			$db_config_array['DB_PORT']
		);
		
		if ($email != '') {
			// Get user by email
			$query = "
				SELECT *
				FROM users
				WHERE email = ?
			";
			
			$params = [$email];
			$paramTypes = "s";

			$result = $DB_target_SECURE->query($query, $params, $paramTypes);
				
			if ($result->getAffectedRows() < 1) {
				continue; // Account not found, move on to next site
			}
				
			$_user_data = $result->findOne();
				
			// Check if account is enabled
			if (isset($_user_data['enabled'])) {
				if ($_user_data['enabled'] != 1) {
					continue; // Account disabled, move on to next site
				}
			} else {
				if ($_user_data['account_status'] != 1) {
					continue; // Account disabled, move on to next site
				}
			}
				
			// Create account with this site user data on single login
			return add_new_user(
				$_user_data['firstname'],
				$_user_data['lastname'],
				$_user_data['username'],
				$_user_data['secretword'],
				$_user_data['email'],
				$_user_data['phone']
			);
		} else {
			// Get user by username
			$query = "
				SELECT *
				FROM users
				WHERE username = ?
			";
			
			$params = [$username];
			$paramTypes = "s";

			$result = $DB_target_SECURE->query($query, $params, $paramTypes);
				
			if ($result->getAffectedRows() < 1) {
				continue; // Account not found, move on to next site
			}
				
			$_user_data = $result->findOne();

			// Check password match
			if (isset($_user_data['secretword'])) {
				if ($_user_data['secretword'] != $secretword) {
					continue; // Password doesn't match, move on to next site
				}
				$_secretword = $_user_data['secretword'];
			} else {
				if ($_user_data['password'] != $secretword) {
					continue; // Password doesn't match, move on to next site
				}
				$_secretword = $_user_data['password'];
			}

				// Check if account is enabled
				if (isset($_user_data['enabled'])) {
					if ($_user_data['enabled'] != 1) {
						continue; // Account disabled, move on to next site
					}
				} else {
					if ($_user_data['account_status'] != 1) {
						continue; // Account disabled, move on to next site
					}
				}
				
				// Handle firstname/lastname variations
				$_firstname = isset($_user_data['firstname']) ? $_user_data['firstname'] : $_user_data['fname'];
				$_lastname = isset($_user_data['lastname']) ? $_user_data['lastname'] : $_user_data['lname'];
				
				// Create account with this site user data on single login
				return add_new_user(
					$_firstname,
					$_lastname,
					$_user_data['username'],
					$_secretword,
					$_user_data['email'],
					$_user_data['phone']
				);
		}
	}
	return false; // No match found
}
/**
 * return random generated CSRF token
 * @param int 
 * @return string
 */
function create_csrf_token()
{
	#generate new random token
	if (function_exists('random_bytes')) {
		$token = bin2hex(random_bytes(32));
	} elseif (function_exists('openssl_random_pseudo_bytes')) {
		$token = bin2hex(openssl_random_pseudo_bytes(32));
	} else {
		$token = hash('sha256', uniqid((string)mt_rand(), true));
	}
	
	#store token into session and keep a short pool for multi-tab support
	if (!isset($_SESSION['csrf_tokens']) || !is_array($_SESSION['csrf_tokens'])) {
		$_SESSION['csrf_tokens'] = array();
	}

	$_SESSION['csrf_tokens'][] = $token;

	#Keep token pool bounded to limit session growth.
	if (count($_SESSION['csrf_tokens']) > 20) {
		$_SESSION['csrf_tokens'] = array_slice($_SESSION['csrf_tokens'], -20);
	}

	#Backwards-compatible single token reference used by existing templates.
	$_SESSION['csrf_token'] = $token;

	return $token;
}
/**
 * return validate CSRF token against session
 * @param int 
 * @return mixed info | false
 */
function validate_csrf_token($token, $consume = true)
{
	if (!isset($_SESSION['csrf_token']) || !is_string($token)) {
		if (!isset($_SESSION['csrf_tokens']) || !is_string($token)) {
			return false;
		}
	}

	$valid = false;

	if (isset($_SESSION['csrf_tokens']) && is_array($_SESSION['csrf_tokens'])) {
		foreach ($_SESSION['csrf_tokens'] as $idx => $storedToken) {
			if (!is_string($storedToken)) {
				continue;
			}

			$matches = function_exists('hash_equals')
				? hash_equals($storedToken, $token)
				: ($storedToken === $token);

			if ($matches) {
				if ($consume) {
					unset($_SESSION['csrf_tokens'][$idx]);
					$_SESSION['csrf_tokens'] = array_values($_SESSION['csrf_tokens']);
				}
				$valid = true;
				break;
			}
		}
	}

	if ($valid) {
		return true;
	}

	#Backwards compatibility path for legacy single-token session state.
	if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
		return false;
	}

	$matches = function_exists('hash_equals')
		? hash_equals($_SESSION['csrf_token'], $token)
		: ($_SESSION['csrf_token'] === $token);

	if ($matches) {
		if ($consume) {
			unset($_SESSION['csrf_token']);
		}
		return true;
	}

	return false;
}
?>