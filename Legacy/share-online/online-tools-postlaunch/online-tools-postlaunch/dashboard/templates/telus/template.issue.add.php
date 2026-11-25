<?php
global $devices,$issueInfo;
#
define('LANG_ISSUES_TIMESTAMP','%s: ');
$projects = getProjects();
$areas = getAreas();
$bands = getBands();
$techs = getTechnologies();
$carriers = getCarriers();
$priorities = getPriorities();
$status = getStatus();
$vendors = getVendors();
$brands = getBrands();
#
template_load( 'header' );
?>
<?php template_load( 'nav' ); ?>
<div id="toolbar" style="">												
	<div class="right" style="" id="buttons">
	<ol>			
	</ol>
	</div>
	<div class="clear"></div>
</div>
<?php if($message){ ?>
<?php template_load('message');?>
<?php }?>	
<div id="nav-search" style="">		

</div>	
<div id="content" style="width:98% !important;padding:10px;">		
<div id="formWrapper">
	<form name="myform" id="myform" action="<?php echo http_get_link('add',array('do'=>'save'));?>" method="post" autocomplete="off" />
		<input type="hidden" id="selected_projects" name="selected_projects" value="<?php echo $projectsString; ?>" class="" />
		<input type="hidden" id="issue" name="issue" value="<?php echo (int)$vars['issue']; ?>" class="" />
		<input type="hidden" name="token" value="<?php echo htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>" class="" />
		<fieldset>  
			<legend><span><?php echo string_get_word('Submit a new Issue');?></span></legend>  
			<ol>
				<li>
					<label for="vendor">Vendor:</label>  
					<select id="vendor" name="vendor" class="post text"/>  
						<option value="0">Select a Vendor</option>
					<?php foreach( $vendors as $key => $value ){ ?>
						<?php $selected = ($issueInfo['vendor']==$value['vendor_id'])?'selected':''; ?>
						<option value="<?php echo (int)$value['vendor_id']; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars((string)$value['vendor_name'], ENT_QUOTES, 'UTF-8'); ?></option>
					<?php } ?>
					</select>  
				</li>
				<li>
					<label for="vendor">Device List:</label>  				
					<div class="holder">
						<select id="device_1" name="device_1[]" class="post text" multiple="multiple" style="height:150px;" /> 
							
						</select>
						<span style="position:absolute;padding:60px 0 0 10px;">Double click on the name to select the device</span>
					</div>
				</li>
				<li>
					<label for="vendor">Affected Devices:<em>*</em></label>					
					<div class="holder" style="">
						<select id="device_2" name="device_2[]" class="post text" multiple="multiple" style="height:150px;" /> 
						<?php foreach( $projects as $key => $value ){ ?>
						<?php if ( in_array($value['project_id'],(array)$projectsStringArray) ){?>
							<option value="<?php echo (int)$value['project_id']; ?>"><?php echo htmlspecialchars((string)$value['project_name'], ENT_QUOTES, 'UTF-8'); ?></option>
						<?php }?>
						<?php }?>
						</select>
						<span style="position:absolute;padding:60px 0 0 10px;">Double click on the name to delete the device</span>
					</div>					
				</li>
				<li>
			<div style="width:760px;">
				<div class="ui-state-highlight ui-corner-all" style=""> 
					<p style="margin-top:10px;"><span class="ui-icon ui-icon-info" style="float: left; margin-right: .3em;"></span>
					<strong>Note:</strong> Before you finish completing the form below, check that all your affected devices are in the list above.</p>
				</div>
			</div>
				</li>
				
				<li>  
					<label for="brief"><?php echo string_get_word('Brief');?>:<em>*</em></label>  
					<input id="brief" name="brief" class="text required" type="text" alt="Please type a brief comment" value="<?php echo htmlspecialchars(stripslashes(string_unclean_value((string)$issueInfo['brief'])), ENT_QUOTES, 'UTF-8'); ?>" />  
				</li>
				<li>  
					<label for="reported"><?php echo string_get_word('Reporter Name');?>:<em>*</em></label>  
					<input id="reported" name="reported" class="text required" alt="Please type your name" type="text" value="<?php echo htmlspecialchars((string)$issueInfo['reported'], ENT_QUOTES, 'UTF-8'); ?>" />  
				</li>
				<li>
					<label for="detail"><?php echo string_get_word('Detailed Description');?>:<em>*</em></label>  
					<textarea id="detail" name="detail" class="text required" alt="Please type the detailed description"><?php echo htmlspecialchars(stripslashes(string_br2nl(string_unclean_value((string)$issueInfo['detail']))), ENT_QUOTES, 'UTF-8'); ?></textarea>  
				</li>
				<li>  
					<label for="status"><?php echo string_get_word('Current Status');?>:<em>*</em></label>
					<select id="status" name="status" class="text"/>  
					<?php foreach( $status as $key => $value ){ ?>
						<?php $selected = ($issueInfo['status']==$value['status_id'])?'selected':''; ?>
						<option value="<?php echo (int)$value['status_id']; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars((string)$value['status_name'], ENT_QUOTES, 'UTF-8'); ?></option>
					<?php } ?>
					</select>  
				</li>				
				<?php
					$_selected_status['one'] = ($issueInfo['status_2']==1)?'selected':'';
					$_selected_status['two'] = ($issueInfo['status_2']==2)?'selected':'';
					$_selected_status['three'] = ($issueInfo['status_2']==3)?'selected':'';					
				?>				
				<?php
					$_selected_related[0] = ($issueInfo['related_to']==='UNDETERMINED')?'selected':'';
					$_selected_related[1] = ($issueInfo['related_to']==='BOTH')?'selected':'';
					$_selected_related[2] = ($issueInfo['related_to']==='DEVICE')?'selected':'';
					$_selected_related[3] = ($issueInfo['related_to']==='NETWORK')?'selected':'';
				?>				
				<li>
					<label for="related_to">Related To:<em>*</em></label>
					<select id="related_to" name="related_to" class="text"/>  
						<option value="UNDETERMINED" <?php echo $_selected_related[0]; ?>>UNDETERMINED</option>
						<option value="BOTH" <?php echo $_selected_related[1]; ?>>BOTH</option>
						<option value="DEVICE" <?php echo $_selected_related[2]; ?>>DEVICE</option>
						<option value="NETWORK" <?php echo $_selected_related[3]; ?>>NETWORK</option>
					</select>  
				</li>
				<li>  
					<label for="area"><?php echo string_get_word('Functional Area');?>:<em>*</em></label>
					<select id="area" name="area" class="text"/>  
					<?php foreach( $areas as $key => $value ){ ?>
						<?php $selected = ($issueInfo['area']==$value['area_id'])?'selected':''; ?>
						<option value="<?php echo (int)$value['area_id']; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars((string)$value['area_name'], ENT_QUOTES, 'UTF-8'); ?></option>
					<?php } ?>
					</select>  
				</li>
				<li>  
					<label for="date"><?php echo string_get_word('Date Found');?>:<em>*</em></label>  
					<input id="date" name="date" class="text required" type="date" value="<?php echo htmlspecialchars($issueInfo['date'], ENT_QUOTES, 'UTF-8'); ?>" />  
				</li>
				<li>
					<label for="technology"><?php echo string_get_word('Technology');?>:<em>*</em></label>
					<select id="technology" name="technology" class="text"/>  
					<?php foreach( $techs as $key => $value ){ ?>
						<?php 
							if( $issueInfo['technology'] )
								$selected = ($issueInfo['technology']==$value['technology_id'])?'selected':'';
							else
								$selected = ($value['default'])?'selected':''; 
						?>
						<option value="<?php echo (int)$value['technology_id']; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars((string)$value['technology_name'], ENT_QUOTES, 'UTF-8'); ?></option>
					<?php } ?>
					</select>  
				</li>
				<li>  
					<label for="band"><?php echo string_get_word('Band');?>:<em>*</em></label>
					<select id="band" name="band" class="text"/>
					<?php foreach( $bands as $key => $value ){ ?>
						<?php 
							if( $issueInfo['band'] )
								$selected = ($issueInfo['band']==$value['band_id'])?'selected':'';
							else
								$selected = ($value['default'])?'selected':''; 
						?>
						<option value="<?php echo (int)$value['band_id']; ?>" <?php echo $selected; ?> ><?php echo htmlspecialchars((string)$value['band_name'], ENT_QUOTES, 'UTF-8'); ?></option>
					<?php } ?>
					</select>
				</li>
				<li>  
					<label for="carrier"><?php echo string_get_word('Carrier');?>:<em>*</em></label>
					<select id="carrier" name="carrier" class="text"/>
					<?php foreach( $carriers as $key => $value ){ ?>
						<?php 
							if( $issueInfo['carrier'] )
								$selected = ($issueInfo['carrier']==$value['carrier_id'])?'selected':'';
							else
								$selected = ($value['default'])?'selected':''; 
						?>
						<option value="<?php echo (int)$value['carrier_id']; ?>" <?php echo $selected; ?> ><?php echo htmlspecialchars((string)$value['carrier_name'], ENT_QUOTES, 'UTF-8'); ?></option>
					<?php } ?>
					</select>
				</li>
				<li>
					<label for="vendor">Brands:<em></em></label>  
					<?php foreach( $brands as $key => $value ){ ?>
						<?php $selected = (((int)$value['bits'] & (int)$issueInfo['brands']) > 0 )?'checked':''; ?>
						<?php if ($selected != '' OR $value['enabled']==1) { ?>
						<input id="brands_<?php echo (int)$value['brand_id'];?>" type="checkbox" class='brands_select' name="brands_select[]" value="<?php echo (int)$value['bits'];?>" <?php echo $selected;?> /> <?php echo htmlspecialchars((string)$value['display_name'], ENT_QUOTES, 'UTF-8');?>&nbsp;&nbsp;
						<?php }?>
					<?php } ?>
				</li>
			</ol>  
		</fieldset>
		<fieldset class="alt">  
			<legend><span><?php echo string_get_word('More Information');?></span></legend>  
			<ol> 
				<li>  
					<label for="comments"><?php echo string_get_word('Comments');?>:<br /><a class="timestamp" href="#" ref="comments"><?php echo string_get_word('Add Timestamp');?></a></label>
					<textarea id="comments" name="comments" class="text"><?php echo htmlspecialchars(stripslashes(string_br2nl(string_unclean_value((string)$issueInfo['comments']))), ENT_QUOTES, 'UTF-8'); ?></textarea>  
				</li> 
				<!--<li>  
					<label for="activities"><?php echo string_get_word('Activities');?>:<br /><a class="timestamp" href="#" ref="activities"><?php echo string_get_word('Add Timestamp');?></a></label>  
					<textarea id="activities" name="activities" class="text" /><?php echo stripslashes(string_br2nl(string_unclean_value($issueInfo['activities']))); ?></textarea>  
				</li> -->
			</ol>  
		</fieldset>
		<!-- BUTTONS -->
		<fieldset class="submit">
			<span class="ds">
				<span class="lsbb">
					<input class="submit lsb" id="submit" type="submit" value="<?php echo string_get_word('Save');?>" /> 
				</span>
			</span>	
		</fieldset>
		<!-- BUTTONS -->
	</form>
	<!--MODAL-->
	<div class="modal-backdrop" id="modalBackdrop"></div>
    <div class="modal" id="customModal">
			<div class="modal-header">
					<h5>Form Validation</h5>
					<button class="close-btn" onclick="closeModal()">×</button>
			</div>
			<div class="modal-body" id="modal-body">
					This is a custom message inside the modal.
			</div>
			<div class="modal-footer">
					<button class="close-btn" onclick="closeModal()">Close</button>
			</div>
		</div>
		<!--MODAL END-->
