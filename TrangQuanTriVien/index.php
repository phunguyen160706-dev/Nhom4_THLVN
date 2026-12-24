<?php
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/config/db.php';

$tongTaiKhoan = (int)$pdo->query("SELECT COUNT(*) FROM TaiKhoan")->fetchColumn();
$tongLichHoc  = (int)$pdo->query("SELECT COUNT(*) FROM ThoiKhoaBieu")->fetchColumn();
$tongLichThi  = (int)$pdo->query("SELECT COUNT(*) FROM LichThi")->fetchColumn();
$tongDiem     = (int)$pdo->query("SELECT COUNT(*) FROM Diem")->fetchColumn();

$basePath = './';
$rootPath = '';
$pageTitle = 'Tổng quan hệ thống';
$breadcrumb = 'Bảng điều khiển / Tổng quan';
$activeModule = 'dashboard';
include __DIR__ . '/includes/header.php';
?>

<style>
@keyframes dashFadeUp {
  from {
    opacity: 0;
    transform: translateY(14px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes badgePop {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
}

/* --- 4 thẻ thống kê phía trên --- */
.stats-grid {
  display: grid !important;
  grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
  gap: 18px !important;
  margin-bottom: 22px !important;
}

.stat-card {
  --accent: #2563eb;
  --accent-soft: rgba(37, 99, 235, 0.1);
  --accent-glow: rgba(37, 99, 235, 0.18);
  position: relative !important;
  overflow: hidden !important;
  display: flex !important;
  flex-direction: column !important;
  justify-content: space-between !important;
  gap: 8px !important;
  background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%) !important;
  border: 1px solid #e2e8f0 !important;
  border-radius: 14px !important;
  padding: 20px 20px 18px !important;
  text-decoration: none !important;
  color: #0f172a !important;
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05) !important;
  animation: dashFadeUp 0.45s cubic-bezier(0.22, 1, 0.36, 1) both !important;
  transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1),
              box-shadow 0.25s ease,
              border-color 0.25s ease,
              background 0.25s ease !important;
}

.stat-card::before {
  content: "" !important;
  position: absolute !important;
  top: 0 !important;
  left: 0 !important;
  right: 0 !important;
  height: 4px !important;
  background: var(--accent) !important;
  opacity: 0.9 !important;
  transition: height 0.25s ease !important;
}

.stat-card::after {
  content: "" !important;
  position: absolute !important;
  right: -26px !important;
  bottom: -26px !important;
  width: 92px !important;
  height: 92px !important;
  border-radius: 999px !important;
  background: var(--accent-soft) !important;
  transition: transform 0.3s ease !important;
  pointer-events: none !important;
}

.stat-card:nth-child(1) {
  --accent: #2563eb;
  --accent-soft: rgba(37, 99, 235, 0.11);
  --accent-glow: rgba(37, 99, 235, 0.2);
  animation-delay: 0.04s !important;
}
.stat-card:nth-child(2) {
  --accent: #0d9488;
  --accent-soft: rgba(13, 148, 136, 0.11);
  --accent-glow: rgba(13, 148, 136, 0.2);
  animation-delay: 0.1s !important;
}
.stat-card:nth-child(3) {
  --accent: #7c3aed;
  --accent-soft: rgba(124, 58, 237, 0.11);
  --accent-glow: rgba(124, 58, 237, 0.2);
  animation-delay: 0.16s !important;
}
.stat-card:nth-child(4) {
  --accent: #d97706;
  --accent-soft: rgba(217, 119, 6, 0.12);
  --accent-glow: rgba(217, 119, 6, 0.22);
  animation-delay: 0.22s !important;
}

