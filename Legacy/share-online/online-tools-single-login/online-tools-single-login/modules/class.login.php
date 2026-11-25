<?php
/**
* @version $Id: class.login.php 96 2014-02-27 19:21:26Z x119808 $
* @package AppName
* @subpackage	Modules
* Login module class
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Class definition
* @package AppName
* @subpackage	Modules
*/
class Login{
	
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $preferences;		
		#Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		$this->sso_user_email = $_SESSION['SSO_USER_EMAIL'];

		#Load dictionaries to use
		$this->lang = file_load_dictionary( array('login'),$preferences['language'] );
		#Get the action to execute
		switch( $this->action ){
			case('login'):
				$this->ProcessLogin();
				break;
			case('sso_login'):
				$this->ProcessLoginViaSSO();
				break;
			case('update'):
				$this->PasswordUpdate();
				break;
			case('mfa'):
				$this->loadMFA();
				break;
			case('mfa_process'):
				$this->ProcessMFA();
				break;
			case('resend_mfa'):
				$this->ResendMFACode();
				break;
			case('verify_recaptcha'):
				$this->verifyReCaptcha();
				break;			
			default:
				$this->Main();
			break;
		}
	}
	/**
	 * Show the login page
	 * @return bool
	 */
	private function Main(){
		global $Session,$hiddens,$vars,$message;
		#Hiddens for template
		$hiddens = array(
			'module'=> 'index',
			'do' 		=> 'login',
			'ajax' 	=> true,
			'redirect_module' 	=> (string)(http_get_var('module')=='login'?'':http_get_var('module')),
			'redirect_do' 	=> (string)http_get_var('do'),
			'redirect_id' 	=> (string)http_get_var('id')
		);
		#Check username (cookie or vars)
		$vars['username'] = empty($vars['username'])?http_get_cookie('username','cookie_name_public'):$vars['username'];

		#Set message
		$message = $Session->GetMessage();
		#Load module template
		template_load( 'login' );
		system_garbage_collection();
		return true;		
	}

	// Create the 2FA code and email it to users email address
	private function sendMFACode($username='') {
		global $DB_SECURE;
					
		try {
				if (!is_string($username) || $username === '') {
					throw new Exception('Unable to login. Please contact Administrator.');
				}
				
				//get email address from db (prevent user change email address from cookie on client side)
				 $sqlSELECT = "
				SELECT email, enabled
				FROM " . DB_TBL_USERS . " 
				WHERE username = ?
				";
				
				$result = $DB_SECURE->query($sqlSELECT, [$username], "s");
				$row = $result->findOne();
				
				if (!isset($row['email'])) {
					throw new Exception('Unable to login. Please contact Administrator.');
				}
				if ((int)($row['enabled'] ?? 0) !== 1) {
					throw new Exception('Unable to login. Please contact Administrator.');
				}
				else {
					$email = $row['email'];
				}

				// Validate and sanitize inputs
				if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
					throw new Exception('Invalid email format');
				}

				// Set expiry to 10 min
				$mfa_expiry_timestamp = date('Y-m-d H:i:s', time() + 600);
				// Creating random 6 digit code using more secure method
				$mfa_code = random_int(100000, 999999);
				
				// Update user with new MFA code
				$sqlUPDATE = "
					UPDATE " . DB_TBL_USERS . " 
					SET mfa_code = ?,
						mfa_expiry = ? 
					WHERE username = ?
				";

				$result = $DB_SECURE->query(
					$sqlUPDATE, 
					[
						$mfa_code,
						$mfa_expiry_timestamp,
						$username
					],
					"iss"
				);

				if ($result->getAffectedRows() === 0) {
					throw new Exception('Failed to update MFA code');
				}

				// Send email if enabled
				if (config_load('mail_enabled')) {
					$to = [trim($email)];
					$from = [
						'mail' => config_load('mail_from'),
						'name' => config_load('site_application_name'),
					];

					$body = file_load_email_template('users_mfa_code', LANG_CODE);
					$emailVariables = ['%mfa_code%'];
					$emailValues = [$mfa_code];
					$body = str_replace($emailVariables, $emailValues, $body);

					$_email_sent = pc_mail_insert_db(
						$from, 
						implode(";", $to), 
						'', 
						'', 
						"Your Two-Factor Authentication (2FA) Code", 
						$body
					);

					if (!$_email_sent) {
						throw new Exception('Failed to send MFA email');
					}
				} else {
					error_log('Email functions disabled');
				}

				return true;

			} 
		catch (Exception $e) 
			{
				error_log("Error in sendMFACode: " . $e->getMessage());
				return false;
			}
	}

	private function ResendMFACode() {
		global $DB_SECURE;
		header('Content-Type: application/json; charset=utf-8');

		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
			http_response_code(405);
			header('Allow: POST');
			echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
			return false;
		}
		if (!validate_csrf_token($_POST['csrf_token'] ?? '', false)) {
			http_response_code(403);
			echo json_encode(['status' => 'error', 'message' => 'Session expired. Refresh the page and try again.']);
			return false;
		}

		$accessToken = (string)($_SESSION['MFA_ACCESS_TOKEN'] ?? '');
		if (!is_string($accessToken) || !preg_match('/^[a-f0-9]{32}$/', $accessToken)) {
			http_response_code(403);
			echo json_encode(['status' => 'error', 'message' => 'Session expired. Please sign in again.']);
			return false;
		}

		$result = $DB_SECURE->query(
			"SELECT username, last_activity_int
			 FROM sessions
			 WHERE access_tokens = ? AND session_id = ? AND module = 'loginMFA'
			 LIMIT 1",
			[$accessToken, session_id()],
			'ss'
		);
		$preAuthSession = $result->findOne();
		if (!$preAuthSession) {
			http_response_code(403);
			echo json_encode(['status' => 'error', 'message' => 'Session expired. Please sign in again.']);
			return false;
		}
		$now = time();
		$issuedAt = (int)($preAuthSession['last_activity_int'] ?? 0);
		if ($issuedAt <= 0 || $issuedAt > $now || ($now - $issuedAt) > 600) {
			$this->clearAccessToken($accessToken);
			http_response_code(410);
			echo json_encode(['status' => 'error', 'message' => 'Session expired. Please sign in again.']);
			return false;
		}

		$resendKey = 'mfa_' . hash('sha256', $accessToken);
		$DB_SECURE->query(
			"INSERT IGNORE INTO login_rate_limit (throttle_key, window_start, attempt_count, cooldown_until)
			 VALUES (?, ?, 0, ?)",
			[$resendKey, $issuedAt, $issuedAt + 30],
			'sii'
		);
		$rateUpdate = $DB_SECURE->query(
			"UPDATE login_rate_limit
			 SET attempt_count = attempt_count + 1, cooldown_until = ?
			 WHERE throttle_key = ? AND attempt_count < 3 AND cooldown_until <= ? AND window_start >= ?",
			[$now + 30, $resendKey, $now, $now - 600],
			'isii'
		);
		if (!$rateUpdate || $rateUpdate->getAffectedRows() !== 1) {
			$rateResult = $DB_SECURE->query(
				"SELECT attempt_count, cooldown_until FROM login_rate_limit WHERE throttle_key = ? LIMIT 1",
				[$resendKey],
				's'
			);
			$rateState = $rateResult->findOne();
			$attemptCount = (int)($rateState['attempt_count'] ?? 0);
			$retryAfter = max(0, (int)($rateState['cooldown_until'] ?? 0) - $now);
			if ($attemptCount >= 3) {
				$message = 'Resend limit reached. Please sign in again.';
			} else {
				$message = 'Please wait before requesting another code.';
			}
			http_response_code(429);
			echo json_encode([
				'status' => 'error',
				'message' => $message,
				'retry_after' => $retryAfter,
				'resend_limit_reached' => $attemptCount >= 3,
			]);
			return false;
		}

		$_SESSION['MFA_RESEND_AVAILABLE_AT'] = $now + 30;
		if (!$this->sendMFACode((string)$preAuthSession['username'])) {
			http_response_code(502);
			echo json_encode([
				'status' => 'error',
				'message' => 'Unable to send the code. Please try again later.',
				'retry_after' => max(0, (int)$_SESSION['MFA_RESEND_AVAILABLE_AT'] - time()),
			]);
			return false;
		}

		echo json_encode([
			'status' => 'success',
			'message' => 'A new code has been sent.',
			'retry_after' => max(0, (int)$_SESSION['MFA_RESEND_AVAILABLE_AT'] - time()),
		]);
		return true;
	}

	private function loadMFA() {
		if (!preg_match('/^[a-f0-9]{32}$/', (string)($_SESSION['MFA_ACCESS_TOKEN'] ?? ''))) {
			Session::AssignMessage('Session expired. Please sign in again.');
			$this->Main();
			return false;
		}
		create_csrf_token();
		template_load( 'mfa' );
		return true;
	}
		
	private function clearAccessToken($access_token) {
		global $DB_SECURE, $Session;
		if (hash_equals((string)($_SESSION['MFA_ACCESS_TOKEN'] ?? ''), (string)$access_token)) {
			unset($_SESSION['MFA_ACCESS_TOKEN']);
			unset($_SESSION['MFA_RESEND_AVAILABLE_AT']);
		}
		
		#delete session by access code, so no one can reuse the token again
		$query = "DELETE FROM sessions WHERE access_tokens = ? AND module='loginMFA' ";
		$params = [$access_token];
		$paramTypes = "s";
		$DB_SECURE->query($query, $params, $paramTypes);
		$this->clearMFAAttempts($access_token);
		$DB_SECURE->query(
			"DELETE FROM login_rate_limit WHERE throttle_key = ?",
			['mfa_' . hash('sha256', (string)$access_token)],
			's'
		);
		
		return;
	}

	private function getMFAAttemptKey($access_token) {
		return 'mfa_' . hash('sha256', (string)$access_token);
	}

	private function getMFAAttempts($access_token) {
		if (!isset($_SESSION['MFA_ATTEMPTS']) || !is_array($_SESSION['MFA_ATTEMPTS'])) {
			$_SESSION['MFA_ATTEMPTS'] = array();
		}
		$key = $this->getMFAAttemptKey($access_token);
		return (int)($_SESSION['MFA_ATTEMPTS'][$key] ?? 0);
	}

	private function incrementMFAAttempts($access_token) {
		if (!isset($_SESSION['MFA_ATTEMPTS']) || !is_array($_SESSION['MFA_ATTEMPTS'])) {
			$_SESSION['MFA_ATTEMPTS'] = array();
		}
		$key = $this->getMFAAttemptKey($access_token);
		$_SESSION['MFA_ATTEMPTS'][$key] = (int)($_SESSION['MFA_ATTEMPTS'][$key] ?? 0) + 1;
		return (int)$_SESSION['MFA_ATTEMPTS'][$key];
	}
	private function clearMFAAttempts($access_token) {
		if (!isset($_SESSION['MFA_ATTEMPTS']) || !is_array($_SESSION['MFA_ATTEMPTS'])) {
			return;
		}
		$key = $this->getMFAAttemptKey($access_token);
		unset($_SESSION['MFA_ATTEMPTS'][$key]);
	}

	/**
	 * Introduce a fixed delay on credential failures to slow brute-force throughput.
	 * Called only on wrong-password and unknown-username failures, not on rate-limit
	 * blocks or honeypot rejections (those must return immediately).
	 */
	private function tarpit() {
		usleep(500000);
	}

	private function getLoginThrottleKey($username, $ipAddress) {
		return 'login_' . hash('sha256', strtolower(trim((string)$username)) . '|' . trim((string)$ipAddress));
	}

	private function getLoginThrottlePolicy() {
		return array(
			'window_seconds' => 300,
			'max_attempts' => 10,
			'cooldown_seconds' => 300,
			'max_entries' => 200,
		);
	}

	private function pruneLoginThrottleStore() {
		global $DB_SECURE;
		$policy = $this->getLoginThrottlePolicy();
		$cutoff = time() - ($policy['window_seconds'] * 2);
		$DB_SECURE->query(
			"DELETE FROM login_rate_limit WHERE cooldown_until < UNIX_TIMESTAMP() AND window_start < ?",
			[$cutoff],
			'i'
		);
	}

	private function getLoginThrottleState($username, $ipAddress) {
		global $DB_SECURE;
		$key = $this->getLoginThrottleKey($username, $ipAddress);
		$result = $DB_SECURE->query(
			"SELECT window_start, attempt_count, cooldown_until FROM login_rate_limit WHERE throttle_key = ?",
			[$key],
			's'
		);
		$row = $result->findOne();
		if ($row) {
			return array(
				'window_start'   => (int)$row['window_start'],
				'count'          => (int)$row['attempt_count'],
				'cooldown_until' => (int)$row['cooldown_until'],
			);
		}
		return array('window_start' => time(), 'count' => 0, 'cooldown_until' => 0);
	}

	private function getLoginRateLimitRetrySeconds($username, $ipAddress) {
		global $DB_SECURE;
		$policy = $this->getLoginThrottlePolicy();
		$state = $this->getLoginThrottleState($username, $ipAddress);
		$now = time();

		if ((int)($state['cooldown_until'] ?? 0) > $now) {
			return (int)$state['cooldown_until'] - $now;
		}

		if (($now - (int)($state['window_start'] ?? 0)) > $policy['window_seconds']) {
			$key = $this->getLoginThrottleKey($username, $ipAddress);
			$DB_SECURE->query(
				"UPDATE login_rate_limit
				 SET window_start = ?, attempt_count = 0, cooldown_until = 0
				 WHERE throttle_key = ? AND window_start < ?",
				[$now, $key, $now - $policy['window_seconds']],
				'isi'
			);
			return 0;
		}
		if ((int)($state['count'] ?? 0) >= $policy['max_attempts']) {
			$key = $this->getLoginThrottleKey($username, $ipAddress);
			$DB_SECURE->query(
				"UPDATE login_rate_limit
				 SET cooldown_until = IF(cooldown_until > ?, cooldown_until, ?)
				 WHERE throttle_key = ? AND attempt_count >= ?",
				[$now, $now + $policy['cooldown_seconds'], $key, $policy['max_attempts']],
				'iisi'
			);
			return $policy['cooldown_seconds'];
		}

		return 0;
	}

	private function recordReCaptchaFailure($username, $ipAddress) {
		global $DB_SECURE;
		$key = 'rc_' . hash('sha256', strtolower(trim((string)$username)));
		$now = time();
		$windowSeconds = 600;
		$maxFailures = 10;
		$windowStart = $now - $windowSeconds;

		$DB_SECURE->query(
			"INSERT IGNORE INTO login_rate_limit (throttle_key, window_start, attempt_count, cooldown_until)
			 VALUES (?, ?, 0, 0)",
			[$key, $now],
			'si'
		);
		$DB_SECURE->query(
			"UPDATE login_rate_limit
			 SET attempt_count = IF(window_start < ?, 1, attempt_count + 1),
			     window_start = IF(window_start < ?, ?, window_start),
			     cooldown_until = 0
			 WHERE throttle_key = ?",
			[$windowStart, $windowStart, $now, $key],
			'iiis'
		);

		$result = $DB_SECURE->query(
			"SELECT attempt_count FROM login_rate_limit WHERE throttle_key = ? LIMIT 1",
			[$key],
			's'
		);
		$row = $result->findOne();
		$failureCount = (int)($row['attempt_count'] ?? 0);
		if ($failureCount < $maxFailures) {
			return false;
		}

		$thresholdClaim = $DB_SECURE->query(
			"UPDATE login_rate_limit
			 SET window_start = ?, attempt_count = 0, cooldown_until = 0
			 WHERE throttle_key = ? AND attempt_count >= ?",
			[$now, $key, $maxFailures],
			'isi'
		);
		if ($thresholdClaim && $thresholdClaim->getAffectedRows() === 1) {
			$this->registerFailedLoginAttempt($username, $ipAddress);
		}
		return true;
	}

	private function registerFailedLoginAttempt($username, $ipAddress) {
		global $DB_SECURE;
		$policy = $this->getLoginThrottlePolicy();
		$now = time();
		$key = $this->getLoginThrottleKey($username, $ipAddress);
		$windowStart = $now - $policy['window_seconds'];
		$DB_SECURE->query(
			"INSERT INTO login_rate_limit (throttle_key, window_start, attempt_count, cooldown_until)
			 VALUES (?, ?, 1, 0)
			 ON DUPLICATE KEY UPDATE
			 attempt_count = IF(window_start < ?, 1, attempt_count + 1),
			 cooldown_until = IF(
				 window_start < ?,
				 0,
				 IF(attempt_count >= ?, GREATEST(cooldown_until, ?), cooldown_until)
			 ),
			 window_start = IF(window_start < ?, ?, window_start)",
			[$key, $now, $windowStart, $windowStart, $policy['max_attempts'], $now + $policy['cooldown_seconds'], $windowStart, $now],
			'siiiiiii'
		);

		if (mt_rand(1, 100) === 1) {
			$this->pruneLoginThrottleStore();
		}
	}

	private function clearFailedLoginAttempts($username, $ipAddress) {
		global $DB_SECURE;
		$key = $this->getLoginThrottleKey($username, $ipAddress);
		$DB_SECURE->query(
			"DELETE FROM login_rate_limit WHERE throttle_key = ?",
			[$key],
			's'
		);
	}
	
	private function ProcessMFA() {
		global $DB_SECURE, $Session;
		$maxMfaAttempts = 5;

		$user_mfa_code = http_get_var('mfa_code');
		$access_token = (string)($_SESSION['MFA_ACCESS_TOKEN'] ?? '');
		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !validate_csrf_token($_POST['csrf_token'] ?? '', false)) {
			http_response_code(403);
			Session::AssignMessage('Session expired. Please sign in again.');
			$this->Main();
			return false;
		}
			
		#do we have an access token?
		if (!isset($access_token) OR $access_token=='') {
			Session::AssignMessage('Invalid session. Please try again.');
			$this->Main();
			return false;
		}

		if ($this->getMFAAttempts($access_token) >= $maxMfaAttempts) {
			error_log('[SECURITY][BOT_PREVENTION] event=mfa_lockout_blocked session=' . session_id());
			$this->clearAccessToken($access_token);
			$Session->DestroySession(session_id());
			Session::AssignMessage('Session expired. Please login again.');
			$this->Main();
			return false;
		}
		
		#find matching access_token and session_id from sessions table to retrieve username
		$sqlSELECT = "
			SELECT username, last_activity
			FROM sessions 
			WHERE access_tokens = ? AND session_id = ? AND module='loginMFA' 
		";
		
		$result = $DB_SECURE->query($sqlSELECT, [$access_token,session_id()], "ss");
		$row = $result->findOne();
		
		#if we found a match, we use username to continue with the login process
		if (!isset($row['username'])) {	
			#delete session by access code, so no one can reuse the token again
			$this->clearAccessToken($access_token);
		
			Session::AssignMessage('Invalid session. Please try again.');
			$this->Main();
			return false;
		}
		else {
			$username = $row['username'];
		}
		
		#check if access token is being used within 10 minutes.
		$current_time = new DateTime();
		$accessTokenExpireTime = new DateTime($row['last_activity']);
		$accessTokenExpireTime->add(new DateInterval('PT10M'));
		
		if ($current_time > $accessTokenExpireTime) {
			
			#delete session by access code, so no one can reuse the token again
			$this->clearAccessToken($access_token);
			
			//remove session from session table if it still exist
			$Session->DestroySession( session_id() );
		
			Session::AssignMessage('Session expired. Please login again.');
			$this->Main();
			return false;
		}
		
		#find user account by username
		$sqlSELECT = "
			SELECT user_id, group_id, firstname, lastname, email, mfa_code, mfa_expiry 
			FROM " . DB_TBL_USERS . " 
			WHERE username = ?
		";
		
		$result = $DB_SECURE->query($sqlSELECT, [$username], "s");
		$row = $result->findOne();
		
		if (!$row) {
			#delete session by access code, so no one can reuse the token again
			$this->clearAccessToken($access_token);
		
			Session::AssignMessage('Unable to login. Please contact administrator.');
			$this->Main();
			return false;
		}
		
		$mfaExpiryTime = new DateTime($row['mfa_expiry']);

		#check if the MFA has expired yet
		if ($current_time > $mfaExpiryTime) {
			html_send_header('index.php?module=login&do=mfa&error=expired');
			return false;
		} else if ((int)$user_mfa_code !== $row['mfa_code']) {
			$attempts = $this->incrementMFAAttempts($access_token);
			if ($attempts >= $maxMfaAttempts) {
				error_log('[SECURITY][BOT_PREVENTION] event=mfa_max_attempts username=' . $username . ' session=' . session_id());
				$this->clearAccessToken($access_token);
				$Session->DestroySession(session_id());
				Session::AssignMessage('Session expired. Please login again.');
				$this->Main();
				return false;
			}
			html_send_header('index.php?module=login&do=mfa&error=invalid');
			return false;
		} else {
			// Clear MFA code after successful verification
			$sqlUPDATE = "
				UPDATE " . DB_TBL_USERS . " 
				SET mfa_code = NULL, mfa_expiry = NULL 
				WHERE username = ?
			";
			$DB_SECURE->query($sqlUPDATE, [$username], "s");
			
			//delete session by access code
			$this->clearAccessToken($access_token);
			
			//remove session from session table if it still exist
			$Session->DestroySession( session_id() );
			
			#rebuild cookie to ensure username is correct
			http_set_cookie('username', $username ,'cookie_name_public');

			#Assign session variables
			$Session->AssignVars(array(
				'S_INIT_TIME' => time(),
				'U_USER_ID'   => (int)$row['user_id'],
				'U_GROUP_ID'  => (int)$row['group_id'],
				'U_USER_EMAIL'=> $row['email'],
				'U_USERNAME'  => $username,
				'U_FULL_NAME' => $row['firstname']." ".$row['lastname']
			));

			#Create session on database
			$Session->CreateSessionTable();

			html_send_header('index.php?module=index&do=main');
			return true;
		}
		return;
	}
	
	private function AdminPassProcessMFA($row = null) {
    global $Session;

		// This flow must only be reached from ProcessLogin after password + reCAPTCHA checks.
		if (!is_array($row) || !isset($row['user_id'], $row['group_id'], $row['email'], $row['username'])) {
			error_log('[SECURITY] Blocked direct admin_pass_mfa_process access. session=' . session_id());
			Session::AssignMessage('Unable to login. Please contact Administrator.');
			$this->Main();
			return false;
		}

    #Assign session variables
    $Session->AssignVars(array(
			'S_INIT_TIME' => time(),
			'U_USER_ID'   => (int)$row['user_id'],
			'U_GROUP_ID'  => (int)$row['group_id'],
			'U_USER_EMAIL'=> $row['email'],
			'U_USERNAME'  => $row['username'],
			'U_FULL_NAME' => $row['firstname']." ".$row['lastname']
    ));

    // #Create session on database
    $Session->CreateSessionTable();

    html_send_header('index.php?module=index&do=main');

    return true;
	}
	
	private function verifyReCaptcha() {
		global $DB_SECURE,$Session;
		header('Content-Type: application/json; charset=utf-8');
		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
			http_response_code(405);
			header('Allow: POST');
			echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
			return;
		}

		$recaptcha_token = $_POST['token'] ?? '';
		$secret_key = $_SERVER['CAPTCHA_SECRET_KEY'];
		$url = 'https://www.google.com/recaptcha/api/siteverify';
		$username  = trim((string)($_POST['username'] ?? ''));
		$ipAddress = (string)http_get_var('IP_ADDRESS');
		if ($username === '' || !is_string($recaptcha_token) || $recaptcha_token === '' || strlen($recaptcha_token) > 8192) {
			http_response_code(400);
			echo json_encode(['status' => 'error', 'message' => 'reCAPTCHA verification failed. Please try again.']);
			return;
		}

		// Block rate-limited IPs before hitting Google API or DB
		if ($this->getLoginRateLimitRetrySeconds($username, $ipAddress) > 0) {
			error_log('[SECURITY][BOT_PREVENTION] event=rate_limit_blocked_recaptcha username=' . $username . ' ip=' . $ipAddress . ' session=' . session_id());
			echo json_encode(['status' => 'error', 'message' => 'Too many attempts. Please try again later.']);
			return;
		}
		// CAPTCHA verification
		$curl = curl_init($url);

			$verificationRequest = http_build_query(['secret' => $secret_key, 'response' => $recaptcha_token]);
			curl_setopt($curl, CURLOPT_POST, 1);
			curl_setopt($curl, CURLOPT_POSTFIELDS, $verificationRequest);
			curl_setopt($curl, CURLOPT_FOLLOWLOCATION, 0);
			curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 3);
			curl_setopt($curl, CURLOPT_TIMEOUT, 8);
			curl_setopt($curl, CURLOPT_HTTPHEADER, array('Content-Type: application/x-www-form-urlencoded; charset=utf-8', 'Content-Length: ' . strlen($verificationRequest)));
			curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);

			$response = curl_exec($curl);
			$curlError = curl_errno($curl);
			$httpStatus = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
			curl_close($curl);
			$response_keys = ($response !== false) ? json_decode($response, true) : null;

			$verification_result = array('status'=> true, 'message' => 'ReCAPTCHA passed');

			#do we have chaptcha check switched on?
			$_recaptcha_switch = config_load('check_recaptcha');
		if ($response === false || $curlError !== 0 || $httpStatus !== 200 || !is_array($response_keys)) {
				$reachedFailureLimit = $this->recordReCaptchaFailure($username, $ipAddress);
				$verification_result['status'] = $reachedFailureLimit ? 'maxout' : 'retry';
				$verification_result['message'] = $reachedFailureLimit
					? 'ReCAPTCHA verification failed. Please refresh and try again.'
					: 'reCAPTCHA is temporarily unavailable. Please retry.';
		} elseif ($_recaptcha_switch == 1 && (intval($response_keys['success'] ?? 0) !== 1 || ($response_keys['score'] ?? 0) < 0.5)) {
				error_log('[SECURITY][BOT_PREVENTION] event=recaptcha_score_fail username=' . $username . ' ip=' . $ipAddress . ' score=' . ($response_keys['score'] ?? 'n/a') . ' session=' . session_id());
				$reachedFailureLimit = $this->recordReCaptchaFailure($username, $ipAddress);
				$verification_result['status'] = $reachedFailureLimit ? 'maxout' : false;
				$verification_result['message'] = $reachedFailureLimit
					? 'ReCAPTCHA verification failed. Please refresh and try again.'
					: 'ReCAPTCHA verification failed. Please try again.';
		}
		else {
				//indicate recaptcha pass timestamp on user's row column recaptcha_expiry
				// Set expiry to 30 seconds
				$_expiry_timestamp = date('Y-m-d H:i:s', time() + 30);
				
				// Update user with new MFA code
				$sqlUPDATE = "
					UPDATE " . DB_TBL_USERS . " 
					SET recaptcha_expiry = ? 
					WHERE username = ?
				";

				$result = $DB_SECURE->query(
					$sqlUPDATE, 
					[
						$_expiry_timestamp,
						$_POST['username']
					],
					"ss"
				);

			if ($result->getAffectedRows() === 0) {
				// Keep the response indistinguishable for unknown usernames; count the request server-side.
				$this->registerFailedLoginAttempt($username, $ipAddress);
			}
		}

		echo json_encode($verification_result);;
	}

	/**
	* Validates username and password and creates session variables
	* 
	* Note: Account disabling is done with users table trigger (trg_users_disable_account)
	* @return bool
	*/
	private function ProcessLogin() {
    include_once('../php_libraries/class.session.php');
    global $DB_SECURE, $Session,$DB_old;
		$maxPasswordAttempts = 5;
		$lockoutSeconds = 3600;
		$authFailedPrompt = 'Unable to login. Please verify your credentials and try again. For security, sign-in may be temporarily delayed for about 5 minutes after repeated attempts, and up to 60 minutes after repeated password failures. If this continues, contact support.';
		$lockoutPrompt = $authFailedPrompt;
		$username = trim((string)http_get_var('username'));
		$ipAddress = (string)http_get_var('IP_ADDRESS');
    
    if (!http_validate_data(array(
        array('s', 'username', string_get_word('Type your Username')),
        array('s', 'passwd', string_get_word('Type your Password')),
    ))) {
        $this->Main();
        return false;
    }

		// Honeypot check — bots fill in fields humans never see
		if (!empty($_POST['url'])) {
			error_log('[SECURITY][BOT_PREVENTION] event=honeypot_triggered ip=' . $ipAddress . ' session=' . session_id());
			Session::AssignMessage($authFailedPrompt);
			$this->Main();
			return false;
		}

		$retryAfter = $this->getLoginRateLimitRetrySeconds($username, $ipAddress);
		if ($retryAfter > 0) {
			error_log('[SECURITY][BOT_PREVENTION] event=rate_limit_blocked username=' . $username . ' ip=' . $ipAddress . ' retry_after=' . $retryAfter . 's session=' . session_id());
			Session::AssignMessage($lockoutPrompt);
			$this->Main();
			return false;
		}

    #If valid post data we do login stuff
    $sqlSELECT = "
        SELECT u.user_id, u.attempts, u.secretword, u.enabled, u.last_password_change,
					u.firstname, u.lastname, u.username, u.email, u.locked_out_till,
					g.group_id, g.name as groupname,u.recaptcha_expiry
        FROM " . DB_TBL_USERS . " AS u
					JOIN " . DB_TBL_GROUPS . " as g USING(group_id)
        WHERE u.username = ?
    ";

    $result = $DB_SECURE->query($sqlSELECT, [$username], "s");
    $row = $result->findOne();

		if (!$row) {
			$this->registerFailedLoginAttempt($username, $ipAddress);
			$this->tarpit();
			Session::AssignMessage($authFailedPrompt);
			$this->Main();
			return false;
		}

		// reCAPTCHA check — only required if check_recaptcha is enabled
		$_recaptcha_switch = config_load('check_recaptcha');
		if ($_recaptcha_switch == 1) {
			if (($_POST['recaptcha-check'] ?? 0) != 1) {
				error_log('[SECURITY][BOT_PREVENTION] event=recaptcha_check_missing username=' . $username . ' ip=' . $ipAddress . ' session=' . session_id());
				$this->registerFailedLoginAttempt($username, $ipAddress);
				$this->tarpit();
				Session::AssignMessage($authFailedPrompt);
				$this->Main();
				return false;
			} else {
				if (empty($row['recaptcha_expiry'])) {
					error_log('[SECURITY][BOT_PREVENTION] event=recaptcha_expiry_missing username=' . $username . ' ip=' . $ipAddress . ' session=' . session_id());
					$this->registerFailedLoginAttempt($username, $ipAddress);
					$this->tarpit();
					Session::AssignMessage($authFailedPrompt);
					$this->Main();
					return false;
				}

				//check against user table to ensure user have recaptcha_expiry time within 30 seconds
				$current_time = new DateTime();
				$accessTokenExpireTime = new DateTime($row['recaptcha_expiry']);

				if ($current_time > $accessTokenExpireTime) {
					error_log('[SECURITY][BOT_PREVENTION] event=recaptcha_expired username=' . $username . ' ip=' . $ipAddress . ' session=' . session_id());
					$this->registerFailedLoginAttempt($username, $ipAddress);
					$this->tarpit();
					Session::AssignMessage($authFailedPrompt);
					$this->Main();
					return false;
				} else {
					//clear recaptcha_expiry time so no one can reuse it again
					$sqlUPDATE = "
						UPDATE " . DB_TBL_USERS . "
						SET recaptcha_expiry = NULL
						WHERE username = ?
					";
					$DB_SECURE->query($sqlUPDATE, [http_get_var('username')], "s");
				}
			}
		}

	/*
    if (!$row) {
			#no user account found. Let's try to find this user in other active tools
			#get list of active tools   
			$whereClause = [
				'query' => "enabled = ?",
				'queryParams' => [1],
				'queryParamsType' => "i"
			];     
			$_data_sites = app_sites_data(null, $whereClause);
			
			#try to find a matching account on all enabled sites
			$_new_user_data = find_matching_account('', http_get_var('username'), md5(http_get_var('passwd')));

			#if no user account matches, we return error prompt
			if ($_new_user_data === false) {
				Session::AssignMessage(string_get_word('Either the username or password is not correct.'));
				$this->Main();
				return false;
			} else {
				#we continue with new user account data
				$row = $_new_user_data;
			}
    }
	*/

    $allowedTelusUsersWithRegularLogin = explode(",", config_load('admin_allow_regular_login'));

    if (strtolower(substr($row['email'], strpos($row['email'], "@") + 1)) === 'telus.com' && 
			!in_array(strtolower($row['email']), $allowedTelusUsersWithRegularLogin)) {
			Session::AssignMessage($authFailedPrompt);
			$this->Main();
			return false;
    }

    #Second validation: Is the user enabled?
    if (!$row['enabled']) {
			Session::AssignMessage($authFailedPrompt);
			$this->Main();
			return false;
    }

    //If locked out
    if ($row['locked_out_till'] !== null) {
			$current_time = new DateTime();
			$locked_out_time = new DateTime($row['locked_out_till']);

			if ($current_time < $locked_out_time) {
				error_log('[SECURITY][BOT_PREVENTION] event=login_blocked_lockout username=' . $username . ' ip=' . $ipAddress . ' locked_until=' . $row['locked_out_till'] . ' session=' . session_id());
				Session::AssignMessage($lockoutPrompt);
				$this->Main();
				return false;    
			}
    }

		// If password is not correct update the attempt column
		if (!app_password_verify($_POST['passwd'], $row['secretword'])) {
			$this->registerFailedLoginAttempt($username, $ipAddress);
			$this->tarpit();
			$timestamp = date('Y-m-d H:i:s', time() + $lockoutSeconds);
			// Keep attempts first: MySQL/MariaDB applies single-table UPDATE assignments left to right.
			$DB_SECURE->query(
				"UPDATE " . DB_TBL_USERS . "
				 SET attempts = IF(
					 IF(locked_out_till IS NOT NULL AND locked_out_till <= CURRENT_TIMESTAMP, 1, attempts + 1) >= ?,
					 0,
					 IF(locked_out_till IS NOT NULL AND locked_out_till <= CURRENT_TIMESTAMP, 1, attempts + 1)
				 ),
				     locked_out_till = IF(
					 attempts = 0,
					 ?,
					 IF(locked_out_till IS NOT NULL AND locked_out_till <= CURRENT_TIMESTAMP, NULL, locked_out_till)
				 )
				 WHERE user_id = ? AND (locked_out_till IS NULL OR locked_out_till <= CURRENT_TIMESTAMP)",
				[$maxPasswordAttempts, $timestamp, (int)$row['user_id']],
				'isi'
			);
			$lockoutResult = $DB_SECURE->query(
				"SELECT locked_out_till FROM " . DB_TBL_USERS . " WHERE user_id = ? LIMIT 1",
				[(int)$row['user_id']],
				'i'
			);
			$lockoutState = $lockoutResult->findOne();
			$isAccountLocked = !empty($lockoutState['locked_out_till']) && strtotime($lockoutState['locked_out_till']) > time();

			if ($isAccountLocked) {
				error_log('[SECURITY][BOT_PREVENTION] event=account_locked_out username=' . $username . ' ip=' . $ipAddress . ' until=' . $timestamp . ' session=' . session_id());
			}

			$message = $authFailedPrompt;
			if ($isAccountLocked) {
				$message = $lockoutPrompt;
			}
			// if ($attempts === 1) {
			// 	$message = "Login failed. After 5 consecutive failed login attempts, your account will be locked for 60 minutes. Please ensure your login credentials are correct or contact support if you need assistance.";
			// } else if ($attempts === 5) {
			// 	$message = "You are locked out. Try again in 60 minute.";
			// } else if ($attempts > 5) {
			// 	$message = "Too many failed attempts. You account has been disabled. Please contact administrator.";
			// } else {
			// 	$message = "Incorrect password. " . (5 - $attempts) . " attempts remaining";
			// }
															
			Session::AssignMessage($message);
			$this->Main();
			return false;    
    }

		if (app_password_needs_rehash($row['secretword'])) {
			$_upgraded_hash = app_password_hash($_POST['passwd']);
			if ($_upgraded_hash !== false) {
				$sqlUPDATEPassword = "UPDATE " . DB_TBL_USERS . " SET secretword = ? WHERE user_id = ?";
				$DB_SECURE->query($sqlUPDATEPassword, [$_upgraded_hash, (int)$row['user_id']], "si");
				$row['secretword'] = $_upgraded_hash;
			}
		}

    #Check if the password needs to be reset
    $change = false;
    if (date_time_diff($row['last_password_change'], time()) > config_load('users_pass_expiry')) {
			$change = true;
    }

    #If login ok, create a session handler
    #Set attempts to 0
		$sqlUPDATE5 = "UPDATE " . DB_TBL_USERS . " SET attempts = 0, locked_out_till = NULL WHERE user_id = ?";
    $DB_SECURE->query($sqlUPDATE5, [(int)$row['user_id']], "i");
		$this->clearFailedLoginAttempts($username, $ipAddress);

    #setting cookies
    http_handle_cookies(
			array(
				'username' => $row['username'],
				'remember' => ((string)http_get_var('remember')==='on') ? true : false,
			),
			'rebuild',
			'cookie_name_public'
    );

    $allowedTelusUsersWithoutMFA = explode(",", strtolower(config_load('admin_pass_MFA')));
  
	if (in_array(strtolower($row['email']), $allowedTelusUsersWithoutMFA)) {
			$this->AdminPassProcessMFA($row);
			return;
	} else {
			//destroy session if it exist
			$Session->DestroySession( session_id() );
			
			//if everything okay, we create a session in session table first, with accecss token for verification purpose
			// Cryptographically secure token (access token)
			$_access_token = bin2hex(random_bytes(16));
			
			// Prepare array for access_token storage
			$sql_ary = [
				'session_id'		=> (string) session_id(),
				'username'			=> $row['username'],
				'user_id'       	=> $row['user_id'],
				'last_activity'		=> date( config_load('date_format_session'),time() ),
				'last_activity_int'	=> (int) time(),
				'module'			=> 'loginMFA',
				'access_tokens'		=> $_access_token
			];
			
			$build_insert_result = $DB_old->sql_build_array_secure('INSERT', 'sessions', $sql_ary);

			$DB_SECURE->query(
				$build_insert_result['query'],
				$build_insert_result['queryParams'],
				$build_insert_result['queryParamsType']
			);
		
			// SEND MFA CODE
			$result = $this->sendMFACode($row['username']);
			if (!$result) {		
				#delete session by access code, so no one can reuse the token again
				$this->clearAccessToken($_access_token);
			
				Session::AssignMessage("Unable to login.  Please contact administrator.");
				$this->Main();
			} else {
				$_SESSION['MFA_ACCESS_TOKEN'] = $_access_token;
				$_sent_at = time();
				$_SESSION['MFA_RESEND_AVAILABLE_AT'] = $_sent_at + 30;
				$_resend_key = 'mfa_' . hash('sha256', $_access_token);
				$DB_SECURE->query(
					"INSERT IGNORE INTO login_rate_limit (throttle_key, window_start, attempt_count, cooldown_until)
					 VALUES (?, ?, 0, ?)",
					[$_resend_key, $_sent_at, $_sent_at + 30],
					'sii'
				);
				html_send_header('index.php?module=login&do=mfa');
			}
    }
	}	

  private function ProcessLoginViaSSO() {
    include_once('../php_libraries/class.session.php');
    global $DB_SECURE, $Session;

    $sqlSELECT = "
			SELECT u.user_id, u.attempts, u.secretword, u.enabled, u.last_password_change,
				u.firstname, u.lastname, u.username,
				g.group_id, g.name as groupname
			FROM " . DB_TBL_USERS . " AS u
			JOIN " . DB_TBL_GROUPS . " as g USING(group_id)
			WHERE u.email = ?
    ";
	
    $result = $DB_SECURE->query($sqlSELECT, [$this->sso_user_email], "s");
    $row = $result->findOne();

    if (!$row) {
			#no user account found. Let's try to find this user in other active online tools
			#get list of active tools
			$whereClause = [
				'query' => "enabled = ?",
				'queryParams' => [1],
				'queryParamsType' => "i"
			];
			$_data_sites = app_sites_data(null, $whereClause);

			#try to find a matching account on all enabled sites
			$_new_user_data = find_matching_account($this->sso_user_email);

			#if no user account matches, we return error prompt
			if ($_new_user_data === false) {
				#if we cannot find a match, return to login page with error prompt
				Session::AssignMessage(string_get_word('Unable to login. Please contact Administrator.'));
				$this->Main();
				return false;
			} else {
				#we continue with new user account data
				$row = $_new_user_data;
			}
    } else if (!$row['enabled']) { #Second validation: Is the user enabled?
			Session::AssignMessage('Unable to login. Please contact Administrator.');
			$this->Main();
			return false;
    }

    #If login ok, create a session handler
    #Set attempts to 0
	$sqlUPDATE = "UPDATE " . DB_TBL_USERS . " SET attempts = 0, locked_out_till = NULL WHERE user_id = ?";
    $DB_SECURE->query($sqlUPDATE, [(int)$row['user_id']], "i");

    #Assign session variables
    $Session->AssignVars(array(
			'S_INIT_TIME' => time(),
			'U_USER_ID'   => (int)$row['user_id'],
			'U_GROUP_ID'  => (int)$row['group_id'],
			'U_USER_EMAIL'	=> $this->sso_user_email,
			'U_FULL_NAME' => $row['firstname'] . " " . $row['lastname']
    ));

    #setting cookies destroy all cookies to recreate
    $cookieName = config_load('cookie_name_public');
    http_handle_cookies(
			array(
					'username' => ((string)http_get_var('remember') === 'on') ? $row['username'] : '',
					'remember' => ((string)http_get_var('remember') === 'on') ? true : false,
			),
			'rebuild',
			'cookie_name_public'
    );

    #Create session on database
    $Session->CreateSessionTable();

    #Audit
    system_set_audit($this->lang['system_audit_login_done']);

    if (http_get_var('redirect_module') != '') {
		$_redirect_module = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)http_get_var('redirect_module'));
		$_redirect_do = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)http_get_var('redirect_do'));
		$_redirect_id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)http_get_var('redirect_id'));

		if (!empty($_redirect_module)) {
			html_send_header(
				'index.php?module=' . $_redirect_module .
				'&do=' . $_redirect_do .
				'&id=' . $_redirect_id
			);
		} else {
			html_send_header('index.php?module=index&do=main');
		}
    } else {
			html_send_header('index.php?module=index&do=main');
    }
	}
  
  
}
?>