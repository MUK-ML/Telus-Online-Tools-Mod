<?php
/**
*   $Id: issues-add.php 53 2018-07-25 14:56:05Z x119808 $
*/
    
require_once '../includes/functions.php';

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

$vars = http_parse_incoming();
$action = 'issue_save';
$projectsStringArray = array();
$projectsString = array();
$isValid = initInternalPage('issues_view');
$pageInfo = http_extract_current_page(__FILE__);

// Validation
// Vendor
if(isset($vars['vendor']) && !preg_match('/^[0-9]+$/', $vars['vendor'])) {
	echo "1";
	http_response_code(400); // Bad Request
	echo "Invalid params.";
	exit;
}

// search term
if (isset($vars['model']) && preg_match('/<script.*?>/i', $vars['model'])) {
	http_response_code(400); // Bad Request
	echo "Invalid params.";
	exit;
}

// search term
if (isset($vars['project_name']) && preg_match('/<script.*?>/i', $vars['project_name'])) {
	http_response_code(400); // Bad Request
	echo "Invalid params.";
	exit;
}

//Search all devices for the combo
$sqlSELECT = "
    SELECT p.*, v.vendor_name
    FROM projects as p
        LEFT JOIN vendors as v USING(vendor_id)
    ORDER BY project_id
";

$result = $DB_SECURE->query($sqlSELECT);
$rows = $result->findAll();

foreach ($rows as $data) {
    $devices[$data['vendor_id']][] = array(
        'vendor_id' => $data['vendor_id'],
        'device_id' => $data['project_id'],
        'name' => ($data['name'] == $data['model'] ? $data['name'] : $data['name'].' - '.$data['model']),
        'bits' => $data['bits']
    );
}

