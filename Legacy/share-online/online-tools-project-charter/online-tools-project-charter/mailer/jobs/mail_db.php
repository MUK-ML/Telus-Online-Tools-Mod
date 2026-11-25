<?php
/**
*	$Id: mail_db.php 129 2009-11-19 17:57:06Z x124246 $
* Mail job service
*
* This file sends emails from the mail server. It gets the emails in the datbase using a webservice like file in the production server and receives the information in json variables, parses them and exuecute the functions for sending emails.
* By default, this fil uses PHP Mailer as Mail Transport
*
* @version		1.6 (2015-01-12)
* @package		Project Charter Database
* @subpackage	Jobs
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
@error_reporting(E_NOTICE);
@define(WEBSERVICE_MAIL_URL,'http://localhost/pc/mailer/');
require_once 'class.phpmailer.php';
/**
* Vars
*/
$sentIds = array();
$priority = 3;
$method ='smtp';
$host = 'onmsg.tsl.telus.com';
$host_alternate = 'onmsg.tsl.telus.com';
$port ='25';
$url = WEBSERVICE_MAIL_URL;
$contents = file_get_contents($url.'webservice/mail.php?type=retrieve');
if (!$contents){
	echo date('d/m/Y h:i:s a').': The connection to the server is not possible, please contact the administrator ('.$url.')'."\n";
	exit;
}
$contents = utf8_encode($contents);
$results = json_decode($contents,true);
//
$mail = new PHPMailer();
$mail->Priority 	= (empty($priority))?3:$priority;
$mail->Mailer   	= $method;
$mail->Host     	= $host;
$mail->Port				= $port;
//$mail->Username	= 'noreply@telus.com';
//$mail->Password	= 'secret';
$mail->IsHTML(true);
//$mail->SMTPDebug = 2;
//$mail->SMTPSecure	= 'tls';
//$mail->SMTPAuth	= 1;
//$mail->Sender 		= config_load('mail_from');
if( @is_array( $results['content'] )){
	foreach( $results['content'] as $emailId => $emails ){
		$to = ($emails['mail_to']==''?array():explode(';',$emails['mail_to']));
		$cc = ($emails['mail_cc']==''?array():explode(';',$emails['mail_cc']));
		$bcc = ($emails['mail_bcc']==''?array():explode(';',$emails['mail_bcc']));
		$from = explode(';',$emails['mail_from']);
		
		//remove all empty slots in the arrays
		//remove space
		//remove duplicates
		$to = array_unique(array_map('trim',array_map('stripslashes',array_filter($to))));
		$cc = array_unique(array_map('trim',array_map('stripslashes',array_filter($cc))));
		$bcc = array_unique(array_map('trim',array_map('stripslashes',array_filter($bcc))));
		
		//remove all slashes (magic quote fix)
		//remove name and angle bracket copy and pasted from outlook xxx xxx < xxx@telus.com >
		foreach($to AS $_key => $_email) {
			$openBracketPos = false;
			$closedBracketPos = false;
			$_fixedEmail = $_email;
			
			# look for <
			$openBracketPos = strpos($_email,"<");
			
			if ($openBracketPos) {
				$_fixedEmail = substr($_fixedEmail,$openBracketPos+1);
				$closedBracketPos = strpos($_fixedEmail,">");
				if ($closedBracketPos) {
					$_fixedEmail = substr($_fixedEmail,0,$closedBracketPos);
				}
			}
			$to[$_key] = str_replace("\\","",$_fixedEmail);
		}
		
		foreach($cc AS $_key => $_email) {
			$openBracketPos = false;
			$closedBracketPos = false;
			$_fixedEmail = $_email;
			
			# look for <
			$openBracketPos = strpos($_email,"<");
			
			if ($openBracketPos) {
				$_fixedEmail = substr($_fixedEmail,$openBracketPos+1);
				$closedBracketPos = strpos($_fixedEmail,">");
				if ($closedBracketPos) {
					$_fixedEmail = substr($_fixedEmail,0,$closedBracketPos);
				}
			}
			
			$cc[$_key] = str_replace("\\","",$_fixedEmail);
		}
		
		foreach($bcc AS $_key => $_email) {
			$openBracketPos = false;
			$closedBracketPos = false;
			$_fixedEmail = $_email;
			
			# look for <
			$openBracketPos = strpos($_email,"<");
			
			if ($openBracketPos) {
				$_fixedEmail = substr($_fixedEmail,$openBracketPos+1);
				$closedBracketPos = strpos($_fixedEmail,">");
				if ($closedBracketPos) {
					$_fixedEmail = substr($_fixedEmail,0,$closedBracketPos);
				}
			}
			
			$bcc[$_key] = str_replace("\\","",$_fixedEmail);
		}		

		// Add email recipients to TO
		$use_alternate_host = false;
		$mail->Host = $host;
		foreach ($to as $mailAddress){
			$mailAddress = trim($mailAddress);
			if (filter_var($mailAddress,FILTER_VALIDATE_EMAIL)) {
				//Non TELUS?
				$emailArray = split("@",$mailAddress);
				if (!$use_alternate_host) {
					if( strtolower( $emailArray[1] ) != 'telus.com' && strtolower( $emailArray[1] ) != 'telusmobility.com' ){
						#Change host
						$use_alternate_host = true;
						$mail->Host = $host_alternate;
						
					}
				}
				$mail->AddAddress($mailAddress);
			}
		}	
		// Add email recipients to CC
		foreach ($cc as $mailAddress){
			$mailAddress = trim($mailAddress);
			if (filter_var($mailAddress,FILTER_VALIDATE_EMAIL)) {
				//Non TELUS?
				$emailArray = split("@",$mailAddress);
				if (!$use_alternate_host) {
					if( strtolower( $emailArray[1] ) != 'telus.com' && strtolower( $emailArray[1] ) != 'telusmobility.com' ){
						#Change host
						$use_alternate_host = true;
						$mail->Host = $host_alternate;
						
					}
				}
				$mail->AddCC($mailAddress);
			}
		}
		// Add email recipients to BCC
		foreach ($bcc as $mailAddress){
			$mailAddress = trim($mailAddress);
			if (filter_var($mailAddress,FILTER_VALIDATE_EMAIL)) {
				//Non TELUS?
				$emailArray = split("@",$mailAddress);
				if (!$use_alternate_host) {
					if( strtolower( $emailArray[1] ) != 'telus.com' && strtolower( $emailArray[1] ) != 'telusmobility.com' ){
						#Change host
						$use_alternate_host = true;
						$mail->Host = $host_alternate;
						
					}
				}
				$mail->AddBCC($mailAddress);
			}
		}
		# Some smtp will trigger security policy violation if we put external user emails as the 'sender', as the email was send by a different domain smtp.  Therefore, we put 'from' account as the "reply-to" instead
		$mail->AddReplyTo($from[0],(isset($from[1])?$from[1]:''));
		#always from "noreply@telus.com" and "Online Project Charter"
		$mail->From     = 'noreply@wdcdc.com';
		$mail->FromName = 'Online Project Charter';
		$mail->Subject	= $emails['mail_subject'];
		$mail->Body    = wordwrap($emails['mail_body']);
		$mail->AltBody = '';
		// Send the email
		if( !$mail->Send() ){
			echo date('d/m/Y h:i:s a').'::'.$mail->ErrorInfo."\n";
			echo "Will disconnect and quit all mailing job now.  Will continue to send remaining emails on next cron job interval.";
			//break loop and stop sending emails
			return false;
		}else{
			// Send acknowledgment
			$path = 'webservice/mail.php?type=sent&ids='.$emailId;
			$contents = @file_get_contents($url.$path);
			$results = json_decode($contents,true);
			echo '<br/>'.date('d/m/Y h:i:s a').'::'.$results['message'].'<br/>';
		}
		$mail->ClearCCs();
		$mail->ClearBCCs();	
		$mail->ClearAddresses();
		$mail->ClearReplyTos();
	}	
}else{
	echo date('d/m/Y h:i:s a').'::No Messages'."\n";
}
exit();
?>