<?
/**
* @version $Id: application.functions.php 471 2023-02-03 02:01:01Z x119808 $
* @package AppName
* @subpackage	Local Functions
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

	$modules = [];
	$access = [];
	$menuData = [
		'items' => [],
		'parents' => []
	];    

	$group = app_groups_data($groupId);    
	
	if (!empty($group)) {
		$sql_query1 = "
			SELECT module_id, group_id, access 
			FROM " . DB_TBL_GROUPS_MODULES;
		
		$sqlParams1 = [];
		$sqlParamsType1 = "";
		
		if (!((int)$userId === 1 || (int)$groupId === 1)) {
			$sql_query1 .= " WHERE group_id = ?";
			$sqlParams1[] = (int)$groupId;
			$sqlParamsType1 = "i";
		}

		$result1 = $DB_SECURE->query($sql_query1, $sqlParams1, $sqlParamsType1);
		$rows1 = $result1->findAll();
		
		foreach ($rows1 as $data) {
			$modules[] = (int)$data['module_id'];
			$access[] = (int)$data['access'];
		}

		if (!$all_data) {
			$conditions = ["enabled = 1", "show_on_menu = 1"];
			
			if ($selectable) {
				$conditions[] = "selectable = 1";
			}
			
			if (!((int)$userId === 1 || (int)$groupId === 1)) {
				$placeholders = implode(',', array_fill(0, count($modules), '?'));
				$conditions[] = "module_id IN ($placeholders)";
				$sqlParams2 = $modules;
				$sqlParamsType2 = str_repeat('i', count($modules));
			} else {
				$sqlParams2 = [];
				$sqlParamsType2 = "";
			}
			
			$sql_query2 = "
				SELECT * 
				FROM " . DB_TBL_MODULES . "
				WHERE " . implode(' AND ', $conditions) . "
				ORDER BY parent_id, show_order";
			
		} else {
			$sql_query2 = "
				SELECT * 
				FROM " . DB_TBL_MODULES . "
				ORDER BY parent_id, show_order";
			
			$sqlParams2 = [];
			$sqlParamsType2 = "";
		}

		$result2 = $DB_SECURE->query($sql_query2, $sqlParams2, $sqlParamsType2);
		$rows2 = $result2->findAll();
		
		foreach ($rows2 as $data) {
			$menuData['items'][$data['module_id']] = [
				'module_id' => (int)$data['module_id'],
				'parent_id' => (int)$data['parent_id'],
				'name' => htmlspecialchars($data['name'], ENT_QUOTES, 'UTF-8'),
				// Add other fields as needed, with appropriate type casting
			];
			$menuData['parents'][$data['parent_id']][] = (int)$data['module_id'];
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
	global $DB_SECURE,$DB_old;

	$_data = false;
	if( !empty( $_fields ) ){
		$_fields = $_fields;
	}else{
		$_fields = "u.user_id,u.group_id, u.firstname, u.lastname, u.enabled, u.email, u.admin_access, u.last_activity,u.last_real_activity, u.preferences, CONCAT(firstname,' ',lastname) as fullname,u.stakeholder_id,u.company,u.role,g.name as group_name, JSON_FAST(g.preferences,'show_all') as show_all, ur.related_id AS vendor_id, JSON_FAST(u.preferences,'access') as access, (SELECT GROUP_CONCAT(sl.label_name) FROM projects_stakeholders_labels sl WHERE sl.label_id = u.stakeholder_id OR u.stakeholder_id LIKE CONCAT(sl.label_id,',%') OR u.stakeholder_id LIKE CONCAT('%,',sl.label_id) OR u.stakeholder_id LIKE CONCAT('%,',sl.label_id,',%') ) AS stakeholder_name";
	}
	$_table = array(DB_TBL_USERS => 'u');
	$_join = array(
		array(
			'FROM'=> array( 'groups' => 'g' ),
			'ON'	=> 'u.group_id=g.group_id'
		),
		array(
			'FROM'=> array( 'projects_stakeholders_labels' => 's' ),
			'ON'	=> 's.label_id=u.stakeholder_id'
		),
		array(
			'FROM'=> array( 'users_references' => 'ur' ),
			'ON'	=> 'u.user_id=ur.user_id AND ur.ref_type="VENDOR"'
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
	
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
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

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();
		foreach($rows as $_row){
			$_data[ (int)$_row['user_id'] ] = $_row;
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
function app_users_preferences( $_user_id, $_decode=false, $_get_group = true ){
	global $DB_SECURE;

	if( $_user_id>0 && $_decode==false ){
		$sql = "
			SELECT 
				group_id,
				preferences
			FROM " . DB_TBL_USERS . "
			WHERE user_id = ?";

		$sqlParams = [
			(int)$_user_id
		];
		$sqlParamsType = "i";
		
		$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
		$_row = $result->findOne();
		$_preferences = json_decode($_row['preferences'],true);
	}else{
		$_preferences = json_decode($_decode,true);
	}
	$_preferences['language'] = empty($_preferences['language'])?'en':$_preferences['language'];
	$_preferences['results_per_page'] = empty($_preferences['results_per_page'])?config_load('default_record_limit'):(int)$_preferences['results_per_page'];	
	if( $_user_id>0 && $_decode==false ){
		$sql_query = "
			SELECT related_id
			FROM ". DB_TBL_USERS_REFERENCES ."
			WHERE ref_type=? AND user_id=?
			LIMIT 1";
		$queryParams = [_REF_INVENTORY_SPECIAL, (int)$_user_id];
		$queryParamsType = "si";
		$result = $DB_SECURE->query($sql_query, $queryParams, $queryParamsType);
		$_user_references = $result->findOne();		
		/**
		* Get groups preferences for the user
		*/
		#Get users references
		if( $_get_group )
		{
			$sql_query = "
					SELECT 
							preferences
					FROM groups
					WHERE group_id = ?
					LIMIT 1";

			$sqlParams = [
					(int)$_row['group_id']
			];
			$sqlParamsType = "i";

			$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			$_user_references = $result->findOne();
			$_preferences['group_preferences'] = json_decode( $_user_references['preferences'],true );		 
			unset($_user_references);
		}
	}
	#
	return $_preferences;
}
/**
 * Gets groups information
 * 
 * @param int Group ID
 * @return mixed Group info | false
 */
function app_groups_data( $_id=null,$all=false,$sql_where='',$sql_group='',$sql_sort='',$sql_limit=0,$sql_offset=0,$cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#	
	$data = false;
	$fields = 'g.group_id,g.name as group_name,g.editable,g.color,g.admin_access,g.preferences';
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
		foreach($rows as $row){
			$data[ (int)$row['group_id'] ] = string_unclean_value($row);
		}		
	}
	return $data;
}
/**
 * Gets categories data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_categories_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='category_order',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	$_fields = '*';
	$_table = array('categories' => 'u');
	$_join = array(
		/*array(
			'FROM'=> array( 'table' => 'alias' ),
			'ON'	=> 'field=field'
		)*/
	);		
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "category_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(category_id) AS total';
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
			$_total = (int) $_result->getAffectedRows();	
		}else{
			$_data = $_result->findOne();
			$_total = (int) $_data['total'];
		}
		return $_total;	
	}else{
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $_sql_where,
			'GROUP_BY'	=> $_sql_group,
			'ORDER_BY'	=> $_sql_sort
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);			
		$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
		$_result = $DB_SECURE->query($q);
		$rows = $_result->findAll();
		foreach($rows as $_row){
			$_data[ (int)$_row['category_id'] ] = $_row;
		}
	}
	return $_data;
}
/**
 * Gets categories data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_categories_items_data($_id=null,$_sql_where=[],$_sql_group='',$_sql_sort='category_id,item_order',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	$_fields = 'c.category_id,c.`category_name`,c.`category_order`,c.`properties` AS category_properties,c.`tab`,c.`tab_access`,c.`tab_order` ,i.item_id, i.item_name,i.item_order,i.description AS item_description,i.properties AS item_properties,i.enabled, i.tiers,i.platforms,i.device_categories,i.mandatory,i.data_verification,i.audit_data_verification,i.mr_only';
	$_table = array('categories_items' => 'i');
	$_join = array(
		array(
			'FROM'=> array( 'categories' => 'c' ),
			'ON'	=> 'i.category_id=c.category_id'
		)
	);		
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "item_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(item_id) AS total';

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

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();

		$_data = [];
		foreach($rows as $_row){
			$_data[ (int)$_row['item_id'] ] = $_row;
		}
	}
	return $_data;
}
/**
 * Gets stakeholders data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_stakeholders_items_data($_id=null,$_sql_where=[],$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	$_fields = 'l.label_id,l.label_name,l.preferences,l.is_enabled';
	$_table = array('projects_stakeholders_labels' => 'l');
	$_join = array(
		/*array(
			'FROM'=> array( 'projects_stakeholders' => 's' ),
			'ON'	=> 'l.label_id=s.label_id'
		)*/
	);		
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "label_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(label_id) AS total';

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
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();
		foreach( $rows as $_row) {
			$_data[ (int)$_row['label_id'] ] = $_row;
		}
	}
	return $_data;
}
/**
 * Gets stakeholders projects data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_stakeholders_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	$_fields = 'l.label_id,l.label_name,l.preferences,s.stakeholder_id,s.name,s.email,s.user_id';
	$_table = array('projects_stakeholders_labels' => 'l');
	$_join = array(
		array(
			'FROM'=> array( 'projects_stakeholders' => 's' ),
			'ON'	=> 'l.label_id=s.label_id AND s.project_id='.$_id
		)
	);		
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;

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
	$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
	$rows = $_result->findAll();

	foreach( $rows as $_row) {
		$_data[ (int)$_row['label_id'] ] = $_row;
	}

	return $_data;
}
/**
 * Gets vendors data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_vendors_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='vendor_name',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = 'v.*';
	}
	$_table = array('info_vendors' => 'v');
	$_join = array(
		/*array(
			'FROM'=> array( '' => '' ),
			'ON'	=> '='
		)*/
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "vendor_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(vendor_id) AS total';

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
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();

		foreach( $rows as $_row) {
			$_data[ (int)$_row['vendor_id'] ] = $_row;
		}
	}

	return $_data;
}
/**
 * Gets releases data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_releases_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='custom_order',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = 'r.*';
	}
	$_table = array('info_maintenance_releases' => 'r');
	$_join = array(
		/*array(
			'FROM'=> array( '' => '' ),
			'ON'	=> '='
		)*/
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "release_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(release_id) AS total';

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
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();

		foreach( $rows as $_row) {
			$_data[ (int)$_row['release_id'] ] = $_row;
		}
	}
	return $_data;
}
/**
 * Gets msa data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_msa_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	$msa_data[ 'SIGNED' ] = array('data_name'=>'SIGNED');
	$msa_data[ 'NOT SIGNED' ] = array('data_name'=>'NOT SIGNED');
	if ($_id==null) {
		$_data = $msa_data;
	}
	else {
		$_data[$_id] = $msa_data[$_id];
	}
	return $_data;
}
/**
 * Gets nda data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_nda_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	$nda_data[ 'SIGNED' ] = array('data_name'=>'SIGNED');
	$nda_data[ 'NOT SIGNED' ] = array('data_name'=>'NOT SIGNED');
	if ($_id==null) {
		$_data = $nda_data;
	}
	else {
		$_data[$_id] = $nda_data[$_id];
	}	
	return $_data;
}
/**
 * Gets consumer data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_consumer_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	$nda_data[ 'consumer' ] = array('data_name'=>'Consumer');
	$nda_data[ 'M2M' ] = array('data_name'=>'M2M');
	if ($_id==null) {
		$_data = $nda_data;
	}
	else {
		$_data[$_id] = $nda_data[$_id];
	}	
	return $_data;
}
/**
 * Gets project type data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_project_type_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='custom_order',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = 't.project_type_id as id, t.project_type_name as name, t.custom_order, t.preferences';
	}
	$_table = array('info_project_types' => 't');
	$_join = array(
		/*array(
			'FROM'=> array( '' => '' ),
			'ON'	=> '='
		)*/
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "project_type_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(project_type_id) AS total';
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
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();

		foreach( $rows as $_row) {
			$_data[ (int)$_row['id'] ] = $_row;
		}
	}
	return $_data;
}
/**
 * Gets tiers data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_tiers_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	$_fields = 't.*';
	$_table = array('info_tiers' => 't');
	$_join = array(
		/*array(
			'FROM'=> array( '' => '' ),
			'ON'	=> '='
		)*/
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "tier_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(tier_id) AS total';
		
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
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();

		foreach( $rows as $_row) {
			$_data[ (int)$_row['tier_id'] ] = $_row;
		}
	}
	return $_data;
}
/**
 * Gets platforms data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_platforms_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = 'p.*';
	}
	$_table = array('info_application_platforms' => 'p');
	$_join = array(
		/*array(
			'FROM'=> array( '' => '' ),
			'ON'	=> '='
		)*/
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "app_platform_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(app_platform_id) AS total';
		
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
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();

		foreach( $rows as $_row) {
			$_data[ (int)$_row['app_platform_id'] ] = $_row;
		}
	}
	return $_data;
}
/**
 * Gets device category data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_device_category_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = 'dc.*';
	}
	$_table = array('info_device_categories' => 'dc');
	$_join = array(
		/*array(
			'FROM'=> array( '' => '' ),
			'ON'	=> '='
		)*/
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "device_category_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(device_category_id) AS total';
		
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
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();

		foreach( $rows as $_row) {
			$_data[ (int)$_row['device_category_id'] ] = $_row;
		}
	}
	return $_data;
}
/**
 * Gets apns data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_apns_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='p.custom_order',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	$_fields = 'p.*';
	$_table = array('info_apns' => 'p');
	$_join = array(
		/*array(
			'FROM'=> array( '' => '' ),
			'ON'	=> '='
		)*/
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "apn_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(apn_id) AS total';
		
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
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();

		foreach( $rows as $_row) {
			$_data[ (int)$_row['apn_id'] ] = $_row;
		}
	}
	return $_data;
}
/**
 * Gets po_id data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_po_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	$_fields = 'p.*';
	$_table = array('info_po' => 'p');
	$_join = array(
		/*array(
			'FROM'=> array( '' => '' ),
			'ON'	=> '='
		)*/
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "po_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(po_id) AS total';
		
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
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();

		foreach( $rows as $_row) {
			$_data[ (int)$_row['po_id'] ] = $_row;
		}
	}
	
	return $_data;
}
/**
 * Gets projects data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_projects_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='', $_field_id='project_id' ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	if( empty( $_fields ) ){
		$_fields = 'p.*
			,v.vendor_name
			,t.tier_name,t.bits
			,pt.project_type_name
			,ap.app_platform_name
			,ap.bits as platform_bits
			,dc.device_category_name
			,dc.bits as device_category_bits
			,apn.apn_name
			,r.release_name,r.custom_order as release_order
		';
	}
	$_table = array('projects' => 'p');
	$_join = array(
		array(
			'FROM'=> array( 'info_vendors' => 'v' ),
			'ON'	=> 'p.vendor_id=v.vendor_id'
		),
		array(
			'FROM'=> array( 'info_tiers' => 't' ),
			'ON'	=> 'p.tier_id=t.tier_id'
		),
		array(
			'FROM'=> array( 'info_device_categories' => 'dc' ),
			'ON'	=> 'p.device_category_id=dc.device_category_id'
		),
		array(
			'FROM'=> array( 'info_project_types' => 'pt' ),
			'ON'	=> 'p.project_type_id=pt.project_type_id'
		),
		array(
			'FROM'=> array( 'info_application_platforms' => 'ap' ),
			'ON'	=> 'p.platform_id=ap.app_platform_id'
		),
		array(
			'FROM'=> array( 'info_apns' => 'apn' ),
			'ON'	=> 'p.apn_id=apn.apn_id'
		),
		array(
			'FROM'=> array( 'info_ddr_assessment_results' => 'd' ),
			'ON'	=> 'p.ddr_id=d.ddr_id'
		),
		array(
			'FROM'=> array( 'info_maintenance_releases' => 'r' ),
			'ON'	=> 'if(p.release_id<>0,p.release_id,1) = r.release_id'
		)
	);		
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){
		#include commercial name and DL left join 
		$_join[] = array(
			'FROM'=> array( 'projects_stakeholders' => 'dl' ),
			'ON'	=> 'dl.project_id=p.project_id AND dl.label_id=6'
		);
		
		$_join[] = array(
			'FROM'=> array( 'projects_items' => 'pi' ),
			'ON'	=> 'pi.project_id=p.project_id AND pi.item_id=1125'
		);
		
		$_fields .= ',dl.name AS device_lead_name,JSON_FAST(pi.description,"selected_value") AS commercial_name';
		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "p.project_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(p.project_id) AS total';
		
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
			$_total = (int) $DB_SECURE->getAffectedRows();	
		}else{
			$_row = $_result->findOne();
			$_total = (int) $_row['total'];
		}
		return $_total;
	}else{			
		//pull all device lead info in a separate array and merge it back into the final data				
		$_sql_array = array(
			'SELECT'		=> 'name AS device_lead_name,project_id',
			'FROM'			=> array('projects_stakeholders' => 'ps'),
			'LEFT_JOIN'	=> null,
			'WHERE'			=> 'label_id=?',
			'GROUP_BY'	=> null
		);
		$queryParams = [6];
		$queryParamsType = "i";
		$query = $DB_old->sql_build_query('SELECT', $_sql_array);	
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_DL_arr = array();
		$rows  = $_result->findAll();
		
		foreach($rows as $_row){
			$_DL_arr[$_row['project_id']] = $_row['device_lead_name'];
		}
		
		#pull the master set data		
		if(is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];

		} else {
			$query = $_sql_where;
			$queryParams = [];
			$queryParamsType = "";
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

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();

		foreach( $rows as $_row) {
			$_data[ (int)$_row[(string)$_field_id] ] = $_row; 
			$_data[ (int)$_row['project_id'] ]['device_lead_name'] = $_DL_arr[(int)$_row['project_id']];
		}

		if (is_array($_data)) {
			#get all in-range project IDs
			$_project_ids = array_keys($_data);
			
			#pull all pi.item_id=1125 commercial name for in-range projects, in a separate array and merge it back into the final data
			$placeholders = implode(',', array_fill(0, count($_project_ids), '?'));		
			$_sql_array = array(
				'SELECT'		=> 'description,project_id',
				'FROM'			=> array('projects_items' => 'pi'),
				'LEFT_JOIN'	=> null,
				'WHERE'			=> "item_id=? AND project_id IN (" . $placeholders . ")",
				'GROUP_BY'	=> null
			);

			$queryParams = array_merge(
				[(int)1125],
				array_map('intval', $_project_ids)
			);

			$queryParamsType = "i". str_repeat('i', count($_project_ids));;

			$query = $DB_old->sql_build_query('SELECT', $_sql_array);	
			$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
			$rows = $_result->findAll();
			foreach($rows as $_row){
				$_description_decoded = json_decode($_row['description'],true);
				$_data[ (int)$_row['project_id'] ]['commercial_name'] = $_description_decoded['cols']['col_1']['selected_value'];
			}
		}		
	}
	#get audit results for this project and add them to the final data
	#audit data for items other than the summary tab.
	if(isset($_id)){
		$_audit_arr = array();
		$_audit_arr = audit_results_by_project((int)$_id);
		if(!empty($_audit_arr)){
			foreach($_audit_arr as $_item_id => $result){
				if($_item_id < 0){
					$_data['summary_tab_audit_results'][$_item_id] = $result;
				}
			}
		}
	}
	return $_data;
}
/*
 * Data verification update user info and history
 */
function data_verification_update($_item_id,$_item_updated_value){
	$_project_id = http_get_var(_Q_VAR_ID);
	global $DB,$DB_SECURE,$DB_old,$Session;
	#check if this is model_number verification
	$_data_verification_status = 'pass';
	if ($_item_id=='model_number') {
		#update data verification for model number
			
		$_project_data = app_projects_data( $_project_id );
		# get data_verification_history
		$_data_verification_history = json_decode($_project_data['model_data_verification_history'],true);
		$_data_verification_history[] = array(
			'data_verification_status'		=>	$_data_verification_status,
			'data_verification_user_id'		=>	(int)$Session->user['U_USER_ID'],
			'data_verification_user_name'	=>  $Session->user['U_FULL_NAME'],
			'data_verification_date'		=>	date_get_current(true),
		);
		$_data = array(
			'model_data_verification_status'	=>	$_data_verification_status,
			'model_data_verification_user_id'	=>	(int)$Session->user['U_USER_ID'],
			'model_data_verification_date'	=>	date_get_current(true),
			'model_data_verification_history'	=>	json_encode($_data_verification_history)
		);

		$build_update_result = $DB_old->sql_build_array_secure('UPDATE', 'projects', $_data);
	
		// Adding the WHERE clause
		$build_update_result['query'] .= " WHERE project_id = ?";
		$build_update_result['queryParams'][] = (int)$_project_id;
		$build_update_result['queryParamsType'] .= "i";

		$DB_SECURE->query(
			$build_update_result['query'],
			$build_update_result['queryParams'],
			$build_update_result['queryParamsType']
		);
	}else{
		#update data validation into database
		#if new value is empty keep the data verification history and set the status to undermined
		if(is_array($_item_updated_value)){
			foreach($_item_updated_value as $brand => $value){
				$_data_verification_status = 'Undetermined';
				$value = trim($value);
				if($value != ''){
					$_data_verification_status = 'pass';
					break;
				}
			}
		}
		else { # single field values
			$_item_updated_value = trim($_item_updated_value);
			if($_item_updated_value == ''){
				$_data_verification_status = 'Undetermined';
			}
		}
		$_item_id = (int)$_item_id;
		$result = $DB_SECURE->query(
			"SELECT project_value_id, data_verification_history FROM projects_items WHERE project_id = ? AND item_id = ?",
			[(int)$_project_id, $_item_id],
			"ii"
		);
		$_item_rows = $result->findAll();
		if (empty($_item_rows)) {
			return;
		}
		$_data_project_item = end($_item_rows);
			# get data_verification_history
			$_data_verification_history = json_decode($_data_project_item['data_verification_history'],true);
			$_data_verification_history[] = array(
					'data_verification_status'		=>	$_data_verification_status,
					'data_verification_user_id'		=>	(int)$Session->user['U_USER_ID'],
					'data_verification_user_name'	=>  $Session->user['U_FULL_NAME'],
					'data_verification_date'		=>	date_get_current(true),
			);
	
			$_data = array(
					'data_verification_status'	=>	$_data_verification_status,
					'data_verification_user_id'	=>	(int)$Session->user['U_USER_ID'],
					'data_verification_date'	=>	date_get_current(true),
					'data_verification_history'	=>	json_encode($_data_verification_history)
			);

			$build_update_result = $DB_old->sql_build_array_secure('UPDATE', 'projects_items', $_data);
	
			#update by primary key; WHERE project_id AND item_id triggers a very slow index_merge on this table
			$_pk_ids = array_map('intval', array_column($_item_rows, 'project_value_id'));
			$build_update_result['query'] .= " WHERE project_value_id IN (" . implode(',', array_fill(0, count($_pk_ids), '?')) . ")";
			$build_update_result['queryParams'] = array_merge($build_update_result['queryParams'], $_pk_ids);
			$build_update_result['queryParamsType'] .= str_repeat('i', count($_pk_ids));

			$DB_SECURE->query(
				$build_update_result['query'],
				$build_update_result['queryParams'],
				$build_update_result['queryParamsType']
			);
	}
}
/*
 * audit data history function 
 * takes: projectId and ItemId
 * returns: array of audit results for an item
 */
