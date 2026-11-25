(function(window) {
	const FormValidator = {
		formFields: [
			{
				id: 'device_type',
				name: "Device Type",
				mandatory: false,
				rule: {
					regex: /^(0|Handheld|Module|Specialty|Modem|Tablet|MIK|SmartHub|SmartWatch|WHP)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'consumer',
				name: "Project Type",
				mandatory: false,
				rule: {
					regex: /^(0|consumer|M2M)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'vendor',
				name: "Vendor",
				mandatory: false,
				rule: {
					regex: /^\d+$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'vendor-consumer',
				name: "Vendor",
				mandatory: false,
				rule: {
					regex: /^\d+$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'vendor-m2m',
				name: "Vendor",
				mandatory: false,
				rule: {
					regex: /^\d+$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'platform',
				name: "Platform",
				mandatory: false,
				rule: {
					regex: /^\d+$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'chipset_make',
				name: "Chipset Make",
				mandatory: false,
				rule: {
					regex: /^(|Altair|Apple|Ericsson|GCT|Gemalto|Google|Hisilicon|Huawei|IMC|Infineon|Intel|Marvell|MediaTek|Nokia|Nordic|Nvidia|Qualcomm|Samsung|Sequans Communications|Sierra Wireless|ST-Ericsson|Texas Instruments|U-Blox)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'chipset_model',
				name: "Chipset Model",
				mandatory: false,
				rule: {
					regex: /^(?!.*<script\b).*$/i,
					message: "Script tags are not allowed in this field."
				}
			},
			{
				id: 'sim_type',
				name: "Sim Type",
				mandatory: false,
				rule: {
					regex: /^(0|Standard 2FF pSIM|Micro 3FF pSIM|Nano 4FF pSIM|MFF2 eSIM|Nano pSIM \+ eSIM|iSIM|Other eSIM)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'lte_category',
				name: "Highest LTE Category",
				mandatory: false,
				rule: {
					regex: /^(0|Not Applicable|Category 0|Category 1|Category 3|Category 4|Category 5|Category 6|Category 7|Category 9|Category 11|Category 12)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'lte_category_dl',
				name: "Highest LTE Category DL",
				mandatory: false,
				rule: {
					regex: /^(0|Not Applicable|M1|M2|0|1bis|4|5|6|7|9|10|11|12|13|14|15|16|17|18|19|20|21|22)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'lte_category_ul',
				name: "Highest LTE Category UL",
				mandatory: false,
				rule: {
					regex: /^(0|Not Applicable|M1|M2|0|1bis|3|5|6|7|8|13|14|15|16|17|18|19|20|21)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'tty',
				name: "TTY",
				mandatory: false,
				rule: {
					regex: /^(0|Full TTY Only, with No HCO, with no VCO|Full TTY, with HCO, with VCO|Full TTY with HCO|Full TTY with VCO|No TTY)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'hac_m_rating',
				name: "HAC - M Rating",
				mandatory: false,
				rule: {
					regex: /^(0|M4|M3|Not Applicable)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'hac_t_rating',
				name: "HAC - T Rating",
				mandatory: false,
				rule: {
					regex: /^(0|T4|T3|Not Applicable)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'vowifi-1',
				name: "VoWiFi - TELUS",
				mandatory: false,
				rule: {
					regex: /^(0|Yes|No)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'vowifi-2',
				name: "VoWiFi - Koodo",
				mandatory: false,
				rule: {
					regex: /^(0|Yes|No)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'vowifi-5',
				name: "VoWiFi - Public Mobile",
				mandatory: false,
				rule: {
					regex: /^(0|Yes|No)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'volte-1',
				name: "VoLTE - TELUS",
				mandatory: false,
				rule: {
					regex: /^(0|Supported|Supported in Future MR|Not Supported)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'volte-2',
				name: "VoLTE - Koodo",
				mandatory: false,
				rule: {
					regex: /^(0|Supported|Supported in Future MR|Not Supported)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'volte-5',
				name: "VoLTE - Public Mobile",
				mandatory: false,
				rule: {
					regex: /^(0|Supported|Supported in Future MR|Not Supported)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'volte_roaming-1',
				name: "VoLTE Roaming - TELUS",
				mandatory: false,
				rule: {
					regex: /^(0|Supported|Supported in Future MR|Not Supported)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'volte_roaming-2',
				name: "VoLTE Roaming - Koodo",
				mandatory: false,
				rule: {
					regex: /^(0|Supported|Supported in Future MR|Not Supported)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
				}
			},
			{
				id: 'volte_roaming-5',
				name: "VoLTE Roaming - Public Mobile",
				mandatory: false,
				rule: {
					regex: /^(0|Supported|Supported in Future MR|Not Supported)$/,
					message: "Invalid Selection. Please select an option from the dropdown menu."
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
	window.SearchAdvanceAsbuilt = FormValidator;
})(window);