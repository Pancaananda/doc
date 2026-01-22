<?php
require_once __DIR__ . '/../core/error_handler.php';
require_once __DIR__ . '/../config/auth.php';
requirePermission('forms.bail');

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Custom log function for bail reports
function logBailReport($message) {
    $log_file = __DIR__ . '/../logs/bail_report.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] $message\n";
    file_put_contents($log_file, $log_message, FILE_APPEND);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Debug logging
    logBailReport("Bail Report POST received");
    logBailReport("POST data: " . print_r($_POST, true));
    
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyToken($token)) {
        logBailReport("CSRF token validation failed");
        die('Invalid token');
    }
    
    $post_action = $_POST['action'] ?? '';
    
    // Handle delete
    if ($post_action === 'delete' && $id > 0) {
        $stmt = $conn->prepare("DELETE FROM bail_reports WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $id, $_SESSION['user_id']);
        $stmt->execute();
        
        logActivity('form_delete', "Bail report deleted: #$id");
        redirect('/doc/forms/bail_report');
    }
    
    // Handle create/update
    $person_name = sanitizeInput($_POST['person_name']);
    $check_datetime = $_POST['check_datetime'];
    $photo_evidence = sanitizeInput($_POST['photo_evidence']);
    $notes = sanitizeInput($_POST['notes']);
    
    if ($id > 0) {
        // Update existing report
        $stmt = $conn->prepare("UPDATE bail_reports SET person_name=?, check_datetime=?, photo_evidence=?, notes=? WHERE id=? AND user_id=?");
        $stmt->bind_param('ssssii', $person_name, $check_datetime, $photo_evidence, $notes, $id, $_SESSION['user_id']);
        $message = 'Bail report updated';
    } else {
        // Create new report
        $stmt = $conn->prepare("INSERT INTO bail_reports (user_id, person_name, check_datetime, photo_evidence, notes) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('issss', $_SESSION['user_id'], $person_name, $check_datetime, $photo_evidence, $notes);
        $message = 'Bail report submitted';
    }
    
    if (!$stmt->execute()) {
        logBailReport("Database error: " . $stmt->error);
        die('Database error: ' . $stmt->error);
    }
    
    logBailReport("Bail report saved successfully");
    logActivity('form_submit', $message);
    
    // Use full absolute path for redirect
    logBailReport("Redirecting to /doc/forms/bail_report");
    header('Location: /doc/forms/bail_report');
    exit();
}

// Show form
if ($action === 'new' || $action === 'edit') {
    $report = null;
    if ($id > 0) {
        $stmt = $conn->prepare("SELECT * FROM bail_reports WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $id, $_SESSION['user_id']);
        $stmt->execute();
        $report = stmt_fetch_assoc($stmt);
        if (!$report) die('Not found or access denied');
    }
    
    $page_title = ($action === 'new' ? 'New' : 'Edit') . ' Bail Report';
    include __DIR__ . '/../assets/includes/header.php';
    ?>
    
    <div class="page-header">
        <h1>📋 <?= $page_title ?></h1>
    </div>
    
    <form method="POST" action="" class="doc-form">
        <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
        
        <div class="form-row">
            <div class="form-group">
                <label for="person_name">Name of Person Released on Bail *</label>
                <input type="text" name="person_name" id="person_name" required 
                       value="<?= clean($report['person_name'] ?? '') ?>"
                       placeholder="Enter full name of person on bail">
            </div>
            <div class="form-group">
                <label for="check_datetime">Random Check Date & Time *</label>
                <input type="datetime-local" name="check_datetime" id="check_datetime" required 
                       value="<?= $report ? date('Y-m-d\TH:i', strtotime($report['check_datetime'])) : '' ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label for="photo_evidence">Photo Evidence (Multiple URLs)</label>
            <textarea name="photo_evidence" id="photo_evidence" rows="5" 
                      placeholder="Enter photo URLs (one per line or comma-separated)&#10;https://example.com/photo1.jpg&#10;https://example.com/photo2.jpg"><?= clean($report['photo_evidence'] ?? '') ?></textarea>
            <small style="color: #666; margin-top: 5px; display: block;">
                You can add multiple photo links. Separate them with commas or place each on a new line.
            </small>
        </div>
        
        <!-- Photo Preview -->
        <div id="photo-preview" style="margin: 15px 0; display: none;">
            <label>Photo Preview:</label>
            <div id="preview-container" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px; margin-top: 10px;">
                <!-- Photos will be inserted here by JavaScript -->
            </div>
        </div>
        
        <div class="form-group">
            <label for="notes">Additional Notes/Observations</label>
            <textarea name="notes" id="notes" rows="6" 
                      placeholder="Enter details about the random check, location, behavior, compliance with bail conditions, etc."><?= clean($report['notes'] ?? '') ?></textarea>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary no-loading">💾 Save Report</button>
            <a href="bail_report.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
    
    <script>
    let previewTimeout;
    
    function previewPhotos() {
        const urlInput = document.getElementById('photo_evidence');
        const preview = document.getElementById('photo-preview');
        const container = document.getElementById('preview-container');
        
        if (!urlInput || !preview || !container) return;
        
        const text = urlInput.value.trim();
        
        if (text === '') {
            preview.style.display = 'none';
            return;
        }
        
        // Parse URLs - split by newlines and commas
        let urls = text.split(/[\n,]+/)
            .map(url => url.trim())
            .filter(url => url !== '' && url.startsWith('http'));
        
        if (urls.length === 0) {
            preview.style.display = 'none';
            return;
        }
        
        // Clear existing previews
        container.innerHTML = '';
        
        // Create preview for each URL
        urls.forEach((url, index) => {
            const photoBox = document.createElement('div');
            photoBox.className = 'photo-evidence-container';
            photoBox.innerHTML = `
                <div style="position: relative;">
                    <span style="position: absolute; top: 5px; left: 5px; background: rgba(0,0,0,0.7); color: white; padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: bold;">
                        Photo ${index + 1}
                    </span>
                    <img src="${url}" alt="Photo ${index + 1}" 
                         style="width: 100%; height: 200px; object-fit: cover; border-radius: 4px;"
                         onerror="this.parentElement.parentElement.innerHTML='<p style=color:red;padding:10px;>❌ Failed to load image ${index + 1}</p>'">
                </div>
                <small style="display: block; margin-top: 5px; color: #666; word-break: break-all;">
                    <a href="${url}" target="_blank" rel="noopener noreferrer">🔗 Open original</a>
                </small>
            `;
            container.appendChild(photoBox);
        });
        
        preview.style.display = 'block';
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        const urlInput = document.getElementById('photo_evidence');
        if (urlInput && urlInput.value) {
            previewPhotos();
        }
        
        if (urlInput) {
            urlInput.addEventListener('input', function() {
                clearTimeout(previewTimeout);
                previewTimeout = setTimeout(previewPhotos, 500);
            });
            
            urlInput.addEventListener('paste', function() {
                setTimeout(previewPhotos, 100);
            });
        }
    });
    </script>
    
    <?php
    include __DIR__ . '/../assets/includes/footer.php';
    exit;
}

// View single report
if ($action === 'view' && $id > 0) {
    $result = $conn->query("
        SELECT br.*, u.ic_name as officer_name, u.badge_number, r.display_name as rank
        FROM bail_reports br
        JOIN users u ON br.user_id = u.id
        JOIN ranks r ON u.rank_id = r.id
        WHERE br.id = $id
    ");
    $report = $result->fetch_assoc();
    
    if (!$report) die('Report not found');
    
    $page_title = 'Bail Report #' . $id;
    include __DIR__ . '/../assets/includes/header.php';
    ?>
    
    <div class="page-header">
        <h1>📋 Bail Report #<?= $id ?></h1>
        <?php if ($report['user_id'] == $_SESSION['user_id']): ?>
            <div>
                <a href="?action=edit&id=<?= $id ?>" class="btn btn-primary">Edit</a>
                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this report?')">
                    <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="form-section">
        <div class="info-grid">
            <div class="info-item">
                <strong>Reporting Officer:</strong>
                <span><?= clean($report['officer_name']) ?> (<?= clean($report['badge_number']) ?>)</span>
                <br>
                <small style="color: #666;"><?= clean($report['rank']) ?></small>
            </div>
            
            <div class="info-item">
                <strong>Report Date:</strong>
                <span><?= formatDate($report['created_at']) ?></span>
            </div>
        </div>
        
        <hr style="margin: 20px 0;">
        
        <div class="info-grid">
            <div class="info-item">
                <strong>Person on Bail:</strong>
                <span style="font-size: 1.1em; color: #2c3e50;"><?= clean($report['person_name']) ?></span>
            </div>
            
            <div class="info-item">
                <strong>Random Check Date & Time:</strong>
                <span><?= formatDate($report['check_datetime']) ?></span>
            </div>
        </div>
        
        <?php if (!empty($report['photo_evidence'])): ?>
            <?php
            // Parse photo URLs
            $photo_urls = preg_split('/[\n,]+/', $report['photo_evidence']);
            $photo_urls = array_map('trim', $photo_urls);
            $photo_urls = array_filter($photo_urls, function($url) {
                return !empty($url) && strpos($url, 'http') === 0;
            });
            ?>
            <?php if (!empty($photo_urls)): ?>
                <div style="margin: 20px 0;">
                    <strong>Photo Evidence (<?= count($photo_urls) ?> photo<?= count($photo_urls) > 1 ? 's' : '' ?>):</strong>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 15px; margin-top: 15px;">
                        <?php foreach ($photo_urls as $index => $url): ?>
                            <div class="photo-evidence-container">
                                <div style="position: relative;">
                                    <span style="position: absolute; top: 5px; left: 5px; background: rgba(0,0,0,0.7); color: white; padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; z-index: 1;">
                                        Photo <?= $index + 1 ?>
                                    </span>
                                    <img src="<?= clean($url) ?>" 
                                         alt="Bail check photo <?= $index + 1 ?>" 
                                         style="width: 100%; height: 250px; object-fit: cover; border-radius: 4px; display: block;"
                                         onerror="this.parentElement.parentElement.innerHTML='<p style=color:red;padding:10px;>❌ Failed to load photo <?= $index + 1 ?></p>'">
                                </div>
                                <div style="margin-top: 5px;">
                                    <small style="color: #666; word-break: break-all;">
                                        <a href="<?= clean($url) ?>" target="_blank" rel="noopener noreferrer">🔗 Open original image</a>
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if (!empty($report['notes'])): ?>
            <div style="margin: 20px 0;">
                <strong>Notes/Observations:</strong>
                <div class="notes-container"><?= nl2br(clean($report['notes'])) ?></div>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px;">
            <a href="bail_report.php" class="btn btn-secondary">← Back to List</a>
        </div>
    </div>
    
    <?php
    include __DIR__ . '/../assets/includes/footer.php';
    exit;
}

// List view
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$search = sanitizeInput($_GET['search'] ?? '');
$from_date = sanitizeInput($_GET['from_date'] ?? '');
$to_date = sanitizeInput($_GET['to_date'] ?? '');

// Build WHERE clause
$where = '';
$conditions = [];

// Add search filter
if (!empty($search)) {
    $conditions[] = "(br.person_name LIKE '%$search%' OR u.ic_name LIKE '%$search%' OR u.badge_number LIKE '%$search%')";
}

// Add date filter - filter by check_datetime (when random check was done)
if (!empty($from_date) && !empty($to_date)) {
    $conditions[] = "DATE(br.check_datetime) BETWEEN '$from_date' AND '$to_date'";
} elseif (!empty($from_date)) {
    $conditions[] = "DATE(br.check_datetime) >= '$from_date'";
} elseif (!empty($to_date)) {
    $conditions[] = "DATE(br.check_datetime) <= '$to_date'";
}

if (!empty($conditions)) {
    $where = 'WHERE ' . implode(' AND ', $conditions);
}

$result = $conn->query("SELECT COUNT(*) as total FROM bail_reports br JOIN users u ON br.user_id = u.id $where");
$total = $result->fetch_assoc()['total'];
$pagination = paginate($total, $per_page, $page);

$result = $conn->query("
    SELECT br.*, u.ic_name, u.badge_number 
    FROM bail_reports br 
    JOIN users u ON br.user_id = u.id 
    $where 
    ORDER BY br.check_datetime DESC 
    LIMIT {$pagination['offset']}, $per_page
");
$reports = result_fetch_all($result);

$page_title = 'Bail Reports';
include __DIR__ . '/../assets/includes/header.php';
?>

<div class="page-header">
    <h1>📋 Bail Monitoring Reports</h1>
    <a href="bail_report.php?action=new" class="btn btn-primary">+ New Report</a>
</div>

<div class="search-bar" style="margin-bottom: 20px;">
    <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
        <input type="text" name="search" placeholder="🔍 Search by person name, officer name, badge..." 
               value="<?= clean($search) ?>" 
               style="flex: 1; min-width: 300px; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
        <input type="date" name="from_date" placeholder="From Date" 
               value="<?= clean($from_date) ?>" 
               style="padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
        <input type="date" name="to_date" placeholder="To Date" 
               value="<?= clean($to_date) ?>" 
               style="padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
        <button type="submit" class="btn btn-primary no-loading">Search</button>
        <?php if (!empty($search) || !empty($from_date) || !empty($to_date)): ?>
            <a href="bail_report.php" class="btn btn-secondary">Clear</a>
        <?php endif; ?>
    </form>
    <?php if (!empty($search) || !empty($from_date) || !empty($to_date)): ?>
        <p style="margin-top: 10px; color: #666;">
            Found <?= $total ?> result(s)
            <?php if (!empty($search)): ?> for "<?= clean($search) ?>"<?php endif; ?>
            <?php if (!empty($from_date) || !empty($to_date)): ?>
                📅 <?= !empty($from_date) ? date('M d, Y', strtotime($from_date)) : 'Start' ?> → <?= !empty($to_date) ? date('M d, Y', strtotime($to_date)) : 'End' ?>
            <?php endif; ?>
        </p>
    <?php endif; ?>
</div>

<div class="table-container">
<table class="data-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Person on Bail</th>
            <th>Check Date/Time</th>
            <th>Officer</th>
            <th>Photo</th>
            <th>Reported</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($reports)): ?>
            <tr>
                <td colspan="7" style="text-align: center; padding: 40px; color: #666;">
                    📭 No bail reports found
                    <?php if (!empty($search) || !empty($from_date) || !empty($to_date)): ?>
                        <br><small>Try adjusting your search filters</small>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endif; ?>
        <?php foreach ($reports as $report): ?>
            <tr>
                <td>#<?= $report['id'] ?></td>
                <td>
                    <strong><?= clean($report['person_name']) ?></strong>
                </td>
                <td><?= formatDate($report['check_datetime']) ?></td>
                <td>
                    <?= clean($report['ic_name']) ?><br>
                    <small><?= clean($report['badge_number']) ?></small>
                </td>
                <td style="text-align: center;">
                    <?php if (!empty($report['photo_evidence'])): ?>
                        <span style="color: #27ae60;">✓ Yes</span>
                    <?php else: ?>
                        <span style="color: #95a5a6;">- No</span>
                    <?php endif; ?>
                </td>
                <td>
                    <small><?= formatDate($report['created_at']) ?></small>
                </td>
                <td>
                    <?php if ($report['user_id'] == $_SESSION['user_id']): ?>
                        <a href="?action=edit&id=<?= $report['id'] ?>" class="btn btn-sm">Edit</a>
                    <?php endif; ?>
                    <a href="?action=view&id=<?= $report['id'] ?>" class="btn btn-sm">View</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php if ($pagination['total_pages'] > 1): ?>
    <div class="pagination">
        <?php 
        $query_params = [];
        if (!empty($search)) $query_params['search'] = urlencode($search);
        if (!empty($from_date)) $query_params['from_date'] = $from_date;
        if (!empty($to_date)) $query_params['to_date'] = $to_date;
        $query_string = !empty($query_params) ? '&' . http_build_query($query_params) : '';
        
        for ($i = 1; $i <= $pagination['total_pages']; $i++): 
        ?>
            <a href="?page=<?= $i ?><?= $query_string ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../assets/includes/footer.php'; ?>
