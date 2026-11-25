<?php
global $data_projects,$data_brands;

#
template_load( 'asbuilt.header','bootstrap5.0' );
?>
			<!-- BREADCRUMB AND MESSAGES -->
			<div class="breadcrumb-wrapper">
				<div class="container-fluid p-3">
					<nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
						<ol class="breadcrumb m-0 ps-3">
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('asbuilt',array('do'=>'main'));?>"><?php echo string_get_word('Home');?></a></li>
							<li class="breadcrumb-item">Details</li>
							<li class="breadcrumb-item active" style="color: #4b286d;">
							<?php 
								#brand
								if ($data_projects['multibrand']=="YES") {
									echo "Multi-Brand";
								}
								else {
									echo $data_brands[$data_projects['brand_supported'][0]]['display_name'];
									
								}

								#vendor model codlename platform								
								echo " ".$data_projects['vendor_name']." ".$data_projects['model_name']." - ".$data_projects['project_name']." - [".$data_projects['app_platform_name'].']';
								
							?>
							</li>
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
			<div class="px-3">
				<!--BODY FLUID CONTAINER-->
				<div class="container-fluid">
					<div class="row">
						<div class="col">
							<ul class="nav nav-tabs" id="main-tab">
							  <li class="nav-item">
								<a class="details-tab nav-link active py-1" id="nav-overview-tab" data-bs-toggle="tab" data-bs-target="#nav-overview" type="button" role="tab" aria-controls="nav-overview" aria-selected="true">Overview</a>
							  </li>
							  <li class="nav-item">
								<a class="details-tab nav-link py-1" id="nav-info-tab" data-bs-toggle="tab" data-bs-target="#nav-info" type="button" role="tab" aria-controls="nav-info" aria-selected="false">Bands Information</a>
							  </li>
							  <li class="nav-item">
								<a class="details-tab nav-link py-1" id="nav-support-tab" data-bs-toggle="tab" data-bs-target="#nav-support" type="button" role="tab" aria-controls="nav-support" aria-selected="false">Support</a>
							  </li>
							</ul>
						</div>
					</div>
					<div class="row">
						<div class="col-2 text-center pt-1">
							<?php
								#GCP storage bucket path
								$cloudThumbsPath = 'uploads/phones/';
								$object = $cloudThumbsPath.$data_projects['image_name'];
								if ($data_projects['image_name']!='') {
									$_file_path = '/pc/cloudObjectData.php?object='. $object;
								}
								else {
									$_file_path = '';
								}
							?>
								<div style="max-width: 200px;">
									<?php if (!empty($_file_path)) { ?>
										<img
											src="<?php echo $_file_path;?>"
											class="img-thumbnail"
											alt="Project image"
											onerror="this.style.display='none';document.getElementById('asbuilt-project-image-fallback').style.display='inline-block';"
										/>
									<?php } ?>
									<i
										id="asbuilt-project-image-fallback"
										class="bi bi-question"
										style="font-size: 100pt;line-height: normal;<?php echo (!empty($_file_path) ? 'display:none;' : 'display:inline-block;');?>"
									></i>
								</div>

						</div>
						<div class="col-10 px-0 py-2">
							<div class="tab-content" id="nav-tabContent">
								<div class="tab-pane fade show active" id="nav-overview" role="tabpanel" aria-labelledby="nav-overview-tab" tabindex="0">
									<h5 style="color: #4b286d;">Summary</h5>
									<!-- SUMMARY -->	
									<table class="table align-middle">
										<tbody>
											<tr>
												<th style="width: 200px;">Codename</th>
												<td><?php echo $data_projects['project_name'];?></td>
												<th style="width: 200px;">Commercial Name</th>
												<td><?php echo $data_projects['commercial_name'];?></td>
												<th style="width: 200px;">Model Name</th>
												<td><?php echo $data_projects['model_name'];?></td>
											</tr>
											<tr>
												<th>Launch Date</th>
												<td><?php 
													#is this array? if so, we go through each brand
													if (is_array($data_projects['launch_date'])) {
														foreach($data_brands AS $_bid => $_bData) {
															if (isset($data_projects['launch_date'][$_bid])) {
																if (!empty(trim($data_projects['launch_date'][$_bid]))) {
																	echo $_bData['display_name'].": ".$data_projects['launch_date'][$_bid].'<br/>';
																}
															}
														}
													}
													else {
														echo $data_projects['launch_date'];
													}
													?>
												</td>
												<th>Device Type</th>
												<td><?php echo $data_projects['device_type'];?></td>
												<th>Vendor</th>
												<td><?php echo $data_projects['vendor_name'];?></td>
											</tr>
											<tr>
												<th>Chipset Make & Model</th>
												<td><?php echo $data_projects['chipset_make'].' '.$data_projects['chipset_model'];?></td>
												<th>Chipset Build ID & Ver.</th>
												<td><?php echo (!empty($data_projects['chipset_build_ID_and_version'])?$data_projects['chipset_build_ID_and_version']:'N/A');?></td>
												<th>Enterprise IPv6</th>
												<td><?php echo $data_projects['ent_ipv6'];?></td>
												
											</tr>
											<tr>
												<th>MOCN</th>
												<td><?php echo $data_projects['mocn'];?></td>
												<th># of PLMN</th>
												<td><?php echo $data_projects['plmn'];?></td>
												<th>TTY</th>
												<td><?php echo $data_projects['tty'];?></td>
											</tr>
											<tr>
												<th>A-GPS</th>
												<td><?php echo $data_projects['a_gps'];?></td>
												<th>HAC</th>
												<td><?php
													#do we have m-rating and t-rating data?
													if (isset($data_projects['hac_m_rating']) AND isset($data_projects['hac_t_rating'])) {
														echo $data_projects['hac_m_rating'].'/'.$data_projects['hac_t_rating'];
													}
													else {
														echo $data_projects['hac'];
													}
													?>
												</td>
												<th>HD Voice</th>
												<td><?php echo $data_projects['hdvoice'];?></td>
												
											</tr>
											<tr>
												<th>LTE 3GPP Release</th>
												<td><?php echo $data_projects['lte_3gpp_release'];?></td>
												<th>
													Highest LTE Category</br>
													Highest UE Category DL</br>
													Highest UE Category UL
												</th>
												<td>
													<?php echo $data_projects['lte_highest_cat'];?></br>
													<?php echo $data_projects['lte_highest_cat_dl'];?></br>
													<?php echo $data_projects['lte_highest_cat_ul'];?>
												</td>
												<th>5G Support</th>
												<td>
												<?php 
													if (is_array($data_projects['nr_bands'])) { 
														echo "Supported";
													}
													else {
														echo "Not Supported";
													}
												?>
												</td>
											</tr>
										</tbody>
									</table>
									<!-- SUMMARY END-->
									
									<!-- RELEASES -->
									<h5 style="color: #4b286d;">Releases</h5>
									<ul class="nav nav-tabs" id="release_tab" role="tablist">
									<?php
										$_counter = 1;
										foreach($data_projects['releases'] AS $_pid => $_rData) { ?>
											<li class="nav-item" role="presentation">
												<a class="releases-tab nav-link <?php echo ($_counter==count($data_projects['releases'])?'active':'');?> py-1" id="nav-rel-<?php echo $_rData['release_id'];?>-tab" data-bs-toggle="tab" data-bs-target="#nav-rel-<?php echo $_rData['release_id'];?>" type="button" role="tab" aria-controls="nav-rel-<?php echo $_rData['release_id'];?>" aria-selected="<?php echo ($_rData['release_id']==0?'true':'false');?>"><?php echo $_rData['release_name'];?></a>
											</li>												
									<?php 
											$_counter++;
										}	?>
									</ul>
									
									<div class="tab-content" id="nav-rel-tabContent">
									<?php
										$_counter = 1;
										foreach($data_projects['releases'] AS $_pid => $_rData) { 
										?>
											<div class="tab-pane fade <?php echo ($_counter==count($data_projects['releases'])?'show active':'');?>" id="nav-rel-<?php echo $_rData['release_id'];?>" role="tabpanel" aria-labelledby="nav-rel-<?php echo $_rData['release_id'];?>-tab" tabindex="0">
												<table class="table">
												<thead >
													<tr >
														<th style="width: 150px;"></th>													
												<?php 
													#loop through all supported brands
													foreach($_rData['brand_supported'] AS $_bKey) {
														echo "<th style='width: 350px;' class='releases text-center border-start' >".$data_brands[$_bKey]['brand_name']."</th>";
													}
												?>
													</tr>
												</thead>
												<tbody>
													<tr>
														<th>Project Tier</th>
														<td class="text-center border-start" colspan="<?php echo count($_rData['brand_supported']);?>"><?php echo $_rData['tier_name'];?></td>
													</tr>
													
													<?php
													if (isset($_rData['hardware_version'])) { ?>
													<tr>
														<th>Hardware Version</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['hardware_version'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['os_version'])) { ?>
													<tr>
														<th>Software Version</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['os_version'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['TA_date'])) { ?>
													<tr>
														<th>TA Sign Off Date</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['TA_date'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['mr_fota_date'])) { ?>
													<tr>
														<th>MR FOTA Date</th>
														<td class="text-center border-start" colspan="<?php echo count($_rData['brand_supported']);?>"><?php echo $_rData['mr_fota_date'];?></td>
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['device_lead'])) { ?>
													<tr>
														<th>Device Lead</th>
														<td class="text-center border-start" colspan="<?php echo count($_rData['brand_supported']);?>"><?php echo $_rData['device_lead'];?></td>
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['svn'])) { ?>
													<tr>
														<th>SVN</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['svn'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['ptcrb_model_number'])) { ?>
													<tr>
														<th>PTCRB Model Number</th>
														<td class="text-center border-start" colspan="<?php echo count($_rData['brand_supported']);?>"><?php echo $_rData['ptcrb_model_number'];?></td>
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['volte'])) { ?>
													<tr>
														<th>VoLTE</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
														<td class="text-center border-start" ><?php echo is_array($_rData['volte'])?$_rData['volte'][$_bKey]:$_rData['volte'];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['volte_roaming'])) { ?>
													<tr>
														<th>VoLTE Roaming</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['volte_roaming'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['vowifi'])) { ?>
													<tr>
														<th>VoWiFi</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['vowifi'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['evs'])) { ?>
													<tr>
														<th>EVS</th>
														<td class="text-center border-start" colspan="<?php echo count($_rData['brand_supported']);?>"><?php echo $_rData['evs'];?></td>
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['vvm'])) { ?>
													<tr>
														<th>VVM</th>
														<td class="text-center border-start" colspan="<?php echo count($_rData['brand_supported']);?>"><?php echo $_rData['vvm'];?></td>
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['wpa'])) { ?>
													<tr>
														<th>WPA</th>
														<td class="text-center border-start" colspan="<?php echo count($_rData['brand_supported']);?>"><?php echo $_rData['wpa'];?></td>
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['stir_shaken'])) { ?>
													<tr>
														<th>STIR-SHAKEN</th>
														<td class="text-center border-start" colspan="<?php echo count($_rData['brand_supported']);?>"><?php echo $_rData['stir_shaken'];?></td>
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['5g_sa_support'])) { ?>
													<tr>
														<th>5G SA Support</th>
														<?php
														if (is_array($_rData['5g_sa_support'])) {
															foreach($_rData['brand_supported'] AS $_bKey) { ?>
																<td class="text-center border-start" ><?php echo $_rData['5g_sa_support'][$_bKey];?></td>
															<?php
															} 
														}
														else { ?>
															<td class="text-center border-start" colspan="<?php echo count($_rData['brand_supported']);?>"><?php echo $_rData['5g_sa_support'];?></td>
														<?php 
														}
														?>	
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['apn_protocol'])) { ?>
													<tr>
														<th>APN Protocol</th>
														<?php
														if (is_array($_rData['apn_protocol'])) {
															foreach($_rData['brand_supported'] AS $_bKey) { ?>
																<td class="text-center border-start" ><?php echo $_rData['apn_protocol'][$_bKey];?></td>
															<?php
															} 
														}
														else { ?>
															<td class="text-center border-start" colspan="<?php echo count($_rData['brand_supported']);?>"><?php echo $_rData['apn_protocol'];?></td>
														<?php 
														}
														?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['android_version'])) { ?>
													<tr>
														<th>Android Version</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['android_version'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['os_version_ios'])) { ?>
													<tr>
														<th>iOS Version</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['os_version_ios'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['os_version_bb'])) { ?>
													<tr>
														<th>BlackBerry Version</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['os_version_bb'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['os_version_wp'])) { ?>
													<tr>
														<th>Windows Phone Version</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['os_version_wp'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['baseband_version_android'])) { ?>
													<tr>
														<th>Baseband Version</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['baseband_version_android'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['baseband_version_ios'])) { ?>
													<tr>
														<th>Baseband Version</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['baseband_version_ios'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['build_number_android'])) { ?>
													<tr>
														<th>Build Number</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['build_number_android'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['build_version_ios'])) { ?>
													<tr>
														<th>Build Version</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['build_version_ios'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['security_patch_level'])) { ?>
													<tr>
														<th>Security Patch Level</th>
														<td class="text-center border-start" colspan="<?php echo count($_rData['brand_supported']);?>"><?php echo $_rData['security_patch_level'];?></td>
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['embedded_module'])) { ?>
													<tr>
														<th>Embedded Module</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['embedded_module'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
													
													<?php
													if (isset($_rData['module_firmware_version'])) { ?>
													<tr>
														<th>Module Firmware Version</th>
														<?php
														foreach($_rData['brand_supported'] AS $_bKey) { ?>
															<td class="text-center border-start" ><?php echo $_rData['module_firmware_version'][$_bKey];?></td>
														<?php
														} ?>														
													</tr>
													<?php } ?>
												</tbody>
												</table>
											</div>
									<?php 
										$_counter++;
										}	?>
									</div>
									<!-- RELEASES END -->									
								</div>
								<div class="tab-pane fade" id="nav-info" role="tabpanel" aria-labelledby="nav-info-tab" tabindex="0">
									<ul class="nav nav-tabs" id="bands-tab">
										 <li class="nav-item">
											<a class="details-tab nav-link py-1 active" id="nav-5g-tab" data-bs-toggle="tab" data-bs-target="#nav-5g" type="button" role="tab" aria-controls="nav-5g" aria-selected="true">5G Bands</a>
										 </li>
										 <li class="nav-item">
											<a class="details-tab nav-link py-1" id="nav-endc-tab" data-bs-toggle="tab" data-bs-target="#nav-endc" type="button" role="tab" aria-controls="nav-endc" aria-selected="false">EN-DC</a>
										 </li>
										<li class="nav-item">
											<a class="details-tab nav-link py-1" id="nav-sa_dl_ca-tab" data-bs-toggle="tab" data-bs-target="#nav-sa_dl_ca" type="button" role="tab" aria-controls="nav-sa_dl_ca" aria-selected="false">SA-CA</a>
										</li>
										<li class="nav-item">
											<a class="details-tab nav-link py-1" id="nav-lte-tab" data-bs-toggle="tab" data-bs-target="#nav-lte" type="button" role="tab" aria-controls="nav-lte" aria-selected="false">LTE Bands</a>
										</li>
										<li class="nav-item">
											<a class="details-tab nav-link py-1" id="nav-ca-tab" data-bs-toggle="tab" data-bs-target="#nav-ca" type="button" role="tab" aria-controls="nav-ca" aria-selected="false">Carrier Aggregation</a>
										</li>									 
									</ul>
									
									<div class="tab-content" id="nav-rel-tabContent">
										<div class="tab-pane fade show active" id="nav-5g" role="tabpanel" aria-labelledby="nav-5g-tab" tabindex="0">
										<?php
											if (is_array($data_projects['nr_bands'])) { ?>
												<table class="table bands">
													<thead >
														<tr>
															<th style="width: 200px;">Band</th>
															<th class="border-start">DSS</th>
														</tr>
													</thead >
													<tbody>
													<?php
														foreach($data_projects['nr_bands']['NR_bands_final'] AS $_bKey => $_bData) {
															echo "<tr>";
															echo "<td>".$_bData['band_name']."</td>";
															echo "<td class='border-start'>".$_bData['dss']."</td>";
															echo "</tr>";
															
														}
													?>
													</tbody>
												</table>
										<?php
											}
											else {
												echo "<div class='p-3'>Not Supported</div>";
											}
										?>
										</div>
										
										<div class="tab-pane fade" id="nav-endc" role="tabpanel" aria-labelledby="nav-endc-tab" tabindex="0">
										<?php
											if (is_array($data_projects['bands_endc'])) { ?>
												<table class="table bands">
													<thead >
														<tr>
															<th style="width: 100px;">Combo Count</th>
															<th class="border-start" style="width: 300px;">EN-DC Config</th>
															<th class="border-start" style="width: 200px;">Uplink EN-DC Config</th>
														<?php
															for($i=1;$i<=$data_projects['bands_endc']['final_fsc_mapping']['max_fsc_mimo_length']; $i++) { ?>
															<th class="border-start" style="width: 200px;">DL <?php echo $i;?>CC</th>
														<?php
															}
														?>
														</tr>
													</thead >
													<tbody>
													<?php
														foreach($data_projects['bands_endc']['ENDC_final'] AS $_bKey => $_bData) {
															echo "<tr class='align-middle'>";
															echo "<td rowspan='".count($_bData['fsc_sets']['fsc_mimo']['fsc_combo'])."'>".$_bData['combo_num']."</td>";
															echo "<td class='border-start' rowspan='".count($_bData['fsc_sets']['fsc_mimo']['fsc_combo'])."'>".$_bData['DL_config']."</td>";
															echo "<td class='border-start' rowspan='".count($_bData['fsc_sets']['fsc_mimo']['fsc_combo'])."'>".$_bData['UL_config']."</td>";
															$_mimo_set_counter = 0;
															foreach($_bData['fsc_sets']['fsc_mimo']['fsc_combo'] AS $_cKey => $_cData) {
																#if this is not the first set, we add a new row
																if ($_mimo_set_counter!=0 ) {
																	echo "<tr>";
																}
																
																foreach($_cData['mimo_set'] AS $_sKey => $_sData) {
																	echo "<td class='border-start' >".$_sData."</td>";
																}
																echo "</tr>";
																$_mimo_set_counter++;
															}									
														}
													?>
													</tbody>
												</table>
										<?php
											}
											else {
												echo "<div class='p-3'>Not Supported</div>";
											}
										?>
										</div>
										
										<div class="tab-pane fade" id="nav-sa_dl_ca" role="tabpanel" aria-labelledby="nav-sa_dl_ca-tab" tabindex="0">
										<?php
											if (is_array($data_projects['bands_sa_dl_ca'])) { ?>
												<table class="table bands">
													<thead >
														<tr>
															<th style="width: 100px;">Combo Count</th>
															<th class="border-start" style="width: 300px;">EN-DC Config</th>
															<th class="border-start" style="width: 200px;">Uplink EN-DC Config</th>
														<?php
															for($i=1;$i<=$data_projects['bands_endc']['final_fsc_mapping']['max_fsc_mimo_length']; $i++) { ?>
															<th class="border-start" style="width: 200px;">DL <?php echo $i;?>CC</th>
														<?php
															}
														?>
														</tr>
													</thead >
													<tbody>
													<?php
														foreach($data_projects['bands_sa_dl_ca']['saDL_final'] AS $_bKey => $_bData) {
															echo "<tr class='align-middle'>";
															echo "<td rowspan='".count($_bData['fsc_sets']['fsc_mimo']['fsc_combo'])."'>".$_bData['combo_num']."</td>";
															echo "<td class='border-start' rowspan='".count($_bData['fsc_sets']['fsc_mimo']['fsc_combo'])."'>".$_bData['DL_config']."</td>";
															echo "<td class='border-start' rowspan='".count($_bData['fsc_sets']['fsc_mimo']['fsc_combo'])."'>".$_bData['UL_config']."</td>";
															$_mimo_set_counter = 0;
															foreach($_bData['fsc_sets']['fsc_mimo']['fsc_combo'] AS $_cKey => $_cData) {
																#if this is not the first set, we add a new row
																if ($_mimo_set_counter!=0 ) {
																	echo "<tr>";
																}
																
																foreach($_cData['mimo_set'] AS $_sKey => $_sData) {
																	echo "<td class='border-start' >".$_sData."</td>";
																}
																echo "</tr>";
																$_mimo_set_counter++;
															}									
														}
													?>
													</tbody>
												</table>
										<?php
											}
											else {
												echo "<div class='p-3'>Not Supported</div>";
											}
										?>
										</div>
										
										<div class="tab-pane fade" id="nav-lte" role="tabpanel" aria-labelledby="nav-lte-tab" tabindex="0">
											<?php
												if (is_array($data_projects['lte_bands'])) { ?>
													<table class="table bands text-center">
														<thead >
															<tr class="text-center">
																<th style="width: 50px;">Band</th>
																<th class="border-start" style="width: 200px;">MIMO<br/><small class="text-body-secondary">(Applies to home bands only)</small></th>
																<th class="border-start">Home</th>
																<th class="border-start">Asia</th>
																<th class="border-start">Europe</th>
																<th class="border-start">USA</th>
															</tr>
														</thead >
														<tbody>
														<?php
															$_check_icon = "<i class='bi-check-circle-fill text-success'></i>";
															foreach($data_projects['lte_bands'] AS $_bKey => $_bData) {
																echo "<tr>";
																echo "<td>B".$_bKey."</td>";
																echo "<td class='border-start'>".(isset($_bData['mimo'])?$_bData['mimo']:'')."</td>";
																echo "<td class='border-start'>".(isset($_bData['home'])?$_check_icon:'')."</td>";
																echo "<td class='border-start'>".(isset($_bData['asia'])?$_check_icon:'')."</td>";
																echo "<td class='border-start'>".(isset($_bData['europe'])?$_check_icon:'')."</td>";
																echo "<td class='border-start'>".(isset($_bData['usa'])?$_check_icon:'')."</td>";
																echo "</tr>";
																
															}
														?>
														</tbody>
													</table>
											<?php
												}
												else {
													echo "<div class='p-3'>Not Supported</div>";
												}
											?>
										</div>
										
										<div class="tab-pane fade" id="nav-ca" role="tabpanel" aria-labelledby="nav-ca-tab" tabindex="0">
										<?php
											if (is_array($data_projects['bands_ca'])) { ?>
												<table class="table bands">
													<thead >
														<tr>
															<th style="width: 50px;">CA# [DL]</th>
															<th class="border-start" style="width: 150px;">CA Combination</th>
															<th class="border-start" style="width: 50px;">BCS</th>
															<th class="border-start" style="width: 50px;">PCC</th>
														<?php
															for($i=1;$i<=$data_projects['bands_ca']['max_mimo_length']; $i++) { ?>
															<th class="border-start" style="width: 100px;">MIMO<?php echo $i;?></th>
														<?php
															}
														?>
														</tr>
													</thead >
													<tbody>
													<?php
														foreach($data_projects['bands_ca']['combos'] AS $_bKey => $_bData) {
															echo "<tr class='align-middle'>";
															echo "<td>".((int)$_bKey+1)."</td>";
															echo "<td class='border-start'>".$_bData['ca_config']."</td>";
															echo "<td class='border-start'>".$_bData['bcs']."</td>";
															echo "<td class='border-start'>".$_bData['pcc']."</td>";
															foreach($_bData['mimo'] AS $_cKey => $_cData) {
																echo "<td class='border-start' >".$_cData."</td>";
															}									
														}
													?>
													</tbody>
												</table>
										<?php
											}
											else {
												echo "<div class='p-3'>Not Supported</div>";
											}
										?>
										</div>
									</div>
								</div>
								<div class="tab-pane fade" id="nav-support" role="tabpanel" aria-labelledby="nav-support-tab" tabindex="0">
									<div class="list-group">
										<a href="#" class="list-group-item list-group-item-action disabled" aria-current="true">
											<h6 class="mb-1">TELUS Support Pages</h6>
										</a>
										<a target="_blank" href="https://mobilityhelp.onesource.tsl.telus.com/content/?tx=3240&topic=equipment" class="list-group-item list-group-item-action">Equipment Lookup</a>
									</div>
									
									<div class="list-group pt-3">
										<a href="#" class="list-group-item list-group-item-action disabled" aria-current="true">
											<h6 class="mb-1">SKU (as per dealer bulletin)</h6>
										</a>
										<a href="#" class="list-group-item list-group-item-action disabled">
											<?php
											if (isset($data_projects['sku'])) {
												$_sku = explode(',',str_replace(" ","",$data_projects['sku']));
												
												echo "<ul class='mb-0'>";
												foreach($_sku AS $_sData) {
													echo "<li>".$_sData."</li>";
												}												
												echo "</ul>";
											}
											else {
												echo "N/A";
											}
											?>
										</a>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>			
			</div>
			<!-- BODY CONTAINER END -->						
			<?php template_load( 'asbuilt.footer','bootstrap5.0' ); ?>
<script>

$(document).ready(function(){

});