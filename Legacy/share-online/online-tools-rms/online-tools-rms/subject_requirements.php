<?php
include("configuration.php"); 
require_once("database/database.php");

//start session
Start_Session();

//check if session is active
CheckSession();

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

#generate new CSRF token
create_csrf_token();

//Validation Projects->Validation Tool

//connect to DB
$DB = new mysqli($server,$DBusername, $DBpassword,$DBname, $DBPort);
$DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);

//--------------------------------------------------------------------
// toMagicQuoteString
// Converting all \r\n (Windows return chars) to \n (linux)
// Checking for magic quote string
//--------------------------------------------------------------------
function toMagicQuoteString ($s) {
	//Magic code off
	//if (!get_magic_quotes_gpc()) { 
		return str_replace("\r\n", "\n", trim($s));
	//} 
	//Magic code on
	//else { 
	//	return str_replace("\r\n", "\n", addslashes(trim($s)));
	//}
}

function parseDelimitedIdList($rawValue) {
	$ids = [];
	if (!is_string($rawValue) || $rawValue === '') {
		return $ids;
	}

	$parts = explode(',', trim($rawValue, ','));
	foreach ($parts as $part) {
		$id = (int)$part;
		if ($id > 0) {
			$ids[$id] = true;
		}
	}

	return array_keys($ids);
}

function parseWrappedIdList($rawValue) {
	$ids = [];
	if (!is_string($rawValue) || $rawValue === '') {
		return $ids;
	}

	if (preg_match_all('/\d+/', $rawValue, $matches)) {
		foreach ($matches[0] as $match) {
			$id = (int)$match;
			if ($id > 0) {
				$ids[$id] = true;
			}
		}
	}

	return array_keys($ids);
}

function getExternalRequirementUsageLookup($subjectId) {
	global $rms_req_table;
	global $DB_SECURE;

	static $cache = [];
	$cacheKey = (int)$subjectId;
	if (isset($cache[$cacheKey])) {
		return $cache[$cacheKey];
	}

	$sqlSELECT = "
		SELECT external_requirement, version
		FROM " . $rms_req_table . "
		WHERE subject_id = ?";

	$result = $DB_SECURE->query($sqlSELECT, [$cacheKey], "i");
	$rows = $result->findAll();

	$usageLookup = [];
	foreach ($rows as $row) {
		$extIds = parseWrappedIdList($row['external_requirement']);
		if (count($extIds) === 0) {
			continue;
		}

		$versionIds = parseDelimitedIdList($row['version']);
		if (count($versionIds) === 0) {
			continue;
		}

		foreach ($extIds as $extId) {
			if (!isset($usageLookup[$extId])) {
				$usageLookup[$extId] = [];
			}

			foreach ($versionIds as $versionId) {
				$usageLookup[$extId][$versionId] = true;
			}
		}
	}

	$cache[$cacheKey] = $usageLookup;
	return $usageLookup;
}

function getDiagramUsageLookup($subjectId) {
	global $rms_req_table;
	global $DB_SECURE;

	static $cache = [];
	$cacheKey = (int)$subjectId;
	if (isset($cache[$cacheKey])) {
		return $cache[$cacheKey];
	}

	$sqlSELECT = "
		SELECT diagram, version
		FROM " . $rms_req_table . "
		WHERE subject_id = ?";

	$result = $DB_SECURE->query($sqlSELECT, [$cacheKey], "i");
	$rows = $result->findAll();

	$usageLookup = [];
	foreach ($rows as $row) {
		$diagramIds = parseWrappedIdList($row['diagram']);
		if (count($diagramIds) === 0) {
			continue;
		}

		$versionIds = parseDelimitedIdList($row['version']);
		if (count($versionIds) === 0) {
			continue;
		}

		foreach ($diagramIds as $diagramId) {
			if (!isset($usageLookup[$diagramId])) {
				$usageLookup[$diagramId] = [];
			}

			foreach ($versionIds as $versionId) {
				$usageLookup[$diagramId][$versionId] = true;
			}
		}
	}

	$cache[$cacheKey] = $usageLookup;
	return $usageLookup;
}

function getVersionDisplayNameLookup() {
	global $rms_version_table;
	global $DB_SECURE;

	static $versionDisplayLookup = null;
	if ($versionDisplayLookup !== null) {
		return $versionDisplayLookup;
	}

	$sqlSELECT = "
		SELECT ver_id, display_name
		FROM " . $rms_version_table . "
		ORDER BY ver_id";

	$result = $DB_SECURE->query($sqlSELECT);
	$rows = $result->findAll();

	$versionDisplayLookup = [];
	foreach ($rows as $row) {
		$versionDisplayLookup[(int)$row['ver_id']] = $row['display_name'];
	}

	return $versionDisplayLookup;
}

function buildVersionDisplayListFromIdSet($versionIdSet, $versionDisplayLookup) {
	if (!is_array($versionIdSet) || count($versionIdSet) === 0) {
		return "N/A";
	}

	$versionIds = array_keys($versionIdSet);
	sort($versionIds, SORT_NUMERIC);

	$versionNames = [];
	foreach ($versionIds as $versionId) {
		$versionId = (int)$versionId;
		if (isset($versionDisplayLookup[$versionId]) && $versionDisplayLookup[$versionId] !== '') {
			$versionNames[] = $versionDisplayLookup[$versionId];
		}
	}

	if (count($versionNames) === 0) {
		return "N/A";
	}

	return implode(", ", $versionNames);
}

function renderReqDetailContent($reqId, $subjectName, $compareRow = null, $showDiffMarkers = false) {
	global $rms_req_table;
	global $rms_external_requirement_table;
	global $rms_diagram_table;
	global $rms_version_table;
	global $user_table;
	global $DB_SECURE;

	$sqlSELECT = "
		SELECT req.*, user.display_name AS modifier_name
		FROM " . $rms_req_table . " AS req
		LEFT JOIN " . $user_table . " AS user ON user.user_id = req.modified_by
		WHERE req.req_id = ?";

	$resultReq = $DB_SECURE->query($sqlSELECT, [(int)$reqId], "i");
	$rowReq = $resultReq->findOne();

	if (!$rowReq) {
		return "<div style='padding-left: 10px; padding-bottom: 10px;'>Requirement details are unavailable.</div>";
	}

	$modifierName = ($rowReq['modifier_name'] === '') ? 'N/A' : $rowReq['modifier_name'];
	$showInternalCommentDiff = false;
	$showExternalRequirementDiff = false;
	$showVisualAidDiff = false;
	if ($showDiffMarkers && is_array($compareRow)) {
		$showInternalCommentDiff = toMagicQuoteString((string)$rowReq['internal_comment']) != toMagicQuoteString((string)$compareRow['internal_comment']);
		$showExternalRequirementDiff = (string)$rowReq['external_requirement'] != (string)$compareRow['external_requirement'];
		$showVisualAidDiff = (string)$rowReq['diagram'] != (string)$compareRow['diagram'];
	}

	$output = "";
	$output .= "<div style='padding-top: 10px;padding-bottom: 10px;'>";
	$output .= "<span class='separator' style='padding-left: 10px;'>Version</span> " . $rowReq['req_version'];
	$output .= "<span class='separator' style='padding-left: 50px;'>Last Modified:</span> " . $rowReq['last_modified'];
	$output .= "<span class='separator' style='padding-left: 50px;'>Modified By:</span> " . $modifierName;
	$output .= "</div>";

	$output .= "<div style='padding-left: 10px; width: 100%;padding-bottom: 10px;'><span class='separator'>Internal Comment";
	if ($showInternalCommentDiff) {
		$output .= " <span style='color: red;'>&lowast;</span>";
	}
	$output .= "</span> ";
	$output .= ($rowReq['internal_comment'] !== null && $rowReq['internal_comment'] !== '')
		? nl2br($rowReq['internal_comment'])
		: "N/A";
	$output .= "</div>";

	$output .= "<div style='padding-left: 10px; width: 100%;padding-bottom: 10px;'><span class='separator'>External Requirement";
	if ($showExternalRequirementDiff) {
		$output .= " <span style='color: red;'>&lowast;</span>";
	}
	$output .= "</span> ";
	$extIds = parseWrappedIdList($rowReq['external_requirement']);
	if (count($extIds) > 0) {
		$placeholders = implode(',', array_fill(0, count($extIds), '?'));
		$sqlSELECT = "
			SELECT ext_id, subject_ref_id, version
			FROM " . $rms_external_requirement_table . "
			WHERE ext_id IN (" . $placeholders . ")
			ORDER BY subject_ref_id";

		$resultExt = $DB_SECURE->query($sqlSELECT, $extIds, str_repeat('i', count($extIds)));
		$rowsExt = $resultExt->findAll();
		if (count($rowsExt) > 0) {
			$extLinks = [];
			foreach ($rowsExt as $rowExt) {
				$extLinks[] = "<div style='display: inline;cursor: pointer;font-weight: bold;text-decoration:underline; color: #0000CC;' id='showExt-" . $rowExt['ext_id'] . "'>" . $subjectName . "-Ex-" . $rowExt['subject_ref_id'] . " (Ver." . $rowExt['version'] . ")</div>";
			}
			$output .= implode(', ', $extLinks);
		}
		else {
			$output .= "N/A";
		}
	}
	else {
		$output .= "N/A";
	}
	$output .= "</div>";

	$output .= "<div style='padding-left: 10px; width: 100%;padding-bottom: 10px;'><span class='separator'>Visual Aids";
	if ($showVisualAidDiff) {
		$output .= " <span style='color: red;'>&lowast;</span>";
	}
	$output .= "</span> ";
	$diagramIds = parseWrappedIdList($rowReq['diagram']);
	if (count($diagramIds) > 0) {
		$placeholders = implode(',', array_fill(0, count($diagramIds), '?'));
		$sqlSELECT = "
			SELECT diagram_id, subject_ref_id, version
			FROM " . $rms_diagram_table . "
			WHERE diagram_id IN (" . $placeholders . ")
			ORDER BY subject_ref_id";

		$resultDiagram = $DB_SECURE->query($sqlSELECT, $diagramIds, str_repeat('i', count($diagramIds)));
		$rowsDiagram = $resultDiagram->findAll();
		if (count($rowsDiagram) > 0) {
			$diagramLinks = [];
			foreach ($rowsDiagram as $rowDiagram) {
				$diagramLinks[] = "<div style='display: inline;cursor: pointer;font-weight: bold;text-decoration:underline; color: #0000CC;' id='showDia-" . $rowDiagram['diagram_id'] . "'>" . $subjectName . "-VA-" . $rowDiagram['subject_ref_id'] . " (Ver." . $rowDiagram['version'] . ")</div>";
			}
			$output .= implode(', ', $diagramLinks);
		}
		else {
			$output .= "N/A";
		}
	}
	else {
		$output .= "N/A";
	}
	$output .= "</div>";

	$output .= "<div style='padding-left: 10px; width: 100%;padding-bottom: 10px;'><span class='separator'>Used In Versions</span> ";
	$versionIds = parseDelimitedIdList($rowReq['version']);
	if (count($versionIds) > 0) {
		sort($versionIds, SORT_NUMERIC);
		$placeholders = implode(',', array_fill(0, count($versionIds), '?'));
		$sqlSELECT = "
			SELECT display_name
			FROM " . $rms_version_table . "
			WHERE ver_id IN (" . $placeholders . ")
			ORDER BY ver_id";

		$resultVersion = $DB_SECURE->query($sqlSELECT, $versionIds, str_repeat('i', count($versionIds)));
		$rowsVersion = $resultVersion->findAll();
		if (count($rowsVersion) > 0) {
			$versionNames = [];
			foreach ($rowsVersion as $rowVersion) {
				$versionNames[] = $rowVersion['display_name'];
			}
			$output .= implode(', ', $versionNames);
		}
		else {
			$output .= "N/A";
		}
	}
	else {
		$output .= "N/A";
	}
	$output .= "</div>";

	return $output;
}

