<?php
session_start();
include 'koneksi.php';

$is_admin_view = isset($_SESSION['admin_id']) && (($_GET['mode'] ?? '') === 'admin');
$mode_qs       = $is_admin_view ? '?mode=admin' : '';
$mode_amp      = $is_admin_view ? '&mode=admin' : '';

$filter_kategori = (int)($_GET['kategori'] ?? 0);
$filter_waktu    = $_GET['waktu'] ?? 'semua'; // semua | cepat (<=30) | lama (>30)

$q_total_resep = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM resep");
$total_resep   = $q_total_resep ? (int)mysqli_fetch_assoc($q_total_resep)['total'] : 0;

$q_total_fav = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM resep WHERE favorit = 1");
$total_fav   = $q_total_fav ? (int)mysqli_fetch_assoc($q_total_fav)['total'] : 0;

$q_cepat = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM resep WHERE waktu_menit <= 30");
$total_cepat = $q_cepat ? (int)mysqli_fetch_assoc($q_cepat)['total'] : 0;

$q_lama = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM resep WHERE waktu_menit > 30");
$total_lama = $q_lama ? (int)mysqli_fetch_assoc($q_lama)['total'] : 0;

$q_rekap_kat = mysqli_query(
    $koneksi,
    "SELECT k.id_kategori, k.nama_kategori,
            COUNT(r.id_resep) AS jumlah_resep,
            SUM(CASE WHEN r.favorit = 1 THEN 1 ELSE 0 END) AS jumlah_favorit
     FROM kategori_resep k
     LEFT JOIN resep r ON k.id_kategori = r.id_kategori
     GROUP BY k.id_kategori, k.nama_kategori
     ORDER BY k.nama_kategori ASC"
);

$q_daftar_fav = mysqli_query(
    $koneksi,
    "SELECT r.id_resep, r.nama_resep, r.waktu_menit, r.porsi, k.nama_kategori
     FROM resep r
     LEFT JOIN kategori_resep k ON r.id_kategori = k.id_kategori
     WHERE r.favorit = 1
     ORDER BY r.nama_resep ASC"
);

$where_clauses = [];
if ($filter_kategori > 0) {
    $where_clauses[] = "r.id_kategori = $filter_kategori";
}
if ($filter_waktu === 'cepat') {
    $where_clauses[] = "r.waktu_menit <= 30";
} elseif ($filter_waktu === 'lama') {
    $where_clauses[] = "r.waktu_menit > 30";
}

$sql_waktu = "SELECT r.id_resep, r.nama_resep, r.waktu_menit, r.porsi, r.favorit, k.nama_kategori
              FROM resep r
              LEFT JOIN kategori_resep k ON r.id_kategori = k.id_kategori";
if (!empty($where_clauses)) {
    $sql_waktu .= " WHERE " . implode(" AND ", $where_clauses);
}
$sql_waktu .= " ORDER BY r.waktu_menit ASC, r.nama_resep ASC";
$q_waktu_list = mysqli_query($koneksi, $sql_waktu);

$q_opsi_kat = mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori_resep ORDER BY nama_kategori ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rekap Resep - Dapur Keluarga</title>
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
        <li class="nav-item"><a class="nav-link px-3 active fw-bold text-warning border-bottom border-warning border-2" href="rekap.php?mode=admin">Rekap</a></li>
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
      <a href="favorit.php" class="btn btn-sm btn-outline-danger rounded-pill px-3">Favorit</a>
      <a href="rekap.php" class="btn btn-sm btn-primary rounded-pill px-3">Rekap</a>
    </div>
  </div>
</nav>
<?php endif; ?>

