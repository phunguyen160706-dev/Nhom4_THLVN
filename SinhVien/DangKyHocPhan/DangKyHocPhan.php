<?php
require_once __DIR__ . '/QuyDinhDangKy.php';

// Dùng chung phiên đăng nhập của trang sinh viên; tài khoản bị khóa thì đăng xuất
if (($_SESSION['users']['VaiTro'] ?? '') !== 'SinhVien'
    || !taiKhoanHoatDong($KetNoi, $_SESSION['users']['MaSV'])) {
    unset($_SESSION['users']);
    header('Location: ../XacThuc/DangNhap.php');
    exit();
}

$masv  = $_SESSION['users']['MaSV'];
$hoten = $_SESSION['users']['HoTen'];

// ===== BỘ LỌC NĂM HỌC / HỌC KỲ =====
$namhoc = isset($_GET['namhoc']) ? trim($_GET['namhoc']) : '';
$hocky  = isset($_GET['hocky'])  ? trim($_GET['hocky']) : '';

$tham_so = ['lang' => $lang];
if ($namhoc !== '') $tham_so['namhoc'] = $namhoc;
if ($hocky !== '')  $tham_so['hocky']  = $hocky;
$qs = http_build_query($tham_so);   // giữ nguyên bộ lọc sau khi bấm Đăng ký

// Chỉ lấy lớp đang mở đăng ký và có trong chương trình đào tạo của ngành
$sqlLop = "SELECT lhp.MaLHP, lhp.MaHP AS MaMH, lhp.HocKy, lhp.NamHoc, lhp.SiSoToiDa,
                  hp.TenHP AS TenMH, hp.SoTinChi, gv.HoTen AS GiangVien,
                  (SELECT COUNT(*) FROM DangKyHocPhan x
                   WHERE x.MaLHP = lhp.MaLHP AND x.TrangThai = 'DaDangKy') AS SiSo
           FROM LopHocPhan lhp
           JOIN HocPhan hp ON hp.MaHP = lhp.MaHP
           JOIN ChuongTrinhDaoTao c ON c.MaHP = lhp.MaHP
           JOIN SinhVien sv ON sv.MaNganh = c.MaNganh AND sv.MaSV = ?
           LEFT JOIN GiangVien gv ON gv.MaGV = lhp.MaGV
           WHERE lhp.MoDangKy = 1";

$ds_mo     = truyVan($KetNoi, $sqlLop, [$masv]);
$ds_namhoc = array_unique(array_column($ds_mo, 'NamHoc'));
$ds_hocky  = array_unique(array_column($ds_mo, 'HocKy'));

// ===== XỬ LÝ BẤM "HỦY" =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['huy_malhp'])) {
    $huy  = trim($_POST['huy_malhp']);
    $msg  = t('Không thể hủy lớp này.', 'Cannot cancel this class.');
    $loai = 'loi';

    if (!csrfDKHPHopLe()) {
        $_SESSION['dkhp_tb']      = t('Phiên làm việc đã hết hạn, vui lòng thử lại.', 'Session expired, please try again.');
        $_SESSION['dkhp_tb_loai'] = 'loi';
        header("Location: DangKyHocPhan.php?" . $qs);
        exit();
    }

    // Kiểm tra ở phía server: lớp phải thuộc về sinh viên này và chưa có điểm
    foreach (layLopDaDangKy($KetNoi, $masv) as $x) {
        if ($x['MaLHP'] !== $huy) continue;

        // Chỉ hủy khi lớp còn mở đăng ký và quản trị viên chưa nhập điểm
        if ($x['MaDiem'] !== null || !$x['MoDangKy']) {
            $msg = t('Lớp đã đóng đăng ký hoặc đã có điểm, không thể hủy.', 'This class is closed or graded.');
            break;
        }
        try {
            // Hủy mềm: giữ lại dòng đăng ký (đổi trạng thái) để không mất lịch sử
            $st = mysqli_prepare($KetNoi, "UPDATE DangKyHocPhan SET TrangThai = 'DaHuy' WHERE MaSV = ? AND MaLHP = ? AND TrangThai = 'DaDangKy'");
            mysqli_stmt_bind_param($st, "ss", $masv, $huy);
            if (mysqli_stmt_execute($st)) {
                $msg  = t("Đã hủy lớp $huy.", "Class $huy cancelled.");
                $loai = 'ok';
            }
        } catch (mysqli_sql_exception $e) {
            $msg = t('Không thể hủy, vui lòng thử lại.', 'Cancellation failed, please try again.');
        }
        break;
    }

    $_SESSION['dkhp_tb']      = $msg;
    $_SESSION['dkhp_tb_loai'] = $loai;
    header("Location: DangKyHocPhan.php?" . $qs);
    exit();
}

