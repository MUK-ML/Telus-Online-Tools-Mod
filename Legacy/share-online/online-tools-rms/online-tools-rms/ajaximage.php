<?php
include "configuration.php";
include "storage.php";

$storage = new Storage();

//start session
Start_Session();

//check if session is active
if (!CheckSession(true)) {
	echo "Session expired.  Please re-login and try again.";
	exit();
}

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

#look for file upload error
if (!isset($_FILES['photoimg']) OR $_FILES['photoimg']['error'] !== 0) {
	echo "File upload failed.  Please try again.";
	exit();
}

#do we have matching csrf token?
if (!validate_csrf_token($_POST['token'])) {
	echo "Token expired.  Please refresh the page and try again.";
	exit();
}

//image resize function
// Function for resizing any jpg, gif, or png image files
function ak_img_resize($target, $newcopy, $ext, $max_w=600 ) {
    list($w_orig, $h_orig) = getimagesize($target);

    //if original width is bigger than $w, then resize
    if ($max_w < $w_orig) {
        $percentage = $max_w / $w_orig;
        $h = (int) ($h_orig * $percentage);
        $w = $max_w;
    } else {
        $h = $h_orig;
        $w = $w_orig;
    }

    $img = "";
    $ext = strtolower($ext);
    if ($ext == "gif") {
        $img = imagecreatefromgif($target);
    } elseif ($ext == "png") {
        $img = imagecreatefrompng($target);
    } else {
        $img = imagecreatefromjpeg($target);
    }
    $tci = imagecreatetruecolor($w, $h);
    // imagecopyresampled(dst_img, src_img, dst_x, dst_y, src_x, src_y, dst_w, dst_h, src_w, src_h)
    imagecopyresampled($tci, $img, 0, 0, 0, 0, $w, $h, $w_orig, $h_orig);

    if ($ext == "gif") {
        imagegif($tci, $newcopy);
    } elseif ($ext == "png") {
        imagepng($tci, $newcopy, 2);
    } else {
        imagejpeg($tci, $newcopy, 80);
    }
}

$ALLOWED_FILE_FORMATS = ["jpg", "png", "gif", "jpeg"];
$ALLOWED_FILE_SIZE = 1024 * 1024 * 2; // 2MB
$exif_imagetype_arr = array(
	'png' => 3,
	'gif' => 1,
	'jpg' => 2,
	'jpeg' => 2
);

$expected_content_types = [
    'image/jpeg',
    'image/png',
    'image/gif'
];

$finfo = new finfo(FILEINFO_MIME_TYPE);
$detected_content_type = $finfo->file($_FILES['photoimg']['tmp_name']);

if (!in_array($detected_content_type, $expected_content_types)) {
    echo "File type not allowed. Upload failed.";
    exit();
}

if (isset($_POST) and $_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_FILES["photoimg"]["name"];
	
	//remove null byte
	$name = str_replace("\0", "", trim($name));
	$name = str_replace(chr(0), "", $name);
	
    $size = $_FILES["photoimg"]["size"];
    
    if (strlen($name)) {
		//we get extension by last delimeter of "."
		$parts = explode('.', $name);
		$fileExtension = array_pop($parts);
		$txt = implode('.', $parts);
					
        if (in_array(strtolower($fileExtension), $ALLOWED_FILE_FORMATS)) {
			
			//check for matching file type
			// $_esif_imagetype_check = exif_imagetype($_FILES['photoimg']['tmp_name']);
            $imageInfo = getimagesize($_FILES['photoimg']['tmp_name']);
            $imageType = $imageInfo[2]; 
            if (!$imageType OR $exif_imagetype_arr[strtolower($fileExtension)] != $imageType) {
				echo "File error.  Please use another file and try again.";
				exit();
			}
				
            if ($size < $ALLOWED_FILE_SIZE) { 				
                $actual_image_name = $_POST["subject_id"] . "-temp-".uniqid()."." . strtolower($fileExtension);
                $tmp = $_FILES["photoimg"]["tmp_name"];
				
				//resize file width. default max width = 600px
                ak_img_resize($tmp, $tmp, $fileExtension);
				
				//remove all old temp files before we upload the new one to storage bucket
				$_matching_list = $storage->list_objects_with_prefix($diagram_cloud_folder . $_POST["subject_id"] . "-temp");

				if (!empty($_matching_list)) {
					foreach($_matching_list AS $_obj_name) {
						$storage->deleteObject($_obj_name);
					}
				}

                // Check for virus
				if (config_load('filescanner_status')==1) {
					//try default scanner
					$fileScanResult = $storage->scanFileForViruses($tmp);
					
					//if empty result came back, then we try alternative scanner url
					if(!isset($fileScanResult['scanDetails']['isInfected'])) {
						$fileScanResult = $storage->scanFileForViruses($tmp,config_load('filescanner_alt_url'));
					}
					
					// do we have scan result? if no, then report back to user
					if(!isset($fileScanResult['scanDetails']['isInfected'])) {
						echo "File scanner failed  Please contact administrator.";
						exit();	
					}
					elseif($fileScanResult['scanDetails']['isInfected'] == true) {
						echo "File is infected with virus. Upload failed.";
						exit();	
					}					
				}

                // Store Files on GCP Bucket
                $path = $diagram_cloud_folder;
                if ($storage->uploadObject($path . $actual_image_name, $tmp)) {
										$fileUrl = '/RMS/cloudObjectData.php?object=' . $path . $actual_image_name;
										echo "<div style='width: 50%;'>";
                    echo "<a href='". $fileUrl ."' target='_blank'><img src='". $fileUrl ."' style='max-width: 100%;max-height: 750px;'></a>";
										echo "</div>";
                    echo "<div id='image_file_name' style='display: none;'>". $actual_image_name ."</div>";
                } else {
                    echo "failed";
                }
            } else {
                echo "Image file size max 2 MB";
            }
        } else {
            echo "Invalid file format. Only support JPEG, GIF, PNG.";
        }
    } else {
        echo "Please select image.";
    }
    exit();
}
?>