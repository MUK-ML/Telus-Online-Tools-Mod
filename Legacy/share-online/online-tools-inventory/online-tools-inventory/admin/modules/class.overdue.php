<?php
/**
* @version $Id: class.requests.php 42 2011-11-08 20:35:19Z x124246 $
* @package Inventory V2
* @subpackage	Modules
* Requests module class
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
class Overdue{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1=>'firstname',
		2=>'lastname',
		3=>'last_reminder_date',
	);
	/**
	*
	*/
	var $_f_default = 2;
	/**
	*
	*/
	var $_f_order = SQL_ASC;
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $preferences;		
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do'); 
		#Load dictionaries
		$this->lang = file_load_dictionary( array('requests'),$preferences['language'] );
		#Get the action to execute
		switch( $this->action ){
			case("view"):
				$this->View(); #view employee's overdue devices
			break;
			case("reminder_email"):
				$this->ReminderEmail(); #send reminder email
			break;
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
		global $Session,$DB,$hiddens,$message,$preferences,$pagination;
		global $data_overdue;

		#
		$_sql_limit		= 0;

		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		
		#get all overdue devices data, group by employee name
		$data_overdue		= app_overdue_data( null,null,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );
		$_total_overdue 	= app_overdue_data( -1,null,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );

		# Hiddens for template
		$hiddens = array(
			'module' 	=> 'overdue',
			'do' 			=> 'main'
		);
		
		# Set message
		$message = $Session->GetMessage();		
		# Set Title
		$Session->title = html_set_title( string_get_word('Overdue Devices') );
		# Return inner HTML
		# Load module template
		template_load( 'overdue');

		system_garbage_collection();
		return true;		
	}
	/**
	 * view the list of overdue devices of a specific employee
	 * @return bool
	 */
	private function View(){
		global $Session,$DB,$hiddens,$message,$preferences,$pagination;
		global $data_overdue;
		
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		
		#get all overdue devices data, group by employee name
		$data_overdue		= app_overdue_data( http_get_var('id'),null,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );
		
		# Hiddens for template
		$hiddens = array(
			'module' 	=> 'overdue',
			'do' 			=> 'view'
		);
		
		# Set message
		$message = $Session->GetMessage();		
		# Set Title
		$Session->title = html_set_title( string_get_word('Overdue Devices') );
		# Return inner HTML
		# Load module template
		template_load( 'overdue.view');

		system_garbage_collection();
		return true;		
	}
	/**
	 * send email reminder to the employee for selected devices
	 * @return 
	 */
	private function ReminderEmail(){
		global $Session,$DB_SECURE,$DB_old,$hiddens,$message,$preferences,$pagination;
		
		$vars = $_POST;
		// Validation
		try {
			$validateNumericArray = function($array) {
				foreach ($array as $value) {
					if (!is_numeric($value)) {
						return false; // Return false if a non-numeric value is found
					}
				}
				return true; // All values are numeric
			};

			$validationRules = [
				[
					'id' => 'sel-all',
					'fieldName' => 'Request IDs',
					'rules' => [$validateNumericArray],
					'errorMessage' => 'Invalid vendor ID.'
				],
			];

			$validator = new Validator();
			$isValid = $validator->validate($vars, $validationRules);

			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('overdue',array_merge( array( 'do'=> 'main' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('overdue',array_merge( array( 'do'=> 'main' )) ) );
			return true;
		}

		$placeholders = implode(',', array_fill(0, count($vars['sel-all']), '?'));
		$queryParams = $vars['sel-all'];
		$queryParamsType = str_repeat('s', count($vars['sel-all']));

		$whereClause = [
			"query" => "asset_number IN ($placeholders)",
			"queryParams" => $queryParams,
			"queryParamsType" => $queryParamsType
		];
		
		#get all selected devices
		$_data_assets = app_assets_data(null,$whereClause,'','vendor_name,model_number,date_last_given_out');

		#update selected devices' last reminder date
		$query = "
			UPDATE assets
			SET last_reminder_date = NOW()
			WHERE asset_number IN ($placeholders)
		";

		$DB_SECURE->query($query, $queryParams, $queryParamsType);

		#send email notification to the user about selected devices being overdue.  Ask for action return/extend
		$_user = app_users_data( (int)$vars['user_id'] );
		if( config_load('mail_enabled') && (bool)$_user['notifications'] ){
			require_once('functions.mail.php');
			global $return_list;
			
			#Pre process data to get unique emails and unique list per user
			foreach( $_data_assets as $_id => $_data ){
				$return_list[] = array(
					'asset_number' 	=> $_data['asset_number'],
					'modelname' 	=> $_data['modelname'],
					'vendor_name' 	=> $_data['vendor_name'],
					'fullname' 		=> $_user['fullname'],
					'carrier_name'	=> $_data['carrier_name'],
					'release_name'	=> $_data['release_name'],
				);
			}
			
			#
			$from = array(
				'mail' => config_load('mail_from'),
				'name' => config_load('site_application_name'),
			);
			#
			$to = array( $_user['email'], config_load('admin_email') );
			$keys = array( 
				'%username%',
				'%assets%'
			);
			$values = array(  
				$_user['fullname'],
				template_load( 'email.assets.list.overdue',false,null,true )
			);
			
			
			$body = str_replace( $keys,$values,file_load_email_template( 'devices_overdue','en' ) );
			
			if( config_load('mail_method')=='db' ){
				$sql_ary = array(
					'mail_from'		=> implode(';',$from),
					'mail_to'		=> implode(';',$to),
					'mail_subject'	=> string_get_word( 'Inventory Database: Overdue Devices Reminder' ),
					'mail_body'		=> $body,
					'mail_date'		=> time(),
					'mail_sent'		=> 0
				);
				
				//check if there is a mail_to, if not, then we set mail_sent=2 to indicate issue on the mails table
				if (trim($sql_ary['mail_to']) == '' OR empty($sql_ary['mail_to']) ) {
					$sql_ary['mail_sent'] = 2;
				}
	
				$build_insert_result = $DB_old->sql_build_array_secure('INSERT', 'mails', $sql_ary);
				$DB_SECURE->query(
					$build_insert_result['query'],
					$build_insert_result['queryParams'],
					$build_insert_result['queryParamsType']
				);
				
				//push email via mailer script
				send_db_mails();
			}else{
				mail_send( $to,$from,string_get_word( 'Inventory Database: Overdue Devices Reminder' ),$body,true );
			}
		}
		#message
		$_message = string_get_word( 'Overdue Reminder has been sent to '.$vars['employee_name'].'.' );
		
		#Audit
		$_audit = array(
			(string)$vars['employee_name'],
			(string)$vars['user_id'],
			(string)$vars['email'],
			(string)( str_replace('|',' ',$vars['sel-all'] ) )
		);
		system_set_audit( string_get_word( 'Overdue Reminder has been sent' ), $_audit );
		
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Form();
			else {
				if (is_array($_http_qry_str)) {
					$_arr_data = array_merge( array( 'do'=>_Q_ACT_MAIN ),$_http_qry_str);
				}
				else {
					$_arr_data = array( 'do'=>_Q_ACT_MAIN );
				}
				html_send_header( http_get_link('overdue',$_arr_data ) );
			}
			return true;
		}
		return true;	
	}
}
?>