<?php
/**
*   $Id: projects-add.php 35 2013-10-31 20:38:14Z x119808 $
*/
require_once '../includes/functions.php';

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

$vars = http_parse_incoming();
$action = 'project_save';
$isValid = initInternalPage('projects_add');
if (!isAdmin($_SESSION['user_id'])) {
	http_response_code(403);
	exit('Access denied.');
}
$pageInfo = http_extract_current_page(__FILE__);

// Saving
if ($vars['action'] === 'project_save' || $vars['action'] === 'project_modify') {
	if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
		http_response_code(405);
		header('Allow: POST');
		echo json_encode(array('status' => false, 'message' => LANG_GENERAL_NO_PAGE_ACCESS));
		exit();
	}

	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		$return = array(
			'status'    => false,
			'message' => "Page token expired.  Please refresh the page and try again."
		);  
				
		echo json_encode($return);
		exit();
	}
	
	// INPUT VALIDATIONS
	$validationError = false; // To track if any validation fails
	$validationErrorMessage = []; // Array to store error messages
	
	// Fetch field values
	$valueVendor = $_POST['vendor'] ?? '';
	$valueProjectName = trim($_POST['project_name']) ?? '';
	$valueModel = trim($_POST['model']) ?? '';
	
	//check Vendor
	if (!$valueVendor) {
		$validationErrorMessage[] = 'Vendor is required.';
		$validationError = true;
	}
	elseif(!ctype_digit($valueVendor)) {
		$validationErrorMessage[] = 'Invalid Vendor selection. Please select from the drop down list.';
		$validationError = true;
	}
	
	//check Project Name
	if (!$valueProjectName) {
		$validationErrorMessage[] = 'Name is required.';
		$validationError = true;
	}
	elseif(!preg_match("/^[a-zA-Z0-9-' ]+$/", $valueProjectName)) {
		$validationErrorMessage[] = "Invalid Name value. Only alphabets, numbers, spaces, hyphens, and apostrophes are allowed.";
		$validationError = true;
	}
	
	//check Model
	if (!$valueModel) {
		$validationErrorMessage[] = 'Model is required.';
		$validationError = true;
	}
	elseif(!preg_match("/^[a-zA-Z0-9-' ]+$/", $valueModel)) {
		$validationErrorMessage[] = "Invalid Model value. Only alphabets, numbers, spaces, hyphens, and apostrophes are allowed.";
		$validationError = true;
	}
	
	if($validationError) {
		$errorListHtml = array_map(function ($error) {
			return "<li>" . htmlspecialchars($error) . "</li>";
		}, $validationErrorMessage);
		
		$return = array(
			'status'    => false,
			'message' => "<p>Invalid Parameters</p> <ul>" . implode("", $errorListHtml) ."</ul>"
		);   
				
		echo json_encode($return);
		exit();
	}
	
	//
	if ($vars['action'] === 'project_modify') {
		if (empty($vars['project'])) {
			$return = array(
					'status'    => false,
					'message' => LANG_GENERAL_NO_ID
			);
			echo json_encode($return);
			exit();
		}
		
		$sqlUPDATE = "
			UPDATE projects SET
				`name` = ?,
				`model` = ?,
				`vendor_id` = ?
			WHERE project_id = ?
		";
		
		$sqlParams = [
			$vars['project_name'],
			$vars['model'],
			(int)$vars['vendor'],
			(int)$vars['project']
		];
		
		$sqlParamsType = "ssii";
		
		$result = $DB_SECURE->query($sqlUPDATE, $sqlParams, $sqlParamsType);
		
		if ($result->getAffectedRows() > 0) {
			$return = array(
				'status'    => true,
				'message' => LANG_DEVICES_MODIFIED
			);
		} else {
			$return = array(
				'status'    => false,
				'message' => LANG_DEVICES_MODIFIED_ERROR
			);        
		}        
	} elseif ($vars['action'] === 'project_save') {
		if ($vars['project_name']) {
			$bits = getProjectNextBit();    
			
			$sqlINSERT = "
				INSERT INTO projects (`name`, `model`, `is_enabled`, `bits`, vendor_id) 
				VALUES (?, ?, ?, ?, ?)
			";
			
			$sqlParams = [
				$vars['project_name'],
				$vars['model'],
				1,
				$bits,
				(int)$vars['vendor']
			];
			
			$sqlParamsType = "ssiii";
			
			$result = $DB_SECURE->query($sqlINSERT, $sqlParams, $sqlParamsType);
			
			if ($result->getAffectedRows() > 0) {
				$return = array(
					'status'    => true,
					'message' => LANG_DEVICES_CREATED
				);
			} else {
				$return = array(
					'status'    => false,
					'message' => LANG_DEVICES_CREATED_ERROR
				);        
			}
		}
	}
	echo json_encode($return);
	exit();
} else {        
	$vendors = getVendors();
	// Project Information
	if ($vars['project']) {
		$action = 'project_modify';
		// Get Project
		$sqlSELECT = "SELECT * FROM projects WHERE project_id = ?";
		$result = $DB_SECURE->query($sqlSELECT, [(int)$vars['project']], "i");
		$projectInfo = $result->findOne();            
	}        
}
?>
<div id="formWrapper">
	<form name="myform" id="myform" action="pages/projects-add.php" method="post" autocomplete="off" />
		<input type="hidden" id="project" name="project" value="<?php echo (int)$vars['project']; ?>" class="post" />
		<input type="hidden" id="image" name="image" value="<?php echo htmlspecialchars((string)$projectInfo['image'], ENT_QUOTES, 'UTF-8'); ?>" class="post" />
		<input type="hidden" name="token" value="<?php echo htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>" class="post" />
		<fieldset>  
			<legend><span><?php echo LANG_DEVICES_BASIC_INFO;?></span></legend>  
			<ol>  
				<li>  
					<label for="project_name"><?php echo LANG_DEVICES_NAME;?>:<em>*</em></label>  
					<input id="project_name" name="project_name" class="post text validate['required']" type="text" value="<?php echo htmlspecialchars((string)$projectInfo['name'], ENT_QUOTES, 'UTF-8'); ?>" />
				</li>
				<li>
					<label for="model"><?php echo LANG_DEVICES_MODEL;?>:<em>*</em></label>  
					<input id="model" name="model" class="post text validate['required']" type="text" value="<?php echo htmlspecialchars((string)$projectInfo['model'], ENT_QUOTES, 'UTF-8'); ?>" />
				</li>	
				<li>
					<label for="vendor">Vendor:<em>*</em></label>  
					<select id="vendor" name="vendor" class="post text"/>  
					<?php foreach( $vendors as $key => $value ){ ?>
						<?php $selected = ($projectInfo['vendor_id']==$value['vendor_id'])?'selected':''; ?>
						<option value="<?php echo (int)$value['vendor_id']; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars((string)$value['vendor_name'], ENT_QUOTES, 'UTF-8'); ?></option>
					<?php } ?>
					</select>  
				</li>			
			</ol>  
		</fieldset>
		<fieldset class="submit">
			<input class="submit reload" id="b_reload" type="button" value="<?php echo LANG_GENERAL_RELOAD;?>" />
			<input class="submit" id="submit" type="submit" value="<?php echo LANG_GENERAL_SAVE;?>" />
			<?php if( $action == 'project_modify' ){?>
				<input class="submit new" id="b_new" rel="" type="button" value="<?php echo LANG_GENERAL_ADD;?>" />
				<input class="submit delete" id="b_delete" rel="<?php echo $vars['project']?>" type="button" value="<?php echo LANG_GENERAL_DELETE;?>" />				
			<?php }?>
		</fieldset>
	</form>
	<!--MODAL-->
	<div class="modal-backdrop" id="modalBackdrop"></div>
    <div class="modal" id="customModal">
			<div class="modal-header">
					<h5>Form Validation</h5>
					<button class="close-btn" onclick="closeModal()">×</button>
			</div>
			<div class="modal-body" id="modal-body">
					This is a custom message inside the modal.
			</div>
			<div class="modal-footer">
					<button class="close-btn" onclick="closeModal()">Close</button>
			</div>
		</div>
		<!--MODAL END-->
