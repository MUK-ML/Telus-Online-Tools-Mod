<?php
	/**
	*   $Id: projects-list.php 36 2013-11-01 18:13:15Z x119808 $
	*/
	require_once '../includes/functions.php';
	//restrict direct access, only load from referer of this domain
	Disable_Direct_Access();

	$vars = http_parse_incoming();
	$projects = array();

	$sqlSELECT = "
		SELECT p.*, v.vendor_name
		FROM projects as p
			LEFT JOIN vendors as v USING(vendor_id)
		ORDER BY project_id
	";

	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();

	$totalProjects = count($rows);
	if($totalProjects > 0){
			$projects = $rows;
	}
?>
<div id="projectsWrapper">
	<table summary="Projects" width="100%">
		<thead>
			<tr>
				<th scope="col" width="5%"><?php echo LANG_DEVICES_ACTIONS;?></th>
				<th scope="col" width="10%" class="center"><?php echo LANG_DEVICES_ID_HEADER;?></th>
				<th scope="col" width="20%">Vendor</th>
				<th scope="col" width="30%"><?php echo LANG_DEVICES_NAME;?></th>
				<th scope="col" width="25%"><?php echo LANG_DEVICES_MODEL;?></th>
				<th scope="col" width="10%" class="center"><?php echo LANG_DEVICES_ENABLED;?></th>
			</tr>
		</thead>	
		<tfoot>
			<tr>
				<th scope="row">Total</th>
				<td colspan="4"><?php echo $totalProjects; ?> <?php echo LANG_DEVICES;?></td>
			</tr>
		</tfoot>
		<tbody>			
			<?php if ( count($projects)>0 ){ ?>
			<?php foreach ($projects as $key => $project ){ ?>
			<?php $class = ($key%2)?'odd':'';?>			
			<tr class="<?php echo $class;?>" rel="<?php echo $project['project_id'];?>">
				<td align="center">
					<a href="#" class="delete noclass" rel="<?php echo $project['project_id'];?>"><img src="images/icons/delete.png" alt="Delete" title="Delete" /></a>
					<!--<a href="#" class="image noclass pad4" rel="<?php echo $project['project_id'];?>"><img src="images/icons/image.png" alt="Upload Image" title="Upload Image" /></a>-->
				</td>
				<td align="center"><a href="#" class="modify" rel="<?php echo $project['project_id'];?>"><?php echo LANG_DEVICES_ID;?># <?php echo string_pad($project['project_id']);?></a></td>
				<td align=""><?php echo htmlspecialchars((string)$project['vendor_name'], ENT_QUOTES, 'UTF-8');?></td>
				<td align=""><?php echo htmlspecialchars((string)$project['name'], ENT_QUOTES, 'UTF-8');?></td>
				<td><?php echo htmlspecialchars((string)$project['model'], ENT_QUOTES, 'UTF-8');?></td>
				<td align="center"><a href="#" class="enable noclass" rel="<?php echo $project['project_id'];?>"><img src="images/<?php echo (($project['is_enabled'])?'check.png':'uncheck.png') ?>" alt="Enabled?" rel="<?php echo $project['is_enabled']; ?>" /></a></td>
			</tr>
			<?php } ?>
			<?php }else{ ?>
			<tr class="<?php echo $class;?>">
				<td id="" align="center" colspan="7"><?php echo LANG_DEVICES_NOT_FOUND;?></td>
			</tr>			
			<?php } ?>
		</tbody>		
	</table>
	<?php if( config_load('layout_show_legend') ){ ?>
	<div id="legend">
		<span class="delete"><span><?php echo LANG_DEVICES_LEGEND_DELETE;?></span></span>
	</div>
	<?php }?>		
</div>
<script type="text/javascript">
	document.getElementById('projectsWrapper').addEventListener('click', function (event) {
		var link = event.target.closest('a');
		if (!link) return;
		event.preventDefault();

		if (link.classList.contains('modify')) {
			NativePanels.loadMainPanel({
				element: document.getElementById('mainPanel'),
				url: 'pages/projects-add.php?project=' + encodeURIComponent(link.getAttribute('rel')),
				title: '<?php echo LANG_DEVICES_MODIFY;?>'
			});
			return;
		}

		var action = link.classList.contains('delete') ? 'remove' : (link.classList.contains('enable') ? 'enable' : '');
		if (!action) return;
		if (action === 'remove' && !window.confirm('<?php echo LANG_GENERAL_CONFIRM_BOX_BUTTON ?>')) return;

		var data = new URLSearchParams();
		data.set('project', link.getAttribute('rel'));
		data.set('action', action);
		data.set('token', '<?php echo $_SESSION['csrf_token'];?>');
		fetch('pages/projects-delete.php', { method: 'POST', body: data, credentials: 'same-origin' })
			.then(function (response) { return response.json(); })
			.then(function (response) {
				NativePanels.notify(response.message);
				if (!response.status) return;
				NativePanels.loadMainPanel({ element: document.getElementById('mainPanel'), url: 'pages/projects-list.php' });
				NativePanels.loadMainPanel({ element: document.getElementById('files-panel'), url: 'pages/vendors-view.php' });
			})
			.catch(function () {
				NativePanels.notify('<?php echo LANG_GENERAL_INFORMATION_NOT_SENT;?>');
			});
	});
</script>