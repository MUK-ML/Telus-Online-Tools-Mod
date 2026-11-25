<?php
/**
* @version $Id: functions.php 51 2017-07-20 16:47:45Z x119808 $
*/
/**
*
*/
@ini_set("include_path", ".;../;./includes;../includes;".ini_get('include_path'));
/**
* constants
*/
@define('TBL_PREFIX','');
@define('LANG_CODE','en');
@define('JSON_DEBUG_INFO',false);
/**
* @ignore
* Set runtime php configuration (php config must allow this)
*/
//@set_magic_quotes_runtime( 0 );
@ini_set('zend.ze1_compatibility_mode', '0');
@error_reporting(E_ALL ^ E_NOTICE);
/*if (@ini_get('register_globals') == '1' || strtolower(@ini_get('register_globals')) == 'on'){
	deregister_globals();
}*/
/**
* @ignore
* Our custom made error handler
*/
set_error_handler('system_error_handler');
/**
* db definition
*/
// require_once('./..includes/database/database.php');
require_once 'db.php';
/**
* Autoload classes
* @param string $className Class name (filename must be the same)
*/
spl_autoload_register ( function ($className) {	
	$path = array();
	$path[0] = './includes/class.'. strtolower($className) . '.php';
	$path[1] = './../includes/class.'. strtolower($className) . '.php';
	$path[2] = './includes/database/'. strtolower($className) . '.php';
	$path[3] = './../includes/database/'. strtolower($className) . '.php';
	foreach($path as $thisPath){ 
		if(file_exists($thisPath)){ 
			require_once $thisPath; 
			return; 
		}
	}
});

/**
* Load the database layer
*/
require_once 'database/core.php';
$dbId_old = new dbclass;

