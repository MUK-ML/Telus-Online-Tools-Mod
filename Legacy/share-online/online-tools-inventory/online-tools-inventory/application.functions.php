<?php
/**
* @version $Id: application.functions.php 62 2015-10-07 20:27:50Z x119808 $
* @package AppName
* @subpackage	Local Functions
* @author	Alexander Guevara
3* Application specific functions
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* HTML functions
*/
/**
* Menu builder function, parentId 0 is the root
*/
function app_html_build_menu( ){
	global $Session; 	
	#
	$_menu_data = app_html_get_menu( (int)$Session->user['U_GROUP_ID'],(int)$Session->user['U_USER_ID'] );
	#
	$_html = array();
	$_added = array();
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
				if( count( (array)$_menu_data['parents'][$_module_id] ) ){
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
	return implode('',$_html );	
}
/**
*
*/
function app_html_get_menu($groupId,$userId,$selectable=false,$all_data=false){
	global $DB_SECURE,$DB_old;	
	$modules = array();
	$access = array();
	#
	$menuData = array(
		'items' => array(),
		'parents' => array()
	);	
	$group = app_groups_data($groupId);	
	if( sizeof($group) ){
		$query = "SELECT module_id, group_id, access FROM " . DB_TBL_GROUPS_MODULES;
		$params = [];
		$paramTypes = "";

		if (!((int)$userId === 1 || (int)$groupId === 1)) {
			$query .= " WHERE group_id = ?";
			$params[] = (int)$groupId;
			$paramTypes = "i";
		}

		$result = $DB_SECURE->query($query, $params, $paramTypes);
		$rows = $result->findAll();

		foreach ($rows as $data) {
			$modules[] = $data['module_id'];
			$access[] = $data['access'];
		}
		
		# want all data to be retrieved? 
		if( !$all_data ){
			$query = "SELECT * FROM " . DB_TBL_MODULES;
			$params = [];
			$paramTypes = "";

			if((int)$userId === 1 || (int)$groupId === 1) {
				$query .= " WHERE enabled = ? AND show_on_menu = ?";
				$params = array_merge($params, [1, 1]);
				$paramTypes = "ii";
			} else {
				$query .= " WHERE enabled = ? AND show_on_menu = ? AND ";
				$params = array_merge($params, [1, 1]);
				$paramTypes = "ii";

				// Adding the IN Clause
				$inClauseArray = $DB_old->sql_in_set('module_id', $modules);
				$query .= $inClauseArray['query'];
				$params = array_merge($params, $inClauseArray['queryParams']);
				$paramTypes .= $inClauseArray['queryParamsType'];
			}
			$query .= " ORDER BY parent_id, show_order";

			$qry = $DB_SECURE->query($query, $params, $paramTypes);

		}else{
			$query = "SELECT * FROM " . DB_TBL_MODULES . " ORDER BY parent_id, show_order";
			$qry = $DB_SECURE->query($query);	
		}
		$rows = $qry->findAll();
		foreach($rows as $data){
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
function app_users_data($_id=null,$_sql_where=[],$_sql_group='',$_sql_sort='fullname',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	$_fields = 'u.user_id, u.group_id, u.firstname, u.lastname, u.enabled, u.email, u.admin_access, u.last_activity,u.last_real_activity,u.preferences, CONCAT(firstname," ",lastname) as fullname,u.total_devices, u.notifications, g.name as group_name';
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
			'WHERE'			=> "user_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(user_id) AS total';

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
		foreach($rows as $_row){
			$_data[ (int)$_row['user_id'] ] = $_row;
		}
	}
	return $_data;
}
/**
 * Gets models information
 * 
 * @param int model id
 * @return mixed db data | false
 */
function app_models_data($_id=null,$_sql_where=[],$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	$_fields = 'm.model_id,model_number as modelname,m.codename,m.commercial_name,m.date_added,m.total_assets
	,v.vendor_id,v.vendor_name,t.type_id,t.type_name,tc.tech_id,tc.tech_name,c.carrier_id,c.carrier_name,r.release_id,r.release_name';
	$_table = array('models' => 'm');
	$_join = array(
		array(
			'FROM'=> array( 'info_vendors' => 'v' ),
			'ON'	=> 'm.vendor_id=v.vendor_id'
		),
		array(
			'FROM'=> array( 'info_devices_types' => 't' ),
			'ON'	=> 'm.type_id=t.type_id'
		),
		array(
			'FROM'=> array( 'info_technology_type' => 'tc' ),
			'ON'	=> 'm.tech_id=tc.tech_id'
		),
		array(
			'FROM'=> array( 'info_carriers' => 'c' ),
			'ON'	=> 'm.carrier_id=c.carrier_id'
		),
		array(
			'FROM'=> array( 'info_releases' => 'r' ),
			'ON'	=> 'm.release_id=r.release_id'
		)
	);	
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		if( $_id ){
			$_sql_array = array(
				'SELECT'		=> $_fields,
				'FROM'			=> $_table,
				'LEFT_JOIN'	=> $_join,
				'WHERE'			=> "model_id = ?"
			);
			$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
			$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
			$queryParams = [(int)$_id];
			$queryParamsType = 'i';

			$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
			$_data = $_result->findOne();
		}
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(model_id) AS total';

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
		foreach($rows as $_row){
			$_data[ (int)$_row['model_id'] ] = $_row;
		}
	}
	return $_data;
}
/**
 * Gets Software Release information
 * 
 * @param int model id
 * @return mixed db data | false
 */
function app_software_release_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='software_release',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	$_fields = 'DISTINCT(a.`software_release`) AS software_release';
	$_table = array('models' => 'm');
	$_join = array(
		array(
			'FROM'=> array( 'assets' => 'a' ),
			'ON'	=> 'a.model_id=m.model_id'
		)
	);	
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	$_sql_array = array(
		'SELECT'		=> $_fields,
		'FROM'			=> $_table,
		'LEFT_JOIN'	=> $_join,
		'WHERE'			=> 'm.model_id=?',
		'GROUP_BY'	=> $_sql_group,
		'ORDER_BY'	=> $_sql_sort
	);

	$queryParams = [(int)$_id];
	$queryParamsType = 'i';
	
	$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);			
	$query = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
	$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
	$rows = $_result->findAll();
	foreach($rows as $_row){
		if ($_row['software_release'] != '') {
			$_data[$_row['software_release'] ] = $_row;
		}
	}
	return $_data;
}
/**
 * Gets assets information
 * 
 * @param int model id
 * @return mixed db data | false
 */
