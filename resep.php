<?php
session_start();
include 'koneksi.php';

$is_admin_view = isset($_SESSION['admin_id']) && (($_GET['mode'] ?? '') === 'admin');
$mode_qs       = $is_admin_view ? '?mode=admin' : '';
$mode_amp      = $is_admin_view ? '&mode=admin' : '';

$q_cari      = trim($_GET['q'] ?? '');
$id_kategori = (int)($_GET['kategori'] ?? 0);

$notif_fav = $_SESSION['notif_favorit'] ?? '';
unset($_SESSION['notif_favorit']);

$q_fav     = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM resep WHERE favorit = 1");
$total_fav = $q_fav ? (int)(mysqli_fetch_assoc($q_fav)['total'] ?? 0) : 0;

$q_kategori = mysqli_query(
    $koneksi,
    "SELECT id_kategori, nama_kategori FROM kategori_resep ORDER BY nama_kategori ASC"
);

$where = [];
if ($id_kategori > 0) {
    $where[] = "r.id_kategori = $id_kategori";
}
if ($q_cari !== '') {
    $q_aman = mysqli_real_escape_string($koneksi, $q_cari);
    $where[] = "(r.nama_resep LIKE '%$q_aman%'
                  OR r.deskripsi LIKE '%$q_aman%'
                  OR k.nama_kategori LIKE '%$q_aman%'
                  OR EXISTS (
                      SELECT 1 FROM bahan_resep b
                      WHERE b.id_resep = r.id_resep AND b.nama_bahan LIKE '%$q_aman%'
                  ))";
}

$sql = "SELECT r.*, k.nama_kategori
        FROM resep r
        LEFT JOIN kategori_resep k ON r.id_kategori = k.id_kategori";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY r.id_resep DESC";
$res = mysqli_query($koneksi, $sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Resep - Dapur Keluarga</title>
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
        <li class="nav-item"><a class="nav-link px-3 active fw-bold text-warning border-bottom border-warning border-2" href="resep.php?mode=admin">Resep</a></li>
        <li class="nav-item"><a class="nav-link px-3 text-light" href="favorit.php?mode=admin">Favorit (<?= $total_fav ?>)</a></li>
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
      <a href="resep.php" class="btn btn-sm btn-primary rounded-pill px-3">Daftar Resep</a>
      <a href="favorit.php" class="btn btn-sm btn-outline-danger rounded-pill px-3">Favorit</a>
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
    <h1 class="h3 fw-bold mb-1">Daftar Resep Masakan</h1>
    <p class="text-muted small mb-0">Temukan resep berdasarkan nama, bahan, atau kategori.</p>
  </div>

  <form method="get" class="row g-2 mb-4">
    <?php if ($is_admin_view) : ?>
      <input type="hidden" name="mode" value="admin">
    <?php endif; ?>
    <div class="col-md-5">
      <input type="text" name="q" class="form-control"
             placeholder="Cari nama resep, bahan, atau kategori..."
             value="<?= htmlspecialchars($q_cari, ENT_QUOTES, 'UTF-8') ?>">
    </div>
    <div class="col-md-4">
      <select name="kategori" class="form-select">
        <option value="0">Semua Kategori</option>
        <?php if ($q_kategori) : ?>
          <?php while ($kat = mysqli_fetch_assoc($q_kategori)) : ?>
            <option value="<?= (int)$kat['id_kategori'] ?>" <?= $id_kategori === (int)$kat['id_kategori'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endwhile; ?>
        <?php endif; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-primary rounded-pill px-4">Cari</button>
      <a href="resep.php<?= $mode_qs ?>" class="btn btn-outline-secondary rounded-pill px-3">Reset</a>
    </div>
  </form>

  <div class="row g-4">
    <?php if ($res && mysqli_num_rows($res) > 0) : ?>
      <?php while ($r = mysqli_fetch_assoc($res)) :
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
                <a href="detail_resep.php?id=<?= (int)$r['id_resep'] ?><?= $mode_amp ?>" class="btn btn-sm btn-primary rounded-pill px-3">
                  Lihat Detail
                </a>
                <a href="toggle_favorit.php?id=<?= (int)$r['id_resep'] ?>&back=resep.php<?= $mode_amp ?>"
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
          <p class="text-muted small mb-0">Silakan coba kata kunci atau filter lain.</p>
        </div>
      </div>
    <?php endif; ?>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>