function get_audit_history_by_item($_project_id, $_itemId) {
	global $DB_SECURE;
	
	$sql = "
		SELECT 
			pa.`audit_id`,
			pa.`audit_user_id`,
			pa.`item_id`,
			pa.`project_id`,
			pa.`audit_date`,
			pa.`audit_status`,
			pa.`audit_comment`,
			u.`user_id`,
			u.`firstname`,
			u.`lastname`
		FROM projects_items_audit AS pa
		LEFT JOIN users AS u ON u.`user_id` = pa.`audit_user_id`
		WHERE pa.project_id = ? 
		AND pa.item_id = ?
		ORDER BY pa.`audit_id` ASC";

	$sqlParams = [
		(int)$_project_id,
		(int)$_itemId
	];
	$sqlParamsType = "ii";

	$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
	$_audit_data_history = array();
	
	$rows = $result->findAll();
	foreach ($rows as $row) {
		$row['fullname'] = $row['firstname'] . ' ' . $row['lastname'];
		$_audit_data_history[$row['audit_id']] = $row;
	}
	
	return $_audit_data_history;
}

/*
 * Get audit results
 * function takes the projects id and returns the audit results for each item being audited
 */
function audit_results_by_project($project_id) {
	global $DB_SECURE;
	
	if(!isset($project_id)) {
		return false;
	}
	
	$sql = "
		SELECT 
			pa.`audit_id`,
			pa.`audit_user_id`,
			pa.`item_id`,
			pa.`project_id`,
			pa.`audit_date`,
			pa.`audit_status`,
			pa.`audit_comment`,
			u.`user_id`,
			u.`firstname`,
			u.`lastname`
		FROM projects_items_audit AS pa
		LEFT JOIN users AS u ON u.`user_id` = pa.`audit_user_id`
		WHERE pa.project_id = ?
		ORDER BY pa.`audit_id` ASC";

	$sqlParams = [
		(int)$project_id
	];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
	$_audit_data = array();
	
	$rows = $result->findAll();
	foreach ($rows as $row) {
		$row['fullname'] = $row['firstname'] . ' ' . $row['lastname'];
		$_audit_data[$row['item_id']][$row['audit_id']] = $row;
	}
	
	return $_audit_data;
}
/*
 * 
 * 
 */
function load_summary_tab_audit_items($item_id = null, $_audit_permissions='RO', $data_project=null, $data_history=null, $_project_view_only=null,$_verification_pending = '', $_btn_type = '', $_icon_type = '', $_input_type = 'input', $_select_values = ''){
	$_can_see_audit  = ($_audit_permissions == 'RW' || $_audit_permissions == 'RO')? true : false;
	if($item_id == 'model_name'){
		$item_id_model = 'model_number';
		$int_item_id = -1;
		$item_name  = 'Model Number';
	}else if($item_id == 'oem_codename'){
		$int_item_id = -2;
		$item_name  = 'OEM Codename';
		$item_id_model = 'oem_codename';
	}else if($item_id == 'device_type'){
		$int_item_id = -3;
		$item_name  = 'Device Type';
		$item_id_model = 'device_type';
	}
	$btn_style_verification_pending = ($_verification_pending == "") ? "" : 'style = "border: solid 2px red;"';
	$_input_class = ($_can_see_audit == false && $item_id == 'model_name') ? 'input-small' : 'input-medium';
	$_line_break = ($_can_see_audit == true) ? '<br />' : '&nbsp;&nbsp;';
	if($_input_type == 'input'){
		$_output .= '<input class="' .$_input_class . ' required" type="text" name="' . $item_id .'" value="' .$data_project[$item_id] .'" id="' . $item_id . '" alt="' . string_get_word("Please type the " . $item_name) .'"' .$_project_view_only . '/>' .$_line_break;
	}else if($_input_type == 'select'){
		$_output .= '<select id="' . $item_id . '" name="' .$item_id .'" class="input-medium required" alt="'. string_get_word("Select a ". $item_name) .'"'.  $_project_view_only .'>';
		foreach( $_select_values as $_id=>$_data ){
			$selected = ( ($_id==$data_project['device_type'])?'selected':'' );
			$_output .= '<option value="' .$_id .'"' .$selected .' >' .$_data . string_get_word("system_white_space") .'</option>';
		}
		$_output .= '</select>';
	}
	if($_can_see_audit == true){
		$_audit_results = $data_project['summary_tab_audit_results'][$int_item_id];
		$style = '';
		if(empty($_audit_results) ){
			$style = 'style= "border: 2px solid red;"';
		}else {
			$_last_audit_update = end($_audit_results);
		}
		
		$_entered_comment = '';
		$_icon_type_modal = 'icon-white';
		if (isset($_last_audit_update) AND $_last_audit_update['audit_status'] =='pass') {
			$_btn_type_model = "btn btn-success";
			$_icon_type_modal = '<i class="icon-ok-sign icon-white"></i>';
		}elseif(isset($_last_audit_update) AND $_last_audit_update['audit_status'] =='fail') {
			$_btn_type_model = "btn btn-danger";
			$_icon_type_modal = '<i class="icon-remove-sign icon-white"></i>';
		}else {
			$_btn_type_model = "btn btn-info";
			$_icon_type_modal = '<i class="icon-question-sign icon-white"></i>';
		}
		foreach($_audit_results as $_result){
			if($_result['audit_comment'] != ''){
				$_entered_comment = $_result['audit_comment'];
			}
		}
		if($_entered_comment != ''){ //has comment add identifier and tooltip data
			if($_last_audit_update['audit_status'] != 'fail'){
				$_icon_type_modal = '<i class="icon-comment icon-white"></i>';
			}
		}
		//check if data was being updated after audit
		if (isset($_last_audit_update)) {
			$_audit_date = $_last_audit_update['audit_date'];
		}
		if($_audit_date != ''){
			$_audit_date = strtotime($_audit_date);
		}
	
		foreach($data_history as $history){
			$_field_update_date ='';
			if($history['item_name'] == $item_name){
				$_field_update_date = strtotime($history['date_added']);
				#check if field was update after audit
				if(($_audit_date != '' && ($_audit_date < $_field_update_date)) ){

					$_btn_type_model = "btn btn-warning";
					if($_last_audit_update['audit_status'] == 'fail'){
						$_icon_type_modal = '<i class="icon-info-sign-custom icon-white i-custom-class"></i>';
						$_btn_type_model = "btn btn-danger";
					}
					break;
				}
			}
		}
		
 		#check if the actual data for field has been saved or not, if not then show an alert box to save the value first
		if(trim($data_project[$item_id] != '')){
			$_has_data = 'true';
		}
		#code to handle audit data ends
		$_output .= '<div style="margin-top:5px"></div>';
		if($item_id_model == 'model_number'){
				$_output .= '<div>' . string_get_word("PC-V: ") . '<button  class="btn '. $_btn_type . ' btn-mini"' .$btn_style_verification_pending .'id="data_verification-summary-model_number" type="button" rel="' . htmlentities($data_project["model_data_verification_history"]) .'">
								<i class="' . $_icon_type. ' icon-white"></i></button>	'.	string_get_word("Audit: ") . '<button '. $style .' class ="' .$_btn_type_model. ' btn-mini" title="' .$_entered_comment .'" data-placement="right" id="data_audit_btn-summary-model_number" data-toggle="modal" data-target="#data_audit_modal-summary-model_number">'
								. $_icon_type_modal .'</button></div>';
		}else{
			$_output .= string_get_word("Audit: ") .'<button ' . $style .'class ="' . $_btn_type_model .' btn-mini" title="'.$_entered_comment . '" data-placement="right" id="data_audit_btn-summary-' .$item_id . '" data-toggle="modal" data-target="#data_audit_modal-summary-' .$item_id.'">
																			' . $_icon_type_modal .'</button></div>';
		}
		if ($_has_data === 'true' ){ #check if model name is saved
			$_modal_style_class= '';
			if(!empty($_audit_results) || $_audit_permissions === 'RW'){
				$_modal_style_class = 'audit-modal';
			}
			$_output .= '<div id="data_audit_modal-summary-' . $item_id_model . '" data-backdrop="static" data-keyboard="false" class="modal hide fade ' .$_modal_style_class .'" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">';
			if($_audit_permissions === 'RW'){
				$header_string = ($_audit_permissions === "RW") ?  string_get_word("audit_header_text_RW") : string_get_word("audit_header_text_RO");
				$_output .= '<div class="modal-header">
							<button type="button" class="close" data-dismiss="modal" aria-hidden="true">x</button>
							<p class="audit-modal-title" >'. $header_string .'</p>
						  </div>';
				$_output .= '<div class="modal-body audit-data-form">
								<label class="" for="comment">' . string_get_word("audit_input_label") .':</label> <br>
								<input type="text" id="data_audit_comment-summary-' . $item_id_model .'" placeholder="' . string_get_word("audit_input_placeholder").'">
								 <br>
								<button type="button" class="btn btn-success"  id="data_audit_status_pass-summary-' . $item_id_model . '" data-handler= "1">Pass
									<i class="icon-ok-sign icon-white"></i>
								</button>
								<button type="button" class="btn btn-danger"  id="data_audit_status_fail-summary-' . $item_id_model . '" data-handler ="0">Fail
									<i class="icon-remove-sign icon-white"></i></button>
								<button type="button" class="btn btn-default" data-dismiss="modal">Close
								</button>
								<div class="error-message-audit" id="error-message-audit-summary-' . $item_id_model . '">
						
								</div>
							  </div>';
			}
			$_output .= '<div class="modal-footer" id = "audit_modal_footer-summary-' . $item_id_model . '">';
			if(!empty($_audit_results)){
				$_audit_data_verification = $_audit_results;
				$_footer_header = ($_audit_permissions === "RW")? "History" : "Audit History";
				$_output .= '<h4 class="modal-title" style ="display: inline;text-align: left !important;float: left;">' . $_footer_header .'</h4>';
				if($_audit_permissions !== 'RW'){ #show close button
					$_output .= '<button class= "close" type="button" data-dismiss="modal" aria-hidden="true">x</button>';
				}
				$_output .= '<table class="table table-striped" id = "audit_history_table-' .$item_id_model .'">
								<thead>
									<th>' .string_get_word('Audited By').'</th>
									<th>' .string_get_word('Date'). '</th>
									<th>' .string_get_word('Audit Result'). '</th>
									<th style="width:45% !important">' .string_get_word('Comment') . '</th>
							   </thead>
							   <tbody>';
				$_audit_data_verification = array_reverse($_audit_data_verification, true);
				foreach ($_audit_data_verification as $_audit_history_data){
					$_fail_class = '';
					if($_audit_history_data['audit_status'] =='fail'){ //if status failed add identifier to row
						$_fail_class = 'style="background-color: #f2dede;"';
					}
					$_output .= '<tr>
								  <td ' .$_fail_class .'>'.$_audit_history_data['fullname']. '</td>
								  <td ' .$_fail_class .'>' . $_audit_history_data['audit_date'] .'</td>
								  <td ' . $_fail_class . '>' . strtoupper($_audit_history_data['audit_status']) .'</td>
								  <td ' .$_fail_class . ' style="max-width: 300px !important">' .$_audit_history_data['audit_comment']. '</td>
								</tr>';
				}
				$_output .= '</tbody></table>';
				if($_audit_permissions !== 'RW'){ #close button for modal if Audit has read only permissions
					$_output .= '<button class= "btn btn-default" type="button" data-dismiss="modal" aria-hidden="true">Close</button>';
				}
			}else{
				$_output .= '<h4 class="modal-title" style ="text-align: left !important">History: N/A</h4>';
				if($_audit_permissions !== 'RW'){ #close button for modal if Audit has read only permissions -->
					$_output .=	'<button class= "btn btn-default" type="button" data-dismiss="modal" aria-hidden="true">Close</button>';
				}
			}
		}else{
			$_output .= '<div id="data_audit_modal-summary-' .$item_id_model .'" data-backdrop="static" data-keyboard="false" class="modal hide fade audit-without-data" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
							<div class="modal-body " style ="overflow-x: hidden;margin: 0 auto;">
								<p style="display:inline"><strong>' . string_get_word('audit_no_value_error') . '</strong></p>

							</div>
							<div class="modal-footer ">
								<button type="button" class ="btn btn-default" data-dismiss="modal" aria-hidden="true">Close</button>
							</div>';
		}
	}else{
		if($item_id_model == 'model_number'){
			$_output .= '<button class="btn '
							. $_btn_type .'" ' .$btn_style_verification_pending .'id="data_verification-summary-'. $item_id_model . '" type="button" rel ="'. htmlentities($data_project["model_data_verification_history"]).'">
								<i class="'. $_icon_type . ' icon-white"></i>
							</button>';
		}

	}
	echo $_output;
}
/*
 * item_data_saved takes porjectId and ItemId 
 * returns true or false if tha actuall value for the item is being save or not
 * 
 */

 function item_data_saved($_project_id, $_itemId) {
	global $DB_SECURE;
	$_has_data = 'false';
	
	if($_itemId == 'model_number') {
		#for model number
		$sql = "
			SELECT 
				model_name 
			FROM projects 
			WHERE project_id = ?";
			
		$sqlParams = [
			(int)$_project_id
		];
		$sqlParamsType = "i";
		
		$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
		$row = $result->findOne();
		
		if($row['model_name'] != '') {
			$_has_data = 'true';
		}
	} else { 
		$sql = "
			SELECT 
				description 
			FROM projects_items 
			WHERE project_id = ? 
			AND item_id = ?";
			
		$sqlParams = [
			(int)$_project_id,
			(int)$_itemId
		];
		$sqlParamsType = "ii";
		
		$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
		$row = $result->findOne();
		
		$_data_value = array();
		$_data_value = $row['description'];
		$_data_value = json_decode($_data_value, true);
		$_data_value = $_data_value['cols'];
		
		if(array_key_exists('col_1', $_data_value)) {
			$_has_data = 'true';
		}
	}
	return $_has_data;
}
/**
*	Get specific project item by ID
*	return data for one project or all projects
**/
function app_projects_item_data_by_id($_pid=null, $_itemId=null, $_sql_where='',$_sql_group='',$_sql_sort='pi.project_id, pi.date_added',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB,$DB_SECURE,$DB_old;
	if ($_fields == '') {
		$_fields = 'pi.project_id,pi.description';
	}
	$_table = array('projects_items' => 'pi');
	$_join = array();
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;	
	
	$whereArray = [
		'query' => "pi.item_id=?",
		'queryParams' => [$_itemId],
		'queryParamsType' => "i"
	];

	//check if is project specific
	if (!is_null($_pid) ) {
		$whereArray['query'] .= " AND pi.project_id=?";
		$whereArray['queryParams'][] = $_pid;
		$whereArray['queryParamsType'] .= 'i';
	}
	//check for custom where clause
	if (is_array($_sql_where) && !empty($_sql_where['query'])) {
		$whereArray['query'] .= " AND " . $_sql_where['query'];
		$whereArray['queryParams'] = array_merge($whereArray['queryParams'], $_sql_where['queryParams']);
		$whereArray['queryParamsType'] .= $_sql_where['queryParamsType'];
	}
	
	$_sql_array = array(
		'SELECT'		=> $_fields,
		'FROM'			=> $_table,
		'LEFT_JOIN'		=> $_join,
		'WHERE'			=> $whereArray['query'],
		'GROUP_BY'		=> $_sql_group,
		'ORDER_BY'		=> $_sql_sort
	);
	$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
	$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
	$_result = $DB_SECURE->query($q, $whereArray['queryParams'], $whereArray['queryParamsType']);
	$rows = $_result->findAll();
	foreach($rows as $_row){
		$_data[ (int)$_row['project_id'] ] = $_row;
		$_data[ (int)$_row['project_id'] ]['description'] = json_decode($_data[ (int)$_row['project_id'] ]['description'],true);
	}
	return $_data;
}
/**
 * Gets projects items data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_projects_items_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='project_tab_order',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB,$DB_SECURE,$DB_old;
	$_data = false;
	if( empty($_fields) )
	{
		$_fields = '
		c.category_id,c.`category_name`,c.`category_order`,c.`properties` AS category_properties,c.`tab`,c.`tab_access`,c.`tab_order` ,i.item_id, i.item_name,i.item_order,i.description AS item_description,i.properties AS item_properties,i.mandatory,i.data_verification,i.audit_data_verification,
		pitem.data_verification_status,pitem.data_verification_user_id,pitem.data_verification_date,pitem.data_verification_history
		,pitem.category_id AS project_category_id,pitem.`category_name` AS project_category_name,pitem.`category_order` AS  project_category_order,pitem.`category_properties` AS project_category_properties ,pitem.`tab` AS project_tab,pitem.`tab_access` AS project_tab_access,pitem.`tab_order` AS  project_tab_order,pitem.item_id AS project_item_id, pitem.item_name AS project_item_name,pitem.item_order AS project_item_order,pitem.item_description AS project_item_description,pitem.item_properties AS project_item_properties,pitem.description AS project_description 	
		,pitem.date_added';
	}
	$_table = array('categories_items' => 'i');
	$_join = array(
		array(
			'FROM'=> array( 'categories' => 'c' ),
			'ON'	=> 'i.category_id=c.category_id'
		),
		array(
			'FROM'=> array( '(SELECT * FROM projects_items WHERE project_id='.(int)$_id.')' => 'pitem' ),
			'ON'	=> 'pitem.item_id=i.item_id AND i.category_id = pitem.`category_id`'
		),
		array(
			'FROM'=> array( 'projects' => 'p' ),
			'ON'	=> 'p.project_id=pitem.project_id'
		)
	);		
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;	

	$query = '';
	$queryParams = [];
	$queryParamsType = '';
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
	$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
	$_result = $DB_SECURE->query($q, $queryParams, $queryParamsType);
	$rows = $_result->findAll();
	if(isset($_id)){
		//get audit results for project
		$_audit_data_arr = array();
		$_audit_data_arr = audit_results_by_project((int)$_id);
	}
	$_data = [];
	foreach($rows as $_row){
		$_data[ (int)$_row['item_id'] ] = $_row;
		//add audit results to the final data
		if(!empty($_audit_data_arr)){
			$_data[ (int)$_row['item_id'] ]['audit_results'] = $_audit_data_arr[(int)$_row['item_id']];
		}
	};
	return $_data;
}
/**
 * Gets workflow
 * 
 * @param int 
 * @return mixed info | false
 */
