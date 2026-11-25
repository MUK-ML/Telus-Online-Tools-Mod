<?php
/**
* @version $Id$
* @package Functions
* @subpackage	System Functions
* @author Alexander Guevara
* General functions
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* @ignore
* HTTP related functions
*/
/**
* Validate input data and set error
* @return void
* @param array Data to be validated
* @param array Flag for returning all errors or one by one
*/
function http_validate_data( $data,$checkAll=false ){
	global $vars,$Session;
	$msg = '';$error = false;
	foreach( $data as $key => $info ){	
		$fieldType 	= $info[0];
		$fieldName 	= $info[1];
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
			case('t'): #timestamp
				if( !empty($fieldValue) ){					
					if( !checkdate( date('m',$fieldValue),date('d',$fieldValue),date('Y',$fieldValue) ) ) $error = true;
				}
			break;
			case('y'): #mysql database date format (YYYY-MM-DD)
				if( !empty($fieldValue) ){					
					if( !date_mysql_timestamp($fieldValue) ) $error = true;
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
			case('p'): #phone
				if( !empty($fieldValue) ){
					if( function_exists( app_http_phone_validation ) ){
						if( !app_http_phone_validation($fieldValue) ) $error = true;
					}else{
						if( !http_phone_validation($fieldValue) ) $error = true;
					}
				}
			break;
			default:
				$msg = '';
			break;
		}		
		$msg .= ($error)?string_get_word( (string)$dictionary ):'';		
		if( $error && empty($msg) ) $msg = 'An unspecified error ocurred ('.$dictionary.') dictionary key does not exist.';
		
		# Do we have an error?, if we do and $checkAll set to false exit switch
		if( !empty($msg) ){if( !$checkAll ) break(1);}
	}
	if( empty( $msg ) ){
		return true;
	}else{
		//$_SESSION['S_LAST_MESSAGE'] = $msg;
		$Session->SetMessage( $msg );
		return false;
	}
	return true;
}
/**
* Handles POST and GET HTTP data
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @return array Values of each parsed data
*/
function http_parse_incoming(){
	global $_GET , $_POST , $HTTP_GET_VARS, $HTTP_POST_VARS, $HTTP_CLIENT_IP, $REQUEST_METHOD, $REMOTE_ADDR, $HTTP_PROXY_USER, $HTTP_X_FORWARDED_FOR;

	$return = array();

	if (is_array($_GET)) {
		foreach ($_GET as $k => $v) {
			if ($k === 'INFO') continue;
			if (is_array($v)) {
				foreach ($v as $k2 => $v2) {
					$return[$k][string_clean_key($k2)] = string_clean_value($v2);
				}
			} else {
				$return[$k] = string_clean_value($v);
			}
		}
	}

	if (is_array($_POST)) {
		foreach($_POST as $k => $v) {
			if (is_array($v)) {
				foreach($v as $k2 => $v2) {
					$return[$k][ string_clean_key($k2) ] = string_clean_value($v2);
				}
			} else {
				$return[$k] = string_clean_value($v);
			}
		}
	}
	$remoteAddress = isset($_SERVER['REMOTE_ADDR']) ? trim((string)$_SERVER['REMOTE_ADDR']) : '';
	$return['IP_ADDRESS'] = filter_var($remoteAddress, FILTER_VALIDATE_IP) ? $remoteAddress : '';
	$return['request_method'] = ( $_SERVER['REQUEST_METHOD'] != "" ) ? strtolower($_SERVER['REQUEST_METHOD']) : strtolower($REQUEST_METHOD);
	return $return;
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
	$input = preg_replace('/[\'\";#]/', '', $input);
	
	return $input;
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
* Sets HTTP vars
*/
function http_set_var($variable,$value){
	global $vars;	
	$vars[$variable] = $value;
	return true;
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
* @param string url address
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
* Phone Validation
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return bool returns true if valid phone
* @param string phone
*/
function http_phone_validation($number){
	$number = preg_replace("/[^0-9]/","",$number);
	if( is_numeric( $number ) ) {
		return true;
	}else{
		return false;
	}
}
/*
*
*
*/
function http_get_link( $_module='',$_args=array(),$_extra_url='',$_type='args' ){
	switch( $_type ){
		case('args'):
			$_link = http_site_url(false,true).'?get_link='.string_random_word().'&module='.$_module;
		break;
		case('permalink'):
			$_link = http_site_url().'/'.$_module;	
		break;	
	}
	foreach( $_args as $_key => $_val ){
		if( $_val == '' ) continue;
		switch( $_type ){
			case('args'):
				$_link .= '&'.$_key.'='.$_val;
			break;
			case('permalink'):
				$_link .= '/'.$_val;
			break;
		}		
	}
	return $_link.$_extra_url;
}
/**
* Generate board url (example: http://www.example.com)
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Site URL
* @param bool $without_script_path if set to true the script path gets not appended (example: http://www.example.com)
* @param bool $append True if we want to include wrapper index file (index.php)
*/
function http_site_url($without_script_path = false,$append=false){
	global $config,$project_path;
	
	$server_name = (!empty($_SERVER['SERVER_NAME'])) ? $_SERVER['SERVER_NAME'] : getenv('SERVER_NAME');
	$server_port = (int) 443; //(!empty($_SERVER['SERVER_PORT'])) ? (int) $_SERVER['SERVER_PORT'] : (int) getenv('SERVER_PORT');

	// Forcing server vars is the only way to specify/override the protocol
	if ((isset($config['force_server_vars']) AND $config['force_server_vars']) || !$server_name){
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

	if ($server_port && (((isset($config['cookie_secure']) AND $config['cookie_secure']) && $server_port <> 443) || ((!isset($config['cookie_secure']) OR !$config['cookie_secure']) && $server_port <> 80))){
		$url .= ':' . $server_port;
	}
	if (!$without_script_path){		
		$page = http_extract_current_page(__FILE__);
		$url .= $page['script_path'];
	}
	// Strip / from the end
	if (substr($url, -1, 1) == '/'){
		$url = substr($url, 0, -1);
	}
	return $url.(($append)?'/index.php':'');
}
/**
*
*/
function http_site_url_module($module,$action,$prefix='?'){
	$url = '';	
	$url = $prefix.('_Q_VAR_MODULE').'='.$module.'&'.('_Q_VAR_ACTION').'='.$action;	
	return $url;
}
/**
* Extract current session page
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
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

	// The script path from the webroot to the root (for example: /fodler_name/)
	$script_dirs = explode('/', $script_path);
	array_splice($script_dirs, -sizeof($page_dirs));
	$root_script_path = implode('/', $script_dirs) . (sizeof($root_dirs) ? '/' . implode('/', $root_dirs) : '');

	// We are on the base level (fodle_name root == webroot), lets adjust the variables a bit...
	if (!$root_script_path){
		$root_script_path = ($page_dir) ? str_replace($page_dir, '', $script_path) : $script_path;
	}

	$script_path .= (substr($script_path, -1, 1) == '/') ? '' : '/';
	$root_script_path .= (substr($root_script_path, -1, 1) == '/') ? '' : '/';

	$page_array += array(
		'page_name'			=> $page_name,
		'page_dir'			=> $page_dir,
		'query_string'	=> $query_string,
		'script_path'		=> str_replace(' ', '%20', htmlspecialchars($script_path)),
		'root_script_path'	=> str_replace(' ', '%20', htmlspecialchars($root_script_path)),
		'page'				=> $page
	);

	return $page_array;
}
/**
*
*/
/*Check server address*/
function http_check_redirect(){
	$_server = 'lysithea';
	$server_name = (!empty($_SERVER['SERVER_NAME'])) ? $_SERVER['SERVER_NAME'] : getenv('SERVER_NAME');
	if( $server_name === $_server ){
		$page = http_extract_current_page(__FILE__);
		html_send_header( 'http://lysithea.tmi.telus.com'.$page['script_path'].$page['page_name'].'?'.$page['query_string'] );
		exit();
	}
	return true;
}
/**
* Get all the query string from the url* 
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @param array String variables to exclude
* @return string Query string
*/
function http_get_query_string($exclude=array()){
	$args = (!empty($_SERVER['QUERY_STRING'])) ? explode('&', $_SERVER['QUERY_STRING']) : explode('&', getenv('QUERY_STRING'));
	
	// Now, remove the sid and let us get a clean query string...
	$use_args = array();

	// Since some browser do not encode correctly we need to do this with some "special" characters...
	// " -> %22, ' => %27, < -> %3C, > -> %3E
	$find = array('"', "'", '<', '>');
	$replace = array('%22', '%27', '%3C', '%3E');

	foreach ($args as $key => $argument){
		if (strpos($argument, 'action=') === 0 || strpos($argument, 'page=') === 0){
			continue;
		}
		if( in_array(substr( $argument , 0  ,strrpos($argument, "=") ),$exclude) ){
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
* Creates variables for HTTP GET
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Query string
* @param array Vars to include
* @param array Vars to exclude
*/
function http_set_query_string($include=array(),$exclude=array()){
	$query_string = '';	
	// Exclude this variables ALWAYS
	$always  = array('IP_ADDRESS','request_method','sid');
	$exclude = array_merge($always,$exclude);
	if ( is_array($include) ){
		foreach ( $include as $key => $val ){
			if( in_array($key,$exclude) ) continue;
			if( $val!='' ){
				$query_string .= "&$key=$val";
			}
		}
	}
	return $query_string;
}
/**
* Set all cookies for the application
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @param array Keys and values to store
* @param string What to do with cookies [crete|delete]
* @return void
*/
function http_handle_cookies( $cookies,$type='create',$_cookie_name='cookie_name' ){
	$cookieName = config_load($_cookie_name);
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
 *Get an specific cookie
 * @author		Alexander Guevara (Alexander.Guevara@telus.com)
 * @param string Cookie variable
 * @return string Cookie value
 */
function http_get_cookie( $cookie,$_cookie_name='cookie_name' ){
	$cookieName = config_load($_cookie_name);
  return $_COOKIE[$cookieName][$cookie];
}
/**
 *Set an specific cookie
 * @author		Alexander Guevara (Alexander.Guevara@telus.com)
 * @param string Cookie variable
 * @return string Cookie value
 */
function http_set_cookie( $cookie,$value,$_cookie_name='cookie_name' ){
	$time = 120 * 60 * 24 * 30 + time();
	$cookieName = config_load( $_cookie_name );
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
*
*/
function http_json_return($status, $message, $extra=array(), $_output=true, $_force_array=false ){
	global $DB;
	//
	$_return = array(
		'status' 	=> $status,
		'message' => $message
	);
	// Extra fields
	foreach( $extra as $k=>$v ){
		$_return[$k] = $v;
	}
	// Show debug info in json (not recommended for production)
	if( JSON_DEBUG_INFO ){
		$_return['debug_sql'] = string_remove_breaks($DB->sql_error_sql);
	}
	
	if( $_force_array )
	{
		$_final_return[] = $_return;
	}else{
		$_final_return = $_return;
	}
	if( $_output )
	{
		system_garbage_collection();
		echo json_encode($_final_return);	
		exit();
	}else{
		return json_encode($_final_return);
	}
}
/**
 * Set the default values for the html page (forms)
 * @return bool True when function finished
 * @param array Associative array  where pos[0] is the data passed via POST and pos[1] is taken from database if available 
 */
function http_set_vars( &$obj,$array ){
	global $vars;
	foreach( $array as $k=>$v ){
		$value = (!empty($vars[$k]))?$vars[$k]:$v;
		$obj[$k] = stripslashes(string_unclean_value( $value ) );
	}
	return true;
}
/**
* Creates the link for ordering columns
*/
function http_order_link( $index,$fields,$default=false,$order=false,$extra_array=array() ){
	$href = '#';
	$lc_final_order = 'asc';
	$extra_array = !is_array( $extra_array )?array():$extra_array;
	#
	if ( preg_match( '/[0-9]+/', http_get_var(_Q_VAR_ORDER ),$regs ) ) {
		$lc_field = $regs[0];
	}
	if ( preg_match( '/[a-zA-Z]+/', http_get_var(_Q_VAR_ORDER ),$regs ) ) {
		$lc_order = $regs[0];
	}
	#Selected filter? change order
	if( (int)$lc_field===(int)$index ){
		if ( strtolower(trim($lc_order)) === 'asc' ){
			$lc_final_order = 'desc';
		}
	}	
	#no link defined, make the default
	if( $default && !$lc_order ){
		if ( $default==$index ){
			$lc_final_order = ( strtolower($order)==SQL_DESC )?'asc':'desc';
		}
	}
	$http_order_query = $index.''.$lc_final_order;
	#
	$_fixed_query_string = array(
		'do' => 'main',
		_Q_VAR_PAGE=>http_get_var(_Q_VAR_PAGE),
		_Q_VAR_ORDER=>$http_order_query
	);
	#	
	$href = http_get_link( http_get_var( _Q_VAR_MODULE ),array_merge( $extra_array,$_fixed_query_string ) );
	#search enabled?
	if( http_get_var(_Q_VAR_SEARCHBOX) != '' ){
		$href .= http_set_query_string(array( _Q_VAR_SEARCHBOX=>urlencode( trim( http_get_var(_Q_VAR_SEARCHBOX) ) ) ) );
	}
	return $href;
}
/**
* Set CSS class for order link
*/
function html_order_icon( $index,$fields,$default=false,$order=false ){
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
 * Enlcoses a value in HTML tags
 * @author		Alexander Guevara (Alexander.Guevara@telus.com)
 * @returns void
 * @param string URL to execute with header
 * @param string Last message in the session, this prevents sending a message via URL
 */
function html_wrap_tags( &$item,$key,$tag,$prefix='&raquo;' ){	
	$item = '<'.$tag.'>'.$prefix.' '.$item.'</'.$tag.'>';
}
/**
 *
 */
function html_set_title( $text='',$_position='post' ){
	$title = config_load('site_application_name'). 
		( defined('_IS_ADMIN')?' | ACP':'' ) .
		( (string_get_word('standard_window_title')=='standard_window_title')?'': ' | ' . string_get_word('standard_window_title') ) .
		( !empty($text)?' | '.$text:'' );	
	return $title;
}
/**
* @ignore
* Date related functions
*/
/**
* Converts a MSYQL date to timestamp
*
*/
function date_mysql_timestamp( $date ){	
	$hour=$minute=$second=0;
	list($date, $time) = explode(' ', $date);
	list($year, $month, $day) = explode('-', $date);
	list($hour, $minute, $second) = explode(':', $time);
	$timestamp = mktime((int)$hour, (int)$minute, (int)$second, $month, $day, $year);
	return $timestamp;
}
/**
* Validates a date from user date (dd/mm/YYYY) and transforms it to timesamp
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return int Date in timestamp format
* @param string date in dd/mm/YYYY format
* @param array specific time to create date (e.g. array(hour,minutes,seconds))
*/
function date_validation($date,$time=false){
	if ( strlen( $date ) != 10 )
		return false;

	if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)) {
		$year = (int)$parts[1];
		$month = (int)$parts[2];
		$day = (int)$parts[3];
	} elseif (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $date, $parts)) {
		$day = (int)$parts[1];
		$month = (int)$parts[2];
		$year = (int)$parts[3];
	} else {
		return false;
	}

	if ( !checkdate( $month,$day,$year ) )
		return false;
	
	if (is_array( $time ) ){
		$newDate = mktime($time[0], $time[1], $time[2], $month ,$day,$year);
	}else{
		$newDate = mktime(0, 0, 0, $month ,$day ,$year);
	}
	return $newDate;
}
/**
* Format a date given a timestamp
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Date with specified format
* @param int Date in timestamp format
* @param string Desired format (see database configuration table for available formats)
*/
function date_human_readable($date,$format=''){	
	$format = (empty($format))?'date_format_normal':$format;
	if (!$date)	return 0;
	$offset = (3600 * config_load('date_gmt'));
	$date = @gmdate(config_load($format),($date + $offset) );
	//$date = date(config_load($format),($date) );
	return $date;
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
/**
 * Creates a range between two dates in timestamp format
 * 
 * @param string From date format in dd-mm-YYYY
 * @param string To date format in dd-mm-YYYY 
 * @return array Date in timestamp format
 */
function date_create_range($from,$to){	
	$dateFrom = explode('-',$from);	
	$from = gmmktime(0, 0, 0, (int)$dateFrom[1],(int)$dateFrom[0],(int)$dateFrom[2]);
	
	$dateTo = explode('-',$to);
	$to = gmmktime(23, 59, 59, (int)$dateTo[1],(int)$dateTo[0],(int)$dateTo[2]);
	
	return array($from,$to);
}
/**
 * Adds / substracts dates
 * 
 * @param 
 * @param 
 * @return
 */
function date_add_time( $period,$type='days' ){	
	switch( $type ){
		case('minutes'):$total = ceil($period*60);break;
		case('hours'):  $total = ceil($period*60*60);break;
		case('days'):   $total = ceil($period*60*60*24);break;
		case('weeks'):  $total = ceil($period*60*60*24*7);break;
		case('months'): $total = ceil($period*60*60*24*7*4);break;
		case('years'):  $total = ceil($period*365*60*60*24);break;
		default:        $total = 0;
	}	
	return $total;
}
/**
 * Gets a date in YYYY-MM-DD format
 * 
 * @param 
 * @param 
 * @return
 */
function date_get_current( $_time=false ){	
	$_date = date( 'Y-m-d' ). ( ( $_time )?date(' H:i:s'):'' );
	return $_date;
}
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
function config_load( $field,$_cache=0 ){
	global $DB_SECURE,$config;
	if ( $field == 'all' ){
		$rows = $DB_SECURE->query('SELECT configname,configvalue FROM '.DB_TBL_CONFIGURATION)->findAll();
		foreach ( $rows as $r ){
			$config[$r['configname']] = string_unclean_value($r['configvalue']);
		}
		return $config;
	}else{
		$config = $DB_SECURE->query(
			'SELECT configvalue FROM '.DB_TBL_CONFIGURATION.' WHERE configname = ?',
			[ (string)$field ],
			's'
		)->findOne();
		return $config['configvalue'];
	}
	return false;
}
/**
* Set config value. Creates missing config entry.
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return array void
* @param string Configuration field to set
* @param string Configuration value to set
*/
function config_set($configField, $configValue){
	global $DB_SECURE, $cache, $config;
	#Check if configuration field really exists
	$fetch = $DB_SECURE->query(
		'SELECT configname FROM ' . DB_TBL_CONFIGURATION . ' WHERE configname = ?',
		[(string)$configField],
		's'
	)->findOne();
	$DB_SECURE->query(
		"UPDATE " . DB_TBL_CONFIGURATION . " SET configvalue = ? WHERE configname = ?",
		[(string)$configValue, (string)$configField],
		'ss'
	);
	if ( $DB_SECURE->getAffectedRows() == 0 && !$fetch ){
		$DB_SECURE->query(
			'INSERT INTO ' . DB_TBL_CONFIGURATION . ' (configname, configvalue) VALUES (?, ?)',
			[(string)$configField, (string)$configValue],
			'ss'
		);
		log_save( 'debug','Configuration field created',array($configField,$configValue) );
	}
	log_save( 'debug','Configuration field changed',array($configField,$configValue) );

	$config[$configField] = $configValue;
	return true;
}
/**
* Creates configuration values for records totals
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return bool True when finished
* @param string Configuration field to set
* @param string Table name
* @param string Field name
*/
function config_calculate_db_totals($key,$sql_table,$sql_field,$sql_where){
	global $DB,$cache;
	#
	if( function_exists( app_config_calculate_db_totals ) )
		app_config_calculate_db_totals( $key,$sql_table,$sql_field,$sql_where );
	#Get information from table
	$sql_query = "SELECT COUNT(".$sql_field.") AS total FROM ".$sql_table;
	$sql_query = $DB->sql_query( $sql_query );
	$row = $DB->sql_fetch( $sql_query );
	$DB->sql_free_result( $sql_query );
	#Set configuration value
	config_set( $key,(int)$row['total'] );
	return true;
}
/**
* @ignore
* HTML related functions
*/
/**
* Get pagination for a set of data
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return array pagination information
* @param int Actual page
* @param int Results per page
* @param int Total Records
* @param string Links for pages
* @param int Section separation
*/
function html_pagination( $currentPage,$resultsPerPage,$totalRecords,$url,$arrows=false,$section=2 ){
	global $lang;
	
	$work = array();
	$work['pages'] = 1;
	
	if ( empty($currentPage) ) $currentPage = 0;

	$from = (int)$currentPage;
	$to   = (int)$resultsPerPage;
	$page = (int)$currentPage;
	$previous = '';
	$next = '';

	if ( ($totalRecords % $to) == 0 ){
		$work['pages'] = $totalRecords / $to;
	}else{
		$number = ($totalRecords / $to);
		$work['pages'] = ceil($number);
	}
	$work['pages']   			= ((int)$work['pages']>0)?$work['pages']:1;
	$work['total_page']   = ((int)$work['pages']>0)?$work['pages']:1;
	$work['current_page'] = $currentPage > 0 ? ($currentPage / $to) + 1 : 1;
	
	# Previous and Next Icons
	$myPageBack = $currentPage - $resultsPerPage;
	$myPageNext = $currentPage + $resultsPerPage;	
	if( $work['current_page']==1 ){
		# Grey out/disabled
		$previous = '<img class="" src="'.html_get_template_image('nav-prev-dis.png').'" align="absmiddle" border="0" width="16" height="16"  />';
		$firstPage = '<img class="" src="'.html_get_template_image('nav-first-dis.png').'" align="absmiddle" border="0" width="16" height="16"  />';
		$next = '<a href="'.$url.'&page='.$myPageNext.'" class="nav-next" title="'.$lang['system_pagination_go_to'].' '.($work['current_page']+1).'"><img class="pointer" src="'.html_get_template_image('nav-next.png').'" align="absmiddle" border="0" width="16" height="16"  /></a>';
		$lastPage = '<a href="'.$url.'&page='.(($work['pages']-1)*$resultsPerPage).'" class="nav-end" title="'.$lang['system_pagination_last_page'].'"><img class="pointer" src="'.html_get_template_image('nav-last.png').'" align="absmiddle" border="0" width="16" height="16"  /></a>';
		#New
		$_first_page = array( 'page' => 1 , 'link' => $url . '&page=0' );
		$_last_page = array( 'page' => $work['pages'] , 'link' => $url . '&page=' . (($work['pages']-1)*$resultsPerPage) );
		$_previous = array( 'page' => ($work['current_page']-1) , 'link' => $url . '&page=' . $myPageBack );
		$_next = array( 'page' => ($work['current_page']+1) , 'link' => $url . '&page=' . $myPageNext );		
	}else{
		$previous = '<a href="'.$url.'&page='.$myPageBack.'" class="nav-back" title="'.$lang['system_pagination_go_to'].' '.($work['current_page']-1).'"><img class="pointer" src="'.html_get_template_image('nav-prev.png').'" align="absmiddle" border="0" width="16" height="16"  /></a>';
		$next = '<a href="'.$url.'&page='.$myPageNext.'" class="nav-next" title="'.$lang['system_pagination_go_to'].' '.($work['current_page']+1).'"><img class="pointer" src="'.html_get_template_image('nav-next.png').'" align="absmiddle" border="0" width="16" height="16"  /></a>';
		$firstPage = '<a href="'.$url.'&page=0" class="nav-first" title="'.$lang['system_pagination_first_page'].'"><img class="pointer " src="'.html_get_template_image('nav-first.png').'" border="0" width="16" height="16" align="absmiddle"  /></a>';
		$lastPage = '<a href="'.$url.'&page='.(($work['pages']-1)*$resultsPerPage).'" class="nav-end" title="'.$lang['system_pagination_last_page'].'"><img class="pointer" src="'.html_get_template_image('nav-last.png').'" align="absmiddle" border="0" width="16" height="16"  /></a>';	

		#New
		$_first_page = array( 'page' => 1 , 'link' => $url . '&page=0' );
		$_last_page = array( 'page' => $work['pages'] , 'link' => $url . '&page=' . (($work['pages']-1)*$resultsPerPage) );
		$_previous = array( 'page' => ($work['current_page']-1) , 'link' => $url . '&page=' . $myPageBack );
		$_next = array( 'page' => ($work['current_page']+1) , 'link' => $url . '&page=' . $myPageNext );
	}
	#
	if($work['current_page']==$work['total_page'] ){ 
		$next = '<img class="" src="'.html_get_template_image('nav-next-dis.png').'" align="absmiddle" border="0" width="16" height="16"  />';
		$lastPage = '<img class="" src="'.html_get_template_image('nav-last-dis.png').'" align="absmiddle" border="0" width="16" height="16"  />';
	}
	//
	if ( $work['pages'] > 1){
		for( $i = 0; $i <= $work['pages'] - 1; ++$i ){
			$RealNo = $i * $to;
			$PageNo = $i+1;
			#
			if ($RealNo == $currentPage){
				$work['page_span'] .= "<font class=\"nav-selected\">".$PageNo."</font>";
				$actualPage = $PageNo;
			}else{
				if ($PageNo < ($work['current_page'] - $section)){
					continue;
				}                   
				if ($PageNo > ($work['current_page'] + $section)){
					break;
				}
				$work['page_span'] .= "<a class=\"nav-page\" href=\"".$url."&page=".($RealNo)."\">".$PageNo."</a>";
			}
			#New
			$work['links_array'][] = array(
				'page' => $PageNo,
				'link' => $url . "&page=".( $RealNo ),
			);
		}
		$work['return'] = $work['first_page'].$work['st_dots'].$work['page_span'].$work['end_dots'];
	}else{
		$work['return'] = "1";
	}
	# New
	$work['links_array_two'] = array(
		'all_links' 	=> $work['links_array'],
		'actual_page' => $actualPage,
		'first_page' 	=> $_first_page,
		'last_page' 	=> $_last_page,
		'previous' 		=> $_previous,
		'next' 				=> $_next
	);
	
	// No records? no links
	if ( $totalRecords<1 ){
		$previous = $next = $lastPage = $firstPage = '';
	}
	return array('from'=>$from,'to'=>$to,'total'=>$totalRecords,'links'=>$work['return'],'actual'=>$actualPage,'previous'=>$previous,'next'=>$next,'last'=>$lastPage,'first'=>$firstPage,'total_pages'=>(($work['pages']-1)*$resultsPerPage), 'full_array' => $work['links_array_two'], 'total_num_page' => $work['total_page'] );
}
/**
*
*/
function html_merge_pagination( $_data,$_arrows=true ){
	
	if (function_exists('app_html_merge_pagination')){
		app_html_merge_pagination( $_data,$_arrows=true );
	}
	#
	$_pagination = string_get_word('1');
	
	if( $_data['to']>$_data['total'] ) return $_pagination;
	
	if ($_arrows){
		$_pagination = $_data['first'].$_data['previous'].$_data['links'].$_data['next'].$_data['last'];
	}else{
		$_pagination = $_data['links'];
	}	
	return $_pagination;
}
/**
* Parse the HTML file and send it to the browser
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return array Buffer containing HTML data and template
* @param string Buffer containig HTML template
* @param array Loaded words from dictionaries
* @param array Data to be replaced in template
*/  
function html_format( $buffer,$words=array(),$info=array() ){

	foreach( $words as $word => $replace){
		$dictKeys[] 	= '{'.$word.'}';
		$dictValues[] 	= empty($replace)?$word:$replace;
	}
	foreach( $info as $word => $replace){
		$infoKeys[] = '%'.$word.'%';
		$infoValues[] = $replace;
	}
	// Replace content
	$buffer = str_replace( $infoKeys, $infoValues , $buffer );
	// Double pass!
	$buffer = str_replace( $infoKeys, $infoValues , $buffer );	
	// Replace words (dictionary)
	$buffer = str_replace( $dictKeys, $dictValues , $buffer );

	return $buffer;
}
/**
* Parse the HTML file and send it to the browser
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return array Buffer containing HTML data and template
* @param string Buffer containig HTML template
* @param array Loaded words from dictionaries
* @param array Data to be replaced in template
*/  
function html_format_simple( $buffer,$words=array(),$info=array() ){

	foreach( $words as $word => $replace){
		$dictKeys[] 	= '{'.$word.'}';
		$dictValues[] 	= empty($replace)?$word:$replace;
	}
	foreach( $info as $word => $replace){
		$infoKeys[] = '%'.$word.'%';
		$infoValues[] = $replace;
	}

	// Replace content
	$buffer = str_replace( $infoKeys, $infoValues , $buffer );
	// Double pass!
	$buffer = str_replace( $infoKeys, $infoValues , $buffer );	
	// Replace words (dictionary)
	$buffer = str_replace( $dictKeys, $dictValues , $buffer );

	return $buffer;
}
/*
* Creates the navigation panel
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string HTML code with navigation panel
* @param array Text and url value for linking pages
*/
function html_navigation($navInfo){
	global $vars;

	$nav = '';
	if( sizeof($a) ){
		foreach($a as $word => $link){
			if( $link == 'null' )
				$nav.= "".string_get_word($word)."".HTML_NAV_SEPARATOR;
			else
				$nav.= "<a href=\"".$link."\">".string_get_word($word)."</a>".HTML_NAV_SEPARATOR;
		}
	}
	$nav = preg_replace("/".HTML_NAV_SEPARATOR."$/","",$nav);
	return $nav;
}
/**
* Show application footer
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string HTML code with fotter information
*/
function html_debug(){
	global $DB,$DB_old,$startTime,$vars;
	
	$myLoad = false;
	$debugOutput = '';
	$pageInfo = array();
	$totalTime = explode(' ', microtime());
	$totalTime = $totalTime[0] + $totalTime[1] - $startTime;
	
	if ($load = @file_get_contents('/proc/loadavg')){
		$myLoad = array_slice(explode(' ', $load), 0, 1);
		$myLoad = floatval($myLoad[0]);
	}else{
		//config_set('limit_load', '0');
		//config_set('limit_search_load', '0');
	}

	if ( defined('DEBUG_EXTRA') && method_exists($DB, 'sql_report') ){
		$DB->sql_report('display');
	}

	if ( defined('DEBUG_EXTRA') && (bool)DEBUG_EXTRA===true ){
		$pageInfo = http_extract_current_page(__FILE__);		
		$debugOutput = sprintf('Time  : %.3fs | ' . ( is_object($DB)?$DB_old->sql_num_queries():0 ) . ' Queries executed | GZIP : ' . (($gzip) ? 'On' : 'Off') . (($myLoad) ? ' | Load : ' . $myLoad : ' | DBLayer: '.( is_object($DB)?$DB->sql_layer:'No database' ) .' | PHP: '.phpversion() ), $totalTime);
		if (function_exists('memory_get_usage')){
			if ($memoryUsage = memory_get_usage()){
				global $baseMemoryUsage;
				
				$memoryUsage -= $baseMemoryUsage;
				$memoryUsage = ($memoryUsage >= 1048576) ? round((round($memoryUsage / 1048576 * 100) / 100), 2) . ' MB' : (($memoryUsage >= 1024) ? round((round($memoryUsage / 1024 * 100) / 100), 2) . ' KB' : $memoryUsage . ' BYTES');

				$debugOutput .= ' | Memory Usage: ' . $memoryUsage;
			}
		}
		$debugOutput .= ' | <a href="' . $pageInfo['page_name'] . '?explain=1&'.$pageInfo['query_string'].'" target="_blank">Explain Queries</a>';
		
		// Get all the posted vars
		/*$debugOutput .= '<br />';
		$debugOutput .= '<table border="0" width="600px" class="debug">';
		$debugOutput .= '<thead><tr><th width="50%">Field</th><th>Value</th></tr></thead><tbody>' ;
		
		foreach ($vars as $passed=>$value){
			$debugOutput .= '<tr><td class="row1">'.$passed.'</td><td class="row2">'.$value.'</td></tr>';	
		}
		//Debug session vars
		$debugOutput .= '<thead><tr><th width="50%">Session Key</th><th>Value</th></tr></thead><tbody>' ;
		foreach ($_SESSION as $passed=>$value){
			$debugOutput .= '<tr><td class="row1">'.$passed.'</td><td class="row2">'.$value.'</td></tr>';	
		}
		// Debug cookies vars
		$debugOutput .= '<thead><tr><th width="50%">Cookie Name</th><th>Value</th></tr></thead><tbody>' ;
		foreach ($_COOKIE[config_load('cookie_name')] as $passed=>$value){
			$debugOutput .= '<tr><td class="row1">'.$passed.'</td><td class="row2">'.$value.'</td></tr>';	
		}		
		$debugOutput .= '</tbody></table>';
		$debugOutput = '<br class="clear" /><div id="debug">'.$debugOutput.'</div>';		*/
	}
	return $debugOutput;
}
/**
* Show application copyright
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string HTML code with fotter information
*/
function html_copyright(){
	return config_load('site_copyright');	
}
/**
* Send all the content to the browser
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return void
* @param string Content for display
* @param string Header type [html|xml]
*/
function html_send_to_browser($content,$header='html'){

	// gzip_compression
	if (@extension_loaded('zlib') && !headers_sent()){
		@ob_start('ob_gzhandler');
	}
	// application/xhtml+xml not used because of IE
	if ( !headers_sent() ){
		if( $header=='html' ){
			header('Content-type: text/html; charset=UTF-8');
			header('Cache-Control: private, no-cache="set-cookie"');
			header('Expires: 0');
			header('Pragma: no-cache');
			header('Length: '.strlen($content));
		}elseif( $header=='xml' ){
			header("Content-Type: application/xml; charset=ISO-8859-1");
		}
	}
	echo $content;
	exit();
}
/**
* Create a set of hidden inputs given an array
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Html code for hidden inputs
* @param array Data with key and value for the hidden inputs
*/
function html_input_hiddens( $data ){
	$html = '';
	#
	foreach( $data as $k=>$v ){
		$html .= "<input type=\"hidden\" id=\"".$k."\"  name=\"".$k."\" value=\"".$v."\" />\n";
	}
	return $html;
}
/**
 * Converts a HEX color to RGB
 * @param string Hexadecimal color
 * @return array RGB color code
 */
function html_hex_to_rgb($color,$type='array'){
    
	$int = hexdec($color);
	$rgb = array("red" => 0xFF & ($int >> 0x10), "green" => 0xFF & ($int >> 0x8), "blue" => 0xFF & $int);
  switch( $type ){
  	case('array'):
			$rgb = array( (int)$rgb['red'],(int)$rgb['green'],(int)$rgb['blue'] );
  	break;
  	case('string'):
  		$rgb = $rgb['red'].' '.$rgb['green'].' '.$rgb['blue'];  		
  	break;
  	case('js_array'):
  		$rgb = (int)$rgb['red'].', '.(int)$rgb['green'].', '.(int)$rgb['blue'];  		
  	break;
  }	
	return $rgb;
}
/**
 * Ceates a ligther color from hex color
 * @param string Hexadecimal color
 * @param int Opacity factor
 * @return string New Hex color code (without #)
 */
function html_hex_lighter($hex,$factor = 30){ 
	$newHex = ''; 
  $hex = str_replace('#','',$hex);
  $hex = (empty($hex))?'f6f4f4':$hex; 
	$base['R'] = hexdec($hex[0].$hex[1]); 
	$base['G'] = hexdec($hex[2].$hex[3]); 
	$base['B'] = hexdec($hex[4].$hex[5]);
	foreach ($base as $k => $v){ 
		$amount = 255 - $v; 
		$amount = $amount / 100; 
		$amount = round($amount * $factor); 
		$newDecimal = $v + $amount; 
    
		$newHexComponent = dechex($newDecimal); 
		if(strlen($newHexComponent) < 2){ 
				$newHexComponent = "0".$newHexComponent; 
		} 
  	$newHex .= $newHexComponent; 
  }
	return '#'.$newHex;     
} 
/**
* Creates a html achor/href
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return string 
* @param string 
* @param string 
*/  
function html_add_href( $text,$url,$class='',$id='',$target="_self" ){
	$href = '<a href="'.$url.'" class="'.$class.'" id="'.$id.'" target="'.$target.'">'.$text.'</a>'."\n";
	return $href;
}
/**
* Creates an image 
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return string 
* @param image path
*/  
function html_add_image( $path ){
	$href = '<img src="'.$path.'" width="" height="" border="0" />'."\n";
	return $href;
}
/**
*
*/
function html_message_break(){
	if( function_exists( 'app_html_message_break' ) )
		return app_html_message_break();
	return '<br />';
}
/**
* @ignore
* File Handling related functions
*/
/**
* Load dictionary file(s)
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @return array Dictionary words
* @param array Dictionary module file to open 
*/
function file_load_dictionary($module_name=array(),$language_code='en'){
	global $lang,$_lang;
	$language_code = empty( $language_code )?'en':$language_code;
	# Attach the system dictionary
	$module_name = array_merge( $module_name,array('system') );
	$_lang = array();	
	foreach ($module_name as $dictionary){
		$file = 'languages/'.$language_code.'/lang.'.strtolower($dictionary).'.php';
		if ( !is_file($file) ){
			log_save( 'error',"Could not load dictionary file",array($file) );
			trigger_error("Dictionary file \"$dictionary\" does not exist.", E_USER_ERROR);
			exit();
		}else{
			require( $file );
			$_lang = array_merge( $_lang,$lang );
		}
	}
	$lang = $_lang;
	unset($module_name);
	return $_lang;
}
/**
* Returns email template (plain text)
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Email text template
* @param string Template filename 
* @param string Template language code
*/
function file_load_email_template($fileName,$langCode){

	if (!trim($fileName) || !trim($langCode) ){
		log_save( 'error',"Could not load template or language code",array() );
		trigger_error('No template or Language code file set', E_USER_ERROR);
	}
	// Try to get file template
	$fileExists = false;
	foreach( array('txt','html') as $extension ){
		$emailTpl = 'languages/'.$langCode.'/email/'.$fileName.'.'.$extension;	
		if (file_exists($emailTpl)){
			$fileExists = true;
			break;
		}
	}	
	if (!$fileExists){
		log_save( 'error',"Could not load email template",array($fileName,$langCode) );
		trigger_error("Could not find email template file [ $emailTpl ]", E_USER_ERROR);
	}

	if (($data = @file_get_contents($emailTpl)) === false){
		trigger_error("Failed opening template file [ $emailTpl ]", E_USER_ERROR);
	}
	return $data;
}
/**
* @ignore
* String related functions
*/
/**
* Returns a word within the dictionary
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Dictionary word
* @param string Word to find in the dictionary
* @global array Contains all the words available in a dictionary
* @see string_load_dictionary()
*/
function string_get_word( $text,$_truncate=1000 ){
	global $lang;
	return (!empty( $lang[$text] ))?$lang[$text]:string_truncate($text,$_truncate);
}
/**
*
*/
function string_starts_with($string, $look){
	return strpos($string, $look)===0;
}
/**
* Truncate text to desired length
* @author Alexander Guevara (Alexander.Guevara@telus.com)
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
*/
function string_remove_last( &$text,$char ){
	return preg_replace( '/'.$char.'$/','',$text );
}
/**
*
*/
function string_default_word( $_text,$_default='N/A' ){
	return ( empty( $_text )?$_default:$_text );
}
/**
* Get rid of undesired characters on HTTP post and get data keys
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Cleaned key
* @param string Key to clean
*/
function string_clean_key($key){
	if ($key == ''){
		return '';
	}
	$key = preg_replace( "/\.\./"           , ""  , $key );
	$key = preg_replace( "/\_\_(.+?)\_\_/"  , ""  , $key );
	$key = preg_replace( "/^([\w\.\-\_]+)$/", "$1", $key );
	return $key;
}
/**
* Get rid of undesired characters on HTTP post and get data values
* @author Alexander Guevara (Alexander.Guevara@telus.com)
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
	$val = str_replace('“'						,'&quot;',$val);
	$val = str_replace('”'						,'&quot;',$val);
	return $val;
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
* Variable chooser
* @author Alexander Guevara (Alexander.Guevara@telus.com)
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
* Converts new lines to html breaks
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return string HTML break lines
* @param string Data to convert
*/
function string_nl2br($t=""){
	
	$t = str_replace( "\n", "<br/>", $t );
	$t = str_replace( "<br>", "<br/>", $t );
	
	return $t;
}
/**
* Converts html breaks to new lines
* @author Alexander Guevara (Alexander.Guevara@telus.com)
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
* Replaces spaces with given char
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @return string New string
* @param string String to convert
* @param string Char for replacing
*/
function string_no_spaces( $t,$replace='_'){
	$t = preg_replace( "/\s/",$replace,$t );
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
* Replace magic urls of form http://xxx.xxx., www.xxx. and xxx@xxx.xxx.
* Cuts down displayed size of link if over 50 chars, turns absolute links
* into relative versions when the server/script path matches the link
*/
function string_magic_url($text,$server_url=false){
	// We use the global make_clickable function
	return string_make_clickable($text,$server_url);
}
/**
* make_clickable function
*
* Replace magic urls of form http://xxx.xxx., www.xxx. and xxx@xxx.xxx.
* Cuts down displayed size of link if over 35 chars, turns absolute links
* into relative versions when the server/script path matches the link
*/
function string_make_clickable( $text,$server_url=false,$class='postlink' ){
	static $magic_url_match;
	static $magic_url_replace;
	static $static_class;

	if (!is_array($magic_url_match) || $static_class != $class){
		$static_class = $class;
		$class = ($static_class) ? ' class="' . $static_class . '"' : '';
		$local_class = ($static_class) ? ' class="' . $static_class . '-local"' : '';

		$magic_url_match = $magic_url_replace = array();
		// Be sure to not let the matches cross over. ;)

		// relative urls for this board
		$magic_url_match[] = '#(^|[\n\t (>.])(' . preg_quote($server_url, '#') . ')/(' . string_get_preg_expression('relative_url_inline') . ')#ie';
		$magic_url_replace[] = "string_make_clickable_callback(MAGIC_URL_LOCAL, '\$1', '\$2', '\$3', '$local_class')";

		// matches a xxxx://aaaaa.bbb.cccc. ...
		$magic_url_match[] = '#(^|[\n\t (>.])(' . string_get_preg_expression('url_inline') . ')#ie';
		$magic_url_replace[] = "string_make_clickable_callback(MAGIC_URL_FULL, '\$1', '\$2', '', '$class')";

		// matches a "www.xxxx.yyyy[/zzzz]" kinda lazy URL thing
		$magic_url_match[] = '#(^|[\n\t (>])(' . string_get_preg_expression('www_url_inline') . ')#ie';
		$magic_url_replace[] = "string_make_clickable_callback(MAGIC_URL_WWW, '\$1', '\$2', '', '$class')";

		// matches an email@domain type address at the start of a line, or after a space or after what might be a BBCode.
		$magic_url_match[] = '/(^|[\n\t (>])(' . string_get_preg_expression('email') . ')/ie';
		$magic_url_replace[] = "string_make_clickable_callback(MAGIC_URL_EMAIL, '\$1', '\$2', '', '')";
	}
	return preg_replace($magic_url_match, $magic_url_replace, $text);
}
/**
* A subroutine of make_clickable used with preg_replace
* It places correct HTML around an url, shortens the displayed text
* and makes sure no entities are inside URLs
*/
function string_make_clickable_callback($type, $whitespace, $url, $relative_url, $class){
	$orig_url		= $url . $relative_url;
	$append			= '';
	$url			= htmlspecialchars_decode($url);
	$relative_url	= htmlspecialchars_decode($relative_url);

	// make sure no HTML entities were matched
	$chars = array('<', '>', '"');
	$split = false;

	foreach ($chars as $char){
		$next_split = strpos($url, $char);
		if ($next_split !== false)
		{
			$split = ($split !== false) ? min($split, $next_split) : $next_split;
		}
	}
	if ($split !== false){
		// an HTML entity was found, so the URL has to end before it
		$append			= substr($url, $split) . $relative_url;
		$url			= substr($url, 0, $split);
		$relative_url	= '';
	}else if ($relative_url){
		// same for $relative_url
		$split = false;
		foreach ($chars as $char){
			$next_split = strpos($relative_url, $char);
			if ($next_split !== false){
				$split = ($split !== false) ? min($split, $next_split) : $next_split;
			}
		}
		if ($split !== false){
			$append			= substr($relative_url, $split);
			$relative_url	= substr($relative_url, 0, $split);
		}
	}
	// if the last character of the url is a punctuation mark, exclude it from the url
	$last_char = ($relative_url) ? $relative_url[strlen($relative_url) - 1] : $url[strlen($url) - 1];
	switch ($last_char){
		case '.':
		case '?':
		case '!':
		case ':':
		case ',':
			$append = $last_char;
			if ($relative_url){
				$relative_url = substr($relative_url, 0, -1);
			}else{
				$url = substr($url, 0, -1);
			}
		break;
	}

	$short_url = (strlen($url) > 55) ? substr($url, 0, 15) . ' ... ' . substr($url, -10) : $url;

	switch ($type){
		case MAGIC_URL_LOCAL:
			$tag			= 'l';
			$relative_url	= preg_replace('/[&?]sid=[0-9a-f]{32}$/', '', preg_replace('/([&?])sid=[0-9a-f]{32}&/', '$1', $relative_url));
			$url			= $url . '/' . $relative_url;
			$text			= $relative_url;
			
			// this url goes to http://domain.tld/path/to/board/ which
			// would result in an empty link if treated as local so
			// don't touch it and let MAGIC_URL_FULL take care of it.
			if (!$relative_url)
			{
				return $orig_url . '/'; // slash is taken away by relative url pattern
			}
		break;

		case MAGIC_URL_FULL:
			$tag	= 'm';
			$text	= $short_url;
		break;

		case MAGIC_URL_WWW:
			$tag	= 'w';
			$url	= 'http://' . $url;
			$text	= $short_url;
		break;

		case MAGIC_URL_EMAIL:
			$tag	= 'e';
			$text	= $short_url;
			$url	= 'mailto:' . $url;
		break;
	}

	$url	= htmlspecialchars($url);
	$text	= htmlspecialchars($text);
	$append	= htmlspecialchars($append);

	$html	= "$whitespace<!-- $tag --><a$class href=\"$url\" target=\"_blank\">$text</a><!-- $tag -->$append";

	return $html;
}
/**
* This function returns a regular expression pattern for commonly used expressions
* Use with / as delimiter for email mode and # for url modes
* mode can be: email|bbcode_htm|url|url_inline|www_url|www_url_inline|relative_url|relative_url_inline|ipv4|ipv6
*/
function string_get_preg_expression($mode){
	switch ($mode){
		case 'email':
			return '[a-z0-9&\'\.\-_\+]+@[a-z0-9\-]+\.([a-z0-9\-]+\.)*[a-z]+';
		break;
		case 'bbcode_htm':
			return array(
				'#<!\-\- e \-\-><a href="mailto:(.*?)">.*?</a><!\-\- e \-\->#',
				'#<!\-\- l \-\-><a (?:class="[\w-]+" )?href="(.*?)(?:(&amp;|\?)sid=[0-9a-f]{32})?">.*?</a><!\-\- l \-\->#',
				'#<!\-\- ([mw]) \-\-><a (?:class="[\w-]+" )?href="(.*?)">.*?</a><!\-\- \1 \-\->#',
				'#<!\-\- s(.*?) \-\-><img src="\{SMILIES_PATH\}\/.*? \/><!\-\- s\1 \-\->#',
				'#<!\-\- .*? \-\->#s',
				'#<.*?>#s',
			);
		break;
		// Whoa these look impressive!
		// The code to generate the following two regular expressions which match valid IPv4/IPv6 addresses
		// can be found in the develop directory
		case 'ipv4':
			return '#^(?:(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])\.){3}(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])$#';
		break;
		case 'ipv6':
			return '#^(?:(?:(?:[\dA-F]{1,4}:){6}(?:[\dA-F]{1,4}:[\dA-F]{1,4}|(?:(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])\.){3}(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])))|(?:::(?:[\dA-F]{1,4}:){5}(?:[\dA-F]{1,4}:[\dA-F]{1,4}|(?:(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])\.){3}(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])))|(?:(?:[\dA-F]{1,4}:):(?:[\dA-F]{1,4}:){4}(?:[\dA-F]{1,4}:[\dA-F]{1,4}|(?:(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])\.){3}(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])))|(?:(?:[\dA-F]{1,4}:){1,2}:(?:[\dA-F]{1,4}:){3}(?:[\dA-F]{1,4}:[\dA-F]{1,4}|(?:(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])\.){3}(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])))|(?:(?:[\dA-F]{1,4}:){1,3}:(?:[\dA-F]{1,4}:){2}(?:[\dA-F]{1,4}:[\dA-F]{1,4}|(?:(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])\.){3}(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])))|(?:(?:[\dA-F]{1,4}:){1,4}:(?:[\dA-F]{1,4}:)(?:[\dA-F]{1,4}:[\dA-F]{1,4}|(?:(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])\.){3}(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])))|(?:(?:[\dA-F]{1,4}:){1,5}:(?:[\dA-F]{1,4}:[\dA-F]{1,4}|(?:(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])\.){3}(?:\d{1,2}|1\d\d|2[0-4]\d|25[0-5])))|(?:(?:[\dA-F]{1,4}:){1,6}:[\dA-F]{1,4})|(?:(?:[\dA-F]{1,4}:){1,7}:))$#i';
		break;
		case 'url':
		case 'url_inline':
			$inline = ($mode == 'url') ? ')' : '';
			$scheme = ($mode == 'url') ? '[a-z\d+\-.]' : '[a-z\d+]'; // avoid automatic parsing of "word" in "last word.http://..."
			// generated with regex generation file in the develop folder
			return "[a-z]$scheme*:/{2}(?:(?:[a-z0-9\-._~!$&'($inline*+,;=:@|]+|%[\dA-F]{2})+|[0-9.]+|\[[a-z0-9.]+:[a-z0-9.]+:[a-z0-9.:]+\])(?::\d*)?(?:/(?:[a-z0-9\-._~!$&'($inline*+,;=:@|]+|%[\dA-F]{2})*)*(?:\?(?:[a-z0-9\-._~!$&'($inline*+,;=:@/?|]+|%[\dA-F]{2})*)?(?:\#(?:[a-z0-9\-._~!$&'($inline*+,;=:@/?|]+|%[\dA-F]{2})*)?";
		break;
		case 'www_url':
		case 'www_url_inline':
			$inline = ($mode == 'www_url') ? ')' : '';
			return "www\.(?:[a-z0-9\-._~!$&'($inline*+,;=:@|]+|%[\dA-F]{2})+(?::\d*)?(?:/(?:[a-z0-9\-._~!$&'($inline*+,;=:@|]+|%[\dA-F]{2})*)*(?:\?(?:[a-z0-9\-._~!$&'($inline*+,;=:@/?|]+|%[\dA-F]{2})*)?(?:\#(?:[a-z0-9\-._~!$&'($inline*+,;=:@/?|]+|%[\dA-F]{2})*)?";
		break;

		case 'relative_url':
		case 'relative_url_inline':
			$inline = ($mode == 'relative_url') ? ')' : '';
			return "(?:[a-z0-9\-._~!$&'($inline*+,;=:@|]+|%[\dA-F]{2})*(?:/(?:[a-z0-9\-._~!$&'($inline*+,;=:@|]+|%[\dA-F]{2})*)*(?:\?(?:[a-z0-9\-._~!$&'($inline*+,;=:@/?|]+|%[\dA-F]{2})*)?(?:\#(?:[a-z0-9\-._~!$&'($inline*+,;=:@/?|]+|%[\dA-F]{2})*)?";
		break;
	}
	return '';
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
/**
* Creates page slugs
*/
function string_create_slug( $keywords=array() ){
	$_keywords = '';
	$keywords = array_unique($keywords);
	foreach( $keywords as $_keyword ){
		if( !empty($_keyword) )
		{
			$_keyword = strtolower( $_keyword );
			$_keywords .= str_replace( ' ','-',$_keyword ).'-';
		}
	}	
	$_keywords = ereg_replace("[^A-Za-z0-9\-]", "", $_keywords );
	return substr( $_keywords,0,strlen($_keywords)-1 );
}
/**
* @ignore
* Numbers related functions
*/
/**
* Convert bytes to KB, MB and GB
* @author (php at wormss dot net)
* @return int Size in readable format
* @param int Size in bytes
* @param int Round format
*/
function numbers_byte_size($size,$round=0){ 
    $sizes = array(' B', ' kB', ' MB', ' GB');
    for ($i=0; $size > 1024 && $i < count($sizes) - 1; $i++) $size /= 1024; 
    return round($size,$round).$sizes[$i];
}
/*
* Returns money format
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return float Number in money format
* @param float Number to format
* @param string Money sign
* @param int How many cents to round
* @param string Thousand separator
* @param string Cents separator
*/
function numbers_money_format($cost,$sign='$',$pos='left',$decimal=2,$thousand=',',$cents='.'){
	
	/*defaults*/
	$sign		= empty($sign)?'$':$sign;
	$pos 		= empty($pos)?'left':$pos;
	$decimal 	= empty($decimal)?2:$decimal;
	$thousand	= empty($thousand)?',':$thousand;
	$cents	= empty($cents)?'.':$cents;
	
	/**/
	$money = number_format($cost,$decimal,$thousand,$cents) ;

	if ( $pos == 'left' ){
		$money = "$sign $money";
	}else{
		$money = "$money $sign";
	}
	return $money;
}
/**
* Formats a phone number
*
* @param
* @return
*/
function numbers_phone_format( $phone ){	
	return $phone;	
	$phone = preg_replace("/[^0-9]/", "", $phone);
	if(strlen($phone) == 7)
		return preg_replace("/([0-9]{3})([0-9]{4})/", "$1-$2", $phone);
	elseif(strlen($phone) == 10)
		return preg_replace("/([0-9]{3})([0-9]{3})([0-9]{4})/", "($1) $2-$3", $phone);
	else
		return $phone;
}
/**
* Returns a percentage value
*
* @param
* @return
*/
function numbers_get_percentage( $_actual_value=0, $_max_value=100 ){	
	$_value = ( $_actual_value * 100 ) / $_max_value;	
	return round( $_value );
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
	}elseif( $mode=='dump'){
		$file = 'dump.log';
	}
	if( !$file )
		return false;

	if( $mode=='dump' ){
		if ( $fp = @fopen(REAL_PATH.'/logs/'.$file, 'a') ){
			$data = @implode('::',$varDump).';'.@implode('::',$vars)."\n";
			fwrite($fp, $data);
			fclose($fp);
		}	
	}else{
		if ( $fp = @fopen(REAL_PATH.'/logs/'.$file, 'a') ){
			$data = date('Y-m-d h:i:s a').';'.$message.';'.@implode('::',$varDump).';'.@implode('::',$vars)."\n";
			fwrite($fp, $data);
			fclose($fp);
		}
	}
	return true;
}
/**
* @ignore
* System related functions
*/
/*
* Unloads cache and closes database
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return bool void
*/
function system_garbage_collection(){
	global $cache,$DB,$Session;
	#Unload cache, must be done before the DB connection if closed
	if (!empty($cache)){
		$cache->unload();
	}
	#Close DB connection.
	if (!empty($DB)){
		//$DB->close();
	}
	#
	//$Session->ClearMessage();
}
/**
* Error and Message handler, could be called with trigger_error
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return mixed false if the function could not handle the error
*/
function system_error_handler($errno,$label_message,$debug_file,$debug_line){
	include('functions.error.php');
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
function system_browser_version( $return_browser=true ){	
	$browser = new Browser();	
	return $browser->getBrowser();
}
/**
* Add a link
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return string HTML ref
*/
function system_add_link($module,$action,$params='',$page='index.php'){
	if( $page==='index.php' )
		$link = http_site_url(false,true).'?module='.$module.'&do='.$action.''.$params;
	else
		$link = http_site_url(false,false).'/'.$page.'?module='.$module.'&do='.$action.''.$params;
	return $link;
}
/**
* Build a minimal, redacted snapshot for audit description.
* @return array
*/
function system_audit_snapshot($vars=array(), $session=array()){
	$varsAllowlist = array(
		'module','do','action','id','request_method','redirect_module','redirect_do','message'
	);
	$sessionAllowlist = array(
		'U_USER_ID','U_GROUP_ID','U_LOGIN_METHOD','user_id','group_id'
	);

	return array(
		'vars' => system_audit_extract_allowlist($vars, $varsAllowlist),
		'session' => system_audit_extract_allowlist($session, $sessionAllowlist)
	);
}
/**
* Keep only allowlisted keys and recursively redact known sensitive keys.
* @return array
*/
function system_audit_extract_allowlist($source, $allowlist){
	$result = array();
	if( !is_array($source) ){
		return $result;
	}
	foreach($allowlist as $key){
		if( !array_key_exists($key, $source) ){
			continue;
		}
		$result[$key] = system_audit_redact_value($key, $source[$key]);
	}
	return $result;
}
/**
* Redact sensitive values in nested data structures.
* @return mixed
*/
function system_audit_redact_value($key, $value){
	if( preg_match('/(pass(word)?|token|secret|api[_-]?key|auth|csrf|cookie|session|phpsessid|fingerprint|email|phone)/i', (string)$key) ){
		return '[REDACTED]';
	}
	if( is_array($value) ){
		$clean = array();
		foreach($value as $childKey => $childValue){
			$clean[$childKey] = system_audit_redact_value($childKey, $childValue);
		}
		return $clean;
	}
	if( is_string($value) && strlen($value) > 250 ){
		return substr($value, 0, 250).'...';
	}
	return $value;
}
/**
* Mask IP address for audit storage while preserving coarse troubleshooting value.
* @return string
*/
function system_audit_mask_ip($ip){
	$ip = trim((string)$ip);
	if( $ip === '' ){
		return '';
	}
	if( filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ){
		$parts = explode('.', $ip);
		$parts[3] = '0';
		return implode('.', $parts);
	}
	if( filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ){
		$packed = @inet_pton($ip);
		if( $packed === false ){
			return '[MASKED]';
		}
		$bytes = unpack('C*', $packed);
		for( $i=9; $i<=16; $i++ ){
			$bytes[$i] = 0;
		}
		$masked = '';
		foreach($bytes as $byte){
			$masked .= chr($byte);
		}
		return inet_ntop($masked);
	}
	return '[MASKED]';
}
/**
* Hash session ID so events remain correlatable without storing raw token.
* @return string
*/
function system_audit_hash_session_id($sessionId){
	$sessionId = trim((string)$sessionId);
	if( $sessionId === '' ){
		return '';
	}
	return substr(hash('sha256', $sessionId), 0, 32);
}
/**
* Set audit table using user defined function
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return bool
*/
function system_set_audit($_brief,$_keywords=array()){
	global $DB_SECURE,$DB_old,$vars;
	#
	$keywords = !is_array( $_keywords )?array($_keywords):$_keywords;
	if( function_exists( 'app_system_audit' ) )
		app_system_audit( (string)$_brief, $_keywords );
	#
	$_export = system_audit_snapshot($vars, $_SESSION);
	$sql_ary = array(				
		'user_id'			=> (int)$_SESSION['U_USER_ID'],
		'session_id'	=> system_audit_hash_session_id((string)session_id()),
		'action'			=> (string)$_brief,		
		'ip_address'	=> system_audit_mask_ip((string)( http_get_var('IP_ADDRESS') )),
		'browser'			=> (string)system_browser_version(),
		'keywords'		=> (string)implode(';',$keywords),
		'date_added'	=> date('Y-m-d H:i:s'),
		'module'			=> http_get_var('module'),
		'description'	=> var_export( $_export,true )
	);
	// Insert
	$insertQuery = $DB_old->sql_build_array_secure('INSERT', DB_TBL_AUDIT, $sql_ary);
	$DB_SECURE->query(
		$insertQuery['query'],
		$insertQuery['queryParams'],
		$insertQuery['queryParamsType']
	);
	return true;
}
/**
* Get users preferences
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @param int User ID
* @return string
*/
function system_users_preferences($userId){
	if( function_exists( app_users_get_preferences ) ){
		return app_users_get_preferences((int)$userId);
	}
}
/**
* Check page permission
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return 
*/
function system_permissions_check( $mode='die',$_module='' ){
	if( function_exists( app_system_permissions_check ) ){
		return app_system_permissions_check( $mode,$_module );
	}else{
		trigger_error("Sorry, You have no access to this page.", E_USER_ERROR);	
	}
	exit();
}
/**
*
*/
function system_export_file_types( $module ){
	$_excel = $_pdf = $_csv = $_xml = false;
	if( empty( $module ) ) return array();
	#Check if file exists
	if( !is_file( 'modules/export_extensions/class.export.'.strtolower( $module ).'.php' ) ){
		return array();
	}	
	#Load extension	(php file)
	require('modules/export_extensions/class.export.main.php');
	require('modules/export_extensions/class.export.'.strtolower( $module ).'.php');
	$Extension = new Extension;
	$types = str_split( $Extension->_file_types );
	#
	$_excel = (bool)$types[0];
	$_pdf = (bool)$types[1];
	$_csv = (bool)$types[2];
	$_xml = (bool)$types[3];
	#	
	$Extension = null;
	#
	return array( $_excel,$_pdf,$_csv,$_xml );
}
/**
* Cleans cache file system
* 
* @param Clean type [sql]
* @param array Objects to destroy
* @return bool
*/
function system_cache_clean( $type='sql',$clean=array() ){
	global $cache;	
	if( !class_exists( 'cache' ) || !$cache ) return false;
	foreach( $clean as $destroy ){
		$cache->destroy( $type, $destroy );	
	}
	return true;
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
function sql_quick_search( $terms,$fields,$explode=',' ){
	global $vars;
	#
	$terms = urldecode( trim($terms) );
	#
	if( function_exists( 'app_sql_quick_search') ){
		return app_sql_quick_search( $terms,$fields,$explode );
	}	
	$query = false;
	$queries = explode($explode,$terms);
	if( !empty($terms) && sizeof($fields) ){		
		foreach( $fields as $field ){			
			foreach ( $queries as $terms ){
				$terms=trim($terms);
				if( !empty($terms) )
					$query .= $field."='".trim($terms)."' OR ";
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
 * Gets the order variable
 * 
 * @author	Alexander Guevara (Alexander.Guevara@telus.com) 
 */
function sql_get_order( $default,$columns=array(),$condition='',$order=false ){
	$sql_sort = '';
	#
	if ( preg_match( '/[0-9]+/',$condition,$regs ) ) {
		$lc_field = $regs[0];
	}	
	if ( preg_match( '/[a-zA-Z]+/',$condition,$regs ) ) {
		$lc_order = $regs[0];
	}
	# Order is empty? check for default
	if( empty( $lc_order ) ){
		$lc_order = (!$order)?'':$order;
	}
	#
	$lc_column = $columns[(int)$lc_field];	
	if( $lc_column )
		$sql_sort = $lc_column.' '.$lc_order;
	else
		$sql_sort = $default.' '.$lc_order;
	return $sql_sort;
}
/**
* SQL get variables
*/
function sql_get_variables( $sql_where='',$sql_group='',$sql_sort = '',$sql_limit = SQL_LIMIT_TOTAL,$sql_offset = SQL_LIMIT_OFFSET ){
	if( function_exists( 'app_sql_get_variables' ) ){
		return app_get_variables( $sql_where,$sql_group,$sql_sort,$sql_limit,$sql_offset );
	}
	return array( $sql_where,$sql_group,$sql_sort,$sql_limit,$sql_offset );
}
/**
* SQL rebuild cache files
*
* Tables array
*/
function sql_rebuild_tables( $_tables ){
	global $cache;			
	if( !is_array( $_tables ) ) return false;
	#Rebuild Cache
	system_cache_clean( 'sql',$_tables );
	return true;
}
/**
*
*/
function sql_total_records( $_field,$_table,$_sql_where,$_sql_group ){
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
* Suggest word using php spell functions
* Enable or disable it in the configuration table
*/
function search_suggest_words( $_keyword ){
	
	$_suggest = false;
	if ( !(bool)config_load('use_php_spell') ) return array( $_keyword, $_suggest );
	# Split the search string by spaces
	$keywords_single = explode(' ', $_keyword);
	# Get the number of words they are searching by
	$sizeof_keywords_single = sizeof($keywords_single);
	$pspell_link = pspell_new("en");
	$keywords_single_replacement = array(); //Create the replacement array
	for($i = 0; $i < $sizeof_keywords_single; $i++) { //Loop through the words
		# Check if the word is correctly spelt
		if (!pspell_check($pspell_link, $keywords_single[$i])) {
			$keywords_misspell = true;
			# Get the suggestions from Pspell
			$suggestions = pspell_suggest($pspell_link, $keywords_single[$i]);
			# Take the first result (Pspell sorts the result)
			$keywords_single_replacement[$i] = $suggestions[0];
		} else {
			# Set the replacement word back to the original word
			$keywords_single_replacement[$i] = $keywords_single[$i];
		}
	}
	$keywords_phrase = true;
	/*
	 * The following code replaces the words with the corrected words above.
	 */
	if( (bool)$keywords_misspell ){
		$_suggest = true;
		$keywords_replacement = stripslashes($_keyword);
		for ($i = 0; $i < $sizeof_keywords_single; $i++) {
			$keywords_replacement = preg_replace(
					sprintf('#(?!&lt;.*?)(%s)(?![^&lt;&gt;]*?&gt;)#i',
					preg_quote($keywords_single[$i])),
					$keywords_single_replacement[$i],
					$keywords_replacement);
		}
	}
	# You can now print the Did You Mean $keywords_replacement...
	if( !empty($keywords_replacement) )
		return array( $keywords_replacement , $_suggest );
	else
		return array( $_keyword , $_suggest );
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
* Creates keywrods for database text field (fulltext)
*/
function db_create_keywords( $keywords,$min_length=3 ){
	$_keywords = '';
	foreach( $keywords as $_keyword ){		
		# We want the string to be literal as received
		if( substr( $_keyword,0,1 ) === '%' ){
			$_keyword = array( str_replace( '%','',$_keyword ));
		}else{			
			$_keyword = preg_split( "/[\s,]+/",$_keyword );
		}
		#
		foreach( $_keyword as $_new_keyword ){
			if( strlen($_new_keyword )>$min_length )
				$_keywords .= strtolower( $_new_keyword ).' ';
		}
	}		
	return trim( $_keywords );
}
?>