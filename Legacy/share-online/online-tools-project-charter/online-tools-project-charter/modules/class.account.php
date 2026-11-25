<?php
/**
* @version $Id: class.account.php 210 2015-09-01 14:35:28Z x119808 $
* @package AppName
* @subpackage	Modules
* Update account module class
*
* This file contains methods for account module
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
class Account{
	/**
	* Global class vars
	*/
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
		$this->lang = file_load_dictionary( array('account'),$preferences['language'] );			
		#Get the action to execute
		switch( $this->action ){				
			case('save'):#Save
				$this->Save();
			break;
			default:
				$this->Main();
			break;
		}
	}
	/**
	 * Shows form page
	 * @return bool
	 */
	private function Main(){
		global $Session,$hiddens,$message,$preferences;
		global $data_user;
		global $DB;
		#
		$sql_where = '';
		#Get user data
		$_db_user_rs = app_users_data( (int)$Session->user['U_USER_ID'] );
		if( !$_db_user_rs ){
			$Session->SetMessage( string_get_word( 'account_error_no_user_logged' ) );
			html_send_header( http_site_url(false,true).http_site_url_module(_MODULE_LOGIN,'logout') );
		}
		$_preferences = app_users_preferences( false,$_db_user_rs['preferences'] );
		#Check for users image
		$_user_picture = ( $_preferences['system_picture'] )?'../'.$_preferences['system_picture']:''.template_get().'/images/user-blank.gif';
		$_user_picture = ( !is_file( $_user_picture ) )?''.template_get().'/images/user-blank.gif':$_user_picture;		
		#Fields default values
		http_set_vars( $data_user,
			array(
				'fullname'	=> (string)$_db_user_rs['fullname']
			)
		);		
		#Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE	=> 'account',
			_Q_VAR_ACTION	=> 'save'
		);		
		#Set a message
		if( http_get_var('pwd') ){
			$Session->AssignMessage( string_get_word('You must update your password') );
		}
		#Set message
		$message = $Session->GetMessage();		
		#Load module template
		template_load( 'account.update' );
		system_garbage_collection();
		return true;		
	}
}
?>