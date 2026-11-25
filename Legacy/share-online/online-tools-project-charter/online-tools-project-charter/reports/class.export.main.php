<?php
/**
* @version $Id: class.export.main.php 40 2012-11-13 16:16:37Z t864604 $
* @package AppName
* @subpackage	Modules
* Export module class
*
* This file contains methods for export module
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
class ExportMain{
	/**
	*
	*/
	var $_file_type = null;
	/**
	 * For excel workbook creation
	 * @var object
	 */
	var $workbook = null;
	/**
	 * For excel worksheet creation
	 * @var object
	 */
	var $worksheet = null;
	/**
	 * Worksheet name
	 * @var string
	 */
	var $_worksheet_name = 'Sheet Name';
	/**
	 * Header text
	 * @var string
	 */
	var $_header = '&"Tahoma,bold" %s Page &P of &N';
	/**
	 * Footer
	 * @var string
	 */
	var $_footer = 'Exported from %s -- File Hash: %s';
	/**
	 * Top/Bottom Margin
	 * @var float
	 */
	var $_margin_tb = 0.7;
	/**
	 * Left/Right Margin
	 * @var float
	 */
	var $_margin_lr = 0.4;
	/**
	 * Freezes panes
	 * @var array
	 */
	var $_freeze = array(1,1);
	/**
	 * 
	 * @var int
	 */
	var $column = 0;
	/**
	 * 
	 * @var int
	 */
	var $row = 0;
	/**
	 * File name
	 * @var string
	 */
	var $_file_name = 'filename-goes-here';
	/**
	 * File basename
	 * @var string
	 */
	var $file_basename = 'filename-goes-here';
	/**
	 * Output Folder
	 * @var string
	 */
	var $output_folder = '';
	/**
	 * File hash
	 * @var string
	 */
	var $file_hash = '';
	/**
	 * 
	 * @var array
	 */
	public $_fields_headers = array();
	/**
	 * Row data
	 * @var array
	 */
	public $_row_data = array();
	/**
	 * Grid Lines
	 * @var array
	 */
	public $_hide_grid_lines = false;
	/**
	 * Message
	 * @var array
	 */
	public $_message = '';
	/**
	 * Success
	 * @var array
	 */
	public $_success = false;
	/**
	 * PDF Object
	 * @var array
	 */
	public $pdf = null;
	/**
	 * Shows main page
	 * @return bool
	 */
	protected function Main(){
		//trigger_error("TODO: No action is defined for this function", E_USER_ERROR);	
		return;
	}
	/**
	 * Shows form page
	 * @return bool
	 */
	protected function Form(){
		trigger_error("TODO: No action is defined for this function", E_USER_ERROR);	
	}
	/**
	 * Show the main page
	 * @return bool
	 */
	protected function Save(){
		global $Session,$preferences;
		# Init vars
		$success = true;
		$message = '';		
		$http_qry_str = '';
		#Data array
		$validate = array(
			array('s',_Q_VAR_EXPORT_TYPE,'export_error_option'),
			array('s',_Q_VAR_EXPORT_MODULE,'export_error_module')
		);
		#
		if ( !http_validate_data( $validate ) ){
			$this->_message = $Session->GetMessage();
			$this->_success = false;
		}
		#
		$this->_file_type = http_get_var(_Q_VAR_EXPORT_TYPE);
		#Get fields
		$this->GetFields();		
		#Get Data
		$this->GetData();		
		#Get filename
		$this->OutputFile();
		#Begin parsing excel file
		set_time_limit(120);
		#
		switch( $this->_file_type ){
			case( config_load('export_file_excel') ):
				$this->Export2Excel();
			break;
			case( config_load('export_file_pdf') ):
				$this->Export2Pdf();
			break;
			case( config_load('export_file_csv') ):
				$this->Export2Csv();
			break;
			case( config_load('export_file_xml') ):
				$this->Export2XML();
			break;
			default:
				$this->Export2Excel();
			break;
		}
		#Headers sent? file cannot be created
		if( headers_sent() ){
			log_save( 'error',"Could not create excel file (Headers already sent).",array() );
			trigger_error("The file could not be generated, please try again later or contact the system administrator.", E_USER_ERROR);
		}
		#Audit
		system_set_audit( string_get_word( 'system_audit_export_saved' ) );
		#Return info
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			#
			switch( $this->_file_type ){
				case( config_load('export_file_excel') ):
					$this->workbook->close();
				break;
				case( config_load('export_file_pdf') ):
					$this->pdf->Output( $this->_file_name,'F' );
				break;
				case( config_load('export_file_csv') ):
					$this->OutputCsv( _EXPORT_CSV_WRITE );
				break;
				case( config_load('export_file_xml') ):
					$this->OutputXML( _EXPORT_XML_WRITE );
				break;
				default:
					trigger_error("The file type defined, please try again later or contact the system administrator.", E_USER_ERROR);
				break;
			}
			#Make any compression?
			if( $preferences['compress_download_file'] )
				$this->CompressFile();
			#
			http_json_return( $this->_success,$this->_message,array('download_url'=>$this->_file_name) );
		}else{
			if( $this->_success ){
				#Depending on the file type we send or save the document				
				switch( $this->_file_type ){
					case( config_load('export_file_excel') ):
						//$this->workbook->send( str_replace(' ','-',$this->file_basename) );
						//$this->workbook->close();
						
						$filePath = tempnam(sys_get_temp_dir(), 'export_main');		
						$this->workbook->writeToFile($filePath);	

						if ($filePath) {
							header('Content-Description: File Transfer');
							header('Content-Type: application/octet-stream');
							header('Content-Disposition: attachment; filename="'.basename(str_replace(' ','',$this->_file_name)).'"');
							header('Expires: 0');
							header('Cache-Control: must-revalidate');
							header('Pragma: public');
							header('Content-Length: ' . filesize($filePath));
							readfile($filePath);
							unlink($filePath);
						}
					break;
					case( config_load('export_file_pdf') ):
						$this->pdf->Output( str_replace(' ','-',$this->_file_name),'D' );
					break;
					case( config_load('export_file_csv') ):
						$this->OutputCsv( _EXPORT_CSV_READ );
					break;
					case( config_load('export_file_xml') ):
						$this->OutputXML( _EXPORT_XML_READ );
					break;
					default:
						$this->workbook->send( str_replace(' ','-',$this->_file_name) );
						$this->workbook->close();
					break;
				}
				exit();
			}else{
				$Session->AssignMessage( $this->_message );			
				if( $return == _PAGE_FORM )
					$this->Form();
				else				
					html_send_header( http_site_url(false,true).http_site_url_module(_MODULE_EXPORT,_Q_ACT_MAIN).http_set_query_string($http_qry_str) );
				return true;
			}
		}
		return true;
	}
	/**
	* Sets the output file, creates a folder if necessary
	*
	* @param
	* @return
	*/
	public function OutputFile(){
		#
		$this->file_basename = strtolower( Extension::GetFileName( $this->_file_type ) );
		#empty?
		if( empty( $this->file_basename ) ){
			$this->file_basename = strtolower( $this->_file_name );
		}
		#Attach hash
		$this->file_hash = substr(md5(microtime()*5*64),0,5);
		$this->file_basename .= '-'.$this->file_hash;
		#
		switch( $this->_file_type ){
			case( config_load('export_file_excel') ):
				$this->file_basename = $this->file_basename.'.xlsx';
			break;
			case( config_load('export_file_pdf') ):
				$this->file_basename = $this->file_basename.'.pdf';
			break;
			case( config_load('export_file_csv') ):
				$this->file_basename = $this->file_basename.'.csv';
			break;
			case( config_load('export_file_xml') ):
				$this->file_basename = $this->file_basename.'.xml';
			break;
		}

		#
		$this->output_folder = config_load('export_folder').'/'.( (!empty( $this->_export_folder ))?$this->_export_folder.'/':'' );
		if( !is_dir( $this->output_folder ) ){

			#Create the folder
			if( @mkdir( $this->output_folder ) ){
				$file_index = "index.html";
				$handle = @fopen( $this->output_folder.$file_index,'w' );
				@fclose($handle);
				log_save( 'debug',"Folder created for exporting",array($this->output_folder,$file_index) );
			}
		}
		#
		$this->_file_name = $this->output_folder . strtolower( $this->file_basename );

		return true;
	}	
	/**
	* Creates an excel workbook
	*/	
	private function Export2Excel(){	
		#		
		$this->OutputFile( );			
		#Create main workbook
		$this->CreateWorkbook();		
		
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
		
		
		#Create some dummy data in the meantime
		$this->worksheet = $this->workbook->addWorksheet( $this->_worksheet_name );
		*/	
		#Create headers
		//$this->SetHeaderRows();
		$this->SetHeaderRows($this->_worksheet_name,array(1,2),array('widths'=>[10,30,30,30,50]));

		#Create all rows! this is where the fun begins
		$this->col = 0;
		foreach( $this->_row_data as $id => $info ){
			#build row into array
			$_row_arr = array();
			
			$this->col = 0;
			#
			foreach( $info as $index => $properties ){
				#
				$content = $properties[0];
				$type = $properties[1];
				$format = $properties[2];
				$format_extended = $properties[3];
				$comment = $properties[4];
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
			$this->workbook->writeSheetRow($this->_worksheet_name, $_row_arr);
			
			$this->row++;
		}
		/*
		#Worksheet properties
		$this->worksheet->setLandscape();
		$this->SetHeader();
		$this->SetFooter();	
		$this->SetGrid();
		$this->SetMargins_TB();
		$this->SetMargins_LR();
		$this->SetFreeze();
		*/	
		
		$this->_success = true;
		$this->_message = string_get_word('export_file_exported_excel');
		return true;		
	}
	/**
	* Creates or defines the workbook to work with
	*/
	protected function CreateWorkBook(){
		/*
		#If we are expecting the file to be sent by ajax
		if( (bool)http_get_var(_Q_VAR_AJAX) ){
			$this->workbook = new Spreadsheet_Excel_Writer($this->_file_name);
		}else{
			$this->workbook = new Spreadsheet_Excel_Writer();
		}
		#Allows to write cells larger than 256 chars
		$this->workbook->setVersion(8);		
		$this->workbook->setCountry( (int)config_load('export_country_code') );	
		*/
		
		$this->workbook = new XLSXWriter();
		
		return true;
	}
	/**
	*
	*/
	protected function SetHeaderRows($_worksheet_name,$_freeze,$_option_arr = array()){
		#format header
		$sheet1header = array();
		
		foreach($this->_fields_headers AS $_hTxt => $_format) {
			$sheet1header[$_hTxt] = $_format[2];
		}
		
		#do we have additional options?
		$_opt_arr = array(
		'font-style'=>'bold',
		'freeze_rows'=>$_freeze[0], 
		'freeze_columns'=>$_freeze[1]
		);
		
		if (!empty($_option_arr)) {
			$_opt_arr = array_merge($_opt_arr,$_option_arr);
		}

		$this->workbook->writeSheetHeader($_worksheet_name,$sheet1header,$_opt_arr);

		/*
		$this->col = 0;			
		$col_width = 0;
		$row_width = 25;
		$row_format = $this->format['title'];
		$row_titles = array_map( "string_get_word",array_keys( $this->_fields_headers ) );
		#Write whole row for titles
		$this->worksheet->writeRow( $this->row,$this->col,$row_titles );
		#Set column properties
		foreach( $this->_fields_headers as $titles => $properties ){
			$col_width = (int)round( ( (int)$properties[0]*10 ) / 75 );#10 chars is 75px (reference)
			$this->worksheet->setColumn( $this->col,$this->col,$col_width );
			$this->col++;
		}
		#Row format
		$this->worksheet->setRow( $this->row,$row_width,$row_format );
		$this->row++;
		*/
		return true;
	}
	/**
	* Sets header
	*/
	protected function SetHeader(){
		if( method_exists( $this,'GetHeader' ) ){
			$this->GetHeader();
		}
		$this->worksheet->setHeader( sprintf($this->_header,'Exported File') );
		return true;
	}
	/**
	* Sets footer
	*
	*
	*/
	protected function SetFooter(){
		if( method_exists( $this,'GetFooter' ) ){
			$this->GetFooter();
		}
		$this->worksheet->setFooter( sprintf($this->_footer,config_load('site_application_name'),$this->file_hash) );
	}
	/**
	* Sets Grid
	*
	*
	*/
	protected function SetGrid(){
		if( method_exists( $this,'GetGrid' ) ){
			$this->GetGrid();
		}
		if( $this->_hide_grid_lines ){
			$this->worksheet->hideScreenGridlines();
		}
	}
	/**
	* Sets Top/Bottom margins
	*
	*
	*/
	protected function SetMargins_TB(){
		if( method_exists( $this,'GetMargins_TB' ) ){
			$this->GetMargins_TB();
		}
		$this->worksheet->setMargins_TB( $this->_margin_tb );
		return true;
	}
	/**
	* Sets Left/Right margins
	*
	*
	*/
	protected function SetMargins_LR(){
		if( method_exists( $this,'GetMargins_LR' ) ){
			$this->GetMargins_LR();
		}		
		$this->worksheet->setMargins_LR( $this->_margin_lr );		
		return true;
	}
	/**
	* Freezes Panes
	*
	*
	*/
	protected function SetFreeze(){
		if( method_exists( $this,'GetFreeze' ) ){
			$this->GetFreeze();
		}
		$this->worksheet->freezePanes( $this->_freeze );
		return true;
	}
	/**
	* Creates PDF file
	*/
	protected function Export2Pdf(){
		$total_width = array();
		$ctrl_var = 0;
		$this->pdf = new FPDF();
		$this->pdf->SetFont('Helvetica','B',8);
		$this->pdf->AddPage();		
		$this->PDFSetHeaderRows();				
		#Data
		$this->pdf->SetFont('Helvetica','',7);
		foreach( $this->_row_data as $id => $info ){
			#Only for one time
			if( $ctrl_var <1 ){
				foreach( array_values($info) as $index => $properties ){
					$local_align = $properties[2];
					switch( $local_align ){
						case( _EXPORT_FORMAT_C ):
							$local_align = 'C';
						break;
						case( _EXPORT_FORMAT_L ):
							$local_align = 'L';
						break;
						case( _EXPORT_FORMAT_R ):
							$local_align = 'R';
						break;
						case( _EXPORT_FORMAT_J ):
						default:
							$local_align = 'J';
						break;
					}
					$align[] = $local_align;
				}
				$ctrl_var++;
				$this->PDFSetAligns( $align );
			}
			$row = array();
			foreach( array_values($info) as $index => $properties ){
				$row[] = $properties[0];
			}
			$this->PDFRow( $row );
		}
		#Closure line
		$this->pdf->Cell( array_sum( $total_width ),0,'','T' );		
		#PDF File Properties
		$this->pdf->SetCreator( config_load('site_application_name') );
		#
		$this->_success = true;
		$this->_message = string_get_word('export_file_exported_pdf');
		return true;
	}
	/**
	*
	*/
	private function PDFSetHeaderRows(){
		#Header
		foreach( $this->_fields_headers as $titles => $properties ){
			#Validate if we really have width for PDF, no width? take excel width
			$width = empty( $properties[1] )? $properties[0]:$properties[1];
			$col_width = (int)round( ( (int)$width-5 ) / 5 );
			$total_width[] = $col_width;
			$this->pdf->Cell( $col_width,7,string_get_word( $titles ),1,0,'C' );
		}
		$this->pdf->Ln();
		$this->PDFSetWidths( $total_width );
		return true;
	}
	/**
	*
	*/
	function PDFSetWidths($w){
    //Set the array of column widths
    $this->widths=$w;
	}
	/**
	*
	*/
	function PDFSetAligns($a){
		//Set the array of column alignments
		$this->aligns=$a;
	}
	/**
	*
	*/
	function PDFRow( $data ){
    //Calculate the height of the row
    $nb=0;
    for($i=0;$i<count($data);$i++)
        $nb=max( $nb,$this->PDFNbLines( $this->widths[$i],$data[$i] ) );
    $h=5*$nb;
    //Issue a page break first if needed
    $this->PDFCheckPageBreak($h);
    //Draw the cells of the row
    for($i=0;$i<count($data);$i++){
			$w=$this->widths[$i];
			$a=isset($this->aligns[$i]) ? $this->aligns[$i] : 'L';
			//Save the current position
			$x=$this->pdf->GetX();
			$y=$this->pdf->GetY();
			//Draw the border
			$this->pdf->Rect($x,$y,$w,$h);
			//Print the text
			$this->pdf->MultiCell( $w,5,$data[$i],0,$a );
			//Put the position to the right of the cell
			$this->pdf->SetXY($x+$w,$y);
    }
    //Go to the next line
    $this->pdf->Ln($h);
	}
	/**
	*
	*/
	function PDFCheckPageBreak($h){
		//If the height h would cause an overflow, add a new page immediately
		if($this->pdf->GetY()+$h>$this->pdf->PageBreakTrigger){
			$this->pdf->AddPage($this->pdf->CurOrientation);
			$this->PDFSetHeaderRows();	
		}
	}
	/**
	*
	*/
	function PDFNbLines($w,$txt){
    //Computes the number of lines a MultiCell of width w will take
    $cw=&$this->pdf->CurrentFont['cw'];
    if($w==0)
        $w=$this->pdf->w-$this->pdf->rMargin-$this->pdf->x;
    $wmax=($w-2*$this->pdf->cMargin)*1000/$this->pdf->FontSize;
    $s=str_replace("\r",'',$txt);
    $nb=strlen($s);
    if($nb>0 and $s[$nb-1]=="\n")
      $nb--;
    $sep=-1;
    $i=0;
    $j=0;
    $l=0;
    $nl=1;
    while($i<$nb){
			$c=$s[$i];
			if($c=="\n"){
				$i++;
				$sep=-1;
				$j=$i;
				$l=0;
				$nl++;
				continue;
			}
			if($c==' ')
				$sep=$i;
			$l+=$cw[$c];
			if($l>$wmax){
				if($sep==-1){
					if($i==$j)
						$i++;
				}else{
					$i=$sep+1;
				}
				$sep=-1;
				$j=$i;
				$l=0;
				$nl++;
			}else{
				$i++;
			}
    }
    return $nl;
	}	
	/**
	* Creates a CSV file
	*
	*/	
	private function Export2Csv(){		
		#Create headers		
		$row_titles = array_map( "string_get_word",array_keys( $this->_fields_headers ) );		
		foreach( $row_titles as $title ){
			$this->output_buffer .= '"'.$title.'",';
		}
		$this->output_buffer = preg_replace('/,$/','',$this->output_buffer);
		$this->output_buffer .= "\n";
		#Create all rows! this is where the fun begins
		$this->col = 0;
		foreach( $this->_row_data as $id => $info ){
			#			
			foreach( $info as $index => $properties ){
				#
				$content = $properties[0];
				$type = $properties[1];
				#Clean data				
				$content = string_unclean_value( $content );
				#If no content just print a blank cell
				if( empty($content) || trim($content)==='' ){
					$this->output_buffer .= '"",';
				}else{
					switch( $type ){ #data type
						case( _EXPORT_DT_NUMBER ):
							$this->output_buffer .= $content.',';
						break;
						case( _EXPORT_DT_STRING ):
						case( _EXPORT_DT_EMAIL ):
						case( _EXPORT_DT_YESNO ):
						case( _EXPORT_DT_URL ):
						case( _EXPORT_DT_FORMULA ):
						case( _EXPORT_DT_NOTE ):
						default:
							$this->output_buffer .= '"'.$content.'",';
						break;
					}
				}
			}			
			$this->row++;
			$this->output_buffer = preg_replace('/,$/','',$this->output_buffer);
			$this->output_buffer .= "\n";
		}
		$this->output_buffer = preg_replace('/,$/','',$this->output_buffer);
		$this->_success = true;
		$this->_message = string_get_word('export_file_exported_csv');
		return true;		
	}
	/**
	* Outputs CSV file *
	*/
	function OutputCsv( $action=_EXPORT_CSV_WRITE ){
		#Open file export.csv.
		$file_handler = fopen ( $this->_file_name,'w' );
		#		
		fputs( $file_handler, $this->output_buffer );
		fclose( $file_handler );
		if( $action===_EXPORT_CSV_WRITE ){
			#Just save the file in hard drive
		}else{		

			header("Content-type: application/force-download"); 
			header('Content-Disposition: inline; filename="'.$this->file_basename.'"'); 
			header("Content-Transfer-Encoding: Binary"); 
			header("Content-length: ".files_get_filesize( $this->_file_name )); 
			header('Content-Type: application/excel'); 
			header('Content-Disposition: attachment; filename="'.$this->file_basename.'"');			
			
			readfile( $this->_file_name );
		}
		return true;
	}
	/**
	* Creates a XML file
	*
	*/	
	private function Export2XML(){
		#Create headers		
		$count_x = 0;
		$row_titles = array_map( "string_get_word",array_keys( $this->_fields_headers ) );		
		$this->output_buffer = '<?xml version="1.0" encoding="UTF-8" ?>'."\n";
$this->output_buffer .= '<data>'."\n";
  $this->output_buffer .= '<header>'."\n";
    foreach( $row_titles as $title ){
    $this->output_buffer .= '<name position="'.++$count_x.'">'.$title.'</name>'."\n";
    }
    $this->output_buffer .= '</header>'."\n";
  #Create all rows! this is where the fun begins
  foreach( $this->_row_data as $id => $info ){
  $this->col = 1;
  #
  $this->output_buffer .= '<row>'."\n";
    foreach( $info as $index => $properties ){
    #
    $content = $properties[0];
    $type = $properties[1];
    $field = empty($properties[5])?'field'.$this->col:$properties[5];
    $field = string_no_spaces( $field );
    #Clean data
    $content = string_unclean_value( $content );
    #If no content just print a blank cell
    if( empty($content) || trim($content)==='' ){
    $this->output_buffer .= '<'.$field.' type="'.$type.'">'.$content.'</'.$field.'>'."\n";
    }else{
    switch( $type ){ #data type
    case( _EXPORT_DT_NUMBER ):
    case( _EXPORT_DT_STRING ):
    case( _EXPORT_DT_EMAIL ):
    case( _EXPORT_DT_YESNO ):
    case( _EXPORT_DT_URL ):
    case( _EXPORT_DT_FORMULA ):
    case( _EXPORT_DT_NOTE ):
    default:
    $this->output_buffer .= '<'.$field.' type="'.$type.'">'.$content.'</'.$field.'>'."\n";
    break;
    }
    }
    $this->col++;
    }
    $this->row++;
    $this->output_buffer .= '</row>'."\n";
  }
  $this->output_buffer .= '</data>'."\n";
$this->_success = true;
$this->_message = string_get_word('export_file_exported_xml');
return true;
}
/**
* Outputs CSV file *
*/
function OutputXML( $action=_EXPORT_XML_WRITE ){
#Open file export.csv.
$file_handler = fopen ( $this->_file_name,'w' );
#
fputs( $file_handler, $this->output_buffer );
fclose( $file_handler );
if( $action===_EXPORT_XML_WRITE ){
#Just save the file in hard drive
}else{
header('Content-Type: text/xml');
header('Content-Disposition: attachment; filename="'.$this->file_basename.'"');
header('Content-Transfer-Encoding: binary');
readfile( $this->_file_name );
}
return true;
}
/**
* Compress a file in zip format
*
*/
private function CompressFile(){
#We need PHP 5+ for ZIPARCHIVE functions
$zip = new ZipArchive();
$file_zip_name = files_get_filename( $this->_file_name ).'.zip';
if ($zip->open( $file_zip_name, ZIPARCHIVE::CREATE)!==true ){
$this->_success = false;
$this->_message = string_get_word('export_file_cannot_open_compress');
}
#Add readme file
$zip->addFromString("readme.txt",sprintf( string_get_word('export_compress_readme'),config_load( 'site_application_name'
) ) );
#Add original file
$zip->addFile( $this->_file_name );
$zip->close();
#delete original file
unlink( $this->_file_name );
#New filename is the zip file
$this->_file_name = $file_zip_name;
return true;
}
/**
* Cleans HTML code for exporting to excel
*/
private function CleanHTMLCode( $realValue ){

$realValue = string_br2Excelnl($realValue);
$realValue = strip_tags($realValue);
$realValue = str_replace('�','"',$realValue);
$realValue = str_replace('�','"',$realValue);
$realValue = str_replace('�','\'',$realValue);

$realValue = iconv('utf-8', 'latin1', $realValue);
$realValue = preg_replace("/([\xC2\xC4])([\x80-\xBF])/e", "chr(ord('\\1')<<6&0xC0|ord('\\2')&0x3F)", $realValue); return
  $realValue; } } ?>