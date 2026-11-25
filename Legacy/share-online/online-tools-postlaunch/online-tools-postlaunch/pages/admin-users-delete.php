<?php
/**
*   @version $Id: admin-users-delete.php 4 2010-01-15 16:32:53Z x124246 $
*/
require_once '../includes/functions.php';

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

$vars = http_parse_incoming();
$isValid = initInternalPage('ad_users_delete', false);
if (!$isValid) {
    setSimpleJsonReturn(false, LANG_GENERAL_NO_SESSION_AVAILABLE);
}
if (!isAdmin($_SESSION['user_id'])) {
    setSimpleJsonReturn(false, LANG_GENERAL_NO_PAGE_ACCESS);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setSimpleJsonReturn(false, LANG_GENERAL_NO_PAGE_ACCESS);
}

#do we have matching csrf token?
if (!validate_csrf_token($vars['token'])) {			
	setSimpleJsonReturn(false, "Page token expired.  Please refresh the page and try again.");

	echo json_encode($return);
	exit();
}

//
if (empty($vars['user'])) {
    setSimpleJsonReturn(false, LANG_GENERAL_NO_ID);
}
// Enable/disable as user
if ($vars['action'] === 'enable') {
    $sqlUPDATE = "
        UPDATE users 
        SET enabled = !enabled 
        WHERE user_id = ?
    ";
    
    $result = $DB_SECURE->query($sqlUPDATE, [(int)$vars['user']], "i");
    
    if ($result->getAffectedRows() > 0) {
        setSimpleJsonReturn(true, LANG_USERS_STATE_CHANGED);
    } else {
        setSimpleJsonReturn(false, LANG_USERS_ERROR_DISABLED);
    }
} else if ($vars['action'] === 'remove') {
    // Check if user has issues
    $sqlSELECT = "
        SELECT COUNT(issue_id) AS total 
        FROM issues AS i 
        WHERE user_id = ?
    ";
    
    $result = $DB_SECURE->query($sqlSELECT, [(int)$vars['user']], "i");
    $data = $result->findOne();
    
    if ($data['total'] > 0) {
        setSimpleJsonReturn(false, sprintf(LANG_USERS_ERROR_ISSUES, $data['total']));
    }
    
    //
    $sqlDELETE = "
        DELETE FROM users 
        WHERE user_id = ?
    ";
    
    $result = $DB_SECURE->query($sqlDELETE, [(int)$vars['user']], "i");
    
    if ($result->getAffectedRows() > 0) {
        setSimpleJsonReturn(true, LANG_USERS_DELETED);
    } else {
        setSimpleJsonReturn(false, LANG_USERS_ERROR_DELETED);
    }
}
exit();
?>