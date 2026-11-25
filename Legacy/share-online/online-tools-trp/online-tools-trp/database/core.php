<?php
  /**
   * Sanitize any input string for SQL injection 
   */
  function sanitize_input($input) {
    // If the input is an integer, just return it as it is
      if (is_int($input)) {
        return $input;
    }

    // Check if the input is an array
    if (is_array($input)) {
        // Recursively sanitize each element
        return array_map('sanitize_input', $input);
    }
    
    // Trim spaces and remove potentially harmful characters
    $input = trim($input);
    
    // Remove <script> tags and their contents
    $input = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $input);
    
    // Strip slashes
	$placeholder = "___NEWLINE_PLACEHOLDER___";
	$input = str_replace(['\r\n', '\n', '\r'], $placeholder, $input);
    $input = stripslashes($input);
    $input = str_replace($placeholder, "\n", $input);
	
    // Convert special HTML characters to prevent script injection
    $input = strip_tags($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    
    // Escape potentially harmful SQL characters
    $input = preg_replace('/[\'\";#]/', '', $input);
    
    return $input;
  }
  function sql_build_array_secure($type, $tableName, $assoc_ary = false) {
    if (!is_array($assoc_ary)){
      return false;
    }

    $result = array(
      "query" => "",
      "queryParams" => [],
      "queryParamsType" => ""
    );

    // INSERT QUERY
    if($type === "INSERT") {
      // Extract column names and values
      $columns = array_keys($assoc_ary);
      $placeholders = array_fill(0, count($columns), '?');
      $queryParams = sanitize_input(array_values($assoc_ary));
      // Dynamically determine the types of the values (string, int, etc.)
      $queryParamsType = '';
      foreach ($queryParams as $value) {
        if (is_int($value)) {
          $queryParamsType .= 'i';
        } else {
          $queryParamsType .= 's';
        }
      }

      $result["query"] = "INSERT INTO {$tableName} (" . implode(',', $columns) . ") VALUES (" . implode(',', $placeholders) . ")";
      $result["queryParams"] = $queryParams;
      $result["queryParamsType"] = $queryParamsType;
    }

    // UPDATE QUERY
    if($type === "UPDATE") {
      // Construct the SET part of the query
      $setParts = [];
      $queryParams = []; // To hold the values for binding parameters
      $queryParamsType = ''; // To hold the types for binding parameters

      foreach ($assoc_ary as $column => $value) {
        $setParts[] = "$column = ?";
        $queryParamsType .= (is_int($value))? 'i' : 's';
        $queryParams[] = $value;
      }

      // Join the SET part with commas
      $setClause = implode(', ', $setParts);

      $query = 
      $result["query"] = "UPDATE {$tableName} SET {$setClause}";
      $result["queryParams"] = $queryParams;
      $result["queryParamsType"] = $queryParamsType;
    }

    return $result;
  }
?>