/**
* Connect to the database
*/
$dbId = new mysqli($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database'],(int)$dbconfig['port']);
$DB_SECURE = new Database($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database'],(int)$dbconfig['port']);
$dbId_sl = new mysqli($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database_sl'],(int)$dbconfig['port']);
$DB_SL_SECURE = new Database($dbconfig['server'],$dbconfig['username'], $dbconfig['password'],$dbconfig['database_sl'],(int)$dbconfig['port']);
unset($dbconfig);

$DB_SECURE->query("SET sql_mode = ''");
$DB_SL_SECURE->query("SET sql_mode = ''");

/**
* Require language files
*/
$rootPath = http_extract_current_page(__FILE__);
if( $rootPath['page_dir']==='../..' ){
	require_once ('./languages/en/definitions.php');
	require_once ('./includes/constants.php');	
}else{
	require_once ('./../languages/en/definitions.php');
	require_once ('./../includes/constants.php');
}
/**
*
*/
list($global_upload_folders) = getUploadFolders();
/**
*
*/
systemExecuteJobs();
/**
*
*/
//$vars = http_parse_incoming();

/**
 * Disable Direct Access to a page
 *  
 */
	
function Disable_Direct_Access(){
	global $Session;
	 $single_login_url = config_load('single_login_url');
	
	//get session info
	if (is_null($Session)) {
		define( '_RUN', 1 );
		require_once __DIR__ . '/session.bootstrap.php';
		app_bootstrap_session('PostLaunch');
		session_start();
		$Session = new Session;
	}
	
	//check for active session against db table
	$_checkResult = $Session->CheckSessionTable();
	
	if (!$_checkResult) {
		html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
	}

	// Validate same-origin when Origin/Referer headers are present.
	if (!is_same_origin_request()) {
		html_send_header($single_login_url.'index.php?module=index&message_code=key_error');
	}
}

/**
 * Returns the current request host (lowercase, no port) when valid.
 *
 * @return string
 */
function get_request_host_name() {
	$requestHost = '';

	if (!empty($_SERVER['HTTP_HOST'])) {
		$requestHost = (string)$_SERVER['HTTP_HOST'];
	} elseif (!empty($_SERVER['SERVER_NAME'])) {
		$requestHost = (string)$_SERVER['SERVER_NAME'];
	}

	$requestHost = strtolower(trim($requestHost));
	$requestHost = preg_replace('/:\\d+$/', '', $requestHost);

	if ($requestHost === '' || !preg_match('/^[a-z0-9.-]+$/', $requestHost)) {
		return '';
	}

	return $requestHost;
}

/**
 * Checks if Origin/Referer, when provided by the client, matches current host.
 *
 * @return bool
 */
function is_same_origin_request() {
	$requestHost = get_request_host_name();
	if ($requestHost === '') {
		return false;
	}

	$origin = isset($_SERVER['HTTP_ORIGIN']) ? trim((string)$_SERVER['HTTP_ORIGIN']) : '';
	if ($origin !== '') {
		$originHost = strtolower((string)parse_url($origin, PHP_URL_HOST));
		$originHost = preg_replace('/:\\d+$/', '', $originHost);
		return ($originHost !== '' && $originHost === $requestHost);
	}

	$referer = isset($_SERVER['HTTP_REFERER']) ? trim((string)$_SERVER['HTTP_REFERER']) : '';
	if ($referer !== '') {
		$refererHost = strtolower((string)parse_url($referer, PHP_URL_HOST));
		$refererHost = preg_replace('/:\\d+$/', '', $refererHost);
		return ($refererHost !== '' && $refererHost === $requestHost);
	}

	// Some clients/privacy settings omit both headers; rely on session checks in that case.
	return true;
}

/*
* change all array strings into utf8 encoding
*/
function utf8ize($d) {
    if (is_array($d)) {
        foreach ($d as $k => $v) {
            $d[$k] = utf8ize($v);
        }
    } else if (is_string ($d)) {
        return utf8_encode($d);
    }
    return $d;
}

/**
* Session & permission related
*/
/**
* Make the page avaialable for session handling in internal pages
* uses javascript to send the user out
*/
function initInternalPage( $module,$refresh=true ){
	global $vars;	
	$vars['module'] = $module;	
	@define('_RUN',true);
	require_once __DIR__ . '/session.bootstrap.php';
	app_bootstrap_session('PostLaunch');
	session_start();
	$user = getSession(true);
	if (is_array($user)){
	
	}else{
		if( $refresh ){
			echo '
				<script type="text/javascript">
					location.href=\'login.php?mode=logout&location=internal\';
				</script>
			';
			exit();
		}else{
			return false;
		}
	}
	return $user;
}
/**
*
*/
function isAdmin( $user ){
	if( (string)$_SESSION['group_id']==='1' )
		return true;
	return false;
}
/**
*
*/
/*
* @return array Returns available folders
*/
function getUploadFolders() {
	global $DB_SECURE;
	$userFolders = array();
	
	/**/
	$systemFolders = array(
			'audio'     => array(false, -1, 'Audio Files', '', 'System'),
			'documents' => array(false, -1, 'Documents', '', 'System'),
			'images'    => array(false, -1, 'Images', '', 'System'),
			'videos'    => array(false, -1, 'Videos', '', 'System')
	);
	
	/*users folders*/
	$sqlSELECT = "
			SELECT * 
			FROM upload_folders 
			ORDER BY folder_alias
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data):
			$userFolders[$data['folder_name']] = array(
					true,
					$data['folder_id'],
					$data['folder_alias'],
					$data['folder_description'],
					$data['folder_owner']
			);
	endforeach;
	
	$folders = array_merge($systemFolders, $userFolders);
	asort($folders);    
	
	// Check if folder exists
	foreach ($folders as $folder => $alias) {
			if (!is_dir('../upload/'.$folder.'/')) {
					unset($folders[$folder]);
			}    
	}    
	
	return array($folders, $systemFolders, $userFolders);
}
/**
* Issues related
*/
/**
*
*/
function getIssueDeletePermission(){
	if( (string)$_SESSION['group_id']==='1' )
		return true;
	return false;
}
/**
 * Creates the history for a specific issue, it parses every post variable and check if the old value is different
 * @return bool True when finished inserting history on the database
 * @param int Issue ID
 * @param array Data passed by post ($vars)
 */
function IssueCreateHistory( $issueInfo,$postData ){
	global $dbId;
	$history = array();
	// Assoc array ( database field,http post field [array special field to save],allow zeros (0) )
	$checkForChanges = array(
		'brief' 				=> array('brief',false),
		'detail' 				=> array('detail',false),
		'comments' 				=> array('comments',false),
		'projects' 				=> array('projects',false),
		'discovered_date' 		=> array('date',false),
		'reported_by' 			=> array('reported',false),
		'area_id' 				=> array('area','alias::area_name'),
		'band_id' 				=> array('band','alias::band_name'),
		'technology_id' 		=> array('technology','alias::technology_name'),
		'carrier_id' 			=> array('carrier','alias::carrier_name'),
		'status_id' 			=> array('status','alias::status_name'),
		'priority' 				=> array('priority',false),
		'activities' 			=> array('activities',false),
		'date_closed' 			=> array('date_closed',false)
	);
	// We have to set some special fields
	$specialDateFields = array('date','date_closed');
	$specialMemoFields = array('detail','comments','activities');
	
	foreach( $specialDateFields as $f ){
		$postData[$f] = date_to_mysql($postData[$f]);
	}
	foreach( $specialMemoFields as $f ){
		$postData[$f]= string_nl2br($postData[$f]);
	}
	// Loop every field to get if it has really changed, if we find a change we pull it into the history table
	foreach( $checkForChanges as $field=>$post ){
		if( string_unclean_value($issueInfo[$field]) != string_unclean_value($postData[$post[0]]) ){
			// 
			if ( $post[1] ){
				$temp = explode('::',$post[1]);
				if( $temp[0]=='function' ){
					$realValue = call_user_func( $temp[1],$issueInfo[$field] );
				}elseif( $temp[0]=='alias' ){
					$realValue = $issueInfo[$temp[1]];
				}
			}else{
				$realValue = $issueInfo[$field];
			}
			//Check if we allow zeros in data
			if( $post[2] ){
				if( trim($realValue)==='' ) continue;
			}else{
				if( empty($realValue) ) continue;
			}
			// 
			$history[] = array(
				'issue_id' 			=> (int)$issueInfo['issue_id'],
				'changed_field' => (string)$field,
				'old_value' 		=> (string)$realValue,
				'date_changed' 	=> (int)time(),
				'user_id' 			=> (int)$_SESSION['user_id'],
			);
		}
	}
	return $history;
}
/**
*
*/
function getMenu($groupId, $userId) {
	global $DB_SECURE;
	
	$sqlSELECT = "
		SELECT * 
		FROM modules 
		" . ((string)$groupId === '1' ? '' : 'WHERE access & ?') . "
		ORDER BY parent_id, show_order
	";
	
	$sqlParams = [];
	$sqlParamsType = "";
	
	if ((string)$groupId !== '1') {
		$sqlParams[] = (int)$access;  // Note: $access should be defined somewhere
		$sqlParamsType .= "i";
	}
	
	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$rows = $result->findAll();
	
	$menuData = array(
		'items' => array(),
		'parents' => array()
	);
	
	foreach ($rows as $data) {
		$menuData['items'][$data['module_id']] = $data;
		$menuData['parents'][$data['parent_id']][] = $data['module_id']; 
	}

	if ((string)$groupId === '1') {
		$adminParentId = null;
		foreach ($menuData['items'] as $moduleId => $module) {
			if (isset($module['menu_alias']) && $module['menu_alias'] === 'LANG_MENU_ADMIN') {
				$adminParentId = $moduleId;
				break;
			}
		}

		if ($adminParentId !== null) {
			$versionMenuId = -1001;
			$menuData['items'][$versionMenuId] = array(
				'module_id' => $versionMenuId,
				'parent_id' => $adminParentId,
				'menu_alias' => 'LANG_MENU_ADMIN_VERSION',
				'href' => 'pages/admin-application-settings.php',
				'css_class' => '',
				'function_name' => 'adminApplicationSettings'
			);
			$menuData['parents'][$adminParentId][] = $versionMenuId;
		}
	}
	
	return $menuData;
}
// menu builder function, parentId 0 is the root
function buildMenu($parentId, $menuData){
		$html = '';
    if (isset($menuData['parents'][$parentId])){
        $html = '<ul>';
        
				foreach ($menuData['parents'][$parentId] as $itemId){
						if( !(bool)$menuData['items'][$itemId]['parent_id'] ){
							$html .= '<li><a class="returnFalse" href="'.$menuData['items'][$itemId]['href'].'">' . constant($menuData['items'][$itemId]['menu_alias']).'</a>';
						}else{
							$html .= '<li class="'.$menuData['items'][$itemId]['css_class'].'"><a class="returnFalse'.$menuData['items'][$itemId]['css_class'].'" id="'.$menuData['items'][$itemId]['function_name'].'" href="'.$menuData['items'][$itemId]['href'].'">'.constant($menuData['items'][$itemId]['menu_alias']).'</a>';
						}
            // find childitems recursively
            $html .= buildMenu($itemId, $menuData);
            $html .= '</li>';
        }
        $html .= '</ul>';
    }
    return $html;
}
/**
* Validates session variable in single login page and secret passcode
* 
* @return bool
*/
function ProcessSingleLogin() {    
	global $DB_SL_SECURE, $DB_SECURE, $Session;

	// Reduce token leakage and caching for single-login URL-based token exchange.
	header('Referrer-Policy: no-referrer');
	header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
	header('Pragma: no-cache');
	
	$single_login_url = config_load('single_login_url');
	$site_passcode = config_load('single_login_passcode');
	
	#check if we have phpsessid, if not, then redirect user back to single login
	if (!isset($_COOKIE['PHPSESSID'])) {
		#nothing found, return user back to single login with error message
		#redirect back to single login
	
		html_send_header($single_login_url.'index.php?module=index&message_code=session_not_found');
		return false;
	}

	#move access token from query string into session then reload a clean URL
	if (isset($_GET['access_token']) && is_string($_GET['access_token']) && $_GET['access_token'] !== '') {
		$_SESSION['single_login_access_token'] = $_GET['access_token'];
		$_redirectUrl = 'login.php?do=single_login';
		if (defined('_HTTP_QUERY_VAR_SESSION')) {
			$_sessionQueryVar = _HTTP_QUERY_VAR_SESSION;
			$_sessionQueryVal = http_get_var($_sessionQueryVar);
			if ($_sessionQueryVal !== '' && $_sessionQueryVal !== null) {
				$_redirectUrl .= '&' . $_sessionQueryVar . '=' . rawurlencode((string)$_sessionQueryVal);
			}
		}
		html_send_header($_redirectUrl);
		return false;
	}

	if (!isset($_SESSION['single_login_access_token']) || !is_string($_SESSION['single_login_access_token']) || $_SESSION['single_login_access_token'] === '') {
		html_send_header($single_login_url.'index.php?module=index&message_code=session_not_found');
		return false;
	}
	
	#use PHPSESSID to look for access_token info from single login session table
	$_phpsessionid = $_COOKIE['PHPSESSID'];
	$_access_token = $_SESSION['single_login_access_token'];
	unset($_SESSION['single_login_access_token']);
	
	#find matching active phpsessionID from SL db
	$sqlSELECT1 = "
		SELECT access_tokens, user_id
		FROM sessions
		WHERE session_id = ?
	";
	
	$result = $DB_SL_SECURE->query($sqlSELECT1, [$_phpsessionid], "s");
	$row = $result->findOne();
	
	#do we have any matching return?
	if ($row) {
		#check if access key is still active (1 minutes)
		$_access_token_arr = json_decode($row['access_tokens'], true);
		$_site_id = $_access_token_arr['site_id'];
		$_passcode = $_access_token_arr['passcode'];
		$_sl_user_id = $row['user_id'];
		
		#destroy the access token since we've already used it once.
		$sqlUPDATE1 = "UPDATE sessions SET access_tokens = ? WHERE session_id = ?";
		$DB_SL_SECURE->query($sqlUPDATE1, ['', $_phpsessionid], "ss");

		$isTokenMatch = function_exists('hash_equals')
			? hash_equals((string)$_access_token_arr['access_token'], (string)$_access_token)
			: ((string)$_access_token_arr['access_token'] === (string)$_access_token);
		$isPasscodeMatch = function_exists('hash_equals')
			? hash_equals((string)$_passcode, (string)$site_passcode)
			: ((string)$_passcode === (string)$site_passcode);

		if (($_access_token_arr['time_created'] + (1*60)) > time() && $isTokenMatch && $isPasscodeMatch) {
			#token still active and matching. We can fetch for the account id from Single Login user_reference table
			$sqlSELECT2 = "
				SELECT link_id
				FROM users_references
				WHERE user_id = ? AND related_id = ?
			";
			
			$result = $DB_SL_SECURE->query($sqlSELECT2, [$_sl_user_id, $_site_id], "ii");
			$row2 = $result->findOne();
			
			if ($row2) {
				#we got the user_id for this tool. Let's process the login
				$_user_id = $row2['link_id'];
			} else {
				#linked account not found, redirect user back to single login with error message
				html_send_header($single_login_url.'index.php?module=index&message_code=not_found&site_id='.$_site_id);
				return false;
			}                
		} else {
			#token expired, redirect user back to single login
			html_send_header($single_login_url.'index.php?module=index&message_code=token_expired&site_id='.$_site_id);
			return false;
		}
	} else {
		#nothing found, return user back to single login with error message
		#redirect back to single login
		html_send_header($single_login_url.'index.php?module=index&message_code=session_not_found');
		return false;
	}

	#If valid post data we do login stuff
	$sqlSELECT3 = "
		SELECT u.user_id, u.enabled, u.firstname, u.lastname, u.group_id
		FROM users AS u
		WHERE u.user_id = ?
	";
	
	$result = $DB_SECURE->query($sqlSELECT3, [$_user_id], "i");
	$row = $result->findOne();
	
	if (!$row) {
		#redirect back to single login
		html_send_header($single_login_url.'index.php?module=index&site_id='.$_site_id.'&message_code=not_found');
		return false;    
	} else {        
		#Second validation: Is the user enabled?
		if (!$row['enabled']) {
			#redirect back to single login
			html_send_header($single_login_url.'index.php?module=index&site_id='.$_site_id.'&message_code=disabled');
			return false;    
		}            
	}
	
	// If login ok, create a session handler        
	
	// Assign session variables
	$_SESSION['init_time'] = time();
	$_SESSION['last_activity'] = time();
	$_SESSION['user_id'] = $row['user_id'];
	$_SESSION['group_id'] = $row['group_id'];
	$_SESSION['full_name'] = $row['firstname']." ".$row['lastname'];
	
	//FOR SINGLE LOGIN USAGE
	$_SESSION['S_LAST_ACTIVITY']        = time();
	$_SESSION['U_USER_ID']              = $row['user_id'];
	$_SESSION['U_SINGLE_LOGIN_SESSION'] = $_phpsessionid;
	$_SESSION['U_SINGLE_LOGIN_SITE_ID'] = $_site_id;
	$_SESSION['U_GROUP_ID']             = $row['group_id'];
	$_SESSION['U_LOGIN_METHOD']         = 'single_login';
	$_SESSION['U_FULL_NAME']            = $row['firstname']." ".$row['lastname'];
	
	// Create session on database
	$Session->CreateSessionTable();
	
	//redirect to main page
	html_send_header('index.php?module=index&do=main');
	
	return false;
}


/**
 * Logout
 * return back to Single Login page
 */
function SingleLogin_Logout() {
    global $DB_SECURE, $DB_SL_SECURE, $dbId_old, $Session;
    
    $Session->valid = false;
    $Session->module = 'login';
    
    #update session activity data in single login database
    $module = 'logout';
    $session_id = $_SESSION['U_SINGLE_LOGIN_SESSION'];
    $last_activity_int = $_SESSION['S_LAST_ACTIVITY'];
    $site_id = $_SESSION['U_SINGLE_LOGIN_SITE_ID'];
    $single_login_url = config_load('single_login_url');
    $message_code = 'logout';
    
    $login_result = file_get_contents(
        $single_login_url.'index.php?module=tools&do=update_session_activity&site_id='.$site_id.
        '&session_id='.$session_id.'&last_activity_int='.$last_activity_int.'&module_name='.$module
    );
    
    #look for the session ID in session table and update
    #last_activity, module, last_activity_int
    $sqlSELECT = "
        SELECT s.* 
        FROM info_sites s 
        WHERE site_id = ?
    ";
    
    $result = $DB_SL_SECURE->query($sqlSELECT, [(int)$site_id], "i");
    $site_data = $result->findOne();
    
    $module = $site_data['name'].'-'.$module;

    $_sql_ary = array(
        'module'              => $module,
        'last_activity_int'   => $last_activity_int,
        'last_activity'       => date(config_load('date_format_session'), $last_activity_int),
    );
    
    $build_update_result = $dbId_old->sql_build_array_secure("UPDATE", "sessions", $_sql_ary);
    
    // Adding the WHERE clause
    $build_update_result['query'] .= " WHERE session_id = ?";
	$build_update_result['queryParams'][] = $session_id;
    $build_update_result['queryParamsType'] .= "s";
    
    $DB_SL_SECURE->query(
        $build_update_result['query'],
        $build_update_result['queryParams'],
        $build_update_result['queryParamsType']
    );

    // Destroy database session
    $Session->DestroySessionTable();
    
    // Purge sessions, just double checking
    $Session->PurgeSessionTable();
    
    //destroy session properly
    // Unset all of the session variables.
    $_SESSION = array();
    
    // If it's desired to kill the session, also delete the session cookie.
    // Note: This will destroy the session, and not just the session data!
    if (ini_get("session.use_cookies")) {
		http_secure_setcookie(session_name(), '', time() - 42000);
    }

    // Destroy session handler
    session_destroy();
    
    #Return
    html_send_header($single_login_url.'index.php?module=index&site_id='.$site_id.'&message_code='.$message_code);
    exit();
}
/**
*
*/
function getLogin() {
	global $DB_SECURE, $vars, $Session;    
	
	// validate HTTP post data
	// If valid post data we do login stuff    
	$sqlSELECT = "
			SELECT * 
			FROM users 
			WHERE enabled = 1 
			AND group_id = 1 
			AND username = ? 
	";
	
	$result = $DB_SECURE->query(
			$sqlSELECT, 
			[
				$DB_SECURE->realEscapeString(trim($vars['pli_username']))
			], 
			"s"
	);
	$user = $result->findOne();
	
	if (!$user) {
			return false;
	} else {
			// If login ok, create a session handler        
						
			// Assign session variables
			$_SESSION['init_time'] = time();
			$_SESSION['last_activity'] = time();
			$_SESSION['user_id'] = $user['user_id'];
			$_SESSION['group_id'] = $user['group_id'];
			$_SESSION['full_name'] = $user['firstname']." ".$user['lastname'];
			
			// setting cookies destroy all cookies to recreate
			$cookieName = config_load('cookie_name');
			if ($vars['pli_remember'] === 'on') {
					http_handle_cookies(
							array(
									'username' => $user['username'],
									'remember' => true,
							),
							'rebuild'
					);
			} else {            
					http_handle_cookies(
							array(
									'username' => '',
									'remember' => false,
							),
							'delete'
					);
			}
			
			// Create session on database
			$Session->CreateSessionTable();
			return true;
	}
	return false;
}


/**
 *  Get session
 */
function getSession($internal = false) {
	global $DB_SECURE;
	$a = array();
	
	/**
	 * Search the requested module and handle session
	 */
	$Session = new Session;
	if ($Session->module == 'login' || !$Session->valid) {
			if (!$internal) {
					header('Location: login.php');
					exit();
			} else {
					return false;
			}
	}
	
	$sqlSELECT = "
			SELECT * 
			FROM users 
			WHERE user_id = ?
	";
	
	$result = $DB_SECURE->query($sqlSELECT, [(int)$_SESSION['user_id']], "i");
	$user = $result->findOne();
	
	return $user;
}
/**
 *  Get projects 
 */
function getProjects($type='array') {
	global $DB_SECURE;
	$a = array();
	
	// Total issues per project
	$sqlSELECT1 = "
			SELECT project_id, COUNT(issue_id) AS total 
			FROM issues AS i 
			LEFT JOIN projects AS p 
					ON (i.devices LIKE CONCAT(p.project_id, '|%') 
							OR i.devices LIKE CONCAT('%|', p.project_id, '|%')) 
			GROUP BY project_id
	";
	
	$result = $DB_SECURE->query($sqlSELECT1);
	$rows = $result->findAll();
	
	$total = [];
	foreach ($rows as $data) {
			$total[$data['project_id']] = $data['total'];
	}
	
	$sqlSELECT2 = "
			SELECT project_id, `name` as project_name, `bits`, model 
			FROM projects 
			WHERE is_enabled = ?
			ORDER BY `name`
	";
	
	$result = $DB_SECURE->query($sqlSELECT2, [1], 'i');
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			$data['total'] = (int)$total[$data['project_id']];
			switch($type) {
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['project_id']] = $data;
					break;        
			}
	}
	
	return $a;
}
/**
 *  Get vendors Total
 * This function will return the total count of issues under each vendor
 */
