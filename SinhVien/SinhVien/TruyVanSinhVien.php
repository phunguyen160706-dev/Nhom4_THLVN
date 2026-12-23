<?php
session_start();

require_once __DIR__ . '/../CauHinh/KetNoiCSDL.php';

// ----- Hàm tiện ích dùng cho trang sinh viên -----
if (!function_exists('t')) {
    // Chọn chuỗi theo ngôn ngữ: t('tiếng Việt', 'English')
    function t($vi, $en) {
        global $lang;
        return ($lang == 'vi') ? $vi : $en;
    }
}
if (!function_exists('h')) {
    function h($chuoi) {
        return htmlspecialchars((string)$chuoi, ENT_QUOTES, 'UTF-8');
    }
}

// "Ngon ngu" & "Menu"
$lang = (isset($_GET['lang']) && $_GET['lang'] === 'en') ? 'en' : 'vi';
$ds_menu  = ['thongtin', 'ctdt', 'tkb', 'lichthi', 'xemdiem'];
$chucnang = (isset($_GET['menu']) && in_array($_GET['menu'], $ds_menu, true)) ? $_GET['menu'] : '';

// Kiem tra "Dang Nhap"
if (!isset($_SESSION['users']) || ($_SESSION['users']['VaiTro'] ?? '') !== 'SinhVien') {
    header("Location: ../XacThuc/DangNhap.php");
    exit();
}

$masv = $_SESSION['users']['MaSV'];

// Tài khoản bị quản trị viên khóa khi đang đăng nhập -> đăng xuất ngay
if (!taiKhoanHoatDong($KetNoi, $masv)) {
    unset($_SESSION['users']);
    header("Location: ../XacThuc/DangNhap.php");
    exit();
}

