<?php
require_once __DIR__ . '/../core/error_handler.php';
require_once __DIR__ . '/../config/auth.php';

// Check access: High Command (rank 9+) or Administrator (level 15)
if (!hasRank(9) && !hasRank(15)) {
    die('Access denied. High Command or Administrator only.');
}

$action = $_GET['action'] ?? 'list';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateToken();
    
    if (isset($_POST['add_news'])) {
        try {
            $title = sanitizeInput($_POST['title']);
            $content = sanitizeInput($_POST['content']);
            $news_date = sanitizeInput($_POST['news_date']);
            $link_url = sanitizeInput($_POST['link_url']);
            $link_text = sanitizeInput($_POST['link_text']);
            $is_active = (int)$_POST['is_active'];
            $display_order = (int)$_POST['display_order'];
            
            $stmt = $conn->prepare("INSERT INTO news_updates (title, content, news_date, link_url, link_text, is_active, display_order, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            
            $stmt->bind_param('sssssiii', $title, $content, $news_date, $link_url, $link_text, $is_active, $display_order, $_SESSION['user_id']);
            
            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            $stmt->close();
            
            logActivity('news_added', "Added news: $title");
            error_log("[" . date('Y-m-d H:i:s') . "] INFO: News added by user " . $_SESSION['user_id'] . " - Title: $title\n", 3, __DIR__ . '/../logs/error_logs.txt');
            
            header('Location: /doc/modules/news_manager.php');
            exit;
        } catch (Exception $e) {
            error_log("[" . date('Y-m-d H:i:s') . "] ERROR: Failed to add news - " . $e->getMessage() . "\n", 3, __DIR__ . '/../logs/error_logs.txt');
            $_SESSION['error_message'] = "Failed to add news. Please try again.";
            header('Location: /doc/modules/news_manager.php?action=add');
            exit;
        }
    }
    
    if (isset($_POST['edit_news'])) {
        try {
            $id = (int)$_POST['id'];
            $title = sanitizeInput($_POST['title']);
            $content = sanitizeInput($_POST['content']);
            $news_date = sanitizeInput($_POST['news_date']);
            $link_url = sanitizeInput($_POST['link_url']);
            $link_text = sanitizeInput($_POST['link_text']);
            $is_active = (int)$_POST['is_active'];
            $display_order = (int)$_POST['display_order'];
            
            $stmt = $conn->prepare("UPDATE news_updates SET title=?, content=?, news_date=?, link_url=?, link_text=?, is_active=?, display_order=? WHERE id=?");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            
            $stmt->bind_param('sssssiii', $title, $content, $news_date, $link_url, $link_text, $is_active, $display_order, $id);
            
            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            $stmt->close();
            
            logActivity('news_edited', "Edited news #$id: $title");
            error_log("[" . date('Y-m-d H:i:s') . "] INFO: News #$id edited by user " . $_SESSION['user_id'] . " - Title: $title\n", 3, __DIR__ . '/../logs/error_logs.txt');
            
            header('Location: /doc/modules/news_manager.php');
            exit;
        } catch (Exception $e) {
            error_log("[" . date('Y-m-d H:i:s') . "] ERROR: Failed to edit news #$id - " . $e->getMessage() . "\n", 3, __DIR__ . '/../logs/error_logs.txt');
            $_SESSION['error_message'] = "Failed to update news. Please try again.";
            header('Location: /doc/modules/news_manager.php?action=edit&id=$id');
            exit;
        }
    }
    
    if (isset($_POST['delete_news'])) {
        try {
            $id = (int)$_POST['id'];
            
            $stmt = $conn->prepare("DELETE FROM news_updates WHERE id=?");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            
            $stmt->bind_param('i', $id);
            
            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            $stmt->close();
            
            logActivity('news_deleted', "Deleted news #$id");
            error_log("[" . date('Y-m-d H:i:s') . "] INFO: News #$id deleted by user " . $_SESSION['user_id'] . "\n", 3, __DIR__ . '/../logs/error_logs.txt');
            
            header('Location: /doc/modules/news_manager.php');
            exit;
        } catch (Exception $e) {
            error_log("[" . date('Y-m-d H:i:s') . "] ERROR: Failed to delete news #$id - " . $e->getMessage() . "\n", 3, __DIR__ . '/../logs/error_logs.txt');
            $_SESSION['error_message'] = "Failed to delete news. Please try again.";
            header('Location: /doc/modules/news_manager.php');
            exit;
        }
    }
}

$page_title = 'News & Updates Manager';
include __DIR__ . '/../assets/includes/header.php';
?>

<div class="page-header">
    <h1>📰 News & Updates Manager</h1>
    <div>
        <a href="news_manager.php?action=add" class="btn btn-primary">+ Add News</a>
        <a href="/doc/dashboard" class="btn btn-secondary">← Dashboard</a>
    </div>
</div>

