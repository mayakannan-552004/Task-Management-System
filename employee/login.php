<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
    } else {
        header('Location: ' . BASE_URL . '/employee/dashboard.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT id, full_name, email, password, role, department_id, avatar, position, employee_id FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            if ($user['role'] === 'admin') {
                $error = 'This login is for employees only. Please use the Admin Portal.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['department_id'] = $user['department_id'];
                $_SESSION['employee_id'] = $user['employee_id'] ?? '';
                $_SESSION['user_position'] = $user['position'] ?? '';
                $_SESSION['user_avatar'] = $user['avatar'] ?? null;
                
                // Auto-mark attendance for employees
                $today = date('Y-m-d');
                $stmt = $pdo->prepare("SELECT id, status FROM attendance WHERE user_id = ? AND date = ?");
                $stmt->execute([$user['id'], $today]);
                $attendance = $stmt->fetch();
                
                if (!$attendance) {
                    // Create new present record with default checkout 6 hours after login
                    $stmt = $pdo->prepare("INSERT INTO attendance (user_id, date, status, check_in, check_out, notes) VALUES (?, ?, 'present', CURTIME(), DATE_ADD(CURTIME(), INTERVAL 6 HOUR), 'Auto-marked on login')");
                    $stmt->execute([$user['id'], $today]);
                } elseif ($attendance['status'] === 'absent') {
                    // Update existing absent record to present with 6-hour default checkout
                    $stmt = $pdo->prepare("UPDATE attendance SET status = 'present', check_in = CURTIME(), check_out = DATE_ADD(CURTIME(), INTERVAL 6 HOUR), notes = 'Marked present via login' WHERE id = ?");
                    $stmt->execute([$attendance['id']]);
                }
                
                header('Location: ' . BASE_URL . '/employee/dashboard.php');
                exit;
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Login | WorkFlow</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/auth.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="employee-login-page">
    <div class="particles" id="particles"></div>
    <div class="auth-container">
        <div class="auth-card glass">
            <div class="auth-header">
                <i class="fas fa-user-friends employee-icon"></i>
                <h1>Welcome Back</h1>
                <p>Sign in to your dashboard</p>
            </div>
            <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <form method="post" class="auth-form">
                <div class="form-group">
                    <label for="email">Work Email</label>
                    <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="you@company.com">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="••••••••">
                </div>
                <button type="submit" class="btn btn-primary btn-block">Sign In</button>
            </form>
            <p class="auth-footer">Don't have an account? <a href="<?= BASE_URL ?>/register.php">Register</a> | <a href="<?= BASE_URL ?>/login.php">Back</a></p>
        </div>
    </div>
    <script src="<?= BASE_URL ?>/assets/js/particles.js"></script>
    <style>
        .employee-login-page {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
        }
        .employee-icon {
            font-size: 3rem;
            color: #6366f1;
            margin-bottom: 1rem;
            display: block;
        }
        .auth-card {
            border-top: 4px solid #10b981;
        }
        .btn-primary {
            background: #10b981;
        }
        .btn-primary:hover {
            background: #059669;
        }
    </style>
</body>
</html>
