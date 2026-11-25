<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $data_user_sessions, $message,$data_tool_session_count;

function getToolColor($toolName) {
	$colors = [
		'#C0392B', '#2980B9', '#27AE60', '#E74C3C', '#16A085',
		'#8E44AD', '#D35400', '#2C3E50', '#E67E22', '#C0392B',
		'#1E8449', '#1A5276', '#6C3483', '#7D3C98', '#AF601A'
	];
	$hash = crc32($toolName);
	$index = abs($hash) % count($colors);
	return $colors[$index];
}
#
template_load( 'header' );

?>   
			<div class="row-fluid">
				<?php  if( $message ){ ?>
					<div class="alert alert-warning">
						<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
						<h4 class="alert-heading fs-5"><?php echo string_get_word('System Message');?></h4>
						<?php echo $message;?>
					</div>					
					<div class="clear"></div>
				<?php }?>							
				<ul class="breadcrumb">
					<li class="breadcrumb-item"><?php echo string_get_word('Admin Panel');?></li>	
					<li class="breadcrumb-item"><a href="<?php echo http_get_link('users',array('do'=>'user_sessions'))?>"><?php echo string_get_word('Users Sessions');?></a></li>	
				</ul>				
			</div>
			<div class="row-fluid">
				Total number of sessions: 
				<?php 
					#number of sessions
					if (isset($data_user_sessions)) {
						echo count($data_user_sessions);
					}
					else {
						echo '0';
					};
				?>
				<table border="0" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed" style="width: 400px;">
					<thead>
						<th class=""><?php echo string_get_word('Tool Name');?></th>
						<th class=""><?php echo string_get_word('Session Count');?></th>
					<th class=""><?php echo string_get_word('Active Sessions (1 Hour)');?></th>
					</thead>
					<tbody id="content-grid" name="content-grid">
					<?php
						echo "<br/>";
						$_active_sessions_by_tool = array();
						if (isset($data_user_sessions)) {
							foreach($data_user_sessions as $_session_data) {
								$_time_diff = time() - $_session_data['last_activity_time'];
								if ($_time_diff < 3600) {
									$_tool = $_session_data['tool_name'];
									$_active_sessions_by_tool[$_tool] = ($_active_sessions_by_tool[$_tool] ?? 0) + 1;
								}
							}
						}
						foreach($data_tool_session_count AS $_tool => $_numCount) {
							$_tool_color = getToolColor($_tool);
							$_active_count = $_active_sessions_by_tool[$_tool] ?? 0;
							?>
							<tr class="info-details" rel="">
								<td class="link pointer <?php echo $_class;?>" id="" style="color: <?php echo $_tool_color; ?> !important; font-weight: bold;"><?php echo htmlspecialchars($_tool, ENT_QUOTES, 'UTF-8');?></td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo (int)$_numCount;?></td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo (int)$_active_count;?></td>
							</tr>
							<?php
						}
					?>
					</tbody>
					<tfoot>
					</tfoot>
				</table>
				
				<!-- STARTS TABLE -->
				<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
					<thead>
						<th width="" class=""><?php echo string_get_word('Tool');?></th>
						<th width="" class=""><?php echo string_get_word('User ID');?></th>
						<th width="" class=""><?php echo string_get_word('User Name');?></th>
						<th width="" class=""><?php echo string_get_word('User Group');?></th>
						<th width="" class=""><?php echo string_get_word('Last Activity Time');?></th>
					</thead>
					<tbody id="content-grid" name="content-grid">
					<?php 
					/**
					* If we have user sessions we show them in table format					
					*/
					if (isset($data_user_sessions)) {
						foreach( $data_user_sessions as $_session_data )
						{
							$_tool_color = getToolColor($_session_data['tool_name']);
							$_time_diff = time() - $_session_data['last_activity_time'];
							$_is_recent = $_time_diff < 3600;
							?>
							<tr class="info-details" rel="">
								<td class="link pointer <?php echo $_class;?>" id="" style="color: <?php echo $_tool_color; ?> !important; font-weight: bold;"><?php echo htmlspecialchars($_session_data['tool_name'], ENT_QUOTES, 'UTF-8');?></td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo (int)$_session_data['user_id'];?></td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo htmlspecialchars($_session_data['user_name'], ENT_QUOTES, 'UTF-8');?></td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo htmlspecialchars($_session_data['user_group'], ENT_QUOTES, 'UTF-8');?></td>
								<td class="link pointer <?php echo $_class;?>" id="" style="<?php echo $_is_recent ? 'color: #C0392B !important; font-weight: bold;' : ''; ?>"><?php echo date("Y-m-d h:i A", $_session_data['last_activity_time']);?></td>
							</tr>
							<?php
						}#End For each session
					}else{					
						?>
						<tr class="info-details" rel="">
							<td class="link pointer even center bold" colspan="10"><?php echo string_get_word('No user sessions found');?></td>
						</tr>
						<?php
					}
					?>					
					</tbody>
					<tfoot>
					</tfoot>
				</table>
				<!-- ENDS TABLE-->			
			</div>			
			<?php template_load( 'footer' ); ?>
			<script<?php echo app_script_nonce_attribute();?> type="text/javascript">
			$(document).ready(function(){


			});
			</script>	