function getVendorsTotal($type='array', $status='all') {
	global $DB_SECURE;
	$a = array();
	
	// Total issues per vendor
	$sqlSELECT = "
		SELECT v.vendor_name, p.vendor_id, COUNT(DISTINCT i.issue_id) AS total
		FROM projects AS p
		LEFT JOIN issues AS i ON (
			CONCAT('|', i.devices, '|') LIKE CONCAT('%|', p.project_id, '|%')
		)
		LEFT JOIN vendors AS v ON v.vendor_id = p.vendor_id
		WHERE (" . ($status == 'all' ? "i.status_id IN (1, 2, 3) OR i.status_id IS NULL" : "i.status_id = " . intval($status) . " OR i.status_id IS NULL") . ")
		GROUP BY p.vendor_id
		ORDER BY v.vendor_name
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type) {
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['vendor_id']] = $data;
					break;        
			}
	}
	
	return $a;
}
/**
 *  Get Groups
 */
function getGroups($type='array') {
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
		SELECT group_id, `name` as group_name 
		FROM groups 
		ORDER BY `name`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
		switch($type) {
			case('array'):
				$a[] = $data;
			break;
			case('assoc'):
				$a[$data['group_id']] = $data;
			break;        
		}
	}
	return $a;
}
/**
 *  Get Vendors
 */
