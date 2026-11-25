<?php
/**
* @version $Id: template.charters.access.php 303 2017-09-28 21:05:22Z x119808 $
* @package 
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $data_project, $data_users,$data_users_stakeholders;
#
template_javascript_load( array( _JS_FILE_JQUERY_QTIPS ) );
template_css_load( array( 'jquery.qtip.min.css' ),_JS_FILE_JQUERY_QTIPS );
template_load( 'header' );
$_is_latest = is_latest_mr((int)$data_project['project_id']);
#Some variables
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
					<li><?php echo $data_project['project_name'];?> <span class="divider">/</span> </li>
					<li><?php echo string_get_word('Users Access');?> </li>
				</ul>
			<form name="form-results" id="form-results" action="<?php echo http_get_link('charters',array('do'=>'access_save'));?>" method="post">				
			<?php echo html_input_hiddens( $hiddens );?>
			<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
			<header id="overview" class="">
				<?php if($_is_latest){?>
					<h1><?php echo string_get_word('Add users to this project');?></h1>
					<p class="lead"><?php echo string_get_word('Grant access to multiple users for this project. They will be able to access the project and make any changes based on their access level.');?></p>
				<?php }else{?>
						<p class="alert alert-danger lead"><?php echo string_get_word('user_access_not_latest');?></p>
				<?php }?>
			</header>
			<?php if($_is_latest){?>
				<div class="row-fluid">
					<div class="subnav" id="fixed-buttons">
						<div class="">
							<button class="btn btn-primary" name="button-save" id="tutorial-save" type="submit" value="save" ><i class="icon-edit icon-white"></i> <?php echo string_get_word('Save');?> </button>
						</div>
					</div>
				</div>
				<?php }?>
			<div class="clear"><br /></div>
			<div class="row-fluid">
				<?php 
				/**
				* If we have project we show the summary					
				*/
				if( count($data_users) > 0 ){
				$_x = 1;
				foreach( $data_users as $_id => $_item )
				{					
				/**/
				$_tutorial_active = ( $_x == 3 ) ? true : false;
				?>
				<!-- START TABLE -->
				<?php if( $_last_cat != $_item['group_name'] ){
					if( $_x>1 )
					{
				?>
					</tbody>
					</table>
				<?
					}
					$_last_cat = $_item['group_name'];
				?>
				<header id="overview" class="">
					<h3><?php echo $_item['group_name'];?></h3>
				</header>				
				<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed" width="100%">
					<thead>
						<th width="5%" class="center"><input type="checkbox" class="sel-all-trigger" rel="<?php echo (int)$_item['group_id'];?>" <?php echo (!$_is_latest)? "disabled" : ""?>/></th>
						<th width="25%" class=""><?php echo string_get_word('Full Name');?></th>						
						<th width="25%" class="" id="<?php echo ( (( $_x == 1 )) ? app_get_tutorial_link( 'tutorial-list' ) : ''	);?>"><?php echo string_get_word('Email');?></th>												
						<th width="20%" class=""><?php echo string_get_word('Company');?></th>						
					</thead>
					<tbody id="content-grid" name="content-grid">
				<?}#End if condition for creating a new table?>
						<tr class="info-details" rel="">
							<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['user_id'];?>" class="sel-all-<?php echo (int)$_item['group_id'];?>" value="<?php echo $_item['user_id'];?>"<?php echo ( (in_array( (int)$_item['user_id'], $data_users_stakeholders) ) ? ' checked ' : ''); echo (!$_is_latest)? "disabled" : ""?>/></td>							
							<td class="link <?php echo $_class;?>" id="<?php echo ( ($_tutorial_active) ? app_get_tutorial_link( 'tutorial-select' ) : ''	);?>"><?php echo $_item['fullname'];?></td>
							<td class="link <?php echo $_class;?>" id=""><?php echo $_item['email'];?></td>
							<td class="link <?php echo $_class;?>" id=""><?php echo $_item['company'];?></td>
						</tr>
					<?php
					$_x++;
					}#End For ecah project
					}else{					
					?>
					<tr class="info-details" rel="">
						<td class="even center bold" colspan="10"><?php echo string_get_word('Sorry, there are no users to display.');?></td>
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
			</form>	
			<?php template_load( 'footer' ); ?>
			<script type="text/javascript">
			$(document).ready(function(){
				/**/
				$('.sel-all-trigger').click(function() {
					var status = $(this).attr('checked');
					if (status == undefined) {
						status = false;
					}
					$('input:checkbox.sel-all-' + $(this).attr('rel') ).attr('checked',status);
				});
			});
			//FIXED BUTTONS 
			// grab the initial top offset of the navigation
			var sticky_navigation_offset_top = $('#fixed-buttons').offset().top;     
			// our function that decides weather the navigation bar should have "fixed" css position or not.
			var sticky_navigation = function(){
				var scroll_top = $(window).scrollTop(); // our current vertical position from the top         
				// if we've scrolled more than the navigation, change its position to fixed to stick to top,
				// otherwise change it back to relative
				if (scroll_top > sticky_navigation_offset_top) {
					$('#fixed-buttons').addClass('subnav-fixed');
				} else {
					$('#fixed-buttons').removeClass('subnav-fixed');
				}  
			};     
			// run our function on load
			sticky_navigation();     
			// and run it again every time you scroll
			$(window).scroll(function() {
					 sticky_navigation();
			});			
			</script>
			<!-- FIXED BUTTONS -->			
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
					target: $('#tutorial-save'), 
					title: 'Add user to project', 
					content: 'Once you have selected all the users you would like to add to this project click on the "<b>Save</b>" button.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-select'),
					title: 'Select the users',
					content: 'Click on these checkboxes to select the users that will be added to the exception list to be able to access this project.',
					my: 'left center',
					at: 'left center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-list'),
					title: 'List of users',
					content: 'This list displays the users that can be added to this project.<br />The list is filtered by <strong>Tier</strong> and <strong>Vendor</strong>.',
					my: 'bottom center',
					at: 'top center',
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