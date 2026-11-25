<?php
/**
* $Id: class.attachments.php 252 2020-02-24 20:18:34Z x119808 $
* Class for application attachments and files
*
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		IssuesTracker
* @subpackage	Modules
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Class definition
* @package IssuesTracker
* @subpackage Modules
*/
class Attachments extends Data{	
	/** 
	* Figure out the MIME type (if not specified)
	* Array
	*/
	var $knownMimeTypes = array(
		"png"	=> "image/png",
		"gif"	=> "image/gif",
		"jpg"	=> "image/jpeg",
		"jpeg"	=> "image/jpeg",
		"zip"	=> "application/zip",
		"gz"	=> "application/gzip",
		"rar"	=> "application/x-rar",
		"bz2"	=> "application/x-bzip2",
		"csv"	=> "text/plain",
		"xlsx"	=> "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
		"xls" => "application/vnd.ms-excel",
		"txt"	=> "text/plain",
		"docx"	=> "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
		"doc" => "application/msword",
		"ppt" => "application/vnd.ms-powerpoint",
		"pdf" 	=> "application/pdf",
		"webm"	=> "video/x-matroska",
		"mp4"	=> "video/mp4",			
		"mov"	=> "video/quicktime",
		"pcap"	=> "application/vnd.tcpdump.pcap",
	);	
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $vars;
		
		// Set class vars
		$this->module = $vars['module']; 
		$this->action = $vars['action'];
		// Load user preferences
		$preferences = app_get_users_preferences($_SESSION['userId']);
		// Load dictionaries to use
		$this->lang = file_load_dictionary(array('issues'),$preferences['language']);
		
		// Check permission
		app_check_permission( $_SESSION['groupId'],$this->module,$this->action );
		
