<?php
/**
* @version $Id: class.index.php 38 2014-04-29 20:21:05Z x109829 $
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
/**
* Class definition
* @package AppName
* @subpackage	Modules
*/
class Index{
	/**
	 * Constructor
	 * @return void
	 */
	function __construct(){
		global $preferences;
		// Set class vars
		$this->module = http_get_var('module'); 
		$this->action = http_get_var('do');
		// Load dictionaries to use
		$this->lang = file_load_dictionary( array('index'),$preferences['language'] );
		// Get the action to execute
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
        global $Session,$DB_SECURE,$hiddens,$message;
        global $issues,$brands,$selectedTab;
        global $user;

        $_search_query = trim( http_get_var( _HTTP_QUERY_VAR_SEARCHBOX ) ) ?? null;
        $selectedTab = http_get_var('selectedTab') ?? null;
        // Validation
		try {
			$validateData = [
                'search' => $_search_query,
                'selectedTab' => $selectedTab
            ];


			$validationRules = [
				[
					'id' => 'search',
					'fieldName' => 'Search Field',
					'rules' => ['no_script'],
					'errorMessage' => "Script tags not allowed"
				],
				[
					'id' => 'selectedTab',
					'fieldName' => 'Selected Tab',
					'rules' => ['/^#?tabs-(open|monitor|closed)$/'],
					'errorMessage' => "Invalid tab selected."
				]
			];
		
			$validator = new Validator();
			$isValid = $validator->validate($validateData, $validationRules);
		
			if (!$isValid) {
                $message = $validator->getErrorHtml();
                $Session->SetMessage($message);
                html_send_header('/postlaunch/dashboard/index.php');
                return true;
			}
		} catch (Exception $e) {
			$Session->SetMessage('Internal Server Error');
            html_send_header('/postlaunch/dashboard/index.php');
            return true;
		}

        $brands = getBrands();
        #Hiddens for template
        $hiddens = array(
            _HTTP_QUERY_VAR_MODULE    => '_MODULE_PUBLIC_SEARCH',
            _HTTP_QUERY_VAR_SEARCHBOX        => (string)urlencode(http_get_var(_HTTP_QUERY_VAR_SEARCHBOX))
        );

        #Getting users information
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
        
            
        $search_box = sql_quick_search( http_get_var(_HTTP_QUERY_VAR_SEARCHBOX),array( ),' ' );
        if( $_search_query != '' ){
            $_search_query = local_clean_search_query($_search_query);
            #Get results from search query            
            $sqlSELECT = "
                SELECT i.*,MATCH(keywords) 
                    AGAINST(? IN BOOLEAN MODE) AS relevance, DATE_FORMAT(i.discovered_date, '%d/%m/%Y') as discovered_formated_date, a.name as area_name,
                    DATE_FORMAT(i.date_closed, '%d/%m/%Y') as closed_formated_date
                FROM issues as i
                    LEFT JOIN functional_areas as a USING ( area_id )
                WHERE MATCH(keywords) AGAINST(? IN BOOLEAN MODE)
                    AND status_2<>4 and status_2<>0 and deleted=0
                ORDER BY relevance DESC, issue_id DESC
            ";
            $sqlParams = [
                $_search_query,
                $_search_query
            ];
            $sqlParamsType = "ss";
        }else{
            #
            $sqlSELECT = "
                SELECT i.*, DATE_FORMAT(i.discovered_date, '%d/%m/%Y') as discovered_formated_date, a.name as area_name,
                DATE_FORMAT(i.date_closed, '%d/%m/%Y') as closed_formated_date
                FROM issues as i
                    LEFT JOIN functional_areas as a USING ( area_id )
                WHERE status_2<>4 and status_2<>0 and deleted=0
                ORDER BY issue_id DESC
            ";
            $sqlParams = [];
            $sqlParamsType = "";
        }
        
        $result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
        $rows = $result->findAll();
        
        #
        foreach ($rows as $data) {            
            $_temp = json_decode( $data['info_text'],true );

            if (is_array($_temp['vendors'])) {
                $_temp['vendors'] = array_unique( $_temp['vendors'] );
            }
            $data['info_text'] = json_encode($_temp);
            #
            $issues[ $data['issue_id'] ] = $data;
        }

                    
        #Set message
        $message = $Session->GetMessage();        
        #Title
        $Session->title = html_set_title( 'Dashboard','prefix' );
        #Load module template
        template_load( 'index' );
        system_garbage_collection();
        return true;        
	}
}
function local_clean_search_query( $_query ){	
	$_query = string_unclean_value($_query);
	//$_query = mysql_real_escape_string($_query);
	return $_query;
}
?>