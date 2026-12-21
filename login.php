<?php
session_start();
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard_admin.php");
    exit();
}
include 'koneksi.php';

$error = '';

// Detail error hanya ditampilkan saat dijalankan di komputer sendiri (localhost / .test)
$host = $_SERVER['SERVER_NAME'] ?? '';
$mode_lokal = in_array($host, ['localhost', '127.0.0.1'], true) || substr($host, -5) === '.test';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $stmt = mysqli_prepare(
                $koneksi,
                "SELECT id_admin, username, password, nama_lengkap FROM admin WHERE username = ? LIMIT 1"
            );
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $admin  = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($stmt);

            $valid         = false;
            $perlu_upgrade = false;

            if ($admin) {
                $tersimpan = (string)$admin['password'];

                if (password_verify($password, $tersimpan)) {
                    // Password di database sudah berupa hash
                    $valid = true;
                    $perlu_upgrade = password_needs_rehash($tersimpan, PASSWORD_DEFAULT);
                } elseif (hash_equals($tersimpan, $password)) {
                    // Password di database masih teks biasa: terima, lalu ubah jadi hash
                    $valid = true;
                    $perlu_upgrade = true;
                }
            }

            if ($valid) {
                if ($perlu_upgrade) {
                    try {
                        $hash_baru = password_hash($password, PASSWORD_DEFAULT);
                        $up = mysqli_prepare($koneksi, "UPDATE admin SET password = ? WHERE id_admin = ?");
                        $id_admin_up = (int)$admin['id_admin'];
                        mysqli_stmt_bind_param($up, "si", $hash_baru, $id_admin_up);
                        mysqli_stmt_execute($up);
                        mysqli_stmt_close($up);
                    } catch (Throwable $e) {
                        // Gagal mengubah ke hash (misalnya kolom password terlalu pendek).
                        // Login tetap berhasil, abaikan saja.
                    }
                }

                session_regenerate_id(true);
                $_SESSION['admin_id']   = (int)$admin['id_admin'];
                $_SESSION['admin_user'] = $admin['username'];
                $_SESSION['admin_nama'] = $admin['nama_lengkap'];

                header("Location: dashboard_admin.php");
                exit();
            } else {
                $error = 'Username atau password salah.';
            }
        } catch (Throwable $e) {
            $error = 'Terjadi kesalahan pada sistem login.';
            if ($mode_lokal) {
                $error .= ' (' . $e->getMessage() . ')';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Admin - Dapur Keluarga</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

<nav class="navbar bg-white border-bottom">
  <div class="container">
    <a class="navbar-brand fw-bold" href="dashboard.php">Dapur Keluarga</a>
    <a href="dashboard.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Kembali ke Beranda</a>
  </div>
</nav>

<main class="container d-flex align-items-center justify-content-center flex-grow-1 py-5">
  <div class="card border-0 shadow-sm rounded-4 w-100" style="max-width: 420px;">
    <div class="card-body p-4 p-md-5">
      <h1 class="h4 fw-bold mb-1">Login Admin</h1>
      <p class="text-muted small mb-4">Masuk untuk mengelola resep Dapur Keluarga.</p>

      <?php if ($error !== '') : ?>
        <div class="alert alert-danger small rounded-3 py-2" role="alert">
          <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <form method="post" autocomplete="off">
        <div class="mb-3">
          <label for="username" class="form-label fw-semibold small">Username</label>
          <input type="text" id="username" name="username" class="form-control"
                 value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required autofocus>
        </div>

        <div class="mb-4">
          <label for="password" class="form-label fw-semibold small">Password</label>
          <input type="password" id="password" name="password" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-primary w-100 rounded-pill py-2 fw-semibold">
          Masuk
        </button>
      </form>
    </div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>