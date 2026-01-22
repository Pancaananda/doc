<?php
// welcome.php
// Landing page Department of Correction (DOC)
// Professional public-facing website inspired by CDCR
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Department of Corrections & Rehabilitation</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Department of Corrections & Rehabilitation - Ensuring public safety through custody, rehabilitation, and reentry programs.">
    <link rel="icon" type="image/png" href="https://r2.fivemanage.com/g5ca8Lg0Gu8aQs0cJrPw6/px5MQO1aR8IF.png">
    <link rel="stylesheet" href="assets/css/stylee.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<!-- Top Bar -->
<div class="top-bar">
    <div class="container">
        <div class="top-bar-content">
            <div class="emergency-contact">
                <i class="fa-solid fa-copyright"></i></i> Copyright: <strong>Reserved by iMe San Andreas Department Of Corrections & Rehabilitation</strong>
            </div>
        </div>
    </div>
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
                <li><a href="welcome.php" class="active">Home</a></li>
                <li><a href="about.php">About DOC</a></li>
                <li><a href="recruitment/results.php">Recruitment Result</a></li>
                <li><a href="#services">Services & Resources</a></li>
                <li><a href="index.php" class="staff-login"><i class="fas fa-user-shield"></i> Staff Portal</a></li>
            </ul>
        </nav>
    </div>
</header>

<!-- Hero Section with Background -->
<!-- Replace the URL below with your own image link (recommended: 1920x800px minimum) -->
<section class="hero-section" style="background-image: url('https://r2.fivemanage.com/g5ca8Lg0Gu8aQs0cJrPw6/Uv3xobpAiuHh.png');">
    <div class="hero-overlay"></div>
    <div class="container hero-content">
        <div class="hero-text">
            <h1 class="hero-title">Ensuring Public Safety Through Custody & Rehabilitation</h1>
            <p class="hero-subtitle">
                The Department of Corrections and Rehabilitation is committed to protecting communities,
                supporting rehabilitation, and facilitating successful reentry.
            </p>
            <div class="hero-buttons">
                <a href="#services" class="btn-hero primary">Our Services</a>
                <a href="index.php" class="btn-hero secondary">Staff Portal</a>
            </div>
        </div>
    </div>
</section>

<!-- Quick Access Cards -->
<section class="quick-access">
    <div class="container">
        <div class="quick-grid">
            <a href="https://forge.plebmasters.de/map?x=1859.0481281441864&y=2585.7537866600933&z=5&b=Realmap&o=" class="quick-card" target="_blank" rel="noopener noreferrer">
                <div class="quick-icon"><i class="fas fa-building"></i></div>
                <h3>Facilities</h3>
                <p>Find correctional facilities and locations</p>
                <span class="quick-arrow"><i class="fas fa-arrow-right"></i></span>
            </a>
            <a href="recruitment/index.php" class="quick-card">
                <div class="quick-icon"><i class="fas fa-briefcase"></i></div>
                <h3>Careers</h3>
                <p>Join our team as a peace officer</p>
                <span class="quick-arrow"><i class="fas fa-arrow-right"></i></span>
            </a>
        </div>
    </div>
</section>

<!-- Statistics Section -->
<section class="stats-section">
    <div class="container">
        <h2 class="section-title">Department Overview</h2>
        <div class="stats-grid">
            <div class="stat-box">
                <div class="stat-number">1</div>
                <div class="stat-label">Correctional Facilities</div>
            </div>
            <div class="stat-box">
                <div class="stat-number">82+</div>
                <div class="stat-label">Active Officer Members</div>
            </div>
            <div class="stat-box">
                <div class="stat-number">11</div>
                <div class="stat-label">Specialized Divisions</div>
            </div>
            <div class="stat-box">
                <div class="stat-number">24/7</div>
                <div class="stat-label">Operation & Security</div>
            </div>
        </div>
    </div>
</section>

