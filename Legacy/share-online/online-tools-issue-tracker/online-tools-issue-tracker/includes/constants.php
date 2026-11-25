<?php
/**
* $Id: constants.php 196 2012-06-12 19:23:13Z x124246 $
* @package	IssuesTracker
* @subpackage	Constants
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* Constants definitions (application related)
*/
/**
 * 
 */
//@define(DEBUG_EXTRA,true);
/**
 * 
 */
@define('LANG_CODE','en');
/**
 * 
 */
@define('TBL_CONFIGURATION','configuration');
@define('DB_TBL_CONFIGURATION','configuration');
/**
 * 
 */
@define('HTML_NAV_SEPARATOR','-');
/**
 * 
 */
@define('HTML_WHITE_SPACE','&nbsp;');
/**
 * 
 */
@define('SOFTWARE_VERSION','V1.8.4');
/**#@+
* Reports Constants
*/
/**
 * 
 */
@define('_SQL_STRING','_sql');
@define('_ARRAY','_array');
@define('_IMAGE_LIB_CD','_cd');#chart director
/**
*
*/
@define('_MOBILE','mobile');
/**
*
*/
@define('_PROFILE_STANDARD',0);
@define('_PROFILE_TIP',1);
/**
*
*/
@define('_STATUS_OPEN','open');
/**
*
*/
@define('_EXPORT_FILL_NONE','none');
@define('_EXPORT_FILL_ROW','row');
@define('_EXPORT_FILL_COLUMN','column');
/**
*
*/
@define('_MODULE_EXPORT','export');
@define('_MODULE_TIP','tip');
/**
*
*/
@define('_NOTIFICATION_ADMIN',1);
@define('_NOTIFICATION_ISSUE',2);
/**
* Session storage configuration.
* SESSION_STORAGE_DRIVER supports: database | files
*/
@define('SESSION_STORAGE_DRIVER','database');
@define('SESSION_STORAGE_TABLE','php_session_store');
@define('SESSION_STORAGE_TTL',7200);
?>