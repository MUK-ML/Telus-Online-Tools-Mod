<?php
/**
* @version $Id: template.index.categories_items.form.php
* @package Project Charter
* @subpackage	Templates
*/
global $message,$Session;
global $data_category_item;
global $dropdown,$data_tiers,$data_platforms,$data_device_categories;

#
template_javascript_load( array( _JS_FILE_JQUERY_QTIPS ) );
template_css_load( array( 'jquery.qtip.min.css' ),_JS_FILE_JQUERY_QTIPS );
template_load( 'header' );
?>
<?php  if( $message ){ ?>
				<div class="alert alert-block">
					<a class="close" data-dismiss="alert" href="#">x</a>
					<h4 class="alert-heading"><?php echo string_get_word('System Message');?></h4>
					<?php echo $message;?>
				</div>					
				<div class="clear"></div>
			<?php }?>
			<div class="">
				<form class="form-inline" name="form-create" id="form-create" action="<?php echo http_get_link('index',array());?>" method="post">
				<?php echo html_input_hiddens( array( _Q_VAR_ID =>(int)$data_category_item['item_id'] ) );?>
				<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'save') );?>
				<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
				<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
				<div class="row-fluid">
					<div class="subnav" id="fixed-buttons">			
						<div class="span12">
							<button class="btn btn-primary" name="button-save" type="button" value="submit" onclick="handleFormValidation()"><i class="icon-envelope icon-white"></i> Save</button>
							<button class="btn" name="button-cancel" id="button-cancel" type="submit" value="submit">Cancel</button>
						</div><!--End span 10-->
					</div>
				</div><!--End row fluid-->
				<div class="clear"><br /></div>
					
				<div class="tabbable"> <!-- Only required for left/right tabs -->
					<ul id="project-tabs" class="nav nav-tabs">
						<li class="active"><a href="#tabs-summary" data-toggle="tab"><?php echo string_get_word('Category Item Details');?></a></li>
					</ul>
					<div class="tab-content">
						<div class="tab-pane active" id="tabs-summary">
							<div class="row-fluid">
								<div class="span12">
									<div class="span6"><!-- LEFT SIDE-->
										<div class="control-group">
											<label class="control-label" for="item_name"><?php echo string_get_word('Item Name');?><em class="error">*</em></label><br />
											<input class="input-xxlarge required" type="text" name="item_name" value="<?php echo $data_category_item['item_name'];?>" id="item_name" alt="<?php echo string_get_word('Please provide the <b>Item Name</b>.');?>" />				
										</div>
										<div class="control-group">
											<label class="control-label" for="category_id"><?php echo string_get_word('Category');?><em class="error">*</em></label><br />
											<select id="category_id" name="category_id" class="input-xxlarge required" alt="<?php echo string_get_word('Please choose an option for <b>Category</b>.');?>" >
												<option value="0"><?php echo string_get_word('Please Select an option');?></option>
												<?php foreach( $dropdown['data_categories'] as $_id => $_data ) {?>
													
														<option value="<?php echo $_id;?>"<?php echo ( ($_id==$data_category_item['category_id'])?'selected':'');?>>
													
													<?php echo $_data['tab'].' :: '.$_data['category_name'];?><?php echo string_get_word('system_white_space');?></option>
												<?php }?>							
											</select>
										</div>
										<div class="control-group">
											<label class="control-label" for="description"><?php echo string_get_word('Description');?><em class="error">*</em></label><br />
											<input class="input-xxlarge required" type="text" name="description" value='<?php echo $data_category_item['item_description'];?>' id="description" alt="<?php echo string_get_word('Please provide the <b>Description</b>.');?>" />				
										</div>
										<div class="control-group">
											<label class="control-label" for="properties"><?php echo string_get_word('Properties <i>( Developer Field.  DO NOT ALTER )</i>');?><em class="error">*</em></label><br />
											<input class="input-xxlarge required" type="text" name="properties" value='<?php echo $data_category_item['item_properties'];?>' id="properties" alt="<?php echo string_get_word('Please provide the <b>Properties</b>.  This is developer field, please do not alter.');?>" <?php echo ($data_category_item['item_properties']!='')?'readonly':'';?> />				
										</div>
										<div class="control-group">
											<label class="control-label" for="tiers"><?php echo string_get_word('Tiers');?><em class="error">*</em></label><br />
											<?php foreach ($data_tiers AS $_id => $_data) { ?>
												<label class="checkbox">
												<input name="tiers[]" type="checkbox" value="<?php echo $_data['bits'];?>" 
												<?php echo (((int)$data_category_item['tiers'] & (int)$_data['bits']) != "0")?'checked':'';?> />
												<?php echo $_data['tier_name'];?>
												</label>
												<br/>												
											<?php } ?>
										</div>
										<div class="control-group">
											<label class="control-label" for="device_categories"><?php echo string_get_word('Device Categories');?><em class="error">*</em></label><br />
											<?php foreach ($data_device_categories AS $_id => $_data) { ?>
												<label class="checkbox">
												<input name="device_categories[]" type="checkbox" value="<?php echo $_data['bits'];?>" 
												<?php echo (((int)$data_category_item['device_categories'] & (int)$_data['bits']) != "0")?'checked':'';?> />
												<?php echo $_data['device_category_name'];?>
												</label>
												<br/>												
											<?php } ?>
										</div>
										<div class="control-group">
											<label class="control-label" for="platforms"><?php echo string_get_word('Platforms');?><em class="error">*</em></label><br />
											<?php foreach ($data_platforms AS $_id => $_data) { ?>
												<label class="checkbox">
												<input name="platforms[]" type="checkbox" value="<?php echo $_data['bits'];?>" 
												<?php echo (((int)$data_category_item['platforms'] & (int)$_data['bits']) != "0")?'checked':'';?> />
												<?php echo $_data['app_platform_name'];?>
												</label>
												<br/>												
											<?php } ?>
										</div>
										<div class="control-group">
											<label class="control-label" for="mandatory"><?php echo string_get_word('Mandatory');?><em class="error"></em></label><br />
											<select id="mandatory" name="mandatory" class="input-medium" alt="<?php echo string_get_word('Please choose an option for <b>mandatory</b>.');?>" >
												<option value="0" <?php echo ( ($data_category_item['mandatory']==0)?'selected':'');?>><?php echo string_get_word("No");?></option>
												<option value="1" <?php echo ( ($data_category_item['mandatory']==1)?'selected':'');?>><?php echo string_get_word("Yes");?></option>						
											</select>
										</div>
										<div class="control-group">
											<label class="control-label" for="data_verification"><?php echo string_get_word('Data Verification (PC-V)');?><em class="error"></em></label><br />
											<select id="data_verification" name="data_verification" class="input-medium" alt="<?php echo string_get_word('Please choose an option for <b>Data Verification</b>.');?>" >
												<option value="0" <?php echo ( ($data_category_item['data_verification']==0)?'selected':'');?>><?php echo string_get_word("No");?></option>
												<option value="1" <?php echo ( ($data_category_item['data_verification']==1)?'selected':'');?>><?php echo string_get_word("Yes");?></option>						
											</select>
										</div>
										<!-- Audit data mandatory field -->
										<div class="control-group">
											<label class="control-label" for="audit_data_verification"><?php echo string_get_word('Audit Data (Mandatory)');?><em class="error"></em></label><br />
											<select id="audit_data_verification" name="audit_data_verification" class="input-medium" alt="<?php echo string_get_word('Please choose an option for <b>Audit Data</b>.');?>" >
												<option value="0" <?php echo ( ($data_category_item['audit_data_verification']==0)?'selected':'');?>><?php echo string_get_word("No");?></option>
												<option value="1" <?php echo ( ($data_category_item['audit_data_verification']==1)?'selected':'');?>><?php echo string_get_word("Yes");?></option>						
											</select>
										</div>
										<!-- MR ONLY field -->
										<div class="control-group">
											<label class="control-label" for="mr_only"><?php echo string_get_word('MR Only');?><em class="error"></em></label><br />
											<select id="mr_only" name="mr_only" class="input-medium" alt="<?php echo string_get_word('Please choose an option for <b>MR Only</b>.');?>" >
												<option value="0" <?php echo ( ($data_category_item['mr_only']==0)?'selected':'');?>><?php echo string_get_word("No");?></option>
												<option value="1" <?php echo ( ($data_category_item['mr_only']==1)?'selected':'');?>><?php echo string_get_word("Yes");?></option>		
											</select>
										</div>
										<div class="control-group">
											<label class="control-label" for="enabled"><?php echo string_get_word('Status');?><em class="error"></em></label><br />
											<select id="enabled" name="enabled" class="input-medium" alt="<?php echo string_get_word('Please choose an option for <b>Status</b>.');?>" >
												<?php foreach( $dropdown['data_enabled'] as $_id => $_data ) {?>
													<?php if ($data_category_item['item_id'] == null) {?>
														<option value="<?php echo $_id;?>"<?php echo ( ($_id==$data_category_item['enabled'])?'':'selected');?>>
													<?php } else {?>
														<option value="<?php echo $_id;?>"<?php echo ( ($_id==$data_category_item['enabled'])?'selected':'');?>>
													<?php }?>
													<?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
												<?php }?>							
											</select>
										</div>												
									</div><!-- ENDS LEFT SIDE-->
													
									<div class="span6"><!-- RIGHT SIDE-->
										
											
									</div><!-- End RIGHT SIDE-->
							</div><!-- End row-fluid -->
						</div><!-- End TAB SUMMARY -->					
				  </div><!-- End TAB Content -->		
			  </div><!-- End Tabbable -->		
		  </div><!-- End Class -->						
			<?php template_load( 'footer' );?>
			
