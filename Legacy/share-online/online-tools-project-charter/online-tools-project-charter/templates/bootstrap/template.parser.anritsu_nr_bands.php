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
					<li><?php echo string_get_word('Anritsu NR Bands');?> </li>
				</ul>
			</div>
			<div class="">
			
			<!--download excel NR Bands table form-->
			<form id='excel_download_form' method='post' action="<?php echo http_get_link('export',array('do'=>'save','export_type'=>'excel','export_module'=>'nr_bands_json'));?>">
				<input type='hidden' name='nr_bands_json' value='' id='nr_bands_json' />
			</form>
			
			<!-- The fileupload-buttonbar contains buttons to add/delete files and start/cancel the upload -->
			<form id="fileupload" action="<?php echo http_get_link( 'parser', array('do'=>'upload_anritsu_nr_bands') );?>" method="POST" enctype="multipart/form-data" class="form-inline">	
				<?php echo html_input_hiddens( $hiddens );?>
				<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
				<header id="overview" class="">

					<div class="alert alert-error">
						<h2 class="alert-heading"><?php echo string_get_word('Procedure to parse Anritsu Log for NR Bands');?></h2>
						<ol>
							<li><?php echo string_get_word('Click on the "Upload Excel Log" button below to upload the Anritsu log in csv format.');?></li>
							<li><?php echo string_get_word('Please review all items populated in the "Log Preview" table.');?></li>
							<li><?php echo string_get_word('If errors found, please check your excel log file.  Click on "Try Again" button and re-import the updated excel log.');?></li>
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
							<th width="10%"><?php echo string_get_word('Band #');?></th>
							<th width="20%"><?php echo string_get_word('NR Band');?></th>
							<th width="10%"><?php echo string_get_word('DSS Support');?></th>
							<th width="10%"><?php echo string_get_word('256QAM UL');?></th>
							<th width="10%"><?php echo string_get_word('AsymmetricBCS');?></th>
							<th width=""><?php echo string_get_word('SCS');?></th>
							<th width=""><?php echo string_get_word('5');?></th>
							<th width=""><?php echo string_get_word('10');?></th>
							<th width=""><?php echo string_get_word('15');?></th>
							<th width=""><?php echo string_get_word('20');?></th>
							<th width=""><?php echo string_get_word('25');?></th>
							<th width=""><?php echo string_get_word('30');?></th>
							<th width=""><?php echo string_get_word('40');?></th>
							<th width=""><?php echo string_get_word('50');?></th>
							<th width=""><?php echo string_get_word('60');?></th>
							<th width=""><?php echo string_get_word('70');?></th>
							<th width=""><?php echo string_get_word('80');?></th>
						</tr>
					</thead>
					<tbody class="" id="preview-list"></tbody>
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
				<tr>
					<td rowspan="{%=o.num_of_scs%}">{%=o.band_num%}</td>
					<td rowspan="{%=o.num_of_scs%}">{%=o.band_name%}</td>
					<td rowspan="{%=o.num_of_scs%}">{%=o.dss%}</td>
					<td rowspan="{%=o.num_of_scs%}">{%=o.ul_256_qam%}</td>
					<td rowspan="{%=o.num_of_scs%}">{%=o.asymetricBCS%}</td>
				{% for (var i=0; i<o.bw_dl_tmpl.length; i++) { %}
					{% if (i > 0) { %}
						<tr>
					{% } %}
						<td>{%=o.bw_dl_tmpl[i].scs_name%}</td>
					{% for (var x=0; x<o.bw_dl_tmpl[i].bw.length; x++) { %}
						<td>{%=o.bw_dl_tmpl[i].bw[x]%}</td>
					{% } %}
					</tr>
				{% } %}				
				</tr>
			</script>			
			
			<script type="text/x-tmpl" id="tmpl-table_header">
			<table role="" class="table table-condensed table-striped table-bordered" id='preview-table'>
				<thead>
					<tr>
						<th width="10%"><?php echo string_get_word('Band #');?></th>
						<th width="20%"><?php echo string_get_word('NR Band');?></th>
						<th width="10%"><?php echo string_get_word('DSS Support');?></th>
						<th width="10%"><?php echo string_get_word('256QAM UL');?></th>
						<th width="10%"><?php echo string_get_word('AsymmetricBCS');?></th>
							<th width=""><?php echo string_get_word('SCS');?></th>
							<th width=""><?php echo string_get_word('5');?></th>
							<th width=""><?php echo string_get_word('10');?></th>
							<th width=""><?php echo string_get_word('15');?></th>
							<th width=""><?php echo string_get_word('20');?></th>
							<th width=""><?php echo string_get_word('25');?></th>
							<th width=""><?php echo string_get_word('30');?></th>
							<th width=""><?php echo string_get_word('40');?></th>
							<th width=""><?php echo string_get_word('50');?></th>
							<th width=""><?php echo string_get_word('60');?></th>
							<th width=""><?php echo string_get_word('70');?></th>
							<th width=""><?php echo string_get_word('80');?></th>
					</tr>
				</thead>
				<tbody class="" id="preview-list"></tbody>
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
						maxNumberOfFiles: 1,
						acceptFileTypes: /(\.|\/)(csv)$/i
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

							var tr = '';
							var table_header = '';
							var arr = 
							//replace table with new header
							table_header = tmpl("tmpl-table_header",_return_data['NR_bands_final']);
							$('#table_wrapper').html(table_header);

							for (var key in _return_data['NR_bands_final']) {
								tr = tmpl("tmpl-preview-list", _return_data['NR_bands_final'][key]);
								$('#preview-table tr:last').after(tr);
							}				
							
							//put json string into hidden input field
							$('#nr_bands_json').val(data.result[0].data);	
							
							//show download button
							$('#excel_button_wrapper').css('display','inline-block');
							//show retry button
							$('#retry_button_wrapper').css('display','inline-block');
							//hide upload button
							$('#fileinput_button_wrapper').hide();	
						}							
					});
				});	
			});
			</script>