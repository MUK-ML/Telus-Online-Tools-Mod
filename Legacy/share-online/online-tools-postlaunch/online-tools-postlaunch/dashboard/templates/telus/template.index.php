<?php
global $issues,$brands,$selectedTab;

if ($selectedTab == '') {
	$selectedTab = '#tabs-open';
}

template_load( 'header' );
?>
<?php template_load( 'nav' ); ?>
<div id="toolbar" style="">												
	<div class="right" style="" id="buttons">
	<ol>			
	</ol>
	</div>
	<div class="clear"></div>
</div>
<?php if($message){ ?>
<?php template_load('message');?>
<?php }?>	
<div id="nav-search" style="">		

</div>	
<div id="content" style="">		
	<div id="dashboard" class="home_row">
		<h1>Issues</h1>
		<form id="myform" name="myform" action="<?php echo http_site_url(false,false);?>/index.php" method="get">	
		<input id='selectedTab' type="hidden" name="selectedTab" value="<?php echo $selectedTab;?>" />
		<div style="border:1px solid #000;height:60px;margin:10px 0;background-color:#FFFFDD;padding:5px;">
			<div style="float:left;width:70%;">
				<span style="">To view all issues, hit the "Search" button without entering a search term. </span>
				<br />
				<div style="float:left;width:60%;" class="">
					<input style="" size="57" value="" title="Type your search term" class="lst defaultText" name="<?php echo _HTTP_QUERY_VAR_SEARCHBOX;?>" id="<?php echo _HTTP_QUERY_VAR_SEARCHBOX;?>" maxlength="100" autocomplete="off">
				</div>
				<span class="ds">
					<span class="lsbb">
						<input type="button" onclick="this.checked=1; handleFormSubmit();" class="lsb" value="Search" name="btnG">
					</span>
				</span>
			</div>	
			<div style="float:right;clear:right;padding:5px 0;">
				<span style="background-color:green;">&nbsp;&nbsp;</span> <span>Replicated, being investigated </span>
				<br />
				<span style="background-color:yellow;">&nbsp;&nbsp;</span> <span>Replicated, root cause not identified</span>
				<br />
				<span style="background-color:red;">&nbsp;&nbsp;</span> <span>Unable to replicate issue</span>
			</div>				
		</div>
		</form>
		<div id="issuetabs" style='border: 0;font-family: arial,sans-serif;font-size: small;"'>
			<ul style='border: 0;padding: 0;font-size: 0.9em;'>
				<li><a id='tabName_open' href="#tabs-open">Open</a></li>
				<li><a id='tabName_monitor' href="#tabs-monitor">Monitor</a></li>
				<li><a id='tabName_closed' href="#tabs-closed">Closed</a></li>
			</ul>
			<div id="tabs-open" style='padding: 0px;'>
				<table border="0" width="100%" cellspacing="0" cellpadding="1">
					<tr>
						<td class="header" width="30">#</td>
						<td class="header" width="110">NETWORK/DEVICE RELATED</td>					
						<td class="header" width="110">MANUFACTURER /<br/>BRAND</td>					
						<td class="header" width="">MODEL #</td>
						<td class="header" width="100">DATE OPENED</td>
						<td class="header" width="100">FUNC. AREA</td>
						<td class="header" width="200">BRIEF</td>
						<td class="header" width="200">DETAILED DESCRIPTION</td>
						<td class="header" width="200">ACTIVITIES</td>
					</tr>
					<?php
					$issue_counter = 0;
					foreach( $issues as $_id => $_issue ){
					if ($_issue['status_id'] != 1 )
						continue;
					else 
						$issue_counter++;
						
					$_info_text = json_decode( $_issue['info_text'],true );
					$_issue['vendors'] = implode( ', ',(array)$_info_text['vendors'] );
					$_issue['devices'] = implode( ', ',(array)$_info_text['devices'] );				
					$_issue['devices_long'] = implode( ', ',(array)$_info_text['devices_long'] );				
					
					#Status color
					$_class_status = '';
					switch( $_issue['status_2'] ){
						case( 1 ):
							$_class_status = 'green';
						break;
						case( 2 ):
							$_class_status = 'yellow';
						break;
						case( 3 ):
							$_class_status = 'red';
						break;
					}	
					?>
					<tr>
						<td class="center <?php echo $_class_status;?>"><?php echo (int)$_issue['issue_id'];?></td>					
						<td class="center"><?php echo htmlspecialchars((string)$_issue['related_to'], ENT_QUOTES, 'UTF-8');?></td>					
						<td class="left"><?php echo htmlspecialchars((string)$_issue['vendors'], ENT_QUOTES, 'UTF-8');?>&nbsp;
						<?php 
						if ($_issue['brands'] > 0) {
							echo "<br/><br/>";
							$brands_selected = array();
							foreach($brands AS $key => $value) {
								if (((int)$value['bits'] & (int)$_issue['brands']) > 0)
									array_push($brands_selected,$value['display_name']);
							}
							 echo htmlspecialchars(implode(', ', $brands_selected), ENT_QUOTES, 'UTF-8');
						}?>
						</td>					
						<td class="left"><?php echo htmlspecialchars((string)(empty($_issue['devices_long'])?$_issue['devices']:$_issue['devices_long']), ENT_QUOTES, 'UTF-8');?>&nbsp;</td>
						<td class="center"><?php echo htmlspecialchars((string)$_issue['discovered_formated_date'], ENT_QUOTES, 'UTF-8');?></td>
						<td class="center"><?php echo htmlspecialchars((string)$_issue['area_name'], ENT_QUOTES, 'UTF-8');?></td>
						<td class="left"><div style="width: 200px;word-wrap: break-word;"><?php echo nl2br(htmlspecialchars(stripslashes(string_br2nl((string)$_issue['brief'])), ENT_QUOTES, 'UTF-8'));?>&nbsp;</div></td>
						<td class="left"><div style="width: 200px;word-wrap: break-word;"><?php echo nl2br(htmlspecialchars(stripslashes(string_br2nl((string)$_issue['detail'])), ENT_QUOTES, 'UTF-8'));?>&nbsp;</div></td>
						<td class="left"><div style="width: 200px;word-wrap: break-word;"><?php echo nl2br(htmlspecialchars(stripslashes(string_br2nl((string)$_issue['activities'])), ENT_QUOTES, 'UTF-8'));?>&nbsp;</div></td>
					</tr>
					<?php }
					if ($issue_counter == 0) {
						echo "<td colspan='9' style='text-align: center;'>No issues under this status</td>";
					}
					?>
				</table>
			</div>
			<div id="tabs-monitor" style='padding: 0px;'>
				<table border="0" width="100%" cellspacing="0" cellpadding="1">
					<tr>
						<td class="header" width="30">#</td>
						<td class="header" width="110">NETWORK/DEVICE RELATED</td>					
						<td class="header" width="110">MANUFACTURER /<br/>BRAND</td>					
						<td class="header" width="">MODEL #</td>
						<td class="header" width="100">DATE OPENED</td>
						<td class="header" width="100">FUNC. AREA</td>
						<td class="header" width="200">BRIEF</td>
						<td class="header" width="200">DETAILED DESCRIPTION</td>
						<td class="header" width="200">ACTIVITIES</td>
					</tr>
					<?php
					$issue_counter = 0;
					foreach( $issues as $_id => $_issue ){
					if ($_issue['status_id'] != 3 )
						continue;
					else
						$issue_counter++;
						
					$_info_text = json_decode( $_issue['info_text'],true );
					$_issue['vendors'] = implode( ', ',$_info_text['vendors'] );
					$_issue['devices'] = implode( ', ',$_info_text['devices'] );				
					$_issue['devices_long'] = implode( ', ',$_info_text['devices_long'] );				
					
					#Status color
					$_class_status = '';
					switch( $_issue['status_2'] ){
						case( 1 ):
							$_class_status = 'green';
						break;
						case( 2 ):
							$_class_status = 'yellow';
						break;
						case( 3 ):
							$_class_status = 'red';
						break;
					}	
					?>
					<tr>
						<td class="center <?php echo $_class_status;?>"><?php echo (int)$_issue['issue_id'];?></td>					
						<td class="center"><?php echo htmlspecialchars((string)$_issue['related_to'], ENT_QUOTES, 'UTF-8');?></td>					
						<td class="left"><?php echo htmlspecialchars((string)$_issue['vendors'], ENT_QUOTES, 'UTF-8');?>&nbsp;
						<?php 
						if ($_issue['brands'] > 0) {
							echo "<br/><br/>";
							$brands_selected = array();
							foreach($brands AS $key => $value) {
								if (((int)$value['bits'] & (int)$_issue['brands']) > 0)
									array_push($brands_selected,$value['display_name']);
							}
							echo implode("<br/>",$brands_selected);
						}?>
						</td>					
						<td class="left"><?php echo (empty($_issue['devices_long'])?$_issue['devices']:$_issue['devices_long']);?></td>
						<td class="center"><?php echo htmlspecialchars((string)$_issue['discovered_formated_date'], ENT_QUOTES, 'UTF-8');?></td>
						<td class="center"><?php echo htmlspecialchars((string)$_issue['area_name'], ENT_QUOTES, 'UTF-8');?></td>
						<td class="left"><div style="width: 200px;word-wrap: break-word;"><?php echo nl2br(htmlspecialchars(stripslashes(string_br2nl((string)$_issue['brief'])), ENT_QUOTES, 'UTF-8'));?>&nbsp;</div></td>
						<td class="left"><div style="width: 200px;word-wrap: break-word;"><?php echo nl2br(htmlspecialchars(stripslashes(string_br2nl((string)$_issue['detail'])), ENT_QUOTES, 'UTF-8'));?>&nbsp;</div></td>
						<td class="left"><div style="width: 200px;word-wrap: break-word;"><?php echo nl2br(htmlspecialchars(stripslashes(string_br2nl((string)$_issue['activities'])), ENT_QUOTES, 'UTF-8'));?>&nbsp;</div></td>
					</tr>
					<?php }
					if ($issue_counter == 0) {
						echo "<td colspan='9' style='text-align: center;'>No issues under this status</td>";
					}
					?>
				</table>
			</div>
			<div id="tabs-closed" style='padding: 0px;'>
				<table border="0" width="100%" cellspacing="0" cellpadding="1" >
					<tr>
						<td class="header" width="30">#</td>
						<td class="header" width="110">NETWORK /<br>DEVICE RELATED</td>					
						<td class="header" width="110">MANUFACTURER /<br/>BRAND</td>					
						<td class="header" width="">MODEL #</td>
						<td class="header" width="100">DATE OPENED<br><font color=#ff0000>DATE CLOSED</font></td>
						<td class="header" width="100">FUNC. AREA</td>
						<td class="header" width="200">BRIEF</td>
						<td class="header" width="200">DETAILED DESCRIPTION</td>
						<td class="header" width="200">ACTIVITIES</td>
					</tr>
					<?php
					$issue_counter = 0;
					foreach( $issues as $_id => $_issue ){
					if ($_issue['status_id'] != 2 )
						continue;
					else
						$issue_counter++;
						
					$_info_text = json_decode( $_issue['info_text'],true );
					if (is_array($_info_text['vendors'])) {
						$_issue['vendors'] = implode( ', ',$_info_text['vendors'] );
					}
					if (is_array($_info_text['devices'])) {
						$_issue['devices'] = implode( ', ',$_info_text['devices'] );				
					}
					if (is_array($_info_text['devices_long'])) {
						$_issue['devices_long'] = implode( ', ',$_info_text['devices_long'] );				
					}
					
					#Status color
					$_class_status = '';
					switch( $_issue['status_2'] ){
						case( 1 ):
							$_class_status = 'green';
						break;
						case( 2 ):
							$_class_status = 'yellow';
						break;
						case( 3 ):
							$_class_status = 'red';
						break;
					}	
					?>
					<tr>
						<td class="center <?php echo $_class_status;?>"><?php echo (int)$_issue['issue_id'];?></td>					
						<td class="center"><?php echo htmlspecialchars((string)$_issue['related_to'], ENT_QUOTES, 'UTF-8');?></td>					
						<td class="left"><?php echo htmlspecialchars((string)$_issue['vendors'], ENT_QUOTES, 'UTF-8');?>&nbsp;
						<?php 
						if ($_issue['brands'] > 0) {
							echo "<br/><br/>";
							$brands_selected = array();
							foreach($brands AS $key => $value) {
								if (((int)$value['bits'] & (int)$_issue['brands']) > 0)
									array_push($brands_selected,$value['display_name']);
							}
							echo implode("<br/>",$brands_selected);
						}?>
						</td>					
						<td class="left"><?php echo (empty($_issue['devices_long'])?$_issue['devices']:$_issue['devices_long']);?></td>
						<td class="center"><?php echo htmlspecialchars((string)$_issue['discovered_formated_date'], ENT_QUOTES, 'UTF-8');?><br><font color=#ff0000><?php echo htmlspecialchars((string)$_issue['closed_formated_date'], ENT_QUOTES, 'UTF-8');?></font></td>
						<td class="center"><?php echo htmlspecialchars((string)$_issue['area_name'], ENT_QUOTES, 'UTF-8');?></td>
						<td class="left"><div style="width: 200px;word-wrap: break-word;"><?php echo nl2br(htmlspecialchars(stripslashes(string_br2nl((string)$_issue['brief'])), ENT_QUOTES, 'UTF-8'));?>&nbsp;</div></td>
						<td class="left"><div style="width: 200px;word-wrap: break-word;"><?php echo nl2br(htmlspecialchars(stripslashes(string_br2nl((string)$_issue['detail'])), ENT_QUOTES, 'UTF-8'));?>&nbsp;</div></td>
						<td class="left"><div style="width: 200px;word-wrap: break-word;"><?php echo nl2br(htmlspecialchars(stripslashes(string_br2nl((string)$_issue['activities'])), ENT_QUOTES, 'UTF-8'));?>&nbsp;</div></td>
					</tr>
					<?php }
					if ($issue_counter == 0) {
						echo "<td colspan='9' style='text-align: center;'>No issues under this status</td>";
					}
					?>
				</table>
			</div>
		</div>
		<em>* All dates are in dd/mm/YYYY format.</em>
	</div>		
