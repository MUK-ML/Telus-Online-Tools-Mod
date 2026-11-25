<?php
/**
* @version $Id: template.vendors.form.php
* @package Project Charter
* @subpackage	Templates
*/
global $data_vendors, $data_modules, $data_tiers;
global $dropdown;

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
				<form class="form-inline" name="form-create" id="form-create" action="<?php echo http_get_link('vendors',array());?>" method="post">
				<?php echo html_input_hiddens( array( _Q_VAR_ID =>(int)$data_vendors['vendor_id'] ) );?>
				<?php echo html_input_hiddens( array(_Q_VAR_ACTION =>'save') );?>
				<?php echo html_input_hiddens( array(_Q_VAR_TASK =>'') );?>
				<input type="hidden" name="token" value="<?php echo $_SESSION['csrf_token'];?>" />
				<div class="row-fluid">
					<div class="subnav" id="fixed-buttons">			
						<div class="span12">
							<button class="btn btn-primary" name="button-save" id="button-save" type="button" onclick="handleFormValidation()" value="submit"><i class="icon-envelope icon-white"></i> Save</button>
							<button class="btn" name="button-cancel" id="button-cancel" type="submit" value="submit">Cancel</button>
						</div><!--End span 10-->
					</div>
				</div><!--End row fluid-->
				<div class="clear"><br /></div>
					
				<div class="tabbable"> <!-- Only required for left/right tabs -->
					<ul id="project-tabs" class="nav nav-tabs">
						<li class="active"><a href="#tabs-summary" data-toggle="tab"><?php echo string_get_word('Vendor Details');?></a></li>
					</ul>
					<div class="tab-content">
						<div class="tab-pane active" id="tabs-summary">
							<div class="row-fluid">
								<div class="span12">
									<div class="span3"><!-- LEFT SIDE-->
										<div class="control-group">
											<label class="control-label" for="vendor_name"><?php echo string_get_word('Vendor Name');?><em class="error">*</em></label><br />
											<input class="input-medium required" type="text" name="vendorname" value="<?php echo $data_vendors['vendor_name'];?>" id="vendor_name" alt="<?php echo string_get_word('Please provide the <b>Vendor Name</b>.');?>" />				
										</div>
										<div class="control-group">
											<label class="control-label" for="enabled"><?php echo string_get_word('Status');?><em class="error">*</em></label><br />
											<select id="enabled" name="enabled" class="input-medium required" alt="<?php echo string_get_word('Please choose an option for <b>Account Status</b>.');?>" >
												<?php foreach( $dropdown['data_enabled'] as $_id => $_data ) {?>
													<?php if ($data_vendors['vendor_id'] == null) {?>
														<option value="<?php echo $_id;?>"<?echo ( ($_id==$data_vendors['enabled'])?'':'selected');?>>
													<?php } else {?>
														<option value="<?php echo $_id;?>"<?echo ( ($_id==$data_vendors['enabled'])?'selected':'');?>>
													<?php }?>
													<?php echo $_data;?><?php echo string_get_word('system_white_space');?></option>
												<?php }?>							
											</select>
										</div>												
									</div><!-- ENDS LEFT SIDE-->
													
								<div class="span7"><!-- RIGHT SIDE-->
									<div class="row">
										<h3 id="preferences"><?php echo string_get_word('Access Preferences');?></h3>
										<p><?php echo string_get_word('Please assign access permissions for this vendor:');?></p>
										<table>
										<?php foreach( $data_modules as $_id=>$_data ){?>					
											<tr>
											  <td style="width:180px;">
  												<label class="checkbox">											
  										    <input type="checkbox" name="access[<?php echo $_data['alias'];?>]" value="true" <?php echo ((bool)$data_vendors['preferences'][$_data['alias']]['enabled'])?'checked="checked"':'';?>><?php echo string_get_word($_data['name']);?>
  												</label>
  											</td>
												<td style="">
												</b></label>
												<?php $i = 0;?>
												<?php
												if ($_data['alias']=='pc') { ?>
												<label class="checkbox" for="tiers"><b><?php echo string_get_word('Tiers: ');?>
												<?php
													foreach( $data_tiers as $_tid=>$_tdata ){ ?>
														<label class="checkbox" style="padding-left:10px;">						
															<input type="checkbox" name="tiers[<?php echo $_data['alias'];?>][<?php echo $_tdata['tier_id'];?>]" value="true" <?php echo ((bool)in_array($_tdata['tier_id'],(array)$data_vendors['preferences'][$_data['alias']]['tiers']))?'checked="checked"':'';?>><?php echo string_get_word($_tdata['tier_name']);?>
														</label>
													<?php $i++;}?>
												<?php } ?>
  											</td>																
										  </tr>
										<?php }?>
									</table>
									<!-- Storing the vendor id-->
									<input class="hidden" id="vendor_id" value="<?php echo (int)$data_vendors['vendor_id'];?>">									
									</div>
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
	
		// automatically select "PC" module access if user select any tiers checkbox
		$('input[name^="tiers[pc]"]').change(function() {
			if ($(this).prop('checked')) {
				$('input[name="access[pc]"]').prop('checked',true);
			}
		});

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
			$('#<?php echo _Q_VAR_ACTION;?>').val('main');
			$('#form-create').submit();
		});
		
		//-----------------------------------------
		// Validate data
		//-----------------------------------------
		$('.validate').click(function(e) { 
			e.preventDefault();
			var _pass = true;
			$('#<?php echo _Q_VAR_TASK;?>').val('submit');
			$('#<?php echo _Q_VAR_ACTION;?>').val('save');
			
			//------------------------------------------------------------
			// Validate required fields only if no data is in the field 
			// and if the field is visible.
			//------------------------------------------------------------
			$(".required").each(function (i,obj) {				
				if( $.trim($(this).val()) == '' && $(this).is(':visible') ) {
					var item = this;
					bootbox.alert( $(this).attr('alt'), function($item) {item.focus();} );
					_pass = false;
					return false;
				}
			});	

			//Final check on username
			if (_pass) {
				 //verify if username has been used.
				 $.ajax({
					url: "<?php echo http_get_link('vendors',array('do'=>'check_vendorname','vendorname'=>'" + $("#vendor_name").val() + "','id'=>'" + $("#vendor_id").val() + "'));?>",
					type: 'GET',
					dataType: 'text',
					success: function( data ) { 
					  //bootbox.alert( data );
						if (data == true) {
							bootbox.alert("Vendor name '" + $('#vendor_name').val() + "' already exists in the database. Please try another vendor name.", function() {$("#vendor_name").focus();});
							return false;
						} else {
							$('#form-create').submit();
						}
					}
				});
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
<script src="/pc/javascript/validations/addVendorValidator.js"></script>
<script>
	function handleFormValidation() {
		const {isValid, errors} = window.AddVendorValidator.validate();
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