// Saving
if ($vars['action'] === 'issue_save' || $vars['action'] === 'issue_modify') {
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
	$valueBrief = trim($_POST['brief']) ?? '';
	$valueReported = trim($_POST['reported']) ?? '';
	$valueDetail = trim($_POST['detail']) ?? '';
	$valueArea = $_POST['area'] ?? '';
	$valueDate = $_POST['date'] ?? '';
	$valueTechnology = $_POST['technology'] ?? '';
	$valueBand = $_POST['band'] ?? '';
	$valueCarrier = $_POST['carrier'] ?? '';
	$valuePriority = $_POST['priority'] ?? '';
	$valueComments = trim($_POST['comments']) ?? '';
	$valueActivities = trim($_POST['activities']) ?? '';
	$valueStatus = $_POST['status'] ?? '';
	$valueStatus2 = $_POST['status_2'] ?? '';
	$valueRelatedTo = $_POST['related_to'] ?? '';
	$valueBrandsSelect = $_POST['brands_select'] ?? '';
	$valueDateClosed = $_POST['date_closed'] ?? '';
	$valueDateRootCause = $_POST['date_root_cause'] ?? '';
	$valueDateFixed = $_POST['date_fixed'] ?? '';
	
	//check Brief
	if (!$valueBrief) {
		$validationErrorMessage[] = 'Brief is required.';
		$validationError = true;
	}
	elseif(preg_match('/<script.*?>/i', $valueBrief)) {
		$validationErrorMessage[] = 'Invalid Brief. Please use only letters, numbers, spaces, and common punctuation.';
		$validationError = true;
	}
	
	//check Reported By
	if (!$valueReported) {
		$validationErrorMessage[] = 'Reported By is required.';
		$validationError = true;
	}
	elseif(!preg_match("/^[a-zA-Z]+([ '-][a-zA-Z]+)*$/", $valueReported)) {
		$validationErrorMessage[] = "Invalid Reported By value. Only alphabets, spaces, hyphens, and apostrophes are allowed.";
		$validationError = true;
	}
	
	//check Detail
	if (!$valueDetail) {
		$validationErrorMessage[] = 'Detail is required.';
		$validationError = true;
	}
	elseif(preg_match('/<script.*?>/i', $valueDetail)) {
		$validationErrorMessage[] = 'Invalid Detail. Please use only letters, numbers, spaces, and common punctuation.';
		$validationError = true;
	}
	
	//check Area
	if (!$valueArea) {
		$validationErrorMessage[] = 'Area is required.';
		$validationError = true;
	}
	elseif(!ctype_digit($valueArea)) {
		$validationErrorMessage[] = 'Invalid Area selection. Please select from the drop down list.';
		$validationError = true;
	}
	
	// Date - Date format dd/mm/yyyy
	if (!$valueDate) {
		$validationError = true;
		$validationErrorMessage[] = "Date Opened is required.";
	}
	elseif (!preg_match('/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $valueDate)) {
		$validationError = true;
		$validationErrorMessage[] = "Date Opened must be in the format yyyy-mm-dd.";
	}
	
	//check Technology
	if (!$valueTechnology) {
		$validationErrorMessage[] = 'Technology is required.';
		$validationError = true;
	}
	elseif(!ctype_digit($valueTechnology)) {
		$validationErrorMessage[] = 'Invalid Technology selection. Please select from the drop down list.';
		$validationError = true;
	}
	
	//check Band
	if (!$valueBand) {
		$validationErrorMessage[] = 'Band is required.';
		$validationError = true;
	}
	elseif(!ctype_digit($valueBand)) {
		$validationErrorMessage[] = 'Invalid Band selection. Please select from the drop down list.';
		$validationError = true;
	}
	
	//check Carrier
	if (!$valueCarrier) {
		$validationErrorMessage[] = 'Carrier is required.';
		$validationError = true;
	}
	elseif(!ctype_digit($valueCarrier)) {
		$validationErrorMessage[] = 'Invalid Carrier selection. Please select from the drop down list.';
		$validationError = true;
	}
	
	//check Priority
	if (!$valuePriority) {
		$validationErrorMessage[] = 'Priority is required.';
		$validationError = true;
	}
	elseif(!ctype_digit($valuePriority)) {
		$validationErrorMessage[] = 'Invalid Priority selection. Please select from the drop down list.';
		$validationError = true;
	}
	
	//check comment
	if($valueComments && preg_match('/<script.*?>/i', $valueComments)) {
		$validationErrorMessage[] = 'Invalid Comments. Please use only letters, numbers, spaces, and common punctuation.';
		$validationError = true;
	}
	
	//check activities
	if($valueActivities && preg_match('/<script.*?>/i', $valueActivities)) {
		$validationErrorMessage[] = 'Invalid Activities. Please use only letters, numbers, spaces, and common punctuation.';
		$validationError = true;
	}
	
	//check Status
	if (!$valueStatus) {
		$validationErrorMessage[] = 'Status is required.';
		$validationError = true;
	}
	elseif(!ctype_digit($valueStatus)) {
		$validationErrorMessage[] = 'Invalid Status selection. Please select from the drop down list.';
		$validationError = true;
	}
	
	//check Status 2
	if (!$valueStatus2) {
		$validationErrorMessage[] = 'Status 2 is required.';
		$validationError = true;
	}
	elseif(!ctype_digit($valueStatus2)) {
		$validationErrorMessage[] = 'Invalid Status 2 selection. Please select from the drop down list.';
		$validationError = true;
	}
	
	// Related To - ['UNDETERMINED', 'BOTH', 'DEVICE', 'NETWORK']
	if (!$valueRelatedTo) {
		$validationErrorMessage[] = 'Related To is required.';
		$validationError = true;
	}
	elseif(!in_array($valueRelatedTo, ["UNDETERMINED", "BOTH", "DEVICE", "NETWORK"])) {
		$validationErrorMessage[] = 'Invalid Related To selection.  Please select a status from drop down list.';
		$validationError = true;
	}
	
	//check Brands
	if($valueBrandsSelect && !ctype_digit($valueBrandsSelect)) {
		$validationErrorMessage[] = 'Invalid Brands selection. Please select from the list.';
		$validationError = true;
	}
	
	// Date Closed - Date format dd/mm/yyyy
	if ($valueDateClosed && !preg_match('/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $valueDateClosed)) {
		$validationError = true;
		$validationErrorMessage[] = "Date Closed must be in the format yyyy-mm-dd.";
	}
	
	// Date Root cause - Date format dd/mm/yyyy
	if ($valueDateRootCause && !preg_match('/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $valueDateRootCause)) {
		$validationError = true;
		$validationErrorMessage[] = "Date Root Cause must be in the format yyyy-mm-dd.";
	}
	
	// Date Root Fixed - Date format dd/mm/yyyy
	if ($valueDateFixed && !preg_match('/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $valueDateFixed)) {
		$validationError = true;
		$validationErrorMessage[] = "Date Fixed must be in the format yyyy-mm-dd.";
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
		
    $_keywords = array(
			(string)$vars['brief'],
			(string)$vars['reported_by'],
    );
    //Check fields
    
    // Find vendor and device information
    $projectIds = explode('|', $vars['projects']);
    $placeholders = implode(',', array_fill(0, count($projectIds), '?'));
    
    $sqlSELECT = "
        SELECT p.name, p.model, v.vendor_name
        FROM projects AS p
        LEFT JOIN vendors AS v USING (vendor_id)
        WHERE p.project_id IN ($placeholders)
    ";
    
    $result = $DB_SECURE->query($sqlSELECT, $projectIds, str_repeat('i', count($projectIds)));
    $rows = $result->findAll();
    
    $_info = array('devices' => [], 'vendors' => [], 'devices_long' => []);
    foreach ($rows as $data) {
        $_info['devices'][] = trim($data['model']);
        $_info['vendors'][] = trim($data['vendor_name']);
        $_info['devices_long'][] = (trim($data['name']) == trim($data['model']) ? trim($data['name']) : trim($data['name']).' '.trim($data['model']));
        
        $_keywords[] = $data['model'];
        $_keywords[] = $data['vendor_name'];        
    }        
    $_info = json_encode($_info);    
    
    //
    if ($vars['action'] === 'issue_modify') {
        if (empty($vars['issue'])) {
            $return = array(
                'status'    => false,
                'message' => LANG_GENERAL_NO_ID
            );
            echo json_encode($return);
            exit();
        }
        // Get the issue before change
        $sqlSELECT = "
            SELECT i.issue_id, i.brief, i.detail, i.comments, i.projects, i.discovered_date, i.reported_by, i.priority, i.area_id, i.band_id, i.technology_id, i.carrier_id, i.status_id, i.status_2, i.related_to, i.brands, i.date_closed, i.date_root_cause, i.date_fixed,
                s.status_name,
                t.name as technology_name,
                b.name as band_name,
                c.name as carrier_name,
                f.name as area_name
            FROM issues as i
             JOIN status as s ON (s.status_id=i.status_id)
             JOIN technologies as t ON (t.technology_id=i.technology_id)
             JOIN bands as b ON (b.band_id=i.band_id)
             JOIN carriers as c ON (c.carrier_id=i.carrier_id)
             JOIN functional_areas as f ON (f.area_id=i.area_id)
            WHERE issue_id = ?
        ";    
        $result = $DB_SECURE->query($sqlSELECT, [(int)$vars['issue']], "i");
        $issueInfo = $result->findOne();        
        // Update        
        $sqlUPDATE = "
            UPDATE issues SET
                `brief` = ?,
                `detail` = ?,
                `comments` = ?,                
                `projects` = ?,
                `discovered_date` = ?,
                `reported_by` = ?,
                `area_id` = ?,
                `technology_id` = ?,
                `band_id` = ?,
                `carrier_id` = ?,
                `priority` = ?,
                `activities` = ?,
                `status_id` = ?,
                `devices` = ?, 
                `info_text` = ?, 
                `status_2` = ?,
                `related_to` = ?, 
                `keywords` = ?,
                `brands` = ?,
                `date_closed` = ?,
                `date_root_cause` = ?,
                `date_fixed` = ?
            WHERE issue_id = ?
        ";
        
        $sqlParams = [
            $vars['brief'],
            string_nl2br($vars['detail']),
            string_nl2br($vars['comments']),
            array_sum(explode('|', $vars['projects'])),
            date_to_mysql($vars['date']),
            $vars['reported'],
            (int)$vars['area'],
            (int)$vars['technology'],
            (int)$vars['band'],
            (int)$vars['carrier'],
            (int)$vars['priority'],
            string_nl2br($vars['activities']),
            (int)$vars['status'],
            $vars['projects'],
            $_info,
            (int)$vars['status_2'],
            $vars['related_to'],
            app_create_keywords($_keywords),
            (int)$vars['brands_select'],
            ($vars['date_closed'] == '') ? null : date_to_mysql($vars['date_closed']),
            ($vars['date_root_cause'] == '') ? null : date_to_mysql($vars['date_root_cause']),
            ($vars['date_fixed'] == '') ? null : date_to_mysql($vars['date_fixed']),
            (int)$vars['issue']
        ];
        
        $sqlParamsType = "sssissiiiiisissississsi";
        
        $result = $DB_SECURE->query($sqlUPDATE, $sqlParams, $sqlParamsType);
        
        if ($result->getAffectedRows() > 0) {
            $history = IssueCreateHistory($issueInfo, $vars);

            if (is_array($history) && sizeof($history) > 0) {
                $build_insert_result = $dbId_old->sql_build_array_secure("MULTI_INSERT", "issues_history", $history);
                $DB_SECURE->query($build_insert_result['query'], $build_insert_result['queryParams'], $build_insert_result['queryParamsType']);
            }
            //
            $return = array(
                'status'    => true,
                'message' => LANG_ISSUES_MODIFIED
            );
        } else {
            $return = array(
                'status'    => false,
                'message' => LANG_ISSUES_MODIFIED_ERROR
            );        
        }
    } elseif ($vars['action'] === 'issue_save') {
        if ($vars['brief']) {            
            $sqlINSERT = "
                INSERT INTO issues (
                    `brief`, `detail`, `comments`, `created_on`, `projects`,
                    `discovered_date`, `reported_by`, `area_id`, `technology_id`,
                    `band_id`, `carrier_id`, `priority`, `activities`, `status_id`,
                    `user_id`, `devices`, `info_text`, `status_2`, `related_to`,
                    `keywords`, `brands`, `date_closed`, `date_root_cause`, `date_fixed`    
                ) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";
            
            $sqlParams = [
                $vars['brief'],
                string_nl2br($vars['detail']),
                string_nl2br($vars['comments']),
                time(),
                array_sum(explode('|', $vars['projects'])),
                date_to_mysql($vars['date']),
                $vars['reported'],
                (int)$vars['area'],
                (int)$vars['technology'],
                (int)$vars['band'],
                (int)$vars['carrier'],
                (int)$vars['priority'],
                string_nl2br($vars['activities']),
                (int)$vars['status'],
                (int)$_SESSION['user_id'],
                $vars['projects'],
                $_info,
                (int)$vars['status_2'],
                (string)$vars['related_to'],
                app_create_keywords($_keywords),
                (int)$vars['brands_select'],
                ($vars['date_closed'] == '') ? null : date_to_mysql($vars['date_closed']),
                ($vars['date_root_cause'] == '') ? null : date_to_mysql($vars['date_root_cause']),
                ($vars['date_fixed'] == '') ? null : date_to_mysql($vars['date_fixed'])
            ];
            
            $sqlParamsType = "ssssissiiiiisiissississs";
            
            $result = $DB_SECURE->query($sqlINSERT, $sqlParams, $sqlParamsType);
            
            if ($result->getAffectedRows() > 0) {
                $return = array(
                    'status'    => true,
                    'message' => LANG_ISSUES_CREATED
                );
            } else {
                $return = array(
                    'status'    => false,
                    'message' => LANG_ISSUES_CREATED_ERROR
                );        
            }
        }
    }
    echo json_encode($return);
    exit();
} else {
    // All the basic information
    $projects = getProjects();
    $areas = getAreas();
    $bands = getBands();
    $techs = getTechnologies();
    $carriers = getCarriers();
    $priorities = getPriorities();
    $status = getStatus();
    $vendors = getVendors();
    $brands = getBrands();
    // Issue Information
    if ($vars['issue']) {
        $action = 'issue_modify';
        // Get Project
        $sqlSELECT = "SELECT * FROM issues WHERE issue_id = ?";
        $result = $DB_SECURE->query($sqlSELECT, [(int)$vars['issue']], "i");
        $issueInfo = $result->findOne();
        // Get Projects for this issue
        $projectIds = explode('|', $issueInfo['devices']);
        $placeholders = implode(',', array_fill(0, count($projectIds), '?'));
        
        $sqlSELECT = "SELECT project_id, bits FROM projects WHERE project_id IN ($placeholders)";
        $result = $DB_SECURE->query($sqlSELECT, $projectIds, str_repeat('i', count($projectIds)));
        $rows = $result->findAll();
        
        foreach ($rows as $data) {
            $projectsStringArray[] = $data['project_id'];
            $projectsString[] = $data['project_id'];
        }            
        $projectsString = implode('|', $projectsStringArray);
    }
}
?>
<div id="formWrapper">
	<form name="myform" id="myform" action="pages/issues-add.php" method="post" autocomplete="off" />
		<input type="hidden" id="selected_projects" name="selected_projects" value="<?php echo $projectsString; ?>" class="" />
		<input type="hidden" id="issue" name="issue" value="<?php echo (int)$vars['issue']; ?>" class="" />
		<!-- BUTTONS -->
		<fieldset class="submit">
			<input class="submit reload" id="b_reload" type="button" value="<?php echo LANG_GENERAL_RELOAD;?>" />
			<input class="submit" id="submit" type="submit" value="<?php echo LANG_GENERAL_SAVE;?>" /> 
			<?php if( $action == 'issue_modify' ){?>
			<input class="submit new" id="b_new" rel="" type="button" value="<?php echo LANG_GENERAL_ADD;?>" />
			<?php }?> 
			<?php if( $action == 'issue_modify' && getIssueDeletePermission() ){?>
				<input class="submit delete" id="b_delete" rel="<?php echo $vars['issue']?>" type="button" value="<?php echo ( (!$issueInfo['deleted'])?LANG_GENERAL_DELETE:LANG_GENERAL_RECOVER );?>" />
			<?php }?> 
		</fieldset>
		<!-- BUTTONS -->
		<fieldset>  
			<legend><span><?php echo LANG_ISSUES_BASIC_INFO;?></span></legend>  
			<ol>  
				<?php if ($vars['issue']){?>
				<li>  
					<label for="brief">Issue ID</label>  
					<?php echo $issueInfo['issue_id']; ?>
				</li> 
				<?php }?>
				<li>  
					<label for="brief"><?php echo LANG_ISSUES_BRIEF;?>:<em>*</em></label>  
					<input id="brief" name="brief" class="text validate['required']" type="text" value="<?php echo htmlentities(string_unclean_value($issueInfo['brief'])); ?>" />  
				</li>
				<li>  
					<label for="reported"><?php echo LANG_ISSUES_REPORTED_BY;?>:<em>*</em></label>  
					<input id="reported" name="reported" class="text validate['required']" type="text" value="<?php echo ($issueInfo['reported_by']); ?>" />  
				</li>
				<li>
					<label for="detail"><?php echo LANG_ISSUES_DETAIL;?>:<em>*</em></label>  
					<textarea id="detail" name="detail" class="text validate['required']" /><?php echo stripslashes(string_unclean_value(string_br2nl($issueInfo['detail']))); ?></textarea>  
				</li>
				<li>  
					<label for="status"><?php echo LANG_ISSUES_STATUS;?>:<em>*</em></label>
					<select id="status" name="status" class="text"/>  
					<?php foreach( $status as $key => $value ){ ?>
						<?php $selected = ($issueInfo['status_id']==$value['status_id'])?'selected':''; ?>
						<option value="<?php echo $value['status_id']; ?>" <?php echo $selected; ?>><?php echo $value['status_name']; ?></option>
					<?php } ?>
					</select>  
				</li>				
				<?php
					$_selected_status['one'] = ($issueInfo['status_2']==1)?'selected':'';
					$_selected_status['two'] = ($issueInfo['status_2']==2)?'selected':'';
					$_selected_status['three'] = ($issueInfo['status_2']==3)?'selected':'';
					$_selected_status['four'] = ($issueInfo['status_2']==4)?'selected':'';
				?>				
				<li>  
					<label for="status_2"><?php echo LANG_ISSUES_STATUS;?> 2:<em>*</em></label>
					<select id="status_2" name="status_2" class="text"/>  
						<option value="1" <?php echo $_selected_status['one']; ?>>Replicated, being investigated</option>
						<option value="2" <?php echo $_selected_status['two']; ?>>Replicated, root cause not identified</option>
						<option value="3" <?php echo $_selected_status['three']; ?>>Unable to replicate</option>
						<option value="4" <?php echo $_selected_status['four']; ?>>Monitor</option>
					</select>  
				</li>	
				<?php
					$_selected_related[0] = ($issueInfo['related_to']==='UNDETERMINED')?'selected':'';
					$_selected_related[1] = ($issueInfo['related_to']==='BOTH')?'selected':'';
					$_selected_related[2] = ($issueInfo['related_to']==='DEVICE')?'selected':'';
					$_selected_related[3] = ($issueInfo['related_to']==='NETWORK')?'selected':'';
				?>				
				<li>
					<label for="related_to">Related To:<em>*</em></label>
					<select id="related_to" name="related_to" class="text"/>  
						<option value="UNDETERMINED" <?php echo $_selected_related[0]; ?>>UNDETERMINED</option>
						<option value="BOTH" <?php echo $_selected_related[1]; ?>>BOTH</option>
						<option value="DEVICE" <?php echo $_selected_related[2]; ?>>DEVICE</option>
						<option value="NETWORK" <?php echo $_selected_related[3]; ?>>NETWORK</option>
					</select>  
				</li>
				<li>  
					<label for="area"><?php echo LANG_ISSUES_AREA;?>:<em>*</em></label>
					<select id="area" name="area" class="text"/>  
					<?php foreach( $areas as $key => $value ){ ?>
						<?php $selected = ($issueInfo['area_id']==$value['area_id'])?'selected':''; ?>
						<option value="<?php echo $value['area_id']; ?>" <?php echo $selected; ?>><?php echo $value['area_name']; ?></option>
					<?php } ?>
					</select>  
				</li>
				<li>  
					<label for="date"><?php echo LANG_ISSUES_DATE;?>:<em>*</em></label>  
					<input id="date" name="date" class="text validate['required']" type="date" value="<?php echo htmlspecialchars(substr((string)$issueInfo['discovered_date'], 0, 10), ENT_QUOTES, 'UTF-8'); ?>" />
				</li>
				<li>  
					<label for="date_root_cause"><?php echo LANG_ISSUES_DATE_ROOT_CAUSE;?>:</label>  
					<input id="date_root_cause" name="date_root_cause" class="text" type="date" value="<?php echo htmlspecialchars(substr((string)$issueInfo['date_root_cause'], 0, 10), ENT_QUOTES, 'UTF-8'); ?>" />
				</li>	
				<li>  
					<label for="date_fixed"><?php echo LANG_ISSUES_DATE_FIXED;?>:</label>  
					<input id="date_fixed" name="date_fixed" class="text" type="date" value="<?php echo htmlspecialchars(substr((string)$issueInfo['date_fixed'], 0, 10), ENT_QUOTES, 'UTF-8'); ?>" />
				</li>	
				<li>  
					<label for="date_closed"><?php echo LANG_ISSUES_DATE_CLOSED;?>:</label>  
					<input id="date_closed" name="date_closed" class="text" type="date" value="<?php echo htmlspecialchars(substr((string)$issueInfo['date_closed'], 0, 10), ENT_QUOTES, 'UTF-8'); ?>" />
				</li>				
				<li>
					<label for="technology"><?php echo LANG_ISSUES_TECHNOLOGY;?>:<em>*</em></label>
					<select id="technology" name="technology" class="text"/>  
					<?php foreach( $techs as $key => $value ){ ?>
						<?php 
							if( $issueInfo['technology_id'] )
								$selected = ($issueInfo['technology_id']==$value['technology_id'])?'selected':'';
							else
								$selected = ($value['default'])?'selected':''; 
						?>
						<option value="<?php echo $value['technology_id']; ?>" <?php echo $selected; ?>><?php echo $value['technology_name']; ?></option>
					<?php } ?>
					</select>  
				</li>
				<li>  
					<label for="band"><?php echo LANG_ISSUES_BAND;?>:<em>*</em></label>
					<select id="band" name="band" class="text"/>
					<?php foreach( $bands as $key => $value ){ ?>
						<?php 
							if( $issueInfo['band_id'] )
								$selected = ($issueInfo['band_id']==$value['band_id'])?'selected':'';
							else
								$selected = ($value['default'])?'selected':''; 
						?>
						<option value="<?php echo $value['band_id']; ?>" <?php echo $selected; ?> ><?php echo $value['band_name']; ?></option>
					<?php } ?>
					</select>
				</li>
				<li>  
					<label for="carrier"><?php echo LANG_ISSUES_CARRIER;?>:<em>*</em></label>
					<select id="carrier" name="carrier" class="text"/>
					<?php foreach( $carriers as $key => $value ){ ?>
						<?php 
							if( $issueInfo['carrier_id'] )
								$selected = ($issueInfo['carrier_id']==$value['carrier_id'])?'selected':'';
							else
								$selected = ($value['default'])?'selected':''; 
						?>
						<option value="<?php echo $value['carrier_id']; ?>" <?php echo $selected; ?> ><?php echo $value['carrier_name']; ?></option>
					<?php } ?>
					</select>
				</li>
				<li>  
					<label for="priority"><?php echo LANG_ISSUES_PRIORITY;?>:<em>*</em></label>
					<select id="priority" name="priority" class="text"/>
					<?php foreach( $priorities as $key => $value ){ ?>
						<?php 
							if( $issueInfo['priority'] )
								$selected = ($issueInfo['priority']==$value['priority_id'])?'selected':'';
							else
								$selected = ($value['default'])?'selected':''; 
						?>
						<option value="<?php echo $value['priority_id']; ?>" <?php echo $selected; ?> ><?php echo $value['priority_name']; ?></option>
					<?php } ?>
					</select>
				</li>
				<li>
					<label for="vendor">Vendor:</label>  
					<select id="vendor" name="vendor" class="post text"/>  
						<option value="0">Select a Vendor</option>
					<?php foreach( $vendors as $key => $value ){ ?>
						<?php $selected = ($projectInfo['vendor_id']==$value['vendor_id'])?'selected':''; ?>
						<option value="<?php echo $value['vendor_id']; ?>" <?php echo $selected; ?>><?php echo $value['vendor_name']; ?></option>
					<?php } ?>
					</select>  
				</li>
				<li>
					<label for="vendor">Brands:<em></em></label>  
					<?php foreach( $brands as $key => $value ){ ?>
						<?php $selected = (((int)$value['bits'] & (int)$issueInfo['brands']) > 0 )?'checked':''; ?>
						<?php if ($selected != '' OR $value['enabled']==1) { ?>
						<input id="brands_<?php echo $value['brand_id'];?>" type="checkbox" class='brands_select' name="brands_select[]" value="<?php echo $value['bits'];?>" <?php echo $selected;?> /> <?php echo $value['display_name'];?>&nbsp;&nbsp;
						<?php }?>
					<?php } ?>
				</li>
				<li>
					<label for="vendor">Device List:</label>  				
					<div class="holder">
						<select id="device_1" name="device_1[]" class="post text" multiple="multiple" style="height:150px;" /> 
							
						</select> 
					</div>
				</li>
				<li>
					<label for="vendor">Affected Devices:</label>					
					<div class="holder" style="">
						<select id="device_2" name="device_2[]" class="post text" multiple="multiple" style="height:150px;" /> 
						<?php foreach( $projects as $key => $value ){ ?>
						<?php if ( in_array($value['project_id'],$projectsStringArray) ){?>
							<option value="<?php echo $value['project_id']; ?>"><?php echo ($value['project_name']==$value['model']?$value['project_name']:$value['project_name'].' - '.$value['model']); ?></option>
						<?php }?>
						<?php }?>
						</select>
					</div>					
				</li>	
				<!--<li>
					<label for="devices"><?php echo LANG_ISSUES_DEVICES;?>:<em>*</em></label>
					<?php foreach( $projects as $key => $value ){ ?>
						<?php $class = ( in_array($value['project_id'],$projectsStringArray) )?'project-selected':'project';	?>
						<span class="projects_sel <?php echo $class; ?>" id="project_<?php echo $value['project_id']; ?>" rel="<?php echo $value['bits']; ?>"><?php echo $value['project_name']; ?></span>
					<?php } ?>
				</li>-->
			</ol>  
		</fieldset>
		<fieldset class="alt">  
			<legend><span><?php echo LANG_ISSUES_MORE_INFO;?></span></legend>  
			<ol> 
				<li>  
					<label for="comments"><?php echo LANG_ISSUES_COMMENTS;?>:<br /></label>
					<textarea id="comments" name="comments" class="text" /><?php echo stripslashes(string_br2nl(string_unclean_value($issueInfo['comments']))); ?></textarea>  
				</li> 
				<li>  
					<label for="activities"><?php echo LANG_ISSUES_ACTIVITIES;?>:<br /></label>  
					<textarea id="activities" name="activities" class="text" /><?php echo stripslashes(string_br2nl(string_unclean_value($issueInfo['activities']))); ?></textarea>  
				</li> 
			</ol>  
		</fieldset>
		<!-- BUTTONS -->
		<fieldset class="submit">
			<input class="submit reload" id="b_reload" type="button" value="<?php echo LANG_GENERAL_RELOAD;?>" /> 
			<input class="submit" id="submit" type="submit" value="<?php echo LANG_GENERAL_SAVE;?>" /> 
			<?php if( $action == 'issue_modify' ){?>
			<input class="submit new" id="b_new" rel="" type="button" value="<?php echo LANG_GENERAL_ADD;?>" />
			<?php }?> 
			<?php if( $action == 'issue_modify' && getIssueDeletePermission() ){?>
				<input class="submit delete" id="b_delete" rel="<?php echo $vars['issue']?>" type="button" value="<?php echo ( (!$issueInfo['deleted'])?LANG_GENERAL_DELETE:LANG_GENERAL_RECOVER );?>" />
			<?php }?> 
		</fieldset>
		<!-- BUTTONS -->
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
	document.getElementById('myform').addEventListener('submit', function(e) {
		e.preventDefault();
		let brands_selected = 0;
		document.querySelectorAll('.brands_select').forEach(function(el) {
			if (el.checked) {
				brands_selected += +el.value;
			}
		});

		const brief = document.getElementById('brief').value;
		const reported = document.getElementById('reported').value;
		const detail = document.getElementById('detail').value;
		const status = document.getElementById('status').value;
		const status_2 = document.getElementById('status_2').value;
		const related_to = document.getElementById('related_to').value;
		const area = document.getElementById('area').value;
		const date = document.getElementById('date').value;
		const date_closed = document.getElementById('date_closed').value;
		const date_root_cause = document.getElementById('date_root_cause').value;
		const date_fixed = document.getElementById('date_fixed').value;
		const technology = document.getElementById('technology').value;
		const band = document.getElementById('band').value;
		const carrier = document.getElementById('carrier').value;
		const priority = document.getElementById('priority').value;
		const comments = document.getElementById('comments').value;
		const activities = document.getElementById('activities').value;
		const brands_select =  brands_selected;

		let validationError =false;
		const validationErrorMessage = [];

		// Regex patterns
		const numericRegex = /^\d+$/;
		const arrayOfNumbersRegex = /^\d+(,\d+)*$/;
		const alphanumericRegex = /^[a-zA-Z0-9]+$/;
		const dateRegex = /^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/;
		const nameRegex = /^[a-zA-Z]+([ '-][a-zA-Z]+)*$/; // Name with alphabets, spaces, hyphens, and apostrophes
		

		// Helper function to check required fields
		const checkRequired = (field, fieldName) => {
			if (field === '' || field === null || parseInt(field) === 0) {
				validationError = true;
				validationErrorMessage.push(`${fieldName} is required.`);
				return false;
			}
			return true;
		};

		// Brief validation
		if (checkRequired(brief, "Brief") && brief.toLowerCase().includes('<script>')) {
			validationError = true;
			validationErrorMessage.push("Brief cannot contain a script tag.");
		}

		// Reported validation
		if (checkRequired(reported, "Reported By") && !nameRegex.test(reported)) {
			validationError = true;
			validationErrorMessage.push("Invalid Reported By value.  Only alphabets, spaces, hyphens, and apostrophes are allowed.");
		}

		// Detail validation
		if (checkRequired(detail, "Detailed Description") && detail.toLowerCase().includes('<script>')) {
			validationError = true;
			validationErrorMessage.push("Details cannot contain a script tag.");
		}

		// Status validation
		if (checkRequired(status, "Status") && !['1', '2', '3'].includes(status)) {
			validationError = true;
			validationErrorMessage.push("Status must be Open, Closed, or Monitor.");
		}
		if (checkRequired(status_2, "Status 2") && !['1', '2', '3', '4'].includes(status_2)) {
			validationError = true;
			validationErrorMessage.push("Status 2 must be Replicated, being investigated, Replicated, root cause not identified, Unable to replicate or Monitor.");
		}

		// Related_to validation
		if (checkRequired(related_to, "Related_to") && !['UNDETERMINED', 'BOTH', 'DEVICE', 'NETWORK'].includes(related_to)) {
			validationError = true;
			validationErrorMessage.push("Related To must be UNDETERMINED, BOTH, DEVICE, or NETWORK.");
		}

		// Area validation
		if (checkRequired(area, "Area") && !numericRegex.test(area)) {
			validationError = true;
			validationErrorMessage.push("Invalid Area selection.  Please select from drop down list.");
		}

		// Date validation
		// Opened
		if (checkRequired(date, "Date Opened") && !dateRegex.test(date)) {
			validationError = true;
			validationErrorMessage.push("Date Opened must be in yyyy-mm-dd format.");
		}
		// Root cause
		if (date_root_cause && !dateRegex.test(date_root_cause)) {
			validationError = true;
			validationErrorMessage.push("Date Root Cause must be in yyyy-mm-dd format.");
		}
		// Fixed
		if (date_fixed && !dateRegex.test(date_fixed)) {
			validationError = true;
			validationErrorMessage.push("Date Issue Fixed must be in yyyy-mm-dd format.");
		}
		// Closed
		if (date_closed && !dateRegex.test(date_closed)) {
			validationError = true;
			validationErrorMessage.push("Date Closed must be in yyyy-mm-dd format.");
		}

		// Technology validation
		if (checkRequired(technology, "Technology") && !['1', '2', '3'].includes(technology)) {
			validationError = true;
			validationErrorMessage.push("Technology must be UMTS, GSM, or LTE.");
		}

		// Band validation
		if (checkRequired(band, "Band") && !['1', '2', '3', '4', '5'].includes(band)) {
			validationError = true;
			validationErrorMessage.push("Invalid selection for Band field.  Please select from drop down list.");
		}

		// Carrier validation
		if (checkRequired(carrier, "Carrier")) {
			const carrierNum = parseInt(carrier);
			if (isNaN(carrierNum) || carrierNum < 1 || carrierNum > 10) {
					validationError = true;
					validationErrorMessage.push("Invalid selection for Carrier field.  Please select from drop down list.");
			}
		}

		// Priority validation
		if (checkRequired(priority, "Priority") && !['1', '2', '3', '4', '5'].includes(priority)) {
			validationError = true;
			validationErrorMessage.push("Priority must be 1, 2, 3, 4, or 5.");
		}

		// Comments validation (non-mandatory)
		if (comments !== '' && comments.toLowerCase().includes('<script>')) {
			validationError = true;
			validationErrorMessage.push("Comments cannot contain a script tag.");
		}
		
		// Activities validation (non-mandatory)
		if (activities !== '' && activities.toLowerCase().includes('<script>')) {
			validationError = true;
			validationErrorMessage.push("Activities cannot contain a script tag.");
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
		
		var deviceList = document.getElementById('device_2');
		var selectedProjects = Array.from(deviceList.options).map(function(option) {
			return option.value;
		}).join('|');
		var postData = new URLSearchParams();
		postData.set('action', '<?php echo $action; ?>');
		postData.set('projects', selectedProjects);
		postData.set('issue', document.getElementById('issue').value);
		postData.set('token', '<?php echo $_SESSION['csrf_token'];?>');
		['brief', 'reported', 'detail', 'area', 'date', 'technology', 'band', 'carrier', 'priority', 'comments', 'activities', 'status', 'status_2', 'related_to', 'date_closed', 'date_root_cause', 'date_fixed'].forEach(function(id) {
			postData.set(id, document.getElementById(id).value);
		});
		postData.set('brands_select', brands_selected);
		document.getElementById('spinner').style.visibility = 'visible';
		fetch('pages/issues-add.php', {
			method: 'POST',
			body: postData,
			credentials: 'same-origin'
		})
			.then(function(response) {
				if (!response.ok) throw new Error('Issue save failed.');
				return response.json();
			})
			.then(function(response) {
				NativePanels.notify(response.message);
				if (!response.status) return;
				NativePanels.loadMainPanel({
					element: document.getElementById('files-panel'),
					url: 'pages/vendors-view.php'
				});
				if (postData.get('action') === 'issue_save') document.getElementById('myform').reset();
			})
			.catch(function() {
				NativePanels.notify('<?php echo LANG_GENERAL_INFORMATION_NOT_SENT;?>');
			})
			.finally(function() {
				document.getElementById('spinner').style.visibility = 'hidden';
			});
	});
	var reloadButton = document.getElementById('b_reload');
	if (reloadButton) {
		reloadButton.addEventListener('click', function () {
			NativePanels.loadMainPanel({
				element: document.getElementById('mainPanel'),
				url: 'pages/<?php echo $pageInfo['page_name'];?>?<?php echo $pageInfo['query_string'];?>',
				title: '<?php echo ($action == 'issue_modify') ? LANG_ISSUES_MODIFY.' #'.$issueInfo['issue_id'] : LANG_ISSUES_ADD;?>'
			});
		});
	}

	var newButton = document.getElementById('b_new');
	if (newButton) {
		newButton.addEventListener('click', function () {
			NativePanels.loadMainPanel({
				element: document.getElementById('mainPanel'),
				url: 'pages/issues-add.php',
				title: '<?php echo LANG_ISSUES_ADD;?>'
			});
		});
	}

	var deleteButton = document.getElementById('b_delete');
	if (deleteButton) {
		deleteButton.addEventListener('click', function () {
			if (!window.confirm('<?php echo (($issueInfo['deleted']) ? LANG_ISSUES_CONFIRM_BOX_BUTTON_RECOVER : LANG_ISSUES_CONFIRM_BOX_BUTTON);?>')) return;
			var data = new URLSearchParams();
			data.set('issue', deleteButton.getAttribute('rel'));
			data.set('action', 'remove');
			data.set('token', '<?php echo $_SESSION['csrf_token'];?>');
			fetch('pages/issues-delete.php', { method: 'POST', body: data, credentials: 'same-origin' })
				.then(function (response) { return response.json(); })
				.then(function (response) {
					NativePanels.notify(response.message);
					if (!response.status) return;
					NativePanels.loadMainPanel({ element: document.getElementById('mainPanel'), url: 'pages/issues-view.php' });
					NativePanels.loadMainPanel({ element: document.getElementById('files-panel'), url: 'pages/vendors-view.php' });
				})
				.catch(function () {
					NativePanels.notify('<?php echo LANG_GENERAL_INFORMATION_NOT_SENT;?>');
				});
		});
	}
	var devicesByVendor = <?php echo json_encode(utf8ize($devices)); ?>;
	var vendorSelect = document.getElementById('vendor');
	var availableDevices = document.getElementById('device_1');
	var affectedDevices = document.getElementById('device_2');

	vendorSelect.addEventListener('change', function () {
		availableDevices.replaceChildren();
		(devicesByVendor[vendorSelect.value] || []).forEach(function (device) {
			var option = new Option(device.name, device.device_id);
			availableDevices.add(option);
		});
	});

	availableDevices.addEventListener('dblclick', function () {
		Array.from(availableDevices.selectedOptions).forEach(function (option) {
			affectedDevices.add(option);
		});
	});

	affectedDevices.addEventListener('dblclick', function () {
		Array.from(affectedDevices.selectedOptions).forEach(function (option) {
			option.remove();
		});
	});
</script>