function app_assets_data($_id=null,$_sql_where=[],$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0,$_extra_fields='' ){
	global $DB_SECURE,$DB_old;
	
	#
	$_data = false;
	$_fields = 'a.asset_id,a.asset_number,m.model_id,a.status_name,a.date_last_given_out,a.date_expected_return,a.latest_business_case,a.comments
		,a.software_release,a.unlocked
		,model_number as modelname,m.codename,m.commercial_name,m.date_added
		,v.vendor_id,v.vendor_name
		,t.type_id,t.type_name
		,tc.tech_id,tc.tech_name
		,c.carrier_id,c.carrier_name
		,r.release_id,r.release_name
		,s.special_inventory_id,s.special_inventory_name,s.manager
		,u.user_id,u.email,CONCAT(u.firstname,\' \',u.lastname) as fullname, u.firstname, u.notifications'
		.( (!empty($_extra_fields)?','.$_extra_fields:'' ) );
	$_table = array('assets' => 'a');
	$_join = array(
		array(
			'FROM'=> array( 'models' => 'm' ),
			'ON'	=> 'a.model_id=m.model_id'
		),
		array(
			'FROM'=> array( 'info_vendors' => 'v' ),
			'ON'	=> 'm.vendor_id=v.vendor_id'
		),
		array(
			'FROM'=> array( 'info_devices_types' => 't' ),
			'ON'	=> 'm.type_id=t.type_id'
		),
		array(
			'FROM'=> array( 'info_technology_type' => 'tc' ),
			'ON'	=> 'm.tech_id=tc.tech_id'
		),
		array(
			'FROM'=> array( 'info_carriers' => 'c' ),
			'ON'	=> 'm.carrier_id=c.carrier_id'
		),
		array(
			'FROM'=> array( 'info_releases' => 'r' ),
			'ON'	=> 'm.release_id=r.release_id'
		),
		array(
			'FROM'=> array( 'special_inventory' => 's' ),
			'ON'	=> 'a.special_inventory_id=s.special_inventory_id'
		),
		array(
			'FROM'=> array( 'users' => 'u' ),
			'ON'	=> 'a.latest_user_id=u.user_id'
		)
	);	
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		if( $_id ){
			$_sql_array = array(
				'SELECT'		=> $_fields,
				'FROM'			=> $_table,
				'LEFT_JOIN'	=> $_join,
				'WHERE'			=> "asset_id = ?"
			);
			$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
			$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
			$queryParams = [(int)$_id];
			$queryParamsType = 'i';
			$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
			$_data = $_result->findOne();
		}
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		
		$_fields = 'COUNT(asset_id) AS total';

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
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);

		if( !empty( $_sql_group ) ){
			$_total = $_result->getAffectedRows();	
		}else{
			$_data = $_result->findOne();
			$_total = (int) $_data['total'];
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

		//we convert double quote html entity back to original character for string match in sql queries
		$_result = $DB_SECURE->query($query, str_replace("&quot;",'"',sanitize_input($queryParams)), $queryParamsType);
		$rows = $_result->findAll();

		foreach($rows as $_row) {
			$_data[ (int)$_row['asset_id'] ] = $_row;
		}
	}
	return $_data;
}
/**
 * Gets vendors information
 * 
 * @param int vendor id
 * @return mixed db data | false
 */
function app_vendors_data($_id = null, $_sql_where = [], $_sql_group = '', $_sql_sort = 'vendor_name', $_sql_limit = 0, $_sql_offset = 0, $_cache_ttl = 0, $_fields = '', $_field_id = 'vendor_id') {
	global $DB_old, $DB_SECURE;

	$_data = false;

	// Define default fields if not provided
	if (!empty($_fields)) {
		$_fields = $_fields;
	} else {
		$_fields = "v.vendor_id, v.vendor_name";
	}

	$_table = array('info_vendors' => 'v');
	$_join = array(); // No joins by default
	$_cache_ttl = !empty($_sql_where) ? 0 : $_cache_ttl;

	if ((int)$_id > 0) {
		// Fetch a single vendor by ID
		$_sql_array = array(
			'SELECT'    => $_fields,
			'FROM'      => $_table,
			'WHERE'     => "v.vendor_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);

		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	} elseif ((int)$_id < 0) {
		// Fetch the total number of rows (count)
		$_fields = 'COUNT(v.vendor_id) AS total';

		if (is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];
		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT'    => $_fields,
			'FROM'      => $_table,
			'LEFT_JOIN' => $_join,
			'WHERE'     => $query,
			'GROUP_BY'  => $_sql_group
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$_result = $DB_SECURE->query($_sql, $queryParams, $queryParamsType);

		if (!empty($_sql_group)) {
			$_total = (int)$DB_SECURE->getAffectedRows();
		} else {
			$_row = $_result->findOne();
			$_total = (int)$_row['total'];
		}

		return $_total;
	} else {
		// Fetch multiple vendors
		if (is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];
		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT'    => $_fields,
			'FROM'      => $_table,
			'LEFT_JOIN' => $_join,
			'WHERE'     => $query,
			'GROUP_BY'  => $_sql_group,
			'ORDER_BY'  => $_sql_sort
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, $_cache_ttl);
		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $_result->findAll();

		foreach ($rows as $row) {
			$_data[(int)$row[(string)$_field_id]] = $row;
		}
	}

	return $_data;
}
/**
 * Gets special inventory information
 * 
 * @param int special inventory id
 * @return mixed db data | false
 */
