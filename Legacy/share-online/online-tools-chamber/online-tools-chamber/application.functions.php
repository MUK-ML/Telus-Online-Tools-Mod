<?
/**
* @version $Id: application.functions.php 102 2014-03-11 22:15:50Z$
* @package Chamber Booking Tool
* @subpackage Local functions
* @author	Iris Wu
* Application specific functions
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* HTML functions
*/
/**
* Sanitize users inputs to prevent storing special characters or unwanted HTML markups and SQL Injection
**/
function sanitize($input,$db_clean=true) {
	
	$cleaned_input = htmlspecialchars(strip_tags(trim($input)));
	
	if ($db_clean) {
		if (get_magic_quotes_gpc()) {
			$cleaned_input = stripslashes($cleaned_input);
		}
		
		$cleaned_input = mysql_real_escape_string($cleaned_input);
	}
	return $cleaned_input;
}
/**
* restore text to html format
**/
function text_to_html($text,$db_clean=true) {
	#restore \r\n to actual characters
	$text = str_replace('\r\n',"\r\n",$text);
	#remove backslash in front of single quote
	$text = remove_backslash_before_quote($text);
	
	return $text;
}
/**
* remove backslashes before single quote
**/
function remove_backslash_before_quote($text) {
	#remove backslash before single quote
	if (strpos($text,"\\'") !== false) {
		$text = remove_backslash_before_quote(str_replace("\\'","'",$text));
	}

	return $text;
}

/**
 * Gets user information
 *
 * If no user id is passed, it will attempt to get the ID from the session
 * 
 * @param int User ID
 * @return mixed User info | false
 */
function app_users_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='fullname',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='',$_field_id='user_id' ){
	global $DB,$DB_old,$DB_SECURE;
	#
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = "u.user_id, u.group_id, u.firstname, u.lastname, u.enabled, u.email,u.admin_access, u.last_activity,u.last_real_activity, u.preferences, u.admin_access, u.admin_email, CONCAT(firstname,' ',lastname) as fullname,g.name as group_name, g.admin_access AS group_admin_access, g.preferences AS group_preferences, JSON_FAST(g.preferences,'view_all_bookings') AS view_all_bookings, JSON_FAST(g.preferences,'booking_restriction_1w') AS booking_restriction_1w";
	}
	$_table = array(DB_TBL_USERS => 'u');
	$_join = array(
		array(
			'FROM'=> array( 'groups' => 'g' ),
			'ON'	=> 'u.group_id=g.group_id'
		)
	);		
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "u.user_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';

		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	} elseif( (int)$_id < 0 ){ //assume we want the total number of rows
		$_fields = 'COUNT(u.user_id) AS total';

		if(is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];

		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $query,
			'GROUP_BY'	=> $_sql_group
		);

		$query = $DB_old->sql_build_query('SELECT', $_sql_array);	
		
		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		
		if( !empty( $_sql_group ) ){
			$_total = (int) $_result->num_rows;	
		}else{
			$_data = $_result->findOne();
			$_total = (int) $_data['total'];
		}

		return $_total;	
	}else{
		if(is_array($_sql_where)) {
			$query = $_sql_where['query'];
			$queryParams = $_sql_where['queryParams'];
			$queryParamsType = $_sql_where['queryParamsType'];

		} else {
			$query = $_sql_where;
		}

		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $query,
			'GROUP_BY'	=> $_sql_group,
			'ORDER_BY'	=> $_sql_sort
		);

		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);			
		$query = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );

		$_result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		
		while ( $_row = $_result->findOne() ):
			$_data[ (int)$_row[(string)$_field_id] ] = $_row;
		endwhile;
	}

	return $_data;
}
/**
 * 
 * @param int User ID
 * @param string JSON preferenecs
 * @return array user preferences
 */
function app_users_preferences( $_user_id, $_decode=false, $_get_group = true ){
	global $DB,$DB_SECURE;
	if( $_user_id>0 && $_decode==false ){
		$query = "SELECT group_id, preferences, admin_access FROM ".DB_TBL_USERS." WHERE user_id=?";
		$queryParams = [(int)$_user_id];
		$queryParamsType = 'i';

		$result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_row = $result->findOne();

		$_preferences = json_decode($_row['preferences'],true);
	}else{
		$_preferences = json_decode($_decode,true);
	}
	$_preferences['language'] = empty($_preferences['language'])?'en':$_preferences['language'];
	$_preferences['results_per_page'] = empty($_preferences['results_per_page'])?config_load('default_record_limit'):(int)$_preferences['results_per_page'];	
	$_preferences['admin_access'] = $_row['admin_access'];
	if( $_user_id>0 && $_decode==false ){	
		/**
		* Get groups preferences for the user
		*/
		#Get users references
		if( $_get_group )
		{
			$query = "SELECT preferences, admin_access FROM groups WHERE group_id=? LIMIT 1";
			$queryParams = [(int)$_row['group_id']];
			$queryParamsType = 'i';

			$result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
			$_user_references = $result->findOne();
			
			$_preferences['group_preferences'] = json_decode( $_user_references['preferences'],true );
			$_preferences['group_preferences']['admin_access'] = $_user_references['admin_access'];
		 
			unset($_user_references);
		}
	}
	return $_preferences;
}

/**
 * Update list of users that will receive admin email notifications
 * @param none
 * @param none
 * @return none
 */
function app_update_admin_email_user_ids(){
	global $DB, $DB_SECURE;
	
	//get all user_id with admin_email=1
	$query = "SELECT user_id FROM ".DB_TBL_USERS." WHERE admin_email=?";
	$queryParams = [1];
	$queryParamsType = 'i';
	$result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
	
	$_user_ids = array();
	while ($_row = $result->findOne()):
		$_user_ids[] = $_row['user_id'];
	endwhile;

	$userIdsString = implode(",", $_user_ids);
	
	$query = "UPDATE configuration SET configvalue = ? WHERE configname = ?";
	$queryParams = [$userIdsString, 'booking_admin'];
	$queryParamsType = 'ss';
	$DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);

	return true;
}
/**
 * return list of users that will receive admin email notifications
 * @param none
 * @param none
 * @return array
 */
function app_get_admin_email_users(){
	global $DB,$DB_SECURE;
	
	//get all user_id with admin_email=1
	$query = "SELECT user_id, firstname, lastname FROM " . DB_TBL_USERS . " WHERE admin_email = ?";
	$queryParams = [1];
	$queryParamsType = 'i';
	$result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);

	$_users = array();
	while ( $_row = $result->findOne() ):
		$_users[] = $_row;
	endwhile;

	return $_users;
}
/**
 * Gets groups information
 * 
 * @param int Group ID
 * @return mixed Group info | false
 */
