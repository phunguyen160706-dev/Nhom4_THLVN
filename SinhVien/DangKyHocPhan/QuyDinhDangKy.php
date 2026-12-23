<?php
// ===== DÙNG CHUNG CHO CÁC TRANG ĐĂNG KÝ HỌC PHẦN =====
session_start();

// ----- Cấu hình -----
define('TOI_DA_TIN_CHI', 15);   // số tín chỉ tối đa được đăng ký trong 1 học kỳ

require_once __DIR__ . '/../CauHinh/KetNoiCSDL.php';

// ----- Ngôn ngữ (chỉ nhận vi hoặc en) -----
$lang = (isset($_GET['lang']) && $_GET['lang'] === 'en') ? 'en' : 'vi';

// Chọn chuỗi theo ngôn ngữ: t('tiếng Việt', 'English')
function t($vi, $en) {
    global $lang;
    return ($lang == 'vi') ? $vi : $en;
}

// Escape dữ liệu trước khi in ra HTML
function h($chuoi) {
    return htmlspecialchars((string)$chuoi, ENT_QUOTES, 'UTF-8');
}

// ----- Chống CSRF cho form đăng ký / hủy -----
function csrfDKHP() {
    if (empty($_SESSION['csrf_dkhp'])) {
        $_SESSION['csrf_dkhp'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_dkhp'];
}

function csrfDKHPHopLe() {
    return isset($_POST['csrf'], $_SESSION['csrf_dkhp'])
        && hash_equals($_SESSION['csrf_dkhp'], (string)$_POST['csrf']);
}

// Gắn lịch học và lịch thi vào từng lớp (một lớp có thể học nhiều buổi)
function ganLich($KetNoi, $ds) {
    foreach ($ds as $i => $lop) {
        $ds[$i]['lich'] = truyVan($KetNoi,
            "SELECT Thu, TietBatDau, TietBatDau + SoTiet - 1 AS TietKetThuc, PhongHoc
             FROM ThoiKhoaBieu WHERE MaLHP = ?", [$lop['MaLHP']]);
        $ds[$i]['thi'] = truyVan($KetNoi,
            "SELECT NgayThi, GioBatDau, GioKetThuc FROM LichThi WHERE MaLHP = ?", [$lop['MaLHP']]);
    }
    return $ds;
}

// Các lớp sinh viên đã đăng ký. KetQua chỉ có khi điểm đã công bố
function layLopDaDangKy($KetNoi, $masv) {
    return ganLich($KetNoi, truyVan($KetNoi,
        "SELECT lhp.MaLHP, lhp.MaHP AS MaMH, lhp.HocKy, lhp.NamHoc, lhp.MoDangKy,
                hp.TenHP AS TenMH, hp.SoTinChi, d.MaDiem,
                IF(d.TrangThaiCongBo = 'DaCongBo', d.KetQua, NULL) AS KetQua
         FROM DangKyHocPhan dk
         JOIN LopHocPhan lhp ON lhp.MaLHP = dk.MaLHP
         JOIN HocPhan hp ON hp.MaHP = lhp.MaHP
         LEFT JOIN Diem d ON d.MaDK = dk.MaDK
         WHERE dk.MaSV = ? AND dk.TrangThai = 'DaDangKy'", [$masv]));
}

// Hai danh sách buổi học có trùng thứ + tiết không
function trungBuoi($a, $b) {
    foreach ($a as $x) foreach ($b as $y) {
        if ($x['Thu'] === $y['Thu'] && $x['TietBatDau'] <= $y['TietKetThuc']
            && $x['TietKetThuc'] >= $y['TietBatDau']) return true;
    }
    return false;
}

// Hai danh sách lịch thi có trùng ngày + giờ không
function trungThi($a, $b) {
    foreach ($a as $x) foreach ($b as $y) {
        if ($x['NgayThi'] === $y['NgayThi'] && $x['GioBatDau'] < $y['GioKetThuc']
            && $x['GioKetThuc'] > $y['GioBatDau']) return true;
    }
    return false;
}

// In một cột (Thu, Phong...) của tất cả các buổi
function cotLich($lich, $loai) {
    $kq = [];
    foreach ($lich as $b) {
        if ($loai === 'thu')      $kq[] = h(tenThu($b['Thu']));
        elseif ($loai === 'tiet') $kq[] = h($b['TietBatDau'] . '–' . $b['TietKetThuc']);
        else                      $kq[] = h($b['PhongHoc']);
    }
    return $kq ? implode('<br>', $kq) : '–';
}

function tenThu($thu) {
    $en = ['Thứ 2'=>'Monday','Thứ 3'=>'Tuesday','Thứ 4'=>'Wednesday','Thứ 5'=>'Thursday',
           'Thứ 6'=>'Friday','Thứ 7'=>'Saturday','Chủ nhật'=>'Sunday'];
    return t($thu, $en[$thu] ?? $thu);
}

// ===== KIỂM TRA MỘT LỚP CÓ ĐĂNG KÝ ĐƯỢC KHÔNG =====
// Trả về [mã_lỗi, thông_tin_thêm]; mã_lỗi = null nghĩa là đăng ký được.
//   da_dk      : lớp này đã đăng ký rồi
//   trung_mon  : đã đăng ký môn này (trừ khi lần học trước đã có điểm công bố và chưa đạt)
//   trung_lich : trùng thứ + tiết với lớp đã đăng ký CÙNG học kỳ
//   trung_thi  : trùng ngày + giờ thi với lớp đã đăng ký CÙNG học kỳ
//   vuot_tc    : cộng thêm lớp này sẽ vượt TOI_DA_TIN_CHI của học kỳ
//   het_cho    : lớp đã đủ sĩ số
function kiemTraDangKy($lop, $da_dk) {
    $tc_ky      = 0;      // tổng tín chỉ đã đăng ký trong cùng học kỳ
    $trung_lich = null;   // mã lớp bị trùng lịch học (nếu có)
    $trung_thi  = null;   // mã lớp bị trùng lịch thi (nếu có)

    foreach ($da_dk as $x) {
        if ($x['MaLHP'] == $lop['MaLHP']) {
            return ['da_dk', null];
        }
        if ($x['MaMH'] == $lop['MaMH'] && $x['KetQua'] !== 'ChuaDat') {
            return ['trung_mon', null];
        }

        $cung_ky = ($x['HocKy'] == $lop['HocKy'] && $x['NamHoc'] == $lop['NamHoc']);
        if ($cung_ky) {
            $tc_ky += $x['SoTinChi'];

            if ($trung_lich === null && trungBuoi($x['lich'], $lop['lich'])) {
                $trung_lich = $x['MaLHP'];
            }
            if ($trung_thi === null && trungThi($x['thi'], $lop['thi'])) {
                $trung_thi = $x['MaLHP'];
            }
        }
    }

    if ($trung_lich !== null) {
        return ['trung_lich', $trung_lich];
    }
    if ($trung_thi !== null) {
        return ['trung_thi', $trung_thi];
    }
    if ($tc_ky + $lop['SoTinChi'] > TOI_DA_TIN_CHI) {
        return ['vuot_tc', $tc_ky];
    }
    if ($lop['SiSo'] >= $lop['SiSoToiDa']) {
        return ['het_cho', null];
    }
    return [null, null];
}

// Câu thông báo tương ứng với mã lỗi ở trên
function thongBaoLoi($ma, $them) {
    switch ($ma) {
        case 'da_dk':
            return t('Bạn đã đăng ký lớp này rồi.', 'You already registered this class.');
        case 'trung_mon':
            return t('Bạn đã đăng ký môn này rồi.', 'You already registered this subject.');
        case 'het_cho':
            return t('Lớp đã đủ sĩ số.', 'This class is full.');
        case 'trung_lich':
            return t("Trùng lịch học với lớp $them.", "Schedule conflict with class $them.");
        case 'trung_thi':
            return t("Trùng lịch thi với lớp $them.", "Exam schedule conflict with class $them.");
        case 'vuot_tc':
            return t("Vượt quá " . TOI_DA_TIN_CHI . " tín chỉ/học kỳ (đã đăng ký $them tín chỉ).",
                     "Exceeds " . TOI_DA_TIN_CHI . " credits per semester ($them already registered).");
    }
    return '';
}

// Nhãn ngắn hiển thị trên nút của từng lớp không đăng ký được
function nhanLoi($ma) {
    switch ($ma) {
        case 'trung_lich': return t('Trùng lịch', 'Conflict');
        case 'trung_thi':  return t('Trùng lịch thi', 'Exam conflict');
        case 'het_cho':    return t('Hết chỗ', 'Full');
        case 'vuot_tc':    return t('Vượt tín chỉ', 'Over limit');
    }
    return '';
}