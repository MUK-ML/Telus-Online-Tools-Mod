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
	public $_worksheet_name = 'lte_bands';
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
	private $_file_name_excel = 'lte_bands';
	/**
	 * Constructor
	 * @return void
	 */
	function __construct( $_module='', $_action='', $_id=0, $_export_type='', $_ajax='' ){
		global $preferences,$Session;
		#Set class vars
		$this->module = (!empty($_module)) ? $_module : http_get_var(_Q_VAR_MODULE); 
		$this->action = (!empty($_action)) ? $_action : http_get_var(_Q_VAR_ACTION);	

		$_export_type = (!empty( $_export_type )) ? http_set_var( _Q_VAR_EXPORT_TYPE, $_export_type ) : http_get_var(_Q_VAR_EXPORT_TYPE);
		$_ajax = (!empty( $_ajax )) ? http_set_var( _Q_VAR_AJAX, $_ajax ) : http_get_var( _Q_VAR_AJAX );
				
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
		/*
		[Band #]
		[LTE Band]
		[MIMO]
		*/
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
		foreach( array( _EXPORT_FORMAT_C,_EXPORT_FORMAT_L,_EXPORT_FORMAT_R ) as $align ){
			$this->format[ $align ] =& $this->workbook->addFormat( array(
				'Size' 		=> 8,
				'TextWrap'=> 1,
				'Align' 	=> (string)$align
			) );
		}
		*/
		
		#parse json string into proper array format
		$data_json = json_decode($_POST['lte_bands_json'],true);

		#check if we have valid json data?
		if (!isset($data_json['num_of_bands']) or $data_json['num_of_bands']==0) {
			#if no data, we only setup the header rows with 5 MIMO columns
			#Create worksheet (LTE Bands Table)
			$this->_fields_headers = array(
				'Band #' 					=> array( 50	,30 , 'integer'),
				'LTE Band' 					=> array( 150	,180 , 'string'),
				'MIMO' 						=> array( 100	,200 , 'string'),
			);
			
			//$this->worksheet = $this->workbook->addWorksheet( string_get_word('LTE Bands') );		
			//$this->SetHeaderRows();
			//$this->SetFreeze();
			$this->SetHeaderRows($this->_worksheet_name,$this->_freeze);
		}
		else {
		
			#Create worksheet (LTE Bands Table)
			$this->_fields_headers = array(
				'Band #' 					=> array( 50	,30 , 'integer'),
				'LTE Band' 					=> array( 150	,180 , 'string'),
				'MIMO' 						=> array( 100	,200 , 'string'),
			);	
			
			//$this->worksheet = $this->workbook->addWorksheet( string_get_word('LTE Bands') );		
			//$this->SetHeaderRows();
			//$this->SetFreeze();
			$this->SetHeaderRows($this->_worksheet_name,$this->_freeze);
			
			#format row data
			$this->_row_data = array();
			
			foreach( $data_json['LTE_bands_final'] as $_id => $_data ){
				# Content => Data type , Format , personalized format (for excel), add comments, field name (for XML export)
				$this->_row_data[ $_id ] = array(
					array($_data['band_num']				, '_EXPORT_DT_NUMBER' , '_EXPORT_FORMAT_C', null, null, 'band_num' ),
					array($_data['band_name']				, '_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'band_name' ),
					array($_data['mimo']					, '_EXPORT_DT_STRING' , '_EXPORT_FORMAT_L', null, null, 'mimo' ),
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
					#Clean data				
					$content = string_unclean_value( $content );
					*/
					
					#If no content just print a blank cell
					if( empty($content) || trim($content)==='' ){
						//$this->worksheet->writeBlank( $this->row,$this->col,null );
						$_row_arr[] = '';
					}else{
						/*
						switch( $type ){ #data type
							case( _EXPORT_DT_NUMBER ):
								$this->worksheet->writeNumber( $this->row,$this->col,$content,$format );
							break;
							case( _EXPORT_DT_STRING ):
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
						$_row_arr[] = $content;
					}

					# Get new column
					$this->col++;
				}
				#write row to worksheet
				$this->workbook->writeSheetRow($this->_worksheet_name, $_row_arr);
				
				$this->row++;
			}		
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
			$filePath = tempnam(sys_get_temp_dir(), 'lte_bands_json');		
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