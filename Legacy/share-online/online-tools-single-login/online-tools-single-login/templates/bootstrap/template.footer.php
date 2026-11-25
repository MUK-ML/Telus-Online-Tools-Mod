<?php
/**
* @version $Id: template.footer.php 40 2012-11-13 16:16:37Z t864604 $
* @package 
* @subpackage	Templates
*/
?>
      <hr>
      <footer>
        <p class="float-end">&copy; TELUS <?php echo date('Y');?></p>
				<p><?php echo config_load('site_application_name');?> <?php echo config_load('site_application_version');?></p>
				<!--<div class="alert alert-error"><p><?php //echo html_debug();?></p></span></div>-->
      </footer>
    </div><!--/.fluid-container-->

    <!-- Shared modal used to replace bootbox alert/confirm dialogs -->
    <div class="modal fade" id="appModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="appModalTitle"></h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body" id="appModalBody"></div>
          <div class="modal-footer" id="appModalFooter"></div>
        </div>
      </div>
    </div>

    <!-- Le javascript
    ================================================== -->
    <!-- Placed at the end of the document so the pages load faster -->
    <script<?php echo app_script_nonce_attribute();?> src="<?php echo http_site_url();?>/js_apis/jquery/jquery-4.0.0.min.js"></script>
    <script<?php echo app_script_nonce_attribute();?> src="<?php echo template_get();?>/js/bs5/bootstrap.bundle.min.js"></script>
    <script<?php echo app_script_nonce_attribute();?>>
		/**
		* Bootstrap 5 modal helpers, replacing bootbox.alert()/.confirm()/.dialog()
		*/
		function appModalAlert(message, onClose) {
			var modalEl = document.getElementById('appModal');
			var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
			$('#appModalTitle').text('');
			$('#appModalBody').html(message);
			$('#appModalFooter').html('<button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>');
			if (onClose) {
				$(modalEl).one('hidden.bs.modal', onClose);
			}
			modal.show();
		}

		function appModalConfirm(message, onConfirm, options) {
			options = options || {};
			var modalEl = document.getElementById('appModal');
			var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
			$('#appModalTitle').text(options.title || '');
			$('#appModalBody').html(message);
			$('#appModalFooter').html(
        '<button type="button" class="btn btn-neutral" data-bs-dismiss="modal">' + (options.cancelLabel || 'Cancel') + '</button>' +
				'<button type="button" class="btn ' + (options.confirmClass || 'btn-primary') + '" id="appModalConfirmBtn">' + (options.confirmLabel || 'OK') + '</button>'
			);
			$('#appModalConfirmBtn').one('click', function () {
				modal.hide();
				if (onConfirm) { onConfirm(); }
			});
			modal.show();
		}
  </script>
  <script<?php echo app_script_nonce_attribute();?>>
    $(function () {
      var isSessionValid = <?php echo $Session->valid ? 'true' : 'false'; ?>;
      if (!isSessionValid) {
        return;
      }

      var heartbeatIntervalMs = 240000;

      function sendHeartbeat() {
        if (document.hidden) {
          return;
        }

        $.ajax({
          url: 'keepalive.php',
          type: 'GET',
          cache: false
        });
      }

      setInterval(sendHeartbeat, heartbeatIntervalMs);
    });
  </script>	
  </body>
</html>