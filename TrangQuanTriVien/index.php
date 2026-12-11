<?php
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
      <div class="card-desc">Chọn nhanh chức năng con hoặc mở menu xổ xuống bên trái</div>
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