window.addEvent('domready', function() {	
	/* Message layout functions */
	if( $defined( $('error-message') ) ){
		$('error-close').addEvent('click', function() {
			$(this).getParent('div').dispose();
		});
	}
	/* Enable disable buttons */
	function toggle_buttons( _action ){
		Array.each(['button-delete', 'button-disable'], function(button, index){
			if( _action == 'remove' ){
				$$('.'+button).each(function(el) {
					el.removeClass('disabled');
				});
			}else	{
				$$('.'+button).each(function(el) {
					el.addClass('disabled');
				});
			}
		});
	}
	/* Select all checkboxes */
	if( $defined( $('sel-all-trigger') ) ){
		$('sel-all-trigger').addEvent('click',function(){
			_selection = 0;
			do_check = $(this).checked;
			$$('.sel-all').each(function(el) {
				el.checked = do_check;
				if ( el.checked ) _selection++; 
			});
			if( _selection>0 ){
				toggle_buttons('remove');
			}else{
				toggle_buttons('add');
			}
		});	
		/**/
		$$('.sel-all').each(function(el) {			
			el.addEvent('click',function(){
				_selection = 0;
				$$('.sel-all').each(function(el) { 
					if ( el.checked ) _selection++; 
				});
				if( _selection>0 ){
					toggle_buttons('remove');
				}else{
					toggle_buttons('add');
				}
			});	
		});
	}
});
/* Alert */
function AlertMessage( msg ){
	alert(msg);
	return true;
}
/**/
function RandomString( chars ){
	var password = "";	
	var ascii = [[48, 57],[64,90],[97,122]];	
	for ( var i = 0; i < chars; i++){
		var floor = Math.floor(Math.random() * ascii.length);
		password += String.fromCharCode(Math.floor(Math.random() * (ascii[floor][1] - ascii[floor][0])) + ascii[floor][0]);
	}	
	return password;
}