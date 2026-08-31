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
            if ($user['role'] !== 'admin') {
                $error = 'This login is for administrators only.';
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
                
                header('Location: ' . BASE_URL . '/admin/dashboard.php');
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
    <title>Admin Login | WorkFlow</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/auth.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="admin-login-page">
    <div class="particles" id="particles"></div>
    <div class="auth-container">
        <div class="auth-card glass">
            <div class="auth-header">
                <i class="fas fa-user-shield admin-icon"></i>
                <h1>Admin Portal</h1>
                <p>Secure Administrative Access</p>
            </div>
            <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <form method="post" class="auth-form">
                <div class="form-group">
                    <label for="email">Admin Email</label>
                    <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="admin@company.com">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="••••••••">
                </div>
                <button type="submit" class="btn btn-primary btn-block">Log In to Dashboard</button>
            </form>
            <p class="auth-footer"><a href="<?= BASE_URL ?>/login.php"><i class="fas fa-arrow-left"></i> Back to System Login</a></p>
        </div>
    </div>
    <script src="<?= BASE_URL ?>/assets/js/particles.js"></script>
    <style>
        .admin-login-page {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
        }
        .admin-icon {
            font-size: 3rem;
            color: #6366f1;
            margin-bottom: 1rem;
            display: block;
        }
        .auth-card {
            border-top: 4px solid #6366f1;
        }
    </style>
</body>
</html>
