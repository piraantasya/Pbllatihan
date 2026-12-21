<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
include 'koneksi.php';

function pecah_langkah(string $teks): array
{
    $baris_mentah = explode("\n", str_replace(["\r\n", "\r"], "\n", $teks));
    $hasil = [];
    $nomor_urut = 1;

    foreach ($baris_mentah as $baris) {
        $bersih = trim(preg_replace('/^(\d+[\.\)]\s*|[-*•]\s*)/u', '', trim($baris)));
        if ($bersih !== '') {
            $hasil[] = ['nomor_urut' => $nomor_urut, 'instruksi' => $bersih];
            $nomor_urut++;
        }
    }
    return $hasil;
}

function pecah_bahan(string $teks): array
{
    $baris_mentah = explode("\n", str_replace(["\r\n", "\r"], "\n", $teks));
    $hasil = [];

    foreach ($baris_mentah as $baris) {
        $bersih = trim(preg_replace('/^(\d+[\.\)]\s*|[-*•]\s*)/u', '', trim($baris)));
        if ($bersih === '') continue;

        $bagian     = array_map('trim', explode('|', $bersih));
        $nama_bahan = $bagian[0] ?? '';
        $jumlah     = isset($bagian[1]) && is_numeric($bagian[1]) ? (float)$bagian[1] : 1.00;
        $satuan     = !empty($bagian[2]) ? $bagian[2] : 'secukupnya';

        if ($nama_bahan !== '') {
            $hasil[] = [
                'nama_bahan' => $nama_bahan,
                'jumlah'     => $jumlah,
                'satuan'     => $satuan,
            ];
        }
    }
    return $hasil;
}

function ambil_bahan_form(string &$error): array
{
    $nama   = $_POST['bahan_nama'] ?? [];
    $jumlah = $_POST['bahan_jumlah'] ?? [];
    $satuan = $_POST['bahan_satuan'] ?? [];
    $hasil  = [];
    if (!is_array($nama)) {
        return $hasil;
    }

    foreach ($nama as $i => $n) {
        $n = trim((string)$n);
        $j = trim((string)($jumlah[$i] ?? ''));
        $s = trim((string)($satuan[$i] ?? ''));
        if ($n === '' && $j === '' && $s === '') {
            continue;
        }
        $j = str_replace(',', '.', $j);
        if ($n === '') {
            $error = 'Nama bahan pada salah satu baris belum diisi.';
            continue;
        }
        if (!is_numeric($j) || (float)$j <= 0) {
            $error = 'Jumlah bahan "' . $n . '" harus berupa angka lebih dari 0.';
            continue;
        }
        $hasil[] = [
            'nama_bahan' => mb_substr($n, 0, 100),
            'jumlah'     => (float)$j,
            'satuan'     => $s !== '' ? mb_substr($s, 0, 20) : 'secukupnya',
        ];
    }
    return $hasil;
}

function ambil_langkah_form(): array
{
    $input = $_POST['langkah'] ?? [];
    $hasil = [];
    if (!is_array($input)) {
        return $hasil;
    }

    $nomor_urut = 1;
    foreach ($input as $teks) {
        $bersih = trim((string)$teks);
        if ($bersih !== '') {
            $hasil[] = ['nomor_urut' => $nomor_urut, 'instruksi' => $bersih];
            $nomor_urut++;
        }
    }
    return $hasil;
}

$nama_resep_raw = trim($_POST['nama_resep'] ?? $_POST['judul'] ?? '');
$nama_kategori  = trim($_POST['nama_kategori'] ?? '');
$waktu_menit    = (int)($_POST['waktu_menit'] ?? $_POST['waktu'] ?? 0);
$porsi          = (int)($_POST['porsi'] ?? 0);
$deskripsi_raw  = trim($_POST['deskripsi'] ?? '');
$err_bahan      = '';
$daftar_bahan   = isset($_POST['bahan_nama']) ? ambil_bahan_form($err_bahan) : pecah_bahan($_POST['bahan'] ?? '');
$daftar_langkah = (isset($_POST['langkah']) && is_array($_POST['langkah'])) ? ambil_langkah_form() : pecah_langkah($_POST['langkah'] ?? '');
$pesan_gagal    = ($err_bahan !== '') ? 'Gagal Menyimpan Data! ' . $err_bahan : 'Gagal Menyimpan Data! Semua field wajib tidak boleh kosong.';

if (
    $nama_resep_raw === '' ||
    $nama_kategori === '' ||
    $waktu_menit <= 0 ||
    $porsi <= 0 ||
    $deskripsi_raw === '' ||
    empty($daftar_bahan) ||
    empty($daftar_langkah) ||
    $err_bahan !== '' ||
    empty($_FILES['foto']['name'])
) {
    echo "<script>
            alert(" . json_encode($pesan_gagal) . ");
            window.location.href = 'dashboard_admin.php';
          </script>";
    exit();
}

$nama_resep    = mysqli_real_escape_string($koneksi, $nama_resep_raw);
$nama_kat_aman = mysqli_real_escape_string($koneksi, $nama_kategori);
$deskripsi     = mysqli_real_escape_string($koneksi, $deskripsi_raw);
$slug          = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $nama_resep_raw), '-')) . '-' . time();

$q_kat = mysqli_query($koneksi, "SELECT id_kategori FROM kategori_resep WHERE LOWER(nama_kategori) = LOWER('$nama_kat_aman') LIMIT 1");
if ($q_kat && mysqli_num_rows($q_kat) > 0) {
    $id_kategori = (int)mysqli_fetch_assoc($q_kat)['id_kategori'];
} else {
    mysqli_query($koneksi, "INSERT INTO kategori_resep (nama_kategori) VALUES ('$nama_kat_aman')");
    $id_kategori = (int)mysqli_insert_id($koneksi);
}

$nama_file = time() . '_' . basename($_FILES['foto']['name']);
$tujuan    = 'uploads/' . $nama_file;
if (!is_dir('uploads')) {
    mkdir('uploads', 0777, true);
}
move_uploaded_file($_FILES['foto']['tmp_name'], $tujuan);

$query = "INSERT INTO resep (id_kategori, slug, nama_resep, porsi, waktu_menit, deskripsi, gambar, favorit)
          VALUES ($id_kategori, '$slug', '$nama_resep', $porsi, $waktu_menit, '$deskripsi', '$tujuan', 0)";
$input = mysqli_query($koneksi, $query);

if ($input) {
    $id_resep = (int)mysqli_insert_id($koneksi);

    foreach ($daftar_bahan as $b) {
        $b_nama   = mysqli_real_escape_string($koneksi, $b['nama_bahan']);
        $b_jumlah = (float)$b['jumlah'];
        $b_satuan = mysqli_real_escape_string($koneksi, $b['satuan']);
        mysqli_query($koneksi, "INSERT INTO bahan_resep (id_resep, nama_bahan, jumlah, satuan) VALUES ($id_resep, '$b_nama', $b_jumlah, '$b_satuan')");
    }

    foreach ($daftar_langkah as $l) {
        $no_urut   = (int)$l['nomor_urut'];
        $instruksi = mysqli_real_escape_string($koneksi, $l['instruksi']);
        mysqli_query($koneksi, "INSERT INTO langkah_resep (id_resep, nomor_urut, instruksi) VALUES ($id_resep, $no_urut, '$instruksi')");
    }

    echo "<script>
            alert('Data Resep Berhasil Disimpan!');
            window.location.href = 'dashboard_admin.php';
          </script>";
} else {
    echo "<script>
            alert('Gagal Menyimpan Data!');
            window.location.href = 'dashboard_admin.php';
          </script>";
}
?>