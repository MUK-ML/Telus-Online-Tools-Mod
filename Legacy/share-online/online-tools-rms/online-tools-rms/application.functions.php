<?php
require_once("database/database.php");

/********************functions start*************************/
function getSecureDB($type = 'default') {
	global $server, $DBusername, $DBpassword, $DBname, $DBname_SL, $DBPort;
	static $DB_SECURE = null;
	static $DB_SL_SECURE = null;
	
	if ($type === 'sl') {
		if ($DB_SL_SECURE === null) {
			$DB_SL_SECURE = new Database(
				$server, 
				$DBusername, 
				$DBpassword, 
				$DBname_SL, 
				$DBPort
			);
		}
		return $DB_SL_SECURE;
	} else {
		if ($DB_SECURE === null) {
			$DB_SECURE = new Database(
				$server, 
				$DBusername, 
				$DBpassword, 
				$DBname, 
				$DBPort
			);
		}
		return $DB_SECURE;
	}
}


/*check user type
$userArr = Array of usertype
Return true if current user type matches one of the user type in $userArr.

User types
1 = admin
2 =	Device Lead
3 = TELUS Lab
4 = mobileLive
5 = Device Evolution
6 = Tech Mahindra
7 = OEM 
*/
function check_allow_user_type($userArr) {
	$display = false;
	foreach ($userArr as $userType) {
		if ($_SESSION['user_type'] == $userType) {
			$display = true;
			break;
		}
	}
	return $display;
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
 * Initiate page start
 *  
 */
function Start_Session(){
	global $session_name_public, $current_user_id;
	global $server, $DBusername, $DBpassword, $DBname, $DBPort;
	static $sessionHandlerInitialized = false;

	session_name($session_name_public);

	if (!$sessionHandlerInitialized) {
		$sessionDriver = strtolower((string)(defined('SESSION_STORAGE_DRIVER') ? SESSION_STORAGE_DRIVER : 'database'));
		$sessionTable = (string)(defined('SESSION_STORAGE_TABLE') ? SESSION_STORAGE_TABLE : 'php_session_store');
		$sessionTtl = (int)(defined('SESSION_STORAGE_TTL') ? SESSION_STORAGE_TTL : 7200);

		if ($sessionTtl <= 0) {
			$sessionTtl = 7200;
		}

		@ini_set('session.gc_maxlifetime', (string)$sessionTtl);

		if ($sessionDriver !== 'database' && $sessionDriver !== 'files') {
			trigger_error('Invalid SESSION_STORAGE_DRIVER value. Falling back to files.', E_USER_WARNING);
			$sessionDriver = 'files';
		}

		if ($sessionDriver === 'database') {
			require_once(__DIR__.'/php_libraries/class.session_database.php');

			$DB_SESSION = new mysqli($server, $DBusername, $DBpassword, $DBname, (int)$DBPort);
			if ($DB_SESSION->connect_error) {
				trigger_error('Unable to connect to database session backend.', E_USER_ERROR);
			}

			$sessionTableSafe = preg_replace('/[^a-zA-Z0-9_]/', '', $sessionTable);
			$createSessionTableSql = "
				CREATE TABLE IF NOT EXISTS {$sessionTableSafe} (
					session_id VARCHAR(128) NOT NULL,
					session_data MEDIUMTEXT NOT NULL,
					last_activity INT(11) NOT NULL,
					updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
					PRIMARY KEY (session_id),
					KEY idx_last_activity (last_activity)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			";

			if (!$DB_SESSION->query($createSessionTableSql)) {
				trigger_error('Unable to ensure database session table exists.', E_USER_ERROR);
			}

			$sessionHandler = new Session_Database($DB_SESSION, $sessionTableSafe, $sessionTtl);
			if (!session_set_save_handler($sessionHandler, true)) {
				trigger_error('Failed to register database session handler.', E_USER_ERROR);
			}
		}

		$sessionHandlerInitialized = true;
	}

	if (session_status() !== PHP_SESSION_ACTIVE) {
		session_start();
	}

	if(isset($_SESSION['user_id'])) {
		$current_user_id = $_SESSION['user_id']; 
	}
}
/**
 * Disable Direct Access to a page
 *  
 */
function Disable_Direct_Access(){
	if (!isset($_SERVER['HTTP_REFERER']) OR parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST) != $_SERVER['SERVER_NAME']){
	   die('Direct access not permitted');
	} 
}
/**
 * Update single login last activity
 *  
 */
function Update_SingleLogin_Last_Activity(){
	$DB_SL_SECURE = getSecureDB('sl');
	
	$_current_time = time();
	$sqlUpdate = "
		UPDATE sessions 
		SET 
			last_activity = ?,
			last_activity_int = ?,
			module = ?
		WHERE session_id = ?";

	$sqlParams = [
		date("Y-m-d h:i:s a", $_current_time),
		(int)$_current_time,
		'rms',
		$_SESSION['single_login_session_id']
	];
	$sqlParamsType = "siss";

	$DB_SL_SECURE->query($sqlUpdate, $sqlParams, $sqlParamsType);
}

function generateFingerprint() {
	return hash('sha256', json_encode([
		'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
	]));
}

/**
 * Creates a session on the database
 * @return True when table is created 
 */
function CreateSessionTable(){
	$DB_SECURE = getSecureDB();
	
	// Delete form table just in case is duplicated
	DestroySession(session_id());

	// Regenerate session ID on login and remove old session storage row.
	session_regenerate_id(true);	
	
	//destroy idle sessions
	PurgeSessionTable();

	$fingerprint = generateFingerprint();

	$sqlInsert = "
		INSERT INTO sessions 
		(phpsessid,session_id, user_id, last_activity, last_activity_int, module, target, fingerprint)
		VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
	
	$sqlParams = [
		$_SESSION['single_login_session_id'],
		(string)session_id(),
		(string)$_SESSION['user_id'],
		date("Y-m-d h:i:s a", $_SESSION['timeout']),
		(int)$_SESSION['timeout'],
		'login',
		'F',
		$fingerprint
	];
	$sqlParamsType = "ssssisss";
	
	$DB_SECURE->query($sqlInsert, $sqlParams, $sqlParamsType);
	
	$_SESSION['fingerprint'] = $fingerprint;

	return true;
}
/**
 * Destroy a specific session on the database 
 * @return True when record is deleted 
 */
function DestroySession( $sessionId ){
	$DB_SECURE = getSecureDB();

	$sessionIds = [$sessionId];
	$queryParamsType = "s";

	$placeholder = rtrim(str_repeat('?,', count($sessionIds)), ',');
	$query = "
		DELETE FROM sessions
		WHERE session_id IN ($placeholder)
	";

	$result = $DB_SECURE->query($query, $sessionIds, $queryParamsType);

	if($result->getAffectedRows() > 0) {
		return true;
	} else {
		return false;
	}
}

/**
 * Destroy all idle sessions 
 * @return True when table is updated 
 */
function PurgeSessionTable(){
	global $inactive;
	$DB_SECURE = getSecureDB();
	
	$idleTime = time() - $inactive;
	
	$sqlDelete = "
		DELETE FROM sessions
		WHERE last_activity_int < ?";

	$sqlParams = [(int)$idleTime];
	$sqlParamsType = "i";

	$DB_SECURE->query($sqlDelete, $sqlParams, $sqlParamsType);		
}
/**
 * Updates a session on the database 
 * @return True when table is updated 
 */
function UpdateSessionTable(){
	$DB_SECURE = getSecureDB();
	
	//destroy idle sessions
	PurgeSessionTable();
			
	$_current_time = time();
	$sqlUpdate = "
		UPDATE sessions
		SET 
			last_activity = ?,
			last_activity_int = ?		
		WHERE session_id = ?";

	$sqlParams = [
		date("Y-m-d h:i:s a", $_current_time),
		(int)$_current_time,
		session_id()
	];
	$sqlParamsType = "sis";

	$DB_SECURE->query($sqlUpdate, $sqlParams, $sqlParamsType);		
}
/**
 * Checks if a session really exists 
 * redirect user to single login if session not active
 */
function CheckSession($_return_boolean = false){
	global $inactive, $single_login_url;
	$DB_SECURE = getSecureDB();
	//if session info exist, then check timeout info
	$session_life = time() - ($_SESSION['timeout']??0);
	//if last action is within timeout limit, then user is still logged in
	
	$_active_session = true;

	if ($session_life < $inactive) {
		$_SESSION['timeout']=time();	//update activity time
		
		//check against session table on db
		$sqlSelect = "
			SELECT 
				session_id
			FROM sessions
			WHERE session_id = ? AND phpsessid = ?";

		$sqlParams = [session_id(),$_COOKIE['PHPSESSID']];
		$sqlParamsType = "ss";

		$result = $DB_SECURE->query($sqlSelect, $sqlParams, $sqlParamsType);
		$row = $result->findOne();

		if( !$row['session_id'] ){
			$_active_session = false;
		}
		else {
			//update db session table
			UpdateSessionTable();		
		}
	}
	else {
		$_active_session = false;
	}
	
	//if no active session, we force logout and redirect back go single login
	if (!$_active_session) {
		//destroy session properly
		// Unset all of the session variables.
		$_SESSION = array();
		
		// If it's desired to kill the session, also delete the session cookie.
		// Note: This will destroy the session, and not just the session data!
		if (ini_get("session.use_cookies")) {
			$params = session_get_cookie_params();
			setcookie(session_name(), '', time() - 42000,
				$params["path"], $params["domain"],
				$params["secure"], $params["httponly"]
			);
		}
		
		//remove session from db
		DestroySession( session_id() );
		
		// Destroy session handler
		session_destroy();
		
		//return boolean?
		if ($_return_boolean) {
			return false;
		}
		else {
			//redirect back to single login page
			header('Location: '.$single_login_url.'index.php?module=index&message_code=key_error');
			//stop loading rest of the page content
			exit();
		}
		
	}
	elseif ($_return_boolean) {
		return true;
	}
}
/**
 * return random generated CSRF token
 * @param int 
 * @return string
 */
function db_fail($context, $error = '') {
	error_log('DB error — ' . $context . ($error !== '' ? ': ' . $error : ''));
	http_response_code(500);
	die('A database error occurred. Please try again.');
}

function create_csrf_token()
{
	#generate new random token
	$token = md5(time());
	
	#store token into session
	$_SESSION['csrf_token'] = $token;

	return $token;
}
/**
 * return validate CSRF token against session
 * @param int 
 * @return mixed info | false
 */
function validate_csrf_token($token){
	return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
/**
* check against single login DB to generate a new username
* @return string
*/
function getUsername($_firstname,$_lastname){
	$DB_SL_SECURE = getSecureDB('sl');
	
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
	$DB_SECURE = getSecureDB();
	$DB_SL_SECURE = getSecureDB('sl');
	
	//Getting the user data (for the id) after inserting a new user
	$query = "
		SELECT *
		FROM users AS u
		WHERE u.email = ?
	";
	
	$params = [$email];
	$paramTypes = "s";
	
	$result = $DB_SECURE->query($query, $params, $paramTypes);
	$user_data = $result->findOne();
	
	$site_user_id = $user_data['user_id'];

	#find SL user_id with matching email address from SL_db
	$rows = findUserByEmail($email,$DB_SL_SECURE);
						
	#did we find a matching user account in single login?
	if ($rows==null) {	#no matching account. we will prompt the admin to contact Single Login Admin to create account there.
		$_result_msg = "Account not found on Single Login.  Please contact Single Login Admin to create the account.";			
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
	$DB_SL_SECURE = getSecureDB('sl');
			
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
			db_fail('DB_SL error', $DB_SL_SECURE->getError());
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
				db_fail('DB_SL error', $DB_SL_SECURE->getError());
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
* Returns real html tag from html entities
* @author Alexander Guevara (Alexander.Guevara@telus.com)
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
 * Sanitize any input string for SQL injection 
 */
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
	
	// Trim spaces
	$input = trim($input);
	
	// Remove <script> tags and their contents
	$input = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $input);
	
	// Convert special HTML characters to prevent XSS
	$input = strip_tags($input);
	
	return $input;
}
/**
 * get user row by user_id
 */
function getUserById($_user_id) {
	$DB_SECURE = getSecureDB();
	
	$sqlSELECT = "
		SELECT *
		FROM users
		WHERE user_id = ?";

	$sqlParams = [(int)$_user_id];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	
	return $row;
}
/**
* Loads configuration data from databased
* @return array Configuration values(s)
* @param string Configuration field to load, if set to 'all' we want all fields 
*/
function config_load($field) {	
	$DB_SECURE = getSecureDB();
	$config = array();
	
	if ($field == 'all') {
		$query = "SELECT configname, configvalue FROM configuration";
		
		$result = $DB_SECURE->query($query);
		$rows = $result->findAll();
		
		foreach ($rows as $r) {
			$config[$r['configname']] = string_unclean_value($r['configvalue']);
		}
		
		return $config;
	} else {
		$query = "SELECT configvalue FROM configuration WHERE configname = ?";
		
		$params = [$field];
		$paramTypes = "s";
		
		$result = $DB_SECURE->query($query, $params, $paramTypes);
		$row = $result->findOne();
		
		return $row ? $row['configvalue'] : false;
	}
}
//provided by Alex.  Used to capture domain of the URL.
include("page_url.php");
/********************functions end*************************/

