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
class WS_LinkGoogle{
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
			// get user account, update with google ID
			case 'get':
				/* get user with the username and password
				*	[0] username
				*	[1] password
				*	[2] googleID
				*/
				list( $_username, $_password,$_googleID) = explode( ',', $this->request_vars['id'] ); 
				$_sql_fields = 'u.username,CONCAT(u.firstname," ",u.lastname) as fullname,u.preferences';
				$_user = app_users_data( null, " username= '" . $_username . "' AND secretword='". md5($_password) ."'", '', 'fullname', 0, 0, 0, $_sql_fields);
				
				//if user exist, then update user with google account ID
				if ($_user !== false) {
					app_save_user_googleid($_username,$_googleID);
				}
				
				if( $this->RequestData->getHttpAccept() == 'json' )
				{
					RestUtils::sendResponse(200, json_encode($_user), 'application/json');
				}
				else if ( $this->RequestData->getHttpAccept() == 'xml')
				{
					// using the XML_SERIALIZER Pear Package
					$options = array
					(
						'indent' => '     ',
						'addDecl' => false,
						'rootName' => 'action',
						XML_SERIALIZER_OPTION_RETURN_RESULT => true
					);
					$serializer = new XML_Serializer($options);

					RestUtils::sendResponse(200, $serializer->serialize($user_list), 'application/xml');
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