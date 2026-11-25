<?php
/**
*	$Id: search.php 34 2013-10-28 15:52:40Z x119808 $
*/
require_once '../includes/functions.php';

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

$vars = http_parse_incoming();	
?>
<div id="formSearchWrapper">
	<form name="searchForm" id="searchForm" action="pages/issues-add.php" method="post" />
		<ol>
			<li><input id="term" name="term" class="text" type="text" /></li>
			<li><input class="submit" id="submit" type="submit" value="Search" /></li>
		<ol>
	</form>
</div>
<script type="text/javascript">	
	document.getElementById('searchForm').addEventListener('submit', function(e) {
		e.preventDefault();
		var term = document.getElementById('term').value.trim();
		//validation alpha numeric, apostrophie and hyphen
		const nameRegex = /^[a-zA-Z0-9-' ]+$/; // Name with alphabets, numbers spaces, hyphens, and apostrophes
		if (term !== '' && !nameRegex.test(term)) {
			alert("Invalid search term.  Only alphabets, numbers, spaces, hyphens, and apostrophes are allowed.");
			return false;
		}
		
		window.NativePanels.loadMainPanel({
			'element': document.getElementById('mainPanel'),
			'url': 'pages/issues-view.php?action=search&vendor=0&term=' + encodeURIComponent(term),
			'title': '<?php echo LANG_SEARCH_RESULTS;?>'
		});
	});	
</script>