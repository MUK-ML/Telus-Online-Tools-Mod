<?php
  include("configuration.php"); 
	require_once("database/database.php");
	
	//start session
	Start_Session();

	//check if session is active
	CheckSession();
	
	include_once("storage.php");
	ini_set('max_execution_time', 1800);

	require '/var/www/html/vendor/autoload.php';
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
	use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
	use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
	use PhpOffice\PhpSpreadsheet\Style\Fill;
	use PhpOffice\PhpSpreadsheet\Style\Alignment;
	use PhpOffice\PhpSpreadsheet\Style\Border;
	use PhpOffice\PhpSpreadsheet\Style\Color;
	use PhpOffice\PhpSpreadsheet\Style\Conditional;
	use PhpOffice\PhpSpreadsheet\Style\Protection;
	use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
	
	//connect to DB
	$con = mysqli_connect($server, $DBusername, $DBpassword, $DBname, $DBPort);
  $DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

	//brand array
	$sqlSELECT = "SELECT * FROM {$brand_table}";

	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();

	$brandArrName = [];
	foreach ($rows as $row) {
    $brandArrName[(int)$row['brand_id']] = $row['display_name'];
	}

	//Device Category array
	$sqlSELECT = "
		SELECT *
		FROM {$category_table}";

	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();

	$catArrName = [];
	foreach($rows as $row) {
		$catArrName[$row['device_category_id']] = $row['display_name'];
	}

  $enable_keep_alive = false;
  function send_keep_alive($force = false) {
    global $enable_keep_alive;
    if (!$enable_keep_alive) {
      return;
    }

    static $last_sent_at = 0;
    $now = time();
    if (!$force && ($now - $last_sent_at) < 5) {
      return;
    }

    $last_sent_at = $now;
    set_time_limit(1800);
    echo str_repeat(' ', 1024);
    if (function_exists('ob_flush')) {
      @ob_flush();
    }
    @flush();
  }

	//function to output requirement under specific header id
	$indentLvl = 0;
	function get_requirement ($headerID,$tcgSub,$tcgSubName,$bullet_parent_id) {
		global $rms_req_table;
		global $rms_req_level_table;
		global $rms_issue_level_table;
		global $category_table;
		global $brand_table;
		global $rms_version_table;
		global $rms_external_requirement_table;
		global $testAreaName;
		global $rms_diagram_table;
		global $user_table;
		global $nextRowNum;
		global $sheet2;
		global $brandArrName;
		global $catArrName;
		global $cat_id;
		global $brand_id;
		global $diagram_used;
		global $indentLvl;
		global $con;
		global $DB_SECURE;
	
		if($indentLvl > 0){
			//look for other version of the parent's req_id
			$sqlSELECT = "
				SELECT 
					subject_ref_id, 
					subject_id 
				FROM {$rms_req_table} 
				WHERE req_id = ?";
			$sqlParams = [(int)$bullet_parent_id];
			$sqlParamsType = "i";
			
			$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$rowTemp = $resultTemp->findOne();
			
			$sqlSELECT = "
				SELECT 
					req_id 
				FROM {$rms_req_table} 
				WHERE subject_id = ? 
				AND subject_ref_id = ?";
			$sqlParams = [
				(int)$rowTemp['subject_id'],
				(int)$rowTemp['subject_ref_id']
			];
			$sqlParamsType = "ii";
			
			$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$rows = $resultTemp->findAll();
			
			$allParentID = " (";
			foreach($rows as $rowTemp){
				$allParentID .= " req.bullet_parent_id = ? OR "; 
				$parentIds[] = (int)$rowTemp['req_id'];
			}
			$allParentID = substr($allParentID, 0, -3) . ") ";
		}
				
		$startRow = $nextRowNum;
		//look for requirements under this header
		$sqlSELECT = "
			SELECT 
				req.*, 
				reqLvl.display_name AS reqLevelName, 
				user.display_name AS modifier_name 
			FROM {$rms_req_table} AS req
			LEFT JOIN {$user_table} AS user ON user.user_id = req.modified_by
			LEFT JOIN {$rms_req_level_table} AS reqLvl ON reqLvl.req_level_id = req.req_level
			WHERE req.subject_id = ?";
		
		$sqlParams = [(int)$tcgSub];
		$sqlParamsType = "i";
		
		if($indentLvl == 0){
			$sqlSELECT .= " AND req.header_id = ? AND req.bullet_parent_id = ?";
			$sqlParams[] = (int)$headerID;
			$sqlParams[] = (int)$bullet_parent_id;
			$sqlParamsType .= "ii";
		} else {
			$sqlSELECT .= " AND " . $allParentID;
			$sqlParams = array_merge($sqlParams, $parentIds);
			$sqlParamsType .= str_repeat("i", count($parentIds));
		}
		
		$sqlSELECT .= " 
			AND req.exclude_from_spec <> 1
			AND req.brands LIKE ?
			AND req.device_category LIKE ?";
		
		$sqlParams[] = "%::" . $brand_id . "::%";
		$sqlParams[] = "%::" . $cat_id . "::%";
		$sqlParamsType .= "ss";
		
		if($_POST['ver_id'] > 0){
			$sqlSELECT .= " AND req.version LIKE ?";
			$sqlParams[] = "%," . $_POST['ver_id'] . ",%";
			$sqlParamsType .= "s";
		}
		
		$sqlSELECT .= " ORDER BY bullet_index, req.subject_ref_id, req_version DESC";
		
		$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$rows2 = $result2->findAll();
		$req_count = $result2->getAffectedRows();
		$prevSubRefID = '';
		$prevReqID = '';
		if ($req_count > 0) {		
			$bullet_order_count = 0;
			foreach($rows2 as $row2){
        send_keep_alive();
				//store used diagrams
				if ($row2['diagram'] != '::' AND $row2['diagram'] != '') {
					$diagram_used = $diagram_used. $row2['diagram'];
				}
				//ID
				$sheet2->setCellValue('A'. $nextRowNum, $tcgSubName.'-'.$row2['subject_ref_id']);
				//Specification
				if ($indentLvl > 0) {
					$sheet2->getStyle('B'. $nextRowNum)->getAlignment()->setIndent($indentLvl);
					if ($row2['format_id']==3) {
						$bullet_order_count++;
						$bulletPrint = $bullet_order_count.") ";
					} else {
						$bulletPrint = $str = html_entity_decode('&bull;',ENT_QUOTES,'UTF-8')." ";
					}
				} else{
					$bulletPrint = '';
				}
				//change all <BR> to nl
				$requirement_specification = preg_replace('#<br\s*/?>#i', "\n", $row2['requirement_description']);
        //change all htmlentities back to applicable characters
        $requirement_specification = html_entity_decode($requirement_specification);

        $sheet2->setCellValue('B'. $nextRowNum, $bulletPrint.$requirement_specification);
        //Requirement Level
        $sheet2->setCellValue('C'. $nextRowNum, $row2['reqLevelName']);
        //Comply
        $objValidation = $sheet2->getCell('D'.$nextRowNum)->getDataValidation();
        $objValidation->setType(DataValidation::TYPE_LIST);
        $objValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $objValidation->setAllowBlank(true);
        $objValidation->setShowInputMessage(false);
        $objValidation->setShowErrorMessage(true);
        $objValidation->setShowDropDown(true);
        $objValidation->setErrorTitle('Invalid Choice');
        $objValidation->setError('Please chose a value from the dropdown list.');
        $objValidation->setFormula1('"Yes,No,Investigating"');
        //Dev
        $objValidation = $sheet2->getCell('E'.$nextRowNum)->getDataValidation();
        $objValidation->setType(DataValidation::TYPE_LIST);
        $objValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $objValidation->setAllowBlank(true);
        $objValidation->setShowInputMessage(false);
        $objValidation->setShowErrorMessage(true);
        $objValidation->setShowDropDown(true);
        $objValidation->setErrorTitle('Invalid Choice');
        $objValidation->setError('Please chose a value from the dropdown list.');
        $objValidation->setFormula1('"1w,2w,3w,1M,2M,3M,4M,5M,6M"');
        //TELUS Approve
        $objValidation = $sheet2->getCell('H'.$nextRowNum)->getDataValidation();
        $objValidation->setType(DataValidation::TYPE_LIST);
        $objValidation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $objValidation->setAllowBlank(true);
        $objValidation->setShowInputMessage(false);
        $objValidation->setShowErrorMessage(true);
        $objValidation->setShowDropDown(true);
        $objValidation->setErrorTitle('Invalid Choice');
        $objValidation->setError('Please chose a value from the dropdown list.');
        // $objValidation->setFormula1("'CM Main'!C32:C34");
        $objValidation->setFormula1('"Yes,No,Investigating"');

        //Status
        $sheet2->setCellValue('J'. $nextRowNum, '=IF(OR(EXACT(D'. $nextRowNum .',"Yes"),EXACT(H'.$nextRowNum .',"Yes"),EXACT(C'.
        $nextRowNum .',"I"))," ","OPEN")');

        //Brands
        $inBrands = '';
        foreach($brandArrName AS $i => $displayName) {
          if (strpos($row2['brands'],'::'.$i.'::') !== false) {
            $inBrands = $inBrands.$displayName.", ";
          }
        }
        if ($inBrands != '') {
          $inBrands = substr($inBrands,0,-2);
        }
        $sheet2->setCellValue('K'. $nextRowNum, $inBrands);

        //Device Category
        $inCat = '';
        foreach($catArrName AS $i => $displayName) {
          if (strpos($row2['device_category'],'::'.$i.'::') !== false) {
            $inCat = $inCat.$displayName.", ";
          }
        }
        if ($inCat != '') {
          $inCat = substr($inCat,0,-2);
        }
        $sheet2->setCellValue('L'. $nextRowNum, $inCat);

        //N row = M / Yes
        $sheet2->setCellValue('N'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"M"),EXACT(D'.$nextRowNum .',"Yes")),1,0)');
        //O row = M / No
        $sheet2->setCellValue('O'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"M"),EXACT(D'.$nextRowNum .',"No")),1,0)');
        //P row = M / Investigating
        $sheet2->setCellValue('P'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"M"),EXACT(D'.$nextRowNum
        .',"Investigating")),1,0)');
        //Q row = M / N/A
        $sheet2->setCellValue('Q'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"M"),EXACT(D'.$nextRowNum .',"N/A")),1,0)');
        //R row = M / Incomplete
        $sheet2->setCellValue('R'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"M"),EXACT(D'.$nextRowNum .',"")),1,0)');

        //S row = HD / Yes
        $sheet2->setCellValue('S'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"HD"),EXACT(D'.$nextRowNum .',"Yes")),1,0)');
        //T row = HD / No
        $sheet2->setCellValue('T'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"HD"),EXACT(D'.$nextRowNum .',"No")),1,0)');
        //U row = HD / Investigating
        $sheet2->setCellValue('U'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"HD"),EXACT(D'.$nextRowNum
        .',"Investigating")),1,0)');
        //V row = HD / N/A
        $sheet2->setCellValue('V'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"HD"),EXACT(D'.$nextRowNum .',"N/A")),1,0)');
        //W row = HD / Incomplete
        $sheet2->setCellValue('W'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"HD"),EXACT(D'.$nextRowNum .',"")),1,0)');

        //X row = O / Yes
        $sheet2->setCellValue('X'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"O"),EXACT(D'.$nextRowNum .',"Yes")),1,0)');
        //Y row = O / No
        $sheet2->setCellValue('Y'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"O"),EXACT(D'.$nextRowNum .',"No")),1,0)');
        //Z row = O / Investigating
        $sheet2->setCellValue('Z'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"O"),EXACT(D'.$nextRowNum
        .',"Investigating")),1,0)');
        //AA row = O / N/A
        $sheet2->setCellValue('AA'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"O"),EXACT(D'.$nextRowNum .',"N/A")),1,0)');
        //AB row = O / Incomplete
        $sheet2->setCellValue('AB'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"O"),EXACT(D'.$nextRowNum .',"")),1,0)');

        //AC row = I / Yes
        $sheet2->setCellValue('AC'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"I"),EXACT(D'.$nextRowNum .',"Yes")),1,0)');
        //AD row = I / No
        $sheet2->setCellValue('AD'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"I"),EXACT(D'.$nextRowNum .',"No")),1,0)');
        //AE row = I / Investigating
        $sheet2->setCellValue('AE'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"I"),EXACT(D'.$nextRowNum
        .',"Investigating")),1,0)');
        //AF row = I / N/A
        $sheet2->setCellValue('AF'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"I"),EXACT(D'.$nextRowNum .',"N/A")),1,0)');
        //AG row = I / Incomplete
        $sheet2->setCellValue('AG'. $nextRowNum,'=IF(AND(EXACT(C'. $nextRowNum .',"I"),EXACT(D'.$nextRowNum .',"")),1,0)');

        $nextRowNum++;
        $indentLvl++;
        get_requirement($headerID,$tcgSub,$tcgSubName,$row2['req_id']);
        $indentLvl--;
      }
    }
    //change to smaller font size than default
    $sheet2->getStyle('A'.$startRow.':L'.$nextRowNum)->getFont()->setSize(8);
  }