// ===== NĂM HỌC / HỌC KỲ CỦA SINH VIÊN =====
// Chỉ liệt kê những học kỳ sinh viên thực sự có đăng ký (mới nhất trước)
$ky_dk = truyVan($KetNoi,
    "SELECT DISTINCT lhp.NamHoc, lhp.HocKy
     FROM DangKyHocPhan dk JOIN LopHocPhan lhp ON lhp.MaLHP = dk.MaLHP
     WHERE dk.MaSV = ? AND dk.TrangThai = 'DaDangKy'
     ORDER BY lhp.NamHoc DESC, lhp.HocKy DESC", [$masv]);

$ds_namhoc = array_values(array_unique(array_column($ky_dk, 'NamHoc')));
$ds_hocky  = array_values(array_unique(array_column($ky_dk, 'HocKy')));
sort($ds_hocky);

// Học kỳ đang học = học kỳ mới nhất đã đóng đăng ký (học kỳ đang mở đăng ký là kỳ sắp tới).
// Nếu chưa có thì lấy học kỳ mới nhất sinh viên đã đăng ký.
$ky_dang_hoc = truyVan($KetNoi,
    "SELECT DISTINCT lhp.NamHoc, lhp.HocKy
     FROM DangKyHocPhan dk JOIN LopHocPhan lhp ON lhp.MaLHP = dk.MaLHP
     WHERE dk.MaSV = ? AND dk.TrangThai = 'DaDangKy' AND lhp.MoDangKy = 0
     ORDER BY lhp.NamHoc DESC, lhp.HocKy DESC LIMIT 1", [$masv])[0] ?? ($ky_dk[0] ?? null);

// Bộ lọc năm học / học kỳ (học kỳ dạng 'HK1', 'HK2').
// Có tham số trên URL -> dùng đúng giá trị đó ("Tất cả" = rỗng).
// Chưa có tham số -> Thời khóa biểu mặc định xem học kỳ đang học, các mục khác xem tất cả.
if (isset($_GET['namhoc']) || isset($_GET['hocky'])) {
    $namhoc = trim($_GET['namhoc'] ?? '');
    $hocky  = trim($_GET['hocky'] ?? '');
} elseif ($chucnang === 'tkb' && $ky_dang_hoc) {
    $namhoc = $ky_dang_hoc['NamHoc'];
    $hocky  = $ky_dang_hoc['HocKy'];
} else {
    $namhoc = '';
    $hocky  = '';
}

$loc = '';
$ts  = [$masv];
if ($namhoc !== '') { $loc .= " AND lhp.NamHoc = ?"; $ts[] = $namhoc; }
if ($hocky !== '')  { $loc .= " AND lhp.HocKy = ?";  $ts[] = $hocky; }

// Lấy dữ liệu và escape sẵn để in ra HTML an toàn
function layDeIn($KetNoi, $sql, $ts) {
    return array_map(function ($d) {
        return array_map(function ($v) { return $v === null ? null : htmlspecialchars((string)$v); }, $d);
    }, truyVan($KetNoi, $sql, $ts));
}

$thongtin = null;
$ds_monhoc = $tkb = $lichthi = $diem = [];
$tk_loc = $tk_tl = ['gpa' => null, 'tc_dat' => 0];
$dang_loc = false;

// Các bảng nối chung: đăng ký -> lớp học phần -> học phần
$noi = "FROM DangKyHocPhan dk
        JOIN LopHocPhan lhp ON lhp.MaLHP = dk.MaLHP
        JOIN HocPhan hp ON hp.MaHP = lhp.MaHP";
$dk = "WHERE dk.MaSV = ? AND dk.TrangThai = 'DaDangKy' $loc";

if ($chucnang == 'thongtin') {
    // GioiTinh trả về 1/0, việc đổi sang Nam/Nữ (hoặc Male/Female) làm ở TrangSinhVien.php theo ngôn ngữ
    $thongtin = layDeIn($KetNoi,
        "SELECT sv.MaSV AS ma_sv, sv.HoTen AS ho_ten,
                DATE_FORMAT(sv.NgaySinh, '%d/%m/%Y') AS ngay_sinh,
                sv.GioiTinh AS gioi_tinh,
                k.TenKhoa AS khoa, n.TenNganh AS nganh, l.TenLop AS lop,
                CONCAT(l.NamNhapHoc, '–', l.NamNhapHoc + 4) AS khoa_hoc,
                sv.Email AS email, sv.SoDienThoai AS sdt, sv.DiaChi AS dia_chi
         FROM SinhVien sv
         JOIN LopSinhHoat l ON l.MaLop = sv.MaLop
         JOIN NganhHoc n ON n.MaNganh = sv.MaNganh
         JOIN Khoa k ON k.MaKhoa = n.MaKhoa
         WHERE sv.MaSV = ?", [$masv])[0] ?? null;
}

// Chương trình đào tạo theo ngành, kèm trạng thái của sinh viên.
// loai / trang_thai trả về mã (BatBuoc, TuChon, Dat, DangHoc, KhongDat, ChuaHoc); TrangSinhVien.php dịch theo ngôn ngữ.
if ($chucnang == 'ctdt') {
    $ds_monhoc = layDeIn($KetNoi,
        "SELECT hp.MaHP AS ma_mon, hp.TenHP AS ten_mon, hp.SoTinChi AS tin_chi,
                CONCAT('HK', c.HocKyDuKien) AS hoc_ky,
                c.LoaiHP AS loai,
                CASE
                  WHEN SUM(d.KetQua = 'Dat') > 0 THEN 'Dat'
                  WHEN SUM(dk.MaDK IS NOT NULL AND d.MaDiem IS NULL) > 0 THEN 'DangHoc'
                  WHEN SUM(d.KetQua = 'ChuaDat') > 0 THEN 'KhongDat'
                  ELSE 'ChuaHoc'
                END AS trang_thai
         FROM SinhVien sv
         JOIN ChuongTrinhDaoTao c ON c.MaNganh = sv.MaNganh
         JOIN HocPhan hp ON hp.MaHP = c.MaHP
         LEFT JOIN LopHocPhan lhp ON lhp.MaHP = hp.MaHP
         LEFT JOIN DangKyHocPhan dk ON dk.MaLHP = lhp.MaLHP AND dk.MaSV = sv.MaSV AND dk.TrangThai = 'DaDangKy'
         LEFT JOIN Diem d ON d.MaDK = dk.MaDK AND d.TrangThaiCongBo = 'DaCongBo'
         WHERE sv.MaSV = ?
         GROUP BY hp.MaHP, hp.TenHP, hp.SoTinChi, c.HocKyDuKien, c.LoaiHP
         ORDER BY c.HocKyDuKien, hp.MaHP", [$masv]);
}

if ($chucnang == 'tkb') {
    $tkb = layDeIn($KetNoi,
        "SELECT lhp.MaLHP AS ma_lhp, t.Thu AS thu_so,
                CONCAT(t.TietBatDau, '–', t.TietBatDau + t.SoTiet - 1) AS tiet,
                hp.TenHP AS ten_mon, hp.SoTinChi AS tin_chi,
                CONCAT(lhp.HocKy, ' (', lhp.NamHoc, ')') AS hoc_ky,
                t.PhongHoc AS phong, gv.HoTen AS giang_vien
         $noi
         LEFT JOIN ThoiKhoaBieu t ON t.MaLHP = lhp.MaLHP
         LEFT JOIN GiangVien gv ON gv.MaGV = lhp.MaGV
         $dk
         ORDER BY lhp.NamHoc, lhp.HocKy,
                  FIELD(t.Thu,'Thứ 2','Thứ 3','Thứ 4','Thứ 5','Thứ 6','Thứ 7','Chủ nhật'), t.TietBatDau", $ts);
}

// LICH THI: LICH THI SAP THI SE DUOC UU TIEN XEP LEN TRUOC
// con_lai = SO NGAY CON LAI DE THI
if ($chucnang == 'lichthi') {
    $lichthi = layDeIn($KetNoi,
        "SELECT hp.TenHP AS ten_mon, lhp.MaLHP AS ma_lhp,
                DATE_FORMAT(lt.NgayThi, '%d/%m/%Y') AS ngay_thi,
                TIME_FORMAT(lt.GioBatDau, '%H:%i') AS gio,
                (TIME_TO_SEC(lt.GioKetThuc) - TIME_TO_SEC(lt.GioBatDau)) DIV 60 AS thoi_luong,
                lt.PhongThi AS phong, lt.HinhThucThi AS hinh_thuc,
                DATEDIFF(lt.NgayThi, CURDATE()) AS con_lai
         $noi
         JOIN LichThi lt ON lt.MaLHP = lhp.MaLHP
         $dk
         ORDER BY (lt.NgayThi < CURDATE()),
                  ABS(DATEDIFF(lt.NgayThi, CURDATE())),
                  lt.GioBatDau", $ts);
}

// LAY DIEM DA CONG BO
function layDiem($KetNoi, $noi, $dk_sql, $ts) {
    return layDeIn($KetNoi,
        "SELECT hp.MaHP AS ma_hp, hp.TenHP AS ten_mon, hp.SoTinChi AS tin_chi,
                CONCAT(lhp.HocKy, ' (', lhp.NamHoc, ')') AS hoc_ky,
                d.DiemChuyenCan AS chuyen_can, d.DiemGiuaKy AS giua_ky,
                d.DiemQuaTrinh AS qua_trinh, d.DiemThi AS cuoi_ky,
                d.DiemTongKet AS diem_tb, d.KetQua AS ket_qua
         $noi
         LEFT JOIN Diem d ON d.MaDK = dk.MaDK AND d.TrangThaiCongBo = 'DaCongBo'
         $dk_sql
         ORDER BY lhp.NamHoc, lhp.HocKy, hp.TenHP", $ts);
}

// CHI HIEN DIEM QUAN TRI VIEN DA CONG BO
if ($chucnang == 'xemdiem') {
    $dang_loc = ($namhoc !== '' || $hocky !== '');
    $diem     = layDiem($KetNoi, $noi, $dk, $ts);

    // DIEM TRUNG BINH TICH LUY = TOAN BO CAC HOC KY
    $diem_tl = $dang_loc
        ? layDiem($KetNoi, $noi, "WHERE dk.MaSV = ? AND dk.TrangThai = 'DaDangKy'", [$masv])
        : $diem;

    $tk_loc = tongHopDiem($diem, false);     // PHAM VI DANG XEM
    $tk_tl  = tongHopDiem($diem_tl, true);   // DIEM TICH LUY (CHI LAY MON DA DAT)
}
?>