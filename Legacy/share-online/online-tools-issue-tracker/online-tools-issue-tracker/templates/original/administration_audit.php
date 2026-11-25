<?php

?>
<script type="text/javascript">
//<![CDATA[
	var filters_headers = new Array();	
	var newFilters = new Array();
	%audit.filters.data%
//]]>
</script>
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
<div id="audit"></div>
<!-- HEADER MENU OPTIONS -->
<div id="hidden-options" class="hidden-options">
<ul>
	<li class="sort-asc pointer"><a href="#">Asc. Order</a></li>
	<li class="sort-desc pointer"><a href="#">Desc. Order</a></li>
</ul>
</div>
<!-- HEADER MENU OPTIONS -->
<div id="fast-access">
	<div id="nav-username" style="">%application.username%</div>
</div>
<div id="frontpage">
	<div id="toolbar">
		<div id="my-toolbar">			
			<li class="img-padding-right"><a href="index.php?module=administration&action=tables"><img src="templates/original/images/tables.png" class="" border="0" />{administration_system_tables}</a></li>
			<li class="img-padding-right"><a href="index.php?module=users&action=main"><img src="templates/original/images/user.png" class="" border="0" />{administration_system_users}</a></li>
			<li class="img-padding-right"><a href="index.php?module=groups&action=main"><img src="templates/original/images/groups.png" class="" border="0" />{administration_system_groups}</a></li>
			<li class="no-border align-right pagination-links">%system.page.total%{system_total_records} %system.page.first%%system.page.previous%%system.page.links%%system.page.next%%system.page.last%</li>
		</div>
	</div>
	<!-- ERROR MESSAGE -->
	<div id="error" class="spacer hide"></div>
	<div id="table-header">
	<table cellspacing="1" cellpadding="0" border="0" width="100%" class="list-table" name="list-table" id="list-table">
		<thead>
			<tr>
				<th width="15%"><div class="header-filter"><span class="header-filter-arrow font-8" rel="date_added"><a href="#">{administration_audit_header_date}</a></span></div></th>
				<th width="15%"><div class="header-filter"><span class="header-filter-arrow font-8" rel="username"><a href="#">{administration_audit_header_username}</a></span></div></th>
				<th width="15%"><div class="header-filter"><span class="header-filter-arrow font-8" rel="module"><a href="#">{administration_audit_header_module}</a></span></div></th>
				<th width="45%"><div class="header-filter"><span class="header-filter-arrow font-8" rel="action"><a href="#">{administration_audit_header_action}</a></span></div></th>
				<th width="10%"><div class="header-filter"><span class="header-filter-arrow font-8" rel="ip_address"><a href="#">{administration_audit_header_ip}</a></span></div></th>
			</tr>
		</thead>			
	</table>
	</div>
	<div class="simple-results" id="simple-results">
		<table cellspacing="1" cellpadding="0" border="0" width="100%" class="" name="" id="">
			%audit.list%
		</table>
	</div>
	<div class="spacer"></div>
</div>