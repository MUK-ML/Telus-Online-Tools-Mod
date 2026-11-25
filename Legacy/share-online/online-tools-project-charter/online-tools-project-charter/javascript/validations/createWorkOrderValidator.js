(function(window) {
	const FormValidator = {
		formFields: [
      {
        id: 'project',
        name: "Related Project",
        mandatory: true,
        rule: {
          regex: /^-?\d+(\.\d+)?$/,
          message: "Invalid selection. Please select a option from the dropdown menu."
        }
      },
      {
        id: 'custom_project_name',
        name: "Project Name",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'date-start',
        name: "Start Date",
        mandatory: true,
        rule: {
          regex: /^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/,
          message: 'Invalid date. Must be of format YYYY-MM-DD'
        }
      },
      {
        id: 'date-end',
        name: "End Date",
        mandatory: true,
        rule: {
          regex: /^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/,
          message: 'Invalid date. Must be of format YYYY-MM-DD'
        }
      },
      {
        id: 'price',
        name: "Price",
        mandatory: true,
        rule: {
          regex: /^[\d,\.]+$/,
          message: 'Invalid price. Only numeric values allowed.'
        }
      },
      {
        id: 'po_id',
        name: "Purchase Order#",
        mandatory: false,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid Purchase Order ID. Only numeric values allowed'
        }
      },
      {
        id: 'details',
        name: "WO Details",
        mandatory: true,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'comments',
        name: "WO Comments",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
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
    isValidEmailList(input) {
      const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}(,\s*[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})*$/;
      return emailRegex.test(input);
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
        console.log(fieldName, value);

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

      // Check for TO email address
      const valueToEmailAddress = document.querySelector('textarea[name="to_other"]').value;
      if(valueToEmailAddress && !this.isValidEmailList(valueToEmailAddress)) {
        validationResult.isValid = false;
        validationResult.errors.push(`To Others address: Invalid format: Ensure emails are correctly formatted and separated by commas (e.g., user@example.com, another@domain.com).`);
      }
      
      // Check for CC email address
      const valueCcEmailAddress = document.querySelector('textarea[name="cc_other"]').value;
      if(valueCcEmailAddress && !this.isValidEmailList(valueCcEmailAddress)) {
        validationResult.isValid = false;
        validationResult.errors.push(`Cc Others address: Invalid format: Ensure emails are correctly formatted and separated by commas (e.g., user@example.com, another@domain.com).`);
      }
      
      // Check for CC email address
      const valueBccEmailAddress = document.querySelector('textarea[name="bcc_other"]').value;
      if(valueBccEmailAddress && !this.isValidEmailList(valueBccEmailAddress)) {
        validationResult.isValid = false;
        validationResult.errors.push(`Bcc Others address: Invalid format: Ensure emails are correctly formatted and separated by commas (e.g., user@example.com, another@domain.com).`);
      }

      // Check if lab lead is selected
      const leadSelected = document.querySelector('input[name="lab_lead"]:checked')?.value;
      if(!leadSelected) {
        validationResult.isValid = false;
        validationResult.errors.push(`External Lab Leads: Please select a lab lead.`);
      }
      if(leadSelected && isNaN(leadSelected)) {
        validationResult.isValid = false;
        validationResult.errors.push(`External Lab Leads: Invalid selection. Please select from one of the available options.`);
      }

			return validationResult;
		}

    


	};
	window.CreateWorkOrderValidator = FormValidator;
})(window);