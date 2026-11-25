<?php
/**
* @version $Id: application.config.php 206 2015-08-27 15:06:18Z x119808 $
* @package Inventory V2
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
// this hack is for local development and won't affect Non-Prod or Prod flow
$host = $_SERVER['HTTP_HOST'];
if (strpos($host, '/pc') !== 0) {
  $host = $host. '/pc';
}
@define('EXTERNAL_JS_SERVER_URL','https://'.$host.'/js_apis');
/**
 * 
 */
@define('DEBUG_EXTRA',true);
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
@define('_MODULE_ACCOUNT','account');
@define('_MODULE_ADMINISTRATION','administration');
@define('_MODULE_AUDIT','audit');
@define('_MODULE_CACHE','cache');
@define('_MODULE_CONFIGURATION','configuration');
@define('_MODULE_DATABASE','database');
@define('_MODULE_EXPORT','export');
@define('_MODULE_FOLDERS','folders');
@define('_MODULE_FOLDERS_ADD','folders_add');
@define('_MODULE_FOLDERS_VIEW','folders_view');
@define('_MODULE_FOLDERS_UPLOAD','folders_upload');
@define('_MODULE_GROUPS','groups');
@define('_MODULE_IMPORT','import');
@define('_MODULE_INDEX','index');
@define('_MODULE_LANGUAGES','languages');
@define('_MODULE_LOGIN','login');
@define('_MODULE_MESSAGES','messages');
@define('_MODULE_MESSAGES_NOTIFICATIONS','messages_notifications');
@define('_MODULE_MODULES','modules');
@define('_MODULE_NOTIF','notifications');
@define('_MODULE_PASSWORDS','passwords');
@define('_MODULE_PROJECTS','projects');
@define('_MODULE_TEMPLATES','templates');
@define('_MODULE_SESSIONS','sessions');
@define('_MODULE_USERS','users');
/**
* QUERY VARS RESSERVED VALUES
*/
@define('_Q_VAR_SESSION','SID');
@define('_Q_VAR_MODULE','module');
@define('_Q_VAR_ACTION','do');
@define('_Q_VAR_TASK','task');
@define('_Q_VAR_SEARCH','dosearch');
@define('_Q_VAR_SEARCHBOX','search');
@define('_Q_VAR_PAGE','page');
@define('_Q_VAR_ID','id');
@define('_Q_VAR_AJAX','ajax');
@define('_Q_VAR_ORDER','order');
@define('_Q_ACT_MAIN','main');
@define('_Q_ACT_NEW','new');
@define('_Q_ACT_EDIT','edit');
@define('_Q_ACT_SAVE','save');
@define('_Q_ACT_MOD','modify');
@define('_Q_ACT_DEL','delete');
@define('_Q_ACT_BATCH','batch');
@define('_Q_ACT_VIEW','view');
@define('_Q_VAR_EXPORT','export');
@define('_Q_VAR_EXPORT_TYPE','export_type');
@define('_Q_VAR_EXPORT_MODULE','export_module');
/**
* Session storage configuration.
* SESSION_STORAGE_DRIVER supports: database | files
*/
@define('SESSION_STORAGE_DRIVER','database');
@define('SESSION_STORAGE_TABLE','php_session_store');
@define('SESSION_STORAGE_TTL',7200);
/**
* Tokens
*/
@define('TOKENS_USERS','users');
@define('TOKENS_GROUPS','groups');
@define('TOKENS_AUDIT','audit');
/**
*
*/
@define('DB_TBL_AUDIT',TBL_PREFIX.'audit' );
@define('DB_TBL_AUDIT_HISTORY',TBL_PREFIX.'audit_history' );
@define('DB_TBL_ATTACHMENTS',TBL_PREFIX.'attachments' );
@define('DB_TBL_ATTACHMENTS_TEMP',TBL_PREFIX.'attachments_temp' );
@define('DB_TBL_CONFIGURATION',TBL_PREFIX.'configuration' );
@define('DB_TBL_GROUPS',TBL_PREFIX.'groups' );
@define('DB_TBL_GROUPS_MODULES',TBL_PREFIX.'groups_modules' );
@define('DB_TBL_LANGUAGES',TBL_PREFIX.'languages' );
@define('DB_TBL_MAILS',TBL_PREFIX.'mails' );
@define('DB_TBL_MODULES',TBL_PREFIX.'modules' );
@define('DB_TBL_MODULES_PUBLIC',TBL_PREFIX.'modules_public' );
@define('DB_TBL_SESSIONS',TBL_PREFIX.'sessions' );
@define('DB_TBL_USERS',TBL_PREFIX.'users' );
@define('DB_TBL_USERS_PASS_RECOVER',TBL_PREFIX.'users_password_recover' );
@define('DB_TBL_USERS_REFERENCES',TBL_PREFIX.'users_references' );
@define('DB_TBL_VENDORS',TBL_PREFIX.'info_vendors' );
/**
*
*/
@define('_FOLDERS_SEARCH_DIRS','DIRS' );
@define('_FOLDERS_SEARCH_FILE','FILES' );
@define('_FOLDERS_SEARCH_FULL','FULL' );
/**
*
*/
@define('_ZIP_FOLDER','folder' );
@define('_ZIP_FILE','file' );
/**
*
*/
@define('_REF_INVENTORY_SPECIAL','INVENTORY' );
/**
*
*/
@define('_MESSAGE_METHOD_INTERNAL',1 );
@define('_MESSAGE_METHOD_MAIL',2 );
@define('_MESSAGE_METHOD_SMS',3 );
?>