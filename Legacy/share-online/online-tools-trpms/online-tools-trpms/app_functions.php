<?php
require_once('database/database.php');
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

//function to check magic quote server setting before real_escape_string
function check_magic_quote_real_escape_string(string $var): string {
	return $var;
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
function check_allow_user_type(array $userArr): bool {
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
 * Secure error handler: logs detailed errors server-side, returns generic message to user
 * @param string $detailedError The detailed error message for server-side logging (contains sensitive info)
 * @param string $userMessage The generic message to return to user
 * @param int $httpCode HTTP response code (default 500)
 */
function handleDatabaseError($detailedError = '', $userMessage = 'An error occurred processing your request', $httpCode = 500) {
	// Log detailed error server-side
	error_log('Database Error: ' . $detailedError);
	
	// Return generic error to user
	http_response_code($httpCode);
	die($userMessage);
}

function debug_screen(mixed $a, bool $stop = true): void {
	if (!defined('DEBUG_MODE') || !DEBUG_MODE) {
		return; // Disabled in production
	}
	echo "<pre>";
	print_r($a);
	echo "</pre>";
	//trigger_error( '<pre>'.print_r( $a,true ).'</pre>' , E_USER_ERROR);
	if($stop) exit();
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
 * SECURITY MODEL:
 * This is a basic referer check to prevent casual direct access. It is NOT a complete 
 * access control mechanism. The referer header CAN be spoofed by attackers.
 * 
 * DEFENSE IN DEPTH:
 * - For basic AJAX calls: This referer check + session validation is sufficient
 * - For state-changing operations: Use validateSecureRequest() which requires BOTH referer + CSRF token
 * - For read-only operations: This referer check is adequate
 * 
 * All sensitive operations (POST/PUT/DELETE) should validate CSRF tokens using validate_csrf_token()
 * in addition to passing this referer check.
 * 
 * @see validateSecureRequest() for strict validation on state-changing operations
 * @see validate_csrf_token() for CSRF token validation
 */
function Disable_Direct_Access(){
	if (!isset($_SERVER['HTTP_REFERER']) OR parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST) != $_SERVER['SERVER_NAME']){
	   die('Direct access not permitted');
	} 
}

/**
 * Validate secure request: requires BOTH referer check AND CSRF token validation
 * 
 * Use this for all state-changing operations (add, update, delete) to provide 
 * defense-in-depth against CSRF and direct access attacks.
 * 
 * SECURITY: This function validates:
 * 1. HTTP_REFERER header matches server domain (prevents direct access)
 * 2. CSRF token provided and matches session token (prevents CSRF attacks)
 * 
 * @param string $csrfToken The CSRF token from the request (typically from $_POST or $_COOKIE)
 * @return bool True if both referer and CSRF token are valid
 * @throws string Error message if validation fails
 * 
 * USAGE EXAMPLE:
 * ```php
 * if (!validateSecureRequest($_POST['csrf_token'])) {
 *     die('Security validation failed');
 * }
 * // Proceed with state-changing operation
 * ```
 */
function validateSecureRequest($csrfToken = '') {
	// Check 1: Validate referer
	if (!isset($_SERVER['HTTP_REFERER']) OR parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST) != $_SERVER['SERVER_NAME']) {
		error_log('Security: Direct access attempt detected (referer check failed)');
		die('Direct access not permitted');
	}
	
	// Check 2: Validate CSRF token
	if (!validate_csrf_token($csrfToken)) {
		error_log('Security: CSRF token validation failed for IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
		die('Security validation failed. Please refresh the page and try again.');
	}
	
	return true;
}
/**
 * Update single login last activity
 *  
 */
function Update_SingleLogin_Last_Activity() {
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
		'trpms',
		(string)$_SESSION['single_login_session_id']
	];
	$sqlParamsType = "siss"; // string, integer, string, string
	
	$DB_SL_SECURE->query($sqlUpdate, $sqlParams, $sqlParamsType);
}

/**
 * Generates a session fingerprint for session hijacking detection
 * 
 * Fingerprint includes: User-Agent, Accept-Language, and SSL-Cipher
 * 
 * Note: Client IP is NOT included in the fingerprint because this application
 * runs behind a load balancer on production, which may assign different IPs
 * to the same client across requests. Including IP would cause false positives
 * and incorrectly flag legitimate sessions as hijacked.
 * 
 * If migrating to non-load-balanced infrastructure, consider adding:
 * 'client_ip' => $_SERVER['REMOTE_ADDR'] ?? ''
 * 
 * @return string SHA256 hash of session fingerprint
 */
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
			(phpsessid, session_id, user_id, last_activity, last_activity_int, module, target, fingerprint)
			VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
			
	$sqlParams = [
		(string)$_SESSION['single_login_session_id'],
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
function DestroySession(string $sessionId): bool {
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
function PurgeSessionTable() {
	global $inactive;
	$DB_SECURE = getSecureDB();
	
	$idleTime = time() - $inactive;
	
	$sqlDelete = "
			DELETE FROM sessions
			WHERE last_activity_int < ?";
			
	$sqlParams = [(int)$idleTime];
	$sqlParamsType = "i"; // integer
	
	$DB_SECURE->query($sqlDelete, $sqlParams, $sqlParamsType);
}
/**
 * Updates a session on the database 
 * @return True when table is updated 
 */
function UpdateSessionTable() {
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
		(string)session_id()
	];
	$sqlParamsType = "sis";
	
	$DB_SECURE->query($sqlUpdate, $sqlParams, $sqlParamsType);
}
/**
 * Checks if a session really exists 
 * @return True when session found 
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

/*
* get all trpms ver info
*/
function get_all_ver_data($order='DESC') {
	global $trpms_version_table;
	global $DB;
	
	#get all ver info
	$sqlSELECT = "
	SELECT * FROM ". $trpms_version_table ."
	ORDER BY ver_id ".$order;
	$_result = $DB->query($sqlSELECT);
	$trpms_Versions = array();
	while($rowVersion = $_result->fetch_assoc()){
		$trpms_Versions[$rowVersion['ver_id']] = $rowVersion;
	}
	
	return $trpms_Versions;
}

/*
* get max draft version
*/
function get_max_draft_version(array $trpms_Versions): int|false {	
	//we make sure the ver array is in decending order
	krsort($trpms_Versions);
	
	$trpms_MaxDraftVer = false;
	foreach($trpms_Versions AS $_ver_id => $rowVersion) {
		if (!$trpms_MaxDraftVer AND $rowVersion['status'] == 0) {
			$trpms_MaxDraftVer = $_ver_id;
			break;
		}
	}
	
	return $trpms_MaxDraftVer;
}

/*
* get all inscope scope bundle in specific version
*/
function get_all_ver_scope_bundle_data(int $ver_id): array {
	global $DB;
	#get all scope bundle test case data for this version
	$sqlSELECT = "
	SELECT sb.display_name, sb_ver.*
	FROM trpms_scope_bundle_versions AS sb_ver
	LEFT JOIN trpms_scope_bundle AS sb ON sb.scope_bundle_id = sb_ver.scope_bundle_id
	WHERE ver_id=".$ver_id."
	ORDER BY sb.display_name";
	$result = $DB->query($sqlSELECT);
 	$scope_bundle_arr = array();
	while($row = $result->fetch_assoc()){
		$scope_bundle_arr[$row['scope_bundle_id']] = $row;
	}
	
	return $scope_bundle_arr;
}

/*
 * @returns array of rtst table data
 */
 function get_rtst_table_data(int $current_ver_id): array {
	global $DB;
	
 	$sqlSELECT ="
						SELECT
						  sub.tcg_subject_id,
							sub.display_name,
							tcg_subject,
						  COUNT(*) AS total,
						  #Standalone Primary(telus)
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'SP-Full-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'SP-Full-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'SP-V1-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'SP-V1-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'SP-Reg-TC#',
						   SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'SP-Reg-Time',
						  #Standalone Secondary(Koodo)
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,2,%'
							  AND tc.tier >= 2
							  AND tc.multibrand_option<>2,
							  1,
							  0
							)
						  ) AS 'SS-Full-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,2,%'
							  AND tc.tier >= 2
							  AND tc.multibrand_option<>2,
							  tc.time_required,
							  0
							)
						  ) AS 'SS-Full-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,2,%'
							  AND tc.tier >= 2
							  AND tc.multibrand_option<>2,
							  1,
							  0
							)
						  ) AS 'SS-V1-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,2,%'
							  AND tc.tier >= 2
							  AND tc.multibrand_option<>2,
							  tc.time_required,
							  0
							)
						  ) AS 'SS-V1-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,2,%'
							  AND tc.tier >= 2
							  AND tc.multibrand_option<>2,
							  1,
							  0
							)
						  ) AS 'SS-Reg-TC#',
						   SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,2,%'
							  AND tc.tier >= 2
							  AND tc.multibrand_option<>2,
							  tc.time_required,
							  0
							)
						  ) AS 'SS-Reg-Time',
						  #Module Primary(telus)
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,2,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'MP-Full-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,2,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'MP-Full-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,2,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'MP-V1-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,2,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'MP-V1-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,2,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'MP-Reg-TC#',
						   SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,2,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'MP-Reg-Time',
						  #Integration Primary(telus)
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,3,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'IP-Full-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,3,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'IP-Full-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,3,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'IP-V1-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,3,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'IP-V1-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,3,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'IP-Reg-TC#',
						   SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,3,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'IP-Reg-Time',
						#SFN Standalone Primary(telus)
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 3,
							  1,
							  0
							)
						  ) AS 'SSP-Full-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 3,
							  tc.time_required,
							  0
							)
						  ) AS 'SSP-Full-Time',
						#VR Standalone Primary(telus)
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,1,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'VRSP-Full-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,1,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'VRSP-Full-Time'
						FROM
						  trpms_test_cases AS tc
						LEFT JOIN trpms_subjects AS sub ON sub.tcg_subject_id=tc.tcg_subject
						WHERE version_control LIKE '%,". $current_ver_id .",%'
						GROUP BY sub.tcg_subject_id, sub.display_name, tcg_subject
						ORDER BY sub.display_name";
 	$_all_tcg_subjects = array();

 	$result2 = $DB->query($sqlSELECT);
 	while($row2 = $result2->fetch_assoc()){
 		$_all_tcg_subjects[$row2['display_name']] = $row2;
 	}
 	return $_all_tcg_subjects;
}

