<?php
/**
* @version $Id: class.requests.php 42 2011-11-08 20:35:19Z x124246 $
* @package Inventory V2
* @subpackage	Modules
* Special Inventory module class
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
class Special_Inventory{
	/**
	* Global class vars
	*/
	/**
	* Fields order
	*/
	var $_f_columns = array(
		1=>'special_inventory_name',
		2=>'manager',
		3=>'asset_count',
	);
	/**
	*
	*/
	var $_f_default = 2;
	/**
	*
	*/
	var $_f_order = SQL_ASC;
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $preferences;		
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do'); 
		#Load dictionaries
		$this->lang = file_load_dictionary( array('special_inventory'),$preferences['language'] );
		#Get the action to execute
		switch( $this->action ){
			case(_Q_ACT_SAVE):#Save
				$this->Save();
			break;
			case(_Q_ACT_NEW):#New
			case(_Q_ACT_EDIT):#Modify existing
				$this->Form();
			break;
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
		global $Session,$DB,$hiddens,$message,$preferences,$pagination;
		global $data_requests;
		
		$data_requests 		= app_special_inventory_extra_data( null );
		$_total_requests 	= app_special_inventory_extra_data( -1);
		# Hiddens for template
		$hiddens = array(
			'module' 	=> 'special_inventory',
			'do' 			=> 'main'
		);
		$_sql_limit = 99999;
		#Set pagination environment
		$pagination = html_pagination( 
			$_sql_offset,
			$_sql_limit,
			(int)$_total_models,
			(string)http_get_link('special_inventory',array( _Q_VAR_ORDER=>http_get_var(_Q_VAR_ORDER),_Q_VAR_SEARCHBOX=>urlencode( http_get_var(_Q_VAR_SEARCHBOX) )))
		);		
		
		# Set message
		$message = $Session->GetMessage();		
		# Set Title
		$Session->title = html_set_title( string_get_word('Special Inventory') );

		# Load module template
		template_load( 'special_inventory');

		system_garbage_collection();
		return true;		
	}
	/**
	 * Save/Modify
	 * @return bool
	 */
	private function Save() {
    global $DB_SECURE, $DB_old, $Session;
	
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {
			$Session->AssignMessage("Page token expired.  Please try again.");

			html_send_header( http_get_link('special_inventory',array_merge( array( 'do'=>_Q_ACT_MAIN ) ) ));
			return true;
		}
    
		// Validation
		try {
			$validateData = $_POST;

			$validateNumericArray = function($array) {
				foreach ($array as $value) {
					if (!is_numeric($value)) {
						return false; // Return false if a non-numeric value is found
					}
				}
				return true; // All values are numeric
			};

			$validationRules = [
				[
					'id' => 'special_inventory_name',
					'fieldName' => 'Special Inventory Name',
					'rules' => ['no_script'],
					'errorMessage' => 'Invalid inventory name.',
					'mandatory' => true
				],
				[
					'id' => 'special_inventory_manager',
					'fieldName' => 'Special Inventory Manager(s)',
					'rules' => [$validateNumericArray],
					'errorMessage' => 'Invalid selection. Please select from the options available.',
					'mandatory' => true
				],
			];

			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);

			if (!$isValid) {
				$message = $validator->getErrorHtml();
				$Session->AssignMessage( $message );
				html_send_header( http_get_link('special_inventory',array_merge( array( 'do'=> 'new' )) ) );
				return true;
			}
		} catch (Exception $e) {
			$Session->AssignMessage( "Internal Server Error" );
			html_send_header( http_get_link('special_inventory',array_merge( array( 'do'=> 'new' )) ) );
			return true;
		}

    $_message = '';
    $_success = true;
    $_return = _PAGE_MAIN;
    $_sql_limit = 1;
    $_sql_where = '';
    $_ctrl_pass = false;
    $_preferences = '';
    $_data_model = null;
    $http_qry_str = array(
        _Q_VAR_PAGE => (int)http_get_var(_Q_VAR_PAGE),
    );

    # Validate http post data
    if (!http_validate_data($validate)) {
			$_message = $Session->GetMessage();
			$_success = false;
			$_return = _PAGE_FORM;
    }

    #database check
    if ($_success) {
			# Get form data
			$_special_inventory_name = trim(http_get_var('special_inventory_name'));
			$_managers = http_get_var('special_inventory_manager');

			#check if special inventory name already exist
			if (http_get_var('action_type') == 'new') {
				$whereClause = [
					"query" => "LOWER(special_inventory_name) = ?",
					"queryParams" => [strtolower($_special_inventory_name)],
					"queryParamsType" => "s"
				];
				$_search_result = app_special_inventory_extra_data(-1, $whereClause);
				if ($_search_result > 0) {
					$_success = false;
					$_message = "Special Inventory " . $_special_inventory_name . " already exist.";
				}
			}
    }

    $managers_name_array = [];
    foreach ($_managers as $manager_id) {
			$result = app_users_data($manager_id, null, null, null, null, null);
			$managers_name_array[] = $result['fullname'];
    }
    $managers_name = implode(", ", $managers_name_array);

    #save data
    if ($_success) {
			if (http_get_var('action_type') == 'new') {
				#insert special inventory into db table
				$sql_query = "
					INSERT INTO special_inventory 
					(special_inventory_name, manager)
					VALUES (?, ?)";
						
				$sqlParams = [
					$_special_inventory_name,
					$managers_name
				];
				$sqlParamsType = "ss";
		
				$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);

				#get special_inventory_id
				$whereClause = [
					"query" => "special_inventory_name = ?",
					"queryParams" => [$_special_inventory_name],
					"queryParamsType" => "s"
				];
				$_data = app_special_inventory_extra_data(null, $whereClause);
				$_special_inventory_data = array_shift($_data);
				$special_inventory_id = $_special_inventory_data['special_inventory_id'];

				$_message = "Special Inventory " . $_special_inventory_name . " created.";
			} else {
				$special_inventory_id = (int)http_get_var('id');
				#get existing data
				$_data = app_special_inventory_extra_data($special_inventory_id);

				#update existing name
				if ($_data['special_inventory_name'] != $_special_inventory_name) {
					$sql_query = "
						UPDATE special_inventory
						SET special_inventory_name = ?
						WHERE special_inventory_id = ?";
							
					$sqlParams = [
						$_special_inventory_name,
						$special_inventory_id
					];
					$sqlParamsType = "si";
					
					$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
				}

				#remove previously linked managers
				$sql_query = "
					DELETE FROM users_references 
					WHERE related_id = ?";
						
				$sqlParams = [$special_inventory_id];
				$sqlParamsType = "i";
				
				$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);

				$_message = "Special Inventory " . $_special_inventory_name . " modified.";
			}
        
			#add new managers list
			foreach ($_managers as $_id) {
				$sql_query = "
					INSERT INTO users_references 
					(ref_type, user_id, related_id)
					VALUES (?, ?, ?)";
						
				$sqlParams = [
					'INVENTORY',
					(int)$_id,
					$special_inventory_id
				];
				$sqlParamsType = "sii";
				
				$DB_SECURE->query($sql_query, $sqlParams, $sqlParamsType);
			}
    }

    # Audit
    if ($_success) {
			$_audit = array(
				(string)http_get_var($special_inventory_id),
				(string)http_get_var($_special_inventory_name)
			);
			if (http_get_var('action_type') == 'new') {
				system_set_audit(string_get_word('Special Inventory Created'), $_audit);
			} else {
				system_set_audit(string_get_word('Special Inventory Modified'), $_audit);
			}
    }
    
    # Return info
    if ((bool)http_get_var(_Q_VAR_AJAX)) {
			http_json_return($_success, $_message);
    } else {
			$Session->AssignMessage($_message);
			if ($_return == _PAGE_FORM) {
				$this->Form();
			} else {
				html_send_header(http_get_link('special_inventory', array_merge(array('do' => _Q_ACT_MAIN), $http_qry_str)));
			}
			return true;
    }
    return true;
	}
	/**
	 * Shows form page
	 * @return bool
	 */
	private function Form(){
		global $DB,$Session,$hiddens,$message,$preferences;
		global $data_special_inventory;
		global $data_users;
		global $special_inventory_assets;
		#		
		$_sql_limit = 1;
		$_sql_where = '';
		# Get data if we are in edit mode
		if( $this->action === _Q_ACT_EDIT ){
			$_db_source = app_special_inventory_extra_data((int)http_get_var(_Q_VAR_ID));
			if( !$_db_source ){
				$Session->SetMessage( string_get_word( 'system_error_no_id' ) );
				$this->Main();
				exit();
			}
			$whereClause = [
				"query" => "a.special_inventory_id = ?",
				"queryParams" => [(int)http_get_var(_Q_VAR_ID)],
				"queryParamsType" => "i"
			];
			#get assets list
			$special_inventory_assets = app_assets_data(null,$whereClause,'','v.vendor_name,m.commercial_name');
		}
		#Fields default values
		http_set_vars( $data_special_inventory,
			array(
				'special_inventory_id' => (int)$_db_source['special_inventory_id'],
				'special_inventory_name' => (string)$_db_source['special_inventory_name'],
				'manager' => (string)$_db_source['manager'],
				'manager_id' => (string)$_db_source['manager_id'],
				'asset_count' => (int)$_db_source['asset_count']
			)
		);		
		# Hiddens for template
		$hiddens = array(
			_Q_VAR_MODULE		=> 'special_inventory',
			_Q_VAR_ACTION		=> ( ( $this->action===_Q_ACT_NEW || $this->action===_Q_ACT_SAVE )?_Q_ACT_SAVE:_Q_ACT_MOD ),
			_Q_VAR_PAGE			=> (int)http_get_var(_Q_VAR_PAGE),			
			_Q_VAR_ID 				=> (int)http_get_var(_Q_VAR_ID),
			_Q_VAR_ORDER			=> (string)http_get_var(_Q_VAR_ORDER),
		);
		#	
		$whereClause = [
			"query" => "u.enabled = ?",
			"queryParams" => [1],
			"queryParamsType" => "i"
		];	
		$data_users = app_users_data(null,$whereClause);

		#generate new CSRF token
		create_csrf_token();
		
		# Set message
		$message = $Session->GetMessage();		
		# Load module template
		template_load( 'special_inventory.add' );
		system_garbage_collection();
		return true;		
	}
}
?>