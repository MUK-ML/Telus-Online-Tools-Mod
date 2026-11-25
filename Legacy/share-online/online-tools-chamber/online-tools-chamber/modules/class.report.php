<?php
/**
* Report module placeholder.
*
* The report module is reserved for future Chamber reporting features.
*/
defined( '_RUN' ) or die( 'Restricted access' );

class Report{
	function __construct(){
		html_send_header( http_get_link('index',array('do'=>'main')) );
		exit();
	}
}
?>