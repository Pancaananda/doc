<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Recruitment Results - DOC Batch 5</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Check your Department of Corrections recruitment application status">
    <link rel="icon" type="image/png" href="https://r2.fivemanage.com/g5ca8Lg0Gu8aQs0cJrPw6/px5MQO1aR8IF.png">
    <link rel="stylesheet" href="/doc/assets/css/stylee.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    /* Fix language toggle visibility */
    .lang-toggle{position:fixed;top:20px;right:20px;z-index:9999;display:flex;gap:10px;}
    .lang-toggle button{padding:10px 18px;border:2px solid #1e3a8a;border-radius:8px;cursor:pointer;font-weight:bold;background:#ffffff;color:#1e3a8a;box-shadow:0 4px 6px rgba(0,0,0,0.1);transition:all 0.3s;font-size:14px;}
    .lang-toggle button.active{background:#1e3a8a;color:#ffffff;border-color:#1e3a8a;}
    .lang-toggle button:hover{transform:translateY(-2px);box-shadow:0 6px 12px rgba(0,0,0,0.15);}
    
    /* Force recruitment-container styles */
    body{background:#f3f4f6 !important;}
    .recruitment-container{background:#ffffff !important;border-radius:10px !important;box-shadow:0 4px 20px rgba(0,0,0,0.1) !important;overflow:hidden !important;margin:20px auto !important;max-width:1000px !important;}
    .recruitment-header{background:linear-gradient(135deg,#1e3a8a 0%,#3b82f6 100%) !important;color:#ffffff !important;padding:40px 30px !important;text-align:center !important;}
    .recruitment-header h1{color:#ffffff !important;margin:0 0 10px 0 !important;font-size:2em !important;}
    .recruitment-header p{color:#ffffff !important;margin:15px 0 0 0 !important;opacity:0.9 !important;}
    .batch-badge{background:rgba(255,255,255,0.2) !important;padding:8px 20px !important;border-radius:20px !important;display:inline-block !important;font-weight:bold !important;color:#ffffff !important;}
    .search-container{padding:30px !important;background:#f9fafb !important;border-bottom:2px solid #e5e7eb !important;margin-bottom:30px !important;}
    .search-form{display:flex !important;gap:10px !important;flex-wrap:wrap !important;align-items:flex-end !important;}
    .search-form .form-group{margin:0 !important;flex:1 !important;min-width:250px !important;}
    .search-form .form-group label{margin-bottom:5px !important;}
    .search-form input,.search-form select{width:100% !important;padding:12px !important;border:1px solid #d1d5db !important;border-radius:5px !important;background:#ffffff !important;}
    .search-form button{padding:12px 30px !important;margin:0 !important;}
    .form-section{padding:30px !important;background:#ffffff !important;}
    .form-section h2{color:#1e3a8a !important;margin:0 0 20px 0 !important;font-size:1.5em !important;}
    .form-group{margin-bottom:20px !important;}
    .form-group label{display:block !important;font-weight:600 !important;margin-bottom:8px !important;color:#374151 !important;}
    .form-group input,.form-group textarea{width:100% !important;padding:12px !important;border:1px solid #d1d5db !important;border-radius:5px !important;font-size:14px !important;box-sizing:border-box !important;background:#ffffff !important;}
    .form-group small{display:block !important;margin-top:5px !important;color:#6b7280 !important;font-size:12px !important;}
    .stats-grid{display:grid !important;grid-template-columns:repeat(auto-fit,minmax(150px,1fr)) !important;gap:15px !important;margin-bottom:30px !important;}
    .stat-box{padding:20px !important;background:#ffffff !important;border-radius:8px !important;text-align:center !important;border:2px solid #374151 !important;color:#ffffff !important;}
    .stat-box.dark{background:#1f2937 !important;}
    .stat-box.gray{background:#4b5563 !important;}
    .stat-box.light-gray{background:#9ca3af !important;}
    .stat-box.white{background:#ffffff !important;color:#1f2937 !important;}
    .stat-box.off-white{background:#f3f4f6 !important;color:#1f2937 !important;}
    .stat-number{font-size:2em !important;font-weight:bold !important;margin:10px 0 !important;}
    .stat-label{font-weight:600 !important;}
    .results-section{padding:30px !important;background:#ffffff !important;}
    .data-table{width:100% !important;border-collapse:collapse !important;}
    .data-table th{background:#f3f4f6 !important;padding:12px !important;font-weight:600 !important;color:#374151 !important;border-bottom:2px solid #d1d5db !important;text-align:left !important;}
    .data-table td{padding:12px !important;border-bottom:1px solid #d1d5db !important;}
    .data-table tbody tr:nth-child(even){background:#fafbfc !important;}
    .status-badge{padding:6px 16px !important;border-radius:6px !important;font-size:13px !important;font-weight:600 !important;display:inline-block !important;}
    .status-pending{background:#fef3c7 !important;color:#92400e !important;}
    .status-accepted{background:#1f2937 !important;color:#ffffff !important;}
    .status-interview{background:#4b5563 !important;color:#ffffff !important;}
    .status-reviewing{background:#9ca3af !important;color:#ffffff !important;}
    .status-rejected{background:#f3f4f6 !important;color:#1f2937 !important;}
    .alert{padding:15px !important;margin-top:20px !important;border-radius:8px !important;border-left:4px solid !important;}
    .alert-info{background:#e0f2fe !important;color:#0c4a6e !important;border-left-color:#0284c7 !important;}
    .alert strong{display:inline !important;margin-right:5px !important;}
    .table-container{overflow-x:auto !important;margin:20px 0 !important;}
    .btn-back{background:#6b7280 !important;color:#ffffff !important;padding:10px 20px !important;border:none !important;border-radius:5px !important;text-decoration:none !important;display:inline-block !important;cursor:pointer !important;}
    .btn-submit{background:#1e3a8a !important;color:#ffffff !important;padding:12px 30px !important;border:none !important;border-radius:5px !important;font-size:16px !important;cursor:pointer !important;transition:all 0.3s !important;}
    .btn-submit:hover{background:#1e40af !important;transform:translateY(-2px) !important;}
    </style>
</head>
<body>

<?php
require_once __DIR__ . '/../config/database.php';

// Get search parameter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$batch_filter = isset($_GET['batch']) ? (int)$_GET['batch'] : 5;

// Build query
$where = "WHERE batch_number = $batch_filter";
if (!empty($search)) {
    $search_safe = $conn->real_escape_string($search);
    $where .= " AND (first_name LIKE '%$search_safe%' OR last_name LIKE '%$search_safe%' OR discord_username LIKE '%$search_safe%')";
}

// Get applications (only show accepted, rejected, and interview status - hide pending/reviewing for privacy)
$result = $conn->query("
    SELECT id, first_name, middle_name, last_name, discord_username, batch_number, status, review_notes, created_at
    FROM recruitment_applications
    $where
    ORDER BY 
        CASE status
            WHEN 'accepted' THEN 1
            WHEN 'interview' THEN 2
            WHEN 'rejected' THEN 3
            WHEN 'reviewing' THEN 4
            WHEN 'pending' THEN 5
        END,
        created_at DESC
");
$applications = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $applications[] = $row;
    }
}

// Get statistics
$stats = [];
$stat_result = $conn->query("
    SELECT status, COUNT(*) as count 
    FROM recruitment_applications 
    WHERE batch_number = $batch_filter 
    GROUP BY status
");
if ($stat_result) {
    while ($row = $stat_result->fetch_assoc()) {
        $stats[$row['status']] = $row['count'];
    }
}
?>

<!-- Top Bar -->
<div class="top-bar">
    <div class="container">
        <div class="top-bar-content">
            <div class="emergency-contact">
                <i class="fa-solid fa-copyright"></i> Copyright: <strong>Reserved by iMe San Andreas Department Of Corrections & Rehabilitation</strong>
            </div>
        </div>
    </div>
</div>

<!-- Language Toggle -->
<div class="lang-toggle">
    <button onclick="setLang('id')" id="btnID">🇮🇩 ID</button>
    <button onclick="setLang('en')" id="btnEN" class="active">🇺🇸 EN</button>
</div>

<!-- Main Header -->
<header class="main-header">
    <div class="container header-flex">
        <div class="logo-container">
            <img src="https://r2.fivemanage.com/g5ca8Lg0Gu8aQs0cJrPw6/px5MQO1aR8IF.png" alt="DOC Logo" class="logo-img">
            <div class="logo-text">
                <span class="logo-main">San Andreas Department of </span>
                <span class="logo-sub">Corrections & Rehabilitation</span>
            </div>
        </div>
        <nav class="main-nav">
            <ul>
                <li><a href="../welcome.php"><span data-id="Beranda" data-en="Home">Home</span></a></li>
                <li><a href="index.php"><span data-id="Rekrutmen" data-en="Recruitment">Recruitment</span></a></li>
                <li><a href="results.php" class="active"><span data-id="Hasil Seleksi" data-en="Selection Results">Selection Results</span></a></li>
                <li><a href="../index.php" class="staff-login"><i class="fas fa-user-shield"></i> <span data-id="Portal Staf" data-en="Staff Portal">Staff Portal</span></a></li>
            </ul>
        </nav>
    </div>
</header>

<div class="container" style="margin-top: 30px; margin-bottom: 50px;">
    <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> <span data-id="Kembali ke Form" data-en="Back to Form">Back to Form</span></a>
    
    <div class="recruitment-container">
        <div class="recruitment-header">
            <h1 data-id="Hasil Seleksi Rekrutmen DOC" data-en="DOC Recruitment Selection Results">DOC Recruitment Selection Results</h1>
            <div class="batch-badge">BATCH <?= $batch_filter ?></div>
            <p style="margin-top: 15px; opacity: 0.9;" data-id="Cek status lamaran rekrutmen Anda" data-en="Check your recruitment application status">Check your recruitment application status</p>
        </div>
        
        <!-- Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 30px;">
            <div style="background: #1f2937; color: white; padding: 20px; border-radius: 8px; text-align: center; border: 2px solid #374151;">
                <div style="font-size: 2em; font-weight: bold;"><?= $stats['accepted'] ?? 0 ?></div>
                <div><span data-id="Diterima" data-en="Accepted">Accepted</span></div>
            </div>
            <div style="background: #4b5563; color: white; padding: 20px; border-radius: 8px; text-align: center; border: 2px solid #6b7280;">
                <div style="font-size: 2em; font-weight: bold;"><?= $stats['interview'] ?? 0 ?></div>
                <div><span data-id="Interview" data-en="Interview">Interview</span></div>
            </div>
            <div style="background: #9ca3af; color: white; padding: 20px; border-radius: 8px; text-align: center; border: 2px solid #d1d5db;">
                <div style="font-size: 2em; font-weight: bold;"><?= $stats['reviewing'] ?? 0 ?></div>
                <div><span data-id="Sedang Ditinjau" data-en="Under Review">Under Review</span></div>
            </div>
            <div style="background: white; color: #1f2937; padding: 20px; border-radius: 8px; text-align: center; border: 2px solid #e5e7eb;">
                <div style="font-size: 2em; font-weight: bold;"><?= $stats['rejected'] ?? 0 ?></div>
                <div><span data-id="Ditolak" data-en="Rejected">Rejected</span></div>
            </div>
            <div style="background: #f3f4f6; color: #1f2937; padding: 20px; border-radius: 8px; text-align: center; border: 2px solid #d1d5db;">
                <div style="font-size: 2em; font-weight: bold;"><?= $stats['pending'] ?? 0 ?></div>
                <div><span data-id="Menunggu" data-en="Pending">Pending</span></div>
            </div>
        </div>
        
        <!-- Search Form -->
        <div class="form-section" style="margin-bottom: 30px;">
            <form method="GET" action="" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: end;">
                <div class="form-group" style="flex: 1; min-width: 250px; margin: 0;">
                    <label style="margin-bottom: 5px;"><i class="fas fa-search"></i> <span data-id="Cari Nama atau Discord" data-en="Search by Name or Discord">Search by Name or Discord</span></label>
                    <input type="text" name="search" placeholder="John Doe or username#1234" 
                           value="<?= htmlspecialchars($search) ?>" 
                           style="width: 100%; padding: 12px; border: 1px solid var(--medium-gray); border-radius: 6px;">
                </div>
                <div class="form-group" style="margin: 0;">
                    <label style="margin-bottom: 5px;"><span data-id="Batch" data-en="Batch">Batch</span></label>
                    <select name="batch" style="padding: 12px; border: 1px solid var(--medium-gray); border-radius: 6px;">
                        <option value="5" <?= $batch_filter === 5 ? 'selected' : '' ?>>Batch 5</option>
                        <option value="4" <?= $batch_filter === 4 ? 'selected' : '' ?>>Batch 4</option>
                        <option value="3" <?= $batch_filter === 3 ? 'selected' : '' ?>>Batch 3</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-submit" style="margin: 0; padding: 12px 30px;">
                    <i class="fas fa-search"></i> <span data-id="Cari" data-en="Search">Search</span>
                </button>
                <?php if (!empty($search)): ?>
                    <a href="results.php?batch=<?= $batch_filter ?>" class="btn btn-secondary" style="margin: 0; padding: 12px 20px;">
                        <span data-id="Hapus" data-en="Clear">Clear</span>
                    </a>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Results -->
        <div class="form-section">
            <h2 style="margin-bottom: 20px;">
                <i class="fas fa-list"></i> 
                <span data-id="Daftar Peserta" data-en="Applicant List">Applicant List</span>
                <small style="color: #666; font-size: 0.8em; font-weight: normal;">
                    (<?= count($applications) ?> <span data-id="hasil" data-en="results">results</span>)
                </small>
            </h2>
            
            <?php if (empty($applications)): ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-inbox" style="font-size: 3em; margin-bottom: 20px; opacity: 0.3;"></i>
                    <p data-id="Tidak ada data ditemukan. Coba kata kunci lain." data-en="No data found. Try another keyword.">No data found. Try another keyword.</p>
                </div>
            <?php else: ?>
                <div class="table-container" style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: var(--light-gray); border-bottom: 2px solid var(--medium-gray);">
                                <th style="padding: 12px; text-align: left; font-weight: 600;">#</th>
                                <th style="padding: 12px; text-align: left; font-weight: 600;"><span data-id="Nama Lengkap" data-en="Full Name">Full Name</span></th>
                                <th style="padding: 12px; text-align: left; font-weight: 600;"><span data-id="Discord" data-en="Discord">Discord</span></th>
                                <th style="padding: 12px; text-align: center; font-weight: 600;"><span data-id="Batch" data-en="Batch">Batch</span></th>
                                <th style="padding: 12px; text-align: center; font-weight: 600;"><span data-id="Status" data-en="Status">Status</span></th>
                                <th style="padding: 12px; text-align: left; font-weight: 600;"><span data-id="Catatan Review" data-en="Review Notes">Review Notes</span></th>
                                <th style="padding: 12px; text-align: left; font-weight: 600;"><span data-id="Tanggal Daftar" data-en="Applied Date">Applied Date</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications as $index => $app): ?>
                                <tr style="border-bottom: 1px solid var(--medium-gray); <?= $index % 2 === 0 ? 'background: var(--white);' : 'background: var(--light-gray);' ?>">
                                    <td style="padding: 12px;"><?= $index + 1 ?></td>
                                    <td style="padding: 12px;">
                                        <strong><?= htmlspecialchars($app['first_name'] . ' ' . ($app['middle_name'] ? $app['middle_name'] . ' ' : '') . $app['last_name']) ?></strong>
                                    </td>
                                    <td style="padding: 12px; color: #666;"><?= htmlspecialchars($app['discord_username']) ?></td>
                                    <td style="padding: 12px; text-align: center;">
                                        <span style="background: var(--primary-blue); color: white; padding: 4px 12px; border-radius: 12px; font-size: 0.85em; font-weight: 600;">
                                            <?= $app['batch_number'] ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px; text-align: center;">
                                        <?php
                                        $status_styles = [
                                            'accepted' => 'background: #1f2937; color: white; border: 2px solid #374151;',
                                            'interview' => 'background: #4b5563; color: white; border: 2px solid #6b7280;',
                                            'reviewing' => 'background: #9ca3af; color: white; border: 2px solid #d1d5db;',
                                            'rejected' => 'background: white; color: #1f2937; border: 2px solid #e5e7eb;',
                                            'pending' => 'background: #f3f4f6; color: #1f2937; border: 2px solid #d1d5db;'
                                        ];
                                        $status_labels = [
                                            'accepted' => ['id' => 'Diterima', 'en' => 'Accepted'],
                                            'interview' => ['id' => 'Interview', 'en' => 'Interview'],
                                            'reviewing' => ['id' => 'Ditinjau', 'en' => 'Reviewing'],
                                            'rejected' => ['id' => 'Ditolak', 'en' => 'Rejected'],
                                            'pending' => ['id' => 'Menunggu', 'en' => 'Pending']
                                        ];
                                        $status = $app['status'];
                                        $style = $status_styles[$status] ?? 'background: #f3f4f6; color: #1f2937; border: 2px solid #d1d5db;';
                                        $label = $status_labels[$status] ?? ['id' => ucfirst($status), 'en' => ucfirst($status)];
                                        ?>
                                        <span style="<?= $style ?> padding: 6px 16px; border-radius: 6px; font-size: 0.85em; font-weight: 600; display: inline-block;">
                                            <span data-id="<?= $label['id'] ?>" data-en="<?= $label['en'] ?>"><?= $label['en'] ?></span>
                                        </span>
                                    </td>
                                    <td style="padding: 12px;">
                                        <?php if (!empty($app['review_notes'])): ?>
                                            <div style="max-width: 250px; padding: 8px 12px; background: #f9fafb; border-left: 3px solid #6b7280; border-radius: 4px; font-size: 0.9em; line-height: 1.4;">
                                                <?= nl2br(htmlspecialchars($app['review_notes'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: #9ca3af; font-style: italic; font-size: 0.9em;">
                                                <span data-id="Tidak ada catatan" data-en="No notes">No notes</span>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 12px; color: #666; font-size: 0.9em;">
                                        <?= date('M d, Y', strtotime($app['created_at'])) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div style="margin-top: 20px; padding: 15px; background: #e0f2fe; border-left: 4px solid #0284c7; border-radius: 4px;">
                    <p style="margin: 0; color: #0c4a6e; font-size: 0.95em;">
                        <i class="fas fa-info-circle"></i>
                        <strong><span data-id="Catatan:" data-en="Note:">Note:</span></strong>
                        <span data-id="Jika status Anda 'Interview' atau 'Diterima', Anda akan dihubungi melalui Discord. Pastikan Discord Anda aktif dan dapat menerima pesan." data-en="If your status is 'Interview' or 'Accepted', you will be contacted via Discord. Make sure your Discord is active and can receive messages.">
                            If your status is 'Interview' or 'Accepted', you will be contacted via Discord. Make sure your Discord is active and can receive messages.
                        </span>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Footer -->
<footer style="background: var(--primary-blue); color: white; padding: 30px 0; text-align: center; margin-top: 50px;">
    <div class="container">
        <p><span data-id="&copy; 2026 iMe San Andreas Department of Corrections & Rehabilitation. Hak Cipta Dilindungi." data-en="&copy; 2026 iMe San Andreas Department of Corrections & Rehabilitation. All rights reserved.">&copy; 2026 iMe San Andreas Department of Corrections & Rehabilitation. All rights reserved.</span></p>
        <p style="margin-top: 10px; opacity: 0.8;">
            <a href="../welcome.php" style="color: white; margin: 0 10px;"><span data-id="Beranda" data-en="Home">Home</span></a> | 
            <a href="index.php" style="color: white; margin: 0 10px;"><span data-id="Rekrutmen" data-en="Recruitment">Recruitment</span></a> |
            <a href="../index.php" style="color: white; margin: 0 10px;"><span data-id="Portal Staf" data-en="Staff Portal">Staff Portal</span></a>
        </p>
    </div>
</footer>

<script src="../assets/js/recruitment.js"></script>

</body>
</html>
