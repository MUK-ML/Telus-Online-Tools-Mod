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
* Returns true if the given IPv4 address falls within the given CIDR range.
*
* @param string $ip
* @param string $cidr
* @return bool
*/
function http_ip_in_cidr($ip, $cidr){
	if( strpos($cidr, '/') === false ){
		return $ip === $cidr;
	}
	list($subnet, $bits) = explode('/', $cidr, 2);
	$ipLong     = ip2long($ip);
	$subnetLong = ip2long($subnet);
	if( $ipLong === false || $subnetLong === false ){
		return false;
	}
	$mask = (int)$bits >= 32 ? -1 : ~((1 << (32 - (int)$bits)) - 1);
	return ($ipLong & $mask) === ($subnetLong & $mask);
}

/**
* Returns true when source IP looks like an internal/trusted proxy hop.
* Recognises RFC-1918 private ranges and known GCP Load Balancer CIDR blocks.
*
* @param string $ip
* @return bool
*/
function http_is_internal_proxy_ip($ip){
	if( empty($ip) || !filter_var($ip, FILTER_VALIDATE_IP) ){
		return false;
	}

	// Private / reserved ranges (RFC1918, loopback, link-local, etc.)
	if( !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) ){
		return true;
	}

	// Google Cloud Load Balancer forwarding ranges.
	// See: https://cloud.google.com/load-balancing/docs/https#source-ranges
	// Also includes GKE Gateway (infra-ns/external-http) frontend range — each
	// environment has its own IP within 34.49.0.0/16.
	static $gcpProxyRanges = [
		'35.191.0.0/16',
		'130.211.0.0/22',
		'34.49.0.0/16',  // GKE Gateway frontend IPs (all environments)
	];
	foreach( $gcpProxyRanges as $cidr ){
		if( http_ip_in_cidr($ip, $cidr) ){
			return true;
		}
	}

	return false;
}

