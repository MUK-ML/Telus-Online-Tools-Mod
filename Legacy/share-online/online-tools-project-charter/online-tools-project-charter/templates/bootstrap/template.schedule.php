<?php
/**
* @version $Id: template.index.php 87 2013-12-19 16:27:40Z x119808 $
* @package 
* @subpackage	Templates
* @author	Iris Wu
*/
global $Session,$DB,$hiddens,$pagination,$message,$preferences;
global $data_WOs,$data_labs;

$WO_managers = explode(",",config_load('WO_request_recipients_user_id'));
//debug_screen($data_WOs);
#
template_javascript_load( array( _JS_FILE_JQUERY_QTIPS ) );
template_css_load( array( 'jquery.qtip.min.css' ),_JS_FILE_JQUERY_QTIPS );
template_load( 'header' );
#Some variables
$_f_cols 		= $parent->_f_columns;
$_f_default = (int)$parent->_f_default;	
$_f_order 	= $parent->_f_order;
$_extra_url = array();
$_selected_wo = http_get_var('filter-wo');
$_selected_vendor = http_get_var('filter-lab');
$_search_term = http_get_var('search-wo_id');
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
					<li><a href="<?php echo http_get_link('index',array('do'=>'main'))?>"><?php echo string_get_word('Home');?></a> <span class="divider">/</span></li>	
					<li><?php echo string_get_word('Management');?> <span class="divider">/</span></li>				
					<li><?php echo string_get_word('Work Order Management');?></li>						
				</ul>		
	
				<!-- FILTERS -->
				<div class="">
					<div class="span6">
						<form id="form-filter" class="form-inline" name="form-filter" action="<?php echo http_get_link('schedule',array('do'=>'main'));?>" method="post">
							<input type="hidden" name="filter" id="filter" value="true" />
							<input type="hidden" name="filter-wo" id="filter-wo" value="<?php echo $hiddens['filter-wo'];?>" />
							<input type="hidden" name="page" id="page" value="" />
							<input type="hidden" name="search-string" id="search-string" value="<?php echo $hiddens['search-string'];?>" />
							

							<div class="input-prepend input-append">
									<span class="add-on">WO Status</span>
									<select class="input-medium" name="filter-wo" id="filter-wo">
										<option value="all" <?php echo ($_selected_wo=='all'?'selected':'');?>><?php echo string_get_word('All');?></option>
										<option value="not_started" <?php echo ($_selected_wo=='not_started'?'selected':'');?>><?php echo string_get_word('Not Started');?></option>
										<option value="in_progress" <?php echo ($_selected_wo=='in_progress'?'selected':'');?>><?php echo string_get_word('In Progress');?></option>
										<option value="completed" <?php echo ($_selected_wo=='completed'?'selected':'');?>><?php echo string_get_word('Completed');?></option>
										<option value="no_invoice" <?php echo ($_selected_wo=='no_invoice'?'selected':'');?>><?php echo string_get_word('No Invoice Price');?></option>
									</select>

									<span class="add-on">Lab</span>
									<select class="input-medium" name="filter-lab" id="filter-lab">
										<option value="all" <?php echo ($_selected_vendor=='all'?'selected':'');?>><?php echo string_get_word('All');?></option>
									<?php
										foreach($data_labs AS $_lab_id => $_lab_data) { 
											if ($_lab_data['enabled']==1) { ?>										
											<option value="<?php echo $_lab_data['acronym']?>" <?php echo ($_selected_vendor==$_lab_data['acronym']?'selected':'');?>><?php echo $_lab_data['name']?></option>
										<?php } 
										}?>
									</select>
									
								</div>
									
									<button type="button" class="btn btn-info" id="tutorial-filter" onclick="handleFormValidation('form-filter')"><?php echo string_get_word('Filter');?></button>
							</div>
						</form>						
					</div>
										
					<!-- SEARCH BOX -->
					<div class="span6">
						<form id="form-search" class="form-search" action="<?php echo http_get_link('schedule',array('do'=>'main'));?>" method="post">				
							<div class="controls pull-right">
								<div class="input-prepend input-append">
									<span class="add-on" >WO#</span><input value="<?php echo $_search_term;?>" type="text" class="input-medium search-query" id="search-wo_id" name="search-wo_id" placeholder="<?php echo string_get_word('Full or partial WO#');?>">
									
									<button type="button" class="btn btn-info" onclick="handleFormValidation('form-search')"><?php echo string_get_word('Search');?></button>
								</div>
							</div>	
						</form>
					</div>
					<!-- SEARCH BOX END -->
				</div>
				<!-- END FILTERS -->
			</div>
	
			<!-- WO LIST BUTTONS AND PAGINATION -->
			<div class="row">				
				<div class="span6" style="padding-top:18px;">
					
					<div class="btn-group" style='display: inline-block;'>
						<!-- BULK ACTION BUTTONS -->
						<a id='tutorial-add-new-wo' href="<?php echo http_get_link('schedule',array('do'=>'add_custom_WO'));?>" class="btn btn-primary"><i class="icon-plus icon-white"></i> <?php echo string_get_word('Add New WO');?></a>
					</div>
					<div class="btn-group" style='display: inline-block;'>
						<!-- GENERATE REPORT BUTTON -->
						<a id='tutorial-generate-raw-data' href="<?php echo http_get_link('schedule',array('do'=>'wo_report'));?>" class="btn btn-info">
							WO Data (3 Years)
						</a>
					</div>	
				</div>	

				<!-- PAGINATION -->
				<div class="pull-right"><?php bootstrap_html_pagination( $pagination );?></div>
			</div>
			<!-- WO LIST BUTTONS AND PAGINATION END -->
			<div class="row-fluid">
				<form name="form-results" id="form-results" action="<?php echo http_get_link('schedule',array());?>" method="post">
				<input type="hidden" name="<?php echo _Q_VAR_MODULE;?>" id="<?php echo _Q_VAR_MODULE;?>" value="schedule" />
				<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="<?php echo _Q_ACT_BATCH;?>" />
				<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />
				<input type="hidden" name="<?php echo _Q_VAR_ID;?>" id="<?php echo _Q_VAR_ID;?>" value="0" />	
				<input type="hidden" name="parent_id" id="parent_id" value="0" />	
				<!-- STARTS TABLE -->
				<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
					<thead>
						<th width="2%" class="center"><input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" /></th>
						<th id='tutorial-wo-id' width="15%" class="">WO#</th>
						<th id='tutorial-vendor' width="" class="">Vendor</th>
						<th id='tutorial-project-name' width="" class="">Project Name</th>
						<th id='tutorial-start-date' width="7%" class="" >Start Date</th>
						<th width="7%" class="">End Date</th>
						<th id='tutorial-device-lead' width="7%" class="">Lab Lead</th>
						<th id='tutorial-iteration' width="7%" class="">Iteration</th>
						<?php if( $preferences['access']['trp_price_list'] ){ ?>
						<th width="5%" class="">Price</th>
						<th width="5%" class="">Invoice Price</th>
						<th id='tutorial-invoice_month' width="5%" class="">Invoice Month</th>
						<?php } ?>
						<th id='tutorial-actions' width="" style='width: 150px;' class="center"><a href="#"><?php echo string_get_word('Actions');?></a></th>
					</thead>
					<tbody id="content-grid" name="content-grid">
					<?php 
					/**
					* If we have project we show the summary					
					*/
					if( count((array)$data_WOs) > 0 ){
					$_x=1;
					foreach( $data_WOs as $_id => $_item )
					{					
					/**/
					$_tutorial_active = ( $_x == 3 ) ? true : false;
					/**/
					?>
						<tr class="info-details" rel="<?php echo http_get_link('schedule',array('do'=>'edit','id'=>$_item['project_id']));?>">
							<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['project_id'];?>" class="sel-all" value="<?php echo $_id;?>" /></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php 
								if ($_item['WO_id'] != '' AND $_item['WO_status']==2) {
									?><div class="label label-success" style='display: inline-block;width: 180px;text-align: center;'>Approved: <?php echo $_item['WO_id'];?></div><?
								}
								elseif ($_item['WO_id'] != '' AND $_item['WO_status']==0) {
									?><div class="label label-default" style='display: inline-block;width: 180px;text-align: center;'>Cancelled: <?php echo $_item['WO_id'];?></div><?
								}
								else {
									?><div class="label label-warning" style='display: inline-block;width: 180px;text-align: center;'>Pending</div><?
								}
							?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['vendor_name'];?></td>
							<td class="link pointer <?php echo $_class;?>" id="">
							<?php 
								if ((int)$_item['project_id']==-1) {
									$_project_name = "Other: ".$_item['custom_project_name'];
								}
								elseif ((int)$_item['project_id']==-2) {
									$_project_name = string_get_word("Project Coordination");
								}
								elseif ((int)$_item['project_id']==-3) {
									$_project_name = string_get_word("Device Post Launch Support");
								}
								elseif ((int)$_item['project_id']==-4) {
									$_project_name = string_get_word("Device Realization Support");
								}
								elseif ((int)$_item['project_id']==-5) {
									$_project_name = string_get_word("On-Site Testing");
								}
								else {
									$_project_name = $_item['project_name'];
								}
								
								echo $_project_name;
								
							?>
							</td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['start_date'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_item['end_date'];?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo ($_item['device_lead_name']==''?$_item['lab_lead_name']:$_item['device_lead_name']);?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo ($_item['iteration_name']=='Custom Work Order'?'':$_item['release_name'].' ').$_item['iteration_name'];?></td>
							<?php if( $preferences['access']['trp_price_list'] ){ ?>
							<td class="link pointer <?php echo $_class;?>" id="">$<?php echo ($_item['WO_status']==2?$_item['WO_approved_price']:$_item['scope_price']['total']);?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo ($_item['invoice_price']!=''?'$'.$_item['invoice_price']:'');?></td>
							<td class="link pointer <?php echo $_class;?>" id=""><?php echo ($_item['invoice_year']!=''?$_item['invoice_year'].'-'.sprintf("%02s", $_item['invoice_month']):'');?></td>
							<?php } ?>
							<td class="center <?php echo $_class;?>" id="<?php echo ( ($_tutorial_active) ? app_get_tutorial_link( 'tutorial-actions' ) : ''	);?>">								
								<div class="btn-group pull-right">
									<?php if ($_item['iteration_name'] != 'Custom Work Order') {?>
										<a href="<?php echo http_get_link('schedule',array('do'=>'edit','id'=>$_item['project_id'],'return_page'=>'wo_manager'));?>" class="btn btn-primary btn-small"><i class="icon-calendar icon-white"></i>  <?php echo string_get_word('View WO');?></a>
									<?php } else { ?>
										<a href="<?php echo http_get_link('schedule',array('do'=>'edit_custom_WO','id'=>$_item['item_id']));?>" class="btn btn-primary btn-small"><i class="icon-calendar icon-white"></i>  <?php echo string_get_word('View WO');?></a>
									<?php } ?>
									<a href="#" data-toggle="dropdown" class="btn btn-primary btn-small dropdown-toggle"><span class="caret"></span></a>
									<ul class="dropdown-menu">
										<?php if ($_item['project_id'] != -1) {?>
											<li><a href="<?php echo http_get_link('charters',array('do'=>'view','id'=>$_item['project_id'],'return_page'=>'wo_manager'));?>" class=""><i class="icon-eye-open"></i>  <?php echo string_get_word('View Project');?></a></li>
										<?php } ?>
										
										<?php if ($_item['WO_status'] == 1 AND (in_array($Session->user['U_USER_ID'],$WO_managers))) {?>
											<li><a href="<?php echo http_get_link('schedule',array('do'=>'approveWO','id'=>$_item['project_id'],'task'=>$_item['field_id'],'return_page'=>'wo_manager'));?>" id="" class="" rel="" title=""><i class="icon-edit"></i> <?php echo string_get_word('Approve WO');?></a></li>
										<?php } ?>
										
										<?php if ($preferences['access']['trp_price_list']) {?>
											<li><a href="#" id="<?php echo $_item['WO_id'];?>" class="edit_invoice_price" rel="" title=""><i class="icon-edit"></i> <?php echo string_get_word('Edit Invoice Price');?></a></li>
										<?php } ?>
									</ul>
								</div>
							</td>
						</tr>											
					<?php 
							$_x++;
						}#End For ecah project
						}else{					
						?>
						<tr class="info-details" rel="">
							<td class="even center bold" colspan="15"><?php echo string_get_word('Sorry, there are no work orders to display.');?></td>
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
				var invoicePrice;
				var invoiceDate;
				
				$('.edit_invoice_price').click(function() {
					var wo_id = $(this).attr('id');
					
					getInvoicePrice(wo_id,'');
				});
				
				
				function getInvoicePrice(wo_id,alertMsg) {
					var promptTxt = "Please provide an invoice price for WO#: "+wo_id+'<br/><i>Example: 123.45</i>';
					if (alertMsg != '') {
						promptTxt += '<div class="alert alert-error">'+alertMsg+'</div>';
					}
					bootbox.prompt(promptTxt, function(result) {
						var cleanResult = $.trim(result).replace(/[^0-9\.]/g,'');
						if (result===null) {
							invoicePrice=null;
						}
						else if (!/^[0-9.]+$/.test(result)) {
							getInvoicePrice(wo_id,'Invalid price.');
						}
						else {
							invoicePrice=cleanResult;
							getInvoiceDate(wo_id,'');
						}
					});
				};
				
				function getInvoiceDate(wo_id,alertMsg) {
					var promptTxt = "What is the year and month for WO#: "+wo_id+"<br/><i>Example: 2014-03</i>";
					if (alertMsg != '') {
						promptTxt += '<div class="alert alert-error">'+alertMsg+'</div>';
					}
					bootbox.prompt(promptTxt, function(result) {
						var cleanResult = $.trim(result).replace(/[^0-9\-]/g,'');
						if (result===null) {
							invoicePrice=null;
							invoiceDate=null;
						}
						else if (cleanResult=='') {
							getInvoiceDate(wo_id,'Please provide Year and Month');
						}						
						else {
							invoiceDate=cleanResult;
							token='<?php echo $_SESSION['csrf_token'];?>';
							if (invoiceDate.match(/^\d{4}-((0[1-9])|(1[0-2]))$/)) {
								window.location='<?php echo http_get_link('schedule',array('do'=>'editInvoice'));?>&WO_id='+wo_id+'&price='+invoicePrice+'&date='+invoiceDate+'&filter-wo=<?php echo $hiddens['filter-wo'];?>&page=<?php echo $hiddens['page'];?>&search=<?php echo $hiddens['search-string'];?>&order=<?php echo $hiddens['order'];?>&token=<?php echo $_SESSION['csrf_token'];?>';
							}
							else {
								getInvoiceDate(wo_id,'Please provide year and month in yyyy-mm format');
							}
						}
					});
				};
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
					title: 'Filter by the WO status', 
					content: 'Select a filter and click on the "<b>Filter</b>" button.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-add-new-wo'),
					title: 'Add New Work Order',
					content: 'Work Order Managers can add a new custom work order.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-generate-raw-data'), 
					title: 'Generate Work Order Raw Data Report', 
					content: 'Click on the "<b>Generate WO Raw Data</b>" button to download data in excel format.',
					my: 'bottom center',
					at: 'top center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-wo-id'), 
					title: 'WO#', 
					content: 'This column display the id and status of the work order',
					my: 'left bottom',
					at: 'right top',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-vendor'), 
					title: 'Project Vendor', 
					content: 'Project vendor will be displayed if the work order is related to a project.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-project-name'), 
					title: 'Project Name', 
					content: 'Project Name will be displayed if the work order is related to a project.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-start-date'), 
					title: 'Start/End Date', 
					content: 'Work order start and end date.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-device-lead'), 
					title: 'Device/Lab Lead', 
					content: 'The External Lab Lead for this work order will be displayed.  If this work order is related to a project, then the project\'s device lead will be displayed.',
					my: 'right center',
					at: 'left center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-iteration'), 
					title: 'Project Iteration', 
					content: 'If this work order is a TRP validation project, then it will display the work order\' iteration name.  If not, then it will be displayed as \"Custom Work Order\"',
					my: 'right center',
					at: 'left center',
					css: 'bootstrap',
				},		
				{ 
					target: $('#tutorial-actions'), 
					title: 'Action buttons', 
					content: 'Appropriate action buttons will be available depending on the status and type of work order.',
					my: 'right center',
					at: 'left center',
					css: 'bootstrap',
				},	
				{ 
					target: $('#tutorial-search'), 
					title: 'Search', 
					content: 'User can search for work orders by: WO#, Vendor, Project Name, Lab Lead, Iteration',
					my: 'right center',
					at: 'left center',
					css: 'bootstrap',
				}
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
			<script src="/pc/javascript/modal.js"></script>
			<script src="/pc/javascript/validations/searchWorkOrderValidator.js"></script>
			<script>
				function handleFormValidation(form) {
					const {isValid, errors} = window.SearchWorkOrderValidator.validate();
					if(!isValid) {
						const errorHtml = `
							<ol>
								${errors.map((error) => `<li>${error}</li>`).join('')}
							</ol>
						`;
						document.getElementById('validation-modal-body').innerHTML = errorHtml;
						openValidationModal();
						return false;
					}
					document.getElementById(form).submit();
				}
			</script>