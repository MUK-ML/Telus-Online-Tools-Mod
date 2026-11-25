(function(window) {
	const FormValidator = {
		formFields: [
      {
        id: 'item_name',
        name: "Item Name",
        mandatory: true,
        rule: {
          regex: "",
          message: ''
        }
      },
      {
        id: 'category_id',
        name: "Category",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select from the drop down list.'
        }
      },
      {
        id: 'description',
        name: "Description",
        mandatory: true,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'properties',
        name: "Properties",
        mandatory: true,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'mandatory',
        name: "Mandatory",
        mandatory: false,
        rule: {
          regex: /^[01]$/,
          message: 'Invalid selection. Please select from the drop down list.'
        }
      },
      {
        id: 'data_verification',
        name: "Data Verification (PC-V)",
        mandatory: false,
        rule: {
          regex: /^[01]$/,
          message: 'Invalid selection. Please select from the drop down list.'
        }
      },
      {
        id: 'audit_data_verification',
        name: "Audit Data (Mandatory)",
        mandatory: false,
        rule: {
          regex: /^[01]$/,
          message: 'Invalid selection. Please select from the drop down list.'
        }
      },
      {
        id: 'mr_only',
        name: "MR Only",
        mandatory: false,
        rule: {
          regex: /^[01]$/,
          message: 'Invalid selection. Please select from the drop down list.'
        }
      },
      {
        id: 'enabled',
        name: "Status)",
        mandatory: false,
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
			return +value === 0 || value === "" || value === null || value === undefined;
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

      // Check if Tier is selected
      const tiersSelected = Array.from(document.querySelectorAll('input[name="tiers[]"]:checked')).map(checkbox => checkbox.value);
      if(tiersSelected.length === 0) {
        validationResult.isValid = false;
				validationResult.errors.push(`Tiers is required.`);
      }

      if(!tiersSelected.every(tier => !isNaN(tier))) {
        validationResult.isValid = false;
				validationResult.errors.push(`Tiers: Invalid selection. Please select from the available options.`);
      }
      
      // Check if Device Category is selected
      const categoriesSelected = Array.from(document.querySelectorAll('input[name="device_categories[]"]:checked')).map(checkbox => checkbox.value);
      if(categoriesSelected.length === 0) {
        validationResult.isValid = false;
				validationResult.errors.push(`Device Category is required.`);
      }

      if(!categoriesSelected.every(category => !isNaN(category))) {
        validationResult.isValid = false;
				validationResult.errors.push(`Device Category: Invalid selection. Please select from the available options.`);
      }
      
      // Check if Platform is selected
      const platformsSelected = Array.from(document.querySelectorAll('input[name="platforms[]"]:checked')).map(checkbox => checkbox.value);
      if(platformsSelected.length === 0) {
        validationResult.isValid = false;
				validationResult.errors.push(`Platform is required.`);
      }

      if(!platformsSelected.every(platform => !isNaN(platform))) {
        validationResult.isValid = false;
				validationResult.errors.push(`Platform: Invalid selection. Please select from the available options.`);
      }

      //if PC-V=Yes, then Mandatory should also be yes.
			if (document.getElementById('data_verification').value === "1" && document.getElementById('mandatory').value === "0") {
        validationResult.isValid = false;
				validationResult.errors.push(`Mandatory: This field requires Data Verification (PC-V). Please modify this field to "Yes"`);
			}

			return validationResult;
		}
	};
	window.AddCategoryValidator = FormValidator;
})(window);