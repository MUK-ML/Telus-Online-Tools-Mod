<?php
include("configuration.php"); 
require_once("database/database.php");

//start session
Start_Session();

//check if session is active
CheckSession();

//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

$sqlSELECT = "
	SELECT 
		dia.*, 
		sub.display_name AS subName 
	FROM {$rms_diagram_table} AS dia
	LEFT JOIN {$rms_subject_table} AS sub ON sub.subject_id = dia.subject_id
	WHERE dia.diagram_id = ?";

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
			Visual Aid ID
		</th>
		<td>
			<?php echo $row['subName']."-VA-". $row['subject_ref_id'];?>
		</td>
	</tr>
	<tr>
		<th>
			Name
		</th>
		<td>
			<?php echo $row['display_name'];?>
		</td>
	</tr>
	<tr>
		<th>
			Description
		</th>
		<td>
			<?php echo $row['description'];?>
		</td>
	</tr>
	<tr>
		<th>
			File
		</th>
		<td>
			<img src='<?php echo '/RMS/cloudObjectData.php?object=' . $diagram_cloud_folder . $row['file_name']; ?>' />
		</td>
	</tr>
</table>
