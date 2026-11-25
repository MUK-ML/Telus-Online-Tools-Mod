<?php
/**
* @version $Id: template.index.php 87 2013-12-19 16:27:40Z x119808 $
* @package 
* @subpackage	Templates
*/
global $Session,$DB,$hiddens,$pagination,$message,$preferences;
global $data_trp_scope;
global $data_trp_ver,$data_brands_id,$data_brands_string_id,$data_labs,$data_schedule_items,$data_TA_dates_items;

#
template_javascript_load( array( _JS_FILE_JQUERY_QTIPS ) );
template_css_load( array( 'jquery.qtip.min.css' ),_JS_FILE_JQUERY_QTIPS );
template_load( 'header' );
#Some variables
$_f_cols 		= $parent->_f_columns;
$_f_default = (int)$parent->_f_default;	
$_f_order 	= $parent->_f_order;
$_extra_url = array();

#active price list
#we only show the scopes that we would actually use, so Manager can only fill in the ones that they are interested in.
$active_price_lists = app_trp_active_price_list_data();

# price list types
$price_list_types = app_trp_price_list_type_data($active_price_lists);


?>   
			<?php echo html_input_hiddens( $hiddens );?>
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
					<li><?php echo string_get_word('Project Charter');?> <span class="divider">/</span></li>	
					<li><?php echo string_get_word('Schedule Overview');?> </li>		
				</ul>		
			</div>
			
			<div class="row-fluid">
				<ul id="project-tabs" class="nav nav-tabs">
					<li class=""><a href="#tabs-completed" data-toggle="tab" id="tutorial-tabs" rel="RO"><?php echo string_get_word('Completed (Last 30 Days)');?></a></li>
					<li class="active"><a href="#tabs-in_progress" data-toggle="tab" id="tutorial-tabs" rel="RO"><?php echo string_get_word('In-Progress');?></a></li>
					<li class=""><a href="#tabs-up_coming" data-toggle="tab" id="tutorial-tabs" rel="RO"><?php echo string_get_word('Upcoming');?></a></li>
					<li class=""><a href="#tabs-ta_date" data-toggle="tab" id="" rel="RO"><?php echo string_get_word('TA Date (Current Week)');?></a></li>
				</ul>		
				<div class="tab-content">
					<div class="tab-pane active" id="tabs-in_progress" style='padding-bottom: 100px;'>
						<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
							<thead>
								<tr>
									<th id='' style='width: 100px;' class="" ><?php echo string_get_word('Commercial Name');?></th>
									<th id='' style='width: 100px;' class="" ><?php echo string_get_word('Project Name');?></th>
									<th id='' style='width: 80px;' class="" ><?php echo string_get_word('Vendor');?></th>
									<th id='' style='width: 50px;' class="" ><?php echo string_get_word('Stage Phase');?></th>
									<th id='' style='width: 50px;' class="" ><?php echo string_get_word('MR Type');?></th>
									<th width="90px" class="<?php echo app_order_icon( 3,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link_with_action('overview', 3,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Start Date');?></a></th>
									<th width="90px" class="<?php echo app_order_icon( 4,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link_with_action('overview', 4,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('End Date');?></a></th>
									<th width="90px" class="<?php echo app_order_icon( 9,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link_with_action('overview', 9,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('TA Date');?></a></th>
									<th id='' style='width: 40px;' class="" ><?php echo string_get_word('Project Window');?></th>
									<th id='' style='width: 120px;' class="" ><?php echo string_get_word('Device Lead');?></th>
									<th id='' style='' class="" ><?php echo string_get_word('Project Details');?></th>
									<th id='' style='width: 160px' class="" ><?php echo string_get_word('Action');?></th>
								</tr>
							</thead>
							<tbody id="content-grid" name="content-grid">
							<?php
								foreach($data_schedule_items AS $_wo_id => $_wo_data) {
									#only display this row if start_date <= today <= end_date
									$now = strtotime(date("Y-m-d"));
									if (strtotime($_wo_data['start_date']) <= $now AND $now <= strtotime($_wo_data['end_date'])) {
									?>
										<tr>
											<td><?php echo $_wo_data['commercial_name'];?></td>
											<td><?php echo $_wo_data['project_name'];?></td>
											<td><?php echo $_wo_data['vendor_name'];?></td>											
											<td><?php echo ($_wo_data['release_name']==''?"LAUNCH":$_wo_data['release_name']).' '.$_wo_data['iteration_name'];?></td>
											<td><?php echo $_wo_data['release_type'];?></td>
											<td><?php echo $_wo_data['start_date'];?></td>
											<td><?php echo $_wo_data['end_date'];?></td>
											<td><?php
												if (is_array($_wo_data['ta_date'])) {
													$output_ta_date = array();
													foreach($_wo_data['ta_date'] AS $_brand_name => $_date) {
														$output_ta_date[] = $_brand_name.': '.$_date;	
													}
													echo implode("<br/>",$output_ta_date);
												}
												else {
													echo $_wo_data['ta_date'];
												}
											?></td>
											<td><?php
												$project_window = app_project_window($_wo_data['start_date'],$_wo_data['end_date']);
												echo $project_window;
											?></td>
											<td><?php echo $_wo_data['device_lead_name'];?>
											<br/>
											<?php	
												if ($_wo_data['WO_status']==2) {
													?><div class="label label-success" style='display: inline-block;width: 120px;text-align: center;'><?php echo $_wo_data['WO_id'];?></div><?
												}
												elseif ($_wo_data['WO_status']==1) {
													?><div class="label label-warning" style='display: inline-block;width: 120px;text-align: center;'><?php echo string_get_word('Pending');?></div><?
												}
												else {
													?><div class="label label-default" style='display: inline-block;width: 120px;text-align: center;'><?php echo string_get_word('WO: None');?></div><?
												}
											?>
											</td>
											<td style=''><?php echo $_wo_data['project_details'];?></td>
											<td>
												<div class="btn-group pull-left">
													<a href="<?php echo http_get_link('charters',array('do'=>'view','id'=>$_wo_data['project_id']));?>" class="btn btn-primary btn-small"><i class="icon-eye-open icon-white"></i><?php echo string_get_word('View Project');?></a>
													<a href="#" data-toggle="dropdown" class="btn btn-primary btn-small dropdown-toggle"><span class="caret"></span></a>
													<ul class="dropdown-menu">
														<li><a href="<?php echo http_get_link('charters',array('do'=>'view','id'=>$_wo_data['project_id']));?>" id="" class="" rel="" title=""><i class="icon-eye-open"></i> <?php echo string_get_word('View Project');?></a></li>
														<li><a href="<?php echo http_get_link('schedule',array('do'=>'edit','id'=>$_wo_data['project_id']));?>" id="" class="" rel="" title=""><i class="icon-calendar"></i> <?php echo string_get_word('Schedule');?></a></li>
													</ul>
												</div>
											</td>
										</tr>
									<?php
									}
								}
							?>
							</tbody>
						</table>
					</div>
					
					<div class="tab-pane" id="tabs-up_coming" style='padding-bottom: 100px;'>
						<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
							<thead>
								<tr>
									<th id='' style='width: 100px;' class="" ><?php echo string_get_word('Commercial Name');?></th>
									<th id='' style='width: 100px;' class="" ><?php echo string_get_word('Project Name');?></th>
									<th id='' style='width: 80px;' class="" ><?php echo string_get_word('Vendor');?></th>
									<th id='' style='width: 50px;' class="" ><?php echo string_get_word('Stage Phase');?></th>
									<th id='' style='width: 50px;' class="" ><?php echo string_get_word('MR Type');?></th>
									<th width="90px" class="<?php echo app_order_icon( 3,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link_with_action('overview', 3,$_f_cols,$_f_default,$_f_order,array('return_tab'=>'up_coming') );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Start Date');?></a></th>
									<th width="90px" class="<?php echo app_order_icon( 4,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link_with_action('overview', 4,$_f_cols,$_f_default,$_f_order,array('return_tab'=>'up_coming') );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('End Date');?></a></th>
									<th width="90px" class="<?php echo app_order_icon( 9,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link_with_action('overview', 9,$_f_cols,$_f_default,$_f_order,array('return_tab'=>'up_coming') );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('TA Date');?></a></th>
									<th id='' style='width: 40px;' class="" ><?php echo string_get_word('Project Window');?></th>
									<th id='' style='width: 120px;' class="" ><?php echo string_get_word('Device Lead');?></th>
									<th id='' style='' class="" ><?php echo string_get_word('Project Details');?></th>
									<th id='' style='width: 160px' class="" ><?php echo string_get_word('Action');?></th>
								</tr>
							</thead>
							<tbody id="content-grid" name="content-grid">
							<?
								foreach($data_schedule_items AS $_wo_id => $_wo_data) {
									#only display this row if today < start_date
									$now = strtotime(date("Y-m-d"));
									if ($now < strtotime($_wo_data['start_date']) ) {
									?>
										<tr>
											<td><?php echo $_wo_data['commercial_name'];?></td>
											<td><?php echo $_wo_data['project_name'];?></td>
											<td><?php echo $_wo_data['vendor_name'];?></td>											
											<td><?php echo ($_wo_data['release_name']==''?"LAUNCH":$_wo_data['release_name']).' '.$_wo_data['iteration_name'];?></td>
											<td><?php echo $_wo_data['release_type'];?></td>
											<td><?php echo $_wo_data['start_date'];?></td>
											<td><?php echo $_wo_data['end_date'];?></td>
											<td><?php
												if (is_array($_wo_data['ta_date'])) {
													$output_ta_date = array();
													foreach($_wo_data['ta_date'] AS $_brand_name => $_date) {
														$output_ta_date[] = $_brand_name.': '.$_date;	
													}
													echo implode("<br/>",$output_ta_date);
												}
												else {
													echo $_wo_data['ta_date'];
												}
											?></td>
											<td><?php
												$project_window = app_project_window($_wo_data['start_date'],$_wo_data['end_date']);
												echo $project_window;
											?></td>
											<td><?php echo $_wo_data['device_lead_name'];?>
											<br/>
											<?php	
												if ($_wo_data['WO_status']==2) {
													?><div class="label label-success" style='display: inline-block;width: 120px;text-align: center;'><?php echo $_wo_data['WO_id'];?></div><?php
												}
												elseif ($_wo_data['WO_status']==1) {
													?><div class="label label-warning" style='display: inline-block;width: 120px;text-align: center;'><?php echo string_get_word('Pending');?></div><?php
												}
												else {
													?><div class="label label-default" style='display: inline-block;width: 120px;text-align: center;'><?php echo string_get_word('WO: None');?></div><?php
												}
											?>
											</td>
											<td style=''><?php echo $_wo_data['project_details'];?></td>
											<td>
												<div class="btn-group pull-left">
													<a href="<?php echo http_get_link('charters',array('do'=>'view','id'=>$_wo_data['project_id']));?>" class="btn btn-primary btn-small"><i class="icon-eye-open icon-white"></i><?php echo string_get_word('View Project');?></a>
													<a href="#" data-toggle="dropdown" class="btn btn-primary btn-small dropdown-toggle"><span class="caret"></span></a>
													<ul class="dropdown-menu">
														<li><a href="<?php echo http_get_link('charters',array('do'=>'view','id'=>$_wo_data['project_id']));?>" id="" class="" rel="" title=""><i class="icon-eye-open"></i> <?php echo string_get_word('View Project');?></a></li>
														<li><a href="<?php echo http_get_link('schedule',array('do'=>'edit','id'=>$_wo_data['project_id']));?>" id="" class="" rel="" title=""><i class="icon-calendar"></i> <?php echo string_get_word('Schedule');?></a></li>
													</ul>
												</div>
											</td>
										</tr>
									<?php
									}
								}
							?>
							</tbody>
						</table>
					</div>
					
					<div class="tab-pane" id="tabs-completed" style='padding-bottom: 100px;'>
						<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
							<thead>
								<tr>
									<th id='' style='width: 100px;' class="" ><?php echo string_get_word('Commercial Name');?></th>
									<th id='' style='width: 100px;' class="" ><?php echo string_get_word('Project Name');?></th>
									<th id='' style='width: 80px;' class="" ><?php echo string_get_word('Vendor');?></th>
									<th id='' style='width: 50px;' class="" ><?php echo string_get_word('Stage Phase');?></th>
									<th id='' style='width: 50px;' class="" ><?php echo string_get_word('MR Type');?></th>
									<th width="90px" class="<?php echo app_order_icon( 3,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link_with_action('overview', 3,$_f_cols,$_f_default,$_f_order,array('return_tab'=>'completed') );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Start Date');?></a></th>
									<th width="90px" class="<?php echo app_order_icon( 4,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link_with_action('overview', 4,$_f_cols,$_f_default,$_f_order,array('return_tab'=>'completed') );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('End Date');?></a></th>
									<th width="90px" class="<?php echo app_order_icon( 9,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link_with_action('overview', 9,$_f_cols,$_f_default,$_f_order,array('return_tab'=>'completed') );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('TA Date');?></a></th>
									<th id='' style='width: 40px;' class="" ><?php echo string_get_word('Project Window');?></th>
									<th id='' style='width: 120px;' class="" ><?php echo string_get_word('Device Lead');?></th>
									<th id='' style='' class="" ><?php echo string_get_word('Project Details');?></th>
									<th id='' style='width: 160px' class="" ><?php echo string_get_word('Action');?></th>
								</tr>
							</thead>
							<tbody id="content-grid" name="content-grid">
							<?php
								foreach($data_schedule_items AS $_wo_id => $_wo_data) {
									#only display this row if end_date < today
									$now = strtotime(date("Y-m-d"));
									if ( strtotime($_wo_data['end_date']) < $now) {
									?>
										<tr>
											<td><?php echo $_wo_data['commercial_name'];?></td>
											<td><?php echo $_wo_data['project_name'];?></td>
											<td><?php echo $_wo_data['vendor_name'];?></td>											
											<td><?php echo ($_wo_data['release_name']==''?"LAUNCH":$_wo_data['release_name']).' '.$_wo_data['iteration_name'];?></td>
											<td><?php echo $_wo_data['release_type'];?></td>
											<td><?php echo $_wo_data['start_date'];?></td>
											<td><?php echo $_wo_data['end_date'];?></td>
											<td><?
												if (is_array($_wo_data['ta_date'])) {
													$output_ta_date = array();
													foreach($_wo_data['ta_date'] AS $_brand_name => $_date) {
														$output_ta_date[] = $_brand_name.': '.$_date;	
													}
													echo implode("<br/>",$output_ta_date);
												}
												else {
													echo $_wo_data['ta_date'];
												}
											?></td>
											<td><?php
												$project_window = app_project_window($_wo_data['start_date'],$_wo_data['end_date']);
												echo $project_window;
											?></td>
											<td><?php echo $_wo_data['device_lead_name'];?>
											<br/>
											<?php	
												if ($_wo_data['WO_status']==2) {
													?><div class="label label-success" style='display: inline-block;width: 120px;text-align: center;'><?php echo $_wo_data['WO_id'];?></div><?
												}
												elseif ($_wo_data['WO_status']==1) {
													?><div class="label label-warning" style='display: inline-block;width: 120px;text-align: center;'><?php echo string_get_word('Pending');?></div><?
												}
												else {
													?><div class="label label-default" style='display: inline-block;width: 120px;text-align: center;'><?php echo string_get_word('WO: None');?></div><?
												}
											?>
											</td>
											<td style=''><?php echo $_wo_data['project_details'];?></td>
											<td>
												<div class="btn-group pull-left">
													<a href="<?php echo http_get_link('charters',array('do'=>'view','id'=>$_wo_data['project_id']));?>" class="btn btn-primary btn-small"><i class="icon-eye-open icon-white"></i><?php echo string_get_word('View Project');?></a>
													<a href="#" data-toggle="dropdown" class="btn btn-primary btn-small dropdown-toggle"><span class="caret"></span></a>
													<ul class="dropdown-menu">
														<li><a href="<?php echo http_get_link('charters',array('do'=>'view','id'=>$_wo_data['project_id']));?>" id="" class="" rel="" title=""><i class="icon-eye-open"></i> <?php echo string_get_word('View Project');?></a></li>
														<li><a href="<?php echo http_get_link('schedule',array('do'=>'edit','id'=>$_wo_data['project_id']));?>" id="" class="" rel="" title=""><i class="icon-calendar"></i> <?php echo string_get_word('Schedule');?></a></li>
													</ul>
												</div>
											</td>
										</tr>
									<?php
									}
								}
							?>
							</tbody>
						</table>
					</div>
					
					<div class="tab-pane" id="tabs-ta_date" style='padding-bottom: 100px;'>
						<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
							<thead>
								<tr>
									<th id='' style='width: 120px;' class="" ><?php echo string_get_word('Commercial Name');?></th>
									<th id='' style='width: 100px;' class="" ><?php echo string_get_word('Project Name');?></th>
									<th id='' style='width: 100px;' class="" ><?php echo string_get_word('Vendor');?></th>
									<th id='' style='width: 50px;' class="" ><?php echo string_get_word('Stage');?></th>
									<th id='' style='width: 100px;' class="" ><?php echo string_get_word('MR Type');?></th>
									<th id='' style='width: 80px;' class="" ><?php echo string_get_word('Start Date');?></th>
									<th id='' style='width: 80px;' class="" ><?php echo string_get_word('End Date');?></th>
									<th id='' style='' class="" ><?php echo string_get_word('Project Details');?></th>
									<th id='' style='width: 80px;' class="" ><?php echo string_get_word('Brand');?></th>
									<th id='' style='width: 200px;' class="" ><?php echo string_get_word('TA Date');?></th>
								</tr>
							</thead>
							<tbody id="content-grid" name="content-grid">
							<?php
								foreach($data_TA_dates_items AS $_wo_id => $_wo_data) {
									#only display this row if today < start_date
									$now = strtotime(date("Y-m-d"));
									if ($now >= strtotime($_wo_data['start_date']) ) {
									?>
										<tr>
											<td><?php echo $_wo_data['commercial_name'];?></td>
											<td><?php echo $_wo_data['project_name'];?></td>
											<td><?php echo $_wo_data['vendor_name'];?></td>
											<td><?php echo ($_wo_data['release_name']==''?"LAUNCH":$_wo_data['release_name']);?></td>
											<td><?php echo $_wo_data['release_type'];?></td>
											<td><?php echo $_wo_data['start_date'];?></td>
											<td><?php echo $_wo_data['end_date'];?></td>
											<td><?php echo $_wo_data['project_details'];?></td>
											<td>
											<?php
												$inscope_brands = explode("::",$_wo_data['brand']);
												$display_brands = array();
												foreach($inscope_brands AS $_string_id) {
													$display_brands[] = $data_brands_string_id[$_string_id]['display_name'];
												}
												echo implode("<br/>",$display_brands);
											?>
											</td>
											<td><?php
												if (is_array($_wo_data['ta_date'])) {
													$output_ta_date = array();
													foreach($_wo_data['ta_date'] AS $_brand_name => $_date) {
														$output_ta_date[] = $_brand_name.': '.$_date;	
													}
													echo implode("<br/>",$output_ta_date);
												}
												else {
													echo $_wo_data['ta_date'];
												}
											?></td>
										</tr>
									<?php
									}
								}
							?>
							</tbody>
						</table>
					</div>
				</div>
			</div>			
			<?php template_load( 'footer' ); ?>
			<script type="text/javascript">
			$(document).ready(function(){
				
				/* select return tab */
				if ($('#return_tab').val() != '') {
					$('.nav-tabs a[href=#tabs-'+$('#return_tab').val()+']').tab('show');
				}
	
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
					title: 'Filter by TRP Version', 
					content: 'Select a version and the click on "<b>Show Version</b>" to display the corresponding price list.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-edit_price_list'),
					title: 'Edit Price List',
					content: 'After selecting the TRP version, click on the "<b>Edit Price Lists</b>" button to modify the pricing details.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-lab-name'), 
					title: 'External Labs', 
					content: 'Each external lab will have their own pricing.  TRP Price List manager will have to fill out the price list for all labs on each TRP release.',
					my: 'bottom left',
					at: 'top left',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-tabs'), 
					title: 'Tiers', 
					content: 'Tiers/Device Category will be separated into different tabs, where each tab will contain different pricing details',
					my: 'bottom left',
					at: 'top left',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-test-area'), 
					title: 'Test Areas', 
					content: 'Each test area will have its own price for each test scope',
					my: 'bottom left',
					at: 'top left',
					css: 'bootstrap',
				},
				{ 
					target: $('#tutorial-brands'), 
					title: 'Brands', 
					content: 'All active brands will have its own pricing.',
					my: 'bottom left',
					at: 'top left',
					css: 'bootstrap',
				},
				{
					target: $('#tutorial-phases'), 
					title: 'Test Phases', 
					content: 'Each test phase will have it\s own pricing. Multi-brand projects will use MB scope pricing for secondary brands.',
					my: 'bottom left',
					at: 'top left',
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
			<!-- QUICK TUTORIAL ENDS -->