function getVendors($type='array') {
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
			SELECT vendor_id, vendor_name 
			FROM vendors 
			ORDER BY `vendor_name`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type) {
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['vendor_id']] = $data;
					break;        
			}
	}
	
	return $a;
}
/**
 *  Get Brands
 */
function getBrands($type='array') {
	global $DB_SECURE;
	$a = array();
	
	try {
			$sqlSELECT = "
					SELECT * 
					FROM info_brands 
					ORDER BY custom_order
			";
			
			$result = $DB_SECURE->query($sqlSELECT);
			$rows = $result->findAll();
			
			foreach ($rows as $data) {
					switch($type) {
							case('array'):
									$a[] = $data;
							break;
							case('assoc'):
									$a[$data['brand_id']] = $data;
							break;        
					}
			}
			
			return $a;
	} catch (Exception $e) {
			// Log the error
			error_log("Database error in getBrands: " . $e->getMessage());
			return [];
	}
}
/**
 *  Get Functional Areas 
 */
function getAreas($type='array') {
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
			SELECT area_id, `name` as area_name 
			FROM functional_areas 
			ORDER BY `name`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type) {
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['area_id']] = $data;
					break;        
			}
	}
	
	return $a;
}
/**
 *  Get Technologies
 */
function getTechnologies($type='array') {
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
			SELECT technology_id, `name` as technology_name, `default` 
			FROM technologies 
			ORDER BY `technology_order`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type) {
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['technology_id']] = $data;
					break;        
			}
	}
	return $a;
}

/**
*  Get Bands
*/
function getBands($type='array') {
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
			SELECT band_id, `name` as band_name, `default` 
			FROM bands 
			ORDER BY `band_order`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type) {
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['band_id']] = $data;
					break;        
			}
	}
	return $a;
}

/**
*  Get Carriers
*/
function getCarriers($type='array') {
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
			SELECT carrier_id, `name` as carrier_name, `default` 
			FROM carriers 
			ORDER BY `carrier_order`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type) {
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['carrier_id']] = $data;
					break;        
			}
	}
	return $a;
}

/**
*  Get Priorities
*/
function getPriorities($type='array') {
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
			SELECT priority_id, priority_name, `default` 
			FROM priorities 
			ORDER BY `priority_name`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type) {
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['priority_id']] = $data;
					break;        
			}
	}
	return $a;
}

/**
*  Get Status
*/
function getStatus($type='array') {
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
			SELECT status_id, status_name, `default` 
			FROM status 
			ORDER BY `status_id`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type) {
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['status_id']] = $data;
					break;        
			}
	}
	return $a;
}
/**
*
*/
function getProjectNextBit() {
	global $DB_SECURE;
	$bit = 0;
	
	$sqlSELECT = "
			SELECT MAX(bits) as bits 
			FROM projects
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$data = $result->findOne();
	
	$bit = $data['bits'] * 2;
	return $bit;
}
/**
 * Returns a string with a condition to pass to a query with full text search
 * 
 * @author	Alexander Guevara (Alexander.Guevara@telus.com) 
 * @param string term to search
 * @param array set of database fields to search in
 * @return string Query condition
 */
