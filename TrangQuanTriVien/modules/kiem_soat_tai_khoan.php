<?php
require_once __DIR__ . '/../config/db.php';

$selfFile = basename(__FILE__);
$action   = $_GET['action'] ?? 'list';
$msg      = '';
$err      = '';

$nganhHocs = $pdo->query("SELECT MaNganh, TenNganh FROM NganhHoc ORDER BY TenNganh ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['post_action'] ?? '';

    if ($postAction === 'add') {
        $username  = trim($_POST['TenDangNhap'] ?? '');
        $password  = $_POST['MatKhauTK'] ?? '';
        $vaiTro    = $_POST['VaiTro'] ?? 'SinhVien';
        $trangThai = $_POST['TrangThai'] ?? 'HoatDong';
        $maSV      = trim($_POST['MaSV'] ?? '');
        $hoTen     = trim($_POST['HoTen'] ?? '');
        $maNganh   = trim($_POST['MaNganh'] ?? ($nganhHocs[0]['MaNganh'] ?? ''));

        if ($username === '' || $password === '') {
            $err = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
        } elseif (($maSV !== '' || $hoTen !== '') && ($maSV === '' || $hoTen === '')) {
            $err = 'Vui lòng nhập đầy đủ cả Mã sinh viên và Họ tên.';
        } else {
            $checkUser = $pdo->prepare("SELECT COUNT(*) FROM TaiKhoan WHERE TenDangNhap = :u");
            $checkUser->execute([':u' => $username]);

            if ((int)$checkUser->fetchColumn() > 0) {
                $err = 'Tên đăng nhập đã tồn tại hoặc dữ liệu không hợp lệ.';
            } else {
                try {
                    $pdo->beginTransaction();

                    $stmt = $pdo->prepare(
                        "INSERT INTO TaiKhoan (TenDangNhap, MatKhauTK, VaiTro, TrangThai)
                         VALUES (:u, :p, :v, :t)"
                    );
                    $stmt->execute([
                        ':u' => $username,
                        ':p' => password_hash($password, PASSWORD_DEFAULT),
                        ':v' => $vaiTro,
                        ':t' => $trangThai,
                    ]);
                    $newMaTK = (int)$pdo->lastInsertId();

                    if ($maSV !== '' && $hoTen !== '') {
                        $stmtSV = $pdo->prepare(
                            "INSERT INTO SinhVien (MaSV, HoTen, MaNganh, MaTK)
                             VALUES (:masv, :hoten, :manganh, :matk)"
                        );
                        $stmtSV->execute([
                            ':masv'    => $maSV,
                            ':hoten'   => $hoTen,
                            ':manganh' => $maNganh,
                            ':matk'    => $newMaTK,
                        ]);
                        $msg = "Đã thêm thành công cho sinh viên \"{$hoTen}\" có mã sinh viên là \"{$maSV}\"";
                    } else {
                        $msg = "Đã thêm thành công tài khoản \"{$username}\"";
                    }

                    $pdo->commit();
                    $action = 'list';
                } catch (PDOException $ex) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $err = 'Mã sinh viên hoặc tên đăng nhập đã tồn tại, dữ liệu không hợp lệ.';
                }
            }
        }
    } elseif ($postAction === 'update_role') {
        $id        = (int)($_POST['MaTK'] ?? 0);
        $vaiTro    = $_POST['VaiTro'] ?? 'SinhVien';
        $trangThai = $_POST['TrangThai'] ?? 'HoatDong';

        $info = $pdo->prepare("SELECT HoTen, MaSV FROM SinhVien WHERE MaTK = :id LIMIT 1");
        $info->execute([':id' => $id]);
        $sv = $info->fetch();

        $stmt = $pdo->prepare("UPDATE TaiKhoan SET VaiTro = :v, TrangThai = :t WHERE MaTK = :id");
        $stmt->execute([':v' => $vaiTro, ':t' => $trangThai, ':id' => $id]);

        $msg = ($sv && $sv['HoTen'] && $sv['MaSV'])
            ? "Đã cập nhật thành công trạng thái mới cho sinh viên \"{$sv['HoTen']}\" có mã sinh viên là \"{$sv['MaSV']}\""
            : "Đã cập nhật trạng thái mới cho tài khoản.";
        $action = 'role';
    } elseif ($postAction === 'delete') {
        $id = (int)($_POST['MaTK'] ?? 0);

        $info = $pdo->prepare("SELECT HoTen, MaSV FROM SinhVien WHERE MaTK = :id LIMIT 1");
        $info->execute([':id' => $id]);
        $sv = $info->fetch();
        $targetText = ($sv && $sv['HoTen'] && $sv['MaSV'])
            ? "sinh viên \"{$sv['HoTen']}\" có mã sinh viên là \"{$sv['MaSV']}\""
            : "tài khoản #{$id}";

        try {
            $stmt = $pdo->prepare("DELETE FROM TaiKhoan WHERE MaTK = :id");
            $stmt->execute([':id' => $id]);
            $msg = "Đã xóa thành công cho {$targetText}";
        } catch (PDOException $ex) {
            $err = "Không thể xóa {$targetText} vì đang được liên kết dữ liệu.";
        }
        $action = 'delete';
    }
}

