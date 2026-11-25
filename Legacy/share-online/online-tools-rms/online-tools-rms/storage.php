<?php
require '/var/www/html/vendor/autoload.php';
use Google\Cloud\Storage\StorageClient;

class Storage {
    private $projectId;
    private $storage;
    private $bucketName;
    private $clamavFileScannerUrl;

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
	public function list_objects_with_prefix(string $directoryPrefix) {
		$bucket = $this->storage->bucket($this->bucketName);
		$options = ['prefix' => $directoryPrefix];
		
		$_matching_files = array();
		foreach ($bucket->objects($options) as $object) {			
			$_matching_files[] = $object->name();
		}
		
		return $_matching_files;
	}

    public function uploadObject($objectName, $source) {
        $file = fopen($source, 'r');
        $bucket = $this->storage->bucket($this->bucketName);
        $object = $bucket->upload($file, [
            'name' => $objectName
        ]);
        if ($object) {
            return true;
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

    public function getFileContents($objectName) {
        /**
         * First we check if objectName is defined. 
         * If not just return "File Not Found" image
         */
        $bucket = $this->storage->bucket($this->bucketName);
        $object = $bucket->object($objectName);

        if (!$objectName || !$object->exists()) {
            $placeholderImagePath = 'images/filenotfound.jpeg';
            if (file_exists($placeholderImagePath)) {
                $placeholderContent = file_get_contents($placeholderImagePath);
                return $placeholderContent;
            } else {
                http_response_code(404);
                echo 'Placeholder image is missing.';
            }
            return;
        }

        // Next we try to fetch the file from GCP bucket
        $contents = $object->downloadAsString();
        return $contents;
    }

    public function getObjectData($objectName) {
         $bucket = $this->storage->bucket($this->bucketName);
         $object = $bucket->object($objectName);

        /**
         * First we check if objectName is defined and if it exists in the bucket. 
         * If not just return "File Not Found" image
         */
        if (!$objectName || !$object->exists()) {
            $placeholderImagePath = 'images/filenotfound.jpeg';
            if (file_exists($placeholderImagePath)) {
                $placeholderContent = file_get_contents($placeholderImagePath);
                $placeholderContentType = mime_content_type($placeholderImagePath);
    
                header('Content-Type: ' . $placeholderContentType);
                header('Content-Length: ' . strlen($placeholderContent));
                echo $placeholderContent;
            } else {
                http_response_code(404);
                echo 'Placeholder image is missing.';
            }
            return;
        }
        
        // File was found in GCP bucket so we will fetch it from the bucket
        $contents = $object->downloadAsString();
        $info = $object->info();
        $contentType = $info['contentType'];

        /**
         * Check if the content type is not an image or PDF
         * if not it will directly download the file
         * or else it will display it in the browser tab
         */
        if (strpos($contentType, 'image/') !== 0 && $contentType !== 'application/pdf') {
            header('Content-Type: ' . $contentType);
            header('Content-Length: ' . strlen($contents));
            header('Content-Disposition: attachment; filename="' . basename($objectName) . '"');
        } else {
            header('Content-Type: ' . $contentType);
            header('Content-Length: ' . strlen($contents));
        }

        echo $contents;
    }

    public function deleteObject($objectName) {
        $bucket = $this->storage->bucket($this->bucketName);
        $object = $bucket->object($objectName);
        if($object->exists()) {
            $object->delete();
        }
    }

    public function renameUploadedFile($subDirectory, $currentFileName, $newFileName){
        // Get the source object from the bucket
        $bucket = $this->storage->bucket($this->bucketName);
        $object = $bucket->object($subDirectory.$currentFileName);
        
        // Rename the object
        $reNamedObj = $object->rename($subDirectory. $newFileName);
    }

    public function downloadFolderAsZip($objectList, $zipFileName){
        $bucket = $this->storage->bucket($this->bucketName);

        $downloadFileName = basename($zipFileName);
        $tmpDir = sys_get_temp_dir();
        if (!is_writable($tmpDir)) {
            error_log('[ZIP Download] Temp directory is not writable: ' . $tmpDir);
            http_response_code(500);
            echo 'Unable to create download package.';
            return;
        }

        $tmpZipBase = tempnam($tmpDir, 'rms_zip_');
        if ($tmpZipBase === false) {
            error_log('[ZIP Download] Failed to allocate temp file in: ' . $tmpDir);
            http_response_code(500);
            echo 'Unable to create download package.';
            return;
        }

        // tempnam creates a file; use the path with .zip extension for ZipArchive output.
        @unlink($tmpZipBase);
        $tmpZipPath = $tmpZipBase . '.zip';

        // Create a ZipArchive
        $zip = new ZipArchive();
        if ($zip->open($tmpZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            error_log('[ZIP Download] Could not open archive: ' . $tmpZipPath);
            http_response_code(500);
            echo 'Unable to create download package.';
            return;
        }

        // List all objects in the specified folder
        foreach ($objectList as $objectName) {
            $object = $bucket->object($objectName);
            if($object->exists()) {
                // Download object data as string bytes
                $fileContent = $object->downloadAsString();
                $fileName = basename($objectName);

                // Determine the folder inside the zip based on the filename
                if (strpos($fileName, '_Module') !== false) {
                    $folder = 'Module/';
                } elseif (strpos($fileName, '_Integration') !== false) {
                    $folder = 'Integration/';
                } elseif (strpos($fileName, '_Standalone') !== false) {
                    $folder = 'Standalone/';
                } else {
                    $folder = 'Other/';
                }

                // Add the file to the corresponding folder in the zip
                if ($zip->addFromString($folder . $fileName, $fileContent) === false) {
                    error_log('[ZIP Download] Failed to add file to ZIP: ' . $objectName);
                }
                // Delete the object from the GCP bucket after download
                $object->delete();
            }
        }

        if ($zip->close() !== true) {
            error_log('[ZIP Download] Failed to finalize archive: ' . $tmpZipPath);
            http_response_code(500);
            echo 'Unable to create download package.';
            return;
        }

        if (!file_exists($tmpZipPath)) {
            error_log('[ZIP Download] Archive file not found after close: ' . $tmpZipPath);
            http_response_code(500);
            echo 'Unable to create download package.';
            return;
        }

        // Clear buffered output so binary ZIP stream is not corrupted.
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $downloadFileName . '"');
        header('Content-Length: ' . filesize($tmpZipPath));

        readfile($tmpZipPath);
        @unlink($tmpZipPath);
        exit;
    }
}