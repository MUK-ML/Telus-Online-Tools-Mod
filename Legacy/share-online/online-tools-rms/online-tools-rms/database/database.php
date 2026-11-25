<?php
  class Database {
    private $connection;
    private $result;
    private $affectedRows;

    public function __construct($server, $username, $password, $database, $port) {
      // Establish connection
      $this->connection = new mysqli($server, $username, $password, $database, (int)$port);

      if ($this->connection->connect_error) {
        error_log('DB connection failed: ' . $this->connection->connect_error);
        throw new RuntimeException('Database connection failed.');
      }
    }

    // Executes a query and stores the result
    public function query($query, $params = [], $param_types = "") {
      $maxRetries = 3;
      $attempt = 0;

      while (true) {
        $stmt = $this->prepare($query);

        if (!empty($params)) {
          $stmt->bind_param($param_types, ...$params);
        }

        try {
          $stmt->execute();
          $this->result = $stmt->get_result();
          $this->affectedRows = $stmt->affected_rows;
          $stmt->close();

          return $this;
        }
        catch (mysqli_sql_exception $e) {
          $stmt->close();

          $isRetryable = in_array((int)$e->getCode(), [1205, 1213], true);
          if ($isRetryable && $attempt < $maxRetries) {
            $attempt++;
            // Short incremental backoff to reduce lock contention collisions.
            usleep(50000 * $attempt);
            continue;
          }

          throw $e;
        }
      }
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
        error_log('DB prepare failed: ' . $this->connection->error);
        throw new RuntimeException('Database query preparation failed.');
      }

      return $stmt;
    }

    // Close the connection when done
    public function close() {
      $this->connection->close();
    }
  }
?>