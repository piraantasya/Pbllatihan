<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
  header("Location: login.php");
  exit();
}
include 'koneksi.php';

/* ---------- CRUD Kategori (tambah / ubah / hapus) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['aksi_kategori'] ?? '', ['tambah', 'ubah', 'hapus'], true)) {
  $aksi = $_POST['aksi_kategori'];
  $nama = trim($_POST['nama_kategori'] ?? '');
  $id_k = (int)($_POST['id_kategori'] ?? 0);
  $notif = ['tipe' => 'danger', 'pesan' => 'Aksi tidak dikenali.'];

  if ($aksi === 'tambah' || $aksi === 'ubah') {
    if ($nama === '') {
      $notif['pesan'] = 'Gagal! Nama kategori wajib diisi.';
    } elseif (mb_strlen($nama) > 50) {
      $notif['pesan'] = 'Gagal! Nama kategori maksimal 50 karakter.';
    } elseif ($aksi === 'ubah' && $id_k <= 0) {
      $notif['pesan'] = 'Gagal! Data kategori tidak valid.';
    } else {
      // Cek nama kembar (tanpa membedakan huruf besar/kecil), abaikan dirinya sendiri saat ubah
      $stmt = mysqli_prepare($koneksi, "SELECT id_kategori FROM kategori_resep WHERE LOWER(nama_kategori) = LOWER(?) AND id_kategori <> ? LIMIT 1");
      mysqli_stmt_bind_param($stmt, "si", $nama, $id_k);
      mysqli_stmt_execute($stmt);
      $kembar = mysqli_stmt_get_result($stmt);
      $ada    = $kembar && mysqli_num_rows($kembar) > 0;
      mysqli_stmt_close($stmt);

      if ($ada) {
        $notif['pesan'] = 'Gagal! Kategori "' . $nama . '" sudah ada.';
      } elseif ($aksi === 'tambah') {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO kategori_resep (nama_kategori) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $nama);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $notif = $ok ? ['tipe' => 'success', 'pesan' => 'Kategori berhasil ditambahkan.']
                     : ['tipe' => 'danger',  'pesan' => 'Gagal menambahkan kategori.'];
      } else {
        $stmt = mysqli_prepare($koneksi, "UPDATE kategori_resep SET nama_kategori = ? WHERE id_kategori = ?");
        mysqli_stmt_bind_param($stmt, "si", $nama, $id_k);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $notif = $ok ? ['tipe' => 'success', 'pesan' => 'Kategori berhasil diperbarui.']
                     : ['tipe' => 'danger',  'pesan' => 'Gagal memperbarui kategori.'];
      }
    }
  } else { // hapus
    if ($id_k <= 0) {
      $notif['pesan'] = 'Gagal! Data kategori tidak valid.';
    } else {
      // Tolak penghapusan jika kategori masih dipakai resep
      $stmt = mysqli_prepare($koneksi, "SELECT COUNT(*) AS total FROM resep WHERE id_kategori = ?");
      mysqli_stmt_bind_param($stmt, "i", $id_k);
      mysqli_stmt_execute($stmt);
      $hasil   = mysqli_stmt_get_result($stmt);
      $dipakai = $hasil ? (int)mysqli_fetch_assoc($hasil)['total'] : 0;
      mysqli_stmt_close($stmt);

      if ($dipakai > 0) {
        $notif['pesan'] = "Gagal! Kategori masih dipakai oleh $dipakai resep, jadi tidak bisa dihapus.";
      } else {
        $stmt = mysqli_prepare($koneksi, "DELETE FROM kategori_resep WHERE id_kategori = ?");
        mysqli_stmt_bind_param($stmt, "i", $id_k);
        $ok = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0;
        mysqli_stmt_close($stmt);
        $notif = $ok ? ['tipe' => 'success', 'pesan' => 'Kategori berhasil dihapus.']
                     : ['tipe' => 'danger',  'pesan' => 'Gagal menghapus kategori.'];
      }
    }
  }

  $_SESSION['notif_kategori'] = $notif;
  header("Location: dashboard_admin.php");
  exit();
}

$notif_kat = $_SESSION['notif_kategori'] ?? null;
unset($_SESSION['notif_kategori']);

$q_kelola_kat = mysqli_query(
  $koneksi,
  "SELECT k.id_kategori, k.nama_kategori, COUNT(r.id_resep) AS jumlah_resep
   FROM kategori_resep k
   LEFT JOIN resep r ON k.id_kategori = r.id_kategori
   GROUP BY k.id_kategori, k.nama_kategori
   ORDER BY k.nama_kategori ASC"
);

$q_cari      = trim($_GET['q'] ?? '');
$id_kategori = (int)($_GET['kategori'] ?? 0);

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
  $where[] = "(r.nama_resep LIKE '%$q_aman%' OR r.deskripsi LIKE '%$q_aman%' OR k.nama_kategori LIKE '%$q_aman%')";
}

$sql_resep = "SELECT r.*, k.nama_kategori
              FROM resep r
              LEFT JOIN kategori_resep k ON r.id_kategori = k.id_kategori";
if (!empty($where)) {
  $sql_resep .= " WHERE " . implode(" AND ", $where);
}
$sql_resep .= " ORDER BY r.id_resep DESC";
$res_resep = mysqli_query($koneksi, $sql_resep);

$daftar_resep = [];
if ($res_resep) {
  while ($row = mysqli_fetch_assoc($res_resep)) {
    $id_r = (int)$row['id_resep'];

    $bahan_lines = [];
    $qb = mysqli_query(
      $koneksi,
      "SELECT nama_bahan, jumlah, satuan FROM bahan_resep WHERE id_resep = $id_r ORDER BY id_bahan ASC"
    );
    if ($qb) {
      while ($b = mysqli_fetch_assoc($qb)) {
        $jml_num = (float)$b['jumlah'];
        $jml_str = (floor($jml_num) == $jml_num)
          ? (string)(int)$jml_num
          : rtrim(rtrim(number_format($jml_num, 2, '.', ''), '0'), '.');
        $sat_str = trim((string)$b['satuan']);
        $bahan_lines[] = $b['nama_bahan'] . ' | ' . $jml_str . ' | ' . ($sat_str !== '' ? $sat_str : 'secukupnya');
      }
    }

    $langkah_lines = [];
    $ql = mysqli_query(
      $koneksi,
      "SELECT instruksi FROM langkah_resep WHERE id_resep = $id_r ORDER BY nomor_urut ASC, id_langkah ASC"
    );
    if ($ql) {
      while ($l = mysqli_fetch_assoc($ql)) {
        $langkah_lines[] = $l['instruksi'];
      }
    }

    $row['bahan_text']   = implode("\n", $bahan_lines);
    $row['langkah_text'] = implode("\n", $langkah_lines);
    $daftar_resep[]      = $row;
  }
}

$q_fav = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM resep WHERE favorit = 1");
$total_fav = $q_fav ? (int)(mysqli_fetch_assoc($q_fav)['total'] ?? 0) : 0;
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Menu Masakan Keluarga - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light text-dark">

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
          <li class="nav-item">
            <a class="nav-link px-3 active fw-bold text-warning border-bottom border-warning border-2" href="dashboard_admin.php">Beranda</a>
          </li>
          <li class="nav-item">
            <a class="nav-link px-3 text-light" href="resep.php?mode=admin">Resep</a>
          </li>
          <li class="nav-item">
            <a class="nav-link px-3 text-light" href="favorit.php?mode=admin">Favorit (<?= $total_fav ?>)</a>
          </li>
          <li class="nav-item">
            <a class="nav-link px-3 text-light" href="rekap.php?mode=admin">Rekap</a>
          </li>
        </ul>

        <div class="d-flex align-items-center gap-2">
          <span class="small text-light">
            Halo, <?= htmlspecialchars($_SESSION['admin_nama'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?>
          </span>
          <a href="logout.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Log out</a>
        </div>
      </div>
    </div>
  </nav>

  <main class="container py-4">
    <?php if ($notif_kat) : ?>
      <div class="alert alert-<?= htmlspecialchars($notif_kat['tipe'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show rounded-3" role="alert">
        <?= htmlspecialchars($notif_kat['pesan'], ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    <?php endif; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
      <div>
        <div class="text-muted small">Dibuat dengan cinta</div>
        <h1 class="h3 fw-bold mb-0">Resep Pilihan Keluarga</h1>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-dark rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#modalKategori">
          Kelola Kategori
        </button>
        <button type="button" class="btn btn-success rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#modalTambah">
          + Tambah Resep Baru
        </button>
      </div>
    </div>

    <form method="get" class="row g-2 mb-4">
      <div class="col-md-5">
        <input type="text" name="q" class="form-control rounded-pill px-3"
          placeholder="Cari nama resep, kategori, atau deskripsi..."
          value="<?= htmlspecialchars($q_cari, ENT_QUOTES, 'UTF-8') ?>">
      </div>
      <div class="col-md-4">
        <select name="kategori" class="form-select rounded-pill px-3">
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
        <a href="dashboard_admin.php" class="btn btn-outline-secondary rounded-pill px-3">Reset</a>
      </div>
    </form>

    <div class="row g-4">
      <?php if (!empty($daftar_resep)) : ?>
        <?php foreach ($daftar_resep as $r) : ?>
          <?php $rating = $r['rating'] ?? '4.8'; ?>
          <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white overflow-hidden">
              <?php if (!empty($r['gambar']) && file_exists($r['gambar'])) : ?>
                <img src="<?= htmlspecialchars($r['gambar'], ENT_QUOTES, 'UTF-8') ?>"
                  alt="<?= htmlspecialchars($r['nama_resep'], ENT_QUOTES, 'UTF-8') ?>"
                  class="card-img-top object-fit-cover" style="height: 185px;">
              <?php else : ?>
                <div class="bg-secondary-subtle d-flex align-items-center justify-content-center text-muted small" style="height: 185px;">
                  Tidak ada gambar
                </div>
              <?php endif; ?>

              <div class="card-body d-flex flex-column p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <span class="badge text-bg-light border">
                    <?= htmlspecialchars($r['nama_kategori'] ?? 'Umum', ENT_QUOTES, 'UTF-8') ?>
                  </span>
                  <?php if ((int)($r['favorit'] ?? 0) === 1) : ?>
                    <span class="badge text-bg-danger">Favorit</span>
                  <?php endif; ?>
                </div>

                <h2 class="h6 fw-bold mb-1"><?= htmlspecialchars($r['nama_resep'], ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="small text-muted mb-3">
                  <?= htmlspecialchars(mb_strimwidth($r['deskripsi'], 0, 95, '...'), ENT_QUOTES, 'UTF-8') ?>
                </p>

                <div class="d-flex justify-content-between small text-muted mt-auto mb-3">
                  <span>Rating <?= htmlspecialchars((string)$rating, ENT_QUOTES, 'UTF-8') ?></span>
                  <span><?= (int)$r['waktu_menit'] ?> menit</span>
                </div>

                <div class="d-grid gap-2">
                  <a href="detail_resep.php?id=<?= (int)$r['id_resep'] ?>&mode=admin" class="btn btn-sm btn-outline-secondary rounded-pill">
                    Detail
                  </a>
                  <a href="detail_resep.php?id=<?= (int)$r['id_resep'] ?>&mode=admin#langkah" class="btn btn-sm btn-primary rounded-pill">
                    Resep
                  </a>
                  <div class="row g-2">
                    <div class="col-6">
                      <button type="button"
                        class="btn btn-sm btn-warning rounded-pill w-100 btn-edit-resep"
                        data-bs-toggle="modal"
                        data-bs-target="#modalUbah"
                        data-id="<?= (int)$r['id_resep'] ?>"
                        data-nama="<?= htmlspecialchars($r['nama_resep'], ENT_QUOTES, 'UTF-8') ?>"
                        data-kategori="<?= htmlspecialchars($r['nama_kategori'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        data-waktu="<?= (int)$r['waktu_menit'] ?>"
                        data-porsi="<?= (int)$r['porsi'] ?>"
                        data-deskripsi="<?= htmlspecialchars($r['deskripsi'], ENT_QUOTES, 'UTF-8') ?>"
                        data-bahan="<?= htmlspecialchars($r['bahan_text'], ENT_QUOTES, 'UTF-8') ?>"
                        data-langkah="<?= htmlspecialchars($r['langkah_text'], ENT_QUOTES, 'UTF-8') ?>">
                        Edit
                      </button>
                    </div>
                    <div class="col-6">
                      <a href="hapus_resep.php?id_resep=<?= (int)$r['id_resep'] ?>"
                        class="btn btn-sm btn-outline-danger rounded-pill w-100"
                        onclick="return confirm('Apakah Anda yakin ingin menghapus resep ini?')">
                        Hapus
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else : ?>
        <div class="col-12">
          <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white">
            <h5 class="fw-bold mb-1">Data tidak ditemukan</h5>
            <p class="text-muted small mb-0">Silakan coba kata kunci atau filter lain, atau tambahkan resep baru.</p>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <!-- Modal Kelola Kategori -->
  <div class="modal fade" id="modalKategori" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content rounded-4">
        <div class="modal-header">
          <h5 class="modal-title fw-bold">Kelola Kategori Resep</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <form method="post" class="row g-2 mb-4">
            <input type="hidden" name="aksi_kategori" value="tambah">
            <div class="col-sm-9">
              <label class="form-label fw-semibold small mb-1">Tambah Kategori Baru <span class="text-danger">*</span></label>
              <input type="text" name="nama_kategori" class="form-control" maxlength="50" placeholder="Nama kategori" required>
            </div>
            <div class="col-sm-3 d-flex align-items-end">
              <button type="submit" class="btn btn-success rounded-pill w-100">Tambah</button>
            </div>
          </form>

          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Nama Kategori</th>
                  <th class="text-end">Resep</th>
                  <th class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($q_kelola_kat && mysqli_num_rows($q_kelola_kat) > 0) : ?>
                  <?php while ($k = mysqli_fetch_assoc($q_kelola_kat)) : ?>
                    <tr>
                      <td>
                        <form method="post" id="ubah-kat-<?= (int)$k['id_kategori'] ?>">
                          <input type="hidden" name="aksi_kategori" value="ubah">
                          <input type="hidden" name="id_kategori" value="<?= (int)$k['id_kategori'] ?>">
                          <input type="text" name="nama_kategori" class="form-control form-control-sm" maxlength="50"
                                 value="<?= htmlspecialchars($k['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </form>
                      </td>
                      <td class="text-end"><?= (int)$k['jumlah_resep'] ?></td>
                      <td class="text-end">
                        <div class="d-inline-flex gap-2">
                          <button type="submit" form="ubah-kat-<?= (int)$k['id_kategori'] ?>" class="btn btn-sm btn-warning rounded-pill px-3">Simpan</button>
                          <form method="post" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori ini?')">
                            <input type="hidden" name="aksi_kategori" value="hapus">
                            <input type="hidden" name="id_kategori" value="<?= (int)$k['id_kategori'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Hapus</button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endwhile; ?>
                <?php else : ?>
                  <tr>
                    <td colspan="3" class="text-center text-muted py-4">Data tidak ditemukan</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <p class="text-muted small mt-3 mb-0">Kategori yang masih dipakai resep tidak bisa dihapus.</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Tambah Resep -->
  <div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <form action="tambah_resep.php" method="post" enctype="multipart/form-data" class="modal-content rounded-4">
        <div class="modal-header">
          <h5 class="modal-title fw-bold">Tambah Resep Baru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Nama Resep <span class="text-danger">*</span></label>
            <input type="text" name="nama_resep" class="form-control" required>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
              <input type="text" name="nama_kategori" class="form-control" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Waktu Memasak (menit) <span class="text-danger">*</span></label>
              <input type="number" name="waktu_menit" class="form-control" min="1" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Porsi <span class="text-danger">*</span></label>
              <input type="number" name="porsi" class="form-control" min="1" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Deskripsi <span class="text-danger">*</span></label>
            <textarea name="deskripsi" rows="2" class="form-control" required></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Bahan-Bahan <span class="text-danger">*</span></label>
            <div id="tambah-bahan-list" class="d-flex flex-column gap-2"></div>
            <button type="button" class="btn btn-sm btn-outline-success rounded-pill mt-2" onclick="tambahBahan('tambah-bahan-list')">+ Tambah Bahan</button>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Langkah Memasak <span class="text-danger">*</span></label>
            <div id="tambah-langkah-list" class="d-flex flex-column gap-2"></div>
            <button type="button" class="btn btn-sm btn-outline-success rounded-pill mt-2" onclick="tambahLangkah('tambah-langkah-list')">+ Tambah Langkah</button>
            <div class="form-text">Gunakan tombol panah untuk mengatur urutan langkah.</div>
          </div>
          <div class="mb-0">
            <label class="form-label fw-semibold">Foto Resep <span class="text-danger">*</span></label>
            <input type="file" name="foto" class="form-control" accept="image/*" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success rounded-pill px-4">Simpan Resep</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Ubah Resep -->
  <div class="modal fade" id="modalUbah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <form action="ubah_resep.php" method="post" enctype="multipart/form-data" class="modal-content rounded-4">
        <div class="modal-header">
          <h5 class="modal-title fw-bold">Ubah Resep</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id_resep" id="edit_id_resep">
          <div class="mb-3">
            <label class="form-label fw-semibold">Nama Resep <span class="text-danger">*</span></label>
            <input type="text" name="nama_resep" id="edit_nama_resep" class="form-control" required>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
              <input type="text" name="nama_kategori" id="edit_nama_kategori" class="form-control" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Waktu Memasak (menit) <span class="text-danger">*</span></label>
              <input type="number" name="waktu_menit" id="edit_waktu_menit" class="form-control" min="1" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Porsi <span class="text-danger">*</span></label>
              <input type="number" name="porsi" id="edit_porsi" class="form-control" min="1" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Deskripsi <span class="text-danger">*</span></label>
            <textarea name="deskripsi" id="edit_deskripsi" rows="2" class="form-control" required></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Bahan-Bahan <span class="text-danger">*</span></label>
            <div id="ubah-bahan-list" class="d-flex flex-column gap-2"></div>
            <button type="button" class="btn btn-sm btn-outline-success rounded-pill mt-2" onclick="tambahBahan('ubah-bahan-list')">+ Tambah Bahan</button>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Langkah Memasak <span class="text-danger">*</span></label>
            <div id="ubah-langkah-list" class="d-flex flex-column gap-2"></div>
            <button type="button" class="btn btn-sm btn-outline-success rounded-pill mt-2" onclick="tambahLangkah('ubah-langkah-list')">+ Tambah Langkah</button>
            <div class="form-text">Gunakan tombol panah untuk mengatur urutan langkah.</div>
          </div>
          <div class="mb-0">
            <label class="form-label fw-semibold">Ganti Foto Resep (opsional)</label>
            <input type="file" name="foto" class="form-control" accept="image/*">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-warning rounded-pill px-4">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    <?php if ($notif_kat) : ?>
    new bootstrap.Modal(document.getElementById('modalKategori')).show();
    <?php endif; ?>

    /* ===== Input bahan dan langkah per baris ===== */
    function buatElemen(html) {
      const t = document.createElement('template');
      t.innerHTML = html.trim();
      return t.content.firstChild;
    }

    function esc(v) {
      return String(v).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function tambahBahan(listId, nama = '', jumlah = '', satuan = '') {
      const baris = buatElemen(`
        <div class="row g-2 align-items-center baris-bahan">
          <div class="col-12 col-sm-5">
            <input type="text" name="bahan_nama[]" class="form-control form-control-sm" placeholder="Nama bahan" maxlength="100" value="${esc(nama)}" required>
          </div>
          <div class="col-4 col-sm-2">
            <input type="number" name="bahan_jumlah[]" class="form-control form-control-sm" placeholder="Jumlah" min="0.01" step="0.01" value="${esc(jumlah)}" required>
          </div>
          <div class="col-5 col-sm-3">
            <input type="text" name="bahan_satuan[]" class="form-control form-control-sm" placeholder="Satuan" maxlength="20" value="${esc(satuan)}">
          </div>
          <div class="col-3 col-sm-2">
            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill w-100" onclick="hapusBaris(this, '${listId}')">Hapus</button>
          </div>
        </div>`);
      document.getElementById(listId).appendChild(baris);
    }

    function tambahLangkah(listId, teks = '') {
      const baris = buatElemen(`
        <div class="input-group input-group-sm baris-langkah">
          <span class="input-group-text nomor-langkah">1</span>
          <input type="text" name="langkah[]" class="form-control" placeholder="Tulis langkah memasak" value="${esc(teks)}" required>
          <button type="button" class="btn btn-outline-secondary" title="Naik" onclick="geserLangkah(this, -1)">&uarr;</button>
          <button type="button" class="btn btn-outline-secondary" title="Turun" onclick="geserLangkah(this, 1)">&darr;</button>
          <button type="button" class="btn btn-outline-danger" onclick="hapusBaris(this, '${listId}')">Hapus</button>
        </div>`);
      document.getElementById(listId).appendChild(baris);
      nomori(listId);
    }

    function nomori(listId) {
      document.querySelectorAll('#' + listId + ' .nomor-langkah').forEach((el, i) => {
        el.textContent = i + 1;
      });
    }

    function hapusBaris(tombol, listId) {
      const list = document.getElementById(listId);
      const baris = tombol.closest('.baris-bahan, .baris-langkah');
      if (list.children.length <= 1) {
        // Sisakan satu baris kosong supaya form tetap bisa diisi
        baris.querySelectorAll('input').forEach((i) => { i.value = ''; });
      } else {
        baris.remove();
      }
      nomori(listId);
    }

    function geserLangkah(tombol, arah) {
      const baris = tombol.closest('.baris-langkah');
      const list = baris.parentNode;
      if (arah < 0 && baris.previousElementSibling) {
        list.insertBefore(baris, baris.previousElementSibling);
      } else if (arah > 0 && baris.nextElementSibling) {
        list.insertBefore(baris.nextElementSibling, baris);
      }
      nomori(list.id);
    }

    function isiBahan(listId, teks) {
      document.getElementById(listId).innerHTML = '';
      const baris = teks.split('\n').map((b) => b.trim()).filter((b) => b !== '');
      baris.forEach((b) => {
        const bagian = b.split('|').map((x) => x.trim());
        tambahBahan(listId, bagian[0] || '', bagian[1] || '', bagian[2] || '');
      });
      if (baris.length === 0) tambahBahan(listId);
    }

    function isiLangkah(listId, teks) {
      document.getElementById(listId).innerHTML = '';
      const baris = teks.split('\n').map((b) => b.trim()).filter((b) => b !== '');
      baris.forEach((b) => tambahLangkah(listId, b));
      if (baris.length === 0) tambahLangkah(listId);
    }

    // Baris awal untuk form tambah resep
    tambahBahan('tambah-bahan-list');
    tambahLangkah('tambah-langkah-list');

    document.querySelectorAll('.btn-edit-resep').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.getElementById('edit_id_resep').value = btn.dataset.id || '';
        document.getElementById('edit_nama_resep').value = btn.dataset.nama || '';
        document.getElementById('edit_nama_kategori').value = btn.dataset.kategori || '';
        document.getElementById('edit_waktu_menit').value = btn.dataset.waktu || '';
        document.getElementById('edit_porsi').value = btn.dataset.porsi || '';
        document.getElementById('edit_deskripsi').value = btn.dataset.deskripsi || '';
        isiBahan('ubah-bahan-list', btn.dataset.bahan || '');
        isiLangkah('ubah-langkah-list', btn.dataset.langkah || '');
      });
    });
  </script>
</body>

</html>