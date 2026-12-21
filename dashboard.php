<?php
session_start();
include 'koneksi.php';

$notif_fav = $_SESSION['notif_favorit'] ?? '';
unset($_SESSION['notif_favorit']);

$q_resep = mysqli_query(
    $koneksi,
    "SELECT r.*, k.nama_kategori
     FROM resep r
     LEFT JOIN kategori_resep k ON r.id_kategori = k.id_kategori
     ORDER BY r.id_resep DESC
     LIMIT 6"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beranda - Dapur Keluarga</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="dashboard.php">Dapur Keluarga</a>
    <div class="d-flex flex-wrap gap-2">
      <a href="dashboard.php" class="btn btn-sm btn-primary rounded-pill px-3">Beranda</a>
      <a href="resep.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Daftar Resep</a>
      <a href="favorit.php" class="btn btn-sm btn-outline-danger rounded-pill px-3">Favorit</a>
      <a href="rekap.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Rekap</a>
      <?php if (isset($_SESSION['admin_id'])) : ?>
        <a href="dashboard_admin.php" class="btn btn-sm btn-success rounded-pill px-3">Admin</a>
      <?php else : ?>
        <a href="login.php" class="btn btn-sm btn-outline-dark rounded-pill px-3">Admin</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<main class="container py-4">
  <?php if ($notif_fav !== '') : ?>
    <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
      <?= htmlspecialchars($notif_fav, ENT_QUOTES, 'UTF-8') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <!-- Hero / Sambutan Pengguna -->
  <section class="bg-white border-0 shadow-sm rounded-4 p-4 p-md-5 mb-4">
    <div class="row align-items-center g-4">
      <div class="col-lg-8">
        <span class="badge text-bg-light border mb-2">Buku Resep &amp; Menu Masakan Keluarga</span>
        <h1 class="display-6 fw-bold mb-2">Masak rumahan jadi lebih praktis setiap hari</h1>
        <p class="text-muted mb-4">
          Jelajahi koleksi resep keluarga, cek estimasi waktu memasak dan porsi, serta simpan resep andalan ke daftar favorit.
        </p>
        <div class="d-flex flex-wrap gap-2">
          <a href="resep.php" class="btn btn-primary rounded-pill px-4">Jelajahi Semua Resep</a>
          <a href="favorit.php" class="btn btn-outline-danger rounded-pill px-4">Lihat Favorit</a>
        </div>
      </div>
      <div class="col-lg-4">
        <form action="resep.php" method="get" class="bg-light p-3 rounded-4 border">
          <label for="cari_beranda" class="form-label small fw-semibold mb-2">Cari Resep Cepat</label>
          <div class="input-group">
            <input type="text" id="cari_beranda" name="q" class="form-control" placeholder="Nama resep atau bahan...">
            <button type="submit" class="btn btn-primary">Cari</button>
          </div>
        </form>
      </div>
    </div>
  </section>

  <!-- Resep Terbaru (Kartu Seragam dengan resep.php) -->
  <section class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="h4 fw-bold mb-0">Resep Terbaru</h2>
      <a href="resep.php" class="text-decoration-none small fw-semibold">Lihat semua &rarr;</a>
    </div>

    <div class="row g-4">
      <?php if ($q_resep && mysqli_num_rows($q_resep) > 0) : ?>
        <?php while ($r = mysqli_fetch_assoc($q_resep)) :
          $is_fav = ((int)($r['favorit'] ?? 0) === 1);
        ?>
          <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
              <?php if (!empty($r['gambar']) && file_exists($r['gambar'])) : ?>
                <img src="<?= htmlspecialchars($r['gambar'], ENT_QUOTES, 'UTF-8') ?>"
                     alt="<?= htmlspecialchars($r['nama_resep'], ENT_QUOTES, 'UTF-8') ?>"
                     class="card-img-top object-fit-cover" style="height: 185px;">
              <?php else : ?>
                <div class="bg-secondary-subtle d-flex align-items-center justify-content-center text-muted" style="height: 185px;">
                  Tidak ada gambar
                </div>
              <?php endif; ?>

              <div class="card-body d-flex flex-column">
                <span class="badge text-bg-light border align-self-start mb-2">
                  <?= htmlspecialchars($r['nama_kategori'] ?? 'Umum', ENT_QUOTES, 'UTF-8') ?>
                </span>
                <h5 class="card-title fw-bold mb-1"><?= htmlspecialchars($r['nama_resep'], ENT_QUOTES, 'UTF-8') ?></h5>
                <p class="card-text text-muted small mb-3">
                  <?= htmlspecialchars(mb_strimwidth($r['deskripsi'], 0, 100, '...'), ENT_QUOTES, 'UTF-8') ?>
                </p>

                <div class="small text-secondary mb-3 mt-auto">
                  <strong>Waktu:</strong> <?= (int)$r['waktu_menit'] ?> menit &bull;
                  <strong>Porsi:</strong> <?= (int)$r['porsi'] ?> porsi
                </div>

                <div class="d-flex justify-content-between align-items-center gap-2">
                  <a href="detail_resep.php?id=<?= (int)$r['id_resep'] ?>" class="btn btn-sm btn-primary rounded-pill px-3">
                    Lihat Detail
                  </a>
                  <a href="toggle_favorit.php?id=<?= (int)$r['id_resep'] ?>&back=dashboard.php"
                     class="btn btn-sm <?= $is_fav ? 'btn-danger' : 'btn-outline-danger' ?> rounded-pill px-3"
                     <?= $is_fav ? 'onclick="return confirm(\'Hapus resep ini dari favorit?\')"' : '' ?>>
                    <?= $is_fav ? 'Favorit' : '+ Favorit' ?>
                  </a>
                </div>
              </div>
            </div>
          </div>
        <?php endwhile; ?>
      <?php else : ?>
        <div class="col-12">
          <div class="bg-white rounded-4 p-5 text-center shadow-sm">
            <h5 class="fw-bold mb-1">Data tidak ditemukan</h5>
            <p class="text-muted small mb-0">Belum ada resep yang tersedia saat ini.</p>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Bagian Tentang di Bawah -->
  <section class="bg-white border-0 shadow-sm rounded-4 p-4">
    <h2 class="h5 fw-bold mb-2">Tentang Dapur Keluarga</h2>
    <p class="text-muted small mb-0">
      Dapur Keluarga adalah aplikasi katalog resep masakan rumahan yang memudahkan anggota keluarga mencari inspirasi menu harian, melihat takaran bahan dan langkah pembuatan secara runtut, serta menandai resep favorit untuk dimasak kembali.
    </p>
  </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
