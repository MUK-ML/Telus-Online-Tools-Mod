<?php
global $vars;
?>
<script type="text/javascript">
window.addEvent('domready', function() {
	// TIP related
	// When we  change the combo
	if($defined($('tip_project'))){
		$('tip_project').addEvent('change', function() {
			var selIdx=this.options[this.selectedIndex];
			var myID = selIdx.value;
			location.href = 'index.php?module=tip&action=tip&page=<?php echo $vars['page']?>&project='+myID;
			return false;
		});
	}
});
</script>
<div id="audit"></div>
<div id="fast-access">
	<div id="nav-username" style="">%application.username%</div>
</div>
<div id="frontpage">
	<div id="toolbar">
		<div id="my-toolbar">			
			<li class="font-10 no-border">{administration_tip_select_project} <select class="toolbar" name="tip_project" id="tip_project">%export.box.projects%</select></li>
			<li class="no-border align-right pagination-links">%system.page.total%{system_total_records} %system.page.first%%system.page.previous%%system.page.links%%system.page.next%%system.page.last%</li>
		</div>
	</div>
	<!-- ERROR MESSAGE -->
	<div id="error" class="spacer hide"></div>
	<div id="error" class="spacer"></div>
	<div id="simple-results">
	<table cellspacing="1" cellpadding="0" border="0" width="100%" class="list-table" name="list-table" id="list-table">
		<thead>
			<tr>
				<th width="10%"><div class="header-filter"><span class="header-filter-arrow font-8" rel="date_added"><a href="#">{administration_tip_header_date}</a></span></div></th>
				<th width="20%"><div class="header-filter"><span class="header-filter-arrow font-8" rel="brief"><a href="#">{administration_tip_header_brief}</a></span></div></th>
				<th width="35%"><div class="header-filter"><span class="header-filter-arrow font-8" rel="detail"><a href="#">{administration_tip_header_detail}</a></span></div></th>
				<th width="5%"><div class="header-filter"><span class="header-filter-arrow font-8" rel="hash"><a href="#">{administration_tip_header_hash}</a></span></div></th>				
				<th width="5%"><div class="header-filter"><span class="header-filter-arrow font-8" rel="tip_number"><a href="#">{administration_tip_header_tip_number}</a></span></div></th>
				<th width="5%"><div class="header-filter"><span class="header-filter-arrow font-8" rel="issue_number"><a href="#">{administration_tip_header_issue_number}</a></span></div></th>
			</tr>
		</thead>
		<tbody>
			%export.list%
		</tbody>
	</table>
	</div>
	<div class="spacer"></div>
</div>