<?php
/**
 * Secure download endpoint for generated export files.
 */

set_time_limit(60);

define( '_RUN', 1 );
require_once __DIR__ . '/includes/session.bootstrap.php';
app_bootstrap_session('PostLaunch');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$isAuthenticated = (
    (isset($_SESSION['init_time'], $_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0) ||
    (isset($_SESSION['S_INIT_TIME'], $_SESSION['U_USER_ID']) && (int)$_SESSION['U_USER_ID'] > 0)
);
if (!$isAuthenticated) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$file = isset($_GET['file']) ? (string)$_GET['file'] : '';
$file = basename($file);
$token = isset($_GET['token']) ? (string)$_GET['token'] : '';

// Only allow expected export filenames.
if ($file === '' || !preg_match('/^[A-Za-z0-9._-]+\.xls$/', $file)) {
    header('HTTP/1.1 400 Bad Request');
    exit('Invalid file name.');
}
if ($token === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    header('HTTP/1.1 400 Bad Request');
    exit('Invalid download token.');
}

if (!isset($_SESSION['export_download_tokens']) || !is_array($_SESSION['export_download_tokens'])) {
    header('HTTP/1.1 403 Forbidden');
    exit('Download token not found.');
}

// Remove expired tokens before validation.
foreach ($_SESSION['export_download_tokens'] as $tokenKey => $tokenMeta) {
    if (!is_array($tokenMeta) || !isset($tokenMeta['exp']) || (int)$tokenMeta['exp'] < time()) {
        unset($_SESSION['export_download_tokens'][$tokenKey]);
    }
}

if (!isset($_SESSION['export_download_tokens'][$token])) {
    header('HTTP/1.1 403 Forbidden');
    exit('Download token not found.');
}

$tokenMeta = $_SESSION['export_download_tokens'][$token];
if (!isset($tokenMeta['exp'], $tokenMeta['file']) || (int)$tokenMeta['exp'] < time() || !hash_equals((string)$tokenMeta['file'], $file)) {
    unset($_SESSION['export_download_tokens'][$token]);
    header('HTTP/1.1 403 Forbidden');
    exit('Invalid download token.');
}

$exportDir = realpath(rtrim(sys_get_temp_dir(), '/\\') . '/postlaunch_exports');
$filePath = $exportDir === false ? false : realpath($exportDir . DIRECTORY_SEPARATOR . $file);

if ($filePath === false || strpos($filePath, $exportDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($filePath) || !is_readable($filePath)) {
    unset($_SESSION['export_download_tokens'][$token]);
    header('HTTP/1.1 404 Not Found');
    exit('File not found.');
}

// One-time token: consume right before download.
unset($_SESSION['export_download_tokens'][$token]);

header('Content-Description: File Transfer');
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $file . '"');
header('Content-Length: ' . (string)filesize($filePath));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$bytesSent = readfile($filePath);

if ($bytesSent !== false) {
    // Finish sending response first, then remove the temporary export file.
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } else {
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        flush();
    }

    @unlink($filePath);
}

exit;
