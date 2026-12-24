<?php
// Cấu hình kết nối CSDL dùng chung qua XacThuc/CauHinhDB.php
require_once __DIR__ . '/../../XacThuc/CauHinhDB.php';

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

//=== TONG HOP DIEM TRUNG BINH ===
function tongHopDiem($rows, $chi_dat) {
    $moi = [];
    foreach ($rows as $d) {
        if ($d['diem_tb'] === null) continue;
        $moi[$d['ma_hp']] = $d;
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