<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? clean($page_title) . ' - ' : '' ?>Department Of Corrections</title>
    <link rel="icon" type="image/png" href="https://r2.fivemanage.com/g5ca8Lg0Gu8aQs0cJrPw6/px5MQO1aR8IF.png">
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
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="/doc/assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <a href="/doc/dashboard">
                    <img src="https://r2.fivemanage.com/g5ca8Lg0Gu8aQs0cJrPw6/px5MQO1aR8IF.png" 
                         alt="Department Of Corrections" 
                         class="nav-logo">
                </a>
            </div>
            
            <ul class="nav-menu">
                <li><a href="/doc/dashboard">Dashboard</a></li>
                <li><a href="/doc/forum">Forum</a></li>
                
                <?php if (hasPermission('forms.escort') || hasPermission('forms.bolingbroke') || hasPermission('forms.parole') || hasPermission('forms.bail')): ?>
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle">Forms ▼</a>
                        <ul class="dropdown-menu">
                            <?php if (hasPermission('forms.escort')): ?>
                                <li><a href="/doc/forms/escorting_report.php">Escorting Report</a></li>
                            <?php endif; ?>
                            <?php if (hasPermission('forms.bolingbroke')): ?>
                                <li><a href="/doc/forms/bolingbroke_activity.php">BolingBroke Activity</a></li>
                            <?php endif; ?>
                            <?php if (hasPermission('forms.parole')): ?>
                                <li><a href="/doc/forms/parole_form.php">Parole Form</a></li>
                            <?php endif; ?>
                            <?php if (hasPermission('forms.bail')): ?>
                                <li><a href="/doc/forms/bail_report.php">Bail Report</a></li>
                            <?php endif; ?>
                            <!-- Court Security Report - accessible by all logged-in users -->
                            <li><a href="/doc/forms/court_security.php">Court Security Report</a></li>
                        </ul>
                    </li>
                <?php endif; ?>
                
                <?php 
                // Division-specific menus (Administrator level 15 dapat akses semua)
                // IA: Divisi IA, PSB, ADMINISTRATIF atau Warden/Deputy Chief Warden atau Administrator
                $can_access_ia = hasRank(15) || hasDivision(['IA', 'PSB', 'ADMINISTRATIF']) || hasRankId([13, 14]);
                // HR: Divisi HR, PSB, ADMINISTRATIF atau Warden/Deputy Chief Warden atau Administrator
                $can_access_hr = hasRank(15) || hasDivision(['HR', 'PSB', 'ADMINISTRATIF']) || hasRankId([13, 14]);
                // CTD: Divisi CTD, DOFO atau Warden/Deputy Chief Warden atau Administrator
                $can_access_ctd = hasRank(15) || hasDivision(['CTD', 'DOFO']) || hasRankId([13, 14]);
                ?>
                
                <?php if ($can_access_ia): ?>
                    <li><a href="/doc/ia">🔍 IA</a></li>
                <?php endif; ?>
                
                <?php if ($can_access_hr): ?>
                    <li><a href="/doc/hr">👥 HR</a></li>
                <?php endif; ?>
                
                <?php if ($can_access_ctd): ?>
                    <li><a href="/doc/ctd">🎯 CTD</a></li>
                <?php endif; ?>
                
                <?php if (hasPermission('admin.view')): ?>
                    <li><a href="/doc/admin">Admin</a></li>
                <?php endif; ?>
            </ul>
            
            <div class="nav-user">
                <button id="theme-toggle" class="btn btn-sm" style="margin-right: 15px;" title="Toggle Dark/Light Mode">
                    <span id="theme-icon">🌙</span>
                </button>
                <div class="user-info">
                    <img src="<?= clean($_SESSION['avatar']) ?>" alt="Avatar" class="user-avatar">
                    <div class="user-details">
                        <strong><?= clean($_SESSION['ic_name']) ?></strong>
                        <span class="rank-badge" style="background: <?= getRankColor($_SESSION['rank_level']) ?>">
                            <?= clean($_SESSION['rank_display']) ?>
                        </span>
                    </div>
                </div>
                <a href="/doc/change_password.php" class="btn btn-sm" style="margin-right: 10px;">🔑 Change Password</a>
                <a href="/doc/logout.php" class="btn btn-sm btn-danger">Logout</a>
            </div>
        </div>
    </nav>
    
    <main class="main-content">
        <div class="container">
