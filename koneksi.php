<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "dapur_keluarga"; // Nama Database

// Melakukan koneksi ke db
$koneksi = mysqli_connect($host, $user, $pass, $db);
$conn = $koneksi;

if (!$koneksi) {
    die("Gagal konek: " . mysqli_connect_error());
}
?>