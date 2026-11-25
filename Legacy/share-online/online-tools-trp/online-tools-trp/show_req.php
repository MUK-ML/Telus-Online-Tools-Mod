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

//This script is to compare old database and new database. look for test cases that is not identical to previous version.

//connect to DB
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

//get requirement
$sqlSELECT = "
	SELECT 
		req.*, 
		sub.display_name AS subName, 
		lvl.display_name AS lvlName 
	FROM {$rms_req_table} AS req
	LEFT JOIN {$rms_subject_table} AS sub ON sub.subject_id = req.subject_id
	LEFT JOIN {$rms_req_level_table} AS lvl ON lvl.req_level_id = req.req_level
	WHERE req.req_id = ?";

$selectParams = [
	(int)$_GET['req_id']
]; // req_id as integer
$selectParamsType = "i"; // Integer type for req_id

$result = $DB_SECURE->query($sqlSELECT, $selectParams, $selectParamsType);
$row = $result->findOne(); // Equivalent to fetch_assoc()

?>
<table border='1' style='border-collapse: collapse;width: 100%;'>
	<tr>
		<th width='200'>
			Requirement ID
		</th>
		<td>
			<?php echo htmlspecialchars($row['subName'] . "-" . $row['subject_ref_id'], ENT_QUOTES, 'UTF-8');?>
		</td>
	</tr>
	<tr>
		<th>
			Specification
		</th>
		<td>
			<?php echo nl2br(htmlspecialchars($row['requirement_description'] ?? '', ENT_QUOTES, 'UTF-8'));?>
		</td>
	</tr>
	<tr>
		<th>
			Requirement Level
		</th>
		<td>
			<?php echo htmlspecialchars($row['lvlName'] ?? '', ENT_QUOTES, 'UTF-8');?>
		</td>
	</tr>
</table>
<?php

?>