<?php
/**
 * Custom Error Handler for Production
 * Logs all errors to custom log files
 */

// Define log file paths
define('ERROR_LOG_FILE', __DIR__ . '/../logs/error_log.txt');
define('LOGIN_LOG_FILE', __DIR__ . '/../logs/login_attempts.txt');

/**
 * Custom error handler function
 */
function customErrorHandler($errno, $errstr, $errfile, $errline) {
    // Don't log if error reporting is turned off
    if (!(error_reporting() & $errno)) {
        return false;
    }
    
    // Map error types
    $errorTypes = array(
        E_ERROR => 'ERROR',
        E_WARNING => 'WARNING',
        E_PARSE => 'PARSE',
        E_NOTICE => 'NOTICE',
        E_CORE_ERROR => 'CORE_ERROR',
        E_CORE_WARNING => 'CORE_WARNING',
        E_COMPILE_ERROR => 'COMPILE_ERROR',
        E_COMPILE_WARNING => 'COMPILE_WARNING',
        E_USER_ERROR => 'USER_ERROR',
        E_USER_WARNING => 'USER_WARNING',
        E_USER_NOTICE => 'USER_NOTICE',
        E_STRICT => 'STRICT',
        E_RECOVERABLE_ERROR => 'RECOVERABLE_ERROR',
        E_DEPRECATED => 'DEPRECATED',
        E_USER_DEPRECATED => 'USER_DEPRECATED',
    );
    
    $errorType = isset($errorTypes[$errno]) ? $errorTypes[$errno] : 'UNKNOWN';
    
    // Format log entry
    $logEntry = sprintf(
        "[%s] [%s] [%s:%d] %s\n",
        date('Y-m-d H:i:s'),
        $errorType,
        basename($errfile),
        $errline,
        $errstr
    );
    
    // Write to log file
    logError($logEntry);
    
    // Don't execute PHP internal error handler
    return true;
}

/**
 * Custom exception handler
 */
function customExceptionHandler($exception) {
    $logEntry = sprintf(
        "[%s] [EXCEPTION] [%s:%d] %s\n",
        date('Y-m-d H:i:s'),
        basename($exception->getFile()),
        $exception->getLine(),
        $exception->getMessage()
    );
    
    logError($logEntry);
}

/**
 * Shutdown function to catch fatal errors
 */
function customShutdownHandler() {
    $error = error_get_last();
    
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $logEntry = sprintf(
            "[%s] [FATAL] [%s:%d] %s\n",
            date('Y-m-d H:i:s'),
            basename($error['file']),
            $error['line'],
            $error['message']
        );
        
        logError($logEntry);
    }
}

/**
 * Write to error log file
 */
function logError($message) {
    try {
        // Ensure logs directory exists
        $logDir = dirname(ERROR_LOG_FILE);
        if (!file_exists($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        // Append to log file
        file_put_contents(ERROR_LOG_FILE, $message, FILE_APPEND | LOCK_EX);
        
        // Keep log file size manageable (max 5MB)
        if (file_exists(ERROR_LOG_FILE) && filesize(ERROR_LOG_FILE) > 5242880) {
            rotateLogFile(ERROR_LOG_FILE);
        }
    } catch (Exception $e) {
        // Fallback to PHP error log if custom logging fails
        error_log("Failed to write to custom log: " . $e->getMessage());
    }
}

/**
 * Log login attempts
 */
function logLoginAttempt($username, $status, $message = '') {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
        
        $logEntry = sprintf(
            "[%s] [%s] [%s] [%s] %s\n",
            date('Y-m-d H:i:s'),
            $ip,
            $username,
            $status,
            $message
        );
        
        // Ensure logs directory exists
        $logDir = dirname(LOGIN_LOG_FILE);
        if (!file_exists($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents(LOGIN_LOG_FILE, $logEntry, FILE_APPEND | LOCK_EX);
        
        // Keep log file size manageable (max 5MB)
        if (file_exists(LOGIN_LOG_FILE) && filesize(LOGIN_LOG_FILE) > 5242880) {
            rotateLogFile(LOGIN_LOG_FILE);
        }
    } catch (Exception $e) {
        error_log("Failed to log login attempt: " . $e->getMessage());
    }
}

/**
 * Rotate log file when it gets too large
 */
function rotateLogFile($logFile) {
    try {
        $backupFile = $logFile . '.' . date('Y-m-d-His') . '.bak';
        rename($logFile, $backupFile);
        
        // Keep only last 5 backup files
        $logDir = dirname($logFile);
        $baseName = basename($logFile);
        $backups = glob($logDir . '/' . $baseName . '.*.bak');
        
        if (count($backups) > 5) {
            // Sort by modification time
            usort($backups, function($a, $b) {
                return filemtime($a) - filemtime($b);
            });
            
            // Delete oldest backups
            $toDelete = array_slice($backups, 0, count($backups) - 5);
            foreach ($toDelete as $file) {
                unlink($file);
            }
        }
    } catch (Exception $e) {
        error_log("Failed to rotate log file: " . $e->getMessage());
    }
}

/**
 * Get client IP address (handles proxies)
 */
function getClientIP() {
    $ipKeys = array(
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'REMOTE_ADDR'
    );
    
    foreach ($ipKeys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
}

// Set custom error handlers
set_error_handler('customErrorHandler');
set_exception_handler('customExceptionHandler');
register_shutdown_function('customShutdownHandler');

// Configure error reporting for production
// Display errors off, but log everything
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// Log script start
if (php_sapi_name() !== 'cli') {
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? 'unknown';
    $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'unknown';
    $queryString = $_SERVER['QUERY_STRING'] ?? '';
    
    $startLog = sprintf(
        "[%s] [INFO] [%s] %s %s %s\n",
        date('Y-m-d H:i:s'),
        getClientIP(),
        $requestMethod,
        $scriptName,
        $queryString ? "?$queryString" : ''
    );
    
    // Only log page loads, not AJAX calls or assets
    if (!isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        logError($startLog);
    }
}
