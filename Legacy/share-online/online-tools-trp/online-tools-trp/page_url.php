<?php
@error_reporting(E_ALL ^ E_NOTICE);
/**
* Generates page url (example: http://www.example.com)
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @return string Site URL
* @param bool $without_script_path if set to true the script path gets not appended (example: http://www.example.com)
* @param bool $append True if we want to include wrapper index file (index.php)
*/
function http_site_url($without_script_path = false,$append=false){
	global $project_path;
	
	$config = array();
	
	$server_name = (!empty($_SERVER['SERVER_NAME'])) ? $_SERVER['SERVER_NAME'] : getenv('SERVER_NAME');
	$server_port = (int) 443; // (!empty($_SERVER['SERVER_PORT'])) ? (int) $_SERVER['SERVER_PORT'] : (int) getenv('SERVER_PORT');

	
	// Do not rely on cookie_secure, users seem to think that it means a secured cookie instead of an encrypted connection
	$cookie_secure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on') ? 1 : 0;
	// $url = (($cookie_secure) ? 'https://' : 'http://') . $server_name;
	$url = 'https://' . $server_name;
	
	$script_path = '';

	if ($server_port && ((isset($config['cookie_secure']) AND $config['cookie_secure'] && $server_port <> 443) || ((!isset($config['cookie_secure']) OR !$config['cookie_secure']) && $server_port <> 80))){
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
* Extracts current session page
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @param string $root_path current root path (root_path)
*/
function http_extract_current_page($root_path){
	$page_array = array();

	// First of all, get the request uri...
	$script_name = (!empty($_SERVER['PHP_SELF'])) ? $_SERVER['PHP_SELF'] : getenv('PHP_SELF');

	// this hack is for local development and won't affect Non-Prod or Prod flow
	if (strpos($script_name, '/TRP') !== 0) {
    $script_name = '/TRP' . $script_name;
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
* A wrapper for realpath
* @ignore
*/
function system_project_path($path){
	return realpath($path);
}
/*example
echo ' http_site_url(false,false) = ' . http_site_url(false,false);
echo '<br />';
echo ' http_site_url(true,false) = ' . http_site_url(true,false);
echo '<br />';
echo ' http_site_url(true,true) = ' . http_site_url(true,true);
echo '<br />';
echo ' http_site_url(false,true) = ' . http_site_url(false,true);
echo '<br />';
echo 'Done';
*/
?>