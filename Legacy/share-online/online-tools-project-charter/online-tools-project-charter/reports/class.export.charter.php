<?php
/**
* @version $Id: class.export.charter.php 244 2016-07-29 14:38:32Z x119808 $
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
	public $_local_freeze = array(1,1);
	/**
	*
	*/
	public $_worksheet_name = 'charter';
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
	private $_file_name_excel = 'export-project-charter-excel';
	/**
	*
	*/
	private $_file_name_pdf = 'export-project-charter-pdf';
	/**
	*
	*/
	private $_file_name_csv = 'export-project-charter-csv';
	/**
	*
	*/
	private $_file_name_xml = 'export-project-charter-xml';
	/**
	 * Constructor
	 * @return void
	 */
	function __construct( $_module='', $_action='', $_id=0, $_export_type='', $_ajax='' ){
		global $preferences,$Session;
		#Set class vars
		$this->module = (!empty($_module)) ? $_module : http_get_var(_Q_VAR_MODULE); 
		$this->action = (!empty($_action)) ? $_action : http_get_var(_Q_VAR_ACTION);	
		$_project_id = ( $_id>0 ) ? http_set_var( _Q_VAR_ID, $_id ) : http_get_var(_Q_VAR_ID);
		$_export_type = (!empty( $_export_type )) ? http_set_var( _Q_VAR_EXPORT_TYPE, $_export_type ) : http_get_var(_Q_VAR_EXPORT_TYPE);
		$_ajax = (!empty( $_ajax )) ? http_set_var( _Q_VAR_AJAX, $_ajax ) : http_get_var( _Q_VAR_AJAX );
		
		/**
		* We need to know if the user has access to this project
		*/
		if( !app_user_project_access( $_project_id, (int)$Session->user['U_USER_ID'] ) ){
			trigger_error( string_get_word('Sorry, you dont have access to this project.'), E_USER_ERROR);
		}		
		#Get the action to execute
		switch( $this->action ){
			case(_Q_ACT_SAVE):#Save File
				$this->Custom();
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
	function Custom( ){
		set_time_limit(120);		
		#
		$this->_file_type = http_get_var(_Q_VAR_EXPORT_TYPE);
		#
		$_project_id = (int)http_get_var(_Q_VAR_ID);
		#Get project info
		$_rs_data_project = app_projects_data( $_project_id );
		/*
		[project_id] => 1
    [project_name] => BOLD
    [vendor_id] => 28
    [submitter_id] => 1
    [model_name] => 9900
    [model_number] => 
    [oem_codename] => BOLD 9900
    [msa] => SIGNED
    [nda] => SIGNED
    [project_type_id] => 1
    [submission_date] => 2012-03-27
    [revision_date] => 2012-03-27
    [modified_by] => 1
    [apn_id] => 3
    [expected_date] => 2012-03-30
    [details] => Testing
    [tier_id] => 1
    [date_added] => 2012-03-27 14:13:45
    [date_modified] => 2012-03-27 16:00:09
    [is_enabled] => 1
    [images] => 
    [locked] => 0
    [owner_id] => 1
    [status] => OPEN
    [keywords] => bold 9900 bold 9900 signed signed telus device windows phone rim: bb.telus.com full
    [platform_id] => 5
    [workflow] => 8
    [multibrand] => NO
    [parent_id] => 0
    [slug] => rim-bold
    [device_type] => 
    [release_type] => 
    [certification_reuse] => 
    [brand] => TELUS
    [ddr_id] => 0
    [percentage_completion] => {"total_pct":"0.8929","device_specification":0,"scope_matrix":0}
    [draft] => 0
    [system_preferences] => {"categories":[1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22,23,24,25,26,27,28,99,103,104,105,107,106,108,109]}
    [extras] => {"contact_list":["alexander.guevara@telus.com"]}
    [vendor_name] => RIM
    [tier_name] => FULL
    [bits] => 1*/		
		#
		ExportMain::OutputFile( );		
		#Create main workbook
		ExportMain::CreateWorkbook();				
		
		/*
		#Set workbook format
		$this->format = array();
		$this->format['title'] =& $this->workbook->addFormat();
		$this->format['title']->setAlign('center');
		$this->format['title']->setTextWrap(1);
		$this->format['title']->setSize(8);
		$this->format['title']->setVAlign('vcenter');
		$this->format['title']->setBold();
		#set center, left and right standard format
		foreach( array( _EXPORT_FORMAT_C,'_EXPORT_FORMAT_L',_EXPORT_FORMAT_R ) as $align ){
			$this->format[ $align ] =& $this->workbook->addFormat( array(
				'Size' 		=> 8,
				'TextWrap'=> 1,
				'Align' 	=> (string)$align
			) );
		}
		*/
		
		# format multi-brand items
		#Brand
		$data_brands = app_brands_data( null );
		if ($_rs_data_project['multibrand']=="YES") {
			$_data_brand_arr = explode("::",$_rs_data_project['brand']);
			#Brand
			$_data_brand = '';
			foreach($_data_brand_arr AS $_key => $_data) {
				$_data_brand .= $data_brands[$_data_brand_arr[$_key]]['display_name'].', ';
			}
			$_data_brand = substr($_data_brand,0,-2);
			#APN
			$data_apn_all = app_apns_data(null);			
			$_data_apn_arr = explode("::",$_rs_data_project['mb_apn_id']);
			$_data_apn = '';
			foreach($_data_apn_arr AS $_key => $_data) {
				$_data_apn .= $data_brands[$_data_brand_arr[$_key]]['display_name'].": ".$data_apn_all[$_data]['apn_name']."\n";
			}
			$_data_apn = substr($_data_apn,0,-1);
			#TA-Date		
			$_data_ta_date_arr = explode("::",$_rs_data_project['mb_expected_date']);
			$_data_ta_date = '';
			foreach($_data_ta_date_arr AS $_key => $_data) {
				$_data_ta_date .= $data_brands[$_data_brand_arr[$_key]]['display_name'].": ".$_data."\n";
			}
			$_data_ta_date = substr($_data_ta_date,0,-1);
		}
		else {
			$_data_apn = $_rs_data_project['apn_name'];
			$_data_ta_date = $_rs_data_project['expected_date'];
			$_data_brand = $_rs_data_project['brand'];
		}
		
		
		# Row, Col, Content, Data type , Format , personalized format (for excel), add comments, field name (for XML export)
		$this->_row_data = array(		
			array( 2, 0, string_get_word('Tier'),					'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 2, 1, $_rs_data_project['tier_name'],	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 3, 0, string_get_word('Project Name'),		'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 3, 1, $_rs_data_project['project_name'],	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 4, 0, string_get_word('Vendor'),					'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 4, 1, $_rs_data_project['vendor_name'],	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 5, 0, string_get_word('Model Name / Number'),'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 5, 1, $_rs_data_project['model_name'],				'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 6, 0, string_get_word('OEM Codename'),		'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 6, 1, $_rs_data_project['oem_codename'],	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 7, 0, string_get_word('MSA Signed'),	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 7, 1, $_rs_data_project['msa'],			'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 8, 0, string_get_word('NDA Signed'),	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 8, 1, $_rs_data_project['nda'],			'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 9, 0, string_get_word('Type of Project'),			'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 9, 1, $_rs_data_project['project_type_name'],	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 10, 0, string_get_word('Device Type'),		'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 10, 1, $_rs_data_project['device_type'],	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 11, 0, string_get_word('Project Details'),	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 11, 1, $_rs_data_project['details'],				'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			/* Move to another column */
			array( 2, 2, string_get_word('Application Platform'),	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 2, 3, $_rs_data_project['app_platform_name'],			'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 3, 2, string_get_word('APN'),				'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 3, 3, $_data_apn,	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 4, 2, string_get_word('Expected TA Date'),	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 4, 3, $_data_ta_date,	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 5, 2, string_get_word('Multibrand'),		'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 5, 3, $_rs_data_project['multibrand'],	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 6, 2, string_get_word('Certification Reuse'),	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 6, 3, $_rs_data_project['certification_reuse'],'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 7, 2, string_get_word('Brand'),		'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 7, 3, $_data_brand,	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 8, 2, string_get_word('DDR Assessment Results'),					'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 8, 3, $_rs_data_project['ddr_name'],	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),
			
			array( 9, 2, string_get_word('Maintenance Release Type'),	'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', $this->GetFormat( 'category_title' ), null, 'project_name' ),
			array( 9, 3, $_rs_data_project['release_type'],						'_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'project_name' ),			
		);		
		
		/*
		#Create first worksheet (Summary)
		$this->worksheet = $this->workbook->addWorksheet( string_get_word('Project Summary') );
		#Set document title (project, etc)
		$this->worksheet->writeString( 0, 0, $_rs_data_project['project_name'], $this->workbook->addFormat( $this->GetFormat( 'project_title' ) ) );
		$this->worksheet->setMerge(0,0,1,3);
		#Create all rows! this is where the fun begins
		#Col / Width
		$this->worksheet->setColumn( 0,4,25 );
		*/
		//$styles4 = array( ['font-style'=>'bold']);
		//, $row_options = array('height'=>30,'wrap_text'=>true));
		//$styles1 = array( 'font'=>'Arial','font-size'=>10,'font-style'=>'bold', 'fill'=>'#eee', 'halign'=>'center', 'border'=>'left,right,top,bottom');
		$header = array(
			$_rs_data_project['project_name']=>"string",
			"col2"=>"string",
			"col3"=>"string",
			"col4"=>"string",
		);
		//$this->workbook->writeSheetHeader('Project Summary', $header, $col_options = ['widths'=>[30,30,30,30]] );
		$this->workbook->writeSheetHeader('Project Summary', $header, array('widths'=>[30,30,30,30],'font-style'=>'bold','font-size'=>14 ));
		$this->workbook->markMergedCell('Project Summary', $start_row=0, $start_col=0, $end_row=0, $end_col=3);
		/**
		*
		*/
		#build row into array
		$_row_arr = array();
		foreach( $this->_row_data as $_info ){			
			#
			$_row = $_info[0];
			$_col = $_info[1];
			$_content = $_info[2];
			$_data_type = $_info[3];
			$_format = $_info[4];
			$_format_extended = $_info[5];
			$_comment = $_info[6];
			
			/*
			#Set the right format
			if( !$_format_extended && $_format){
				$_format = $this->format[ $_format ];
			}else{
				#Attempts to create the format if it does not exists
				if( !$this->format[ $_col ] ){
					$this->format[ $_col ] =& $this->workbook->addFormat( $_format_extended );
				}
				$_format = $this->format[ $_col ];
			}
			*/
			#Clean data				
			$_content = string_unclean_value( $_content );
			#change html <br> back to \n character
			$_content = str_replace("<br>","\n",$_content);
			#If no content just print a blank cell
			if( empty($_content) || trim($_content)==='' ){
				//$this->worksheet->writeBlank( $_row, $_col, null );
				$_row_arr[$_row][$_col] = '';
			}else{
				/*
				switch( $_data_type ){ #data type
					case( _EXPORT_DT_NUMBER ):
						$this->worksheet->writeNumber( $_row, $_col, $_content,$_format );
					break;
					case( '_EXPORT_DT_STRING' ):
						$this->worksheet->writeString( $_row, $_col, $_content,$_format );
					break;
					case( _EXPORT_DT_EMAIL ):
						$this->worksheet->writeString( $_row, $_col, $_content,$_format );
					break;
					case( _EXPORT_DT_YESNO ):
						$this->worksheet->writeString( $_row, $_col, $_content,$_format );
					break;
					case( _EXPORT_DT_URL ):
						$this->worksheet->writeUrl( $_row, $_col, $_content,$_format );
					break;
					case( _EXPORT_DT_FORMULA ):
						$this->worksheet->writeFormula( $_row, $_col, $_content,$_format );
					break;
					case( _EXPORT_DT_NOTE ):
						$this->worksheet->writeNote( $_row, $_col, $_content );
					break;
					default:
						$this->worksheet->write( $_row, $_col, $_content,$_format );
					break;
				}
				*/
				$_row_arr[$_row][$_col] = $_content;
			}
			#Add a comment?
			if( $_comment ){
				//$this->worksheet->writeNote( $this->row,$this->col,$comment );
			}
		}
		
		#write all rows to the sheet
		foreach($_row_arr AS $_row => $_row_data) {
			$styles = array( ['font-style'=>'bold'],['wrap_text'=>true],['font-style'=>'bold'],['wrap_text'=>true]);
			#write row to worksheet
			$this->workbook->writeSheetRow('Project Summary', $_row_data,$styles);
		}
		
		
		#Worksheet properties
		//$this->worksheet->setLandscape();
		
		#Create seconde worksheet (Device Specs)
		$this->_fields_headers = array(
			'ID' 					=> array( 30	,30 ,'integer'),
			'Category' 		=> array( 200	,180 ,'string'),
			'Item' 				=> array( 250	,200 ,'string'),
			'Description'	=> array( 300	,200 ,'string'),
			'Value' 			=> array( 200	,200 ,'string'),
			'Comments' 		=> array( 250	,200 ,'string'),
		);		
		/*
		$this->worksheet = $this->workbook->addWorksheet( string_get_word('Device Specs') );		
		$this->SetHeaderRows();
		$this->SetFreeze();
		*/
		
		$this->SetHeaderRows('Device Specs',array(1,2),array('widths'=>[10,30,30,30,50]));
		#
		$_fields = 'i.properties AS original_properties,pitem.item_id,pitem.item_name,pitem.category_name,pitem.description AS project_values,pitem.item_description';
		$_sql_where = $_sql_sort = $_sql_offset = $_sql_limit = '';
		$_sql_where	= ' enabled = 1 AND c.tab IN (\'Device Specification\') AND i.tiers & ' . (int)$_rs_data_project['bits'] . ' AND i.platforms & ' . (int)$_rs_data_project['platform_bits'];
		$_sql_sort 	= 'c.tab_order,c.category_order,i.item_order';
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$_data_categories_items = app_projects_items_data( $_project_id,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset, 0, $_fields );
		#
		$this->_row_data = array();
		
		#look for IC approval field by name
		$data_ic_approval_bands = array();
		foreach( $_data_categories_items as $_id => $_data ){
			if ($_data['item_name']=="IC Approval") {
				$_item_values				= json_decode( $_data['project_values'] );
				$data_ic_approval_bands = explode(",",$_item_values->cols->col_1->selected_value);
			}
		}
		
		foreach( $_data_categories_items as $_id => $_data ){
			#
			$_item_id 					= $_data['item_id'];
			$_category_name 		= $_data['category_name'];
			$_item_name 				= $_data['item_name'];
			$_item_description	= $_data['item_description'];
			$_item_values				= json_decode( $_data['project_values'] );
			$_item_properties		= json_decode( $_data['original_properties'] );
			$_item_value				= $_item_values->cols->col_1->selected_value;
			$_item_comment			= $_item_values->cols->col_2->selected_value;
			
			/**
			* check if it is CA_bands item
			*/
			if ($_item_properties->col_1->var_type=='option_ca_bands') {
				if ($_item_value->CA_counter == 'Not Applicable') {
					$_item_value = 'Not Applicable';
				}
				else {
			
					# get bands table
					$_lte_bands = app_get_field_type('bands_lte_id',null,'array');
					$_CA_str = '';
					foreach($_item_value->CA_selector AS $_id => $_data) {
						#check b1-b3, if not 'Not Applicable', display in string format
						#display bandwidth info as well
						
						#b1
						$_b1_band = $_lte_bands[$_data->b1];
						if ($_b1_band != 'Not Applicable ( Not Applicable )') {
							$_CA_str .= 'CA#'.$_id.' - PCC:'.$_b1_band.' BW:'.$_data->bw1;
						}
						
						#b2
						$_b2_band = $_lte_bands[$_data->b2];
						if ($_b2_band != 'Not Applicable ( Not Applicable )') {
							$_CA_str .= ' / SCC:'.$_b2_band.' BW:'.$_data->bw2;
						}
						
						#b3
						$_b3_band = $_lte_bands[$_data->b3];
						if ($_b3_band != 'Not Applicable ( Not Applicable )') {
							$_CA_str .= ' / SCC:'.$_b3_band.' BW:'.$_data->bw3;
						}
						
						$_CA_str .= ', ';
					}
					$_CA_str = substr($_CA_str,0,-2);
					$_item_value = $_CA_str;
				}
			}
			elseif($_item_properties->col_1->var_type=='option_brands') {				
				$_values = json_decode($_item_value,true);
				
				$_str = array();
				//single brand or multibrand entry?
				if ($_values===false OR empty($_values)) {
					$_str = $_item_value;
				}
				else {
					$_temp = app_get_field_type( 'brands','', 'array' );
		
					foreach($_values AS $_brand_name => $_selected_value) {
						if (trim($_selected_value) !='')
							$_str[] = $_temp[$_brand_name]['display_name'].': '.$_selected_value;
					}
					
					$_str = implode(', ',$_str);
				}
														
				$_item_value = $_str;
			}
			
			/**
			* special fields with multiple values
			*/
			if( $_item_properties->col_1->var_type =='option_lte_max_bandwidth') {	//LTE Max bandwidth
				$_temp_ary = app_get_field_type( $_item_properties->col_1->source, null, 'array' );
				$_temp_value = '';

				foreach( $_item_value as $_t_id => $_t_value )
				{
					if( in_array($_t_id,$data_ic_approval_bands) )
						$_temp_value .= $_temp_ary[$_t_id].': '.$_t_value . ', ';
				}
				$_item_value = preg_replace( '/, $/','', $_temp_value );
			}
			elseif( $_item_properties->col_1->var_type =='option_multiple_id') {	//multiselect by ID
				$_temp_ary = app_get_field_type( $_item_properties->col_1->source, null, 'array' );
				$_temp_value = '';
				$_item_value = explode(",",$_item_value);

				foreach( $_temp_ary as $_t_id => $_t_value )
				{
					if( in_array($_t_id,$_item_value) )
						$_temp_value .= $_t_value . ', ';
				}
				$_item_value = preg_replace( '/, $/','', $_temp_value );
			}
			elseif( (bool)$_item_properties->col_1->bit_compare ===true ){ 	//If we need bit comparison we search the selected values.... 
				$_temp_ary = app_get_field_type( $_item_properties->col_1->source, null, 'array' );
				$_temp_value = '';
				foreach( $_temp_ary as $_t_id => $_t_value )
				{
					if( $_t_id & (int)$_item_value )
						$_temp_value .= $_t_value . ', ';
				}
				$_item_value = preg_replace( '/, $/','', $_temp_value );
			}
			# Content => Data type , Format , personalized format (for excel), add comments, field name (for XML export)
			$this->_row_data[ $_item_id ] = array(
				array($_item_id						,	'_EXPORT_DT_NUMBER' , '_EXPORT_FORMAT_C', null, null, 'item_id' ),
				array($_category_name			, '_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'category_name' ),
				array($_item_name					, '_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'item_name' ),
				array($_item_description	, '_EXPORT_DT_STRING'	, '_EXPORT_FORMAT_L', null, null, 'item_description' ),
				array($_item_value				, '_EXPORT_DT_STRING'	, '_EXPORT_FORMAT_L', null, null, 'item_value' ),
				array($_item_comment			, '_EXPORT_DT_STRING'	, '_EXPORT_FORMAT_L', null, null, 'item_comment' )
			);
		}
		/**
		*
		*/
		#Create all rows! this is where the fun begins
		$this->col = 0;
		$this->row = 1;
		foreach( $this->_row_data as $_id => $_data ){
			#build row into array
			$_row_arr = array();
				
			$this->col = 0;
			#
			foreach( $_data as $_index => $_properties ){
		
				#
				$content = $_properties[0];
				$type = $_properties[1];
				$format = $_properties[2];
				$format_extended = $_properties[3];
				$comment = $_properties[4];
				/*
				#Set the right format
				if( !$format_extended && $format){
					$format = $this->format[ $format ];
				}else{
					#Attempts to create the format if it does not exists
					if( !$this->format[ $this->col ] ){
						$this->format[ $this->col ] =& $this->workbook->addFormat( $format_extended );
					}
					$format = $this->format[ $this->col ];
				}
				*/
				#Clean data				
				$content = string_unclean_value( $content );
				#If no content just print a blank cell
				if( empty($content) || trim($content)==='' ){
					//$this->worksheet->writeBlank( $this->row,$this->col,null );
					$_row_arr[$this->col] = '';
				}else{
					/*
					switch( $type ){ #data type
						case( _EXPORT_DT_NUMBER ):
							$this->worksheet->writeNumber( $this->row,$this->col,$content,$format );
						break;
						case( '_EXPORT_DT_STRING' ):
							$this->worksheet->writeString( $this->row,$this->col,$content,$format );
						break;
						case( _EXPORT_DT_EMAIL ):
							$this->worksheet->writeString( $this->row,$this->col,$content,$format );
						break;
						case( _EXPORT_DT_YESNO ):
							$this->worksheet->writeString( $this->row,$this->col,$content,$format );
						break;
						case( _EXPORT_DT_URL ):
							$this->worksheet->writeUrl( $this->row,$this->col,$content,$format );
						break;
						case( _EXPORT_DT_FORMULA ):
							$this->worksheet->writeFormula( $this->row,$this->col,$content,$format );
						break;
						case( _EXPORT_DT_NOTE ):
							$this->worksheet->writeNote( $this->row,$this->col,$content );
						break;
						default:
							$this->worksheet->write( $this->row,$this->col,$content,$format );
						break;
					}
					*/
					$_row_arr[$this->col] = $content;
				}
				#Add a comment?
				if( $comment ){
					//$this->worksheet->writeNote( $this->row,$this->col,$comment );
				}
				# Get new column
				$this->col++;
			}			
			#write row to worksheet
			$this->workbook->writeSheetRow('Device Specs', $_row_arr);
				
			$this->row++;
		}		
		#Create third worksheet (Scope Matrix)
		$this->col = 0;
		$this->row = 1;
		$this->_fields_headers = array(
			'ID' 					=> array( 30	,30 ,'integer'),
			'Category' 		=> array( 200	,180 ,'string'),
			'Item' 				=> array( 250	,200 ,'string'),
			'Value' 			=> array( 200	,200 ,'string'),
			'Comments' 		=> array( 250	,200 ,'string'),
		);		
		/*
		$this->worksheet = $this->workbook->addWorksheet( string_get_word('Scope Matrix') );		
		$this->SetHeaderRows();
		$this->SetFreeze();
		*/
		$this->SetHeaderRows('Scope Matrix',array(1,2));
		#
		$_fields = 'pitem.item_id,pitem.item_name,pitem.category_name,pitem.description AS project_values,pitem.item_description';
		$_sql_where = $_sql_sort = $_sql_offset = $_sql_limit = '';
		$_sql_where	= ' enabled = 1 AND c.tab IN (\'Scope Matrix\') AND i.tiers & ' . (int)$_rs_data_project['bits'] . ' AND i.platforms & ' . (int)$_rs_data_project['platform_bits'];
		$_sql_sort 	= 'c.tab_order,c.category_order,i.item_order';
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$_data_categories_items = app_projects_items_data( $_project_id,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset, 0, $_fields );
		#
		$this->_row_data = array();
		foreach( $_data_categories_items as $_id => $_data ){
			#
			$_item_id 					= $_data['item_id'];
			$_category_name 		= $_data['category_name'];
			$_item_name 				= $_data['item_name'];
			$_item_description	= $_data['item_description'];
			$_item_values				= json_decode( $_data['project_values'] );
			$_item_value				= $_item_values->cols->col_1->selected_value;
			$_item_comment			= $_item_values->cols->col_2->selected_value;
			# Content => Data type , Format , personalized format (for excel), add comments, field name (for XML export)
			$this->_row_data[ $_item_id ] = array(
				array($_item_id						,	'_EXPORT_DT_NUMBER , _EXPORT_FORMAT_C', null, null, 'item_id' ),
				array($_category_name			, '_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'category_name' ),
				array($_item_name					, '_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'item_name' ),
				array($_item_value				, '_EXPORT_DT_STRING'	, '_EXPORT_FORMAT_L', null, null, 'item_value' ),
				array($_item_comment			, '_EXPORT_DT_STRING'	, '_EXPORT_FORMAT_L', null, null, 'item_comment' )
			);
		}
		/**
		*
		*/
		#Create all rows! this is where the fun begins
		foreach( $this->_row_data as $_id => $_data ){
			#build row into array
			$_row_arr = array();
			
			$this->col = 0;
			#
			foreach( $_data as $_index => $_properties ){
				#
				$content = $_properties[0];
				$type = $_properties[1];
				$format = $_properties[2];
				$format_extended = $_properties[3];
				$comment = $_properties[4];
				/*
				#Set the right format
				if( !$format_extended && $format){
					$format = $this->format[ $format ];
				}else{
					#Attempts to create the format if it does not exists
					if( !$this->format[ $this->col ] ){
						$this->format[ $this->col ] =& $this->workbook->addFormat( $format_extended );
					}
					$format = $this->format[ $this->col ];
				}
				*/
				#Clean data				
				$content = string_unclean_value( $content );
				#If no content just print a blank cell
				if( empty($content) || trim($content)==='' ){
					//$this->worksheet->writeBlank( $this->row,$this->col,null );
					$_row_arr[$this->col] = '';
				}else{
					/*
					switch( $type ){ #data type
						case( _EXPORT_DT_NUMBER ):
							$this->worksheet->writeNumber( $this->row,$this->col,$content,$format );
						break;
						case( '_EXPORT_DT_STRING' ):
							$this->worksheet->writeString( $this->row,$this->col,$content,$format );
						break;
						case( _EXPORT_DT_EMAIL ):
							$this->worksheet->writeString( $this->row,$this->col,$content,$format );
						break;
						case( _EXPORT_DT_YESNO ):
							$this->worksheet->writeString( $this->row,$this->col,$content,$format );
						break;
						case( _EXPORT_DT_URL ):
							$this->worksheet->writeUrl( $this->row,$this->col,$content,$format );
						break;
						case( _EXPORT_DT_FORMULA ):
							$this->worksheet->writeFormula( $this->row,$this->col,$content,$format );
						break;
						case( _EXPORT_DT_NOTE ):
							$this->worksheet->writeNote( $this->row,$this->col,$content );
						break;
						default:
							$this->worksheet->write( $this->row,$this->col,$content,$format );
						break;
					}
					*/
					$_row_arr[$this->col] = $content;
				}
				#Add a comment?
				if( $comment ){
					//$this->worksheet->writeNote( $this->row,$this->col,$comment );
				}
				# Get new column
				$this->col++;
			}			
			#write row to worksheet
			$this->workbook->writeSheetRow('Scope Matrix', $_row_arr);
			
			$this->row++;
		}	
		#Create fourth worksheet (TRP)
		$this->col = 0;
		$this->row = 1;
		$this->_fields_headers = array(
			'ID' 					=> array( 30	,30 ,'integer'),
			'Category' 		=> array( 200	,180 ,'string'),
			'Item' 				=> array( 250	,200 ,'integer'),
			'Value' 			=> array( 200	,200 ,'integer'),
			#'Comments' 		=> array( 250	,200 ),
		);		
		/*
		$this->worksheet = $this->workbook->addWorksheet( string_get_word('TRP') );		
		$this->SetHeaderRows();
		$this->SetFreeze();
		*/
		$this->SetHeaderRows('TRP',array(1,2));
		#
		$_fields = 'pitem.item_id,pitem.item_name,pitem.category_name,pitem.description AS project_values,pitem.item_description';
		$_sql_where = $_sql_sort = $_sql_offset = $_sql_limit = '';
		$_sql_where	= ' enabled = 1 AND c.tab IN (\'TRP\') AND i.tiers & ' . (int)$_rs_data_project['bits'] . ' AND i.platforms & ' . (int)$_rs_data_project['platform_bits'];
		$_sql_sort 	= 'c.tab_order,c.category_order,i.item_order';
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$_data_categories_items = app_projects_items_data( $_project_id,$_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset, 0, $_fields );
		#
		$this->_row_data = array();
		foreach( $_data_categories_items as $_id => $_data ){
			#
			$_item_id 					= $_data['item_id'];
			$_category_name 		= $_data['category_name'];
			$_item_name 				= $_data['item_name'];
			$_item_description	= $_data['item_description'];
			$_item_values				= json_decode( $_data['project_values'] );
			$_item_value				= $_item_values->cols->col_1->selected_value;
			$_item_comment			= $_item_values->cols->col_2->selected_value;
			# Content => Data type , Format , personalized format (for excel), add comments, field name (for XML export)
			$this->_row_data[ $_item_id ] = array(
				array($_item_id						,	'_EXPORT_DT_NUMBER' , '_EXPORT_FORMAT_C', null, null, 'item_id' ),
				array($_category_name			, '_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'category_name' ),
				array($_item_name					, '_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'item_name' ),
				array($_item_value				, '_EXPORT_DT_STRING'	, '_EXPORT_FORMAT_L', null, null, 'item_value' ),
				#array($_item_comment			, '_EXPORT_DT_STRING'	, '_EXPORT_FORMAT_L', null, null, 'item_comment' )
			);
		}
		/**
		*
		*/
		#Create all rows! this is where the fun begins
		foreach( $this->_row_data as $_id => $_data ){
			#build row into array
			$_row_arr = array();
			
			$this->col = 0;
			#
			foreach( $_data as $_index => $_properties ){
				#
				$content = $_properties[0];
				$type = $_properties[1];
				$format = $_properties[2];
				$format_extended = $_properties[3];
				$comment = $_properties[4];
				/*
				#Set the right format
				if( !$format_extended && $format){
					$format = $this->format[ $format ];
				}else{
					#Attempts to create the format if it does not exists
					if( !$this->format[ $this->col ] ){
						$this->format[ $this->col ] =& $this->workbook->addFormat( $format_extended );
					}
					$format = $this->format[ $this->col ];
				}
				*/
				#Clean data				
				$content = string_unclean_value( $content );
				#If no content just print a blank cell
				if( empty($content) || trim($content)==='' ){
					//$this->worksheet->writeBlank( $this->row,$this->col,null );
					$_row_arr[$this->col] = '';
				}else{
					/*
					switch( $type ){ #data type
						case( _EXPORT_DT_NUMBER ):
							$this->worksheet->writeNumber( $this->row,$this->col,$content,$format );
						break;
						case( '_EXPORT_DT_STRING' ):
							$this->worksheet->writeString( $this->row,$this->col,$content,$format );
						break;
						case( _EXPORT_DT_EMAIL ):
							$this->worksheet->writeString( $this->row,$this->col,$content,$format );
						break;
						case( _EXPORT_DT_YESNO ):
							$this->worksheet->writeString( $this->row,$this->col,$content,$format );
						break;
						case( _EXPORT_DT_URL ):
							$this->worksheet->writeUrl( $this->row,$this->col,$content,$format );
						break;
						case( _EXPORT_DT_FORMULA ):
							$this->worksheet->writeFormula( $this->row,$this->col,$content,$format );
						break;
						case( _EXPORT_DT_NOTE ):
							$this->worksheet->writeNote( $this->row,$this->col,$content );
						break;
						default:
							$this->worksheet->write( $this->row,$this->col,$content,$format );
						break;
					}
					*/
					$_row_arr[$this->col] = $content;
				}
				#Add a comment?
				if( $comment ){
					//$this->worksheet->writeNote( $this->row,$this->col,$comment );
				}
				# Get new column
				$this->col++;
			}			
			#write row to worksheet
			$this->workbook->writeSheetRow('TRP', $_row_arr);
			
			$this->row++;
		}
		/*
		#
		ExportMain::SetHeader();
		ExportMain::SetFooter();	
		ExportMain::SetGrid();
		ExportMain::SetMargins_TB();
		ExportMain::SetMargins_LR();
		//$this->SetFreeze();
		*/
		
		if( !(bool)http_get_var( _Q_VAR_AJAX ) )
		{
			//$this->workbook->send( str_replace(' ','',$this->_file_name) );
			$filePath = tempnam(sys_get_temp_dir(), 'export_charter');		
			$this->workbook->writeToFile($filePath);

			if ($filePath) {
				header('Content-Description: File Transfer');
				header('Content-Type: application/octet-stream');
				header('Content-Disposition: attachment; filename="'.basename($this->_file_name).'"');
				header('Expires: 0');
				header('Cache-Control: must-revalidate');
				header('Pragma: public');
				header('Content-Length: ' . filesize($filePath));
				readfile($filePath);
				unlink($filePath);
			}
		}else{
		}
		//$this->workbook->close();
		$this->_success = true;
		$this->_message = string_get_word('export_file_exported_excel');		
		if( (bool)http_get_var( _Q_VAR_AJAX ) )
		{
			$this->_return = http_json_return( $this->_success,$this->_message,array('download_url'=>$this->_file_name), false );
		}else{
			return true;
		}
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
		#Field array format is: field_title[dictionary tag]  => EXCEL column width[in pixels], PDF column width[in pixels]
		$this->_fields_headers = array(	);
		return true;
	}
	/**
	* Gets Data
	*
	* All the information for filters and searches is retrieve from the page where the file is called
	*
	*/
	function GetData (){		
		return true;
	}
	/**
	* Returns an array with the format options
	*
	* This will replace the standard format from the parent class. The pallete is defined in the main window
	*/
	private function GetFormat( $field ){
		switch( $field ){
			case( 'category_title' ):
				return array(
					'Align' => 'left',
					'Bold' 	=> 1
				);
			break;
			case( 'project_title' ):
				return array(
					'Size' => 14,
					'Align' => 'left',
					'Bold' 	=> 1
				);
			break;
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