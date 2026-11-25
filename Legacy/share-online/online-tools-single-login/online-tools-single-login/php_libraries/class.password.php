<?php
/**
* @version $Id$
* @package Classes
* @subpackage	Authentication
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* Password class file
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Password class
*
* This class creates and validates passrwords
* @author Alexander Guevara (Alexander.Guevara@telus.com)
*/
class Password{
	/**
	* Stores error messages
	* @var string $error
	*/
   var $error;
	/**
	* Stores password 
	* @var string $pass
	*/
   var $pass;
	/**
	* Flag for valid password
	* @var bool $valid
	*/
   var $valid = 1; //Start with true

	/**
	* Set the password
	* @author Alexander Guevara (Alexander.Guevara@telus.com)
	* @return void
	* @param string Password to validate
	*/  
   function SetPassword($pass){
      $this->pass = trim($pass);
   }
	/**
	* Check for min and max length constrains.
	* @author Alexander Guevara (Alexander.Guevara@telus.com)
	* @return bool True if length is valid
	* @param int Minimum lenght
	* @param int Maximum lenght
	*/  
   function ValidateLength($min_length=1, $max_length=50){
      if (strlen($this->pass) < $min_length){
         $this->error .= sprintf('The password is too short, at least add %s characters.%s',$min_length,'&nbsp;');
         $this->valid = 0;
         return false;
      }

      if (strlen($this->pass) > $max_length){
         $this->error .= sprintf('The password is to long, max allowed is %s characters.%s',$max_length,'&nbsp;');
         $this->valid = 0;
         return false;
      }
      return true;
   }
   /**
   * Checks that there is at least one non-alpha character in the password
	* @author Alexander Guevara (Alexander.Guevara@telus.com)
	* @return bool True if non-numeric is not found
	* @param int Required numeric values
	*/ 
   function ValidateNonNumeric($num){
      
      if(preg_match("/[^a-z\s]/i", $this->pass) < $num){//preg_match returns number of times pattern matches
         $this->error .= sprintf('Password must contain at least %s numeric characters.%s',$num,'&nbsp;');
         $this->valid = 0;
         return false;
      }
      return true;
   }
   /**
   * Checks for spaces
	* @author Alexander Guevara (Alexander.Guevara@telus.com)
	* @return bool True if whitespace not found
	*/ 
   function ValidateWhitespace(){
      if (preg_match("#\s#", $this->pass)){
         $this->error .= sprintf(string_get_word('system_error_password_no_whitespaces'),'&nbsp;');
         $this->valid = 0;
         return false;
      }
      return true;
   }
   /**
   * Makes sure there are no uppercase characters in the password
	* @author Alexander Guevara (Alexander.Guevara@telus.com)
	* @return bool True if no uppercase found
	*/ 
   function ValidateNoUppercase(){
      if (preg_match("[A-Z]", $this->pass)){
         $this->error .= sprintf(string_get_word('system_error_password_no_uppercase'),'&nbsp;');
         $this->valid = 0;
         return false;
      }
      return true;
   }   
  /**
  * Makes sure there is no lowercase in the password
	* @author Alexander Guevara (Alexander.Guevara@telus.com)
	* @return bool True if no lowercase found
	*/ 
  function ValidateNoLowercase(){
		if (preg_match("[a-z]", $this->pass)){
      $this->error .= sprintf(string_get_word('system_error_password_no_lowercase'),'<br />');
      $this->valid = 0;
      return false;
    }
    return true;
	}
  /**
  * Get if the password is valid
	* @author	Alexander Guevara (Alexander.Guevara@telus.com)
	* @return bool True if password is valid
	*/
	function GetValid(){
		return $this->valid;
	}
	/**
	* Get if there is an error
	* @author		Alexander Guevara (Alexander.Guevara@telus.com)
	* @return array	Set of errors
	*/
	function GetError(){
		return $this->error;
	}
}
?>