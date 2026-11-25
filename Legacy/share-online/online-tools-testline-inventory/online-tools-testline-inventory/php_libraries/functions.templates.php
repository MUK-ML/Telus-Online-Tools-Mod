<?php
/**
* @version $Id$
* @package Functions
* @subpackage	Templates Functions
* @author Alexander Guevara
* General functions
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* @ignore
* Template related functions
*/
/**
* Gets users template
*
* @param bool $default
*/
function template_get( $default=true ){
	global $preferences;
	$_template = (string)config_load('template');		
	
	// Override the global template if the user has a favorite one...
	//debug_screen($preferences, false);
	if( $preferences['template'] != '' ){
		$_template = $preferences['template'];
	}	
	return http_site_url().'/templates/' . $_template;
}
/**
* Gets template name
*
* @return string
*/
function template_get_name( ){
	global $preferences;
	$_template = (string)config_load('template');		
	
	// Override the global template if the user has a favorite one...
	//debug_screen($preferences, false);
	if( $preferences['template'] != '' ){
		$_template = $preferences['template'];
	}	
	return $_template;
}
/**
* Gets the full URL path to a template image
* @param string $_image_name
* @return string
*/
function html_get_template_image( $_image_name ){
	return template_get().'/images/'.$_image_name;
}
/**
* Loads a template file
* @param string $file
* @param bool $template
* @param mixed $parent
* @param bool $return
* @return bool
*/
function template_load( $file,$template=false,$parent=null,$return=false ){	
	global $Session, $hiddens, $vars, $pagination, $order, $preferences;
	global $message;
	if( !$template ){
		$template = (string)config_load('template');		
	}
	// Override the global template if the user has a favorite one...
	//debug_screen($preferences, false);
	if( $preferences['template'] != '' ){
		$template = $preferences['template'];
	}	
	//
	if ( !$template || empty($template) ){
		trigger_error("Template folder is not defined.", E_USER_ERROR);
	}	
	$file = 'templates/'.$template.'/template.'.$file.'.php';
	if ( !is_file($file) ){
		trigger_error("File <em>".$file."</em> does not exist.", E_USER_ERROR);
	}
	if( $return ){
		ob_start();
		include $file;
		$contents = ob_get_contents();
		ob_end_clean();
		return $contents;	
	}else{
		require_once($file);	
		return true;
	}
	return false;
}
/**
*
*/
function template_javascript_get(){
	global $system_javascript;
	if( $system_javascript ){		
		echo $system_javascript;
	}
	return true;
}
/**
*
*/
function template_css_load( $files=array(),$js_path=null ){
	global $system_css;
	
	$file_group = array();
	#
	foreach( $files as $file ){
		$is = false;
		$template = (string)config_load('template');		
		$file_path = http_site_url().'/templates/'.$template.'/css/'.$file;
		if( is_file( $file_path ) ){
			$system_css .= '<link rel="stylesheet" type="text/css" href="'.$file_path.'" />';
			continue;
		}		
	}	
	return true;	
}
/**
*
*/
function template_css_get(){
	global $system_css;
	if( $system_css ){		
		echo $system_css;
	}
	return true;
}
?>