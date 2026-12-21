<?php
session_start();

// Hapus semua data sesi
$_SESSION = [];

// Hapus cookie sesi di browser
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();

// Cegah halaman admin muncul lagi dari cache saat tombol Back ditekan
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// Setelah keluar, kembali ke beranda pengguna
header("Location: dashboard.php");
exit();