<?php
/**
*	$Id: task-export-excel.php 53 2018-07-25 14:56:05Z x119808 $
*/
set_time_limit(300);
ini_set('memory_limit', '128M'); //-1 for unlimited memory
require_once '../includes/functions.php';

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

require_once( '../includes/excel/Writer.php' );	
$vars = http_parse_incoming();
$where = '';
$selectedProject = (int)($vars['project'] ?? 0);
$selectedVendor = (int)($vars['vendor'] ?? 0);
$filterStatus = (int)($vars['filter_status'] ?? 0);
$searchAction = (string)($vars['action'] ?? '');
$searchTerm = trim((string)($vars['term'] ?? ''));
if (strlen($searchTerm) > 100) {
	http_response_code(400);
	exit('Search term is too long.');
}
// Get the project info
if( $selectedProject>0 ){
	$qry = $DB_SECURE->query('SELECT `name`,`bits` FROM projects WHERE project_id = ?', array($selectedProject), 'i');
	$projectInfo = $qry->findOne();
}else{
	$projectInfo['name'] = 'All Projects';
}
$exportName = $projectInfo['name'];
if ($selectedProject <= 0 && $selectedVendor > 0) {
	$vendorQuery = $DB_SECURE->query('SELECT vendor_name FROM vendors WHERE vendor_id = ?', array($selectedVendor), 'i');
	$vendorInfo = $vendorQuery ? $vendorQuery->findOne() : null;
	if (is_array($vendorInfo) && !empty($vendorInfo['vendor_name'])) {
		$exportName = $vendorInfo['vendor_name'];
	}
}
/**/
if( $selectedProject>0 )
	$where = 'projects & '.$projectInfo['bits'];
elseif( $selectedProject==-1 )#All projects
	$where = '';
// Status Filter?
if( $filterStatus>0 ){
	$where .= (!empty($where))?' AND status_id='.$filterStatus:'status_id='.$filterStatus;
}	
// Init Excel spreadsheet
$file = preg_replace('/[^A-Za-z0-9_-]/', '', str_replace(' ', '', $exportName)) . '_'.date('Y_m_d').'_' . substr(md5(microtime()*5*64),0,5).'.xls';
$exportDir = rtrim(sys_get_temp_dir(), '/\\').'/postlaunch_exports';
if (!is_dir($exportDir)) {
	if (!@mkdir($exportDir, 0700, true) && !is_dir($exportDir)) {
		http_response_code(500);
		exit('Unable to prepare export storage.');
	}
}
$exportDirPermissions = @fileperms($exportDir);
if ($exportDirPermissions !== false && (($exportDirPermissions & 0077) !== 0)) {
	@chmod($exportDir, 0700);
}
$exportFilePath = rtrim($exportDir, '/\\').'/'.$file;
$downloadBaseUrl = preg_replace('#/dashboard/?$#', '', http_site_url(false, false));

if (!isset($_SESSION['export_download_tokens']) || !is_array($_SESSION['export_download_tokens'])) {
	$_SESSION['export_download_tokens'] = array();
}
// Clean up expired tokens to keep session payload small.
foreach ($_SESSION['export_download_tokens'] as $tokenKey => $tokenMeta) {
	if (!is_array($tokenMeta) || !isset($tokenMeta['exp']) || (int)$tokenMeta['exp'] < time()) {
		unset($_SESSION['export_download_tokens'][$tokenKey]);
	}
}

$downloadToken = bin2hex(random_bytes(32));
$_SESSION['export_download_tokens'][$downloadToken] = array(
	'file' => $file,
	'exp' => time() + 300,
);

$downloadPath = $downloadBaseUrl.'/download.php?file='.urlencode($file).'&token='.$downloadToken;

$workbook = new Spreadsheet_Excel_Writer($exportFilePath);
$workbook->setVersion(8);	
// Title format
$formatTitle =& $workbook->addFormat();
$formatTitle->setSize(8);
$formatTitle->setBold();
$formatTitle->setAlign('center');
$formatTitle->setVAlign('vcenter');
$formatTitle->setTextWrap(1);	
// Some format
$format['center'] =& $workbook->addFormat();
$format['center']->setAlign('center');
$format['center']->setTextWrap(1);
$format['center']->setSize(8);
$format['center']->setVAlign('vcenter');
//$format['center']->setFgColor('green');	
$format['left'] =& $workbook->addFormat();
$format['left']->setAlign('left');
$format['left']->setTextWrap(1);
$format['left']->setSize(8);
$format['left']->setVAlign('vcenter');
//$format['left']->setFgColor('green');	

// Fixed Tables
$projects = getProjects('assoc');
$areas = getAreas('assoc');
$bands = getBands('assoc');
$techs = getTechnologies('assoc');
$carriers = getCarriers('assoc');
$priorities = getPriorities('assoc');
// Set up
$row = 0;
$col = 0;
// Add the worksheet
	$worksheet = $workbook->addWorksheet( $exportName );
