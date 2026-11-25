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
var lastLoadAjaxHash = null;
var lastLoadAjaxAt = 0;

$(function(){
  // Bind the event.
  $(window).hashchange( function(){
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
  $(window).hashchange();
});

//page load via this function
function loadAjax(showLoadDIV,hash,func) {
	var now = new Date().getTime();
	if (lastLoadAjaxHash === hash && (now - lastLoadAjaxAt) < 1200) {
		return;
	}
	lastLoadAjaxHash = hash;
	lastLoadAjaxAt = now;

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
			case 'reqVersions':
				checkSESSION(0,function() {
					$("#section_name").html("Development Tool - Requirement Overview");
					$("#internal-wrapper").load('req_versions.php', {verNum: infoArray[1]}, function() {
						hideLoading("#internal-wrapper");			
					});
				});
				break;
			case 'reqEditor':
				checkSESSION(0,function() {
					$("#section_name").html("Development Tool - Requirement Editor");
					$("#internal-wrapper").load('req_editor.php', function() {
						hideLoading("#internal-wrapper");			
					});
				});
				break;
			case 'addVer':
				checkSESSION(0,function() {
					$("#section_name").html("Development Tool - Add new Version");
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
			case 'subReq':
				checkSESSION(0,function() {
					var req_id;
					var header_id;
					var ext_req_id;
					var diagram_id;
					
					if (infoArray[3] == 'c' || infoArray[3] == 'n') {
						req_id = 0;
					}
					else {
						req_id = infoArray[3];
					}
					
					if (infoArray[4] == 'c' || infoArray[4] == 'n') {
						ext_req_id = 0;
					}
					else {
						ext_req_id = infoArray[4];
					}
					
					if (infoArray[5] == 'c' || infoArray[5] == 'n') {
						header_id = 0;
					}
					else {
						header_id = infoArray[5];
					}
					
					if (infoArray[6] == 'c' || infoArray[6] == 'n') {
						diagram_id = 0;
					}
					else {
						diagram_id = infoArray[6];
					}
										
					//$("#section_name").html("Development Tool - Subject Requirements");
					$("#internal-wrapper").load('subject_requirements.php', {ver_id: infoArray[1], tcg_subject: infoArray[2], req_id: req_id, ext_req_id: ext_req_id, header_id: header_id, diagram_id: diagram_id}, function() {
						
						/*
						if (infoArray[3] != 0) {
							//jump to form
							var new_position = $('#req_marker').offset();
							window.scrollTo(new_position.left,new_position.top);
						}
						else if (infoArray[4] != 0) {
							//jump to form
							var new_position = $('#ext_req_marker').offset();
							window.scrollTo(new_position.left,new_position.top);
						}
						else if (infoArray[5] != 0) {
							//jump to form
							var new_position = $('#req_marker').offset();
							window.scrollTo(new_position.left,new_position.top);
							//get current header num
							var header_num = $('#header_num-'+infoArray[5]).html();
							$('#current_header_num').html(header_num);
						}
						else if (infoArray[6] != 0) {
							//jump to form
							var new_position = $('#diagram_marker').offset();
							window.scrollTo(new_position.left,new_position.top);
						}
						else {
							//jump to form
							var new_position = $('#container').offset();
							window.scrollTo(new_position.left,new_position.top);
						}
						*/
						window.scrollTo(0,0);
						if (infoArray[4] == 'c' || infoArray[4] == 'n')
							$('#ext_req_tab').click();
						else if (infoArray[6] == 'c' || infoArray[6] == 'n')
							$('#diagram_tab').click();	
						else if (infoArray[5] != 0) {
							//get current header num
							var header_num = $('#header_num-'+infoArray[5]).html();
							$('#current_header_num').html(header_num);
						}
						else if (infoArray[3] != 0) 
							$('#viewReqDetail-'+infoArray[3]).click();
						else if (infoArray[4] != 0) 
							$('#viewExtReqDetail-'+infoArray[4]).click();
						else if (infoArray[6] != 0) 
							$('#viewDiagramDetail-'+infoArray[6]).click();
							

						
						var subjectName = $('#subject_name').html();
						$("#section_name").html("Development Tool - Subject Requirements ("+subjectName+")");
						hideLoading("#internal-wrapper");
						
						
					});
				});
				break;		
			case 'subReqView':
				checkSESSION(0,function() {
					$("#section_name").html("Development Tool - Requirement Overview");
					$("#internal-wrapper").load('subject_requirements_view.php', {ver_id: infoArray[1], tcg_subject: infoArray[2]}, function() {
							var new_position = $('#container').offset();
							window.scrollTo(new_position.left,new_position.top);
							var subjectName = $('#subject_name').html();
							$("#section_name").html("Development Tool - Subject Requirements ("+subjectName+")");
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
			window.location.hash = "reqVersions-0";
		}
		else {
			// Initial hash route is already handled by the hashchange bootstrap.
		}
	});
});				

/********************************************TOP NAV ********************************************/
$(document).on('click', "#req_versions", function() {
	window.location.hash = "reqVersions-0";
});

$(document).on('click', "#req_editor", function() {
	window.location.hash = "reqEditor";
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
	var new_password = $('#newPassword').val();
	
	/*$('input[name=user_type_box]:checked').each(function() {
		account_type += this.checked? $(this).val() +"," : "";
	});*/
	
	/*if (account_type==",")
		alert("Please select account type");
	else {	*/
		if (new_password == "")
			new_password = "no_update";
		
		showLoading('none');
		$.post('admin_tool.php', {check: 4, account_id: account_id, account_status: account_status, account_type: account_type, new_password: new_password, token: token}, function(result) {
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

//update application version button
$(document).on('click', '#update_app_version_Btn', function() {
	var token = $('#token').val();
	var app_version_value = ($('#app_version_value').val() || '').trim();

	if (app_version_value === '') {
		$('#app_version_alert_msg').html('Please provide a version number.');
		$('#app_version_value').focus();
		return;
	}

	$('#app_version_alert_msg').html('');
	showLoading('none');
	$.post('admin_tool.php', {check: 6, app_version_value: app_version_value, token: token}, function(result) {
		$('#update_status').css('display', 'block');
		var now = new Date();
		var timestamp = now.getHours() + ':' + now.getMinutes() + ':' + now.getSeconds() + ' ' + (now.getMonth() + 1) + '/' + now.getDate() + '/' + now.getFullYear();

		if (result === 'updated') {
			$('#update_status').html('Application version has been updated successfully. (' + timestamp + ')');
		} else {
			$('#update_status').html(result);
		}
		hideLoading();
	});
});

//create user account button
$(document).on('click', '#create_account_Btn', function() {
	var token = $('#token').val();
	var acc_fname = ($('#acc_fname').val() || '').trim();
	var acc_lname = ($('#acc_lname').val() || '').trim();
	var acc_email = ($('#acc_email').val() || '').trim();
	var acc_type = $('#acc_type').val();
	var oem_id = $('#oem_id').val();
	var oem_name = ($('#oem_name').val() || '').trim();
	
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
	var version_name = $('#verName').val();
	var details = $('#details').val();
	var cloneVer = $('#cloneVer').val();
	var inscope_sub = ',';
	
	//collect all inscope TCG Subject into a string.
	$(':checkbox').each(function() {
		inscope_sub += this.checked? $(this).val() +"," : "";
	});
	
	//validate
	if (version_name==''){
		alert('Please provide a Version Name.');
		version_name.focus();
	}
	else if (inscope_sub==','){
		alert('Please select In-scope Subjects.');
	}
	else {
		showLoading('none');
		$.post('update_version.php', {updateType: 1, version_name: version_name, inscope_sub: inscope_sub, details: details,cloneVer: cloneVer, token: token}, function(result) {
			var now = new Date();
			var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
			if (result=='updateResult_1') {
				window.location.hash = 'verDetails-5-'+version_name+'-1-0';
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
	var token = $('#token').val();
	var subject_name = $('#subject_name').val();
	var subject_full_name = $('#subject_full_name').val();
	
	//validate
	if (subject_name==''){
		alert('Please provide a Subject Acronym.');
		subject_name.focus();
	}
	else if (subject_full_name==''){
		alert('Please provide a Subject Full Name.');
		subject_name.focus();
	}
	else {
		showLoading('none');
		$.post('update_subject.php', {subject_name: subject_name,subject_full_name: subject_full_name, token: token}, function(result) {
			var now = new Date();
			var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
			if (result=='updateResult_1') {
				$("#internal-wrapper").load('req_editor.php', function() {
					$("#update_status").html("Subject added successfully.");
					$("#update_status").css("display","block");
					hideLoading("#internal-wrapper");			
				});
			}
			else {
				$("#update_status").html(result+" ("+timestamp+")");
				$("#update_status").css("display","block");
				hideLoading('none');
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
	var token = $('#token').val();
	var ver_id = $('#ver_id').html();
	var details = $('#details').val();
	var status = $('#versionStatus').val();
	var inscope_sub = ',';
	
	//collect all inscope TCG Subject into a string.
	$(':checkbox').each(function() {
		inscope_sub += this.checked? $(this).val() +"," : "";
	});
	
	$.post('update_version.php', {updateType: 2, ver_id: ver_id, inscope_sub: inscope_sub, details: details, status: status, token: token}, function(result) {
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
		}
	});
});

//development screen
$(document).on('click', 'div[id^=development-]', function() {
	var idArr = $(this).attr('id').split('-');
	window.location.hash = 'verSummary-'+idArr[1]+"-0";
});

//show subject specific development screen
$(document).on('click', 'div[id^=reqEdit-]', function() {
	var idArr = $(this).attr('id').split('-');
	var ver_id = $('#ver_id').html(); 
	window.location.hash = 'subReq-0-'+idArr[1]+"-0-0-0-0";
});

//show subject specific development screen
$(document).on('click', 'div[id^=reqView-]', function() {
	var idArr = $(this).attr('id').split('-');
	var ver_id = $('#ver_id').html(); 
	window.location.hash = 'subReqView-'+ver_id+'-'+idArr[1];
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

//add requirement button
$(document).on('click', '#addReq_Btn', function () {
	var token = $('#token').val();
	var ver_id = $('#ver_id').html(); 
	var versions = ",";
	var tcg_subject_id = $('#tcg_subject_id').html(); 
	var header_id = $('#header_option_req_form').val();
	var req_index = $('#req_order_index').val();
	var specification = $('#specification').val().trim();
	var req_lvl = $('#req_lvl').val();
	var ext_req = $('#selected_ext_req_list').text();
	var reference = $('#internal_comment').val().trim();
	//var issue_level = $('#issue_lvl').val();
	var device_category = "::"
	//var core = $('input[name=core]:radio:checked').val();
	var multibrand = $('input[name=multibrand]:radio:checked').val();
	var brand_option = "::";	
	var exclude_from_cm = 0;
	var exclude_from_spec = 0;
	var diagram = $('#selected_diagrams_list').text();
	var format = $("input[name='format']:checked").val();
	var bullet_parent_id = $('#bullet_parent_id').val();
	var bullet_index = $('#bullet_index').val();	
	
	//get exclude cm checkbox
	if ($('#exclude_cm_option').is(':checked'))
		exclude_from_cm = 1;
	
	//get exclude spec checkbox
	if ($('#exclude_spec_option').is(':checked'))
		exclude_from_spec = 1;
	
	//get device category checked
	$('input:checkbox[name=device_category]:checked').each(function() {
		device_category = device_category + $(this).val() +"::";
	});
	
	if (specification == '') {
		alert("Please provide a specification.");
	}
	else if (device_category == "::") {
		alert("Please select one or more device category.");
	}
	else if ((format == 2 || format == 3) && bullet_parent_id == 0) {
		alert("Which requirement should this bullet be under?");
	}
	else {
		//get brands checked
		var brands_count = 0;
		$('input:checkbox[name=brand_option]:checked').each(function() {
			brand_option = brand_option + $(this).val() +"::";
			brands_count++;
		});
		
		if (brand_option == "::") {
			alert("Please select in-scope brands.");
		}
		else if (multibrand == 3 && brands_count > 1) {
			alert("Brand-Unique can only select 1 brand.");
		}
		else {
			//save requirement to database
			
			//reset format info base on format type
			if (format == 1) {
				bullet_parent_id = 0;
				bullet_index = req_index;
			}			
			
			//get included versions
			$('input:checkbox[name=versions]:checked').each(function() {
				versions = versions + $(this).val() +",";
			});
			
			checkSESSION(0,function() {
				showLoading('none');
				$.post('update_req.php', {updateType: 1, versions: versions, tcg_subject_id: tcg_subject_id, header_id: header_id, specification: specification, req_lvl: req_lvl, ext_req: ext_req, reference: reference, device_category: device_category,  brand_option: brand_option, diagram: diagram, exclude_from_cm: exclude_from_cm, exclude_from_spec: exclude_from_spec,format: format,bullet_parent_id:bullet_parent_id,bullet_index: bullet_index, token: token}, function(result) {
					var now = new Date();
					var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
					if (result.indexOf('updateResult_1') > -1){
						var idArr = result.split('-');
						//$("#section_name").html("Development Tool - Subject Requirements");
						$("#internal-wrapper").load('subject_requirements.php', {ver_id: ver_id, tcg_subject: tcg_subject_id, req_id: idArr[1]}, function() {
							hideLoading("#internal-wrapper");
							$('#viewReqDetail-'+idArr[1]).click();
							$("#update_status").html("Requirement has been added successfully. ("+timestamp+")");
							$("#update_status").css("display","block");
						});
					}
					else {
						$("#update_status").html(result+" ("+timestamp+")");
						$("#update_status").css("display","block");
						hideLoading('none');
					}
				});
			});
		}
	}
});

//add section header button
$(document).on('click', '#addHeader_Btn', function () {
	var token = $('#token').val();
	var ver_id = $('#ver_id').html(); 
	var tcg_subject_id = $('#tcg_subject_id').html(); 
	var parent_id = $('#header_option_header_form').val();
	var header_index = $('#header_index_option').val();
	var header_name = $('#header_name').val().trim();
	
	//validation
	if (header_name== '') {
		alert('Please provide a Section Header Name');
	}
	else {
		checkSESSION(0,function() {
			$.post('update_header.php', {updateType: 1, ver_id: ver_id, tcg_subject_id: tcg_subject_id, parent_id: parent_id, header_name: header_name,header_index: header_index, token: token}, function(result) {
				var now = new Date();
				var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
				if (result=='updateResult_1') {
					$("#section_name").html("Development Tool - Subject Requirements");
					$("#internal-wrapper").load('subject_requirements.php', {ver_id: ver_id, tcg_subject: tcg_subject_id}, function() {
						hideLoading("#internal-wrapper");

						$("#update_status").html("Section has been added successfully. ("+timestamp+")");
						$("#update_status").css("display","block");
					});
				}
				else {
					$("#update_status").html(result+" ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading('none');
				}
			});
		});
	}
});

//add external requirement button
$(document).on('click', '#addExtReq_Btn', function () {
	var token = $('#token').val();
	var ver_id = $('#ver_id').html(); 
	var tcg_subject_id = $('#tcg_subject_id').html(); 
	var req_description = $('#ext_requirement_description').val();
	var source = $('#ext_source').val();
	var technical_comment = $('#ext_technical_comment').val();
	var req_level = $('#ext_req_lvl').val();
	var owner = $('#ext_owner').val();
	//validaiton
	if (req_description == '') {
		alert('Please provide Requirement Description.');
		$('#ext_requirement_description').focus();		
	}
	else if ( source == '') {
		alert('Please provide a Source.');
		$('#ext_source').focus();	
	}
	else if ( owner == '') {
		alert('Please provide an Owner.');
		$('#ext_owner').focus();	
	}
	else {
		checkSESSION(0,function() {
			showLoading('none');
			$.post('update_ext_req.php', {updateType: 1, tcg_subject_id: tcg_subject_id, req_description: req_description, source: source, technical_comment: technical_comment, req_level: req_level, owner: owner, token: token }, function(result) {
				var now = new Date();
				var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
				if (result.indexOf('updateResult_1') > -1) {
					var idArr = result.split('-');
					$("#internal-wrapper").load('subject_requirements.php', {ver_id: ver_id, tcg_subject: tcg_subject_id, ext_req_id: idArr[1]}, function() {
						hideLoading("#internal-wrapper");
						$('#viewExtReqDetail-'+idArr[1]).click();
						$("#update_status").html("External Requirement has been added successfully. ("+timestamp+")");
						$("#update_status").css("display","block");
						$("#ext_req_tab").click();
						$("#ext_req_form")[0].reset();
					});
				} else {
					$("#update_status").html(result+" ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading('none');
				}
			});
		});
	}
});

//add diagram button
$(document).on('click', '#addDiagram_Btn', function () {
	var token = $('#token').val();
	var ver_id = $('#ver_id').html(); 
	var tcg_subject_id = $('#tcg_subject_id').html(); 
	var diagram_name = $('#diagram_name').val().trim();
	var diagram_description = $('#diagram_description').val().trim();
	var file_name = $('#image_file_name').html();
	
	//validaiton
	if (diagram_name == '') {
		alert('Please provide a name for this Visual Aid.');
		$('#diagram_name').focus();		
	}
	else if ( file_name == '' || file_name == null) {
		alert('Please provide the Visual Aid source file.');
	}
	else {
		checkSESSION(0,function() {
			showLoading('none');
			$.post('update_diagram.php', {updateType: 1, tcg_subject_id: tcg_subject_id, diagram_name: diagram_name, diagram_description: diagram_description, file_name: file_name, token: token }, function(result) {
				var now = new Date();
				var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
				if (result.indexOf('updateResult_1') > -1) {
					var idArr = result.split('-');
					//$("#section_name").html("Development Tool - Subject Requirements");
					$("#internal-wrapper").load('subject_requirements.php', {ver_id: ver_id, tcg_subject: tcg_subject_id,diagram_id: idArr[1]}, function() {
						hideLoading("#internal-wrapper");
						$('#viewDiagramDetail-'+idArr[1]).click();
						$("#update_status").html("Visual Aid has been added successfully. ("+timestamp+")");
						$("#update_status").css("display","block");
						$("#diagram_tab").click();
					});
				}
				else {
					$("#update_status").html(result+" ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading('none');
				}
			});
		});
	}
});

//view requirement details
$(document).on('click', 'div[id^=viewReqDetail-]', function() {
	var idArr = $(this).attr('id').split('-');
	//expand first two cells to rowspan=2
	$('#rowStart-'+idArr[1]).attr("rowspan","2");
	$('#rowSubRefID-'+idArr[1]).attr("rowspan","2");
	
	//show details
	$('#req_details-'+idArr[1]).css('display','table-row');
	//$(".subRefID-"+idArr[1]).css('display','table-row');
	
	//show 'hide' details button
	$('#hideReqDetail-'+idArr[1]).css('display','block');
	
	//hide this button
	$(this).css('display','none');
});

//view external requirement details
$(document).on('click', 'div[id^=viewExtReqDetail-]', function() {
	var idArr = $(this).attr('id').split('-');
	//expand first two cells to rowspan=2
	$('#extRowStart-'+idArr[1]).attr("rowspan","2");
	$('#extRowSubRefID-'+idArr[1]).attr("rowspan","2");
	
	//show details
	$('#ext_req_details-'+idArr[1]).css('display','table-row');
	//$(".ext_subRefID-"+idArr[1]).css('display','table-row');
	
	//show 'hide' details button
	$('#hideExtReqDetail-'+idArr[1]).css('display','block');
	
	//hide this button
	$(this).css('display','none');
});

//view diagram details
$(document).on('click', 'div[id^=viewDiagramDetail-]', function() {
	var idArr = $(this).attr('id').split('-');
	//expand first two cells to rowspan=2
	$('#diagramRowStart-'+idArr[1]).attr("rowspan","2");
	$('#diagramRowSubRefID-'+idArr[1]).attr("rowspan","2");
	
	//show details
	$('#diagram_details-'+idArr[1]).css('display','table-row');
	//$(".diagram_subRefID-"+idArr[1]).css('display','table-row');
	
	//show 'hide' details button
	$('#hideDiagramDetail-'+idArr[1]).css('display','block');
	
	//hide this button
	$(this).css('display','none');
});

//hide requirement details
$(document).on('click', 'div[id^=hideReqDetail-]', function() {
	var idArr = $(this).attr('id').split('-');
	//reduce first two cells to rowspan=1
	$('#rowStart-'+idArr[1]).attr("rowspan","1");
	$('#rowSubRefID-'+idArr[1]).attr("rowspan","1");
	
	//hide details
	$('#req_details-'+idArr[1]).css('display','none');
	//$(".subRefID-"+idArr[1]).css('display','none');
	$('#req_list_hidePrev_btn-'+idArr[1]).click();
	
	
	//show 'view' details button
	$('#viewReqDetail-'+idArr[1]).css('display','block');
	
	//hide this button
	$(this).css('display','none');
});

//hide external requirement details
$(document).on('click', 'div[id^=hideExtReqDetail-]', function() {
	var idArr = $(this).attr('id').split('-');
	//reduce first two cells to rowspan=1
	$('#extRowStart-'+idArr[1]).attr("rowspan","1");
	$('#extRowSubRefID-'+idArr[1]).attr("rowspan","1");
	
	//hide details
	$('#ext_req_details-'+idArr[1]).css('display','none');
	//$(".ext_subRefID-"+idArr[1]).css('display','none');
	$('#ext_req_list_hidePrev_btn-'+idArr[1]).click();
	
	//show 'view' details button
	$('#viewExtReqDetail-'+idArr[1]).css('display','block');
	
	//hide this button
	$(this).css('display','none');
});

//hide diagram details
$(document).on('click', 'div[id^=hideDiagramDetail-]', function() {
	var idArr = $(this).attr('id').split('-');
	//reduce first two cells to rowspan=1
	$('#diagramRowStart-'+idArr[1]).attr("rowspan","1");
	$('#diagramRowSubRefID-'+idArr[1]).attr("rowspan","1");
	
	//hide details
	$('#diagram_details-'+idArr[1]).css('display','none');
	//$(".diagram_subRefID-"+idArr[1]).css('display','none');
	$('#diagram_list_hidePrev_btn-'+idArr[1]).click();
	
	//show 'view' details button
	$('#viewDiagramDetail-'+idArr[1]).css('display','block');
	
	//hide this button
	$(this).css('display','none');
});

//cancel update requirement
$(document).on('click', '#cancelUpdateReq_Btn', function() {
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();	
	var hashArr = window.location.hash.split('-');
	var cancelVal = 'c';
	if (hashArr[4] == 'c') {
		cancelVal = '0'
	}
	window.location.hash = 'subReq-'+ver_id+"-"+tcg_subject_id+"-"+cancelVal+"-0-0-0";
});

//cancel update header
$(document).on('click', '#cancelUpdateHeader_Btn', function() {
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();	
	window.location.hash = 'subReq-'+ver_id+"-"+tcg_subject_id+"-0-0-c-0";
});

//cancel update Diagram
$(document).on('click', '#cancelUpdateDiagram_Btn', function() {
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();
	var hashArr = window.location.hash.split('-');
	var cancelVal = 'c';
	if (hashArr[6] == 'c') {
		cancelVal = 'n'
	}
	window.location.hash = 'subReq-'+ver_id+"-"+tcg_subject_id+"-0-0-0-"+cancelVal;
});

//update requirement
$(document).on('click', '#updateReq_Btn', function() {
	var token = $('#token').val();
	var req_id = $('#req_id').html();
	
	var ver_id = $('#ver_id').html(); 
	var versions = ",";
	var tcg_subject_id = $('#tcg_subject_id').html(); 
	var header_id = $('#header_option_req_form').val();
	var specification = $('#specification').val().trim();
	var req_lvl = $('#req_lvl').val();
	var ext_req = $('#selected_ext_req_list').text();
	var reference = $('#internal_comment').val().trim();
	var diagram = $('#selected_diagrams_list').text();
	//var issue_level = $('#issue_lvl').val();
	var device_category = "::"
	//var core = $('input[name=core]:radio:checked').val();
	//var multibrand = $('input[name=multibrand]:radio:checked').val();
	var brand_option = "::";	
	var exclude_from_cm = 0;
	var exclude_from_spec = 0;
	var format = $("input[name='format']:checked").val();
	var bullet_parent_id = $('#bullet_parent_id').val();
	var bullet_index = $('#bullet_index').val();
	var req_order_index = $('#req_order_index').val();


	//get exclude cm checkbox
	if ($('#exclude_cm_option').is(':checked'))
		exclude_from_cm = 1;
	
	//get exclude spec checkbox
	if ($('#exclude_spec_option').is(':checked'))
		exclude_from_spec = 1;
		
	//get device category checked
	$('input:checkbox[name=device_category]:checked').each(function() {
		device_category = device_category + $(this).val() +"::";
	});

	//get included versions
	$('input:checkbox[name=versions]:checked').each(function() {
		versions = versions + $(this).val() +",";
	});
	
	if (specification == '') {
		alert("Please provide a specification.");
	}	
	else if (device_category == "::") {
		alert("Please select one or more device category.");
	}
	else if ((format == 2 || format == 3) && bullet_parent_id == 0) {
		alert("Which requirement should this bullet be under?");
	}
	else {
		//get brands checked
		var brands_count = 0;
		$('input:checkbox[name=brand_option]:checked').each(function() {
			brand_option = brand_option + $(this).val() +"::";
			brands_count++;
		});
		
		if (brand_option == "::") {
			alert("Please select in-scope brands.");
		}
		else {
			//save requirement to database
			
			if (format == 1 || format == 4) {
				bullet_parent_id = 0;
				
				if (format == 4) { 
					bullet_index = 0;
				}
				else {
					bullet_index = req_order_index;
				}
			}
			
			//header_id=-1=reference
			if (format == 4)
				header_id = -1;

			checkSESSION(0,function() {
				showLoading('none');
				$.post('update_req.php', {updateType: 2, versions: versions, tcg_subject_id: tcg_subject_id, header_id: header_id, specification: specification, req_lvl: req_lvl, ext_req: ext_req, reference: reference, device_category: device_category, brand_option: brand_option, diagram: diagram, req_id: req_id, exclude_from_cm: exclude_from_cm, exclude_from_spec: exclude_from_spec,format: format, bullet_parent_id: bullet_parent_id, bullet_index: bullet_index, token: token}, function(result) {
					
					var now = new Date();
					var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
					if (result=='updateResult_2') {
						
						//$("#section_name").html("Development Tool - Subject Requirements");
						$("#internal-wrapper").load('subject_requirements.php', {ver_id: ver_id, tcg_subject: tcg_subject_id, req_id: req_id}, function() {
							hideLoading("#internal-wrapper");
							$('#viewReqDetail-'+req_id).click();
							$("#update_status").html("Requirement has been updated successfully. ("+timestamp+")");
							$("#update_status").css("display","block");
						});
					}
					else {
						$("#update_status").html(result+" ("+timestamp+")");
						$("#update_status").css("display","block");
						hideLoading('none');
					}
				});
			});
		}
	}
});

//update section header button
$(document).on('click', '#updateHeader_Btn', function () {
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
	}
	else {
		checkSESSION(0,function() {
			showLoading('none');
			$.post('update_header.php', {updateType: 2, tcg_subject_id: tcg_subject_id, header_id: header_id, header_name: header_name,parent_id: parent_id, header_index: header_index, token: token}, function(result) {
				var now = new Date();
				var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
				if (result=='updateResult_2') {
					$("#section_name").html("Development Tool - Subject Requirements");
					$("#internal-wrapper").load('subject_requirements.php', {ver_id: ver_id, tcg_subject: tcg_subject_id, header_id:header_id}, function() {
						hideLoading("#internal-wrapper");
						//get current header num
						var header_num = $('#header_num-'+header_id).html();
						$('#current_header_num').html(header_num);
						$("#update_status").html("Section Header has been updated successfully. ("+timestamp+")");
						$("#update_status").css("display","block");
					});
				}
				else {
					$("#update_status").html(result+" ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading('none');
				}
			});
		});
	}
});

//update general info button
$(document).on('click', '#updateGeneralInfo_Btn', function () {
	var token = $('#token').val();
	var ver_id = $('#ver_id').html(); 
	var tcg_subject_id = $('#tcg_subject_id').html(); 
	var display_name = $('#generalInfo_display_name').val().trim();
	var description = $('#generalInfo_description').val().trim();
	var introduction = $('#generalInfo_introduction').val().trim();
	var scope = $('#generalInfo_scope').val().trim();
	
	//validation
	if (display_name== '') {
		alert('Please provide a Subject Acronym');
	}
	else if (description== '') {
		alert('Please provide a Full Name');
	}
	else if (introduction== '') {
		alert('Please provide Introduction for this subject.');
	}
	else if (scope== '') {
		alert('Please provide a Scope description for this subject.');
	}
	else {
		checkSESSION(0,function() {
			showLoading('none');
			$.post('update_general_info.php', {tcg_subject_id: tcg_subject_id, display_name: display_name, description: description, introduction: introduction, scope: scope, token: token}, function(result) {
				var now = new Date();
				var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
				if (result=='updateResult_1') {
					//$("#section_name").html("Development Tool - Subject Requirements");
					$("#internal-wrapper").load('subject_requirements.php', {ver_id: ver_id, tcg_subject: tcg_subject_id}, function() {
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
				}
			});
		});
	}
});

//update external requirement
$(document).on('click', '#updateExtReq_Btn', function() {
	var token = $('#token').val();
	var ver_id = $('#ver_id').html(); 
	var tcg_subject_id = $('#tcg_subject_id').html(); 
	var ext_req_id = $('#ext_req_id').html();
	var req_description = $('#ext_requirement_description').val();
	var source = $('#ext_source').val();
	var technical_comment = $('#ext_technical_comment').val();
	var req_level = $('#ext_req_lvl').val();
	var owner = $('#ext_owner').val();
		//validaiton
		if (req_description == '') {
			alert('Please provide Requirement Description.');
			$('#ext_requirement_description').focus();		
		}
		else if ( source == '') {
			alert('Please provide a Source.');
			$('#ext_source').focus();	
		}
		else if ( owner == '') {
			alert('Please provide an Owner.');
			$('#ext_owner').focus();	
		}		
		else {
				checkSESSION(0,function() {
					showLoading('none');
					$.post('update_ext_req.php', {updateType: 2, tcg_subject_id: tcg_subject_id, req_description: req_description, source: source, technical_comment: technical_comment, req_level: req_level, owner: owner, ext_req_id: ext_req_id, token: token}, function(result) {
						
						var now = new Date();
						var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
						if (result=='updateResult_2') {
							
							//$("#section_name").html("Development Tool - Subject Requirements");
							$("#internal-wrapper").load('subject_requirements.php', {ver_id: ver_id, tcg_subject: tcg_subject_id, ext_req_id: ext_req_id}, function() {
								hideLoading("#internal-wrapper");
								$('#viewExtReqDetail-'+ext_req_id).click();
								$("#update_status").html("External Requirement has been updated successfully. ("+timestamp+")");
								$("#update_status").css("display","block");
								$("#show_ext_req_btn").click();
							});
						}
						else if (result.indexOf('updateResult_3-') > -1) {
							var idArr = result.split('-');
							//$("#section_name").html("Development Tool - Subject Requirements");
							$("#internal-wrapper").load('subject_requirements.php', {ver_id: ver_id, tcg_subject: tcg_subject_id, ext_req_id:idArr[1]}, function() {
								hideLoading("#internal-wrapper");
								$('#viewExtReqDetail-'+ext_req_id).click();
								$("#update_status").html("External Requirement has been updated successfully. ("+timestamp+")");
								$("#update_status").css("display","block");
							});
						}
						else {
							$("#update_status").html(result+" ("+timestamp+")");
							$("#update_status").css("display","block");
							hideLoading('none');
						}
					});
				});
		}	
});

//update diagram button
$(document).on('click', '#updateDiagram_Btn', function () {
	var token = $('#token').val();
	var ver_id = $('#ver_id').html(); 
	var tcg_subject_id = $('#tcg_subject_id').html(); 
	var diagram_id = $('#diagram_id').html();
	var diagram_name = $('#diagram_name').val().trim();
	var diagram_description = $('#diagram_description').val().trim();
	var file_name = $('#image_file_name').html();

	//validation
	if (diagram_name== '') {
		alert('Please provide a Name');
	}
	else if (file_name == null || file_name == '') {
		alert('Please provide the Visual Aid source file.');
	}
	else {
		checkSESSION(0,function() {
			showLoading('none');
			$.post('update_diagram.php', {updateType: 2, tcg_subject_id: tcg_subject_id, diagram_id: diagram_id, diagram_name: diagram_name,diagram_description: diagram_description, file_name: file_name, token: token}, function(result) {
				var now = new Date();
				var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
				if (result === 'updateResult_2') {
					//$("#section_name").html("Development Tool - Subject Requirements");
					$("#internal-wrapper").load('subject_requirements.php', {ver_id: ver_id, tcg_subject: tcg_subject_id, diagram_id:diagram_id}, function() {
						hideLoading("#internal-wrapper");
						$('#viewDiagramDetail-'+diagram_id).click();
						$("#update_status").html("Visual Aid updated successfully. ("+timestamp+")");
						$("#update_status").css("display","block");
					});
				}
				else if (result.indexOf('updateResult_3-') > -1) {
					var idArr = result.split('-');
					$("#section_name").html("Development Tool - Subject Requirements");
					$("#internal-wrapper").load('subject_requirements.php', {ver_id: ver_id, tcg_subject: tcg_subject_id, diagram_id:idArr[1]}, function() {
						hideLoading("#internal-wrapper");
						$('#viewDiagramDetail-'+diagram_id).click();
						$("#update_status").html("Visual Aid updated successfully. ("+timestamp+")");
						$("#update_status").css("display","block");
					});
				}
				else {
					$("#update_status").html(result + ". ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading('none');
				}		
			});
		});
	}
});

/*
//delete requirement
$(document).on('click', '#deleteReq_Btn', function() {
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();
	var req_id = $('#req_id').html();
	
	var del = confirm("You are about to delete this requirement from this specification version.  Do you want to proceed?");
	
	if (del==true) {
		checkSESSION(0,function() {
			$.post('update_req.php', {updateType: 3, ver_id: ver_id, req_id: req_id}, function(result) {
				var now = new Date();
				var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
				if (result=='updateResult_3') {
						
					$("#section_name").html("Development Tool - Subject Requirements");
					$("#internal-wrapper").load('subject_requirements.php', {ver_id: ver_id, tcg_subject: tcg_subject_id}, function() {
						hideLoading("#internal-wrapper");

						$("#update_status").html("Requirement has been deleted successfully. ("+timestamp+")");
						$("#update_status").css("display","block");
					});
				}
				else {
					$("#update_status").html(result+" ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading('none');
				}
			});
		});
	}
});
*/

//move selected requirements to a specific section header
$(document).on('click', '#change_to_section', function() {
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();
	var header_id = $('#move_to_header_option').val();
	var req_id = $('#req_id').html();
	
	
	//get selected requirements
	var req_count = 0;
	var req_option = ""
	$('input:checkbox[name=selected_req]:checked').each(function() {
		req_option = req_option + $(this).val() +"::";
		req_count++;
	});
	req_option = req_option.substr(0,req_option.length-2);

	//check if there are any requirements selected
	if (req_option=="")
		alert("Please select requiremnt(s)");
	else {
		//update all selected requirements and move it to selected section header
		checkSESSION(0,function() {
			showLoading('none');
			$.post('update_req.php', {updateType: 4, ver_id: ver_id, req_arr: req_option, header_id: header_id}, function(result) {
				var now = new Date();
				var timestamp = now.getHours()+":"+now.getMinutes()+":"+now.getSeconds()+" "+(now.getMonth()+1)+"/"+now.getDate()+"/"+now.getFullYear();
				if (result=='updateResult_4') {
						
					$("#section_name").html("Development Tool - Subject Requirements");
					$("#internal-wrapper").load('subject_requirements.php', {ver_id: ver_id, tcg_subject: tcg_subject_id, req_id: req_id}, function() {
						hideLoading("#internal-wrapper");

						$("#update_status").html("Requirements have been updated successfully. ("+timestamp+")");
						$("#update_status").css("display","block");
					});
				}
				else {
					$("#update_status").html(result+" ("+timestamp+")");
					$("#update_status").css("display","block");
					hideLoading('none');
				}
			});
		});
	}
});

//upload diagram
$(document).on('change', '#photoimg', function() {
	var fileInput = $(this)[0];
  var file = fileInput.files[0];

	if (file) {
		var fileSize = file.size / 1024 / 1024;
		var maxSize = 5;

		if (fileSize > maxSize) {
				alert("The file size exceeds the 2MB limit. Please upload a smaller file.");
				$(this).val('');
				return;
		}

		$("#preview").html('<img src="images/loader.gif" alt="Uploading...."/>');
		$("#diagram_form").ajaxForm({
			target: '#preview'
		}).submit();
  }
});

//remove diagram
$(document).on('click', '#remove_diagram_btn', function() {
	$("#preview").html('');
	$("#photoimg").val('');	
});

//show general info form
$(document).on('click', '#modify_general_info_btn', function() {
	$("#edit_general_info").css('display','block');
	$("#show_general_info").css('display','none');
	
	$('#modify_general_info_btn').css('display','none');
	
	$("#show_new_req_form").css('display','none');
	$("#show_new_header_form").css('display','none');
	$("#show_new_ext_req_form").css('display','none');
	$("#show_new_diagram_form").css('display','none');
	$("#modify_general_info_btn").css('display','none');
	
	//copy static info to text boxes
	var regex = /<br\s*[\/]?>/gi;

	$('#generalInfo_display_name').val($('#genIn_subject_acronym').html());
	$('#generalInfo_description').val($('#genIn_fullName').html());
	$('#generalInfo_introduction').val($('#genIn_introduction').html().replace(regex,""));
	$('#generalInfo_scope').val($('#genIn_scope_description').html().replace(regex,""));
	
});

//show add header form
$(document).on('click', '#show_new_header_form', function() {
	$('#header_form')[0].reset();
	$("#add_header_form").css('display','block');
	$("#add_req_form").css('display','none');
	
	$("#show_new_req_form").css('display','none');
	$("#show_new_header_form").css('display','none');
	$("#show_new_ext_req_form").css('display','none');
	$("#show_new_diagram_form").css('display','none');
	$("#modify_general_info_btn").css('display','none');
});

//show add requirement form
$(document).on('click', '#show_new_req_form', function() {
	$('#imageform')[0].reset();
	$("#add_header_form").css('display','none');
	$("#add_req_form").css('display','block');
	
	$("#show_new_req_form").css('display','none');
	$("#show_new_header_form").css('display','none');
	$("#show_new_ext_req_form").css('display','none');
	$("#show_new_diagram_form").css('display','none');
	$("#modify_general_info_btn").css('display','none');
});

//show add external requirement form
$(document).on('click', '#show_new_ext_req_form', function() {
	$('#ext_req_form')[0].reset();
	$("#add_ext_req_form").css('display','block');
	
	$("#show_new_req_form").css('display','none');
	$("#show_new_header_form").css('display','none');
	$("#show_new_ext_req_form").css('display','none');
	$("#show_new_diagram_form").css('display','none');
	$("#modify_general_info_btn").css('display','none');
});

//show diagram form
$(document).on('click', '#show_new_diagram_form', function() {
	$('#diagram_form')[0].reset();
	$('#preview').html('');
	$("#add_diagram_form").css('display','block');
	
	$("#show_new_req_form").css('display','none');
	$("#show_new_header_form").css('display','none');
	$("#show_new_ext_req_form").css('display','none');
	$("#show_new_diagram_form").css('display','none');
	$("#modify_general_info_btn").css('display','none');
});

//show subject form
$(document).on('click', '#show_new_subject_form', function() {
	$('#subject_form')[0].reset();
	$("#add_subject_form").css('display','block');
	
	$("#show_new_req_form").css('display','none');
	$("#show_new_header_form").css('display','none');
	$("#show_new_ext_req_form").css('display','none');
	$("#show_new_diagram_form").css('display','none');
	$("#modify_general_info_btn").css('display','none');
});

//cancel general info form
$(document).on('click', '#cancelUpdateGeneralInfo_Btn', function() {
	$("#edit_general_info").css('display','none');
	$("#show_general_info").css('display','block');
	$('#modify_general_info_btn').css('display','block');
	
	$("#show_new_req_form").css('display','block');
	$("#show_new_header_form").css('display','block');
	$("#show_new_ext_req_form").css('display','block');
	$("#show_new_diagram_form").css('display','block');
	$("#modify_general_info_btn").css('display','block');
});

//cancel header form
$(document).on('click', '#cancelHeader_Btn', function() {
	$("#add_header_form").css('display','none');
	
	$("#show_new_req_form").css('display','block');
	$("#show_new_header_form").css('display','block');
	$("#show_new_ext_req_form").css('display','block');
	$("#show_new_diagram_form").css('display','block');
	$("#modify_general_info_btn").css('display','block');
});

//cancel requirement form
$(document).on('click', '#cancelReq_Btn', function() {
	$("#add_req_form").css('display','none');
	
	$("#show_new_req_form").css('display','block');
	$("#show_new_header_form").css('display','block');
	$("#show_new_ext_req_form").css('display','block');
	$("#show_new_diagram_form").css('display','block');
	$("#modify_general_info_btn").css('display','block');
	
});

//cancel ext requirement form
$(document).on('click', '#cancelExtReq_Btn', function() {
	$("#add_ext_req_form").css('display','none');
	
	$("#show_new_req_form").css('display','block');
	$("#show_new_header_form").css('display','block');
	$("#show_new_ext_req_form").css('display','block');
	$("#show_new_diagram_form").css('display','block');
	$("#modify_general_info_btn").css('display','block');
});

//cancel diagram form
$(document).on('click', '#cancelDiagram_Btn', function() {
	$("#add_diagram_form").css('display','none');
	
	$("#show_new_req_form").css('display','block');
	$("#show_new_header_form").css('display','block');
	$("#show_new_ext_req_form").css('display','block');
	$("#show_new_diagram_form").css('display','block');
	$("#modify_general_info_btn").css('display','block');
});

//cancel subject form
$(document).on('click', '#cancelSubject_Btn', function() {
	$("#add_subject_form").css('display','none');
});

//edit requirement details
$(document).on('click', 'div[id^=editReqDetail-]', function() {
	var idArr = $(this).attr('id').split('-');
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();	
	window.location.hash = 'subReq-'+ver_id+"-"+tcg_subject_id+"-"+idArr[1]+"-0-0-0";	
});

//edit Header
$(document).on('click', 'div[id^=editHeader-]', function() {
	var idArr = $(this).attr('id').split('-');
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();	
	
	window.location.hash = 'subReq-'+ver_id+"-"+tcg_subject_id+"-0-0-"+idArr[1]+"-0";	
});

//edit ext requirement details
$(document).on('click', 'div[id^=editExtReqDetail-]', function() {
	var idArr = $(this).attr('id').split('-');
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();	
	window.location.hash = 'subReq-'+ver_id+"-"+tcg_subject_id+"-0-"+idArr[1]+"-0-0";	
});

//edit diagram details
$(document).on('click', 'div[id^=editDiagramDetail-]', function() {
	var idArr = $(this).attr('id').split('-');
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();	
	window.location.hash = 'subReq-'+ver_id+"-"+tcg_subject_id+"-0-0-0-"+idArr[1];
});

//cancel requirement update form
$(document).on('click', '#cancelReqUpdate_Btn', function() {
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();	
	if (window.location.hash == '#subReq-'+ver_id+"-"+tcg_subject_id+"-0-0-0-0") {
		window.location.reload();
	}
	else
		window.location.hash = 'subReq-'+ver_id+"-"+tcg_subject_id+"-0-0-0-0";
});

//cancel external requirement update form
$(document).on('click', '#cancelExtReqUpdate_Btn', function() {
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();	
	var hashArr = window.location.hash.split('-');
	var cancelVal = 'c';
	if (hashArr[4] == 'c') {
		cancelVal = 'n'
	}
	window.location.hash = 'subReq-'+ver_id+"-"+tcg_subject_id+"-0-"+cancelVal+"-0-0";
});

//filter requirements for specific version
$(document).on('click', '#filter_ver_btn', function() {
	var ver_id = $('#ver_filter_option').val();
	var tcg_subject_id = $('#tcg_subject_id').html();	
	window.location.hash = 'subReq-'+ver_id+"-"+tcg_subject_id+"-0-0-0-0";
});

//show external requirement list
$(document).on('click', '#show_ext_req_btn', function() {
	$('#ext_req_list').css('display','table');
	$('#show_ext_req_btn').css('display','none');
	$('#hide_ext_req_btn').css('display','block');
});

//show diagram list
$(document).on('click', '#show_diagram_btn', function() {
	$('#diagram_list').css('display','table');
	$('#show_diagram_btn').css('display','none');
	$('#hide_diagram_btn').css('display','block');
});

//hide external requirement list
$(document).on('click', '#hide_ext_req_btn', function() {
	$('#ext_req_list').css('display','none');
	$('#show_ext_req_btn').css('display','block');
	$('#hide_ext_req_btn').css('display','none');
});

//hide diagram list
$(document).on('click', '#hide_diagram_btn', function() {
	$('#diagram_list').css('display','none');
	$('#show_diagram_btn').css('display','block');
	$('#hide_diagram_btn').css('display','none');
});

//attach external requirement to tech requirement
$(document).on('click', '#attach_ext_req_btn', function() {
	var ext_req_option = "::"
	var display_ext_req_option = '';
	var ext_req_ver = '';
	$('input:checkbox[name=selected_ext_req]:checked').each(function() {
		ext_req_option = ext_req_option + $(this).val() +"::";
		ext_req_ver = $('#ext_req_ver-'+$(this).val()).text();
		display_ext_req_option = display_ext_req_option + $('#extRowSubRefID-'+$(this).val()).text() +" (Ver."+ext_req_ver+"), ";
	});
	display_ext_req_option = display_ext_req_option.substr(0,display_ext_req_option.length-2);
	$('#selected_ext_req_list').text(ext_req_option);
	$('#selected_ext_req_displayName_list').html("<b>Selected:</b> " + escapeHtml(display_ext_req_option));
});



//attach diagram to tech requirement
$(document).on('click', '#attach_diagram_btn', function() {
	var diagram_option = "::"
	var display_diagram_option = '';
	var diagram_ver = '';
	$('input:checkbox[name=selected_diagram]:checked').each(function() {
		diagram_option = diagram_option + $(this).val() +"::";
		diagram_ver = $('#diagram_ver-'+$(this).val()).text();
		display_diagram_option = display_diagram_option + $('#diagramRowSubRefID-'+$(this).val()).text() +" (Ver."+diagram_ver+"), ";
	});
	display_diagram_option = display_diagram_option.substr(0,display_diagram_option.length-2);
	$('#selected_diagrams_list').text(diagram_option);
	$('#selected_diagrams_displayName_list').html("<b>Selected:</b> " + escapeHtml(display_diagram_option));
});

//remove diagrams attached to tech requirement
$(document).on('click', '#remove_diagram_btn', function() {
	$('input:checkbox[name=selected_diagram]').attr('checked',false);
	$('#selected_diagrams_list').text('');
	$('#selected_diagrams_displayName_list').html("<b>Selected:</b> N/A");
});

//remove ext req attached to tech requirement
$(document).on('click', '#remove_ext_req_btn', function() {
	$('input:checkbox[name=selected_ext_req]').attr('checked',false);
	$('#selected_ext_req_list').text('');
	$('#selected_ext_req_displayName_list').html("<b>Selected:</b> N/A");
});

//req form show previous versions
$(document).on('click', '#req_form_showPrev_btn', function() {
	//toggle button
	$('#req_form_showPrev_btn').css('display','none');
	$('#req_form_hidePrev_btn').css('display','block');
	
	//show previous versions
	$('#req_edit_prev_row').css('display','table-row');
});

//diagram form show previous versions
$(document).on('click', '#diagram_form_showPrev_btn', function() {
	//toggle button
	$('#diagram_form_showPrev_btn').css('display','none');
	$('#diagram_form_hidePrev_btn').css('display','block');
	
	//show previous versions
	$('#diagram_edit_prev_row').css('display','table-row');
});

//ext req form show previous versions
$(document).on('click', '#ext_req_form_showPrev_btn', function() {
	//toggle button
	$('#ext_req_form_showPrev_btn').css('display','none');
	$('#ext_req_form_hidePrev_btn').css('display','block');
	
	//show previous versions
	$('#ext_req_edit_prev_row').css('display','table-row');
});

//req form hide previous versions
$(document).on('click', '#req_form_hidePrev_btn', function() {
	//toggle button
	$('#req_form_showPrev_btn').css('display','block');
	$('#req_form_hidePrev_btn').css('display','none');
	
	//show previous versions
	$('#req_edit_prev_row').css('display','none');
});

//diagram form hide previous versions
$(document).on('click', '#diagram_form_hidePrev_btn', function() {
	//toggle button
	$('#diagram_form_showPrev_btn').css('display','block');
	$('#diagram_form_hidePrev_btn').css('display','none');
	
	//show previous versions
	$('#diagram_edit_prev_row').css('display','none');
});

//ext req form hide previous versions
$(document).on('click', '#ext_req_form_hidePrev_btn', function() {
	//toggle button
	$('#ext_req_form_showPrev_btn').css('display','block');
	$('#ext_req_form_hidePrev_btn').css('display','none');
	
	//show previous versions
	$('#ext_req_edit_prev_row').css('display','none');
});

//req list show previous versions
$(document).on('click', 'div[id^=req_list_showPrev_btn-]', function() {
	var oldThis = $(this);
	var idArr = oldThis.attr('id').split('-');
	//toggle button
	$('#req_list_showPrev_btn-'+idArr[1]).css('display','none');
	$('#req_list_hidePrev_btn-'+idArr[1]).css('display','block');
	
	//show previous versions
	$(".subRefID-"+idArr[1]).css('display','table-row');
});

//diagram list show previous versions
$(document).on('click', 'div[id^=diagram_list_showPrev_btn-]', function() {
	var oldThis = $(this);
	var idArr = oldThis.attr('id').split('-');
	//toggle button
	$('#diagram_list_showPrev_btn-'+idArr[1]).css('display','none');
	$('#diagram_list_hidePrev_btn-'+idArr[1]).css('display','block');
	
	//show previous versions
	$(".diagram_subRefID-"+idArr[1]).css('display','table-row');
});

//ext req list show previous versions
$(document).on('click', 'div[id^=ext_req_list_showPrev_btn-]', function() {
	var oldThis = $(this);
	var idArr = oldThis.attr('id').split('-');
	//toggle button
	$('#ext_req_list_showPrev_btn-'+idArr[1]).css('display','none');
	$('#ext_req_list_hidePrev_btn-'+idArr[1]).css('display','block');
	
	//show previous versions
	$(".ext_subRefID-"+idArr[1]).css('display','table-row');
});

//req list hide previous versions
$(document).on('click', 'div[id^=req_list_hidePrev_btn-]', function() {
	var oldThis = $(this);
	var idArr = oldThis.attr('id').split('-');
	//toggle button
	$('#req_list_showPrev_btn-'+idArr[1]).css('display','block');
	$('#req_list_hidePrev_btn-'+idArr[1]).css('display','none');
	
	//show previous versions
	$(".subRefID-"+idArr[1]).css('display','none');
});

//diagram list hide previous versions
$(document).on('click', 'div[id^=diagram_list_hidePrev_btn-]', function() {
	var oldThis = $(this);
	var idArr = oldThis.attr('id').split('-');
	//toggle button
	$('#diagram_list_showPrev_btn-'+idArr[1]).css('display','block');
	$('#diagram_list_hidePrev_btn-'+idArr[1]).css('display','none');
	
	//show previous versions
	$(".diagram_subRefID-"+idArr[1]).css('display','none');
});

//diagram list hide previous versions
$(document).on('click', 'div[id^=ext_req_list_hidePrev_btn-]', function() {
	var oldThis = $(this);
	var idArr = oldThis.attr('id').split('-');
	//toggle button
	$('#ext_req_list_showPrev_btn-'+idArr[1]).css('display','block');
	$('#ext_req_list_hidePrev_btn-'+idArr[1]).css('display','none');
	
	//show previous versions
	$(".ext_subRefID-"+idArr[1]).css('display','none');
});

//general info tab
$(document).on('click', '#general_info_tab', function() {
	//toggle button
	$('#req_tab').attr('class','');
	$('#ext_req_tab').attr('class','');
	$('#diagram_tab').attr('class','');
	$('#general_info_tab').attr('class','selected');

	//toggle lists
	$('#req_list_wrapper').css('display','none');
	$('#ext_req_list_wrapper').css('display','none');
	$('#diagram_list_wrapper').css('display','none');
	$('#general_info_list_wrapper').css('display','block');
});

//req tab
$(document).on('click', '#req_tab', function() {
	//toggle button
	$('#req_tab').attr('class','selected');
	$('#ext_req_tab').attr('class','');
	$('#diagram_tab').attr('class','');
	$('#general_info_tab').attr('class','');

	//toggle lists
	$('#req_list_wrapper').css('display','block');
	$('#ext_req_list_wrapper').css('display','none');
	$('#diagram_list_wrapper').css('display','none');
	$('#general_info_list_wrapper').css('display','none');
});

//ext req tab
$(document).on('click', '#ext_req_tab', function() {
	//toggle button
	$('#req_tab').attr('class','');
	$('#ext_req_tab').attr('class','selected');
	$('#diagram_tab').attr('class','');
	$('#general_info_tab').attr('class','');

	//toggle lists
	$('#req_list_wrapper').css('display','none');
	$('#ext_req_list_wrapper').css('display','block');
	$('#diagram_list_wrapper').css('display','none');
	$('#general_info_list_wrapper').css('display','none');
});

//diagram tab
$(document).on('click', '#diagram_tab', function() {
	//toggle button
	$('#req_tab').attr('class','');
	$('#ext_req_tab').attr('class','');
	$('#diagram_tab').attr('class','selected');
	$('#general_info_tab').attr('class','');

	//toggle lists
	$('#req_list_wrapper').css('display','none');
	$('#ext_req_list_wrapper').css('display','none');
	$('#diagram_list_wrapper').css('display','block');
	$('#general_info_list_wrapper').css('display','none');
});

//export CM to excel
$(document).on('click', '#generateCM_Btn', function() {
	var ver_id = $('#generate_version_option').val();
	var tcg_subject_id = $('#tcg_subject_id').html();
	var brand_id = $('#generate_brand_option').val();
	var device_category_id = $('#generate_category_option').val();
	checkSESSION(0, function() {
		showLoading('none');
		$("#update_status").html("Please wait while we generate the CM for you. It may take a while.");
		$.post('export_cm_to_excel.php', {check: 1, ver_id: ver_id, tcg_subject_id: tcg_subject_id,brand_id: brand_id, device_category_id: device_category_id}, function(filename) {
			filename = (filename || '').trim();
			if (filename == 'No requirement under this scope.') {
				alert(filename);
			}
			else {
				$('#filename_excel').val(filename);
				$('#download_excel').submit();
				$("#download_msg").html("");
			}
			hideLoading();
		});
	});
});

//export Spec to pdf
$(document).on('click', '#generateSpec_Btn', function() {
	var ver_id = $('#generate_version_option').val();
	var tcg_subject_id = $('#tcg_subject_id').html();
	var brand_id = $('#generate_brand_option').val();
	var device_category_id = $('#generate_category_option').val();	
	checkSESSION(0, function() {
		showLoading('none');
		$("#update_status").html("Please wait while we generate the Specification Document for you. It may take a while.");
		$.post('export_spec_to_pdf.php', {check: 1, ver_id: ver_id, tcg_subject_id: tcg_subject_id,brand_id: brand_id, device_category_id: device_category_id}, function(filename) {
			filename = (filename || '').trim();
			if (filename == 'No requirement under this scope.') {
				alert(filename);
			}
			else {
				$('#filename_pdf').val(filename);
				$('#download_pdf').submit();
				$("#download_msg").html("");
			}
			hideLoading();
		});
	});
});

//export Spec package to zip
$(document).on('click', '#generate_spec_package_Btn', function() {
	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();
	var brand_id = $('#all_brand_arr').html();
	var device_category_id = '';	
	checkSESSION(0, function() {
		showLoading('none');
		$("#update_status").html("Please wait while we generate the Specification documents for you. It may take a while.");
		$.post('export_spec_to_pdf.php', {check: 1, ver_id: ver_id, tcg_subject_id: tcg_subject_id,brand_id: brand_id, device_category_id: device_category_id}, function(filename) {
			filename = (filename || '').trim();
			$('#filename_pdf').val(filename);
			$('#download_pdf').submit();
			$("#download_msg").html("");
			hideLoading();
		});
	});
});

//export CM package to zip 
$(document).on('click', '#generate_cm_package_Btn', function() {

	var ver_id = $('#ver_id').html();
	var tcg_subject_id = $('#tcg_subject_id').html();
	var brand_id = $('#all_brand_arr').html();
	//var device_category_id = $('#all_brand_arr').html();	
	var device_category_id = '';	
	checkSESSION(0, function() {
		showLoading('none');	
		$("#update_status").html("Please wait while we generate the CM documents for you. It may take a while.");
		$.post('export_cm_to_excel.php', {check: 1, ver_id: ver_id, tcg_subject_id: tcg_subject_id,brand_id: brand_id, device_category_id: device_category_id}, function(filename) {
			filename = (filename || '').trim();
			$('#filename_excel').val(filename);
			$('#download_excel').submit();
			$("#download_msg").html("");
			hideLoading();
		});
	});
});

//format radio onchange
$(document).on('change', "input[name='format']", function() {
	var format_val = $("input[name='format']:checked").val();
	
	//disable header option if it is not a 'requirement' format
	if (format_val==1) {
		$('#header_option_req_form').prop('disabled',false);
		$('#req_order_index').prop('disabled',false);
	}
	else{
		$('#header_option_req_form').prop('disabled',true);
		$('#req_order_index').prop('disabled',true);
	}
	
	//disable bullet parent id and bullet index if format is not set as bullet
	if (format_val == 1 || format_val == 4) {
		$('#bullet_parent_id').prop('disabled',true);
		$('#bullet_index').prop('disabled',true);
	}
	else {
		$('#bullet_parent_id').prop('disabled',false);
		$('#bullet_index').prop('disabled',false);
	}
});

//update bullet_index list when parent change
$(document).on('change', '#bullet_parent_id', function() {
	var format_val = $("input[name='format']:checked").val();
	var parent_id = $('#bullet_parent_id').val();
	var req_id = $('#req_id').html();
	var tcg_subject = $('#tcg_subject_id').html();
	
	if (parent_id != 0 && (format_val == 3 || format_val==2)) {
		checkSESSION(0, function() {
			//showLoading('none');
			$("#bulletIndexWrapper").html("Generating Index...");
			$("#bulletIndexWrapper").load('get_bullet_index.php', {parent_id: parent_id,req_id: req_id, tcg_subject: tcg_subject}, function() {
				//hideLoading("#bulletIndexWrapper");
			});
		});
	}
});

//update requirement index list when header change
$(document).on('change', '#header_option_req_form', function() {
	var test_area_name = $('#subject_name').html();
	var tcg_subject = $('#tcg_subject_id').html();
	var header_id = $('#header_option_req_form').val();
	var req_id = $('#req_id').html();
	
	checkSESSION(0, function() {
		//showLoading('none');
		$("#reqIndexWrapper").html("Generating Index...");
		$("#reqIndexWrapper").load('get_req_index.php', {header_id: header_id,req_id: req_id, test_area_name: test_area_name, tcg_subject: tcg_subject}, function() {
			//hideLoading("#bulletIndexWrapper");
		});
	});
});

//view ext req in new window
$(document).on('click', 'div[id^=showExt-]', function() {
	var oldThis = $(this);
	var idArr = oldThis.attr('id').split('-');
	
	window.open("show_ext.php?id="+idArr[1],"_blank","toolbar=no, location=no, directories=no, status=no, menubar=no, scrollbars=yes, resizable=no, copyhistory=yes, width=800, height=400");
});

//view diagram in new window
$(document).on('click', 'div[id^=showDia-]', function() {
	var oldThis = $(this);
	var idArr = oldThis.attr('id').split('-');
	
	window.open("show_diagram.php?id="+idArr[1],"_blank","toolbar=no, location=no, directories=no, status=no, menubar=no, scrollbars=yes, resizable=no, copyhistory=yes, width=800, height=400");
});

//change header index when parent choice changes
$(document).on('change', '#header_option_header_form', function() {
	var parent_id = $('#header_option_header_form').val();
	var tcg_subject_id = $('#tcg_subject_id').html();
	checkSESSION(0,function() {
		showLoading('none');	
		$("#header_index_option_wrapper").load('update_header.php', {updateType: 3, tcg_subject: tcg_subject_id, parent_id: parent_id}, function() {
			hideLoading("#internal-wrapper");			
		});
	});	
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