<?php
/**
* @ignore
* $Id: lang.login.php 220 2013-07-08 19:49:22Z x119808 $
* Login language file
*
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @package 		Issues Tracker
* @subpackage 	Language
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );

$lang['page_name'] = "Login";
$lang['login_get_info'] = "Please sign in";
$lang['login_username'] = "Username";
$lang['login_password'] = "Password";
$lang['login_project'] = "Project";
//$lang['login_information'] = "To login use your username or your T/X Number. The username format is the first letter of your name and your full last name, Eg. <b>jdoe</b> for John Doe. Password is case sensitive.<br /><br />If you do not have an account please contact the administrator.<br />For the best user experience use <b>Firefox</b> as your primary browser, you algo can use Internet Explorer 6+.<br />You must have Javascript enabled on your browser.";
$lang['login_information'] = "To login use the username and password provided to you by the Administrator. Password is case sensitive.<br /><br />If you do not have an account please contact the administrator.<br />For the best user experience use <b>Firefox</b> as your primary browser. Internet Explorer 6+ is supported.<br />You must have Javascript enabled on your browser.";
$lang['login_information_mobile'] = "To login use the username and password provided to you by the Administrator. Password is case sensitive.<br />If you do not have an account please contact the administrator.";
$lang['login_validating'] = "Validating Username and Password, please wait.";
$lang['login_select_project'] = 'Select Project';
$lang['login_contact_admin'] = '[ Contact the administrator ]';
$lang['login_window_main_title'] = 'Login';
$lang['login_session_terminate'] = '* This session will terminate automatically after 120 minutes of inactivity.';
$lang['login_forgot_password'] = 'Forgot Password?';
/*Messages*/
$lang['login_message_password_sent'] = "Your new password has been sent to your Email Account.\n It may take up to seven (7) minutes to receive the email confirmation.";
$lang['login_message_reset_password'] = 'Request for Password Reset';
$lang['login_message_password_reset'] = 'Your password has been restored. Please login to your account with the new password.';
// Errors
$lang['login_error_username'] = 'Please enter your Username';
$lang['login_error_password'] = 'Please enter your Password';
$lang['login_error_username_doesnt_exists'] = 'Either the username or the password is incorrect.';
$lang['login_error_password_mismatch'] = 'Either the username or the password is incorrect.';
$lang['login_error_password_mismatch_attempts'] = 'Either the username or the password is incorrect. You have %s attempt(s) left.';
$lang['login_error_username_disabled'] = 'Your account is disabled, please contact your adminsitrator.';
$lang['login_error_project'] = 'Please select a Project from the list';
$lang['login_error_could_not_recover'] = 'Could not recover your Password';
$lang['login_error_user_disabled'] = 'Your account is disabled, please contact the Administrator.';
$lang['login_error_hash_no_exists'] = 'The key provided does not exist or already expired, please request a new password or contact the Administrator.';
$lang['login_error_password_no_updated'] = 'Your password could not be restored, try it again and if the problem perstits, please contact the Administrator.';
$lang['login_error_password_outdated'] = "Your password needs to be updated, it has more than %s days without being changed. Click OK to update your password.\nYour last password update was on: %s";
$lang['login_terms_and_conditions'] = "By Logging in, I accept the %s for the use of this web site.";
$lang['login_terms_and_conditions_read'] = "Terms and Conditions";
?>
