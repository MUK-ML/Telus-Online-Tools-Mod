(function(window) {
	const FormValidator = {
		formFields: [
      {
        id: 'asset_number',
        name: "Asset ID",
        mandatory: false,
        rule: {
          regex: /^[0-9]+$/,
          message: 'Asset ID should only contain numbers with no spaces.'
        }
      },
      {
        id: 'user_id',
        name: "Employee",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'date_received',
        name: "Given out date",
        mandatory: true,
        rule: {
          regex: /^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/,
          message: 'Invalid date format. Must be in YYYY-MM-DD format'
        }
      },
      {
        id: 'date_expected_return',
        name: "Expected return date",
        mandatory: true,
        rule: {
          regex: /^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/,
          message: 'Invalid date format. Must be in YYYY-MM-DD format'
        }
      },
      {
        id: 'business_case',
        name: "Business Case",
        mandatory: false,
        rule: {
          regex: null,
          message: ''
        }
      },
      {
        id: 'comments',
        name: "Comments",
        mandatory: false,
        rule: {
          regex: null,
          message: ''
        }
      },
      {
        id: 'asset_list',
        name: "Asset List",
        mandatory: true,
        rule: {
          regex: null,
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
    getAssetList() {
      return Array.from(document.querySelectorAll('.list-item')).map(obj => obj.textContent);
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
        return this.getAssetList().length === 0;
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
        
				if (!mandatory && this.isFieldEmpty(id, value)) {
          return;
				}
        
				// Security checks
				const securityErrors = this.checkSecurityPatterns(value, fieldName);
				if (securityErrors.length > 0) {
          validationResult.isValid = false;
					validationResult.errors.push(...securityErrors);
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
	window.SignoutAssetValidator = FormValidator;
})(window);