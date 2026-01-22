<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Institution - institutions Portal</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #1a2332 0%, #2c3e50 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #fff;
        }

        .container {
            max-width: 1000px;
            width: 100%;
            text-align: center;
        }

        .header {
            margin-bottom: 60px;
            animation: fadeInDown 0.8s ease;
        }

        .header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: #fff;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .header p {
            font-size: 1.2rem;
            color: #b8c5d6;
            font-weight: 400;
        }

        .institutions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
            margin-top: 40px;
        }

        .institution-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 50px 30px;
            border: 2px solid rgba(255, 255, 255, 0.1);
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
            display: block;
            animation: fadeInUp 0.8s ease;
        }

        .institution-card:hover {
            transform: translateY(-10px);
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
        }

        .institution-logo {
            width: 200px;
            height: 200px;
            margin: 0 auto 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .institution-card:hover .institution-logo {
            background: rgba(255, 255, 255, 1);
            transform: scale(1.05);
        }

        .institution-logo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .institution-name {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: #fff;
        }

        .institution-description {
            font-size: 1rem;
            color: #b8c5d6;
            line-height: 1.6;
        }

        .arrow {
            display: inline-block;
            margin-left: 10px;
            transition: transform 0.3s ease;
        }

        .institution-card:hover .arrow {
            transform: translateX(5px);
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            .header h1 {
                font-size: 2rem;
            }

            .header p {
                font-size: 1rem;
            }

            .institutions {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .institution-card {
                padding: 40px 20px;
            }

            .institution-logo {
                width: 150px;
                height: 150px;
            }

            .institution-name {
                font-size: 1.5rem;
            }
        }

        .footer {
            margin-top: 60px;
            color: #7a8a9e;
            font-size: 0.9rem;
            animation: fadeInUp 1s ease;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏛️ institutions Portal</h1>
            <p>Instansi mana yang ingin Anda masuk?</p>
        </div>

        <div class="institutions">
            <!-- Department of Corrections -->
            <a href="/doc/welcome" class="institution-card">
                <div class="institution-logo">
                    <img src="https://r2.fivemanage.com/g5ca8Lg0Gu8aQs0cJrPw6/px5MQO1aR8IF.png" alt="Department of Corrections Logo">
                </div>
                <div class="institution-name">
                    Department of Corrections
                    <span class="arrow">→</span>
                </div>
                <div class="institution-description">
                    Internal forum and case management system for correctional officers and administration staff.
                </div>
            </a>

            <!-- Department of Justice -->
            <a href="/doj/" class="institution-card">
                <div class="institution-logo">
                    <img src="https://r2.fivemanage.com/g5ca8Lg0Gu8aQs0cJrPw6/0ilfzskxo9KO.png" alt="Department of Justice Logo">
                </div>
                <div class="institution-name">
                    Department of Justice
                    <span class="arrow">→</span>
                </div>
                <div class="institution-description">
                    Legal case management and documentation system for prosecutors, judges, and legal staff.
                </div>
            </a>

            <!-- Medic iMe -->
            <a href="https://medicalcenterime.my.id/" class="institution-card">
                <div class="institution-logo">
                    <img src="https://medicalcenterime.my.id/images/logo_ems.webp" alt="Medic iMe Logo">
                </div>
                <div class="institution-name">
                    Medic iMe
                    <span class="arrow">→</span>
                </div>
                <div class="institution-description">
                    Medical center management system for emergency services, healthcare staff, and patient administration.
                </div>
            </a>
        </div>

        <div class="footer">
            <p>&copy; 2025 institutions Portal iMe. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
