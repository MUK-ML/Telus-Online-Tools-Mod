(function(window) {
	const FormValidator = {
		formFields: [
      {
        id: 'asset_list',
        name: "Device List",
        mandatory: true,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'date_expected_return',
        name: "Expected Return Date",
        mandatory: true,
        rule: {
          regex: /^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/,
          message: 'Invalid return date format. Expected format: YYYY-MM-DD'
        }
      },
      {
        id: 'business_case',
        name: "Business case",
        mandatory: true,
        rule: {
          regex: /^[a-zA-Z0-9 ]+$/,
          message: 'Invalid value for business case. Can only contain alphanumeric characters and spaces'
        }
      },
      {
        id: 'comments',
        name: "Comments",
        rule: {
          regex: '',
          message: ''
        }
      }
    ],
    securityPatterns: {
			sql: {
				regex: /^(?!.*[-;'"\\<>]|.*\b(SELECT|INSERT|UPDATE|DELETE|DROP|UNION|ALTER)\b).*$/i,
				message: 'Input contains potentially unsafe SQL characters or keywords'
			},
			script: {
				regex: /^(?!.*<script>|.*<\/script>).*$/i,
				message: 'Input contains script tags which are not allowed'
			}
		},
    getDeviceList() {
      return Array.from(document.querySelectorAll('.list-id')).map(obj => obj.textContent);
    },
    checkSecurityPatterns(value, fieldName) {
			const securityChecks = [];

			// // Check for SQL injection attempts
			// if (!this.securityPatterns.sql.regex.test(value)) {
			// 	securityChecks.push(`${fieldName}: ${this.securityPatterns.sql.message}`);
			// }

			// Check for script injection attempts
			if (!this.securityPatterns.script.regex.test(value)) {
				securityChecks.push(`${fieldName}: ${this.securityPatterns.script.message}`);
			}

			return securityChecks;
		},
		isFieldEmpty(fieldId, value) {
      if(fieldId === 'asset_list') {
        console.log(fieldId);
        return this.getDeviceList().length === 0;
      }
			return value === "" || value === null || value === undefined || value === 0 || value === "0";
		},
		validate() {
			const validationResult = {
				isValid: true,
				errors: []
			};

			this.formFields.forEach(field => {
        const {
          id, 
          name: fieldName,
					mandatory,
          rule: {
            regex, 
            message
          }
        } = field;
        
				const inputElement = document.getElementById(id);
				if (!inputElement) {
					console.error(`Element with id '${id}' not found`);
					return;
				}
				
				const value = inputElement.value?.trim();
        
        // Check if field is empty
				if (mandatory && this.isFieldEmpty(id, value)) {
					validationResult.isValid = false;
					validationResult.errors.push(`${fieldName} is required.`);
					return;
				}
				
				// Security checks
				if (!this.isFieldEmpty(id, value)) {
					const securityErrors = this.checkSecurityPatterns(value, fieldName);
					if (securityErrors.length > 0) {
						validationResult.isValid = false;
						validationResult.errors.push(...securityErrors);
						return;
					}
				}

				if (!mandatory && this.isFieldEmpty(value)) {
					return;
				}        
        // Field-specific validation
				if (regex && !regex.test(value)) {
					validationResult.isValid = false;
					validationResult.errors.push(`${fieldName}: ${message}`);
				}
			});

			return validationResult;
		}
	};
	window.SignoutRequestFormValidator = FormValidator;
})(window);