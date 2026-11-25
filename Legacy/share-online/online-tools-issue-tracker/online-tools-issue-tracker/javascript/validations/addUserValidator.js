(function(window) {
	const FormValidator = {
		formFields: [
      {
        id: 'group_id',
        name: "User group",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select a valid option from the dropdown menu.'
        }
      },
      {
        id: 'firstname',
        name: "First Name",
        mandatory: true,
        rule: {
          regex: /^[a-zA-Z'-]+$/,
          message: 'Invalid first name. Names can only contain alphabets, hyphens, and apostrophes.'
        }
      },
      {
        id: 'lastname',
        name: "Last Name",
        mandatory: true,
        rule: {
          regex: /^[a-zA-Z'-]+$/,
          message: 'Invalid last name. Names can only contain alphabets, hyphens, and apostrophes.'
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
        name: "User Enabled/Disabled",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Value can be 1 (Enabled) 0 (Disabled)'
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

      // Check project selected
      const selectedProjects = Array.from(document.querySelectorAll('input[name="projects[]"]:checked')).map(checkbox => checkbox.value);
      if(!selectedProjects.every(projectId => !isNaN(projectId))) {
        validationResult.isValid = false;
        validationResult.errors.push(`Projects: Invalid selection. Please select from the available options.`);
      }

			return validationResult;
		}
	};
	window.AddUserValidator = FormValidator;
})(window);