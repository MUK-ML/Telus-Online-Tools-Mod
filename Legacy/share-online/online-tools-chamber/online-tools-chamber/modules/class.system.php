<?php
/**
* @version $Id: class.users.php 2012-11-22 11:07 
* @package AppName
* @subpackage	Modules
* Index module class
*
* This file contains methods for users module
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
class System{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns_bookings = array(
		1=>'booking_date',
		2=>'tester_name',
		3=>'status',
	);
	var $_f_columns_user_group = array(
		1=>'name',
	);
	/**
	*
	*/
	var $_f_default = 1;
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
		/**
		* The user has access to this page?
		*/
		if( $preferences['admin_access'] != 1 AND $preferences['group_preferences']['admin_access'] != 1)
		{
			trigger_error( string_get_word( 'Sorry, you have reach a page that does not exists.'), E_USER_ERROR );
		}		
		// Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		// Load dictionaries to use
		$this->lang = file_load_dictionary( array('index'),$preferences['language'] );
		// Get the action to execute

		switch( $this->action ){
			case('application_version_save'):
				$this->Application_Version_Save();
			break;
			case('user_group'):
				$this->User_Group();
			break;		
			case('user_group_form'):
				$this->User_Group_Form();
			break;	
			case('user_group_save'):
				$this->User_Group_Save();
			break;
			case('user_group_delete'):
				$this->User_Group_Delete();
			break;
			case('bookings'):
				$this->Bookings();
			break;
			case('booking_form'):
				$this->Booking_Form();
			break;	
			case('booking_form_save'):
			case('booking_form_save_and_email'):
				$this->Booking_Form_Save();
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
		global $Session,$DB,$hiddens,$pagination,$message,$preferences;
		global $data_tables;

		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'system',
			_Q_VAR_ACTION		=> ''
		);
		
		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns[ $this->_f_default ], $this->_f_columns, http_get_var( _Q_VAR_ORDER ), $this->_f_order );
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		
		#get active/inactive count for each system table
		$data_tables['user_group'] = app_groups_data(-1);
		$data_tables['users']['active'] = app_users_data(-1,"u.enabled=1");
		$data_tables['users']['inactive'] = app_users_data(-1,"u.enabled=0");
		
		$today = date("Y-m-d");
		$today = DateTime::createFromFormat('Y-m-d', $today);
		$_today_string = $today->format("Y-m-d");
		
		// $_where = '(booking_date > "'.$_today_string.'" OR (booking_date="'.$_today_string.'" AND end_time > '.$today->format('H').'))';
		$_where['query'] = "(booking_date > ? OR (booking_date = ? AND end_time > ?))";
		$_where['queryParams'] = sanitize_input([$_today_string, $_today_string, $today->format('H')]);
		$_where['queryParamsType'] = "sss";

		$_upcoming_bookings = app_get_chamber_bookings(null,$_where,'');
		$data_tables['bookings']['upcoming'] = ($_upcoming_bookings==false?0:count($_upcoming_bookings));
		
		// $_where = '(booking_date < "'.$_today_string.'" OR (booking_date="'.$_today_string.'" AND end_time <= '.$today->format('H').'))';
		$_where['query'] = "(booking_date < ? OR (booking_date = ? AND end_time <= ?))";
		$_where['queryParams'] = sanitize_input([$_today_string, $_today_string, $today->format('H')]);
		$_where['queryParamsType'] = "sss";
		$_past_bookings = app_get_chamber_bookings(null,$_where,'');
		$data_tables['bookings']['past'] = ($_past_bookings==false?0:count($_past_bookings));
		
		// $_where = 'status="tentative"';
		$_where['query'] = "status = ?";
		$_where['queryParams'] = ["tentative"];
		$_where['queryParamsType'] = 's';	
		$_tentative_bookings = app_get_chamber_bookings(null,$_where,'');
		$data_tables['bookings']['tentative'] = ($_tentative_bookings==false?0:count($_tentative_bookings));
		
		#get list of users that will receive admin email notifications
		$data_tables['admin_email']['users'] = app_get_admin_email_users();
		$data_tables['application_version'] = config_load('site_application_version');
		create_csrf_token();

		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'system',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Save the application version from the system summary page.
	 * @return bool
	 */
	private function Application_Version_Save(){
		global $DB_SECURE,$Session;
		if (!isset($_POST['token']) || !validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage('Page token expired. Please try again.');
			html_send_header(http_get_link('system', array('do'=>'main')));
			return true;
		}

		$version = trim((string)($_POST['application_version'] ?? ''));
		if ($version === '' || strlen($version) > 64 || !preg_match('/\A[A-Za-z0-9][A-Za-z0-9._+-]*\z/D', $version)) {
			$Session->AssignMessage('Invalid application version. Use letters, numbers, dots, hyphens, underscores, or plus signs.');
			html_send_header(http_get_link('system', array('do'=>'main')));
			return true;
		}

		$query = 'UPDATE '.DB_TBL_CONFIGURATION.' SET configvalue = ? WHERE configname = ?';
		$DB_SECURE->query($query, [$version, 'site_application_version'], 'ss');
		$Session->AssignMessage('Application version updated.');
		html_send_header(http_get_link('system', array('do'=>'main')));
		return true;
	}
	/**
	 * Show the User Group
	 * @return bool
	 */
	private function User_Group(){
		global $Session,$DB,$hiddens,$pagination,$message,$preferences;
		global $data_user_groups,$data_filter_groups;
		
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'system',
			_Q_VAR_ACTION		=> 'user_group'
		);
		
		
		$_filter_control = ( (string)http_get_var('filter') === 'true' ) ? true : false;

		/**
		* Get / Set defaults
		* We try to get all the defaults here, filtering etc from the database. 
		* If a filter has been set manually, it will be taken as top priority
		* Set filter_control to TRUE as we want to filter out the data
		*/
		/*
		if( $preferences['system_user_group_filters']['status'] != '' && !$_filter_control )
		{
			$_filter_control = true;
			http_set_var( 'filter-group', ($preferences['system_user_group_filters']['status']!=''?$preferences['system_user_group_filters']['status']:-1));
		}
		*/

		#Set the condition for the filter dropdowns later on....
		$_sql_where_filter = $_sql_where;
		#More filtering.. did we set any filter?
		/*
		if( $_filter_control )
		{
			if( http_get_var('filter-group') >= 0 )
			{
				$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 's.enabled = ' . (int)http_get_var('filter-group');
			}
		}
		*/
		#Do we have a search term?
		$_search_query = trim( http_get_var( _Q_VAR_SEARCHBOX ) );
		if( $_search_query != '' ){
			$_search_query_set = '[[:<:]]'.str_replace(' ',"[[:>:]]|[[:<:]]",$_search_query).'[[:>:]]';
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . "g.name REGEXP '". $_search_query_set ."'";
		}
		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns_user_group[ $this->_f_default ], $this->_f_columns_user_group, http_get_var( _Q_VAR_ORDER ), $this->_f_order );

		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);

		$_total_user_groups = app_groups_data( -1,false,$_sql_where );

		$data_user_groups = ( (int)$_total_user_groups > 0 ) ? app_groups_data( null,false,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) : null;	

		#Set pagination environment
		$_http_query = array(
			_Q_VAR_ORDER => http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX => urlencode( http_get_var(_Q_VAR_SEARCHBOX) ),
			#Filters
			'filter' => http_get_var('filter'),
			'filter-group' => (int)http_get_var('filter-group')
		);
		$pagination = html_pagination( 
			(int)$_sql_offset,
			(int)$_sql_limit,
			(int)$_total_user_groups,
			(string)http_get_link('system',array_merge(array( 'do'=>'user_group'), $_http_query)) 
		);		
		/**
		*	Set Filtering groups
		*/		
		//$data_filter_groups = array(1 => 'Active', 0 => 'Inactive');
		
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		# Extra tasks.. we save all user preferences based on filters, etc.
		/*
		if( $_filter_control )
		{
			$_pref = array(
				'status' => http_get_var('filter-group')
			);
			app_save_user_preferences( 'system_po_status_filters', $_pref );
		}
		*/
		# Load module template
		template_load( 'system.user_group',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the user group form
	 * @return bool
	 */
	private function User_Group_Form(){
		
		#global variables declared for form template
		global $message,$Session;
		global $data_user_group;
		global $dropdown;

		# For users form template
		$dropdown['yes_no'] = app_yes_no_option();
		$data_user_group = app_groups_data(http_get_var('id'));
		
		#generate new CSRF token
		create_csrf_token();

		# Set message
		$message = $Session->GetMessage();
		
		# Title
		$Session->title = html_set_title();
		
		# Load module template
		template_load( 'system.user_group_form' );
		system_garbage_collection();
		return true;		
	}
	/*
	* Function User_Group_Save()
	* Saving the user group form. Either a new user group will be created or an existing user group will be updated.
	* @param none
	* @Return none
	*/	
	private function User_Group_Save(){
		global $DB,$DB_old,$DB_SECURE,$Session;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('system',array( 'do'=>'user_group' )) );
			return true;
		}
		
		// VALIDATING INPUTS
		$validationError = false;
		$validationErrorMessage = [];
		
		// Fetch field values
		$valueName = trim($_POST['name']) ?? '';
		$valueDescription = trim($_POST['description']) ?? '';
		$valueAdminAccess = $_POST['admin_access'] ?? '';
		$valueViewAllBookings = $_POST['view_all_bookings'] ?? '';
		$valueBookingRestriction1w = $_POST['booking_restriction_1w'] ?? '';
		
		// Name - Alphabets and spaces and apostrophes
		if ($valueName == '') {
			$validationError = true;
			$validationErrorMessage[] = "Please provide a User Group Name.";
		}
		elseif ($valueName && !preg_match("/^[a-zA-Z0-9-' ]+$/", $valueName)) {
			$validationError = true;
			$validationErrorMessage[] = "User Group Name. Only alphabets, numbers, spaces, hyphens, and apostrophes are allowed.";
		}
		
		// Description - plain text only
		if ($valueDescription=='') {
			$validationError = true;
			$validationErrorMessage[] = "Please provide a Description.";
		}
		elseif ($valueDescription && preg_match('/[<>\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $valueDescription)) {
			$validationError = true;
			$validationErrorMessage[] = "Description cannot contain HTML or control characters.";
		}
		
		// Admin Access - Can be 0 or 1
		if ($valueAdminAccess && !preg_match('/^[01]$/', $valueAdminAccess)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid selection for Admin Access field.";
		}
		
		// View all bookings - Can be 0 or 1
		if ($valueViewAllBookings && !preg_match('/^[01]$/', $valueViewAllBookings)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid selection for View All Bookings field.";
		}
		
		// Booking Restriction 1 Week - Can be 0 or 1
		if ($valueBookingRestriction1w && !preg_match('/^[01]$/', $valueBookingRestriction1w)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid selection for Booking Restriction - 1 Week field.";
		}
		
		// If any validation failed
		if ($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			$Session->AssignMessage("<p>Invalid Parameters.  Please try again.</p> <ul>" . implode("", $errorListHtml) ."</ul>");
			
			#is this existing row? if so we return user back to same group id
			if ($_POST['id'] != 0) {
				html_send_header(http_get_link('system', array('do'=> 'user_group_form', 'id' => $_POST['id'])));
			}
			else { //back to empty form
				html_send_header(http_get_link('system', array('do'=> 'user_group_form',)));
			}
			return true;
		}
	
		//-------------------------------------------
		//	Get selected item and preferences values
		//-------------------------------------------
		$vars = $_POST;
		$_user_group_id = $vars[_Q_VAR_ID];
		
		#prepare preferences array
		$preferences['booking_restriction_1w'] = $vars['booking_restriction_1w'];
		$preferences['view_all_bookings'] = $vars['view_all_bookings'];

		//-------------------------------
		//  Prepare database array
		//-------------------------------
		$_sql_ary = array(
			'name'						=> (string)$vars['name'],
			'admin_access'				=> (int)$vars['admin_access'],
			'preferences'				=> json_encode($preferences),
			'description'				=> (string)$vars['description'],
		);				

		//-------------------------------
		//  Adding new user group to database
		//-------------------------------			
		if ($_user_group_id == 0) {
		
			$existing_user_group = app_groups_data(null,false,'name="'.$vars['name'].'"');

			if ($existing_user_group !==false) {
				$_message = sprintf( string_get_word( 'User group <i><b>%s</b></i> already exists.'), htmlspecialchars((string)$vars['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') );
				$_audit = $_sql_ary;			
				system_set_audit( string_get_word( 'Failed adding new user group.  User group already exist.' ), $_audit );	
			}
			else {
				
				$build_result = $DB_old->sql_build_array_secure("INSERT", "groups", $_sql_ary);
				
				#we sanitize preferences json values and rebuild it, so sanitize_input will not break json_object string
				$build_result['queryParams'][2] = json_encode(sanitize_input($preferences));
				
				#Run SQL query
				$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);

				$_message = sprintf( string_get_word( 'User Group <b>%s</b> has been added.'), htmlspecialchars((string)$vars['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') );
				$_audit = $_sql_ary;			
				system_set_audit( string_get_word( 'New User Group Added' ), $_audit );	
			}
		}
		//-------------------------------
		//	Updating existing user group
		//-------------------------------
		else {
			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "groups", $_sql_ary);
						
			// Adding the WHERE clause
			$build_update_result['query'] .=  " WHERE group_id = ?";
			$build_update_result['queryParams'][] = (int)$_user_group_id;
			$build_update_result['queryParamsType'] .= "i";

			$DB_SECURE->query($build_update_result['query'], $build_update_result['queryParams'], $build_update_result['queryParamsType']);
			
			
			//--------------------------------
			//  Printing the system message
			//--------------------------------
			$_message = sprintf( string_get_word( 'User Group <b>%s</b> has been updated.'), htmlspecialchars((string)$vars['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') );

			$_audit = $_sql_ary;
			system_set_audit( string_get_word( 'User Group Updated' ), $_audit );							
		}			
		
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			http_json_return($_success,$_message);
		}else{
			$Session->AssignMessage( $_message );
			if( $_return == _PAGE_FORM )
				$this->Main();
			else
				html_send_header( http_get_link('system',array( 'do'=>'user_group' )) );
			return true;
		}
		return true;
	}
	/**
	 * Show all bookings
	 * @return bool
	 */
	private function Bookings(){
		global $Session,$DB,$hiddens,$pagination,$message,$preferences;
		global $data_filter_bookings,$data_bookings,$data_booking_users;

		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'system',
			_Q_VAR_ACTION		=> 'bookings'
		);

		$validationError = false;
		$validationErrorMessage = [];

		// INPUT VALIDATIONS

		// Filter Status
		if(http_get_var('filter-status') && !in_array(http_get_var('filter-status'), ["0", "cancel_pending", "cancelled", "confirmed", "reject", "tentative"])) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid status ID. Accepted values are: All, Cancel-Pending Verification, Cancelled, Confirmed, Rejected, or Tentative.";
		}
		
		// Booked By
		if(http_get_var('filter-booked_by') && !ctype_digit(http_get_var('filter-booked_by'))) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid user ID for 'Booked by'. The value must be an integer.";
		}

		// Date Range
		if(http_get_var('filter-date_range') && !in_array((int)http_get_var('filter-date_range'), [0, 1])) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid Date range filter. Accepted values 0 for 'All' and 1 for 'Range'";
		}

		// Start Date
		if(http_get_var('filter-date_range-start') && !preg_match('/^\d{2}\/\d{2}\/\d{4}$/', http_get_var('filter-date_range-start'))) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid time format. The hour must be a number between 8 and 20 for start time and 9 and 20 for end time.";
		}
		
		// End Date
		if(http_get_var('filter-date_range-end') && !preg_match('/^\d{2}\/\d{2}\/\d{4}$/', http_get_var('filter-date_range-end'))) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid time format. The hour must be a number between 8 and 20 for start time and 9 and 20 for end time.";
		}

		if($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			$Session->AssignMessage("<p>Invalid Parameters</p> <ul>" . implode("", $errorListHtml) ."</ul>");
			html_send_header( http_get_link('index', $hiddens));
			return true;
		}

		$_filter_control = ( http_get_var('filter-status') != '' OR http_get_var('filter-booked_by') != '' OR http_get_var('filter-date_range') != '') ? true : false;

		/**
		* Get / Set defaults
		* We try to get all the defaults here, filtering etc from the database. 
		* If a filter has been set manually, it will be taken as top priority
		* Set filter_control to TRUE as we want to filter out the data
		*/
		if( ($preferences['system_bookings_filters']['status'] != '' OR $preferences['system_bookings_filters']['booked_by'] != '' OR $preferences['system_bookings_filters']['date_range'] != '') && !$_filter_control )
		{
			$_filter_control = true;
			http_set_var( 'filter-status', ($preferences['system_bookings_filters']['status']!=''?$preferences['system_bookings_filters']['status']:''));
			http_set_var( 'filter-booked_by', ($preferences['system_bookings_filters']['booked_by']!=''?$preferences['system_bookings_filters']['booked_by']:''));
			http_set_var( 'filter-date_range', ($preferences['system_bookings_filters']['date_range']!=''?$preferences['system_bookings_filters']['date_range']:''));
			http_set_var( 'filter-date_range-start', ($preferences['system_bookings_filters']['date_range']!=''?$preferences['system_bookings_filters']['date_range-start']:''));
			http_set_var( 'filter-date_range-end', ($preferences['system_bookings_filters']['date_range']!=''?$preferences['system_bookings_filters']['date_range-end']:''));
		}

		#Set the condition for the filter dropdowns later on....
		$_sql_where_filter = $_sql_where = ["query" => "", "queryParams" => [], "queryParamsType" => ""];
		#More filtering.. did we set any filter?
		
		if( $_filter_control )
		{
			if( http_get_var('filter-status') != '0' AND http_get_var('filter-status') != '' ) {
				// $_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'b.status = "' . http_get_var('filter-status') .'"';
				if($_sql_where["query"] !== "") {
					$_sql_where["query"] .= " AND b.status = ?";
				} else {
					$_sql_where["query"] .= "b.status = ?";
				}
				$_sql_where["queryParams"][] = http_get_var('filter-status');
				$_sql_where["queryParamsType"] .= "s";
			}
			
			if( http_get_var('filter-booked_by') != '0' AND http_get_var('filter-booked_by') != '' ) { 
				// $_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'b.booked_by = "' . http_get_var('filter-booked_by') .'"';
				if($_sql_where["query"] !== "") {
					$_sql_where["query"] .= " AND b.booked_by = ?";
				} else {
					$_sql_where["query"] .= "b.booked_by = ?";
				}
				$_sql_where["queryParams"][] = http_get_var('filter-booked_by');
				$_sql_where["queryParamsType"] .= "s";
			}
			
			if( http_get_var('filter-date_range') == '1')
			{ 
				if (trim(http_get_var('filter-date_range-start')) != '') {
					#date range START
					#convert booking_date from m/d/Y to Y-m-d
					$_date_start = DateTime::createFromFormat('m/d/Y',http_get_var('filter-date_range-start'));			
					$_date_start_str = $_date_start->format("Y-m-d");		

					// $_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'b.booking_date >= "' . $_date_start_str .'"';
					if($_sql_where["query"] !== "") {
						$_sql_where["query"] .= " AND b.booking_date >= ?";
					} else {
						$_sql_where["query"] .= "b.booking_date >= ?";
					}
					$_sql_where["queryParams"][] = $_date_start_str;
					$_sql_where["queryParamsType"] .= "s";
				}
				
				if (trim(http_get_var('filter-date_range-end')) != '') {
					#date range END
					#convert booking_date from m/d/Y to Y-m-d
					$_date_end = DateTime::createFromFormat('m/d/Y',http_get_var('filter-date_range-end'));			
					$_date_end_str = $_date_end->format("Y-m-d");				
					// $_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . 'b.booking_date <= "'. $_date_end_str. '"';
					if($_sql_where["query"] !== "") {
						$_sql_where["query"] .= " AND b.booking_date <= ?";
					} else {
						$_sql_where["query"] .= "b.booking_date <= ?";
					}
					$_sql_where["queryParams"][] = $_date_end_str;
					$_sql_where["queryParamsType"] .= "s";
				}
			}
		}

		/*
		#Do we have a search term?
		$_search_query = trim( http_get_var( _Q_VAR_SEARCHBOX ) );
		if( $_search_query != '' ){
			$_search_query_set = '[[:<:]]'.str_replace(' ',"[[:>:]]|[[:<:]]",$_search_query).'[[:>:]]';
			$_sql_where .= ( ( $_sql_where ) ? ' AND ' : '' ) . "g.name REGEXP '". $_search_query_set ."'";
		}
		*/
		#
		$_sql_sort 		= '';
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit 	= (int)$preferences['results_per_page'];
		$_sql_sort 		= sql_get_order( $this->_f_columns_bookings[ $this->_f_default ], $this->_f_columns_bookings, http_get_var( _Q_VAR_ORDER ), $this->_f_order );
		#

		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);

		$_total_bookings = count((array)app_get_chamber_bookings(null, $_sql_where, '', $_sql_sort, $_sql_group));

		$data_bookings = ( (int)$_total_bookings > 0 ) ? app_get_chamber_bookings(null, $_sql_where, '', $_sql_sort, $_sql_group, $_sql_limit, $_sql_offset, $_cache_ttl, $_fields) : null;	
		
		#extract all users that has 1 or more bookings (for filter)
		$data_booking_users = array();
		$_all_bookings = app_get_chamber_bookings(null, '', '');
		foreach($_all_bookings AS $_id => $_data) {
			$data_booking_users[$_data['booked_by']] = $_data['booked_by_fullname'];
		}
		#sort array by user fullname
		asort($data_booking_users);

		#Set pagination environment
		$_http_query = array(
			_Q_VAR_ORDER => http_get_var(_Q_VAR_ORDER),
			_Q_VAR_SEARCHBOX => urlencode( http_get_var(_Q_VAR_SEARCHBOX) ),
			#Filters
			'filter' => http_get_var('filter'),
			'filter-group' => http_get_var('filter-status'),
			'filter-booked_by' => http_get_var('filter-booked_by'),
			'filter-date_range' => http_get_var('filter-date_range'),
			'filter-date_range-start' => http_get_var('filter-date_range-start'),
			'filter-date_range-end' => http_get_var('filter-date_range-end')
		);
		$pagination = html_pagination( 
			(int)$_sql_offset,
			(int)$_sql_limit,
			(int)$_total_bookings,
			(string)http_get_link('system',array_merge(array( 'do'=>'bookings'), $_http_query)) 
		);		
		
		# Set message
		$message = $Session->GetMessage();
		# Title
		$Session->title = html_set_title();
		# Extra tasks.. we save all user preferences based on filters, etc.
		
		if( $_filter_control )
		{
			$_pref = array(
				'status' => http_get_var('filter-status'),
				'booked_by' => http_get_var('filter-booked_by'),
				'date_range' => http_get_var('filter-date_range'),
				'date_range-start' => http_get_var('filter-date_range-start'),
				'date_range-end' => http_get_var('filter-date_range-end')
				
			);
			app_save_user_preferences('system_bookings_filters', $_pref);
		}
		
		# Load module template
		template_load( 'system.bookings',false,$this );
		system_garbage_collection();
		return true;		
	}
	/**
	 * Show the booking form
	 * @return bool
	 */
	private function Booking_Form(){
		
		#global variables declared for form template
		global $message,$Session;
		global $data_booking,$data_hours,$data_booking_full_comment;
		global $dropdown;

		# For users form template
		$dropdown['yes_no'] = app_yes_no_option();

		$_where['query'] = "b.booking_id = ?";
		$_where['queryParams'] = sanitize_input([http_get_var('id')]);
		$_where['queryParamsType'] = 's';
		$data_booking = app_get_chamber_bookings(null, $_where, '');
		
		
		#get hours range and string
		$_start_hour = config_load('schedule_start_time');
		$_end_hour = config_load('schedule_end_time');
		$data_hours = app_get_schedule_hours_range($_start_hour,$_end_hour);
		
		#did we find a booking?  if yes, we strip the first layer of array
		if ($data_booking != null) {
			$data_booking = $data_booking[0];
			
			#convert booking_date from Y-m-d to m/d/Y
			$_booking_date_obj = DateTime::createFromFormat('Y-m-d',$data_booking['booking_date']);			
			$_booking_date_str = $_booking_date_obj->format("m/d/Y");
			$data_booking['booking_date_str'] = $_booking_date_str;
			
			#get all booking comments
			$data_booking_full_comment = app_get_full_booking_comment($data_booking);
			
			#generate new CSRF token
			create_csrf_token();
			
			# Set message
			$message = $Session->GetMessage();
			
			# Title
			$Session->title = html_set_title();
			
			# Load module template
			template_load( 'system.booking_form' );
			system_garbage_collection();
			return true;	
		}
		else {
			#return back to system.bookings page with system message
			$_message = "Booking #".http_get_var('id') ."not found.";
			
			#Return info
			$Session->AssignMessage( $_message );
			html_send_header( http_get_link('system',array( 'do'=>'bookings' )));
			return true;
		}	
	}
	/*
	* Function Booking_Form_Save()
	* Saving the booking details.
	* @param none
	* @Return none
	*/	
	private function Booking_Form_Save(){
		global $DB,$DB_old,$DB_SECURE,$Session,$preferences;	
		$message = false;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('system',array( 'do'=>'bookings' )));
			return true;
		}
		
		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages

		// Fetch field values
		$valueBookingDate = $_POST['booking_date'] ?? '';
		$valueChamber = $_POST['chamber'] ?? '';
		$valueStatus = $_POST['status'] ?? '';
		$valueStartTime = $_POST['start_time'] ?? '';
		$valueTesterName = trim($_POST['tester_name']) ?? '';
		$valueEndTime = $_POST['end_time'] ?? '';
		$valuePhone = trim($_POST['phone_number']) ?? '';
		$valueComment = trim($_POST['admin_comment']) ?? '';
		
		// Booking Date - Date format mm/dd/yyyy
		if (!$valueBookingDate) {
			$validationError = true;
			$validationErrorMessage[] = "Please provide a booking date.";
		}
		elseif (!preg_match('/^(0[1-9]|1[0-2])\/(0[1-9]|[12][0-9]|3[01])\/\d{4}$/', $valueBookingDate)) {
			$validationError = true;
			$validationErrorMessage[] = "Booking Date must be in the format mm/dd/yyyy.";
		}
		
		// Chamber - 1-5
		if(!in_array($valueChamber, ["1", "2", "3", "4", "5","6"])) {
			$validationErrorMessage[] = 'Invalid Chamber selection.  Please select a chamber from drop down list.';
			$validationError = true;
		}
		
		// Status - ('tentative','confirmed','cancelled','cancel_pending','reject')
		if(!in_array($valueStatus, ["tentative", "confirmed", "cancelled", "cancel_pending", "reject"])) {
			$validationErrorMessage[] = 'Invalid Status selection.  Please select a status from drop down list.';
			$validationError = true;
		}
		
		// start-time
		$startTime = (int)$valueStartTime;
		if(!($startTime >= 8 && $startTime <= 20)) {
			$validationErrorMessage[] = 'Invalid start time format. The hour must be a number between 8 and 20 for start time and 9 and 20 for end time.';
			$validationError = true;
		}
		
		// Checking tester name
		if($valueTesterName && !preg_match("/^[a-zA-Z]+([ '-][a-zA-Z]+)*$/", $valueTesterName)) {
			$validationErrorMessage[] = "Invalid tester name. Only alphabets, spaces, hyphens, and apostrophes are allowed.";
			$validationError = true;
		}
		
		// end-time
		$endTime = (int)$valueEndTime;
		if(!($endTime >= 8 && $endTime <= 20)) {
			$validationErrorMessage[] = 'Invalid end time format. The hour must be a number between 8 and 20 for start time and 9 and 20 for end time.';
			$validationError = true;
		}
		
		//check phone number
		if($valuePhone && !(ctype_digit($valuePhone) && strlen($valuePhone) === 10)) {
			$validationErrorMessage[] = 'Invalid phone number. Please enter exactly 10 digits without any spaces, dashes, or special characters.';
			$validationError = true;
		}
		
		//check comment
		if($valueComment && preg_match('/[<>\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $valueComment)) {
			$validationErrorMessage[] = 'Invalid comment. Please use only letters, numbers, spaces, and common punctuation.';
			$validationError = true;
		}
		
		if($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			$Session->AssignMessage("<p>Invalid Parameters</p> <ul>" . implode("", $errorListHtml) ."</ul>");
			if ($_POST['id'] != 0) {
				html_send_header( http_get_link('system',array( 'do'=>'booking_form' , 'id' => $_POST['id'])));
			} else {
				html_send_header( http_get_link('system',array( 'do'=>'booking_form' )));
			}
			return true;
		}

		$_booking_id = $_POST['id'];
		#pull original booking
		$_orig_booking = app_get_chamber_bookings_by_id($_booking_id);
		
		#convert booking_date from m/d/Y to Y-m-d 
		$_booking_date_obj = DateTime::createFromFormat('m/d/Y',$_POST['booking_date']);			
		$_booking_date_str = $_booking_date_obj->format("Y-m-d");
		
		#build new booking array
		$_new_booking = array (
			'chamber' 				=> $_POST['chamber'],
			'booking_date'		=> $_booking_date_str,
			'start_time'			=> $_POST['start_time'],
			'end_time'				=> $_POST['end_time'],
			'duration'				=> ((int)$_POST['end_time']-(int)$_POST['start_time']),
			'tester_name'			=> $_POST['tester_name'],
			'phone_number'		=> $_POST['phone_number'],
			'status'					=> $_POST['status'],
			'booking_comment'	=> $_POST['admin_comment'],
			'modified_by'			=> (int)$Session->user['U_USER_ID'],
			'date_modified'		=> date('Y-m-d H:i:s')
		);
		
		#any conflict with new booking?
		$_conflict_bookings = app_get_conflict_bookings($_new_booking['booking_date'],$_new_booking['chamber'],$_new_booking['start_time'],$_new_booking['end_time'],$_booking_id);
	
		if ($_conflict_bookings===false) {			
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
			
			#we sanitize values in old_value and new_value array before enconding it to json format, so sanitize_input will not break json object string
			$build_result['queryParams'][1] = json_encode(sanitize_input($_orig_booking));
			$build_result['queryParams'][2] = json_encode(sanitize_input($_new_booking));
			
			#Run SQL query
			$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);

			$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "booking", $_new_booking);
				
			// Adding the WHERE clause
			$build_update_result['query'] .=  " WHERE booking_id = ?";
			$build_update_result['queryParams'][] = (int)$_booking_id;
			$build_update_result['queryParamsType'] .= "i";

			#update booking on booking table	
			// $DB->query("
			// 	UPDATE booking
			// 	SET ". $DB_old->sql_build_array('UPDATE', $_new_booking) ."
			// 	WHERE booking_id=" . (int)$_booking_id
			// );
			$DB_SECURE->query($build_update_result['query'], sanitize_input($build_update_result['queryParams']), $build_update_result['queryParamsType']);

			#system message
			$_message = '<b class="text-success">Booking updated successfully.</b>';

			###############EMAIL NOTIFICATIONS##############
			if (config_load('mail_enabled') AND $_POST['do']=='booking_form_save_and_email') {

				#build bookings update table
				$_email_html = '
				<table border="1" style="border: 1px solid black;border-collapse: collapse;padding: 5px;">
					<tr>
						<th>Booking Date</th>
						<th>Time</th>
						<th>Duration</th>
						<th>Chamber</th>
						<th>Status</th>
						<th>Booking Comment</th>
					</tr>';
				
				$_email_html .= '<tr>
									<td>'.$_new_booking['booking_date'].'</td>
									<td>'.app_get_hour_str($_new_booking['start_time']).' - '.app_get_hour_str($_new_booking['end_time']).'</td>
									<td>'.($_new_booking['end_time']-$_new_booking['start_time']).' hr</td>
									<td>'.( (int)$_new_booking['chamber']==6?'6 - Bloor East RAN':$_new_booking['chamber'] ).'</td>
									<td>'.ucfirst($_new_booking['status']).'</td>
									<td>'.nl2br($_new_booking['booking_comment']).'</td>
								</tr>';
				
				$_email_html .='</table>';
				
				#get booked_by user info
				$_booked_by_user_data = app_users_data($_orig_booking['booked_by']);
				#add into "to" list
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
				$body = str_replace( $_keys,$_values,file_load_email_template( 'admin_update_booking','en' ) );
				$subject = string_get_word( 'Chamber Booking Updated' );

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
		html_send_header( http_get_link('system',array( 'do'=>'bookings' )));

		return true;	
	}
	/**
	 * Delete User Group
	 * @return bool
	 */
	private function User_Group_Delete(){
		global $DB,$DB_SECURE,$Session,$preferences;
		#		
		$_success = false;
		$_message = string_get_word( 'No action has been set' );

		$DB->sql_transaction('begin');
		//get po status name
		$_user_group_data = app_groups_data(http_get_var('id'));
		
		//Delete po status
		// $DB->sql_query('DELETE FROM groups WHERE group_id='. http_get_var('id'));
		$query = "DELETE FROM group WHERE group_id = ?";
		$queryParams = [sanitize_input(http_get_var('id'))];
		$queryParamsType = "i";
		$DB_SECURE->query($query, $queryParams, $queryParamsType);

		$DB->sql_transaction('commit');
		
		$_message = sprintf( string_get_word( 'User Group <b>%s</b> has been deleted.' ), htmlspecialchars((string)$_user_group_data['group_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
		$_audit_message = string_get_word( 'Deleted User Group' );
		
		#Audit
		system_set_audit( $_audit_message, $_audit );
		#Return info
		if( (bool)http_get_var( _Q_VAR_AJAX ) ){
			http_json_return( $_success, $_message );
		}else{
			$Session->AssignMessage( $_message );
			html_send_header( http_site_url( false,true ) . http_site_url_module( 'system','user_group' ) . http_set_query_string( $_http_qry_str ) );			
		}
		return true;		
	}
}
?>