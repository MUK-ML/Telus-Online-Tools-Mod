<?php
require_once('class.authWrapper.php');

	class SSO {
			// Client credentials
			private $clientID;
			private $clientSecret;
			private $redirectURI;
			private $customCACertPath = '/etc/config/root-ca.pem';


			// Authorization Server endpoint
			private $authorizationEndpoint;
			// Access Token endpoint
			private $tokenEndpoint;

			public function __construct(){
				$this->clientID = $_SERVER['CLIENT_ID'];
				$this->clientSecret = $_SERVER['CLIENT_SECRET'];
				$this->redirectURI = $_SERVER['REDIRECT_URI'];
				$this->authorizationEndpoint = $_SERVER['AUTH_ENDPOINT'];
				$this->tokenEndpoint = $_SERVER['TOKEN_ENDPOINT'];	

			}

			// Method to initiate the authentication flow
			public function initiateAuthFlow(){

				$authorizeURL = $this->authorizationEndpoint . '?' . http_build_query([
						'client_id' => $this->clientID,
						'redirect_uri' => $this->redirectURI,
						'response_type' => 'code',
						'scope' => 'openid email profile'
				]);
				
				header('Location: ' . $authorizeURL);
			}

			// Method to decode the payload from the Access Token
			private function getAccessTokenPayload ($accessToken) {
				// Split the token into its three parts (header, payload, and signature)
				$tokenParts = explode('.', $accessToken);

				// Decode the payload (second part of the token)
				$payload = base64_decode($tokenParts[1]);

				// Parse the payload as JSON
				$decodedPayload = json_decode($payload, true);

				// Check if decoding was successful
				if ($decodedPayload === null) {
						return false;
				} else {
						return $decodedPayload;
				}
			}

			private function redirectToHome() {
				header('Location: ' . $_SERVER['HOME_URL']);
			}

			// Method to fetch the Access Token
			public function getAccessToken($authCode) {
				try {
						$tokenEndpoint = $this->tokenEndpoint;
						$customCACertPath = $this->customCACertPath;


						$tokenRequestData = [
								'grant_type' => 'authorization_code',
								'code' => $authCode,
								'client_id' => $this->clientID,
								'client_secret' => $this->clientSecret,
								'redirect_uri' => $this->redirectURI
						];

						$ch = curl_init();

						curl_setopt($ch, CURLOPT_URL, $tokenEndpoint);
						curl_setopt($ch, CURLOPT_POST, 1);
						curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($tokenRequestData));
						curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
						curl_setopt($ch, CURLOPT_CAINFO, $customCACertPath);
						curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

						$response = curl_exec($ch);

						if (curl_errno($ch)) {
								throw new Exception('cURL error: ' . curl_error($ch));
						}

						curl_close($ch);

						if (!$response) {
							$this->redirectToHome();
							exit;
						}

						$responseData = json_decode($response, true);
					
						if (!isset($responseData['access_token'])) {
								$this->redirectToHome();
								exit;
						}
						$accessToken = $responseData['access_token'];
						$refreshtoken = $responseData['refresh_token'];
						$authWrapper = new AuthWrapper();
						$authWrapper->setSSOToken($accessToken, $refreshtoken);
						return $this->getAccessTokenPayload($accessToken);
				} catch (Exception $e) {
						error_log('SSO token generation error: ' . $e->getMessage());
						echo 'Error: Unable to process your request. Please try again.';
						return null;
				}
			}

			public function regenerateToken($refreshToken) {
               
                // Replace 'TOKEN_REGENERATION_ENDPOINT' with the actual URL of your token regeneration API
                $tokenRegenerationUrl = $this->tokenEndpoint;
                $customCACertPath = $this->customCACertPath;
            
                // Construct the request payload
                $refreshRequestData = [
                    'client_id' => $this->clientID,
                    'client_secret' => $this->clientSecret,
                    'grant_type' => 'refresh_token',
                    'refresh_token' => $refreshToken,
                ];
            
                // Initialize cURL session
                $ch = curl_init();
            
                // Set cURL options
                curl_setopt($ch, CURLOPT_URL, $tokenRegenerationUrl);
                curl_setopt($ch, CURLOPT_POST, 1);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($refreshRequestData));
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
                curl_setopt($ch, CURLOPT_CAINFO, $customCACertPath);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            
                // Execute the cURL request
                $response = curl_exec($ch);
            
                // Check for errors
                if(curl_errno($ch)) {
                    // Handle cURL error
                    $error = curl_error($ch);
                    error_log('SSO token regeneration cURL error: ' . $error);
                    echo 'Error: Unable to regenerate token. Please try again.';
                    return null;
                } else {
                    // Parse the JSON response
                    $responseData = json_decode($response, true);

                    // Check if token regeneration was successful
                    if(isset($responseData['access_token'])) {
                        // Token regeneration successful, return the new access token
                        
                        $accessToken = $responseData['access_token'];
                        $refreshToken = $responseData['refresh_token'];
                        $authWrapper = new AuthWrapper();
                        $authWrapper->setSSOToken($accessToken, $refreshToken);
                        $refreshTokenData = $this->getAccessTokenPayload($accessToken);
                        $authWrapper->setSSOSession($refreshTokenData);
                        return $responseData['access_token'];
                    } else {
                        // Token regeneration failed, handle the error
                        // Log or handle the error appropriately
                        error_log("Token regeneration failed");
                    }
                }
            
                // Close cURL session
                curl_close($ch);
            }

	}
?>