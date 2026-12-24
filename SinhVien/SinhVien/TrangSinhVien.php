<?php
require_once __DIR__ . '/TruyVanSinhVien.php';
require_once __DIR__ . '/KhungTrang.php';

$co_loc = in_array($chucnang, ['tkb', 'lichthi', 'xemdiem'], true);
$ten_thu = ['Thứ 2'=>'Monday','Thứ 3'=>'Tuesday','Thứ 4'=>'Wednesday','Thứ 5'=>'Thursday',
            'Thứ 6'=>'Friday','Thứ 7'=>'Saturday','Chủ nhật'=>'Sunday'];

function nhomTheoKy($ds) {
    $nhom = [];
    foreach ($ds as $d) $nhom[$d['hoc_ky']][] = $d;
    return $nhom;
}

// Giữ nguyên mục và bộ lọc khi đổi ngôn ngữ
$tham_so = ['menu' => $chucnang];
if ($co_loc) $tham_so += ['namhoc' => $namhoc, 'hocky' => $hocky];

moKhung($chucnang, $lang, $masv, $_SESSION['users']['HoTen'], $tham_so);
?>
<!-- THANH LỌC NĂM HỌC / HỌC KỲ -->
<?php if ($co_loc): ?>
  <form method="get" class="loc">
    <input type="hidden" name="lang" value="<?php echo h($lang); ?>">
    <input type="hidden" name="menu" value="<?php echo h($chucnang); ?>">
    <?php foreach ([['namhoc', t('Năm học', 'Year'), $ds_namhoc, $namhoc], ['hocky', t('Học kỳ', 'Semester'), $ds_hocky, $hocky]] as [$ten, $nhan, $ds, $dang_chon]): ?>
      <label><?php echo $nhan; ?>
        <select name="<?php echo $ten; ?>" onchange="this.form.submit()">
          <option value=""><?php echo t('Tất cả', 'All'); ?></option>
          <?php foreach ($ds as $v): ?>
            <option value="<?php echo h($v); ?>" <?php echo $dang_chon === $v ? 'selected' : ''; ?>><?php echo h($v); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    <?php endforeach; ?>
  </form>
