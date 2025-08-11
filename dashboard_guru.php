<?php
session_start();
require 'koneksi.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header('Location: index.php'); exit;
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Dashboard Guru</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'inc_topbar.php'; ?>
<div class="container">
  <h2>Dashboard Guru</h2>
  <p>Selamat datang, <strong><?=htmlspecialchars($_SESSION['nama_lengkap'])?></strong></p>

  <div class="card-grid">
    <a class="card" href="kelola_soal.php">Kelola Soal</a>
    <a class="card" href="daftar_hasil.php">Daftar Hasil</a>
    <a class="card" href="profil_sekolah.php">Profil Sekolah</a>
    <a class="card" href="logout.php">Logout</a>
  </div>
</div>
</body>
</html>
