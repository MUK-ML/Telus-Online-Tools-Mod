<?php
include("configuration.php"); 
require_once("database/database.php");

//start session
Start_Session();

//check if session is active
CheckSession();

//This script is to compare old database and new database. look for test cases that is not identical to previous version.

//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

$sqlSELECT = "
	SELECT 
		ext.*, 
		sub.display_name AS subName, 
		lvl.display_name AS reqLvl 
	FROM {$rms_external_requirement_table} AS ext
	LEFT JOIN {$rms_subject_table} AS sub ON sub.subject_id = ext.subject_id
	LEFT JOIN {$rms_req_level_table} AS lvl ON lvl.req_level_id = ext.req_level
	WHERE ext.ext_id = ?";

$sqlParams = [
	(int)$_GET['id']
];
$sqlParamsType = "i";

$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
$row = $result->findOne();
?>
<table border='1' style='border-collapse: collapse;width: 100%;'>
	<tr>
		<th width='200'>
			External Requirement ID
		</th>
		<td>
			<?php echo $row['subName']."-Ex-". $row['subject_ref_id'];?>
		</td>
	</tr>
	<tr>
		<th>
			Requirement Description
		</th>
		<td>
			<?php echo $row['requirement_description'];?>
		</td>
	</tr>
	<tr>
		<th>
			Source
		</th>
		<td>
			<?php echo nl2br($row['source']);?>
		</td>
	</tr>
	<tr>
		<th>
			Technical Comment
		</th>
		<td>
			<?php echo nl2br($row['technical_comments']);?>
		</td>
	</tr>
	<tr>
		<th>
			Requirement Level
		</th>
		<td>
			<?php echo $row['reqLvl'];?>
		</td>
	</tr>
	<tr>
		<th>
			Owner
		</th>
		<td>
			<?php echo $row['owner'];?>
		</td>
	</tr>
</table>