function app_special_inventory_data($_id = null, $_sql_where = [], $_sql_group = '', $_sql_sort = 'special_inventory_name', $_sql_limit = 0, $_sql_offset = 0, $_cache_ttl = 0, $_fields = '', $_field_id = 'special_inventory_id') {
	global $DB_old, $DB_SECURE;

	$_data = false;

	// Define default fields if not provided
	if (!empty($_fields)) {
		$_fields = $_fields;
	} else {
		$_fields = "s.special_inventory_id, s.special_inventory_name, s.manager";
	}

	$_table = array('special_inventory' => 's');
	$_join = array(); // No joins by default
	$_cache_ttl = !empty($_sql_where) ? 0 : $_cache_ttl;

	if ((int)$_id > 0) {
		// Fetch a single special inventory item by ID
		$_sql_array = array(
			'SELECT'	=> $_fields,
			'FROM'		=> $_table,
			'WHERE'		=> "s.special_inventory_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);

		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	} elseif ((int)$_id < 0) {
		// Fetch the total number of rows (count)
		$_fields = 'COUNT(s.special_inventory_id) AS total';

		if (is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];
		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT'	=> $_fields,
			'FROM'		=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'		=> $query,
			'GROUP_BY'	=> $_sql_group
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$_result = $DB_SECURE->query($_sql, $queryParams, $queryParamsType);

		if (!empty($_sql_group)) {
			$_total = (int)$DB_SECURE->getAffectedRows();
		} else {
			$_row = $_result->findOne();
			$_total = (int)$_row['total'];
		}

		return $_total;
	} else {
		// Fetch multiple special inventory items
		if (is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];
		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT'	=> $_fields,
			'FROM'		=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'		=> $query,
			'GROUP_BY'	=> $_sql_group,
			'ORDER_BY'	=> $_sql_sort
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, $_cache_ttl);
		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $_result->findAll();

		foreach ($rows as $row) {
			$_data[(int)$row[(string)$_field_id]] = $row;
		}
	}

	return $_data;
}
/**
 * Gets Special Inventory information (with all assigned users)
 * 
 * @param int 
 * @return mixed db data | false
 */
function app_special_inventory_extra_data($_id = null, $_sql_where = [], $_sql_group = '', $_sql_sort = '', $_sql_limit = 0, $_sql_offset = 0, $_cache_ttl = 0) {
	global $DB_old, $DB_SECURE;

	$_data = false;

	// Define default fields
	$_fields = "si.`special_inventory_id`, si.`special_inventory_name`, 
				GROUP_CONCAT(CONCAT(u.`firstname`, ' ', u.`lastname`) SEPARATOR ', ') AS manager, 
				GROUP_CONCAT(u.user_id) AS manager_id, 
				(SELECT COUNT(*) FROM assets WHERE si.special_inventory_id = assets.`special_inventory_id`) AS asset_count";

	$_table = array('special_inventory' => 'si');
	$_join = array(
		array(
			'FROM' => array('users_references' => 'ur'),
			'ON' => 'si.special_inventory_id = ur.related_id'
		),
		array(
			'FROM' => array('users' => 'u'),
			'ON' => 'u.user_id = ur.user_id AND u.enabled = 1'
		)
	);

	$_cache_ttl = !empty($_sql_where) ? 0 : $_cache_ttl;
	$_sql_group = 'si.`special_inventory_id`';

	if ((int)$_id > 0) {
		// Fetch a single special inventory item by ID
		$_sql_array = array(
			'SELECT' => $_fields,
			'FROM' => $_table,
			'LEFT_JOIN' => $_join,
			'WHERE' => "si.special_inventory_id = ?",
			'GROUP_BY' => $_sql_group
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);

		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	} elseif ((int)$_id < 0) {
		// Fetch the total number of rows (count)
		$_fields = 'COUNT(si.`special_inventory_id`) AS total';

		if (is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];
		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT' => $_fields,
			'FROM' => $_table,
			'LEFT_JOIN' => $_join,
			'WHERE' => $query,
			'GROUP_BY' => $_sql_group
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$_result = $DB_SECURE->query($_sql, $queryParams, $queryParamsType);

		if (!empty($_sql_group)) {
			$_total = (int)$DB_SECURE->getAffectedRows();
		} else {
			$_row = $_result->findOne();
			$_total = (int)$_row['total'];
		}

		return $_total;
	} else {
		// Fetch multiple special inventory items
		if (is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];
		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT' => $_fields,
			'FROM' => $_table,
			'LEFT_JOIN' => $_join,
			'WHERE' => $query,
			'GROUP_BY' => $_sql_group,
			'ORDER_BY' => $_sql_sort
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, $_cache_ttl);
		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $_result->findAll();

		foreach ($rows as $row) {
			$_data[(int)$row['special_inventory_id']] = $row;
		}
	}

	return $_data;
}
/**
 * Gets technology types information
 * 
 * @param int id
 * @return mixed db data | false
 */
