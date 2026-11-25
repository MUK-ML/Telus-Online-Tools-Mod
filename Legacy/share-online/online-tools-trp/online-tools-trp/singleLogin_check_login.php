<?php
ob_start();
include("configuration.php");
//start session
Start_Session();

require_once('database/database.php');

#check if we have phpsessid and access_token, if not, then redirect user back to single login
$_phpsessionid = '';
if (!empty($_COOKIE['PHPSESSID'])) {
	$_phpsessionid = $_COOKIE['PHPSESSID'];
} elseif (!empty($_GET['phpsessid'])) {
	$_phpsessionid = $_GET['phpsessid'];
} elseif (!empty($_GET['session_id'])) {
	$_phpsessionid = $_GET['session_id'];
}
$_access_token = $_GET['access_token'] ?? '';
$single_login_index_url = rtrim($single_login_url, '/') . '/index.php';

$sl_log = function($event, $context = []) {
	$parts = [];
	foreach ($context as $key => $value) {
		$parts[] = $key . '=' . (is_scalar($value) ? (string)$value : json_encode($value));
	}
	error_log('[SL_LOGIN] event=' . $event . (count($parts) ? ' ' . implode(' ', $parts) : ''));
};

$sl_redirect = function($message_code, $site_id = null, $context = []) use ($single_login_index_url, $sl_log) {
	$location = $single_login_index_url . '?module=index&message_code=' . $message_code;
	if ($site_id !== null && $site_id !== '') {
		$location .= '&site_id=' . $site_id;
	}
	$context['message_code'] = $message_code;
	$sl_log('redirect', $context);
	header('Location: ' . $location);
	return false;
};

if ($_access_token === '') {
	#nothing found, return user back to single login with error message
	#redirect back to single login
	return $sl_redirect('session_not_found', null, ['reason' => 'missing_access_token']);
}

// Connect to server and select database.
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
$DB_SL_SECURE = new Database($server, $DBusername, $DBpassword, $DBname_SL, $DBPort);
$SL_CONN = new mysqli($server, $DBusername, $DBpassword, $DBname_SL, (int)$DBPort);

if ($SL_CONN->connect_error) {
	return $sl_redirect('session_not_found', null, ['reason' => 'sl_db_connect_error']);
}

//check against single login entry
$site_passcode = $single_login_passcode;

#use PHPSESSID to look for access_token info from single login session table
#Atomic token consume: lock row, validate token, then clear token in one transaction.
$SL_CONN->begin_transaction();

if ($_phpsessionid !== '') {
	$stmt = $SL_CONN->prepare("SELECT session_id, access_tokens, user_id FROM sessions WHERE session_id=? LIMIT 1 FOR UPDATE");
	$stmt->bind_param("s", $_phpsessionid);
} else {
	$_token_like = '%"access_token":"'.$_access_token.'"%';
	$stmt = $SL_CONN->prepare("SELECT session_id, access_tokens, user_id FROM sessions WHERE access_tokens LIKE ? LIMIT 1 FOR UPDATE");
	$stmt->bind_param("s", $_token_like);
}

$stmt->execute();
$result_locked = $stmt->get_result();
$row = $result_locked->fetch_assoc();
$stmt->close();

if (!$row) {
	$SL_CONN->rollback();
	$SL_CONN->close();
	return $sl_redirect('session_not_found', null, [
		'reason' => 'session_row_not_found'
	]);
}

if ($_phpsessionid === '') {
	$_phpsessionid = $row['session_id'];
}

$_access_token_arr = json_decode($row['access_tokens'], true);
$_site_id = $_access_token_arr['site_id'] ?? 0;
$_passcode = $_access_token_arr['passcode'] ?? '';
$_sl_user_id = $row['user_id'];
$_stored_access_token = $_access_token_arr['access_token'] ?? '';
$_token_created = (int)($_access_token_arr['time_created'] ?? 0);

$_token_valid = (
	$_stored_access_token !== '' &&
	$_stored_access_token === $_access_token &&
	$site_passcode === $_passcode &&
	(($_token_created + (1 * 60)) > time())
);

if (!$_token_valid) {
	$SL_CONN->rollback();
	$SL_CONN->close();
	return $sl_redirect('token_expired', $_site_id, [
		'reason' => 'token_validation_failed'
	]);
}

$stmt = $SL_CONN->prepare("UPDATE sessions SET access_tokens='' WHERE session_id=?");
$stmt->bind_param("s", $_phpsessionid);
$stmt->execute();
$_token_consumed = ($stmt->affected_rows > 0);
$stmt->close();

if (!$_token_consumed) {
	$SL_CONN->rollback();
	$SL_CONN->close();
	return $sl_redirect('token_expired', $_site_id, [
		'reason' => 'token_not_consumed'
	]);
}

$SL_CONN->commit();
$SL_CONN->close();

#token still active and matching.  We can fetch for the account id from Single Login user_reference table
$query = "
	SELECT link_id
	FROM users_references
	WHERE user_id=? AND related_id=?
";
$queryParams = [(int)$_sl_user_id,(int)$_site_id];
$queryParamsType = "ii";
$result2 = $DB_SL_SECURE->query($query, $queryParams, $queryParamsType);
$count2 = $result2->getAffectedRows();

if ($count2 > 0) {
	$row2 = $result2->findOne();
	
	#we got the user_id for this tool.  Let's process the login
	$_user_id = $row2['link_id'];
}
else {
	#linked account not found, redirect user back to single login with error message
	return $sl_redirect('not_found', $_site_id, [
		'reason' => 'user_reference_not_found',
		'sl_user_id' => $_sl_user_id
	]);
}



//single login entry passed.  continue with login stuff

$user_id = $_user_id; //single login user id
$session_id = $_phpsessionid; //single login session id
$site_id = $_site_id; //single login, TRP site id

$query = "
SELECT u.*,ut.display_name AS accountType,ut.tester_type
FROM users AS u
LEFT JOIN user_type AS ut ON ut.user_type_id=u.user_type
WHERE user_id = ?";
$queryParams = [(int)$user_id];
$queryParamsType = "i";

$result = $DB_SECURE->query($query, $queryParams, $queryParamsType);

// Mysql_num_row is counting table row
$count = $result->getAffectedRows();

// If result matched $myusername and $mypassword, table row must be 1 row

if($count==0){
		#redirect back to single login
		return $sl_redirect('not_found', $site_id, [
			'reason' => 'trp_user_not_found',
			'user_id' => $user_id
		]);
}else{		
	$row = $result->findOne();
	#Second validation: Is the user enabled?
	if( !$row['account_status'] ){
		#redirect back to single login
		return $sl_redirect('disabled', $site_id, [
			'reason' => 'trp_user_disabled',
			'user_id' => $user_id
		]);
	}
}
#If login ok, create a session handler		
#login method
if($session_id!='') {
	$login_method = 'single_login';
}
else {
	$login_method = 'default';
}
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
// save user info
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
$_SESSION['login_method'] = $login_method;
$_SESSION['single_login_session_id'] = $session_id;
$_SESSION['single_login_site_id'] = $site_id;
$_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
session_write_close();
//add session into db session table
CreateSessionTable();
		
//redirect to main page
$main_page_url = rtrim(http_site_url(false,false), '/') . '/';
header('Location: ' . $main_page_url);

ob_end_flush();
exit;
		
?>