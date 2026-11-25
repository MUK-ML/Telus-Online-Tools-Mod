<?php
/**
*   $Id: issues-delete.php 10 2010-01-26 21:55:41Z x124246 $
*/
require_once '../includes/functions.php';

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

$vars = http_parse_incoming();    
$isValid = initInternalPage('issues_delete', false);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	setSimpleJsonReturn(false, LANG_GENERAL_NO_PAGE_ACCESS);
}

#do we have matching csrf token?
if (!validate_csrf_token($vars['token'])) {		
	setSimpleJsonReturn(false, "Page token expired.  Please refresh the page and try again.");
	exit();
}

//
if(empty($vars['issue'])){
	setSimpleJsonReturn(false, LANG_GENERAL_NO_ID);    
}
//
if(!$isValid){
	setSimpleJsonReturn(false, LANG_GENERAL_NO_SESSION_AVAILABLE);    
}
//
if($vars['action'] === 'remove'){
	//Check if the user can really delete the issue
	if(!getIssueDeletePermission()){
		setSimpleJsonReturn(false, LANG_ISSUES_ERROR_PERMISSION);
	}
	
	// Get issue status
	$sqlSELECT = "
		SELECT deleted 
		FROM issues 
		WHERE issue_id = ?
	";
	
	$result = $DB_SECURE->query($sqlSELECT, [(int)$vars['issue']], "i");
	$data = $result->findOne();
	$message = ($data['deleted']) ? LANG_ISSUES_ENABLED : LANG_ISSUES_DISABLED;
	
	//
	$sqlUPDATE = "
		UPDATE issues 
		SET deleted = !deleted 
		WHERE issue_id = ?
	";
	
	$result = $DB_SECURE->query($sqlUPDATE, [(int)$vars['issue']], "i");
	
	//
	if($result->getAffectedRows() > 0){
		setSimpleJsonReturn(true, sprintf($message, (int)$vars['issue']));
	} else {
		setSimpleJsonReturn(false, LANG_ISSUES_DELETED_ERROR);
	}
}
exit();
?>