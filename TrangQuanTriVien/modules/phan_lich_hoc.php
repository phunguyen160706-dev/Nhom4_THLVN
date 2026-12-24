<?php
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/db.php';

$selfFile = basename(__FILE__);
$action   = $_GET['action'] ?? 'list';
$editId   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$msg      = '';
$err      = '';

$nganhHocs = $pdo->query(
    "SELECT MaNganh, TenNganh FROM NganhHoc ORDER BY MaNganh ASC"
)->fetchAll();

$lopHocPhans = $pdo->query(
    "SELECT lhp.MaLHP, lhp.HocKy, lhp.NamHoc, hp.MaHP, hp.TenHP
     FROM LopHocPhan lhp
     JOIN HocPhan hp ON hp.MaHP = lhp.MaHP
     ORDER BY lhp.MaLHP ASC"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['post_action'] ?? '';

    if ($postAction === 'add') {
        $maLHP    = strtoupper(trim($_POST['MaLHP'] ?? ''));
        $maHP     = strtoupper(trim($_POST['MaHP'] ?? ''));
        $tenHP    = trim($_POST['TenHP'] ?? '');
        $soTinChi = (int)($_POST['SoTinChi'] ?? 3);
        $maNganh  = trim($_POST['MaNganh'] ?? ($nganhHocs[0]['MaNganh'] ?? 'CNTT'));
        $hocKy    = trim($_POST['HocKy'] ?? 'HK1');
        $namHoc   = trim($_POST['NamHoc'] ?? '2026-2027');
        $thu      = trim($_POST['Thu'] ?? '');
        $tietBD   = (int)($_POST['TietBatDau'] ?? 1);
        $soTiet   = (int)($_POST['SoTiet'] ?? 3);
        $gioBD    = substr($_POST['GioBatDau'] ?? '07:00', 0, 5) . ':00';
        $gioKT    = substr($_POST['GioKetThuc'] ?? '09:30', 0, 5) . ':00';
        $phong    = trim($_POST['PhongHoc'] ?? '');

        if ($maLHP === '' || $maHP === '' || $maNganh === '' || $thu === '' || $phong === '' || $hocKy === '' || $namHoc === '') {
            $err = 'Vui lòng nhập đầy đủ thông tin vào form.';
        } elseif ($soTinChi < 1 || $tietBD < 1 || $soTiet < 1) {
            $err = 'Số tín chỉ, tiết bắt đầu và số tiết phải lớn hơn 0.';
        } elseif ($gioKT <= $gioBD) {
            $err = 'Giờ kết thúc phải lớn hơn giờ bắt đầu.';
        } else {
            try {
                $pdo->beginTransaction();

                $chkHP = $pdo->prepare("SELECT COUNT(*) FROM HocPhan WHERE MaHP = :mahp");
                $chkHP->execute([':mahp' => $maHP]);
                if ((int)$chkHP->fetchColumn() === 0) {
                    $tenHPFinal = $tenHP !== '' ? $tenHP : $maHP;
                    $insHP = $pdo->prepare(
                        "INSERT INTO HocPhan (MaHP, TenHP, SoTinChi, MaNganh)
                         VALUES (:mahp, :tenhp, :stc, :manganh)"
                    );
                    $insHP->execute([
                        ':mahp'    => $maHP,
                        ':tenhp'   => $tenHPFinal,
                        ':stc'     => $soTinChi,
                        ':manganh' => $maNganh,
                    ]);
                } else {
                    $updHP = $pdo->prepare(
                        "UPDATE HocPhan
                         SET TenHP = COALESCE(NULLIF(:tenhp, ''), TenHP),
                             SoTinChi = :stc,
                             MaNganh = :manganh
                         WHERE MaHP = :mahp"
                    );
                    $updHP->execute([
                        ':tenhp'   => $tenHP,
                        ':stc'     => $soTinChi,
                        ':manganh' => $maNganh,
                        ':mahp'    => $maHP,
                    ]);
                }

                $chkLHP = $pdo->prepare("SELECT COUNT(*) FROM LopHocPhan WHERE MaLHP = :malhp");
                $chkLHP->execute([':malhp' => $maLHP]);
                if ((int)$chkLHP->fetchColumn() === 0) {
                    $insLHP = $pdo->prepare(
                        "INSERT INTO LopHocPhan (MaLHP, MaHP, HocKy, NamHoc)
                         VALUES (:malhp, :mahp, :hk, :nh)"
                    );
                    $insLHP->execute([
                        ':malhp' => $maLHP,
                        ':mahp'  => $maHP,
                        ':hk'    => $hocKy,
                        ':nh'    => $namHoc,
                    ]);
                } else {
                    $updLHP = $pdo->prepare(
                        "UPDATE LopHocPhan SET MaHP = :mahp, HocKy = :hk, NamHoc = :nh WHERE MaLHP = :malhp"
                    );
                    $updLHP->execute([
                        ':mahp'  => $maHP,
                        ':hk'    => $hocKy,
                        ':nh'    => $namHoc,
                        ':malhp' => $maLHP,
                    ]);
                }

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

                $pdo->commit();
                $msg = "Thêm thành công lịch học mới.";
                $action = 'list';
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $err = 'Không thể lưu lịch học mới. Vui lòng kiểm tra lại dữ liệu.';
            }
        }
    } elseif ($postAction === 'edit') {
        $id     = (int)($_POST['MaLichHoc'] ?? 0);
        $maLHP  = trim($_POST['MaLHP'] ?? '');
        $thu    = trim($_POST['Thu'] ?? '');
        $tietBD = (int)($_POST['TietBatDau'] ?? 1);
        $soTiet = (int)($_POST['SoTiet'] ?? 3);
        $gioBD  = substr($_POST['GioBatDau'] ?? '07:00', 0, 5) . ':00';
        $gioKT  = substr($_POST['GioKetThuc'] ?? '09:30', 0, 5) . ':00';
        $phong  = trim($_POST['PhongHoc'] ?? '');

        if ($maLHP === '' || $thu === '' || $phong === '') {
            $err = 'Vui lòng nhập đầy đủ thông tin.';
        } elseif ($tietBD < 1 || $soTiet < 1) {
            $err = 'Tiết bắt đầu và số tiết phải lớn hơn 0.';
        } elseif ($gioKT <= $gioBD) {
            $err = 'Giờ kết thúc phải lớn hơn giờ bắt đầu.';
        } else {
            try {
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
                $msg = "Đã cập nhật lịch học với mã lớp học phần {$maLHP}.";
                $action = 'list';
            } catch (PDOException $ex) {
                $err = 'Không thể cập nhật lịch học. Vui lòng kiểm tra lại dữ liệu.';
            }
        }
    } elseif ($postAction === 'delete') {
        $id = (int)($_POST['MaLichHoc'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM ThoiKhoaBieu WHERE MaLichHoc = :id");
            $stmt->execute([':id' => $id]);
            $msg = "Xóa lịch học thành công.";
        } catch (PDOException $ex) {
            $err = "Không thể xóa lịch học này.";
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

$lichTheoLHP = [];
foreach ($rows as $r) {
    if (!isset($lichTheoLHP[$r['MaLHP']])) {
        $lichTheoLHP[$r['MaLHP']] = [
            'Thu'        => $r['Thu'],
            'TietBatDau' => (int)$r['TietBatDau'],
            'SoTiet'     => (int)$r['SoTiet'],
            'GioBatDau'  => substr($r['GioBatDau'], 0, 5),
            'GioKetThuc' => substr($r['GioKetThuc'], 0, 5),
            'PhongHoc'   => $r['PhongHoc'],
        ];
    }
}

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
      <div class="card-desc">Nhập thông tin cho lịch học mới</div>
    </div>
    <a href="<?= e($selfFile) ?>?action=list" class="btn btn-outline btn-sm">← Về danh sách</a>
  </div>
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="post_action" value="add">
      <div class="form-grid">
        <div class="form-group">
          <label>Mã lớp học phần *</label>
          <input type="text" name="MaLHP" class="form-control" placeholder="VD: LHP08" required>
        </div>
        <div class="form-group">
          <label>Mã học phần *</label>
          <input type="text" name="MaHP" class="form-control" placeholder="VD: ATTT" required>
        </div>
        <div class="form-group">
          <label>Tên học phần</label>
          <input type="text" name="TenHP" class="form-control" placeholder="VD: An toàn thông tin">
        </div>
        <div class="form-group">
          <label>Ngành học *</label>
          <select name="MaNganh" class="form-control" required>
            <?php foreach ($nganhHocs as $nh): ?>
              <option value="<?= e($nh['MaNganh']) ?>"><?= e($nh['MaNganh'] . ' - ' . $nh['TenNganh']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Số tín chỉ *</label>
          <input type="number" min="1" max="5" name="SoTinChi" class="form-control" value="3" required>
        </div>
        <div class="form-group">
          <label>Học kỳ *</label>
          <input type="text" name="HocKy" class="form-control" value="HK1" required>
        </div>
        <div class="form-group">
          <label>Năm học *</label>
          <input type="text" name="NamHoc" class="form-control" value="2026-2027" required>
        </div>
        <div class="form-group">
          <label>Thứ *</label>
          <select name="Thu" class="form-control">
            <?php foreach (['Thứ 2','Thứ 3','Thứ 4','Thứ 5','Thứ 6','Thứ 7','Chủ nhật'] as $t): ?>
              <option value="<?= $t ?>"><?= $t ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Tiết bắt đầu *</label><input type="number" min="1" max="12" name="TietBatDau" class="form-control" value="1" required></div>
        <div class="form-group"><label>Số tiết học *</label><input type="number" min="1" max="10" name="SoTiet" class="form-control" value="3" required></div>
        <div class="form-group"><label>Giờ bắt đầu *</label><input type="time" name="GioBatDau" class="form-control" value="07:00" required></div>
        <div class="form-group"><label>Giờ kết thúc *</label><input type="time" name="GioKetThuc" class="form-control" value="09:30" required></div>
        <div class="form-group full"><label>Phòng học *</label><input type="text" name="PhongHoc" class="form-control" placeholder="VD: A3-202" required></div>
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
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="post_action" value="edit">
      <input type="hidden" name="MaLichHoc" value="<?= (int)$editRow['MaLichHoc'] ?>">
      <div class="form-grid">
        <div class="form-group">
          <label>Lớp học phần *</label>
          <select name="MaLHP" id="editMaLHPSelect" class="form-control" required>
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
            <?php foreach (['Thứ 2','Thứ 3','Thứ 4','Thứ 5','Thứ 6','Thứ 7','Chủ nhật'] as $t): ?>
              <option value="<?= $t ?>" <?= $editRow['Thu'] === $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Tiết bắt đầu *</label><input type="number" min="1" max="12" name="TietBatDau" class="form-control" value="<?= (int)$editRow['TietBatDau'] ?>" required></div>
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
<script>
(function () {
  var sel = document.getElementById('editMaLHPSelect');
  if (!sel || !sel.form) return;
  var mapData = <?= json_encode($lichTheoLHP, JSON_UNESCAPED_UNICODE) ?>;
  var form = sel.form;

  sel.addEventListener('change', function () {
    var info = mapData[this.value];
    if (!info) return;
    if (form.elements['Thu']) form.elements['Thu'].value = info.Thu;
    if (form.elements['TietBatDau']) form.elements['TietBatDau'].value = info.TietBatDau;
    if (form.elements['SoTiet']) form.elements['SoTiet'].value = info.SoTiet;
    if (form.elements['GioBatDau']) form.elements['GioBatDau'].value = info.GioBatDau;
    if (form.elements['GioKetThuc']) form.elements['GioKetThuc'].value = info.GioKetThuc;
    if (form.elements['PhongHoc']) form.elements['PhongHoc'].value = info.PhongHoc;
  });
})();
</script>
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
            <th>Thứ / Tiết bắt đầu / Số tiết học</th>
            <th>Giờ học</th>
            <th>Phòng</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row):
            $confirmMsg = 'Bạn có chắc chắn xóa lịch học có mã học phần "' . $row['MaLHP'] . '" này không?';
          ?>
          <tr>
            <td><span class="badge badge-gv"><?= e($row['MaLHP']) ?></span></td>
            <td><strong><?= e($row['MaHP']) ?></strong> — <?= e($row['TenHP']) ?></td>
            <td><?= e($row['HocKy'] . ' (' . $row['NamHoc'] . ')') ?></td>
            <td><?= e($row['Thu']) ?> • Tiết bắt đầu <?= (int)$row['TietBatDau'] ?> • Số tiết <?= (int)$row['SoTiet'] ?></td>
            <td><?= e(substr($row['GioBatDau'], 0, 5)) ?> - <?= e(substr($row['GioKetThuc'], 0, 5)) ?></td>
            <td><strong><?= e($row['PhongHoc']) ?></strong></td>
            <td>
              <div class="action-cell">
                <?php if ($action !== 'delete'): ?>
                  <a href="<?= e($selfFile) ?>?action=edit&id=<?= (int)$row['MaLichHoc'] ?>" class="btn btn-warning btn-sm">Sửa</a>
                <?php endif; ?>
                <form method="post" class="js-delete-form" data-msg="<?= e($confirmMsg) ?>">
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