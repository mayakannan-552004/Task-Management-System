<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['avatar'])) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded.']);
    exit;
}

$uid = (int)$_SESSION['user_id'];
$file = $_FILES['avatar'];
$allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$maxSize = 2 * 1024 * 1024; // 2 MB

if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Upload error.']);
    exit;
}
if (!in_array($file['type'], $allowed, true)) {
    echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, GIF, WebP allowed.']);
    exit;
}
if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'Max size 2 MB.']);
    exit;
}

$dir = dirname(__DIR__) . '/uploads/avatars';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

$ext = pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'jpg';
if (!in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
    $ext = 'jpg';
}
$filename = 'user_' . $uid . '_' . time() . '.' . $ext;
$path = $dir . '/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $path)) {
    echo json_encode(['success' => false, 'message' => 'Failed to save file.']);
    exit;
}

// Delete old avatar file if exists
$stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
$stmt->execute([$uid]);
$row = $stmt->fetch();
if (!empty($row['avatar'])) {
    $oldPath = $dir . '/' . $row['avatar'];
    if (is_file($oldPath)) {
        @unlink($oldPath);
    }
}

$pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?")->execute([$filename, $uid]);
$_SESSION['user_avatar'] = $filename;

$url = (BASE_URL ?: '') . '/uploads/avatars/' . $filename;
echo json_encode(['success' => true, 'message' => 'Photo updated.', 'avatar' => $filename, 'url' => $url]);
