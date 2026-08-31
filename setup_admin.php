<?php
/**
 * One-time setup: Set admin password to Admin@123
 * Run once then delete this file.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$email = 'admin@company.com';
$password = 'Admin@123';
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ? AND role = 'admin'");
$stmt->execute([$hash, $email]);

echo $stmt->rowCount() ? "Admin password updated. Login: $email / $password" : "Admin not found.";
?>
