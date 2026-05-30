<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

$sessionPath = __DIR__ . '/../storage/sessions';
if (!is_dir($sessionPath)) {
    mkdir($sessionPath, 0775, true);
}
if (is_writable($sessionPath)) {
    session_save_path($sessionPath);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

$pdo = null;
$dbError = null;

try {
    $pdo = getConnection();
} catch (Throwable $exception) {
    $dbError = $exception->getMessage();
}
