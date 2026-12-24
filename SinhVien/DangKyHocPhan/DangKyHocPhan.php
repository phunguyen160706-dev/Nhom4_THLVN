<?php
require_once __DIR__ . '/QuyDinhDangKy.php';
/** @var mysqli $KetNoi */
$svSession = $_SESSION['users'] ?? null;
if (!is_array($svSession)
    || ($svSession['VaiTro'] ?? '') !== 'SinhVien'
    || empty($svSession['MaSV'])
    || !taiKhoanHoatDong($KetNoi, $svSession['MaSV'])) {
    unset($_SESSION['users']);
    header('Location: ../../XacThuc/DangNhap.php');
    exit();
}


$masv  = $_SESSION['users']['MaSV'];
$hoten = $_SESSION['users']['HoTen'];
$namhoc = is_string($_GET['namhoc'] ?? null) ? trim($_GET['namhoc']) : '';
$hocky  = is_string($_GET['hocky'] ?? null)  ? trim($_GET['hocky'])  : '';

$tham_so = ['lang' => $lang];
if ($namhoc !== '') $tham_so['namhoc'] = $namhoc;
if ($hocky !== '')  $tham_so['hocky']  = $hocky;
$qs = http_build_query($tham_so); 

$sqlLop = "SELECT lhp.MaLHP, lhp.MaHP AS MaMH, lhp.HocKy, lhp.NamHoc, lhp.SiSoToiDa,
                  hp.TenHP AS TenMH, hp.SoTinChi, gv.HoTen AS GiangVien,
                  (SELECT COUNT(*) FROM DangKyHocPhan x
                   WHERE x.MaLHP = lhp.MaLHP AND x.TrangThai = 'DaDangKy') AS SiSo
           FROM LopHocPhan lhp
           JOIN HocPhan hp ON hp.MaHP = lhp.MaHP
           JOIN SinhVien sv ON sv.MaSV = ?
                       AND (hp.MaNganh IS NULL OR hp.MaNganh = sv.MaNganh)
           LEFT JOIN GiangVien gv ON gv.MaGV = lhp.MaGV
           WHERE lhp.MoDangKy = 1";

