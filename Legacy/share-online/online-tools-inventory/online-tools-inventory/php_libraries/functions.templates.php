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
* @param
*/
function template_get( $default=true ){
	global $preferences;
	$_template = config_load('template');		
	
	// Override the global template if the user has a favorite one...
	//debug_screen($preferences, false);
	if( !empty($preferences['template']) ){
		$_template = $preferences['template'];
	}	
	return http_site_url().'/templates/' . $_template;
}
/**
* Gets template name
*
* @param
*/
function template_get_name( ){
	global $preferences;
	$_template = config_load('template');		
	
	// Override the global template if the user has a favorite one...
	//debug_screen($preferences, false);
	if( !empty($preferences['template']) ){
		$_template = $preferences['template'];
	}	
	return $_template;
}
/**
*
*/
function html_get_template_image( $_image_name ){
	return template_get().'/images/'.$_image_name;
}
/**
* Loads a template file
* @return bool
* @param string 
*/
function template_load( $file,$template=false,$parent=null,$return=false ){	
	global $Session, $hiddens, $vars, $pagination, $order, $preferences;
	global $message;
	if( !$template ){
		$template = config_load('template');		
	}
	// Override the global template if the user has a favorite one...
	//debug_screen($preferences, false);
	if( !empty($preferences['template']) ){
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
function template_javascript_load( $files=array() ){
	return true;	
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