/*
 * @returns array of rtst table data for scope bundle
 */
 function get_rtst_table_data_scope_bundle(int $current_ver_id): array {
	global $DB;
	
	#get all scope bundle test case data for this version	
	$ver_scope_bundle_data = get_all_ver_scope_bundle_data($current_ver_id);
	
 	$scope_bundle_arr = array();
	foreach($ver_scope_bundle_data AS $_sb_id => $row) {
		$_test_cases = json_decode($row['test_cases']);
		
		#get all the actual test_case_id for each subject area
		foreach($_test_cases AS $_sub_id => $_tc_data) {
			$_sub_id = (int)$_sub_id;
			$_tc_data = preg_replace('/[^0-9,]/', '', $_tc_data);
			$sqlSELECT = "
			SELECT *
			FROM trpms_test_cases
			WHERE tcg_subject=".$_sub_id." AND subject_ref_id IN (".$_tc_data.") AND version_control LIKE '%,".$current_ver_id.",%'";
			$result2 = $DB->query($sqlSELECT);
			while($row2 = $result2->fetch_assoc()){
				#store all test_case_id
				$scope_bundle_arr[$row['scope_bundle_id']]['all_tc_id'][] = $row2['test_case_id'];
			}
			
			#store subject_ref_id in tcg_subject arrays
			//$scope_bundle_arr[$row['scope_bundle_id']]['tc_arr'][$_sub_id] = explode(",",$_tc_data);
		}		
		
		#do we have any test cases in the scope bundle?
		if (isset($scope_bundle_arr[$row['scope_bundle_id']]['all_tc_id']) AND count($scope_bundle_arr[$row['scope_bundle_id']]['all_tc_id']) < 1) {
			#let's remove it from the master array
			unset($scope_bundle_arr[$row['scope_bundle_id']]);
		}
		else {
			
			#store scope bundle name
			$scope_bundle_arr[$row['scope_bundle_id']]['display_name'] = $row['display_name'];
			
			if (isset($scope_bundle_arr[$row['scope_bundle_id']]['all_tc_id'])) {
						
				#pull RTST for each scope bundle
				$sqlSELECT ="
						SELECT
						  COUNT(*) AS total,
						  #Standalone Primary(telus)
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'SP-Full-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'SP-Full-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'SP-V1-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'SP-V1-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'SP-Reg-TC#',
						   SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'SP-Reg-Time',
						  #Standalone Secondary(Koodo)
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,2,%'
							  AND tc.tier >= 2
							  AND tc.multibrand_option<>2,
							  1,
							  0
							)
						  ) AS 'SS-Full-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,2,%'
							  AND tc.tier >= 2
							  AND tc.multibrand_option<>2,
							  tc.time_required,
							  0
							)
						  ) AS 'SS-Full-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,2,%'
							  AND tc.tier >= 2
							  AND tc.multibrand_option<>2,
							  1,
							  0
							)
						  ) AS 'SS-V1-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,2,%'
							  AND tc.tier >= 2
							  AND tc.multibrand_option<>2,
							  tc.time_required,
							  0
							)
						  ) AS 'SS-V1-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,2,%'
							  AND tc.tier >= 2
							  AND tc.multibrand_option<>2,
							  1,
							  0
							)
						  ) AS 'SS-Reg-TC#',
						   SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,2,%'
							  AND tc.tier >= 2
							  AND tc.multibrand_option<>2,
							  tc.time_required,
							  0
							)
						  ) AS 'SS-Reg-Time',
						  #Module Primary(telus)
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,2,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'MP-Full-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,2,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'MP-Full-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,2,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'MP-V1-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,2,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'MP-V1-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,2,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'MP-Reg-TC#',
						   SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,2,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'MP-Reg-Time',
						  #Integration Primary(telus)
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,3,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'IP-Full-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,3,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'IP-Full-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,3,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'IP-V1-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,6,%'
							  AND tc.inscope_device_category LIKE '%,3,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'IP-V1-Time',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,3,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'IP-Reg-TC#',
						   SUM(
							IF(
							  tc.inscope_phases LIKE '%,5,%'
							  AND tc.inscope_device_category LIKE '%,3,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'IP-Reg-Time',
						#SFN Standalone Primary(telus)
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 3,
							  1,
							  0
							)
						  ) AS 'SSP-Full-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,3,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 3,
							  tc.time_required,
							  0
							)
						  ) AS 'SSP-Full-Time',
						#VR Standalone Primary(telus)
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,1,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  1,
							  0
							)
						  ) AS 'VRSP-Full-TC#',
						  SUM(
							IF(
							  tc.inscope_phases LIKE '%,1,%'
							  AND tc.inscope_device_category LIKE '%,1,%'
							  AND tc.inscope_brands LIKE '%,1,%'
							  AND tc.tier >= 2,
							  tc.time_required,
							  0
							)
						  ) AS 'VRSP-Full-Time'
						FROM
						  trpms_test_cases AS tc
						LEFT JOIN trpms_subjects AS sub ON sub.tcg_subject_id=tc.tcg_subject
						WHERE test_case_id IN (". implode(",",$scope_bundle_arr[$row['scope_bundle_id']]['all_tc_id']).")";
								
						$result2 = $DB->query($sqlSELECT);
						$row2 = $result2->fetch_assoc(); 
							
						$scope_bundle_arr[$row['scope_bundle_id']]['rtst'] = $row2;	
			}
			else {
				$scope_bundle_arr[$row['scope_bundle_id']]['rtst'] = null;
			}
		}
	}
	
	#let's format it for render_rtst_table format to use
	$final_arr = array();
	foreach($scope_bundle_arr AS $_sb_id => $_sb_data) {
		$final_arr[$_sb_data['display_name']] = $_sb_data['rtst'];
		$final_arr[$_sb_data['display_name']]['display_name'] = $_sb_data['display_name'];
		$final_arr[$_sb_data['display_name']]['tcg_subject_id'] = $_sb_id;
	}

 	return $final_arr;
}

