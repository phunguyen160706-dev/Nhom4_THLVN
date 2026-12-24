<?php
function chuCaiDau($hoTen) {
    $tu = preg_split('/\s+/u', trim($hoTen));
    preg_match('/^./u', $tu[0], $a);
    preg_match('/^./u', end($tu), $b);
    return ($a[0] ?? '') . (count($tu) > 1 ? ($b[0] ?? '') : '');
}

function moKhung($chon, $lang, $masv, $hoTen, $thamSoLang) {
    $menu = [
        'thongtin' => t('Thông tin cá nhân', 'Personal information'),
        'tkb'      => t('Thời khóa biểu', 'Timetable'),
        'lichthi'  => t('Lịch thi', 'Exam schedule'),
        'xemdiem'  => t('Xem điểm', 'Grades'),
        'dangky'   => t('Đăng ký học phần', 'Course registration'),
    ];
    $thu = [t('Chủ nhật','Sunday'), t('Thứ Hai','Monday'), t('Thứ Ba','Tuesday'), t('Thứ Tư','Wednesday'),
            t('Thứ Năm','Thursday'), t('Thứ Sáu','Friday'), t('Thứ Bảy','Saturday')];
    $nay = new DateTime('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
?>
<!DOCTYPE html>
<html lang="<?= h($lang) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($menu[$chon]) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../GiaoDien/TrangSinhVien.css?v=3">
</head>
<body>
<div class="khung">
  <nav class="ben">
    <div class="thuong-hieu"><?= t('Quản lý đào tạo', 'Training management') ?></div>
    <div class="mo-ta"><?= t('Cổng sinh viên', 'Student portal') ?></div>
    <div class="ho-so">
      <div class="anh-dai-dien"><?= h(chuCaiDau($hoTen)) ?></div>
      <div class="ten"><?= h($hoTen) ?></div>
      <div class="msv"><?= h($masv) ?></div>
    </div>
    <?php foreach ($menu as $ma => $nhan):
        $href = $ma === 'dangky' ? "../DangKyHocPhan/DangKyHocPhan.php?lang=$lang"
                                 : "../SinhVien/TrangSinhVien.php?lang=$lang&menu=$ma"; ?>
      <a class="muc<?= $ma === $chon ? ' chon' : '' ?>" href="<?= h($href) ?>"><?= h($nhan) ?></a>
    <?php endforeach; ?>
    <div class="cuoi">
      <div class="ngon-ngu">
        <?php foreach (['vi' => 'Tiếng Việt', 'en' => 'English'] as $l => $ten): ?>
          <a class="<?= $l === $lang ? 'chon' : '' ?>" href="?<?= h(http_build_query(array_merge($thamSoLang, ['lang' => $l]))) ?>"><?= $ten ?></a>
        <?php endforeach; ?>
      </div>
      <details class="thoat">
        <summary><?= t('Đăng xuất', 'Log out') ?></summary>
        <p><?= t('Bạn có chắc muốn đăng xuất?', 'Are you sure you want to log out?') ?></p>
        <a class="dong-y" href="../../XacThuc/DangXuat.php"><?= t('Đồng ý', 'Yes') ?></a>
        <button type="button" onclick="this.closest('details').open = false"><?= t('Đóng', 'Close') ?></button>
      </details>
    </div>
  </nav>
  <main>
    <header class="dau-trang">
      <h1><?= h($menu[$chon]) ?></h1>
      <div><?= $thu[(int)$nay->format('w')] . ', ' . $nay->format('d/m/Y') ?></div>
    </header>
<?php
}

function dongKhung() {
    echo "  </main>\n</div>\n</body>\n</html>\n";
}