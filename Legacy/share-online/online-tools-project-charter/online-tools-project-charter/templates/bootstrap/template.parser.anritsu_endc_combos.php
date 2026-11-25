<?php
/**
* @version $Id: template.charters.import.php 303 2017-09-28 21:05:22Z x119808 $
* @package Project Charter
* @subpackage	Templates
*/
global $hiddens,$Session,$message,$preferences,$data_project;
#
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
					<li><a href="<?php echo http_get_link('index',array('do'=>'main'))?>"><?php echo string_get_word('Home');?></a> <span class="divider">/</span></li>	
					<li><?php echo string_get_word('Log Analyzer');?> <span class="divider">/</span></li>
					<li><?php echo string_get_word('Anritsu EN-DC Combos with MIMO');?> </li>
				</ul>
			</div>
			<div class="">
			
			<!--download excel EN-DC Combos table form-->
			<form id='excel_download_form' method='post' action="<?php echo http_get_link('export',array('do'=>'save','export_type'=>'excel','export_module'=>'endc_json'));?>">
				<input type='hidden' name='endc_json' value='' id='endc_json' />
			</form>
			
			<!-- The fileupload-buttonbar contains buttons to add/delete files and start/cancel the upload -->
			<form id="fileupload" action="<?php echo http_get_link( 'parser', array('do'=>'upload_anritsu_endc_combos') );?>" method="POST" enctype="multipart/form-data" class="form-inline">	
				<?php echo html_input_hiddens( $hiddens );?>
				<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
				<input type='hidden' name='next_log' value='' id='next_log' />
				<input type='hidden' name='eutra_mapping' value='' id='eutra_mapping' />
				<input type='hidden' name='nr_mapping' value='' id='nr_mapping' />
				<header id="overview" class="">

					<div class="alert alert-error">
						<h2 class="alert-heading"><?php echo string_get_word('Procedure to parse Anritsu Log for EN-DC Combos');?></h2>
						<ol>
							<li><?php echo string_get_word('Click on the "Upload Excel Log" button below to upload the Anritsu log in csv format.');?></li>
							<li><?php echo string_get_word('Please review all items populated in the "Log Preview" table.');?></li>
							<li><?php echo string_get_word('If errors found, please check your excel log file.  Click on "Try Again" button and re-import the updated excel log.');?></li>
							<li><?php echo string_get_word('Required Logs:  (Please upload following the sequence listed below)');?>
								<ol>
									<li><?php echo string_get_word('EUTRA');?></li>
									<li><?php echo string_get_word('NR');?></li>
									<li><?php echo string_get_word('MRDC');?></li>
								</ol>
							</li>
						</ol>
					</div>
				</header>				
				<div class="row-fluid fileupload-buttonbar">
					<div class="span7 subnav" id="fixed-buttons">
						<div class="">
								<!-- The fileinput-button span is used to style the file input field as button -->
								<div id='fileinput_button_wrapper'>	
									<span class="btn btn-primary fileinput-button" id="fileinput_button">
											<i class="icon-upload icon-white"></i>
											<span><?php echo string_get_word('Upload Excel Log');?></span>
											<input type="file" name="files">
									</span>	
								</div>
								<div id='retry_button_wrapper' style='display: none;'>						
									<button id='retry_btn' class='btn btn-primary' type='button'><?php echo string_get_word('Try Again');?> <i class="icon-repeat icon-white"></i></button>
								</div>								
								<div id='excel_button_wrapper' style='display: none;'>						
									<button id='download_excel_btn' class='btn btn-success' type='button'><?php echo string_get_word('Download Excel');?> <i class="icon-download-alt icon-white"></i></button>
								</div>
								<div id='file_upload_tips' style="font-size: 15px;font-weight: bold;color: red;padding-top: 5px;display: inline-block;">
									<?php echo string_get_word('** 1.Please upload EUTRA log **');?>
								</div>
						</div>
					</div>
					<!-- The global progress information -->
					<div class="span5 fileupload-progress fade">
							<!-- The global progress bar -->
							<div class="progress progress-success progress-striped active" role="progressbar" aria-valuemin="0" aria-valuemax="100">
									<div class="bar" style="width:0%;"></div>
							</div>
							<!-- The extended global progress information -->
							<div class="progress-extended">&nbsp;</div>
					</div>
				</div>
				<!-- The loading indicator is shown during file processing -->
				<div class="fileupload-loading"></div>					
				<!-- The table listing the results from the excel file -->
				<div class="">
					<h3><?php echo string_get_word('File Preview');?></h3>
					<p class="files"><?php echo string_get_word('Uploaded file: ');?></p>					
				</div>
				<div id="table_wrapper">
				<table role="" class="table table-condensed table-striped table-bordered" id='preview-table'>
					<thead>
						<tr>
							<th width="2%"><?php echo string_get_word('Combo Count');?></th>
							<th width="2%"><?php echo string_get_word('Combo #');?></th>
							<th width="5%"><?php echo string_get_word('EN-DC Configuration');?></th>
							<th width="5%"><?php echo string_get_word('Uplink EN-DC Configuration');?></th>
							<th width="2%"><?php echo string_get_word('FeatureSetCombination');?></th>
							<th width="2%"><?php echo string_get_word('BCS');?></th>
							<th width="2%"><?php echo string_get_word('IntraBand BCS');?></th>
							<th width=""><?php echo string_get_word('DL MIMO');?></th>
						</tr>
					</thead>
					<tbody class="" id="preview-list"></tbody>
				</table>
				</div>
				<div id="table_wrapper-fsc">
				<table role="" class="table table-condensed table-striped table-bordered" id='preview-table-fsc'>
					<thead>
						<tr>
							<th colspan="3"><?php echo string_get_word('featureSetCombinations');?></th>
						</tr>
						<tr>
							<th width="2%"><?php echo string_get_word('Set Index #');?></th>
							<th width="2%"><?php echo string_get_word('FeatureSetCombination');?></th>
							<th width="2%"><?php echo string_get_word('FeatureSetsPerBand');?></th>
							<th width="" colspan="2"><?php echo string_get_word('dlSet');?></th>
							<th width="" colspan="2"><?php echo string_get_word('DL MIMO');?></th>
						</tr>
					</thead>
					<tbody class="" id="preview-list-fsc"></tbody>
				</table>
				</div>
				<div id="table_wrapper-nr">
				<table role="" class="table table-condensed table-striped table-bordered" id='preview-table-nr'>
					<thead>
						<tr>
							<th colspan="3"><?php echo string_get_word('FeatureSetDownlink = FeatureSetDownlinkId');?></th>
						</tr>
						<tr>
							<th width="10%"><?php echo string_get_word('Set Index #');?></th>
							<th width="" colspan="2"><?php echo string_get_word('MIMO');?></th>
						</tr>
					</thead>
					<tbody class="" id="preview-list-nr"></tbody>
				</table>
				</div>
				<div id="table_wrapper-eutra">
				<table role="" class="table table-condensed table-striped table-bordered" id='preview-table-eutra'>
					<thead>
						<tr>
							<th colspan="3"><?php echo string_get_word('FeatureSetEUTRA-DownlinkId = FeatureSetsDL-r15');?></th>
						</tr>
						<tr>
							<th width="10%"><?php echo string_get_word('Set Index #');?></th>
							<th width="" colspan="2"><?php echo string_get_word('MIMO');?></th>
						</tr>
					</thead>
					<tbody class="" id="preview-list-eutra"></tbody>
				</table>
				</div>
			</form>			
			<?php template_load( 'footer' );?>
			<!-- STARTS TEMPLATE -->
			<script id="template-upload" type="text/x-tmpl">
			{% for (var i=0, file; file=o.files[i]; i++) { %}
				 <span>{%=file.name%}</span>
			{% } %}
			</script>
			<!-- The template to display files available for download -->
			<script id="template-download" type="text/x-tmpl">
			{% for (var i=0, file; file=o.files[i]; i++) { %}
				 <span>{%=file.name%}</span>
			{% } %}
			</script>
			<script type="text/x-tmpl" id="tmpl-preview-list">
			{% for (var i=0; i<o.fsc_sets.fsc_mimo.fsc_combo.length; i++) { %}
				<tr>
					<td>{%=o.combo_counter+i%}</td>
					<td>{%=o.combo_num%}</td>
					<td>{%=o.DL_config%}</td>
					<td>{%=o.UL_config%}</td>
					<td>{%=o.fsc%}</td>
					<td>{%=o.bcs%}</td>
					<td>{%=o.intraband_bcs%}</td>
						{% for (var x=0; x<o.fsc_sets.fsc_mimo.fsc_combo[i].mimo_set.length; x++) { %}
							<td>{%=o.fsc_sets.fsc_mimo.fsc_combo[i].mimo_set[x]%}</td>
							<td>{%=o.fsc_sets.fsc_mimo.fsc_combo[i].maxBW_set[x]%}</td>
						{% } %}
				</tr>
			{% } %}
			</script>
			<script type="text/x-tmpl" id="tmpl-preview-list-eutra">
				<tr>
					<td>{%=o.set_index%}</td>
					{% for (var i=0; i<o.mimo_set.length; i++) { %}
							<td>{%=o.mimo_set[i]%}</td>
					{% } %}
				</tr>
			</script>
			<script type="text/x-tmpl" id="tmpl-preview-list-nr">
				<tr>
					<td>{%=o.set_index%}</td>
					{% for (var i=0; i<o.mimo_set.length; i++) { %}
							<td>{%=o.mimo_set[i]%}</td>
							<td>{%=o.maxBW_set[i]%}</td>
					{% } %}
				</tr>
			</script>
			<script type="text/x-tmpl" id="tmpl-preview-list-fsc">
				<tr >
					<td rowspan="{%=o.fsc_per_band+1%}" style="background-color: #FFFFFF;">{%=o.set_index.toString()%}</td>
					<td rowspan="{%=o.fsc_per_band+1%}" style="background-color: #FFFFFF;">{%=o.num_of_bands%}</td>
					<td rowspan="{%=o.fsc_per_band+1%}" style="background-color: #FFFFFF;">{%=o.fsc_per_band%}</td>
					{% for (var i=1; i<=o.fsc_mimo.fsc_combo[0].band_index.length; i++) { %}
							<td style="background-color: #EFEFEF;">{%=o.fsc_mimo.band_choice[i]%}</td>
					{% } %}
					<td colspan="{%=o.fsc_mimo.fsc_combo[0].mimo_set.length*2%}" style="background-color: #FFFFFF;"></td>
				</tr>
				<tr>
					{% for (var i=0; i<o.fsc_mimo.fsc_combo[0].band_index.length; i++) { %}
							<td style="background-color: #FFFFFF;">{%=o.fsc_mimo.fsc_combo[0].band_index[i]%}</td>
					{% } %}
					{% for (var i=0; i<o.fsc_mimo.fsc_combo[0].mimo_set.length; i++) { %}
							<td style="background-color: #FFFFFF;">{%=o.fsc_mimo.fsc_combo[0].mimo_set[i]%}</td>
							<td style="background-color: #FFFFFF;">{%=o.fsc_mimo.fsc_combo[0].maxBW_set[i]%}</td>
					{% } %}
				</tr>
				{% for (var i=1; i<o.fsc_mimo.fsc_combo.length; i++) { %}
					<tr>
						{% for (var x=0; x<o.fsc_mimo.fsc_combo[i].band_index.length; x++) { %}
							<td style="background-color: #FFFFFF;">{%=o.fsc_mimo.fsc_combo[i].band_index[x]%}</td>
						{% } %}
						{% for (var x=0; x<o.fsc_mimo.fsc_combo[i].mimo_set.length; x++) { %}
							<td style="background-color: #FFFFFF;">{%=o.fsc_mimo.fsc_combo[i].mimo_set[x]%}</td>
							<td style="background-color: #FFFFFF;">{%=o.fsc_mimo.fsc_combo[i].maxBW_set[x]%}</td>
						{% } %}
					</tr>
				{% } %}
			</script>
			<script type="text/x-tmpl" id="tmpl-table_header">
			<table role="" class="table table-condensed table-striped table-bordered" id='preview-table'>
				<thead>
					<tr>
						<th width="2%"><?php echo string_get_word('Combo Count');?></th>
						<th width="2%"><?php echo string_get_word('Combo #');?></th>
						<th width="10%"><?php echo string_get_word('EN-DC Configuration');?></th>
						<th width="10%"><?php echo string_get_word('Uplink EN-DC Configuration');?></th>
						<th width="2%"><?php echo string_get_word('FeatureSetCombination');?></th>
						<th width="2%"><?php echo string_get_word('BCS');?></th>
						<th width="2%"><?php echo string_get_word('IntraBand BCS');?></th>
						{% for (var i=1; i<= o.max_fsc_mimo_length;i++) { %}
							<th width=""><?php echo string_get_word("DL");?> {%=i%}<?php echo string_get_word('CC MIMO');?></th>
							<th width=""><?php echo string_get_word("DL");?> {%=i%}<?php echo string_get_word('CC BW');?></th>
						{% } %}
					</tr>
				</thead>
				<tbody class="" id="preview-list"><tr></tr><tr></tr></tbody>
			</table>
			</script>
			<script type="text/x-tmpl" id="tmpl-table_header-eutra">
			<table role="" class="table table-condensed table-striped table-bordered" id='preview-table-eutra'>
				<thead>
						<tr>
							<th colspan="3"><?php echo string_get_word('FeatureSetEUTRA-DownlinkId = FeatureSetsDL-r15');?></th>
						</tr>
						<tr>
							<th width="10%"><?php echo string_get_word('Set Index #');?></th>
							<th width="" colspan="{%=o.max_num_of_featureSet_per_bandClass%}" style="text-align: center;"><?php echo string_get_word('MIMO');?></th>
						</tr>
					</thead>
					<tbody class="" id="preview-list-eutra"><tr></tr><tr></tr></tbody>
			</table>
			</script>
			<script type="text/x-tmpl" id="tmpl-table_header-nr">
			<table role="" class="table table-condensed table-striped table-bordered" id='preview-table-nr'>
				<thead>
						<tr>
							<th colspan="3"><?php echo string_get_word('FeatureSetDownlink = FeatureSetDownlinkId');?></th>
						</tr>
						<tr>
							<th width="10%"><?php echo string_get_word('Set Index #');?></th>
							<th width="" colspan="{%=o.max_num_of_featureSet_per_bandClass*2%}" style="text-align: center;"><?php echo string_get_word('MIMO');?></th>
						</tr>
					</thead>
					<tbody class="" id="preview-list-nr"><tr></tr><tr></tr></tbody>
			</table>
			</script>
			<script type="text/x-tmpl" id="tmpl-table_header-fsc">
			<table role="" class="table table-condensed table-striped table-bordered" id='preview-table-fsc'>
				<thead>
						<tr>
							<th colspan=""><?php echo string_get_word('featureSetCombinations');?></th>
						</tr>
						<tr>
							<th width="2%"><?php echo string_get_word('Set Index #');?></th>
							<th width="2%"><?php echo string_get_word('FeatureSetCombination');?></th>
							<th width="2%"><?php echo string_get_word('FeatureSetsPerBand');?></th>
							<th width="" colspan="{%=o.max_band_length%}" style="text-align: center;"><?php echo string_get_word('dlSet');?></th>
							<th width="" colspan="{%=o.max_fsc_mimo_length*2%}" style="text-align: center;"><?php echo string_get_word('DL MIMO');?></th>
						</tr>
					</thead>
					<tbody class="" id="preview-list-fsc"><tr></tr><tr></tr></tbody>
			</table>
			</script>
			<!-- ENDS TEMPLATES -->
			<script src="<?php echo template_get();?>/js/vendor/jquery.ui.widget.js"></script>
			<script src="<?php echo template_get();?>/js/tmpl.min.js"></script>
			<script src="<?php echo template_get();?>/js/jquery.fileupload.js"></script>
			<script src="<?php echo template_get();?>/js/jquery.fileupload-fp.js"></script>
			<script src="<?php echo template_get();?>/js/jquery.fileupload-ui.js"></script>
			<script src="<?php echo template_get();?>/js/locale.js"></script>
			<!--[if IE]>
			<script src="<?php echo template_get();?>/js/cors/jquery.xdr-transport.js"></script>
			<script src="<?php echo template_get();?>/js/jquery.iframe-transport.js"></script>
			<![endif]-->
			<script>
			$(document).ready(function(){
				/*Validate data*/
				$('.validate').click(function(e) { 
					e.preventDefault();
					var _selection = false;
					$('#<?php echo _Q_VAR_TASK;?>').val('submit');
					$('#<?php echo _Q_VAR_ACTION;?>').val('save_import');			
					/**/
					if( !_selection )
					{
						$('#form-create').submit();
					}else{
						//bootbox.alert( '<?php echo string_get_word('Cannot submit');?>, "<?php echo string_get_word('Ok');?>" );
					}
					return false;					
				});	
				
				$('#download_excel_btn').click(function(e) {
					$('#excel_download_form').submit();
				});
				
				$('#retry_btn').click(function(e) {
					location.reload(true);
				});

				$(function() { 
					// grab the initial top offset of the navigation
					var sticky_navigation_offset_top = $('#fixed-buttons').offset().top;     
					// our function that decides weather the navigation bar should have "fixed" css position or not.
					var sticky_navigation = function(){
						var scroll_top = $(window).scrollTop(); // our current vertical position from the top         
						// if we've scrolled more than the navigation, change its position to fixed to stick to top,
						// otherwise change it back to relative
						if (scroll_top > sticky_navigation_offset_top) {
							$('#fixed-buttons').addClass('subnav-fixed');
							$('#pct_progress').css('width','85%');
						} else {
							$('#fixed-buttons').removeClass('subnav-fixed');
							$('#pct_progress').css('width','100%');
						}  
					};     
					// run our function on load
					sticky_navigation();     
					// and run it again every time you scroll
					$(window).scroll(function() {
							 sticky_navigation();
					}); 
				});	
				$(function () {
					'use strict';
					// Initialize the jQuery File Upload widget:
					$('#fileupload').fileupload({
						autoUpload: true,
						maxNumberOfFiles: 30,
						acceptFileTypes: /(\.|\/)(xlsx|xls|csv)$/i
					}).bind('fileuploadcompleted', function (e, data) {/* ... */
						var _error = data.result[0].error_message;
						
						if (typeof(_error) != "undefined" && _error !== null) {
							alert(_error);
							//show retry button
							$('#retry_button_wrapper').css('display','inline-block');
						}
						else {
							/* List the results of the excel file (preview)*/
							var _return_data = jQuery.parseJSON( data.result[0].data );

							//which log did we parsed?
							if ($('#next_log').val()=='MRDC') {
								//MRDC
								//did we get valid data from the parsed result?
								if (_return_data != '') {

									var tr = '';
									var table_header = '';

									//replace table with new header
									table_header = tmpl("tmpl-table_header-fsc",_return_data['final_fsc_mapping']);
									$('#table_wrapper-fsc').html(table_header);

									
									for (var key in _return_data['final_fsc_mapping']['sets']) {
										tr = tmpl("tmpl-preview-list-fsc", _return_data['final_fsc_mapping']['sets'][key]);
										$('#preview-table-fsc tr:last').after(tr);
									}	
									
									//ENDC
									tr = '';
									table_header = '';

									//replace table with new header
									table_header = tmpl("tmpl-table_header",_return_data['final_fsc_mapping']);
									$('#table_wrapper').html(table_header);

									//introduce a combo counter into the array
									var combo_counter = 1;
									for (var key in _return_data['ENDC_final']) {
										//store combo counter value into the return data array
										_return_data['ENDC_final'][key]['combo_counter'] = combo_counter;
										tr = tmpl("tmpl-preview-list", _return_data['ENDC_final'][key]);
										$('#preview-table tr:last').after(tr);
										
										//increment combo counter by the number of fsc
										combo_counter = combo_counter+_return_data['ENDC_final'][key]['fsc_sets']['fsc_mimo']['fsc_combo'].length;
									}				
									
									//put json string into hidden input field
									$('#endc_json').val(data.result[0].data);	
									
									//show download button
									$('#excel_button_wrapper').css('display','inline-block');
									
									//hide upload button
									$('#fileinput_button_wrapper').hide();
									
									//update parser tips 
									$('#file_upload_tips').html('** EN-DC Combo List Completed **');
								}
								else {
									alert('no data found');
								}
								
								
								
							}
							else if ($('#next_log').val()=='NR') {
								//did we get valid data from the parsed result?
								if (_return_data['nr_mapping_final'] != '') {
									var tr = '';
									var table_header = '';

									//replace table with new header
									table_header = tmpl("tmpl-table_header-nr",_return_data);
									$('#table_wrapper-nr').html(table_header);

									for (var key in _return_data['nr_mapping_final']) {
										tr = tmpl("tmpl-preview-list-nr", _return_data['nr_mapping_final'][key]);
										$('#preview-table-nr tr:last').after(tr);
									}	
									
									//store mapping data into hidden form field
									$('#nr_mapping').val(data.result[0].data);	
									
									//update next expected log
									$('#next_log').val('MRDC');
									$('#file_upload_tips').html('** 3.Please upload MRDC log **');
								}
								else {
									alert('no data found');
								}
							}
							else {	//EUTRA
								
								//did we get valid data from the parsed result?
								if (_return_data['eutra_mapping_final'] != '') {
									var tr = '';
									var table_header = '';
								
									//replace table with new header
									table_header = tmpl("tmpl-table_header-eutra",_return_data);
									$('#table_wrapper-eutra').html(table_header);

									for (var key in _return_data['eutra_mapping_final']) {
										tr = tmpl("tmpl-preview-list-eutra", _return_data['eutra_mapping_final'][key]);
										$('#preview-table-eutra tr:last').after(tr);
									}	
									
									//store mapping data into hidden form field
									$('#eutra_mapping').val(data.result[0].data);	
									
									//update next expected log
									$('#next_log').val('NR');
									$('#file_upload_tips').html('** 2.Please upload NR log **');
								}
								else {
									alert('no data found');
								}
							}						
							
							
							//show retry button
							$('#retry_button_wrapper').css('display','inline-block');
											
						}
					});
				});	
			});
			</script>