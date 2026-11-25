<?php
/**
* @version $Id: class.index.php 94 2014-02-24 16:47:31Z x119808 $
* @subpackage	Modules
* Index module class
*
* This file contains methods for index module
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Class definition
*/
class Index{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1=>'po_request_id',
		2=>'po_id',
	);
	/**
	*
	*/
	var $_f_default = 1;
	/**
	*
	*/
	var $_f_order = SQL_DESC;
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $preferences;		
		
		// Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		// Load dictionaries to use
		$this->lang = file_load_dictionary( array('index'),$preferences['language'] );
		// Get the action to execute
		switch( $this->action ){
			default:
				$this->Main();
			break;
		}
	}
	/**
	 * Show the main page
	 * @return bool
	 */
	private function Main(){
		global $Session,$DB,$hiddens,$pagination,$message,$preferences,$tab_memory;
		global $data_users;
		global $data_user_inventory,$data_admin_action,$data_sim_expiry_range;
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'index',
			_Q_VAR_ACTION		=> ''
		);
		
		#get system expiry range value
		$data_sim_expiry_range = config_load('sim_expiry_range');
		
		#get all users data
		$data_users = app_users_data();		
		$data_user_groups = app_groups_data();
		//debug_screen($data_users);
		
		#get user inventory data for active lines
		$whereClauseArray = [
			"query" => ['s.current_sim_user= ?', 's.sim_status = ?'],
			"queryParams" => [(int)$Session->user['U_USER_ID'], "active"],
			"queryParamsType" => "is"
		];
		$data_user_inventory['active']['data'] = app_get_sim_assignments(null,$whereClauseArray);
		$data_user_inventory['active']['html_table'] = app_get_user_inventory_table_html($data_user_inventory['active']['data']);
		
		#admin pending actions
		##invalid email address
		foreach($data_users AS $_uid => $_uData) {
			#enabled user?
			if ($_uData['enabled'] <> 1) {
				continue;
			}
			
			#does user's group has sim_expiry_alert ON? if no, we don't care if the email address is valid or not
			if ($data_user_groups[$_uData['group_id']]['preferences']['sim_expiry_alert']<>1) {
				continue;
			}
			
			#email check
			if (trim($_uData['email'])=='' OR empty($_uData['email']) OR $_uData['email']=='dummy@email.only') {
				$data_admin_action['invalid_email'][$_uid]=$_uData;
				
				#add user group name
				$data_admin_action['invalid_email'][$_uid]['user_group_name']=$data_user_groups[$_uData['group_id']]['group_name'];
			}
		}
		
		##active sim assignment under users with SIM Expiry Alert without expiry date
		#get sim inventory data for active lines
		$whereClauseArray = [
			"query" => ['s.sim_status = ?'],
			"queryParams" => ["active"],
			"queryParamsType" => "s"
		];
		$data_sim_inventory['active'] = app_get_sim_assignments(null,$whereClauseArray);

		foreach($data_sim_inventory['active'] AS $_id => $_sData) {
			#we sort all active sim assignment into array categorize by each user		
			#does this user's group has sim_expiry_alert ON?
			if ($data_users[$_sData['current_sim_user']]['sim_expiry_alert']==1 AND empty($_sData['expire_date'])) {
				$data_admin_action['active_sim_no_expiry_date'][$_sData['current_sim_user']][$_sData['iccid']] = $_sData;
			}
		}
		
		##Active sim in expiring range
		#get sim inventory data for sim in expiring range
		$whereClauseArray = [
			"query" => ['s.sim_status = ?', 's.expire_date BETWEEN CURRENT_DATE() AND DATE_ADD(CURRENT_DATE(), INTERVAL ? DAY)'],
			"queryParams" => ["active", $data_sim_expiry_range],
			"queryParamsType" => "ss"
		];
		$data_sim_inventory['expiring_range'] = app_get_sim_assignments(null,$whereClauseArray);
		
		#go through each line and put them into user container.  mark down the first expiring date
		$data_admin_action['user_sim_expiring_range'] = array();
		foreach($data_sim_inventory['expiring_range'] AS $_id => $_sData) {
			#does this user fall in SIM Expiry Alert group?
			if ($data_users[$_sData['current_sim_user']]['sim_expiry_alert']==1) {
				#do we have this user in the array yet?
				if (!isset($data_admin_action['user_sim_expiring_range'][$_sData['current_sim_user']])) {
					#add user and info
					$data_admin_action['user_sim_expiring_range'][$_sData['current_sim_user']] = array (
						'closest_expiry_date'			=> $_sData['expire_date'],
						'num_of_sim_in_expiring_range'	=> 1,
					);
				}
				else {
					#increase sim counter
					$data_admin_action['user_sim_expiring_range'][$_sData['current_sim_user']]['num_of_sim_in_expiring_range'] += 1;
				}
			}
		}
		
		##Active sim expired
		#get sim inventory data for sim expired
		$whereClauseArray = [
			"query" => ['s.sim_status= ? AND s.expire_date < CURRENT_DATE()'],
			"queryParams" => ["active"],
			"queryParamsType" => "s"
		];
		$data_sim_inventory['expired'] = app_get_sim_assignments(null,$whereClauseArray,'','s.expire_date');
		
		#go through each line and put them into user container.  mark down the first expiring date
		$data_admin_action['user_sim_expired'] = array();
		foreach($data_sim_inventory['expired'] AS $_id => $_sData) {
			#does this user fall in SIM Expiry Alert group?
			if ($data_users[$_sData['current_sim_user']]['sim_expiry_alert']==1) {
				#do we have this user in the array yet?
				if (!isset($data_admin_action['user_sim_expired'][$_sData['current_sim_user']])) {
					#add user and info
					$data_admin_action['user_sim_expired'][$_sData['current_sim_user']] = array (
						'oldest_expiry_date'	=> $_sData['expire_date'],
						'num_of_sim_expired'	=> 1,
					);
				}
				else {
					#increase sim counter
					$data_admin_action['user_sim_expired'][$_sData['current_sim_user']]['num_of_sim_expired'] += 1;
				}
			}
		}
		
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
			
		# Load module template
		template_load( 'index',false,$this );
		system_garbage_collection();
		return true;		
	}
}
?>