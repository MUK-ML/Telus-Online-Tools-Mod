<?php
/** 
* $Id: mysql.php 166 2010-06-24 19:36:31Z x124246 $
* MySQL database layer
*
* @author		Alexander Guevara (Alexander.Guevara@telus.com)
* @version 		1.0
* @package 		Global
* @subpackage 	Database
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
*/

/**
* @ignore
*/
defined( '_RUN' ) or die( 'Restricted access' );

include_once(GLOBAL_PATH . 'database/core.php');

/**
* MySQL Database Abstraction Layer
* Compatible with:
* MySQL 3.23+
* MySQL 4.0+
* MySQL 4.1+
* MySQL 5.0+
* @package Global
* @subpackage Database
*/
class mysql extends dbclass{
	var $mysql_version;
	var $multi_insert = true;

	/**
	* Connect to server
	* @access public
	*/
	function sql_connect($sqlserver, $sqluser, $sqlpassword, $database, $port = false, $persistency = false, $new_link = false){

		$this->persistency 	= $persistency;
		$this->user 		= $sqluser;
		$this->server 		= $sqlserver . (($port) ? ':' . $port : '');
		$this->dbname 		= $database;

		$this->sql_layer = 'mysql4';

		$this->db_connect_id = ($this->persistency) ? @mysql_connect($this->server, $this->user, $sqlpassword, $new_link) : @mysql_connect($this->server, $this->user, $sqlpassword, $new_link);

		if ($this->db_connect_id && $this->dbname != '')
		{
			if (@mysql_select_db($this->dbname, $this->db_connect_id))
			{
				// Determine what version we are using and if it natively supports UNICODE
				$this->mysql_version = mysql_get_server_info($this->db_connect_id);

				if (version_compare($this->mysql_version, '4.1.3', '>='))
				{
					@mysql_query("SET NAMES 'utf8'", $this->db_connect_id);
				}
				else if (version_compare($this->mysql_version, '4.0.0', '<'))
				{
					$this->sql_layer = 'mysql';
				}

				return $this->db_connect_id;
			}
		}

		return $this->sql_error('');
	}

	/**
	* Database Version
	*/
	function sql_server_info(){
		return 'MySQL ' . $this->mysql_version;
	}

	/**
	* SQL Transaction
	* @access private
	*/
	function _sql_transaction($status = 'begin'){
		switch ($status){
			case 'begin':
				return @mysql_query('BEGIN', $this->db_connect_id);
			break;
			case 'commit':
				return @mysql_query('COMMIT', $this->db_connect_id);
			break;
			case 'rollback':
				return @mysql_query('ROLLBACK', $this->db_connect_id);
			break;
		}
		return true;
	}

