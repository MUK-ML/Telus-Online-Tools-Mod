<?php
/**
* @version $Id: application.functions.php 102 2014-03-11 22:15:50Z$
* @package Testline Inventory System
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
	global $DB,$DB_old;
	#
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = "u.user_id,u.firstname, u.lastname, u.group_id, u.enabled, u.email, u.admin_access, u.last_activity,u.last_real_activity, u.preferences, u.admin_access, u.admin_email, CONCAT(firstname,' ',lastname) as fullname,g.name as group_name, g.admin_access AS group_admin_access, g.preferences AS group_preferences";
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
			'WHERE'			=> "u.user_id=".(int)$_id
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$query = preg_replace(
        '/\b(groups)\b/i',
        '`$1`',
        $q
      );
		$_result = $DB->query($query);
		$_data = $_result->fetch_assoc();
	}elseif( (int)$_id < 0 ){#assume we want the total number of rows
		$_fields = 'COUNT(u.user_id) AS total';
		$_sql_array = array(
			'SELECT'		=> $_fields,
			'FROM'			=> $_table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> $_sql_where,
			'GROUP_BY'	=> $_sql_group
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);	
		$query = preg_replace(
        '/\b(groups)\b/i',
        '`$1`',
        $_sql
      );
			
		$_result = $DB->query($query);
		if( !empty( $_sql_group ) ){
			$_total = (int) $DB->affected_rows;	
		}else{
			$_data = $_result->fetch_assoc();
			$_total = (int) $_data['total'];
		}	
		if ($_result) {
			mysqli_free_result($_result);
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
		// echo "Generated SQL query: $_sql";		
		$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );

		$query = preg_replace(
        '/\b(groups)\b/i',
        '`$1`',
        $q
      );
		$_result = $DB->query($query);
		while ( $_row = $_result->fetch_assoc() ):			
			$_data[ (int)$_row[(string)$_field_id] ] = $_row;
			
			#extract sim_expiry_alert from group_preferences
			$_group_preferences = json_decode($_row['group_preferences'],true);
			$_data[ (int)$_row[(string)$_field_id] ]['sim_expiry_alert'] = $_group_preferences['sim_expiry_alert'];
		endwhile;
	}
	if ($_result) {
		mysqli_free_result($_result);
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
	global $DB, $DB_SECURE;
	if( $_user_id>0 && $_decode==false ){
		$query = "SELECT group_id, preferences, admin_access FROM users WHERE user_id = ?";
		$queryParams = [(int)$_user_id];
		$queryParamsType = "i";

		$sql = $DB_SECURE->query($query, $queryParams, $queryParamsType);
		$_row = $sql->findOne();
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
			$query = "SELECT preferences, admin_access FROM groups WHERE group_id = ?";
			$queryParams = [(int)$_row['group_id']];
			$queryParamsType = "i";

			$sql = $DB_SECURE->query($query, $queryParams, $queryParamsType);

			$_user_references = $sql->findOne();
			
			$_preferences['group_preferences'] = json_decode( $_user_references['preferences'],true );
			$_preferences['group_preferences']['admin_access'] = $_user_references['admin_access'];
		 
			unset($_user_references);
		}
	}
	#
	return $_preferences;
}

/**
 * Update list of users that will receive admin email notifications
 * @param none
 * @param none
 * @return none
 */
function app_update_admin_email_user_ids(){
	global $DB,$DB_SECURE;
	
	//get all user_id with admin_email=1
	$query = "SELECT user_id FROM users WHERE admin_email = ?";
	$sql = $DB_SECURE->query($query, [1], "i");
	$_user_ids = array();
	while ( $_row = $sql->findOne() ):
		$_user_ids[] = $_row['user_id'];
	endwhile;

	//update configuration table row email_admin => configvalue
	$query = "UPDATE configuration SET configvalue = ? WHERE configname = ?";
	$queryParams = [implode(",", $_user_ids), "email_admin"];
	$queryParamsType = "ss";
	$sql = $DB_SECURE->query($query, $queryParams, $queryParamsType);
	return true;
}
/**
 * return list of users that will receive admin email notifications
 * @param none
 * @param none
 * @return array
 */