.stat-card:hover {
  transform: translateY(-4px) !important;
  border-color: var(--accent) !important;
  background: linear-gradient(180deg, #ffffff 0%, var(--accent-soft) 100%) !important;
  box-shadow: 0 14px 26px -6px var(--accent-glow), 0 4px 10px rgba(15, 23, 42, 0.05) !important;
}

.stat-card:hover::before {
  height: 5px !important;
}

.stat-card:hover::after {
  transform: scale(1.22) !important;
}

.stat-card:hover .stat-value {
  color: var(--accent) !important;
  animation: badgePop 0.4s ease !important;
}

.stat-label {
  position: relative !important;
  z-index: 1 !important;
  font-size: 13px !important;
  font-weight: 700 !important;
  color: #475569 !important;
}

.stat-value {
  position: relative !important;
  z-index: 1 !important;
  font-size: 30px !important;
  font-weight: 800 !important;
  color: #0f172a !important;
  line-height: 1.15 !important;
  transition: color 0.2s ease !important;
}

.stat-sub {
  position: relative !important;
  z-index: 1 !important;
  font-size: 12.5px !important;
  color: #64748b !important;
}

/* --- Lưới 2x2 cho 4 khối chức năng --- */
.quick-grid {
  display: grid !important;
  grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
  gap: 18px !important;
}

.quick-module {
  --q-accent: #2563eb;
  --q-bg: rgba(37, 99, 235, 0.06);
  --q-shadow: rgba(37, 99, 235, 0.14);
  position: relative !important;
  overflow: hidden !important;
  background: #ffffff !important;
  border: 1px solid #e2e8f0 !important;
  border-left: 4px solid var(--q-accent) !important;
  border-radius: 14px !important;
  padding: 18px 20px !important;
  box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04) !important;
  animation: dashFadeUp 0.5s cubic-bezier(0.22, 1, 0.36, 1) both !important;
  transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1),
              box-shadow 0.22s ease,
              border-color 0.22s ease,
              background 0.22s ease !important;
}

.quick-module:nth-child(1) {
  --q-accent: #2563eb;
  --q-bg: rgba(37, 99, 235, 0.05);
  --q-shadow: rgba(37, 99, 235, 0.15);
  animation-delay: 0.12s !important;
}
.quick-module:nth-child(2) {
  --q-accent: #0d9488;
  --q-bg: rgba(13, 148, 136, 0.05);
  --q-shadow: rgba(13, 148, 136, 0.15);
  animation-delay: 0.18s !important;
}
.quick-module:nth-child(3) {
  --q-accent: #7c3aed;
  --q-bg: rgba(124, 58, 237, 0.05);
  --q-shadow: rgba(124, 58, 237, 0.15);
  animation-delay: 0.24s !important;
}
.quick-module:nth-child(4) {
  --q-accent: #d97706;
  --q-bg: rgba(217, 119, 6, 0.06);
  --q-shadow: rgba(217, 119, 6, 0.16);
  animation-delay: 0.3s !important;
}

.quick-module:hover {
  transform: translateY(-3px) !important;
  border-color: var(--q-accent) !important;
  background: linear-gradient(135deg, #ffffff 45%, var(--q-bg) 100%) !important;
  box-shadow: 0 12px 24px -6px var(--q-shadow) !important;
}

.quick-module h4 {
  margin: 0 0 12px 0 !important;
  font-size: 16px !important;
  font-weight: 700 !important;
  color: #0f172a !important;
  transition: color 0.2s ease, transform 0.2s ease !important;
}

.quick-module:hover h4 {
  color: var(--q-accent) !important;
  transform: translateX(2px) !important;
}

.quick-links {
  display: flex !important;
  flex-wrap: wrap !important;
  gap: 8px !important;
  align-items: center !important;
}

.quick-links .btn {
  transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease !important;
}

.quick-links .btn:hover {
  transform: translateY(-2px) !important;
  box-shadow: 0 6px 14px rgba(15, 23, 42, 0.12) !important;
  filter: brightness(1.03) !important;
}

@media (prefers-reduced-motion: reduce) {
  .stat-card,
  .quick-module,
  .stat-card:hover .stat-value {
    animation: none !important;
    transition: none !important;
  }
}

@media (max-width: 1024px) {
  .stats-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
  }
  .quick-grid {
    grid-template-columns: 1fr !important;
  }
}

