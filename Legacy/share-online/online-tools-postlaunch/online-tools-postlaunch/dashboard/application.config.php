<?php
/**
* @version $Id: application.config.php 51 2017-07-20 16:47:45Z x119808 $
* @package AppName
* @subpackage	Constants
* @author	Alexander Guevara
* Constants definitions
*/
/**
*
*/
date_default_timezone_set('Canada/Eastern');
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Defines global path libraries
*/
@define('GLOBAL_PATH','includes/');
/**
* Defines includes path (database configuration, app. contants,app. functions)
*/
@define('INCLUDES_PATH','includes/');
/**
* Defines main javascript includes path
*/
@define('JS_PATH','javascript/');
/**
* Defines database tables prefix
*/
@define('TBL_PREFIX','');
/**
* Javascript server (no trailing slash)
*/
$trustedHost = isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : '';

$trustedHost = strtolower(trim((string)$trustedHost));
$trustedHost = preg_replace('/:\\d+$/', '', $trustedHost);
if (!preg_match('/^[a-z0-9.-]+$/', $trustedHost)) {
  $trustedHost = '';
}

$requestHost = isset($_SERVER['HTTP_HOST']) ? strtolower(trim((string)$_SERVER['HTTP_HOST'])) : '';
$requestHost = preg_replace('/:\\d+$/', '', $requestHost);
if ($requestHost !== '' && !preg_match('/^[a-z0-9.-]+$/', $requestHost)) {
  $requestHost = '';
}

if ($trustedHost === '' && $requestHost !== '') {
  $trustedHost = $requestHost;
}

if ($requestHost !== '' && $trustedHost !== '' && $requestHost !== $trustedHost) {
  header('HTTP/1.1 400 Bad Request');
  exit('Invalid Host header.');
}

if ($trustedHost === '') {
  $trustedHost = 'localhost';
}

/**
 * 
 */
@define('DEBUG_EXTRA',false);
/**
 * 
 */
@define('JSON_DEBUG_INFO',false);
/**
 * 
 */
@define('LANG_CODE','en');
/**
*
*/
@define('MAIL_METHOD_DB','db');
@define('MAIL_METHOD_SMTP','smtp');
@define('MAIL_METHOD_MAIL','mail');
@define('MAIL_METHOD_SENDMAIL','sendmail');
/**
*
*/
@define('_PAGE_MAIN','main');
@define('_PAGE_FORM','form');
/**
* 
*/
@define('_MODULE_CONFIGURATION','configuration');
@define('_MODULE_INDEX','index');
@define('_MODULE_LOGIN','login');
@define('_MODULE_MODULES','modules');
@define('_MODULE_SESSIONS','sessions');
@define('_MODULE_USERS','users');

@define('_MODULE_PUBLIC_','');
require_once dirname(__FILE__) . '/../includes/session.config.php';
/**
* QUERY VARS RESSERVED VALUES
*/
@define('_HTTP_QUERY_VAR_SESSION','SID');
@define('_HTTP_QUERY_VAR_MODULE','module');
@define('_HTTP_QUERY_VAR_ACTION','do');
@define('_HTTP_QUERY_VAR_TASK','task');
@define('_HTTP_QUERY_VAR_SEARCH','dosearch');
@define('_HTTP_QUERY_VAR_SEARCHBOX','search');
@define('_HTTP_QUERY_VAR_PAGE','page');
@define('_HTTP_QUERY_VAR_ID','id');
@define('_HTTP_QUERY_VAR_AJAX','ajax');
@define('_HTTP_QUERY_VAR_ORDER','order');
@define('_HTTP_QUERY_VAR_EXPORT_TYPE','export_type_selected');
@define('_HTTP_QUERY_VAR_EXPORT_MODULE','export_module_selected');
@define('_HTTP_QUERY_VAR_EXPORT_SEARCH','export_search');
@define('_HTTP_QUERY_ACT_MAIN','main');
@define('_HTTP_QUERY_ACT_NEW','new');
@define('_HTTP_QUERY_ACT_EDIT','edit');
@define('_HTTP_QUERY_ACT_SAVE','save');
@define('_HTTP_QUERY_ACT_MOD','modify');
@define('_HTTP_QUERY_ACT_DEL','delete');
@define('_HTTP_QUERY_ACT_BATCH','batch');
@define('_HTTP_QUERY_ACT_VIEW','view');
@define('_HTTP_QUERY_ACT_ADD','add');
@define('_HTTP_QUERY_ACT_DETAILS','details');
@define('_HTTP_QUERY_ACT_PREVIEW','preview');
/**
* Tokens
*/
@define('TOKENS_','');
/**
*
*/
@define('DB_TBL_CONFIGURATION',TBL_PREFIX.'configuration' );
@define('DB_TBL_MODULES_PUBLIC',TBL_PREFIX.'modules_public' );
@define('DB_TBL_USERS',TBL_PREFIX.'users' );
@define('DB_TBL_GROUPS',TBL_PREFIX.'groups' );
@define('DB_TBL_SESSIONS',TBL_PREFIX.'sessions' );
@define('DB_TBL_AUDIT',TBL_PREFIX.'audit' );
?>