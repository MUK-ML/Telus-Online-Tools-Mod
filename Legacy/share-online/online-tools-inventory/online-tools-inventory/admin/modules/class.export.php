<?php
/**
* @version $Id: class.export.php 9 2011-08-24 20:12:30Z x124246 $
* @package AppName
* @subpackage	Modules
* Export module class
*
* This file contains methods for export module
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Class definition
* @package AppName
* @subpackage	Modules
*/
class Export{
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $preferences,$extra_url;
		ini_set('memory_limit', '512M');
		#Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do'); 
		#Load dictionaries to use
		$this->lang = file_load_dictionary( array('export'),$preferences['language'] );
		#Load classess
		#
		#extract extra_url		
		$_str = html_entity_decode(trim(http_get_var('extra_url')));
		$extra_url = json_decode($_str,true);

		switch( $extra_url['export_type'] ){
			case( config_load('export_file_csv') ):
				//
			break;
			default:
				include_once( 'excel/Writer.php' );
			break;
		}
		#Require the main export class
		require('modules/export_extensions/class.export.main.php');
		#Check if file exists
		if( !is_file( 'modules/export_extensions/class.export.'.strtolower( $extra_url['export_module'] ).'.php' ) ){
			$_success = false;
			$_message = sprintf( string_get_word('export_error_file_not_exists'),strtolower( $extra_url['export_module'] ) );
			if( (bool)http_get_var(_Q_VAR_AJAX) ){
				http_json_return($_success,$_message);
			}else{
				trigger_error("Sorry, no direct access to Export page.", E_USER_ERROR);
				return false;
			}		
		}
		#Load extension	(php file)
		require('modules/export_extensions/class.export.'.strtolower( $extra_url['export_module'] ).'.php');
		$Extension = new Extension;
		return true;
	}
}
?>