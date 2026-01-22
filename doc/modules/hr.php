<?php
require_once __DIR__ . '/../core/error_handler.php';
require_once __DIR__ . '/../config/auth.php';

// Check access: Divisi HR, PSB, ADMINISTRATIF, atau Warden/Deputy Chief Warden (rank_id 13,14), atau Administrator (level 15)
if (!hasRank(15) && !hasDivision(['HR', 'PSB', 'ADMINISTRATIF']) && !hasRankId([13, 14])) {
    die('Access denied. HR, PSB, ADMINISTRATIF division, or Warden rank only.');
}

// Permission untuk approve forms: Sergeant+ dari divisi HR, PSB, ADMINISTRATIF
$can_approve_forms = (hasRank(5) && hasDivision(['HR', 'PSB', 'ADMINISTRATIF'])) || hasRank(7);

$action = $_GET['action'] ?? 'all_forms';

// Handle recruitment settings update (must be before any HTML output)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_recruitment_settings'])) {
    validateToken();
    $is_open = (int)$_POST['is_open'];
    $current_batch = (int)$_POST['current_batch'];
    
    try {
        $stmt = $conn->prepare("UPDATE recruitment_settings SET is_open=?, current_batch=?, updated_by=?, updated_at=NOW() WHERE id=1");
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param('iii', $is_open, $current_batch, $_SESSION['user_id']);
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        $stmt->close();
        
        $status_text = $is_open ? 'opened' : 'closed';
        logActivity('recruitment_settings', "Recruitment $status_text for Batch $current_batch");
        
        // Log success
        $log_message = sprintf(
            "[%s] INFO: Recruitment settings updated by user %d - Batch: %d, Status: %s\n",
            date('Y-m-d H:i:s'),
            $_SESSION['user_id'],
            $current_batch,
            strtoupper($status_text)
        );
        error_log($log_message, 3, __DIR__ . '/../logs/error_logs.txt');
        
        // Set success message in session
        $_SESSION['alert_success'] = "Recruitment settings updated: Batch $current_batch - " . ($is_open ? 'OPEN' : 'CLOSED');
        
    } catch (Exception $e) {
        // Log error
        $log_message = sprintf(
            "[%s] ERROR: Failed to update recruitment settings - User: %d, Batch: %d, Error: %s\n",
            date('Y-m-d H:i:s'),
            $_SESSION['user_id'],
            $current_batch,
            $e->getMessage()
        );
        error_log($log_message, 3, __DIR__ . '/../logs/error_logs.txt');
        $_SESSION['alert_error'] = "Failed to update recruitment settings. Please try again.";
    }
    
    header('Location: /doc/modules/hr.php?action=recruitment');
    exit;
}

// Handle recruitment application status update (must be before any HTML output)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_recruitment_status'])) {
    validateToken();
    $app_id = (int)$_POST['app_id'];
    $new_status = $_POST['recruitment_status'];
    $review_notes = sanitizeInput($_POST['review_notes'] ?? '');
    
    try {
        $stmt = $conn->prepare("UPDATE recruitment_applications SET status=?, reviewed_by=?, reviewed_at=NOW(), review_notes=? WHERE id=?");
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param('sisi', $new_status, $_SESSION['user_id'], $review_notes, $app_id);
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        $stmt->close();
        
        logActivity('recruitment_review', "Recruitment application #$app_id status changed to: $new_status");
        
        // Log success
        $log_message = sprintf(
            "[%s] INFO: Recruitment application #%d reviewed by user %d - Status: %s\n",
            date('Y-m-d H:i:s'),
            $app_id,
            $_SESSION['user_id'],
            $new_status
        );
        error_log($log_message, 3, __DIR__ . '/../logs/error_logs.txt');
        
    } catch (Exception $e) {
        // Log error
        $log_message = sprintf(
            "[%s] ERROR: Failed to update recruitment application #%d - User: %d, Error: %s\n",
            date('Y-m-d H:i:s'),
            $app_id,
            $_SESSION['user_id'],
            $e->getMessage()
        );
        error_log($log_message, 3, __DIR__ . '/../logs/error_logs.txt');
        $_SESSION['alert_error'] = "Failed to update application status. Please try again.";
    }
    
    header('Location: /doc/modules/hr.php?action=recruitment');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateToken();
    
    $user_id = (int)($_POST['user_id'] ?? 0);
    $new_status = $_POST['status'] ?? '';
    
    if ($user_id > 0 && in_array($new_status, ['active', 'inactive', 'suspended'])) {
        $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->bind_param('si', $new_status, $user_id);
        $stmt->execute();
        
        logActivity('hr_action', "Updated user ID $user_id status to $new_status");
        redirect('hr?action=user_status');
    }
}

$page_title = 'Human Resources';
include __DIR__ . '/../assets/includes/header.php';
?>

<div class="page-header">
    <h1>👥 Human Resources</h1>
    <a href="/doc/dashboard" class="btn btn-secondary">← Dashboard</a>
</div>

<div class="admin-tabs">
    <a href="?action=all_forms" class="tab <?= $action === 'all_forms' ? 'active' : '' ?>">📋 All Forms</a>
    <a href="?action=recruitment" class="tab <?= $action === 'recruitment' ? 'active' : '' ?>">👔 Recruitment</a>
    <a href="?action=user_status" class="tab <?= $action === 'user_status' ? 'active' : '' ?>">👥 User Status</a>
</div>

