(function(window) {
	const FormValidator = {
		formFields: [
      {
        id: 'group',
        name: "User group",
        mandatory: false,
        rule: {
          regex: /^[1-2]$/,
          message: 'User group ID cna either be 1 (Inventory User) or 2 (System Administrator)'
        }
      },
			{
        id: 'asset_list',
        name: "Users List",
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
		checkForChanges() {
			// First check if Group is selected
			const group = document.getElementById('group').value;
			const optionIds = ["delivery-enabled", "delivery-disabled", "status-enabled", "status-disabled"];
			const anyOptionSelected = optionIds.some(id => document.getElementById(id) && document.getElementById(id).checked);
			return (group != 0 || anyOptionSelected);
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

			// Custom validation to see if any changes were selected
      if(this.getAssetList().length > 0 && !this.checkForChanges()) {
        validationResult.isValid = false;
				validationResult.errors.push("No changes were found. Please make a selection to apply updates to the selected users.");
      }

			return validationResult;
		}
	};
	window.EditUsersValidator = FormValidator;
})(window);