function fullTextSearch( $term,$fields ){
	global $vars;

	$search = array(
		'condition' => '',
		'queryParams' => array(),
		'queryParamsType' => ''
	);
	$queries = explode(' ',$term);

	if( !empty($term) && sizeof($fields) ){
		$matchFields = array();
		foreach( $fields as $field ){
			if( preg_match('/^[a-zA-Z0-9_]+$/', $field) ){
				$matchFields[] = $field;
			}
		}			
		$terms = array();
		foreach ( $queries as $term ){		
			if( is_numeric($term) ){
				$numbers .= $term.' ';
			}else{
				$term = trim($term);
				if( $term !== '' ){
					$terms[] = $term;
				}
			}
		}
		if( !empty($terms) && !empty($matchFields) ){
			$search['condition'] = 'MATCH( '.implode(',', $matchFields).' ) AGAINST (? IN BOOLEAN MODE )';
			$search['queryParams'][] = implode(',', $terms);
			$search['queryParamsType'] = 's';
		}
				
		// Do we have any number? assume we are searching for "Issue Number"
		/*if( !empty($numbers) ){
			$extra =  app_get_quick_search(trim($numbers),array('number'));
			$search['condition'] .=( empty($terms)?$extra:' OR '.$extra );
		}*/	
		$vars['page'] = ($vars['extended'])?$vars['page']:0;		
	}else{
		return $search;
	}
	return $search;
}
/**
* Executes automated jobs (e.g. temp files removing)
*
* @return void
*/
function systemExecuteJobs(){
	// Dirs to scan	
	$dirs = array('upload/tmp/');

	
	foreach( $dirs as $dir ){
		// Files to exclude
		$_scanned_dir_arr = scandir( $dir );
		if ($_scanned_dir_arr) {
			$files = @array_diff( $_scanned_dir_arr, array( '.','..','index.html','.htaccess','.svn' ) ); 
			// Check each file time
			if(sizeof($files)){
				foreach($files as $file){			
					if( app_date_diff( filemtime($dir.$file),time(),'minutes' )>=config_load('files_delete_temp') ){
						@unlink($dir.$file);
					}
				}
			}
		}
	}
}
/**
* Validate input data and set class error message
* @return void
* @param array Data to be validated
* @param array Flag for returning all errors or one by one
*/
function validateForm( $data,$checkAll=false ){
	global $vars;

	$msg = '';
	$error = false;

	foreach( $data as $key => $info ){	
		$fieldName 	= $info[0];
		$fieldType 	= $info[1];
		$dictionary = $info[2];
		$fieldValue = $vars[$fieldName];
		switch( $fieldType ){
			case('n'): #numeric
				if( !is_numeric($fieldValue) || $fieldValue<1 ) $error = true;
			break;
			case('s'): #string
				if( empty($fieldValue) ) $error = true;
			break;
			case('a'): #array
				if( count($fieldValue) <1 ) $error = true;
			break;
			case('d'): #date
				if( !empty($fieldValue) ){
					if( !date_validation($fieldValue) ) $error = true;
				}
			break;
			case('u'): #url
				if( !empty($fieldValue) ){
					if( !http_url_validation($fieldValue) ) $error = true;
				}
			break;
			case('m'): #email
				if( !empty($fieldValue) ){
					if( !http_email_validation($fieldValue) ) $error = true;
				}
			break;
			default:
				$msg = '';
			break;
		}
		$msg .= ($error)?(string)$dictionary:'';
		if( $error && empty($msg) ) $msg = 'An unspecified error ocurred.';		
		// Do we have an error?, if we do and $checkAll set to false exit switch
		if( !empty($msg) ){
			if( !$checkAll ) break(1);
		}
	}
	if( empty( $msg ) ){
		return true;
	}else{
		$vars['message'] = $msg;
		return false;
	}
	return true;
}
/**
*
*/
function setSimpleJsonReturn($status,$message,$extra=array()){
	global $DB_SECURE;
	
	$return = array(
		'status' 	=> $status,
		'message' => $message
	);
	// Extra fields
	foreach( $extra as $k=>$v ){
		$return[$k] = $v;
	}
	// Show debug info in json (not recommended for production)
	if( JSON_DEBUG_INFO ){
		$return['debug_sql'] = string_remove_breaks($DB_SECURE->getError());
	}
	$vars['message'] = '';
	echo json_encode($return);
	exit();
}
/**
* GLOBALS
*/
/**
* @ignore
* Configuration related functions
*/
/**
* Loads configuration data from database
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return array Configuration values(s)
* @param string Configuration field to load, if set to 'all' we want all fields 
*/
function config_load($field) {
	global $DB_SECURE, $configLoaded, $config;
	
	if ($configLoaded) {
			//log_save('debug', 'Config already loaded', array($field));
			return $config[$field];    
	}    
	
	if ($field == 'all') {
			$sqlSELECT = "
					SELECT configname, configvalue 
					FROM configuration
			";
			
			$result = $DB_SECURE->query($sqlSELECT);
			$rows = $result->findAll();
			
			foreach ($rows as $data) {
					$config[$data['configname']] = string_unclean_value($data['configvalue']);
			}        
			//log_save('debug', 'All configuration table loaded', array($config));
			$configLoaded = true;        
			return $config;    
	} else {
			$sqlSELECT = "
					SELECT configvalue 
					FROM configuration 
					WHERE configname = ?
			";
			
			$result = $DB_SECURE->query($sqlSELECT, [$field], "s");
			$config = $result->findOne();
			//log_save('debug', 'Configuration field loaded', array($field));
			return $config['configvalue'] ?? null;
	}    
	
	return false;    
}
/**
* Set config value. Creates missing config entry.
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @return array void
* @param string Configuration field to set
* @param string Configuration value to set
*/
function config_set($configField, $configValue) {
	global $DB_SECURE, $$dbId_old, $cache, $config;
	
	if (!defined('TBL_CONFIGURATION')) {
		@define('TBL_CONFIGURATION', 'configuration');
	}
	
	try {
		$myValue = config_load($configField);
		
		$sqlUPDATE = "
			UPDATE configuration
			SET configvalue = ?
			WHERE configname = ?
		";
		
		$result = $DB_SECURE->query($sqlUPDATE, [$configValue, $configField], "ss");
		
		if ($result->getAffectedRows() == 0 && !isset($myValue)) {
			$insert = array(
					'configname'  => $configField,
					'configvalue' => $configValue,
			);
			
			$build_insert_result = $$dbId_old->sql_build_array_secure("INSERT", "configuration", $insert);
			$DB_SECURE->query($build_insert_result['query'], $build_insert_result['queryParams'], $build_insert_result['queryParamsType']);
		}
		$config[$configField] = $configValue;
		return true;
	} catch (Exception $e) {
		error_log("Database error in config_set: " . $e->getMessage());
		return false;
	}
}
function sanitize_input($input) {
	// If the input is an integer, just return it as it is
		if (is_int($input)) {
			return $input;
	}

	// Check if the input is an array
	if (is_array($input)) {
			// Recursively sanitize each element
			return array_map('sanitize_input', $input);
	}
	
	// Trim spaces and remove potentially harmful characters
	$input = trim($input);
	
	// Remove <script> tags and their contents
	$input = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $input);
	
	// Strip slashes
	$input = stripslashes($input);
	
	// Convert special HTML characters to prevent script injection
	$input = strip_tags($input);
	$input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
	
	// Escape potentially harmful SQL characters
	$input = preg_replace('/[\'\";]/', '', $input);
	
	return $input;
}
/**
* Handles POST and GET HTTP data
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return array Values of each parsed data
*/
function http_parse_incoming(){
	global $_GET , $_POST , $HTTP_GET_VARS, $HTTP_POST_VARS, $HTTP_CLIENT_IP, $REQUEST_METHOD, $REMOTE_ADDR, $HTTP_PROXY_USER, $HTTP_X_FORWARDED_FOR;

	$return = array();

	if( is_array($_GET) ){
		foreach($_GET as $k => $v) {
		//while( list($k, $v) = each($_GET) ){
			if ( $k == 'INFO' ) continue;

			if( is_array($_GET[$k]) ){
				foreach($_GET[$k] as $k2 => $v2) {
				//while( list($k2, $v2) = each($_GET[$k]) ){
					$return[$k][ string_clean_key($k2) ] = string_clean_value($v2);
				}
			}else{
				$return[$k] = string_clean_value($v);
			}
		}
	}

	if( is_array($_POST) ){
		foreach($_POST as $k => $v) {
		//while( list($k, $v) = each($_POST) ){
			if ( is_array($_POST[$k]) ){
				foreach($_POST[$k2] as $k2 => $v2) {
				//while( list($k2, $v2) = each($_POST[$k]) ){
					$return[$k][ string_clean_key($k2) ] = string_clean_value($v2);
				}
			}else{
				$return[$k] = string_clean_value($v);
			}
		}
	}

	$remoteAddress = isset($_SERVER['REMOTE_ADDR']) ? trim((string)$_SERVER['REMOTE_ADDR']) : '';
	$return['IP_ADDRESS'] = filter_var($remoteAddress, FILTER_VALIDATE_IP) ? $remoteAddress : '';
	$return['request_method'] = ( $_SERVER['REQUEST_METHOD'] != "" ) ? strtolower($_SERVER['REQUEST_METHOD']) : strtolower($REQUEST_METHOD);

	return $return;
}
/**
* Set all cookies for the application
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @param array Keys and values to store
* @param string What to do with cookies [crete|delete]
* @return void
*/
function http_handle_cookies( $cookies,$type='create' ){
	
	$cookieName = config_load('cookie_name');
	$timeDelete = time()-86400;
	$timeCreate = 60 * 60 * 24 * 30 + time();
	if( $type=='rebuild' ){
		foreach( $cookies as $k=>$v ){
			http_secure_setcookie($cookieName."[$k]",$v,$timeDelete);
		}
		foreach( $cookies as $k=>$v ){
			http_secure_setcookie($cookieName."[$k]",$v,$timeCreate);
		}
	}else{
		$time = ($type=='create')?$timeCreate:$timeDelete;
		foreach( $cookies as $k=>$v ){
			http_secure_setcookie($cookieName."[$k]",$v,$time);
		}
	}	
}
/**
 * Get a specific cookie
 * @author Alexander Guevara (Alexander.Guevara@telus.com)
 * @param string Cookie variable
 * @return string Cookie value
 */
function http_get_cookie( $cookie ){
	$cookieName = config_load('cookie_name');
  return $_COOKIE[$cookieName][$cookie];
}
/**
 *Set a specific cookie
 * @author Alexander Guevara (Alexander.Guevara@telus.com)
 * @param string Cookie variable
 * @return string Cookie value
 */
function http_set_cookie( $cookie,$value ){
	$time = 120 * 60 * 24 * 30 + time();
	$cookieName = config_load('cookie_name');
  http_secure_setcookie($cookieName."[$cookie]",$value,$time);
  return true;
}

