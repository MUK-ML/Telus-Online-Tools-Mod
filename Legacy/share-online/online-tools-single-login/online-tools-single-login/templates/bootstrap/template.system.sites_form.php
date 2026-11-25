<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $data_sites;
global $dropdown;

#
template_load( 'header' );
?>
			<div class="">
				<form class="form" name="form-create" id="form-create" action="<?php echo http_get_link('system',array('do' => 'sites'));?>" method="post">
				<?php echo html_input_hiddens( array( _Q_VAR_ID =>(int)$data_sites['site_id'] ) );?>
				<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'save') );?>
				<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
				<input type="hidden" name="token" value="<?php echo htmlspecialchars((string)($_SESSION['csrf_token'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" />
				<!--BREADCRUMB-->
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
					<li class="breadcrumb-item"><a href="<?php echo http_get_link('system',array('do'=>'main'))?>"><?php echo string_get_word('System Tables');?></a></li>	
					<li class="breadcrumb-item"><a href="<?php echo http_get_link('system',array('do'=>'sites'))?>"><?php echo string_get_word('Online Tools');?></a></li>				
					<li class="breadcrumb-item"><?php echo isset($data_sites['site_id']) ? htmlspecialchars((string)$data_sites['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : string_get_word("New Online Tool");?></li>
				</ul>	
				<!--BREADCRUMB END-->
				
				<!--BUTTONS-->
				<div id="fixed-buttons" class="btn-toolbar" role="toolbar" style='padding-bottom: 10px;'>
					<button class="btn btn-primary validate me-2" name="button-save" id="button-save" type="submit" value="submit">Save</button>
					<button class="btn btn-neutral" name="button-cancel" id="button-cancel" type="submit" value="submit">Cancel</button>
				</div>
				<!--BUTTONS ENDS-->
				
				<div class="tabbable"> <!-- Only required for left/right tabs -->
					<ul id="project-tabs" class="nav nav-tabs" role="tablist">
						<li class="nav-item" role="presentation"><a class="nav-link active" href="#tabs-summary" data-bs-toggle="tab" role="tab"><?php echo string_get_word('Online Tool Details');?></a></li>
					</ul>
					<div class="tab-content">
						<div class="tab-pane active" id="tabs-summary">
							<br/>
							<div class="row">
								<div class="col-md-6"><!-- LEFT SIDE-->
									<div class="form-group mb-3">
										<label for="name"><?php echo string_get_word('Name');?><em class="error">*</em></label><br />
										<input class="form-control required" type="text" name="name" value="<?php echo htmlspecialchars((string)($data_sites['name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" id="name" alt="<?php echo string_get_word('Please provide the <b>Online Tool Name</b>.');?>" />
									</div>	
									<div class="form-group mb-3">
										<label for="login_url"><?php echo string_get_word('Single Login URL');?><em class="error">*</em></label><br />
										<input class="form-control required" type="text" name="login_url" value="<?php echo htmlspecialchars((string)($data_sites['login_url'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" id="login_url" alt="<?php echo string_get_word('Please provide the <b>Single Login URL</b>.');?>" />
									</div>
									<div class="form-group mb-3">
										<label for="preference_match"><?php echo string_get_word('Preference Match');?></label><br />
										<input class="form-control" type="text" name="preference_match" value="<?php echo htmlspecialchars((string)($data_sites['preference_match'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" id="preference_match" alt="<?php echo string_get_word('Please provide the <b>Preference</b>.');?>" />
									</div>
									<div class="form-group mb-3">
										<label for="passcode"><?php echo string_get_word('Passcode');?><em class="error">*</em></label><br />
										<input class="form-control required" type="text" name="passcode" value="<?php echo htmlspecialchars((string)($data_sites['passcode'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" id="passcode" alt="<?php echo string_get_word('Please provide the <b>Single Login Passocde</b>.');?>" />
									</div>	
									<div class="form-group mb-3">
										<label for="enabled"><?php echo string_get_word('Enabled');?><em class="error">*</em></label><br />
										<select id="enabled" name="enabled" class="form-select required" alt="<?php echo string_get_word('Please choose an option for <b>Enabled</b>.');?>" >
											<?php foreach( $dropdown['yes_no'] as $_id => $_data ) {?>
												<option value="<?php echo $_id;?>"<?php echo ( ((bool)$_id===(bool)$data_sites['enabled'])?'selected':'');?>><?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
											<?php }?>							
										</select>
									</div>										
								</div><!-- ENDS LEFT SIDE-->
							</div><!-- End row-fluid -->
						</div><!-- End TAB SUMMARY -->					
				  </div><!-- End TAB Content -->		
			  </div><!-- End Tabbable -->		
		  </div><!-- End Class -->						
			<?php template_load( 'footer' );?>
			
<script<?php echo app_script_nonce_attribute();?>>

$(document).ready(function(){	
	$(function() {
		//-----------------------------------------
		// Save button
		//-----------------------------------------
		$('.button-save').each(function() { 
			$(this).click(function( e ) {
				var _selection=false;
				$('#<?php echo _Q_VAR_MODULE;?>').val('system');
				$('#<?php echo _Q_VAR_ACTION;?>').val('sites_save');
				$('#<?php echo _Q_VAR_TASK;?>').val('submit');
				$('#form-create').submit();
				return false;
			});
		});
		
		//-----------------------------------------
		// Cancel button
		//-----------------------------------------
		$('#button-cancel').click(function( e ) {	
			$('#<?php echo _Q_VAR_MODULE;?>').val('system');
			$('#<?php echo _Q_VAR_ACTION;?>').val('sites');
			$('#form-create').submit();
		});
		
		//-----------------------------------------
		// Validate data
		//-----------------------------------------
		$('.validate').click(function(e) { 
			e.preventDefault();
			var _pass = true;
			$('#<?php echo _Q_VAR_TASK;?>').val('submit');
			$('#<?php echo _Q_VAR_ACTION;?>').val('sites_save');
			
			let validationError = false;
			const validationErrorMessage = [];

			// Form fields
			const toolName = $("#name").val().trim();
			const loginUrl = $("#login_url").val().trim();
			const preference_match = $("#preference_match").val().trim();
			const passcode = $("#passcode").val().trim();
			const enabled = $("#enabled").val().trim();
			// Regex patterns
			const toolNameRegex = /^[a-zA-Z0-9-' ]+$/;
			const urlRegex = /https?:\/\/[^\s/$.?#].[^\s]*/i;
			const scriptTagRegex = /<\/?script\b[^<]*>/gi;
			const alphanumericRegex = /^[a-zA-Z0-9-' ]+$/;

			// Helper function to check required fields
			const checkRequired = (field, fieldName) => {
				if (!field) {
					validationError = true;
					validationErrorMessage.push(`${fieldName} is required.`);
					return false;
				}
				return true;
			};

			// Tool name validation
			if (checkRequired(toolName, "Tool name") && !toolNameRegex.test(toolName)) {
				validationError = true;
				validationErrorMessage.push("Invalid tool name. Only alphabets, numbers, spaces, hyphens, and apostrophes are allowed.");
			}

			// Login URL validation
			if (checkRequired(loginUrl, "Single Login URL") && !urlRegex.test(loginUrl)) {
				validationError = true;
				validationErrorMessage.push("Invalid Single Login URL.");
			}
			
			// preference_match validation
			if(preference_match!='' && scriptTagRegex.test(preference_match)) {
				validationError = true;
				validationErrorMessage.push("Invalid tag in Preference Match");
			}

			// passcode validation
			if(checkRequired(passcode, "Passcode") && !alphanumericRegex.test(passcode)) {
				validationError = true;
				validationErrorMessage.push("Invalid value in passcode.  Must be alphanumeric");
			}

			// Enabled/Disabled validation
			if (checkRequired(enabled, "Enabled/Disabled") && enabled !== "0" && enabled !== "1") {
				validationError = true;
				validationErrorMessage.push("Invalid value for Enabled field. Please select Yes/No.");
			}

			if (validationError) {
				const errorHtml = `
					<h3>Validation error:</h3>
					<hr/>
					<ol style="display: flex; flex-direction: column; gap: 1rem; padding-left: 25px; padding-top: 10px;">
						${validationErrorMessage.map((error) => `<li style="font-size: 16px;">${error}</li>`).join('')}
					</ol>
				`;
				appModalAlert(errorHtml);
				return;
			}
			
			$('#form-create').submit();
		});
	});
});

//------------------------------------------------
//	Function to check if a string contains spaces
//	@param target string "s"
//	@return true if the string contains spaces.
//------------------------------------------------
function containSpaces(s) {
    return s.indexOf(' ') >= 0;
};
</script>