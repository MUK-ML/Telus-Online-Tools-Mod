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
function check_magic_quote_real_escape_string($var) {
	global $DB;
	global $DB_SECURE;

	if (isset($DB_SECURE)) {
		return $DB_SECURE->realEscapeString($var);
	}

	return $DB->real_escape_string($var);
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

function debug_screen( $a,$stop=true ){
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
		$sessionTable  = (string)(defined('SESSION_STORAGE_TABLE')  ? SESSION_STORAGE_TABLE  : 'php_session_store');
		$sessionTtl    = (int)(defined('SESSION_STORAGE_TTL')    ? SESSION_STORAGE_TTL    : 7200);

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
	session_write_close();
	if(isset($_SESSION['trp_user_id'])) {
		$current_user_id = $_SESSION['trp_user_id']; 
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
function Update_SingleLogin_Last_Activity() {
	global $server, $DBusername, $DBpassword, $DBname_SL, $DBPort;
	
	$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname_SL, $DBPort);
	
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
		'trp',
		$_SESSION['single_login_session_id']
	];
	$sqlParamsType = "siss"; // string, integer, string, string
	
	$DB_SECURE->query($sqlUpdate, $sqlParams, $sqlParamsType);
}
/**
* Calculates the difference between two timestamps
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return int Difference between two dates
* @param int Timestamp Date From
* @param int Timestamp Date To
* @param string Type [minutes|hours|days|weeks|months|years]
*/
function date_time_diff( $from,$to,$type='days' ){
	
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
function generateFingerprint() {
	return hash('sha256', json_encode([
		'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
	]));
}

/**
 * Creates a session on the database
 * @return `true` when table is created 
 */
function CreateSessionTable() {
	global $server, $DBusername, $DBpassword, $DBname, $DBPort;
	
	$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

	// Delete form table just in case is duplicated
	DestroySession(session_id());    
	
	if (session_status() === PHP_SESSION_NONE) {
		session_start();
	}
	//regenerate new session id on every login
	session_regenerate_id(true);
	session_write_close();
	
	//destroy idle sessions
	PurgeSessionTable();

	$fingerprint = generateFingerprint();
	
	$sqlInsert = "
			INSERT INTO sessions 
			(phpsessid, session_id, user_id, last_activity, last_activity_int, module, ip_address, target, fingerprint)
			VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
			
	$sqlParams = [
		$_SESSION['single_login_session_id'],
		(string)session_id(),
		(string)$_SESSION['trp_user_id'],
		date("Y-m-d h:i:s a", $_SESSION['timeout']),
		(int)$_SESSION['timeout'],
		'login',
		$_SESSION['ip_address'],
		'F',
		$fingerprint
	];
	$sqlParamsType = "ssisissss";
	
	$DB_SECURE->query($sqlInsert, $sqlParams, $sqlParamsType);

	if (session_status() === PHP_SESSION_NONE) {
		session_start();
	}
	$_SESSION['fingerprint'] = $fingerprint;
	session_write_close();
	
	return true;
}
/**
 * Destroy a specific session on the database 
 * @return True when record is deleted 
 */
function DestroySession($sessionId) {
	global $server, $DBusername, $DBpassword, $DBname, $DBPort;
	
	$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
	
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
	global $server, $DBusername, $DBpassword, $DBname, $DBPort, $inactive;
	
	$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
	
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
	global $server, $DBusername, $DBpassword, $DBname, $DBPort, $inactive;
	
	$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
	
	// Destroy idle sessions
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
	$sqlParamsType = "sis"; // string, integer, string
	
	$DB_SECURE->query($sqlUpdate, $sqlParams, $sqlParamsType);
}
/**
 * Checks if a session really exists 
 * @return True when session found 
 */
function CheckSession(){
	global $server,$DBusername, $DBpassword,$DBname, $DBPort,$inactive,$single_login_url;
	//connect to DB
	$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
	
	//if session info exist, then check timeout info
	$session_life = time() - $_SESSION['timeout'];
	//if last action is within timeout limit, then user is still logged in
	
	$_active_session = true;
	
	if(!isset($_SESSION['trp_user_id'])) {
		//if we lost the $_SESSION from the server.  Let's try to verify client side session id, ip address, and fingerprint
		$_client_ip = $_SERVER['REMOTE_ADDR'];
		$_client_session_id = session_id();
		$fingerprint = generateFingerprint();
		
		$query = "
			SELECT * FROM sessions
			WHERE session_id = ? AND ip_address = ? AND fingerprint = ?
		";
		$queryParams = array(
			$_client_session_id,
			$_client_ip,
			$fingerprint
		);
		$queryParamsType = 'sss';

		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$_session_data = $_result->findOne();

		//if session found, we check the last_activity_int and see if the session expired
		if (isset($_session_data['last_activity_int'])) {				
			// Does the idle time greater than set up? go out!
			
			if ( date_time_diff( $_session_data['last_activity_int'],time(),'minutes' ) > config_load('session_timeout') ){
				$_active_session = false;
				error_log('[SESSION_LOGOUT] reason=timeout user=' . ($_SESSION['trp_user_id'] ?? 'unknown') . ' session=' . session_id() . ' last_activity=' . $_SESSION['timeout']);
			}
			else {				
				//recreate the session with new PHPsession
				$_user_id = $_session_data['user_id'];
				#find user account by user_id
				$sqlSELECT = "
					SELECT u.*,ut.display_name AS accountType,ut.tester_type
					FROM users AS u
					LEFT JOIN user_type AS ut ON ut.user_type_id=u.user_type
					WHERE user_id = ?
				";
				
				$result = $DB_SECURE->query($sqlSELECT, [$_user_id], "i");
				$row = $result->findOne();
				
				
				//if we found a valid user account, we continue creating new PHP session
				if (isset($row['user_id']) AND $row['user_id'] > 0) {	
					if (session_status() === PHP_SESSION_NONE) {
						session_start();
					}
					$_SESSION['display_name'] = $row['display_name'];
					$_SESSION['trp_user_id'] = $row['user_id'];
					$_SESSION['email'] = $row['email'];
					$_SESSION['user_type'] = $row['user_type'];
					$_SESSION['accountType'] = $row['accountType'];
					$_SESSION['ext_lab'] = $row['external_lab'];
					$_SESSION['tester_type'] = $row['tester_type'];
					$_SESSION['page_trans'] = $row['page_transition'];
					$_SESSION['timeout'] = time();
					$_SESSION['log'] = 1;
					$_SESSION['login_method'] = 'single_login';
					$_SESSION['single_login_session_id'] = $_session_data['phpsessid'] ?: ($_COOKIE['PHPSESSID'] ?? ($_GET['phpsessid'] ?? ($_GET['session_id'] ?? '')));
					$_SESSION['single_login_site_id'] = config_load('single_login_site_id');
					$_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
					$_SESSION['fingerprint'] = $fingerprint;
					session_write_close();
					// #Create session on database
					CreateSessionTable();
					
				}
				else {
					//no user found from sessions user_id
					error_log('[SESSION_LOGOUT] reason=session_not_in_db user=' . ($_SESSION['trp_user_id'] ?? 'unknown') . ' session=' . session_id() . ' last_activity=' . $_SESSION['timeout']);
					$_active_session = false;
				}
			}
		}else {		
			//no session found
			error_log('[SESSION_LOGOUT] reason=session_not_in_db user=' . ($_SESSION['trp_user_id'] ?? 'unknown') . ' session=' . session_id() . ' last_activity=' . $_SESSION['timeout']);
			$_active_session = false;
		}
	}
	elseif ($session_life < $inactive) {
		if (session_status() === PHP_SESSION_NONE) {
			session_start();
		}
		$_SESSION['timeout']=time();	//update activity time
		session_write_close();
		//check against session table on db
		$sql = "
			SELECT session_id
			FROM sessions
			WHERE session_id = ?
		";
		$sessionResult = $DB_SECURE->query($sql, [session_id()], "s");
		$row = $sessionResult->findOne();

		if( !$row['session_id'] ){
			error_log('[SESSION_LOGOUT] reason=session_not_in_db user=' . ($_SESSION['trp_user_id'] ?? 'unknown') . ' session=' . session_id() . ' last_activity=' . $_SESSION['timeout']);
			$_active_session = false;
		}
		else {
			//update db session table
			UpdateSessionTable();		
		}
	}
	else {
		error_log('[SESSION_LOGOUT] reason=timeout user=' . ($_SESSION['trp_user_id'] ?? 'unknown') . ' session=' . session_id() . ' last_activity=' . $_SESSION['timeout']);
		$_active_session = false;
	}
	
	//if no active session, we force logout and redirect back go single login
	if (!$_active_session) {
		//store necessary single login session information
		$site_id=$_SESSION['single_login_site_id'];
		$last_activity=$_SESSION['timeout'];
		$session_id=$_SESSION['single_login_session_id'];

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

		// Remove from single login sessions table
		DestroySession(session_id());

		// Destroy session handler — triggers DB handler destroy() to remove row from php_session_store_trp
		session_destroy();

		//redirect back to single login page
		header('Location: '.$single_login_url.'/index.php?module=index&message_code=key_error');
		exit;
	}
}
function get_project_multibrand_scope($project_id) {
	global $mb_relation_table;
	global $DB_SECURE;
	
	// Get multi-brand project type
	$sqlSELECT = "
			SELECT *
			FROM {$mb_relation_table}
			WHERE project_id = ?
			AND mb_active = 1";
			
	$sqlParams = [(int)$project_id];
	$sqlParamsType = "i"; // integer
	
	$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	
	if ($DB_SECURE->getAffectedRows() > 0) {
			$multibrand_scope = 'secondary';
	} else {
			$multibrand_scope = 'primary';
	}
	
	return $multibrand_scope;
}

function get_test_cases_in_scope_bundle($scope_bundle_id, $current_category, $current_brand, $current_tier, $trp_ver, $current_phase, $multibrand_scope) {
	global $DB_SECURE;
	
	// Get all test cases from the scope bundle first
	$sqlSELECT = "
	SELECT sbv.test_cases
	FROM trpms_scope_bundle_versions AS sbv 
	WHERE sbv.ver_id = ? AND sbv.scope_bundle_id = ?";

	$sqlParams = [(int)$trp_ver, (int)$scope_bundle_id];
	$sqlParamsType = "ii"; // integer, integer

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);

	$_all_tc_ids_arr = array();

	if ($DB_SECURE->getAffectedRows() > 0) {
			$row = $result->findOne();
			$test_cases = json_decode($row['test_cases'], true);

			// We pull all test case ids
			foreach($test_cases AS $_sub_id => $_sub_ref_ids) {
					$sqlSELECT2 = "
							SELECT *
							FROM test_cases
							WHERE tcg_subject = ?
							AND subject_ref_id IN (" . implode(',', array_fill(0, count(explode(',', $_sub_ref_ids)), '?')) . ")
							AND version_control LIKE ?
							AND inscope_phases LIKE ?
							AND inscope_device_category LIKE ?
							AND inscope_brands LIKE ?
							AND tier >= ?";
					
					// Multibrand scope?
					if ($multibrand_scope == 'secondary') {
							$sqlSELECT2 .= " AND (multibrand_option = 1 OR multibrand_option = 3)";
					}

					$sqlParams2 = array_merge(
							[(int)$_sub_id],
							explode(',', $_sub_ref_ids),
							["%,{$trp_ver},%", "%,{$current_phase},%", "%,{$current_category},%", "%,{$current_brand},%", (int)$current_tier]
					);
					$sqlParamsType2 = "i" . str_repeat("i", count(explode(',', $_sub_ref_ids))) . "ssssi";

					$result2 = $DB_SECURE->query($sqlSELECT2, $sqlParams2, $sqlParamsType2);
					$rows2 = $result2->findAll();
					foreach ($rows2 as $row) {
							$_all_tc_ids_arr[$_sub_id][$row['test_case_id']] = $row;
					}
			}        
	}
	return $_all_tc_ids_arr;
}

function get_scope_bundle_test_result_counts($testcase_arr, $current_project_id, $current_phase) {
	global $test_result_table, $test_case_table;
	global $DB_SECURE;
	
	// Get test results count for each subject area
	$_counter_arr = array(
			'totalNotDone'  => 0,
			'totalTC'       => 0,
			'sub_breakdown' => array(),
	);
	
	foreach($testcase_arr AS $_sub_id => $_tc_data) {
			// Check if test result exists on test_result table
			$sqlSELECT = "
					SELECT tr.result_type_id, COUNT(tr.result_id) AS totalTC
					FROM {$test_result_table} AS tr
					LEFT JOIN {$test_case_table} AS tc ON tc.test_case_id = tr.test_case_id
					WHERE tr.project_id = ?
					AND tr.test_case_id IN (" . implode(',', array_fill(0, count(array_keys($_tc_data)), '?')) . ")
					AND tr.phase_id = ?
					GROUP BY tr.result_type_id";

			$sqlParams = array_merge(
					[(int)$current_project_id],
					array_keys($_tc_data),
					[(int)$current_phase]
			);
			$sqlParamsType = "i" . str_repeat("i", count(array_keys($_tc_data))) . "i";

			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$rows = $result->findAll();

			foreach ($rows as $row) {
					if ($row['result_type_id'] === NULL) {
							$_counter_arr['totalNotDone'] += $row['totalTC'];
							
							if (!isset($_counter_arr['sub_breakdown'][$_sub_id]['totalNotDone'])) {
									$_counter_arr['sub_breakdown'][$_sub_id]['totalNotDone'] = 0;
							}
							$_counter_arr['sub_breakdown'][$_sub_id]['totalNotDone'] += $row['totalTC'];
					}
											
					$_counter_arr['totalTC'] += $row['totalTC'];
					if (!isset($_counter_arr['sub_breakdown'][$_sub_id]['totalTC'])) {
							$_counter_arr['sub_breakdown'][$_sub_id]['totalTC'] = 0;
					}
					$_counter_arr['sub_breakdown'][$_sub_id]['totalTC'] += $row['totalTC'];
			}
	}
	return $_counter_arr;
}

function get_scope_bundle_test_results_in_phase($testcase_arr, $project_id, $phase_id) {
	global $test_result_table, $test_case_table, $phase_table;
	global $DB_SECURE;
	
	// Get all test results from specific project/phase
	$_test_results_arr = array();
	
	foreach($testcase_arr AS $_sub_id => $_tc_data) {
			$sqlSELECT = "
					SELECT tc.subject_ref_id, tr.phase_id, tr.*
					FROM {$test_result_table} AS tr
					LEFT JOIN {$phase_table} AS ph ON ph.phase_id = tr.phase_id
					LEFT JOIN {$test_case_table} AS tc ON tc.test_case_id = tr.test_case_id
					WHERE tr.project_id = ?
					AND tr.phase_id = ?
					AND tr.tcg_subject = ?
					AND tr.phase_id <> 1
					ORDER BY tc.tcg_subject, tc.header_id, tc.order_index";

			$sqlParams = [
					(int)$project_id,
					(int)$phase_id,
					(int)$_sub_id
			];
			$sqlParamsType = "iii"; // integer, integer, integer

			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$rows = $result->findAll();
			
			foreach ($rows as $row) {
					$_test_results_arr[$_sub_id][$row['subject_ref_id']] = $row;
			}
	}
	
	return $_test_results_arr;
}

function get_tcg_subject_test_results_in_phase($_sub_id, $project_id, $phase_id) {
	global $test_result_table, $test_case_table, $phase_table;
	global $DB_SECURE;
	
	//get all test results from specific project/phase/tcg_subject
	$_test_results_arr = array();
	
	$sqlSELECT = "
			SELECT tc.subject_ref_id, tr.phase_id, tr.*
			FROM {$test_result_table} AS tr
			LEFT JOIN {$phase_table} AS ph ON ph.phase_id = tr.phase_id
			LEFT JOIN {$test_case_table} AS tc ON tc.test_case_id = tr.test_case_id
			WHERE tr.project_id = ?
			AND tr.phase_id = ?
			AND tr.tcg_subject = ?
			AND tr.phase_id <> 1
			ORDER BY tc.header_id, tc.order_index";
	
	$sqlParams = [
			(int)$project_id,
			(int)$phase_id,
			(int)$_sub_id
	];
	$sqlParamsType = "iii";
	
	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	
	$rows = $result->findAll();
	foreach ($rows as $row) {
			$_test_results_arr[$row['subject_ref_id']] = $row;
	}
	
	return $_test_results_arr;
}

//get all listed test cases by subject id and subject ref id array
function get_tc_by_subject_ref_id($sub_id, $subject_ref_id_arr) {
	global $test_case_table;
	global $versionList;
	global $DB_SECURE;
	
	// Create placeholders for the IN clause
	$placeholders = implode(',', array_fill(0, count($subject_ref_id_arr), '?'));
	
	// Create placeholders for version control LIKE conditions
	$versionPlaceholders = array_fill(0, count($versionList), ' version_control LIKE ?');
	
	
	$sqlSELECT = "
			SELECT *
			FROM {$test_case_table}
			WHERE tcg_subject = ?
			AND subject_ref_id IN ({$placeholders})
			AND (" . implode(' OR', $versionPlaceholders) . ")
			ORDER BY header_id, order_index";

	// Build params array starting with sub_id
	$sqlParams = [(int)$sub_id];
	
	// Add subject_ref_id parameters
	foreach ($subject_ref_id_arr as $ref_id) {
			$sqlParams[] = (int)$ref_id;
	}
	
	// Add version control parameters
	foreach ($versionList as $ver_id) {
			$sqlParams[] = "{$ver_id}";
	}
	
	// Build params type string
	$sqlParamsType = "i" . // for sub_id
									 str_repeat("i", count($subject_ref_id_arr)) . // for subject_ref_ids
									 str_repeat("s", count($versionList)); // for version controls
	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$rows = $result->findAll();
	
	$tc_arr = array();
	foreach ($rows as $row) {
			$tc_arr[$row['test_case_id']] = $row;
	}
	
	return $tc_arr;    
}
/**
 * return random generated CSRF token
 * @param int 
 * @return string
 */
function create_csrf_token()
{
	if (session_status() === PHP_SESSION_NONE) {
		session_start();
	}
	#generate a cryptographically secure token
	$token = bin2hex(random_bytes(32));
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
	return is_string($token)
		&& isset($_SESSION['csrf_token'])
		&& is_string($_SESSION['csrf_token'])
		&& hash_equals($_SESSION['csrf_token'], $token);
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
	if ($rows == null) {
		$isTelusUser = strtolower(substr($email, strpos($email, "@") + 1)) === 'telus.com';
		if (!$isTelusUser) {
			return "No matching Single Login account exists for this user. Please contact the Single Login administrator to create the account.";
		}

		#No matching TELUS account: retain SSO account provisioning without a local password.
		#generate a username
		$_username = getUsername($user_data['fname'],$user_data['lname']);
		
		$_secretword = null;
		
		//-------------------------------
		//  Prepare database array
		//-------------------------------
		$_sql_ary = array(
			'username'					=> $_username,
			'group_id'					=> 2,	#default to General Users
			'secretword'				=> $_secretword,
			'firstname'					=> (string)$user_data['fname'],
			'lastname'					=> (string)$user_data['lname'],
			'enabled'					=> 1,
			'attempts'					=> 0,
			'email'						=> (String)$email,
			'change_password'			=> ($_secretword==null)?0:1,
			'last_activity'				=> 0,
			'last_real_activity'		=> 0,
			'last_password_change'		=> 0,
			'preferences'				=> '{"system_picture":"","results_per_page":20,"language":"en"}',	
			'phone'						=> '',
			'admin_access'				=> 0,
			'role'						=> ''
		);			

		//-------------------------------
		//  Adding new user to database
		//-------------------------------			
		$build_insert_result['query'] = "
		INSERT INTO users 
		(". implode(",",array_keys($_sql_ary)).") 
		VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
		
		$build_insert_result['queryParams'] = array_values($_sql_ary);
		$build_insert_result['queryParamsType'] = "sisssiissiiissis";

		$DB_SL_SECURE->query(
			$build_insert_result['query'],
			$build_insert_result['queryParams'],
			$build_insert_result['queryParamsType']
		);
		
		//get single login account id
		#find SL user_id with matching email address from SL_db
		$newRow = findUserByEmail($email,$DB_SL_SECURE);

		if (!$newRow) {
			$_result_msg = "Something went wrong.  Please contact Single Login Administrator";
		}
		else {
			//link account between single login and testline
			$_result_msg = updateSingleLoginUserReference($newRow['user_id'], $site_id, $site_user_id);
			
		}			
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