<!-- Services Section -->
<section class="services-section" id="services">
    <div class="container">
        <h2 class="section-title">Services & Resources</h2>
        <div class="services-grid">
            <div class="service-card">
                <div class="service-icon"><i class="fa-solid fa-handcuffs"></i></i></div>
                <h3>Courthall Secure Services</h3>
                <p>A dedicated support service for families and friends of incarcerated individuals, providing clear guidance on visitation procedures, communication rules, and ways to maintain meaningful connections despite separation and restrictions..</p>
                <a href="https://discord.com/channels/1357345255728480356/1411447691745034382" class="service-link" target="_blank" rel="noopener noreferrer">Learn More <i class="fas fa-chevron-right"></i></a>
            </div>
            <div class="service-card">
                <div class="service-icon"><i class="fas fa-user-graduate"></i></div>
                <h3>Rehabilitation Programs</h3>
                <p>Educational, vocational, and therapeutic programs designed to support successful reintegration and reduce recidivism.</p>
                <a href="#" class="service-link" target="_blank" rel="noopener noreferrer">Explore Programs <i class="fas fa-chevron-right"></i></a>
            </div>
            <div class="service-card">
                <div class="service-icon"><i class="fas fa-clipboard-check"></i></div>
                <h3>Parole Services</h3>
                <p>Information about parole processes, supervision requirements, and community reentry support services.</p>
                <a href="https://discord.com/channels/1357345255728480356/1436750599994478592" class="service-link" target="_blank" rel="noopener noreferrer">Get Information <i class="fas fa-chevron-right"></i></a>
            </div>
           <!-- <div class="service-card">
                <div class="service-icon"><i class="fas fa-shield-alt"></i></div>
                <h3>Public Safety</h3>
                <p>Learn about our commitment to public safety through secure custody operations and evidence-based practices.</p>
                <a href="#" class="service-link">Read More <i class="fas fa-chevron-right"></i></a>
            </div>
            -->
           <!-- <div class="service-card">
                <div class="service-icon"><i class="fas fa-file-alt"></i></div>
                <h3>Reports & Data</h3>
                <p>Access population reports, research data, recidivism statistics, and transparency documents.</p>
                <a href="#" class="service-link">View Reports <i class="fas fa-chevron-right"></i></a>
            </div>-->
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="cta-section">
    <div class="container cta-content">
        <div class="cta-text">
            <h2><i class="fas fa-star-of-life"></i> Join the Department of Corrections</h2>
            <p>Make a difference in your community. Become a peace officer and help ensure public safety through professional custody and rehabilitation services.</p>
        </div>
        <div class="cta-button">
            <a href="recruitment/index.php" class="btn-cta">Explore Careers <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>
</section>

<!-- News & Updates -->
<section class="news-section">
    <div class="container">
        <h2 class="section-title">Recent Updates</h2>
        <div class="news-grid">
            <?php
            require_once __DIR__ . '/config/database.php';
            
            // Get active news ordered by display_order and date
            $news_result = $conn->query("
                SELECT title, content, news_date, link_url, link_text
                FROM news_updates
                WHERE is_active = 1
                ORDER BY display_order ASC, news_date DESC
                LIMIT 3
            ");
            
            if ($news_result && $news_result->num_rows > 0):
                while ($news = $news_result->fetch_assoc()):
            ?>
                <div class="news-card">
                    <div class="news-date"><?= date('M d, Y', strtotime($news['news_date'])) ?></div>
                    <h3><?= htmlspecialchars($news['title']) ?></h3>
                    <p><?= htmlspecialchars($news['content']) ?></p>
                    <a href="<?= htmlspecialchars($news['link_url']) ?>" class="news-link" <?= strpos($news['link_url'], 'http') === 0 ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
                        <?= htmlspecialchars($news['link_text']) ?> <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            <?php 
                endwhile;
            else:
                // No news in database - show empty state
            ?>
                <div class="news-card" style="grid-column: 1 / -1; text-align: center; padding: 60px 20px;">
                    <i class="fas fa-newspaper" style="font-size: 4em; color: #ccc; margin-bottom: 20px;"></i>
                    <h3 style="color: #666;">No Recent Updates</h3>
                    <p style="color: #999;">Check back later for news and announcements from the Department of Corrections.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="main-footer">
</footer>

<script>
// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            e.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
});

// Header scroll effect
window.addEventListener('scroll', function() {
    const header = document.querySelector('.main-header');
    if (window.scrollY > 50) {
        header.classList.add('scrolled');
    } else {
        header.classList.remove('scrolled');
    }
});
</script>

</body>
</html>
