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
	return http_site_url().'/templates/' . template_get_name();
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
	if( $preferences['template'] != '' ){
		$_template = $preferences['template'];
	}
	return template_resolve_name($_template);
}

/**
* Resolves a configured template to a direct child of the templates directory.
*
* @param string $template
* @return string
*/
function template_resolve_name( $template ){
	$template_root = realpath(__DIR__ . '/../templates');
	if( !is_string($template) || $template_root === false || !preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]*\z/D', $template) ){
		trigger_error('Template folder is invalid.', E_USER_ERROR);
	}
	$template_path = realpath($template_root . DIRECTORY_SEPARATOR . $template);
	if( $template_path === false || !is_dir($template_path) || dirname($template_path) !== $template_root ){
		trigger_error('Template folder does not exist.', E_USER_ERROR);
	}
	return $template;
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
	global $Session, $hiddens, $vars, $pagination, $order, $preferences, $cspNonce;
	global $message;
	if( !$template ){
		$template = config_load('template');
	}
	// Override the global template if the user has a favorite one...
	//debug_screen($preferences, false);
	if( $preferences['template'] != '' ){
		$template = $preferences['template'];
	}
	$template = template_resolve_name($template);
	$file = __DIR__.'/../templates/'.$template.'/template.'.$file.'.php';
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
?>