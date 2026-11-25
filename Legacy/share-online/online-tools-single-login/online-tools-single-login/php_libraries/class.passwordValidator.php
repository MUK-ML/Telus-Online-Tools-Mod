<?php
   class PasswordValidator {
      private $db;
      private $userId;
      private $personalData;

      private function verifyStoredPassword($password, $storedHash) {
         if (function_exists('app_password_verify')) {
            return app_password_verify($password, $storedHash);
         }

         if (!is_string($storedHash) || $storedHash === '') {
            return false;
         }

         $info = password_get_info($storedHash);
         if (!empty($info['algo'])) {
            return password_verify((string)$password, $storedHash);
         }

         return md5((string)$password) === $storedHash;
      }

      public function __construct($userId, $fullName, $username = '', $email = '') {
         global $DB_SECURE;
         $this->db = $DB_SECURE;
         $this->userId = $userId;
         $this->personalData = [$fullName, $username];
         $emailLocalPart = explode('@', (string)$email, 2)[0];
         $this->personalData[] = $emailLocalPart;
      }

      public function validatePassword($password) {
         $password = is_scalar($password) ? (string)$password : '';
         $personalDataParts = [];
         foreach ($this->personalData as $personalValue) {
            if (!is_string($personalValue) || trim($personalValue) === '') {
               continue;
            }
            $parts = preg_split('/[^\p{L}\p{N}]+/u', $personalValue, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($parts ?: [] as $part) {
               if (strlen($part) >= 3) {
                  $personalDataParts[] = $part;
               }
            }
         }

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
         $policyList['policy_personal_data'] = true;
         foreach (array_unique($personalDataParts) as $personalPart) {
            if (stripos($password, $personalPart) !== false) {
               $policyList['policy_personal_data'] = false;
               break;
            }
         }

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
         
         return isset($countResult["count"]) && $countResult["count"] === 0;
      }

      public function getErrorMessage() {
         return "
            <p>Your password does not meet the required security policies. Please ensure it meets the following criteria:<p>
            <ul>
               <li>have at least 8 characters</li>
               <li>contain elements from three of the four following types of characters: Upper case letters, Lower case letters, Digits, Punctuation marks or other symbols</li>
               <li>not contain your username, any part of your full name, or the name portion of your email address</li>
               <li>not contain more than 2 consecutive identical characters (e.g. 000, 111, ddd, !!!)</li>
               <li>not be one of last 5 passwords</li>
               <li>not contain an exact dictionary word match (e.g. xyzword123)</li>
            </ul>
         ";
      }
   }

?>