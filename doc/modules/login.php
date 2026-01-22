<?php
// Load custom error handler for production
require_once __DIR__ . '/../core/error_handler.php';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/session.php';
require_once __DIR__ . '/../core/functions.php';
require_once __DIR__ . '/../core/rbac.php';
require_once __DIR__ . '/../core/avatar.php';

// Redirect if already logged in
if (validateSession()) {
    header('Location: /doc/dashboard');
    exit();
}

$error = '';
$rate_limit_key = '';

// Reset rate limit if requested
if (isset($_GET['reset_limit']) && $_GET['reset_limit'] == '1') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $rate_limit_key = 'login_attempts_' . md5($ip);
    if (isset($_SESSION[$rate_limit_key])) {
        unset($_SESSION[$rate_limit_key]);
    }
    header('Location: /doc/login');
    exit();
}

// Rate limiting: Max 5 login attempts per 15 minutes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $rate_limit_key = 'login_attempts_' . md5($ip);
        
        if (!isset($_SESSION[$rate_limit_key])) {
            $_SESSION[$rate_limit_key] = ['count' => 0, 'time' => time()];
        }
        
        // Reset counter after 15 minutes
        if (time() - $_SESSION[$rate_limit_key]['time'] > 900) {
            $_SESSION[$rate_limit_key] = ['count' => 0, 'time' => time()];
        }
        
        // Check if rate limit exceeded
        if ($_SESSION[$rate_limit_key]['count'] >= 5) {
            $wait_time = 900 - (time() - $_SESSION[$rate_limit_key]['time']);
            $error = 'Too many login attempts. Please wait ' . ceil($wait_time / 60) . ' minutes before trying again.';
            logLoginAttempt($_POST['username'] ?? 'unknown', 'BLOCKED', 'Rate limit exceeded');
        }
    } catch (Exception $e) {
        // If rate limiting fails, log but continue
        error_log("Rate limit error: " . $e->getMessage());
    }
    
    if (empty($error)) {
        try {
            $username = sanitizeInput($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            
            if (empty($username) || empty($password)) {
                $error = 'Please enter both username and password';
            } else {
                // Increment attempt counter
                if (!empty($rate_limit_key)) {
                    $_SESSION[$rate_limit_key]['count']++;
                }
                
                // Get user from database
                $stmt = $conn->prepare("
                    SELECT u.*, r.name as rank_name, r.display_name, r.level as rank_level, r.permissions, d.code as division_code, d.name as division_name
                    FROM users u 
                    JOIN ranks r ON u.rank_id = r.id 
                    LEFT JOIN divisions d ON u.division_id = d.id
                    WHERE u.username = ?
                ");
                $stmt->bind_param('s', $username);
                $stmt->execute();
                $user = stmt_fetch_assoc($stmt);
                $stmt->close(); // Close statement to prevent "Commands out of sync"
                
                if ($user) {
                    if (password_verify($password, $user['password'])) {
                        // Check if account is pending approval
                        if ($user['status'] === 'pending') {
                            $error = 'Your account is pending approval. Please wait for an administrator to approve your registration.';
                            logLoginAttempt($username, 'PENDING', 'Account pending approval');
                        } elseif ($user['status'] !== 'active') {
                            $error = 'Your account has been ' . $user['status'] . '. Please contact an administrator.';
                            logLoginAttempt($username, strtoupper($user['status']), 'Account ' . $user['status']);
                        } else {
                            // Successful login - reset rate limit
                            if (!empty($rate_limit_key) && isset($_SESSION[$rate_limit_key])) {
                                $_SESSION[$rate_limit_key] = ['count' => 0, 'time' => time()];
                            }
                            
                            // Set session variables
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['username'] = $user['username'];
                            $_SESSION['ic_name'] = $user['ic_name'];
                            $_SESSION['rank_id'] = $user['rank_id'];
                            $_SESSION['rank_name'] = $user['rank_name'];
                            $_SESSION['rank_display'] = $user['display_name'];
                            $_SESSION['rank_level'] = $user['rank_level'];
                            $_SESSION['badge_number'] = $user['badge_number'];
                            $_SESSION['avatar'] = getAvatarByRank($user['rank_id']);
                            $_SESSION['division_id'] = $user['division_id'];
                            $_SESSION['division_code'] = $user['division_code'] ?? 'OPS';
                            $_SESSION['division_name'] = $user['division_name'] ?? 'Operations';
                            $_SESSION['permissions'] = explode(',', $user['permissions'] ?? '');
                            $_SESSION['last_activity'] = time();
                            $_SESSION['login_ip'] = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                            $_SESSION['login_user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
                            
                            // Update last login
                            $stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                            if ($stmt === false) {
                                error_log("Login.php line 117: Failed to prepare statement: " . $conn->error);
                            } else {
                                $stmt->bind_param('i', $user['id']);
                                $stmt->execute();
                            }
                            
                            // Log successful login attempt
                            logLoginAttempt($username, 'SUCCESS', 'Login successful');
                            
                            // Log activity (after user_id is set in session)
                            try {
                                logActivity('login', 'User logged in');
                            } catch (Exception $e) {
                                error_log("Log activity error: " . $e->getMessage());
                            }
                            
                            // Redirect to dashboard
                            header('Location: /doc/dashboard');
                            exit();
                        }
                    } else {
                        $error = 'Invalid username or password';
                        logLoginAttempt($username, 'FAILED', 'Invalid password');
                    }
                } else {
                    $error = 'Invalid username or password';
                    logLoginAttempt($username, 'FAILED', 'User not found');
                }
            }
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            $error = 'An error occurred during login. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Department Of Corrections</title>
    <!-- Prevent flash of light theme -->
    <script>
        // Apply theme IMMEDIATELY before CSS loads to prevent flash
        (function() {
            const theme = localStorage.getItem('doc-theme');
            if (theme === 'dark') {
                document.documentElement.classList.add('dark-theme');
            }
        })();
    </script>
    <link rel="stylesheet" href="/doc/assets/css/style.css">
</head>
<body class="login-page">
    <!-- Back to Home Button -->
    <a href="/doc/welcome.php" class="btn btn-sm" style="position: fixed; top: 20px; left: 20px; z-index: 9999; text-decoration: none;" title="Back to Home">
        <span>← Home</span>
    </a>
    
    <!-- Theme Toggle Button for Login Page -->
    <button id="theme-toggle" class="btn btn-sm" style="position: fixed; top: 20px; right: 20px; z-index: 9999;" title="Toggle Dark/Light Mode">
        <span id="theme-icon">🌙</span>
    </button>
    
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1>Department Of Corrections</h1>
                <p>Forums</p>
                <p class="motto">To Secure, To Rehabilitate, To Reintegrate</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?= clean($error) ?>
                    <?php if (strpos($error, 'Too many login attempts') !== false): ?>
                        <br><small><a href="?reset_limit=1" style="color: #fff; text-decoration: underline;">Clear login attempts counter</a></small>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required autofocus 
                           value="<?= clean($_POST['username'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block no-loading">Login</button>
                
                <div style="text-align: center; margin-top: 15px;">
                    <a href="/doc/register" style="color: var(--primary); text-decoration: none; font-weight: 600;">
                        Don't have an account? Register here
                    </a>
                </div>
            </form>
            
            <div class="login-footer">
                <p>&copy; <?= date('Y') ?> Departement Of Corrections iMe. All rights reserved.</p>
            </div>
        </div>
    </div>
    
    <script src="/doc/assets/js/app.js"></script>
</body>
</html>
