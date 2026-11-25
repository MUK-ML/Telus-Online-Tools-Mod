<?php
	include("configuration.php"); 
	require_once("database/database.php");
	
	//start session
	Start_Session();

	//check if session is active
	CheckSession();
	
	include_once("storage.php");

	$check = $_POST['check'];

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

	function getBase64ImageInfo($base64Image) {
    $imageData = base64_decode($base64Image);
    $imageInfo = getimagesizefromstring($imageData);

    if ($imageInfo) {
        $width = $imageInfo[0];         
        $height = $imageInfo[1];       
        $mimeType = $imageInfo['mime'];

        $mimeTypeMapping = [
            'image/jpeg' => 'JPEG',
            'image/png' => 'PNG',
            'image/gif' => 'GIF'
        ];

        $fpdfType = isset($mimeTypeMapping[$mimeType]) ? $mimeTypeMapping[$mimeType] : null;

        return [
            'width' => $width,
            'height' => $height,
            'mime_type' => $mimeType,
            'fpdf_type' => $fpdfType
        ];
    }
    return false;
}

	//function to output requirement under specific header id
	$indentLvl = 0;
	function get_requirement($headerID, $tcgSub, $tcgSubName, $bullet_parent_id){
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
		global $brandArrName;
		global $catArrName;
		global $pdf;
		global $indentLvl;
		global $subject_name;
		global $diagram_path;
		global $cat_id;
		global $brand_id;
		global $con;
		global $DB_SECURE;
		
		$gcpStorage = new Storage();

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
		if($req_count > 0){		
			$oneParagraph = '';
			$list_count = 0;
			$listArr = array();
			$listArr['bullet'] = chr(149);
			$listArr['margin'] = ' ';
			$listArr['indent'] = 5+($indentLvl*5);
			$listArr['spacer'] = 0;
			$listArr['text'] = array();
			foreach($rows2 as $row2){
				send_keep_alive();
				//change all <BR> to nl
				$requirement_specification = preg_replace('#<br\s*/?>#i', "\n", $row2['requirement_description']);
				//change all htmlentities back to applicable characters
				$requirement_specification = html_entity_decode($requirement_specification);
				//convert Windows characters to UTF8
				$requirement_specification = mb_convert_encoding($requirement_specification, "Windows-1252", "UTF-8");
				
				//look for all versions of this requirement	
				$sqlSELECT = "
					SELECT 
						req_id 
					FROM {$rms_req_table} 
					WHERE subject_id = ? 
					AND subject_ref_id = ?";

				$sqlParams = [
					(int)$row2['subject_id'],
					(int)$row2['subject_ref_id']
				];
				$sqlParamsType = "ii";

				$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$rows = $resultTemp->findAll();

				$parentIds = [];
				$placeholders = [];
				foreach($rows as $rowTemp){
					$parentIds[] = (int)$rowTemp['req_id'];
					$placeholders[] = 'bullet_parent_id = ?';
				}

				// Create placeholder string for IN clause
				$placeholderString = implode(' OR ', $placeholders);

				//check if this requirement has child requirements
				$sqlSELECT = "
					SELECT 
						* 
					FROM {$rms_req_table} 
					WHERE {$placeholderString}";

				$sqlParams = $parentIds;
				$sqlParamsType = str_repeat("i", count($parentIds));

				$resultChild = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$countChild = $resultChild->getAffectedRows();
				
				//if has Ordered item, change to OL
				if($row2['format_id'] == 3 AND $listArr['bullet'] == chr(149)){
					$listArr['bullet'] = 1;
					$listArr['margin'] = ') ';
				}
				
				if($countChild > 0 OR ($row2['diagram']!='::' AND $row2['diagram'] !='')){
					//print previous character first
					if($oneParagraph != ''){
						$pdf->Ln();	
						$pdf->MultiCell(0,5,$oneParagraph,0,'L');
					}
					
					//print this requirement
					if($row2['format_id'] == 1){
						//print this requirement as one cell
						$pdf->Ln();	
						$pdf->MultiCell(0,5,$requirement_specification,0,'L');
						
						//print diagram if available
						if($row2['diagram']!='::' AND $row2['diagram'] !=''){
							$sqlSELECT = "
								SELECT * 
								FROM {$rms_diagram_table} 
								WHERE ? LIKE CONCAT('%::', diagram_id, '::%')";

							$sqlParams = [$row2['diagram']];
							$sqlParamsType = "s";

							$resultDiagram = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
							$rowsDiagram = $resultDiagram->findAll();
							$countDiagram = $resultDiagram->getAffectedRows();
							
							if($countDiagram > 0){
								foreach($rowsDiagram as $rowDiagram){
									// list($width, $height, $type, $attr) = getimagesize($diagram_path.$rowDiagram['file_name']);
									
									$diagramContent = $gcpStorage->getFileContents('uploads/diagrams/'.$rowDiagram['file_name']);
									$base64Diagram = base64_encode($diagramContent);

									$imageInfo = getBase64ImageInfo($base64Diagram);
									$width = $imageInfo['width'];
									$height = $imageInfo['height'];

									if(($width/3.779527559) > 130){
										$finalWidth = 130;
									}else{
										$finalWidth = ($width/3.779527559);
									}

									$diagramSource = 'data://'. $imageInfo['mime_type'] .';base64,' . $base64Diagram;
									$pdf->Image($diagramSource, (40+(130-$finalWidth)/2), null, $finalWidth, null, $imageInfo['fpdf_type']);
									// $pdf->Image($diagramSource, (40+(130-$finalWidth)/2), null, $finalWidth);
									$pdf->SetFont('Arial','i',8);
									$diagram_text = 'Visual Aid: '.$rowDiagram['display_name'].' ('.$subject_name.'-VA-'.$rowDiagram['subject_ref_id'] .")";
									$diagram_text = $diagram_text .", Description: ".$rowDiagram['description'];
									$pdf->MultiCell(0,5,$diagram_text,0,'C');
									$pdf->SetFont('Arial','',10);
									$pdf->Ln();
								}
							}
						}
					}else{
						$listArr['text'][$list_count] = $requirement_specification;
						//print the list and empty the listArr['text'] array
						$pdf->SetX(30);
						$pdf->MultiCellBltArray(150, 6, $listArr);
						if($row2['format_id'] == 3){
							$listArr['bullet'] = (count($listArr['text'])+1);
						}
						$listArr['text'] = array();
						$list_count = -1;
						
						//print diagram if available
						if($row2['diagram']!='::' AND $row2['diagram'] !=''){
							$sqlSELECT = "
								SELECT * 
								FROM {$rms_diagram_table} 
								WHERE ? LIKE CONCAT('%::', diagram_id, '::%')";

							$sqlParams = [$row2['diagram']];
							$sqlParamsType = "s";

							$resultDiagram = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
							$rowsDiagram = $resultDiagram->findAll();
							$countDiagram = $resultDiagram->getAffectedRows();
							
							if($countDiagram > 0){
								foreach($rowsDiagram as $rowDiagram){
									$diagramContent = $gcpStorage->getFileContents('uploads/diagrams/'.$rowDiagram['file_name']);
									$base64Diagram = base64_encode($diagramContent);
									$imageInfo = getBase64ImageInfo($base64Diagram);
									$pdf->Image($diagramSource, 40, null, 130, null, $imageInfo['fpdf_type']);
									// $pdf->Image($diagram_path.$rowDiagram['file_name'],40,null,130);
									$pdf->SetFont('Arial','i',8);
									$diagram_text = 'Visual Aid: '.$rowDiagram['display_name'].' ('.$subject_name.'-VA-'.$rowDiagram['subject_ref_id'] .")";
									$diagram_text = $diagram_text .", Description: ".$rowDiagram['description'];
									$pdf->MultiCell(0,5,$diagram_text,0,'C');
									$pdf->SetFont('Arial','',10);
									$pdf->Ln();
								}
							}
						}
					}
					//empty paragraph
					$oneParagraph = '';
				}elseif($row2['format_id'] > 1){
					$listArr['text'][$list_count] = $requirement_specification;
				}else{
					$oneParagraph = $oneParagraph.' '.$requirement_specification;
				}
							
				if($countChild > 0){
					$indentLvl++;
					get_requirement($headerID, $tcgSub, $tcgSubName, $row2['req_id']);
					$indentLvl--;
				}
				$list_count++;
			}
			
			if(count($listArr['text']) > 0){
				$pdf->SetX(30);
				$pdf->MultiCellBltArray(150, 6, $listArr);
			}
			
			//print rest of the paragraph
			if($oneParagraph != ''){
				$pdf->Ln();	
				$pdf->MultiCell(0,5,trim($oneParagraph),0,'L');
				$pdf->Ln();	
			}
		}	
	}
			
	//function check header active or not
	function check_header_active($header_id) {
		global $rms_req_table;
		global $rms_req_header_table;
		global $brand_id;
		global $cat_id;
		global $con;
		global $DB_SECURE;
					
		$sqlSELECT = "
			SELECT 
				req_id 
			FROM {$rms_req_table} 
			WHERE header_id = ? 
			AND brands LIKE ? 
			AND device_category LIKE ? 
			AND exclude_from_spec <> 1 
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

		if($countReqCheck > 0){
			return true;
		}else{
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

			if($countHeaderCheck > 0){
				$rows = $resultHeaderCheck->findAll();
				foreach($rows as $row){
					$activeHeader = check_header_active($row['header_id']);
					if($activeHeader){
						return true;
					}
				}
			}else{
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
		global $pdf;
		global $TOC_Entry_count;
		global $con;
		global $DB_SECURE;
					
		//if outputType=1, output requirements that are not under any header
		if($parentID==0 AND $currentHeader != -1){
			$pdf->SetFont('Arial','',10);
			get_requirement(0,$tcgSub,$tcgSubName,0);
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

		if($count > 0){
			foreach($rows as $row){
				send_keep_alive();
				//check if there are any requirements under this header, if not, then don't display
				$headerActive = check_header_active($row['header_id']);
				//if no req under this header, check if there are other headers under this header
				if($headerActive){
					//display header ID (auto increment)	[section_id] - [header text]
					$header_id = $id_prefix.$header_counter;
					//display header text
					$header = $row['header_name'];
					//output header
					//Technical requirements
					$TOC_lvl = count(explode(".",$header_id));
					if($TOC_lvl > 1) {
						$pdf->SetFont('Arial','B',12);
					}else{
						$pdf->SetFont('Arial','B',14);
					}
					$pdf->Cell(0,5,$TOC_Entry_count.'.'.$header_id." - ".$header,0,1,'L');
					$pdf->TOC_Entry($TOC_Entry_count.'.'.$header_id." - ".$header, $TOC_lvl);
					//look for requirements under this header
					$pdf->SetFont('Arial','',10);	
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
					if($child_count > 0){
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
	if ($check == 999){
		// DOWNLOAD FILE FROM GCP AND THEM REMOVE IT FROM THE BUCKET
		$gcpStorage = new Storage();
		// Downloads files from GCP and creates a Zip
		$gcpStorage->getExcelPdfObjectData($_POST['filename_pdf'], 'pdf');
	}elseif($check == 998){
		$dataObject = json_decode($_POST['filename_pdf'], true);
		$gcpStorage = new Storage();
		$objectList = explode("@@", $dataObject['fileNames']);
		// Downloads files from GCP and creates a Zip
		$gcpStorage->downloadFolderAsZip($objectList, $dataObject['folderName']);
	}else{	
		$enable_keep_alive = true;
		header('X-Accel-Buffering: no');
		header('Cache-Control: no-cache, no-store, must-revalidate');
		send_keep_alive(true);

		require('fpdf/fpdf.php');
		class PDF_TOC extends FPDF {
			var $_toc=array();
			var $_numbering=false;
			var $_numberingFooter=false;
			var $_numPageNum=1;

			function AddPage($orientation='',$size='',$rotation=0){
				parent::AddPage($orientation);
				if($this->_numbering){
					$this->_numPageNum++;
				}
			}

			function startPageNums(){
				$this->_numbering=true;
				$this->_numberingFooter=true;
			}

			function stopPageNums() {
				$this->_numbering=false;
			}

			function numPageNo() {
				return $this->_numPageNum;
			}

			function TOC_Entry($txt, $level=0) {
				$this->_toc[]=array('t'=>$txt, 'l'=>$level, 'p'=>$this->numPageNo());
			}

			function insertTOC( $location=1, $labelSize=20, $entrySize=8, $tocfont='Arial', $label='Table of Contents'){
				//make toc at end
				$this->stopPageNums();
				$this->AddPage();
				$tocstart=$this->page;

				$this->SetFont($tocfont, 'B', $labelSize);
				$this->Cell(0, 5, $label, 0, 1, 'L');
				$this->setLineWidth(0.4);
				$this->Line(30, 25,180,25);
				$this->Ln(10);
			
				foreach($this->_toc as $t){
					//Offset
					$level=$t['l'];
					if($level>0)
						$this->Cell($level*8);
					$weight='';
					if($level==0)
						$weight='B';
					$str=$t['t'];
					$this->SetFont($tocfont, $weight, $entrySize);
					$strsize=$this->GetStringWidth($str);
					$this->Cell($strsize+2,$this->FontSize+2,$str);

					//Filling dots
					$this->SetFont($tocfont, '', $entrySize);
					$PageCellSize=$this->GetStringWidth($t['p'])+2;
					$w=$this->w-$this->lMargin-$this->rMargin-$PageCellSize-($level*8)-($strsize+2);
					$nb=$w/$this->GetStringWidth('.');
					$dots=str_repeat('.',(int) $nb);
					$this->Cell($w, $this->FontSize+2, $dots, 0, 0, 'R');
					
					//Page number
					$this->Cell($PageCellSize, $this->FontSize+2, $t['p'], 0, 1, 'R');
				}

				//grab it and move to selected location
				$n = $this->page;
				$n_toc = $n - $tocstart + 1;
				$last = array();

				//store toc pages
				for($i = $tocstart;$i <= $n;$i++){
					$last[]=$this->pages[$i];
				}

				//move pages
				for($i=$tocstart - 1;$i>=$location-1;$i--){
					$this->pages[$i+$n_toc]=$this->pages[$i];
				}

				//Put toc pages at insert point
				for($i = 0;$i < $n_toc;$i++){
					$this->pages[$location + $i]=$last[$i];
				}
			}

			// Page header
			function Header(){
				global $subject_description; 
				// Logo
				//$this->Image('telus-logo-big.jpg',10,6,30);
				//set font color to grey
				$this->SetTextColor( 139, 137, 137 );
				// Arial bold 15
				$this->SetFont('Arial','B',10);
				// Title
				$this->Cell(0,10,$subject_description.' Specifications',0,0,'C');
				// Line break
				$this->Ln(10);
			}
			
			function Footer() {
				//Go to 1.5 cm from bottom
				$this->SetY(-15);
				// Arial bold 8
				$this->SetFont('Arial','B',10);
				//set font color to grey
				$this->SetTextColor( 139, 137, 137 );
				//TELUS Confidential
				$this->Cell(0,10,'TELUS CONFIDENTIAL',0,0,'C');
				
				if($this->_numberingFooter == false){
					return;
				}
					
				//Select Arial italic 8
				$this->SetFont('Arial', 'I', 8);
				$this->Cell(0, 10, $this->numPageNo(), 0, 0, 'R');
				if($this->_numbering == false){
					$this->_numberingFooter=false;
				}
			}
			
			function MultiCellBltArray($w, $h, $blt_array, $border=0, $align='J', $fill=0){
				if(!is_array($blt_array)){
					die('MultiCellBltArray requires an array with the following keys: bullet, margin, text, indent, spacer');
					exit;
				}	
				//Save x
				$bak_x = $this->x;
				for($i=0; $i<sizeof($blt_array['text']); $i++){
					//Get bullet width including margin
					$blt_width = $this->GetStringWidth($blt_array['bullet'] . $blt_array['margin'])+$this->cMargin*2;
					// SetX
					$this->SetX($bak_x);
					//Output indent
					if($blt_array['indent'] > 0){
						$this->Cell($blt_array['indent']);
					}
					//Output bullet
					$this->Cell($blt_width, $h, $blt_array['bullet'] . $blt_array['margin'], 0, '', $fill);
					//Output text
					$this->MultiCell($w-$blt_width, $h, $blt_array['text'][$i], $border, $align, $fill);
					//Insert a spacer between items if not the last item
					if ($i != sizeof($blt_array['text'])-1){
						$this->Ln($blt_array['spacer']);
					}
					//Increment bullet if it's a number
					if (is_numeric($blt_array['bullet'])){
						$blt_array['bullet']++;
					}
				}
				//Restore x
				$this->x = $bak_x;
			}
		}
		//get version name
		$sqlSELECT = "
			SELECT 	* 
			FROM {$rms_version_table}
			WHERE ver_id = ?";

		$sqlParams = [(int)$_POST['ver_id']];
		$sqlParamsType = "i";

		$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
		$row = $result->findOne();

		$version_name = $row['display_name'];
		$version_status = $row['status'];
		$subjectIN = substr($row['inscope_subject'],1,-1);

		//check if generating 1 pdf or for all brands/category
		$brandArr = explode("::",$_POST['brand_id']);
		if($_POST['device_category_id'] != ''){
			$catArr = explode("::",$_POST['device_category_id']);
		}else{
			//get all device category from database
			$sqlSELECT = "
				SELECT * 
				FROM {$category_table}";

			$result = $DB_SECURE->query($sqlSELECT);
			$rows = $result->findAll();

			$catArr = array();
			foreach($rows as $row){
				array_push($catArr, $row['device_category_id']);
			}
		}

		if(count($brandArr) > 1 ){
			$folderName = $version_name."_spec_". $current_user_id ."/";
		}else{
			$folderName = '';
		}
			
		foreach($brandArr AS $brand_id){
			send_keep_alive();
			// For package generation, only generate spec for TELUS brand (brand_id=1)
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
				
				if(count($brandArr) > 1 ){
					//make a folder that hold current brand's document
					$folderBrand = $brand_name."/";
				}else{
					$folderBrand='';
				}
					
				foreach($catArr AS $cat_id){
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
						
					if(count($brandArr) > 1 ){
						//make a folder that hold current device category's document
						$folderCat = $device_category_name."/";
					}else{
						$folderCat='';
					}
					
					//if generate package, then get all inscope brands 
					if(count($brandArr) == 1){
						$subjectIN = $_POST['tcg_subject_id'];
					}
					$subjectArr = explode(",",$subjectIN);
					foreach($subjectArr AS $subject_id){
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
							AND exclude_from_spec <> 1";

						$sqlParams = [
							'%::' . $brand_id . '::%',
							'%::' . $cat_id . '::%',
							(int)$subject_id,
							'%,' . $_POST['ver_id'] . ',%'
						];
						$sqlParamsType = "ssss";

						$resultCheck = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
						$countCheck = $resultCheck->getAffectedRows();
						
						if($countCheck > 0){
							// Instantiation of inherited class
							$pdf = new PDF_TOC();
							$pdf->AliasNbPages();
							$pdf->AddPage('P','Letter');
							$pdf->setMargins(30,5);
							
							//front page
							$pdf->Ln();
							$pdf->Ln();
							$pdf->Ln();
							$pdf->Ln();
							$pdf->Ln();
							$pdf->SetFont('Arial','B',14);
							$pdf->Cell(0,7,'Wireless Terminal Development and Certification Group',0,1,'R');
							$pdf->Cell(0,7,'Technology Strategy, TELUS',0,1,'R');
							$pdf->Ln();
							$pdf->Cell(0,7,$subject_description.' Requirements',0,1,'R');
							$pdf->Cell(0,7,'Scope: '.$brand_name." ". $device_category_name,0,1,'R');
							if($version_status == 0){
								$pdf->Cell(0,7,'Release: '.'Draft',0,1,'R');
							}else{
								$pdf->Cell(0,7,'Release: '.'Launch',0,1,'R');
							} 
							$pdf->Cell(0,7,'Version: '.$version_name,0,1,'R');
							$pdf->Ln();
							$pdf->Ln();
							$pdf->Ln();
							// Logo
							$pdf->Image('images/telus-logo-big.jpg',50,130,100);
							
							//start page num for table of content usage
							$pdf->startPageNums();
							$TOC_Entry_count = 0;
							
							//Introduction
							$pdf->AddPage();
							$TOC_Entry_count++;
							$pdf->SetFont('Arial','B',16);
							$pdf->Cell(0, 5, $TOC_Entry_count.' Introduction', 0, 1, 'L');
							$pdf->setLineWidth(0.6);
							$pdf->Line(30, 25,180,25);
							$pdf->TOC_Entry($TOC_Entry_count.' Introduction', 0);
							$pdf->Ln();
							$pdf->Ln();
							$pdf->SetFont('Arial','',10);
							$pdf->MultiCell(0,5,$subject_introduction,0,'L');
							
							//Scope
							$pdf->AddPage();
							$TOC_Entry_count++;
							$pdf->SetFont('Arial','B',16);
							$pdf->Cell(0, 5, $TOC_Entry_count.' Scope', 0, 1, 'L');
							$pdf->setLineWidth(0.6);
							$pdf->Line(30, 25,180,25);
							$pdf->TOC_Entry($TOC_Entry_count.' Scope', 0);
							$pdf->Ln();
							$pdf->Ln();
							$pdf->SetFont('Arial','',10);
							$pdf->MultiCell(0,5,$subject_scope,0,'L');
							
							//document convention
							$pdf->AddPage();
							$TOC_Entry_count++;
							$pdf->SetFont('Arial','B',16);
							$pdf->Cell(0, 5, $TOC_Entry_count.' Document Convention', 0, 1, 'L');
							$pdf->setLineWidth(0.6);
							$pdf->Line(30, 25,180,25);
							$pdf->TOC_Entry($TOC_Entry_count.' Document Convention', 0);
							$pdf->Ln();
							$pdf->Ln();
							$pdf->SetFont('Arial','',10);
							$pdf->MultiCell(0,5,'The keywords "SHALL", "SHALL NOT", "SHOULD", "MAY", etc. in this document are to be interpreted as described in [RFC2119].',0,'L');
							
							//Technical requirements
							$pdf->AddPage();
							$TOC_Entry_count++;
							$pdf->SetFont('Arial','B',16);
							$pdf->Cell(0, 5, $TOC_Entry_count.' Technical Requirement', 0, 1, 'L');
							$pdf->setLineWidth(0.6);
							$pdf->Line(30, 25,180,25);
							$pdf->TOC_Entry($TOC_Entry_count.' Technical Requirement', 0);
							$pdf->Ln();
							$pdf->Ln();
							
							//get header and requirements
							get_subject_req_n_header($subject_id,"",0,"",0);
							
							//References
							$pdf->AddPage();
							$TOC_Entry_count++;
							$pdf->SetFont('Arial','B',16);
							$pdf->Cell(0, 5, $TOC_Entry_count.' References', 0, 1, 'L');
							$pdf->setLineWidth(0.6);
							$pdf->Line(30, 25,180,25);
							$pdf->TOC_Entry($TOC_Entry_count.' References', 0);
							$pdf->Ln();
							$pdf->Ln();
							//get header and requirements
							$pdf->SetFont('Arial','',10);	
							get_requirement(-1,$subject_id,'',0);	
							
							//Generate and insert TOC at page 2
							$pdf->insertTOC(2);
							
							//output pdf file
							$filename = $brand_name."_Full_".$subject_name."_".$device_category_name."_Terminal_Specification_".$version_name."_";
							if ($version_status == 0)
								$filename = $filename."(draft)_";
							$filename = $filename. date("Y-m-d") ."-(". date("H-i-s").").pdf";

							//SAVING THE FILE TEMPORARILY TO GCP BUCKET
							// Capture the PDF output as a string
							$pdfContent = $pdf->Output('S');
							// Create a temporary memory stream
							$memoryStream = fopen('php://temp', 'r+');
							// Write the PDF content to the memory stream
							fwrite($memoryStream, $pdfContent);
							// Rewind the memory stream to the beginning
							rewind($memoryStream);
							// Upload to GCP bucket
							$gcpStorage = new Storage();
							$objectName = 'uploads/temp/' . $filename;
							array_push($objectList, $objectName);
							$gcpStorage->uploadExcelObject($objectName, $memoryStream);

							// Close the memory stream
							// Check if the memory stream is still valid before closing
							if (is_resource($memoryStream)) {
								fclose($memoryStream);
							}
						} elseif($folderName == '') {
							$filename = 'No requirement under this scope.';
						}
					}
				}
		}

		if ($folderName == '') {
			//only output one pdf
			if($objectList) {
				echo $objectName;
			} else {
				echo "No requirement under this scope.";
			}
		} else {
			// In case of Zip
			$filename = "Full_".$version_name."_Terminal_Specification_Package_";
			if ($version_status == 0)
				$filename = $filename."(draft)_";
			$filename = $filename. date("Y-m-d") ."-(". date("H-i-s").").zip";
			
			echo json_encode(["fileNames" => implode("@@", $objectList), "folderName" => $filename]);
		}
		
	}
	mysqli_close($con);
?>