<main class="container py-4">
  <div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Rekap &amp; Ringkasan Resep</h1>
    <p class="text-muted small mb-0">Data dihitung otomatis dari basis data aplikasi.</p>
  </div>

  <!-- Ringkasan Angka Utama -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
      <div class="card border-0 shadow-sm rounded-4 h-100">
        <div class="card-body">
          <div class="text-muted small">Total Resep</div>
          <div class="fs-3 fw-bold"><?= $total_resep ?></div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card border-0 shadow-sm rounded-4 h-100">
        <div class="card-body">
          <div class="text-muted small">Resep Favorit</div>
          <div class="fs-3 fw-bold text-danger"><?= $total_fav ?></div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card border-0 shadow-sm rounded-4 h-100">
        <div class="card-body">
          <div class="text-muted small">Waktu &le; 30 Menit</div>
          <div class="fs-3 fw-bold text-success"><?= $total_cepat ?></div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card border-0 shadow-sm rounded-4 h-100">
        <div class="card-body">
          <div class="text-muted small">Waktu &gt; 30 Menit</div>
          <div class="fs-3 fw-bold text-primary"><?= $total_lama ?></div>
        </div>
      </div>
    </div>
  </div>

  <!-- 1. Rekap Resep per Kategori -->
  <div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
      <h2 class="h5 fw-bold mb-3">Rekap Resep per Kategori</h2>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Kategori</th>
              <th class="text-end">Jumlah Resep</th>
              <th class="text-end">Favorit</th>
              <th class="text-end">Proporsi dari Total</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($q_rekap_kat && mysqli_num_rows($q_rekap_kat) > 0) : ?>
              <?php while ($rk = mysqli_fetch_assoc($q_rekap_kat)) :
                $jml = (int)$rk['jumlah_resep'];
                $fav = (int)$rk['jumlah_favorit'];
                $persen = $total_resep > 0 ? round(($jml / $total_resep) * 100, 1) : 0;
              ?>
                <tr>
                  <td class="fw-semibold"><?= htmlspecialchars($rk['nama_kategori'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td class="text-end"><?= $jml ?></td>
                  <td class="text-end"><?= $fav ?></td>
                  <td class="text-end"><?= $jml ?>/<?= $total_resep ?> (<?= $persen ?>%)</td>
                </tr>
              <?php endwhile; ?>
            <?php else : ?>
              <tr>
                <td colspan="4" class="text-center text-muted py-4">Data tidak ditemukan</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- 2. Daftar Resep Favorit -->
  <div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
      <h2 class="h5 fw-bold mb-3">Daftar Resep Favorit (<?= $total_fav ?>)</h2>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Nama Resep</th>
              <th>Kategori</th>
              <th>Waktu Memasak</th>
              <th>Porsi</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($q_daftar_fav && mysqli_num_rows($q_daftar_fav) > 0) : ?>
              <?php while ($df = mysqli_fetch_assoc($q_daftar_fav)) : ?>
                <tr>
                  <td class="fw-semibold"><?= htmlspecialchars($df['nama_resep'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars($df['nama_kategori'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= (int)$df['waktu_menit'] ?> menit</td>
                  <td><?= (int)$df['porsi'] ?> porsi</td>
                  <td class="text-end">
                    <a href="detail_resep.php?id=<?= (int)$df['id_resep'] ?><?= $mode_amp ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">Detail</a>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else : ?>
              <tr>
                <td colspan="5" class="text-center text-muted py-4">Data tidak ditemukan</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- 3. Daftar Resep Berdasarkan Waktu Memasak -->
  <div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">Daftar Resep Berdasarkan Waktu Memasak</h2>
        <form method="get" class="d-flex flex-wrap gap-2">
          <?php if ($is_admin_view) : ?>
            <input type="hidden" name="mode" value="admin">
          <?php endif; ?>
          <select name="kategori" class="form-select form-select-sm" style="width: auto;">
            <option value="0">Semua Kategori</option>
            <?php if ($q_opsi_kat) : ?>
              <?php while ($ok = mysqli_fetch_assoc($q_opsi_kat)) : ?>
                <option value="<?= (int)$ok['id_kategori'] ?>" <?= $filter_kategori === (int)$ok['id_kategori'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($ok['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endwhile; ?>
            <?php endif; ?>
          </select>

          <select name="waktu" class="form-select form-select-sm" style="width: auto;">
            <option value="semua" <?= $filter_waktu === 'semua' ? 'selected' : '' ?>>Semua Waktu</option>
            <option value="cepat" <?= $filter_waktu === 'cepat' ? 'selected' : '' ?>>Cepat (&le; 30 menit)</option>
            <option value="lama" <?= $filter_waktu === 'lama' ? 'selected' : '' ?>>Lebih dari 30 menit (&gt; 30 menit)</option>
          </select>

          <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3">Filter</button>
          <a href="rekap.php<?= $mode_qs ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Reset</a>
        </form>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Nama Resep</th>
              <th>Kategori</th>
              <th>Waktu Memasak</th>
              <th>Porsi</th>
              <th>Status Favorit</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($q_waktu_list && mysqli_num_rows($q_waktu_list) > 0) : ?>
              <?php while ($wl = mysqli_fetch_assoc($q_waktu_list)) : ?>
                <tr>
                  <td class="fw-semibold"><?= htmlspecialchars($wl['nama_resep'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars($wl['nama_kategori'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= (int)$wl['waktu_menit'] ?> menit</td>
                  <td><?= (int)$wl['porsi'] ?> porsi</td>
                  <td>
                    <?= ((int)$wl['favorit'] === 1) ? '<span class="badge text-bg-danger">Favorit</span>' : '<span class="badge text-bg-secondary">Biasa</span>' ?>
                  </td>
                  <td class="text-end">
                    <a href="detail_resep.php?id=<?= (int)$wl['id_resep'] ?><?= $mode_amp ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">Detail</a>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else : ?>
              <tr>
                <td colspan="6" class="text-center text-muted py-4">Data tidak ditemukan</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>