<?php
require_once __DIR__ . '/TruyVanSinhVien.php';

// Giữ nguyên bộ lọc năm học / học kỳ khi đổi ngôn ngữ ("Tất cả" cũng được giữ)
$co_loc    = in_array($chucnang, ['tkb', 'lichthi', 'xemdiem'], true);
$tham_loc  = $co_loc ? '&namhoc=' . urlencode($namhoc) . '&hocky=' . urlencode($hocky) : '';
$link_lang = function ($l) use ($chucnang, $tham_loc) {
    return h('?lang=' . $l . '&menu=' . $chucnang . $tham_loc);
};

$ten_thu = ['Thứ 2'=>'Monday','Thứ 3'=>'Tuesday','Thứ 4'=>'Wednesday','Thứ 5'=>'Thursday',
            'Thứ 6'=>'Friday','Thứ 7'=>'Saturday','Chủ nhật'=>'Sunday'];
?>
<!DOCTYPE html>
<html lang="<?php echo h($lang); ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quản Lý Đào Tạo</title>
  <link rel="stylesheet" href="../GiaoDien/TrangSinhVien.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

  <!-- HEADER -->
  <header>
    <div class="header-left">
      <div>
        <div class="ten-truong-vi">QUẢN LÝ ĐÀO TẠO</div>
        <div class="ten-truong-en"><?php echo t('Hệ thống dành cho sinh viên', 'Student Training Management'); ?></div>
      </div>
    </div>

    <div class="co-nuoc">
      <a href="<?php echo $link_lang('vi'); ?>" class="<?php echo ($lang == 'vi') ? 'active' : ''; ?>">
        <img src="../HinhAnh/CoVietNam.png" alt="VN">
      </a>

      <a href="<?php echo $link_lang('en'); ?>" class="<?php echo ($lang == 'en') ? 'active' : ''; ?>">
        <img src="../HinhAnh/CoAnh.png" alt="EN">
      </a>
    </div>
  </header>

  <!-- NAVBAR -->
  <nav>
    <input type="checkbox" id="toggle-menu">
    <label for="toggle-menu" class="hamburger">
      <span></span><span></span><span></span>
    </label>

    <div class="menu">
      <?php
      $menu_items = [
        'thongtin' => ['vi' => 'Thông Tin Cá Nhân',    'en' => 'Personal Information'],
        'ctdt'     => ['vi' => 'Chương Trình Đào Tạo', 'en' => 'Training Program'],
        'tkb'      => ['vi' => 'Thời Khóa Biểu',       'en' => 'Timetable'],
        'lichthi'  => ['vi' => 'Lịch Thi',             'en' => 'Exam Schedule'],
        'xemdiem'  => ['vi' => 'Xem Điểm',             'en' => 'View Grades'],
        'dangky'   => ['vi' => 'Đăng Ký Học Phần',     'en' => 'Course Registration'],
      ];
      foreach ($menu_items as $key => $label) {
        $active = ($chucnang == $key) ? 'active' : '';

        // Đăng ký học phần nằm ở trang riêng (có đăng nhập riêng)
        $href = ($key == 'dangky')
          ? "../DangKyHocPhan/DangKyHocPhan.php?lang=$lang"
          : "?lang=$lang&menu=$key";
        echo "<a href='" . h($href) . "' class='$active'>" . h($label[$lang]) . "</a>";
      }
      ?>
    </div>

    <!-- Thanh chức năng "Tra cứu Năm học / Học kỳ" -->
    <?php if ($co_loc): ?>
      <form method="get" class="loc-hoc-ky">
        <input type="hidden" name="lang" value="<?php echo h($lang); ?>">
        <input type="hidden" name="menu" value="<?php echo h($chucnang); ?>">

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
    <?php endif; ?>

    <!-- Nút "Đăng xuất" -->
    <a href="../XacThuc/DangXuat.php" class="dang-xuat"
       onclick="return confirm('<?php echo t('Bạn có chắc muốn đăng xuất?', 'Are you sure you want to log out?'); ?>')">
      <i class="fa-solid fa-right-from-bracket"></i>
      <?php echo t('Đăng xuất', 'Log out'); ?>
    </a>
  </nav>

  <!-- MAIN -->
  <main>
    <?php if ($chucnang == ''): ?>

      <!-- Trang chủ mặc định -->
      <div class="trang-chu">
        <h2><?php echo t('Chào mừng Sinh Viên!', 'Welcome, Student!'); ?></h2>
      </div>

    <?php elseif ($chucnang == 'thongtin'): ?>
      <h2><?php echo t('Thông Tin Cá Nhân', 'Personal Information'); ?></h2>

      <?php if ($thongtin): ?>
        <?php
        if ($thongtin['gioi_tinh'] === '1')      $gt = t('Nam', 'Male');
        elseif ($thongtin['gioi_tinh'] === '0')  $gt = t('Nữ', 'Female');
        else                                     $gt = '';
        ?>
        <div class="luoi">
          <div class="the">
            <label><?php echo t('Họ và Tên', 'Full Name'); ?></label>
            <span><?php echo $thongtin['ho_ten'] ?? ''; ?></span>
          </div>
          <div class="the">
            <label><?php echo t('Mã Sinh Viên', 'Student ID'); ?></label>
            <span><?php echo $thongtin['ma_sv'] ?? ''; ?></span>
          </div>
          <div class="the">
            <label><?php echo t('Ngày Sinh', 'Date of Birth'); ?></label>
            <span><?php echo $thongtin['ngay_sinh'] ?? ''; ?></span>
          </div>
          <div class="the">
            <label><?php echo t('Giới Tính', 'Gender'); ?></label>
            <span><?php echo h($gt); ?></span>
          </div>
          <div class="the">
            <label><?php echo t('Khoa', 'Faculty'); ?></label>
            <span><?php echo $thongtin['khoa'] ?? ''; ?></span>
          </div>
          <div class="the">
            <label><?php echo t('Lớp', 'Class'); ?></label>
            <span><?php echo $thongtin['lop'] ?? ''; ?></span>
          </div>
          <div class="the">
            <label><?php echo t('Khóa', 'Cohort'); ?></label>
            <span><?php echo $thongtin['khoa_hoc'] ?? ''; ?></span>
          </div>
          <div class="the">
            <label>Email</label>
            <span><?php echo $thongtin['email'] ?? ''; ?></span>
          </div>
          <div class="the">
            <label><?php echo t('Ngành', 'Major'); ?></label>
            <span><?php echo $thongtin['nganh'] ?? ''; ?></span>
          </div>
          <div class="the">
            <label><?php echo t('Số Điện Thoại', 'Phone'); ?></label>
            <span><?php echo $thongtin['sdt'] ?? ''; ?></span>
          </div>
          <div class="the">
            <label><?php echo t('Địa Chỉ', 'Address'); ?></label>
            <span><?php echo $thongtin['dia_chi'] ?? ''; ?></span>
          </div>
        </div>
      <?php else: ?>
        <p><?php echo t('Không tìm thấy thông tin sinh viên.', 'Student information not found.'); ?></p>
      <?php endif; ?>

    <?php elseif ($chucnang == 'ctdt'): ?>
      <?php
      $ten_loai = ['BatBuoc' => t('Bắt buộc', 'Required'), 'TuChon' => t('Tự chọn', 'Elective')];
      $ten_tt = [
        'Dat'      => [t('Đạt', 'Passed'),            'xanh-la'],
        'DangHoc'  => [t('Đang học', 'In progress'),  'xanh-duong'],
        'KhongDat' => [t('Không đạt', 'Failed'),      'do'],
        'ChuaHoc'  => [t('Chưa học', 'Not taken'),    'xanh-duong'],
      ];
      ?>
      <h2><?php echo t('Chương Trình Đào Tạo', 'Training Program'); ?></h2>
      <table>
        <thead>
          <tr>
            <th><?php echo t('Mã Môn', 'Code'); ?></th>
            <th><?php echo t('Tên Môn Học', 'Subject'); ?></th>
            <th><?php echo t('Tín Chỉ', 'Credits'); ?></th>
            <th><?php echo t('HK Dự Kiến', 'Planned term'); ?></th>
            <th><?php echo t('Loại', 'Type'); ?></th>
            <th><?php echo t('Trạng Thái', 'Status'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($ds_monhoc)): ?>
            <?php foreach ($ds_monhoc as $m): ?>
              <?php list($tt_text, $tt_class) = $ten_tt[$m['trang_thai']] ?? [$m['trang_thai'], 'xanh-duong']; ?>
              <tr>
                <td><?php echo $m['ma_mon']; ?></td>
                <td><?php echo $m['ten_mon']; ?></td>
                <td><?php echo $m['tin_chi']; ?></td>
                <td><?php echo $m['hoc_ky']; ?></td>
                <td><?php echo h($ten_loai[$m['loai']] ?? $m['loai']); ?></td>
                <td><span class="nhan <?php echo $tt_class; ?>"><?php echo h($tt_text); ?></span></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="6"><?php echo t('Không có môn học nào.', 'No subjects found.'); ?></td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>

    <?php elseif ($chucnang == 'tkb'): ?>
      <?php
      // Mỗi lớp chỉ cộng tín chỉ một lần dù học nhiều buổi
      $tong_tc_tkb = array_sum(array_column($tkb, 'tin_chi', 'ma_lhp'));
      ?>
      <h2><?php echo t('Thời Khóa Biểu', 'Timetable'); ?></h2>
      <table>
        <thead>
          <tr>
            <th><?php echo t('Thứ', 'Day'); ?></th>
            <th><?php echo t('Tiết', 'Period'); ?></th>
            <th><?php echo t('Mã LHP', 'Class ID'); ?></th>
            <th><?php echo t('Môn Học', 'Subject'); ?></th>
            <th><?php echo t('Tín Chỉ', 'Credits'); ?></th>
            <th><?php echo t('Phòng', 'Room'); ?></th>
            <th><?php echo t('Giảng Viên', 'Lecturer'); ?></th>
            <th><?php echo t('Học Kỳ', 'Semester'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($tkb)): ?>
            <?php foreach ($tkb as $b): ?>
              <tr>
                <?php if ($b['thu_so'] === null): ?>
                  <!-- Lớp đã đăng ký nhưng chưa được xếp lịch -->
                  <td colspan="2"><i><?php echo t('Chưa xếp lịch', 'Not scheduled yet'); ?></i></td>
                <?php else: ?>
                  <td><?php echo h($lang == 'vi' ? $b['thu_so'] : ($ten_thu[$b['thu_so']] ?? $b['thu_so'])); ?></td>
                  <td><?php echo $b['tiet']; ?></td>
                <?php endif; ?>
                <td><?php echo $b['ma_lhp']; ?></td>
                <td><?php echo $b['ten_mon']; ?></td>
                <td><?php echo $b['tin_chi']; ?></td>
                <td><?php echo $b['phong'] ?? '–'; ?></td>
                <td><?php echo $b['giang_vien'] ?? '–'; ?></td>
                <td><?php echo $b['hoc_ky']; ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="8"><?php echo t('Chưa đăng ký học phần nào.', 'No registered classes.'); ?></td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
      <div class="tom-tat">
        <?php echo t('Tổng số lớp', 'Total classes'); ?>: <b><?php echo count(array_unique(array_column($tkb, 'ma_lhp'))); ?></b>
        &nbsp;|&nbsp;
        <?php echo t('Tổng tín chỉ', 'Total credits'); ?>: <b><?php echo $tong_tc_tkb; ?></b>
        <small><?php echo t('(theo năm học / học kỳ đang chọn)', '(for the selected year / semester)'); ?></small>
      </div>

    <?php elseif ($chucnang == 'lichthi'): ?>
      <?php
      $ht = [
        'Tự luận'            => 'Written',
        'Thực hành máy tính' => 'Computer practical',
        'Thực hành thể dục'  => 'Physical practical',
        'Vấn đáp'            => 'Oral',
        'Trắc nghiệm'        => 'Multiple choice',
      ];
      ?>
      <h2><?php echo t('Lịch Thi', 'Exam Schedule'); ?></h2>
      <table>
        <thead>
          <tr>
            <th><?php echo t('Môn Thi', 'Subject'); ?></th>
            <th><?php echo t('Mã LHP', 'Class ID'); ?></th>
            <th><?php echo t('Ngày Thi', 'Date'); ?></th>
            <th><?php echo t('Giờ', 'Time'); ?></th>
            <th><?php echo t('Thời Lượng', 'Duration'); ?></th>
            <th><?php echo t('Phòng', 'Room'); ?></th>
            <th><?php echo t('Hình Thức', 'Format'); ?></th>
            <th><?php echo t('Trạng Thái', 'Status'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($lichthi)): ?>
            <?php foreach ($lichthi as $lt): ?>
              <?php
              $cl = (int)$lt['con_lai'];
              if ($cl < 0)        { $tt_text = t('Đã thi', 'Done');                      $tt_class = 'xam'; }
              elseif ($cl === 0)  { $tt_text = t('Thi hôm nay', 'Today');                $tt_class = 'do'; }
              else                { $tt_text = t("Còn $cl ngày", "In $cl day(s)");       $tt_class = 'vang'; }
              ?>
              <tr>
                <td><?php echo $lt['ten_mon']; ?></td>
                <td><?php echo $lt['ma_lhp']; ?></td>
                <td><?php echo $lt['ngay_thi']; ?></td>
                <td><?php echo $lt['gio']; ?></td>
                <td><?php echo $lt['thoi_luong']; ?> <?php echo t('phút', 'min'); ?></td>
                <td><?php echo $lt['phong']; ?></td>
                <td><?php echo ($lang == 'vi') ? $lt['hinh_thuc'] : h($ht[html_entity_decode($lt['hinh_thuc'])] ?? html_entity_decode($lt['hinh_thuc'])); ?></td>
                <td><span class="nhan <?php echo $tt_class; ?>"><?php echo h($tt_text); ?></span></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="8"><?php echo t('Chưa có lịch thi.', 'No exams scheduled.'); ?></td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>

    <?php elseif ($chucnang == 'xemdiem'): ?>
      <?php
      // Xếp loại: dựa vào kết quả Đạt / Chưa đạt do quản trị viên nhập, sau đó mới xét theo điểm
      $xep_loai = function ($diem, $ket_qua) {
        if ($diem === null) return [t('Chưa có điểm', 'Not published'), 'xanh-duong'];
        $x = (float)$diem;
        if ($ket_qua === 'ChuaDat' || $x < DIEM_DAT) return [t('Không đạt', 'Fail'), 'do'];
        if ($x >= 8.5) return [t('Giỏi', 'Excellent'),              'xanh-la'];
        if ($x >= 7)   return [t('Khá', 'Good'),                    'xanh-la'];
        if ($x >= 5)   return [t('Trung bình', 'Average'),          'xanh-duong'];
        return                [t('Yếu', 'Below average'),           'xanh-duong'];
      };
      $fmt = function ($v) { return ($v !== null) ? number_format($v, 2) : '–'; };
      ?>
      <h2><?php echo t('Xem Điểm', 'View Grades'); ?></h2>
      <table>
        <thead>
          <tr>
            <th><?php echo t('Học Kỳ', 'Semester'); ?></th>
            <th><?php echo t('Môn Học', 'Subject'); ?></th>
            <th><?php echo t('Tín Chỉ', 'Credits'); ?></th>
            <th><?php echo t('Chuyên Cần', 'Attendance'); ?></th>
            <th><?php echo t('Giữa Kỳ', 'Midterm'); ?></th>
            <th><?php echo t('Quá Trình', 'Process'); ?></th>
            <th><?php echo t('Cuối Kỳ', 'Final'); ?></th>
            <th><?php echo t('Điểm TB', 'Average'); ?></th>
            <th><?php echo t('Xếp Loại', 'Rating'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($diem)): ?>
            <?php foreach ($diem as $d): ?>
              <?php list($xl_text, $xl_class) = $xep_loai($d['diem_tb'], $d['ket_qua']); ?>
              <tr>
                <td><?php echo $d['hoc_ky']; ?></td>
                <td><?php echo $d['ten_mon']; ?></td>
                <td><?php echo $d['tin_chi']; ?></td>
                <td><?php echo $d['chuyen_can'] ?? '–'; ?></td>
                <td><?php echo $d['giua_ky'] ?? '–'; ?></td>
                <td><?php echo $d['qua_trinh'] ?? '–'; ?></td>
                <td><?php echo $d['cuoi_ky'] ?? '–'; ?></td>
                <td><b><?php echo $d['diem_tb'] ?? '–'; ?></b></td>
                <td><span class="nhan <?php echo $xl_class; ?>"><?php echo h($xl_text); ?></span></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="9"><?php echo t('Chưa có điểm.', 'No grades yet.'); ?></td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
      <div class="tom-tat">
        <?php if ($dang_loc): ?>
          <?php echo t('Điểm TB (năm học / học kỳ đang chọn)', 'Average (selected year / semester)'); ?>:
          <b><?php echo $fmt($tk_loc['gpa']); ?></b>
          &nbsp;|&nbsp;
          <?php echo t('Tín chỉ đạt (đang chọn)', 'Credits passed (selected)'); ?>: <b><?php echo $tk_loc['tc_dat']; ?></b>
          <br>
        <?php endif; ?>
        <?php echo t('Điểm TB tích lũy (hệ 10)', 'Cumulative GPA (10-scale)'); ?>:
        <b><?php echo $fmt($tk_tl['gpa']); ?></b>
        &nbsp;|&nbsp;
        <?php echo t('Tín chỉ đã đạt', 'Credits passed'); ?>: <b><?php echo $tk_tl['tc_dat']; ?></b>
        <small>
          <?php echo t('Điểm TB tích lũy chỉ tính các môn đã đạt (môn học lại lấy lần mới nhất)',
                       'Cumulative GPA counts passed subjects only (retaken subjects use the latest attempt)'); ?>
          <?php if (MON_KHONG_TINH_GPA): ?>
            <?php echo t('và không gồm Giáo dục thể chất.', 'and excludes Physical Education.'); ?>
          <?php endif; ?>
        </small>
      </div>

    <?php endif; ?>

    <!-- NÚT QUAY LẠI (ẩn ở trang chủ "Chào mừng") -->
    <?php if ($chucnang != ''): ?>
      <div class="khu-quay-lai">
        <a href="?lang=<?php echo h($lang); ?>" class="btn-quay-lai">
          <i class="fa-solid fa-arrow-left"></i>
          <?php echo t('Quay lại', 'Back'); ?>
        </a>
      </div>
    <?php endif; ?>

  </main>
  <!-- FOOTER -->
