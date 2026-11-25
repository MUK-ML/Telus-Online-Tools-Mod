<?php
/**
* @version $Id: class.index.php 94 2014-02-24 16:47:31Z x119808 $
* @package Single Login
* @subpackage	Modules
* Index module class
*
* This file contains methods for index module
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Class definition
* @package PO list view
* @subpackage	Modules
*/
class Index{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1=>'',
	);
	/**
	*
	*/
	var $_f_default = 1;
	/**
	*
	*/
	var $_f_order = SQL_ASC;
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $preferences;		
		
		// Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		// Load dictionaries to use
		$this->lang = file_load_dictionary( array('index'),$preferences['language'] );
		// Get the action to execute
		switch( $this->action ){
			case('access_tool'):
				$this->AccessTool();
			break;
			default:
				$this->Main();
			break;
		}
	}
	/**
	 * Show the main page
	 * @return bool
	 */
	private function Main(){
		global $Session,$hiddens,$message,$preferences;
		global $data_sites,$data_users_references;
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'index',
			_Q_VAR_ACTION		=> ''
		);
		
		//get user site access list
		$data_users_references = app_users_references_data($Session->user['U_USER_ID']);
		
		//get all enabled sites list
		$whereClause = [
			'query' => "enabled = ?",
			'queryParams' => [1],
			'queryParamsType' => "i"
		];
		$data_enabled_sites = app_sites_data(null,$whereClause);
		$tools_access = array_values(array_unique(array_filter(
			array_map('intval', explode(',', (string)($preferences['group_preferences']['tools_access'] ?? ''))),
			static function ($siteId) { return $siteId > 0; }
		)));
		$sites_to_scan = $data_enabled_sites;
		if (!empty($tools_access)) {
			$allowed_site_ids = array_fill_keys($tools_access, true);
			$sites_to_scan = array_intersect_key($data_enabled_sites, $allowed_site_ids);
		}

		foreach ($sites_to_scan as $_site_key => $_site_data) {
			if (!isset($data_users_references['SITE'][$_site_key])) {
				find_site_account($Session->user['U_USER_ID'],$_site_key,$_SESSION['U_USER_EMAIL']);
			}
		}
		#fetch one more time to update the reference list
		$data_users_references = app_users_references_data($Session->user['U_USER_ID']);
		
		#check all active users_references and see if any of them are disabled on the remote site.  if so, remove them
		foreach($data_users_references['SITE'] AS $_site_id => $_user_ref_data) {
			$_site_user_account = find_site_account_by_user_id($_site_id, $_user_ref_data['link_id']);
			
			if ($_site_user_account === false) {
				#we unlink the user from this tool as the access is no longer valid.
				unlink_site_account($Session->user['U_USER_ID'],$_site_id);
				unset($data_users_references['SITE'][$_site_id]);
			}
		}

		$data_sites = array();

		//if we have a group preference, we only list group preference tools
		if (!empty($tools_access)) {
			foreach($tools_access AS $_site_key) {
				if (isset($data_enabled_sites[$_site_key])) {
					$data_sites[$_site_key] = $data_enabled_sites[$_site_key];
				}
			}
		}
		else {	#if user does not have specific tools access from user group setting, we just scan all enabled sites and look for access permissions			
			//check for user accecss permission
			foreach($data_enabled_sites AS $_site_key => $_site_data) {
				if (isset($data_users_references['SITE'][$_site_key])) {
					$data_sites[$_site_key] = $_site_data;
				}
			}
		}
		
		# Set message
		$message = $Session->GetMessage();
		# Generate CSRF token for tool launch forms
		create_csrf_token();
		# Title
		$Session->title = html_set_title();
		
		# check for redirection_message_code
		if (http_get_var('message_code')!='') {
			$_site_id = http_get_var('site_id');
			$_site_name = (isset($data_sites[$_site_id])) ? $data_sites[$_site_id]['name'] : 'the tool';

			switch(http_get_var('message_code')) {
				case('key_error'):
					$message =  string_get_word('There is a problem with your current session.  Please re-login and try again.');
				break;
				case('disabled'):
					$message =  string_get_word('Your account has been disabled in ').$_site_name.string_get_word('.  Please contact administrator');
				break;
				case('not_found'):
					$message =  string_get_word('The account linked to your profile in ').$_site_name.string_get_word(' does not exist.  Please contact administrator');
				break;
				case('timeout'):
					$message =  string_get_word('You session has timeout in ').$_site_name.string_get_word('. Please login again.');
				break;
				case('token_expired'):
					$message =  string_get_word('You access token for '.$_site_name.' expired.  Please try again.');
				break;
				case('session_not_found'):
					$message =  string_get_word('You session expired.  Please re-login and try again.');
				break;
				case('logout'):
					$message =  string_get_word('You\'ve logged out successfully from ').$_site_name.string_get_word('.');
				break;
			}
		}

		# Load module template
		template_load( 'index',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	* Validates request source against this app origin using Origin/Referer headers.
	*
	* @return bool
	*/
	private function IsSameOriginRequest(&$debug = null) {
		$_first_header_value = static function($value) {
			$value = trim((string)$value);
			if ($value === '') {
				return '';
			}

			$parts = explode(',', $value);
			return trim((string)$parts[0]);
		};

		$_forwarded_proto = strtolower($_first_header_value($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
		if ($_forwarded_proto !== 'http' && $_forwarded_proto !== 'https') {
			$_forwarded_proto = '';
		}

		$_expected_scheme = $_forwarded_proto !== ''
			? $_forwarded_proto
			: ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');

		$_forwarded_host = $_first_header_value($_SERVER['HTTP_X_FORWARDED_HOST'] ?? '');
		$_expected_host_header = $_forwarded_host !== ''
			? $_forwarded_host
			: trim((string)($_SERVER['HTTP_HOST'] ?? ''));

		if ($_expected_host_header === '') {
			$debug = array(
				'reason' => 'missing_expected_host'
			);
			return false;
		}

		$_expected_url = $_expected_scheme . '://' . $_expected_host_header;
		$_expected_host = strtolower((string)parse_url($_expected_url, PHP_URL_HOST));
		$_expected_port = parse_url($_expected_url, PHP_URL_PORT);
		if ($_expected_port === null) {
			$_forwarded_port = $_first_header_value($_SERVER['HTTP_X_FORWARDED_PORT'] ?? '');
			if ($_forwarded_port !== '' && ctype_digit($_forwarded_port)) {
				$_expected_port = (int)$_forwarded_port;
			}
		}
		$_expected_port = ($_expected_port !== null) ? (int)$_expected_port : (($_expected_scheme === 'https') ? 443 : 80);

		$_origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
		$_referer = trim((string)($_SERVER['HTTP_REFERER'] ?? ''));

		if ($_origin === '' && $_referer === '') {
			$debug = array(
				'reason' => 'missing_origin_and_referer',
				'expected_scheme' => $_expected_scheme,
				'expected_host' => $_expected_host,
				'expected_port' => $_expected_port
			);
			return false;
		}

		$_source_url = ($_origin !== '') ? $_origin : $_referer;
		$_parsed_source = parse_url($_source_url);
		if ($_parsed_source === false || empty($_parsed_source['host'])) {
			$debug = array(
				'reason' => 'invalid_origin_or_referer',
				'origin' => $_origin,
				'referer' => $_referer,
				'expected_scheme' => $_expected_scheme,
				'expected_host' => $_expected_host,
				'expected_port' => $_expected_port
			);
			return false;
		}

		$_source_scheme = strtolower((string)($_parsed_source['scheme'] ?? $_expected_scheme));
		$_source_host = strtolower((string)$_parsed_source['host']);
		$_source_port = isset($_parsed_source['port']) ? (int)$_parsed_source['port'] : (($_source_scheme === 'https') ? 443 : 80);

		$_is_same_origin = (
			$_source_scheme === strtolower($_expected_scheme)
			&& $_source_host === $_expected_host
			&& $_source_port === $_expected_port
		);

		if (!$_is_same_origin) {
			$debug = array(
				'reason' => 'origin_mismatch',
				'expected_scheme' => strtolower($_expected_scheme),
				'expected_host' => $_expected_host,
				'expected_port' => $_expected_port,
				'source_scheme' => $_source_scheme,
				'source_host' => $_source_host,
				'source_port' => $_source_port,
				'origin' => $_origin,
				'referer' => $_referer,
				'forwarded_proto' => $_forwarded_proto,
				'forwarded_host' => $_forwarded_host,
				'forwarded_port' => $_first_header_value($_SERVER['HTTP_X_FORWARDED_PORT'] ?? ''),
				'http_host' => trim((string)($_SERVER['HTTP_HOST'] ?? ''))
			);
		}

		return $_is_same_origin;
	}
	/**
	* Redirects user to selected tool with access token
	* 
	* @return 
	*/
	private function AccessTool() {
		global $DB_SECURE,$Session,$preferences;
		$_render_redirect_page = static function($targetUrl, $title = 'Redirecting') {
			$targetUrl = (string)$targetUrl;
			$safeTitle = htmlspecialchars((string)$title, ENT_QUOTES, 'UTF-8');
			$safeTarget = htmlspecialchars($targetUrl, ENT_QUOTES, 'UTF-8');
			$jsonTarget = json_encode($targetUrl);

			echo '<!doctype html><html><head><meta charset="UTF-8"><title>' . $safeTitle . '</title>';
			echo '<meta http-equiv="refresh" content="0;url=' . $safeTarget . '">';
			echo '</head><body>';
			echo '<p>' . $safeTitle . '. If nothing happens, <a href="' . $safeTarget . '">continue</a>.</p>';
			 echo '<script nonce="' . htmlspecialchars((string)($GLOBALS['APP_CSP_NONCE'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">window.location.replace(' . $jsonTarget . ');</script>';
			echo '</body></html>';
			exit();
		};
		try {

		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !validate_csrf_token($_POST['token'] ?? '', false)) {
			$Session->AssignMessage("This tab is out of date. Please refresh Single Login and try Enter again.");
			html_send_header( http_get_link('index',array( 'do'=>'main' )) );
			return true;
		}

		$_origin_debug = array();
		if (!$this->IsSameOriginRequest($_origin_debug)) {
			$_missing_source_headers = (
				isset($_origin_debug['reason'])
				&& $_origin_debug['reason'] === 'missing_origin_and_referer'
			);

			if ($_missing_source_headers) {
				if (defined('DEBUG_EXTRA') && (bool)DEBUG_EXTRA === true) {
					error_log('[SECURITY][ORIGIN_CHECK] AccessTool allowed with CSRF fallback due missing Origin/Referer.');
				}
			} else {
			if (defined('DEBUG_EXTRA') && (bool)DEBUG_EXTRA === true) {
				error_log('[SECURITY][ORIGIN_CHECK] AccessTool blocked request. debug=' . json_encode($_origin_debug));
			}

			$Session->AssignMessage("Invalid request source. Please retry from Single Login.");
			html_send_header( http_get_link('index',array( 'do'=>'main' )) );
			return true;
			}
		}

		$_phpsessionid = session_id();
		$_site_id = (int)($_POST['site_id'] ?? 0);
		$_user_id = (int)($Session->user['U_USER_ID'] ?? 0);

		if (empty($_phpsessionid) || $_site_id === 0 || $_user_id === 0) {
			throw new Exception('Invalid session or site ID');
		}
		$allowedToolIds = array_values(array_unique(array_filter(
			array_map('intval', explode(',', (string)($preferences['group_preferences']['tools_access'] ?? ''))),
			static function ($siteId) { return $siteId > 0; }
		)));
		if (!empty($allowedToolIds) && !in_array($_site_id, $allowedToolIds, true)) {
			throw new Exception('Tool is not allowed for this user group');
		}

		// Defense in depth: enforce linkage at token issuance as well.
		$_user_references = app_users_references_data($_user_id);
		if (!isset($_user_references['SITE'][$_site_id])) {
			throw new Exception('Unauthorized site access');
		}

		// Get site URL and passcode for remote validation.
		$sqlSELECT = "
			SELECT login_url, passcode
			FROM info_sites
			WHERE site_id = ?
		";

		$result = $DB_SECURE->query($sqlSELECT, [$_site_id], "i");
		$row = $result->findOne();

		if (!$row) {
			throw new Exception('Site URL not found');
		}

		$_login_url = trim((string)$row['login_url']);
		$_passcode = (string)($row['passcode'] ?? '');
		if ($_login_url === '' || preg_match('/[\r\n]/', $_login_url)) {
			throw new Exception('Invalid redirect URL');
		}

		$_parsed_url = parse_url($_login_url);
		if ($_parsed_url === false) {
			throw new Exception('Invalid redirect URL');
		}

		// Support safe same-origin absolute-path URLs for legacy tool entries.
		if (empty($_parsed_url['scheme']) && empty($_parsed_url['host'])) {
			if (strpos($_login_url, '/') !== 0) {
				throw new Exception('Invalid redirect URL');
			}

			$_forwarded_proto = strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
			$_scheme = ($_forwarded_proto === 'https' || $_forwarded_proto === 'http')
				? $_forwarded_proto
				: ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');

			$_host = trim((string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ''));
			if ($_host === '') {
				$_host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
			}

			if ($_host === '') {
				throw new Exception('Invalid redirect URL');
			}

			$_login_url = $_scheme . '://' . $_host . $_login_url;
		} else if (
			empty($_parsed_url['scheme'])
			|| empty($_parsed_url['host'])
			|| strtolower($_parsed_url['scheme']) !== 'https'
		) {
			throw new Exception('Invalid redirect URL');
		}
		$_final_url = parse_url($_login_url);
		if ($_final_url === false || empty($_final_url['host']) || strtolower((string)($_final_url['scheme'] ?? '')) !== 'https') {
			throw new Exception('Tool handoff requires an HTTPS destination');
		}
		if (isset($_final_url['user']) || isset($_final_url['pass'])) {
			throw new Exception('Invalid redirect URL credentials');
		}

		// Cryptographically secure token (access token)
		$_access_token = bin2hex(random_bytes(16));

		// Keep passcode in token payload for remote-site compatibility.
		$_access_token_arr = [
			'site_id'      => $_site_id,
			'access_token' => $_access_token,
			'passcode'     => $_passcode,
			'time_created' => time(),
		];

		// Bind token update to the active user/session pair.
		$sqlUPDATE = "
			UPDATE sessions
			SET access_tokens = ?
			WHERE session_id = ?
			AND user_id = ?
		";

		$result = $DB_SECURE->query(
			$sqlUPDATE,
			[json_encode($_access_token_arr), $_phpsessionid, $_user_id],
			"ssi"
		);

		if ($result->getAffectedRows() === 0) {
			throw new Exception('Failed to update session');
		}

		$separator = (strpos($_login_url, '?') === false) ? '?' : '&';
		$_redirect_url = $_login_url . $separator . 'access_token=' . urlencode($_access_token);
		header('Cache-Control: no-store, private');
		header('Referrer-Policy: no-referrer');
		@header('Location: ' . $_redirect_url);
		$_render_redirect_page($_redirect_url, 'Opening selected tool');
		} catch (Throwable $e) {
			error_log('[SECURITY][ACCESS_TOOL] launch_failed site_id=' . (int)($_POST['site_id'] ?? 0) . ' user_id=' . (int)($Session->user['U_USER_ID'] ?? 0) . ' reason=' . $e->getMessage());
			$Session->AssignMessage('Unable to open selected tool right now. Please try again or contact support if the issue persists.');
			$_render_redirect_page(http_get_link('index',array( 'do'=>'main' )), 'Returning to Single Login');
			return true;
		}
	}
}
?>