<?php
// Enable error logging for production
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error_logs.txt');

// Simple error handler
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    error_log(sprintf("[%s] ERROR: %s in %s:%d\n", date('Y-m-d H:i:s'), $errstr, $errfile, $errline), 3, __DIR__ . '/../logs/error_logs.txt');
    return true;
});

// Log page access
error_log(sprintf("[%s] INFO: Recruitment page accessed - IP: %s\n", date('Y-m-d H:i:s'), $_SERVER['REMOTE_ADDR'] ?? 'Unknown'), 3, __DIR__ . '/../logs/error_logs.txt');

// Load database
try {
    if (!file_exists(__DIR__ . '/../config/database.php')) {
        throw new Exception('Database config not found');
    }
    require_once __DIR__ . '/../config/database.php';
    
    if (!isset($conn) || $conn->connect_error) {
        throw new Exception('Database connection failed: ' . ($conn->connect_error ?? 'Unknown error'));
    }
} catch (Exception $e) {
    error_log(sprintf("[%s] CRITICAL: %s\n", date('Y-m-d H:i:s'), $e->getMessage()), 3, __DIR__ . '/../logs/error_logs.txt');
    die('System error. Please contact administrator.');
}

// Get recruitment settings
$is_open = 1;
$current_batch = 5;

try {
    $settings_result = $conn->query("SELECT * FROM recruitment_settings WHERE id=1");
    if ($settings_result && $settings_result->num_rows > 0) {
        $recruitment_settings = $settings_result->fetch_assoc();
        $is_open = $recruitment_settings['is_open'] ?? 1;
        $current_batch = $recruitment_settings['current_batch'] ?? 5;
    }
    error_log(sprintf("[%s] INFO: Settings loaded - Batch: %d, Status: %s\n", date('Y-m-d H:i:s'), $current_batch, $is_open ? 'OPEN' : 'CLOSED'), 3, __DIR__ . '/../logs/error_logs.txt');
} catch (Exception $e) {
    error_log(sprintf("[%s] ERROR: Settings load failed: %s\n", date('Y-m-d H:i:s'), $e->getMessage()), 3, __DIR__ . '/../logs/error_logs.txt');
}

