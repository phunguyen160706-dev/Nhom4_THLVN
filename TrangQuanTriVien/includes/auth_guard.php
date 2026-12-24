<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentUser = $_SESSION['users'] ?? null;
if (!$currentUser || ($currentUser['VaiTro'] ?? '') !== 'Admin') {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $loginUrl = (substr($scriptDir, -8) === '/modules')
        ? '../../XacThuc/DangNhap.php'
        : '../XacThuc/DangNhap.php';
    header('Location: ' . $loginUrl);
    exit;
}

if (!function_exists('e')) {
    function e($val): string {
        return htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
    }
}