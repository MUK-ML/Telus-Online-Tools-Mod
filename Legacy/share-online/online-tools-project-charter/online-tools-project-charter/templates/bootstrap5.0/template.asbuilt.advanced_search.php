<?php
/**
* @version $Id:
* @package 
* @subpackage	Templates
*/
global $data_brands, $data_vendors,$data_platforms,$data_chipset_make,$data_sim_types,$data_lte_categories,$data_lte_categories_dl,$data_lte_categories_ul,$data_tty,$data_hac_t_rating,$data_hac_m_rating;

#
template_load( 'asbuilt.header','bootstrap5.0' );
?>
			<!-- BREADCRUMB AND MESSAGES -->
			<div class="breadcrumb-wrapper">
				<div class="container-fluid p-3">
					<nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
						<ol class="breadcrumb m-0 ps-3">
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('index',array('do'=>'main'));?>"><?php echo string_get_word('Home');?></a></li>
							<li class="breadcrumb-item active">Advanced Search</li>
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
			
			<!--PAGE BODY-->
			<div class="py-0">
				<!--BODY FLUID CONTAINER-->
				<div class="container-fluid p-3">
					<!--USER INFORMATION-->					
					<?php if ($data_users['user_id'] != null) {?>
						<div class="bd-callout">
							<div class="container-fluid">
								<strong><?php echo $data_users['fullname']; ?></strong>
								<i class="bi-grip-vertical"></i>
								<strong><?php echo string_get_word('Account Status');?></strong> : <?php echo (($data_users['enabled']=='1')?"<font color='green'>Active</font>":"<font color='red'>Inactive</font>"); ?>
								<i class="bi-grip-vertical"></i>
								<strong><?php echo string_get_word('Last Login');?></strong> : <?php echo ($data_users['last_activity']==0?"<b><font color='red'>Never logged in</font></b>":"<font color='green'>".date_human_readable($data_users['last_activity'],"date_format_normal_time")."</font>"); ?>
							</div>
						</div>
					<?php } ?>
					<!--USER INFORMATION END-->
				
					<form class="form" name="form" id="form" action="<?php echo http_get_link('asbuilt',array('do'=>'advanced_search'));?>" method="post">
					<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'advanced_search') );?>
					<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
				
					<!--BUTTONS-->
					<div class="p-3">
						<button type="button" class="btn btn-primary" id="search-submit" onclick="handleFormValidation();">Search</button>
						<a href="<?php echo http_get_link('asbuilt',array('do'=>'advanced_search_form'));?>" class="btn btn-secondary" id="">Reset</a>
					</div>
					<!--BUTTONS ENDS-->		

					<!--FORM BODY-->
					<div class="container-fluid">
						<div class="row">
							<div class="col border p-2">
								<div class="row sb-3">
									<label for="device_type" class="col-sm-3 col-form-label">Device Type</label>
									<div class="col-sm-9">
										<select class="form-select" name="device_type" id="device_type" style="vertical-align: middle;">
											<option value="0">Any</option>											
											<option value="Handheld">Handheld</option>
											<option value="Module">Module</option>
											<option value="Specialty">Specialty</option>
											<option value="Modem">Modem</option>
											<option value="Tablet">Tablet</option>
											<option value="MIK">MIK</option>
											<option value="SmartHub">SmartHub</option>
											<option value="SmartWatch">SmartWatch</option>
											<option value="WHP">WHP</option>
										</select>
									</div>									
								</div>
								
								<div class="row sb-3">
									<label for="consumer" class="col-sm-3 col-form-label">Project Type</label>
									<div class="col-sm-9">									
										<select class="form-select" name="consumer" id="consumer" style="vertical-align: middle;">
											<option value="0">Any</option>	
											<option value="consumer">Consumer</option>	
											<option value="M2M">IoT</option>
										</select>
									</div>
								</div>
								
								<div id='vendor-wrapper' class="row sb-3">
									<label for="vendor" class="col-sm-3 col-form-label">Vendor</label>
									<div class="col-sm-9">									
										<select class="form-select" name="vendor" id="vendor" style="vertical-align: middle;">
											<option value="0">Any</option>	
											<?php
												foreach($data_vendors['master'] AS $_vid => $_vData) { ?>
													<option value="<?php echo $_vid;?>"><?php echo $_vData['vendor_name'];?></option>
											<?php } ?>
										</select>
									</div>
								</div>
								<div id='vendor-consumer-wrapper' class="row sb-3" style="display: none;">
									<label for="vendor" class="col-sm-3 col-form-label">Vendor</label>
									<div class="col-sm-9">									
										<select class="form-select" name="vendor-consumer" id="vendor-consumer" style="vertical-align: middle;">
											<option value="0">Any</option>	
											<?php
												foreach($data_vendors['consumer'] AS $_vid => $_vData) { ?>
													<option value="<?php echo $_vid;?>"><?php echo $_vData['vendor_name'];?></option>
											<?php } ?>
										</select>
									</div>
								</div>
								<div id='vendor-m2m-wrapper' class="row sb-3" style="display: none;">
									<label for="vendor" class="col-sm-3 col-form-label">Vendor</label>
									<div class="col-sm-9">									
										<select class="form-select" name="vendor-m2m" id="vendor-m2m" style="vertical-align: middle;">
											<option value="0">Any</option>	
											<?php
												foreach($data_vendors['m2m'] AS $_vid => $_vData) { ?>
													<option value="<?php echo $_vid;?>"><?php echo $_vData['vendor_name'];?></option>
											<?php } ?>
										</select>
									</div>
								</div>
								
								<div class="row sb-3">
									<label for="platform" class="col-sm-3 col-form-label">Platform</label>
									<div class="col-sm-9">									
										<select class="form-select" name="platform" id="platform" style="vertical-align: middle;">
											<option value="0">Any</option>	
											<?php
												foreach($data_platforms AS $_vid => $_vData) { ?>
													<option value="<?php echo $_vid;?>"><?php echo $_vData['app_platform_name'];?></option>
											<?php } ?>
										</select>
									</div>
								</div>
								
								<div class="row sb-3">
									<label for="chipset_make" class="col-sm-3 col-form-label">Chipset Make</label>
									<div class="col-sm-9">									
										<select class="form-select" name="chipset_make" id="chipset_make" style="vertical-align: middle;">
											<option value="">Any</option>	
											<?php
												foreach($data_chipset_make AS $_vid => $_vData) { ?>
													<option value="<?php echo $_vData['vendor_name'];?>"><?php echo $_vData['vendor_name'];?></option>
											<?php } ?>
										</select>
									</div>
								</div>
								
								<div class="row sb-3" >
									<label for="chipset_model" class="col-sm-3 col-form-label">Chipset Model</label>
									<div class="col-sm-9">	
										<input class="form-control" type="text" name="chipset_model" id="chipset_model"/>	
									</div>
								</div>
								
								<div class="row sb-3">
									<label for="sim_type" class="col-sm-3 col-form-label">SIM Type</label>
									<div class="col-sm-9">									
										<select class="form-select" name="sim_type" id="sim_type" style="vertical-align: middle;">
											<option value="0">Any</option>	
											<?php
												foreach($data_sim_types AS $_sData) { ?>
													<option value="<?php echo $_sData;?>"><?php echo $_sData;?></option>
											<?php } ?>
										</select>
									</div>
								</div>
								
								<div class="row sb-3">
									<label for="lte_category" class="col-sm-3 col-form-label">Highest LTE Category</label>
									<div class="col-sm-9">									
										<select class="form-select" name="lte_category" id="lte_category" style="vertical-align: middle;">
											<option value="0">Any</option>	
											<?php
												foreach($data_lte_categories AS $_sData) { ?>
													<option value="<?php echo $_sData;?>"><?php echo $_sData;?></option>
											<?php } ?>
										</select>
									</div>
								</div>
								
								<div class="row sb-3">
									<label for="lte_category_dl" class="col-sm-3 col-form-label">Highest LTE Category DL</label>
									<div class="col-sm-9">									
										<select class="form-select" name="lte_category_dl" id="lte_category_dl" style="vertical-align: middle;">
											<option value="0">Any</option>	
											<?php
												foreach($data_lte_categories_dl AS $_sData) { ?>
													<option value="<?php echo $_sData;?>"><?php echo $_sData;?></option>
											<?php } ?>
										</select>
									</div>
								</div>
								
								<div class="row sb-3">
									<label for="lte_category_ul" class="col-sm-3 col-form-label">Highest LTE Category UL</label>
									<div class="col-sm-9">									
										<select class="form-select" name="lte_category_ul" id="lte_category_ul" style="vertical-align: middle;">
											<option value="0">Any</option>	
											<?php
												foreach($data_lte_categories_ul AS $_sData) { ?>
													<option value="<?php echo $_sData;?>"><?php echo $_sData;?></option>
											<?php } ?>
										</select>
									</div>
								</div>
								
								<div class="row mb-3">
									<label for="tty" class="col-sm-3 col-form-label">TTY</label>
									<div class="col-sm-9">									
										<select class="form-select" name="tty" id="tty" style="vertical-align: middle;">
											<option value="0">Any</option>	
											<?php
												foreach($data_tty AS $_sData) { ?>
													<option value="<?php echo $_sData;?>"><?php echo $_sData;?></option>
											<?php } ?>
										</select>
									</div>
								</div>								
								
								<div class="row mb-3">
									<label for="hac" class="col-sm-3 col-form-label">HAC</label>
									<div class="col-sm-9">		
										<div class="row">
											<label for="hac_m_rating" class="col-sm-2 col-form-label">M Rating</label>
											<div class="col-sm-10">									
												<select class="form-select" name="hac_m_rating" id="hac_m_rating" style="vertical-align: middle;">
													<option value="0">Any</option>	
													<?php
														foreach($data_hac_m_rating AS $_sData) { ?>
															<option value="<?php echo $_sData;?>"><?php echo $_sData;?></option>
													<?php } ?>
												</select>
											</div>
										</div>
										<div class="row">
											<label for="hac_t_rating" class="col-sm-2 col-form-label">T Rating</label>
											<div class="col-sm-10">									
												<select class="form-select" name="hac_t_rating" id="hac_t_rating" style="vertical-align: middle;">
													<option value="0">Any</option>	
													<?php
														foreach($data_hac_t_rating AS $_sData) { ?>
															<option value="<?php echo $_sData;?>"><?php echo $_sData;?></option>
													<?php } ?>
												</select>
											</div>
										</div>
									</div>
								</div>
							</div>
							
							<div class="col border p-3">
								<div class="row mb-3 ">
									<label for="vowifi" class="col-sm-3 col-form-label">VoWiFi</label>
									<div class="col-sm-9">		
										<div class="row">
										<?php
											foreach($data_brands AS $_bid => $_bData) { ?>
											<label for="vowifi" class="col-sm-3 col-form-label"><?php echo $_bData['display_name'];?></label>
											<div class="col-sm-9">
												<select class="form-select" name="vowifi-<?php echo $_bData['brand_id'];?>" id="vowifi-<?php echo $_bData['brand_id'];?>" style="vertical-align: middle;">
													<option value="0">Any</option>	
													<option value="Yes">Yes</option>	
													<option value="No">No</option>	
												</select>
											</div>
										<?php }?>
										</div>
									</div>
								</div>
								
								<div class="row mb-3">
									<label for="volte" class="col-sm-3 col-form-label">VoLTE</label>
									<div class="col-sm-9">		
										<div class="row">
										<?php
											foreach($data_brands AS $_bid => $_bData) { ?>
											<label for="volte" class="col-sm-3 col-form-label"><?php echo $_bData['display_name'];?></label>
											<div class="col-sm-9">
												<select class="form-select" name="volte-<?php echo $_bData['brand_id'];?>" id="volte-<?php echo $_bData['brand_id'];?>" style="vertical-align: middle;">
													<option value="0">Any</option>	
													<option value="Supported">Supported</option>	
													<option value="Supported in Future MR">Supported in Future MR</option>	
													<option value="Not Supported">Not Supported</option>	
												</select>
											</div>
										<?php }?>
										</div>
									</div>
								</div>
								
								<div class="row mb-3">
									<label for="volte" class="col-sm-3 col-form-label">VoLTE Roaming</label>
									<div class="col-sm-9">		
										<div class="row">
										<?php
											foreach($data_brands AS $_bid => $_bData) { ?>
											<label for="volte_roaming" class="col-sm-3 col-form-label"><?php echo $_bData['display_name'];?></label>
											<div class="col-sm-9">
												<select class="form-select" name="volte_roaming-<?php echo $_bData['brand_id'];?>" id="volte_roaming-<?php echo $_bData['brand_id'];?>" style="vertical-align: middle;">
													<option value="0">Any</option>	
													<option value="Supported">Supported</option>	
													<option value="Supported in Future MR">Supported in Future MR</option>	
													<option value="Not Supported">Not Supported</option>	
												</select>
											</div>
										<?php }?>
										</div>
									</div>
								</div>
								
								<div class="row mb-3">
									<label for="5g_sa" class="col-sm-3 col-form-label">5G SA Support</label>
									<div class="col-sm-9">		
										<div class="row">
										<?php
											foreach($data_brands AS $_bid => $_bData) { ?>
											<label for="5g_sa" class="col-sm-3 col-form-label"><?php echo $_bData['display_name'];?></label>
											<div class="col-sm-9">
												<select class="form-select" name="5g_sa-<?php echo $_bData['brand_id'];?>" id="5g_sa-<?php echo $_bData['brand_id'];?>" style="vertical-align: middle;">
													<option value="0">Any</option>	
													<option value="Yes">Yes</option>	
													<option value="No">No</option>	
												</select>
											</div>
										<?php }?>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
					<!--FORM BODY END-->
				</div>
				<!--FLUID BODY CONTAINER END-->
		  </div>
		  <!-- BODY CONTAINER END -->						
			<?php template_load( 'asbuilt.footer','bootstrap5.0' ); ?>		
<script>

$(document).ready(function(){
	//change vendor selection option
	$('#consumer').change(function() {
		var _selection = $(this).val();
		
		if (_selection=='consumer') {
			$('#vendor-wrapper').hide();
			$('#vendor-consumer-wrapper').show();
			$('#vendor-m2m-wrapper').hide();
		}
		else if(_selection=='M2M') {
			$('#vendor-wrapper').hide();
			$('#vendor-consumer-wrapper').hide();
			$('#vendor-m2m-wrapper').show();
		}
		else {
			$('#vendor-wrapper').show();
			$('#vendor-consumer-wrapper').hide();
			$('#vendor-m2m-wrapper').hide();
		}
	});
	
});

</script>
<script src="/pc/javascript/modal.js"></script>
<script src="/pc/javascript/validations/searchAdvanceAsbuilt.js"></script>
<script>
	function handleFormValidation() {
		const {isValid, errors} = window.SearchAdvanceAsbuilt.validate();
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

		document.getElementById('form').submit();
	}
</script>