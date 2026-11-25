(function(window) {
	const FormValidator = {
		formFields: [
      {
        id: 'asset_number',
        name: "Asset ID",
        mandatory: false,
        rule: {
          regex: /^[0-9]+$/,
          message: 'Asset ID should only contain numbers with no spaces.'
        }
      },
      {
        id: 'vendor_id',
        name: "Vendor",
        mandatory: false,
        rule: {
          regex: /^\d+$/,
          message: 'Vendor ID must contain only numbers'
        }
      },
      {
        id: 'tech_id',
        name: "Technology",
        mandatory: false,
        rule: {
          regex: /^\d+$/,
          message: 'Tech ID must contain only numbers'
        }
      },
      {
        id: 'type_id',
        name: "Unit type",
        mandatory: false,
        rule: {
          regex: /^\d+$/,
          message: 'Type ID must contain only numbers'
        }
      },
      {
        id: 'carrier_id',
        name: "Carrier Name",
        mandatory: false,
        rule: {
          regex: /^\d+$/,
          message: 'Carrier ID must contain only numbers'
        }
      },
      {
        id: 'release_id',
        name: "Release",
        mandatory: false,
        rule: {
          regex: /^\d+$/,
          message: 'Release ID must contain only numbers'
        }
      },
      {
        id: 'model_id',
        name: "Model",
        mandatory: true,
        rule: {
          regex: /^\d+$/,
          message: 'Model ID must contain only numbers'
        }
      },
      {
        id: 'date_received',
        name: "Date Received",
        mandatory: true,
        rule: {
          regex: /^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/,
          message: 'Invalid date format. Must be in YYYY-MM-DD format'
        }
      },
      {
        id: 'software_release',
        name: "Software release",
        mandatory: false,
        rule: {
          regex: '',
          message: 'No script tags allowed.'
        }
      },
      {
        id: 'special_inventory_id',
        name: "Special Inventory",
        mandatory: false,
        rule: {
          regex: /^\d+$/,
          message: 'Special Inventory ID must contain only numbers'
        }
      },
      {
        id: 'status_name',
        name: "Device Status",
        mandatory: false,
        rule: {
          regex: /^(DEFECTIVE|DISPOSED|IN STORAGE|MISSING|RETURNED TO VENDOR|SIGNED OUT|TRANSFERRED)$/,
          message: 'Invalid device status. Must be one of [DEFECTIVE, DISPOSED, IN STORAGE, MISSING, RETURNED TO VENDOR, SIGNED OUT, TRANSFERRED]'
        }
      },
      {
        id: 'comments',
        name: "Comments",
        mandatory: false,
        rule: {
          regex: '',
          message: ''
        }
      },
      {
        id: 'asset_list',
        name: "Asset List",
        mandatory: true,
        rule: {
          regex: '',
          message: ''
        }
      }
    ],
		securityPatterns: {
			sql: {
				regex: /^(?!.*[-;'"\\<>]|.*\b(SELECT|INSERT|UPDATE|DELETE|DROP|UNION|ALTER)\b).*$/i,
				message: 'Input contains potentially unsafe SQL characters or keywords'
			},
			script: {
				regex: /^(?!.*<script>|.*<\/script>).*$/i,
				message: 'Input contains script tags which are not allowed'
			}
		},
    getAssetList() {
      return Array.from(document.querySelectorAll('.list-item')).map(obj => obj.textContent);
    },
    checkSecurityPatterns(value, fieldName) {
			const securityChecks = [];

			// // Check for SQL injection attempts
			// if (!this.securityPatterns.sql.regex.test(value)) {
			// 	securityChecks.push(`${fieldName}: ${this.securityPatterns.sql.message}`);
			// }

			// Check for script injection attempts
			if (!this.securityPatterns.script.regex.test(value)) {
				securityChecks.push(`${fieldName}: ${this.securityPatterns.script.message}`);
			}

			return securityChecks;
		},
		isFieldEmpty(fieldId, value) {
      if(fieldId === 'asset_list') {
        console.log(fieldId);
        return this.getAssetList().length === 0;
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
	window.AddAssetValidator = FormValidator;
})(window);