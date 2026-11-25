<?php
/**
* @version $Id: template.users.php 
* @package 
* @subpackage	Templates
*/
global $preferences;
global $total_projects, $total_users, $total_vendors, $total_status_update,$data_users_groups;
global $system_tables, $app_version;
#
template_javascript_load( array( _JS_FILE_JQUERY_QTIPS ) );
template_css_load( array( 'jquery.qtip.min.css' ),_JS_FILE_JQUERY_QTIPS );
template_load( 'header' );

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
					<li><a href="<?php echo http_get_link('index',array('do'=>'main'));?>"><?php echo string_get_word('Home');?></a></li>
				</ul>				
				
			</div>
			<div class="row">				
				<!--buttons and pagination goes here -->
			</div>
			<!-- dashboard -->		
			
			<div class="row-fluid">
				<div class="span12">
					<legend ><span id='tutorial-summary'><?php echo string_get_word('Online Suite - Summary');?></span></legend>
					<table class="table table-bordered">
						<tr>
							<th width='15%'><a href="<?php echo http_get_link('users',array('do'=>'main'));?>" class='btn btn-block' id='tutorial-users-btn'><?php echo string_get_word('Users');?></a></th>
							<td>
								<legend class='small'><span id='tutorial-account-status'><?php echo string_get_word('Account Status');?></legend>
								<div class="row-fluid">
									<div class="span2">
											<span class='activeLabel' ><?php echo string_get_word('Active');?></span>: <?php echo $total_users['active'];?>
									</div>	
									<div class="span2">
											<span class='inactiveLabel' ><?php echo string_get_word('Inactive');?></span>: <?php echo $total_users['inactive'];?>
									</div>	
									<div class="span2">
											<?php echo string_get_word('Admin');?>: <?php echo $total_users['admin'];?>
									</div>	
								</div>
								<legend class='small'><span id='tutorial-module-access'><?php echo string_get_word('Module Access');?></legend>
								<div class="row-fluid">
									<div class="span2">
											<?php echo string_get_word('Project Charter');?>: <?php echo $total_users['pc'];?>
									</div>	
									<div class="span2">
											<?php echo string_get_word('TRP');?>: <?php echo $total_users['trp'];?>
									</div>
									<div class="span2">
											<?php echo string_get_word('Issue Tracker');?>: <?php echo $total_users['dit'];?>
									</div>									
									<div class="span2">
											<?php echo string_get_word('As-Built');?>: <?php echo $total_users['ab'];?>
									</div>
								</div>
							</td>
						</tr>
						<tr>
							<th width='15%'><a href="<?php echo http_get_link('users',array('do'=>'groups'));?>" class='btn btn-block' id='tutorial-users-btn'>User Groups</a></th>
							<td>
								<legend class='small'><span id='tutorial-account-status'>Groups</legend>
								<div class="row-fluid">
									<div class="span2">
											<span class='activeLabel' >Active</span>: <?php echo $data_users_groups['active_count'];?>
									</div>	
									<div class="span2">
											<span class='inactiveLabel' >Inactive</span>: <?php echo $data_users_groups['inactive_count'];?>
									</div>	
							
								</div>
							</td>
						</tr>
						<tr>
							<th><a href="<?php echo http_get_link('vendors',array('do'=>'main'));?>" id='tutorial-vendors-btn' class='btn btn-block'>Vendors</a></th>
							<td>
								<legend class='small'><span id='tutorial-vendors'><?php echo string_get_word('Vendors');?></legend>
								<div class="row-fluid">
									<div class="span2">
											<span class='activeLabel' >Enabled</span>: <?php echo $total_vendors['enabled'];?>
									</div>	
									<div class="span2">
											<span class='inactiveLabel' >Disabled</span>: <?php echo $total_vendors['disabled'];?>
									</div>
								</div>
							</td>
						</tr>						
						<tr>
							<th><a href="<?php echo http_get_link('projects',array('do'=>'main'));?>" id='tutorial-project-charter-btn' class='btn btn-block'>Project Charter</a></th>
							<td>
								<legend class='small'><span id='tutorial-projects'><?php echo string_get_word('Projects');?></legend>
								<div class="row-fluid">
									<div class="span2">
											<span class='activeLabel' >OPEN</span>: <?php echo $total_projects['open'];?> <span class="badge">MRs: <?php echo $total_projects['open_mr'];?></span>
									</div>	
									<div class="span2">
											<span class='inactiveLabel' >CLOSED</span>: <?php echo $total_projects['closed'];?> <span class="badge">MRs: <?php echo $total_projects['closed_mr'];?></span>
									</div>
									<div class="span2">
											<span class='inactiveLabel' style="color: #000;" >BACKFILL</span>: <?php echo $total_projects['backfill'];?> <span class="badge">MRs: <?php echo $total_projects['backfill_mr'];?></span>
									</div>
									<div class="span2">
											Disabled: <?php echo $total_projects['disabled'];?>
									</div>
								</div>
							</td>
						</tr>
						<tr>
							<th style="text-align: center;"><?php echo string_get_word("System Tables");?></th>
							<td>
								<legend class='small'><span id='tutorial-projects'><a href="<?php echo http_get_link('index',array('do'=>'categories_items'));?>" id='tutorial-project-charter-btn' class='btn'><?php echo string_get_word('Category Items');?></a></legend>
								<div class="row-fluid">
									<div class="span2">
										<span class='activeLabel' ><?php echo string_get_word("Enabled");?></span>: <?php echo $system_tables['categories_items']['enabled'];?>
									</div>	
									<div class="span2">
										<span class='inactiveLabel' ><?php echo string_get_word("Disabled");?></span>: <?php echo $system_tables['categories_items']['disabled'];?>
									</div>
								</div>
							</td>
						</tr>
						<tr>
							<th style="text-align: center;"><?php echo string_get_word("Application Settings");?></th>
							<td>
								<legend class='small'><?php echo string_get_word('Application Version');?></legend>
								<form method="post" action="<?php echo http_get_link('index', array('do' => 'save_app_version'));?>">
									<input type="hidden" name="<?php echo _Q_VAR_MODULE;?>" value="index" />
									<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
									<div class="input-append">
										<input type="text" name="app_version" value="<?php echo htmlspecialchars($app_version, ENT_QUOTES, 'UTF-8');?>" maxlength="30" style="width:120px;" placeholder="e.g. 1.0.0" />
										<button type="submit" class="btn btn-primary"><?php echo string_get_word('Update');?></button>
									</div>
								</form>
							</td>
						</tr>
					</table>
				</div>
			</div>
			<!-- dashboard end -->
					
			<?php template_load( 'footer' ); ?>
			<script type="text/javascript">
			$(document).ready(function(){
				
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
					target: $('#tutorial-summary'), 
					title: 'Online Suite Summary', 
					content: 'This page will summarize basic information of each module.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-account-status'),
					title: 'Account Status',
					content: 'Shows total number of accounts in each type of status and permission.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-module-access'), 
					title: 'Module Access', 
					content: 'Shows total number of accounts having access to each module.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-vendors'), 
					title: 'Vendors', 
					content: 'Shows total number of vendors in each type of status.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},				
				{ 
					target: $('#tutorial-projects'), 
					title: 'Projects', 
					content: 'Shows total number of projects in each type of status.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-users-btn'), 
					title: 'Users', 
					content: 'This button will bring you to view all User accounts.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-vendors-btn'), 
					title: 'Vendors', 
					content: 'This button will bring you to view all Vendors.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},				
				{ 
					target: $('#tutorial-project-charter-btn'), 
					title: 'Project Charter', 
					content: 'This button will bring you to view all existing projects.',
					my: 'left center',
					at: 'right center',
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
			</script>	
			<!-- QUICK TUTORIAL ENDS -->