(function(window) {
	const FormValidator = {
		formFields: [
      {
        id: 'projectname',
        name: "Project Name",
        mandatory: true,
        rule: {
          regex: /^[a-zA-Z0-9()\s-&]+$/,
          message: 'Invalid Project name. Can only contain alphanumeric, space, hyphen and brackets (-)'
        }
      },
      {
        id: 'device',
        name: "Device Type",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Only numeric values allowed'
        }
      },
      {
        id: 'prime',
        name: "Prime",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Only numeric values allowed'
        }
      },
      {
        id: 'oem',
        name: "OEM/Vendor",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Only numeric values allowed'
        }
      },
      {
        id: 'model',
        name: "Model Name",
        mandatory: false,
        rule: {
          regex: /^[a-zA-Z0-9()\s-&]+$/,
          message: 'Invalid Model name. Can only contain alphanumeric, space, hyphen and brackets (-)'
        }
      },
      {
        id: 'model_number',
        name: "Model Number",
        mandatory: false,
        rule: {
          regex: /^[a-zA-Z0-9()\s-&]+$/,
          message: 'Invalid Model name. Can only contain alphanumeric, space, hyphen and brackets (-)'
        }
      },
      {
        id: 'trp',
        name: "TRP Tool Project Name",
        mandatory: false,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Only numeric values allowed'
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

			return validationResult;
		}
	};
	window.AddProjectValidator = FormValidator;
})(window);