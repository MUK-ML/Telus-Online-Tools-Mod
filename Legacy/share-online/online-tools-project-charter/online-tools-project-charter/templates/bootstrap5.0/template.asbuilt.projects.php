<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $preferences,$pagination,$hiddens;
global $data_projects,$data_asbuilt_projects,$data_brands,$data_vendors,$data_advanced_search_criterias;
#
template_load( 'asbuilt.header','bootstrap5.0' );
#Some variables
$_f_cols 		= $parent->_f_columns;
$_f_default = (int)$parent->_f_default;	
$_f_order 	= $parent->_f_order;
$_extra_url = array();

?>   
			<!-- BREADCRUMB AND MESSAGES -->
			<div class="breadcrumb-wrapper">
				<div class="container-fluid p-3">
					<nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
						<ol class="breadcrumb m-0 ps-3">
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('asbuilt',array('do'=>'main'));?>">Home</a></li>
							<li class="breadcrumb-item active" ><a href="<?php echo http_get_link('asbuilt',array('do'=>'projects'));?>">Projects</a></li>
						</ol>
					</nav>
					
					<?php  if( $message ){ ?>
					<div class="alert alert-warning mt-3">
						<h6 class="alert-heading">System Message</h6>
						<?php echo $message;?>
					</div>					
					<div class="clear"></div>
				<?php }?>			
				</div>					
			</div>	
			<!-- END BREADCRUMB AND MESSAGES -->
			
			<div class="py-0">
				<div class="container-fluid p-3">
					
					<div class="container-fluid">
						<div class="row">
							<div class="col-12">
								<!-- FILTERS -->
								<form id="search-form" action="<?php echo http_get_link('asbuilt',array('do'=>'search'));?>" method="post">
									<input type="hidden" name="filter" id="filter" value="true" />
									<div class="input-group mb-3">										
										<label class="input-group-text" for="filter-vendor-consumer">Vendor</label>
										<select class="form-select" name="filter-vendor-consumer" id="filter-vendor-consumer" style="vertical-align: middle;">
											<option value="0">---Consumer---</option>	
											<?php
												foreach($data_vendors['consumer'] AS $_vid => $_vData) { ?>
													<option value="<?php echo $_vid;?>" <?php echo (http_get_var('filter-vendor-consumer') == $_vid?'selected':'');?>><?php echo $_vData['vendor_name'];?></option>
											<?php } ?>
										</select>	
										<select class="form-select" name="filter-vendor-m2m" id="filter-vendor-m2m" style="vertical-align: middle;">
											<option value="0">---IoT---</option>	
											<?php
												foreach($data_vendors['m2m'] AS $_vid => $_vData) { ?>
													<option value="<?php echo $_vid;?>" <?php echo (http_get_var('filter-vendor-m2m') == $_vid?'selected':'');?>><?php echo $_vData['vendor_name'];?></option>
											<?php } ?>
										</select>											
										
										<label class="input-group-text" for="filter-device_type">Device Type</label>
										<select class="form-select" name="filter-device_type" id="filter-device_type" style="vertical-align: middle;">
											<option value="0">All</option>											
											<option value="Handheld" <?php echo (http_get_var('filter-device_type') == 'Handheld'?'selected':'');?>>Handheld</option>
											<option value="Module" <?php echo (http_get_var('filter-device_type') == 'Module'?'selected':'');?>>Module</option>
											<option value="Specialty" <?php echo (http_get_var('filter-device_type') == 'Specialty'?'selected':'');?>>Specialty</option>
											<option value="Modem" <?php echo (http_get_var('filter-device_type') == 'Modem'?'selected':'');?>>Modem</option>
											<option value="Tablet" <?php echo (http_get_var('filter-device_type') == 'Tablet'?'selected':'');?>>Tablet</option>
											<option value="MIK" <?php echo (http_get_var('filter-device_type') == 'MIK'?'selected':'');?>>MIK</option>
											<option value="SmartHub" <?php echo (http_get_var('filter-device_type') == 'SmartHub'?'selected':'');?>>SmartHub</option>
											<option value="SmartWatch" <?php echo (http_get_var('filter-device_type') == 'SmartWatch'?'selected':'');?>>SmartWatch</option>
											<option value="WHP" <?php echo (http_get_var('filter-device_type') == 'WHP'?'selected':'');?>>WHP</option>
										</select>
										
										
										
										<label class="input-group-text" for="filter-project_name">Project Name</label>											
										<input autocomplete="off" type="text" class="form-control" name="filter-project_name" id="filter-project_name" value="<?php echo http_get_var('filter-project_name');?>" placeholder="Any">
										
										<label class="input-group-text" for="filter-model_name">Model</label>
										<input autocomplete="off" type="text" class="form-control" name="filter-model_name" id="filter-model_name" value="<?php echo http_get_var('filter-model_name');?>" placeholder="Any">
										<button type="button" class="btn btn-primary" id="search-submit" onclick="handleFormValidation();">Search</button>
										<a href="<?php echo http_get_link('asbuilt',array('do'=>'projects'));?>" class="btn btn-secondary" id="search-clear">Reset</a>
									</div>
								</form>
								<!-- END FILTERS -->
							</div>
						</div>
					</div>						
										
					<!-- LIST ACTION BUTTONS -->
					<div class="container-fluid">
						<div class="row">
							<div class="col-4">
								<!-- legends -->
								<ul>
									<li><i class="bi-calendar3" ></i> Date added on As-Built Database</li>
									<?php
										if ($preferences['group_preferences']['asbuilt']['show_hidden_projects'] == 1) { ?>
											<li><i class="bi-eye-slash" style="color: red;"></i> Hidden from team members outside of D&A</li>
									<?php } ?>
								</ul>
								<!-- END legends -->
							</div>
							<div class="col-4 text-center">
								<?php
									if (http_get_var('filter')==true OR $_POST['do']=='advanced_search') { ?>
										<h6>( <?php echo count($data_projects);?> projects found )</h6>
								<?php
									}
								?>
							</div>
							<div class="col-3 offset-1">
								
								<?php
								if ($_POST['do']=='advanced_search') { ?>
									<div class="accordion accordion-flush" id="advancedSearchCriterias" >
										<div class="accordion-item ">
											<h2 class="accordion-header">
												<button class="accordion-button p-2 border-0" style="color: #4b286d;background-color: #F5FFFA;" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
													Advanced Search Criteria
												</button>
											</h2>
											<div id="collapseOne" class="accordion-collapse collapse show"  style="background-color: #F5FFFA;" data-bs-parent="#advancedSearchCriterias">
												<div class="accordion-body p-0">
													<ul class="py-1 m-0">
													<?php
														foreach($data_advanced_search_criterias AS $_str) {
															echo "<li>".$_str."</li>";
														}
													?>
													</ul>
												</div>
											</div>
										</div>
									</div>									
								<?php
								} else { ?>
									<nav aria-label="Page navigation example">
										<?php bootstrap_html_pagination( $pagination );?>
									</nav>
								<?php } ?>
							</div>
						</div>
					</div>
					<!-- END LIST ACTION BUTTONS -->
					
					<?php
					if ($_POST['do']=='advanced_search') { ?>
					
						<!-- STARTS LIST TABLE -->
						<table class="table table-hover project-list text-center align-middle">
							<thead >
								<tr>
									<th style="width: 100px;">&nbsp;</th>
									<th style="width: 150px;">Vendor</th>
									<th style="width: 150px;">Commercial name</th>
									<th style="width: 150px;">Codename</th>
									<th style="width: 150px;">Model</th>
									<th style="width: 150px;">Chipset</th>	
									<th>5G Support</th>	
									<th>Highest LTE Cat. DL</th>
									<th>Highest LTE Cat. UL</th>									
									<th>Date Added</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach($data_projects AS $_pid => $_pData) { ?>
									
									<tr style="cursor: pointer;" onclick="window.location='<?php echo http_get_link('asbuilt',array('do'=>'details','id'=>$_pData['asbuilt_project_id']));?>'">
										<td>										
											<?php 
												#GCP storage bucket path
												$cloudThumbsPath = 'uploads/phones/';
												$object = $cloudThumbsPath.$_pData['image_name'];
												if ($_pData['image_name']!='') {
													$_file_path = '/pc/cloudObjectData.php?object='. $object;
												}
												else {
													$_file_path = '';
												}
												
												?>
												<?php if (!empty($_file_path)) { ?>
													<img src="<?php echo $_file_path;?>" style="height: 70px;max-width: 100px;" alt="Project image" onerror="this.style.display='none';if(this.nextElementSibling){this.nextElementSibling.style.display='inline-block';}">
												<?php } ?>
												<i class="bi bi-question" style="font-size: 50pt;vertical-align: text-top;line-height: 1rem;<?php echo (!empty($_file_path) ? 'display:none;' : 'display:inline-block;');?>"></i>
										</td>
										<td class="align-items-center">
											<?php 
												echo $_pData['vendor_name'];
												
												#is this hidden project?
												if ($_pData['display_to_external_team']=="No") {
													echo ' <i class="bi-eye-slash" style="color: red;"></i>';
												}												
											?> 	
										</td>
										<td>
											<?php echo $_pData['commercial_name'];?>
										</td>
										<td>
											<?php echo $_pData['project_name'];?>
										</td>
										<td>
											<?php echo $_pData['model_name'];?>
										</td>
										<td>
											<?php echo $_pData['chipset_make'].' '.$_pData['chipset_model'];?>
										</td>
										<td>
											<?php echo (isset($_pData['5g_support'])?$_pData['5g_support']:'N/A');?>
										</td>
										<td>
											<?php echo (isset($_pData['lte_cat_dl'])?$_pData['lte_cat_dl']:'N/A');?>
										</td>
										<td>
											<?php echo (isset($_pData['lte_cat_ul'])?$_pData['lte_cat_ul']:'N/A');?>
										</td>
										<td>
											<?php echo $_pData['asbuilt_project_date_added'];?>
										</td>
									</tr>									
								<?php } ?>
							</tbody>
						</table>
						<!--END LIST TABLE-->
					<?php } 
					else {
					?>
						<!-- STARTS TILE GRID -->
						<div class="container" style="max-width: 100%;text-align: center;">
							<div class="row" >
								<?php foreach($data_projects AS $_pid => $_pData) { ?>
									<div class="col-3 border border-secondary-subtle p-3" >
										<a href="<?php echo http_get_link('asbuilt',array('do'=>'details','id'=>$_pData['asbuilt_project_id']));?>" style="text-decoration: none;color: #212529;">
										<div class="row row-cols-2" >
											<div class="col-4">
												
											<?php 
												#GCP storage bucket path
												$cloudThumbsPath = 'uploads/phones/';
												$object = $cloudThumbsPath.$_pData['image_name'];
												if ($_pData['image_name']!='') {
													$_file_path = '/pc/cloudObjectData.php?object='. $object;
												}
												else {
													$_file_path = '';
												}
											?>
											<?php if (!empty($_file_path)) { ?>
												<img src="<?php echo $_file_path;?>" style="width: 100%;" alt="Project image" onerror="this.style.display='none';if(this.nextElementSibling){this.nextElementSibling.style.display='inline-block';}">
											<?php } ?>
											<i class="bi bi-question" style="font-size: 70pt;vertical-align: text-top;<?php echo (!empty($_file_path) ? 'display:none;' : 'display:inline-block;');?>"></i>
											</div>
											<div class="col-8 text-start">
												
													<h6>
													<?php 
														echo $_pData['vendor_name'];
														
														#is this hidden project?
														if ($_pData['display_to_external_team']=="No") {
															echo ' <i class="bi-eye-slash" style="color: red;"></i>';
														}												
													?> 												
													</h6>
													<?php
														#is this multi-brand project?
														if ($_pData['multibrand']=="YES") { ?>
															<div style="font-weight: bold;">Multi-Brand</div>
														<?php } 
														#print all supported brands
														$_brands_arr = explode("::",$_pData['brand_supported']);

														foreach($_brands_arr AS $_bid => $_bData) { ?>
															<div><?php echo $data_brands[$_bData]['display_name'];?></div>
														<?php }												
														?>
													<div style="font-weight: bold;">Commercial Name</div>
													<div><?php echo $_pData['commercial_name'];?></div>
													<div style="font-weight: bold;">Codename</div>
													<div ><?php echo $_pData['project_name'];?></div>
													<div style="font-weight: bold;">Model</div>
													<div ><?php echo $_pData['model_name'];?></div>
													<div ><i class="bi-calendar3"></i> <?php echo $_pData['asbuilt_project_date_added'];?></div>
											</div>
										</div>
										</a>
									</div>
								<?php } ?>
								</div>
							</div>
						</div>
						<!--END TILE GRID-->
					<?php } ?>
				</div>
			</div>	
			<?php template_load( 'asbuilt.footer','bootstrap5.0' ); ?>
			
			<script type="text/javascript">
			$(document).ready(function(){
				/*vendor filter*/
				$('#filter-vendor-m2m').change(function() {
					var selected_val = $(this).val();
					
					if (selected_val != 0) {
						//reset IoT selection
						$('#filter-vendor-consumer').val(0).change();
					}
				});
				
				$('#filter-vendor-consumer').change(function() {
					var selected_val = $(this).val();
					
					if (selected_val != 0) {
						//reset IoT selection
						$('#filter-vendor-m2m').val(0).change();
					}
				});
			});
			</script>	
			<script src="/pc/javascript/modal.js"></script>
			<script src="/pc/javascript/validations/searchAsbuilt.js"></script>
			<script>
				function handleFormValidation() {
					const {isValid, errors} = window.SearchAsbuilt.validate();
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

					document.getElementById('search-form').submit();
				}
			</script>