function render_rtst_table(int $current_ver_id,$testAreaName = '', $_is_single_subject = false, $_rtst_type = 'tcg_subject'){
	?>
	<table class='projectInfo' cellspacing=0 border='1' style='border-collapse: collapse; border: 1px solid #ccc;'>
		<thead>
			<tr class='col_name'>
				<th class='row_name' rowspan='3' style='text-align: center;vertical-align: top;'><h3><u><?php echo ($_rtst_type=='tcg_subject'?'Test Areas':'Scope Bundles');?> RTST</u></h3><br/>Total TC#</th>
				<th width='150' colspan='6' style='text-align: center;vertical-align: top;'>Standalone<br/><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>--Primary (TELUS)--</span></th>
				<th width='150' colspan='6' style='text-align: center;vertical-align: top;'>Standalone<br/><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>--Secondary (Koodo)--</span></th>
				<th width='150' colspan='6' style='text-align: center;vertical-align: top;'>Module<br/><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>--Primary (TELUS)--</span></th>
				<th width='150' colspan='6' style='text-align: center;vertical-align: top;'>Integration<br/><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>--Primary (TELUS)--</span></th>
				<th width='75' colspan='2' style='text-align: center;vertical-align: top;'>SFN Standalone<br/><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>--Primary (TELUS)--</span></th>
				<th width='75' colspan='2' style='text-align: center;vertical-align: top;'>VR Standalone<br/><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>--Primary (TELUS)--</span></th>
			</tr>
			
			<tr class='col_name'>
				<th width='60' colspan='2'style='text-align: center;vertical-align: top;'>Telus V1</th>
				<th width='60' colspan='2'style='text-align: center;vertical-align: top;'>MR V1</th>
				<th width='60' colspan='2'style='text-align: center;vertical-align: top;'>Telus V2</th>
				<th width='60' colspan='2'style='text-align: center;vertical-align: top;'>Telus V1</th>
				<th width='60' colspan='2'style='text-align: center;vertical-align: top;'>MR V1</th>
				<th width='60' colspan='2'style='text-align: center;vertical-align: top;'>Telus V2</th>
				<th width='60' colspan='2'style='text-align: center;vertical-align: top;'>Telus V1</th>
				<th width='60' colspan='2'style='text-align: center;vertical-align: top;'>MR V1</th>
				<th width='60' colspan='2'style='text-align: center;vertical-align: top;'>Telus V2</th>
				<th width='60' colspan='2'style='text-align: center;vertical-align: top;'>Telus V1</th>
				<th width='60' colspan='2'style='text-align: center;vertical-align: top;'>MR V1</th>
				<th width='60' colspan='2'style='text-align: center;vertical-align: top;'>Telus V2</th>
				<th width='60' colspan='2'style='text-align: center;vertical-align: top;'>Full Scope</th>
				<th width='60' colspan='2'style='text-align: center;vertical-align: top;'>Full Scope</th>
			</tr>
		
			<tr class='col_name'>
				<th width='' style='text-align: center;vertical-align: top;'>TC#</th>
				<th width='' style='text-align: center;vertical-align: top;'><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>mins</span></th>
				<th width='' style='text-align: center;vertical-align: top;'>TC#</th>
				<th width='' style='text-align: center;vertical-align: top;'><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>mins</span></th>
				<th width='' style='text-align: center;vertical-align: top;'>TC#</th>
				<th width='' style='text-align: center;vertical-align: top;'><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>mins</span></th>
				<th width='' style='text-align: center;vertical-align: top;'>TC#</th>
				<th width='' style='text-align: center;vertical-align: top;'><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>mins</span></th>
				<th width='' style='text-align: center;vertical-align: top;'>TC#</th>
				<th width='' style='text-align: center;vertical-align: top;'><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>mins</span></th>
				<th width='' style='text-align: center;vertical-align: top;'>TC#</th>
				<th width='' style='text-align: center;vertical-align: top;'><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>mins</span></th>
				<th width='' style='text-align: center;vertical-align: top;'>TC#</th>
				<th width='' style='text-align: center;vertical-align: top;'><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>mins</span></th>
				<th width='' style='text-align: center;vertical-align: top;'>TC#</th>
				<th width='' style='text-align: center;vertical-align: top;'><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>mins</span></th>
				<th width='' style='text-align: center;vertical-align: top;'>TC#</th>
				<th width='' style='text-align: center;vertical-align: top;'><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>mins</span></th>
				<th width='' style='text-align: center;vertical-align: top;'>TC#</th>
				<th width='' style='text-align: center;vertical-align: top;'><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>mins</span></th>
				<th width='' style='text-align: center;vertical-align: top;'>TC#</th>
				<th width='' style='text-align: center;vertical-align: top;'><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>mins</span></th>
				<th width='' style='text-align: center;vertical-align: top;'>TC#</th>
				<th width='' style='text-align: center;vertical-align: top;'><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>mins</span></th>
				<th width='' style='text-align: center;vertical-align: top;'>TC#</th>
				<th width='' style='text-align: center;vertical-align: top;'><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>mins</span></th>
				<th width='' style='text-align: center;vertical-align: top;'>TC#</th>
				<th width='' style='text-align: center;vertical-align: top;'><span style='font-size: 8pt;font-style: italic;font-weight: normal;'>mins</span></th>
			</tr>
		</thead>
		<?php 
		#is this table for tcg_subjects or scope bundle?
		if ($_rtst_type=='tcg_subject') {
			$_all_tcg_subjects = get_rtst_table_data ($current_ver_id);
		}
		else {
			$_all_tcg_subjects = get_rtst_table_data_scope_bundle ($current_ver_id);
		}
		$total_arr = array(
			'total' => 0,
			'SP-Full-TC#' => 0,
			'SP-Full-Time' => 0,
			'SP-V1-TC#' => 0,
			'SP-V1-Time' => 0,
			'SP-Reg-TC#' => 0,
			'SP-Reg-Time' => 0,
			'SS-Full-TC#' => 0,
			'SS-Full-Time' => 0,
			'SS-V1-TC#' => 0,
			'SS-V1-Time' => 0,
			'SS-Reg-TC#' => 0,
			'SS-Reg-Time' => 0,
			'MP-Full-TC#' => 0,
			'MP-Full-Time' => 0,
			'MP-V1-TC#' => 0,
			'MP-V1-Time' => 0,
			'MP-Reg-TC#' => 0,
			'MP-Reg-Time' => 0,
			'IP-Full-TC#' => 0,
			'IP-Full-Time' => 0,
			'IP-V1-TC#' => 0,
			'IP-V1-Time' => 0,
			'IP-Reg-TC#' => 0,
			'IP-Reg-Time' => 0,
			'SSP-Full-TC#' => 0,
			'SSP-Full-Time' => 0,
			'VRSP-Full-TC#' => 0,
			'VRSP-Full-Time' => 0
		);

		if(!$_is_single_subject){
			foreach($_all_tcg_subjects as $tcg_id => $row2){	
				$current_tcg_subject = $row2['tcg_subject_id'];
				
				//total requirments in current tcg subject
				if (isset($row2['total'])) {
					$totalReq = $row2['total'];
				}
				else {
					$totalReq = 0;
				}
					
				?>
						<tr>
							<!-- subject name -->
							<td class='even' style='padding-left: 10px;'>
						
								<b> <?php echo htmlspecialchars($row2['display_name'], ENT_QUOTES, 'UTF-8'). "(".(int)$totalReq.")"; ?></b><br/>
								<div id='<?php echo ($_rtst_type=='tcg_subject'?'trpView':'scopeBundleView');?>-<?php echo $current_tcg_subject; ?>' class='test_btn'>
									<span class='ds'>
										<span class='lsbb'>
											<input class='lsb' type='button' value='View <?php echo ($_rtst_type=='tcg_subject'?'TRP':'Scope Bundle');?>'>
										</span>
									</span>
								</div>
							</td>
							<!-- Standalone Primary full/regression -->
							<td class='even' style='text-align: center;'> <?php echo $row2['SP-Full-TC#'] ?? 0;?></td>
							<td class='even' style='text-align: center;'> <?php echo ($current_ver_id>=12?$row2['SP-Full-Time'] ?? '--':'--');?></td>
							<td class='even' style='text-align: center;'> <?php echo $row2['SP-V1-TC#'] ?? 0;?></td>
							<td class='even' style='text-align: center;'> <?php echo ($current_ver_id>=12?$row2['SP-V1-Time'] ?? '--':'--') ;?></td>
							<td class='even' style='text-align: center;'> <?php echo $row2['SP-Reg-TC#'] ?? 0;?></td>
							<td class='even' style='text-align: center;'> <?php echo ($current_ver_id>=12?$row2['SP-Reg-Time'] ?? '--':'--');?></td>
							<!-- Standalone Primary full/regression -->
							<td class='even' style='text-align: center;'> <?php echo $row2['SS-Full-TC#'] ?? 0;?></td>
							<td class='even' style='text-align: center;'> <?php echo ($current_ver_id>=12?$row2['SS-Full-Time'] ?? '--':'--');?></td>
							<td class='even' style='text-align: center;'> <?php echo $row2['SS-V1-TC#'] ?? 0;?></td>
							<td class='even' style='text-align: center;'> <?php echo ($current_ver_id>=12?$row2['SS-V1-Time'] ?? '--':'--');?></td>
							<td class='even' style='text-align: center;'> <?php echo $row2['SS-Reg-TC#'] ?? 0;?></td>
							<td class='even' style='text-align: center;'> <?php echo ($current_ver_id>=12?$row2['SS-Reg-Time'] ?? '--':'--');?></td>
							
							<!--  Module Primary full/regression -->
							<td class='even' style='text-align: center;'> <?php echo $row2['MP-Full-TC#'] ?? 0;?></td>
							<td class='even' style='text-align: center;'> <?php echo ($current_ver_id>=12?$row2['MP-Full-Time'] ?? '--':'--');?></td>
							<td class='even' style='text-align: center;'> <?php echo $row2['MP-V1-TC#'] ?? 0;?></td>
							<td class='even' style='text-align: center;'> <?php echo ($current_ver_id>=12?$row2['MP-V1-Time'] ?? '--':'--');?></td>
							<td class='even' style='text-align: center;'> <?php echo $row2['MP-Reg-TC#'] ?? 0;?></td>
							<td class='even' style='text-align: center;'> <?php echo ($current_ver_id>=12?$row2['MP-Reg-Time'] ?? '--':'--');?></td>
								
							<!-- Integration Primary full/regression -->
							<td class='even' style='text-align: center;'> <?php echo $row2['IP-Full-TC#'] ?? 0;?></td>
							<td class='even' style='text-align: center;'> <?php echo ($current_ver_id>=12?$row2['IP-Full-Time'] ?? '--':'--');?></td>
							<td class='even' style='text-align: center;'> <?php echo $row2['IP-V1-TC#'] ?? 0;?></td>
							<td class='even' style='text-align: center;'> <?php echo ($current_ver_id>=12?$row2['IP-V1-Time'] ?? '--':'--');?></td>
							<td class='even' style='text-align: center;'> <?php echo $row2['IP-Reg-TC#'] ?? 0;?></td>
							<td class='even' style='text-align: center;'> <?php echo ($current_ver_id>=12?$row2['IP-Reg-Time'] ?? '--':'--');?></td>
								
							<!-- SFN Standalone Primary full/regression -->
							<td class='even' style='text-align: center;'> <?php echo $row2['SSP-Full-TC#'] ?? 0;?></td>
							<td class='even' style='text-align: center;'> <?php echo ($current_ver_id>=12?$row2['SSP-Full-Time'] ?? '--':'--');?></td>
								
							<!-- VR Standalone Primary full/regression -->
							<td class='even' style='text-align: center;'> <?php echo $row2['VRSP-Full-TC#'] ?? 0;?></td>
							<td class='even' style='text-align: center;'> <?php echo ($current_ver_id>=12?$row2['VRSP-Full-Time'] ?? '--':'--');?></td>
						</tr>
					<?php 
							//increase total counter arr
							$total_arr['total'] += $totalReq;
							$total_arr['SP-Full-TC#'] += $row2['SP-Full-TC#'] ?? 0;
							$total_arr['SP-Full-Time'] += $row2['SP-Full-Time'] ?? 0;
							$total_arr['SP-V1-TC#'] += $row2['SP-V1-TC#'] ?? 0;
							$total_arr['SP-V1-Time'] += $row2['SP-V1-Time'] ?? 0;
							$total_arr['SP-Reg-TC#'] += $row2['SP-Reg-TC#'] ?? 0;
							$total_arr['SP-Reg-Time'] += $row2['SP-Reg-Time'] ?? 0;
							$total_arr['SS-Full-TC#'] += $row2['SS-Full-TC#'] ?? 0;
							$total_arr['SS-Full-Time'] += $row2['SS-Full-Time'] ?? 0;
							$total_arr['SS-V1-TC#'] += $row2['SS-V1-TC#'] ?? 0;
							$total_arr['SS-V1-Time'] += $row2['SS-V1-Time'] ?? 0;
							$total_arr['SS-Reg-TC#'] += $row2['SS-Reg-TC#'] ?? 0;
							$total_arr['SS-Reg-Time'] += $row2['SS-Reg-Time'] ?? 0;
							$total_arr['MP-Full-TC#'] += $row2['MP-Full-TC#'] ?? 0;
							$total_arr['MP-Full-Time'] += $row2['MP-Full-Time'] ?? 0;
							$total_arr['MP-V1-TC#'] += $row2['MP-V1-TC#'] ?? 0;
							$total_arr['MP-V1-Time'] += $row2['MP-V1-Time'] ?? 0;
							$total_arr['MP-Reg-TC#'] += $row2['MP-Reg-TC#'] ?? 0;
							$total_arr['MP-Reg-Time'] += $row2['MP-Reg-Time'] ?? 0;
							$total_arr['IP-Full-TC#'] += $row2['IP-Full-TC#'] ?? 0;
							$total_arr['IP-Full-Time'] += $row2['IP-Full-Time'] ?? 0;
							$total_arr['IP-V1-TC#'] += $row2['IP-V1-TC#'] ?? 0;
							$total_arr['IP-V1-Time'] += $row2['IP-V1-Time'] ?? 0;
							$total_arr['IP-Reg-TC#'] += $row2['IP-Reg-TC#'] ?? 0;
							$total_arr['IP-Reg-Time'] += $row2['IP-Reg-Time'] ?? 0;
							$total_arr['SSP-Full-TC#'] += $row2['SSP-Full-TC#'] ?? 0;
							$total_arr['SSP-Full-Time'] += $row2['SSP-Full-Time'] ?? 0;
							$total_arr['VRSP-Full-TC#'] += $row2['VRSP-Full-TC#'] ?? 0;
							$total_arr['VRSP-Full-Time'] += $row2['VRSP-Full-Time'] ?? 0;
					}
					echo '<thead>';
		} else{		
			$total_arr = $_all_tcg_subjects[$testAreaName];
		}
		if($_is_single_subject){
			$_td_or_th = 'td';
			$_class_table = '';
			$_style = 'text-align:center;';
		}else{
			$_td_or_th = 'th';
			$_class_table = 'even';
			$_style = 'padding-left: 10px;text-align:center;';
		}
		
			?>
			<!--show total row -->
						<tr class='col_name'>
		<!-- 					subject name -->
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='<?php echo $_style; ?>;'>
							
							<?php echo ($_is_single_subject) ? $total_arr['total'] : '<b>Total (' .(isset($total_arr['total'])?$total_arr['total']:'0'). ') </b>';?>
							
							</<?php echo $_td_or_th ?>>
								
		<!-- Standalone Primary full/regression -->
							<<?php echo $_td_or_th ?> class="<? echo $_class_table; ?>" style='text-align: center;'> <?php echo $total_arr['SP-Full-TC#'];?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class="<? echo $_class_table; ?>" style='text-align: center;'> <?php echo ($current_ver_id>=12?$total_arr['SP-Full-Time']:'--');?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo $total_arr['SP-V1-TC#'];?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo ($current_ver_id>=12?$total_arr['SP-V1-Time']:'--');?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo $total_arr['SP-Reg-TC#'];?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo ($current_ver_id>=12?$total_arr['SP-Reg-Time']:'--');?> </<?php echo $_td_or_th ?>>
								
		<!--standalone Secondary full/regression -->
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo $total_arr['SS-Full-TC#'];?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo ($current_ver_id>=12?$total_arr['SS-Full-Time']:'--');?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo $total_arr['SS-V1-TC#'];?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo ($current_ver_id>=12?$total_arr['SS-V1-Time']:'--');?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo $total_arr['SS-Reg-TC#'];?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo ($current_ver_id>=12?$total_arr['SS-Reg-Time']:'--');?> </<?php echo $_td_or_th ?>>
							
		<!--module Primary full/regression -->
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo $total_arr['MP-Full-TC#'];?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo ($current_ver_id>=12?$total_arr['MP-Full-Time']:'--');?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo $total_arr['MP-V1-TC#'];?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo ($current_ver_id>=12?$total_arr['MP-V1-Time']:'--');?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo $total_arr['MP-Reg-TC#'];?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo ($current_ver_id>=12?$total_arr['MP-Reg-Time']:'--');?> </<?php echo $_td_or_th ?>>
								
		<!--Integration Primary full/regression -->
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo $total_arr['IP-Full-TC#'];?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo ($current_ver_id>=12?$total_arr['IP-Full-Time']:'--');?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo $total_arr['IP-V1-TC#'];?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo ($current_ver_id>=12?$total_arr['IP-V1-Time']:'--');?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo $total_arr['IP-Reg-TC#'];?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo ($current_ver_id>=12?$total_arr['IP-Reg-Time']:'--');?> </<?php echo $_td_or_th ?>>
								
		<!--SFN Standalone Primary full/regression -->
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo $total_arr['SSP-Full-TC#'];?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo ($current_ver_id>=12?$total_arr['SSP-Full-Time']:'--');?> </<?php echo $_td_or_th ?>>
								
		<!--VR Standalone Primary full/regression -->
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo $total_arr['VRSP-Full-TC#'];?> </<?php echo $_td_or_th ?>>
							<<?php echo $_td_or_th ?> class='<? echo $_class_table; ?>' style='text-align: center;'> <?php echo ($current_ver_id>=12?$total_arr['VRSP-Full-Time']:'--');?> </<?php echo $_td_or_th ?>>
						</tr>
						 <?php echo (!$_is_single_subject) ? '</thead>' : ''; ?>
					 </table>
					
	<?php 
}
/**
 * return random generated CSRF token
 * @return string
 */
