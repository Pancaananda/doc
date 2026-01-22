<?php
// Load custom error handler
require_once __DIR__ . '/../core/error_handler.php';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/session.php';
require_once __DIR__ . '/../core/functions.php';
require_once __DIR__ . '/../core/rbac.php';

// Check authentication and admin permission
if (!validateSession() || !hasPermission('manage_users')) {
    header('Location: /doc/login');
    exit();
}

$log_type = $_GET['type'] ?? 'error';
$lines = $_GET['lines'] ?? 100;

// Define log files
$log_files = [
    'error' => __DIR__ . '/../logs/error_log.txt',
    'login' => __DIR__ . '/../logs/login_attempts.txt'
];

$log_file = $log_files[$log_type] ?? $log_files['error'];
$log_content = '';

if (file_exists($log_file)) {
    $file_lines = file($log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $file_lines = array_reverse($file_lines); // Show newest first
    $file_lines = array_slice($file_lines, 0, $lines);
    $log_content = implode("\n", $file_lines);
} else {
    $log_content = "Log file not found or no entries yet.";
}

// Handle log clear request
if (isset($_POST['clear_log']) && $_POST['log_type']) {
    $clear_type = $_POST['log_type'];
    if (isset($log_files[$clear_type]) && file_exists($log_files[$clear_type])) {
        // Backup before clearing
        $backup_file = $log_files[$clear_type] . '.' . date('Y-m-d-His') . '.bak';
        copy($log_files[$clear_type], $backup_file);
        
        // Clear the log
        file_put_contents($log_files[$clear_type], "# Log cleared on " . date('Y-m-d H:i:s') . "\n");
        
        header("Location: /doc/view-logs?type=$clear_type");
        exit();
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="card">
        <h2><i class="fas fa-file-alt"></i> Server Logs Viewer</h2>
        
        <div class="btn-group" style="margin-bottom: 20px;">
            <a href="?type=error&lines=<?= $lines ?>" class="btn <?= $log_type === 'error' ? 'btn-primary' : 'btn-secondary' ?>">
                <i class="fas fa-exclamation-triangle"></i> Error Log
            </a>
            <a href="?type=login&lines=<?= $lines ?>" class="btn <?= $log_type === 'login' ? 'btn-primary' : 'btn-secondary' ?>">
                <i class="fas fa-sign-in-alt"></i> Login Attempts
            </a>
        </div>
        
        <div class="btn-group" style="margin-bottom: 20px; float: right;">
            <a href="?type=<?= $log_type ?>&lines=50" class="btn btn-sm <?= $lines == 50 ? 'btn-primary' : 'btn-secondary' ?>">50</a>
            <a href="?type=<?= $log_type ?>&lines=100" class="btn btn-sm <?= $lines == 100 ? 'btn-primary' : 'btn-secondary' ?>">100</a>
            <a href="?type=<?= $log_type ?>&lines=500" class="btn btn-sm <?= $lines == 500 ? 'btn-primary' : 'btn-secondary' ?>">500</a>
            <a href="?type=<?= $log_type ?>&lines=1000" class="btn btn-sm <?= $lines == 1000 ? 'btn-primary' : 'btn-secondary' ?>">1000</a>
        </div>
        <div style="clear: both;"></div>
        
        <?php if (file_exists($log_file)): ?>
            <div style="margin-bottom: 15px;">
                <small class="text-muted">
                    File: <?= basename($log_file) ?> | 
                    Size: <?= formatBytes(filesize($log_file)) ?> | 
                    Last Modified: <?= date('Y-m-d H:i:s', filemtime($log_file)) ?>
                </small>
            </div>
            
            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to clear this log? It will be backed up first.');">
                <input type="hidden" name="log_type" value="<?= $log_type ?>">
                <button type="submit" name="clear_log" class="btn btn-danger btn-sm">
                    <i class="fas fa-trash"></i> Clear Log
                </button>
            </form>
            
            <a href="?type=<?= $log_type ?>&lines=<?= $lines ?>" class="btn btn-secondary btn-sm">
                <i class="fas fa-sync"></i> Refresh
            </a>
        <?php endif; ?>
        
        <div style="margin-top: 20px;">
            <pre style="background: #1e1e1e; color: #d4d4d4; padding: 20px; border-radius: 5px; max-height: 600px; overflow-y: auto; font-family: 'Courier New', monospace; font-size: 12px; white-space: pre-wrap;"><?= htmlspecialchars($log_content) ?></pre>
        </div>
        
        <?php if (file_exists($log_file)): ?>
            <div style="margin-top: 20px;">
                <a href="?type=<?= $log_type ?>&lines=<?= $lines ?>&download=1" class="btn btn-primary">
                    <i class="fas fa-download"></i> Download Full Log
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
// Handle download
if (isset($_GET['download']) && file_exists($log_file)) {
    header('Content-Type: text/plain');
    header('Content-Disposition: attachment; filename="' . basename($log_file) . '"');
    header('Content-Length: ' . filesize($log_file));
    readfile($log_file);
    exit();
}

function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    
    $bytes /= pow(1024, $pow);
    
    return round($bytes, $precision) . ' ' . $units[$pow];
}

include __DIR__ . '/../includes/footer.php';
?>
