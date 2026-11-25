<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
	<meta name="author" content="Iris Wu (Alexander Guevara's css template)" />
	<meta http-equiv="X-UA-Compatible" content="IE=8" />
	<title>TRP Management System</title>
	
	<!--configuration.php includes all common links/global values for all pages-->
	<?php 
	
	include("configuration.php");
	require_once("database/database.php"); 

	//start session
	Start_Session();

	//check if session is active
	CheckSession();
	?>
	
	<link rel="icon" type="image/ico" href="<?php echo $favicon_link?>"> 
	<link rel="stylesheet" type="text/css" href="<?php echo $main_css_link ?>" />
</head>
<body>
<?php
//connect to DB
$DB_SECURE = new Database($server,$DBusername, $DBpassword,$DBname, $DBPort);
?>


<div style='padding: 10px;'>
	<div class='helpHeader'>::Program::</div>
	<span class='helpSubHeader'>How to use:</span>Select <u>all</u> Program types that this test case is applicable to.</br>
	<div class='helpSubHeader'>Choices:</div>
	<div class='helpChoices'>
		<ul>
			<li>UE (User Equipment)</li>
			<li>SIM (Subscriber Identitiy Module)</li>
		</ul>
	</div>
	<div class='clear'></div>

	<div class='helpHeader'>::Tier::</div>
	<span class='helpSubHeader'>How to use:</span> Select the appropriate Tier that this test case belongs to.</br>
	<div class='helpSubHeader'>Choices:</div>
	<div class='helpChoices'>
		<ul>
			<li>User Experience (Full)<div>This type of test case will only appear in <u>Full</u> Tier Projects</div></li>
			<li>Interoperability (PT) <div>This type of test case will appear in <u>Full and PT</u> Tier Projects</div></li>
			<li>Regulatory (SFN) <div>This type of test case will appear in <u>ALL</u> Projects</div></li>
		</ul>
	</div>
	<div class='clear'></div>

	<div class='helpHeader'>::Device Category::</div>
	<span class='helpSubHeader'>How to use:</span> Select <u>all</u> Device Categories that this test case is applicable to.</br>
	<div class='helpSubHeader'>Choices:</div>
	<div class='helpChoices'>
		<ul>
			<li>Standalone</li>
			<li>Module</li>
			<li>Integration</li>
		</ul>
	</div>
	<div class='clear'></div>

	<div class='helpHeader'>::Brands::</div>
	<span class='helpSubHeader'>How to use:</span> Select <u>all</u> Brands that this test case is applicable to.</br>
	<div class='helpSubHeader'>Choices:</div>
	<div class='helpChoices'>
		<ul>
	<?php
		$sqlSELECT = "
			SELECT display_name
			FROM {$brand_table}
			ORDER BY brand_id";
		
		$resultTemp = $DB_SECURE->query($sqlSELECT, [], "");
		$rows = $resultTemp->findAll();
		
		foreach($rows as $rowTemp) {
			echo "<li>" . htmlspecialchars($rowTemp['display_name']) . '</li>';
		}
	?>
		</ul>
	</div>
	<div class='clear'></div>
	
	<div class='helpHeader'>::Multi-Brands Option::</div>
	<span class='helpSubHeader'>How to use:</span> Select the appropriate Multi-Brands option that this test case is applicable to.</br>
	<div class='helpSubHeader'>Choices:</div>
	<div class='helpChoices'>
		<ul>
			<li>All-Brand <div>This test case will be in-scope for all applicable brands.</br></br>
			<i>Example: If we have a project with single software load for both TELUS and KOODO, this test case will be in-scope for both TELUS and KOODO test scope.</i></div></li>

			<li>Multi-Brand <div>This test case is unnecessary to be tested under all brands with same software load.  Therefore, it will only be in-scope for one of the applicable brands.</br></br>
			<i>Example: If we have a project with single software load for both TELUS and KOODO, this test case will only be in-scope for <u>ONE</u> brand only.</i></div></li>
			<li>Brand-Unique <div>This test case is only applicable to a specific brand.</div></li>
		</ul>
	</div>
	<div class='clear'></div>

	<div class='helpHeader'>::Test Phase::</div>
	<span class='helpSubHeader'>How to use:</span> Select appropriate test phase or test labs to perform this test case.</br>
	<div class='helpSubHeader'>Choices:</div>
	<div class='helpChoices'>
		<ul>
		<li>VR <div>This test case will only appear in VR phase.  Only TELUS Lab will run this test phase.</div></li>
		<li>OEM <div>This test case is in-scope for OEM test phases. (OEM-V1, OEM-V2, etc.)</div></li>
		<li>TELUS <div>This test case is in-scope for TELUS test phases. (TELUS-V1, TELUS-V2. etc.)</div></li>
		<li>Scope 
			<ul>
				<li>Core <div>Test case will be in-scope for all test phases (Launch-V1/V2/V3, MR1, MR2, etc.)</div></li>
				<li>V1 <div>Test case will only be incope in V1 test phases (Launch-V1, MR1-V1, MR2-V1, etc.)</div></li>
				<li>Non-Core/Non-V1<div>Test cases will only be in-scope in Launch-V1</div></li>
			</ul></li>
		</ul>
	</div>
	<div class='clear'></div>

	<div class='helpHeader'>::Include In Version::</div>
	<span class='helpSubHeader'>How to use:</span> Select the TRP version that this test case shall be included in.</br>
	<div class='helpSubHeader'>Choices:</div>
	<div class='helpChoices'>
		<ul>
			<li>Retiring A Test Case <div>Simply uncheck the version(s) that are no longer required for the test case.</div>
			<div><i>Note: You will not be able uncheck closed TRP versions.</i></div></li>
		</ul>
	</div>
	<div class='clear'></div>
</body>
</html>