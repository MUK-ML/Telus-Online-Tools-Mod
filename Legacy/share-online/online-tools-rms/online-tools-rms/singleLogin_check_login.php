<?php
ob_start();
include("configuration.php"); 
require_once("database/database.php"); 

//start session
Start_Session();

#check if we have phpsessid and access_token, if not, then redirect user back to single login
if (!isset($_COOKIE['PHPSESSID']) OR !isset($_GET['access_token']) ) {
	#nothing found, return user back to single login with error message
	#redirect back to single login

	header('Location: '.$single_login_url.'index.php?module=index&message_code=session_not_found');
	return false;
}

$host=$server; // Host name
$username=$DBusername; // Mysql username
//$usernameSL=$DBusernameSL; // Mysql username For Single Login
$password=$DBpassword; // Mysql password
$db_name=$DBname; // Database name
$tbl_name=$user_table; // Table name

// Connect to server and select databse.
$DB = new mysqli($server, $DBusername, $DBpassword, $DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
$DB_SL = new mysqli($server, $username, $DBpassword, $DBname_SL, $DBPort);
$DB_SL_SECURE = new Database($server, $username, $DBpassword, $DBname_SL, $DBPort);

//check against single login entry
$site_passcode = $single_login_passcode;

#use PHPSESSID to look for access_token info from single login session table
$_phpsessionid = $_COOKIE['PHPSESSID'];
$_access_token = $_GET['access_token'];		

#find matching active phpsessionID from SL db
$sqlSELECT = "
	SELECT access_tokens, user_id
	FROM sessions
	WHERE session_id = ?";

$sqlParams = [
	$_phpsessionid
];
$sqlParamsType = "s";

$result = $DB_SL_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
$count = $result->getAffectedRows();

// Do we have any matching return?
if ($count > 0) {
	$row = $result->findOne();
	
	#check if access key is still active (1 minutes)
	$_access_token_arr = json_decode($row['access_tokens'],true);
	$_site_id = $_access_token_arr['site_id'];
	$_passcode = $_access_token_arr['passcode'];
	$_sl_user_id=$row['user_id'];
	
	#destroy the access token since we've already used it once.
	$sqlUPDATE = "
		UPDATE sessions 
		SET access_tokens = '' 
		WHERE session_id = ?";

	$sqlParams = [
		$_phpsessionid
	];
	$sqlParamsType = "s";

	$DB_SL_SECURE->query($sqlUPDATE, $sqlParams, $sqlParamsType);
	
	if (( $_access_token_arr['time_created']+ (1*60) ) > time() AND hash_equals($_access_token_arr['access_token'], $_access_token) AND hash_equals($site_passcode, $_passcode)) {
		#token still active and matching.  We can fetch for the account id from Single Login user_reference table
		$sqlSELECT = "
			SELECT link_id
			FROM users_references
			WHERE user_id = ? AND related_id = ?";

		$sqlParams = [
			(int)$_sl_user_id,
			(int)$_site_id
		];
		$sqlParamsType = "ii";

		$result = $DB_SL_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$count = $result->getAffectedRows();

		if ($count > 0) {
			$row2 = $result->findOne();
			
			// We got the user_id for this tool. Let's process the login
			$_user_id = $row2['link_id'];
		}
		else {
			#linked account not found, redirect user back to single login with error message
			header('Location: '.$single_login_url.'index.php?module=index&message_code=not_found&site_id='.$_site_id);
			return false;
		}				
	}
	else {
		#token expired, redirect user back to single login
		header('Location: '.$single_login_url.'index.php?module=index&message_code=token_expired&site_id='.$_site_id);
		return false;
	}
}
else {
	#nothing found, return user back to single login with error message
	#redirect back to single login
	header('Location: '.$single_login_url.'index.php?module=index&message_code=session_not_found');
	return false;
}



//single login entry passed.  continue with login stuff
$user_id = $_user_id; //single login user id
$session_id = $_phpsessionid; //single login session id
$site_id = $_site_id; //single login, TRPMS site id

$sqlSELECT = "
	SELECT * 
	FROM {$tbl_name} 
	WHERE user_id = ?";

$sqlParams = [
	(int)$user_id
];
$sqlParamsType = "i";

$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
$count = $result->getAffectedRows();
// If result matched $myusername and $mypassword, table row must be 1 row

if($count==0){
	#redirect back to single login
	header('Location: '.$single_login_url.'index.php?module=index&site_id='.$site_id.'&message_code=not_found');
	return false;	
}else{		
	$row = $result->findOne();
	#Second validation: Is the user enabled?
	if( !$row['account_status'] ){
		#redirect back to single login
		header('Location: '.$single_login_url.'index.php?module=index&site_id='.$site_id.'&message_code=disabled');
		return false;	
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

// Register $myusername, $mypassword and redirect to file "login_success.php"
$_SESSION['display_name'] = $row['display_name'];
$_SESSION['user_id'] = $row['user_id'];
$_SESSION['email'] = $row['email'];
$_SESSION['user_type'] = $row['user_type'];
$_SESSION['ext_lab'] = $row['external_lab']??'';
$_SESSION['page_trans'] = $row['page_transition'];
$_SESSION['timeout'] = time();
$_SESSION['log'] = 1;
$_SESSION['login_method'] = $login_method;
$_SESSION['single_login_session_id'] = $session_id;
$_SESSION['single_login_site_id'] = $site_id;

//get tester_type filter from user type table
$sqlSELECT = "
	SELECT tester_type 
	FROM {$user_type_table} 
	WHERE user_type_id = ?";

$sqlParams = [
	(int)$row['user_type']
];
$sqlParamsType = "i";

$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
$row2 = $result2->findOne();
$_SESSION['tester_type'] = $row2['tester_type'];

//add session into db session table
CreateSessionTable();
		
//redirect to main page
$main_page_url = rtrim(http_site_url(false,false), '/') . '/';
header('Location: ' . $main_page_url);

ob_end_flush();
exit;
?>