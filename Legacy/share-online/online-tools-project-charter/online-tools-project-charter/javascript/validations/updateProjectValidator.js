(function(window) {
	const FormValidator = {
		formFields: [
      {
        id: 'consumer',
        name: "Consumer",
        mandatory: true,
        rule: {
          regex: /^(consumer|M2M)$/,
          message: 'Invalid selection. Please select from the drop down list.'
        }
      },
      {
        id: 'processing_type',
        name: "Processing Type",
        mandatory: true,
        rule: {
          regex: /^(Testing|Documentation Record Only)$/,
          message: 'Invalid selection. Can be either Yes or No'
        }
      },
      {
        id: 'tier',
        name: "Tier",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select from the drop down list.'
        }
      },
      {
        id: 'vendor',
        name: "Vendor",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select from the drop down list.'
        }
      },
      {
        id: 'model_name',
        name: "Model Name",
        mandatory: true,
        rule: {
          regex: /^(?!.*<script\b[^>]*>).*$/i,
          message: 'No script tags allowed'
        }
      },
      {
        id: 'oem_codename',
        name: "OEM Codename",
        mandatory: true,
        rule: {
          regex: /^(?!.*<script\b[^>]*>).*$/i,
          message: 'No script tags allowed'
        }
      },
      {
        id: 'msa',
        name: "MSA Signed",
        mandatory: true,
        rule: {
          regex: /^(SIGNED|NOT SIGNED)$/,
          message: 'Invalid selection. Can be either Signed or Not Signed.'
        }
      },
      {
        id: 'nda',
        name: "NDA Signed",
        mandatory: true,
        rule: {
          regex: /^(SIGNED|NOT SIGNED)$/,
          message: 'Invalid selection. Can be either Signed or Not Signed.'
        }
      },
      {
        id: 'platform',
        name: "Platform",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select a platform from the drop down list.'
        }
      },
      {
        id: 'device_category',
        name: "Device Category",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select a category from the drop down list.'
        }
      },
      {
        id: 'device_type',
        name: "Device Type",
        mandatory: true,
        rule: {
          regex: /^[a-zA-Z0-9 ]+$/,
          message: 'Invalid selection. Select an option from the list'
        }
      },
      {
        id: 'project_type',
        name: "Project Type",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Select an option from the list'
        }
      },
      {
        id: 'release_type',
        name: "Maintenance Release Type",
        mandatory: false,
        rule: {
          regex: /^(Not Applicable|Bug Fix-MR|OS-MR|SMR|MR-VoLTE Enablement|MR-Technology Enablement|MR-Out Of Box)$/,
          message: 'Invalid selection. Select an option from the list'
        }
      },
      {
        id: 'details',
        name: "Project Details",
        mandatory: true,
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
    getCategoriesList () {
      const selectBox = document.getElementById("categories");
      const selectedOptions = Array.from(selectBox.selectedOptions);
      const selectedValues = selectedOptions.map(option => option.value);
      return selectedValues;
    },
		isFieldEmpty(fieldId, value) {
      if(fieldId === 'categories') {
        return this.getCategoriesList().length === 0;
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

      // checking all input text fields and text area and see if any of them have script tags
      let errorFields = [];
      const inputs = document.querySelectorAll('input[type="text"], textarea');

      inputs.forEach(input => {
        if (input.value && /<\s*script\b[^>]*>/i.test(input.value)) {
          errorFields.push(input.name || input.id); // Use name if available, else use ID
        }
      });
      if(errorFields.length > 0) {
        validationResult.isValid = false;
        errorFields.forEach(field => {
          const fieldMatch = field.match(/\[(\d+)\]/);
          if(fieldMatch) {
            const fieldID = fieldMatch[1];
            const column = field.includes('col_1') ? 'Device' : 'Comments';
            validationResult.errors.push(`ID ${fieldID} - Under ${column} Column: ${this.securityPatterns.script.message}`);
          }
        }
        );
      }

			return validationResult;
		}
	};
	window.UpdateProjectValidator = FormValidator;
})(window);