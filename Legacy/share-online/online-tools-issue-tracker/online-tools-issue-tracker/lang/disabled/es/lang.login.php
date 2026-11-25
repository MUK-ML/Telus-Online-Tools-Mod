<?
/**
* @ignore
* $Id: lang.login.php 170 2010-07-20 20:43:08Z x124246 $
* Login language file
*
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @package 		Issues Tracker
* @subpackage 	Language (es::Spanish)
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );

$lang['page_name'] = "Login";
$lang['login_get_info'] = "Ingrese su Información";
$lang['login_username'] = "Usuario";
$lang['login_password'] = "Contraseña";
$lang['login_project'] = "Proyecto";
$lang['login_information'] = "Para ingresar user su nombre de usuario o su númeto T/X. El formato del nombre de usuario es la primera letra de su nombre y su apellido completo.E.g. <b>jdoe</b> para John Doe.<br /><br />Si no posee una cuenta, por favor contacte al administrador<br />Para una mejor experiencia se recomienda el uso de Firefox o Internet Explorer 6+.<br />Debe habilitar el uso de Javascript en su explorador.";
$lang['login_information_mobile'] = "Para ingresar user su nombre de usuario o su númeto T/X. El formato del nombre de usuario es la primera letra de su nombre y su apellido completo.E.g. <b>jdoe</b> para John Doe.<br /><br />Si no posee una cuenta, por favor contacte al administrador.";
$lang['login_validating'] = "Validando Usuario y Contraseña, por favor espere.";
$lang['login_select_project'] = 'Seleccionar Proyecto';
$lang['login_contact_admin'] = '[ Contactar al Administrador ]';
$lang['login_window_main_title'] = 'Login';
$lang['login_session_terminate'] = '* La sesión será eliminada automáticamente en 120 minutos de inactivadad.';
$lang['login_forgot_password'] = '¿Olvidó su contraseña?';
/*Messages*/
$lang['login_message_password_sent'] = "Su nueva contraseña ha sido enviada a su cuenta de correo.";
$lang['login_message_reset_password'] = 'Solicitar nueva contraseña';
$lang['login_message_password_reset'] = 'Su contraseña ha sido restaurada. Ingrese al sistema con la nueva contraseña.';
// Errors
$lang['login_error_username'] = 'Por favor ingrese su Nombre de Usuario';
$lang['login_error_password'] = 'Por favor ingrese su Contraseña';
$lang['login_error_username_doesnt_exists'] = 'El Usuario/Contranse que introdujo es incorrecto.';
$lang['login_error_password_mismatch'] = 'El Usuario/Contranse que introdujo es incorrecto.';
$lang['login_error_password_mismatch_attempts'] = 'El Usuario/Contranse que introdujo es incorrecto. Tiene %s oportunidades disponibles.';
$lang['login_error_username_disabled'] = 'Su cuenta está desactivada, póngase en contacto con el Administrador.';
$lang['login_error_project'] = 'Seleccione un proyecto de la lista';
$lang['login_error_could_not_recover'] = 'Su contraseña no pudo ser recuperada.';
$lang['login_error_user_disabled'] = 'Su cuenta está desactivada, póngase en contacto con el Administrador.';
$lang['login_error_hash_no_exists'] = 'El identificador no existe o ha expirado,por favor solicite una nueva contraseña o contacte al Administrador.';
$lang['login_error_password_no_updated'] = 'Su contraseña no pudo ser restaurada, intente de nuevo y si el problema persiste contacte al Administrador.';
$lang['login_error_password_outdated'] = "Tu contraseña necesita ser actualizada, tiene más de %s días sin que haya sido cambiada. Haga clic en OK para actualizar su contraseña.\nLa última actualización se realizó el: %s";
$lang['login_terms_and_conditions'] = "Ingresando al sistema, acepto los %s de uso de esta página web.";
$lang['login_terms_and_conditions_read'] = "Términos y Condiciones";
?>
