<?php
	include("configuration.php");
	Start_Session();
	CheckSession();
	Disable_Direct_Access();
?>
<meta charset="UTF-8">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
	:root {
		--brand-color: #49166D;
		--brand-light: #6a2c91;
		--brand-lighter: #8b4fb3;
		--red-light: #fff6f8;
		--sidebar-width: 320px;
	}

	/* Reset and base styles */
	body {
		margin: 0;
		height: 100vh;
		overflow: hidden;
		font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
	}

	.main-container {
		display: flex;
    height: 97vh;
    border-radius: 8px;
    overflow: hidden;
		zoom: 0.9;
	}

	/* Sidebar Styles */
	.filters-sidebar {
		width: var(--sidebar-width);
		background: #f8f9fa;
		border-right: 2px solid #dee2e6;
		overflow-y: auto;
		display: flex;
		flex-direction: column;
		box-shadow: 2px 0 8px rgba(0, 0, 0, 0.1);
	}

	.sidebar-header {
		background: var(--brand-color);
		color: white;
		padding: 10.5px;
		font-size: 14px;
		font-weight: 700;
		text-align: center;
		border-bottom: 2px solid var(--brand-light);
	}

	.filter-section {
		padding: 20px;
	}

	/* Main filters */
	.main-filters .filter-group {
		margin-bottom: 20px;
	}

	.main-filters .filter-group:last-child {
		margin-bottom: 0;
	}

	.checkbox-container {
		display: flex;
		align-items: center;
		gap: 10px;
		padding: 10px 0;
	}

	.checkbox-container input[type="checkbox"] {
		width: 18px;
		height: 18px;
		cursor: pointer;
	}

	.checkbox-container label {
		font-weight: 500;
		color: #495057;
		cursor: pointer;
		margin: 0;
	}

	.dropdown-container {
		display: flex;
		flex-direction: column;
		gap: 8px;
	}

	.dropdown-container label {
		font-weight: 600;
		color: #495057;
		margin: 0;
		text-align: left;
	}

	.dropdown-container select {
		padding: 10px 12px;
		border: 2px solid #ced4da;
		border-radius: 6px;
		background: white;
		color: #495057;
		font-size: 14px;
		cursor: pointer;
		transition: border-color 0.2s ease;
	}

	.dropdown-container select:focus {
		outline: none;
		border-color: var(--brand-color);
		box-shadow: 0 0 0 3px rgba(73, 22, 109, 0.1);
	}

	/* Column filters */
	.column-filters {
		/* max-height: calc(100vh - 400px); */
		overflow-y: auto;
	}

	.filter-group {
		margin-bottom: 25px;
	}

	.filter-group:last-child {
		margin-bottom: 0;
	}

	.filter-group h5 {
		margin: 0 0 12px 0;
		font-size: 14px;
		font-weight: 600;
		color: #495057;
		display: flex;
		align-items: center;
		justify-content: space-between;
	}

	.filter-count {
		background: var(--brand-color);
		color: white;
		padding: 2px 8px;
		border-radius: 12px;
		font-size: 11px;
		font-weight: 500;
	}

	.filter-controls {
		display: flex;
		gap: 8px;
		margin-bottom: 10px;
	}

	.filter-btn {
		padding: 6px 10px;
		border: 1px solid #ced4da;
		background: white;
		border-radius: 4px;
		cursor: pointer;
		font-size: 11px;
		font-weight: 500;
		transition: all 0.2s ease;
		flex: 1;
		text-align: center;
	}

	.filter-btn:hover {
		background: #e9ecef;
		border-color: var(--brand-color);
	}

	.filter-options {
		max-height: 200px;
		overflow-y: auto;
		border: 1px solid #dee2e6;
		border-radius: 6px;
		background: white;
	}

	.filter-option {
		padding: 10px 12px;
		display: flex;
		align-items: center;
		gap: 10px;
		cursor: pointer;
		transition: background-color 0.2s ease;
		border-bottom: 1px solid #f1f3f4;
	}

	.filter-option:last-child {
		border-bottom: none;
	}

	.filter-option:hover {
		background: #f8f9fa;
	}

	.filter-option input[type="checkbox"] {
		margin: 0;
		width: 16px;
		height: 16px;
	}

	.filter-option label {
		margin: 0;
		cursor: pointer;
		flex: 1;
		font-size: 13px;
		color: #495057;
	}

	/* Reset button */
	.reset-section {
		padding: 20px;
		margin-top: auto;
	}

	.reset-filters-btn {
		width: 100%;
		padding: 12px 16px;
		background: transparent;
		color: var(--brand-color);
		border: 2px solid var(--brand-color);
		border-radius: 6px;
		font-size: 14px;
		font-weight: 600;
		cursor: pointer;
		transition: all 0.2s ease;
		display: flex;
		align-items: center;
		justify-content: center;
		gap: 8px;
	}

	.reset-filters-btn:hover {
		background: var(--brand-color);
		color: white;
		transform: translateY(-1px);
		box-shadow: 0 4px 12px rgba(73, 22, 109, 0.2);
	}

	/* Content area styles */
	.content-area {
		flex: 1;
		display: flex;
		flex-direction: column;
		overflow: hidden;
	}

	.content-header {
		background: white;
		padding: 20px 30px;
		border-bottom: 2px solid #dee2e6;
		display: flex;
		align-items: center;
		justify-content: space-between;
		box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
	}

	.content-header h2 {
		margin: 0;
		color: var(--brand-color);
		font-weight: 700;
		font-size: 24px;
	}

	#addProject_Btn span {
		background-color: transparent;
		border: 0;
	}

	#addProject_Btn input.lsb {
		height: 40px !important;
		padding: 10px 20px !important;
		background: var(--brand-color) !important;
		color: #fff !important;
		border: 2px solid var(--brand-color) !important;
		border-radius: 6px !important;
		font-size: 14px !important;
		font-weight: 600 !important;
		cursor: pointer !important;
		transition: all 0.2s ease !important;
		white-space: nowrap !important;
	}

	#addProject_Btn input.lsb:hover {
		background: transparent !important;
		color: var(--brand-color) !important;
		transform: translateY(-1px) !important;
		box-shadow: 0 4px 12px rgba(73, 22, 109, 0.2) !important;
	}

	/* Table styles */
	.table-container {
		flex: 1;
		overflow-y: auto;
		background: white;
		margin: 0;
	}

	.table-responsive {
		width: 100%;
		height: 100%;
	}

	.table {
		width: 100%;
		margin-bottom: 0;
		border-collapse: separate;
		border-spacing: 0;
		font-size: 13px;
	}

	.table thead th {
		background: var(--brand-color);
		color: white;
		font-weight: 600;
		font-size: 13px;
		letter-spacing: 0.5px;
		border: none;
		padding: 12px;
		position: sticky;
		top: 0;
		z-index: 90;
	}

	.table tbody td {
		border: 1px solid #e9ecef;
		padding: 9px 12px;
		vertical-align: middle;
		/* background: white; */
		transition: background-color 0.2s ease;
		line-height: 1.5;
	}

	.table tbody tr:hover td {
		background-color: #f5f5f5;
	}

	/* Vendor rows */
	.vendor-row {
		background: #e3e6e8;
		position: sticky;
		top: 40px;
		z-index: 10;
	}

	.vendor-row td {
		background: #e3e6e8 !important;
		border-bottom: 2px solid #dee2e6 !important;
		font-size: 14px;
		font-weight: 700;
		color: #495057;
		padding: 10px 12px !important;
	}

	/* Add this to your existing CSS */
	.cancelled-project-row {
		position: relative;
		background-color: var(--red-light);
	}

	/* Add the stamp-style watermark */
	.cancelled-project::before {
		content: 'CANCELLED';
		position: absolute;
		top: 50%;
		left: 50%;
		transform: translate(-50%, -50%) rotate(-10deg);
		font-size: 11px;
		font-weight: 900;
		color: rgba(220, 53, 69, 0.25);
		letter-spacing: 4px;
		pointer-events: none;
		z-index: 1;
		white-space: nowrap;
		user-select: none;
		border: 3px solid rgba(220, 53, 69, 0.25);
		padding: 12px 20px;
		border-radius: 12px;
		background: rgba(255, 246, 248, 0.8);
		box-shadow: inset 0 0 10px rgba(220, 53, 69, 0.1);
	}

	/* Ensure table cell content stays above watermark */
	.cancelled-project tr {
		z-index: 2;
	}

	/* Optional: Add fade-in animation */
	.cancelled-project::before {
		animation: fadeInWatermark 0.5s ease-in-out;
	}

	@keyframes fadeInWatermark {
			from {
					opacity: 0;
					transform: translate(-50%, -50%) rotate(-10deg) scale(0.8);
			}
			to {
					opacity: 1;
					transform: translate(-50%, -50%) rotate(-10deg) scale(1);
			}
	}

	/* Project content styles */
	/* Multi-brand tag styles */
	.multi-brand-tag {
		background: #49166D !important;
		color: white !important;
		padding: 2px;
		border-radius: 50%;
		font-size: 12px;
		font-weight: 600;
		display: inline-block;
		margin: 2px 0 0 8px;
		cursor: pointer;
		transition: all 0.2s ease;
		position: relative;
		width: 20px;
		height: 20px;
	}

	.multi-brand-tag:hover {
		background: #6a2c91 !important;
		transform: translateY(-1px);
		box-shadow: 0 4px 8px rgba(73, 22, 109, 0.3);
	}

	/* Tooltip for multi-brand tag */
	.multi-brand-tag::before {
		content: 'Multi-Brand';
		position: absolute;
		bottom: 100%;
		left: 50%;
		transform: translateX(-50%);
		background: rgba(0, 0, 0, 0.9);
		color: white;
		padding: 6px 10px;
		border-radius: 4px;
		font-size: 12px;
		font-weight: 500;
		white-space: nowrap;
		opacity: 0;
		visibility: hidden;
		transition: all 0.3s ease;
		pointer-events: none;
		z-index: 1000;
		margin-bottom: 5px;
	}

	.multi-brand-tag::after {
		content: '';
		position: absolute;
		bottom: 100%;
		left: 50%;
		transform: translateX(-50%);
		border-top: 6px solid rgba(0, 0, 0, 0.9);
		border-left: 6px solid transparent;
		border-right: 6px solid transparent;
		opacity: 0;
		visibility: hidden;
		transition: all 0.3s ease;
		margin-bottom: -1px;
	}

	.multi-brand-tag:hover::before,
	.multi-brand-tag:hover::after {
		opacity: 1;
		visibility: visible;
	}

	.completed-phase-container {
		display: flex;
		flex-wrap: wrap;
		gap: 3px;
		align-items: center;
	}

	.completed-phase-item {
		font-size: 11px;
		font-weight: 600;
	}

	.project-name {
		font-size: 13px;
		font-weight: 700;
		color: #2c3e50;
		line-height: 1.3;
	}

	.device-lead {
		color: #495057;
		font-weight: 500;
		font-size: 13px;
	}

	.brand-name {
		font-weight: 600;
		font-size: 13px;
	}

	/* Action buttons */
	.btn-container {
		display: flex;
		align-items: flex-start;
		justify-content: center;
		gap: 8px;
		flex-wrap: wrap;
	}

	.project_control span {
		background-color: transparent !important;
		border: 0;
	}

	.project_control input.lsb {
		height: 32px !important;
		padding: 6px 12px !important;
		color: var(--brand-color) !important;
		background-color: #fff !important;
		border: 2px solid var(--brand-color) !important;
		border-radius: 4px !important;
		font-size: 12px !important;
		font-weight: 500 !important;
		cursor: pointer !important;
		white-space: nowrap !important;
	}

	.project_control input.lsb:hover {
		cursor: pointer;
		color: #fff !important;
		background: var(--brand-color) !important;
		transform: translateY(-1px) !important;
	}

	/* Loading spinner */
	.loading-spinner {
		display: none;
		text-align: center;
		padding: 50px;
	}

	.spinner-border {
		color: var(--brand-color);
	}

	/* Floating Add Project Button */
	.floating-add-btn {
		position: fixed;
		bottom: 30px;
		right: 30px;
		width: 60px;
		height: 60px;
		background: #49166D !important;
		border: none;
		border-radius: 50%;
		color: white !important;
		font-size: 24px;
		cursor: pointer;
		box-shadow: 0 6px 20px rgba(73, 22, 109, 0.3);
		transition: all 0.3s ease;
		z-index: 1000;
		display: flex;
		align-items: center;
		justify-content: center;
		line-height: 1;
	}

	.floating-add-btn:hover {
		background: #6a2c91 !important;
		transform: translateY(-2px) scale(1.05);
		box-shadow: 0 8px 25px rgba(73, 22, 109, 0.4);
	}

	.floating-add-btn:active {
		transform: translateY(0) scale(1);
		box-shadow: 0 4px 15px rgba(73, 22, 109, 0.3);
	}

	.floating-add-btn i {
		transition: transform 0.3s ease;
	}

	.floating-add-btn:hover i {
		transform: rotate(90deg);
	}

	/* Tooltip for the floating button */
	.floating-add-btn::before {
		content: 'Add Project';
		position: absolute;
		right: 70px;
		top: 50%;
		transform: translateY(-50%);
		background: rgba(0, 0, 0, 0.8);
		color: white;
		padding: 8px 12px;
		border-radius: 6px;
		font-size: 14px;
		font-weight: 500;
		white-space: nowrap;
		opacity: 0;
		visibility: hidden;
		transition: all 0.3s ease;
		pointer-events: none;
	}

	.floating-add-btn::after {
		content: '';
		position: absolute;
		right: 60px;
		top: 50%;
		transform: translateY(-50%);
		border-left: 8px solid rgba(0, 0, 0, 0.8);
		border-top: 6px solid transparent;
		border-bottom: 6px solid transparent;
		opacity: 0;
		visibility: hidden;
		transition: all 0.3s ease;
	}

	.floating-add-btn:hover::before,
	.floating-add-btn:hover::after {
		opacity: 1;
		visibility: visible;
	}
