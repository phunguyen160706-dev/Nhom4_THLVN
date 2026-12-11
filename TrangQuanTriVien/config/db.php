<?php
// Kết nối MySQL bằng PDO (an toàn, hỗ trợ Prepared Statements & UTF-8)
$DB_HOST = 'localhost';
$DB_NAME = 'quanlydaotao';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Không thể kết nối cơ sở dữ liệu: ' . htmlspecialchars($e->getMessage()));
}

function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function tinh_diem_tong_ket(float $cc, float $gk, float $ck): float {
    return round($cc * 0.2 + $gk * 0.3 + $ck * 0.5, 2);
}

function xep_loai_diem(float $tk): array {
    if ($tk >= 8.5) return ['A', true];
    if ($tk >= 8.0) return ['B+', true];
    if ($tk >= 7.0) return ['B', true];
    if ($tk >= 6.5) return ['C+', true];
    if ($tk >= 5.5) return ['C', true];
    if ($tk >= 5.0) return ['D+', true];
    if ($tk >= 4.0) return ['D', true];
    return ['F', false];
}
