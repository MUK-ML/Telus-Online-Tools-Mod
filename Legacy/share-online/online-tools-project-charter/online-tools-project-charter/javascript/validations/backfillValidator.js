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
        id: 'oem_id',
        name: "OEM",
        mandatory: true,
        rule: {
          regex: /^[0-9]+$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
			{
        id: 'project_id',
        name: "Project",
        mandatory: true,
        rule: {
          regex: /^[0-9]+$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
			{
        id: 'source_project_id',
        name: "Source Release",
        mandatory: true,
        rule: {
          regex: /^[0-9]+$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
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
		validate(type) {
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

			// Validate target release
			if(type === 'BACKFILL') {
				const selectedReleases = Array.from(document.querySelectorAll('input[name="target_project_ids[]"]:checked')).map(checkbox => checkbox.value);
				
				// Check if any of the target source were selected
				if(selectedReleases.length === 0) {
					validationResult.isValid = false;
					validationResult.errors.push(`Target Release is required`);
				}
				
				// Check if all of the selected values are numeric
				const allNumeric = selectedReleases.every(release => /^\d+$/.test(release));
				if(!allNumeric) {
					validationResult.isValid = false;
					validationResult.errors.push(`Target Release: Invalid selection. Please select an option from the dropdown menu.`);
				}
			}

			return validationResult;
		}
	};
	window.BackFillValidator = FormValidator;
})(window);