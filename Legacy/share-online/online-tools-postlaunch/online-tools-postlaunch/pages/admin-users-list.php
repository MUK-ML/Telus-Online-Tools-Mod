<?php
/**
*   @version $Id: admin-users-list.php 38 2014-04-29 20:21:05Z x109829 $
*/
	require_once '../includes/functions.php';

	//restrict direct access, only load from referer of this domain
	Disable_Direct_Access();

	$vars = http_parse_incoming();
	$isValid = initInternalPage('adm_users_view');
	if (!isAdmin($_SESSION['user_id'])) {
		http_response_code(403);
		exit('Access denied.');
	}
	$users = array();

	$sqlSELECT = "
		SELECT 
			u.user_id, 
			g.name AS groupname, 
			u.firstname, 
			u.lastname, 
			u.enabled, 
			u.email, 
			u.last_activity 
		FROM users AS u 
		LEFT JOIN groups AS g ON u.group_id = g.group_id
		ORDER BY u.user_id
	";

	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();

	$totalUsers = count($rows);
	if ($totalUsers > 0) {
		$users = $rows;
	}

?>
<div id="usersWrapper">
	<table summary="Users" width="100%">
		<thead>
			<tr>
				<th scope="col" width="5%"><?php echo LANG_USERS_ACTIONS;?></th>
				<th scope="col" width="10%" class="center"><?php echo LANG_USERS_ID;?></th>
				<th scope="col" width="26%"><?php echo LANG_USERS_NAME;?></th>
				<th scope="col" width="31%"><?php echo LANG_USERS_EMAIL;?></th>
				<th scope="col" width="18%"><?php echo LANG_USERS_GROUP;?></th>
				<th scope="col" width="10%" class="center"><?php echo LANG_USERS_ENABLED;?></th>
			</tr>
		</thead>	
		<tfoot>
			<tr>
				<th scope="row">Total</th>
				<td colspan="4"><?php echo $totalUsers; ?> <?php echo LANG_USERS;?></td>
			</tr>
		</tfoot>
		<tbody>			
			<?php if ( count($users)>0 ){ ?>
			<?php foreach ($users as $key => $user ){ ?>
			<?php $class = ($key%2)?'odd':'';?>			
			<tr class="<?php echo $class;?>" rel="<?php echo $user['user_id'];?>">
				<td align="center">
					<a href="#" class="delete noclass" rel="<?php echo $user['user_id'];?>"><img src="images/icons/delete.png" alt="<?php echo LANG_GENERAL_DELETE;?>" title="<?php echo LANG_GENERAL_DELETE;?>" /></a>
				</td>
				<td align="center"><a href="#" class="modify" rel="<?php echo $user['user_id'];?>"><?php echo LANG_USERS_ID;?> # <?php echo $user['user_id'];?></a></td>
				<td align=""><?php echo htmlspecialchars((string)$user['firstname'], ENT_QUOTES, 'UTF-8');?> <?php echo htmlspecialchars((string)$user['lastname'], ENT_QUOTES, 'UTF-8');?></td>
				<td><?php echo htmlspecialchars((string)$user['email'], ENT_QUOTES, 'UTF-8');?></td>
				<td><?php echo htmlspecialchars((string)$user['groupname'], ENT_QUOTES, 'UTF-8');?></td>
				<td align="center"><a href="#" class="enable noclass" rel="<?php echo $user['user_id'];?>"><img src="images/<?php echo (($user['enabled'])?'check.png':'uncheck.png') ?>" alt="" rel="<?php echo $user['enabled']; ?>" /></a></td>
			</tr>
			<?php } ?>
			<?php }else{ ?>
			<tr class="<?php echo $class;?>">
				<td id="" align="center" colspan="7"><?php echo LANG_USERS_NOT_FOUND;?></td>
			</tr>			
			<?php } ?>
		</tbody>		
	</table>
</div>
<script type="text/javascript">
	document.getElementById('usersWrapper').addEventListener('click', function (event) {
		var link = event.target.closest('a');
		if (!link) return;
		event.preventDefault();

		if (link.classList.contains('modify')) {
			NativePanels.loadMainPanel({
				element: document.getElementById('mainPanel'),
				url: 'pages/admin-users-add.php?user=' + encodeURIComponent(link.getAttribute('rel')),
				title: '<?php echo LANG_USERS_MODIFY;?>'
			});
			return;
		}

		var action = link.classList.contains('delete') ? 'remove' : (link.classList.contains('enable') ? 'enable' : '');
		if (!action) return;
		if (action === 'remove' && !window.confirm('<?php echo LANG_GENERAL_CONFIRM_BOX_BUTTON ?>')) return;

		var data = new URLSearchParams();
		data.set('user', link.getAttribute('rel'));
		data.set('action', action);
		data.set('token', '<?php echo $_SESSION['csrf_token'];?>');
		fetch('pages/admin-users-delete.php', { method: 'POST', body: data, credentials: 'same-origin' })
			.then(function (response) { return response.json(); })
			.then(function (response) {
				NativePanels.notify(response.message);
				if (response.status) NativePanels.loadMainPanel({ element: document.getElementById('mainPanel'), url: 'pages/admin-users-list.php' });
			})
			.catch(function () {
				NativePanels.notify('<?php echo LANG_GENERAL_INFORMATION_NOT_SENT;?>');
			});
	});
</script>