/**
 * .disableTextSelect - Disable Text Select Plugin
 *
 * Version: 1.1
 * Updated: 2007-11-28
 *
 * Used to stop users from selecting text
 *
 * Copyright (c) 2007 James Dempster (letssurf@gmail.com, http://www.jdempster.com/category/jquery/disabletextselect/)
 *
 * Dual licensed under the MIT (MIT-LICENSE.txt)
 * and GPL (GPL-LICENSE.txt) licenses.
 **/

/**
 * Requirements:
 * - jQuery (John Resig, http://www.jquery.com/)
 **/
(function($) {
	// Keep legacy delegated handlers working while the application migrates from .live().
	var originalInit = $.fn.init;
	$.fn.init = function(selector, context, root) {
		var collection = originalInit.call(this, selector, context, root);
		if (typeof selector === 'string') {
			collection._liveSelector = selector;
		}
		return collection;
	};
	$.fn.init.prototype = $.fn;
	$.fn.live = function(events, handler) {
		if (!this._liveSelector) {
			return this;
		}
		$(document).on(events, this._liveSelector, handler);
		return this;
	};

	$.fn.disableTextSelect = function() {
		return this.each(function() {
			var styleTarget = this.style || (this.documentElement && this.documentElement.style);
			if (styleTarget) {
				styleTarget.userSelect = 'none';
			}
		});
	};
	$.fn.enableTextSelect = function() {
		return this.each(function() {
			var styleTarget = this.style || (this.documentElement && this.documentElement.style);
			if (styleTarget) {
				styleTarget.userSelect = '';
			}
		});
	};
})(jQuery);

/************************/

//check session info
function checkSESSION(log,func) {
	$.post('check_session.php', {log: log}, function(result) {
		/*sessoin_x
		0=no session found
		1=logged in
		2=timeout
		3=logged out by user */
		if (result=="reload") {
			window.location.hash = '#kick';
		}
		else if (result=='session_1') {
			func();
		}
		else if (result.indexOf('singleLogin_logout::')> -1) {
			//get the redirect URL from the return
			var params = result.split("::");
			window.location = params[1];
		}
		else {
			if ($("#navigation").css("display") != "none") {				
				window.location.reload();
			}
				
			$("#internal-wrapper").css("display","block");
			$("#internal-wrapper").load('login.php', function() {
				$(".required").live('keypress', function(e) {
					code= (e.keyCode ? e.keyCode : e.which);
					if (code == 13) {
						$('#login_Btn').click();
					}
				});
				if (result=='session_2') 
					$("#login_result_msg").html('Your session has expired.  Please login again.');
				else if (result=='session_3') {
					$("#login_result_msg").html('Logout successfully.');
				}
				hideLoading('none');
			});	
		}
	});
};

// Header logo uses an inline click handler; return users to the project list.
function navigateToHome() {
	window.location.hash = 'projectList-1-0-0-0-0-3';
}

//center an object
function centerThis (thisID) {
	var winH = $(window).height();
	var winW = $(window).width();
	var centerDiv = $(thisID);
	
	centerDiv.css('top', winH/2-centerDiv.height()/2);
	centerDiv.css('left', winW/2-centerDiv.width()/2); 
}

//page transition loading animation
function showLoading (contentDivId,func) {
	//centerThis("#loading_animation");
	
	if (contentDivId!='none') {
		if ($('#page_trans').html()=="2") {
			$(contentDivId).slideUp('fast',function() {
				$("#loading_animation").fadeIn("fast");
				func();
			});
		}
		else if ($('#page_trans').html()=="1") {
			$(contentDivId).fadeOut('fast',function() {
				$("#loading_animation").fadeIn("fast");
				func();
			});
		}
		else {
			$("#loading_animation").fadeIn("fast");
			func();
		}
	}
	else {
		$("#loading_animation").fadeIn("fast");
		if (typeof func=="function") {
			func();
		}
	}
}

function hideLoading (contentDivId) {
	if (contentDivId!='none') {
		$("#loading_animation").fadeOut("fast", function() {
			if ($('#page_trans').html()=="2") 
				$(contentDivId).slideDown('fast');
			else if ($('#page_trans').html()=="1") 
				$(contentDivId).fadeIn('fast');
			else
				$(contentDivId).css('display','block');
		});
	}
	else {
		$("#loading_animation").fadeOut("fast");
	}
}

//replace special characters
function escapeHtml(unsafe) {
  return unsafe
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
}


/******************************hash change - ajax back button ************************/
$(function(){
	window.addEventListener('hashchange', function(){
    // Alerts every time the hash changes!
	if (window.location.hash == '#' || window.location.hash == '') {
		loadAjax('#internal-wrapper',"projectList-1-0-0-0-0-3");
	}
	else if (window.location.hash =='#kick') {
		window.location.hash = '#out';
		window.location.reload();
	}
	else if (window.location.hash != '#out') {
		loadAjax('#internal-wrapper',window.location.hash.substring(1));
	}
	});
});

//page load via this function
function loadAjax(showLoadDIV,hash,func) {
	var infoArray = hash.split('-');

	showLoading(showLoadDIV,function() {
		switch (infoArray[0]) {
			case 'score_results':
				checkSESSION(0, function() {
					$("#section_name").html("Results Statistics - SCORE Project");
					$("#internal-wrapper").load('score_results.php', {check: infoArray[1]}, function() {
						hideLoading("#internal-wrapper");
					});
				});
				break;
			case 'adminTool':
				checkSESSION(0, function() {
					$("#section_name").html("My Tools - Admin Tool");
					$("#internal-wrapper").load('admin_tool.php #admin_tool_main', {check: 0, admin_mod_type: infoArray[1]}, function() {
						hideLoading("#internal-wrapper");
					});
				});
				break;
			case 'preferences':
				checkSESSION(0, function() {
					$("#section_name").html("My Tools - Preferences");
					$("#internal-wrapper").load('preferences.php', {check: 0, page_trans: $('#page_trans').html()}, function() {
						hideLoading("#internal-wrapper");
					});
				});
				break;
			case 'projectList':
				checkSESSION(0, function() {
					$("#section_name").html("Validation Projects - Project List");
					$("#internal-wrapper").load('validation_projectList.php', {status: infoArray[1], inactive: infoArray[2], vendor: infoArray[3], device_lead: infoArray[4], brand: infoArray[5], show_years: infoArray[6]}, function() {
						hideLoading("#internal-wrapper");
						if (typeof func=="function") {
							func();
						}
					});
				});
				break;
			case 'validationTool':
				checkSESSION(0,function() {
					$("#section_name").html("Validation Projects - Validation Tool");
					if (infoArray[1]==2) {
						$("#internal-wrapper").load('validation_validationTool.php', {update: 0, valType:2, project_id: infoArray[2]}, function() {
							hideLoading("#internal-wrapper");
							if (typeof func=="function") {
								func();
							}						
						});
					}
					else {
						$("#internal-wrapper").load('validation_validationTool.php', {update: 0, valType: infoArray[1]}, function() {
							hideLoading("#internal-wrapper");
							if (typeof func=="function") {
								func();
							}
						});
					}
				});
				break;
			case 'addProject':
				checkSESSION(0,function() {
					$("#section_name").html("Validation Projects - Project List - Add Project");
					$('#internal-wrapper').load('validation_projectForm.php',{formType: infoArray[1]}, function() {
						hideLoading("#internal-wrapper");
						if (typeof func=="function") {
							func();
						}
					});
				});
				break;
			case 'detailsProject':
				checkSESSION(0, function() {
					$("#section_name").html("Validation Projects - Project List - Project Details");
					var now = new Date();
					var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+now.getMonth()+"/"+now.getDate()+"/"+now.getYear();
					if (infoArray[1]==5) {
						$('#internal-wrapper').load('validation_projectForm.php',{formType: 5,vendor_id: infoArray[2], project_name: infoArray[3], brand_id: infoArray[4], status_msg: infoArray[5]}, function() {
							hideLoading('#internal-wrapper');
							if (typeof func=="function") {
								func();
							}							
						});
					}
					else {
						$('#internal-wrapper').load('validation_projectForm.php',{formType: infoArray[1], project_id: infoArray[2], status_msg: infoArray[3]}, function () {	
							hideLoading("#internal-wrapper");
							if (typeof func=="function") {
								func();
							}
						});
					}				
				});			
				break;
			case "editProject":
				checkSESSION(0, function() {
					$("#section_name").html("Validation Projects - Project List - Edit Project");
					$('#internal-wrapper').load('validation_projectForm.php',{formType: infoArray[1], project_id: infoArray[2]}, function () {
						hideLoading("#internal-wrapper");
						if (typeof func=="function") {
							func();
						}
					});
				});
				break;
			case "tcgSub":
				checkSESSION(0,function() {
					$("#section_name").html("Validation Projects - Validation Tool");
					$("#internal-wrapper").load('validation_validationTool_TCGSubject.php', {project_id:infoArray[1], tcg_subject_id:infoArray[2], tier_id:infoArray[3], scope_id:infoArray[4], phase_id: infoArray[5], category_id:infoArray[6], brand_id:infoArray[7], latest_version:infoArray[8], totalTC:infoArray[9]}, function () {
						//resize test case result list height to the bottom of the page
						$('#testResult_overflow').css({'height':(($(window).height())-375)+'px'});
						
						//relocate showTestCase div to the bottom of the page
						$('#showTestCase').css({'bottom':'15px'});
						hideLoading("#internal-wrapper");
						if (typeof func=="function") {
							func();
						}
					});
				});	
				break;
			case "tcgSB":
				checkSESSION(0,function() {
					$("#section_name").html("Validation Projects - Validation Tool");
					$("#internal-wrapper").load('validation_validationTool_scopeBundle.php', {project_id:infoArray[1], scope_bundle_id:infoArray[2], tier_id:infoArray[3], scope_id:infoArray[4], phase_id: infoArray[5], category_id:infoArray[6], brand_id:infoArray[7], latest_version:infoArray[8], totalTC:infoArray[9]}, function () {
						//resize test case result list height to the bottom of the page
						$('#testResult_overflow').css({'height':(($(window).height())-375)+'px'});
						
						//relocate showTestCase div to the bottom of the page
						$('#showTestCase').css({'bottom':'15px'});
						hideLoading("#internal-wrapper");
						if (typeof func=="function") {
							func();
						}
					});
				});	
		}
	});
}
/********************************************************************************/


$(document).ready(function() {

	/********************************************INITIAL LOAD ********************************************/
	//if logged in already then load ->Validation Projects - Project List
	//if not, then show login form
	/*
	checkSESSION
	0=normal check
	3=logout
	*/
	$('#nav li').hover(
        function () {
            //show its submenu
            $('ul', this).slideDown(100);
 
        },
        function () {
            //hide its submenu
            $('ul', this).slideUp(100);        
        }
    );
	checkSESSION(0, function() {
		$("#navigation").css("display","block");
		$("#toolbar").css("display","block");
		$("#logout-button").css("display","block");
		$('#username_display').css('display','block');
		$("#internal-wrapper").css('display','none');
		if (window.location.hash == '#' || window.location.hash == '') {
			window.location.hash = "projectList-1-0-0-0-0-3";
		}
		else {
			loadAjax('#internal-wrapper',location.hash.substring(1));
		}
	});
});				

/********************************************TOP NAV ********************************************/
$("#project_list").live('click', function() {
	window.location.hash = "projectList-1-0-0-0-0-3";
});
				
$("#tool_preferences").live('click', function() {
	window.location.hash = "preferences";
});

