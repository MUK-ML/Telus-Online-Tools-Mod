<?php
header("Content-Type: application/json");

include("../configuration.php"); 

//start session
Start_Session();

//check if session is active
CheckSession();

//restrict direct access, only load from referer of this domain
Disable_Direct_Access();

require_once("../database/database.php");

try {
  $DB_SECURE = new Database($server, $DBusername, $DBpassword, $DBname, $DBPort);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(["error" => "DB connection failed"]);
  exit;
}

$params = $_POST;

//get userId directly from session
$userId = $_SESSION['trp_user_id'];

// ✅ Check if user exists
try {
  $checkUserQuery = "SELECT 1 FROM users WHERE user_id = ? LIMIT 1";
  $checkParams = [$userId];
  $checkTypes = "i";

  $checkResult = $DB_SECURE->query($checkUserQuery, $checkParams, $checkTypes);

  if (!$checkResult || $checkResult->getAffectedRows() === 0) {
    http_response_code(400);
    echo json_encode(["error" => "User not found"]);
    exit;
  }
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(["error" => "DB query failed"]);
  exit;
}

// Validate preference with single generic check
function isValidPreference($pref): bool {
  $pref = json_decode($pref, true);

  if (!is_array($pref)) return false;

  // Check mainFilters
  if (!isset($pref["mainFilters"]) || !is_array($pref["mainFilters"])) return false;
  $main = $pref["mainFilters"];
  if (!isset($main["year"], $main["cancelled"])) return false;
  if (!in_array($main["year"], [30, 1, 3, 5], true)) return false;
  if (!is_bool($main["cancelled"])) return false;

  // Check columnFilters
  if (!isset($pref["columnFilters"]) || !is_array($pref["columnFilters"])) return false;
  $col = $pref["columnFilters"];
  $requiredCols = ["vendor", "brand", "deviceLead"];

  foreach ($requiredCols as $key) {
    if (!array_key_exists($key, $col)) return false;

    $val = $col[$key];
    if ($val === "all") continue;

    if (!is_array($val)) return false;
    foreach ($val as $v) {
      if (!is_numeric($v)) return false;
    }
  }

  return true;
}

if (!isset($params["preference"]) || !isValidPreference($params["preference"])) {
  http_response_code(400);
  echo json_encode(["error" => "Invalid request"]);
  exit;
}

$preferences = json_encode(json_decode($params['preference'], true));
$timestamp = date("Y-m-d H:i:s");

// ✅ Check if preference already exists
try {
  $checkPrefQuery = "SELECT 1 FROM project_list_preference WHERE user_id = ? LIMIT 1";
  $checkParams = [$userId];
  $checkTypes = "i";
  $prefExists = $DB_SECURE->query($checkPrefQuery, $checkParams, $checkTypes);

  if ($prefExists && $prefExists->getAffectedRows() > 0) {
    // Update existing preference
    $updateQuery = "UPDATE project_list_preference SET preference = ?, timestamp = ? WHERE user_id = ?";
    $updateParams = [$preferences, $timestamp, $userId];
    $updateTypes = "ssi";
    $DB_SECURE->query($updateQuery, $updateParams, $updateTypes);

    echo json_encode(["success" => true, "message" => "Preference updated"]);
  } else {
    // Insert new preference
    $insertQuery = "INSERT INTO project_list_preference (user_id, preference, timestamp) VALUES (?, ?, ?)";
    $insertParams = [$userId, $preferences, $timestamp];
    $insertTypes = "iss";
    $DB_SECURE->query($insertQuery, $insertParams, $insertTypes);

    echo json_encode(["success" => true, "message" => "Preference saved"]);
  }
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(["error" => "DB insert/update failed"]);
}
