<?php
/**
*   $Id: issues-view.php 42 2014-05-28 17:44:34Z x109829 $
*/
require_once '../includes/functions.php';

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

$vars = http_parse_incoming();
$isValid = initInternalPage('issues_list');
$issues = array();
// Filter?

// Validation
// Vendor
if(isset($vars['vendor']) && !preg_match('/^[0-9]+$/', $vars['vendor'])) {
	echo "1";
	http_response_code(400); // Bad Request
	echo "Invalid params.";
	exit;
}

// Status
if(isset($vars['filter_status']) && !preg_match('/^[0-9]+$/', $vars['filter_status'])) {
	echo "2";
	http_response_code(400); // Bad Request
	echo "Invalid params.";
	exit;
}

// search term
if (isset($vars['term']) && preg_match('/<script.*?>/i', $vars['term'])) {
	http_response_code(400); // Bad Request
	echo "Invalid params.";
	exit;
}

if (isset($vars['term']) && strlen((string)$vars['term']) > 100) {
	http_response_code(400); // Bad Request
	echo "Search term is too long.";
	exit;
}


$where = '';
$sqlParams = [];
$sqlParamsType = '';

if( $vars['project'] > 0 ){
    $sqlSELECT = "SELECT bits FROM projects WHERE project_id = ?";
    $result = $DB_SECURE->query($sqlSELECT, [(int)$vars['project']], "i");
    $project = $result->findOne();
    
	$where = "CONCAT('|', devices, '|') LIKE CONCAT('%|', ?, '|%')";
	$sqlParams[] = (int)$vars['project'];
	$sqlParamsType .= "i";
}
elseif( $vars['vendor'] > 0 ){
    $sqlSELECT = "SELECT project_id FROM projects AS p WHERE p.vendor_id = ?";
    $result = $DB_SECURE->query($sqlSELECT, [(int)$vars['vendor']], "i");
    $rows = $result->findAll();
    
    if( count($rows) > 0 ){
        $where = '(';
        foreach ($rows as $data) {
					$projects[] = $data['project_id'];
					$where .= "CONCAT('|', devices, '|') LIKE CONCAT('%|', ?, '|%') OR ";
					$sqlParams[] = (int)$data['project_id'];
					$sqlParamsType .= "i";
				}
        $where = substr($where,0,-4).")";
    }
}
// Filter?
if( $vars['filter_status'] > 0 ){
    $where .= (!empty($where)) ? ' AND status_id = ?' : 'status_id = ?';
    $sqlParams[] = (int)$vars['filter_status'];
    $sqlParamsType .= "i";
}
// Search term?
if( $vars['action'] === 'search' && !empty($vars['term']) ){        
    $search = fullTextSearch( $vars['term'], array('detail','comments') );
		if( !empty($search['condition']) ){
			$where .= (!empty($where)) ? ' AND '.$search['condition'] : $search['condition'];
			$sqlParams = array_merge($sqlParams, $search['queryParams']);
			$sqlParamsType .= $search['queryParamsType'];
		}
}
//Is not admin? exclude deleted issues
if( !isAdmin( $_SESSION['user_id'] ) ){
    $where .= ( (!empty($where)) ? ' AND ' : '' ).'deleted = 0';
}

$sqlSELECT = "SELECT issue_id, brief, detail, comments, discovered_date, reported_by, area_id, technology_id, band_id, carrier_id, priority, activities, deleted, info_text 
FROM issues ".( ($where) ? 'WHERE '.$where : '' )." ORDER BY issue_id DESC";

$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
$rows = $result->findAll();

$totalIssues = count($rows);
if( $totalIssues > 0 ){
    $issues = $rows;
    $areas = getAreas('assoc');
}

