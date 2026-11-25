<?php
include("configuration.php");
require_once("database/core.php");
require_once("database/database.php");

//start session
Start_Session();

//check if session is active
CheckSession();

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

//display logs

//connect to DB
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

// Comment writes and deletes require a valid CSRF token and a matching project/phase/test-area assignment.
$commentMutationType = $_POST['type'] ?? null;
$allowedRequestTypes = ['1', '2', '3'];
if (!is_string($commentMutationType) || !in_array($commentMutationType, $allowedRequestTypes, true)) {
	http_response_code(400);
	exit('Invalid request.');
}

$mutationIds = ['project_id' => 0, 'phase_id' => 0, 'tcg_subject_id' => 0];
$currentUserId = (int)($_SESSION['trp_user_id'] ?? 0);
if ($commentMutationType === '2' || $commentMutationType === '3') {
	if (!validate_csrf_token($_POST['token'] ?? null)) {
		http_response_code(403);
		exit('Page token expired. Please refresh the page and try again.');
	}

	foreach (['project_id', 'phase_id', 'tcg_subject_id'] as $idField) {
		$idValue = $_POST[$idField] ?? null;
		$validatedId = is_string($idValue)
			? filter_var($idValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
			: false;
		if ($validatedId === false) {
			http_response_code(400);
			exit('Invalid comment parameters.');
		}
		$mutationIds[$idField] = $validatedId;
	}

	$currentUserType = (int)($_SESSION['user_type'] ?? 0);
	if ($currentUserId < 1 || $currentUserType < 1 || ($_SESSION['tester_type'] ?? ',') === ',') {
		http_response_code(403);
		exit('You are not authorized to modify this comment.');
	}

	$sqlSELECT = "
		SELECT lab_assignment
		FROM {$lab_assignment_table}
		WHERE project_id = ?
			AND phase_id = ?";
	$assignmentResult = $DB_SECURE->query(
		$sqlSELECT,
		[$mutationIds['project_id'], $mutationIds['phase_id']],
		"ii"
	);
	$assignment = $assignmentResult->findOne();
	$requiredAssignment = "," . $mutationIds['tcg_subject_id'] . "-" . $currentUserType . ",";
	if (!$assignment || strpos((string)$assignment['lab_assignment'], $requiredAssignment) === false) {
		http_response_code(403);
		exit('You are not assigned to modify comments for this test area.');
	}
}

?>
<?php
	/*comment type
	1=show tester's comment within TCGSub
	*/
	if ($_POST['type'] == 1 ) {
		echo "<br>";
		echo "<table class='testResult' cellspacing='0'>";
			echo "<thead>";
				echo "<tr class='col_name' >";
					echo "<th class='center_l'>&nbsp;</th>";
					echo "<th width='100'>Phase</th>";
					echo "<th width='600'>Comment</th>";
					echo "<th >Tester</th>";
					echo "<th class='center_r'>&nbsp;</th>";
				echo "</tr>";
			echo "</thead>";
		echo "</table>";
		
		//check lab assignment
		$sqlSELECT = "
			SELECT 
				lab_assignment
			FROM {$lab_assignment_table}
			WHERE project_id = ? 
				AND phase_id = ?";

		$sqlParams = [
			(int)$_POST['project_id'], 
			(int)$_POST['phase_id']
		];

		$sqlParamsType = "ii"; // 'i' for integer type for both parameters

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$count = $result->getAffectedRows();

		if ($count > 0){
			$row2 = $result->findOne();
			if (strpos($row2['lab_assignment'], ",".$_POST['tcg_subject_id']."-".$_SESSION['user_type'].",") === false)
					$show = false;
			else
				$show = true;
		}
		else
			$show = false;
			
		echo "<table class='testResult_body'>";
			//display comments from previous test phases
			$sqlSELECT = "
				SELECT 
					p.display_name AS phase, 
					tsc.comment, 
					u.display_name AS tester, 
					ut.display_name AS userType
				FROM {$tcgSub_comment_table} AS tsc
				LEFT JOIN {$phase_table} AS p ON tsc.phase_id = p.phase_id
				LEFT JOIN {$user_table} AS u ON tsc.tester_id = u.user_id
				LEFT JOIN {$user_type_table} AS ut ON u.user_type = ut.user_type_id
				WHERE tsc.project_id = ? 
					AND tsc.tcg_subject = ?";

			$sqlParams = [
				(int)$_POST['project_id'], 
				(int)$_POST['tcg_subject_id']
			];

			$sqlParamsType = "ii"; // 'i' for integer type for both parameters

			// Adding the condition if tester type is not "," and $show is true
			if ($_SESSION['tester_type'] != "," && $show) {
				$sqlSELECT .= " AND tsc.phase_id <> ?";
				$sqlParams[] = (int)$_POST['phase_id'];
				$sqlParamsType .= "i";
			}

			$sqlSELECT .= " ORDER BY p.phase_order";

			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$count = $result->getAffectedRows();
			
			if ($count == 0) {
				echo "<tr>";
				echo "<td class='fixed_data' colspan='3' style='text-align: center;'>No comments from previous test phases</td>";
				echo "</tr>";
			}
			else {
				while ($row = $result->findOne()) {
					echo "<tr>";
						echo "<th class='row_name' style='width: 100px;'>" . htmlspecialchars($row['phase'] ?? '', ENT_QUOTES, 'UTF-8') . "</th>";
						echo "<td class='fixed_data' style='width: 600px;'>" . htmlspecialchars($row['comment'] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
						echo "<td class='fixed_data'>" . htmlspecialchars($row['tester'] ?? '', ENT_QUOTES, 'UTF-8') . " (" . htmlspecialchars($row['userType'] ?? '', ENT_QUOTES, 'UTF-8') . ")</td>";
					echo "</tr>";
				}
			}
			//display comment box for this phase
			if ($_SESSION['tester_type']!="," AND $show){
				//get phase name
				$sqlSELECT = "
					SELECT 
						display_name
					FROM {$phase_table}
					WHERE phase_id = ?";

				$sqlParams = [
					(int)$_POST['phase_id']
				];

				$sqlParamsType = "i"; // 'i' for integer type for the phase_id

				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$row = $result->findOne();

				//get saved comment for this phase
				$sqlSELECT = "
					SELECT 
						tsc.comment
					FROM {$tcgSub_comment_table} AS tsc
					WHERE tsc.project_id = ? 
						AND tsc.tcg_subject = ? 
						AND tsc.phase_id = ?";

				$sqlParams = [
					(int)$_POST['project_id'], 
					(int)$_POST['tcg_subject_id'], 
					(int)$_POST['phase_id']
				];

				$sqlParamsType = "iii"; // 'i' for integer type for all three parameters

				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$count = $result->getAffectedRows();


				echo "<tr>";
						echo "<th class='row_name' style='width: 100px'>" . htmlspecialchars($row['display_name'] ?? '', ENT_QUOTES, 'UTF-8') . "</th>";
				echo "<td colspan='2' class='input_data'>";
					echo "<div style='float: left;'><textarea id='tcgSub_phase_comment' onkeyup='if(this.value.length>1000) {this.value=this.value.substr(0,999)}' maxlength='1000' cols='80' rows='3'>";
					if ($count > 0) {
						$row = $result->findOne();
						echo htmlspecialchars($row['comment'] ?? '', ENT_QUOTES, 'UTF-8');
					}
					echo "</textarea></div>";
					echo "<div style='float: left'>";
						echo "<div id='save_tcgSub_comment_btn' >";
							echo "<span class='ds'>";
								echo "<span class='lsbb'>";
									echo "<input class='lsb' type='button' value='Save Comment'>";
								echo "</span>";
							echo "</span>";
						echo "</div>";
						echo "<div id='delete_tcgSub_comment_btn'";
						if ($count == 0) {
							echo " style='display: none;'";
						}
						echo ">";
							echo "<span class='ds'>";
								echo "<span class='lsbb'>";
									echo "<input class='lsb' type='button' value='Delete Comment'>";
								echo "</span>";
							echo "</span>";
						echo "</div>";
					echo "</div>";
				echo "</td>";
				echo "</tr>";
			}
		echo "</table>";
		//update status msg 
		echo "<div id='result_msg' style='background-color: #FFFFCC;color: red;text-align: center; border: 1px solid #ccc;border-top: 0px;'></div>";
		echo "<br>";
	}
	elseif ($_POST['type'] == 2) { //save comment
		
		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages

		// Fetch field values
		$valueComment = isset($_POST['comment']) && is_string($_POST['comment']) ? trim($_POST['comment']) : '';
		
		// Checking comment
		if(preg_match('/<script.*?>/i', $valueComment)) {
			$validationErrorMessage[] = "Invalid comment.  Comment cannot contain script tags.";
			$validationError = true;
		}
		if (
			$valueComment === ''
			|| strlen($valueComment) > 4000
			|| preg_match('/\\A.{0,1000}\\z/us', $valueComment) !== 1
		) {
			$validationErrorMessage[] = "Invalid comment. Comment is required and must not exceed 1000 characters.";
			$validationError = true;
		}
		
		if($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			
			echo "<p>Invalid Parameters</p> <ul style='text-align:left;'>" . implode("", $errorListHtml) ."</ul>";
			exit();
		}
	
		//search for existing comment for this phase
		$sqlSELECT = "
			SELECT * 
			FROM {$tcgSub_comment_table}
			WHERE project_id = ? 
				AND phase_id = ? 
				AND tcg_subject = ?";

		$sqlParams = [
			$mutationIds['project_id'],
			$mutationIds['phase_id'],
			$mutationIds['tcg_subject_id']
		];

		$sqlParamsType = "iii"; // 'i' for integer type for all three parameters

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$count = $result->getAffectedRows();

		if ($count > 0) {
			//have previous result
			$row = $result->findOne();
			
			$updateSQL = "
				UPDATE {$tcgSub_comment_table}
				SET 
					comment = ?, 
					date_modified = ?, 
					tester_id = ?
				WHERE comment_id = ?";

			$sqlParams = [
				check_magic_quote_real_escape_string($valueComment),
				date("Y-m-d H:i:s"), 
				$currentUserId,
				(int)$row['comment_id']
			];

			$sqlParamsType = "ssii";
		}
		else {
			//dont have previous result
			$updateSQL = "
				INSERT INTO {$tcgSub_comment_table} 
				(project_id, phase_id, tcg_subject, comment, tester_id, date_modified)
				VALUES (?, ?, ?, ?, ?, ?)";

			$sqlParams = [
				$mutationIds['project_id'],
				$mutationIds['phase_id'],
				$mutationIds['tcg_subject_id'],
				check_magic_quote_real_escape_string($valueComment),
				$currentUserId,
				date("Y-m-d H:i:s")
			];

			$sqlParamsType = "iiisis"; 
		}
		
		if (!$DB_SECURE->query($updateSQL, $sqlParams, $sqlParamsType))
		{
			error_log('Unable to save TCG-subject comment: ' . $DB_SECURE->getError());
			http_response_code(500);
			exit('Unable to save comment.');
		}
		else {
			echo "Comment saved. (". date("Y-m-d H:i:s") .")";
		}	
	}
	elseif ($_POST['type'] == 3) { // delete comment
		//search for existing comment 
		$sqlSELECT = "
			SELECT 
				comment_id 
			FROM {$tcgSub_comment_table}
			WHERE project_id = ? 
				AND phase_id = ? 
				AND tcg_subject = ?";

		$sqlParams = [
			$mutationIds['project_id'],
			$mutationIds['phase_id'],
			$mutationIds['tcg_subject_id']
		];

		$sqlParamsType = "iii"; // 'i' for integer type for all three parameters

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$count = $result->getAffectedRows();

		if ($count > 0) {
			//have previous result
			$row = $result->findOne();
			
			$deleteSQL = "
				DELETE FROM {$tcgSub_comment_table} 
				WHERE comment_id = ?";

			$sqlParams = [(int)$row['comment_id']];
			$sqlParamsType = "i"; // 'i' for integer type for comment_id

			$result = $DB_SECURE->query($deleteSQL, $sqlParams, $sqlParamsType);

			if (!$result) {
					error_log('Unable to delete TCG-subject comment: ' . $DB_SECURE->getError());
					http_response_code(500);
					exit('Unable to delete comment.');
			} else {
					echo "Comment deleted. (" . date("Y-m-d H:i:s") . ")";
			}
		}
		else {
			echo "No comment found for this phase.";
		}
	}

?>