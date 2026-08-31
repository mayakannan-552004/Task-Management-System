<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

// If already logged in, we could redirect, but let's show the landing page
// and change the "Login" button to "Dashboard"
$isLoggedIn = isLoggedIn();
$role = $isLoggedIn ? $_SESSION['role'] : null;
$dashboardUrl = $isLoggedIn ? ($role === 'admin' ? BASE_URL . '/admin/dashboard.php' : BASE_URL . '/employee/dashboard.php') : '#';

// Redirection is handled by auth.php or the header links now
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WorkFlow | Ultimate Employee Management System</title>
    <meta name="description" content="Streamline your workforce with WorkFlow. Premium employee tracking, task management, and payroll automation.">
    

    <!-- Styles -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/landing.css">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- Transparent Navbar -->
    <nav>
        <a href="#" class="logo">
            <i class="fas fa-layer-group"></i> WorkFlow
        </a>
        
        <div class="nav-links">
            <a href="<?= BASE_URL ?>/">Home</a>
            <a href="#about">About Us</a>
            <a href="#features">Features</a>
            <a href="#contact">Contact</a>
            <?php if (!$isLoggedIn): ?>
                <a href="<?= BASE_URL ?>/login.php">Login</a>
            <?php endif; ?>
        </div>

        <div class="login-container">
            <?php if ($isLoggedIn): ?>
                <a href="<?= $dashboardUrl ?>" class="btn-login">Dashboard</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/login.php" class="btn-login">System Login</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- 3D Animated Background -->
    <div class="particles-bg" id="particles"></div>
    <style>
        .particles-bg {
            position: fixed;
            inset: 0;
            z-index: -1;
            pointer-events: none;
            background: radial-gradient(circle at 50% 10%, #1e293b 0%, #0f172a 100%);
        }
    </style>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container hero-content">
            <h1 class="reveal">Elevate Your Team's <br><span style="color: var(--primary);">Productivity</span>.</h1>
            <p class="reveal" style="transition-delay: 0.2s;">The all-in-one platform for modern workforce management. Streamline attendance, tasks, and payroll with beautiful simplicity.</p>
            <div class="hero-btns reveal" style="transition-delay: 0.4s;">
                <a href="<?= BASE_URL ?>/register.php" class="btn-primary">Get Started Today</a>
                <a href="#features" class="btn-secondary">Explore Features</a>
            </div>
        </div>
    </section>

    <!-- About Us Section -->
    <section class="about" id="about">
        <div class="container">
            <div class="about-flex">
                <div class="about-content reveal">
                    <span class="badge">Our Mission</span>
                    <h2>Empowering Teams with <br><span>Seamless Technology</span></h2>
                    <p>WorkFlow was born from a simple idea: that managing a workforce shouldn't be the hardest part of running a business. We've built a platform that combines power with simplicity, allowing you to focus on what matters most—your people.</p>
                    <ul class="about-list">
                        <li><i class="fas fa-check-circle"></i> Precision Attendance Tracking</li>
                        <li><i class="fas fa-check-circle"></i> Dynamic Task Allocation</li>
                        <li><i class="fas fa-check-circle"></i> Automated Payroll Systems</li>
                    </ul>
                </div>
                <div class="about-image reveal" style="transition-delay: 0.2s;">
                    <div class="image-wrapper">
                        <img src="https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=800&q=80" alt="Team Collaboration">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="features">
        <div class="container">
            <div class="section-header reveal">
                <h2>Powerful Features</h2>
                <p>Everything you need to manage your workforce effectively.</p>
            </div>
            
            <div class="features-grid">
                <div class="feature-card reveal" style="transition-delay: 0.1s;">
                    <i class="fas fa-clock feature-icon"></i>
                    <h3>Smart Attendance</h3>
                    <p>Track employee hours with automated check-ins. Monitor punctuality and attendance patterns in real-time.</p>
                </div>
                
                <div class="feature-card reveal" style="transition-delay: 0.2s;">
                    <i class="fas fa-tasks feature-icon"></i>
                    <h3>Task Management</h3>
                    <p>Assign tasks, set deadlines, and track progress. Collaborative tools that keep your team focused and organized.</p>
                </div>
                
                <div class="feature-card reveal" style="transition-delay: 0.3s;">
                    <i class="fas fa-chart-line feature-icon"></i>
                    <h3>Insightful Reports</h3>
                    <p>Gain deep insights into team performance with visual data charts and comprehensive administrative reports.</p>
                </div>
                
                <div class="feature-card reveal" style="transition-delay: 0.4s;">
                    <i class="fas fa-money-check-alt feature-icon"></i>
                    <h3>Payroll & Leave</h3>
                    <p>Automate salary calculations and manage leave requests effortlessly. Integrated payroll processing at your fingertips.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact" id="contact">
        <div class="container">
            <div class="contact-content reveal text-center">
                <h2>Get In Touch</h2>
                <p>Have questions about our platform? Our team is here to help you optimize your workforce.</p>
                <div class="info-items-row">
                    <div class="info-item-card">
                        <i class="fas fa-envelope"></i>
                        <h4>Email Us</h4>
                        <p>support@workflow.com</p>
                    </div>
                    <div class="info-item-card">
                        <i class="fas fa-phone"></i>
                        <h4>Call Us</h4>
                        <p>+1 (555) 000-WORK</p>
                    </div>
                    <div class="info-item-card">
                        <i class="fas fa-location-dot"></i>
                        <h4>Visit Us</h4>
                        <p>123 Business Ave, Tech City</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <a href="#" class="footer-logo">
                <i class="fas fa-layer-group"></i> WorkFlow
            </a>
            <div class="footer-links">
                <a href="#">About Us</a>
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
                <a href="#">Contact Support</a>
            </div>
            <p class="copyright">&copy; <?= date('Y') ?> WorkFlow Enterprise. All rights reserved.</p>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="<?= BASE_URL ?>/assets/js/particles.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/landing.js"></script>
</body>
</html>
