<?php
/**
* Shared session storage configuration.
* SESSION_STORAGE_DRIVER supports: database | files
*/
if (!defined('SESSION_STORAGE_DRIVER')) {
	@define('SESSION_STORAGE_DRIVER','database');
}
if (!defined('SESSION_STORAGE_TABLE')) {
	@define('SESSION_STORAGE_TABLE','php_session_store');
}
if (!defined('SESSION_STORAGE_TTL')) {
	@define('SESSION_STORAGE_TTL',7200);
}

if (!defined('SESSION_COOKIE_SAMESITE')) {
	@define('SESSION_COOKIE_SAMESITE','Lax');
}

if (!function_exists('app_apply_session_cookie_security')) {
	function app_apply_session_cookie_security() {
		$params = session_get_cookie_params();
		$path = !empty($params['path']) ? $params['path'] : '/';
		$domain = isset($params['domain']) ? $params['domain'] : '';

		@ini_set('session.use_strict_mode', '1');
		@ini_set('session.use_only_cookies', '1');
		@ini_set('session.cookie_secure', '1');
		@ini_set('session.cookie_httponly', '1');
		@ini_set('session.cookie_samesite', SESSION_COOKIE_SAMESITE);

		if (PHP_VERSION_ID >= 70300) {
			session_set_cookie_params(array(
				'lifetime' => 0,
				'path' => $path,
				'domain' => $domain,
				'secure' => true,
				'httponly' => true,
				'samesite' => SESSION_COOKIE_SAMESITE
			));
			return;
		}

		session_set_cookie_params(0, $path . '; samesite=' . SESSION_COOKIE_SAMESITE, $domain, true, true);
	}
}
?>