$worksheet->setLandscape();
$worksheet->setHeader('&"Tahoma,bold" &A Page &P of &N');
$worksheet->setFooter('Exported from Post Launch Issues Tracker');					
$worksheet->setMargins_TB(0.7);
$worksheet->setMargins_LR(0.3);
$worksheet->freezePanes(array(1,2));
// Create Headers
$headers = array(
	'Issue ID' => array(
		'field'=> 'issue_id',
		'align'=> 'center',
		'width'=> 35
	),
	'Date Opened' => array(
		'field'=>'discovered_formated_date',
		'align'=>'center',
		'width'=>60
	),
		'Date Root Cause' => array(
		'field'=>'root_cause_formated_date',
		'align'=>'center',
		'width'=>60
	),
		'Date Fixed' => array(
		'field'=>'fixed_formated_date',
		'align'=>'center',
		'width'=>60
	),
	'Date Closed' => array(
		'field'=>'closed_formated_date',
		'align'=>'center',
		'width'=>60
	),	
	'Priority' => array(
		'field'=>'priority',
		'align'=>'center',
		'width'=>50
	),
	'Status' => array(
		'field'=>'status_1',
		'align'=>'left',
		'width'=>50
	),
	'Status 2' => array(
		'field'=>'status_2',
		'align'=>'left',
		'width'=>250
	),
	/*'Area' => array(
		'field'=>'area_id',
		'align'=>'center',
		'width'=>50
	),
	'Reporter' => array(
		'field'=>'reported_by',
		'align'=>'center',
		'width'=>70
	),*/
	'Manufacturer' => array(
		'field'=>'_vendors',
		'align'=>'left',
		'width'=>150
	),
	'Model Name/#' => array(
		'field'=>'_devices',
		'align'=>'left',
		'width'=>150
	),
	'Related To' => array(
		'field'=>'related_to',
		'align'=>'left',
		'width'=>150
	),
	'Func. Area' => array(
		'field'=>'area_name',
		'align'=>'left',
		'width'=>150
	),
	'Technology' => array(
		'field'=>'technology',
		'align'=>'left',
		'width'=>150
	),
	'Band' => array(
		'field'=>'band',
		'align'=>'left',
		'width'=>150
	),
	'Carrier' => array(
		'field'=>'carrier',
		'align'=>'left',
		'width'=>150
	),
	'Brands' => array(
		'field'=>'brands',
		'align'=>'left',
		'width'=>150
	),
	'Brief' => array(
		'field'=>'brief',
		'align'=>'left',
		'width'=>150
	),
	'Detailed Description' => array(
		'field'=>'detail',
		'align'=>'left',
		'width'=>260
	),
	'Comments' => array(
		'field'=>'comments',
		'align'=>'left',
		'width'=>260
	),
	'Activities'=> array(
		'field'=>'activities',
		'align'=>'left',
		'width'=>250
	),
	'Reported By'=> array(
		'field'=>'reported_by',
		'align'=>'left',
		'width'=>250
	)
);
foreach( $headers as $title => $properties ){
	$properties['width'] = round(($properties['width']*10)/75); #10 chars is 75px (reference)
	
	$worksheet->setColumn($col,$col,$properties['width']);
	$worksheet->write( $row,$col,$title);
	$worksheet->setRow($row,25,$formatTitle);
	$col++;
}
$row++;	
// Issues
$exportWhere = array();
$exportParams = array();
$exportParamsType = '';
if ($selectedProject > 0) {
	$exportWhere[] = '(i.devices LIKE ? OR i.devices LIKE ?)';
	$exportParams[] = $selectedProject.'|%';
	$exportParams[] = '%|'.$selectedProject.'|%';
	$exportParamsType .= 'ss';
} elseif ($selectedVendor > 0) {
	$vendorResult = $DB_SECURE->query('SELECT project_id FROM projects WHERE vendor_id = ?', array($selectedVendor), 'i');
	$vendorRows = $vendorResult->findAll();
	$vendorConditions = array();
	foreach ($vendorRows as $vendorRow) {
		$vendorConditions[] = '(i.devices LIKE ? OR i.devices LIKE ?)';
		$exportParams[] = $vendorRow['project_id'].'|%';
		$exportParams[] = '%|'.$vendorRow['project_id'].'|%';
		$exportParamsType .= 'ss';
	}
	if ($vendorConditions) $exportWhere[] = '('.implode(' OR ', $vendorConditions).')';
}
if ($filterStatus > 0) {
	$exportWhere[] = 'i.status_id = ?';
	$exportParams[] = $filterStatus;
	$exportParamsType .= 'i';
}
if ($searchAction === 'search' && $searchTerm !== '') {
	$search = fullTextSearch($searchTerm, array('detail', 'comments'));
	if (is_array($search) && !empty($search['condition'])) {
		$exportWhere[] = (string)$search['condition'];
		$searchParams = isset($search['queryParams']) && is_array($search['queryParams']) ? $search['queryParams'] : array();
		$exportParams = array_merge($exportParams, $searchParams);
		$exportParamsType .= (string)($search['queryParamsType'] ?? '');
	}
}
$exportWhere[] = 'i.deleted = 0';
$exportQuery = "
	SELECT i.*, DATE_FORMAT(i.discovered_date, '%d/%m/%Y') as discovered_formated_date, DATE_FORMAT(i.date_root_cause, '%d/%m/%Y') as root_cause_formated_date, DATE_FORMAT(i.date_fixed, '%d/%m/%Y') as fixed_formated_date, DATE_FORMAT(i.date_closed, '%d/%m/%Y') as closed_formated_date, a.name as area_name,s.status_name AS status_1,i.status_2,t.name AS technology,b.name AS band,c.name AS carrier,
	( SELECT GROUP_CONCAT(display_name SEPARATOR '\r\n')
	FROM info_brands
	WHERE bits & i.brands > 0) AS brands
	FROM issues as i 
	LEFT JOIN functional_areas as a USING ( area_id ) 
	LEFT JOIN status AS s ON i.status_id=s.status_id
	LEFT JOIN technologies AS t ON t.technology_id=i.technology_id
	LEFT JOIN bands AS b ON b.band_id=i.band_id
	LEFT JOIN carriers AS c ON c.carrier_id=i.carrier_id
	WHERE ".implode(' AND ', $exportWhere)." ORDER BY issue_id DESC";
