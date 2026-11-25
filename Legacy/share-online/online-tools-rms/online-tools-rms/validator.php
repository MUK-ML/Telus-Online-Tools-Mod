<?php
	class Validator {
    private $errors = [];
    private $data = [];

    // Predefined validation patterns remain the same
    private const PATTERNS = [
			'numeric' => [
				'pattern' => '/^\d+$/',
				'message' => 'Must contain only numbers'
			],
			'date' => [
				'pattern' => '/^\d{4}-\d{2}-\d{2}$/',
				'message' => 'Invalid date format (YYYY-MM-DD)'
			],
			'no_script' => [
				'pattern' => '/^(?!.*<script\b)/i',
				'message' => 'Script tags are not allowed'
			],
			'alpha' => [
				'pattern' => '/^[a-zA-Z]+$/',
				'message' => 'Must contain only alphabets without spaces'
			],
			'alpha_space' => [
				'pattern' => '/^[a-zA-Z\s]+$/',
				'message' => 'Must contain only alphabets and spaces'
			],
			'alphanumeric' => [
				'pattern' => '/^[a-zA-Z0-9]+$/',
				'message' => 'Must contain only alphabets and numbers'
			],
			'alphanumeric_space' => [
				'pattern' => '/^[a-zA-Z0-9\s]+$/',
				'message' => 'Must contain only alphabets, numbers, and spaces'
			],
			'name' => [
				'pattern' => "/^[a-zA-Z0-9-' ]+$/",
				'message' => 'Invalid name. Names can only contain alphabets, hyphens, and apostrophes'
			],
			'email' => [
				'pattern' => '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/',
				'message' => 'Invalid email format'
			],
			'url' => [
				'pattern' => '/^(https?:\/\/)?([\da-z\.-]+)\.([a-z\.]{2,6})([\/\w \.-]*)*\/?$/',
				'message' => 'Invalid URL format'
			],
			'ip' => [
				'pattern' => '/^(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$/',
				'message' => 'Invalid IP address'
			],
			'password' => [
				'pattern' => '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/',
				'message' => 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character'
			]
		];

    public function validate(array $data, array $rules): bool {
			$this->data = $data;
			$this->errors = [];

			foreach ($rules as $field) {
				$fieldId = $field['id'];
				$fieldName = $field['fieldName'] ?? $fieldId; // Use fieldName if provided, fallback to id
				$fieldRules = $field['rules'];
				$customErrorMessage = $field['errorMessage'] ?? null;

				// Skip if value is not present
				if (!isset($this->data[$fieldId]) || $this->data[$fieldId] === '') {
						continue;
				}

				$value = $this->data[$fieldId];

				foreach ($fieldRules as $rule) {
					if (!$this->validateRule($fieldId, $fieldName, $value, $rule, $customErrorMessage)) {
							break; // Stop checking other rules for this field if one fails
					}
				}
			}

			return empty($this->errors);
    }

    private function validateRule(string $fieldId, string $fieldName, $value, $rule, $customErrorMessage = null): bool {
			// If rule is a string, it's either a predefined pattern or custom regex
			if (is_string($rule)) {
					return $this->validateStringRule($fieldId, $fieldName, $value, $rule, $customErrorMessage);
			}

			// If rule is a callable, it's a custom validation function
			if (is_callable($rule)) {
					return $this->validateCallableRule($fieldId, $fieldName, $value, $rule, $customErrorMessage);
			}

			// If rule is an array, it should contain the validation and message
			if (is_array($rule) && isset($rule['validate']) && isset($rule['message'])) {
					return $this->validateArrayRule($fieldId, $fieldName, $value, $rule, $customErrorMessage);
			}

			// Invalid rule type
			throw new InvalidArgumentException("Invalid validation rule type");
    }

    private function validateStringRule(string $fieldId, string $fieldName, $value, string $rule, $customErrorMessage): bool {
        // Check if it's a predefined pattern
        if (isset(self::PATTERNS[$rule])) {
            $pattern = self::PATTERNS[$rule]['pattern'];
            $message = $customErrorMessage ?? self::PATTERNS[$rule]['message'];
        } else {
            // Treat as custom regex
            $pattern = $rule;
            $message = $customErrorMessage ?? "Value does not match the required pattern";
        }

        if (!preg_match($pattern, $value)) {
            $this->addError($fieldId, $fieldName, $message);
            return false;
        }

        return true;
    }

    private function validateCallableRule(string $fieldId, string $fieldName, $value, callable $rule, $customErrorMessage): bool {
        try {
            $result = $rule($value);
            if ($result !== true) {
                $message = $customErrorMessage ?? (is_string($result) ? $result : "Validation failed");
                $this->addError($fieldId, $fieldName, $message);
                return false;
            }
            return true;
        } catch (Exception $e) {
            $this->addError($fieldId, $fieldName, $customErrorMessage ?? $e->getMessage());
            return false;
        }
    }

    private function validateArrayRule(string $fieldId, string $fieldName, $value, array $rule, $customErrorMessage): bool {
        $validate = $rule['validate'];
        $message = $customErrorMessage ?? $rule['message'];

        if (is_callable($validate)) {
            $result = $validate($value);
            if ($result !== true) {
                $this->addError($fieldId, $fieldName, $message);
                return false;
            }
            return true;
        }

        if (is_string($validate) && !preg_match($validate, $value)) {
            $this->addError($fieldId, $fieldName, $message);
            return false;
        }

        return true;
    }

    private function addError(string $fieldId, string $fieldName, $message): void {
        if (!isset($this->errors[$fieldId])) {
            $this->errors[$fieldId] = [
                'fieldName' => $fieldName,
                'messages' => []
            ];
        }
        
        if (is_array($message)) {
            $this->errors[$fieldId]['messages'] = array_merge($this->errors[$fieldId]['messages'], $message);
        } else {
            $this->errors[$fieldId]['messages'][] = $message;
        }
    }

    public function getErrors(): array {
      return $this->errors;
    }

    public function getErrorHtml($resetLink = "", $message = ""): string {
			$errorHtml = "<div id='ErrorAlert' style='border: 1px solid #faebcc; background: #fcf8e3; color: #8a6d3b;'>";
			$errorHtml .= '<button 
					type="button" 
					style="cursor: pointer; 
									float: right;
									margin: 1rem;
									border: 1px solid #8a6d3b;
									border-radius: 50%;
									background: transparent; 
									color: #8a6d3b;
									width: 25px;
									height: 25px;
									display: flex;
									align-items: center;
									justify-content: center;
									font-size: 20px;
									box-shadow: 0 2px 4px rgba(0,0,0,0.1);
									transition: all 0.2s ease-in-out;"
					onmouseover="this.style.transform=\'scale(1.1)\'; this.style.boxShadow=\'0 4px 8px rgba(0,0,0,0.2)\';"
					onmouseout="this.style.transform=\'scale(1)\'; this.style.boxShadow=\'0 2px 4px rgba(0,0,0,0.1)\';"
					onclick="document.getElementById(\'ErrorAlert\').style.display = \'none\';">×</button>';
			$errorHtml .= "<div style='padding: 2rem;'>";
			$errorHtml .= "<div style='display:flex; justify-content: space-between'><h3 style='margin: 0; font-size: 18px;'>Validation Error</h3>";
	
			if($resetLink) {
				$errorHtml .= "<a href='" . htmlspecialchars($resetLink) . "' style='text-decoration: none; color: #8a6d3b;'>Reset Params</a>";
			}
	
			$errorHtml .= "</div><h4 style='text-align: left; font-weight: 500;'>" . ($message ? $message : "Please correct the following field errors and try again:") . "</h4>";
			$errorHtml .= "<ol style='padding-left: 20px; text-align: left; display:flex; flex-direction: column; gap: 0.75rem; line-height: 1.5;'>";
			
			foreach ($this->errors as $field => $error) {
					$fieldName = htmlspecialchars($error['fieldName']);
					foreach ($error['messages'] as $message) {
							// Allow specific HTML tags in the message
							$safeMessage = strip_tags($message, '<b><strong><i><em><br><ul><li><p><a>');
							$errorHtml .= "<li><strong>{$fieldName}:</strong> " . $safeMessage . "</li>";
					}
			}
	
			$errorHtml .= "</ol></div></div>";
	
			return $errorHtml;
	}
	}
?>