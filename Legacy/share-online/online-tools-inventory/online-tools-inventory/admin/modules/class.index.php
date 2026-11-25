<?php
/**
* @version $Id: class.index.php 3 2011-08-19 20:30:21Z x124246 $
* @package Inventory V2
* @subpackage	Modules
* Index module class
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Class definition
* @package AppName
* @subpackage	Modules
*/
class Index{
	/**
	*
	*/
	var $upload_path = '../upload/';
	/**
	*
	*/
	var $thumbnail_path = '/thumbs/';
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $preferences;		
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do'); 
		#Load dictionaries
		$this->lang = file_load_dictionary( array('index'),$preferences['language'] );
		#Get the action to execute
		switch( $this->action ){			
			default:
				$this->Main();
			break;
		}
	}
	/**
	 * Show the main page
	 * @return bool
	 */
	private function Main(){
		global $Session,$DB,$hiddens,$message;
		# Hiddens for template
		$hiddens = array(
			'module' => 'index',
			'do' => 'main'
		);		
		# Set message
		$message = $Session->GetMessage();		
		# Set Title
		$Session->title = html_set_title(string_get_word('Home Page'));
		# Load module template
		template_load( 'index');
		system_garbage_collection();
		return true;		
	}
}
?>