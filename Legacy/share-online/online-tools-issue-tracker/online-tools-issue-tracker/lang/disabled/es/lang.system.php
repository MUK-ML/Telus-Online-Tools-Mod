<?php
/**
* @ignore
* $Id: lang.system.php 160 2010-04-30 13:00:56Z x124246 $
* System language file
*
* @author Alexander Guevara (Alexander.Guevara@telus.com)
* @package IssuesTracker
* @subpackage Language
* @copyright Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/* Menu */
$lang['system_menu_view_issues'] = "Defectos";
$lang['system_menu_issues'] = "Agregar";
$lang['system_menu_account'] = "Mi Cuenta";
$lang['system_menu_users'] = "Usuarios";
$lang['system_menu_groups'] = "Grupos";
$lang['system_menu_export'] = 'Exportar';
$lang['system_menu_search'] = 'Buscar';
$lang['system_menu_index'] = 'Defectos';
$lang['system_menu_login'] = 'Pagina Inicial';
$lang['system_menu_project'] = 'Proyectos';
$lang['system_menu_attach'] = 'Archivos Adjuntos';
$lang['system_menu_import'] = 'Importar';
$lang['system_menu_admin'] = 'Administración';
$lang['system_menu_reports'] = 'Reportes';
$lang['system_menu_logout'] = 'Salir';
$lang['system_menu_help'] = 'Ayuda';
$lang['system_menu_feedback'] = 'Sugerencias';
$lang['system_menu_fields'] = 'Campos Disponibles';
$lang['system_menu_notifications'] = 'Notificaciones';
$lang['system_menu_tip'] = 'TIP Documents';
/**/
$lang['system_search'] = "Buscar";
$lang['system_do_search'] = "Búsqueda Rápida";
$lang['system_logout'] = 'La sesión ha finalizado.';
$lang['system_yes'] = 'Si';
$lang['system_no'] = 'No';
$lang['system_select'] = 'Seleccionar';
$lang['system_module_name'] = 'Módulo';
$lang['system_field'] = 'Campo';
$lang['system_field_order'] = 'Orden';
$lang['system_field_width'] = 'Ancho';
$lang['system_group_name'] = 'Nombre de Grupo';
$lang['system_welcome_message'] = 'Hola <b>%s</b> [Grupo %s]';
$lang['system_edit'] = 'Editar';
$lang['system_delete'] = 'Eliminar';
$lang['system_select_unselect_all'] = 'Marcar/Desmarcar';
$lang['system_total_records'] = ' Registros |';
$lang['system_pagination_go_to'] = 'Ir a Página: ';
$lang['system_pagination_last_page'] = 'Ultima página';
$lang['system_pagination_first_page'] = 'Primera página';
$lang['system_button_save'] = 'Guardar';
$lang['system_button_login'] = 'Iniciar';
$lang['system_last_activity'] = 'Ultima actividad';
$lang['system_total'] = 'Total';
$lang['system_total_issues'] = 'Defectos Totales';
$lang['system_view_detail'] = 'Ver detalle';
$lang['system_refresh'] = 'Actualizar';
$lang['system_all_projects'] = 'Todos los proyectos';
$lang['system_remove_file'] = 'Eliminar';
$lang['system_button_export'] = 'Exportar';
$lang['system_button_export_save'] = 'Exportar & Guardar';
$lang['system_click_here'] = 'Aquí';
/* Errors */
$lang['system_error_numeric'] = 'Por favor ingrese un valor numérico.';
$lang['system_error_freemask'] = 'Por favor ingrese un valor válido.';
$lang['system_js_error_minlenght'] = 'Ingrese al menos %s caracteres.';
$lang['system_js_error_prepend'] = 'El campo %s no puede quedar vacío.';
$lang['system_session_timeout'] = "Su sesión ha caducado. Ingrese de nuevo.";
$lang['system_error_ldap_connect'] = 'No hay comunicación con el Servidor LDAP.';
$lang['system_error_ldap_username'] = 'El Login con LDAP ha fallado, Usuario o Contraseña inválida.';
$lang['system_error_unspecified'] = 'Un error no identificado ha ocurrido, contacte al Administrador.';
$lang['system_error_update_password'] = "Su contraseña ha caducado, por favor ingrese una nueva.";
/* Audit (Always in English) */
$lang['system_audit_view_issues'] = 'View Issues';
$lang['system_audit_account_updated'] = 'Profile/Account information updated';
$lang['system_audit_groups_updated'] = 'Group created/updated';
$lang['system_audit_groups_deleted'] = 'Group deleted';
$lang['system_audit_users_updated'] = 'User created/updated';
$lang['system_audit_users_deleted'] = 'User deleted';
$lang['system_audit_issues_saved'] = 'Issue created/updated';
$lang['system_audit_issues_index_info'] = 'Issue index information updated';
$lang['system_audit_issues_deleted'] = 'Issue mark as deleted';
$lang['system_audit_issues_file_uploaded'] = 'Issue Attachment uploaded';
$lang['system_audit_issues_file_moved'] = 'Issue attachment moved';
$lang['system_audit_attachment_downloaded'] = 'Attachment downloaded';
$lang['system_audit_attachment_deleted'] = 'Attachment deleted';
$lang['system_audit_project_updated'] = 'Project created/updated';
$lang['system_audit_project_deleted'] = 'Project deleted';
$lang['system_audit_login_done'] = 'User logged in';
$lang['system_audit_export_done'] = 'Excel file exported';
$lang['system_audit_login_pass_recover'] = 'Password Recover';
$lang['system_audit_password_updated'] = 'Password Restored';
$lang['system_audit_administration_record_deleted'] = 'Record deleted from administration page';
$lang['system_audit_administration_pass_activated'] = 'Password activated by Administrator';
$lang['system_audit_notifications_retrieved'] = 'Notifications retrieved';
$lang['system_audit_administration_message_broadcasted'] = 'Broadcast message sent';
$lang['system_audit_import_business_preview'] = 'TELUS Impact Description previewed';
$lang['system_audit_import_business'] = 'TELUS Impact Description imported to database';
$lang['system_audit_administration_table_shown'] = 'Administration system table requested';
$lang['system_audit_administration_table_saved'] = 'Administration system table saved';
$lang['system_audit_administration_table_record_deleted'] = 'Administration system table deleted';
$lang['system_audit_view_reports'] = 'Viewing Reports screen';
$lang['system_audit_graphic_requested'] = 'Graphic requested for reports';
$lang['system_audit_account_profile_deleted'] = 'Profile was deleted';
$lang['system_audit_fields_updated'] = 'Field List updated';
$lang['system_audit_administration_message_email'] = 'Test email sent';
$lang['system_audit_pdf_downloaded'] = 'PDF File downloaded';
$lang['system_audit_fields_profiles_created'] = 'System profile created';
$lang['system_audit_fields_profile_deleted'] = 'System profile deleted';
$lang['system_audit_administration_audit_view'] = 'View Audit';
$lang['system_audit_export_no_issue'] = 'Issue does not exist';
$lang['system_audit_account_filter_saved'] = 'Filters saved';
$lang['system_audit_fields_status_change'] = 'Changed Systmne Profile Status';
$lang['system_audit_administration_tip_view'] = 'View Audit TIP Documents';
$lang['system_audit_export_issues_updated'] = 'Issues\' information saved for TIP Document';
?>