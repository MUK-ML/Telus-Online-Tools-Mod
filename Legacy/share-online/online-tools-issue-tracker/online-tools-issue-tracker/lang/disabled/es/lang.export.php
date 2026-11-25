<?
/**
* @ignore
* $Id: lang.export.php 202 2013-03-07 22:30:55Z x119808 $
* Export language file
*
* @author	Alexander Guevara (Alexander.Guevara@telus.com)
* @package IssuesTracker
* @subpackage Language
* @copyright Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
$lang['export_tip_window_title'] = 'Exportar Documento TIP';
$lang['export_tab_tip_information'] = 'Información de archivo TIP';
$lang['export_tip_information'] = 'Datos Básicos';
$lang['export_fitlers'] = 'Filtros';
$lang['export_no_filter'] = 'No hay filtros seleccionados, se exportarán todos los "Issues"';
$lang['export_phase'] = 'Fase';
$lang['export_tip_number'] = 'Número del Documento TIP';
$lang['export_tip_scope'] = 'Alcance';
$lang['export_tip_info'] = 'Información General';
$lang['export_tip_comment'] = 'Comentarios';
$lang['export_brand'] = 'Marca';
$lang['export_sw_version'] = 'Versión del Software';
$lang['export_hw_version'] = 'Versión del Hardware';
$lang['export_tab_tip_releases'] = 'Releases';
$lang['export_tip_releases'] = 'Tabla de "Releases"';
$lang['export_tab_tip_technical'] = 'Inforamción Técnica';
$lang['export_tip_technical'] = 'Seleccione toda la información técnica';
$lang['export_tip_select_sw_version'] = 'Seleccione la Version del Hardware';
$lang['export_tip_select_hw_version'] = 'Seleccione la Version del Software';

$lang['export_header_system'] = 'System';
$lang['export_header_elements'] = 'Element';
$lang['export_header_features'] = 'Features';
$lang['export_header_stocking'] = 'Stocked Item';

$lang['export_system_umts'] = 'UMTS';
$lang['export_system_pcs'] = 'PCS';
$lang['export_system_iden'] = 'iDEN';
$lang['export_element_handset'] = 'Handset';
$lang['export_element_device'] = 'Device';
$lang['export_element_module'] = 'Module';
$lang['export_element_notebook'] = 'Notebook';
$lang['export_element_speciality'] = 'Speciality';
$lang['export_element_data'] = 'Date Device';
$lang['export_element_smartphone'] = 'Smartphone';
$lang['export_features_hspa'] = 'HSPA';
$lang['export_features_hspap'] = 'HSPA+';
$lang['export_features_gprs'] = 'GPRS';
$lang['export_features_egprs'] = 'EGPRS';
$lang['export_features_gsm'] = 'GSM';
$lang['export_stock_yes'] = 'Yes';
$lang['export_stock_no'] = 'No';

$lang['export_tip_releases_extra'] = 'Agregar filas a la tabla de "Releases"';
$lang['export_tip_releases_header'] = 'Encabezados';
$lang['export_tip_releases_title'] = 'Nombre';
$lang['export_tip_releases_description'] = 'Descripci�n';

$lang['export_tip_modify_project_link'] = '[Modificar Proyecto]';
$lang['export_tip_eroom'] = "Haga clic aqu� %s para abrir el TIP eRoom.";
$lang['export_tip_sharepoint_site'] = "Haga clic aqu� %s para abrir el TIP Document SharePoint Site.";

$lang['export_email_tip_created'] = "Documento TIP del Proyecto %s.";
$lang['export_tab_tip_preview'] = "Previsulizar Defectos";
$lang['export_remove'] = "Eliminar";
$lang['export_no_search'] = "Debes tener al menos un defecto seleccionado. Usa la búsqueda para filtrar los defectos a exportar.";
/* Messages */
$lang['export_message_issues_saved'] = "Informacion guardada exitosamente.";
/* Errors */
$lang['export_error_tip_number'] = 'El campo Número del Documento TIP está vacío';
$lang['export_error_tip_scope'] = 'El campo Alacance de está vacío';
$lang['export_error_tip_info'] = 'El campo Información General está vacío';
$lang['export_error_tip_comment'] = 'El campo Comentarios está vacío';
$lang['export_error_no_project'] = 'No existe el identificador del proyecto.';
$lang['export_error_tip_system'] = 'You must select a System value';
$lang['export_error_tip_element'] = 'You must select an Element value';
$lang['export_error_tip_features'] = 'You must select at least one Feature';
$lang['export_error_tip_stock'] = 'You must select a Stocked Item value';
$lang['export_error_tip_releases_title'] = "Item Name field is empty";
$lang['export_error_tip_releases_description'] = "Item Description field is empty";
?>