<?php
/**
* @version $Id: template.index.php 411 2019-11-27 19:05:03Z x119808 $
* @package 
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $preferences, $data_projects, $data_projects_vendors;
global $data_projects_children,$data_asbuilt_projects;
#
template_javascript_load( array( _JS_FILE_JQUERY_QTIPS ) );
template_css_load( array( 'jquery.qtip.min.css' ),_JS_FILE_JQUERY_QTIPS );
template_load( 'header' );
#Some variables
$_f_cols 		= $parent->_f_columns;
$_f_default = (int)$parent->_f_default;	
$_f_order 	= $parent->_f_order;
$_extra_url = array();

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
					<li><?php echo string_get_word('Project Charter');?> <span class="divider">/</span></li>	
					<li><?php echo string_get_word('Project List');?></li>	
				</ul>				
				<!-- FILTERS -->
				<div class="">
					<div class="span8">
						<form class="form-inline" name="form-filter" action="<?php echo http_get_link('index',array('do'=>'main'));?>" method="post">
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
						<form id="searchFrom" class="form-search" action="<?php echo http_get_link('index',array('do'=>'main'));?>" method="post">				
							<div class="controls pull-right">
								<div class="input-prepend">
									<span class="add-on" id="tutorial-search"><i class="icon-search"></i></span><input type="text" class="input-medium search-query" id="<?php echo _Q_VAR_SEARCHBOX;?>" name="<?php echo _Q_VAR_SEARCHBOX;?>" placeholder="<?php echo string_get_word('Search term...');?>">
									<button id="searchButton" type="button" class="btn"><?php echo string_get_word('Search');?></button>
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
					<div class="btn-group">
						<?php if( (bool)$preferences['group_preferences']['projects']['add'] === true ){ ?>
						<a href="<?php echo http_get_link('project',array('do'=>'main'));?>" class="btn btn-primary"><i class="icon-plus icon-white"></i> <?php echo string_get_word('Add New Project');?></a>
						<?php }else{?>
						<a href="#" class="btn btn-primary"><i class="icon-cog icon-white"></i> <?php echo string_get_word('Bulk Actions');?></a>
						<?php }?>
						<a href="#" data-toggle="dropdown" class="btn btn-primary dropdown-toggle" id="tutorial-add-new"><span class="caret"></span></a>
						<ul class="dropdown-menu">
							<!--<li><a href="#"><i class="icon-envelope"></i> <?php echo string_get_word('Email');?></a></li>-->
							<?php if( (bool)$preferences['group_preferences']['projects']['add'] === true ){ ?>
							<!--<li><a href="#"><i class="icon-share"></i> <?php echo string_get_word('Publish');?></a></li>-->
							<!--<li><a href="#"><i class="icon-file"></i> <?php echo string_get_word('Clone');?></a></li>-->
							<?php if( (bool)$preferences['group_preferences']['projects']['delete'] === true ){ ?><li><a href="#" id="action-mass-delete"><i class="icon-trash"></i> <?php echo string_get_word('Delete');?></a></li><?php }?>
							<?}?>							
							<!--<li class="divider"></li>-->
						</ul>
					</div>				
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
				<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
				<!-- STARTS TABLE -->
				<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
					<thead>
						<th width="1%" class="center"><input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" /></th>
						<th width="2%" class="center"><a href="#"><?php echo string_get_word('MRs');?></a></th>
						<th width="5%" class="center"><?php echo string_get_word('system_white_space');?></th>
						<th width="13%" class="<?php echo app_order_icon( 1,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 1,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Vendor');?></a></th>
						<th width="10%" class="<?php echo app_order_icon( 2,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 2,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="tutorial-headers" title="" alt=""><?php echo string_get_word('Project Name');?></a></th>
						<th width="10%" class=""><?php echo string_get_word('Commercial Name');?></th>
						<th width="10%" class="<?php echo app_order_icon( 3,$_f_cols,$_f_default,$_f_order );?>" id="tutorial-sort"><a href="<?php echo http_order_link( 3,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Model');?></a></th>
						<th width="10%" class="<?php echo app_order_icon( 8,$_f_cols,$_f_default,$_f_order );?>" id="tutorial-sort"><a href="<?php echo http_order_link( 8,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Consumer/M2M');?></a></th>
						<th width="5%" class="" id=""><?php echo string_get_word('Tier');?></th>
						<th width="8%" class="<?php echo app_order_icon( 6,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 6,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Date');?></a></th>
						<th width="13%" class=""><?php echo string_get_word('Device Lead');?></th>
						<th width="9%" class="center"><a href="#"><?php echo string_get_word('Actions');?></a></th>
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
							<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['project_id'];?>" class="sel-all" value="<?php echo $_item['project_id'];?>" /></td>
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
							<td class="link pointer <?php echo $_class;?> center" id=""><?php echo date("Y-m-d", strtotime($_item['date_added']));?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['device_lead_name'];?></td>
							<td class="center <?php echo $_class;?>" id="<?php echo ( ($_tutorial_active) ? app_get_tutorial_link( 'tutorial-actions' ) : ''	);?>">								
								<div class="btn-group pull-right">
									<a href="<?php echo http_get_link('charters',array('do'=>'main','id'=>$_item['project_id']));?>" class="btn btn-primary btn-small"><i class="icon-edit icon-white"></i> Edit</a>
									<a href="#" data-toggle="dropdown" class="btn btn-primary btn-small dropdown-toggle"><span class="caret"></span></a>
									<ul class="dropdown-menu">
										<li><a href="<?php echo http_get_link('charters',array('do'=>'main','id'=>$_item['project_id']));?>" id="" class="" rel="" title=""><i class="icon-edit"></i> <?php echo string_get_word('Edit');?></a></li>
										<li><a href="<?php echo http_get_link('charters',array('do'=>'view','id'=>$_item['project_id']));?>" id="" class="" rel="" title=""><i class="icon-eye-open"></i> <?php echo string_get_word('View');?></a></li>
										<?php if( (bool)$preferences['group_preferences']['projects']['schedule'] === true) { ?>
										<li><a href="<?php echo http_get_link('schedule',array('do'=>'edit','id'=>$_item['project_id']));?>" id="" class="" rel="" title=""><i class="icon-calendar"></i> <?php echo string_get_word('Schedule');?></a></li>
										<? } ?>
										<?php if( (bool)$preferences['group_preferences']['projects']['delete'] === true AND ((string)$_item['status'] != 'CANCELLED' AND (string)$_item['status'] != 'CLOSED')){?>
											<li><a href="#" rel="<?php echo (int)$_item['project_id'];?>" title="" class="delete"><i class="icon-trash"></i> <?php echo string_get_word('Delete');?></a></li>
										<?php }?>
										<?php if( ((bool)$preferences['group_preferences']['projects']['delete'] === true OR (bool)$preferences['group_preferences']['projects']['cancel'] === true) AND ((string)$_item['status'] != 'CANCELLED' AND (string)$_item['status'] != 'CLOSED')){?>
											<?php if (!(bool)$_item['draft'] ) { ?>
											<li><a href="#" rel="<?php echo (int)$_item['project_id'];?>" title="" class="cancel"><i class="icon-ban-circle"></i> <?php echo string_get_word('Cancel');?></a></li>
											<?php }?>
										<?php }?>
										<?php if( (bool)$preferences['group_preferences']['projects']['add'] === true  AND (count((array)$data_projects_children[ (int)$_item['project_id'] ]) == 0 OR !isset($_item['child_open'])) AND $_item['status'] =='CLOSED'){?>
										<li><a href="<?php echo http_get_link('charters',array('do'=>'clone','id'=>$_item['project_id']));?>" id="" class="clone" rel="<?php echo (int)$_item['project_id'];?>" title=""><i class="icon-th-large"></i> <?php echo string_get_word('Clone / Maintenance Release');?></a></li>
										<?php }?>
										<?php if( (bool)$preferences['group_preferences']['projects']['add'] === true ){?>
										<li><a href="<?php echo http_get_link('charters',array('do'=>'access','id'=>$_item['project_id']));?>" id="" class="access" title=""><i class="icon-user"></i> <?php echo string_get_word('User Access');?></a></li>	
										<?php }?>
										<?php if( (bool)$preferences['group_preferences']['asbuilt']['add'] === true AND $_item['status'] =='CLOSED' AND !isset($data_asbuilt_projects[$_item['project_id']])){?>
										<li><a href="<?php echo http_get_link('asbuilt',array('do'=>'add_project','id'=>$_item['project_id']));?>" id="" class="access" title=""><i class="icon-plus"></i> Add to As-Built Database</a></li>	
										<?php }?>
										<li><a href="<?php echo http_get_link('export',array('do'=>'save','export_type'=>'excel','export_module'=>'charter','id'=>$_item['project_id']));?>"><i class="icon-download"></i> <?php echo string_get_word('Export Project to Excel');?></a></li>
										<li class="divider"></li>
										<li><a href="<?php echo http_get_link('charters',array('do'=>'import','id'=>$_item['project_id']));?>"><i class="icon-download-alt"></i> Import Device Specs</a></li>
										<li class="divider"></li>
										<li><a href="<?php echo http_get_link('export',array('do'=>'save','export_type'=>'excel','export_module'=>'template','id'=>$_item['project_id']));?>"><i class="icon-download"></i> Export Device Specs Template</a></li>
									</ul>
								</div>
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
							<td class="center"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item_2['project_id'];?>" class="sel-all" value="<?php echo $_item_2['project_id'];?>" /></td>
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
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item_2['tier_name'];?></td>
							<td class="link pointer <?php echo $_class;?> center" id=""><?php echo date("Y-m-d", strtotime($_item_2['date_added']));?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item_2['device_lead_name'];?></td>
							<td class="center <?php echo $_class;?>" id="">															
								<div class="btn-group pull-right">
									<a href="<?php echo http_get_link('charters',array('do'=>'main','id'=>$_item_2['project_id']));?>" class="btn btn-primary btn-small"><i class="icon-edit icon-white"></i> Edit</a>
									<a href="#" data-toggle="dropdown" class="btn btn-primary btn-small dropdown-toggle"><span class="caret"></span></a>
									<ul class="dropdown-menu">
										<li><a href="<?php echo http_get_link('charters',array('do'=>'main','id'=>$_item_2['project_id']));?>" id="<?php echo ( ($_tutorial_active) ? app_get_tutorial_link( 'tutorial-actions' ) : ''	);?>" class="" rel="" title=""><i class="icon-edit"></i> <?php echo string_get_word('Edit');?></a></li>
										<li><a href="<?php echo http_get_link('charters',array('do'=>'view','id'=>$_item_2['project_id']));?>" id="" class="" rel="" title=""><i class="icon-eye-open"></i> <?php echo string_get_word('View');?></a></li>
										<?php if( (bool)$preferences['group_preferences']['projects']['schedule'] === true) { ?>
										<li><a href="<?php echo http_get_link('schedule',array('do'=>'edit','id'=>$_item_2['project_id']));?>" id="" class="" rel="" title=""><i class="icon-calendar"></i> <?php echo string_get_word('Schedule');?></a></li>
										<? } ?>
										<?php if( (bool)$preferences['group_preferences']['projects']['delete'] === true AND ((string)$_item_2['status'] != 'CANCELLED' AND (string)$_item_2['status'] != 'CLOSED')){?>
											<li><a href="#" rel="<?php echo (int)$_item_2['project_id'];?>" title="" class="delete"><i class="icon-trash"></i> <?php echo string_get_word('Delete');?></a></li>
										<?php }?>
										<?php if( ((bool)$preferences['group_preferences']['projects']['delete'] === true OR (bool)$preferences['group_preferences']['projects']['cancel'] === true) AND ((string)$_item_2['status'] != 'CANCELLED' AND (string)$_item_2['status'] != 'CLOSED')){?>
											<?php if (!(bool)$_item_2['draft'] ) { ?>
												<li><a href="#" rel="<?php echo (int)$_item_2['project_id'];?>" title="" class="cancel"><i class="icon-ban-circle"></i> <?php echo string_get_word('Cancel');?></a></li>
											<?php }?>
										<?php }?>
										<?php if( (bool)$preferences['group_preferences']['projects']['add'] === true ){?>
										<li><a href="<?php echo http_get_link('charters',array('do'=>'access','id'=>$_item_2['project_id']));?>" id="" class="access" title=""><i class="icon-user"></i> <?php echo string_get_word('User Access');?></a></li>
										<?php }?>
										<li class="divider"></li>
										<li><a href="<?php echo http_get_link('export',array('do'=>'save','export_type'=>'excel','export_module'=>'charter','id'=>$_item_2['project_id']));?>"><i class="icon-download"></i> <?php echo string_get_word('Export Project to Excel');?></a></li>
										<li class="divider"></li>
										<li><a href="<?php echo http_get_link('charters',array('do'=>'import','id'=>$_item_2['project_id']));?>"><i class="icon-download-alt"></i> Import Device Specs</a></li>
									</ul>
								</div>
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
							<?}else{?>
							<td class="even center bold" colspan="10"><?php echo string_get_word('Sorry, there are no projects to display.');?></td>
							<?}?>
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
				$('a.delete').click(function(e) {
					e.preventDefault();
					var _del_btn = $(this).attr('rel');
					bootbox.confirm("<?php echo string_get_word('<h2>Delete Project</h2>Are you sure you want to delete the selected project?');?>", "<?php echo string_get_word('Cancel');?>", "<?php echo string_get_word('Yes, I am sure');?>", function(result) {
						if( result )
						{
							$('#<?php echo _Q_VAR_ID;?>').val( _del_btn );
							$('#<?php echo _Q_VAR_ACTION;?>').val( '<?php echo _Q_ACT_DEL;?>' );
							$('#form-results').submit();
						}else{
						}
					});
				});
				/**/
				$('a.cancel').click(function(e) {
					e.preventDefault();
					var _del_btn = $(this).attr('rel');
					bootbox.confirm("<?php echo string_get_word('<h2>Cancel Project</h2>Are you sure you want to cancel this project?');?>", "<?php echo string_get_word('Cancel');?>", "<?php echo string_get_word('Yes, I am sure');?>", function(result) {
						if( result )
						{
							$('#<?php echo _Q_VAR_ID;?>').val( _del_btn );
							$('#<?php echo _Q_VAR_ACTION;?>').val( 'cancel' );
							$('#form-results').submit();
						}else{
						}
					});
				});
				/**/
				$('a.clone').click(function(e) {
					e.preventDefault();
					var _clone_btn = $(this).attr('rel');
					var _text = '<h2>Clone Project / Maintenance Release</h2>';
					var _text = _text + '<p>Please choose the action you want to make, depending on what you choose the system will do the following:</p>';
					var _text = _text + '<h4>Clone:</h4>';
					var _text = _text + '* Copy the Summary Tab information';
					var _text = _text + '<br />* Copy all Device Specifications';
					var _text = _text + '<br />* Copy all Scope Matrix information';
					var _text = _text + '<h4>Maintenance Release:</h4>';
					var _text = _text + '* Copy the Summary Tab information';
					var _text = _text + '<br />* Copy all Device Specifications';
					var _text = _text + '<br />* Copy all Scope Matrix information';
					var _text = _text + '<br />* Create the new Maintenance Release number based on the previous charter';
					var _text = _text + '<br />';
					/**/
					bootbox.dialog( _text, [{
							"label" : "<?php echo string_get_word('Cancel');?>",
							"class" : "btn",
							"callback": function() {
								
							}
					}, {
							"label" : "<?php echo string_get_word('Create Maintenance Release');?>",
							"class" : "btn-inverse",
							"callback": function() {
								$('#<?php echo _Q_VAR_MODULE;?>').val( 'charters' );
								$('#<?php echo _Q_VAR_ID;?>').val( _clone_btn );
								$('#<?php echo _Q_VAR_ACTION;?>').val( 'clone' );
								$('#<?php echo _Q_VAR_TASK;?>').val( 'release' );
								$('#form-results').submit();
							}
					}, {
							"label" : "<?php echo string_get_word('Clone Project');?>",
							"class" : "btn-primary",
							"callback": function() {
								$('#<?php echo _Q_VAR_MODULE;?>').val( 'charters' );
								$('#<?php echo _Q_VAR_ID;?>').val( _clone_btn );
								$('#<?php echo _Q_VAR_ACTION;?>').val( 'clone' );
								$('#<?php echo _Q_VAR_TASK;?>').val( 'clone' );
								$('#form-results').submit();
							}
					}]);
				});
				/**/
				$('#sel-all-trigger').click(function() {
					var status = $(this).attr('checked');
					if (status == undefined) {
						status = false;
					}
					$('input:checkbox.sel-all').attr('checked',status);
				});
				/*Delete one or more selected projects*/
				$('#action-mass-delete').click(function() {
					$('#<?php echo _Q_VAR_ACTION;?>').val( '<?php echo _Q_ACT_DEL;?>' );
					$('#<?php echo _Q_VAR_TASK;?>').val( 'mass-delete' );
					$('#form-results').submit();					
				});	
				
				//show open projects only
				$('#filter-open').change(function() {
					$('#tutorial-filter').click();
				});
			});
			</script>	
			<!-- QUICK TUTORIAL -->
			<script>
			/* Important part - our steps. 
			*    This contains an array of objects, each containing the properties of
			*   the tooltip for each step. For this example we use only:
			*
			*      position.target    content.text       content.title
			*   
			*   You can obviously expand this as you require, but be sure to update the
			*   custom event code to set the new properties if you do!
			*/
			var steps = [
				{ 
					target: $('#tutorial-filter'), 
					title: 'Filter the project list', 
					content: 'Select your filters and the click on the "<b>Filter</b>" button.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-add-new'),
					title: 'Project Options',
					content: 'Create, clone, delete or email projects.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-headers'), 
					title: 'Order results', 
					content: 'Click on the header text to sort by column.',
					my: 'bottom center',
					at: 'top center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-sort'), 
					title: 'Sorting indicator', 
					content: 'The arrows indicate how the sort is applied.<br /><img src="<?php echo html_get_template_image('sorting/sort_asc.png');?>" /> from a-z<br /><img src="<?php echo html_get_template_image('sorting/sort_desc.png');?>" /> from z-a',
					my: 'left bottom',
					at: 'right top',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-search'), 
					title: 'Search for projects', 
					content: 'Type your search term and then click on the "<b>Search</b>" button.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-profile'), 
					title: 'Profile Options', 
					content: 'Form this menu you will be able to change your password, contact information, log out from your account and send feedback to the administrator.',
					my: 'top right',
					at: 'bottom left',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-progress'), 
					title: 'Project progress', 
					content: 'The project completion is based on the information stored in the Device Specification tab',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-actions'), 
					title: 'Action buttons', 
					content: 'Actions available for the project. Common action are "Edit", "Delete", "Clone", among others.<br /><strong>Note:</strong> You may not have all the available options depending on your access level.',
					my: 'right center',
					at: 'left center',
					css: 'bootstrap',
				},
			];
			 
			$(document).ready(function()
			{
				$('#tutorial-start').qtip({
					id: 'step', // Give it an ID of ui-tooltip-step so we an identify it easily
					content: {
						text: steps[0].content + '<br /><br /><div class="pull-right"><a id="next" href="#">Next</a></div>'	, // Use first steps content...
						title: {
							text: steps[0].title, // ...and title
							button: true
						}
					},
					position: {
						my: steps[0].my,
						at: steps[0].at,
						target: steps[0].target, // Also use first steps position target...
						viewport: $(window) // ...and make sure it stays on-screen if possible
					},
					show: {
						event: 'click', // Only show when show() is called manually
						ready: false // Also show on page load
					},
					hide: false, // Don't' hide unless we call hide()
					style: {
						classes: 'ui-tooltip-shadow ui-tooltip-' + steps[0].css
					},
					events: {
						render: function(event, api) {
							// Grab tooltip element
							var tooltip = api.elements.tooltip;
			 
							// Track the current step in the API
							api.step = 0;
			 
							// Bind custom custom events we can fire to step forward/back
							tooltip.bind('next prev', function(event) {
								// Increase/decrease step depending on the event fired
								api.step += event.type === 'next' ? 1 : -1;
								api.step = Math.min(steps.length - 1, Math.max(0, api.step));
			 
								// Set new step properties
								var current = steps[api.step];
								if(current) {
									if( api.step == ( steps.length-1 ) )
									{
										api.set('content.text', current.content + '<br /><br /><div class="pull-right"><a id="prev" href="#">Previous</a></div>');
									}else{
										api.set('content.text', current.content + '<br /><br /><div class="pull-right"><a id="prev" href="#">Previous</a> | <a id="next" 	href="#">Next</a></div>');
									}
									api.set('content.title.text', current.title);
									api.set('position.target', current.target);
									api.set('position.my', current.my);
									api.set('position.at', current.at);			
									$('#next, #prev').bind('click', function(event) {
										// Trigger the tooltip event
										$('#ui-tooltip-step').triggerHandler(this.id);								 
										// Stop the link from actually clicking
										event.preventDefault();
									});
								}
							});				
							$('#next, #prev').bind('click', function(event) {
								// Trigger the tooltip event
								$('#ui-tooltip-step').triggerHandler(this.id);						 
								// Stop the link from actually clicking
								event.preventDefault();
							});
						},			 
						// Destroy the tooltip after it hides as its no longer needed
						//hide: function(event, api) { api.destroy(); }
					}
				}); 
				// Setup the next/prev links
				$('#next, #prev').bind('click', function(event) {
					// Trigger the tooltip event
					$('#ui-tooltip-step').triggerHandler(this.id);
			 
					// Stop the link from actually clicking
					event.preventDefault();
				})	
				// Trigger the tutorial if is the first time the user enters the application (experimental)
				//$('#tutorial-start').trigger('click');
			});
			document.getElementById('searchButton').addEventListener('click', function() {
				const searchField = document.getElementById("search");
				const searchForm = document.getElementById("searchFrom");
				const searchText = searchField.value;

				const scriptTagPattern = /<script[\s\S]*?>[\s\S]*?<\/script>/gi;

				if(searchText === "") {
					alert("Please enter a search term.");
				} else if (scriptTagPattern.test(searchText)) {
					alert("Invalid search text.");
					searchField.value = '';
				} else {
					searchForm.submit();
				}
			});
			</script>	
			<!-- QUICK TUTORIAL ENDS -->