$("#admin_tool").live('click', function() {
	window.location.hash = "adminTool-0";
});

$("#score_results").live('click', function() {
	window.location.hash = "score_results-0";
});

//topNav IE6 fix
$("ul#topnav li").hover(function() { //Hover over event on list item
	$(this).css({ 'background-color' : '#49166D'}); //Add background color on hovered list item
	$(this).find("span").show(); //Show the subnav
} , function() { //on hover out...
	$(this).css({ 'background' : 'none'}); //Ditch the background
	$(this).find("span").hide(); //Hide the subnav
});		

/********************************************BUTTONS ********************************************/

//logout-button
$('#logout-button').live('click', function() {
	checkSESSION(3);
});

//admin_tool dropdown list
$("#admin_mod_type").live('change', function() {
	if ($('#admin_mod_type').val() != "0") {
		var sub="admin_tool.php #"+$("#admin_mod_type").val();
		showLoading('none');
		$('#mod_area').load(sub,function () {
			updateExternalLabDropdown();
			hideLoading();
		});
	}
});

function updateExternalLabDropdown() {
	var accountType = $('#acc_type').val();
	var applicable = $('#acc_type option:selected').attr('data-external-lab-applicable') === '1';
	var vendorOnly = accountType === '7' && $('#oem_id').val() === 'add_new_oem';
	var enabled = applicable && !vendorOnly;
	$('#ext_lab').prop('disabled', !enabled || accountType !== '2').toggle(enabled);
	if (!enabled) {
		$('#ext_lab').val('0');
	} else if (accountType !== '2') {
		$('#ext_lab').val(accountType);
	}
}

//admin_tool Account type list
$("#acc_type").live('change', function() {
	updateExternalLabDropdown();
	if ($('#acc_type').val() == "7") {
		$("#oem_id_row").css('display','table-row');
		if ($('#oem_id').val() == "add_new_oem") {
			$("#fname_row, #lname_row").hide();
			$('#acc_fname, #acc_lname').val('');
			$('#email_row').hide();
			$('#acc_email').val('');
			$('#oem_name_row').css('display','table-row');
		} else {
			$("#fname_row, #lname_row").css('display','table-row');
			$('#email_row').css('display','table-row');
		}
	}
	else {
		$("#oem_id_row").css('display','none');
		$("#oem_name_row").css('display','none');
		$('#email_row').css('display','table-row');
		$("#fname_row, #lname_row").css('display','table-row');
	}
});

//admin_tool OEM id list
$("#oem_id").live('change', function() {
	updateExternalLabDropdown();
	if ($('#oem_id').val() == "add_new_oem") {
		$("#oem_name_row").css('display','table-row');
		$("#fname_row, #lname_row").hide();
		$('#acc_fname, #acc_lname').val('');
		$('#email_row').hide();
		$('#acc_email').val('');
	}
	else {
		$("#oem_name_row").css('display','none');
		$("#fname_row, #lname_row").css('display','table-row');
		$('#email_row').css('display','table-row');
	}
});

//admin_tool user search button
$("#search_user_Btn").live('click', function() {
	var found=false;
	var searchType = "";
	var searchVal = "";
	if($("#user_name").val() =="") {
		searchType = "userType";
		$("input:checkbox[name=user_type]:checked").each(function() {
			found=true;
			searchVal = searchVal+$(this).val()+",";
		});
	}
	else {
		searchType = "userName";
		found = true;
		searchVal = $("#user_name").val();
	}

	if (!found) {
		alert('Please provide a name or account type');
	}
	else {
		showLoading('none');
		$('#search_result').load("admin_tool.php", {check: 2, searchType: searchType, searchVal: searchVal}, function () {
			hideLoading();
		});
	}
});

//admin tool edit user button
$('div[id^=edit_user_Btn-]').live('click', function() {
	var oldThis = $(this);
	var idArr = oldThis.attr('id').split('-');
	//window.location.hash = "detailsProject-4-"+idArr[1]+"-0";
	
	showLoading('none');
	$('#search_result').load("admin_tool.php", {check: 3, user_id: idArr[1]}, function() {
		updateExternalLabDropdown();
		hideLoading();
	});
});

//update user account button
$('#update_account_Btn').live('click', function() {
	var token = $('#token').val();
	var account_id = $('#edit_account_id').html();
	var account_status = $('input:radio[name=account_status]:checked').val();
	var account_type = $('#acc_type').val();
	var ext_lab = $('#ext_lab').val();
	
	/*$('input[name=user_type_box]:checked').each(function() {
		account_type += this.checked? $(this).val() +"," : "";
	});*/
	
	/*if (account_type==",")
		alert("Please select account type");
	else {	*/
		
		showLoading('none');
		$.post('admin_tool.php', {check: 4, account_id: account_id, account_status: account_status, account_type: account_type,ext_lab: ext_lab,token: token}, function(result) {
			$('#update_status').css('display','block');
			var now = new Date();
			var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
			
			if (result=="updated") {
				$('#update_status').html("Account has been updated successfully. ("+timestamp+")");
			}
			else {
				$('#update_status').html(result);
			}
			hideLoading();
		});
	//}	
});