<?php if ($action === 'list'): ?>
    <div class="info-box" style="margin-bottom: 20px; padding: 15px; background: #e0f2fe; border-left: 4px solid #0284c7; border-radius: 4px;">
        <i class="fas fa-info-circle"></i> <strong>Info:</strong> Berita yang tampil di halaman utama (welcome page). Hanya berita dengan status "Active" yang akan ditampilkan. Urutkan dengan Display Order (angka lebih kecil = prioritas lebih tinggi).
    </div>
    
    <?php
    $result = $conn->query("
        SELECT n.*, u.ic_name as author_name
        FROM news_updates n
        JOIN users u ON n.created_by = u.id
        ORDER BY n.display_order ASC, n.created_at DESC
    ");
    $news_list = result_fetch_all($result);
    ?>
    
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Title</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Author</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($news_list as $news): ?>
                    <tr>
                        <td><strong><?= $news['display_order'] ?></strong></td>
                        <td>
                            <strong><?= clean($news['title']) ?></strong><br>
                            <small style="color: #666;"><?= substr(clean($news['content']), 0, 100) ?>...</small>
                        </td>
                        <td><?= date('M d, Y', strtotime($news['news_date'])) ?></td>
                        <td>
                            <span class="badge badge-<?= $news['is_active'] ? 'approved' : 'draft' ?>">
                                <?= $news['is_active'] ? 'Active' : 'Hidden' ?>
                            </span>
                        </td>
                        <td><?= clean($news['author_name']) ?></td>
                        <td>
                            <a href="?action=edit&id=<?= $news['id'] ?>" class="btn btn-sm">Edit</a>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this news?');">
                                <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                                <input type="hidden" name="id" value="<?= $news['id'] ?>">
                                <button type="submit" name="delete_news" class="btn btn-sm btn-danger no-loading">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($action === 'add'): ?>
    <div class="form-section">
        <h2>Add New News/Update</h2>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
            
            <div class="form-group">
                <label>Title <span class="required">*</span></label>
                <input type="text" name="title" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label>Content <span class="required">*</span></label>
                <textarea name="content" class="form-control" rows="4" required></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>News Date <span class="required">*</span></label>
                    <input type="date" name="news_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Display Order</label>
                    <input type="number" name="display_order" class="form-control" value="0" min="0">
                    <small>Lower number = higher priority</small>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Link URL</label>
                    <input type="text" name="link_url" class="form-control" placeholder="#" value="#">
                    <small>Use "#" for no link, or full URL/relative path</small>
                </div>
                
                <div class="form-group">
                    <label>Link Text</label>
                    <input type="text" name="link_text" class="form-control" value="Read More">
                </div>
            </div>
            
            <div class="form-group">
                <label>Status</label>
                <select name="is_active" class="form-control">
                    <option value="1" selected>Active (Show on website)</option>
                    <option value="0">Hidden (Draft)</option>
                </select>
            </div>
            
            <div class="button-group">
                <button type="submit" name="add_news" class="btn btn-primary no-loading">Add News</button>
                <a href="news_manager.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>

<?php elseif ($action === 'edit'): ?>
    <?php
    $id = (int)$_GET['id'];
    $result = $conn->query("SELECT * FROM news_updates WHERE id = $id");
    $news = $result->fetch_assoc();
    
    if (!$news) {
        die('News not found');
    }
    ?>
    
    <div class="form-section">
        <h2>Edit News/Update</h2>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
            <input type="hidden" name="id" value="<?= $news['id'] ?>">
            
            <div class="form-group">
                <label>Title <span class="required">*</span></label>
                <input type="text" name="title" class="form-control" value="<?= clean($news['title']) ?>" required>
            </div>
            
            <div class="form-group">
                <label>Content <span class="required">*</span></label>
                <textarea name="content" class="form-control" rows="4" required><?= clean($news['content']) ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>News Date <span class="required">*</span></label>
                    <input type="date" name="news_date" class="form-control" value="<?= $news['news_date'] ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Display Order</label>
                    <input type="number" name="display_order" class="form-control" value="<?= $news['display_order'] ?>" min="0">
                    <small>Lower number = higher priority</small>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Link URL</label>
                    <input type="text" name="link_url" class="form-control" value="<?= clean($news['link_url']) ?>">
                    <small>Use "#" for no link, or full URL/relative path</small>
                </div>
                
                <div class="form-group">
                    <label>Link Text</label>
                    <input type="text" name="link_text" class="form-control" value="<?= clean($news['link_text']) ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label>Status</label>
                <select name="is_active" class="form-control">
                    <option value="1" <?= $news['is_active'] ? 'selected' : '' ?>>Active (Show on website)</option>
                    <option value="0" <?= !$news['is_active'] ? 'selected' : '' ?>>Hidden (Draft)</option>
                </select>
            </div>
            
            <div class="button-group">
                <button type="submit" name="edit_news" class="btn btn-primary no-loading">Update News</button>
                <a href="news_manager.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>

<?php endif; ?>

<?php include __DIR__ . '/../assets/includes/footer.php'; ?>
