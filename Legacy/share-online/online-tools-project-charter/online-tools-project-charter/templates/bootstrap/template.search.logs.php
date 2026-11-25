<?php
/**
* @version $Id: template.index.php 302 2017-09-20 13:52:19Z x119808 $
* @package 
* @subpackage	Templates
*/
global $preferences, $data_projects, $data_projects_vendors;
global $data_projects_children,$data_logs;
#
template_javascript_load( array( _JS_FILE_JQUERY_QTIPS ) );
template_css_load( array( 'jquery.qtip.min.css' ),_JS_FILE_JQUERY_QTIPS );
template_load( 'header' );
#Some variables
$_f_cols 		= $parent->_f_columns;
$_f_default = (int)$parent->_f_default;	
$_f_order 	= $parent->_f_order;
$_extra_url = array();
$_upload_folder = http_get_link('uploads/charters/',array(),'','permalink');
?>   
			<div class="row-fluid">
				<?php  if( $message ){ ?>
					<div class="alert alert-block">
						<a class="close" data-dismiss="alert" href="#">x</a>
						<h4 class="alert-heading"><?php echo string_get_word('System Message');?></h4>
						<?php echo $message;?>
					</div>					
					<div class="clear"></div>
				<?php }?>							
				<ul class="breadcrumb">
					<li><a href="#"><?php echo string_get_word('Home');?></a> <span class="divider">/</span></li>				
					<li><?php echo string_get_word('Search');?> <span class="divider">/</span></li>	
					<li><?php echo string_get_word('Logs');?></li>	
				</ul>				
				<!-- FILTERS -->
				<div class="">
					<div class="span8">
						<form class="form-inline" name="form-filter" action="<?php echo http_get_link('search',array('do'=>'logs'));?>" method="post">
							<input type="hidden" name="filter" id="filter" value="true" />
							<label class="checkbox"><h3><?php echo string_get_word('Vendor');?></h3></label>
							<select class="input-medium" name="filter-vendor" id="filter-vendor">
							<option value="0"><?php echo string_get_word('All Vendors'); ?></option>
							<?php 
							foreach( $data_projects_vendors as $_id => $_data )
							{
							$_selected = ( (int)http_get_var('filter-vendor') == (int)$_data['vendor_id'] ) ? 'selected' : '' ;
							?>
							<option value="<?php echo $_data['vendor_id']; ?>" <?php echo $_selected;?>><?php echo $_data['vendor_name']; ?></option>
							<?php }?>
							</select>
							<button type="submit" class="btn" id="tutorial-filter"><?php echo string_get_word('Filter');?></button>
							<span style='padding: 0 20px;'>Show Open Projects Only <input type='checkbox' id='filter-open' name='filter-open' value='OPEN' <?php echo (http_get_var('filter-open')=='OPEN'?'checked':'');?> /></span>							
						</form>						
					</div>
					<div class="span4">
						<form class="form-search" action="<?php echo http_get_link('search',array('do'=>'logs'));?>" method="post">				
							<div class="controls pull-right">
								<div class="input-prepend">
									<span class="add-on" id="tutorial-search"><i class="icon-search"></i></span><input type="text" class="input-medium search-query" id="<?php echo _Q_VAR_SEARCHBOX;?>" name="<?php echo _Q_VAR_SEARCHBOX;?>" placeholder="<?php echo string_get_word('Search term...');?>">
									<button type="submit" class="btn"><?php echo string_get_word('Search');?></button>
								</div>
							</div>	
							
							<input type='hidden' name='filter-open' value='<?php echo http_get_var('filter-open');?>' />
						</form>
					</div>
				</div>
				<!-- END FILTERS -->
			</div>
			<div class="row">				
				<div class="span3" style="padding-top:18px;">
							
				</div>			
				<div class="pull-right"><?php bootstrap_html_pagination( $pagination );?></div>
			</div>
			<div class="row-fluid">
				<form name="form-results" id="form-results" action="<?php echo http_get_link('index',array());?>" method="post">
				<input type="hidden" name="<?php echo _Q_VAR_MODULE;?>" id="<?php echo _Q_VAR_MODULE;?>" value="index" />
				<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="<?php echo _Q_ACT_BATCH;?>" />
				<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />
				<input type="hidden" name="<?php echo _Q_VAR_ID;?>" id="<?php echo _Q_VAR_ID;?>" value="0" />	
				<input type="hidden" name="parent_id" id="parent_id" value="0" />	
				<!-- STARTS TABLE -->
				<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
					<thead>
						<th width="2%" class="center"><a href="#"><?php echo string_get_word('MRs');?></a></th>
						<th width="5%" class="center"><?php echo string_get_word('system_white_space');?></th>
						<th width="10%" class="<?php echo app_order_icon( 1,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 1,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Vendor');?></a></th>
						<th width="10%" class="<?php echo app_order_icon( 2,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 2,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="tutorial-headers" title="" alt=""><?php echo string_get_word('Project Name');?></a></th>
						<th width="15%" class=""><?php echo string_get_word('Commercial Name');?></th>
						<th width="10%" class="<?php echo app_order_icon( 3,$_f_cols,$_f_default,$_f_order );?>" id="tutorial-sort"><a href="<?php echo http_order_link( 3,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Model');?></a></th>
						<th width="10%" class="<?php echo app_order_icon( 8,$_f_cols,$_f_default,$_f_order );?>" id="tutorial-sort"><a href="<?php echo http_order_link( 8,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Consumer/M2M');?></a></th>
						<th width="5%" class="" id=""><?php echo string_get_word('Tier');?></th>
						<th width="10%" class=""><?php echo string_get_word('B4 Log');?></th>
						<th width="10%" class=""><?php echo string_get_word('B8 Log');?></th>
						<th width="10%" class=""><?php echo string_get_word('B19 Log');?></th>
					</thead>
					<tbody id="content-grid" name="content-grid">
					<?php 
					/**
					* If we have project we show the summary					
					*/
					if( count($data_projects) > 0 ){
					$_x=1;
					foreach( $data_projects as $_id => $_item )
					{					
					/**/
					$_tutorial_active = ( $_x == 3 ) ? true : false;
					/**/
					$_pct = json_decode( $_item['percentage_completion'], true);
					?>
						<tr class="info-details" rel="<?php echo http_get_link('charters',array('do'=>'main','id'=>$_item['project_id']));?>">
							<td class="center <?php echo $_class;?>"><span class="badge"><?php echo count( (array)$data_projects_children[ (int)$_item['project_id'] ] );?></span></td>
							<td class="center <?php echo $_class;?>" id="<?php echo ( ($_tutorial_active) ? app_get_tutorial_link( 'tutorial-progress' ) : ''	);?>">				
								<?php if( (bool)$_item['draft'] ){?>
								<span class="label label-inverse"><?php echo string_get_word('Draft');?></span>
								<?php } elseif( (bool)$_item['locked'] && (string)$_item['status'] == 'CLOSED' ) { ?>
								<span class="label label-warning"><?php echo string_get_word('Closed');?></span>
								<?php } elseif( (bool)$_item['locked'] && (string)$_item['status'] == 'CANCELLED' ) { ?>
								<span class="label"><?php echo string_get_word('Cancelled');?></span>
								<?php } elseif( (string)$_item['status'] == 'BACKFILL' ) { ?>
								<span class="label label-info"><?php echo string_get_word('Backfill');?></span>
								<?php } else { ?>
								<div class="progress progress-success" style="margin-bottom:0 !important;">
									<div class="bar" style="width: <?php echo round( $_pct['total_pct'] );?>%;"><?php echo round( $_pct['total_pct'] );?>%</div>
								</div>
								<?php } ?>
							</td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['vendor_name'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['project_name'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['commercial_name'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['model_name'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['consumer'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['tier_name'];?></td>
							<td class="link pointer <?php echo $_class;?> center" id=""><?php
								foreach($data_logs[1198][$_item['project_id']]['filename_arr'] AS $_id => $_filename) {
									#get folder path
									$_file_path = "/pc/cloudObjectData.php?object=" . 'uploads/charters/' . $_filename;
								?>
									<a target="_blank" href="<?php echo $_file_path;?>" class="">File <?php echo ($_id+1);?></a><br/>
								<?php
								}								
							?>
							</td>
							<td class="link pointer <?php echo $_class;?> center" id=""><?php
								foreach($data_logs[1202][$_item['project_id']]['filename_arr'] AS $_id => $_filename) {
									#get folder path
									$_file_path = "/pc/cloudObjectData.php?object=" . 'uploads/charters/' . $_filename;
								?>
									<a target="_blank" href="<?php echo $_file_path;?>" class="">File <?php echo ($_id+1);?></a><br/>
								<?php
								}								
							?>
							</td>
							<td class="link pointer <?php echo $_class;?> center" id=""><?php
								foreach($data_logs[1203][$_item['project_id']]['filename_arr'] AS $_id => $_filename) {
									#get folder path
									$_file_path = "/pc/cloudObjectData.php?object=" . 'uploads/charters/' . $_filename;
								?>
									<a target="_blank" href="<?php echo $_filename;?>" class="">File <?php echo ($_id+1);?></a><br/>
								<?php
								}								
							?>
							</td>
						</tr>						
						<?php 
						/**
						* Children projects...
						*/
						if( $data_projects_children[ (int)$_item['project_id'] ] ){
							foreach( $data_projects_children[ (int)$_item['project_id'] ] as $_id_2 => $_item_2 )
							{
							$_pct2 = json_decode( $_item_2['percentage_completion'], true);
						?>
						<tr class="info-details-releases" rel="">
							<td class="center <?php echo $_class;?>"><?php echo string_get_word('system_white_space');?></td>
							<td class="center" id="<?php echo ( ($_tutorial_active) ? app_get_tutorial_link( 'tutorial-progress' ) : ''	);?>">				
								<?php if( (bool)$_item_2['draft'] ){?>
								<span class="label label-inverse"><?php echo string_get_word('Draft');?></span>
								<?php } elseif( (bool)$_item_2['locked'] && (string)$_item_2['status'] == 'CLOSED' ) { ?>
								<span class="label label-warning"><?php echo string_get_word('Closed');?></span>
								<?php } elseif( (bool)$_item_2['locked'] && (string)$_item_2['status'] == 'CANCELLED' ) { ?>
								<span class="label"><?php echo string_get_word('Cancelled');?></span>
								<?php } elseif( (string)$_item_2['status'] == 'BACKFILL' ) { ?>
								<span class="label label-info"><?php echo string_get_word('Backfill');?></span>
								<?php } else { ?>
								<div class="progress progress-success" style="margin-bottom:0 !important;">
									<div class="bar" style="width: <?php echo round( $_pct2['total_pct'] );?>%;"><?php echo round( $_pct2['total_pct'] );?>%</div>
								</div>
								<?php } ?>
							</td>
							<td class="link pointer <?php echo $_class;?>" id="" style="padding-left:20px !important;"><?php echo $_item_2['release_name']." : ".$_item_2['release_type'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item_2['project_name'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item_2['commercial_name'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item_2['model_name'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['consumer'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['tier_name'];?></td>
							<td class="link pointer <?php echo $_class;?> center" id=""><?php
								foreach($data_logs[1198][$_item_2['project_id']]['filename_arr'] AS $_id => $_filename) {
									#get folder path
									$_file_path = "/pc/cloudObjectData.php?object=" . 'uploads/charters/' . $_filename;
								?>
									<a target="_blank" href="<?php echo $_file_path;?>" class="">File <?php echo ($_id+1);?></a><br/>
								<?php
								}								
							?>
							</td>
							<td class="link pointer <?php echo $_class;?> center" id=""><?php
								foreach($data_logs[1202][$_item_2['project_id']]['filename_arr'] AS $_id => $_filename) {
									#get folder path
									$_file_path = "/pc/cloudObjectData.php?object=" . 'uploads/charters/' . $_filename;
								?>
									<a target="_blank" href="<?php echo $_file_path;?>" class="">File <?php echo ($_id+1);?></a><br/>
								<?php
								}								
							?>
							</td>
							<td class="link pointer <?php echo $_class;?> center" id=""><?php
								foreach($data_logs[1203][$_item_2['project_id']]['filename_arr'] AS $_id => $_filename) {
									#get folder path
									$_file_path = "/pc/cloudObjectData.php?object=" . 'uploads/charters/' . $_filename;
								?>
									<a target="_blank" href="<?php echo $_file_path;?>" class="">File <?php echo ($_id+1);?></a><br/>
								<?php
								}								
							?>
							</td>
						</tr>
						<?php 
							}#Ends foreach children
						}#Ends If or children projects
						?>
						
					<?php 
							$_x++;
						}#End For ecah project
						}else{					
						?>
						<tr class="info-details" rel="">
							<?php if( (bool)$preferences['group_preferences']['projects']['add'] === true ){ ?>
							<td class="link pointer even center bold" colspan="10"><?php echo string_get_word('Click on the "Add New Project" button above to create a new Project Charter');?></td>
							<?php }else{?>
							<td class="even center bold" colspan="10"><?php echo string_get_word('Sorry, there are no projects to display.');?></td>
							<?php }?>
						</tr>
						<?php
						}
					?>					
					</tbody>
					<tfoot>
					
					</tfoot>
				</table>
				<!-- ENDS TABLE-->
				</form>				
			</div>			
			<?php template_load( 'footer' ); ?>
			<script type="text/javascript">
			$(document).ready(function(){
				/**/		
				
				//show open projects only
				$('#filter-open').change(function() {
					$('#tutorial-filter').click();
				});
			});
			</script>	