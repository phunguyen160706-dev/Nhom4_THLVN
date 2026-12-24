<?php
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/db.php';

$selfFile = basename(__FILE__);
$action   = $_GET['action'] ?? 'list';
$editId   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$msg      = '';
$err      = '';

$dangKys = $pdo->query(
    "SELECT dk.MaDK, sv.MaSV, sv.HoTen, lhp.MaLHP, hp.TenHP
     FROM DangKyHocPhan dk
     JOIN SinhVien sv ON sv.MaSV = dk.MaSV
     JOIN LopHocPhan lhp ON lhp.MaLHP = dk.MaLHP
     JOIN HocPhan hp ON hp.MaHP = lhp.MaHP
     ORDER BY dk.MaDK ASC"
)->fetchAll();

$dangKyMap = [];
foreach ($dangKys as $dk) {
    $dangKyMap[(int)$dk['MaDK']] = $dk;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['post_action'] ?? '';

    if ($postAction === 'add') {
        $maDK = (int)($_POST['MaDK'] ?? 0);
        $dqt  = (float)($_POST['DiemQuaTrinh'] ?? -1);
        $dthi = (float)($_POST['DiemThi'] ?? -1);
        $ttcb = $_POST['TrangThaiCongBo'] ?? 'DaCongBo';
        $dkInfo = $dangKyMap[$maDK] ?? null;
        $svLabel = $dkInfo
            ? "sinh viên có mã sinh viên \"{$dkInfo['MaSV']}\""
            : "sinh viên được chọn";

        if ($maDK <= 0 || $dqt < 0 || $dqt > 10 || $dthi < 0 || $dthi > 10) {
            $err = 'Vui lòng chọn sinh viên cần nhập điểm với thang điểm từ 0.0 đến 10.0';
        } else {
            $dtk = round($dqt * 0.4 + $dthi * 0.6, 2);
            $kq  = $dtk >= 4.0 ? 'Dat' : 'ChuaDat';

            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO Diem (MaDK, DiemQuaTrinh, DiemThi, DiemTongKet, KetQua, TrangThaiCongBo)
                     VALUES (:madk, :dqt, :dthi, :dtk, :kq, :ttcb)"
                );
                $stmt->execute([
                    ':madk' => $maDK,
                    ':dqt'  => $dqt,
                    ':dthi' => $dthi,
                    ':dtk'  => $dtk,
                    ':kq'   => $kq,
                    ':ttcb' => $ttcb,
                ]);
                $msg = "Đã thêm điểm thành công cho {$svLabel}.";
                $action = 'list';
            } catch (PDOException $ex) {
                $err = "Không thể thêm điểm cho {$svLabel}. Dữ liệu không hợp lệ!";
            }
        }
    } elseif ($postAction === 'edit') {
        $id   = (int)($_POST['MaDiem'] ?? 0);
        $dqt  = (float)($_POST['DiemQuaTrinh'] ?? -1);
        $dthi = (float)($_POST['DiemThi'] ?? -1);
        $ttcb = $_POST['TrangThaiCongBo'] ?? 'DaCongBo';

        $stmtInfo = $pdo->prepare(
            "SELECT sv.MaSV, sv.HoTen, hp.TenHP
             FROM Diem d
             JOIN DangKyHocPhan dk ON dk.MaDK = d.MaDK
             JOIN SinhVien sv ON sv.MaSV = dk.MaSV
             JOIN LopHocPhan lhp ON lhp.MaLHP = dk.MaLHP
             JOIN HocPhan hp ON hp.MaHP = lhp.MaHP
             WHERE d.MaDiem = :id
             LIMIT 1"
        );
        $stmtInfo->execute([':id' => $id]);
        $diemInfo = $stmtInfo->fetch();
        $svLabel = $diemInfo
            ? "sinh viên có mã sinh viên \"{$diemInfo['MaSV']}\""
            : "sinh viên này";

        if ($id <= 0 || $dqt < 0 || $dqt > 10 || $dthi < 0 || $dthi > 10) {
            $err = 'Điểm phải nằm trong thang điểm  từ 0.0 đến 10.0';
        } else {
            $dtk = round($dqt * 0.4 + $dthi * 0.6, 2);
            $kq  = $dtk >= 4.0 ? 'Dat' : 'ChuaDat';

            try {
                $stmt = $pdo->prepare(
                    "UPDATE Diem
                     SET DiemQuaTrinh = :dqt, DiemThi = :dthi, DiemTongKet = :dtk,
                         KetQua = :kq, TrangThaiCongBo = :ttcb
                     WHERE MaDiem = :id"
                );
                $stmt->execute([
                    ':dqt'  => $dqt,
                    ':dthi' => $dthi,
                    ':dtk'  => $dtk,
                    ':kq'   => $kq,
                    ':ttcb' => $ttcb,
                    ':id'   => $id,
                ]);
                $msg = "Đã cập nhật điểm thành công cho {$svLabel}.";
                $action = 'list';
            } catch (PDOException $ex) {
                $err = "Không thể cập nhật điểm cho {$svLabel}.";
            }
        }
    } elseif ($postAction === 'delete') {
        $id = (int)($_POST['MaDiem'] ?? 0);

        $stmtInfo = $pdo->prepare(
            "SELECT sv.MaSV, sv.HoTen, hp.TenHP
             FROM Diem d
             JOIN DangKyHocPhan dk ON dk.MaDK = d.MaDK
             JOIN SinhVien sv ON sv.MaSV = dk.MaSV
             JOIN LopHocPhan lhp ON lhp.MaLHP = dk.MaLHP
             JOIN HocPhan hp ON hp.MaHP = lhp.MaHP
             WHERE d.MaDiem = :id
             LIMIT 1"
        );
        $stmtInfo->execute([':id' => $id]);
        $diemInfo = $stmtInfo->fetch();
        $svLabel = $diemInfo
            ? "sinh viên có mã sinh viên \"{$diemInfo['MaSV']}\""
            : "sinh viên này";

        try {
            $stmt = $pdo->prepare("DELETE FROM Diem WHERE MaDiem = :id");
            $stmt->execute([':id' => $id]);
            $msg = "Đã xóa điểm thành công của sinh viên {$svLabel}.";
        } catch (PDOException $ex) {
            $err = "Không thể xóa điểm của sinh viên {$svLabel}.";
        }
        $action = 'delete';
    }
}