/**
* Hardened cookie setter with secure defaults and legacy PHP fallback.
*/
function http_secure_setcookie($name, $value, $expires){
	$params = session_get_cookie_params();
	$path = !empty($params['path']) ? $params['path'] : '/';
	$domain = isset($params['domain']) ? $params['domain'] : '';
	$secure = !empty($params['secure']) || (isset($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off');
	$httpOnly = true;
	$sameSite = 'Lax';

	if (PHP_VERSION_ID >= 70300) {
		return setcookie($name, $value, array(
			'expires' => (int)$expires,
			'path' => $path,
			'domain' => $domain,
			'secure' => $secure,
			'httponly' => $httpOnly,
			'samesite' => $sameSite
		));
	}

	return setcookie($name, $value, (int)$expires, $path . '; samesite=' . $sameSite, $domain, $secure, $httpOnly);
}
/**
* Email validation
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return bool returns true if valid email address
* @param string Email address
*/
function http_email_validation($email){
	$email = preg_replace( "#[\n\r\*\'\"<>&\%\!\(\)\{\}\[\]\?\\/]#", '', $email );	
	return ( preg_match( "/^.+\@(\[?)[a-zA-Z0-9\-\.]+\.([a-zA-Z]{2,4}|[0-9]{1,4})(\]?)$/", $email) ) ? true : false;
}
/**
* URL validation
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return bool returns true if valid url
* @param string Email address
*/
function http_url_validation($url){
	if( preg_match(
	'/^(http|https):\/\/[a-z0-9]+([\-\.]{1}[a-z0-9]+)*\.[a-z]{2,5}'
	.'((:[0-9]{1,5})?\/.*)?$/i' ,$url)){
		return true;
	}else{
		return false;
	}
}
/**
* Generate board url (example: http://www.example.com)
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Site URL
* @param bool $without_script_path if set to true the script path gets not appended (example: http://www.example.com)
* @param bool $append True if we want to include wrapper index file (index.php)
*/
function http_site_url($without_script_path = false,$append=false){
	global $config;
	
	$server_name = (!empty($_SERVER['SERVER_NAME'])) ? $_SERVER['SERVER_NAME'] : getenv('SERVER_NAME');
	$server_port = (int) 443; //(!empty($_SERVER['SERVER_PORT'])) ? (int) $_SERVER['SERVER_PORT'] : (int) getenv('SERVER_PORT');

	// Forcing server vars is the only way to specify/override the protocol
	if ($config['force_server_vars'] || !$server_name){
		$server_protocol = ($config['server_protocol']) ? $config['server_protocol'] : (($config['cookie_secure']) ? 'https://' : 'http://');
		$server_name = $config['server_name'];
		$server_port = (int) $config['server_port'];
		$script_path = $config['script_path'];

		$url = $server_protocol . $server_name;
	}else{		
		// Do not rely on cookie_secure, users seem to think that it means a secured cookie instead of an encrypted connection
		$cookie_secure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on') ? 1 : 0;
		// $url = (($cookie_secure) ? 'https://' : 'http://') . $server_name;
		$url = 'https://' . $server_name;
		
		$script_path = config_load('site_path');
	}
	if ($server_port && (($config['cookie_secure'] && $server_port <> 443) || (!$config['cookie_secure'] && $server_port <> 80))){
		$url .= ':' . $server_port;
	}
	if (!$without_script_path){
		$url .= config_load('site_path');
	}
	// Strip / from the end
	if (substr($url, -1, 1) == '/'){
		$url = substr($url, 0, -1);
	}
	return $url.(($append)?'/index.php':'');
}
/**
* Extract current session page
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @param string $root_path current root path (root_path)
*/
function http_extract_current_page($root_path){
	$page_array = array();

	// First of all, get the request uri...
	$script_name = (!empty($_SERVER['PHP_SELF'])) ? $_SERVER['PHP_SELF'] : getenv('PHP_SELF');

	// this hack is for local development and won't affect Non-Prod or Prod flow
	if (strpos($script_name, '/postlaunch') !== 0) {
    $script_name = '/postlaunch' . $script_name;
	}

	$args = (!empty($_SERVER['QUERY_STRING'])) ? explode('&', $_SERVER['QUERY_STRING']) : explode('&', getenv('QUERY_STRING'));

	// If we are unable to get the script name we use REQUEST_URI as a failover and note it within the page array for easier support...
	if (!$script_name)
	{
		$script_name = (!empty($_SERVER['REQUEST_URI'])) ? $_SERVER['REQUEST_URI'] : getenv('REQUEST_URI');
		$script_name = (($pos = strpos($script_name, '?')) !== false) ? substr($script_name, 0, $pos) : $script_name;
		$page_array['failover'] = 1;
	}

	// Replace backslashes and doubled slashes (could happen on some proxy setups)
	$script_name = str_replace(array('\\', '//'), '/', $script_name);

	// Now, remove the sid and let us get a clean query string...
	$use_args = array();

	// Since some browser do not encode correctly we need to do this with some "special" characters...
	// " -> %22, ' => %27, < -> %3C, > -> %3E
	$find = array('"', "'", '<', '>');
	$replace = array('%22', '%27', '%3C', '%3E');

	foreach ($args as $key => $argument){
		if (strpos($argument, 'sid=') === 0 ){
			continue;
		}

		$use_args[str_replace($find, $replace, $key)] = str_replace($find, $replace, $argument);
	}
	unset($args);

	// The current query string
	$query_string = trim(implode('&', $use_args));

	// basenamed page name (for example: index.php)
	$page_name = basename($script_name);
	$page_name = urlencode(htmlspecialchars($page_name));

	// current directory within the phpBB root (for example: adm)
	$root_dirs = explode('/', str_replace('\\', '/', system_project_path($root_path)));
	$page_dirs = explode('/', str_replace('\\', '/', system_project_path('./')));
	$intersection = array_intersect_assoc($root_dirs, $page_dirs);

	$root_dirs = array_diff_assoc($root_dirs, $intersection);
	$page_dirs = array_diff_assoc($page_dirs, $intersection);

	$page_dir = str_repeat('../', sizeof($root_dirs)) . implode('/', $page_dirs);

	if ($page_dir && substr($page_dir, -1, 1) == '/'){
		$page_dir = substr($page_dir, 0, -1);
	}

	// Current page from root (for example: adm/index.php?i=10&b=2)
	$page = (($page_dir) ? $page_dir . '/' : '') . $page_name . (($query_string) ? "?$query_string" : '');

	// The script path from the webroot to the current directory (for example: /site/adm/) : always prefixed with / and ends in /
	$script_path = trim(str_replace('\\', '/', dirname($script_name)));

	// The script path from the webroot to the phpBB root (for example: /phpBB3/)
	$script_dirs = explode('/', $script_path);
	array_splice($script_dirs, -sizeof($page_dirs));
	$root_script_path = implode('/', $script_dirs) . (sizeof($root_dirs) ? '/' . implode('/', $root_dirs) : '');

	// We are on the base level (phpBB root == webroot), lets adjust the variables a bit...
	if (!$root_script_path){
		$root_script_path = ($page_dir) ? str_replace($page_dir, '', $script_path) : $script_path;
	}

	$script_path .= (substr($script_path, -1, 1) == '/') ? '' : '/';
	$root_script_path .= (substr($root_script_path, -1, 1) == '/') ? '' : '/';

	$page_array += array(
		'page_name'			=> $page_name,
		'page_dir'			=> $page_dir,
		'query_string'		=> $query_string,
		'script_path'		=> str_replace(' ', '%20', htmlspecialchars($script_path)),
		'root_script_path'	=> str_replace(' ', '%20', htmlspecialchars($root_script_path)),
		'page'				=> $page
	);

	return $page_array;
}
/**
* Get all the query string from the url* 
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @param array String variables to exclude
* @return string Query string
*/
function http_get_query_string($extract=array()){
	$args = (!empty($_SERVER['QUERY_STRING'])) ? explode('&', $_SERVER['QUERY_STRING']) : explode('&', getenv('QUERY_STRING'));
	
	// Now, remove the sid and let us get a clean query string...
	$use_args = array();

	// Since some browser do not encode correctly we need to do this with some "special" characters...
	// " -> %22, ' => %27, < -> %3C, > -> %3E
	$find = array('"', "'", '<', '>');
	$replace = array('%22', '%27', '%3C', '%3E');

	foreach ($args as $key => $argument){
		if (strpos($argument, 'action=') === 0 || strpos($argument, 'page=') === 0)
		{
			continue;
		}
		if( in_array(substr( $argument , 0  ,strrpos($argument, "=") ),$extract) ){
			continue;
		}
		$use_args[str_replace($find, $replace, $key)] = str_replace($find, $replace, $argument);
	}
	unset($args);

	// The current query string
	$query_string = trim(implode('&', $use_args));
		
	return $query_string;
}
/**
* Get rid of undesired characters on HTTP post and get data values
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Cleaned value
* @param string Value to clean
*/
function string_clean_value($val){
	if ($val == ''){
		return '';
	}
	$val = str_replace( "&#032;", " ", $val );
	$val = str_replace( "&#092;", " ", $val );
	$val = str_replace( chr(0xCA), "", $val );
	$val = str_replace( "&"            , "&amp;"         , $val );
	$val = str_replace( "<!--"         , "&#60;&#33;--"  , $val );
	$val = str_replace( "-->"          , "--&#62;"       , $val );
	$val = preg_replace( "/<script/i"  , "&#60;script"   , $val );
	$val = str_replace( ">"            , "&gt;"          , $val );
	$val = str_replace( "<"            , "&lt;"          , $val );
	$val = str_replace( "\""           , "&quot;"        , $val );
	$val = preg_replace( "/\n/"        , "<br>"          , $val );
	$val = preg_replace( "/\\\$/"      , "&#036;"        , $val );
	$val = preg_replace( "/\r/"        , ""              , $val );
	$val = str_replace( "!"            , "&#33;"         , $val );
	$val = str_replace( "'"            , "&#39;"         , $val );
	$val = preg_replace( "/\\\(?!&amp;#|\?#)/", "&#092;", $val ); 
	$val = str_replace('�'						,'&quot;',$val);
	$val = str_replace('�'						,'&quot;',$val);
	return $val;
}
/**
* Returns real html tag from html entities
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string HTML tag
* @param string Value to unclean
*/
function string_unclean_value($val){
	if ($val == ''){
		return '';
	}
	$val = str_replace( "&#032;", "", $val );
	$val = str_replace( "&#092;", "", $val );
	$val = str_replace( chr(0xCA), "", $val );
	$val = str_replace( "&amp;"        , "&"         , $val );
	$val = str_replace( "&gt;"            , ">"          , $val );
	$val = str_replace( "&lt;"            , "<"          , $val );
	$val = str_replace( "&quot;"           , "\""        , $val );
	$val = preg_replace( "/\n/"        , "<br>"          , $val );
	$val = str_replace( "&#33;"            , "!"         , $val );
	$val = str_replace( "&#39;"            , "'"         , $val );
	return $val;
}
/**
* Variable chooser
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Chosen variable
* @param array Set of values to choose
*/
function string_select_var($array){
	if ( !is_array($array) ) return -1;
	ksort($array);
	$chosen = -1;
	foreach ($array as $k => $v){
		if (isset($v)){
			$chosen = $v;
			break;
		}
	}
	return $chosen;
}
/**
* Converts html breaks to new lines
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string New Lines
* @param string Data to convert
*/
function string_br2nl($t=""){
	$t = preg_replace( "#(?:\n|\r)?<br />(?:\n|\r)?#", "\n", $t );
	$t = preg_replace( "#(?:\n|\r)?<br>(?:\n|\r)?#"  , "\n", $t );
	$t = preg_replace( "#(?:\n|\r)?<br/>(?:\n|\r)?#" , "\n", $t );
	return $t;
}
/**
* Converts html breaks to excel new lines
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @return string New Lines
* @param string Data to convert
*/
function string_br2Excelnl($t=""){
	$t = preg_replace( "#(?:\n|\r)?<br />(?:\n|\r)?#", chr(10), $t );
	$t = preg_replace( "#(?:\n|\r)?<br>(?:\n|\r)?#"  , chr(10), $t );
	$t = preg_replace( "#(?:\n|\r)?<br/>(?:\n|\r)?#" , chr(10), $t );
	return $t;
}
/**
* Converts new lines to html breaks
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string HTML break lines
* @param string Data to convert
*/
function string_nl2br($t=""){	
	$t = str_replace( "\n", "<br/>", $t );
	$t = str_replace( "<br>", "<br/>", $t );	
	return $t;
}
/**
* Elimiates break lines and convert them to white spaces
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @return string New text
* @param string Data to convert
*/
function string_remove_breaks($t=""){
	$t = str_replace("\r",'', $t );
	$t = str_replace("\n",'', $t );
	$t = str_replace("\t",'', $t );
	return $t;
}
/**
* Returns unique id
* @param string $extra additional entropy
*/
function string_unique_id($extra = 'c'){
	static $dss_seeded = false;

	$val = config_load('rand_seed') . microtime();
	$val = md5($val);
	$config['rand_seed'] = md5(config_load('rand_seed') . $val . $extra);

	if ($dss_seeded !== true && (config_load('rand_seed_last_update') < time() - rand(1,10))){
		config_set('rand_seed', $config['rand_seed']);
		config_set('rand_seed_last_update', time());
		$dss_seeded = true;
	}
	return substr($val, 4, 16);	
}
/**
*
*/
function string_starts_with($string, $look){
	return strpos($string, $look)===0;
}
/**
* Truncate text to desired length
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Truncated text
* @param string Text to truncate
* @param int Character length
*/
function string_truncate($text,$limit=30){
	if (strlen($text) > $limit){
		$text = substr($text,0, $limit - 3) . "...";
		$text = preg_replace( "/&(#(\d+;?)?)?\.\.\.$/", '...', $text );
	}else{
		$text = preg_replace( "/&(#(\d+?)?)?$/", '', $text );
	}
	return $text;
}
/**
* 
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return 
* @param 
* @param 
*/
function string_pad($text,$pad='_PAD_LEFT',$minbytes=4,$fill=0){
	switch($pad){
		case('_PAD_RIGHT'):
			$padString = str_pad($text, $minbytes,$fill,STR_PAD_RIGHT);
		break;
		case('_PAD_LEFT'):
			$padString = str_pad($text, $minbytes,$fill,STR_PAD_LEFT);
		break;
	}
	return $padString;
}
/**
* @ignore
* Numbers related functions
*/
/**
* Convert bytes to KB, MB and GB
* @author		(php at wormss dot net)
* @return int Size in readable format
* @param int Size in bytes
* @param int Round format
*/
function numbers_byte_size($size,$round=0){ 
    $sizes = array('B', 'kB', 'MB', 'GB');
    for ($i=0; $size > 1024 && $i < count($sizes) - 1; $i++) $size /= 1024; 
    return round($size,$round).$sizes[$i];
}
/**
* @ignore
* Date related functions
*/
/**
*
*/
function date_to_mysql( $date ){
	if($date===null OR $date=='') return null;
	$date = substr( $date,0,10 );
	if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)) {
		return $date;
	}
	list($day,$month,$year) = array_map('intval', explode('/', $date));
	return date('Y-m-d',mktime(0, 0, 0, $month, $day, $year));
	
}
/**
*
*/
function date_from_mysql( $date=null ){
	if($date===null) return '';
	$date = substr( $date,0,10 );
	list($year,$month,$day) = explode('-', $date);
	return date('d/m/Y',mktime(0, 0, 0, $month, $day, $year));
	
}
/**
* Calculates the difference between two timestamps
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return int Difference between two dates
* @param int Timestamp Date From
* @param int Timestamp Date To
* @param string Type [minutes|hours|days|weeks|months|years]
*/
function app_date_diff( $from,$to,$type='days' ){
	
	if ( $from > $to ) return 0;

	$myDif = ( $to-$from );
	
	switch( $type ){
		case('minutes'):$myDif = floor($myDif/60);break;
		case('hours'):  $myDif = floor($myDif/60/60);break;
		case('days'):   $myDif = floor($myDif/60/60/24);break;
		case('weeks'):  $myDif = floor($myDif/60/60/24/7);break;
		case('months'): $myDif = floor($myDif/60/60/24/7/4);break;
		case('years'):  $myDif = floor($myDif/365/60/60/24);break;
		default:        $myDif = 0;
	}
	return $myDif ;
}	
/**
* Search a directory and its contents
*
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @returns array Path  content
* @param string Path to browse
* @param string How deep to browse (-1=unlimited)
* @param string Search Mode ["FULL"|"DIRS"|"FILES"]
* @param int void Must not be defined
*/
function files_search_dir ( $path , $maxDepth = -1 , $mode = "DIRS" , $d = 0,$exclude=array() ){
	 if ( substr ( $path , strlen ( $path ) - 1 ) != '/' ) { $path .= '/' ; }      	 
	 $dirList = array () ;
	 if ( $mode != "FILES" ) { $dirlist[] = $path;}	 
	 if ( $handle = @opendir ( $path ) ){			 
		 while ( false !== ( $file = readdir ( $handle ) ) ){
				if ( $file != '.' && $file != '..' && $file != '.svn' ){
					$file = $path . $file ;
					if ( ! is_dir ( $file ) ) {
						if ( $mode != "DIRS" ) {
							if( !in_array(files_get_extension($file),$exclude) )
								$dirList[] = $file ; 
						}else{
							if( !in_array($path,$dirList) )
								$dirList[] = $path ; 
						}
				}elseif ( $d >=0 && ($d < $maxDepth || $maxDepth < 0) ){									 
					$result = files_search_dir ( $file . '/' , $maxDepth , $mode , $d + 1 ) ;
					$dirList = array_merge ( $dirList , $result ) ;
				}
			}
		}
		closedir( $handle ) ;
	 }	 
	 if ( $d == 0 ) { natcasesort ( $dirList ) ; }
	 return ( $dirList ) ;
}
/**
*
*/
function files_get_extension($filename){
	if (strpos($filename, '.') === false){
		return '';
	}
	$filename = explode('.', $filename);
	return array_pop($filename);
}
/**
*
*/
function files_get_filename($filename){
	if (strpos($filename, '.') === false){
		return '';
	}
	$filename = explode('.', $filename);
	array_pop($filename);									
	return array_pop($filename);									
}
/**
* Get filesize
*/
function files_get_filesize($filename){
	return @filesize($filename);
}
/**
* Check if file is an image (mimetype)
*
* @return true if it is an image, false if not
*/
function files_is_image($mimetype){
	return (strpos($mimetype, 'image/') !== false) ? true : false;
}
/**
*
*/
function files_dir_foldersize($path){
  if(!file_exists($path)) return 0;
  if(is_file($path)) return filesize($path);
  $ret = 0;
  foreach(glob($path."/*") as $fn)
    $ret += files_dir_foldersize($fn);
  return $ret;
}
/**
*
*/
function files_require($file){
	$rootPath = http_extract_current_page(__FILE__);
	if( $rootPath['page_dir']==='../..' )
		require_once ('./'.$file);
	else
		require_once ('./../'.$file);	
	return true;
}
/**
* @ignore
* Log and Debugging related functions
*/
/*
* Log system actions
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return bool void
* @param string Type of log to store [debug|error]
* @param string System message
* @param array Extra variables to store
*/
function log_save( $mode,$message,$varDump ){
	global $vars;
	$file = 'error.log';
	if( $mode=='debug'){
		$file = 'debug.log';
	}elseif( $mode=='database'){
		$file = 'db.log';
	}
	if( !$file )
		return false;

	if ( $fp = @fopen('../logs/'.$file, 'a') ){
		$data = time().';'.$message.';'.@implode('::',$varDump).';'.@implode('::',$vars)."\n";
		fwrite($fp, $data);
		fclose($fp);
	}
	return true;
}
/**
* @ignore
* System related functions
*/
/*
* Unloads cache and closes database
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return bool void
*/
function system_garbage_collection(){
	global $cache,$DB_SECURE;
	// Unload cache, must be done before the DB connection if closed
	if (!empty($cache)){
		$cache->unload();
	}
	// Close DB connection.
	if (!empty($DB_SECURE)){
		$DB_SECURE->close();
	}
}
/**
* Error and Message handler, could be called with trigger_error
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return mixed false if the function could not handle the error
*/
function system_error_handler($errno,$messageText,$errFile,$errLine){
	// Just to save some lines of code on this file
	include_once('functions_error_handler.php');
}
/**
* A wrapper for realpath
* @ignore
*/
function system_project_path($path){
	return realpath($path);
}
/**
 * Valdiates Browser version
 * @return bool True when new tech browser detected
 */
