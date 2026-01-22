<?php
require_once __DIR__ . '/core/error_handler.php';
require_once __DIR__ . '/core/session.php';
require_once __DIR__ . '/core/rbac.php';

// Log activity before destroying session
if (isset($_SESSION['user_id'])) {
    logActivity('logout', 'User logged out');
}

// Destroy session
session_unset();
session_destroy();

// Redirect to login
header('Location: /doc/login');
exit;