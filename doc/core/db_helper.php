<?php
/**
 * Database Helper Functions
 * Compatible with all PHP/MySQL configurations (mysqlnd and non-mysqlnd)
 * 
 * These functions provide a consistent interface for prepared statements
 * that work on servers with or without MySQL Native Driver (mysqlnd).
 */

/**
 * Fetch all results from a query result object
 * Compatible with servers that don't have mysqlnd
 * 
 * @param mysqli_result $result Query result from $conn->query()
 * @return array Array of associative arrays
 */
function result_fetch_all($result) {
    // Try native fetch_all() if available (mysqlnd)
    if (method_exists($result, 'fetch_all')) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Fallback for non-mysqlnd servers
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

/**
 * Execute a prepared SELECT statement and return all results as associative array
 * Compatible with servers that don't have mysqlnd (get_result() not available)
 * 
 * @param mysqli_stmt $stmt Prepared statement after execute()
 * @return array Array of associative arrays
 */
function stmt_fetch_all($stmt) {
    // Try native get_result() if available (mysqlnd)
    if (method_exists($stmt, 'get_result')) {
        $result = $stmt->get_result();
        return result_fetch_all($result);
    }
    
    // Fallback for non-mysqlnd servers
    $metadata = $stmt->result_metadata();
    if (!$metadata) {
        return [];
    }
    
    $fields = [];
    $row = [];
    $params = [];
    
    while ($field = $metadata->fetch_field()) {
        $params[] = &$row[$field->name];
        $fields[] = $field->name;
    }
    
    call_user_func_array([$stmt, 'bind_result'], $params);
    
    $results = [];
    while ($stmt->fetch()) {
        $result_row = [];
        foreach ($fields as $field) {
            $result_row[$field] = $row[$field];
        }
        $results[] = $result_row;
    }
    
    return $results;
}

/**
 * Execute a prepared SELECT statement and return first row as associative array
 * Compatible with servers that don't have mysqlnd
 * 
 * @param mysqli_stmt $stmt Prepared statement after execute()
 * @return array|null Associative array or null if no results
 */
function stmt_fetch_assoc($stmt) {
    // Try native get_result() if available (mysqlnd)
    if (method_exists($stmt, 'get_result')) {
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    // Fallback for non-mysqlnd servers
    $metadata = $stmt->result_metadata();
    if (!$metadata) {
        return null;
    }
    
    $fields = [];
    $row = [];
    $params = [];
    
    while ($field = $metadata->fetch_field()) {
        $params[] = &$row[$field->name];
        $fields[] = $field->name;
    }
    
    call_user_func_array([$stmt, 'bind_result'], $params);
    
    if ($stmt->fetch()) {
        $result_row = [];
        foreach ($fields as $field) {
            $result_row[$field] = $row[$field];
        }
        return $result_row;
    }
    
    return null;
}

/**
 * Execute a prepared statement and return number of rows (for COUNT queries)
 * Compatible with servers that don't have mysqlnd
 * 
 * @param mysqli_stmt $stmt Prepared statement after execute()
 * @return int Number of rows/count
 */
function stmt_fetch_count($stmt) {
    // Try native get_result() if available (mysqlnd)
    if (method_exists($stmt, 'get_result')) {
        $result = $stmt->get_result();
        $row = $result->fetch_row();
        return (int)$row[0];
    }
    
    // Fallback for non-mysqlnd servers
    $count = 0;
    $stmt->bind_result($count);
    $stmt->fetch();
    
    return (int)$count;
}

/**
 * Check if a prepared SELECT statement has any results
 * Compatible with servers that don't have mysqlnd
 * 
 * @param mysqli_stmt $stmt Prepared statement after execute()
 * @return bool True if has results, false otherwise
 */
function stmt_has_rows($stmt) {
    // Try native get_result() if available (mysqlnd)
    if (method_exists($stmt, 'get_result')) {
        $result = $stmt->get_result();
        return $result->num_rows > 0;
    }
    
    // Fallback for non-mysqlnd servers
    $stmt->store_result();
    return $stmt->num_rows > 0;
}