function app_tech_data($_id = null, $_sql_where = [], $_sql_group = '', $_sql_sort = '', $_sql_limit = 0, $_sql_offset = 0, $_cache_ttl = 0) {
	global $DB_old, $DB_SECURE;

	$_data = false;

	// Define default fields
	$_fields = 't.tech_id, t.tech_name, t.custom_order';
	$_table = array('info_technology_type' => 't');
	$_join = array(); // No joins by default
	$_cache_ttl = !empty($_sql_where) ? 0 : $_cache_ttl;

	if ((int)$_id > 0) {
		// Fetch a single tech item by ID
		$_sql_array = array(
			'SELECT' => $_fields,
			'FROM' => $_table,
			'WHERE' => "t.tech_id = ?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);

		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	} elseif ((int)$_id < 0) {
		// Fetch the total number of rows (count)
		$_fields = 'COUNT(t.tech_id) AS total';

		if (is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];
		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT' => $_fields,
			'FROM' => $_table,
			'LEFT_JOIN' => $_join,
			'WHERE' => $query,
			'GROUP_BY' => $_sql_group
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$_result = $DB_SECURE->query($_sql, $queryParams, $queryParamsType);

		if (!empty($_sql_group)) {
			$_total = (int)$DB_SECURE->getAffectedRows();
		} else {
			$_row = $_result->findOne();
			$_total = (int)$_row['total'];
		}

		return $_total;
	} else {
		// Fetch multiple tech items
		if (is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];
		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT' => $_fields,
			'FROM' => $_table,
			'LEFT_JOIN' => $_join,
			'WHERE' => $query,
			'GROUP_BY' => $_sql_group,
			'ORDER_BY' => $_sql_sort
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, $_cache_ttl);
		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $_result->findAll();

		foreach ($rows as $row) {
			$_data[(int)$row['tech_id']] = $row;
		}
	}

	return $_data;
}
/**
 * Gets unit types information
 * 
 * @param int id
 * @return mixed db data | false
 */
function app_device_types_data($_id = null, $_sql_where = [], $_sql_group = '', $_sql_sort = '', $_sql_limit = 0, $_sql_offset = 0, $_cache_ttl = 0) {
	global $DB_old, $DB_SECURE;

	$_data = false;

	// Define default fields
	$_fields = 't.type_id, t.type_name, t.custom_order';
	$_table = array('info_devices_types' => 't');
	$_join = array(); // No joins by default
	$_cache_ttl = !empty($_sql_where) ? 0 : $_cache_ttl;

	if ((int)$_id > 0) {
		// Fetch a single device type by ID
		$_sql_array = array(
			'SELECT' => $_fields,
			'FROM' => $_table,
			'WHERE' => "t.type_id = ?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);

		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	} elseif ((int)$_id < 0) {
		// Fetch the total number of rows (count)
		$_fields = 'COUNT(t.type_id) AS total';

		if (is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];
		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT' => $_fields,
			'FROM' => $_table,
			'LEFT_JOIN' => $_join,
			'WHERE' => $query,
			'GROUP_BY' => $_sql_group
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$_result = $DB_SECURE->query($_sql, $queryParams, $queryParamsType);

		if (!empty($_sql_group)) {
			$_total = (int)$DB_SECURE->getAffectedRows();
		} else {
			$_row = $_result->findOne();
			$_total = (int)$_row['total'];
		}

		return $_total;
	} else {
		// Fetch multiple device types
		if (is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];
		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT' => $_fields,
			'FROM' => $_table,
			'LEFT_JOIN' => $_join,
			'WHERE' => $query,
			'GROUP_BY' => $_sql_group,
			'ORDER_BY' => $_sql_sort
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, $_cache_ttl);
		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $_result->findAll();

		foreach ($rows as $row) {
			$_data[(int)$row['type_id']] = $row;
		}
	}

	return $_data;
}
/**
 * Gets carriers information
 * 
 * @param int id
 * @return mixed db data | false
 */
function app_carriers_data($_id = null, $_sql_where = [], $_sql_group = '', $_sql_sort = '', $_sql_limit = 0, $_sql_offset = 0, $_cache_ttl = 0) {
	global $DB_old, $DB_SECURE;

	$_data = false;

	// Define default fields
	$_fields = 'c.carrier_id, c.carrier_name, c.custom_order';
	$_table = array('info_carriers' => 'c');
	$_join = array(); // No joins by default
	$_cache_ttl = !empty($_sql_where) ? 0 : $_cache_ttl;

	if ((int)$_id > 0) {
		// Fetch a single carrier by ID
		$_sql_array = array(
			'SELECT' => $_fields,
			'FROM' => $_table,
			'WHERE' => "c.carrier_id = ?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);

		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	} elseif ((int)$_id < 0) {
		// Fetch the total number of rows (count)
		$_fields = 'COUNT(c.carrier_id) AS total';

		if (is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];
		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT' => $_fields,
			'FROM' => $_table,
			'LEFT_JOIN' => $_join,
			'WHERE' => $query,
			'GROUP_BY' => $_sql_group
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$_result = $DB_SECURE->query($_sql, $queryParams, $queryParamsType);

		if (!empty($_sql_group)) {
			$_total = (int)$DB_SECURE->getAffectedRows();
		} else {
			$_row = $_result->findOne();
			$_total = (int)$_row['total'];
		}

		return $_total;
	} else {
		// Fetch multiple carriers
		if (is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];
		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT' => $_fields,
			'FROM' => $_table,
			'LEFT_JOIN' => $_join,
			'WHERE' => $query,
			'GROUP_BY' => $_sql_group,
			'ORDER_BY' => $_sql_sort
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, $_cache_ttl);
		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $_result->findAll();

		foreach ($rows as $row) {
			$_data[(int)$row['carrier_id']] = $row;
		}
	}

	return $_data;
}
/**
 * Gets releases information
 * 
 * @param int id
 * @return mixed db data | false
 */
