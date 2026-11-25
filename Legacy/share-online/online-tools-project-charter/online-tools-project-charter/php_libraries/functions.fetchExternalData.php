<?php

    defined( '_RUN' ) or die( 'Restricted access' );

    include_once('application.dbconfig.php');
    
    function fetchBaseUrls() {
        global $dbconfig;
        $server = $dbconfig['server'] ?? $_SERVER['DB_HOST'];
        $username = $dbconfig['username'] ?? $_SERVER['DB_USERNAME'];
        $password = $dbconfig['password'] ?? $_SERVER['DB_PASSWORD'];
        $database = $dbconfig['database'] ?? $_SERVER['DB_NAME_PC'];
        $port = $dbconfig['port'] ?? $_SERVER['DB_PORT'];

        $DB = new mysqli($server, $username, $password, $database, (int)$port);
        $_result = $DB->query("SELECT configvalue FROM configuration WHERE configname='attachment_backup_url'");
        $_data = $_result->fetch_assoc();
        return $_data['configvalue'];
    }

    function sanitizeBackupUrls($baseUrls) {
        $urls = array();
        $baseUrlArray = explode(';', (string)$baseUrls);

        foreach ($baseUrlArray as $baseUrl) {
            $trimmed = trim($baseUrl);
            if ($trimmed === '') {
                continue;
            }

            $parsed = parse_url($trimmed);
            if ($parsed === false || !isset($parsed['scheme']) || strtolower($parsed['scheme']) !== 'https') {
                continue;
            }

            $urls[] = rtrim($trimmed, '/');
        }

        return $urls;
    }

    function getBackupHostAllowlist() {
        $rawAllowlist = $_SERVER['ATTACHMENT_BACKUP_ALLOWED_HOSTS'] ?? '';
        if (trim($rawAllowlist) === '') {
            return array();
        }

        $hosts = array();
        foreach (explode(',', $rawAllowlist) as $host) {
            $normalized = strtolower(trim($host));
            if ($normalized !== '') {
                $hosts[] = $normalized;
            }
        }

        return array_values(array_unique($hosts));
    }

    function isAllowedBackupHost($url, $hostAllowlist) {
        $parsed = parse_url($url);
        if ($parsed === false || !isset($parsed['host'])) {
            return false;
        }

        if (empty($hostAllowlist)) {
            return true;
        }

        $urlHost = strtolower($parsed['host']);
        return in_array($urlHost, $hostAllowlist, true);
    }

    function fetchRemoteFileSecure($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Accept: */*'));

        $data = curl_exec($ch);
        if ($data === false) {
            curl_close($ch);
            return false;
        }

        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return false;
        }

        $contentType = trim(explode(';', $contentType)[0]);

        return array(
            'data' => $data,
            'content_type' => $contentType
        );
    }

    function fetchFileFromExternalUrls($fileName, $isLogFile = false) {
        $baseUrls = fetchBaseUrls();
        $baseUrlArray = sanitizeBackupUrls($baseUrls);
        $hostAllowlist = getBackupHostAllowlist();
        $safeFilename = rawurlencode(basename((string)$fileName));
        
        // Loop through each backup url until we find the file
        foreach ($baseUrlArray as $baseUrl) {
            $fullUrl = $baseUrl . '/' . $safeFilename;
            if (!isAllowedBackupHost($fullUrl, $hostAllowlist)) {
                continue;
            }

            $result = fetchRemoteFileSecure($fullUrl);
            if ($result === false) {
                continue;
            }

            $content = $result['data'];

            if($isLogFile) {
                $handle = fopen('php://temp', 'r+');
                fwrite($handle, $content);
                rewind($handle);
    
                return $handle;
            } else {
                $contentType = isset($result['content_type']) ? $result['content_type'] : '';
                if($contentType && $content !== false) {
                    return array('data' => $content, 'content_type' => $contentType);
                }
            }
        }
        
        // If the file was not found in any of the backup URLs, return false
        return false;
    }
?>