<?php
require_once __DIR__ . '/../core/error_handler.php';
require_once __DIR__ . '/../config/auth.php';
requirePermission('forms.bolingbroke');

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyToken($token)) die('Invalid token');
    
    $post_action = $_POST['action'] ?? '';
    
    // Handle approval/rejection
    if ($post_action === 'approve' || $post_action === 'reject') {
        requirePermission('forms.review');
        $new_status = $post_action === 'approve' ? 'approved' : 'rejected';
        $review_notes = sanitizeInput($_POST['review_notes'] ?? '');
        
        $stmt = $conn->prepare("UPDATE bolingbroke_activities SET status=?, reviewed_by=?, reviewed_at=NOW(), review_notes=? WHERE id=?");
        $stmt->bind_param('sisi', $new_status, $_SESSION['user_id'], $review_notes, $id);
        $stmt->execute();
        
        logActivity('form_review', "Bolingbroke activity $post_action: #$id");
        redirect('bolingbroke_activity?action=view&id=' . $id);
    }
    
    // Handle create/update
    $shift_leader = sanitizeInput($_POST['shift_leader']);
    $officer_involved = sanitizeInput($_POST['officer_involved']);
    $activity_datetime = $_POST['activity_datetime'];
    $debrief = sanitizeInput($_POST['debrief']);
    
    // Determine status and locked based on which button was clicked
    $status = isset($_POST['submit_report']) ? 'submitted' : 'draft';
    $locked = isset($_POST['submit_report']) ? 1 : 0;
    
    // Check if locked column exists
    $columns_result = $conn->query("SHOW COLUMNS FROM bolingbroke_activities LIKE 'locked'");
    $has_locked_column = $columns_result && $columns_result->num_rows > 0;
    
    if ($id > 0) {
        // Check if locked before updating (only if column exists)
        if ($has_locked_column) {
            $check_stmt = $conn->prepare("SELECT locked, status FROM bolingbroke_activities WHERE id = ? AND user_id = ?");
            $check_stmt->bind_param('ii', $id, $_SESSION['user_id']);
            $check_stmt->execute();
            $check_result = stmt_fetch_assoc($check_stmt);
            $check_stmt->close();
            if ($check_result && ($check_result['locked'] ?? 1) == 1 && $check_result['status'] !== 'draft') {
                die('This report is locked and cannot be edited. Contact administrator to unlock.');
            }
        }
        
        if ($has_locked_column) {
            $stmt = $conn->prepare("UPDATE bolingbroke_activities SET shift_leader=?, officer_involved=?, activity_datetime=?, debrief=?, status=?, locked=? WHERE id=? AND user_id=?");
            if (!$stmt) die('Prepare failed: ' . $conn->error);
            $stmt->bind_param('sssssiis', $shift_leader, $officer_involved, $activity_datetime, $debrief, $status, $locked, $id, $_SESSION['user_id']);
        } else {
            $stmt = $conn->prepare("UPDATE bolingbroke_activities SET shift_leader=?, officer_involved=?, activity_datetime=?, debrief=?, status=? WHERE id=? AND user_id=?");
            if (!$stmt) die('Prepare failed: ' . $conn->error);
            $stmt->bind_param('sssssii', $shift_leader, $officer_involved, $activity_datetime, $debrief, $status, $id, $_SESSION['user_id']);
        }
    } else {
        if ($has_locked_column) {
            $stmt = $conn->prepare("INSERT INTO bolingbroke_activities (user_id, shift_leader, officer_involved, activity_datetime, debrief, status, locked) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt) die('Prepare failed: ' . $conn->error);
            $stmt->bind_param('isssssi', $_SESSION['user_id'], $shift_leader, $officer_involved, $activity_datetime, $debrief, $status, $locked);
        } else {
            $stmt = $conn->prepare("INSERT INTO bolingbroke_activities (user_id, shift_leader, officer_involved, activity_datetime, debrief, status) VALUES (?, ?, ?, ?, ?, ?)");
            if (!$stmt) die('Prepare failed: ' . $conn->error);
            $stmt->bind_param('isssss', $_SESSION['user_id'], $shift_leader, $officer_involved, $activity_datetime, $debrief, $status);
        }
    }
    
    $stmt->execute();
    logActivity('form_submit', 'Bolingbroke activity submitted');
    redirect('bolingbroke_activity');
}

