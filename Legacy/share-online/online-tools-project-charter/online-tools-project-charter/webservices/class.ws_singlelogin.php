<?php
/**
* @version $Id: class.ws_users.php 40 2012-11-13 16:16:37Z t864604 $
* @package Project Charter
* @subpackage	Webservice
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
class WS_SingleLogin{
	var $RequestData = null;	
	var $request_vars = null;
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		
	}
	/**
	 * Show the main page
	 * @return bool
	 */
	public function Execute(){
		global $message,$Session,$DB,$hiddens;		
		#
		switch( $this->RequestData->getMethod() )
		{
			// this is a request for all users, not one in particular
			case 'get':
				list( $_username, $_secretword, $_sid, $_site_id) = explode( ',', $this->request_vars['id'] );
				
				#If valid post data we do login stuff
				$sql = $DB->sql_query("
					SELECT u.user_id,u.enabled
					FROM ".DB_TBL_USERS." AS u
					WHERE ( u.username='".$_username."' AND secretword='".$_secretword."')
				");			
				$row = $DB->sql_fetch($sql);
				
				$return_json = array('result'=>false,'result_msg'=>null);
				
				if(!($row['user_id'])){
						#redirect back to single login
						$return_json['result_msg'] = string_get_word('Either username or password is incorrect.  Please try again or contact the administrator.');
				}else{		
					#Second validation: Is the user enabled?
					if( !$row['enabled'] ){
						#redirect back to single login
						$return_json['result_msg'] = string_get_word('Your account is currently disabled.  Please contact administrator.');	
					}
					else {
						#If everything's fine up to here? we continue valdiation
						#Third validation: session_id+passcode
						#validate passcode and session_id
						 $single_login_url = config_load('single_login_url');
						 $single_login_passcode = config_load('single_login_passcode');
						
						$login_result = file_get_contents($single_login_url.'index.php?module=tools&do=login_validation&site_id='.$_site_id.'&passcode='.$single_login_passcode.'&session_id='.$_sid);
						
						if( $login_result == false ){
							#redirect back to single login
							$return_json['result_msg'] = string_get_word('There is a problem with your current session.  Please re-login and try again.');
						}		
						else {
							$return_json['result_msg'] = null;
							$return_json['result'] = true;
							$return_json['user_id']	= $row['user_id'];
						}
					}
				}
		
				if( $this->RequestData->getHttpAccept() == 'json' )
				{
					RestUtils::sendResponse(200, json_encode($return_json), 'application/json');
				}

				break;
			// new user create
			case 'post':
				// just send the new ID as the body
				RestUtils::sendResponse( 201, 8 );
				break;
		}		
		
		return true;		
	}
}
?>
