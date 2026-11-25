<?php
/**
* @version $Id: template.projects.php$
* @package 
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $preferences, $data_projects, $data_projects_vendors;
global $data_projects_children;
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
					<li><a href="#"><?php echo string_get_word('Project Charter');?></a> <span class="divider">/</span></li>				
					<li><a href="<?php echo http_get_link('projects',array('do'=>'main'));?>"><?php echo string_get_word('Projects');?></a></li>
				</ul>				
				<!-- FILTERS -->
				<div class="">
					<div class="span5">
						<div style="display: inline-block;">
							<form class="form-inline" name="form-filter" id="filterForm" action="<?php echo http_get_link('projects',array('do'=>'main'));?>" method="post">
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
								<button type="button" class="btn" id="tutorial-filter" onclick="handleFilter()"><?php echo string_get_word('Filter');?></button>
							</form>
						</div>
						<div style="display: inline-block;padding-left: 20px;">
							<form class="form-inline" name="form-filter-status" action="<?php echo http_get_link('projects',array('do'=>'main'));?>" method="post">
								<input type="hidden" name="filter" id="filter" value="true" />
								<label class="checkbox"><h3><?php echo string_get_word('Status');?></h3></label>
								<select class="input-medium" name="filter-status" id="filter-status">
								<option value=""><?php echo string_get_word('All Status'); ?></option>
								<option value="OPEN" <?php echo http_get_var('filter-status')=="OPEN"?"selected":"";?> ><?php echo string_get_word('OPEN'); ?></option>
								<option value="CLOSED" <?php echo http_get_var('filter-status')=="CLOSED"?"selected":"";?>><?php echo string_get_word('CLOSED'); ?></option>
								<option value="BACKFILL" <?php echo http_get_var('filter-status')=="BACKFILL"?"selected":"";?>><?php echo string_get_word('BACKFILL'); ?></option>
								<option value="CANCELLED" <?php echo http_get_var('filter-status')=="CANCELLED"?"selected":"";?>><?php echo string_get_word('CANCELLED'); ?></option>
								</select>
								<button type="submit" class="btn" id="tutorial-filter-status"><?php echo string_get_word('Filter');?></button>
							</form>
						</div>
					</div>
					<div class="span7">
						<form class="form-search" id="searchForm" action="<?php echo http_get_link('projects',array('do'=>'main'));?>" method="post">				
							<div class="controls pull-right">
								<div class="input-prepend">
									<span class="add-on" id="tutorial-search"><i class="icon-search"></i></span><input type="text" class="input-medium search-query" id="<?php echo _Q_VAR_SEARCHBOX;?>" name="<?php echo _Q_VAR_SEARCHBOX;?>" placeholder="<?php echo string_get_word('Search term...');?>">
									<button type="button" onclick="handleSearch()" class="btn"><?php echo string_get_word('Search');?></button>
								</div>
							</div>	
						</form>
					</div>
				</div>
				<!-- END FILTERS -->
			</div>
			<div class="row">				
				<div class="span3" style="padding-top:18px;">
					<div class="btn-group">
						<a href="#" class="btn btn-primary action-mass-delete"><i class="icon-trash icon-white"></i> <?php echo string_get_word('Delete');?></a>
						<a href="#" data-toggle="dropdown" class="btn btn-primary dropdown-toggle" id="tutorial-add-new"><span class="caret"></span></a>
						<ul class="dropdown-menu">	
							<li><a href="#" class="action-mass-delete"><i class="icon-trash"></i> <?php echo string_get_word('Delete');?></a></li>					
							<!--<li class="divider"></li>-->
						</ul>
					</div>				
				</div>			
				<div class="pull-right"><?php bootstrap_html_pagination( $pagination );?></div>
			</div>
			<div class="row-fluid">
				<form name="form-results" id="form-results" action="<?php echo http_get_link('projects',array());?>" method="post">
				<input type="hidden" name="<?php echo _Q_VAR_MODULE;?>" id="<?php echo _Q_VAR_MODULE;?>" value="projects" />
				<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="<?php echo _Q_ACT_BATCH;?>" />
				<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />
				<input type="hidden" name="<?php echo _Q_VAR_ID;?>" id="<?php echo _Q_VAR_ID;?>" value="0" />	
				<input type="hidden" name="parent_id" id="parent_id" value="0" />	
				<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
				<!-- STARTS TABLE -->
				<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
					<thead>
						<th width="3%" class="center"><input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" /></th>
						<th width="2%" class="center"><a href="#"><?php echo string_get_word('MRs');?></a></th>
						<th width="5%" class="center"><?php echo string_get_word('system_white_space');?></th>
						<th width="17%" class="<?php echo app_order_icon( 1,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 1,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Vendor');?></a></th>
						<th width="20%" class="<?php echo app_order_icon( 2,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 2,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="tutorial-headers" title="" alt=""><?php echo string_get_word('Project Name');?></a></th>
						<th width="15%" class="<?php echo app_order_icon( 3,$_f_cols,$_f_default,$_f_order );?>" id="tutorial-sort"><a href="<?php echo http_order_link( 3,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Model');?></a></th>
						<th width="13%" class="<?php echo app_order_icon( 5,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 5,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Tier');?></a></th>
						<th width="" class="<?php echo app_order_icon( 6,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 6,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Date');?></a></th>
						<th width="13%" class="center"><a href="#"><?php echo string_get_word('Actions');?></a></th>
					</thead>
					<tbody id="content-grid" name="content-grid">
					<?php 
					/**
					* If we have project we show the summary					
					*/
					if( count((array)$data_projects) > 0 ){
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
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['model_name'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['tier_name'];?></td>
							<td class="link pointer <?php echo $_class;?> center" id=""><?php echo date("Y-m-d", strtotime($_item['date_added']));?></td>
							<td class="center <?php echo $_class;?>" id="<?php echo ( ($_tutorial_active) ? app_get_tutorial_link( 'tutorial-actions' ) : ''	);?>">								
								<div class='pull-right' style='width: 100%;'>
								<div class="btn-group pull-right row-fluid">
									<a href="<?php echo http_get_link('projects',array('do'=>'userAccess','id'=>$_item['project_id']));?>" class="btn btn-primary btn-small span9"><i class="icon-user icon-white"></i> <?php echo string_get_word('User Access');?></a>
									<a href="#" data-toggle="dropdown" class="btn btn-primary btn-small dropdown-toggle btn-fluid"><span class="caret"></span></a>
									<ul class="dropdown-menu">
										<li><a href="<?php echo http_get_link('projects',array('do'=>'userAccess','id'=>$_item['project_id']));?>" id="" class="access" title=""><i class="icon-user"></i> <?php echo string_get_word('User Access');?></a></li>										
										<?php 
											if ($_item['status']=='OPEN' OR $_item['status']=='BACKFILL') {
												$disable_btn = 'btn-disabled';
											}
											else {
												$disable_btn = '';
											}
										?>
										<li class="<?php echo $disable_btn;?>"><a href="#" id="" class="reopen" rel="<?php echo (int)$_item['project_id'];?>" title=""><i class="icon-play-circle"></i> <?php echo string_get_word('Re-Open Project');?></a></li>
										<li class="<?php echo $disable_btn;?>"><a href="#" id="" class="reopen_draft" rel="<?php echo (int)$_item['project_id'];?>" title=""><i class="icon-play-circle"></i> <?php echo string_get_word('Re-Open Project (Draft)');?></a></li>
										<li class="<?php echo $disable_btn;?>"><a href="#" id="" class="reopen_backfill" rel="<?php echo (int)$_item['project_id'];?>" title=""><i class="icon-wrench"></i> <?php echo string_get_word('Re-Open Project in Backfill Status');?></a></li>
										<li class="<?php echo $disable_btn;?>"><a href="#" id="" class="reopen_backfill_draft" rel="<?php echo (int)$_item['project_id'];?>" title=""><i class="icon-wrench"></i> <?php echo string_get_word('Re-Open Project in Backfill Status (Draft)');?></a></li>
										<li class="<?php echo ($disable_btn==''?'btn-disabled':'');?>"><a href="#" id="" class="close_project" rel="<?php echo (int)$_item['project_id'];?>" title=""><i class="icon-ok"></i> <?php echo string_get_word('Close Project');?></a></li>
										<li><a href="#" rel="<?php echo (int)$_item['project_id'];?>" title="" class="delete"><i class="icon-trash"></i> <?php echo string_get_word('Delete');?></a></li>
																			
									</ul>
								</div>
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
							<td class="link pointer <?php echo $_class;?>" id="" style="padding-left:30px !important;"><?php echo $_item_2['release_name'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item_2['project_name'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item_2['model_name'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item_2['tier_name'];?></td>
							<td class="link pointer <?php echo $_class;?> center" id=""><?php echo date("Y-m-d", strtotime($_item_2['date_added']));?></td>
							<td class="center <?php echo $_class;?>" id="">															
								<div class='pull-right' style='width: 100%;'>
								<div class="btn-group pull-right row-fluid">
									<a href="<?php echo http_get_link('projects',array('do'=>'userAccess','id'=>$_item_2['project_id']));?>" class="btn btn-primary btn-small span9"><i class="icon-user icon-white"></i> <?php echo string_get_word('User Access');?></a>
									<a href="#" data-toggle="dropdown" class="btn btn-primary btn-small dropdown-toggle btn-fluid"><span class="caret"></span></a>
									<ul class="dropdown-menu">
										<li><a href="<?php echo http_get_link('projects',array('do'=>'userAccess','id'=>$_item_2['project_id']));?>" id="" class="access" title=""><i class="icon-user"></i> <?php echo string_get_word('User Access');?></a></li>										
										<?php 
											if ($_item_2['status']=='OPEN' OR $_item_2['status']=='BACKFILL') {
												$disable_btn = 'btn-disabled';
											}
											else {
												$disable_btn = '';
											}
										?>
										<li class="<?php echo $disable_btn;?>"><a href="#" id="" class="reopen" rel="<?php echo (int)$_item_2['project_id'];?>" title=""><i class="icon-play-circle"></i> <?php echo string_get_word('Re-Open Project');?></a></li>
										<li class="<?php echo $disable_btn;?>"><a href="#" id="" class="reopen_draft" rel="<?php echo (int)$_item_2['project_id'];?>" title=""><i class="icon-play-circle"></i> <?php echo string_get_word('Re-Open Project (Draft)');?></a></li>
										<li class="<?php echo $disable_btn;?>"><a href="#" id="" class="reopen_backfill" rel="<?php echo (int)$_item_2['project_id'];?>" title=""><i class="icon-wrench"></i> <?php echo string_get_word('Re-Open Project in Backfill Status');?></a></li>
										<li class="<?php echo $disable_btn;?>"><a href="#" id="" class="reopen_backfill_draft" rel="<?php echo (int)$_item_2['project_id'];?>" title=""><i class="icon-wrench"></i> <?php echo string_get_word('Re-Open Project in Backfill Status (Draft)');?></a></li>
										<li class="<?php echo ($disable_btn==''?'btn-disabled':'');?>"><a href="#" id="" class="close_project" rel="<?php echo (int)$_item_2['project_id'];?>" title=""><i class="icon-ok"></i> <?php echo string_get_word('Close Project');?></a></li>
										<li><a href="#" rel="<?php echo (int)$_item_2['project_id'];?>" title="" class="delete"><i class="icon-trash"></i> <?php echo string_get_word('Delete');?></a></li>
																			
									</ul>
								</div>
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
							<td class="link pointer even center bold" colspan="10"><?php echo string_get_word('Click on the "Add New Project" button above to create a new Project Charter');?></td>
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
				/*re-open project*/
				$('a.reopen').click(function(e) {
					e.preventDefault();
					var _parent_class = $(this).parent().attr('class');
					if (_parent_class=='btn-disabled') {
						bootbox.alert("<?php echo string_get_word('<h2>Re-open Project</h2>This project is already OPEN.');?>");
					}
					else {
						var _access_btn = $(this).attr('rel');
						window.location.href = "<?php echo http_get_link('projects',array('do'=>'reopen','token'=>$_SESSION['csrf_token']));?>&id="+_access_btn;
					}
				});
				/*re-open (draft) project*/
				$('a.reopen_draft').click(function(e) {
					e.preventDefault();
					var _parent_class = $(this).parent().attr('class');
					if (_parent_class=='btn-disabled') {
						bootbox.alert("<?php echo string_get_word('<h2>Re-open (Draft) Project</h2>This project is already OPEN.');?>");
					}
					else {
						var _access_btn = $(this).attr('rel');
						window.location.href = "<?php echo http_get_link('projects',array('do'=>'reopen_draft','token'=>$_SESSION['csrf_token']));?>&id="+_access_btn;
					}
				});
				/*re-open project in backfill status*/
				$('a.reopen_backfill').click(function(e) {
					e.preventDefault();
					var _parent_class = $(this).parent().attr('class');
					if (_parent_class=='btn-disabled') {
						bootbox.alert("<?php echo string_get_word('<h2>Re-open Project in Backfill Status</h2>This project is already OPEN.');?>");
					}
					else {
						var _access_btn = $(this).attr('rel');
						window.location.href = "<?php echo http_get_link('projects',array('do'=>'reopen_backfill','token'=>$_SESSION['csrf_token']));?>&id="+_access_btn;
					}
				});
				/*re-open project in backfill status (draft)*/
				$('a.reopen_backfill_draft').click(function(e) {
					e.preventDefault();
					var _parent_class = $(this).parent().attr('class');
					if (_parent_class=='btn-disabled') {
						bootbox.alert("<?php echo string_get_word('<h2>Re-open Project in Backfill Status (Draft)</h2>This project is already OPEN.');?>");
					}
					else {
						var _access_btn = $(this).attr('rel');
						window.location.href = "<?php echo http_get_link('projects',array('do'=>'reopen_backfill_draft','token'=>$_SESSION['csrf_token']));?>&id="+_access_btn;
					}
				});
				/*close project*/
				$('a.close_project').click(function(e) {
					e.preventDefault();
					var _parent_class = $(this).parent().attr('class');
					if (_parent_class=='btn-disabled') {
						bootbox.alert("<?php echo string_get_word('<h2>Close Project</h2>This project is already CLOSED.');?>");
					}
					else {
						var _access_btn = $(this).attr('rel');
						window.location.href = "<?php echo http_get_link('projects',array('do'=>'close_project','token'=>$_SESSION['csrf_token']));?>&id="+_access_btn;
					}
				});
				/**/
				$('a.delete').click(function(e) {
					e.preventDefault();
					var _del_btn = $(this).attr('rel');
					bootbox.confirm("<?php echo string_get_word('<h2>Delete Project</h2>Are you sure you want to delete this project?');?>", "<?php echo string_get_word('Cancel');?>", "<?php echo string_get_word('Yes, I am sure');?>", function(result) {
						if( result )
						{
							$('#<?php echo _Q_VAR_ID;?>').val( _del_btn );
							$('#<?php echo _Q_VAR_ACTION;?>').val( '<?php echo _Q_ACT_DEL;?>' );
							$('#form-results').submit();
						}else{
						}
					});
				});
				/*Delete one or more selected projects*/
				$('.action-mass-delete').click(function(e) {
					e.preventDefault();
					var _del_btn = $(this).attr('rel');
					bootbox.confirm("<?php echo string_get_word('<h2>Delete Project</h2>Are you sure you want to delete the selected projects?');?>", "<?php echo string_get_word('Cancel');?>", "<?php echo string_get_word('Yes, I am sure');?>", function(result) {
						if( result )
						{
							$('#<?php echo _Q_VAR_ACTION;?>').val( '<?php echo _Q_ACT_DEL;?>' );
							$('#<?php echo _Q_VAR_TASK;?>').val( 'mass-delete' );
							$('#form-results').submit();
						}else{
						}
					});		
				});	
				/**/
				$('#sel-all-trigger').click(function() {
					var status = $(this).attr('checked');
					if (status == undefined) {
						status = false;
					}
					$('input:checkbox.sel-all').attr('checked',status);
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
					content: 'Add and delete projects.',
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
					content: 'Actions available for the project. Common action are "Edit", "Delete", "User Access", among others (more available in future).<br /><strong>Note:</strong> Some options might not be available depending on the project status.',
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
			})
			function handleSearch() {
				const searchValue = $("#search").val();
				const searchRegex = /^[a-zA-Z0-9 ]*$/;
				if(!searchRegex.test(searchValue)) {
					$("#search").val("");
					alert("Invalid search string. Only alphanumeric characters and spaces are allowed.");
					return;
				}

				$("#searchForm").submit();
			}
			function handleFilter() {
				const filterValue = +$("#filter-vendor").val();
				const filterRegex = /^[0-9]*$/;
				if(!filterRegex.test(filterValue)) {
					$("#filter-group").val("0");
					alert("Invalid vendor ID. Only integers values are allowed.");
					return;
				}

				$("#filterForm").submit();
			}
			</script>	
			<!-- QUICK TUTORIAL ENDS -->