function app_workflow_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB,$DB_SECURE,$DB_old;
	#
	$_data = false;
	$_fields = 'w.*';
	$_table = array('info_workflow' => 'w');
	$_join = array(
		/*array(
			'FROM'=> array( '' => '' ),
			'ON'	=> '='
		)*/
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "workflow_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(workflow_id) AS total';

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
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();

		$_data = [];
		foreach( $rows as $_row) {
			$_data[ (int)$_row['workflow_id'] ] = $_row;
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
	global $vars;
	#
	$terms = urldecode( trim($terms) );
	if( strtolower($terms) === 'type your search term' ) return false;
	$query = false;
	$queries = explode($explode,$terms);
	if( !empty($terms) && sizeof($fields) ){		
		foreach( $fields as $field ){			
			foreach ( $queries as $terms ){
				$terms=trim($terms);
				if( !empty($terms) )
					$query .= $field." LIKE '%".trim($terms)."%' OR ";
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
*
*/
function app_tabs_permission( $_tab,$_workflow_stage,$_get_tabs=false ){
	$_access = false;
	$_tabs = array(
		1 => array(),
		2 => array('Device Specification','Additional Information'),
		4 => array('Device Specification','Scope Matrix','Additional Information'),
		8 => array('Device Specification','Scope Matrix','Design Package','TRP','Additional Information','Project Assets'),
	);
	#We just want the info for the tabs!
	if( $_get_tabs ) return $_tabs;	
	#
	if( in_array( $_tab,$_tabs[$_workflow_stage] ) ) $_access	= true;
	
	return $_access;
}
/**
*
*/
function app_tabs_bits( $_tab ){
	$_tabs = array(
		'Summary' 							=> 1,
		'Device Specification' 	=> 2,
		'Scope Matrix' 					=> 4,
		'Design Package' 				=> 8,
		'TRP' 									=> 16
	);
	#
	return $_tabs[ $_tab ];
}
/**
*
**/
function app_tabs_user_permission( $_user_id = null ){
	global $DB_SECURE;
	$_permissions = array();
	$query = "
		SELECT g.preferences
		FROM groups as g 
		JOIN users as u USING(group_id)
		WHERE u.user_id=?";
	$queryParams = [(int)$_user_id];
	$queryParamsType = "i";
	$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
	$_data = $_result->findOne();

	$_preferences = json_decode( $_data['preferences'], true );
	
	foreach( $_preferences['tabs'] as $_tab => $_access )
	{
		$_permissions[ $_tab ] = array( 'access' => $_access[0], 'mode' => $_access[1] );
	}
	return $_permissions;
}
/*
 * return all the group properties for a user
 */
function app_global_user_permissions($_user_id = null) {
	global $DB_SECURE;
	$_permissions = array();
	
	$sql = "
		SELECT 
			g.`preferences`
		FROM groups AS g 
		JOIN users AS u ON g.`group_id` = u.`group_id`
		WHERE u.`user_id` = ?";
		
	$sqlParams = [
		(int)$_user_id
	];
	$sqlParamsType = "i";
	
	$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
	$_result = $result->findOne();
	
	return json_decode($_result['preferences'], true);
}
/**
*
**/
function app_user_project_access( $_project_id = null, $_user_id = null )
{
	global $DB, $preferences;
	
	#Group has access to all projects?
	if( (bool)$preferences['group_preferences']['projects']['show_all'] ) return true;
	#check single project access
	$_accesible_projects = get_all_accessible_projects_for_user($_user_id);
	return (in_array($_project_id,$_accesible_projects)) ? true : false;
}
/**
 * Gets history table
 *
 * Be carefule with this function as the MYSQL FUNCTION "JSON_FAST" should exists.
 *
 * @param int 
 * @return mixed info | false
 */
function app_projects_history($_id=null, $_sql_where='', $_sql_group='', $_sql_sort='', $_sql_limit=0, $_sql_offset=0, $_cache_ttl=0, $_fields='' ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = "history_id, h.item_name, DATE_FORMAT(date_added, '%Y-%m-%d %H:%i:%s') as date_added, CONCAT(firstname,' ',lastname) as fullname, JSON_FAST( new_value , 'selected_value') AS new_value,JSON_FAST( old_value , 'selected_value') AS old_value, new_value AS new_value_full, old_value AS old_value_full, ci.properties AS item_properties";
	}
	$_table = array('history_projects_items' => 'h');
	$_join = array(
		array(
			'FROM'=> array( 'users' => 'u' ),
			'ON'	=> 'u.user_id=h.user_id'
		),
		array(
			'FROM'=> array( 'categories_items' => 'ci' ),
			'ON'	=> 'ci.item_id=h.item_id'
		)
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "history_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(history_id) AS total';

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
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();
		foreach($rows as $_row){
			#need to translate the following captured values into readable content		
			
			#get item properties
			$_properties = json_decode($_row['item_properties'],true);

			if ($_properties['col_1']['var_type'] == 'datepicker' AND $_properties['col_1']['source']=='brands') {
				# get brands info
				$_brands = app_get_field_type('brands','','array');

				# old value
				$_old_value = json_decode($_row['old_value_full'],true);
				$_old_value = json_decode($_old_value['cols']['col_1']['selected_value'],true);
				$_row['old_value'] = array();
				foreach((array)$_old_value AS $_key => $_date) {
					if (!isset($_brands[$_key])) continue;
					$_row['old_value'][] = $_brands[$_key]['display_name'].':'.$_date;
				}
				$_row['old_value'] = implode('<br/>',$_row['old_value']);
				
				# new value
				$_new_value = json_decode($_row['new_value_full'],true);
				$_new_value = json_decode($_new_value['cols']['col_1']['selected_value'],true);
				$_row['new_value'] = array();
				foreach((array)$_new_value AS $_key => $_date) {
					if (!isset($_brands[$_key])) continue;
					$_row['new_value'][] = $_brands[$_key]['display_name'].':'.$_date;
				}
				$_row['new_value'] = implode('<br/>',$_row['new_value']);
			}	
			if ($_properties['col_1']['var_type'] == 'textbox' AND $_properties['col_1']['source']=='brands') {
				# get brands info
				$_brands = app_get_field_type('brands','','array');

				# old value
				$_old_value = json_decode($_row['old_value_full'],true);
				$_old_value = json_decode($_old_value['cols']['col_1']['selected_value'],true);
				$_row['old_value'] = array();
				foreach((array)$_old_value AS $_key => $_date) {
					if (!isset($_brands[$_key])) continue;
					$_row['old_value'][] = $_brands[$_key]['display_name'].':'.$_date;
				}
				$_row['old_value'] = implode('<br/>',$_row['old_value']);
				
				# new value
				$_new_value = json_decode($_row['new_value_full'],true);
				$_new_value = json_decode($_new_value['cols']['col_1']['selected_value'],true);
				$_row['new_value'] = array();
				foreach((array)$_new_value AS $_key => $_date) {
					if (!isset($_brands[$_key])) continue;
					$_row['new_value'][] = $_brands[$_key]['display_name'].':'.$_date;
				}
				$_row['new_value'] = implode('<br/>',$_row['new_value']);
			}
			elseif($_properties['col_1']['var_type'] == 'option' AND $_properties['col_1']['source'] == 'issues_tracker_projects') {
				# get issues tracker projects info
				$_it_projects = app_get_field_type('issues_tracker_projects','','array');
				
				# old value
				$_old_value = $_row['old_value'];
				$_row['old_value'] = $_it_projects[$_old_value]['vendor_name'].' '.$_it_projects[$_old_value]['project_name'];
				
				if ($_it_projects[$_old_value]['brand_name'] !='') {
					$_row['old_value'] .= " :: ".$_it_projects[$_old_value]['brand_name'];
				}
				
				# new value
				$_new_value = $_row['new_value'];
				$_row['new_value'] = $_it_projects[$_new_value]['vendor_name'].' '.$_it_projects[$_new_value]['project_name'];
				
				if ($_it_projects[$_new_value]['brand_name'] !='') {
					$_row['new_value'] .= " :: ".$_it_projects[$_new_value]['brand_name'];
				}
			}
			elseif( $_properties['col_1']['var_type'] == 'option' AND $_properties['col_1']['source'] == 'trp_online_tool_projects') {
				# get trp online tool projects info
				$_trp_projects = app_get_field_type('trp_online_tool_projects','','array');
				$_old_value = $_row['old_value'];
				# old value
				$_row['old_value'] = $_trp_projects[$_old_value]['vendor_name'].' '.$_trp_projects[$_old_value]['project_name'];
				
				if ($_trp_projects[$_old_value]['brand_name'] !='') {
					$_row['old_value'] .= " :: ".$_trp_projects[$_old_value]['brand_name'];
				}
				
				# new value
				$_new_value = $_row['new_value'];
				$_row['new_value'] = $_trp_projects[$_new_value]['vendor_name'].' '.$_trp_projects[$_new_value]['project_name'];
				
				if ($_trp_projects[$_new_value]['brand_name'] !='') {
					$_row['new_value'] .= " :: ".$_trp_projects[$_new_value]['brand_name'];
				}
			}
			elseif( $_properties['col_1']['var_type'] == 'option' AND $_properties['col_1']['source'] == 'android_os_version') {
				# get Android OS Version info
				$_os_ver = app_get_field_type('android_os_version','','array');

				$_old_value = $_row['old_value'];
				# old value
				$_row['old_value'] = $_os_ver[$_old_value];
				
				# new value
				$_new_value = $_row['new_value'];
				$_row['new_value'] = $_os_ver[$_new_value];
				
			}
			elseif( $_properties['col_1']['var_type'] == 'option' AND $_properties['col_1']['source']=='device_family_parent')
			{
				#split vendor and project_id selected values
				$_sel_val_old = explode(",",$_row['old_value']);
				$_sel_val_new = explode(",",$_row['new_value']);
				
				#vendor value
				$_temp_old = app_get_field_type( $_row['old_value'], 'array' );
				$_temp_new = app_get_field_type( $_row['new_value'], 'array' );
														
				$_row['old_value'] = $_temp_old[$_sel_val_old[0]];
				$_row['new_value'] = $_temp_new[$_sel_val_new[0]];
				
				#selected project
				if (isset($_sel_val_old[1])) {
					$_pData = app_projects_data($_sel_val_old[1]);
					$_row['old_value'] .= " ".$_pData['project_name']." (".$_pData['commercial_name'].")";
				}
				
				if (isset($_sel_val_new[1])) {
					$_pData = app_projects_data($_sel_val_new[1]);
					$_row['new_value'] .= " ".$_pData['project_name']." (".$_pData['commercial_name'].")";
				}
				
			}
			elseif( $_properties['col_1']['var_type'] == 'option_multiple') {
				# get source info
				$_source = app_get_field_type($_properties['col_1']['source'],'','array');
				
				$_old_value = str_replace("}","",$_row['old_value']);
				$_row['old_value'] = array();
				$_new_value = str_replace(")","",$_row['new_value']);
				$_row['new_value'] = array();

				foreach($_source AS $_key => $_item_name) {
					if (!empty($_old_value) AND is_int($_old_value) AND ($_old_value & $_key) > 0 ) {
						$_row['old_value'][$_key] = $_item_name;
					}
					
					if (!empty($_new_value) AND is_int($_new_value) AND ($_new_value & $_key) > 0 ) {
						$_row['new_value'][$_key] = $_item_name;
					}
				}		

				# turn arrays into strings
				$_row['old_value'] = implode("<BR/>",$_row['old_value']);
				$_row['new_value'] = implode("<BR/>",$_row['new_value']);
			}
			elseif( $_properties['col_1']['var_type'] == 'option_multiple_id' ) {
				# get source info
				$_source = app_get_field_type($_properties['col_1']['source'],'','array');

				$_old_value = explode(",",$_row['old_value']);
				$_row['old_value'] = array();
				$_new_value = explode(",",$_row['new_value']);
				$_row['new_value'] = array();
	
				foreach($_source AS $_key => $_item_name) {
					if (in_array($_key,$_old_value)) {
						$_row['old_value'][$_key] = $_item_name;
					}
					
					if (in_array($_key,$_new_value)) {
						$_row['new_value'][$_key] = $_item_name;
					}
				}		

				# turn arrays into strings
				$_row['old_value'] = implode("<BR/>",$_row['old_value']);
				$_row['new_value'] = implode("<BR/>",$_row['new_value']);
			}
			elseif( $_properties['col_1']['var_type'] == 'option_lte_max_bandwidth' ) {
				# get source info
				$_source = app_get_field_type($_properties['col_1']['source'],'','array');

				$_old_value_full = json_decode($_row['old_value_full'],true);
				$_old_value = $_old_value_full['cols']['col_1']['selected_value'];
				$_row['old_value'] = array();
				$_new_value_full = json_decode($_row['new_value_full'],true);
				$_new_value = $_new_value_full['cols']['col_1']['selected_value'];
				$_row['new_value'] = array();
	
				foreach($_source AS $_key => $_item_name) {
					if (isset($_old_value[$_key])) {
						if ($_old_value[$_key]!="N/A")
							$_row['old_value'][] = $_item_name.': '.$_old_value[$_key];
					}
					
					if (isset($_new_value[$_key])) {
						if ($_new_value[$_key]!="N/A")
							$_row['new_value'][] = $_item_name.': '.$_new_value[$_key];
					}
				}		
				
				# turn arrays into strings
				$_row['old_value'] = implode("<BR/>",$_row['old_value']);
				$_row['new_value'] = implode("<BR/>",$_row['new_value']);
			}
						
			$_data[ (int)$_row['history_id'] ] = $_row;
		}
	}
	return $_data;
}
/**
*
*/
function app_workflow_get_next( $_project_id, $_task, $_user=0 ){
	$_project = app_projects_data( $_project_id );
	$_actual_stage = $_project['workflow'];	
	/**
	* If we are already in the latest stage just return it
	*/
	if( $_actual_stage >= 8 ) return 8;	
	/**
	*
	*/
	$_next_stage = ( $_task === 'submit' )?($_actual_stage*2):$_actual_stage;
	return $_next_stage;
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
		case('enabled_disabled_not_applicable'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Enabled" '.( $_default=='Enabled'?'selected':'' ).'>Enabled</option>
			<option value="Disabled" '.( $_default=='Disabled'?'selected':'' ).'>Disabled</option>
			<option value="Not Applicable" '.( $_default=='Not Applicable'?'selected':'' ).'>Not Applicable</option>
			';
			$_ary_options = array(
				'Enabled' => 'Enabled',
				'Disabled' => 'Disabled',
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
		case('applicable_all_volte'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Supported" '.( $_default=='Supported'?'selected':'' ).'>Supported</option>
			<option value="Supported in Future MR" '.( $_default=='Supported in Future MR'?'selected':'' ).'>Supported in Future MR</option>
			<option value="Not Supported" '.( $_default=='Not Supported'?'selected':'' ).'>Not Supported</option>
			';
			$_ary_options = array(
				'Supported' => 'Supported',
				'Supported in Future MR' => 'Supported in Future MR',
				'Not Supported' => 'Not Supported',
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
		case('tty'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Full TTY Only, with No HCO, with no VCO" '.( $_default=='Full TTY Only, with No HCO, with no VCO'?'selected':'' ).'>Full TTY Only, with No HCO, with no VCO</option>
			<option value="Full TTY, with HCO, with VCO" '.( $_default=='Full TTY, with HCO, with VCO'?'selected':'' ).'>Full TTY, with HCO, with VCO</option>
			<option value="Full TTY with HCO" '.( $_default=='Full TTY with HCO'?'selected':'' ).'>Full TTY with HCO</option>
			<option value="Full TTY with VCO" '.( $_default=='Full TTY with VCO'?'selected':'' ).'>Full TTY with VCO</option>
			<option value="No TTY" '.( $_default=='No TTY'?'selected':'' ).'>No TTY</option>
			';
			$_ary_options = array(
				'Full TTY Only, with No HCO, with no VCO' => 'Full TTY Only, with No HCO, with no VCO',
				'Full TTY, with HCO, with VCO' => 'Full TTY, with HCO, with VCO',
				'Full TTY with HCO' => 'Full TTY with HCO',
				'Full TTY with VCO' => 'Full TTY with VCO',
				'No TTY' => 'No TTY',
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
		case('application_platform'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Android" '.( $_default=='Android'?'selected':'' ).'>Android</option>
			<option value="Blackberry" '.( $_default=='Blackberry'?'selected':'' ).'>Blackberry</option>
			<option value="Java Me" '.( $_default=='Java Me'?'selected':'' ).'>Java Me</option>
			<option value="Other" '.( $_default=='Other'?'selected':'' ).'>Other (specify)</option>
			<option value="Symbian" '.( $_default=='Symbian'?'selected':'' ).'>Symbian</option>
			<option value="Windows Phone" '.( $_default=='Windows Phone'?'selected':'' ).'>Windows Phone</option>			
			';
			$_ary_options = array(
				'Android' => 'Android',
				'Blackberry' => 'Blackberry',
				'Java Me' => 'Java Me',
				'Other' => 'Other',
				'Symbian' => 'Symbian',
				'Windows Phone' => 'Windows Phone',
			);
		break;
		case('dual_carrier_bands'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Not Applicable" '.( $_default=='Not Applicable'?'selected':'' ).'>Not Applicable</option>
			<option value="850" '.( $_default=='850'?'selected':'' ).'>850</option>
			<option value="1900" '.( $_default=='1900'?'selected':'' ).'>1900</option>
			<option value="2100" '.( $_default=='2100'?'selected':'' ).'>2100</option>
			<option value="Band IV (AWS)" '.( $_default=='Band IV (AWS)'?'selected':'' ).'>Band IV (AWS)</option>
			<option value="Band VIII (900)" '.( $_default=='Band VIII (900)'?'selected':'' ).'>Band VIII (900)</option>
			';
			$_ary_options = array(
				'Not Applicable' => 'Not Applicable',
				'850' => '850',
				'1900' => '1900',
				'2100' => '2100',
				'Band IV (AWS)' => 'Band IV (AWS)',
				'Band VIII (900)' => 'Band VIII (900)',
			);
		break;
		case('positioning_methods'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Not Applicable" '.( $_default=='Not Applicable'?'selected':'' ).'>Not Applicable</option>
			<option value="SET-Assisted" '.( $_default=='SET-Assisted'?'selected':'' ).'>SET-Assisted</option>
			<option value="SET-Based" '.( $_default=='SET-Based'?'selected':'' ).'>SET-Based</option>
			<option value="SET-Assisted and SET-Based" '.( $_default=='SET-Assisted and SET-Based'?'selected':'' ).'>SET-Assisted and SET-Based</option>
			';
			$_ary_options = array(
				'Not Applicable' => 'Not Applicable',
				'SET-Assisted' => 'SET-Assisted',
				'SET-Based' => 'SET-Based',
				'SET-Assisted and SET-Based' => 'SET-Assisted and SET-Based',
			);
		break;
		case('accented_chracters'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Replaced with GSM-7bit (e)" '.( $_default=='Replaced with GSM-7bit (e)'?'selected':'' ).'>Replaced with GSM-7bit (e)</option>
			<option value="Sent as UCS-2" '.( $_default=='Sent as UCS-2'?'selected':'' ).'>Sent as UCS-2</option>
			<option value="User configurable" '.( $_default=='User configurable'?'selected':'' ).'>User configurable</option>
			';
			$_ary_options = array(
				'Replaced with GSM-7bit (e)' => 'Replaced with GSM-7bit (e)',
				'Sent as UCS-2' => 'Sent as UCS-2',
				'User configurable' => 'User configurable',
			);
		break;
		case('wifi_bands_supported'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="' . htmlspecialchars("2.4 GHz") . '" '.( $_default==('2.4 GHz')?'selected':'' ).'>2.4 GHz</option>
			<option value="' . htmlspecialchars("5 GHz") . '" '.( $_default==('5 GHz')?'selected':'' ).'>5 GHz</option>
			<option value="' . htmlspecialchars("2.4 & 5 GHz") . '" '.( $_default==('2.4 & 5 GHz')?'selected':'' ).'>2.4 & 5 GHz</option>
			<option value="' . htmlspecialchars("Not Applicable") . '" '.( $_default==('Not Applicable')?'selected':'' ).'>Not Applicable</option>
			';
			$_ary_options = array(
				'2.4 GHz' => '2.4 GHz',
				'5 GHz' => '5 GHz',
				'2.4 & 5 GHz' => '2.4 & 5 GHz',
				'Not Applicable' => 'Not Applicable',
			);
		break;
		case('wispr_options'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="' . htmlspecialchars("WISPr 1.0") . '" '.( $_default==htmlspecialchars('WISPr 1.0')?'selected':'' ).'>WISPr 1.0</option>
			<option value="' . htmlspecialchars("WISPr 2.0") . '" '.( $_default==htmlspecialchars('WISPr 2.0')?'selected':'' ).'>WISPr 2.0</option>
			<option value="' . htmlspecialchars("WISPr 1.0 & 2.0") . '" '.( $_default==('WISPr 1.0 & 2.0')?'selected':'' ).'>WISPr 1.0 & 2.0</option>
			<option value="' . htmlspecialchars("Not Supported") . '" '.( $_default==htmlspecialchars('Not Supported')?'selected':'' ).'>Not Supported</option>
			';
			$_ary_options = array(
				'WISPr 1.0' => 'WISPr 1.0',
				'WISPr 2.0' => 'WISPr 2.0',
				'WISPr 1.0 & 2.0' => 'WISPr 1.0 & 2.0',
				'Not Supported' => 'Not Supported',
			);
		break;
		case('sim_wifi_auth'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="' . htmlspecialchars("EAP-SIM") . '" '.( $_default==htmlspecialchars('EAP-SIM')?'selected':'' ).'>EAP-SIM</option>
			<option value="' . htmlspecialchars("EAP-AKA") . '" '.( $_default==htmlspecialchars('EAP-AKA')?'selected':'' ).'>EAP-AKA</option>
			<option value="' . htmlspecialchars("EAP-SIM & EAP-AKA") . '" '.( $_default==('EAP-SIM & EAP-AKA')?'selected':'' ).'>EAP-SIM & EAP-AKA</option>
			<option value="' . htmlspecialchars("Not Supported") . '" '.( $_default==htmlspecialchars('Not Supported')?'selected':'' ).'>Not Supported</option>
			';
			$_ary_options = array(
				'EAP-SIM' => 'EAP-SIM',
				'EAP-AKA' => 'EAP-AKA',
				'EAP-SIM & EAP-AKA' => 'EAP-SIM & EAP-AKA',
				'Not Supported' => 'Not Supported',
			);
		break;
		case('ca_bands_count'):		
			$i=1;
			$options = '';
			$options .= '<option value="">'.$blank.'</option>';
			$options .= '<option value="Not Applicable" '.( ( $_default=='Not Applicable')?'selected':'' ).'>Not Applicable</option>';
			while ( $i<=384 ):
				$options .= '<option value="'.$i.'" '.( ( $_default==$i)?'selected':'' ).'>'.$i.'</option>';			
				$i++;
			endwhile;
		break;
		case('LTE_bandwidth'):
			$options = '<option value="">'.$blank.'</option><option value="1.4 MHz" '.( $_default=='1.4 MHz'?'selected':'' ).'>1.4 MHz</option><option value="5 MHz" '.( $_default=='5 MHz'?'selected':'' ).'>5 MHz</option><option value="10 MHz" '.( $_default=='10 MHz'?'selected':'' ).'>10 MHz</option><option value="15 MHz" '.( $_default=='15 MHz'?'selected':'' ).'>15 MHz</option><option value="20 MHz" '.( $_default=='20 MHz'?'selected':'' ).'>20 MHz</option>';
			$_ary_options = array(
				'1.4 MHz'	=> '1.4 MHz',
				'5 MHz' 	=> '5 MHz',
				'10 MHz'	=> '10 MHz',
				'15 MHz' 	=> '15 MHz',
				'20 MHz'	=> '20 MHz',
			);
		break;
		case('bands_hspa'):		
			global $DB;
			$qry = $DB->query("
				SELECT *
				FROM info_bands
				WHERE category='HSPA' AND enabled=1
				ORDER BY custom_order
			");
			$options = '';
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['bits'].'" '.( ( $_default & $data['bits'])?'selected':'' ).'>'.$data['band_support'].' ( '.$data['band_name'].' )</option>';				
				#
				$_ary_options[ $data['bits'] ] = $data['band_support'];
			endwhile;
		break;
		case('bands_gsm'):	
			global $DB;
			$qry = $DB->query("
				SELECT *
				FROM info_bands
				WHERE category='GSM' AND enabled=1
				ORDER BY custom_order
			");
			$options = '';
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['bits'].'" '.( ( $_default & $data['bits'])?'selected':'' ).'>'.$data['band_support'].' ( '.$data['band_name'].' )</option>';			
				#
				$_ary_options[ $data['bits'] ] = $data['band_support'];
			endwhile;
		break;
		case('bands_dual'):		
			global $DB;
			$qry = $DB->query("
				SELECT *
				FROM info_bands
				WHERE category='HSPA' AND enabled=1
				ORDER BY custom_order
			");
			$options = '';
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['bits'].'" '.( ( $_default & $data['bits'])?'selected':'' ).'>'.$data['band_support'].' ( '.$data['band_name'].' )</option>';			
				#
				$_ary_options[ $data['bits'] ] = $data['band_support'];
			endwhile;
		break;
		case('bands_lte'):		
			global $DB;
			$qry = $DB->query("
				SELECT *
				FROM info_bands
				WHERE category='LTE' AND enabled=1
				ORDER BY custom_order
			");
			$options = '';
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['bits'].'" '.( ( $_default & $data['bits'])?'selected':'' ).'>'.$data['band_support'].' ( '.$data['band_name'].' )</option>';			
				#
				$_ary_options[ $data['bits'] ] = $data['band_support'].' ( '.$data['band_name'].' )';
			endwhile;
		break;
		case('bands_lte_3gpp_format'):		
			global $DB;
			$qry = $DB->query("
				SELECT *
				FROM info_bands
				WHERE category='LTE' AND enabled=1
				ORDER BY custom_order
			");
			$options = '';
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['bits'].'" '.( ( $_default & $data['bits'])?'selected':'' ).'>'.str_replace("Band ","B",$data['band_name']).'</option>';			
				#
				$_ary_options[ $data['bits'] ] = str_replace("Band ","B",$data['band_name']);
			endwhile;
		break;
		case('bands_lte_id'):		
			global $DB;
			$qry = $DB->query("
				SELECT *
				FROM info_bands
				WHERE category='LTE' AND enabled=1
				ORDER BY custom_order
			");
			$options = '';

			if (is_string($_default)) {
				$_default_arr = explode(",",$_default);
			}
			else {
				$_default_arr = array($_default);
			}
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['band_id'].'" '.( ( in_array($data['band_id'],$_default_arr))?'selected':'' ).'>'.$data['band_support'].' ( '.$data['band_name'].' )</option>';			
				#
				$_ary_options[ $data['band_id'] ] = $data['band_support'].' ( '.$data['band_name'].' )';
			endwhile;
		break;
		case('bands_nr_id'):		
			global $DB;
			$qry = $DB->query("
				SELECT *
				FROM info_bands
				WHERE category='NR' AND enabled=1
				ORDER BY custom_order
			");
			$options = '';
			$_default_arr = explode(",",$_default);
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['band_id'].'" '.( ( in_array($data['band_id'],$_default_arr))?'selected':'' ).'>'.$data['band_support'].' ( '.$data['band_name'].' )</option>';			
				#
				$_ary_options[ $data['band_id'] ] = $data['band_support'].' ( '.$data['band_name'].' )';
			endwhile;
		break;
		case('3gpp_release'):		
			global $DB;
			$qry = $DB->query("
				SELECT *
				FROM info_3gpp_releases
				ORDER BY custom_order
			");
			$options = '<option value="">'.$blank.'</option>';			
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['release_name'].'" '.( ( $_default == $data['release_name'])?'selected':'' ).'>'.$data['release_name'].'</option>';			
				#
				$_ary_options[ $data['release_name'] ] = $data['release_name'];
			endwhile;
		break;
		case('device_family_parent'):		
			global $DB_SECURE;
			/**
			* Get all launch release vendors for Device Family field
			*/
			#only vendor id/name are needed; app_projects_data() here also pulled every project's commercial name (~3s)
			static $_device_family_vendors = null;
			if ($_device_family_vendors === null) {
				$_device_family_vendors = array();
				$result = $DB_SECURE->query(
					"SELECT DISTINCT p.vendor_id, v.vendor_name FROM projects p LEFT JOIN info_vendors v ON p.vendor_id = v.vendor_id WHERE p.release_id <= ?",
					[1],
					"i"
				);
				foreach ($result->findAll() as $_pl_data) {
					$_device_family_vendors[$_pl_data['vendor_id']] = $_pl_data['vendor_name'];
				}
				#sort array by vendor name
				asort($_device_family_vendors);
				$_device_family_vendors = array_filter($_device_family_vendors);
			}
			$_vendors = $_device_family_vendors;

					
			$options = '<option value="">'.$blank.'</option>';		
			
			#we separate the selected value and take the first value as the vendor_id
			$_selected_val = explode(',',$_default);

			foreach($_vendors AS $_id => $_name) {
				$options .= '<option value="'.$_id.'" '.( ( $_selected_val[0] == $_id)?'selected':'' ).'>'.$_name.'</option>';			
				#
				$_ary_options[ $_id ] = $_name;
			}
		break;
		case('chipset_vendor'):		
			global $DB;
			$qry = $DB->query("
				SELECT *
				FROM info_chipset_vendors
				ORDER BY custom_order, vendor_name
			");
			$options = '<option value="">'.$blank.'</option>';			
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['vendor_name'].'" '.( ( $_default == $data['vendor_name'])?'selected':'' ).'>'.$data['vendor_name'].'</option>';			
				#
				$_ary_options[ $data['vendor_name'] ] = $data['vendor_name'];
			endwhile;
		break;
		case('hsdpa_category'):		
			global $DB;
			$qry = $DB->query("
				SELECT *
				FROM info_hsdpa
				ORDER BY custom_order
			");
			$options = '<option value="">'.$blank.'</option>';			
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['description'].'" '.( ( $_default == $data['description'])?'selected':'' ).'>'.$data['description'].'</option>';	
				#
				$_ary_options[ $data['description'] ] = $data['description'];
			endwhile;
		break;
		case('hsupa_category'):		
			global $DB;
			$qry = $DB->query("
				SELECT *
				FROM info_hsupa
				ORDER BY custom_order
			");
			$options = '<option value="">'.$blank.'</option>';			
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['description'].'" '.( ( $_default == $data['description'])?'selected':'' ).'>'.$data['description'].'</option>';
				#
				$_ary_options[ $data['description'] ] = $data['description'];
			endwhile;
		break;
		case('lte_category'):		
			global $DB;
			$qry = $DB->query("
				SELECT *
				FROM info_lte
				ORDER BY custom_order
			");
			$options = '<option value="">'.$blank.'</option>';			
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['description'].'" '.( ( $_default == $data['description'])?'selected':'' ).'>'.$data['description'].'</option>';
				#
				$_ary_options[ $data['description'] ] = $data['description'];
			endwhile;
		break;
		case('lte_category_dl'):		
			global $DB;
			$qry = $DB->query("
				SELECT *
				FROM info_lte_cat_dl
				ORDER BY custom_order
			");
			$options = '<option value="">'.$blank.'</option>';			
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['description'].'" '.( ( $_default == $data['description'])?'selected':'' ).'>'.$data['description'].'</option>';
				#
				$_ary_options[ $data['description'] ] = $data['description'];
			endwhile;
		break;
		case('lte_category_ul'):		
			global $DB;
			$qry = $DB->query("
				SELECT *
				FROM info_lte_cat_ul
				ORDER BY custom_order
			");
			$options = '<option value="">'.$blank.'</option>';			
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['description'].'" '.( ( $_default == $data['description'])?'selected':'' ).'>'.$data['description'].'</option>';
				#
				$_ary_options[ $data['description'] ] = $data['description'];
			endwhile;
		break;
		case('supl_options'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="' . htmlspecialchars("1.0") . '" '.( $_default==htmlspecialchars('1.0')?'selected':'' ).'>1.0</option>
			<option value="' . htmlspecialchars("2.0") . '" '.( $_default==htmlspecialchars('2.0')?'selected':'' ).'>2.0</option>			
			<option value="' . htmlspecialchars("Not Applicable") . '" '.( $_default==htmlspecialchars('Not Applicable')?'selected':'' ).'>Not Applicable</option>
			';
			$_ary_options = array(
				'1.0' => '1.0',
				'2.0' => '2.0',
				'Not Applicable' => 'Not Applicable',
			);
		break;
		case('hac_m_rating_options'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="M4" '.( $_default=='M4'?'selected':'' ).'>M4</option>
			<option value="M3" '.( $_default=='M3'?'selected':'' ).'>M3</option>
			<option value="M2" '.( $_default=='M2'?'selected':'' ).'>M2</option>
			<option value="M1" '.( $_default=='M1'?'selected':'' ).'>M1</option>
			<option value="Not Applicable" '.( $_default=='Not Applicable'?'selected':'' ).'>Not Applicable</option>
			';
			
			$_ary_options = array(
				'M4' => 'M4',
				'M3' => 'M3',
				'Not Applicable' => 'Not Applicable',
			);
			
			#if old selection of yes/no, continue to show the selected value
			if ($_default=='Yes') {
				$options .='<option value="Yes" selected>Yes</option>';
				$_ary_options['Yes'] = 'Yes';
			}
			elseif ($_default=='No') {
				$options .='<option value="No" selected>No</option>';
				$_ary_options['No'] = 'No';
			}			
		break;
		case('hac_t_rating_options'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="T4" '.( $_default=='T4'?'selected':'' ).'>T4</option>
			<option value="T3" '.( $_default=='T3'?'selected':'' ).'>T3</option>
			<option value="T2" '.( $_default=='T2'?'selected':'' ).'>T2</option>
			<option value="T1" '.( $_default=='T1'?'selected':'' ).'>T1</option>
			<option value="Not Applicable" '.( $_default=='Not Applicable'?'selected':'' ).'>Not Applicable</option>';
			
			if ($_default=='Data Not Available') {
				$options .= '<option value="Data Not Available" selected>Data Not Available</option>';
			}
			
			$_ary_options = array(
				'T4' => 'T4',
				'T3' => 'T3',
				'Not Applicable' => 'Not Applicable',
			);
			
			#if old selection of yes/no, continue to show the selected value
			if ($_default=='Yes') {
				$options .='<option value="Yes" selected>Yes</option>';
				$_ary_options['Yes'] = 'Yes';
			}
			elseif ($_default=='No') {
				$options .='<option value="No" selected>No</option>';
				$_ary_options['No'] = 'No';
			}			
		break;
		case('SIM_type'):
			$_options_arr = array('Standard 2FF pSIM','Micro 3FF pSIM','Nano 4FF pSIM','MFF2 eSIM','Nano pSIM + eSIM','iSIM','Other eSIM');
				
			$options = '<option value="">'.$blank.'</option>';
			$_ary_options = array();
			
			foreach($_options_arr AS $_option_str) {
				$options .= '<option value="'.$_option_str.'" '.( $_default==$_option_str?'selected':'' ).'>'.$_option_str.'</option>';
				$_ary_options[$_option_str] = $_option_str;
			}
		
			#check for older projects taht are using the older options
			$_old_options = array('Regular SIM', 'Micro SIM', 'Nano SIM', 'ESIM', 'Nano SIM + ESIM');
			foreach($_old_options AS $_option_str) {
				if ($_default==$_option_str) {
					$options .= '<option value="'.$_option_str.'" selected>'.$_option_str.'</option>';
					$_ary_options[$_option_str] = $_option_str;
					
					break;
				}
			}
		break;
		case('apn_pdn_type'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="IPv4 Only" '.( $_default=='IPv4 Only'?'selected':'' ).'>IPv4 Only</option>
			<option value="IPv6 Only" '.( $_default=='IPv6 Only'?'selected':'' ).'>IPv6 Only</option>
			<option value="IPv4v6-DualStack" '.( $_default=='IPv4v6-DualStack'?'selected':'' ).'>IPv4v6-DualStack</option>
			';
			$_ary_options = array(
				'IPv4 Only' 			=> 'IPv4 Only',
				'IPv6 Only'				=> 'IPv6 Only',
				'IPv4v6-DualStack' 		=> 'IPv4v6-DualStack',
			);
		break;
		case('brands'):
			global $DB;
			$options = '';
			$qry = $DB->query("
				SELECT *
				FROM info_brands
				ORDER BY custom_order
			");
			$_ary_options = array();		
			while ( $data = $qry->fetch_assoc() ):
				$_ary_options[$data['brand_name']] = $data;
			endwhile;
		break;
		case('trp_online_tool_projects'):	
			global $dbconfig_trp_online_tool;
			
			#connection to TRP Online Tool db
			//$DB_trp_online_tool = mysql_connect($dbconfig_trp_online_tool['server'], $dbconfig_trp_online_tool['username'], $dbconfig_trp_online_tool['password'], true); 
			//mysql_select_db($dbconfig_trp_online_tool['database'],$DB_trp_online_tool);
			$DB_trp = new mysqli($dbconfig_trp_online_tool['server'],$dbconfig_trp_online_tool['username'], $dbconfig_trp_online_tool['password'],$dbconfig_trp_online_tool['database'], (int)$dbconfig_trp_online_tool['port']);
			
			$qry = $DB_trp->query("
				SELECT DISTINCT(p.project_id),v.display_name AS vendor_name, p.project_name, p.vendor_id, p.brand_id, IF(mb_primary.mb_relation_id IS NOT NULL, CONCAT('Multi-Brand (Primary: ',b.display_name,')'),b.display_name) AS brand_name
				FROM projects AS p
				LEFT JOIN vendors AS v ON v.vendor_id=p.vendor_id
				LEFT JOIN brands AS b ON b.brand_id=p.brand_id
				LEFT JOIN mb_relation AS mb_primary ON mb_primary.primary_project_id=p.project_id
				LEFT JOIN mb_relation AS mb_secondary ON mb_secondary.project_id=p.project_id
				WHERE p.is_enabled=1 AND mb_secondary.mb_relation_id IS NULL
				ORDER BY v.display_name, p.project_name, p.brand_id
			");
			$options = '<option value="">'.$blank.'</option>';			
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['project_id'].'" '.( ( $_default == $data['project_id'])?'selected':'' ).'>'.$data['vendor_name'].' '.$data['project_name'].' :: '.$data['brand_name'].'</option>';
				#
				$_ary_options[$data['project_id']] = $data;
			endwhile;
			
			#close connection to TRP Online Tool db
			//mysql_close($DB_trp_online_tool);
		break;
		case('issues_tracker_projects'):	
			global $dbconfig_issues_tracker;
			
			#connection to TRP Online Tool db
			//$DB_issues_tracker = mysql_connect($dbconfig_issues_tracker['server'], $dbconfig_issues_tracker['username'], $dbconfig_issues_tracker['password'], true); 
			//mysql_select_db($dbconfig_issues_tracker['database'],$DB_issues_tracker);
			$DB_issues = new mysqli($dbconfig_issues_tracker['server'],$dbconfig_issues_tracker['username'], $dbconfig_issues_tracker['password'],$dbconfig_issues_tracker['database'], (int)$dbconfig_issues_tracker['port']);

			$qry = $DB_issues->query("
				SELECT p.project_id,o.name AS vendor_name, p.name AS project_name, IF (p.mb_brands IS NOT NULL, 
				(
					SELECT GROUP_CONCAT(brand_name SEPARATOR ', ') AS brands
					FROM info_brands 
					WHERE FIND_IN_SET(brand_id,(REPLACE(p.mb_brands,';',','))) 
				), '') AS brand_name
				FROM projects AS p
				LEFT JOIN oems AS o ON o.oem_id = p.oem_id
				WHERE p.is_enabled=1
				ORDER BY o.name, p.name
			");
			$options = '<option value="">'.$blank.'</option>';			
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['project_id'].'" '.( ( $_default == $data['project_id'])?'selected':'' ).'>'.$data['vendor_name'].' '.utf8_encode($data['project_name']);
				
				if ($data['brand_name']!='') {
					$options .= " :: ".$data['brand_name'];
				}
				
				$options .= '</option>';
				#
				$_ary_options[$data['project_id']] = $data;
			endwhile;
			
			#close connection to TRP Online Tool db
			//mysql_close($DB_issues_tracker);
		break;
		case('android_os_version'):		
			global $DB;
			$qry = $DB->query("
				SELECT *
				FROM info_platform_versions
				WHERE platform='ANDROID'
				ORDER BY custom_order
			");
			$options = '<option value="">'.$blank.'</option>';	
			while ( $data = $qry->fetch_assoc() ):
				$options .= '<option value="'.$data['version_id'].'" '.( ( $_default == $data['version_id'])?'selected':'' ).'>'.$data['version_name'].'</option>';				
				#
				$_ary_options[ $data['version_id'] ] = $data['version_name'];
			endwhile;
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
function app_save_user_preferences($_section, $_args) {
	global $DB_SECURE, $DB_old, $Session;
	
	$_user_preferences = app_users_preferences((int)$Session->user['U_USER_ID'], false, false);
	$_new_preferences = array($_section => $_args);		
	$_final_preferences = array_merge($_user_preferences, $_new_preferences);
	
	//Update user preferences...
	$_sql_ary = array(
		'preferences' => json_encode($_final_preferences),
	);

	$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "users", $_sql_ary);
	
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
*
*/
function app_get_tutorial_link( $_id )
{
	return $_id;
}
/**
*
*/
function app_certification_reuse_data( $_id ){
	$cr_data = array(
		'Not Applicable' => 'Not Applicable',
		'Standalone' => 'Standalone',
		'Module' => 'Module',
		'Integration' => 'Integration',
	);	
	if ($_id==null) {
		$_data = $cr_data;
	}
	else {
		//for this case, we only want to return the $_id option, plus the "Not Applicable" option.  So users do not have any other choices to select in the dropdown menu.
		$_data[$_id] = $cr_data[$_id];
		$_data['Not Applicable']='Not Applicable';
	}
	return $_data;
}
/**
*
*/
function app_device_type_data( $_id ){
	$dt_data = array(
		'Not Applicable' => 'Not Applicable',
		'Handheld' 	=> 'Handheld',
		'Notebook' 	=> 'Notebook',
		'Module' 	=> 'Module',
		'Modem' 	=> 'Modem',
		'Tablet' 	=> 'Tablet',
		'Specialty' => 'Specialty',
		'MIK'		=> 'MIK',
		'SmartHub'	=> 'SmartHub',
		'Smartwatch' => 'Smartwatch',
		'WHP'		=> 'WHP',
	);	
	if ($_id==null) {
		$_data = $dt_data;
	}
	else {
		$_data[$_id] = $dt_data[$_id];
	}
	return $_data;
}
/**
*
*/
function app_brands_data( $_sql_where='' ){
	global $DB_SECURE,$DB_old;

	$_data = false;	
	$_table = array('info_brands' => 'b');
	$_fields = "b.*";
	$_join = array();

	if(is_array($_sql_where)) {
		$query = $_sql_where['query'];
		$queryParams = $_sql_where['queryParams'];
		$queryParamsType = $_sql_where['queryParamsType'];

	} else {
		$query = $_sql_where;
	}

	$_order_by = 'b.custom_order';
	$_sql_array = array(
		'SELECT'		=> $_fields,
		'FROM'			=> $_table,
		'LEFT_JOIN'	=> $_join,
		'WHERE'			=> $query,
		'ORDER_BY'	=> null
	);
	$query = $DB_old->sql_build_query('SELECT', $_sql_array);			
	$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
	$rows = $_result->findAll();
	foreach($rows as $_row){
		$_data[$_row['brand_name'] ] = $_row;
	}

	return $_data;
}
/**
*	get brand data with brand_id as array string
*/
function app_brands_id_data( $_sql_where='' ){
	app_brands_data($_sql_where);
	$_brands_arr = app_brands_data($_sql_where);
	$data_brands = array();
	foreach ($_brands_arr AS $_brand => $_data) {
		$data_brands[$_data['brand_id']] = $_data;
	}
	
	return $data_brands;
}
/**
*
*/
function app_mr_release_data( $_id , $_id_with_open_option_list=null) {
	$mr_data = array(
		'Not Applicable' => 'Not Applicable',
		'Bug Fix-MR' => 'Bug Fix-MR',
		'OS-MR' => 'OS-MR',
		'SMR' => 'SMR',
		'MR-Technology Enablement' => 'MR-Technology Enablement',
		'MR-Out Of Box' => 'MR-Out Of Box'
	);	
	
	$mr_data_retired = array(
		'MR-VoLTE Enablement' => 'MR-VoLTE Enablement'
	);
	
	if ($_id==null) {
		$_data = $mr_data;
		
		//check if a retired option was selected
		if ($_id_with_open_option_list!=null) {
			if (isset($mr_data_retired[$_id_with_open_option_list])) {
				//add in retired option as it was previously selected
				$_data[$_id_with_open_option_list] = $mr_data_retired[$_id_with_open_option_list];
			}
		}
	}
	else {
		$_data[$_id] = $mr_data[$_id];
	}
	return $_data;
}
/**
 * Get user<->project relations , based on 'users_projects' and 'projects_stakeholders' tables
 * Written by Iris Wu
 * @param int 
 * @return mixed info | false
 */
function app_user_project_relation_data($_id=null,$_sql_where='',$_sql_sort='vendor_name',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE, $DB_old;
	
	$_data = false;
	$sqlParams = [];
	$sqlParamsType = "";

	// construct two select and union them
	$_sql = "
		SELECT s.project_id, p.project_name, s.user_id, v.vendor_id, v.vendor_name, 'stakeholder' AS relation_type
		FROM projects_stakeholders s
		LEFT JOIN projects p ON p.project_id = s.project_id
		LEFT JOIN info_vendors v ON v.vendor_id = p.vendor_id";
	
	if (!is_null($_id)) {
		$_sql .= " WHERE s.user_id = ?";
		$sqlParams[] = (int)$_id;
		$sqlParamsType .= "i";

		if (!is_null($_sql_where) && is_array($_sql_where)) {
			$_sql .= " AND " . $_sql_where['query'];
			$sqlParams = array_merge($sqlParams, $_sql_where['queryParams']);
			$sqlParamsType .= $_sql_where['queryParamsType'];
		}
	} else {
		if (!is_null($_sql_where) && is_array($_sql_where)) {
			$_sql .= " WHERE " . $_sql_where['query'];
			$sqlParams = array_merge($sqlParams, $_sql_where['queryParams']);
			$sqlParamsType .= $_sql_where['queryParamsType'];
		}
	}

	$_sql .= " UNION
		SELECT up.project_id, p.project_name, up.user_id, v.vendor_id, v.vendor_name, 'users_project' AS relation_type
		FROM users_projects up
		LEFT JOIN projects p ON p.project_id = up.project_id
		LEFT JOIN info_vendors v ON v.vendor_id = p.vendor_id
		LEFT JOIN projects_stakeholders s ON s.project_id = up.project_id AND s.user_id = up.user_id
		WHERE s.project_id IS NULL AND up.project_charter = 1";
		
	if (!is_null($_id)) {
		$_sql .= " AND up.user_id = ?";
		$sqlParams[] = (int)$_id;
		$sqlParamsType .= "i";
	}
	
	if (!is_null($_sql_where) && is_array($_sql_where)) {
		$_sql .= " AND " . $_sql_where['query'];
		$sqlParams = array_merge($sqlParams, $_sql_where['queryParams']);
		$sqlParamsType .= $_sql_where['queryParamsType'];
	}

	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	
	$query = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
	$_result = $DB_SECURE->query($query, $sqlParams, $sqlParamsType);
	if ($_result->getAffectedRows() > 0) {
		$rows = $_result->findAll();
		$_data = [];
		foreach($rows as $_row){
			$_data[ (int)$_row['project_id'] ] = $_row;
		};
	}

	return $_data;
}
/**
 * Get user<->project relations , based on 'projects_stakeholders' tables
 * Written by Iris Wu
 * @param int 
 * @return mixed info | false
 */
function app_user_deletable($_id,$_sql_where='',$_sql_sort='project_id',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	
	$_data = false;
	$sqlParams = [];
	$sqlParamsType = "";
	
	// construct two select and union them
	$_sql = "
		SELECT s.project_id, 'stakeholder' AS relation_type
		FROM projects_stakeholders s
		WHERE s.user_id = ?";

	$sqlParams[] = (int)$_id;
	$sqlParamsType .= "i";

	if (!is_null($_sql_where) && is_array($_sql_where)) {
		$_sql .= " AND " . $_sql_where['query'];
		$sqlParams = array_merge($sqlParams, $_sql_where['queryParams']);
		$sqlParamsType .= $_sql_where['queryParamsType'];
	}

	$_sql .= " UNION
		SELECT p.project_id, 'owner' AS relation_type
		FROM projects p
		WHERE p.owner_id = ?";

	$sqlParams[] = (int)$_id;
	$sqlParamsType .= "i";

	if (!is_null($_sql_where) && is_array($_sql_where)) {
		$_sql .= " AND " . $_sql_where['query'];
		$sqlParams = array_merge($sqlParams, $_sql_where['queryParams']);
		$sqlParamsType .= $_sql_where['queryParamsType'];
	}
	
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	
	$query = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
	$_result = $DB_SECURE->query($query, $sqlParams, $sqlParamsType);
	if ($_result->getAffectedRows() > 0) {
		$rows = $_result->findAll();
		foreach($rows as $_row){
			$_data[ (int)$_row['project_id'] ] = $_row;
		}
	}
	
	return $_data;
}
/**
 * check if row exist on users_projects table
 * Written by Iris Wu
 * @param int 
 * @return mixed info | false
 */
function app_check_users_projects($_uid, $_pid, $_sql_where = null) {
	global $DB_SECURE;

	$sqlParams = [];
	$sqlParamsType = "";

	$_sql = "
		SELECT project_id
		FROM users_projects
		WHERE project_id = ? AND user_id = ?";

	$sqlParams[] = (int)$_pid;
	$sqlParams[] = (int)$_uid;
	$sqlParamsType .= "ii";

	if (!is_null($_sql_where) && is_array($_sql_where)) {
		$_sql .= " AND " . $_sql_where['query'];
		$sqlParams = array_merge($sqlParams, $_sql_where['queryParams']);
		$sqlParamsType .= $_sql_where['queryParamsType'];
	}

	$result = $DB_SECURE->query($_sql, $sqlParams, $sqlParamsType);
	
	return $result->getAffectedRows() > 0;
}
/**
 * Function: app_active_data(), app_admin_data(), 
 * 					 app_enabled_data()
 * Storing values into arrays for users form template uses
 * Written by Kenny Wong
 */
function app_enabled_data() {
	return array(
		1 => 'Enabled',
		0 => 'Disabled',
	);	
}

function app_admin_data() {
	return array(
		1 => 'Yes',
		0 => 'No',
	);	
}

function app_active_data() {
	return array(
		1 => 'Active',
		0 => 'Inactive',
	);	
}

/**
 * Function generateUsername()
 * Generates an username that hasn't been used in the database based on first and last name
 * @return username
 */
function generateUsername() {
	global $DB_SECURE;
	$_username = false;
	
	/*Four different names combinations
	a- first letter name and full lastname
	b- Full lastname and first letter of name
	c- full last name, four first letter of the name
	d- full name and lastname
	*/        
	$_username_ary = array(
		strtolower(substr(string_unclean_value(string_unclean_value_path(http_get_var('firstname'))), 0, 1) . string_unclean_value(string_unclean_value_path(http_get_var('lastname')))),
		strtolower(string_unclean_value(string_unclean_value_path(http_get_var('lastname'))) . substr(string_unclean_value(string_unclean_value_path(http_get_var('firstname'))), 0, 1)),
		strtolower(string_unclean_value(string_unclean_value_path(http_get_var('lastname'))) . substr(string_unclean_value(string_unclean_value_path(http_get_var('firstname'))), 0, 4)),
		strtolower(string_unclean_value(string_unclean_value_path(http_get_var('firstname'))) . string_unclean_value(string_unclean_value_path(http_get_var('lastname'))))            
	);
	
	# each possible name
	foreach ($_username_ary as $_name) {
		$sql = "
			SELECT u.user_id
			FROM " . DB_TBL_USERS . " AS u
			WHERE u.username = ?";
		
		$sqlParams = [trim($_name)];
		$sqlParamsType = "s";
		
		$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
		$row = $result->findOne();
		
		if (!$row) {
			$_username = $_name;
			break;
		}
	}
	
	# No user name at all? create a random one (admin could change this later)
	$_username = !$_username ? string_random_word() : $_username;        
	return $_username;
}

/*
* Function checkUserNameExist()
* To check whether the user name has been used in the database
* @Return true if username has been used, false otherwise
* Written by Kenny Wong
*/
function checkUserNameExist() {
	global $DB_SECURE;
	
	$_username = http_get_var('username');
	
	$sql = "
		SELECT u.user_id
		FROM " . DB_TBL_USERS . " AS u
		WHERE u.username = ?";
		
	$sqlParams = [
		trim($_username)
	];
	$sqlParamsType = "s";
	
	$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
	$_row = $result->findOne();
	
	return ($_row) ? true : false;
}

/*
* Function checkVendorNameExist()
* To check whether the vendor name has been used in the database
* @Return true if vendorname has been used, false otherwise
* Written by Kenny Wong
*/
function checkVendorNameExist() {
	global $DB_SECURE;
	
	$_vendor = http_get_var('vendorname');
	$_id = http_get_var('id');
	
	$sql = "
		SELECT v.vendor_id
		FROM " . DB_TBL_VENDORS . " AS v
		WHERE v.vendor_name = ? AND v.vendor_id <> ?";
		
	$sqlParams = [
		trim($_vendor),
		$_id
	];
	$sqlParamsType = "ss"; // Assuming vendor_id is a string. If it's an integer, change to "si"
	
	$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
	$_row = $result->findOne();
	
	//debug_screen($_row, true); // Commented out as in the original code
	
	return ($_row) ? true : false;
}

/*
* Function app_modules_data()
* Getting database values from the modules table
* @param int modules_id
* @Return modules database info will be returned
* Written by Kenny Wong
*/
function app_modules_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;

	$_data = false;
	$_fields = 'm.*';
	$_table = array('info_modules' => 'm');
	$_join = array();
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "module_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(module_id) AS total';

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
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();

		foreach( $rows as $_row) {
			$_data[ (int)$_row['module_id'] ] = $_row;
		}

	}
	return $_data;
}

/**
 * Getting users_references database information
 * @param int User ID
 * @return mixed User references information
 * Written by Kenny Wong
 */
function app_users_references_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='user_id',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = "u.*";
	}
	$_table = array('users_references' => 'u');
	$_join = array(
	);		
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "user_id=".(int)$_id.($_sql_where==''?'':' AND '.$_sql_where)
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$_result = $DB_SECURE->query($q);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(user_id) AS total';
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
			$_total = (int) $_result->getAffectedRows();	
		}else{
			$_data = $_result->findOne();
			$_total = (int) $_data['total'];
		}
		return $_total;	
	}else{
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $_sql_where,
			'GROUP_BY'	=> $_sql_group,
			'ORDER_BY'	=> $_sql_sort
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);			
		$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
		$_result = $DB_SECURE->query($q);
		$rows = $_result->findAll();
		foreach($rows as $_row){
			$_data[ (int)$_row['user_id'] ] = $_row;
		}
	}
	return $_data;
}
/**
 * return all accessible modules with full module name
 * Written by Iris Wu
 * @param int 
 * @return mixed info | false
 */
function app_get_module_names($_arr_modules_permission,$_arr_module_names,$_return_field='name'){
	global $DB;
	#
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
/*
* Function app_schedule_fields()
* Getting database values from the schedule fields table
* @param text field type (date, text)
* @Return array of schedule fields
* Written by Iris Wu
*/
function app_schedule_fields($_field_type='',$_sql_where='',$_sql_group='',$_sql_sort='custom_order',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	$_fields = 'sf.*';
	$_table = array('info_schedule_fields' => 'sf');
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	
	#field type specific?
	if( ( $_field_type != '' ) ){		
		$_sql_where = ($_sql_where=='')?"type='".$_field_type."'":$_sql_where." AND type='".$_field_type."'";		
	}
	
	#only want enabled items
	$_sql_where = ($_sql_where=='')?"enabled=1":$_sql_where." AND enabled=1";	
	
	$_sql_array = array(
		'SELECT'		=> $_fields,
		'FROM'			=> $_table,
		'WHERE'			=> $_sql_where,
		'GROUP_BY'	=> $_sql_group,
		'ORDER_BY'	=> $_sql_sort
	);
	$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);			
	$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
	$_result = $DB_SECURE->query($q);
	$rows = $_result->findAll();
	foreach($rows as $_row){
		$_data[ (int)$_row['field_id'] ] = $_row;
	};
	return $_data;
}
/*
* Function app_schedule_items()
* Getting database values from the schedule items table
* @param (int) project id
* @Return array of schedule items
* Written by Iris Wu
*/
function app_schedule_items($_project_id, $_sql_where='',$_sql_group='',$_sql_sort='transaction_id DESC',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB_SECURE,$DB_old;
	#
	$_data = false;
	$_fields = 'psi.*,CONCAT(u.firstname," ",u.lastname) AS username';
	$_table = array('project_schedule_items' => 'psi');
	$_join = array(
		array(
			'FROM'=> array( 'users' => 'u' ),
			'ON'	=> 'u.user_id=psi.user_id'
		)
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;	
	
	$_sql_where = (empty($_sql_where))?'project_id='.$_project_id:$_sql_where.' AND project_id='.$_project_id;
	
	$_sql_array = array(
		'SELECT'		=> $_fields,
		'FROM'			=> $_table,
		'LEFT_JOIN'		=> $_join,
		'WHERE'			=> $_sql_where,
		'GROUP_BY'	=> $_sql_group,
		'ORDER_BY'	=> $_sql_sort
	);
	
	$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
	$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
	$_result = $DB_SECURE->query($q);
	$rows = $_result->findAll();
	foreach($rows as $_row){
		$_data[ (int)$_row['transaction_id'] ][(int)$_row['field_id']] = $_row;
	}

	return $_data;
}
/*
* Function app_all_schedule_items()
* Getting database values from the schedule items table
* @param (int) project id
* @Return array of schedule items
* Written by Iris Wu
*/
function app_all_schedule_items($_project_id=null, $_sql_where='',$_sql_group='',$_sql_sort='transaction_id DESC',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB, $DB_SECURE, $DB_old;
	#
	$_data = false;
	$_fields = 'psi.*,sf.type AS field_type,p.certification_reuse,p.tier_id,p.brand,p.project_name,v.vendor_name,p.device_type,p.consumer,p.platform_id,p.multibrand,mr.release_name,sf.name AS field_name';
	$_table = array('project_schedule_items' => 'psi');
	$_join = array(
		array(
			'FROM'=> array( 'info_schedule_fields' => 'sf' ),
			'ON'	=> 'psi.field_id=sf.field_id'
		),
		array(
			'FROM'=> array( 'projects' => 'p' ),
			'ON'	=> 'psi.project_id=p.project_id'
		),
		array(
			'FROM'=> array( 'info_vendors' => 'v' ),
			'ON'	=> 'p.vendor_id=v.vendor_id'
		),
		array(
			'FROM'=> array( 'info_maintenance_releases' => 'mr' ),
			'ON'	=> 'p.release_id=mr.release_id'
		)
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;	
	
	$_sql_where = ($_project_id==null)?$_sql_where:(empty($_sql_where)?'project_id='.$_project_id:$_sql_where.' AND project_id='.$_project_id);
	
	$_sql_array = array(
		'SELECT'		=> $_fields,
		'FROM'			=> $_table,
		'LEFT_JOIN'		=> $_join,
		'WHERE'			=> $_sql_where,
		'GROUP_BY'	=> $_sql_group,
		'ORDER_BY'	=> $_sql_sort
	);
	
	$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
    
	$query = $DB->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
	$_result = $DB_SECURE->query($query);
	$rows = $_result->findAll();
	
	foreach($rows as $_row){
		$_data[(int)$_row['project_id']][ (int)$_row['transaction_id'] ][(int)$_row['field_id']] = $_row;
	}

	return $_data;
}
/*
* Function app_schedule_transaction_id()
* Getting database values from the project_schedule_items to get the last used transaction_id for the specified project
* @param int field (project_id)
* @Return int transaction_id
* Written by Iris Wu
*/
function app_schedule_transaction_id($project_id) {
	global $DB,$DB_SECURE,$DB_old;
	$_table = array('project_schedule_items' => 'psi');
	$_sql_array = array(
		'SELECT'		=> 'MAX(transaction_id) AS transaction_id',
		'FROM'			=> $_table,
		'WHERE'			=> 'project_id=?'
	);

	$queryParams = [(int)$project_id];
	$queryParamsType = "i";
	
	$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
	$query = $DB_old->sql_query_limit($_sql, 0);
	$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
	$_data = $_result->findOne();
	if ($_data['transaction_id'] == null)
		return 1;
	else
		return $_data['transaction_id']+1;
}
/**
 * Gets WO data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_wo_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='v.vendor_name,p.project_name,psi.WO_id',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='', $_field_id='item_id' ){
	global $DB,$DB_old;

	$_fields = 'psi.*,p.project_name,p.details AS project_details, p.vendor_id,p.model_name,p.model_number,p.oem_codename,p.msa,p.nda,p.consumer,p.project_type_id,p.release_type,p.submission_date,p.revision_date,p.tier_id,p.status,p.platform_id,p.multibrand,p.parent_id,p.device_type,p.release_type,p.certification_reuse,p.brand,p.brand_supported,p.release_id,v.vendor_name,mr.release_name,sf.name AS iteration_name,sf.trp_phase_id,
	t.tier_name,po.po_name, po.po_number,dc.device_category_name AS device_category';
	$_table = array('project_schedule_items' => 'psi');
	$_join = array(
		array(
			'FROM'=> array( 'projects' => 'p' ),
			'ON'	=> 'p.project_id=psi.project_id'
		),
		array(
			'FROM'=> array( 'info_vendors' => 'v' ),
			'ON'	=> 'p.vendor_id=v.vendor_id'
		),
		array(
			'FROM'=> array( 'info_maintenance_releases' => 'mr' ),
			'ON'	=> 'mr.release_id=p.release_id'
		),
		array(
			'FROM'=> array( 'info_schedule_fields' => 'sf' ),
			'ON'	=> 'sf.field_id=psi.field_id'
		),
		array(
			'FROM'=> array( 'info_tiers' => 't' ),
			'ON'	=> 'p.tier_id=t.tier_id'
		),
		array(
			'FROM'=> array( 'info_po' => 'po' ),
			'ON'	=> 'psi.po_id=po.po_id'
		),
		array(
			'FROM'=> array( 'info_device_categories' => 'dc' ),
			'ON'	=> 'p.device_category_id=dc.device_category_id'
		)
	);		
	
	#####WHERE CLAUSE subquery result#####
	#look for standard WO
	$_sql = "
		SELECT 
			project_id,
			MAX(transaction_id) AS transaction_id
		  FROM
			project_schedule_items 
		  WHERE WO_status IS NOT NULL 
			AND field_id <> 12 
		  GROUP BY project_id";
	$_result = $DB->query($_sql);
	$_where_clause_project_id = array();
	while ( $_row = $_result->fetch_assoc() ):
		$_where_clause_project_id[] = $_row;
	endwhile;
	$_where_clause_project_id_implode = implode(', ', array_map(function ($arr) {
	  return "(".$arr['project_id'].",".$arr['transaction_id'].")";
	}, $_where_clause_project_id));
	
	#look for standard WO
	$_where_base = "(psi.project_id, transaction_id) IN 
				(".$_where_clause_project_id_implode.")
				AND WO_status IS NOT NULL AND WO_status > 0 ";
	
/*	
	#look for standard WO
	$_where_base = "(psi.project_id, transaction_id) IN 
				( SELECT * FROM 
					(
						SELECT project_id, MAX(transaction_id) 
						FROM project_schedule_items 
						WHERE WO_status IS NOT NULL AND field_id<>12
						GROUP BY project_id
					) AS subquery
				)
				AND WO_status IS NOT NULL AND WO_status > 0 "; 
	*/
	
	#look for custom WO	
	$_sql = "
		SELECT 
		  WO_id,
		  MAX(transaction_id) AS transaction_id
		FROM
		  project_schedule_items 
		WHERE field_id = 12 
		GROUP BY WO_id ";
	$_result = $DB->query($_sql);
	$_where_clause_wo_id = array();
	while ( $_row = $_result->fetch_assoc() ):
		$_where_clause_wo_id[] = $_row;
	endwhile;
	$_where_clause_wo_id_implode = implode(', ', array_map(function ($arr) {
	  return "('".$arr['WO_id']."',".$arr['transaction_id'].")";
	}, $_where_clause_wo_id));
	
	#look for custom WO		  
	$_where_base_custom = "(psi.WO_id, transaction_id) IN 
		( ".$_where_clause_wo_id_implode.")
		AND WO_status IS NOT NULL AND WO_status > 0 ";
				
	/*
	#look for custom WO		  
	$_where_base_custom = "(psi.WO_id, transaction_id) IN 
				(	SELECT * FROM
					(
						SELECT WO_id, MAX(transaction_id) 
						FROM project_schedule_items 
						WHERE field_id=12
						GROUP BY WO_id
					) AS subquery
				)
				AND WO_status IS NOT NULL AND WO_status > 0 ";
	*/
				  
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	
	####pull complex data tables into arrays to reduce JOIN in SELECT statement to reduce loading speed#####
	#get all project_stakeholders with id=6 from database first.
	$_sql = "
		SELECT project_id, name, user_id
		FROM projects_stakeholders
		WHERE label_id=6";
	$_result = $DB->query($_sql);
	$_device_leads = array();
	while ( $_row = $_result->fetch_assoc() ):
		$_device_leads[$_row['project_id']] = $_row;
	endwhile;
	
	#get all lab_lead from project_schedule_items first
	$_sql = "
		SELECT 
		  DISTINCT JSON_FAST (psi.value, 'lab_lead') AS lab_lead,
		  CONCAT(u.firstname, ' ', u.lastname) name 
		FROM
		  project_schedule_items AS psi 
		  LEFT JOIN users AS u 
			ON u.user_id = JSON_FAST (psi.value, 'lab_lead') 
		WHERE psi.value LIKE '%lab_lead%' ";
	$_result = $DB->query($_sql);
	$_lab_leads = array();
	while ( $_row = $_result->fetch_assoc() ):
		$_lab_leads[(int) $_row['lab_lead']] = $_row['name'];
	endwhile;
	
	#get all wo_invoices rows
	$_sql = "
		SELECT WO_id, invoice_price, invoice_year, invoice_month
		FROM wo_invoices";
	$_result = $DB->query($_sql);
	$_wo_invoices = array();
	while ( $_row = $_result->fetch_assoc() ):
		$_wo_invoices[$_row['WO_id']] = $_row;
	endwhile;
	
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $_where_base." AND project_id=".$_id .(!empty($_sql_where)?' AND '.$_sql_where:''),
			'GROUP_BY'	=> $_sql_group,
			'ORDER_BY'	=> $_sql_sort
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$_result = $DB->query($q);
		$_data = $_result->fetch_assoc();
		
		#lab/device lead
		if ($_row['project_id'] > 0) {
			$_data['lab_lead_name'] = $_device_leads[$_row['project_id']]['name'];
		} else {
			$_data['lab_lead_name'] = $_lab_leads[(int) $_row['lab_lead']];
		}
		
		#WO_id data
		$_data['invoice_price'] = $_wo_invoices[$_row['WO_id']]['invoice_price'];
		$_data['invoice_year'] = $_wo_invoices[$_row['WO_id']]['invoice_year'];
		$_data['invoice_month'] = $_wo_invoices[$_row['WO_id']]['invoice_month'];
		
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(' . (string)$_field_id . ') AS total';
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> '('.$_where_base.(!empty($_sql_where)?' AND '.$_sql_where:'').') OR ('.$_where_base_custom.(!empty($_sql_where)?' AND '.$_sql_where:'').')'
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$_result = $DB->query($_sql);
		if( !empty( $_sql_group ) ){
			$_total = (int) $_result->num_rows;	
		}else{
			$_data = $_result->fetch_assoc();
			$_total = (int) $_data['total'];
		}	
		if ($_result) {
			mysqli_free_result($_result);
		}

		return $_total;	
	}else{
		#standard WO
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> '('.$_where_base.(!empty($_sql_where)?' AND '.$_sql_where:'').') OR ('.$_where_base_custom.(!empty($_sql_where)?' AND '.$_sql_where:'').')',
			'GROUP_BY'	=> $_sql_group,
			'ORDER_BY'	=> $_sql_sort
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );

		$_result = $DB->query($q);
		while ( $_row = $_result->fetch_assoc() ):	
			$_data[ (int)$_row['item_id'] ] = $_row;
			//extract json data in 'value'
			$_value = json_decode( $_row['value'] ,true );
			$_data[ (int)$_row['item_id'] ]['start_date'] = $_value['start'];
			$_data[ (int)$_row['item_id'] ]['end_date'] = $_value['end'];
			$_data[ (int)$_row['item_id'] ]['scope_define'] = $_value['scope_define'];
			$_data[ (int)$_row['item_id'] ]['trp_version'] = $_value['trp_version'];
			$_data[ (int)$_row['item_id'] ]['sim_version'] = $_value['sim_version'];
			$_data[ (int)$_row['item_id'] ]['primary_brand'] = $_value['primary_brand'];
			$_data[ (int)$_row['item_id'] ]['inscope_test_areas'] = $_value['inscope_test_areas'];
			$_data[ (int)$_row['item_id'] ]['issue_verification'] = $_value['issue_verification'];
			$_data[ (int)$_row['item_id'] ]['lab_lead'] = $_value['lab_lead'];
			$_data[ (int)$_row['item_id'] ]['details'] = $_value['details'];
			$_data[ (int)$_row['item_id'] ]['certification_reuse'] = (($_row['certification_reuse']==null OR $_row['certification_reuse']=='')?'Standalone':$_row['certification_reuse']);
			
			//add lab_lead_name
			if ($_row['project_id'] > 0) 
				$_data[ (int)$_row['item_id'] ]['lab_lead_name'] = $_device_leads[$_row['project_id']]['name'];
			else {
				$_data[ (int)$_row['item_id'] ]['lab_lead_name'] = $_lab_leads[(int) $_row['lab_lead']];
			}
			
			//WO_id data
			$_data[ (int)$_row['item_id'] ]['invoice_price'] = $_wo_invoices[$_row['WO_id']]['invoice_price'];
			$_data[ (int)$_row['item_id'] ]['invoice_year'] = $_wo_invoices[$_row['WO_id']]['invoice_year'];
			$_data[ (int)$_row['item_id'] ]['invoice_month'] = $_wo_invoices[$_row['WO_id']]['invoice_month'];
			
			//extract inscope_test_areas and get price for each scope
			$_inscope_test_areas = json_decode($_value['inscope_test_areas'],true);
			$total_price = 0;
			
			#check if this is a MR project, if so, then force scope to be regression.
			if ($_data[ (int)$_row['item_id'] ]['release_id'] > 1 AND $_row['trp_phase_id']==3) {
				$_trp_phase_id =  5;
			}
			else {
				$_trp_phase_id = $_row['trp_phase_id'];
			}
			foreach($_inscope_test_areas AS $_brand_id => $_inscope_test_areas) {
				$_mb_scope = ($_brand_id==$_value['primary_brand']?'primary':'secondary');
				$_phase_id = app_trp_scope_name_by_id($_trp_phase_id, $_mb_scope);
				
				#if WO_id is available, use WO id as reference
				if ($_row['WO_id'] != null AND $_row['WO_id'] != '') {
					$WO_info = explode("-",$_row['WO_id']);
					$_lab_id = app_labs_by_acronym_data($WO_info[0]);	
				}
				else {
					
					$_lab_info = app_dl_lab_references_data($_row['dl_id']);
					$_lab_id = $_lab_info['lab_id'];
				}
				if ($_inscope_test_areas =='') {
					$price = 0;
				}
				else {
					$price = app_scope_price_data($_value['trp_version'],$_row['tier_id'],$_data[ (int)$_row['item_id'] ]['certification_reuse'],$_brand_id,$_phase_id,$_inscope_test_areas,$_lab_id);
				}

				$_data[ (int)$_row['item_id'] ]['scope_price'][$_brand_id] = $price;
				$total_price += $price;
			}
			
			#check if issue verification is inscope
			if ($_value['issue_verification']==1) 
			{
				$issue_verification_price = app_scope_price_data($_value['trp_version'],0,'issue_verification',0,0,0,$_lab_id);
				$total_price += $issue_verification_price;
				
			}

			$_data[ (int)$_row['item_id'] ]['scope_price']['total'] = $total_price;
		endwhile;
	}
	if ($_result) {
		mysqli_free_result($_result);
	}

	return $_data;
}
/**
 * Gets all latest schedule data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_schedule_data($_id=null,$_sql_where='',$_days_limit=0,$_sql_group='',$_sql_sort='v.vendor_name,p.project_name,psi.WO_id',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='', $_field_id='item_id' ){
	global $DB,$DB_SECURE,$DB_old;
	#

	$_fields = 'psi.*,p.project_name,p.vendor_id,p.model_name,p.model_number,p.oem_codename,p.msa,p.nda,p.consumer,p.project_type_id,p.submission_date,p.revision_date,p.tier_id,p.status,p.platform_id,p.multibrand,p.parent_id,p.device_type,p.release_type,p.certification_reuse,p.brand,p.brand_supported,p.release_id,p.details AS "project_details",v.vendor_name,mr.release_name,sf.name AS iteration_name,sf.trp_phase_id,JSON_FAST(value,"start") AS start_date,JSON_FAST(value,"end") AS end_date,t.tier_name,dc.device_category_name AS device_category';

	$_table = array('project_schedule_items' => 'psi');
	$_join = array(
		array(
			'FROM'=> array( 'projects' => 'p' ),
			'ON'	=> 'p.project_id=psi.project_id'
		),
		array(
			'FROM'=> array( 'info_vendors' => 'v' ),
			'ON'	=> 'p.vendor_id=v.vendor_id'
		),
		array(
			'FROM'=> array( 'info_maintenance_releases' => 'mr' ),
			'ON'	=> 'mr.release_id=p.release_id'
		),
		array(
			'FROM'=> array( 'info_schedule_fields' => 'sf' ),
			'ON'	=> 'sf.field_id=psi.field_id'
		),
		array(
			'FROM'=> array( 'info_tiers' => 't' ),
			'ON'	=> 'p.tier_id=t.tier_id'
		),
		array(
			'FROM'=> array( 'info_device_categories' => 'dc' ),
			'ON'	=> 'p.device_category_id=dc.device_category_id'
		)
	);	
	
	/** WHERE CLAUSE subquery result */
	// look for standard WO
	$_sql = "
		SELECT 
		project_id, 
		MAX(transaction_id) AS transaction_id
		FROM project_schedule_items 
		WHERE field_id<>?
		GROUP BY project_id";
	
	$queryParams = [12];	
	$queryParamsType = "i";
	
	// do we have days limit? if yes, we only fetch max trans id within the date range
	if ($_days_limit > 0) {
		$_sql = "
			SELECT 
					project_id, 
					MAX(transaction_id) AS transaction_id
			FROM project_schedule_items 
			WHERE field_id <> ? 
			AND date_added > NOW() - INTERVAL ? DAY
			GROUP BY project_id";

		$queryParams = [12, (int)$_days_limit];	
		$queryParamsType = "ii";
	}
	$_result = $DB_SECURE->query($_sql, $queryParams, $queryParamsType);
	$rows = $_result->findAll();
	
	$_where_clause_project_id = [];
	foreach($rows as $_row){
		$_where_clause_project_id[] = $_row;
	}
	
	$_where_clause_project_id_implode = implode(', ', array_map(function ($arr) {
	  return "(".$arr['project_id'].",".$arr['transaction_id'].")";
	}, $_where_clause_project_id));
	
	#look for standard WO
	$whereClause = '';
	$queryParams = [];	
	$queryParamsType = '';

	if($_where_clause_project_id_implode != '') {
		$whereClause .= "(psi.project_id, transaction_id) IN ($_where_clause_project_id_implode)";
	}

	if(is_array($_sql_where) && !empty($_sql_where['query'])) {
		$whereClause .= ((!empty($whereClause))? ' AND ' : '') . $_sql_where['query'];
		$queryParams = $_sql_where['queryParams'];
		$queryParamsType = $_sql_where['queryParamsType'];
	}
	
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	
	if((int)$_id > 0){
		$whereClause .= (!empty($whereClause))? ' AND ' : '' . "project_id=?";
		$queryParams[] = (int)$_id;
		$queryParamsType .= "i";

		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $whereClause,
			'GROUP_BY'	=> $_sql_group,
			'ORDER_BY'	=> $_sql_sort
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$_result = $DB_SECURE->query($q, $queryParams, $queryParamsType);
		$_data = $_result->findOne();
		
		// get projects stakeholder	
		$sql = '
			SELECT CONCAT(u.firstname," ",u.lastname) AS device_lead_name,u.user_id AS dl_id, ps.project_id
			FROM projects_stakeholders AS ps
			LEFT JOIN users AS u ON u.user_id=ps.user_id
			WHERE ps.label_id=6 AND ps.project_id='. $_id;
		$_result = $DB->query($sql);
		$_project_dls = array();
		while($row = $_result->fetch_assoc()){
			$_project_dls[$row['project_id']] = $row;
		}

		$sql = '
			SELECT 
				CONCAT(u.firstname, " ", u.lastname) AS device_lead_name,
				u.user_id AS dl_id, 
				ps.project_id
			FROM projects_stakeholders AS ps
			LEFT JOIN users AS u ON u.user_id = ps.user_id
			WHERE ps.label_id = ? AND ps.project_id = ?';

		$sqlParams = [
			6,
			(int)$_id
		];
		$sqlParamsType = "ii";

		$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$_project_dls = array();
		foreach ($rows as $row) {
			$_project_dls[$row['project_id']] = $row;
		}
		
		$_data['device_lead_name'] = $_project_dls[$_id]['device_lead_name'];
		$_data['dl_id'] = $_project_dls[$_id]['dl_id'];
		
	}elseif( (int)$_id < 0 ){
		// assume we want the total number of rows
		$_fields = 'COUNT(' . (string)$_field_id . ') AS total';

		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $whereClause
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);

		$_result = $DB_SECURE->query($_sql, $queryParams, $queryParamsType);

		if( !empty( $_sql_group ) ){
			$_total = (int) $_result->getAffectedRows();	
		}else{
			$_data = $_result->findOne();
			$_total = (int) $_data['total'];
		}	

		return $_total;	
	}else{
		// get projects stakeholder data first	
		$sql = '
			SELECT 
					CONCAT(u.firstname, " ", u.lastname) AS device_lead_name,
					u.user_id AS dl_id, 
					ps.project_id
			FROM projects_stakeholders AS ps
			LEFT JOIN users AS u ON u.user_id = ps.user_id
			WHERE ps.label_id = ?';

		$sqlParams = [6];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$_project_dls = [];
		foreach ($rows as $row) {
			$_project_dls[$row['project_id']] = $row;
		}	
		
		// standard WO
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $whereClause,
			'GROUP_BY'	=> $_sql_group,
			'ORDER_BY'	=> $_sql_sort
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);

		$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
		$_result = $DB_SECURE->query($q, $queryParams, $queryParamsType);
		$rows = $_result->findAll();	

		$_data = [];
		foreach($rows as $_row){
			$_data[ (int)$_row['item_id'] ] = $_row;
			//extract json data in 'value'
			$_value = json_decode( $_row['value'] ,true );
			$_data[ (int)$_row['item_id'] ]['start_date'] = $_value['start'];
			$_data[ (int)$_row['item_id'] ]['end_date'] = $_value['end'];
			$_data[ (int)$_row['item_id'] ]['scope_define'] = $_value['scope_define'];
			$_data[ (int)$_row['item_id'] ]['trp_version'] = $_value['trp_version'];
			$_data[ (int)$_row['item_id'] ]['sim_version'] = $_value['sim_version'];
			$_data[ (int)$_row['item_id'] ]['primary_brand'] = $_value['primary_brand'];
			$_data[ (int)$_row['item_id'] ]['inscope_test_areas'] = $_value['inscope_test_areas'];
			$_data[ (int)$_row['item_id'] ]['issue_verification'] = $_value['issue_verification'];
			$_data[ (int)$_row['item_id'] ]['eUAT'] = $_value['eUAT'];
			$_data[ (int)$_row['item_id'] ]['lab_lead'] = $_value['lab_lead'];
			$_data[ (int)$_row['item_id'] ]['details'] = $_value['details'];
			$_data[ (int)$_row['item_id'] ]['certification_reuse'] = (($_row['certification_reuse']==null OR $_row['certification_reuse']=='' OR $_row['certification_reuse']=="Not Applicable")?'Standalone':$_row['certification_reuse']);
			
			#add in device lead data
			$_data[ (int)$_row['item_id'] ]['device_lead_name'] = $_project_dls[$_row['project_id']]['device_lead_name'];
			$_data[ (int)$_row['item_id'] ]['dl_id'] = $_project_dls[$_row['project_id']]['dl_id'];
			
			//extract inscope_test_areas and get price for each scope
			$_inscope_test_areas = json_decode($_value['inscope_test_areas'],true);
			$total_price = 0;
			
			#check if this is a MR project, if so, then force scope to be regression.
			if ($_data[ (int)$_row['item_id'] ]['release_id'] > 1 AND $_row['trp_phase_id']==3) {
				$_trp_phase_id =  5;
			}
			else {
				$_trp_phase_id = $_row['trp_phase_id'];
			}
		}
	}

	return $_data;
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
/**
 * Gets trp versions list
 * 
 * @param trp source url 
 * @return mixed array
 */
function app_trp_ver_data($trp_source_url ){
	// include('php_libraries/database/database.php');
	global $dbconfig_trp_online_tool;
	
	//connect to trp online tool DB	
	$DB_SECURE_TRP = new Database($dbconfig_trp_online_tool['server'],$dbconfig_trp_online_tool['username'], $dbconfig_trp_online_tool['password'],$dbconfig_trp_online_tool['database'], (int)$dbconfig_trp_online_tool['port']);
	
	
	//This script get TRP information in a json format
	//each version
	//each test phase (VR, V1, V2)
	//each brand 
	//primary ->each test area inscope?, secondary ->each test area inscope?	
		
	#phases VR, V1, V2
	$phases = array(1,3,5,6);
	
	#format to TRP tier_id
	$tier = $_GET['tier'];
	if ($tier <= 2)
		$tier = 1;
	elseif ($tier <= 4)
		$tier = 2;
	elseif ($tier == 5)
		$tier = 3;
		
	#ue/sim program
	if ($tier == 6) {
		$ue_program = 0;
		$sim_program = 1;
	}
	else {
		$ue_program = 1;
		$sim_program = 0;
	}
	
	$category = $_GET['category'];
	$brands = explode(",",$_GET['brands']);
	
	#scope array brand->version->phase->primary/secondary
	$scope_arr = array();
	
	//get all TRP versions
	$sqlSELECT = "
		SELECT *
		FROM versions
		ORDER BY version_id DESC";
		
	$result = $DB_SECURE_TRP->query($sqlSELECT);
	$rows = $result->findAll();
	foreach($rows as $row) {
		$_version_id = $row['version_id'];
		
		#if category is not provided, then only return trp version list
		if ($category=='' ) {
			$scope_arr[$_version_id] = $row['display_name'];
		}
		else {		# if category is provided, then get trp scope
		
			foreach($brands AS $_brand_id) {
				//check for test scope in each phase (VR,V1,V2)
				foreach($phases AS $_phase_id) {
					$sqlSELECT = "
						SELECT  
								tc.tcg_subject,  
								ts.display_name AS 'test_area_name',
								COUNT(tc.test_case_id) AS tc_count
						FROM
								test_cases AS tc 
								LEFT JOIN tcg_subjects AS ts 
										ON ts.tcg_subject_id = tc.tcg_subject 
								LEFT JOIN device_category AS dc 
										ON dc.display_name = ? 
						WHERE tc.tier >= ? 
								AND tc.inscope_device_category LIKE CONCAT('%,', dc.device_category_id, ',%') 
								AND tc.inscope_brands LIKE ?
								AND (tc.inscope_phases LIKE ? " . $_include_special_scope . ")
								AND tc.version_control LIKE ? 
								AND " . ($ue_program == 1 ? "ue_program = 1" : "sim_program = 1") . "
						GROUP BY tc.tcg_subject
						ORDER BY ts.display_name";

						$queryParams = [
							$category,
							($tier == 6 ? 1 : (int)$tier),
							'%,' . $_brand_id . ',%',
							'%,' . $_phase_id . ',%',
							'%,' . $_version_id . ',%'
						];
						$queryParamsType = "sisss";

					$resultTemp = $DB_SECURE_TRP->query($sqlSELECT, $queryParams, $queryParamsType);
					if($resultTemp->getAffectedRows() > 0) {	
						$test_area_arr = array();
						$tc_count_arr = array();
						while ($rowTemp = $resultTemp->findOne()) {
							$test_area_arr[$rowTemp['tcg_subject']] = $rowTemp['test_area_name'];
							$tc_count_arr[$rowTemp['tcg_subject']] = $rowTemp['tc_count'];
						}
						$scope_arr[$_brand_id][$_version_id]['version_name']=$row['display_name'];
						$scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id]['primary'] = $test_area_arr;
						$scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id]['primary_tc_count'] = $tc_count_arr;
					}
					else {
					$scope_arr[$_brand_id][$_version_id]['version_name']=$row['display_name'];
						$scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id]['primary'] = 'No Scope';
					}
					
					#if this is not VR, we want to ensure RIA and PC-V is listed in the array even through there is 0 test case count
					if ($_phase_id != "1") {
						#check if RIA is inscope
						if (!isset($test_area_arr[15])) {
							$test_area_arr[15]="RIA";
							$tc_count_arr[15]=0;
						}
						
						#check if PC-V is inscope
						if (!isset($test_area_arr[47])) {
							$test_area_arr[47]="PC-V";
							$tc_count_arr[47]=0;
						}
						
						
					}
					
					#for secondary multi-brand scope
					$sqlSELECT = "
						SELECT  
							tc.tcg_subject,
							ts.display_name AS 'test_area_name',
							COUNT(tc.test_case_id) AS tc_count
						FROM
						test_cases AS tc 
						LEFT JOIN tcg_subjects AS ts 
								ON ts.tcg_subject_id = tc.tcg_subject 
						LEFT JOIN device_category AS dc 
								ON dc.display_name = ? 
						WHERE tc.tier >= ? 
								AND tc.inscope_device_category LIKE CONCAT('%,', dc.device_category_id, ',%') 
								AND tc.inscope_brands LIKE ?
								AND tc.inscope_phases LIKE ? 
								AND tc.version_control LIKE ? 
								AND " . ($ue_program == 1 ? "ue_program = 1" : "sim_program = 1") . "
								AND (tc.multibrand_option = 1 OR tc.multibrand_option = 3)
						GROUP BY tc.tcg_subject
						ORDER BY ts.display_name";

					$sqlParams = [
							$category,
							($tier == 6 ? 1 : (int)$tier),
							'%,' . (int)$_brand_id . ',%',
							'%,' . (int)$_phase_id . ',%',
							'%,' . (int)$_version_id . ',%'
					];
					$sqlParamsType = "sisss";

					$resultTemp = $DB_SECURE_TRP->query($sqlSELECT, $sqlParams, $sqlParamsType);
					if($resultTemp->getAffectedRows() > 0) {	
						$test_area_arr = array();
						$tc_count_arr = array();
						while ($rowTemp = $resultTemp->findOne()) {
							$test_area_arr[$rowTemp['tcg_subject']] = $rowTemp['test_area_name'];
							$tc_count_arr[$rowTemp['tcg_subject']] = $rowTemp['tc_count'];
						}
						$scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id]['secondary'] = $test_area_arr;
						$scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id]['secondary_tc_count'] = $tc_count_arr;
					}
					else {
						$scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id]['secondary'] = 'No Scope';
					}
				}			
			}
		}
	}	
	
	return $scope_arr;
	
	#old method using http fetch from trp online tool url
	/*
	$_trp_scope_plain= file_get_contents($trp_source_url);
	$trp_ver = json_decode($_trp_scope_plain,true);
	$trp_ver = $trp_ver['content'];
	
	return $trp_ver;
	*/
}
/**
 * Gets trp scope
 * 
 * @param 
 * @return mixed info | false
 */
function app_trp_scope_data($trp_source_url,$trp_ver_id=null,$category=null,$brands=null,$pc_tier=null,$_sql_where='',$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='', $_field_id='item_id' ){
	global $DB,$DB_SECURE,$DB_old;
	global $data_trp_ver,$device_category,$data_tier,$data_brands_id;

	#get general static data 
	if ($device_category == null) {
		$device_category = app_certification_reuse_data(null);
	}
	
	if ($data_trp_ver == null) {
		$data_trp_ver = app_trp_ver_data($trp_source_url);
	}
	
	if ($data_brands_id == null) {
		$data_brands_id = app_brands_id_data('enabled=1');
	}
	
	if ($data_tier == null) {
		$data_tier = app_tiers_data(null);
	}
	#exclude SIM program for now.
	unset($data_tier[6]);
	
	#check if requesting for specific version
	if ($trp_ver_id==null) {
		#get all available TRP versions
		$_selected_trp_ver = $data_trp_ver;
	}
	else {
		$_selected_trp_ver[$trp_ver_id] = $data_trp_ver[$trp_ver_id];
	}
	$_selected_trp_ver_str = implode(",",array_keys((array)$_selected_trp_ver));
	
	#check if requesting for specific category
	if ( $category==null) {
		$_selected_category = $device_category;
	}
	else {
		$_selected_category = $device_category[$category];
	}
	$_selected_category_str = implode("','",array_keys($_selected_category));
	
	#check if requesting for specific brands
	if ($brands == null) {
		$_selected_brands = $data_brands_id;
	}
	else {
		$_selected_brands = app_brands_id_data('brand_id IN ('.$brands.')');
	}
	$_selected_brands_str = implode(",",array_keys($_selected_brands));
	
	#check if requesting for specific tier
	if ($pc_tier == null) {
		$_selected_tier = $data_tier;
		#remove T1/2/3 (7,8,9)
		unset($_selected_tier[7]);
		unset($_selected_tier[8]);
		unset($_selected_tier[9]);
	}
	else {
		#if selected tier is T1/2/3, cast it to Tier=3
		if ($pc_tier >=7) {
			$pc_tier = 3;
		}
		$_selected_tier = $data_tier[$pc_tier];
	}
	$_selected_tier_str = implode(",",array_keys($_selected_tier));
	
	#get all selected scope from database
	$_sql = "SELECT * FROM info_trp_scope 
			WHERE trp_ver_id IN (". $_selected_trp_ver_str .")
			AND device_category IN ('". $_selected_category_str ."')
			AND brand_id IN (". $_selected_brands_str .")
			AND pc_tier_id IN (". $_selected_tier_str .")
			";
	
	$_result = $DB->query($_sql);
	$_total = (int) $_result->num_rows;	

	#loop through all returned scope from database and store it in array with the same json pattern returned by trp url source
	#tier/device_cat/brand/trp_ver/versionname|version_Data/phase/primary|secondary
	$data_trp_scope = array();
	if ($_total > 0 ) {	#use trp scope from database
		while($_row = $_result->fetch_assoc()){
			$data_trp_scope[$_row['pc_tier_id']][$_row['device_category']][$_row['brand_id']][$_row['trp_ver_id']]['version_name']=$_row['trp_ver_name'];
			$data_trp_scope[$_row['pc_tier_id']][$_row['device_category']][$_row['brand_id']][$_row['trp_ver_id']]['version_data']=json_decode($_row['scope_data'],true);
		}
	}

	#check if any of the selected scope not found from database, if so, then get from trp source url
	$x = 0;
	$y = 0;
	foreach($_selected_tier AS $_pc_tier_id => $_pc_tier_data) {
		foreach($_selected_category AS $_category_name => $_category_data) {
			#exclude "Not Applicable"
			if ($_category_name == "Not Applicable") {
				$_category_name = "Standalone";
			}
			foreach($_selected_brands AS $_brand_id => $_brand_data) {
				foreach($_selected_trp_ver AS $_trp_ver_id => $_trp_ver_data) {
					#if data not found in array, then get it from trp source url
					$_trp_tier_id = app_trp_tier_data($_pc_tier_id);
					if ($data_trp_scope[$_pc_tier_id][$_category_name][$_brand_id][$_trp_ver_id]==null) {	
						#fetch data
						$_trp_scope_plain = file_get_contents($trp_source_url.'&category='.$_category_name.'&brands='.$_brand_id.'&tier='.$_pc_tier_id );
						$_trp_scope_url_data = json_decode($_trp_scope_plain,true);
						$_trp_scope_url_data = $_trp_scope_url_data['content'];
						
						
						#loop through each trp version and check if it already exist, if not, then insert into database
						foreach($_trp_scope_url_data[$_brand_id] AS $_trp_ver => $_scope_data) {
							if ($data_trp_scope[$_pc_tier_id][$_category_name][$_brand_id][$_trp_ver]==null) {
								$scope_data = json_encode($_trp_scope_url_data[$_brand_id][$_trp_ver]['version_data']);
								
								$sql_ary = array(
									'trp_ver_id' 		=> (int)$_trp_ver,
									'trp_ver_name' 		=> (string)$_trp_scope_url_data[$_brand_id][$_trp_ver]['version_name'],
									'device_category' 	=> (string)$_category_name,
									'pc_tier_id' 		=> (int)$_pc_tier_id,
									'trp_tier_id' 		=> (int)$_trp_tier_id,
									'brand_id' 			=> (int)$_brand_id,
									'scope_data' 		=> (string) $scope_data
								);			

								#Run SQL query
								$build_insert_result = $DB_old->sql_build_array_secure("INSERT", "info_trp_scope", $sql_ary);

								$DB_SECURE->query(
									$build_insert_result['query'],
									$build_insert_result['queryParams'],
									$build_insert_result['queryParamsType']
								);
								unset($sql_ary);
								$x++;
							}
							else {
								$y++;
							}
						}
						
						#store scope data into array
						$data_trp_scope[$_pc_tier_id][$_category_name][$_brand_id]=$_trp_scope_url_data[$_brand_id];
					}
					else {
						$y++;
					}
					
				}
			}
		}
	}
	return $data_trp_scope;
}
/**
 * Gets trp scope
 * 
 * @param int pc_tier_id
 * @return mixed int | array
 */
function app_trp_tier_data($pc_tier_id=null){
	#tier lookup array pc_tier_id=>trp_tier_id
	$tier_lookup = array(
		1 => 1,
		2 => 1,
		3 => 2,
		4 => 2,
		5 => 3,
		6 => 1
	);
	if ($pc_tier_id==null) {
		return $tier_lookup;
	}
	else {
		return $tier_lookup[$pc_tier_id];
	}
}
/**
 * Get TRP phase names
 * 
 * @param int
 * @return array
 */
function app_trp_scope_name_data(){
	$scope_names = array(
		'VR' 		=> array('name'=>'VR','trp_phase'=>1,'mb'=>'primary'),
		'full' 		=> array('name'=>'Full','trp_phase'=>3,'mb'=>'primary'),
		'full_mb' 	=> array('name'=>'Full (MB)','trp_phase'=>3,'mb'=>'secondary'),
		'reg' 		=> array('name'=>'Reg','trp_phase'=>5,'mb'=>'primary'),
		'reg_mb' 	=> array('name'=>'Reg (MB)','trp_phase'=>5,'mb'=>'secondary'),
		'mrv1' 		=> array('name'=>'MR-V1','trp_phase'=>6,'mb'=>'primary'),
		'mrv1_mb' 	=> array('name'=>'Reg (MB)','trp_phase'=>6,'mb'=>'secondary'),
	);
	
	return $scope_names;
}
/**
 * Get TRP phase name by id
 * 
 * @param int
 * @return array
 */
function app_trp_scope_name_by_id($trp_phase_id, $mb_scope){
	$data_trp_scope_name = app_trp_scope_name_data();
	
	foreach ($data_trp_scope_name AS $_id => $_data) {
		if ($_data['trp_phase']==$trp_phase_id AND $_data['mb']==$mb_scope) {
			$return_data= $_id;
			break;
		}
	}
	return $return_data;
}
/**
 * Get TRP test area names (id => name) for a brand/version, merged from the given phases in order.
 * Phases without scope are stored as the string 'No Scope' and are skipped.
 *
 * @param array $_version_data  $trp_scope['content'][brand][version]['version_data']
 * @param string $_mb_scope     'primary' or 'secondary'
 * @param array $_phase_ids     earlier phases win when the same area id exists in several
 * @return array
 */
function app_trp_area_names($_version_data, $_mb_scope, $_phase_ids = array(3)){
	$_names = array();
	foreach ($_phase_ids AS $_phase_id) {
		if (isset($_version_data[$_phase_id][$_mb_scope]) AND is_array($_version_data[$_phase_id][$_mb_scope])) {
			$_names += $_version_data[$_phase_id][$_mb_scope];
		}
	}
	return $_names;
}
/**
 * Get Active TRP Price List
 * 
 * @param 
 * @return array
 */
function app_trp_active_price_list_data(){
	$active_price_list = array(1 => array('Standalone'),3 => array('Standalone','Module','Integration') ,5 => array('Standalone'));

	return $active_price_list;
}
/**
 * Gets trp price list types
 * 
 * @param array
 * @return array
 */
function app_trp_price_list_type_data($active_price_lists){
	global $data_device_category,$data_tiers;

	#get variables from db
	if ($data_device_category == null) {
		$data_device_category = app_certification_reuse_data(null);
	}
	if ($data_tiers == null) {
		$data_tiers = app_tiers_data(null);
	}

	$price_list_types = array();
	foreach($data_tiers AS $_tier_id => $_tier_data) {
		if (isset($active_price_lists[$_tier_id])) {
			foreach($data_device_category AS $_cat_id => $_cat_data) {
				if (in_array($_cat_id,$active_price_lists[$_tier_id])) {
					$price_list_types[$_tier_id][$_cat_id] = array(
						'name' => $_tier_data['tier_name'].' ('.$_cat_data.')',
						'tab_id' => $_tier_id.'_'.$_cat_id);
				}
			}
		}
	}

	return $price_list_types;
}
/*
* Function app_labs_data()
* Getting database values from the info_labs
* @param int lab_id
* @Return array
* Written by Iris Wu
*/
function app_labs_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='l.name',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB,$DB_SECURE,$DB_old;
	#
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = "l.*";
	}
	$_table = array('info_labs' => 'l');
	$_join = array(
	);		
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "lab_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(lab_id) AS total';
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
			'LEFT_JOIN'		=> $_join,
			'WHERE'			=> $_sql_where,
			'GROUP_BY'		=> $_sql_group,
			'ORDER_BY'		=> $_sql_sort
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);			
		$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
		$_result = $DB_SECURE->query($q);
		$rows = $_result->findAll();
		foreach($rows as $_row){
			$_data[ (int)$_row['lab_id'] ] = $_row;
		}
	}

	return $_data;
}
/*
* Function app_labs_by_acronym_data()
* Getting get lab info by acronym
* @param string lab acronym
* @Return int lab_id
* Written by Iris Wu
*/
function app_labs_by_acronym_data($acronym ){
	global $DB;
	$return_data = null;
	
	#get all labs info
	$data_labs = app_labs_data(null);
	
	foreach ($data_labs AS $_id => $_data) {
		if ($_data['acronym']==$acronym) {
			$return_data = $_id;
			break;
		}
	}
	
	return $return_data;
}
/*
* Function app_trp_price_list_data()
* Getting database values from the info_trp_pl
* @param int trp_ver_id
* @Return array
* Written by Iris Wu
*/
function app_trp_price_list_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB,$DB_SECURE,$DB_old;
	#
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = "tpl.*";
	}
	$_table = array('info_trp_pl' => 'tpl');
	$_join = array(
	);		
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "trp_ver_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);			
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
		$rows = $_result->findAll();
		foreach($rows as $_row){
			#pushing value to array
			$_data[ (int)$_row['trp_ver_id'] ][(int)$_row['tier_id']][(string)$_row['device_category']][(int)$_row['brand_id']][(string)$_row['phase_id']][(int)$_row['tcg_subject_id']][(int)$_row['lab_id']] = $_row['value'];
			#adding up phase total for each lab
			$_data[ (int)$_row['trp_ver_id'] ][(int)$_row['tier_id']][(string)$_row['device_category']][(int)$_row['brand_id']][(string)$_row['phase_id']]['total'][(int)$_row['lab_id']] += $_row['value'];
		}
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(trp_ver_id) AS total';
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $_sql_where,
			'GROUP_BY'	=> $_sql_group
		);
		$query = $DB_old->sql_build_query('SELECT', $_sql_array);	
	
		$_result = $DB_SECURE->query($query);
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
			'LEFT_JOIN'		=> $_join,
			'WHERE'			=> $_sql_where,
			'GROUP_BY'		=> $_sql_group,
			'ORDER_BY'		=> $_sql_sort
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
		$_result = $DB_SECURE->query($query);
		$rows = $_result->findAll();
		foreach($rows as $_row){
			#pushing value to array
			$_data[ (int)$_row['trp_ver_id'] ][(int)$_row['tier_id']][(string)$_row['device_category']][(int)$_row['brand_id']][(string)$_row['phase_id']][(int)$_row['tcg_subject_id']][(int)$_row['lab_id']] = $_row['value'];
			#adding up phase total for each lab
			$_data[ (int)$_row['trp_ver_id'] ][(int)$_row['tier_id']][(string)$_row['device_category']][(int)$_row['brand_id']][(string)$_row['phase_id']]['total'][(int)$_row['lab_id']] += $_row['value'];
			
			#since Data-Only Devices does not have it's own Test Scope, therefore, we'll use the same price list
			#Copy Full to Full-DO
			#Copy PT-Vas to PT-DO
			if ((int)$_row['tier_id']==1) {
				$_data[ (int)$_row['trp_ver_id'] ][2] = $_data[ (int)$_row['trp_ver_id'] ][(int)$_row['tier_id']];
			}
			elseif ((int)$_row['tier_id'] == 3) {
				$_data[ (int)$_row['trp_ver_id'] ][4] = $_data[ (int)$_row['trp_ver_id'] ][(int)$_row['tier_id']];
			}
		}
	}	
	return $_data;
}
/*
* Function app_dl_lab_references_data()
* Getting lab relation info for users
* @param int dl user_id
* @Return array lab info
* Written by Iris Wu
*/
function app_dl_lab_references_data($user_id=null) {
	global $DB,$DB_SECURE,$DB_old;

	$_fields = "u.firstname,u.lastname,u.email,u.enabled AS user_enabled,ur.user_id,l.enabled AS lab_enabled,l.lab_id,l.name,l.acronym,l.preferences";
	$_table = array('users_references' => 'ur');
	$_join = array(
		array(
			'FROM'=> array( 'info_labs' => 'l' ),
			'ON'	=> 'ur.related_id=l.lab_id'
		),
		array(
			'FROM'=> array( 'users' => 'u' ),
			'ON'	=> 'u.user_id=ur.user_id'
		)
	);		
	if ($user_id >0) {
		$_sql_array = array(
				'SELECT'		=> $_fields,
				'FROM'			=> $_table,
				'LEFT_JOIN'	=> $_join,
				'WHERE'			=> "ur.user_id=? AND ur.ref_type=?"
			);
		$queryParams = [(int)$user_id, "LAB"];
		$queryParamsType = "is";

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$q = $DB_old->sql_query_limit($_sql, 0);
		$_result = $DB_SECURE->query($q, $queryParams, $queryParamsType);

		if ($_result->getAffectedRows() > 0) {
			$_data = $_result->findOne();
		}
		else {
			$_data = null;
		}
	}
	else {
		$_sql_sort = 'l.name';
		$_sql_array = array(
				'SELECT'		=> $_fields,
				'FROM'			=> $_table,
				'LEFT_JOIN'	=> $_join,
				'WHERE'			=> "ur.ref_type=?",
				'GROUP_BY'		=> $_sql_group,
				'ORDER_BY'		=> $_sql_sort
			);
		$queryParams = ["LAB"];
		$queryParamsType = "s";
		
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);			
		$q = $DB_old->sql_query_limit( $_sql, 0 );
		$_result = $DB_SECURE->query($q, $queryParams, $queryParamsType);
		$rows = $_result->findAll();
		foreach($rows as $_row){
			$_data[ (int)$_row['lab_id'] ]['lab_name'] = $_row['name'];
			$_data[ (int)$_row['lab_id'] ]['acronym'] = $_row['acronym'];
			$_data[ (int)$_row['lab_id'] ]['lab_enabled'] = $_row['lab_enabled'];
			$_data[ (int)$_row['lab_id'] ]['data'][(int)$_row['user_id']] = $_row;
		}
	}
	return $_data;
}
/*
* Function app_scope_price_data()
* Getting total price for each scope
* @param 
* @Return int price
* Written by Iris Wu
*/
function app_scope_price_data($trp_ver_id,$tier_id,$device_category,$brand_id,$phase_id,$tcg_subjects,$lab_id) {
	global $DB,$DB_SECURE,$DB_old;
	
	if ($lab_id!='') {
		$_fields = "SUM(pl.value) AS total";
		$_table = array('info_trp_pl' => 'pl');
		$_join = [];
		
		$_where = "trp_ver_id=? AND tier_id=? AND device_category=? AND brand_id=? AND phase_id=? AND lab_id=? AND tcg_subject_id IN(?)";

		$queryParams = [
			(int)$trp_ver_id, 
			(int)$tier_id, 
			$device_category, 
			(int)$brand_id, 
			(int)$phase_id, 
			(int)$lab_id, 
			$tcg_subjects
		];
		$queryParamsType = "iisiiis";

		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $_where
		);
		
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);

		$q = $DB_old->sql_query_limit($_sql, 0);
		$_result = $DB_SECURE->query($q, $queryParams, $queryParamsType);

		if ((int) $_result->getAffectedRows() > 0) {
			$_data = $_result->findOne();

			if ($_data['total'] == null) {
				return 0;
			}
			else {
				return $_data['total'];
			}
		}
		else {
			return 0;
		}
	}
	else {
		return 0;
	}
}
/*
* Function app_custom_WO_id_data()
* Getting the last used custom WO id for this lab/project 
* @param lab_acronym, project_id
* @Return string WO_id
* Written by Iris Wu
*/
function app_next_custom_WO_id_data($lab_acronym, $project_id) {
	global $DB,$DB_SECURE,$DB_old;
	
	$_fields = "WO_id";
	$_table = array('project_schedule_items' => 'psi');
	$_join = array(
	);

	$_where = 'project_id=? AND WO_id LIKE ?';
	$queryParams = [];
	$queryParamsType = "";
	
	if ($project_id==-1) {
		$queryParams = [$project_id, "%$lab_acronym-C-%"];
		$queryParamsType = "is";
	}
	elseif ($project_id==-2) {
		$queryParams = [$project_id, "%$lab_acronym-PC-%"];
		$queryParamsType = "is";
	}
	elseif ($project_id==-3) {
		$queryParams = [$project_id, "%$lab_acronym-DPLS-%"];
		$queryParamsType = "is";
	}
	elseif ($project_id==-4) {
		$queryParams = [$project_id, "%$lab_acronym-DRS-%"];
		$queryParamsType = "is";
	}
	elseif ($project_id==-5) {
		$queryParams = [$project_id, "%$lab_acronym-OST-%"];
		$queryParamsType = "is";
	}
	else {
		$queryParams = [$project_id, "%$lab_acronym-$project_id-C-%"];
		$queryParamsType = "is";
	}
	$_sql_sort = 'CAST(SUBSTRING_INDEX(psi.WO_id,"-",-1) AS UNSIGNED) DESC';
	$_sql_array = array(
		'SELECT'		=> $_fields,
		'FROM'			=> $_table,
		'LEFT_JOIN'	=> $_join,
		'WHERE'			=> $_where,
		'GROUP_BY'		=> $_sql_group,
		'ORDER_BY'		=> $_sql_sort
	);
	
	$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);

	$q = $DB_old->sql_query_limit($_sql, 0);
	$_result = $DB_SECURE->query($q, $queryParams, $queryParamsType);

	if ((int) $_result->getAffectedRows() > 0) {
		$_data = $_result->findOne();

		#increment the WO# by 1
		$last_WO_id = explode("-",$_data['WO_id']);
		$new_WO_id = $last_WO_id;
		end($last_WO_id);
		$_id_key = key($last_WO_id);		

		$new_WO_id[$_id_key] = (int)$last_WO_id[$_id_key]+1;
		
		$_data = implode("-",$new_WO_id);
	}
	else {
		#return a new WO counter
		if ($project_id==-1) {
			$_data = $lab_acronym.'-C-1';
		}
		elseif ($project_id==-2) {
			$_data = $lab_acronym.'-PC-C-1';
		}
		elseif ($project_id==-3) {
			$_data = $lab_acronym.'-DPLS-1';
		}
		elseif ($project_id==-4) {
			$_data = $lab_acronym.'-DRS-1';
		}
		elseif ($project_id==-5) {
			$_data = $lab_acronym.'-OST-1';
		}
		else {
			$_data = $lab_acronym.'-'.$project_id.'-C-1';
		}
	}
	return $_data;
}
/*
* Function pc_mail_insert_db()
* insert mail into mail table in db
* @param 
* @Return
* Written by Iris Wu
*/
function pc_mail_insert_db( $from,$to,$cc,$bcc,$subject,$body ){
	global $DB,$DB_SECURE,$DB_old;
	
	//replace microsoft single quotes and double quotes into UTF-8 format
	$body = iconv('UTF-8', 'ASCII//TRANSLIT', $body);  

	$sql_ary = array(
		'mail_from'		=> implode(';',$from),
		'mail_to'			=> $to,
		'mail_cc'			=> $cc,
		'mail_bcc'			=> $bcc,
		'mail_subject'=> utf8_decode( $subject ),
		'mail_body'		=> utf8_decode( $body ),
		'mail_date'		=> time(),
		'mail_sent'		=> 0
	);

	$build_insert_result = $DB_old->sql_build_array_secure("INSERT", DB_TBL_MAILS, $sql_ary);

	$DB_SECURE->query(
		$build_insert_result['query'],
		$build_insert_result['queryParams'],
		$build_insert_result['queryParamsType']
	);
	
	#run chamber_mailer.php script to push out emails 
	//URL from which to get webpage contents.
	$url = 'https://'.$_SERVER['HTTP_HOST'].'/pc/mailer/pc_mailer.php';
	 
	// Initialize a CURL session.
	$newCurl = curl_init();
	 
	//grab URL and pass it to the variable.
	curl_setopt($newCurl, CURLOPT_URL, $url);

	// Return Page contents.
	curl_setopt($newCurl, CURLOPT_RETURNTRANSFER, true);
	 
	$output = curl_exec($newCurl);
	
	return;
}
/**
* Sends an email
* @return bool returns true if email was sent
* @param array Contains emails recipients
* @param array Contains email with sender information
* @param string Email subject
* @param string Message or email content
* @param bool Flag for enabling use of a template
* @param array attachments list of attachments to add to the email
*/
function pc_mail_send( $to=array(),$cc=array(),$bcc=array(),$from=array(),$subject='',$body='',$template=false,$attachments=array() ){

	if( !config_load('mail_enabled') ) return false;
	
	$return = true;

	// Convert recipient to array
	if( !is_array($to) ) $to = array($to);
	if( !is_array($cc) ) $cc = array($cc);
	if( !is_array($bcc) ) $bcc = array($bcc);
	$priority = config_load('mail_priority');	
	
	#Some validation for the "FROM" recipient
	if( !$from ){
		$from = array(
			'mail' => config_load('mail_from'),
			'name' => config_load('admin_name'),
		);		
	}
	// Init Mail Class
	$mail = new PHPMailer();
	$mail->Priority 	= (empty($priority))?3:$priority;
	$mail->From     	= $from['mail'];
	$mail->FromName 	= $from['name'];
	$mail->Subject		= $subject;
	$mail->Mailer   	= config_load('mail_method');
	$mail->Host     	= config_load('mail_smtp_host');
	$mail->Sender 		= config_load('mail_from');
	$mail->Port				= config_load('mail_port');
	$mail->SMTPSecure	= config_load('mail_smtp_secure');
	$mail->SMTPAuth	= config_load('mail_smtp_auth');
	$mail->Username	= config_load('mail_smtp_username');
	$mail->Password	= config_load('mail_smtp_pass');
	$mail->Sendmail	= config_load('mail_sendmail_path');
	$mail->SMTPKeepAlive = true; 
	$mail->CharSet = 'UTF-8';
	//$mail->SMTPDebug = 2;
	$mail->IsHTML(true);
	if( !$template ){
		$mail->Body    = $body;
		$mail->AltBody = $textBody;
	}else{
		$mail->MsgHTML($body);
	}	
	//Do we have attachments?
	if( sizeof($attachments)>0 ){
		foreach( $attachments as $attach ){
			$mail->AddAttachment($attach);
		}
	}	
	#Some email clean up
	$to = array_filter( array_unique($to) );	
	// Add email recipients to TO
	$use_alternate_host = false;
	foreach ($to as $mailAddress){
		$mailAddress = trim($mailAddress);
		//Non TELUS?
		$emailArray = split("@",$mailAddress);
		if (!$use_alternate_host) {
			if( strtolower( $emailArray[1] ) != 'telus.com' && strtolower( $emailArray[1] ) != 'telusmobility.com' ){
				#Change host
				$use_alternate_host = true;
				$mail->Host = config_load('mail_smtp_host_alternate');
			}
		}
		$mail->AddAddress($mailAddress);
	}	
	// Add email recipients to CC
	foreach ($cc as $mailAddress){
		$mailAddress = trim($mailAddress);
		//Non TELUS?
		$emailArray = split("@",$mailAddress);
		if (!$use_alternate_host) {
			if( strtolower( $emailArray[1] ) != 'telus.com' && strtolower( $emailArray[1] ) != 'telusmobility.com' ){
				#Change host
				$use_alternate_host = true;
				$mail->Host = config_load('mail_smtp_host_alternate');
			}
		}
		$mail->AddCC($mailAddress);
	}	
	// Add email recipients to BCC
	foreach ($bcc as $mailAddress){
		$mailAddress = trim($mailAddress);
		//Non TELUS?
		$emailArray = split("@",$mailAddress);
		if (!$use_alternate_host) {
			if( strtolower( $emailArray[1] ) != 'telus.com' && strtolower( $emailArray[1] ) != 'telusmobility.com' ){
				#Change host
				$use_alternate_host = true;
				$mail->Host = config_load('mail_smtp_host_alternate');
			}
		}
		$mail->AddBCC($mailAddress);
	}
	
	// Send the email
	if( !$mail->Send() ){
		log_save( 'error','Could not send email',array($mail->ErrorInfo) );
		$return = false;
	}
	$mail->ClearCCs();
	$mail->ClearBCCs();	
	$mail->ClearAddresses();	
	// Log
	log_save( 'debug','Email ' .( ($return)?'Sent':'Not Sent' ) ,array($mail->AddAddress,$subject) );
	unset($mail);	
	return $return;
}
/*
* Function app_sim_version_data()
* Getting database values from the info_sims
* @param int sim_id
* @Return array
* Written by Iris Wu
*/
function app_sim_version_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='s.custom_order DESC',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB,$DB_SECURE,$DB_old;
	#
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = "s.*";
	}
	$_table = array('info_sims' => 's');
	$_join = array(
	);		
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "sim_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(sim_id) AS total';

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
			'LEFT_JOIN'		=> $_join,
			'WHERE'			=> $query,
			'GROUP_BY'		=> $_sql_group,
			'ORDER_BY'		=> $_sql_sort
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();

		foreach( $rows as $_row) {
			$_data[ (int)$_row['sim_id'] ] = $_row;
		}
	}
	
	return $_data;
}
/*
* Function app_export_csv()
* Export array data to csv and prompt for download
* @param array data, string file name
* @Return csv file
* Written by Iris Wu
*/
function app_export_csv($data, $filename,$include_date=true){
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
		if ($include_date) {
			$filename = $filename."-" . date('Y.m.d.Hi') . ".csv";
		}
		else {
			$filename = $filename.".csv";
		}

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
 * Get invoice data
 * 
 * @param wo_id
 * @return mixed info | false
 */
function app_invoice_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB,$DB_SECURE,$DB_old;
	#
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = 'wi.*';
	}
	$_table = array('wo_invoices' => 'wi');	
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( $_id != '' ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "WO_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [$_id];
		$queryParamsType = 's';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(wo_invoice_id) AS total';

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
			$_total = (int) $DB_SECURE->getAffectedRows();	
		}else{
			$_row = $_result->findOne();
			$_total = (int) $_row['total'];
		}	
		return $_total;	
	}else{
		#get latest transaction ID for each project
		$_sql = "
			SELECT MAX(transaction_id) transaction_id, project_id
			FROM project_schedule_items a
			WHERE project_id>=1
			GROUP BY project_id";
			
		$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
		$_result = $DB_SECURE->query($q);
		$rows = $_result->findAll();
		foreach($rows as $_row){
			$_project_trans[ $_row['project_id'] ] = $_row['transaction_id'];
		}
		
		#get the latest version of WOs according to transaction_id
		$_sql = "
			SELECT a.WO_status, a.WO_id, a.WO_approved_price, a.po_id, a.transaction_id,a.project_id
			FROM project_schedule_items a
			INNER JOIN (
				SELECT WO_id, MAX(transaction_id) transaction_id
				FROM project_schedule_items
				GROUP BY WO_id
			) b ON a.WO_id = b.WO_id AND a.transaction_id=b.transaction_id
			WHERE a.field_id<>13 AND a.WO_id<>''
			ORDER BY a.WO_id";
		
		$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
		$_result = $DB_SECURE->query($q);
		$rows = $_result->findAll();
		foreach($rows as $_row){
			$_wo_data[ $_row['WO_id'] ] = $_row;
		}

		if(is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];

		} else {
			$query = $_sql_where;
		}

		#get invoice data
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
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$rows = $_result->findAll();

		foreach($rows as $_row){
			$_wo_id = explode("-",$_row['WO_id']);
			#filtering
			#1: check if WO is 'approved'.  if not, exclude this data
			if ($_wo_data[$_row['WO_id']]['WO_status'] == 2) {
				#2: check if WO is still approved on the latest transaction of the project, if not, exclude this data
				#3: if it is custom items (project coordination, OST, etc.  include into this data)
				if ($_wo_data[$_row['WO_id']]['transaction_id'] == $_project_trans[$_wo_data[$_row['WO_id']]['project_id']] OR !is_numeric($_wo_id[1])) {
					$_data[ $_row['WO_id'] ] = $_row;
				}
			}
		}
	}
	return $_data;
}
/**
 * Get project window
 * 
 * @param string start date, string end date
 * @return int business days
 */
function app_project_window($_start, $_end){
	$startDate = new DateTime(date('Y-m-d', strtotime($_start)));
	$endDate   = new DateTime(date('Y-m-d', strtotime($_end)));

	$totalDays = (int)$startDate->diff($endDate)->days + 1; // inclusive
	$startDow  = (int)$startDate->format('N'); // 1=Mon … 7=Sun

	$fullWeeks = (int)($totalDays / 7);
	$remaining = $totalDays % 7;

	$count = $fullWeeks * 5;
	for ($i = 0; $i < $remaining; $i++) {
		$dow = (($startDow - 1 + $i) % 7) + 1; // maps to 1-7
		if ($dow <= 5) $count++;
	}

	return $count;
}
/*
* Function json_encode_mq()
* To return a string in json format with magic quote compatibility
* @param (string) $s
* @Return json format of $s
* Written by Kenny Wong
*/
function json_encode_mq($s) {
  $s = json_encode($s);
  if (!get_magic_quotes_gpc()) {
    $s = str_replace("&#092;","\\\\",$s);
    $s = str_replace("&quot;","\\\"",$s);
  }
  $s = str_replace("<br>","\\n",str_replace("\'", "'", html_entity_decode($s, ENT_QUOTES)));
  return $s; 
}
/*
* Function app_asbuilt_projects
* To fetch asbuilt projects from asbuilt database
* @param (int) project_id
* @Return array
*/
function app_asbuilt_projects($_id = null) {
	include('php_libraries/database/database.php');
	global $dbconfig_asbuilt;

	// Connect to DB
	$DB_ASBUILT_SECURE = new Database($dbconfig_asbuilt['server'], $dbconfig_asbuilt['username'], $dbconfig_asbuilt['password'], $dbconfig_asbuilt['database'], (int)$dbconfig_asbuilt['port']);
	
	$data = array();
	
	$sqlSELECT = "
	SELECT 
		p.project_id,
		p.project_name,
		p.commercial_name,
		v.vendor_name,
		(SELECT 
			GROUP_CONCAT(carrier_name) 
		FROM
			info_carriers AS c 
		WHERE FIND_IN_SET(c.carrier_id,
			IF(
				p.carrier_id <> 0,
				p.carrier_id,
				REPLACE(p.carrier_id_mb, ';', ',')
			)
		)) AS brands 
	FROM
		projects AS p 
		LEFT JOIN vendors AS v 
			ON v.vendor_id = p.oem 
	WHERE p.deleted = 0 ";
	
	$sqlParams = [];
	$sqlParamsType = "";

	// Check if we are fetching whole list, or just one project name
	if (!is_null($_id)) {
		$sqlSELECT .= " AND p.project_id = ?";
		$sqlParams[] = (int)$_id;
		$sqlParamsType .= "i";
	}
	
	// Order by vendor, commercial name, project name
	$sqlSELECT .= " ORDER BY v.vendor_name, p.commercial_name, p.project_name";
	
	$result = $DB_ASBUILT_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$rows = $result->findAll();
	
	foreach ($rows as $row) {
		$data[$row['project_id']] = array(
			'project_name' => $row['project_name'],
			'commercial_name' => $row['commercial_name'],
			'vendor_name' => $row['vendor_name'],
			'brands' => $row['brands'],
		);
	}

	$_content = $data;

	foreach ($_content as $_project_id => $_data) {
		if ($_data['project_name'] == '' && is_null($_id)) {
			unset($_content[$_project_id]);
		}
	}

	return $_content;
}
/**
* Checks if have to terminate the session
* @return bool True if timeout
*/
function app_check_timeout(){		
	// If we do not have last activity, we assume is the firts attemp
	// so we let him in
	$timeout_result = false;
	if( !$_SESSION['S_LAST_ACTIVITY'] ){
		$timeout_result = false;
	}
	// Does the idle time greater than set up? go out!
	if ( date_time_diff( $_SESSION['S_LAST_ACTIVITY'],time(),'minutes' ) > config_load('session_timeout') ){
		$timeout_result = true;
	}
	return $timeout_result;
}
/**
* Creates page slugs (As-Built function)
*/
function app_create_page_slug( $keywords ){
	$_keywords = '';
	$keywords = array_unique($keywords);
	foreach( $keywords as $_keyword ){
		$_keyword = strtolower( $_keyword );
		$_keywords .= str_replace( ' ','-',$_keyword ).'-';
	}	
	$_keywords = ereg_replace("[^A-Za-z0-9\-]", "", $_keywords );
	return substr( $_keywords,0,strlen($_keywords)-1 );
}

/**
 * Find all sibling MR's based on the parent_id
 * Return an Array of children of the parent project
 */
function get_all_releases_ids_by_parent($_parent_project){
	global $DB,$DB_SECURE,$DB_old;
	$_multiple_parents = is_array($_parent_project);
	
	//check if some project id's were provided if not return here with an array
	if($_multiple_parents && sizeof($_parent_project) == 0){
		return array(0 => -1);
	}
	$_fields = 'p.project_id ';
	$_table= array('projects' => 'p');
	$_join = array(array(
		'FROM'=> array( 'info_maintenance_releases' => 'mr' ),
		'ON'	=> 'mr.`release_id` = p.`release_id`'
	));
	$_sql_sort = 'p.project_id,p.release_id';

	$whereArray = [
		'query' => "",
		'queryParams' => [],
		'queryParamsType' => ""
	];

	if($_multiple_parents){
		$placeholders = implode(",", array_fill(0, count($_parent_project), '?'));
		$whereArray['query'] = "p.parent_id IN ($placeholders) OR p.project_id IN ($placeholders)";
		$whereArray['queryParams'] = array_merge(array_map('intval', $_parent_project), array_map('intval', $_parent_project));
		$whereArray['queryParamsType'] = str_repeat('i', count($_parent_project) * 2);
		
		$_sql_where = "p.project_id IN(" .implode(',', $_parent_project) .") OR p.parent_id IN(" .implode(',', $_parent_project) .")";
	}else{
		$whereArray['query'] = "p.project_id = ? OR p.parent_id = ?";
		$whereArray['queryParams'] = [(int)$_parent_project, (int)$_parent_project];
		$whereArray['queryParamsType'] = "ii";

		$_sql_where = "p.project_id = '$_parent_project' OR p.parent_id = '$_parent_project'";
	}
	$_sql_array = array(
		'SELECT'      => $_fields,
		'FROM'        => $_table,
		'LEFT_JOIN'   => $_join,
		'WHERE'       => $whereArray['query'],
		'ORDER_BY'    => $_sql_sort
	);
	$_sql = $DB_old->sql_build_query('SELECT',$_sql_array);
	$_projects_arr = array();
	$_result = $DB_SECURE->query($_sql, $whereArray['queryParams'], $whereArray['queryParamsType']);
	$rows = $_result->findAll();
	foreach($rows as $row){
		$_projects_arr[] = $row['project_id'];
	}
	return $_projects_arr;
}

/**
 * 
 * @return array of Launch project id's
 */
function get_all_launch_projects(){
	global $DB,$DB_SECURE,$DB_old;
	
	$_fields = "project_id, release_id";
	$_table =array("projects" => "");
	$_sql_where = "parent_id = 0";
	$_sql_array = array(
			'SELECT'      => $_fields,
			'FROM'        => $_table,
			'WHERE'       => $_sql_where
	);
	$sql = $DB_old->sql_build_query('SELECT',$_sql_array);
	$_result = $DB_SECURE->query($sql);
	$rows = $_result->findAll();
	$_launch_projects = array();
	
	foreach($rows as $row){
		$_launch_projects[$row['project_id']] = $row;
	}

	return $_launch_projects;
}

/**
 * @return array of project_id's for all the latest releases
 */
function get_all_latest_releases(){
	global $DB, $DB_SECURE;
	$_sql = "SELECT p.parent_id, p.release_id, p.project_id
				FROM projects AS p
				JOIN (
				SELECT MAX(release_id) AS release_id,parent_id AS parent_id FROM projects WHERE parent_id<>0 GROUP BY parent_id
				) MAX ON p.release_id=MAX.release_id AND p.parent_id=MAX.parent_id
				WHERE p.parent_id<>0
				ORDER BY parent_id";
	$_result = $DB_SECURE->query($_sql);
	$rows = $_result->findAll();
	$_latest_release_arr = array();
	$_missing_latest_project_ids = array();
	foreach($rows as $row){
		$_latest_release_arr[$row['parent_id']] = $row;
	}

	$_parent_projects = get_all_launch_projects();
	// get the project id's where we only have launch projects
	$_missing_releases = array_diff_key($_parent_projects, $_latest_release_arr);
	foreach($_missing_releases as $_launch_id => $_project){
		if(!isset($_latest_release_arr[$_launch_id])){
			$_latest_release_arr[$_launch_id] = $_project;
		}
	}
	$_final_latest_releases = array();
	foreach($_latest_release_arr as $_parent_id => $_project){
		$_final_latest_releases[$_project['project_id']] = $_parent_id;
	}
	return $_final_latest_releases;
}

/**
 * 
 * @param int $_user_id
 * @return array of project id's user can access
 */
function get_all_accessible_projects_for_user($_user_id) {
	global $DB_SECURE;
	
	$_latest_releases_arr = get_all_latest_releases();
	$_latest_releases = array_keys($_latest_releases_arr);
	
	// If no latest releases, return empty array
	if (empty($_latest_releases)) {
		return array();
	}

	$_accesible_projects = array();
	
	// Create placeholders for IN clause
	$placeholders = implode(",", array_fill(0, count($_latest_releases), '?'));
	
	// Check if user is in stake-holders table
	$sql = "
		SELECT project_id 
		FROM projects_stakeholders 
		WHERE user_id = ? 
		AND project_id IN ($placeholders)";
			
	$sqlParams = array_merge(
		[(int)$_user_id],
		array_map('intval', $_latest_releases)
	);
	$sqlParamsType = "i" . str_repeat('i', count($_latest_releases));
	
	$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
	$rows = $result->findAll();
	foreach ($rows as $row) {
		$_accesible_projects[$row['project_id']] = $_latest_releases_arr[$row['project_id']];
	}
	
	// Check if user has access in User_projects table
	$sql = "
		SELECT project_id 
		FROM users_projects 
		WHERE user_id = ? 
		AND project_id IN ($placeholders)";
			
	$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
	$rows = $result->findAll();
	foreach ($rows as $row) {
		$_accesible_projects[$row['project_id']] = $_latest_releases_arr[$row['project_id']];
	}
	
	// Check if user is owner of the project
	$sql = "
		SELECT project_id 
		FROM projects 
		WHERE owner_id = ? 
		AND project_id IN ($placeholders)";
			
	$result = $DB_SECURE->query($sql, $sqlParams, $sqlParamsType);
	$rows = $result->findAll();
	foreach ($rows as $row) {
		$_accesible_projects[$row['project_id']] = $_latest_releases_arr[$row['project_id']];
	}
	
	// Get all the releases based on parent_id of project
	$_all_accesible_projects = get_all_releases_ids_by_parent(array_values($_accesible_projects));
	return $_all_accesible_projects;
}

/**
 * Takes project id and tells if the it's latest release or not
 * @param int $project_id
 * @return boolean
 */
function is_latest_mr($project_id){
	global $DB,$DB_SECURE,$DB_old;
	$_fields = "project_id,parent_id, release_id";
	$_table =array("projects" => "");
	$_sql_where = "(parent_id <> 0 AND parent_id IN 
  	(SELECT parent_id FROM projects WHERE project_id = $project_id)) OR (project_id=$project_id OR parent_id =$project_id)";
	
	$whereArray = [
		'query' => "(parent_id <> 0 AND parent_id IN (SELECT parent_id FROM projects WHERE project_id = ?)) OR (project_id = ? OR parent_id = ?)",
		'queryParams' => [(int)$project_id, (int)$project_id, (int)$project_id],
		'queryParamsType' => "iii"
	];
	
	$_sql_sort ="release_id DESC LIMIT 1";
	$_sql_array = array(
			'SELECT'      => $_fields,
			'FROM'        => $_table,
			'WHERE'       => $whereArray['query'],
			'ORDER_BY'    => $_sql_sort
	);
	$sql = $DB_old->sql_build_query('SELECT',$_sql_array);
	$_result = $DB_SECURE->query($sql, $whereArray['queryParams'], $whereArray['queryParamsType']);
	//get latest releases
	$row = $_result->findOne();
	return ($row['project_id'] == $project_id) ? true: false;
}

/**
 * sort CA combos
 * @param array ca combo list
 * @return array
 */
function sort_ca_combos($ca_combos){
	##sort CA combos ##
		#sorting priority
		#1 - CA combo length, #2 - band numeric number, #3 - band class, #4 - combo PCC
		#find out the longest CA combo first
		$_max_CA_length = 0;
		foreach($ca_combos AS $_key => $_data) {
			if (count($_data['band']) > $_max_CA_length) {
				$_max_CA_length = count($_data['band']);
			}
		}
		
		#build sorting parameter array
		$_ca_band_arr = array();
		foreach($ca_combos AS $_key => $_data) {
			$_i=0;
			while ($_i< $_max_CA_length) {
				#store band number
				$_ca_band_arr[$_i]['band'][$_key] = $_data['band'][$_i]['band'];
				#stpre band class
				$_ca_band_arr[$_i]['class'][$_key] = $_data['band'][$_i]['class'];
				$_i++;
			}
			
			#store number of bands
			$_ca_band_arr['num_of_bands'][$_key] = $_data['num_of_bands'];
			
			#store PCC
			$_ca_band_arr['pcc'][$_key] = $_data['pcc'];
		}

		#create dynamic parameter array for multisort function
		#sort by combo length first
		$_param_arr = array(&$_ca_band_arr['num_of_bands'],SORT_ASC);
		
		$_i=0;
		while ($_i < $_max_CA_length) {
			$_param_arr[] = &$_ca_band_arr[$_i]['band'];
			$_param_arr[] = SORT_ASC;
			$_param_arr[] = &$_ca_band_arr[$_i]['class'];
			$_param_arr[] = SORT_ASC;
			$_i++;
		}
		#add PCC as last sorting parameter
		$_param_arr[] = &$_ca_band_arr['pcc'];
		$_param_arr[] = SORT_ASC;
		#add actual array as final parameter
		$_param_arr[] = &$ca_combos ;
		
		call_user_func_array('array_multisort', $_param_arr);

		#reset CA #
		foreach($ca_combos AS $_key => $_data) {
			$ca_combos[$_key]['ca_num'] = $_key+1;
		}
		##sort CA combos END ##
		return $ca_combos;
}

/*
* convert array data to utf8 for json_encode
*/
function utf8ize($d) {
    if (is_array($d)) {
        foreach ($d as $k => $v) {
            $d[$k] = utf8ize($v);
        }
    } else if (is_string ($d)) {
        // Only encode if the string is not already valid UTF-8.
        // Calling utf8_encode() on an already-valid UTF-8 string doubles every
        // non-ASCII byte (e.g. NBSP 0xC2 0xA0 becomes Â + NBSP on each save).
        return mb_check_encoding($d, 'UTF-8') ? $d : utf8_encode($d);
    }
    return $d;
}
/*
* get TRP scope data
*/
function get_trp_scope($_category='Standalone',$_brands='1,2,5',$_tier=2) {
	require_once('php_libraries/database/database.php');
	global $dbconfig_trp_online_tool;
	//connect to TRP DB
	$DB_TRP_SECURE = new Database($dbconfig_trp_online_tool['server'],$dbconfig_trp_online_tool['username'], $dbconfig_trp_online_tool['password'],$dbconfig_trp_online_tool['database'], (int)$dbconfig_trp_online_tool['port']);

	
	//This script get TRP information in a json format
	
	//each version
	//each test phase (VR, V1, V2)
	//each brand 
	//primary ->each test area inscope?, secondary ->each test area inscope?	
		
	#phases V1, V2
	$phases = array(3,5,6);
	
	#format to TRP tier_id
	$tier = $tier;
	if ($tier <= 2)
		$tier = 1;
	elseif ($tier <= 4)
		$tier = 2;
	elseif ($tier == 5)
		$tier = 3;
		
	#ue/sim program
	if ($tier == 6) {
		$ue_program = 0;
		$sim_program = 1;
	}
	else {
		$ue_program = 1;
		$sim_program = 0;
	}
	
	$category = $_category;
	$brands = explode(",",$_brands);
	
	#scope array brand->version->phase->primary/secondary
	$scope_arr = array();
	
	//get lateest 3 TRP versions
	$sqlSELECT = "
		SELECT *
		FROM versions
		ORDER BY version_id DESC
		LIMIT 3";
		
	$result = $DB_TRP_SECURE->query($sqlSELECT);
	$rows = $result->findAll();

	#if category is not provided, then only return trp version list
	if ($category=='') {
		foreach($rows as $row) {
			$scope_arr[$row['version_id']] = $row['display_name'];
		}
	}
	elseif (!empty($rows)) {
		#load candidate test cases once and count in PHP; one LIKE query per brand/phase/version/subject took ~750 queries
		$_tc_tier = ($tier == 6 ? 1 : (int)$tier);
		$_program_field = ($ue_program == 1 ? 'ue_program' : 'sim_program');

		$_category_needles = array();
		$result = $DB_TRP_SECURE->query("SELECT device_category_id FROM device_category WHERE display_name = ?", [$category], "s");
		foreach ($result->findAll() as $_dc) {
			$_category_needles[] = ','.$_dc['device_category_id'].',';
		}

		#subject sort position, same as ORDER BY ts.display_name
		$_subject_names = array();
		$_subject_rank = array();
		$result = $DB_TRP_SECURE->query("SELECT tcg_subject_id, display_name FROM tcg_subjects ORDER BY display_name, tcg_subject_id");
		foreach ($result->findAll() as $_i => $_ts) {
			$_subject_names[$_ts['tcg_subject_id']] = $_ts['display_name'];
			$_subject_rank[$_ts['tcg_subject_id']] = $_i;
		}

		$_test_cases = array();
		$result = $DB_TRP_SECURE->query(
			"SELECT tcg_subject, subject_ref_id, inscope_device_category, inscope_brands, inscope_phases, version_control, ue_program, sim_program, multibrand_option
			FROM test_cases
			WHERE tier >= ?",
			[$_tc_tier],
			"i"
		);
		foreach ($result->findAll() as $_tc_row) {
			#the old LEFT JOIN on device_category counted a test case once per matching category id
			$_tc_row['dc_matches'] = 0;
			foreach ($_category_needles AS $_needle) {
				if (strpos((string)$_tc_row['inscope_device_category'], $_needle) !== false) {
					$_tc_row['dc_matches']++;
				}
			}
			if ($_tc_row['dc_matches'] > 0) {
				$_test_cases[] = $_tc_row;
			}
		}

		$_sort_by_subject_name = function($_a, $_b) use ($_subject_rank) {
			$_ra = isset($_subject_rank[$_a]) ? $_subject_rank[$_a] : -1;
			$_rb = isset($_subject_rank[$_b]) ? $_subject_rank[$_b] : -1;
			return ($_ra == $_rb) ? ($_a <=> $_b) : ($_ra <=> $_rb);
		};

		foreach($rows as $row) {
			$_version_id = $row['version_id'];
			$_version_needle = ','.(int)$_version_id.',';

			#scope bundles for this version
			$result = $DB_TRP_SECURE->query("
				SELECT sb.display_name AS test_area_name, sb.scope_bundle_id,sbv.test_cases
				FROM trpms_scope_bundle_versions AS sbv
				LEFT JOIN trpms_scope_bundle AS sb ON sb.scope_bundle_id=sbv.scope_bundle_id
				WHERE sbv.ver_id= ?", [$_version_id], 'i');
			$_scope_bundles = $result->findAll();

			foreach($brands AS $_brand_id) {
				$_brand_needle = ','.(int)$_brand_id.',';
				foreach($phases AS $_phase_id) {
					$_phase_needle = ','.(int)$_phase_id.',';

					$_primary_counts = array();
					$_secondary_counts = array();
					$_bundle_candidates = array();
					foreach ($_test_cases AS $_tc_row) {
						if (strpos((string)$_tc_row['inscope_brands'], $_brand_needle) === false
							OR strpos((string)$_tc_row['inscope_phases'], $_phase_needle) === false
							OR strpos((string)$_tc_row['version_control'], $_version_needle) === false) {
							continue;
						}
						$_subject = $_tc_row['tcg_subject'];
						$_is_multibrand = ($_tc_row['multibrand_option'] == 1 OR $_tc_row['multibrand_option'] == 3);

						if ($_tc_row[$_program_field] == 1) {
							$_primary_counts[$_subject] = (isset($_primary_counts[$_subject]) ? $_primary_counts[$_subject] : 0) + $_tc_row['dc_matches'];
							if ($_is_multibrand) {
								$_secondary_counts[$_subject] = (isset($_secondary_counts[$_subject]) ? $_secondary_counts[$_subject] : 0) + $_tc_row['dc_matches'];
							}
						}
						#scope bundles always count UE program test cases
						if ($_tc_row['ue_program'] == 1) {
							$_bundle_candidates[$_subject][] = $_tc_row;
						}
					}

					$scope_arr[$_brand_id][$_version_id]['version_name']=$row['display_name'];
					foreach (array('primary' => $_primary_counts, 'secondary' => $_secondary_counts) AS $_mb_scope => $_counts) {
						if (!empty($_counts)) {
							uksort($_counts, $_sort_by_subject_name);
							$test_area_arr = array();
							foreach ($_counts AS $_subject => $_count) {
								$test_area_arr[$_subject] = isset($_subject_names[$_subject]) ? $_subject_names[$_subject] : null;
							}
							$scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id][$_mb_scope] = $test_area_arr;
							$scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id][$_mb_scope.'_tc_count'] = $_counts;
						}
						else {
							$scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id][$_mb_scope] = 'No Scope';
						}
					}

					foreach ($_scope_bundles AS $rowTemp) {
						#scope_bundle inscope test case counter
						$_sb_tc_counter = 0;
						$_sb_tc_counter_secondary = 0;

						#go through each subject area in the scope bundle to find out inscope test case count
						foreach ((array)json_decode($rowTemp['test_cases'],true) AS $_subject_id => $_tc) {
							if (empty($_bundle_candidates[(int)$_subject_id])) {
								continue;
							}
							$_ref_ids = array_flip(array_map('intval', explode(',', $_tc)));
							foreach ($_bundle_candidates[(int)$_subject_id] AS $_tc_row) {
								if ($_tc_row['subject_ref_id'] === null OR !isset($_ref_ids[(int)$_tc_row['subject_ref_id']])) {
									continue;
								}
								$_sb_tc_counter += $_tc_row['dc_matches'];
								if ($_tc_row['multibrand_option'] == 1 OR $_tc_row['multibrand_option'] == 3) {
									$_sb_tc_counter_secondary += $_tc_row['dc_matches'];
								}
							}
						}

						#'No Scope' phases are a string, not a list; adding to them is fatal on PHP 8
						$_phase_scope = &$scope_arr[$_brand_id][$_version_id]['version_data'][$_phase_id];

						#update test_area name array and tc counter array for PRIMARY brand
						if (is_array($_phase_scope['primary'])) {
							$_phase_scope['primary']['sb.-'.$rowTemp['scope_bundle_id']] = $rowTemp['test_area_name'];
							$_phase_scope['primary_tc_count']['sb.-'.$rowTemp['scope_bundle_id']] = $_sb_tc_counter;
						}

						#update test_area name array and tc counter array for SECONDARY brand
						if (is_array($_phase_scope['secondary'])) {
							$_phase_scope['secondary']['sb.-'.$rowTemp['scope_bundle_id']] = $rowTemp['test_area_name'];
							$_phase_scope['secondary_tc_count']['sb.-'.$rowTemp['scope_bundle_id']] = $_sb_tc_counter_secondary;
						}
						unset($_phase_scope);
					}
				}
			}
		}
	}

	if(!empty($scope_arr)) {
		$return = array( 
			'data' => true,
			'content' => $scope_arr,
			'message' => false
		);		
	}else{
		$return = array( 
			'data' => false,
			'message' => false
		);
	}
	/**
	* Json return
	*/
	return json_encode( utf8ize($return) );
}
/**
 * return random generated CSRF token
 * @param int 
 * @return string
 */
function create_csrf_token()
{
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
function validate_csrf_token($token)
{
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