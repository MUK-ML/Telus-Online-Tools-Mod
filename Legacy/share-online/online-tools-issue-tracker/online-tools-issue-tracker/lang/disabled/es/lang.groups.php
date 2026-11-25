<?
/**
* @ignore
* $Id: lang.groups.php 122 2009-11-03 20:27:02Z x124246 $
* Groups language file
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
/* Info */
$lang['groups_view_modules'] = 'Módulos disponibles';
$lang['group_add_new'] = 'Agregar Nuevo Grupo';
$lang['group_name'] = 'Nombre de Grupo';
$lang['group_modules'] = 'Módulos Disponibles';
$lang['group_sme_list'] = 'SME';
$lang['group_tab_basic_information'] = 'Información General';
$lang['group_tab_module_information'] = 'Asignar Módulos';
$lang['group_tab_view_information'] = 'Selección de Campos';
$lang['group_tab_fields_information'] = 'Permisos de Campos';
$lang['group_tab_fields_access'] = 'Acceso a Campos';
$lang['group_title_modify'] = 'Modificar Grupo %s';
$lang['group_title_add'] = 'Agregar Grupo';
$lang['group_no_modules'] = 'No hay módulos agregados';
$lang['group_module_title'] = 'Módulos';
$lang['group_select_read_access'] = 'Lectura';
$lang['group_select_read_write_access'] = 'Lectura y Escritura';
$lang['group_tab_functional_areas'] = 'Areas Funcionales';
$lang['group_functional_area'] = 'Area Funcional';
$lang['group_tab_projects'] = 'Proyectos';
$lang['group_project'] = 'Proyecto';
$lang['group_prime'] = 'Grupo de "Primes"';
$lang['group_prime_list'] = 'Grupo de "Primes"';
$lang['group_window_main_title'] = 'Grupos';
$lang['groups_groups_list_nav'] = 'Lista de Grupos';
$lang['groups_categories'] = 'Categorías';
$lang['groups_selecting_categories'] = 'Ctrl+Clic para seleccionar más de una Categoría';
/* Fields */
$lang['group_sme'] = 'Agregar a la lista de SME?';
/* Messages */
$lang['groups_message_delete'] = 'eliminar grupo';
$lang['groups_message_edit'] = 'modificar grupo';
$lang['group_message_saved'] = 'Grupo %s guardado';
$lang['group_message_modified'] = 'Grupo %s actualizado exitosamente';
$lang['group_message_deleted'] = 'Grupo %s eliminado exitosamente';
/* Errors */
$lang['group_error_name'] = 'Campo Nombre de Grupo está vacío.';
$lang['group_error_access'] = 'Debe agregar al menos un módulo.';
$lang['group_error_name_exists'] = 'El nombre de Grupo ya existe.';
$lang['group_error_admin_delete'] = 'No se puede eliminar el Grupo de Administradordel Sistema (System Administrator).';
$lang['group_error_related_issues'] = 'El grupo que desea eliminar tiene usuarios o defectos asociados, no puede ser eliminado.';
$lang['group_error_projects'] = 'Debe escoger al menos un proyecto.';
$lang['groups_error_categories'] = 'Debe escoger al menos una categoría.';
?>