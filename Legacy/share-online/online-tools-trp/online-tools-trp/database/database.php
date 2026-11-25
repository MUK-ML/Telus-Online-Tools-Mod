<?php
  class Database {
    private $connection;
    private $result;
    private $affectedRows;

    public function __construct($server, $username, $password, $database, $port) {
      // Establish connection
      try {
        $this->connection = new mysqli($server, $username, $password, $database, (int)$port);
      } catch (mysqli_sql_exception $exception) {
        error_log('Database connection failed: ' . $exception->getMessage());
        $this->fail();
      }

      if ($this->connection->connect_error) {
        error_log('Database connection failed: ' . $this->connection->connect_error);
        http_response_code(500);
        die('A database error occurred. Please contact an administrator.');
      }
    }

    // Executes a query and stores the result
    public function query($query, $params = [], $param_types = "") {
      // Automatically escape 'groups' if it appears as a standalone word (not part of another word)
      $query = preg_replace(
        '/\b(groups)\b/i',
        '`$1`',
        $query
      );
      
      try {
        $stmt = $this->prepare($query);

        if (!empty($params)) {
          $stmt->bind_param($param_types, ...$params);
        }

        $stmt->execute();
        $this->result = $stmt->get_result();
        $this->affectedRows = $stmt->affected_rows;
      } catch (mysqli_sql_exception $exception) {
        error_log('Database query failed: ' . $exception->getMessage());
        $this->fail();
      }

      return $this;
    }
	
	// Prepare only
    public function prepare_only($query) {
      $stmt = $this->prepare($query);

      return $stmt;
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
      error_log('Database operation failed: ' . $this->connection->error);
      return 'A database error occurred. Please contact an administrator.';
    }

    // Prepare the query
    private function prepare($query) {
      try {
        $stmt = $this->connection->prepare($query);
      } catch (mysqli_sql_exception $exception) {
        error_log('Database query preparation failed: ' . $exception->getMessage());
        $this->fail();
      }

      if ($stmt === false) {
        error_log('Database query preparation failed: ' . $this->connection->error);
        $this->fail();
      }

      return $stmt;
    }

    // Return a generic response without exposing database diagnostics.
    private function fail() {
      http_response_code(500);
      die('A database error occurred. Please contact an administrator.');
    }

    // Close the connection when done
    public function close() {
      $this->connection->close();
    }
  }

?>
