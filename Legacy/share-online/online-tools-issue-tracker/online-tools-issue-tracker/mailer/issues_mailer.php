<?php

use PHPMailer\PHPMailer\PHPMailer;

use PHPMailer\PHPMailer\Exception;

require 'php_libraries/PHPMailer/src/Exception.php';

require 'php_libraries/PHPMailer/src/PHPMailer.php';

require 'php_libraries/PHPMailer/src/SMTP.php';



#try to fetch mail from wdcdc.com
$url = 'http://127.0.0.1:8080/issues/mailer/';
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
	
	foreach( $results['content'] as $emailId => $emails ){
		$to = ($emails['mail_to']==''?array():explode(';',$emails['mail_to']));
		$from = explode(';',$emails['mail_from']);
		
		//remove all empty slots in the arrays
		//remove space
		//remove duplicates
		$to = array_unique(array_map('trim',array_map('stripslashes',array_filter((array)$to))));
		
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

		// Add email recipients to TO
		foreach ($to as $mailAddress){
			$mailAddress = trim($mailAddress);
			if (filter_var($mailAddress,FILTER_VALIDATE_EMAIL)) {
				$mail->AddAddress($mailAddress);
			}
		}		
		
		# Some smtp will trigger security policy violation if we put external user emails as the 'sender', as the email was send by a different domain smtp.  Therefore, we put 'from' account as the "reply-to" instead
		$mail->AddReplyTo($from[0],(isset($from[1])?$from[1]:''));
		#always from "online_project_charter@telus.com" 
		$mail->From     = 'online_project_charter@telus.com';
		$mail->FromName = (isset($from[1])?$from[1]:'');
		$mail->Subject	= $emails['mail_subject'];
		$mail->msgHTML(wordwrap($emails['mail_body']));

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