<?php
/**
 * One-time setup: Set admin password to Admin@123
 * Run once after importing database.sql, then delete or restrict access.
 */
define('VMS_INIT', true);
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/Database.php';

$defaultPassword = 'Admin@123';
$pdo = Database::getInstance();
$hash = password_hash($defaultPassword, PASSWORD_DEFAULT);
$stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE username = ?');
$stmt->execute([$hash, 'admin']);
echo "Admin password set to: " . $defaultPassword . "\n";
echo "Change it after first login in production.\n";
