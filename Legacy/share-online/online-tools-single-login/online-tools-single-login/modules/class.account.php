<?php
/**
* @version $Id: class.account.php 40 2012-11-13 16:16:37Z t864604 $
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
				'username'	=> (string)$_db_user_rs['username'],
				'fullname'	=> (string)$_db_user_rs['fullname']
			)
		);		
		#Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE	=> 'account',
			_Q_VAR_ACTION	=> 'save'
		);		
		
		#generate new CSRF token
		create_csrf_token();
		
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
	/**
	 * Save/Modify
	 * @return bool
	 */
	private function Save(){
		global $DB,$DB_old,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'] ?? '')) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('account',array( 'do'=>'main' )) );
			return true;
		}
		
		#
		$_message = '';
		$_success = true;
		$_ctrl_pass = true;
		$_return = _PAGE_MAIN;
		$_preferences = '';
		$_db_user_rs = app_users_data( (int)$Session->user['U_USER_ID'] );
		$_check_password = false;
		#Data array
		$validate = array(
			#array('s','username','users_form_error_username')
		);
		#Changing password		
		if( trim(http_get_var('oldpass')) != '' || trim(http_get_var('newpass')) != '' || trim(http_get_var('retypepass')) != '' ){
			array_push($validate, array( 's','oldpass','account_form_error_oldpass' ) );
			array_push($validate, array( 's','newpass','account_form_error_newpass' ) );
			array_push($validate, array( 's','retypepass','account_form_error_retypepass' ) );
			$_check_password = true;
		}
		#Validate http post data
		if ( !http_validate_data( $validate ) ){			
			$_message = $Session->GetMessage();
			$_success = false;
			$_return = _PAGE_FORM;
		}
		# Current password matches?
		if( $_success && $_check_password ){
			if( !app_password_verify( $_POST['oldpass'], $_db_user_rs['secretword'] ) ){
				$_message = string_get_word('Current password does not match.');
				$_success = false;
			}
		}
		# New password and confirmation are the same?
		if( $_success ){
			if( http_get_var('newpass') != http_get_var('retypepass') ){
				$_message = string_get_word('New Password does not match the confirmation');
				$_success = false;
			}
		}
		#
		if( $_success ){
			$_newpass = $_POST['newpass'];
			if( !empty( $_newpass ) ){
				$_password = trim($_POST['newpass']);
				$_ctrl_pass = true;			
			}
			#Generate the password based on input/random
			if( $_ctrl_pass && !empty( $_password ) ){
				include_once('class.passwordValidator.php');
				$Password = new PasswordValidator(
					$_SESSION['U_USER_ID'],
					trim((string)($Session->user['U_FULL_NAME'] ?? $_db_user_rs['fullname'] ?? '')),
					(string)($_db_user_rs['username'] ?? ''),
					(string)($_db_user_rs['email'] ?? '')
				);
				$result = $Password->validatePassword($_newpass);
				if(!$result['policy_all_valid']){
					$_message = $Password->getErrorMessage();
					$_success = false;
					$_return = _PAGE_FORM;
				}
				$_password = app_password_hash( $_newpass );
			}
		}
		#
		if( $_success ){
			#Set up message
			#check if we changed password?
			if ($_check_password) {
				$_message = string_get_word( 'account_message_account_updated');
			}
			else {
				$_message = string_get_word( 'No changes made to your account.');
			}
			#Set preferences
			$_preferences = array(
				'system_picture' => ''
			);
			#Prepare for database
			$sql_ary = array(
				//'preferences'			=> json_encode( $_preferences )
			);
			#Modify user password?
			if( $_ctrl_pass && !empty( $_password ) ){
				$sql_ary['last_password_change'] = time();
				$sql_ary['secretword'] 			= $_password;
				$sql_ary['change_password'] = 0;
			
				#Run SQL query
				$DB->query("
					UPDATE ".DB_TBL_USERS."
					SET ". $DB_old->sql_build_array('UPDATE', $sql_ary) ."
					WHERE user_id=".(int)$Session->user['U_USER_ID']."
				");

				$userId = (int)$Session->user['U_USER_ID'];
				$createdAt = time();

				// Delete old passwords, keeping only the last 4 before inserting the new one
				$deleteQuery = "DELETE FROM old_passwords WHERE user_id = ? AND id NOT IN (SELECT id FROM (SELECT id FROM old_passwords WHERE user_id = ? ORDER BY created_at DESC LIMIT 4) AS recent_passwords)";
				$deleteStmt = $DB->prepare($deleteQuery);
				$deleteStmt->bind_param("ii", $userId, $userId);
				$deleteStmt->execute();

				// Adding the password to the old password table
				$stmt = $DB->prepare("INSERT INTO old_passwords (`user_id`, `password`) VALUES (?, ?)");
				$stmt->bind_param("is", $userId, $_password);
				$stmt->execute();

				$_message .= app_html_extra_message( array( string_get_word( 'account_message_password_updated') ) );
			}			
			#Rebuild tables
			sql_rebuild_tables( array( DB_TBL_USERS ) );
		}
		#Unset
		unset($Password);
		#Audit
		system_set_audit( string_get_word( 'User accuont has been updated' ) );
		#Return info
		$_http_qry_str = array();
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );			
			if( $_return == _PAGE_FORM )
				$this->Main();
			else
				html_send_header( http_get_link('account',array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str) ) );
			return true;
		}
		return true;
	}
}
?>