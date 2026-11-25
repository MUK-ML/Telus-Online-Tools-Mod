<?php
/**
* @version $Id: class.administration.php 40 2011-10-18 18:20:37Z x124246 $
* @package AppName
* @subpackage	Modules
* Administration module class
*
* 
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
class Administration{
	/**
	* Global class vars
	*/
	var $_active_modules = array(  );
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $preferences;		
		#Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		#Load dictionaries to use
		$this->lang = file_load_dictionary( array(),$preferences['language'] );			
		#Get the action to execute
		switch( $this->action ){			
			case('version'):
				$this->VersionForm();
			break;
			case('version-save'):
				$this->VersionSave();
			break;
			default:
				$this->Main();
			break;
		}
	}
	/**
	 * Show the main page
	 * @return bool
	 */
	private function Main(){
		global $Session,$hiddens,$message,$preferences;
		global $modules;
		#
		$_final_modules = array();
		$user = app_users_data( $Session->user['U_USER_ID'] );
		#Set message
		$message = $Session->GetMessage();
		#List of links available to user
		$modules = app_html_get_menu( $user['group_id'] , $user['user_id'] );
		//var_dump($modules);
		foreach( $modules['items'] as $_module_id => $_module_info ){
			if( $_module_info['name']===_MODULE_ADMINISTRATION )
				$_final_modules = $_module_id;
		}
		global $t;
		$t = app_html_build_menu( $_final_modules,$modules,0,'inline-tasks' );		
		
		#Load module template
		template_load( 'administration' );
		#Unset		
		#
		system_garbage_collection();
		return true;		
	}

	private function VersionForm(){
		global $Session,$hiddens,$message;
		$message = $Session->GetMessage();
		$hiddens = array(
			'module' => 'administration',
			'do'     => 'version-save',
		);
		template_load( 'administration.version' );
		system_garbage_collection();
		return true;
	}

	private function VersionSave(){
		global $Session;
		# Validate CSRF
		if( !validate_csrf_token( http_get_var('token') ) ){
			$Session->AssignMessage('Invalid request token. Please try again.');
			html_send_header( http_get_link('administration', array('do'=>'version')) );
			return false;
		}
		$_version = trim( (string)http_get_var('site_application_version') );
		if( empty($_version) ){
			$Session->AssignMessage('Version cannot be empty.');
			html_send_header( http_get_link('administration', array('do'=>'version')) );
			return false;
		}
		config_set('site_application_version', $_version);
		system_set_audit('Application version updated to '.$_version);
		$Session->AssignMessage('Application version updated successfully.');
		html_send_header( http_get_link('administration', array('do'=>'version')) );
		return true;
	}
}
?>