function app_groups_data( $_id=null,$all=false,$sql_where='',$sql_group='',$sql_sort='',$sql_limit=0,$sql_offset=0,$cache_ttl=0 ){
	global $DB,$DB_old,$DB_SECURE;
	#	
	$data = false;
	$fields = 'g.group_id,g.name as group_name,g.admin_access,g.preferences,g.description';
	$table = array(DB_TBL_GROUPS => 'g');
	$cache_ttl = !empty( $sql_where )?0:$cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'WHERE'			=> "group_id=?"
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);
		$query = $DB_old->sql_query_limit($sql, $sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';
		
		$result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$data = $result->findOne();

		$data['preferences'] = json_decode(string_unclean_value($data['preferences']),true);
	}else{
		$sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'WHERE'			=> $sql_where,
			'GROUP_BY'	=> $sql_group,
			'ORDER_BY'	=> $sql_sort
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);			
		$query = $DB_old->sql_query_limit($sql, $sql_limit,$sql_offset,$cache_ttl);
		$result = $DB_SECURE->query($query);
		while ( $row = $result->findOne() ):
			$data[ (int)$row['group_id'] ] = string_unclean_value($row);
			$data[ (int)$row['group_id'] ]['preferences'] = json_decode(string_unclean_value($row['preferences']),true);
		endwhile;		
	}

	return $data;
}
/**
*
*/
function app_html_extra_message( $data=array(),$prefix=null,$title='Details',$title_tag='h3',$spacer='<br />' ){
	$message = '';
	if( $title )
		$message = '<'.$title_tag.'>'.$title.'</'.$title_tag.'>';
		
	foreach( $data as $text ){
		$message .= $prefix.' '.$text;
	}	
	return $message;
}
/**
* Set CSS class for order link
*/
function app_order_icon( $_index,$_fields,$_default=false,$_order=false ){
	#
	if ( preg_match( '/[0-9]+/', http_get_var(_Q_VAR_ORDER ),$regs ) ) {
		$lc_field = $regs[0];
	}	
	if ( preg_match( '/[a-zA-Z]+/', http_get_var(_Q_VAR_ORDER ),$regs ) ) {
		$lc_order = $regs[0];
	}
	#
	$ret_class = '';
	if( (int)$lc_field===(int)$_index ){
		if ( strtolower( trim( $lc_order ) ) === 'asc' ){
			$ret_class = 'sort-alpha-down';
		}else{
			$ret_class = 'sort-alpha-down-alt';
		}
	}else{
		$ret_class = 'sorting';
	}
	#no class, make the default
	if( $_default && !$lc_field ){
		if ( $_default==$_index ){
			$ret_class = ( strtolower($_order)==SQL_DESC )?'sort-alpha-down-alt':'sort-alpha-down';
		}
	}
	return $ret_class;
}
/**
*
*/
function app_get_field_type( $_type,$_default, $_format='html' ){
	$blank = '------------------';
	switch( $_type ){
		case('yes_no_applicable'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Yes" '.( $_default=='Yes'?'selected':'' ).'>Yes</option>
			<option value="No" '.( $_default=='No'?'selected':'' ).'>No</option>
			<option value="Not Applicable" '.( $_default=='Not Applicable'?'selected':'' ).'>Not Applicable</option>
			';
			$_ary_options = array(
				'Yes' => 'Yes',
				'No' => 'No',
				'Not Applicable' => 'Not Applicable',
			);
		break;
		case('yes_no_not_applicable'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Yes" '.( $_default=='Yes'?'selected':'' ).'>Yes</option>
			<option value="No" '.( $_default=='No'?'selected':'' ).'>No</option>
			<option value="Not Applicable" '.( $_default=='Not Applicable'?'selected':'' ).'>Not Applicable</option>
			';
			$_ary_options = array(
				'Yes' => 'Yes',
				'No' => 'No',
				'Not Applicable' => 'Not Applicable',
			);
		break;
		case('applicable_all'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Supported" '.( $_default=='Supported'?'selected':'' ).'>Supported</option>
			<option value="Not Supported" '.( $_default=='Not Supported'?'selected':'' ).'>Not Supported</option>
			<option value="Not Applicable" '.( $_default=='Not Applicable'?'selected':'' ).'>Not Applicable</option>
			';
			$_ary_options = array(
				'Supported' => 'Supported',
				'Not Supported' => 'Not Supported',
				'Not Applicable' => 'Not Applicable',
			);
		break;
		case('yes_no_na_option'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Supported - IN Scope" '.( $_default=='Supported - IN Scope'?'selected':'' ).'>Supported - IN Scope</option>
			<option value="Supported - NOT IN Scope" '.( $_default=='Supported - NOT IN Scope'?'selected':'' ).'>Supported - NOT IN Scope</option>
			<option value="NOT Supported" '.( $_default=='NOT Supported'?'selected':'' ).'>NOT Supported</option>
			';
			$_ary_options = array(
				'Supported - IN Scope' => 'Supported - IN Scope',
				'Supported - NOT IN Scope' => 'Supported - NOT IN Scope',
				'NOT Supported' => 'NOT Supported',
			);
		break;
		case('accepted_rejected_option'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Accepted" '.( $_default=='Accepted'?'selected':'' ).'>Accepted</option>
			<option value="Rejected" '.( $_default=='Rejected'?'selected':'' ).'>Rejected</option>
			<option value="Partially Accepted" '.( $_default=='Partially Accepted'?'selected':'' ).'>Partially Accepted</option>
			<option value="Not Applicable" '.( $_default=='Not Applicable'?'selected':'' ).'>Not Applicable</option>
			';
			$_ary_options = array(
				'Accepted' => 'Accepted',
				'Rejected' => 'Rejected',
				'Partially Accepted' => 'Partially Accepted',
				'Not Applicable' => 'Not Applicable',
			);
		break;
		case('yes_no_option'):
			$options = '
			<option value="">'.$blank.'</option>
			<option value="Yes" '.( $_default=='Yes'?'selected':'' ).'>Yes</option>
			<option value="No" '.( $_default=='No'?'selected':'' ).'>No</option>
			';
			$_ary_options = array(
				'Yes' => 'Yes',
				'No' => 'No',
			);
		break;
	}
	/**
	*
	*/
	if( $_format == 'array' )
		return $_ary_options;
	else
		return $options;
}
/**
*
*/
function app_save_user_preferences( $_section, $_args )
{
	global $DB,$DB_old, $Session,$DB_SECURE;
	$_user_preferences = app_users_preferences( (int)$Session->user['U_USER_ID'], false, false );
	$_new_preferences = array( $_section => $_args );		
	$_final_preferences = array_merge( $_user_preferences, $_new_preferences );
	
	// Update user preferences...
	$userId = (int)$Session->user['U_USER_ID'];

	// Add the WHERE condition
	$query = "UPDATE users SET preferences = ? WHERE user_id = ?";
	$queryParams = [json_encode($_final_preferences), $userId];
	$queryParamsType .= "si";

	// Execute the query
	$DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
	
	return true;
}
/*
* Function app_modules_data()
* Getting database values from the modules table
* @param int modules_id
* @Return modules database info will be returned
* Written by Kenny Wong
*/
function app_modules_data($_id=null,$_sql_where='',$_sql_group='',$_sql_sort='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB,$DB_old,$DB_SECURE;
	#
	$_data = false;
	$_fields = 'm.*';
	$_table = array('info_modules' => 'm');
	$_join = array(
		/*array(
			'FROM'=> array( '' => '' ),
			'ON'	=> '='
		)*/
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "module_id=?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$query = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$queryParams = [(int)$_id];
		$queryParamsType = 'i';
		
		$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
		$_data = $_result->findOne();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(module_id) AS total';
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $_sql_where,
			'GROUP_BY'	=> $_sql_group
		);
		$query = $DB_old->sql_build_query('SELECT', $_sql_array);	
		$_result = $DB_SECURE->query($query);
		if( !empty( $_sql_group ) ){
			$_total = (int) $_result->num_rows;	
		}else{
			$_data = $_result->findOne();
			$_total = (int) $_data['total'];
		}	

		return $_total;	
	}else{
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $_sql_where,
			'GROUP_BY'	=> $_sql_group,
			'ORDER_BY'	=> $_sql_sort
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);			
		$query = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
		$_result = $DB_SECURE->query($query);
		while ( $_row = $_result->findOne() ):
			$_data[ (int)$_row['module_id'] ] = $_row;
		endwhile;
	}
	
	return $_data;
}
/**
* Creates the link for ordering columns with action != main
*/
function http_order_link_with_action( $action, $index,$fields,$default=false,$order=false,$extra_array=array() ){
	return str_replace('=main','='.$action,http_order_link( $index,$fields,$default,$order,$extra_array));
}
/*
* Function pc_mail_insert_db()
* insert mail into mail table in db
* @param 
* @Return
* Written by Iris Wu
*/
function pc_mail_insert_db( $from,$to,$cc,$bcc,$subject,$body ){
	global $DB,$DB_old,$DB_SECURE;
	
	$sql_ary = array(
		'mail_from'		=> implode(';',$from),
		'mail_to'			=> $to,
		'mail_cc'			=> $cc,
		'mail_bcc'		=> $bcc,
		'mail_subject'=> utf8_decode( $subject ),
		'mail_body'		=> $body,
		'mail_date'		=> time(),
		'mail_sent'		=> 0
	);

	$build_result = $DB_old->sql_build_array_secure("INSERT", DB_TBL_MAILS, $sql_ary);
	
	#do not sanitize body as it contains html tags
	$build_result['queryParams'][5] = $sql_ary['mail_body'];
	
	

	//Run SQL query
	$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);
	
	#run chamber_mailer.php script to push out emails
	//Call it over loopback (not the public hostname) so the local-only access restriction on chamber_mailer.php applies.
	$url = 'http://127.0.0.1:8080/chamber/mailer/chamber_mailer.php';
	 
	// Initialize a CURL session.
	$newCurl = curl_init();
	 
	//grab URL and pass it to the variable.
	curl_setopt($newCurl, CURLOPT_URL, $url);

	// Return Page contents.
	curl_setopt($newCurl, CURLOPT_RETURNTRANSFER, true);
	 
	$output = curl_exec($newCurl);
	
	return;
}
/**
* Sends an email
* @return bool returns true if email was sent
* @param array Contains emails recipients
* @param array Contains email with sender information
* @param string Email subject
* @param string Message or email content
* @param bool Flag for enabling use of a template
* @param array attachments list of attachments to add to the email
*/
function pc_mail_send( $to=array(),$cc=array(),$bcc=array(),$from=array(),$subject='',$body='',$template=false,$attachments=array() ){

	if( !config_load('mail_enabled') ) return false;
	
	$return = true;

	// Convert recipient to array
	if( !is_array($to) ) $to = array($to);
	if( !is_array($cc) ) $cc = array($cc);
	if( !is_array($bcc) ) $bcc = array($bcc);
	$priority = config_load('mail_priority');	
	
	#Some validation for the "FROM" recipient
	if( !$from ){
		$from = array(
			'mail' => config_load('mail_from'),
			'name' => config_load('admin_name'),
		);		
	}
	// Init Mail Class
	$mail = new PHPMailer();
	$mail->Priority 	= (empty($priority))?3:$priority;
	$mail->From     	= $from['mail'];
	$mail->FromName 	= $from['name'];
	$mail->Subject		= $subject;
	$mail->Mailer   	= config_load('mail_method');
	$mail->Host     	= config_load('mail_smtp_host');
	$mail->Sender 		= config_load('mail_from');
	$mail->Port				= config_load('mail_port');
	$mail->SMTPSecure	= config_load('mail_smtp_secure');
	$mail->SMTPAuth	= config_load('mail_smtp_auth');
	$mail->Username	= config_load('mail_smtp_username');
	$mail->Password	= config_load('mail_smtp_pass');
	$mail->Sendmail	= config_load('mail_sendmail_path');
	$mail->SMTPKeepAlive = true; 
	$mail->CharSet = 'UTF-8';
	//$mail->SMTPDebug = 2;
	$mail->IsHTML(true);
	if( !$template ){
		$mail->Body    = $body;
		$mail->AltBody = $textBody;
	}else{
		$mail->MsgHTML($body);
	}	
	//Do we have attachments?
	if( sizeof($attachments)>0 ){
		foreach( $attachments as $attach ){
			$mail->AddAttachment($attach);
		}
	}	
	#Some email clean up
	$to = array_filter( array_unique($to) );	
	$use_alternate_host = false;
	$addRecipient = function ($mailAddress, $method) use ($mail, &$use_alternate_host) {
		$mailAddress = trim((string)$mailAddress);
		if ($mailAddress === '' || preg_match('/[\x00-\x1F\x7F]/', $mailAddress) || !filter_var($mailAddress, FILTER_VALIDATE_EMAIL)) {
			return;
		}

		$domain = strtolower((string)substr(strrchr($mailAddress, '@'), 1));
		if (!$use_alternate_host && !in_array($domain, ['telus.com', 'telusmobility.com'], true)) {
			$use_alternate_host = true;
			$mail->Host = config_load('mail_smtp_host_alternate');
		}
		$mail->{$method}($mailAddress);
	};

	foreach ($to as $mailAddress) {
		$addRecipient($mailAddress, 'addAddress');
	}
	foreach ($cc as $mailAddress) {
		$addRecipient($mailAddress, 'addCC');
	}
	foreach ($bcc as $mailAddress) {
		$addRecipient($mailAddress, 'addBCC');
	}
	
	// Send the email
	if( !$mail->Send() ){
		log_save( 'error','Could not send email',array($mail->ErrorInfo) );
		$return = false;
	}
	$mail->ClearCCs();
	$mail->ClearBCCs();	
	$mail->ClearAddresses();	
	// Log
	log_save( 'debug','Email ' .( ($return)?'Sent':'Not Sent' ) ,array($mail->AddAddress,$subject) );
	unset($mail);	
	return $return;
}
/**
 * Gets chamber booking history
 * 
 * @param int booking_id
 * @return mixed info | false
 */
function app_get_chamber_bookings_history($_booking_id,$_sql_where='',$_chamber_sort_type='chamber',$_sql_sort='',$_sql_group='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB,$DB_old,$DB_SECURE;
	
	$queryParams = [];
	$queryParamsType = '';
	$_data = false;

	if(!empty($_fields)){
		$_fields = $_fields;
	} else{
		$_fields = 'bh.*, CONCAT(u.firstname," ",u.lastname) AS "modified_by_fullname"';
	}

	$_table = array('booking_history' => 'bh');
	
	$_join = $_join = array(
		array(
			'FROM'=> array( 'users' => 'u' ),
			'ON'	=> 'u.user_id=bh.added_by'
		)
	);
	
	$_cache_ttl = !empty( $_sql_where )? 0: $_cache_ttl;
	
	$_where = 'booking_id=?';
	$queryParams[] = $_booking_id;
	$queryParamsType .= 'i';
	//do we have custom WHERE clause?
	if ($_sql_where != '') {
		$_where .= ($_where==''?'':' AND ').$_sql_where;
	}

	//default sort
	if ($_sql_sort=='') {
		$_sql_sort = 'bh.date_added DESC';
	}

	#
	$_sql_array = array(
		'SELECT'		=> $_fields,
		'FROM'			=> $_table,
		'LEFT_JOIN'	=> $_join,
		'WHERE'			=> $_where,
		'GROUP_BY'	=> $_sql_group,
		'ORDER_BY'	=> $_sql_sort
	);
	$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);		
	$query = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
	$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);
	
	while ($_row = $_result->findOne()):
		$_data[] = $_row;
	endwhile;
	
	return $_data;
}
/**
 * Gets chamber booking data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_get_chamber_bookings($_date=null,$_sql_where=[],$_chamber_sort_type='chamber',$_sql_sort='',$_sql_group='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB,$DB_old, $DB_SECURE;
	
	$queryParams = [];
	$queryParamsType = '';
	$_data = false;

	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = 'b.*, CONCAT(bb.firstname," ",bb.lastname) AS "booked_by_fullname",CONCAT(mb.firstname," ",mb.lastname) AS "modified_by_fullname"';
	}
	$_table = array('booking' => 'b');
	$_join = $_join = array(
		array(
			'FROM'=> array( 'users' => 'bb' ),
			'ON'	=> 'b.booked_by=bb.user_id'
		),
		array(
			'FROM'=> array( 'users' => 'mb' ),
			'ON'	=> 'b.modified_by=mb.user_id'
		)
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	
	//do we have a date?
	if (!is_null($_date)) {
		// change date into mysql format Y-m-d
		$_date_string = $_date->format("Y-m-d");
		$_where = "booking_date=?";
		$queryParams[] = $_date_string;
		$queryParamsType .= "s";
	}
	else {
		$_where = '';
	}

	// do we have custom WHERE clause?
	if (is_array($_sql_where) && !empty($_sql_where)) {
		if(array_key_exists('query', $_sql_where)) {
			$_where .= ($_where !== '')? " AND " . $_sql_where['query'] : $_sql_where['query'];
		}
		if(array_key_exists('queryParams', $_sql_where)) {
			$queryParams = array_merge($queryParams, $_sql_where['queryParams']);
		}
		if(array_key_exists('queryParamsType', $_sql_where)) {
			$queryParamsType .= $_sql_where['queryParamsType'];
		}
	}

	//default sort
	if ($_sql_sort=='') {
		$_sql_sort = 'b.booking_date,b.start_time,b.end_time,chamber';
	}

	#
	$_sql_array = array(
		'SELECT'		=> $_fields,
		'FROM'			=> $_table,
		'LEFT_JOIN'	=> $_join,
		'WHERE'			=> $_where,
		'GROUP_BY'	=> $_sql_group,
		'ORDER_BY'	=> $_sql_sort
	);
	$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);		
	$query = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );

	$_result = $DB_SECURE->query($query, sanitize_input($queryParams), $queryParamsType);

	// use chamber # as key to group booking array
	if ($_chamber_sort_type=='chamber') {
		while ( $_row = $_result->findOne() ):
			$_data[ (int)$_row['chamber'] ][] = $_row;
		endwhile;
	}
	elseif ($_chamber_sort_type=='booked_by') {
		while ( $_row = $_result->findOne() ):
			$_data[ (int)$_row['booked_by'] ]['fullname'] = $_row['booked_by_fullname'];
			
			#get earliest day of booking
			if ($_data[$_row['booked_by']]['earliest_booking_date'] ==null) {
				$_data[$_row['booked_by']]['earliest_booking_date'] = $_row['booking_date'];
			}else {
				#if we found an earlier date, replace it
				$_existing_date = strtotime($_data[$_row['booked_by']]['earliest_booking_date']);
				$_new_date = strtotime($_row['booking_date']);
				if ($_new_date<$_existing_date) {
					$_data[$_row['booked_by']]['earliest_booking_date'] = $_row['booking_date'];
				}
			}
			
			$_data[ (int)$_row['booked_by'] ]['bookings'][] = $_row;
		endwhile;
	}
	else {	#use date sorting
		while ( $_row = $_result->findOne() ):
			$_data[] = $_row;
		endwhile;
	}

	return $_data;
}
/**
 * Gets chamber booking data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_get_chamber_bookings_by_id($_id,$_sql_where='',$_chamber_sort_type='chamber',$_sql_sort='',$_sql_group='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB,$DB_old;
	
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = 'b.*, CONCAT(bb.firstname," ",bb.lastname) AS "booked_by_fullname",CONCAT(mb.firstname," ",mb.lastname) AS "modified_by_fullname"';
	}
	$_table = array('booking' => 'b');
	$_join = $_join = array(
		array(
			'FROM'=> array( 'users' => 'bb' ),
			'ON'	=> 'b.booked_by=bb.user_id'
		),
		array(
			'FROM'=> array( 'users' => 'mb' ),
			'ON'	=> 'b.modified_by=mb.user_id'
		)
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;

	#default where clause
	$_where = 'booking_id='.$_id;
	
	#do we have custom WHERE clause?
	if ($_sql_where != '') {
		$_where .= ($_where==''?'':' AND ').$_sql_where;
	}
	#default sort
	if ($_sql_sort=='') {
		$_sql_sort = 'b.booking_date,b.start_time,b.end_time,chamber';
	}

	#
	$_sql_array = array(
		'SELECT'		=> $_fields,
		'FROM'			=> $_table,
		'LEFT_JOIN'	=> $_join,
		'WHERE'			=> $_where,
		'GROUP_BY'	=> $_sql_group,
		'ORDER_BY'	=> $_sql_sort
	);
	$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);		
	$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
	$_result = $DB->query($q);
	
	$_data = $_result->fetch_assoc();
	
	return $_data;
}
/**
 * Gets conflict bookings
 * return array or boolean false
 * @param start/end hours integer, chamber int, date string Y-m-d format
 * @return array or boolean false
 */
 function app_get_conflict_bookings($_date_str,$_chamber,$_start_time,$_end_time,$_exclude_booking_id=null){
	global $DB;

	// check if there are any existing bookings that conflicts with the current booking
	// $_sql_where = 'chamber='.$_chamber.' AND ((start_time <= '.$_start_time.' AND end_time > '.$_start_time.') OR (start_time < '.$_end_time.' AND end_time >= '.$_end_time.')) AND status NOT LIKE "%cancel%" AND status <> "reject" ';

	$_sql_where = [
		"query" => "chamber = ? AND ((start_time <= ? AND end_time > ?) OR (start_time < ? AND end_time >= ?)) AND status NOT LIKE ? AND status <> ? ",
		"queryParams" => [$_chamber, $_start_time, $_start_time, $_end_time, $_end_time, "%cancel%", "reject"],
		"queryParamsType" => "sssssss"
	];

	// do we have a exclude booking id?
	if ($_exclude_booking_id != null) {
		// $_sql_where .= ' AND booking_id <> '.$_exclude_booking_id;
		$_sql_where['query'] .= " AND booking_id <> ?";
		$_sql_where['queryParams'][] = $_exclude_booking_id;
		$_sql_where['queryParamsType'] .= 'i';
	}

	$date_obj = DateTime::createFromFormat('Y-m-d', $_date_str);
	$_conflict_bookings = app_get_chamber_bookings($date_obj, $_sql_where);
	
	return $_conflict_bookings;
 }
