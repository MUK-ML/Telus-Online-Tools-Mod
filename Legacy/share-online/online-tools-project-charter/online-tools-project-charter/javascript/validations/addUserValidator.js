(function(window) {
	const FormValidator = {
		formFields: [
      {
        id: 'group',
        name: "User group",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select from the drop down list.'
        }
      },
      {
        id: 'first_name',
        name: "First Name",
        mandatory: true,
        rule: {
          regex: /^[a-zA-Z'-]+$/,
          message: 'Invalid first name. Names can only contain alphabets, hyphens, and apostrophes.'
        }
      },
      {
        id: 'last_name',
        name: "Last Name",
        mandatory: true,
        rule: {
          regex: /^[a-zA-Z'-]+$/,
          message: 'Invalid last name. Names can only contain alphabets, hyphens, and apostrophes.'
        }
      },
      {
        id: 'company',
        name: "Company Name",
        mandatory: true,
        rule: {
          regex: /^[a-zA-Z'\s-]+$/,
          message: 'Invalid company name. Names can only contain alphabets, hyphens, space, and apostrophes.'
        }
      },
      {
        id: 'role',
        name: "Role",
        mandatory: false,
        rule: {
          regex: /^[a-zA-Z'\s-]+$/,
          message: 'Invalid company name. Names can only contain alphabets, hyphens, space, and apostrophes.'
        }
      },
      {
        id: 'email',
        name: "Email Address",
        mandatory: true,
        rule: {
          regex: /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/,
          message: 'Invalid email address. Please provide a valid email in the format: example@domain.com.'
        }
      },
      {
        id: 'enabled',
        name: "Account Status",
        mandatory: true,
        rule: {
          regex: /^[01]$/,
          message: 'Invalid selection. Please select from the drop down list.'
        }
      },
      {
        id: 'admin',
        name: "Admin Access",
        mandatory: true,
        rule: {
          regex: /^[01]$/,
          message: 'Invalid selection. Please select from the drop down list.'
        }
      },
      {
        id: 'wo_manager',
        name: "Work Order Manager",
        mandatory: true,
        rule: {
          regex: /^[01]$/,
          message: 'Invalid selection. Please select from the drop down list.'
        }
      }
    ],
		securityPatterns: {
			script: {
				regex: /(?:<script|<\/script|&lt;script|&lt;\/script|&#60;script|&#60;\/script|&#x3c;script|&#x3c;\/script).*?(?:>|&gt;|&#62;|&#x3e;)/i,
				message: 'Input contains script tags which are not allowed'
			}
		},
    checkSecurityPatterns(value, fieldName) {
			const securityChecks = [];

			// Check for script injection attempts
			if (this.securityPatterns.script.regex.test(value)) {
				securityChecks.push(`${fieldName}: ${this.securityPatterns.script.message}`);
			}

			return securityChecks;
		},
		isFieldEmpty(fieldId, value) {
			return value === "" || value === null || value === undefined;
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

      // check for stakeholder groups
      const stakeholderCheckboxes = document.querySelectorAll('input[name="stakeholder[]"]:checked');
      const selectedValues = Array.from(stakeholderCheckboxes).map(checkbox => checkbox.value);
      if(selectedValues.length) {
        const allNumbers = selectedValues.every(value => !isNaN(value));
        if(!allNumbers) {
          validationResult.errors.push('Invalid stakeholder group ID. Numeric value allowed.');
          validationResult.isValid = false;
        }
      }

			return validationResult;
		}
	};
	window.AddUserValidator = FormValidator;
})(window);