</style>

<div class="main-container">
	<!-- Left Sidebar for Filters -->
	<div class="filters-sidebar">
		<div class="sidebar-header">
			<i class="fas fa-filter"></i>
			Filters
		</div>
		
		<!-- Main Filters Section -->
		<div class="filter-section main-filters">
			<div class="filter-group">
				<div class="checkbox-container">
					<input type="checkbox" id="showCancelledProjects" onchange="handleCancelledProjectsChange()">
					<label for="showCancelledProjects">Show Cancelled Projects</label>
				</div>
			</div>
			
			<div class="filter-group">
				<div class="dropdown-container">
					<label for="showYears">Show Projects in:</label>
					<select id="showYears" onchange="handleYearsChange()">
						<option value="1" selected>Past 1 year</option>
						<option value="3">Past 3 years</option>
						<option value="5">Past 5 years</option>
						<option value="30">All years</option>
					</select>
				</div>
			</div>
		</div>
		
		<!-- Column Filters Section -->
		<div class="filter-section column-filters">
			<!-- Vendor Filter -->
			<div class="filter-group">
				<h5>
					Vendor
					<span class="filter-count" id="vendor-count">0</span>
				</h5>
				<div class="filter-controls">
					<button class="filter-btn" onclick="selectAllFilters('vendor')">Select All</button>
					<button class="filter-btn" onclick="deselectAllFilters('vendor')">Deselect All</button>
				</div>
				<div class="filter-options" id="filter-options-vendor"></div>
			</div>
			
			<!-- Brand Filter -->
			<div class="filter-group" style="display: none;">
				<h5>
					Brand
					<span class="filter-count" id="brand-count">0</span>
				</h5>
				<div class="filter-controls">
					<button class="filter-btn" onclick="selectAllFilters('brand')">Select All</button>
					<button class="filter-btn" onclick="deselectAllFilters('brand')">Deselect All</button>
				</div>
				<div class="filter-options" id="filter-options-brand"></div>
			</div>
			
			<!-- Device Lead Filter -->
			<div class="filter-group">
				<h5>
					Device Lead
					<span class="filter-count" id="deviceLead-count">0</span>
				</h5>
				<div class="filter-controls">
					<button class="filter-btn" onclick="selectAllFilters('deviceLead')">Select All</button>
					<button class="filter-btn" onclick="deselectAllFilters('deviceLead')">Deselect All</button>
				</div>
				<div class="filter-options" id="filter-options-deviceLead"></div>
			</div>
		</div>
		
		<!-- Reset Section -->
		<div class="reset-section">
			<button class="reset-filters-btn" onclick="resetAllFilters()">
				<i class="fas fa-undo"></i>
				Reset All Filters
			</button>
		</div>
	</div>
	
	<!-- Right Content Area -->
	<div class="content-area">
		<div class="loading-spinner" id="loadingSpinner">
			<div class="spinner-border text-primary" role="status">
				<span class="visually-hidden">Loading...</span>
			</div>
			<p class="mt-2">Loading data...</p>
		</div>
		
		<div class="table-container">
			<div class="table-responsive">
				<table class="table" id="vendorTable">
					<thead>
						<tr>
							<th>Project Name</th>
							<th>Brand</th>
							<th width="15%">Device Lead</th>
							<th width="60">Phase</th>
							<th>Completed Phase</th>
							<th width="220">Actions</th>
						</tr>
					</thead>
					<tbody id="tableBody"></tbody>
				</table>
			</div>
		</div>
	</div>
