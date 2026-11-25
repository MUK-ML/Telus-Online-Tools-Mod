<?php
require '/var/www/html/vendor/autoload.php';
use Google\Cloud\Storage\StorageClient;
use Psr\Http\Message\StreamInterface;
use ZipStream\ZipStream;

class Storage {
    private $projectId;
    private $storage;
    private $bucketName;

    public function __construct() {
        $projectIdFromEnv = getenv('PROJECT_ID');
        $bucketNameFromEnv = getenv('BUCKET_NAME');

        $this->projectId = $_SERVER['PROJECT_ID'] ?? ($projectIdFromEnv !== false ? $projectIdFromEnv : null);
        $this->bucketName = $_SERVER['BUCKET_NAME'] ?? ($bucketNameFromEnv !== false ? $bucketNameFromEnv : null);

        $config = [];
        if (!empty($this->projectId)) {
            $config['projectId'] = $this->projectId;
        }

        $this->storage = new StorageClient($config);
    }

    private function getBucket() {
        if (empty($this->bucketName)) {
            throw new RuntimeException('Storage bucket is not configured. Set BUCKET_NAME in the runtime environment.');
        }

        return $this->storage->bucket($this->bucketName);
    }

    public function uploadObject($objectName, $source) {
        $bucket = $this->getBucket();
        $object = $bucket->upload($source, [
            'name' => $objectName
        ]);
        if ($object) {
            return true;
        }
    }

    public function getObjectData($objectName) {
        // Next we try to fetch the file from GCP bucket
        $bucket = $this->getBucket();
        $object = $bucket->object($objectName);
        
        // File was found in GCP bucket so we will fetch it from the bucket
        $contents = $object->downloadAsString();
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Length: ' . strlen($contents));
        header('Content-Disposition: attachment; filename="' . basename($objectName) . '"');
        header('Cache-Control: max-age=0');

        echo $contents;

        // Delete the object from the GCP bucket after download
        $object->delete();
    }

    function downloadFolderAsZip($objectList, $zipFileName){
        $bucket = $this->getBucket();

        $zip = new ZipStream(
            outputName: basename($zipFileName),
            sendHttpHeaders: true,
            contentType: 'application/zip'
        );

        // List all objects in the specified folder
        foreach ($objectList as $objectName) {
            $object = $bucket->object($objectName);
            if($object->exists()) {
                // Download object data
                $fileContent = $object->downloadAsStream();

                // Add the file to the zip stream
                if ($fileContent instanceof StreamInterface) {
                    $zip->addFileFromPsr7Stream(
                        fileName: basename($objectName),
                        stream: $fileContent
                    );
                } else {
                    $zip->addFileFromStream(
                        fileName: basename($objectName),
                        stream: $fileContent
                    );
                }

                // Delete the object from the GCP bucket after download
                $object->delete();
            }
        }

        $zip->finish();
    }
}