$accounts = $pdo->query(
    "SELECT tk.*, sv.MaSV, sv.HoTen, sv.MaNganh
     FROM TaiKhoan tk
     LEFT JOIN SinhVien sv ON sv.MaTK = tk.MaTK
     ORDER BY tk.MaTK DESC"
)->fetchAll();

$titles = [
    'list'   => 'Danh sách tài khoản',
    'add'    => 'Thêm tài khoản mới',
    'role'   => 'Cập nhật quyền tài khoản',
    'delete' => 'Xóa tài khoản',
];

$basePath     = '../';
$pageTitle    = $titles[$action] ?? 'Kiểm soát tài khoản';
$breadcrumb   = 'Kiểm soát tài khoản / ' . $pageTitle;
$activeModule = 'tai_khoan';
$activeAction = $action;
include __DIR__ . '/../includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<?php if ($action === 'add'): ?>
<section class="card">
  <div class="card-header">
    <div>
      <div class="card-title">Thêm tài khoản mới</div>
      <div class="card-desc">Tạo mới tài khoản và liên kết sinh viên, ngành học</div>
    </div>
    <a href="<?= e($selfFile) ?>?action=list" class="btn btn-outline btn-sm">← Về danh sách</a>
  </div>
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="post_action" value="add">
      <div class="form-grid">
        <div class="form-group">
          <label>Tên đăng nhập *</label>
          <input type="text" name="TenDangNhap" class="form-control" required placeholder="VD: 4551050099">
        </div>
        <div class="form-group">
          <label>Mật khẩu *</label>
          <input type="password" name="MatKhauTK" class="form-control" required minlength="4">
        </div>
        <div class="form-group">
          <label>Vai trò tài khoản *</label>
          <select name="VaiTro" class="form-control">
            <option value="SinhVien">SinhVien</option>
            <option value="Admin">Admin</option>
          </select>
        </div>
        <div class="form-group">
          <label>Trạng thái</label>
          <select name="TrangThai" class="form-control">
            <option value="HoatDong">HoatDong</option>
            <option value="BiKhoa">BiKhoa</option>
          </select>
        </div>
        <div class="form-group">
          <label>Mã sinh viên</label>
          <input type="text" name="MaSV" class="form-control" placeholder="VD: 4551050099">
        </div>
        <div class="form-group">
          <label>Họ tên sinh viên</label>
          <input type="text" name="HoTen" class="form-control" placeholder="VD: Nguyễn Văn Minh">
        </div>
        <div class="form-group full">
          <label>Ngành học</label>
          <select name="MaNganh" class="form-control">
            <?php foreach ($nganhHocs as $nh): ?>
              <option value="<?= e($nh['MaNganh']) ?>"><?= e($nh['MaNganh'] . ' - ' . $nh['TenNganh']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Lưu tài khoản</button>
        <button type="reset" class="btn btn-outline">Nhập lại</button>
      </div>
    </form>
  </div>
</section>
<?php else: ?>
<section class="card">
  <div class="card-header">
    <div>
      <div class="card-title"><?= e($pageTitle) ?></div>
      <div class="card-desc">Tổng cộng <?= count($accounts) ?> tài khoản trong hệ thống</div>
    </div>
    <a href="<?= e($selfFile) ?>?action=add" class="btn btn-primary btn-sm">+ Thêm tài khoản</a>
  </div>
  <div class="card-body">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Mã TK</th>
            <th>Tên đăng nhập</th>
            <th>Sinh viên liên kết</th>
            <th>Ngành</th>
            <th>Vai trò</th>
            <th>Trạng thái</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($accounts as $row):
            $confirmLabel = ($row['HoTen'] && $row['MaSV'])
                ? 'sinh viên "' . $row['HoTen'] . '" có mã sinh viên là "' . $row['MaSV'] . '"'
                : 'tài khoản "' . $row['TenDangNhap'] . '"';
          ?>
          <tr>
            <td>#<?= (int)$row['MaTK'] ?></td>
            <td><strong><?= e($row['TenDangNhap']) ?></strong></td>
            <td><?= $row['HoTen'] ? e($row['HoTen'] . ' (' . $row['MaSV'] . ')') : '—' ?></td>
            <td><?= $row['MaNganh'] ? e($row['MaNganh']) : '—' ?></td>
            <?php if ($action === 'role'): ?>
            <td colspan="3">
              <form method="post" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <input type="hidden" name="post_action" value="update_role">
                <input type="hidden" name="MaTK" value="<?= (int)$row['MaTK'] ?>">
                <select name="VaiTro" class="inline-select">
                  <?php foreach (['Admin', 'SinhVien'] as $q): ?>
                    <option value="<?= $q ?>" <?= $row['VaiTro'] === $q ? 'selected' : '' ?>><?= $q ?></option>
                  <?php endforeach; ?>
                </select>
                <select name="TrangThai" class="inline-select">
                  <?php foreach (['HoatDong', 'BiKhoa'] as $tt): ?>
                    <option value="<?= $tt ?>" <?= $row['TrangThai'] === $tt ? 'selected' : '' ?>><?= $tt ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-success btn-sm">Lưu quyền</button>
              </form>
            </td>
            <?php else: ?>
            <td>
              <span class="badge <?= $row['VaiTro'] === 'Admin' ? 'badge-admin' : 'badge-sv' ?>"><?= e($row['VaiTro']) ?></span>
            </td>
            <td>
              <span class="badge <?= $row['TrangThai'] === 'HoatDong' ? 'badge-active' : 'badge-locked' ?>"><?= e($row['TrangThai']) ?></span>
            </td>
            <td>
              <div class="action-cell">
                <?php if ($action !== 'delete'): ?>
                  <a href="<?= e($selfFile) ?>?action=role" class="btn btn-warning btn-sm">Phân quyền</a>
                <?php endif; ?>
                <form method="post" onsubmit="return confirm(<?= e(json_encode('Bạn có muốn xóa ' . $confirmLabel . ' không?', JSON_UNESCAPED_UNICODE)) ?>);">
                  <input type="hidden" name="post_action" value="delete">
                  <input type="hidden" name="MaTK" value="<?= (int)$row['MaTK'] ?>">
                  <button type="submit" class="btn <?= $action === 'delete' ? 'btn-danger' : 'btn-danger-soft' ?> btn-sm">Xóa</button>
                </form>
              </div>
            </td>
            <?php endif; ?>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>