</div>
	
<?php
template_load( 'footer' );
?>
<script>
	function handleFormSubmit() {
		const searchValue = document.getElementById('search').value;
		const scriptRegex = /^(?!.*(?:<script|<\/script|&lt;script|&lt;\/script|&#60;script|&#60;\/script|&#x3c;script|&#x3c;\/script).*(?:>|&gt;|&#62;|&#x3e;)).*$/i;
		if(!scriptRegex.test(searchValue)) {
			document.getElementById('search').value = null;
			alert("No script tags allowed.");
			return;
		}
		document.forms['myform'].submit();
	}
</script>

<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function() {
	var tabs = document.querySelectorAll('#issuetabs > ul a');
	var panels = document.querySelectorAll('#issuetabs > div');
	var selectedTab = document.getElementById('selectedTab');
	var activeTab = selectedTab.value;

	function selectTab(tabId) {
		tabs.forEach(function(tab) {
			var isActive = tab.getAttribute('href') === tabId;
			tab.parentElement.classList.toggle('tab-active', isActive);
			tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
		});
		panels.forEach(function(panel) {
			panel.classList.toggle('tab-panel-hidden', '#' + panel.id !== tabId);
		});
		selectedTab.value = tabId;
	}

	tabs.forEach(function(tab) {
		tab.addEventListener('click', function(event) {
			event.preventDefault();
			selectTab(tab.getAttribute('href'));
		});
	});

	selectTab(activeTab);
});
</script>