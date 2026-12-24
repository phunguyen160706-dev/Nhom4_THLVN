<?php
// === QUY CHE DIEM (SE SUA O DAY NEU NHA TRUONG THAY DOI) ===
define('DIEM_DAT', 4.0);                           // DIEM TONG KET TOI THIEU (HE 10)
define('MON_KHONG_TINH_GPA', ['DC101', 'DC107']);  // GIAO DUC THE CHAT KHONG TINH VAOF DIEM TB

define('TOI_DA_TIN_CHI', 15);                      // TIN CHI TOI DA MOI HOC KY

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $KetNoi = mysqli_connect("localhost", "root", "", "database");
    mysqli_set_charset($KetNoi, "utf8mb4");
} catch (mysqli_sql_exception $e) {
    error_log("Kết nối CSDL thất bại: " . $e->getMessage());
    die("Không kết nối được cơ sở dữ liệu.");
}

function truyVan($KetNoi, $sql, $thamSo = []) {
    $st = mysqli_prepare($KetNoi, $sql);
    if ($thamSo) mysqli_stmt_bind_param($st, str_repeat('s', count($thamSo)), ...$thamSo);
    mysqli_stmt_execute($st);
    return mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);
}

// DANG NHAP BANG TAI KHOAN MAT KHAU
function xacThucSinhVien($KetNoi, $dinhDanh, $matKhau) {
    $ds = truyVan($KetNoi,
        "SELECT sv.MaSV, sv.HoTen, tk.MaTK, tk.VaiTro, tk.MatKhauTK
         FROM TaiKhoan tk JOIN SinhVien sv ON sv.MaTK = tk.MaTK
         WHERE (tk.TenDangNhap = ? OR sv.MaSV = ?)
           AND tk.VaiTro = 'SinhVien' AND tk.TrangThai = 'HoatDong'
         LIMIT 1", [$dinhDanh, $dinhDanh]);
    if (!$ds) return null;
    $luu = $ds[0]['MatKhauTK'];
    $dung = !empty(password_get_info($luu)['algo'])
        ? password_verify($matKhau, $luu) : hash_equals($luu, $matKhau);
    if (!$dung) return null;
    unset($ds[0]['MatKhauTK']);
    return $ds[0];
}

// KTR TAI KHOAN SINH VIEN CON HOAT DONG KHONG
function taiKhoanHoatDong($KetNoi, $masv) {
    $ds = truyVan($KetNoi,
        "SELECT 1 FROM SinhVien sv JOIN TaiKhoan tk ON tk.MaTK = sv.MaTK
         WHERE sv.MaSV = ? AND tk.VaiTro = 'SinhVien' AND tk.TrangThai = 'HoatDong'", [$masv]);
    return !empty($ds);
}

//=== TONG HOP DIEM TRUNG BINH ===
function tongHopDiem($rows, $chi_dat) {
    $moi = [];
    foreach ($rows as $d) {
        if ($d['diem_tb'] === null) continue;   // điểm chưa công bố
        $moi[$d['ma_hp']] = $d;                 // lần sau ghi đè lần trước
    }
    $tong = 0.0; $tc = 0; $tc_dat = 0;
    foreach ($moi as $ma => $d) {
        $dat = ($d['ket_qua'] === 'Dat');
        if ($dat) $tc_dat += $d['tin_chi'];
        if (in_array($ma, MON_KHONG_TINH_GPA, true)) continue;
        if ($chi_dat && !$dat) continue;
        $tong += $d['diem_tb'] * $d['tin_chi'];
        $tc   += $d['tin_chi'];
    }
    return ['gpa' => ($tc > 0) ? $tong / $tc : null, 'tc_dat' => $tc_dat];
}