/**
 * Gets schedule hours range
 * return array hour numeric key and string for output
 * @param start/end hours integer
 * @return array
 */
 function app_get_schedule_hours_range($_start_hour,$_end_hour){
	global $DB;
	
	#get today's date
	$today = date("Y-m-d");
	$today = DateTime::createFromFormat('Y-m-d', $today);
	
	$_hour_arr = array();	
	for($_current_hour = $_start_hour; $_current_hour <= $_end_hour; $_current_hour++) {		
		#get correct format Hour string
		$_hour_str = app_get_hour_str($_current_hour);
		$_hour_arr[$_current_hour] = $_hour_str;
	}
	
	return $_hour_arr;
 }
 /**
 * Gets schedule hours range
 * return hour str
 * @param hour int
 * @return str
 */
 function app_get_hour_str($_hour){
	if (!isset($_hour) || !is_numeric($_hour)) {
		$_hour = "00";
	}
	
	$today = date("Y-m-d");
	$today = DateTime::createFromFormat('Y-m-d', $today);
	$date = $today->format("Y-m-d ").$_hour.':00:00';
	$date = new DateTime($date);
	$_hour_str = $date->format('g:i A');
		
	return $_hour_str;
 }
 /**
 * Gets conflict bookings table in html format
 * return html table
 * @param bookings arr
 * @return html table
 */
 function app_get_booking_conflict_table_html($_conflict_bookings_arr){
	global $DB;
	
	#build html table to display conflicted bookings
	$_html = '<table class="table align-middle" id="booking_conflict_table">
				<thead>
					<tr>
						<th scope="col">Chamber</th>
						<th scope="col" width="100px" >Date</th>
						<th scope="col">Start</th>
						<th scope="col">End</th>
						<th scope="col">Booked By</th>
						<th scope="col">Tester</th>
						<th scope="col">Phone #</th>
						<th scope="col" width="200px;">Comment</th>
					</tr>
				</thead>
				<tbody>';
				
	foreach($_conflict_bookings_arr AS $_id => $_data) {
		#get booked_by name
		$_booked_by_profile = app_users_data($_data['booked_by']);
		
		$_html .= '<tr><td>'.(int)$_data['chamber'].'</td>';
		$_html .= '<td>'.htmlspecialchars(app_change_date_str_format($_data['booking_date'],'Y-m-d','m/d/Y'), ENT_QUOTES, 'UTF-8').'</td>';
		$_html .= '<td>'.app_get_hour_str($_data['start_time']).'</td>';
		$_html .= '<td>'.app_get_hour_str($_data['end_time']).'</td>';
		$_html .= '<td>'.htmlspecialchars((string)$_booked_by_profile['fullname'], ENT_QUOTES, 'UTF-8').'</td>';
		$_html .= '<td>'.htmlspecialchars((string)$_data['tester_name'], ENT_QUOTES, 'UTF-8').'</td>';
		$_html .= '<td>'.htmlspecialchars((string)$_data['phone_number'], ENT_QUOTES, 'UTF-8').'</td>';
		$_html .= '<td>'.nl2br(htmlspecialchars((string)$_data['booking_comment'], ENT_QUOTES, 'UTF-8')).'</td>';
		$_html .= '</td>';
	}
	
	$_html .= '</tbody>
			</table>';					
			
	return $_html;
 }

  /**
 * Gets booking badge html
 * return html element
 * @param booking status string
 * @return html element
 */
 function app_get_bookings_status_badge_html($_status_str,$_mask_str = true){
	global $DB;
	$_allowed_statuses = ['tentative', 'confirmed', 'cancelled', 'cancel_pending', 'reject'];
	$_status_str = (string)$_status_str;
	if (!in_array($_status_str, $_allowed_statuses, true)) {
		$_status_str = 'unknown';
	}
	if ($_status_str === 'cancel_pending' && $_mask_str) {
		$_status_str = 'cancelled';
	}

	 $_html = '<span class="badge booking-'.$_status_str.' text-dark">'.htmlspecialchars(ucfirst(str_replace('_', ' ', $_status_str)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</span>';
	 return $_html;
 }
  /**
 * Gets upcoming bookings table in html format
 * return html table
 * @param bookings arr
 * @return html table
 */
 function app_get_bookings_table_html($_bookings_arr,$_booking_table_type = 'upcoming'){
	global $DB;
	$_booking_table_type = in_array($_booking_table_type, ['upcoming', 'old'], true) ? $_booking_table_type : 'upcoming';

	#build accordion list
	#header row first
	$_html = '<div class="container-fluid">
				<div class="row m-0 py-3 px-2 fw-bold border border-bottom-0 text-center">
					<div class="col-auto p-0 width-80">Chamber</div>
					<div class="col-auto p-0 width-100">Date</div>
					<div class="col-auto p-0 width-80">Start</div>
					<div class="col-auto p-0 width-80">End</div>
					<div class="col-auto p-0 width-100">Tester</div>
					<div class="col-auto p-0 width-140">Phone #</div>
					<div class="col-auto">Status</div>
				</div>
				<div class="row">';
		if ($_bookings_arr==null) {
			$_html .= '<div class="container-fluid">
							<div class="row m-0 py-3 px-2 border">
								<div class="col fw-italic text-center">
									No Bookings
								</div>
							</div>
						</div>';
		}
		else {
			$_html .= '<div class="accordion" id="accordion-'.$_booking_table_type.'">';
			
			
			foreach($_bookings_arr AS $_id => $_data) {
				$bookingDetails = [
					"start_time" => $_data['start_time'],
					"end_time" => $_data['end_time'],
					"tester_name" => $_data['tester_name'],
					"phone_number" => $_data['phone_number'],
					"booking_date" => $_data['booking_date'],
					"chamber" => $_data['chamber'],
					"booked_by_fullname" => $_data['booked_by_fullname'],
				];
				$bookingDetailsJsonValue = htmlspecialchars(json_encode($bookingDetails), ENT_QUOTES, 'UTF-8');

				$_html .= 	'<div class="accordion-item">
								<input type="hidden" id="booking_details-'.$_data['booking_id'].'" value=\'' . $bookingDetailsJsonValue . '\' />
								<h2 class="accordion-header" id="heading-'.$_id.'-'.$_booking_table_type.'">
									<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-'.$_id.'-'.$_booking_table_type.'" aria-expanded="false" aria-controls="collapse-'.$_id.'-'.$_booking_table_type.'">
										<div class="container-fluid p-0">
											<div class="row text-center">
												<div class="col-auto p-0 width-80">
															'.htmlspecialchars((string)$_data['chamber'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'
												</div>
												<div class="col-auto p-0 width-100">
															'.htmlspecialchars((string)$_data['booking_date'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'
												</div>
												<div class="col-auto p-0 width-80">
													'.app_get_hour_str($_data['start_time']).'
												</div>
												<div class="col-auto p-0 width-80">
													'.app_get_hour_str($_data['end_time']).'
												</div>
												<div class="col-auto p-0 width-100">
															'.htmlspecialchars((string)$_data['tester_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'
												</div>
												<div class="col-auto p-0 width-140">
															'.htmlspecialchars((string)$_data['phone_number'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'
												</div>
												<div class="col-auto text-center width-100">
													'.app_get_bookings_status_badge_html($_data['status']).'
												</div>
												<div class="col-auto text-center width-10">
													<span class="bi-search scheduleLookup_'.$_data['booking_date'].'"></span>
												</div>
											</div>
										</div>
									</button>
								</h2>
								<div id="collapse-'.$_id.'-'.$_booking_table_type.'" class="accordion-collapse collapse" aria-labelledby="heading-'.$_id.'-'.$_booking_table_type.'" data-bs-parent="#accordion-'.$_booking_table_type.'">
									<div class="accordion-body">
										<div class="container-fluid p-0">
											<div class="row">
												<div class="col-auto pt-1 border-end">
													<h6><span class="badge booking-available text-dark">#'.$_data['booking_id'].'</span></h6>
												</div>
												<div class="col-7 pt-1">
													Timestamp: '.htmlspecialchars((string)$_data['date_modified'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'
												</div>
												
												<div class="col-4 offset-auto text-end">';
													if ($_booking_table_type=='upcoming' AND strpos($_data['status'],'cancel') ===false ) {
													$_html .= '		<button type="button" class="btn btn-primary btn-sm" id="edit-booking-'.$_data['booking_id'].'">Edit</button>
																	<button type="button" class="btn btn-danger btn-sm" id="cancel-booking-'.$_data['booking_id'].'">Cancel</button>';
													}
													$_html .= '		<button class="btn btn-warning btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#booking_history-'.$_data['booking_id'].'" aria-expanded="false" aria-controls="booking_history-'.$_data['booking_id'].'">show History</button>
												</div>
												<div class="col-auto py-2">
													<b>Comment:</b>
												</div>
												<div class="col-10 py-2">
															<span class="pre-line">'.htmlspecialchars((string)app_get_full_booking_comment($_data), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</span>
												</div>
												<div class="col-12">
													<div class="collapse" id="booking_history-'.$_data['booking_id'].'">
														<div class="card border-secondary">
														  <div class="card-header">History</div>
														  <div class="container-fluid pt-3 card-body">';
															#pull all history for this booking
															$_history_arr = app_get_chamber_bookings_history($_data['booking_id']);
															if ($_history_arr !== false) {
																
																foreach($_history_arr AS $_hid => $_history_data) {
																	$_old_val = json_decode($_history_data['old_value'],true);
																	
																	$_html .= '
																			
																					<div class="row py-3 border-bottom">
																						<div class="col-5" >Timestamp: '.htmlspecialchars((string)$_old_val['date_modified'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</div>
																						<div class="col-4">Modified By: '.htmlspecialchars((string)$_old_val['modified_by_fullname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</div>
																						<div class="col-3">Status: '.app_get_bookings_status_badge_html($_old_val['status']).'</div>																
																						<div class="col-5">Booking: '.htmlspecialchars((string)$_old_val['booking_date'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').' '.app_get_hour_str($_old_val['start_time']).' - '.app_get_hour_str($_old_val['end_time']).'</div>
																						<div class="col-7">Chamber: '.htmlspecialchars((string)$_old_val['chamber'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</div>
																						<div class="col-5">Tester: '.htmlspecialchars((string)$_old_val['tester_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</div>
																						<div class="col-7">Phone: '.htmlspecialchars((string)$_old_val['phone_number'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</div>
																						<div class="col-auto width-90">Comment: </div>
																						<div class="col-10 pre-line">'.htmlspecialchars((string)$_old_val['booking_comment'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</div>
																					</div>
																			';
																}
															}
															else {
																$_html .= 'No history';
															}
															$_html .= '			
														  </div>
														</div>
													</div>
												</div>
											</div>
										</div>
									</div>
								</div>
							</div>';
			}
			$_html .= '</div>';
		}
		

	$_html .= '</div>';
	$_html .= '</div>';
	
			
	return $_html;
 }
 /**
 * Gets tentative bookings table in html format
 * return html table
 * @param bookings arr
 * @return html table
 */
 function app_get_tentative_bookings_table_html($_bookings_arr){
	global $DB;

	#build accordion list
	#header row first
	$_html = '<div class="container-fluid">
				<div class="row m-0 py-3 px-2 fw-bold border border-bottom-0">
					<div class="col-auto px-3 width-300">Booked By</div>
					<div class="col-auto p-0 width-100"># of Bookings</div>
					<div class="col-auto p-0 width-300">Earliest Start Day</div>
				</div>
				<div class="row">';
		if ($_bookings_arr==null) {
			$_html .= '<div class="container-fluid">
							<div class="row m-0 py-3 px-2 border">
								<div class="col fw-italic text-center">
									No Bookings
								</div>
							</div>
						</div>';
		}
		else {
			$_html .= '<div class="accordion" id="accordion-tentative_bookings">';
			
			#sort array by earliest_booking_date
			usort($_bookings_arr, function($a, $b) {
				$_a_date = strtotime($a['earliest_booking_date']);
				$_b_date = strtotime($b['earliest_booking_date']);
				
				return $_a_date > $_b_date;
			});
			
			#get hours range and string
			$_start_hour = config_load('schedule_start_time');
			$_end_hour = config_load('schedule_end_time');
			$data_hours = app_get_schedule_hours_range($_start_hour,$_end_hour);

			foreach($_bookings_arr AS $_id => $_data) {
				$_html .= 	'<div class="accordion-item">
								
								<h2 class="accordion-header" id="heading-'.$_id.'-tentative_bookings">
									<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-'.$_id.'-tentative_bookings" aria-expanded="false" aria-controls="collapse-'.$_id.'-tentative_bookings">
										<div class="container-fluid px-3 text-start">
											<div class="row">
												<div class="col-auto p-0 width-300">
															'.htmlspecialchars((string)$_data['fullname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'
												</div>
												<div class="col-auto p-0 width-100">
													<span class="badge bg-primary rounded-pill">'.count($_data['bookings']).'</span>
												</div>
												<div class="col-auto p-0 width-200">
															'.htmlspecialchars((string)$_data['earliest_booking_date'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'
												</div>
											</div>
										</div>
									</button>
								</h2>
								<div id="collapse-'.$_id.'-tentative_bookings" class="accordion-collapse collapse" aria-labelledby="heading-'.$_id.'-tentative_bookings" data-bs-parent="#accordion-tentative_bookings">
									<div class="accordion-body">
										<div class="container-fluid p-0">
											<div class="row">
												<div class="alert alert-light p-0" role="alert">
													<form class="form" name="form-create" id="tentative_booking_form-'.$_data['bookings'][0]['booked_by'].'" action="'.http_get_link('index',array()).'" method="post">
													'.html_input_hiddens( array( _Q_VAR_ID => $_data['bookings'][0]['booked_by']) ).'
													'.html_input_hiddens( array(_Q_VAR_ACTION =>'admin_update_tentative_booking') ).'
													'.html_input_hiddens( array(_Q_VAR_TASK =>'') ).'
													<input type="hidden" name="token" value="'.$_SESSION['csrf_token'].'" />
													<div class="row">
														<div class="col-12 text-end px-5 pb-2">
															<button type="submit" class="btn btn-outline-dark btn-sm" id="tentative_booking_form-submit_btn-'.$_data['bookings'][0]['booked_by'].'">Update Bookings</button>
														</div>
													</div>
													';
											$_booking_ids_arr = array();
											foreach($_data['bookings'] AS $_bid => $_b_data) {
												$_booking_ids_arr[] = $_b_data['booking_id'];
											$_html .= '
													<div class="container-fluid border-top py-1">
														<div class="row">
															<div class="col-1">
																<h6><span class="badge booking-available text-dark">#'.$_b_data['booking_id'].'</span></h6>
															</div>
															<div class="col-1">
																<span role="button" class="bi-search scheduleLookup_'.$_b_data['booking_date'].'"></span>
															</div>
															<div class="col-10 text-end pb-2">
																<div class="btn-group btn-group-sm" role="group" aria-label="Basic radio toggle button group">
																	<input type="radio" class="btn-check" name="admin_action-tentative-'.$_b_data['booking_id'].'" id="admin_action-tentative-'.$_b_data['booking_id'].'-ignore" autocomplete="off" checked value="ignore">
																	<label class="btn btn-outline-secondary" for="admin_action-tentative-'.$_b_data['booking_id'].'-ignore">Ignore</label>

																	<input type="radio" class="btn-check" name="admin_action-tentative-'.$_b_data['booking_id'].'" id="admin_action-tentative-'.$_b_data['booking_id'].'-approve" autocomplete="off" value="approve">
																	<label class="btn btn-outline-success" for="admin_action-tentative-'.$_b_data['booking_id'].'-approve">Approve</label>

																	<input type="radio" class="btn-check" name="admin_action-tentative-'.$_b_data['booking_id'].'" id="admin_action-tentative-'.$_b_data['booking_id'].'-modify" autocomplete="off" value="modify">
																	<label class="btn btn-outline-primary" for="admin_action-tentative-'.$_b_data['booking_id'].'-modify">Modify</label>
																	
																	<input type="radio" class="btn-check" name="admin_action-tentative-'.$_b_data['booking_id'].'" id="admin_action-tentative-'.$_b_data['booking_id'].'-reject" autocomplete="off" value="reject">
																	<label class="btn btn-outline-danger" for="admin_action-tentative-'.$_b_data['booking_id'].'-reject">Reject</label>
																</div>
															</div>
															<label class="col-1 col-form-label">Date:</label>
															<div class="col-2 col-form-label">
																		'.htmlspecialchars((string)$_b_data['booking_date'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'
															</div>
															<label class="col-1 col-form-label">Start:</label>
															<div class="col-2">
																<div class="col-form-label" id="tentative-'.$_b_data['booking_id'].'-start_time-read_only">'.app_get_hour_str($_b_data['start_time']).'</div>
																<select id="tentative-'.$_b_data['booking_id'].'-start_time" name="tentative-'.$_b_data['booking_id'].'-start_time" class="form-select form-select-sm booking-hidden-select" aria-label="">';
																	foreach($data_hours AS $_hour_num => $_hour_str) {
																		$_html .='<option value="'.$_hour_num.'" '.($_b_data['start_time']==$_hour_num?'selected':'').'>'.$_hour_str.'</option>';
																	}
											$_html .= '			</select>
															</div>
															<label class="col-1 col-form-label">End:</label>
															<div class="col-2 ">
																<div class="col-form-label" id="tentative-'.$_b_data['booking_id'].'-end_time-read_only">'.app_get_hour_str($_b_data['end_time']).'</div>
																<select id="tentative-'.$_b_data['booking_id'].'-end_time" name="tentative-'.$_b_data['booking_id'].'-end_time" class="form-select form-select-sm booking-hidden-select" aria-label="">';
																	foreach($data_hours AS $_hour_num => $_hour_str) {
																		$_html .='<option value="'.$_hour_num.'" '.($_b_data['end_time']==$_hour_num?'selected':'').'>'.$_hour_str.'</option>';
																	}
											$_html .= '			</select>
															</div>
															<label class="col-1 col-form-label">Chamber:</label>
															<div class="col-2">
																<div class="col-form-label" id="tentative-'.$_b_data['booking_id'].'-chamber-read_only">'.$_b_data['chamber'].'</div>
																<select id="tentative-'.$_b_data['booking_id'].'-chamber" name="tentative-'.$_b_data['booking_id'].'-chamber" class="form-select form-select-sm booking-hidden-select" aria-label="">';
																	for($_x=1;$_x<=6;$_x++) {
																		$_html .='<option value="'.$_x.'" '.($_b_data['chamber']==$_x?'selected':'').'>'.$_x.'</option>';
																	}
											$_html .= '			</select>
															</div>				
															<label class="col-1 col-form-label">Tester:</label>
															<div class="col-5 col-form-label">
																		'.htmlspecialchars((string)$_b_data['tester_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'
															</div>
															<label class="col-1 col-form-label">Phone:</label>
															<div class="col-5 col-form-label">
																		'.htmlspecialchars((string)$_b_data['phone_number'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'
															</div>
															<label class="col-auto col-form-label width-150">Booking Comment:</label>
															<div class="col-9 col-form-label">
																		'.nl2br(htmlspecialchars((string)$_b_data['booking_comment'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')).'
															</div>
															<label class="col-auto col-form-label width-150">Admin Comment:</label>
															<div class="col-9 col-form-label">
																<textarea class="form-control" id="tentative-'.$_b_data['booking_id'].'-admin_comment" name="tentative-'.$_b_data['booking_id'].'-admin_comment" rows="1"></textarea>
															</div>
														</div>
													</div>
											';												
											}	
												
								$_html .='			<input type="hidden" id="booking_ids" name="booking_ids" value="'.implode(",",$_booking_ids_arr).'" />
													</form>
												</div>
											</div>
										</div>
									</div>
								</div>
							</div>';
			}
			$_html .= '</div>';
		}
		

	$_html .= '</div>';
	$_html .= '</div>';
	
			
	return $_html;
 }
 /**
 * change date string format
 * return date str
 * @param date str, format
 * @return str
 */
 function app_change_date_str_format($_date_str, $_orig_format, $_new_format){
	$_booking_date_obj = DateTime::createFromFormat($_orig_format, $_date_str);			
	$_booking_date_str = $_booking_date_obj->format($_new_format);
	return $_booking_date_str;
 }
