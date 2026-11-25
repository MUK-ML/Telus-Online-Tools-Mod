<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $preferences;
global $data_tables;
#
template_load( 'header' );

?>   						

			<div class="row">
				<div class='col-md-12'>
				<?php  if( $message ){ ?>
					<div class="alert alert-warning">
						<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
						<h4 class="alert-heading fs-5"><?php echo string_get_word('System Message');?></h4>
						<?php echo $message;?>
					</div>					
					<div class="clear"></div>
				<?php }?>							
				<ul class="breadcrumb">
					<li class="breadcrumb-item"><?php echo string_get_word('Admin Panel');?></li>
					<li class="breadcrumb-item"><a href="<?php echo http_get_link('system',array('do'=>'main'));?>"><?php echo string_get_word('System Tables');?></a></li>
				</ul>				
				</div>
				
			</div>
			
			<!-- dashboard -->	

			<!-- SYSTEM INFORMATION-->
			<div class='card'>
				<div class="card-header">
					<h3 class="card-title m-0 fs-5"><?php echo string_get_word('System Information');?></h3>
				</div>
				<div class="card-body">			
					<div class="row">
						<div class="col-md-6">
							<div class="row">
								<label class="col-md-5 text-end"><a href="<?php echo http_get_link('system',array('do'=>'sites'));?>"><?php echo string_get_word('Online Tools');?></a>:</label>
								<div class="col-md-7">
									<div class="row">
										<div class="col-md-6">
											<?php echo string_get_word('Active');?> <span class="badge text-bg-success"><?php echo $data_tables['sites']['active'];?></span>
										</div>
										<div class="col-md-6">
											<?php echo string_get_word('Inactive');?> <span class="badge text-bg-danger"><?php echo $data_tables['sites']['inactive'];?></span>
										</div>
									</div>
								</div>
							</div>						
						</div>
						<div class="col-md-6">
							<div class="row">
								<label class="col-md-5 text-end"><a href="<?php echo http_get_link('users',array('do'=>'main'));?>"><?php echo string_get_word('Users');?></a>:</label>
								<div class="col-md-7">
									<div class="row">
										<div class="col-md-6">
											<?php echo string_get_word('Active');?> <span class="badge text-bg-success"><?php echo $data_tables['users']['active'];?></span>
										</div>
										<div class="col-md-6">
											<?php echo string_get_word('Inactive');?> <span class="badge text-bg-danger"><?php echo $data_tables['users']['inactive'];?></span>
										</div>
									</div>
								</div>
							</div>	
						</div>
						<div class="col-md-6">
							<div class="row">
								<label class="col-md-5 text-end"><a href="<?php echo http_get_link('system',array('do'=>'users_groups'));?>"><?php echo string_get_word('Users Groups');?></a>:</label>
								<div class="col-md-7">
									<div class="row">
										<div class="col-md-6">
											<?php echo string_get_word('Active');?> <span class="badge text-bg-success"><?php echo $data_tables['users_groups']['active'];?></span>
										</div>
									</div>
								</div>
							</div>	
						</div>
					</div>
				</div>
			</div>
			<!-- SYSTEM INFORMATION END-->

			<!-- CONFIGURATION SETTINGS-->
			<form method="POST" action="<?php echo http_get_link('system', array('do'=>'config_save')); ?>" id="configForm">
				<?php create_csrf_token(); ?>
				<input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" />
				<div class='card' style="margin-top: 20px;">
					<div class="card-header">
						<div style="display: flex; justify-content: space-between; align-items: center;">
							<h3 class="card-title m-0 fs-5"><?php echo string_get_word('Configuration Settings');?></h3>
							<button type="submit" class="btn btn-sm btn-primary">Save Settings</button>
						</div>
					</div>
					<div class="card-body">
						<div class="row" style="margin-bottom: 15px;">
							<div class="col-md-6">
								<div class="row">
									<label class="col-md-5 text-end">reCAPTCHA Verification:</label>
									<div class="col-md-7">
										<div style="display: flex; align-items: center; gap: 15px;">
											<label class="switch">
												<input type="checkbox" id="check_recaptcha" name="check_recaptcha" value="1"
													<?php echo config_load('check_recaptcha') == 1 ? 'checked' : ''; ?> />
												<span class="slider"></span>
											</label>
											<span class="badge <?php echo config_load('check_recaptcha') == 1 ? 'text-bg-success' : 'text-bg-danger'; ?>">
												<?php echo config_load('check_recaptcha') == 1 ? 'Enabled' : 'Disabled'; ?>
											</span>
										</div>
									</div>
								</div>
							</div>
						</div>
						<div class="row">
							<div class="col-md-6">
								<div class="row">
									<label class="col-md-5 text-end">Application Version:</label>
									<div class="col-md-7">
										<input type="text" id="site_application_version" name="site_application_version" class="form-control"
											placeholder="e.g., v0.26.249" maxlength="50"
											value="<?php echo htmlspecialchars(config_load('site_application_version') ?? '', ENT_QUOTES, 'UTF-8'); ?>" />
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</form>
			<!-- CONFIGURATION SETTINGS END-->

			
			
			<!-- dashboard end -->
					
			<?php template_load( 'footer' ); ?>
		<style>
		.switch {
			position: relative;
			display: inline-block;
			width: 40px;
			height: 24px;
		}

		.switch input {
			opacity: 0;
			width: 0;
			height: 0;
		}

		.slider {
			position: absolute;
			cursor: pointer;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			background-color: #ccc;
			transition: .4s;
			border-radius: 24px;
		}

		.slider:before {
			position: absolute;
			content: "";
			height: 18px;
			width: 18px;
			left: 3px;
			bottom: 3px;
			background-color: white;
			transition: .4s;
			border-radius: 50%;
		}

		input:checked + .slider {
			background-color: #5cb85c;
		}

		input:checked + .slider:before {
			transform: translateX(16px);
		}
		</style>

			<script<?php echo app_script_nonce_attribute();?> type="text/javascript">
			$(document).ready(function(){
				
			});
			</script>