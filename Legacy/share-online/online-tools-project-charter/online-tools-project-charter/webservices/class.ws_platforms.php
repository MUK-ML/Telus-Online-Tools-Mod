<?php
/**
* @version $Id: class.ws_platforms.php 40 2012-11-13 16:16:37Z t864604 $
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
class WS_Platforms{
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
			case 'get':
				/**
				* Just parse the comma separated request where
				* [0] = Application alias (pc,ab,iat,etc) Can be a dash (-) separated list for more than one
				* [1] = Tier ID (depending on the case)
				* [2] = Platform ID or Name
				*/
				list( $_app, $_tier, $_id ) = explode( ',', $this->request_vars['id'] );
				/**
				* Get the platform, if numeric search by id, if string search by vendor name
				* If we have no ID or NAME we want to retrieve the whole list
				*/
				$_sql_fields = 'app_platform_id,app_platform_name,preferences';
				if( !empty( $_id ) )
				{
					if( is_numeric( $_id ) )
						$_platforms = app_platforms_data( (int)$_id, '', '', '', 0, 0, 0, $_sql_fields);
					else {
						$where_clause = [
							'query' => "app_platform_name=?",
							'queryParams' => [(string)$_id],
							'queryParamsType' => "s"
						];
						$_platforms = app_platforms_data( null, $where_clause, '', '', 0, 0, 0, $_sql_fields);
					}
				}else{
					$_platforms = app_platforms_data( null, '', '', 'app_platform_name' );
				}
				/**
				* Just loop if we have more than one or if we want the full list
				* Find those available per application and tier
				*/
				if( empty( $_id ) )
				{
					foreach( $_platforms as $_id => $_platform )
					{
						$_preferences = json_decode( $_platform['preferences'], true );
						if( !$_preferences[ $_app ]['enabled'] )
						{
							unset( $_platforms[ $_id ] ); #remove from the array
						}else{
							# Is available for this tier?
							if( !in_array( (int)$_tier, $_preferences[ $_app ]['tiers'] ) )
							{
								unset( $_platforms[ $_id ] ); #remove from the array
							}
						}					
					}
				}
				#
				if( $this->RequestData->getHttpAccept() == 'json' )
				{
					RestUtils::sendResponse(200, json_encode($_platforms), 'application/json');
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

					RestUtils::sendResponse(200, $serializer->serialize($_platforms), 'application/xml');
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