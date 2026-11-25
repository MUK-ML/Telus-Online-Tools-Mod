<?php
/**
* @version $Id: class.ws_vendors.php 86 2013-12-16 19:23:35Z x109829 $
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
class WS_Vendors{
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
				* [1] = tier ID (depending on the case)
				* [2] = Vendor ID or Name
				*/
				list( $_app, $_tier, $_id ) = explode( ',', $this->request_vars['id'] );
				/**
				* Get the vendor, if numeric search by id, if string search by vendor name
				* If we have no ID or NAME we want to retrieve the whole list
				*/
				$_sql_fields = 'vendor_id,vendor_name,preferences';
				if( !empty( $_id ) )
				{
					if( is_numeric( $_id ) )
						$_vendors = app_vendors_data( (int)$_id, '', '', '', 0, 0, 0, $_sql_fields);
					else{
						$where_clause = [
							'query' => "vendor_name=?",
							'queryParams' => [(string)$_id],
							'queryParamsType' => "s"
						];
						$_vendors = app_vendors_data( null, $where_clause, '', 'vendor_name', 0, 0, 0, $_sql_fields);
					}
				}else{
					$_vendors = app_vendors_data( null );
				}
				/**
				* Just loop if we have more than one or if we want the full list
				* Find those available per application and tier
				*/
				if( empty( $_id ) )
				{
					foreach( $_vendors as $_id => $_vendor )
					{
						$_preferences = json_decode( $_vendor['preferences'], true );
						if( !$_preferences[ $_app ]['enabled'] || !$_vendor['enabled'] )
						{
							unset( $_vendors[ $_id ] ); #remove from the array
						}else{
							# Is available for this tier?
							if( !in_array( (int)$_tier, $_preferences[ $_app ]['tiers'] ) )
							{
								unset( $_vendors[ $_id ] ); #remove from the array
							}
						}					
					}
					$_vendors = array_values($_vendors);
				}
				#
				if( $this->RequestData->getHttpAccept() == 'json' )
				{
					RestUtils::sendResponse(200, json_encode($_vendors), 'application/json');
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

					RestUtils::sendResponse(200, $serializer->serialize($_vendors), 'application/xml');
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