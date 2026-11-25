<?php
/**
* @version $Id: template.project.php 81 2013-07-23 20:57:58Z x119808 $
* @package Project Charter
* @subpackage	Templates
*/
global $Session,$DB,$hiddens,$pagination,$message,$preferences;
global $data_categories_items,$data_selected_item,$data_projects,$data_OEMs;
#
template_javascript_load( array( _JS_FILE_CLEDITOR ) );
template_css_load( array( 'jquery.cleditor.css' ),_JS_FILE_CLEDITOR );
template_javascript_load( array( _JS_FILE_JQUERY_QTIPS ) );
template_css_load( array( 'jquery.qtip.min.css' ),_JS_FILE_JQUERY_QTIPS );
#
template_load( 'header' );	
#
?>
			<div class="row-fluid">
				<?php  if( !empty($message) ){ ?>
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
					<li><?php echo string_get_word('Backfill Tool');?></li>	
				</ul>
			</div>
			<div class="">
			<form class="form-inline" name="form-create" id="form-create" action="<?php echo http_get_link('charters',array('do'=>'bulk_backfill'));?>" method="post">
				<?php echo html_input_hiddens( $hiddens );?>
				<div class="">
					<div class="hero-unit" id=''>
						<div class="alert alert-info">
							<h4>Notes:</h4>
							<ul>
								<li>Backfill tool will be able to copy a field values from one of the project release to other release(s) within the same project
								<li>Only projects with input values will appear on SOURCE options
								<li>If the field is mandatory, then only project releases with input values AND PC-V=pass will appear on SOURCE options
								<li>Once backfill is applied, data is permanently overwrite
							</ul>
						</div>
						<h3><?php echo string_get_word('What project field would you like to backfill?');?></h3>
						<?php if (!isset($data_selected_item['item_id'])) { ?>
						
							<div class="row">
								<div class="span12">
									<label class="" for=""><?php echo string_get_word('Select a field from the list');?></label><br/>
									<select id="item_list_search" name="item_list_search" class="input-xlarge" style="width: 800px;" alt="<?php echo string_get_word('Select Data field');?>">
										<option value=""><?php echo string_get_word("Please choose an item from the list");?></option>
										<?php
											foreach($data_categories_items AS $_item_id => $_item_data) { ?>
												<option value="<?php echo $_item_id;?>"><?php echo $_item_data['category_name'].' - ['.$_item_id.'] '.$_item_data['item_name'];?></option>	
											<?php }	
										?>							
									</select>
									<div class="error"><?php echo string_get_word('');?></div>
								</div>
								<div class="span12" style="padding: 10px 0;">
									<h4><?php echo string_get_word("OR");?></h4>
								</div>
								<div class="span12">
									<label class="" for=""><?php echo string_get_word('Item ID');?></label><br/>
									<input type='text' name='item_id_search' id='item_id_search' class="input-medium" value='' />
									<div class="error"><?php echo string_get_word($data_selected_item['error_message']['item_id_search']);?></div>
								</div>
								<div class="span12" style="padding: 10px 0;">
									<h4><?php echo string_get_word("OR");?></h4>
								</div>
								<div class="span12">
									<label class="" for=""><?php echo string_get_word('Item Name: (Type in Keyword and select from the suggestion list below the input field.)');?></label><br/>
									<input type='text' name='item_name_search' id='item_name_search' class="input-xlarge" style="width: 600px;"  value='' />
									<div class="error"><?php echo string_get_word($data_selected_item['error_message']['item_name_search']);?></div>
								</div>
								<div class="span12" style="padding: 10px 0;">
									<button type="button" class="btn" id="btn-next" onclick="handleFormValidation()"><?php echo string_get_word("Select");?></button>
								</div>
							</div>
						<?php } else { 
							//display selected item name
						?>
							<div id='selected_field_name'>
								<?php echo '[#'.$data_selected_item['item_id'].'] '.$data_selected_item['item_name'];?>
							</div>
							<br/><br/>
							
							<?php
							if (!isset($data_selected_item['oem_id'])) {
								//Choose an OEM
							?>
								<h4><?php echo string_get_word('What is the OEM of the project that you would like to backfill?');?></h4>
								<select id="oem_id" name="oem_id" class="input-xlarge" style="width: 400px;" alt="<?php echo string_get_word('Select OEM');?>">
									<option value=""><?php echo string_get_word("Please choose an OEM");?></option>
									<?php
										foreach($data_OEMs AS $_id => $_value) { ?>
											<option value="<?php echo $_id;?>"><?php echo $_value['vendor_name'];?></option>	
										<?php }	
									?>							
								</select>	
								<div class="" style="margin-top: 10px;margin-bottom: 10px;">
									<button type="button" class="btn" id="btn-next" onclick="handleFormValidation()"><?php echo string_get_word("Next");?></button>
								</div>
							<?php 
							} else {
								//display selected OEM
								?>
								<h4><?php echo string_get_word('OEM:');?></h4>
								<div id='selected_oem_name'>
									<?php echo $data_OEMs['vendor_name'];?>
								</div>
								<br/><br/>
							<?php 
								if (!isset($data_selected_item['project_id'])) {
									//Choose a Project
							?>
									<h4><?php echo string_get_word('What project would you like to backfill?');?></h4>
									<select id="project_id" name="project_id" class="input-xlarge" style="width: 400px;" alt="<?php echo string_get_word('Select a project');?>">
										<option value=""><?php echo string_get_word("Please choose a project");?></option>
										<?php
											foreach($data_projects AS $_id => $_value) { ?>
												<option value="<?php echo $_id;?>">
												<?php 
													echo $_value['project_name'];
													if (!empty($_value['commercial_name'])) {
														echo ' ('.$_value['commercial_name'].')';
													}
												?>
												</option>	
											<?php }	
										?>							
									</select>	
									<div class="" style="margin-top: 10px;margin-bottom: 10px;">
										<button type="button" class="btn" id="btn-next" onclick="handleFormValidation()"><?php echo string_get_word("Next");?></button>
									</div>
							<?php
								} else {
									//display selected project name	
							?>
									<h4><?php echo string_get_word('Project Name:');?></h4>
									<div id='selected_project_name'>
									<?php 
										echo $data_projects['project_name'];
										if (!empty($data_projects['commercial_name'])) {
											echo ' ('.$data_projects['commercial_name'].')';
										}
									?>
									</div>
									<br/><br/>								
								
									<h4><?php echo string_get_word('<span style="color: green;">[SOURCE]</span> - Which release contains the source data?');?></h4>
									<select id="source_project_id" name="source_project_id" class="input-xlarge" style="width: 400px;" alt="<?php echo string_get_word('Select a release');?>">
										<option value=""><?php echo string_get_word("Please choose a release");?></option>
										<?php
											foreach($data_projects['releases'] AS $_project_id => $_value) { 
												if ((!empty($_value['item_data'])) AND ( $data_selected_item['data_verification']==0 OR $_value['item_data']['data_verification_status']=='pass'  )) {
										?>
													<option value="<?php echo $_project_id;?>">
													<?php 
														echo $_value['release_name'];
													?>
													</option>	
											<?php	}
											}
										?>							
									</select>	
									
									<br/><br/>								
								
									<h4><?php echo string_get_word('<span style="color: red;">[TARGET]</span> - Which release(s) would you like to overwrite with the source data?');?></h4>
									<div style='margin-top: 5px;margin-bottom:5px;'>
										<button type="button" class="btn btn-mini" id="btn-select_all"><?php echo string_get_word("Select All");?></button>
										<button type="button" class="btn btn-mini" id="btn-deselect_all"><?php echo string_get_word("De-Select All");?></button>
									</div>
									<?php	
									#check how many source item we have.  split in $_num_of_cols
									$_x = 0;
									$_num_of_cols = 3;
									foreach($data_projects['releases'] AS $_project_id => $_value) { 
										if ($_x%$_num_of_cols==0) { ?>
											<div class="row">
									<?php 
										}
									?>
												<div class="span3">
													<input type="checkbox" id="target_project_id-<?php echo $_project_id;?>" name="target_project_ids[]" value="<?php echo $_project_id;?>"/><label for="target_project_id-<?php echo $_project_id;?>"><?php echo $_value['release_name'];?></label></br>
												</div>
									<?php 
										if ($_x%$_num_of_cols == ($_num_of_cols-1)) { ?>
											</div>
									<?php 
										}
										$_x++;
									} ?>
									
									<?php #check if we have to close the previous DIV
									if ($_x % $_num_of_cols!=0) { ?>
										</div>
									<?php } ?>
									
									
										
										<br/><br/>
										<button type="button" class="btn btn-danger" onclick="handleFormValidation('BACKFILL')"><?php echo string_get_word("Apply Backfill");?></button>
										<button type="submit" class="btn btn-danger" id="btn-backfill" style="display: none;" onclick="handleFormValidation('BACKFILL')"></button>
									
							<?php
								}
							?>
								
							<?php
							}?>
							<a class="btn btn-inverse" href="<?php echo http_get_link('charters',array('do'=>'bulk_backfill'));?>"><?php echo "Clear Form";?></a>
						<?php 	
						}?>	
					</div>
				</div>				
			</form>
			</div>
			<div class="row-fluid">

			</div>
			<?php template_load( 'footer' ); ?>
			<script>
			$(document).ready(function(){
				//when user select source release project.  uncheck and disable the same release under 'target' section
				$('#source_project_id').change(function(e) {
					var release_project_id = $(this).val();
					
					//enable all target project id checkboxes first
					$('input[id^=target_project_id]').attr('disabled',false);
					
					//de-select and disable the project release in target section				
					$('#target_project_id-'+release_project_id).attr('checked',false);
					$('#target_project_id-'+release_project_id).attr('disabled',true);
				});
				
				$('#btn-select_all').click(function(e) {
					//go through each checkbox and checkmark if it is not disabled.
					$('input[id^=target_project_id]').each(function(index) {
						if (!$(this).is(':disabled')) {
							$(this).attr('checked',true);
						}
					});
				});
				
				$('#btn-deselect_all').click(function(e) {
					$('input[id^=target_project_id]').attr('checked',false);
				});
				
				//if user click on 'apply backfill' button. validate the form to ensure both source and target(s) are selected
				$('#btn-backfill').click(function(e) {
					//check if we've selected a source release
				if ($('#source_project_id').val()=='') {
						bootbox.alert( '<?php echo string_get_word('<div class="alert alert-error"><h4 class="">Please select a release for the SOURCE data.</h4></div>');?>', "<?php echo string_get_word('Ok');?>" );
						return false;
					}
					//check if we've selected one or more target releases
					else if ($('input[name="target_project_ids[]"]:checked').size() < 1) {
						bootbox.alert( '<?php echo string_get_word('<div class="alert alert-error"><h4 class="">Please select one or more TARGET releases to be backfill.</h4></div>');?>', "<?php echo string_get_word('Ok');?>" );
						return false;
					}
					else {
						//prompt final confirmation before applying backfill
						//build the message to summarize the backfill selection
						//field name
						var field_name = $('#selected_field_name').html();
						
						//OEM name
						var oem_name = $('#selected_oem_name').html();
						
						//project name
						var project_name = $('#selected_project_name').html();
						
						//source phase
						var source_phase = $('#source_project_id option:selected').text();
						
						//target phases
						var target_phases = [];
						$('input:checkbox[name=target_project_ids[]]:checked').each(function () {
							var label = $(this).next('label').text();
							target_phases.push(label);
						});
						
						var message = "<h4>Please review your backfill selection:</h4>";
						message += "<br/><b>Field:</b> "+field_name;
						message += "<br/><b>Project:</b> "+oem_name+" "+project_name;
						message += "<br/><span style='color: green;font-weight: bold;'>SOURCE:</span>"+source_phase;
						message += "<br/><span style='color: red;font-weight: bold;'>TARGET: </span>"+target_phases.join(",");
						message += "<br/><br/><div class='alert alert-error'><strong>WARNING: TARGET release data will be <u>permanently</u> overwrite with SOURCE data.</strong></div>";
						
						bootbox.confirm(message, "Cancel","Apply Backfill", function(result) {
							if (result) {
								//proceed with backfill
								//change form target to 'apply_backfill' function and submit the form
								$('#<?php echo _Q_VAR_ACTION;?>').val('apply_backfill');
								$('#form-create').submit();
							} else {
								//cancel prompt and stay in same page
								return false;
							}
						});
						return false;
					}
				});
			});
			</script>
			<script>
			  $( function() {
				//item names list
				var availableItems = [
				<?php
					$_item_names = array();
					foreach ($data_categories_items AS $_item_id => $_item_data) {
						$_item_names[] = trim($_item_data['item_name']);
					}
					
					echo "'".implode("','",$_item_names)."'";
				?>];
				$( "#item_name_search" ).autocomplete({
				  source: availableItems
				});
			  } );
			</script>
			<script src="/pc/javascript/modal.js"></script>
			<script src="/pc/javascript/validations/backfillValidator.js"></script>
			<script>
				function handleFormValidation(type="") {
					const {isValid, errors} = window.BackFillValidator.validate(type);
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
					
					if(type === "BACKFILL") {
						document.getElementById('btn-backfill').click();
					} else {
						document.getElementById('form-create').submit();
					}
				}
			</script>
			