// ===== XỬ LÝ BẤM "ĐĂNG KÝ" =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['malhp'])) {
    $malhp = trim($_POST['malhp']);
    $msg   = '';
    $loai  = 'loi';

    if (!csrfDKHPHopLe()) {
        $_SESSION['dkhp_tb']      = t('Phiên làm việc đã hết hạn, vui lòng thử lại.', 'Session expired, please try again.');
        $_SESSION['dkhp_tb_loai'] = 'loi';
        header("Location: DangKyHocPhan.php?" . $qs);
        exit();
    }

    // Transaction + khóa dòng: hai người bấm cùng lúc không làm lớp vượt sĩ số
    try {
        mysqli_begin_transaction($KetNoi);
        truyVan($KetNoi, "SELECT MaSV FROM SinhVien WHERE MaSV = ? FOR UPDATE", [$masv]);
        truyVan($KetNoi, "SELECT MaLHP FROM LopHocPhan WHERE MaLHP = ? FOR UPDATE", [$malhp]);
        $lop = ganLich($KetNoi, truyVan($KetNoi, "$sqlLop AND lhp.MaLHP = ?", [$masv, $malhp]));

        if (!$lop) {
            $msg = t('Lớp không tồn tại hoặc chưa mở đăng ký.', 'Class not found or not open.');
        } else {
            list($ma_loi, $them) = kiemTraDangKy($lop[0], layLopDaDangKy($KetNoi, $masv));
            if ($ma_loi !== null) {
                $msg = thongBaoLoi($ma_loi, $them);
            } else {
                $st = mysqli_prepare($KetNoi,
                    "INSERT INTO DangKyHocPhan (MaSV, MaLHP, NgayDangKy) VALUES (?, ?, CURDATE())
                     ON DUPLICATE KEY UPDATE TrangThai = 'DaDangKy', NgayDangKy = CURDATE()");
                mysqli_stmt_bind_param($st, "ss", $masv, $malhp);
                mysqli_stmt_execute($st);
                $msg  = t("Đăng ký thành công lớp $malhp!", "Registered class $malhp successfully!");
                $loai = 'ok';
            }
        }
        mysqli_commit($KetNoi);
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($KetNoi);
        $msg  = t('Không thể đăng ký, vui lòng thử lại.', 'Registration failed, please try again.');
        $loai = 'loi';
    }

    // Lưu thông báo rồi chuyển trang để F5 không gửi lại form
    $_SESSION['dkhp_tb']      = $msg;
    $_SESSION['dkhp_tb_loai'] = $loai;
    header("Location: DangKyHocPhan.php?" . $qs);
    exit();
}
// Thông báo kết quả
$thongbao = '';
$loai_tb  = '';
if (isset($_SESSION['dkhp_tb'])) {
    $thongbao = $_SESSION['dkhp_tb'];
    $loai_tb  = $_SESSION['dkhp_tb_loai'];
    unset($_SESSION['dkhp_tb'], $_SESSION['dkhp_tb_loai']);
}

