<?php
/**
* @version $Id: template.index.php 3 2011-08-19 20:30:21Z x124246 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
*/
template_load( 'header' );
?>
<?php template_load( 'navigation' ); ?>
<!-- STARTS CONTENT -->
<div id="content" style="">
<div id="internal-wrapper">
	
</div>
</div>
<!-- ENDS CONTENT -->
<?php
template_load( 'footer' );
?>
<script type="text/javascript">
(function($) {
	$(document).ready(function() {
		/* Showing details */
		$(".slide").click(function ( e ) {
			$(this).next().toggle();
		});		
	});
})(jQuery);
</script>