<?php endif; ?>
<?php if ($chucnang == 'thongtin'): ?>
  <?php if ($thongtin):
    $gt = $thongtin['gioi_tinh'] === '1' ? t('Nam', 'Male') : ($thongtin['gioi_tinh'] === '0' ? t('Nữ', 'Female') : '');
    $o = [
      [t('Họ và tên', 'Full name'), $thongtin['ho_ten']],     [t('Mã sinh viên', 'Student ID'), $thongtin['ma_sv']],
      [t('Ngày sinh', 'Date of birth'), $thongtin['ngay_sinh']], [t('Giới tính', 'Gender'), h($gt)],
      [t('Ngành', 'Major'), $thongtin['nganh']],
      [t('Lớp', 'Class'), $thongtin['lop']],                  
      ['Email', $thongtin['email']],                          [t('Số điện thoại', 'Phone'), $thongtin['sdt']],
      [t('Địa chỉ', 'Address'), $thongtin['dia_chi']],
      [t('Trạng thái tài khoản', 'Account status'), t('Đang hoạt động', 'Active')],
    ]; ?>
    <section class="hop">
      <h2><?php echo t('Hồ sơ sinh viên', 'Student profile'); ?></h2>
      <div class="luoi">
        <?php foreach ($o as [$nhan, $gia_tri]): ?>
          <div class="the"><small><?php echo $nhan; ?></small><span><?php echo $gia_tri ?? '–'; ?></span></div>
        <?php endforeach; ?>
      </div>
    </section>
    <div class="so-lieu">
      <div><?php echo t('Điểm TB tích lũy (hệ 10)', 'Cumulative GPA (10-scale)'); ?>
        <b><?php echo $tk_tl['gpa'] === null ? '–' : number_format($tk_tl['gpa'], 2); ?></b></div>
      <div><?php echo t('Tín chỉ đã đạt', 'Credits passed'); ?><b><?php echo $tk_tl['tc_dat']; ?></b></div>
      <?php if ($ky_mo): ?>
        <div><?php echo t('Đăng ký', 'Registration') . ' ' . h($ky_mo['HocKy'] . ' (' . $ky_mo['NamHoc'] . ')'); ?>
          <b><?php echo (int)$ky_mo['TinChi']; ?> <em>/ <?php echo TOI_DA_TIN_CHI . ' ' . t('tín chỉ', 'credits'); ?></em></b>
          <div class="thanh-tc"><i style="width:<?php echo min(100, round($ky_mo['TinChi'] / TOI_DA_TIN_CHI * 100)); ?>%"></i></div></div>
      <?php else: ?>
        <div><?php echo t('Đăng ký học phần', 'Course registration'); ?><b>–</b><?php echo t('Chưa mở đăng ký', 'Not open'); ?></div>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <p class="ghi-chu"><?php echo t('Không tìm thấy thông tin sinh viên.', 'Student information not found.'); ?></p>
  <?php endif; ?>
    <?php elseif ($chucnang == 'tkb'): ?>
      <?php
      $tong_tc_tkb = array_sum(array_column($tkb, 'tin_chi', 'ma_lhp'));
      ?>
      <section class="hop">
      <?php if ($tkb): ?>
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
          </tr>
          </thead>
          <?php foreach (nhomTheoKy($tkb) as $ky => $dong): ?>
          <tbody>
            <tr><th class="nhom" colspan="7"><?php echo $ky; ?></th></tr>
            <?php foreach ($dong as $b): ?>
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
              </tr>
            <?php endforeach; ?>
          </tbody>
          <?php endforeach; ?>
        </table>
      <?php else: ?>
        <p class="ghi-chu"><?php echo t('Không có dữ liệu cho năm học / học kỳ đã chọn.', 'No data for the selected year / semester.'); ?></p>
      <?php endif; ?>
      </section>
      <div class="ghi-chu">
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
      <section class="hop">
      <?php if ($lichthi): ?>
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
          <?php foreach (nhomTheoKy($lichthi) as $ky => $dong): ?>
          <tbody>
            <tr><th class="nhom" colspan="8"><?php echo $ky; ?></th></tr>
            <?php foreach ($dong as $lt): ?>
              <?php
              $cl = (int)$lt['con_lai'];
              if ($cl < 0)        { $tt_text = t('Đã thi', 'Done');                      $tt_class = 'xam'; }
              elseif ($cl === 0)  { $tt_text = t('Thi hôm nay', 'Today');                $tt_class = 'do'; }
              else                { $tt_text = t('Chưa thi', 'Upcoming');            $tt_class = 'vang'; }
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
          </tbody>
          <?php endforeach; ?>
        </table>
      <?php else: ?>
        <p class="ghi-chu"><?php echo t('Chưa có lịch thi.', 'No exams scheduled.'); ?></p>
      <?php endif; ?>
      </section>

    <?php elseif ($chucnang == 'xemdiem'): ?>
      <?php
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
      <section class="hop">
      <?php if ($diem): ?>
        <table>
          <thead>
          <tr>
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
          <?php foreach (nhomTheoKy($diem) as $ky => $dong): ?>
          <tbody>
            <tr><th class="nhom" colspan="8"><?php echo $ky; ?></th></tr>
            <?php foreach ($dong as $d): ?>
              <?php list($xl_text, $xl_class) = $xep_loai($d['diem_tb'], $d['ket_qua']); ?>
              <tr>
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
          </tbody>
          <?php endforeach; ?>
        </table>
      <?php else: ?>
        <p class="ghi-chu"><?php echo t('Chưa có điểm.', 'No grades yet.'); ?></p>
      <?php endif; ?>
      </section>
      <div class="ghi-chu">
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
<?php
dongKhung();
mysqli_close($KetNoi);