//function check header active or not
  function check_header_active($header_id) {
    global $rms_req_table;
    global $rms_req_header_table;
    global $cat_id;
    global $brand_id;
    global $con;
    global $DB_SECURE;

    $sqlSELECT = "
      SELECT 
        req_id 
      FROM {$rms_req_table} 
      WHERE header_id = ? 
      AND brands LIKE ? 
      AND device_category LIKE ? 
      AND exclude_from_cm <> 1 
      AND format_id = 1
      AND version LIKE ?";

    $sqlParams = [
      (int)$header_id,
      '%::' . $brand_id . '::%',
      '%::' . $cat_id . '::%',
      '%,' . $_POST['ver_id'] . ',%'
    ];
    $sqlParamsType = "isss";

    $resultReqCheck = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
    $countReqCheck = $resultReqCheck->getAffectedRows();

    if ($countReqCheck > 0) {
      return true;
    } else {
      //check if there are any headers under this header
      $sqlSELECT = "
        SELECT 
          header_id 
        FROM {$rms_req_header_table} 
        WHERE parent_id = ?";

      $sqlParams = [(int)$header_id];
      $sqlParamsType = "i";

      $resultHeaderCheck = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
      $countHeaderCheck = $resultHeaderCheck->getAffectedRows();

      if ($countHeaderCheck > 0) {
        $rows = $resultHeaderCheck->findAll();
        foreach($rows as $row) {
          $activeHeader = check_header_active($row['header_id']);
          if($activeHeader) {
            return true;
          }
        }
      } else {
        return false;
      }
      return false;
    }
  }

  //function to get header levels
  function get_subject_req_n_header($tcgSub, $tcgSubName, $parentID, $id_prefix, $currentHeader) {
    global $rms_verion_table;
    global $rms_req_table;
    global $rms_req_header_table;
    global $rms_req_level_table;
    global $brand_table;
    global $category_table;
    global $rms_multibrand_table;
    global $rms_issue_level_table;
    global $nextRowNum;
    global $sheet2;
    global $con;
    global $DB_SECURE;

    //if outputType=1, output requirements that are not under any header
    if ($parentID == 0 AND $currentHeader != -1) {
      get_requirement(0, $tcgSub,$tcgSubName, 0);
    }

    $sqlSELECT = "
      SELECT 
        * 
      FROM {$rms_req_header_table}
      WHERE subject_id = ? 
      AND parent_id = ?
      ORDER BY header_index";
    
    $sqlParams = [
      (int)$tcgSub,
      (int)$parentID
    ];
    $sqlParamsType = "ii";
    
    $result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
    $rows = $result->findAll();
    $count = $result->getAffectedRows();
    $header_counter = 1;

    if ($currentHeader == -1) {
      //output header
      $sheet2->setCellValue('B'. $nextRowNum, "Referecnes");

      //format header size
      if ($parentID==0) {
      $sheet2->getStyle('B'. $nextRowNum)->getFont()->setSize(16);
      $sheet2->getStyle('B'. $nextRowNum)->getFont()->setBold(true);
      } else {
      $sheet2->getStyle('B'. $nextRowNum)->getFont()->setSize(14);
      $sheet2->getStyle('B'. $nextRowNum)->getFont()->setBold(true);
      }
      $nextRowNum++;

      //look for requirements under this header
      get_requirement($currentHeader, $tcgSub, $tcgSubName, 0);
    } elseif ($count > 0) {
      foreach($rows as $row){
        send_keep_alive();
        //check if there are any requirements under this header, if not, then dont display
        $headerActive = check_header_active($row['header_id']);

        //if no req under this header, check if there are other headers under this header
        if ($headerActive) {
          //display header ID (auto increment) [section_id] - [header text]
          $header_id = $id_prefix.$header_counter;
          //display header text
          $header = $row['header_name'];

          //output header
          $sheet2->setCellValue('B'. $nextRowNum, $header_id." - ".$header);

          //format header size
          if ($parentID==0) {
            $sheet2->getStyle('B'. $nextRowNum)->getFont()->setSize(16);
            $sheet2->getStyle('B'. $nextRowNum)->getFont()->setBold(true);
          } else {
            $sheet2->getStyle('B'. $nextRowNum)->getFont()->setSize(14);
            $sheet2->getStyle('B'. $nextRowNum)->getFont()->setBold(true);
          }
          $nextRowNum++;

          //look for requirements under this header
          get_requirement($row['header_id'],$tcgSub,$tcgSubName,0);

          /************************************************/
          //check if child exist
          $sqlSELECT = "
            SELECT 
              * 
            FROM {$rms_req_header_table}
            WHERE subject_id = ? 
            AND parent_id = ?";

          $sqlParams = [
            (int)$tcgSub,
            (int)$row['header_id']
          ];
          $sqlParamsType = "ii";

          $result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
          $child_count = $result2->getAffectedRows();

          //if child exist, loop get_subject_header to get children
          if ($child_count > 0) {
            $new_id_prefix = $id_prefix.$header_counter.".";
            send_keep_alive();
            get_subject_req_n_header($tcgSub,$tcgSubName,$row['header_id'],$new_id_prefix,$currentHeader);
          }
          $header_counter++;
        }
      }
    }
  }

  // Array of filename for zip
  $objectList = [];

  //if check=0 show button.
  if ($_POST['check'] == 999) {
    // DOWNLOAD FILE FROM GCP AND THEM REMOVE IT FROM THE BUCKET
    $gcpStorage = new Storage();
    // Downloads files from GCP and creates a Zip
    $gcpStorage->getExcelPdfObjectData($_POST['filename_excel'], 'excel');
  } elseif ($_POST['check'] == 998) { //998 = zip
    $dataObject = json_decode($_POST['filename_excel'], true);
    $gcpStorage = new Storage();
    $objectList = explode("@@", $dataObject['fileNames']);
    // Downloads files from GCP and creates a Zip
    $gcpStorage->downloadFolderAsZip($objectList, $dataObject['folderName']);
  } else {
	$enable_keep_alive = true;
	header('X-Accel-Buffering: no');
	header('Cache-Control: no-cache, no-store, must-revalidate');
	send_keep_alive(true);

    //get Version Name
    $sqlSELECT = "
      SELECT 
        * 
      FROM {$rms_version_table}
      WHERE ver_id = ?";

    $sqlParams = [(int)$_POST['ver_id']];
    $sqlParamsType = "i";

    $result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
    $row = $result->findOne();

    $version_name = $row['display_name'];
    $version_status = $row['status'];
    $subjectIN = substr($row['inscope_subject'],1,-1);

    //check if generating 1 cm or for all brands/category
    $brandArr = explode("::",$_POST['brand_id']);
    if ($_POST['device_category_id'] != '')
      $catArr = explode("::",$_POST['device_category_id']);
    else {
      //get all device category from database
      $sqlSELECT = "
        SELECT 
          * 
        FROM {$category_table}";

      $result = $DB_SECURE->query($sqlSELECT);
      $rows = $result->findAll();

      $catArr = array();
      foreach($rows as $row) {
        array_push($catArr, $row['device_category_id']);
      }
    }

    if (count($brandArr) > 1 ) {
      $folderName = $version_name."_cm_". $current_user_id ."/";
    } else {
      $folderName = '';
    }

  foreach( $brandArr AS $brand_id) {
    send_keep_alive();
    // For package generation, only generate CM for TELUS brand (brand_id=1)
    if($folderName != '' && $brand_id != 1) {
      continue;
    }
    //get brand name
      $sqlSELECT = "
        SELECT 
          * 
        FROM {$brand_table}
        WHERE brand_id = ?";

      $sqlParams = [(int)$brand_id];
      $sqlParamsType = "i";

      $result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
      $row = $result->findOne();

      $brand_name = $row['display_name'];

      foreach ($catArr AS $cat_id) {
        send_keep_alive();
        //get device category name
        $sqlSELECT = "
          SELECT 
            * 
          FROM {$category_table}
          WHERE device_category_id = ?";

        $sqlParams = [(int)$cat_id];
        $sqlParamsType = "i";

        $result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
        $row = $result->findOne();

        $device_category_name = $row['display_name'];

        //if generate package, then get all in-scope brands
        if (count($brandArr) == 1) {
          $subjectIN = $_POST['tcg_subject_id'];
        }
        $subjectArr = explode(",",$subjectIN);
        foreach ($subjectArr AS $subject_id) {
          send_keep_alive();
          //Get test area description and name
          $sqlSELECT = "
            SELECT 
              * 
            FROM {$rms_subject_table}
            WHERE subject_id = ?";
          
          $sqlParams = [(int)$subject_id];
          $sqlParamsType = "i";
          
          $result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
          $row = $result->findOne();

          $subject_description = $row['description'];
          $subject_name = $row['display_name'];
          $subject_introduction = $row['introduction'];
          $subject_scope = $row['scope'];

          //check if there are any requirement under this brand/category/subject for this version
          $sqlSELECT = "
            SELECT 
              req_id 
            FROM {$rms_req_table}
            WHERE brands LIKE ?
            AND device_category LIKE ?
            AND subject_id = ?
            AND version LIKE ?
            AND exclude_from_cm <> 1";

          $sqlParams = [
            '%::' . $brand_id . '::%',
            '%::' . $cat_id . '::%',
            (int)$subject_id,
            '%,' . $_POST['ver_id'] . ',%'
          ];
          $sqlParamsType = "ssis";

          $resultCheck = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
          $countCheck = $resultCheck->getAffectedRows();

          if ($countCheck > 0) {
            $diagram_used = '';

            // Create new Spreadsheet object
            $spreadsheet = new Spreadsheet();

            // Hide grid lines
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setShowGridlines(false);
            $sheet->setPrintGridlines(false);

            // Set properties
            $spreadsheet->getProperties()->setCreator("Iris Wu");
            $spreadsheet->getProperties()->setTitle("TELUS Terminal Specification Compliance Checklist");
            $spreadsheet->getProperties()->setSubject("TELUS Terminal Specification Compliance Checklist");
            $spreadsheet->getProperties()->setDescription("TELUS Terminal Specification Compliance Checklist");


            // Add some data
            $spreadsheet->setActiveSheetIndex(0);

            // Add TELUS Logo
            $objDrawing = new Drawing();
            $objDrawing->setName('TELUS logo');
            $objDrawing->setDescription('TELUS logo');
            $objDrawing->setPath('./images/telus-logo-big.jpg');
            $objDrawing->setCoordinates('B2');
            $objDrawing->setWorksheet($sheet);

            //Write text
            //Document explanation
            $sheet->setCellValue('B8', 'TELUS Terminal Specification Compliance Checklist');
            $sheet->setCellValue('B9', 'This form must be completed by the vendor after reviewing the specification document
            noted on this page.');
            $sheet->setCellValue('B10', 'The vendor must fill out the "Comply" field within the compliance matrix for each
            listed requirement.');
            $sheet->setCellValue('B11', 'If the vendor chooses the "No" or "Investigating" options in the Comply field, a
            detailed description should be provided in the " Vendor Comments" field.');

            //General Information
            $sheet->setCellValue('B13', 'General Information');
            $sheet->setCellValue('B14', 'Specification:');
            $sheet->setCellValue('B15', 'Version:');
            $sheet->setCellValue('B16', 'Vendor:');
            $sheet->setCellValue('B17', 'Project Name:');

            $sheet->setCellValue('C14', $brand_name.' Full '. $subject_description .' Requirements. ('.$device_category_name.")"
            );
            $sheet->setCellValue('C15', $version_name);

            //Compliance Tab - Legend Key
            $sheet->setCellValue('B19', 'Compliance Tab - Legend / Key');
            $sheet->setCellValue('B20', 'Heading');
            $sheet->setCellValue('C20', 'Symbols');
            $sheet->setCellValue('D20', 'Meaning');

            $sheet->setCellValue('B21', 'Lvl');
            $sheet->setCellValue('C21', 'M');
            $sheet->setCellValue('D21', 'Mandatory / SHALL / SHALL NOT');
            $sheet->setCellValue('C22', 'HD');
            $sheet->setCellValue('D22', 'Highly Desirable / SHOULD');
            $sheet->setCellValue('C23', 'O');
            $sheet->setCellValue('D23', 'Optional / MAY');
            $sheet->setCellValue('C24', 'I');
            $sheet->setCellValue('D24', 'Informational');

            $sheet->setCellValue('B25', 'Comply');
            $sheet->setCellValue('C25', 'Yes');
            $sheet->setCellValue('D25', 'Comply to requirement');
            $sheet->setCellValue('C26', 'No');
            $sheet->setCellValue('D26', 'NOT Comply. Require description');
            $sheet->setCellValue('C27', 'Investigating');
            $sheet->setCellValue('D27', 'Investigating requirement support');
            $sheet->setCellValue('C28', 'N/A');
            $sheet->setCellValue('D28', 'Requirement Not-Applicable to terminal');

            $sheet->setCellValue('B29', 'Dev');
            $sheet->setCellValue('D29', 'No development required to support requirement');
            $sheet->setCellValue('C30', '1w');
            $sheet->setCellValue('D30', 'Approximately 1 week of development required');
            $sheet->setCellValue('C31', '1M');
            $sheet->setCellValue('D31', 'Approximately 1 month of development required');

            $sheet->setCellValue('B32', 'TELUS Approved');
            $sheet->setCellValue('C32', 'Yes');
            $sheet->setCellValue('D32', "TELUS Accepts Vendor's Partial or Non-Compliance");
            $sheet->setCellValue('C33', 'No');
            $sheet->setCellValue('D33', "TELUS Does Not Accept Vendor's Partial or Non-Compliance");
            $sheet->setCellValue('C34', 'Investigating');
            $sheet->setCellValue('D34', 'TELUS or Vendor Investigating impact of Partial or Non-Compliance');

            //set font
            $spreadsheet->getDefaultStyle()->getFont()
            ->setName('Arial')
            ->setSize(10);

            //set column width
            $sheet->getColumnDimension('B')->setWidth(20);
            $sheet->getColumnDimension('C')->setWidth(15);
            $sheet->getColumnDimension('D')->setWidth(60);
            $sheet->getColumnDimension('E')->setWidth(20);
            $sheet->getColumnDimension('F')->setWidth(20);

            //Document explanation
            //header
            $sheet->getStyle('B8')->getFont()->setSize(18);
            $sheet->getStyle('B8')->getFont()->setBold(true);
            //description
            $sheet->getStyle('B9:B11')->getFont()->setSize(8);

            //General Information
            //header
            $sheet->getStyle('B13')->getFont()->setSize(12);
            $sheet->getStyle('B13')->getFont()->setBold(true);
            $sheet->mergeCells('B13:D13');
            $sheet->getStyle('B13:D13')->getFill()->setFillType(Fill::FILL_SOLID);
            $sheet->getStyle('B13:D13')->getFill()->getStartColor()->setRGB('CCCCCC');
            //info
            $sheet->mergeCells('C14:D14');
            $sheet->mergeCells('C15:D15');
            $sheet->mergeCells('C16:D16');
            $sheet->mergeCells('C17:D17');
            $sheet->getStyle('C14:C17')->getFont()->getColor()->setRGB("0000ff");
            $sheet->getStyle('C14:C17')->getFont()->setSize(8);

            //General Information
            //header
            $sheet->getStyle('B19')->getFont()->setSize(12);
            $sheet->getStyle('B19')->getFont()->setBold(true);
            $sheet->mergeCells('B19:D19');
            $sheet->getStyle('B19:D19')->getFill()->setFillType(Fill::FILL_SOLID);
            $sheet->getStyle('B19:D19')->getFill()->getStartColor()->setRGB('CCCCCC');
            //chart header row
            $sheet->getStyle('B20:D20')->getFont()->setBold(true);
            //chart info
            $sheet->getStyle('B21:D34')->getFont()->setSize(8);

            //setting border
            //set inner border for all tables
            $styleInnerBlackGridlineArray = [
              'borders' => [
                'allBorders' => [
                  'borderStyle' => Border::BORDER_THIN,
                  'color' => ['argb' => '000000'],
                ],
              ],
            ];

            //set inner grey border for all tables
            $styleInnerGridlineArray = [
              'borders' => [
                'allBorders' => [
                  'borderStyle' => Border::BORDER_THIN,
                  'color' => ['argb' => 'CCCCCC'],
                ],
              ],
            ];

            $sheet->getStyle('B14:D17')->applyFromArray($styleInnerGridlineArray);
            $sheet->getStyle('B21:D34')->applyFromArray($styleInnerGridlineArray);
            $sheet->getStyle('E2:F3')->applyFromArray($styleInnerBlackGridlineArray);

            // Set thin black border outline around column
            $styleThinBlackBorderOutline = [
              'borders' => [
                'outline' => [
                  'borderStyle' => Border::BORDER_THIN,
                  'color' => ['argb' => '000000'],
                ],
              ],
            ];

            $sheet->getStyle('B13:D17')->applyFromArray($styleThinBlackBorderOutline);
            $sheet->getStyle('B19:D34')->applyFromArray($styleThinBlackBorderOutline);
            $sheet->getStyle('B19:D34')->applyFromArray($styleThinBlackBorderOutline);
            $sheet->getStyle('B20:D20')->applyFromArray($styleThinBlackBorderOutline);
            $sheet->getStyle('B21:B24')->applyFromArray($styleThinBlackBorderOutline);
            $sheet->getStyle('C21:C24')->applyFromArray($styleThinBlackBorderOutline);
            $sheet->getStyle('D21:D24')->applyFromArray($styleThinBlackBorderOutline);
            $sheet->getStyle('B25:B28')->applyFromArray($styleThinBlackBorderOutline);
            $sheet->getStyle('C25:C28')->applyFromArray($styleThinBlackBorderOutline);
            $sheet->getStyle('D25:D28')->applyFromArray($styleThinBlackBorderOutline);
            $sheet->getStyle('B29:B31')->applyFromArray($styleThinBlackBorderOutline);
            $sheet->getStyle('C29:C31')->applyFromArray($styleThinBlackBorderOutline);
            $sheet->getStyle('D29:D31')->applyFromArray($styleThinBlackBorderOutline);
            $sheet->getStyle('B32:B34')->applyFromArray($styleThinBlackBorderOutline);
            $sheet->getStyle('C32:C34')->applyFromArray($styleThinBlackBorderOutline);
            $sheet->getStyle('D32:D34')->applyFromArray($styleThinBlackBorderOutline);

            // Rename sheet
            $sheet->setTitle('CM Main');

            //create sheet Compliance
            $spreadsheet->createSheet(1);
            $spreadsheet->getSheet(1)->setTitle('Compliance');
            $spreadsheet->setActiveSheetIndex(1);

            $sheet2 = $spreadsheet->getSheet(1);

            //hide gridlines
            $sheet2->setShowGridlines(false);
            $sheet2->setPrintGridlines(false);

            //Write header row
            $sheet2->setCellValue('A1', 'ID');
            $sheet2->setCellValue('B1', 'Specification');
            $sheet2->setCellValue('C1', 'Lvl');
            $sheet2->setCellValue('D1', 'Comply');
            $sheet2->setCellValue('E1', 'Dev');
            $sheet2->setCellValue('F1', 'Vendor Comments');
            $sheet2->setCellValue('G1', 'TELUS Comments');
            $sheet2->setCellValue('H1', 'TELUS Approved');
            $sheet2->setCellValue('I1', 'Date Closed');
            $sheet2->setCellValue('J1', 'Status');
            $sheet2->setCellValue('K1', 'In-Scope Brands');
            $sheet2->setCellValue('L1', 'In-Scope Device Categories');
            //set background color
            $sheet2->getStyle('A1:L1')->getFill()->setFillType(Fill::FILL_SOLID);
            $sheet2->getStyle('A1:L1')->getFill()->getStartColor()->setRGB('87ceeb');
            //set column width
            $sheet2->getColumnDimension('A')->setWidth(12);
            $sheet2->getColumnDimension('B')->setWidth(60);
            $sheet2->getColumnDimension('C')->setWidth(7);
            $sheet2->getColumnDimension('D')->setWidth(12);
            $sheet2->getColumnDimension('E')->setWidth(7);
            $sheet2->getColumnDimension('F')->setWidth(30);
            $sheet2->getColumnDimension('G')->setWidth(30);
            $sheet2->getColumnDimension('H')->setWidth(12);
            $sheet2->getColumnDimension('I')->setWidth(12);
            $sheet2->getColumnDimension('J')->setWidth(12);
            $sheet2->getColumnDimension('K')->setWidth(20);
            $sheet2->getColumnDimension('L')->setWidth(30);
            //center text
            $sheet2->getStyle('A1:L1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            //technical requirment big header
            $sheet2->setCellValue('B2', 'Technical Requirements');
            $sheet2->getStyle('B2')->getFont()->setSize(18);
            $sheet2->getStyle('B2')->getFont()->setBold(true);

            //output requirements
            $nextRowNum = 3;
            get_subject_req_n_header($subject_id,$subject_name,0,"",0);
            //output references
            get_subject_req_n_header($subject_id,$subject_name,0,"",-1);

            //hidden calculation
            $sheet2->setCellValue('M2', '=COUNTIF(J3:J'. ($nextRowNum-1) .',"OPEN")'); //status
            $sheet2->setCellValue('M3', '=COUNTIF(C3:C'. ($nextRowNum-1) .',"M")'); //Lvl M
            $sheet2->setCellValue('M4', '=COUNTIF(C3:C'. ($nextRowNum-1) .',"HD")'); //Lvl HD
            $sheet2->setCellValue('M5', '=COUNTIF(C3:C'. ($nextRowNum-1) .',"O")'); //Lvl O
            $sheet2->setCellValue('M6', '=COUNTIF(C3:C'. ($nextRowNum-1) .',"I")'); //LVL I
            $sheet2->setCellValue('M7', '=COUNTIF(D3:D'. ($nextRowNum-1) .',"Yes")'); //Comply Yes
            $sheet2->setCellValue('M8', '=COUNTIF(D3:D'. ($nextRowNum-1) .',"No")'); //Comply No
            $sheet2->setCellValue('M9', '=COUNTIF(D3:D'. ($nextRowNum-1) .',"Investigating")'); //Comply Investigating
            $sheet2->setCellValue('M10', '=COUNTIF(D3:D'. ($nextRowNum-1) .',"N/A")'); //Comply N/A

            //SUM Lvl M
            $sheet2->setCellValue('N'. $nextRowNum, '=SUM(N3:N'. ($nextRowNum-1) .')'); //Comply Yes
            $sheet2->setCellValue('O'. $nextRowNum, '=SUM(O3:O'. ($nextRowNum-1) .')'); //Comply No
            $sheet2->setCellValue('P'. $nextRowNum, '=SUM(P3:P'. ($nextRowNum-1) .')'); //Comply Investigating
            $sheet2->setCellValue('Q'. $nextRowNum, '=SUM(Q3:Q'. ($nextRowNum-1) .')'); //Comply N/A
            $sheet2->setCellValue('R'. $nextRowNum, '=SUM(R3:R'. ($nextRowNum-1) .')'); //Comply Incomplete

            //SUM Lvl HD
            $sheet2->setCellValue('S'. $nextRowNum, '=SUM(S3:S'. ($nextRowNum-1) .')'); //Comply Yes
            $sheet2->setCellValue('T'. $nextRowNum, '=SUM(T3:T'. ($nextRowNum-1) .')'); //Comply No
            $sheet2->setCellValue('U'. $nextRowNum, '=SUM(U3:U'. ($nextRowNum-1) .')'); //Comply Investigating
            $sheet2->setCellValue('V'. $nextRowNum, '=SUM(V3:V'. ($nextRowNum-1) .')'); //Comply N/A
            $sheet2->setCellValue('W'. $nextRowNum, '=SUM(W3:W'. ($nextRowNum-1) .')'); //Comply Incomplete

            //SUM Lvl O
            $sheet2->setCellValue('X'. $nextRowNum, '=SUM(X3:X'. ($nextRowNum-1) .')'); //Comply Yes
            $sheet2->setCellValue('Y'. $nextRowNum, '=SUM(Y3:Y'. ($nextRowNum-1) .')'); //Comply No
            $sheet2->setCellValue('Z'. $nextRowNum, '=SUM(Z3:Z'. ($nextRowNum-1) .')'); //Comply Investigating
            $sheet2->setCellValue('AA'. $nextRowNum, '=SUM(AA3:AA'. ($nextRowNum-1) .')'); //Comply N/A
            $sheet2->setCellValue('AB'. $nextRowNum, '=SUM(AB3:AB'. ($nextRowNum-1) .')'); //Comply Incomplete

            //SUM Lvl I
            $sheet2->setCellValue('AC'. $nextRowNum, '=SUM(AC3:AC'. ($nextRowNum-1) .')'); //Comply Yes
            $sheet2->setCellValue('AD'. $nextRowNum, '=SUM(AD3:AD'. ($nextRowNum-1) .')'); //Comply No
            $sheet2->setCellValue('AE'. $nextRowNum, '=SUM(AE3:AE'. ($nextRowNum-1) .')'); //Comply Investigating
            $sheet2->setCellValue('AF'. $nextRowNum, '=SUM(AF3:AF'. ($nextRowNum-1) .')'); //Comply N/A
            $sheet2->setCellValue('AG'. $nextRowNum, '=SUM(AG3:AG'. ($nextRowNum-1) .')'); //Comply Incomplete

            //wrap text
            $sheet2->getStyle('A1:L'.$nextRowNum)->getAlignment()->setWrapText(true);

            //apply black gridline to whole table
            $sheet2->getStyle('A1:L'.($nextRowNum-1))->applyFromArray($styleInnerBlackGridlineArray);

            //apply blue color to requirement ID
            $sheet2->getStyle('A3:A'.$nextRowNum)->getFont()->getColor()->setRGB("0000ff");

            //apply red color to Status
            $sheet2->getStyle('J3:J'.$nextRowNum)->getFont()->getColor()->setRGB("ff0000");
            $sheet2->getStyle('J3:J'.$nextRowNum)->getFont()->setBold(true);

            //center columns
            $sheet2->getStyle('A3:A'.$nextRowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet2->getStyle('C3:E'.$nextRowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet2->getStyle('H3:J'.$nextRowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            //status table in CM Main sheet
            //hide columns in 'Compliance' sheet
            for ($col = 'M'; $col != 'AH'; $col++) {
              $sheet2->getColumnDimension($col)->setVisible(false);
            }

            // $objPHPExcel->setActiveSheetIndex(0);
            $sheet->setCellValue('E2', 'Status');
            $sheet->setCellValue('F2', '=IF(F3=0,"CLOSED","OPEN")');
            $sheet->setCellValue('E3', 'Open Items');
            $sheet->setCellValue('F3', "='Compliance'!M2");
            $sheet->getStyle('E2:E3')->getFill()->setFillType(Fill::FILL_SOLID);
            $sheet->getStyle('E2:E3')->getFill()->getStartColor()->setRGB('CCCCCC');
            $sheet->getStyle('F2:F3'.$nextRowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('F2')->getFont()->getColor()->setRGB("ff0000");
            $sheet->getStyle('F2')->getFont()->setBold(true);
            $sheet->getStyle('F3')->getFont()->getColor()->setRGB("0000ff");

            //create sheet Compliance
            $spreadsheet->createSheet(2);
            $spreadsheet->getSheet(2)->setTitle('Summary');
            $spreadsheet->setActiveSheetIndex(2);

            $sheet3 = $spreadsheet->getSheet(2);

            //hide gridlines
            $sheet3->setShowGridlines(false);
            $sheet3->setPrintGridlines(false);

            //requirement level count
            $sheet3->setCellValue('B2', 'Requirements');
            $sheet3->setCellValue('C2', 'Number');
            $sheet3->setCellValue('D2', '%');
            $sheet3->setCellValue('B3', 'M');
            $sheet3->setCellValue('B4', 'HD');
            $sheet3->setCellValue('B5', 'O');
            $sheet3->setCellValue('B6', 'I');
            $sheet3->setCellValue('B7', 'Total');
            $sheet3->setCellValue('C3', "='Compliance'!M3");
            $sheet3->setCellValue('C4', "='Compliance'!M4");
            $sheet3->setCellValue('C5', "='Compliance'!M5");
            $sheet3->setCellValue('C6', "='Compliance'!M6");
            $sheet3->setCellValue('C7', "=SUM(C3:C6)");
            $sheet3->setCellValue('D3', "=C3/C7");
            $sheet3->setCellValue('D4', "=C4/C7");
            $sheet3->setCellValue('D5', "=C5/C7");
            $sheet3->setCellValue('D6', "=C6/C7");

            //comply count
            $sheet3->setCellValue('B9', 'Comply');
            $sheet3->setCellValue('C9', 'Number');
            $sheet3->setCellValue('D9', '%');
            $sheet3->setCellValue('F9', '%M');
            $sheet3->setCellValue('G9', '%HD');
            $sheet3->setCellValue('H9', '%O');
            $sheet3->setCellValue('I9', '%I');
            $sheet3->setCellValue('B10', 'Yes');
            $sheet3->setCellValue('B11', 'No');
            $sheet3->setCellValue('B12', 'Investigating');
            $sheet3->setCellValue('B13', 'N/A');
            $sheet3->setCellValue('B14', 'Incomplete');
            $sheet3->setCellValue('B15', 'Total Answered');
            $sheet3->setCellValue('C10', "='Compliance'!M7");
            $sheet3->setCellValue('C11', "='Compliance'!M8");
            $sheet3->setCellValue('C12', "='Compliance'!M9");
            $sheet3->setCellValue('C13', "='Compliance'!M10");
            $sheet3->setCellValue('C14', "=C7-SUM(C10:C13)-C6");
            $sheet3->setCellValue('C15', "=SUM(C10:C13)");
            $sheet3->setCellValue('D10', "=C10/C7");
            $sheet3->setCellValue('D11', "=C11/C7");
            $sheet3->setCellValue('D12', "=C12/C7");
            $sheet3->setCellValue('D13', "=C13/C7");
            $sheet3->setCellValue('D14', "=C14/C7");
            $sheet3->setCellValue('D15', "=C15/C7");

            //Lvl M
            $sheet3->setCellValue('F10', "='Compliance'!N". $nextRowNum ."/C3");
            $sheet3->setCellValue('F11', "='Compliance'!O". $nextRowNum ."/C3");
            $sheet3->setCellValue('F12', "='Compliance'!P". $nextRowNum ."/C3");
            $sheet3->setCellValue('F13', "='Compliance'!Q". $nextRowNum ."/C3");
            $sheet3->setCellValue('F14', "='Compliance'!R". $nextRowNum ."/C3");
            //Lvl HD
            $sheet3->setCellValue('G10', "='Compliance'!S". $nextRowNum ."/C4");
            $sheet3->setCellValue('G11', "='Compliance'!T". $nextRowNum ."/C4");
            $sheet3->setCellValue('G12', "='Compliance'!U". $nextRowNum ."/C4");
            $sheet3->setCellValue('G13', "='Compliance'!V". $nextRowNum ."/C4");
            $sheet3->setCellValue('G14', "='Compliance'!W". $nextRowNum ."/C4");
            //Lvl O
            $sheet3->setCellValue('H10', "='Compliance'!X". $nextRowNum ."/C5");
            $sheet3->setCellValue('H11', "='Compliance'!Y". $nextRowNum ."/C5");
            $sheet3->setCellValue('H12', "='Compliance'!Z". $nextRowNum ."/C5");
            $sheet3->setCellValue('H13', "='Compliance'!AA". $nextRowNum ."/C5");
            $sheet3->setCellValue('H14', "='Compliance'!AB". $nextRowNum ."/C5");
            //Lvl I
            $sheet3->setCellValue('I10', "='Compliance'!AC". $nextRowNum ."/C6");
            $sheet3->setCellValue('I11', "='Compliance'!AD". $nextRowNum ."/C6");
            $sheet3->setCellValue('I12', "='Compliance'!AE". $nextRowNum ."/C6");
            $sheet3->setCellValue('I13', "='Compliance'!AF". $nextRowNum ."/C6");
            $sheet3->setCellValue('I14', "='Compliance'!AG". $nextRowNum ."/C6");

            $sheet3->setCellValue('F15', "=SUM(F10:F13)");
            $sheet3->setCellValue('G15', "=SUM(G10:G13)");
            $sheet3->setCellValue('H15', "=SUM(H10:H13)");
            $sheet3->setCellValue('I15', "=SUM(I10:I13)");

            //styling
            $sheet3->getStyle('B2:D2')->getFill()->setFillType(Fill::FILL_SOLID);
            $sheet3->getStyle('B2:D2')->getFill()->getStartColor()->setRGB('CCCCCC');

            $sheet3->getStyle('B3:B7')->getFill()->setFillType(Fill::FILL_SOLID);
            $sheet3->getStyle('B3:B7')->getFill()->getStartColor()->setRGB('CCCCCC');

            $sheet3->getStyle('B9:I9')->getFill()->setFillType(Fill::FILL_SOLID);
            $sheet3->getStyle('B9:I9')->getFill()->getStartColor()->setRGB('CCCCCC');

            $sheet3->getStyle('B10:B15')->getFill()->setFillType(Fill::FILL_SOLID);
            $sheet3->getStyle('B10:B15')->getFill()->getStartColor()->setRGB('CCCCCC');

            $sheet3->getStyle('E10:E15')->getFill()->setFillType(Fill::FILL_SOLID);
            $sheet3->getStyle('E10:E15')->getFill()->getStartColor()->setRGB('CCCCCC');

            $sheet3->getStyle('B2')->getFont()->setBold(true);
            $sheet3->getStyle('B9')->getFont()->setBold(true);
            $sheet3->getStyle('F9:I9')->getFont()->setBold(true);

            $sheet3->getColumnDimension('B')->setWidth(15);

            $sheet3->getStyle('B2:D7')->applyFromArray($styleInnerBlackGridlineArray);
            $sheet3->getStyle('B9:I15')->applyFromArray($styleInnerBlackGridlineArray);

            $format_percent = [
              'numberformat' => [
                'code' => '0.00%',
              ],
            ];

            $sheet3->getStyle('D3:D7')->applyFromArray($format_percent);
            $sheet3->getStyle('D10:D15')->applyFromArray($format_percent);
            $sheet3->getStyle('F10:I15')->applyFromArray($format_percent);

            //lock CM Main
            // $objPHPExcel->setActiveSheetIndex(0);
            $sheet->getProtection()->setPassword('PHPExcel');
            $sheet->getProtection()->setSheet(true);
            $sheet->getStyle('C16:D17')->getProtection()->setLocked(Protection::PROTECTION_UNPROTECTED);

            //lock Compliance sheet
            // $objPHPExcel->setActiveSheetIndex(1);
            $sheet2->getProtection()->setPassword('PHPExcel');
            $sheet2->getProtection()->setSheet(true);
            $sheet2->getStyle('D3:I'.($nextRowNum-1))->getProtection()->setLocked(Protection::PROTECTION_UNPROTECTED);

            //lock Compliance sheet
            // $objPHPExcel->setActiveSheetIndex(2);
            $sheet3->getProtection()->setPassword('PHPExcel');
            $sheet3->getProtection()->setSheet(true);

            //insert diagram into extra tabs
            if ($diagram_used != '') {
              $sqlSELECT = "
                SELECT 
                  dia.*, 
                  sub.display_name AS subName 
                FROM {$rms_diagram_table} AS dia
                LEFT JOIN {$rms_subject_table} AS sub ON sub.subject_id = dia.subject_id
                WHERE ? LIKE CONCAT('%::', dia.diagram_id, '::%')";

              $sqlParams = [$diagram_used];
              $sqlParamsType = "s";

              $resultDia = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
              $countDia = $resultDia->getAffectedRows();
              $rowsDia = $resultDia->findAll();

              $lastSheet = 2;
              if ($countDia > 0) {
                foreach($rowsDia as $rowDia){
				  send_keep_alive();
                  //create sheet Compliance
                  $spreadsheet->createSheet(($lastSheet+1));
                  $lastSheet++;
                  $spreadsheet->getSheet($lastSheet)->setTitle($rowDia['subName']."-VA-". $rowDia['subject_ref_id']);
                  $spreadsheet->setActiveSheetIndex($lastSheet);

                  ${"sheet$lastSheet"} = $spreadsheet->getSheet($lastSheet);

                  //hide gridlines
                  ${"sheet$lastSheet"}->setShowGridlines(false);
                  ${"sheet$lastSheet"}->setPrintGridlines(false);

                  //insert info
                  //header
                  //ID
                  ${"sheet$lastSheet"}->setCellValue('B2', 'Visual Aid Information');
                  ${"sheet$lastSheet"}->mergeCells('B2:C2');
                  ${"sheet$lastSheet"}->getStyle('B2:C2')->getFont()->setBold(true);

                  ${"sheet$lastSheet"}->setCellValue('B3', 'ID:');
                  ${"sheet$lastSheet"}->setCellValue('C3', $rowDia['subName']."-VA-". $rowDia['subject_ref_id']);
                  //name
                  ${"sheet$lastSheet"}->setCellValue('B4', 'Name:');
                  ${"sheet$lastSheet"}->setCellValue('C4', $rowDia['display_name']);
                  //Description
                  ${"sheet$lastSheet"}->setCellValue('B5', 'Description:');
                  ${"sheet$lastSheet"}->setCellValue('C5', $rowDia['description']);

                  //set width
                  ${"sheet$lastSheet"}->getColumnDimension('B')->setWidth(20);
                  ${"sheet$lastSheet"}->getColumnDimension('C')->setWidth(100);

                  //add border
                  ${"sheet$lastSheet"}->getStyle('B2:C5')->applyFromArray($styleInnerBlackGridlineArray);

                  //background color
                  ${"sheet$lastSheet"}->getStyle('B2:B5')->getFill()->setFillType(Fill::FILL_SOLID);
                  ${"sheet$lastSheet"}->getStyle('B2:B5')->getFill()->getStartColor()->setRGB('CCCCCC');
                  ${"sheet$lastSheet"}->getStyle('B2:C2')->getFill()->setFillType(Fill::FILL_SOLID);
                  ${"sheet$lastSheet"}->getStyle('B2:C2')->getFill()->getStartColor()->setRGB('CCCCCC');

                  //wrap text
                  ${"sheet$lastSheet"}->getStyle('C3:C5')->getAlignment()->setWrapText(true);

                  $gcpStorage = new Storage();
                  $diagramContent = $gcpStorage->getFileContents('uploads/diagrams/'.$rowDia['file_name']);

                  //insert image
                  $objDrawing = new MemoryDrawing();
                  $objDrawing->setName($rowDia['display_name']);
                  $objDrawing->setDescription($rowDia['description']);

                  // Create an image resource from the data
                  $imageResource = imagecreatefromstring($diagramContent);
                  if ($imageResource === false) {
                    die('Could not create image from string');
                  }

                  $objDrawing->setImageResource($imageResource);
                  // $objDrawing->setPath('./'.$diagram_path.$rowDia['file_name']);
                  $objDrawing->setCoordinates('B7');
                  $objDrawing->setWorksheet(${"sheet$lastSheet"});

                  //locl sheet
                  ${"sheet$lastSheet"}->getProtection()->setPassword('PHPExcel');
                  ${"sheet$lastSheet"}->getProtection()->setSheet(true);
                }
              }
            }

            $filename = $brand_name."_". $subject_name ."_".$device_category_name."_Terminal_CM_".$version_name."_";
            if ($version_status == 0) {
              $filename = $filename."(draft)_";
            }

            send_keep_alive();
            $objWriter = IOFactory::createWriter($spreadsheet, 'Xlsx');
            $filename = $filename. date("Y-m-d") ."-(". date("H-i-s").").xlsx";

            //SAVING THE FILE TEMPORARILY TO GCP BUCKET
            // Create an in-memory file using php://memory
            $memoryStream = fopen('php://memory', 'r+');

            // Save the spreadsheet to the in-memory file
            $objWriter->save($memoryStream);
            send_keep_alive();
            $gcpStorage = new Storage();
            $objectName = 'uploads/temp/' . $filename;
            array_push($objectList, $objectName);
            $gcpStorage->uploadExcelObject($objectName, $memoryStream);
            send_keep_alive();
          } elseif($folderName == '') {
            $filename = 'No requirement under this scope.';
          }
        }
      }
  }

    if ($folderName == '') {
      //only output one cm
      if($objectList)
        echo $objectName;
      else
        echo "No requirement under this scope.";
    } else {
      // In case of Zip
      $filename = "Full_".$version_name."_Terminal_CM_Package_";
      if ($version_status == 0)
        $filename = $filename."(draft)_";
      $filename = $filename. date("Y-m-d") ."-(". date("H-i-s").").zip";

      echo json_encode(["fileNames" => implode("@@", $objectList), "folderName" => $filename]);
    }
  }
  mysqli_close($con);
?>