$ds_mo     = truyVan($KetNoi, $sqlLop, [$masv]);
$ds_namhoc = array_unique(array_column($ds_mo, 'NamHoc'));
$ds_hocky  = array_unique(array_column($ds_mo, 'HocKy'));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['huy_malhp'])) {
    $huy  = is_string($_POST['huy_malhp']) ? trim($_POST['huy_malhp']) : '';
    $msg  = t('Không thể hủy lớp này.', 'Cannot cancel this class.');
    $loai = 'loi';

    if (!csrfDKHPHopLe()) {
        $_SESSION['dkhp_tb']      = t('Phiên làm việc đã hết hạn, vui lòng thử lại.', 'Session expired, please try again.');
        $_SESSION['dkhp_tb_loai'] = 'loi';
        header("Location: DangKyHocPhan.php?" . $qs);
        exit();
    }
    foreach (layLopDaDangKy($KetNoi, $masv) as $x) {
        if ($x['MaLHP'] !== $huy) continue;
        if ($x['MaDiem'] !== null || !$x['MoDangKy']) {
            $msg = t('Lớp đã đóng đăng ký hoặc đã có điểm, không thể hủy.', 'This class is closed or graded.');
            break;
        }
        try {
            $st = mysqli_prepare($KetNoi,
                "UPDATE DangKyHocPhan dk
                 JOIN LopHocPhan lhp ON lhp.MaLHP = dk.MaLHP
                 SET dk.TrangThai = 'DaHuy'
                 WHERE dk.MaSV = ? AND dk.MaLHP = ? AND dk.TrangThai = 'DaDangKy'
                   AND lhp.MoDangKy = 1
                   AND NOT EXISTS (SELECT 1 FROM Diem d WHERE d.MaDK = dk.MaDK)");
            mysqli_stmt_bind_param($st, "ss", $masv, $huy);
            mysqli_stmt_execute($st);
            // Chỉ báo thành công khi thực sự có dòng được hủy
            if (mysqli_stmt_affected_rows($st) > 0) {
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['malhp'])) {
    $malhp = is_string($_POST['malhp']) ? trim($_POST['malhp']) : '';
    $msg   = '';
    $loai  = 'loi';

    if (!csrfDKHPHopLe()) {
        $_SESSION['dkhp_tb']      = t('Phiên làm việc đã hết hạn, vui lòng thử lại.', 'Session expired, please try again.');
        $_SESSION['dkhp_tb_loai'] = 'loi';
        header("Location: DangKyHocPhan.php?" . $qs);
        exit();
    }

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

    $_SESSION['dkhp_tb']      = $msg;
    $_SESSION['dkhp_tb_loai'] = $loai;
    header("Location: DangKyHocPhan.php?" . $qs);
    exit();
}

$thongbao = '';
$loai_tb  = '';
if (isset($_SESSION['dkhp_tb'])) {
    $thongbao = $_SESSION['dkhp_tb'];
    $loai_tb  = $_SESSION['dkhp_tb_loai'];
    unset($_SESSION['dkhp_tb'], $_SESSION['dkhp_tb_loai']);
}
$ds_hien = array_filter($ds_mo, function ($r) use ($namhoc, $hocky) {
    return ($namhoc === '' || $r['NamHoc'] === $namhoc) && ($hocky === '' || $r['HocKy'] === $hocky);
});

$da_dk   = layLopDaDangKy($KetNoi, $masv);
$ds_lop  = [];  
$ky_list = [];  
$ky_vuot = [];   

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

require_once __DIR__ . '/../SinhVien/KhungTrang.php';
moKhung('dangky', $lang, $masv, $hoten, $tham_so);
?>
    <!-- THANH LỌC NĂM HỌC / HỌC KỲ -->
    <form method="get" class="loc">
      <input type="hidden" name="lang" value="<?php echo $lang; ?>">

      <label><?php echo t('Năm học', 'Year'); ?>
      <select name="namhoc" onchange="this.form.submit()">
        <option value=""><?php echo t('Tất cả', 'All'); ?></option>
        <?php foreach ($ds_namhoc as $nh): ?>
          <option value="<?php echo h($nh); ?>" <?php echo ($namhoc === $nh) ? 'selected' : ''; ?>>
            <?php echo h($nh); ?>
          </option>
        <?php endforeach; ?>
      </select>
      </label>

      <label><?php echo t('Học kỳ', 'Semester'); ?>
      <select name="hocky" onchange="this.form.submit()">
        <option value=""><?php echo t('Tất cả', 'All'); ?></option>
        <?php foreach ($ds_hocky as $hk): ?>
          <option value="<?php echo h($hk); ?>" <?php echo ($hocky === $hk) ? 'selected' : ''; ?>>
            <?php echo h($hk); ?>
          </option>
        <?php endforeach; ?>
      </select>
      </label>
    </form>

    <?php if ($thongbao): ?>
      <div class="tb <?php echo h($loai_tb); ?>"><?php echo h($thongbao); ?></div>
    <?php endif; ?>

    <!-- TÍN CHỈ ĐÃ ĐĂNG KÝ THEO TỪNG HỌC KỲ -->
    <?php if (!empty($ky_list)): ?>
      <div class="ghi-chu">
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

    <section class="hop">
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
                    <button type="submit" class="btn-dk"><?php echo t('Đăng ký', 'Register'); ?></button>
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
    </section>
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
      <h2 class="tieu-de-huy">
        <?php echo t('Hủy học phần đã đăng ký', 'Cancel registered classes'); ?>
        – <?php echo h($hk_v); ?> (<?php echo h($nh_v); ?>)
      </h2>
      <p class="ghi-chu">
        <?php if (isset($ky_vuot[$khoa_ky])): ?>
          <?php echo t('Học kỳ này đã đạt giới hạn tín chỉ. Hủy bớt một lớp để đăng ký lớp khác.',
                       'This semester has reached the credit limit. Cancel a class to register another one.'); ?>
        <?php else: ?>
          <?php echo t('Các lớp bạn đã đăng ký trong học kỳ này.',
                       'Classes you have registered in this semester.'); ?>
        <?php endif; ?>
      </p>
      <section class="hop">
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
    </section>
    <?php endforeach; ?>
<?php
dongKhung();
mysqli_close($KetNoi);