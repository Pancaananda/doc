<!DOCTYPE html>
<html>
<head>
    <title>Database Diagnostic Tool</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h1 { color: #333; }
        h2 { color: #666; margin-top: 20px; }
        .success { color: green; }
        .error { color: red; }
        table { border-collapse: collapse; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .code { background: #f4f4f4; padding: 10px; border-left: 3px solid #333; margin: 10px 0; }
    </style>
</head>
<body>
    <h1>🔧 Database Diagnostic Tool</h1>
    <p>This tool checks your database setup and identifies issues.</p>
    <hr>

<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load config
require_once __DIR__ . '/config/database.php';

$errors = [];
$warnings = [];

// Test 1: Connection
echo "<h2>1️⃣ Database Connection</h2>";
if ($conn) {
    echo "<p class='success'>✅ Connected to: <strong>" . DB_NAME . "</strong> at " . DB_HOST . "</p>";
} else {
    echo "<p class='error'>❌ Connection failed!</p>";
    $errors[] = "Database connection failed. Check your .env file.";
    die();
}

// Test 2: Check if tables exist
echo "<h2>2️⃣ Required Tables</h2>";
$required_tables = ['users', 'ranks', 'divisions', 'forum_categories', 'threads', 'posts', 
                    'escorting_reports', 'bolingbroke_activities', 'parole_forms', 
                    'ctd_missions', 'strike_points', 'activity_logs'];

$missing_tables = [];
foreach ($required_tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        echo "✅ $table<br>";
    } else {
        echo "<span class='error'>❌ $table (MISSING)</span><br>";
        $missing_tables[] = $table;
    }
}

if (!empty($missing_tables)) {
    $errors[] = "Missing tables: " . implode(', ', $missing_tables);
    echo "<div class='code'>";
    echo "<strong>FIX:</strong> Import sql/schema.sql in phpMyAdmin<br>";
    echo "cPanel > phpMyAdmin > Select database > Import > Choose sql/schema.sql > Go";
    echo "</div>";
}

// Test 3: Check users table structure
echo "<h2>3️⃣ Users Table Structure</h2>";
$result = $conn->query("DESCRIBE users");
if ($result) {
    echo "<table>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    $columns = [];
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check for required columns
    $required_columns = ['id', 'username', 'password', 'ic_name', 'rank_id', 'division_id', 
                        'badge_number', 'email', 'status', 'last_login'];
    $missing_columns = array_diff($required_columns, $columns);
    
    if (!empty($missing_columns)) {
        echo "<p class='error'>❌ Missing columns: " . implode(', ', $missing_columns) . "</p>";
        $errors[] = "Users table missing columns: " . implode(', ', $missing_columns);
        
        echo "<div class='code'>";
        echo "<strong>FIX:</strong> Run this SQL in phpMyAdmin:<br><br>";
        foreach ($missing_columns as $col) {
            if ($col === 'last_login') {
                echo "ALTER TABLE users ADD COLUMN last_login DATETIME NULL;<br>";
            } elseif ($col === 'badge_number') {
                echo "ALTER TABLE users ADD COLUMN badge_number VARCHAR(20) DEFAULT '-';<br>";
            } elseif ($col === 'division_id') {
                echo "ALTER TABLE users ADD COLUMN division_id INT DEFAULT 1;<br>";
            }
        }
        echo "</div>";
    } else {
        echo "<p class='success'>✅ All required columns present</p>";
    }
} else {
    echo "<p class='error'>❌ Cannot access users table: " . htmlspecialchars($conn->error) . "</p>";
    $errors[] = "Cannot access users table";
}

// Test 4: Check data
echo "<h2>4️⃣ Data Check</h2>";

// Check ranks
$result = $conn->query("SELECT COUNT(*) as count FROM ranks");
if ($result) {
    $count = $result->fetch_assoc()['count'];
    if ($count > 0) {
        echo "✅ Ranks: $count records<br>";
    } else {
        echo "<span class='error'>❌ Ranks table is empty!</span><br>";
        $errors[] = "Ranks table is empty. Import sql/schema.sql";
    }
}

// Check divisions
$result = $conn->query("SELECT COUNT(*) as count FROM divisions");
if ($result) {
    $count = $result->fetch_assoc()['count'];
    if ($count > 0) {
        echo "✅ Divisions: $count records<br>";
    } else {
        echo "<span class='error'>❌ Divisions table is empty!</span><br>";
        $errors[] = "Divisions table is empty. Import sql/schema.sql";
    }
}

// Check users
$result = $conn->query("SELECT COUNT(*) as count FROM users");
if ($result) {
    $count = $result->fetch_assoc()['count'];
    echo "ℹ️ Users: $count records<br>";
    if ($count === 0) {
        echo "<div class='code'>";
        echo "<strong>Create admin user:</strong><br>";
        echo "Run this SQL in phpMyAdmin:<br><br>";
        echo "INSERT INTO users (username, ic_name, rank_id, password, email, status, division_id)<br>";
        echo "VALUES ('admin', 'Administrator', 15, '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@doc.local', 'active', 1);<br><br>";
        echo "Default password: <strong>admin123</strong>";
        echo "</div>";
    }
}

// Test 5: Test prepared statements
echo "<h2>5️⃣ Prepared Statement Test</h2>";
$stmt = $conn->prepare("SELECT id, username FROM users LIMIT 1");
if ($stmt === false) {
    echo "<p class='error'>❌ Prepared statement failed: " . htmlspecialchars($conn->error) . "</p>";
    $errors[] = "Prepared statements not working: " . $conn->error;
} else {
    echo "<p class='success'>✅ Prepared statements working</p>";
    $stmt->execute();
    
    // Test helper function
    require_once __DIR__ . '/core/db_helper.php';
    $user = stmt_fetch_assoc($stmt);
    $stmt->close(); // Important: close statement to prevent "Commands out of sync"
    
    if ($user) {
        echo "Sample: " . htmlspecialchars($user['username']) . " (ID: " . $user['id'] . ")<br>";
        echo "✅ Database helper functions working<br>";
    }
}

// Test 6: Check user privileges
echo "<h2>6️⃣ User Privileges</h2>";
$result = $conn->query("SHOW GRANTS");
if ($result) {
    echo "<table>";
    echo "<tr><th>Grants</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $grant = array_values($row)[0];
        echo "<tr><td>" . htmlspecialchars($grant) . "</td></tr>";
        
        // Check for UPDATE privilege
        if (stripos($grant, 'UPDATE') !== false || stripos($grant, 'ALL PRIVILEGES') !== false) {
            echo "<tr><td class='success'>✅ Has UPDATE privilege</td></tr>";
        }
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ Cannot check privileges: " . htmlspecialchars($conn->error) . "</p>";
}

// Test 7: Check for triggers on users table
echo "<h2>7️⃣ Table Triggers</h2>";
$result = $conn->query("SHOW TRIGGERS WHERE `Table` = 'users'");
if ($result) {
    if ($result->num_rows > 0) {
        echo "<table>";
        echo "<tr><th>Trigger</th><th>Event</th><th>Timing</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['Trigger']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Event']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Timing']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        echo "<p class='error'>⚠️ Triggers found - they may interfere with updates</p>";
    } else {
        echo "<p class='success'>✅ No triggers on users table</p>";
    }
}

// Test 8: Test direct UPDATE (no prepared statement)
echo "<h2>8️⃣ Direct UPDATE Test</h2>";
$result = $conn->query("UPDATE users SET last_login = NOW() WHERE id = 999999");
if ($result) {
    echo "<p class='success'>✅ Direct UPDATE works (affects " . $conn->affected_rows . " rows)</p>";
} else {
    echo "<p class='error'>❌ Direct UPDATE failed: " . htmlspecialchars($conn->error) . "</p>";
}

// Test 9: Test UPDATE with prepared statement (detailed)
echo "<h2>9️⃣ Prepared UPDATE Statement Test</h2>";
echo "<p><strong>Connection object type:</strong> " . get_class($conn) . "</p>";
echo "<p><strong>Connection ping:</strong> " . ($conn->ping() ? '✅ Alive' : '❌ Dead') . "</p>";

$test_query = "UPDATE users SET last_login = NOW() WHERE id = ?";
echo "<p>Testing query: <code>" . htmlspecialchars($test_query) . "</code></p>";

// Clear any previous errors
$conn->error;
$conn->errno;

$stmt = $conn->prepare($test_query);
echo "<p><strong>prepare() returned:</strong> " . gettype($stmt) . "</p>";

if ($stmt === false) {
    echo "<p class='error'>❌ Prepare failed</p>";
    echo "<p><strong>Error message:</strong> '" . htmlspecialchars($conn->error) . "' (length: " . strlen($conn->error) . ")</p>";
    echo "<p><strong>Error code:</strong> " . $conn->errno . "</p>";
    echo "<p><strong>SQL State:</strong> " . $conn->sqlstate . "</p>";
    $errors[] = "UPDATE prepare failed: [" . $conn->errno . "] " . $conn->error;
    
    // Try alternative query
    echo "<hr><p>Trying alternative query without NOW()...</p>";
    $stmt2 = $conn->prepare("UPDATE users SET last_login = '2025-01-01 00:00:00' WHERE id = ?");
    echo "<p><strong>Alternative prepare() returned:</strong> " . gettype($stmt2) . "</p>";
    if ($stmt2 === false) {
        echo "<p class='error'>❌ Alternative also failed: '" . htmlspecialchars($conn->error) . "'</p>";
        echo "<p><strong>Error code:</strong> " . $conn->errno . "</p>";
    } else {
        echo "<p class='success'>✅ Alternative query works! Issue is with NOW() function.</p>";
        $stmt2->close();
    }
    
    // Try even simpler query
    echo "<hr><p>Trying simple query without datetime...</p>";
    $stmt3 = $conn->prepare("UPDATE users SET badge_number = ? WHERE id = ?");
    echo "<p><strong>Simple prepare() returned:</strong> " . gettype($stmt3) . "</p>";
    if ($stmt3 === false) {
        echo "<p class='error'>❌ Simple UPDATE also failed!</p>";
        echo "<p>This suggests a fundamental issue with prepared UPDATE statements.</p>";
        echo "<div class='code'>";
        echo "<strong>POSSIBLE ISSUE:</strong> Your MySQL/MariaDB user may lack UPDATE privileges,<br>";
        echo "or there's a server configuration blocking prepared statements for UPDATE.<br><br>";
        echo "<strong>FIX:</strong> Contact your hosting provider or check cPanel MySQL users permissions.";
        echo "</div>";
    } else {
        echo "<p class='success'>✅ Simple UPDATE works! Issue is specifically with datetime operations.</p>";
        $stmt3->close();
    }
} else {
    echo "<p class='success'>✅ Prepare succeeded</p>";
    
    // Try executing it
    $test_id = 1;
    $stmt->bind_param('i', $test_id);
    echo "<p>Executing with id = $test_id...</p>";
    if ($stmt->execute()) {
        echo "<p class='success'>✅ Execute succeeded (affected rows: " . $stmt->affected_rows . ")</p>";
    } else {
        echo "<p class='error'>❌ Execute failed: " . htmlspecialchars($stmt->error) . "</p>";
    }
    $stmt->close();
}

// Summary
echo "<hr>";
echo "<h2>📊 Summary</h2>";

if (empty($errors)) {
    echo "<p class='success' style='font-size: 18px;'><strong>✅ All checks passed! Database is ready.</strong></p>";
    echo "<p>You can now try logging in at: <a href='/doc/modules/login.php'>/doc/modules/login.php</a></p>";
} else {
    echo "<p class='error' style='font-size: 18px;'><strong>❌ Found " . count($errors) . " issue(s):</strong></p>";
    echo "<ol>";
    foreach ($errors as $error) {
        echo "<li>" . htmlspecialchars($error) . "</li>";
    }
    echo "</ol>";
    echo "<p><strong>Fix these issues before trying to login.</strong></p>";
}

// Environment info
echo "<h2>🔧 Environment Info</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "MySQL Version: " . $conn->server_info . "<br>";
echo "mysqlnd: " . (function_exists('mysqli_fetch_all') ? '✅ Available' : '❌ Not available (using fallback)') . "<br>";

?>

<hr>
<p><small>Generated: <?= date('Y-m-d H:i:s') ?></small></p>
</body>
</html>