function system_browser_version($returnBrowser=true){	
	$browser = new Browser();	
	return $browser->getBrowser();
}

/**
* Creates keywrods for database text field (fulltext)
*/
function app_create_keywords( $keywords ){
	$_keywords = '';
	foreach( $keywords as $_keyword ){
		if( strlen($_keyword ) >1 ){
			$_keywords .= strtolower( $_keyword ).' ';
		}
	}	
	return trim( $_keywords );
}
/**
* Gets HTTP vars
*/
function http_get_var( $variable,$_arry=array() ){
	global $vars;	
	if( !is_array( $vars[$variable] ) ){
		$_value = trim( $vars[$variable] );
	}else{		
		# if a matrix variable?
		if( count( $_arry )>0 ){
			$_value = $vars[$variable][ $_arry[0] ];
		}else{
			$_value = $vars[$variable];
		}		
	}
	return $_value;
}
/**
*
*/
function debug_screen( $_arr,$_stop=true ){	
	global $vars;	
	
	if( empty($_arr) && count( $_arr )<1 ) $_arr = $vars;	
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
 * Sends to a page via header directive
 * @author		Alexander Guevara (Alexander.Guevara@telus.com)
 * @returns void
 * @param string URL to execute with header
 * @param string Last message in the session, this prevents sending a message via URL
 */
function html_send_header( $page,$message='' ){	
	system_garbage_collection();
	if ( $message )
		$_SESSION['S_LAST_MESSAGE'] = $message;	
	@header("Location: $page");	
	exit();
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
		$token = md5(uniqid((string)mt_rand(), true));
	}
	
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
	if (!isset($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
		return false;
	}

	if (function_exists('hash_equals')) {
		return hash_equals($_SESSION['csrf_token'], $token);
	}

	return $_SESSION['csrf_token'] === $token;
}
/**
* check against single login DB to generate a new username
* @return string
*/
function getUsername($_firstname,$_lastname){
	global $DB_SL_SECURE;
	$_username = false;
	
	$firstname = string_unclean_value(string_unclean_value_path($_firstname));
	$lastname = string_unclean_value(string_unclean_value_path($_lastname));
	
	$_username_ary = array(
		strtolower(substr($firstname, 0, 1) . $lastname),
		strtolower($lastname . substr($firstname, 0, 1)),
		strtolower($lastname . substr($firstname, 0, 4)),
		strtolower($firstname . $lastname)
	);
	
	foreach ($_username_ary as $_name) {
		$query = "
			SELECT u.user_id
			FROM users AS u
			WHERE u.username = ?
		";
		
		$params = [trim($_name)];
		$paramTypes = "s";
		
		$result = $DB_SL_SECURE->query($query, $params, $paramTypes);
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
/**
 * return validation result against Single Login users_reference table
 * add user account link references to single login DB
 * create user account in single login DB if necessary
 * @param mixed 
 * @return string message
 */
function linkSingleLoginAccount($email, $site_id)
{
	global $DB,$dbId_old,$DB_SECURE,$DB_SL,$DB_SL_SECURE;	
	
	//Getting the user data (for the id) after inserting a new user
	$query = "
		SELECT firstname, lastname, user_id
		FROM users
		WHERE email=?
	";
	$queryParams = [$email];
	$queryParamsType = "s";
	$result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
	$user_data = $result->findOne();
	
	$site_user_id = $user_data['user_id'];

	#find SL user_id with matching email address from SL_db
	$rows = findUserByEmail($email,$DB_SL_SECURE);
				
	#did we find a matching user account in single login?
	if ($rows==null) {	#no matching account. we will provide a prompt and ask to contact single login admin to create account there.
		$_result_msg = "Please contact Single Login Administrator to enable SSO login for this user.";		
	}
	else { #if we found matching account, we update the SL users_references
		$_result_msg = updateSingleLoginUserReference($rows['user_id'], $site_id, $site_user_id);
	}
	
	return $_result_msg;
}
/**
 * return validation result against Single Login users_reference table
 * add user account link references to single login DB
 * @param mixed 
 * @return string message
 */
function updateSingleLoginUserReference ($sl_user_id, $site_id, $site_user_id) {
	global $DB,$DB_SECURE,$DB_SL,$DB_SL_SECURE;	
			
	#check if we already have a row in users_references
	$query = "
		SELECT *
		FROM users_references
		WHERE user_id=? AND related_id=?
	";
	$queryParams = [$sl_user_id,$site_id];
	$queryParamsType = "ii";
	$result = $DB_SL_SECURE->query($query, $queryParams, $queryParamsType);
	$rows = $result->findOne();
	
	if ($rows==null) {
		#insert link row into users_references table
		$insertSQL = "INSERT INTO users_references (ref_type, user_id, related_id, link_id)	VALUES (?, ?, ?, ?)";
		
		$sqlParams = [
			'SITE',
			$sl_user_id,
			$site_id,
			$site_user_id,
		];
		$sqlParamsType = "siii";
		
		if (!$DB_SL_SECURE->query($insertSQL, $sqlParams, $sqlParamsType)) {
			die('Error: ' . $DB_SL_SECURE->getError());
		}
		else {
			$_result_msg = "Account linked to Single login successfully."; //users_refernces row created
		}
	}
	else {
		
		#is the row data matching? if not, we update the values
		if ($rows['link_id']==$site_user_id) {
			#matching, don't need to update
			$_result_msg = "Account linked to Single login successfully.";    //users_references row already exist and matching
		}
		else {
			#update users_references table
			$updateSQL = " UPDATE users_references SET link_id = ? WHERE user_id=? AND related_id=?";
			
			$sqlParams = [
				$site_user_id,
				$sl_user_id,
				$site_id,
			];
			$sqlParamsType = "iii";
			
			if (!$DB_SL_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
				die('Error: ' . $DB_SL_SECURE->getError());
			}
			else {
				$_result_msg = "Account linked to Single login successfully.";    //users_references row updated.
			}
		}
	}
	
	return $_result_msg;
}
/**
 * generate random password
 * combination of allowed characters
 * @param int 
 * @return string
 */
function generate_secure_password($length = 12): string {
	$upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
	$lower = 'abcdefghijklmnopqrstuvwxyz';
	$numbers = '0123456789';
	$special = '!@#$%^&*()-=+[]{}|<>?';

	// Combine all allowed characters into one string
	$allChars = $upper.$lower.$numbers.$special;

	$charactersLength = strlen($allChars);
	$randomPassword = '';
	for ($i = 0; $i < $length; $i++) {
		// random_int() is cryptographically secure
		$index = random_int(0, $charactersLength - 1);
		$randomPassword .= $allChars[$index];
	}
	return $randomPassword;
}
/**
 * find user from users table by email address
 * @param string, db connection 
 * @return arraay
 */
function findUserByEmail($email,$target_DB) {
	//check if the email address is already being used for one of the existing user
	 $sqlSELECT = "
			SELECT u.*
			FROM users AS u
			WHERE u.email = ?
	";
	
	$result = $target_DB->query($sqlSELECT, [$email], "s");
	$row = $result->findOne();
	
	return $row;
}
/**
*
*/
function string_unclean_value_path($val){
	if ($val == ''){
		return '';
	}
	$val = str_replace( "&#092;", "\\", $val );
	return $val;
}
/**
* Generates a random string (8 chars length)
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @param 
* @return string New random string
*/
function string_random_word( $length=8 ){
	$str = '';
	$chars = array(
		 "1","2","3","4","5","6","7","8","9","0",
		 "a","A","b","B","c","C","d","D","e","E","f","F","g","G","h","H","i","I","j","J",
		 "k","K","l","L","m","M","n","N","o","O","p","P","q","Q","r","R","s","S","t","T",
		 "u","U","v","V","w","W","x","X","y","Y","z","Z");

	$count = count($chars) - 1;

	srand((double)microtime()*1000000);

	for($i = 0; $i < $length; $i++){
		$str .= $chars[rand(0, $count)];
	}
	return($str);
}
?>