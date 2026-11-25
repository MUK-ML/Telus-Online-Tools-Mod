<?php
/**
* $Id: class.ldap.php 198 2013-01-16 14:48:37Z x119808 $
* LDAP Authentication
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Global
* @subpackage 	Authentication
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* LDAP Handling class
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Global
* @subpackage	LDAP
*/
class LDAP{
	/**
	 * LDAP username
	 * @var string
	 */
	var $userName = '';
	/**
	 * LDAP password
	 * @var string
	 */
	var $password = '';	
	/**
	 * Server URL
	 * @var string
	 */
	var $server = '';
	/**
	 * Error
	 * @var error
	 */
	var $error = '';	
	/**
	 * 
	 * @param $userName
	 * @param $password
	 * @return void
	 */
	function LDAP($userName,$password){
		$this->userName = $userName;
		$this->password = $password;
	}
	/**
	 * Connects to a LDAP server
	 * @return bool
	 */
	function Connect(){
	    $ds = ldap_connect($this->server);

	    //Can't connect to LDAP.
	    if( !ds ){
	        $this->error = 'system_error_ldap_connect';
	    	return false;
	    }
	    
	    //Connection made -- bind anonymously and get dn for username.
	    $bind = @ldap_bind($ds);
	    
	    //Check to make sure we're bound.
	    if( !bind ){
	        $this->error = 'system_error_ldap_connect';
	        return false;
	    }
	    
	    $search = ldap_search($ds, "dc=corp,dc=sample,dc=com", "uid=$this->userName");
	    
	    //Make sure only ONE result was returned -- if not, they might've thrown a * into the username.  Bad user!
	    if( ldap_count_entries($ds,$search) != 1 ){
	        $this->error = 'system_error_ldap_connect';
	        return false;
	    }
	    
	    $info = ldap_get_entries($ds, $search);
	    
	    //Now, try to rebind with their full dn and password.
	    $bind = @ldap_bind($ds, $info[0][dn], $this->password);
	    if( !$bind || !isset($bind)){
	        $this->error = 'system_error_ldap_username';
	        return false;
	    }
	    
	    //Now verify the previous search using their credentials.
	    $search = ldap_search($ds, "dc=corp,dc=sample,dc=com", "uid=$this->userName");
	        
	    $info = ldap_get_entries($ds, $search);
	    if( $this->userName == $info[0][uid][0] ){
	        return true;
	    }else{
	        $this->error = 'system_error_ldap_username';
	        return false;
	    }
	    ldap_close($ds);
	} 
}
?>