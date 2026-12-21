<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
include 'koneksi.php';

$id_resep = (int)($_GET['id_resep'] ?? 0);

if ($id_resep > 0) {
    mysqli_query($koneksi, "DELETE FROM bahan_resep WHERE id_resep = $id_resep");
    mysqli_query($koneksi, "DELETE FROM langkah_resep WHERE id_resep = $id_resep");
    $hapus = mysqli_query($koneksi, "DELETE FROM resep WHERE id_resep = $id_resep");

    if ($hapus && mysqli_affected_rows($koneksi) > 0) {
        echo "<script>
                alert('Data Resep Berhasil Dihapus!');
                window.location.href = 'dashboard_admin.php';
              </script>";
        exit();
    }
}

echo "<script>
        alert('Gagal Menghapus Data Resep!');
        window.location.href = 'dashboard_admin.php';
      </script>";
exit();
