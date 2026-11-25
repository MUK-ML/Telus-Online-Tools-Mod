<?php
/**
* @version $Id: application.functions.php 51 2017-07-20 16:47:45Z x119808 $
* @package	AppName
* @subpackage	Local Functions
* @author	Alexander Guevara
* Application specific functions
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
*
*/
function app_get_array_projects($_type='SIMPLE') {
	global $DB_SECURE;
	$_array = array();

	$sqlSELECT = "
			SELECT * 
			FROM " . DB_TBL_PROJECTS . " 
			ORDER BY custom_order
	";

	$result = $DB_SECURE->query($sqlSELECT);
	$_rowset = $result->findAll();

	foreach ($_rowset as $_field) {
			$_array[$_field['project_id']] = $_field['project_name'];
	}

	return $_array;
}

/**
* Gets data for tokens (autocomplete)
* @param string tokens to retrieve [eg users, groups,etc]
* @param string data type [csv,json,array]
*/
function app_get_tokens($tokens, $type='csv'){
	global $DB_SECURE;
	#
	$data = array();
	#
	switch($tokens){
			case(_PUBLIC_TOKENS_):
					$sqlSELECT = "
							SELECT DISTINCT(reported_by) as reporter
							FROM " . DB_TBL_FEATURES . "
							ORDER BY reported_by
					";
					
					$result = $DB_SECURE->query($sqlSELECT);
					$rows = $result->findAll();
					
					foreach ($rows as $_data) {
							$data[] = array($_data['reporter']);
					}
			break;
	}
	# Redefine
	$tokens = '';
	#
	switch($type){
			case('csv'):            
					foreach($data as $info){
							$tokens .= '"' . implode('"*"', $info) . '"*';
					}                
					$_final = explode('*', $tokens);
					$_final = array_unique($_final);            
					$tokens = preg_replace("/,$/", '', implode(',', $_final));
			break;
	}
	return $tokens;
}
/**
 *  Get projects 
 */
function getProjects($type='array'){
	global $DB_SECURE;
	$a = array();
	
	// Total issues per project
	$sqlSELECT1 = "
			SELECT project_id, COUNT(issue_id) AS total 
			FROM issues AS i 
			LEFT JOIN projects AS p ON(i.projects & p.bits) 
			GROUP BY project_id
	";
	
	$result = $DB_SECURE->query($sqlSELECT1);
	$rows = $result->findAll();
	
	$total = [];
	foreach ($rows as $data) {
			$total[$data['project_id']] = $data['total'];
	}
	
	$sqlSELECT2 = "
			SELECT project_id, `name` as project_name, `bits` 
			FROM projects 
			WHERE is_enabled = 1 
			ORDER BY `name`
	";
	
	$result = $DB_SECURE->query($sqlSELECT2);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			$data['total'] = (int)$total[$data['project_id']];
			switch( $type ){
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['project_id']] = $data;
					break;        
			}
	}
	return $a;
}
/**
 *  Get Groups
 */
function getGroups($type='array'){
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
			SELECT group_id, `name` as group_name 
			FROM groups 
			ORDER BY `name`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type){
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['group_id']] = $data;
					break;        
			}
	}
	
	return $a;
}
/**
 *  Get Vendors
 */
function getVendors($type='array'){
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
			SELECT vendor_id, vendor_name 
			FROM vendors 
			ORDER BY `vendor_name`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type){
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['vendor_id']] = $data;
					break;        
			}
	}
	
	return $a;
}
/**
 *  Get Brands
 */
function getBrands($type='array'){
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "SELECT * FROM info_brands ORDER BY custom_order";
	$sqlParams = [];
	$sqlParamsType = "";
	
	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type){
					case('array'):
							$a[] = $data;
							break;
					case('assoc'):
							$a[$data['brand_id']] = $data;
							break;        
			}
	}
	
	return $a;
}
/**
 *  Get Functional Areas 
 */
function getAreas($type='array'){
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
			SELECT area_id, `name` as area_name 
			FROM functional_areas 
			ORDER BY `name`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type){
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['area_id']] = $data;
					break;        
			}
	}
	
	return $a;
}
/**
 *  Get Technologies
 */
function getTechnologies($type='array'){
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
			SELECT technology_id, `name` as technology_name, `default` 
			FROM technologies 
			ORDER BY `technology_order`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type){
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['technology_id']] = $data;
					break;        
			}
	}
	
	return $a;
}
/**
 *  Get Bands
 */
