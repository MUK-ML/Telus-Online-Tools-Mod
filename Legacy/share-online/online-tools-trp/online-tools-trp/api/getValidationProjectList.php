<?php
  // Enhanced error handling function with logging
  function returnError($message, $code = 'INTERNAL_ERROR', $httpStatus = 500, $logError = true) {
    if ($logError) {
      error_log("API Error [$code]: $message");
    }
    
    $errorResponse = [
      'success' => false,
      'message' => $message,
      'error' => [
        'code' => $code,
        'details' => $message
      ],
      'data' => null,
      'meta' => [
        'timestamp' => date('c') // ISO 8601 format
      ]
    ];
    
    http_response_code($httpStatus);
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($errorResponse, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit();
  }

  // Input validation and sanitization function
  function validateAndSanitizeInput() {
    // Check request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      returnError('Method not allowed. Only POST requests are accepted.', 'METHOD_NOT_ALLOWED', 405);
    }
    
    // Check Content-Type for JSON requests (optional but recommended)
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'application/json') !== false) {
      $input = json_decode(file_get_contents('php://input'), true);
      if (json_last_error() !== JSON_ERROR_NONE) {
        returnError('Invalid JSON format', 'INVALID_JSON', 400);
      }
    } else {
      $input = $_POST;
    }
    
    $validated = [];
    
    // Validate 'inactive' parameter
    if (isset($input['inactive'])) {
      $inactive = filter_var($input['inactive'], FILTER_VALIDATE_INT);
      if ($inactive === false || $inactive < 0 || $inactive > 1) {
        returnError('Invalid inactive parameter. Must be 0 or 1.', 'INVALID_PARAMETER', 400);
      }
      $validated['inactive'] = $inactive;
    } else {
      $validated['inactive'] = 0; // Default to active projects only
    }
    
    // Validate 'show_years' parameter
    if (isset($input['show_years'])) {
      $showYears = filter_var($input['show_years'], FILTER_VALIDATE_INT);
      if ($showYears === false || $showYears < 0 || $showYears > 30) { // Limit to reasonable range
        returnError('Invalid show_years parameter. Must be between 0 and 30.', 'INVALID_PARAMETER', 400);
      }
      $validated['show_years'] = $showYears;
    } else {
      $validated['show_years'] = 30; // Default to all years
    }
    
    return $validated;
  }

  // Main execution with enhanced error handling
  try {
    // Include configuration and start session
    include("../configuration.php"); 
    require_once("../database/database.php");

    Start_Session(); 
    CheckSession();
    Disable_Direct_Access();
	
	// Security checks
    $params = validateAndSanitizeInput();

    $DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
    
  } catch (Exception $e) {
    returnError('System initialization failed', 'SYSTEM_ERROR', 500);
  }

  try {
    // Build the main SELECT query with improved formatting
    $baseQuery = "
      SELECT 
        p.project_id, 
        p.project_name, 
        p.is_enabled, 
        la.lab_assignment, 
        v.vendor_user_id, 
        p.vendor_id AS vID, 
        p.project_prime_id AS ppID, 
        p.brand_id as bID,
        v.display_name AS vName, 
        b.display_name AS bName, 
        u.display_name AS ppName, 
        ph.display_name AS phName, 
        ver.display_name AS verName
      FROM projects AS p
        LEFT JOIN vendors AS v ON p.vendor_id = v.vendor_id
        LEFT JOIN brands AS b ON p.brand_id = b.brand_id
        LEFT JOIN users AS u ON p.project_prime_id = u.user_id
        LEFT JOIN phases AS ph ON p.phase_id = ph.phase_id
        LEFT JOIN version_control AS verCon ON verCon.project_id = p.project_id 
          AND verCon.phase_id = p.phase_id
        LEFT JOIN versions AS ver ON ver.version_id = verCon.version_id
        LEFT JOIN lab_assignment AS la ON p.project_id = la.project_id 
          AND p.phase_id = la.phase_id";

    // Build WHERE clauses and parameters
    $whereClauses = [];
    $queryParams = [];
    $queryParamsType = "";

    // Apply filters based on validated parameters
    if ($params['inactive'] < 1) {
      $whereClauses[] = "p.is_enabled = ?";
      $queryParams[] = 1;
      $queryParamsType .= "i";
    }

    if ($params['show_years'] > 0) {
      $whereClauses[] = "YEAR(p.date_modified) >= (YEAR(NOW()) - ?)";
      $queryParams[] = $params['show_years'];
      $queryParamsType .= "i";
    }
	
	//If this is tester account "tester_type=,2,4,".  we only show projects where there is one or more TRP assigned to this external lab_assignment
	if ($_SESSION['tester_type']==',2,4,') {
		$whereClauses[] = "la.lab_assignment LIKE ?";
		$queryParams[] = "%-".$_SESSION['user_type'].",%";
		$queryParamsType .= "s";
	}
	
	//If this is vendor account "user_type=7".  we only show projects under this OEM
	if ($_SESSION['user_type']=='7') {
		$whereClauses[] = "v.vendor_user_id LIKE ?";
		$queryParams[] = "%,".$_SESSION['trp_user_id'].",%";
		$queryParamsType .= "s";
	}

    // Complete the query
    $query = $baseQuery;
    if (!empty($whereClauses)) {
      $query .= " WHERE " . implode(" AND ", $whereClauses);
    }
    $query .= " ORDER BY vName, p.project_name"; // Fixed: removed undefined oem_codename

    $result = $DB_SECURE->query($query, $queryParams, $queryParamsType);
    $projectListData = $result->findAll();

    if (empty($projectListData)) {
      $response = [
        'success' => true,
        'message' => 'No projects found matching the criteria',
        'data' => [],
        'meta' => [
          'total_vendors' => 0,
          'total_projects' => 0,
          'timestamp' => date('c'),
          'filters_applied' => []
        ]
      ];
      
      header('Content-Type: application/json; charset=UTF-8');
      echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
      exit();
    }
	
	//is this vendor account? if so we only show projects under this vendor (upser_type_id=7)
	if ($_SESSION['user_type']==7) {
		//find out which vendor this user is under
		$query = "SELECT vendor_id FROM vendors WHERE vendor_user_id LIKE ?";
		
		$_params = ['%,'.$_SESSION['trp_user_id'].',%'];
		$_paramTypes = "s";
		
		$result = $DB_SECURE->query($query, $_params, $_paramTypes);
		$row = $result->findOne();

		if (!$row) {
			//no associated vendor, do not display any projects
			$response = [
				'success' => true,
				'message' => 'No projects found.',
				'data' => [],
				'meta' => [
				'total_vendors' => 0,
				'total_projects' => 0,
				'timestamp' => date('c'),
				'filters_applied' => []
				]
			];
		  
			header('Content-Type: application/json; charset=UTF-8');
			echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
			exit();
		}
		else {
			$_vendor_id = $row['vendor_id'];
			
			//we go through the projects and remove the ones that are not under this OEM
			foreach($projectListData AS $_key => $_pData) {
				if ($_pData['vID'] != $_vendor_id) {
					unset($projectListData[$_key]);
				}
			}
		}
		
	}
	elseif($_SESSION['tester_type']==',2,4,') {	//is this tester account? if so we only show projects assigned to this external lab (tester type ,2,4,)
		//$_SESSION['ext_lab'] match lab assignment
		if ($_SESSION['ext_lab'] == '' OR $_SESSION['ext_lab'] == null) {
			//no associated vendor, do not display any projects
			$response = [
				'success' => true,
				'message' => 'No projects found.',
				'data' => [],
				'meta' => [
				'total_vendors' => 0,
				'total_projects' => 0,
				'timestamp' => date('c'),
				'filters_applied' => []
				]
			];
		  
			header('Content-Type: application/json; charset=UTF-8');
			echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
			exit();
		}
		else {
			//we go through the projects to find projects with lab assignment matching $_SESSION['ext_lab']
			foreach($projectListData AS $_key => $_pData) {
				if (strpos($_pData['lab_assignment'],'-'.$_SESSION['ext_lab']) === false) {
					unset($projectListData[$_key]);
				}					
			}
		}
	}

    $allProjectIds = array_column($projectListData, 'project_id');
    $projectIdPlaceholders = implode(",", array_fill(0, count($allProjectIds), "?"));
    
    // Get version control information
    $versionQuery = "
      SELECT 
        ph.display_name AS phase_name,
        v.display_name as version_name, 
        vc.version_id,
        vc.project_id,
        vc.phase_id 
      FROM version_control AS vc
        LEFT JOIN phases as ph ON ph.phase_id = vc.phase_id
        LEFT JOIN versions AS v ON vc.version_id = v.version_id
      WHERE vc.project_id IN ($projectIdPlaceholders)
      ORDER BY vc.project_id, vc.phase_id";

    $versionParamsType = str_repeat("i", count($allProjectIds));
    $versionResult = $DB_SECURE->query($versionQuery, $allProjectIds, $versionParamsType);
    $versionRows = $versionResult->findAll();

    // Organize version control data by project_id
    $versionControlArr = [];
    foreach($versionRows as $row) {
      $versionControlArr[$row['project_id']][] = $row;
    }

    // Get multi-band information
    $multiBandQuery = "
      SELECT 
        project_id, 
        primary_project_id
      FROM mb_relation
      WHERE project_id IN ($projectIdPlaceholders) OR primary_project_id IN ($projectIdPlaceholders)";

    $mbParams = array_merge($allProjectIds, $allProjectIds);
    $mbParamsType = str_repeat("i", count($mbParams));
    $mbResult = $DB_SECURE->query($multiBandQuery, $mbParams, $mbParamsType);
    $multiBandData = $mbResult->findAll();

    // Organize multi-band data
    $mbRelationByProjectId = [];
    $mbRelationByPrimaryProjectId = [];
    foreach($multiBandData as $row) {
      $mbRelationByProjectId[$row['project_id']] = $row;
      $mbRelationByPrimaryProjectId[$row['primary_project_id']][$row['project_id']] = $row;
    }

    // Process and group the data
    $groupedData = [];
    foreach ($projectListData as &$record) {
      $projectId = $record['project_id'];
      $vName = $record['vName'] ?: 'Unknown Vendor';
      
      // Add version control data
      if (array_key_exists($projectId, $versionControlArr)) {
        $filteredVersionData = [];
        foreach ($versionControlArr[$projectId] as $versionRecord) {
          if ($versionRecord['phase_name'] !== $record['phName']) {
            $filteredVersionData[] = [
              'phaseName' => $versionRecord['phase_name'],
              'versionName' => $versionRecord['version_name']
            ];
          }
        }
        $record['versionData'] = $filteredVersionData;
      } else {
        $record['versionData'] = [];
      }
      
      // Initialize vendor group if not exists
      if (!isset($groupedData[$vName])) {
        $groupedData[$vName] = [];
      }
      
      // Create filtered row with sanitized data
      $filteredRow = [
        'vendorId' => (int)$record['vID'],
        'projectId' => (int)$record['project_id'],
        'projectName' => html_entity_decode($record['project_name'] ?? '', ENT_QUOTES, 'UTF-8'),
        'isEnabled' => (bool)$record['is_enabled'],
        'bandId' => (int)($record['bID'] ?? 0),
        'bandName' => htmlspecialchars($record['bName'] ?? '', ENT_QUOTES, 'UTF-8'),
        'deviceLeadId' => (int)($record['ppID'] ?? 0),
        'deviceLead' => htmlspecialchars($record['ppName'] ?? '', ENT_QUOTES, 'UTF-8'),
        'phaseName' => htmlspecialchars($record['phName'] ?? '', ENT_QUOTES, 'UTF-8'),
        'versionName' => htmlspecialchars($record['verName'] ?? '', ENT_QUOTES, 'UTF-8'),
        'completedPhase' => $record['versionData'],
        'isMultiBand' => (
          isset($mbRelationByProjectId[$projectId]) || 
          isset($mbRelationByPrimaryProjectId[$projectId])
        )
      ];
      
      $groupedData[$vName][] = $filteredRow;
    }
    
    // Create the API response
    $filtersApplied = [];
    if ($params['inactive'] !== 1) {
      $filtersApplied[] = 'enabled_projects_only';
    }
    if ($params['show_years'] > 0) {
      $filtersApplied[] = 'last_' . $params['show_years'] . '_years';
    }
    
    $response = [
      'success' => true,
      'message' => 'Projects retrieved successfully',
      'data' => $groupedData,
      'meta' => [
        'total_vendors' => count($groupedData),
        'total_projects' => count($projectListData),
        'timestamp' => date('c'),
        'filters_applied' => $filtersApplied,
        'api_version' => '2.0'
      ]
    ];
    
  } catch (Exception $e) {
    error_log("Database query error: " . $e->getMessage());
    returnError('Database operation failed', 'DATABASE_ERROR', 500);
  }

  try {
    // Set security headers
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    
    $json = json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
    if ($json === false) {
      throw new Exception('JSON encoding failed: ' . json_last_error_msg());
    }
    
    echo $json;
    
  } catch (Exception $e) {
    returnError('Response encoding failed', 'JSON_ENCODING_ERROR', 500);
  }
?>