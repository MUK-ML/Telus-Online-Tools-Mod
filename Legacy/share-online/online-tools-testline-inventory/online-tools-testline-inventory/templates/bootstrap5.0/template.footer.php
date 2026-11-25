<?php
/**
* @version $Id: template.footer.php 40 2012-11-13 16:16:37Z t864604 $
* @package 
* @subpackage	Templates
*/
?>

		<footer class="footer">
			<div class="container-fluid border-top">
				<div class="row">
					<div class="col-sm">
						&copy; TELUS Confidential <?php echo date('Y');?>
					</div>
					<div class="col-sm text-end">
						<?php echo (string)config_load('site_application_name');?> <?php echo (string)config_load('site_application_version');?>
					</div>
				</div>
			</div>
			<!--<div class="alert alert-error"><p><?php echo html_debug();?></p></span></div>-->
		</footer>

    </main><!--/.fluid-container-->
    <!-- Le javascript
    ================================================== -->
    <!-- Placed at the end of the document so the pages load faster -->
		
		<script src="<?php echo template_get();?>/js/jquery-4.0.0.min.js"></script>
		<script>
			// jQuery 4.0 removed several utilities — restore them for legacy plugins (e.g. bootstrap-datepicker)
			if (typeof $.isArray === 'undefined') { $.isArray = Array.isArray; }
			if (typeof $.isFunction === 'undefined') { $.isFunction = function(obj) { return typeof obj === 'function'; }; }
		</script>
		<script src="<?php echo template_get();?>/js/bootstrap.bundle.min.js"></script>	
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