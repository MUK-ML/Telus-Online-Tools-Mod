<?php
/**
* $Id: functions_mail.php 171 2010-08-25 20:59:23Z x124246 $
* Mail sending functions 
*
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Functions
* @subpackage	Mail
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* Sends an email
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @return bool returns true if email was sent
* @param array Contains emails recipients
* @param array Contains email with sender information
* @param string Email subject
* @param string Message or email content
* @param bool Flag for enabling use of a template
* @param array attachments list of attachments to add to the email
*/
function mail_send( $to=array(),$from=array(),$subject,$body,$template=false,$attachments=array() ){

	if( !config_load('mail_enabled') ) return false;
	
	$return = true;

	// Convert recipient to array
	if( !is_array($to) ) $to = array($to);
	
	$priority = config_load('mail_priority');
	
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
	// Add email recipients to BCC
	foreach ($to as $mailAddress){
		$mailAddress = trim($mailAddress);
		//Non TELUS?
		$emailArray = split("@",$mailAddress);
		if( strtolower( $emailArray[1] ) != 'telus.com' && strtolower( $emailArray[1] ) != '@telusmobility.com' ){
			$mail->AddAddress('alexander.guevara@telus.com');
			$mail->AddAddress( config_load('admin_email') );
		}else{
			$mail->AddBCC($mailAddress);
		}
	}
	// Send the email
	if( !$mail->Send() ){
		log_save( 'error','Could not send email',array($mail->ErrorInfo) );
		$return = false;
	}
	$mail->ClearBCCs();
	$mail->ClearAddresses();
	// Log
	log_save( 'debug','Email ' .( ($return)?'Sent':'Not Sent' ) ,array($mail->AddBCC,$subject) );
	unset($mail);	
	return $return;
}
?>