?>
<div id="issuesWrapper">
	<table summary="Issues" width="100%">
		<thead>
			<tr>
				<th scope="col" width="5%"><?php echo LANG_ISSUES_ID;?></th>
				<th scope="col" width="5%">Date (Y-m-d)</th>
				<th scope="col" width="5%"><?php echo LANG_ISSUES_PRIORITY;?></th>
				<th scope="col" width="10%"><?php echo 'Manufacturer';?></th>
				<th scope="col" width="15%"><?php echo 'Model #';?></th>
				<th scope="col" width="20%"><?php echo LANG_ISSUES_BRIEF;?></th>
				<th scope="col" width="20%"><?php echo LANG_ISSUES_DETAIL;?></th>
				<th scope="col" width="20%"><?php echo LANG_ISSUES_COMMENTS;?></th>
			</tr>
		</thead>	
		<tfoot>
			<tr>
				<th scope="row"><?php echo LANG_GENERAL_TOTAL;?></th>
				<td colspan="4"><?php echo $totalIssues; ?> <?php echo LANG_ISSUES;?></td>
			</tr>
		</tfoot>
		<tbody>			
			<?php if ( count($issues)>0 ){ ?>
			<?php foreach ($issues as $key => $issue ){ ?>
			<?php
			$class = ($key%2)?'odd':'';
			$classDelete = ( ($issue['deleted'])?'deleted':'' );
			?>

			<?php
				#$_info_text = json_decode( $issue['info_text'],true );
				#				
				$_temp = json_decode( $issue['info_text'],true );
				
				if (is_array($_temp['vendors'])) {
					$_temp['vendors'] = array_unique( $_temp['vendors'] );
					$_info_text['vendors'] = implode( ', ',$_temp['vendors'] );
				}
				if (is_array($_temp['devices'])) {
					$_info_text['devices'] = implode( ', ',$_temp['devices'] );			
				}
			?>
			<tr class="<?php echo $class;?>">
				<td align="center" class="<?php echo $classDelete;?>"><a href="#" class="modify" rel="<?php echo (int)$issue['issue_id'];?>"><?php echo (int)$issue['issue_id'];?></a></td>
				<td align="center"><a href="#" class="modify" rel="<?php echo (int)$issue['issue_id'];?>"><?php echo htmlspecialchars((string)$issue['discovered_date'], ENT_QUOTES, 'UTF-8');?></a></td>
				<td align="center"><a href="#" class="modify" rel="<?php echo (int)$issue['issue_id'];?>"><?php echo (int)$issue['priority'];?></a></td>
				<td align=""><a href="#" class="modify" rel="<?php echo (int)$issue['issue_id'];?>"><?php echo htmlspecialchars((string)($_info_text['vendors'] ?? ''), ENT_QUOTES, 'UTF-8');?></a></td>
				<td><a href="#" class="modify" rel="<?php echo (int)$issue['issue_id'];?>"><?php echo htmlspecialchars((string)($_info_text['devices'] ?? ''), ENT_QUOTES, 'UTF-8');?></a></td>
				<td><a href="#" class="modify" rel="<?php echo (int)$issue['issue_id'];?>"><?php echo nl2br(htmlspecialchars(stripslashes(string_br2nl((string)$issue['brief'])), ENT_QUOTES, 'UTF-8'));?></a></td>
				<td><?php echo nl2br(htmlspecialchars(stripslashes(string_br2nl((string)$issue['detail'])), ENT_QUOTES, 'UTF-8'));?></td>
				<td><?php echo nl2br(htmlspecialchars(stripslashes(string_br2nl((string)$issue['comments'])), ENT_QUOTES, 'UTF-8'));?></td>
			</tr>
			<?php } ?>
			<?php }else{ ?>
			<tr class="<?php echo $class;?>">
				<td id="" align="center" colspan="8"><?php echo LANG_ISSUES_NOT_FOUND;?></td>
			</tr>
			<?php } ?>
		</tbody>		
	</table>
	<?php if( isAdmin( $_SESSION['user_id'] ) ){ ?>
	<div id="legend">
		<span class="delete"><span><?php echo LANG_ISSUES_LEGEND_DELETED;?></span></span>
	</div>
	<?php }?>
</div>
<script type="text/javascript">
	document.querySelectorAll('.modify').forEach(function (link) {
		link.addEventListener('click', function (event) {
			event.preventDefault();
			NativePanels.loadMainPanel({
				element: document.getElementById('mainPanel'),
				url: 'pages/issues-add.php?issue=' + encodeURIComponent(link.getAttribute('rel')),
				title: '<?php echo LANG_ISSUES_MODIFY;?>'
			});
		});
	});
</script>