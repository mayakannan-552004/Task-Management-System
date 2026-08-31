<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/auth.php';

if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? BASE_URL . '/admin/dashboard.php' : BASE_URL . '/employee/dashboard.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | WorkFlow Portal</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/auth.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .auth-card {
            max-width: 600px;
            width: 95%;
        }
        .login-options {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-top: 2rem;
        }
        .login-option {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 1rem;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
            text-decoration: none;
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .login-option:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-5px);
            border-color: var(--primary);
        }
        .login-option i {
            font-size: 3rem;
            margin-bottom: 1.5rem;
        }
        .admin-opt i { color: #6366f1; }
        .employee-opt i { color: #10b981; }
        
        .login-option h3 {
            margin-bottom: 0.5rem;
            font-size: 1.25rem;
        }
        .login-option p {
            font-size: 0.9rem;
            opacity: 0.7;
        }
        
        @media (max-width: 480px) {
            .login-options {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="particles" id="particles"></div>
    <div class="auth-container">
        <div class="auth-card glass">
            <div class="auth-header">
                <h1>WorkFlow Portal</h1>
                <p>Select your login type to continue</p>
            </div>
            
            <div class="login-options">
                <a href="<?= BASE_URL ?>/admin/login.php" class="login-option admin-opt">
                    <i class="fas fa-user-shield"></i>
                    <h3>Admin Login</h3>
                    <p>Manage employees and system settings</p>
                </a>
                
                <a href="<?= BASE_URL ?>/employee/login.php" class="login-option employee-opt">
                    <i class="fas fa-user-friends"></i>
                    <h3>Employee Login</h3>
                    <p>View tasks, attendance, and profile</p>
                </a>
            </div>
            
            <div style="margin-top: 2.5rem; text-align: center;">
                <p class="auth-footer">Need an account? <a href="<?= BASE_URL ?>/register.php">Register here</a></p>
            </div>
        </div>
    </div>
    <script src="<?= BASE_URL ?>/assets/js/particles.js"></script>
</body>
</html>

