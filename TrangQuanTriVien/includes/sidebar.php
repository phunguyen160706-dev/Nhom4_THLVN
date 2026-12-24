<?php
$bp = $basePath ?? '';
$activeModule = $activeModule ?? 'dashboard';
$activeAction = $activeAction ?? 'list';
$logoutUrl = ($bp === '../') ? '../../XacThuc/DangXuat.php' : '../XacThuc/DangXuat.php';
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div>
      <div class="brand-title">Quản Trị Viên Phòng Đào Tạo</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="menu-group">
      <a href="<?= e($bp) ?>index.php" class="menu-link <?= $activeModule === 'dashboard' ? 'active' : '' ?>">
        <span>Trang chủ hệ thống</span>
      </a>
    </div>

    <div class="nav-label">Menu chức năng</div>

    <!-- 1. Kiểm soát tài khoản -->
    <div class="menu-group <?= $activeModule === 'tai_khoan' ? 'open' : '' ?>">
      <button type="button" class="menu-toggle">
        <span>Kiểm soát tài khoản</span>
        <span class="chevron">▸</span>
      </button>
      <div class="submenu">
        <a href="<?= e($bp) ?>modules/kiem_soat_tai_khoan.php?action=list" class="<?= ($activeModule === 'tai_khoan' && $activeAction === 'list') ? 'active' : '' ?>">• Danh sách tài khoản</a>
        <a href="<?= e($bp) ?>modules/kiem_soat_tai_khoan.php?action=add" class="<?= ($activeModule === 'tai_khoan' && $activeAction === 'add') ? 'active' : '' ?>">• Thêm tài khoản</a>
        <a href="<?= e($bp) ?>modules/kiem_soat_tai_khoan.php?action=role" class="<?= ($activeModule === 'tai_khoan' && $activeAction === 'role') ? 'active' : '' ?>">• Cập nhật quyền tài khoản</a>
        <a href="<?= e($bp) ?>modules/kiem_soat_tai_khoan.php?action=delete" class="<?= ($activeModule === 'tai_khoan' && $activeAction === 'delete') ? 'active' : '' ?>">• Xóa tài khoản</a>
      </div>
    </div>

    <!-- 2. Phân lịch học -->
    <div class="menu-group <?= $activeModule === 'phan_lich_hoc' ? 'open' : '' ?>">
      <button type="button" class="menu-toggle">
        <span>Phân lịch học</span>
        <span class="chevron">▸</span>
      </button>
      <div class="submenu">
        <a href="<?= e($bp) ?>modules/phan_lich_hoc.php?action=list" class="<?= ($activeModule === 'phan_lich_hoc' && $activeAction === 'list') ? 'active' : '' ?>">• Danh sách lịch học</a>
        <a href="<?= e($bp) ?>modules/phan_lich_hoc.php?action=add" class="<?= ($activeModule === 'phan_lich_hoc' && $activeAction === 'add') ? 'active' : '' ?>">• Thêm lịch học</a>
        <a href="<?= e($bp) ?>modules/phan_lich_hoc.php?action=edit" class="<?= ($activeModule === 'phan_lich_hoc' && $activeAction === 'edit') ? 'active' : '' ?>">• Sửa lịch học</a>
        <a href="<?= e($bp) ?>modules/phan_lich_hoc.php?action=delete" class="<?= ($activeModule === 'phan_lich_hoc' && $activeAction === 'delete') ? 'active' : '' ?>">• Xóa lịch học</a>
      </div>
    </div>

    <!-- 3. Phân lịch thi -->
    <div class="menu-group <?= $activeModule === 'phan_lich_thi' ? 'open' : '' ?>">
      <button type="button" class="menu-toggle">
        <span>Phân lịch thi</span>
        <span class="chevron">▸</span>
      </button>
      <div class="submenu">
        <a href="<?= e($bp) ?>modules/phan_lich_thi.php?action=list" class="<?= ($activeModule === 'phan_lich_thi' && $activeAction === 'list') ? 'active' : '' ?>">• Danh sách lịch thi</a>
        <a href="<?= e($bp) ?>modules/phan_lich_thi.php?action=add" class="<?= ($activeModule === 'phan_lich_thi' && $activeAction === 'add') ? 'active' : '' ?>">• Thêm lịch thi</a>
        <a href="<?= e($bp) ?>modules/phan_lich_thi.php?action=edit" class="<?= ($activeModule === 'phan_lich_thi' && $activeAction === 'edit') ? 'active' : '' ?>">• Sửa lịch thi</a>
        <a href="<?= e($bp) ?>modules/phan_lich_thi.php?action=delete" class="<?= ($activeModule === 'phan_lich_thi' && $activeAction === 'delete') ? 'active' : '' ?>">• Xóa lịch thi</a>
      </div>
    </div>

    <!-- 4. Quản lý điểm -->
    <div class="menu-group <?= $activeModule === 'quan_ly_diem' ? 'open' : '' ?>">
      <button type="button" class="menu-toggle">
        <span>Quản lý điểm</span>
        <span class="chevron">▸</span>
      </button>
      <div class="submenu">
        <a href="<?= e($bp) ?>modules/quan_ly_diem.php?action=list" class="<?= ($activeModule === 'quan_ly_diem' && $activeAction === 'list') ? 'active' : '' ?>">• Danh sách điểm</a>
        <a href="<?= e($bp) ?>modules/quan_ly_diem.php?action=add" class="<?= ($activeModule === 'quan_ly_diem' && $activeAction === 'add') ? 'active' : '' ?>">• Thêm điểm</a>
        <a href="<?= e($bp) ?>modules/quan_ly_diem.php?action=edit" class="<?= ($activeModule === 'quan_ly_diem' && $activeAction === 'edit') ? 'active' : '' ?>">• Sửa điểm</a>
        <a href="<?= e($bp) ?>modules/quan_ly_diem.php?action=delete" class="<?= ($activeModule === 'quan_ly_diem' && $activeAction === 'delete') ? 'active' : '' ?>">• Xóa điểm</a>
      </div>
    </div>
  </nav>

  <!-- Nút đăng xuất -->
  <div class="sidebar-footer">
    <div class="sidebar-footer-info" style="display:flex;justify-content:center;align-items:center;width:100%;">
      <button type="button" id="btnLogoutExit" class="btn-logout">Đăng xuất</button>
    </div>
  </div>
