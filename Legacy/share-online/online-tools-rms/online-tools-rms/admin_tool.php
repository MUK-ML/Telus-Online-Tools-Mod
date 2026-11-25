<?php
include("configuration.php"); 
require_once("database/database.php");
require_once("validator.php");

//start session
Start_Session();

//check if session is active
CheckSession();

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

// Validation
try {
	$validateData = $_POST;
	
	if(isset($_POST['searchType']) AND $_POST['searchType'] == "userName") {
		$validateData['searchByName'] = $_POST['searchVal'];
	}
	elseif(isset($_POST['searchType']) AND $_POST['searchType'] == "userType") {
		$validateData['searchByType'] = $_POST['searchVal'];
	}

	$noScriptCheck = function($value) {
		return preg_match('/<script>/', $value) === 0;
	};

	$validationRules = [
		[
			'id' => 'updateType',
			'fieldName' => "Update Type",
			'rules' => ['/^(1|2)+$/'],
			'errorMessage' => "It can be either 1 - for adding new version, 2 - for updating existing version."
		],
		[
			'id' => 'ver_id',
			'fieldName' => "Version ID",
			'rules' => ['numeric']
		],
		[
			'id' => 'version_name',
			'fieldName' => "Version Name",
			'rules' => ['/^[a-zA-Z0-9\s.]+$/'],
			'errorMessage' => 'Must contain only letters, numbers, spaces, and periods. Eg. (v10.1, v20, v21.2.1)'
		],
		[
			'id' => 'inscope_sub',
			'fieldName' => "In-scope Subjects",
			'rules' => ['/^[0-9,]+$/'],
			'errorMessage' => "Only comma separated numeric values expected. Eg. (',3,', ',3,4,5,')"
		],
		[
			'id' => 'searchByName',
			'fieldName' => "Search by name",
			'rules' => ['/^[\p{L}\'\-]{1,}(?:[\s\-][\p{L}\'\-\s]{1,})*$/u'],
			'errorMessage' => 
				"Please enter a valid name. Examples:
					<ul>
						<li>Single name (John, Smith)</li>
						<li>Full name (John Doe)</li>
						<li>With apostrophe (O'Connor)</li>
						<li>With hyphen (Jane-Smith)</li>
					</ul>"
		],
		[
			'id' => 'searchByType',
			'fieldName' => "Search by account type",
			'rules' => ['/^[1-8,]*$/'],
			'errorMessage' => 
				"Invalid option selected. Please select from the drop down menu."
		],
		[
			'id' => 'cloneVer',
			'fieldName' => "Clone Version",
			'rules' => ['numeric'],
			'errorMessage' => "Version ID to be cloned must be a numeric value."
		],
		[
			'id' => 'status',
			'rules' => ['numeric']
		],
		[
			'id' => 'app_version_value',
			'fieldName' => "Application Version",
			'rules' => ['/^v?[0-9]+(\.[0-9]+)*$/'],
			'errorMessage' => "Must be a valid version number. Eg. (v1.0, v2.1.3, 1.0.0)"
		],
	];

	$validator = new Validator();
	$isValid = $validator->validate($validateData, $validationRules);

	if (!$isValid) {
    echo $validator->getErrorHtml();
    exit;
	}

} catch (Exception $e) {
	http_response_code(500);
	echo json_encode([
		'status' => 'error',
		'message' => 'Internal server error'
	]);
	exit;
}

	
//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
	
if (isset($_POST['check']) AND $_POST['check']==2){	//if check=2, return user account search
	$sqlSELECT = "
		SELECT 
			u.*, 
			ut.display_name AS accountType
		FROM {$user_table} AS u
		LEFT JOIN {$user_type_table} AS ut ON u.user_type = ut.user_type_id";

	if ($_POST['searchType'] == "userName") {
		$sqlSELECT .= " WHERE u.display_name LIKE ?";
		$sqlParams = ['%' . $_POST['searchVal'] . '%'];
		$sqlParamsType = "s";
	} else {
		$searchVal_arr = explode(",", rtrim($_POST['searchVal'], ","));
		
		// Create placeholders for IN clause
		$placeholders = str_repeat('?,', count($searchVal_arr) - 1) . '?';
		
		$sqlSELECT .= " WHERE user_type IN ($placeholders)";
		$sqlParams = $searchVal_arr;
		$sqlParamsType = str_repeat("s", count($searchVal_arr));
	}

	$sqlSELECT .= " ORDER BY u.display_name";

	$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
	$count=$result->getAffectedRows();
	$rows = $result->findAll();

	echo "<table class='projectInfo' cellspacing='0'>";
	echo "<thead>";
	echo "<tr class='col_name'>";
	echo "<th class='center_l'>&nbsp;</th>";
	echo "<th width='250'>Name</th>";
	echo "<th width='250'>User Type</th>";
	echo "<th width='250'>E-mail</th>";
	echo "<th colspan='2'>Status</th>";
	echo "<th class='center_r'>&nbsp;</th>";
	echo "</tr></thead>";
	if ($count > 0 ) {
		foreach($rows as $row){
			echo "<tr><td class='center_l'>&nbsp;</td>";
			echo "<td class='even'>". $row['display_name'] ."</td>";
			echo "<td class='even'>". $row['accountType'] ."</td>";
			echo "<td class='even'>". $row['email'] ."</td>";
			echo "<td class='even'>";
			if ($row['account_status']==1) {
				echo "Active";
			}
			else {
				echo "Inactive";
			}
			echo "</td>";
			echo "<td class='even'>";
			echo "<div id='edit_user_Btn-". $row['user_id'] ."' style='float: right;'>";
				echo "<span class='ds' style=''>";
					echo "<span class='lsbb'>";
						echo "<input class='lsb' type='button' value='Edit'>";
					echo "</span>";
				echo "</span>";
			echo "</div>";
			echo "<td class='center_r'>&nbsp;</td>";
			echo "</tr>";
		}
	}
	else {
		echo "<tr><td class='center_l'>&nbsp;</td>";
		echo "<td class='even' colspan='4' style='text-align: center;'>No Match</td>";
		echo "<td class='center_r'>&nbsp;</td>";
		echo "</tr>";
	}
	echo "</table>";
}
elseif (isset($_POST['check']) AND $_POST['check']==3){	//if check=3, edit user account
	$row = getUserById($_POST['user_id']);
	
	//hidden user_ID DIV
	echo "<div id='edit_account_id' style='display: none;'>". (int)$_POST['user_id'] ."</div>";
	
	//update status table
	echo "<table class='status_table' cellspacing='0'>";
		echo "<tr>";
			echo "<td id='update_status' class='update_status' style='display: none;'></td>";
		echo "</tr>";
	echo "</table>";
	
	//user info table
	echo "<table class='editUser' cellspacing='0'>";
	
	//name
	echo "<tr>";
	echo "<th class='row_name'>Name</th>";
	echo "<td class='input_data'>". $row['display_name'] ."</td>";
	echo "</tr>";
	
	//email
	echo "<tr>";
	echo "<th class='row_name'>E-mail</th>";
	echo "<td class='input_data'>". $row['email'] ."</td>";
	echo "</tr>";
	
	//Account type
	echo "<tr>";
	echo "<th class='row_name'>Account Type</th>";
	echo "<td class='input_data'>";
	echo "<select id='acc_type'>";
	$sqlSELECT = "
    SELECT * 
    FROM {$user_type_table}";

	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();

	foreach($rows as $row2) {
		echo '<option value="' . htmlspecialchars($row2['user_type_id'], ENT_QUOTES, 'UTF-8') . '"' . 
				($row['user_type'] == $row2['user_type_id'] ? ' selected' : '') . '>' . 
				htmlspecialchars($row2['display_name'], ENT_QUOTES, 'UTF-8') . '</option>';
	}
	echo "</td>";
	echo "</tr>";
	
	//account status
	echo "<tr>";
	echo "<th class='row_name'>Status</th>";
	echo "<td class='input_data'>";
	echo "<input type='radio' value='1' name='account_status'";
			if ($row['account_status']==1)
				echo " checked";
	echo "> Active <br />";
	echo "<input type='radio' value='0' name='account_status'";
			if ($row['account_status']==0)
				echo " checked";
	echo "> Inactive";
	echo "</td>";
	echo "</tr>";

	//update button
	echo "<tr>";
	echo "<td class='odd' colspan='2'>";
		echo "<div id='update_account_Btn' style='float: right;'>";
			echo "<span class='ds'>";
				echo "<span class='lsbb'>";
					echo "<input class='lsb' type='button' value='Update'>";
				echo "</span>";
			echo "</span>";
		echo "</div>";
	echo "</td>";
	echo "</tr>";
	echo "</table>";
}
elseif (isset($_POST['check']) AND $_POST['check']==4){	//if check=4, update user account

	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}
	else {
		#passed the test, we replace the CSRF token with a fresh one
		create_csrf_token();
	}

	$updateSQL = "
    UPDATE {$user_table}
    SET 
			account_status = ?,
			user_type = ?
    WHERE user_id = ?";

	$sqlParams = [
		(int)$_POST['account_status'],
		$_POST['account_type'],
		(int)$_POST['account_id']
	];
	$sqlParamsType = "isi"; // integer, string, integer

	$result = $DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType);

	if (!$result){
		db_fail('Unable to update account', $DB_SECURE->getError());
	} else {
		#get email address for this Account
		$_user_data = getUserById($_POST['account_id']);
		
		$_message = "Account updated successfully. Email: ". $_user_data['email'] .".";
		
		//check Single Login and look for existing user account with matching email address
		$_link_result = linkSingleLoginAccount($_user_data['email'],$_SESSION['single_login_site_id']);	

		$_message .= "<br/>".$_link_result;
		
		echo $_message;
	}
}
elseif (isset($_POST['check']) AND $_POST['check']==5){	//if check=5, create user account

	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}
	else {
		#passed the test, we replace the CSRF token with a fresh one
		create_csrf_token();
	}
	
	#check if email address already exist.
	$row = findUserByEmail($_POST['account_email'],$DB_SECURE);
	
	if ($row) {
		echo "Email address already exist.";
		exit();
	}
			
	$insertSQL = "
		INSERT INTO {$user_table} 
		(fname, lname, display_name, email, user_type)
		VALUES ( ?, ?, ?, ?, ?)";

	$sqlParams = [
		$_POST['account_fname'],
		$_POST['account_lname'],
		$_POST['account_fname'] . " " . $_POST['account_lname'],
		$_POST['account_email'],
		$_POST['account_type']
	];

	$sqlParamsType = "ssssi"; // All strings except user_type which is integer
	
	if (!$DB_SECURE->query($insertSQL, $sqlParams, $sqlParamsType))
	{
		db_fail('Unable to create account', $DB_SECURE->getError());
	}
	else {
		$_message = "Account added successfully. Email: ". $_POST['account_email'] .".";	
		
		//check Single Login and look for existing user account with matching email address
		$_link_result = linkSingleLoginAccount($_POST['account_email'],$_SESSION['single_login_site_id']);	

		$_message .= "<br/>".$_link_result;
		
		echo $_message;
	}
}
elseif (isset($_POST['check']) AND $_POST['check']==6){	//if check=6, update application version

	#do we have matching csrf token?
	if (!validate_csrf_token($_POST['token'])) {
		echo "Page token expired.  Please refresh the page and try again.";
		exit();
	}
	else {
		#passed the test, we replace the CSRF token with a fresh one
		create_csrf_token();
	}

	$updateSQL = "UPDATE configuration SET configvalue = ? WHERE configname = 'site_application_version_rms'";
	$sqlParams = [$_POST['app_version_value']];
	$sqlParamsType = "s";

	if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType)) {
		echo "Error updating application version.";
	} else {
		echo "updated";
	}
}
else {

#generate new CSRF token
create_csrf_token();

?>
<div id='admin_tool_main'>
	<div id='form-wrapper'>
		<fieldset>
			<p>
				<label for="page_transition" style="opacity: 1;font-weight: bold;float: left;">What would you like to modify?</label>
				<div style='float: left;padding-left: 10px;'>
					<select id='admin_mod_type' alt='Type of modification'>
					<option value='0' selected>Please Select</option>
					<option value='add_user_accounts' >Add New User Account</option>
					<option value='existing_user_accounts' >Existing User Accounts</option>
					<option value='application_version' >Application Version</option>
					</select>
				</div>
				<div class='clear'></div>
			</p>
			<p>
				<div id='mod_area' ></div>
			</p>
		</fieldset>
	</div>
</div>
<div id='add_user_accounts'>
	<table class="status_table" cellspacing="0">
		<input type='hidden' id='token' value='<?php echo $_SESSION['csrf_token'];?>' />
		<tr>
			<td id="update_status" class="update_status" style="display: none;"></td>
		</tr>
	</table>
	<table class='editUser' cellspacing='0'>
		<tr>
			<th class='row_name'>Account Type</th>
			<td class='input_data'>
			<select id='acc_type'>
			<?php
				$sqlSELECT = "
					SELECT 
						user_type_id, 
						display_name 
					FROM {$user_type_table}";
				
				$result = $DB_SECURE->query($sqlSELECT);
				$rows = $result->findAll();
				
				foreach ($rows as $row) {
					echo '<option value="' . htmlspecialchars($row['user_type_id'], ENT_QUOTES, 'UTF-8') . '">' . 
							htmlspecialchars($row['display_name'], ENT_QUOTES, 'UTF-8') . '</option>';
				}
			?>
			</select>
			</td>
		</tr>		
		<tr id='fname_row'>
			<th class='row_name'>First Name</th>
			<td class='input_data'><input id='acc_fname' type='text' size='50' maxlength='50' /></td>
		</tr>
		
		<tr id='lname_row'>
			<th class='row_name'>Last Name</th>
			<td class='input_data'><input id='acc_lname' type='text' size='50' maxlength='50' /></td>
		</tr>
		
		<tr>
			<th class='row_name'>E-mail</th>
			<td class='input_data'><input id='acc_email' type='text' size='50' maxlength='50' /></td>
		</tr>
		
		
		
		<tr>
			<td class="odd" colspan="2">
				<div id='acc_alert_msg' style="float: left; color: red; font-weight: bold;padding: 7px 0 0 10px;"></div>
				<div id="create_account_Btn" style="float: right;">
					<span class="ds">
						<span class="lsbb">
							<input class="lsb" type="button" value="Create">
						</span>
					</span>
				</div>
			</td>
		</tr>
	</table>
</div>
<div id='application_version'>
	<table class="status_table" cellspacing="0">
		<input type='hidden' id='token' value='<?php echo $_SESSION['csrf_token'];?>' />
		<tr>
			<td id="update_status" class="update_status" style="display: none;"></td>
		</tr>
	</table>
	<table class='editUser' cellspacing='0'>
		<tr>
			<th class='row_name'>Current Version</th>
			<td class='input_data'><?php echo htmlspecialchars(config_load('site_application_version_rms'), ENT_QUOTES, 'UTF-8'); ?></td>
		</tr>
		<tr>
			<th class='row_name'>New Version</th>
			<td class='input_data'><input id='app_version_value' type='text' size='30' maxlength='50' placeholder='e.g. v1.2.3' /></td>
		</tr>
		<tr>
			<td class="odd" colspan="2">
				<div id='app_version_alert_msg' style="float: left; color: red; font-weight: bold; padding: 7px 0 0 10px;"></div>
				<div id="update_app_version_Btn" style="float: right;">
					<span class="ds">
						<span class="lsbb">
							<input class="lsb" type="button" value="Update">
						</span>
					</span>
				</div>
			</td>
		</tr>
	</table>
</div>
<div id='existing_user_accounts'>
	<div id='search_options' style='padding-left: 10px;'>
		<input type='hidden' id='token' value='<?php echo $_SESSION['csrf_token'];?>' />
		<div style='float: left;height: 70px;padding-right: 20px;padding-top: 35px;'>
			<b>Search by name:</b> <input type='text' id='user_name' size='30'/>
		</div>
		<div style='float: left;background-color: #ccc;width: 1px; height: 60px;margin-top: 20px'></div>
		<div style='float: left;height: 70px;font-weight: bold;padding: 40px 20px 0 20px;'>
		Or
		</div>
		<div style='float: left;background-color: #ccc;width: 1px; height: 60px;margin-top: 20px'></div>
		<div style='float: left;height: 120px;padding: 0 20px;'>
			<div style='float: left;padding-top: 35px;padding-right: 5px;'><b>Search by account type:</b></div>
			<div style='float: left;'>
			<?php
				$sqlSELECT = "
						SELECT 
								user_type_id, 
								display_name
						FROM {$user_type_table}";
				
				$result = $DB_SECURE->query($sqlSELECT);
				$rows = $result->findAll();
				foreach($rows as $row){
					echo "<input type='checkbox' name='user_type' value='". $row['user_type_id'] ."' />". $row['display_name'] ."<br />";
				}
			?>
			</div>
		</div>
		<div style='float: left;background-color: #ccc;width: 1px; height: 60px;margin-top: 20px'></div>
		<div id='search_button' style='float: left;padding: 30px 0 0 20px;'>
			<?php
				echo "<div id='search_user_Btn' >";
					echo "<span class='ds' style=''>";
						echo "<span class='lsbb'>";
							echo "<input class='lsb' type='button' value='Search'>";
						echo "</span>";
					echo "</span>";
				echo "</div>";
			?>
		</div>
	</div>
	<div class='clear'></div>
	<div id='search_result' style='padding-top: 50px;'></div>
</div>
<?php
}

?>