function app_get_admin_email_users(){
	global $DB, $DB_SECURE;
	
	//get all user_id with admin_email=1
	$query = "SELECT user_id, firstname, lastname FROM users WHERE admin_email = ?";
	$sql = $DB_SECURE->query($query, [1], "i");
	$_users = array();
	while ( $_row = $sql->findOne() ):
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
function app_groups_data( $_id=null,$all=false,$sql_where=[],$sql_group='',$sql_sort='',$sql_limit=0,$sql_offset=0,$cache_ttl=0 ){
	global $DB,$DB_old,$DB_SECURE;

	if (!empty($sql_where)) {
		$whereClause = $sql_where['query'];
		$queryParams = $sql_where['queryParams'];
		$queryParamsType = $sql_where['queryParamsType'];
	}

	$data = false;
	$fields = 'g.group_id,g.name as group_name,g.admin_access,g.preferences,g.description';
	$table = array(DB_TBL_GROUPS => 'g');
	$cache_ttl = !empty( $sql_where )?0:$cache_ttl;
	#
	if( ( (int)$_id > 0 ) ){		
		$sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'WHERE'			=> "group_id = ?"
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);
		$q = $DB_old->sql_query_limit($sql, $sql_limit);
		$result = $DB_SECURE->query($q, [(int)$_id], "i");
		$data = $result->findOne();
		$data['preferences'] = json_decode(string_unclean_value($data['preferences']),true);
	}else{
		$sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'WHERE'			=> (is_array($whereClause))? implode(" AND ", $whereClause) : "",
			'GROUP_BY'	=> '',
			'ORDER_BY'	=> $sql_sort
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);			
		$q = $DB_old->sql_query_limit($sql, $sql_limit,$sql_offset,$cache_ttl);

		$result = $DB_SECURE->query($q, $queryParams, $queryParamsType);
		while ( $row = $result->findOne() ):
			$data[ (int)$row['group_id'] ] = string_unclean_value($row);
			$data[ (int)$row['group_id'] ]['preferences'] = json_decode(string_unclean_value($row['preferences']),true);
		endwhile;		
	}

	return $data;
}
/**
 * Gets bans information
 * 
 * @param str ban
 * @return mixed ban info | false
 */