function getBands($type='array'){
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
			SELECT band_id, `name` as band_name, `default` 
			FROM bands 
			ORDER BY `band_order`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type){
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['band_id']] = $data;
					break;        
			}
	}
	
	return $a;
}
/**
 *  Get Carriers
 */
function getCarriers($type='array'){
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
			SELECT carrier_id, `name` as carrier_name, `default` 
			FROM carriers 
			ORDER BY `carrier_order`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type){
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['carrier_id']] = $data;
					break;        
			}
	}
	
	return $a;
}
/**
 *  Get Priorities
 */
function getPriorities($type='array'){
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
			SELECT priority_id, priority_name, `default` 
			FROM priorities 
			ORDER BY `priority_name`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type){
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['project_id']] = $data;
					break;        
			}
	}
	
	return $a;
}
/**
 *  Get Status
 */
function getStatus($type='array'){
	global $DB_SECURE;
	$a = array();
	
	$sqlSELECT = "
			SELECT status_id, status_name, `default` 
			FROM status 
			ORDER BY `status_id`
	";
	
	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();
	
	foreach ($rows as $data) {
			switch($type){
					case('array'):
							$a[] = $data;
					break;
					case('assoc'):
							$a[$data['status_id']] = $data;
					break;        
			}
	}
	
	return $a;
}

/**
* @ignore
* Date related functions
*/
/**
*
*/
function date_to_mysql( $date ){
	if($date===null OR $date=='') return null;
	$date = substr( $date,0,10 );
	if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
		return $date;
	}
	list($day,$month,$year) = explode('/', $date);
	return date('Y-m-d',mktime(0, 0, 0, $month, $day, $year));
	
}
/**
*
*/
function date_from_mysql( $date=null ){
	if($date===null) return '';
	$date = substr( $date,0,10 );
	list($year,$month,$day) = explode('-', $date);
	return date('d/m/Y',mktime(0, 0, 0, $month, $day, $year));
	
}
/**
* Creates keywrods for database text field (fulltext)
*/
function app_create_keywords( $keywords ){
	$_keywords = '';
	foreach( $keywords as $_keyword ){
		if( strlen($_keyword ) >1 ){
			$_keywords .= strtolower( $_keyword ).' ';
		}
	}	
	return trim( $_keywords );
}
/**
* Checks if have to terminate the session
* @return bool True if timeout
*/
function app_check_timeout(){		
	// If we do not have last activity, we assume is the firts attemp
	// so we let him in
	$timeout_result = false;
	if( !$_SESSION['S_LAST_ACTIVITY'] ){
		$timeout_result = false;
	}
	// Does the idle time greater than set up? go out!
	if ( date_time_diff( $_SESSION['S_LAST_ACTIVITY'],time(),'minutes' ) > config_load('session_timeout') ){
		$timeout_result = true;
	}
	return $timeout_result;
}
/*
* change all array strings into utf8 encoding
*/
function utf8ize($d) {
    if (is_array($d)) {
        foreach ($d as $k => $v) {
            $d[$k] = utf8ize($v);
        }
    } else if (is_string ($d)) {
        return utf8_encode($d);
    }
    return $d;
}
/**
 * return random generated CSRF token
 * @param int 
 * @return string
 */
function create_csrf_token()
{
	$token = '';

	# Generate a cryptographically secure token whenever possible.
	if (function_exists('random_bytes')) {
		try {
			$token = bin2hex(random_bytes(32));
		} catch (Exception $e) {
			$token = '';
		}
	}

	if ($token === '' && function_exists('openssl_random_pseudo_bytes')) {
		$bytes = openssl_random_pseudo_bytes(32);
		if ($bytes !== false) {
			$token = bin2hex($bytes);
		}
	}

	if ($token === '') {
		$token = hash('sha256', uniqid((string) mt_rand(), true) . microtime(true));
	}
	
	#store token into session
	$_SESSION['csrf_token'] = $token;

	return $token;
}
/**
 * return validate CSRF token against session
 * @param int 
 * @return mixed info | false
 */
function validate_csrf_token($token)
{
	if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
		return false;
	}

	if (!is_string($token) || $token === '') {
		return false;
	}

	if (function_exists('hash_equals')) {
		return hash_equals($_SESSION['csrf_token'], $token);
	}

	return $_SESSION['csrf_token'] === $token;
}
?>