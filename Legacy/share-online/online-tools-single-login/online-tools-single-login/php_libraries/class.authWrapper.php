<?php
require_once('class.sso.php');
  class AuthWrapper {
        private $userEmail;
        private $access_token;
        private $refresh_token;
        private $isSSo;
        private $expires_at;

        public function __construct() {
        $this->userEmail = $_SESSION['SSO_USER_EMAIL'] ?? null;
        $this->access_token = $_SESSION['SSO_ACCESS_TOKEN'] ?? null;
        $this->refresh_token = $_SESSION["SSO_REFRESH_TOKEN"] ?? null;
        $this->isSSo = $_SESSION['IS_SSO'] ?? false;
        $this->expires_at = $_SESSION['TOKEN_EXP'] ?? 0;
        }

        public function setSSOSession($tokenData){
            if (isset($tokenData)) {
                $_SESSION["SSO_USER_EMAIL"] = $tokenData['email'];
                $_SESSION["IS_SSO"] = true;
                $_SESSION["TOKEN_EXP"] = $tokenData['exp'];
              }else{
                $_SESSION["SSO_USER_EMAIL"] = '';
                $_SESSION["IS_SSO"] = false;
                $_SESSION["TOKEN_EXP"] = '';
              }
        }
        public function setSSOToken($token, $refreshToken){
            $_SESSION["SSO_ACCESS_TOKEN"] = $token;
            $_SESSION["SSO_REFRESH_TOKEN"] = $refreshToken;
        }

        public function validateSSOSession(){
            $accessToken = $_SESSION['SSO_ACCESS_TOKEN'] ?? $this->access_token;
            $refreshToken = $_SESSION['SSO_REFRESH_TOKEN'] ?? $this->refresh_token;
            $expiresAt = (int)($_SESSION['TOKEN_EXP'] ?? $this->expires_at);

            if (!empty($refreshToken) && $expiresAt < time()) {
                $sso = new SSO();
                $sso->regenerateToken($refreshToken);

                // Reload session values after refresh attempt.
                $accessToken = $_SESSION['SSO_ACCESS_TOKEN'] ?? null;
                $expiresAt = (int)($_SESSION['TOKEN_EXP'] ?? 0);
            }

            return !empty($accessToken) && $expiresAt > time();
        }

        public function destroySSOSessionOnTokenExpire(){
            if ($this->expires_at < time()) {
                session_destroy();
            }
            exit;
        }
    }
  ?>