		// Get the action to execute
		switch( $this->action ){
			case('download'):
				self::Download();
			break;
			case('delete'):
				self::Delete();
			break;
			case('deleteTempUpload'):
				self::DeleteTempUpload();
			break;			
			case('downloadpdf'):
				self::DownloadPdf();
			break;		
			default:
				trigger_error("There is no action defined, please contact the System Administrator", E_USER_ERROR);
			break;
		}
	}
	/**
	 * Gets the file requested for downloading
	 * 
	 * @return void
	 * @param int File ID
	 * @param bool True if we are retrieving data locally and not for AJAX request
	 * @param array Fields to retrieve if none we select all
	 */
	function GetFile( $fileId,$local=false,$getFields=array() ){
		global $DB_SECURE,$vars;
		
		$fileId = empty($fileId)?0:$fileId;
		
		if( !$fileId ){
			if (!$local){
				echo 0;
				system_garbage_collection();
				exit();
			}else{
				return false;
			}
		}

		$fields = '*';
		if (count($getFields) > 0) {
			$fields = implode(',', $getFields);
		}
		
		$queryArray = [
			'query' => "SELECT {$fields} FROM " . TBL_PREFIX . "attachments WHERE attachment_id=?",
			'queryParams' => [$fileId],
			'queryParamsType' => "s"
		];

		parent::GetData_secure( $queryArray );		
		// Convert to assoc. array
		$this->data = $this->data[0];		
		// Return with data loaded in class
		if( $local ) return true;		
		// Return data in JSON format so Mootools can handle it
		echo json_encode( $this->data );		
		//
		system_garbage_collection();
		exit();
	}
	/**
	 * Download requested file
	 * @returns void
	 */
	private function Download(){
		global $DB,$vars,$Session;
		//@ob_end_clean();
				
		#do we have matching csrf token?
		if (!validate_csrf_token($_GET['token'])) {	
			$Session->AssignVars( array('lastMessage'=>'Token expired.  Please click on download link and try again.') );	
			html_send_header( 'index.php?module=issues&action=edit&issueID='.$_GET['issueID']);
		}
		
		if(ini_get('zlib.output_compression'))
			ini_set('zlib.output_compression', 'Off');
		set_time_limit ( 0 );
		
		self::GetFile( $vars['fileId'],true );
		$fileInfo = $this->data;
		
		if ( $fileInfo['attachment_id']<1 ){
			trigger_error("The file could not be found. Contact the System Administrator", E_USER_ERROR);
		}

		// Download file from Google cloud storage bucket
		include_once('class.storage.php');
		$gcpStorage = new Storage();
		$downloadResult = $gcpStorage->downloadObject($fileInfo['filename'], $fileInfo['real_filename']);

		/**
		 * if $downloadResult is false that means file was not found on cloud storage
		 * As a fallback check inside the uploads folder
		 */
		if(!$downloadResult){
			$type = $this->knownMimeTypes[$fileInfo['file_ext']];		
			$file = 'upload/projects/'.$fileInfo['filename'];//.'.'.$fileInfo['file_ext'];
			
			//if file does not exist in upload/projects folder, try attachment_backup_url from configuration table
		if (!file_exists($file)) {
			$file_found = false;
			
			//attachment backup urls using ";" as delimiter
			$attachment_backup_url = explode(";",config_load('attachment_backup_url')); 
			foreach($attachment_backup_url As $_url) {
				$file = $_url.$fileInfo['filename'];
				$file_headers = @get_headers($file);
				if ($file_headers[0]!= 'HTTP/1.1 404 Not Found') {
					$file_found = true;
					break;
				}
			}
			
			//trigger header if couldn't find file in all attachment backup urls
			if (!$file_found) {
				trigger_error("The file could not be found. Contact the System Administrator.", E_USER_ERROR);
			}
		}
		
		//
		header('Content-Type: ' . $type);
		header('Content-Disposition: attachment; filename="'.$fileInfo['real_filename'].'"');
		header("Content-Transfer-Encoding: binary");
		header('Accept-Ranges: bytes');
		// The three lines below basically make the download non-cacheable
		header("Cache-control: private");
		header('Pragma: private');
		header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
		
		// multipart-download and download resuming support
		if(isset($_SERVER['HTTP_RANGE'])){
			list($a, $range) = explode("=",$_SERVER['HTTP_RANGE'],2);
			list($range) = explode(",",$range,2);
			list($range, $rangeEnd) = explode("-", $range);
			$range=intval($range);
			
			if(!$rangeEnd) {
				$rangeEnd=$size-1;
			} else {
				$rangeEnd=intval($rangeEnd);
			}
			 
			$newLength = $rangeEnd-$range+1;
			header("HTTP/1.1 206 Partial Content");
			header("Content-Length: $newLength");
			header("Content-Range: bytes".$range-$rangeEnd/$fileInfo['filesize']);
		} else {
			$newLength = $fileInfo['filesize'];
			header("Content-Length: ".$fileInfo['filesize']);
		}

		/* output the file itself */
		$chunksize = 1*(1024*1024); //you may want to change this
		$bytesSend = 0;
		if ($file = fopen($file, 'r')){
			if(isset($_SERVER['HTTP_RANGE']))
				fseek($file, $range);
			 
			while(!feof($file) && (!connection_aborted()) && ($bytesSend<$newLength) ){
				$buffer = fread($file, $chunksize);
				print($buffer); //echo($buffer); // is also possible
				flush();
				$bytesSend += strlen($buffer);
			}
			fclose($file);
		}else{
			die('Error - can not open file.');
		}

		// Audit
		app_audit($this->lang['system_audit_attachment_downloaded']);
			
			system_garbage_collection();		
			exit();
		}
	}
	/**
	 * Deletes a file from the server and the database
	 * @return bool True when file deleted
	 */
	private function Delete(){
		global $DB_SECURE,$vars;
		
		$type = 'json';
		
		self::GetFile( $vars['fileId'],true );
		$fileInfo = $this->data;

		if ( $fileInfo['attachment_id']<1 ){
			$error = 'Not found'.$fileInfo['attachment_id'];
		}
		
		//capture previous attachments before deleting
		$sql_query = "
			SELECT real_filename 
			FROM " . TBL_PREFIX . "attachments
			WHERE related_id = ?";

		$sqlParams = [(int)$fileInfo['related_id']];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		$rows = $result->findAll();

		$realValue = '';
		foreach ($rows as $row) {
			$realValue .= $row['real_filename'];
		}

		if ($realValue != '') 
			$realValue = substr($realValue,0,-2);
		
		if( !$error ){
			// Uploading file to GCP Storage Bucket
			include_once('class.storage.php');
			$gcpStorage = new Storage();
			$gcpStorage->deleteObject($fileInfo['filename']);
	
			// Delete from the database
			$sql_query = "
				DELETE FROM " . TBL_PREFIX . "attachments 
				WHERE attachment_id = ?";

			$sqlParams = [(int)$fileInfo['attachment_id']];
			$sqlParamsType = "i";

			$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
		}
		
		//create history
		$history[] = array(
			'issue_id' 			=> (int)$fileInfo['related_id'],	
			'changed_field' => (string)$this->lang['issues_upload_attachments'], #check the dictionary
			'old_value' 		=> (string)$realValue,
			'date_changed' 	=> (int)time(),
			'user_id' 			=> (int)$_SESSION['userId'],					
		);
		// Make a database multi insert
		parent::MultiInsert( TBL_PREFIX.'issues_history',$history );
				
		// JSON return, for AJAX request
		if( $error ){
			$return = array(
				'status' 	=> '0',
				'error'		=> $error,
			);
		}else{
			$return = array(
				'status'=> '1',
				'file'	=> $fileInfo['real_filename'],
			);			
		}
		
		// Audit
		app_audit($this->lang['system_audit_attachment_deleted']);
		
		unset($fileInfo);
		// Return data in JSON format so Mootools can handle
		echo json_encode( $return );
		
		system_garbage_collection();
		exit();
	}
	/**
	 * Deletes a file from the database for temp upload
	 * @return bool True when file deleted
	 */
	private function DeleteTempUpload() {
    global $DB_SECURE, $vars;

    // Check if file exists in database
    $sql_query = "
			SELECT file_hash 
			FROM " . TBL_PREFIX . "attachments_temp
			WHERE file_hash = ?";

    $sqlParams = [$vars['file_hash']];
    $sqlParamsType = "s";

    $result = $DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);

    if ($result->getAffectedRows() > 0) {
			// Delete row from the database
			$delete_query = "
				DELETE FROM " . TBL_PREFIX . "attachments_temp 
				WHERE file_hash = ?";

			$deleteParams = [$vars['file_hash']];
			$deleteParamsType = "s";

			$DB_SECURE->query($delete_query, $deleteParams, $deleteParamsType);
    }

    // Removing file from GCP Storage Bucket
    include_once('class.storage.php');
    $gcpStorage = new Storage();
    $gcpStorage->deleteObject($vars['bucketFileName']);

    // JSON return, for AJAX request
    if ($error) {
			$return = [
				'status'  => '0',
				'error'   => $error,
			];
    } else {
			$return = [
				'status'  => '1',
				'fileHash'=> $vars['file_hash'],
			];
    }

    // Return data in JSON format so Mootools can handle
    echo json_encode($return);

    system_garbage_collection();
    exit();
	}

	/**
	 * Download requested pdf file
	 * @returns void
	 */
	private function DownloadPdf(){
		global $vars;

	 	@ob_end_clean();
		
		if ( empty( $vars['file'] ) ){
			trigger_error("The file could not be found. Contact the System Administrator", E_USER_ERROR);
		}
		
		$file = 'export/pdf/'.$vars['file'];
		$fileInfo['file_ext'] = substr($file, strrpos($file, '.') + 1);;
		$fileInfo['filesize'] = filesize($file);
		$type = $this->knownMimeTypes[$fileInfo['file_ext']];
		//
		header('Content-Type: ' . $type);
		header('Content-Disposition: attachment; filename="'.$vars['file'].'"');
		header("Content-Transfer-Encoding: binary");
		header('Accept-Ranges: bytes');
		// The three lines below basically make the download non-cacheable
		header("Cache-control: private");
		header('Pragma: private');
		header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
		
		// multipart-download and download resuming support
		if(isset($_SERVER['HTTP_RANGE'])){
			list($a, $range) = explode("=",$_SERVER['HTTP_RANGE'],2);
			list($range) = explode(",",$range,2);
			list($range, $rangeEnd) = explode("-", $range);
			$range=intval($range);
			
			if(!$rangeEnd) {
				$rangeEnd=$size-1;
			} else {
				$rangeEnd=intval($rangeEnd);
			}
			 
			$newLength = $rangeEnd-$range+1;
			header("HTTP/1.1 206 Partial Content");
			header("Content-Length: $newLength");
			header("Content-Range: bytes".$range-$rangeEnd/$fileInfo['filesize']);
		} else {
			$newLength = $fileInfo['filesize'];
			header("Content-Length: ".$fileInfo['filesize']);
		}
		/* output the file itself */
		$chunksize = 1*(1024*1024); //you may want to change this
		$bytesSend = 0;
		if ($file = fopen($file, 'r')){
			if(isset($_SERVER['HTTP_RANGE']))
				fseek($file, $range);			 
			while(!feof($file) && (!connection_aborted()) && ($bytesSend<$newLength) ){
				$buffer = fread($file, $chunksize);
				print($buffer); //echo($buffer); // is also possible
				flush();
				$bytesSend += strlen($buffer);
			}
			fclose($file);
		}else{
			die('Error - can not open file.');
		}
		// Audit
		app_audit($this->lang['system_audit_pdf_downloaded']);		
		system_garbage_collection();		
		exit();
	}
}
?>