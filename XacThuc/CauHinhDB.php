<?php
// Cấu hình kết nối CSDL dùng chung cho XacThuc, TrangQuanTriVien và TrangSinhVien
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'database');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');

if (!defined('DIEM_DAT')) define('DIEM_DAT', 4.0);
if (!defined('MON_KHONG_TINH_GPA')) define('MON_KHONG_TINH_GPA', ['DC101', 'DC107']);
if (!defined('TOI_DA_TIN_CHI')) define('TOI_DA_TIN_CHI', 15);

if (!isset($pdo) || !($pdo instanceof PDO)) {
    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    } catch (PDOException $e) {
        error_log('Kết nối PDO thất bại: ' . $e->getMessage());
        die('Không thể kết nối cơ sở dữ liệu.');
    }
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
if (!isset($KetNoi) || !($KetNoi instanceof mysqli)) {
    try {
        $KetNoi = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        mysqli_set_charset($KetNoi, 'utf8mb4');
    } catch (mysqli_sql_exception $e) {
        error_log('Kết nối MySQLi thất bại: ' . $e->getMessage());
        die('Không kết nối được cơ sở dữ liệu.');
    }
}

if (!function_exists('truyVan')) {
    function truyVan($KetNoi, $sql, $thamSo = []) {
        $st = mysqli_prepare($KetNoi, $sql);
        if ($thamSo) mysqli_stmt_bind_param($st, str_repeat('s', count($thamSo)), ...$thamSo);
        mysqli_stmt_execute($st);
        return mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);
    }
}

if (!function_exists('taiKhoanHoatDong')) {
    function taiKhoanHoatDong($KetNoi, $masv) {
        $ds = truyVan(
            $KetNoi,
            "SELECT 1 FROM SinhVien sv JOIN TaiKhoan tk ON tk.MaTK = sv.MaTK
             WHERE sv.MaSV = ? AND tk.VaiTro = 'SinhVien' AND tk.TrangThai = 'HoatDong'",
            [$masv]
        );
        return !empty($ds);
    }
}