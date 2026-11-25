<?php
	include("configuration.php");

	//start session
	Start_Session();

	if (empty($_SESSION)) {
		$redirectURL = $_SERVER['DOMAIN_URL'];
		header('Location: ' . $redirectURL);
	}
	else {
		CheckSession();
	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<meta name="author" content="Iris Wu (Alexander Guevara's css template)" />
		<title>TRP Online Tool</title>

		<!--configuration.php includes all common links/global values for all pages-->

		<link rel="icon" type="image/ico" href="<?php echo $favicon_link ?>">
		<link rel="stylesheet" type="text/css" href="<?php echo $main_css_link ?>" />
		<link rel="stylesheet" type="text/css" href="/TRP/css/modal.css" />
		<!--****************************************BEGIN = jquery from alex's template*****************************-->
		<script type="text/javascript" src="<?php echo http_site_url(false, false) . "/js/jquery-4.0.0.min.js"; ?>"></script>
		<script type="text/javascript" src="<?php echo http_site_url(false, false) . "/js/custom_jquery.js?v=" . filemtime(__DIR__ . "/js/custom_jquery.js"); ?>"></script>
	</head>
	<body>
		<div id='user_id' style='display: none;'><?php echo $current_user_id; ?></div>
		<div id='page_trans' style='display: none;'><?php echo $_SESSION['page_trans']; ?></div>
		<?php include("./header.php"); ?>
		<div id="container">
			<div id="content">
				<!-- Toolbar section -->
				<div id="toolbar" style="display: none;">
					<h2>
						<a class="purple back" href="#">
							<span id='section_name' class="separator">Validation Projects - Projects Info</span>
						</a>
						<div id='loading_animation'><img src="images/loading4.gif" alt="Wait" /></div>
					</h2>
				</div>
				<!-- End Toolbar section -->
				<div id="internal-wrapper" style="display: none;"></div>
			</div>
			<div class="clear"></div>
			<div style="height: 50px;">
			</div>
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
			<dialog id="scoreCaptureDialog" class="score-capture-dialog" aria-labelledby="scoreCaptureDialogTitle">
				<div class="score-capture-dialog-header">
					<h2 id="scoreCaptureDialogTitle">Score Capture</h2>
					<button type="button" id="scoreCaptureDialogClose" class="score-capture-dialog-close" aria-label="Close">&times;</button>
				</div>
				<div id="scoreCaptureDialogContent" aria-live="polite">Loading&hellip;</div>
			</dialog>
			<div id="footer">
				<div style="float:left;padding:0 5px;height: 30px;vertical-align: middle;line-height: 30px;">TELUS Confidential || TRP Online Tool <span id="footer_app_version"><?php echo htmlspecialchars((string)config_load('site_application_version'), ENT_QUOTES, 'UTF-8'); ?></span> - TELUS &copy; <?php echo date('Y'); ?></div>
			</div>
		</div>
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
	</body>
</html>