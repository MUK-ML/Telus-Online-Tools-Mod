<?php
/**
* $Id: functions_error_handler.php 4 2010-01-15 16:32:53Z x124246 $
* Error Handler
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version		1.0
* @package		Global
* @subpackage 	Functions
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
	switch ($errno){
		case E_NOTICE:
		case E_WARNING:
			// Check the error reporting level and return if the error level does not match
			// Additionally do not display notices if we suppress them via @
			// If DEBUG is defined the default level is E_ALL
			if (($errno & ((defined('DEBUG') && error_reporting()) ? E_ALL : error_reporting())) == 0){
				return;
			}
			return;
		break;
		case E_USER_ERROR:
			$messageTitle = 'System Message';
			$messageText = htmlspecialchars((string)$messageText, ENT_QUOTES, 'UTF-8');
			$adminEmail = htmlspecialchars((string)config_load('admin_email'), ENT_QUOTES, 'UTF-8');
			$adminName = htmlspecialchars((string)config_load('admin_name'), ENT_QUOTES, 'UTF-8');
			$csrfToken = !empty($_SESSION['csrf_token']) ? htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') : '';
			$labelReturnIndex = '<form action="'.http_site_url().'/index.php" method="post" style="display:inline; margin:0; padding:0;">'
				. '<input type="hidden" name="action" value="logout" />'
				. '<input type="hidden" name="csrf_token" value="'.$csrfToken.'" />'
				. '<button type="submit" style="background:none; border:none; color:#006699; cursor:pointer; font:inherit; padding:0; text-decoration:underline;">Close the Application</button>'
				. '</form>';
			$labelNotify = '<p>Please send a notification to : <a href="mailto:'.$adminEmail.'">'.$adminName.'</a></p>';
			//system_garbage_collection();
			// Some HTML
			echo '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">';
			echo '<html xmlns="http://www.w3.org/1999/xhtml" dir="ltr">';
			echo '<head>';
			echo '<meta http-equiv="content-type" content="text/html; charset=utf-8" />';
			echo '<title>' . $messageTitle . '</title>';
			echo '<style type="text/css">' . "\n" . '<!--' . "\n";
			echo '* { margin: 0; padding: 0; } html { font-size: 100%; height: 100%; margin-bottom: 1px; background-color: #E4EDF0; } body { font-family: "Lucida Grande", Verdana, Helvetica, Arial, sans-serif; color: #536482; background: #E4EDF0; font-size: 62.5%; margin: 0; } ';
			echo 'a:link, a:active, a:visited { color: #006699; text-decoration: none; } a:hover { color: #DD6900; text-decoration: underline; } ';
			echo '#wrap { padding: 0 20px 15px 20px; min-width: 615px; } #page_header { text-align: right; height: 40px; } #page_footer { clear: both; font-size: 1em; text-align: center; } ';
			echo '.panel { margin: 4px 0; background-color: #FFFFFF; border: solid 1px  #A9B8C2; } ';
			echo '#error_page #page_header a { font-weight: bold; line-height: 6em; } #errorpage #content { padding: 10px; } #errorpage #content h1 { line-height: 1.2em; margin-bottom: 0; color: #DF075C; } ';
			echo '#error_page #content div { margin-top: 20px; margin-bottom: 5px; border-bottom: 1px solid #CCCCCC; padding-bottom: 5px; color: #333333; font: bold 1.2em "Lucida Grande", Arial, Helvetica, sans-serif; text-decoration: none; line-height: 120%; text-align: left; } ';
			echo "\n" . '//-->' . "\n";
			echo '</style>';
			echo '</head>';
			echo '<body id="error_page">';
			echo '<div id="wrap">';
			echo '	<div id="page_header">';
			echo '		' . $labelReturnIndex;
			echo '	</div>';
			echo '	<div id="">';
			echo '	<div class="panel">';
			echo '		<div id="content">';
			echo '			<h1>' . $messageTitle . '</h1>';
			echo '			<div>' . $messageText . '</div>';
			echo $labelNotify;
			echo '		</div>';
			echo '	</div>';
			echo '	</div>';
			echo '	<div id="page_footer">';
			echo '		';
			echo '	</div>';
			echo '</div>';
			echo '</body>';
			echo '</html>';
			
			exit;
		break;
		case E_USER_WARNING:
		case E_USER_NOTICE:
			echo 'In E_USER_NOTICE';exit;
		break;
	}	
	// If we notice an error not handled here we pass this back to PHP by returning false
	// This may not work for all php versions
	return false;
?>