//được ròi
<?php
require_once __DIR__ . '/../config/db.php';

$selfFile = basename(__FILE__);
$action   = $_GET['action'] ?? 'list';
$editId   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$msg      = '';
$err      = '';

$lopHocPhans = $pdo->query(
    "SELECT lhp.MaLHP, lhp.HocKy, lhp.NamHoc, hp.MaHP, hp.TenHP
     FROM LopHocPhan lhp
     JOIN HocPhan hp ON hp.MaHP = lhp.MaHP
     ORDER BY lhp.MaLHP ASC"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['post_action'] ?? '';

    if ($postAction === 'add' || $postAction === 'edit') {
        $maLHP   = trim($_POST['MaLHP'] ?? '');
        $thu     = trim($_POST['Thu'] ?? '');
        $tietBD  = (int)($_POST['TietBatDau'] ?? 1);
        $soTiet  = (int)($_POST['SoTiet'] ?? 3);
        $gioBD   = substr($_POST['GioBatDau'] ?? '07:00', 0, 5) . ':00';
        $gioKT   = substr($_POST['GioKetThuc'] ?? '09:30', 0, 5) . ':00';
        $phong   = trim($_POST['PhongHoc'] ?? '');

        if ($maLHP === '' || $thu === '' || $phong === '') {
            $err = 'Vui lòng nhập đầy đủ lớp học phần, thứ và phòng học.';
        } elseif ($tietBD < 1 || $soTiet < 1) {
            $err = 'Tiết bắt đầu và số tiết phải lớn hơn 0.';
        } elseif ($gioKT <= $gioBD) {
            $err = 'Giờ kết thúc phải lớn hơn giờ bắt đầu.';
        } else {
            try {
                if ($postAction === 'add') {
                    $stmt = $pdo->prepare(
                        "INSERT INTO ThoiKhoaBieu (MaLHP, Thu, TietBatDau, SoTiet, GioBatDau, GioKetThuc, PhongHoc)
                         VALUES (:malhp, :thu, :tietbd, :sotiet, :giobd, :giokt, :phong)"
                    );
                    $stmt->execute([
                        ':malhp'  => $maLHP,
                        ':thu'    => $thu,
                        ':tietbd' => $tietBD,
                        ':sotiet' => $soTiet,
                        ':giobd'  => $gioBD,
                        ':giokt'  => $gioKT,
                        ':phong'  => $phong,
                    ]);
                    $msg = "Đã thêm lịch học cho lớp \"{$maLHP}\" ({$thu}, phòng {$phong}).";
                    $action = 'list';
                } else {
                    $id = (int)($_POST['MaLichHoc'] ?? 0);
                    $stmt = $pdo->prepare(
                        "UPDATE ThoiKhoaBieu
                         SET MaLHP = :malhp, Thu = :thu, TietBatDau = :tietbd, SoTiet = :sotiet,
                             GioBatDau = :giobd, GioKetThuc = :giokt, PhongHoc = :phong
                         WHERE MaLichHoc = :id"
                    );
                    $stmt->execute([
                        ':malhp'  => $maLHP,
                        ':thu'    => $thu,
                        ':tietbd' => $tietBD,
                        ':sotiet' => $soTiet,
                        ':giobd'  => $gioBD,
                        ':giokt'  => $gioKT,
                        ':phong'  => $phong,
                        ':id'     => $id,
                    ]);
                    $msg = "Đã cập nhật lịch học #{$id} ({$maLHP}).";
                    $action = 'list';
                }
            } catch (PDOException $ex) {
                $err = 'Không thể lưu lịch học. Vui lòng kiểm tra lại dữ liệu.';
            }
        }
    } elseif ($postAction === 'delete') {
        $id = (int)($_POST['MaLichHoc'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM ThoiKhoaBieu WHERE MaLichHoc = :id");
            $stmt->execute([':id' => $id]);
            $msg = "Đã xóa lịch học #{$id}.";
        } catch (PDOException $ex) {
            $err = "Không thể xóa lịch học #{$id}.";
        }
        $action = 'delete';
    }
}

$rows = $pdo->query(
    "SELECT tkb.*, hp.MaHP, hp.TenHP, lhp.HocKy, lhp.NamHoc
     FROM ThoiKhoaBieu tkb
     JOIN LopHocPhan lhp ON lhp.MaLHP = tkb.MaLHP
     JOIN HocPhan hp ON hp.MaHP = lhp.MaHP
     ORDER BY tkb.MaLichHoc DESC"
)->fetchAll();

$editRow = null;
if ($action === 'edit' && count($rows) > 0) {
    foreach ($rows as $r) {
        if ((int)$r['MaLichHoc'] === $editId) {
            $editRow = $r;
            break;
        }
    }
    if (!$editRow) $editRow = $rows[0];
}

$titles = [
    'list'   => 'Danh sách lịch học',
    'add'    => 'Thêm lịch học mới',
    'edit'   => 'Sửa lịch học',
    'delete' => 'Xóa lịch học',
];

$basePath = '../';
$pageTitle = $titles[$action] ?? 'Phân lịch học';
$breadcrumb = 'Phân lịch học / ' . $pageTitle;
$activeModule = 'phan_lich_hoc';
$activeAction = $action;
include __DIR__ . '/../includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<?php if ($action === 'add'): ?>
<section class="card">
  <div class="card-header">
    <div>
      <div class="card-title">Thêm lịch học mới</div>
      <div class="card-desc">Phân bổ lớp học phần theo thứ, tiết, giờ và phòng học</div>
    </div>
    <a href="<?= e($selfFile) ?>?action=list" class="btn btn-outline btn-sm">← Về danh sách</a>
  </div>
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="post_action" value="add">
      <div class="form-grid">
        <div class="form-group">
          <label>Lớp học phần *</label>
          <select name="MaLHP" class="form-control" required>
            <?php foreach ($lopHocPhans as $lhp): ?>
              <option value="<?= e($lhp['MaLHP']) ?>"><?= e($lhp['MaLHP'] . ' - ' . $lhp['TenHP'] . ' (' . $lhp['HocKy'] . ')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Thứ *</label>
          <select name="Thu" class="form-control">
            <?php foreach (['Thứ 2','Thứ 3','Thứ 4','Thứ 5','Thứ 6','Thứ 7'] as $t): ?>
              <option value="<?= $t ?>"><?= $t ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Tiết bắt đầu *</label><input type="number" min="1" max="15" name="TietBatDau" class="form-control" value="1" required></div>
        <div class="form-group"><label>Số tiết *</label><input type="number" min="1" max="10" name="SoTiet" class="form-control" value="3" required></div>
        <div class="form-group"><label>Giờ bắt đầu *</label><input type="time" name="GioBatDau" class="form-control" value="07:00" required></div>
        <div class="form-group"><label>Giờ kết thúc *</label><input type="time" name="GioKetThuc" class="form-control" value="09:30" required></div>
        <div class="form-group full"><label>Phòng học *</label><input type="text" name="PhongHoc" class="form-control" placeholder="VD: A2-304" required></div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Lưu lịch học</button>
        <button type="reset" class="btn btn-outline">Nhập lại</button>
      </div>
    </form>
  </div>
</section>
<?php else: ?>

<?php if ($action === 'edit' && $editRow): ?>
<section class="card">
  <div class="card-header">
    <div>
      <div class="card-title">Đang sửa lịch học #<?= (int)$editRow['MaLichHoc'] ?> — <?= e($editRow['MaLHP']) ?></div>
      <div class="card-desc">Cập nhật thông tin thời khóa biểu rồi bấm Lưu</div>
    </div>
  </div>
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="post_action" value="edit">
      <input type="hidden" name="MaLichHoc" value="<?= (int)$editRow['MaLichHoc'] ?>">
      <div class="form-grid">
        <div class="form-group">
          <label>Lớp học phần *</label>
          <select name="MaLHP" class="form-control" required>
            <?php foreach ($lopHocPhans as $lhp): ?>
              <option value="<?= e($lhp['MaLHP']) ?>" <?= $editRow['MaLHP'] === $lhp['MaLHP'] ? 'selected' : '' ?>>
                <?= e($lhp['MaLHP'] . ' - ' . $lhp['TenHP'] . ' (' . $lhp['HocKy'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Thứ *</label>
          <select name="Thu" class="form-control">
            <?php foreach (['Thứ 2','Thứ 3','Thứ 4','Thứ 5','Thứ 6','Thứ 7'] as $t): ?>
              <option value="<?= $t ?>" <?= $editRow['Thu'] === $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Tiết bắt đầu *</label><input type="number" min="1" max="15" name="TietBatDau" class="form-control" value="<?= (int)$editRow['TietBatDau'] ?>" required></div>
        <div class="form-group"><label>Số tiết *</label><input type="number" min="1" max="10" name="SoTiet" class="form-control" value="<?= (int)$editRow['SoTiet'] ?>" required></div>
        <div class="form-group"><label>Giờ bắt đầu *</label><input type="time" name="GioBatDau" class="form-control" value="<?= e(substr($editRow['GioBatDau'], 0, 5)) ?>" required></div>
        <div class="form-group"><label>Giờ kết thúc *</label><input type="time" name="GioKetThuc" class="form-control" value="<?= e(substr($editRow['GioKetThuc'], 0, 5)) ?>" required></div>
        <div class="form-group full"><label>Phòng học *</label><input type="text" name="PhongHoc" class="form-control" value="<?= e($editRow['PhongHoc']) ?>" required></div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Cập nhật lịch học</button>
        <a href="<?= e($selfFile) ?>?action=list" class="btn btn-outline">Hủy</a>
      </div>
    </form>
  </div>
</section>
<?php endif; ?>

<section class="card">
  <div class="card-header">
    <div>
      <div class="card-title"><?= e($pageTitle) ?></div>
      <div class="card-desc">Tổng cộng <?= count($rows) ?> lịch học</div>
    </div>
    <a href="<?= e($selfFile) ?>?action=add" class="btn btn-primary btn-sm">+ Thêm lịch học</a>
  </div>
  <div class="card-body">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Mã LHP</th>
            <th>Học phần</th>
            <th>Học kỳ / Năm học</th>
            <th>Thứ / Tiết</th>
            <th>Giờ học</th>
            <th>Phòng</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
          <tr>
            <td><span class="badge badge-gv"><?= e($row['MaLHP']) ?></span></td>
            <td><strong><?= e($row['MaHP']) ?></strong> — <?= e($row['TenHP']) ?></td>
            <td><?= e($row['HocKy'] . ' (' . $row['NamHoc'] . ')') ?></td>
            <td><?= e($row['Thu']) ?> • Tiết <?= (int)$row['TietBatDau'] ?> (<?= (int)$row['SoTiet'] ?> tiết)</td>
            <td><?= e(substr($row['GioBatDau'], 0, 5)) ?> - <?= e(substr($row['GioKetThuc'], 0, 5)) ?></td>
            <td><strong><?= e($row['PhongHoc']) ?></strong></td>
            <td>
              <div class="action-cell">
                <?php if ($action !== 'delete'): ?>
                  <a href="<?= e($selfFile) ?>?action=edit&id=<?= (int)$row['MaLichHoc'] ?>" class="btn btn-warning btn-sm">Sửa</a>
                <?php endif; ?>
                <form method="post" onsubmit="return confirm('Xác nhận xóa lịch học này?');">
                  <input type="hidden" name="post_action" value="delete">
                  <input type="hidden" name="MaLichHoc" value="<?= (int)$row['MaLichHoc'] ?>">
                  <button type="submit" class="btn <?= $action === 'delete' ? 'btn-danger' : 'btn-danger-soft' ?> btn-sm">Xóa</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
//hello nhé