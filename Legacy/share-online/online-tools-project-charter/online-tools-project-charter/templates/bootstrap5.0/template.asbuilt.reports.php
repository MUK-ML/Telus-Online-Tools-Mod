<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $preferences,$Session;

template_load( 'asbuilt.header','bootstrap5.0' );
?>   		

			<!-- BREADCRUMB AND MESSAGES -->
			<div class="breadcrumb-wrapper">
				<div class="container-fluid p-3">
					<nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
						<ol class="breadcrumb m-0 ps-3">
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('asbuilt',array('do'=>'main'));?>">Home</a></li>
							<li class="breadcrumb-item active">Reports</li>
						</ol>
					</nav>

					<?php  if( $message ){ ?>
					<div class="alert alert-warning mt-3">
						<h6 class="alert-heading">System Message</h6>
						<?php echo $message;?>
					</div>
					<?php }?>			
				</div>					
			</div>	
			<!-- END BREADCRUMB AND MESSAGES -->
			
			<!-- LIST ACTION BUTTONS -->
			<div class="container-fluid">
				<div class="row">
					<div class="col-4">
						<!-- legends -->
						<ul>
							<li>Click on the links below to download reports</li>
							<li>Reports will only include projects that received TA in past 7 years</li>
						</ul>
						<!-- END legends -->
					</div>
				</div>
			</div>
			<!-- END LIST ACTION BUTTONS -->
			
			<div class="container m-3" style="text-align: left;">					
				<div class="row">
					<div class="col col-4">
						<ul class="list-group ">
							<li style="background-color: #4b286d;" class="list-group-item active fw-bold" aria-current="true">Consumer</li>
							<li class="list-group-item"><a class="report" href="<?php echo http_get_link('asbuilt',array('do'=>'release_report','years'=>3));?>">Releases Report - past 3 years</a></li>
							<li class="list-group-item"><a class="report" href="<?php echo http_get_link('asbuilt',array('do'=>'release_report','years'=>7));?>">Releases Report - past 7 years</a></li>
						</ul>
					</div>
					<div class="col cols-4">
						<ul class="list-group ">
							<li style="background-color: #4b286d;" class="list-group-item active fw-bold" aria-current="true">IoT</li>
							<li class="list-group-item"><a class="report" href="<?php echo http_get_link('asbuilt',array('do'=>'modules_report','years'=>3));?>">TELUS Approved Modules (Module Only) - past 3 years</a></li>
							<li class="list-group-item"><a class="report" href="<?php echo http_get_link('asbuilt',array('do'=>'modules_report','years'=>7));?>">TELUS Approved Modules (Module Only) - past 7 years</a></li>
							<li class="list-group-item"><a class="report" href="<?php echo http_get_link('asbuilt',array('do'=>'modem_specialty_report','years'=>3));?>">TELUS Approved IoT Devices (Modem and Specialty Only) - past 3 years</a></li>
							<li class="list-group-item"><a class="report" href="<?php echo http_get_link('asbuilt',array('do'=>'modem_specialty_report','years'=>7));?>">TELUS Approved IoT Devices (Modem and Specialty Only) - past 7 years</a></li>
						</ul>
					</div>
					<div class="col cols-4">
						<ul class="list-group ">
							<li style="background-color: #4b286d;" class="list-group-item active fw-bold" aria-current="true">GoDadi</li>
							<li class="list-group-item"><a class="report" href="<?php echo http_get_link('asbuilt',array('do'=>'godadi_production_datalake_report','years'=>7));?>">Device Intelligence Report - Production - past 7 years</a></li>
							<li class="list-group-item"><a class="report" href="<?php echo http_get_link('asbuilt',array('do'=>'godadi_production_datalake_report','years'=>7,'short'=>1));?>">Device Intelligence Report (Short) - Production - past 7 years</a></li>
						</ul>
					</div>
				</div>					
			</div>								
					
			<?php template_load( 'asbuilt.footer','bootstrap5.0' ); ?>
						
			<script type="text/javascript">
			$(document).ready(function(){
				
			});
			</script>	