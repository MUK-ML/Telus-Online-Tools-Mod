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
/**/
function setAuthenticationHeader(xhr, _u_name, _u_pwd, _api_key) {
	//xhr.setRequestHeader( 'X_TELUS_USERNAME', _u_name );
	//xhr.setRequestHeader( 'X_TELUS_PASSWORD', _u_pwd );
	xhr.setRequestHeader( 'API_KEY', _api_key );
}