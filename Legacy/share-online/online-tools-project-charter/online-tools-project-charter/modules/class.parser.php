<?php
/**
* @version $Id: class.index.php 302 2017-09-20 13:52:19Z x119808 $
* @package AppName
* @subpackage	Modules
* Index module class
*
* This file contains methods for index module
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
include_once('class.storage.php');

// Load PhpSpreadsheet classes
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Reader\Xls;
use PhpOffice\PhpSpreadsheet\Reader\Ods;

require_once 'vendor/autoload.php';  // Autoload PhpSpreadsheet

/**
* Class definition
* @package AppName
* @subpackage	Modules
*/
class Parser{
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $preferences;		

		$filePath = $_FILES['files']['tmp_name'];
		if($filePath) {
			$this->scanFile($filePath);
		}
		
		/**
		* The user has access to this page?
		*/
		if( (bool)$preferences['group_preferences']['projects']['parser'] != true )
		{
			trigger_error( string_get_word( 'Sorry, you have reach a page that does not exist.'), E_USER_ERROR );
		}		
		// Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		// Load dictionaries to use
		$this->lang = file_load_dictionary( array('index'),$preferences['language'] );
		// Get the action to execute
		switch( $this->action ){
			case( 'anritsu_ca' ):
				$this->Anritsu_CA();
			break;
			case( 'upload_anritsu_ca' ):
				$this->Upload_Anritsu_CA();
			break;
			case( 'upload_ca_excel' ):
				$this->Upload_CA_Excel();
			break;
			case( 'upload_lte_band_excel' ):
				$this->Upload_LTE_Band_Excel();
			break;
			case( 'upload_nr_band_excel' ):
				$this->Upload_NR_Band_Excel();
			break;
			case( 'upload_endc_excel' ):
				$this->Upload_ENDC_Excel();
			break;
			case( 'anritsu_lte_bands' ):
				$this->Anritsu_LTE_Bands();
			break;
			case( 'anritsu_nr_bands' ):
				$this->Anritsu_NR_Bands();
			break;
			case( 'anritsu_endc_combos' ):
				$this->Anritsu_ENDC_Combos();
			break;
			case( 'anritsu_endc_combos_no_mimo' ):
				$this->Anritsu_ENDC_Combos_no_MIMO();
			break;
			case( 'anritsu_sa_combos' ):
				$this->Anritsu_SA_Combos();
			break;
			case( 'upload_anritsu_lte_bands' ):
				$this->Upload_Anritsu_LTE_bands();
			break;
			case( 'upload_anritsu_nr_bands' ):
				$this->Upload_Anritsu_NR_bands();
			break;
			case( 'upload_anritsu_sa_combos' ):
				$this->Upload_Anritsu_SA_Combos();
			break;
			case( 'upload_anritsu_endc_combos' ):
				$this->Upload_Anritsu_ENDC_Combos();
			break;
			case( 'upload_anritsu_endc_combos_no_mimo' ):
				$this->Upload_Anritsu_ENDC_Combos_no_MIMO();
			break;
			case( 'parse_log_1198' ):
				$this->Parse_Log_1198();
			break;
			case( 'parse_ca_1199' ):
				$this->Parse_CA_1199();
			break;
			case( 'parse_30_10_n66_nsa_asy_1274' ):
				$this->Parse_30_10_n66_nsa_asy_1274();
			break;
			case( 'parse_extendedBand_n77_SA_1355' ):
				$this->Parse_extendedBand_n77_SA_1355();
			break;
			case( 'parse_extendedBand_n77_NSA_1356' ):
				$this->Parse_extendedBand_n77_NSA_1356();
			break;
			case( 'parse_lte_1199' ):
			case( 'parse_lte_1203' ):
			case( 'parse_lte_1202' ):
			case( 'parse_lte_1237' ):
				$this->Parse_LTE_From_Anritsu_Log();
			break;
			case( 'parse_nr_1246' ):
				$this->Parse_NR_From_Anritsu_Log();
			break;
			case( 'parse_endc_1245_1246_1247' ): #home
			case( 'parse_endc_1279_1280_1281' ): #USA TMO
			case( 'parse_endc_1284_1285_1286' ): #USA AT&T
			case( 'parse_endc_1288_1289_1290' ): #USA Verizon
			case( 'parse_endc_1292_1293_1294' ): #USA US Cellular
			case( 'parse_endc_1296_1297_1298' ): #USA Carolina West
			case( 'parse_endc_1300_1301_1302' ): #UK
			case( 'parse_endc_1304_1305_1306' ): #Italy
			case( 'parse_endc_1308_1309_1310' ): #France
			case( 'parse_endc_1312_1313_1314' ): #Japan
			case( 'parse_endc_1316_1317_1318' ): #Australia
			case( 'parse_endc_1320_1321_1322' ): #Spain
			case( 'parse_endc_1324_1325_1326' ): #Mexico
			case( 'parse_endc_1328_1329_1330' ): #Portugal
			case( 'parse_endc_1332_1333_1334' ): #UAE
			case( 'parse_endc_1336_1337_1338' ): #Netherland
			case( 'parse_endc_1340_1341_1342' ): #Switzerland
			case( 'parse_endc_1344_1345_1346' ): #Poland
				$this->Parse_ENDC_From_Anritsu_Log();
			break;
			case( 'parse_saDL_1278' ):
				$this->Parse_saDL_From_Anritsu_Log();
			break;
			default:
				$this->Anritsu_CA();
			break;
		}
	}

	private function scanFile($filePath) {
		global $Session;

		$storage = new Storage();
		$fileScanResult = $storage->scanFileForViruses($filePath);
		if($fileScanResult['scanDetails']['isInfected'] == true) {
			$_output = array(
				'error_message' => "File is infected with virus. Upload failed.",
			);
			http_json_return( true, "", $_output, true, true );
			exit();
		}
	}

	/**
	 * 
	 * @return 
	 */
	private function Anritsu_CA(){
		global $Session,$DB,$hiddens;
		global $data_project;
		#
		include_once('functions.files.php');
		#		
		//files_delete_temp( 'uploads/temp', 120 );
		# Title
		//$Session->title = html_set_title( sprintf( string_get_word('%s'), $data_project['project_name'] ) );	
		
		#generate new CSRF token
		create_csrf_token();
		
		# Load module template
		template_load( 'parser.anritsu_ca' );
		system_garbage_collection();
		return true;		
	}
	/**
	* DONE
	*/
	function Upload_Anritsu_CA(){
		global $Session, $DB;
		//ini_set('memory_limit', '1024M'); // increase PHP memory limit to 1G
		$_success = true;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('parser',array( 'do'=>'anritsu_ca' )) );
			return true;
		}
		
		#extract filename and extension
		$name_arr = explode(".", $_FILES['files']['name']);
        $ext = array_pop($name_arr);
        $txt = implode(".", $name_arr);
		
		#check if this is valid file format
		$valid_formats = ["csv"];
		if (!in_array(strtolower($ext), $valid_formats)) {	
				
			$_output = array(
				'error_message' => "Invalid file format.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}
		
		//check mime type		
		$mime_type_match = ["text/plain","text/csv"];
		$finfo = finfo_open(FILEINFO_MIME); 
		$mime_type = explode(";",finfo_file($finfo, $_FILES['files']['tmp_name']));
		if (!in_array($mime_type[0],$mime_type_match)) {
			$_output = array(
				'error_message' => "Invalid file.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}	
		
		#check size limit
		$size_limit_mb = 8; //8MB
		$size = $_FILES["files"]["size"];
		//make sure file size is less than size limit
        if ($size > (1024*1024*$size_limit_mb) ) {
			$_output = array(
				'error_message' => "Invalid file.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}
		
		#Init upload class
		require_once ( 'class.upload.php' );
		$upload = new Upload();
		$upload->set_allowed_extensions( array( 'csv' ) );
		$file = $upload->form_upload('files');
		#
		if ($file->init_error){
			$error = $file->error[0];
		}
		#Set the max filesize
		$allowed_filesize = 8 * 1024 * 1024;
		if( $allowed_filesize )
			$file->upload->set_max_filesize( $allowed_filesize );
		#Clean the filename
		$file->clean_filename('unique_ext');
		
		#replace unique name = realname
		$file->uniqueFilename = $file->realname;
		
		#Store file in server
		if ( !$error ){
			$file_hash = md5_file( $_FILES['files']['tmp_name'] );#Hash before we move it
			$file->move_file( 'uploads/temp',true,true,0644 );
		}
		#
		if (sizeof($file->error)){
			$file->remove();
			$_message = $file->error[0];
			$_success = false;
		}
		/**
		* The file is uploaded lets parse it and include it in the database
		*/		
		if( $_success ){	
			#store all cell values in this array
			$sheet_cell_value = array();
			$rowIndex = 0;
			
			$file_to_read = $file->getFileContent();
			if($file_to_read !== FALSE){
				while(($data = fgetcsv($file_to_read)) !== FALSE){
					$rowIndex++;
					$cells = array();
					for($i = 0; $i < count($data); $i++) {
						$cells[$i] = $data[$i];
					}
					$sheet_cell_value[$rowIndex] = $cells;
				}					
				fclose($file_to_read);
				$file->remove();
			}
			
			/*
			require_once( 'PHPExcel/PHPExcel.php' );
			$inputfileType = PHPExcel_IOFactory::identify($file->destination_file);
			$objReader = PHPExcel_IOFactory::createReader($inputfileType);
			//$objReader->setReadDataOnly(true);
			$objPHPExcel = $objReader->load( $file->destination_file );
			$objWorksheet = $objPHPExcel->getSheet(0);
			
			#store all cell values in this array
			$sheet_cell_value = array();
			foreach ($objWorksheet->getRowIterator() as $row) {
				//reset the time limit counter on each row so we can work around maximum execution time limit for PHP setting.
				set_time_limit(20);
				
				#store all cell values in array
				$cellIterator = $row->getCellIterator();
				$cellIterator->setIterateOnlyExistingCells(true); // false = loops through all cells,
				$cells = array();
				foreach ($cellIterator as $cell) {
					if (trim($cell->getValue()) != '') {
						$cells[$cell->getColumn()] = $cell->getValue();
					}
				}
				$rowIndex = $row->getRowIndex ();
				$sheet_cell_value[$rowIndex] = $cells;
				##END here		
			}
			*/
			
			if (empty($sheet_cell_value)) {
				$_success = false;
			}
		}

		# Parse the received information to include it in the database safely.
		if( $_success ){			
			#do we have R13 values? if so, we only use R13
			$_final_data = $this->Anritsu_CA_R13_parsing($sheet_cell_value);

			if (empty($_final_data['CA_128']['combos'])) {
				$_final_data = $this->Anritsu_CA_parsing($sheet_cell_value);
			}
		}

		#		
		$_output = array(
			'name' 	=> $file->uploadname,
			"size" 	=> $file->filesize,
			"delete_url"	=> "#restricted",
			"delete_type"	=> "DELETE",
			"type"				=> $file->mimetype,
			"data"				=> json_encode($_final_data)
		);
		http_json_return( $_success, $_message, $_output, true, true );
	}
	/**
	* This function requires excel log saved in single layer array
	* Return array of parsed LTE data
	*/
	private function Anritsu_LTE_parsing($_excelData){
		$sheet_cell_value = $_excelData;

		##LTE Bands list##
		$_LTE_Bands_arr = array('lte_bands' => array());
		$_array_layer_level = null;
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			#did we find the first row of LTE Bands array?
			if (isset($_LTE_Bands_arr['first_row'])) {
				#find the current layer level
				if (strpos($_cell_value,"+-") !== false) {
					$_current_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+") !== false) {
					$_current_layer_level = strpos($_cell_value,"+");
				}
				else {
					#there must be a unexpected pattern in the log.  let's set it to 0 so nothing will display on the result, then someone will report this as an error.
					$_current_layer_level = 0;
				}
				
				#look for lte band 
				#"bandEUTRA ::= INTEGER (1..maxFBI[64])"
				if (strpos($_cell_value,"bandEUTRA ::= INTEGER (1..maxFBI[64])") !==false) {
					
					#extract band number
					$_band_number = str_replace("bandEUTRA ::= INTEGER (1..maxFBI[64])","",$_cell_value);
					$_band_number = (int)str_replace("]","",str_replace("[","",strstr($_band_number,"[")));

					#store the band into master array
					$_LTE_Bands_arr['lte_bands'][] = $_band_number;		
				}					
				elseif ($_current_layer_level <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}
			}
			elseif (strpos($_cell_value,"supportedBandListEUTRA ::= SEQUENCE OF SIZE(1..maxBands[64])") !== false) { #look for the first line of LTE Bands array
				#extract number of LTE bands found [x]
				$_num_of_bands = str_replace("supportedBandListEUTRA ::= SEQUENCE OF SIZE(1..maxBands[64])","",$_cell_value);
				$_num_of_bands = (int)str_replace("]","",str_replace("[","",strstr($_num_of_bands,"[")));
				
				$_LTE_Bands_arr['first_row'] = $_row;
				$_LTE_Bands_arr['num_of_bands'] = $_num_of_bands;
				
				#check array layer level for the starting line
				# case of "+-"
				if (strpos($_cell_value,"+-") !== false) {
					$_array_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+s") !== false ) {
					$_array_layer_level = strpos($_cell_value,"+s");
				}
			}
		}	
		
		##LTE Bands list END##
		
		##do we have Band 64?##
		if (in_array(64,$_LTE_Bands_arr['lte_bands'])) {
			#look for band 64 replacement band
			
			$_band_counter = 0;
			$_array_layer_level = null;
			foreach($sheet_cell_value AS $_row => $_data) {
				//$_cell_value = $_data['A'];
				$_cell_value = $_data[0];
				
				#did we find the first row of band 64 replacement array?
				if (isset($_LTE_Bands_arr['b64_first_row'])) {
					#look for lte replacement 
					#"bandEUTRA-v9e0 ::= INTEGER"
					if (strpos($_cell_value,"bandEUTRA-v9e0 ::= INTEGER") !==false) {
						#is there a replacement band?
						if (strpos($_cell_value,"OPTIONAL:Omit") ===false) {
							#extract band number
							$_band_number = str_replace("bandEUTRA-v9e0 ::= INTEGER (maxFBI-Plus1[65]..maxFBI2[256])","",$_cell_value);
							$_band_number = (int)str_replace("]","",str_replace("[","",strstr($_band_number,"[")));
							
							#check if master band list is B64 for this array position.  If yes, replace with new band name
							if ($_LTE_Bands_arr['lte_bands'][$_band_counter] == 64) {
								$_LTE_Bands_arr['lte_bands'][$_band_counter] = $_band_number;
							}
						}
						
						#increment band_counter
						$_band_counter++;
					}	
					elseif (strpos($_cell_value,"+-") <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
						break;
					}
				}
				elseif (strpos($_cell_value,"supportedBandListEUTRA-v9e0 ::= SEQUENCE OF SIZE(1..maxBands[64])") !== false) { #look for the first line of b64 replacement array		
					$_LTE_Bands_arr['b64_first_row'] = $_row;
					
					#check array layer level for the starting line
					$_array_layer_level = strpos($_cell_value,"+-");
				}
			}	
		}
		##Band 64 END##
		
		##sort LTE Band order##
		sort($_LTE_Bands_arr['lte_bands']);
		##sort LTE Band order END##
					
		##LTE Band MIMO data##
		$_CA_data = $this->Anritsu_CA_parsing($sheet_cell_value,false);
		$_CA_combos = $_CA_data['CA_128']['combos'];
		
		#go through all combos and look for MIMO data if combo only have 1 band
		foreach($_CA_combos AS $_key => $_data) {
			#only 1 band?
			if ($_data['num_of_bands']==1) {
				#does band name match any of our LTE bands?
				if (in_array($_data['band'][0]['band'],$_LTE_Bands_arr['lte_bands'])) {
					#get MIMO data and store in master array
					$_LTE_Bands_arr['MIMO'][$_data['band'][0]['band']] = $_data['band'][0]['MIMO'];
				}
			}
		}
		##LTE Band MIMO data END##

		#format array for output
		foreach($_LTE_Bands_arr['lte_bands'] AS $_key => $_data) {
			$_LTE_Bands_arr['LTE_bands_final'][$_key] = array(
				'band_num' 	=> $_key+1,
				'band_name'	=> 'B'.$_data,
				'mimo'		=> (isset($_LTE_Bands_arr['MIMO'][$_data])?$_LTE_Bands_arr['MIMO'][$_data]:"twoLayers"),
			);
		}
		
		#clean up master array
		unset($_LTE_Bands_arr['lte_bands']);
		unset($_LTE_Bands_arr['MIMO']);
		unset($_LTE_Bands_arr['b64_first_row']);					

		#add CA combo data to final json array
		$_final_data = $_LTE_Bands_arr;	
		
		return $_final_data;
	}
	/**
	* This function requires excel log saved in single layer array
	* Return array of parsed NR data
	*/
	private function Anritsu_NR_parsing($_excelData,$_show_test_data=false){
		$sheet_cell_value = $_excelData;
		
		##NR Bands list##
		$_NR_Bands_arr = array();
		$_array_layer_level = null;
		$_bw_dl_array_layer_level = null;
		$_bw_dl_array_layer_level_v1590 = null;
		$_band_position = 0;
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			#did we find the first row of NR Bands array?
			if (isset($_NR_Bands_arr['first_row'])) {
				#find the current layer level
				if (strpos($_cell_value,"+-") !== false) {
					$_current_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+") !== false) {
					$_current_layer_level = strpos($_cell_value,"+");
				}
				else {
					#there must be a unexpected pattern in the log.  let's set it to 0 so nothing will display on the result, then someone will report this as an error.
					$_current_layer_level = 0;
				}
				
				#look for NR band 
				#"bandNR ::= INTEGER (1..1024)"
				if (strpos($_cell_value,"bandNR ::= INTEGER (1..1024)") !==false) {
					#band_position increment
					$_band_position += 1;
					
					#extract band number
					$_band_number = str_replace("bandNR ::= INTEGER (1..1024)","",$_cell_value);
					$_band_number = (int)str_replace("]","",str_replace("[","",strstr($_band_number,"[")));

					#store the band into master array
					$_NR_Bands_arr['nr_bands'][$_band_position]['band'] = $_band_number;		
				}	
				elseif (strpos($_cell_value,"pusch-256QAM ::= ENUMERATED") !==false) {	#UL 256 QAM support
					if (strpos($_cell_value,"OPTIONAL:Omit") !==false) {
						#if Omit, then we hardcode it to "oneLayer"
						$_NR_Bands_arr['nr_bands'][$_band_position]['ul_256_qam'] = "Not Supported";	
					}
					else {
						$_NR_Bands_arr['nr_bands'][$_band_position]['ul_256_qam'] = "Supported";
					}					
				}
				elseif (strpos($_cell_value,"rateMatchingLTE-CRS ::= ENUMERATED") !==false) {	#dss support
					if (strpos($_cell_value,"OPTIONAL:Omit") !==false) {
						#if Omit, then we hardcode it to "oneLayer"
						$_NR_Bands_arr['nr_bands'][$_band_position]['dss'] = "Not Supported";	
					}
					else {
						$_NR_Bands_arr['nr_bands'][$_band_position]['dss'] = "Supported";
					}					
				}
				elseif (strpos($_cell_value,"channelBWs-DL") !==false AND strpos($_cell_value,"channelBWs-DL-v1590") === false) {	#bandwidth DL
				
					#find the array layer level for bandwidth DL
					if (strpos($_cell_value,"+-") !== false) {
						$_bw_dl_array_layer_level = strpos($_cell_value,"+-");
					}
					elseif (strpos($_cell_value,"+") !== false) {
						$_bw_dl_array_layer_level = strpos($_cell_value,"+");
					}					
				}
				elseif (strpos($_cell_value,"scs-") !==false AND !empty($_bw_dl_array_layer_level)) {	#bandwidth DL scs-
				
					#we found bandwidth DL scs row.  extract data and store in master array
					
					#extract the bits
					$_bits_str = current(explode("]",str_replace("[","",strstr($_cell_value,"["))));
					
					#do we have any enabled bits?
					if (strpos($_bits_str,"1") !==false) {
						#which scs is this? we store it into master array
						if (strpos($_cell_value,"scs-15kHz") !==false) {
							$_NR_Bands_arr['nr_bands'][$_band_position]['bw_dl']['15kHz'] = $_bits_str;
						} 
						elseif (strpos($_cell_value,"scs-30kHz") !==false) {
							$_NR_Bands_arr['nr_bands'][$_band_position]['bw_dl']['30kHz'] = $_bits_str;
						} 
						elseif (strpos($_cell_value,"scs-60kHz") !==false) {
							$_NR_Bands_arr['nr_bands'][$_band_position]['bw_dl']['60kHz'] = $_bits_str;
						}
					}
				}
				elseif ($_current_layer_level <= $_bw_dl_array_layer_level AND !empty($_bw_dl_array_layer_level)) {
					#finished bandwidthDL array.  reset position marker
					$_bw_dl_array_layer_level = null;	
				}
				elseif (strpos($_cell_value,"channelBWs-DL-v1590") !==false) {	#bandwidth DL v1590 70mHz extension
					#find the array layer level for bandwidth DL v1590
					if (strpos($_cell_value,"+-") !== false) {
						$_bw_dl_array_layer_level_v1590 = strpos($_cell_value,"+-");
					}
					elseif (strpos($_cell_value,"+") !== false) {
						$_bw_dl_array_layer_level_v1590 = strpos($_cell_value,"+");
					}	
				}
				elseif (strpos($_cell_value,"VERSION-BRACKETS5 ::= SEQUENCE OPTIONAL:Omit") !==false) {	#AsymetricBCS Omit
					$_NR_Bands_arr['nr_bands'][$_band_position]['asymetricBCS'] = "0";					
				}
				elseif (strpos($_cell_value,"asymmetricBandwidthCombinationSet ::= BIT STRING SIZE(1..32)") !==false) {	#AsymetricBCS Exist
					#extract the bits
					$_bits_str = current(explode("]",str_replace("[","",strstr($_cell_value,"["))));
					
					#find bits position that is ON "1"
					$_BCS_match = array(0);
					$_start = 0;
					while(($pos = strpos(($_bits_str),"1",$_start)) !== false) {
						$_BCS_match[] = ($pos+1);
						$_start = $pos+1; // start searching from next position.
					}
					
					#store bits info
					$_NR_Bands_arr['nr_bands'][$_band_position]['asymetricBCS'] = implode(",",$_BCS_match);	
				}
				elseif (strpos($_cell_value,"scs-") !==false AND !empty($_bw_dl_array_layer_level_v1590)) {	#bandwidth DL scs-
				
					#we found bandwidth DL scs row.  extract data and store in master array
					
					#extract the bits
					$_bits_str = current(explode("]",str_replace("[","",strstr($_cell_value,"["))));
					
					#do we have any enabled bits?
					if (strpos($_bits_str,"1") !==false) {
						#which scs is this? we store it into master array
						if (strpos($_cell_value,"scs-15kHz") !==false) {
							$_NR_Bands_arr['nr_bands'][$_band_position]['bw_dl_v1590']['15kHz'] = $_bits_str;
						} 
						elseif (strpos($_cell_value,"scs-30kHz") !==false) {
							$_NR_Bands_arr['nr_bands'][$_band_position]['bw_dl_v1590']['30kHz'] = $_bits_str;
						} 
						elseif (strpos($_cell_value,"scs-60kHz") !==false) {
							$_NR_Bands_arr['nr_bands'][$_band_position]['bw_dl_v1590']['60kHz'] = $_bits_str;
						}
					}
				}
				elseif ($_current_layer_level <= $_bw_dl_array_layer_level_v1590) {
					#finished bandwidthDL array.  reset position marker
					$_bw_dl_array_layer_level_v1590 = null;	
				}
				elseif ($_current_layer_level <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}
			}
			elseif (strpos($_cell_value,"supportedBandListNR ::= SEQUENCE OF SIZE(1..maxBands[1024])") !== false) { #look for the first line of NR Bands array
				#extract number of NR bands found [x]
				$_num_of_bands = str_replace("supportedBandListNR ::= SEQUENCE OF SIZE(1..maxBands[1024])","",$_cell_value);
				$_num_of_bands = (int)str_replace("]","",str_replace("[","",strstr($_num_of_bands,"[")));
				
				$_NR_Bands_arr['first_row'] = $_row;
				$_NR_Bands_arr['num_of_bands'] = $_num_of_bands;
				
				#check array layer level for the starting line
				# case of "+-"
				if (strpos($_cell_value,"+-") !== false) {
					$_array_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+s") !== false ) {
					$_array_layer_level = strpos($_cell_value,"+s");
				}
			}
		}	
		##NR Bands list END##
		

		##sort NR Band order##
		#sort by band number
		usort($_NR_Bands_arr['nr_bands'], function($a, $b) {
			return $a['band'] - $b['band'];
		});		
		##sort NR Band order END##

		#format array for output
		foreach($_NR_Bands_arr['nr_bands'] AS $_key => $_data) {
			$_NR_Bands_arr['NR_bands_final'][$_key] = array(
				'band_num' 		=> $_key+1,
				'band_name'		=> 'n'.$_data['band'],
				'dss'			=> $_data['dss'],
				'ul_256_qam' 	=> $_data['ul_256_qam'],
				'asymetricBCS'	=> $_data['asymetricBCS'],
			);
			
			//add in asymetricBCS for test data on standalone NR parser
			if ($_show_test_data) {
				//$_NR_Bands_arr['NR_bands_final'][$_key]['asymetricBCS'] = $_data['asymetricBCS'];
			}
			
			#do we have bw_dl for this set?
			if (isset($_data['bw_dl'])) {
				$_NR_Bands_arr['NR_bands_final'][$_key]['bw_dl'] = $_data['bw_dl'];
			}
			
			if (isset($_data['bw_dl_v1590'])) {
				$_NR_Bands_arr['NR_bands_final'][$_key]['bw_dl_v1590'] = $_data['bw_dl_v1590'];
			}
		}
		
		#clean up master array
		unset($_NR_Bands_arr['nr_bands']);
		unset($_NR_Bands_arr['first_row']);					

		#add CA combo data to final json array
		$_final_data = $_NR_Bands_arr;	
		
		#we format to tmpl friendly format friendly for bw_dl data
		#bits translation bw_dl = 5,10,15,20,25,30,40,50,60,70(v1590),80
		foreach($_final_data['NR_bands_final'] AS $_key => $_fData) {
			$_mapped_bits_arr = array();
			foreach($_fData['bw_dl'] AS $_scs_key => $_scs_bits) {
				
				#bits translation bw_dl = 5,10,15,20,25,30,35(v1590 third bit),40,45(v1590 second bit),50,60,70(v1590 first bit),80
				$_mapped_bits_arr = array(
					'scs_name' 	=> $_scs_key,
					'bw'		=> array (
						(substr($_scs_bits,0,1)=='1'?'Yes':'No'),
						(substr($_scs_bits,1,1)=='1'?'Yes':'No'),
						(substr($_scs_bits,2,1)=='1'?'Yes':'No'),
						(substr($_scs_bits,3,1)=='1'?'Yes':'No'),
						(substr($_scs_bits,4,1)=='1'?'Yes':'No'),
						(substr($_scs_bits,5,1)=='1'?'Yes':'No'),
						(substr($_fData['bw_dl_v1590'][$_scs_key],2,1)=='1'?'Yes':'No'),
						(substr($_scs_bits,6,1)=='1'?'Yes':'No'),
						(substr($_fData['bw_dl_v1590'][$_scs_key],1,1)=='1'?'Yes':'No'),
						(substr($_scs_bits,7,1)=='1'?'Yes':'No'),
						(substr($_scs_bits,8,1)=='1'?'Yes':'No'),
						(substr($_fData['bw_dl_v1590'][$_scs_key],0,1)=='1'?'Yes':'No'),
						(substr($_scs_bits,9,1)=='1'?'Yes':'No'),
					)
				);
				
				#store it in master array
				$_final_data['NR_bands_final'][$_key]['bw_dl_tmpl'][] = $_mapped_bits_arr;
				unset($_mapped_bits_arr);
			}
			
			#if we don't have bw_dl info, we insert empty array for tmpl to generate a row
			if (!isset($_fData['bw_dl'])) {
				$_final_data['NR_bands_final'][$_key]['bw_dl_tmpl'][] = array(
					'scs_name'	=> 'N/A',
					'bw'	 	=> array(
						'',
						'',
						'',
						'',
						'',
						'',
						'',
						'',
						'',
						'',
						'',
						'',
						'',
					)
				);
			}
			
			#save the number of scs used on this band
			$_final_data['NR_bands_final'][$_key]['num_of_scs'] = count($_final_data['NR_bands_final'][$_key]['bw_dl_tmpl']);
		}
		
		return $_final_data;
	}
	/**
	* This function requires excel log saved in single layer array
	* Return array of parsed EUTRA MIMO mapping data
	*/
	private function Anritsu_EUTRA_Mapping_parsing($_excelData){
		$sheet_cell_value = $_excelData;
		
		##EUTRA Mapping##
		#dl_PerCC
		$_dl_PerCC_arr = array();
		$_array_layer_level = null;
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			#did we find the first row of dl_cc array?
			if (isset($_dl_PerCC_arr['first_row'])) {
				#find the current layer level
				if (strpos($_cell_value,"+-") !== false) {
					$_current_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+") !== false) {
					$_current_layer_level = strpos($_cell_value,"+");
				}
				else {
					#there must be a unexpected pattern in the log.  let's set it to 0 so nothing will display on the result, then someone will report this as an error.
					$_current_layer_level = 0;
				}
				#look for dl_cc set
				#"supportedMIMO-CapabilityDL-MRDC-r15 ::= ENUMERATED"
				if (strpos($_cell_value,"supportedMIMO-CapabilityDL-MRDC-r15 ::= ENUMERATED") !==false) {					
					#extract mimo layer
					$_mimo_layer = str_replace("supportedMIMO-CapabilityDL-MRDC-r15 ::= ENUMERATED","",$_cell_value);
					$_mimo_layer = str_replace("] OPTIONAL:Exist","",str_replace("[","",strstr($_mimo_layer,"[")));

					#store the mimo_layer into perCC array
					$_dl_PerCC_arr[] = $_mimo_layer;		
				}	
				elseif ($_current_layer_level <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}
			}
			elseif (strpos($_cell_value,"featureSetsDL-PerCC-r15 ::= SEQUENCE OF SIZE(1..maxPerCC-FeatureSets-r15[32]) ") !== false) { #look for the first line of DL PerCC array
				#extract number of DL CC found [x]
				$_num_of_dl_cc = str_replace("featureSetsDL-PerCC-r15 ::= SEQUENCE OF SIZE(1..maxPerCC-FeatureSets-r15[32]) ","",$_cell_value);
				$_num_of_dl_cc = (int)str_replace("]","",str_replace("[","",strstr($_num_of_dl_cc,"[")));
				
				$_dl_PerCC_arr['first_row'] = $_row;
				$_dl_PerCC_arr['num_of_dl_cc'] = $_num_of_dl_cc;
				
				#check array layer level for the starting line
				# case of "+-"
				if (strpos($_cell_value,"+-") !== false) {
					$_array_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+s") !== false ) {
					$_array_layer_level = strpos($_cell_value,"+s");
				}
			}
		}		
		##dl PerCC list END##
		
		#if we found PerCC data, we try to look for featureSet data
		
		if (!empty($_dl_PerCC_arr)) {
		
			#dl_featureSet
			$_dl_featureSet_arr = array();
			$_new_set_combo = array();
			$_array_layer_level = null;
			$_max_num_of_featureSet_per_bandClass = 0;
			foreach($sheet_cell_value AS $_row => $_data) {
				//$_cell_value = $_data['A'];
				$_cell_value = $_data[0];
				
				#did we find the first row of featureSet array?
				if (isset($_dl_featureSet_arr['first_row'])) {
					#find the current layer level
					if (strpos($_cell_value,"+-") !== false) {
						$_current_layer_level = strpos($_cell_value,"+-");
					}
					elseif (strpos($_cell_value,"+") !== false) {
						$_current_layer_level = strpos($_cell_value,"+");
					}
					else {
						#there must be a unexpected pattern in the log.  let's set it to 0 so nothing will display on the result, then someone will report this as an error.
						$_current_layer_level = 0;
					}
					#look for dl_cc set
					#"featureSetPerCC-ListDL-r15 ::= SEQUENCE OF SIZE(1..maxServCell-r13[32])"
					if (strpos($_cell_value,"featureSetPerCC-ListDL-r15 ::= SEQUENCE OF SIZE(1..maxServCell-r13[32])") !==false) {					
						#extract num of featureSet per band per class
						$_num_of_featureSet_per_bandClass = str_replace("featureSetPerCC-ListDL-r15 ::= SEQUENCE OF SIZE(1..maxServCell-r13[32])","",$_cell_value);
						$_num_of_featureSet_per_bandClass = str_replace("]","",str_replace("[","",strstr($_num_of_featureSet_per_bandClass,"[")));

						#if this not first set found, we store it in master array
						if (!empty($_new_set_combo)) {
							$_dl_featureSet_arr['sets'][] = $_new_set_combo;
						}
						
						#clear array
						$_new_set_combo = array();
						
						#store the mimo_layer into perCC array
						$_new_set_combo['num_of_featureSet_per_bandClass'] = $_num_of_featureSet_per_bandClass;	

						#find the largest num of featureSet per bandClass
						if ($_max_num_of_featureSet_per_bandClass< $_num_of_featureSet_per_bandClass) {
							$_max_num_of_featureSet_per_bandClass = $_num_of_featureSet_per_bandClass;
						}
					}	
					elseif (strpos($_cell_value,"FeatureSetDL-PerCC-Id-r15 ::= INTEGER (0..maxPerCC-FeatureSets-r15[32])") !== false) { #find component within the set
						#extract mapping num for the componenet
						$_map_num = str_replace("FeatureSetDL-PerCC-Id-r15 ::= INTEGER (0..maxPerCC-FeatureSets-r15[32])","",$_cell_value);
						$_map_num = (int)str_replace("]","",str_replace("[","",strstr($_map_num,"[")));
						
						#store in combo array
						$_new_set_combo['mimo_component'][] = $_map_num;
					}
					elseif ($_current_layer_level <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
						break;
					}
				}
				elseif (strpos($_cell_value,"featureSetsDL-r15 ::= SEQUENCE OF SIZE(1..maxFeatureSets-r15[256]) ") !== false) { #look for the first line of DL featureSet array
					#extract number of featureSet found [x]
					$_num_of_featureSet = str_replace("featureSetsDL-r15 ::= SEQUENCE OF SIZE(1..maxFeatureSets-r15[256]) ","",$_cell_value);
					$_num_of_featureSet = (int)str_replace("]","",str_replace("[","",strstr($_num_of_featureSet,"[")));
					
					$_dl_featureSet_arr['first_row'] = $_row;
					$_dl_featureSet_arr['num_of_featureSet'] = $_num_of_featureSet;
					
					#check array layer level for the starting line
					# case of "+-"
					if (strpos($_cell_value,"+-") !== false) {
						$_array_layer_level = strpos($_cell_value,"+-");
					}
					elseif (strpos($_cell_value,"+s") !== false ) {
						$_array_layer_level = strpos($_cell_value,"+s");
					}
				}
			}		
			#push last combo into master array
			if (!empty($_new_set_combo)) {
				$_dl_featureSet_arr['sets'][] = $_new_set_combo;
			}

			##dl featureSet list END##
					
			#format array for output
			foreach($_dl_featureSet_arr['sets'] AS $_key => $_data) {
				#standardize all mimo_componenet arr with the max length.  fill empty spots
				$_x=0;
				while ($_x<$_max_num_of_featureSet_per_bandClass) {
					if (!isset($_dl_featureSet_arr['sets'][$_key]['mimo_component'][$_x])) {
						$_dl_featureSet_arr['sets'][$_key]['mimo_component'][$_x] = '';
					}
					$_x++;
				}
				
				#translate component into MIMO name
				$_mimo_set = array();
				foreach ($_dl_featureSet_arr['sets'][$_key]['mimo_component'] AS $_item) {
					if ($_item == '' AND $_item !=0) {
						$_mimo_set[] = '';
					}
					else {
						$_mimo_set[] = $_dl_PerCC_arr[$_item];
					}
				}
				
				$_dl_featureSet_arr['eutra_mapping_final'][$_key] = array(
					'set_index' 						=> $_key+1,
					'num_of_featureSet_per_bandClass'	=> $_data['num_of_featureSet_per_bandClass'],
					'mimo_set' 							=> $_mimo_set,
					'perCC_mapping'						=> $_data['mimo_component'],
				);
			}

			$_dl_featureSet_arr['max_num_of_featureSet_per_bandClass'] = $_max_num_of_featureSet_per_bandClass;
		}
		else {
			#data not found
			
			$_dl_featureSet_arr['eutra_mapping_final'] = array();
		}	
		
		#clean up master array
		unset($_dl_PerCC_arr);
		unset($_dl_featureSet_arr['first_row']);					
		unset($_dl_featureSet_arr['sets']);
		
		#add CA combo data to final json array
		$_final_data = $_dl_featureSet_arr;	

		return $_final_data;
	}
	/**
	* This function requires excel log saved in single layer array
	* Return array of parsed SA MIMO mapping data
	*/
	private function Anritsu_SA_FSC_DL_v1780_Mapping_parsing($_excelData){
		$sheet_cell_value = $_excelData;
		
		##SA FSC_DL_v1780 Mapping##
		#DownlinkPerCC
		$_dl_PerCC_arr = array();
		$_dl_PerCC_counter = -1;
		$_dl_PerCC_maxBW_arr = array();
		$_array_layer_level = null;
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			#did we find the first row of dl_cc array?
			if (isset($_dl_PerCC_arr['first_row'])) {
				#find the current layer level
				if (strpos($_cell_value,"+-") !== false) {
					$_current_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+") !== false) {
					$_current_layer_level = strpos($_cell_value,"+");
				}
				else {
					#there must be a unexpected pattern in the log.  let's set it to 0 so nothing will display on the result, then someone will report this as an error.
					$_current_layer_level = 0;
				}

				#we check if the container position supports v1780bw, if yes, then next line we extract the bw
				if (strpos($_cell_value,"+-supportedBandwidthDL-v1780") !==false) {
					#increment the counter	
					$_dl_PerCC_counter++;
				}
				elseif(strpos($_cell_value,"+-fr1-r17 ::= ENUMERATED") !==false) {	
					#we store the extracted BW value into array
					#extract maxBW
					$_maxBW = str_replace("fr1-r17 ::= ENUMERATED ","",$_cell_value);
					$_maxBW = str_replace("]","",str_replace("[mhz","",strstr($_maxBW,"[")));
					$_dl_PerCC_maxBW_arr[$_dl_PerCC_counter] = $_maxBW;	
				}	
				elseif ($_current_layer_level <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}
			}
			elseif (strpos($_cell_value,"featureSetsDownlinkPerCC-v1780 ::= SEQUENCE OF SIZE(1..maxPerCC-FeatureSets[1024]) ") !== false) { #look for the first line of DL PerCC array
				#extract number of DL CC found [x]
				$_num_of_dl_cc = str_replace("featureSetsDownlinkPerCC-v1780 ::= SEQUENCE OF SIZE(1..maxPerCC-FeatureSets[1024]) ","",$_cell_value);
				$_num_of_dl_cc = (int)str_replace("]","",str_replace("[","",strstr($_num_of_dl_cc,"[")));
				
				$_dl_PerCC_arr['first_row'] = $_row;
				$_dl_PerCC_arr['num_of_dl_cc'] = $_num_of_dl_cc;
				
				#check array layer level for the starting line
				# case of "+-"
				if (strpos($_cell_value,"+-") !== false) {
					$_array_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+s") !== false ) {
					$_array_layer_level = strpos($_cell_value,"+s");
				}
			}
		}		
		##SA FSC_DL_v1780 Mapping END##	

		return $_dl_PerCC_maxBW_arr;
	}
	/**
	* This function requires excel log saved in single layer array
	* Return array of parsed SA MIMO mapping data
	*/
	private function Anritsu_SA_FSC_AggBW_v1780_Mapping_parsing($_excelData){
		$sheet_cell_value = $_excelData;
		
		##SA FSC_AggBW_v1780 Mapping##
		#AggBWPerCC
		$_AggBW_PerCC_arr = array();
		$_AggBW_PerCC_counter = -1;
		$_AggBW_PerCC_maxBW_arr = array();
		$_array_layer_level = null;
		$_next_Agg_key = null;
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			#did we find the first row of dl_cc array?
			if (isset($_AggBW_PerCC_arr['first_row'])) {
				#find the current layer level
				if (strpos($_cell_value,"+-") !== false) {
					$_current_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+") !== false) {
					$_current_layer_level = strpos($_cell_value,"+");
				}
				else {
					#there must be a unexpected pattern in the log.  let's set it to 0 so nothing will display on the result, then someone will report this as an error.
					$_current_layer_level = 0;
				}

				#we check if the container position supports v1780bw, if yes, then next line we extract the bw
				if (strpos($_cell_value,"+-ca-ParametersNR-v1780 ::= SEQUENCE") !==false) {
					#increment the counter	
					$_AggBW_PerCC_counter++;
				}
				elseif(strpos($_cell_value,"+-supportedAggBW-FDD-DL-r17 ::= CHOICE [fr1-r17] OPTIONAL:Exist") !==false) {	
					#mark the next BW key as "FDD-DL"
					$_next_Agg_key = "FDD_DL";
				}
				elseif(strpos($_cell_value,"+-supportedAggBW-FDD-UL-r17 ::= CHOICE [fr1-r17] OPTIONAL:Exist") !==false) {	
					#mark the next BW key as "FDD-UL"
					$_next_Agg_key = "FDD_UL";
				}
				elseif(strpos($_cell_value,"+-supportedAggBW-TDD-DL-r17 ::= CHOICE [fr1-r17] OPTIONAL:Exist") !==false) {	
					#mark the next BW key as "TDD-DL"
					$_next_Agg_key = "TDD_DL";
				}
				elseif(strpos($_cell_value,"+-supportedAggBW-TDD-UL-r17 ::= CHOICE [fr1-r17] OPTIONAL:Exist") !==false) {	
					#mark the next BW key as "TDD-UL"
					$_next_Agg_key = "TDD_UL";
				}
				elseif(strpos($_cell_value,"+-supportedAggBW-TotalDL-r17 ::= CHOICE [fr1-r17] OPTIONAL:Exist") !==false) {	
					#mark the next BW key as "TotalDL"
					$_next_Agg_key = "TotalDL";
				}
				elseif(strpos($_cell_value,"+-supportedAggBW-TotalUL-r17 ::= CHOICE [fr1-r17] OPTIONAL:Exist") !==false) {	
					#mark the next BW key as "TotalUL"
					$_next_Agg_key = "TotalUL";
				}
				elseif(strpos($_cell_value,"+-fr1-r17 ::= ENUMERATED ") !==false) {	
					#we store the extracted BW value into array
					#extract BW value
					$_AggBW = str_replace("fr1-r17 ::= ENUMERATED ","",$_cell_value);
					$_AggBW = str_replace("]","",str_replace("[mhz","",strstr($_AggBW,"[")));
					$_AggBW_PerCC_maxBW_arr[$_AggBW_PerCC_counter][$_next_Agg_key] = $_AggBW;	
				}	
				elseif ($_current_layer_level <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}
			}
			elseif (strpos($_cell_value,"supportedBandCombinationList-v1780 ::= SEQUENCE OF SIZE(1..maxBandComb[65536]) ") !== false) { #look for the first line of DL PerCC array
				#extract number of DL CC found [x]
				$_num_of_AggBW_cc = str_replace("supportedBandCombinationList-v1780 ::= SEQUENCE OF SIZE(1..maxBandComb[65536]) ","",$_cell_value);
				$_num_of_AggBW_cc = (int)str_replace("]","",str_replace("[","",strstr($_num_of_AggBW_cc,"[")));
				
				$_AggBW_PerCC_arr['first_row'] = $_row;
				$_AggBW_PerCC_arr['num_of_AggBW_cc'] = $_num_of_AggBW_cc;
				
				#check array layer level for the starting line
				# case of "+-"
				if (strpos($_cell_value,"+-") !== false) {
					$_array_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+s") !== false ) {
					$_array_layer_level = strpos($_cell_value,"+s");
				}
				
			}
		}		
		##SA FSC_AggBW_v1780 Mapping END##	
		return $_AggBW_PerCC_maxBW_arr;
	}
	/**
	* This function requires excel log saved in single layer array
	* Return array of parsed NR MIMO mapping data
	*/
	private function Anritsu_NR_Mapping_parsing($_excelData){
		$sheet_cell_value = $_excelData;
		
		##NR Mapping##
		#DownlinkPerCC
		$_dl_PerCC_arr = array();
		$_dl_PerCC_counter = 0;
		$_dl_PerCC_maxBW_arr = array();
		$_array_layer_level = null;
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			#did we find the first row of dl_cc array?
			if (isset($_dl_PerCC_arr['first_row'])) {
				#find the current layer level
				if (strpos($_cell_value,"+-") !== false) {
					$_current_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+") !== false) {
					$_current_layer_level = strpos($_cell_value,"+");
				}
				else {
					#there must be a unexpected pattern in the log.  let's set it to 0 so nothing will display on the result, then someone will report this as an error.
					$_current_layer_level = 0;
				}
				
				#look for maxBW
				#"+-fr1 ::= ENUMERATED"
				if (strpos($_cell_value,"+-fr1 ::= ENUMERATED") !==false) {					
					#extract maxBW
					$_maxBW = str_replace("fr1 ::= ENUMERATED ","",$_cell_value);
					$_maxBW = str_replace("]","",str_replace("[mhz","",strstr($_maxBW,"[")));

					#store the maxBW into perCC array
					$_dl_PerCC_counter++;
					$_dl_PerCC_maxBW_arr[$_dl_PerCC_counter] = $_maxBW;		
				}	
				#look for dl_cc set
				#"maxNumberMIMO-LayersPDSCH ::= ENUMERATED "
				elseif (strpos($_cell_value,"maxNumberMIMO-LayersPDSCH ::= ENUMERATED ") !==false) {					
					#extract mimo layer
					$_mimo_layer = str_replace("maxNumberMIMO-LayersPDSCH ::= ENUMERATED ","",$_cell_value);
					$_mimo_layer = str_replace("] OPTIONAL:Exist","",str_replace("[","",strstr($_mimo_layer,"[")));

					#store the mimo_layer into perCC array
					$_dl_PerCC_arr[$_dl_PerCC_counter] = $_mimo_layer;		
				}	
				elseif ($_current_layer_level <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}
			}
			elseif (strpos($_cell_value,"featureSetsDownlinkPerCC ::= SEQUENCE OF SIZE(1..maxPerCC-FeatureSets[1024]) ") !== false) { #look for the first line of DL PerCC array
				#extract number of DL CC found [x]
				$_num_of_dl_cc = str_replace("featureSetsDownlinkPerCC ::= SEQUENCE OF SIZE(1..maxPerCC-FeatureSets[1024]) ","",$_cell_value);
				$_num_of_dl_cc = (int)str_replace("]","",str_replace("[","",strstr($_num_of_dl_cc,"[")));
				
				$_dl_PerCC_arr['first_row'] = $_row;
				$_dl_PerCC_arr['num_of_dl_cc'] = $_num_of_dl_cc;
				
				#check array layer level for the starting line
				# case of "+-"
				if (strpos($_cell_value,"+-") !== false) {
					$_array_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+s") !== false ) {
					$_array_layer_level = strpos($_cell_value,"+s");
				}
			}
		}		
		##dl PerCC list END##

		#if we found PerCC data, we try to look for featureSet data		
		if (!empty($_dl_PerCC_arr)) {
			#dl_featureSet
			$_dl_featureSet_arr = array();
			$_new_set_combo = array();
			$_array_layer_level = null;
			$_max_num_of_featureSet_per_bandClass = 0;
			foreach($sheet_cell_value AS $_row => $_data) {
				//$_cell_value = $_data['A'];
				$_cell_value = $_data[0];
				
				#did we find the first row of featureSet array?
				if (isset($_dl_featureSet_arr['first_row'])) {
					#find the current layer level
					if (strpos($_cell_value,"+-") !== false) {
						$_current_layer_level = strpos($_cell_value,"+-");
					}
					elseif (strpos($_cell_value,"+") !== false) {
						$_current_layer_level = strpos($_cell_value,"+");
					}
					else {
						#there must be a unexpected pattern in the log.  let's set it to 0 so nothing will display on the result, then someone will report this as an error.
						$_current_layer_level = 0;
					}
					#look for dl_cc set
					#"featureSetListPerDownlinkCC ::= SEQUENCE OF SIZE(1..maxNrofServingCells[32]) "
					if (strpos($_cell_value,"featureSetListPerDownlinkCC ::= SEQUENCE OF SIZE(1..maxNrofServingCells[32]) ") !==false) {					
						#extract num of featureSet per band per class
						$_num_of_featureSet_per_bandClass = str_replace("featureSetListPerDownlinkCC ::= SEQUENCE OF SIZE(1..maxNrofServingCells[32])","",$_cell_value);
						$_num_of_featureSet_per_bandClass = str_replace("]","",str_replace("[","",strstr($_num_of_featureSet_per_bandClass,"[")));

						#if this not first set found, we store it in master array
						if (!empty($_new_set_combo)) {
							$_dl_featureSet_arr['sets'][] = $_new_set_combo;
						}
						
						#clear array
						$_new_set_combo = array();
						
						#store the mimo_layer into perCC array
						$_new_set_combo['num_of_featureSet_per_bandClass'] = $_num_of_featureSet_per_bandClass;	

						#find the largest num of featureSet per bandClass
						if ($_max_num_of_featureSet_per_bandClass< $_num_of_featureSet_per_bandClass) {
							$_max_num_of_featureSet_per_bandClass = $_num_of_featureSet_per_bandClass;
						}
					}	
					elseif (strpos($_cell_value,"FeatureSetDownlinkPerCC-Id ::= INTEGER (1..maxPerCC-FeatureSets[1024])") !== false) { #find component within the set
						#extract mapping num for the componenet
						$_map_num = str_replace("FeatureSetDownlinkPerCC-Id ::= INTEGER (1..maxPerCC-FeatureSets[1024])","",$_cell_value);
						$_map_num = (int)str_replace("]","",str_replace("[","",strstr($_map_num,"[")));
						
						#store in combo array
						$_new_set_combo['mimo_component'][] = $_map_num;
					}
					elseif ($_current_layer_level <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
						break;
					}
				}
				elseif (strpos($_cell_value,"featureSetsDownlink ::= SEQUENCE OF SIZE(1..maxDownlinkFeatureSets[1024]) ") !== false) { #look for the first line of DL featureSet array
					#extract number of featureSet found [x]
					$_num_of_featureSet = str_replace("featureSetsDownlink ::= SEQUENCE OF SIZE(1..maxDownlinkFeatureSets[1024]) ","",$_cell_value);
					$_num_of_featureSet = (int)str_replace("]","",str_replace("[","",strstr($_num_of_featureSet,"[")));
					
					$_dl_featureSet_arr['first_row'] = $_row;
					$_dl_featureSet_arr['num_of_featureSet'] = $_num_of_featureSet;
					
					#check array layer level for the starting line
					# case of "+-"
					if (strpos($_cell_value,"+-") !== false) {
						$_array_layer_level = strpos($_cell_value,"+-");
					}
					elseif (strpos($_cell_value,"+s") !== false ) {
						$_array_layer_level = strpos($_cell_value,"+s");
					}
				}
			}		
			#push last combo into master array
			if (!empty($_new_set_combo)) {
				$_dl_featureSet_arr['sets'][] = $_new_set_combo;
			}
			##dl featureSet list END##
					
			#format array for output
			foreach($_dl_featureSet_arr['sets'] AS $_key => $_data) {
				#standardize all mimo_componenet arr with the max length.  fill empty spots
				$_x=0;
				while ($_x<$_max_num_of_featureSet_per_bandClass) {
					if (!isset($_dl_featureSet_arr['sets'][$_key]['mimo_component'][$_x])) {
						$_dl_featureSet_arr['sets'][$_key]['mimo_component'][$_x] = '';
					}
					$_x++;
				}
				
				#translate component into MIMO name and maxBW
				$_mimo_set = array();
				$_maxBW_set = array();
				foreach ($_dl_featureSet_arr['sets'][$_key]['mimo_component'] AS $_item) {
					if ($_item == '' AND $_item !=0) {
						$_mimo_set[] = '';
						$_maxBW_set[] = '';
					}
					else {
						$_mimo_set[] = $_dl_PerCC_arr[$_item];
						$_maxBW_set[] = $_dl_PerCC_maxBW_arr[$_item];
					}
				}
				
				$_dl_featureSet_arr['nr_mapping_final'][$_key] = array(
					'set_index' 						=> $_key+1,
					'num_of_featureSet_per_bandClass'	=> $_data['num_of_featureSet_per_bandClass'],
					'mimo_set' 							=> $_mimo_set,
					'maxBW_set' 						=> $_maxBW_set,
					'perCC_mapping'						=> $_data['mimo_component'],
				);
			}

			$_dl_featureSet_arr['max_num_of_featureSet_per_bandClass'] = $_max_num_of_featureSet_per_bandClass;
		}
		else {
			#data not found
			
			$_dl_featureSet_arr['nr_mapping_final'] = array();
		}	
		
		#clean up master array
		unset($_dl_PerCC_arr);
		unset($_dl_PerCC_maxBW_arr);
		unset($_dl_featureSet_arr['first_row']);					
		unset($_dl_featureSet_arr['sets']);
		
		#add CA combo data to final json array
		$_final_data = $_dl_featureSet_arr;	

		return $_final_data;
	}
	/**
	* This function requires excel log saved in single layer array
	* Return array of parsed MRDC MIMO mapping data
	*/
	private function Anritsu_MRDC_Mapping_parsing($_excelData,$_eutra_mapping_data = '', $_nr_mapping_data = ''){
		$sheet_cell_value = $_excelData;
		
		#eutra/NR mapping array
		if ($_eutra_mapping_data == '') {
			$_eutra_mapping = json_decode($_POST['eutra_mapping'],1);
		}
		else {
			$_eutra_mapping = $_eutra_mapping_data;
		}
		
		if ($_nr_mapping_data == '') {
			$_nr_mapping = json_decode($_POST['nr_mapping'],1);
		}
		else {
			$_nr_mapping = $_nr_mapping_data;
		}

		##MRDC Mapping##
		#featureSetCombination
		#dl_featureSet
		$_dl_featureSet_arr = array();
		$_new_set_combo = array();
		$_array_layer_level = null;
		$_band_counter = 0;
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			#did we find the first row of featureSet array?
			if (isset($_dl_featureSet_arr['first_row'])) {
				#find the current layer level
				if (strpos($_cell_value,"+-") !== false) {
					$_current_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+") !== false) {
					$_current_layer_level = strpos($_cell_value,"+");
				}
				else {
					#there must be a unexpected pattern in the log.  let's set it to 0 so nothing will display on the result, then someone will report this as an error.
					$_current_layer_level = 0;
				}
				#look for dl_cc set
				#"FeatureSetCombination ::= SEQUENCE OF SIZE(1..maxSimultaneousBands[32]) "
				if (strpos($_cell_value,"FeatureSetCombination ::= SEQUENCE OF SIZE(1..maxSimultaneousBands[32])") !==false) {					
					#extract num of band in feature set
					$_num_of_band = str_replace("FeatureSetCombination ::= SEQUENCE OF SIZE(1..maxSimultaneousBands[32])","",$_cell_value);
					$_num_of_band = str_replace("]","",str_replace("[","",strstr($_num_of_band,"[")));

					#if this not first set found, we store it in master array
					if (!empty($_new_set_combo)) {
						$_dl_featureSet_arr['sets'][] = $_new_set_combo;
					}
					
					#clear array
					$_new_set_combo = array();
					$_band_counter = 0;
					
					#store the number of bands array
					$_new_set_combo['num_of_band'] = $_num_of_band;	
				}	
				elseif (strpos($_cell_value,"FeatureSetsPerBand ::= SEQUENCE OF SIZE(1..maxFeatureSetsPerBand[128]) ") !== false) { #find features per band
					#extract features per band
					$_feature_per_band = str_replace("FeatureSetsPerBand ::= SEQUENCE OF SIZE(1..maxFeatureSetsPerBand[128]) ","",$_cell_value);
					$_feature_per_band = (int)str_replace("]","",str_replace("[","",strstr($_feature_per_band,"[")));
					
					#store in combo array
					$_band_counter++;
					$_new_set_combo['band'][$_band_counter]['feature_per_band'] = $_feature_per_band;
				}
				elseif (strpos($_cell_value,"FeatureSet ::= CHOICE") !== false) { #find band choice
					#extract band choice
					$_band_choice= str_replace("FeatureSet ::= CHOICE","",$_cell_value);
					$_band_choice = str_replace("]","",str_replace("[","",strstr($_band_choice,"[")));
					
					#store in combo array
					$_new_set_combo['band'][$_band_counter]['band_choice'] = $_band_choice;
				}
				elseif ($_band_choice=="eutra" AND strpos($_cell_value,"downlinkSetEUTRA ::= INTEGER (0..maxEUTRA-DL-FeatureSets[256]) ") !== false) { #find feature set mapping for eutra band
					#extract mapping
					$_featureSet_mapping= str_replace("downlinkSetEUTRA ::= INTEGER (0..maxEUTRA-DL-FeatureSets[256]) ","",$_cell_value);
					$_featureSet_mapping = str_replace("]","",str_replace("[","",strstr($_featureSet_mapping,"[")));
					
					#store in combo array
					$_new_set_combo['band'][$_band_counter]['fsc_mapping'][] = $_featureSet_mapping;
				}
				elseif ($_band_choice=="nr" AND strpos($_cell_value,"downlinkSetNR ::= INTEGER (0..maxDownlinkFeatureSets[1024])") !== false) { #find feature set mapping for NR band
					#extract mapping
					$_featureSet_mapping= str_replace("downlinkSetNR ::= INTEGER (0..maxDownlinkFeatureSets[1024])","",$_cell_value);
					$_featureSet_mapping = str_replace("]","",str_replace("[","",strstr($_featureSet_mapping,"[")));
					
					#store in combo array
					$_new_set_combo['band'][$_band_counter]['fsc_mapping'][] = $_featureSet_mapping;
				}
				elseif ($_current_layer_level <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}
			}
			elseif (strpos($_cell_value,"featureSetCombinations ::= SEQUENCE OF SIZE(1..maxFeatureSetCombinations[1024]) ") !== false) { #look for the first line of featureSet array
				#extract number of featureSet found [x]
				$_num_of_featureSet = str_replace("featureSetCombinations ::= SEQUENCE OF SIZE(1..maxFeatureSetCombinations[1024])","",$_cell_value);
				$_num_of_featureSet = (int)str_replace("]","",str_replace("[","",strstr($_num_of_featureSet,"[")));
				
				$_dl_featureSet_arr['first_row'] = $_row;
				$_dl_featureSet_arr['num_of_featureSet'] = $_num_of_featureSet;
				
				#check array layer level for the starting line
				# case of "+-"
				if (strpos($_cell_value,"+-") !== false) {
					$_array_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+s") !== false ) {
					$_array_layer_level = strpos($_cell_value,"+s");
				}
			}
		}	
		
		#push last combo into master array
		if (!empty($_new_set_combo)) {
			$_dl_featureSet_arr['sets'][] = $_new_set_combo;
		}

		##dl featureSet list END##
		
		#add eutra/NR mimo mapping into master array
		foreach($_dl_featureSet_arr['sets'] AS $_key => $_data) {
			foreach($_data['band'] AS $_band_key => $_band_data) {
				foreach($_band_data['fsc_mapping'] AS $_fsc_key => $_fsc_data) {
					if ($_band_data['band_choice']=='eutra') {  //eutra band
						#find mapping from eutra mapping array
						$_dl_featureSet_arr['sets'][$_key]['band'][$_band_key]['fsc_mapping_mimo_set'][$_fsc_key] = $_eutra_mapping['eutra_mapping_final'][$_fsc_data-1]['mimo_set'];
					}
					else { //nr band
						$_dl_featureSet_arr['sets'][$_key]['band'][$_band_key]['fsc_mapping_mimo_set'][$_fsc_key] = $_nr_mapping['nr_mapping_final'][$_fsc_data-1]['mimo_set'];
						
						//maxBW
						$_dl_featureSet_arr['sets'][$_key]['band'][$_band_key]['fsc_mapping_maxBW_set'][$_fsc_key] = $_nr_mapping['nr_mapping_final'][$_fsc_data-1]['maxBW_set'];
					}
				}
			}
		}

		#format array into flat combos.  simple version for output
		$_max_fsc_mimo_length = 0;
		$_max_band_length = 0;
		$_final_fsc_output_arr = array();
		foreach($_dl_featureSet_arr['sets'] AS $_key => $_data) {
			$_new_combo = array();
			
			foreach($_data['band'] AS $_band_key => $_band_data) {
				#store band choice
				$_new_combo['band_choice'][$_band_key] = $_band_data['band_choice'];
				
				foreach($_band_data['fsc_mapping_mimo_set'] AS $_fsc_key => $_fsc_data) {
						#store band set index
						$_new_combo['fsc_combo'][$_fsc_key]['band_index'][] = $_band_data['fsc_mapping'][$_fsc_key];
						
						#check max bands length
						if (count($_new_combo['fsc_combo'][$_fsc_key]['band_index']) > $_max_band_length) {
							$_max_band_length = count($_new_combo['fsc_combo'][$_fsc_key]['band_index']);
						}
					foreach($_fsc_data AS $_mimo_key => $_mimo) {
						if ($_mimo != '') {
							//mimo set
							$_new_combo['fsc_combo'][$_fsc_key]['mimo_set'][] = $_mimo;
							
							//maxBW set
							$_new_combo['fsc_combo'][$_fsc_key]['maxBW_set'][] = $_band_data['fsc_mapping_maxBW_set'][$_fsc_key][$_mimo_key];
							
							//check max length
							if (count($_new_combo['fsc_combo'][$_fsc_key]['mimo_set']) > $_max_fsc_mimo_length) {
								$_max_fsc_mimo_length = count($_new_combo['fsc_combo'][$_fsc_key]['mimo_set']);
							}
						}
					}
				}
			}
			$_dl_featureSet_arr['sets'][$_key]['fsc_mimo'] = $_new_combo;
			
			//store in final flat array
			$_final_fsc_output_arr['sets'][$_key]['fsc_mimo'] = $_new_combo;
			
		}				

		#format array for output
		foreach($_final_fsc_output_arr['sets'] AS $_key => $_data) {
			#standardize all mimo_componenet arr with the max length.  fill empty spots
			foreach($_data['fsc_mimo']['fsc_combo'] AS $_mimo_set_key => $_mimo_data) {
				#standardize band_index
				$_x=0;
				while ($_x<$_max_band_length) {
					if (!isset($_final_fsc_output_arr['sets'][$_key]['fsc_mimo']['fsc_combo'][$_mimo_set_key]['band_index'][$_x])) {
						$_final_fsc_output_arr['sets'][$_key]['fsc_mimo']['fsc_combo'][$_mimo_set_key]['band_index'][$_x] = '';
					}
					$_x++;
				}
				
				#standardize mimo_set
				$_x=0;
				while ($_x<$_max_fsc_mimo_length) {
					if (!isset($_final_fsc_output_arr['sets'][$_key]['fsc_mimo']['fsc_combo'][$_mimo_set_key]['mimo_set'][$_x])) {
						//mimo set
						$_final_fsc_output_arr['sets'][$_key]['fsc_mimo']['fsc_combo'][$_mimo_set_key]['mimo_set'][$_x] = '';
						
						//maxBW set
						$_final_fsc_output_arr['sets'][$_key]['fsc_mimo']['fsc_combo'][$_mimo_set_key]['maxBW_set'][$_x] = '';
					}
					$_x++;
				}
			}
			
			#generate set index num
			$_final_fsc_output_arr['sets'][$_key]['set_index'] = $_key;
			
			#store number of sets per fsc
			$_final_fsc_output_arr['sets'][$_key]['fsc_per_band'] = count($_final_fsc_output_arr['sets'][$_key]['fsc_mimo']['fsc_combo']);
			
			#store number of bands in the set
			$_final_fsc_output_arr['sets'][$_key]['num_of_bands'] = count($_final_fsc_output_arr['sets'][$_key]['fsc_mimo']['band_choice']);
		}

		$_final_fsc_output_arr['max_fsc_mimo_length'] = $_max_fsc_mimo_length;
		$_final_fsc_output_arr['max_band_length'] = $_max_band_length;

				
		#clean up master array
		unset($_dl_featureSet_arr);					
		
		#add CA combo data to final json array
		$_final_data = $_final_fsc_output_arr;	

		return $_final_data;
	}
	/**
	* This function requires excel log saved in single layer array
	* Return array of parsed ENDC data
	*/
	private function Anritsu_ENDC_parsing($_excelData,$_fsc_mapping_data=''){
		$sheet_cell_value = $_excelData;
		
		##ENDC Combos list##
		$_ENDC_arr = array();
		$_array_layer_level = null;
		$_combo_position = 0;
		$_new_combo = array();
		$_band_position = 0;
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			#did we find the first row of ENDC array?
			if (isset($_ENDC_arr['first_row'])) {
				#find the current layer level
				if (strpos($_cell_value,"+-") !== false) {
					$_current_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+") !== false) {
					$_current_layer_level = strpos($_cell_value,"+");
				}
				else {
					#there must be a unexpected pattern in the log.  let's set it to 0 so nothing will display on the result, then someone will report this as an error.
					$_current_layer_level = 0;
				}
				
				#look for ENDC Combo
				#"BandCombination ::= SEQUENCE"
				if (strpos($_cell_value,"BandCombination ::= SEQUENCE") !==false) {
					#combo_position increment
					$_combo_position += 1;
					
					#if this is not the start of the array, we push the last combo into master array before clearing the combo container
					if ($_combo_position != 1) {
						$_ENDC_arr['combos'][] = $_new_combo;
					}
					
					#clear combo container
					$_new_combo = array();
					$_band_position = 0;
				} 
				elseif (strpos($_cell_value,"bandList ::= SEQUENCE OF SIZE(1..maxSimultaneousBands[32])") !==false) {	#number of bands in the combo
					#extract number of bands
					$_num_of_bands = str_replace("bandList ::= SEQUENCE OF SIZE(1..maxSimultaneousBands[32])","",$_cell_value);
					$_num_of_bands = (int)str_replace("]","",str_replace("[","",strstr($_num_of_bands,"[")));

					#store the band into master array
					$_new_combo['num_of_bands'] = $_num_of_bands;		
				}					
				elseif (strpos($_cell_value,"bandEUTRA ::= INTEGER (1..maxBandsEUTRA[256])") !==false) {	#eutra band
					#extract band number
					$_band_num = str_replace("bandEUTRA ::= INTEGER (1..maxBandsEUTRA[256])","",$_cell_value);
					$_band_num = (int)str_replace("]","",str_replace("[","",strstr($_band_num,"[")));
					
					#increment band position
					$_band_position += 1;
					
					#push band num into combo container
					$_new_combo['bands'][$_band_position]['band_num'] = $_band_num;
					$_new_combo['bands'][$_band_position]['band_type'] = 'eutra';
				}
				elseif (strpos($_cell_value,"ca-BandwidthClassDL-EUTRA ::= ENUMERATED ") !==false) {	#eutra band DL
					#is it omit?
					if (strpos($_cell_value,"OPTIONAL:Omit") ===false) {
						#extract band class for DL
						$_band_class = str_replace("ca-BandwidthClassDL-EUTRA ::= ENUMERATED ","",$_cell_value);
						$_band_class = str_replace("] OPTIONAL:Exist","",str_replace("[","",strstr($_band_class,"[")));
						
						#push band class into combo container
						$_new_combo['bands'][$_band_position]['band_class_DL'] = strtoupper($_band_class);
					}
					else {
						#push band class into combo container
						$_new_combo['bands'][$_band_position]['band_class_DL'] = "Omit";
					}
				}
				elseif (strpos($_cell_value,"ca-BandwidthClassUL-EUTRA ::= ENUMERATED ") !==false) {	#eutra band UL
					#is it omit?
					if (strpos($_cell_value,"OPTIONAL:Omit") ===false) {
						#extract band class for UL
						$_band_class = str_replace("ca-BandwidthClassUL-EUTRA ::= ENUMERATED ","",$_cell_value);
						$_band_class = str_replace("] OPTIONAL:Exist","",str_replace("[","",strstr($_band_class,"[")));
						
						#push band class into combo container
						$_new_combo['bands'][$_band_position]['band_class_UL'] = strtoupper($_band_class);
					}
					else {
						#push band class into combo container
						$_new_combo['bands'][$_band_position]['band_class_UL'] = "Omit";
					}
				}
				elseif (strpos($_cell_value,"bandNR ::= INTEGER (1..1024) ") !==false) {	#NR band
					#extract band number
					$_band_num = str_replace("bandNR ::= INTEGER (1..1024) ","",$_cell_value);
					$_band_num = (int)str_replace("]","",str_replace("[","",strstr($_band_num,"[")));
					
					#increment band position
					$_band_position += 1;
					
					#push band num into combo container
					$_new_combo['bands'][$_band_position]['band_num'] = $_band_num;
					$_new_combo['bands'][$_band_position]['band_type'] = 'nr';
				}
				elseif (strpos($_cell_value,"ca-BandwidthClassDL-NR ::= ENUMERATED ") !==false) {	#NR band DL
					#is it omit?
					if (strpos($_cell_value,"OPTIONAL:Omit") ===false) {
						#extract band class for DL
						$_band_class = str_replace("ca-BandwidthClassDL-NR ::= ENUMERATED ","",$_cell_value);
						$_band_class = str_replace("] OPTIONAL:Exist","",str_replace("[","",strstr($_band_class,"[")));
						
						#push band class into combo container
						$_new_combo['bands'][$_band_position]['band_class_DL'] = strtoupper($_band_class);
					}
					else {
						#push band class into combo container
						$_new_combo['bands'][$_band_position]['band_class_DL'] = "Omit";
					}
				}
				elseif (strpos($_cell_value,"ca-BandwidthClassUL-NR ::= ENUMERATED ") !==false) {	#NR band UL
					#is it omit?
					if (strpos($_cell_value,"OPTIONAL:Omit") ===false) {
						#extract band class for UL
						$_band_class = str_replace("ca-BandwidthClassUL-NR ::= ENUMERATED ","",$_cell_value);
						$_band_class = str_replace("] OPTIONAL:Exist","",str_replace("[","",strstr($_band_class,"[")));
						
						#push band class into combo container
						$_new_combo['bands'][$_band_position]['band_class_UL'] = strtoupper($_band_class);
					}
					else {
						#push band class into combo container
						$_new_combo['bands'][$_band_position]['band_class_UL'] = "Omit";
					}
				}
				elseif (strpos($_cell_value,"featureSetCombination ::= INTEGER (0..maxFeatureSetCombinations[1024]) ") !==false) {	#feature combination set
					#extract feature combination set
					$_fsc = str_replace("featureSetCombination ::= INTEGER (0..maxFeatureSetCombinations[1024]) ","",$_cell_value);
					$_fsc = str_replace("]","",str_replace("[","",strstr($_fsc,"[")));
					
					#push feature combination set into combo container
					$_new_combo['fsc'] = $_fsc;
				}
				elseif (strpos($_cell_value,"supportedBandwidthCombinationSet ::= BIT STRING") !==false) {	#BCS
					#is it omit?
					if (strpos($_cell_value,"OPTIONAL:Omit") ===false) {
						#extract BCS						
						$_bcs = str_replace("supportedBandwidthCombinationSet ::= BIT STRING SIZE(1..32) ","",$_cell_value);
						$_bcs = str_replace("] OPTIONAL:Exist","",str_replace("[","",strstr($_bcs,"[")));
						
						#find bits position that is ON "1"
						$_BCS_match = array();
						$_start = 0;
						while(($pos = strpos(($_bcs),"1",$_start)) !== false) {
							$_BCS_match[] = ($pos);
							$_start = $pos+1; // start searching from next position.
						}
						
						#store bits info
						$_bits = implode(",",$_BCS_match);	
						
						
						#push feature combination set into combo container
						$_new_combo['bcs'] = $_bits;
					}
					else {
						#omit bcs
						$_new_combo['bcs'] = '';
					}				
				}
				elseif ($_current_layer_level <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}
			}
			elseif (strpos($_cell_value,"supportedBandCombinationList ::= SEQUENCE OF SIZE(1..maxBandComb[65536])") !== false) { #look for the first line of ENDC array
				#extract number of ENDC Combos found [x]
				$_num_of_combos = str_replace("supportedBandCombinationList ::= SEQUENCE OF SIZE(1..maxBandComb[65536])","",$_cell_value);
				$_num_of_combos = (int)str_replace("]","",str_replace("[","",strstr($_num_of_combos,"[")));
				
				$_ENDC_arr['first_row'] = $_row;
				$_ENDC_arr['num_of_combos'] = $_num_of_combos;
				
				#check array layer level for the starting line
				# case of "+-"
				if (strpos($_cell_value,"+-") !== false) {
					$_array_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+s") !== false ) {
					$_array_layer_level = strpos($_cell_value,"+s");
				}
			}
		}	
		##ENDC Combo list END##
		
		##push the last combo into master array
		if (!empty($_new_combo)) {
			$_ENDC_arr['combos'][] = $_new_combo;
		}
		
		##ENDC Intraband BCS list##
		$_array_layer_level = null;
		$_combo_position = 0;
		$_new_combo = array();
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			#did we find the first row of Intraband BCS array?
			if (isset($_ENDC_arr['intraband_bcs_first_row'])) {
				#find the current layer level
				if (strpos($_cell_value,"+-") !== false) {
					$_current_layer_level = strpos($_cell_value,"+-");
				}
				elseif (strpos($_cell_value,"+") !== false) {
					$_current_layer_level = strpos($_cell_value,"+");
				}
				else {
					#there must be a unexpected pattern in the log.  let's set it to 0 so nothing will display on the result, then someone will report this as an error.
					$_current_layer_level = 0;
				}

				#look for ENDC intraband BCS for each Combo
				if (strpos($_cell_value,"supportedBandwidthCombinationSetIntraENDC") !==false) {	#Intraband BCS line for each combo
					#do we have Intraband BCS bits for this combo?
					if (strpos($_cell_value,"OPTIONAL:Omit") !==false) {
						$_bits = "";
					}
					else {					
						#extract Intraband BCS bits
						$_bits_str = str_replace("supportedBandwidthCombinationSetIntraENDC ::= BIT STRING SIZE(1..32)","",$_cell_value);
						$_bits_str = str_replace(" OPTIONAL:Exist","",$_bits_str);
						
						$_bits_str = str_replace("]","",str_replace("[","",strstr($_bits_str,"[")));
						
						
						#find bits position that is ON "1"
						$_BCS_match = array();
						$_start = 0;
						while(($pos = strpos(($_bits_str),"1",$_start)) !== false) {
							$_BCS_match[] = ($pos);
							$_start = $pos+1; // start searching from next position.
						}
						
						#store bits info
						$_bits = implode(",",$_BCS_match);	
					}

					#**Store intraband_bcs info only if the combo position is not empty
					if (isset($_ENDC_arr['combos'][$_combo_position])) {
						#store the intraband bcs into master array
						$_ENDC_arr['combos'][$_combo_position]['intraband_bcs'] = $_bits;	
					}

					#combo_position increment
					$_combo_position += 1;
				}					
				elseif ($_current_layer_level <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}
			}
			elseif (strpos($_cell_value,"VERSION-BRACKETS6 ::= SEQUENCE [1] ") !== false) { #look for the first line of ENDC intraband BCS array
				#do we have Intraband BCS info?
				if (strpos($_cell_value,"OPTIONAL:Omit") !==false) {
					#no data, we quit the loop
					break;
				}
				else {
					$_ENDC_arr['intraband_bcs_first_row'] = $_row;
					
					#check array layer level for the starting line
					# case of "+-"
					if (strpos($_cell_value,"+-") !== false) {
						$_array_layer_level = strpos($_cell_value,"+-");
					}
					elseif (strpos($_cell_value,"+s") !== false ) {
						$_array_layer_level = strpos($_cell_value,"+s");
					}
				}
			}
		}	
		##ENDC Intraband BCS list END##

		#format combo config for output
		foreach($_ENDC_arr['combos'] AS $_key => $_data) {
			$_DL_config = array();
			$_UL_config = array();
			#loop through each band to get DL and UL
			foreach ($_data['bands'] AS $_band_key => $_band_data) {
				$_DL_temp = '';
				$_UL_temp = '';
				#DL
				#is it omit?
				if ($_band_data['band_class_DL'] != 'Omit') {
					#if NR, we prepend "n" before the band number
					if ($_band_data['band_type'] == 'nr') {
						$_DL_temp .= 'n';
					}
					
					#add band and class
					$_DL_temp .= $_band_data['band_num'].$_band_data['band_class_DL'];
					
					#push into DL config array
					$_DL_config[] = $_DL_temp;
				}
				
				#UL
				#is it omit?
				if ($_band_data['band_class_UL'] != 'Omit') {
					#if NR, we prepend "n" before the band number
					if ($_band_data['band_type'] == 'nr') {
						$_UL_temp .= 'n';
					}
					
					#add band and class
					$_UL_temp .= $_band_data['band_num'].$_band_data['band_class_UL'];
					
					#push into UL config array
					$_UL_config[] = $_UL_temp;
				}
			}

			$_ENDC_arr['ENDC_final'][$_key] = array(
				'combo_num' => $_key+1,
				'num_of_bands'	=> $_data['num_of_bands'],
				'DL_config'	=> implode("-",$_DL_config),
				'UL_config'	=> implode("-",$_UL_config),
				'fsc'		=> $_data['fsc'],
				'bcs'		=> $_data['bcs'],
				'intraband_bcs'	=> $_data['intraband_bcs'],
				'fsc_sets'  => (isset($_fsc_mapping_data['sets'][$_data['fsc']]))?$_fsc_mapping_data['sets'][$_data['fsc']]:'',
				'bands'		=> $_data['bands']
			);
			
			#drop band_choice info as it is useless for final data
			if ($_ENDC_arr['ENDC_final'][$_key]['fsc_sets'] !='') {
				unset($_ENDC_arr['ENDC_final'][$_key]['fsc_sets']['fsc_mimo']['band_choice']);
				unset($_ENDC_arr['ENDC_final'][$_key]['fsc_sets']['set_index']);
				unset($_ENDC_arr['ENDC_final'][$_key]['fsc_sets']['fsc_per_band']);
				unset($_ENDC_arr['ENDC_final'][$_key]['fsc_sets']['num_of_bands']);
			}
			unset($_ENDC_arr['ENDC_final'][$_key]['bands']);

		}
		
		#clean up master array
		unset($_ENDC_arr['combos']);
		unset($_ENDC_arr['first_row']);		
		unset($_ENDC_arr['intraband_bcs_first_row']);	

		#add ENDC combo data to final json array
		$_final_data = $_ENDC_arr;	
		$_final_data['final_fsc_mapping'] = $_fsc_mapping_data;

		return $_final_data;
	}
	/**
	* This function requires excel log saved in single layer array
	* Return array of parsed CA combo data
	*/
	private function Anritsu_CA_parsing($_excelData,$_remove_single_band=true){
		$sheet_cell_value = $_excelData;
			
		##CA COMBINATION 128##
		
		$_CA_128_arr = array();
		$_new_combo = null;
		$_array_layer_level = null;
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			#did we find the first row of CA 128 array?
			if (isset($_CA_128_arr['first_row'])) {
				#look for opening of a combo
				#"BandCombinationParameters-r10 ::= SEQUENCE OF SIZE(1..maxSimultaneousBands-r10[64])"
				if (strpos($_cell_value,"BandCombinationParameters-r10 ::= SEQUENCE OF SIZE(1..maxSimultaneousBands-r10[64])") !==false) {
					#store the existing combo into master array
					if ($_new_combo != null) {
						$_CA_128_arr['combos'][] = $_new_combo;
					}
					
					#reset new combo data
					$_new_combo = array();
					$_new_band_poisition = 0;
					$_current_band = null;
					
					#how many bands in this combo?
					$_num_of_combo = str_replace("BandCombinationParameters-r10 ::= SEQUENCE OF SIZE(1..maxSimultaneousBands-r10[64])","",$_cell_value);
					$_new_combo['num_of_bands'] = (int)str_replace("]","",str_replace("[","",strstr($_num_of_combo,"[")));						
				}					
				elseif (strpos($_cell_value,"bandEUTRA-r10 ::= INTEGER (1..maxFBI[64])") !==false) { #look for a new band
					#increment band position
					$_new_band_poisition++;
					
					#extract band number found [x]
					$_current_band = str_replace("bandEUTRA-r10 ::= INTEGER (1..maxFBI[64])","",$_cell_value);
					$_current_band = (int)str_replace("]","",str_replace("[","",strstr($_current_band,"[")));

					#store new band into combo array
					$_new_combo['band'][$_new_band_poisition] = array();	
					$_new_combo['band'][$_new_band_poisition]['band'] = $_current_band;
				}
				elseif (strpos($_cell_value,"bandParametersUL-r10 ::=") !==false) { #look for band UL support
					#does the band supports UL? (PCC band in the combination)
					if (strpos($_cell_value,"OPTIONAL:Exist")!==false) {
						$_new_combo['band'][$_new_band_poisition]['UL'] = true;
					}
					else {
						$_new_combo['band'][$_new_band_poisition]['UL'] = false;
					}			
				}
				elseif (strpos($_cell_value,"ca-BandwidthClassUL-r10 ::= ENUMERATED") !==false) { #look for UPLNIK indication "ca-BandwidthClassUL-r10 ::= ENUMERATED [c]"
					#extract the class in [x]
					$_class = '';
					$_class = str_replace("]","",str_replace("[","",strstr($_cell_value,"[")));
					
					#if class = "c", then it is a UPlink combo
					if ($_class=="c") {
						$_new_combo['direction'] = "UL";
					}
					elseif (!isset($_new_combo['direction'])) {
						$_new_combo['direction'] = "DL";
					}
				}
				elseif ($_new_combo['direction'] == "UL" AND strpos($_cell_value,"supportedMIMO-CapabilityUL-r10 ::= ENUMERATED") !==false) {#if this is UL band, we try to look for UPLINK layer
					#supportedMIMO-CapabilityUL-r10 ::= ENUMERATED OPTIONAL:Omit
					if (strpos($_cell_value,"OPTIONAL:Omit") !==false) {
						#if Omit, then we hardcode it to "oneLayer"
						$_new_combo['band'][$_new_band_poisition]['MIMO'] = "oneLayer";	
					}
					else {
						#extract the MIMO in [x]
						$_MIMO = '';
						$_MIMO =strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
						$_new_combo['band'][$_new_band_poisition]['MIMO'] = $_MIMO;	
					}
				}
				elseif (strpos($_cell_value,"ca-BandwidthClassDL-r10 ::= ENUMERATED") !==false) { #look for band DL class
					#extract the class in [x]
					$_class = '';
					$_class = str_replace("]","",str_replace("[","",strstr($_cell_value,"[")));
					$_new_combo['band'][$_new_band_poisition]['class'] = strtoupper($_class);		
				}
				elseif ($_new_combo['direction'] != "UL" AND strpos($_cell_value,"supportedMIMO-CapabilityDL-r10 ::= ENUMERATED") !==false) { #if this is DL band, look for DL MIMO
					#extract the MIMO in [x]
					$_MIMO = '';
					$_MIMO =strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
					$_new_combo['band'][$_new_band_poisition]['MIMO'] = $_MIMO;	
				}
				elseif (strpos($_cell_value,"+-") <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}
			}
			elseif (strpos($_cell_value,"supportedBandCombination-r10 ::= SEQUENCE OF SIZE(1..maxBandComb-r10[128])") !== false) { #look for the first line of CA combo array
				#extract number of combos found [x]
				$_num_of_combo = str_replace("supportedBandCombination-r10 ::= SEQUENCE OF SIZE(1..maxBandComb-r10[128])","",$_cell_value);
				$_num_of_combo = (int)str_replace("]","",str_replace("[","",strstr($_num_of_combo,"[")));
				
				
				#check array layer level for the starting line
				$_array_layer_level = strpos($_cell_value,"+-");
				
				$_CA_128_arr['first_row'] = $_row;
				$_CA_128_arr['num_of_combo'] = $_num_of_combo;
				$_CA_128_arr['num_of_combo_r10'] = $_num_of_combo;
			}
		}
		#store the last combo into master array
		if ($_new_combo != null) {
			$_CA_128_arr['combos'][] = $_new_combo;
		}
		##CA COMBINATION 128 END##

		##BCS##
		$_first_row_found = false;
		$_array_layer_level = null;
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			$_bcs = '';
			if ($_first_row_found) {
				
				if (strpos($_cell_value,"supportedBandwidthCombinationSet-r10 ::= BIT STRING") !== false) {
					#do we have BCS info for this combo?
					if (strpos($_cell_value,"OPTIONAL:Exist") !== false) {
						$_bcs = str_replace("supportedBandwidthCombinationSet-r10 ::= BIT STRING SIZE(1..maxBandwidthCombSet-r10[32])","",$_cell_value);
						$_bcs = strstr(str_replace("[","",strstr($_bcs,"[")),"]",true);
						$_bcs = str_split($_bcs);
					}
					else {
						#BCS=0
						$_bcs[0]="1";
					}
					
					#translate BCS bits
					$_bcs_arr = array();
					foreach($_bcs AS $_key => $_bit) {
						if ($_bit=="1") {
							$_bcs_arr[] = $_key;
						}
					}
					$_CA_128_arr['combos'][$_combo_counter]['bcs'] = implode(",",$_bcs_arr);
					$_combo_counter++;
				}
				elseif (strpos($_cell_value,"+-") <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}				
			}
			elseif (strpos($_cell_value,"supportedBandCombinationExt-r10 ::= SEQUENCE OF SIZE(1..maxBandComb-r10[128])") !== false) { #look for the first line of BCS array
				$_first_row_found = true;
				$_combo_counter = 0;
				
				#check array layer level for the starting line
				$_array_layer_level = strpos($_cell_value,"+-");
			}
			
		}			
		##BCS END##

		##Band 65 to 256##
		$_combo_counter = -1;
		$_band_combo_counter = 0;
		$_array_layer_level = null;
		$_first_row_found = false;
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			if ($_first_row_found) {
				#look for first row of each combo
				if (strpos($_cell_value,"BandCombinationParameters-v1090 ::= SEQUENCE OF SIZE(1..maxSimultaneousBands-r10[64])") !== false) {
					$_combo_counter++;
					#reset band combo counter
					$_band_combo_counter = 0;
				}
				elseif (strpos($_cell_value,"bandEUTRA-v1090 ::= INTEGER") !== false) {
					$_band_combo_counter++;
					
					#omit or exist?
					if (strpos($_cell_value,"OPTIONAL:Exist") !== false) {
						#extract the band number
						$_band_num = str_replace("bandEUTRA-v1090 ::= INTEGER (maxFBI-Plus1[65]..maxFBI2[256]) ","",$_cell_value);
						$_band_num = str_replace(" OPTIONAL:Exist","",$_band_num);
						$_band_num = strstr(str_replace("[","",strstr($_band_num,"[")),"]",true);
						
						#replace band number in CA_128 combo
						$_CA_128_arr['combos'][$_combo_counter]['band'][$_band_combo_counter]['band'] = (int)$_band_num;
					}
				}
				elseif (strpos($_cell_value,"+-") <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}				
			} elseif (strpos($_cell_value,"supportedBandCombination-v1090 ::= SEQUENCE OF SIZE(1..maxBandComb-r10[128])") !== false) {
				$_first_row_found = true;
				
				#check array layer level for the starting line
				$_array_layer_level = strpos($_cell_value,"+-");
			}			
		}			
		##Band 65 to 256 END##
		
		##R11 combos##		
		//$_CA_128_arr = array();
		$_new_combo = null;
		$_first_row_found = false;
		$_array_layer_level = null;
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			#did we find the first row of CA 128 array?
			if ($_first_row_found) {
				#look for opening of a combo
				#"bandParameterList-r11 ::= SEQUENCE OF SIZE(1..maxSimultaneousBands-r10[64])"
				if (strpos($_cell_value,"bandParameterList-r11 ::= SEQUENCE OF SIZE(1..maxSimultaneousBands-r10[64])") !==false) {
					#store the existing combo into master array
					if ($_new_combo != null) {
						$_CA_128_arr['combos'][] = $_new_combo;
					}
					
					#reset new combo data
					$_new_combo = array();
					$_new_band_poisition = 0;
					$_current_band = null;
					
					#how many bands in this combo?
					$_num_of_combo = str_replace("bandParameterList-r11 ::= SEQUENCE OF SIZE(1..maxSimultaneousBands-r10[64])","",$_cell_value);
					$_new_combo['num_of_bands'] = (int)str_replace("]","",str_replace("[","",strstr($_num_of_combo,"[")));						
				}					
				elseif (strpos($_cell_value,"bandEUTRA-r11 ::= INTEGER (1..maxFBI2[256])") !==false) { #look for a new band
					#increment band position
					$_new_band_poisition++;
					
					#extract band number found [x]
					$_current_band = str_replace("bandEUTRA-r11 ::= INTEGER (1..maxFBI2[256])","",$_cell_value);
					$_current_band = (int)str_replace("]","",str_replace("[","",strstr($_current_band,"[")));

					#store new band into combo array
					$_new_combo['band'][$_new_band_poisition] = array();	
					$_new_combo['band'][$_new_band_poisition]['band'] = $_current_band;
				}
				elseif (strpos($_cell_value,"bandParametersUL-r11 ::=") !==false) { #look for band UL support
					#does the band supports UL?
					if (strpos($_cell_value,"OPTIONAL:Exist")!==false) {
						$_new_combo['band'][$_new_band_poisition]['UL'] = true;
					}
					else {
						$_new_combo['band'][$_new_band_poisition]['UL'] = false;
					}			
				}
				elseif (strpos($_cell_value,"ca-BandwidthClassUL-r10 ::= ENUMERATED") !==false) { #look for UPLNIK indication "ca-BandwidthClassUL-r10 ::= ENUMERATED [c]"
					#extract the class in [x]
					$_class = '';
					$_class = str_replace("]","",str_replace("[","",strstr($_cell_value,"[")));
					
					#if class = "c", then it is a UPlink combo
					if ($_class=="c") {
						$_new_combo['direction'] = "UL";
					}
					elseif (!isset($_new_combo['direction'])) {
						$_new_combo['direction'] = "DL";
					}
				}
				elseif ($_new_combo['direction'] == "UL" AND strpos($_cell_value,"supportedMIMO-CapabilityUL-r10 ::= ENUMERATED") !==false) {#if this is UL band, we try to look for UPLINK layer
					#supportedMIMO-CapabilityUL-r10 ::= ENUMERATED OPTIONAL:Omit
					if (strpos($_cell_value,"OPTIONAL:Omit") !==false) {
						#if Omit, then we hardcode it to "oneLayer"
						$_new_combo['band'][$_new_band_poisition]['MIMO'] = "oneLayer";	
					}
					else {
						#extract the MIMO in [x]
						$_MIMO = '';
						$_MIMO =strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
						$_new_combo['band'][$_new_band_poisition]['MIMO'] = $_MIMO;	
					}
				}
				elseif (strpos($_cell_value,"ca-BandwidthClassDL-r10 ::= ENUMERATED") !==false) { #look for band DL class
					#extract the class in [x]
					$_class = '';
					$_class = str_replace("]","",str_replace("[","",strstr($_cell_value,"[")));
					$_new_combo['band'][$_new_band_poisition]['class'] = strtoupper($_class);		
				}
				elseif ($_new_combo['direction'] != "UL" AND strpos($_cell_value,"supportedMIMO-CapabilityDL-r10 ::= ENUMERATED") !==false) { #look for DL MIMO
					#extract the MIMO in [x]
					$_MIMO = '';
					$_MIMO =strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
					$_new_combo['band'][$_new_band_poisition]['MIMO'] = $_MIMO;	
				}
				elseif (strpos($_cell_value,"supportedBandwidthCombinationSet-r11 ::= BIT STRING") !==false) { #look for BCS
					#do we have BCS info for this combo?
					$_bcs = null;
					if (strpos($_cell_value,"OPTIONAL:Omit") === false) {
						$_bcs = str_replace("supportedBandwidthCombinationSet-r11 ::= BIT STRING SIZE(1..maxBandwidthCombSet-r10[32])","",$_cell_value);
						$_bcs = strstr(str_replace("[","",strstr($_bcs,"[")),"]",true);
						$_bcs = str_split($_bcs);
					}
					else {
						#BCS=0
						$_bcs[0]="1";
					}

					#translate BCS bits
					$_bcs_arr = array();
					foreach($_bcs AS $_key => $_bit) {
						if ($_bit=="1") {
							$_bcs_arr[] = $_key;
						}
					}
					$_new_combo['bcs'] = implode(",",$_bcs_arr);
				}
				elseif (strpos($_cell_value,"+-") <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}	
			}
			elseif (strpos($_cell_value,"supportedBandCombinationAdd-r11 ::= SEQUENCE OF SIZE(1..maxBandComb-r11[256])") !== false) { #look for the first line of CA combo array
				#extract number of combos found [x]
				$_num_of_combo = str_replace("supportedBandCombinationAdd-r11 ::= SEQUENCE OF SIZE(1..maxBandComb-r11[256])","",$_cell_value);
				$_num_of_combo = (int)str_replace("]","",str_replace("[","",strstr($_num_of_combo,"[")));
				
				$_first_row_found = true;
				$_CA_128_arr['num_of_combo_r11'] = $_num_of_combo;
				$_CA_128_arr['num_of_combo'] = ($_CA_128_arr['num_of_combo']+$_num_of_combo);
				
				#check array layer level for the starting line
				$_array_layer_level = strpos($_cell_value,"+-");
			}
		}
		#store the last combo into master array
		if ($_new_combo != null) {
			$_CA_128_arr['combos'][] = $_new_combo;
		}
		##R11 combos ends##
		
		##v10i0 - double check for MIMO layers for combos 1-128
		$_combo_counter = -1;
		$_band_combo_counter = 0;
		$_array_layer_level = null;
		$_first_row_found = false;
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			if ($_first_row_found) {
				#look for first row of each combo
				if (strpos($_cell_value,"BandCombinationParameters-v10i0 ::= SEQUENCE") !== false) {
					$_combo_counter++;
					#reset band combo counter
					$_band_combo_counter = 0;
				}
				elseif (strpos($_cell_value,"bandParameterList-v10i0 ::= SEQUENCE OF SIZE(1..maxSimultaneousBands-r10[64])") !== false) {
					#we found a combo with MIMO parameters.  reset mimo array to store data for this combo.
					$_combo_mimo_fourLayer = array();
				}
				elseif (strpos($_cell_value,"fourLayerTM3-TM4-r10 ::= ENUMERATED") !== false) {
					$_band_combo_counter++;
					
					#omit or exist?
					if (strpos($_cell_value,"OPTIONAL:Exist") !== false) {				
						#overwrite the v1020 MIMO data for this brand
						$_CA_128_arr['combos'][$_combo_counter]['band'][$_band_combo_counter]['MIMO'] = "fourLayers";
					}
				}
				elseif (strpos($_cell_value,"+-") <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}
			} elseif (strpos($_cell_value,"supportedBandCombination-v10i0 ::= SEQUENCE OF SIZE(1..maxBandComb-r10[128])") !== false) {
				$_first_row_found = true;
				
				#check array layer level for the starting line
				$_array_layer_level = strpos($_cell_value,"+-");
			}
		}	
		##v10i0 END##
		
		##continue v11d0 for combos 129 and up##
		##!!we continue using the same $_band_combo_counter from v10i0
		$_band_combo_counter = 0;
		$_array_layer_level = null;
		$_first_row_found = false;
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			if ($_first_row_found) {
				#look for first row of each combo
				if (strpos($_cell_value,"BandCombinationParameters-v10i0 ::= SEQUENCE") !== false) {
					$_combo_counter++;
					#reset band combo counter
					$_band_combo_counter = 0;
				}
				elseif (strpos($_cell_value,"bandParameterList-v10i0 ::= SEQUENCE OF SIZE(1..maxSimultaneousBands-r10[64])") !== false) {
					#we found a combo with MIMO parameters.  reset mimo array to store data for this combo.
					$_combo_mimo_fourLayer = array();
				}
				elseif (strpos($_cell_value,"fourLayerTM3-TM4-r10 ::= ENUMERATED") !== false) {
					$_band_combo_counter++;
					
					#omit or exist?
					if (strpos($_cell_value,"OPTIONAL:Exist") !== false) {				
						#overwrite the v1020 MIMO data for this brand
						$_CA_128_arr['combos'][$_combo_counter]['band'][$_band_combo_counter]['MIMO'] = "fourLayers";
					}
				}
				elseif (strpos($_cell_value,"+-") <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}
			} elseif (strpos($_cell_value,"supportedBandCombinationAdd-v11d0 ::= SEQUENCE OF SIZE(1..maxBandComb-r11[256])") !== false) {
				$_first_row_found = true;
				
				#check array layer level for the starting line
				$_array_layer_level = strpos($_cell_value,"+-");
			}
		}	
		##v11d0 END##
		
		if ($_remove_single_band) {
			##remove single band combo with class=A##
			foreach($_CA_128_arr['combos'] AS $_key=> $_data) {
				if ($_data['num_of_bands']==1) {
					#is it class=A?
					if ($_data['band'][1]['class']=='A') {
						#remove the combo
						unset($_CA_128_arr['combos'][$_key]);
					}
				}
			}
			##remove single band combo END##
		}
		
		#sort band combinations by band number
		foreach($_CA_128_arr['combos'] AS $_key=> $_data) {
			$_band_arr = $_data['band'];
			
			usort($_band_arr, function($a, $b) {
				return $a['band'] - $b['band'];
			});
			
			$_CA_128_arr['combos'][$_key]['band'] = $_band_arr;
		}
		
		#max mimo arr length
		$mimo_max_length = 0;
		
		#format the CA_128 data into flat array for output table usage
		foreach($_CA_128_arr['combos'] AS $_key => $_data) {
			#get combo #
			
			
			#get band specific data
			$_ca_config = array();
			$_pcc = array();
			$_band_counter = 0;
			$_mimo = array();
			foreach($_data['band'] AS $_band_position => $_band_data) {
				#increment band counter
				$_band_counter++;
				
				#band class
				$_ca_config[] = $_band_data['band'].strtoupper($_band_data['class']);
				
				#pcc
				if ($_band_data['UL']) {
					$_pcc[] = $_band_data['band'];
				}
				
				#mimo
				$_mimo[] = $_band_data['MIMO'];
			}
			
			#save values to combo array
			$_CA_128_arr['combos'][$_key]['ca_num'] = $_key+1;
			$_CA_128_arr['combos'][$_key]['ca_config'] = "CA_".implode("-",$_ca_config);
			$_CA_128_arr['combos'][$_key]['pcc'] = implode(",",$_pcc);
			$_CA_128_arr['combos'][$_key]['mimo'] = $_mimo;
			
			#is this max mimo arr length?
			if (count($_mimo) > $mimo_max_length) {
				$mimo_max_length = count($_mimo);
			}
		}
		
		#standardize all mimo arr with the max length.  fill empty spots
		foreach($_CA_128_arr['combos'] AS $_key => $_data) {
			$_x=0;
			while ($_x<$mimo_max_length) {
				if (!isset($_CA_128_arr['combos'][$_key]['mimo'][$_x])) {
					$_CA_128_arr['combos'][$_key]['mimo'][$_x] = '';
				}
				$_x++;
			}
		}
		
		#store max MIMO arr length#
		$_CA_128_arr['max_mimo_length'] = $mimo_max_length;

		##sort CA combos ##
		#sorting priority
		#1 - CA combo length, #2 - band numeric number, #3 - band class, #4 - combo PCC
		if (isset($_CA_128_arr['combos']) AND !empty($_CA_128_arr['combos'])) {
			$_CA_128_arr['combos'] = sort_ca_combos($_CA_128_arr['combos']);
		}
		##sort CA combos END ##

		#add CA combo data to final json array
		$_final_data['CA_128'] = $_CA_128_arr;		

		return $_final_data;
	}
	/**
	* This function requires excel log saved in single layer array
	* Return array of parsed CA combo data
	*/
	private function Anritsu_CA_R13_parsing($_excelData,$_remove_single_band=true){
		$sheet_cell_value = $_excelData;
			
		##CA COMBINATION 128##
		
		$_CA_128_arr = array();
		$_new_combo = null;
		$_array_layer_level = null;
		foreach($sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			#did we find the first row of CA 128 array?
			if (isset($_CA_128_arr['first_row'])) {
				#look for opening of a combo
				#"differentFallbackSupported-r13"
				if (strpos($_cell_value,"differentFallbackSupported-r13") !==false) {
					#store the existing combo into master array
					if ($_new_combo != null) {
						$_CA_128_arr['combos'][] = $_new_combo;
					}
					
					#reset new combo data
					$_new_combo = array();
					$_new_band_poisition = 0;
					$_current_band = null;
					
					#does this combo supports differentialFallbackSupport?
					if (strpos($_cell_value,"OPTIONAL:Omit") !==false) {
						#if Omit, then it does not support this feature
						$_new_combo['diffFallbackSupport'] = false;	
					}
					else {
						$_new_combo['diffFallbackSupport'] = true;
					}	
				}
				elseif (strpos($_cell_value,"bandParameterList-r13 ::= SEQUENCE OF SIZE(1..maxSimultaneousBands-r10[64])") !==false) { #look for number of bands
					#how many bands in this combo?
					$_num_of_combo = str_replace("bandParameterList-r13 ::= SEQUENCE OF SIZE(1..maxSimultaneousBands-r10[64])","",$_cell_value);
					$_new_combo['num_of_bands'] = (int)str_replace("]","",str_replace("[","",strstr($_num_of_combo,"[")));		
				}
				elseif (strpos($_cell_value,"bandEUTRA-r13 ::= INTEGER (1..maxFBI2[256])") !==false) { #look for a new band
					#increment band position
					$_new_band_poisition++;
					
					#extract band number found [x]
					$_current_band = str_replace("bandEUTRA-r13 ::= INTEGER (1..maxFBI2[256])","",$_cell_value);
					$_current_band = (int)str_replace("]","",str_replace("[","",strstr($_current_band,"[")));

					#store new band into combo array
					$_new_combo['band'][$_new_band_poisition] = array();	
					$_new_combo['band'][$_new_band_poisition]['band'] = $_current_band;
				}
				elseif (strpos($_cell_value,"bandParametersUL-r13 ::=") !==false) { #look for band UL support
					#does the band supports UL? (PCC band in the combination)
					if (strpos($_cell_value,"OPTIONAL:Exist")!==false) {
						$_new_combo['band'][$_new_band_poisition]['UL'] = true;
					}
					else {
						$_new_combo['band'][$_new_band_poisition]['UL'] = false;
					}			
				}
				elseif (strpos($_cell_value,"ca-BandwidthClassUL-r10 ::= ENUMERATED") !==false) { #look for UPLNIK indication "ca-BandwidthClassUL-r10 ::= ENUMERATED [c]"
					#extract the class in [x]
					$_class = '';
					$_class = str_replace("]","",str_replace("[","",strstr($_cell_value,"[")));
					
					#if class = "c", then it is a UPlink combo
					if ($_class=="c") {
						$_new_combo['direction'] = "UL";
					}
					elseif (!isset($_new_combo['direction'])) {
						$_new_combo['direction'] = "DL";
					}
				}
				elseif ($_new_combo['direction'] == "UL" AND strpos($_cell_value,"supportedMIMO-CapabilityUL-r10 ::= ENUMERATED") !==false) {#if this is UL band, we try to look for UPLINK layer
					#supportedMIMO-CapabilityUL-r10 ::= ENUMERATED OPTIONAL:Omit
					if (strpos($_cell_value,"OPTIONAL:Omit") !==false) {
						#if Omit, then we hardcode it to "oneLayer"
						$_new_combo['band'][$_new_band_poisition]['MIMO'] = "oneLayer";	
					}
					else {
						#extract the MIMO in [x]
						$_MIMO = '';
						$_MIMO =strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
						$_new_combo['band'][$_new_band_poisition]['MIMO'] = $_MIMO;	
					}
				}
				elseif (strpos($_cell_value,"ca-BandwidthClassDL-r13 ::= ENUMERATED") !==false) { #look for band DL class
					#extract the class in [x]
					$_class = '';
					$_class = str_replace("]","",str_replace("[","",strstr($_cell_value,"[")));
					$_new_combo['band'][$_new_band_poisition]['class'] = strtoupper($_class);
				}
				elseif ($_new_combo['direction'] != "UL" AND strpos($_cell_value,"supportedMIMO-CapabilityDL-r13 ::= ENUMERATED") !==false) { #if this is DL band, look for DL MIMO
					#extract the MIMO in [x]
					$_MIMO = '';
					$_MIMO =strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
					$_new_combo['band'][$_new_band_poisition]['MIMO'] = $_MIMO;	
				}
				elseif (strpos($_cell_value,"fourLayerTM3-TM4-r13 ::= ENUMERATED") !==false) { #look for fourLayer support
					#does the band supports fourLayer?
					if (strpos($_cell_value,"OPTIONAL:Exist")!==false) {
						$_new_combo['band'][$_new_band_poisition]['MIMO'] = 'fourLayers';
					}			
				}
				elseif (strpos($_cell_value,"supportedBandwidthCombinationSet-r13 ::=") !==false) { #look for BCS
					$_bcs = null;
					
					#if optional Omit, then BCS=0
					if (strpos($_cell_value,"OPTIONAL:Omit") !==false) {
						$_bcs[0] = 1;
					}
					else {
						#extract BCS info
						$_bcs = str_replace("supportedBandwidthCombinationSet-r13 ::= BIT STRING SIZE(1..maxBandwidthCombSet-r10[32])","",$_cell_value);
						$_bcs = strstr(str_replace("[","",strstr($_bcs,"[")),"]",true);
						$_bcs = str_split($_bcs);
					}
					
					#translate BCS bits
					$_bcs_arr = array();
					foreach($_bcs AS $_key => $_bit) {
						if ($_bit=="1") {
							$_bcs_arr[] = $_key;
						}
					}
					
					$_new_combo['bcs'] = implode(",",$_bcs_arr);
				}
				elseif (strpos($_cell_value,"+-") <= $_array_layer_level) { #if we found a new array start, with same layer or lower than master array, we exit the loop
					break;
				}
			}
			elseif (strpos($_cell_value,"supportedBandCombinationReduced-r13 ::= SEQUENCE OF SIZE(1..maxBandComb-r13") !== false) { #look for the first line of CA combo array
				
				#extract number of combos found [x]
				$_num_of_combo = str_replace("supportedBandCombinationReduced-r13 ::= SEQUENCE OF SIZE(1..maxBandComb-r13[384]) ","",$_cell_value);
				$_num_of_combo = (int)str_replace("]","",str_replace("[","",strstr($_num_of_combo,"[")));
								
				#check array layer level for the starting line
				$_array_layer_level = strpos($_cell_value,"+-");

				$_CA_128_arr['first_row'] = $_row;
				$_CA_128_arr['num_of_combo'] = $_num_of_combo;
				$_CA_128_arr['num_of_combo_r13'] = $_num_of_combo;
			}
		}
		#store the last combo into master array
		if ($_new_combo != null) {
			$_CA_128_arr['combos'][] = $_new_combo;
		}
		##CA COMBINATION 128 END##
				
		if ($_remove_single_band) {
			##remove single band combo with class=A##
			foreach($_CA_128_arr['combos'] AS $_key=> $_data) {
				if ($_data['num_of_bands']==1) {
					#is it class=A?
					if ($_data['band'][1]['class']=='A') {
						#remove the combo
						unset($_CA_128_arr['combos'][$_key]);
					}
				}
			}
			##remove single band combo END##
		}
		
		#sort band combinations by band number
		foreach($_CA_128_arr['combos'] AS $_key=> $_data) {
			$_band_arr = $_data['band'];
			
			usort($_band_arr, function($a, $b) {
				return $a['band'] - $b['band'];
			});
			
			$_CA_128_arr['combos'][$_key]['band'] = $_band_arr;
		}
		
		#max mimo arr length
		$mimo_max_length = 0;
		
		#format the CA_128 data into flat array for output table usage
		foreach($_CA_128_arr['combos'] AS $_key => $_data) {
			#get combo #
			
			#get band specific data
			$_ca_config = array();
			$_pcc = array();
			$_band_counter = 0;
			$_mimo = array();
			foreach($_data['band'] AS $_band_position => $_band_data) {
				#increment band counter
				$_band_counter++;
				
				#band class
				$_ca_config[] = $_band_data['band'].strtoupper($_band_data['class']);
				
				#pcc
				if ($_band_data['UL']) {
					$_pcc[] = $_band_data['band'];
				}
				
				#mimo
				$_mimo[] = $_band_data['MIMO'];
			}
			
			#save values to combo array
			$_CA_128_arr['combos'][$_key]['ca_num'] = $_key+1;
			$_CA_128_arr['combos'][$_key]['ca_config'] = "CA_".implode("-",$_ca_config);
			$_CA_128_arr['combos'][$_key]['pcc'] = implode(",",$_pcc);
			$_CA_128_arr['combos'][$_key]['mimo'] = $_mimo;
			
			#is this max mimo arr length?
			if (count($_mimo) > $mimo_max_length) {
				$mimo_max_length = count($_mimo);
			}
		}
		
		#standardize all mimo arr with the max length.  fill empty spots
		foreach($_CA_128_arr['combos'] AS $_key => $_data) {
			$_x=0;
			while ($_x<$mimo_max_length) {
				if (!isset($_CA_128_arr['combos'][$_key]['mimo'][$_x])) {
					$_CA_128_arr['combos'][$_key]['mimo'][$_x] = '';
				}
				$_x++;
			}
		}
		
		#store max MIMO arr length#
		$_CA_128_arr['max_mimo_length'] = $mimo_max_length;
			
		##sort CA combos ##
		#sorting priority
		#1 - CA combo length, #2 - band numeric number, #3 - band class, #4 - combo PCC
		$_CA_128_arr['combos'] = sort_ca_combos($_CA_128_arr['combos']);
		##sort CA combos END ##

		#add CA combo data to final json array
		$_final_data['CA_128'] = $_CA_128_arr;		

		return $_final_data;
	}
	/**
	*
	*/
	function Upload_CA_Excel(){
		global $Session, $DB;
		
		$_success = true;
		
		#Init upload class
		require_once ( 'class.upload.php' );
		$upload = new Upload();
		$upload->set_allowed_extensions( array( 'xls','xlsx','csv' ) );
		$file = $upload->form_upload('files');
		#
		if ($file->init_error){
			$error = $file->error[0];
		}
		#Set the max filesize
		$allowed_filesize = 5 * 1024 * 1024;
		if( $allowed_filesize )
			$file->upload->set_max_filesize( $allowed_filesize );
		#Clean the filename
		$file->clean_filename('real');
		#Store file in server
		if ( !$error ){
			$file_hash = md5_file( $_FILES['files']['tmp_name'] );#Hash before we move it
			$file->move_file( 'uploads/temp',true,true,0644 );
		}
		#
		if (sizeof($file->error)){
			$file->remove();
			$_message = $file->error[0];
			$_success = false;
		}
		/**
		* The file is uploaded lets parse it 
		*/		
		if( $_success ){	
			//save the filename
			$_filename = basename($file->destination_file);
		
			$file_content = $file->getFileContentAsString();

			// Create a temporary file and write the contents to it
			$tempFilePath = tempnam(sys_get_temp_dir(), 'spreadsheet_');
			file_put_contents($tempFilePath, $file_content); // Write file contents to the temp file

			// Extract the file extension to identify the type
			$file_extension = pathinfo($file->destination_file, PATHINFO_EXTENSION);

			// Determine the appropriate reader based on the file extension
			switch (strtolower($file_extension)) {
					case 'csv':
							$reader = new Csv();
							break;
					case 'xlsx':
							$reader = new Xlsx();
							break;
					case 'xls':
							$reader = new Xls();
							break;
					case 'ods':
							$reader = new Ods();
							break;
					default:
							throw new Exception('Unsupported file type: ' . $file_extension);
			}

			// $inputfileType = IOFactory::identify($file->destination_file);
			// $objReader = IOFactory::createReader($inputfileType);
			
			// Load the spreadsheet from the in-memory stream
			// $spreadsheet = $reader->loadFromString($file_content);
			$spreadsheet = IOFactory::load($tempFilePath);
			$worksheet = $spreadsheet->getActiveSheet();

			$sheet_cell_value = array();
			foreach ($worksheet->getRowIterator() as $row) {
					$cellIterator = $row->getCellIterator();
					$cellIterator->setIterateOnlyExistingCells(FALSE);  // Iterate through all cells
					$cells = array();
					foreach ($cellIterator as $cell) {
							if (trim($cell->getValue()) != '') {
									$cells[$cell->getColumn()] = $cell->getValue();  // Store non-empty cell values
							}
					}
					$rowIndex = $row->getRowIndex();
					$sheet_cell_value[$rowIndex] = $cells;  // Store the row's cells in the result array
			}

			// require_once( 'PHPExcel/PHPExcel.php' );
			// $inputfileType = PHPExcel_IOFactory::identify($file->destination_file);
			// $objReader = PHPExcel_IOFactory::createReader($inputfileType);
			// //$objReader->setReadDataOnly(true);
			// $objPHPExcel = $objReader->load( $file->destination_file );
			// $objWorksheet = $objPHPExcel->getSheet(0);
			
			// #store all cell values in this array
			// $sheet_cell_value = array();
			// foreach ($objWorksheet->getRowIterator() as $row) {
			// 	#store all cell values in array
			// 	$cellIterator = $row->getCellIterator();
			// 	$cellIterator->setIterateOnlyExistingCells(FALSE); // This loops through all cells,
			// 	$cells = array();
			// 	foreach ($cellIterator as $cell) {
			// 		if (trim($cell->getValue()) != '') {
			// 			$cells[$cell->getColumn()] = $cell->getValue();
			// 		}
			// 	}
			// 	$rowIndex = $row->getRowIndex ();
			// 	$sheet_cell_value[$rowIndex] = $cells;
			// 	##END here		
			// }
			
			if (empty($sheet_cell_value)) {
				$_success = false;
			}
		}
		
		#drop header row (first row)
		unset($sheet_cell_value[1]);
		
		# Parse the received information to include it in the database safely.
		if( $_success ){
			
			##CA COMBINATION 128##
			
			$_CA_128_arr = array(
				'num_of_combo' => count($sheet_cell_value),
			);
			$_new_combo = null;
			foreach($sheet_cell_value AS $_row => $_data) {
				#A=combo#
				#B=CA config
				#C=BCS
				#D=Direction
				#E=PCC
				#F... = all band layers
				
				$_mimo_arr = array();
				foreach($_data AS $_column => $_value) {
					#if this is not A,B,C,D,E then is MIMO column
					if (!in_array($_column,array('A','B','C','D','E'))) {
						$_mimo_arr[] = $_value;
					}
				}
				
				#find out number of bands in this configuration
				$band_config = explode("-",str_replace("CA_","",$_data['B']));
				
				$band_arr = array();
				$band_arr_counter = 0;
				foreach($band_config AS $_key => $_config) {
					$band_arr_counter++;
					
					$_config_arr = preg_split('#(?<=\d)(?=[a-z])#i',  $_config);
					
					if ($_config_arr[0] == $_data['E']) {
						$_pcc = 1;
					}
					else {
						$_pcc = '';
					}
					$band_arr[$band_arr_counter] = array(
						'band'	=> $_config_arr[0],
						'UL'	=> $_pcc,
						'class' => $_config_arr[1],
						'MIMO'	=> $_mimo_arr[$_key],
					);						
				}
				
				
				$_CA_128_arr['combos'][$_row-2] = array(
					'num_of_bands' => count($band_arr),
					'band' => $band_arr,
					'bcs' => $_data['C'],
					'direction' => $_data['D'],
					'ca_num' => $_row-1,
					'ca_config' => $_data['B'],
					'pcc' => $_data['D'],
					'mimo' => $_mimo_arr,
				);
			}
			##CA COMBINATION 128 END##
			
			#max mimo arr length
			$mimo_max_length = 0;
			
			#format the CA_128 data into flat array for output table usage
			foreach($_CA_128_arr['combos'] AS $_key => $_data) {
				#get combo #
				
				
				#get band specific data
				$_ca_config = array();
				$_pcc = array();
				$_band_counter = 0;
				$_mimo = array();
				foreach($_data['band'] AS $_band_position => $_band_data) {
					#increment band counter
					$_band_counter++;
					
					#band class
					$_ca_config[] = $_band_data['band'].strtoupper($_band_data['class']);
					
					#pcc
					if ($_band_data['UL']) {
						$_pcc = $_band_data['band'];
					}
					
					#mimo
					$_mimo[] = $_band_data['MIMO'];
				}
				
				#save values to combo array
				$_CA_128_arr['combos'][$_key]['ca_num'] = $_key+1;
				$_CA_128_arr['combos'][$_key]['ca_config'] = "CA_".implode("-",$_ca_config);
				$_CA_128_arr['combos'][$_key]['pcc'] = $_pcc;
				$_CA_128_arr['combos'][$_key]['mimo'] = $_mimo;
				
				#is this max mimo arr length?
				if (count($_mimo) > $mimo_max_length) {
					$mimo_max_length = count($_mimo);
				}
			}
			
			##validate combos data
			$_error=false;
			$_error_message = '';
			foreach($_CA_128_arr['combos'] AS $_key => $_data) {
				###validate ca_config
				$_ca_config = $_data['ca_config'];
				#does it start with "CA_"?
				if (preg_match('#^CA_#',$_ca_config) !==1 ) {
					$_error=true;
				}
				else {
					#check if each band has the format of [band#][class]
					$band_config = explode("-",str_replace("CA_","",$_ca_config));
					$band_arr = array();
					foreach($band_config AS $_band_key => $_config) {
						$_config_arr = preg_split('#(?<=\d)(?=[a-z])#i',  $_config);
						
						#numeric band#?
						if (!is_numeric($_config_arr[0])) {
							$_error=true;
						}
						else {
							#single alphabet for the class?
							if (strlen($_config_arr[1]) > 0 AND (!ctype_alpha($_config_arr[1]) OR strlen($_config_arr[1]) > 1)) {
								$_error=true;								
							}
						}
						
						#break the loop if there is an error
						if ($_error) {
							break;
						}
					}					
				}
				
				#break the loop if there is an error
				if ($_error) {
					$_error_message = "Invalid data in cell B".($_key+1).".  Cell Value: ".$_ca_config."<br/>(Example: CA_2A-4A)";
					break;
				}
				
				###validate BCS
				$_bcs = explode(",",$_data['bcs']);
				foreach($_bcs AS $_bit) {
					if (!is_numeric(trim($_bit))) {
						$_error = true;
						break;
					}
				}
				#break the loop if there is an error
				if ($_error) {
					$_error_message = "Invalid data in cell C".($_key+1).".  Cell Value: ".$_data['bcs']."<br/>(Example: 0,1,2)";
					break;
				}
				
				###validate Direction
				if ($_data['direction'] != "DL" AND $_data['direction'] != 'UL' ) {
					$_error = true;
				}
				
				if ($_error) {
					$_error_message = "Invalid data in cell D".($_key+1).".  Cell Value: ".$_data['direction']."<br/>(Example: UL,DL)";
					break;
				}
				
				###validate pcc
				$_pcc = explode(",",$_data['pcc']);
				foreach($_pcc AS $_value) {
					if (!is_numeric(trim($_value)) AND trim($_value) !="") {
						$_error = true;
						break;
					}
				}
				#break the loop if there is an error
				if ($_error) {
					$_error_message = "Invalid data in cell E".($_key+1)."<br/>(Please enter the PCC band number without the class)";
					break;
				}
			}
			
			if (!$_error) {
				#standardize all mimo arr with the max length.  fill empty spots
				foreach($_CA_128_arr['combos'] AS $_key => $_data) {
					$_x=0;
					while ($_x<$mimo_max_length) {
						if (!isset($_CA_128_arr['combos'][$_key]['mimo'][$_x])) {
							$_CA_128_arr['combos'][$_key]['mimo'][$_x] = '';
						}
						$_x++;
					}
				}
				
				#store max MIMO arr length
				$_CA_128_arr['max_mimo_length'] = $mimo_max_length;

				#add CA combo data to finall json array
				$_final_data['CA_128'] = $_CA_128_arr;	
			}
			else {
				#add error message to the final array
				$_final_data['error'] = true;
				$_final_data['error_message'] = $_error_message;
			}
			
			#store the filename 
			$_final_data['filename'] = $_filename;
		}
		#		
		$_output = array(
			"size" 	=> $file->filesize,
			"type"				=> $file->mimetype,
			"data"				=> json_encode($_final_data)
		);
		http_json_return( $_success, $_message, $_output, true, true );
	}
	/**
	*
	*/
	function Upload_LTE_Band_Excel(){
		global $Session, $DB;
		
		$_success = true;
		
		#Init upload class
		require_once ( 'class.upload.php' );
		$upload = new Upload();
		$upload->set_allowed_extensions( array( 'xls','xlsx','csv' ) );
		$file = $upload->form_upload('files');
		#
		if ($file->init_error){
			$error = $file->error[0];
		}
		#Set the max filesize
		$allowed_filesize = 5 * 1024 * 1024;
		if( $allowed_filesize )
			$file->upload->set_max_filesize( $allowed_filesize );
		#Clean the filename
		$file->clean_filename('real');
		#Store file in server
		if ( !$error ){
			$file_hash = md5_file( $_FILES['files']['tmp_name'] );#Hash before we move it
			$file->move_file( 'uploads/temp',true,true,0644 );
		}
		#
		if (sizeof($file->error)){
			$file->remove();
			$_message = $file->error[0];
			$_success = false;
		}
		/**
		* The file is uploaded lets parse it 
		*/		
		if( $_success ){	
			//save the filename
			$_filename = basename($file->destination_file);
			
			$file_content = $file->getFileContentAsString();

			// Create a temporary file and write the contents to it
			$tempFilePath = tempnam(sys_get_temp_dir(), 'spreadsheet_');
			file_put_contents($tempFilePath, $file_content); // Write file contents to the temp file

			// Extract the file extension to identify the type
			$file_extension = pathinfo($file->destination_file, PATHINFO_EXTENSION);

			// Determine the appropriate reader based on the file extension
			switch (strtolower($file_extension)) {
					case 'csv':
							$reader = new Csv();
							break;
					case 'xlsx':
							$reader = new Xlsx();
							break;
					case 'xls':
							$reader = new Xls();
							break;
					case 'ods':
							$reader = new Ods();
							break;
					default:
							throw new Exception('Unsupported file type: ' . $file_extension);
			}

			// $inputfileType = IOFactory::identify($file->destination_file);
			// $objReader = IOFactory::createReader($inputfileType);
			
			// Load the spreadsheet from the in-memory stream
			// $spreadsheet = $reader->loadFromString($file_content);
			$spreadsheet = IOFactory::load($tempFilePath);
			$worksheet = $spreadsheet->getActiveSheet();

			$sheet_cell_value = array();
			foreach ($worksheet->getRowIterator() as $row) {
					$cellIterator = $row->getCellIterator();
					$cellIterator->setIterateOnlyExistingCells(FALSE);  // Iterate through all cells
					$cells = array();
					foreach ($cellIterator as $cell) {
							if (trim($cell->getValue()) != '') {
									$cells[$cell->getColumn()] = $cell->getValue();  // Store non-empty cell values
							}
					}
					$rowIndex = $row->getRowIndex();
					$sheet_cell_value[$rowIndex] = $cells;  // Store the row's cells in the result array
			}

			// $inputfileType = PHPExcel_IOFactory::identify($file->destination_file);
			// $objReader = PHPExcel_IOFactory::createReader($inputfileType);
			// //$objReader->setReadDataOnly(true);
			// $objPHPExcel = $objReader->load( $file->destination_file );
			// $objWorksheet = $objPHPExcel->getSheet(0);
			
			// #store all cell values in this array
			// $sheet_cell_value = array();
			// foreach ($objWorksheet->getRowIterator() as $row) {
			// 	#store all cell values in array
			// 	$cellIterator = $row->getCellIterator();
			// 	$cellIterator->setIterateOnlyExistingCells(FALSE); // This loops through all cells,
			// 	$cells = array();
			// 	foreach ($cellIterator as $cell) {
			// 		if (trim($cell->getValue()) != '') {
			// 			$cells[$cell->getColumn()] = $cell->getValue();
			// 		}
			// 	}
			// 	$rowIndex = $row->getRowIndex ();
			// 	$sheet_cell_value[$rowIndex] = $cells;
			// 	##END here		
			// }
			
			if (empty($sheet_cell_value)) {
				$_success = false;
			}
		}

		#drop header row (first row)
		unset($sheet_cell_value[1]);
		
		# Parse the received information to include it in the database safely.
		if( $_success ){
			
			##LTE Bands list##
			
			$_new_band = null;
			foreach($sheet_cell_value AS $_row => $_data) {
				#A=band#
				#B=Band
				#C=MIMO
				
				$_LTE_bands_arr['LTE_bands_final'][] = array(
					'band_num'	=> $_data['A'],
					'band_name' => $_data['B'],
					'mimo'		=> $_data['C'],
				);
			}
			##LTE Bands list END##
			
			#number of bands
			$_LTE_bands_arr['num_of_bands'] = count($_LTE_bands_arr['LTE_bands_final']);

			##validate bands data
			$_error=false;
			$_error_message = '';
			foreach($_LTE_bands_arr['LTE_bands_final'] AS $_key => $_data) {
				#does it start with "B"?
				if (preg_match('#^B#',$_data['band_name']) !==1 ) {
					$_error=true;
				}
				else {
					#check if each band has the format of B[num]
					#numeric?
					if (!is_numeric(str_replace("B","",$_data['band_name']))) {
						$_error=true;
					}				
				}
				
				#break the loop if there is an error
				if ($_error) {
					$_error_message = "Invalid data in cell B".($_key+1).".  Cell Value: ".$_data['band_name']."<br/>(Example: B2, B17, B66)";
					break;
				}
			}
			
			if (!$_error) {
				#add lte_data data to final json array
				$_final_data = $_LTE_bands_arr;	
			}
			else {
				#add error message to the final array
				$_final_data['error'] = true;
				$_final_data['error_message'] = $_error_message;
			}
			
			#store the filename 
			$_final_data['filename'] = $_filename;
		}
		#		
		$_output = array(
			"size" 	=> $file->filesize,
			"type"				=> $file->mimetype,
			"data"				=> json_encode($_final_data)
		);
		http_json_return( $_success, $_message, $_output, true, true );
	}
	/**
	*
	*/
	function Upload_NR_Band_Excel(){
		global $Session, $DB;
		
		$_success = true;
		
		#Init upload class
		require_once ( 'class.upload.php' );
		$upload = new Upload();
		$upload->set_allowed_extensions( array( 'xls','xlsx','csv' ) );
		$file = $upload->form_upload('files');
		#
		if ($file->init_error){
			$error = $file->error[0];
		}
		#Set the max filesize
		$allowed_filesize = 5 * 1024 * 1024;
		if( $allowed_filesize )
			$file->upload->set_max_filesize( $allowed_filesize );
		#Clean the filename
		$file->clean_filename('real');
		#Store file in server
		if ( !$error ){
			$file_hash = md5_file( $_FILES['files']['tmp_name'] );#Hash before we move it
			$file->move_file( 'uploads/temp',true,true,0644 );
		}
		#
		if (sizeof($file->error)){
			$file->remove();
			$_message = $file->error[0];
			$_success = false;
		}
		/**
		* The file is uploaded lets parse it 
		*/		
		if( $_success ){	
			//save the filename
			$_filename = basename($file->destination_file);
			
			$file_content = $file->getFileContentAsString();

			// Create a temporary file and write the contents to it
			$tempFilePath = tempnam(sys_get_temp_dir(), 'spreadsheet_');
			file_put_contents($tempFilePath, $file_content); // Write file contents to the temp file

			// Extract the file extension to identify the type
			$file_extension = pathinfo($file->destination_file, PATHINFO_EXTENSION);

			// Determine the appropriate reader based on the file extension
			switch (strtolower($file_extension)) {
					case 'csv':
							$reader = new Csv();
							break;
					case 'xlsx':
							$reader = new Xlsx();
							break;
					case 'xls':
							$reader = new Xls();
							break;
					case 'ods':
							$reader = new Ods();
							break;
					default:
							throw new Exception('Unsupported file type: ' . $file_extension);
			}

			// $inputfileType = IOFactory::identify($file->destination_file);
			// $objReader = IOFactory::createReader($inputfileType);
			
			// Load the spreadsheet from the in-memory stream
			// $spreadsheet = $reader->loadFromString($file_content);
			$spreadsheet = IOFactory::load($tempFilePath);
			$worksheet = $spreadsheet->getActiveSheet();

			$sheet_cell_value = array();
			foreach ($worksheet->getRowIterator() as $row) {
					$cellIterator = $row->getCellIterator();
					$cellIterator->setIterateOnlyExistingCells(FALSE);  // Iterate through all cells
					$cells = array();
					foreach ($cellIterator as $cell) {
							if (trim($cell->getValue()) != '') {
									$cells[$cell->getColumn()] = $cell->getValue();  // Store non-empty cell values
							}
					}
					$rowIndex = $row->getRowIndex();
					$sheet_cell_value[$rowIndex] = $cells;  // Store the row's cells in the result array
			}

			// require_once( 'PHPExcel/PHPExcel.php' );
			// $inputfileType = PHPExcel_IOFactory::identify($file->destination_file);
			// $objReader = PHPExcel_IOFactory::createReader($inputfileType);
			// //$objReader->setReadDataOnly(true);
			// $objPHPExcel = $objReader->load( $file->destination_file );
			// $objWorksheet = $objPHPExcel->getSheet(0);
			
			// #store all cell values in this array
			// $sheet_cell_value = array();
			// foreach ($objWorksheet->getRowIterator() as $row) {
			// 	#store all cell values in array
			// 	$cellIterator = $row->getCellIterator();
			// 	$cellIterator->setIterateOnlyExistingCells(FALSE); // This loops through all cells,
			// 	$cells = array();
			// 	foreach ($cellIterator as $cell) {
			// 		if (trim($cell->getValue()) != '') {
			// 			$cells[$cell->getColumn()] = $cell->getValue();
			// 		}
			// 	}
			// 	$rowIndex = $row->getRowIndex ();
			// 	$sheet_cell_value[$rowIndex] = $cells;
			// 	##END here		
			// }
			
			if (empty($sheet_cell_value)) {
				$_success = false;
			}
		}
		
		#drop header row (first row)
		unset($sheet_cell_value[1]);
		
		# Parse the received information to include it in the database safely.
		if( $_success ){
			
			##NR Bands list##
			
			$_new_band = null;
			foreach($sheet_cell_value AS $_row => $_data) {
				#A=band#
				#B=Band
				#C=DSS
				
				$_NR_bands_arr['NR_bands_final'][] = array(
					'band_num'	=> $_data['A'],
					'band_name' => $_data['B'],
					'dss'		=> $_data['C'],
				);
			}
			##NR Bands list END##
			
			#number of bands
			$_NR_bands_arr['num_of_bands'] = count($_NR_bands_arr['NR_bands_final']);

			##validate bands data
			$_error=false;
			$_error_message = '';
			foreach($_NR_bands_arr['NR_bands_final'] AS $_key => $_data) {
				#does it start with "n"?
				if (preg_match('#^n#',$_data['band_name']) !==1 ) {
					$_error=true;
				}
				else {
					#check if each band has the format of n[num]
					#numeric?
					if (!is_numeric(str_replace("n","",$_data['band_name']))) {
						$_error=true;
					}				
				}
				
				#break the loop if there is an error
				if ($_error) {
					$_error_message = "Invalid data in cell B".($_key+1).".  Cell Value: ".$_data['band_name']."<br/>(Example: n2, n17, n66)";
					break;
				}
			}
			
			if (!$_error) {
				#add lte_data data to final json array
				$_final_data = $_NR_bands_arr;	
			}
			else {
				#add error message to the final array
				$_final_data['error'] = true;
				$_final_data['error_message'] = $_error_message;
			}
			
			#store the filename 
			$_final_data['filename'] = $_filename;
		}
		#		
		$_output = array(
			"size" 	=> $file->filesize,
			"type"				=> $file->mimetype,
			"data"				=> json_encode($_final_data)
		);
		http_json_return( $_success, $_message, $_output, true, true );
	}
	/**
	*
	*/
	function Upload_ENDC_Excel(){
		global $Session, $DB;
		
		$_success = true;
		
		#Init upload class
		require_once ( 'class.upload.php' );
		$upload = new Upload();
		$upload->set_allowed_extensions( array( 'xls','xlsx','csv' ) );
		$file = $upload->form_upload('files');
		#
		if ($file->init_error){
			$error = $file->error[0];
		}
		#Set the max filesize
		$allowed_filesize = 5 * 1024 * 1024;
		if( $allowed_filesize )
			$file->upload->set_max_filesize( $allowed_filesize );
		#Clean the filename
		$file->clean_filename('real');
		#Store file in server
		if ( !$error ){
			$file_hash = md5_file( $_FILES['files']['tmp_name'] );#Hash before we move it
			$file->move_file( 'uploads/temp',true,true,0644 );
		}
		#
		if (sizeof($file->error)){
			$file->remove();
			$_message = $file->error[0];
			$_success = false;
		}
		/**
		* The file is uploaded lets parse it 
		*/		
		if( $_success ){	
			//save the filename
			$_filename = basename($file->destination_file);
			
			$file_content = $file->getFileContentAsString();

			// Create a temporary file and write the contents to it
			$tempFilePath = tempnam(sys_get_temp_dir(), 'spreadsheet_');
			file_put_contents($tempFilePath, $file_content); // Write file contents to the temp file

			// Extract the file extension to identify the type
			$file_extension = pathinfo($file->destination_file, PATHINFO_EXTENSION);

			// Determine the appropriate reader based on the file extension
			switch (strtolower($file_extension)) {
					case 'csv':
							$reader = new Csv();
							break;
					case 'xlsx':
							$reader = new Xlsx();
							break;
					case 'xls':
							$reader = new Xls();
							break;
					case 'ods':
							$reader = new Ods();
							break;
					default:
							throw new Exception('Unsupported file type: ' . $file_extension);
			}

			// $inputfileType = IOFactory::identify($file->destination_file);
			// $objReader = IOFactory::createReader($inputfileType);
			
			// Load the spreadsheet from the in-memory stream
			// $spreadsheet = $reader->loadFromString($file_content);
			$spreadsheet = IOFactory::load($tempFilePath);
			$worksheet = $spreadsheet->getActiveSheet();

			$sheet_cell_value = array();
			foreach ($worksheet->getRowIterator() as $row) {
					$cellIterator = $row->getCellIterator();
					$cellIterator->setIterateOnlyExistingCells(FALSE);  // Iterate through all cells
					$cells = array();
					foreach ($cellIterator as $cell) {
							if (trim($cell->getValue()) != '') {
									$cells[$cell->getColumn()] = $cell->getValue();  // Store non-empty cell values
							}
					}
					$rowIndex = $row->getRowIndex();
					$sheet_cell_value[$rowIndex] = $cells;  // Store the row's cells in the result array
			}

			// require_once( 'PHPExcel/PHPExcel.php' );
			// $inputfileType = PHPExcel_IOFactory::identify($file->destination_file);
			// $objReader = PHPExcel_IOFactory::createReader($inputfileType);
			// //$objReader->setReadDataOnly(true);
			// $objPHPExcel = $objReader->load( $file->destination_file );
			// $objWorksheet = $objPHPExcel->getSheet(0);
			
			// #store all cell values in this array
			// $sheet_cell_value = array();
			// foreach ($objWorksheet->getRowIterator() as $row) {
			// 	#store all cell values in array
			// 	$cellIterator = $row->getCellIterator();
			// 	$cellIterator->setIterateOnlyExistingCells(FALSE); // This loops through all cells,
			// 	$cells = array();
			// 	foreach ($cellIterator as $cell) {
			// 		if (trim($cell->getValue()) != '') {
			// 			$cells[$cell->getColumn()] = $cell->getValue();
			// 		}
			// 	}
			// 	$rowIndex = $row->getRowIndex ();
			// 	$sheet_cell_value[$rowIndex] = $cells;
			// 	##END here		
			// }
			
			if (empty($sheet_cell_value)) {
				$_success = false;
			}
		}
		
		#drop header row (first row)
		unset($sheet_cell_value[1]);

		# Parse the received information to include it in the database safely.
		if( $_success ){
			
			##ENDC list##
			
			$_new_combo = null;
			$_last_combo_num = 0;
			$_master_ENDC_arr = array();
			$_max_fsc_mimo_length = 0;
			foreach($sheet_cell_value AS $_row => $_data) {
				
				#is this a new combo? If yes, we push the combo data into master array and start fresh
				if ($_data['B']!=$_last_combo_num){
					#If not first combo, we store the combo before saving next new combo
					if ($_new_combo!=null) {
						#we save the combo and start the next new combo
						$_master_ENDC_arr['ENDC_final'][] = $_new_combo;
						
						#start new combo
						$_new_combo = null;
					}
						
					##combo pattern
					#A=combo count
					#B=combo num
					#C=DL_config
					#D=UL_config
					#E=fsc
					#F..=mimo_set
					
					#store all info into new combo
					$_new_combo = array(
						'combo_count'	=> $_data['A'],
						'combo_num' 	=> $_data['B'],
						'DL_config'		=> $_data['C'],
						'UL_config'		=> $_data['D'],
						'fsc'			=> "".$_data['E'],
					);
				}
				
				#store mimo_set data into the combo
				#let's extract mimo_set starting from F cell.  is dynamic number of mimo range so we want to start and F and run until end of the array
				$_found_F = false;
				$_mimo_set = array();
				foreach($_data AS $_cell_key =>$_cell_data) {
					if ($_cell_key =="F" OR $_found_F) {
						$_found_F = true;
						
						#store mimo info.  (we match the original parser array tree pattern to keep the captured result consistent format)
						$_mimo_set['mimo_set'][] = $_cell_data;
					}
				}
				
				$_new_combo['fsc_sets']['fsc_mimo']['fsc_combo'][] = $_mimo_set;
				
				#store max mimo_set length
				if ($_max_fsc_mimo_length < count($_mimo_set['mimo_set'])) {
					$_max_fsc_mimo_length = count($_mimo_set['mimo_set']);
					
					#store in master array
					$_master_ENDC_arr['final_fsc_mapping']['max_fsc_mimo_length'] = $_max_fsc_mimo_length;
				}
				
				#memorize this combo_num
				$_last_combo_num = $_new_combo['combo_num'];				
				
			}
			#push last combo
			if ($_new_combo!=null) {
				#we save the combo and start the next new combo
				$_master_ENDC_arr['ENDC_final'][] = $_new_combo;
				
				$_master_ENDC_arr['num_of_combos'] = count($_master_ENDC_arr['ENDC_final']);
			}
			
			#format all mimo_set to have same length of max_fsc_mimo_length
			foreach($_master_ENDC_arr['ENDC_final'] AS $_key => $_data) {
				foreach($_data['fsc_sets']['fsc_mimo']['fsc_combo'] AS $_combo_key => $_mimo_data) {
					
					$_x = 0;
					while ($_x < $_master_ENDC_arr['final_fsc_mapping']['max_fsc_mimo_length']) {
						#do we have a value yet?
						if (!isset($_mimo_data['mimo_set'][$_x])) {
							$_master_ENDC_arr['ENDC_final'][$_key]['fsc_sets']['fsc_mimo']['fsc_combo'][$_combo_key]['mimo_set'][$_x] = '';
						}						
						$_x++;
					}
				}
			}					
			##ENDC list END##

			##validate combos data
			$_error=false;
			$_error_message = '';
			foreach($_master_ENDC_arr['ENDC_final'] AS $_key => $_data) {
				###validate DL_config
				$_DL_config = $_data['DL_config'];

				#check if each band has the format of [band#][class]
				$band_config = explode("-",$_DL_config);
				$band_arr = array();
				foreach($band_config AS $_band_key => $_config) {
					$_config_arr = preg_split('#(?<=\d)(?=[a-z])#i',  str_replace("n","",$_config));
										
					#numeric band#?
					if (!is_numeric($_config_arr[0])) {
						$_error=true;
					}
					else {
						#single alphabet for the class?
						if (strlen($_config_arr[1]) > 0 AND (!ctype_alpha($_config_arr[1]) OR strlen($_config_arr[1]) > 1)) {
							$_error=true;	
						}
					}
					
					#break the loop if there is an error
					if ($_error) {
						
						break;
					}
				}
				
				#break the loop if there is an error
				if ($_error) {
					$_error_message = "Invalid data in cell C".($_key+1).".  Cell Value: ".$_ca_config."<br/>(Example: 2A-5A-n66A)";
					break;
				}

				###validate UL_config
				$_UL_config = $_data['UL_config'];

				#check if each band has the format of [band#][class]
				$band_config = explode("-",$_UL_config);
				$band_arr = array();
				foreach($band_config AS $_band_key => $_config) {
					$_config_arr = preg_split('#(?<=\d)(?=[a-z])#i', str_replace("n","",$_config));
					
					#numeric band#?
					if (!is_numeric($_config_arr[0])) {
						$_error=true;
					}
					else {
						#single alphabet for the class?
						if (strlen($_config_arr[1]) > 0 AND (!ctype_alpha($_config_arr[1]) OR strlen($_config_arr[1]) > 1)) {
							$_error=true;								
						}
					}
					
					#break the loop if there is an error
					if ($_error) {
						break;
					}
				}
				
				#break the loop if there is an error
				if ($_error) {
					$_error_message = "Invalid data in cell D".($_key+1).".  Cell Value: ".$_ca_config."<br/>(Example: 2A-n66A)";
					break;
				}
				
				
				###validate fsc
				$_bcs = explode(",",$_data['fsc']);
				foreach($_bcs AS $_bit) {
					if (!is_numeric(trim($_bit))) {
						$_error = true;
						break;
					}
				}
				#break the loop if there is an error
				if ($_error) {
					$_error_message = "Invalid data in cell E".($_key+1).".  Cell Value: ".$_data['bcs']."<br/>(Example: 1 [numeric value])";
					break;
				}
			}
			
			if (!$_error) {
				#add endc data to final json array
				$_final_data = $_master_ENDC_arr;	
			}
			else {
				#add error message to the final array
				$_final_data['error'] = true;
				$_final_data['error_message'] = $_error_message;
			}
			
			#store the filename 
			$_final_data['filename'] = $_filename;
		}

		#		
		$_output = array(
			"size" 	=> $file->filesize,
			"type"				=> $file->mimetype,
			"data"				=> json_encode($_final_data)
		);
		http_json_return( $_success, $_message, $_output, true, true );
	}
	/**
	 * 
	 * @return 
	 */
	private function Anritsu_LTE_Bands(){
		global $Session,$DB,$hiddens;
		global $data_project;
		#
		include_once('functions.files.php');
		#		
		//files_delete_temp( 'uploads/temp', 120 );
		# Title
		//$Session->title = html_set_title( sprintf( string_get_word('%s'), $data_project['project_name'] ) );	
		
		#generate new CSRF token
		create_csrf_token();
		
		# Load module template
		template_load( 'parser.anritsu_lte_bands' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * 
	 * @return 
	 */
	private function Anritsu_NR_Bands(){
		global $Session,$DB,$hiddens;
		global $data_project;
		#
		include_once('functions.files.php');
		#		
		//files_delete_temp( 'uploads/temp', 120 );
		# Title
		//$Session->title = html_set_title( sprintf( string_get_word('%s'), $data_project['project_name'] ) );	
		
		#generate new CSRF token
		create_csrf_token();
		
		# Load module template
		template_load( 'parser.anritsu_nr_bands' );
		system_garbage_collection();
		return true;		
	}
	/**
	 * 
	 * @return 
	 */
	private function Anritsu_SA_Combos(){
		global $Session,$DB,$hiddens;
		global $data_project;
		#
		include_once('functions.files.php');
		#		
		//files_delete_temp( 'uploads/temp', 120 );
		# Title
		//$Session->title = html_set_title( sprintf( string_get_word('%s'), $data_project['project_name'] ) );	
		
		#generate new CSRF token
		create_csrf_token();

		# Load module template
		template_load( 'parser.anritsu_sa_combos' );
		system_garbage_collection();		
		return true;		
	}
	/**
	 * 
	 * @return 
	 */
	private function Anritsu_ENDC_Combos(){
		global $Session,$DB,$hiddens;
		global $data_project;
		#
		include_once('functions.files.php');
		#		
		//files_delete_temp( 'uploads/temp', 120 );
		# Title
		//$Session->title = html_set_title( sprintf( string_get_word('%s'), $data_project['project_name'] ) );	
		
		#generate new CSRF token
		create_csrf_token();
		
		# Load module template
		template_load( 'parser.anritsu_endc_combos' );
		system_garbage_collection();
		return true;		
	}
	/**
	* DONE
	*/
	function Upload_Anritsu_LTE_Bands(){
		global $Session, $DB;
		//ini_set('memory_limit', '1024M'); // increase PHP memory limit to 1G
		$_success = true;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('parser',array( 'do'=>'anritsu_lte_bands' )) );
			return true;
		}
		
		#extract filename and extension
		$name_arr = explode(".", $_FILES['files']['name']);
        $ext = array_pop($name_arr);
        $txt = implode(".", $name_arr);
		
		#check if this is valid file format
		$valid_formats = ["csv"];
		if (!in_array(strtolower($ext), $valid_formats)) {	
				
			$_output = array(
				'error_message' => "Invalid file format.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}
		
		//check mime type		
		$mime_type_match = ["text/plain","text/csv"];
		$finfo = finfo_open(FILEINFO_MIME); 
		$mime_type = explode(";",finfo_file($finfo, $_FILES['files']['tmp_name']));
		if (!in_array($mime_type[0],$mime_type_match)) {
			$_output = array(
				'error_message' => "Invalid file.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}	
		
		#check size limit
		$size_limit_mb = 8; //8MB
		$size = $_FILES["files"]["size"];
		//make sure file size is less than size limit
        if ($size > (1024*1024*$size_limit_mb) ) {
			$_output = array(
				'error_message' => "Invalid file.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}
		
		#Init upload class
		require_once ( 'class.upload.php' );
		$upload = new Upload();
		$upload->set_allowed_extensions( array( 'csv' ) );
		$file = $upload->form_upload('files');
		#
		if ($file->init_error){
			$error = $file->error[0];
		}
		#Set the max filesize
		$allowed_filesize = 8 * 1024 * 1024;
		if( $allowed_filesize )
			$file->upload->set_max_filesize( $allowed_filesize );
		#Clean the filename
		$file->clean_filename('unique_ext');
		
		#replace unique name = realname
		$file->uniqueFilename = $file->realname;
		
		#Store file in server
		if ( !$error ){
			$file_hash = md5_file( $_FILES['files']['tmp_name'] );#Hash before we move it
			$file->move_file( 'uploads/temp',true,true,0644 );
		}
		#
		if (sizeof($file->error)){
			$file->remove();
			$_message = $file->error[0];
			$_success = false;
		}
		/**
		* The file is uploaded lets parse it and include it in the database
		*/		
		if( $_success ){	
			#store all cell values in this array
			$sheet_cell_value = array();
			$rowIndex = 0;
			
			$file_to_read = $file->getFileContent();
			if($file_to_read !== FALSE){
				while(($data = fgetcsv($file_to_read)) !== FALSE){
					$rowIndex++;
					$cells = array();
					for($i = 0; $i < count($data); $i++) {
						$cells[$i] = $data[$i];
					}
					$sheet_cell_value[$rowIndex] = $cells;
				}					
				fclose($file_to_read);
				$file->remove();
			}
			
			/*
			require_once( 'PHPExcel/PHPExcel.php' );
			$inputfileType = PHPExcel_IOFactory::identify($file->destination_file);
			$objReader = PHPExcel_IOFactory::createReader($inputfileType);
			//$objReader->setReadDataOnly(true);
			$objPHPExcel = $objReader->load( $file->destination_file );
			$objWorksheet = $objPHPExcel->getSheet(0);
			
			#store all cell values in this array
			$sheet_cell_value = array();
			foreach ($objWorksheet->getRowIterator() as $row) {
				//reset the time limit counter on each row so we can work around maximum execution time limit for PHP setting.
				set_time_limit(20);
				
				#store all cell values in array
				$cellIterator = $row->getCellIterator();
				$cellIterator->setIterateOnlyExistingCells(true); // false = loops through all cells,
				$cells = array();
				foreach ($cellIterator as $cell) {
					if (trim($cell->getValue()) != '') {
						$cells[$cell->getColumn()] = $cell->getValue();
					}
				}
				$rowIndex = $row->getRowIndex ();
				$sheet_cell_value[$rowIndex] = $cells;
				##END here		
			}
			*/
			
			if (empty($sheet_cell_value)) {
				$_success = false;
			}
		}
		
		# Parse the received information to include it in the database safely.
		if( $_success ){
			$_final_data = $this->Anritsu_LTE_parsing($sheet_cell_value);
		}

		#		
		$_output = array(
			'name' 	=> $file->uploadname,
			"size" 	=> $file->filesize,
			"delete_url"	=> "#restricted",
			"delete_type"	=> "DELETE",
			"type"				=> $file->mimetype,
			"data"				=> json_encode($_final_data)
		);
		http_json_return( $_success, $_message, $_output, true, true );
	}
	/**
	* DONE
	*/
	function Upload_Anritsu_NR_Bands(){
		global $Session, $DB;
		//ini_set('memory_limit', '1024M'); // increase PHP memory limit to 1G
		$_success = true;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {			
			$_output = array(
				'error_message' => "Page token expired.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}
		
		#extract filename and extension
		$name_arr = explode(".", $_FILES['files']['name']);
        $ext = array_pop($name_arr);
        $txt = implode(".", $name_arr);
		
		#check if this is valid file format
		$valid_formats = ["csv"];
		if (!in_array(strtolower($ext), $valid_formats)) {	
				
			$_output = array(
				'error_message' => "Invalid file format.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}
		
		//check mime type		
		$mime_type_match = ["text/plain","text/csv"];
		$finfo = finfo_open(FILEINFO_MIME); 
		$mime_type = explode(";",finfo_file($finfo, $_FILES['files']['tmp_name']));
		if (!in_array($mime_type[0],$mime_type_match)) {
			$_output = array(
				'error_message' => "Invalid file.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}	
		
		#check size limit
		$size_limit_mb = 8; //8MB
		$size = $_FILES["files"]["size"];
		//make sure file size is less than size limit
        if ($size > (1024*1024*$size_limit_mb) ) {
			$_output = array(
				'error_message' => "Invalid file.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}			
		
		#Init upload class
		require_once ( 'class.upload.php' );
		$upload = new Upload();
		$upload->set_allowed_extensions( array( 'csv' ) );
		$file = $upload->form_upload('files');
		
		#
		if ($file->init_error){
			$error = $file->error[0];
		}
		#Set the max filesize
		$allowed_filesize = 8 * 1024 * 1024;
		if( $allowed_filesize )
			$file->upload->set_max_filesize( $allowed_filesize );
		#Clean the filename
		$file->clean_filename('unique_ext');
		
		#replace unique name = realname
		$file->uniqueFilename = $file->realname;

		#Store file in server
		if ( !$error ){
			//$file_hash = md5_file( $_FILES['files']['tmp_name'] ); #Hash before we move it
			$file->move_file( 'uploads/temp',true,true,0644 );
		}
		#
		if (sizeof($file->error)){
			$file->remove();
			$_message = $file->error[0];
			$_success = false;
		}
		/**
		* The file is uploaded lets parse it and include it in the database
		*/		
		if( $_success ){	
			#store all cell values in this array
			$sheet_cell_value = array();
			$rowIndex = 0;
			
			$file_to_read = $file->getFileContent();
			if($file_to_read !== FALSE){
				while(($data = fgetcsv($file_to_read)) !== FALSE){
					$rowIndex++;
					$cells = array();
					for($i = 0; $i < count($data); $i++) {
						$cells[$i] = $data[$i];
					}
					$sheet_cell_value[$rowIndex] = $cells;
				}					
				fclose($file_to_read);
				$file->remove();
			}
			
			/*
			require_once( 'PHPExcel/PHPExcel.php' );
			$inputfileType = PHPExcel_IOFactory::identify($file->destination_file);
			$objReader = PHPExcel_IOFactory::createReader($inputfileType);
			//$objReader->setReadDataOnly(true);
			$objPHPExcel = $objReader->load( $file->destination_file );
			$objWorksheet = $objPHPExcel->getSheet(0);
			
			#store all cell values in this array
			$sheet_cell_value = array();
			foreach ($objWorksheet->getRowIterator() as $row) {
				//reset the time limit counter on each row so we can work around maximum execution time limit for PHP setting.
				set_time_limit(20);
				
				#store all cell values in array
				$cellIterator = $row->getCellIterator();
				$cellIterator->setIterateOnlyExistingCells(true); // false = loops through all cells,
				$cells = array();
				foreach ($cellIterator as $cell) {
					if (trim($cell->getValue()) != '') {
						$cells[$cell->getColumn()] = $cell->getValue();
					}
				}
				$rowIndex = $row->getRowIndex ();
				$sheet_cell_value[$rowIndex] = $cells;
				##END here		
			}
			*/
			
			if (empty($sheet_cell_value)) {
				$_success = false;
			}
		}
		
		# Parse the received information to include it in the database safely.
		if( $_success ){
			$_final_data = $this->Anritsu_NR_parsing($sheet_cell_value,true);
		}
		

		#		
		$_output = array(
			'name' 	=> $file->uploadname,
			"size" 	=> $file->filesize,
			"delete_url"	=> "#restricted",
			"delete_type"	=> "DELETE",
			"type"				=> $file->mimetype,
			"data"				=> json_encode($_final_data)
		);
		http_json_return( $_success, $_message, $_output, true, true );
	}
	/**
	* DONE
	*/
	function Upload_Anritsu_SA_Combos(){
		global $Session, $DB;
		//ini_set('memory_limit', '1024M'); // increase PHP memory limit to 1G
		$_success = true;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('parser',array( 'do'=>'anritsu_sa_combos' )) );
			return true;
		}
		
		#extract filename and extension
		$name_arr = explode(".", $_FILES['files']['name']);
        $ext = array_pop($name_arr);
        $txt = implode(".", $name_arr);
		
		#check if this is valid file format
		$valid_formats = ["csv"];
		if (!in_array(strtolower($ext), $valid_formats)) {	
				
			$_output = array(
				'error_message' => "Invalid file format.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}
		
		//check mime type		
		$mime_type_match = ["text/plain","text/csv"];
		$finfo = finfo_open(FILEINFO_MIME); 
		$mime_type = explode(";",finfo_file($finfo, $_FILES['files']['tmp_name']));
		if (!in_array($mime_type[0],$mime_type_match)) {
			$_output = array(
				'error_message' => "Invalid file.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}	
		
		#check size limit
		$size_limit_mb = 8; //8MB
		$size = $_FILES["files"]["size"];
		//make sure file size is less than size limit
        if ($size > (1024*1024*$size_limit_mb) ) {
			$_output = array(
				'error_message' => "Invalid file.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}		
		
		#Init upload class
		require_once ( 'class.upload.php' );
		$upload = new Upload();
		$upload->set_allowed_extensions( array( 'csv' ) );
		$file = $upload->form_upload('files');

		
		#
		if ($file->init_error){
			$error = $file->error[0];
		}
		#Set the max filesize
		$allowed_filesize = 8 * 1024 * 1024;
		if( $allowed_filesize )
			$file->upload->set_max_filesize( $allowed_filesize );
		#Clean the filename
		$file->clean_filename('unique_ext');
		
		#replace unique name = realname
		$file->uniqueFilename = $file->realname;

		#Store file in server
		if ( !$error ){
			$file_hash = md5_file( $_FILES['files']['tmp_name'] ); #Hash before we move it
			$file->move_file( 'uploads/temp',true,true,0644 );
		}
		#
		if (sizeof($file->error)){
			$file->remove();
			$_message = $file->error[0];
			$_success = false;
		}
		/**
		* The file is uploaded lets parse it and include it in the database
		*/		
		if($_success){
			#store all cell values in this array
			$sheet_cell_value = array();
			$rowIndex = 0;
			
			// $file_to_read = fopen($file->destination_file, 'r');
			$file_to_read = $file->getFileContent();

			if($file_to_read !== FALSE){
				while(($data = fgetcsv($file_to_read)) !== FALSE){
					$rowIndex++;
					$cells = array();
					for($i = 0; $i < count($data); $i++) {
						$cells[$i] = $data[$i];
					}
					$sheet_cell_value[$rowIndex] = $cells;
				}					
				fclose($file_to_read);
				$file->remove();
			}

			/*
			require_once( 'PHPExcel/PHPExcel.php' );
			$inputfileType = PHPExcel_IOFactory::identify($file->destination_file);
			$objReader = PHPExcel_IOFactory::createReader($inputfileType);
			//$objReader->setReadDataOnly(true);
			$objPHPExcel = $objReader->load( $file->destination_file );
			$objWorksheet = $objPHPExcel->getSheet(0);
			
			#store all cell values in this array
			$sheet_cell_value = array();
			foreach ($objWorksheet->getRowIterator() as $row) {
				//reset the time limit counter on each row so we can work around maximum execution time limit for PHP setting.
				set_time_limit(20);
				
				#store all cell values in array
				$cellIterator = $row->getCellIterator();
				$cellIterator->setIterateOnlyExistingCells(true); // false = loops through all cells,
				$cells = array();
				foreach ($cellIterator as $cell) {
					if (trim($cell->getValue()) != '') {
						$cells[$cell->getColumn()] = $cell->getValue();
					}
				}
				$rowIndex = $row->getRowIndex ();
				$sheet_cell_value[$rowIndex] = $cells;
				##END here		
			}
			*/
			
			if (empty($sheet_cell_value)) {
				$_success = false;
			}
		}
		
		# Parse the received information to include it in the database safely.
		if( $_success ){
			//parser NR combos (works for SA as well)
			$_final_data = $this->Anritsu_NR_Mapping_parsing($sheet_cell_value);

			#we look for featureSetsDownlinkPerCC-v1780.   Replace value if exist.
			$_fsc_dl_v1780_bw = $this->Anritsu_SA_FSC_DL_v1780_Mapping_parsing($sheet_cell_value);
			if(!empty($_fsc_dl_v1780_bw)) {
				foreach($_fsc_dl_v1780_bw AS $_key => $_data) {
					$_final_data['nr_mapping_final'][$_key]['maxBW_set'][0] = $_data;
				}
			}

			#store the data and add this back at the end before post to front end
			$_nr_mapping_final = $_final_data['nr_mapping_final'];
			$_max_num_of_featureSet_per_bandClass = $_final_data['max_num_of_featureSet_per_bandClass'];

			//parse MRDC data (works for SA as well)
			$_final_data = $this->Anritsu_MRDC_Mapping_parsing($sheet_cell_value,'',$_final_data);
			
			//parse ENDC data (works for SA as well)
			$_final_data = $this->Anritsu_ENDC_parsing($sheet_cell_value,$_final_data);

			//look for v1780 AggBW
			$_fsc_agg_v1780_bw = $this->Anritsu_SA_FSC_AggBW_v1780_Mapping_parsing($sheet_cell_value);
			
			foreach ($_final_data['ENDC_final'] AS $_key => $_data ) {
				#drop the intraband_bcs values as we don't need that for SA
				unset($_final_data['ENDC_final'][$_key]['intraband_bcs']);

				#for each set, we fill in v1780 AggBW if available
				if(!empty($_fsc_agg_v1780_bw) && isset($_fsc_agg_v1780_bw[$_key])) {
					$_final_data['ENDC_final'][$_key]['aggBW_set']['FDD_DL'] = $_fsc_agg_v1780_bw[$_key]['FDD_DL'];
					$_final_data['ENDC_final'][$_key]['aggBW_set']['FDD_UL'] = $_fsc_agg_v1780_bw[$_key]['FDD_UL'];
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TDD_DL'] = $_fsc_agg_v1780_bw[$_key]['TDD_DL'];
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TDD_UL'] = $_fsc_agg_v1780_bw[$_key]['TDD_UL'];
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TotalDL'] = $_fsc_agg_v1780_bw[$_key]['TotalDL'];
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TotalUL'] = $_fsc_agg_v1780_bw[$_key]['TotalUL'];
				}
				else {
					$_final_data['ENDC_final'][$_key]['aggBW_set']['FDD_DL'] = '';
					$_final_data['ENDC_final'][$_key]['aggBW_set']['FDD_UL'] = '';
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TDD_DL'] = '';
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TDD_UL'] = '';
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TotalDL'] = '';
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TotalUL'] = '';
				}
			}

			#add the nr_mapping_final array and max_num_of_featureSet_per_bandClass back into the final_data (for display purpose on standalone parser)
			$_final_data['nr_mapping_final'] = $_nr_mapping_final;
			$_final_data['max_num_of_featureSet_per_bandClass'] = $_max_num_of_featureSet_per_bandClass;
		}

		#		
		$_output = array(
			'name' 	=> $file->uploadname,
			"size" 	=> $file->filesize,
			"delete_url"	=> "#restricted",
			"delete_type"	=> "DELETE",
			"type"				=> $file->mimetype,
			"data"				=> json_encode($_final_data)
		);
		http_json_return( $_success, $_message, $_output, true, true );
	}
	/**
	* DONE
	*/
	function Upload_Anritsu_ENDC_Combos(){
		global $Session, $DB;
		//ini_set('memory_limit', '1024M'); // increase PHP memory limit to 1G
		$_success = true;
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('parser',array( 'do'=>'anritsu_endc_combos' )) );
			return true;
		}
		
		#extract filename and extension
		$name_arr = explode(".", $_FILES['files']['name']);
        $ext = array_pop($name_arr);
        $txt = implode(".", $name_arr);
		
		#check if this is valid file format
		$valid_formats = ["csv"];
		if (!in_array(strtolower($ext), $valid_formats)) {	
				
			$_output = array(
				'error_message' => "Invalid file format.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}
		
		//check mime type		
		$mime_type_match = ["text/plain","text/csv"];
		$finfo = finfo_open(FILEINFO_MIME); 
		$mime_type = explode(";",finfo_file($finfo, $_FILES['files']['tmp_name']));
		if (!in_array($mime_type[0],$mime_type_match)) {
			$_output = array(
				'error_message' => "Invalid file.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}	
		
		#check size limit
		$size_limit_mb = 8; //8MB
		$size = $_FILES["files"]["size"];
		//make sure file size is less than size limit
        if ($size > (1024*1024*$size_limit_mb) ) {
			$_output = array(
				'error_message' => "Invalid file.  Please try again.",
			);
			http_json_return( $_success, $_message, $_output, true, true );
			exit();
		}
		
		#Init upload class
		require_once ( 'class.upload.php' );
		$upload = new Upload();
		$upload->set_allowed_extensions( array( 'csv' ) );
		$file = $upload->form_upload('files');
		#
		if ($file->init_error){
			$error = $file->error[0];
		}
		#Set the max filesize
		$allowed_filesize = 8 * 1024 * 1024;
		if( $allowed_filesize )
			$file->upload->set_max_filesize( $allowed_filesize );
		#Clean the filename
		$file->clean_filename('unique_ext');
		
		#replace unique name = realname
		$file->uniqueFilename = $file->realname;
		
		#Store file in server
		if ( !$error ){
			$file_hash = md5_file( $_FILES['files']['tmp_name'] );#Hash before we move it
			$file->move_file( 'uploads/temp',true,true,0644 );
		}
		#
		if (sizeof($file->error)){
			$file->remove();
			$_message = $file->error[0];
			$_success = false;
		}
		/**
		* The file is uploaded lets parse it and include it in the database
		*/		
		if( $_success ){	
			#store all cell values in this array
			$sheet_cell_value = array();
			$rowIndex = 0;
			
			$file_to_read = $file->getFileContent();
			if($file_to_read !== FALSE){
				while(($data = fgetcsv($file_to_read)) !== FALSE){
					$rowIndex++;
					$cells = array();
					for($i = 0; $i < count($data); $i++) {
						$cells[$i] = $data[$i];
					}
					$sheet_cell_value[$rowIndex] = $cells;
				}					
				fclose($file_to_read);
				$file->remove();
			}
		
			/*
			require_once( 'PHPExcel/PHPExcel.php' );
			$inputfileType = PHPExcel_IOFactory::identify($file->destination_file);
			$objReader = PHPExcel_IOFactory::createReader($inputfileType);
			//$objReader->setReadDataOnly(true);
			$objPHPExcel = $objReader->load( $file->destination_file );
			$objWorksheet = $objPHPExcel->getSheet(0);
			
			#store all cell values in this array
			$sheet_cell_value = array();
			foreach ($objWorksheet->getRowIterator() as $row) {
				//reset the time limit counter on each row so we can work around maximum execution time limit for PHP setting.
				set_time_limit(20);
				
				#store all cell values in array
				$cellIterator = $row->getCellIterator();
				$cellIterator->setIterateOnlyExistingCells(true); // false = loops through all cells,
				$cells = array();
				foreach ($cellIterator as $cell) {
					if (trim($cell->getValue()) != '') {
						$cells[$cell->getColumn()] = $cell->getValue();
					}
				}
				$rowIndex = $row->getRowIndex ();
				$sheet_cell_value[$rowIndex] = $cells;
				##END here		
			}
			*/
			
			if (empty($sheet_cell_value)) {
				$_success = false;
			}
		}
		
		# Parse the received information to include it in the database safely.
		if( $_success ){
			#what log are we expecting this round? EUTRA/NR/MRDC
			if ($_POST['next_log'] == 'MRDC') {
				$_final_data = $this->Anritsu_MRDC_Mapping_parsing($sheet_cell_value);

				$_final_data = $this->Anritsu_ENDC_parsing($sheet_cell_value,$_final_data);
			}
			elseif ($_POST['next_log'] == "NR") {
				$_final_data = $this->Anritsu_NR_Mapping_parsing($sheet_cell_value);
			}
			else {
				$_final_data = $this->Anritsu_EUTRA_Mapping_parsing($sheet_cell_value);
			}			
		}

		#		
		$_output = array(
			'name' 	=> $file->uploadname,
			"size" 	=> $file->filesize,
			"delete_url"	=> "#restricted",
			"delete_type"	=> "DELETE",
			"type"				=> $file->mimetype,
			"data"				=> json_encode($_final_data)
		);
		http_json_return( $_success, $_message, $_output, true, true );
	}
	/**
	* parse CA data from log 1198 for field #1199
	*/
	function Parse_CA_1199(){
		global $Session, $DB;
		//ini_set('memory_limit', '2048M'); // increase PHP memory limit to 2G
		ini_set('max_execution_time', 300); //300 seconds = 5 minutes
		$_success = true;
		
		//get file name(s)
		$files = explode("{::}",$_POST['files']);

		/*lets check the file(s) to make sure it exists*/
		if( !empty($files) ){
			//require_once( 'PHPExcel/PHPExcel.php' );
			$base_url = 'uploads/charters/';
			$sheet_cell_value = array();
			
			#we only use the first file on the list
			$_filename = $files[0];
			
			#store all cell values in this array
			$sheet_cell_value[$_filename] = array();
			$rowIndex = 0;
			
			$storage = new Storage();
			$objectName = $base_url.$_POST['project_id']."-".$_POST['item_id']."-".$_filename;
			$file_to_read = $storage->getCsvLogFile($objectName);

			if($file_to_read !== FALSE){
				while(($data = fgetcsv($file_to_read)) !== FALSE){
					$rowIndex++;
					$cells = array();
					for($i = 0; $i < count($data); $i++) {
						$cells[$i] = $data[$i];
					}
					$sheet_cell_value[$rowIndex] = $cells;
				}					
				fclose($file_to_read);
			}
			
			/*
			$inputfileType = PHPExcel_IOFactory::identify($base_url.$_POST['project_id']."-".$_POST['item_id']."-".$_filename);
			$objReader = PHPExcel_IOFactory::createReader($inputfileType);
			//$objReader->setReadDataOnly(true);
			$objPHPExcel = $objReader->load( $base_url.$_POST['project_id']."-".$_POST['item_id']."-".$_filename );
			$objWorksheet = $objPHPExcel->getSheet(0);
			
			#store all cell values in this array
			$sheet_cell_value = array();
			foreach ($objWorksheet->getRowIterator() as $row) {
				//reset the time limit counter on each row so we can work around maximum execution time limit for PHP setting.
				set_time_limit(20);
				
				#store all cell values in array
				$cellIterator = $row->getCellIterator();
				$cellIterator->setIterateOnlyExistingCells(true); // false = loops through all cells,
				$cells = array();
				foreach ($cellIterator as $cell) {
					if (trim($cell->getValue()) != '') {
						$cells[$cell->getColumn()] = $cell->getValue();
					}
				}
				$rowIndex = $row->getRowIndex ();
				$sheet_cell_value[$rowIndex] = $cells;
				##END here		
			}
			*/
			
			if (empty($sheet_cell_value)) {
				$_success = false;
			}
		}
		
		#do we have proper values parsed from the logs?
		if (!$_success) {
			$_final_data = null;
			$_message = "Invalid Logs.  Please check your logs and try again.";
		}
		else {
			#use the set of data and parse the following items
			#CA
			$_final_data = $this->Anritsu_CA_parsing($sheet_cell_value);

			$_message = "Successful";
		}
		
		#		
		$_output = array(
			"message" 	=> $_message,
			"data"		=> $_final_data,
			"filename" 	=> $_filename
		);
		//return json_encode($_output);
		echo json_encode($_output);
		return;
	}
	/**
	* parse 30/10 n66 NSA ASY 1274 field
	*/
	function Parse_30_10_n66_nsa_asy_1274(){
		global $Session, $DB;
		//'1249_val': item1249_val,'1250_val': item1250_val,'item_id':'1274','project_id': '<?php echo $data_project['project_id'];'
		$item1249_val = json_decode($_POST['1249_val'],true);
		$item1250_val = json_decode($_POST['1250_val'],true);
		
		$supported = true;
		
		//3 criterias
		//1. NR Parser/Table: for n66 band, asymmetricBCS BCS1 is supported
		//2. NR Parser/Table: for n66 band, channel bandwidth of 30 is support
		//3. MRDC Parser/Table: for each combination with n66, the corresponding DL CC carrier bandwidth of >= 30. Tool would need to traverse entire combo list and check for carrier bandwidth for a combos with n66
		
		#find n66 in 1249 table
		foreach($item1249_val['NR_bands_final'] AS $_key => $_band_data) {
			if ($_band_data['band_name']=='n66') {
				#check criteria #1 - asymmertric BCS1 is supported
				$_BCS_ary = explode(',',$_band_data['asymetricBCS']);
				if (!in_array('1',$_BCS_ary)) {
					$supported = false;
					$_message = "Criteria #1 failed.  n66 does not support BCS1.";
				}
				
				if ($supported) {
					#check criteria #2 - bw 30 supported
					if ($_band_data['bw_dl_tmpl'][0]['bw'][5] != 'Yes'){
						$supported = false;
						$_message = "Criteria #2 failed.  n66 does not support BW 30.";
					}
				}
				break;
			}
		}
		
		if ($supported) {
			#check 3rd criteria
			foreach($item1250_val['ENDC_final'] AS $_key => $_combo_data) {
				#check if there is n66 in DL_config
				$_DL_config_ary = explode("-",$_combo_data['DL_config']);
				
				#check if there is any 7C as it will count as 2CC
				#check position of n66
				$_7C_counter = 0;
				$_n66_position = -1;
				foreach($_DL_config_ary AS $_DL_key => $_band_name) {
					if ($_band_name == '7C') {
						$_7C_counter++;
					}
					elseif (strpos($_band_name, 'n66') !== false) {
						#found n66 position
						$_n66_position = $_DL_key;
						
						#check for n66 BW >=30
						$_n66_BW = $_combo_data['fsc_sets']['fsc_mimo']['fsc_combo'][0]['maxBW_set'][$_n66_position+$_7C_counter];
						
						if ($_n66_BW < 30) {
							$supported = false;
							$_message = "Criteria #3 failed.  One of the ENDC combo with n66 have BW lower than 30.";
							break;
						}
					}
				}
				
				#if we already found one combo that failed, we can stop checking
				if (!$supported) {
					break;
				}
			}
		}	
		
		#do we have proper values parsed from the logs?
		if (!$supported) {
			$_final_data = 'Not Supported';
		}
		else {
			$_final_data = 'Supported';

			$_message = "Parser check passed.";
		}
		
		#		
		$_output = array(
			"message" 	=> $_message,
			"data"		=> $_final_data
		);
		
		//return json_encode($_output);
		echo json_encode($_output);
		return;
	}
	/**
	* parse extendedBand n77 SA 1355 field
	*/
	function Parse_extendedBand_n77_SA_1355(){
		global $Session, $DB;
		//'1278_val': item1278_val,'item_id':'1355','project_id': '<?php echo $data_project['project_id'];'
		$item1278_val = json_decode($_POST['1278_val'],true);
		
		//3 criterias
		//1. NR Parser/Table: extendedBand n77 supported (check from NR log #1246)
		//2. SA Table: at least 1 combo with n77
		//3. SA table: no combo with n78
		
		#find n77 and n78 in 1278 SA table
		$_n77_found = false;
		$_n78_found = false;
		foreach($item1278_val['saDL_final'] AS $_key => $_band_data) {			
			#does it contain n78?
			$pos = strpos($_band_data['DL_config'],'n78');
			if ($pos !== false) {
				$_n78_found = true;
			}
			
			#does it contain n77?
			if (!$_n77_found) {
				$pos = strpos($_band_data['DL_config'],'n77');
				if ($pos !== false) {
					$_n77_found = true;
				}
			}			
		}

		if ($_n77_found AND !$_n78_found) {		
			//get file name(s)
			$_filename = $_POST['files'];
			
			/*lets check the file(s) to make sure it exists*/
			if( !empty($_filename) ){
				//require_once( 'PHPExcel/PHPExcel.php' );
				$base_url = 'uploads/charters/';
				
				#store all cell values in this array
				$sheet_cell_value = array();
				$rowIndex = 0;

				$storage = new Storage();
				$objectName = $base_url.$_POST['project_id']."-1246-".$_filename;
				$file_to_read = $storage->getCsvLogFile($objectName);
				
				if($file_to_read !== FALSE){
					while(($data = fgetcsv($file_to_read)) !== FALSE){
						$rowIndex++;
						$cells = array();
						for($i = 0; $i < count($data); $i++) {
							$cells[$i] = $data[$i];
						}
						$sheet_cell_value[$rowIndex] = $cells;
					}					
					fclose($file_to_read);
				}
			}				

			#do we have proper values parsed from the logs?
			if (empty($sheet_cell_value)) {
				$supported = 'error';
				$_message = "Invalid Logs.  Please check your logs and try again.";
			}
			else {
				#check 3rd criteria
				#find +-extendedBand-n77-2-r17 ::= ENUMERATED [supported] OPTIONAL:Exist
				$_extendedBand_n77_found = false;
				foreach($sheet_cell_value AS $_row => $_data) {
					$_cell_value = $_data['0'];
					
					if (strpos($_cell_value,"+-extendedBand-n77-2-r17 ::= ENUMERATED [supported] OPTIONAL:Exist") !==false) {
						#extendedBand n77 supported
						$_extendedBand_n77_found = true;
						break;
					}	
				}

				if ($_extendedBand_n77_found) {
					$supported = true;
				}
				else {
					$supported = false;
					$_message = "Criteria #1 failed.  n77 extendedBand not supported.";
				}
			}			
		}
		elseif(!$_n77_found) {
			$supported = false;
			$_message = "Criteria #2 failed.  n77 not found in SA combos.";
		}
		elseif($_n78_found) {
			$supported = false;
			
			$_message = "Criteria #3 failed.  Warning:  both n77 and n78 found in SA combos.";
		}		
		#do we have proper values parsed from the logs?
		if ($supported === 'error') {	
			$_final_data = null;
		}
		elseif (!$supported) {
			$_final_data = 'Not Supported';
		}
		else {
			$_final_data = 'Supported';

			$_message = "All criterias passed.";
		}
		
		#		
		$_output = array(
			"message" 	=> $_message,
			"data"		=> $_final_data
		);

		//return json_encode($_output);
		echo json_encode($_output);
		return;
	}
	/**
	* parse extendedBand n77 NSA 1356 field
	*/
	function Parse_extendedBand_n77_NSA_1356(){
		global $Session, $DB;
		//'1250_val': item1250_val,'item_id':'1356','project_id': '<?php echo $data_project['project_id'];'
		$item1250_val = json_decode($_POST['1250_val'],true);
		
		//3 criterias
		//1. NR Parser/Table: extendedBand n77 supported (check from NR log #1246)
		//2. NSA Table: at least 1 combo with n77
		//3. NSA table: no combo with n78
		
		#find n77 and n78 in 1250 SA table
		$_n77_found = false;
		$_n78_found = false;
		foreach($item1250_val['ENDC_final'] AS $_key => $_band_data) {			
			#does it contain n78?
			$pos = strpos($_band_data['DL_config'],'n78');
			if ($pos !== false) {
				$_n78_found = true;
			}
			
			#does it contain n77?
			if (!$_n77_found) {
				$pos = strpos($_band_data['DL_config'],'n77');
				if ($pos !== false) {
					$_n77_found = true;
				}
			}			
		}

		if ($_n77_found AND !$_n78_found) {	
			//get file name(s)
			$_filename = $_POST['files'];
			
			/*lets check the file(s) to make sure it exists*/
			if( !empty($_filename) ){
				//require_once( 'PHPExcel/PHPExcel.php' );
				$base_url = 'uploads/charters/';
				$sheet_cell_value = array();
								
				#store all cell values in this array
				$rowIndex = 0;

				$storage = new Storage();
				$objectName = $base_url.$_POST['project_id']."-1246-".$_filename;

				$file_to_read = $storage->getCsvLogFile($objectName);
				
				if($file_to_read !== FALSE){
					while(($data = fgetcsv($file_to_read)) !== FALSE){
						$rowIndex++;
						$cells = array();
						for($i = 0; $i < count($data); $i++) {
							$cells[$i] = $data[$i];
						}
						$sheet_cell_value[$rowIndex] = $cells;
					}					
					fclose($file_to_read);
				}
			}

			#do we have proper values parsed from the logs?
			if (empty($sheet_cell_value)) {
				$supported = 'error';
				$_message = "Invalid Logs.  Please check your logs and try again.";
			}
			else {
				#check 3rd criteria
				#find +-extendedBand-n77-2-r17 ::= ENUMERATED [supported] OPTIONAL:Exist
				$_extendedBand_n77_found = false;
				foreach($sheet_cell_value AS $_row => $_data) {
					$_cell_value = $_data['0'];
					
					if (strpos($_cell_value,"+-extendedBand-n77-2-r17 ::= ENUMERATED [supported] OPTIONAL:Exist") !==false) {
						#extendedBand n77 supported
						$_extendedBand_n77_found = true;
						break;
					}	
				}

				if ($_extendedBand_n77_found) {
					$supported = true;
				}
				else {
					$supported = false;
					$_message = "Criteria #1 failed.  n77 extendedBand not supported.";
				}
			}			
		}
		elseif(!$_n77_found) {
			$supported = false;
			$_message = "Criteria #2 failed.  n77 not found in NSA combos.";
		}
		elseif($_n78_found) {
			$supported = false;
			
			$_message = "Criteria #3 failed.  Warning:  both n77 and n78 found in NSA combos.";
		}		
		#do we have proper values parsed from the logs?
		if ($supported === 'error') {	
			$_final_data = null;
		}
		elseif (!$supported) {
			$_final_data = 'Not Supported';
		}
		else {
			$_final_data = 'Supported';

			$_message = "All criterias passed.";
		}
		
		#		
		$_output = array(
			"message" 	=> $_message,
			"data"		=> $_final_data
		);

		//return json_encode($_output);
		echo json_encode($_output);
		return;
	}
	/**
	* parse LTE data from anritsu log
	*/
	function Parse_LTE_From_Anritsu_Log(){
		global $Session, $DB;
		$_success = true;
		
		//get file name(s)
		$files = explode("{::}",$_POST['files']);

		/*lets check the file(s) to make sure it exists*/
		if( !empty($files) ){
			//require_once( 'PHPExcel/PHPExcel.php' );
			$base_url = 'uploads/charters/';
			$sheet_cell_value = array();
			
			#we only use the first file on the list
			$_filename = $files[0];
			
			#store all cell values in this array
			$sheet_cell_value[$_filename] = array();
			$rowIndex = 0;

			$storage = new Storage();
			$objectName = $base_url.$_POST['project_id']."-".$_POST['item_id']."-".$_filename;
			$file_to_read = $storage->getCsvLogFile($objectName);
			
			if($file_to_read !== FALSE){
				while(($data = fgetcsv($file_to_read)) !== FALSE){
					$rowIndex++;
					$cells = array();
					for($i = 0; $i < count($data); $i++) {
						$cells[$i] = $data[$i];
					}
					$sheet_cell_value[$rowIndex] = $cells;
				}					
				fclose($file_to_read);
			}
			
			/*
			$inputfileType = PHPExcel_IOFactory::identify($base_url.$_POST['project_id']."-".$_POST['item_id']."-".$_filename);
			$objReader = PHPExcel_IOFactory::createReader($inputfileType);
			//$objReader->setReadDataOnly(true);
			$objPHPExcel = $objReader->load( $base_url.$_POST['project_id']."-".$_POST['item_id']."-".$_filename );
			$objWorksheet = $objPHPExcel->getSheet(0);
			
			#store all cell values in this array
			$sheet_cell_value = array();
			foreach ($objWorksheet->getRowIterator() as $row) {
				//reset the time limit counter on each row so we can work around maximum execution time limit for PHP setting.
				set_time_limit(20);
				
				#store all cell values in array
				$cellIterator = $row->getCellIterator();
				$cellIterator->setIterateOnlyExistingCells(true); // false = loops through all cells,
				$cells = array();
				foreach ($cellIterator as $cell) {
					if (trim($cell->getValue()) != '') {
						$cells[$cell->getColumn()] = $cell->getValue();
					}
				}
				$rowIndex = $row->getRowIndex ();
				$sheet_cell_value[$rowIndex] = $cells;
				##END here		
			}
			*/
			
			if (empty($sheet_cell_value)) {
				$_success = false;
			}

		}
		
		#do we have proper values parsed from the logs?
		if (!$_success) {
			$_final_data = null;
			$_message = "Invalid Logs.  Please check your logs and try again.";
		}
		else {
			#use the set of data and parse the following items
			#LTE
			$_final_data = $this->Anritsu_LTE_parsing($sheet_cell_value);

			$_message = "Successful";
		}
		
		#		
		$_output = array(
			"message" 	=> $_message,
			"data"		=> $_final_data,
			"filename" 	=> $_filename
		);
		//return json_encode($_output);
		echo json_encode($_output);
		return;
	}
	/**
	* parse NR data from anritsu log
	*/
	function Parse_NR_From_Anritsu_Log(){
		global $Session, $DB;
		$_success = true;
		
		//get file name(s)
		$files = explode("{::}",$_POST['files']);

		/*lets check the file(s) to make sure it exists*/
		if( !empty($files) ){
			//require_once( 'PHPExcel/PHPExcel.php' );
			$base_url = 'uploads/charters/';
			$sheet_cell_value = array();
			
			#we only use the first file on the list
			$_filename = $files[0];
			
			#store all cell values in this array
			$sheet_cell_value[$_filename] = array();
			$rowIndex = 0;
			
			$storage = new Storage();
			$objectName = $base_url.$_POST['project_id']."-".$_POST['item_id']."-".$_filename;
			$file_to_read = $storage->getCsvLogFile($objectName);

			if($file_to_read !== FALSE){
				while(($data = fgetcsv($file_to_read)) !== FALSE){
					$rowIndex++;
					$cells = array();
					for($i = 0; $i < count($data); $i++) {
						$cells[$i] = $data[$i];
					}
					$sheet_cell_value[$rowIndex] = $cells;
				}					
				fclose($file_to_read);
			}
			
			/*
			$inputfileType = PHPExcel_IOFactory::identify($base_url.$_POST['project_id']."-".$_POST['item_id']."-".$_filename);
			$objReader = PHPExcel_IOFactory::createReader($inputfileType);
			//$objReader->setReadDataOnly(true);
			$objPHPExcel = $objReader->load( $base_url.$_POST['project_id']."-".$_POST['item_id']."-".$_filename );
			$objWorksheet = $objPHPExcel->getSheet(0);
			
			#store all cell values in this array
			$sheet_cell_value = array();
			foreach ($objWorksheet->getRowIterator() as $row) {
				//reset the time limit counter on each row so we can work around maximum execution time limit for PHP setting.
				set_time_limit(20);
				
				#store all cell values in array
				$cellIterator = $row->getCellIterator();
				$cellIterator->setIterateOnlyExistingCells(true); // false = loops through all cells,
				$cells = array();
				foreach ($cellIterator as $cell) {
					if (trim($cell->getValue()) != '') {
						$cells[$cell->getColumn()] = $cell->getValue();
					}
				}
				$rowIndex = $row->getRowIndex ();
				$sheet_cell_value[$rowIndex] = $cells;
				##END here		
			}
			*/
			
			if (empty($sheet_cell_value)) {
				$_success = false;
			}

		}
		
		#do we have proper values parsed from the logs?
		if (!$_success) {
			$_final_data = null;
			$_message = "Invalid Logs.  Please check your logs and try again.";
		}
		else {
			#use the set of data and parse the following items
			#NR
			$_final_data = $this->Anritsu_NR_parsing($sheet_cell_value);

			$_message = "Successful";
		}
		
		#		
		$_output = array(
			"message" 	=> $_message,
			"data"		=> $_final_data,
			"filename" 	=> $_filename
		);
		//return json_encode($_output);
		echo json_encode($_output);
		return;
	}
	/**
	* parse ENDC data from anritsu log
	*/
	function Parse_ENDC_From_Anritsu_Log(){
		global $Session, $DB;
		$_success = true;
		
		//get file name(s)
		$files = explode("{::}",$_POST['files']);
		//get item_id name(s)
		$item_ids = explode("{::}",$_POST['item_id']);

		/*lets check the file(s) to make sure it exists*/
		if( !empty($files) ){
			//require_once( 'PHPExcel/PHPExcel.php' );
			$base_url = 'uploads/charters/';
			$sheet_cell_value = array();
			
			#files 0-EUTRA, 1-NR, 2-MRDC
			
			#we fetch all files and store the excel data into array
			$sheet_cell_value = array();
			foreach($item_ids AS $_key => $_id) {
				#store all cell values in this array
				$sheet_cell_value[$_id] = array();
				$rowIndex = 0;

				$storage = new Storage();
				$objectName = $base_url.$_POST['project_id']."-".$item_ids[$_key]."-".$files[$_key];
				$file_to_read = $storage->getCsvLogFile($objectName);

				if($file_to_read !== FALSE){					
					while(($data = fgetcsv($file_to_read)) !== FALSE){
						$rowIndex++;
						$cells = array();
						for($i = 0; $i < count($data); $i++) {
							$cells[$i] = $data[$i];
						}
						$sheet_cell_value[$_id][$rowIndex] = $cells;
					}					
					fclose($file_to_read);
				}
			
				/*
				$inputfileType = PHPExcel_IOFactory::identify($base_url.$_POST['project_id']."-".$item_ids[$_key]."-".$files[$_key]);
				$objReader = PHPExcel_IOFactory::createReader($inputfileType);
				//$objReader->setReadDataOnly(true);
				$objPHPExcel = $objReader->load( $base_url.$_POST['project_id']."-".$item_ids[$_key]."-".$files[$_key] );
				$objWorksheet = $objPHPExcel->getSheet(0);
				
				#store all cell values in this array
				$sheet_cell_value[$_id] = array();
				foreach ($objWorksheet->getRowIterator() as $row) {
					//reset the time limit counter on each row so we can work around maximum execution time limit for PHP setting.
					set_time_limit(20);
				
					#store all cell values in array
					$cellIterator = $row->getCellIterator();
					$cellIterator->setIterateOnlyExistingCells(true); // false = loops through all cells,
					$cells = array();
					foreach ($cellIterator as $cell) {
						if (trim($cell->getValue()) != '') {
							$cells[$cell->getColumn()] = $cell->getValue();
						}
					}
					$rowIndex = $row->getRowIndex ();
					$sheet_cell_value[$_id][$rowIndex] = $cells;
					##END here		
				}
				*/
				
				if (empty($sheet_cell_value[$_id])) {
					$_success = false;
					break;
				}
			}
		}
		
		
		#do we have proper values parsed from the logs?
		if (!$_success) {
			$_final_data = null;
			$_message = "Invalid Logs.  Please check your logs and try again.";
		}
		else {
			#use the set of data and parse the following items
			
			#EUTRA
			$_eutra_mapping_final_data = $this->Anritsu_EUTRA_Mapping_parsing($sheet_cell_value[$item_ids[0]]);
			
			#NR
			$_nr_mapping_final_data = $this->Anritsu_NR_Mapping_parsing($sheet_cell_value[$item_ids[1]]);
			
			#MRDC
			$_final_data = $this->Anritsu_MRDC_Mapping_parsing($sheet_cell_value[$item_ids[2]],$_eutra_mapping_final_data,$_nr_mapping_final_data);

			$_final_data = $this->Anritsu_ENDC_parsing($sheet_cell_value[$item_ids[2]],$_final_data);	

			$_message = "Successful";
		}
		
		#		
		$_output = array(
			"message" 	=> $_message,
			"data"		=> $_final_data,
			"filename" 	=> implode(",",$files),
		);
		//return json_encode($_output);
		echo json_encode($_output);
		return;
	}
	/**
	* parse SA-DL data from anritsu log
	*/
	function Parse_saDL_From_Anritsu_Log(){
		global $Session, $DB;
			
		//get file name(s)
		$file = $_POST['files'];
		
		//get item_id name(s)
		$item_id = $_POST['item_id'];
		

		/*lets check the file(s) to make sure it exists*/
		if( !empty($file) ){
			$base_url = 'uploads/charters/';
			$sheet_cell_value = array();
			
			#file 1246-NR
			
			#we fetch and store the excel data into array
			$sheet_cell_value = array();

			$rowIndex = 0;

			$storage = new Storage();
			$objectName = $base_url.$file;
			$objectName = $base_url.$_POST['project_id']."-1246-".$file;
			
			$file_to_read = $storage->getCsvLogFile($objectName);

			if($file_to_read !== FALSE){					
				while(($data = fgetcsv($file_to_read)) !== FALSE){
					$rowIndex++;
					$cells = array();
					for($i = 0; $i < count($data); $i++) {
						$cells[$i] = $data[$i];
					}
					$sheet_cell_value[$rowIndex] = $cells;
				}					
				fclose($file_to_read);
			}
		}
		
		#do we have proper values parsed from the logs?
		if (empty($sheet_cell_value)) {
			$_final_data = null;
			$_message = "Invalid Logs.  Please check your logs and try again.";
		}
		else {
			#use the set of data and parse the following items
						
			//parser NR combos (works for SA as well)
			$_final_data = $this->Anritsu_NR_Mapping_parsing($sheet_cell_value);

			#we look for featureSetsDownlinkPerCC-v1780.   Replace value if exist.
			$_fsc_dl_v1780_bw = $this->Anritsu_SA_FSC_DL_v1780_Mapping_parsing($sheet_cell_value);
			if(!empty($_fsc_dl_v1780_bw)) {
				foreach($_fsc_dl_v1780_bw AS $_key => $_data) {
					$_final_data['nr_mapping_final'][$_key]['maxBW_set'][0] = $_data;
				}
			}

			#store the data and add this back at the end before post to front end
			$_nr_mapping_final = $_final_data['nr_mapping_final'];
			$_max_num_of_featureSet_per_bandClass = $_final_data['max_num_of_featureSet_per_bandClass'];

			//parse MRDC data (works for SA as well)
			$_final_data = $this->Anritsu_MRDC_Mapping_parsing($sheet_cell_value,'',$_final_data);
			
			//parse ENDC data (works for SA as well)
			$_final_data = $this->Anritsu_ENDC_parsing($sheet_cell_value,$_final_data);

			//look for v1780 AggBW
			$_fsc_agg_v1780_bw = $this->Anritsu_SA_FSC_AggBW_v1780_Mapping_parsing($sheet_cell_value);
			
			
			foreach ($_final_data['ENDC_final'] AS $_key => $_data ) {
				#drop the intraband_bcs values as we don't need that for SA
				unset($_final_data['ENDC_final'][$_key]['intraband_bcs']);

				#for each set, we fill in v1780 AggBW if available
				if(!empty($_fsc_agg_v1780_bw) && isset($_fsc_agg_v1780_bw[$_key])) {
					$_final_data['ENDC_final'][$_key]['aggBW_set']['FDD_DL'] = $_fsc_agg_v1780_bw[$_key]['FDD_DL'];
					$_final_data['ENDC_final'][$_key]['aggBW_set']['FDD_UL'] = $_fsc_agg_v1780_bw[$_key]['FDD_UL'];
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TDD_DL'] = $_fsc_agg_v1780_bw[$_key]['TDD_DL'];
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TDD_UL'] = $_fsc_agg_v1780_bw[$_key]['TDD_UL'];
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TotalDL'] = $_fsc_agg_v1780_bw[$_key]['TotalDL'];
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TotalUL'] = $_fsc_agg_v1780_bw[$_key]['TotalUL'];
				}
				else {
					$_final_data['ENDC_final'][$_key]['aggBW_set']['FDD_DL'] = '';
					$_final_data['ENDC_final'][$_key]['aggBW_set']['FDD_UL'] = '';
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TDD_DL'] = '';
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TDD_UL'] = '';
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TotalDL'] = '';
					$_final_data['ENDC_final'][$_key]['aggBW_set']['TotalUL'] = '';
				}
			}

			$_message = "Successful";
		}
		#we change ENDC_final to saDL_final
		$_new_arr['num_of_combos'] = $_final_data['num_of_combos'];
		$_new_arr['saDL_final'] = $_final_data['ENDC_final'];
		$_new_arr['final_fsc_mapping'] = $_final_data['final_fsc_mapping'];

		unset($_final_data);
		
		#		
		$_output = array(
			"message" 	=> $_message,
			"data"		=> $_new_arr,
			"filename" 	=> $files,
		);
		//return json_encode($_output);
		echo json_encode($_output);
		return;
	}
	/**
	*
	*/
	function Parse_Log_1198(){
		global $Session, $DB;
		//ini_set('memory_limit', '1024M'); // increase PHP memory limit to 1G
		$_success = true;

		//get file name(s)
		$files = explode("{::}",$_POST['files']);

		/*lets check the file(s) to make sure it exists*/
		if( !empty($files) ){
			//require_once( 'PHPExcel/PHPExcel.php' );
			$base_url = 'uploads/charters/';
			$sheet_cell_value = array();
			
			foreach($files AS $_filename) {	
				#store all cell values in this array
				$sheet_cell_value[$_filename] = array();
				$rowIndex = 0;

				$storage = new Storage();
				$objectName = $base_url.$_POST['project_id']."-".$_POST['item_id']."-".$_filename;
				$file_to_read = $storage->getCsvLogFile($objectName);

				if($file_to_read !== FALSE){
					while(($data = fgetcsv($file_to_read)) !== FALSE){
						$rowIndex++;
						$cells = array();
						for($i = 0; $i < count($data); $i++) {
							$cells[$i] = $data[$i];
						}
						$sheet_cell_value[$_filename][$rowIndex] = $cells;
					}					
					fclose($file_to_read);
				}
				
				if (empty($sheet_cell_value[$_filename])) {
					$_success = false;
					break;
				}
			}
			
			/* PHPExcel method (not working in PHP8)
			foreach($files AS $_filename) {				
				$inputfileType = PHPExcel_IOFactory::identify($base_url.$_POST['project_id']."-".$_POST['item_id']."-".$_filename);
				$objReader = PHPExcel_IOFactory::createReader($inputfileType);
				//$objReader->setReadDataOnly(true);
				$objPHPExcel = $objReader->load( $base_url.$_POST['project_id']."-".$_POST['item_id']."-".$_filename );
				$objWorksheet = $objPHPExcel->getSheet(0);
				
				#store all cell values in this array
				$sheet_cell_value[$_filename] = array();
				foreach ($objWorksheet->getRowIterator() as $row) {
					//reset the time limit counter on each row so we can work around maximum execution time limit for PHP setting.
					set_time_limit(20);
				
					#store all cell values in array
					$cellIterator = $row->getCellIterator();
					$cellIterator->setIterateOnlyExistingCells(true); // false = loops through all cells,
					$cells = array();
					foreach ($cellIterator as $cell) {
						if (trim($cell->getValue()) != '') {
							$cells[$cell->getColumn()] = $cell->getValue();
						}
					}
					$rowIndex = $row->getRowIndex ();
					$sheet_cell_value[$_filename][$rowIndex] = $cells;
					##END here		
				}
				
				if (empty($sheet_cell_value[$_filename])) {
					$_success = false;
					break;
				}
			}
			*/
		}
		
		#do we have proper values parsed from the logs?
		if (!$_success) {
			$_final_data = null;
			$_message = "Invalid Logs.  Please check your logs and try again.";
		}
		else {
			#use the set of data and parse the following items
			foreach ($sheet_cell_value AS $_filename => $_data) {
				
				$_final_data[1169][$_filename] = $this->FGI_1169($_data); 
				$_final_data[1170][$_filename] = $this->FGI_1170($_data); 
				$_final_data[1171][$_filename] = $this->FGI_1171($_data); 
				$_final_data[1224][$_filename] = $this->FGI_1224($_data); 
				$_final_data[1225][$_filename] = $this->FGI_1225($_data);
				
				$_final_data[1212][$_filename] = $this->CAT_1212($_data); 
				$_final_data[1213][$_filename] = $this->DL_CAT_1213($_data); 
				$_final_data[1214][$_filename] = $this->UL_CAT_1214($_data); 
				$_final_data[1215][$_filename] = $this->LAA_1215($_data); 
				$_final_data[1216][$_filename] = $this->LTE_3GPP_Release_1216($_data); 
				$_final_data[1217][$_filename] = $this->HSPA_3GPP_Release_1217($_data); 
				$_final_data[1218][$_filename] = $this->CAT_Speed_HSDPA_1218($_data); 
				$_final_data[1219][$_filename] = $this->CAT_Speed_HSUPA_1219($_data); 
				$_final_data[1220][$_filename] = $this->GNSS_1220($_data); 
				$_final_data[1221][$_filename] = $this->MDT_1221($_data); 	
				$_final_data[1222][$_filename] = $this->TM9_1222($_data,$_final_data[1224][$_filename],$_final_data[1171][$_filename]); 
				$_final_data[1236][$_filename] = $this->TM9_1236($_final_data[1224][$_filename],$_final_data[1171][$_filename]); 
				
				
				#add in field short name for display purpose
				$_final_data[1169]['field_name'] = "FGI";
				$_final_data[1170]['field_name'] = "FGI-Rel9";
				$_final_data[1171]['field_name'] = "FGI-Rel10";
				$_final_data[1224]['field_name'] = "FDD FGI-Rel10";
				$_final_data[1225]['field_name'] = "TDD FGI-Rel10";
				$_final_data[1212]['field_name'] = "Highest CAT";
				$_final_data[1213]['field_name'] = "Highest DL CAT";
				$_final_data[1214]['field_name'] = "Highest UL CAT";
				$_final_data[1215]['field_name'] = "LAA";
				$_final_data[1216]['field_name'] = "LTE 3GPP Release";
				$_final_data[1217]['field_name'] = "HSPA 3GPP Release";
				$_final_data[1218]['field_name'] = "Cat.&Speed HSDPA";
				$_final_data[1219]['field_name'] = "Cat.&Speed HSUPA";
				$_final_data[1220]['field_name'] = "Standalone-GNSS";
				$_final_data[1221]['field_name'] = "MDT";
				$_final_data[1222]['field_name'] = "TM9 8 Port";
				$_final_data[1236]['field_name'] = "TM9 4 Port";
			}
			$_message = "Successful";
		}
		
		#		
		$_output = array(
			"message" 	=> $_message,
			"data"		=> $_final_data
		);
		//return json_encode($_output);
		echo json_encode($_output);
		return;
	}
	/**
	*
	*/
	function FGI_1169($_sheet_cell_value){
		$FGI_val = "N/A";
		##Look for FGI value##
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];
			
			if (strpos($_cell_value,"+-featureGroupIndicators ::= BIT STRING SIZE(32)") !==false) {
				#extract the 32 bits string within the brackets [32bits]
				$FGI_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
				break;
			}			
		}
		
		return $FGI_val;
	}
	/**
	*
	*/
	function FGI_1170($_sheet_cell_value){
		$FGI_val = "N/A";
		##Look for FGI value##
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];

			if (strpos($_cell_value,"+-featureGroupIndRel9Add-r9 ::= BIT STRING SIZE(32)") !==false) {
				#extract the 32 bits string within the brackets [32bits]
				$FGI_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
				break;
			}			
		}
		
		return $FGI_val;
	}
	/**
	*
	*/
	function FGI_1171($_sheet_cell_value){
		$FGI_val = "N/A";
		##Look for FGI value##
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];

			if (strpos($_cell_value,"+-featureGroupIndRel10-r10 ::= BIT STRING SIZE(32) ") !==false) {
				#extract the 32 bits string within the brackets [32bits]
				$FGI_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
				break;
			}			
		}
		
		return $FGI_val;
	}
	/**
	*
	*/
	function FGI_1224($_sheet_cell_value){
		$FGI_val = 'N/A';
		##Look for FGI value##
		$_fdd_rel10_found = false;
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];

			if ($_fdd_rel10_found) {
				#find the next line "| +-featureGroupIndRel10-v1060 ::= BIT STRING SIZE(32)"
				if (strpos($_cell_value,"| +-featureGroupIndRel10-v1060 ::= BIT STRING SIZE(32)") !==false) {
					#extract the 32 bits string within the brackets [32bits]
					$FGI_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
					break;
				}		
				elseif (strpos(trim($_cell_value),"+-") == 0) {
					#we hit the end of the block already.  no value found.  exit the loop.
					break;
				}
			}
			elseif (strpos($_cell_value,"+-fdd-Add-UE-EUTRA-Capabilities-v1060 ::= SEQUENCE") !==false) {
				#fdd FGI rel10 exist.  we try to find next line within the block
				$_fdd_rel10_found = true;
			}				
		}
		
		return $FGI_val;
	}
	/**
	*
	*/
	function FGI_1225($_sheet_cell_value){
		$FGI_val = 'N/A';
		##Look for FGI value##
		$_tdd_rel10_found = false;
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];

			if ($_tdd_rel10_found) {
				#find the next line "| +-featureGroupIndRel10-v1060 ::= BIT STRING SIZE(32)"
				if (strpos($_cell_value,"| +-featureGroupIndRel10-v1060 ::= BIT STRING SIZE(32)") !==false) {
					#extract the 32 bits string within the brackets [32bits]
					$FGI_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
					break;
				}		
				elseif (strpos(trim($_cell_value),"+-") == 0) {
					#we hit the end of the block already.  no value found.  exit the loop.
					break;
				}
			}
			elseif (strpos($_cell_value,"+-tdd-Add-UE-EUTRA-Capabilities-v1060 ::= SEQUENCE") !==false) {
				#tdd FGI rel10 exist.  we try to find next line within the block
				$_tdd_rel10_found = true;
			}				
		}
		
		return $FGI_val;
	}
	/**
	*
	*/
	function CAT_1212($_sheet_cell_value){
		$CAT_val = null;
		$CAT_base_found = false;
		$CAT_v1020_found = false;
		$CAT_v1170_found = false;
		$CAT_v11a0_found = false;
		
		##Look for CAT value##
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];

			if (strpos($_cell_value,"+-ue-Category ::= INTEGER") !==false) {
				$CAT_base_found = true;
				
				#extract the number within the brackets [xx]
				$_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
				
				#is it bigger than the current value we have?
				if ($CAT_val == null OR $CAT_val < $_val) {
					$CAT_val = $_val;
				}
			}	
			elseif (strpos($_cell_value,"+-ue-Category-v1020 ::= INTEGER ") !==false) {
				$CAT_v1020_found = true;
				
				#value exist?
				if (strpos($_cell_value,"OPTIONAL:Exist") !==false) {
					#extract the number within the brackets [xx]
					$_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
					
					#is it bigger than the current value we have?
					if ($CAT_val == null OR $CAT_val < $_val) {
						$CAT_val = $_val;
					}
				}
			}	
			elseif (strpos($_cell_value,"+-ue-Category-v1170 ::= INTEGER ") !==false) {
				$CAT_v1170_found = true;
				
				#value exist?
				if (strpos($_cell_value,"OPTIONAL:Exist") !==false) {
					#extract the number within the brackets [xx]
					$_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
					
					#is it bigger than the current value we have?
					if ($CAT_val == null OR $CAT_val < $_val) {
						$CAT_val = $_val;
					}
				}
			}	
			elseif (strpos($_cell_value,"+-ue-Category-v11a0 ::= INTEGER ") !==false) {
				$CAT_v11a0_found = true;
				
				#value exist?
				if (strpos($_cell_value,"OPTIONAL:Exist") !==false) {
					#extract the number within the brackets [xx]
					$_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
					
					#is it bigger than the current value we have?
					if ($CAT_val == null OR $CAT_val < $_val) {
						$CAT_val = $_val;
					}
				}
			}	
			
			#exit if we found all the lines
			if ($CAT_base_found AND $CAT_v1020_found AND $CAT_v1170_found AND $CAT_v11a0_found) {
				break;
			}
		}
		
		//do we have a value? if no, return "Not Applicable"
		if ($CAT_val==null) {
			$CAT_val='Not Applicable';
		}

		return $CAT_val;
	}
	/**
	*
	*/
	function DL_CAT_1213($_sheet_cell_value){
		$CAT_val = null;
		##Look for CAT value##
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];

			if (strpos($_cell_value,"CategoryDL") !==false) {
				
				#value exist?
				if (strpos($_cell_value,"OPTIONAL:Exist") !==false) {
					#extract the number within the brackets [xx]
					$_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
					
					#is it bigger than the current value we have?
					if ($CAT_val == null OR $CAT_val < $_val) {
						$CAT_val = $_val;
					}
				}
			}	
		}
		
		//do we have a value? if no, return "Not Applicable"
		if ($CAT_val==null) {
			$CAT_val='Not Applicable';
		}

		return $CAT_val;
	}
	/**
	*
	*/
	function UL_CAT_1214($_sheet_cell_value){
		$CAT_val = null;
		##Look for CAT value##
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];

			if (strpos($_cell_value,"CategoryUL") !==false) {
				
				#value exist?
				if (strpos($_cell_value,"OPTIONAL:Exist") !==false) {
					#extract the number within the brackets [xx]
					$_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
					
					#is it bigger than the current value we have?
					if ($CAT_val == null OR $CAT_val < $_val) {
						$CAT_val = $_val;
					}
				}
			}	
		}
		
		//do we have a value? if no, return "Not Applicable"
		if ($CAT_val==null) {
			$CAT_val='Not Applicable';
		}

		return $CAT_val;
	}
	/**
	*
	*/
	function LAA_1215($_sheet_cell_value){
		$laa_parameters_r13_found = false;
		$downlinkLAA_r13_found = false;
		$laa_parameters_r13_supported = false;
		$downlinkLAA_r13_supported = false;
		$LAA_val = "No";
		
		##Look for LAA value##
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];

			if (strpos($_cell_value,"laa-Parameters-r13 ::= SEQUENCE") !==false) {
				$laa_parameters_r13_found = true;
				
				#value exist?
				if (strpos($_cell_value,"OPTIONAL:Exist") !==false) {
					#extract the number within the brackets [xx]
					$laa_parameters_r13_supported = true;
				}
			}	
			elseif (strpos($_cell_value,"downlinkLAA-r13 ::= ENUMERATED") !==false) {
				$downlinkLAA_r13_found = true;
				
				#value exist?
				if (strpos($_cell_value,"OPTIONAL:Exist") !==false) {
					#extract the number within the brackets [xx]
					$downlinkLAA_r13_supported = true;
				}
			}
			
			#exit the scan if both values found
			if ($laa_parameters_r13_found AND $downlinkLAA_r13_found) {
				break;
			}
		}
		
		//are both parameters supported? if yes, then LAA=Yes
		if ($laa_parameters_r13_supported AND $downlinkLAA_r13_supported ) {
			$LAA_val="Yes";
		}

		return $LAA_val;
	}
	/**
	*
	*/
	function LTE_3GPP_Release_1216($_sheet_cell_value){
		$_val = null;
		##Look for 3GPP Release value##
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];

			if (strpos($_cell_value,"+-accessStratumRelease ::= ENUMERATED") !==false) {
				#extract the number within the brackets [xx]
				$_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
				
				#exit scan loop
				break;
			}	
		}
		
		//do we have a value? if no, return "Not Applicable"
		if ($_val==null) {
			$_val='Not Applicable';
		}

		return $_val;
	}
	/**
	*
	*/
	function HSPA_3GPP_Release_1217($_sheet_cell_value){
		$_val = null;
		##Look for 3GPP Release value##
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];

			if (strpos($_cell_value,"+-accessStratumReleaseIndicator ::= ENUMERATED ") !==false) {
				#extract the number within the brackets [xx]
				$_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
				
				#exit scan loop
				break;
			}	
		}
		
		//do we have a value? if no, return "Not Applicable"
		if ($_val==null) {
			$_val='Not Applicable';
		}

		return $_val;
	}
	/**
	*
	*/
	function CAT_Speed_HSDPA_1218($_sheet_cell_value){
		$CAT_val = null;
		$ext_found = false;
		$ext2_found = false;
		
		##Look for CAT Speed value##
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];

			if (strpos($_cell_value,"+-hsdsch-physical-layer-category-ext") !==false) {
				$ext_found = true;
				
				#extract the number within the brackets [xx]
				$_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
				
				#is it bigger than the current value we have?
				if ($CAT_val == null OR $CAT_val < $_val) {
					$CAT_val = $_val;
				}
			}
			elseif (strpos($_cell_value,"+-hsdsch-physical-layer-category-ext2") !==false) {
				$ext2_found = true;
				
				#extract the number within the brackets [xx]
				$_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
				
				#is it bigger than the current value we have?
				if ($CAT_val == null OR $CAT_val < $_val) {
					$CAT_val = $_val;
				}
			}		

			#exit if we found all lines
			if ($ext_found AND $ext2_found) {
				break;
			}
		}
		
		//do we have a value? if no, return "Not Applicable"
		if ($CAT_val==null) {
			$CAT_val='Not Applicable';
		}

		return $CAT_val;
	}
	/**
	*
	*/
	function CAT_Speed_HSUPA_1219($_sheet_cell_value){
		$CAT_val = null;
		##Look for CAT Speed value##
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];

			if (strpos($_cell_value,"+-edch-PhysicalLayerCategory") !==false) {
				#extract the number within the brackets [xx]
				$CAT_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
				
				break;
			}			
		}
		
		//do we have a value? if no, return "Not Applicable"
		if ($CAT_val==null) {
			$CAT_val='Not Applicable';
		}

		return $CAT_val;
	}
	/**
	*
	*/
	function GNSS_1220($_sheet_cell_value){
		$_val = null;
		##Look for GNSS value##
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];

			if (strpos($_cell_value,"+-standaloneGNSS-Location-r10") !==false AND strpos($_cell_value,"OPTIONAL:Exist") !==false) {
				#extract the number within the brackets [xx]
				$_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
				
				break;
			}			
		}
		
		//is it supported? if no, return "No"
		if (strtolower($_val)=="supported") {
			$_val='Yes';
		}
		else {
			$_val='No';
		}		

		return $_val;
	}
	/**
	*
	*/
	function MDT_1221($_sheet_cell_value){
		$loggedMea_val = null;
		$GNSS_val = null;
		$loggedMea_found = false;
		$GNSS_found = false;
		
		##Look for values##
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];

			if (strpos($_cell_value,"+-loggedMeasurementsIdle-r10") !==false) {
				$loggedMea_found = true;
				
				if ( strpos($_cell_value,"OPTIONAL:Exist") !==false ) {
					#extract the number within the brackets [xx]
					$loggedMea_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
				}
			}
			elseif (strpos($_cell_value,"+-standaloneGNSS-Location-r10") !==false) {
				$GNSS_found = true;
				
				if ( strpos($_cell_value,"OPTIONAL:Exist") !==false ) {
					#extract the number within the brackets [xx]
					$GNSS_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
				}
			}
				
			#did we found all lines? if yes, break the loop
			if ($loggedMea_found AND $GNSS_found) {
				break;
			}		
		}
		
		//are both features supported?  If yes, then MDT is supported
		if (strtolower($loggedMea_val)=="supported" AND strtolower($GNSS_val)=="supported") {
			$_val='Yes';
		}
		else {
			$_val='No';
		}		

		return $_val;
	}
	/**
	*
	*/
	function TM9_1222($_sheet_cell_value,$_FGI_1224,$_FGI_1171){
		$_val = null;
		##Look for value##
		foreach($_sheet_cell_value AS $_row => $_data) {
			//$_cell_value = $_data['A'];
			$_cell_value = $_data[0];

			if (strpos($_cell_value,"+-tm9-With-8Tx-FDD-r10") !==false AND strpos($_cell_value,"OPTIONAL:Exist") !==false) {
				#extract the value within the brackets [xx]
				$_val = strstr(str_replace("[","",strstr($_cell_value,"[")),"]",true);
				
				break;
			}			
		}
		
		//is it supported? if no, return "No"
		if (strtolower($_val)=="supported") {
			//check FGI1224 value for bits 103,105,106,109,110 enabled.  If not, then return "No".
			//if FGI1224 not available, we check for FGI1171 for same bits.
			if (substr($_FGI_1224,2,1)=="1" AND substr($_FGI_1224,4,1)=="1" AND substr($_FGI_1224,5,1)=="1" AND substr($_FGI_1224,8,1)=="1" AND substr($_FGI_1224,9,1)=="1") {
				$_val='Yes';
			} elseif ($_FGI_1224=='N/A' AND substr($_FGI_1171,2,1)=="1" AND substr($_FGI_1171,4,1)=="1" AND substr($_FGI_1171,5,1)=="1" AND substr($_FGI_1171,8,1)=="1" AND substr($_FGI_1171,9,1)=="1") {
				$_val='Yes';
			}
			else {
				$_val='No';
			}
		}
		else {
			$_val='No';
		}		

		return $_val;
	}
	
	/**
	*
	*/
	function TM9_1236($_FGI_1224,$_FGI_1171){
		$_val = null;
				
		//is it supported? if no, return "No"
		//check FGI1224 value for bits 103,105,106,109,110 enabled.  If not, then return "No".
		//if FGI1224 not available, we check for FGI1171 for same bits.
		if (substr($_FGI_1224,2,1)=="1" AND substr($_FGI_1224,4,1)=="1" ) {
			$_val='Yes';
		} elseif ($_FGI_1224=='N/A' AND substr($_FGI_1171,2,1)=="1" AND substr($_FGI_1171,4,1)=="1") {
			$_val='Yes';
		}
		else {
			$_val='No';
		}		

		return $_val;
	}
}
?>