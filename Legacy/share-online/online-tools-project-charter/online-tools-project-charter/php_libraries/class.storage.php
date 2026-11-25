<?php
defined('_RUN') or define('_RUN', 1);
require '/var/www/html/vendor/autoload.php';
use Google\Cloud\Storage\StorageClient;

include_once('functions.fetchExternalData.php');

class Storage {
    private $projectId;
    private $storage;
    private $bucketName;
    private $clamavFileScannerUrl;

    private function sanitizeDownloadFilename($objectName) {
        $filename = basename((string)$objectName);
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename);

        if ($filename === null || $filename === '') {
            return 'download.bin';
        }

        return $filename;
    }

    private function normalizeContentType($contentType) {
        $contentType = trim((string)$contentType);

        if ($contentType === '' || preg_match('/[\r\n]/', $contentType)) {
            return 'application/octet-stream';
        }

        return $contentType;
    }

    private function sendSecureDownloadHeaders($contentType, $contentLength, $objectName, $inlineAllowed = false) {
        $safeType = $this->normalizeContentType($contentType);
        $safeFilename = $this->sanitizeDownloadFilename($objectName);

        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
        header('Content-Type: ' . $safeType);
        header('Content-Length: ' . (int)$contentLength);

        if ($inlineAllowed) {
            header('Content-Disposition: inline; filename="' . $safeFilename . '"');
        } else {
            header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
        }
    }

    public function __construct() {
        $this->projectId = $_SERVER['PROJECT_ID'];
        $this->bucketName = $_SERVER['BUCKET_NAME'];
        $this->storage = new StorageClient([
            'projectId' => $this->projectId
        ]);
        $this->clamavFileScannerUrl = $_SERVER['CLAMAV_FILE_SCANNER_URL'];
    }

    /**
     * Scan file for viruses using ClamAV API
     *
     * @param string $filePath Path to the file to scan
     * @return array Scan result with status and details
     * @throws Exception If scan fails or file is infected
     */
    public function scanFileForViruses($filePath,$scannerURL='') {
        if (!file_exists($filePath)) {
            throw new Exception("File does not exist: " . $filePath);
        }

        if (empty($this->clamavFileScannerUrl)) {
            throw new Exception("ClamAV File Scanner URL is not configured");
        }

        // Prepare the file for upload to scanning API
        $cFile = new CURLFile($filePath, mime_content_type($filePath), basename($filePath));
        
        $postData = [
            'file' => $cFile
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, ($scannerURL==''?$this->clamavFileScannerUrl:$scannerURL));
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60); // 60 second timeout
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new Exception("Virus scan failed - cURL error: " . $error);
        }

        // if ($httpCode !== 200) {
        //     throw new Exception("Virus scan failed - HTTP " . $httpCode . ": " . $response);
        // }

        $scanResult = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            //throw new Exception("Invalid response from virus scanner: " . $response);
        }

        return $scanResult;
    }
	
	/**
	 * List Cloud Storage bucket objects with specified prefix.
	 *
	 * @param string $bucketName The name of your Cloud Storage bucket.
	 *        (e.g. 'my-bucket')
	 * @param string $directoryPrefix the prefix to use in the list objects API call.
	 *        (e.g. 'myDirectory/')
	 */
	function list_objects_with_prefix(string $directoryPrefix) {
		$bucket = $this->storage->bucket($this->bucketName);
		$options = ['prefix' => $directoryPrefix];
		
		$_matching_files = array();
		foreach ($bucket->objects($options) as $object) {			
			$_matching_files[] = $object->name();
		}
		
		return $_matching_files;
	}

    function uploadObject($objectName, $source) {
        $file = fopen($source, 'r');
        $bucket = $this->storage->bucket($this->bucketName);
        $object = $bucket->upload($file, [
            'name' => $objectName
        ]);
        if ($object) {
            return true;
        }
        printf('Uploaded %s to gs://%s/%s' . PHP_EOL, basename($source), $this->bucketName, $objectName);
    }
    
    function getObjectData($objectName) {

        /**
         * First we check if objectName is defined. 
         * If not just return "File Not Found" image
         */
        if (!$objectName) {
            $placeholderImagePath = 'templates/bootstrap/images/filenotfound.jpeg';
            if (file_exists($placeholderImagePath)) {
                $placeholderContent = file_get_contents($placeholderImagePath);
                $placeholderContentType = mime_content_type($placeholderImagePath);

                $this->sendSecureDownloadHeaders($placeholderContentType, strlen($placeholderContent), 'filenotfound.jpeg', true);
                echo $placeholderContent;
            } else {
                http_response_code(404);
                echo 'Placeholder image is missing.';
            }
            return;
        }

        // Next we try to fetch the file from GCP bucket
        $bucket = $this->storage->bucket($this->bucketName);
        $object = $bucket->object($objectName);

        // If file does not exist on the GCP bucket try fetching it from backup URL's
        if(!$object->exists()) {
            $result = fetchFileFromExternalUrls($objectName);

            if($result) {
                $fallbackType = is_array($result['content_type']) ? reset($result['content_type']) : $result['content_type'];
                $fallbackType = $this->normalizeContentType($fallbackType);
                $inlineAllowed = (strpos($fallbackType, 'image/') === 0 || $fallbackType === 'application/pdf');

                $this->sendSecureDownloadHeaders($fallbackType, strlen($result['data']), $objectName, $inlineAllowed);
            
                echo $result['data'];
                return;
            }

            // if file was not found in any of the backup URL's just show "File Not Found" image
            $this->getObjectData('');
            return;
        }
        
        // File was found in GCP bucket so we will fetch it from the bucket
        $contents = $object->downloadAsString();
        $info = $object->info();
        $contentType = isset($info['contentType']) ? $info['contentType'] : 'application/octet-stream';
        $contentType = $this->normalizeContentType($contentType);

        /**
         * Check if the content type is not an image or PDF
         * if not it will directly download the file
         * or else it will display it in the browser tab
         */
        $inlineAllowed = (strpos($contentType, 'image/') === 0 || $contentType === 'application/pdf');
        $this->sendSecureDownloadHeaders($contentType, strlen($contents), $objectName, $inlineAllowed);

        echo $contents;
    }

    // Gets file from GCPm, stores it in memory and returns the handle 
    function getCsvLogFile($objectName) {
        $bucket = $this->storage->bucket($this->bucketName);
        $object = $bucket->object($objectName);

        if($object->exists()) {
            $stream = $object->downloadAsStream();
            $resource = $stream->detach();
            $handle = fopen('php://temp', 'r+');
            stream_copy_to_stream($resource, $handle);
            rewind($handle);

            return $handle;
        } else {
            return fetchFileFromExternalUrls($objectName, true);
        } 
    }
    
    // Gets the file from GCP and return the file content as string
    function getCsvLogFileAsString($objectName) {
        $bucket = $this->storage->bucket($this->bucketName);
        $object = $bucket->object($objectName);

        if($object->exists()) {
            $content = $object->downloadAsStream();
            return $content;
        }
    }

    function deleteObject($objectName) {
        $bucket = $this->storage->bucket($this->bucketName);
        $object = $bucket->object($objectName);
        if($object->exists()) {
            $object->delete();
        }
    } 

    public function uploadExcelObject($objectName, $source) {
        $bucket = $this->storage->bucket($this->bucketName);
        $object = $bucket->upload($source, [
            'name' => $objectName
        ]);
        if ($object) {
            return true;
        }
    }

    public function getExcelPdfObjectData($objectName, $docType = 'excel') {
        // Next we try to fetch the file from GCP bucket
        $bucket = $this->storage->bucket($this->bucketName);
        $object = $bucket->object($objectName);
        
        // File was found in GCP bucket so we will fetch it from the bucket
        $contents = $object->downloadAsString();
        if($docType === 'excel') {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        } else {
            header('Content-type: application/pdf');
        }
        header('Content-Length: ' . strlen($contents));
        header('Content-Disposition: attachment; filename="' . basename($objectName) . '"');
        header('Cache-Control: max-age=0');

        echo $contents;

        // Delete the object from the GCP bucket after download
        $object->delete();
    }

    public function downloadFolderAsZip($objectList, $zipFileName){
        $bucket = $this->storage->bucket($this->bucketName);

        // Create a ZipArchive
        $zip = new ZipArchive();
        if ($zip->open($zipFileName, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            die("Could not open archive");
        }

        // List all objects in the specified folder
        foreach ($objectList as $objectName) {
            $object = $bucket->object($objectName);
            if($object->exists()) {
                // Download object data
                $fileContent = $object->downloadAsStream();
                // Add the file to the zip
                $zip->addFromString(basename($objectName), $fileContent);
                // Delete the object from the GCP bucket after download
                $object->delete();
            }
        }

        $zip->close();

        header('Content-Type: application/zip');
        header('Content-disposition: attachment; filename=' . basename($zipFileName));
        header('Content-Length: ' . filesize($zipFileName));

        readfile($zipFileName);
        unlink($zipFileName);
    }
}