/**
 * Gets schedule table for specific date in html format
 * return html schedule table
 * @param date
 * @return html table
 */
 function app_get_schedule_table_html($_date,$_chamber_booking_arr=array()){
	global $DB,$preferences,$Session;

	#get today's date
	$today = date("Y-m-d");
	$today = DateTime::createFromFormat('Y-m-d', $today);
	
	#display format string
	$_date_string = $_date->format("m-d-Y");

	#get bookings on database for this date
	//$_chamber_booking_arr = app_get_chamber_bookings($_date,'b.status NOT LIKE "%cancel%" AND b.status <> "reject"');

	#schedule hours range
	$_start_hour = config_load('schedule_start_time');
	$_end_hour = config_load('schedule_end_time');
	$_hour_range = app_get_schedule_hours_range($_start_hour,$_end_hour);

	#number of chambers
	$_chamber_total = 6;
	
	#build schedule day table with $_date_string selector
	$_html = '<table class="table chamber-schedule schedule-generated-table" data-schedule-date="'.$_date->format("m/d/Y").'">';
	
	#static header
	$_html .= '<thead>
					<tr>
						<th></th>
						<th class="width-15-percent">Chamber 1</th>
						<th class="width-15-percent">Chamber 2</th>
						<th class="width-15-percent">Chamber 3</th>
						<th class="width-15-percent">Chamber 4</th>
						<th class="width-15-percent">Chamber 5</th>
						<th class="width-15-percent"><span class="ran-label">(Bloor East RAN)</span><br/>Chamber 6</th>
					</tr>
				</thead>
				<tbody>';
	
	#hour row loop
	foreach($_hour_range AS $_current_hour => $_hour_str) {		
		$_html .= '<tr>
						<th class="hour_label">'.$_hour_str.'</th>';
						
		#loop through all chambers
		for($_current_chamber = 1; $_current_chamber <= $_chamber_total; $_current_chamber++) {
			#do we have any booking start/during at this hour?
			$_booking_found = false;
			foreach($_chamber_booking_arr[$_current_chamber] AS $_booking_details) {
				
				if ($_booking_details['start_time']==$_current_hour) {
					#do we have a phone number? if not we display the booked_by user's phone number
					//if (trim($_booking_details['phone_number'])=='') {
					//	$_display_phone = $_booking_details['booked_by_phone'];
					//}
					//else {
						$_display_phone = $_booking_details['phone_number'];
					//}
					
					#do we have a tester name? if not, we will display "n/a"
					if (trim($_booking_details['tester_name'])=='') {
						$_display_tester_name = "N/A";
					}
					else {
						$_display_tester_name = $_booking_details['tester_name'];
					}
					$_display_booked_by = htmlspecialchars((string)$_booking_details['booked_by_fullname'], ENT_QUOTES, 'UTF-8');
					$_display_tester_name = htmlspecialchars((string)$_display_tester_name, ENT_QUOTES, 'UTF-8');
					$_display_phone = htmlspecialchars((string)$_display_phone, ENT_QUOTES, 'UTF-8');
					$_booking_status = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$_booking_details['status']);

					$_html .= '<td rowspan="'.(int)$_booking_details['duration'].'" class="booking-'.$_booking_status.' py-0">';
					if ($preferences['group_preferences']['view_all_bookings'] OR $_booking_details['booked_by']==(int)$Session->user['U_USER_ID']) {
						$_html .= $_display_booked_by."<br/>";
						#we show phone number and tester info under the icon when mouse-over
						$_html .= '<button class="btn btn-link p-0 bi-person-fill" type="button" data-toggle="tooltip" data-placement="top" title="Tester: '.$_display_tester_name.'&#10;Phone: '.$_display_phone.'"></button>';
						
						$_full_comment_html = htmlspecialchars(app_get_full_booking_comment($_booking_details), ENT_QUOTES, 'UTF-8');
						
						if (trim($_booking_details['booking_comment'])!='') {
							$_html .= '<button type="button" class="btn btn-link p-0 bi-chat-left-text-fill" data-toggle="tooltip" data-html="true" data-placement="bottom" title="'.$_full_comment_html.'"></button>';	
						}
					}
					else {
						$_html .= "Busy<br/>";
					}
					$_html .= '</td>';
					
					$_booking_found = true;
					break;
				}
				else if ( $_current_hour > $_booking_details['start_time'] AND $_current_hour <$_booking_details['end_time'] ) {
					#we do nothing if this is 'during' the booking.  
					$_booking_found = true;
					break;					
				}			
			}

			#if this hour does not have any booking, we display empty slot
			#get correct format Hour string
			$date = $_date->format("Y-m-d ").$_current_hour.':00:00';
			$date = new DateTime($date);
			if (!$_booking_found) {
				#check if this is past hour slot.  if so, then it shouldn't be available
				#if this is 8:00pm to 9:00pm slot. we display not available
				#compare date #compare hour
				if ( $today <= $date AND $_current_hour != 20) {
					$_html .= '<td class="booking-available" ></td>';
				} else {
					$_html .= '<td class="booking-not_available" ></td>';
				}
			}
		}
		
		$_html .= '</tr>';
	}
	$_html .= "</tbody></table>";

	return $_html;
 }
 /**
 * Gets full comment from booking and all history data for the booking
 * return html str
 * @param booking_details array that contains the booking_id, booking_comment, modified_by_fullname, date_modified
 * @return html str
 */
 function app_get_full_booking_comment($_booking_details_arr){
	global $DB;
	
	#do we have any comment? If yes, we show comment icon with tooltip feature that will show comment when mouse-over the icon
	$_full_comment_html = '';
	if (trim($_booking_details_arr['booking_comment']) !== '') {
		$_full_comment_html = '['.$_booking_details_arr['modified_by_fullname'].'-'.$_booking_details_arr['date_modified'].']' . "\n" . html_entity_decode($_booking_details_arr['booking_comment'], ENT_QUOTES);
	}
	
	#check for comment from history as well
	$_history_arr = app_get_chamber_bookings_history($_booking_details_arr['booking_id']);
	if ($_history_arr != false) {						
		foreach($_history_arr AS $_hid => $_h_data) {
			#extract old_value json
			$_old_val = json_decode($_h_data['old_value'],true);
			
			#append history comment
			if (trim($_old_val['booking_comment']) !== '') {
				$_full_comment_html .= "\n\n[".$_old_val['modified_by_fullname'].'-'.$_old_val['date_modified'].']' . "\n" . html_entity_decode($_old_val['booking_comment'], ENT_QUOTES);
			}
		}
	}

	return $_full_comment_html;
 }
