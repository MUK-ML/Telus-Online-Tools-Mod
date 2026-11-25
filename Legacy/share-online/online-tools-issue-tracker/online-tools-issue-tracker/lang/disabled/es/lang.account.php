<?php
/**
* @ignore
* $Id: lang.account.php 171 2010-08-25 20:59:23Z x124246 $
* Account language file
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
/**/
$lang['account_change_preferences'] = 'Cambia tus opciones';
$lang['account_tab_basic_information'] = 'Cuenta de Usuario';
$lang['account_tab_fields_information'] = 'Perfiles';
$lang['account_tab_versions'] = 'Versiones en Fases';
$lang['account_actual_password'] = 'Contraseña Actual';
$lang['account_new_password'] = 'Nueva Contraseña';
$lang['account_new_conf_password'] = 'Confirmar Contraseña';
$lang['account_rows_per_page'] = 'Defectos por página';
$lang['account_rows_system_default'] = 'Predeterminado';
$lang['account_password_change'] = 'Contraseña';
$lang['account_issues_page'] = 'Vista de Defectos';
$lang['account_new_password_info'] = 'La contraseña debe contener al menos 6 caracteres con letras y números';
$lang['account_window_main_title'] = 'Cambiar Opciones';
$lang['account_tab_startup'] = 'Filtros e Idioma';
$lang['account_startup_preferences'] = 'Escoge los filtros e idioma deseado';
$lang['account_startup_preferences_filters'] = 'Opciones de filtro';
$lang['account_startup_preferences_language'] = 'Opciones de Idioma';
$lang['account_startup_project'] = 'Proyecto';
$lang['account_colors'] = 'Colores de Columnas';
$lang['account_colors_click_labels'] = 'Haga clic en cada etiqueta para seleccionar un color';
$lang['index_filter_phase'] = 'Predeterminado del Sistema';
$lang['index_filter_category'] = 'Predeterminado del Sistema';
$lang['account_field_width'] = 'Ancho de Columna';
$lang['account_field_order'] = 'Orden';
$lang['account_button_save_profile'] = 'Guardar como Plantilla';
$lang['account_profile_name'] = 'Nombre de Plantilla';
$lang['account_delete_profile'] = 'Eliminar Plantilla';
$lang['account_button_modify_profile'] = 'Modificar Plantilla';
$lang['account_minimum_field_width'] = 'Ancho mínimo recomendado';
$lang['account_delete_filter'] = 'Eliminar Filtro';
$lang['account_filters_delete'] = 'Eliminar';
$lang['account_filters_name'] = 'Nombre del Filtro';
$lang['account_tab_filters_information'] = 'Filtros Guardados';
$lang['account_startup_header_icon_set'] = 'Tipo de Notificación Filtro &amp; Orden';
$lang['account_startup_language'] = 'Idioma Predeterminado';
$lang['account_filters_saved'] = 'Filtro "<em>%s</em>" guardado exitosamente';
$lang['account_tab_export_information'] = 'Exportar';
$lang['account_export_colors'] = 'Esquema de Colores';
$lang['account_export_color_open'] = 'Defectos abiertos';
$lang['account_export_color_waived'] = 'Defectos waived';
$lang['account_export_color_fixed'] = 'Defectos corregidos';
$lang['account_export_color_deleted'] = 'Defectos eliminados';
$lang['account_export_info'] = 'Haga clic en cada recuadro para seleccionar su color favorito para exportar el archivo de defectos en Excel. Luego de escoger los colores deseados, haga clic en el botón de Guardar.';
$lang['account_export_fill_type'] = 'Método de Relleno';
$lang['account_export_fill_column'] = 'Primera Columna';
$lang['account_export_fill_row'] = 'Toda la fila';
$lang['account_export_fill_none'] = 'Sin Relleno';
$lang['account_tab_issues'] = 'Defectos';
$lang['account_issues_notifications'] = 'Notificaciones';
$lang['account_issues_notifications_enable'] = 'Enviar correo cuando se actualice un defecto';
/* Message */
$lang['account_message_preferences_modified'] = 'Tus opciones han sido actualizadas.';
$lang['account_no_phase_configuration'] = 'Esta pestaña es solo para PRIMES, no es necesario configurar fases con tu perfil';
$lang['account_profile_message_record_deleted'] = 'Plantilla eliminada de la base de datos';
$lang['account_profile_message_record_not_deleted'] = 'La plantilla no pudo ser eliminada';
$lang['account_message_profile_saved'] = 'La plantilla "<u>%s</u>" ha sido guardada';
/* Errors */
$lang['account_error_actual_password'] = 'Escriba su Contraseña Actual';
$lang['account_error_new_password'] = 'Escriba su Nueva Contraseña';
$lang['account_error_new_conf_password'] = 'Escriba la confirmación de la Contraseña';
$lang['account_error_rows_per_page'] = 'Seleccione la cantidad de filas por página';
$lang['account_error_password_wrong'] = 'La Contraseña Actual no coincide con la base de datos.';
$lang['account_error_password_mismatch'] = 'La Nueva Contraseña y la Confirmación no coinciden, por favor intente nuevamente.';
$lang['account_error_all_passwords'] = 'Necesita ingresar todos los campos de Contraseña para poder actualizarla.';
$lang['account_error_profile_name'] = 'Por favor ingrese el Nombre de la Plantilla';
$lang['account_error_could_not_process'] = 'La solicitud no pudo ser procesada, intente de nuevo o comuníquese con el Administrador.';
$lang['account_error_profile_id'] = 'EL ID de la plantilla no existe';
$lang['account_error_startup_language'] = 'Seleccione un Idioma de la lista';
?>