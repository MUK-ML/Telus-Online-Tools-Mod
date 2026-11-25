<?php
  define( '_RUN', 1 );
  require_once('../application.dbconfig.php');
  require_once('../php_libraries/class.session_database.php');
  $DB_SESSION = new mysqli(
    $dbconfig['server'], $dbconfig['username'],
    $dbconfig['password'], $dbconfig['database'],
    (int)$dbconfig['port']
  );
  if (!$DB_SESSION->connect_error) {
    $sessionHandler = new Session_Database($DB_SESSION, 'php_session_store', 7200);
    session_set_save_handler($sessionHandler, true);
  }
  unset($dbconfig);
  session_start();
  
  require_once('../php_libraries/class.authWrapper.php');
  require_once('../php_libraries/class.sso.php');

  if(!isset($_GET['code']) ) {
    header('Location: ' . $_SERVER['HOME_URL']);
    exit;
  }

  $code = $_GET['code'];
  $sso = new SSO();
  $authWrapper = new AuthWrapper();
  $accessTokenPayload = $sso->getAccessToken($code);

  // $userEmail = $accessTokenPayload['email'];
  $authWrapper->setSSOSession($accessTokenPayload);
  header('Location: '. $_SERVER['HOME_URL'] .'?module=login&do=sso_login');
?>
