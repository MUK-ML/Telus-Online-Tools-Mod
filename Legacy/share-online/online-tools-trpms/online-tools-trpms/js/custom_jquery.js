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
    $.fn.disableTextSelect = function() {
        return this.each(function() {
            $(this).css({
                'userSelect': 'none',
                '-webkit-user-select': 'none',
                '-moz-user-select': 'none',
                '-ms-user-select': 'none'
            });
        });
    };
    $.fn.enableTextSelect = function() {
        return this.each(function() {
            $(this).css({
                'userSelect': '',
                '-webkit-user-select': '',
                '-moz-user-select': '',
                '-ms-user-select': ''
            });
        });
    };
})(jQuery);

/************************/

//check session info
function checkSESSION(log,func) {
	// SECURITY FIX: Add CSRF token to session check AJAX call if available for defense-in-depth
	var token = $('#token').val() || '';
	var postData = {log: log};
	if (token) {
		postData.csrf_token = token;
	}
	$.post('check_session.php', postData, function(result) {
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
				$(document).on('keypress', ".required", function(e) {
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

//center an object
function centerThis (thisID) {
	var winH = $(window).height();
	var winW = $(window).width();
	var centerDiv = $(thisID);
	
	centerDiv.css('top', winH/2-centerDiv.height()/2);
	centerDiv.css('left', winW/2-centerDiv.width()/2); 
}

//Disable a button
function disableButton (thisID) {
  //12 for default border and padding width
  var default_width = 12;
  
  //Getting the current button width and reuse it later
  var button_width = $(thisID).width()+ default_width;
	
	$(thisID).attr('disabled', 'disabled');
	$(thisID).addClass('btndisabled');
	$(thisID).css({width: button_width});
	$(thisID).val('Please wait...');	
}

//Enable a button
function enableButton (thisID, button_name) {
  $(thisID).removeAttr('disabled');
	$(thisID).removeClass('btndisabled');
	$(thisID).val(button_name);
	$(thisID).css({'width':''});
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
  // Bind the event.
  $(window).on('hashchange', function(){
    // Alerts every time the hash changes!
	if (window.location.hash == '#' || window.location.hash == '') {
		loadAjax('#internal-wrapper',"reqVersions-0");
	}
	else if (window.location.hash =='#kick') {
		window.location.hash = '#out';
		window.location.reload();
	}
	else if (window.location.hash != '#out') {
		loadAjax('#internal-wrapper',window.location.hash.substring(1));
	}
  })

  // Trigger the event (useful on page load).
  $(window).trigger('hashchange');
});

//page load via this function
function loadAjax(showLoadDIV,hash,func) {
	var infoArray = hash.split('-');

	showLoading(showLoadDIV,function() {

		switch (infoArray[0]) {
			case 'testcase_count':
				checkSESSION(0, function() {
					$("#section_name").html("Results Statistics - Test Case Count");
					$("#internal-wrapper").load('results_stats.php', {check: infoArray[1]}, function() {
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
			case 'trpVersions':
				checkSESSION(0,function() {
					$("#section_name").html("Development Tool - TRP Overview");
					$("#internal-wrapper").load('trp_versions.php', {verNum: infoArray[1]}, function() {
						hideLoading("#internal-wrapper");			
					});
				});
				break;
			case 'trpEditor':
				checkSESSION(0,function() {
					$("#section_name").html("Development Tool - TRP Editor");
					$("#internal-wrapper").load('trp_editor.php', function() {
						hideLoading("#internal-wrapper");			
					});
				});
				break;
			case 'addVer':
				checkSESSION(0,function() {
					$("#section_name").html("Development Tool - Add New Version");
					$("#internal-wrapper").load('version_details.php', {formType: infoArray[1]}, function() {
						hideLoading("#internal-wrapper");			
					});
				});
				break;
			case 'verDetails':
				checkSESSION(0,function() {
					$("#section_name").html("Development Tool - Version Details");
					$("#internal-wrapper").load('version_details.php', {formType: infoArray[1], version_name: infoArray[2], status_msg: infoArray[3], ver_id: infoArray[4]}, function() {
						hideLoading("#internal-wrapper");			
					});
				});
				break;	
			case 'verSummary':
				checkSESSION(0,function() {
					$("#section_name").html("Development Tool - Test Areas Summary");
					$("#internal-wrapper").load('subject_summary.php', {ver_id: infoArray[1], update: infoArray[2]}, function() {
						hideLoading("#internal-wrapper");			
					});
				});
				break;		
			case 'subTRP':
				checkSESSION(0,function() {
					$("#section_name").html("Development Tool - Subject TRP");
					$("#internal-wrapper").load('subject_trp.php', {ver_id: infoArray[1], tcg_subject: infoArray[2], test_case_id: infoArray[3], header_id: infoArray[4]}, function() {
						
						//window.scrollTo(0,0);
						var subjectName = $('#subject_name').html();
						$("#section_name").html("Development Tool - Subject TRP ("+subjectName+")");
						if (infoArray[4] != 0) {
							var section_header_number = $('#section_header_number-'+infoArray[4]).html();
							$('#current_header_num').html(section_header_number);
						}
						hideLoading("#internal-wrapper");
						
						
					});
				});
				break;		
			case 'subTRPView':
				checkSESSION(0,function() {
					$("#section_name").html("Development Tool - TRP Overview");
					$("#internal-wrapper").load('subject_trp_view.php', {ver_id: infoArray[1], tcg_subject: infoArray[2]}, function() {
							var new_position = $('#container').offset();
							window.scrollTo(new_position.left,new_position.top);
							var subjectName = $('#subject_name').html();
							$("#section_name").html("Development Tool - Subject TRP ("+subjectName+")");
						hideLoading("#internal-wrapper");			
					});
				});
				break;
			case 'scopeBundle':
				checkSESSION(0,function() {
					$("#section_name").html("Development Tool - Scope Bundle");
					$("#internal-wrapper").load('scope_bundle.php', {ver_id: infoArray[1], scope_bundle: infoArray[2]}, function() {
						
						var scopeBundleName = $('#scopeBundle_name').html();
						$("#section_name").html("Development Tool - Scope Bundle ("+scopeBundleName+")");
						hideLoading("#internal-wrapper");
						
						
					});
				});
				break;
			case 'scopeBundleView':
				checkSESSION(0,function() {
					$("#section_name").html("Development Tool - Scope Bundle Overview");
					$("#internal-wrapper").load('scope_bundle_view.php', {ver_id: infoArray[1], scope_bundle: infoArray[2]}, function() {
							var new_position = $('#container').offset();
							window.scrollTo(new_position.left,new_position.top);
							
							var scopeBundleName = $('#scopeBundle_name').html();
							$("#section_name").html("Development Tool - Scope Bundle ("+scopeBundleName+")");
							hideLoading("#internal-wrapper");		
					});
				});
				break;				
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
			window.location.hash = "trpVersions-0";
		}
		else {
			loadAjax('#internal-wrapper',location.hash.substring(1));
		}
	});
});				

/********************************************TOP NAV ********************************************/
$(document).on('click', "#trp_versions", function() {
	window.location.hash = "trpVersions-0";
});

$(document).on('click', "#trp_editor", function() {
	window.location.hash = "trpEditor";
});

$(document).on('click', "#tool_preferences", function() {
	window.location.hash = "preferences";
});

$(document).on('click', "#admin_tool", function() {
	window.location.hash = "adminTool-0";
});

$(document).on('click', "#req_count", function() {
	window.location.hash = "req_count-0";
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
$(document).on('click', '#logout-button', function() {
	checkSESSION(3);
});

//admin_tool dropdown list
$(document).on('change', "#admin_mod_type", function() {
	if ($('#admin_mod_type').val() != "0") {
		var sub="admin_tool.php #"+$("#admin_mod_type").val();
		showLoading('none');
		$('#mod_area').load(sub,function () {
			hideLoading();
		});
	}
});

//admin_tool Account type list
$(document).on('change', "#acc_type", function() {
	if ($('#acc_type').val() == "7") {
		$("#oem_id_row").css('display','table-row');
		$("#fname_row").css('display','none');
		$("#lname_row").css('display','none');
	}
	else {
		$("#oem_id_row").css('display','none');
		$("#oem_name_row").css('display','none');
		$("#fname_row").css('display','table-row');
		$("#lname_row").css('display','table-row');
	}
});

//admin_tool OEM id list
$(document).on('change', "#oem_id", function() {
	if ($('#oem_id').val() == "add_new_oem") {
		$("#oem_name_row").css('display','table-row');
	}
	else {
		$("#oem_name_row").css('display','none');
	}
});

//admin_tool user search button
$(document).on('click', "#search_user_Btn", function() {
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
$(document).on('click', 'div[id^=edit_user_Btn-]', function() {
	var oldThis = $(this);
	var idArr = oldThis.attr('id').split('-');
	//window.location.hash = "detailsProject-4-"+idArr[1]+"-0";
	
	showLoading('none');
	$('#search_result').load("admin_tool.php", {check: 3, user_id: idArr[1]}, function() {
		hideLoading();
	});
});

//update user account button
$(document).on('click', '#update_account_Btn', function() {
	var token = $('#token').val();
	var account_id = $('#edit_account_id').html();
	var account_status = $('input:radio[name=account_status]:checked').val();
	var account_type = $('#acc_type').val();
	
	/*$('input[name=user_type_box]:checked').each(function() {
		account_type += this.checked? $(this).val() +"," : "";
	});*/
	
	/*if (account_type==",")
		alert("Please select account type");
	else {	*/
		
		showLoading('none');
		$.post('admin_tool.php', {check: 4, account_id: account_id, account_status: account_status, account_type: account_type, token: token}, function(result) {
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
$(document).on('click', '#create_account_Btn', function() {
	var token = $('#token').val();
	var acc_fname = $.trim($('#acc_fname').val());
	var acc_lname = $.trim($('#acc_lname').val());
	var acc_email = $.trim($('#acc_email').val());
	var acc_type = $('#acc_type').val();
	var oem_id = $('#oem_id').val();
	var oem_name = $.trim($('#oem_name').val());
	
	var emailReg = /^([\w-\.]+@([\w-]+\.)+[\w-]{2,4})?$/;  
	
	/*$('input[name=user_type_box]:checked').each(function() {
		acc_type += this.checked? $(this).val() +"," : "";
	});*/
	var pass=true;
	if (acc_type != 7) {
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
	else {
		if (oem_id == "add_new_oem") {
			if (oem_name==""){
			$('#acc_alert_msg').html("Please provide OEM Name");
			pass = false;
			$('#oem_name').focus();
			}
			else if (!oem_name.match(/^[a-zA-Z]+$/)){
				$('#acc_alert_msg').html("OEM Name can only contains alphabets.");
				pass = false;
				$('#oem_name').focus();
			}
		}
	}
	
	if (pass) {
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
		$.post('admin_tool.php', {check: 5, account_fname: acc_fname, account_lname: acc_lname, account_email: acc_email, account_type: acc_type, oem_id: oem_id, oem_name: oem_name, token: token}, function(result) {
			$('#update_status').css('display','block');
			var now = new Date();
			var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
			$('#update_status').html(result+" ("+timestamp+")");
			if (result.indexOf("Account added successfully") >= 0) {		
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

//add new version
$(document).on('click', '#addVer_Btn', function() {
	window.location.hash = "addVer-1";
});

//create version
$(document).on('click', '#createVersion_Btn', function () {
	var token = $('#token').val();
	var rmsVer = $('#rmsVer').val();
	var version_name = $('#verName').val();
	var details = $('#details').val();
	var cloneVer = $('#cloneVer').val();
	var sameAsSpecName = 0;
	var inscope_sub = ',';
		
	//if same as spec checked, then version_name can be empty
	if ($('#sameAsSpecName').is(':checked')) {
		sameAsSpecName = 1;
	}
	//collect all inscope TCG Subject into a string.
	$('input:checkbox[name=tcgSub]:checked').each(function() {
		inscope_sub += $(this).val() +",";
	});
	
	//validate
	if (version_name=='' && sameAsSpecName == 0){
		alert('Please provide a Version Name.');
		version_name.focus();
	}
	else if (inscope_sub==','){
		alert('Please select In-scope Subjects.');
	}
	else {
		showLoading('none');
		$.post('update_version.php', {updateType: 1, version_name: version_name, inscope_sub: inscope_sub, details: details,cloneVer: cloneVer, sameAsSpecName: sameAsSpecName, rmsVer: rmsVer, token: token}, function(result) {
			var now = new Date();
			var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
			if (result.indexOf("updateResult_1-") >= 0) {	
				var idArr = result.split('-');
				window.location.hash = 'verDetails-5-'+idArr[1]+'-1-0';
				hideLoading('none');
			}
			else {
				$("#update_status").html(result+" ("+timestamp+")");
				$("#update_status").css("display","block");
				hideLoading('none');
			}
		});
	}
});

//create subject
$(document).on('click', '#createSubject_Btn', function () {

	//Disable button on first click
	disableButton('#createSubject_Btn');
  
	var token = $('#token').val();
	var subject_name = $('#subject_name').val();
	var subject_full_name = $('#subject_full_name').val();
	
	//validate
	if (subject_name==''){
		alert('Please provide a Test Area Acronym.');
		$('#subject_name').focus();
		enableButton('#createSubject_Btn', 'Create Test Area');
	}
	else if (subject_name.length > 20){
		alert('Please provide an Acronym with a maximum of 20 characters.');
		$('#subject_name').focus();
		enableButton('#createSubject_Btn', 'Create Test Area');
	}	
	else if (subject_full_name==''){
		alert('Please provide a Test Area Full Name.');
		$('#subject_full_name').focus();
		enableButton('#createSubject_Btn', 'Create Test Area');
	}
	else {
		showLoading('none');
		$.post('update_subject.php', {subject_name: subject_name,subject_full_name: subject_full_name, token: token}, function(result) {
			var now = new Date();
			var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
			if (result=='updateResult_1') {
				$("#internal-wrapper").load('trp_editor.php', function() {
					$("#update_status").html("Test Area added successfully. ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading("#internal-wrapper");			
				});
			}
			else {
				$("#update_status").html(result+" ("+timestamp+")");
				$("#update_status").css("display","block");
				hideLoading('none');
				enableButton('#createSubject_Btn', 'Create Test Area');			
			}
		});
	}
});

//create scope bundle
$(document).on('click', '#createScopeBundle_Btn', function () {

	//Disable button on first click
	disableButton('#createScopeBundle_Btn');
  
	var token = $('#token').val();
	var scope_bundle_name = $('#scope_bundle_name').val();
	var scope_bundle_full_name = $('#scope_bundle_full_name').val();
	
	//validate
	if (scope_bundle_name==''){
		alert('Please provide a Scope Bundle Acronym.');
		$('#scope_bundle_name').focus();
		enableButton('#createScopeBundle_Btn', 'Create Scope Bundle');
	}
	else if (scope_bundle_name.length > 20){
		alert('Please provide an Acronym with a maximum of 20 characters.');
		$('#scope_bundle_name').focus();
		enableButton('#createScopeBundle_Btn', 'Create Scope Bundle');
	}	
	else if (scope_bundle_full_name==''){
		alert('Please provide a Scope Bundle Full Name.');
		$('#scope_bundle_full_name').focus();
		enableButton('#createScopeBundle_Btn', 'Create Scope Bundle');
	}
	else {
		showLoading('none');
		$.post('update_scope_bundle.php', {updateType: 1, scope_bundle_name: scope_bundle_name,scope_bundle_full_name: scope_bundle_full_name, token: token}, function(result) {
			var now = new Date();
			var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
			if (result=='updateResult_1') {
				$("#internal-wrapper").load('trp_editor.php', function() {
					$("#update_status").html("Scope Bundle added successfully. ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading("#internal-wrapper");	
					$('#scope_bundle_tab').click();
				});
			}
			else {
				$("#update_status").html(result+" ("+timestamp+")");
				$("#update_status").css("display","block");
				hideLoading('none');
				enableButton('#createScopeBundle_Btn', 'Create Scope Bundle');		
			}
		});
	}
});

//version details button
$(document).on('click', 'div[id^=version_details-]', function() {
	var idArr = $(this).attr('id').split('-');
	window.location.hash = 'verDetails-4-0-0-'+idArr[1];
});

//edit version details
$(document).on('click', 'div[id^=editVersion-]', function() {
	var idArr = $(this).attr('id').split('-');
	window.location.hash = 'verDetails-3-0-0-'+idArr[1];
});

//update version details button
$(document).on('click', '#updateVersion_Btn', function() {
	
	//Disable button on first click
	disableButton('#updateVersion_Btn');
	
	var token = $('#token').val();
	var ver_id = $('#ver_id').html();
	var details = $('#details').val();
	var status = $('#versionStatus').val();
	var rms_ver = $('#rmsVer').val();
	var inscope_sub = ',';
	
	//collect all inscope TCG Subject into a string.
	$(':checkbox').each(function() {
		inscope_sub += this.checked? $(this).val() +"," : "";
	});
	
	$.post('update_version.php', {updateType: 2, ver_id: ver_id, inscope_sub: inscope_sub, details: details, status: status, rmsVer: rms_ver, token: token}, function(result) {
		var now = new Date();
		var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
		if (result=='updateResult_2') {
			window.location.hash = 'verDetails-4-0-2-'+ver_id;
			hideLoading('none');
		}
		else {
			$("#update_status").html(result+" ("+timestamp+")");
			$("#update_status").css("display","block");
			hideLoading('none');
			enableButton('#updateVersion_Btn', 'Update Details');
		}
	});
});

//development screen
$(document).on('click', 'div[id^=development-]', function() {
	var idArr = $(this).attr('id').split('-');
	window.location.hash = 'verSummary-'+idArr[1]+"-0";
});

//show subject specific development screen
$(document).on('click', 'div[id^=trpEdit-]', function() {
	var idArr = $(this).attr('id').split('-');
	var ver_id = $('#ver_id').html(); 
	window.location.hash = 'subTRP-0-'+idArr[1]+"-0-0";
});

//checkAll checkbox 
$(document).on('click', 'input[id^=checkAll-]', function() {
	var idArr = $(this).attr('id').split('-');
	var header_id = idArr[1];

	$('.header-'+header_id).prop('checked',this.checked);
});

//show scope bundle specific development screen
$(document).on('click', 'div[id^=scopeBundleEdit-]', function() {
	var idArr = $(this).attr('id').split('-');
	window.location.hash = 'scopeBundle-0-'+idArr[1];
});

//show subject specific development screen (overview)
$(document).on('click', 'div[id^=trpView-]', function() {
	var idArr = $(this).attr('id').split('-');
	var ver_id = $('#ver_id').html(); 
	window.location.hash = 'subTRPView-'+ver_id+'-'+idArr[1];
});

//show scope bundle specific screen (overview)
$(document).on('click', 'div[id^=scopeBundleView-]', function() {
	var idArr = $(this).attr('id').split('-');
	var ver_id = $('#ver_id').html(); 
	window.location.hash = 'scopeBundleView-'+ver_id+'-'+idArr[1];
});

//multibrand exclusive validation check
//all brand
$(document).on('click', 'input[name=ab_option]', function () {
	$('input[name=mb_option]').attr('checked', false);
	$('input[name=bu_option]').attr('checked', false);
});

//multi-brand
$(document).on('click', 'input[name=mb_option]', function () {
	$('input[name=ab_option]').attr('checked', false);
	$('input[name=bu_option]').attr('checked', false);
});

//brand unique
$(document).on('click', 'input[name=bu_option]', function () {
	$('input[name=ab_option]').attr('checked', false);
	$('input[name=mb_option]').attr('checked', false);
});

//add test case button
$(document).on('click', '#addTC_Btn', function () { 
	
	//Disable button on first click
	var add_success = false;
  disableButton('#addTC_Btn');

	var token = $('#token').val();
	var ver_id = $('#ver_id').html(); 
	var tcg_subject_id = $('#tcg_subject_id').html(); 
	var header_id = $('#header_option_tc_form').val();
	var order_index = $('#tc_index_option').val();
	var test_case_name = $('#test_case_name').val().trim();
	var test_description = $('#test_description').val().trim();
	var preconditions = $('#preconditions').val().trim();
	var test_procedure = $('#test_procedure').val().trim();
	var expected_results = $('#expected_result').val().trim();
	var time_required = $('#time_required').val().trim();
	var comment = $('#comment').val().trim();
	var selected_req_list = $('#selected_req_list').html();
	var sim_program = 0;
	var ue_program = 0;
	var tier = $('input[name=tier]:radio:checked').val();
	var device_category = ",";
	var vr_phase = 0;
	var oem_phase = 0;
	var telus_phase = 0;
	var core = 0;
	var v1 = 0;
	var versions = ",";
	var related_tc_trp_id = $('#related_tc_trp_id').val();
	var related_tc_ref_id = $('#related_tc_ref_id').val().trim();

	//get included test environment
	var testEnv = $('input:radio[name=test_environment]:checked').val();
	
	//requires logging
	var requires_logging = $('#requires_logging').val();
	
	//get included versions
	$('input:checkbox[name=versions]:checked').each(function() {
		versions = versions + $(this).val() +",";
	});
	
	//get sim_program checkbox
	if ($('input:checkbox[name=sim_program]').is(':checked'))
		sim_program = 1;
		
	//get ue_program checkbox
	if ($('input:checkbox[name=ue_program]').is(':checked'))
		ue_program = 1;
		
	if (test_case_name == '') {
		alert("Please provide a Test Case Name.");
		$('#test_case_name').focus();
	}		
	else if (!/^\d+$/.test(time_required) || time_required == '') {
		alert("Please fill in Time Required field.  Provide expected testing time in minutes.");
		$('#time_required').focus();
	}
	else if (sim_program == 0 && ue_program == 0) {
		alert("Please select program type.");
	}
	else if (typeof tier == 'undefined') {
		alert("Please select an active tier.");
	}
	else {
		
		//get device category checked
		$('input:checkbox[name=device_category]:checked').each(function() {
			device_category = device_category + $(this).val() +",";
		});
		
		if (device_category == ",") {
			alert("Please select one or more device category.");
		}
		else {
			if(testEnv == ''  || typeof testEnv == 'undefined'){
				alert('Please select at least one test environment.');
			}else if (related_tc_trp_id != '' && (related_tc_ref_id == '' || !/^\d+$/.test(related_tc_ref_id))) {
				alert('Please provide Related test case ID.  ID should be integer value.');
			}else if (related_tc_ref_id != '' && related_tc_trp_id == '') {
				alert('Please select Related test case subject area');
			}
			else {
				//get test phase type
				//vr
				if ($('input:checkbox[name=vr]').is(':checked'))
					vr_phase = 1;
	
				//oem
				if ($('input:checkbox[name=oem_lab]').is(':checked'))
					oem_phase = 1;
					
				//telus
				if ($('input:checkbox[name=telus_lab]').is(':checked'))
					telus_phase = 1;

				if (vr_phase==0 && oem_phase == 0 && telus_phase == 0) {
					alert("Please select a Test Phase type.");
				}
				else {
					//get core
					if ($('input:checkbox[name=core]').is(':checked'))
						core = 1;
					
					//get v1
					if ($('input:checkbox[name=v1]').is(':checked'))
						v1 = 1;
					
					//save testcase to database
					add_success = true;	
					checkSESSION(0,function() {
						showLoading('none');
						$.post('update_testcase.php', {updateType: 1, ver_id: ver_id, tcg_subject_id: tcg_subject_id, header_id: header_id, order_index: order_index, test_case_name: test_case_name, test_description: test_description, preconditions: preconditions, test_procedure: test_procedure, expected_results: expected_results, time_required: time_required, comment: comment, selected_req_list: selected_req_list, sim_program: sim_program, ue_program: ue_program, tier: tier, device_category: device_category, vr_phase: vr_phase, oem_phase: oem_phase, telus_phase: telus_phase, core: core, v1: v1,test_env: testEnv, requires_logging: requires_logging, versions: versions,related_tc_trp_id: related_tc_trp_id,related_tc_ref_id: related_tc_ref_id, token: token }, function(result) {
							var now = new Date();
							var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
							if (result=='updateResult_1') {

								//$("#section_name").html("Development Tool - Subject Requirements");
								$("#internal-wrapper").load('subject_trp.php', {ver_id: ver_id, tcg_subject: tcg_subject_id}, function() {
									hideLoading("#internal-wrapper");

									$("#update_status").html("Test Case has been added successfully. ("+timestamp+")");
									$("#update_status").css("display","block");
									$("html, body").animate({ scrollTop: 150 }, "medium");
								});
							}
							else {
								$("#update_status").html(result+" ("+timestamp+")");
								$("#update_status").css("display","block");
								hideLoading('none');
								enableButton('#addTC_Btn', 'Create Test Case');
								$("html, body").animate({ scrollTop: 150 }, "medium");
							}
							
						});
					});
				}
			}
		}
	}
  //Enable button if errors found.
	if (add_success == false) {
		enableButton('#addTC_Btn', 'Create Test Case');
	}
});

//add section header button
$(document).on('click', '#addHeader_Btn', function () {
	
	//Disable button on first click
  disableButton('#addHeader_Btn');	
	
	var token = $('#token').val();
	var ver_id = $('#ver_id').html(); 
	var tcg_subject_id = $('#tcg_subject_id').html(); 
	var parent_id = $('#header_option_header_form').val();
	var header_index = $('#header_index_option').val();
	var header_name = $('#header_name').val().trim();

	//validation
	if (header_name== '') {
		alert('Please provide a Section Header Name');
		enableButton('#addHeader_Btn', 'Create Section Header');
	}
	else {
			checkSESSION(0,function() {
			$.post('update_header.php', {updateType: 1, ver_id: ver_id, tcg_subject_id: tcg_subject_id, parent_id: parent_id, header_name: header_name,header_index: header_index, token: token}, function(result) {
			var now = new Date();
			var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
				if (result=='updateResult_1') {
					$("#internal-wrapper").load('subject_trp.php', {ver_id: ver_id, tcg_subject: tcg_subject_id}, function() {
						hideLoading("#internal-wrapper");
	
						$("#update_status").html("Section has been added successfully. ("+timestamp+")");
						$("#update_status").css("display","block");
					});
				}
				else {
					$("#update_status").html(result+" ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading('none');
					enableButton('#addHeader_Btn', 'Create Section Header');
				}
			});
		});
	}
});

//view requirement details
$(document).on('click', 'div[id^=viewTCDetail-]', function() {
	var idArr = $(this).attr('id').split('-');
	//expand first two cells to rowspan=2
	$('#rowStart-'+idArr[1]).attr("rowspan","2");
	$('#rowSubRefID-'+idArr[1]).attr("rowspan","2");
	
	//show details
	$('#tc_details-'+idArr[1]).css('display','table-row');
	//$(".subRefID-"+idArr[1]).css('display','table-row');
	
	//show 'hide' details button
	$('#hideTCDetail-'+idArr[1]).css('display','block');
	
	//hide this button
	$(this).css('display','none');
});

//hide requirement details
$(document).on('click', 'div[id^=hideTCDetail-]', function() {
	var idArr = $(this).attr('id').split('-');
	//reduce first two cells to rowspan=1
	$('#rowStart-'+idArr[1]).attr("rowspan","1");
	$('#rowSubRefID-'+idArr[1]).attr("rowspan","1");
	
	//hide details
	$('#tc_details-'+idArr[1]).css('display','none');
	//$(".subRefID-"+idArr[1]).css('display','none');
	$('#tc_list_hidePrev_btn-'+idArr[1]).click();
	
	
	//show 'view' details button
	$('#viewTCDetail-'+idArr[1]).css('display','block');
	
	//hide this button
	$(this).css('display','none');
});

//cancel update requirement
$(document).on('click', '#cancelUpdateReq_Btn', function() {
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();	
	window.location.hash = 'subTRP-'+ver_id+"-"+tcg_subject_id+"-0-0-";
});

//cancel update header
$(document).on('click', '#cancelUpdateHeader_Btn', function() {
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();	
	window.location.hash = 'subTRP-'+ver_id+"-"+tcg_subject_id+"-0-0-";
});

//update Test case
$(document).on('click', '#updateTC_Btn', function() {
	
	//Disable button on first click
  var update_success = false;
  disableButton('#updateTC_Btn');
	
	var token = $('#token').val();
	var test_case_id = $('#test_case_id').html();	
	var ver_id = $('#ver_id').html(); 
	var tcg_subject_id = $('#tcg_subject_id').html(); 
	var header_id = $('#header_option_tc_form').val();
	var order_index = $('#tc_index_option').val();
	var test_case_name = $('#test_case_name').val().trim();
	var test_description = $('#test_description').val().trim();
	var preconditions = $('#preconditions').val().trim();
	var test_procedure = $('#test_procedure').val().trim();
	var expected_results = $('#expected_result').val().trim();
	var time_required = $('#time_required').val().trim();
	var comment = $('#comment').val().trim();
	var selected_req_list = $('#selected_req_list').html();
	var sim_program = 0;
	var ue_program = 0;
	var tier = $('input[name=tier]:radio:checked').val();
	var device_category = ",";
	var brand_option = ",";	
	var vr_phase = 0;
	var oem_phase = 0;
	var telus_phase = 0;
	var core = 0;
	var v1 = 0;
	var versions = ",";
	var related_tc_trp_id = $('#related_tc_trp_id').val();
	var related_tc_ref_id = $('#related_tc_ref_id').val().trim();
	
	//get included test environment
	var testEnv = $('input:radio[name=test_environment]:checked').val();
	
	//requires logging
	var requires_logging = $('#requires_logging').val();
	
	//get included versions
	$('input:checkbox[name=versions]:checked').each(function() {
		versions = versions + $(this).val() +",";
	});
	
	//get sim_program checkbox
	if ($('input:checkbox[name=sim_program]').is(':checked'))
		sim_program = 1;
		
	//get ue_program checkbox
	if ($('input:checkbox[name=ue_program]').is(':checked'))
		ue_program = 1;
		
	if (test_case_name == '') {
		alert("Please provide a Test Case Name.");
		$('#test_case_name').focus();
	}
	else if (!/^\d+$/.test(time_required) || time_required == '') {
		alert("Please fill in Time Required field.  Provide expected testing time in minutes.");
		$('#time_required').focus();
	}
	else if (sim_program == 0 && ue_program == 0) {
		alert("Please select program type.");
	}
	else if (typeof tier == 'undefined') {
		alert("Please select an active tier.");
	}
	else {
		
		//get device category checked
		$('input:checkbox[name=device_category]:checked').each(function() {
			device_category = device_category + $(this).val() +",";
		});
		
		if (device_category == ",") {
			alert("Please select one or more device category.");
		}
		else {
			//get brands checked
			$('input:checkbox[name=brand_option]:checked').each(function() {
				brand_option = brand_option + $(this).val() +",";
			});

			if (brand_option == ",") {
				alert("Please select in-scope brands.");
			}
			else if(testEnv == ''  || typeof testEnv == 'undefined'){
				alert('Please select at least one test environment.');
			}else if (related_tc_trp_id != '' && (related_tc_ref_id == '' || !/^\d+$/.test(related_tc_ref_id))) {
				alert('Please provide Related test case ID.  ID should be integer value.');
			}else if (related_tc_ref_id != '' && related_tc_trp_id == '') {
				alert('Please select Related test case subject area');
			}
			else {
				//get test phase type
				//vr
				if ($('input:checkbox[name=vr]').is(':checked'))
					vr_phase = 1;
	
				//oem
				if ($('input:checkbox[name=oem_lab]').is(':checked'))
					oem_phase = 1;
					
				//telus
				if ($('input:checkbox[name=telus_lab]').is(':checked'))
					telus_phase = 1;

				if (vr_phase==0 && oem_phase == 0 && telus_phase == 0) {
					alert("Please select a Test Phase type.");
				}
				else {
					//get core
					if ($('input:checkbox[name=core]').is(':checked'))
						core = 1;
					
					//get v1
					if ($('input:checkbox[name=v1]').is(':checked'))
						v1 = 1;

					//save testcase to database
					update_success = true;
					checkSESSION(0,function() {
						showLoading('none');
						$.post('update_testcase.php', {updateType: 2, test_case_id: test_case_id, ver_id: ver_id, tcg_subject_id: tcg_subject_id, header_id: header_id, order_index: order_index, test_case_name: test_case_name, test_description: test_description, preconditions: preconditions, test_procedure: test_procedure, expected_results: expected_results, time_required: time_required, comment: comment, selected_req_list: selected_req_list, sim_program: sim_program, ue_program: ue_program, tier: tier, device_category: device_category, brand_option: brand_option, vr_phase: vr_phase, oem_phase: oem_phase, telus_phase: telus_phase, core: core, v1: v1, versions: versions,test_env: testEnv, requires_logging: requires_logging, related_tc_trp_id: related_tc_trp_id, related_tc_ref_id: related_tc_ref_id, token: token}, function(result) {
							var now = new Date();
							var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
							if (result=='updateResult_2') {
								//$("#section_name").html("Development Tool - Subject Requirements");
								$("#internal-wrapper").load('subject_trp.php', {ver_id: ver_id, tcg_subject: tcg_subject_id, test_case_id: test_case_id}, function() {
									hideLoading("#internal-wrapper");

									$("#update_status").html("Test Case has been updated successfully. ("+timestamp+")");
									$("#update_status").css("display","block");
									$("html, body").animate({ scrollTop: 150 }, "medium");
								});
							}
							else {
								$("#update_status").html(result+" ("+timestamp+")");
								$("#update_status").css("display","block");
								hideLoading('none');
								enableButton('#updateTC_Btn', 'Update Test Case');
								$("html, body").animate({ scrollTop: 150 }, "medium");
							}
						});
					});
				}
			}
		}
	}
	//Enable button if errors found or fields are all identical.
	if (update_success == false) {
		enableButton('#updateTC_Btn', 'Update Test Case');
	}
});

//update section header button
$(document).on('click', '#updateHeader_Btn', function () {
	
	//Disable button on first click
  disableButton('#updateHeader_Btn');
	
	var token = $('#token').val();
	var ver_id = $('#ver_id').html(); 
	var tcg_subject_id = $('#tcg_subject_id').html(); 
	var header_id = $('#header_id').html();
	var parent_id = $('#header_option_header_form').val();
	var header_name = $('#header_name').val().trim();
	var header_index = $('#header_index_option').val();
	
	//validation
	if (header_name== '') {
		alert('Please provide a Section Header Name');
		enableButton('#updateHeader_Btn', 'Update Section Header');
	}
	else {
		checkSESSION(0,function() {
			showLoading('none');
			$.post('update_header.php', {updateType: 2, tcg_subject_id: tcg_subject_id, header_id: header_id, header_name: header_name,parent_id: parent_id, header_index: header_index, token: token}, function(result) {
				var now = new Date();
				var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
				if (result=='updateResult_2') {
					//$("#section_name").html("Development Tool - Subject Requirements");
					$("#internal-wrapper").load('subject_trp.php', {ver_id: ver_id, tcg_subject: tcg_subject_id, header_id:header_id}, function() {
						hideLoading("#internal-wrapper");
						//get section header number
						var section_header_number = $('#section_header_number-'+header_id).html();
						$('#current_header_num').html(section_header_number);
						$("#update_status").html("Section Header has been updated successfully. ("+timestamp+")");
						$("#update_status").css("display","block");
					});
				}
				else {
					$("#update_status").html(result+" ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading('none');
					enableButton('#updateHeader_Btn', 'Update Section Header');
				}
			});
		});
	}
});

//update general info button
$(document).on('click', '#updateGeneralInfo_Btn', function () {
	
	//Disable button on first click
  disableButton('#updateGeneralInfo_Btn');
	
	var token = $('#token').val();
	var ver_id = $('#ver_id').html(); 
	var tcg_subject_id = $('#tcg_subject_id').html(); 
	var display_name = $('#generalInfo_display_name').val().trim();
	var description = $('#generalInfo_description').val().trim();
	
	//validation
	if (display_name== '') {
		alert('Please provide a Subject Acronym');
		enableButton('#updateGeneralInfo_Btn', 'Update General Info');
	}
	else if (description== '') {
		alert('Please provide a Full Name');
		enableButton('#updateGeneralInfo_Btn', 'Update General Info');
	}
	else {
		checkSESSION(0,function() {
			showLoading('none');
			$.post('update_general_info.php', {tcg_subject_id: tcg_subject_id, display_name: display_name, description: description, token: token}, function(result) {
				var now = new Date();
				var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
				if (result=='updateResult_1') {
					//$("#section_name").html("Development Tool - Subject Requirements");
					$("#internal-wrapper").load('subject_trp.php', {ver_id: ver_id, tcg_subject: tcg_subject_id}, function() {
						hideLoading("#internal-wrapper");
						$("#update_status").html("General Information has been updated successfully. ("+timestamp+")");
						$("#update_status").css("display","block");
						$("#general_info_tab").click();
					});
				}
				else {
					$("#update_status").html(result+" ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading('none');
					enableButton('#updateGeneralInfo_Btn', 'Update General Info');
				}
			});
		});
	}
});

//update general info button for scope bundle
$(document).on('click', '#updateGeneralInfo_scope_bundle_Btn', function () {
	
	//Disable button on first click
  disableButton('#updateGeneralInfo_scope_bundle_Btn');
	
	var token = $('#token').val();
	var ver_id = $('#ver_id').html(); 
	var scope_bundle_id = $('#scope_bundle_id').html(); 
	var display_name = $('#generalInfo_display_name').val().trim();
	var description = $('#generalInfo_description').val().trim();
	
	//validation
	if (display_name== '') {
		alert('Please provide a Acronym');
		enableButton('#updateGeneralInfo_scope_bundle_Btn', 'Update General Info');
	}
	else if (description== '') {
		alert('Please provide a Full Name');
		enableButton('#updateGeneralInfo_scope_bundle_Btn', 'Update General Info');
	}
	else {
		checkSESSION(0,function() {
			showLoading('none');
			$.post('update_general_info_scope_bundle.php', {scope_bundle_id: scope_bundle_id, display_name: display_name, description: description, token: token}, function(result) {
				var now = new Date();
				var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
				if (result=='updateResult_1') {
					//$("#section_name").html("Development Tool - Subject Requirements");
					$("#internal-wrapper").load('scope_bundle.php', {ver_id: ver_id, scope_bundle: scope_bundle_id}, function() {
						hideLoading("#internal-wrapper");
						$("#update_status").html("General Information has been updated successfully. ("+timestamp+")");
						$("#update_status").css("display","block");
						$("#general_info_tab").click();
					});
				}
				else {
					$("#update_status").html(result+" ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading('none');
					enableButton('#updateGeneralInfo_scope_bundle_Btn', 'Update General Info');
				}
			});
		});
	}
});

//move selected requirements to a specific section header
$(document).on('click', '#change_to_section', function() {
	
	//Disable button on first click
	disableButton('#change_to_section');
	
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();
	var header_id = $('#move_to_header_option').val();
	
	//get selected tc
	var tc_count = 0;
	var tc_option = "";
	$('input:checkbox[name=selected_TC]:checked').each(function() {
		tc_option = tc_option + $(this).val() +"::";
		tc_count++;
	});
	tc_option = tc_option.substr(0,tc_option.length-2);

	//check if there are any requirements selected
	if (tc_option=="") {
		alert("Please Select Test Case(s)");
		enableButton('#change_to_section', 'Move Selected Test Cases To');	
	}	
	else {
		//update all selected test case and move it to selected section header
		checkSESSION(0,function() {
			showLoading('none');
			$.post('update_testcase.php', {updateType: 4, ver_id: ver_id, tc_arr: tc_option, header_id: header_id}, function(result) {
				var now = new Date();
				var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
				if (result=='updateResult_4') {
						
					//$("#section_name").html("Development Tool - Subject Requirements");
					$("#internal-wrapper").load('subject_trp.php', {ver_id: ver_id, tcg_subject: tcg_subject_id}, function() {
						hideLoading("#internal-wrapper");

						$("#update_status").html("Test Case(s) have been updated successfully. ("+timestamp+")");
						$("#update_status").css("display","block");
					});
				}
				else {
					$("#update_status").html(result+" ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading('none');
					enableButton('#change_to_section', 'Move Selected Test Cases To');
				}
			});
		});
	}
});

//remove tc(s) from scope bundle
$(document).on('click', '#remove_tc_from_scope_bundle', function() {
	
	//Disable button on first click
	disableButton('#remove_tc_from_scope_bundle');
	
	var token = $('#token').val();
	var ver_id = $('#ver_id').html();
	var scope_bundle_id = $('#scope_bundle_id').html();
	var scopeBundleName = $('#scopeBundle_name').html();
	
	//get selected tc
	var tc_count = 0;
	var tc_option = "";
	$('input:checkbox[name=selected_TC]:checked').each(function() {
		tc_option = tc_option + $(this).val() +",";
		tc_count++;
	});
	
	tc_option = tc_option.substr(0,tc_option.length-1);
	//check if there are any requirements selected
	if (tc_option=="") {
		alert("Please Select Test Case(s)");
		enableButton('#remove_tc_from_scope_bundle', 'Remove Selected Test Cases');	
	}	
	else {		
		//remove all selected test case from the scope bundle
		checkSESSION(0,function() {
			showLoading('none');
			$.post('update_scope_bundle.php', {updateType: 4, scope_bundle_id: scope_bundle_id,ver_id: ver_id, tc_arr: tc_option, token: token}, function(result) {
				var now = new Date();
				var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
				if (result=='updateResult_1') {
						
					$("#internal-wrapper").load('scope_bundle.php', {ver_id: ver_id, scope_bundle: scope_bundle_id}, function() {
						hideLoading("#internal-wrapper");
						
						$("#section_name").html("Development Tool - Scope Bundle ("+scopeBundleName+")");

						$("#update_status").html("Test Case has been deleted successfully. ("+timestamp+")");
						$("#update_status").css("display","block");
						$("html, body").animate({ scrollTop: 150 }, "medium");
					});
				}
				else {
					$("#update_status").html(result+" ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading('none');
					enableButton('#remove_tc_from_scope_bundle', 'Remove Selected Test Cases');
				}
			});
		});
	}
});

//add selected test cases into scope bundle
$(document).on('click', '#add_tc_in_scope_bundle_btn', function() {
	//get current displayed version and subject id
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();
	var token = $('#token').val();
	
	//Disable button on first click
	disableButton('#add_tc_in_scope_bundle_btn');
	
	//get selected scope bundle
	var scope_bundle_id = $('#scope_bundle_id').val();
	
	//get selected test cases, use comma as delimiter
	var tc_option = ""
	$('input:checkbox[name=selected_TC]:checked').each(function() {
		tc_option = tc_option + $('#lookup_sub_ref_id-tc_id-'+$(this).val()).val() +",";
	});
	tc_option = tc_option.substr(0,tc_option.length-1);
	
	//validation check
	if (scope_bundle_id==0) {
		alert("Please select a Scope Bundle");
		enableButton('#add_tc_in_scope_bundle_btn', 'Add selected test case(s) in Scope Bundle');
	}
	else if (tc_option=="") {
		alert("Please Select Test Case(s)");
		enableButton('#add_tc_in_scope_bundle_btn', 'Add selected test case(s) in Scope Bundle');	
	}
	else {
		//update all selected test case and move it to selected section header
		checkSESSION(0,function() {
			showLoading('none');
			$.post('update_scope_bundle.php', {updateType: 2, scope_bundle_id: scope_bundle_id, tcg_subject: tcg_subject_id, tc_arr: tc_option, token: token}, function(result) {
				var now = new Date();
				var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
				if (result=='updateResult_1') {
						
					$("#internal-wrapper").load('subject_trp.php', {ver_id: ver_id, tcg_subject: tcg_subject_id}, function() {
						hideLoading("#internal-wrapper");

						$("#update_status").html("Test Case(s) have been added to Scope Bundle successfully. ("+timestamp+")");
						$("#update_status").css("display","block");
					});
				}
				else {
					$("#update_status").html(result+" ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading('none');
					enableButton('#add_tc_in_scope_bundle_btn', 'Add selected test case(s) in Scope Bundle');
				}
			});
		});
	}
});

//show general info form
$(document).on('click', '#modify_general_info_btn', function() {
	$("#edit_general_info").css('display','block');
	$("#show_general_info").css('display','none');
	
	$('#modify_general_info_btn').css('display','none');
	
	$("#show_new_test_case_form").css('display','none');
	$("#show_new_header_form").css('display','none');
	$("#modify_general_info_btn").css('display','none');
});

//show add header form
$(document).on('click', '#show_new_header_form', function() {
	$('#header_form')[0].reset();
	$("#add_header_form").css('display','block');
	$("#add_req_form").css('display','none');
	
	$("#show_new_test_case_form").css('display','none');
	$("#show_new_header_form").css('display','none');
	$("#modify_general_info_btn").css('display','none');
});

//show add requirement form
$(document).on('click', '#show_new_test_case_form', function() {
	$('#test_case_form')[0].reset();
	$("#add_header_form").css('display','none');
	$("#add_test_case_form").css('display','block');
	
	$("#show_new_test_case_form").css('display','none');
	$("#show_new_header_form").css('display','none');
	$("#modify_general_info_btn").css('display','none');
});

//show subject form
$(document).on('click', '#show_new_subject_form', function() {
	$('#subject_form')[0].reset();
	$("#add_subject_form").css('display','block');
	
	/*
	$("#show_new_req_form").css('display','none');
	$("#show_new_header_form").css('display','none');
	$("#show_new_ext_req_form").css('display','none');
	$("#show_new_diagram_form").css('display','none');
	$("#modify_general_info_btn").css('display','none');
	*/
});

//show scope bundle form
$(document).on('click', '#show_new_scope_bundle_form', function() {
	$('#scope_bundle_form')[0].reset();
	$("#add_scope_bundle_form").css('display','block');
});

//cancel general info form
$(document).on('click', '#cancelUpdateGeneralInfo_Btn', function() {
	$("#edit_general_info").css('display','none');
	$("#show_general_info").css('display','block');
	$('#modify_general_info_btn').css('display','block');
	
	$("#show_new_test_case_form").css('display','block');
	$("#show_new_header_form").css('display','block');
	$("#modify_general_info_btn").css('display','block');
});

//cancel header form
$(document).on('click', '#cancelHeader_Btn', function() {
	$("#add_header_form").css('display','none');
	
	$("#show_new_test_case_form").css('display','block');
	$("#show_new_header_form").css('display','block');
	$("#modify_general_info_btn").css('display','block');
});

//cancel test case form
$(document).on('click', '#cancelTC_Btn', function() {
	$("#add_test_case_form").css('display','none');
	
	$("#show_new_test_case_form").css('display','block');
	$("#show_new_header_form").css('display','block');
	$("#modify_general_info_btn").css('display','block');
	
});

//cancel subject form
$(document).on('click', '#cancelSubject_Btn', function() {
	$("#add_subject_form").css('display','none');
});

//cancel scope bundle form
$(document).on('click', '#cancelScopeBundle_Btn', function() {
	$("#add_scope_bundle_form").css('display','none');
});

//delete scope bundle test case
$(document).on('click', 'div[id^=deleteScopeBundleTC-]', function() {
	
	var token = $('#token').val();
	var idArr = $(this).attr('id').split('-');
	var ver_id = $('#ver_id').html();
	var scope_bundle_id = $('#scope_bundle_id').html();	
	var tc_id = idArr[1]+'-'+idArr[2];
	var scopeBundleName = $('#scopeBundle_name').html();
	
	showLoading('none');
	$.post('update_scope_bundle.php', {updateType: 3, scope_bundle_id: scope_bundle_id,ver_id: ver_id, tc_id: tc_id, token: token}, function(result) {
		var now = new Date();
		var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
		if (result=='updateResult_1') {
			$("#internal-wrapper").load('scope_bundle.php', {ver_id: ver_id, scope_bundle: scope_bundle_id}, function() {
				hideLoading("#internal-wrapper");
				
				$("#section_name").html("Development Tool - Scope Bundle ("+scopeBundleName+")");

				$("#update_status").html("Test Case has been deleted successfully. ("+timestamp+")");
				$("#update_status").css("display","block");
				$("html, body").animate({ scrollTop: 150 }, "medium");
			});
		}
		else {
			$("#update_status").html(result+" ("+timestamp+")");
			$("#update_status").css("display","block");
			hideLoading('none');	
		}		
	});
});

//edit test case details
$(document).on('click', 'div[id^=editTCDetail-]', function() {
	var idArr = $(this).attr('id').split('-');
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();	

	window.location.hash = 'subTRP-'+ver_id+"-"+tcg_subject_id+"-"+idArr[1]+"-0";	
	$("html, body").animate({ scrollTop: 190 }, "slow");
});

//edit Header
$(document).on('click', 'div[id^=editHeader-]', function() {
	var idArr = $(this).attr('id').split('-');
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();	
	
	window.location.hash = 'subTRP-'+ver_id+"-"+tcg_subject_id+"-0-"+idArr[1];
	$("html, body").animate({ scrollTop: 190 }, "slow");	
});

//cancel testcase update form
$(document).on('click', '#cancelTCUpdate_Btn', function() {
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();	
	window.location.hash = 'subTRP-'+ver_id+"-"+tcg_subject_id+"-0-0";
});

//filter requirements for specific version
$(document).on('click', '#filter_ver_btn', function() {
	var ver_id = $('#ver_filter_option').val();
	var tcg_subject_id = $('#tcg_subject_id').html();	
	window.location.hash = 'subTRP-'+ver_id+"-"+tcg_subject_id+"-0-0";
});

//filter requirements for specific scope bundle version
$(document).on('click', '#scope_bundle_filter_ver_btn', function() {
	var ver_id = $('#ver_filter_option').val();
	var scope_bundle_id = $('#scope_bundle_id').html();	
	window.location.hash = 'scopeBundle-'+ver_id+'-'+scope_bundle_id;
});

//test case form show previous versions
$(document).on('click', '#TC_form_showPrev_btn', function() {
	//toggle button
	$('#TC_form_showPrev_btn').css('display','none');
	$('#TC_form_hidePrev_btn').css('display','block');
	
	//show previous versions
	$('#TC_edit_prev_row').css('display','table-row');
});


//test case form hide previous versions
$(document).on('click', '#TC_form_hidePrev_btn', function() {
	//toggle button
	$('#TC_form_showPrev_btn').css('display','block');
	$('#TC_form_hidePrev_btn').css('display','none');
	
	//show previous versions
	$('#TC_edit_prev_row').css('display','none');
});

//test case list show previous versions
$(document).on('click', 'div[id^=tc_list_showPrev_btn-]', function() {
	var oldThis = $(this);
	var idArr = oldThis.attr('id').split('-');
	//toggle button
	$('#tc_list_showPrev_btn-'+idArr[1]).css('display','none');
	$('#tc_list_hidePrev_btn-'+idArr[1]).css('display','block');
	
	//show previous versions
	$(".subRefID-"+idArr[1]).css('display','table-row');
});

//req list hide previous versions
$(document).on('click', 'div[id^=tc_list_hidePrev_btn-]', function() {
	var oldThis = $(this);
	var idArr = oldThis.attr('id').split('-');
	//toggle button
	$('#tc_list_showPrev_btn-'+idArr[1]).css('display','block');
	$('#tc_list_hidePrev_btn-'+idArr[1]).css('display','none');
	
	//show previous versions
	$(".subRefID-"+idArr[1]).css('display','none');
});

//general info tab
$(document).on('click', '#general_info_tab', function() {
	//toggle button
	$('#test_case_tab').attr('class','');
	$('#general_info_tab').attr('class','selected');

	//toggle lists
	$('#test_case_list_wrapper').css('display','none');
	$('#general_info_list_wrapper').css('display','block');
});

//test case tab
$(document).on('click', '#test_case_tab', function() {
	//toggle button
	$('#test_case_tab').attr('class','selected');
	$('#general_info_tab').attr('class','');

	//toggle lists
	$('#test_case_list_wrapper').css('display','block');
	$('#general_info_list_wrapper').css('display','none');
});

//scope bundle tab
$(document).on('click', '#scope_bundle_tab', function() {
	//toggle button
	$('#test_areas_tab').attr('class','');
	$('#scope_bundle_tab').attr('class','selected');

	//toggle lists
	$('#test_areas_list_wrapper').css('display','none');
	$('#scope_bundle_list_wrapper').css('display','block');
});

//test areas tab
$(document).on('click', '#test_areas_tab', function() {
	//toggle button
	$('#test_areas_tab').attr('class','selected');
	$('#scope_bundle_tab').attr('class','');

	//toggle lists
	$('#test_areas_list_wrapper').css('display','block');
	$('#scope_bundle_list_wrapper').css('display','none');
});

//export TRP to excel
$(document).on('click', '#generateTRP_Btn', function() {
	
	//Disable button on first click
	disableButton('#generateTRP_Btn');
	
	var ver_id = $('#generate_version_option').val();
	var tcg_subject_id = $('#tcg_subject_id').html();
	//var brand_id = $('#generate_brand_option').val();
	//var device_category_id = $('#generate_category_option').val();
	checkSESSION(0, function() {
		//testing purpose
		showLoading('none');
		$("#update_status").html("Please wait while we generate the TRP for you. It may take a while.");
		$.post('export_trp_to_excel.php', {check: 1, ver_id: ver_id, tcg_subject_id: tcg_subject_id, zipPackage: 0}, function(filename) {
			if (filename == 'No test case under this version.') {
				alert(filename);		
			}
			else {
				$('#filename_excel').val(filename);
				$('#download_excel').submit();
				$("#download_msg").html("");
			}
			enableButton('#generateTRP_Btn', 'Generate TRP');
			hideLoading();
		});
	});
});

//export scope bundle TRP to excel
$(document).on('click', '#scope_bundle_generateTRP_Btn', function() {
	
	//Disable button on first click
	disableButton('#scope_bundle_generateTRP_Btn');
	
	var ver_id = $('#generate_version_option').val();
	var scope_bundle_id = $('#scope_bundle_id').html();

	checkSESSION(0, function() {
		//testing purpose
		showLoading('none');
		$("#update_status").html("Please wait while we generate the TRP for you. It may take a while.");
		$.post('export_scope_bundle_to_excel.php', {check: 1, ver_id: ver_id, scope_bundle_id: scope_bundle_id, zipPackage: 0}, function(filename) {
			if (filename == 'No test case under this version.') {
				alert(filename);		
			}
			else {
				$('#filename_excel').val(filename);
				$('#download_excel').submit();
				$("#download_msg").html("");
			}
			enableButton('#scope_bundle_generateTRP_Btn', 'Generate Scope Bundle');
			hideLoading();
		});
	});
});

//export trp package to zip 
$(document).on('click', '#generate_trp_package_Btn', function() {

	//Disable button on first click
	disableButton('#generate_trp_package_Btn');

	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();
	//var brand_id = $('#all_brand_arr').html();
	//var device_category_id = $('#all_brand_arr').html();	
	checkSESSION(0, function() {
		showLoading('none');	
		$("#update_status").html("Please wait while we generate the CM documents for you. It may take a while.");
		$.post('export_trp_to_excel.php', { check: 1, ver_id: ver_id, tcg_subject_id: tcg_subject_id, zipPackage: 1 }, function (response) {
			$('#filename_excel').val(response);
			$('#download_excel').submit();
			$("#download_msg").html("");
			hideLoading();
			enableButton('#generate_trp_package_Btn', 'Generate TRP Package');
		});
	});
});

//export scope bundle package to zip 
$(document).on('click', '#generate_scope_bundle_package_Btn', function() {

	//Disable button on first click
	disableButton('#generate_scope_bundle_package_Btn');

	var ver_id = $('#ver_id').html();
	var scope_bundle_id = $('#scope_bundle_id').html();

	checkSESSION(0, function() {
		showLoading('none');	
		$("#update_status").html("Please wait while we generate the CM documents for you. It may take a while.");
		$.post('export_scope_bundle_to_excel.php', { check: 1, ver_id: ver_id, scope_bundle_id: scope_bundle_id, zipPackage: 1 }, function (response) {
			var parsedResponse = JSON.parse(response);
			if (!parsedResponse.fileNames) {
				alert("No files to download");
				hideLoading();
				enableButton('#generate_scope_bundle_package_Btn', 'Generate Scope Bundle Package');
				return;
			}
			
			$('#filename_excel_scope_bundle').val(response);
			$('#download_excel_scope_bundle').submit();
			$("#download_msg").html("");
			hideLoading();
			enableButton('#generate_scope_bundle_package_Btn', 'Generate Scope Bundle Package');
		});
	});
});

//change header index when parent choice changes
$(document).on('change', '#header_option_header_form', function() {
	var parent_id = $('#header_option_header_form').val();
	var tcg_subject_id = $('#tcg_subject_id').html();
	checkSESSION(0,function() {
		showLoading('none');	
		$("#header_index_option_wrapper").load('update_header.php', {updateType: 3, tcg_subject: tcg_subject_id, parent_id: parent_id}, function() {
			hideLoading();			
		});
	});	
});

//change tc index when parent choice changes
$(document).on('change', '#header_option_tc_form', function() {
	var parent_id = $('#header_option_tc_form').val();
	var tcg_subject_id = $('#tcg_subject_id').html();
	var test_case_id = $('#test_case_id').html();
	checkSESSION(0,function() {
		showLoading('none');	
		$("#tc_order_index_wrapper").load('update_testcase.php', {updateType: 3, tcg_subject: tcg_subject_id, parent_id: parent_id, test_case_id: test_case_id}, function() {
			hideLoading();			
		});
	});	
});

//VR checkbox, uncheck others
$(document).on('change', '#vr_box', function() {
	if (this.checked){
		//uncheck Core,v1,  OEM, TELUS
		$('#core_box').attr('checked', false);
		$('#v1_box').attr('checked', false);
		$('#oem_box').attr('checked', false);
		$('#telus_box').attr('checked', false);
	}
});

//core checkbox, uncheck VR, check V1
$(document).on('change', '#core_box', function() {
	if (this.checked){
		//uncheck VR
		$('#vr_box').attr('checked', false);
		
		//check V1
		$('#v1_box').attr('checked', true);
	}
});

//v1 unchecked, then core uncheck too
$(document).on('change', '#v1_box', function() {
	if (!this.checked){
		//uncheck core
		$('#core_box').attr('checked', false);
	}
	else {
		//uncheck VR
		$('#vr_box').attr('checked', false);
	}
});


//oem checkbox, uncheck VR
$(document).on('change', '#oem_box', function() {
	if (this.checked){
		//uncheck VR
		$('#vr_box').attr('checked', false);
	}
});

//telus checkbox, uncheck VR
$(document).on('change', '#telus_box', function() {
	if (this.checked){
		//uncheck VR
		$('#vr_box').attr('checked', false);
	}
});


//if 'same as spec' checkbox checked, then disable trp version name textbox
$(document).on('change', '#sameAsSpecName', function() {
	if (this.checked){
		//disable textbox
		$("#verName").attr("disabled", "disabled"); 
		$("#verName").val('');
	}
	else {
		//enable textbox
		$("#verName").removeAttr("disabled"); 
	}
});

//change requirement list view
$(document).on('change', '#req_list_view_option', function() {
	var view_option = $('#req_list_view_option').val();
	var selected_req_list = $('#selected_req_list').html();
	var token = $('#token').val();
	//reload the requirement list according to the choice
	showLoading('none');
	checkSESSION(0, function() {
		// SECURITY FIX: Pass CSRF token to AJAX endpoint for defense-in-depth protection
		$("#req_list_wrapper").load('ajax_req_list.php', {view_option: view_option, selected_req_list: selected_req_list, csrf_token: token}, function() {
			hideLoading("#internal-wrapper");
		});
	});
});

//remove all selected requirements
$(document).on('click', '#remove_req_btn', function () {
	$('#selected_req_list_show').html('');
	$('#selected_req_list').html('');
	
	//uncheck all req checkboxes
	$("input[name='reqID_checkbox']").each(function() {
		this.checked = false;
	});
});

//undo all requirement changes
$(document).on('click', '#undo_req_changes_btn', function () {
	$('#selected_req_list_show').html($('#db_req_list_show').html());
	$('#selected_req_list').html($('#db_req_list').html());
	
	//uncheck all req checkboxes
	$("input[name='reqID_checkbox']").each(function() {
		this.checked = false;
	});
	
	//select check boxes on original list
	var reqArr = $('#db_req_list').html().substr(1,$('#db_req_list').html().length-2).split(',');
	
	reqArr.each(function(value) {
		$('#reqID-'+value).attr('checked','checked');
	});
});

//modify the 'modified req list' when check/uncheck a req checkbox
$(document).on('click', 'input[id^=reqID-]', function() {
	var idArr = $(this).attr('id').split('-');
	var reqID = idArr[1];

	if (this.checked) {
		//add this reqID to the modified hidden/show lists
		//check if this reqID already exist
		if ($('#selected_req_list').html().indexOf(','+reqID+',') < 0) {
			//add ID to the list
			if ($('#selected_req_list').html() == '') {
				$('#selected_req_list').html(',');
			}
			$('#selected_req_list').html($('#selected_req_list').html()+reqID+',');
			
			//add ID displayname to the show list
			if ($('#selected_req_list_show').html() == '') {	//empty list
				$('#selected_req_list_show').html($('#selected_req_list_show').html()+$('#reqID_display-'+reqID).html());
			}
			else {
				$('#selected_req_list_show').html($('#selected_req_list_show').html()+', '+$('#reqID_display-'+reqID).html());
			}
		}
	}
	else {
		//remove this reqID to the modified hidden/show lists
		//remove reqID from hidden list
		$('#selected_req_list').html($('#selected_req_list').html().replace(','+reqID+',',','));
		//remove reqID from show list
		if ($('#selected_req_list_show').html().indexOf(', '+$('#reqID_display-'+reqID).html()+',') >= 0) {	//middle position
			$('#selected_req_list_show').html($('#selected_req_list_show').html().replace(', '+$('#reqID_display-'+reqID).html()+',',','));
		}
		else if ($('#selected_req_list_show').html().indexOf($('#reqID_display-'+reqID).html()+', ') == 0) {	//first position
			$('#selected_req_list_show').html($('#selected_req_list_show').html().replace($('#reqID_display-'+reqID).html()+', ',''));
		}
		else if ($('#selected_req_list_show').html().indexOf(', '+$('#reqID_display-'+reqID).html()) > 0) {	//last position
			$('#selected_req_list_show').html($('#selected_req_list_show').html().replace(', '+$('#reqID_display-'+reqID).html(),''));
		}
		else {	//only ID on the list
			$('#selected_req_list_show').html('');		
		}
	}
});

//pop help page - definition of test scope filtering
$(document).on('click', '#help_scope', function() {
	window.open('help_scope.php','help_page','width=600,height=600,location=no,resizable=yes,status=no,toolbar=no,scrollbars=yes');
});

//pop help page - requirement selection
$(document).on('click', '#help_req_select', function() {
	window.open('help_req_select.php','help_page','width=600,height=600,location=no,resizable=yes,status=no,toolbar=no,scrollbars=yes');
});

//pop req mapping checker
$(document).on('click', '#req_mapping_checker', function() {
	window.open('req_mapping_checker.php','req_map_tool','width=800,height=800,location=no,resizable=yes,status=no,toolbar=no,scrollbars=yes');
});

//drop down list for requirement mapping checker to select which TRP version to check
$(document).on('change', "#req_map_checker_ver", function() {
	var ver_id = $('#req_map_checker_ver').val();
	var tcg_subject_id = $('#req_map_checker_sub').val();
	var subject_id = $('#req_map_checker_req_sub').val();
	if (ver_id != 0 && tcg_subject_id != 0) {
		$('#loading_req_map_checker_sub').css('display','block');
		$("#req_map_check_result").load('req_map_check_result.php', {ver_id: ver_id, tcg_subject_id: tcg_subject_id}, function() {
			$('#loading_req_map_checker_sub').css('display','none');
		});
	}
	if (ver_id != 0 && subject_id != 0) {
		$('#loading_req_map_checker_req_sub').css('display','block');
		$("#req_map_check_result_req").load('req_map_check_result_req.php', {ver_id: ver_id, subject_id: subject_id}, function() {
			$('#loading_req_map_checker_req_sub').css('display','none');
		});
	}
});

//drop down list for requirement mapping checker to select which test area to check
$(document).on('change', "#req_map_checker_sub", function() {
	var ver_id = $('#req_map_checker_ver').val();
	var tcg_subject_id = $('#req_map_checker_sub').val();
	if (ver_id != 0 && tcg_subject_id != 0) {
		$('#loading_req_map_checker_sub').css('display','block');
		$("#req_map_check_result").load('req_map_check_result.php', {ver_id: ver_id, tcg_subject_id: tcg_subject_id}, function() {
			$('#loading_req_map_checker_sub').css('display','none');
		});
	}
});


//drop down list for requirement mapping checker to select which subject area
$(document).on('change', "#req_map_checker_req_sub", function() {
	var ver_id = $('#req_map_checker_ver').val();
	var subject_id = $('#req_map_checker_req_sub').val();
	if (ver_id != 0 && subject_id != 0) {
		$('#loading_req_map_checker_req_sub').css('display','block');
		$("#req_map_check_result_req").load('req_map_check_result_req.php', {ver_id: ver_id, subject_id: subject_id}, function() {
			$('#loading_req_map_checker_req_sub').css('display','none');
		});
	}
});

//refresh req mapping checker Table 1
$(document).on('click', '#refresh_req_map_checker_sub', function() {
	var ver_id = $('#req_map_checker_ver').val();
	var tcg_subject_id = $('#req_map_checker_sub').val();
	if (ver_id != 0 && tcg_subject_id != 0) {
		$('#loading_req_map_checker_sub').css('display','block');
		$("#req_map_check_result").load('req_map_check_result.php', {ver_id: ver_id, tcg_subject_id: tcg_subject_id}, function() {
			$('#loading_req_map_checker_sub').css('display','none');
		});
	}
});

//refresh req mapping checker Table 2
$(document).on('click', '#refresh_req_map_checker_req_sub', function() {
	var ver_id = $('#req_map_checker_ver').val();
	var subject_id = $('#req_map_checker_req_sub').val();
	if (ver_id != 0 && subject_id != 0) {
		$('#loading_req_map_checker_req_sub').css('display','block');
		$("#req_map_check_result_req").load('req_map_check_result_req.php', {ver_id: ver_id, subject_id: subject_id}, function() {
			$('#loading_req_map_checker_req_sub').css('display','none');
		});
	}
});

//delta generator 
$(document).on('click', '#deltaTool_Btn', function() {
	window.open('delta_generator.php','delta','width=600,height=600,location=no,resizable=yes,status=no,toolbar=no,scrollbars=yes');
});

//delta generate button
$(document).on('click', '#delta_gen_refresh_btn', function() {
	var ver_id_1 = $('#delta_gen_ver_1').val();
	var ver_id_2 = $('#delta_gen_ver_2').val();
	var tcg_subject = $('#delta_gen_sub').val();
	
	if (ver_id_1 == 0 || ver_id_2==0) {
		alert("Please select two versions to compare");
	}
	else if (ver_id_1 == ver_id_2) {
		alert("Please select different versions to compare");
	}	
	else {
		$('#loading_delta_gen').css('display','block');
		$("#delta_gen_result").load('delta_generator_result.php', {ver_id_1: ver_id_1, ver_id_2: ver_id_2, tcg_subject: tcg_subject}, function() {
			$('#loading_delta_gen').css('display','none');
		});
	}
});