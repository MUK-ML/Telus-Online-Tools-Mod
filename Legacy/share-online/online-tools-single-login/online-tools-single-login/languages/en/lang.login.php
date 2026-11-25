<?php
/**
* @ignore
* @version $Id: lang.login.php 40 2012-11-13 16:16:37Z t864604 $
* @package AppName
* @subpackage Language
* @author	Alexander Guevara
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/* Menu */
$lang = array (
	# Section A
	'login_remember_user' => 'Remember me every time I visit this page.',
	'login_form_title' => 'Account Information',
	'login_username' => 'Username',
	'login_password' => 'Password',
	'login_welcome_message' => 'Welcome, please login to your account',
	'login_recover_password' => 'Forgot password?',
	'login_button' => 'Login',
	'login_welcome_text' => '
	Please login using TELUS SSO if you are a TELUS team member.  If you are an external user, please enter your Username and Password provided by the administrator.
	Having problems with your login? Send an email to %s.
	<br class="clear"/>
	<br class="clear"/>
	The TELUS Intranet and internal TELUS computer applications provide access to confidential information about TELUS, its employees, contractors and customers. Access to, and use or disclosure of, this information is subject to TELUS\' Corporate Security, Ethics and Privacy Policies. All users must log in before accessing this information. By logging in, you confirm your understanding and acceptance of the foregoing.
	',	
	# Section B
	# Error
	'login_error_username' => 'Your username could not be found in the database.',
);
?>