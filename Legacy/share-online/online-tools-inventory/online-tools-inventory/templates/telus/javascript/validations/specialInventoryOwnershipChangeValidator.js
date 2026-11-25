(function(window) {
// Example with form validation
	const FormValidator = {
		formFields: [
      {
        id: 'asset_list',
        name: "Asset List",
        mandatory: true,
        rule: {
          regex: null,
          message: ''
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
        id: 'date_given_out',
        name: "Date given out",
        mandatory: false,
        rule: {
          regex: /^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/,
          message: 'Invalid return date format. Expected format: YYYY-MM-DD'
        }
      },
			{
        id: 'date_expected_return',
        name: "Expected Return Date",
        mandatory: false,
        rule: {
          regex: /^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/,
          message: 'Invalid return date format. Expected format: YYYY-MM-DD'
        }
      },
      {
        id: 'business_case',
        name: "Business case",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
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
    checkSecurityPatterns(value, fieldName) {
			const securityChecks = [];

			// Check for script injection attempts
			if (!this.securityPatterns.script.regex.test(value)) {
				securityChecks.push(`${fieldName}: ${this.securityPatterns.script.message}`);
			}

			return securityChecks;
		},
		getDeviceList() {
      return Array.from(document.querySelectorAll('.list-item')).map(obj => obj.textContent);
    },
		isFieldEmpty(fieldId, value) {
			if(fieldId === 'asset_list') {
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
	window.SpecialInventoryOwnershipChangeValidator = FormValidator;
})(window);