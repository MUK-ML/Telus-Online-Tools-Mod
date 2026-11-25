<?
/**
* @ignore
* $Id: lang.users.php 137 2009-12-09 20:23:45Z x124246 $
* Users language file
*
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @package 		IssuesTracker
* @subpackage 	Language
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**/
$lang['users_add_new'] = 'Agregar Nuevo Usuario';
$lang['users_username'] = 'Nombre de Usuario';
$lang['users_firstname'] = 'Nombre';
$lang['users_lastname'] = 'Apellido';
$lang['users_fullname'] = 'Nombre Completo';
$lang['users_tooltip_delete_title'] = 'Eliminar';
$lang['users_title_add'] = 'Agregar Usuario';
$lang['users_title_modify'] = 'Modificar Usuario ';
$lang['users_tab_basic_information'] = 'Información del Usuario';
$lang['users_tab_projects'] = 'Proyectos';
$lang['users_select_group'] = 'Seleccione un Grupo';
$lang['users_ldap_id'] 	= 'LDAP ID';
$lang['users_group_id'] = 'Grupo';
$lang['users_email'] 	= 'Correo Electrónico';
$lang['users_project'] 	= 'Proyectos';
$lang['users_window_main_title'] = 'Usuarios';
$lang['issues_new_password'] = 'Nueva Contraseña';
$lang['issues_new_conf_password'] = 'Confirmar Contraseña';
$lang['issues_password_information'] = 'Información de Seguridad';
$lang['issues_basic_information'] = 'Información General';
$lang['issues_new_password_info'] = 'La contraseña debe tener al menos 6 caracteres con letras y números';
$lang['users_total_issues'] = 'Defectos creados';
$lang['users_users_list_nav'] = 'Lista de Usuarios';
$lang['users_attempts'] = 'Intentos de Ingreso';
$lang['users_enabled'] = 'Habilitado';
/* Messages */
$lang['users_message_delete'] = 'eliminar usuario';
$lang['users_message_saved'] = 'Usuario %s %s (%s) ha sido creado';
$lang['users_message_modified'] = 'Usuario %s %s (%s) ha sido modificado';
$lang['users_message_deleted'] = 'Usuario %s ha sido eliminado';
$lang['users_message_edit'] = 'Modificar Usuario ';
$lang['users_email_account_created'] = 'Su cuenta ha sido creada';
/* Errors */
$lang['users_error_username'] = 'El campo Nombre de Usuario está vacío';
$lang['users_error_ldap_id'] = 'El campo LDAP está vacío';
$lang['users_error_group_id'] = 'Seleccione un grupo de la lista';
$lang['users_error_firstname'] = 'El campo Nombre está vacío';
$lang['users_error_lastname'] = 'El campo Apellido está vacío';
$lang['users_error_email'] = 'El campo Correo Electrónico está vacío';
$lang['users_error_email_format'] = 'El formato del Correo Electrónico no es correcto.';
$lang['users_message_deleted'] = 'El Usuario %s ha sido borrado del sistema.';
$lang['users_error_admin_delete'] = 'El Administrador no puede ser eliminado del sistema.';
$lang['users_error_username_exists'] = 'El nombre de usuario ingresado ya existe.';
$lang['users_error_email_exists'] = 'El Correo Electrónico ingresado ya existe.';
$lang['users_error_ldap_id_exists'] = 'EL LDAP ID ingresado ya existe.';
$lang['users_error_related_issues'] = 'El Usuario que trata de eliminar tiene defectos asociados, no puede ser eliminado.';
$lang['issues_error_all_passwords'] = 'Todos los campos relacionados a la contraseña deben tener información.';
$lang['issues_error_password_mismatch'] = 'La nueva contraseña y la confirmación no coinciden.';
$lang['users_error_password'] = 'El campo Nueva Contraseña está vacío';
$lang['users_error_password_confirmation'] = 'El campo Confirmar Contraseña está vacío';
?>