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
						As-Built Database <?php echo config_load('site_application_version');?>
					</div>
				</div>
			</div>
			<!--<div class="alert alert-error"><p><?echo html_debug();?></p></span></div>-->
		</footer>

    </main><!--/.fluid-container-->
    <!-- Le javascript
    ================================================== -->
    <!-- Placed at the end of the document so the pages load faster -->
		
		<script src="<?php echo template_get('asbuilt');?>/js/jquery-3.5.1.min.js"></script>
		<script src="<?php echo template_get('asbuilt');?>/js/bootstrap.bundle.min.js"></script>	
    <!--
	<script src="<?php echo template_get('asbuilt');?>/js/bootbox.min.js"></script>
    <script src="<?php echo template_get('asbuilt');?>/js/bootstrap-datepicker.js"></script>	
	<script src="<?php echo EXTERNAL_JS_SERVER_URL;?>/jquery/jquery-1.11.1.min.js"></script>
	-->
		<?php	template_javascript_get();?>		
		<script>
		
	</script>	
  </body>
</html>