/**
 * Gets date range 15+/-
 * return day range array
 * @param date
 * @return array
 */
 function app_get_day_range($_date){
	global $DB;
	
	#NOTE: PHP system need to use Y-m-d format for date functions
	$_date_string = $_date->format("Y-m-d");
	$_x_days_before = date("Y-m-d", strtotime($_date_string.'-7 days'));
	$_x_days_after = date("Y-m-d", strtotime($_date_string.'+7 days'));

	#date range
	$begin = new DateTime($_x_days_before);
	$end = new DateTime($_x_days_after);
	#date range interval (1 day)
	$daterange = new DatePeriod($begin, new DateInterval('P1D'), $end);

	return $daterange;
 }
 /**
 * Gets schedule date html in date range
 * @param daterange, loaded_date array
 * @return html
 */
 function app_get_schedule_date_html($_daterange, $_loaded_dates=array()){
	global $DB;

	$_schedule_table_html = '';		
	
	#try to pull all bookings within the daterange at once
	//format start date and end date into html format
	$_start_date = $_daterange->start;
	$_end_date = $_daterange->end;
	$_start_date_str = $_start_date->format("Y-m-d");
	$_end_date_str = $_end_date->format("Y-m-d");

	// $_sql_where = "booking_date >= '".$_start_date_str."' AND booking_date <= '".$_end_date_str."' AND b.status NOT LIKE '%cancel%' AND b.status <> 'reject'";

	$_sql_where = [
		"query" => "booking_date >= ? AND booking_date <= ? AND b.status NOT LIKE ? AND b.status <> ?",
		"queryParams" => [$_start_date_str, $_end_date_str, "%cancel%", "reject"],
		"queryParamsType" => "ssss"
	];
	
	$_daterange_bookings = app_get_chamber_bookings(null,$_sql_where);
	
	#arrange bookings by date
	$_booking_arr = array();
	foreach($_daterange_bookings AS $_cID => $_cData) {
		foreach($_cData AS $_bID => $_bData) {
			$_booking_arr[$_bData['booking_date']][$_cID][$_bData['booking_id']] = $_bData;
		}
	}

	foreach($_daterange as $date){
		#get date string in display format
		$_date_string = $date->format("m/d/Y");
		$_date_db_format = $date->format("Y-m-d");
		#we create the schedule date html table if we don't have the date yet in $_loaded_dates
		if (!in_array($_date_string,$_loaded_dates)) {
			#get html schedule table for this date
			
			#do we have any booking for this date?
			$_bookings = (isset($_booking_arr[$_date_db_format])?$_booking_arr[$_date_db_format]:array());
			$_schedule_table_html .= app_get_schedule_table_html($date,$_bookings);
		}
	}

	return $_schedule_table_html;
 }
  /**
 * combine date range, take out duplicated date
 * @param daterange, loaded_date array
 * @return string array
 */
 function app_combine_loaded_dates($_daterange, $_loaded_dates=array()){
	global $DB;
	
	foreach ($_daterange as $date) {
    # get date string in display format
    $_date_string = $date->format("m/d/Y");

    # validate format MM/DD/YYYY
    $d = DateTime::createFromFormat('m/d/Y', $_date_string);
    $isValid = $d && $d->format('m/d/Y') === $_date_string;

    # do we have the date yet? and is it valid?
    if ($isValid && !in_array($_date_string, $_loaded_dates)) {
      $_loaded_dates[] = $_date_string;
    }
	}
	
	return $_loaded_dates;
 }

