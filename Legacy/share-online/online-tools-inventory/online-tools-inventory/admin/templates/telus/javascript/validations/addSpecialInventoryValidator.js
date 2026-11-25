(function(window) {
// Example with form validation
	const FormValidator = {
		formFields: [
      {
        id: 'special_inventory_name',
        name: "Inventory Name",
        mandatory: true,
        rule: {
          regex: /^[a-zA-Z0-9\s\-\/]+$/,
          message: 'Invalid Inventory name. Names can only contain alphabets, numbers, space, hyphens(-), forward slash(/)'
        }
      },
      {
        id: 'special_inventory_manager',
        name: "Inventory Manager",
        mandatory: true,
        rule: {
          regex: '',
          message: ''
        }
      },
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
		getInventoryManagerList() {
			const checkboxes = document.querySelectorAll('input[name="special_inventory_manager[]"]:checked');
			const checkedValues = Array.from(checkboxes).map(checkbox => checkbox.value);
			return checkedValues;
		},
		isFieldEmpty(fieldId, value) {
			if(fieldId === "special_inventory_manager") {
				return this.getInventoryManagerList().length === 0;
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
				console.log(fieldName, this.isFieldEmpty(id, value));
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
	window.AddSpecialInventoryValidator = FormValidator;
})(window);