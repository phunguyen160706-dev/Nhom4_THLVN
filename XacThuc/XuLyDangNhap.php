<?php
// DangNhapController: xử lý nghiệp vụ đăng nhập chung cho Admin và SinhVien
require_once __DIR__ . '/../SinhVien/CauHinh/KetNoiCSDL.php';

class DangNhapController {
    // Trả về mảng thông tin tài khoản nếu đúng, null nếu sai hoặc bị khóa.
    // Đăng nhập bằng TenDangNhap (Admin/SinhVien) hoặc MaSV (SinhVien).
    public function xacThuc(string $dinhDanh, string $matKhau): ?array {
        global $KetNoi;
        $ds = truyVan(
            $KetNoi,
            "SELECT tk.MaTK, tk.TenDangNhap, tk.VaiTro, tk.MatKhauTK, sv.MaSV, sv.HoTen
             FROM TaiKhoan tk
             LEFT JOIN SinhVien sv ON sv.MaTK = tk.MaTK
             WHERE (tk.TenDangNhap = ? OR sv.MaSV = ?)
               AND tk.TrangThai = 'HoatDong'
             LIMIT 1",
            [$dinhDanh, $dinhDanh]
        );

        if (!$ds) {
            return null;
        }

        $tk = $ds[0];
        $luu = $tk['MatKhauTK'];
        $dung = !empty(password_get_info($luu)['algo'])
            ? password_verify($matKhau, $luu)
            : hash_equals($luu, $matKhau);

        if (!$dung) {
            return null;
        }

        unset($tk['MatKhauTK']);
        return $tk;
    }

    // Tạo phiên làm việc đúng theo VaiTro ('Admin' hoặc 'SinhVien')
    public function taoPhien(array $tk): void {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        session_regenerate_id(true);
        $_SESSION['users'] = [
            'VaiTro'      => $tk['VaiTro'],
            'MaTK'        => $tk['MaTK'],
            'TenDangNhap' => $tk['TenDangNhap'],
            'MaSV'        => $tk['MaSV'] ?? null,
            'HoTen'       => $tk['HoTen'] ?? $tk['TenDangNhap'],
        ];
    }

    // Trả về trang đích theo vai trò
    public function layTrangDich(string $vaiTro): string {
        if ($vaiTro === 'Admin') {
            return '../TrangQuanTriVien/index.php';
        }
        return '../SinhVien/SinhVien/TrangSinhVien.php';
    }
}