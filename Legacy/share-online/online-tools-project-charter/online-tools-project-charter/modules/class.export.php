<?php
/**
* @version $Id: class.export.php 40 2012-11-13 16:16:37Z t864604 $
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
		global $preferences;
		#Set class vars
		$this->module = http_get_var(_Q_VAR_MODULE); 
		$this->action = http_get_var(_Q_VAR_ACTION);
		#Load dictionaries to use
		if( (int)http_get_var('unload_dictionary')>0 )
		{
			$this->lang = file_load_dictionary( array(_MODULE_EXPORT),$preferences['language'] );			
		}
		else
		{
			$this->lang = file_load_dictionary( array( _MODULE_EXPORT ), $preferences['language'] );
		}		
		#Load classess
		#
		switch( http_get_var(_Q_VAR_EXPORT_TYPE) ){
			case( config_load('export_file_excel') ):
				require_once("PHP_XLSXWriter/xlsxwriter.class.php");
			break;
			case( config_load('export_file_pdf') ):
				require_once( 'fpdf/fpdf.php' );
			break;
			case( config_load('export_file_csv') ):
				//
			break;
			default:
				require_once("PHP_XLSXWriter/xlsxwriter.class.php");
			break;
		}
		//require_once(GLOBAL_PATH.'fpdf/rotation.php');
		#Require the main export class
		require('reports/class.export.main.php');
		#Check if file exists
		if( !is_file( 'reports/class.export.'.strtolower( http_get_var(_Q_VAR_EXPORT_MODULE) ).'.php' ) ){
			echo "IN HERE";
			$success = false;
			$message = sprintf( string_get_word('export_error_file_not_exists'),strtolower( http_get_var(_Q_VAR_EXPORT_MODULE) ) );
			if( (bool)http_get_var(_Q_VAR_AJAX) ){
				http_json_return($success,$message);
			}else{
				trigger_error("Sorry, no direct access to Export page.", E_USER_ERROR);
				return false;
			}		
		}
		#Load extension	(php file)
		require('reports/class.export.'.strtolower( http_get_var(_Q_VAR_EXPORT_MODULE) ).'.php');
		$Extension = new Extension;
		return true;
	}
}
?>