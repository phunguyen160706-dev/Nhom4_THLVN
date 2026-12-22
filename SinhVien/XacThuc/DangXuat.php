<?php
session_start();

// XOA TOAN BO DU LIEU "SESSION"
$_SESSION = [];

// XOA "COOKIE SESSION" O TRINH DUYET
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
}

// HUY "SESSION" TREN "SEVER"
session_destroy();

// QUAY VE TRANG DANG NHAP
header("Location: DangNhap.php");
exit();