<?php
/**
* @version $Id: template.charters.import.php 303 2017-09-28 21:05:22Z x119808 $
* @package Project Charter
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $hiddens,$Session,$message,$preferences,$data_project;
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
					<li><a href="<?php echo http_get_link('index',array('do'=>'main'))?>"><?php echo string_get_word('Projects');?></a> <span class="divider">/</span></li>	
					<li><?php echo string_get_word('Project Charter');?> <span class="divider">/</span></li>
					<li><?php echo $data_project['project_name']?> <span class="divider">/</span></li>
					<li><?php echo string_get_word('Import');?> </li>
				</ul>
			</div>
			<div class="">
			<form class="form-inline" name="form-create" id="form-create" action="<?php echo http_get_link('charters',array());?>" method="post">
				<?php echo html_input_hiddens( array(_Q_VAR_ACTION=>'save') );?>
				<?php echo html_input_hiddens( array(_Q_VAR_TASK=>'') );?>				
				<?php echo html_input_hiddens( array('id'=>$data_project['project_id']) );?>				
				<div class="clear"><br /></div>
				<!-- PROJECT INFO -->
				<div class="accordion" id="accordion2">
					<div class="accordion-group">
						<div class="accordion-heading">
							<a href="#collapseOne" data-parent="#accordion2" data-toggle="collapse" class="accordion-toggle">
								<?php echo string_get_word('Project Info');?>
							</a>
						</div>
						<div class="accordion-body in collapse" id="collapseOne" style="height: auto;">
							<div class="accordion-inner">
								<div class="row">
									<div class="span4">
										<p>
											<span class="" id="tutorial-project-info"><strong><?php echo string_get_word('Project Name');?>:</strong> <?php echo $data_project['project_name']; ?></span>
										</p>
										<p>
											<span class=""><strong><?php echo string_get_word('Status');?>:</strong> <?php echo $data_project['status']; ?></span>
										</p>
										<p>
											<span class=""><strong><?php echo string_get_word('Tier');?>:</strong> <?php echo $data_project['tier_name']; ?></span>
										</p>
									</div>
									<div class="span4">
										<?php 
										if( (int)$data_project['workflow'] >= 80 /*4 -Scope Matrix or later*/ ){?>							
										<div class="control-group">
											<label for="textarea" class="control-label"><strong><?php echo string_get_word('List of contacts ( comma ( , ) separated )');?></strong></label>
											<div class="controls">
												<textarea rows="3" id="extras_contact_list" class="input-xlarge" name="extras_contact_list"><?php echo implode(',', $data_project['extras']['contact_list'] );?></textarea>
											</div>
										</div>
										<?php }?>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
				<!-- END PROJECT INFO -->				
			</form>
			<!-- The fileupload-buttonbar contains buttons to add/delete files and start/cancel the upload -->
			<form id="fileUpload" action="<?php echo http_get_link( 'charters', array('do'=>'upload') );?>" method="POST" enctype="multipart/form-data" class="form-inline">	
				<?php echo html_input_hiddens( $hiddens );?>
				<header id="overview" class="">

					<div class="alert alert-error">
						<h2 class="alert-heading"><?php echo string_get_word('Procedure to Import Excel (CSV) Device Specs');?></h2>
						<ol>
							<li><? echo string_get_word('You can drag and drop your excel (CSV) template anywhere on this screen or click on the "Import Device Specs" button below to import the information ');?></li>
							<li><? echo string_get_word('Please review all items populated in the "File Preview" table.  You can mouse-over the error items to review the error message.');?></li>
							<li><? echo string_get_word('If errors found, please modify your excel file with correct values.  Import again by refreshing the page and re-import the updated excel file.');?></li>
							<li><? echo string_get_word('If data in "File Preview" table is being captured correctly, <b>please click on the "Submit" button to complete this import</b>.');?></li>
						</ol>
					</div>
				</header>				
				<div class="row-fluid fileupload-buttonbar">
					<div class="span7 subnav" id="fixed-buttons">
						<div class="">
								<!-- The fileinput-button span is used to style the file input field as button -->
								<span class="btn btn-primary fileinput-button" id="tutorial-import">
										<i class="icon-download-alt icon-white"></i>
										<span><?php echo string_get_word('Import Device Specs');?></span>
										<input type="file" name="files" id="fileupload">
								</span>
								<button type="submit" class="btn save validate" id="tutorial-submit">
										<i class="icon-envelope"></i>
										<span><?php echo string_get_word('Submit');?></span>
								</button>								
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
				<div class="fileupload-loading">
				</div>					
				<!-- The table listing the results from the excel file -->
				<div class="">
					<h3><?php echo string_get_word('File Preview');?></h3>
					<p class="files"><?php echo string_get_word('Uploaded file: ');?></p>
				</div>
				<table role="" class="table table-condensed table-striped table-bordered" id='preview-table'>
					<thead>
						<tr>
							<th width="25%"><?php echo string_get_word('Category');?></th>
							<th width="25%"  id="tutorial-list"><?php echo string_get_word('Item Description');?></th>
							<th width="25%"><?php echo string_get_word('Value');?></th>
							<th width="25%"><?php echo string_get_word('Comment');?></th>
						</tr>
					</thead>
					<tbody class="" id="preview-list"></tbody>
				</table>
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
					<td>{%=o.return_category%}</td>
					<td>{%=o.return_item_name%}</td>
					{% if (o.format_error != '') { %}
					<td class="import-error"><i class="icon-warning-sign" title="{%=o.format_error%}"></i> <span class="error">{%=o.return_value%}</span></td>
					{% } else { %}
					<td>{%=o.return_value%}</td>
					{% } %}					
					<td>{%=o.return_comment%}</td>
				</tr>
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
			});
			</script>
			<script>
				document.getElementById('fileupload').addEventListener('change', function (event) {
					const file = event.target.files[0];
					if (!file) return;

					const allowedTypes = /\.(csv|xml|xls)$/i;
					if (!allowedTypes.test(file.name)) {
						alert('Only CSV, XML, and XLS files are allowed.');
						return;
					}

					const form = document.getElementById('fileUpload');
					const url = form.getAttribute('action');

					const formData = new FormData();
					formData.append('files', file); // Match the new input name

					const projectId = document.getElementById('project_id')?.value;
					formData.append('project_id', projectId);

					// Show the loading bar
					document.querySelector('.fileupload-loading').classList.remove('d-none');

					fetch(url, {
						method: 'POST',
						body: formData,
					})
					.then(res => res.json())
					.then(result => {
						// Hide the loading bar
						document.querySelector('.bar').classList.add('d-none');

						const parsedData = JSON.parse(result[0]?.data);
						let tr = '';
						for (var key in parsedData) {
							tr = tmpl("tmpl-preview-list", parsedData[key]);
							$('#preview-table tr:last').after(tr);
						}	
					})
					.catch(error => {
						console.error('Upload failed:', error);
						// Hide the loading bar on error too
						document.querySelector('.bar').classList.add('d-none');
					});
				});
			</script>