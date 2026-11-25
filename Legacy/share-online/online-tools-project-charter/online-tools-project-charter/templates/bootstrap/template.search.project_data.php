<?php
/**
* @version $Id: template.project.php 81 2013-07-23 20:57:58Z x119808 $
* @package Project Charter
* @subpackage	Templates
*/
global $Session,$DB,$hiddens,$pagination,$message,$preferences;
global $data_categories_items,$data_selected_item,$data_projects,$data_brands;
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
					<li><?php echo string_get_word('Search');?> <span class="divider">/</span></li>	
					<li><?php echo string_get_word('Project Data');?></li>	
				</ul>
			</div>
			<div class="">
			<form class="form-inline" name="form-create" id="form-create" action="<?php echo http_get_link('search',array('do'=>'project_data'));?>" method="post">
				<?php echo html_input_hiddens( $hiddens );?>
				<div class="">
					<div class="hero-unit" id=''>
						<h3><?php echo string_get_word('What project data would you like to search?');?></h3>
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
									<button type="button" class="btn" id="btn-search" onclick="handleFormValidation()"><?php echo string_get_word("Select");?></button>
								</div>
							</div>
						<?php } else { ?>
							<?php echo $data_selected_item['category_name'].' - ['.$data_selected_item['item_id'].'] '.$data_selected_item['item_name'];?>
							<a class="btn" href="<?php echo http_get_link('search',array('do'=>'project_data'));?>"><?php echo "Choose another field";?></a>
							<br/><br/>
							<?php if ($data_selected_item['item_properties']['col_1']['var_type'] == 'textbox' AND $data_selected_item['item_properties']['col_1']['source'] =='') { ?>
							<div class="row">
								<div class="span12">
									<h4><?php echo string_get_word('Please type in keyword to start the search.( Type % to show all project values )');?></h4>
									<div><?php echo string_get_word("Use the following tips on keyword search:");?>
										<ul>
											<li><?php echo string_get_word('use double quote and wildcard "%" for flexible string pattern search.');?>
												<ul>
													<li><?php echo string_get_word('"1920%" will match value starting with "1920..." and anything else follows it. (ex: "1920x1080")')?></li>
													<li><?php echo string_get_word('"%1920%" will match value with "1920" in anywhere of the string. (ex: "screen size 1920x1080")')?></li>
													<li><?php echo string_get_word('"%1920" will match value ending with "1920". (ex: "screen size 1080x1920")')?></li>
												</ul>
											</li>
											<li><?php echo string_get_word('use "AND" to search with muliple criterias. (ex: "%1920%" AND "%1080%")');?></li>
										</ul>
									</div>
									<input type='text' name='item_value_search' id='item_value_search' class="input-xlarge" style="width: 600px;"  value='<?php echo $hiddens['item_value_search'];?>' />
								</div>
								<div class="span12" style="margin-top: 10px;margin-bottom: 10px;">
									<button type="button" class="btn" id="btn-search" onclick="handleFormValidation()"><?php echo string_get_word("Search");?></button>
								</div>
							</div>	
							<?php } elseif ($data_selected_item['item_properties']['col_1']['var_type'] == 'textbox' AND $data_selected_item['item_properties']['col_1']['source'] =='brands') { ?>
							<div class="row">
								<div class="span12">
									<h4><?php echo string_get_word('Please type in keyword to start the search.( Leave field blank to show ANY value )');?></h4>
									<?php
									foreach($data_brands AS $_id => $_data) { ?>
									<div>
										<div style="width: 100px;text-align: right;display: inline-block;"><?php echo $_data['display_name'];?></div>
										<input type='text' id='item_value_search-<?php echo $_id;?>' name='item_value_search[<?php echo $_id;?>]' class="input-xlarge" style="width: 600px;"  value='' />
									</div>
									<?php }?>
								
								</div>
								<div class="span12" style="margin-top: 10px;margin-bottom: 10px;">
									<button type="button" class="btn" id="btn-search" onclick="handleFormValidation()"><?php echo string_get_word("Search");?></button>
								</div>
							</div>	
							<?php } elseif ($data_selected_item['item_properties']['col_1']['var_type'] == 'textbox' AND $data_selected_item['item_properties']['col_1']['source'] =='fgi') { ?>
							<div class="row">
								<div class="span12">
									<h4><?php echo string_get_word('Please select your search criteria.)');?></h4>
									
									<div class="span12">
										<input class='fgi_exact_match' type="checkbox" name="item_value_search[]" value="-1"/><?php echo string_get_word("Search for exact match in 32 bits format.");?><input type="text" id="fgi_string_match" name="fgi_string" maxlength="35" size="35" style="width:250px;" /></br>
										<input class='fgi_show_all' type="checkbox" name="item_value_search[]" value="0"/><?php echo string_get_word("Display all projects in 32 bits format.");?></br>
										<?php
										#only display the following search criterias if the selected item is #1171
										if ($data_selected_item['item_id']==1171) { ?>
										<input class='fgi_bit' type="checkbox" name="item_value_search[]" value="103"/><?php echo string_get_word("FGI# 103 - TM9 with up to 4 CSI ports configured.");?></br>
										<input class='fgi_bit' type="checkbox" name="item_value_search[]" value="105"/><?php echo string_get_word("FGI# 105 – Periodic CQI/PMI/RI reporting on PUCCH  Mode 2-0 with 1 CSI port configured or Mode 2-1 with up to 4 CSI ports configured");?></br>
										<input class='fgi_bit' type="checkbox" name="item_value_search[]" value="106"/><?php echo string_get_word("FGI# 106 - Periodic CQI/PMI/RI reporting on PUCCH Mode 2-1 with 8 CSI ports configured");?></br>
										<input class='fgi_bit' type="checkbox" name="item_value_search[]" value="107"/><?php echo string_get_word("FGI# 107 - CQI/PMI/RI reporting on PUSCH Mode 2-0 with 1 CSI port configured or Mode 2-2 with up to 4 CSI ports configured");?></br>
										<input class='fgi_bit' type="checkbox" name="item_value_search[]" value="108"/><?php echo string_get_word("FGI# 108 - CQI/PMI/RI reporting on PUSCH Mode 2-2 with 8 CSI ports configured");?></br>
										<input class='fgi_bit' type="checkbox" name="item_value_search[]" value="109"/><?php echo string_get_word("FGI# 109 - Periodic CQI/PMI/RI reporting on PUCCH Mode 1-1, sub mode 1");?></br>
										<input class='fgi_bit' type="checkbox" name="item_value_search[]" value="110"/><?php echo string_get_word("FGI# 110 - Periodic CQI/PMI/RI reporting on PUCCH Mode 1-1, sub mode 2");?></br>
										<?php
										}
										?>
									</div>							
								</div>
								<div class="span12" style="margin-top: 10px;margin-bottom: 10px;">
									<button type="button" class="btn validate_fgi" id="btn-search" onclick="handleFormValidation()"><?php echo string_get_word("Search");?></button>
								</div>
							</div>	
							<?php } elseif ($data_selected_item['item_properties']['col_1']['var_type'] == 'option') { ?>
							<div class="row">
								<div class="span12">
									<h4><?php echo string_get_word('Please select one of the option to start the search');?></h4>
									<select id="item_value_search" name="item_value_search" class="input-xlarge" style="width: 800px;" alt="<?php echo string_get_word('Select Data field');?>">
										<option value=""><?php echo string_get_word("Please choose an item from the list");?></option>
										<?php
											foreach($data_selected_item['source_list'] AS $_id => $_value) { ?>
												<option value="<?php echo $_id;?>"><?php echo $_value;?></option>	
											<?php }	
										?>							
									</select>
								</div>
								<div class="span12" style="margin-top: 10px;margin-bottom: 10px;">
									<button type="button" class="btn" id="btn-search" onclick="handleFormValidation()"><?php echo string_get_word("Search");?></button>
								</div>
							</div>			
							<?php } elseif ($data_selected_item['item_properties']['col_1']['var_type'] == 'option_multiple') { ?>
							<div class="row">
								<div class="span12">
									<h4><?php echo string_get_word('Please select one or more value(s).  Projects that matches all selected values will return as a match.');?></h4>
									<?php	
									#check how many source item we have.  split in two rows
									$_x = 0;
									$_num_of_cols = 3;
									foreach($data_selected_item['source_list'] AS $_bit => $_name) { 
										if ($_x%$_num_of_cols==0) { ?>
											<div class="row">
										<?php }
										?>
												<div class="span3">
													<input type="checkbox" name="item_value_search[]" value="<?php echo $_bit;?>"/><?php echo $_name;?></br>
												</div>
									<?php if ($_x%$_num_of_cols == ($_num_of_cols-1)) { ?>
											</div>
									<?php }
										$_x++;
									} ?>
									<?php #check if we have to close the previous DIV
									if ($_x % $_num_of_cols!=0) { ?>
										</div>
									<?php } ?>
								</div>
								<div class="span12" style="margin-top: 10px;margin-bottom: 10px;">
									<button type="button" class="btn" id="btn-search" onclick="handleFormValidation()"><?php echo string_get_word("Search");?></button>
								</div>
							</div>
							<?php } elseif ($data_selected_item['item_properties']['col_1']['var_type'] == 'option_brands') { ?>
							<div class="row">
								<div class="span12">
									<h4><?php echo string_get_word('Please select one of the option to start the search');?></h4>
									<?php
									foreach($data_brands AS $_id => $_data) { ?>
									<div>
										<div style="width: 100px;text-align: right;display: inline-block;"><?php echo $_data['display_name'];?></div>
										<select id="item_value_search" name="item_value_search[<?php echo $_id;?>]" class="input-xlarge" style="width: 800px;" alt="<?php echo string_get_word('Select Data field');?>">
										<option value=""><?php echo string_get_word("Please choose an item from the list");?></option>
										<?php
											foreach($data_selected_item['source_list'] AS $_id => $_value) { ?>
												<option value="<?php echo $_id;?>" ><?php echo $_value;?></option>	
										<?php } ?>							
										</select>
									</div>
									<?php }?>
								</div>
								<div class="span12" style="margin-top: 10px;margin-bottom: 10px;">
									<button type="button" class="btn" id="btn-search" onclick="handleFormValidation()"><?php echo string_get_word("Search");?></button>
								</div>
							</div>							
							<?php } else { ?>
							<div class="row">
								<div class="span12" style="color: red;">
									<h4><?php echo string_get_word('This field is currently not supported. Please contact administrator for help.')." (Field type:".$data_selected_item['item_properties']['col_1']['var_type'].")";?></h4>
								</div>
							</div>
							<?php } ?>
						<?php } ?>
						
						<?php
						#display search results here
						if(!empty($data_projects)) {
							
						#display the last searched value
						#display how many projects matched the search value
						?>

							<div class="alert alert-success">
								<h4><?php echo string_get_word("Search Result:");?></h4>
								<ul>
									<li><?php echo string_get_word("Searched Value:"); echo $hiddens['last_searched_value'];?></li>
									<li><?php echo string_get_word("Projects Matched:"); echo (isset($data_projects['parent_child'])?count($data_projects['parent_child']):"0");?></li>
								</ul>
							</div>
	
						<?php
						?>
							<table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-condensed">
								<thead>
									<th width="5%" class=""><?php echo string_get_word('Project ID');?></th>
									<th width="15%" class=""><?php echo string_get_word('Vendor');?></th>
									<th width="15%" class=""><?php echo string_get_word('Project Name');?></th>
									<th width="15%" class=""><?php echo string_get_word('Commercial Name');?></th>
									<th width="10%" class=""><?php echo string_get_word('Model');?></th>
									<th width="10%" class=""><?php echo string_get_word('Consumer/M2M');?></th>
									<th width="10%" class=""><?php echo string_get_word('Last Matching Release');?></th>
									<th width="20%" class=""><?php echo string_get_word('Field Value');?></th>
								</thead>
								<tbody id="content-grid" name="content-grid">
									<?php 
									/**
									* If we have project we show the summary					
									*/
									if( isset($data_projects['parent_child']) ){
										$_x=1;
										foreach( $data_projects['parent_child'] as $_parent_id => $_data )
										{					
											#parent only?
											if ($_data['latest_matching_release']==0) {
												$_project_id = $_parent_id;
												$_latest_matching_release = $_parent_id;
												
												#do we have MRs?
												if ($_data['latest_release']!='') {
													$_latest_release = $_data['unmatch_releases'][$_data['latest_release']];
												}
												else {
													$_latest_release = $_parent_id;
												}
											}
											else {
												$_project_id = $_data['mr'][$_data['latest_matching_release']];
												$_latest_matching_release = $_data['mr'][$_data['latest_matching_release']];
												
												#is the latest release an unmatch release?
												if ($_data['latest_matching_release']!=$_data['latest_release']) {
													$_latest_release = $_data['unmatch_releases'][$_data['latest_release']];
												}
												else {
													$_latest_release = $_data['mr'][$_data['latest_release']];
												}
											}
											
											#get project data
											$_item = $data_projects['projects'][$_project_id];
											
											#get latest release
											$_item['latest_match_release_name'] = $data_projects['projects'][$_latest_matching_release]['release_name'];
											$_item['latest_release_name'] = $data_projects['projects'][$_latest_release]['release_name'];
											
											#check if we have mismsatch on latest release
											if ($_item['latest_match_release_name']!=$_item['latest_release_name']) {
												$_message = string_get_word("This is not the latest release of the project.");
												
												#display latest release value
												$_message .= sprintf( string_get_word("<br/><br/>Latest release %s value:"), $_item['latest_release_name']);
												$_message .= sprintf( string_get_word("<br/>%s"), $_data['latest_release_value']);
												
												$_icon = ' <i class="icon-warning-sign" data-toggle="tooltip" title="'.$_message.'"></i>';
												$_error_class = "error";
											}
											else {
												$_icon = "";
												$_error_class = "";
											}
											
											#if this is multi-brands field, implode the array value into string
											if ($data_selected_item['item_properties']['col_1']['var_type']=='option_brands' OR ($data_selected_item['item_properties']['col_1']['var_type']=='textbox' AND $data_selected_item['item_properties']['col_1']['source'] == 'brands')) {
												$_value_arr = $data_projects['projects_items_value'][$_project_id]['description']['cols']['col_1']['selected_value'];
												$_display_arr = array();
												foreach($_value_arr AS $_brand_key => $_value) {
													if ($_value !='') {
														$_display_arr[] = $data_brands[$_brand_key]['display_name'].'='.$_value;
													}
												}
												$data_projects['projects_items_value'][$_project_id]['description']['cols']['col_1']['selected_value'] = implode("<br/>",$_display_arr);
											}
											?>
											<tr class="info-details" rel="">		
												<td class="link pointer <?php echo $_class;?>" id=""><?php echo $_project_id;?></td>
												<td class="link pointer <?php echo $_class;?>" id=""><?php echo $data_projects['projects'][$_latest_matching_release]['vendor_name'];?></td>
												<td class="link pointer <?php echo $_class;?>" id=""><?php echo $data_projects['projects'][$_latest_matching_release]['project_name'];?></td>
												<td class="link pointer <?php echo $_class;?>" id=""><?php echo $data_projects['projects'][$_latest_matching_release]['commercial_name'];?></td>
												<td class="link pointer <?php echo $_class;?>" id=""><?php echo $data_projects['projects'][$_latest_matching_release]['model_name'];?></td>
												<td class="link pointer <?php echo $_class;?>" id=""><?php echo $data_projects['projects'][$_latest_matching_release]['consumer'];?></td>
												<td class="link pointer <?php echo $_class; echo $_error_class;?>" id=""><?php echo $_item['latest_match_release_name'].$_icon;?></td>
												<td class="link pointer <?php echo $_class;?>" id=""><?php echo $data_projects['projects_items_value'][$_project_id]['description']['cols']['col_1']['selected_value'];?></td>
											</tr>									
										<?php 
												$_x++;
										}#End For each project
									}else{					
										?>
										<tr class="info-details" rel="">
											<td class="link pointer <?php echo $_class;?> center" colspan="10"><?php echo string_get_word('0 projects match the search criterias.');?></td>
										</tr>
										<?php
									}?>					
								</tbody>
								<tfoot>
								
								</tfoot>
							</table>
							<!-- ENDS TABLE-->
						<?php } ?>
					</div>
				</div>				
			</form>
			</div>
			<div class="row-fluid">

			</div>
			<?php template_load( 'footer' ); ?>
			<script>
			$(document).ready(function(){
				/* Enable hover tooltip feature*/
				 $('[data-toggle="tooltip"]').tooltip();   
				/* Date fields */
				$( 'div[id^="dp3-"]' ).datepicker();
				
				//FGI checkbox controls
				//show_all
				$('.fgi_show_all').change(function(e) {
					if($(this).attr('checked')=='checked') {
						//uncheck all other checkboxes
						$('.fgi_bit').removeAttr('checked');
						$('.fgi_exact_match').removeAttr('checked');
						$('input[id="fgi_string_match"]').val('');
					}
				});
				
				//fgi_bit
				$('.fgi_bit').change(function(e) {
					if ($(this).attr('checked')=='checked') {
						//uncheck show_all checkbox
						$('.fgi_show_all').removeAttr('checked');
						$('.fgi_exact_match').removeAttr('checked');
						$('input[id="fgi_string_match"]').val('');
					}
				});
				
				//fgi_exact_match
				$('.fgi_exact_match').change(function(e) {
					if ($(this).attr('checked')=='checked') {
						//uncheck show_all checkbox
						$('.fgi_show_all').removeAttr('checked');
						$('.fgi_bit').removeAttr('checked');
						$('input[id="fgi_string_match"]').val('');
					}
				});
				
				$('input[id="fgi_string_match"]').change(function(e) {
					$('.fgi_exact_match').attr('checked',true);
					
					//uncheck show_all checkbox
					$('.fgi_show_all').removeAttr('checked');
					$('.fgi_bit').removeAttr('checked');
				});
				
				//submit check
				$('.validate_fgi').click(function(e) {
					//are we doing exact match?
					if ($('.fgi_exact_match').attr('checked')=='checked') {
						var fgi_string = $('input[id="fgi_string_match"]').val();
						//replace all space characters
						fgi_string = fgi_string.replace(new RegExp(" ",'g'),"");
						$('input[id="fgi_string_match"]').val(fgi_string);

						//check if the string meets requirements
						// 32 bits long
						if (fgi_string.length !=32) {
							alert("Please input 32 bits binary string.  Example: 01000000 00100100 00000000 00000000.");
							$('input[id="fgi_string_match"]').val('');
							return false;
						}
						
						// only 0 and 1
						if (fgi_string.replace(new RegExp("0",'g'),"").replace(new RegExp("1",'g'),"").length !=0) {
							alert("Please input 32 bits binary string.  Example: 01000000 00100100 00000000 00000000.");
							$('input[id="fgi_string_match"]').val('');
							return false;
						}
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
				
				//text fields existing values list
				
				//multibrand item
				<?php
				if ($data_selected_item['item_properties']['col_1']['var_type'] == 'textbox' AND $data_selected_item['item_properties']['col_1']['source'] =='brands') {
					foreach($data_brands AS $_brand_key =>$_brand_value) { ?>
						var availableSelectedValues_<?php echo $_brand_key;?> = [
						<?php
							$_selected_items = array();
							foreach ($data_selected_item['selected_value_list'][$_brand_key] AS $_id => $_value) {
								$_selected_items[] = trim($_value);
							}
							
							echo '"'.implode('","',$_selected_items).'"';
						?>];
						$( "#item_value_search-<?php echo $_brand_key;?>" ).autocomplete({
						  source: availableSelectedValues_<?php echo $_brand_key;?>
						});					
					<?php 
					}	?>
				<?php 
				} ?>
			
				//single value item
				<?php
				if ($data_selected_item['item_properties']['col_1']['var_type'] == 'textbox' AND $data_selected_item['item_properties']['col_1']['source'] =='') {
				?>
					var availableSelectedValues = [
					<?php
						$_selected_items = array();
						foreach ($data_selected_item['selected_value_list'] AS $_id => $_value) {
							$_selected_items[] = trim($_value);
						}
						
						echo '"'.implode('","',$_selected_items).'"';
					?>];
					$( "#item_value_search" ).autocomplete({
					  source: availableSelectedValues
					});
				<?php 
				} ?>
			  } );
			</script>
			<script src="/pc/javascript/modal.js"></script>
			<script src="/pc/javascript/validations/projectDataValidator.js"></script>
			<script>
				function handleFormValidation() {
					const {isValid, errors} = window.ProjectDataValidator.validate();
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
					
					document.getElementById('form-create').submit();
				}
			</script>
			