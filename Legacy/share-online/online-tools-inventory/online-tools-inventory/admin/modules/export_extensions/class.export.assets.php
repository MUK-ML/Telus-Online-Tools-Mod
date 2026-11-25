<?php
/**
* @version $Id: class.export.assets.php 38 2011-10-07 19:03:35Z x124246 $
* @package AppName
* @subpackage	Extensions
* Export Users module class
*
* This file contains methods for exporting users data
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
	public $_file_types = '1111';
	/**
	*
	*/
	private $_file_name_excel = 'export-assets-excel';
	/**
	*
	*/
	private $_file_name_pdf = 'export-assets-pdf';
	/**
	*
	*/
	private $_file_name_csv = 'export-assets-csv';
	/**
	*
	*/
	private $_file_name_xml = 'export-assets-xml';
	/**
	 * Constructor
	 * @return void
	 */
	function __construct( ){
		global $preferences;
		#Set class vars
		$this->module = http_get_var(_Q_VAR_MODULE); 
		$this->action = http_get_var(_Q_VAR_ACTION);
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
		$this->_fields_headers = array(
			'Asset #' 	=> array( 100	,100 ),
			'Vendor'		=> array( 100	,100 ),
			'Model #' 	=> array( 120	,130 ),
			'Release' 	=> array( 100	,100 ),
			'Carrier' 	=> array( 100	,100 ),
			'Codename' 	=> array( 100	,100 ),
			'Commercial Name' => array( 100	,100 ),			
			'Status' 					=> array( 80	,80 ),
			'Employee' 				=> array( 120	,120 ),
			'Signed Out Date' => array( 70	,70 ),
			'Return Date' 		=> array( 70	,70 ),
			'Business Case' 	=> array( 140	,140 ),
			'Return Comments' => array( 140	,140 )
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
		global $extra_url;

		$whereClause = [
			"query" => "",
			"queryParams" => [],
			"queryParamsType" => ""
		];

		$_search_query_array = [];

		#Init class
		$Assets = new Assets(false);
		# Start search 
		
		if( $extra_url['task_search'] =='advanced' ){
			#array( 'data type','comparison','form_field_name','database_field_name' )		
			# comparison = l=like; e=equals to
			$_search_fields = array(
				array('N','e','s_vendor_id','m.vendor_id'),
				array('N','e','s_tech_id','m.tech_id'),
				array('N','e','s_type_id','m.type_id'),
				array('N','e','s_carrier_id','m.carrier_id'),
				array('N','e','s_model_id','m.model_id'),
				array('N','e','s_release_id','m.release_id'),
				array('N','e','s_user_id','a.latest_user_id'),
				array('N','e','s_special_id','a.special_inventory_id'),
				array('S','e','s_status_id','a.status_name'),
				array('S','l','s_business_case','a.latest_business_case')
			);
			#
			foreach( $_search_fields as  $_all_fileds => $_object ){
				$_database_field_type = $_object[0];
				$_form_field_name = $_object[2];
				$_database_field_name = $_object[3];
				#
				if( $extra_url[ $_form_field_name ] != '' ){
					$_include = false;
					switch( $_database_field_type ){
						case('N'):
							if( (int)$extra_url[ $_form_field_name ]>0 )
								$_include = true;
						break;
						case('S'):							
							if( $extra_url[ $_form_field_name ]!='0' ){
								$_include = true;
							}
						break;
					}
					#just include the field if we have something to search for here
					if( $_include ){
						$_conditions[ $_database_field_name ] = $extra_url[ $_form_field_name ];		
						$_search_query .= $_database_field_name."='".$extra_url[ $_form_field_name ]."' AND ";

						$_search_query_array[] = $_database_field_name . "=?";
						$whereClause['queryParams'][] = http_get_var( $_form_field_name );
						$whereClause['queryParamsType'] .= 's';
					}
				}
			}
			#Lets do dates separelety as is more complex
			$_dates = array(
				's_date_given_out' => $extra_url['date_given_out'],
				's_date_given_out_condition' => $extra_url['date_given_out_condition'],
				's_date_expected_return' => $extra_url['date_expected_return'],
				's_date_expected_return_condition' => $extra_url['date_expected_return_condition']
			);
			$_conditions = array(
				'eq' => '=',
				'gt' => '>=',
				'lt' => '<='
			);
			if( $extra_url['s_date_given_out'] != '' ){
				$_search_query_dates .= "date_last_given_out ".$_conditions[ $extra_url['s_date_given_out_condition'] ]." '".$extra_url[ 's_date_given_out' ]."' AND ";

				$_search_query_array[] = "date_last_given_out" . $_conditions[http_get_var('s_date_given_out_condition')] . "?";
				$whereClause['queryParams'][] = http_get_var('s_date_given_out');
				$whereClause['queryParamsType'] .= 's';
			}
			if( $extra_url['s_date_expected_return'] != '' ){
				$_search_query_dates .= "date_expected_return ".$_conditions[ $extra_url['s_date_expected_return_condition'] ]." '".$extra_url[ 's_date_expected_return' ]."' AND ";

				$_search_query_array[] = "date_expected_return" . $_conditions[http_get_var('s_date_expected_return_condition')] . "?";
				$whereClause['queryParams'][] = http_get_var('s_date_expected_return');
				$whereClause['queryParamsType'] .= 's';
			}			
			#			
			$_search_query 	.= !empty($_search_query_dates)?$_search_query_dates:'';
			$_search_query 	= preg_replace("/ AND $/","",$_search_query);
			$_search_box 	= implode(' AND ', $_search_query_array);
			$whereClause['query'] = $_search_box;
		}else{	
			if( $extra_url[ _Q_VAR_SEARCHBOX ] ){
				$_search_query = app_local_clean_search_query( $extra_url[ _Q_VAR_SEARCHBOX ] );
				$_search_box = "MATCH(a.keywords) AGAINST('".(string)$_search_query ."' IN BOOLEAN MODE)";

				$whereClause['query'] = "MATCH(a.keywords) AGAINST('?' IN BOOLEAN MODE)";
				$whereClause['queryParams'][] = $_search_query;
				$whereClause['queryParamsType'] = 's';

				$_extra_db_fields = "MATCH(a.keywords) AGAINST('".(string)$_search_query."' IN BOOLEAN MODE) AS relevance ";
			}		
		}
		# End search 
		#
		$_sql_offset 	= (int)http_get_var(_Q_VAR_PAGE);
		$_sql_limit		= 0;
		$_sql_where		= ( ($_search_box)?$_search_box.' AND ':'' ).'deleted=0';

		$whereClause['query'] .= (($_search_box) ? ' AND ' : '') . 'deleted=?';
		$whereClause['queryParams'][] = 0;
		$whereClause['queryParamsType'] .= 'i';

		$_sql_sort 		= sql_get_order( 
			$Assets->_f_columns[$Assets->_f_default],
			$Assets->_f_columns,
			http_get_var(_Q_VAR_ORDER),
			$Assets->_f_order
		);
		#
		list( $_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset ) = sql_get_variables($_sql_where,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset);
		$_db_data 	= app_assets_data( null,$whereClause,$_sql_group,$_sql_sort,$_sql_limit,$_sql_offset,0,$_extra_db_fields );
		$_db_total 	= app_assets_data( -1,$whereClause );
		$Assets = null;
		#
		foreach( $_db_data as $_id => $_data ){
			#
			$_number 		= $_data['asset_number'];
			$_vendor 		= $_data['vendor_name'];
			$_model 		= $_data['modelname'];
			$_release 	= $_data['release_name'];
			$_carrier 	= $_data['carrier_name'];
			$_codename 	= $_data['codename'];
			$_commercial= $_data['commercial_name'];			
			$_status 		= $_data['status_name'];
			$_employee 		= $_data['fullname'];
			$_sign_out 		= $_data['date_last_given_out'];
			$_return_date = $_data['date_expected_return'];
			$_case 				= $_data['latest_business_case'];
			$_comments 		= $_data['comments'];
			# Content => Data type , Format , personalized format (for excel), add comments, field name (for XML export)
			$this->_row_data[ $_id ] = array(
				array($_number, 		_EXPORT_DT_STRING , _EXPORT_FORMAT_C, $this->GetFormat( 'asset_number' ), null, 'asset_number' ),
				array($_vendor, 		_EXPORT_DT_STRING , _EXPORT_FORMAT_C, null, null, 'vendor_name' ),
				array($_model, 			_EXPORT_DT_STRING , _EXPORT_FORMAT_C, null, null, 'modelname' ),
				array($_release, 			_EXPORT_DT_STRING , _EXPORT_FORMAT_C, null, null, 'release_name' ),
				array($_carrier, 		_EXPORT_DT_STRING , _EXPORT_FORMAT_C, null, null, 'carrier_name' ),
				array($_codename, 	_EXPORT_DT_STRING , _EXPORT_FORMAT_C, null, null, 'codename' ),
				array($_commercial, _EXPORT_DT_STRING , _EXPORT_FORMAT_C, null, null, 'commercial_name' ),
				array($_status, 		_EXPORT_DT_STRING , _EXPORT_FORMAT_C, null, null, 'status_name' ),
				array($_employee, 	_EXPORT_DT_STRING , _EXPORT_FORMAT_C, null, null, 'fullname' ),
				array($_sign_out, 	_EXPORT_DT_STRING , _EXPORT_FORMAT_C, null, null, 'date_last_given_out' ),
				array($_return_date,_EXPORT_DT_STRING , _EXPORT_FORMAT_C, null, null, 'date_expected_return' ),
				array($_case,				_EXPORT_DT_STRING , _EXPORT_FORMAT_C, null, null, 'latest_business_case' ),
				array($_comments,		_EXPORT_DT_STRING , _EXPORT_FORMAT_C, null, null, 'comments' )
			);
		}
		return true;
	}
	/**
	* Returns an array with the format options
	*
	* This will replace the standard format from the parent class. The pallete is defined in the main window
	*/
	private function GetFormat( $field ){
		switch( $field ){
			case( 'asset_number' ):
				return array(
					'Size' 	=> 8,
					'Align' => 'center',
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