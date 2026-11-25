<?php
/**
* @version $Id$
* @package Global
* @subpackage Functions
* @author	Alexander Guevara
* Error Handler
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
switch ($errno){
	case E_NOTICE:
	case E_WARNING:
		// Check the error reporting level and return if the error level does not match
		// Additionally do not display notices if we suppress them via @
		// If DEBUG is defined the default level is E_ALL
		if (($errno & ((defined('DEBUG') && error_reporting()) ? E_ALL : error_reporting())) == 0){
			/*echo 'In Warning: '.$label_message;
			echo '<br />';*/
			return;
		}
		return;
	break;
	case E_USER_ERROR:
		$keys = array(
			'%admin_email%',
			'%admin_name%',
			'%label_message%',			
			'%debug_file%',
			'%debug_line%',
			'%label_return%'
		);
		$values = array(			
			config_load('admin_email'),
			config_load('admin_name'),
			$label_message,			
			$debug_file,
			$debug_line,
			http_site_url()
		);
		echo str_replace( $keys,$values,file_get_contents('errors/system_message.html') );		
		system_garbage_collection();
		exit;
	break;
	case E_USER_WARNING:
			echo 'In Warning: '.$label_message;
			echo '<br />';
	break;
	case E_USER_NOTICE:
		echo 'In E_USER_NOTICE';
	break;
}	
// If we notice an error not handled here we pass this back to PHP by returning false
// This may not work for all php versions
return false;
?>