<?php
// about.php
// Department of Corrections - About Page
// Professional information page for DOC
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>About Department of Corrections & Rehabilitation</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Learn about the Department of Corrections & Rehabilitation - Our mission, values, and commitment to public safety and rehabilitation.">
    <link rel="icon" type="image/png" href="https://r2.fivemanage.com/g5ca8Lg0Gu8aQs0cJrPw6/px5MQO1aR8IF.png">
    <link rel="stylesheet" href="assets/css/stylee.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .about-header {
            background-image: url('https://r2.fivemanage.com/g5ca8Lg0Gu8aQs0cJrPw6/Uv3xobpAiuHh.png');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            position: relative;
            color: white;
            padding: 80px 0;
            text-align: center;
            margin-bottom: 50px;
        }
        
        .about-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(29, 99, 29, 0.154) 0%, rgba(37, 160, 37, 0.88) 100%);
            z-index: 1;
        }
        
        .about-header > .container {
            position: relative;
            z-index: 2;
        }
        
        .about-header h1 {
            font-size: 3em;
            margin-bottom: 20px;
            font-weight: 700;
        }
        
        .about-header p {
            font-size: 1.3em;
            opacity: 0.95;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .about-section {
            margin-bottom: 60px;
        }
        
        .about-section h2 {
            font-size: 2.2em;
            color: #1e3a8a;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 3px solid #10b981;
        }
        
        .about-section p {
            font-size: 1.05em;
            line-height: 1.8;
            color: #374151;
            margin-bottom: 20px;
        }
        
        .about-section ul {
            list-style: none;
            padding: 0;
        }
        
        .about-section ul li {
            margin-bottom: 15px;
            padding-left: 30px;
            position: relative;
            font-size: 1.05em;
            color: #374151;
            line-height: 1.6;
        }
        
        .about-section ul li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #3b82f6;
            font-weight: bold;
            font-size: 1.2em;
        }
        
        .mission-vision-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 60px;
        }
        
        .mission-card {
            background: #f3f4f6;
            padding: 40px;
            border-radius: 10px;
            border-left: 5px solid #10b981;
        }
        
        .mission-card h3 {
            color: #1e3a8a;
            font-size: 1.5em;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .mission-card p {
            color: #374151;
            line-height: 1.8;
            font-size: 1.05em;
        }
        
        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-bottom: 60px;
        }
        
        .value-box {
            background: white;
            border: 2px solid #e5e7eb;
            padding: 30px;
            border-radius: 8px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .value-box:hover {
            border-color: #10b981;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.15);
        }
        
        .value-box i {
            font-size: 2.5em;
            color: #3b82f6;
            margin-bottom: 15px;
        }
        
        .value-box h4 {
            color: #1e3a8a;
            font-size: 1.3em;
            margin-bottom: 10px;
        }
        
        .value-box p {
            color: #6b7280;
            font-size: 0.95em;
            line-height: 1.6;
        }
        
        .timeline {
            position: relative;
            padding: 20px 0;
        }
        
        .timeline-item {
            display: flex;
            gap: 30px;
            margin-bottom: 40px;
            position: relative;
        }
        
        .timeline-item:not(:last-child):after {
            content: "";
            position: absolute;
            left: 15px;
            top: 50px;
            width: 2px;
            height: 100px;
            background: #10b981;
        }
        
        .timeline-dot {
            width: 32px;
            height: 32px;
            background: #10b981;
            border-radius: 50%;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            margin-top: 5px;
        }
        
        .timeline-content h4 {
            color: #1e3a8a;
            font-size: 1.2em;
            margin-bottom: 8px;
        }
        
        .timeline-content p {
            color: #6b7280;
            margin-bottom: 5px;
        }
        
        .timeline-content .timeline-date {
            color: #3b82f6;
            font-weight: 600;
            font-size: 0.9em;
        }
        
        .team-section {
            background: #f9fafb;
            padding: 50px 0;
            margin: 60px 0;
            border-radius: 10px;
        }
        
        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
        }
        
        .team-card {
            background: white;
            padding: 30px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }
        
        .team-card i {
            font-size: 3em;
            color: #3b82f6;
            margin-bottom: 15px;
        }
        
        .team-card h4 {
            color: #1e3a8a;
            font-size: 1.1em;
            margin-bottom: 8px;
        }
        
        .team-card p {
            color: #6b7280;
            font-size: 0.9em;
        }
        
        .info-banner {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            color: white;
            padding: 40px;
            border-radius: 10px;
            margin-top: 60px;
            text-align: center;
        }
        
        .info-banner h3 {
            font-size: 1.5em;
            margin-bottom: 15px;
        }
        
        .info-banner p {
            color: rgba(255, 255, 255, 0.95);
            font-size: 1.05em;
            line-height: 1.6;
        }
        
        .stats-section {
            background: #f9fafb;
            padding: 50px 0;
            margin: 60px 0;
        }
        
        @media (max-width: 768px) {
            .mission-vision-grid {
                grid-template-columns: 1fr;
            }
            
            .about-header h1 {
                font-size: 2em;
            }
            
            .timeline-item {
                gap: 20px;
            }
        }
    </style>
