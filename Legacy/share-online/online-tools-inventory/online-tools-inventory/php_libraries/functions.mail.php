<?php
/**
* @vesion $Id$
* @package Functions
* @subpackage	Mail
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* Mail sending functions 
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Sends an email
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @return bool returns true if email was sent
* @param array Contains emails recipients
* @param array Contains email with sender information
* @param string Email subject
* @param string Message or email content
* @param bool Flag for enabling use of a template
* @param array attachments list of attachments to add to the email
*/
function mail_send( $to=array(),$from=array(),$subject,$body,$template=false,$attachments=array() ){

	if ( !config_load('mail_enabled') ) return false;
	
	$return = true;

	// Convert recipient to array
	if ( !is_array($to) ) 
		$to = array($to);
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
	#Add email recipients to BCC
	foreach ( $to as $mailAddress ){
		$mail->AddBCC( $mailAddress );
	}
	// Send the email
	$return = true;
	if( !$mail->Send() ){
		log_save( 'error','Could not send email',array($mail->ErrorInfo) );
		$return = false;
		debug_screen($mail->ErrorInfo);
	}	
	$mail->ClearBCCs();		
	// Log
	log_save( 'debug','Email ' .( ($return)?'Sent':'Not Sent' ) ,array($mail->AddBCC,$subject) );
	unset($mail);	
	return $return;
}

function mail_insert_db( $from,$to,$subject,$body ){
	global $DB_SECURE;

	$mail_from    = implode(';', $from);
	$mail_to      = $to;
	$mail_subject = utf8_decode($subject);
	$mail_body    = utf8_decode($body);
	$mail_date    = time();
	$mail_sent    = (trim($to) === '' || empty($to)) ? 2 : 0;

	$DB_SECURE->query(
		"INSERT INTO ".DB_TBL_MAILS." (mail_from, mail_to, mail_subject, mail_body, mail_date, mail_sent) VALUES (?, ?, ?, ?, ?, ?)",
		[$mail_from, $mail_to, $mail_subject, $mail_body, $mail_date, $mail_sent],
		"ssssii"
	);

	return;
}

/**
*
*
*/
function mail_prepare ( $_template, $_keys, $_values, $_to=null, $_from=null, $_lang='es', $_preview=false )
{
	$_use_template = false;
	#Set TO addresses
	if( empty( $_to ) || $_to == null )
	{
		$_to = array( config_load('admin_email') );
	}
	#Set FROM address
	if( empty( $_from ) || $_from == null )
	{
		$_from = array(
			'mail' => config_load('mail_from'),
			'name' => config_load('site_application_name'),
		);
	}
	#Set language
	if( empty( $_lang ) || $_lang == null )
	{
		$_lang = 'en';
	}
	#Set template usage
	if( !empty( $_template ) || !$_template == null )
	{
		$_use_template = true;
	}
	# Create the email content based on template
	$_content = str_replace( $_keys, $_values, file_load_email_template( $_template, $_lang ) );	
	#Filter emails (make them unique)
		
	#
	return array( array_filter( $_to ), $_from, $_content, $_use_template );
}
?>