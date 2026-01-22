<?php
require_once __DIR__ . '/../core/error_handler.php';
require_once __DIR__ . '/../config/auth.php';

// All ranks can access this form (authentication handled by auth.php)

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyToken($token)) die('Invalid token');
    
    $post_action = $_POST['action'] ?? '';
    
    // Handle delete
    if ($post_action === 'delete' && $id > 0) {
        $stmt = $conn->prepare("DELETE FROM court_security_reports WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $id, $_SESSION['user_id']);
        $stmt->execute();
        
        logActivity('form_delete', "Court security report deleted: #$id");
        redirect('/doc/forms/court_security.php');
    }
    
    // Handle approval/rejection
    if ($post_action === 'approve' || $post_action === 'reject') {
        $can_review = hasRank(7) || (hasRank(5) && hasDivision(['HR', 'PSB', 'ADMINISTRATIF']));
        if (!$can_review) die('Access denied');
        
        $new_status = $post_action === 'approve' ? 'approved' : 'rejected';
        $review_notes = sanitizeInput($_POST['review_notes'] ?? '');
        
        $stmt = $conn->prepare("UPDATE court_security_reports SET status=?, reviewed_by=?, reviewed_at=NOW(), review_notes=? WHERE id=?");
        $stmt->bind_param('sisi', $new_status, $_SESSION['user_id'], $review_notes, $id);
        $stmt->execute();
        
        logActivity('form_review', "Court security report #$id $new_status");
        redirect('/doc/forms/court_security.php?action=view&id=' . $id);
    }
    
    // Handle status update
    if ($post_action === 'submit' && $id > 0) {
        $stmt = $conn->prepare("UPDATE court_security_reports SET status = 'submitted' WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $id, $_SESSION['user_id']);
        $stmt->execute();
        
        logActivity('form_submit', "Court security report submitted for review: #$id");
        redirect('/doc/forms/court_security.php');
    }
    
    // Handle create/update
    $ic_commander = sanitizeInput($_POST['ic_commander']);
    $officer_involved = sanitizeInput($_POST['officer_involved']);
    $date_time = $_POST['date_time'];
    $debrief_report = sanitizeInput($_POST['debrief_report']);
    $photo_evidence = sanitizeInput($_POST['photo_evidence']);
    $status = sanitizeInput($_POST['status'] ?? 'draft');
    
    if ($id > 0) {
        // Update existing report - check if locked
        $check = $conn->query("SELECT locked FROM court_security_reports WHERE id = $id AND user_id = {$_SESSION['user_id']}")->fetch_assoc();
        if (!$check) die('Not found or access denied');
        
        // Check if locked column exists
        $columns_check = $conn->query("SHOW COLUMNS FROM court_security_reports LIKE 'locked'");
        $has_locked = $columns_check->num_rows > 0;
        
        if ($has_locked && $check['locked'] == 1) {
            $_SESSION['flash_message'] = 'This report is locked and cannot be edited.';
            $_SESSION['flash_type'] = 'danger';
            redirect('/doc/forms/court_security.php');
        }
        
        $stmt = $conn->prepare("UPDATE court_security_reports SET ic_commander=?, officer_involved=?, date_time=?, debrief_report=?, photo_evidence=?, status=? WHERE id=? AND user_id=?");
        $stmt->bind_param('ssssssii', $ic_commander, $officer_involved, $date_time, $debrief_report, $photo_evidence, $status, $id, $_SESSION['user_id']);
        $message = 'Court security report updated';
    } else {
        // Create new report
        $stmt = $conn->prepare("INSERT INTO court_security_reports (user_id, ic_commander, officer_involved, date_time, debrief_report, photo_evidence, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('issssss', $_SESSION['user_id'], $ic_commander, $officer_involved, $date_time, $debrief_report, $photo_evidence, $status);
        $message = 'Court security report created';
    }
    
    if (!$stmt->execute()) {
        die('Database error: ' . $stmt->error);
    }
    
    logActivity('form_submit', $message);
    redirect('/doc/forms/court_security.php');
}

// Show form
if ($action === 'new' || $action === 'edit') {
    $report = null;
    if ($id > 0) {
        $stmt = $conn->prepare("SELECT * FROM court_security_reports WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $id, $_SESSION['user_id']);
        $stmt->execute();
        $report = stmt_fetch_assoc($stmt);
        if (!$report) die('Not found or access denied');
        
        // Check if locked
        if (isset($report['locked']) && $report['locked'] == 1) {
            $_SESSION['flash_message'] = 'This report is locked and cannot be edited.';
            $_SESSION['flash_type'] = 'danger';
            redirect('/doc/forms/court_security.php');
        }
    }
    
    $page_title = ($action === 'new' ? 'New' : 'Edit') . ' Court Security Report';
    include __DIR__ . '/../assets/includes/header.php';
    ?>
    
    <div class="page-header">
        <h1>🏛️ <?= $page_title ?></h1>
    </div>
    
    <form method="POST" action="" class="doc-form">
        <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
        
        <div class="form-group">
            <label for="ic_commander">Incident Commander (IC) *</label>
            <input type="text" name="ic_commander" id="ic_commander" required
                   value="<?= clean($report['ic_commander'] ?? '') ?>"
                   placeholder="e.g., John Doe">
            <small style="color: #666; margin-top: 5px; display: block;">
                Name of the Incident Commander for this operation
            </small>
        </div>
        
        <div class="form-group">
            <label for="officer_involved">Officers Involved</label>
            <input type="text" name="officer_involved" id="officer_involved" 
                   value="<?= clean($report['officer_involved'] ?? '') ?>"
                   placeholder="e.g., John Doe, Jane Smith, etc.">
            <small style="color: #666; margin-top: 5px; display: block;">
                Separate multiple officers with commas
            </small>
        </div>
        
        <div class="form-group">
            <label for="date_time">Operation Date & Time *</label>
            <input type="datetime-local" name="date_time" id="date_time" required 
                   value="<?= $report ? date('Y-m-d\TH:i', strtotime($report['date_time'])) : '' ?>">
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
            <label for="debrief_report">Debrief Report *</label>
            <textarea name="debrief_report" id="debrief_report" rows="10" required 
                      placeholder="Provide a detailed debrief of the court security operation, including:&#10;- Incident details&#10;- Actions taken&#10;- Persons involved&#10;- Outcome&#10;- Any notable observations"><?= clean($report['debrief_report'] ?? '') ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="status">Status</label>
            <select name="status" id="status">
                <option value="draft" <?= ($report['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="submitted" <?= ($report['status'] ?? '') === 'submitted' ? 'selected' : '' ?>>Submitted</option>
            </select>
            <small style="color: #666; margin-top: 5px; display: block;">
                Save as "Draft" to edit later, or "Submitted" to finalize
            </small>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary no-loading">💾 Save Report</button>
            <a href="court_security.php" class="btn btn-secondary">Cancel</a>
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
if ($action === 'view') {
    // Redirect to list if no valid ID
    if ($id <= 0) {
        $_SESSION['flash_message'] = 'Invalid report ID';
        $_SESSION['flash_type'] = 'danger';
        redirect('/doc/forms/court_security.php');
    }
    
    // Permission check: Command rank (7+) or Sergeant HR (rank 5 + HR/PSB/ADMINISTRATIF division) can see all reports
    $can_review = hasRank(7) || (hasRank(5) && hasDivision(['HR', 'PSB', 'ADMINISTRATIF']));
    
    $result = $conn->query("
        SELECT csr.*, u.ic_name as officer_name, u.badge_number, r.display_name as rank
        FROM court_security_reports csr
        JOIN users u ON csr.user_id = u.id
        JOIN ranks r ON u.rank_id = r.id
        WHERE csr.id = $id
    ");
    
    if (!$result) {
        die('Database error: ' . $conn->error);
    }
    
    $report = $result->fetch_assoc();
    
    if (!$report) {
        $_SESSION['flash_message'] = 'Report #' . $id . ' not found. It may have been deleted or does not exist.';
        $_SESSION['flash_type'] = 'danger';
        redirect('/doc/forms/court_security.php');
    }
    
    // Check if user has permission to view this report
    if (!$can_review && $report['user_id'] != $_SESSION['user_id']) {
        $_SESSION['flash_message'] = 'Access denied. You can only view your own reports unless you are Command rank or Sergeant HR.';
        $_SESSION['flash_type'] = 'danger';
        redirect('/doc/forms/court_security.php');
    }
    
    // Parse photo URLs
    $photo_urls = [];
    if (!empty($report['photo_evidence'])) {
        $photo_urls = preg_split('/[\n,]+/', $report['photo_evidence']);
        $photo_urls = array_map('trim', $photo_urls);
        $photo_urls = array_filter($photo_urls, function($url) {
            return !empty($url) && strpos($url, 'http') === 0;
        });
    }
    
    $page_title = 'Court Security Report #' . $id;
    include __DIR__ . '/../assets/includes/header.php';
    ?>
    
    <div class="page-header">
        <h1>🏛️ Court Security Report #<?= $id ?></h1>
        <?php if ($report['user_id'] == $_SESSION['user_id']): ?>
            <?php 
            $is_locked = isset($report['locked']) ? $report['locked'] : 1;
            if ($is_locked == 0): 
            ?>
                <div>
                    <a href="?action=edit&id=<?= $id ?>" class="btn btn-primary">Edit</a>
                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this report?')">
                        <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                        <input type="hidden" name="action" value="delete">
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            <?php else: ?>
                <span class="badge badge-secondary" style="font-size: 14px;">🔒 Locked</span>
            <?php endif; ?>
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
            
            <div class="info-item">
                <strong>Status:</strong>
                <span class="badge badge-<?= $report['status'] ?>"><?= ucfirst($report['status']) ?></span>
            </div>
        </div>
        
        <hr style="margin: 20px 0;">
        
        <div class="info-grid">
            <?php if (!empty($report['ic_commander'])): ?>
                <div class="info-item">
                    <strong>Incident Commander (IC):</strong>
                    <span><?= clean($report['ic_commander']) ?></span>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($report['officer_involved'])): ?>
                <div class="info-item">
                    <strong>Officers Involved:</strong>
                    <span><?= clean($report['officer_involved']) ?></span>
                </div>
            <?php endif; ?>
            
            <div class="info-item">
                <strong>Operation Date & Time:</strong>
                <span><?= formatDate($report['date_time']) ?></span>
            </div>
        </div>
        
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
                                     alt="Court security photo <?= $index + 1 ?>" 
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
        
        <div style="margin: 20px 0;">
            <strong>Debrief Report:</strong>
            <div class="notes-container"><?= nl2br(clean($report['debrief_report'])) ?></div>
        </div>
        
        <?php if (!empty($report['review_notes'])): ?>
            <hr style="margin: 20px 0;">
            <div class="form-section" style="padding: 15px; border-radius: 4px; border-left: 4px solid #007bff;">
                <strong>Review Notes:</strong>
                <p style="margin: 10px 0 0 0;"><?= nl2br(clean($report['review_notes'])) ?></p>
                <?php if ($report['reviewed_by']): ?>
                    <small style="opacity: 0.7;">
                        Reviewed by: 
                        <?php
                        $reviewer = $conn->query("SELECT ic_name FROM users WHERE id = {$report['reviewed_by']}")->fetch_assoc();
                        echo clean($reviewer['ic_name']);
                        ?>
                        on <?= formatDate($report['reviewed_at']) ?>
                    </small>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($can_review && in_array($report['status'], ['draft', 'submitted'])): ?>
            <hr style="margin: 30px 0;">
            <div class="form-section">
                <h2>📝 Review Actions</h2>
                
                <form method="POST" style="margin-bottom: 20px;">
                    <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                    <input type="hidden" name="action" value="approve">
                    <div class="form-group">
                        <label for="review_notes">Review Notes (Optional)</label>
                        <textarea name="review_notes" id="review_notes" rows="3" placeholder="Add any notes about this approval..."></textarea>
                    </div>
                    <button type="submit" class="btn no-loading" style="background: #27ae60; color: white;" onclick="return confirm('Approve this court security report?');">✓ Approve</button>
                </form>
                
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                    <input type="hidden" name="action" value="reject">
                    <div class="form-group">
                        <label for="reject_notes">Rejection Reason *</label>
                        <textarea name="review_notes" id="reject_notes" rows="3" required placeholder="Explain why this report is being rejected..."></textarea>
                    </div>
                    <button type="submit" class="btn no-loading" style="background: #e74c3c; color: white;" onclick="return confirm('Reject this court security report?');">✗ Reject</button>
                </form>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px;">
            <a href="court_security.php" class="btn btn-secondary">← Back to List</a>
        </div>
    </div>
    
    <?php
    include __DIR__ . '/../assets/includes/footer.php';
    exit;
}

// List view
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$search = sanitizeInput($_GET['search'] ?? '');
$from_date = sanitizeInput($_GET['from_date'] ?? '');
$to_date = sanitizeInput($_GET['to_date'] ?? '');
$status_filter = sanitizeInput($_GET['status'] ?? '');

// Permission check: Command rank (5+) or Sergeant HR (rank 5 + HR/PSB/ADMINISTRATIF division) can see all reports
$can_review = hasRank(5) || (hasRank(5) && hasDivision(['HR', 'PSB', 'ADMINISTRATIF']));
$where = $can_review ? "WHERE 1=1" : "WHERE csr.user_id = {$_SESSION['user_id']}";

if ($search) {
    $where .= " AND (csr.ic_commander LIKE '%$search%' OR csr.officer_involved LIKE '%$search%' OR csr.debrief_report LIKE '%$search%' OR u.ic_name LIKE '%$search%')";
}

if ($from_date) {
    $where .= " AND DATE(csr.date_time) >= '$from_date'";
}

if ($to_date) {
    $where .= " AND DATE(csr.date_time) <= '$to_date'";
}

if ($status_filter) {
    $where .= " AND csr.status = '$status_filter'";
}

$result = $conn->query("SELECT COUNT(*) as total FROM court_security_reports csr JOIN users u ON csr.user_id = u.id $where");
$total = $result->fetch_assoc()['total'];
$pagination = paginate($total, $per_page, $page);

$result = $conn->query("
    SELECT csr.*, u.ic_name as officer_name, u.badge_number
    FROM court_security_reports csr
    JOIN users u ON csr.user_id = u.id
    $where
    ORDER BY csr.created_at DESC
    LIMIT {$pagination['offset']}, $per_page
");
$reports = result_fetch_all($result);

$page_title = 'Court Security Reports';
include __DIR__ . '/../assets/includes/header.php';
?>

<div class="page-header">
    <h1>🏛️ Court Security Reports</h1>
    <a href="?action=new" class="btn btn-primary">+ New Report</a>
</div>

<?php if (isset($_SESSION['flash_message'])): ?>
    <div class="alert alert-<?= $_SESSION['flash_type'] ?? 'info' ?>" style="margin-bottom: 20px;">
        <?= $_SESSION['flash_message'] ?>
    </div>
    <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<!-- Search/Filter Form -->
<div class="search-bar">
    <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
        <input type="text" name="search" placeholder="Search officers or debrief..." 
               value="<?= clean($search) ?>" style="flex: 1; min-width: 200px;">
        
        <input type="date" name="from_date" placeholder="From Date" 
               value="<?= clean($from_date) ?>" style="width: 150px;">
        
        <input type="date" name="to_date" placeholder="To Date" 
               value="<?= clean($to_date) ?>" style="width: 150px;">
        
        <select name="status" style="width: 130px;">
            <option value="">All Status</option>
            <option value="draft" <?= $status_filter === 'draft' ? 'selected' : '' ?>>Draft</option>
            <option value="submitted" <?= $status_filter === 'submitted' ? 'selected' : '' ?>>Submitted</option>
            <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Approved</option>
            <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
        </select>
        
        <button type="submit" class="btn btn-primary no-loading">Search</button>
        <?php if ($search || $from_date || $to_date || $status_filter): ?>
            <a href="court_security.php" class="btn btn-secondary">Clear</a>
        <?php endif; ?>
    </form>
</div>

<?php if (empty($reports)): ?>
    <div class="info-box">
        <p>No reports found.</p>
    </div>
<?php else: ?>
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Officer Involved</th>
                    <th>Operation Date</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reports as $report): ?>
                    <tr>
                        <td><strong>#<?= $report['id'] ?></strong></td>
                        <td><?= clean($report['officer_involved'] ?: 'N/A') ?></td>
                        <td><?= formatDate($report['date_time']) ?></td>
                        <td>
                            <span class="badge badge-<?= $report['status'] ?>">
                                <?= ucfirst($report['status']) ?>
                            </span>
                        </td>
                        <td><?= timeAgo($report['created_at']) ?></td>
                        <td>
                            <a href="?action=view&id=<?= $report['id'] ?>" class="btn btn-sm">View</a>
                            <?php 
                            $is_locked = isset($report['locked']) ? $report['locked'] : 1;
                            if ($is_locked == 0): 
                            ?>
                                <a href="?action=edit&id=<?= $report['id'] ?>" class="btn btn-sm">Edit</a>
                            <?php else: ?>
                                <span class="badge badge-secondary" title="Report is locked">🔒</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($pagination['total_pages'] > 1): ?>
        <div class="pagination">
            <?php
            $query_params = http_build_query(array_filter([
                'search' => $search,
                'from_date' => $from_date,
                'to_date' => $to_date,
                'status' => $status_filter
            ]));
            $query_string = $query_params ? '&' . $query_params : '';
            $total_pages = $pagination['total_pages'];
            
            // Previous button
            if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?><?= $query_string ?>" class="btn btn-sm">← Previous</a>
            <?php endif;
            
            // Smart pagination: show first, last, current and nearby pages
            if ($total_pages <= 10) {
                // Show all pages if 10 or less
                for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?= $i ?><?= $query_string ?>" 
                       class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor;
            } else {
                // Show smart pagination with ...
                // Always show first page
                ?>
                <a href="?page=1<?= $query_string ?>" 
                   class="<?= $page === 1 ? 'active' : '' ?>">1</a>
                <?php
                
                if ($page > 3) {
                    echo '<span style="padding: 5px 10px;">...</span>';
                }
                
                // Show pages around current page
                $start = max(2, $page - 1);
                $end = min($total_pages - 1, $page + 1);
                
                for ($i = $start; $i <= $end; $i++): ?>
                    <a href="?page=<?= $i ?><?= $query_string ?>" 
                       class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor;
                
                if ($page < $total_pages - 2) {
                    echo '<span style="padding: 5px 10px;">...</span>';
                }
                
                // Always show last page
                ?>
                <a href="?page=<?= $total_pages ?><?= $query_string ?>" 
                   class="<?= $page === $total_pages ? 'active' : '' ?>"><?= $total_pages ?></a>
                <?php
            }
            
            // Next button
            if ($page < $total_pages): ?>
                <a href="?page=<?= $page + 1 ?><?= $query_string ?>" class="btn btn-sm">Next →</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/../assets/includes/footer.php'; ?>
