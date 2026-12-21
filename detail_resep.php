<?php
session_start();
include 'koneksi.php';

$is_admin_view = isset($_SESSION['admin_id']) && (($_GET['mode'] ?? '') === 'admin');
$admin_nama    = $_SESSION['admin_nama'] ?? 'Admin';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: " . ($is_admin_view ? "dashboard_admin.php" : "resep.php"));
    exit();
}

$q_resep = mysqli_query(
    $koneksi,
    "SELECT r.*, k.nama_kategori
     FROM resep r
     LEFT JOIN kategori_resep k ON r.id_kategori = k.id_kategori
     WHERE r.id_resep = $id
     LIMIT 1"
);

if (!$q_resep || mysqli_num_rows($q_resep) === 0) {
    header("Location: " . ($is_admin_view ? "dashboard_admin.php" : "resep.php"));
    exit();
}

$resep = mysqli_fetch_assoc($q_resep);
$sedang_fav = ((int)($resep['favorit'] ?? 0) === 1);

$q_fav     = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM resep WHERE favorit = 1");
$total_fav = $q_fav ? (int)(mysqli_fetch_assoc($q_fav)['total'] ?? 0) : 0;

$q_bahan = mysqli_query(
    $koneksi,
    "SELECT id_bahan, nama_bahan, jumlah, satuan
     FROM bahan_resep
     WHERE id_resep = $id
     ORDER BY id_bahan ASC"
);

$q_langkah = mysqli_query(
    $koneksi,
    "SELECT id_langkah, nomor_urut, instruksi
     FROM langkah_resep
     WHERE id_resep = $id
     ORDER BY nomor_urut ASC, id_langkah ASC"
);

$notif_fav = $_SESSION['notif_favorit'] ?? '';
unset($_SESSION['notif_favorit']);

function format_jumlah_tampil($val): string
{
    $num = (float)$val;
    if (floor($num) == $num) {
        return (string)(int)$num;
    }
    return rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
}

$brand_url = $is_admin_view ? 'dashboard_admin.php' : 'dashboard.php';
$back_url  = $is_admin_view ? 'resep.php?mode=admin' : 'resep.php';
$back_text = $is_admin_view ? 'Kembali ke Daftar Resep' : 'Kembali ke Daftar Resep';
$mode_qs   = $is_admin_view ? '?mode=admin' : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($resep['nama_resep'], ENT_QUOTES, 'UTF-8') ?> - Dapur Keluarga</title>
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
        <li class="nav-item"><a class="nav-link px-3 text-light" href="favorit.php?mode=admin">Favorit (<?= $total_fav ?>)</a></li>
        <li class="nav-item"><a class="nav-link px-3 text-light" href="rekap.php?mode=admin">Rekap</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <span class="small text-light">Halo, <?= htmlspecialchars($admin_nama, ENT_QUOTES, 'UTF-8') ?></span>
        <a href="logout.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Log out</a>
      </div>
    </div>
  </div>
</nav>
<?php else : ?>
<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold m-0" href="dashboard.php">Dapur Keluarga</a>
    <div class="d-flex flex-wrap gap-2">
      <a href="resep.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Daftar Resep</a>
      <a href="favorit.php" class="btn btn-sm btn-outline-danger rounded-pill px-3">Favorit</a>
      <a href="rekap.php" class="btn btn-sm btn-outline-primary rounded-pill px-3">Rekap</a>
    </div>
  </div>
</nav>
<?php endif; ?>

