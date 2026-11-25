<?php
global $message, $hiddens;
template_load( 'header' );
template_load( 'navigation' );
?>
<div id="content">
<!-- Toolbar section -->
<div id="toolbar">
	<div class="button">
		<h2>
			<a class="purple back" href="<?php echo http_get_link('administration', array('do'=>'main'));?>">
				<span class="separator">Administration</span>
			</a>
			Update Application Version
	</div>
</div>
<!-- End Toolbar section -->
<div id="internal-wrapper">
	<?php if($message){ ?>
		<div class="error"><?php echo $message;?></div>
		<div class="clear"></div>
	<?php }?>
	<div id="form-wrapper">
		<form name="myform" id="myform" action="index.php" method="post" autocomplete="off">
		<?php echo html_input_hiddens($hiddens);?>
		<input type="hidden" name="token" value="<?php echo create_csrf_token();?>" />
		<div id="tab"><span>Application Version</span></div>
		<fieldset class="regular">
			<p>
				<label for="site_application_version">Current Version</label><br />
				<input class="medium" type="text" disabled value="<?php echo htmlspecialchars((string)config_load('site_application_version'), ENT_QUOTES, 'UTF-8');?>" />
			</p>
			<p>
				<label for="site_application_version">New Version<em>*</em></label><br />
				<input class="medium required" type="text" name="site_application_version" id="site_application_version"
					placeholder="e.g. v1.2.3"
					pattern="^v?\d+\.\d+\.\d+.*$"
					maxlength="30"
					alt="Please enter a version number" />
			</p>
			<p>
				<div class="button">
					<span class="ds"><span class="lsbb">
						<input type="submit" class="lsb" value="Save Version" />
					</span></span>
					<span class="ds"><span class="lsbb">
						<a class="lsb" href="<?php echo http_get_link('administration', array('do'=>'main'));?>">Cancel</a>
					</span></span>
				</div>
			</p>
		</fieldset>
		</form>
	</div>
</div>
</div>
<?php template_load( 'footer' ); ?>
