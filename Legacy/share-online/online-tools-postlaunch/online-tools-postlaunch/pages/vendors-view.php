<?php
/**
*	$Id: projects-view.php 12 2011-05-20 15:44:43Z x124246 $
*/
require_once '../includes/functions.php';

$filterStatus = (isset($_GET['filter_status']) && $_GET['filter_status'] != 0) 
    ? $_GET['filter_status'] 
    : 'all';

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();
$projects = getProjects();
$vendors = getVendorsTotal();
?>
<!-- PROJECTS -->
<ul id="tree1" class="tree">
<li class="folder f-open root"><span><?php echo LANG_ISSUES_FOLDER;?></span>
	<ul>
	<li id="vendor_0" rel="0" class="docs vendors"><span><a><?php echo LANG_VENDORS_ALL;?></a></span></li>
	<?php foreach( $vendors as $key => $value ){ ?>
			<li id="vendor_<?php echo (int)$value['vendor_id']; ?>" rel="<?php echo (int)$value['vendor_id']; ?>" class="docs vendors"><span><a><?php echo htmlspecialchars((string)$value['vendor_name'], ENT_QUOTES, 'UTF-8'); ?> ( <?php echo (int)$value['total']; ?> )</a></span></li>
	<?php } ?>
	</ul>
</li>
</ul>
<!-- VENDORS -->
<script type="text/javascript">
	document.querySelectorAll('.vendors').forEach(function (vendor) {
		vendor.addEventListener('click', function () {
			var filter = document.getElementById('filter_status');
			var url = 'pages/issues-view.php?vendor=' + encodeURIComponent(vendor.getAttribute('rel')) +
				'&filter_status=' + encodeURIComponent(filter ? filter.value : '0');
			window.NativePanels.loadMainPanel({
				element: document.getElementById('mainPanel'),
				url: url,
				title: vendor.querySelector('span').textContent.trim()
			});
		});
	});
</script>