// Show form
if ($action === 'new' || $action === 'edit') {
    $activity = null;
    if ($id > 0) {
        $stmt = $conn->prepare("SELECT * FROM bolingbroke_activities WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $id, $_SESSION['user_id']);
        $stmt->execute();
        $activity = stmt_fetch_assoc($stmt);
        if (!$activity) die('Not found');
        
        // Check if locked
        if (($activity['locked'] ?? 1) == 1 && $activity['status'] !== 'draft') {
            die('This report is locked and cannot be edited. Contact administrator to unlock.');
        }
    }
    
    $page_title = ($action === 'new' ? 'New' : 'Edit') . ' Bolingbroke Activity';
    include __DIR__ . '/../assets/includes/header.php';
    ?>
    
    <div class="page-header">
        <h1>📋 <?= $page_title ?></h1>
    </div>
    
    <form method="POST" class="doc-form">
        <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
        
        <div class="form-group">
            <label for="shift_leader">Shift Leader *</label>
            <input type="text" name="shift_leader" id="shift_leader" required value="<?= clean($activity['shift_leader'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label for="officer_involved">Officer Involved *</label>
            <textarea name="officer_involved" id="officer_involved" rows="3" required placeholder="List all officers involved..."><?= clean($activity['officer_involved'] ?? '') ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="activity_datetime">Activity Date/Time *</label>
            <input type="datetime-local" name="activity_datetime" id="activity_datetime" required value="<?= $activity['activity_datetime'] ?? '' ?>">
        </div>
        
        <div class="form-group">
            <label for="debrief">Debrief *</label>
            <textarea name="debrief" id="debrief" rows="10" required placeholder="Provide detailed debrief of the activity..."><?= clean($activity['debrief'] ?? '') ?></textarea>
        </div>
        
        <button type="submit" name="save_draft" class="btn btn-secondary no-loading">💾 Save as Draft</button>
        <button type="submit" name="submit_report" class="btn btn-primary no-loading">📤 Submit for Review</button>
        <a href="bolingbroke_activity.php" class="btn btn-secondary">Cancel</a>
    </form>
    
    <?php
    include __DIR__ . '/../assets/includes/footer.php';
    exit;
}

// View detail
if ($action === 'view' && $id > 0) {
    $result = $conn->query("SELECT b.*, u.ic_name as officer_name, u.badge_number, r.ic_name as reviewer_name, r.badge_number as reviewer_badge FROM bolingbroke_activities b JOIN users u ON b.user_id = u.id LEFT JOIN users r ON b.reviewed_by = r.id WHERE b.id = $id");
    $activity = $result->fetch_assoc();
    if (!$activity) die('Activity not found');
    
    // Only Command rank (Sargeant/Level 5+) can review
    $can_review = (hasRank(5) && hasDivision(['HR', 'PSB', 'ADMINISTRATIF'])) || hasRank(7);
    
    $page_title = 'Bolingbroke Activity Details';
    include __DIR__ . '/../assets/includes/header.php';
    ?>
    
    <div class="page-header">
        <h1>📋 Bolingbroke Activity #<?= $activity['id'] ?></h1>
        <div>
            <a href="bolingbroke_activity.php" class="btn btn-secondary">← Back</a>
            <?php if ($activity['user_id'] == $_SESSION['user_id'] && ($activity['status'] === 'draft' || ($activity['locked'] ?? 1) == 0)): ?>
                <a href="?action=edit&id=<?= $id ?>" class="btn">Edit</a>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="doc-form" style="max-width: 900px;">
        <div class="form-section">
            <h2>Activity Information</h2>
            <div class="detail-grid">
                <div class="detail-item">
                    <label>Status</label>
                    <span class="badge badge-<?= $activity['status'] ?>"><?= ucfirst($activity['status']) ?></span>
                </div>
                <div class="detail-item">
                    <label>Submitted By</label>
                    <strong><?= clean($activity['officer_name']) ?></strong><br>
                    <small>Badge #<?= clean($activity['badge_number']) ?></small>
                </div>
                <div class="detail-item">
                    <label>Submitted On</label>
                    <?= formatDate($activity['created_at']) ?>
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h2>Activity Details</h2>
            
            <div class="detail-item">
                <label>Shift Leader</label>
                <strong><?= clean($activity['shift_leader']) ?></strong>
            </div>
            
            <div class="detail-item">
                <label>Officer Involved</label>
                <div style="white-space: pre-wrap;"><?= clean($activity['officer_involved']) ?></div>
            </div>
            
            <div class="detail-item">
                <label>Activity Date/Time</label>
                <?= formatDate($activity['activity_datetime']) ?>
            </div>
            
            <div class="detail-item">
                <label>Debrief</label>
                <div style="white-space: pre-wrap;"><?= clean($activity['debrief']) ?></div>
            </div>
        </div>
        
        <?php if ($activity['reviewed_at']): ?>
            <div class="form-section">
                <h2>Review Information</h2>
                <div class="detail-grid">
                    <div class="detail-item">
                        <label>Reviewed By</label>
                        <strong><?= clean($activity['reviewer_name']) ?></strong><br>
                        <small>Badge #<?= clean($activity['reviewer_badge']) ?></small>
                    </div>
                    <div class="detail-item">
                        <label>Reviewed On</label>
                        <?= formatDate($activity['reviewed_at']) ?>
                    </div>
                </div>
                <?php if ($activity['review_notes']): ?>
                    <div class="detail-item">
                        <label>Review Notes</label>
                        <div style="white-space: pre-wrap;"><?= clean($activity['review_notes']) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($can_review && in_array($activity['status'], ['draft', 'submitted'])): ?>
            <div class="form-section">
                <h2>Review Actions</h2>
                <form method="POST" style="margin-bottom: 20px;">
                    <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                    <input type="hidden" name="action" value="approve">
                    <div class="form-group">
                        <label for="review_notes">Review Notes (Optional)</label>
                        <textarea name="review_notes" id="review_notes" rows="3"></textarea>
                    </div>
                    <button type="submit" class="btn no-loading" style="background: #27ae60;" onclick="return confirm('Approve this activity?');">✓ Approve</button>
                </form>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                    <input type="hidden" name="action" value="reject">
                    <div class="form-group">
                        <label for="reject_notes">Rejection Reason *</label>
                        <textarea name="review_notes" id="reject_notes" rows="3" required></textarea>
                    </div>
                    <button type="submit" class="btn no-loading" style="background: #e74c3c;" onclick="return confirm('Reject this activity?');">✗ Reject</button>
                </form>
            </div>
        <?php endif; ?>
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

// Only Command rank (Lieutenant/Level 7+) or Administrator can review all activities
$can_review = hasRank(7) || hasRank(15);
$where = $can_review ? '' : "WHERE b.user_id = {$_SESSION['user_id']}";

// Add search filter
if (!empty($search)) {
    $search_sql = "(b.shift_leader LIKE '%$search%' OR b.officer_involved LIKE '%$search%' OR b.debrief LIKE '%$search%' OR u.ic_name LIKE '%$search%' OR u.badge_number LIKE '%$search%')";
    $where = $where ? "$where AND $search_sql" : "WHERE $search_sql";
}

// Add date filter - filter by activity_datetime (actual event date)
if (!empty($from_date) && !empty($to_date)) {
    $date_sql = "DATE(b.activity_datetime) BETWEEN '$from_date' AND '$to_date'";
    $where = $where ? "$where AND $date_sql" : "WHERE $date_sql";
} elseif (!empty($from_date)) {
    $date_sql = "DATE(b.activity_datetime) >= '$from_date'";
    $where = $where ? "$where AND $date_sql" : "WHERE $date_sql";
} elseif (!empty($to_date)) {
    $date_sql = "DATE(b.activity_datetime) <= '$to_date'";
    $where = $where ? "$where AND $date_sql" : "WHERE $date_sql";
}

$result = $conn->query("SELECT COUNT(*) as total FROM bolingbroke_activities b JOIN users u ON b.user_id = u.id $where");
$total = $result->fetch_assoc()['total'];
$pagination = paginate($total, $per_page, $page);

$result = $conn->query("SELECT b.*, u.ic_name, u.badge_number FROM bolingbroke_activities b JOIN users u ON b.user_id = u.id $where ORDER BY b.created_at DESC LIMIT {$pagination['offset']}, $per_page");
$activities = result_fetch_all($result);

$page_title = 'Bolingbroke Activities';
include __DIR__ . '/../assets/includes/header.php';
?>

<div class="page-header">
    <h1>📋 Bolingbroke Activities</h1>
    <a href="bolingbroke_activity.php?action=new" class="btn btn-primary">+ New Activity</a>
</div>

<div class="search-bar" style="margin-bottom: 20px;">
    <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
        <input type="text" name="search" placeholder="🔍 Search by shift leader, officer, debrief..." 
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
            <a href="bolingbroke_activity.php" class="btn btn-secondary">Clear</a>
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
            <th>Officer</th>
            <th>Shift Leader</th>
            <th>Activity Date/Time</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($activities as $activity): ?>
            <tr>
                <td>
                    <?= clean($activity['ic_name']) ?><br>
                    <small>#<?= clean($activity['badge_number']) ?></small>
                </td>
                <td><?= clean($activity['shift_leader']) ?></td>
                <td><?= formatDate($activity['activity_datetime']) ?></td>
                <td><span class="badge badge-<?= $activity['status'] ?>"><?= ucfirst($activity['status']) ?></span></td>
                <td>
                    <?php if ($activity['user_id'] == $_SESSION['user_id'] && ($activity['status'] === 'draft' || ($activity['locked'] ?? 1) == 0)): ?>
                        <a href="?action=edit&id=<?= $activity['id'] ?>" class="btn btn-sm">Edit</a>
                    <?php endif; ?>
                    <a href="?action=view&id=<?= $activity['id'] ?>" class="btn btn-sm">View</a>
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
