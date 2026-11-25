(function(window) {
	const FormValidator = {
		formFields: [
      {
        id: 'item_list_search',
        name: "Field",
        mandatory: false,
        rule: {
          regex: /^[0-9]+$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
			{
        id: 'item_value_search',
        name: "Search Keyword",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
			{
        id: 'item_id_search',
        name: "Item ID",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
			{
        id: 'item_name_search',
        name: "Item Name",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
			{
        id: 'item_value_search-TELUS',
        name: "Keyword TELUS",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
			{
        id: 'item_value_search-Koodo',
        name: "Keyword Koodo",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
			{
        id: 'item_value_search-PublicMobile',
        name: "Keyword PublicMobile",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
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

			return validationResult;
		}
	};
	window.ProjectDataValidator = FormValidator;
})(window);