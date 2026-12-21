<?php
session_start();
include 'koneksi.php';

$id   = (int)($_GET['id'] ?? 0);
$back = trim($_GET['back'] ?? '');

$mode_admin = isset($_SESSION['admin_id']) && (($_GET['mode'] ?? '') === 'admin');

if ($id > 0) {
    $q = mysqli_query($koneksi, "SELECT favorit FROM resep WHERE id_resep = $id LIMIT 1");
    if ($q && mysqli_num_rows($q) > 0) {
        $row         = mysqli_fetch_assoc($q);
        $status_baru = ((int)$row['favorit'] === 1) ? 0 : 1;

        $update = mysqli_query($koneksi, "UPDATE resep SET favorit = $status_baru WHERE id_resep = $id");
        if ($update) {
            $_SESSION['notif_favorit'] = ($status_baru === 1)
                ? 'Resep berhasil ditambahkan ke favorit.'
                : 'Resep berhasil dihapus dari favorit.';
        } else {
            $_SESSION['notif_favorit'] = 'Gagal memperbarui status favorit resep.';
        }
    }
}

$allowed_backs = ['dashboard.php', 'resep.php', 'favorit.php', 'detail_resep.php'];
$tujuan = 'favorit.php';

if ($back !== '') {
    $path_back = parse_url($back, PHP_URL_PATH);
    $nama_file = $path_back ? basename($path_back) : '';

    if (in_array($nama_file, $allowed_backs, true)) {
        $tujuan = $nama_file;
        if ($tujuan === 'detail_resep.php' && $id > 0) {
            $tujuan .= '?id=' . $id;
        }
    }
} elseif (!empty($_SERVER['HTTP_REFERER'])) {
    $ref_path = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH);
    $ref_file = $ref_path ? basename($ref_path) : '';
    if (in_array($ref_file, $allowed_backs, true)) {
        $tujuan = $ref_file;
        if ($tujuan === 'detail_resep.php' && $id > 0) {
            $tujuan .= '?id=' . $id;
        }
    }

    // Kalau asalnya dari halaman mode admin, tetap kembali ke mode admin
    $ref_query = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_QUERY) ?? '';
    parse_str($ref_query, $ref_params);
    if (isset($_SESSION['admin_id']) && (($ref_params['mode'] ?? '') === 'admin')) {
        $mode_admin = true;
    }
}

// Pertahankan mode admin supaya tidak berpindah ke tampilan pengguna
if ($mode_admin) {
    $tujuan .= (strpos($tujuan, '?') === false ? '?' : '&') . 'mode=admin';
}

header("Location: $tujuan");
exit();