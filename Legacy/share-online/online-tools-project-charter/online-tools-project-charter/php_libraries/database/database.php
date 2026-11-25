<?php
  class Database {
    private $connection;
    private $result;
    private $affectedRows;

    public function __construct($server, $username, $password, $database, $port) {
      // Establish connection
      $this->connection = new mysqli($server, $username, $password, $database, (int)$port);

      if ($this->connection->connect_error) {
        die("Connection failed: " . $this->connection->connect_error);
      }
    }

    private function fixParamTypes($params, $types = '') {
      // If no parameters, return empty string
      if (empty($params)) {
          return '';
      }
      
      $paramCount = count($params);
      $typeCount = strlen($types);
      
      // If types string length matches param count, return as is
      if ($typeCount === $paramCount && !empty($types)) {
          return $types;
      }
      
      // Generate new type string based on parameter values
      $newTypes = '';
      
      foreach ($params as $param) {
          if (is_int($param)) {
              $newTypes .= 'i'; // integer
          } elseif (is_float($param) || is_double($param)) {
              $newTypes .= 'd'; // double/float
          } elseif (is_string($param)) {
              $newTypes .= 's'; // string
          } else {
              // For arrays, objects, booleans, etc., treat as string
              $newTypes .= 's';
          }
      }
      
      return $newTypes;
    }

    // Executes a query and stores the result
    public function query($query, $params = [], $param_types = "") {
      // Automatically escape 'groups' if it appears as a standalone word (not part of another word)
      $query = preg_replace(
        '/\b(groups)\b/i',
        '`$1`',
        $query
      );

      $param_types_checked = $this->fixParamTypes($params, $param_types);

      $stmt = $this->prepare($query);

      if (!empty($params)) {
        $stmt->bind_param($param_types_checked, ...$params);
      }

      $stmt->execute();
      $this->result = $stmt->get_result();
      $this->affectedRows = $stmt->affected_rows;

      return $this;
    }

    // Escapes a string for use in a query
    public function realEscapeString($string) {
      return $this->connection->real_escape_string($string);
    }

    // Fetch all records from the last query
    public function findAll() {
      if ($this->result) {
        return $this->result->fetch_all(MYSQLI_ASSOC);
      }

      return [];
    }

    // Fetch a single record from the last query
    public function findOne() {
      if ($this->result) {
        return $this->result->fetch_assoc();
      }

      return null;
    }

    // Get the number of affected rows for non-SELECT queries
    public function getAffectedRows() {
      return $this->affectedRows;
    }

    // Get the last inserted ID
    public function getLastInsertId() {
      return $this->connection->insert_id;
    }

    // Get the last error if any
    public function getError() {
      return $this->connection->error;
    }

    // Prepare the query
    private function prepare($query) {
      $stmt = $this->connection->prepare($query);

      if ($stmt === false) {
        die("Error preparing the query: " . $this->connection->error);
      }

      return $stmt;
    }

    // Close the connection when done
    public function close() {
      $this->connection->close();
    }
  }
?>