?>
<div id="validationSummary">
  <div id="content-list-wrapper">
    <div id="content-list">
      <table class="status_table" cellspacing="0">
        <tr>
          <td id="update_status" class="update_status" style="display: none;" colspan="3"></td>
		  <input type='hidden' id='token' value='<?php echo $_SESSION['csrf_token'];?>' />
        </tr>
      </table>
      <?php
			//get tcg_sub display name
			$sqlSELECT = "
				SELECT display_name 
				FROM " . $rms_subject_table . "
				WHERE subject_id = ?";
		
			$sqlParams = [(int)$_POST['tcg_subject']];
			$sqlParamsType = "i";
		
			$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
			$row = $result->findOne();
							
			$testAreaName = $row['display_name'];
			echo "<div id='subject_name' style='display: none;'>". $testAreaName ."</div>";
												
			//ver id (hidden)
			echo "<div id='ver_id' style='display: none;'>". (int)$_POST['ver_id'] ."</div>";
			//tcg subject id (hidden)
			echo "<div id='tcg_subject_id' style='display: none;'>". (int)$_POST['tcg_subject'] ."</div>";
			
			//req id (hidden)
			if (isset($_POST['req_id']) AND $_POST['req_id'] != 0) {
				//req id (hidden)
				//check if this is the latest version of the req
				$sqlSELECT = "
					SELECT subject_ref_id, req_version 
					FROM " . $rms_req_table . "
					WHERE req_id = ?";
			
				$sqlParams = [(int)$_POST['req_id']];
				$sqlParamsType = "i";
			
				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$row = $result->findOne();
				
				$origSubRefID = $row['subject_ref_id'];
				$origVersion = $row['req_version'];
				
				$sqlSELECT = "
					SELECT req_id, req_version 
					FROM " . $rms_req_table . "
					WHERE subject_id = ? 
					AND subject_ref_id = ? 
					ORDER BY req_version DESC";
			
				$sqlParams = [
					(int)$_POST['tcg_subject'],
					$origSubRefID
				];
				$sqlParamsType = "ii";
			
				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$row = $result->findOne();

				$req_id = $row['req_id'];
			}
			else
				$req_id = 0;
			echo "<div id='req_id' style='display: none;'>". $req_id ."</div>";
			
			//ext id
			if (isset($_POST['ext_req_id']) && $_POST['ext_req_id'] != 0) {
				$sqlSELECT = "
					SELECT subject_ref_id, version 
					FROM " . $rms_external_requirement_table . "
					WHERE ext_id = ?";
		
				$sqlParams = [(int)$_POST['ext_req_id']];
				$sqlParamsType = "i";
		
				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$row = $result->findOne();
		
				$origSubRefID = $row['subject_ref_id'];
				$origVersion = $row['version'];
		
				$sqlSELECT = "
					SELECT ext_id, version 
					FROM " . $rms_external_requirement_table . "
					WHERE subject_id = ? 
					AND subject_ref_id = ? 
					ORDER BY version DESC";
		
				$sqlParams = [
					(int)$_POST['tcg_subject'],
					$origSubRefID
				];
				$sqlParamsType = "ii";
		
				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$row = $result->findOne();
		
				$ext_req_id = $row['ext_id'];
			}
			else 
				$ext_req_id = 0;
			echo "<div id='ext_req_id' style='display: none;'>". $ext_req_id ."</div>";
			echo "<div id='header_id' style='display: none;'>". (isset($_POST['header_id']) ? (int)$_POST['header_id'] : 0) ."</div>";
			if (isset($_POST['diagram_id']) && $_POST['diagram_id'] != 0) {
				$sqlSELECT = "
					SELECT subject_ref_id, version 
					FROM " . $rms_diagram_table . "
					WHERE diagram_id = ?";
		
				$sqlParams = [(int)$_POST['diagram_id']];
				$sqlParamsType = "i";
		
				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$row = $result->findOne();
		
				$origSubRefID = $row['subject_ref_id'];
				$origVersion = $row['version'];
		
				$sqlSELECT = "
					SELECT diagram_id, version 
					FROM " . $rms_diagram_table . "
					WHERE subject_id = ? 
					AND subject_ref_id = ? 
					ORDER BY version DESC";
		
				$sqlParams = [
					(int)$_POST['tcg_subject'],
					$origSubRefID
				];
				$sqlParamsType = "ii";
		
				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$row = $result->findOne();
		
				$latestDiagramID = $row['diagram_id'];
			}
			else 
				$latestDiagramID = 0;
			echo "<div id='diagram_id' style='display: none;'>". $latestDiagramID ."</div>";
			
			//function to output requirement under specific header id
			function get_requirement ($headerID,$tcgSub,$tcgSubName,$bullet_parent_id,$indent_lvl,$checkReqVer) {
				global $rms_req_table;
				global $rms_req_level_table;
				//global $rms_issue_level_table;
				global $category_table;
				global $brand_table;
				global $rms_version_table;
				global $rms_external_requirement_table;
				global $testAreaName;
				global $rms_diagram_table;
				global $user_table;
				global $DB;
				global $DB_SECURE;

				static $categoryRowsCache = null;
				static $brandRowsCache = null;
				static $versionLookupCache = null;
				static $activeVersionIdsCache = null;
				static $selectedVersionNameCache = null;
				static $latestReqVersionByRefCache = [];
				static $minReqVersionByRefCache = [];
				static $reqSiblingIdsByReqIdCache = [];
				static $activeVersionIdsByReqRefCache = [];

				$selectedVerId = isset($_POST['ver_id']) ? (int)$_POST['ver_id'] : 0;

				if ($categoryRowsCache === null) {
					$sqlSELECT = "
						SELECT device_category_id, display_name 
						FROM " . $category_table . "
						ORDER BY device_category_id";

					$resultCategoryCache = $DB_SECURE->query($sqlSELECT);
					$categoryRowsCache = $resultCategoryCache->findAll();
				}

				if ($brandRowsCache === null) {
					$sqlSELECT = "
						SELECT brand_id, display_name 
						FROM " . $brand_table . "
						ORDER BY brand_id";

					$resultBrandCache = $DB_SECURE->query($sqlSELECT);
					$brandRowsCache = $resultBrandCache->findAll();
				}

				if ($versionLookupCache === null) {
					$sqlSELECT = "
						SELECT ver_id, display_name, status 
						FROM " . $rms_version_table . "
						ORDER BY ver_id";

					$resultVersionCache = $DB_SECURE->query($sqlSELECT);
					$rowsVersionCache = $resultVersionCache->findAll();

					$versionLookupCache = [];
					$activeVersionIdsCache = [];
					foreach ($rowsVersionCache as $rowVersionCache) {
						$versionId = (int)$rowVersionCache['ver_id'];
						$versionLookupCache[$versionId] = $rowVersionCache['display_name'];
						if ((int)$rowVersionCache['status'] === 1) {
							$activeVersionIdsCache[$versionId] = true;
						}
					}
				}

				if ($selectedVersionNameCache === null) {
					$selectedVersionNameCache = '';
					if ($selectedVerId > 0 && isset($versionLookupCache[$selectedVerId])) {
						$selectedVersionNameCache = $versionLookupCache[$selectedVerId];
					}
				}

				$latestVersionCacheKey = (int)$tcgSub . ':' . $selectedVerId;
				if (!isset($latestReqVersionByRefCache[$latestVersionCacheKey])) {
					$sqlSELECT = "
						SELECT subject_ref_id, req_version, version
						FROM " . $rms_req_table . "
						WHERE subject_id = ?";

					$sqlParams = [(int)$tcgSub];
					$sqlParamsType = "i";

					$resultVersionMap = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
					$rowsVersionMap = $resultVersionMap->findAll();

					$latestReqVersionByRef = [];
					foreach ($rowsVersionMap as $rowVersionMap) {
						$refId = (int)$rowVersionMap['subject_ref_id'];
						$reqVersion = (int)$rowVersionMap['req_version'];

						if ($selectedVerId > 0 && strpos($rowVersionMap['version'], ',' . $selectedVerId . ',') === false) {
							continue;
						}

						if (!isset($latestReqVersionByRef[$refId]) || $reqVersion > $latestReqVersionByRef[$refId]) {
							$latestReqVersionByRef[$refId] = $reqVersion;
						}
					}

					$latestReqVersionByRefCache[$latestVersionCacheKey] = $latestReqVersionByRef;
				}

				$latestReqVersionByRef = $latestReqVersionByRefCache[$latestVersionCacheKey];

				$minVersionCacheKey = (int)$tcgSub;
				if (!isset($minReqVersionByRefCache[$minVersionCacheKey])) {
					$sqlSELECT = "
						SELECT subject_ref_id, MIN(req_version) AS min_req_version
						FROM " . $rms_req_table . "
						WHERE subject_id = ?
						GROUP BY subject_ref_id";

					$resultMinVersionMap = $DB_SECURE->query($sqlSELECT, [(int)$tcgSub], "i");
					$rowsMinVersionMap = $resultMinVersionMap->findAll();

					$minReqVersionByRef = [];
					foreach ($rowsMinVersionMap as $rowMinVersionMap) {
						$minReqVersionByRef[(int)$rowMinVersionMap['subject_ref_id']] = (int)$rowMinVersionMap['min_req_version'];
					}

					$minReqVersionByRefCache[$minVersionCacheKey] = $minReqVersionByRef;
				}

				$minReqVersionByRef = $minReqVersionByRefCache[$minVersionCacheKey];

				$siblingCacheKey = (int)$tcgSub;
				if (!isset($reqSiblingIdsByReqIdCache[$siblingCacheKey])) {
					$sqlSELECT = "
						SELECT req_id, subject_ref_id
						FROM " . $rms_req_table . "
						WHERE subject_id = ?";

					$resultSiblingMap = $DB_SECURE->query($sqlSELECT, [(int)$tcgSub], "i");
					$rowsSiblingMap = $resultSiblingMap->findAll();

					$reqIdsBySubjectRef = [];
					foreach ($rowsSiblingMap as $rowSiblingMap) {
						$refId = (int)$rowSiblingMap['subject_ref_id'];
						$reqId = (int)$rowSiblingMap['req_id'];
						if (!isset($reqIdsBySubjectRef[$refId])) {
							$reqIdsBySubjectRef[$refId] = [];
						}
						$reqIdsBySubjectRef[$refId][] = $reqId;
					}

					$reqSiblingIdsByReqId = [];
					foreach ($reqIdsBySubjectRef as $reqIds) {
						foreach ($reqIds as $reqId) {
							$reqSiblingIdsByReqId[$reqId] = $reqIds;
						}
					}

					$reqSiblingIdsByReqIdCache[$siblingCacheKey] = $reqSiblingIdsByReqId;
				}

				$reqSiblingIdsByReqId = $reqSiblingIdsByReqIdCache[$siblingCacheKey];

				$activeReqVersionCacheKey = (int)$tcgSub;
				if (!isset($activeVersionIdsByReqRefCache[$activeReqVersionCacheKey])) {
					$sqlSELECT = "
						SELECT subject_ref_id, version
						FROM " . $rms_req_table . "
						WHERE subject_id = ?";

					$resultActiveVersionMap = $DB_SECURE->query($sqlSELECT, [(int)$tcgSub], "i");
					$rowsActiveVersionMap = $resultActiveVersionMap->findAll();

					$activeVersionIdsByReqRef = [];
					foreach ($rowsActiveVersionMap as $rowActiveVersionMap) {
						$refId = (int)$rowActiveVersionMap['subject_ref_id'];
						if (!isset($activeVersionIdsByReqRef[$refId])) {
							$activeVersionIdsByReqRef[$refId] = [];
						}

						$versionIds = parseDelimitedIdList($rowActiveVersionMap['version']);
						foreach ($versionIds as $versionId) {
							if (isset($activeVersionIdsCache[$versionId])) {
								$activeVersionIdsByReqRef[$refId][$versionId] = true;
							}
						}
					}

					$activeVersionIdsByReqRefCache[$activeReqVersionCacheKey] = $activeVersionIdsByReqRef;
				}

				$activeVersionIdsByReqRef = $activeVersionIdsByReqRefCache[$activeReqVersionCacheKey];
				
				$allParentIDArray = [];
				$queryParams = [];
				$queryParamsType = "";
				if ($checkReqVer == 0) {	//return all requirements within same header
					if ($indent_lvl > 0) {
						$parentReqId = (int)$bullet_parent_id;
						if (isset($reqSiblingIdsByReqId[$parentReqId]) && count($reqSiblingIdsByReqId[$parentReqId]) > 0) {
							$allParentID = " (";
							foreach ($reqSiblingIdsByReqId[$parentReqId] as $siblingReqId) {
								$allParentIDArray[] = (int)$siblingReqId;
								$allParentID = $allParentID . " req.bullet_parent_id = " . (int)$siblingReqId . " OR ";
							}
							$allParentID = substr($allParentID, 0, -3) . ") ";
						}
						else {
							$allParentID = " (req.bullet_parent_id = 0) ";
						}
					}

					//look for requirements under this header
					$sqlSELECT = "SELECT req.*, reqLvl.display_name AS reqLevelName, user.display_name AS modifier_name FROM ". $rms_req_table ." AS req";
					$sqlSELECT = $sqlSELECT. " LEFT JOIN ". $user_table ." AS user ON user.user_id=req.modified_by";
					$sqlSELECT = $sqlSELECT. " LEFT JOIN ". $rms_req_level_table ." AS reqLvl ON reqLvl.req_level_id=req.req_level";
					//$sqlSELECT = $sqlSELECT. " LEFT JOIN ". $rms_issue_level_table ." AS il ON il.issue_level_id=req.issue_level";
					$sqlSELECT = $sqlSELECT. " WHERE req.subject_id=". $tcgSub;
					if ($indent_lvl == 0) {
						$sqlSELECT = $sqlSELECT. " AND req.header_id=". $headerID;
						$sqlSELECT = $sqlSELECT. " AND req.bullet_parent_id=". $bullet_parent_id;
					}
					else {
						$sqlSELECT = $sqlSELECT. " AND ". $allParentID;
					}
					
					$sqlSELECT = $sqlSELECT. " ORDER BY bullet_index, req.subject_ref_id, req_version DESC";

				} else {	//return requirements with the same subject_ref_id
					$sqlSELECT = "SELECT req.*, reqLvl.display_name AS reqLevelName FROM ". $rms_req_table ." AS req";
					$sqlSELECT = $sqlSELECT. " LEFT JOIN ". $rms_req_level_table ." AS reqLvl ON reqLvl.req_level_id=req.req_level";
					$sqlSELECT = $sqlSELECT. " WHERE req.req_id = ?";
					$resultTemp = $DB_SECURE->query($sqlSELECT, [(int)$checkReqVer], "i");
					$rowTemp = $resultTemp->findOne();
					$rowLatest = $rowTemp;
					
					$newestVer_subject_ref_id = $rowTemp['subject_ref_id'];
					$newestVer_req_version = $rowTemp['req_version'];
					
					//get all previous versions of the same requirement
					$sqlSELECT = "SELECT req.*, reqLvl.display_name AS reqLevelName, user.display_name AS modifier_name FROM ". $rms_req_table ." AS req";
					$sqlSELECT = $sqlSELECT. " LEFT JOIN ". $user_table ." AS user ON user.user_id=req.modified_by";
					$sqlSELECT = $sqlSELECT. " LEFT JOIN ". $rms_req_level_table ." AS reqLvl ON reqLvl.req_level_id=req.req_level";
					$sqlSELECT = $sqlSELECT. " WHERE req.subject_id = ? AND req.subject_ref_id = ? AND req.req_id <> ?";
					$sqlSELECT = $sqlSELECT. " ORDER BY req.req_version DESC";
					$sqlParams = [
						(int)$tcgSub,
						(int)$newestVer_subject_ref_id,
						(int)$checkReqVer
					];
					$sqlParamsType = "iii";
					
				}

				if ($checkReqVer == 0) {
					$result2 = $DB_SECURE->query($sqlSELECT);
				}
				else {
					$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				}
				$rowsReq = $result2->findAll();
				$req_count = count($rowsReq);

				if ($checkReqVer == 0) {
					$prevSubRefID = '';
					$prevReqID = '';
				}
				else {
					$prevSubRefID = $newestVer_subject_ref_id;
					$prevReqID = $checkReqVer;
				}
				$parentBulletID=0;
				if ($req_count > 0) {		
					foreach($rowsReq as $row2){
					
						//look for newer versions
						$countNewer=0;
						if ($checkReqVer == 0) {
							$currentRefId = (int)$row2['subject_ref_id'];
							$currentReqVersion = (int)$row2['req_version'];
							if (isset($latestReqVersionByRef[$currentRefId]) && $currentReqVersion < $latestReqVersionByRef[$currentRefId]) {
								$countNewer = 1;
							}
						}
						
						
						if ($selectedVerId > 0 AND $prevSubRefID != $row2['subject_ref_id'] AND strpos($row2['version'],','.$selectedVerId.',') === false) {
							//this requirement is not used in this version, use this clause as a place holder for now
							//echo $row2['subject_ref_id']."=".$prevSubRefID."::".$prevReqID.",ver=". $row2['req_version']." ";
						}
						elseif ($countNewer > 0 AND $checkReqVer==0) {
							//this requirement has already been displayed under other header group. Do not need to display it under this header
							//use this as a place holder for now.
						}
						else {
							$newSubRefID = $row2['subject_ref_id']; 
							$startNewRow = false;
							if ($newSubRefID != $prevSubRefID) { 
								$startNewRow = true;
								$parentBulletID = $row2['req_id'];

							}
						
							echo "<tr";
							if (!$startNewRow)
								echo " class='subRefID-". $prevReqID ."' style='display: none;'";
							echo ">";
							echo "<td id='rowStart-". $row2['req_id'] ."' class='center_l req_id' ";
							if (!$startNewRow) {
								echo " rowspan='2' style='background-color: #EDF9E1;border-right: 0px;border-left: 1px solid #ccc'";
							}
							echo "style='border-right: 0;border-left: 1px solid #ccc;'>&nbsp;</td>";
							//requirement ID
							echo "<td id='rowSubRefID-". $row2['req_id'] ."' class='even req_id'";
							if (!$startNewRow) {
								echo " rowspan='2' style='background-color: #EDF9E1;'";
							}
							echo ">";
							if ($startNewRow)
								echo $tcgSubName ."-".$row2['subject_ref_id'];
							else
								echo "Ver.". $row2['req_version'];
							echo "</td>";				
							//specification
							echo "<td class='even req' style='padding: 5px;'>";
							if (!$startNewRow AND toMagicQuoteString($row2['requirement_description']) != toMagicQuoteString($rowLatest['requirement_description']))
								echo "<span style='color: red;'>&lowast;</span> ";
							if ($indent_lvl > 0) {
								$printBullet = false;
								if ($row2['format_id'] == 2 ) {
									$bulletPrint ='&bull;';
									$printBullet = true;
								}
								elseif ($row2['format_id'] == 3) {
									$bulletPrint = $row2['bullet_index'].")";
									$printBullet = true;
								}
								
								if ($printBullet) {
									echo "<div style='display: inline; padding-left: ". (($indent_lvl-1)*20+10) ."px;padding-right: 5px;'>".$bulletPrint."</div>";
								}
								
							}
							
							echo nl2br(htmlspecialchars($row2['requirement_description'], ENT_QUOTES, 'UTF-8')) ."</td>";								
							//requirement level
							echo "<td class='even req' style='text-align: center;'>";
							if (!$startNewRow AND $row2['req_level'] != $rowLatest['req_level'])
								echo "<span style='color: red;'>*</span> ";
							echo htmlspecialchars($row2['reqLevelName'], ENT_QUOTES, 'UTF-8') ."</td>";
							//device category
							foreach ($categoryRowsCache as $row3) {
								echo "<td class='even req' style='text-align: center;'>";
								
								$categoryPattern = "::" . $row3['device_category_id'] . "::";
								$diff = false;

								if (!$startNewRow) {
									$existsInCurrent = strpos($row2['device_category'], $categoryPattern) !== false;
									$existsInLatest = strpos($rowLatest['device_category'], $categoryPattern) !== false;

									if ($existsInCurrent && !$existsInLatest) {
										$diff = true;
									}
									
									if (!$diff && !$existsInCurrent && $existsInLatest) {
										$diff = true;
									}
								}
								
								if ($diff) {
									echo "<span style='color: red;'>*</span> ";
								}
								
								if (strpos($row2['device_category'], $categoryPattern) !== false) {
									echo substr($row3['display_name'], 0, 1);
								}
								echo "</td>";
							}
										
							//brands
							$inBrand = '';
							echo "<td class='even req' style='text-align: center;'>";
							if (!$startNewRow AND $row2['brands'] != $rowLatest['brands'])
								echo "<span style='color: red;'>*</span> ";
							foreach($brandRowsCache as $row3){
								if (strpos($row2['brands'],"::".$row3['brand_id']."::") !== false) {
									$inBrand = $inBrand. substr($row3['display_name'],0,1) .", ";
								}
							}
							echo substr($inBrand,0,-2);
							echo "</td>";
											
							//exclude from CM
							echo "<td class='even req' style='text-align: center;'>";
							if (!$startNewRow AND $row2['exclude_from_cm'] != $rowLatest['exclude_from_cm'])
								echo "<span style='color: red;'>*</span> ";
								if ($row2['exclude_from_cm']==1)
									echo "C";
							echo "</td>";
							
							//exclude from Spec
							echo "<td class='even req' style='text-align: center;'>";
							if (!$startNewRow AND $row2['exclude_from_spec'] != $rowLatest['exclude_from_spec'])
								echo "<span style='color: red;'>*</span> ";
								if ($row2['exclude_from_spec']==1)
									echo "S";
							echo "</td>";
							
							//Included version
							echo "<td class='even req' ";
							if (!$startNewRow)
								echo " colspan='2' style='text-align: center;border-right: 0px;'";
							else
								echo " style='text-align: center;'";
							echo ">";
								if ($startNewRow) {
									//if current display is for 'all versions', then display all versions attached to this requirement
									//if current display is for 'specific version', then display only specific version name
									
									if ($_POST['ver_id'] == 0) {	//display all attached versions
										$versionIdSet = [];
										foreach (parseDelimitedIdList($row2['version']) as $versionId) {
											$versionIdSet[$versionId] = true;
										}

										$currentReqRefId = (int)$row2['subject_ref_id'];
										if (isset($activeVersionIdsByReqRef[$currentReqRefId])) {
											foreach ($activeVersionIdsByReqRef[$currentReqRefId] as $activeVersionId => $_unused) {
												$versionIdSet[(int)$activeVersionId] = true;
											}
										}

										ksort($versionIdSet);
										$versionNames = [];
										foreach (array_keys($versionIdSet) as $versionId) {
											if (isset($versionLookupCache[$versionId])) {
												$versionNames[] = $versionLookupCache[$versionId];
											}
										}

										echo implode(", ", $versionNames);
									}
									else {	//display only the current viewing version
										echo $selectedVersionNameCache;
									}
								}
							echo "</td>";
																
							if ($startNewRow) {
								//view/develop requirements button
								echo "<td class='even'>";	
									//view req details button											
									echo "<div id='viewReqDetail-". $row2['req_id'] ."' style='padding-left: 15px;cursor: pointer;float: left;'>";
										echo "[+]";	
									echo "</div>";
													
									//hide req details button											
									echo "<div id='hideReqDetail-". $row2['req_id'] ."' style='padding-left: 15px;cursor: pointer;display: none;float: left;'>";
										echo "[-]";	
									echo "</div>";
									echo "<div style='float: right;'>";
									echo "<input type='checkbox' value='". $row2['req_id'] ."' name='selected_req' ";
										if ($row2['format_id'] == 2 OR $row2['format_id'] == 3)
											echo " disabled='disabled'";
									echo ">";
									echo "</div>";
									
								echo "</td>";
							}
							echo "<td class='center_r'>&nbsp;</td>";
							echo "</tr>";
											
							//view details
							echo "<tr id='req_details-". $row2['req_id'] ."' style='display: none;'";
							if (!$startNewRow)
								echo " class='subRefID-". $prevReqID ."' ";
							echo ">";
								echo "<td class='even req' style='padding-left: 5px;";
								if ($startNewRow)
									echo "' colspan='9'";
								else 
									echo "border-right: 0px;' colspan='10'";
								echo ">";
									
									echo "<div style='padding-top: 10px;width: 800px;'>";
										echo renderReqDetailContent((int)$row2['req_id'], $testAreaName, $rowLatest, !$startNewRow);
										
										///check if there are previous versions
										if ($startNewRow) {
											$currRefId = (int)$row2['subject_ref_id'];
											$currReqVersion = (int)$row2['req_version'];
											$hasPreviousVersions = isset($minReqVersionByRef[$currRefId]) && $currReqVersion > $minReqVersionByRef[$currRefId];
											if ($hasPreviousVersions) {
												echo "<div id='req_list_showPrev_btn-". $row2['req_id'] ."' style='float: left;padding-bottom: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;'>[+ Show Previous Versions]</div>";
												echo "<div id='req_list_hidePrev_btn-". $row2['req_id'] ."' style='float: left;padding-bottom: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;display: none;'>[- Hide Previous Versions]</div>";
											}
										}
									echo "</div>";
								echo "</td>";
								
								if ($startNewRow) {
									//buttons
									echo "<td class='even'>";
										//edit req details button											
										echo "<div id='editReqDetail-". $row2['req_id'] ."' style='cursor: pointer;padding-left: 15px;'>";
											echo "<img border='0' src='images/edit_icon.png' alt='Edit Requirement' height='20' width='20'/>";	
										echo "</div>";
									echo "</td>";
									
									$prevSubRefID = $row2['subject_ref_id'];
									$prevReqID = $row2['req_id'];
									$rowLatest = $row2;
								}
								
								echo "<td class='center_r'>&nbsp;</td>";
							echo "</tr>";
							
							
							if ($checkReqVer==0) {
								//check if there are previous versions if so, display them first, before checking for child items
								$currRefId = (int)$row2['subject_ref_id'];
								$currReqVersion = (int)$row2['req_version'];
								$hasPreviousVersions = isset($minReqVersionByRef[$currRefId]) && $currReqVersion > $minReqVersionByRef[$currRefId];
								if ($hasPreviousVersions) {
									//display previous versions rows
									get_requirement($headerID,$tcgSub,$tcgSubName,$parentBulletID,($indent_lvl+1),$row2['req_id']);
								}
								//look for children, display if exist
								get_requirement($headerID,$tcgSub,$tcgSubName,$parentBulletID,($indent_lvl+1),0);
							}
						}
					}
				}				
				
			}
			
			//function to get header levels abcde
			function get_subject_req_n_header($tcgSub,$tcgSubName,$parentID,$id_prefix,$outputType,$currentHeader,$selfHeaderID) {
				global $rms_verion_table;
				global $rms_req_table;
				global $rms_req_header_table;
				global $rms_req_level_table;
				global $brand_table;
				global $category_table;
				global $rms_multibrand_table;
				global $rms_issue_level_table;
				global $DB;
				global $DB_SECURE;
				
				//if outputType=1, output requirements that are not under any header
				if ($outputType==1 AND $parentID==0 AND $currentHeader != -1) {
					get_requirement(0,(int)$_POST['tcg_subject'],$tcgSubName,0,0,0);
				}
				$sqlSELECT = "
						SELECT * 
						FROM " . $rms_req_header_table . "
						WHERE subject_id = ? 
						AND parent_id = ?
						ORDER BY header_index";

				$sqlParams = [
						(int)$_POST['tcg_subject'],
						(int)$parentID
				];
				$sqlParamsType = "ii";

				$result = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
				$count = $result->getAffectedRows();
				$rows = $result->findAll();

				$header_counter = 1;
				//if header_id=-1 then display references only
				if ($currentHeader == -1) {
						
					echo "<tr>";
						echo "<td class='center_l' style='background-color: #eee;border: 1px solid #ccc;border-right: 0; border-top: 0;'>&nbsp;</td>";
							//Spec ID holder
							echo "<td class='reqHeader' style='border-right: 0;'></td>";
							//specification/header
							echo "<td class='reqHeader' style='border-right: 0;font-size: ";
								if ($id_prefix == "") {
									echo "13pt;";
								} 
								else {
									echo "11pt;";
								}
							echo "'>References</td>";									
							//place holder for buttons
							echo "<td class='reqHeader' style='border-right: 0;' colspan='9'>";
								//edit header button
								/*
								echo "<div id='editHeader-". $row['header_id'] ."' style='cursor: pointer;padding-right: 30px;float: right;'>";
									echo "<img width='20' height='20' border='0' alt='Edit Requirement' src='images/edit_icon.png'>";
								echo "</div>";
								*/
							echo "</td>";
																					
									
						echo "<td class='center_r reqHeader'>&nbsp;</td>";
						echo "</tr>";	
							
						//look for requirements under this header
					get_requirement(-1,(int)$_POST['tcg_subject'],$tcgSubName,0,0,0);
				}
				else if ($count > 0) {
					foreach($rows as $row){
											
						//display header ID (auto increment)	[section_id] - [header text]
						$header_id = $id_prefix.$header_counter;
						//display header text
						$header = $row['header_name'];
						
						//Output type
						//case 1 - echo header and requirements
						//case 2 - echo as drop down options
						//case 3 - echo as drop down, remove itself as a choice ($selfHeaderID)
						if ($outputType == 1) {
							//output header
							echo "<tr>";
							echo "<td class='center_l' style='background-color: #eee;border: 1px solid #ccc;border-right: 0; border-top: 0;'>&nbsp;</td>";
								//Spec ID holder
								echo "<td class='reqHeader' style='border-right: 0;'></td>";
								//specification/header
								echo "<td class='reqHeader' style='border-right: 0;font-size: ";
									if ($id_prefix == "") {
										echo "13pt;";
									} 
									else {
										echo "11pt;";
									}
								echo "'><div style='display: inline;' id='header_num-". $row['header_id'] ."'>". $header_id. "</div> - ". $header ."</td>";									
								//place holder for buttons
								echo "<td class='reqHeader' style='border-right: 0;' colspan='9'>";
									//edit header button
									echo "<div id='editHeader-". $row['header_id'] ."' style='cursor: pointer;padding-right: 30px;float: right;'>";
										echo "<img width='20' height='20' border='0' alt='Edit Requirement' src='images/edit_icon.png'>";
									echo "</div>";
								echo "</td>";
																						
								
							echo "<td class='center_r reqHeader'>&nbsp;</td>";
							echo "</tr>";	
							
							//look for requirements under this header
							get_requirement($row['header_id'],(int)$_POST['tcg_subject'],$tcgSubName,0,0,0);							
						}
						else {
							if ($outputType != 3 OR $row['header_id']!= $selfHeaderID) {
								//output drop down choices
								echo "<option value='". $row['header_id'] ."'";
									if ($currentHeader == $row['header_id'])
										echo " selected='selected'";
								echo ">". $header_id ." - ". $header ."</option>";
							}
						}
						
						/************************************************/	
						if ($outputType != 3 OR $row['header_id']!= $selfHeaderID) {
							//check if child exist
							$sqlSELECT = "
									SELECT * 
									FROM " . $rms_req_header_table . "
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
								get_subject_req_n_header($tcgSub,$tcgSubName,$row['header_id'],$new_id_prefix,$outputType,$currentHeader,$selfHeaderID);
								
							}
						}
						
						
						$header_counter++;
					}

				}
				
			}
			
			//generate CM/specs buttons
			echo "<div id='generate_choices' style='float: right;padding-top: 4px;padding-left: 5px;padding-right: 10px;'>";
				echo " for ";
				//version
				echo "<select id='generate_version_option' >";
						$sqlSELECT = "
						SELECT * 
						FROM " . $rms_version_table . "
						ORDER BY ver_id DESC";
				
				$resultVersion = $DB_SECURE->query($sqlSELECT);
				$rowsVersion = $resultVersion->findAll();
				
				foreach ($rowsVersion as $rowVersion) {
					echo "<option value='" . htmlspecialchars($rowVersion['ver_id']) . "'>" . 
							htmlspecialchars($rowVersion['display_name']) . "</option>";
				}					
				echo "</select>";
				//brands
				echo "<select id='generate_brand_option'>";
				$sqlSELECT = "SELECT * FROM " . $brand_table;

				$resultBrand = $DB_SECURE->query($sqlSELECT);
				$rowsBrand = $resultBrand->findAll();
				
				foreach ($rowsBrand as $rowBrand) {
					echo "<option value='" . htmlspecialchars($rowBrand['brand_id']) . "'>" . 
								htmlspecialchars($rowBrand['display_name']) . "</option>";
				}				
				echo "</select>";
				
				//Device Category
				echo " <select id='generate_category_option'>";
				$sqlSELECT = "SELECT * FROM " . $category_table;

				$resultCategory = $DB_SECURE->query($sqlSELECT);
				$rowsCategory = $resultCategory->findAll();
				
				foreach ($rowsCategory as $rowCategory) {
					echo "<option value='" . htmlspecialchars($rowCategory['device_category_id']) . "'>" . 
								htmlspecialchars($rowCategory['display_name']) . "</option>";
				}					
				echo "</select>";
			echo "</div>";
			echo "<div id='generateCM_Btn' style='float: right;'>";
				echo "<span class='ds' style=''>";
					echo "<span class='lsbb'>";
							echo "<input class='lsb' type='button' value='Generate CM'>";
					echo "</span>";
				echo "</span>";
			echo "</div>";
			
			echo "<div id='generateSpec_Btn' style='float: right;'>";
				echo "<span class='ds' style=''>";
					echo "<span class='lsbb'>";
							echo "<input class='lsb' type='button' value='Generate Spec'>";
					echo "</span>";
				echo "</span>";
			echo "</div>";
			echo "<div style='display: none;'>";
			echo "<form id='download_excel' action='export_cm_to_excel.php' method='POST' target='results'>";
				echo "<input id='filename_excel' type='text' name='filename_excel' />";
				echo "<input type='text' name='check' value='999' />";
			echo "</form>";
			echo "<form id='download_pdf' action='export_spec_to_pdf.php' method='POST' target='results'>";
				echo "<input id='filename_pdf' type='text' name='filename_pdf' />";
				echo "<input type='text' name='check' value='999' />";
			echo "</form>";
			echo "</div>";
			echo "<iframe id='results' name='results' style='display: none;'></iframe>";
			
			echo "<div class='clear'></div>";
			
			//tabs
			echo "<ul class='tabrow'>";
				echo "<li ";
				if ($req_id > 0 OR ($latestDiagramID == 0 AND $ext_req_id==0))
					echo "class='selected'";
				echo " id='req_tab'>Technical Requirements</li>";
				echo "<li ";
				if ($ext_req_id != 0)
					echo "class='selected'";
				echo " id='ext_req_tab'>External Requirements</li>";
				echo "<li ";
				if ($latestDiagramID != 0)
					echo "class='selected'";
				echo " id='diagram_tab'>Visual Aids</li>";
				
				echo "<li id='general_info_tab'>General Info</li>";
			echo "</ul>";
			echo "<div class='clear'></div>";
			//General info table
			echo "<div id='general_info_list_wrapper' style='display: none;'>";
			echo "<div id='general_info_marker'></div>";
			echo "<table class='projectInfo noTop' cellspacing=0>";
					//top row
					echo "<thead>";
						echo "<tr>";
							echo "<th class='center_l'>&nbsp;</th>";						
							echo "<th class='project_name' colspan='3'>";
								echo "<div style='float: left;padding-top: 5px;'>". $testAreaName ." - General Information</div>";
							echo "</th>";
							echo "<th class='center_r'>&nbsp;</th>";
						echo "</tr>";
					echo "</thead>";
					
					//control row
					echo "<tr class='fixed_data'>";
						echo "<td class='center_l'>&nbsp;</td>";
						echo "<td class='even' colspan='3'>";
						
							//buttons
							echo "<div style='width: 100%;padding-top: 10px;'>";
							
								//modify button
								echo "<div id='modify_general_info_btn' style='float: left;";
								if ($ext_req_id != 0 OR $req_id != 0 OR $latestDiagramID != 0)
									echo "display: none;";
								echo "'>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Modify General Info'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";
								echo "<div class='clear'></div>";
							echo "</div>";
							
							//show info
							echo "<div id='show_general_info' style='padding-top: 10px;'>";
							$sqlSELECT = "
									SELECT 
											sub.*, 
											user.display_name AS modifierName 
									FROM " . $rms_subject_table . " AS sub
									LEFT JOIN " . $user_table . " AS user 
											ON user.user_id = sub.modified_by
									WHERE subject_id = ?";
							
							$sqlParams = [(int)$_POST['tcg_subject']];
							$sqlParamsType = "i";
							
							$resultSub = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
							$rowSub = $resultSub->findOne();
								
								echo "<table class='addProject' cellspacing='0'>";							
									//display name
									echo "<tr>";
										echo "<th class='row_name' width='150'>Subject Acronym</th>";
										echo "<td class='input_data'>";
										echo "<div id='genIn_subject_acronym' style='padding: 5px;word-wrap: break-word;white-space: normal;width: 800px;'>";
											echo $rowSub['display_name'];
										echo "</div>";
										echo "</td>";
									echo "</tr>";
									
									//full name description
									echo "<tr>";
										echo "<th class='row_name' width='150'>Full Name</th>";
										echo "<td class='input_data'>";
										echo "<div id='genIn_fullName' style='padding: 5px;word-wrap: break-word;white-space: normal;width: 800px;'>";
											echo $rowSub['description'];
										echo "</div>";
										echo "</td>";
									echo "</tr>";
									
									//Introduction
									echo "<tr>";
										echo "<th class='row_name' width='150'>Introduction</th>";
										echo "<td class='input_data'>";
										echo "<div id='genIn_introduction' style='padding: 5px;word-wrap: break-word;white-space: normal;width: 800px;'>";
											echo nl2br((string)$rowSub['introduction']);
										echo "</div>";
										echo "</td>";
									echo "</tr>";
									
									//Scope
									echo "<tr>";
										echo "<th class='row_name' width='150'>Scope Description</th>";
										echo "<td class='input_data'>";
										echo "<div id='genIn_scope_description' style='padding: 5px;word-wrap: break-word;white-space: normal;width: 800px;'>";
											echo nl2br((string)$rowSub['scope']);
										echo "</div>";
										echo "</td>";
									echo "</tr>";
									
									//Last Modified
									echo "<tr>";
										echo "<th class='row_name' width='150'>Last Modified</th>";
										echo "<td class='input_data'>";
										echo "<div style='padding: 5px;word-wrap: break-word;white-space: normal;width: 800px;'>";
											echo $rowSub['last_modified'];
										echo "</div>";
										echo "</td>";
									echo "</tr>";
									
									//Modified by
									echo "<tr>";
										echo "<th class='row_name' width='150'>Modified By</th>";
										echo "<td class='input_data'>";
										echo "<div style='padding: 5px;word-wrap: break-word;white-space: normal;width: 800px;'>";
											echo $rowSub['modifierName'];
										echo "</div>";
										echo "</td>";
									echo "</tr>";
								echo "</table><br>";
							echo "</div>";
							
							//edit info
							echo "<div id='edit_general_info' style='padding-top: 10px;display: none;'>";
								echo "<form name='general_info_form' id='general_info_form'>";
								echo "<table class='addProject' cellspacing='0'>";							
									//display name
									echo "<tr>";
										echo "<th class='row_name' width='150'>Subject Acronym</th>";
										echo "<td class='input_data'>";
										echo "<input id='generalInfo_display_name' type='text' size='30' maxlength='50' value='". htmlspecialchars($rowSub['display_name'], ENT_QUOTES) ."'>";
										echo "</td>";
									echo "</tr>";
									
									//full name description
									echo "<tr>";
										echo "<th class='row_name' width='150'>Full Name</th>";
										echo "<td class='input_data'>";
										echo "<input id='generalInfo_description' type='text' size='100' maxlength='500' value='". htmlspecialchars($rowSub['description'], ENT_QUOTES) ."'>";
										echo "</td>";
									echo "</tr>";
									
									//Introduction
									echo "<tr>";
										echo "<th class='row_name' width='150'>Introduction</th>";
										echo "<td class='input_data'>";
										echo "<textarea id='generalInfo_introduction' cols='90' rows='3'>";
											echo $rowSub['introduction'];
										echo "</textarea>";
										echo "</td>";
									echo "</tr>";
									
									//Scope
									echo "<tr>";
										echo "<th class='row_name' width='150'>Scope Description</th>";
										echo "<td class='input_data'>";
										echo "<textarea id='generalInfo_scope' cols='90' rows='3'>";
											echo $rowSub['scope'];
										echo "</textarea>";
										echo "</td>";
									echo "</tr>";
									
									//buttons
									echo "<tr>";
										echo "<td class='odd' colspan='4'>";
												//Cancel button
												echo "<div id='cancelUpdateGeneralInfo_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Cancel'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";
												
												//update header button
												echo "<div id='updateGeneralInfo_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Update General Info'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";											
										echo "</td>";
									echo "</tr>";
								echo "</table><br>";
								echo "</form>";
							echo "</div>";
						echo "</td>";
						echo "<td class='center_r'>&nbsp;</td>";
					echo "</tr>";
			echo "</table>";
			echo "</div>";
			
			//Diagram table
			echo "<div id='diagram_list_wrapper' ";
			if ($latestDiagramID == 0)
				echo " style='display: none;'";
			echo ">";
			echo "<div id='diagram_marker'></div>";
			echo "<table class='projectInfo noTop' cellspacing=0>";
					//top row
					echo "<thead>";
						echo "<tr>";
							echo "<th class='center_l'>&nbsp;</th>";						
							echo "<th class='project_name' colspan='3'>";
								echo "<div style='float: left;padding-top: 5px;'>". $testAreaName ." - Visual Aids</div>";
								/*
								echo "<div id='show_diagram_btn' style='float: right;padding-top: 5px;cursor: pointer;";
								if ($latestDiagramID != 0)
									echo "display: none;";
								echo "'>[+ Show Visual Aids]</div>";
								echo "<div id='hide_diagram_btn' style='float: right;padding-top: 5px;cursor: pointer;";
								if ($latestDiagramID == 0)
									echo "display: none;";
								echo "'>[- Hide Visual Aids]</div>";
								*/
							echo "</th>";
							echo "<th class='center_r'>&nbsp;</th>";
						echo "</tr>";
					echo "</thead>";
					
					//control row
					echo "<tr class='fixed_data'>";
						echo "<td class='center_l'>&nbsp;</td>";
						echo "<td class='even' colspan='3'>";
							echo "<div style='float: left;width: 100%;'>";
							
								//add new visual aids button
								echo "<div id='show_new_diagram_form' style='float: left;";
									if ($ext_req_id != 0 OR $req_id != 0 OR $latestDiagramID != 0)
										echo "display: none;";
								echo "'>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Add Visual Aid'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";
								
							echo "</div>";
							
							//add/edit visual aids form
							if ($latestDiagramID != 0) {
								//get diagram info
								$sqlSELECT = "
									SELECT 
											dia.*, 
											user.display_name AS modifier_name 
									FROM " . $rms_diagram_table . " AS dia
									LEFT JOIN " . $user_table . " AS user 
											ON user.user_id = dia.modified_by
									WHERE dia.diagram_id = ?";

								$sqlParams = [(int)$latestDiagramID];
								$sqlParamsType = "i";

								$resultDiagram = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
								$rowDiagram = $resultDiagram->findOne();
							}
							echo "<div id='add_diagram_form' style='padding-top: 10px;padding-bottom: 10px;";
								if ($latestDiagramID ==0)
									echo 'display: none;';
								
								echo "'>";
								echo "<b><u>";
								if ($latestDiagramID ==0)
									echo "Add Visual Aid";
								else
									echo "Edit Visual Aid";
								echo "</u></b><br>";
								//echo "<form name='diagram_form' id='diagram_form'>";
								echo "<form id='diagram_form' name='diagram_form' method='post' enctype='multipart/form-data' action='ajaximage.php'>";
								echo "<input type='hidden' id='token' name='token' value='".$_SESSION['csrf_token']."' />";
								echo "<table class='addProject' cellspacing='0'>";
									//visual aid ID
									if ($latestDiagramID != 0) {
									echo "<tr>";
										echo "<th class='row_name' width='150'>ID</th>";
										echo "<td class='input_data'>";
											echo $testAreaName ."-VA-". $rowDiagram['subject_ref_id'];
										echo "</td>";
									echo "</tr>";
									}
									//diagram display name 
									echo "<tr>";
										echo "<th class='row_name' width='150'>Name</th>";
										echo "<td class='input_data'>";
											echo "<input id='diagram_name' type='text' size='80' maxlength='100' value='";
												if ($latestDiagramID != 0) 
													echo htmlspecialchars($rowDiagram['display_name'],ENT_QUOTES);
											echo "'>";
										echo "</td>";
									echo "</tr>";
								
									//Description
									echo "<tr>";
										echo "<th class='row_name' width='150'>Description</th>";
										echo "<td class='input_data'>";
											echo "<textarea id='diagram_description' cols='90' rows='3' onkeyup='if(this.value.length>500) {this.value=this.value.substr(0,499)}' maxlength='500'>";
											if ($latestDiagramID != 0)
												echo htmlspecialchars($rowDiagram['description'], ENT_QUOTES);
											echo "</textarea>";
										echo "</td>";
									echo "</tr>";
									
									//diagram
								echo "<tr>";
									echo "<th class='row_name'>File</th>";
									echo "<td class='input_data'>";
										echo "<div style='padding-top: 2px;'>";
											echo "<input type='file' name='photoimg' id='photoimg' accept='image/*' />";
											echo "<p style='font-size: 12px; color: gray;'>Allowed file types: .png, .jpg, .jpeg, .gif. Maximum file size: 2MB.</p>";
											echo "<input type='hidden' name='subject_id' value='". $_POST['tcg_subject'] ."' />";
										echo "</div>";
										
										//div to display the diagram
										echo "<div id='preview' style='color:red; font-weight:bold;'>";
											if ($latestDiagramID !=  0) {
												//display diagram 
												$fileUrl = '/RMS/cloudObjectData.php?object=' . $diagram_cloud_folder . $rowDiagram['file_name'] . "&v=" . time();
												echo "<a href='". $fileUrl ."' target='_blank'><img src='". $fileUrl ."' style='max-width: 50%;max-height: 750px'></a>";
												echo "<div id='image_file_name' style='display: none;'>". $rowDiagram['file_name'] ."</div>";
											}
										echo "</div>";									
									echo "</td>";								
								echo "</tr>";
																		
									//version
									if ($latestDiagramID != 0) {
										echo "<tr>";
											echo "<th class='row_name' width='150'>Version</th>";
											echo "<td class='input_data'>";
												echo $rowDiagram['version'];
											echo "</td>";
										echo "</tr>";
									}
									
									//Last modified
									if ($latestDiagramID != 0) {
										echo "<tr>";
											echo "<th class='row_name' width='150'>Last Modified</th>";
											echo "<td class='input_data'>";
												echo $rowDiagram['last_modified'];
											echo "</td>";
										echo "</tr>";
									}
									
									//Modified By
									if ($latestDiagramID != 0) {
										echo "<tr>";
											echo "<th class='row_name' width='150'>Modified By</th>";
											echo "<td class='input_data'>";
												echo $rowDiagram['modifier_name'];
											echo "</td>";
										echo "</tr>";
									}
									
									//Used in ver
									if ($latestDiagramID != 0) {
									echo "<tr>";
											echo "<th class='row_name' width='150'>Used In Version</th>";
											echo "<td class='input_data'>";													
														$diagramUsageLookup = getDiagramUsageLookup((int)$_POST['tcg_subject']);
														$versionDisplayLookup = getVersionDisplayNameLookup();
														$currentDiagramId = (int)$rowDiagram['diagram_id'];
														$versionIdSet = isset($diagramUsageLookup[$currentDiagramId]) ? $diagramUsageLookup[$currentDiagramId] : [];
														echo buildVersionDisplayListFromIdSet($versionIdSet, $versionDisplayLookup);
											echo "</td>";
										echo "</tr>";
									}
									//buttons
									echo "<tr>";
										echo "<td class='odd' colspan='4'>";	
											if ($latestDiagramID != 0) {
												//Cancel button
												echo "<div id='cancelUpdateDiagram_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Cancel'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";
												
												//update Diagram button
												echo "<div id='updateDiagram_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Update Diagram'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";			
											}
											else {
												//cancel form button
												echo "<div id='cancelDiagram_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Cancel'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";
												
												//add button
												echo "<div id='addDiagram_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Create Visual Aid'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";
											}
									//Previous versions
									if ($latestDiagramID != 0) {
										$sqlSELECT = "
											SELECT 
											dia.*, 
													user.display_name AS modifier_name 
											FROM " . $rms_diagram_table . " AS dia
											LEFT JOIN " . $user_table . " AS user 
													ON user.user_id = dia.modified_by
											WHERE dia.subject_ref_id = ? 
											AND dia.subject_id = ? 
											AND dia.diagram_id <> ?
											ORDER BY version DESC";

										$sqlParams = [
											(int)$rowDiagram['subject_ref_id'],
											(int)$rowDiagram['subject_id'],
											(int)$rowDiagram['diagram_id']
										];
										$sqlParamsType = "iii";

										$resultPrevVer = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
										$count = $resultPrevVer->getAffectedRows();
										$rowsPrevVer = $resultPrevVer->findAll();

										if ($count > 0) { 
											echo "<div id='diagram_form_showPrev_btn' style='float: left;padding-top: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;'>[+ Show Previous Versions]</div>";
											echo "<div id='diagram_form_hidePrev_btn' style='float: left;padding-top: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;display: none;'>[- Hide Previous Versions]</div>";
										}
									}
										echo "</td>";
									echo "</tr>";
									
									//Previous versions
									if ($latestDiagramID != 0) {
										if ($count > 0) { 
											echo "<tr id='diagram_edit_prev_row' style='display: none;'>";
												echo "<th class='row_name' width='150' style='background-color: #EDF9E1;vertical-align: top;padding-top: 10px;'>Previous Versions</th>";
												echo "<td class='input_data'>";
													foreach ($rowsPrevVer as $rowPrevVer) {
														echo "<div style='padding-top: 20px;padding-bottom: 10px;'>";
															echo "<span class='separator' style='padding-left: 10px;'>Version</span> ". $rowPrevVer['version'];
															echo "<span class='separator' style='padding-left: 10px;'>Last Modified:</span> ". $rowPrevVer['last_modified'];
															if ($row2['modifier_name'] == '')
																$modifierName = "N/A";
															else
																$modifierName = $rowPrevVer['modifier_name'];
															echo "<span class='separator' style='padding-left: 50px;'>Modified By:</span> ". $modifierName;
														echo "</div>";
														echo "<div style='padding-bottom: 10px;'>";
														echo "<span class='separator' style='padding-left: 10px;'>Used In Version</span> ";
														$diagramUsageLookup = getDiagramUsageLookup((int)$_POST['tcg_subject']);
														$versionDisplayLookup = getVersionDisplayNameLookup();
														$currentDiagramId = (int)$rowPrevVer['diagram_id'];
														$versionIdSet = isset($diagramUsageLookup[$currentDiagramId]) ? $diagramUsageLookup[$currentDiagramId] : [];
														echo buildVersionDisplayListFromIdSet($versionIdSet, $versionDisplayLookup);
														
														
														
														echo "</div>";
														echo "<div style='padding-bottom: 20px;'>";
															echo "<div style='padding-left: 10px; width: 750px;padding-bottom: 10px;'><span class='separator'>Name ";
															//compare with current version
															if (toMagicQuoteString($rowDiagram['display_name']) != toMagicQuoteString($rowPrevVer['display_name']))
																echo "<span style='color: red;'>&lowast;</span>";
															echo "</span> ";
														
															if ($rowPrevVer['display_name']=='')
																echo "N/A";
															else
																echo $rowPrevVer['display_name'];
															echo "</div>";
															echo "<div style='padding-left: 10px; width: 750px;padding-bottom: 10px;'><span class='separator'>Description ";
															//compare with current version
															if (toMagicQuoteString($rowDiagram['description']) != toMagicQuoteString($rowPrevVer['description']))
																echo "<span style='color: red;'>&lowast;</span>";
															echo "</span> ";
															if ($rowPrevVer['description']=='')
																echo "N/A";
															else
																echo $rowPrevVer['description'];
															echo "</div>";
															echo "<div style='padding-left: 10px; width: 750px;padding-bottom: 10px;'><span class='separator' >File</span> ";
															$fileUrl = '/RMS/cloudObjectData.php?object=' . $diagram_cloud_folder . $rowPrevVer['file_name'] . "&v=" . time();
															echo "<a href='". $fileUrl ."' target='_blank'><img src='".$fileUrl. "?ts=". time() ."' style='max-width: 50%;max-height: 750px;'></a>";
															echo "</div>";
														echo "</div>";
														echo "<hr style='border-top: solid 1px #e2e2e2'>";
													}												
												echo "</td>";
											echo "</tr>";
										}
									}
									
									
								echo "</table>";
								echo "</form>";
								echo "<br>";
							echo "</div>";
						echo "</td>";
						echo "<td class='center_r'>&nbsp;</td>";
					echo "</tr>";
			echo "</table>";
			echo "<table id='diagram_list' class='projectInfo' cellspacing='0' style='";
			//if ($latestDiagramID == 0)
			//	echo "display: none;";
			echo "'>";
					//header row
					echo "<thead>";
					echo "<tr class='col_name' >";
						echo "<th class='center_l' rowspan='2'>&nbsp;</th>";
						echo "<th width='80' style='text-align: center;vertical-align: top;'>ID</th>";
						echo "<th width='100' style='text-align: center;vertical-align: top;'>Name</th>";
						echo "<th style='text-align: center;vertical-align: top;'>Description</th>";
						echo "<th width='80' style='text-align: center;vertical-align: top;'>Used In Version</th>";
						echo "<th width='60' ></th>"; //button holder
						echo "<th class='center_r' rowspan='2'>&nbsp;</th>";
					echo "</tr>";
					echo "</thead>";
					
					//diagram
					$sqlSELECT = "
						SELECT 
								dia.*, 
								user.display_name AS modifier_name 
						FROM " . $rms_diagram_table . " AS dia
						LEFT JOIN " . $user_table . " AS user 
								ON dia.modified_by = user.user_id
						WHERE subject_id = ?
						ORDER BY subject_ref_id, version DESC";

					$sqlParams = [(int)$_POST['tcg_subject']];
					$sqlParamsType = "i";

					$result2 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
					$count = $result2->getAffectedRows();
					$rows2 = $result2->findAll();
					$diagramUsageLookup = getDiagramUsageLookup((int)$_POST['tcg_subject']);
					$versionDisplayLookup = getVersionDisplayNameLookup();
					$diagramIdsBySubjectRef = [];
					foreach ($rows2 as $rowDiagramList) {
						$subjectRefId = (int)$rowDiagramList['subject_ref_id'];
						$diagramId = (int)$rowDiagramList['diagram_id'];
						if (!isset($diagramIdsBySubjectRef[$subjectRefId])) {
							$diagramIdsBySubjectRef[$subjectRefId] = [];
						}
						$diagramIdsBySubjectRef[$subjectRefId][$diagramId] = true;
					}

					if ($count == 0) {
						echo "<tr>";
							echo "<td class='center_l'>&nbsp;</td>";
							echo "<td colspan='5' class='even' style='text-align: center;'>No Visual Aids found.</td>";
							echo "<td class='center_r'>&nbsp;</td>";
						echo "</tr>";
					}
					$prevSubRefID = '';
					$prevDiagramID = '';
					$editReq_ExtReq = '';
					
					//if editing technical requirement. get selected VA list and External Req list
					if ($req_id != 0) {
						$sqlSELECT = "
							SELECT diagram, external_requirement 
							FROM " . $rms_req_table . "
							WHERE req_id = ?";

						$sqlParams = [(int)$req_id];
						$sqlParamsType = "i";

						$resultReq = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
						$rowReq = $resultReq->findOne();
						
						$editReq_ExtReq = $rowReq['external_requirement'];
						$editReq_diagram = $rowReq['diagram'];
						$display_diagram_list = '';
						$display_ext_req_list = '';
					}
					foreach($rows2 as $row2){
						$newSubRefID = $row2['subject_ref_id'];
						$startNewRow = false;
						if ($newSubRefID != $prevSubRefID) { 
							$startNewRow = true;
						}
						//first row
						echo "<tr";
						if (!$startNewRow)	
							echo " class='diagram_subRefID-". $prevDiagramID ."' style='display: none;'";
						echo ">";
							echo "<td id='diagramRowStart-". $row2['diagram_id'] ."' class='center_l req_id' style='border-right: 0; border-left: 1px solid #ccc;";
							if (!$startNewRow)
								echo "  background-color: #EDF9E1;' rowspan='2";
							echo "'>&nbsp;</td>";
							echo "<td id='diagramRowSubRefID-". $row2['diagram_id' ] ."' class='even req_id'";
							if (!$startNewRow)
								echo " rowspan='2' style='background-color: #EDF9E1;'";
							echo ">";
							if ($startNewRow)
								echo $testAreaName."-VA-". $row2['subject_ref_id'];
							else
								echo "Ver.". $row2['version'];
							echo "</td>";
							echo "<td class='even req' style='padding: 5px;'><div style='padding: 5px;word-wrap: break-word;white-space: normal;width: 200px;'>";
							//compare with current version
							if (!$startNewRow AND toMagicQuoteString($rowLatestDia['display_name']) != toMagicQuoteString($row2['display_name']))
								echo "<span style='color: red;'>&lowast;</span> ";
							echo htmlspecialchars($row2['display_name'], ENT_QUOTES, 'UTF-8') ."</div></td>";
							echo "<td class='even req' style='padding: 5px;'><div style='padding: 5px;word-wrap: break-word;white-space: normal;width: 400px;'>";
							//compare with current version
							if (!$startNewRow AND toMagicQuoteString($rowLatestDia['description']) != toMagicQuoteString($row2['description']))
								echo "<span style='color: red;'>&lowast;</span> ";
							echo nl2br(htmlspecialchars($row2['description'], ENT_QUOTES, 'UTF-8')) ."</div></td>";
							
							if ($startNewRow) {
								//covered in version
								
								echo "<td class='even req' style='text-align: center;'>";
								$versionIdSet = [];
								$currentSubjectRefId = (int)$row2['subject_ref_id'];
								if (isset($diagramIdsBySubjectRef[$currentSubjectRefId])) {
									foreach ($diagramIdsBySubjectRef[$currentSubjectRefId] as $relatedDiagramId => $_unused) {
										$relatedDiagramId = (int)$relatedDiagramId;
										if (isset($diagramUsageLookup[$relatedDiagramId])) {
											foreach ($diagramUsageLookup[$relatedDiagramId] as $versionId => $_unusedVersion) {
												$versionIdSet[(int)$versionId] = true;
											}
										}
									}
								}

								echo buildVersionDisplayListFromIdSet($versionIdSet, $versionDisplayLookup);
								echo "</td>";
								echo "<td class='even'>";
									echo "<div id='viewDiagramDetail-". $row2['diagram_id'] ."' style='padding-left: 15px;cursor: pointer;float: left;'>[+]</div>";
									echo "<div id='hideDiagramDetail-". $row2['diagram_id'] ."' style='padding-left: 15px;cursor: pointer;display: none;float: left;'>[-]</div>";
									echo "<div style='float: right;'>";
									echo "<input type='checkbox' name='selected_diagram' value='". $row2['diagram_id'] ."'";
									if (isset($editReq_diagram) AND strpos($editReq_diagram,"::".$row2['diagram_id']."::") !== false) {
										$display_diagram_list = $display_diagram_list. $testAreaName ."-VA-".$row2['subject_ref_id'] ." (Ver.". $row2['version'] ."), ";
										echo " checked='checked'";
									}
									echo ">";
									echo "</div>";
								echo "</td>";
							}
							else
								echo "<td class='even' colspan='2'></td>";
							
							echo "<td class='center_r'>&nbsp;</td>";
						echo "</tr>";
						//hidden details row
						
						echo "<tr id='diagram_details-" . $row2['diagram_id'] ."' style='display: none;'";
						if (!$startNewRow)
							echo " class='diagram_subRefID-". $prevDiagramID ."'";
						echo ">";
						echo "<td class='even";
						if ($startNewRow)
							echo " req'";
						echo " style='padding-left: 5px;' ";
						if ($startNewRow)
							echo "colspan='3'>";
						else
							echo "colspan='4'>";
						echo "<div>";
							/*echo "<div style='padding-top: 10px;'>";
								echo "<div style='padding-left: 10px; width: 100%;padding-bottom: 10px;'><span class='separator'>Name</span> ";
								if ($row2['display_name']=='')
									echo "N/A";
								else
									echo $row2['display_name'];
								echo "</div>";
								echo "<div style='padding-left: 10px; width: 100%;padding-bottom: 10px;'><span class='separator' >Description</span> ";
								if ($row2['description'] =='' )
									echo "N/A";
								else
									echo $row2['description'];
								echo "</div>";								
							echo "</div>"; */
							echo "<div style='padding-top: 10px;padding-bottom: 10px;'>";
								echo "<span class='separator' style='padding-left: 10px;'>Version</span> <div id='diagram_ver-".$row2['diagram_id']."' style='display: inline;'>". $row2['version'] ."</div>";
								echo "<span class='separator' style='padding-left: 50px;'>Last Modified:</span> ". $row2['last_modified'];
								if ($row2['modifier_name'] == '')
									$modifierName = "N/A";
								else
									$modifierName = $row2['modifier_name'];
								echo "<span class='separator' style='padding-left: 50px;'>Modified By:</span> ". $modifierName;
							echo "</div>";
							echo "<div style='padding-top: 10px;padding-bottom: 10px;'>";
								echo "<span class='separator' style='padding-left: 10px;'>Used In Version</span> ";
								$currentDiagramId = (int)$row2['diagram_id'];
								$versionIdSet = isset($diagramUsageLookup[$currentDiagramId]) ? $diagramUsageLookup[$currentDiagramId] : [];
								echo buildVersionDisplayListFromIdSet($versionIdSet, $versionDisplayLookup);
								
							echo "</div>";
							echo "<div style='padding-bottom: 10px;width: 700px;'>";
							$fileUrl = '/RMS/cloudObjectData.php?object=' . $diagram_cloud_folder . $row2['file_name'] . "&v=" . time();
							echo "<a href='". $fileUrl ."' target='_blank'><img style='max-width: 50%;max-height: 750px;' src='". $fileUrl ."'></a>";
							echo "</div>";
							
							//check if there are previous versions
							if ($startNewRow) {
								$sqlSELECT = "
									SELECT version 
									FROM " . $rms_diagram_table . "
									WHERE subject_ref_id = ? 
									AND subject_id = ? 
									AND diagram_id <> ?";

								$sqlParams = [
									(int)$row2['subject_ref_id'],
									(int)$row2['subject_id'],
									(int)$row2['diagram_id']
								];
								$sqlParamsType = "iii";

								$resultPrev = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
								$count = $resultPrev->getAffectedRows();
								if ($count > 0) {
									echo "<div id='diagram_list_showPrev_btn-". $row2['diagram_id'] ."' style='float: left;padding-bottom: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;'>[+ Show Previous Versions]</div>";
									echo "<div id='diagram_list_hidePrev_btn-". $row2['diagram_id'] ."' style='float: left;padding-bottom: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;display: none;'>[- Hide Previous Versions]</div>";
								}
							}
							echo "<div class='clear'></div>";
						echo "</div>";
						echo "</td>";
						if ($startNewRow) {
							echo "<td class='even'>";
								echo "<div id='editDiagramDetail-". $row2['diagram_id'] ."' style='cursor: pointer;padding-left: 15px;'>";
									echo "<img width='20' height='20' border='0' alt='Edit Visual' src='images/edit_icon.png'>";
								echo "</div>";
							echo "</td>";
							$prevSubRefID = $row2['subject_ref_id'];
							$prevDiagramID = $row2['diagram_id'];
							$rowLatestDia = $row2;
						}
						echo "<td class='center_r'>&nbsp;</td>";
						echo "</tr>";
						
						
					}
			echo "</table><br>";
			echo "</div>";
			
			//external requirements table
			echo "<div id='ext_req_list_wrapper'";
			if ($ext_req_id == 0)
				echo " style='display: none;'";
			echo ">";
			echo "<div id='ext_req_marker'></div>";
			echo "<table class='projectInfo noTop' cellspacing=0>";
					//top row
					echo "<thead>";
						echo "<tr>";
							echo "<th class='center_l'>&nbsp;</th>";						
							echo "<th class='project_name' colspan='3'>";
								echo "<div style='float: left;padding-top: 5px;'>". $testAreaName ." - External Requirements</div>";
								/*echo "<div id='show_ext_req_btn' style='float: right;padding-top: 5px;cursor: pointer;";
								if ($ext_req_id != 0)
									echo "display: none;";
								echo "'>[+ Show External Requirements]</div>";
								echo "<div id='hide_ext_req_btn' style='float: right;padding-top: 5px;cursor: pointer;";
								if ($ext_req_id == 0)
									echo "display: none;";
								echo "'>[- Hide External Requirements]</div>";
								*/
							echo "</th>";
							echo "<th class='center_r'>&nbsp;</th>";
						echo "</tr>";
					echo "</thead>";
					
					//control row
					echo "<tr class='fixed_data'>";
						echo "<td class='center_l'>&nbsp;</td>";
						echo "<td class='even' colspan='3'>";
							echo "<div style='float: left;width: 100%;'>";
							
								//add new external requirement button
								echo "<div id='show_new_ext_req_form' style='float: left;";
									if ($ext_req_id != 0 OR $req_id != 0 OR $latestDiagramID != 0)
										echo "display: none;";
								echo "'>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Add External Requirement'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";
								
							echo "</div>";
							
							//add/edit external requirement form
							if ($ext_req_id != 0) {
								//get req info
								$sqlSELECT = "
									SELECT 
											ext.*, 
											user.display_name AS modifier_name 
									FROM " . $rms_external_requirement_table . " AS ext
									LEFT JOIN " . $user_table . " AS user 
											ON user.user_id = ext.modified_by
									WHERE ext.ext_id = ?";

								$sqlParams = [(int)$ext_req_id];
								$sqlParamsType = "i";

								$resultExtReq = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
								$rowExtReq = $resultExtReq->findOne();
							}
							echo "<div id='add_ext_req_form' style='padding-top: 10px;padding-bottom: 10px;";
								if ($ext_req_id ==0)
									echo 'display: none;';
								
								echo "'>";
								echo "<b><u>";
								if ($ext_req_id ==0)
									echo "Add External Requirement";
								else
									echo "Edit External Requirement";
								echo "</u></b><br>";
								echo "<form name='ext_req_form' id='ext_req_form' method='post'>";
								echo "<input type='hidden' id='token' name='token' value='".$_SESSION['csrf_token']."' />";
								echo "<table class='addProject' cellspacing='0'>";
								if ($ext_req_id != 0) {
									//ext requirement id
									echo "<tr>";
										echo "<th class='row_name' width='150'>External Requirement ID</th>";
										echo "<td class='input_data'>";
											echo $testAreaName."-Ex-". $rowExtReq['subject_ref_id'];
										echo "</td>";
									echo "</tr>";
								
								}
									//Requirement Description
									echo "<tr>";
										echo "<th class='row_name' width='150'>Requirement Description</th>";
										echo "<td class='input_data'>";
											echo "<textarea id='ext_requirement_description' cols='90' rows='3'>";
											if ($ext_req_id != 0)
												echo htmlspecialchars($rowExtReq['requirement_description'], ENT_QUOTES);
											echo "</textarea>";
										echo "</td>";
									echo "</tr>";
									
									//Source
									echo "<tr>";
										echo "<th class='row_name' width='150'>Source</th>";
										echo "<td class='input_data'>";
											echo "<textarea id='ext_source' cols='90' rows='3'>";
											if ($ext_req_id != 0)
												echo htmlspecialchars($rowExtReq['source'],ENT_QUOTES);
											echo "</textarea>";
										echo "</td>";
									echo "</tr>";
									
									//Technical Comment
									echo "<tr>";
										echo "<th class='row_name' width='150'>Technical Comment</th>";
										echo "<td class='input_data'>";
											echo "<textarea id='ext_technical_comment' cols='90' rows='3'>";
											if ($ext_req_id != 0)
												echo htmlspecialchars($rowExtReq['technical_comments'],ENT_QUOTES);
											echo "</textarea>";
										echo "</td>";
									echo "</tr>";
																		
									//Requirement Level
									echo "<tr>";
										echo "<th class='row_name'>Requirement Level</th>";
										//drop down list of req levels
										echo "<td class='input_data'><select id='ext_req_lvl'>";
		
										//get req levels from db
										$sqlSELECT = "
											SELECT * 
											FROM " . $rms_req_level_table . "
											ORDER BY req_level_id";

										$result2 = $DB_SECURE->query($sqlSELECT);
										$rows2 = $result2->findAll();

										foreach ($rows2 as $row2) {
											echo "<option value='" . htmlspecialchars($row2['req_level_id']) . "'";
											
											if ($ext_req_id != 0 && $rowExtReq['req_level'] == $row2['req_level_id']) {
												echo " selected='selected'";
											}
											
											echo ">" . htmlspecialchars($row2['display_name']) . 
													" - (" . htmlspecialchars($row2['description']) . ")</option>";
										}
										echo "</select></td>";									
									echo "</tr>";
									
									//Owner
									echo "<tr>";
										echo "<th class='row_name' width='150'>Owner</th>";
										echo "<td class='input_data'>";
											echo "<input id='ext_owner' type='text' size='100' maxlength='500' value='";
												if ($ext_req_id != 0) 
													echo htmlspecialchars($rowExtReq['owner'],ENT_QUOTES);
											echo "'>";
										echo "</td>";
									echo "</tr>";
									
									//echo "</form";
									//version
									if ($ext_req_id != 0) {
										echo "<tr>";
											echo "<th class='row_name' width='150'>Version</th>";
											echo "<td class='input_data'>";
												echo $rowExtReq['version'];
											echo "</td>";
										echo "</tr>";
									}
									
									//Last modified
									if ($ext_req_id != 0) {
										echo "<tr>";
											echo "<th class='row_name' width='150'>Last Modified</th>";
											echo "<td class='input_data'>";
												echo $rowExtReq['last_modified'];
											echo "</td>";
										echo "</tr>";
									}
									
									//Modified By
									if ($ext_req_id != 0) {
										echo "<tr>";
											echo "<th class='row_name' width='150'>Modified By</th>";
											echo "<td class='input_data'>";
												echo $rowExtReq['modifier_name'];
											echo "</td>";
										echo "</tr>";
									}
									
									//Used in ver
									if ($ext_req_id != 0) {
									echo "<tr>";
											echo "<th class='row_name' width='150'>Used In Version</th>";
											echo "<td class='input_data'>";													
															$extUsageLookup = getExternalRequirementUsageLookup((int)$_POST['tcg_subject']);
															$versionDisplayLookup = getVersionDisplayNameLookup();
															$currentExtId = (int)$rowExtReq['ext_id'];
															$versionIdSet = isset($extUsageLookup[$currentExtId]) ? $extUsageLookup[$currentExtId] : [];
															echo buildVersionDisplayListFromIdSet($versionIdSet, $versionDisplayLookup);
											echo "</td>";
										echo "</tr>";
									}
									
									//buttons
									echo "<tr>";
										echo "<td class='odd' colspan='4'>";	
											if ($ext_req_id != 0) {
												//Cancel button
												echo "<div id='cancelExtReqUpdate_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Cancel'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";
												
												//update requirement button
												echo "<div id='updateExtReq_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Update Requirement'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";			
											}
											else {
												//cancel form button
												echo "<div id='cancelExtReq_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Cancel'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";
												
												//add button
												echo "<div id='addExtReq_Btn' style='float: right;'>";
													echo "<span class='ds' style=''>";
														echo "<span class='lsbb'>";
															echo "<input class='lsb' type='button' value='Create External Requirement'>";
														echo "</span>";
													echo "</span>";
												echo "</div>";
											}
											
											if ($ext_req_id != 0) {
												$sqlSELECT = "
													SELECT 
														ext.*, 
														user.display_name AS modifier_name 
													FROM " . $rms_external_requirement_table . " AS ext
													LEFT JOIN " . $user_table . " AS user 
														ON user.user_id = ext.modified_by
													WHERE ext.subject_ref_id = ? 
													AND ext.subject_id = ? 
													AND ext.ext_id <> ?
													ORDER BY version DESC";

												$sqlParams = [
													(int)$rowExtReq['subject_ref_id'],
													(int)$rowExtReq['subject_id'],
													(int)$rowExtReq['ext_id']
												];
												$sqlParamsType = "iii";

												$resultPrevVer = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
												$count = $resultPrevVer->getAffectedRows();
												$rowsPrevVer = $resultPrevVer->findAll();
												if ($count > 0) { 
													echo "<div id='ext_req_form_showPrev_btn' style='float: left;padding-top: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;'>[+ Show Previous Versions]</div>";
													echo "<div id='ext_req_form_hidePrev_btn' style='float: left;padding-top: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;display: none;'>[- Hide Previous Versions]</div>";
												}
											}
										echo "</td>";
									echo "</tr>";
									
									//Previous versions
									if ($ext_req_id != 0) {
										
										if ($count > 0) {
											echo "<tr id='ext_req_edit_prev_row' style='display: none;'>";
												echo "<th class='row_name' width='150' style='background-color: #EDF9E1;vertical-align: top; padding-top: 10px;'>Previous Versions</th>";
												echo "<td class='input_data'>";
													foreach ($rowsPrevVer as $rowPrevVer) {
														echo "<div style='padding-top: 20px;padding-bottom: 10px;'>";
															echo "<span class='separator' style='padding-left: 10px;'>Version</span> ". $rowPrevVer['version'];
															echo "<span class='separator' style='padding-left: 10px;'>Last Modified:</span> ". $rowPrevVer['last_modified'];
															if ($rowPrevVer['modifier_name'] == '')
																$modifierName = "N/A";
															else
																$modifierName = $rowPrevVer['modifier_name'];
															echo "<span class='separator' style='padding-left: 50px;'>Modified By:</span> ". $modifierName;
														echo "</div>";
														echo "<div style='padding-bottom: 10px;'>";
														echo "<span class='separator' style='padding-left: 10px;'>Used In Version</span> ";
														
														
														//get version used on req that uses this diagram id
															$extUsageLookup = getExternalRequirementUsageLookup((int)$_POST['tcg_subject']);
															$versionDisplayLookup = getVersionDisplayNameLookup();
															$currentExtId = (int)$rowPrevVer['ext_id'];
															$versionIdSet = isset($extUsageLookup[$currentExtId]) ? $extUsageLookup[$currentExtId] : [];
															echo buildVersionDisplayListFromIdSet($versionIdSet, $versionDisplayLookup);
														
														
														
														echo "</div>";
														echo "<div style='padding-bottom: 20px;'>";
															echo "<div style='padding-left: 10px; width: 750px;padding-bottom: 10px;'><span class='separator'>Requirement Description ";
															//compare with current version
															if (!$startNewRow AND toMagicQuoteString($rowExtReq['requirement_description']) != toMagicQuoteString($rowPrevVer['requirement_description']))
																echo "<span style='color: red;'>&lowast;</span> ";
															echo "</span> ";
															if ($rowPrevVer['requirement_description']=='')
																echo "N/A";
															else
																echo nl2br($rowPrevVer['requirement_description']);
															echo "</div>";
															echo "<div style='padding-left: 10px; width: 750px;;padding-bottom: 10px;'><span class='separator' >Source ";
															//compare with current version
															if (!$startNewRow AND toMagicQuoteString($rowExtReq['source']) != toMagicQuoteString($rowPrevVer['source']))
																echo "<span style='color: red;'>&lowast;</span> ";
															echo "</span> ";
															if ($rowPrevVer['source'] =='' )
																echo "N/A";
															else
																echo $rowPrevVer['source'];
															echo "</div>";
															echo "<div style='padding-left: 10px; width: 750px;;padding-bottom: 10px;'><span class='separator'>Technical Comment ";
															//compare with current version
															if (!$startNewRow AND toMagicQuoteString($rowExtReq['technical_comments']) != toMagicQuoteString($rowPrevVer['technical_comments']))
																echo "<span style='color: red;'>&lowast;</span> ";
															echo "</span> ";
															if ($rowPrevVer['technical_comments']=='')
																echo "N/A";
															else
																echo $rowPrevVer['technical_comments'];
															echo "</div>";
															echo "<div style='padding-left: 10px; width: 750px;;padding-bottom: 10px;'><span class='separator' >Requirement Level ";
															//compare with current version
															if (!$startNewRow AND $rowExtReq['req_level'] != $rowPrevVer['req_level'])
																echo "<span style='color: red;'>&lowast;</span> ";
															echo "</span> ";
															$sqlSELECT = "
																SELECT 
																	display_name, 
																	description 
																FROM {$rms_req_level_table} 
																WHERE req_level_id = ?";

															$sqlParams = [
																(int)$rowPrevVer['req_level']
															];
															$sqlParamsType = "i";

															$resultReqLvl = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
															$rowReqLvl = $resultReqLvl->findOne();	
															
															echo $rowReqLvl['display_name']." - (".$rowReqLvl['description'] .")";															
															echo "</div>";
															echo "<div style='padding-left: 10px; width: 750px;;'><span class='separator' >Owner ";
															//compare with current version
															if (!$startNewRow AND toMagicQuoteString($rowExtReq['owner']) != toMagicQuoteString($rowPrevVer['owner']))
																echo "<span style='color: red;'>&lowast;</span> ";
															echo "</span> ";
															if ($rowPrevVer['owner'] =='' )
																echo "N/A";
															else
																echo $rowPrevVer['owner'];
															echo "</div>";
														echo "</div>";
														echo "<hr style='border-top: solid 1px #e2e2e2'>"; 
													}												
												echo "</td>";
											echo "</tr>";
											
										}
									}									
								echo "</table>";
								echo "</form>";
								echo "<br>";
							echo "</div>";
						echo "</td>";
						echo "<td class='center_r'>&nbsp;</td>";
					echo "</tr>";
					
					
			echo "</table>";
			echo "<table id='ext_req_list' class='projectInfo' cellspacing='0' style='";
			//if ($ext_req_id == 0)
			//	echo "display: none;";
			echo "'>";
					//header row
					echo "<thead>";
					echo "<tr class='col_name' >";
						echo "<th class='center_l' rowspan='2'>&nbsp;</th>";
						echo "<th width='80' style='text-align: center;vertical-align: top;'>Ext ID</th>";
							echo "<th style='text-align: center;vertical-align: top;'>Requirement Description</th>";
							//echo "<th width='150' style='text-align: center;vertical-align: top;'>Source</th>";
							//echo "<th width='150' style='text-align: center;vertical-align: top;'>Technical Comment</th>";
							echo "<th width='30' style='text-align: center;vertical-align: top;'>Req Lvl</th>";
							echo "<th width='60' style='text-align: center;vertical-align: top;'>Covered in Version</th>";
							echo "<th width='60' ></th>"; //button holder
							echo "<th class='center_r' rowspan='2'>&nbsp;</th>";
					echo "</tr>";
					echo "</thead>";
					
					//requirements
					$sqlSELECT = "SELECT ext.*, lvl.display_name AS reqLvl, user.display_name AS modifier_name FROM ". $rms_external_requirement_table ." AS ext";
					$sqlSELECT = $sqlSELECT. " LEFT JOIN ". $rms_req_level_table ." AS lvl ON lvl.req_level_id=ext.req_level";
					$sqlSELECT = $sqlSELECT. " LEFT JOIN ". $user_table ." AS user ON ext.modified_by=user.user_id";
					$sqlSELECT = $sqlSELECT. " WHERE subject_id=?";
					$sqlSELECT = $sqlSELECT. " ORDER BY subject_ref_id, version DESC";
					
					$result2 = $DB_SECURE->query($sqlSELECT, [(int)$_POST['tcg_subject']], "i");
					$rowsExtReqList = [];
					$extIdsBySubjectRef = [];
					$rowsExtReqList = $result2->findAll();
					$extUsageLookup = getExternalRequirementUsageLookup((int)$_POST['tcg_subject']);
					$versionDisplayLookup = getVersionDisplayNameLookup();
					foreach($rowsExtReqList as $rowExtReqList) {
						$subjectRefId = (int)$rowExtReqList['subject_ref_id'];
						$extId = (int)$rowExtReqList['ext_id'];
						if (!isset($extIdsBySubjectRef[$subjectRefId])) {
							$extIdsBySubjectRef[$subjectRefId] = [];
						}
						$extIdsBySubjectRef[$subjectRefId][$extId] = true;
					}

					$prevSubRefID = '';
					$prevExtID = '';
					$count = count($rowsExtReqList);
					if ($count == 0) {
						echo "<tr>";
							echo "<td class='center_l'>&nbsp;</td>";
							echo "<td colspan='5' class='even' style='text-align: center;'>No External Requirements found.</td>";
							echo "<td class='center_r'>&nbsp;</td>";
						echo "</tr>";
					}
					else {
						foreach($rowsExtReqList as $row2){
							$newSubRefID = $row2['subject_ref_id'];
							$startNewRow = false;
							if ($newSubRefID != $prevSubRefID) { 
								$startNewRow = true;
							}
							//first row
							echo "<tr";
							if (!$startNewRow)
								echo " class='ext_subRefID-". $prevExtID ."' style='display: none;'";
							echo ">";
								echo "<td id='extRowStart-". $row2['ext_id'] ."' class='center_l req_id' style='border-right: 0; border-left: 1px solid #ccc;";
								if (!$startNewRow)
									echo " background-color: #EDF9E1;' rowspan='2";
								echo "'>&nbsp;</td>";
								echo "<td id='extRowSubRefID-". $row2['ext_id' ] ."' class='even req_id'";
								if (!$startNewRow)
									echo " rowspan='2' style='background-color: #EDF9E1;'";
								echo ">";
								if ($startNewRow)
									echo $testAreaName."-Ex-". $row2['subject_ref_id'];
								else
									echo "Ver.". $row2['version'];
								echo "</td>";
								echo "<td class='even req' style='padding: 5px;'><div style='padding: 5px;word-wrap: break-word;white-space: normal;width: 700px;'>";
								//compare with current version
								if (!$startNewRow AND toMagicQuoteString($rowLatestExt['requirement_description']) != toMagicQuoteString($row2['requirement_description']))
									echo "<span style='color: red;'>&lowast;</span> ";
								echo nl2br(htmlspecialchars($row2['requirement_description'], ENT_QUOTES, 'UTF-8'))  ."</div></td>";
								echo "<td class='even req' style='text-align: center;'>";
								//compare with current version
								if (!$startNewRow AND $rowLatestExt['reqLvl'] != $row2['reqLvl'])
									echo "<span style='color: red;'>*</span> ";
								echo htmlspecialchars($row2['reqLvl'], ENT_QUOTES, 'UTF-8') ."</td>";
								
								//covered in version
								if ($startNewRow) {
									echo "<td class='even req' style='text-align: center;'>";
									$versionIdSet = [];
									$currentSubjectRefId = (int)$row2['subject_ref_id'];
									if (isset($extIdsBySubjectRef[$currentSubjectRefId])) {
										foreach ($extIdsBySubjectRef[$currentSubjectRefId] as $relatedExtId => $_unused) {
											$relatedExtId = (int)$relatedExtId;
											if (isset($extUsageLookup[$relatedExtId])) {
												foreach ($extUsageLookup[$relatedExtId] as $versionId => $_unusedVersion) {
													$versionIdSet[(int)$versionId] = true;
												}
											}
										}
									}

									echo buildVersionDisplayListFromIdSet($versionIdSet, $versionDisplayLookup);
									echo "</td>";
									echo "<td class='even'>";
										echo "<div id='viewExtReqDetail-". $row2['ext_id'] ."' style='padding-left: 15px;cursor: pointer;float: left;'>[+]</div>";
										echo "<div id='hideExtReqDetail-". $row2['ext_id'] ."' style='padding-left: 15px;cursor: pointer;display: none;float: left;'>[-]</div>";
										echo "<div style='float: right;'>";
										echo "<input type='checkbox' name='selected_ext_req' value='". $row2['ext_id'] ."'";
										if (strpos($editReq_ExtReq,"::".$row2['ext_id']."::") !== false) {
											$display_ext_req_list = $display_ext_req_list. $testAreaName ."-Ex-".$row2['subject_ref_id'] ." (Ver.". $row2['version'] ."), ";
											echo " checked='checked'";
										}
										echo ">";
										echo "</div>";
									echo "</td>";
								}
								else
									echo "<td class='even' colspan='2'></td>";
								
								echo "<td class='center_r'>&nbsp;</td>";
							echo "</tr>";
							//hidden details row
							
							echo "<tr id='ext_req_details-" . $row2['ext_id'] ."' style='display: none;'";
							if (!$startNewRow)
								echo " class='ext_subRefID-". $prevExtID ."'";
							echo ">";
							echo "<td class='even";
							if ($startNewRow)
								echo " req'";
							echo " style='padding-left: 5px;' ";
							if ($startNewRow)
								echo "colspan='3'>";
							else
								echo "colspan='4'>";
							echo "<div>";
								echo "<div style='padding-top: 10px;padding-bottom: 10px;'>";
									echo "<span class='separator' style='padding-left: 10px;'>Version</span> <div id='ext_req_ver-". $row2['ext_id'] ."' style='display: inline;'>". $row2['version'] ."</div>";
									echo "<span class='separator' style='padding-left: 50px;'>Last Modified:</span> ". $row2['last_modified'];
									if ($row2['modifier_name'] == '')
										$modifierName = "N/A";
									else
										$modifierName = $row2['modifier_name'];
									echo "<span class='separator' style='padding-left: 50px;'>Modified By:</span> ". $modifierName;
								echo "</div>";
								echo "<div style='padding-bottom: 10px;'>";
									echo "<div style='padding-left: 10px; width: 100%;padding-bottom: 10px;'><span class='separator'>Technical Comment ";
									//compare with current version
									if (!$startNewRow AND toMagicQuoteString($rowLatestExt['technical_comments']) != toMagicQuoteString($row2['technical_comments']))
										echo "<span style='color: red;'>&lowast;</span> ";
									echo "</span> ";
									if ($row2['technical_comments']=='')
										echo "N/A";
									else
										echo htmlspecialchars($row2['technical_comments'], ENT_QUOTES, 'UTF-8');
									echo "</div>";
									echo "<div style='padding-left: 10px; width: 100%;padding-bottom: 10px;'><span class='separator' >Source ";
									//compare with current version
									if (!$startNewRow AND toMagicQuoteString($rowLatestExt['source']) != toMagicQuoteString($row2['source']))
										echo "<span style='color: red;'>&lowast;</span> ";
									echo "</span> ";
									if ($row2['source'] =='' )
										echo "N/A";
									else
										echo htmlspecialchars($row2['source'], ENT_QUOTES, 'UTF-8');
									echo "</div>";
									echo "<div style='padding-left: 10px;padding-bottom: 10px; width: 100%;'><span class='separator' >Owner ";
									//compare with current version
									if (!$startNewRow AND toMagicQuoteString($rowLatestExt['owner']) != toMagicQuoteString($row2['owner']))
										echo "<span style='color: red;'>&lowast;</span> ";
									echo "</span> ";
									if ($row2['owner'] =='' )
										echo "N/A";
									else
										echo htmlspecialchars($row2['owner'], ENT_QUOTES, 'UTF-8');
									echo "</div>";
								echo "</div>";
								
								echo "<div style='padding-bottom: 10px;'>";
									echo "<span class='separator' style='padding-left: 10px;'>Used In Version</span> ";
									$currentExtId = (int)$row2['ext_id'];
									$versionIdSet = isset($extUsageLookup[$currentExtId]) ? $extUsageLookup[$currentExtId] : [];
									echo buildVersionDisplayListFromIdSet($versionIdSet, $versionDisplayLookup);
								echo "</div>";
								//check if there are previous versions
								if ($startNewRow) {
									$sqlSELECT = "
										SELECT version 
										FROM {$rms_external_requirement_table} 
										WHERE subject_ref_id = ? 
										AND subject_id = ? 
										AND ext_id <> ?";

									$sqlParams = [
										(int)$row2['subject_ref_id'],
										(int)$row2['subject_id'],
										(int)$row2['ext_id']
									];
									$sqlParamsType = "iii";

									$resultPrev = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
									$count = $resultPrev->getAffectedRows();
									if ($count > 0) {
										echo "<div id='ext_req_list_showPrev_btn-". $row2['ext_id'] ."' style='float: left;padding-bottom: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;'>[+ Show Previous Versions]</div>";
										echo "<div id='ext_req_list_hidePrev_btn-". $row2['ext_id'] ."' style='float: left;padding-bottom: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;display: none;'>[- Hide Previous Versions]</div>";
									}
								}
								echo "<div class='clear'></div>";
							echo "</div>";
							echo "</td>";
							if ($startNewRow) {
								echo "<td class='even'>";
									echo "<div id='editExtReqDetail-". $row2['ext_id'] ."' style='cursor: pointer;padding-left: 15px;'>";
										echo "<img width='20' height='20' border='0' alt='Edit Requirement' src='images/edit_icon.png'>";
									echo "</div>";
								echo "</td>";
								
								$prevSubRefID = $row2['subject_ref_id'];
								$prevExtID = $row2['ext_id'];
								$rowLatestExt = $row2;
							}
							echo "<td class='center_r'>&nbsp;</td>";
							echo "</tr>";
							
							
						}
					}
			echo "</table><br>";
			echo "</div>";
			
			
			//technical requirements table
			echo "<div id='req_list_wrapper' ";
			if ($latestDiagramID != 0 OR $ext_req_id != 0)
				echo " style='display: none;'";
			echo ">";
			echo "<div id='req_marker'></div>";
			echo "<table class='projectInfo noTop' cellspacing=0>";
					echo "<thead>";
						echo "<tr>";
							echo "<th class='center_l'>&nbsp;</th>";						
							echo "<th class='project_name' colspan='3'><div style='float: left;padding-top: 7px;'>". $testAreaName ." - Technical Requirements</div>";
							
							/*
							//Requirements Summary Table
								echo "<div id='test_result_summary_Btn-".$current_ver_id ."-pid-0-tid-". $current_phase ."-phid' style='float: right;'>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Test Result Summary'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";		
							*/
							echo "</th>";
							echo "<th class='center_r'>&nbsp;</th>";
						echo "</tr>";
					echo "</thead>";	
					
					//requirement modification area
					echo "<tr class='fixed_data'>";
					echo "<td class='center_l'>&nbsp;</td>";
					echo "<td class='even' colspan='3'>";
						if ($req_id == 0 AND (!isset($_POST['header_id']) OR $_POST['header_id'] == 0)) {
						//Add new header
						echo "<div style='float: left;width: 100%;'>";
								
								echo "<div id='show_new_header_form' style='float: left;";
								if ($ext_req_id != 0 OR $req_id != 0 OR $latestDiagramID != 0)
									echo "display: none;";
								echo "'>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Add Section Header'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";	
								
								//Add new header
								echo "<div id='show_new_req_form' style='float: left;";
								if ($ext_req_id != 0 OR $req_id != 0 OR $latestDiagramID != 0)
									echo "display: none;";
								echo "'>";
									echo "<span class='ds'>";
										echo "<span class='lsbb'>";
											echo "<input class='lsb' type='button' value='Add Requirement'>";
										echo "</span>";
									echo "</span>";
								echo "</div>";
							
							//version filter
							//drop down menu
							echo "<div style='float: right;padding-top: 5px;padding-left: 5px;'>";
								echo "<select id='ver_filter_option'>";
									echo "<option value='0'>All Versions</option>";
									//get all versions
									$sqlSELECT = "SELECT * FROM ". $rms_version_table ." ORDER BY ver_id DESC";
									$result2 = $DB_SECURE->query($sqlSELECT);
									$rows2 = $result2->findAll();
									foreach($rows2 as $row2){
										echo "<option value='". $row2['ver_id'] ."'";
											if ($_POST['ver_id'] == $row2['ver_id'])
												echo " selected";
										echo ">". $row2['display_name'] ."</option>";
									}
								echo "</select>";
							echo "</div>";
						
							//filter ver button
							echo "<div id='filter_ver_btn' style='float: right;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Show Requirements In'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
						echo "</div>";
						}
						//add header form
						echo "<div id='add_header_form' style='padding-top: 10px;padding-bottom: 10px;";
							if (!isset($_POST['header_id']) OR $_POST['header_id'] == 0)
								echo "display: none;";
						echo "'>";
							echo "<b><u>";
							if ($_POST['header_id'] == 0)
								echo " Add New Section Header";
							else 
								echo " Edit Section Header";
							echo "</u></b><br>";
							echo "<form name='header_form' id='header_form'>";
							echo "<table class='addProject' cellspacing='0'>";
							
								//get current header info
								if (isset($_POST['header_id']) AND $_POST['header_id'] != 0) {
									$sqlSELECT = "
										SELECT * 
										FROM {$rms_req_header_table} 
										WHERE header_id = ?";

									$sqlParams = [
										(int)$_POST['header_id']
									];
									$sqlParamsType = "i";

									$resultHeader = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
									$rowHeader = $resultHeader->findOne();
									$parent_id = $rowHeader['parent_id'];
								}
								else
									$parent_id = 0;

								//parent header
								echo "<tr>";
									echo "<th class='row_name' width='150'>Add Under Section</th>";
									echo "<td class='input_data'>";
										//select header
										echo "<select id='header_option_header_form'>";
											echo "<option value='0'>--Root--</option>";
											//get all headers as drop down list option
											get_subject_req_n_header($_POST['tcg_subject'],$testAreaName,0,"",3,$parent_id,$_POST['header_id']);
										echo "</select>";
									echo "</td>";
								echo "</tr>";
								
								//header index
								echo "<tr>";
									echo "<th class='row_name' width='150'>Order Index</th>";
									echo "<td class='input_data'><div id='header_index_option_wrapper'>";
										//select index
										echo "<select id='header_index_option'>";
											echo "<option value='1'>First</option>";
											//get all headers under the same parent 
											$sqlSELECT = "
												SELECT header_name, header_index, header_id 
												FROM {$rms_req_header_table} 
												WHERE subject_id = ?";

											$sqlParams = [
												(int)$_POST['tcg_subject']
											];
											$sqlParamsType = "i";

											if ($_POST['header_id'] == 0) {
												$sqlSELECT .= " AND parent_id = 0";
											} else {
												$sqlSELECT .= " AND parent_id = ?";
												$sqlParams[] = (int)$rowHeader['parent_id'];
												$sqlParamsType .= "i";
											}

											$sqlSELECT .= " ORDER BY header_index";

											$resultSib = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
											$rowsSib = $resultSib->findAll();
											$count = $resultSib->getAffectedRows();

											if ($count > 0) {
												$found = false;
												foreach ($rowsSib as $rowSib) {
													if ($rowSib['header_id'] == $_POST['header_id']) {
														$found = true;
													} else {
														echo "<option value='" . ($rowSib['header_index'] + 1) . "'";
														if ($rowSib['header_id'] != $_POST['header_id'] && !$found) {
															echo " selected='selected'";
														}
														echo ">After: " . htmlspecialchars($rowSib['header_name']) . "</option>";
													}
												}
											}												
										echo "</select>";
									echo "</div></td>";
								echo "</tr>";
								
								//header
								echo "<tr>";
									echo "<th class='row_name' width='150'>Section Header Name</th>";
									echo "<td class='input_data'><input id='header_name' type='text' size='80' maxlength='500'";
									if (isset($_POST['header_id']) AND $_POST['header_id'] != 0 )
										echo "value='". $rowHeader['header_name'] ."'";
									echo "></td>";
								echo "</tr>";
								
								if (isset($_POST['header_id']) AND $_POST['header_id'] != 0 ) {
								//current header number
									echo "<tr>";
										echo "<th class='row_name' width='150'>Section Number</th>";
										echo "<td class='input_data'><div id='current_header_num'></div></td>";
									echo "</tr>";
								}
								
								//buttons
								echo "<tr>";
									echo "<td class='odd' colspan='4'>";
										if ($_POST['header_id'] != 0) {
											//Cancel button
											echo "<div id='cancelUpdateHeader_Btn' style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input class='lsb' type='button' value='Cancel'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";
											
											//update header button
											echo "<div id='updateHeader_Btn' style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input class='lsb' type='button' value='Update Section Header'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";											
										}
										else {
											//cancel form button
											echo "<div id='cancelHeader_Btn' style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input class='lsb' type='button' value='Cancel'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";
											
											//add button
											echo "<div id='addHeader_Btn' style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input class='lsb' type='button' value='Create Section Header'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";
										}
									echo "</td>";
								echo "</tr>";
							echo "</table>";
							echo "</form>";
							echo "<br>";
						echo "</div>";
										
						//add requirement form
						echo "<div id='add_req_form' style='padding-top: 10px;padding-bottom: 10px;";
							if ($req_id == 0 )
								echo "display: none;";
								
						echo "'>";
							echo "<b><u>";
								if ($req_id != 0) {
									echo "Edit Requirement";
								}
								else {
									echo "Add New Requirement";
								}
							echo "</u></b><br>";
							
							echo "<form id='imageform' method='post' enctype='multipart/form-data' action='ajaximage.php'>";
							echo "<table class='addProject' cellspacing='0'>";
								$rowCurrent = array();
								if ($req_id != 0) {
									//get existing req values
									$sqlSELECT = "
										SELECT * 
										FROM {$rms_req_table} 
										WHERE req_id = ?";

									$sqlParams = [
										(int)$req_id
									];
									$sqlParamsType = "i";

									$resultCurrent = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
									$rowCurrent = $resultCurrent->findOne();					
									
									//SPEC ID
									echo "<tr>";
										echo "<th class='row_name' width='150'>Spec ID</th>";
										echo "<td class='input_data'>";
											echo $testAreaName."-". $rowCurrent['subject_ref_id'];
										echo "</td>";
									echo "</tr>";
								}
								
								//header
								echo "<tr>";
									echo "<th class='row_name' width='150'>Section Header</th>";
									echo "<td class='input_data'>";
										//select header
										echo "<select id='header_option_req_form' ";
											if (isset($rowCurrent['format_id']) AND $rowCurrent['format_id'] > 1) {
												echo " disabled='disabled'";
											}
										echo ">";
											//if ($req_id != 0) {
												echo "<option value='0'>--Root--</option>";
											//}
											//get all headers as drop down list option
											$correctHeaderID = 0;
											if (isset($rowCurrent['header_id']) AND $rowCurrent['header_id'] != -1) 
												$correctHeaderID = $rowCurrent['header_id'];
											get_subject_req_n_header($_POST['tcg_subject'],$testAreaName,0,"",2,$correctHeaderID,0);
										echo "</select>";
									echo "</td>";
								echo "</tr>";
								
								//Order Index
								echo "<tr>";
									echo "<th class='row_name' width='150'>Order Index</th>";
									echo "<td class='input_data'>";
										//select order index
										echo "<div id='reqIndexWrapper'>";
										echo "<select id='req_order_index' ";
											if (isset($rowCurrent['format_id']) AND $rowCurrent['format_id'] > 1) {
												echo " disabled='disabled'";
											}
										echo ">";
												echo "<option value='1'>First</option>";
													//if there are requirements with bullet_order=0, then fix ordering first
													$sqlSELECT = "
														SELECT req_id 
														FROM {$rms_req_table} 
														WHERE subject_id = ?";

													$sqlParams = [
														(int)$_POST['tcg_subject']
													];
													$sqlParamsType = "i";

													if ($req_id != 0) {
														$sqlSELECT .= " AND header_id = ?";
														$sqlParams[] = (int)$rowCurrent['header_id'];
														$sqlParamsType .= "i";
													} else {
														$sqlSELECT .= " AND header_id = 0";
													}

													$sqlSELECT .= " AND bullet_index = 0 AND format_id = 1";

													$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
													$countTemp = $resultTemp->getAffectedRows();
													
													if ($countTemp > 0) {
														//fix ordering for bullets
														$sqlSELECT = "
															SELECT req_id 
															FROM {$rms_req_table} 
															WHERE subject_id = ?";

														$sqlParams = [
															(int)$_POST['tcg_subject']
														];
														$sqlParamsType = "i";

														if ($req_id != 0) {
															$sqlSELECT .= " AND header_id = ?";
															$sqlParams[] = (int)$rowCurrent['header_id'];
															$sqlParamsType .= "i";
														} else {
															$sqlSELECT .= " AND header_id = 0";
														}

														$sqlSELECT .= " AND format_id = 1 ORDER BY bullet_index ASC, subject_ref_id ASC, req_version DESC";

														$resultIndex = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
														$rowsIndex = $resultIndex->findAll();
														$countIndex = $resultIndex->getAffectedRows();

														if ($countIndex > 0) {
															$order_index = 1;
															foreach ($rowsIndex as $rowIndex) {
																$updateSQL = "
																	UPDATE {$rms_req_table} 
																	SET bullet_index = ? 
																	WHERE req_id = ?";

																$updateParams = [
																	(int)$order_index,
																	(int)$rowIndex['req_id']
																];
																$updateParamsType = "ii";

																$updateResult = $DB_SECURE->query($updateSQL, $updateParams, $updateParamsType);
																
																if ($updateResult->getAffectedRows() === -1) {
																	db_fail('Unable to fix Requirement Order Index', $DB_SECURE->getError());
																}
																
																$order_index++;
															}
														}
													}												
													//get all requirement under header as drop down list option
													$sqlSELECT = "
														SELECT * 
														FROM {$rms_req_table}
														WHERE subject_id = ?";

													$sqlParams = [
														(int)$_POST['tcg_subject']
													];
													$sqlParamsType = "i";

													if ($req_id != 0) {
														$sqlSELECT .= " AND header_id = ?";
														$sqlParams[] = (int)$rowCurrent['header_id'];
														$sqlParamsType .= "i";
													} else {
														$sqlSELECT .= " AND header_id = 0";
													}

													$sqlSELECT .= " AND req_id <> ? AND format_id = 1 
														ORDER BY bullet_index ASC, subject_ref_id ASC, req_version DESC";

													$sqlParams[] = (int)$req_id;
													$sqlParamsType .= "i";

													$resultIndex = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
													$countIndex = $resultIndex->getAffectedRows();
													$rowsIndex = $resultIndex->findAll();	
													
													if ($countIndex > 0) {
														$lastSubRefID = 0;
														$found = false;
														foreach($rowsIndex as $rowIndex){
															//check if this is the latest version. if not, dont show
															$sqlSELECT = "
																SELECT req_id 
																FROM {$rms_req_table} 
																WHERE subject_id = ? 
																AND subject_ref_id = ? 
																ORDER BY req_version DESC";

															$sqlParams = [
																(int)$_POST['tcg_subject'],
																(int)$rowIndex['subject_ref_id']
															];
															$sqlParamsType = "ii";

															$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
															$rowTemp = $resultTemp->findOne();
															
															if ($rowTemp['req_id'] == $rowIndex['req_id'] ) {
																															
																//show requirements under same header sorted by order index
																echo "<option value='". ($rowIndex['bullet_index']+1) ."'";
																if ($rowIndex['bullet_index']>=$rowCurrent['bullet_index'] AND $req_id != 0)
																	$found = true;
																if ($req_id != 0 AND !$found) {
																	echo " selected='selected'";	
																}
																echo ">After: ". $testAreaName ."-". $rowIndex['subject_ref_id'] ." - ". substr($rowIndex['requirement_description'],0,50);
																if (strlen($rowIndex['requirement_description']) > 50)
																	echo "...";
																echo "</option>";
																
																
															}
														}
													}
												echo "</select>";
											echo "</div>";
									echo "</td>";
								echo "</tr>";
								
								//specification
								echo "<tr>";
									echo "<th class='row_name' width='150'>Specification</th>";
									echo "<td class='input_data'><textarea id='specification' rows='3' cols='90'>";
										if ($req_id != 0) {
											echo htmlspecialchars($rowCurrent['requirement_description'], ENT_QUOTES);
										}
									echo "</textarea></td>";
								echo "</tr>";
								
								//Requirement Level
								echo "<tr>";
									echo "<th class='row_name'>Requirement Level</th>";
									//drop down list of req levels
									echo "<td class='input_data'><select id='req_lvl'>";
	
									//get req levels from db
									$sqlSELECT = "
										SELECT * 
										FROM {$rms_req_level_table}
										ORDER BY req_level_id";

									$result2 = $DB_SECURE->query($sqlSELECT);
									$rows2 = $result2->findAll();

									foreach ($rows2 as $row2) {
										// Output each req level as an option
										echo "<option value='" . htmlspecialchars($row2['req_level_id']) . "'";
										if ($req_id != 0 && $rowCurrent['req_level'] == $row2['req_level_id']) {
											echo " selected='selected'";
										}
										echo ">" . htmlspecialchars($row2['display_name']) . " - (" . htmlspecialchars($row2['description']) . ")</option>";
									}
									echo "</select></td>";									
								echo "</tr>";
								
								//internal comment
								echo "<tr>";
									echo "<th class='row_name'>Internal Comment</th>";
									echo "<td class='input_data'><textarea id='internal_comment' rows='3' cols='90'>";
										if ($req_id != 0) {
											echo htmlspecialchars($rowCurrent['internal_comment'], ENT_QUOTES);
										}
									echo "</textarea></td>";
								echo "</tr>";
							
								//external requirement
								echo "<tr>";
									echo "<th class='row_name'>External Requirement</th>";
									echo "<td class='input_data'>";
										//import ext req button
										echo "<div style='padding: 5px;padding-top: 7px;float: left;'>Select External Requirements from <u><i>External Requirements tab</i></u> and click on Modify button when you are done.</div>";
										echo "<div id='attach_ext_req_btn' style='float: left;'>";
											echo "<span class='ds' style=''>";
												echo "<span class='lsbb'>";
													echo "<input class='lsb' type='button' value='Modify'>";
												echo "</span>";
											echo "</span>";
										echo "</div>";
										
										//remove ext req button
										echo "<div id='remove_ext_req_btn' style='float: left;'>";
											echo "<span class='ds' style=''>";
												echo "<span class='lsbb'>";
													echo "<input class='lsb' type='button' value='Remove All'>";
												echo "</span>";
											echo "</span>";
										echo "</div>";
										
										echo "<div class='clear'></div>";
										
										//div to display the ext req
										echo "<div id='selected_ext_req_displayName_list' style='padding-left: 5px;'><b>Selected:</b> ";
											if (!isset($display_ext_req_list) OR $display_ext_req_list == '') 
												echo "N/A";
											else { 
												echo substr($display_ext_req_list,0,-2);											
											}
										echo "</div>";
										//div to store selected ext_req
										echo "<div id='selected_ext_req_list' style='display: none;'>";
										if (isset($rowCurrent['external_requirement'])) {
											echo $rowCurrent['external_requirement'];											
										}
										echo "</div>";
									echo "</td>";
								echo "</tr>";
								
								//diagram
								echo "<tr>";
									echo "<th class='row_name'>Visual Aids</th>";
									echo "<td class='input_data'>";	
										//import diagram button
										echo "<div style='padding: 5px;padding-top: 7px;float: left;'>Select Visual Aids from <u><i>Visual Aids tab</i></u> and click on Modify button when you are done.</div>";
										echo "<div id='attach_diagram_btn' style='float: left;'>";
											echo "<span class='ds' style=''>";
												echo "<span class='lsbb'>";
													echo "<input class='lsb' type='button' value='Modify'>";
												echo "</span>";
											echo "</span>";
										echo "</div>";
										
										//remove diagram button
										echo "<div id='remove_diagram_btn' style='float: left;'>";
											echo "<span class='ds' style=''>";
												echo "<span class='lsbb'>";
													echo "<input class='lsb' type='button' value='Remove All'>";
												echo "</span>";
											echo "</span>";
										echo "</div>";
										
										echo "<div class='clear'></div>";
										
										//div to display the diagram
										echo "<div id='selected_diagrams_displayName_list' style='padding-left: 5px;'><b>Selected:</b> ";
											if (!isset($display_diagram_list) OR $display_diagram_list == '') 
												echo "N/A";
											else { 
												echo substr($display_diagram_list,0,-2);											
											}
										echo "</div>";
										//div to store selected diagrams
										echo "<div id='selected_diagrams_list' style='display: none;'>";
										if (isset($rowCurrent['diagram'])) {
											echo $rowCurrent['diagram'];											
										}
										echo "</div>";
										
										
										
									echo "</td>";
									
								echo "</tr>";
								
								//Default Issue Priority
								/*
								echo "<tr>";
									echo "<th class='row_name'>Default Issue Priority</th>";
									//drop down list of req levels
									echo "<td class='input_data'><select id='issue_lvl'>";
	
									//get issue levels from db
									$sqlSELECT = "SELECT * FROM ". $rms_issue_level_table;
									$sqlSELECT = $sqlSELECT. " ORDER BY issue_level";
									$result2 = mysql_query($sqlSELECT);
	
									while($row2 = mysql_fetch_array($result2)){
										//output each issue level as an option
										echo "<option value='". $row2['issue_level_id'] ."'";
											if ($req_id != 0 AND $rowCurrent['issue_level'] == $row2['issue_level_id']) {
												echo " selected='selected'";
											}
										echo ">". $row2['display_name'] ."</option>";
									}
									echo "</select></td>";									
								echo "</tr>";
								*/
								
								//scope filtering option
								echo "<tr>";
									echo "<th class='row_name'>Scope Options</th>";
									echo "<td class='input_data'>";
										//Device Category
										echo "<div style='float: left;padding-left: 10px;padding-right: 50px;'>";
											//group title
											echo "<div>";
												echo "<div style='padding-left: 5px;text-decoration: underline;font-weight: bold;'>Device Category</div>";
											echo "</div>";
											$sqlSELECT = "
												SELECT * 
												FROM {$category_table}
												ORDER BY device_category_id";

											$result2 = $DB_SECURE->query($sqlSELECT);
											$rows2 = $result2->findAll();

											foreach ($rows2 as $row2) {
												// Output device category choice in db
												echo "<div>";
												echo "<div style='float: left;'>";
												echo "<input type='checkbox' name='device_category' value='" . htmlspecialchars($row2['device_category_id']) . "'";
												
												if ($req_id != 0 && strpos($rowCurrent['device_category'], "::" . $row2['device_category_id'] . "::") !== false) {
													echo " checked='checked'";
												}
												
												echo "></div>";
												echo "<div style='padding-top: 2px;float: left;'>" . htmlspecialchars($row2['display_name']) . "</div>";
												echo "<div class='clear'></div>";
												echo "</div>";
											}
										echo "</div>";
										
										/*
										//Core/Regression (this option will affect in different phases)
										echo "<div style='float: left;padding-left: 10px;padding-right: 50px;'>";
											//group title
											echo "<div>";
												echo "<div style='padding-left: 5px;text-decoration: underline;font-weight: bold;'>Core</div>";
											echo "</div>";
											
											//core
											echo "<div>";
												echo "<div style='float: left;'><input type='radio' name='core' value='1'";
													if ($req_id != 0 AND $rowCurrent['core'] == 1) {
														echo " checked='checked'";
													}
												echo "></div>";
												echo "<div style='padding-top: 2px;float: left;'>Core</div>";
												echo "<div class='clear'></div>";
											echo "</div>";
											
											//Regression
											echo "<div>";
												echo "<div style='float: left;'><input type='radio' name='core' value='0'";
													if ($req_id != 0 AND $rowCurrent['core'] == 0) {
														echo " checked='checked'";
													}
												echo "></div>";
												echo "<div style='padding-top: 2px;float: left;'>Regression</div>";
											echo "</div>";
										echo "</div>";
										*/
										/*
										//Multibrand
										echo "<div style='float: left;padding-right: 50px;'>";
											//group title
											echo "<div>";
												echo "<div style='padding-left: 5px; text-decoration: underline;font-weight: bold;'>Multi-brand</div>";
											echo "</div>";
											$sqlSELECT = "SELECT * FROM ". $rms_multibrand_table;
											$sqlSELECT = $sqlSELECT ." ORDER BY multibrand_id";
											$result2 = mysql_query($sqlSELECT);
											while($row2 = mysql_fetch_array($result2)) {
												echo "<div>";
													echo "<div style='float: left;'><input type='radio' name='multibrand' value='". $row2['multibrand_id'] ."'";
														if ($req_id != 0 AND $rowCurrent['multibrand'] == $row2['multibrand_id']) {
															echo " checked='checked'";
														}
													echo "></div>";
													echo "<div style='padding-top: 2px;float: left;width: 80px;'>". $row2['display_name'] ."</div>";		
													echo "<div class='clear'></div>";
												echo "</div>";
											}
										echo "</div>";
										*/
										//brands
										echo "<div style='float: left;padding-left: 10px;'>";
											//group title
											echo "<div>";
												echo "<div style='padding-left: 5px; text-decoration: underline;font-weight: bold;'>Brand</div>";
											echo "</div>";
											//All-Brand (this type of test case will be included in all brand
											echo "<div>";
												//brand options
												$sqlSELECT = "
													SELECT brand_id, display_name 
													FROM {$brand_table}";

												$result = $DB_SECURE->query($sqlSELECT);
												$rows = $result->findAll();

												foreach ($rows as $row) {
													echo "<div>";
													echo "<div style='float: left;'>";
													echo "<input type='checkbox' name='brand_option' value='" . htmlspecialchars($row['brand_id']) . "'";
													
													if ($req_id != 0 && strpos($rowCurrent['brands'], "::" . $row['brand_id'] . "::") !== false) {
														echo " checked='checked'";
													}
													
													echo "/></div>";
													echo "<div style='padding-top: 2px;float: left;'>" . htmlspecialchars($row['display_name']) . "</div>";
													echo "<div class='clear'></div>";
													echo "</div>";
												}
											echo "</div>";
										echo "</div>";
										
										//Exclude From
										echo "<div style='float: left;padding-left: 60px;'>";
											//group title
											echo "<div>";
												echo "<div style='padding-left: 5px; text-decoration: underline;font-weight: bold;'>Exclude From</div>";
											echo "</div>";
											//CM / Spec
											echo "<div>";
												//exclude options
												//CM
												echo "<div>";
													echo "<div style='float: left;'><input type='checkbox' id='exclude_cm_option' ";
														if ($req_id != 0 AND $rowCurrent['exclude_from_cm'] == 1){
															echo " checked='checked'";														
														}
													echo "/></div>";
													echo "<div style='padding-top: 2px;float: left;'>CM</div>";
													echo "<div class='clear'></div>";
												echo "</div>";
												
												//Spec
												echo "<div>";
													echo "<div style='float: left;'><input type='checkbox' id='exclude_spec_option' ";
														if ($req_id != 0 AND $rowCurrent['exclude_from_spec'] == 1){
															echo " checked='checked'";														
														}
													echo "/></div>";
													echo "<div style='padding-top: 2px;float: left;'>Spec</div>";
													echo "<div class='clear'></div>";
												echo "</div>";
											echo "</div>";
										echo "</div>";
										
										
									echo "</td>";
								echo "</tr>";
								
								if ($req_id !=0) {
								//version
								echo "<tr>";
									echo "<th class='row_name'>Requirement Version</th>";
									echo "<td class='input_data' style='padding-left: 10px;'>";
										echo $rowCurrent['req_version'];
									echo "</td>";									
								echo "</tr>";
								}
								//inscope versions
								echo "<tr>";
									echo "<th class='row_name'>Include Into</th>";
									//drop down list of req levels
									echo "<td class='input_data'>";
										//Published In
										echo "<div style='float: left;padding-left: 10px;padding-right: 50px;'>";
											if ($req_id != 0) {
												//get all previous versions
												$sqlSELECT = "
													SELECT version 
													FROM {$rms_req_table} 
													WHERE subject_ref_id = ? 
													AND subject_id = ? 
													AND req_id <> ?";

												$sqlParams = [
													(int)$rowCurrent['subject_ref_id'],
													(int)$rowCurrent['subject_id'],
													(int)$rowCurrent['req_id']
												];
												$sqlParamsType = "iii";

												$resultPrev = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
												$rowsPrev = $resultPrev->findAll();
												$count = $resultPrev->getAffectedRows();

												$allVersion = $rowCurrent['version'];
												if ($count > 0) {
													foreach ($rowsPrev as $rowPrev) {
														$allVersion .= $rowPrev['version'];
													}
												}
											}
											else
												$allVersion = ',';
											//group title
											$sqlSELECT = "SELECT * FROM ". $rms_version_table;
											$sqlSELECT = $sqlSELECT ." ORDER BY ver_id";
											$result2 = $DB_SECURE->query($sqlSELECT);
											$rows2 = $result2->findAll();
											foreach($rows2 as $row2){
												if (($req_id == 0 AND $row2['status'] == 0) OR $req_id != 0) {
													//output versions in db
													echo "<div style='float: left;'>";
														echo "<div style='float: left;'><input type='checkbox' name='versions' value='". $row2['ver_id'] ."'";
															if ($req_id != 0 AND $row2['status'] == 1 AND strpos($allVersion,",".$row2['ver_id'].",") !== false){
																echo " checked='checked'";														
															}
															elseif ($req_id != 0 AND $row2['status'] == 0 AND strpos($rowCurrent['version'],",".$row2['ver_id'].",") !== false){
																echo " checked='checked'";														
															}
															
															if ($row2['status'] == 1) {
																echo "disabled='disabled'";
															}
															
														echo "></div>";
														echo "<div style='padding-top: 2px;float: left;'>". $row2['display_name'] ."</div>";
														echo "<div class='clear'></div>";
													echo "</div>";
												}
											}
										echo "</div>";
									echo "</td>";									
								echo "</tr>";
								
								
								//Format
								echo "<tr>";
									echo "<th class='row_name'>Format</th>";
									echo "<td class='input_data' style='padding-left: 10px;'>";
										$sqlSELECT = "SELECT * FROM ". $rms_format_table;
										$result2 = $DB_SECURE->query($sqlSELECT);
										$rows2 = $result2->findAll();
										foreach($rows2 as $row2){
											echo "<div style='padding-right: 50px;float: left;'><input type='radio' name='format' value='". $row2['format_id'] ."' ";
											if ((isset($rowCurrent['format_id']) AND $rowCurrent['format_id'] == $row2['format_id']) OR ($req_id==0 AND $row2['format_id']==1)) 
												echo "checked ";
											echo "/> ". $row2['display_name'] ."</div>";
										}
										echo "<div class='clear'></div>";
										
										//Bullet parent selector
										echo "<div style='padding: 10px;'>Bullet Under Requirement: ";
											echo "<select id='bullet_parent_id' ";
											if ((isset($rowCurrent['format_id']) AND ($rowCurrent['format_id'] == 1 OR $rowCurrent['format_id']==4)) OR $req_id==0) 
												echo "disabled='disabled' ";
											echo ">";
												echo "<option value='0' ";
												if (isset($rowCurrent['bullet_parent_id']) AND $rowCurrent['bullet_parent_id'] == 0)
													echo "selected='selected' ";
												echo ">Please Select...</option>";
												$sqlSELECT = "
													SELECT A.req_version, A.subject_ref_id, A.req_id, A.requirement_description 
													FROM {$rms_req_table} AS A
													INNER JOIN (
														SELECT subject_ref_id, MAX(req_version) AS MaxVer 
														FROM {$rms_req_table} 
														WHERE subject_id = ? 
														GROUP BY subject_ref_id
													) AS B ON A.subject_ref_id = B.subject_ref_id AND A.req_version = B.MaxVer
													WHERE A.subject_id = ? AND A.req_id <> ?
													ORDER BY A.subject_ref_id";

												$sqlParams = [
													(int)$_POST['tcg_subject'],
													(int)$_POST['tcg_subject'],
													(int)$req_id
												];
												$sqlParamsType = "iii";

												$result3 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
												$rows3 = $result3->findAll();
												$count = $result3->getAffectedRows();

												if ($count > 0) {
													foreach ($rows3 as $row3) {
														echo "<option value='" . htmlspecialchars($row3['req_id']) . "' ";
														if (isset($rowCurrent['bullet_parent_id']) && $rowCurrent['bullet_parent_id'] == $row3['req_id']) {
															echo "selected='selected' ";
														}
														echo ">" . htmlspecialchars($testAreaName . "-" . $row3['subject_ref_id']) . " - " . 
															htmlspecialchars(substr($row3['requirement_description'], 0, 50));
														if (strlen($row3['requirement_description']) > 50) {
															echo "...";
														}
														echo "</option>";
													}
												}
											echo "</select>";
										echo "</div>";
										
										//bullet index (for ordered bullet only)
										echo "<div style='padding: 10px;padding-top: 0;'>Bullet Index: ";
										
											echo "<div id='bulletIndexWrapper' style='display: inline;'><select id='bullet_index' ";
											if (isset($rowCurrent['format_id']) AND $rowCurrent['format_id'] != 3 AND $rowCurrent['format_id'] !=2) 
												echo "disabled='disabled' ";
											echo ">";
												echo "<option value='1'>First</option>";
												if (isset($rowCurrent['bullet_parent_id']) AND $rowCurrent['bullet_parent_id'] != 0) {
													$sqlSELECT = "
														SELECT req_id, subject_id, subject_ref_id, bullet_index, requirement_description 
														FROM {$rms_req_table}
														WHERE bullet_parent_id = ? AND req_id <> ?
														ORDER BY bullet_index, req_version DESC";

													$sqlParams = [
														(int)$rowCurrent['bullet_parent_id'],
														(int)$rowCurrent['req_id']
													];
													$sqlParamsType = "ii";

													$result3 = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
													$rows3 = $result3->findAll();
													$count = $result3->getAffectedRows();
													
													if ($count>0) {
														foreach($rows3 as $row3){
															//check if this is the latest version, if not, don't display
															$sqlSELECT = "
																SELECT req_id 
																FROM {$rms_req_table} 
																WHERE subject_ref_id = ? 
																AND subject_id = ? 
																ORDER BY req_version DESC";

															$sqlParams = [
																(int)$row3['subject_ref_id'],
																(int)$row3['subject_id']
															];
															$sqlParamsType = "ii";

															$resultTemp = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
															$rowTemp = $resultTemp->findOne();
															if ($rowTemp['req_id'] == $row3['req_id']) {
																echo "<option value='". ($row3['bullet_index']+1) ."' ";
																if ($rowCurrent['bullet_index'] > $row3['bullet_index'])
																	echo "selected='selected' ";
																echo ">After: ". $testAreaName."-".$row3['subject_ref_id']." - ". substr($row3['requirement_description'],0,50);
																if (strlen($row3['requirement_description']) > 50)
																	echo "...";
																echo "</option>";	
															}
														}
													}
												}
											echo "</select></div>";
										echo "</div>";
									echo "</td>";									
								echo "</tr>";
								
								//buttons
								echo "<tr>";
									echo "<td class='odd' colspan='4'>";
										
										if ($req_id != 0) {
											//Cancel button
											echo "<div id='cancelReqUpdate_Btn' style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input class='lsb' type='button' value='Cancel'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";
											
											//update requirement button
											echo "<div id='updateReq_Btn' style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input class='lsb' type='button' value='Update Requirement'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";											
										}
										else {
											//cancel form button
											echo "<div id='cancelReq_Btn' style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input class='lsb' type='button' value='Cancel'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";
											
											//add button
											echo "<div id='addReq_Btn' style='float: right;'>";
												echo "<span class='ds' style=''>";
													echo "<span class='lsbb'>";
														echo "<input class='lsb' type='button' value='Create Requirement'>";
													echo "</span>";
												echo "</span>";
											echo "</div>";
										}

										//Previous versions
										if ($req_id != 0) {
											$sqlSELECT = "
												SELECT req.*, user.display_name AS modifier_name 
												FROM {$rms_req_table} AS req
												LEFT JOIN {$user_table} AS user ON user.user_id = req.modified_by
												WHERE req.subject_ref_id = ?
												AND req.subject_id = ?
												AND req.req_id <> ?
												ORDER BY version DESC";

											$sqlParams = [
												(int)$rowCurrent['subject_ref_id'],
												(int)$rowCurrent['subject_id'],
												(int)$rowCurrent['req_id']
											];
											$sqlParamsType = "iii";

											$resultPrevVer = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
											$rowsPrevVer = $resultPrevVer->findAll();
											$count = $resultPrevVer->getAffectedRows();

											if ($count > 0) { 
												echo "<div id='req_form_showPrev_btn' style='float: left;padding-top: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;'>[+ Show Previous Versions]</div>";
												echo "<div id='req_form_hidePrev_btn' style='float: left;padding-top: 7px;padding-left: 10px;font-weight: bold;cursor: pointer;display: none;'>[- Hide Previous Versions]</div>";
											}
										}
									echo "</td>";
								echo "</tr>";
								
								//Previous versions
									if ($req_id != 0) {									
										if ($count > 0) {
											echo "<tr id='req_edit_prev_row' style='display: none;'>"; 
												echo "<th class='row_name' width='150' style='background-color: #EDF9E1;'>Previous Versions</th>";
												echo "<td class='input_data'>";
													foreach ($rowsPrevVer as $rowPrevVer) {
														echo "<div style='padding-top: 20px;padding-bottom: 10px;'>";
															echo "<span class='separator' style='padding-left: 10px;'>Version</span> ". $rowPrevVer['req_version'];
															echo "<span class='separator' style='padding-left: 10px;'>Last Modified:</span> ". $rowPrevVer['last_modified'];
															if ($rowPrevVer['modifier_name'] == '')
																$modifierName = "N/A";
															else
																$modifierName = $rowPrevVer['modifier_name'];
															echo "<span class='separator' style='padding-left: 50px;'>Modified By:</span> ". $modifierName;
														echo "</div>";
														echo "<div style='padding-bottom: 20px;'>";
														
															//specification
															echo "<div style='padding-left: 10px; width: 750px;padding-bottom: 10px;'><span class='separator'>Specification ";
															//compare with current version
															if (toMagicQuoteString($rowCurrent['requirement_description']) != toMagicQuoteString($rowPrevVer['requirement_description']))
																echo "<span style='color: red;'>&lowast;</span>";
															echo "</span> ";
															if ($rowPrevVer['requirement_description']=='')
																echo "N/A";
															else
																echo nl2br($rowPrevVer['requirement_description']);
															echo "</div>";
															echo "<div style='padding-left: 10px; width: 750px;;padding-bottom: 10px;'><span class='separator' >Requirement Level ";
															//compare with current version
															if ($rowCurrent['req_level'] != $rowPrevVer['req_level'])
																echo "<span style='color: red;'>&lowast;</span>";
															echo "</span> ";
															$sqlSELECT = "
																SELECT display_name, description 
																FROM {$rms_req_level_table} 
																WHERE req_level_id = ?";

															$sqlParams = [
																(int)$rowPrevVer['req_level']
															];
															$sqlParamsType = "i";

															$resultReqLvl = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
															$rowReqLvl = $resultReqLvl->findOne();
															
															echo $rowReqLvl['display_name']." - (".$rowReqLvl['description'] .")";															
															echo "</div>";
															echo "<div style='padding-left: 10px; width: 750px;;padding-bottom: 10px;'><span class='separator' >Internal Comment ";
															//compare with current version
															if (toMagicQuoteString($rowCurrent['internal_comment']) != toMagicQuoteString($rowPrevVer['internal_comment']))
																echo "<span style='color: red;'>&lowast;</span>";
															echo "</span> ";
															if ($rowPrevVer['internal_comment'] =='' )
																echo "N/A";
															else
																echo $rowPrevVer['internal_comment'];
															echo "</div>";
															echo "<div style='padding-left: 10px; width: 750px;padding-bottom: 10px;'><span class='separator'>External Requirements ";
															//compare with current version
															if ($rowCurrent['external_requirement'] != $rowPrevVer['external_requirement'])
																echo "<span style='color: red;'>&lowast;</span>";
															echo "</span> ";
															if ($rowPrevVer['external_requirement']=='::')
																echo "N/A";
															else {
																//get display name of external requirements
																$extList = '';
																$sqlSELECT = "
																	SELECT subject_ref_id, version, ext_id 
																	FROM {$rms_external_requirement_table} 
																	WHERE ? LIKE CONCAT('%::', ext_id, '::%')";

																$sqlParams = [
																	$rowPrevVer['external_requirement']
																];
																$sqlParamsType = "s";

																$resultExt = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
																$rowsExt = $resultExt->findAll();

																foreach ($rowsExt as $rowExt) {
																	$extList .= "<div style='display: inline;cursor: pointer;font-weight: bold;text-decoration:underline; color: #0000CC;' id='showExt-" . htmlspecialchars($rowExt['ext_id']) . "'>";
																	$extList .= htmlspecialchars($testAreaName . "-Ex-" . $rowExt['subject_ref_id'] . " (Ver." . $rowExt['version'] . ")");
																	$extList .= "</div>, ";
																}

																echo rtrim($extList, ', ');
															}
															echo "</div>";
															
															echo "<div style='padding-left: 10px; width: 750px;padding-bottom: 10px;'><span class='separator'>Visual Aids ";
															//compare with current version
															if ($rowCurrent['diagram'] != $rowPrevVer['diagram'])
																echo "<span style='color: red;'>&lowast;</span>";
															echo "</span> ";
															if ($rowPrevVer['diagram']=='::' OR $rowPrevVer['diagram']=='')
																echo "N/A";
															else {
																//get display name of diagram
																$diaList = '';
																$sqlSELECT = "
																	SELECT subject_ref_id, version, diagram_id 
																	FROM {$rms_diagram_table} 
																	WHERE ? LIKE CONCAT('%::', diagram_id, '::%')";

																$sqlParams = [
																	$rowPrevVer['diagram']
																];
																$sqlParamsType = "s";

																$resultDia = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
																$rowsDia = $resultDia->findAll();

																foreach ($rowsDia as $rowDia) {
																	$diaList .= "<div style='display: inline;cursor: pointer;font-weight: bold;text-decoration:underline; color: #0000CC;' id='showDia-" . htmlspecialchars($rowDia['diagram_id']) . "'>";
																	$diaList .= htmlspecialchars($testAreaName . "-VA-" . $rowDia['subject_ref_id'] . " (Ver." . $rowDia['version'] . ")");
																	$diaList .= "</div>, ";
																}

																echo rtrim($diaList, ', ');
															}
															echo "</div>";
															
															echo "<div style='padding-left: 10px; width: 750px;padding-bottom: 10px;'><span class='separator' >Device Category ";
															//compare with current version
															if ($rowCurrent['device_category'] != $rowPrevVer['device_category'])
																echo "<span style='color: red;'>&lowast;</span>";
															echo "</span> ";
																//get display name of device category
																$catList = '';
																$sqlSELECT = "
																	SELECT display_name 
																	FROM {$category_table} 
																	WHERE ? LIKE CONCAT('%::', device_category_id, '::%')";

																$sqlParams = [
																	$rowPrevVer['device_category']
																];
																$sqlParamsType = "s";

																$resultCat = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
																$rowsCat = $resultCat->findAll();

																foreach ($rowsCat as $rowCat) {
																	$catList .= htmlspecialchars($rowCat['display_name']) . ", ";
																}

																$catList = rtrim($catList, ', ');
																echo substr($catList,0,-2);
															echo "</div>";
															
															echo "<div style='padding-left: 10px; width: 750px;padding-bottom: 10px;'><span class='separator' >Brands ";
															//compare with current version
															if ($rowCurrent['brands'] != $rowPrevVer['brands'])
																echo "<span style='color: red;'>&lowast;</span>";
															echo "</span> ";
																//get display name of brands
																$brandList = '';
																$sqlSELECT = "
																	SELECT display_name 
																	FROM {$brand_table} 
																	WHERE ? LIKE CONCAT('%::', brand_id, '::%')";

																$sqlParams = [
																	$rowPrevVer['brands']
																];
																$sqlParamsType = "s";

																$resultBrand = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
																$rowsBrand = $resultBrand->findAll();

																foreach ($rowsBrand as $rowBrand) {
																	$brandList .= htmlspecialchars($rowBrand['display_name']) . ", ";
																}

																$brandList = rtrim($brandList, ', ');
																echo substr($brandList,0,-2);
															echo "</div>";
															
															echo "<div style='padding-left: 10px; width: 750px;padding-bottom: 10px;'><span class='separator' >Exclude From ";
															//compare with current version
															if (($rowCurrent['exclude_from_cm'] != $rowPrevVer['exclude_from_cm']) OR ($rowCurrent['exclude_from_spec'] != $rowPrevVer['exclude_from_spec']))
																echo "<span style='color: red;'>&lowast;</span>";
															echo "</span> ";
																$excludeList = ", ";
																if ($rowPrevVer['exclude_from_cm'] == 1) 
																	$excludeList = $excludeList. "CM, ";
																	
																if ($rowPrevVer['exclude_from_spec'] == 1) 
																	$excludeList = $excludeList. "Spec, ";
																	
																if ($excludeList == ", ")
																	echo "N/A";
																else
																	echo substr($excludeList,2,-2);
															echo "</div>";
															
															echo "<span class='separator' style='padding-left: 10px;'>Used In Version</span> ";
														
														
															//get version used on req that uses this diagram id
															$inVer = $rowPrevVer['version'];
															if ($inVer != '' AND $inVer !=',') {						
																$sqlSELECT = "
																	SELECT ver_id, display_name 
																	FROM {$rms_version_table} AS ver
																	WHERE ? LIKE CONCAT('%,', ver_id, ',%')";

																$sqlParams = [
																	$inVer
																];
																$sqlParamsType = "s";

																$resultIn = $DB_SECURE->query($sqlSELECT, $sqlParams, $sqlParamsType);
																$rowsIn = $resultIn->findAll();
																$count = $resultIn->getAffectedRows();

																if ($count > 0) {
																	$inVer = '';
																	foreach ($rowsIn as $rowIn) {
																		$inVer .= htmlspecialchars($rowIn['display_name']) . ", ";
																	}
																	echo rtrim($inVer, ', ');
																} else {
																	echo "N/A";
																}
															}
															else
																echo "N/A";														
															echo "</div>";
															
														echo "</div>";
														echo "<hr style='border-top: solid 1px #e2e2e2'>"; 
													}												
												echo "</td>";
											echo "</tr>";
										}
									}
								
								
							echo "</table>";
							echo "</form>";
							echo "<br>";
						echo "</div>";		
						
					echo "</td>";
					echo "<td class='center_r'>&nbsp;</td>";
					echo "</tr>";
					echo "</table>";
					
					echo "<table class='projectInfo' cellspacing=0>";
					echo "<thead>";
						echo "<tr class='col_name' >";
							echo "<th class='center_l' rowspan='2'>&nbsp;</th>";
							echo "<th width='60' rowspan='2' style='text-align: center;vertical-align: top;'>Spec ID</th>";
							echo "<th rowspan='2' style='text-align: center;vertical-align: top;'>Specification</th>";
							echo "<th width='30' rowspan='2' style='text-align: center;vertical-align: top;'>Req Lvl</th>";
							echo "<th width='90' colspan='3'style='text-align: center;vertical-align: top;border: 0;'>Device Category</th>";
							//echo "<th width='30' rowspan='2' style='text-align: center;vertical-align: top;'>Core</th>";
							//echo "<th width='100' rowspan='2' style='text-align: center;vertical-align: top;'>Multi-Brand option</th>";
							echo "<th width='60' rowspan='2' style='text-align: center;vertical-align: top;'>Inscope Brands</th>";
							echo "<th width='60' colspan='2' style='text-align: center;vertical-align: top;border: 0;'>Exclude From</th>";
							echo "<th width='70' rowspan='2' style='text-align: center;vertical-align: top;'>Included in Version</th>";
							echo "<th width='60' rowspan='2'></th>"; //button holder
							echo "<th class='center_r' rowspan='2'>&nbsp;</th>";
						echo "</tr>";
							
						echo "<tr class='col_name'>";
							//display device category type
							$sqlSELECT = "
								SELECT display_name 
								FROM {$category_table}
								ORDER BY device_category_id";

							$result = $DB_SECURE->query($sqlSELECT);
							$rows = $result->findAll();

							foreach ($rows as $row) {
								echo "<th style='width: 20px;text-align: center;'>" . 
									htmlspecialchars(mb_substr($row['display_name'], 0, 1)) . 
									"</th>";
							}
							
							//inclues in CM/spec
							echo "<th style='width: 30px;text-align: center;'>CM</th>";
							echo "<th style='width: 30px;text-align: center;'>Spec</th>";
						echo "</tr>";
					echo "</thead>";
															
					//get all requirements including headers
					get_subject_req_n_header($_POST['tcg_subject'],$testAreaName,0,"",1,0,0);
					
					//get all references
					get_subject_req_n_header($_POST['tcg_subject'],$testAreaName,0,"",1,-1,0);
					
					echo "<tr>";
						echo "<td class='center_b_l'>&nbsp;</td>";
							
						echo "<td class='odd' colspan='11'>";
							//back to subject list button
							echo "<div id='req_editor' style='float: left;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Back To Subject List'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
							
							//Move selected requiremnts to specific section header
							//drop down menu
							echo "<div style='float: right;padding-top: 5px;padding-left: 5px;'>";
								echo "<select id='move_to_header_option'>";
									//get all headers as drop down list option
									echo "<option value='0'>--Root--</option>";
									get_subject_req_n_header($_POST['tcg_subject'],$testAreaName,0,"",2,0,0);
								echo "</select>";
							echo "</div>";
						
							//move button
							echo "<div id='change_to_section' style='float: right;'>";
								echo "<span class='ds' style=''>";
									echo "<span class='lsbb'>";
										echo "<input class='lsb' type='button' value='Move Selected Requirements To'>";
									echo "</span>";
								echo "</span>";
							echo "</div>";
						echo "</td>";
						
						echo "<td class='center_b_r'>&nbsp;</td>";
					echo "</tr>";
				echo "</table>";
			echo "</div>";
		?>
    </div>
  </div>
</div>