function app_releases_data($_id = null, $_sql_where = [], $_sql_group = '', $_sql_sort = '', $_sql_limit = 0, $_sql_offset = 0, $_cache_ttl = 0) {
	global $DB_old, $DB_SECURE;

	$_data = false;

	// Define default fields
	$_fields = 'c.release_id, c.release_name, c.custom_order';
	$_table = array('info_releases' => 'c');
	$_join = array(); // No joins by default
	$_cache_ttl = !empty($_sql_where) ? 0 : $_cache_ttl;

	if ((int)$_id > 0) {
		// Fetch a single release by ID
		$_sql_array = array(
			'SELECT' => $_fields,
			'FROM' => $_table,
			'WHERE' => "c.release_id = ?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);

		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	} elseif ((int)$_id < 0) {
		// Fetch the total number of rows (count)
		$_fields = 'COUNT(c.release_id) AS total';

		if (is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];
		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT' => $_fields,
			'FROM' => $_table,
			'LEFT_JOIN' => $_join,
			'WHERE' => $query,
			'GROUP_BY' => $_sql_group
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$_result = $DB_SECURE->query($_sql, $queryParams, $queryParamsType);

		if (!empty($_sql_group)) {
			$_total = (int)$DB_SECURE->getAffectedRows();
		} else {
			$_row = $_result->findOne();
			$_total = (int)$_row['total'];
		}

		return $_total;
	} else {
		// Fetch multiple releases
		if (is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];
		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT' => $_fields,
			'FROM' => $_table,
			'LEFT_JOIN' => $_join,
			'WHERE' => $query,
			'GROUP_BY' => $_sql_group,
			'ORDER_BY' => $_sql_sort
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit, $_sql_offset, $_cache_ttl);
		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $_result->findAll();

		foreach ($rows as $row) {
			$_data[(int)$row['release_id']] = $row;
		}
	}

	return $_data;
}
/**
*
*/
function app_sql_total_records($_field, $_table, $_sql_where, $_sql_group) {
	global $DB_SECURE, $DB_old;
	
	# Get total count from table
	$_fields = 'COUNT(' . $_field . ') AS total';
	$_table = array($_table => '');
	
	$_sql_array = array(
		'SELECT'    => $_fields,
		'FROM'      => $_table,
		'WHERE'     => $_sql_where,
		'GROUP_BY'  => $_sql_group
	);
	
	$build_select_result = $DB_old->sql_build_array_secure('SELECT', $_table, $_sql_array);
	
	$result = $DB_SECURE->query(
		$build_select_result['query'],
		$build_select_result['queryParams'],
		$build_select_result['queryParamsType']
	);
	
	if (!empty($_sql_group)) {
		$_total = (int)$result->getAffectedRows();
	} else {
		$row = $result->findOne();
		$_total = (int)$row['total'];
	}
	
	return $_total;
}
/**
 * 
 * @param int User ID
 * @param string JSON preferenecs
 * @return array user preferences
 */
function app_users_preferences($_user_id, $_decode = false) {
	global $DB_SECURE;
	
	if ($_user_id > 0 && $_decode == false) {
		$sqlSelect = "
			SELECT preferences 
			FROM " . DB_TBL_USERS . "
			WHERE user_id = ?";
		
		$sqlParams = [
			(int)$_user_id
		];
		$sqlParamsType = "i";
		
		$result = $DB_SECURE->query($sqlSelect, $sqlParams, $sqlParamsType);
		$_row = $result->findOne();
		$_preferences = json_decode($_row['preferences'], true);
	} else {
		$_preferences = json_decode($_decode, true);
	}
	
	$_preferences['language'] = empty($_preferences['language']) ? 'en' : $_preferences['language'];
	$_preferences['results_per_page'] = empty($_preferences['results_per_page']) ? config_load('default_record_limit') : (int)$_preferences['results_per_page'];
	
	if ($_user_id > 0 && $_decode == false) {
		#Get users references
		$sql_query = "
			SELECT related_id 
			FROM " . DB_TBL_USERS_REFERENCES . "
			WHERE ref_type = ? 
			AND user_id = ?
			ORDER BY related_id DESC
			LIMIT 1";
		
		$sqlParams = [
			_REF_INVENTORY_SPECIAL,
			(int)$_user_id
		];
		$sqlParamsType = "si";
		
		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$_user_references = $result->findOne();
		$_preferences['special_inventory'] = (int)$_user_references['related_id'];
		unset($_user_references);
	}
	
	return $_preferences;
}
/**
 * Gets groups information
 * 
 * @param int Group ID
 * @return mixed Group info | false
 */
