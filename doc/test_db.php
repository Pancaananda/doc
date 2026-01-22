<?php
// Test Database Connection
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Test</h2>";
echo "<hr>";

// Load environment variables
function loadEnv($path) {
    if (!file_exists($path)) {
        echo "❌ .env file not found at: $path<br>";
        return false;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        list($name, $value) = explode('=', $line, 2);
        $_ENV[trim($name)] = trim($value);
    }
    echo "✅ .env file loaded<br>";
    return true;
}

loadEnv(__DIR__ . '/.env');

// Database configuration
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'doc_ic_forum');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');

echo "<br><strong>Database Config:</strong><br>";
echo "Host: " . DB_HOST . "<br>";
echo "Database: " . DB_NAME . "<br>";
echo "User: " . DB_USER . "<br>";
echo "Password: " . (empty(DB_PASS) ? '(empty)' : '***hidden***') . "<br>";
echo "<hr>";

// Test connection
try {
    echo "<br>Attempting to connect...<br>";
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    echo "✅ <strong>Successfully connected to database!</strong><br>";
    echo "MySQL Version: " . $conn->server_info . "<br>";
    
    // Test query - check if tables exist
    echo "<hr>";
    echo "<strong>Checking Tables:</strong><br>";
    
    $tables = ['users', 'ranks', 'divisions', 'forum_categories', 'activity_logs'];
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows > 0) {
            // Count records
            $count = $conn->query("SELECT COUNT(*) as total FROM $table")->fetch_assoc()['total'];
            echo "✅ Table '$table' exists ($count records)<br>";
        } else {
            echo "❌ Table '$table' NOT FOUND<br>";
        }
    }
    
    // Test users table specifically
    echo "<hr>";
    echo "<strong>Testing Users Table:</strong><br>";
    $result = $conn->query("SELECT COUNT(*) as total FROM users");
    if ($result) {
        $total = $result->fetch_assoc()['total'];
        echo "✅ Users table has $total users<br>";
        
        // Get admin user
        $admin = $conn->query("SELECT username, ic_name, rank_id FROM users WHERE rank_id = 15 LIMIT 1");
        if ($admin && $admin->num_rows > 0) {
            $admin_data = $admin->fetch_assoc();
            echo "✅ Admin user found: " . $admin_data['username'] . " (" . $admin_data['ic_name'] . ")<br>";
        } else {
            echo "⚠️ No admin user found (rank_id = 15)<br>";
        }
    } else {
        echo "❌ Error querying users table: " . $conn->error . "<br>";
    }
    
    echo "<hr>";
    echo "<h3 style='color: green;'>✅ Database Connection: OK</h3>";
    echo "<p><a href='/doc/login'>Go to Login Page</a></p>";
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<hr>";
    echo "<h3 style='color: red;'>❌ Database Connection FAILED</h3>";
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "<br><strong>Possible Solutions:</strong><br>";
    echo "1. Check if MySQL service is running<br>";
    echo "2. Verify database credentials in .env file<br>";
    echo "3. Make sure database 'doc_ic_forum' exists<br>";
    echo "4. Check if user has proper permissions<br>";
    echo "5. Run SQL schema: /doc/sql/schema.sql<br>";
}
?>