/**
 * Check if user is related to any bookings
 * @param int 
 * @return mixed info | false
 */
function app_user_deletable($_id,$_sql_where='',$_sql_sort='booking_id',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB;
	#
	$_data = false;
	
	#construct two select and union them
	$_sql = "SELECT booking_id FROM booking";
	$_sql .= " WHERE booked_by = ? OR added_by = ? OR modified_by = ?";
		
	$queryParams = [(int)$_id, (int)$_id, (int)$_id];
	$queryParamsType = "iii";
	
	$_result = $DB_SECURE->query($_sql, $queryParams, $queryParamsType);
	
	if ($_result->getAffectedRows() > 0) {
		while ($_row = $_result->findOne()):
			$_data[ (int)$_row['booking_id'] ] = $_row;
		endwhile;
	}
	return $_data;
}


/**
 * Check if user group is being used on any user account
 * @param int 
 * @return mixed info | false
 */
function app_user_group_deletable($_id,$_sql_where='',$_sql_sort='user_id',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB,$DB_old,$DB_SECURE;
	#
	$_data = false;
	
	#construct two select and union them
	$_sql = "SELECT user_id FROM users";
	$_sql .= " WHERE group_id = ?";

	$queryParams = [(int)$_id];
	$queryParamsType = "i";

	$_result = $DB_SECURE->query($_sql, $queryParams, $queryParamsType);

	if ($_result->getAffectedRows() > 0) {
		while ( $_row = $_result->findOne() ):
			$_data[ (int)$_row['user_id'] ] = $_row;
		endwhile;
	}

	return $_data;
}


/**
* replace newline characters with html line break
 * @param int 
 * @return true
*/
function nl2br2($string) { 
$string = str_replace(array("\\r\\n", "\\r", "\\n"), "<br />", $string );
return $string; 
} 
/**
 * return array of boolean Yes/No options
 * @param int 
 * @return mixed info | false
 */
function app_yes_no_option() {
	return array(
		1 => 'Yes',
		0 => 'No',
	);	
}
/**
 * return random generated CSRF token
 * @param int 
 * @return string
 */
function create_csrf_token()
{
	#generate a cryptographically random token
	$token = bin2hex(random_bytes(32));
	
	#store token into session
	$_SESSION['csrf_token'] = $token;

	return $token;
}
/**
 * return validate CSRF token against session
 * @param int 
 * @return mixed info | false
 */
function validate_csrf_token($token)
{
	return is_string($token)
		&& isset($_SESSION['csrf_token'])
		&& is_string($_SESSION['csrf_token'])
		&& hash_equals($_SESSION['csrf_token'], $token);
}
?>