</head>
<body>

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
                <li><a href="welcome.php">Home</a></li>
                <li><a href="about.php" class="active">About DOC</a></li>
                <li><a href="recruitment/results.php">Recruitment Result</a></li>
                <li><a href="welcome.php#services">Services & Resources</a></li>
                <li><a href="index.php" class="staff-login"><i class="fas fa-user-shield"></i> Staff Portal</a></li>
            </ul>
        </nav>
    </div>
</header>

<!-- About Hero Section -->
<section class="about-header">
    <div class="container">
        <h1>About the Department of Corrections</h1>
        <p>Committed to public safety, rehabilitation, and the successful reintegration of individuals into society</p>
    </div>
</section>

<!-- Main Content -->
<div class="container">
    
    <!-- Overview Section -->
    <section class="about-section">
        <h2><i class="fas fa-info-circle"></i> Our Organization</h2>
        <p>
            The Department of Corrections & Rehabilitation (DOC) is a dedicated law enforcement agency established 
            on <strong>September 1st, 2025</strong> by the <strong>Department of Justice (DOJ)</strong> to manage and 
            oversee correctional facilities, maintain public safety, and provide rehabilitation services to incarcerated 
            individuals within San Andreas.
        </p>
        <p>
            As a key component of the criminal justice system, the Department of Corrections operates with the dual mandate 
            of secure custody and offender rehabilitation. We work in partnership with other law enforcement agencies, 
            the judiciary, and community organizations to fulfill our mission of protecting the public and facilitating 
            successful reentry into society.
        </p>
    </section>

    <!-- Mission & Vision -->
    <section class="about-section">
        <h2><i class="fas fa-target"></i> Mission & Vision</h2>
        <div class="mission-vision-grid">
            <div class="mission-card">
                <h3>Our Mission</h3>
                <p>
                    To ensure public safety through secure custody of inmates, provide evidence-based rehabilitation 
                    programs, and support successful community reintegration. We are committed to operating with 
                    professionalism, integrity, and respect for human dignity.
                </p>
            </div>
            <div class="mission-card">
                <h3>Our Vision</h3>
                <p>
                    To be a model correctional system recognized for innovative rehabilitation programs, staff excellence, 
                    and measurable reductions in recidivism. We envision correctional facilities that are secure, 
                    humane, and instrumental in transforming lives.
                </p>
            </div>
        </div>
    </section>

    <!-- Core Values -->
    <section class="about-section">
        <h2> Core Values</h2>
        <div class="values-grid">
            <div class="value-box">
                <i class="fas fa-shield-alt"></i>
                <h4>Security</h4>
                <p>Maintaining safe, secure facilities and communities through professional custody operations and vigilant security protocols.</p>
            </div>
            <div class="value-box">
                <i class="fas fa-lightbulb"></i>
                <h4>Rehabilitation</h4>
                <p>Providing evidence-based programs that address root causes of criminal behavior and support positive change.</p>
            </div>
            <div class="value-box">
                <i class="fas fa-handshake"></i>
                <h4>Respect</h4>
                <p>Treating all individuals with dignity and respect while maintaining firm and fair discipline.</p>
            </div>
            <div class="value-box">
                <i class="fas fa-balance-scale"></i>
                <h4>Accountability</h4>
                <p>Taking responsibility for our actions and maintaining transparency in all operations and decisions.</p>
            </div>
            <div class="value-box">
                <i class="fas fa-users"></i>
                <h4>Collaboration</h4>
                <p>Working together with staff, partners, and community organizations toward shared public safety goals.</p>
            </div>
            <div class="value-box">
                <i class="fas fa-graduation-cap"></i>
                <h4>Integrity</h4>
                <p>Operating with honesty, ethical conduct, and commitment to the highest professional standards.</p>
            </div>
        </div>
    </section>

    <!-- History & Establishment -->
    <section class="about-section">
        <h2><i class="fas fa-history"></i> Our History</h2>
        <div class="timeline">
            <div class="timeline-item">
                <div class="timeline-dot">1</div>
                <div class="timeline-content">
                    <h4>Establishment</h4>
                    <p class="timeline-date">September 1, 2025</p>
                    <p>
                        The Department of Corrections & Rehabilitation is established by the Department of Justice (DOJ) 
                        as a key pillar of San Andreas' criminal justice system. DOC and DOJ are created simultaneously to 
                        work in coordination, with DOC focusing on corrections and rehabilitation while DOJ oversees broader 
                        justice matters and policy.
                    </p>
                </div>
            </div>
            <div class="timeline-item">
                <div class="timeline-dot">2</div>
                <div class="timeline-content">
                    <h4>Infrastructure Development</h4>
                    <p class="timeline-date">September 2025 - Present</p>
                    <p>
                        Establishment of state-of-the-art correctional facilities with modern security infrastructure, 
                        and rehabilitation program spaces to ensure safe and humane custody operations.
                    </p>
                </div>
            </div>
            <div class="timeline-item">
                <div class="timeline-dot">3</div>
                <div class="timeline-content">
                    <h4>Staff Recruitment & Training</h4>
                    <p class="timeline-date">October 2025 - Present</p>
                    <p>
                        Recruitment of qualified correctional officers, counselors, and administrative 
                        personnel through rigorous selection and comprehensive training programs.
                    </p>
                </div>
            </div>
            <div class="timeline-item">
                <div class="timeline-dot">4</div>
                <div class="timeline-content">
                    <h4>Program Implementation</h4>
                    <p class="timeline-date">January 2026 - Present</p>
                    <p>
                        Launch of comprehensive rehabilitation programs including educational services, vocational training, 
                        mental health services, and reentry support initiatives to reduce recidivism and support successful 
                        community reintegration.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Leadership Structure -->
    <section class="about-section">
        <h2><i class="fas fa-sitemap"></i> Organizational Structure</h2>
        <p>
            The Department of Corrections operates under a hierarchical command structure with clear chains of responsibility. 
            Our organization includes the following key divisions:
        </p>
        <ul>
            <li><strong>HR Division</strong> - Personnel management, recruitment, hiring, and employee relations</li>
            <li><strong>Operation Division</strong> - Daily facility operations, logistics, and administrative support</li>
            <li><strong>CTD (Correctional Tactical Division)</strong> - Tactical enforcement, security operations, and specialized responses</li>
            <li><strong>IA (Internal Affairs) Division</strong> - Compliance monitoring, integrity investigations, and professional accountability</li>
            <li><strong>Recruitment & Selection</strong> - Officer recruitment, candidate assessment, and hiring coordination</li>
            <li><strong>Records & Documentation</strong> - Parole management, incident reporting, and official records maintenance</li>
        </ul>
    </section>

    <!-- Team Section -->
    <section class="team-section">
        <div class="container">
            <h2 style="text-align: center; color: #1e3a8a; margin-bottom: 50px; font-size: 2.2em;">
                <i class="fas fa-people-group"></i> Our Divisions
            </h2>
            <div class="team-grid">
                <div class="team-card">
                    <i class="fas fa-users"></i>
                    <h4>HR Division</h4>
                    <p>Personnel management and recruitment</p>
                </div>
                <div class="team-card">
                    <i class="fas fa-gears"></i>
                    <h4>Operation Division</h4>
                    <p>Facility operations and administration</p>
                </div>
                <div class="team-card">
                    <i class="fas fa-shield-alt"></i>
                    <h4>CTD Division</h4>
                    <p>Tactical enforcement and security operations</p>
                </div>
                <div class="team-card">
                    <i class="fas fa-search"></i>
                    <h4>IA Division</h4>
                    <p>Compliance and integrity investigations</p>
                </div>
                <div class="team-card">
                    <i class="fas fa-briefcase"></i>
                    <h4>Recruitment</h4>
                    <p>Officer recruitment and selection</p>
                </div>
                <div class="team-card">
                    <i class="fas fa-file-alt"></i>
                    <h4>Records & Documentation</h4>
                    <p>Parole and incident records management</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Commitment Section -->
    <section class="about-section">
        <h2><i class="fas fa-compass"></i> Our Commitment</h2>
        <p>
            The Department of Corrections is committed to advancing public safety while upholding the constitutional rights 
            and human dignity of those in our custody. We recognize that successful corrections require:
        </p>
        <ul>
            <li>Secure facilities that maintain public safety and inmate security</li>
            <li>Evidence-based rehabilitation programs that address criminogenic needs</li>
            <li>Professional, well-trained staff who conduct themselves with integrity</li>
            <li>Humane treatment and respect for the rights of incarcerated individuals</li>
            <li>Partnerships with justice system agencies and community organizations</li>
            <li>Data-driven practices and continuous improvement</li>
            <li>Support for successful reentry and reduction of recidivism</li>
        </ul>
    </section>

    <!-- Call to Action Banner -->
    <div class="info-banner">
        <h3><i class="fas fa-star"></i> Be Part of Our Mission</h3>
        <p>
            Join the Department of Corrections as a peace officer and make a meaningful difference in your community. 
            We're actively recruiting dedicated professionals committed to public safety and rehabilitation.
        </p>
        <a href="recruitment/index.php" style="color: white; text-decoration: none; font-weight: 600;">
            Explore Career Opportunities <i class="fas fa-arrow-right"></i>
        </a>
    </div>

</div>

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