</aside>

<div id="exitConfirmModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.55);z-index:9999;align-items:center;justify-content:center;padding:16px;">
  <div style="background:#ffffff;color:#0f172a;width:100%;max-width:360px;border-radius:12px;padding:24px;box-shadow:0 20px 40px rgba(0,0,0,0.25);text-align:center;">
    <h3 style="margin:0 0 10px;font-size:18px;font-weight:700;">Xác nhận đăng xuất</h3>
    <p style="margin:0 0 20px;font-size:14px;color:#475569;">Bạn có chắc chắn muốn đăng xuất không?</p>
    <div style="display:flex;gap:10px;">
      <a href="<?= e($logoutUrl) ?>" style="flex:1;padding:10px 14px;border-radius:8px;background:#dc2626;color:#ffffff;font-size:14px;font-weight:600;text-decoration:none;">Đồng ý</a>
      <button type="button" id="btnCancelExit" style="flex:1;padding:10px 14px;border-radius:8px;border:1px solid #cbd5e1;background:#f8fafc;color:#334155;font-size:14px;font-weight:600;cursor:pointer;">Không</button>
    </div>
  </div>
</div>

<script>
(function () {
  var btnOpen = document.getElementById('btnLogoutExit');
  var modal = document.getElementById('exitConfirmModal');
  var btnCancel = document.getElementById('btnCancelExit');
  if (!btnOpen || !modal || !btnCancel) return;

  btnOpen.addEventListener('click', function () {
    modal.style.display = 'flex';
  });

  btnCancel.addEventListener('click', function () {
    modal.style.display = 'none';
  });

  modal.addEventListener('click', function (e) {
    if (e.target === modal) {
      modal.style.display = 'none';
    }
  });
})();
</script>