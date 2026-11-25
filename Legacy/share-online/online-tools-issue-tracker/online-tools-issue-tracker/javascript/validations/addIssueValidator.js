(function(window) {
	const FormValidator = {
		formFields: [
      {
        id: 'project_id',
        name: "Project Id",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid Project Id. Only numeric values allowed'
        }
      },
      {
        id: 'reported_by',
        name: "Reported By",
        mandatory: true,
        rule: {
          regex: /^[a-zA-Z'-\s]+$/,
          message: 'Invalid name. Names can only contain alphabets, hyphens, and apostrophes'
        }
      },
      {
        id: 'brief',
        name: "Brief",
        mandatory: true,
        rule: {
          regex: "",
          message: ""
        }
      },
      {
        id: 'technical_description',
        name: "Description",
        mandatory: true,
        rule: {
          regex: "",
          message: ""
        }
      },
      {
        id: 'category_id',
        name: "Category",
        mandatory: true,
        rule: {
          regex: /^(1|2|3|4)$/,
          message: 'Invalid selection. Please select an option form the dropdown menu.'
        }
      },
      {
        id: 'functional_area_id',
        name: "Functional Area",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid Functional Area ID. Only numeric values allowed'
        }
      },
      {
        id: 'date_discovered',
        name: "Date Discovered",
        mandatory: true,
        rule: {
          regex: /^(0[1-9]|[12][0-9]|3[01])\/(0[1-9]|1[0-2])\/(19|20)\d{2}$/,
          message: 'Invalid Date. Expected DD/MM/YYYY format.'
        }
      },
      {
        id: 'date_closed',
        name: "Date Closed",
        mandatory: false,
        rule: {
          regex: /^(0[1-9]|[12][0-9]|3[01])\/(0[1-9]|1[0-2])\/(19|20)\d{2}$/,
          message: 'Invalid Date. Expected DD/MM/YYYY format.'
        }
      },
      {
        id: 'fixed_phase_id',
        name: "Fixed in phase",
        mandatory: false,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid ID. Only numeric values allowed'
        }
      },
      {
        id: 'fixed_sw_version',
        name: "Fixed in SW Version",
        mandatory: false,
        rule: {
          regex: "",
          message: ''
        }
      },
      {
        id: 'future_fix',
        name: "Future Fix",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option form the dropdown menu.'
        }
      },
      {
        id: 'waived_by',
        name: "Waived By",
        mandatory: false,
        rule: {
          regex: "",
          message: ''
        }
      },
      {
        id: 'waived_phase_id',
        name: "Waived in Phase",
        mandatory: false,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select an option form the dropdown menu.'
        }
      },
      {
        id: 'found_phase_id',
        name: "Found in phase",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid Found in phase ID. Only numeric values allowed'
        }
      },
      {
        id: 'found_sw_version',
        name: "Found in software version",
        mandatory: true,
        rule: {
          regex: "",
          message: ''
        }
      },
      {
        id: 'found_hw_version',
        name: "Found in hardware version",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'test_case',
        name: "Test case number",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'technology_id',
        name: "Technology Id",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid selection. Please select an option form the dropdown menu.'
        }
      },
      {
        id: 'band_id',
        name: "Band",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid Band ID. Only numeric values allowed'
        }
      },
      {
        id: 'carrier_id',
        name: "Carrier/Network",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Invalid Carrier/Network ID. Only numeric values allowed'
        }
      },
      {
        id: 'technical_impact',
        name: "Technical Impact",
        mandatory: true,
        rule: {
          regex: /^(1|2|3)$/,
          message: 'Invalid selection. Please select an option form the dropdown menu.'
        }
      },
      {
        id: 'telus_impact_description',
        name: "TELUS Impact Description",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'client_impact_description',
        name: "Client Impact Description",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'reporter_comments',
        name: "Reporter Comments",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'potential_workaround',
        name: "Work Around",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'likelihood_comments',
        name: "Likelihood of Occurring",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'telus_actions',
        name: "TELUS Activities/Comments",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'isv_actions',
        name: "ISV Activities/Comments",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'oem_actions',
        name: "OEM Actions/Comments",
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

      // Check Multibrands
      const brandsSelected = Array.from(document.querySelectorAll('input[name="brand[]"]:checked'))
      .map(checkbox => checkbox.value);
      if(brandsSelected.length === 0) {
        validationResult.isValid = false;
				validationResult.errors.push(`Multi-Brands is Required.`);
      } else if(!brandsSelected.every(brand => !isNaN(brand))) {
        validationResult.isValid = false;
				validationResult.errors.push(`Multi-Brands: Invalid selection. Please select from the options available.`);
      }

			return validationResult;
		}
	};
	window.AddIssueValidator = FormValidator;
})(window);