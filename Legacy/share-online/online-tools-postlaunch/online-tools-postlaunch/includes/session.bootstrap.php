<?php
/**
* Session bootstrap for root app entry points.
*/
defined( '_RUN' ) or die( 'Restricted access' );

if (!function_exists('app_bootstrap_session')) {
	/**
	 * Registers configured session backend before session_start().
	 *
	 * @param string $sessionName
	 * @return bool
	 */
	function app_bootstrap_session($sessionName = 'PostLaunch') {
		if (session_status() === PHP_SESSION_ACTIVE) {
			return true;
		}

		require_once __DIR__ . '/constants.php';
		app_apply_session_cookie_security();

		session_name($sessionName);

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

		if ($sessionDriver !== 'database') {
			return true;
		}

		global $dbconfig;
		require __DIR__ . '/db.php';
		require_once __DIR__ . '/../php_libraries/class.session_database.php';

		try {
			$DB_SESSION = new mysqli(
				$dbconfig['server'],
				$dbconfig['username'],
				$dbconfig['password'],
				$dbconfig['database'],
				(int)$dbconfig['port']
			);
		} catch (Throwable $e) {
			trigger_error('Unable to connect to database session backend. Falling back to files.', E_USER_WARNING);
			return true;
		}
		if ($DB_SESSION->connect_error) {
			trigger_error('Unable to connect to database session backend. Falling back to files.', E_USER_WARNING);
			return true;
		}

		$sessionHandler = new Session_Database($DB_SESSION, $sessionTable, $sessionTtl);
		if (!session_set_save_handler($sessionHandler, true)) {
			trigger_error('Failed to register database session handler. Falling back to files.', E_USER_WARNING);
			return true;
		}

		return true;
	}
}
?>