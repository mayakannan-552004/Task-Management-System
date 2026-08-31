<?php
/**
 * Run check - open in browser to verify app can run
 * Example: http://localhost/employee/check.php or http://localhost:8080/employee/check.php
 */
ob_start();
ini_set('display_errors', 0);
$ok = true;
$msg = [];

if (!extension_loaded('pdo_mysql')) {
    $ok = false;
    $msg[] = 'FAIL: PHP PDO MySQL extension not loaded. Enable it in php.ini.';
} else {
    $msg[] = 'OK: PDO MySQL';
}

if (!extension_loaded('session')) {
    $ok = false;
    $msg[] = 'FAIL: PHP session extension not loaded.';
} else {
    $msg[] = 'OK: Session';
}

$configFile = __DIR__ . '/config/config.php';
if (!is_readable($configFile)) {
    $ok = false;
    $msg[] = 'FAIL: config/config.php not found or not readable.';
} else {
    $msg[] = 'OK: Config file';
}

$dbFile = __DIR__ . '/config/database.php';
if (!is_readable($dbFile)) {
    $ok = false;
    $msg[] = 'FAIL: config/database.php not found.';
} else {
    require_once $configFile;
    require_once $dbFile;
    try {
        $pdo->query('SELECT 1');
        $msg[] = 'OK: Database connection';
        $tables = ['users', 'departments', 'tasks', 'attendance', 'payroll'];
        foreach ($tables as $t) {
            $pdo->query("SELECT 1 FROM `$t` LIMIT 1");
            $msg[] = "OK: Table $t";
        }
    } catch (Exception $e) {
        $ok = false;
        $msg[] = 'FAIL: Database - ' . $e->getMessage();
        $msg[] = 'Import database.sql in phpMyAdmin.';
    }
}

ob_end_clean();
header('Content-Type: text/plain; charset=utf-8');

echo $ok ? "ALL CHECKS PASSED.\n\n" : "SOME CHECKS FAILED.\n\n";
echo implode("\n", $msg);
echo "\n\nBASE_URL = " . (defined('BASE_URL') ? BASE_URL : '(not set)');
echo "\n\nIf all OK, open: " . (defined('BASE_URL') && BASE_URL ? BASE_URL . '/' : '/') . "login.php";
if (!$ok) {
    echo "\n\nFix the failures above, then try again.";
}
echo "\n";
