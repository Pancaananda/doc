<?php
require_once __DIR__ . '/core/error_handler.php';
require_once __DIR__ . '/config/auth.php';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyToken($token)) die('Invalid token');
    
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    $errors = [];
    
    if (empty($current_password)) {
        $errors[] = 'Current password is required';
    }
    
    if (empty($new_password)) {
        $errors[] = 'New password is required';
    }
    
    if (strlen($new_password) < 6) {
        $errors[] = 'New password must be at least 6 characters';
    }
    
    if ($new_password !== $confirm_password) {
        $errors[] = 'New passwords do not match';
    }
    
    if (empty($errors)) {
        // Verify current password
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param('i', $_SESSION['user_id']);
        $stmt->execute();
        $user = stmt_fetch_assoc($stmt);
        $stmt->close();
        
        if ($user && password_verify($current_password, $user['password'])) {
            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param('si', $hashed_password, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                logActivity('user_action', 'Changed password');
                $_SESSION['flash_message'] = 'Password changed successfully!';
                $_SESSION['flash_type'] = 'success';
                redirect('dashboard');
            } else {
                $errors[] = 'Failed to update password';
            }
        } else {
            $errors[] = 'Current password is incorrect';
        }
    }
}

$page_title = 'Change Password';
include __DIR__ . '/assets/includes/header.php';
?>

<div class="page-header">
    <h1>🔑 Change Password</h1>
    <a href="/doc/dashboard" class="btn btn-secondary">← Back to Dashboard</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <strong>Error:</strong>
        <ul style="margin: 10px 0 0 20px;">
            <?php foreach ($errors as $error): ?>
                <li><?= clean($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="doc-form" style="max-width: 600px; margin: 0 auto;">
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
        
        <div class="form-section">
            <h2>Security Information</h2>
            <div class="alert alert-info" style="margin-bottom: 20px;">
                <strong>Password Requirements:</strong>
                <ul style="margin: 10px 0 0 20px;">
                    <li>Minimum 6 characters</li>
                    <li>Use a strong, unique password</li>
                    <li>Don't share your password with anyone</li>
                </ul>
            </div>
        </div>
        
        <div class="form-group">
            <label for="current_password">Current Password *</label>
            <input type="password" name="current_password" id="current_password" required 
                   placeholder="Enter your current password" autocomplete="current-password">
        </div>
        
        <div class="form-group">
            <label for="new_password">New Password *</label>
            <input type="password" name="new_password" id="new_password" required 
                   minlength="6" placeholder="Enter new password (min 6 characters)" 
                   autocomplete="new-password">
        </div>
        
        <div class="form-group">
            <label for="confirm_password">Confirm New Password *</label>
            <input type="password" name="confirm_password" id="confirm_password" required 
                   minlength="6" placeholder="Confirm new password" 
                   autocomplete="new-password">
        </div>
        
        <button type="submit" class="btn btn-primary no-loading">🔒 Change Password</button>
        <a href="/doc/dashboard" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<script>
// Real-time password match validation
document.addEventListener('DOMContentLoaded', function() {
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    
    confirmPassword.addEventListener('input', function() {
        if (newPassword.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity('Passwords do not match');
        } else {
            confirmPassword.setCustomValidity('');
        }
    });
    
    newPassword.addEventListener('input', function() {
        if (confirmPassword.value && newPassword.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity('Passwords do not match');
        } else {
            confirmPassword.setCustomValidity('');
        }
    });
});
</script>

<?php include __DIR__ . '/assets/includes/footer.php'; ?>
