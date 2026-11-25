<?php
defined('_RUN') or die('Restricted access');

class ExcelDownload {
    public static function send($writer, $fileName, $auditMessage) {
        $tempFilePath = false;
        try {
            $tempFilePath = tempnam(sys_get_temp_dir(), 'export_');
            if ($tempFilePath === false) {
                throw new RuntimeException('Unable to create export file.');
            }
            // Also clean up when a client disconnects during streaming.
            register_shutdown_function(static function () use ($tempFilePath) {
                if (is_file($tempFilePath)) {
                    unlink($tempFilePath);
                }
            });

            $writer->save($tempFilePath);
            self::scan($tempFilePath);
            app_audit($auditMessage);
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            system_garbage_collection();

            if (headers_sent()) {
                throw new RuntimeException('Unable to send export headers.');
            }
            while (ob_get_level() > 0) {
                if (!ob_end_clean()) {
                    throw new RuntimeException('Unable to clear export output buffer.');
                }
            }

            $fileName = basename(str_replace('\\', '/', $fileName));
            $fileName = preg_replace('/[\x00-\x1F\x7F]/', '', $fileName);
            $fallbackName = preg_replace('/[^A-Za-z0-9._ -]/', '_', $fileName);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $fallbackName . '"; filename*=UTF-8\'\'' . rawurlencode($fileName));
            header('Cache-Control: private, no-store');
            header('X-Content-Type-Options: nosniff');
            if (readfile($tempFilePath) === false) {
                throw new RuntimeException('Unable to stream export file.');
            }
        } catch (Throwable $error) {
            error_log('Excel download failed: ' . $error->getMessage());
            if (!headers_sent()) {
                http_response_code(500);
                header_remove('Content-Disposition');
                header('Content-Type: text/plain; charset=UTF-8');
                header('Cache-Control: private, no-store');
                echo 'Unable to create the Excel file. Please try again or contact the system administrator.';
            }
        } finally {
            if ($tempFilePath !== false && is_file($tempFilePath)) {
                unlink($tempFilePath);
            }
        }
        exit();
    }

    private static function scan($filePath) {
        $url = $_SERVER['CLAMAV_FILE_SCANNER_URL'] ?? '';
        if ($url === '') {
            throw new RuntimeException('ClamAV File Scanner URL is not configured.');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => ['file' => new CURLFile($filePath, mime_content_type($filePath), 'export.xlsx')],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => ['Accept: application/json']
        ]);
        try {
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($response === false || $httpCode !== 200) {
                throw new RuntimeException('Export virus scan failed.');
            }
        } finally {
            curl_close($ch);
        }

        $result = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE || ($result['scanDetails']['isInfected'] ?? null) !== false) {
            throw new RuntimeException('Export blocked: virus scan did not confirm a clean file.');
        }
    }
}