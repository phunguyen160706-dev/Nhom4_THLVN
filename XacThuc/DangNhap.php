<?php
// DangNhapUI: trang đăng nhập dùng chung cho Quản trị viên và Sinh viên
session_start();
require_once __DIR__ . '/XuLyDangNhap.php';

$ctrl = new DangNhapController();

if (isset($_SESSION['users']['VaiTro'])) {
    header('Location: ' . $ctrl->layTrangDich($_SESSION['users']['VaiTro']));
    exit;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$loi = '';
$tenDangNhap = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenDangNhap = trim($_POST['ten_dang_nhap'] ?? '');
    $matKhau = $_POST['mat_khau'] ?? '';

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $loi = 'Phiên làm việc đã hết hạn. Hãy tải lại trang và thử lại.';
    } elseif ($tenDangNhap === '' || $matKhau === '') {
        $loi = 'Vui lòng nhập tên đăng nhập / mã sinh viên và mật khẩu.';
    } else {
        $tk = $ctrl->xacThuc($tenDangNhap, $matKhau);
        if ($tk) {
            $ctrl->taoPhien($tk);
            header('Location: ' . $ctrl->layTrangDich($tk['VaiTro']));
            exit;
        }
        $loi = 'Tên đăng nhập hoặc mật khẩu không đúng, hoặc tài khoản đã bị khóa.';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng nhập hệ thống</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="DangNhap.css">
</head>
<body class="login-page">
  <main class="bia">
    <section class="trai">
      <div class="dau">
        <p>QUẢN LÝ ĐÀO TẠO</p>
      </div>

      <div class="giua">
        <h1>ĐĂNG NHẬP</h1>
        <p class="phu">Cổng thông tin đào tạo (Sinh viên &amp; Quản trị viên)</p>

        <form method="post" action="DangNhap.php" id="formDangNhap" novalidate>
          <?php if ($loi): ?>
            <div class="loi" role="alert"><?= htmlspecialchars($loi) ?></div>
          <?php endif; ?>

          <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">

          <label for="ten_dang_nhap">Tên đăng nhập / Mã sinh viên</label>
          <input type="text" id="ten_dang_nhap" name="ten_dang_nhap" value="<?= htmlspecialchars($tenDangNhap) ?>"
            autocomplete="username" autofocus required>

          <label for="mat_khau">Mật khẩu</label>
          <div class="mk">
            <input type="password" id="mat_khau" name="mat_khau" autocomplete="current-password" required>
            <button type="button" id="hienMK" aria-label="Hiện mật khẩu">
              <svg class="mat-mo" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"
                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
              <svg class="mat-dong" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"
                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94" />
                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19" />
                <path d="M14.12 14.12A3 3 0 1 1 9.88 9.88" />
                <line x1="1" y1="1" x2="23" y2="23" />
              </svg>
            </button>
          </div>

          <button type="submit" class="chinh">Đăng nhập</button>
        </form>
      </div>
    </section>

    <figure class="anh">
      <img src="../SinhVien/HinhAnh/DangNhap.png" alt="Lễ tốt nghiệp">
    </figure>
  </main>

  <script>
    const mk = document.getElementById('mat_khau');
    const nut = document.getElementById('hienMK');
    nut.addEventListener('click', () => {
      const an = mk.type === 'password';
      mk.type = an ? 'text' : 'password';
      nut.classList.toggle('dang-hien', an);
      nut.setAttribute('aria-label', an ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    });
    document.getElementById('formDangNhap').addEventListener('submit', e => {
      const ten = document.getElementById('ten_dang_nhap');
      if (!ten.value.trim() || !mk.value) {
        e.preventDefault();
        (ten.value.trim() ? mk : ten).focus();
        if (!document.querySelector('.loi')) {
          const d = document.createElement('div');
          d.className = 'loi';
          d.setAttribute('role', 'alert');
          d.textContent = 'Vui lòng nhập tên đăng nhập / mã sinh viên và mật khẩu.';
          e.target.prepend(d);
        }
      }
    });
  </script>
</body>

</html>