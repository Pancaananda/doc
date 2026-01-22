<?php
require_once __DIR__ . '/../core/session.php';
require_once __DIR__ . '/../core/rbac.php';
require_once __DIR__ . '/../core/functions.php';

// Require authentication for protected pages
requireAuth();