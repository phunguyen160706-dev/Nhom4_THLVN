<?php
require_once __DIR__ . '/../includes/auth_guard.php';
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
        $maLHP = trim($_POST['MaLHP'] ?? '');
        $ngay  = trim($_POST['NgayThi'] ?? '');
        $gioBD = substr($_POST['GioBatDau'] ?? '07:30', 0, 5) . ':00';
        $gioKT = substr($_POST['GioKetThuc'] ?? '09:00', 0, 5) . ':00';
        $phong = trim($_POST['PhongThi'] ?? '');
        $ht    = trim($_POST['HinhThucThi'] ?? '');

        if ($maLHP === '' || $ngay === '' || $phong === '' || $ht === '') {
            $err = 'Vui lòng nhập đầy đủ lớp học phần, ngày thi, phòng thi và hình thức thi.';
        } elseif ($gioKT <= $gioBD) {
            $err = 'Giờ kết thúc thi phải lớn hơn giờ bắt đầu thi.';
        } else {
            try {
                if ($postAction === 'add') {
                    $stmt = $pdo->prepare(
                        "INSERT INTO LichThi (MaLHP, NgayThi, GioBatDau, GioKetThuc, PhongThi, HinhThucThi)
                         VALUES (:malhp, :ngay, :giobd, :giokt, :phong, :ht)"
                    );
                    $stmt->execute([
                        ':malhp' => $maLHP,
                        ':ngay'  => $ngay,
                        ':giobd' => $gioBD,
                        ':giokt' => $gioKT,
                        ':phong' => $phong,
                        ':ht'    => $ht,
                    ]);
                    $msg = "Đã thêm lịch thi cho lớp \"{$maLHP}\".";
                    $action = 'list';
                } else {
                    $id = (int)($_POST['MaLichThi'] ?? 0);
                    $stmt = $pdo->prepare(
                        "UPDATE LichThi
                         SET MaLHP = :malhp, NgayThi = :ngay, GioBatDau = :giobd, GioKetThuc = :giokt,
                             PhongThi = :phong, HinhThucThi = :ht
                         WHERE MaLichThi = :id"
                    );
                    $stmt->execute([
                        ':malhp' => $maLHP,
                        ':ngay'  => $ngay,
                        ':giobd' => $gioBD,
                        ':giokt' => $gioKT,
                        ':phong' => $phong,
                        ':ht'    => $ht,
                        ':id'    => $id,
                    ]);
                    $msg = "Đã cập nhật lịch thi với mã lịch thi " . $maLHP . ".";
                    $action = 'list';
                }
            } catch (PDOException $ex) {
                $err = 'Không thể lưu lịch thi. Vui lòng kiểm tra lại dữ liệu.';
            }
        }
    } elseif ($postAction === 'delete') {
        $id = (int)($_POST['MaLichThi'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM LichThi WHERE MaLichThi = :id");
            $stmt->execute([':id' => $id]);
            $msg = "Đã xóa lịch thi #{$id}.";
        } catch (PDOException $ex) {
            $err = "Không thể xóa lịch thi #{$id}.";
        }
        $action = 'delete';
    }
}

$rows = $pdo->query(
    "SELECT lt.*, hp.MaHP, hp.TenHP
     FROM LichThi lt
     JOIN LopHocPhan lhp ON lhp.MaLHP = lt.MaLHP
     JOIN HocPhan hp ON hp.MaHP = lhp.MaHP
     ORDER BY lt.NgayThi ASC, lt.GioBatDau ASC"
)->fetchAll();

$lichThiTheoLHP = [];
foreach ($rows as $r) {
    if (!isset($lichThiTheoLHP[$r['MaLHP']])) {
        $lichThiTheoLHP[$r['MaLHP']] = [
            'NgayThi'     => $r['NgayThi'],
            'GioBatDau'  => substr($r['GioBatDau'], 0, 5),
            'GioKetThuc' => substr($r['GioKetThuc'], 0, 5),
            'PhongThi'    => $r['PhongThi'],
            'HinhThucThi' => $r['HinhThucThi'],
        ];
    }
}

$editRow = null;
if ($action === 'edit' && $editId > 0) {
    $stmtEdit = $pdo->prepare(
        "SELECT lt.*, hp.MaHP, hp.TenHP
         FROM LichThi lt
         JOIN LopHocPhan lhp ON lhp.MaLHP = lt.MaLHP
         JOIN HocPhan hp ON hp.MaHP = lhp.MaHP
         WHERE lt.MaLichThi = :id
         LIMIT 1"
    );
    $stmtEdit->execute([':id' => $editId]);
    $editRow = $stmtEdit->fetch() ?: null;
}

$titles = [
    'list'   => 'Danh sách lịch thi',
    'add'    => 'Thêm lịch thi mới',
    'edit'   => 'Sửa lịch thi',
    'delete' => 'Xóa lịch thi',
];

