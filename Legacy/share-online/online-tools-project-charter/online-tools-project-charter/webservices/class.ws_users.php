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
class WS_Users{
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
				#Get the user, if numeric search by id, if string search by username
				$_sql_fields = 'u.username,CONCAT(u.firstname," ",u.lastname) as fullname,u.preferences';
				if( is_numeric( $this->request_vars['id'] ) )
					$_user = app_users_data( (int)$this->request_vars['id'], '', '', 'fullname', 0, 0, 0, $_sql_fields);
				else
					$_user = app_users_data( null, " username= '" . app_username_format( $this->request_vars['id'] ) . "'", '', 'fullname', 0, 0, 0, $_sql_fields);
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