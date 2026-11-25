<?php
/**
* @version $Id: template.vendors.php 
* @package 
* @subpackage	Templates
* @author	Kenny Wong
*/
global $data_vendors, $_sql_where;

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
					<li><a href="<?php echo http_get_link('vendors',array('do'=>'main'))?>"><?php echo string_get_word('Vendors');?></a> </li>
				</ul>
				<form class="form-search" id="searchForm" action="<?php echo http_get_link('vendors',array('do'=>'main'));?>" method="post">				
					<div class="controls pull-right">
						<div class="input-prepend">
							<span class="add-on" id="tutorial-search"><i class="icon-search"></i></span><input type="text" class="input-medium search-query" id="<?php echo _Q_VAR_SEARCHBOX;?>" name="<?php echo _Q_VAR_SEARCHBOX;?>" placeholder="<?php echo string_get_word('Search term...');?>">
							<button type="button" onclick="handleSearch()" class="btn"><?php echo string_get_word('Search');?></button>
						</div>
					</div>	
				</form>							
			</div>
			<div class="row">				
				<div class="span3" style="padding-top:18px;">
					<div class="btn-group">
						<a href="<?php echo http_get_link('vendors',array('do'=>'form'));?>" class="btn btn-primary"><i class="icon-plus icon-white"></i> <?php echo string_get_word('Add New Vendor');?></a>
						<a href="#" data-toggle="dropdown" class="btn btn-primary dropdown-toggle" id="tutorial-add-new"><span class="caret"></span></a>
						<ul class="dropdown-menu">
							<li><a href="<?php echo http_get_link('vendors',array('do'=>'form'));?>"><i class="icon-plus"></i> <?php echo string_get_word('Add New Vendor');?></a></li>
							<!--<li class="divider"></li>-->
						</ul>
					</div>				
				</div>			
				<div class="pull-right"><?php bootstrap_html_pagination( $pagination );?></div>
			</div>
			<div class="row-fluid">
				<form name="form-results" id="form-results" action="<?php echo http_get_link('vendors',array());?>" method="post">
				<input type="hidden" name="<?php echo _Q_VAR_MODULE;?>" id="<?php echo _Q_VAR_MODULE;?>" value="vendors" />
				<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="<?php echo _Q_ACT_BATCH;?>" />
				<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />
				<input type="hidden" name="<?php echo _Q_VAR_ID;?>" id="<?php echo _Q_VAR_ID;?>" value="0" />	
				<!-- STARTS TABLE -->
				<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
					<thead>
						<th width="3%" class="center"><input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" /></th>
						<th width="70%" class="<?php echo app_order_icon( 1,$_f_cols,$_f_default,$_f_order );?>" id="tutorial-sort"><a href="<?php echo http_order_link( 1,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Vendor Name');?></a></th>
						<th width="12%" class="center"><a href="#"><?php echo string_get_word('Actions');?></a></th>
					</thead>
					<tbody id="content-grid" name="content-grid">
					<?php 
					/**
					* If we have vendors we show the summary					
					*/
					if( is_array($data_vendors) AND count($data_vendors) > 0 ){
					  $_x=1;
  					foreach( $data_vendors as $_id => $_item ) {					
  					/**/
  					$_tutorial_active = ( $_x == 3 ) ? true : false;
    					/**/
    					?>
    						<tr class="info-details <?php echo $_item['enabled']? '':'tr-disabled';?>" rel="<?php echo http_get_link('charters',array('do'=>'main','id'=>$_item['vendor_id']));?>">
    							<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['vendor_id'];?>" class="sel-all" value="<?php echo $_item['vendor_id'];?>" /></td>
    							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['vendor_name'];?></td>
    							<td class="center <?php echo $_class;?>" id="<?php echo ( ($_tutorial_active) ? app_get_tutorial_link( 'tutorial-actions' ) : ''	);?>">								
    								<div class='pull-right' style='width: 90%;'>
    								<div class="btn-group pull-right row-fluid">
    									<a href="<?php echo http_get_link('vendors',array('do'=>'form','id'=>$_item['vendor_id']));?>" class="btn btn-primary btn-small span8"><i class="icon-edit icon-white"></i>Edit</a>
    									<a href="#" data-toggle="dropdown" class="btn btn-primary btn-small dropdown-toggle btn-fluid"><span class="caret"></span></a>
    									<ul class="dropdown-menu">
    										<li><a href="<?php echo http_get_link('vendors',array('do'=>'form','id'=>$_item['vendor_id']));?>" id="" class="" rel="" title=""><i class="icon-edit"></i> <?php echo string_get_word('Edit');?></a></li>
    									</ul>
    								</div>
    								</div>
    							</td>
    						</tr>						
    					<?php $_x++;
  					} #End For each vendor
					} else { ?>
					  <tr class="info-details" rel="">
						<td class="link pointer even center bold" colspan="10"><?php echo string_get_word('Click on the "Add New Vendor" button above to create a new Vendor');?></td>
					  </tr>
					<?php } ?>					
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
					target: $('#tutorial-add-new'),
					title: 'Vendor Options',
					content: 'Add a new vendor.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-headers'), 
					title: 'Order Results', 
					content: 'Click on the header text to sort by column.',
					my: 'bottom center',
					at: 'top center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-search'), 
					title: 'Search for Vendors', 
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
					title: 'Action Buttons', 
					content: 'Actions available for the vendors. The only option right now is "Edit".',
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