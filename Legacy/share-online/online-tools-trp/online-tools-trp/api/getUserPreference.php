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

// ✅ Fetch user preference
try {
  $query = "
    SELECT preference, timestamp 
    FROM project_list_preference 
    WHERE user_id = ? 
    ORDER BY timestamp DESC 
    LIMIT 1";
  $queryParams = [$userId];
  $queryTypes = "i";

  $result = $DB_SECURE->query($query, $queryParams, $queryTypes);

  if (!$result || $result->getAffectedRows() === 0) {
    
    echo json_encode([
      'success' => false,
      'data' => "No preference found"
    ]);
    exit;
  }

  $row = $result->findOne(); // assuming your Database wrapper supports fetchArray()

  echo json_encode([
    'success' => true,
    'data' => [
    "userId" => $userId,
    "preference" => json_decode($row["preference"], true),
    "timestamp" => $row["timestamp"]
  ]
  ]);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(["error" => "DB query failed"]);
}