/**
* Extract best-effort client IP from forwarded headers.
*
* @param array $_server
* @param string $legacyXff
* @return string|false
*/
function http_extract_forwarded_client_ip($_server=array(), $legacyXff=''){
	$xff = '';
	if( !empty($_server['HTTP_X_FORWARDED_FOR']) ){
		$xff = $_server['HTTP_X_FORWARDED_FOR'];
	}else if( !empty($legacyXff) ){
		$xff = $legacyXff;
	}

	if( !empty($xff) ){
		// Traverse right-to-left: GCP GCLB appends the real client IP as the
		// rightmost entry. The first non-trusted IP from the right is the real
		// client — anything to its left is client-supplied and spoofable.
		$ips = array_reverse( array_map('trim', explode(',', $xff)) );
		foreach( $ips as $ip ){
			if( filter_var($ip, FILTER_VALIDATE_IP) && !http_is_internal_proxy_ip($ip) ){
				return $ip;
			}
		}
		// Fallback: all IPs were trusted/internal — return rightmost valid IP.
		foreach( $ips as $ip ){
			if( filter_var($ip, FILTER_VALIDATE_IP) ){
				return $ip;
			}
		}
	}

	if( !empty($_server['HTTP_X_REAL_IP']) && filter_var($_server['HTTP_X_REAL_IP'], FILTER_VALIDATE_IP) ){
		return trim($_server['HTTP_X_REAL_IP']);
	}

	return false;
}
/**
* Handles POST and GET HTTP data
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @return array Values of each parsed data
*/
function http_parse_incoming(){
	global $_GET , $_POST , $HTTP_GET_VARS, $HTTP_POST_VARS, $HTTP_CLIENT_IP, $REQUEST_METHOD, $REMOTE_ADDR, $HTTP_PROXY_USER, $HTTP_X_FORWARDED_FOR;

	$return = array();
	if( is_array($_GET) ){		
		foreach ($_GET as $k => $v) {
		//while( list($k, $v) = each($_GET) ){
			if ( $k == 'INFO' ) continue;

			if( is_array($_GET[$k]) ){
				while( list($k2, $v2) = each($_GET[$k]) ){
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
				foreach($_POST[$k] AS $k2 => $v2) {
				//while( list($k2, $v2) = each($_POST[$k]) ){
					$return[$k][ string_clean_key($k2) ] = string_clean_value($v2);
				}
			}else{
				$return[$k] = string_clean_value($v);
			}
		}
	}
	$_remoteAddr = !empty($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : $REMOTE_ADDR;
	$_clientIp = $_remoteAddr;

	if( http_is_internal_proxy_ip($_remoteAddr) ){
		$_forwardedIp = http_extract_forwarded_client_ip($_SERVER, $HTTP_X_FORWARDED_FOR);
		if( $_forwardedIp ){
			$_clientIp = $_forwardedIp;
		}
	}

	if( empty($_clientIp) ){
		$addrs = array();
		$addrs[] = $_SERVER['REMOTE_ADDR'];
		$addrs[] = $HTTP_PROXY_USER;
		$addrs[] = $REMOTE_ADDR;
		$_clientIp = string_select_var( $addrs );
	}

	$return['IP_ADDRESS'] = $_clientIp;
	$return['request_method'] = ( $_SERVER['REQUEST_METHOD'] != "" ) ? strtolower($_SERVER['REQUEST_METHOD']) : strtolower($REQUEST_METHOD);
	return $return;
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
			$_link = http_site_url(false,true).'?module='.$_module;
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
	$url = $prefix.(_Q_VAR_MODULE).'='.$module.'&'.(_Q_VAR_ACTION).'='.$action;	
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
	if (strpos($script_name, '/single_login') !== 0) {
    $script_name = '/single_login' . $script_name;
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
			setcookie($cookieName."[$k]",$v,$timeDelete,"","",true,true);
		}
		foreach( $cookies as $k=>$v ){
			setcookie($cookieName."[$k]",$v,$timeCreate,"","",true,true);
		}
	}else{
		$time = ($type=='create')?$timeCreate:$timeDelete;
		foreach( $cookies as $k=>$v ){
			setcookie($cookieName."[$k]",$v,$time,"","",true,true);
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
  setcookie($cookieName."[$cookie]",$value,$time,"","",true,true);
  return true;
}
/**
*
*/
function http_json_return($status, $message, $extra=array(), $_output=true, $_force_array=false ){
	global $DB_SECURE;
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
		$_return['debug_sql'] = string_remove_breaks($DB_SECURE->getError());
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

	// 
	$day  = strtok( $date , "/") ;
	$month= strtok( "/") ;
	$year = strtok("") ;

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
function config_load($field, $_cache = 0) {
	global $DB_SECURE, $config;
	
	if ($field == 'all') {
		$query = "SELECT configname, configvalue FROM " . DB_TBL_CONFIGURATION;
		
		$result = $DB_SECURE->query($query);
		$rows = $result->findAll();
		
		foreach ($rows as $r) {
			$config[$r['configname']] = string_unclean_value($r['configvalue']);
		}
		
		return $config;
	} else {
		$query = "SELECT configvalue FROM " . DB_TBL_CONFIGURATION . " WHERE configname = ?";
		
		$params = [$field];
		$paramTypes = "s";
		
		$result = $DB_SECURE->query($query, $params, $paramTypes);
		$row = $result->findOne();
		
		return $row ? $row['configvalue'] : false;
	}
}
/**
* Set config value. Creates missing config entry.
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return array void
* @param string Configuration field to set
* @param string Configuration value to set
*/
function config_set($configField, $configValue) {
	global $DB_SECURE, $DB_old, $config;

	// Check if configuration field really exists
	$query = "SELECT configname FROM " . DB_TBL_CONFIGURATION . " WHERE configname = ?";
	$params = [$configField];
	$paramTypes = "s";

	$result = $DB_SECURE->query($query, $params, $paramTypes);
	$fetch = $result->findOne();

	// Update existing configuration
	$updateQuery = "UPDATE " . DB_TBL_CONFIGURATION . " SET configvalue = ? WHERE configname = ?";
	$updateParams = [$configValue, $configField];
	$updateParamTypes = "ss";

	$result = $DB_SECURE->query($updateQuery, $updateParams, $updateParamTypes);

	// If no rows affected and the field didn't exist, insert new configuration
	if ($result->getAffectedRows() == 0 && !$fetch) {
		$insert = [
			'configname' => $configField,
			'configvalue' => $configValue,
		];

		$build_insert_result = $DB_old->sql_build_array_secure('INSERT', DB_TBL_CONFIGURATION, $insert);

		$DB_SECURE->query(
			$build_insert_result['query'],
			$build_insert_result['queryParams'],
			$build_insert_result['queryParamsType']
		);

		log_save('debug', 'Configuration field created', [$configField, $configValue]);
	}

	log_save('debug', 'Configuration field changed', [$configField, $configValue]);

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
* @ignore
* Numbers related functions
*/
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
* Set audit table using user defined function
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return bool
*/
function system_set_audit($_brief,$_keywords=array()){
	global $DB_SECURE,$DB_old,$vars;
	#
	$keywords = !is_array( $keywords )?array($keywords):$keywords;	
	if( function_exists( 'app_system_audit' ) )
		app_system_audit( (string)$_brief, $_keywords );
	#
	$_is_sensitive_key = static function($key){
		if (!is_string($key)) {
			return false;
		}

		$key = strtolower(trim($key));
		$sensitive_keys = array(
			'passwd',
			'password',
			'secretword',
			'oldpass',
			'newpass',
			'retypepass',
			'token',
			'csrf_token',
			'access_token',
			'authorization',
			'http_authorization',
			'client_secret',
			'db_password',
			'aws_ses_secret_key',
			'fingerprint',
			'u_user_email',
			'user_email',
			'email'
		);

		if (in_array($key, $sensitive_keys, true)) {
			return true;
		}

		return (bool)preg_match('/(^|_)(pass|password|secret|tokens?|authorization)(_|$)/i', $key);
	};

	$_normalize_audit_value = static function($value) {
		if (!is_string($value)) {
			return $value;
		}

		// Decode any valid entities first.
		$value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

		// Normalize common malformed entities that may miss the trailing semicolon.
		$value = preg_replace('/&#0*39;?/i', "'", $value);
		$value = preg_replace('/&quot;?/i', '"', $value);
		$value = preg_replace('/&gt;?/i', '>', $value);
		$value = preg_replace('/&lt;?/i', '<', $value);

		return $value;
	};

	$_redact_payload = null;
	$_redact_payload = static function($payload) use (&$_redact_payload, $_is_sensitive_key, $_normalize_audit_value) {
		if (!is_array($payload)) {
			return $payload;
		}

		$_safe = array();
		foreach ($payload as $key => $value) {
			if ($_is_sensitive_key($key)) {
				$_safe[$key] = '[REDACTED]';
				continue;
			}

			$_safe[$key] = is_array($value) ? $_redact_payload($value) : $_normalize_audit_value($value);
		}

		return $_safe;
	};

	$_format_audit_description = null;
	$_format_audit_description = static function($payload, $indent = 0) use (&$_format_audit_description, $_normalize_audit_value) {
		$pad = str_repeat('  ', (int)$indent);
		$lines = array();

		if (!is_array($payload)) {
			if (is_bool($payload)) {
				return $payload ? 'true' : 'false';
			}
			if ($payload === null) {
				return 'null';
			}
			return (string)$_normalize_audit_value($payload);
		}

		foreach ($payload as $key => $value) {
			$key = (string)$key;
			if (is_array($value)) {
				$lines[] = $pad . $key . ':';
				$lines[] = $_format_audit_description($value, $indent + 1);
				continue;
			}

			if (is_bool($value)) {
				$value = $value ? 'true' : 'false';
			} elseif ($value === null) {
				$value = 'null';
			} else {
				$value = (string)$_normalize_audit_value($value);
			}

			$lines[] = $pad . $key . ': ' . $value;
		}

		return implode("\n", $lines);
	};

	$_export = $_redact_payload(array_merge($vars,$_SESSION));	
	$_description = $_format_audit_description($_export);
	$sql_ary = array(				
		'user_id'			=> (int)$_SESSION['U_USER_ID'],
		'session_id'	=> (string)session_id(),
		'action'			=> (string)$_brief,		
		'ip_address'	=> (string)( http_get_var('IP_ADDRESS') ),
		'browser'			=> (string)system_browser_version(),
		'keywords'		=> (string)implode(';',$_keywords),
		'date_added'	=> date('Y-m-d H:i:s'),
		'module'			=> http_get_var('module'),
		'description'	=> $_description
	);
	// Insert
	$build_insert_result = $DB_old->sql_build_array_secure('INSERT', DB_TBL_AUDIT, $sql_ary);

	$DB_SECURE->query(
		$build_insert_result['query'],
		$build_insert_result['queryParams'],
		$build_insert_result['queryParamsType']
	);
	return true;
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
?>