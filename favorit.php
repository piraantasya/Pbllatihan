<?php
session_start();
include 'koneksi.php';

$is_admin_view = isset($_SESSION['admin_id']) && (($_GET['mode'] ?? '') === 'admin');
$mode_qs       = $is_admin_view ? '?mode=admin' : '';
$mode_amp      = $is_admin_view ? '&mode=admin' : '';

$notif_fav = $_SESSION['notif_favorit'] ?? '';
unset($_SESSION['notif_favorit']);

$res = mysqli_query(
    $koneksi,
    "SELECT r.*, k.nama_kategori
     FROM resep r
     LEFT JOIN kategori_resep k ON r.id_kategori = k.id_kategori
     WHERE r.favorit = 1
     ORDER BY r.nama_resep ASC"
);
$total_fav = $res ? mysqli_num_rows($res) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Resep Favorit - Dapur Keluarga</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<?php if ($is_admin_view) : ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top border-bottom">
  <div class="container py-1">
    <div class="d-flex align-items-center gap-2">
      <a class="navbar-brand fw-bold text-white m-0" href="dashboard_admin.php">Menu Masakan Keluarga</a>
      <span class="badge text-bg-danger rounded-pill">Admin</span>
    </div>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navAdmin">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navAdmin">
      <ul class="navbar-nav mx-auto gap-lg-2">
        <li class="nav-item"><a class="nav-link px-3 text-light" href="dashboard_admin.php">Beranda</a></li>
        <li class="nav-item"><a class="nav-link px-3 text-light" href="resep.php?mode=admin">Resep</a></li>
        <li class="nav-item"><a class="nav-link px-3 active fw-bold text-warning border-bottom border-warning border-2" href="favorit.php?mode=admin">Favorit (<?= $total_fav ?>)</a></li>
        <li class="nav-item"><a class="nav-link px-3 text-light" href="rekap.php?mode=admin">Rekap</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <span class="small text-light">Halo, <?= htmlspecialchars($_SESSION['admin_nama'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?></span>
        <a href="logout.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Log out</a>
      </div>
    </div>
  </div>
</nav>
<?php else : ?>
<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="dashboard.php">Dapur Keluarga</a>
    <div class="d-flex gap-2">
      <a href="dashboard.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Beranda</a>
      <a href="resep.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Daftar Resep</a>
      <a href="favorit.php" class="btn btn-sm btn-danger rounded-pill px-3">Favorit</a>
      <a href="rekap.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Rekap</a>
    </div>
  </div>
</nav>
<?php endif; ?>

<main class="container py-4">
  <?php if ($notif_fav !== '') : ?>
    <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
      <?= htmlspecialchars($notif_fav, ENT_QUOTES, 'UTF-8') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Resep Favorit</h1>
    <p class="text-muted small mb-0">Koleksi resep pilihan yang telah ditandai favorit.</p>
  </div>

  <div class="row g-4">
    <?php if ($res && mysqli_num_rows($res) > 0) : ?>
      <?php mysqli_data_seek($res, 0); ?>
      <?php while ($r = mysqli_fetch_assoc($res)) : ?>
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
                <a href="detail_resep.php?id=<?= (int)$r['id_resep'] ?><?= $mode_amp ?>" class="btn btn-sm btn-primary rounded-pill px-3">
                  Lihat Detail
                </a>
                <a href="toggle_favorit.php?id=<?= (int)$r['id_resep'] ?>&back=favorit.php<?= $mode_amp ?>"
                   class="btn btn-sm btn-outline-danger rounded-pill px-3"
                   onclick="return confirm('Hapus resep ini dari daftar favorit?')">
                  Hapus Favorit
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
          <p class="text-muted small mb-0">Belum ada resep yang ditandai sebagai favorit.</p>
        </div>
      </div>
    <?php endif; ?>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>