<?php
/**
* @version $Id: class.add.php 44 2014-12-04 21:26:17Z x119808 $
* @package AppName
* @subpackage	Modules
* Add module class
*
* This file contains methods for index module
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
class Add{
	/**
	 * Constructor
	 * @return void
	 */
    function __construct(){
        global $DB_SECURE, $preferences;;
        
        //Getting users information
        $sqlSELECT = "
            SELECT u.*, g.*
            FROM users u
                LEFT JOIN groups g USING (group_id)
            WHERE user_id = ?
        ";
        
        $sqlParams = [(int)$Session->user['U_USER_ID']];
        $sqlParamsType = "i";
        
        $result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
        $user = $result->findOne();
        
        # No submitter?? no access
        if( $user['access'] & 2 ){
            html_send_header( http_get_link('index') );
        }
        // Set class vars
        $this->module = http_get_var('module'); 
        $this->action = http_get_var('do');
        // Load dictionaries to use
        $this->lang = file_load_dictionary( array('index'),$preferences['language'] );
        // Get the action to execute
        switch( $this->action ){            
            case('save'):
                $this->Save();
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
        global $Session,$hiddens,$message,$preferences;
        global $devices,$issueInfo;
        global $DB_SECURE;

        // Validation
		try {
			$validateData = $_POST;

            $allValuesAreNumeric = function (array $array): bool {
                foreach ($array as $value) {
                    if (!is_numeric($value)) {
                        return false;
                    }
                }
                return true;
            };
            


			$validationRules = [
				[
					'id' => 'vendor',
					'fieldName' => 'Vendor',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select a value from the dropdown list."
				],
				[
					'id' => 'device_2',
					'fieldName' => 'Devices',
					'rules' => [$allValuesAreNumeric],
					'errorMessage' => "Invalid selections. Please select from the options available."
                ],
				[
					'id' => 'brief',
					'fieldName' => 'Brief',
					'rules' => ['no_script'],
					'errorMessage' => "No script tags allowed."
                ],
				[
					'id' => 'reported',
					'fieldName' => 'Reporter Name',
					'rules' => ['no_script'],
					'errorMessage' => "No script tags allowed."
                ],
				[
					'id' => 'detail',
					'fieldName' => 'Detailed Description',
					'rules' => ['no_script'],
					'errorMessage' => "No script tags allowed."
                ],
				[
					'id' => 'status',
					'fieldName' => 'Current Status',
					'rules' => ['/^(1|2|3)$/'],
					'errorMessage' => "Invalid selection. Please select a value from the dropdown list."
                ],
				[
					'id' => 'related_to',
					'fieldName' => 'Related To',
					'rules' => ['/^(UNDETERMINED|BOTH|DEVICE|NETWORK)$/'],
					'errorMessage' => "Invalid selection. Please select a value from the dropdown list."
                ],
				[
                    'id' => 'area',
					'fieldName' => 'Functional Area',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select a value from the dropdown list."
                ],
				[
                    'id' => 'date',
					'fieldName' => 'Date Found',
                    'rules' => ['^\d{4}-\d{2}-\d{2}$'],
					'errorMessage' => "Invalid date format."
                ],
                [
                    'id' => 'technology',
                    'fieldName' => 'Technology',
                    'rules' => ['numeric'],
                    'errorMessage' => "Invalid selection. Please select a value from the dropdown list."
                ],
                [
                    'id' => 'band',
					'fieldName' => 'Band',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select a value from the dropdown list."
                ],
                [
                    'id' => 'carrier',
					'fieldName' => 'Carrier',
					'rules' => ['numeric'],
					'errorMessage' => "Invalid selection. Please select a value from the dropdown list."
                ],
                [
					'id' => 'bands',
					'fieldName' => 'Bands',
					'rules' => [$allValuesAreNumeric],
					'errorMessage' => "Invalid selections. Please select from the options available."
                ],
                [
					'id' => 'comments',
					'fieldName' => 'Comments',
					'rules' => ['no_script'],
					'errorMessage' => "No script tags allowed."
                ],
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
                $message = $validator->getErrorHtml();
                $Session->SetMessage($message);
                html_send_header('postlaunch/dashboard/index.php?module=add');
                return true;
			}
		} catch (Exception $e) {
			$Session->SetMessage('Internal Server Error');
            html_send_header('postlaunch/dashboard/index.php?module=add');
            return true;
		}


        #
        $sql_limit = 1;
        $sql_where = '';        
        #Fields default values
        http_set_vars( $issueInfo,
            array(
                'brief'             => (string)$db_user_rs['brief'],
                'reported'          => (string)$db_user_rs['reported'],
                'detail'            => (string)$db_user_rs['detail'],
                'status'            => (int)$db_user_rs['status'],
                'status_2'          => (int)$db_user_rs['status_2'],
                'related_to'        => (string)$db_user_rs['related_to'],
                'area'              => (int)$db_user_rs['area'],
                'date'              => (string)$db_user_rs['date'],
                'technology'        => (int)$db_user_rs['technology'],
                'band'              => (int)$db_user_rs['band'],
                'carrier'           => (int)$db_user_rs['carrier'],
                'priority'          => (int)$db_user_rs['priority'],
                'vendor'            => (int)$db_user_rs['vendor'],
                'comments'          => (string)$db_user_rs['comments'],
                'activities'        => (string)$db_user_rs['activities']
            )
        );
        #Hiddens for template
        $hiddens = array(
            _HTTP_QUERY_VAR_MODULE  => _MODULE_USERS,
            _HTTP_QUERY_VAR_ACTION  => ( ( $this->action==_HTTP_QUERY_ACT_NEW )?_HTTP_QUERY_ACT_SAVE:_HTTP_QUERY_ACT_MOD ),
            _HTTP_QUERY_VAR_PAGE    => (int)http_get_var(_HTTP_QUERY_VAR_PAGE),            
            _HTTP_QUERY_VAR_ID      => (int)http_get_var(_HTTP_QUERY_VAR_ID),
            _HTTP_QUERY_VAR_ORDER   => (string)http_get_var(_HTTP_QUERY_VAR_ORDER),
            _HTTP_QUERY_VAR_SEARCHBOX       => (string)urlencode(http_get_var(_HTTP_QUERY_VAR_SEARCHBOX))
        );
        #
        $sqlSELECT = "
            SELECT p.*, v.vendor_name
            FROM projects as p
                LEFT JOIN vendors as v USING(vendor_id)
            ORDER BY project_id
        ";
        
        $result = $DB_SECURE->query($sqlSELECT);
        $rows = $result->findAll();
        
        foreach($rows as $data) {
            $devices[ $data['vendor_id'] ][] = array( 'vendor_id'=> $data['vendor_id'],'device_id'=> $data['project_id'],'name'=> ($data['name']==$data['model']?$data['name']:$data['name'].' - '.$data['model']),'bits'=>$data['bits'] );
        }        
        #        
        #$groups = app_groups_get_data(null,true,'','','name');
        #
		
		#generate new CSRF token
		create_csrf_token();

        #Set message
        $message = $Session->GetMessage();        
        #Load module template
        template_load( 'issue.add' );
        system_garbage_collection();
        return true;
    }
	/**
	*
	*/
	/**
	 * Save/Modify
	 * @return bool
	 */
	private function Save(){
        global $DB_SECURE, $DB_old, $Session, $vars;

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $Session->AssignMessage( "Invalid request method." );
            $this->Main();
            return true;
        }
		
		#do we have matching csrf token?
		if (!validate_csrf_token($_POST['token'])) {					
			$Session->AssignMessage( "Page token expired.  Please try again." );            
			$this->Main();
 
			return true;
		}
		
		// INPUT VALIDATIONS
		$validationError = false; // To track if any validation fails
		$validationErrorMessage = []; // Array to store error messages

		// Fetch field values
		$valueDevice2 = $_POST['device_2'] ?? '';
		$valueBrief = trim($_POST['brief']) ?? '';
		$valueReported = trim($_POST['reported']) ?? '';
		$valueDetail = trim($_POST['detail']) ?? '';
		$valueStatus = $_POST['status'] ?? '';
		$valueRelatedTo = trim($_POST['related_to']) ?? '';
		$valueArea = $_POST['area'] ?? '';
		$valueDate = $_POST['date'] ?? '';
		$valueTechnology = $_POST['technology'] ?? '';
		$valueBand = $_POST['band'] ?? '';
		$valueCarrier = $_POST['carrier'] ?? '';
		$valueBrandsSelect = $_POST['brands_select'] ?? '';
		$valueComments = trim($_POST['comments']) ?? '';
		
		//Device2
		if (!$valueDevice2) {
			$validationError = true;
			$validationErrorMessage[] = "Affected Devices is required.";
		}
		else{
			if (!is_array($valueDevice2)) {
				$validationError = true;
				$validationErrorMessage[] = "Invalid selection for Affected Devices.  Please select from the Device List.";
			}
			else {
				foreach($valueDevice2 AS $_val) {
					if (! is_int((int)$_val)) {
						$validationError = true;
						$validationErrorMessage[] = "Invalid selection for Affected Devices.  Please select from the Device List.";
						break;
					}
				}
			}			
		}		
		
		//Brief
		if (!$valueBrief) {
			$validationError = true;
			$validationErrorMessage[] = "Brief is required.";
		}
		elseif (preg_match('/<script.*?>/i', $valueBrief)) {
			$validationError = true;
			$validationErrorMessage[] = "Brief cannot contain script tags.";
		}
		
		//Reported
		if (!$valueReported) {
			$validationError = true;
			$validationErrorMessage[] = "Reporter Name is required.";
		}
		elseif (preg_match('/<script.*?>/i', $valueReported)) {
			$validationError = true;
			$validationErrorMessage[] = "Reporter Name cannot contain script tags.";
		}
		
		//Detail
		if (!$valueDetail) {
			$validationError = true;
			$validationErrorMessage[] = "Detailed Description is required.";
		}
		elseif (preg_match('/<script.*?>/i', $valueDetail)) {
			$validationError = true;
			$validationErrorMessage[] = "Detailed Description cannot contain script tags.";
		}
		
		//Status
		if (!$valueStatus) {
			$validationError = true;
			$validationErrorMessage[] = "Current Status is required.";
		}
		elseif (!preg_match('/^\d+$/', $valueStatus)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid Current Status selection.  Please select from the drop down list.";
		}
		
		// Related to - Accepted values: ['UNDETERMINED', 'BOTH', 'DEVICE', 'NETWORK']
		$allowedVal	= ['UNDETERMINED', 'BOTH', 'DEVICE', 'NETWORK'];
		if (!$valueRelatedTo) {
			$validationError = true;
			$validationErrorMessage[] = "Related To is required.";
		}
		elseif (!in_array($valueRelatedTo, $allowedVal, true)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid selection for Related To field.  Please select from the drop down list.";
		}
		
		//Area
		if (!$valueArea) {
			$validationError = true;
			$validationErrorMessage[] = "Functional Area is required.";
		}
		elseif (!preg_match('/^\d+$/', $valueArea)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid Functional Area selection.  Please select from the drop down list.";
		}
		
        //Date - yyyy-mm-dd
		if (!$valueDate) {
			$validationError = true;
            $validationErrorMessage[] = "Date Found is required.";
        }
        elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $valueDate)) {
			$validationError = true;
            $validationErrorMessage[] = "Date must be in the format yyyy-mm-dd.";
		}
		
		//Technology
		if (!$valueTechnology) {
			$validationError = true;
			$validationErrorMessage[] = "Technology is required.";
		}
		elseif (!preg_match('/^\d+$/', $valueTechnology)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid Technology selection.  Please select from the drop down list.";
		}
		
		//Band
		if (!$valueBand) {
			$validationError = true;
			$validationErrorMessage[] = "Band is required.";
		}
		elseif (!preg_match('/^\d+$/', $valueBand)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid Band selection.  Please select from the drop down list.";
		}
		
		//Carrier
		if (!$valueCarrier) {
			$validationError = true;
			$validationErrorMessage[] = "Carrier is required.";
		}
		elseif (!preg_match('/^\d+$/', $valueCarrier)) {
			$validationError = true;
			$validationErrorMessage[] = "Invalid Carrier selection.  Please select from the drop down list.";
		}
		
		//Brands
		if ($valueBrandsSelect) {
			if (!is_array($valueBrandsSelect)) {
				$validationError = true;
				$validationErrorMessage[] = "Invalid Brands selection.  Please select from the list.";
			}
			else {
				foreach($valueBrandsSelect AS $_val) {
					if (! is_int((int)$_val)) {
						$validationError = true;
						$validationErrorMessage[] = "Invalid Brands selection.  Please select from the list.";
						break;
					}
				}
			}
		}
		
		//comments
		if ($valueComments && preg_match('/<script.*?>/i', $valueComments)) {
			$validationError = true;
			$validationErrorMessage[] = "Comments cannot contain script tags.";
		}
		
		// If any validation failed
		if ($validationError) {
			$errorListHtml = array_map(function ($error) {
				return "<li>" . htmlspecialchars($error) . "</li>";
			}, $validationErrorMessage);
			$Session->AssignMessage("<p>Invalid Parameters.  Please try again.</p> <ul>" . implode("", $errorListHtml) ."</ul>");
					
			#Return
			html_send_header( http_get_link('add') );    
			return true;
		}
			
        #
        $message = '';
        $success = true;
        $return = _PAGE_MAIN;
        $sql_limit = 1;
        $sql_where = '';
        $ctrl_pass = false;
        $_preferences = '';
        $http_qry_str = array( 
            _HTTP_QUERY_VAR_PAGE=>(int)http_get_var(_HTTP_QUERY_VAR_PAGE),
            _HTTP_QUERY_VAR_ORDER=>(string)http_get_var(_HTTP_QUERY_VAR_ORDER),
            _HTTP_QUERY_VAR_SEARCHBOX=>(string)http_get_var(_HTTP_QUERY_VAR_SEARCHBOX)
        );
        #Transform necessary data
        #Data array
        $validate = array(
            array('s','brief',string_get_word('Type the brief comment')),
            array('s','detail',string_get_word('Type the detailed description')),
            array('s','reported',string_get_word('Type your full name in the "Reporter Name" field')),
            array('d','date',string_get_word('Type a valid Date. e.g. dd/mm/YYYY')),
        );
        #Validate http post data
        if ( !http_validate_data( $validate ) ){
            $message = $Session->GetMessage();
            $return = _PAGE_FORM;
            $success = false;
        }
        #
        if( $success ){            
            $vars['projects'] = implode( "|" ,$vars['device_2']);
            #Create keywords
            $_keywords = array(
                (string)$vars['brief'],
                (string)$vars['reported_by'],
            );
            // Find vendor and device information
            $projectIds = explode('|', $vars['projects']);
            $placeholders = implode(',', array_fill(0, count($projectIds), '?'));
            
            $sqlSELECT = "
                SELECT p.name, p.model, v.vendor_name
                FROM projects AS p
                LEFT JOIN vendors AS v USING ( vendor_id )
                WHERE p.project_id IN ($placeholders)
            ";
            
            $sqlParams = $projectIds;
            $sqlParamsType = str_repeat('i', count($projectIds));
            
            $result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
            $rows = $result->findAll();
            
            $_info = ['devices' => [], 'vendors' => [], 'devices_long' => []];
            $_devices_long = '';
            
            foreach($rows as $data) {
                $_info['devices'][] = trim($data['model']);
                $_info['vendors'][] = trim($data['vendor_name']);
                $_info['devices_long'][] = (trim($data['name'])==trim($data['model'])?trim($data['name']):trim($data['name']).' '.trim($data['model']));
                $_devices_long .= ' '.(trim($data['name'])==trim($data['model'])?trim($data['name']):trim($data['name']).' '.trim($data['model'])). ',' ;
                
                #
                $_keywords[] = trim($data['model']);
                $_keywords[] = trim($data['vendor_name']);        
            }                    
            $_devices_long = preg_replace('/,$/','',$_devices_long) ;
                        
            #
            $_info['vendors'] = array_unique($_info['vendors']);
            $_keywords = array_unique($_keywords);
            #
            $_info = json_encode($_info);
            if (is_array($vars['brands_select'])){
                $brands = array_sum($vars['brands_select']);
            }
            else {
                $brands = 0;
            }
            
            $sqlINSERT = "
                INSERT INTO issues (
                    `brief`, `detail`, `comments`, `created_on`, `projects`, `discovered_date`,
                    `reported_by`, `area_id`, `technology_id`, `band_id`, `carrier_id`, `priority`,
                    `activities`, `status_id`, `user_id`, `devices`, `info_text`, `status_2`,
                    `related_to`, `keywords`, `brands`
                ) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";
            
            $sqlParams = [
                $vars['brief'],
                string_nl2br($vars['detail']),
                string_nl2br($vars['comments']),
                time(),
                array_sum(explode('|', $vars['projects'])),
                date_to_mysql($vars['date']),
                $vars['reported'],
                (int)$vars['area'],
                (int)$vars['technology'],
                (int)$vars['band'],
                (int)$vars['carrier'],
                3,
                '',
                (int)$vars['status'],
                (int)$_SESSION['user_id'],
                $vars['projects'],
                $_info,
                (int)$vars['status_2'],
                (string)$vars['related_to'],
                app_create_keywords($_keywords),
                $brands
            ];
            
            $sqlParamsType = "ssssissiiiiisiississs";
            
            $DB_SECURE->query($sqlINSERT, $sqlParams, $sqlParamsType);
            
            #Send email notification (only when saving new user)
            if( config_load('mail_enabled') && $this->action==_HTTP_QUERY_ACT_SAVE ){
                $to = array( config_load('admin_email') );
                #Add system configured user emails if delivery flag is on
                $new_issue_recipients = explode(";",config_load('new_issue_recipients'));
                if (!empty($new_issue_recipients)) {
                    $to = array_merge($to,$new_issue_recipients);
                }
                
                $from = array(
                    'mail' => config_load('mail_from'),
                    'name' => config_load('site_application_name'),
                );                
                $keys = array( '%devices%','%reporter%','%brief%','%detail%','%site_url%','%site_name%' );
                $values = array( trim( $_devices_long ),http_get_var('reported'),http_get_var('brief'),http_get_var('detail'),http_site_url(false,true).http_site_url_module(_MODULE_LOGIN,_HTTP_QUERY_ACT_MAIN),config_load( 'site_application_name' ) );
                $body = str_replace( $keys,$values,file_load_email_template( 'issues_added',LANG_CODE ) );                         
                #Store in database, to be picked up and sent by postlaunch_mailer.php
                $sql_ary = array(
                    'mail_from'     => implode(';',$from),
                    'mail_to'       => implode(';',$to),
                    'mail_subject'=> string_get_word( 'PLIT :: New Issue has been added to the Database' ),
                    'mail_body'     => $body,
                    'mail_date'     => time(),
                    'mail_sent'     => 0
                );
					
                $build_insert_result = $DB_old->sql_build_array_secure("INSERT", "mails", $sql_ary);
					
				//replace mail_from and mail_to to prevent delimiter wipe out during sanitization
				$build_insert_result['queryParams'][0] = implode(';',$from);
				$build_insert_result['queryParams'][1] = implode(';',$to);
					
				//replace newline with linebreak
				$build_insert_result['queryParams'][3] = nl2br($build_insert_result['queryParams'][3]);

                $DB_SECURE->query($build_insert_result['query'], $build_insert_result['queryParams'], $build_insert_result['queryParamsType']);
					
				#run postlaunch_mailer.php script to push out emails 
                $url = 'http://127.0.0.1:8080/postlaunch/mailer/postlaunch_mailer.php';
					 
				// Initialize a CURL session.
				$newCurl = curl_init();
					 
				//grab URL and pass it to the variable.
				curl_setopt($newCurl, CURLOPT_URL, $url);

				// Return Page contents.
				curl_setopt($newCurl, CURLOPT_RETURNTRANSFER, true);
					 
				$output = curl_exec($newCurl);
            }
            $message = string_get_word('Thanks for submitting your issue. It will appear in the dashboard shortly.');
        }
        #
        $Session->AssignMessage( $message );            
        #Return info
        if( $return == _PAGE_FORM )
            $this->Main();
        else
            html_send_header( http_get_link('add') );    
        return true;
	}
}
?>