<?php
/**
*	$Id: search.php 5 2010-01-18 21:59:46Z x124246 $
*/
require_once '../includes/functions.php';

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

$vars = http_parse_incoming();	
$status = getStatus();
?>
<!-- FILTERS -->
<div id="panelFilter">	
	<label for="filter_status"><?php echo LANG_ISSUES_STATUS;?>:</label>
	<select id="filter_status" name="filter_status" class="text"/>  
		<option value="0"><?php echo LANG_GENERAL_ALL;?></option>
	<?php foreach( $status as $key => $value ){ ?>
		<?php $selected = ($issueInfo['status_id']==$value['status_id'])?'selected':''; ?>
		<option value="<?php echo (int)$value['status_id']; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars((string)$value['status_name'], ENT_QUOTES, 'UTF-8'); ?></option>
	<?php } ?>
	</select>
</div>
<script type="text/javascript">
	(function () {
		var filter = document.getElementById('filter_status');
		if (!filter || filter.dataset.bound === 'true') return;
		filter.dataset.bound = 'true';
		filter.addEventListener('change', function () {
			if (typeof window.applyIssueStatusFilter === 'function') {
				window.applyIssueStatusFilter(filter.value);
			}
		});
	}());
</script>
<!-- FILTERS -->