$rows = $pdo->query(
    "SELECT d.*, dk.MaSV, sv.HoTen, dk.MaLHP, hp.TenHP
     FROM Diem d
     JOIN DangKyHocPhan dk ON dk.MaDK = d.MaDK
     JOIN SinhVien sv ON sv.MaSV = dk.MaSV
     JOIN LopHocPhan lhp ON lhp.MaLHP = dk.MaLHP
     JOIN HocPhan hp ON hp.MaHP = lhp.MaHP
     ORDER BY d.MaDiem DESC"
)->fetchAll();

$editRow = null;
if ($action === 'edit' && count($rows) > 0) {
    foreach ($rows as $r) {
        if ((int)$r['MaDiem'] === $editId) {
            $editRow = $r;
            break;
        }
    }
    if (!$editRow) $editRow = $rows[0];
}

$titles = [
    'list'   => 'Danh sách bảng điểm',
    'add'    => 'Thêm điểm sinh viên',
    'edit'   => 'Sửa điểm sinh viên',
    'delete' => 'Xóa bản ghi điểm',
];

$basePath = '../';
$pageTitle = $titles[$action] ?? 'Quản lý điểm';
$breadcrumb = 'Quản lý điểm / ' . $pageTitle;
$activeModule = 'quan_ly_diem';
$activeAction = $action;
include __DIR__ . '/../includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<?php if ($action === 'add'): ?>
<section class="card">
  <div class="card-header">
    <div>
      <div class="card-title">Thêm điểm sinh viên</div>
      <div class="card-desc">Tổng kết = 40% Điểm quá trình + 60% Điểm thi (Đạt từ 4.0)</div>
    </div>
    <a href="<?= e($selfFile) ?>?action=list" class="btn btn-outline btn-sm">← Về danh sách</a>
  </div>
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="post_action" value="add">
      <div class="form-grid">
        <div class="form-group">
          <label>Sinh viên *</label>
          <select name="MaDK" class="form-control" required>
            <?php foreach ($dangKys as $dk): ?>
              <option value="<?= (int)$dk['MaDK'] ?>">
                <?= e($dk['MaSV'] . ' - ' . $dk['HoTen'] . ' (' . $dk['MaLHP'] . ' - ' . $dk['TenHP'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Điểm quá trình (40%) *</label><input type="number" step="0.1" min="0" max="10" name="DiemQuaTrinh" class="form-control" required></div>
        <div class="form-group"><label>Điểm thi (60%) *</label><input type="number" step="0.1" min="0" max="10" name="DiemThi" class="form-control" required></div>
        <div class="form-group">
          <label>Trạng thái công bố</label>
          <select name="TrangThaiCongBo" class="form-control">
            <option value="DaCongBo">DaCongBo</option>
            <option value="ChuaCongBo">ChuaCongBo</option>
          </select>
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Lưu bảng điểm</button>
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
      <div class="card-title">Đang sửa điểm — <?= e($editRow['HoTen']) ?> (<?= e($editRow['MaSV']) ?>)</div>
      <div class="card-desc">Cập nhật điểm thành phần, điểm tổng kết sẽ tự tính lại</div>
    </div>
  </div>
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="post_action" value="edit">
      <input type="hidden" name="MaDiem" value="<?= (int)$editRow['MaDiem'] ?>">
      <div class="form-grid">
        <div class="form-group"><label>Điểm quá trình (40%) *</label><input type="number" step="0.1" min="0" max="10" name="DiemQuaTrinh" class="form-control" value="<?= e($editRow['DiemQuaTrinh']) ?>" required></div>
        <div class="form-group"><label>Điểm thi (60%) *</label><input type="number" step="0.1" min="0" max="10" name="DiemThi" class="form-control" value="<?= e($editRow['DiemThi']) ?>" required></div>
        <div class="form-group">
          <label>Trạng thái công bố</label>
          <select name="TrangThaiCongBo" class="form-control">
            <option value="DaCongBo" <?= $editRow['TrangThaiCongBo'] === 'DaCongBo' ? 'selected' : '' ?>>DaCongBo</option>
            <option value="ChuaCongBo" <?= $editRow['TrangThaiCongBo'] === 'ChuaCongBo' ? 'selected' : '' ?>>ChuaCongBo</option>
          </select>
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Cập nhật điểm</button>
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
      <div class="card-desc">Tổng cộng <?= count($rows) ?> bản ghi điểm</div>
    </div>
    <a href="<?= e($selfFile) ?>?action=add" class="btn btn-primary btn-sm">+ Thêm điểm</a>
  </div>
  <div class="card-body">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>MSSV</th>
            <th>Sinh viên</th>
            <th>Lớp HP / Học phần</th>
            <th class="num">Quá trình</th>
            <th class="num">Thi</th>
            <th class="num">Tổng kết</th>
            <th>Kết quả</th>
            <th>Công bố</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row):
            $tk  = (float)$row['DiemTongKet'];
            $dat = $row['KetQua'] === 'Dat';
            $confirmMsg = 'Bạn có chắc chắn xóa điểm của sinh viên có mã sinh viên "' . $row['MaSV'] . '"  với tên học phần ' . $row['TenHP'] . ' này không?';
          ?>
          <tr>
            <td><strong><?= e($row['MaSV']) ?></strong></td>
            <td><?= e($row['HoTen']) ?></td>
            <td><strong><?= e($row['MaLHP']) ?></strong> — <?= e($row['TenHP']) ?></td>
            <td class="num"><?= number_format((float)$row['DiemQuaTrinh'], 1) ?></td>
            <td class="num"><?= number_format((float)$row['DiemThi'], 1) ?></td>
            <td class="num"><strong><?= number_format($tk, 2) ?></strong></td>
            <td><span class="badge <?= $dat ? 'badge-active' : 'badge-locked' ?>" style="white-space: nowrap; display: inline-block; padding: 5px 12px;"><?= $dat ? 'Đạt' : 'Chưa đạt' ?></span></td>
            <td><span class="badge badge-warn"><?= e($row['TrangThaiCongBo']) ?></span></td>
            <td>
              <div class="action-cell">
                <?php if ($action !== 'delete'): ?>
                  <a href="<?= e($selfFile) ?>?action=edit&id=<?= (int)$row['MaDiem'] ?>" class="btn btn-warning btn-sm">Sửa</a>
                <?php endif; ?>
                <form method="post" class="js-delete-form" data-msg="<?= e($confirmMsg) ?>">
                  <input type="hidden" name="post_action" value="delete">
                  <input type="hidden" name="MaDiem" value="<?= (int)$row['MaDiem'] ?>">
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