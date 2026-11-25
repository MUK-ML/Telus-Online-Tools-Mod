<?php
/**
* @version $Id: class.export.template.php 395 2019-05-23 19:08:40Z x119808 $
* @package AppName
* @subpackage	Extensions
* Export Charters module class
*
* This file contains methods for exporting charters data
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* Class definition
* @package AppName
* @subpackage	Extensions
*/
class Extension extends ExportMain{
	/**
	*
	*/
	private $_export_folder = '';
	/**
	*
	*/
	public $_local_header = '';
	/**
	*
	*/
	public $_local_footer = '';
	/**
	*
	*/
	public $_local_margin_tb = 0;
	/**
	*
	*/
	public $_local_margin_lr = 0;
	/**
	*
	*/
	public $_local_freeze = null;
	/**
	*
	*/
	public $_local_hide_grid_lines = false;
	/**
	* File types available [excel,pdf,csv,xml]
	*/
	public $_file_types = '1000';
	/**
	*
	*/
	private $_file_name_excel = 'project-charter-template-excel';
	/**
	*
	*/
	private $_file_name_pdf = 'project-charter-template-pdf';
	/**
	*
	*/
	private $_file_name_csv = 'project-charter-template-csv';
	/**
	*
	*/
	private $_file_name_xml = 'project-charter-template-xml';
	/**
	 * Constructor
	 * @return void
	 */
	function __construct( $_module='', $_action='', $_id=0, $_export_type='', $_ajax='' ){
		global $preferences,$Session;
		#Set class vars
		$this->module = (!empty($_module)) ? $_module : http_get_var(_Q_VAR_MODULE); 
		$this->action = (!empty($_action)) ? $_action : http_get_var(_Q_VAR_ACTION);	
		/**
		* We need to know if the user has access to this project
		*/
		if( !app_user_project_access( (int)http_get_var('id'), (int)$Session->user['U_USER_ID'] ) ){
			trigger_error( string_get_word('Sorry, you dont have access to this project.'), E_USER_ERROR);
		}		
		#Get the action to execute
		switch( $this->action ){
			case(_Q_ACT_SAVE):#Save File
				$this->Save();
			break;			
			default:
				$this->Main();
			break;
		}		
		return true;
	}
	/**
	*
	*
	*
	*/
	function SetFileName( $_filename ){
		$this->_file_name_excel = $this->_file_name_pdf = $this->_file_name_csv = $this->_file_name_xml = $_filename;
		return true;
	}
	/**
	*
	*
	*
	*/
	function GetFileName( $type ){
		switch( $type ){
			case( strtolower( config_load('export_file_excel') ) ):
				return $this->_file_name_excel;
			break;
			case( strtolower( config_load('export_file_pdf') ) ):
				return $this->_file_name_pdf;
			break;
			case( strtolower( config_load('export_file_csv') ) ):
				return $this->_file_name_csv;
			break;
			case( strtolower( config_load('export_file_xml') ) ):
				return $this->_file_name_xml;
			break;
		}
		return false;
	}
	/**
	* Gets fields
	*
	* Set the fields for headers, defining column format and content data type.
	* To get a estimate of the size for the columns go to the administration menu and find the pixes->XXX calculator
	*
	*/
	function GetFields (){
		#Field array format is: field_title[dictionary tag] => EXCEL column width[in pixels], PDF column width[in pixels]
		$this->_fields_headers = array(
			'ID' 					=> array( 60	,60 ,'integer'),
			'Category' 		=> array( 250	,200 ,'string'),
			'Item' 				=> array( 250	,200 ,'string'),
			'Description'	=> array( 300	,200 ,'string'),
			'Value' 			=> array( 250	,200 ,'string'),
			'Comments' 		=> array( 250	,200 ,'string'),
		);
		return true;
	}
	/**
	* Gets Data
	*
	* All the information for filters and searches is retrieve from the page where the file is called
	*
	*/
	function GetData (){
		global $DB;
		#
		$_project_id = (int)http_get_var('id');
		$_rs_data_project = app_projects_data( $_project_id );
		#
		$_sql_where = $_sql_sort = $_sql_offset = $_sql_limit = '';
		$_sql_where	= ' enabled = 1 AND c.tab IN (\'Device Specification\') AND i.tiers & ' . (int)$_rs_data_project['bits'] . ' AND i.platforms & ' . (int)$_rs_data_project['platform_bits']. ' AND i.device_categories & ' . (int)$_rs_data_project['device_category_bits'];
		$_sql_sort 	= 'c.tab_order,c.category_order,i.item_order';		
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		#
		$_data_categories_items = app_projects_items_data( $_project_id,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset );
		#
		foreach( $_data_categories_items as $_id => $_data ){
			#
			$_item_id 					= $_data['item_id'];
			$_category_name 		= $_data['category_name'];
			$_item_name 				= $_data['item_name'];
			$_item_description	= $_data['item_description'];
			
			# Content => Data type , Format , personalized format (for excel), add comments, field name (for XML export)
			$this->_row_data[ $_item_id ] = array(
				array($_item_id						,	'_EXPORT_DT_NUMBER' , '_EXPORT_FORMAT_C', null, null, 'item_id' ),
				array($_category_name			, '_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'category_name' ),
				array($_item_name					, '_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'item_name' ),
				array($_item_description	, '_EXPORT_DT_STRING'	, '_EXPORT_FORMAT_L', null, null, 'item_description' )
			);
		}
		#
		$this->SetFileName( $_rs_data_project['project_name'] . '-device-specs'  );
		return true;
	}
	/**
	* Returns an array with the format options
	*
	* This will replace the standard format from the parent class. The pallete is defined in the main window
	*/
	private function GetFormat( $field ){
		switch( $field ){
			
		}
	}
	/**
	*
	*
	*/
	protected function GetHeader(){
		if( !empty( $this->_local_header ) ){
			$this->_header = $this->_local_header;
		}
		return true;
	}
	/**
	*
	*
	*/
	protected function GetFooter(){
		if( !empty( $this->_local_footer ) ){
			$this->_footer = $this->_local_footer;
		}
		return true;
	}
	/**
	*
	*
	*/
	protected function GetGrid(){
		if( $this->_local_hide_grid_lines ){
			$this->_hide_grid_lines = true;
		}
		return true;
	}
	/**
	*
	*
	*/
	protected function GetMargins_TB(){
		if( !empty( $this->_local_margin_tb ) ){
			$this->_margin_tb = $this->_local_margin_tb;
		}
		return true;
	}
	/**
	*
	*
	*/
	protected function GetMargins_LR(){
		if( !empty( $this->_local_margin_lr ) ){
			$this->_margin_lr = $this->_local_margin_lr;
		}
		return true;
	}
	/**
	*
	*
	*/
	protected function GetFreeze(){
		if( !empty( $this->_local_freeze ) ){
			$this->_freeze = $this->_local_freeze;
		}
		return true;
	}
}
?>