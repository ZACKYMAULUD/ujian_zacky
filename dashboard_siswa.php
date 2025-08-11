<?php
session_start();
require 'koneksi.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'siswa') {
    header('Location: index.php'); exit;
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Dashboard Siswa</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'inc_topbar.php'; ?>
<div class="container">
  <h2>Dashboard Siswa</h2>
  <p>Selamat datang, <strong><?=htmlspecialchars($_SESSION['nama_lengkap'])?></strong></p>

  <div class="card-grid">
    <a class="card" href="mulai_ujian.php">Mulai Ujian</a>
    <a class="card" href="hasil_saya.php">Hasil Saya</a>
    <a class="card" href="panduan.php">Panduan Ujian</a>
    <a class="card" href="logout.php">Logout</a>
  </div>
</div>
</body>
</html>
