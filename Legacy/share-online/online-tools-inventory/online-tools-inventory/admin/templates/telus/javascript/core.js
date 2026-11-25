window.addEvent('domready', function() {
	/* Enable disable buttons */
	function toggle_buttons( _action ){
		Array.each(['button-delete', 'button-disable','button-edit-batch'], function(button, index){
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
	/* Message layout functions */
	if( $defined( $('error-message') ) ){
		$('error-close').addEvent('click', function() {
			$(this).getParent('div').dispose();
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
				el.fireEvent("click");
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
				el.getParent('tr').getChildren('td').toggleClass('highlight');
			});	
		});
	}
	/* Starts jQeury Functions */	
	(function($) {
		$(document).ready(function(){
			$("ul.subnav").parent().append("<span></span>"); //Only shows drop down trigger when js is enabled (Adds empty span tag after ul.subnav*)
			$("ul.topnav li span").click(function() { //When trigger is clicked...
				//Following events are applied to the subnav itself (moving subnav up and down)
				$(this).parent().find("ul.subnav").slideDown('fast').show(); //Drop down the subnav on click
				$(this).parent().hover(function() {
				}, function(){
					$(this).parent().find("ul.subnav").slideUp('slow'); //When the mouse hovers out of the subnav, move it back up
				});
				//Following events are applied to the trigger (Hover events for the trigger)
				}).hover(function() {
					$(this).addClass("subhover"); //On hover over, add class "subhover"
				}, function(){	//On Hover Out
					$(this).removeClass("subhover"); //On hover out, remove class "subhover"
			});
		});
		/*Default text*/		
		$(".default").focus(function(srcc){
			if ($(this).val() == $(this)[0].title){
				$(this).removeClass("default-active");
				$(this).val("");
			}
		});
		$(".default").blur(function() {
			if ($(this).val() == ""){
				$(this).addClass("default-active");
				$(this).val($(this)[0].title);
			}
		});
	})(jQuery);
	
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