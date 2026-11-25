<?php
/**
* @version $Id: template.login.php 40 2012-11-13 16:16:37Z t864604 $
* @package Project Charter
* @subpackage	Templates
* @author	Alexander Guevara
*/
template_javascript_load( array( _JS_FILE_FIELD_LABEL ) );
template_load( 'header' );
?>
<div id="content" style="">
<div id="internal-wrapper-centered">
	<h1><?php echo string_get_word('login_welcome_message');?></h1>
	<div id="form-wrapper">
		<?php  if($message){ ?>
			<div class="error"><?php echo $message;?></div>
		<?php }?>
		<form name="myform" id="myform" action="index.php" method="post" autocomplete="off" />
		<?php echo html_input_hiddens($hiddens);?>
		<div id="tab"><span><?php echo string_get_word('Login');?></span></div>
		<fieldset>
			<br class="clear" />
			<!--<legend><?php echo string_get_word('Login');?></legend>-->
			<p>
				<label for="username"><?php echo string_get_word('Username');?></label><br />
				<input class="required required-recover" type="text" name="username" value="<?php echo http_get_var('username');?>" id="username" alt="<?php echo string_get_word('Type your Username');?>" />
			</p>
			<p>
				<label for="passwd"><?php echo string_get_word('Password');?></label><br />
				<input class="required" type="password" name="passwd" value="" id="passwd" alt="<?php echo string_get_word('Type your Password');?>" />
				<span class="info" style="">
					<?php echo html_add_href(string_get_word('login_recover_password'),system_add_link( 'login','recover',http_set_query_string( array(_Q_VAR_AJAX=>'1') ) ),'','recover');?>
					<span id="spinner" class="spinner hide">&nbsp;</span>
				</span>
			</p>
			<div class="button">
			<span class="ds">
				<span class="lsbb">					
					<input class="lsb" id="submit" type="submit" value="<?php echo string_get_word('login_button');?>" />
				</span>
			</span>
			</div>			
			<br class="clear" />
			<br class="clear" />
			<div style="width:350px;float:right;position:absolute;top:7px;right:0px;height:180px;">
				<h4><span style="padding:0 0 0 17px;"><?php echo string_get_word('Your account gives you access to');?></span></h4>
				<p class="access hide" id="app_dit"><img style="padding:0 3px 0 0;" alt="<?php echo string_get_word('Device Realization Issues Tracker');?>" src="<?echo html_get_template_image('icons/device.png');?>" /><?php echo string_get_word('Device Realization Issues Tracker');?></p>
				<p class="access hide" id="app_ait"><img style="padding:0 3px 0 0;" alt="<?php echo string_get_word('App Realization Issues Tracker');?>" src="<?echo html_get_template_image('icons/application.png');?>" /><?php echo string_get_word('App Realization Issues Tracker');?></p>
				<p class="access hide" id="app_sit"><img style="padding:0 3px 0 0;" alt="<?php echo string_get_word('SIM Realization Issues Tracker');?>" src="<?echo html_get_template_image('icons/sim.png');?>" width="16" height="16" /><?php echo string_get_word('SIM Realization Issues Tracker');?></p>
				<p class="access hide" id="app_pc"><img style="padding:0 3px 0 0;" alt="<?php echo string_get_word('Online Project Charter');?>" src="<?echo html_get_template_image('icons/projects.png');?>" width="16" height="16" /><?php echo string_get_word('Online Project Charter');?></p>
				<p class="access hide" id="app_ab"><img style="padding:0 3px 0 0;" alt="<?php echo string_get_word('As Built Database');?>" src="<?echo html_get_template_image('icons/asbuilt.png');?>" width="16" height="16" /><?php echo string_get_word('As Built Database');?></p>
			</div>
		</fieldset>		
		<div id="options">
			<input id="remember" name="remember" class="" type="checkbox" <?php echo ( (http_get_var('remember')==='on'||http_get_cookie('remember','cookie_name_public'))?'checked':'' );?>/>
			<label class="pointer" for="remember"><?echo string_get_word('login_remember_user');?></label>	
		</div>
		</form>
		<div><hr class="clear"/></div>
		<div id="information">
			<p align="justify">
				<?php echo sprintf(string_get_word('login_welcome_text'),config_load('site_application_name'),config_load('admin_email'),config_load('admin_name'));?>
			</p>
		</div>	
	</div>		
</div>		
</div>
<?php
template_load( 'footer' );
?>
<script type="text/javascript">
$(document).ready(function(){
	/**/
	$("label").inFieldLabels();
	/**
	* Check username permission... 
	*/
	$('#username').blur(function( e ) {
		/*Hide all access icons*/
		$('.access').addClass('hide');
		/*Get user access based on typed username*/
		 $.ajax({
					url: "<?php echo http_get_link( 'webservice', array('users'), '', 'permalink' );?>/" + $('#username').val(),
					type: 'GET',
					dataType: 'json',
					success: function( data ) { 
						$.each(data, function(i,item){
							var pref = jQuery.parseJSON(item.preferences);
							if( pref.access === undefined )
							{
								
							}else{					
								if( pref.access.dit ) $('#app_dit').removeClass('hide');
								if( pref.access.ait ) $('#app_ait').removeClass('hide');
								if( pref.access.sit ) $('#app_sit').removeClass('hide');
								if( pref.access.ab ) $('#app_ab').removeClass('hide');
								if( pref.access.pc ) $('#app_pc').removeClass('hide');				
							}
						});
					},
					error: function() {  },  
					statusCode: {
						401: function() {
							alert("Could not authenticate, please check your API Key.");
						}
					},
					beforeSend: setHeader
			});
	});
	function setHeader(xhr) {
			xhr.setRequestHeader('X_API_KEY', '<?echo config_load('ws_api_key');?>');
	}
	
	/* If we have an username, set the cursor in the pass field */
	if( $('#username').val() != '' ){		
		$('#passwd').focus();
		$('#username').blur();
	}else{
		$('#username').focus();
	}
	/* Recovering your password */
	$('#recover').click(function( e ) {
		var _error = false;
		e.preventDefault();
		/*Each required field*/
		$("input.required-recover").each(function (i,obj) {
			if( $(this).val() == '' ){						
				AlertMessage( $(this).attr('alt') );
				$(this).focus();
				_error = true;
			}						
		});
		if( _error ) return false;
		var _u_name = $('#username').val();				
		var _s_ajax = true;
		/* All good, continue with submission*/
		//$('#spinner').toggleClass('hide');
		$.post( 'index.php',{ 'module':'login','do':'recover','username':_u_name,'ajax':_s_ajax } , 
			function( data ){
				AlertMessage(data.message);
				/*Hide spinner*/
				//$('#spinner').toggleClass('hide');
			}, "json"
		)				
	});
});
</script>