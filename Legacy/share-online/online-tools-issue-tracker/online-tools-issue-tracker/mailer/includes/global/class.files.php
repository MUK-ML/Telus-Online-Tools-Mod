<?
/**
* $Id: class.files.php 52 2009-07-07 20:33:06Z x124246 $
* Files and Images class file
*
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Classes
* @subpackage	Files
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Files handler class
*
* This class handles files and images operations
*
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @package		Classes
* @subpackage	Files&Images
*/
Abstract class Files{

	var $imageField = '';
	var $imagePath = '';
	var $maxWidth = 0;
	var $maxHeight = 0;
	/**
	* real|unique|unique_ext
	*/
	var $fileNameType = 'unique_ext';
	var $allowedFileSize = 1024;
	var $allowedExtensions = array('jpg','gif','png','flv','swf','zip','doc','zip','xls');
	var $errorMessage = '';
	var $uploadFileType = 'document';
	
	/**
	* Search a directory and its contents
	*
	* @author		Alexander Guevara (Alexander.Guevara@telus.com)
	* @returns array Path  content
	* @param string Path to browse
	* @param string How deep to browse (-1=unlimited)
	* @param string Search Mode ["FULL"|"DIRS"|"FILES"]
	* @param int void Must not be defined
	*/
	function search_dir ( $path , $maxDepth = -1 , $mode = "DIRS" , $d = 0 ){
	   
	   if ( substr ( $path , strlen ( $path ) - 1 ) != '/' ) { $path .= '/' ; }      
	   $dirList = array () ;
	   if ( $mode != "FILES" ) { $dirlist[] = $path ; }
	   if ( $handle = @opendir ( $path ) ){
	       while ( false !== ( $file = readdir ( $handle ) ) ){
	           if ( $file != '.' && $file != '..' ){
	               $file = $path . $file ;
	               if ( ! is_dir ( $file ) ) { if ( $mode != "DIRS" ) { $dirList[] = $file ; } }
	               elseif ( $d >=0 && ($d < $maxDepth || $maxDepth < 0) ){
	                   $result = self::search_dir ( $file . '/' , $maxDepth , $mode , $d + 1 ) ;
	                   $dirList = array_merge ( $dirList , $result ) ;
	               }
	       }
	       }
	       closedir( $handle ) ;
	   }
	   if ( $d == 0 ) { natcasesort ( $dirList ) ; }
	   return ( $dirList ) ;
	}
	/**
	* Upload an image to the server
	* @author		Alexander Guevara (Alexander.Guevara@telus.com)
	* @returns array File specs
	*/
	function send_to_server(){
		global $_FILES;
		
		// Only if we want to upload something
		if( $_FILES[$this->imageField]['tmp_name'] ){
			
			// Require attachment upload functions.. thanks to phpbb
			$upload = new fileupload();
			$upload->set_allowed_extensions($this->allowedExtensions);
	
			$file = ($local) ? $upload->local_upload($local_storage, $local_filedata) : $upload->form_upload($this->imageField);
	
			if ($file->init_error){
				$this->errorMessage = $file->error[0];
				return false;
			}
	
			// Check image size if image (only if we want to upload an image file)
			if( $this->uploadFileType === 'image' ){
				if( $maxwidth && $maxheight ){
					$file->upload->set_allowed_dimensions(($this->maxWidth-1),($this->maxHeight-1), ($this->maxWidth+1), ($this->maxHeight+1));
				}
			}
	
			// Set the max filesize
			$file->upload->set_max_filesize($this->allowedFileSize);
	
			// Clean the filename
			$file->clean_filename($this->fileNameType);
			
			// Move the file to server
			$file->move_file( $this->imagePath,true,false,0777 );
	
			// Is there an error?
			if (sizeof($file->error)){
				$file->remove();
				$this->get_error_type( $file->errorType );
				return -1;
			}
			
			unset($upload);
			
			return $file;
		}
		
		return false;
	}
	/**
	 * 
	 * @param $type
	 * @return unknown_type
	 */
	protected function get_error_type($type){
		switch( $type ){
			case('image_dimentions'):
				$this->errorMessage = sprintf(string_get_word('error_image_wrong_size'),$this->maxHeight,$this->maxWidth);
			break;
			case('disallowed_extension'):
				$this->errorMessage = sprintf(string_get_word('error_image_disallowed_extension'));
			break;
			case('cant_copy'):
				$this->errorMessage = sprintf(string_get_word('error_image_file_upload_cant_copy'));
			break;
		}
		
		return true;
	}
}
?>