<div class="TieuDe">
    <div class="TD1">THÔNG TIN LIÊN HỆ</div>
    <div class="TD2"> ĐÀO TẠO</div>
</div>
        <!-- Footer -->
        <div class="footer">
            <div class="footer-left">
                <div class="MangXH">
                    <a href="#"><i class="fa-brands fa-facebook"></i></a>
                    <a href="#"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#"><i class="fa-brands fa-youtube"></i></a>
                    <a href="#"><i class="fa-brands fa-yahoo"></i></a>
                </div>
            </div>
            

            <div class="ThongTin1">
                <ul>
                    <li><i class="fa-solid fa-location-dot" ></i>Địa chỉ: 999 khu Đô Thị Thảo Điền, Tp Hồ Chí Minh</li>
                    <li><i class="fa-solid fa-phone"></i>Điện thoại: (+84) 123.4567890/ Fax:(84-256) 1234567</li>
                    <li><i class="fa-solid fa-envelope"></i>Mail: tuvantuyensinh@web.edu.vn
                        daihocWeb@gmail.com</li>
                    <li><i class="fa-solid fa-globe"></i>Website chính thức: DHWEB.edu.vn</li>

                </ul>
            </div>

            <div class="ThongTin2">
            <div><a href="#"><i class="fa-solid fa-circle-check"></i></i>Đại học chính quy</a></div>
            <div><a href="#"><i class="fa-solid fa-circle-check"></i></i>Sau đại học</a></div>
            <div><a href="#"><i class="fa-solid fa-circle-check"></i></i>Tuyển sinh</a></div>
            <div><a href="#"><i class="fa-solid fa-circle-check"></i></i>Vừa làm vừa học</a></div>
            </div>
        </div>
        <div class="ThongTin3">
                    <li>Copyright © 2026 - Bản quyền thuộc về Web University </li>
            </div>
    </div>
</body>
</html>
<?php mysqli_close($KetNoi); ?>