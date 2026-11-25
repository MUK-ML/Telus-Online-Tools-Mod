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
			case('getDateSchedule'):
				$this->getDateSchedule();
			break;
			case('request_booking'):
				$this->requestBooking();
			break;
			case('update_booking'):
				$this->updateBooking();
			break;
			case('cancel_booking'):
				$this->cancelBooking();
			break;
			case('admin_update_tentative_booking'):
				$this->adminUpdateTentativeBooking();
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
		global $Session,$DB,$hiddens,$pagination,$message,$preferences,$tab_memory;
		global $data_bookings, $data_schedule_table_html, $data_loaded_dates, $data_users, $data_hours;
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'index',
			_Q_VAR_ACTION		=> ''
		);
				
		$_filter_control = ( (string)http_get_var('filter') === 'true' ) ? true : false;
		/**
		* Get / Set defaults
		* We try to get all the defaults here, filtering etc from the database. 
		* If a filter has been set manually, it will be taken as top priority
		* Set filter_control to TRUE as we want to filter out the data
		*/
		if( $preferences['index_filters']['year'] !='' && !$_filter_control )
		{
			$_filter_control = true;
			http_set_var( 'filter-status', $preferences['index_filters']['year'] );
		}
		
		#Get projects based on permission
		if( (bool)$preferences['group_preferences']['show_all'] )
		{
			$_sql_where	= '';
		}else{
			$_sql_where	= '';
		}
		
		#get all days including booking info
		#NOTE: PHP system need to use Y-m-d format for date functions
		#get today's date
		$today = date("Y-m-d");
		$today = DateTime::createFromFormat('Y-m-d', $today);

		#get daterange (preset in app_get_day_range of 7 days before/after today)
		$daterange = app_get_day_range($today);
		
		#get schedule date in html tables
		$data_schedule_table_html = app_get_schedule_date_html($daterange);

		#get loaded dates in string array format
		$data_loaded_dates = app_combine_loaded_dates($daterange);
		
		#get all users data
		$data_users = app_users_data();
		
		#get hours range and string
		$_start_hour = config_load('schedule_start_time');
		$_end_hour = config_load('schedule_end_time');
		$data_hours = app_get_schedule_hours_range($_start_hour,$_end_hour);
		
		#get upcoming bookings for this user
		$_today_string = $today->format("Y-m-d");
		// $_where = '(booking_date > "'.$_today_string.'" OR (booking_date="'.$_today_string.'" AND end_time > '.$today->format('H').')) AND b.booked_by='.(int)$Session->user['U_USER_ID'];
		$_where['query'] = "(booking_date > ? OR (booking_date = ? AND end_time > ?)) AND b.booked_by = ?";

		$_where['queryParams'] = sanitize_input([$_today_string, $_today_string, $today->format('H'), (int)$Session->user['U_USER_ID']]);
		$_where['queryParamsType'] = 'sssi';

		$data_bookings['upcoming']['data'] = app_get_chamber_bookings(null,$_where,'date');
		$data_bookings['upcoming']['html_table'] = app_get_bookings_table_html($data_bookings['upcoming']['data'],'upcoming');

		#get past bookings for this user
		// $_where = '(booking_date < "'.$_today_string.'" OR (booking_date="'.$_today_string.'" AND end_time <= '.$today->format('H').')) AND b.booked_by='.(int)$Session->user['U_USER_ID'];	
		$_today_minus_30d = date('Y-m-d', strtotime('-30 days'));
		$_where['query'] = "( (booking_date > ? AND booking_date < ?) OR (booking_date = ? AND end_time <= ?)) AND b.booked_by = ?";
		$_where['queryParams'] = sanitize_input([$_today_minus_30d,$_today_string, $_today_string, $today->format('H'), (int)$Session->user['U_USER_ID']]);
		$_where['queryParamsType'] = 'sssii';

		$data_bookings['past_30']['data'] = app_get_chamber_bookings(null,$_where,'date','b.booking_date DESC,b.end_time DESC,b.start_time DESC,chamber');
		$data_bookings['past_30']['html_table'] = app_get_bookings_table_html($data_bookings['past_30']['data'],'past_30');
		
		#get tentative bookings for all user (Admin tab)
		// $_where = 'b.status="tentative"';	
		$_where['query'] = "b.status = ? AND (booking_date > ?)";
		$_where['queryParams'] = ["tentative",$_today_minus_30d];
		$_where['queryParamsType'] = 'ss';	
		$data_bookings['tentative']['data'] = app_get_chamber_bookings(null,$_where,'booked_by','b.booked_by,b.booking_date,b.start_time,b.end_time,chamber');

		#find total number of tentative bookings
		$data_bookings['tentative']['total_bookings'] = 0;
		foreach($data_bookings['tentative']['data'] AS $_tid => $_t_data) {
			$data_bookings['tentative']['total_bookings'] = $data_bookings['tentative']['total_bookings'] + count($_t_data['bookings']);
		}
		
		#generate new CSRF token
		create_csrf_token();
		
		$data_bookings['tentative']['html_table'] = app_get_tentative_bookings_table_html($data_bookings['tentative']['data']);

		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
			
		# Load module template
		template_load( 'index',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * user submit booking requests
	 * @return array
	 */
	private function requestBooking(){
		global $DB,$DB_old,$DB_SECURE,$Session,$preferences;		
		$message = false;
						
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('index'));
			return true;
		}
		
		#put all collected booking values into array ready for database insert
		
		#get unique booking ids array
		$_booking_ids = json_decode($_POST['booking_ids'],true);
		$_booking_ids = $_booking_ids['ids'];
		
		#collect all data into booking_arr
		$_booking_arr = array();
		
		#any bookings booked for other users?
		$_booked_for_others = false;
		
		foreach ($_booking_ids AS $_id) {
			// VALIDATING INPUTS
			$validationError = false;
			$validationErrorMessage = [];
			// Checking Chamber
			if(!in_array($_POST['id_'.$_id.'-chamber'], ["1", "2", "3", "4", "5","6"])) {
				$validationErrorMessage[] = 'Invalid Chamber selection.  Please select a chamber from drop down list.';
				$validationError = true;
			}

			// Checking the booking date
			if (!preg_match("/^(0[1-9]|1[0-2])\/(0[1-9]|[12][0-9]|3[01])\/(19|20)\d{2}$/", $_POST['id_'.$_id.'-booking_date'])) {
				$validationErrorMessage[] = 'Invalid booking date. Must be of the format MM/DD/YYYY.';
				$validationError = true;
			}
			
			// Checking start-time
			$startTime = (int)$_POST['id_'.$_id.'-start_time'];
			if(!($startTime >= 8 && $startTime <= 20)) {
				$validationErrorMessage[] = 'Invalid start time format. The hour must be a number between 8 and 20 for start time and 9 and 20 for end time.';
				$validationError = true;
			}
			
			// Checking end-time
			$endTime = (int)$_POST['id_'.$_id.'-end_time'];
			if(!($endTime >= 9 && $endTime <= 20)) {
				$validationErrorMessage[] = 'Invalid end time format. The hour must be a number between 8 and 20 for start time and 9 and 20 for end time.';
				$validationError = true;
			}

			// Checking booked by name
			if(!ctype_digit($_POST['id_'.$_id.'-booked_by'])) {
				$validationErrorMessage[] = 'Invalid selection for Booked By field.';
				$validationError = true;
			}
			
			// Checking tester name
			if($_POST['id_'.$_id.'-tester_name'] != null &&  !preg_match("/^[a-zA-Z]+([ '-][a-zA-Z]+)*$/", $_POST['id_'.$_id.'-tester_name'])) {
				$validationErrorMessage[] = "Invalid tester name. Valid name format includes (John, Mary Jane, Anne-Marie, O'Connor).";
				$validationError = true;
			}
			
			//check phone number
			if($_POST['id_'.$_id.'-phone_number'] != null && !(ctype_digit($_POST['id_'.$_id.'-phone_number']) && strlen($_POST['id_'.$_id.'-phone_number']) === 10)) {
				$validationErrorMessage[] = 'Invalid phone number. Please enter exactly 10 digits without any spaces, dashes, or special characters.';
				$validationError = true;
			}
			
			//check comment
			if($_POST['id_'.$_id.'-booking_comment'] != null && preg_match('/[<>\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $_POST['id_'.$_id.'-booking_comment'])) {
				$validationErrorMessage[] = 'Invalid comment. Please use only letters, numbers, spaces, and common punctuation.';
				$validationError = true;
			}
				
			if($validationError) {
				$errorListHtml = array_map(function ($error) {
					return "<li>" . htmlspecialchars($error) . "</li>";
				}, $validationErrorMessage);
				$Session->AssignMessage("<p>Invalid Parameters</p> <ul>" . implode("", $errorListHtml) ."</ul>");
				html_send_header( http_get_link('index',array( 'do'=>_Q_ACT_MAIN )));
				return true;
			}

			#convert booking_date from m/d/Y to
			$_booking_date_obj = DateTime::createFromFormat('m/d/Y', $_POST['id_'.$_id.'-booking_date']);			
			$_booking_date_str = $_booking_date_obj->format("Y-m-d");

			$_booking_arr[$_id] = array(
				'chamber'					=> sanitize_input($_POST['id_'.$_id.'-chamber']),
				'booking_date'		=> sanitize_input($_booking_date_str),
				'start_time'			=> sanitize_input((int)$_POST['id_'.$_id.'-start_time']),
				'end_time'				=> sanitize_input((int)$_POST['id_'.$_id.'-end_time']),
				'booked_by'				=> sanitize_input((int)$_POST['id_'.$_id.'-booked_by']),
				'tester_name'			=> sanitize_input($_POST['id_'.$_id.'-tester_name']),
				'phone_number'		=> sanitize_input($_POST['id_'.$_id.'-phone_number']),
				'booking_comment'	=> sanitize_input($_POST['id_'.$_id.'-booking_comment'])
			);
			
			#is it booked for others?
			if ( (int)$_booking_arr[$_id]['booked_by'] != (int)$Session->user['U_USER_ID']) {
				$_booked_for_others = true;
			}
		}
		
		$_successful_bookings_counter = 0;
		$_failed_bookings_counter = 0;
		$_failed_bookings_arr = array();
		$_successful_bookings_arr = array();
		foreach($_booking_arr AS $_id => $_data) {
			#check if there are any existing bookings that conflicts with the current booking
			$_conflict_bookings = app_get_conflict_bookings($_data['booking_date'],$_data['chamber'],$_data['start_time'],$_data['end_time']);

			#if no conflict, we insert the booking into database
			#if this is admin, we set status to 'confirmed' directly.  Don't need to set as tentative and confirm again.
			if ($preferences['admin_access']==1 OR $preferences['group_preferences']['admin_access']==1) {
				$_booking_status = 'confirmed';
			}
			else {
				$_booking_status = 'tentative';
			}
			if ($_conflict_bookings===false) {				
				#copy all existing fields 
				$_sql_ary = $_data;
								
				$_sql_ary = array_merge($_sql_ary, array(
					'duration'					=> ((int)$_data['end_time']-(int)$_data['start_time']),
					'status'					=> $_booking_status,
					'added_by'					=> (int)$Session->user['U_USER_ID'],
					'date_added'				=> date('Y-m-d H:i:s'),
					'modified_by'				=> (int)$Session->user['U_USER_ID'],
					'date_modified'				=> date('Y-m-d H:i:s')
				));


				$build_result = $DB_old->sql_build_array_secure("INSERT", "booking", $_sql_ary);

				#Run SQL query
				// $DB->query("INSERT INTO booking". $DB_old->sql_build_array('INSERT', $_sql_ary));
				$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);
				
				#update successful booking counts
				$_successful_bookings_counter++;
				$_successful_bookings_arr[] = $_data;
			}
			else {
				#we store the rejected booking to display as system message back to user
				$_failed_bookings_counter++;
				$_failed_bookings_arr[] = $_data;
			}			
		}
		
		#mark down how many pass how many fails and return as a system message
		$_message = '';
		#do we have any successful bookings?
		if ($_successful_bookings_counter > 0 ) {
			$_message .= 'Booking Requests submitted.<br/><b class="text-success">'.$_successful_bookings_counter.' successful booking(s)</b>';
		}
		if ($_failed_bookings_counter != 0) {
			#display the list of failed bookings due to conflict
			$_message .= '<br/><b class="text-danger">'.$_failed_bookings_counter.' conflicted booking(s) listed below.</b>';
			
			#get conflict bookings html table
			$_message .= app_get_booking_conflict_table_html($_failed_bookings_arr);
		}

		###############EMAIL NOTIFICATIONS##############
		if (config_load('mail_enabled') AND $_successful_bookings_counter > 0 AND !( ($preferences['admin_access']==1 OR $preferences['group_preferences']['admin_access']==1) AND !$_booked_for_others) ) {

			#build bookings update table
			$_email_html = '
			<table border="1" style="border: 1px solid black;border-collapse: collapse;padding: 5px;">
				<tr>
					<th>Booking Date</th>
					<th>Time</th>
					<th>Duration</th>
					<th>Chamber</th>
					<th>Booking Comment</th>
				</tr>';
			foreach($_successful_bookings_arr AS $_bid => $_b_data) {
				$_email_html .= '<tr>
									<td>'.$_b_data['booking_date'].'</td>
									<td>'.app_get_hour_str($_b_data['start_time']).' - '.app_get_hour_str($_b_data['end_time']).'</td>
									<td>'.($_b_data['end_time']-$_b_data['start_time']).' hr</td>
									<td>'.( (int)$_b_data['chamber']==6?'6 - Bloor East RAN':$_b_data['chamber'] ).'</td>
									<td>'.nl2br($_b_data['booking_comment']).'</td>
								</tr>';
			}
			$_email_html .='</table>';
			
			#get booked_by user info
			$_booked_by_user_data = app_users_data((int)$Session->user['U_USER_ID']);
			#add into "cc" list
			$data_email_recipients['cc'][$_booked_by_user_data['email']] = array (
				'firstname' 	=> $_booked_by_user_data['firstname'],
				'lastname' 		=> $_booked_by_user_data['lastname'],
			);
			
			#get admin user info
			$_admin_ids = explode(",",config_load('booking_admin'));
			foreach($_admin_ids AS $_aid) {
				$_admin_user_data = app_users_data($_aid);
				#add into "to" list
				$data_email_recipients['to'][$_admin_user_data['email']] = array (
					'firstname' 	=> $_admin_user_data['firstname'],
					'lastname' 		=> $_admin_user_data['lastname'],
				);
			}

			#to 
			foreach($data_email_recipients['to'] AS $_email => $_data) {
				$_to[] = $_email;
				$_to_names[] = $_data['firstname'].' '.$_data['lastname'];
			}
			$_to = array_unique( array_map('strtolower', $_to) );
			$_to_names = array_unique( $_to_names);
				
			#cc
			foreach($data_email_recipients['cc'] AS $_email => $_data) {
				$_cc[] = $_email;
				$_cc_names[] = $_data['firstname'].' '.$_data['lastname'];
			}
			$_cc = array_unique( array_map('strtolower', $_cc) );
			$_cc_names = array_unique( $_cc_names);
								
			$_message .= '  Email notification has been sent To: '. implode(", ",$_to_names);
				
			if (!empty($_cc_names)) {
				$_message .= ', Cc: '.implode(", ",$_cc_names);
			}
			$_message .= ".";				
			
			$_from = array(
				'mail' => config_load('mail_from'),
				'name' => config_load('site_application_name'),
			);				
			$_keys = array( 
				'%user_full_name%',
				'%bookings_request_table%',
				'%site_url%'
			);
			
			$_values = array(  
				(string)$Session->user['U_FULL_NAME'],
				$_email_html,
				(string)http_get_link('index',array('do'=>_Q_ACT_MAIN ))
			);
			$body = str_replace( $_keys,$_values,file_load_email_template( 'request_bookings','en' ) );
			$subject = string_get_word( 'Chamber Bookings Request' );

			#
			#Store in database or send immediately, Bcc all recipients
			if( config_load('mail_method')==MAIL_METHOD_DB ){
				pc_mail_insert_db( $_from,implode(";",$_to),implode(";",(array)$_cc),implode(";",(array)$_bcc),$subject,$body );
			}else{
				$_email_sent = pc_mail_send( $_to,$_cc,$_bcc,$_from,$subject,$body,true);
			}					
		}
		
		#Audit
		$_audit = array(
			'successful_booking_counter='.$_successful_bookings_counter,
			'failed_bookings_counter='.$_failed_bookings_counter,
			'added_by='.$Session->user['U_USER_ID']
		);
		system_set_audit( string_get_word( 'Submit Request Bookings' ), $_audit );
		
		#Return info
		$Session->AssignMessage( $_message );
		html_send_header( http_get_link('index',array( 'do'=>_Q_ACT_MAIN )));

		return true;		
	}
	/**
	 * user submit booking update request
	 * @return array
	 */
	private function updateBooking(){
		global $DB,$DB_old,$DB_SECURE,$Session,$preferences;	
		$message = false;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('index'));
			return true;
		}
			
		#pull original booking
		$_orig_booking = app_get_chamber_bookings_by_id($_POST['booking_id_edit']);

		#is this user the booked_by person or admin?  If not, we do not allow other users to modify this booking		
		if ($_SESSION['U_USER_ID']!=$_orig_booking['booked_by']) {
			#check if this is admin user, if so, we allow admin to modify the booking
			$_user_data = app_users_data($_SESSION['U_USER_ID']);
				
			if ($_user_data['admin_access']!=1 AND $_user_data['group_admin_access']!=1) {
				
				#user has no permission to modify this booking
				$Session->AssignMessage("No permission to modify this booking.");
				html_send_header( http_get_link('index',array( 'do'=>_Q_ACT_MAIN )));
			}
		}

		$validationError = false;
		$validationErrorMessage = [];
		
		// VALIDATING INPUTS
		// Checking Chamber
		if(!in_array($_POST['chamber_edit'], ["1", "2", "3", "4", "5","6"])) {
			$validationErrorMessage[] = 'Invalid Chamber ID. Must be a number between 1 and 5.';
			$validationError = true;
		}

		// Checking the booking date
		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['booking_date_edit'])) {
			$validationErrorMessage[] = 'Invalid booking date.';
			$validationError = true;
		}
		
		// Checking start-time
		$startTime = (int)$_POST['start_time_edit'];
		if(!($startTime >= 8 && $startTime <= 20)) {
			$validationErrorMessage[] = 'Invalid time format. The hour must be a number between 8 and 20 for start time and 9 and 20 for end time.';
			$validationError = true;
		}
		
		// Checking start-time
		$endTime = (int)$_POST['end_time_edit'];
		if(!($endTime >= 9 && $endTime <= 20)) {
			$validationErrorMessage[] = 'Invalid time format. The hour must be a number between 8 and 20 for start time and 9 and 20 for end time.';
			$validationError = true;
		}
		
		// Checking tester name
		if($_POST['tester_name_edit'] != null && !preg_match("/^[a-zA-Z]+([ '-][a-zA-Z]+)*$/", $_POST['tester_name_edit'])) {
			$validationErrorMessage[] = "Invalid name. Valid name format includes (John, Mary Jane, Anne-Marie, O'Connor).";
			$validationError = true;
		}
		
		// Checking phone number
		if($_POST['phone_number_edit']!= null && !(ctype_digit($_POST['phone_number_edit']) && strlen($_POST['phone_number_edit']) === 10)) {
			$validationErrorMessage[] = 'Invalid phone number. Please enter exactly 10 digits without any spaces, dashes, or special characters.';
			$validationError = true;
		}
		
		if($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			$Session->AssignMessage("<p>Invalid Parameters</p> <ul>" . implode("", $errorListHtml) ."</ul>");
			html_send_header( http_get_link('index',array( 'do'=>_Q_ACT_MAIN )));
		}
		
		#build new booking array
		$_new_booking = array (
			'chamber' 				=> $_POST['chamber_edit'],
			'booking_date'		=> $_POST['booking_date_edit'],
			'start_time'			=> $_POST['start_time_edit'],
			'end_time'				=> $_POST['end_time_edit'],
			'duration'				=> ((int)$_POST['end_time_edit']-(int)$_POST['start_time_edit']),
			'tester_name'			=> $_POST['tester_name_edit'],
			'phone_number'		=> $_POST['phone_number_edit'],
			'status'					=> $_orig_booking['status'],
			'booking_comment'	=> $_POST['booking_comment_edit'],
			'modified_by'			=> (int)$Session->user['U_USER_ID'],
			'date_modified'		=> date('Y-m-d H:i:s')
		);
		
		#any conflict with new booking?
		$_conflict_bookings = app_get_conflict_bookings($_new_booking['booking_date'],$_new_booking['chamber'],$_new_booking['start_time'],$_new_booking['end_time'],$_orig_booking['booking_id']);
	
		if ($_conflict_bookings===false) {
			#compare with original booking
			
			#if no change, booking status stays the same, only update other fields (tester,phone,comment)
			#if this is admin user, we set status to "confirmed"
			if ($preferences['admin_access']==1 OR $preferences['group_preferences']['admin_access']==1) {
				$_new_booking['status'] = 'confirmed';
				
			} #if new booking changed one of the following, we put status to tentative and notify admin [chamber, date, or extended the time allocation]
			elseif( $_new_booking['booking_date'] != $_orig_booking['booking_date'] OR !($_orig_booking['start_time'] <= $_new_booking['start_time'] AND $_orig_booking['end_time'] >= $_new_booking['end_time']) OR $_orig_booking['chamber'] != $_new_booking['chamber'] ) 
			{
				#update status to tentative
				$_new_booking['status'] = 'tentative';
			}
			
			#push old/new value into history table
			$_new_booking_json = json_encode($_new_booking);
			$_orig_booking_json = json_encode($_orig_booking);
			
			$_sql_ary = array(
				'booking_id'	=> $_orig_booking['booking_id'],
				'old_value'		=> $_orig_booking_json,
				'new_value'		=> $_new_booking_json,
				'date_added'	=> date('Y-m-d H:i:s'),
				'added_by'		=> (int)$Session->user['U_USER_ID']
			);

			$build_result = $DB_old->sql_build_array_secure("INSERT", "booking_history", $_sql_ary);

			#Run SQL query
			// $DB->query("INSERT INTO booking_history". $DB_old->sql_build_array('INSERT', $_sql_ary));
			$DB_SECURE->query($build_result['query'], sanitize_input($build_result['queryParams']), $build_result['queryParamsType']);

			
			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "booking", $_new_booking);
			
			// Adding the WHERE clause
			$build_update_result['query'] .=  " WHERE booking_id = ?";
			$build_update_result['queryParams'][] = (int)$_orig_booking['booking_id'];
			$build_update_result['queryParamsType'] .= "i";

			#update booking on booking table	
			// $DB->query("
			// 	UPDATE booking
			// 	SET ". $DB_old->sql_build_array('UPDATE', $_new_booking) ."
			// 	WHERE booking_id=" . (int)$_orig_booking['booking_id']
			// );	
			$DB_SECURE->query($build_update_result['query'], sanitize_input($build_update_result['queryParams']), $build_update_result['queryParamsType']);
			
			#system message
			$_message = '<b class="text-success">Booking updated successfully.</b>';

			###############EMAIL NOTIFICATIONS##############
			if (config_load('mail_enabled') AND !($preferences['admin_access']==1 OR $preferences['group_preferences']['admin_access']==1)) {

				#build bookings update table
				$_email_html = '
				<table border="1" style="border: 1px solid black;border-collapse: collapse;padding: 5px;">
					<tr>
						<th>Booking Date</th>
						<th>Time</th>
						<th>Duration</th>
						<th>Chamber</th>
						<th>Booking Comment</th>
					</tr>';
				
				$_email_html .= '<tr>
									<td>'.$_new_booking['booking_date'].'</td>
									<td>'.app_get_hour_str($_new_booking['start_time']).' - '.app_get_hour_str($_new_booking['end_time']).'</td>
									<td>'.($_new_booking['end_time']-$_new_booking['start_time']).' hr</td>
									<td>'.( (int)$_new_booking['chamber']==6?'6 - Bloor East RAN':$_new_booking['chamber'] ).'</td>
									<td>'.nl2br($_new_booking['booking_comment']).'</td>
								</tr>';
				
				$_email_html .='</table>';
				
				#get booked_by user info
				$_booked_by_user_data = app_users_data($_orig_booking['booked_by']);
				#add into "cc" list
				$data_email_recipients['cc'][$_booked_by_user_data['email']] = array (
					'firstname' 	=> $_booked_by_user_data['firstname'],
					'lastname' 		=> $_booked_by_user_data['lastname'],
				);
				
				#get admin user info
				$_admin_ids = explode(",",config_load('booking_admin'));
				foreach($_admin_ids AS $_aid) {
					$_admin_user_data = app_users_data($_aid);
					#add into "to" list
					$data_email_recipients['to'][$_admin_user_data['email']] = array (
						'firstname' 	=> $_admin_user_data['firstname'],
						'lastname' 		=> $_admin_user_data['lastname'],
					);
				}

				#to 
				foreach($data_email_recipients['to'] AS $_email => $_data) {
					$_to[] = $_email;
					$_to_names[] = $_data['firstname'].' '.$_data['lastname'];
				}
				$_to = array_unique( array_map('strtolower', $_to) );
				$_to_names = array_unique( $_to_names);
					
				#cc
				foreach($data_email_recipients['cc'] AS $_email => $_data) {
					$_cc[] = $_email;
					$_cc_names[] = $_data['firstname'].' '.$_data['lastname'];
				}
				$_cc = array_unique( array_map('strtolower', $_cc) );
				$_cc_names = array_unique( $_cc_names);
									
				$_message .= '  Email notification has been sent To: '. implode(", ",$_to_names);
					
				if (!empty($_cc_names)) {
					$_message .= ', Cc: '.implode(", ",$_cc_names);
				}
				$_message .= ".";				
				
				$_from = array(
					'mail' => config_load('mail_from'),
					'name' => config_load('site_application_name'),
				);				
				$_keys = array( 
					'%user_full_name%',
					'%booking_update_request_table%',
					'%site_url%'
				);
				
				$_values = array(  
					(string)$Session->user['U_FULL_NAME'],
					$_email_html,
					(string)http_get_link('index',array('do'=>_Q_ACT_MAIN ))
				);
				$body = str_replace( $_keys,$_values,file_load_email_template( 'request_booking_update','en' ) );
				$subject = string_get_word( 'Chamber Booking Update' );

				#
				#Store in database or send immediately, Bcc all recipients
				if( config_load('mail_method')==MAIL_METHOD_DB ){
					pc_mail_insert_db( $_from,implode(";",$_to),implode(";",(array)$_cc),implode(";",(array)$_bcc),$subject,$body );
				}else{
					$_email_sent = pc_mail_send( $_to,$_cc,$_bcc,$_from,$subject,$body,true);
				}					
			}
			
			#Audit
			$_audit = array(
				'new_value='.$_new_booking_json,
				'system_message=updated successfully',
				'modified_by='.$Session->user['U_USER_ID']
			);
			system_set_audit( string_get_word( 'Updated Booking' ), $_audit );
		}
		else {
			#system message notify user there is a conflict with the new booking data
			$_failed_bookings_arr = array();
			$_failed_bookings_arr[] = $_new_booking;
			
			#display the list of failed bookings due to conflict
			$_message = '<b class="text-danger">Conflicted booking.  Please check schedule for available timeslot.</b>';
			
			#get conflict bookings html table
			$_message .= app_get_booking_conflict_table_html($_failed_bookings_arr);
			
			#Audit
			$_audit = array(
				'new_value='.$_new_booking_json,
				'system_message=updated failed',
				'modified_by='.$Session->user['U_USER_ID']
			);
			system_set_audit( string_get_word( 'Updated Booking' ), $_audit );
		}		
		
		#Return info
		$Session->AssignMessage( $_message );
		html_send_header( http_get_link('index',array( 'do'=>_Q_ACT_MAIN )));

		return true;		
	}
	/**
	 * user submit booking cancel request
	 * @return array
	 */
	private function cancelBooking(){
		global $DB,$DB_old,$DB_SECURE,$Session,$preferences;
		$message = false;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('index'));
			return true;
		}

		#pull original booking
		$_orig_booking = app_get_chamber_bookings_by_id($_POST['booking_id_cancel']);
		
		#build new booking array
		$_new_booking = array (
			'status'			=> 'cancelled',
			'booking_comment'	=> $_POST['booking_comment_cancel'],
			'modified_by'		=> (int)$Session->user['U_USER_ID'],
			'date_modified'		=> date('Y-m-d H:i:s')
		);
		
			
		#push old/new value into history table
		$_new_booking_json = json_encode($_new_booking);
		$_orig_booking_json = json_encode($_orig_booking);
		
		$_sql_ary = array(
			'booking_id'	=> $_orig_booking['booking_id'],
			'old_value'		=> $_orig_booking_json,
			'new_value'		=> $_new_booking_json,
			'date_added'	=> date('Y-m-d H:i:s'),
			'added_by'		=> (int)$Session->user['U_USER_ID']
		);

		$build_result = $DB_old->sql_build_array_secure("INSERT", "booking_history", $_sql_ary);
		#Run SQL query
		// $DB->query("INSERT INTO booking_history". $DB_old->sql_build_array('INSERT', $_sql_ary));
		$DB_SECURE->query($build_result['query'], sanitize_input($build_result['queryParams']), $build_result['queryParamsType']);


		$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "booking", $_new_booking);
			
		// Adding the WHERE clause
		$build_update_result['query'] .=  " WHERE booking_id = ?";
		$build_update_result['queryParams'][] = (int)$_orig_booking['booking_id'];
		$build_update_result['queryParamsType'] .= "i";

		#update booking on booking table	
		// $DB->query("
		// 	UPDATE booking
		// 	SET ". $DB_old->sql_build_array('UPDATE', $_new_booking) ."
		// 	WHERE booking_id=" . (int)$_orig_booking['booking_id']
		// );	
		$DB_SECURE->query($build_update_result['query'], sanitize_input($build_update_result['queryParams']), $build_update_result['queryParamsType']);

		#system message
		$_message = '<b class="text-success">Booking cancelled successfully.</b>';

		#push email to requestor and admin
		###############EMAIL NOTIFICATIONS##############
		if (config_load('mail_enabled') AND !($preferences['admin_access']==1 OR $preferences['group_preferences']['admin_access']==1)) {

			#build bookings update table
			$_email_html = '
			<table border="1" style="border: 1px solid black;border-collapse: collapse;padding: 5px;">
				<tr>
					<th>Booking Date</th>
					<th>Time</th>
					<th>Duration</th>
					<th>Chamber</th>
					<th>Booking Comment</th>
				</tr>';
			
			$_email_html .= '<tr>
								<td>'.$_orig_booking['booking_date'].'</td>
								<td>'.app_get_hour_str($_orig_booking['start_time']).' - '.app_get_hour_str($_orig_booking['end_time']).'</td>
								<td>'.($_orig_booking['end_time']-$_orig_booking['start_time']).' hr</td>
								<td>'.( (int)$_orig_booking['chamber']==6?'6 - Bloor East RAN':$_orig_booking['chamber'] ).'</td>
								<td>'.nl2br($_new_booking['booking_comment']).'</td>
							</tr>';
			
			$_email_html .='</table>';
			
			#get booked_by user info
			$_booked_by_user_data = app_users_data($_orig_booking['booked_by']);
			#add into "cc" list
			$data_email_recipients['cc'][$_booked_by_user_data['email']] = array (
				'firstname' 	=> $_booked_by_user_data['firstname'],
				'lastname' 		=> $_booked_by_user_data['lastname'],
			);
			
			#get admin user info
			$_admin_ids = explode(",",config_load('booking_admin'));
			foreach($_admin_ids AS $_aid) {
				$_admin_user_data = app_users_data($_aid);
				#add into "to" list
				$data_email_recipients['to'][$_admin_user_data['email']] = array (
					'firstname' 	=> $_admin_user_data['firstname'],
					'lastname' 		=> $_admin_user_data['lastname'],
				);
			}

			#to 
			foreach($data_email_recipients['to'] AS $_email => $_data) {
				$_to[] = $_email;
				$_to_names[] = $_data['firstname'].' '.$_data['lastname'];
			}
			$_to = array_unique( array_map('strtolower', $_to) );
			$_to_names = array_unique( $_to_names);
				
			#cc
			foreach($data_email_recipients['cc'] AS $_email => $_data) {
				$_cc[] = $_email;
				$_cc_names[] = $_data['firstname'].' '.$_data['lastname'];
			}
			$_cc = array_unique( array_map('strtolower', $_cc) );
			$_cc_names = array_unique( $_cc_names);
								
			$_message .= '  Email notification has been sent To: '. implode(", ",$_to_names);
				
			if (!empty($_cc_names)) {
				$_message .= ', Cc: '.implode(", ",$_cc_names);
			}
			$_message .= ".";				
			
			$_from = array(
				'mail' => config_load('mail_from'),
				'name' => config_load('site_application_name'),
			);				
			$_keys = array( 
				'%user_full_name%',
				'%booking_update_request_table%',
				'%site_url%'
			);
			
			$_values = array(  
				(string)$Session->user['U_FULL_NAME'],
				$_email_html,
				(string)http_get_link('index',array('do'=>_Q_ACT_MAIN ))
			);
			$body = str_replace( $_keys,$_values,file_load_email_template( 'cancel_booking','en' ) );
			$subject = string_get_word( 'Chamber Booking Cancellation' );

			#
			#Store in database or send immediately, Bcc all recipients
			if( config_load('mail_method')==MAIL_METHOD_DB ){
				pc_mail_insert_db( $_from,implode(";",$_to),implode(";",(array)$_cc),implode(";",(array)$_bcc),$subject,$body );
			}else{
				$_email_sent = pc_mail_send( $_to,$_cc,$_bcc,$_from,$subject,$body,true);
			}					
		}
			
		#Audit
		$_audit = array(
			'new_value='.$_new_booking_json,
			'system_message=booking cancelled successfully',
			'modified_by='.$Session->user['U_USER_ID']
		);
			system_set_audit( string_get_word( 'Cancelled Booking' ), $_audit );
				
		#Return info
		$Session->AssignMessage( $_message );
		html_send_header( http_get_link('index',array( 'do'=>_Q_ACT_MAIN )));

		return true;		
	}
	/**
	 * admin update tentative bookings
	 * @return array
	 */
	private function adminUpdateTentativeBooking(){
		global $DB,$DB_old,$DB_SECURE,$Session;		
		$message = false;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('index'));
			return true;
		}
		
		#get all booking ids on the UI list
		$_booking_ids_arr = explode(",",$_POST['booking_ids']);
		
		#validate comment fields
		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages
		
		foreach($_booking_ids_arr AS $_bid) {
			$_admin_comment = $_POST['tentative-'.$_bid.'-admin_comment'] ?? '';
			if ($_admin_comment && preg_match('/[<>\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $_admin_comment)) {
				$validationError = true;
				$validationErrorMessage[] = "Comment cannot contain HTML or control characters.";
			}
		}
		
		// If any validation failed
		if ($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			$Session->AssignMessage("<p>Invalid comments.  Please try again.</p> <ul>" . implode("", $errorListHtml) ."</ul>");
			
			#is this existing row? if so we return user back to same iccid
			if ($_POST['id'] != '') {
				html_send_header(http_get_link('index'));
			}
			return true;
		}

		#we go over each admin_action-tentative-x button and see if we have anything to update
		$_found_update = false;
		$_updated_bookings = array();
		$_modified_conflict_booking_arr = array();
		foreach($_booking_ids_arr AS $_bid) {
			if ($_POST['admin_action-tentative-'.$_bid]=='approve' OR $_POST['admin_action-tentative-'.$_bid]=='reject') {
				$_found_update = true;
				
				#we update database to approve this booking
				#pull original booking
				$_orig_booking = app_get_chamber_bookings_by_id($_bid);
				
				#build new booking array
				$_new_booking = array (
					'status'			=> ($_POST['admin_action-tentative-'.$_bid]=='approve'?'confirmed':$_POST['admin_action-tentative-'.$_bid]),
					'booking_comment'	=> $_POST['tentative-'.$_bid.'-admin_comment'],
					'modified_by'		=> (int)$Session->user['U_USER_ID'],
					'date_modified'		=> date('Y-m-d H:i:s')
				);

				#save updated bookings for email purpose
				$_updated_bookings[$_bid] = array(
					'booking_date'	=> $_orig_booking['booking_date'],
					'start_time'	=> $_orig_booking['start_time'],
					'end_time'		=> $_orig_booking['end_time'],
					'duration'		=> $_orig_booking['duration'],
					'chamber'		=> $_orig_booking['chamber'],
					'status'		=> ($_POST['admin_action-tentative-'.$_bid]=='approve'?'Approved':'Rejected'),
					'admin_comment'	=> $_new_booking['booking_comment']
				);
					
				#push old/new value into history table
				$_new_booking_json = json_encode($_new_booking);
				$_orig_booking_json = json_encode($_orig_booking);
				
				$_sql_ary = array(
					'booking_id'	=> $_orig_booking['booking_id'],
					'old_value'		=> $_orig_booking_json,
					'new_value'		=> $_new_booking_json,
					'date_added'	=> date('Y-m-d H:i:s'),
					'added_by'		=> (int)$Session->user['U_USER_ID']
				);

				$build_result = $DB_old->sql_build_array_secure("INSERT", "booking_history", $_sql_ary);
				
				#replace json_objects with proper format and sanitized values
				$build_result['queryParams'][1] = json_encode(sanitize_input($_orig_booking));
				$build_result['queryParams'][2] = json_encode(sanitize_input($_new_booking));
				
				#Run SQL query
				$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);

				$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "booking", $_new_booking);
					
				// Adding the WHERE clause
				$build_update_result['query'] .=  " WHERE booking_id = ?";
				$build_update_result['queryParams'][] = (int)$_orig_booking['booking_id'];
				$build_update_result['queryParamsType'] .= "i";


				#update booking on booking table	
				// $DB->query("
				// 	UPDATE booking
				// 	SET ". $DB_old->sql_build_array('UPDATE', $_new_booking) ."
				// 	WHERE booking_id=" . (int)$_orig_booking['booking_id']
				// );	
				$DB_SECURE->query($build_update_result['query'], sanitize_input($build_update_result['queryParams']), $build_update_result['queryParamsType']);		
		
			} 
			elseif ($_POST['admin_action-tentative-'.$_bid]=='modify') {			
				#we update database to approve this booking
				#pull original booking
				$_orig_booking = app_get_chamber_bookings_by_id($_bid);
				
				#check if there are any existing bookings that conflicts with the modified booking
				$_conflict_bookings = app_get_conflict_bookings($_orig_booking['booking_date'],$_POST['tentative-'.$_bid.'-chamber'],$_POST['tentative-'.$_bid.'-start_time'],$_POST['tentative-'.$_bid.'-end_time'],$_bid);

				#if no conflict, we insert the booking into database
				if ($_conflict_bookings===false) {	
					$_found_update = true;
					
					#build new booking array
					$_new_booking = array (
						'chamber'			=> $_POST['tentative-'.$_bid.'-chamber'],
						'start_time'		=> $_POST['tentative-'.$_bid.'-start_time'],
						'end_time'			=> $_POST['tentative-'.$_bid.'-end_time'],
						'duration'			=> ((int) $_POST['tentative-'.$_bid.'-end_time'] - (int) $_POST['tentative-'.$_bid.'-start_time']),
						'status'			=> 'confirmed',
						'booking_comment'	=> $_POST['tentative-'.$_bid.'-admin_comment'],
						'modified_by'		=> (int)$Session->user['U_USER_ID'],
						'date_modified'		=> date('Y-m-d H:i:s')
					);

					#save updated bookings for email purpose
					$_updated_bookings[$_bid] = array(
						'booking_date'	=> $_orig_booking['booking_date'],
						'start_time'	=> $_new_booking['start_time'],
						'end_time'		=> $_new_booking['end_time'],
						'duration'		=> $_new_booking['duration'],
						'chamber'		=> $_new_booking['chamber'],
						'status'		=> 'Modified-Approved',
						'admin_comment'	=> $_new_booking['booking_comment']
					);
						
					#push old/new value into history table
					$_new_booking_json = json_encode($_new_booking);
					$_orig_booking_json = json_encode($_orig_booking);
					
					$_sql_ary = array(
						'booking_id'	=> $_orig_booking['booking_id'],
						'old_value'		=> $_orig_booking_json,
						'new_value'		=> $_new_booking_json,
						'date_added'	=> date('Y-m-d H:i:s'),
						'added_by'		=> (int)$Session->user['U_USER_ID']
					);

					$build_result = $DB_old->sql_build_array_secure("INSERT", "booking_history", $_sql_ary);
					
					#replace json_objects with proper format and sanitized values
					$build_result['queryParams'][1] = json_encode(sanitize_input($_orig_booking));
					$build_result['queryParams'][2] = json_encode(sanitize_input($_new_booking));
					
					#Run SQL query
					// $DB->query("INSERT INTO booking_history". $DB_old->sql_build_array('INSERT', $_sql_ary));
					$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);

					$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "booking", $_new_booking);
						
					// Adding the WHERE clause
					$build_update_result['query'] .=  " WHERE booking_id = ?";
					$build_update_result['queryParams'][] = (int)$_orig_booking['booking_id'];
					$build_update_result['queryParamsType'] .= "i";

					#update booking on booking table	
					// $DB->query("
					// 	UPDATE booking
					// 	SET ". $DB_old->sql_build_array('UPDATE', $_new_booking) ."
					// 	WHERE booking_id=" . (int)$_orig_booking['booking_id']
					// );	
					$DB_SECURE->query($build_update_result['query'], sanitize_input($build_update_result['queryParams']), $build_update_result['queryParamsType']);
				}
				else {
					#we store this one and use system message to notify admin that this one has a conflict
					$_modified_conflict_booking_arr[] = array(
						'booking_id'		=> $_bid,
						'chamber'			=> $_POST['tentative-'.$_bid.'-chamber'],
						'booking_date'		=> $_orig_booking['booking_date'],
						'start_time'		=> $_POST['tentative-'.$_bid.'-start_time'],
						'end_time'			=> $_POST['tentative-'.$_bid.'-end_time'],
						'booked_by'			=> $_orig_booking['booked_by'],
						'tester_name'		=> $_orig_booking['tester'],
						'phone_number'		=> $_orig_booking['phone_number'],
						'booking_comment'	=> $_POST['tentative-'.$_bid.'-admin_comment']						
					);
				}				
			}
		}
		
		#system message
		#do we have any successful bookings?
		if (count($_updated_bookings) > 0 ) {
			$_message = '<b class="text-success">'.count($_updated_bookings).' booking updated successfully.</b>';
		}
		if (count($_modified_conflict_booking_arr) > 0) {
			#display the list of failed bookings due to conflict
			$_message .= '<br/><b class="text-danger">'.count($_modified_conflict_booking_arr).' modified booking(s) has conflict.  Booking(s) listed below.</b>';
			
			#get conflict bookings html table
			$_message .= app_get_booking_conflict_table_html($_modified_conflict_booking_arr);
		}

		###############EMAIL NOTIFICATIONS##############
		if (config_load('mail_enabled') AND $_found_update) {
			
			#build bookings update table
			$_email_html = '
			<table border="1" style="border: 1px solid black;border-collapse: collapse;padding: 5px;">
				<tr>
					<th>Booking Date</th>
					<th>Time</th>
					<th>Duration</th>
					<th>Chamber</th>
					<th>Status</th>
					<th>Admin Comment</th>
				</tr>';
			foreach($_updated_bookings AS $_bid => $_b_data) {
				$_email_html .= '<tr>
									<td>'.$_b_data['booking_date'].'</td>
									<td>'.app_get_hour_str($_b_data['start_time']).' - '.app_get_hour_str($_b_data['end_time']).'</td>
									<td>'.$_b_data['duration'].' hr</td>
									<td>'.( (int)$_b_data['chamber']==6?'6 - Bloor East RAN':$_b_data['chamber'] ).'</td>
									<td>'.$_b_data['status'].'</td>
									<td>'.sanitize_input($_b_data['admin_comment']).'</td>
								</tr>';
			}
			$_email_html .='</table>';
			
			#get booked_by user info
			$_booked_by_user_data = app_users_data($_POST['id']);
			#add into "To" list
			$data_email_recipients['to'][$_booked_by_user_data['email']] = array (
				'firstname' 	=> $_booked_by_user_data['firstname'],
				'lastname' 		=> $_booked_by_user_data['lastname'],
			);
			
			#get admin user info
			$_admin_ids = explode(",",config_load('booking_admin'));
			foreach($_admin_ids AS $_aid) {
				$_admin_user_data = app_users_data($_aid);
				#add into "cc" list
				$data_email_recipients['cc'][$_admin_user_data['email']] = array (
					'firstname' 	=> $_admin_user_data['firstname'],
					'lastname' 		=> $_admin_user_data['lastname'],
				);
			}

			#to 
			foreach($data_email_recipients['to'] AS $_email => $_data) {
				$_to[] = $_email;
				$_to_names[] = $_data['firstname'].' '.$_data['lastname'];
			}
			$_to = array_unique( array_map('strtolower', $_to) );
			$_to_names = array_unique( $_to_names);
				
			#cc
			foreach($data_email_recipients['cc'] AS $_email => $_data) {
				$_cc[] = $_email;
				$_cc_names[] = $_data['firstname'].' '.$_data['lastname'];
			}
			$_cc = array_unique( array_map('strtolower', $_cc) );
			$_cc_names = array_unique( $_cc_names);
								
			$_message .= '  Email notification has been sent To: '. implode(", ",$_to_names);
				
			if (!empty($_cc_names)) {
				$_message .= ', Cc: '.implode(", ",$_cc_names);
			}
			$_message .= ".";				
			
			$_from = array(
				'mail' => config_load('mail_from'),
				'name' => config_load('site_application_name'),
			);				
			$_keys = array( 
				'%admin_full_name%',
				'%updated_bookings_table%',
				'%site_url%'
			);
			
			$_values = array(  
				(string)$Session->user['U_FULL_NAME'],
				$_email_html,
				(string)http_get_link('index',array('do'=>_Q_ACT_MAIN ))
			);
			$body = str_replace( $_keys,$_values,file_load_email_template( 'admin_update_tentative_bookings','en' ) );

			$subject = string_get_word( 'Chamber Bookings Updated' );

			#
			#Store in database or send immediately, Bcc all recipients
			if( config_load('mail_method')==MAIL_METHOD_DB ){
				pc_mail_insert_db( $_from,implode(";",$_to),implode(";",(array)$_cc),implode(";",(array)$_bcc),$subject,$body );
			}else{
				$_email_sent = pc_mail_send( $_to,$_cc,$_bcc,$_from,$subject,$body,true);
			}					
		}
			
		#Audit
		$_audit = array(
			'bookings_value='.json_encode($_updated_bookings),
			'system_message=bookings updated successfully',
			'modified_by='.$Session->user['U_USER_ID']
		);
		system_set_audit( string_get_word( 'Admin Update Tentative Booking' ), $_audit );
				
		#Return info
		$Session->AssignMessage( $_message );
		html_send_header( http_get_link('index',array( 'do'=>_Q_ACT_MAIN )));

		return true;		
	}

	private function isAllDateFormat($array) {
    foreach ($array as $value) {
			if (!is_string($value) || strlen($value) !== 10) {
				return false;
			}
			
			if (!preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $value)) {
				return false;
			}
    }
    return true;
	}
	/**
	 * Load more Schedule Dates HTML tables
	 * @return array
	 */
	private function getDateSchedule(){
		global $DB,$Session;		
		$message = false;
		if (!$Session->valid || empty($Session->user['U_USER_ID'])) {
			http_response_code(403);
			header('Content-Type: application/json; charset=utf-8');
			echo json_encode(['message' => 'Unauthorized']);
			return;
		}
		
		#get data from ajax POST
		$_date_string = $_POST['date_string'];
		$_loaded_dates = $_POST['loaded_dates'];

		if(!preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $_date_string) || !$this->isAllDateFormat($_loaded_dates)) {
			http_response_code(400);
			$_output = array(
				"message" 	=> "Invalid input parameters"
			);
			echo json_encode($_output);
			return;
		}
		
		#get today's date
		$date = DateTime::createFromFormat('m/d/Y', $_date_string);
		
		#get daterange (preset in app_get_day_range of 7 days before/after today)
		$daterange = app_get_day_range($date);
		
		#get schedule date in html tables
		$data_schedule_table_html = app_get_schedule_date_html($daterange,$_loaded_dates);
		
		#get loaded dates in string array format
		$data_loaded_dates = app_combine_loaded_dates($daterange,$_loaded_dates);
		
		#store final data
		$_final_data = array(
			'new_schedule_table_html'	=> $data_schedule_table_html,
			'new_loaded_dates'			=> $data_loaded_dates
		);
		
		$_message = "Successful";
		
		#		
		$_output = array(
			"message" 	=> $_message,
			"data"		=> $_final_data
		);

		//return json_encode($_output);
		echo json_encode($_output);
		return;
	}
}
?>