$basePath = '../';
$pageTitle = $titles[$action] ?? 'Phân lịch thi';
$breadcrumb = 'Phân lịch thi / ' . $pageTitle;
$activeModule = 'lich_thi';
$activeAction = $action;
include __DIR__ . '/../includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<?php if ($action === 'add'): ?>
<section class="card">
  <div class="card-header">
    <div>
      <div class="card-title">Thêm lịch thi mới</div>
      <div class="card-desc">Điền thông tin yêu cầu vào  thi</div>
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
        <div class="form-group"><label>Ngày thi *</label><input type="date" name="NgayThi" class="form-control" required></div>
        <div class="form-group"><label>Giờ bắt đầu *</label><input type="time" name="GioBatDau" class="form-control" value="07:30" required></div>
        <div class="form-group"><label>Giờ kết thúc *</label><input type="time" name="GioKetThuc" class="form-control" value="09:00" required></div>
        <div class="form-group"><label>Phòng thi *</label><input type="text" name="PhongThi" class="form-control" required></div>
        <div class="form-group">
          <label>Hình thức thi *</label>
          <select name="HinhThucThi" class="form-control">
            <option value="Tự luận">Tự luận</option>
            <option value="Trắc nghiệm">Trắc nghiệm</option>
            <option value="Thực hành máy tính">Thực hành máy tính</option>
            <option value="Vấn đáp">Vấn đáp</option>
            <option value="Bài luận">Bài luận</option>
          </select>
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Lưu lịch thi</button>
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
      <div class="card-title">Đang sửa lịch thi — <span id="editMaLHP"><?= e($editRow['MaLHP']) ?></span></div>
      <div class="card-desc">Chỉnh sửa thông tin lịch thi rồi nhấn. Cập nhật</div>
    </div>
  </div>
  <div class="card-body">
    <form method="post" id="formEditLichThi">
      <input type="hidden" name="post_action" value="edit">
      <input type="hidden" name="MaLichThi" value="<?= (int)$editRow['MaLichThi'] ?>">
      <div class="form-grid">
        <div class="form-group">
          <label>Lớp học phần *</label>
          <select name="MaLHP" id="selectEditMaLHP" class="form-control" required>
            <?php foreach ($lopHocPhans as $lhp): ?>
              <option value="<?= e($lhp['MaLHP']) ?>" <?= $editRow['MaLHP'] === $lhp['MaLHP'] ? 'selected' : '' ?>>
                <?= e($lhp['MaLHP'] . ' - ' . $lhp['TenHP'] . ' (' . $lhp['HocKy'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
          <small id="editLhpNote" style="display:none;margin-top:6px;color:#b45309;font-size:12px;"></small>
        </div>
        <div class="form-group"><label>Ngày thi (mm/dd/yyyy) *</label><input type="date" name="NgayThi" class="form-control" value="<?= e($editRow['NgayThi']) ?>" required></div>
        <div class="form-group"><label>Giờ bắt đầu thi *</label><input type="time" name="GioBatDau" class="form-control" value="<?= e(substr($editRow['GioBatDau'], 0, 5)) ?>" required></div>
        <div class="form-group"><label>Giờ kết thúc *</label><input type="time" name="GioKetThuc" class="form-control" value="<?= e(substr($editRow['GioKetThuc'], 0, 5)) ?>" required></div>
        <div class="form-group"><label>Phòng thi *</label><input type="text" name="PhongThi" class="form-control" value="<?= e($editRow['PhongThi']) ?>" required></div>
        <div class="form-group">
          <label>Hình thức thi *</label>
          <select name="HinhThucThi" class="form-control">
            <?php foreach (['Tự luận','Trắc nghiệm','Thực hành máy tính','Vấn đáp','Bài luận','Vấn đáp / Đồ án'] as $ht): ?>
              <option value="<?= e($ht) ?>" <?= $editRow['HinhThucThi'] === $ht ? 'selected' : '' ?>><?= e($ht) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Cập nhật lịch thi</button>
        <a href="<?= e($selfFile) ?>?action=list" class="btn btn-outline">Hủy</a>
      </div>
    </form>
  </div>
</section>
<script>
(function () {
  var sel = document.getElementById('selectEditMaLHP');
  var form = document.getElementById('formEditLichThi');
  var note = document.getElementById('editLhpNote');
  if (!sel || !form) return;

  var mapData = <?= json_encode($lichThiTheoLHP, JSON_UNESCAPED_UNICODE) ?>;

  function applyLhpData(maLhp) {
    var titleSpan = document.getElementById('editMaLHP');
    if (titleSpan) titleSpan.textContent = maLhp;

    var info = mapData[maLhp];
    if (info) {
      if (form.elements['NgayThi']) form.elements['NgayThi'].value = info.NgayThi || '';
      if (form.elements['GioBatDau']) form.elements['GioBatDau'].value = info.GioBatDau || '07:30';
      if (form.elements['GioKetThuc']) form.elements['GioKetThuc'].value = info.GioKetThuc || '09:00';
      if (form.elements['PhongThi']) form.elements['PhongThi'].value = info.PhongThi || '';
      if (form.elements['HinhThucThi']) form.elements['HinhThucThi'].value = info.HinhThucThi || 'Tự luận';
      if (note) {
        note.style.display = 'none';
        note.textContent = '';
      }
    } else if (note) {
      note.style.display = 'block';
      note.textContent = 'Lớp học phần này chưa có lịch thi trong danh sách, bạn hãy nhập lịch thi mới rồi bấm. Cập nhật.';
    }
  }

  sel.addEventListener('change', function () {
    applyLhpData(this.value);
  });
})();
</script>
<?php endif; ?>

<section class="card">
  <div class="card-header">
    <div>
      <div class="card-title"><?= e($pageTitle) ?></div>
      <div class="card-desc">Tổng cộng <?= count($rows) ?> lịch thi</div>
    </div>
    <a href="<?= e($selfFile) ?>?action=add" class="btn btn-primary btn-sm">+ Thêm lịch thi</a>
  </div>
  <div class="card-body">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Mã LHP</th>
            <th>Môn thi</th>
            <th>Ngày thi</th>
            <th>Giờ thi</th>
            <th>Phòng thi</th>
            <th>Hình thức</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row):
            $confirmMsg = 'Bạn có muốn xóa lịch thi của lớp học phần "' . $row['MaLHP'] . '" này không?';
          ?>
          <tr>
            <td><span class="badge badge-gv"><?= e($row['MaLHP']) ?></span></td>
            <td><strong><?= e($row['MaHP']) ?></strong> — <?= e($row['TenHP']) ?></td>
            <td><?= e($row['NgayThi']) ?></td>
            <td><strong><?= e(substr($row['GioBatDau'], 0, 5)) ?> - <?= e(substr($row['GioKetThuc'], 0, 5)) ?></strong></td>
            <td><strong><?= e($row['PhongThi']) ?></strong></td>
            <td><span class="badge badge-warn"><?= e($row['HinhThucThi']) ?></span></td>
            <td>
              <div class="action-cell">
                <?php if ($action !== 'delete'): ?>
                  <a href="<?= e($selfFile) ?>?action=edit&id=<?= (int)$row['MaLichThi'] ?>" class="btn btn-warning btn-sm">Sửa</a>
                <?php endif; ?>
                <form method="post" class="js-delete-form" data-msg="<?= e($confirmMsg) ?>">
                  <input type="hidden" name="post_action" value="delete">
                  <input type="hidden" name="MaLichThi" value="<?= (int)$row['MaLichThi'] ?>">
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

<div id="delModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.55);z-index:9999;align-items:center;justify-content:center;padding:16px;">
  <div style="background:#fff;color:#0f172a;width:100%;max-width:420px;border-radius:12px;padding:24px;box-shadow:0 20px 40px rgba(0,0,0,0.25);text-align:center;">
    <h3 style="margin:0 0 10px;font-size:18px;font-weight:700;">Xác nhận xóa</h3>
    <p id="delModalText" style="margin:0 0 22px;font-size:14px;color:#475569;"></p>
    <div style="display:flex;gap:10px;">
      <button type="button" id="btnDelOk" style="flex:1;padding:10px 14px;border:none;border-radius:8px;background:#dc2626;color:#fff;font-size:14px;font-weight:600;cursor:pointer;">Đồng ý</button>
      <button type="button" id="btnDelCancel" style="flex:1;padding:10px 14px;border:1px solid #cbd5e1;border-radius:8px;background:#f8fafc;color:#334155;font-size:14px;font-weight:600;cursor:pointer;">Hủy</button>
    </div>
  </div>
</div>

<script>
(function () {
  var modal = document.getElementById('delModal');
  var text = document.getElementById('delModalText');
  var btnOk = document.getElementById('btnDelOk');
  var btnCancel = document.getElementById('btnDelCancel');
  var currentForm = null;

  document.querySelectorAll('.js-delete-form').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      currentForm = f;
      text.textContent = f.getAttribute('data-msg');
      modal.style.display = 'flex';
    });
  });

  function hideModal() {
    modal.style.display = 'none';
    currentForm = null;
  }

  btnOk.addEventListener('click', function () {
    if (currentForm) currentForm.submit();
  });
  btnCancel.addEventListener('click', hideModal);
  modal.addEventListener('click', function (e) {
    if (e.target === modal) hideModal();
  });
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>