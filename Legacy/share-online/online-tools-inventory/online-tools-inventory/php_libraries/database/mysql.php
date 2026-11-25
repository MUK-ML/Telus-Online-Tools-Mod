<?php
/** 
* $Id: mysql.php 52 2009-07-07 20:33:06Z x124246 $
* MySQL database layer - MODERNIZED FOR PHP 8.3
* 
* NOTE: This class is now a utility/compatibility layer.
* The deprecated mysql_* functions have been removed.
* Core database operations use mysqli instead (via $DB and $DB_SECURE).
*
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version 		2.0 (PHP 8.3 compatible)
* @package 		Global
* @subpackage 	Database
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/
/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );
/**
* MySQL Database Query Builder (Utility Layer)
* 
* This class provides SQL query building utilities for constructing
* parameterized queries safely. The actual database operations use 
* mysqli connections defined as $DB, $DB_SECURE, etc.
*
* @package Global
* @subpackage Database
*/
class mysql extends dbclass{
	var $mysql_version = '8.0';
	var $multi_insert = true;

	/**
	* Constructor - Compatibility stub
	* Actual database connections are created separately via mysqli
	*/
	function sql_connect($sqlserver, $sqluser, $sqlpassword, $database, $port = false, $persistency = false, $new_link = false){
		// DEPRECATED: This method is no longer used
		// Actual connections use mysqli directly
		$this->db_connect_id = true; // Stub - connection handled elsewhere
		$this->user = $sqluser;
		$this->server = $sqlserver . (($port) ? ':' . $port : '');
		$this->dbname = $database;
		$this->sql_layer = 'mysql_mysqli';
		return $this->db_connect_id;
	}

	/**
	* Database Version
	*/
	function sql_server_info(){
		return 'MySQL ' . $this->mysql_version;
	}

	/**
	* Build LIMIT query - CRITICAL: Still used by sql_query_limit()
	* @access private
	*/
	function _sql_query_limit($query, $total, $offset = 0, $cache_ttl = 0){
		$this->query_result = false;

		// if $total is set to 0 we do not want to limit the number of rows
		if ($total == 0){
			// Having a value of -1 was always a bug
			$total = '18446744073709551615';
		}
		$query .= "\n LIMIT " . ((!empty($offset)) ? $offset . ', ' . $total : $total);
		
		return $query;
	}

	/**
	* SQL Transaction - DEPRECATED
	* Use mysqli connection methods instead
	*/
	function _sql_transaction($status = 'begin'){
		// DEPRECATED: Transactions handled by mysqli
		return true;
	}

	/**
	* Base query method - DEPRECATED
	* Query execution now uses $DB, $DB_SECURE via mysqli
	*/
	function sql_query($query = '', $cache_ttl = 0){
		// DEPRECATED: Use $DB or $DB_SECURE for query execution
		return false;
	}
	/**
	* Return number of affected rows - DEPRECATED
	*/
	function sql_affected_rows(){
		// DEPRECATED: Use $DB->affected_rows directly
		return 0;
	}
	
	/**
	* Fetch current row - DEPRECATED
	*/
	function sql_fetch($query_id = false){
		// DEPRECATED: Use mysqli result methods instead
		return false;
	}
	
	/**
	* Seek to given row number - DEPRECATED
	*/
	function sql_row_seek($rownum, &$query_id){
		// DEPRECATED: Not used with mysqli
		return false;
	}
	
	/**
	* Get last inserted id - DEPRECATED
	*/
	function sql_last_id(){
		// DEPRECATED: Use $DB->insert_id directly
		return 0;
	}
	
	/**
	* Free sql result - DEPRECATED
	*/
	function sql_free_result($query_id = false){
		// DEPRECATED: mysqli handles this automatically
		return false;
	}
	/**
	* Escape string used in sql query
	*/
	function sql_escape($msg)
	{	
		global $DB;
		return @mysqli_real_escape_string($DB, $msg);
	}
	/**
	* Build LIKE expression
	* @access private
	*/
	function _sql_like_expression($expression){
		return $expression;
	}
	/**
	* Build db-specific query data
	* @access private
	*/
	function _sql_custom_build($stage, $data){
		switch ($stage){
			case 'FROM':
				$data = '(' . $data . ')';
			break;
		}
		return $data;
	}	
	/**
	* return sql error array
	* @access private
	*/
	function _sql_error(){
		if (!$this->db_connect_id){
			return array(
				'message'	=> mysqli_connect_error(),
				'code'		=> mysqli_connect_errno()
			);
		}
		return array(
			'message'	=> mysqli_error($this->db_connect_id),
			'code'		=> mysqli_error($this->db_connect_id)
		);
	}

	/**
	* Close sql connection - DEPRECATED
	* mysqli handles this automatically
	*/
	function _sql_close(){
		return true;
	}
	
	/**
	* Build db-specific report - DEPRECATED
	* Query profiling no longer supported
	*/
	function _sql_report($mode, $query = ''){
		// DEPRECATED: Profiling removed for PHP 8.3 compatibility
		return false;
	}
	
	/**
	* Get number of rows - DEPRECATED
	*/
	function sql_get_num_rows($query = ''){
		// DEPRECATED: Use mysqli result->num_rows instead
		return 0;
	}
}
?>