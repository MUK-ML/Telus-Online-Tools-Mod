<?php
/**
* @version $Id: template.footer.php 443 2021-10-07 19:17:51Z x119808 $
* @package 
* @subpackage	Templates
*/
?>
      <hr>
      <footer>
        <p class="pull-right">&copy; TELUS Confidential <?php echo date('Y');?></p>
				<p><?php echo config_load('site_application_name');?> <?php echo config_load('site_application_version');?></p>
				<!--<div class="alert alert-error"><p><?php echo html_debug();?></p></span></div>-->
      </footer>
    </div><!--/.fluid-container-->
    <!-- Le javascript
    ================================================== -->
    <!-- Placed at the end of the document so the pages load faster -->
		<script src="<?php echo EXTERNAL_JS_SERVER_URL;?>/jquery/jquery-1.7.2.min.js"></script>
		<script src="<?php echo template_get();?>/js/jquery.tools.min.js"></script>
    <script src="<?php echo template_get();?>/js/bootstrap.min.js"></script>		
    <script src="<?php echo template_get();?>/js/bootbox.min.js"></script>
    <script src="<?php echo template_get();?>/js/bootstrap-datepicker.js"></script>	
	<script src="<?php echo template_get();?>/js/jquery.form.js?svn=421"></script>	
	<script src="<?php echo template_get();?>/js/jquery-ui.min.autocomplete.js"></script>
	<?php	template_javascript_get();?>		
		<script>
		/*
			$(function () {
        function find_container(input) {
            return input.parent().parent();
        }
        function remove_validation_markup(input) {
            var cont = find_container(input);
            cont.removeClass('error success warning');
            $('.help-inline.error, .help-inline.success, .help-inline.warning',
                cont).remove();
        }
        function add_validation_markup(input, cls, caption) {
            var cont = find_container(input);
            cont.addClass(cls);
            input.addClass(cls);
                
            if (caption) {
                var msg = $('<span class="help-inline"/>');
                msg.addClass(cls);
                msg.text(caption);
                input.after(msg);
            }       
        }
        function remove_all_validation_markup(form) {
            $('.help-inline.error, .help-inline.success, .help-inline.warning',
                form).remove(); 
            $('.error, .success, .warning', form)
                .removeClass('error success warning');
        }               
        $('form').each(function () {
            var form = $(this);                    
            form
							.validator({
							})
							.bind('reset.validator', function () {
									remove_all_validation_markup(form);
							})
							.bind('onSuccess', function (e, ok) {
									$.each(ok, function() {
											var input = $(this);
											remove_validation_markup(input);
											// uncomment next line to highlight successfully
											// validated fields in green
											//add_validation_markup(input, 'success');
									}); 
							})
							.bind('onFail', function (e, errors) {
									$.each(errors, function() {
											var err = this;
											var input = $(err.input);
											remove_validation_markup(input);
											add_validation_markup(input, 'error',
													err.messages.join(' '));
									});
									return false;
							});
        });
    });
		*/
	</script>
  </body>
</html>