<script>

$(document).ready(function(){
	
	
	$(function() {
	
		
		//-----------------------------------------
		// Save button
		//-----------------------------------------
		$('.button-save').each(function() { 
			$(this).click(function( e ) {
				var _selection=false;
				$('#<?php echo _Q_VAR_TASK;?>').val('save');
				$('#form-create').submit();
				return false;
			});
		});
		
		//-----------------------------------------
		// Cancel button
		//-----------------------------------------
		$('#button-cancel').click(function( e ) {			
			$('#<?php echo _Q_VAR_ACTION;?>').val('categories_items');
			$('#form-create').submit();
		});
		
		//-----------------------------------------
		// Validate data
		//-----------------------------------------
		$('.validate').click(function(e) { 
			e.preventDefault();
			var _pass = true;
			$('#<?php echo _Q_VAR_TASK;?>').val('submit');
			$('#<?php echo _Q_VAR_ACTION;?>').val('categories_item_save');
			
			//------------------------------------------------------------
			// Validate required fields only if no data is in the field 
			// and if the field is visible.
			//------------------------------------------------------------
			$(".required").each(function (i,obj) {				
				if( ($.trim($(this).val()) == '' || $(this).val()==0) && $(this).is(':visible') ) {
					var item = this;
					bootbox.alert( $(this).attr('alt'), function($item) {item.focus();} );
					_pass = false;
					return false;
				}
			});	
			
			//if PC-V=Yes, then Mandatory should also be yes.
			if ($('#data_verification').val()=="1" && $('#mandatory').val()=="0") {
				bootbox.alert("<?php echo string_get_word('This field requires Data Verification (PC-V).  Please modify Mandatory field to \"Yes\".');?>");
				_pass=false;
				return false;
			}

			//Final check 
			if (_pass) {
				$('#form-create').submit();	
			}
		});	//End validation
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

//------------------------------------------------
// Purpose: 
// if we've scrolled more than the navigation, 
// change its position to fixed to stick to top,
// otherwise change it back to relative
//------------------------------------------------
$(function() { 
	// grab the initial top offset of the navigation
	var sticky_navigation_offset_top = $('#fixed-buttons').offset().top;   
	// our function that decides weather the navigation bar should have "fixed" css position or not.
	var sticky_navigation = function(){
		var scroll_top = $(window).scrollTop(); // our current vertical position from the top         

		if (scroll_top > sticky_navigation_offset_top) {
			$('#fixed-buttons').addClass('subnav-fixed');
		} else {
			$('#fixed-buttons').removeClass('subnav-fixed');
		}  
	};     
	// run our function on load
	sticky_navigation();     
	// and run it again every time you scroll
	$(window).scroll(function() {
			 sticky_navigation();
	}); 
});
</script>

<!-- QUICK TUTORIAL -->
			<script>
			/* Important part - our steps. 
			*    This contains an array of objects, each containing the properties of
			*   the tooltip for each step. For this example we use only:
			*
			*      position.target    content.text       content.title
			*   
			*   You can obviously expand this as you require, but be sure to update the
			*   custom event code to set the new properties if you do!
			*/
			
			/*Tutorial text for different fields*/
			//var save_content = $('#accordion').attr('alt') == "0"?'Press <b>Save</b> to create a new user account.':'Press <b>Save</b> to update the user account.';
			
			var steps = [
				{ 
					target: $('#vendor_name'), 
					title: 'Vendor Name', 
					content: 'Please enter the vendor name.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#enabled'), 
					title: 'Account Status', 
					content: 'Choose <b>Active</b> to enable or choose <b>Inactive</b> to disable the vendor.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',				
				},	
				{ 
					target: $('#preferences'), 
					title: 'Access Preference', 
					content: 'Please select the modules and tiers this vendor shall have access to.',
					my: 'bottom center',
					at: 'top left',
					css: 'bootstrap',			
				},		
				{ 
					target: $('#button-save'), 
					title: 'Save Button', 
					content: 'Press <b>Save</b> to create a vendor.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',
				},
				{ 
					target: $('#button-cancel'), 
					title: 'Cancel Button', 
					content: 'Press <b>Cancel</b> to go back to the vendors list without saving any changes.',
					my: 'left center',
					at: 'right center',
					css: 'bootstrap',				
				},
			];
			 
			$(document).ready(function()
			{ 
				$('#tutorial-start').qtip({
					id: 'step', // Give it an ID of ui-tooltip-step so we an identify it easily
					content: {
						text: steps[0].content + '<br /><br /><div class="pull-right"><a id="next" href="#">Next</a></div>'	, // Use first steps content...
						title: {
							text: steps[0].title, // ...and title
							button: true
						}
					},
					position: {
						my: steps[0].my,
						at: steps[0].at,
						target: steps[0].target, // Also use first steps position target...
						viewport: $(window) // ...and make sure it stays on-screen if possible
					},
					show: {
						event: 'click', // Only show when show() is called manually
						ready: false // Also show on page load
					},
					hide: false, // Don't' hide unless we call hide()
					style: {
						classes: 'ui-tooltip-shadow ui-tooltip-' + steps[0].css
					},
					events: {
						render: function(event, api) {
							
							// Grab tooltip element
							var tooltip = api.elements.tooltip;
			 
							// Track the current step in the API
							api.step = 0;
			 
							// Bind custom custom events we can fire to step forward/back
							tooltip.bind('next prev', function(event) {
								// Increase/decrease step depending on the event fired
								api.step += event.type === 'next' ? 1 : -1;
								api.step = Math.min(steps.length - 1, Math.max(0, api.step));
			 
								// Set new step properties
								var current = steps[api.step];
								if(current) {
									if( api.step == ( steps.length-1 ) )
									{
										api.set('content.text', current.content + '<br /><br /><div class="pull-right"><a id="prev" href="#">Previous</a></div>');
									}else{
										api.set('content.text', current.content + '<br /><br /><div class="pull-right"><a id="prev" href="#">Previous</a> | <a id="next" 	href="#">Next</a></div>');
									}
									api.set('content.title.text', current.title);
									api.set('position.target', current.target);
									api.set('position.my', current.my);
									api.set('position.at', current.at);
									$('#next, #prev').bind('click', function(event) {
										// Trigger the tooltip event
										$('#ui-tooltip-step').triggerHandler(this.id);								 
										// Stop the link from actually clicking
										event.preventDefault();
									});
								}
							});				
							$('#next, #prev').bind('click', function(event) {
								// Trigger the tooltip event
								$('#ui-tooltip-step').triggerHandler(this.id);						 
								// Stop the link from actually clicking
								event.preventDefault();
							});
						},			 
						// Destroy the tooltip after it hides as its no longer needed
						//hide: function(event, api) { api.destroy(); }
					}
				}); 
				
				// Setup the next/prev links
				$('#next, #prev').bind('click', function(event) {
					// Trigger the tooltip event
					$('#ui-tooltip-step').triggerHandler(this.id);
			 
					// Stop the link from actually clicking
					event.preventDefault();
				})	
				// Trigger the tutorial if is the first time the user enters the application (experimental)
				//$('#tutorial-start').trigger('click');
			})
			</script>	
			<!-- QUICK TUTORIAL ENDS -->
			<script src="/pc/javascript/modal.js"></script>
			<script src="/pc/javascript/validations/addCategoryValidator.js"></script>
			<script>
				function handleFormValidation() {
					const {isValid, errors} = window.AddCategoryValidator.validate();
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
					document.getElementById('<?php echo _Q_VAR_TASK;?>').value = 'submit';
					document.getElementById('<?php echo _Q_VAR_ACTION;?>').value = 'categories_item_save';
					document.getElementById('form-create').submit();
				}
			</script>