	/**
	* Base query method
	*
	* @param	string	$query	Contains the SQL query which shall be executed
	* @param	int		$cache_ttl	Either 0 to avoid caching or the time in seconds which the result shall be kept in cache
	* @return	mixed				When casted to bool the returned value returns true on success and false on failure
	* @access	public
	*/
	function sql_query($query = '', $cache_ttl = 0){
		if ($query != ''){
			global $cache;

			// EXPLAIN only in extra debug mode
			if (defined('DEBUG_EXTRA')){
				$this->sql_report('start', $query);
			}

			$this->query_result = ($cache_ttl && method_exists($cache, 'sql_load')) ? $cache->sql_load($query) : false;
			$this->sql_add_num_queries($this->query_result);

			if ($this->query_result === false){
				if (($this->query_result = mysql_query($query, $this->db_connect_id)) === false){
					$this->sql_error($query);
				}

				if (defined('DEBUG_EXTRA')){
					$this->sql_report('stop', $query);
				}

				if ($cache_ttl && method_exists($cache, 'sql_save')){
					$this->open_queries[(int) $this->query_result] = $this->query_result;
					$cache->sql_save($query, $this->query_result, $cache_ttl);
				}
				else if (strpos($query, 'SELECT') === 0 && $this->query_result)
				{
					$this->open_queries[(int) $this->query_result] = $this->query_result;
				}
			}else if (defined('DEBUG_EXTRA')){
				$this->sql_report('fromcache', $query);
			}
		}else{
			return false;
		}

		return ($this->query_result) ? $this->query_result : false;
	}
	/**
	* Build LIMIT query
	*/
	function _sql_query_limit($query, $total, $offset = 0, $cache_ttl = 0){
		$this->query_result = false;

		// if $total is set to 0 we do not want to limit the number of rows
		if ($total == 0){
			// Having a value of -1 was always a bug
			$total = '18446744073709551615';
		}
		$query .= "\n LIMIT " . ((!empty($offset)) ? $offset . ', ' . $total : $total);
		return $this->sql_query($query, $cache_ttl);
	}
	/**
	* Return number of affected rows
	*/
	function sql_affected_rows(){
		return ($this->db_connect_id) ? @mysql_affected_rows($this->db_connect_id) : false;
	}
	/**
	* Fetch current row
	*/
	function sql_fetch($query_id = false){
		global $cache;

		if ($query_id === false){
			$query_id = $this->query_result;
		}

		if (isset($cache->sql_rowset[$query_id])){
			return $cache->sql_fetchrow($query_id);
		}

		return ($query_id !== false) ? @mysql_fetch_assoc($query_id) : false;
	}
	/**
	* Seek to given row number
	* rownum is zero-based
	*/
	function sql_row_seek($rownum, &$query_id){
		global $cache;

		if ($query_id === false){
			$query_id = $this->query_result;
		}

		if (isset($cache->sql_rowset[$query_id])){
			return $cache->sql_rowseek($rownum, $query_id);
		}

		return ($query_id !== false) ? @mysql_data_seek($query_id, $rownum) : false;
	}
	/**
	* Get last inserted id after insert statement
	*/
	function sql_last_id(){
		return ($this->db_connect_id) ? @mysql_insert_id($this->db_connect_id) : false;
	}
	/**
	* Free sql result
	*/
	function sql_free_result($query_id = false){
		global $cache;

		if ($query_id === false){
			$query_id = $this->query_result;
		}

		if (isset($cache->sql_rowset[$query_id])){
			return $cache->sql_freeresult($query_id);
		}

		if (isset($this->open_queries[(int) $query_id])){
			unset($this->open_queries[(int) $query_id]);
			return @mysql_free_result($query_id);
		}

		return false;
	}
	/**
	* Escape string used in sql query
	*/
	function sql_escape($msg)
	{
		if (!$this->db_connect_id){
			return @mysql_real_escape_string($msg);
		}

		return @mysql_real_escape_string($msg, $this->db_connect_id);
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
				'message'	=> @mysql_error(),
				'code'		=> @mysql_errno()
			);
		}
		return array(
			'message'	=> @mysql_error($this->db_connect_id),
			'code'		=> @mysql_errno($this->db_connect_id)
		);
	}

	/**
	* Close sql connection
	* @access private
	*/
	function _sql_close(){
		return @mysql_close($this->db_connect_id);
	}
	/**
	* Build db-specific report
	* @access private
	*/
	function _sql_report($mode, $query = ''){
		static $test_prof;

		// current detection method, might just switch to see the existance of INFORMATION_SCHEMA.PROFILING
		if ($test_prof === null){
			$test_prof = false;
			if (strpos($this->mysql_version, 'community') !== false){
				$ver = substr($this->mysql_version, 0, strpos($this->mysql_version, '-'));
				if (version_compare($ver, '5.0.37', '>=') && version_compare($ver, '5.1', '<')){
					$test_prof = true;
				}
			}
		}

		switch ($mode){
			case 'start':

				$explain_query = $query;
				if (preg_match('/UPDATE ([a-z0-9_]+).*?WHERE(.*)/s', $query, $m))
				{
					$explain_query = 'SELECT * FROM ' . $m[1] . ' WHERE ' . $m[2];
				}
				else if (preg_match('/DELETE FROM ([a-z0-9_]+).*?WHERE(.*)/s', $query, $m))
				{
					$explain_query = 'SELECT * FROM ' . $m[1] . ' WHERE ' . $m[2];
				}

				if (preg_match('/^SELECT/', $explain_query))
				{
					$html_table = false;

					// begin profiling
					if ($test_prof)
					{
						@mysql_query('SET profiling = 1;', $this->db_connect_id);
					}

					if ($result = @mysql_query("EXPLAIN $explain_query", $this->db_connect_id))
					{
						while ($row = @mysql_fetch_assoc($result))
						{
							$html_table = $this->sql_report('add_select_row', $query, $html_table, $row);
						}
					}
					@mysql_free_result($result);

					if ($html_table)
					{
						$this->html_hold .= '</table>';
					}

					if ($test_prof)
					{
						$html_table = false;

						// get the last profile
						if ($result = @mysql_query('SHOW PROFILE ALL;', $this->db_connect_id))
						{
							$this->html_hold .= '<br />';
							while ($row = @mysql_fetch_assoc($result))
							{
								// make <unknown> HTML safe
								if (!empty($row['Source_function']))
								{
									$row['Source_function'] = str_replace(array('<', '>'), array('&lt;', '&gt;'), $row['Source_function']);
								}

								// remove unsupported features
								foreach ($row as $key => $val)
								{
									if ($val === null)
									{
										unset($row[$key]);
									}
								}
								$html_table = $this->sql_report('add_select_row', $query, $html_table, $row);
							}
						}
						@mysql_free_result($result);

						if ($html_table)
						{
							$this->html_hold .= '</table>';
						}

						@mysql_query('SET profiling = 0;', $this->db_connect_id);
					}
				}

			break;

			case 'fromcache':
				$endtime = explode(' ', microtime());
				$endtime = $endtime[0] + $endtime[1];

				$result = @mysql_query($query, $this->db_connect_id);
				while ($void = @mysql_fetch_assoc($result))
				{
					// Take the time spent on parsing rows into account
				}
				@mysql_free_result($result);

				$splittime = explode(' ', microtime());
				$splittime = $splittime[0] + $splittime[1];

				$this->sql_report('record_fromcache', $query, $endtime, $splittime);

			break;
		}
	}
	/**
	* Get number of rows for a query
	* @param string $query Query to run
	*/ 
	function sql_get_num_rows( $query = '' ){
    
		if ( $query == '' ){
			$query = $this->query_result;
		}
		return @mysql_num_rows( $query ) ;
	}
	/**
	* Insert data into database
	*
	* Recive data array and parse for inserting into database
	*
	* @return int Query ID
	* @param string Table name
	* @param array Data to insert (fieldname => value)
	* @param string How to store information
	* @see sql_compile()
	*/ 
    function sql_insert( $table, $data , $type='normal' ){    
       	$dba = $this->sql_compile( $data, 'insert' , $type);
       	$ci = $this->sql_query("INSERT INTO ".$table." $dba ");
      	return $ci;
 	}
	/**
	* Update database table
	*
	* Receive a data array and parse it to store it onto the database
	*
	* @return int Query ID
	* @param string Table name
	* @param array Data to upadte (fieldname=>value)
	* @param string update condition (WHERE clause)
	* @param string How to store information [nc|up|lc|tc]
	* @see sql_compile()
	*/ 
    function sql_update( $table,$data,$condition,$type='nc'){

        $query = 'UPDATE '.$table.' SET '.$this->sql_compile( $data,'update',$type );

        if ( !empty($condition) ) {
            $query .= ' WHERE '.$where;
        }

        $ci = $this->query( $query );

        return $ci;
    }    
	/**
	* 
	*/ 
    private function sql_compile( $data, $action , $type='nc'){
	
		$t1='';
		$t2='';
		$type = strtolower($type);
        
        foreach ($a as $key => $val ){
		$key = strtolower($key);
            
            if ( $type== "" || $type== "nc" ){
                $val = $val;
            }elseif( $type== "uc" ){
                $val = strtoupper($val);
            }elseif( $type== "lc" ){
                $val = strtolower($val);
            }elseif( $type== "tc" ){
                $val = preg_replace('/(\W)(\w)/e', '"\\1".strtoupper("\\2")', ucfirst(strtolower($val)));
            }
		
		// Parse value
		$val = $this->sql_parse_val( $val );

		if( $action=='insert' ){
            	$t2 .= $val.',';
            	$t1 .= ' $key , ';
        	}elseif( $action=='update' ){
			$t1 .= "$key=$val,";
		}
        }
            
		// 
        if( $action=='insert' ){
		$t1 = preg_replace("/ , $/" , "" , $t1);
        	$t2 = preg_replace("/,$/" , "" , $t2);

		$ret = "( $t1 ) VALUES ( $t2 )";
        }elseif( $action=='update' ){
		$t1 = preg_replace("/,$/" , "" , $t1);
		$ret = $t1;
		}       	
        
        return $ret;
    }
	/**
	* Parse a value 
	*
	* Determine how to store the value, we force the value to an specific type.
	* <b>Types</b>
	* - sql (@)
	* - number in varchar field (e.g. ) (%)
	*
	* @return string Parsed value
	* @param string $val Value to parse
	*/ 
    private function sql_parse_val($val){
		
		$val = $this->sql_escape($val);		
		
		if ( is_numeric($val) ){
			$myVal = " $val ";
		}else{
			if ( substr( $val , 0 , 1 ) == '@' ){
				$myVal = "$val";
			}elseif ( substr( $val , 0 , 1 ) == '%' ){
				$val = str_replace( "%" , "" , $val );
				$myVal = "'$val'";
			}elseif ( substr( $val , 0 , 1 ) == '&' ){
				$val = str_replace( "&" , "" , $val );
				$myVal = "$val";
			}else{
				$myVal = "'$val'";
			}
		}
		
		return $myVal;
    }    
}
?>