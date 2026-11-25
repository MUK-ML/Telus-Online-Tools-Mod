(function(window) {
	const FormValidator = {
		formFields: [
			{
				id: 'filter-vendor-consume',
				name: "Vendor - Consumer",
				mandatory: false,
				rule: {
					regex: /^\d+$/,
					message: "Invalid selection. Please select a option from the dropdown menu."
				}
			},
			{
				id: 'filter-vendor-m2m',
				name: "Vendor - M2M",
				mandatory: false,
				rule: {
					regex: /^\d+$/,
					message: "Invalid selection. Please select a option from the dropdown menu."
				}
			},
			{
				id: 'filter-device_type',
				name: "Device Type",
				mandatory: false,
				rule: {
					regex: /^(0|Handheld|Module|Specialty|Modem|Tablet|MIK|SmartHub|SmartWatch|WHP)$/,
					message: "Invalid selection. Please select a option from the dropdown menu."
				}
			},
			{
				id: 'filter-project_name',
				name: "Project Name",
				mandatory: false,
				rule: {
					regex: /^(?!.*<script\b).*$/i,
					message: "Script tags are not allowed in this field."
				}
			},
			{
				id: 'filter-model_name',
				name: "Model Name",
				mandatory: false,
				rule: {
					regex: /^(?!.*<script\b).*$/i,
					message: "Script tags are not allowed in this field."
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
	window.SearchAsbuilt = FormValidator;
})(window);