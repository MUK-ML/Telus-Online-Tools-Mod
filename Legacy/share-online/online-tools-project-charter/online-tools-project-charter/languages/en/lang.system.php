<?
/**
* @ignore
* @version $Id: lang.system.php 286 2017-05-18 19:25:43Z x186809 $
* @package AppName
* @subpackage Language
* @author	Alexander Guevara
* System language file
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/* Menu */
$lang = array (
	# Section A
	'system_button_help' => 'Help',
	#
	'system_white_space' => '&nbsp;',
	# Section B
	# Navigation
	'system_nav_home' => 'Home',
	# Messages
	'system_message_logout' => 'You have successfully logged out from your session.',
	'system_session_timeout' => 'Your session has timed out, please login again.',	
	'system_message_batch_delete' => 'Are you sure you want to delete all the selected items?',
	# Error
	'system_error_none_selected' => 'Select at least one item from the list',
	#audit data request fail
	'audit_request_error' => 'Something went wrong, please try again.',
	#audit data request success
	'audit_request_save' => 'Audit result has been saved.',
	#Audit no comment on fail
	'audit_no_comment' => 'Please provide a comment for failure in the textbox.',
	#Audit field has no value saved
	'audit_no_value_error' => 'Audit can not be performed on fields without having the values saved.',
	#Audit input label
	'audit_input_label' => 'Comment',
	#Audit input placeholder
	'audit_input_placeholder' => 'Please provide your comment here',
	#Audit modal heading text 
	'audit_header_text_RW' => 'Please audit this field by selecting the appropriate button.  Click on "Close" button to dismiss the audit form.',
	'audit_header_text_RO' => 'Audit Result History.',
	'user_access_not_latest' => 'Please make user access modification on the latest project release.'
		);
?>