@media (max-width: 576px) {
  .stats-grid {
    grid-template-columns: 1fr !important;
  }
}
</style>

<section class="stats-grid">
  <a class="stat-card" href="modules/kiem_soat_tai_khoan.php?action=list">
    <div class="stat-label">Tổng tài khoản</div>
    <div class="stat-value"><?= $tongTaiKhoan ?></div>
    <div class="stat-sub">Admin, Sinh viên</div>
  </a>
  <a class="stat-card" href="modules/phan_lich_hoc.php?action=list">
    <div class="stat-label">Lịch học đang mở</div>
    <div class="stat-value"><?= $tongLichHoc ?></div>
    <div class="stat-sub">Thời khóa biểu các lớp học phần</div>
  </a>
  <a class="stat-card" href="modules/phan_lich_thi.php?action=list">
    <div class="stat-label">Lịch thi đã phân</div>
    <div class="stat-value"><?= $tongLichThi ?></div>
    <div class="stat-sub">Lịch thi kết thúc học phần</div>
  </a>
  <a class="stat-card" href="modules/quan_ly_diem.php?action=list">
    <div class="stat-label">Bản ghi điểm</div>
    <div class="stat-value"><?= $tongDiem ?></div>
    <div class="stat-sub">Quản lý điểm tổng kết học phần</div>
  </a>
</section>

<section class="card">
  <div class="card-header">
    <div>
      <div class="card-title">Lối tắt nhanh các chức năng quản trị</div>
      <div class="card-desc">Sử dụng nhanh các chức năng hoặc mở menu để sử dụng chức năng</div>
    </div>
  </div>
  <div class="card-body">
    <div class="quick-grid">
      <div class="quick-module">
        <h4>1. Kiểm soát tài khoản</h4>
        <div class="quick-links">
          <a class="btn btn-primary btn-sm" href="modules/kiem_soat_tai_khoan.php?action=add">+ Thêm tài khoản</a>
          <a class="btn btn-warning btn-sm" href="modules/kiem_soat_tai_khoan.php?action=role">Cập nhật quyền</a>
          <a class="btn btn-danger-soft btn-sm" href="modules/kiem_soat_tai_khoan.php?action=delete">Xóa tài khoản</a>
        </div>
      </div>
      <div class="quick-module">
        <h4>2. Phân lịch học</h4>
        <div class="quick-links">
          <a class="btn btn-primary btn-sm" href="modules/phan_lich_hoc.php?action=add">+ Thêm lịch học</a>
          <a class="btn btn-warning btn-sm" href="modules/phan_lich_hoc.php?action=edit">Sửa lịch học</a>
          <a class="btn btn-danger-soft btn-sm" href="modules/phan_lich_hoc.php?action=delete">Xóa lịch học</a>
        </div>
      </div>
      <div class="quick-module">
        <h4>3. Phân lịch thi</h4>
        <div class="quick-links">
          <a class="btn btn-primary btn-sm" href="modules/phan_lich_thi.php?action=add">+ Thêm lịch thi</a>
          <a class="btn btn-warning btn-sm" href="modules/phan_lich_thi.php?action=edit">Sửa lịch thi</a>
          <a class="btn btn-danger-soft btn-sm" href="modules/phan_lich_thi.php?action=delete">Xóa lịch thi</a>
        </div>
      </div>
      <div class="quick-module">
        <h4>4. Quản lý điểm</h4>
        <div class="quick-links">
          <a class="btn btn-primary btn-sm" href="modules/quan_ly_diem.php?action=add">+ Thêm điểm</a>
          <a class="btn btn-warning btn-sm" href="modules/quan_ly_diem.php?action=edit">Sửa điểm</a>
          <a class="btn btn-danger-soft btn-sm" href="modules/quan_ly_diem.php?action=delete">Xóa điểm</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>