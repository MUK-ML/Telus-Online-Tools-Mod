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
	if( $preferences['template'] != '' ){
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
	if( $preferences['template'] != '' ){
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
function template_javascript_load( $files=array() ){
	global $system_javascript;
	
	$file_group = array(
		_JS_FILE_AUTOCOMPLETER => array(
			'autocomplete/autocompleter.js',
			'autocomplete/autocompleter.local.js',
			'autocomplete/observer.js',
			'autocomplete/outocompleter.request.js'
		),
		_JS_FILE_SQUEEZEBOX => array(
			'squeezebox/SqueezeBox.js'
		),
		_JS_FILE_SMOOTHBOX => array(
			'smoothbox/smoothbox.js'
		),
		_JS_FILE_FLOWPLAYER => array(
			'flowplayer/flowplayer-3.1.4.min.js'
		),
		_JS_FILE_SYNTAX => array(
			'syntaxhighlighter/src/shCore.js',
			'syntaxhighlighter/scripts/shBrushCss.js',
			'syntaxhighlighter/scripts/shBrushJScript.js',
			'syntaxhighlighter/scripts/shBrushPlain.js',
			'syntaxhighlighter/scripts/shBrushSql.js',
			'syntaxhighlighter/scripts/shBrushVb.js',
			'syntaxhighlighter/scripts/shBrushPhp.js',
			'syntaxhighlighter/scripts/shBrushXml.js'
		),
		_JS_FILE_FANCYUPLOAD => array(
			'fancyupload/Fx.ProgressBar.js',
			'fancyupload/Swiff.Uploader.js',
			'fancyupload/FancyUpload2.js'
		),
		_JS_FILE_FANCYBOX => array(
			'fancybox/js/jquery.fancybox-1.3.4.pack.js'
		),
		_JS_FILE_MOOEDITABLE => array(
			'mooeditable/Source/MooEditable/MooEditable.js'
		),
		_JS_FILE_DATEPICKER => array(
			'datepicker/datepicker.js'
		),
		_JS_FILE_QTABS => array(
			'qtabs/qtabs.js'
		),
		_JS_FILE_FILEMANAGER => array(
			//'filemanager/Compressed/filemanager-yui-all.js'
			'filemanager/Source/FileManager.js',
			'filemanager/Source/Language/Language.en.js',
			'filemanager/Source/Language/Language.de.js',
			'filemanager/Source/Additions.js',
			'filemanager/Source/Uploader/Fx.ProgressBar.js',
			'filemanager/Source/Uploader/Swiff.Uploader.js',
			'filemanager/Source/Uploader.js'
		),
		_JS_FILE_FORMCHECK => array(
			'formcheck/lang/en.js',
			'formcheck/formcheck-yui.js'
		),
		_JS_FILE_JQUERY_MASK => array(
			'jquery/jquery.maskedinput.min.js'
		),
		_JS_FILE_JQUERY_NUMERIC => array(
			'jquery/jquery.numeric.js'
		),
		_JS_FILE_JQUERY_TIPS => array(
			'jquerytip/jquery.tipTip.js'
		),
		_JS_FILE_JQUERY_TOOLTIPS => array(
			'jquery/jquery.tooltip.js'
		),
		_JS_FILE_JQUERY_TOOLS => array(
			'jquery/jquery.tools.min.js'
		),
		_JS_FILE_JQUERY_SELECTBOX => array(
			'jqueryselectbox/jquery.selectBox.min.js'
		),
		_JS_FILE_JQUERY_QTIPS => array(
			'jqueryqtips/jquery.qtip.min.js'
		),
		_JS_FILE_FIELD_LABEL => array(
			'jquery/jquery.infieldlabel.min.js'
		),
		_JS_FILE_MOODIALOG => array(
			'moodialog/Source/MooDialog.js',
			'moodialog/Source/Overlay.js',
			'moodialog/Source/MooDialog.Alert.js',
			'moodialog/Source/MooDialog.Confirm.js',
			'moodialog/Source/MooDialog.Iframe.js',
			'moodialog/Source/MooDialog.Error.js',
			'moodialog/Source/MooDialog.Prompt.js',
			'moodialog/Source/MooDialog.Request.js'		
		),
		_JS_FILE_ANYTHING => array(
			'anythingslider/js/jquery.anythingslider.min.js',
			'anythingslider/js/jquery.anythingslider.fx.min.js'
		),
		_JS_FILE_CLEDITOR => array(
			'cleditor/jquery.cleditor.js'
		),
		_JS_FILE_UPLOADIFY => array(
			'uploadify/jquery.uploadify.min.js'
		),
		_JS_FILE_SEARCHABLE_DROPDOWN => array(
			'jquery/jquery.searchabledropdown-1.0.7.min.js'
		)
	);	
	foreach( $files as $package ){		
		foreach( $file_group[$package] as $file ){
			$system_javascript .= '<script type="text/javascript" src="'.EXTERNAL_JS_SERVER_URL.'/'.$file.'"></script>';
		}
	}	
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
	global $system_css;
	
	$file_group = array(
		_JS_FILE_AUTOCOMPLETER => array(
			'main' 			=> 'autocomplete/',
			'fullpath' => 'autocomplete/'	
		),
		_JS_FILE_SQUEEZEBOX => array(
			'main' 			=> 'squeezebox/',
			'fullpath' => 'squeezebox/styles/'		
		),
		_JS_FILE_SMOOTHBOX => array(
			'main' 			=> 'smoothbox/',
			'fullpath' => 'smoothbox/styles/'		
		),
		_JS_FILE_SYNTAX => array(
			'main' 			=> 'syntaxhighlighter/',
			'fullpath' => 'syntaxhighlighter/styles/'
		),
		_JS_FILE_FANCYUPLOAD => array(
			'main' 			=> 'fancyupload/',
			'fullpath' => 'styles/fancyupload/'
		),
		_JS_FILE_FANCYBOX => array(
			'main' 			=> 'fancybox/',
			'fullpath' => 'fancybox/js/'
		),
		_JS_FILE_FORMCHECK => array(
			'main' 			=> 'formcheck/',
			'fullpath' => 'formcheck/theme/classic/'
		),
		_JS_FILE_MOOEDITABLE => array(
			'main' 			=> 'mooeditable/',
			'fullpath' => 'mooeditable/Assets/'
		),
		_JS_FILE_DATEPICKER => array(
			'main' 			=> 'datepicker/',
			'fullpath' => 'styles/datepicker/'
		),
		_JS_FILE_QTABS => array(
			'main' 			=> 'qtabs/',
			'fullpath' => 'qtabs/'
		),
		_JS_FILE_FILEMANAGER => array(
			'main' 			=> 'filemanager/',
			'fullpath' => 'filemanager/Css/'
		),
		_JS_FILE_JQUERY_SELECTBOX => array(
			'main' 			=> 'jqueryselectbox/',
			'fullpath' => 'jqueryselectbox/'
		),
		_JS_FILE_JQUERY_TIPS => array(
			'main' 			=> 'jquerytip/',
			'fullpath' => 'jquerytip/'
		),
		_JS_FILE_JQUERY_TOOLS => array(
			'main' 			=> 'jquery/',
			'fullpath' => 'jquery/css/tools/'
		),
		_JS_FILE_JQUERY_QTIPS => array(
			'main' 			=> 'jqueryqtips/',
			'fullpath' => 'jqueryqtips/'
		),
		_JS_FILE_MOODIALOG => array(
			'main' 			=> 'moodialog/',
			'fullpath' => 'moodialog/Source/css/'
		),
		_JS_FILE_JQUERY_TOOLTIPS => array(
			'main' 			=> 'jquery/',
			'fullpath' => 'jquery/css/tools/'
		),
		_JS_FILE_ANYTHING => array(
			'main' 			=> 'anythingslider/',
			'fullpath' => 'anythingslider/css/'
		),
		_JS_FILE_CLEDITOR => array(
			'main' 			=> 'cleditor/',
			'fullpath' => 'cleditor/'
		),
		_JS_FILE_UPLOADIFY => array(
			'main' 			=> 'uploadify/',
			'fullpath' => 'uploadify/'
		)
	);
	#
	foreach( $files as $file ){
		$is = false;
		$template = config_load('template');		
		$file_path = http_site_url().'/templates/'.$template.'/css/'.$file;
		if( is_file( $file_path ) ){
			$system_css .= '<link rel="stylesheet" type="text/css" href="'.$file_path.'" />';
			continue;
		}		
		#Check in subfolder maybe?
		$file_path = 'templates/'.$template.'/css/'.$file_group[$js_path]['main'].''.$file;
		if( is_file( $file_path ) ){
			$system_css .= '<link rel="stylesheet" type="text/css" href="'.$file_path.'" />';
			continue;
		}		
		#Check in pre defined folder?
		$file_path = EXTERNAL_JS_SERVER_URL.'/'.$file_group[$js_path]['fullpath'].''.$file;
		//if( is_file( $file_path ) ){			
			$system_css .= '<link rel="stylesheet" type="text/css" href="'.$file_path.'" />';
			//continue;
		//}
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