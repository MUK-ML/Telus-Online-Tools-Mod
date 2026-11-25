<?php

?>
<script type="text/javascript" src="templates/original/javascript/administration.telus"></script>
<!-- IMPORT CALENDAR -->
<script type="text/javascript" src="templates/original/javascript/jscalendar/calendar.telus"></script>
<script type="text/javascript" src="templates/original/javascript/jscalendar/calendar_setup.telus"></script>
<script type="text/javascript" src="templates/original/javascript/jscalendar/lang/calendar-en.telus"></script>
<!-- IMPORT FILE MANAGER -->
<link rel="stylesheet" media="all" type="text/css" href="javascript/filemanager/Css/FileManager.css" />
<link rel="stylesheet" media="all" type="text/css" href="javascript/filemanager/Css/Additions.css" />
<script type="text/javascript" src="javascript/filemanager/Source/FileManager.telus"></script>
<script type="text/javascript" src="javascript/filemanager/Source/Language/Language.en.telus"></script>
<script type="text/javascript" src="javascript/filemanager/Source/Language/Language.fr.telus"></script>
<script type="text/javascript" src="javascript/filemanager/Source/Additions.telus"></script>
<script type="text/javascript" src="javascript/filemanager/Source/Uploader/Fx.ProgressBar.telus"></script>
<script type="text/javascript" src="javascript/filemanager/Source/Uploader/Swiff.Uploader.telus"></script>
<script type="text/javascript" src="javascript/filemanager/Source/Uploader.telus"></script>
<div id="fast-access">
	<div id="nav-username" style="">%application.username%</div>
</div>
<div id="frontpage">
	<div id="toolbar">
		<div id="my-toolbar">
			<li class="img-padding-right"><a href="index.php?module=administration&action=tables"><img src="templates/original/images/tables.png" class="" border="0" />{administration_system_tables}</a></li>
			<li class="img-padding-right"><a href="index.php?module=users&action=main"><img src="templates/original/images/user.png" class="" border="0" />{administration_system_users}</a></li>
			<li class="img-padding-right"><a href="index.php?module=groups&action=main"><img src="templates/original/images/groups.png" class="" border="0" />{administration_system_groups}</a></li>
		</div>
	</div>
	<!-- ERROR MESSAGE -->
	<div id="error" class="spacer hide"></div>
	<div id="table-header">
	<table cellspacing="1" cellpadding="0" border="0" width="100%" class="list-table" name="list-table" id="list-table">
		<thead>
			<tr>
				<th width="15%">{administration_system_header_name}</th>
				<th width="25%">{administration_system_header_value}</th>
				<th width="60%">{administration_system_header_description}</th>
			</tr>
		</thead>			
	</table>
	</div>
	<div class="simple-results" id="simple-results">
		<table cellspacing="1" cellpadding="0" border="0" width="100%" class="" name="" id="">
			%variable.list%
		</table>
	</div>
	<div class="spacer"></div>
</div>