// Danh sách lớp đang mở, áp dụng bộ lọc
$ds_hien = array_filter($ds_mo, function ($r) use ($namhoc, $hocky) {
    return ($namhoc === '' || $r['NamHoc'] === $namhoc) && ($hocky === '' || $r['HocKy'] === $hocky);
});

$da_dk   = layLopDaDangKy($KetNoi, $masv);
$ds_lop  = [];   // các lớp được hiển thị
$ky_list = [];   // các học kỳ xuất hiện (để tính tín chỉ đã đăng ký)
$ky_vuot = [];   // các học kỳ có lớp bị chặn do vượt tín chỉ

if ($ds_hien) {
    foreach (ganLich($KetNoi, $ds_hien) as $row) {
        $ky = $row['HocKy'] . ' (' . $row['NamHoc'] . ')';
        $ky_list[$ky] = ['HocKy' => $row['HocKy'], 'NamHoc' => $row['NamHoc']];

        list($ma_loi, $them) = kiemTraDangKy($row, $da_dk);

        // Lớp đã có trên thời khóa biểu (hoặc cùng môn) thì không hiển thị
        if ($ma_loi === 'da_dk' || $ma_loi === 'trung_mon') continue;

        // Học kỳ có lớp bị chặn vì vượt tín chỉ -> hiện khung hủy học phần
        if ($ma_loi === 'vuot_tc') {
            $ky_vuot[$row['HocKy'] . '|' . $row['NamHoc']] = true;
        }

        $row['ma_loi'] = $ma_loi;   // null = đăng ký được
        $row['them']   = $them;
        $ds_lop[]      = $row;
    }
}

