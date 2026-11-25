<?php
    define('_RUN', 1);

    require_once __DIR__ . '/../application.config.php';
    require_once __DIR__ . '/../application.dbconfig.php';
    require_once __DIR__ . '/../php_libraries/global.constants.php';
    require_once __DIR__ . '/../php_libraries/database/core.php';
    require_once __DIR__ . '/../php_libraries/database/mysql.php';
    include __DIR__ . '/../php_libraries/database/database.php';
    include __DIR__ . '/../php_libraries/class.session_database.php';

    // app_users_data() uses the legacy database class to build SQL; actual queries
    // continue to run through the prepared-statement $DB_SECURE connection below.
    $sql_db = 'mysql';
    $DB_old = new $sql_db();

    $sessionDriver = strtolower((string)SESSION_STORAGE_DRIVER);
    $sessionHandler = null;
    if ($sessionDriver === 'database') {
        $DB_SESSION = new mysqli(
            $dbconfig['server'],
            $dbconfig['username'],
            $dbconfig['password'],
            $dbconfig['database'],
            (int)$dbconfig['port']
        );
        if ($DB_SESSION->connect_error) {
            error_log('[PASSWORD_VALIDATION] Unable to connect to configured database session store.');
            http_response_code(503);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Password validation is temporarily unavailable. Please refresh and try again.']);
            exit;
        }

        $sessionHandler = new Session_Database(
            $DB_SESSION,
            (string)SESSION_STORAGE_TABLE,
            (int)SESSION_STORAGE_TTL
        );
        if (!session_set_save_handler($sessionHandler, true)) {
            error_log('[PASSWORD_VALIDATION] Unable to register configured database session handler.');
            http_response_code(503);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Password validation is temporarily unavailable. Please refresh and try again.']);
            exit;
        }
    } elseif ($sessionDriver !== 'files') {
        error_log('[PASSWORD_VALIDATION] Invalid configured session storage driver.');
        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Password validation is temporarily unavailable. Please refresh and try again.']);
        exit;
    }

    $sessionTtl = (int)SESSION_STORAGE_TTL;
    if ($sessionTtl <= 0) {
        $sessionTtl = 7200;
    }
    @ini_set('session.gc_maxlifetime', (string)$sessionTtl);

    if (!session_start()) {
        error_log('[PASSWORD_VALIDATION] Unable to start the configured PHP session.');
        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Password validation is temporarily unavailable. Please refresh and try again.']);
        exit;
    }

    include __DIR__ . '/../application.functions.php';
    include __DIR__ . '/../php_libraries/functions.main.php';

    $DB_SECURE = new Database(
        $dbconfig['server'],
        $dbconfig['username'],
        $dbconfig['password'],
        $dbconfig['database'],
        (int)$dbconfig['port']
    );
    unset($dbconfig);

    header('Content-Type: application/json; charset=utf-8');

    if($_SERVER['REQUEST_METHOD'] !== "POST") {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
    } elseif (!validate_csrf_token($_POST['token'] ?? '', false)) {
        error_log('[PASSWORD_VALIDATION] csrf_failed session_hash=' . substr(hash('sha256', session_id()), 0, 12)
            . ' has_user=' . (!empty($_SESSION['U_USER_ID']) ? '1' : '0')
            . ' csrf_token_count=' . (isset($_SESSION['csrf_tokens']) && is_array($_SESSION['csrf_tokens']) ? count($_SESSION['csrf_tokens']) : 0)
            . ' submitted_token_length=' . (is_string($_POST['token'] ?? null) ? strlen($_POST['token']) : 0));
        http_response_code(403);
        echo json_encode(['error' => 'Your session may have expired. Refresh the profile page and try again.']);
    } elseif (!isset($_POST['password']) || empty($_POST['password'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Password parameter is required']);
    } else {
        $userData = app_users_data((int)($_SESSION['U_USER_ID'] ?? 0));
        if (!$userData) {
            http_response_code(401);
            echo json_encode(['error' => 'Authenticated user not found']);
            exit;
        }
        include_once __DIR__ . '/../php_libraries/class.passwordValidator.php';
        $Password = new PasswordValidator(
            (int)$_SESSION['U_USER_ID'],
            (string)($userData['fullname'] ?? ''),
            (string)($userData['username'] ?? ''),
            (string)($userData['email'] ?? '')
        );
        $result = $Password->validatePassword($_POST['password']);
        echo json_encode($result);
    }
?>