<?php
// Kết nối MySQL dùng chung qua XacThuc/CauHinhDB.php
require_once __DIR__ . '/../../XacThuc/CauHinhDB.php';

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