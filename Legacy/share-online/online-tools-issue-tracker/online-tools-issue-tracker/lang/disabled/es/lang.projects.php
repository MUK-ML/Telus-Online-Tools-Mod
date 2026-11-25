<?php
/**
* @ignore
* $Id: lang.projects.php 166 2010-06-24 19:36:31Z x124246 $
* Projects language file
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
$lang['projects_main_view'] = 'Ver Proyectos';
$lang['projects_add_new'] = 'Agregar Nuevo Proyecto';
$lang['projects_name'] = 'Nombre de Proyecto';
$lang['projects_prime'] = 'Prime del Proyecto';
$lang['projects_oem'] = 'Proveedor';
$lang['projects_device'] = 'Tipo de Dispositivo';
$lang['projects_title_modify'] = 'Modificar Proyecto %s';
$lang['projects_title_add'] = 'Agregar Proyecto';
$lang['projects_tab_basic_information'] = 'Información General';
$lang['projects_tab_groups_information'] = 'Grupos relacionados';
$lang['projects_tab_users_information'] = 'Usarios relacionados';
$lang['projects_select_devices'] = 'Seleccionar de la lista';
$lang['projects_select_oems'] = 'Seleccionar de la lista';
$lang['projects_select_primes'] = 'Seleccionar de la lista';
$lang['projects_user_name'] = 'Nombre de Usuario';
$lang['projects_total_issues'] = 'Defectos totales';
$lang['projects_model'] = 'Nombre del Modelo';
$lang['projects_model_number'] = 'Número del Modelo';
$lang['projects_tab_versions'] = 'Versiones de Fases';
$lang['projects_phase'] = 'Fase';
$lang['projects_found_sw_vesion'] = 'Versión de Software';
$lang['projects_still_sw_vesion'] = 'Aún en Versión de Software';
$lang['projects_fixed_sw_vesion'] = 'Arreglado en Versión de Software';
$lang['projects_found_hw_vesion'] = 'Versión de Hardware';
/* Message */
$lang['projects_message_edit'] = 'Editar Proyecto';
$lang['projects_message_delete'] = 'Eliminar Proyecto';
$lang['projects_message_saved'] = 'Proyecto %s guardado exitosmente.';
$lang['projects_message_modified'] = 'Proyecto %s actualizado exitosamente.';
$lang['projects_message_deleted'] = 'Proyecto %s ha sido eliminado.';
/* Errors */
$lang['projects_error_name'] = 'Ingrese el Nombre del Proyecto.';
$lang['projects_error_device'] = 'Seleccione un dispositivo de la lista';
$lang['projects_error_prime'] = 'Seleccione un Usuario Prime de la lista';
$lang['projects_error_oem'] = 'Seleccione un Proveedor de la lista';
$lang['projects_error_name_exists'] = 'El Nombre del Proyecto ya existe';
$lang['projects_error_related_issues'] = 'El Proyecto seleccionado tiene defectos asociados, no puede ser eliminado.';
$lang['group_error_groups'] = 'Seleccione al menos un grupo para este proyecto.';
$lang['projects_error_model'] = 'Ingrese el nombre del modelo';
$lang['projects_error_model_number'] = 'Ingrese el número del modelo';
$lang['projects_error_multiple_users'] = 'No se pueden eascoger multiples usuarios para el grupo "%s"';
?>