$exportResult = $DB_SECURE->query($exportQuery, $exportParams, $exportParamsType);
$exportRows = $exportResult->findAll();

if (!$exportResult){
	error_log('task-export-excel query failed');
	header('HTTP/1.1 500 Internal Server Error');
	exit('An error occurred generating the export. Please try again.');
}

//status_2 mapping table
$_status_2_table =  array(
	1 => "Replicated, being investigated",
	2 => "Replicated, root cause not identified",
	3 => "Unable to replicate",
	4 => "Monitor"
);
		

if( count($exportRows) > 0 ){
	foreach ($exportRows as $data):
		$col = 0;			
		//
		$data['area_id'] = $areas[$data['area_id']]['area_name'];
		$data['discovered_date'] = date_from_mysql($data['discovered_date']);
		$data['date_root_cause'] = date_from_mysql($data['date_root_cause']);
		$data['date_fixed'] = date_from_mysql($data['date_fixed']);
		$data['date_closed'] = date_from_mysql($data['date_closed']);
		
		#
		$_info_text = json_decode((string)($data['info_text'] ?? ''), true);
		if (!is_array($_info_text)) {
			$_info_text = array();
		}
		$vendors = (isset($_info_text['vendors']) && is_array($_info_text['vendors']))
			? array_unique($_info_text['vendors'])
			: array();
		$devices_long = (isset($_info_text['devices_long']) && is_array($_info_text['devices_long']))
			? $_info_text['devices_long']
			: array();
		$_info_text['vendors'] = $vendors;
		$_info_text['devices_long'] = $devices_long;
		$data['info_text'] = json_encode($_info_text);
		$data['_vendors'] = implode(', ', $vendors);
		$data['_devices'] = implode(', ', $devices_long);
					
		foreach( $headers as $field => $value ){				
			
			//Clean HTML code
			$realValue = $data[$value['field']];
			$realValue = stripslashes(string_unclean_value($realValue));
			$realValue = string_br2Excelnl($realValue);
			$realValue = strip_tags($realValue);					  	
			$realValue = str_replace('�','"',$realValue);
			$realValue = str_replace('�','"',$realValue);
			$realValue = str_replace('�','\'',$realValue);
			
			//$realValue = iconv('utf-8', 'latin1', $realValue);
			$realValue = preg_replace_callback(
				"/([\xC2\xC4])([\x80-\xBF])/",
				function ($matches) {
					return chr((ord($matches[1]) << 6 & 0xC0) | (ord($matches[2]) & 0x3F));
				},
				$realValue
			);
			#if this is status_2, then get actual text from status_2_table
			if ($value['field']=="status_2") {
				$realValue = $_status_2_table[$data[$value['field']]] ?? '';
			}
			
			$worksheet->write( $row,$col,$realValue,$format[$value['align']]);
			$col++;
		}
		$row++;
	endforeach;
	
	// No headers sent?, we can show the workbook
	if( headers_sent() ){
		/*echo("The Excel file could not be generated, please try again later or contact the system administrator.");
		exit();*/
	}		
}
$closeResult = $workbook->close();
if ((class_exists('PEAR') && PEAR::isError($closeResult)) || !file_exists($exportFilePath)) {
	error_log('task-export-excel save failed: '.(is_object($closeResult) && method_exists($closeResult, 'getMessage') ? $closeResult->getMessage() : 'file not created'));
	if (!empty($vars['ajax'])) {
		echo json_encode(array(
			'status' => false,
			'message' => 'Failed to generate export file.'
		));
		exit();
	}
	header('HTTP/1.1 500 Internal Server Error');
	exit('Failed to generate export file.');
}
//
if ( !$vars['ajax'] ){
?>
<div id="excelDownload">
	<div class="icon"><img src="images/excel.png" alt="Excel" /></div>
	<h2 class="link">Download your file here: <a href="<?php echo $downloadPath; ?>">Issues List</a></h2>
</div>
<?php
}else{
	$return = array(
		'status' 	=> true,
		'message' => 'Downloading File',
		'path' => $downloadPath
	);	
	echo json_encode($return);
	exit();
}
?>
