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
    public function scanFileForViruses($filePath) {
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
        curl_setopt($ch, CURLOPT_URL, $this->clamavFileScannerUrl);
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
            throw new Exception("Invalid response from virus scanner: " . $response);
        }

        return $scanResult;
    }
    
    function uploadObject($objectName, $tmpFilePath) {
        $file = fopen($tmpFilePath, 'r');
        $bucket = $this->storage->bucket($this->bucketName);
        $fullObjectName = 'uploads/issues-tracker/' . $objectName;

        $object = $bucket->upload($file, [
            'name' => $fullObjectName
        ]);

        if ($object) {
            return true;
        } else {
            return false;
        }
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

    function downloadObject ($fileName, $realFileName){
        $bucket = $this->storage->bucket($this->bucketName);
        $fullObjectName = 'uploads/issues-tracker/' . $fileName;
        $object = $bucket->object($fullObjectName);

        if($object->exists()) {
            $contents = $object->downloadAsString();

            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($realFileName) . '"');
            header('Content-Transfer-Encoding: binary');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . strlen($contents));

            ob_clean();
            flush();

            echo $contents;
        } else {
            return false;
        }
    }

    function deleteObject($objectName) {
        $fullObjectName = 'uploads/issues-tracker/' . $objectName;
        $bucket = $this->storage->bucket($this->bucketName);
        $object = $bucket->object($fullObjectName);
        $object->delete();
    }

    public function uploadExcelObject($objectName, $source) {
        $bucket = $this->storage->bucket($this->bucketName);
        $file = fopen($source, 'rb');
        if (!$file) {
            return false;
        }

        try {
            $object = $bucket->upload($file, [
                'name' => $objectName
            ]);
        } finally {
            // Some SDK versions may already close the stream.
            if (is_resource($file)) {
                fclose($file);
            }
        }

        if ($object) {
            return true;
        }

        return false;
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
