<?php
/**
* $Id: class.notifications.php 198 2013-01-16 14:48:37Z x119808 $
* Class for application attachments and files
*
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		IssuesTracker
* @subpackage	Modules
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Class definition
* @package IssuesTracker
* @subpackage Modules
*/
class Notifications extends Data{	
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $vars;
		
		// Set class vars
		$this->module = $vars['module']; 
		$this->action = $vars['action'];
		// Load user preferences
		$preferences = app_get_users_preferences($_SESSION['userId']);
		// Load dictionaries to use
		$this->lang = file_load_dictionary(array('notifications'),$preferences['language']);
		
		// Check permission
		app_check_permission( $_SESSION['groupId'],$this->module,$this->action );
		
		// Get the action to execute
		switch( $this->action ){		
			case('main'):
				self::GetNotifications();
			break;								
			default:
				trigger_error("There is no action defined, please contact the System Administrator", E_USER_ERROR);
			break;
		}
	}
	/**
	 * Gets all notifications on the database
	 * 
	 * @return string JSON data
	 */
	function GetNotifications(){
		global $DB_SECURE,$vars;

		$return = array(
			'status' 	=> false
		);		
		
		// Delete old messages
		self::PurgeNotifications();

		// Set query for getting notifications
		$queryArray = [
			'query' => "SELECT notification_id,notification,	severity FROM ".TBL_PREFIX."notifications WHERE user_id=?",
			'queryParams' => [(int)$_SESSION['userId']],
			'queryParamsType' => "i"
		];

		//
		parent::GetData_secure( $queryArray );
		if (sizeof($this->data) ){
			$return['status']=true;

			foreach( $this->data as $id => $row ){
				$return['message'] .= $row['notification'].'<br />';	
			}			
		}
		
		if( $return['status']==true ){
			// Delete the notification from the database
			$DB_SECURE->query("DELETE FROM ".TBL_PREFIX."notifications WHERE user_id=?", [(int)$_SESSION['userId']], "i");
			
			// Audit
			app_audit($this->lang['system_audit_notifications_retrieved']);
		}		
		//
		system_garbage_collection();
		
		// Return data in JSON format so Mootools can handle it
		echo json_encode( $return );
		exit();
	}	
	/**
	 * Destroy all idle notifications 
	 * @return True when table is updated 
	 */
	private function PurgeNotifications(){
		global $DB_SECURE;
		
		$DB_SECURE->query("
			DELETE FROM ".TBL_PREFIX."notifications
			WHERE date_expiry<".time()."
		");
		
		return true;
	}	
}
?>