function app_bans_data( $_ban=null,$sql_where=[],$sql_group='',$sql_sort='',$sql_limit=0,$sql_offset=0,$cache_ttl=0 ){
	global $DB,$DB_old,$DB_SECURE;
	
	$whereClause = $sql_where['query'];
	$queryParams = $sql_where['queryParams'];
	$queryParamsType = $sql_where['queryParamsType'];

	$data = false;
	$fields = 'b.ban, c.carrier_name AS carrier_name, b.user, b.type,b.enabled, b.carrier';
	$table = array('info_ban' => 'b');
	$_join = array(
		array(
			'FROM'=> array( 'info_carrier' => 'c' ),
			'ON'	=> 'b.carrier=c.carrier_id'
		)
	);
	$cache_ttl = !empty( $sql_where )?0:$cache_ttl;
	#
	if( ( $_ban != -1 ) ){		
		$sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> "b.ban = ?"
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);
		$q = $DB_old->sql_query_limit($sql, $sql_limit);
		$result = $DB_SECURE->query($q, [(int)$_ban], "i");
		$data = $result->findOne();
	}else{
		$sql_array = array(
			'SELECT'		=> $fields,
			'FROM'			=> $table,
			'LEFT_JOIN'	=> $_join,
			'WHERE'			=> (is_array($whereClause))? implode(" AND ", $whereClause) : "",
			'GROUP_BY'	=> $sql_group,
			'ORDER_BY'	=> $sql_sort
		);
		$sql = $DB_old->sql_build_query('SELECT', $sql_array);			
		$q = $DB_old->sql_query_limit($sql, $sql_limit,$sql_offset,$cache_ttl);
		$result = $DB_SECURE->query($q, $queryParams, $queryParamsType);
		while ( $row = $result->findOne() ):
			$data[ $row['ban'] ] = string_unclean_value($row);
		endwhile;		
	}

	return $data;
}
/**
* Tranforms the username to application standards
* @param
* @return
*/
function app_username_format( $_username ){	
	$_username = trim( strtolower( $_username ) );
	$_username = preg_replace( '/\s+/','_',$_username );
	return $_username;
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
function app_save_user_preferences( $_section, $_args ) {
	global $DB,$DB_old,$DB_SECURE,$Session;
	$_user_preferences = app_users_preferences( (int)$Session->user['U_USER_ID'], false, false );
	$_new_preferences = array( $_section => $_args );		
	$_final_preferences = array_merge( $_user_preferences, $_new_preferences );
	# Update user preferences...
	$_sql_ary = array(
		'preferences' 	=> json_encode( $_final_preferences ),
	);

	$build_update_result = $DB_old->sql_build_array_secure("UPDATE", "users", $_sql_ary);
	$build_update_result['query'] .=  " WHERE user_id = ?";
	$build_update_result['queryParams'][] = (int)$Session->user['U_USER_ID'];
	$build_update_result['queryParamsType'] .= "i";
	$DB_SECURE->query($build_update_result['query'], $build_update_result['queryParams'], $build_update_result['queryParamsType']);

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
			'WHERE'			=> "module_id = ?"
		);
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
		$q = $DB_old->sql_query_limit($_sql, $_sql_limit);
		$_result = $DB_SECURE->query($q, [(int)$_id], "i");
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
		$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);	
		$_result = $DB_SECURE->query($_sql);
		if( !empty( $_sql_group ) ){
			$_total = (int) $_result->getAffectedRows();	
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
		$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
		$_result = $DB->query($q);
		while ( $_row = $_result->fetch_assoc() ):
			$_data[ (int)$_row['module_id'] ] = $_row;
		endwhile;
	}
	if ($_result) {
		mysqli_free_result($_result);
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
		'mail_bcc'			=> $bcc,
		'mail_subject'=> utf8_decode( $subject ),
		'mail_body'		=> utf8_decode( $body ),
		'mail_date'		=> time(),
		'mail_sent'		=> 0
	);

	$build_result = $DB_old->sql_build_array_secure("INSERT", DB_TBL_MAILS, $sql_ary);
	$DB_SECURE->query($build_result['query'], $build_result['queryParams'], $build_result['queryParamsType']);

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
	// Add email recipients to TO
	$use_alternate_host = false;
	foreach ($to as $mailAddress){
		$mailAddress = trim($mailAddress);
		//Non TELUS?
		$emailArray = split("@",$mailAddress);
		if (!$use_alternate_host) {
			if( strtolower( $emailArray[1] ) != 'telus.com' && strtolower( $emailArray[1] ) != 'telusmobility.com' ){
				#Change host
				$use_alternate_host = true;
				$mail->Host = config_load('mail_smtp_host_alternate');
			}
		}
		$mail->AddAddress($mailAddress);
	}	
	// Add email recipients to CC
	foreach ($cc as $mailAddress){
		$mailAddress = trim($mailAddress);
		//Non TELUS?
		$emailArray = split("@",$mailAddress);
		if (!$use_alternate_host) {
			if( strtolower( $emailArray[1] ) != 'telus.com' && strtolower( $emailArray[1] ) != 'telusmobility.com' ){
				#Change host
				$use_alternate_host = true;
				$mail->Host = config_load('mail_smtp_host_alternate');
			}
		}
		$mail->AddCC($mailAddress);
	}	
	// Add email recipients to BCC
	foreach ($bcc as $mailAddress){
		$mailAddress = trim($mailAddress);
		//Non TELUS?
		$emailArray = split("@",$mailAddress);
		if (!$use_alternate_host) {
			if( strtolower( $emailArray[1] ) != 'telus.com' && strtolower( $emailArray[1] ) != 'telusmobility.com' ){
				#Change host
				$use_alternate_host = true;
				$mail->Host = config_load('mail_smtp_host_alternate');
			}
		}
		$mail->AddBCC($mailAddress);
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
/*
* Function app_export_csv()
* Export array data to csv and prompt for download
* @param array data, string file name
* @Return csv file
*/
function app_export_csv($data, $filename){
		function cleanData(&$str) {
			// escape new lines
			//$str = preg_replace("/\r?\n/", "\\n", $str);

			/*// force certain number/date formats to be imported as strings
			if(preg_match("/^0/", $str) || preg_match("/^\+?\d{8,}$/", $str)) {
			  $str = "'$str";
			}*/

			// escape fields that include double quotes
			if(strstr($str, '"')) $str = '"' . str_replace('"', '""', $str) . '"';
		}

		# filename for download
		$filename = $filename."-" . date('Y.m.d.Hi') . ".csv";

		header("Content-Disposition: attachment; filename=\"$filename\"");
		header("Content-Type: application/vnd.ms-excel");

		$out = fopen("php://output", 'w');
		  
		$flag = false;
		foreach($data as $row) {
			if(!$flag) {
				// display field/column names as first row
				fputcsv($out, array_keys($row), ',', '"');
				$flag = true;
			}
			array_walk($row, 'cleanData');
			fputcsv($out, array_values($row), ',', '"');
		}
		fclose($out);
}
/**
 * Gets sim assignments data
 * 
 * @param int 
 * @return mixed info | false
 */
function app_get_sim_assignments($_iccid=null,$_sql_where=[],$_sort_type='',$_sql_sort='',$_sql_group='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB_old,$DB_SECURE;

	if(!is_array($_sql_where)) {
		trigger_error('app_get_sim_assignments: $_sql_where must be an array.', E_USER_ERROR);
	}

	$whereClause = $_sql_where['query'] ?? [];
	$queryParams = $_sql_where['queryParams'] ?? [];
	$queryParamsType = $_sql_where['queryParamsType'] ?? '';

	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = 'CONCAT(mod_u.firstname," ",mod_u.lastname) AS mod_by_fullname, st.sim_type_name, u.firstname AS current_user_firstname, u.lastname AS current_user_lastname,CONCAT(u.firstname, " ", u.lastname) AS current_user_fullname, s.*,b.carrier';
	}
	$_table = array('sim_assignments' => 's');
	$_join = $_join = array(
		array(
			'FROM'=> array( 'users' => 'u' ),
			'ON'	=> 'u.user_id=s.current_sim_user'
		),
		array(
			'FROM'=> array( 'info_sim_type' => 'st' ),
			'ON'	=> 'st.sim_type_id=s.sim_type'
		),
		array(
			'FROM'=> array( 'users' => 'mod_u' ),
			'ON'	=> 'mod_u.user_id=s.modified_by'
		),
		array(
			'FROM'=> array( 'info_ban' => 'b' ),
			'ON'	=> 'b.ban=s.ban'
		)		
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	#do we have a specific iccid?
	if (!is_null($_iccid)) {
		$whereClause[] = 's.iccid = ?';
		$queryParams[] = $_iccid;
		$queryParamsType .= "s";
	}

	#default sort
	if ($_sql_sort=='') {
		$_sql_sort = 's.sim_status, s.sim_category, st.sim_type_name, CONCAT(u.firstname," ",u.lastname)';
	}

	#
	$_sql_array = array(
		'SELECT'		=> $_fields,
		'FROM'			=> $_table,
		'LEFT_JOIN'	=> $_join,
		'WHERE'			=> implode(" AND ", $whereClause),
		'GROUP_BY'	=> $_sql_group,
		'ORDER_BY'	=> $_sql_sort
	);

	$_sql = $DB_old->sql_build_query('SELECT', $_sql_array);
	$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );

	$_result = $DB_SECURE->query($q, $queryParams, $queryParamsType);

	//use sim_status as key grouping
	if ($_sort_type=='sim_status') {
		while ( $_row = $_result->findOne() ):
			$_data[$_row['sim_status'] ][] = $_row;
		endwhile;
	}
	else {
		while ( $_row = $_result->findOne() ):
			$_data[] = $_row;
		endwhile;
	}

	// if there is a specific iccid given, we flatten it to single assignment array
	if (!is_null($_iccid)) {
		$_data = $_data[0];
	}
	
	return $_data;
}
/**
 * Gets sim assignment history
 * 
 * @param int iccid
 * @return mixed info | false
 */