</div>
<?php 
//check user type - only admin or Device Lead will see this button
//check admin = 1, device lead = 2
$displayUserArr = array("1","2");
$display = " display: none;";
foreach ($displayUserArr as $userType) {
	if ($_SESSION['user_type'] == $userType) {
		$display = "";
		break;
	}
}
?>
<button id="addProject_Btn" class="floating-add-btn" style="<?php echo $display;?>" >
	<i class="fas fa-plus"></i>
</button>
<script>
	(function () {
	let originalData = {};
	let currentFilters = {
		vendor: new Set(),
		brand: new Set(),
		deviceLead: new Set()
	};
	let allFilterOptions = {
		vendor: new Set(),
		brand: new Set(),
		deviceLead: new Set()
	};
	let allFilterData = {
		vendor: new Map(), // Will store {name: {id, name}}
		brand: new Map(),
		deviceLead: new Map()
	};

	// API Endpoints
	const SAVE_PREFERENCE_URL = '/TRP/api/saveUserPreference.php';
	const GET_PREFERENCE_URL = '/TRP/api/getUserPreference.php';

	// Function to get saved filter preferences from the server
	async function getSavedFilterPreferences() {
		try {
			const response = await fetch(`${GET_PREFERENCE_URL}`);
			if (!response.ok) {
				console.warn('No saved preferences found for user');
				return null;
			}
			const data = await response.json();
			return data?.data?.preference || null;
		} catch (error) {
			console.error('Error retrieving filter preferences:', error);
			return null;
		}
	}

	// Function to save filter preferences to the server
	async function saveFilterPreferences() {
		try {
			const preferences = {
				mainFilters: {
					year: parseInt(document.getElementById('showYears').value),
					cancelled: document.getElementById('showCancelledProjects').checked
				},
				columnFilters: {
					vendor: currentFilters.vendor.size === allFilterOptions.vendor.size ? 'all' : 
						Array.from(currentFilters.vendor).map(name => allFilterData.vendor.get(name).id),
					brand: currentFilters.brand.size === allFilterOptions.brand.size ? 'all' : 
						Array.from(currentFilters.brand).map(name => allFilterData.brand.get(name).id),
					deviceLead: currentFilters.deviceLead.size === allFilterOptions.deviceLead.size ? 'all' : 
						Array.from(currentFilters.deviceLead).map(name => allFilterData.deviceLead.get(name).id)
				}
			};

			const formData = new FormData();
			formData.append('preference', JSON.stringify(preferences));

			const response = await fetch(SAVE_PREFERENCE_URL, {
				method: 'POST',
				body: formData
			});

			const result = await response.json();
			if (!response.ok) {
				console.error('Failed to save preferences:', result.error || 'Unknown error');
			} else {
				console.log('Preferences saved successfully');
			}
		} catch (error) {
			console.error('Error saving filter preferences:', error);
		}
	}

	// Function to apply saved preferences to UI
	async function applySavedPreferences() {
		const saved = await getSavedFilterPreferences();

		if (saved) {
			// Apply main filters
			if (saved.mainFilters) {
				document.getElementById('showYears').value = saved.mainFilters.year || 1;
				document.getElementById('showCancelledProjects').checked = saved.mainFilters.cancelled || false;
			}
			return saved.columnFilters || {};
		}

		return {};
	}

	// Function to apply saved column filters after data is loaded
	function applySavedColumnFilters(savedColumnFilters) {
		['vendor', 'brand', 'deviceLead'].forEach(column => {
			const savedFilter = savedColumnFilters[column];
			if (savedFilter && savedFilter !== 'all' && Array.isArray(savedFilter)) {
				// Convert saved IDs to names using allFilterData
				const validNames = new Set();
				savedFilter.forEach(savedId => {
					// Find the name corresponding to this ID
					for (let [name, data] of allFilterData[column]) {
						if (data.id == savedId) { // Use == for type coercion in case of string/number mismatch
							validNames.add(name);
							break;
						}
					}
				});
				
				if (validNames.size > 0) {
					currentFilters[column] = validNames;
				} else {
					// If no valid names found, select all (fallback)
					currentFilters[column] = new Set(allFilterOptions[column]);
				}
			} else {
				// If savedFilter is 'all' or not found, keep all options selected (default)
				currentFilters[column] = new Set(allFilterOptions[column]);
			}
		});
	}

	// Function to reset all filters
	function resetAllFilters() {
		// Reset top control filters
		document.getElementById('showCancelledProjects').checked = false;
		document.getElementById('showYears').value = '1';
		// Reset column filters to select all
		currentFilters.vendor = new Set(allFilterOptions.vendor);
		currentFilters.brand = new Set(allFilterOptions.brand);
		currentFilters.deviceLead = new Set(allFilterOptions.deviceLead);
		
		// Update filter UI
		['vendor', 'brand', 'deviceLead'].forEach(column => {
			const checkboxes = document.querySelectorAll(`#filter-options-${column} input[type="checkbox"]`);
			checkboxes.forEach(checkbox => {
				checkbox.checked = true;
			});
			updateFilterCount(column);
		});
		
		// Save preferences and fetch fresh data
		saveFilterPreferences();
		fetchData();
	}

	// Function to handle cancelled projects checkbox change
	function handleCancelledProjectsChange() {
		saveFilterPreferences();
		fetchData();
	}

	// Function to handle years dropdown change
	function handleYearsChange() {
		saveFilterPreferences();
		fetchData();
	}

	// Function to make API call
	async function fetchData(userId) {
		try {
			showLoadingSpinner(true);

			const showCancelled = document.getElementById('showCancelledProjects').checked;
			const showYears = document.getElementById('showYears').value;
			const formData = new FormData();
			formData.append('status', '1');
			formData.append('inactive', showCancelled ? '1' : '0');
			formData.append('show_years', showYears);

			const response = await fetch('/TRP/api/getValidationProjectList.php', {
				method: 'POST',
				body: formData
			});

			if (!response.ok) {
				throw new Error(`HTTP error! status: ${response.status}`);
			}

			const result = await response.json();

			if (result.success) {
				originalData = result.data;

				// ✅ Await saved preferences from server
				const savedPreferences = await getSavedFilterPreferences(userId);
				const savedColumnFilters = savedPreferences?.columnFilters || {};

				initializeFilters();

				// Apply saved column filters after initialization
				applySavedColumnFilters(savedColumnFilters);

				// Update UI to reflect saved filters
				['vendor', 'brand', 'deviceLead'].forEach(column => {
					updateFilterUI(column);
					updateFilterCount(column);
				});

				// Apply filters and display data
				applyFilters();
			} else {
				throw new Error(result.message || 'API request failed');
			}

			showLoadingSpinner(false);

		} catch (error) {
			console.error('Error fetching data:', error);
			showLoadingSpinner(false);
			document.getElementById('tableBody').innerHTML =
				'<tr><td colspan="7" class="text-center text-danger">Error loading data</td></tr>';
		}
	}


	// Function to initialize filters
	function initializeFilters() {
		// Clear existing filter options
		allFilterOptions.vendor.clear();
		allFilterOptions.brand.clear();
		allFilterOptions.deviceLead.clear();
		allFilterData.vendor.clear();
		allFilterData.brand.clear();
		allFilterData.deviceLead.clear();
		
		// Collect all unique values for each filterable column
		Object.keys(originalData).forEach(vendorName => {
			const vendor = originalData[vendorName];
			const vendorId = vendor[0]?.vendorId; // Assuming all projects in a vendor group have same vendorId
			
			allFilterOptions.vendor.add(vendorName);
			allFilterData.vendor.set(vendorName, {id: vendorId, name: vendorName});
			
			vendor.forEach(project => {
				allFilterOptions.brand.add(project.bandName);
				allFilterOptions.deviceLead.add(project.deviceLead);
				
				allFilterData.brand.set(project.bandName, {id: project.bandId, name: project.bandName});
				allFilterData.deviceLead.set(project.deviceLead, {id: project.deviceLeadId, name: project.deviceLead});
			});
		});
		
		// Initialize currentFilters with all options selected (will be overridden by saved preferences if they exist)
		currentFilters.vendor = new Set(allFilterOptions.vendor);
		currentFilters.brand = new Set(allFilterOptions.brand);
		currentFilters.deviceLead = new Set(allFilterOptions.deviceLead);
		
		// Create filter UI
		createFilterUI('vendor');
		// createFilterUI('brand');
		createFilterUI('deviceLead');
	}

	// Function to create filter UI for a column
	function createFilterUI(column) {
		const filterOptions = document.getElementById(`filter-options-${column}`);
		filterOptions.innerHTML = '';
		
		const options = Array.from(allFilterOptions[column]).sort();
		
		options.forEach(option => {
			const optionData = allFilterData[column].get(option);
			const optionDiv = document.createElement('div');
			optionDiv.className = 'filter-option';
			optionDiv.innerHTML = `
				<input type="checkbox" id="${column}-${option.replace(/\s+/g, '-')}" 
						value="${option}" 
						data-id="${optionData.id}"
						${currentFilters[column].has(option) ? 'checked' : ''}
						onchange="updateFilter('${column}', '${option}', this.checked)">
				<label for="${column}-${option.replace(/\s+/g, '-')}">${option}</label>
			`;
			filterOptions.appendChild(optionDiv);
		});
	}

	// Function to update filter UI checkboxes based on current filters
	function updateFilterUI(column) {
		const checkboxes = document.querySelectorAll(`#filter-options-${column} input[type="checkbox"]`);
		checkboxes.forEach(checkbox => {
			checkbox.checked = currentFilters[column].has(checkbox.value);
		});
	}

	// Function to update filter
	function updateFilter(column, value, isChecked) {
		if (isChecked) {
			currentFilters[column].add(value);
		} else {
			currentFilters[column].delete(value);
		}
		
		updateFilterCount(column);
		applyFilters();
		saveFilterPreferences();
	}
	// The filter checkboxes use inline onchange handlers in their generated markup.
	window.updateFilter = updateFilter;

	// Function to update filter count display
	function updateFilterCount(column) {
		const countElement = document.getElementById(`${column}-count`);
		const selectedCount = currentFilters[column].size;
		const totalCount = allFilterOptions[column].size;
		
		countElement.textContent = `${selectedCount}/${totalCount}`;
		
		// Update styling based on filter state
		if (selectedCount === totalCount) {
			countElement.style.background = '#28a745';
		} else if (selectedCount === 0) {
			countElement.style.background = '#dc3545';
		} else {
			countElement.style.background = 'var(--brand-color)';
		}
	}

	// Function to select all filters for a column
	function selectAllFilters(column) {
		currentFilters[column] = new Set(allFilterOptions[column]);
		
		// Update UI
		updateFilterUI(column);
		
		updateFilterCount(column);
		applyFilters();
		saveFilterPreferences();
	}

	// Function to deselect all filters for a column
	function deselectAllFilters(column) {
		currentFilters[column].clear();
		
		// Update UI
		updateFilterUI(column);
		
		updateFilterCount(column);
		applyFilters();
		saveFilterPreferences();
	}

	// Function to apply filters and update display
	function applyFilters() {
		const filteredData = {};
		
		Object.keys(originalData).forEach(vendor => {
			// Check if vendor should be included
			if (currentFilters.vendor.has(vendor)) {
				const filteredProjects = originalData[vendor].filter(project => {
					return currentFilters.brand.has(project.bandName) && 
							currentFilters.deviceLead.has(project.deviceLead);
				});
				
				if (filteredProjects.length > 0) {
					filteredData[vendor] = filteredProjects;
				}
			}
		});
		
		displayData(filteredData);
	}

	// Function to show/hide loading spinner
	function showLoadingSpinner(show) {
		const spinner = document.getElementById('loadingSpinner');
		const table = document.querySelector('.table-container');
		
		if (show) {
			spinner.style.display = 'block';
			table.style.display = 'none';
		} else {
			spinner.style.display = 'none';
			table.style.display = 'block';
		}
	}

	// Function to display data in table
	function displayData(data) {
		const tableBody = document.getElementById('tableBody');
		let html = '';
		
		// Loop through each vendor
		Object.keys(data).forEach((vendor, vendorIndex) => {
			const projects = data[vendor];

			// Add vendor header row
			html += `<tr class="vendor-row">
				<td colspan="6">${vendor}</td>
			</tr>`;
			
			projects.forEach((project, projectIndex) => {
				const isFirstProjectOfVendor = projectIndex === 0;
				const vendorRowspan = projects.length;
				
				// html += `<tr class="project-row ${!project.isEnabled? 'cancelled-project' : ''}">`;
				html += `<tr class="project-row ${!project.isEnabled? 'cancelled-project-row' : ''}">`;
				
				// Project Name with Multi-Brand tag
				html += `<td class="project-name ${!project.isEnabled? 'cancelled-project stamp-watermark animated-watermark' : ''}">
					${project.projectName}
					${project.isMultiBand ? '<span class="multi-brand-tag" title="Multi-Brand">MB</span>' : ''}
				</td>`;
				
				// Brand
				html += `<td class="brand-name">${project.bandName}</td>`;
				
				// Device Lead
				html += `<td class="device-lead">${project.deviceLead}</td>`;
				
				// Phase (phaseName + versionName)
				html += `<td><span class="completed-phase-item">${project.phaseName} (${project.versionName})</span></td>`;
				
				// Completed Phase
				let completedPhaseHtml = '';
				if (project.completedPhase && project.completedPhase.length > 0) {
					project.completedPhase.forEach(phase => {
						completedPhaseHtml += `<span class="completed-phase-item">${phase.phaseName} (${phase.versionName})</span>`;
					});
				} else {
					completedPhaseHtml = '';
				}
				html += `<td><div class="completed-phase-container">${completedPhaseHtml}</div></td>`;
				
				// Actions
				html += `<td>
					<div class="btn-container">
						<div id="detailsProject-${project.projectId}" class="project_control">
							<span class="ds">
								<span class="lsbb">
									<input class="lsb" type="button" value="Details">
								</span>
							</span>
						</div>
						<div id="validation-${project.projectId}" class="project_control">
							<span class="ds">
								<span class="lsbb">
									<input class="lsb" type="button" value="Validation Progress">
								</span>
							</span>
						</div>
					</div>
				</td>`;
				
				html += '</tr>';
			});
		});
		
		if (html === '') {
			html = '<tr><td colspan="7" class="text-center text-muted">No projects found.</td></tr>';
		}
		
		tableBody.innerHTML = html;
	}

	// Action button functions
	function viewDetails(projectId) {
		alert(`View details for project ID: ${projectId}`);
		// Add your details functionality here
	}

	function validationProgress(projectId) {
		alert(`View validation progress for project ID: ${projectId}`);
		// Add your validation progress functionality here
	}

	// Expose the handlers referenced by inline markup outside this IIFE.
	window.handleCancelledProjectsChange = handleCancelledProjectsChange;
	window.handleYearsChange = handleYearsChange;
	window.selectAllFilters = selectAllFilters;
	window.deselectAllFilters = deselectAllFilters;
	window.resetAllFilters = resetAllFilters;
	
	if (document.readyState === 'complete') {
		//wait for applySavedPreferences finish loading before fetchData	
		applySavedPreferences().then((data) => {
			fetchData();
		});
	}
	})();

</script>