function app_groups_data( $_id=null,$all=false,$sql_where=[],$sql_group='',$sql_sort='',$sql_limit=0,$sql_offset=0,$cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#	
	$data = false;
	$fields = 'g.group_id,g.name as group_name,g.editable,g.color,g.admin_access';
	$table = array(DB_TBL_GROUPS => 'g');
	$cache_ttl = !empty( $sql_where )?0:$cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'WHERE'			=> "group_id=?"
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);

		$query = $DB_old->sql_query_limit($sql, $sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$data = $result->findOne();
	}else{
		if (is_array($sql_where)) {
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
			'GROUP_BY'	=> '',
			'ORDER_BY'	=> $sql_sort
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);
		$query = $DB_old->sql_query_limit($sql, $sql_limit, $sql_offset, $cache_ttl);

		$result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $result->findAll();

		foreach ($rows as $row) {
			$data[(int)$row['group_id']] = string_unclean_value($row);
		}		
	}

	return $data;
}
/**
 * Gets status information
 * 
 * @return mixed info | false
 */
function app_status_data( $_id=null,$all=false,$sql_where='',$sql_group='',$sql_sort='',$sql_limit=0,$sql_offset=0,$cache_ttl=0 ){
	$_data = array(
		'DEFECTIVE' => 'DEFECTIVE',
		'DISPOSED' => 'DISPOSED',
		'IN STORAGE' => 'IN STORAGE',
		'MISSING' => 'MISSING',
		'RETURNED TO VENDOR' => 'RETURNED TO VENDOR',
		'SIGNED OUT' => 'SIGNED OUT',
		'TRANSFERRED' => 'TRANSFERRED'
	);	
	return $_data;
}
/**
 * Gets requests information
 * 
 * @param int 
 * @return mixed db data | false
 */
