(function(window) {
	const FormValidator = {
		formFields: [
      {
        id: 'name',
        name: "Group Name",
        mandatory: true,
        rule: {
          regex: /^[A-Za-z ]+$/,
          message: 'Invalid group name. Names can only contain alphabets, and space.'
        }
      },
      {
        id: 'admin_access',
        name: "Admin Access",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'tier_access',
        name: "Tier Access",
        mandatory: false,
        rule: {
          regex: /^(1,2,3,4,5,7,8,9|6|1,2,3,4,5,6,7,8,9)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'show_all',
        name: "Show All Projects",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'delete',
        name: "Delete Project",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'pc_v',
        name: "Modify PC-V",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'audit_data',
        name: "Audit Data",
        mandatory: false,
        rule: {
          regex: /^(None|RO|RW)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'add',
        name: "Add New Project",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'close',
        name: "Close Project",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'show_lte_bands_table',
        name: "Show Bands Info Tabs",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'summary_tab',
        name: "Summary",
        mandatory: false,
        rule: {
          regex: /^(HIDE|RO|RW)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'additional_information_tab',
        name: "Additional Information",
        mandatory: false,
        rule: {
          regex: /^(HIDE|RO|RW)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'trp_tab',
        name: "TRP",
        mandatory: false,
        rule: {
          regex: /^(HIDE|RO|RW)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'show_history',
        name: "Show History Tab",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'device_specification_tab',
        name: "Device Specification",
        mandatory: false,
        rule: {
          regex: /^(HIDE|RO|RW)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'project_assets_tab',
        name: "Project Assets",
        mandatory: false,
        rule: {
          regex: /^(HIDE|RO|RW)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'scope_matrix_tab',
        name: "Scope Matrix",
        mandatory: false,
        rule: {
          regex: /^(HIDE|RO|RW)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'design_package_tab',
        name: "Design Package",
        mandatory: false,
        rule: {
          regex: /^(HIDE|RO|RW)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'show_device_family',
        name: "Show Device Family Tab",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'schedule',
        name: "Access Project Schedule",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'schedule_overview',
        name: "Schedule Overview",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'search',
        name: "Project Data Search Functions",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'parser',
        name: "Standalone Log Parser",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'asbuilt_view',
        name: "Access Permission",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'asbuilt_reports',
        name: "Reports",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'asbuilt_show_hidden_projects',
        name: "Show Hidden Projects",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
          message: 'Invalid selection. Please select an option from the dropdown menu.'
        }
      },
      {
        id: 'asbuilt_add',
        name: "Add Project",
        mandatory: false,
        rule: {
          regex: /^(0|1)$/,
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
	window.AddGroupValidator = FormValidator;
})(window);