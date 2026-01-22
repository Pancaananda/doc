<?php
// Debug page untuk troubleshooting recruitment page
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Security check - require access token
$valid_token = 'doc2026debug'; // Change this to your own secret token
$provided_token = $_GET['token'] ?? '';

if ($_SERVER['HTTP_HOST'] !== 'localhost' && $provided_token !== $valid_token) {
    http_response_code(403);
    die('<!DOCTYPE html>
<html>
<head><title>Access Denied</title>
<style>body{font-family:monospace;padding:40px;background:#1e1e1e;color:#d4d4d4;text-align:center;}
h1{color:#f48771;}</style></head>
<body><h1>🔒 Access Denied</h1>
<p>Debug mode requires authentication token.</p>
<p style="color:#858585;margin-top:30px;">Usage: ?token=YOUR_TOKEN</p>
</body></html>');
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Recruitment Debug Info</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1e1e1e; color: #d4d4d4; }
        .section { background: #252526; padding: 15px; margin: 15px 0; border-radius: 5px; border-left: 4px solid #007acc; }
        .section h2 { margin-top: 0; color: #4ec9b0; }
        .success { color: #4ec9b0; }
        .error { color: #f48771; }
        .warning { color: #dcdcaa; }
        .info { color: #9cdcfe; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        td { padding: 8px; border-bottom: 1px solid #3e3e42; }
        td:first-child { color: #9cdcfe; width: 40%; }
        .log-viewer { background: #1e1e1e; padding: 10px; border: 1px solid #3e3e42; max-height: 500px; overflow-y: auto; font-size: 12px; }
        .log-line { padding: 2px 0; }
        .log-error { color: #f48771; }
        .log-warning { color: #dcdcaa; }
        .log-info { color: #4ec9b0; }
    </style>
</head>
<body>

<h1>🔍 Recruitment Page Debug Information</h1>
<p style="color: #858585;">Generated at: <?= date('Y-m-d H:i:s') ?></p>

<!-- Server Info -->
<div class="section">
    <h2>🖥️ Server Information</h2>
    <table>
        <tr><td>Document Root</td><td><?= $_SERVER['DOCUMENT_ROOT'] ?></td></tr>
        <tr><td>Script Filename</td><td><?= __FILE__ ?></td></tr>
        <tr><td>Current Directory</td><td><?= __DIR__ ?></td></tr>
        <tr><td>Server Software</td><td><?= $_SERVER['SERVER_SOFTWARE'] ?? 'N/A' ?></td></tr>
        <tr><td>PHP Version</td><td><?= phpversion() ?></td></tr>
        <tr><td>Server Name</td><td><?= $_SERVER['SERVER_NAME'] ?></td></tr>
        <tr><td>HTTP Host</td><td><?= $_SERVER['HTTP_HOST'] ?></td></tr>
    </table>
</div>

<!-- File Path Checks -->
<div class="section">
    <h2>📁 File Path Checks</h2>
    <table>
        <?php
        $files_to_check = [
            'CSS File' => __DIR__ . '/../assets/css/stylee.css',
            'JS File' => __DIR__ . '/../assets/js/recruitment.js',
            'Database Config' => __DIR__ . '/../config/database.php',
            'Recruitment Index' => __DIR__ . '/index.php',
            'Recruitment Results' => __DIR__ . '/results.php',
            'Error Log Directory' => __DIR__ . '/../logs/',
            'Error Log File' => __DIR__ . '/../logs/error_logs.txt',
        ];
        
        foreach ($files_to_check as $label => $path) {
            $exists = file_exists($path);
            $readable = $exists && is_readable($path);
            $writable = $exists && is_writable($path);
            
            $status = $exists ? 
                ($readable ? '<span class="success">✓ EXISTS & READABLE</span>' : '<span class="warning">⚠ EXISTS but NOT READABLE</span>') : 
                '<span class="error">✗ NOT FOUND</span>';
            
            if (is_dir($path)) {
                $status .= $writable ? ' <span class="info">(Writable)</span>' : ' <span class="warning">(Not Writable)</span>';
            }
            
            echo "<tr><td>$label</td><td>$status<br><small style='color: #858585;'>$path</small></td></tr>";
        }
        ?>
    </table>
</div>

<!-- Database Check -->
<div class="section">
    <h2>🗄️ Database Connection</h2>
    <?php
    try {
        require_once __DIR__ . '/../config/database.php';
        
        if (!isset($conn)) {
            echo '<p class="error">✗ Database connection object not created</p>';
        } elseif ($conn->connect_error) {
            echo '<p class="error">✗ Connection failed: ' . htmlspecialchars($conn->connect_error) . '</p>';
        } else {
            echo '<p class="success">✓ Database connected successfully</p>';
            
            // Check if recruitment tables exist
            echo '<table>';
            $tables = ['recruitment_settings', 'recruitment_applications'];
            foreach ($tables as $table) {
                $result = $conn->query("SHOW TABLES LIKE '$table'");
                if ($result->num_rows > 0) {
                    $count = $conn->query("SELECT COUNT(*) as cnt FROM $table")->fetch_assoc()['cnt'];
                    echo "<tr><td>Table: $table</td><td><span class='success'>✓ EXISTS</span> ($count records)</td></tr>";
                } else {
                    echo "<tr><td>Table: $table</td><td><span class='error'>✗ NOT FOUND</span></td></tr>";
                }
            }
            echo '</table>';
            
            // Get current settings
            $settings = $conn->query("SELECT * FROM recruitment_settings WHERE id=1");
            if ($settings && $settings->num_rows > 0) {
                $setting = $settings->fetch_assoc();
                echo '<h3>Current Settings:</h3>';
                echo '<table>';
                echo '<tr><td>Recruitment Status</td><td><span class="' . ($setting['is_open'] ? 'success' : 'warning') . '">' . ($setting['is_open'] ? 'OPEN' : 'CLOSED') . '</span></td></tr>';
                echo '<tr><td>Current Batch</td><td><span class="info">Batch ' . $setting['current_batch'] . '</span></td></tr>';
                echo '<tr><td>Last Updated</td><td>' . $setting['updated_at'] . '</td></tr>';
                echo '</table>';
            }
        }
    } catch (Exception $e) {
        echo '<p class="error">✗ Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
    }
    ?>
</div>

<!-- URL Resolution -->
<div class="section">
    <h2>🌐 URL Resolution</h2>
    <table>
        <tr><td>Base URL</td><td><?= (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] ?></td></tr>
        <tr><td>Request URI</td><td><?= $_SERVER['REQUEST_URI'] ?></td></tr>
        <tr><td>CSS URL</td><td>/doc/assets/css/stylee.css</td></tr>
        <tr><td>JS URL</td><td>/doc/assets/js/recruitment.js</td></tr>
        <tr><td>Recruitment Index</td><td>/doc/recruitment/index.php</td></tr>
        <tr><td>Recruitment Results</td><td>/doc/recruitment/results.php</td></tr>
    </table>
</div>

<!-- Recent Logs -->
<div class="section">
    <h2>📋 Recent Error Logs (Last 50 lines)</h2>
    <div class="log-viewer">
        <?php
        $log_file = __DIR__ . '/../logs/error_logs.txt';
        if (file_exists($log_file) && is_readable($log_file)) {
            $lines = file($log_file);
            $recent_lines = array_slice($lines, -50);
            
            foreach ($recent_lines as $line) {
                $line = htmlspecialchars($line);
                $class = 'log-line';
                if (strpos($line, 'ERROR') !== false) $class .= ' log-error';
                elseif (strpos($line, 'WARNING') !== false) $class .= ' log-warning';
                elseif (strpos($line, 'INFO') !== false) $class .= ' log-info';
                
                echo "<div class='$class'>$line</div>";
            }
            
            if (empty($recent_lines)) {
                echo '<p class="info">No log entries found</p>';
            }
        } else {
            echo '<p class="warning">⚠ Log file not accessible</p>';
        }
        ?>
    </div>
    <p style="margin-top: 10px;"><a href="?refresh=1" style="color: #4ec9b0;">🔄 Refresh Logs</a></p>
</div>

<!-- Permissions Check -->
<div class="section">
    <h2>🔐 File Permissions</h2>
    <table>
        <?php
        $permission_checks = [
            'logs/' => __DIR__ . '/../logs/',
            'logs/error_logs.txt' => __DIR__ . '/../logs/error_logs.txt',
            'assets/css/' => __DIR__ . '/../assets/css/',
            'assets/js/' => __DIR__ . '/../assets/js/',
        ];
        
        foreach ($permission_checks as $label => $path) {
            if (file_exists($path)) {
                $perms = fileperms($path);
                $perms_string = substr(sprintf('%o', $perms), -4);
                $readable = is_readable($path) ? '✓ R' : '✗ R';
                $writable = is_writable($path) ? '✓ W' : '✗ W';
                $executable = is_executable($path) ? '✓ X' : '✗ X';
                
                echo "<tr><td>$label</td><td>$perms_string | $readable | $writable | $executable</td></tr>";
            } else {
                echo "<tr><td>$label</td><td><span class='error'>File not found</span></td></tr>";
            }
        }
        ?>
    </table>
</div>

<!-- Quick Actions -->
<div class="section">
    <h2>⚡ Quick Actions</h2>
    <p>
        <a href="index.php" target="_blank" style="color: #4ec9b0; margin-right: 15px;">→ Open Recruitment Page</a>
        <a href="results.php" target="_blank" style="color: #4ec9b0; margin-right: 15px;">→ Open Results Page</a>
        <a href="../welcome.php" target="_blank" style="color: #4ec9b0; margin-right: 15px;">→ Open Welcome Page</a>
        <a href="?refresh=1" style="color: #dcdcaa;">🔄 Refresh This Page</a>
    </p>
</div>

<p style="text-align: center; color: #858585; margin-top: 30px;">
    <small>Debug page - Only use in development environment</small>
</p>

</body>
</html>
