<?php
// DangNhapController: xử lý nghiệp vụ đăng nhập cho lớp biên DangNhapUI (login.php)
require_once __DIR__ . '/../CauHinh/KetNoiCSDL.php';

class DangNhapController {
    // Trả về mảng thông tin tài khoản nếu đúng, null nếu sai.
    // Đăng nhập bằng tên đăng nhập hoặc mã sinh viên; tài khoản bị khóa không vào được.
    public function xacThuc(string $dinhDanh, string $matKhau): ?array {
        global $KetNoi;
        return xacThucSinhVien($KetNoi, $dinhDanh, $matKhau);
    }

    // Tạo phiên: trang sinh viên yêu cầu có VaiTro = 'SinhVien' và MaSV
    public function taoPhien(array $tk): void {
        session_regenerate_id(true);
        $_SESSION['users'] = [
            'VaiTro' => 'SinhVien',
            'MaTK'   => $tk['MaTK'],
            'MaSV'   => $tk['MaSV'],
            'HoTen'  => $tk['HoTen'],
        ];
    }
}