</div>	
</div>	
<?php
template_load( 'footer' );
?>
<script>
		const modal = document.getElementById('customModal');
		const backdrop = document.getElementById('modalBackdrop');

		// Function to open the modal
		function openModal() {
				modal.classList.add('show');
				backdrop.style.display = 'block';
		}

		// Function to close the modal
		function closeModal() {
				modal.classList.remove('show');
				backdrop.style.display = 'none';
		}
	</script>
<script type="text/javascript">
	var devicesByVendor = <?php echo json_encode(utf8ize($devices)); ?>;
	var vendorSelect = document.getElementById('vendor');
	var availableDevices = document.getElementById('device_1');
	var affectedDevices = document.getElementById('device_2');

	vendorSelect.addEventListener('change', function () {
		availableDevices.replaceChildren();
		(devicesByVendor[vendorSelect.value] || []).forEach(function (device) {
			availableDevices.add(new Option(device.name, device.device_id));
		});
	});

	availableDevices.addEventListener('dblclick', function () {
		Array.from(availableDevices.selectedOptions).forEach(function (option) {
			affectedDevices.add(option);
		});
	});

	affectedDevices.addEventListener('dblclick', function () {
		Array.from(affectedDevices.selectedOptions).forEach(function (option) {
			option.remove();
		});
	});

	document.querySelectorAll('.timestamp').forEach(function (link) {
		link.addEventListener('click', function (event) {
			event.preventDefault();
			var textarea = document.getElementById(link.getAttribute('ref'));
			if (!textarea) return;
			textarea.value += (textarea.value ? '\n' : '') + '<?php echo sprintf(LANG_ISSUES_TIMESTAMP,date('d/m/Y'));?>';
			textarea.focus();
			textarea.setSelectionRange(textarea.value.length, textarea.value.length);
		});
	});
