<?php

// Auth: require an active application session (user must be logged in)
if (!empty($_COOKIE['TESTLINE_INVENTORY_APPDEV_PUBLIC'])) {
	$_mailerSessionCookieName = 'TESTLINE_INVENTORY_APPDEV_PUBLIC';
} else {
	http_response_code(403);
	echo date('d/m/Y h:i:s a').': Unauthorized. You must be logged in to trigger the mailer.'."\n";
	exit();
}

// Bootstrap the DB-backed session handler to match the main application setup
define('_RUN', 1);
require_once '../application.dbconfig.php';
require_once '../php_libraries/class.session_database.php';

$_mailerSessionDB = new mysqli(
	$dbconfig['server'],
	$dbconfig['username'],
	$dbconfig['password'],
	$dbconfig['database'],
	(int)$dbconfig['port']
);
if (!$_mailerSessionDB->connect_error) {
	$_mailerSessionHandler = new Session_Database($_mailerSessionDB, 'php_session_store', 7200);
	session_set_save_handler($_mailerSessionHandler, true);
}
session_name($_mailerSessionCookieName);
session_start();

if (empty($_SESSION['U_USER_ID'])) {
	http_response_code(403);
	echo date('d/m/Y h:i:s a').': Unauthorized. You must be logged in to trigger the mailer.'."\n";
	exit();
}
unset($_mailerSessionDB, $_mailerSessionHandler, $_mailerSessionCookieName);

use PHPMailer\PHPMailer\PHPMailer;

use PHPMailer\PHPMailer\Exception;

require 'php_libraries/PHPMailer/src/Exception.php';

require 'php_libraries/PHPMailer/src/PHPMailer.php';

require 'php_libraries/PHPMailer/src/SMTP.php';



#try to fetch mail from wdcdc.com
// Use 127.0.0.1:8080 (Apache's internal port) so the request stays within the container and passes the localhost-only restriction on webservice/
$url = 'http://127.0.0.1:8080/testline_inventory/mailer/';
//$url = 'http://host.docker.internal:8094/testline_inventory/mailer/'; // for local docker testing only
$contents = file_get_contents($url.'webservice/mail.php?type=retrieve');
if (!$contents){
	echo date('d/m/Y h:i:s a').': The connection to the server is not possible, please contact the administrator ('.$url.')'."\n";
	exit;
}
$contents = utf8_encode($contents);
$results = json_decode($contents,true);
	
if( isset($results['content']) AND @is_array( $results['content'] )){
	//Create a new PHPMailer instance
	$mail = new PHPMailer;
	//Tell PHPMailer to use SMTP
	$mail->isSMTP();
	//Enable SMTP debugging
	// 0 = off (for production use)
	// 1 = client messages
	// 2 = client and server messages
	$mail->SMTPDebug = 0;
	//Ask for HTML-friendly debug output
	$mail->Debugoutput = 'html';
	//Set the hostname of the mail server
	$mail->Host = "email-smtp.us-east-1.amazonaws.com";
	//Set the SMTP port number - likely to be 25, 465 or 587
	$mail->Port = 587;
	//Whether to use SMTP authentication
	$mail->SMTPAuth = true;
	$mail->SMTPSecure = 'tls';
	//Username to use for SMTP authentication
	//$mail->Username = "-- Put Username --";
	$mail->Username = "SES_ACCESS_KEY";
	//Password to use for SMTP authentication
	//$mail->Password = "-- Put SMTP Password--";
	$mail->Password = "SES_SECRET_KEY";

	//Set who the message is to be sent from
	//$mail->setFrom('noreply@wdcdc.com', 'SES');
	//Set an alternative reply-to address
	//$mail->addReplyTo('replyto@example.com', 'First Last');
	//Set who the message is to be sent to
	//Set the subject line
	//$mail->Subject = 'PHPMailer SMTP test';
	//Read an HTML message body from an external file, convert referenced images to embedded,
	//convert HTML into a basic plain-text alternative body
	//$mail->msgHTML("This is the testing email for smtp");
	//Replace the plain text body with one created manually
	//$mail->AltBody = 'This is a plain-text message body';
	//Attach an image file
	//$mail->addAttachment('images/phpmailer_mini.png');
	
	
	
	foreach( $results['content'] as $emailId => $emails ){
		$to = ($emails['mail_to']==''?array():explode(';',$emails['mail_to']));
		$cc = ($emails['mail_cc']==''?array():explode(';',$emails['mail_cc']));
		$bcc = ($emails['mail_bcc']==''?array():explode(';',$emails['mail_bcc']));
		$from = explode(';',$emails['mail_from']);
		
		//remove all empty slots in the arrays
		//remove space
		//remove duplicates
		$to = array_unique(array_map('trim',array_map('stripslashes',array_filter((array)$to))));
		$cc = array_unique(array_map('trim',array_map('stripslashes',array_filter((array)$cc))));
		$bcc = array_unique(array_map('trim',array_map('stripslashes',array_filter((array)$bcc))));
		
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
		foreach ($to as $mailAddress){
			$mailAddress = trim($mailAddress);
			if (filter_var($mailAddress,FILTER_VALIDATE_EMAIL)) {
				$mail->AddAddress($mailAddress);
			}
		}	
		// Add email recipients to CC
		foreach ($cc as $mailAddress){
			$mailAddress = trim($mailAddress);
			if (filter_var($mailAddress,FILTER_VALIDATE_EMAIL)) {
				$mail->AddCC($mailAddress);
			}
		}
		// Add email recipients to BCC
		foreach ($bcc as $mailAddress){
			$mailAddress = trim($mailAddress);
			if (filter_var($mailAddress,FILTER_VALIDATE_EMAIL)) {
				$mail->AddBCC($mailAddress);
			}
		}
		
		# Some smtp will trigger security policy violation if we put external user emails as the 'sender', as the email was send by a different domain smtp.  Therefore, we put 'from' account as the "reply-to" instead
		$mail->AddReplyTo($from[0],(isset($from[1])?$from[1]:''));
		#always from "noreply@telus.com" and "Online Project Charter"
		$mail->From     = 'online_project_charter@telus.com';
		$mail->FromName = (isset($from[1])?$from[1]:'');
		$mail->Subject	= $emails['mail_subject'];
		$mail->msgHTML(wordwrap($emails['mail_body']));

		// Send the email
		if( !$mail->Send() ){
			echo date('d/m/Y h:i:s a').' - mail_id='.$emailId.'::'.$mail->ErrorInfo."\n";
			echo "Will mark this job as failed (mail_sent=2) and move on to next job";
			
			// Send acknowledgment
			$path = 'webservice/mail.php?type=failed&ids='.$emailId;
			$contents = @file_get_contents($url.$path);
			$results = json_decode($contents,true);
			echo '<br/>'.date('d/m/Y h:i:s a').'::'.$results['message'].'<br/>';
		}else{
			// Send acknowledgment
			$path = 'webservice/mail.php?type=sent&ids='.$emailId;
			$contents = @file_get_contents($url.$path);
			$results = json_decode($contents,true);
			echo '<br/>'.date('d/m/Y h:i:s a').'::'.$results['message'].'<br/>';
		}
		$mail->clearCCs();
		$mail->clearBCCs();	
		$mail->clearAddresses();
		$mail->clearReplyTos();
	}
/*
//send the message, check for errors
if (!$mail->send()) {
    echo "Mailer Error: " . $mail->ErrorInfo;
} else {
    echo "Message sent!";
}
*/

}else{
	echo date('d/m/Y h:i:s a').'::No Messages'."\n";
}
exit();

?>