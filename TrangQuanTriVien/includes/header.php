<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentUser = $_SESSION['users'] ?? null;
if (!$currentUser || ($currentUser['VaiTro'] ?? '') !== 'Admin') {
    header('Location: ../XacThuc/DangNhap.php');
    exit;
}

if (!function_exists('e')) {
    function e($val): string {
        return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
    }
}
$basePath = $basePath ?? '';
$pageTitle = $pageTitle ?? 'Hệ Thống Quản Trị Đào Tạo';
$breadcrumb = $breadcrumb ?? 'Bảng điều khiển';
$activeModule = $activeModule ?? 'dashboard';
$activeAction = $activeAction ?? 'list';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — Quản Trị Đào Tạo</title>
  <link rel="stylesheet" href="<?= $basePath ?>assets/css/style.css">
</head>
<body>
<div class="app-shell">
<?php include __DIR__ . '/sidebar.php'; ?>
  <div class="main">
    <header class="topbar">
      <div style="display:flex;align-items:center;gap:12px;">
        <button type="button" class="mobile-toggle" id="mobileToggle">☰</button>
        <div>
          <div class="breadcrumb"><?= e($breadcrumb) ?></div>
          <h1 class="page-title"><?= e($pageTitle) ?></h1>
        </div>
      </div>
    </header>
    <main class="content">