function app_get_sim_assignment_history($_iccid,$_sql_where='',$_sql_sort='',$_sql_group='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB,$DB_old,$DB_SECURE;
	
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = 'h.*, CONCAT(u.firstname," ",u.lastname) AS "modified_by_fullname"';
	}
	$_table = array('sim_assignment_history' => 'h');
	$_join = $_join = array(
		array(
			'FROM'=> array( 'users' => 'u' ),
			'ON'	=> 'u.user_id=h.added_by'
		)
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	$_where = "iccid = ?";
	
	//default sort
	if ($_sql_sort=='') {
		$_sql_sort = 'h.date_added DESC';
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
	$_result = $DB_SECURE->query($q, [(int)$_iccid], "i");
	
	while ( $_row = $_result->findOne() ):
		$_data[] = $_row;
	endwhile;
	
	return $_data;
}
/**
 * Gets sim assignment history
 * 
 * @param int iccid
 * @return mixed info | false
 */
function app_get_sim_assignment_comments($_iccid,$_sql_where='',$_sql_sort='',$_sql_group='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB,$DB_old,$DB_SECURE;
	
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = 'c.*, CONCAT(u.firstname," ",u.lastname) AS "added_by_fullname"';
	}
	$_table = array('sim_assignment_comments' => 'c');
	$_join = $_join = array(
		array(
			'FROM'=> array( 'users' => 'u' ),
			'ON'	=> 'u.user_id=c.added_by'
		)
	);
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	$_where = "iccid = ?";
	
	//default sort
	if ($_sql_sort=='') {
		$_sql_sort = 'c.date_added DESC';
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
	$_result = $DB_SECURE->query($q, [(int)$_iccid], "i");
	
	while ( $_row = $_result->findOne() ):
		$_data[] = $_row;
	endwhile;
	
	return $_data;
}
 /**
 * Gets user inventory table in html format
 * return html table
 * @param inventory arr
 * @return html table
 */
 function app_get_user_inventory_table_html($_user_inventory_arr,$_inventory_table_type = 'overview'){
	global $DB;
	
	#build html table to list out all user inventory rows.  table should be email friendly for copy and paste
	#header row first
	$_html = '<table class="table table-striped">
				<thead>
					<tr>
						<th scope="col" style="width: 100px;">ICCID</th>
						<th scope="col" style="width: 80px;">MSISDN</th>
						<th scope="col" style="width: 120px;">SIM Category</th>
						<th scope="col" style="width: 100px;">Given Out</th>
						<th scope="col" style="width: 100px;">Expire On</th>
						<th scope="col">Project</th>
					</tr>
				</thead>
				<tbody>';
					
	#inventory rows
	if ($_user_inventory_arr==null) {
			$_html .= '
				<tr>
					<td colspan="6">No assigned test line</td>
				</tr>';
	}
	else {
		foreach($_user_inventory_arr AS $_id => $_data) {
			$_html .= '
				<tr>
					<td>'.$_data['iccid'].'</td>
					<td>'.$_data['msisdn'].'</td>
					<td>'.$_data['sim_category'].'</td>
					<td>'.$_data['given_out'].'</td>
					<td>'.$_data['expire_date'].'</td>
					<td>'.$_data['project'].'</td>
				</tr>';
		}
	}
	
	$_html .= '</tbody>';
	$_html .= '</table>';
	
			
	return $_html;
 }
/**
 * Check if user group is being used on any user account
 * @param int 
 * @return mixed info | false
 */
function app_user_group_deletable($_id,$_sql_where='',$_sql_sort='user_id',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0 ){
	global $DB,$DB_old,$DB_SECURE;
	
	$_data = false;
	
	//construct two select and union them
	$_sql = "SELECT user_id";
	$_sql .= " FROM users";
	$_sql .= " WHERE group_id = ?";
		
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;
	
	$q = $DB_old->sql_query_limit( $_sql, $_sql_limit,$_sql_offset,$_cache_ttl );
	$_result = $DB_SECURE->query($q, [(int)$_id], "i");
	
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
 * Gets info_carrier
 * 
 * @param int 
 * @return mixed info | false
 */
function app_get_carrier_by_id($_id=null,$_key='id',$_sql_where='',$_sql_sort='',$_sql_group='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB,$DB_old,$DB_SECURE;
	
	$queryParams = [];
	$queryParamsType = "";
	
	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = '*';
	}
	$_table = array('info_carrier' => 'c');
	$_join = $_join = array();
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;

	#default where clause
	if (!empty($_id )) {
		$_where = 'carrier_id = ?';
		$queryParams[] = (int)$_id;
		$queryParamsType .= "i";
	}
	
	#default sort
	if ($_sql_sort=='') {
		$_sql_sort = 'carrier_id';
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

	$_result = $DB_SECURE->query($q, $queryParams, $queryParamsType);
	
	while ( $_row = $_result->findOne() ):
		if ($_key=='id') {
			$_key_str = $_row['carrier_id'];
		}
		else {
			$_key_str = strtolower($_row['carrier_name']);
		}
		$_data[$_key_str] = $_row;
	endwhile;
	
	return $_data;
}
/**
 * Gets info_sim_type
 * 
 * @param int 
 * @return mixed info | false
 */
function app_get_sim_types($_id=null,$_key='id',$_sql_where='',$_sql_sort='',$_sql_group='',$_sql_limit=0,$_sql_offset=0,$_cache_ttl=0, $_fields='' ){
	global $DB,$DB_old,$DB_SECURE;
	
	$queryParams = [];
	$queryParamsType = "";

	$_data = false;
	if( !empty( $_fields ) )
	{
		$_fields = $_fields;
	}else{
		$_fields = '*';
	}
	$_table = array('info_sim_type' => 'st');
	$_join = $_join = array();
	$_cache_ttl = !empty( $_sql_where )?0:$_cache_ttl;

	//default where clause
	if (!empty($_id )) {
		$_where = 'st.sim_type_id = ?';
		$queryParams[] = (int)$_id;
		$queryParamsType .= "i";
	}
	
	//default sort
	if ($_sql_sort=='') {
		$_sql_sort = 'sim_type_name';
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
	$_result = $DB_SECURE->query($q, $queryParams, $queryParamsType);
	
	while ( $_row = $_result->findOne() ):
		if ($_key=='id') {
			$_key_str = $_row['sim_type_id'];
		}
		else {
			$_key_str = strtolower($_row['sim_type_name']);
		}
		$_data[$_key_str] = $_row;
	endwhile;
	
	return $_data;
}
/**
 * return random generated CSRF token
 * @param int 
 * @return string
 */
function create_csrf_token()
{
	#generate new random token
	$token = bin2hex(random_bytes(32));
	
	if (session_status() === PHP_SESSION_NONE) {
		session_start();
	}
	#store token into session
	$_SESSION['csrf_token'] = $token;
	session_write_close();
	return $token;
}
/**
 * return validate CSRF token against session
 * @param int 
 * @return mixed info | false
 */
function validate_csrf_token($token)
{
	return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
/**
 * 
 * @param int User ID
 * @return array user preferences
 */
function app_get_users_preferences($userId){
	global $DB,$DB_old,$DB_SECURE;
	
	$sql = "
		SELECT preferences
		FROM ".TBL_PREFIX."users
		WHERE user_id = ?";

	$_result = $DB_SECURE->query($sql, [(int)$userId], "i");
	
	$row = $_result->findOne();

	$preferences = json_decode($row['preferences'],true);
	$preferences['language'] = empty($preferences['language'])?'en':$preferences['language'];
	return $preferences;
}
?>