?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo t('Đăng Ký Học Phần', 'Course Registration'); ?></title>
  <link rel="stylesheet" href="../GiaoDien/TrangSinhVien.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

  <!-- HEADER -->
  <header>
    <div class="header-left">
      <div>
        <div class="ten-truong-vi">ĐĂNG KÝ HỌC PHẦN</div>
        <div class="ten-truong-en"><?php echo t('Hệ thống dành cho sinh viên', 'Student Training Management'); ?></div>
      </div>
    </div>

    <div class="co-nuoc">
      <a href="?<?php echo h(http_build_query(array_merge($tham_so, ['lang' => 'vi']))); ?>" class="<?php echo ($lang == 'vi') ? 'active' : ''; ?>">
        <img src="../HinhAnh/CoVietNam.png" alt="VN">
      </a>
      <a href="?<?php echo h(http_build_query(array_merge($tham_so, ['lang' => 'en']))); ?>" class="<?php echo ($lang == 'en') ? 'active' : ''; ?>">
        <img src="../HinhAnh/CoAnh.png" alt="EN">
      </a>
    </div>
  </header>

  <!-- NAVBAR -->
  <nav>
    <span class="chao">
      <?php echo t('Xin chào', 'Hello'); ?>, <b><?php echo h($hoten); ?></b> (<?php echo h($masv); ?>)
    </span>

    <!-- THANH LỌC NĂM HỌC / HỌC KỲ -->
    <form method="get" class="loc-hoc-ky">
      <input type="hidden" name="lang" value="<?php echo $lang; ?>">

      <span><?php echo t('Năm học', 'Year'); ?>:</span>
      <select name="namhoc" onchange="this.form.submit()">
        <option value=""><?php echo t('Tất cả', 'All'); ?></option>
        <?php foreach ($ds_namhoc as $nh): ?>
          <option value="<?php echo h($nh); ?>" <?php echo ($namhoc === $nh) ? 'selected' : ''; ?>>
            <?php echo h($nh); ?>
          </option>
        <?php endforeach; ?>
      </select>

      <span><?php echo t('Học kỳ', 'Semester'); ?>:</span>
      <select name="hocky" onchange="this.form.submit()">
        <option value=""><?php echo t('Tất cả', 'All'); ?></option>
        <?php foreach ($ds_hocky as $hk): ?>
          <option value="<?php echo h($hk); ?>" <?php echo ($hocky === $hk) ? 'selected' : ''; ?>>
            <?php echo h($hk); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </form>

    <div class="nav-phai">
      <a href="../SinhVien/TrangSinhVien.php?lang=<?php echo $lang; ?>" class="nut-phu">
        <i class="fa-solid fa-house"></i>
        <?php echo t('Trang sinh viên', 'Student page'); ?>
      </a>

      <!-- NÚT ĐĂNG XUẤT -->
      <a href="../XacThuc/DangXuat.php" class="dang-xuat"
         onclick="return confirm('<?php echo t('Bạn có chắc muốn đăng xuất?', 'Are you sure you want to log out?'); ?>')">
        <i class="fa-solid fa-right-from-bracket"></i>
        <?php echo t('Đăng xuất', 'Log out'); ?>
      </a>
    </div>
  </nav>

  <!-- MAIN -->
  <main>
    <h2><?php echo t('Đăng Ký Học Phần', 'Course Registration'); ?></h2>

    <?php if ($thongbao): ?>
      <div class="tb <?php echo h($loai_tb); ?>"><?php echo h($thongbao); ?></div>
    <?php endif; ?>

    <!-- TÍN CHỈ ĐÃ ĐĂNG KÝ THEO TỪNG HỌC KỲ -->
    <?php if (!empty($ky_list)): ?>
      <div class="tom-tat tc-ky">
        <?php echo t('Tín chỉ đã đăng ký / tối đa', 'Credits registered / limit'); ?>:
        <?php foreach ($ky_list as $ten_ky => $k): ?>
          <?php
          $tc = 0;
          foreach ($da_dk as $x) {
              if ($x['HocKy'] == $k['HocKy'] && $x['NamHoc'] == $k['NamHoc']) $tc += $x['SoTinChi'];
          }
          ?>
          <span class="nhan <?php echo ($tc >= TOI_DA_TIN_CHI) ? 'do' : 'xanh-duong'; ?>">
            <?php echo h($ten_ky); ?>: <?php echo $tc; ?>/<?php echo TOI_DA_TIN_CHI; ?>
          </span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <table>
      <thead>
        <tr>
          <th><?php echo t('Mã LHP', 'Class ID'); ?></th>
          <th><?php echo t('Môn Học', 'Subject'); ?></th>
          <th><?php echo t('Tín Chỉ', 'Credits'); ?></th>
          <th><?php echo t('Học Kỳ', 'Semester'); ?></th>
          <th><?php echo t('Thứ', 'Day'); ?></th>
          <th><?php echo t('Tiết', 'Period'); ?></th>
          <th><?php echo t('Phòng', 'Room'); ?></th>
          <th><?php echo t('Giảng Viên', 'Lecturer'); ?></th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($ds_lop)): ?>
          <?php foreach ($ds_lop as $r): ?>
            <tr>
              <td><?php echo h($r['MaLHP']); ?></td>
              <td><?php echo h($r['TenMH']); ?></td>
              <td><?php echo h($r['SoTinChi']); ?></td>
              <td><?php echo h($r['HocKy']); ?> (<?php echo h($r['NamHoc']); ?>)</td>
              <td><?php echo cotLich($r['lich'], 'thu'); ?></td>
              <td><?php echo cotLich($r['lich'], 'tiet'); ?></td>
              <td><?php echo cotLich($r['lich'], 'phong'); ?></td>
              <td><?php echo h($r['GiangVien']); ?></td>
              <td>
                <?php if ($r['ma_loi'] === null): ?>
                  <form method="post" action="?<?php echo h($qs); ?>">
                    <input type="hidden" name="csrf" value="<?php echo h(csrfDKHP()); ?>">
                    <input type="hidden" name="malhp" value="<?php echo h($r['MaLHP']); ?>">
                    <button type="submit" class="btn btn-dk"><?php echo t('Đăng ký', 'Register'); ?></button>
                  </form>
                <?php else: ?>
                  <span class="nhan do" title="<?php echo h(thongBaoLoi($r['ma_loi'], $r['them'])); ?>">
                    <?php echo h(nhanLoi($r['ma_loi'])); ?>
                  </span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="9"><?php echo t('Không có lớp học phần nào để đăng ký.', 'No classes available for registration.'); ?></td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>

    <!-- HỦY HỌC PHẦN ĐÃ ĐĂNG KÝ (chỉ các học kỳ còn mở đăng ký, theo bộ lọc năm học / học kỳ) -->
    <?php
    $ky_huy = [];
    foreach ($da_dk as $x) {
        if ($namhoc !== '' && $x['NamHoc'] !== $namhoc) continue;
        if ($hocky !== '' && $x['HocKy'] !== $hocky) continue;
        $khoa = $x['HocKy'] . '|' . $x['NamHoc'];
        // Học kỳ đã đóng đăng ký thì không cần hiện khối hủy (tránh trang quá dài)
        if ($x['MoDangKy'] || isset($ky_vuot[$khoa])) $ky_huy[$khoa] = true;
    }
    ksort($ky_huy);
    ?>
    <?php foreach ($ky_huy as $khoa_ky => $_): ?>
      <?php
      list($hk_v, $nh_v) = explode('|', $khoa_ky, 2);
      $lop_ky = array_filter($da_dk, function ($x) use ($hk_v, $nh_v) {
          return $x['HocKy'] == $hk_v && $x['NamHoc'] == $nh_v;
      });
      ?>
      <h2 style="margin-top:28px;">
        <?php echo t('Hủy học phần đã đăng ký', 'Cancel registered classes'); ?>
        – <?php echo h($hk_v); ?> (<?php echo h($nh_v); ?>)
      </h2>
      <p class="tc-ky">
        <?php if (isset($ky_vuot[$khoa_ky])): ?>
          <?php echo t('Học kỳ này đã đạt giới hạn tín chỉ. Hủy bớt một lớp để đăng ký lớp khác.',
                       'This semester has reached the credit limit. Cancel a class to register another one.'); ?>
        <?php else: ?>
          <?php echo t('Các lớp bạn đã đăng ký trong học kỳ này.',
                       'Classes you have registered in this semester.'); ?>
        <?php endif; ?>
      </p>
      <table>
        <thead>
          <tr>
            <th><?php echo t('Mã LHP', 'Class ID'); ?></th>
            <th><?php echo t('Môn Học', 'Subject'); ?></th>
            <th><?php echo t('Tín Chỉ', 'Credits'); ?></th>
            <th><?php echo t('Thứ', 'Day'); ?></th>
            <th><?php echo t('Tiết', 'Period'); ?></th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lop_ky as $x): ?>
            <tr>
              <td><?php echo h($x['MaLHP']); ?></td>
              <td><?php echo h($x['TenMH']); ?></td>
              <td><?php echo h($x['SoTinChi']); ?></td>
              <td><?php echo cotLich($x['lich'], 'thu'); ?></td>
              <td><?php echo cotLich($x['lich'], 'tiet'); ?></td>
              <td>
                <?php if ($x['MaDiem'] === null && $x['MoDangKy']): ?>
                  <form method="post" action="?<?php echo h($qs); ?>"
                        onsubmit="return confirm('<?php echo t('Bạn có chắc muốn hủy lớp này?', 'Are you sure you want to cancel this class?'); ?>')">
                    <input type="hidden" name="csrf" value="<?php echo h(csrfDKHP()); ?>">
                    <input type="hidden" name="huy_malhp" value="<?php echo h($x['MaLHP']); ?>">
                    <button type="submit" class="btn-huy"><?php echo t('Hủy', 'Cancel'); ?></button>
                  </form>
                <?php else: ?>
                  <span class="nhan xanh-duong"><?php echo t('Đã khóa', 'Locked'); ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endforeach; ?>
  </main>

</body>
</html>
<?php mysqli_close($KetNoi); ?>