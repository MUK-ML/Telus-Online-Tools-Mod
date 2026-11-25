<?php
/**
* @ignore
* Files related functions
*/
/**
* Search a directory and its contents
*
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @returns array Path content
* @param string Path to browse
* @param string How deep to browse (-1=unlimited)
* @param string Search Mode ["FULL"|"DIRS"|"FILES"]
* @param int void Must not be defined
*/
function files_search_dir ( $path , $maxDepth = -1 , $mode = "DIRS" , $d = 0,$exclude=array() ){
	 if ( substr ( $path , strlen ( $path ) - 1 ) != '/' ) { $path .= '/' ; }      	 	 
	 $dirList = array () ;
	 if ( $mode != "FILES" ) { $dirlist[] = $path;}	 
	 if ( $handle = @opendir ( $path ) ){			 
		 while ( false !== ( $file = readdir ( $handle ) ) ){
				if ( $file != '.' && $file != '..' && $file != '.svn' ){
					$file = $path . $file ;
					if ( ! is_dir ( $file ) ) {
						if ( $mode != "DIRS" ) {							
							if( !in_array(files_get_extension($file),$exclude) ){
								$dirList[] = $file ;
							}
						}else{
							if( !in_array($path,$dirList) )
								$dirList[] = $path ; 
						}
				}elseif ( $d >=0 && ($d < $maxDepth || $maxDepth < 0) ){					
					$result = files_search_dir ( $file . '/' , $maxDepth , $mode , $d + 1,$exclude ) ;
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
* Deletes a folder (tree)
*
* @param string Directory path
* @param bool Delete directory [false=delete]
*/
function files_delete_folder( $directory, $empty=false ){
	#if the path has a slash at the end we remove it here
	if(substr($directory,-1) == '/'){
		$directory = substr($directory,0,-1);
	}
	#if the path is not valid or is not a directory ...
	if( !file_exists($directory) || !is_dir($directory) ){
		return false;

	#if the path is not readable
	}elseif(!is_readable($directory)){		
		return false;
	#else if the path is readable
	}else{
		#we open the directory
		$handle = opendir( $directory );
		#and scan through the items inside
		while ( false!== ($item = readdir($handle)) ){
			#if the filepointer is not the current directory
			#or the parent directory
			if($item != '.' && $item != '..' && $item != '.svn' ){
				#we build the new path to delete
				$path = $directory.'/'.$item;
				#if the new path is a directory
				if(is_dir($path)){
					#we call this function with the new path
					files_delete_folder($path);
				#if the new path is a file
				}else{
					#we remove the file
					unlink($path);
				}
			}
		}
		#close the directory
		closedir($handle);
		#if the option to empty is not set to true
		if( $empty == false ){
			#try to delete the now empty directory
			if(!rmdir($directory)){
				#return false if not possible
				return false;
			}
		}
		#return success
		return true;
	}
}
/**
* Cleans destination filename
* 
* @param real|unique|unique_ext $mode real creates a realname, filtering some characters, lowering every character. Unique creates an unique filename
* @param string $prefix Prefix applied to filename
* @access public
*/
function files_clean_filename($name,$extension,$mode = 'unique', $prefix = ''){
	switch ($mode){
		case 'real':
			// Remove every extension from filename (to not let the mime bug being exposed)
			if (strpos($name, '.') !== false){
				$name = substr($name, 0, strpos($name, '.'));
			}

			// Replace any chars which may cause us problems with _
			$bad_chars = array("'", "\\", ' ', '/', ':', '*', '?', '"', '<', '>', '|');

			$name = rawurlencode(str_replace($bad_chars, '_', strtolower($name)));
			$name = preg_replace("/%(\w{2})/", '_', $name);

			$name = $prefix . $name . '.' . $extension;
		break;

		case 'unique':
			$name = $prefix . md5(string_unique_id());
		break;
		
		case 'unique_ext':
		default:
			$name = $prefix . md5(string_unique_id()) . '.' . $extension;
		break;
	}
	return $name;
}
/**
* Gets a filename extension
*/
function files_get_extension( $filename ){
	if (strpos($filename, '.') === false){
		return '';
	}
	$filename = explode('.', $filename);
	return array_pop($filename);
}
/**
*
*/
function files_get_filename($filename){
	if (strpos($filename, '.') === false){
		return '';
	}
	$filename = explode('.', $filename);
	array_pop($filename);									
	return array_pop($filename);									
}
/**
* Get mimetype. Utilize mime_content_type if the function exist.
* Not used at the moment...
*/
function files_get_mimetype( $filename ){
	$mime_types = parse_ini_file(pathinfo(__FILE__, PATHINFO_DIRNAME).'/mime-types.ini');	
	$mime_type = '';
	/*if (function_exists('mime_content_type')){
		$mime_type = mime_content_type($filename);
	}*/	
	$mime_type = $mime_types[files_get_extension($filename)];	
	// Some browsers choke on a mimetype of application/octet-stream
	if (!$mime_type || $mime_type == 'application/octet-stream'){
		$mime_type = 'application/octetstream';
	}
	return $mime_type;
}
/**
* Get filesize
*/
function files_get_filesize($filename){
	return @filesize($filename);
}
/**
* Check if file is an image (mimetype)
*
* @return true if it is an image, false if not
*/
function files_is_image($mimetype){
	return (strpos($mimetype, 'image/') !== false) ? true : false;
}
/**
*
*/
function files_dir_folder_size($path){
  if(!file_exists($path)) return 0;
  if(is_file($path)) return filesize($path);
  $ret = 0;
  foreach(glob($path."/*") as $fn)
    $ret += files_dir_folder_size($fn);
  return $ret;
}
/**
* Compress a file into ZIP file
* Requires PHP 5+
*
* @param string type [Folder | File]
* @param string File name or File path (DIR). This must be the full path to the file
* @return bool True when file zip
*/
function files_compress_zip( $type,$file_name ){
	#We need PHP 5+ for ZIPARCHIVE functions	
	#$files = array();
	#
	if( $type==_ZIP_FOLDER ){#folder
		if ( substr ( $file_name , strlen ( $file_name ) - 1 ) != '/' ) { $file_name .= '/' ; }
		$file_zip_name = array_slice(explode('/',$file_name),-2,1);
		$file_zip_name = $file_name.$file_zip_name[0].'.zip';
		$files = files_search_dir( $file_name,-1,_FOLDERS_SEARCH_FILE,0,array('html') );
	}else{
		$file_zip_name = $file_name.'.zip';
		$files = array( $file_name );
	}
	#
	if( class_exists (ZipArchive) ){
		$zip = new ZipArchive();
		if ($zip->open( $file_zip_name, ZIPARCHIVE::CREATE | ZIPARCHIVE::OVERWRITE )!==true ){
			return false;
		}
		#Add readme file
		$zip->addFromString("readme.txt",sprintf( string_get_word('system_compress_readme'),config_load( 'site_application_name' ) ) );
		#Add original file
		foreach( $files as $file ){
			$path = str_replace( $file_name,'',$file );
			#
			$folder = pathinfo($path, PATHINFO_DIRNAME);
			if ( $folder != '.' && $folder != '../' ){
				if( !$exists[ $folder ] ){
					$exists[ $folder ] = true;
				}
			}
			#
			if ( $folder != '.' && $folder != '../' ){
				$zip->addFile( $file,$folder.'/'.basename($file) );
			}else{
				$zip->addFile( $file,basename($file) );
			}
		}
		$zip->setArchiveComment( sprintf( string_get_word('system_compress_readme'),config_load( 'site_application_name' ) ) );
		$zip->close();
		$zip = null;
	}else{
	
	}
	return true;
}
/**
* Uncompress a file
* Requires PHP 5+
*
* @return bool True when file unzip
*/
function files_uncompress_zip( $file,$destination ){
	#
	if ( substr ( $destination , strlen ( $destination ) - 1 ) != '/' ) { $destination .= '/' ; }      	 
	#
	$zipped = false;
	$zip = new ZipArchive;
	if ( $zip->open( $file ) === TRUE ){
		$zip->extractTo( $destination );
		$zip->close();
		$zipped = true;
	} else {
		$zipped = false;
	}
	return $zipped;
}
/**
* Compress a text file into GZ
*/
function files_compress_gz ($in, $out, $param=1){
    if (!file_exists ($in) || !is_readable ($in))
      return false;
    if ((!file_exists ($out) && !is_writable (dirname ($out)) || (file_exists($out) && !is_writable($out)) ))
      return false;
   
    if( function_exists(gzopen) ){
			$in_file = fopen ($in, "rb");
			if (!$out_file = gzopen ($out, "wb".$param)) {
				return false;
			}   
			while (!feof ($in_file)) {
				$buffer = fgets ($in_file, 4096);
				gzwrite ($out_file, $buffer, 4096);
			}
			fclose ($in_file);
			gzclose ($out_file);   
		}  
    return true;
}
/**
* Creates a thumbnail
*
* @param string Image source
*/
function files_image_make_thumb( $src,$dest,$desired_width ){
	#
	$image_quality = 100;
	$file_entension = files_get_extension( $src );
	
	if( !function_exists( 'imagecreatefromjpeg' ) ) return false;
	
	# read the source image
	switch( $file_entension ){
		case('jpg'):
			$source_image = @imagecreatefromjpeg( $src );
		break;
		case('png'):
			$source_image = @imagecreatefrompng( $src );
		break;
		case('gif'):
			$source_image = @imagecreatefromgif( $src );
		break;
	}	
	$width = @imagesx( $source_image );
	$height = @imagesy( $source_image );
	# find the "desired height" of this thumbnail, relative to the desired width 
	$desired_height = floor( $height*( $desired_width/$width ) );
	# create a new, "virtual" image
	$virtual_image = @imagecreatetruecolor( $desired_width,$desired_height );			
	if ( ( $file_entension == 'gif') || ( $file_entension == 'png' ) ) {
		$trnprt_indx = @imagecolortransparent( $source_image );
		# if we have a specific transparent color
		if ($trnprt_indx >= 0) {
			# get the original image's transparent color's RGB values
			$trnprt_color = @imagecolorsforindex($source_image, $trnprt_indx);
			# allocate the same color in the new image resource
			$trnprt_indx = @imagecolorallocate($virtual_image, $trnprt_color['red'], $trnprt_color['green'], $trnprt_color['blue']);
			# completely fill the background of the new image with allocated color.
			@imagefill($virtual_image, 0, 0, $trnprt_indx);
			# Set the background color for new image to transparent
			@imagecolortransparent( $virtual_image,$trnprt_indx );
		}elseif ( $file_entension == 'png' ) {#Always make a transparent background color for PNGs that don't have one allocated already
			# turn off transparency blending (temporarily)
			@imagealphablending($virtual_image, false);
			# create a new transparent color for image
			$color = @imagecolorallocatealpha($virtual_image, 0, 0, 0, 127);
			# completely fill the background of the new image with allocated color.
			@imagefill($virtual_image, 0, 0, $color);
			# restore transparency blending
			@imagesavealpha($virtual_image, true);
		}
	}	
	# copy source image at a resized size
	//imagecopyresized( $virtual_image,$source_image,0,0,0,0,$desired_width,$desired_height,$width,$height );
	@imagecopyresampled( $virtual_image,$source_image,0,0,0,0,$desired_width,$desired_height,$width,$height );
	# create the physical thumbnail image to its destination
	switch( $file_entension ){
		case('jpg'):
			@imagejpeg( $virtual_image,$dest,$image_quality );
		break;
		case('png'):
			@imagepng( $virtual_image,$dest,round( abs( ( ($image_quality - 100) / 11.111111 ) ) ) );
		break;
		case('gif'):
			@imagegif( $virtual_image,$dest );
		break;
	}
	return true;
}
/**
* Image properties
*
*/
function files_image_properties( $image_file ){
	list($width, $height, $type, $attr) = getimagesize( $image_file );
	return array( $width,$height,$type,$attr );
}
/**
* Deletes temporary files 
*
* @param int string Path where the files are located
* @param int Number of seconds that the file have been in the server
*/
function files_delete_temp( $_path, $_seconds_old=300 ) {
    
		$_exclude_files = array( '.','..','index.html' );
		
    if( !$_handle = @opendir($_path) )
			return;
 
    while( false !== ($_filename = readdir($_handle)) ) {
			if( !in_array( $_filename, $_exclude_files ) ) {
				$_filename = $_path. "/". $_filename;

				if( @filemtime($_filename) < ( time() - $_seconds_old ) )
					@unlink($_filename);
			}
    }
}
?>