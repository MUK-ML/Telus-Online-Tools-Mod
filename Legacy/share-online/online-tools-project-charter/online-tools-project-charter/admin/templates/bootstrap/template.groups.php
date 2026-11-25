<?php
/**
* @version $Id: template.users.php 
* @package 
* @subpackage	Templates
* @author	Alexander Guevara 
*/
global $preferences;
global $data_users_groups;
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
					<li><a href="#"><?php echo string_get_word('Core');?></a> <span class="divider">/</span></li>				
					<li><a href="<?php echo http_get_link('users',array('do'=>'groups'))?>"><?php echo string_get_word('User Groups');?></a> </li>
				</ul>				
				<!-- FILTERS -->
				<div class="">
					<div class="span5">
										
					</div>
					<div class="span7">
						<form class="form-search" id="searchForm" action="<?php echo http_get_link('users',array('do'=>'groups'));?>" method="post">				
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
				<div class="span3" style="padding-top:18px;padding-bottom:20px;">
					<div class="btn-group">
						<a href="<?php echo http_get_link('users',array('do'=>'group_form'));?>" class="btn btn-primary"><i class="icon-plus icon-white"></i> Add New Group</a>
						<a href="#" data-toggle="dropdown" class="btn btn-primary dropdown-toggle" id="tutorial-add-new"><span class="caret"></span></a>
						<ul class="dropdown-menu">
							<li><a href="<?php echo http_get_link('users',array('do'=>'group_form'));?>"><i class="icon-plus"></i> Add New Group</a></li>
							<li><a href="#" id="action-mass-delete"><i class="icon-trash"></i> Delete</a></li>							
							<!--<li class="divider"></li>-->
						</ul>
					</div>				
				</div>			
			</div>
			<div class="row-fluid">
				<form name="form-results" id="form-results" action="<?php echo http_get_link('users',array());?>" method="post">
				<input type="hidden" name="<?php echo _Q_VAR_MODULE;?>" id="<?php echo _Q_VAR_MODULE;?>" value="users" />
				<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="<?php echo _Q_ACT_BATCH;?>" />
				<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />
				<input type="hidden" name="<?php echo _Q_VAR_ID;?>" id="<?php echo _Q_VAR_ID;?>" value="0" />	
				<!-- STARTS TABLE -->
				<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
					<thead>
						<th width="3%" class="center"><input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" /></th>
						<th width="15%" class="">Group Name</th>
						<th width="15%" class="">Users Count</th>
						<th width="15%" class="">Admin Control</th>
						<th width="" class="">Access</th>
						<th width="12%" class="center"><a href="#">Actions</th>
					</thead>
					<tbody id="content-grid" name="content-grid">
					<?php 
					/**
					* If we have user group we show the summary					
					*/
					if( count($data_users_groups['groups']) > 0 ){

						foreach( $data_users_groups['groups'] as $_id => $_item ) {	?>
							<tr class="info-details <?php echo ($_item['active_users']>0)?'':'tr-disabled';?>" rel="<?php echo http_get_link('users',array('do'=>'edit_group','id'=>$_item['group_id']));?>">
								<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['group_id'];?>" class="sel-all" value="<?php echo $_item['group_id'];?>" /></td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['name'];?></td>
								<td class="link pointer <?php echo $_class;?>" id="">
									Active: <span class="badge badge-success"><?php echo $_item['active_users'];?></span>
									Inctive: <span class="badge badge-important"><?php echo $_item['inactive_users'];?></span>
								</td>
								<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['admin_access'];?></td>
								<td class="link pointer <?php echo $_class;?>" id="">
									<ul>
									<?php 
										#list out access types for this group
										if ($_item['preferences']['tabs']['Summary'][1]!='HIDE') {
											echo "<li>Project Charter</li>";
											echo "<ul>";
												if ($_item['preferences']['projects']['show_all']==1) {
													echo "<li>Show All Projects</li>";
												}
												
												if ($_item['preferences']['projects']['add']==1 OR $_item['preferences']['projects']['delete']==1 OR $_item['preferences']['projects']['close']==1) {
													echo "<li>Project Control: ".($_item['preferences']['projects']['add']==1?"Add":"").($_item['preferences']['projects']['delete']==1?", Delete":"").($_item['preferences']['projects']['close']==1?", Close":"")."</li>";
												}
												
												if ($_item['preferences']['projects']['pc_v']==1) {
													echo "<li>PC-V</li>";
												}
												
												if ($_item['preferences']['projects']['schedule_overview']==1) {
													echo "<li>Schedule Overview</li>";
												}
												
												if ($_item['preferences']['projects']['search']==1) {
													echo "<li>Project Data Search</li>";
												}
												
												if ($_item['preferences']['projects']['parser']==1) {
													echo "<li>Standalone Parser</li>";
												}
												
												if ($_item['preferences']['projects']['show_device_family']==1) {
													echo "<li>Device Family</li>";
												}
												
												if ($_item['preferences']['projects']['schedule']==1) {
													echo "<li>Project Schedule</li>";
												}
												
												if ($_item['preferences']['projects']['show_lte_bands_table']==1) {
													echo "<li>Bands Tabs</li>";
												}
											echo "</ul>";
										}	
										
										if ($_item['preferences']['asbuilt']['view']==1) {
											echo "<li>As-Built</li>";
											echo "<ul>";
												if ($_item['preferences']['asbuilt']['reports']==1) {
													echo "<li>Reports</li>";
												}
												
												if ($_item['preferences']['asbuilt']['show_hidden_projects']==1) {
													echo "<li>Show Hidden Projects</li>";
												}
												
												if ($_item['preferences']['asbuilt']['add']==1) {
													echo "<li>Add Projects</li>";
												}
											echo "</ul>";
										}
										
									?>
									</ul>
								</td>
								<td class="center <?php echo $_class;?>" id="">								
									<div class='pull-right' style='width: 90%;'>
									<div class="btn-group pull-right row-fluid">
										<a href="<?php echo http_get_link('users',array('do'=>'group_form','id'=>$_item['group_id']));?>" class="btn btn-primary btn-small span8"><i class="icon-edit icon-white"></i>Edit</a>
										<a href="#" data-toggle="dropdown" class="btn btn-primary btn-small dropdown-toggle btn-fluid"><span class="caret"></span></a>
										<ul class="dropdown-menu">
											<li><a href="<?php echo http_get_link('users',array('do'=>'group_form','id'=>$_item['group_id']));?>" id="" class="" rel="" title=""><i class="icon-edit"></i> <?php echo string_get_word('Edit');?></a></li>
											
											<?php $disable_btn = ($_item['active_users']>0)?'btn-disabled':'';?>
											<li class="<?php echo $disable_btn;?>"><a href="#" rel="<?php echo (int)$_item['group_id'];?>" title="" class="delete"><i class="icon-trash"></i> Delete</a></li>
										</ul>
									</div>
									</div>
								</td>
							</tr>						
						<?php 
						}#End For each users
					}else{ ?>
						<tr class="info-details" rel="">
							<td class="link pointer even center bold" colspan="10"><?php echo string_get_word('Click on the "Add New User Group" button above to create a new User Group');?></td>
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
				/*project access*/
				$('a.projectsAccess').click(function(e) {
					e.preventDefault();
					var _parent_class = $(this).parent().attr('class');
					if (_parent_class=='btn-disabled') {
						bootbox.alert("<?php echo string_get_word('<h2>Project Access</h2>This user has access to all projects by default.');?>");
					}
					else {
						var _access_btn = $(this).attr('rel');
						window.location.href = "<?php echo http_get_link('projects',array('do'=>'projectsAccess'));?>&id="+_access_btn;
					}
				});
				/*delete one project*/
				$('a.delete').click(function(e) {
					e.preventDefault();
					var _parent_class = $(this).parent().attr('class');
					if (_parent_class=='btn-disabled') {
						bootbox.alert("<?php echo string_get_word('<h2>Delete User</h2>This user is an owner or a stakeholder of one or more projects.  Please unlink this user from all projects before deleting.');?>");
					}
					else {
						var _del_btn = $(this).attr('rel');
						bootbox.confirm("<?php echo string_get_word('<h2>Delete User</h2>Are you sure you want to delete this user?');?>", "<?php echo string_get_word('Cancel');?>", "<?php echo string_get_word('Yes, I am sure');?>", function(result) {
							if( result )
							{
								$('#<?php echo _Q_VAR_ID;?>').val( _del_btn );
								$('#<?php echo _Q_VAR_ACTION;?>').val( '<?php echo _Q_ACT_DEL;?>' );
								$('#form-results').submit();
							}else{
							}
						});
					}
				});
				/*Delete one or more selected projects*/
				$('#action-mass-delete').click(function(e) {
					e.preventDefault();
					var _del_btn = $(this).attr('rel');
					bootbox.confirm("<?php echo string_get_word('<h2>Delete User</h2>Are you sure you want to delete the selected user(s)?');?>", "<?php echo string_get_word('Cancel');?>", "<?php echo string_get_word('Yes, I am sure');?>", function(result) {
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
					title: 'Filter the user list', 
					content: 'Select your filters and the click on the "<b>Filter</b>" button.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-add-new'),
					title: 'User Account Options',
					content: 'Add new or delete users.',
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
					title: 'Search for users', 
					content: 'Type your search term and then click on the "<b>Search</b>" button.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-profile'), 
					title: 'Profile Options', 
					content: 'From this menu you will be able to change your password, contact information, log out from your account and send feedback to the administrator.',
					my: 'top right',
					at: 'bottom left',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-actions'), 
					title: 'Action buttons', 
					content: 'Actions available for the user account. Common action are "Edit", "Delete" and "Project Access", among others (available in future).<br /><strong>Note:</strong> Some actions may not be available depending on the user account.',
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
			</script>	
			<!-- QUICK TUTORIAL ENDS -->