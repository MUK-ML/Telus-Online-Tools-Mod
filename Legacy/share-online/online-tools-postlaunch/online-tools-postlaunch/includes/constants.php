<?php
@define('TBL_PREFIX','');
@define('_SYSTEM_FOLDER_SET',1);
@define('_USER_FOLDER_SET',2);
@define('_FULL_FOLDER_SET',3);

@define('DB_TBL_USERS',TBL_PREFIX.'users');
@define('DB_TBL_GROUPS',TBL_PREFIX.'groups');
@define('DB_TBL_SESSIONS',TBL_PREFIX.'sessions');

require_once dirname(__FILE__) . '/session.config.php';
?>