<?php
// Get pending approval counts
if ($can_approve_forms) {
    $result = $conn->query("SELECT COUNT(*) as c FROM escorting_reports WHERE status = 'submitted'");
    $pending_escorts = $result ? $result->fetch_assoc()['c'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as c FROM bolingbroke_activities WHERE status = 'submitted'");
    $pending_bolingbroke = $result ? $result->fetch_assoc()['c'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as c FROM parole_forms WHERE status = 'submitted'");
    $pending_paroles = $result ? $result->fetch_assoc()['c'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as c FROM court_security_reports WHERE status = 'submitted'");
    $pending_court = $result ? $result->fetch_assoc()['c'] : 0;
    
    $total_pending = $pending_escorts + $pending_bolingbroke + $pending_paroles + $pending_court;
    
    if ($total_pending > 0): ?>
        <div class="alert alert-warning" style="margin: 20px 0; padding: 15px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 4px;">
            <strong>⚠️ Pending Approvals:</strong>
            <?php if ($pending_escorts > 0): ?>
                <span><a href="/doc/forms/escorting_report.php" style="color: #856404; text-decoration: underline;"><?= $pending_escorts ?> Escorting Reports</a></span>
            <?php endif; ?>
            <?php if ($pending_bolingbroke > 0): ?>
                <span><a href="/doc/forms/bolingbroke_activity.php" style="color: #856404; text-decoration: underline;"><?= $pending_bolingbroke ?> Bolingbroke Activities</a></span>
            <?php endif; ?>
            <?php if ($pending_court > 0): ?>
                <span><a href="/doc/forms/court_security.php" style="color: #856404; text-decoration: underline;"><?= $pending_court ?> Court Security Reports</a></span>
            <?php endif; ?>
            <?php if ($pending_paroles > 0): ?>
                <span><a href="/doc/forms/parole_form.php" style="color: #856404; text-decoration: underline;"><?= $pending_paroles ?> Parole Forms</a></span>
            <?php endif; ?>
        </div>
    <?php endif;
}
?>

<?php if ($action === 'all_forms'): ?>
    <div class="page-header">
        <h2>📋 All Forms Review</h2>
        <p style="color: #666; font-size: 14px; margin-top: 5px;">View all forms (draft, submitted, approved, rejected) - HR Division</p>
    </div>
    
    <div class="search-bar" style="margin-bottom: 20px;">
        <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
            <input type="hidden" name="action" value="all_forms">
            <input type="text" name="search" placeholder="🔍 Search by officer name, IC escorting, shift leader, inmate name..." 
                   value="<?= clean($_GET['search'] ?? '') ?>" 
                   style="flex: 1; min-width: 300px; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
            <select name="status" style="padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                <option value="">All Status</option>
                <option value="draft" <?= ($_GET['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="submitted" <?= ($_GET['status'] ?? '') === 'submitted' ? 'selected' : '' ?>>Submitted</option>
                <option value="approved" <?= ($_GET['status'] ?? '') === 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="rejected" <?= ($_GET['status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
            </select>
            <input type="date" name="from_date" placeholder="From Date" 
                   value="<?= clean($_GET['from_date'] ?? '') ?>" 
                   style="padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
            <input type="date" name="to_date" placeholder="To Date" 
                   value="<?= clean($_GET['to_date'] ?? '') ?>" 
                   style="padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
            <button type="submit" class="btn btn-primary no-loading">Search</button>
            <?php if (!empty($_GET['search']) || !empty($_GET['status']) || !empty($_GET['from_date']) || !empty($_GET['to_date'])): ?>
                <a href="?action=all_forms" class="btn btn-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    
    <?php
    $search = sanitizeInput($_GET['search'] ?? '');
    $filter_status = sanitizeInput($_GET['status'] ?? '');
    $from_date = sanitizeInput($_GET['from_date'] ?? '');
    $to_date = sanitizeInput($_GET['to_date'] ?? '');
    $per_page = 10; // Items per page for each section
    $page_escort = max(1, (int)($_GET['page_escort'] ?? 1));
    $page_bb = max(1, (int)($_GET['page_bb'] ?? 1));
    $page_parole = max(1, (int)($_GET['page_parole'] ?? 1));
    $page_court = max(1, (int)($_GET['page_court'] ?? 1));
    
    $search_where = '';
    if (!empty($search)) {
        $search_where = "AND (u.ic_name LIKE '%$search%' OR u.badge_number LIKE '%$search%' OR r.display_name LIKE '%$search%')";
    }
    
    // Status filter - will be customized per table
    $status_where_escort = '';
    $status_where_bb = '';
    $status_where_parole = '';
    $status_where_court = '';
    if (!empty($filter_status)) {
        $status_where_escort = "AND er.status = '$filter_status'";
        $status_where_bb = "AND ba.status = '$filter_status'";
        $status_where_parole = "AND pf.status = '$filter_status'";
        $status_where_court = "AND csr.status = '$filter_status'";
    }
    
    // Date filter for Escorting Reports - use escort_time
    $date_where = '';
    if (!empty($from_date) && !empty($to_date)) {
        $date_where = "AND DATE(er.escort_time) BETWEEN '$from_date' AND '$to_date'";
    } elseif (!empty($from_date)) {
        $date_where = "AND DATE(er.escort_time) >= '$from_date'";
    } elseif (!empty($to_date)) {
        $date_where = "AND DATE(er.escort_time) <= '$to_date'";
    }
    
    // Get ALL escorting reports (not just pending)
    $escort_search = $search_where;
    if (!empty($search)) {
        $escort_search .= " OR er.ic_escorting LIKE '%$search%' OR er.officer_involved LIKE '%$search%' OR er.from_location LIKE '%$search%' OR er.to_location LIKE '%$search%'";
    }
    
    // Count total escorting reports
    $count_result = $conn->query("
        SELECT COUNT(*) as total
        FROM escorting_reports er
        JOIN users u ON er.user_id = u.id
        JOIN ranks r ON u.rank_id = r.id
        WHERE 1=1 $status_where_escort $escort_search $date_where
    ");
    $total_escorts = $count_result->fetch_assoc()['total'];
    $total_pages_escort = ceil($total_escorts / $per_page);
    $offset_escort = ($page_escort - 1) * $per_page;
    
    $result = $conn->query("
        SELECT er.*, u.ic_name, u.badge_number, r.display_name as rank
        FROM escorting_reports er
        JOIN users u ON er.user_id = u.id
        JOIN ranks r ON u.rank_id = r.id
        WHERE 1=1 $status_where_escort $escort_search $date_where
        ORDER BY er.created_at DESC
        LIMIT $per_page OFFSET $offset_escort
    ");
    $all_escorts = result_fetch_all($result);
    
    // Date filter for Bolingbroke Activities - use activity_datetime
    $date_where_bb = '';
    if (!empty($from_date) && !empty($to_date)) {
        $date_where_bb = "AND DATE(ba.activity_datetime) BETWEEN '$from_date' AND '$to_date'";
    } elseif (!empty($from_date)) {
        $date_where_bb = "AND DATE(ba.activity_datetime) >= '$from_date'";
    } elseif (!empty($to_date)) {
        $date_where_bb = "AND DATE(ba.activity_datetime) <= '$to_date'";
    }
    
    $bb_search = $search_where;
    if (!empty($search)) {
        $bb_search .= " OR ba.shift_leader LIKE '%$search%' OR ba.officer_involved LIKE '%$search%'";
    }
    
    // Count total bolingbroke activities
    $count_result = $conn->query("
        SELECT COUNT(*) as total
        FROM bolingbroke_activities ba
        JOIN users u ON ba.user_id = u.id
        JOIN ranks r ON u.rank_id = r.id
        WHERE 1=1 $status_where_bb $bb_search $date_where_bb
    ");
    $total_bb = $count_result->fetch_assoc()['total'];
    $total_pages_bb = ceil($total_bb / $per_page);
    $offset_bb = ($page_bb - 1) * $per_page;
    
    $result = $conn->query("
        SELECT ba.*, u.ic_name, u.badge_number, r.display_name as rank
        FROM bolingbroke_activities ba
        JOIN users u ON ba.user_id = u.id
        JOIN ranks r ON u.rank_id = r.id
        WHERE 1=1 $status_where_bb $bb_search $date_where_bb
        ORDER BY ba.created_at DESC
        LIMIT $per_page OFFSET $offset_bb
    ");
    $all_bb = result_fetch_all($result);
    
    // Date filter for Parole Forms - use sentence_start
    $date_where_pf = '';
    if (!empty($from_date) && !empty($to_date)) {
        $date_where_pf = "AND DATE(pf.sentence_start) BETWEEN '$from_date' AND '$to_date'";
    } elseif (!empty($from_date)) {
        $date_where_pf = "AND DATE(pf.sentence_start) >= '$from_date'";
    } elseif (!empty($to_date)) {
        $date_where_pf = "AND DATE(pf.sentence_start) <= '$to_date'";
    }
    
    $parole_search = $search_where;
    if (!empty($search)) {
        $parole_search .= " OR pf.inmate_name LIKE '%$search%' OR pf.charge LIKE '%$search%' OR pf.officer_leader LIKE '%$search%'";
    }
    
    // Count total parole forms
    $count_result = $conn->query("
        SELECT COUNT(*) as total
        FROM parole_forms pf
        JOIN users u ON pf.user_id = u.id
        JOIN ranks r ON u.rank_id = r.id
        WHERE 1=1 $status_where_parole $parole_search $date_where_pf
    ");
    $total_parole = $count_result->fetch_assoc()['total'];
    $total_pages_parole = ceil($total_parole / $per_page);
    $offset_parole = ($page_parole - 1) * $per_page;
    
    $result = $conn->query("
        SELECT pf.*, u.ic_name, u.badge_number, r.display_name as rank
        FROM parole_forms pf
        JOIN users u ON pf.user_id = u.id
        JOIN ranks r ON u.rank_id = r.id
        WHERE 1=1 $status_where_parole $parole_search $date_where_pf
        ORDER BY pf.created_at DESC
        LIMIT $per_page OFFSET $offset_parole
    ");
    $all_parole = result_fetch_all($result);
    
    // Date filter for Court Security Reports - use date_time
    $date_where_court = '';
    if (!empty($from_date) && !empty($to_date)) {
        $date_where_court = "AND DATE(csr.date_time) BETWEEN '$from_date' AND '$to_date'";
    } elseif (!empty($from_date)) {
        $date_where_court = "AND DATE(csr.date_time) >= '$from_date'";
    } elseif (!empty($to_date)) {
        $date_where_court = "AND DATE(csr.date_time) <= '$to_date'";
    }
    
    // Get ALL court security reports
    $court_search = $search_where;
    if (!empty($search)) {
        $court_search .= " OR csr.ic_commander LIKE '%$search%' OR csr.officer_involved LIKE '%$search%' OR csr.debrief_report LIKE '%$search%'";
    }
    
    // Count total court security reports
    $count_result = $conn->query("
        SELECT COUNT(*) as total
        FROM court_security_reports csr
        JOIN users u ON csr.user_id = u.id
        JOIN ranks r ON u.rank_id = r.id
        WHERE 1=1 $status_where_court $court_search $date_where_court
    ");
    $total_court = $count_result->fetch_assoc()['total'];
    $total_pages_court = ceil($total_court / $per_page);
    $offset_court = ($page_court - 1) * $per_page;
    
    $result = $conn->query("
        SELECT csr.*, u.ic_name, u.badge_number, r.display_name as rank
        FROM court_security_reports csr
        JOIN users u ON csr.user_id = u.id
        JOIN ranks r ON u.rank_id = r.id
        WHERE 1=1 $status_where_court $court_search $date_where_court
        ORDER BY csr.created_at DESC
        LIMIT $per_page OFFSET $offset_court
    ");
    $all_court = result_fetch_all($result);
    
    if (!empty($search) || !empty($filter_status) || !empty($from_date) || !empty($to_date)):
        $total_results = $total_escorts + $total_bb + $total_parole + $total_court;
    ?>
        <p style="margin-bottom: 20px; color: #666;">
            Found <strong><?= $total_results ?></strong> result(s) total (Escorting: <?= $total_escorts ?>, Bolingbroke: <?= $total_bb ?>, Parole: <?= $total_parole ?>, Court Security: <?= $total_court ?>)
            <?php if (!empty($search)): ?> for "<?= clean($search) ?>"<?php endif; ?>
            <?php if (!empty($filter_status)): ?> with status <strong><?= ucfirst($filter_status) ?></strong><?php endif; ?>
            <?php if (!empty($from_date) || !empty($to_date)): ?>
                📅 <?= !empty($from_date) ? date('M d, Y', strtotime($from_date)) : 'Start' ?> → <?= !empty($to_date) ? date('M d, Y', strtotime($to_date)) : 'End' ?>
            <?php endif; ?>
        </p>
    <?php endif; ?>
    
    <div class="form-section">
        <h3>🚓 Escorting Reports (<?= $total_escorts ?> total - Page <?= $page_escort ?> of <?= $total_pages_escort ?>)</h3>
        <?php if (empty($all_escorts)): ?>
            <p>No escorting reports found.</p>
        <?php else: ?>
            <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Submitted By</th>
                        <th>IC Escorting</th>
                        <th>Route</th>
                        <th>Escort Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_escorts as $report): ?>
                        <tr>
                            <td>#<?= $report['id'] ?></td>
                            <td>
                                <strong><?= clean($report['ic_name']) ?></strong><br>
                                <small><?= clean($report['badge_number']) ?> - <?= clean($report['rank']) ?></small>
                            </td>
                            <td><?= clean($report['ic_escorting']) ?></td>
                            <td><?= clean($report['from_location']) ?> → <?= clean($report['to_location']) ?></td>
                            <td><?= formatDate($report['escort_time']) ?></td>
                            <td><span class="badge badge-<?= $report['status'] ?>"><?= ucfirst($report['status']) ?></span></td>
                            <td>
                                <a href="/doc/forms/escorting_report.php?action=view&id=<?= $report['id'] ?>" class="btn btn-sm">View</a>
                                <?php if ($can_approve_forms && $report['status'] === 'submitted'): ?>
                                    <a href="/doc/forms/escorting_report.php?action=view&id=<?= $report['id'] ?>" class="btn btn-sm btn-success">Approve/Reject</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            
            <?php if ($total_pages_escort > 1): ?>
                <div style="margin-top: 15px; text-align: center;">
                    <?php 
                    $params = http_build_query(array_filter([
                        'action' => 'all_forms',
                        'search' => $_GET['search'] ?? '',
                        'status' => $_GET['status'] ?? '',
                        'from_date' => $_GET['from_date'] ?? '',
                        'to_date' => $_GET['to_date'] ?? '',
                        'page_bb' => $_GET['page_bb'] ?? '',
                        'page_parole' => $_GET['page_parole'] ?? ''
                    ]));
                    ?>
                    <?php if ($page_escort > 1): ?>
                        <a href="?<?= $params ?>&page_escort=<?= $page_escort - 1 ?>" class="btn btn-sm">← Previous</a>
                    <?php endif; ?>
                    <span style="margin: 0 10px;">Page <?= $page_escort ?> of <?= $total_pages_escort ?></span>
                    <?php if ($page_escort < $total_pages_escort): ?>
                        <a href="?<?= $params ?>&page_escort=<?= $page_escort + 1 ?>" class="btn btn-sm">Next →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <div class="form-section">
        <h3>🏢 Bolingbroke Activities (<?= $total_bb ?> total - Page <?= $page_bb ?> of <?= $total_pages_bb ?>)</h3>
        <?php if (empty($all_bb)): ?>
            <p>No bolingbroke activities found.</p>
        <?php else: ?>
            <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Submitted By</th>
                        <th>Shift Leader</th>
                        <th>Activity Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_bb as $activity): ?>
                        <tr>
                            <td>#<?= $activity['id'] ?></td>
                            <td>
                                <strong><?= clean($activity['ic_name']) ?></strong><br>
                                <small><?= clean($activity['badge_number']) ?> - <?= clean($activity['rank']) ?></small>
                            </td>
                            <td><?= clean($activity['shift_leader']) ?></td>
                            <td><?= formatDate($activity['activity_datetime']) ?></td>
                            <td><span class="badge badge-<?= $activity['status'] ?>"><?= ucfirst($activity['status']) ?></span></td>
                            <td>
                                <a href="/doc/forms/bolingbroke_activity.php?action=view&id=<?= $activity['id'] ?>" class="btn btn-sm">View</a>
                                <?php if ($can_approve_forms && $activity['status'] === 'submitted'): ?>
                                    <a href="/doc/forms/bolingbroke_activity.php?action=view&id=<?= $activity['id'] ?>" class="btn btn-sm btn-success">Approve/Reject</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            
            <?php if ($total_pages_bb > 1): ?>
                <div style="margin-top: 15px; text-align: center;">
                    <?php 
                    $params = http_build_query(array_filter([
                        'action' => 'all_forms',
                        'search' => $_GET['search'] ?? '',
                        'status' => $_GET['status'] ?? '',
                        'from_date' => $_GET['from_date'] ?? '',
                        'to_date' => $_GET['to_date'] ?? '',
                        'page_escort' => $_GET['page_escort'] ?? '',
                        'page_parole' => $_GET['page_parole'] ?? ''
                    ]));
                    ?>
                    <?php if ($page_bb > 1): ?>
                        <a href="?<?= $params ?>&page_bb=<?= $page_bb - 1 ?>" class="btn btn-sm">← Previous</a>
                    <?php endif; ?>
                    <span style="margin: 0 10px;">Page <?= $page_bb ?> of <?= $total_pages_bb ?></span>
                    <?php if ($page_bb < $total_pages_bb): ?>
                        <a href="?<?= $params ?>&page_bb=<?= $page_bb + 1 ?>" class="btn btn-sm">Next →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <div class="form-section">
        <h3>⚖️ Parole Forms (<?= $total_parole ?> total - Page <?= $page_parole ?> of <?= $total_pages_parole ?>)</h3>
        <?php if (empty($all_parole)): ?>
            <p>No parole forms found.</p>
        <?php else: ?>
            <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Submitted By</th>
                        <th>Inmate Name</th>
                        <th>Charge</th>
                        <th>End of Parole</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_parole as $parole): ?>
                        <tr>
                            <td>#<?= $parole['id'] ?></td>
                            <td>
                                <strong><?= clean($parole['ic_name']) ?></strong><br>
                                <small><?= clean($parole['badge_number']) ?> - <?= clean($parole['rank']) ?></small>
                            </td>
                            <td><?= clean($parole['inmate_name']) ?></td>
                            <td><?= clean($parole['charge']) ?></td>
                            <td><?= date('M d, Y', strtotime($parole['end_of_parole'])) ?></td>
                            <td><span class="badge badge-<?= $parole['status'] ?>"><?= ucfirst($parole['status']) ?></span></td>
                            <td>
                                <a href="/doc/forms/parole_form.php?action=view&id=<?= $parole['id'] ?>" class="btn btn-sm">View</a>
                                <?php if ($can_approve_forms && $parole['status'] === 'submitted'): ?>
                                    <a href="/doc/forms/parole_form.php?action=view&id=<?= $parole['id'] ?>" class="btn btn-sm btn-success">Approve/Reject</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            
            <?php if ($total_pages_parole > 1): ?>
                <div style="margin-top: 15px; text-align: center;">
                    <?php 
                    $params = http_build_query(array_filter([
                        'action' => 'all_forms',
                        'search' => $_GET['search'] ?? '',
                        'status' => $_GET['status'] ?? '',
                        'from_date' => $_GET['from_date'] ?? '',
                        'to_date' => $_GET['to_date'] ?? '',
                        'page_escort' => $_GET['page_escort'] ?? '',
                        'page_bb' => $_GET['page_bb'] ?? '',
                        'page_court' => $_GET['page_court'] ?? ''
                    ]));
                    ?>
                    <?php if ($page_parole > 1): ?>
                        <a href="?<?= $params ?>&page_parole=<?= $page_parole - 1 ?>" class="btn btn-sm">← Previous</a>
                    <?php endif; ?>
                    <span style="margin: 0 10px;">Page <?= $page_parole ?> of <?= $total_pages_parole ?></span>
                    <?php if ($page_parole < $total_pages_parole): ?>
                        <a href="?<?= $params ?>&page_parole=<?= $page_parole + 1 ?>" class="btn btn-sm">Next →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <div class="form-section">
        <h3>🏛️ Court Security Reports (<?= $total_court ?> total - Page <?= $page_court ?> of <?= $total_pages_court ?>)</h3>
        <?php if (empty($all_court)): ?>
            <p>No court security reports found.</p>
        <?php else: ?>
            <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Submitted By</th>
                        <th>IC Commander</th>
                        <th>Officer Involved</th>
                        <th>Operation Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_court as $court): ?>
                        <tr>
                            <td>#<?= $court['id'] ?></td>
                            <td>
                                <strong><?= clean($court['ic_name']) ?></strong><br>
                                <small><?= clean($court['badge_number']) ?> - <?= clean($court['rank']) ?></small>
                            </td>
                            <td><?= clean($court['ic_commander'] ?: 'N/A') ?></td>
                            <td><?= clean($court['officer_involved'] ?: 'N/A') ?></td>
                            <td><?= date('M d, Y H:i', strtotime($court['date_time'])) ?></td>
                            <td><span class="badge badge-<?= $court['status'] ?>"><?= ucfirst($court['status']) ?></span></td>
                            <td>
                                <a href="/doc/forms/court_security.php?action=view&id=<?= $court['id'] ?>" class="btn btn-sm">View</a>
                                <?php if ($can_approve_forms && $court['status'] === 'submitted'): ?>
                                    <a href="/doc/forms/court_security.php?action=view&id=<?= $court['id'] ?>" class="btn btn-sm btn-success">Approve/Reject</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            
            <?php if ($total_pages_court > 1): ?>
                <div style="margin-top: 15px; text-align: center;">
                    <?php 
                    $params = http_build_query(array_filter([
                        'action' => 'all_forms',
                        'search' => $_GET['search'] ?? '',
                        'status' => $_GET['status'] ?? '',
                        'from_date' => $_GET['from_date'] ?? '',
                        'to_date' => $_GET['to_date'] ?? '',
                        'page_escort' => $_GET['page_escort'] ?? '',
                        'page_bb' => $_GET['page_bb'] ?? '',
                        'page_parole' => $_GET['page_parole'] ?? ''
                    ]));
                    ?>
                    <?php if ($page_court > 1): ?>
                        <a href="?<?= $params ?>&page_court=<?= $page_court - 1 ?>" class="btn btn-sm">← Previous</a>
                    <?php endif; ?>
                    <span style="margin: 0 10px;">Page <?= $page_court ?> of <?= $total_pages_court ?></span>
                    <?php if ($page_court < $total_pages_court): ?>
                        <a href="?<?= $params ?>&page_court=<?= $page_court + 1 ?>" class="btn btn-sm">Next →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

<?php elseif ($action === 'user_status'): ?>
    <div class="page-header">
        <h2> User Status Management</h2>
    </div>
    
    <?php
    $result = $conn->query("
        SELECT u.*, r.display_name as rank_name, r.level as rank_level, d.code as division_code
        FROM users u
        JOIN ranks r ON u.rank_id = r.id
        LEFT JOIN divisions d ON u.division_id = d.id
        WHERE u.status != 'pending'
        ORDER BY u.status, u.ic_name
    ");
    $users = result_fetch_all($result);
    ?>
    
    <div class="table-container">
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>IC Name</th>
                <th>Badge</th>
                <th>Rank</th>
                <th>Division</th>
                <th>Current Status</th>
                <th>Last Login</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= $user['id'] ?></td>
                    <td><strong><?= clean($user['ic_name']) ?></strong></td>
                    <td><?= clean($user['badge_number']) ?></td>
                    <td>
                        <span class="rank-badge" style="background: <?= getRankColor($user['rank_level']) ?>">
                            <?= clean($user['rank_name']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge badge-secondary">
                            <?= clean($user['division_code'] ?? 'OPS') ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge badge-<?= $user['status'] ?>">
                            <?= ucfirst($user['status']) ?>
                        </span>
                    </td>
                    <td><?= $user['last_login'] ? timeAgo($user['last_login']) : 'Never' ?></td>
                    <td>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                            <select name="status" onchange="this.form.submit()" style="padding: 5px;">
                                <option value="">Change Status...</option>
                                <option value="active" <?= $user['status'] === 'active' ? 'disabled' : '' ?>>Active</option>
                                <option value="inactive" <?= $user['status'] === 'inactive' ? 'disabled' : '' ?>>Inactive</option>
                                <option value="suspended" <?= $user['status'] === 'suspended' ? 'disabled' : '' ?>>Suspended</option>
                            </select>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>

<?php elseif ($action === 'recruitment'): ?>
    <div class="page-header">
        <h2>👔 Recruitment Application</h2>
        <a href="/doc/recruitment/index.php" class="btn btn-primary" target="_blank">Open Application Form</a>
    </div>
    
    <?php
    // Get recruitment settings
    $settings_result = $conn->query("SELECT * FROM recruitment_settings WHERE id=1");
    if (!$settings_result) {
        die('Database error: ' . $conn->error);
    }
    
    $recruitment_settings = $settings_result->fetch_assoc();
    if (!$recruitment_settings) {
        // Create default settings if not exists
        $conn->query("INSERT INTO recruitment_settings (is_open, current_batch) VALUES (1, 5)");
        // Re-query to get the inserted data
        $settings_result = $conn->query("SELECT * FROM recruitment_settings WHERE id=1");
        $recruitment_settings = $settings_result->fetch_assoc();
    }
    
    // Filters
    $status_filter = sanitizeInput($_GET['status'] ?? '');
    $search = sanitizeInput($_GET['search'] ?? '');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per_page = 15;
    
    $where = "WHERE 1=1";
    if ($status_filter) {
        $where .= " AND status = '$status_filter'";
    }
    if ($search) {
        $where .= " AND (first_name LIKE '%$search%' OR last_name LIKE '%$search%' OR discord_username LIKE '%$search%' OR real_name LIKE '%$search%')";
    }
    
    // Get total count
    $count_result = $conn->query("SELECT COUNT(*) as total FROM recruitment_applications $where");
    $total = $count_result->fetch_assoc()['total'];
    $total_pages = ceil($total / $per_page);
    $offset = ($page - 1) * $per_page;
    
    // Get applications
    $result = $conn->query("
        SELECT ra.*, u.ic_name as reviewer_name
        FROM recruitment_applications ra
        LEFT JOIN users u ON ra.reviewed_by = u.id
        $where
        ORDER BY ra.created_at DESC
        LIMIT $per_page OFFSET $offset
    ");
    $applications = result_fetch_all($result);
    
    // Get statistics
    $stats = [
        'pending' => $conn->query("SELECT COUNT(*) as c FROM recruitment_applications WHERE status='pending'")->fetch_assoc()['c'],
        'reviewing' => $conn->query("SELECT COUNT(*) as c FROM recruitment_applications WHERE status='reviewing'")->fetch_assoc()['c'],
        'interview' => $conn->query("SELECT COUNT(*) as c FROM recruitment_applications WHERE status='interview'")->fetch_assoc()['c'],
        'accepted' => $conn->query("SELECT COUNT(*) as c FROM recruitment_applications WHERE status='accepted'")->fetch_assoc()['c'],
        'rejected' => $conn->query("SELECT COUNT(*) as c FROM recruitment_applications WHERE status='rejected'")->fetch_assoc()['c'],
    ];
    ?>
    
    <!-- Success Alert -->
    <?php if (isset($_SESSION['alert_success'])): ?>
        <div class="alert alert-success" style="margin-bottom: 20px;">
            <i class="fas fa-check-circle"></i> <?= $_SESSION['alert_success'] ?>
        </div>
        <?php unset($_SESSION['alert_success']); ?>
    <?php endif; ?>
    
    <!-- Recruitment Settings -->
    <div class="form-section" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 25px; margin-bottom: 30px; border-radius: 8px;">
        <h3 style="margin: 0 0 20px 0; color: white;">⚙️ Recruitment Settings</h3>
        <form method="POST" style="display: grid; grid-template-columns: auto auto auto 150px; gap: 15px; align-items: end;">
            <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
            <input type="hidden" name="update_recruitment_settings" value="1">
            
            <div>
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Status</label>
                <select name="is_open" class="form-control" style="padding: 10px; border-radius: 4px;">
                    <option value="1" <?= $recruitment_settings['is_open'] ? 'selected' : '' ?>>🟢 Open</option>
                    <option value="0" <?= !$recruitment_settings['is_open'] ? 'selected' : '' ?>>🔴 Closed</option>
                </select>
            </div>
            
            <div>
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Current Batch</label>
                <input type="number" name="current_batch" value="<?= $recruitment_settings['current_batch'] ?>" 
                       min="1" max="100" class="form-control" style="padding: 10px; border-radius: 4px;" required>
            </div>
            
            <div style="padding-top: 25px; color: white;">
                Current: <strong>Batch <?= $recruitment_settings['current_batch'] ?></strong>
                <span style="margin-left: 10px; padding: 5px 10px; background: <?= $recruitment_settings['is_open'] ? '#10b981' : '#ef4444' ?>; border-radius: 20px; font-size: 0.85em;">
                    <?= $recruitment_settings['is_open'] ? 'OPEN' : 'CLOSED' ?>
                </span>
            </div>
            
            <button type="submit" class="btn no-loading" style="background: white; color: #667eea; font-weight: bold;">
                Update Settings
            </button>
        </form>
    </div>
    
    <!-- Statistics -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 30px;">
        <div style="background: #3b82f6; color: white; padding: 20px; border-radius: 8px; text-align: center;">
            <div style="font-size: 2em; font-weight: bold;"><?= $stats['pending'] ?></div>
            <div>Pending</div>
        </div>
        <div style="background: #f59e0b; color: white; padding: 20px; border-radius: 8px; text-align: center;">
            <div style="font-size: 2em; font-weight: bold;"><?= $stats['reviewing'] ?></div>
            <div>Reviewing</div>
        </div>
        <div style="background: #8b5cf6; color: white; padding: 20px; border-radius: 8px; text-align: center;">
            <div style="font-size: 2em; font-weight: bold;"><?= $stats['interview'] ?></div>
            <div>Interview</div>
        </div>
        <div style="background: #10b981; color: white; padding: 20px; border-radius: 8px; text-align: center;">
            <div style="font-size: 2em; font-weight: bold;"><?= $stats['accepted'] ?></div>
            <div>Accepted</div>
        </div>
        <div style="background: #ef4444; color: white; padding: 20px; border-radius: 8px; text-align: center;">
            <div style="font-size: 2em; font-weight: bold;"><?= $stats['rejected'] ?></div>
            <div>Rejected</div>
        </div>
    </div>
    
    <!-- Search & Filter -->
    <div class="search-bar" style="margin-bottom: 20px;">
        <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
            <input type="hidden" name="action" value="recruitment">
            <input type="text" name="search" placeholder="Search by name or Discord..." 
                   value="<?= clean($search) ?>" style="flex: 1; min-width: 200px;">
            <select name="status" style="padding: 8px; border: 1px solid var(--border); border-radius: 4px;">
                <option value="">All Status</option>
                <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="reviewing" <?= $status_filter === 'reviewing' ? 'selected' : '' ?>>Reviewing</option>
                <option value="interview" <?= $status_filter === 'interview' ? 'selected' : '' ?>>Interview</option>
                <option value="accepted" <?= $status_filter === 'accepted' ? 'selected' : '' ?>>Accepted</option>
                <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
            </select>
            <button type="submit" class="btn btn-primary no-loading">Search</button>
            <?php if ($search || $status_filter): ?>
                <a href="?action=recruitment" class="btn btn-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    
    <!-- Applications List -->
    <?php if (empty($applications)): ?>
        <div style="text-align: center; padding: 40px; color: #666;">
            <i class="fas fa-inbox" style="font-size: 3em; margin-bottom: 20px; opacity: 0.3;"></i>
            <p>No recruitment applications found.</p>
        </div>
    <?php else: ?>
        <?php foreach ($applications as $app): ?>
            <div class="form-section" style="margin-bottom: 20px; border-left: 4px solid <?= 
                $app['status'] === 'pending' ? '#3b82f6' : 
                ($app['status'] === 'reviewing' ? '#f59e0b' : 
                ($app['status'] === 'interview' ? '#8b5cf6' : 
                ($app['status'] === 'accepted' ? '#10b981' : '#ef4444'))) ?>;">
                
                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                    <div>
                        <h3 style="margin: 0 0 5px 0; color: var(--primary);">
                            <?= clean($app['first_name']) ?> <?= clean($app['middle_name']) ?> <?= clean($app['last_name']) ?>
                        </h3>
                        <span class="badge badge-<?= $app['status'] ?>"><?= ucfirst($app['status']) ?></span>
                        <span style="margin-left: 10px; color: #666;">Batch <?= $app['batch_number'] ?></span>
                        <span style="margin-left: 10px; color: #666;">Applied: <?= formatDate($app['created_at']) ?></span>
                    </div>
                    <button onclick="toggleDetails('app-<?= $app['id'] ?>', this)" class="btn btn-sm">
                        <i class="fas fa-chevron-down"></i> Details
                    </button>
                </div>
                
                <!-- Quick Info -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin-bottom: 15px;">
                    <div><strong>Discord:</strong> <?= clean($app['discord_username']) ?></div>
                    <div><strong>Real Name:</strong> <?= clean($app['real_name']) ?></div>
                    <div><strong>Phone:</strong> <?= clean($app['phone_number']) ?></div>
                    <div><strong>Working Hours:</strong> <?= clean($app['working_hours']) ?></div>
                </div>
                
                <!-- Detailed Information (Collapsible) -->
                <div id="app-<?= $app['id'] ?>" style="display: none; margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border);">
                    
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                        <div>
                            <h4 style="color: var(--primary); margin-bottom: 10px;">Personal Information</h4>
                            <p><strong>Date of Birth:</strong> <?= clean($app['date_of_birth']) ?></p>
                            <p><strong>Place of Birth:</strong> <?= clean($app['place_of_birth']) ?></p>
                            <p><strong>Gender:</strong> <?= clean($app['gender']) ?></p>
                            <p><strong>Email:</strong> <?= clean($app['email'] ?: 'N/A') ?></p>
                            <p><strong>Address:</strong> <?= clean($app['address'] ?: 'N/A') ?></p>
                        </div>
                        
                        <div>
                            <h4 style="color: var(--primary); margin-bottom: 10px;">Legal Information</h4>
                            <p><strong>Good Conduct:</strong> <?= clean($app['good_conduct']) ?></p>
                            <p><strong>Arrested Before:</strong> <?= clean($app['arrested_before']) ?></p>
                            <?php if ($app['arrest_explanation']): ?>
                                <p><strong>Arrest Details:</strong> <?= nl2br(clean($app['arrest_explanation'])) ?></p>
                            <?php endif; ?>
                            <p><strong>Criminal Relationship:</strong> <?= clean($app['criminal_relationship']) ?></p>
                            <?php if ($app['criminal_relationship_details']): ?>
                                <p><strong>Details:</strong> <?= nl2br(clean($app['criminal_relationship_details'])) ?></p>
                            <?php endif; ?>
                            <p><strong>Marital Status:</strong> <?= clean($app['marital_status']) ?></p>
                            <p><strong>Ready for Academy:</strong> <?= clean($app['ready_for_academy']) ?></p>
                        </div>
                    </div>
                    
                    <div style="margin-top: 20px;">
                        <h4 style="color: var(--primary); margin-bottom: 10px;">Personal Questions</h4>
                        <div style="margin-bottom: 15px;">
                            <strong>What do you know about DOC?</strong>
                            <p style="margin: 5px 0; padding: 10px; background: var(--light); border-radius: 4px;">
                                <?= nl2br(clean($app['know_about_doc'])) ?>
                            </p>
                        </div>
                        <div style="margin-bottom: 15px;">
                            <strong>Why do you want to join DOC?</strong>
                            <p style="margin: 5px 0; padding: 10px; background: var(--light); border-radius: 4px;">
                                <?= nl2br(clean($app['why_join_doc'])) ?>
                            </p>
                        </div>
                        <div style="margin-bottom: 15px;">
                            <strong>What makes you confident?</strong>
                            <p style="margin: 5px 0; padding: 10px; background: var(--light); border-radius: 4px;">
                                <?= nl2br(clean($app['confidence_reason'])) ?>
                            </p>
                        </div>
                        <div style="margin-bottom: 15px;">
                            <strong>How to prevent recidivism?</strong>
                            <p style="margin: 5px 0; padding: 10px; background: var(--light); border-radius: 4px;">
                                <?= nl2br(clean($app['prevent_recidivism'])) ?>
                            </p>
                        </div>
                        <?php if ($app['additional_qualifications']): ?>
                            <div style="margin-bottom: 15px;">
                                <strong>Additional Qualifications:</strong>
                                <p style="margin: 5px 0; padding: 10px; background: var(--light); border-radius: 4px;">
                                    <?= nl2br(clean($app['additional_qualifications'])) ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div style="margin-top: 20px;">
                        <h4 style="color: var(--primary); margin-bottom: 10px;">Out of Character Information</h4>
                        <p><strong>OOC Activity:</strong> <?= nl2br(clean($app['ooc_activity'] ?: 'None')) ?></p>
                        <p><strong>Other City Responsibility:</strong> <?= nl2br(clean($app['other_city_responsibility'] ?: 'None')) ?></p>
                    </div>
                    
                    <?php if ($app['review_notes']): ?>
                        <div style="margin-top: 20px; padding: 15px; background: var(--light); border-left: 4px solid #3b82f6; border-radius: 4px;">
                            <strong>Review Notes:</strong>
                            <p style="margin: 5px 0 0 0;"><?= nl2br(clean($app['review_notes'])) ?></p>
                            <?php if ($app['reviewer_name']): ?>
                                <small style="color: #666;">
                                    Reviewed by: <?= clean($app['reviewer_name']) ?> on <?= formatDate($app['reviewed_at']) ?>
                                </small>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Update Status Form -->
                    <form method="POST" style="margin-top: 20px; padding: 20px; background: var(--light); border-radius: 8px;">
                        <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                        <input type="hidden" name="update_recruitment_status" value="1">
                        <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                        
                        <div style="display: grid; grid-template-columns: 200px 1fr 150px; gap: 10px; align-items: end;">
                            <div>
                                <label><strong>Update Status:</strong></label>
                                <select name="recruitment_status" class="form-control" required>
                                    <option value="pending" <?= $app['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="reviewing" <?= $app['status'] === 'reviewing' ? 'selected' : '' ?>>Reviewing</option>
                                    <option value="interview" <?= $app['status'] === 'interview' ? 'selected' : '' ?>>Interview</option>
                                    <option value="accepted" <?= $app['status'] === 'accepted' ? 'selected' : '' ?>>Accepted</option>
                                    <option value="rejected" <?= $app['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                </select>
                            </div>
                            <div>
                                <label><strong>Review Notes:</strong></label>
                                <textarea name="review_notes" class="form-control" rows="2" placeholder="Add notes about this review..."><?= clean($app['review_notes'] ?? '') ?></textarea>
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary no-loading" style="width: 100%;">Update</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div style="text-align: center; margin-top: 30px;">
                <?php 
                $params = http_build_query(array_filter(['action' => 'recruitment', 'search' => $search, 'status' => $status_filter]));
                ?>
                <?php if ($page > 1): ?>
                    <a href="?<?= $params ?>&page=<?= $page - 1 ?>" class="btn btn-sm">← Previous</a>
                <?php endif; ?>
                <span style="margin: 0 15px;">Page <?= $page ?> of <?= $total_pages ?> (Total: <?= $total ?>)</span>
                <?php if ($page < $total_pages): ?>
                    <a href="?<?= $params ?>&page=<?= $page + 1 ?>" class="btn btn-sm">Next →</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
    
    <script>
    function toggleDetails(id, button) {
        const element = document.getElementById(id);
        const icon = button.querySelector('i');
        
        if (element.style.display === 'none' || element.style.display === '') {
            element.style.display = 'block';
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
        } else {
            element.style.display = 'none';
            icon.classList.remove('fa-chevron-up');
            icon.classList.add('fa-chevron-down');
        }
    }
    </script>

<?php endif; ?>

<?php include __DIR__ . '/../assets/includes/footer.php'; ?>