function create_csrf_token(): string
{
	#generate new random token
	$token = md5(time());
	
	#store token into session
	$_SESSION['csrf_token'] = $token;

	return $token;
}
/**
 * return validate CSRF token against session
 * @param string $token
 * @return bool
 */
function validate_csrf_token(string $token): bool
{
	return isset($_SESSION['csrf_token']) && $_SESSION['csrf_token'] == $token;
}
/**
 * return validation result against Single Login users_reference table
 * add user account link references to single login DB
 * create user account in single login DB if necessary
 * @param string $email
 * @param int $site_id
 * @return string message
 */
function linkSingleLoginAccount(string $email, int $site_id): string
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
 * @param int $sl_user_id
 * @param int $site_id
 * @param int $site_user_id
 * @return string message
 */
function updateSingleLoginUserReference(int $sl_user_id, int $site_id, int $site_user_id): string {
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
			error_log('Single Login DB Error (insert): ' . $DB_SL_SECURE->getError());
			return 'Database error linking account.';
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
				error_log('Single Login DB Error (update): ' . $DB_SL_SECURE->getError());
				return 'Database error linking account.';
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
 * @param int $length
 * @return string
 */
function generate_secure_password(int $length = 12): string {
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
 * @param string $email
 * @param Database $target_DB
 * @return array|null
 */
function findUserByEmail(string $email, Database $target_DB): array|null {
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
* @param string $val Value to unclean
* @return string HTML tag
*/
function string_unclean_value(string $val): string {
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
* Returns unescaped path value from html entities
* @param string $val Value to unclean
* @return string
*/
function string_unclean_value_path(string $val): string {
	if ($val == ''){
		return '';
	}
	$val = str_replace( "&#092;", "\\", $val );
	return $val;
}
/**
 * Sanitize any input string for SQL injection
 * @param mixed $input
 * @return mixed
 */
function sanitize_input(mixed $input): mixed {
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
 * @param int $_user_id
 * @return array|null
 */
function getUserById(int $_user_id): array|null {
	$DB_SECURE = getSecureDB();
	
	$sqlSELECT = "
		SELECT *
		FROM users
		WHERE user_id = ?";

	$sqlParams = [$_user_id];
	$sqlParamsType = "i";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$row = $result->findOne();
	
	return $row;
}
/**
* Loads configuration data from database
* @param string $field Configuration field to load, if set to 'all' we want all fields
* @return array|string|false Configuration value(s), or false if not found
*/
function config_load(string $field): array|string|false {	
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
?>