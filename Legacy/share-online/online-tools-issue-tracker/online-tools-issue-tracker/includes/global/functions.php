<?php
/**
* $Id: functions.php 256 2021-10-07 20:11:42Z x119808 $
* General functions
*
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Functions
* @subpackage	System Functions
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );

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
	$input = strip_tags($input,'<br>');
	$input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
	
	return $input;
}
/**
* @ignore
* HTTP related functions
*/
/**
* Handles POST and GET HTTP data
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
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
				foreach($_POST[$k] as $k2 => $v2) {
				//while( list($k2, $v2) = each($_POST[$k]) ){
					$return[$k][ string_clean_key($k2) ] = string_clean_value($v2);
				}
			}else{
				$return[$k] = string_clean_value($v);
			}
		}
	}

	$addrs = array();

	foreach( array_reverse( explode( ',', (string)$HTTP_X_FORWARDED_FOR ) ) as $x_f ){
		$x_f = trim($x_f);

		if ( preg_match( '/^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}$/', $x_f ) ){
			$addrs[] = $x_f;
		}
	}

	$addrs[] = $_SERVER['REMOTE_ADDR'];
	$addrs[] = $HTTP_PROXY_USER;
	$addrs[] = $REMOTE_ADDR;

	$return['IP_ADDRESS'] = string_select_var( $addrs );
	$return['IP_ADDRESS'] = preg_replace( "/^([0-9]{1,3})\.([0-9]{1,3})\.([0-9]{1,3})\.([0-9]{1,3})/", "\\1.\\2.\\3.\\4", $return['IP_ADDRESS'] );
	$return['request_method'] = ( $_SERVER['REQUEST_METHOD'] != "" ) ? strtolower($_SERVER['REQUEST_METHOD']) : strtolower($REQUEST_METHOD);

	return $return;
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
	global $config,$project_path;
	
	$server_name = (!empty($_SERVER['SERVER_NAME'])) ? $_SERVER['SERVER_NAME'] : getenv('SERVER_NAME');
	$server_port = (int) 443;  // (!empty($_SERVER['SERVER_PORT'])) ? (int) $_SERVER['SERVER_PORT'] : (int) getenv('SERVER_PORT');

	// Forcing server vars is the only way to specify/override the protocol
	if ((isset($config['force_server_vars']) AND $config['force_server_vars']) || !$server_name)
	{
		$server_protocol = ($config['server_protocol']) ? $config['server_protocol'] : (($config['cookie_secure']) ? 'https://' : 'http://');
		$server_name = $config['server_name'];
		$server_port = (int) $config['server_port'];
		$script_path = $config['script_path'];

		$url = $server_protocol . $server_name;
	}
	else
	{
		
		// Do not rely on cookie_secure, users seem to think that it means a secured cookie instead of an encrypted connection
		$cookie_secure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on') ? 1 : 0;
		// $url = (($cookie_secure) ? 'https://' : 'http://') . $server_name;
		$url = 'https://' . $server_name;
		
		$script_path = config_load('site_path');
	}

	if ($server_port && (((isset($config['cookie_secure']) AND $config['cookie_secure']) && $server_port <> 443) || ( (!isset($config['cookie_secure']) OR !$config['cookie_secure']) && $server_port <> 80)))
	{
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
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @param string $root_path current root path (root_path)
*/
function http_extract_current_page($root_path){
	$page_array = array();

	// First of all, get the request uri...
	$script_name = (!empty($_SERVER['PHP_SELF'])) ? $_SERVER['PHP_SELF'] : getenv('PHP_SELF');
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
function http_get_cookie( $cookie ){
	$cookieName = config_load('cookie_name');
  return $_COOKIE[$cookieName][$cookie];
}
/**
 *Set an specific cookie
 * @author		Alexander Guevara (Alexander.Guevara@telus.com)
 * @param string Cookie variable
 * @return string Cookie value
 */
function http_set_cookie( $cookie,$value ){
	$time = 120 * 60 * 24 * 30 + time();
	$cookieName = config_load('cookie_name');
  setcookie($cookieName."[$cookie]",$value,$time,"","",true,true);
  return true;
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

	if ( $message ) {
		if (session_status() === PHP_SESSION_NONE) {
			session_start();
		}
		$_SESSION['lastMessage'] = $message;
		session_write_close();
	}
	
	@header("Location: $page");	
	exit();
}
/**
* @ignore
* Date related functions
*/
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
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Date with specified format
* @param int Date in timestamp format
* @param string Desired format (see database configuration table for available formats)
*/
function date_human_readable($date,$format=''){
	
	$format = (empty($format))?'date_format_normal':$format;

	if (!$date)	return 0;

	//$offset = (3600 * config_load('date_gmt'));
	//$date = @gmdate(config_load($format),($date + $offset) );

	$date = date(config_load($format),($date) );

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
function telus_date_diff( $from,$to,$type='days' ){
	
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
	$from = mktime(0, 0, 0, (int)$dateFrom[1],(int)$dateFrom[0],(int)$dateFrom[2]);
	
	$dateTo = explode('-',$to);
	$to = mktime(23, 59, 59, (int)$dateTo[1],(int)$dateTo[0],(int)$dateTo[2]);
	
	return array($from,$to);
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
function config_load( $field ){
	global $DB,$configLoaded,$config;
	
	if ( $configLoaded ){
		//log_save( 'debug','Config already loaded',array($field) );
		return $config[$field];	
	}	
	//
	if( !defined(TBL_CONFIGURATION) ){
		@define(TBL_CONFIGURATION,'configuration');
	}
	if ( $field == 'all' ){
		$q = $DB->query('SELECT configname,configvalue FROM '.TBL_PREFIX.TBL_CONFIGURATION);		
		while ( $r = $q->fetch_assoc() ){
			$config[$r['configname']] = string_unclean_value($r['configvalue']);
		}		
		//log_save( 'debug','All configuration table loaded',array($config) );
		$configLoaded = true;		
		return $config;	
	}else{
		$q = $DB->query('SELECT configvalue FROM '.TBL_PREFIX.TBL_CONFIGURATION." WHERE configname='$field'");
		$config = $q->fetch_assoc();

		//log_save( 'debug','Configuration field loaded',array($field) );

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
	global $DB, $DB_old, $cache, $config;
	//
	if( !defined(TBL_CONFIGURATION) ){
		@define(TBL_CONFIGURATION,'configuration');
	}
	
	$myValue = config_load($configField);
	
	$DB->query(
		"UPDATE ".TBL_PREFIX."configuration
		SET configvalue = '" . $DB_old->sql_escape($configValue) . "'
		WHERE configname = '" . $DB_old->sql_escape($configField) . "'"
	);

	if ( !$DB->affected_rows && !isset( $myValue ) ){		
		$insert = array(
			'configname'	=> $configField,
			'configvalue'	=> $configValue,
		);		
		$sql = $DB_old->sql_build_array('INSERT',$insert);
		$DB->query('INSERT INTO '.TBL_PREFIX.'configuration'.$sql);
		log_save( 'debug','Configuration field created',array($configField,$configValue) );
	}
	log_save( 'debug','Configuration field changed',array($configField,$configValue) );

	$config[$configField] = $configField;
	return true;
}
/**
* @ignore
* HTML related functions
*/
/**
* Get pagination for a set of data
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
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

	$from = $currentPage;
	$to   = $resultsPerPage;
	$page = $currentPage;
	$previous = '';
	$next = '';

	if ( ($totalRecords % $to) == 0 ){
		$work['pages'] = $totalRecords / $to;
	}else{
		$number = ($totalRecords / $to);
		$work['pages'] = ceil($number);
	}
	$work['total_page']   = $work['pages'];
	$work['current_page'] = $currentPage > 0 ? ($currentPage / $to) + 1 : 1;
	
	//Previous and Next Icons
	$myPageBack = $currentPage - $resultsPerPage;
	$myPageNext = $currentPage + $resultsPerPage;	
	if( $work['current_page']==1 ){
		// Grey out/disabled
		/*$previous = '<a href="#" class="nav-back nav-opacity" title="">&nbsp;</a>';
		$firstPage = '<a href="#" class="nav-first nav-opacity" title="">&nbsp;</a>';
		$next = '<a href="'.$url.'page='.$myPageNext.'" class="nav-next" title="'.$lang['system_pagination_go_to'].' '.($work['current_page']+1).'">&nbsp;</a>';
		$lastPage = '<a href="'.$url.'page='.(($work['pages']-1)*$resultsPerPage).'" class="nav-end" title="'.$lang['system_pagination_last_page'].'">&nbsp;</a>';*/
		$previous = '<img class="nav-text" src="templates/original/images/nav_previous_disabled.png" border="0" width="16" height="16" onload="fixPNG(this);" />';
		$firstPage = '<img class="nav-text" src="templates/original/images/nav_first_disabled.png" border="0" width="16" height="16" onload="fixPNG(this);" />';
		$next = '<a href="'.$url.'page='.$myPageNext.'" class="nav-next" title="'.$lang['system_pagination_go_to'].' '.($work['current_page']+1).'"><img class="pointer nav-text" src="templates/original/images/nav_next.png" border="0" width="16" height="16" onload="fixPNG(this);" /></a>';
		$lastPage = '<a href="'.$url.'page='.(($work['pages']-1)*$resultsPerPage).'" class="nav-end" title="'.$lang['system_pagination_last_page'].'"><img class="pointer nav-text" src="templates/original/images/nav_last.png" border="0" width="16" height="16" onload="fixPNG(this);" /></a>';
	}else{
		/*$previous = '<a href="'.$url.'page='.$myPageBack.'" class="nav-back" title="'.$lang['system_pagination_go_to'].' '.($work['current_page']-1).'">&nbsp;</a>';
		$next = '<a href="'.$url.'page='.$myPageNext.'" class="nav-next" title="'.$lang['system_pagination_go_to'].' '.($work['current_page']+1).'">&nbsp;</a>';
		$firstPage = '<a href="'.$url.'page=0" class="nav-first" title="'.$lang['system_pagination_first_page'].'">&nbsp;</a>';
		$lastPage = '<a href="'.$url.'page='.(($work['pages']-1)*$resultsPerPage).'" class="nav-end" title="'.$lang['system_pagination_last_page'].'">&nbsp;</a>';*/
		$previous = '<a href="'.$url.'page='.$myPageBack.'" class="nav-back" title="'.$lang['system_pagination_go_to'].' '.($work['current_page']-1).'"><img class="pointer nav-text" src="templates/original/images/nav_previous.png" border="0" width="16" height="16" onload="fixPNG(this);" /></a>';
		$next = '<a href="'.$url.'page='.$myPageNext.'" class="nav-next" title="'.$lang['system_pagination_go_to'].' '.($work['current_page']+1).'"><img class="pointer nav-text" src="templates/original/images/nav_next.png" border="0" width="16" height="16" onload="fixPNG(this);" /></a>';
		$firstPage = '<a href="'.$url.'page=0" class="nav-first" title="'.$lang['system_pagination_first_page'].'"><img class="pointer nav-text" src="templates/original/images/nav_first.png" border="0" width="16" height="16" onload="fixPNG(this);" /></a>';
		$lastPage = '<a href="'.$url.'page='.(($work['pages']-1)*$resultsPerPage).'" class="nav-end" title="'.$lang['system_pagination_last_page'].'"><img class="pointer nav-text" src="templates/original/images/nav_last.png" border="0" width="16" height="16" onload="fixPNG(this);" /></a>';		
	}
	if($work['current_page']==$work['total_page'] ){ 
		/*$next = '<a href="#" class="nav-next nav-opacity" title="">&nbsp;</a>';
		$lastPage = '<a href="#" class="nav-end nav-opacity" title="">&nbsp;</a>';*/		
		$next = '<img class="nav-text" src="templates/original/images/nav_next_disabled.png" border="0" width="16" height="16" onload="fixPNG(this);" />';
		$lastPage = '<img class="nav-text" src="templates/original/images/nav_last_disabled.png" border="0" width="16" height="16" onload="fixPNG(this);" />';
	}
	//
	if ( $work['pages'] > 1){
		for( $i = 0; $i <= $work['pages'] - 1; ++$i ){
			$RealNo = $i * $to;
			$PageNo = $i+1;

			if ($RealNo == $currentPage){
				$work['page_span'] .= "&nbsp;<span class=\"page-sel\">".$PageNo."</span>";
				$actualPage = $PageNo;
			}else{
				if ($PageNo < ($work['current_page'] - $section)){
					continue;
				}                   
				if ($PageNo > ($work['current_page'] + $section)){
					break;
				}
				$work['page_span'] .= "&nbsp;<a href=\"".$url."page=".($RealNo)."\"><span class=\"page-to\">".$PageNo."</span></a>";
			}
		}
		$work['return'] = $work['first_page'].$work['st_dots'].$work['page_span'].'&nbsp;'.$work['end_dots'];
	}else{
		$work['return'] = "&nbsp;<span class=\"page-sel\">1</span>";
	}
	// No records? no links
	if ( $totalRecords<1 ){
			$previous = $next = $lastPage = $firstPage = '';
	}
	
	return array('from'=>$from,'to'=>$to,'total'=>$totalRecords,'links'=>$work['return'],'actual'=>$actualPage,'previous'=>$previous,'next'=>$next,'last'=>$lastPage,'first'=>$firstPage);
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
	if( sizeof((array)$a) ){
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
	global $DB,$startTime,$vars;
	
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

	if ( defined('DEBUG_EXTRA') ){

		$pageInfo = http_extract_current_page();
		
		$debugOutput = sprintf('Time  : %.3fs | ' . ( is_object($DB)?$DB->sql_num_queries():0 ) . ' Queries executed | GZIP : ' . (($gzip) ? 'On' : 'Off') . (($myLoad) ? ' | Load : ' . $myLoad : ' | DBLayer: '.( is_object($DB)?$DB->sql_layer:'No database' ) .' | PHP: '.phpversion() ), $totalTime);
	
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
		$debugOutput .= '<br />';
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
		$debugOutput = '<br class="clear" /><div id="debug">'.$debugOutput.'</div>';		
	}

	// Replace info
	$htmlInfo = array(
		'system.debug' => $debugOutput,
	);
	return html_format( file_load_html( 'debug' ),$lang,$htmlInfo );	
}
/**
* Show application copyright
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string HTML code with fotter information
*/
function html_copyright(){
	return config_load('site_copyright').' '.date('Y');	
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
* Make user message to show on browser
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string HTML content
* @param string Message to show
* @param array Words loaded from the dictionary
*/
function html_user_message( $message,$loadedWords ){
	$htmlInfo = array();

	if ( empty($message) ) return false;

	// init external info to replace
	$htmlInfo = array(
		'system.message' => ( !empty( $loadedWords[$message] )?$loadedWords[$message]:$message ),
	);

	// Parse HTML file
	$message  = html_format( file_load_html( 'message' ),$lang, $htmlInfo );
	
	unset($htmlInfo);
	return $message;
}
/**
* Wrap all the variables and content for showing the HTML page
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @param string $module: content for the inner pages
* @param string $menu
* @param string $msg message thrown
* @param array $navigation navigation array
* @param string $legend
* @param array $extra more inputs hidden
*/
function html_set_all_content( $buffer,$menu,$loadedWords=array(),$message='',$pagination=array(),$navigation=array(),$legend='',$extra=array() ){
	global $vars,$Session;

	// Destroy all classes	
	$hiddens = '';
	// set the special inputs types	
	$inputs = array(
		'page' 			=> $vars['page'],
		'view' 			=> $vars['view'],
		'showform' 	=> $vars['showform'],
		'formValKey'=> md5(time()), #Form validation key for preventing resubmission
	);	
	$inputs = array_merge($extra,$inputs);
	foreach( $inputs as $key => $value){
		$hiddens .= '<input type="hidden" name="'.$key.'" value="'.$value.'" />';
	}	
	// init external info to replace
	$htmlInfo = array(
		'system.message' 	=> html_user_message($message,$loadedWords),
		'system.navigation' => html_navigation($navigation),
		
		'system.debug'		=> html_debug(),
		'system.copyright'=> html_copyright(),
		'system.appname'	=> config_load('site_application_name'),
		'system.version'	=> config_load('site_application_version'),
		'system.content'	=> $buffer,
		'system.hiddens'	=> $hiddens,
		'system.module'		=> $vars['module'],
		'system.legend'		=> $legend,

		'system.siteurl' 		=> http_site_url(false,true),
		'system.host' 			=> http_site_url(),
		'system.menu' 			=> $menu['html'],
		'system.submenu' 		=> $menu['submenu'],
		'system.title'			=> config_load('site_application_name').' | '.$Session->title,
		'system.page.links' => $pagination['links'],
		'system.page.total' => $pagination['total'],
		'system.page.next' 		=> $pagination['next'],
		'system.page.previous'=> $pagination['previous'],
		'system.page.first'		=> $pagination['first'],
		'system.page.last'		=> $pagination['last'],
		'system.page' 				=> $vars['page'],
		
		'system.max.upload.size'=> "(".string_get_word('system_max_upload_size')." ".@ini_get('upload_max_filesize').")",
		'application.username' 	=> sprintf($loadedWords['system_welcome_message'],$Session->user['userName'],$Session->user['groupName']),
	);	
	return html_format( file_load_html( 'wrapper' ), $lang , $htmlInfo );
}
/**
* Creates variables for HTTP GET
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Query string
* @param array Vars to include
* @param array Vars to exclude
*/
function html_get_vals($include=array(),$exclude=array()){
	$queryString = '';
	
	// Exclude this variables ALWAYS
	$always  = array('IP_ADDRESS','request_method','sid');
	$exclude = array_merge($always,$excluir);

	if ( is_array($include) ){
		foreach ( $include as $key => $val ){
			if( in_array($key,$exclude) ) continue;
			if( !empty($val) )
				$queryString .= "&$key=$val";
		}
	}
	return $queryString;
}
/**
* Create a checkbox menu
* @author		Iris Wu
* @return string Html code for options menu
* @param array Data with key and value for the options
* @param array Default value for option list
* @param boolean NA.  If true, add "N/A" checkbox at the end
*/
function html_checkbox_options( $data,$default,$name, $NA=false, $readOnly=false ){
	
	$html = '';	

	// If seprarated by ; convert to array
	$default = explode( ";",$default );
	
	//if readOnly, then disable all checkboxes
	if ($readOnly)
		$disabled = 'disabled';
	else
		$disabled = '';
	// 
	foreach( $data as $k=>$v ){
			$selected = (in_array( $k,$default ))?'checked':'';
			$html .= "<span id=\"brand_span.".$k."\" style=\"padding-right: 20px;display:inline-block;\"><input type=\"checkbox\" name=\"".$name."\" value=\"".$k."\" ".$selected." ". $disabled ."/> ".$v."</span>";
	}
	if ($NA) {
		$selected = (empty($default[0]))?'checked':'';
		$html .= "<span style=\"padding-right: 20px;display:inline-block;\"><input type=\"checkbox\" name=\"".$name."\" value=\"-1\" ".$selected." ". $disabled ."/> N/A</span>";
	}
	return $html;
}
/**
* Create a select option menu
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Html code for options menu
* @param array Data with key and value for the options
* @param array Default value for option list
* @param string First value. Eg. "Select from list"
*/
function html_select_options( $data,$default,$first='' ){
	
	$html = '';	
	if( !empty($first) ){
		$selected = (in_array( $v,(array)$default )||in_array( $k,(array)$default ))?'selected':'';
		$html .= "<option value=\"0\" ".$selected.">".$first."</option>\n";
	}
	// If seprarated by ; convert to array
	$default = explode( ";",$default );
	// 
	foreach( $data as $k=>$v ){
		if( is_array($v) ){			
			$selected = (in_array( $v[1],$default )||in_array( $v[0],$default ))?'selected':'';
			$html .= "<option value=\"".$v[0]."\" ".$selected." rel=\"".$v[2]."\">".$v[1]."</option>\n";
		}else{
			$selected = (in_array( $v,$default )||in_array( $k,$default ))?'selected':'';
			$html .= "<option value=\"".$k."\" ".$selected.">".$v."</option>\n";
		}
	}
	return $html;
}
/**
* Create a select option menu grouping
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Html code for options menu
* @param array Data with key and value for the options
* @param array Default value for option list
* @param string First value. Eg. "Select from list"
*/
function html_select_options_group( $data,$default,$first='' ){
	$html = '';	
	if( !empty($first) ){
		$selected = (in_array( $v,(array)$default )||in_array( $k,(array)$default ))?'selected':'';
		$html .= "<option value=\"0\" ".$selected.">".$first."</option>\n";
	}
	// If seprarated by ; convert to array
	$default = explode( ";",$default );
	// 
	foreach( $data as $k=>$v ){
		if( $lastCategory != $v[0] ){
			$html .= ( $x>1 )?'</optgroup>':'';
			$html .= "<optgroup label=\"".$v[1]."\">\n";
			$lastCategory = $v[0];
		}
		$selected = (in_array( $v[2],$default ))?'selected':'';
		$html .= "<option value=\"".$v[2]."\" ".$selected.">".HTML_WHITE_SPACE."".HTML_WHITE_SPACE."".HTML_WHITE_SPACE."".$v[1]." - ".$v[3]."</option>\n";
		$x++;	
	}
	$html .= '</optgroup>';
	return $html;
}
/**
* Create a select option menu grouping for trp projects
* @author Iris Wu (Iris.Wu@telus.com)
* @return string Html code for options menu
* @param array dataURL with the URL that will generate an array implode into string value for the trp project data
* @param array Default value for option list
* @param string First value. Eg. "Select from list"
*/
function html_select_options_trp_projects( $dataURL,$defaultm,$first){
	global $DB_trp_SECURE;
	//get project info string from $dataURL
	$trpProjects = file_get_contents($dataURL);
	
	
	#get project info directly from trp db

	//get project_id, vendor, project name
	$sqlSELECT = "
    SELECT 
        p.project_id,
        p.project_name,
        v.display_name AS 'vendor_name',
        IF ((p.project_id IN (
            SELECT primary_project_id 
            FROM mb_relation
        )), 'Multi-Brand', b.display_name) AS 'brand_name'
    FROM projects AS p
    LEFT JOIN vendors AS v 
        ON v.vendor_id = p.vendor_id
    LEFT JOIN brands AS b 
        ON b.brand_id = p.brand_id
    WHERE p.project_id NOT IN (
        SELECT project_id 
        FROM mb_relation
    ) 
    AND p.is_enabled = ?
    ORDER BY v.display_name, p.project_name, b.brand_id";

	$sqlParams = [1];
	$sqlParamsType = "i";

	$result = $DB_trp_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$rows = $result->findAll();

	$x = 0;
	$lastCategory = null;
	$html = '';	
	$html .= "<option value=\"0\">".$first."</option>\n";
	foreach($rows as $row) {
		$v = array($row['project_id'],$row['project_name'],$row['vendor_name'],$row['brand_name']);
		if( $lastCategory != $v[2] ){
			$html .= ( $x>1 )?'</optgroup>':'';
			$html .= "<optgroup label=\"".$v[2]."\">\n";
			$lastCategory = $v[2];
		}
		$selected = ($v[0]==$defaultm )?'selected':'';
		$html .= "<option value=\"".$v[0]."\" ".$selected.">".HTML_WHITE_SPACE."".HTML_WHITE_SPACE."".HTML_WHITE_SPACE."".$v[1]." :: ".$v[3]."</option>\n";
		$x++;		
	}
	$html .= '</optgroup>';
	return $html;
}
/**
* Create a set of hidden inputs given an array
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Html code for hidden inputs
* @param array Data with key and value for the hidden inputs
*/
function html_input_hiddens( $data ){
	$html = '';
	// 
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
 * Returns a HTML list (li)
 * @param array Values for List
 * @param string CSS Class or identifier for every list item
 * @return string HTML List type (li)
 */
function html_create_list($arr,$class=''){
	
	foreach( $arr as $id => $value ) {
		$list .= '<li class="'.$class.'" rel="'.$id.'">'.$value.'</li>'."\n";
	}	
	return $list;
}
/**
* Creates a html achor/href
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return string 
* @param string 
* @param string 
*/  
function html_add_href( $text,$url,$class='',$target="_self",$rel="" ){
	$href = '<a href="'.$url.'" class="'.$class.'" target="'.$target.'" rel="'.$rel.'">'.$text.'</a>'."\n";
	return $href;
}
/**
* Creates an image 
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @return string 
* @param image path
*/  
function html_add_image( $path,$class='' ){
	$href = '<img src="'.$path.'" border="0" class="'.$class.'" />'."\n";
	return $href;
}
/**
* @ignore
* File Handling related functions
*/
/**
* Load an external HTML file
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return array Buffer containing HTML data
* @param string Path to html file
*/
function file_load_html( $file ){
	if( !trim($file) )
		trigger_error("File Name is missing", E_USER_ERROR);
	
	$skin = 'original';
	$dir  = 'templates/'.$skin.'/';

	$fileName = $dir.$file.'.html';

	if ( is_file($fileName) ){
		if ( $FH = @fopen($fileName, 'r') ){
			$buffer = @fread( $FH, filesize($fileName) );
			@fclose($FH);
		}else{
			trigger_error("Couldn't load the HTML file '$fileName'", E_USER_ERROR);
			log_save( 'error',"Could not load HTML file",array($filenName) );
			exit();
		}
	}else{
		trigger_error("The HTML file '$fileName' does not exists", E_USER_ERROR);
		log_save( 'error',"HTML file does not exist",array($filenName) );
		exit();
	}
	return $buffer;
}
/**
* Loads and parses an external PHP::HTML file
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @param string Path to html file
* @param array Loaded dictionary
* @return array Buffer containing HTML data
*/
function file_load_php( $file,$words=null ){
	if( !trim($file) )
		trigger_error("File Name is missing", E_USER_ERROR);
	
	$skin = 'original';
	$dir  = 'templates/'.$skin.'/';

	$fileName = $dir.$file.'.php';
	//
	if ( is_file($fileName) ){	
		if( $words ){
			foreach( $words as $word => $replace){
				$dictKeys[] 	= '{'.$word.'}';
				$dictValues[] 	= empty($replace)?$word:$replace;
			}
		}
		//		
		ob_start();
		include $fileName;
		$buffer = str_replace( $dictKeys,$dictValues,ob_get_contents() );
		ob_end_clean();		
	}else{
		log_save( 'error',"HTML file does not exist",array($filenName) );
		trigger_error("The HTML file '$fileName' does not exists", E_USER_ERROR);		
		exit();
	}
	return $buffer;
}
/**
* Load dictionary file(s)
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @return array Dictionary words
* @param array Dictionary module file to open 
*/
function file_load_dictionary($moduleName,$langCode='en'){
	global $lang;
	//if( !trim($moduleName) || !trim($langCode) )
	//	trigger_error("Module Name or Language code is missing", E_USER_ERROR);	
	// Attach the system dictionary
	$moduleName = array_merge($moduleName,array('system'));

	foreach ($moduleName as $dictionary){
		$file = ROOT_PATH.'lang/'.$langCode.'/lang.'.strtolower($dictionary).'.php';

		if ( !is_file($file) ){
			trigger_error("Dictionary file \"$dictionary\" does not exists", E_USER_ERROR);
			log_save( 'error',"Could not load dictionary file",array($file) );
			exit();
		}else{
			include_once( $file );
			log_save( 'debug',"Dictionary file loaded",array($fileName) );
		}
	}
	unset($moduleName);
	return $lang;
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
		$emailTpl = 'lang/'.$langCode.'/email/'.$fileName.'.'.$extension;	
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
function string_get_word( $text ){
	return (!empty( $lang[$text] ))?$lang[$text]:$text;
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
* Get rid of undesired characters on HTTP post and get data keys
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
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
	$val = str_replace('“'						,'&quot;',$val);
	$val = str_replace('”'						,'&quot;',$val);
	$val = str_replace('`'						,'&#39;',$val);
	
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
	$val = str_replace( "&#036;"      , "$"        , $val );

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
* Converts new lines to html breaks
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return string HTML break lines
* @param string Data to convert
*/
function string_nl2br($t=""){
	
	$t = str_replace( "\n", "<br/>", $t );
	$t = str_replace( "<br>", "<br/>", $t );
	$t = str_replace( "&#092;n", "<br/>", $t );
	$t = str_replace( "&#092;r", "", $t );
	return $t;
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
function string_make_clickable($text, $server_url = false, $class = 'postlink'){
	if ($server_url === false)
	{
		//$server_url = generate_board_url();
	}

	static $magic_url_match;
	static $magic_url_replace;
	static $static_class;

	if (!is_array($magic_url_match) || $static_class != $class)
	{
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

	foreach ($chars as $char)
	{
		$next_split = strpos($url, $char);
		if ($next_split !== false)
		{
			$split = ($split !== false) ? min($split, $next_split) : $next_split;
		}
	}

	if ($split !== false)
	{
		// an HTML entity was found, so the URL has to end before it
		$append			= substr($url, $split) . $relative_url;
		$url			= substr($url, 0, $split);
		$relative_url	= '';
	}
	else if ($relative_url)
	{
		// same for $relative_url
		$split = false;
		foreach ($chars as $char)
		{
			$next_split = strpos($relative_url, $char);
			if ($next_split !== false)
			{
				$split = ($split !== false) ? min($split, $next_split) : $next_split;
			}
		}

		if ($split !== false)
		{
			$append			= substr($relative_url, $split);
			$relative_url	= substr($relative_url, 0, $split);
		}
	}

	// if the last character of the url is a punctuation mark, exclude it from the url
	$last_char = ($relative_url) ? $relative_url[strlen($relative_url) - 1] : $url[strlen($url) - 1];

	switch ($last_char)
	{
		case '.':
		case '?':
		case '!':
		case ':':
		case ',':
			$append = $last_char;
			if ($relative_url)
			{
				$relative_url = substr($relative_url, 0, -1);
			}
			else
			{
				$url = substr($url, 0, -1);
			}
		break;
	}

	$short_url = (strlen($url) > 25) ? substr($url, 0, 15) . ' ... ' . substr($url, -10) : $url;

	switch ($type)
	{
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
	switch ($mode)
	{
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
/*
* Returns money format
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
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
* @ignore
* Log and Debugging related functions
*/
/*
* Log system actions
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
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
			$data = time().';'.$message.';'.@implode('::',$varDump).';'.@implode('::',$vars)."\n";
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
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return bool void
*/
function system_garbage_collection(){
	global $cache,$DB,$TelusApp;

	// Unload cache, must be done before the DB connection if closed
	if (!empty($cache)){
		$cache->unload();
	}
	// Close DB connection.
	if (isset($DB->server_info)){
		$DB->close();
	}
}
/**
* Error and Message handler, could be called with trigger_error
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return mixed false if the function could not handle the error
*/
function system_error_handler($errno,$messageText,$errFile,$errLine){
	// Just to save some lines of code on this file
	include(GLOBAL_PATH.'functions_error_handler.php');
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
* Get Mutli-Brand software/hardware version text boxes
* return html table cells containing text boxes
*/
function get_version_input_box($boxName,$boxVal,$brands,$phase_id,$mySoftware) {
	$html = '<table border=0 spacing=0 padding=0>';
	$brands[0] = '';
	ksort($brands);
	foreach ($brands AS $key => $name) {
		$html .= '<tr class="';
		if ($key == 0)
			$html .= "single-brand-version-box";
		else
			$html .= "multi-brand-version-box";
		$html .= ' version-box-'. $key .'"><td style="border: 0;">'.$name."</td>";
		$html .= '<td style="border: 0;"><input type="text" name="'.$boxName.'['.$phase_id.']['.$key.']" id="'.$boxName.'_'.$key.'" class="std-textbox-unsize text-center" value="'.$mySoftware[$boxVal][$phase_id][$key].'" size="35" />';
		$html .= '</td></tr>';
	}
	$html .= "</table>";
	return $html;
}

/**
* Get the brand name according to the brand id
*/
function get_brand_name($DB,$id) {
  $sql = $DB->query("
    	  SELECT brand_name
    		FROM info_brands
    		WHERE brand_id='".$id."';
  "); 
  $exportInfo = $sql->fetch_assoc();
  return $exportInfo['brand_name'];
}

/**
* Get the device type according to the device type id
*/
function get_device_types($DB,$id,$fields) {
  $sql = $DB->query("
    	  SELECT ".$fields."
    		FROM device_types
    		WHERE device_type_id='".$id."';
  "); 

  $exportInfo = $sql->fetch_assoc();
  return $exportInfo;
}


?>