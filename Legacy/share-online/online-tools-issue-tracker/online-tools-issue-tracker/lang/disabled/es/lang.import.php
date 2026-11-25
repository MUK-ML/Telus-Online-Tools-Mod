<?php
/**
* @ignore
* $Id: lang.import.php 122 2009-11-03 20:27:02Z x124246 $
* Import language file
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
$lang['import_window_main_title'] = 'Importar Comentarios de Proveedores';
$lang['import_upload_file'] = 'Enviar XML con Comentarios de Proveedores';
$lang['import_preview_data'] = 'Previsualizar Datos del archivo XML';
$lang['import_send_data'] = 'Importar a la Base de Datos';
$lang['import_start_over'] = 'Iniciar';
$lang['import_window_issues_new'] = 'Importar Nuevos Defectos';
$lang['import_information'] = 'Seleccione una de las opciones mostradas para iniciar el proceso de Importación.El formato debe ser en XML (Extensible Markup Language).';
$lang['import_instructions'] = 'Instrucciones';
$lang['import_upload_file_issues'] = 'Enviar XML de Nuevos Defectos';
$lang['import_preview_data_issues'] = 'Previsualizar Datos del archivo XML';
$lang['import_send_data_issues'] = 'Importar a la Base de Datos';
$lang['import_start_over'] = 'Iniciar';
$lang['import_window_issues_new'] = 'Importar Nuevos Defectos';
//$lang['import_downloads'] = 'El archivo a enviar debe estar en formato XML (XML Spreadsheet 2003). Puede guardar el archivo XLS (Excel) de la siguiente manera: Save As -> Other Formats en el menu de Excel.<br />Si desea descargar la plantilla para importar Nuevos Defectos haga clic <a href="http://lysithea/WTDC/TCSG/downloads/" target="_blank"><b>aquí</b></a>.';
$lang['import_downloads'] = 'El archivo a enviar debe estar en formato XML (XML Spreadsheet 2003). Puede guardar el archivo XLS (Excel) de la siguiente manera: Save As -> Other Formats en el menu de Excel.';
$lang['import_issues_in_file'] = 'Importar contenido';
$lang['import_business_upload_file'] = 'Importar el archivo Impacto del Negocio de TELUS';
$lang['import_change_project'] = 'Proyecto Seleccionado';
/* Headers */
$lang['import_header_brief'] = 'Brief';
$lang['import_header_description'] = 'Detailed Description';
$lang['import_header_category'] = 'Category';
$lang['import_header_area'] = 'Functional Area';
$lang['import_header_discovered_date'] = 'Discovered Date';
$lang['import_header_found_phase'] = 'Found in Phase';
$lang['import_header_found_version'] = 'Found in SW Version';
$lang['import_header_test_case'] = 'Test Case #';
$lang['import_header_technology'] = 'Technology';
$lang['import_header_band'] = 'Band';
$lang['import_header_carrier'] = 'Carrier / Network';
$lang['import_header_tech_impact'] = 'Technical Impact';
$lang['import_header_tech_probability'] = 'Technical Probability';
$lang['import_header_impact_description'] = 'TELUS Impact Description';
$lang['import_header_reporter_comments'] = 'Reporter Comments';
$lang['import_header_telus_actions'] = 'TELUS Activities/Comments';
$lang['import_header_isv_actions'] = 'ISV Activities/Comments';
$lang['import_header_oem_actions'] = 'OEM Actions/Comments';
/* Messages */
$lang['import_vendors_message_comments_previewed'] = 'Los datos han sido pre-visualziados.';
$lang['import_issues_message_comments_previewed'] = 'Los datos han sido pre-visualziados.';
$lang['import_message_comments_saved'] = 'Los datos han sido importados exitosamente a la base de datos.';
$lang['import_message_issues_saved'] = 'Los datos han sido importados exitosamente a la base de datos.';
$lang['system_audit_import_file_uploaded'] = 'El archivo %s ha sido enviado';
/* Errors */
$lang['import_error_no_project_selected'] = 'Debe seleccionar el Proyecto';
$lang['import_error_file_no_exists'] = 'El archivo no existe';
?>