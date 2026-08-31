<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? BASE_URL . '/admin/dashboard.php' : BASE_URL . '/employee/dashboard.php'));
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $employee_id = trim($_POST['employee_id'] ?? '');
    $department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
    $position = trim($_POST['position'] ?? '');

    if (strlen($full_name) < 2) {
        $error = 'Full name must be at least 2 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $empIdExists = false;
            if ($employee_id !== '') {
                if (!preg_match('/^EMP\d{3,}$/', $employee_id)) {
                    $error = 'Employee ID must follow the format EMP001.';
                } else {
                    $stmtEmp = $pdo->prepare("SELECT id FROM users WHERE employee_id = ?");
                    $stmtEmp->execute([$employee_id]);
                    if ($stmtEmp->fetch()) $empIdExists = true;
                }
            }
            if ($error !== '') {
                // If there is a format error, do nothing and display it
            } elseif ($empIdExists) {
                $error = 'An account with this Employee ID already exists.';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, employee_id, department_id, position, role) VALUES (?, ?, ?, ?, ?, ?, 'employee')");
                if ($stmt->execute([$full_name, $email, $hashed, $employee_id, $department_id, $position])) {
                    $success = 'Registration successful. You can now log in.';
                    $_POST = [];
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        }
    }
}

$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/auth.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="register-page">
    <div class="particles" id="particles"></div>
    <div class="auth-container">
        <div class="auth-card glass register-card">
            <div class="auth-header">
                <h1>Create Account</h1>
                <p>Join the enterprise task management system</p>
            </div>
            <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
            <form method="post" class="auth-form">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" placeholder="John Doe">
                </div>
                <div class="form-group">
                    <label for="employee_id">Employee ID</label>
                    <input type="text" id="employee_id" name="employee_id" value="<?= htmlspecialchars($_POST['employee_id'] ?? '') ?>" placeholder="e.g. EMP001" pattern="EMP\d{3,}" title="Must follow format EMP001">
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="john@company.com">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required minlength="6" placeholder="••••••••">
                </div>
                <div class="form-group">
                    <label for="position">Position</label>
                    <input type="text" id="position" name="position" value="<?= htmlspecialchars($_POST['position'] ?? '') ?>" placeholder="e.g. Developer">
                </div>
                <div class="form-group">
                    <label for="department_id">Department</label>
                    <select id="department_id" name="department_id" class="department-select" title="">
                        <option value="">— Select Department —</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['id'] ?>" <?= (isset($_POST['department_id']) && $_POST['department_id'] == $d['id']) ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Register</button>
            </form>
            <p class="auth-footer">Already have an account? <a href="<?= BASE_URL ?>/login.php">Log in</a></p>
        </div>
    </div>
    <script src="<?= BASE_URL ?>/assets/js/particles.js"></script>
    <script>
        const deptSelect = document.getElementById('department_id');
        if (deptSelect) {
            deptSelect.addEventListener('change', function() {
              var opt = this.options[this.selectedIndex];
              this.title = opt ? opt.text : '';
            });
            deptSelect.addEventListener('focus', function() {
              var opt = this.options[this.selectedIndex];
              this.title = opt ? opt.text : '';
            });
        }
    </script>
</body>
</html>