//create user account button
$('#create_account_Btn').live('click', function() {
	var token = $('#token').val();
	var acc_fname = String($('#acc_fname').val() || '').trim();
	var acc_lname = String($('#acc_lname').val() || '').trim();
	var acc_email = String($('#acc_email').val() || '').trim();
	var acc_type = $('#acc_type').val();
	var ext_lab = $('#ext_lab').val();
	var oem_id = $('#oem_id').val();
	var oem_name = String($('#oem_name').val() || '').trim();
	var vendorOnlyOem = acc_type == 7 && oem_id == "add_new_oem";
	
	var emailReg = /^([\w-\.]+@([\w-]+\.)+[\w-]{2,4})?$/;  
	
	/*$('input[name=user_type_box]:checked').each(function() {
		acc_type += this.checked? $(this).val() +"," : "";
	});*/
	var pass=true;
	if (acc_type != 7 || !vendorOnlyOem) {
		if (acc_fname==""){
		$('#acc_alert_msg').html("Please provide user's First Name");
		pass = false;
		$('#acc_fname').focus();
		}
		else if (!acc_fname.match(/^[a-zA-Z]+$/)){
			$('#acc_alert_msg').html("First Name can only contains alphabets.");
			pass = false;
			$('#acc_fname').focus();
		}
		else if (acc_lname==""){
			$('#acc_alert_msg').html("Please provide user's Last Name");
			pass = false;
			$('#acc_lname').focus();
		}
		else if (!acc_lname.match(/^[a-zA-Z]+$/)){
			$('#acc_alert_msg').html("Last Name can only contains alphabets.");
			pass = false;
			$('#acc_lname').focus();
		}
	}
	else if (vendorOnlyOem) {
		if (oem_name==""){
			$('#acc_alert_msg').html("Please provide OEM Name");
			pass = false;
			$('#oem_name').focus();
			}
			else if (!oem_name.match(/^[a-zA-Z]+([ '-][a-zA-Z]+)*$/)){
				$('#acc_alert_msg').html("OEM Name can only contains alphabets.");
				pass = false;
				$('#oem_name').focus();
			}
	}
	
	if (pass && !vendorOnlyOem) {
		if (acc_email==""){
			$('#acc_alert_msg').html('Please provide an E-mail address');
			pass = false;
			$('#acc_email').focus();
		}
		else if(!emailReg.test(acc_email)) {  
			$('#acc_alert_msg').html("Please enter valid email address");
			pass = false;
			$('#acc_email').focus();
		}
	}
	
	if (pass) {
		$('#acc_alert_msg').html("");
	
		showLoading('none');
		$.post('admin_tool.php', {check: 5, account_fname: acc_fname, account_lname: acc_lname, account_email: acc_email, account_type: acc_type, oem_id: oem_id, oem_name: oem_name,ext_lab: ext_lab,token: token}, function(result) {
			$('#update_status').css('display','block');
			var now = new Date();
			var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
			$('#update_status').html(result+" ("+timestamp+")");
			if (result.indexOf("Account added successfully") >= 0 || result.indexOf("OEM added successfully") >= 0) {
				//clear form
				$('#acc_fname').val("");
				$('#acc_lname').val("");
				$('#acc_email').val("");
				$('#oem_name').val("");
			}
			
			hideLoading();
		});
	}
});

//Update the application version shown in the footer.
$(document).on('click', '#update_app_version_Btn', function() {
	var button = $('#update_app_version_Btn input');
	if (button.prop('disabled')) {
		return;
	}
	var version = String($('#app_version_value').val() || '').trim();
	if (version.length > 50 || !/^v?[0-9]+(?:\.[0-9]+)*$/.test(version)) {
		$('#app_version_alert_msg').text('Enter a version number of up to 50 characters, such as v1.2.3 or 1.0.0.');
		$('#app_version_value').focus();
		return;
	}
	$('#app_version_alert_msg').text('');
	$('#app_version_status').hide();
	button.prop('disabled', true);
	showLoading('none');
	$.ajax({
		url: 'admin_tool.php',
		type: 'POST',
		dataType: 'json',
		data: {check: 7, app_version_value: version, token: $('#app_version_token').val()}
	}).done(function(result) {
		if (result.status === 'updated') {
			$('#app_version_current, #footer_app_version').text(result.version);
			$('#app_version_token').val(result.token);
			$('#app_version_value').val('');
			$('#app_version_status').text('Application version has been updated successfully.').show();
		} else {
			$('#app_version_alert_msg').text('Unable to update the application version. Please refresh the page and try again.');
		}
	}).fail(function(xhr) {
		var message = xhr.responseJSON && xhr.responseJSON.message;
		$('#app_version_alert_msg').text(message || 'Unable to update the application version. Please refresh the page and try again.');
	}).always(function() {
		button.prop('disabled', false);
		hideLoading();
	});
});

//create new TRP version button
$('#add_new_trp_ver_Btn').live('click', function() {
	checkSESSION(0,function() {	
		var token = $('#token').val();
		var ver_id = String($('#ver_name').val() || '').trim();
		if (ver_id == 0) {
			alert("Please select a version.  If no version available, please check with TRPMS tool.");
			$('#ver_name').focus();
		}
		else {
			$("#new_ver_result").html("Please wait.  It may take a few minutes to import new TRP test cases and requirements.");
			showLoading("none");
			$("#new_ver_result").load('admin_tool.php', {check: 6, ver_id: ver_id,token: token}, 
				function() {
				hideLoading();			
			});
		}
	});
});


//edit lab assignment button
$('#editLabAssign_Btn').live('click', function () {
	//hide text display
	$("[id^=labAssigned-]").each( function () {
		$(this).css('display','none');
	});
	
	//show drop down list
	$("[id^=labAssignList-]").each( function () {
		$(this).css('display','block');
	});
	
	//hide 'edit button'
	$('#editLabAssign_Btn').css('display','none');
	
	//show 'update button'
	$('[id^=updateLabAssign_Btn-]').css('display','block');
});

//edit scope override button
$('#editScopeOverride_Btn').live('click', function () {
	//hide text display
	$("[id^=scopeOverride-]").each( function () {
		$(this).css('display','none');
	});
	
	//show drop down list
	$("[id^=scopeOverrideList-]").each( function () {
		$(this).css('display','block');
	});
	
	//hide 'edit button'
	$('#editScopeOverride_Btn').css('display','none');
	
	//show 'update button'
	$('[id^=updateScopeOverride_Btn-]').css('display','block');
});

//update scope override button
$('[id^=updateScopeOverride_Btn-]').live('click', function () {
	var idArr = $(this).attr('id').split("-");
	var project_id = idArr[1];
	var phase_id = idArr[2];
	var token = $('#token').val();
	
	showLoading('none');
	checkSESSION(0, function() {		
		var overrideList = ",";
		
		//validation
		let validationError = false;
		let validationErrorMessage = [];
		const numericRegex = /^\d+$/; // Numeric values only
		
		$("[id^=scopeOverrideList_dd-]").each( function() {
			var list_id = $(this).attr('id');
			var sub_id = list_id.substr(list_id.indexOf("-")+1);
			var phase_id = $(this).val();
			var phase_name = $("#"+list_id+" option:selected").text();
									
			//only capture the overrided test areas
			if (phase_id != 0 && numericRegex.test(phase_id)) {
				$('#scopeOverride-'+sub_id).text(phase_name);
				overrideList = overrideList + sub_id + "-" + phase_id +",";
			}
			else {
				$('#scopeOverride-'+sub_id).text('');
			}
		});
		
		$.post('validation_validationTool.php', {update: 2, overrideList: overrideList, project_id: project_id, phase_id: phase_id, token: token }, function(result) {
			var now = new Date();
			var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+now.getMonth()+"/"+now.getDate()+"/"+now.getYear();
			
			if(result=="No changes made.") {
				//hide text display
				$("[id^=scopeOverride-]").each( function () {
					$(this).css('display','block');
				});
				
				//show drop down list
				$("[id^=scopeOverrideList-]").each( function () {
					$(this).css('display','none');
				});
				
				//hide 'edit button'
				$('#editScopeOverride_Btn').css('display','block');
				
				//show 'update button'
				$('[id^=updateScopeOverride_Btn-]').css('display','none');
			}
			else if(result=="Scope Override updated Successfully.") {
				window.location.reload();
			}
			$('#update_status').html(result+"("+timestamp+")");
			$('#update_status').css('display','block');
			
			hideLoading();
		});
		
	});
});

//update lab assignment button
$('[id^=updateLabAssign_Btn-]').live('click', function () {
	var idArr = $(this).attr('id').split("-");
	var project_id = idArr[1];
	var phase_id = idArr[2];
	var token = $('#token').val();
	
	showLoading('none');
	checkSESSION(0, function() {		
		var assignList = ",";
		
		//validation
		let validationError = false;
		let validationErrorMessage = [];
		const numericRegex = /^\d+$/; // Numeric values only
		
		$("[id^=labAssignList_dd-]").each( function() {
			var list_id = $(this).attr('id');
			var sub_id = list_id.substr(list_id.indexOf("-")+1);
			var lab_id = $(this).val();
			var lab_name = $(this).find('option:selected').text();
			
			//validate lab_id, must be numeric value
			if (!numericRegex.test(lab_id)) {
				validationError = true;
				validationErrorMessage.push("Something wrong with the lab selection.  Please refresh the page and try again.");
			}
			else {
				//need to add 2 backslashes before the period for jquery
				$('#labAssigned-'+sub_id.replace('.','\\.')).text(lab_name);
				
				assignList = assignList + sub_id + "-" + lab_id +",";
			}
		});
			
		if (validationError) {
			const errorHtml = `
				<ol>
						${validationErrorMessage.map((error) => `<li>${error}</li>`).join('')}
				</ol>
			`;
			$('#modal-body').html(errorHtml);
			openModal();
			hideLoading();
			return;
		}
		
		$.post('validation_validationTool.php', {update: 1, assignList: assignList, project_id: project_id, phase_id: phase_id, token: token }, function(result) {
			var now = new Date();
			var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+now.getMonth()+"/"+now.getDate()+"/"+now.getYear();
			
			if(result=="Lab assignment updated Successfully." || result=="No changes made.") {
				//hide text display
				$("[id^=labAssigned-]").each( function () {
					$(this).css('display','block');
				});
				
				//show drop down list
				$("[id^=labAssignList-]").each( function () {
					$(this).css('display','none');
				});
				
				//hide 'edit button'
				$('#editLabAssign_Btn').css('display','block');
				
				//show 'update button'
				$('[id^=updateLabAssign_Btn-]').css('display','none');
			}					
			$('#update_status').html(result+"("+timestamp+")");
			$('#update_status').css('display','block');
			
			hideLoading();
		});
		
	});
});

//back to project info list
$('#projectList_btn').live('click', function () {
	window.location.hash = "projectList-1-0-0-0-0-3";
});

//project status filter : dropdown menu
$('#projectStatus_btn').live('change', function() {
	var oldThis = $(this);
	var show_inactive;
	if ($('#show_inactive').is(':checked'))
		show_inactive = 1;
	else
		show_inactive = 0;
	
	window.location.hash = "projectList-"+oldThis.val()+"-"+show_inactive+"-0-0-0-3";
});

//inactive checkbox filter
$('#show_inactive').live('change', function() {
	var status = $('#projectStatus_btn').val();
	var show_inactive;
	var infoArray = window.location.hash.split('-');
	if ($(this).is(':checked'))
		show_inactive = 1;
	else
		show_inactive = 0;

	window.location.hash = "projectList-"+infoArray[1]+"-"+show_inactive+"-"+infoArray[3]+"-"+infoArray[4]+"-"+infoArray[5]+"-"+infoArray[6];
});
	
//Add project button
$("#addProject_Btn").live('click', function() {
	window.location.hash = "addProject-1";
});

//project Info button
$('div[id^=detailsProject-]').live('click', function() {
	var oldThis = $(this);
	var idArr = oldThis.attr('id').split('-');
	window.location.hash = "detailsProject-4-"+idArr[1]+"-0";
});

//edit project button
$('div[id^=editProject-]').live('click', function() {
	var oldThis = $(this);
	var idArr = oldThis.attr('id').split('-');
	window.location.hash = "editProject-3-"+idArr[1];
});
	
//save project button
$("#createProject_Btn").live('click', function() {
	checkSESSION(0,function() {
		let validationError = false;
		var validationErrorMessage = [];

		// Form fields
		const token = $('#token').val();
		const vendor = $('#vendor').val().trim();
		const projectName = $('#projectName').val().trim();
		const modelName = $('#modelName').val().trim();
		const modelNum = $('#modelNum').val().trim();
		var brandPrimary = $('#brandPrimary').val().trim();
		const tier = $('#tier').val().trim();
		const category = $('#category').val().trim();
		const phase = $('#phase').val().trim();
		const projectPrime = $('#projectPrime').val().trim();
		const projectFolder = $('#projectFolder').val().trim();
		let inscopeSub = ',';
		let inscopeScopeBundle = ',';
		const details = $('#details').val().trim();
		let brand = ',';
		let brandCount = 0;
		$("input:checkbox[name=brandSelect]:checked").each(function() {
			brand += `${$(this).val().trim()},`;
			brandCount++;
		});

		// Regex patterns
		const numericRegex = /^\d+$/; // Numeric values only
		const noScriptRegex = /^(?!.*<script>).*$/i; // Disallow <script> tag
		const noScriptRegexGH = /<script\b[^>]*>([\s\S]*?)<\/script(?:\s+[^>]*)?>/gi; //script tag match from GitHub code scanner suggestion
		const folderPathRegex = /^(?!.*<script>).*$/i; // Folder path without <script>
		const allowedValuesRegex = /^(1|2|5)$/; // Values 1, 2, or 5 for brandPrimary
		const tierCategoryRegex = /^(0|1|2|3)$/; // Values 0, 1, 2, 3 for tier and category

		// Helper function to check required fields
		const checkRequired = (field, fieldName) => {
			console.log(field, fieldName);
				if (field == 0 || field == '') {
					validationError = true;
					validationErrorMessage.push(`${fieldName} is required.`);
					return false;
				}
				return true;
		};

		// Vendor validation
		if (checkRequired(vendor, "Vendor") && !numericRegex.test(vendor)) {
			validationError = true;
			validationErrorMessage.push("Invalid Vendor selection.  Please choose from drop down list.");
		}

		// Project name validation
		if (checkRequired(projectName, "Project name") && !noScriptRegex.test(projectName)) {
			validationError = true;
			validationErrorMessage.push("Project name cannot contain script tags.");
		}

		// Model name validation
		if (checkRequired(modelName, "Model name") && !noScriptRegex.test(modelName)) {
				validationError = true;
				validationErrorMessage.push("Model name cannot contain script tags.");
		}

		// Model number validation
		if (checkRequired(modelNum, "Model number") && !noScriptRegex.test(modelNum)) {
				validationError = true;
				validationErrorMessage.push("Model number cannot contain script tags.");
		}

		// Brand validation
		if (brandCount === 0) {
				validationError = true;
				validationErrorMessage.push("Band is required.");
		}
		
		// Brand primary validation
		if (brandPrimary && !numericRegex.test(brandPrimary)) {
				validationError = true;
				validationErrorMessage.push("Invalid Primary Brand selection.  Please choose from drop down list.");
		}

		// Tier validation
		if (checkRequired(tier, "Tier") && !tierCategoryRegex.test(tier)) {
				validationError = true;
				validationErrorMessage.push("Invalid Tier selection.  Please choose from drop down list.");
		}

		// Category validation
		if (checkRequired(category, "Category") && !tierCategoryRegex.test(category)) {
				validationError = true;
				validationErrorMessage.push("Invalid Category selection.  Please choose from drop down list.");
		}

		// Phase validation
		if (checkRequired(phase, "Phase") && !numericRegex.test(phase)) {
				validationError = true;
				validationErrorMessage.push("Invalid Phase selection.  Please choose from drop down list.");
		}

		// Project prime validation
		if (checkRequired(projectPrime, "Project prime") && !numericRegex.test(projectPrime)) {
				validationError = true;
				validationErrorMessage.push("Invalid Project Prime selection.  Please choose from drop down list.");
		}

		// Project folder validation
		if (checkRequired(projectFolder, "Project folder") && !folderPathRegex.test(projectFolder)) {
				validationError = true;
				validationErrorMessage.push("Invalid project folder path.");
		}

		// Details validation
		if ((match = noScriptRegexGH.exec(details)) !== null) {
				validationError = true;
				validationErrorMessage.push("Details cannot contain script tags.");
		}

		
		// Display errors if any
		if (validationError) {
			const errorHtml = `
				<ol>
						${validationErrorMessage.map((error) => `<li>${error}</li>`).join('')}
				</ol>
			`;
			$('#modal-body').html(errorHtml);
			openModal();
			return;
		}
		

		// Further validation
		//check if it is Koodo or clearnet, if so, category can only be 'standalone'
		if ( (brand.indexOf(',2,') > -1 || brand.indexOf(',3,') > -1 || brand.indexOf(',4,') > -1 ) && category > 1) {
			saveResult = confirm("Selected brand(s) can only use Standalone category.  Do you want to proceed with Standalone category?");
			if (!saveResult) {
				return;
			}
			else {
				category.val('1');
			}
		}

		showLoading('none');
		//collect all inscope TCG Subject into a string.
		validationError = false;
		$("input:checkbox[id^='tcgSub-']").each(function() {			
			//get selected val
			if (this.checked) {
				var _selected_val = $(this).val();
				validationErrorMessage = [];
				//validate selection.  should be numeric
				if (!numericRegex.test(_selected_val)) {
					validationErrorMessage.push("Invalid In-Scope Test Area selection.  Please choose from the list.");
					validationError = true;
					return false; // breaks
				}
				else {
					inscopeSub += _selected_val +",";
				}
			}			
		});
		
		if (validationError) {
			const errorHtml = `
				<ol>
						${validationErrorMessage.map((error) => `<li>${error}</li>`).join('')}
				</ol>
			`;
			$('#modal-body').html(errorHtml);
			openModal();
			return;
		}
		
		//collect all inscope scope_bundle into a string.
		validationError = false;
		$("input:checkbox[id^='scopeBundle-']").each(function() {
			//get selected val
			if (this.checked) {
				var _selected_val = $(this).val();
				validationErrorMessage = [];
				//validate selection.  should be numeric
				if (!numericRegex.test(_selected_val)) {
					validationErrorMessage.push("Invalid In-Scope Test Area selection.  Please choose from the list.");
					validationError = true;
					return false; // breaks
				}
				else {
					inscopeScopeBundle += _selected_val +",";
				}
			}
		});
		
		if (validationError) {
			const errorHtml = `
				<ol>
						${validationErrorMessage.map((error) => `<li>${error}</li>`).join('')}
				</ol>
			`;
			$('#modal-body').html(errorHtml);
			openModal();
			return;
		}
		
		
		//if only 1 brand selected, change primpary brand to the selected brand
		if (brandCount < 2) {
			brandPrimary = brand.replace(/,/g,"");
		}

		const project_details = {
			vendor_id: vendor, 
			project_name: projectName, 
			model_name: modelName,
			model_number: modelNum, 
			brand: brand, 
			brand_primary: brandPrimary, 
			tier_id: tier, 
			category_id: category, 
			phase_id: phase, 
			projectPrime_id: projectPrime, 
			project_folder: projectFolder,
			inscope_sub: inscopeSub, 
			inscope_scopeBundle: inscopeScopeBundle, 
			details: details,
			updateType: 1 ,
			token: token
		};

		$.post('validation_updateProject.php', project_details , function(result) {
			var now = new Date();
			var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+now.getMonth()+"/"+now.getDate()+"/"+now.getYear();
			if (result=='updateResult_1') {
				window.location.hash = 'detailsProject-5-'+vendor+"-"+projectName.replace(/\-/g,"&#150;")+"-"+brandPrimary+"-1";
			}
			else {
				$("#update_status").html(result+" ("+timestamp+")");
				$("#update_status").css("display","block");
				hideLoading('none');
			}
		});
		
	});
});	

//update project info
$("#updateProject_Btn").live('click', function() {
	checkSESSION(0,function() {
		// var project_prime = $('#projectPrime');
		// var project_folder = $('#projectFolder');
		// var inscope_sub = ',';
		// var inscope_scopeBundle = ',';
		// var details = $('#details');
		// var project_id = $('#project_id');
		// var phase = $('#phase');
		// var status = $('#projectStatus');
		// var inactive = $('#is_enabled');
		// var is_enabled;
		// var version = $("#version");
		// var sw = $('#sw');
		// var hw = $('#hw');

		let validationError = false;
		let validationErrorMessage = [];

		const token = $('#token').val();
		const projectPrime = $('#projectPrime').val().trim();
		const projectFolder = $('#projectFolder').val().trim();
		let inscopeSub = ',';
		let inscopeScopeBundle = ',';
		const details = $('#details').val().trim();
		const projectId = $('#project_id').html();
		const phase = $('#phase').val().trim();
		const status = $('#projectStatus').val().trim();
		const is_enabled = $('#is_enabled').is(":checked") ? 0 : 1;
		const version = $("#version").val().trim();
		const sw = $('#sw').val().trim();
		const hw = $('#hw').val().trim();

		const numericRegex = /^\d+$/; // Numeric values only
		const noScriptRegex = /^(?!.*<script>).*$/i; // Disallow <script> tag
		const noScriptRegexGH = /<script\b[^>]*>([\s\S]*?)<\/script(?:\s[^>]*)?>/gi; //script tag match from GitHub code scanner suggestion
		const folderPathRegex = /^(?!.*<script>)[\w\-\/\\]*$/i; // Folder path without <script>
		
		// Helper function to check required fields
		const checkRequired = (field, fieldName) => {
			if (!field) {
					validationError = true;
					validationErrorMessage.push(`${fieldName} is required.`);
					return false;
			}
			return true;
		};
		
		// Phase validation
		if (checkRequired(phase, "Phase") && !numericRegex.test(phase)) {
			validationError = true;
			validationErrorMessage.push("Invalid Phase selection.  Please select from drop down list.");
		}

		// Project prime validation
		if (checkRequired(projectPrime, "Project prime") && !numericRegex.test(projectPrime)) {
			validationError = true;
			validationErrorMessage.push("Invalid Project prime selection.  Please select from drop down list.");
		}

		// Project folder validation
		if (checkRequired(projectFolder, "Project folder") && !noScriptRegex.test(projectFolder)) {
			validationError = true;
			validationErrorMessage.push("Project folder cannot contain script tags.");
		}

		// Details validation
		if ((match = noScriptRegexGH.exec(details)) !== null) {
			validationError = true;
			validationErrorMessage.push("Details cannot contain script tags.");
		}

		// TRP version validation
		if (checkRequired(version, "TRP version") && !numericRegex.test(version)) {
			validationError = true;
			validationErrorMessage.push("Invalid TRP version selection.  Please select from drop down list.");
		}

		// SW validation
		if (sw && !noScriptRegex.test(sw)) {
			validationError = true;
			validationErrorMessage.push("Invalid SW.");
		}
		
		// HW validation
		if (hw && !noScriptRegex.test(hw)) {
			validationError = true;
			validationErrorMessage.push("Invalid HW.");
		}

		// Display errors if any
		if (validationError) {
			const errorHtml = `
				<ol>
						${validationErrorMessage.map((error) => `<li>${error}</li>`).join('')}
				</ol>
			`;
			$('#modal-body').html(errorHtml);
			openModal();
			return;
		}

		//collect all inscope TCG Subject into a string.
		validationError = false;
		validationErrorMessage = [];
		$("input:checkbox[id^='tcgSub-']").each(function() {
			//must be numeric value
			if (this.checked && !numericRegex.test($(this).val())) {
				validationError = true;
				validationErrorMessage.push("Invalid Test Area selection.  Please select from the list.");
				return false;
			}
			else {
				inscopeSub += this.checked? $(this).val() +"," : "";
			}
		});
		
		//collect all inscope scope_bundle into a string.
		$("input:checkbox[id^='scopeBundle-']").each(function() {
			if (this.checked && !numericRegex.test($(this).val())) {
				validationError = true;
				validationErrorMessage.push("Invalid Scope Bundle selection.  Please select from the list.");
				return false;
			}
			else {
				inscopeScopeBundle += this.checked? $(this).val() +"," : "";
			}
		});
		
		// Display errors if any
		if (validationError) {
			const errorHtml = `
				<ol>
						${validationErrorMessage.map((error) => `<li>${error}</li>`).join('')}
				</ol>
			`;
			$('#modal-body').html(errorHtml);
			openModal();
			return;
		}

		$.post('validation_updateProject.php', {projectPrime_id: projectPrime, project_folder: projectFolder, inscope_sub: inscopeSub, inscope_scopeBundle: inscopeScopeBundle, details: details, project_id: projectId, phase_id: phase, status: status, is_enabled: is_enabled, version: version, sw: sw, hw: hw, updateType: 2, token: token }, function(result) {
			var now = new Date();
			var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
			if (result=='updateResult_2') {
				window.location.hash = "detailsProject-4-"+projectId+"-2";		
			}
			else {
				$("#update_status").html(result+" ("+ timestamp +")");
				$("#update_status").css("display","block");
				hideLoading("none");
			}
		});
	});
});

//Cancel update project info
$("#cancel_updateProject_Btn").live('click', function() {
	checkSESSION(0,function() {
		var project_id = $('#project_id');
	
		showLoading('none');
		window.location.hash = "detailsProject-4-"+project_id.html()+"-0";		
		hideLoading("none");

	});
});

//show change logs
$("#showLog_Btn").live('click', function() {
	//show change logs
	var oldThis = $(this);
	
	if (oldThis.html() == "Hide change logs [-]") {
		$('#logs_area').css('display','none');
		oldThis.html("Show change logs [+]");
	}
	else {
		var project_id = $('#project_id').html();
		checkSESSION(0,function() {
			showLoading("#logs_area", function() {
				$("#logs_area").load('logs.php',{logType: 1, project_id: project_id}, function() {
					oldThis.html("Hide change logs [-]");
					hideLoading("#logs_area");
				});	
			});
		});
	}
});

//show tester's comments for each test area
$("#showComment_Btn").live('click', function() {
	var oldThis = $(this);
	var project_id = $('#project_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();
	var phase_id = $('#phase_id').html();
	
	if (oldThis.html() == "Hide Comments [-]") {
		$('#comment_tr').css('display','none');
		oldThis.html("Show Comments [+]");
	}
	else {
		var project_id = $('#project_id').html();
		checkSESSION(0,function() {
			showLoading("#comment_area", function() {
				$("#comment_area").load('validationTool_TCGSubjectComment.php',{type: 1, project_id: project_id, tcg_subject_id: tcg_subject_id, phase_id: phase_id}, function() {
					oldThis.html("Hide Comments [-]");
					$('#comment_tr').css('display','table-row');
					hideLoading("#comment_area");
				});	
			});
		});
	}
});

//load phase info when phase-dropdownlist change during project info update
$("#phase").live('change', function() {
	var project_id = $('#project_id');
	var phase = $('#phase');
	var sw = $('#sw');
	var hw = $('#hw');
	var version = $('#version');
	showLoading('none');
	$.post('validation_updateProject.php', {updateType:3, project_id: project_id.html(), phase_id: phase.val()}, function(result) {

		var infoArray = result.split('-');

		version.val(infoArray[0]);
		sw.val(infoArray[1]);
		hw.val(infoArray[2]);
		hideLoading("none");
	});
});

//start validation button
$('div[id^=validation-]').live('click', function () {
	var oldThis = $(this);
	var infoArray = oldThis.attr('id').split('-');
	
	window.location.hash = "validationTool-2-"+infoArray[1];
});
	
//tcg_sub test button
$("div[id^=testBtn-]").live('click', function() {
	var oldThis = $(this);
	/*array info
	1 $current_project_id .
	2$current_tcg_subject
	3 $current_tier
	4 $current_scope_id
	5 $current_phase
	6 $current_category
	7 $current_brand
	8 $latest_version
	9 $totalTC; */
	var infoArray = oldThis.attr('id').split('-'); 
	window.location.hash = "tcgSub-"+infoArray[1]+"-"+infoArray[2]+"-"+infoArray[3]+"-"+infoArray[4]+"-"+infoArray[5]+"-"+infoArray[6]+"-"+infoArray[7]+"-"+infoArray[8]+"-"+infoArray[9];
});

//scope bundle test button
$("div[id^=sb_testBtn-]").live('click', function() {
	var oldThis = $(this);
	/*array info
	1 $current_project_id .
	2 $scope_bundle_id
	3 $current_tier
	4 $current_scope_id
	5 $current_phase
	6 $current_category
	7 $current_brand
	8 $latest_version
	9 $totalTC; */
	var infoArray = oldThis.attr('id').split('-'); 
	window.location.hash = "tcgSB-"+infoArray[1]+"-"+infoArray[2]+"-"+infoArray[3]+"-"+infoArray[4]+"-"+infoArray[5]+"-"+infoArray[6]+"-"+infoArray[7]+"-"+infoArray[8]+"-"+infoArray[9];
});

//enable test case button
$("div[id^=enableTestCase_btn-]").live('click', function() {
	var oldThis = $(this);
	/*array info
	project_id
	test_case_id
	tcg_subject
	phase_id
	date_created
	date_modified
	*/
	var project_id = $('#project_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();
	var scope_bundle_id = $('#scope_bundle_id').html();
	var phase_id = $('#phase_id').html();
	var infoArray = oldThis.attr('id').split('-'); 
	var testcase_id = infoArray[1];
	
	//is this tcg subject or scope bundle?
	if (scope_bundle_id != '') {
		//add test result
		showLoading("none");
		$.post('validation_validationTool_scopeBundle.php', {totalTC:'enableTestCase', project_id: project_id, scope_bundle_id: scope_bundle_id, phase_id: phase_id, testcase_id: testcase_id }, function(result) {
			if (result=='added')
				window.location.reload();
			else {
				hideLoading();
				alert(result);
			}
		});
	}
	else {
		//add test result
		showLoading("none");
		$.post('validation_validationTool_TCGSubject.php', {totalTC:'enableTestCase', project_id: project_id, tcg_subject_id: tcg_subject_id, phase_id: phase_id, testcase_id: testcase_id }, function(result) {
			if (result=='added')
				window.location.reload();
			else {
				hideLoading();
				alert(result);
			}
		});
	}
});

//tcg_sub view prev result button (used when there is no test case for later phases OR testing havent started yet for current phase)
$("div[id^=viewPrevResult_Btn-]").live('click', function() {
	var oldThis = $(this);
	/*array info
	1 $current_project_id .
	2$current_tcg_subject
	3 $current_tier
	4 $current_scope_id
	5 $current_phase
	6 $current_category
	7 $current_brand
	8 $latest_version
	9 $totalTC; set to 'v' means view past result only*/
	var infoArray = oldThis.attr('id').split('-'); 
	window.location.hash = "tcgSub-"+infoArray[1]+"-"+infoArray[2]+"-"+infoArray[3]+"-"+infoArray[4]+"-"+infoArray[5]+"-"+infoArray[6]+"-"+infoArray[7]+"-"+infoArray[8]+"-v";
});

//scope bundle view prev result button (used when there is no test case for later phases OR testing havent started yet for current phase)
$("div[id^=viewPrevResult_sb_Btn-]").live('click', function() {
	var oldThis = $(this);
	/*array info
	1 $current_project_id .
	2 $scope_bundle_id
	3 $current_tier
	4 $current_scope_id
	5 $current_phase
	6 $current_category
	7 $current_brand
	8 $latest_version
	9 $totalTC; set to 'v' means view past result only*/
	var infoArray = oldThis.attr('id').split('-'); 
	window.location.hash = "tcgSB-"+infoArray[1]+"-"+infoArray[2]+"-"+infoArray[3]+"-"+infoArray[4]+"-"+infoArray[5]+"-"+infoArray[6]+"-"+infoArray[7]+"-"+infoArray[8]+"-v";
});

//Save test case result button
$('#save_result_btn').live('click', function() {
	checkSESSION(0,function() {
		var token = $('#token').val();
		var result_id = $('#result_id').html();
		var idArr2 = $('[id^='+result_id+'-]').attr('id').split("-");
		var testcase_id = idArr2[1];
		var test_row_id = idArr2[2];
		
		var sw = String($('#sw').val() || '').trim();
		var hw = String($('#hw').val() || '').trim();
		var MIN = String($('#MIN').val() || '').trim();
		var IMEI = String($('#IMEI').val() || '').trim();
		var previousCommentContent = $('#comment-'+result_id+"_").clone();
		previousCommentContent.find('br').replaceWith('\n');
		var prevComment = String(previousCommentContent.text() || '').trim();
		var comment = String($('#comment').val() || '').trim();
		var result_type_id = $('input:radio[name=result]:checked').val();
		var result_name = $('#result_name-'+result_type_id).text();
		var tester_id = $('#user_id').html();
		var date_modified = $('#date_modified').html();
		var goto_next = $('#goto_next');
		var goto_next_val = $('#goto_next').is(':checked');
		var project_id = $('#project_id').html();
		var scope_bundle_id = $('#scope_bundle_id').html();
		
		
		// Regex patterns
		const noScriptRegex = /^(?!.*<script>).*$/i; // Disallow <script> tag
		const noScriptRegexGH = /<script\b[^>]*>([\s\S]*?)<\/script(?:\s+[^>]*)?>/gi; //script tag match from GitHub code scanner suggestion
		
		//device info validaiton
		if (sw == '') {
			alert('Please provide software version');
			$('#sw').focus();
		}
		else if( !noScriptRegex.test(sw)) {
			alert('Software version cannot contain script tags.');
			$('#sw').focus();
		}
		else if ( MIN == '' || MIN.replace(/[0-9]*/g, "") != '' || MIN.length < 10) {
			alert('Please provide 10 digits MIN number (ex. 6478841234)');
			$('#MIN').focus();
		}
		else if ( IMEI == '' || IMEI.replace(/[0-9]*/g, "") != '' || IMEI.length < 14) {
			alert('Please provide 14-15 digits IMEI number (ex. 357930040012345)');
			$('#IMEI').focus();
		}
		else if ( hw != '' && !noScriptRegex.test(hw)) {
			alert('Hardware version cannot contain script tags.');
			$('#sw').focus();
		}
		else { 	
			//if hardware info nor provided. then record it as 'N/A'
			if ( hw == '') {
				hw='N/A';
			}			
		
			//test result validation
			if (result_type_id==undefined) {
				alert("Please select a result");
			}
			else if (result_type_id > 1 && comment=='') {
				alert("Please provide a comment");
			}
			else if (comment != '' && ( (match = noScriptRegexGH.exec(comment)) !== null )) {
			//else if (comment != '' && !noScriptRegex.test(comment)) {
				alert('Comment cannot contain script tags.');
			}
			else {
				// check if 'goto_next' is checked
				var next_result_id = -1;	// -1 = no next row
				var next_testcase_id = -1;
				var next_row_id = -1;
				if (goto_next_val) {
					//check if there is a 'next test case' in the list
					var test_row_id = $('#test_row_id').html();
					var check_next_row = parseInt(test_row_id)+1;
					//if next test case exist, 
					if ($('[id$=-'+check_next_row+'-]').length) {
						
						//idArr[result_id,testcase_id,test_row_id];
						var idArr = $('[id$=-'+check_next_row+'-]').attr('id').split("-");
						next_result_id = idArr[0];	
						next_testcase_id = idArr[1];
						next_row_id = idArr[2];
						
						//highlight next row
						
						//deselect test case result box by highlighting the background
						$('.currentResult_selected').css('background-color','#ffffff');
						$('.currentResult_selected').attr('class','currentResult_selectable');
						//highlight test case name
						$('.testcase_name').css('background-color','#F2EFFB');
						$('#tc_name__'+next_testcase_id+"__").css('background-color','#FFFFCC');
						
						//select and deselect test case result box by highlighting the background
						$('.currentResult_selected').css('background-color','#ffffff');
						$('.currentResult_selected').attr('class','currentResult_selectable');
						$("[id^="+next_result_id+"-"+next_testcase_id+"]").attr('class','currentResult_selected');
						$("[id^="+next_result_id+"-"+next_testcase_id+"]").css('background-color','#FFFFCC');
					}					
				}
				
				//check if previous result exist
				var saveResult = true;
				if ($("#resultSpan_"+result_id).html() != '') {
					saveResult = confirm("Do you want to change previous result?");
				}
				
				if (saveResult) {
				var displayCheck = parseInt($('#showTestCase').css('height'));
					showLoading("#showTestCase", function() {
						$("#showTestCase").load('validation_validationTool_resultForm.php',{result_id: result_id,sw: sw, hw: hw, MIN: MIN, IMEI: IMEI, result_type_id: result_type_id, comment: comment, tester_id: tester_id, date_modified: date_modified, next_result_id: next_result_id, next_testcase_id: next_testcase_id, next_row_id: next_row_id, goto_next: goto_next_val, testcase_id: testcase_id, test_row_id: test_row_id, project_id: project_id, update: 1, scope_bundle_id: scope_bundle_id, token: token }, function() {
							var new_showTestCase_height = parseInt($('#showTestCase').css('height'));			
							//place holder behind showTestCase DIV so overflow would work above it.
							$('#placeHolder').css({'height': new_showTestCase_height});
							
							//if first click, then adjust overflow div to show showTestCase within the screen
							if (displayCheck == 0) {
								$('#testResult_overflow').css({'height':(($(window).height())-700)+'px'});
							}
							
							//display new comment and result
							var updateStatus = $('#update_status').html();
							if(updateStatus.indexOf("Test result saved") >= 0) {
								var currentPhase_name = '['+$('#phase_name').text()+'] - ';
								if (comment != '')
									comment = currentPhase_name+comment;
								if (prevComment != '') {
									if (prevComment.indexOf(currentPhase_name) >= 0)
										comment = prevComment.substr(0,prevComment.indexOf(currentPhase_name))+'\n'+comment;
									else
										comment = prevComment+'\n'+comment;
								}
								var resultLabel = $('<span>')
									.attr('id', 'resultSpan_' + result_id)
									.attr('class', 'result_' + result_type_id)
									.text(result_name);
								$("[id^="+result_id+"-]").empty().append(resultLabel);
								$('#comment-'+result_id+"_").text(comment).css('white-space', 'pre-line');
								hideLoading("#showTestCase");
							}
							else if(updateStatus.indexOf("Invalid Parameters") >= 0) {
								//do nothing, error prompt will display on screen to show user what fields have invalid values.
								
								hideLoading("#showTestCase");
							}
							else {
								//saveResult = confirm("Some test cases were being modified by other testers. Do you want to reload the test results on this page?");
								saveResult = confirm(updateStatus+"  Do you want to reload the test results on this page?");
				
								if (saveResult) {
								window.location.reload();
								
								/*loadAjax('#internal-wrapper',location.hash.substring(1), function() {
									$("#showTestCase").load('validation_validationTool_resultForm.php',{result_id: result_id,update: 2, status_msg: updateStatus}, function() {
										hideLoading("#showTestCase");			
									});	
								});*/								
								}
							}					
						});					
					});
				}			
			}
		}
	});
});

//Save test case result button
$('#save_tcgSub_comment_btn').live('click', function() {
	checkSESSION(0,function() {
		var comment = String($('#tcgSub_phase_comment').val() || '').trim();
		var project_id = $('#project_id').html();
		var phase_id = $('#phase_id').html();
		var tcg_subject_id = $('#tcg_subject_id').html();
		
		var scope_bundle_id = $('#scope_bundle_id').html();
		
		// Regex patterns
		const noScriptRegex = /^(?!.*<script>).*$/i; // Disallow <script> tag
		const noScriptRegexGH = /<script\b[^>]*>([\s\S]*?)<\/script(?:\s+[^>]*)?>/gi; //script tag match from GitHub code scanner suggestion
				
		if (comment == '') {
			alert('Please provide a comment');
			$('#tcgSub_phase_comment').focus();
		}
		else if ((match = noScriptRegexGH.exec(comment)) !== null ) {
			alert('Comment cannot contain script tags.');
			$('#tcgSub_phase_comment').focus();
		}
		else {
			showLoading("none");
			$.post('validationTool_TCGSubjectComment.php', {type:2, project_id: project_id, tcg_subject_id: tcg_subject_id, phase_id: phase_id, comment: comment, token: $('#token').val()}, function(result) {
				$('#result_msg').html(result);
				hideLoading();
				$('#delete_tcgSub_comment_btn').css('display','block');
			}).fail(function(xhr) {
				$('#result_msg').text(xhr.responseText || 'Unable to save comment.');
				hideLoading();
			});
		}
	});	
});

//Save test case result button
$('#delete_tcgSub_comment_btn').live('click', function() {
	checkSESSION(0,function() {
		var saveResult = true;
		saveResult = confirm("Are you sure you want to delete the comment?");
		
		if (saveResult) {
			var project_id = $('#project_id').html();
			var phase_id = $('#phase_id').html();
			var tcg_subject_id = $('#tcg_subject_id').html();
			
			showLoading("none");
			$.post('validationTool_TCGSubjectComment.php', {type:3, project_id: project_id, tcg_subject_id: tcg_subject_id, phase_id: phase_id, token: $('#token').val()}, function(result) {
				$('#result_msg').html(result);
				hideLoading();
				$('#delete_tcgSub_comment_btn').css('display','none');
				$('#tcgSub_phase_comment').val('');	
			}).fail(function(xhr) {
				$('#result_msg').text(xhr.responseText || 'Unable to delete comment.');
				hideLoading();
			});
		}
	});	
});

//Progress Report Button
$('#progress_report_Btn').live('click', function() {

	
});
	
//Test result Summary Button
$('[id^=test_result_summary_Btn-]').live('click', function() {
	var idArr = $(this).attr('id').split("-");
	var project_id = idArr[1];
	var tcg_subject_id = idArr[3];
	var phase_id = idArr[5];
		
	window.open('test_result_summary.php?project_id='+ project_id+'&tcg_subject_id='+tcg_subject_id+'&phase_id='+phase_id,'_blank',"width=850,height=500,scrollbars=1,location=no,directories=no");
});

//Test result Summary Button Scope Bundle
$('[id^=test_result_summary_scope_bundle_Btn-]').live('click', function() {
	var idArr = $(this).attr('id').split("-");
	var project_id = idArr[1];
	var scope_bundle_id = idArr[3];
	var phase_id = idArr[5];
		
	window.open('test_result_summary.php?project_id='+ project_id+'&scope_bundle_id='+scope_bundle_id+'&phase_id='+phase_id,'_blank',"width=850,height=500,scrollbars=1,location=no,directories=no");
});

//copy result summary button
$('#copy_result_summary_Btn').live('click', function() {
	$("#resultSummary").copy();
});
	
//show previous phase's result column
$("#showPrevPhase").live('click', function() {
	var colCount = $('#testResult th').length;
	var foundCol = 2;
	var found = false;
	//look for the previous phase that is not shown yet
	while ( !found && foundCol < colCount) {
		if($('#testResult th:nth-child('+foundCol+')').css('display')=='none')
			foundCol++;
		else 
			found = true;
	}
	
	if (foundCol>2)
		$('#testResult_body td:nth-child('+(foundCol-1)+'), #testResult th:nth-child('+(foundCol-1)+')').show();
		
	if (foundCol==3)
		$("#showPrevPhaseDIV").hide();
			
	$("#showNextPhaseDIV").show();
		
	found = false;
	while ( !found && foundCol < colCount) {
		if($('#testResult th:nth-child('+foundCol+')').css('display')!='none')
			foundCol++;
		else 
			found = true;
	}

	$('#testResult_body td:nth-child('+(foundCol-1)+'), #testResult th:nth-child('+(foundCol-1)+')').hide();
});
	
//show next phase's result column
$("#showNextPhase").live('click', function() {
	var colCount = $('#testResult th').length;
	var foundCol = colCount-1;
	var found = false;
	while ( !found && foundCol > 1) {
		if($('#testResult th:nth-child('+foundCol+')').css('display')=='none')
			foundCol--;
		else 
			found = true;
	}

	if (foundCol<colCount-1)
		$('#testResult_body td:nth-child('+(foundCol+1)+'), #testResult th:nth-child('+(foundCol+1)+')').show();
		
	if (foundCol==colCount-2)
		$("#showNextPhaseDIV").hide();
			
	$("#showPrevPhaseDIV").show();
		
	found = false;
	while ( !found && foundCol > 1) {
		if($('#testResult th:nth-child('+foundCol+')').css('display')!='none')
			foundCol--;
		else 
			found = true;
	}
	$('#testResult_body td:nth-child('+(foundCol+1)+'), #testResult th:nth-child('+(foundCol+1)+')').hide();
});

//hide test case info
$("#closeTestcase").live('click', function() {

	//minimize placeholder height behind showTestCase
	$('#placeHolder').css({'height': '0px'});
	//clear showTestCase
	$("#showTestCase").html("");
	
	//resize test case result list height to the bottom of the page
	$('#testResult_overflow').css({'height':(($(window).height())-375)+'px'});
});

//show test case info
$('.currentResult_selectable').live({

	click: function() {
		var oldThis = $(this);
		//select and deselect test case result box by highlighting the background
		$('.currentResult_selected').css('background-color','#ffffff');	
		$('.currentResult_selected').attr('class','currentResult_selectable');		
		oldThis.attr('class','currentResult_selected');
		var old_showTestCase_height = parseInt($('#showTestCase').css('height'));
		var displayCheck = parseInt($('#showTestCase').css('height'));
		var idArr = oldThis.attr('id').split("-");
		var result_id = idArr[0];
		var testcase_id = idArr[1];
		var test_row_id = idArr[2];
		var project_id = $('#project_id').html();

		//highlight test case name
		$('.testcase_name').css('background-color','#F2EFFB');
		$('#tc_name__'+testcase_id+"__").css('background-color','#FFFFCC');
		
		var scope_bundle_id = $('#scope_bundle_id').html();
		
		showLoading("#showTestCase", function() {
			checkSESSION(0,function() {		
				
				$("#showTestCase").load('validation_validationTool_resultForm.php',{result_id: result_id, test_row_id: test_row_id, testcase_id: testcase_id, project_id: project_id, update: 0, scope_bundle_id: scope_bundle_id}, 
				function() {
					
					var new_showTestCase_height = parseInt($('#showTestCase').css('height'));			
					//place holder behind showTestCase DIV so overflow would work above it.
					$('#placeHolder').css({'height': new_showTestCase_height});
					
					//if first click, then adjust overflow div to show showTestCase within the screen
					if (displayCheck == 0) {
						$('#testResult_overflow').css({'height':(($(window).height())-700)+'px'});
					}
					//var newHeightDiff;
					//newHeightDiff = old_showTestCase_height - new_showTestCase_height;
					//$('#testResult_overflow').css({'height':(($('#testResult_overflow').height())+newHeightDiff)+'px'});
					
					//check multiwrite
					if ($("input[name='result']:checked").val()) {
						//if result list != resultform result, then reload result list
						var resultArr = new Array("","Pass","Fail","N/A","Undetermined","Informative");
						var resultList_val = $("#resultSpan_"+result_id).html();
						//alert($("input[name='result']:checked").val());
						if (jQuery.inArray(resultList_val, resultArr)!=$("input[name='result']:checked").val()) {
							saveResult = confirm("Some test cases were being modified by other testers. Do you want to reload the test results on this page?");
				
							if (saveResult) {
								window.location.reload();
								/*	showLoading("none");
									$("#showTestCase").load('validation_validationTool_resultForm.php',{result_id: result_id, test_row_id: test_row_id, testcase_id: testcase_id, update: 0}, function() {
										hideLoading("#showTestCase");			
									});	
								//});*/
							}							
						}
					}
					hideLoading("#showTestCase");			
				});				
			});		
		});
	},
	mouseover: function() {
		$(this).css('background-color','#ffffcc');
		var oldThis = $(this);
		var idArr = oldThis.attr('id').split("-");
		var result_id = idArr[0];
		var testcase_id = idArr[1];
		$('#tc_name__'+testcase_id+"__").css('background-color','#FFFFCC');
		
	},
	mouseout: function() {
		if ($(this).attr('class') != 'currentResult_selected') {
			$(this).css('background-color','#ffffff');
			var oldThis = $(this);
			var idArr = oldThis.attr('id').split("-");
			var result_id = idArr[0];
			var testcase_id = idArr[1];
			$('#tc_name__'+testcase_id+"__").css('background-color','#F2EFFB');
		}
	}
});

//show test case info by selecting testcase name div
$('.testcase_name').live({

	click: function() {
		var old_showTestCase_height = parseInt($('#showTestCase').css('height'));
		var displayCheck = parseInt($('#showTestCase').css('height'));
		var oldThis = $(this);
		var idArr = oldThis.attr('id').split("__");
		var testcase_id = idArr[1];
		var resultBox = $("[id$='-"+testcase_id+"']");
		var result_id = 'not_in_scope';
		var project_id = $('#project_id').html();
		
		var scope_bundle_id = $('#scope_bundle_id').html();
			
			//highlight test case name
			$('.testcase_name').css('background-color','#F2EFFB');
			oldThis.css('background-color','#FFFFCC');
			
			//select and deselect test case result box by highlighting the background
			$('.currentResult_selected').css('background-color','#ffffff');
			$('.currentResult_selected').attr('class','currentResult_selectable');

			if (resultBox.length == 0){
				var idArr2 = $("[id*='-"+testcase_id+"-']").attr('id').split("-");
				result_id = idArr2[0];
				var test_row_id = idArr2[2];	

				$("[id^="+result_id+"-"+testcase_id+"]").attr('class','currentResult_selected');
			}
			showLoading("#showTestCase", function() {
				checkSESSION(0,function() {		

					$("#showTestCase").load('validation_validationTool_resultForm.php',{result_id: result_id,testcase_id: testcase_id, test_row_id: test_row_id, project_id: project_id, update: 0, scope_bundle_id: scope_bundle_id}, 
					function() {
						
						var new_showTestCase_height = parseInt($('#showTestCase').css('height'));			
						//place holder behind showTestCase DIV so overflow would work above it.
						$('#placeHolder').css({'height': new_showTestCase_height});
						
						//if first click, then adjust overflow div to show showTestCase within the screen
						if (displayCheck == 0) {
							$('#testResult_overflow').css({'height':(($(window).height())-700)+'px'});
						}
						//var newHeightDiff;
						//newHeightDiff = old_showTestCase_height - new_showTestCase_height;
						//$('#testResult_overflow').css({'height':(($('#testResult_overflow').height())+newHeightDiff)+'px'});
						
						//check multiwrite
						if ($("input[name='result']:checked").val()) {
							//if result list != resultform result, then reload result list
							var resultArr = new Array("","Pass","Fail","N/A","Undetermined","Informative");
							var resultList_val = $("#resultSpan_"+result_id).html();
							//alert($("input[name='result']:checked").val());
							if (jQuery.inArray(resultList_val, resultArr)!=$("input[name='result']:checked").val()) {
								saveResult = confirm("Some test cases were being modified by other testers. Do you want to reload the test results on this page?");
					
								if (saveResult) {
									window.location.reload();
									/*	showLoading("none");
										$("#showTestCase").load('validation_validationTool_resultForm.php',{result_id: result_id, test_row_id: test_row_id, testcase_id: testcase_id, update: 0}, function() {
											hideLoading("#showTestCase");			
										});	
									//});*/
								}							
							}
						}
					
						hideLoading("#showTestCase");			
					});				
				});		
			});
	},
	mouseover: function() {
		$(this).css('background-color','#ffffcc');
		var oldThis = $(this);
		var idArr = oldThis.attr('id').split("__");
		var testcase_id = idArr[1];
		var resultBox = $("[id$='-"+testcase_id+"']");
		if (resultBox.length > 0){
			
		}
		else {
			var idArr2 = $("[id*='-"+testcase_id+"-']").attr('id').split("-");
			var result_id = idArr2[0];
			$('[id^='+result_id+'-'+testcase_id+'-]').css('background-color','#FFFFCC');
		}
	},
	mouseout: function() {
		var oldThis = $(this);
		var idArr = oldThis.attr('id').split("__");
		var testcase_id = idArr[1];
		var resultBox = $("[id$='-"+testcase_id+"']");
		if (resultBox.length > 0){
				oldThis.css('background-color','#F2EFFB');
		}
		else {
			var idArr2 = $("[id*='-"+testcase_id+"-']").attr('id').split("-");
			var result_id = idArr2[0];
			if ($('[id^='+result_id+'-'+testcase_id+'-]').attr('class') != 'currentResult_selected') {
				$('[id^='+result_id+'-'+testcase_id+'-]').css('background-color','#ffffff');
						
				oldThis.css('background-color','#F2EFFB');
			}
		}
	}
});

/*
//show test case info by selecting * on version difference test results
$('.ver_dif').live({

	click: function() {
		var old_showTestCase_height = parseInt($('#showTestCase').css('height'));
		var displayCheck = parseInt($('#showTestCase').css('height'));
		var oldThis = $(this);
		var idArr = oldThis.attr('id').split("-");
		var testcase_id = idArr[1].substr(2);
		$('.currentResult_selected').attr('class','currentResult_selectable');
			showLoading("#showTestCase", function() {
				checkSESSION(0,function() {		
					
					$("#showTestCase").load('validation_validationTool_resultForm.php',{result_id: 'not_in_scope',testcase_id: testcase_id, update: 0}, 
					function() {
						
						var new_showTestCase_height = parseInt($('#showTestCase').css('height'));			
						//place holder behind showTestCase DIV so overflow would work above it.
						$('#placeHolder').css({'height': new_showTestCase_height});
						
						//if first click, then adjust overflow div to show showTestCase within the screen
						if (displayCheck == 0) {
							$('#testResult_overflow').css({'height':(($(window).height())-700)+'px'});
						}
						//var newHeightDiff;
						//newHeightDiff = old_showTestCase_height - new_showTestCase_height;
						//$('#testResult_overflow').css({'height':(($('#testResult_overflow').height())+newHeightDiff)+'px'});

						hideLoading("#showTestCase");			
					});				
				});		
			});
	}
});
*/

//progress report
$('#progress_report_Btn').live('click', function() {

	var project_name = $('#project_name').html();
	var phase_name = $('#phase_name').html();
	var tcgSub_name = $('#tcgSub_name').html();
	var pp_name = $('#pp_name').html();

	var subject = project_name+" "+phase_name+" "+tcgSub_name+" Test Results - Final Report";
	var body = "Hello "+pp_name+",";
	body = body + escape("\n\n");
	body = body + tcgSub_name + " testing for "+project_name+" "+phase_name+" has been completed. The issues and test result can be found in the online tools.";
	body = body + escape("\n\n");
	body = body + "<b>TRP Summary</b>";
	
	
	window.location = 'mailto:&subject='+subject+'&body='+ body;
});

//resize test result list
var barOffset,oldBarY,newBarY,oldDivH,newDivH,difY;
var resizeDiv = false;
$("#expandTestcaseList" ).live({
	mousedown: function(e) {
		var bar = $('#expandTestcaseList');
		var overflowDiv = $("#testResult_overflow");
		barOffset = bar.offset();
		oldDivH = overflowDiv.height();
		oldY = e.pageY;
		$(document).disableTextSelect();
		resizeDiv = true;
		$(document).mousemove( function(e) {
			newY = e.pageY;
			difY = newY-oldY;
			newDivH = oldDivH+difY;
			overflowDiv.css('height',newDivH+'px');
			oldDivH = newDivH;
			oldY = newY;
		});
	}		
});	
//unbind resizing when mouseup
$("*").mouseup( function() {
	if (resizeDiv) {
		resizeDiv = false;
		$(document).unbind('mousemove');
		$(document).enableTextSelect();
	}
});


var myTimer;
var delayTime= 100;
//show vendor filter list
$("#vendor_filter").live({
	mouseenter: function() { 
		$("#vendor_list_div").show(); 
	},
	mouseleave: function() {
		//mouse leave
		myTimer = setTimeout(function(){
			$("#vendor_list_div").hide(); 
		},delayTime)
	}
});

//show device lead filter list
$("#deviceLead_filter").live({
	mouseenter: function() { 
		$("#deviceLead_list_div").show(); 
	},
	mouseleave: function() {
		//mouse leave
		myTimer = setTimeout(function(){
			$("#deviceLead_list_div").hide(); 
		},delayTime)
	}
});

//show brands filter list
$("#brand_filter").live({
	mouseenter: function() { 
		$("#brand_list_div").show(); 
	},
	mouseleave: function() {
		//mouse leave
		myTimer = setTimeout(function(){
			$("#brand_list_div").hide(); 
		},delayTime)
	}
});

//show phases filter list
$("#phase_filter").live({
	mouseenter: function() { 
		$("#phase_list_div").show(); 
	},
	mouseleave: function() {
		//mouse leave
		myTimer = setTimeout(function(){
			$("#phase_list_div").hide(); 
		},delayTime)
	}
});

//show result filter list
$("#result_filter").live({
	mouseenter: function() { 
		$("#result_list_div").show(); 
	},
	mouseleave: function() {
		//mouse leave
		myTimer = setTimeout(function(){
			$("#result_list_div").hide(); 
		},delayTime)
	}
});


//hide vendor list when mouseout
$("#vendor_list_div").live({
	mouseenter: function() {
		clearTimeout(myTimer);
	},
	mouseleave: function() {
		//mouse leave
		myTimer = setTimeout(function(){
			$("#vendor_list_div").hide(); 
		},delayTime)
	}
});

//hide device leads list when mouseout
$("#deviceLead_list_div").live({
	mouseenter: function() {
		clearTimeout(myTimer);
	},
	mouseleave: function() {
		//mouse leave
		myTimer = setTimeout(function(){
			$("#deviceLead_list_div").hide(); 
		},delayTime)
	}
});

//hide brands list when mouseout
$("#brand_list_div").live({
	mouseenter: function() {
		clearTimeout(myTimer);
	},
	mouseleave: function() {
		//mouse leave
		myTimer = setTimeout(function(){
			$("#brand_list_div").hide(); 
		},delayTime)
	}
});

//hide phases list when mouseout
$("#phase_list_div").live({
	mouseenter: function() {
		clearTimeout(myTimer);
	},
	mouseleave: function() {
		//mouse leave
		myTimer = setTimeout(function(){
			$("#phase_list_div").hide(); 
		},delayTime)
	}
});

//hide phases list when mouseout
$("#result_list_div").live({
	mouseenter: function() {
		clearTimeout(myTimer);
	},
	mouseleave: function() {
		//mouse leave
		myTimer = setTimeout(function(){
			$("#result_list_div").hide(); 
		},delayTime)
	}
});

//filter project by vendor
$('div[id^=vendorFilter-]').live('click', function() {
	var idArr = $(this).attr('id').split('-');
	var infoArray = window.location.hash.split('-');

	window.location.hash = "projectList-"+infoArray[1]+"-"+infoArray[2]+"-"+idArr[1]+"-"+infoArray[4]+"-"+infoArray[5]+"-"+infoArray[6];
});

//filter project by device lead
$('div[id^=deviceLeadFilter-]').live('click', function() {
	var idArr = $(this).attr('id').split('-');
	var infoArray = window.location.hash.split('-');

	window.location.hash = "projectList-"+infoArray[1]+"-"+infoArray[2]+"-"+infoArray[3]+"-"+idArr[1]+"-"+infoArray[5]+"-"+infoArray[6];
});

//filter project by brand
$('div[id^=brandFilter-]').live('click', function() {
	var idArr = $(this).attr('id').split('-');
	var infoArray = window.location.hash.split('-');

	window.location.hash = "projectList-"+infoArray[1]+"-"+infoArray[2]+"-"+infoArray[3]+"-"+infoArray[4]+"-"+idArr[1]+"-"+infoArray[6];
});

//change projects years to show
$('select[id=show_years_filter]').live('change', function() {
	var years_selected = $(this).val();
	var infoArray = window.location.hash.split('-');

	//if years_selected != 3, we add the value at the 6th position of the window location hash value
	window.location.hash = "projectList-"+infoArray[1]+"-"+infoArray[2]+"-"+infoArray[3]+"-"+infoArray[4]+"-"+infoArray[5]+"-"+years_selected;
});

//clear project filters
$('#clearFilter_Btn').live('click', function() {
	window.location.hash = "projectList-1-0-0-0-0-3";
});


//show tdg requirements
$('div[id^=tdgReqView-]').live('click', function() {
	var idArr = $(this).attr('id').split('-');
	//open new window to show requirement
	window.open('show_req.php?req_id='+ idArr[1],'reqWin',"width=850,height=600,scrollbars=1,location=no,directories=no");
});

//show past results for specific TCG test case ID
$('div[id^=showPastResults_btn_]').live('click', function() {
	var idArr = $(this).attr('id').split('__');
	var tcg_subject_id=idArr[2];
	var project_id = $('#project_id').html(); 
	//open new window to show past results

	window.open('past_results.php?subject_ref_id='+ idArr[1] +'&tcg_subject_id='+tcg_subject_id+'&project_id='+ project_id +'&vendorf=0&brandf=0&phasef=0&resultf=0','pastResult',"width=850,height=600,scrollbars=1,location=no,directories=no");
});

//filter past results by vendor
$('div[id^=vendorf-]').live('click', function() {
	var idArr = $(this).attr('id').split('-');
	var vendorf = idArr[1];
	var brandf = $('#current_brandf').html();
	var phasef = $('#current_phasef').html();
	var resultf = $('#current_resultf').html();
	var subject_ref_id = $('#current_subject_ref_id').html();
	var tcg_subject_id = $('#current_tcg_subject_id').html();
	var project_id = $('#current_project_id').html();

	var url = location.protocol + '//' + location.host + location.pathname +"?subject_ref_id="+subject_ref_id+"&tcg_subject_id="+tcg_subject_id+"&project_id="+project_id+"&vendorf="+vendorf+"&brandf="+brandf+"&phasef="+phasef+"&resultf="+resultf;
	
	window.location.href = url;
});

//filter past results by brand
$('div[id^=brandf-]').live('click', function() {
	var idArr = $(this).attr('id').split('-');
	var vendorf = $('#current_vendorf').html();
	var brandf = idArr[1];
	var phasef = $('#current_phasef').html();
	var resultf = $('#current_resultf').html();
	var subject_ref_id = $('#current_subject_ref_id').html();
	var tcg_subject_id = $('#current_tcg_subject_id').html();
	var project_id = $('#current_project_id').html();
	
	var url = location.protocol + '//' + location.host + location.pathname +"?subject_ref_id="+subject_ref_id+"&tcg_subject_id="+tcg_subject_id+"&project_id="+project_id+"&vendorf="+vendorf+"&brandf="+brandf+"&phasef="+phasef+"&resultf="+resultf;
	
	window.location.href = url;
});

//filter past results by phase
$('div[id^=phasef-]').live('click', function() {
	var idArr = $(this).attr('id').split('-');
	var vendorf = $('#current_vendorf').html();
	var brandf = $('#current_brandf').html();
	var phasef = idArr[1];
	var resultf = $('#current_resultf').html();
	var subject_ref_id = $('#current_subject_ref_id').html();
	var tcg_subject_id = $('#current_tcg_subject_id').html();
	var project_id = $('#current_project_id').html();
	
	var url = location.protocol + '//' + location.host + location.pathname +"?subject_ref_id="+subject_ref_id+"&tcg_subject_id="+tcg_subject_id+"&project_id="+project_id+"&vendorf="+vendorf+"&brandf="+brandf+"&phasef="+phasef+"&resultf="+resultf;
	
	window.location.href = url;
});

//filter past results by result type
$('div[id^=resultf-]').live('click', function() {
	var idArr = $(this).attr('id').split('-');
	var vendorf = $('#current_vendorf').html();
	var brandf = $('#current_brandf').html();
	var phasef = $('#current_phasef').html();
	var resultf = idArr[1];
	var subject_ref_id = $('#current_subject_ref_id').html();
	var tcg_subject_id = $('#current_tcg_subject_id').html();
	var project_id = $('#current_project_id').html();
	
	var url = location.protocol + '//' + location.host + location.pathname +"?subject_ref_id="+subject_ref_id+"&tcg_subject_id="+tcg_subject_id+"&project_id="+project_id+"&vendorf="+vendorf+"&brandf="+brandf+"&phasef="+phasef+"&resultf="+resultf;
	
	window.location.href = url;
});


//clear project filters
$('#clear_pastresult_Filter_Btn').live('click', function() {
	var tcg_tc_id = $('#current_tcg_tc_id').html();
	var project_id = $('#current_project_id').html();
	var subject_ref_id = $('#current_subject_ref_id').html();
	var tcg_subject_id = $('#current_tcg_subject_id').html();
	
	var url = location.protocol + '//' + location.host + location.pathname +"?subject_ref_id="+subject_ref_id+"&tcg_subject_id="+tcg_subject_id+"&project_id="+project_id+"&vendorf=0&brandf=0&phasef=0&resultf=0";
	
	window.location.href = url;
});

//show update test case form
$('#updateTestCase_Btn').live('click', function() {
	$('#testcase_update_fixed').css('display','none');
	$('#testcase_update_input').css('display','block');
});

//update test case button
$("div[id^=saveUpdateTestCase_btn-]").live('click', function() {
	var idArr = $(this).attr('id').split('-');
	var testcase_id = idArr[1];
	var update_details = $('#update_details').val().trim();
	var result_id = $('#result_id').html();
	var project_id = $('#project_id').html();
	var phase_id = $('#phase_id').html();
	var scope_bundle_id = $('#scope_bundle_id').html() || '';
	var token = $('#token').val();

	if (update_details != "") {
		checkSESSION(0,function() {		
			$.post('update_testcase.php', {testcase_id: testcase_id, project_id: project_id, phase_id: phase_id, scope_bundle_id: scope_bundle_id, update_details: update_details, token: token}, function(result) {

					$('#update_details_fixed').html(result);
					$('#testcase_update_fixed').css('display','block');
					$('#testcase_update_input').css('display','none');
			}).fail(function(xhr) {
				$('#update_details_fixed').text(xhr.responseText || 'Unable to update test case.');
			});	
		});
	}		
	else 
		alert("Please provide an update.");
});

var scoreCaptureRequest = null;

function openScoreCaptureDialog(url) {
	var dialog = document.getElementById('scoreCaptureDialog');
	var content = document.getElementById('scoreCaptureDialogContent');

	if (!dialog || typeof dialog.showModal !== 'function') {
		alert('Your browser does not support the score capture dialog. Please use a current browser.');
		return;
	}

	if (scoreCaptureRequest) {
		var previousRequest = scoreCaptureRequest;
		scoreCaptureRequest = null;
		previousRequest.abort();
	}

	content.textContent = 'Loading...';
	if (!dialog.open) {
		dialog.showModal();
	}

	var request = new XMLHttpRequest();
	scoreCaptureRequest = request;
	request.open('GET', url, true);
	request.onreadystatechange = function() {
		if (scoreCaptureRequest !== request || request.readyState !== 4) {
			return;
		}

		if (request.status >= 200 && request.status < 300) {
			content.innerHTML = request.responseText;
		} else {
			content.textContent = 'Unable to load score capture. Please try again.';
		}
		scoreCaptureRequest = null;
	};
	request.onerror = function() {
		if (scoreCaptureRequest !== request) {
			return;
		}
		content.textContent = 'Unable to load score capture. Please try again.';
		scoreCaptureRequest = null;
	};
	request.send(null);
}

function closeScoreCaptureDialog() {
	var dialog = document.getElementById('scoreCaptureDialog');
	if (dialog && dialog.open) {
		dialog.close();
	}
}

$(function() {
	var dialog = document.getElementById('scoreCaptureDialog');
	if (dialog) {
		dialog.addEventListener('close', function() {
			if (scoreCaptureRequest) {
				var request = scoreCaptureRequest;
				scoreCaptureRequest = null;
				request.abort();
			}
			document.getElementById('scoreCaptureDialogContent').innerHTML = '';
		});
		document.getElementById('scoreCaptureDialogClose').addEventListener('click', closeScoreCaptureDialog);
	}
});

//SCORE capture btn
$("div[id^=score_btn-]").live('click',function() {
	var idArr = $(this).attr('id').split('-');
	var tcg_subject = $('#tcg_subject_id').html();
	var subject_ref_id=idArr[1];
	var project_id = $('#project_id').html();
	openScoreCaptureDialog('score_capture.php?tcg_subject='+tcg_subject+'&subject_ref_id='+subject_ref_id+'&project_id='+project_id);
});

//SCORE capture btn
$("div[id^=score_RO_btn-]").live('click',function() {
	var idArr = $(this).attr('id').split('-');
	var tcg_subject = $('#tcg_subject_id').html();
	var subject_ref_id=idArr[1];
	var project_id = $('#project_id').html();
	openScoreCaptureDialog('score_capture.php?tcg_subject='+tcg_subject+'&subject_ref_id='+subject_ref_id+'&project_id='+project_id+'&RO=true');
});

//SCORE capture btn
$("#score_show_values").live('click',function() {
	var ranking_id= $('#ranking_id').val();
	var project_id = $('#project_id').val();

	//validate
	if (project_id==0) {
		alert("Please select a project.");
		return false;
	}
	else if (ranking_id==0) {
		alert('Please select a ranking.');
		return false;
	}
	
	openScoreCaptureDialog('score_capture.php?ranking_id='+ranking_id+'&project_id='+project_id);
});

//SCORE history
$("div[id^=score_history-]").live('click', function() {
	var idArr = $(this).attr('id').split('-');
	var item_id=idArr[1];
	var project_id = $('#score_project_id').html();
	var item_name=$(this).html();

	$("#score_history_wrapper").load('score_history.php',{item_id: item_id, project_id: project_id,item_name: item_name}, 
	function() {
		$('#score_history_wrapper').css('display','block');			
	});				
});

//close SCORE history
$('#score_history_close').live('click', function () {
	$('#score_history_wrapper').hide();
});

//SCORE show Ranking
$("#score_show_ranking_btn").live('click', function() {
	var ranking_id = $('#score_show_ranking').val();
	if (ranking_id==0) {
		alert("Please select a ranking.");
	}
	else {
		$('#score_show_ranking_wrapper').load('score_show_ranking.php',{ranking_id: ranking_id}, function() {
			
		});
	}
});

//SCORE show ranking details
$('#score_show_detail').live('click',function() {
	$(this).hide();
	$('#score_hide_detail').show();
	
	$('.rank_detail').css('display','table-cell');
	$('.rank_simple').css('display','none');
});

//SCORE hide ranking details
$('#score_hide_detail').live('click',function() {
	$(this).hide();
	$('#score_show_detail').show();
	$('.rank_detail').css('display','none');
	$('.rank_simple').css('display','table-cell');
});

//SCORE show project details for specific ranking
$("div[id^=score_project_details-]").live('click', function() {
	var idArr = $(this).attr('id').split('-');
	var project_id=idArr[1];
	var ranking_id=$('#showing_ranking_id').val();
	var project_name=$(this).html();
	$('#project_details_wrapper').load('score_ranking_project_details.php',{ranking_id: ranking_id, project_id: project_id, project_name: project_name}, function () {
	
	});
});

//SCORE save values
$("#score_save_btn").live('click',function() {
	var token = $('#token').val();
	var project_id = $('#project_id').val();
	var phase_id = $('#phase_id').html();
	var tcg_subject = $('#tcg_subject_id').html();
	var subject_ref_id = $('#score_subject_ref_id').val();
	var idArr,item_id,item_value,item_valArr;
	var scoreArr = {};
	var phaseArr = {};
	var textboxes = $('#score_table').find('.score_value_box');
	var phase_selection = $('#score_table').find('.score_phase_box');
	var validate=true;
	
	textboxes.each(function() {
		idArr = $(this).attr('id').split('-');
		item_id = idArr[1];
		item_value = $(this).val();
		item_valArr = item_value.split('.');

		//validate
		if (!isNumber(item_value) && item_value !='') {
			alert("Please enter numeric values only.");
			$(this).focus();
			validate=false;
			return false;
		}
		else if(item_valArr[0].length > 10) {
			alert("Data field only accept a numeric value no greater than 10 digits with 2 decimal place. Example: 1234567890.12");
			$(this).focus();
			validate=false;
			return false;
		}
		else if ((item_value == 0 || item_value=="0") && item_value!='') {
			alert("Data field shall not be zero value.  If no value, please leave it blank.");
			$(this).focus();
			validate=false;
			return false;
		}
		else if (item_value != '') {
			scoreArr[item_id] = item_value;
		}
	});
	phase_selection.each(function() {
		idArr = $(this).attr('id').split('-');
		item_id = idArr[1];
		item_phase = $(this).val();
		
		if (typeof scoreArr[item_id] != "undefined" && scoreArr[item_id] != '') {
			phaseArr[item_id] = item_phase;
		}
		
	});
	
	if(project_id=='' || project_id==null) {
		project_id = $('#project_id').html();
	}
	if (validate) {
		
		checkSESSION(0,function() {		
			$.post('score_saved.php', {'project_id': project_id, 'phase_id': phase_id, 'scoreArr': scoreArr, 'phaseArr': phaseArr, 'token': token}, function(result) {
				alert(result);
				closeScoreCaptureDialog();
			});	
		});		
	}
});


//cancel update button
$("#cancelUpdateTestCase_Btn").live('click', function() {
	$('#testcase_update_fixed').css('display','block');
	$('#testcase_update_input').css('display','none');
});

//select brands when creating project, enable "primary brand" dropdown menu if multiple brands are being selected
$("input:checkbox[id^=brandSelect-]").live('click', function() {
	var brandCount = 0;
	$("input:checkbox[name=brandSelect]:checked").each(function() {
		brandCount++;
	});
	if (brandCount > 1) {
		$('#brandPrimary').attr('disabled',false);
	}	
	else {
		$('#brandPrimary').attr('disabled',true);
	}
});

//test if value is numeric
function isNumber(n) {
  return !isNaN(parseFloat(n)) && isFinite(n);
}