function app_requests_data($_id=null,$_sql_where=[],$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	$_fields = '
		 rq.request_id,rq.quantity,rq.date_request,rq.date_expected_return,rq.business_case,rq.comments,rq.request_status,rq.software_release
		,m.model_id,model_number as modelname,m.codename,m.commercial_name,m.date_added
		,v.vendor_id,v.vendor_name
		,t.type_id,t.type_name
		,tc.tech_id,tc.tech_name
		,c.carrier_id,c.carrier_name
		,r.release_id,r.release_name
		,u.user_id,u.email,CONCAT(u.firstname,\' \',u.lastname) as fullname
	';
	$_table = array('requests' => 'rq');
	$_join = array(
		array(
			'FROM'=> array( 'models' => 'm' ),
			'ON'	=> 'rq.model_id=m.model_id'
		),
		array(
			'FROM'=> array( 'info_vendors' => 'v' ),
			'ON'	=> 'm.vendor_id=v.vendor_id'
		),
		array(
			'FROM'=> array( 'info_devices_types' => 't' ),
			'ON'	=> 'm.type_id=t.type_id'
		),
		array(
			'FROM'=> array( 'info_technology_type' => 'tc' ),
			'ON'	=> 'm.tech_id=tc.tech_id'
		),
		array(
			'FROM'=> array( 'info_carriers' => 'c' ),
			'ON'	=> 'm.carrier_id=c.carrier_id'
		),
		array(
			'FROM'=> array( 'info_releases' => 'r' ),
			'ON'	=> 'm.release_id=r.release_id'
		),
		array(
			'FROM'=> array( 'users' => 'u' ),
			'ON'	=> 'rq.user_id=u.user_id'
		)
	);	
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		if( $_id ){
			$_sql_array = array(
				'SELECT'		=> $_fields,
				'FROM'			=> $_table,
				'LEFT_JOIN'	=> $_join,
				'WHERE'			=> "request_id=?"
			);
			$sql = $DB_old->sql_build_query('SELECT', $_sql_array);

			$query = $DB_old->sql_query_limit($sql, $_sql_limit);
			$queryParams = [(int)$_id];
			$queryParamsType = 'i';

			$result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
			$_data = $result->findOne();
		}
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(request_id) AS total';

		if (is_array($_sql_where)) {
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
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);	
		$result = $DB_SECURE->query($_sql, $queryParams, $queryParamsType);

		if (!empty($sql_group)) {
			$total = (int)$DB_SECURE->getAffectedRows();
		} else {
			$row = $result->findOne();
			$total = (int)$row['total'];
		}

		return $total;	
	}else{
		if (is_array($_sql_where)) {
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
		$sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit($sql, $_sql_limit, $_sql_offset, $_cache_ttl);
		$result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$rows = $result->findAll();

		foreach($rows as $_row){
			$_data[ (int)$_row['request_id'] ] = $_row;
		}
	}
	return $_data;
}
/**
 * Gets overdue devices information
 * 
 * @param int 
 * @return mixed db data | false
 */
function app_overdue_data($_id=null,$_sql_where=['query' => '', 'queryParams' => [], 'queryParamsType' => ''],$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	$_fields = '
		a.asset_id,
		a.asset_number,
		a.model_id,
		a.date_last_given_out,
		a.date_expected_return,
		a.comments,
		a.date_last_updated,
		a.latest_business_case,
		a.last_reminder_date,
		u.user_id,
		u.firstname,
		u.lastname,
		u.email,
		v.vendor_name,
		m.model_number,
		si.special_inventory_name
	';

	
	if(!is_array($_sql_where)) {
		$_sql_where = ['query' => '', 'queryParams' => [], 'queryParamsType' => ''];
	}
	
	#append with custom where conditions
	$_sql_where['query'] .= (!empty($_sql_where['query'])? ' AND ' : '') . "a.status_name=? AND (a.date_expected_return IS NULL OR DATE(NOW()) > a.date_expected_return)";
	$_sql_where['queryParams'][] = 'SIGNED OUT';
	$_sql_where['queryParamsType'] .= 's';
	
	#standard sort or custom sort
	if ($_sql_sort == '') {
		$_sql_sort = "u.firstname, u.lastname, v.vendor_name, m.model_number";
	}	
	
	$_table = array('assets' => 'a');
	$_join = array(
		array(
			'FROM'=> array( 'users' => 'u' ),
			'ON'	=> 'u.user_id = a.latest_user_id '
		),
		array(
			'FROM'=> array( 'models' => 'm' ),
			'ON'	=> 'm.model_id = a.model_id '
		),
		array(
			'FROM'=> array( 'info_vendors' => 'v' ),
			'ON'	=> 'v.vendor_id = m.vendor_id '
		),
		array(
			'FROM'=> array( 'special_inventory' => 'si' ),
			'ON'	=> 'a.special_inventory_id = si.special_inventory_id '
		)
	);	
	$_cache_ttl = !empty( $_sql_where['query'] )?0:$_cache_ttl;
	#
	
	if(($_id > 0 OR $_id == 'no_assignment')){ #want devices under a specific user
		if($_id == 'no_assignment'){
			$_sql_where['query'] .= (!empty($_sql_where['query'])? ' AND ' : '') . 'u.user_id IS NULL';
		} else {
			$_sql_where['query'] .= (!empty($_sql_where['query'])? ' AND ' : '') . 'u.user_id=?';
			$_sql_where['queryParams'][] = $_id;
			$_sql_where['queryParamsType'] .= 'i';
		}

		$_sql_array = array(
			'SELECT'			=> $_fields,
			'FROM'				=> $_table,
			'LEFT_JOIN'		=> $_join,
			'WHERE'				=> $_sql_where['query'],
			'ORDER_BY'		=> $_sql_sort
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$_result = $DB_SECURE->query($q, $_sql_where['queryParams'], $_sql_where['queryParamsType']);
			
		$rows = $_result->findAll();
		foreach($rows as $_row){
			$_data['employee_name'] = $_row['firstname'].' '.$_row['lastname'];
			$_data['email']	= $_row['email'];
			$_data['user_id'] = $_row['user_id'];
			if (!isset($_data['last_reminder_date'])) {
				$_data['last_reminder_date'] = $_row['last_reminder_date'];
			}
			elseif($_data['last_reminder_date'] < $_row['last_reminder_date']) {
				$_data['last_reminder_date'] = $_row['last_reminder_date'];
			}
			$_data['overdue_devices'][$_row['asset_number']] = $_row;
		}
			
		#business case from assets_history_signout
		$_asset_numbers = array_keys($_data['overdue_devices']);
		$placeholders = implode(',', array_fill(0, count($_asset_numbers), '?'));

		$qry = "
			SELECT a.asset_number, a.asset_id, max_signout.business_case, max_signout.history_id, max_signout.user_id
			FROM
				(SELECT * 
				FROM assets_history_signout 
				ORDER BY asset_id, history_id DESC
				) AS max_signout 
			LEFT JOIN assets AS a ON a.asset_id = max_signout.asset_id
			WHERE a.asset_number IN ($placeholders) 
			GROUP BY a.asset_number, a.asset_id, max_signout.business_case, max_signout.history_id, max_signout.user_id";

		$sqlParams = $_asset_numbers;
		$sqlParamsType = str_repeat('s', count($_asset_numbers));

		$result = $DB_SECURE->query($qry, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		foreach($rows as $_bc_data){
			#if asset_number and user_id matches the history data, then save the business_case details
			if (isset($_data['overdue_devices'][$_bc_data['asset_number']]) AND $_bc_data['user_id']==$_data['overdue_devices'][$_bc_data['asset_number']]['user_id']) {
				$_data['overdue_devices'][$_bc_data['asset_number']]['business_case'] = $_bc_data['business_case'];
			}
		}
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(asset_number) AS total';
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'		=> $_join,
			'WHERE'			=> $_sql_where['query'],
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);	
		$_result = $DB_SECURE->query($_sql, $_sql_where['queryParams'], $_sql_where['queryParamsType']);
		if( !empty( $_sql_group ) ){
			$_total = (int) $DB_SECURE->getAffectedRows();	
		}else{
			$_row = $_result->findOne();
			$_total = (int) $_row['total'];
		}	
		return $_total;	
	}else{
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $_sql_where['query'],
			'ORDER_BY'	=> $_sql_sort
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);			
		$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
		$_result = $DB_SECURE->query($q, $_sql_where['queryParams'], $_sql_where['queryParamsType']);
		$rows = $_result->findAll();

		foreach($rows as $_row){
			$_data[$_row['user_id']]['employee_name'] = $_row['firstname'].' '.$_row['lastname'];
			if (!isset($_data[$_row['user_id']]['last_reminder_date'])) {
				$_data[$_row['user_id']]['last_reminder_date'] = $_row['last_reminder_date'];
			}
			elseif($_data[$_row['user_id']]['last_reminder_date'] < $_row['last_reminder_date']) {
				$_data[$_row['user_id']]['last_reminder_date'] = $_row['last_reminder_date'];
			}
			$_data[$_row['user_id']]['overdue_devices'][$_row['asset_number']] = $_row;
		}
	}
	return $_data;
}
/**
* Gets data for tokens (autocomplete)
* @param string tokens to retrieve [eg users, groups,etc]
* @param string data type [csv,json,array]
*/
function app_get_tokens( $tokens,$type='csv' ){
	global $DB;
	#
	$data = array();
	#
	switch( $tokens ){
		case(''):
			$sql_query = $DB->sql_query("");
			#
			while ( $_data = $DB->sql_fetch( $sql_query ) ):
				$data[] = array( $_data['field_name'] );
			endwhile;
		break;
	}
	# Redefine
	$tokens='';
	#
	switch( $type ){
		case('csv'):			
			foreach( $data as $info ){$tokens .= '"'.implode('"*"',$info).'"*';}				
			$_final = explode( '*',$tokens );
			$_final = array_unique($_final);			
			$tokens = preg_replace("/,$/",'',implode(',',$_final));
		break;
	}
	return $tokens;
}
/**
* Format functions
*/
/**
* Formats an ID
*/
function app_format_id( $text,$pad=4 ){
	$text = str_pad($text,$pad,"0",STR_PAD_LEFT);
	return $text;
}
/*
*
*
*/
function app_http_link_structure(){	
	return 'permalink';
}
/**
 * Returns a string with a condition to pass to a query
 * 
 * @author	Alexander Guevara (Alexander.Guevara@telus.com) 
 * @param string term to search
 * @param array set of database fields to search in
 * @param string seprator condition
 * @return string Query condition
 */
function app_sql_quick_search( $terms,$fields,$explode=',' ){
	global $vars,$DB;
	#
	$terms = urldecode( trim($terms) );
	if( strtolower($terms) === 'type your search term' ) return false;
	$query = false;
	$queries = explode($explode,$terms);
	if( !empty($terms) && sizeof($fields) ){		
		foreach( $fields as $field ){			
			foreach ( $queries as $terms ){
				$terms = trim($terms);
				if( !empty($terms) )
					$query .= $field." LIKE '%".$DB->real_escape_string($terms)."%' OR ";
			}
		}		
		$query = preg_replace('/ OR $/','',$query);
		$query = '('.$query.')';
		#Reset page number
		if( http_get_var( _Q_VAR_SEARCH ) )
			$vars[_Q_VAR_PAGE] = 0;
		#Set search always to true if we are executing a search
		http_set_var('dosearch','true');
	}else{
		return false;
	}
	return $query;
}
/**
*
*/
function app_html_extra_message( $data=array(),$prefix=null,$title='Details',$title_tag='h1',$spacer='<br />' ){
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
function app_order_icon( $index,$fields,$default=false,$order=false ){
	#
	if ( preg_match( '/[0-9]+/', http_get_var(_Q_VAR_ORDER ),$regs ) ) {
		$lc_field = $regs[0];
	}	
	if ( preg_match( '/[a-zA-Z]+/', http_get_var(_Q_VAR_ORDER ),$regs ) ) {
		$lc_order = $regs[0];
	}
	#
	$ret_class = '';
	if( (int)$lc_field===(int)$index ){
		if ( strtolower(trim($lc_order)) === 'asc' ){
			$ret_class = 'asc';
		}else{
			$ret_class = 'desc';
		}
	}
	#no class, make the default
	if( $default && !$lc_field ){
		if ( $default==$index ){
			$ret_class = ( strtolower($order)==SQL_DESC )?'desc':'asc';
		}
	}
	
	return $ret_class;
}
/*
* write CSV lines
* echo the input array as csv data maintaining consistency with most CSV implementations
* - uses double-quotes as enclosure when necessary
* - uses double double-quotes to escape double-quotes 
* - uses CRLF as a line separator
*/
function echocsv($fields)
{
    $separator = '';
    foreach ($fields as $field) {
        if (preg_match('/\\r|\\n|,|"/', $field)) {
            $field = '"' . str_replace('"', '""', $field) . '"';
        }
        echo $separator . $field;
        $separator = ',';
    }
    echo "\r\n";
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
/*
* Function send_db_mails()
* retrieve un-sent emails from db mail table and push via mailer script
* @Return 
*/
function send_db_mails(){
	// Use internal address to avoid Host-header SSRF
	$url = 'http://127.0.0.1:8080/inventory/mailer/inventory_mailer.php';
	 //$url = 'http://host.docker.internal:8094/mailer/inventory_mailer.php';
	 
	// Initialize a CURL session.
	$newCurl = curl_init();
	 
	//grab URL and pass it to the variable.
	curl_setopt($newCurl, CURLOPT_URL, $url);

	// Pass current session cookie so inventory_mailer.php can verify auth
	// Admin context takes priority; fall back to front-end session
	$_mailerCookieName = !empty($_COOKIE['INVENTORY_ADMIN']) ? 'INVENTORY_ADMIN' : 'INVENTORY_PUBLIC';
	if (!empty($_COOKIE[$_mailerCookieName])) {
		curl_setopt($newCurl, CURLOPT_COOKIE, $_mailerCookieName.'='.rawurlencode($_COOKIE[$_mailerCookieName]));
	}
	unset($_mailerCookieName);

	// Return Page contents.
	curl_setopt($newCurl, CURLOPT_RETURNTRANSFER, true);
	 
	$output = curl_exec($newCurl);
}
/**
 * return random generated CSRF token
 * @param int 
 * @return string
 */
function create_csrf_token()
{
	#generate cryptographically secure random token
	$token = bin2hex(random_bytes(32));
	
	#store token into session
	$_SESSION['csrf_token'] = $token;

	return $token;
}
/**
 * return validate CSRF token against session
 * @param int 
 * @return mixed info | false
 */
function validate_csrf_token($token)
{
	return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}
?>