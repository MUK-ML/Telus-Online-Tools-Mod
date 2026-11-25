(function(window) {
	const FormValidator = {
		formFields: [
      {
        id: 'employee',
        name: "Employee",
        mandatory: true,
        rule: {
          regex: /^[a-zA-Z0-9 ]+$/,
          message: 'Employee name should contain only letters, numbers, and spaces'
        }
      },
      {
        id: 'vendor_id',
        name: "Vendor",
        mandatory: false,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select and option from the dropdown menu.'
        }
      },
      {
        id: 'tech_id',
        name: "Technology",
        mandatory: false,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select and option from the dropdown menu.'
        }
      },
      {
        id: 'type_id',
        name: "Unit type",
        mandatory: false,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select and option from the dropdown menu.'
        }
      },
      {
        id: 'carrier_id',
        name: "Carrier Name",
        mandatory: false,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select and option from the dropdown menu.'
        }
      },
      {
        id: 'release_id',
        name: "Release",
        mandatory: false,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select and option from the dropdown menu.'
        }
      },
      {
        id: 'model_id',
        name: "Model",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select and option from the dropdown menu.'
        }
      },
      {
        id: 'software_release',
        name: "Software release",
        mandatory: false,
        rule: {
          regex: /^[a-zA-Z0-9_\s.\[\]()\-\/\\ :]+$/,
          message: 'Invalid selection. Please select and option from the dropdown menu.'
        }
      },
      {
        id: 'qt',
        name: "Quantity",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Quantity must contain only numbers'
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
		isFieldEmpty(value) {
			return value === "" || value === null || value === undefined || value === 0 || value === "0";
		},
		validate() {
			const validationResult = {
				isValid: true,
				errors: []
			};

			this.formFields.forEach(field => {
				const inputElement = document.getElementById(field.id);
				if (!inputElement) {
					console.error(`Element with id '${field.id}' not found`);
					return;
				}
				
				const value = inputElement.value.trim();
				const fieldName = field.name;

				// Check if field is empty
        if (field.mandatory && this.isFieldEmpty(value)) {
					validationResult.isValid = false;
					validationResult.errors.push(`${fieldName} is required.`);
					return;
				}

				if (!field.mandatory && this.isFieldEmpty(value)) {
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
				if (!field.rule.regex.test(value)) {
					validationResult.isValid = false;
					validationResult.errors.push(`${fieldName}: ${field.rule.message}`);
				}
			});

			return validationResult;
		}
	};
	window.SignoutFormValidator = FormValidator;
})(window);