(function() {
	var form = document.getElementById('myform');
	if (!form) return;

	form.addEventListener('submit', function(event) {
		var validationError = false;
		var validationErrorMessage = [];

		var getFieldValue = function(id) {
			var field = document.getElementById(id);
			return field ? field.value : '';
		};

		var device_2 = getFieldValue('device_2');
		var brief = getFieldValue('brief');
		var reported = getFieldValue('reported');
		var detail = getFieldValue('detail');
		var status = getFieldValue('status');
		var related_to = getFieldValue('related_to');
		var area = getFieldValue('area');
		var date = getFieldValue('date');
		var technology = getFieldValue('technology');
		var band = getFieldValue('band');
		var carrier = getFieldValue('carrier');
		var comments = getFieldValue('comments');

		var numericRegex = /^\d+$/;
		var arrayOfNumbersRegex = /^\d+(,\d+)*$/;
		var dateRegex = /^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/;

		var checkRequired = function(field, fieldName) {
			if (field === '' || field === null || parseInt(field, 10) === 0) {
				validationError = true;
				validationErrorMessage.push(fieldName + ' is required.');
				return false;
			}
			return true;
		};

		if (checkRequired(device_2, 'Affected Devices') && !arrayOfNumbersRegex.test(device_2)) {
			validationError = true;
			validationErrorMessage.push('Invalid Affected Devices selection. Please select from the Device List.');
		}

		if (checkRequired(brief, 'Brief') && brief.toLowerCase().indexOf('<script>') !== -1) {
			validationError = true;
			validationErrorMessage.push('Brief cannot contain a script tag.');
		}

		if (checkRequired(reported, 'Reporter Name') && reported.toLowerCase().indexOf('<script>') !== -1) {
			validationError = true;
			validationErrorMessage.push('Reporter Name cannot contain a script tag.');
		}

		if (checkRequired(detail, 'Detailed Description') && detail.toLowerCase().indexOf('<script>') !== -1) {
			validationError = true;
			validationErrorMessage.push('Details cannot contain a script tag.');
		}

		if (checkRequired(status, 'Current Status') && ['1', '2', '3'].indexOf(status) === -1) {
			validationError = true;
			validationErrorMessage.push('Status must be Open, Closed, Monitor.');
		}

		if (checkRequired(related_to, 'Related to') && ['UNDETERMINED', 'BOTH', 'DEVICE', 'NETWORK'].indexOf(related_to) === -1) {
			validationError = true;
			validationErrorMessage.push('Related to must be UNDETERMINED, BOTH, DEVICE, or NETWORK.');
		}

		if (checkRequired(area, 'Functional Area') && !numericRegex.test(area)) {
			validationError = true;
			validationErrorMessage.push('Invalid selection for Functional Area. Please select from the drop down list.');
		}

		if (checkRequired(date, 'Date Found') && !dateRegex.test(date)) {
			validationError = true;
			validationErrorMessage.push('Date Found must be in yyyy-mm-dd format.');
		}

		if (checkRequired(technology, 'Technology') && ['1', '2', '3'].indexOf(technology) === -1) {
			validationError = true;
			validationErrorMessage.push('Invalid selection for Technology. Please select from the drop down list.');
		}

		if (checkRequired(band, 'Band') && ['1', '2', '3', '4', '5'].indexOf(band) === -1) {
			validationError = true;
			validationErrorMessage.push('Invalid selection for Band. Please select from the drop down list.');
		}

		if (checkRequired(carrier, 'Carrier')) {
			var carrierNum = parseInt(carrier, 10);
			if (isNaN(carrierNum) || carrierNum < 1) {
				validationError = true;
				validationErrorMessage.push('Invalid selection for Carrier. Please select from drop down list.');
			}
		}

		if (comments !== '' && comments.toLowerCase().indexOf('<script>') !== -1) {
			validationError = true;
			validationErrorMessage.push('Comments cannot contain a script tag.');
		}

		if (validationError) {
			var errorHtml = '<ol>' + validationErrorMessage.map(function(error) {
				return '<li>' + error + '</li>';
			}).join('') + '</ol>';
			var modalBody = document.getElementById('modal-body');
			if (modalBody) {
				modalBody.innerHTML = errorHtml;
			}
			openModal();
			event.preventDefault();
			return false;
		}

		return true;
	});
})();

</script>