</div>
<script>
	(function() {
		const modal = document.getElementById('customModal');
		const backdrop = document.getElementById('modalBackdrop');

		// Function to open the modal
		window.openModal = function() {
			modal.classList.add('show');
			backdrop.style.display = 'block';
		};

		// Function to close the modal
		window.closeModal = function() {
			modal.classList.remove('show');
			backdrop.style.display = 'none';
		};
	})();
</script>
<script type="text/javascript">
	var form = {
		isFormValid: function() {
			return NativeFormValidation.validate(document.getElementById('myform'));
		}
	};
	function customValidation() {
    const formData = new FormData(document.forms['myform']);
    const data = Object.fromEntries(formData.entries());
		
		const { project_name, model, vendor } = data;

		let validationError =false;
		const validationErrorMessage = [];

		// Regex patterns
		const numericRegex = /^\d+$/;
		const noSqlInjectionRegex = /^(?!.*<script.*?>).*$/i;
		const nameRegex = /^[a-zA-Z0-9-' ]+$/; // Name with alphabets, number, spaces, hyphens, and apostrophes

		// Helper function to check required fields
		const checkRequired = (field, fieldName) => {
			if (field === '' || field === null || parseInt(field) === 0) {
				validationError = true;
				validationErrorMessage.push(`${fieldName} is required.`);
				return false;
			}
			return true;
		};

		// Project Name validation
		if (checkRequired(project_name, "Project Name") && !nameRegex.test(project_name)) {
			validationError = true;
			validationErrorMessage.push("Invalid Project Name.  Only alphabets, numbers, spaces, hyphens, and apostrophes are allowed.");
		}

		// Model Name validation
		if (checkRequired(model, "Model Name") && !nameRegex.test(model)) {
			validationError = true;
			validationErrorMessage.push("Invalid Model Name.  Only alphabets, numbers, spaces, hyphens, and apostrophes are allowed.");
		}

		// Vendor validation
		if (checkRequired(vendor, "Vendor") && !numericRegex.test(vendor)) {
			validationError = true;
			validationErrorMessage.push("Invalid Vendor selection.  Please select from drop down list.");
		}

		// Display errors if any
		if (validationError) {
			const errorHtml = `
			<ol>
			${validationErrorMessage.map((error) => `<li>${error}</li>`).join('')}
			</ol>
			`;
			document.getElementById('modal-body').innerHTML =errorHtml;
			openModal();
			return false;
		}

    return true; // Validation passed
	}

	document.getElementById('myform').addEventListener('submit', function (event) {
		event.preventDefault();
		if (!form.isFormValid() || !customValidation()) return;

		var data = new FormData(event.currentTarget);
		data.set('action', '<?php echo $action; ?>');
		document.getElementById('spinner').style.visibility = 'visible';
		fetch('pages/projects-add.php', { method: 'POST', body: data, credentials: 'same-origin' })
			.then(function (response) {
				if (!response.ok) throw new Error('Project save failed.');
				return response.json();
			})
			.then(function (response) {
				NativePanels.notify(response.message);
				if (!response.status) return;
				if (data.get('action') === 'project_save') {
					document.getElementById('myform').reset();
				}
				NativePanels.loadMainPanel({ element: document.getElementById('files-panel'), url: 'pages/vendors-view.php' });
			})
			.catch(function () {
				NativePanels.notify('<?php echo LANG_GENERAL_INFORMATION_NOT_SENT;?>');
			})
			.finally(function () {
				document.getElementById('spinner').style.visibility = 'hidden';
			});
	});
	var reloadButton = document.getElementById('b_reload');
	if (reloadButton) reloadButton.addEventListener('click', function () {
		NativePanels.loadMainPanel({
			element: document.getElementById('mainPanel'),
			url: 'pages/<?php echo $pageInfo['page_name'];?>?<?php echo $pageInfo['query_string'];?>',
			title: '<?php echo ($action == 'project_modify') ? LANG_DEVICES_MODIFY : LANG_DEVICES_ADD;?>'
		});
	});

	var newButton = document.getElementById('b_new');
	if (newButton) newButton.addEventListener('click', function () {
		NativePanels.loadMainPanel({
			element: document.getElementById('mainPanel'),
			url: 'pages/projects-add.php',
			title: '<?php echo LANG_DEVICES_ADD;?>'
		});
	});

	var deleteButton = document.getElementById('b_delete');
	if (deleteButton) deleteButton.addEventListener('click', function () {
		if (!window.confirm('<?php echo LANG_GENERAL_CONFIRM_BOX_BUTTON ?>')) return;
		var data = new URLSearchParams();
		data.set('project', deleteButton.getAttribute('rel'));
		data.set('action', 'remove');
		data.set('token', '<?php echo $_SESSION['csrf_token'];?>');
		fetch('pages/projects-delete.php', { method: 'POST', body: data, credentials: 'same-origin' })
			.then(function (response) { return response.json(); })
			.then(function (response) {
				NativePanels.notify(response.message);
				if (response.status) NativePanels.loadMainPanel({ element: document.getElementById('mainPanel'), url: 'pages/projects-list.php' });
			})
			.catch(function () {
				NativePanels.notify('<?php echo LANG_GENERAL_INFORMATION_NOT_SENT;?>');
			});
	});
</script>