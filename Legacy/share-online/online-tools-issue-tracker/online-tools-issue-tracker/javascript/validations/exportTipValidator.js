(function(window) {
	const FormValidator = {
		formFields: [
      {
        id: 'phase',
        name: "<strong>TIP Information - </strong> Phase",
        mandatory: false,
        rule: {
          regex: /^[a-zA-Z0-9]+$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'tip_scope',
        name: "<strong>TIP Information Tab - Scope</strong>",
        mandatory: true,
        rule: {
          regex: "",
          message: ""
        }
      },
      {
        id: 'tip_info',
        name: "<strong>TIP Information Tab - General Information</strong>",
        mandatory: true,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'tip_comment',
        name: "<strong>TIP Information Tab - Comments</strong>",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'sw_version',
        name: "<strong>Release Tab - Firmware Version</strong>",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'sw_version',
        name: "<strong>Release Tab - Hardware Version</strong>",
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
		isFieldEmpty(fieldId, value) {
			return +value === 0 || value === "" || value === null || value === undefined;
		},
    checkIssuesTableForScriptTag() {
      const table = document.getElementById('list-table');
      const rows = table.getElementsByTagName('tr');
      let errors = [];
      
      // Column headers mapping
      const columnHeaders = {
        2: "Client Impact Description",
        3: "Likelihood of Occurring",
        4: "Work Around"
      };
      
      // Iterate through each row (skip header row)
      for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');
        
        // Get issue ID from first column
        const issueId = cells[0].textContent.trim();
        
        // Check columns 3, 4, and 5
        [2, 3, 4].forEach(colIndex => {
          const textField = cells[colIndex].getElementsByTagName('textarea')[0];
          if (textField && this.securityPatterns.script.regex.test(textField.value)) {
            errors.push(`<strong>Preview Issue Tab - Issue #${issueId}</strong>: <i>${columnHeaders[colIndex]}</i> has script tag which is not allowed`);
          }
        });
      }
      
      return errors;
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

      // Validate preview issues Tab
      const issuesTableErrors = this.checkIssuesTableForScriptTag();
      if (issuesTableErrors.length > 0) {
        validationResult.isValid = false;
        validationResult.errors = issuesTableErrors.concat(validationResult.errors);
      }

			return validationResult;
		}
	};
	window.ExportTipValidator = FormValidator;
})(window);