<main class="container py-4">
  <?php if ($notif_fav !== '') : ?>
    <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
      <?= htmlspecialchars($notif_fav, ENT_QUOTES, 'UTF-8') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <div class="mb-3">
    <a href="<?= $back_url ?>" class="text-decoration-none small">&larr; <?= $back_text ?></a>
  </div>

  <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="row g-0">
      <div class="col-md-5">
        <?php if (!empty($resep['gambar']) && file_exists($resep['gambar'])) : ?>
          <img src="<?= htmlspecialchars($resep['gambar'], ENT_QUOTES, 'UTF-8') ?>"
               alt="<?= htmlspecialchars($resep['nama_resep'], ENT_QUOTES, 'UTF-8') ?>"
               class="img-fluid w-100 h-100 object-fit-cover" style="min-height: 260px;">
        <?php else : ?>
          <div class="bg-secondary-subtle d-flex align-items-center justify-content-center h-100 p-5 text-muted">
            Tidak ada gambar
          </div>
        <?php endif; ?>
      </div>
      <div class="col-md-7">
        <div class="card-body p-4">
          <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="badge text-bg-light border">
              <?= htmlspecialchars($resep['nama_kategori'] ?? 'Umum', ENT_QUOTES, 'UTF-8') ?>
            </span>
          </div>
          <h1 class="h3 fw-bold mb-2"><?= htmlspecialchars($resep['nama_resep'], ENT_QUOTES, 'UTF-8') ?></h1>
          <p class="text-muted mb-3"><?= nl2br(htmlspecialchars($resep['deskripsi'], ENT_QUOTES, 'UTF-8')) ?></p>

          <div class="d-flex flex-wrap gap-3 mb-4 small text-secondary">
            <div><strong>Waktu:</strong> <?= (int)$resep['waktu_menit'] ?> menit</div>
            <div><strong>Porsi:</strong> <?= (int)$resep['porsi'] ?> porsi</div>
          </div>

          <div class="d-flex flex-wrap gap-2">
            <a href="toggle_favorit.php?id=<?= (int)$resep['id_resep'] ?>&back=detail_resep.php<?= $is_admin_view ? '&mode=admin' : '' ?>"
               class="btn <?= $sedang_fav ? 'btn-danger' : 'btn-outline-danger' ?> rounded-pill px-4"
               <?= $sedang_fav ? 'onclick="return confirm(\'Hapus resep ini dari daftar favorit?\')"' : '' ?>>
              <?= $sedang_fav ? 'Tersimpan di Favorit' : 'Tambah ke Favorit' ?>
            </a>

            
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4" id="langkah">
    <div class="col-md-5">
      <div class="card border-0 shadow-sm rounded-4 h-100">
        <div class="card-body p-4">
          <h2 class="h5 fw-bold mb-3">Bahan-Bahan</h2>
          <?php if ($q_bahan && mysqli_num_rows($q_bahan) > 0) : ?>
            <ul class="list-group list-group-flush">
              <?php while ($b = mysqli_fetch_assoc($q_bahan)) : ?>
                <li class="list-group-item px-0 d-flex justify-content-between align-items-start gap-2">
                  <span><?= htmlspecialchars($b['nama_bahan'], ENT_QUOTES, 'UTF-8') ?></span>
                  <span class="text-muted small text-nowrap">
                    <?= htmlspecialchars(format_jumlah_tampil($b['jumlah']), ENT_QUOTES, 'UTF-8') ?>
                    <?= htmlspecialchars($b['satuan'], ENT_QUOTES, 'UTF-8') ?>
                  </span>
                </li>
              <?php endwhile; ?>
            </ul>
          <?php else : ?>
            <p class="text-muted small mb-0">Data tidak ditemukan</p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-md-7">
      <div class="card border-0 shadow-sm rounded-4 h-100">
        <div class="card-body p-4">
          <h2 class="h5 fw-bold mb-3">Langkah Memasak</h2>
          <?php if ($q_langkah && mysqli_num_rows($q_langkah) > 0) : ?>
            <ol class="ps-3 mb-0">
              <?php while ($l = mysqli_fetch_assoc($q_langkah)) : ?>
                <li value="<?= (int)$l['nomor_urut'] ?>" class="mb-2">
                  <?= htmlspecialchars($l['instruksi'], ENT_QUOTES, 'UTF-8') ?>
                </li>
              <?php endwhile; ?>
            </ol>
          <?php else : ?>
            <p class="text-muted small mb-0">Data tidak ditemukan</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>