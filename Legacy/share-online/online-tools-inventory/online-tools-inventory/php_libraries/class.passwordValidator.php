<?php
   class PasswordValidator {
      private $db;
      private $userId;
      private $fullName;

      public function __construct($userId, $fullName) {
         global $DB_SL_SECURE;
         $this->db = $DB_SL_SECURE;
         $this->userId = $userId;
         $this->fullName = $fullName;
      }

      public function validatePassword($password) {
         $fullName_array = explode(" ", strtolower($this->fullName));

         $policyList = [
            'policy_min_length' => false,
            'policy_character_type' => false,
            'policy_personal_data' => false,
            'policy_consecutive_characters' => false,
            'policy_recent_5_password' => false,
            'policy_dictionary_word' => false
         ];

         // Minimum length
         $policyList['policy_min_length'] = strlen($password) >= 8;

         // Character types
         $policyList['policy_character_type'] = boolval(preg_match('/(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[\W_])/', $password));

         // Check if it contains username, full name, or email
         $policyList['policy_personal_data'] = stripos($password, $fullName_array[0]) === false && stripos($password, $fullName_array[1]) === false;

         // No more than 2 consecutive identical characters
         $policyList['policy_consecutive_characters'] = !preg_match('/(.)\1{2,}/', $password);

         // Recent password check
         $policyList['policy_recent_5_password'] = $this->checkRecentPasswords($password);
         
         // Dictionary of words check
         $policyList['policy_dictionary_word'] = $this->checkDictionaryWords($password);

         // Check if all policies are complied
        $policyList['policy_all_valid'] = count(array_filter($policyList, fn($value) => $value === true)) === count($policyList);

         return $policyList;
      }

      private function verifyStoredPassword($password, $storedHash) {
         if (!is_string($storedHash) || $storedHash === '') {
            return false;
         }
         $info = password_get_info($storedHash);
         if (!empty($info['algo'])) {
            return password_verify((string)$password, $storedHash);
         }
         // Legacy MD5 fallback for records not yet upgraded by single-login
         return md5((string)$password) === $storedHash;
      }

      private function checkRecentPasswords($userPassword) {
         $sqlSELECT = "
            SELECT password 
            FROM old_passwords 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT 5
         ";
         
         $result = $this->db->query($sqlSELECT, [$this->userId], "i");
         $oldPasswords = $result->findAll();

         foreach ($oldPasswords as $oldPassword) {
            if ($this->verifyStoredPassword($userPassword, $oldPassword['password'])) {
               return false;
            }
         }
         return true;
      }

      private function checkDictionaryWords($userPassword) {
         $sqlSELECT = "
            SELECT COUNT(*) as count 
            FROM dictionary 
            WHERE POSITION(word IN ?) > 0
         ";
         
         $result = $this->db->query($sqlSELECT, [$userPassword], "s");
         $countResult = $result->findOne();
         
         return $countResult["count"] === 0;
      }

      public function getErrorMessage() {
         return "
            <p>Your password does not meet the required security policies. Please ensure it meets the following criteria:<p>
            <ul>
               <li>have at least 8 characters</li>
               <li>contain elements from three of the four following types of characters: Upper case letters, Lower case letters, Digits, Punctuation marks or other symbols</li>
               <li>not contain your user name or any part of your full name</li>
               <li>not contain more than 2 consecutive identical characters (e.g. 000, 111, ddd, !!!)</li>
               <li>not be one of last 5 passwords</li>
               <li>not contain an exact dictionary word match (e.g. xyzword123)</li>
            </ul>
         ";
      }
   }

?>