// Handle form submission
$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_open) {
    try {
        // Sanitize inputs
        $first_name = trim($_POST['first_name']);
        $middle_name = trim($_POST['middle_name']);
        $last_name = trim($_POST['last_name']);
        $date_of_birth = $_POST['date_of_birth'];
        $place_of_birth = trim($_POST['place_of_birth']);
        $gender = $_POST['gender'];
        $phone_number = trim($_POST['phone_number']);
        $email = trim($_POST['email']);
        $address = trim($_POST['address']);
        
        $good_conduct = $_POST['good_conduct'];
        $arrested_before = $_POST['arrested_before'];
        $arrest_explanation = trim($_POST['arrest_explanation'] ?? '');
        $criminal_relationship = $_POST['criminal_relationship'];
        $criminal_relationship_details = trim($_POST['criminal_relationship_details'] ?? '');
        $marital_status = $_POST['marital_status'];
        $ready_for_academy = $_POST['ready_for_academy'];
        $criminal_record = trim($_POST['criminal_record']);
        
        $know_about_doc = trim($_POST['know_about_doc']);
        $why_join_doc = trim($_POST['why_join_doc']);
        $confidence_reason = trim($_POST['confidence_reason']);
        $prevent_recidivism = trim($_POST['prevent_recidivism']);
        $additional_qualifications = trim($_POST['additional_qualifications']);
        
        $discord_username = trim($_POST['discord_username']);
        $ooc_activity = trim($_POST['ooc_activity']);
        $other_city_responsibility = trim($_POST['other_city_responsibility']);
        $real_name = trim($_POST['real_name']);
        $working_hours = trim($_POST['working_hours']);
        
        // Validation
        if (empty($first_name) || empty($last_name) || empty($date_of_birth) || empty($place_of_birth) || 
            empty($phone_number) || empty($discord_username) || empty($real_name) || empty($working_hours)) {
            throw new Exception('Please fill in all required fields.');
        }
        
        // Insert into database
        $stmt = $conn->prepare("
            INSERT INTO recruitment_applications (
                batch_number, first_name, middle_name, last_name, date_of_birth, place_of_birth, gender, 
                phone_number, email, address, good_conduct, arrested_before, arrest_explanation, 
                criminal_relationship, criminal_relationship_details, marital_status, ready_for_academy, 
                criminal_record, know_about_doc, why_join_doc, confidence_reason, prevent_recidivism, 
                additional_qualifications, discord_username, ooc_activity, other_city_responsibility, 
                real_name, working_hours, status
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending'
            )
        ");
        
        $stmt->bind_param(
            'isssssssssssssssssssssssssss',
            $current_batch, $first_name, $middle_name, $last_name, $date_of_birth, $place_of_birth, $gender,
            $phone_number, $email, $address, $good_conduct, $arrested_before, $arrest_explanation,
            $criminal_relationship, $criminal_relationship_details, $marital_status, $ready_for_academy,
            $criminal_record, $know_about_doc, $why_join_doc, $confidence_reason, $prevent_recidivism,
            $additional_qualifications, $discord_username, $ooc_activity, $other_city_responsibility,
            $real_name, $working_hours
        );
        
        if ($stmt->execute()) {
            $application_id = $conn->insert_id;
            $success = true;
            error_log(sprintf("[%s] INFO: Application submitted - ID: %d, Batch: %d, Name: %s %s\n", date('Y-m-d H:i:s'), $application_id, $current_batch, $first_name, $last_name), 3, __DIR__ . '/../logs/error_logs.txt');
        } else {
            throw new Exception('Execute failed: ' . $stmt->error);
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        error_log(sprintf("[%s] ERROR: Application failed - %s\n", date('Y-m-d H:i:s'), $e->getMessage()), 3, __DIR__ . '/../logs/error_logs.txt');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Rekrutmen DOC - Batch <?= $current_batch ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Bergabung dengan Department of Corrections & Rehabilitation - Rekrutmen Batch <?= $current_batch ?>">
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
    .batch-badge{background:rgba(255,255,255,0.2) !important;padding:8px 20px !important;border-radius:20px !important;display:inline-block !important;font-weight:bold !important;color:#ffffff !important;}
    .form-section{padding:30px !important;border-bottom:1px solid #e5e7eb !important;background:#ffffff !important;}
    .form-section h2{color:#1e3a8a !important;margin:0 0 20px 0 !important;font-size:1.5em !important;}
    .form-group{margin-bottom:20px !important;}
    .form-group label{display:block !important;font-weight:600 !important;margin-bottom:8px !important;color:#374151 !important;}
    .form-group input,.form-group select,.form-group textarea{width:100% !important;padding:12px !important;border:1px solid #d1d5db !important;border-radius:5px !important;font-size:14px !important;box-sizing:border-box !important;background:#ffffff !important;}
    .form-group small{display:block !important;margin-top:5px !important;color:#6b7280 !important;font-size:12px !important;}
    .form-row{display:grid !important;grid-template-columns:repeat(auto-fit,minmax(250px,1fr)) !important;gap:20px !important;}
    .radio-group{display:flex !important;gap:20px !important;flex-wrap:wrap !important;}
    .radio-group label{display:flex !important;align-items:center !important;margin-bottom:0 !important;}
    .radio-group input{margin-right:8px !important;width:auto !important;}
    .conditional-field{display:none !important;margin-top:15px !important;padding:15px !important;background:#f9fafb !important;border-left:4px solid #3b82f6 !important;border-radius:5px !important;}
    .conditional-field.show{display:block !important;}
    .alert{padding:20px !important;margin:20px !important;border-radius:8px !important;border-left:5px solid !important;}
    .alert-success{background:#d1fae5 !important;color:#065f46 !important;border-left-color:#10b981 !important;}
    .alert-error{background:#fee2e2 !important;color:#991b1b !important;border-left-color:#ef4444 !important;}
    .alert strong{display:block !important;margin-bottom:10px !important;}
    .submit-section{padding:30px !important;text-align:center !important;background:#f9fafb !important;}
    .btn-submit{background:#1e3a8a !important;color:#ffffff !important;padding:12px 30px !important;border:none !important;border-radius:5px !important;font-size:16px !important;cursor:pointer !important;transition:all 0.3s !important;}
    .btn-submit:hover{background:#1e40af !important;transform:translateY(-2px) !important;box-shadow:0 4px 12px rgba(30,58,138,0.3) !important;}
    .btn-back{background:#6b7280 !important;color:#ffffff !important;padding:10px 20px !important;border:none !important;border-radius:5px !important;text-decoration:none !important;display:inline-block !important;cursor:pointer !important;}
    .required{color:#ef4444 !important;font-weight:bold !important;}
    </style>
</head>
<body>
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
                <li><a href="../welcome.php"><span data-id="Beranda" data-en="Home">Beranda</span></a></li>
                <li><a href="index.php" class="active"><span data-id="Rekrutmen" data-en="Recruitment">Rekrutmen</span></a></li>
                <li><a href="results.php"><span data-id="Hasil Seleksi" data-en="Selection Results">Hasil Seleksi</span></a></li>
                <li><a href="../index.php" class="staff-login"><i class="fas fa-user-shield"></i> <span data-id="Portal Staf" data-en="Staff Portal">Portal Staf</span></a></li>
            </ul>
        </nav>
    </div>
</header>

<div class="container" style="margin-top: 30px; margin-bottom: 50px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <a href="../welcome.php" class="btn-back"><i class="fas fa-arrow-left"></i> <span data-id="Kembali ke Beranda" data-en="Back to Home">Kembali ke Beranda</span></a>
        <a href="results.php" class="btn-submit" style="padding: 10px 20px; text-decoration: none;">
            <i class="fas fa-list-check"></i> <span data-id="Lihat Hasil Seleksi" data-en="View Selection Results">View Selection Results</span>
        </a>
    </div>
    
    <?php if (!$is_open): ?>
        <!-- Recruitment Closed Message -->
        <div class="recruitment-container">
            <div class="recruitment-header" style="background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);">
                <h1><i class="fas fa-door-closed"></i> <span data-id="Rekrutmen Ditutup" data-en="Recruitment Closed">Recruitment Closed</span></h1>
                <div class="batch-badge" style="background: rgba(255,255,255,0.2);">BATCH <?= $current_batch ?> - <span data-id="DITUTUP" data-en="CLOSED">DITUTUP</span></div>
            </div>
            
            <div style="padding: 40px; text-align: center;">
                <i class="fas fa-lock" style="font-size: 5em; color: #dc2626; margin-bottom: 20px; opacity: 0.5;"></i>
                <h2 style="color: #333; margin-bottom: 15px;" data-id="Maaf, Rekrutmen Batch <?= $current_batch ?> Telah Ditutup" data-en="Sorry, Recruitment Batch <?= $current_batch ?> Has Closed">
                    Maaf, Rekrutmen Batch <?= $current_batch ?> Telah Ditutup
                </h2>
                <p style="color: #666; font-size: 1.1em; line-height: 1.6; max-width: 600px; margin: 0 auto 30px;" data-id="Pendaftaran untuk Batch <?= $current_batch ?> tidak lagi menerima lamaran baru. Silakan pantau pengumuman kami untuk informasi tentang pembukaan rekrutmen batch berikutnya." data-en="Registration for Batch <?= $current_batch ?> is no longer accepting new applications. Please monitor our announcements for information about the next recruitment batch opening.">
                    Pendaftaran untuk Batch <?= $current_batch ?> tidak lagi menerima lamaran baru. Silakan pantau pengumuman kami untuk informasi tentang pembukaan rekrutmen batch berikutnya.
                </p>
                
                <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
                    <a href="results.php" class="btn-submit">
                        <i class="fas fa-search"></i> <span data-id="Cek Hasil Seleksi" data-en="Check Selection Results">Cek Hasil Seleksi</span>
                    </a>
                    <a href="../welcome.php" class="btn-back">
                        <i class="fas fa-home"></i> <span data-id="Kembali ke Beranda" data-en="Back to Home">Kembali ke Beranda</span>
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
    
    <div class="recruitment-container">
        <div class="recruitment-header">
            <h1 data-id="Formulir Rekrutmen DOC" data-en="DOC Recruitment Application">Formulir Rekrutmen DOC</h1>
            <div class="batch-badge">BATCH <?= $current_batch ?> - <span data-id="Sekarang Dibuka" data-en="Now Open">Sekarang Dibuka</span></div>
            <p style="margin-top: 15px; opacity: 0.9;" data-id="Bergabunglah dengan San Andreas Department of Corrections & Rehabilitation" data-en="Join the San Andreas Department of Corrections & Rehabilitation">Bergabunglah dengan San Andreas Department of Corrections & Rehabilitation</p>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <strong><i class="fas fa-check-circle"></i> <span data-id="Lamaran Berhasil Dikirim!" data-en="Application Submitted Successfully!">Lamaran Berhasil Dikirim!</span></strong><br>
                <span data-id="Terima kasih atas minat Anda bergabung dengan DOC. Lamaran Anda (Batch <?= $current_batch ?>) telah diterima dan akan ditinjau oleh tim HR kami. Anda akan dihubungi melalui Discord untuk langkah selanjutnya." data-en="Thank you for your interest in joining DOC. Your application (Batch <?= $current_batch ?>) has been received and will be reviewed by our HR team. You will be contacted via Discord for the next steps.">Terima kasih atas minat Anda bergabung dengan DOC. Lamaran Anda (Batch <?= $current_batch ?>) telah diterima dan akan ditinjau oleh tim HR kami. Anda akan dihubungi melalui Discord untuk langkah selanjutnya.</span>
            </div>
            <div style="text-align: center; margin: 30px 0;">
                <a href="../welcome.php" class="btn-submit" data-id="Kembali ke Beranda" data-en="Return to Home">Kembali ke Beranda</a>
            </div>
        <?php else: ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <strong><i class="fas fa-exclamation-circle"></i> <span data-id="Error:" data-en="Error:">Error:</span></strong> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="recruitmentForm">
                
                <!-- PERSONAL INFORMATION -->
                <div class="form-section">
                    <h2><i class="fas fa-user"></i> <span data-id="Informasi Pribadi" data-en="Personal Information">Informasi Pribadi</span></h2>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><span data-id="Nama Depan" data-en="First Name">Nama Depan</span> <span class="required">*</span></label>
                            <input type="text" name="first_name" required>
                        </div>
                        <div class="form-group">
                            <label><span data-id="Nama Tengah" data-en="Middle Name">Nama Tengah</span></label>
                            <input type="text" name="middle_name">
                        </div>
                        <div class="form-group">
                            <label><span data-id="Nama Belakang" data-en="Last Name">Nama Belakang</span> <span class="required">*</span></label>
                            <input type="text" name="last_name" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><span data-id="Tanggal Lahir" data-en="Date of Birth">Tanggal Lahir</span> <span class="required">*</span></label>
                            <input type="date" name="date_of_birth" required>
                            <small>Format: DD/MM/YYYY</small>
                        </div>
                        <div class="form-group">
                            <label><span data-id="Tempat Lahir" data-en="Place of Birth">Tempat Lahir</span> <span class="required">*</span></label>
                            <input type="text" name="place_of_birth" required placeholder="cth: Los Santos">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><span data-id="Jenis Kelamin" data-en="Gender">Jenis Kelamin</span> <span class="required">*</span></label>
                            <select name="gender" required>
                                <option value=""><span data-id="Pilih Jenis Kelamin" data-en="Select Gender">Pilih Jenis Kelamin</span></option>
                                <option value="Male" data-id="Laki-laki" data-en="Male">Laki-laki</option>
                                <option value="Female" data-id="Perempuan" data-en="Female">Perempuan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><span data-id="Nomor Telepon" data-en="Phone Number">Nomor Telepon</span> <span class="required">*</span></label>
                            <input type="tel" name="phone_number" required placeholder="555-0100">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><span data-id="Alamat Email" data-en="Email Address">Alamat Email</span></label>
                            <input type="email" name="email" placeholder="your.email@example.com">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><span data-id="Alamat Saat Ini" data-en="Current Address">Alamat Saat Ini</span></label>
                        <textarea name="address" rows="3" placeholder="Alamat tempat tinggal Anda saat ini"></textarea>
                    </div>
                </div>
                
                <!-- LEGAL INFORMATION -->
                <div class="form-section">
                    <h2><i class="fas fa-gavel"></i> <span data-id="Informasi Hukum" data-en="Legal Information">Informasi Hukum</span></h2>
                    
                    <div class="form-group">
                        <label><span data-id="Apakah Anda memiliki Kelakuan Baik?" data-en="Do you have Good Conduct?">Apakah Anda memiliki Kelakuan Baik?</span> <span class="required">*</span></label>
                        <div class="radio-group">
                            <label><input type="radio" name="good_conduct" value="Yes" required> <span data-id="Ya" data-en="Yes">Ya</span></label>
                            <label><input type="radio" name="good_conduct" value="No" required> <span data-id="Tidak" data-en="No">Tidak</span></label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><span data-id="Pernahkah Anda ditangkap oleh Polisi?" data-en="Have you ever been arrested by Police?">Pernahkah Anda ditangkap oleh Polisi?</span> <span class="required">*</span></label>
                        <div class="radio-group">
                            <label><input type="radio" name="arrested_before" value="Yes" required onclick="showField('arrest_explanation_field')"> <span data-id="Ya" data-en="Yes">Ya</span></label>
                            <label><input type="radio" name="arrested_before" value="No" required onclick="hideField('arrest_explanation_field')"> <span data-id="Tidak" data-en="No">Tidak</span></label>
                        </div>
                        <div id="arrest_explanation_field" class="conditional-field">
                            <label><span data-id="Jelaskan detailnya:" data-en="Please explain the circumstances:">Jelaskan detailnya:</span></label>
                            <textarea name="arrest_explanation" rows="3" placeholder="Jelaskan detail penangkapan..."></textarea>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><span data-id="Apakah Anda memiliki hubungan dengan aktivitas kriminal?" data-en="Do you have any relationship with any criminal activity?">Apakah Anda memiliki hubungan dengan aktivitas kriminal?</span> <span class="required">*</span></label>
                        <div class="radio-group">
                            <label><input type="radio" name="criminal_relationship" value="Yes" required onclick="showField('criminal_details_field')"> <span data-id="Ya" data-en="Yes">Ya</span></label>
                            <label><input type="radio" name="criminal_relationship" value="No" required onclick="hideField('criminal_details_field')"> <span data-id="Tidak" data-en="No">Tidak</span></label>
                        </div>
                        <div id="criminal_details_field" class="conditional-field">
                            <label><span data-id="Berikan detail:" data-en="Please provide details:">Berikan detail:</span></label>
                            <textarea name="criminal_relationship_details" rows="3" placeholder="Jelaskan detail..."></textarea>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><span data-id="Status Pernikahan" data-en="Marital Status">Status Pernikahan</span> <span class="required">*</span></label>
                        <select name="marital_status" required>
                            <option value="" data-id="Pilih Status" data-en="Select Status">Pilih Status</option>
                            <option value="Single">Single</option>
                            <option value="Married">Married</option>
                            <option value="Divorced">Divorced</option>
                            <option value="Widowed">Widowed</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><span data-id="Apakah Anda siap mengikuti Akademi Department of Corrections jika diterima?" data-en="Are you ready to join the Academy of Department of Corrections if accepted?">Apakah Anda siap mengikuti Akademi Department of Corrections jika diterima?</span> <span class="required">*</span></label>
                        <div class="radio-group">
                            <label><input type="radio" name="ready_for_academy" value="Yes" required> <span data-id="Ya" data-en="Yes">Ya</span></label>
                            <label><input type="radio" name="ready_for_academy" value="No" required> <span data-id="Tidak" data-en="No">Tidak</span></label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><span data-id="Informasi tambahan mengenai catatan kriminal Anda?" data-en="Any additional information regarding your criminal record?">Informasi tambahan mengenai catatan kriminal Anda?</span></label>
                        <textarea name="criminal_record" rows="3" placeholder="Jika ada, berikan detail tambahan..."></textarea>
                    </div>
                </div>
                
                <!-- PERSONAL QUESTIONS -->
                <div class="form-section">
                    <h2><i class="fas fa-question-circle"></i> <span data-id="Pertanyaan Pribadi" data-en="Personal Questions">Pertanyaan Pribadi</span></h2>
                    
                    <div class="form-group">
                        <label><span data-id="Apa yang Anda ketahui tentang Department of Corrections?" data-en="What do you know about the Department of Corrections?">Apa yang Anda ketahui tentang Department of Corrections?</span> <span class="required">*</span></label>
                        <textarea name="know_about_doc" rows="4" required placeholder="Bagikan pemahaman Anda tentang misi dan tanggung jawab DOC..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><span data-id="Mengapa Anda ingin bergabung dengan Department of Corrections?" data-en="Why do you want to join the Department of Corrections?">Mengapa Anda ingin bergabung dengan Department of Corrections?</span> <span class="required">*</span></label>
                        <textarea name="why_join_doc" rows="4" required placeholder="Jelaskan motivasi Anda bergabung dengan DOC..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><span data-id="Apa yang membuat Anda yakin akan diterima di Department of Corrections?" data-en="What makes you confident in being accepted in the Department of Corrections?">Apa yang membuat Anda yakin akan diterima di Department of Corrections?</span> <span class="required">*</span></label>
                        <textarea name="confidence_reason" rows="4" required placeholder="Sorot kekuatan dan kualifikasi Anda..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><span data-id="Bagaimana cara Anda mencegah narapidana mengulangi kejahatan setelah keluar dari penjara?" data-en="How do you prevent prisoners from committing crimes again after entering prison?">Bagaimana cara Anda mencegah narapidana mengulangi kejahatan setelah keluar dari penjara?</span> <span class="required">*</span></label>
                        <textarea name="prevent_recidivism" rows="4" required placeholder="Bagikan pendekatan Anda dalam rehabilitasi dan pencegahan residivisme..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><span data-id="Kualifikasi atau Keahlian Tambahan" data-en="Additional Qualifications or Skills">Kualifikasi atau Keahlian Tambahan</span></label>
                        <textarea name="additional_qualifications" rows="3" placeholder="Sebutkan keahlian khusus, sertifikasi, atau kualifikasi..."></textarea>
                    </div>
                </div>
                
                <!-- OUT OF CHARACTER INFORMATION -->
                <div class="form-section">
                    <h2><i class="fas fa-gamepad"></i> <span data-id="Informasi Out of Character" data-en="Out of Character Information">Informasi Out of Character</span></h2>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><span data-id="Username Discord" data-en="Discord Username">Username Discord</span> <span class="required">*</span></label>
                            <input type="text" name="discord_username" required placeholder="username#1234">
                        </div>
                        <div class="form-group">
                            <label><span data-id="Nama Asli" data-en="Real Name">Nama Asli</span> <span class="required">*</span></label>
                            <input type="text" name="real_name" required placeholder="Nama asli Anda">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><span data-id="Jam Kerja" data-en="Working Hours">Jam Kerja</span> <span class="required">*</span></label>
                        <input type="text" name="working_hours" required placeholder="Contoh: 18:00 - 23:59">
                        <small><span data-id="Format: HH:MM - HH:MM (Jam bermain/tersedia Anda)" data-en="Format: HH:MM - HH:MM (Your typical gaming/available hours)">Format: HH:MM - HH:MM (Jam bermain/tersedia Anda)</span></small>
                    </div>
                    
                    <div class="form-group">
                        <label><span data-id="Apakah ada aktivitas OOC (Out of Character)?" data-en="Is there any OOC (Out of Character) activity?">Apakah ada aktivitas OOC (Out of Character)?</span></label>
                        <textarea name="ooc_activity" rows="3" placeholder="Organisasi, komunitas, atau kegiatan OOC yang Anda ikuti..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><span data-id="Apakah ada tanggung jawab di kota/server lain?" data-en="Is there any responsibility in other cities/servers?">Apakah ada tanggung jawab di kota/server lain?</span></label>
                        <textarea name="other_city_responsibility" rows="3" placeholder="Peran atau tanggung jawab di server RP lain..."></textarea>
                    </div>
                </div>
                
                <!-- SUBMIT SECTION -->
                <div class="submit-section">
                    <p style="margin-bottom: 20px; color: #6b7280;">
                        <i class="fas fa-info-circle"></i> <span data-id="Harap tinjau semua informasi dengan cermat sebelum mengirim. Semua kolom yang ditandai dengan" data-en="Please review all information carefully before submitting. All fields marked with">Harap tinjau semua informasi dengan cermat sebelum mengirim. Semua kolom yang ditandai dengan</span> <span class="required">*</span> <span data-id="wajib diisi." data-en="are required.">wajib diisi.</span>
                    </p>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> <span data-id="Kirim Lamaran" data-en="Submit Application">Kirim Lamaran</span>
                    </button>
                </div>
                
            </form>
            
        <?php endif; ?>
    </div>
    <?php endif; // End of is_open check ?>
</div>

<!-- Footer -->
<footer style="background: var(--primary-blue); color: white; padding: 30px 0; text-align: center; margin-top: 50px;">
    <div class="container">
        <p><span data-id="&copy; 2026 iMe San Andreas Department of Corrections & Rehabilitation. Hak Cipta Dilindungi." data-en="&copy; 2026 iMe San Andreas Department of Corrections & Rehabilitation. All rights reserved.">&copy; 2026 iMe San Andreas Department of Corrections & Rehabilitation. Hak Cipta Dilindungi.</span></p>
        <p style="margin-top: 10px; opacity: 0.8;">
            <a href="../welcome.php" style="color: white; margin: 0 10px;"><span data-id="Beranda" data-en="Home">Beranda</span></a> | 
            <a href="results.php" style="color: white; margin: 0 10px;"><span data-id="Hasil Seleksi" data-en="Selection Results">Hasil Seleksi</span></a> |
            <a href="../index.php" style="color: white; margin: 0 10px;"><span data-id="Portal Staf" data-en="Staff Portal">Portal Staf</span></a>
        </p>
    </div>
</footer>

<script src="/doc/assets/js/recruitment.js"></script>

</body>
</html>
