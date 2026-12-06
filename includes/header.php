<?php
// ============================================================
// HEADER + MENU NAVIGASI (dipakai ulang di semua halaman)
//
// Variabel yang diisi oleh halaman sebelum memanggil file ini:
//   $judul_halaman : judul yang tampil di tab browser
//   $base          : '../' untuk halaman di dalam folder admin/, kosong untuk halaman biasa
//                    (supaya alamat CSS dan link tetap benar)
// ============================================================
$base = $base ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <!-- Baris di bawah WAJIB agar tampilan responsif di HP -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul_halaman ?? 'Rental Cosplay') ?> | <?= e(NAMA_TOKO) ?></title>
    <!-- Semua tampilan diatur dari satu file CSS -->
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
</head>
<body>

<header class="navbar">
    <div class="container nav-isi">
        <a href="<?= $base ?>index.php" class="logo">😹 <?= e(NAMA_TOKO) ?></a>

        <!-- Tombol hamburger (muncul di HP saja, ditangani script.js) -->
        <button class="tombol-menu" id="tombolMenu" aria-label="Buka menu">☰</button>

        <nav class="menu" id="menu">
            <a href="<?= $base ?>index.php">Beranda</a>
            <a href="<?= $base ?>index.php#katalog">Katalog Kostum</a>

            <?php if (sudah_login()): ?>
                <!-- Menu untuk user yang sudah login -->
                <a href="<?= $base ?>pesanan-saya.php">Pesanan Saya</a>
                <?php if (adalah_admin()): ?>
                    <a href="<?= $base ?>admin/index.php">Panel Admin</a>
                <?php endif; ?>
                <a href="<?= $base ?>akun.php" class="sapaan">👤 <?= e($_SESSION['nama']) ?></a>
                <a href="<?= $base ?>logout.php" class="btn btn-garis">Logout</a>
            <?php else: ?>
                <!-- Menu untuk pengunjung yang belum login -->
                <a href="<?= $base ?>login.php" class="btn btn-garis">Login</a>
                <a href="<?= $base ?>register.php" class="btn">Daftar</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<!-- Pesan sekali tampil (contoh: "Pesanan berhasil dibuat") -->
<div class="container flash-wrap"><?php tampil_flash(); ?></div>
