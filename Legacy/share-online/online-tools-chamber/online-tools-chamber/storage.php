<?php
require '/var/www/html/vendor/autoload.php';
use Google\Cloud\Storage\StorageClient;

class Storage {
    private $projectId;
    private $storage;
    private $bucketName;

    public function __construct() {
        $this->projectId = $_SERVER['PROJECT_ID'];
        $this->bucketName = $_SERVER['BUCKET_NAME'];
        $this->storage = new StorageClient([
            'projectId' => $this->projectId
        ]);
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

    public function getObjectData($objectName) {

        /**
         * First we check if objectName is defined. 
         * If not just return "File Not Found" image
         */
        if (!$objectName) {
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

        // Next we try to fetch the file from GCP bucket
        $bucket = $this->storage->bucket($this->bucketName);
        $object = $bucket->object($objectName);

        // If file does not exist on the GCP bucket try fetching it from backup URL's
        if(!$object->exists()) {
            echo "FILE NOT FOUND";
            return;
            $result = fetchFileFromExternalUrls($objectName);

            if($result) {
                header('Content-Disposition: attachment; filename="' . basename($objectName) . '"');
                header('Content-Type: ' . $result['content_type']);
                header('Content-Length: ' . strlen($result['data']));
            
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
        if ($reNamedObj) {
            // $reNamedObj->update(['acl' => [['entity' => 'allUsers', 'role' => 'READER'] ]]);
            echo "Object Renamed";
        }
    }

    public function downloadFolderAsZip($objectList, $zipFileName){
        $bucket = $this->storage->bucket($this->bucketName);
        $downloadName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string)$zipFileName));
        if ($downloadName === '' || $downloadName === '.' || $downloadName === DIRECTORY_SEPARATOR) {
            $downloadName = 'download.zip';
        }
        $temporaryZipPath = tempnam(sys_get_temp_dir(), 'chamber-');
        if ($temporaryZipPath === false) {
            http_response_code(500);
            return;
        }

        // Create a ZipArchive
        $zip = new ZipArchive();
        if ($zip->open($temporaryZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            @unlink($temporaryZipPath);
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
        header('Content-disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . filesize($temporaryZipPath));

        readfile($temporaryZipPath);
        unlink($temporaryZipPath);
    }

}
