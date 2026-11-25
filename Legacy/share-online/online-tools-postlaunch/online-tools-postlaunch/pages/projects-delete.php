<?php
/**
*   $Id: projects-delete.php 21 2011-11-22 19:52:12Z x124246 $
*/
require_once '../includes/functions.php';

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

$vars = http_parse_incoming();    
$isValid = initInternalPage('projects_delete', false);
if (!$isValid || !isAdmin($_SESSION['user_id'])) {
    $return = array(
        'status'  => false,
        'message' => !$isValid ? LANG_GENERAL_NO_SESSION_AVAILABLE : LANG_GENERAL_NO_PAGE_ACCESS
    );
    http_response_code(!$isValid ? 401 : 403);
    echo json_encode($return);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $return = array(
        'status'    => false,
        'message' => LANG_GENERAL_NO_PAGE_ACCESS
    );

    echo json_encode($return);
    exit();
}

#do we have matching csrf token?
if (!validate_csrf_token($vars['token'])) {			
	$return = array(
		'status'    => false,
		'message' => "Page token expired.  Please refresh the page and try again."
    );        

	echo json_encode($return);
	exit();
}

//
if(empty($vars['project'])){
    $return = array(
        'status'    => false,
        'message' => 'The id does not exists'
    );
    echo json_encode($return);
    exit();
}
//
if($vars['action'] === 'enable') {
    $sqlUPDATE = "
        UPDATE projects 
        SET is_enabled = !is_enabled 
        WHERE project_id = ?
    ";
    
    $result = $DB_SECURE->query($sqlUPDATE, [(int)$vars['project']], "i");
    
    if($result->getAffectedRows() > 0){
        $return = array(
            'status'    => true,
            'message' => LANG_DEVICES_STATE_CHANGED,
            'rows' => $result->getAffectedRows()            
        );
    } else {
        $return = array(
            'status'    => false,
            'message' => LANG_DEVICES_ERROR_DISABLED
        );        
    }
} else if($vars['action'] === 'remove'){
    // Check if project has issues
    $sqlSELECT = "
        SELECT project_id, COUNT(issue_id) AS total 
        FROM issues AS i 
        LEFT JOIN projects AS p ON(i.projects & p.bits) 
        WHERE project_id = ? 
        GROUP BY project_id
    ";
    
    $result = $DB_SECURE->query($sqlSELECT, [(int)$vars['project']], "i");
    $data = $result->findOne();
    
    if($data && $data['total'] > 0){
        $return = array(
            'status'    => false,
            'message' => sprintf('Projects has %s issue(s) related, deletion is not possible.', $data['total'])
        );
        echo json_encode($return);
        exit();
    }
    
    //
    $sqlDELETE = "
        DELETE FROM projects 
        WHERE project_id = ?
    ";
    
    $result = $DB_SECURE->query($sqlDELETE, [(int)$vars['project']], "i");
    
    if($result->getAffectedRows() > 0){
        $return = array(
            'status'    => true,
            'message' => LANG_DEVICES_DELETED
        );
    } else {
        $return = array(
            'status'    => false,
            'message' => LANG_DEVICES_DELETED_ERROR
        );        
    }
}
echo json_encode($return);
exit();
?>